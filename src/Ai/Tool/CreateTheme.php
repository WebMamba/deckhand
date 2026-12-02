<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use AgUi\Bridge\SymfonyAi\Interrupt\Interrupt;
use AgUi\Bridge\SymfonyAi\Interrupt\ResumableTool;
use AgUi\Bundle\Component\ComponentActivityFactory;
use AgUi\Run\ResumeEntry;
use App\Deck\Deck;
use App\Deck\DeckFile;
use App\Deck\Theme;
use App\Deck\ThemeLibrary;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'create_theme',
    description: <<<'TXT'
Design the speaker's own theme and show them its preview, to keep or to adjust: once they
keep it, it is applied to the whole deck and saved for their next decks. Calling it again
with the same name replaces that theme: send every value again. It refuses colours the back
of the room could not read, and says why, before any preview.
TXT,
)]
final readonly class CreateTheme implements ResumableTool
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
        private ThemeLibrary $library,
        private ComponentActivityFactory $activities,
    ) {
    }

    /**
     * @param string      $name        Short lowercase name, letters, digits and dashes (e.g. "acme-dark").
     * @param string      $background  The slides' background, hex (e.g. "#0f172a").
     * @param string      $text        Titles and body text, hex: at least 4.5:1 against the background.
     * @param string      $muted       Secondary text, captions, hex: at least 3:1 against the background.
     * @param string      $accent      Highlights, bold text, list markers, part numbers, hex: at least 3:1 against the background.
     * @param string|null $glow        Optional colour of the soft glow rising from the bottom of each slide, hex; derived from the accent when omitted.
     * @param string      $headingFont Google Fonts family for titles (e.g. "Space Grotesk").
     * @param string      $bodyFont    Google Fonts family for body text (e.g. "Inter").
     * @param bool        $stars       Whether a starry sky shows on the background: only for dark backgrounds.
     */
    public function __invoke(string $name, string $background, string $text, string $muted, string $accent, ?string $glow = null, string $headingFont = 'Bricolage Grotesque', string $bodyFont = 'Atkinson Hyperlegible', bool $stars = false): Interrupt|string
    {
        $theme = new Theme(strtolower($name), $background, $text, $muted, $accent, $glow, $headingFont, $bodyFont, $stars);

        $problems = $theme->problems();
        if ([] !== $problems) {
            return 'The theme was not shown: '.implode('; ', $problems).'. Fix it and call create_theme again.';
        }

        $contrast = round(Theme::contrast($theme->text, $theme->background), 1);

        return new Interrupt(Interrupt::CONFIRMATION, \sprintf('Keep the theme "%s"?', $theme->name), ['type' => 'object', 'properties' => ['approved' => ['type' => 'boolean']], 'required' => ['approved']])
            ->withActivity($this->activities->create('Agent:ThemePreview', ['theme' => $theme, 'contrast' => $contrast], \sprintf(
                'Showed the speaker the preview of the theme "%s" (text contrast %.1f:1), to keep or to adjust.',
                $theme->name,
                $contrast,
            )));
    }

    public function resume(array $arguments, ResumeEntry $resume): string
    {
        if (!Approval::given($resume)) {
            return 'The speaker wants to adjust the theme: nothing was applied. Ask in one short sentence what to change, then call create_theme again with every value, under the same name.';
        }

        $text = static fn (string $key, string $default = ''): string => \is_string($arguments[$key] ?? null) ? $arguments[$key] : $default;
        $theme = new Theme(
            strtolower($text('name')),
            $text('background'),
            $text('text'),
            $text('muted'),
            $text('accent'),
            '' === $text('glow') ? null : $text('glow'),
            $text('headingFont', 'Bricolage Grotesque'),
            $text('bodyFont', 'Atkinson Hyperlegible'),
            true === ($arguments['stars'] ?? false),
        );
        if ([] !== $theme->problems()) {
            return 'The theme could not be applied: '.implode('; ', $theme->problems()).'.';
        }

        $this->library->save($theme);
        $this->deck->useTheme($theme);
        $this->file->save($this->deck);

        return \sprintf('The speaker kept the theme "%s": it is applied to the deck and saved for their next decks.', $theme->name);
    }
}
