<?php

declare(strict_types=1);

namespace App\Controller;

use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** The page: Slidev full screen, Deckhand's chat on top; on an empty deck, Deckhand speaks first. */
final class DeckController extends AbstractController
{
    #[Route('/', name: 'deck', methods: ['GET'])]
    public function __invoke(#[Autowire(env: 'SLIDEV_URL')] string $slidevUrl, Deck $deck, DeckFile $file): Response
    {
        $file->load($deck);

        return $this->render('deck/index.html.twig', ['slidev_url' => $slidevUrl, 'new_talk' => [] === $deck->slides]);
    }
}
