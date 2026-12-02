<?php

declare(strict_types=1);

namespace App\Deck;

/**
 * The bar at the bottom of every slide, which fills as the talk goes on: a track, and a
 * traveller moving along it — a dot, or an emoji. slidev/global-bottom.vue draws it from
 * the headmatter (`themeConfig.progress`).
 */
final class ProgressBar
{
    public const array TRACKS = ['line', 'dots', 'none'];

    /** What decks written before the line and the dot may still say. */
    private const array FORMER = ['waves' => 'line', 'boat' => 'dot'];

    public function __construct(
        public string $track = 'line',
        public string $traveller = 'dot',
        public bool $flip = false,
    ) {
        $this->track = strtolower(trim($track));
        $this->traveller = trim($traveller);
    }

    public static function fromConfig(mixed $config): self
    {
        if (!\is_array($config)) {
            return new self();
        }
        $bar = new self(
            \is_string($config['track'] ?? null) ? self::FORMER[$config['track']] ?? $config['track'] : 'line',
            \is_string($config['traveller'] ?? null) ? self::FORMER[$config['traveller']] ?? $config['traveller'] : 'dot',
            true === ($config['flip'] ?? false),
        );

        return [] === $bar->problems() ? $bar : new self();
    }

    /** @return array{track: string, traveller: string, flip: bool} */
    public function toConfig(): array
    {
        return ['track' => $this->track, 'traveller' => $this->traveller, 'flip' => $this->flip];
    }

    /** @return list<string> */
    public function problems(): array
    {
        $problems = [];
        if (!\in_array($this->track, self::TRACKS, true)) {
            $problems[] = \sprintf('"%s" is not a track: use %s or none', $this->track, implode(', ', \array_slice(self::TRACKS, 0, -1)));
        }
        if ('dot' !== $this->traveller && !self::isEmoji($this->traveller)) {
            $problems[] = \sprintf('the traveller must be "dot" or one or two emojis, not "%s"', $this->traveller);
        }

        return $problems;
    }

    public function describe(): string
    {
        return 'none' === $this->track
            ? 'hidden'
            : \sprintf('%s track, %s traveller%s', $this->track, 'dot' === $this->traveller ? 'a dot as' : $this->traveller.' as', $this->flip ? ' (mirrored)' : '');
    }

    /** One or two emojis, joiners and variation selectors included: nothing the page could read as markup. */
    private static function isEmoji(string $text): bool
    {
        return '' !== $text
            && \strlen($text) <= 32
            && 1 === preg_match('/^(?:\p{Extended_Pictographic}[\x{FE0F}\x{200D}\x{1F3FB}-\x{1F3FF}\x{E0020}-\x{E007F}\p{Extended_Pictographic}]*|[\x{1F1E6}-\x{1F1FF}]{2}){1,2}$/u', $text);
    }
}
