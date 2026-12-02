<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\ProjectFileRefused;
use App\Deck\SlidevProject;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'edit_file',
    description: <<<'TXT'
Change part of a file of the Slidev project: replace one exact piece of its text with
another. The piece must appear once in the file; read the file first.
TXT,
)]
final readonly class EditFile
{
    public function __construct(
        private SlidevProject $project,
    ) {
    }

    /**
     * @param string $path The file, relative to the project.
     * @param string $old  The exact text to replace, appearing once in the file.
     * @param string $new  The text that replaces it.
     */
    public function __invoke(string $path, string $old, string $new): string
    {
        try {
            $this->project->edit($path, $old, $new);

            return \sprintf('Changed %s.', $path);
        } catch (ProjectFileRefused $e) {
            return $e->getMessage();
        }
    }
}
