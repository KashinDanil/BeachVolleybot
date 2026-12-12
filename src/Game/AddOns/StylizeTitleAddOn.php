<?php

declare(strict_types=1);

namespace BeachVolleybot\Game\AddOns;

use BeachVolleybot\Common\Extractors\DateExtractor;
use BeachVolleybot\Common\Extractors\DayOfWeekExtractor;
use BeachVolleybot\Common\Extractors\TimeExtractor;
use BeachVolleybot\Game\Models\Game;
use BeachVolleybot\Game\Models\GameInterface;
use BeachVolleybot\Telegram\MessageFormatterInterface;
use Closure;
use DateTimeImmutable;

final class StylizeTitleAddOn implements GameAddOnInterface
{
    public function applyTo(Game $game): void
    {
        $formatter = $game->telegramMessageBuilder->getFormatter();

        $game->telegramMessageBuilder->override(
            'buildTitle',
            static fn(GameInterface $game): string => self::buildTitle($game, $formatter),
        );
    }

    private static function buildTitle(GameInterface $game, MessageFormatterInterface $formatter): string
    {
        $title = $game->getTitle();
        $kickoffAt = $game->getKickoffAt();
        $linkToTimeOnKickoffDay = static fn(string $time): string => $formatter->dateTime($time, self::onKickoffDay($time, $kickoffAt));
        $linkToKickoff = static fn(string $text): string => $formatter->dateTime($text, $kickoffAt);

        $segments = [
            ...self::findAll(TimeExtractor::pattern(), $title, $linkToTimeOnKickoffDay),
            ...self::findAll(DayOfWeekExtractor::pattern(), $title, $linkToKickoff),
            ...self::findAll(DateExtractor::pattern(), $title, $linkToKickoff),
        ];

        usort($segments, static fn(TitleSegment $a, TitleSegment $b) => $a->offset <=> $b->offset);

        return self::render($title, $segments, $formatter);
    }

    /** @return list<TitleSegment> */
    private static function findAll(string $pattern, string $title, Closure $style): array
    {
        preg_match_all($pattern, $title, $matches, PREG_OFFSET_CAPTURE);

        return array_map(
            static fn(array $match) => new TitleSegment($match[1], strlen($match[0]), $style),
            $matches[0],
        );
    }

    /** The kickoff carries the venue's clock, so every other time in the title is read on it. */
    private static function onKickoffDay(string $time, DateTimeImmutable $kickoffAt): DateTimeImmutable
    {
        [$hour, $minute] = explode(':', $time);

        return $kickoffAt->setTime((int) $hour, (int) $minute);
    }

    /** @param list<TitleSegment> $segments */
    private static function render(string $title, array $segments, MessageFormatterInterface $formatter): string
    {
        $result = '';
        $position = 0;

        foreach ($segments as $segment) {
            if ($segment->offset > $position) {
                $result .= $formatter->escape(substr($title, $position, $segment->offset - $position));
            }

            $style = $segment->style;
            $result .= substr($title, $segment->offset, $segment->length) |> $style(...);
            $position = $segment->offset + $segment->length;
        }

        if ($position < strlen($title)) {
            $result .= $formatter->escape(substr($title, $position));
        }

        return $result;
    }
}
