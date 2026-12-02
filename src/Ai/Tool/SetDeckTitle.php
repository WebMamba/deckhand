<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'set_deck_title',
    description: "Set the talk's title: the browser tab's and the exported PDF's. It does not change any slide.",
)]
final readonly class SetDeckTitle
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
    ) {
    }

    /**
     * @param string $title The talk's title.
     */
    public function __invoke(string $title): string
    {
        $this->deck->title = trim($title);
        $this->file->save($this->deck);

        return \sprintf('The deck is now titled "%s".', $this->deck->title);
    }
}
