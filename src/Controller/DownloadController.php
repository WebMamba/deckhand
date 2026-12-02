<?php

declare(strict_types=1);

namespace App\Controller;

use App\Deck\Deck;
use App\Deck\DeckFile;
use App\Deck\PdfExport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

/** The download button: the deck as Slidev prints it, named after the talk. */
final readonly class DownloadController
{
    #[Route('/deck.pdf', name: 'deck_download', methods: ['GET'])]
    public function __invoke(Deck $deck, DeckFile $file, PdfExport $export, SluggerInterface $slugger): BinaryFileResponse
    {
        $file->load($deck);
        $name = $slugger->slug('' !== $deck->title ? $deck->title : 'deck')->lower();

        return new BinaryFileResponse($export->export())
            ->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $name.'.pdf')
            ->deleteFileAfterSend();
    }
}
