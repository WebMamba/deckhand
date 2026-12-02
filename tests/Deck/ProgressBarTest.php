<?php

declare(strict_types=1);

namespace App\Tests\Deck;

use App\Deck\ProgressBar;
use PHPUnit\Framework\TestCase;

final class ProgressBarTest extends TestCase
{
    public function testByDefaultADotMovesAlongALine(): void
    {
        self::assertSame(['track' => 'line', 'traveller' => 'dot', 'flip' => false], new ProgressBar()->toConfig());
    }

    public function testADeckMadeWithTheBoatOnTheWavesGetsTheLineAndTheDot(): void
    {
        self::assertEquals(new ProgressBar(), ProgressBar::fromConfig(['track' => 'waves', 'traveller' => 'boat']));
        self::assertEquals(new ProgressBar('dots', '🚀'), ProgressBar::fromConfig(['track' => 'dots', 'traveller' => '🚀']));
    }

    public function testItReadsBackWhatItWrites(): void
    {
        $bar = new ProgressBar('dots', '🚀', true);

        self::assertEquals($bar, ProgressBar::fromConfig($bar->toConfig()));
    }

    public function testWhatItCannotShowFallsBackToTheDefault(): void
    {
        self::assertEquals(new ProgressBar(), ProgressBar::fromConfig(['track' => 'zigzag', 'traveller' => '<script>']));
        self::assertEquals(new ProgressBar(), ProgressBar::fromConfig(null));
    }

    public function testItSaysWhatIsWrong(): void
    {
        self::assertSame(['"zigzag" is not a track: use line, dots or none'], new ProgressBar('zigzag')->problems());
        self::assertSame(['the traveller must be "dot" or one or two emojis, not "a very long text"'], new ProgressBar(traveller: 'a very long text')->problems());
        self::assertSame([], new ProgressBar('line', '🐌')->problems());
    }
}
