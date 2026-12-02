<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'move_slide',
    description: 'Move a slide of the deck to another page.',
)]
final readonly class MoveSlide
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
    ) {
    }

    /**
     * @param string $id   The slide's id (e.g. "s4").
     * @param int    $page The page it moves to, from 1.
     */
    public function __invoke(string $id, int $page): string
    {
        if (!$this->deck->move($id, $page - 1)) {
            return \sprintf('There is no slide "%s" in the deck, so nothing moved.', $id);
        }
        $this->file->save($this->deck);

        return \sprintf('Moved slide %s to page %d.', $id, $this->deck->page($id));
    }
}
