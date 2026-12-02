<?php

declare(strict_types=1);

namespace App\Deck;

use AgUi\Bundle\Attribute\AsAgentContext;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The themes the speaker made, kept for their next decks: slidev/themes.json, beside the
 * deck. The built-in ones are in Deck::THEMES.
 */
final readonly class ThemeLibrary
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/slidev/themes.json')]
        private string $path,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    public function get(string $name): ?Theme
    {
        return $this->all()[$name] ?? null;
    }

    /** Adds the theme, or replaces the one of that name. */
    public function save(Theme $theme): void
    {
        $themes = array_map(static fn (Theme $t): array => $t->toConfig(), $this->all());
        $themes[$theme->name] = $theme->toConfig();
        ksort($themes);

        $this->filesystem->dumpFile($this->path, json_encode($themes, \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_THROW_ON_ERROR)."\n");
    }

    /** @return array<string, Theme> */
    public function all(): array
    {
        if (!$this->filesystem->exists($this->path)) {
            return [];
        }
        $data = json_decode($this->filesystem->readFile($this->path), true);

        $themes = [];
        foreach (\is_array($data) ? $data : [] as $config) {
            $theme = \is_array($config) ? Theme::fromConfig($config) : null;
            if (null !== $theme) {
                $themes[$theme->name] = $theme;
            }
        }

        return $themes;
    }

    #[AsAgentContext('Themes the speaker made with you before, which set_deck_theme can apply by name', agent: 'deckhand')]
    public function describe(): string
    {
        $themes = $this->all();
        if ([] === $themes) {
            return 'None yet.';
        }

        return implode("\n", array_map(static fn (Theme $t): string => \sprintf(
            '- %s: background %s, text %s, muted %s, accent %s%s; fonts %s / %s%s',
            $t->name, $t->background, $t->text, $t->muted, $t->accent, null !== $t->glow ? ', glow '.$t->glow : '', $t->headingFont, $t->bodyFont, $t->stars ? '; stars' : '',
        ), $themes));
    }
}
