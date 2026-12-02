<?php

declare(strict_types=1);

namespace App\Tests\Deck;

use App\Deck\Theme;
use App\Deck\ThemeLibrary;
use PHPUnit\Framework\TestCase;

final class ThemeLibraryTest extends TestCase
{
    private string $path;
    private ThemeLibrary $library;

    protected function setUp(): void
    {
        $this->path = sys_get_temp_dir().'/deckhand-themes-'.bin2hex(random_bytes(4)).'.json';
        $this->library = new ThemeLibrary($this->path);
    }

    protected function tearDown(): void
    {
        @unlink($this->path);
    }

    public function testItKeepsTheThemesForTheNextDecks(): void
    {
        self::assertSame('None yet.', $this->library->describe());

        $this->library->save(new Theme('acme', '#0f172a', '#f8fafc', '#94a3b8', '#e30613'));
        $this->library->save(new Theme('acme', '#ffffff', '#111111', '#555555', '#e30613'));
        $this->library->save(new Theme('sunny', '#fff8e1', '#3e2723', '#6d4c41', '#e65100', stars: true));

        self::assertSame(['acme', 'sunny'], array_keys(new ThemeLibrary($this->path)->all()));
        self::assertSame('#ffffff', $this->library->get('acme')?->background);
        self::assertStringContainsString('- sunny: background #fff8e1', $this->library->describe());
        self::assertNull($this->library->get('nope'));
    }
}
