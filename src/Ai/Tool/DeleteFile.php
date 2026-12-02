<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\ProjectFileRefused;
use App\Deck\SlidevProject;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'delete_file',
    description: 'Delete a file or a folder of the Slidev project.',
)]
final readonly class DeleteFile
{
    public function __construct(
        private SlidevProject $project,
    ) {
    }

    /**
     * @param string $path The file or folder, relative to the project.
     */
    public function __invoke(string $path): string
    {
        try {
            $this->project->delete($path);

            return \sprintf('Deleted %s.', $path);
        } catch (ProjectFileRefused $e) {
            return $e->getMessage();
        }
    }
}
