<?php

declare(strict_types=1);

namespace BeachVolleybot\Tests\Unit\Game\AddOns;

use BeachVolleybot\Game\AddOns\StylizeTitleAddOn;
use BeachVolleybot\Game\Models\Game;
use BeachVolleybot\Game\Models\Player;
use BeachVolleybot\Game\Roster\Position;
use BeachVolleybot\Telegram\MarkdownV2;
use BeachVolleybot\Telegram\MessageBuilders\Game\GameMessageBuilder;
use BeachVolleybot\Telegram\MessageFormatterInterface;
use BeachVolleybot\Telegram\PlainText;
use BeachVolleybot\Tests\Fixtures\CreatesGameMessageRecords;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

final class StylizeTitleAddOnTest extends TestCase
{
    use CreatesGameMessageRecords;

    private const string VENUE_TIMEZONE = 'Europe/Madrid';

    private StylizeTitleAddOn $addOn;

    protected function setUp(): void
    {
        $this->addOn = new StylizeTitleAddOn();
    }

    // --- Time ---

    public function testTimeBecomesDateTimeLinkToKickoff(): void
    {
        $game = $this->game(title: 'Beach Game 18:00');

        $this->transform($game);

        $this->assertSame('Beach Game ' . $this->link('18:00', '2099-12-31 18:00'), $this->buildTitle($game));
    }

    public function testSingleDigitHourKeepsItsWrittenText(): void
    {
        $game = $this->game(title: 'Beach Game 9:30', kickoffAt: '2099-12-31 09:30');

        $this->transform($game);

        $this->assertSame('Beach Game ' . $this->link('9:30', '2099-12-31 09:30'), $this->buildTitle($game));
    }

    public function testValueThatIsNotAClockTimeIsNotLinked(): void
    {
        $game = $this->game(title: 'Score 25:23, game 18:00');

        $this->transform($game);

        $this->assertSame('Score 25:23, game ' . $this->link('18:00', '2099-12-31 18:00'), $this->buildTitle($game));
    }

    public function testEveryTimeLinksToItsOwnClockOnTheKickoffDay(): void
    {
        $game = $this->game(title: 'Game from 10:00 to 14:00', kickoffAt: '2099-12-31 10:00');

        $this->transform($game);

        $this->assertSame(
            'Game from ' . $this->link('10:00', '2099-12-31 10:00') . ' to ' . $this->link('14:00', '2099-12-31 14:00'),
            $this->buildTitle($game),
        );
    }

    public function testTimeIsReadOnTheKickoffsOwnClock(): void
    {
        $game = $this->game(title: 'Game from 10:00 to 14:00', kickoffAt: '2099-12-31 10:00', timezone: 'Asia/Tokyo');

        $this->transform($game);

        $this->assertSame(
            'Game from ' . $this->link('10:00', '2099-12-31 10:00', 'Asia/Tokyo') . ' to ' . $this->link('14:00', '2099-12-31 14:00', 'Asia/Tokyo'),
            $this->buildTitle($game),
        );
    }

    // --- Day of week ---

    public function testDayOfWeekBecomesDateTimeLinkToKickoff(): void
    {
        $game = $this->game(title: 'Friday Game 18:00');

        $this->transform($game);

        $this->assertSame(
            $this->link('Friday', '2099-12-31 18:00') . ' Game ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    public function testDayOfWeekKeepsItsWrittenCase(): void
    {
        $game = $this->game(title: 'saturday Game 18:00');

        $this->transform($game);

        $this->assertSame(
            $this->link('saturday', '2099-12-31 18:00') . ' Game ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    // --- Date ---

    public function testDateBecomesEscapedDateTimeLinkToKickoff(): void
    {
        $game = $this->game(title: 'Game 31.12 18:00');

        $this->transform($game);

        $this->assertSame(
            'Game ' . $this->link('31\\.12', '2099-12-31 18:00') . ' ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    public function testDateWithYearBecomesDateTimeLink(): void
    {
        $game = $this->game(title: 'Game 31.12.2099 18:00');

        $this->transform($game);

        $this->assertSame(
            'Game ' . $this->link('31\\.12\\.2099', '2099-12-31 18:00') . ' ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    public function testTextMonthDateBecomesOneDateTimeLink(): void
    {
        $game = $this->game(title: 'Game 31 December 18:00');

        $this->transform($game);

        $this->assertSame(
            'Game ' . $this->link('31 December', '2099-12-31 18:00') . ' ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    // --- Combined ---

    public function testDayDateAndTimeCombined(): void
    {
        $game = $this->game(title: 'Thursday, 31.12 Bogatell 18:00');

        $this->transform($game);

        $this->assertSame(
            $this->link('Thursday', '2099-12-31 18:00') . ', ' . $this->link('31\\.12', '2099-12-31 18:00') . ' Bogatell ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    public function testRussianDayOfWeekBecomesDateTimeLink(): void
    {
        $game = $this->game(title: 'Четверг, 31.12 Bogatell 18:00');

        $this->transform($game);

        $this->assertSame(
            $this->link('Четверг', '2099-12-31 18:00') . ', ' . $this->link('31\\.12', '2099-12-31 18:00') . ' Bogatell ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
    }

    public function testSpanishDayOfWeekBecomesDateTimeLink(): void
    {
        $game = $this->game(title: 'Jueves, 31.12 Bogatell 18:00');

        $this->transform($game);

        $this->assertSame(
            $this->link('Jueves', '2099-12-31 18:00') . ', ' . $this->link('31\\.12', '2099-12-31 18:00') . ' Bogatell ' . $this->link('18:00', '2099-12-31 18:00'),
            $this->buildTitle($game),
        );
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

        $this->assertSame('Game \\(test\\) ' . $this->link('18:00', '2099-12-31 18:00'), $this->buildTitle($game));
    }

    // --- Formatter ---

    public function testUsesTheGamesOwnFormatter(): void
    {
        $game = $this->game(title: 'Thursday, 31.12 (Bogatell) 18:00', formatter: new PlainText());

        $this->transform($game);

        $this->assertSame('Thursday, 31.12 (Bogatell) 18:00', $this->buildTitle($game));
    }

    // --- Preserves text around linked parts ---

    public function testPreservesTextAroundTime(): void
    {
        $game = $this->game(title: 'Thursday Bogatell 18:00 volleyball');

        $this->transform($game);

        $this->assertSame(
            $this->link('Thursday', '2099-12-31 18:00') . ' Bogatell ' . $this->link('18:00', '2099-12-31 18:00') . ' volleyball',
            $this->buildTitle($game),
        );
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

    private function link(string $escapedText, string $wallClock, string $timezone = self::VENUE_TIMEZONE): string
    {
        $unixTime = new DateTimeImmutable($wallClock, new DateTimeZone($timezone))->getTimestamp();

        return '![' . $escapedText . '](tg://time?unix=' . $unixTime . ')';
    }

    private function game(
        int $gameId = 1,
        string $title = 'Beach Game 18:00',
        array $players = [],
        string $kickoffAt = '2099-12-31 18:00',
        string $timezone = self::VENUE_TIMEZONE,
        MessageFormatterInterface $formatter = new MarkdownV2(),
    ): Game {
        return new Game(
            gameId: $gameId,
            gameKey: 'query_1',
            messages: [$this->inlineGameMessageRecord()],
            title: $title,
            players: $players,
            createdAt: new DateTimeImmutable(),
            kickoffAt: new DateTimeImmutable($kickoffAt, new DateTimeZone($timezone)),
            telegramMessageBuilder: new GameMessageBuilder($formatter),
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
