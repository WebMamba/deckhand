<?php

declare(strict_types=1);

namespace App\Tests\Ai\Tool;

use AgUi\Bridge\SymfonyAi\Interrupt\Interrupt;
use AgUi\Bundle\Component\ComponentActivityFactory;
use AgUi\Run\ResumeEntry;
use AgUi\Run\ResumeStatus;
use App\Ai\Tool\AskSpeaker;
use App\Ai\Tool\ChooseTheme;
use App\Ai\Tool\CreateTheme;
use App\Ai\Tool\ProposeOutline;
use App\Ai\Tool\SetDeckTheme;
use App\Deck\Deck;
use App\Deck\DeckFile;
use App\Deck\SlidevMarkdown;
use App\Deck\Theme;
use App\Deck\ThemeLibrary;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Filesystem\Filesystem;

/** The way into a new talk: questions, a look, then an outline the speaker may edit. */
final class NewTalkTest extends KernelTestCase
{
    private string $dir;
    private Deck $deck;
    private DeckFile $file;
    private ThemeLibrary $library;
    private ComponentActivityFactory $activities;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/deckhand-new-talk-'.bin2hex(random_bytes(4));
        $this->deck = new Deck();
        $this->file = new DeckFile(new SlidevMarkdown(), $this->dir.'/slides.md');
        $this->library = new ThemeLibrary($this->dir.'/themes.json');
        $this->activities = self::getContainer()->get(ComponentActivityFactory::class);
    }

    protected function tearDown(): void
    {
        new Filesystem()->remove($this->dir);
        parent::tearDown();
    }

    public function testAQuestionShowsItsSuggestionsAndAsksForAnAnswer(): void
    {
        $interrupt = new AskSpeaker($this->activities)('Who is the audience?', ['Symfony beginners', 'Seasoned developers']);

        self::assertSame(Interrupt::INPUT_REQUIRED, $interrupt->reason);
        self::assertSame(['answer'], $interrupt->responseSchema['required'] ?? null, 'the chat field answers it with { answer }');
        $html = $interrupt->activity?->content['html'] ?? '';
        self::assertStringContainsString('Who is the audience?', $html);
        self::assertStringContainsString('data-ag-ui-answer-param="Symfony beginners"', $html);
        self::assertStringNotContainsString('<textarea', $html, 'a free answer is typed in the chat field');
    }

    public function testTheSpeakersAnswerGoesBackToTheAgent(): void
    {
        $tool = new AskSpeaker($this->activities);
        $arguments = ['question' => 'How long is the talk?'];

        self::assertSame('The speaker answered "How long is the talk?": 20 minutes, with questions.', $tool->resume($arguments, $this->answer(['answer' => ' 20 minutes, with questions. '])));
        self::assertStringContainsString('skipped', $tool->resume($arguments, $this->answer(['answer' => ''])));
        self::assertStringContainsString('skipped', $tool->resume($arguments, new ResumeEntry('i1', ResumeStatus::Cancelled)));
    }

    public function testThemeChoiceShowsEveryThemeTheSpeakerCanPick(): void
    {
        $this->library->save(new Theme('acme', '#101820', '#f2f2f2', '#9aa5b1', '#fee715'));

        $interrupt = $this->chooseTheme()('paper');

        self::assertSame([...Deck::themes(), 'acme', 'own'], $interrupt->responseSchema['properties']['theme']['enum'] ?? null);
        $html = $interrupt->activity?->content['html'] ?? '';
        foreach ([...Deck::themes(), 'acme'] as $theme) {
            self::assertStringContainsString(\sprintf('data-ag-ui-theme-param="%s"', $theme), $html);
        }
        self::assertStringContainsString('data-recommended', $html);
    }

    public function testTheThemeThePickedIsAppliedToTheDeck(): void
    {
        $result = $this->chooseTheme()->resume([], $this->answer(['theme' => 'terminal']));

        self::assertSame('The speaker picked the terminal theme, now applied to the deck.', $result);
        self::assertSame('terminal', $this->deck->theme);
        self::assertStringContainsString('deck: terminal', (string) file_get_contents($this->dir.'/slides.md'));
    }

    public function testNoThemePickedLeavesTheLookAsItIs(): void
    {
        $result = $this->chooseTheme()->resume([], new ResumeEntry('i1', ResumeStatus::Cancelled));

        self::assertStringContainsString('kept the current theme', $result);
        self::assertFileDoesNotExist($this->dir.'/slides.md');
    }

    public function testThemeChoiceOffersATheSpeakersOwn(): void
    {
        $interrupt = $this->chooseTheme()('night');

        self::assertContains('own', $interrupt->responseSchema['properties']['theme']['enum'] ?? []);
        self::assertStringContainsString('data-ag-ui-theme-param="own"', $interrupt->activity?->content['html'] ?? '');
    }

    public function testPickingTheirOwnThemeLeadsToItsQuestionsAndAppliesNothingYet(): void
    {
        $result = $this->chooseTheme()->resume([], $this->answer(['theme' => 'own']));

        self::assertStringContainsString('ask_speaker', $result);
        self::assertStringContainsString('create_theme', $result);
        self::assertSame('night', $this->deck->theme);
        self::assertFileDoesNotExist($this->dir.'/slides.md');
    }

    public function testADesignedThemeIsShownForTheSpeakerToKeepOrAdjust(): void
    {
        $interrupt = $this->createTheme()('neon-80s', '#140028', '#fdf4ff', '#c4b5fd', '#ff2bd6', headingFont: 'Monoton', bodyFont: 'Inter');

        self::assertInstanceOf(Interrupt::class, $interrupt);
        self::assertSame(['approved'], $interrupt->responseSchema['required'] ?? null);
        $html = $interrupt->activity?->content['html'] ?? '';
        self::assertStringContainsString('neon-80s', $html);
        self::assertStringContainsString('data-ag-ui-approved-param="true"', $html);
        self::assertStringContainsString('data-ag-ui-approved-param="false"', $html);
        self::assertSame([], $this->library->all(), 'nothing is kept before the speaker says so');
        self::assertSame('night', $this->deck->theme);
    }

    public function testAThemeTheSpeakerKeepsIsAppliedAndSavedForTheirNextDecks(): void
    {
        $arguments = ['name' => 'neon-80s', 'background' => '#140028', 'text' => '#fdf4ff', 'muted' => '#c4b5fd', 'accent' => '#ff2bd6', 'headingFont' => 'Monoton', 'bodyFont' => 'Inter'];

        $result = $this->createTheme()->resume($arguments, $this->answer(['approved' => true]));

        self::assertStringContainsString('kept', $result);
        self::assertSame('neon-80s', $this->deck->theme);
        self::assertSame('#ff2bd6', $this->library->get('neon-80s')?->accent);
        self::assertStringContainsString("accent: '#ff2bd6'", (string) file_get_contents($this->dir.'/slides.md'));
    }

    public function testAThemeToAdjustIsNeitherAppliedNorSaved(): void
    {
        $result = $this->createTheme()->resume(['name' => 'neon-80s', 'background' => '#140028', 'text' => '#fdf4ff', 'muted' => '#c4b5fd', 'accent' => '#ff2bd6'], $this->answer(['approved' => false]));

        self::assertStringContainsString('adjust', $result);
        self::assertSame([], $this->library->all());
        self::assertFileDoesNotExist($this->dir.'/slides.md');
    }

    public function testUnreadableColoursAreRefusedBeforeAnyPreview(): void
    {
        $result = $this->createTheme()('grey', '#777777', '#888888', '#999999', '#aaaaaa');

        self::assertIsString($result);
        self::assertStringContainsString('Fix it and call create_theme again', $result);
    }

    public function testTheOutlineCardLetsTheSpeakerEditEveryPart(): void
    {
        $interrupt = new ProposeOutline($this->activities)('Async, at last', 20, ['Why async — the problem (3 slides)', 'The worker (4 slides)']);

        self::assertSame(['approved'], $interrupt->responseSchema['required'] ?? null);
        self::assertArrayHasKey('editedArgs', $interrupt->responseSchema['properties'] ?? []);
        $html = $interrupt->activity?->content['html'] ?? '';
        self::assertStringContainsString('data-outline-target="title" value="Async, at last"', $html);
        self::assertStringContainsString('data-outline-target="minutes" value="20"', $html);
        self::assertSame(2, substr_count($html, 'data-outline-target="part"'));
    }

    public function testTheOutlineTheSpeakerEditedIsTheOneToWrite(): void
    {
        $result = new ProposeOutline($this->activities)->resume(
            ['title' => 'Async, at last', 'minutes' => 20, 'parts' => ['Why async', 'The worker']],
            $this->answer(['approved' => true, 'editedArgs' => ['title' => 'Messenger, for real', 'minutes' => 30, 'parts' => ['Why async', ' ', 'Retries', 'The worker']]]),
        );

        self::assertStringContainsString('accepted', $result);
        self::assertStringContainsString('"Messenger, for real", 30 minutes', $result);
        self::assertStringContainsString("1. Why async\n2. Retries\n3. The worker", $result);
    }

    public function testAnOutlineAcceptedAsProposedIsWrittenAsProposed(): void
    {
        $result = new ProposeOutline($this->activities)->resume(
            ['title' => 'Async, at last', 'minutes' => 20, 'parts' => ['Why async', 'The worker']],
            $this->answer(['approved' => true]),
        );

        self::assertStringContainsString("\"Async, at last\", 20 minutes, in these parts:\n1. Why async\n2. The worker", $result);
    }

    public function testADeclinedOutlineWritesNothing(): void
    {
        $result = new ProposeOutline($this->activities)->resume(['title' => 'Async'], $this->answer(['approved' => false, 'title' => 'Async']));

        self::assertStringContainsString('declined', $result);
    }

    private function createTheme(): CreateTheme
    {
        return new CreateTheme($this->deck, $this->file, $this->library, $this->activities);
    }

    private function chooseTheme(): ChooseTheme
    {
        return new ChooseTheme($this->activities, $this->library, new SetDeckTheme($this->deck, $this->file, $this->library));
    }

    /** @param array<string, mixed> $payload */
    private function answer(array $payload): ResumeEntry
    {
        return new ResumeEntry('i1', ResumeStatus::Resolved, $payload);
    }
}
