<?php

declare(strict_types=1);

namespace App\Deck;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Process\Process;

/**
 * The deck as a PDF: what `slidev export` prints of slides.md, with a headless Chromium
 * (playwright-chromium). It takes some seconds.
 */
final readonly class PdfExport
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/slidev')]
        private string $slidevDir,
    ) {
    }

    /** @return string the path of the PDF, a temporary file the caller deletes */
    public function export(): string
    {
        // Slidev wants the .pdf extension: the name tempnam() reserved is only borrowed.
        $reserved = tempnam(sys_get_temp_dir(), 'deckhand-');
        unlink($reserved);
        $pdf = $reserved.'.pdf';

        (new Process(['npx', 'slidev', 'export', 'slides.md', '--output', $pdf, '--timeout', '60000'], $this->slidevDir, timeout: 180))
            ->mustRun();

        return $pdf;
    }
}
