<?php

declare(strict_types=1);

namespace App\Tests\Deck;

use App\Ai\Tool\DeleteFile;
use App\Ai\Tool\EditFile;
use App\Ai\Tool\ListFiles;
use App\Ai\Tool\ReadFile;
use App\Ai\Tool\WriteFile;
use App\Deck\ProjectFileRefused;
use App\Deck\SlidevProject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

final class SlidevProjectTest extends TestCase
{
    private string $dir;
    private string $root;
    private SlidevProject $project;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/deckhand-project-'.bin2hex(random_bytes(4));
        $this->root = $this->dir.'/slidev';
        $fs = new Filesystem();
        $fs->dumpFile($this->dir.'/.env.local', 'ANTHROPIC_API_KEY=secret');
        $fs->dumpFile($this->root.'/slides.md', "---\ntitle: Talk\n---\n\n# Talk\n");
        $fs->dumpFile($this->root.'/themes.json', '{}');
        $fs->dumpFile($this->root.'/style.css', ".slidev-layout { color: red; }\n");
        $fs->dumpFile($this->root.'/layouts/cover.vue', '<template><slot /></template>');
        $fs->dumpFile($this->root.'/package.json', '{"devDependencies":{}}');
        $fs->dumpFile($this->root.'/node_modules/vue/index.js', '');
        $this->project = new SlidevProject($this->root);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->dir);
    }

    public function testTheAgentCreatesAComponentSlidevPicksUp(): void
    {
        $result = new WriteFile($this->project)('components/Callout.vue', '<template><aside><slot /></aside></template>');

        self::assertSame('Created components/Callout.vue.', $result);
        self::assertStringEqualsFile($this->root.'/components/Callout.vue', '<template><aside><slot /></aside></template>');
        self::assertSame('Replaced components/Callout.vue.', new WriteFile($this->project)('components/Callout.vue', '<template />'));
    }

    public function testTheAgentWritesConfigFilesToo(): void
    {
        new WriteFile($this->project)('vite.config.ts', 'export default {}');
        new WriteFile($this->project)('setup/shortcuts.ts', 'export default () => []');

        self::assertFileExists($this->root.'/vite.config.ts');
        self::assertFileExists($this->root.'/setup/shortcuts.ts');
    }

    public function testAnEditReplacesTheOnePieceOfText(): void
    {
        self::assertSame('Changed style.css.', new EditFile($this->project)('style.css', 'color: red', 'color: blue'));
        self::assertStringEqualsFile($this->root.'/style.css', ".slidev-layout { color: blue; }\n");
    }

    public function testAnEditOfTextThatIsNotThereChangesNothing(): void
    {
        self::assertStringContainsString('is not in "style.css"', new EditFile($this->project)('style.css', 'color: green', 'color: blue'));
        self::assertStringContainsString('appears 2 times', new EditFile($this->project)('style.css', 'r', 'R'));
        self::assertStringEqualsFile($this->root.'/style.css', ".slidev-layout { color: red; }\n");
    }

    public function testTheAgentDeletesAFileOrAFolder(): void
    {
        new WriteFile($this->project)('components/Old.vue', '<template />');

        self::assertSame('Deleted components.', new DeleteFile($this->project)('components'));
        self::assertDirectoryDoesNotExist($this->root.'/components');
    }

    public function testTheListingHidesWhatIsOutOfReach(): void
    {
        $listing = new ListFiles($this->project)();

        self::assertStringContainsString('slides.md', $listing);
        self::assertStringContainsString('layouts/cover.vue', $listing);
        self::assertStringNotContainsString('node_modules', $listing);
        self::assertStringNotContainsString('package.json', $listing);
        self::assertSame('layouts/cover.vue (29 bytes)', new ListFiles($this->project)('layouts'));
    }

    public function testTheDecksOwnFilesAreReadButWrittenOnlyByTheDeckTools(): void
    {
        self::assertStringContainsString('# Talk', new ReadFile($this->project)('slides.md'));

        self::assertStringContainsString('change it with the slide tools', new WriteFile($this->project)('slides.md', '# Hacked'));
        self::assertStringContainsString('change it with create_theme', new EditFile($this->project)('themes.json', '{}', '[]'));
        self::assertStringContainsString("deck's own file", new DeleteFile($this->project)('./slides.md'));
        self::assertStringContainsString('# Talk', file_get_contents($this->root.'/slides.md'));
    }

    /** @return iterable<string, array{string}> */
    public static function outOfReach(): iterable
    {
        yield 'the app, above the project' => ['../.env.local'];
        yield 'through a subfolder' => ['layouts/../../.env.local'];
        yield 'an absolute path' => ['/etc/passwd'];
        yield 'the dependencies' => ['node_modules/vue/index.js'];
        yield 'the package manifest' => ['package.json'];
        yield 'generated files' => ['.slidev/build.js'];
        yield 'nothing at all' => [''];
    }

    #[DataProvider('outOfReach')]
    public function testNothingOutOfReachIsReadOrWritten(string $path): void
    {
        foreach ([fn () => $this->project->read($path), fn () => $this->project->write($path, 'x'), fn () => $this->project->delete($path)] as $call) {
            try {
                $call();
                self::fail(\sprintf('"%s" was reached.', $path));
            } catch (ProjectFileRefused) {
            }
        }
        self::assertStringEqualsFile($this->dir.'/.env.local', 'ANTHROPIC_API_KEY=secret');
        self::assertFileExists($this->root.'/node_modules/vue/index.js');
    }

    public function testALinkThatLeadsOutOfTheProjectIsRefused(): void
    {
        symlink($this->dir.'/.env.local', $this->root.'/secret.txt');
        symlink($this->dir, $this->root.'/up');

        self::assertStringContainsString('leads out of the Slidev project', new ReadFile($this->project)('secret.txt'));
        self::assertStringContainsString('leads out of the Slidev project', new WriteFile($this->project)('up/.env.local', 'x'));
        self::assertStringEqualsFile($this->dir.'/.env.local', 'ANTHROPIC_API_KEY=secret');
    }

    public function testALinkInsideTheProjectStillMayNotReachTheDependencies(): void
    {
        symlink($this->root.'/node_modules', $this->root.'/modules');

        self::assertStringContainsString('out of reach', new WriteFile($this->project)('modules/vue/index.js', 'x'));
        self::assertStringEqualsFile($this->root.'/node_modules/vue/index.js', '');
    }

    public function testABinaryFileIsNotReadAsText(): void
    {
        file_put_contents($this->root.'/logo.png', "\x89PNG\r\n\x1a\n\xff\xfe");

        self::assertSame('"logo.png" is not a text file.', new ReadFile($this->project)('logo.png'));
    }
}
