<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'add_slide',
    description: <<<'TXT'
Add a slide to the deck. Slidev shows it at once, behind the chat. One call per slide, in
the order of the talk.
TXT,
)]
final readonly class AddSlide
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
    ) {
    }

    /**
     * @param string   $layout   Slidev layout: "cover", "section", "default", "center", "two-cols", "quote", "fact", "statement" or "end".
     * @param string   $markdown The slide's Markdown, without frontmatter (Slidev syntax: `::right::` for two-cols, fenced code, Mermaid…).
     * @param int|null $page     Optional page to insert it at, from 1; appended when omitted.
     */
    public function __invoke(string $layout, string $markdown, ?int $page = null): string
    {
        $slide = $this->deck->add($layout, $markdown, null === $page ? null : $page - 1);
        $this->file->save($this->deck);

        return \sprintf('Added slide %s at page %d.', $slide->id, $this->deck->page($slide->id));
    }
}
