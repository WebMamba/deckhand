<?php

declare(strict_types=1);

namespace App\Deck;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The slides.md Slidev serves and watches: writing it is what makes the slides change on
 * screen. It is the deck's source of truth, so the speaker can edit it in their IDE too.
 */
final readonly class DeckFile
{
    /** The deck's settings when there is no file yet: the night look. */
    private const array HEADMATTER = [
        'theme' => 'default',
        'title' => 'Untitled talk',
        'themeConfig' => ['deck' => 'night'],
        'colorSchema' => 'dark',
        'fonts' => ['sans' => 'Atkinson Hyperlegible', 'mono' => 'JetBrains Mono', 'weights' => '400,700'],
        'transition' => 'fade',
        'mdc' => true,
        'lineNumbers' => false,
        'drawings' => ['persist' => false],
    ];

    public function __construct(
        private SlidevMarkdown $slidev,
        #[Autowire('%kernel.project_dir%/slidev/slides.md')]
        private string $path,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /** Fills the deck from the file; slides added in the IDE get their id written back. */
    public function load(Deck $deck): void
    {
        $parsed = $this->read();
        $deck->title = \is_string($parsed->headmatter['title'] ?? null) ? $parsed->headmatter['title'] : '';
        $deck->slides = $parsed->slides;
        $config = \is_array($parsed->headmatter['themeConfig'] ?? null) ? $parsed->headmatter['themeConfig'] : [];
        $custom = Theme::fromConfig($config);
        $deck->useTheme(match (true) {
            null !== $custom => $custom,
            \in_array($config['deck'] ?? null, Deck::themes(), true) => $config['deck'],
            // What decks made before night was the default still say.
            default => 'night',
        });
        $deck->progress = ProgressBar::fromConfig($config['progress'] ?? null);

        if ($parsed->idsAssigned || !$this->filesystem->exists($this->path)) {
            $this->save($deck);
        }
    }

    /** Writes the deck, keeping the settings the file already has. */
    public function save(Deck $deck): void
    {
        $headmatter = $this->read()->headmatter;
        if ('' !== $deck->title) {
            $headmatter['title'] = $deck->title;
        }
        // Read by slidev/global-top.vue, which puts it on <html> for style.css.
        $headmatter['themeConfig'] = [...$deck->customTheme?->toConfig() ?? ['deck' => $deck->theme], 'progress' => $deck->progress->toConfig()];

        $this->filesystem->dumpFile($this->path, $this->slidev->dump($headmatter, $deck->slides));
    }

    private function read(): ParsedDeck
    {
        if (!$this->filesystem->exists($this->path)) {
            return new ParsedDeck(self::HEADMATTER, []);
        }

        return $this->slidev->parse($this->filesystem->readFile($this->path));
    }
}
