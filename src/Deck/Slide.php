<?php

declare(strict_types=1);

namespace App\Deck;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * One slide of the deck: a Slidev layout and the Markdown that fills it. The id lives in
 * the slide's frontmatter, so it survives edits made in the IDE.
 */
final class Slide
{
    /**
     * @param array<string, mixed> $frontmatter the slide's other frontmatter keys (class, transition…), kept as they are
     */
    public function __construct(
        #[Assert\NotBlank]
        public string $id,
        #[Assert\NotBlank]
        public string $layout = 'default',
        public string $markdown = '',
        public array $frontmatter = [],
    ) {
    }
}
