<?php

declare(strict_types=1);

namespace App\Tests\Deck;

use App\Deck\Theme;
use PHPUnit\Framework\TestCase;

final class ThemeTest extends TestCase
{
    public function testItWritesAndReadsItsHeadmatterConfig(): void
    {
        $theme = new Theme('acme', '#0F172A', '#F8FAFC', '#94A3B8', '#E30613', '#7F1D1D', 'Inter', 'Inter', true);

        self::assertEquals($theme, Theme::fromConfig($theme->toConfig()));
        self::assertSame(['deck' => 'acme', 'colors' => ['background' => '#0f172a', 'text' => '#f8fafc', 'muted' => '#94a3b8', 'accent' => '#e30613', 'glow' => '#7f1d1d'], 'fonts' => ['heading' => 'Inter', 'body' => 'Inter'], 'stars' => true], $theme->toConfig());
    }

    public function testAConfigWithoutColorsIsNotACustomTheme(): void
    {
        self::assertNull(Theme::fromConfig(['deck' => 'paper']));
        self::assertNull(Theme::fromConfig(['deck' => 'acme', 'colors' => ['background' => 'red']]));
    }

    public function testItSaysWhatIsWrongWithIt(): void
    {
        $theme = new Theme('Acme Corp!', '#ffffff', '#eeeeee', '#999999', '#ffff00', null, 'Inter;}', 'Inter');

        $problems = $theme->problems();

        self::assertContains('the name must be 2 to 30 lowercase letters, digits or dashes (e.g. "acme-dark")', $problems);
        self::assertContains('the text on the background has a contrast of 1.2:1; it needs at least 4.5:1', $problems);
        self::assertContains('the accent on the background has a contrast of 1.1:1; it needs at least 3:1', $problems);
        self::assertContains('"Inter;}" is not a Google Fonts family name', $problems);
    }

    public function testAReadableThemeHasNoProblem(): void
    {
        self::assertSame([], new Theme('acme', '#0f172a', '#f8fafc', '#94a3b8', '#f97316')->problems());
    }

    public function testColoursMustBeHex(): void
    {
        self::assertContains('the background must be a hex colour like "#1a2b3c", not "navy"', new Theme('acme', 'navy', '#fff', '#999', '#f00')->problems());
    }
}
