<?php

declare(strict_types=1);

namespace App\Deck;

use Symfony\Component\Yaml\Exception\ParseException;
use Symfony\Component\Yaml\Yaml;

/**
 * Reads and writes the slides.md Slidev serves, following Slidev's rules for what
 * Deckhand and a human in their IDE write: slides split on `---` lines (not inside a code
 * block), a slide may open with a YAML frontmatter, and the first slide's frontmatter is
 * the deck's headmatter too.
 */
final class SlidevMarkdown
{
    /** Keys of the first block that set up the deck rather than the first slide. */
    private const array HEADMATTER_KEYS = [
        'theme', 'title', 'titleTemplate', 'info', 'author', 'keywords', 'presenter', 'download',
        'exportFilename', 'export', 'highlighter', 'lineNumbers', 'monaco', 'colorSchema',
        'routerMode', 'aspectRatio', 'canvasWidth', 'themeConfig', 'favicon', 'fonts', 'defaults',
        'drawings', 'htmlAttrs', 'transition', 'mdc', 'css', 'contextMenu', 'wakeLock', 'seoMeta',
        'addons', 'remoteAssets', 'selectable', 'record', 'duration', 'timer',
    ];

    /** What Slidev shows while the deck has no slide: it needs one. */
    private const string PLACEHOLDER = 'deckhand';

    public function parse(string $markdown): ParsedDeck
    {
        $blocks = $this->blocks(str_replace("\r\n", "\n", $markdown));

        $headmatter = [];
        $raw = [];
        foreach ($blocks as $i => [$frontmatter, $body]) {
            if (0 === $i) {
                $headmatter = array_intersect_key($frontmatter, array_flip(self::HEADMATTER_KEYS));
                $frontmatter = array_diff_key($frontmatter, $headmatter);
            }
            if ('placeholder' === ($frontmatter[self::PLACEHOLDER] ?? null)) {
                continue;
            }
            if (0 === $i && [] === $frontmatter && '' === $body) {
                continue; // a file holding only a headmatter
            }
            $raw[] = [$frontmatter, $body];
        }

        $next = 1 + max([0, ...array_map(static fn (array $r): int => self::number($r[0]['id'] ?? null), $raw)]);
        $assigned = false;
        $slides = [];
        foreach ($raw as [$frontmatter, $body]) {
            $id = \is_string($frontmatter['id'] ?? null) && '' !== $frontmatter['id'] ? $frontmatter['id'] : null;
            if (null === $id) {
                $id = 's'.$next++;
                $assigned = true;
            }
            $layout = \is_string($frontmatter['layout'] ?? null) ? $frontmatter['layout'] : 'default';
            unset($frontmatter['id'], $frontmatter['layout']);
            $slides[] = new Slide($id, $layout, $body, $frontmatter);
        }

        return new ParsedDeck($headmatter, $slides, $assigned);
    }

    /**
     * @param array<string, mixed> $headmatter
     * @param list<Slide>          $slides
     */
    public function dump(array $headmatter, array $slides): string
    {
        if ([] === $slides) {
            return $this->block([...$headmatter, 'layout' => 'cover', self::PLACEHOLDER => 'placeholder'], "# {$this->title($headmatter)}\n\nAsk Deckhand for a talk ⌘K");
        }

        $out = [];
        foreach ($slides as $i => $slide) {
            $frontmatter = ['id' => $slide->id, 'layout' => $slide->layout, ...$slide->frontmatter];
            $out[] = $this->block(0 === $i ? [...$headmatter, ...$frontmatter] : $frontmatter, $slide->markdown);
        }

        return implode("\n", $out);
    }

    /** @param array<string, mixed> $frontmatter */
    private function block(array $frontmatter, string $body): string
    {
        return "---\n".Yaml::dump($frontmatter, 4, 2)."---\n\n".trim($body)."\n";
    }

    /**
     * @return list<array{array<string, mixed>, string}> each slide's frontmatter and body
     */
    private function blocks(string $markdown): array
    {
        $lines = explode("\n", $markdown);
        $chunks = [[]];
        $fence = null;
        foreach ($lines as $line) {
            if (preg_match('/^\s*(```+|~~~+)/', $line, $m)) {
                if (null === $fence) {
                    $fence = $m[1];
                } elseif (str_starts_with(ltrim($line), $fence)) {
                    $fence = null;
                }
            }
            if (null === $fence && preg_match('/^---\s*$/', $line)) {
                $chunks[] = [];
                continue;
            }
            $chunks[\count($chunks) - 1][] = $line;
        }

        // A file opening on `---` starts with an empty chunk before it.
        if ('' === trim(implode("\n", $chunks[0])) && \count($chunks) > 1) {
            array_shift($chunks);
        }

        // A chunk that parses as a YAML mapping, followed by another one, is a frontmatter.
        $blocks = [];
        for ($i = 0, $n = \count($chunks); $i < $n; ++$i) {
            $frontmatter = $i + 1 < $n ? $this->frontmatter($chunks[$i]) : null;
            if (null !== $frontmatter) {
                $blocks[] = [$frontmatter, trim(implode("\n", $chunks[$i + 1]))];
                ++$i;
            } else {
                $blocks[] = [[], trim(implode("\n", $chunks[$i]))];
            }
        }

        return $blocks;
    }

    /**
     * @param list<string> $lines
     *
     * @return array<string, mixed>|null
     */
    private function frontmatter(array $lines): ?array
    {
        $yaml = implode("\n", $lines);
        if ('' === trim($yaml)) {
            return null;
        }
        try {
            $data = Yaml::parse($yaml);
        } catch (ParseException) {
            return null;
        }

        return \is_array($data) && !array_is_list($data) ? $data : null;
    }

    /** @param array<string, mixed> $headmatter */
    private function title(array $headmatter): string
    {
        return \is_string($headmatter['title'] ?? null) ? $headmatter['title'] : 'Deckhand';
    }

    private static function number(mixed $id): int
    {
        return \is_string($id) && preg_match('/^s(\d+)$/', $id, $m) ? (int) $m[1] : 0;
    }
}
