<?php

declare(strict_types=1);

namespace App\Deck;

/**
 * A theme the speaker made, with Deckhand: four colours, two fonts, and whether the night
 * sky's stars show. It lives in the deck's headmatter (`themeConfig`), which
 * slidev/global-top.vue turns into the CSS variables slidev/style.css draws with.
 */
final class Theme
{
    public string $name;
    public string $background;
    public string $text;
    public string $muted;
    public string $accent;
    public ?string $glow;

    public function __construct(
        string $name,
        string $background,
        string $text,
        string $muted,
        string $accent,
        ?string $glow = null,
        public string $headingFont = 'Bricolage Grotesque',
        public string $bodyFont = 'Atkinson Hyperlegible',
        public bool $stars = false,
    ) {
        $this->name = trim($name);
        $this->background = strtolower(trim($background));
        $this->text = strtolower(trim($text));
        $this->muted = strtolower(trim($muted));
        $this->accent = strtolower(trim($accent));
        $this->glow = null === $glow || '' === trim($glow) ? null : strtolower(trim($glow));
        $this->headingFont = trim($headingFont);
        $this->bodyFont = trim($bodyFont);
    }

    /** @param array<mixed> $config a headmatter `themeConfig` */
    public static function fromConfig(array $config): ?self
    {
        $colors = $config['colors'] ?? null;
        if (!\is_array($colors) || !\is_string($config['deck'] ?? null)) {
            return null;
        }
        foreach (['background', 'text', 'muted', 'accent'] as $key) {
            if (!\is_string($colors[$key] ?? null) || !self::isHex($colors[$key])) {
                return null;
            }
        }
        $fonts = \is_array($config['fonts'] ?? null) ? $config['fonts'] : [];

        return new self(
            $config['deck'],
            $colors['background'],
            $colors['text'],
            $colors['muted'],
            $colors['accent'],
            \is_string($colors['glow'] ?? null) && self::isHex($colors['glow']) ? $colors['glow'] : null,
            \is_string($fonts['heading'] ?? null) ? $fonts['heading'] : 'Bricolage Grotesque',
            \is_string($fonts['body'] ?? null) ? $fonts['body'] : 'Atkinson Hyperlegible',
            true === ($config['stars'] ?? false),
        );
    }

    /** @return array<string, mixed> */
    public function toConfig(): array
    {
        return [
            'deck' => $this->name,
            'colors' => array_filter(['background' => $this->background, 'text' => $this->text, 'muted' => $this->muted, 'accent' => $this->accent, 'glow' => $this->glow]),
            'fonts' => ['heading' => $this->headingFont, 'body' => $this->bodyFont],
            'stars' => $this->stars,
        ];
    }

    /**
     * What keeps it from being a good theme, said so the model can fix it: a name Slidev
     * and the CSS can carry, real colours, text the back of the room can read.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,29}$/', $this->name)) {
            $problems[] = 'the name must be 2 to 30 lowercase letters, digits or dashes (e.g. "acme-dark")';
        }
        if (\in_array($this->name, Deck::themes(), true)) {
            $problems[] = \sprintf('"%s" is a built-in theme: pick another name', $this->name);
        }

        $colors = ['background' => $this->background, 'text' => $this->text, 'muted' => $this->muted, 'accent' => $this->accent, 'glow' => $this->glow];
        foreach ($colors as $role => $color) {
            if (null !== $color && !self::isHex($color)) {
                $problems[] = \sprintf('the %s must be a hex colour like "#1a2b3c", not "%s"', $role, $color);
            }
        }
        if (self::isHex($this->background)) {
            foreach (['text' => 4.5, 'muted' => 3.0, 'accent' => 3.0] as $role => $minimum) {
                if (self::isHex($colors[$role]) && ($contrast = self::contrast($colors[$role], $this->background)) < $minimum) {
                    $problems[] = \sprintf('the %s on the background has a contrast of %.1f:1; it needs at least %s:1', $role, $contrast, $minimum);
                }
            }
        }

        foreach ([$this->headingFont, $this->bodyFont] as $font) {
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 ]{1,39}$/', $font)) {
                $problems[] = \sprintf('"%s" is not a Google Fonts family name', $font);
            }
        }

        return array_values(array_unique($problems));
    }

    /** WCAG contrast ratio between two hex colours. */
    public static function contrast(string $a, string $b): float
    {
        [$light, $dark] = [max(self::luminance($a), self::luminance($b)), min(self::luminance($a), self::luminance($b))];

        return ($light + 0.05) / ($dark + 0.05);
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(static function (string $c): float {
            $c = hexdec($c) / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    private static function isHex(string $color): bool
    {
        return 1 === preg_match('/^#[0-9a-f]{6}$/i', trim($color));
    }
}
