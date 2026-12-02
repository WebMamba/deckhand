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
    name: 'remove_slide',
    description: <<<'TXT'
Remove a slide from the deck, by its id. The speaker always confirms in the interface
first: call it directly, do not ask in text. Its result says whether they accepted.
TXT,
)]
final readonly class RemoveSlide implements ResumableTool
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
        private ComponentActivityFactory $activities,
    ) {
    }

    /**
     * @param string $id The slide's id (e.g. "s4").
     */
    public function __invoke(string $id): Interrupt|string
    {
        $slide = $this->deck->find($id);
        if (null === $slide) {
            return \sprintf('There is no slide "%s" in the deck, so nothing was removed.', $id);
        }

        $props = ['question' => \sprintf('Remove page %d?', $this->deck->page($id)), 'details' => [Headline::of($slide->markdown)], 'confirm' => 'Remove', 'danger' => true];

        return Interrupt::confirmation($props['question'])
            ->withActivity($this->activities->create('Agent:Confirmation', $props, 'Asked the speaker to confirm the removal.'));
    }

    public function resume(array $arguments, ResumeEntry $resume): string
    {
        if (!Approval::given($resume)) {
            return 'The speaker declined: the slide stays.';
        }

        $id = (string) ($arguments['id'] ?? '');
        if (null === $this->deck->remove($id)) {
            return \sprintf('Slide "%s" was already gone.', $id);
        }
        $this->file->save($this->deck);

        return \sprintf('Removed slide %s.', $id);
    }
}
