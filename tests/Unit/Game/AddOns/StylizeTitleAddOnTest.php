<?php

declare(strict_types=1);

namespace BeachVolleybot\Tests\Unit\Game\AddOns;

use BeachVolleybot\Game\AddOns\StylizeTitleAddOn;
use BeachVolleybot\Game\Models\Game;
use BeachVolleybot\Game\Models\Player;
use BeachVolleybot\Game\Roster\Position;
use BeachVolleybot\Tests\Fixtures\CreatesGameMessageRecords;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class StylizeTitleAddOnTest extends TestCase
{
    use CreatesGameMessageRecords;

    private StylizeTitleAddOn $addOn;

    protected function setUp(): void
    {
        $this->addOn = new StylizeTitleAddOn();
    }

    // --- Time: bold + underline ---

    public function testTimeBecomesUnderline(): void
    {
        $game = $this->game(title: 'Beach Game 18:00');

        $this->transform($game);

        $this->assertSame('Beach Game __18:00__', $this->buildTitle($game));
    }

    public function testSingleDigitHourBecomesUnderline(): void
    {
        $game = $this->game(title: 'Beach Game 9:30');

        $this->transform($game);

        $this->assertSame('Beach Game __9:30__', $this->buildTitle($game));
    }

    public function testValueThatIsNotAClockTimeIsNotUnderlined(): void
    {
        $game = $this->game(title: 'Score 25:23, game 18:00');

        $this->transform($game);

        $this->assertSame('Score 25:23, game __18:00__', $this->buildTitle($game));
    }

    // --- Day of week: italic ---

    public function testDayOfWeekBecomesItalic(): void
    {
        $game = $this->game(title: 'Friday Game 18:00');

        $this->transform($game);

        $this->assertSame('_Friday_ Game __18:00__', $this->buildTitle($game));
    }

    public function testDayOfWeekCaseInsensitive(): void
    {
        $game = $this->game(title: 'saturday Game 18:00');

        $this->transform($game);

        $this->assertSame('_saturday_ Game __18:00__', $this->buildTitle($game));
    }

    // --- Date: italic ---

    public function testDateBecomesItalic(): void
    {
        $game = $this->game(title: 'Game 11.04 18:00');

        $this->transform($game);

        $this->assertSame('Game _11\.04_ __18:00__', $this->buildTitle($game));
    }

    public function testDateWithYearBecomesItalic(): void
    {
        $game = $this->game(title: 'Game 11.04.2026 18:00');

        $this->transform($game);

        $this->assertSame('Game _11\.04\.2026_ __18:00__', $this->buildTitle($game));
    }

    // --- Combined ---

    public function testDayDateAndTimeCombined(): void
    {
        $game = $this->game(title: 'Saturday, 11.04 Bogatell 18:00');

        $this->transform($game);

        $this->assertSame('_Saturday_, _11\.04_ Bogatell __18:00__', $this->buildTitle($game));
    }

    public function testRussianDayOfWeekBecomesItalic(): void
    {
        $game = $this->game(title: 'Суббота, 11.04 Bogatell 18:00');

        $this->transform($game);

        $this->assertSame('_Суббота_, _11\.04_ Bogatell __18:00__', $this->buildTitle($game));
    }

    public function testSpanishDayOfWeekBecomesItalic(): void
    {
        $game = $this->game(title: 'Sábado, 11.04 Bogatell 18:00');

        $this->transform($game);

        $this->assertSame('_Sábado_, _11\.04_ Bogatell __18:00__', $this->buildTitle($game));
    }

    // --- No special parts ---

    public function testPlainTitleIsEscaped(): void
    {
        $game = $this->game(title: 'Beach Game');

        $this->transform($game);

        $this->assertSame('Beach Game', $this->buildTitle($game));
    }

    public function testSpecialCharsEscaped(): void
    {
        $game = $this->game(title: 'Game (test) 18:00');

        $this->transform($game);

        $this->assertSame('Game \\(test\\) __18:00__', $this->buildTitle($game));
    }

    // --- Preserves text around styled parts ---

    public function testPreservesTextAroundTime(): void
    {
        $game = $this->game(title: 'Saturday Bogatell 10:15 volleyball');

        $this->transform($game);

        $this->assertSame('_Saturday_ Bogatell __10:15__ volleyball', $this->buildTitle($game));
    }

    // --- Player properties preserved ---

    public function testPlayerTimesUnchanged(): void
    {
        $game = $this->game(players: [
            $this->player(time: '19:00'),
        ]);

        $this->transform($game);

        $this->assertSame('19:00', $game->players[0]->getTime());
    }

    public function testPlayerAttributesPreserved(): void
    {
        $game = $this->game(players: [
            $this->player(telegramUserId: 42, number: 3, name: 'Alice', link: 'https://t.me/alice', volleyball: 2, net: 1, time: '20:00'),
        ]);

        $this->transform($game);

        $player = $game->players[0];

        $this->assertSame(42, $player->getTelegramUserId());
        $this->assertSame('3', $player->getPosition()->format());
        $this->assertSame('Alice', $player->getName());
        $this->assertSame('https://t.me/alice', $player->getLink());
        $this->assertSame(2, $player->getVolleyball());
        $this->assertSame(1, $player->getNet());
    }

    // --- Game properties preserved ---

    public function testGamePropertiesPreserved(): void
    {
        $game = $this->game(gameId: 42, title: 'Sunday Game 18:00');

        $this->transform($game);

        $this->assertSame(42, $game->getGameId());
        $this->assertSame('query_1', $game->getGameKey());
        $this->assertEquals([$this->inlineGameMessageRecord()], $game->getMessages());
    }

    // --- Helpers ---

    private function transform(Game $game): void
    {
        $game->init();
        $this->addOn->applyTo($game);
    }

    private function buildTitle(Game $game): string
    {
        return $game->telegramMessageBuilder->buildTitle($game);
    }

    private function game(
        int $gameId = 1,
        string $title = 'Beach Game 18:00',
        array $players = [],
    ): Game {
        return new Game(
            gameId: $gameId,
            gameKey: 'query_1',
            messages: [$this->inlineGameMessageRecord()],
            title: $title,
            players: $players,
            createdAt: new DateTimeImmutable(),
            kickoffAt: new DateTimeImmutable('2099-12-31 18:00:00'),
        );
    }

    private function player(
        int $telegramUserId = 1,
        int $number = 1,
        string $name = 'Alice',
        ?string $link = null,
        int $volleyball = 0,
        int $net = 0,
        string $time = '18:00',
    ): Player {
        return new Player(
            telegramUserId: $telegramUserId,
            position: new Position($number),
            name: $name,
            link: $link,
            volleyball: $volleyball,
            net: $net,
            time: $time,
        );
    }
}
