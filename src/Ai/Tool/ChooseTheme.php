<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use AgUi\Bridge\SymfonyAi\Interrupt\Interrupt;
use AgUi\Bridge\SymfonyAi\Interrupt\ResumableTool;
use AgUi\Bundle\Component\ComponentActivityFactory;
use AgUi\Run\ResumeEntry;
use AgUi\Run\ResumeStatus;
use App\Deck\Deck;
use App\Deck\ThemeLibrary;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'choose_theme',
    description: <<<'TXT'
Let the speaker pick the deck's look: every theme, built-in or theirs, shown as a small
slide in a card. The one they click is applied at once; its result says which.
TXT,
)]
final readonly class ChooseTheme implements ResumableTool
{
    /** What the "my own theme" tile answers: no theme yet, a few questions to design one. */
    public const string OWN = 'own';

    public function __construct(
        private ComponentActivityFactory $activities,
        private ThemeLibrary $library,
        private SetDeckTheme $setTheme,
    ) {
    }

    /**
     * @param string $recommended The theme that fits this talk best, highlighted in the card.
     */
    public function __invoke(string $recommended = ''): Interrupt
    {
        $looks = [];
        foreach (Deck::builtInLooks() as $name => $theme) {
            $looks[$name] = ['theme' => $theme, 'about' => Deck::THEMES[$name]];
        }
        foreach ($this->library->all() as $name => $theme) {
            $looks[$name] = ['theme' => $theme, 'about' => 'yours'];
        }

        $schema = ['type' => 'object', 'properties' => ['theme' => ['type' => 'string', 'enum' => [...array_keys($looks), self::OWN]]], 'required' => ['theme']];

        return Interrupt::inputRequired('Which look for the talk?', $schema)
            ->withActivity($this->activities->create('Agent:ThemeChoice', ['looks' => $looks, 'recommended' => strtolower(trim($recommended))], 'Showed the speaker the themes to choose from.'));
    }

    public function resume(array $arguments, ResumeEntry $resume): string
    {
        $theme = ResumeStatus::Resolved === $resume->status && \is_array($resume->payload) && \is_string($resume->payload['theme'] ?? null)
            ? $resume->payload['theme']
            : '';
        if ('' === $theme) {
            return 'The speaker picked no theme: the deck kept the current theme.';
        }
        if (self::OWN === $theme) {
            return <<<'TXT'
                The speaker wants a theme of their own: nothing was applied yet. Design it with them
                before the outline, with ask_speaker, one question per call, each with a few short
                suggestions: the mood or the brand ("sober and corporate", "80s neon", their
                company's name); light or dark, and the colours (a brand colour, in hex, if they
                have one); the fonts (two or three Google Fonts pairs that fit). Then call
                create_theme: they keep its preview, or say what to adjust.
                TXT;
        }

        $result = ($this->setTheme)($theme);

        return str_starts_with($result, 'The deck now uses') || str_starts_with($result, 'The deck already uses')
            ? \sprintf('The speaker picked the %s theme, now applied to the deck.', strtolower(trim($theme)))
            : $result;
    }
}
