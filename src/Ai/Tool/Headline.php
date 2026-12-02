<?php

declare(strict_types=1);

namespace App\Ai\Tool;

/** A slide's first heading, or its first line: how the speaker recognises it. */
final class Headline
{
    public static function of(string $markdown): string
    {
        foreach (explode("\n", $markdown) as $line) {
            $line = trim(ltrim(trim($line), '#'));
            if ('' !== $line) {
                return mb_strimwidth($line, 0, 80, '…');
            }
        }

        return '(empty slide)';
    }
}
