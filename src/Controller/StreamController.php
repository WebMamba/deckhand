<?php

declare(strict_types=1);

namespace App\Controller;

use AgUi\Bridge\SymfonyAi\AgUi;
use AgUi\Bridge\SymfonyAi\Exception\InvalidStateException;
use AgUi\Bundle\Http\AgUiResponse;
use AgUi\Run\RunAgentInput;
use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\AI\Agent\AgentInterface;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * The AG-UI endpoint: a RunAgentInput in, Deckhand's event stream out, with the deck as
 * the shared state.
 *
 * slides.md is the source of truth, not the browser: the speaker may have edited it in
 * their IDE since the last run. So the deck is read from the file, the browser's state is
 * dropped, and the run's STATE_SNAPSHOT brings the browser up to date.
 */
final readonly class StreamController
{
    #[Route('/agent/stream', name: 'agent_stream', methods: ['POST'])]
    public function __invoke(RunAgentInput $input, AgentInterface $deckhand, AgUi $agUi, Deck $deck, DeckFile $file): AgUiResponse
    {
        $file->load($deck);
        $data = $input->toArray();
        unset($data['state']);

        try {
            return new AgUiResponse($agUi->run(RunAgentInput::fromArray($data), $deckhand, state: $deck, options: ['max_tokens' => 16000, 'thinking' => ['type' => 'adaptive']]));
        } catch (InvalidStateException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }
    }
}
