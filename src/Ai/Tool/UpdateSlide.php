<?php

declare(strict_types=1);

namespace App\Ai\Tool;

use App\Deck\Deck;
use App\Deck\DeckFile;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    name: 'update_slide',
    description: <<<'TXT'
Rewrite one slide of the deck, by its id: its Markdown, its layout, or both. Use it for
any change to an existing slide, rather than removing and adding it again.
TXT,
)]
final readonly class UpdateSlide
{
    public function __construct(
        private Deck $deck,
        private DeckFile $file,
    ) {
    }

    /**
     * @param string      $id       The slide's id, as given in the deck (e.g. "s4").
     * @param string|null $markdown The slide's whole new Markdown, without frontmatter; omit to keep it.
     * @param string|null $layout   The new Slidev layout; omit to keep it.
     */
    public function __invoke(string $id, ?string $markdown = null, ?string $layout = null): string
    {
        if (null === $this->deck->update($id, $markdown, $layout)) {
            return \sprintf('There is no slide "%s" in the deck, so nothing changed.', $id);
        }
        $this->file->save($this->deck);

        return \sprintf('Updated slide %s (page %d).', $id, $this->deck->page($id));
    }
}
