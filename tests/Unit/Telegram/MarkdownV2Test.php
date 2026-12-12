<?php

declare(strict_types=1);

namespace BeachVolleybot\Tests\Unit\Telegram;

use BeachVolleybot\Telegram\MarkdownV2;
use BeachVolleybot\Telegram\Style;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

final class MarkdownV2Test extends TestCase
{
    private MarkdownV2 $formatter;

    protected function setUp(): void
    {
        $this->formatter = new MarkdownV2();
    }

    // --- parseMode ---

    public function testParseModeReturnsMarkdownV2(): void
    {
        $this->assertSame('MarkdownV2', $this->formatter->parseMode());
    }

    // --- escape ---

    public function testEscapesSpecialCharacters(): void
    {
        $this->assertSame('hello\_world', $this->formatter->escape('hello_world'));
    }

    public function testEscapesDot(): void
    {
        $this->assertSame('1\.', $this->formatter->escape('1.'));
    }

    public function testEscapesExclamationMark(): void
    {
        $this->assertSame('See you there\!', $this->formatter->escape('See you there!'));
    }

    public function testEscapesPlus(): void
    {
        $this->assertSame('\+1', $this->formatter->escape('+1'));
    }

    public function testEscapesDash(): void
    {
        $this->assertSame('4\-7', $this->formatter->escape('4-7'));
    }

    public function testEscapesBackslash(): void
    {
        $this->assertSame('a\\\\b', $this->formatter->escape('a\\b'));
    }

    public function testEscapesMultipleSpecialCharacters(): void
    {
        $this->assertSame('Game \#1 \(test\)', $this->formatter->escape('Game #1 (test)'));
    }

    public function testPlainTextUnchanged(): void
    {
        $this->assertSame('Beach Game 18:00', $this->formatter->escape('Beach Game 18:00'));
    }

    // --- bold ---

    public function testBold(): void
    {
        $this->assertSame('*hello*', $this->formatter->bold('hello'));
    }

    public function testBoldEscapesContent(): void
    {
        $this->assertSame('*hello\_world*', $this->formatter->bold('hello_world'));
    }

    // --- italic ---

    public function testItalic(): void
    {
        $this->assertSame('_hello_', $this->formatter->italic('hello'));
    }

    public function testItalicEscapesContent(): void
    {
        $this->assertSame('_hello\*world_', $this->formatter->italic('hello*world'));
    }

    // --- underline ---

    public function testUnderline(): void
    {
        $this->assertSame('__hello__', $this->formatter->underline('hello'));
    }

    public function testUnderlineEscapesContent(): void
    {
        $this->assertSame('__hello\*world__', $this->formatter->underline('hello*world'));
    }

    // --- style ---

    public function testStyleCombinesMultipleStyles(): void
    {
        $this->assertSame('__*hello*__', $this->formatter->style('hello', Style::Bold, Style::Underline));
    }

    public function testStyleWithNoStylesOnlyEscapes(): void
    {
        $this->assertSame('hello\_world', $this->formatter->style('hello_world'));
    }

    public function testStyleWithSingleStyleMatchesShorthand(): void
    {
        $this->assertSame($this->formatter->bold('hello'), $this->formatter->style('hello', Style::Bold));
    }

    // --- code ---

    public function testCode(): void
    {
        $this->assertSame('`hello`', $this->formatter->code('hello'));
    }

    public function testCodeEscapesBacktick(): void
    {
        $this->assertSame('`a\`b`', $this->formatter->code('a`b'));
    }

    public function testCodeEscapesBackslash(): void
    {
        $this->assertSame('`a\\\\b`', $this->formatter->code('a\\b'));
    }

    public function testCodeDoesNotEscapeOtherSpecialCharacters(): void
    {
        $this->assertSame('`hello_world`', $this->formatter->code('hello_world'));
    }

    // --- blockquote ---

    public function testBlockquote(): void
    {
        $this->assertSame('>hello', $this->formatter->blockquote('hello'));
    }

    public function testBlockquoteMultiline(): void
    {
        $this->assertSame(">line1\n>line2", $this->formatter->blockquote("line1\nline2"));
    }

    public function testBlockquoteDoesNotEscapeContent(): void
    {
        // `>` is a structural wrapper: inner MarkdownV2 markers must pass through
        // so blockquoted text can still contain bold, links, etc.
        $this->assertSame('>*bold*', $this->formatter->blockquote('*bold*'));
    }

    public function testExpandableBlockquoteWrapsContent(): void
    {
        $this->assertSame(
            "**>line1\n>line2||",
            $this->formatter->expandableBlockquote("line1\nline2"),
        );
    }

    // --- link ---

    public function testLinkBasic(): void
    {
        $this->assertSame(
            '[Alice](https://t.me/alice)',
            $this->formatter->link('Alice', 'https://t.me/alice'),
        );
    }

    public function testLinkEscapesTextSpecialCharacters(): void
    {
        $this->assertSame(
            '[Alice\_B](https://t.me/alice)',
            $this->formatter->link('Alice_B', 'https://t.me/alice'),
        );
    }

    public function testLinkEscapesClosingParenInUrl(): void
    {
        $this->assertSame(
            '[Link](https://example.com/path\)end)',
            $this->formatter->link('Link', 'https://example.com/path)end'),
        );
    }

    public function testLinkDoesNotOverEscapeUrl(): void
    {
        $this->assertSame(
            '[📍 Location](https://maps.google.com/?q=41.39,2.20)',
            $this->formatter->link('📍 Location', 'https://maps.google.com/?q=41.39,2.20'),
        );
    }

    // --- customEmoji ---

    public function testCustomEmoji(): void
    {
        $this->assertSame(
            '![🔢](tg://emoji?id=5366536240210394939)',
            $this->formatter->customEmoji('🔢', '5366536240210394939'),
        );
    }

    public function testCustomEmojiEscapesPlaceholder(): void
    {
        $this->assertSame(
            '![test\_emoji](tg://emoji?id=123)',
            $this->formatter->customEmoji('test_emoji', '123'),
        );
    }

    // --- dateTime ---

    public function testDateTimeKeepsTextAndCarriesUnixTime(): void
    {
        $this->assertSame(
            '![18:00](tg://time?unix=4102416000)',
            $this->formatter->dateTime('18:00', new DateTimeImmutable('2099-12-31 18:00:00+02:00')),
        );
    }

    public function testDateTimeEscapesText(): void
    {
        $this->assertSame(
            '![31\.12\.2099](tg://time?unix=4102416000)',
            $this->formatter->dateTime('31.12.2099', new DateTimeImmutable('2099-12-31 18:00:00+02:00')),
        );
    }
}
