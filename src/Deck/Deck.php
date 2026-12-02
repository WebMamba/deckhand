<?php

declare(strict_types=1);

namespace App\Deck;

use AgUi\Bridge\SymfonyAi\State\DescribesItself;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Contracts\Service\ResetInterface;

/**
 * The AG-UI shared state: the deck Slidev shows behind the chat.
 *
 * slides.md is its source of truth: the stream route fills it from the file before a run,
 * the tools change it and write it back, and the SDK turns each change into a STATE_DELTA.
 */
final class Deck implements DescribesItself, ResetInterface
{
    /** The looks the deck can take (slidev/style.css), and what each is for. */
    public const array THEMES = [
        'night' => 'deep night blue, light text, sunset-orange accent (the default)',
        'paper' => 'light: cream paper, navy ink, vermilion accent — bright rooms, printing',
        'dawn' => 'sunrise gradient, purple to peach, golden accent — warm, keynote-like',
        'terminal' => 'black, phosphor green, monospace everywhere — hacker, CLI talks',
        'minimal' => 'white, near-black text, blue accent — sober, corporate',
    ];

    public string $title = '';

    /** A built-in theme's name, or the custom theme's. */
    public string $theme = 'night';

    /** The theme the speaker made, when the deck uses one. */
    public ?Theme $customTheme = null;

    /** The bar at the bottom of every slide. */
    public ProgressBar $progress;

    public function __construct()
    {
        $this->progress = new ProgressBar();
    }

    /** @var list<Slide> */
    #[Assert\Valid]
    public array $slides = [];

    /** @param array<string, mixed> $frontmatter */
    public function add(string $layout, string $markdown, ?int $position = null, array $frontmatter = []): Slide
    {
        $slide = new Slide($this->nextId(), self::layout($layout), trim($markdown), $frontmatter);

        if (null === $position || $position >= \count($this->slides)) {
            $this->slides[] = $slide;
        } else {
            array_splice($this->slides, max(0, $position), 0, [$slide]);
        }

        return $slide;
    }

    public function update(string $id, ?string $markdown = null, ?string $layout = null): ?Slide
    {
        $slide = $this->find($id);
        if (null === $slide) {
            return null;
        }
        if (null !== $markdown) {
            $slide->markdown = trim($markdown);
        }
        if (null !== $layout) {
            $slide->layout = self::layout($layout);
        }

        return $slide;
    }

    public function remove(string $id): ?Slide
    {
        $index = $this->index($id);
        if (null === $index) {
            return null;
        }

        return array_splice($this->slides, $index, 1)[0];
    }

    /** @param int $position 0-based */
    public function move(string $id, int $position): bool
    {
        $index = $this->index($id);
        if (null === $index) {
            return false;
        }
        [$slide] = array_splice($this->slides, $index, 1);
        array_splice($this->slides, max(0, min($position, \count($this->slides))), 0, [$slide]);

        return true;
    }

    public function clear(): void
    {
        $this->slides = [];
    }

    public function find(string $id): ?Slide
    {
        $index = $this->index($id);

        return null === $index ? null : $this->slides[$index];
    }

    /** The slide's page in Slidev, from 1. */
    public function page(string $id): ?int
    {
        $index = $this->index($id);

        return null === $index ? null : $index + 1;
    }

    /** @return list<string> */
    public static function themes(): array
    {
        return array_keys(self::THEMES);
    }

    /**
     * The built-in themes as the speaker would see them, for previews in the chat. A copy
     * of their palettes and fonts in slidev/style.css: change both together.
     *
     * @return array<string, Theme>
     */
    public static function builtInLooks(): array
    {
        return [
            'night' => new Theme('night', '#0b1730', '#e9eef6', '#8ea3bf', '#ff8a3d', '#1a3560'),
            'paper' => new Theme('paper', '#f6f1e7', '#1d2a44', '#5d6b84', '#d9472b'),
            'dawn' => new Theme('dawn', '#3a2457', '#fff4ea', '#e3c3d3', '#ffc857', '#ff9472'),
            'terminal' => new Theme('terminal', '#070b08', '#d6f5d2', '#6f9a6c', '#3cff8f', null, 'JetBrains Mono', 'JetBrains Mono'),
            'minimal' => new Theme('minimal', '#ffffff', '#111827', '#6b7280', '#2563eb'),
        ];
    }

    public function describeForAgent(): string
    {
        if ([] === $this->slides) {
            return \sprintf('The deck is empty: Slidev shows a placeholder. Theme: %s. Progress bar: %s.', $this->describeTheme(), $this->progress->describe());
        }

        $lines = [\sprintf('The deck "%s" (theme: %s; progress bar: %s) has %d slides (the speaker may have edited slides.md in their IDE: trust this over the conversation):', $this->title, $this->describeTheme(), $this->progress->describe(), \count($this->slides))];
        foreach ($this->slides as $i => $slide) {
            $lines[] = \sprintf("\n### Page %d — id `%s`, layout `%s`\n%s", $i + 1, $slide->id, $slide->layout, $slide->markdown);
        }

        return implode("\n", $lines);
    }

    public function useTheme(string|Theme $theme): void
    {
        $this->customTheme = $theme instanceof Theme ? $theme : null;
        $this->theme = $theme instanceof Theme ? $theme->name : $theme;
    }

    public function reset(): void
    {
        $this->title = '';
        $this->theme = 'night';
        $this->customTheme = null;
        $this->progress = new ProgressBar();
        $this->slides = [];
    }

    private function describeTheme(): string
    {
        $t = $this->customTheme;

        return null === $t ? $this->theme : \sprintf(
            '%s, made by the speaker — background %s, text %s, muted %s, accent %s%s, fonts %s / %s%s',
            $t->name, $t->background, $t->text, $t->muted, $t->accent, null !== $t->glow ? ', glow '.$t->glow : '', $t->headingFont, $t->bodyFont, $t->stars ? ', stars' : '',
        );
    }

    private function index(string $id): ?int
    {
        foreach ($this->slides as $i => $slide) {
            if ($slide->id === trim($id)) {
                return $i;
            }
        }

        return null;
    }

    private function nextId(): string
    {
        $numbers = array_map(static fn (Slide $s): int => preg_match('/^s(\d+)$/', $s->id, $m) ? (int) $m[1] : 0, $this->slides);

        return 's'.(1 + max([0, ...$numbers]));
    }

    private static function layout(string $layout): string
    {
        $layout = strtolower(trim($layout));

        return '' === $layout ? 'default' : $layout;
    }
}
