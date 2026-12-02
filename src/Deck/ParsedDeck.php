<?php

declare(strict_types=1);

namespace App\Deck;

/** What SlidevMarkdown read in a slides.md. */
final readonly class ParsedDeck
{
    /**
     * @param array<string, mixed> $headmatter  the deck's settings (theme, title, fonts…)
     * @param list<Slide>          $slides
     * @param bool                 $idsAssigned whether some slides had no id and got one: the file needs writing back
     */
    public function __construct(
        public array $headmatter,
        public array $slides,
        public bool $idsAssigned = false,
    ) {
    }
}
