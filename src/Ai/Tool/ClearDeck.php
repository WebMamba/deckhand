<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use AgUi\Bridge\SymfonyAi\Interrupt\Interrupt;
use AgUi\Bridge\SymfonyAi\Interrupt\ResumableTool;
use AgUi\Bundle\Component\ComponentActivityFactory;
use AgUi\Run\ResumeEntry;
use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'clear_deck',
    description: <<<'TXT'
Empty the deck, to start a new talk from scratch. The speaker always confirms in the
interface first: call it directly. Only when they ask for a new deck, or a talk on another
subject while the deck already has slides.
TXT,
)]
final readonly class ClearDeck implements ResumableTool
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
        private ComponentActivityFactory $activities,
    ) {
    }

    public function __invoke(): Interrupt|string
    {
        if ([] === $this->deck->slides) {
            return 'The deck is already empty.';
        }

        $props = ['question' => \sprintf('Empty the deck (%d slides)?', \count($this->deck->slides)), 'details' => ['slides.md is rewritten: undo it from your IDE\'s history if you change your mind.'], 'confirm' => 'Empty it', 'danger' => true];

        return Interrupt::confirmation($props['question'])
            ->withActivity($this->activities->create('Agent:Confirmation', $props, 'Asked the speaker to confirm emptying the deck.'));
    }

    public function resume(array $arguments, ResumeEntry $resume): string
    {
        if (!Approval::given($resume)) {
            return 'The speaker declined: the deck stays as it is.';
        }

        $this->deck->clear();
        $this->file->save($this->deck);

        return 'The deck is empty.';
    }
}
