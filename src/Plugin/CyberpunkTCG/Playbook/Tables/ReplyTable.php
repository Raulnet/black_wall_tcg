<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Playbook\Tables;

use App\Plugin\CyberpunkTCG\Playbook\StartWeight;
use App\Plugin\CyberpunkTCG\Simulation\Values\Study\Markdown;

/**
 * The cards the opponent played the most while a start waited for its next card (cyberpunk E17/5.1), by opponent
 * signature: its Legends apart, which are there from the first turn when the other cards must be drawn.
 */
final class ReplyTable
{
    public const int SHOWN = 5;

    /** @param list<array<string, mixed>> $playbooks */
    public static function of(array $playbooks): string
    {
        $legends = [];
        foreach ($playbooks as ['deck' => $deck]) {
            $legends[$deck['signature']] = [...$legends[$deck['signature']] ?? [], ...$deck['legends']];
        }
        $rows = [];
        foreach (self::replies($playbooks) as $signature => ['times' => $times, 'none' => $none, 'cards' => $cards]) {
            $own = array_flip($legends[$signature] ?? []);
            $rows[] = [
                '`'.$signature.'`',
                (string) $times,
                BookPage::share($none, $times),
                self::most(array_intersect_key($cards, $own), $times),
                self::most(array_diff_key($cards, $own), $times),
            ];
        }

        return Markdown::table(['Adversaire', 'Fois', 'Rien joué', 'Ses Legends', 'Ses autres cartes'], $rows, 5);
    }

    /**
     * @param list<array<string, mixed>> $playbooks
     *
     * @return int the times that have issues and whose reply is not in the book ({@see StartWeight}): a DRIFT the line
     *             always came after, in a playbook derived before every list wrote `heldDrifts`
     */
    public static function missing(array $playbooks): int
    {
        $games = 0;
        foreach (array_merge(...array_column($playbooks, 'starts')) as $start) {
            foreach (BookRows::weighed($start) as [, , $answer]) {
                $games += null === $answer['outcomes'] ? 0 : $answer['games'];
            }
        }

        return $games - array_sum(array_column(self::replies($playbooks), 'times'));
    }

    /**
     * @param list<array<string, mixed>> $playbooks
     *
     * @return array<string, array{times: int, none: int, cards: array<string, int>}> by opponent signature
     */
    private static function replies(array $playbooks): array
    {
        $replies = [];
        foreach (array_merge(...array_column($playbooks, 'starts')) as $start) {
            foreach (BookRows::weighed($start) as [$signature, , $answer]) {
                foreach (self::counters($answer['outcomes']) as $counter) {
                    $of = $replies[$signature] ?? ['times' => 0, 'none' => 0, 'cards' => []];
                    $of['times'] += $counter['games'];
                    $of['none'] += $counter['none'];
                    foreach ($counter['cards'] as ['card' => $card, 'games' => $games]) {
                        $of['cards'][$card] = ($of['cards'][$card] ?? 0) + $games;
                    }
                    $replies[$signature] = $of;
                }
            }
        }
        ksort($replies);

        return $replies;
    }

    /**
     * @param array<string, mixed>|null $outcomes
     *
     * @return list<array{games: int, none: int, cards: list<array{card: string, games: int}>}>
     */
    private static function counters(?array $outcomes): array
    {
        return null === $outcomes ? [] : array_column(
            [
                $outcomes['held'], ...$outcomes['drifts'], ...$outcomes['heldDrifts'] ?? [],
                $outcomes['break'], $outcomes['gameOver'],
            ],
            'counter',
        );
    }

    /** @param array<string, int> $cards */
    private static function most(array $cards, int $times): string
    {
        ksort($cards);
        arsort($cards);
        $most = [];
        foreach (\array_slice($cards, 0, self::SHOWN) as $card => $games) {
            $most[] = \sprintf('`%s` %s', $card, BookPage::share($games, $times));
        }

        return [] === $most ? '—' : implode('<br>', $most);
    }
}
