<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\ProjectFileRefused;
use App\Deck\SlidevProject;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'list_files',
    description: 'List the files of the Slidev project (all of it, or one folder), with their sizes. Dependencies are not shown: they are out of reach.',
)]
final readonly class ListFiles
{
    public function __construct(
        private SlidevProject $project,
    ) {
    }

    /**
     * @param string $folder A folder of the project, like "layouts"; empty for the whole project.
     */
    public function __invoke(string $folder = ''): string
    {
        try {
            return $this->project->list($folder);
        } catch (ProjectFileRefused $e) {
            return $e->getMessage();
        }
    }
}
