<?php

declare(strict_types=1);

namespace BeachVolleybot\Tests\Unit\Game\MessageBuilders;

use BeachVolleybot\Game\GameSettings;
use BeachVolleybot\Game\Models\GameInterface;
use BeachVolleybot\Game\Models\PlayerInterface;
use BeachVolleybot\Game\Roster\Position;
use BeachVolleybot\Game\Roster\PositionInterface;
use BeachVolleybot\Game\Roster\PositionRange;
use BeachVolleybot\Localization\Translator;
use BeachVolleybot\Telegram\MessageBuilders\Game\GameMessageBuilder;
use DanilKashin\Localization\Language;
use PHPUnit\Framework\TestCase;

final class GameMessageBuilderTest extends TestCase
{
    private const string SEPARATOR = "\n\n";
    private const string DIVIDER   = '┈┈┈┈┈┈┈┈┈┈';

    private GameMessageBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new GameMessageBuilder();
    }

    // --- Text: structure ---

    public function testHeaderOnlyWhenNoPlayersAndNoFooter(): void
    {
        $game = $this->game('Beach Game 18:00', []);

        $this->assertSame('Beach Game 18:00', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testHeaderAndPlayersSeparatedByNewline(): void
    {
        $game = $this->game('Beach Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 1),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertSame('Beach Game 18:00' . self::SEPARATOR . '1\. Alice 🏐 🕸️ 18:00', $text);
    }

    // --- Text: location ---

    public function testLocationAppearsAfterTitle(): void
    {
        $game = $this->game('Beach Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 1),
        ], location: '41.399747,2.20778');

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertSame('Beach Game 18:00' . self::SEPARATOR . '1\. Alice 🏐 🕸️ 18:00' . self::SEPARATOR . '[📍 Location](https://maps.google.com/?q=41.399747,2.20778)', $text);
    }

    public function testLocationOmittedWhenNull(): void
    {
        $game = $this->game('Beach Game 18:00', [
            $this->player(new Position(1), 'Alice'),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringNotContainsString('41.399747', $text);
    }

    // --- Text: player name and link ---

    public function testPlayerNameWithoutLink(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice'),
        ]);

        $this->assertStringContainsString('1\. Alice', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testPlayerNameWithLinkRendersMarkdown(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', link: 'https://t.me/alice'),
        ]);

        $this->assertStringContainsString('1\. [Alice](https://t.me/alice)', $this->builder->build($game)->getText()->getMessageText());
    }

    // --- Text: +N for repeated players ---

    public function testFirstAppearanceShowsPlainName(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice'),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringContainsString('1\. Alice', $text);
        $this->assertStringNotContainsString("+", $text);
    }

    public function testSecondAppearanceShowsPlusOne(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice'),
            $this->player(new Position(2), 'Alice'),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringContainsString("1\\. Alice", $text);
        $this->assertStringContainsString("2\\. \\+1 \\(Alice\\)", $text);
    }

    public function testThirdAppearanceShowsPlusTwo(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice'),
            $this->player(new Position(2), 'Alice'),
            $this->player(new Position(3), 'Alice'),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringContainsString("3\\. \\+2 \\(Alice\\)", $text);
    }

    public function testPlusNWithLinkedName(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', link: 'https://t.me/alice'),
            $this->player(new Position(2), 'Alice', link: 'https://t.me/alice'),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringContainsString("\\+1 \\([Alice](https://t.me/alice)\\)", $text);
    }

    public function testSameNameDifferentLinkTreatedAsDifferentPlayers(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', link: 'https://t.me/alice1'),
            $this->player(new Position(2), 'Alice', link: 'https://t.me/alice2'),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringNotContainsString("+1", $text);
    }

    public function testEquipmentShownOnlyOnFirstSlot(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 2, net: 1),
            $this->player(new Position(2), 'Alice', volleyball: 2, net: 1),
        ]);

        $text = $this->builder->build($game)->getText()->getMessageText();
        $lines = explode("\n", explode(self::SEPARATOR, $text)[1]);

        $this->assertStringContainsString('🏐', $lines[0]);
        $this->assertStringContainsString('🕸️', $lines[0]);
        $this->assertStringNotContainsString('🏐', $lines[1]);
        $this->assertStringNotContainsString('🕸️', $lines[1]);
    }

    // --- Text: volleyball emoji ---

    public function testZeroVolleyballsShowsNoEmoji(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 0),
        ]);

        $this->assertStringNotContainsString('🏐', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testOneVolleyballShowsSingleEmoji(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1),
        ]);

        $this->assertStringContainsString('1\. Alice 🏐', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testTwoVolleyballsShowsTwoEmojis(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 2),
        ]);

        $this->assertStringContainsString('🏐🏐', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testThreeVolleyballsShowsCompactFormat(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 3),
        ]);

        $this->assertStringContainsString('🏐×3', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testFiveVolleyballsShowsCompactFormat(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 5),
        ]);

        $this->assertStringContainsString('🏐×5', $this->builder->build($game)->getText()->getMessageText());
    }

    // --- Text: net emoji ---

    public function testZeroNetsShowsNoEmoji(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', net: 0),
        ]);

        $this->assertStringNotContainsString('🕸️', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testOneNetShowsSingleEmoji(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', net: 1),
        ]);

        $this->assertStringContainsString('🕸️', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testTwoNetsShowsTwoEmojis(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', net: 2),
        ]);

        $this->assertStringContainsString('🕸️🕸️', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testThreeNetsShowsCompactFormat(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', net: 3),
        ]);

        $this->assertStringContainsString('🕸️×3', $this->builder->build($game)->getText()->getMessageText());
    }

    // --- Text: time ---

    public function testPlayerTimeShownWhenMatchesGameTime(): void
    {
        $game = $this->game('Game', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 1, time: '18:00'),
        ], gameTime: '18:00');

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertSame('Game' . self::SEPARATOR . '1\. Alice 🏐 🕸️ 18:00', $text);
    }

    public function testPlayerTimeShownWhenDifferentFromGameTime(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', time: '19:30'),
        ]);

        $this->assertStringContainsString('19:30', $this->builder->build($game)->getText()->getMessageText());
    }

    // --- Text: combined player line ---

    public function testFullPlayerLineWithAllAttributes(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', link: 'https://t.me/alice', volleyball: 1, net: 2, time: '19:00'),
        ]);

        $this->assertStringContainsString(
            '1\. [Alice](https://t.me/alice) 🏐 🕸️🕸️ 19:00',
            $this->builder->build($game)->getText()->getMessageText()
        );
    }

    public function testRangeNumberFormat(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new PositionRange(4, 7), 'Alice'),
        ]);

        $this->assertStringContainsString('4\-7\. Alice', $this->builder->build($game)->getText()->getMessageText());
    }

    // --- Text: reserves divider ---

    public function testNoDividerWithoutLimit(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', net: 1),
            $this->player(new Position(2), 'Bob'),
        ]);

        $this->assertStringNotContainsString(self::DIVIDER, $this->builder->build($game)->getText()->getMessageText());
    }

    public function testDividerInTheRightPlace(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 1, telegramUserId: 1),
            $this->player(new Position(2), 'Bob', telegramUserId: 2),
            $this->player(new Position(3), 'Carol', telegramUserId: 3),
            $this->player(new Position(4), 'Dave', telegramUserId: 4),
            $this->player(new Position(5), 'Erin', telegramUserId: 5),
        ], settings: new GameSettings(playersPerNet: 4));

        $lines = explode("\n", explode(self::SEPARATOR, $this->builder->build($game)->getText()->getMessageText())[1]);

        $this->assertSame(self::DIVIDER, $lines[4]);
        $this->assertStringContainsString('Erin', $lines[5]);
    }

    public function testNoDividerWhenLimitEqualsNumberOfPlaces(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', net: 1, telegramUserId: 1),
            $this->player(new Position(2), 'Bob', telegramUserId: 2),
            $this->player(new Position(3), 'Carol', telegramUserId: 3),
            $this->player(new Position(4), 'Dave', telegramUserId: 4),
        ], settings: new GameSettings(playersPerNet: 4));

        $this->assertStringNotContainsString(self::DIVIDER, $this->builder->build($game)->getText()->getMessageText());
    }

    public function testTwoDigitNumbersAndRangeSurviveTheDivider(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 1, telegramUserId: 1),
            $this->player(new Position(2), 'Bob', volleyball: 1, net: 1, telegramUserId: 2),
            $this->player(new Position(3), 'Carol', volleyball: 1, net: 1, telegramUserId: 3),
            $this->player(new PositionRange(4, 11), 'Dave', telegramUserId: 4),
            $this->player(new Position(12), 'Liam', telegramUserId: 5),
            $this->player(new PositionRange(13, 15), 'Mia', telegramUserId: 6),
        ], settings: new GameSettings(playersPerNet: 4));

        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringContainsString('12\. Liam', $text);
        $this->assertStringContainsString(self::DIVIDER, $text);
        $this->assertStringContainsString('13\-15\. Mia', $text);
    }

    public function testCardNeverOpensWithADivider(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(5), 'Alice', volleyball: 1, net: 1),
        ], settings: new GameSettings(playersPerNet: 4));

        $lines = explode("\n", explode(self::SEPARATOR, $this->builder->build($game)->getText()->getMessageText())[1]);

        $this->assertStringNotContainsString(self::DIVIDER, $lines[0]);
        $this->assertStringContainsString('Alice', $lines[0]);
    }

    /** One person holding places 1-6 gets cut at the limit; equipment belongs to the first half only. */
    public function testEquipmentAndPlusNOnCorrectSideWhenRangeStraddlesDivider(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new PositionRange(1, 6), 'Alice', volleyball: 1, net: 1, telegramUserId: 1),
        ], settings: new GameSettings(playersPerNet: 4));

        $lines = explode("\n", explode(self::SEPARATOR, $this->builder->build($game)->getText()->getMessageText())[1]);

        $this->assertStringContainsString('1\-4\. Alice', $lines[0]);
        $this->assertStringContainsString('🕸️', $lines[0]);
        $this->assertSame(self::DIVIDER, $lines[1]);
        $this->assertStringContainsString('5\-6\. \+1 \(Alice\)', $lines[2]);
        $this->assertStringNotContainsString('🕸️', $lines[2]);
    }

    // --- Text: warnings ---

    public function testNoWarningWhenNoPlayers(): void
    {
        $game = $this->game('Game 18:00', []);

        $this->assertStringNotContainsString('⚠️', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testNoWarningWhenPlayersHaveEquipment(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 1),
        ]);

        $this->assertStringNotContainsString('⚠️', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testWarningWhenNoNets(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 1, net: 0),
        ]);

        $this->assertStringContainsString('>⚠️ Someone needs to bring a net', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testWarningWhenNoVolleyballs(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 0, net: 1),
        ]);

        $this->assertStringContainsString('>⚠️ Someone needs to bring a volleyball', $this->builder->build($game)->getText()->getMessageText());
    }

    public function testCombinedWarningWhenNoEquipment(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 0, net: 0),
        ]);
        $text = $this->builder->build($game)->getText()->getMessageText();

        $this->assertStringContainsString('>⚠️ Someone needs to bring a net and a volleyball', $text);
    }

    public function testWarningAppearsBeforeTitle(): void
    {
        $game = $this->game('Game 18:00', [
            $this->player(new Position(1), 'Alice', volleyball: 0, net: 0),
        ]);
        $sections = explode(self::SEPARATOR, $this->builder->build($game)->getText()->getMessageText());

        $this->assertStringContainsString('⚠️', $sections[0]);
        $this->assertSame('Game 18:00', ltrim($sections[1]));
    }

    // --- Keyboard: structure ---

    public function testKeyboardHasThreeRows(): void
    {
        $game = $this->game('Game 18:00', []);
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $this->assertCount(3, $keyboard);
    }

    public function testEachRowHasTwoButtons(): void
    {
        $game = $this->game('Game 18:00', []);
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        foreach ($keyboard as $row) {
            $this->assertCount(2, $row);
        }
    }

    // --- Keyboard: button labels ---

    public function testButtonLabels(): void
    {
        $game = $this->game('Game 18:00', []);
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $this->assertSame('Leave (−1)', $keyboard[0][0]['text']);
        $this->assertSame('Join (+1)', $keyboard[0][1]['text']);
        $this->assertSame('-🏐', $keyboard[1][0]['text']);
        $this->assertSame('+🏐', $keyboard[1][1]['text']);
        $this->assertSame('-🕸️', $keyboard[2][0]['text']);
        $this->assertSame('+🕸️', $keyboard[2][1]['text']);
    }

    /**
     * Language selection itself (title -> language) is TitleLanguageResolverTest's job; this
     * only proves buildKeyboard() renders correctly once handed a Russian translator — so it
     * calls buildKeyboard() directly rather than build(), which would construct its own
     * Translator bound to the repo's real localization/missing.json.
     */
    public function testButtonLabelsFollowRussianTitleLanguage(): void
    {
        $translator = new Translator(Language::RU, tempnam(sys_get_temp_dir(), 'bvb_missing_'));
        $game = $this->game('Суббота 18:00', []);
        $keyboard = $this->builder->buildKeyboard($game, $translator);

        $this->assertSame('Выписаться (−1)', $keyboard[0][0]['text']);
        $this->assertSame('Записаться (+1)', $keyboard[0][1]['text']);
    }

    public function testButtonLabelsFollowSpanishTitleLanguage(): void
    {
        $translator = new Translator(Language::ES, tempnam(sys_get_temp_dir(), 'bvb_missing_'));
        $game = $this->game('Bogatell 11 de abril 18:00', []);
        $keyboard = $this->builder->buildKeyboard($game, $translator);

        $this->assertSame('Salir (−1)', $keyboard[0][0]['text']);
        $this->assertSame('Unirse (+1)', $keyboard[0][1]['text']);
    }

    public function testButtonLabelsFallBackToEnglishForNumericDateTitle(): void
    {
        $game = $this->game('Beach 31.12.2099 18:00', []);
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $this->assertSame('Leave (−1)', $keyboard[0][0]['text']);
        $this->assertSame('Join (+1)', $keyboard[0][1]['text']);
    }

    // --- Keyboard: callback data ---

    public function testMetaButtonContainsInlineQueryId(): void
    {
        $game = $this->game('Game 18:00', [], gameKey: 'q_42');
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $data = json_decode($keyboard[0][0]['callback_data'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('q_42', $data['q']);
    }

    public function testNonMetaButtonsDoNotContainInlineQueryId(): void
    {
        $game = $this->game('Game 18:00', [], gameKey: 'q_42');
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $nonMetaButtons = [
            $keyboard[0][1],
            $keyboard[1][0],
            $keyboard[1][1],
            $keyboard[2][0],
            $keyboard[2][1],
        ];

        foreach ($nonMetaButtons as $button) {
            $data = json_decode($button['callback_data'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertArrayNotHasKey('q', $data);
        }
    }

    public function testButtonActionCodes(): void
    {
        $game = $this->game('Game 18:00', []);
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $expected = [
            [0, 0, 'l'],
            [0, 1, 'j'],
            [1, 0, 'rv'],
            [1, 1, 'av'],
            [2, 0, 'rn'],
            [2, 1, 'an'],
        ];

        foreach ($expected as [$row, $col, $action]) {
            $data = json_decode($keyboard[$row][$col]['callback_data'], true, flags: JSON_THROW_ON_ERROR);
            $this->assertSame($action, $data['a'], "Button [$row][$col] should have action '$action'");
        }
    }

    public function testJoinButtonCarriesInlineQueryIdWhenProvided(): void
    {
        $game = $this->game('Game 18:00', []);
        $keyboard = $this->builder->build($game, 'iq_99')->getKeyboard()->getInlineKeyboard();

        $data = json_decode($keyboard[0][1]['callback_data'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('iq_99', $data['i']);
    }

    public function testJoinButtonOmitsInlineQueryIdWhenAbsent(): void
    {
        $game = $this->game('Game 18:00', []);
        $keyboard = $this->builder->build($game)->getKeyboard()->getInlineKeyboard();

        $data = json_decode($keyboard[0][1]['callback_data'], true, flags: JSON_THROW_ON_ERROR);

        $this->assertArrayNotHasKey('i', $data);
    }

    // --- Helpers ---

    private function player(
        PositionInterface $position = new Position(1),
        string $name = 'User',
        ?string $link = null,
        int $volleyball = 0,
        int $net = 0,
        string $time = '18:00',
        int $telegramUserId = 1,
    ): PlayerInterface {
        $player = $this->createStub(PlayerInterface::class);
        $player->method('getPosition')->willReturn($position);
        $player->method('getName')->willReturn($name);
        $player->method('getLink')->willReturn($link);
        $player->method('getVolleyball')->willReturn($volleyball);
        $player->method('getNet')->willReturn($net);
        $player->method('getTime')->willReturn($time);
        $player->method('getTelegramUserId')->willReturn($telegramUserId);

        return $player;
    }

    private function game(
        string $header,
        array $players,
        ?string $location = null,
        string $gameTime = '18:00',
        int $gameId = 1,
        string $gameKey = 'query_1',
        GameSettings $settings = new GameSettings(),
    ): GameInterface {
        $game = $this->createStub(GameInterface::class);
        $game->method('getGameId')->willReturn($gameId);
        $game->method('getGameKey')->willReturn($gameKey);
        $game->method('getTitle')->willReturn($header);
        $game->method('getLocation')->willReturn($location);
        $game->method('getPlayers')->willReturn($players);
        $game->method('getTime')->willReturn($gameTime);
        $game->method('getSettings')->willReturn($settings);

        return $game;
    }
}
