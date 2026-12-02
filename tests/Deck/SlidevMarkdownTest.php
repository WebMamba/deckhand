<?php

declare(strict_types=1);

namespace App\Tests\Deck;

use App\Deck\Slide;
use App\Deck\SlidevMarkdown;
use PHPUnit\Framework\TestCase;

final class SlidevMarkdownTest extends TestCase
{
    private SlidevMarkdown $slidev;

    protected function setUp(): void
    {
        $this->slidev = new SlidevMarkdown();
    }

    public function testTheHeadmatterIsAlsoTheFirstSlidesFrontmatter(): void
    {
        $parsed = $this->slidev->parse(<<<'MD'
            ---
            theme: default
            title: Messenger in depth
            fonts:
              sans: Atkinson Hyperlegible
            id: s1
            layout: cover
            ---

            # Messenger in depth

            ---
            id: s2
            layout: section
            ---

            # Part 1
            MD);

        self::assertSame(['theme' => 'default', 'title' => 'Messenger in depth', 'fonts' => ['sans' => 'Atkinson Hyperlegible']], $parsed->headmatter);
        self::assertEquals([
            new Slide('s1', 'cover', '# Messenger in depth'),
            new Slide('s2', 'section', '# Part 1'),
        ], $parsed->slides);
    }

    public function testASlideWithoutFrontmatterIsTheDefaultLayout(): void
    {
        $parsed = $this->slidev->parse(<<<'MD'
            ---
            id: s1
            layout: cover
            ---

            # Title

            ---

            # Added in the IDE

            - a point
            MD);

        self::assertSame('default', $parsed->slides[1]->layout);
        self::assertSame("# Added in the IDE\n\n- a point", $parsed->slides[1]->markdown);
    }

    public function testASeparatorInsideACodeBlockSplitsNothing(): void
    {
        $parsed = $this->slidev->parse(<<<'MD'
            ---
            id: s1
            ---

            # Front matter in Markdown

            ```md
            ---
            title: hello
            ---
            ```
            MD);

        self::assertCount(1, $parsed->slides);
        self::assertStringContainsString("```md\n---\ntitle: hello\n---\n```", $parsed->slides[0]->markdown);
    }

    public function testSlidesWithoutAnIdGetTheNextFreeOne(): void
    {
        $parsed = $this->slidev->parse(<<<'MD'
            ---
            id: s4
            ---

            # One

            ---

            # Two

            ---
            layout: center
            ---

            # Three
            MD);

        self::assertSame(['s4', 's5', 's6'], array_map(static fn (Slide $s): string => $s->id, $parsed->slides));
        self::assertTrue($parsed->idsAssigned);
    }

    public function testOtherFrontmatterKeysAreKeptOnTheSlide(): void
    {
        $parsed = $this->slidev->parse(<<<'MD'
            ---
            title: Talk
            transition: fade
            id: s1
            class: text-left
            ---

            # One
            MD);

        self::assertSame(['title' => 'Talk', 'transition' => 'fade'], $parsed->headmatter);
        self::assertSame(['class' => 'text-left'], $parsed->slides[0]->frontmatter);
    }

    public function testWhatItWritesItReadsBack(): void
    {
        $headmatter = ['theme' => 'default', 'title' => 'Talk', 'fonts' => ['sans' => 'Atkinson Hyperlegible', 'mono' => 'JetBrains Mono']];
        $slides = [
            new Slide('s1', 'cover', "# Talk\n\nMathéo Daninos", ['class' => 'text-left']),
            new Slide('s2', 'default', "# Code\n\n```php\n\$a = 1;\n---\n```"),
            new Slide('s3', 'two-cols', "# Left\n\n::right::\n\n# Right"),
        ];

        $parsed = $this->slidev->parse($this->slidev->dump($headmatter, $slides));

        self::assertSame($headmatter, $parsed->headmatter);
        self::assertEquals($slides, $parsed->slides);
        self::assertFalse($parsed->idsAssigned);
    }

    public function testAnEmptyDeckIsAPlaceholderSlidevCanShowAndNoSlideOnceRead(): void
    {
        $markdown = $this->slidev->dump(['title' => 'Untitled'], []);

        self::assertStringContainsString('deckhand: placeholder', $markdown);
        self::assertSame([], $this->slidev->parse($markdown)->slides);
        self::assertSame(['title' => 'Untitled'], $this->slidev->parse($markdown)->headmatter);
    }
}
