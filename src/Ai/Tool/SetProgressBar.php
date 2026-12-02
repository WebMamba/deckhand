<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\Deck;
use App\Deck\DeckFile;
use App\Deck\ProgressBar;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'set_progress_bar',
    description: <<<'TXT'
Change the progress bar at the bottom of every slide: its track, and the traveller moving
along it as the talk advances. Omitted values stay as they are. Its colours follow the theme.
TXT,
)]
final readonly class SetProgressBar
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
    ) {
    }

    /**
     * @param string|null $track     "line" (the default), "dots" (one per slide) or "none" to hide the bar.
     * @param string|null $traveller "dot" (the default) or one or two emojis, e.g. "🚀", "🐌", "🚂".
     * @param bool|null   $flip      Mirror the emoji: most emojis face left, and the traveller moves right.
     */
    public function __invoke(?string $track = null, ?string $traveller = null, ?bool $flip = null): string
    {
        $current = $this->deck->progress;
        $bar = new ProgressBar($track ?? $current->track, $traveller ?? $current->traveller, $flip ?? $current->flip);

        $problems = $bar->problems();
        if ([] !== $problems) {
            return 'The progress bar did not change: '.implode('; ', $problems).'.';
        }
        if ($bar == $current) {
            return 'The progress bar is already like that, so nothing changed.';
        }

        $this->deck->progress = $bar;
        $this->file->save($this->deck);

        return \sprintf('The progress bar is now: %s.', $bar->describe());
    }
}
