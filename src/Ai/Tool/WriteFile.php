<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\ProjectFileRefused;
use App\Deck\SlidevProject;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'write_file',
    description: <<<'TXT'
Create a file of the Slidev project, or replace one whole: a component, a layout, a style,
a setup file, a config. Its folders are created as needed. Slidev picks the change up at
once. For a small change to an existing file, prefer edit_file.
TXT,
)]
final readonly class WriteFile
{
    public function __construct(
        private SlidevProject $project,
    ) {
    }

    /**
     * @param string $path     The file, relative to the project, like "components/Callout.vue".
     * @param string $contents The whole content of the file.
     */
    public function __invoke(string $path, string $contents): string
    {
        try {
            return \sprintf($this->project->write($path, $contents) ? 'Created %s.' : 'Replaced %s.', $path);
        } catch (ProjectFileRefused $e) {
            return $e->getMessage();
        }
    }
}
