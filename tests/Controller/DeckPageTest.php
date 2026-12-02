<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Deck\DeckFile;
use App\Deck\SlidevMarkdown;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Filesystem\Filesystem;

final class DeckPageTest extends WebTestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/deckhand-page-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->dir);
        parent::tearDown();
    }

    public function testOnAnEmptyDeckDeckhandAsksWhatTheTalkIsAbout(): void
    {
        $client = self::createClient();
        self::getContainer()->set(DeckFile::class, new DeckFile(new SlidevMarkdown(), $this->dir.'/slides.md'));

        $client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('[data-chat-target="placeholder"]', 'What do you want to talk about?');
    }

    public function testOnADeckWithSlidesDeckhandAsksWhatToChange(): void
    {
        new Filesystem()->dumpFile($this->dir.'/slides.md', "---\ntitle: Talk\nid: s1\nlayout: cover\n---\n\n# Talk\n");
        $client = self::createClient();
        self::getContainer()->set(DeckFile::class, new DeckFile(new SlidevMarkdown(), $this->dir.'/slides.md'));

        $client->request('GET', '/');

        self::assertSelectorTextContains('[data-chat-target="placeholder"]', 'Tell me what to change');
    }
}
