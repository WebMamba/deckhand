<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\Deck;
use App\Deck\DeckFile;
use App\Deck\ThemeLibrary;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'set_deck_theme',
    description: <<<'TXT'
Change the look of the whole deck: colours, background and fonts of every slide, at once.
Built-in themes are listed in your instructions, the ones the speaker made are in your
context; the current one is in the deck's description.
TXT,
)]
final readonly class SetDeckTheme
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
        private ThemeLibrary $library,
    ) {
    }

    /**
     * @param string $theme A built-in theme ("night", "paper", "dawn", "terminal", "minimal") or one the speaker made.
     */
    public function __invoke(string $theme): string
    {
        $theme = strtolower(trim($theme));
        $custom = $this->library->get($theme);

        if (null === $custom && !\in_array($theme, Deck::themes(), true)) {
            return \sprintf('"%s" is not a theme. Use one of: %s.', $theme, implode(', ', [...Deck::themes(), ...array_keys($this->library->all())]));
        }
        if ($theme === $this->deck->theme && $custom == $this->deck->customTheme) {
            return "The deck already uses the $theme theme, so nothing changed.";
        }

        $this->deck->useTheme($custom ?? $theme);
        $this->file->save($this->deck);

        return "The deck now uses the $theme theme.";
    }
}
