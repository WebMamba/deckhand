<?php

declare(strict_types=1);

namespace App\Tests\Deck;

use App\Deck\Deck;
use App\Deck\DeckFile;
use App\Deck\ProgressBar;
use App\Deck\SlidevMarkdown;
use App\Deck\Theme;
use PHPUnit\Framework\TestCase;

final class DeckFileTest extends TestCase
{
    private string $path;
    private DeckFile $file;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir().'/deckhand-'.bin2hex(random_bytes(4)).'/slides.md';
        $this->file = new DeckFile(new SlidevMarkdown(), $this->path);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
        @rmdir(\dirname($this->path));
    }

    public function testWithoutAFileTheDeckIsEmptyAndAFileIsCreated(): void
    {
        $deck = new Deck();
        $this->file->load($deck);

        self::assertSame([], $deck->slides);
        self::assertStringContainsString('colorSchema: dark', file_get_contents($this->path));
    }

    public function testWhatTheToolsSaveIsWhatTheNextRunLoads(): void
    {
        $deck = new Deck();
        $this->file->load($deck);
        $deck->title = 'Messenger in depth';
        $deck->add('cover', '# Messenger in depth');
        $deck->add('default', "# Why\n\n- async");
        $this->file->save($deck);

        $next = new Deck();
        $this->file->load($next);

        self::assertSame('Messenger in depth', $next->title);
        self::assertEquals($deck->slides, $next->slides);
    }

    public function testSlidesAddedInTheIdeGetAnIdWrittenBack(): void
    {
        @mkdir(\dirname($this->path));
        file_put_contents($this->path, "---\ntitle: Talk\nid: s1\nlayout: cover\n---\n\n# Talk\n\n---\n\n# Typed by hand\n");

        $this->file->load(new Deck());

        self::assertStringContainsString("id: s2\nlayout: default\n---\n\n# Typed by hand", file_get_contents($this->path));
    }

    public function testSavingKeepsTheSettingsTheSpeakerPutInTheFile(): void
    {
        @mkdir(\dirname($this->path));
        file_put_contents($this->path, "---\ntitle: Talk\ntheme: seriph\nid: s1\n---\n\n# Talk\n");
        $deck = new Deck();
        $this->file->load($deck);

        $deck->update('s1', '# Renamed');
        $this->file->save($deck);

        self::assertStringContainsString('theme: seriph', file_get_contents($this->path));
        self::assertStringContainsString('# Renamed', file_get_contents($this->path));
    }

    public function testTheThemeIsKeptInTheHeadmatterThemeConfig(): void
    {
        $deck = new Deck();
        $this->file->load($deck);
        self::assertSame('night', $deck->theme);

        $deck->theme = 'paper';
        $deck->add('cover', '# Talk');
        $this->file->save($deck);

        self::assertStringContainsString("themeConfig:\n  deck: paper", file_get_contents($this->path));
        $next = new Deck();
        $this->file->load($next);
        self::assertSame('paper', $next->theme);
    }

    public function testAnUnknownThemeInTheFileFallsBackToNight(): void
    {
        @mkdir(\dirname($this->path));
        file_put_contents($this->path, "---\ntitle: Talk\nthemeConfig:\n  deck: neon\nid: s1\n---\n\n# Talk\n");
        $deck = new Deck();

        $this->file->load($deck);

        self::assertSame('night', $deck->theme);
    }

    public function testADeckMadeWithTheOceanThemeGetsTheNightOne(): void
    {
        @mkdir(\dirname($this->path));
        file_put_contents($this->path, "---\ntitle: Talk\nthemeConfig:\n  deck: ocean\nid: s1\n---\n\n# Talk\n");
        $deck = new Deck();

        $this->file->load($deck);

        self::assertSame('night', $deck->theme);
    }

    public function testACustomThemeLivesInTheHeadmatterAndComesBack(): void
    {
        $deck = new Deck();
        $this->file->load($deck);
        $deck->add('cover', '# Talk');
        $deck->useTheme(new Theme('acme', '#0f172a', '#f8fafc', '#94a3b8', '#e30613', headingFont: 'Inter'));
        $this->file->save($deck);

        self::assertStringContainsString('accent: \'#e30613\'', file_get_contents($this->path));
        $next = new Deck();
        $this->file->load($next);
        self::assertSame('acme', $next->theme);
        self::assertEquals($deck->customTheme, $next->customTheme);

        $next->useTheme('paper');
        $this->file->save($next);
        self::assertStringNotContainsString('colors:', file_get_contents($this->path));
    }

    public function testTheProgressBarOutlivesAChangeOfTheme(): void
    {
        $deck = new Deck();
        $this->file->load($deck);
        $deck->add('cover', '# Talk');
        $deck->progress = new ProgressBar('dots', '🚀');
        $this->file->save($deck);

        $next = new Deck();
        $this->file->load($next);
        $next->useTheme(new Theme('acme', '#0f172a', '#f8fafc', '#94a3b8', '#e30613'));
        $this->file->save($next);

        $last = new Deck();
        $this->file->load($last);
        self::assertEquals(new ProgressBar('dots', '🚀'), $last->progress);
        self::assertSame('acme', $last->theme);
    }
}
