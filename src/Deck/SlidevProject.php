<?php

declare(strict_types=1);

namespace App\Deck;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * The slidev/ folder, as the agent's file tools see it: everything Slidev reads, minus its
 * dependencies and generated folders, which are out of reach, and the deck's own files,
 * which only the deck tools write (ADR 0003). Every path is resolved, symlinks included,
 * before anything is read or written: one that leads out of the folder is refused.
 */
final readonly class SlidevProject
{
    /** Out of reach, read or write, wherever they appear. */
    private const array OUT_OF_REACH = ['node_modules', '.slidev', 'dist'];

    /** Out of reach at the project's root: installing packages is the speaker's gesture. */
    private const array DEPENDENCIES = ['package.json', 'package-lock.json'];

    /** Readable, but written by the deck tools, which tell the browser (a STATE_DELTA). */
    private const array DECK_FILES = ['slides.md' => 'the slide tools', 'themes.json' => 'create_theme'];

    private const int MAX_READ = 200_000;
    private const int MAX_LISTED = 300;

    public function __construct(
        #[Autowire('%kernel.project_dir%/slidev')]
        private string $root,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /** The project's files under $dir, one per line with its size. */
    public function list(string $dir = ''): string
    {
        $base = '' === trim($dir, '/ ') ? $this->root : $this->resolve($dir);
        if (!is_dir($base)) {
            throw new ProjectFileRefused(\sprintf('"%s" is not a folder of the Slidev project.', $dir));
        }

        $lines = [];
        $files = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
                fn (\SplFileInfo $file): bool => null === $this->refusal($this->relative($file->getPathname()), false),
            ),
        );
        foreach ($files as $file) {
            if (\count($lines) === self::MAX_LISTED) {
                $lines[] = '… and more: list a subfolder.';
                break;
            }
            $lines[] = \sprintf('%s (%d bytes)', $this->relative($file->getPathname()), $file->getSize());
        }
        sort($lines);

        return [] === $lines ? 'No files.' : implode("\n", $lines);
    }

    public function read(string $path): string
    {
        $full = $this->resolve($path);
        if (!is_file($full)) {
            throw new ProjectFileRefused(\sprintf('There is no file "%s" in the Slidev project.', $path));
        }
        if (filesize($full) > self::MAX_READ) {
            throw new ProjectFileRefused(\sprintf('"%s" is too big to read (over %d bytes).', $path, self::MAX_READ));
        }
        $contents = $this->filesystem->readFile($full);
        if (!mb_check_encoding($contents, 'UTF-8')) {
            throw new ProjectFileRefused(\sprintf('"%s" is not a text file.', $path));
        }

        return $contents;
    }

    /** @return bool whether the file is new */
    public function write(string $path, string $contents): bool
    {
        $full = $this->resolve($path, writing: true);
        if (is_dir($full)) {
            throw new ProjectFileRefused(\sprintf('"%s" is a folder.', $path));
        }
        $new = !file_exists($full);
        $this->filesystem->dumpFile($full, $contents);

        return $new;
    }

    /** Replaces the one occurrence of $old with $new. */
    public function edit(string $path, string $old, string $new): void
    {
        $contents = $this->read($path);
        $found = '' === $old ? 0 : substr_count($contents, $old);
        if (1 !== $found) {
            throw new ProjectFileRefused(0 === $found
                ? \sprintf('The text to replace is not in "%s": read it again.', $path)
                : \sprintf('The text to replace appears %d times in "%s": give more of it, so it appears once.', $found, $path));
        }

        $this->write($path, str_replace($old, $new, $contents));
    }

    public function delete(string $path): void
    {
        $full = $this->resolve($path, writing: true);
        if (realpath($full) === realpath($this->root) || !file_exists($full) && !is_link($full)) {
            throw new ProjectFileRefused(\sprintf('There is no "%s" to delete in the Slidev project.', $path));
        }
        $this->filesystem->remove($full);
    }

    /** The absolute path of a project file, once sure the tools may touch it. */
    private function resolve(string $path, bool $writing = false): string
    {
        $path = trim(str_replace('\\', '/', $path));
        if ('' === $path || str_starts_with($path, '/') || str_contains($path, ':') || \in_array('..', explode('/', $path), true)) {
            throw new ProjectFileRefused(\sprintf('"%s" is not a path inside the Slidev project: give one relative to it, like "components/Box.vue".', $path));
        }
        $path = implode('/', array_filter(explode('/', $path), fn (string $part): bool => '' !== $part && '.' !== $part));
        if (null !== $refusal = $this->refusal($path, $writing)) {
            throw new ProjectFileRefused($refusal);
        }

        // Where it really leads, through any symlink on the way.
        $full = $this->root.'/'.$path;
        if (is_link($full) && false === realpath($full)) {
            throw new ProjectFileRefused(\sprintf('"%s" is a broken link.', $path));
        }
        $existing = $full;
        while (!file_exists($existing)) {
            $existing = \dirname($existing);
        }
        $real = (string) realpath($existing);
        $root = (string) realpath($this->root);
        if ($real !== $root && !str_starts_with($real, $root.'/')) {
            throw new ProjectFileRefused(\sprintf('"%s" leads out of the Slidev project.', $path));
        }
        $really = ltrim(substr($real, \strlen($root)).substr($full, \strlen($existing)), '/');
        if ('' !== $really && $really !== $path && null !== $refusal = $this->refusal($really, $writing)) {
            throw new ProjectFileRefused($refusal);
        }

        return $full;
    }

    /** Why the tools may not touch $path (relative to the project), or null. */
    private function refusal(string $path, bool $writing): ?string
    {
        $parts = explode('/', $path);
        if ([] !== array_intersect($parts, self::OUT_OF_REACH)) {
            return \sprintf('"%s" is out of reach: dependencies and generated files are not the agent\'s.', $path);
        }
        if (\in_array($path, self::DEPENDENCIES, true)) {
            return \sprintf('"%s" is out of reach: installing packages is the speaker\'s job. Use what is installed.', $path);
        }
        if ($writing && isset(self::DECK_FILES[$path])) {
            return \sprintf('"%s" is the deck\'s own file: change it with %s, which keep the chat in step.', $path, self::DECK_FILES[$path]);
        }

        return null;
    }

    private function relative(string $full): string
    {
        return ltrim(substr($full, \strlen($this->root)), '/');
    }
}
