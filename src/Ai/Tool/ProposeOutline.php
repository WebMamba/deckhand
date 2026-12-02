<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use AgUi\Bridge\SymfonyAi\Interrupt\Interrupt;
use AgUi\Bridge\SymfonyAi\Interrupt\ResumableTool;
use AgUi\Bundle\Component\ComponentActivityFactory;
use AgUi\Run\ResumeEntry;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'propose_outline',
    description: <<<'TXT'
Show the speaker the outline of a new talk, for them to accept before you write any slide.
Always call it first when asked for a new talk or a big restructuring; never for a change to
a few slides. Its result says whether they accepted; if not, ask what to change.
TXT,
)]
final readonly class ProposeOutline implements ResumableTool
{
    /**
     * AG-UI's "approve with edits": the decision, and the outline as the speaker left it in
     * the card, which replaces the proposed one whole (assets/controllers/outline_controller.js).
     */
    private const array ANSWER = [
        'type' => 'object',
        'properties' => [
            'approved' => ['type' => 'boolean'],
            'editedArgs' => [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string'],
                    'minutes' => ['type' => 'integer'],
                    'parts' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
            ],
        ],
        'required' => ['approved'],
    ];

    public function __construct(
        private ComponentActivityFactory $activities,
    ) {
    }

    /**
     * @param string       $title   The talk's title.
     * @param int          $minutes How long the talk lasts.
     * @param list<string> $parts   The parts of the talk, in order, each as "Title — what it covers (N slides)".
     */
    public function __invoke(string $title, int $minutes, array $parts): Interrupt
    {
        $props = compact('title', 'minutes', 'parts');

        return new Interrupt(Interrupt::CONFIRMATION, \sprintf('Write "%s" (%d min, %d parts)?', $title, $minutes, \count($parts)), self::ANSWER)
            ->withActivity($this->activities->create('Agent:Outline', $props, 'Proposed an outline to the speaker.'));
    }

    public function resume(array $arguments, ResumeEntry $resume): string
    {
        if (!Approval::given($resume)) {
            return 'The speaker declined the outline: write no slide, and ask in one short sentence what they would change.';
        }

        // The edited outline replaces the proposed one; what it lacks, the proposal gives.
        $edited = \is_array($resume->payload) && \is_array($resume->payload['editedArgs'] ?? null) ? $resume->payload['editedArgs'] : [];
        $title = trim(\is_string($edited['title'] ?? null) ? $edited['title'] : (string) ($arguments['title'] ?? ''));
        $minutes = is_numeric($edited['minutes'] ?? null) ? (int) $edited['minutes'] : (int) ($arguments['minutes'] ?? 0);
        $parts = \is_array($edited['parts'] ?? null) ? $edited['parts'] : (array) ($arguments['parts'] ?? []);
        $parts = array_values(array_filter(array_map(static fn (mixed $part): string => trim(\is_string($part) ? $part : ''), $parts), static fn (string $part): bool => '' !== $part));

        return \sprintf(
            "The speaker accepted the outline, maybe after editing it: \"%s\", %d minutes, in these parts:\n%s\nFollow exactly this outline: set the deck title, then write the slides, part by part, in order.",
            $title,
            $minutes,
            implode("\n", array_map(static fn (int $i, string $part): string => ($i + 1).'. '.$part, array_keys($parts), $parts)),
        );
    }
}
