<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use AgUi\Bridge\SymfonyAi\Interrupt\Interrupt;
use AgUi\Bridge\SymfonyAi\Interrupt\ResumableTool;
use AgUi\Bundle\Component\ComponentActivityFactory;
use AgUi\Run\ResumeEntry;
use AgUi\Run\ResumeStatus;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'ask_speaker',
    description: <<<'TXT'
Ask the speaker one question about their talk, in a card with a few suggested answers they
can click, or their own words. One question per call: its result is their answer.
TXT,
)]
final readonly class AskSpeaker implements ResumableTool
{
    public function __construct(
        private ComponentActivityFactory $activities,
    ) {
    }

    /**
     * @param string       $question    One short question.
     * @param list<string> $suggestions Two to five likely answers, short, for the speaker to click.
     */
    public function __invoke(string $question, array $suggestions = []): Interrupt
    {
        $suggestions = \array_slice(array_values(array_filter(array_map('trim', $suggestions), static fn (string $s): bool => '' !== $s)), 0, 5);

        // The speaker clicks a suggestion, or types in the chat field: either way, { answer }.
        return Interrupt::inputRequired($question, ['type' => 'object', 'properties' => ['answer' => ['type' => 'string']], 'required' => ['answer']])
            ->withActivity($this->activities->create('Agent:Question', compact('question', 'suggestions'), 'Asked the speaker: '.$question));
    }

    public function resume(array $arguments, ResumeEntry $resume): string
    {
        $answer = ResumeStatus::Resolved === $resume->status && \is_array($resume->payload) && \is_string($resume->payload['answer'] ?? null)
            ? trim($resume->payload['answer'])
            : '';
        if ('' === $answer) {
            return 'The speaker skipped the question: go on with what you know.';
        }

        return \sprintf('The speaker answered "%s": %s', \is_string($arguments['question'] ?? null) ? $arguments['question'] : '', $answer);
    }
}
