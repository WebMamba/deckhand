<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\ProjectFileRefused;
use App\Deck\SlidevProject;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'read_file',
    description: 'Read a text file of the Slidev project, before changing it.',
)]
final readonly class ReadFile
{
    public function __construct(
        private SlidevProject $project,
    ) {
    }

    /**
     * @param string $path The file, relative to the project, like "style.css" or "layouts/cover.vue".
     */
    public function __invoke(string $path): string
    {
        try {
            return $this->project->read($path);
        } catch (ProjectFileRefused $e) {
            return $e->getMessage();
        }
    }
}
