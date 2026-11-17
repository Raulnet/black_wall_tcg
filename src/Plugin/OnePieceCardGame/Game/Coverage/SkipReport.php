<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Coverage;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Run\Tally;

/**
 * THE REPORT of what N games did not execute (fiche 4.2), from what each game counted (`Run/Tally`) and how it
 * stopped (`Run/EndKind`) — never a
 * threshold, never a verdict on a deck:
 * - **the open questions of rule** first (`RuleQuestions`), with their weight: what Raulnet reads first;
 * - **by cause** — `ast` and `moteur`, which never merge — then **by what is missing, at the grain of the capability**:
 *   raw skips, distinct effects (card and effect), activations the engine did not offer, cards, windows, games, and,
 *   for a gap of `Resolve/Interference`, the cards in play that caused it;
 * - **by card**: only the cards with at least one skip or one activation not offered — a card all of whose effects met
 *   were executed is not in it, it is counted apart;
 * - the cards **out of battle** (power « - ») and **out of play** (cost « - »), with their appearances;
 * - the **singletons**: what is missing on one card only;
 * - **what the report cannot see**, written in its own output.
 */
#[Draft]
final class SkipReport
{
    public const array BLIND = [
        'un effet exécuté et FAUX : seule la relecture « texte → moteur » des fiches le voit ;',
        'un effet jamais RENCONTRÉ dans ces parties (carte jamais piochée, jamais jouée, fenêtre jamais ouverte) : le'
            . ' registre statique le voit (`make onepiece-engine-coverage`) ;',
        'une carte jamais piochée ni vue en jeu : aucune ligne ici, ni pour ses effets ni pour ses activations ;',
        'un effet sauté pour une interférence dépend de ce qui était en jeu : la carte qui l\'a causé est dans'
            . ' `causedBy`, une autre partie ne l\'aurait pas sauté.',
    ];

    /**
     * @param list<array{decks: array{0: string, 1: string}, seed: int, tally: Tally, end: string}> $games
     *
     * @return array<string, mixed>
     */
    public static function of(array $games): array
    {
        $tally = new SkipTally();
        $ends = [];
        foreach ($games as $index => $game) {
            $tally->game($index, $game['tally']);
            $kind = $game['end'];
            $ends[$kind] = ($ends[$kind] ?? 0) + 1;
        }
        ksort($ends, SORT_STRING);
        $missing = array_map(self::entry(...), array_values($tally->missing));
        usort($missing, static fn (array $a, array $b): int => [$a['cause'], $b['distinct'], $b['raw'], $a['missing']]
            <=> [$b['cause'], $a['distinct'], $a['raw'], $b['missing']]);
        [$remaining, $whole] = self::cards($tally->cards);

        return [
            'games' => count($games),
            'pairs' => self::pairs($games),
            'ends' => $ends,
            'questions' => self::questions($missing, $tally),
            'byCause' => self::byCause($missing),
            'singletons' => array_values(array_filter(
                $missing,
                static fn (array $e): bool => 1 === count($e['cards']),
            )),
            'cards' => $remaining,
            'cardsExecutedInFull' => $whole,
            'unknownPowers' => self::sorted($tally->unknownPowers),
            'unknownCosts' => self::sorted($tally->unknownCosts),
            'blind' => self::BLIND,
        ];
    }

    /**
     * @param array<string, mixed> $entry
     *
     * @return array<string, mixed>
     */
    private static function entry(array $entry): array
    {
        $keys = static function (mixed $set): array {
            $keys = array_map('strval', array_keys(is_array($set) ? $set : []));
            sort($keys, SORT_STRING);

            return $keys;
        };
        $windows = is_array($entry['windows']) ? $entry['windows'] : [];
        ksort($windows, SORT_STRING);

        return [
            'cause' => $entry['cause'],
            'missing' => $entry['missing'],
            'raw' => $entry['raw'],
            'distinct' => count($keys($entry['distinct'])),
            'unoffered' => count($keys($entry['unoffered'])),
            'cards' => $keys($entry['cards']),
            'windows' => $windows,
            'games' => count($keys($entry['games'])),
            'causedBy' => $keys($entry['causedBy']),
        ];
    }

    /**
     * @param list<array<string, mixed>> $missing
     *
     * @return list<array<string, mixed>>
     */
    private static function questions(array $missing, SkipTally $tally): array
    {
        $questions = array_values(array_filter(
            $missing,
            static fn (array $entry): bool => RuleQuestions::isQuestion((string) $entry['missing']),
        ));
        if ([] !== $tally->unknownPowers) {
            $games = [];
            foreach ($tally->powerGames as $seen) {
                $games += $seen;
            }
            $questions[] = ['cause' => 'moteur', 'missing' => RuleQuestions::UNKNOWN_POWER, 'raw' => 0, 'distinct' => 0,
                'unoffered' => 0, 'cards' => array_keys(self::sorted($tally->unknownPowers)), 'windows' => [],
                'games' => count($games), 'causedBy' => [], 'appearances' => array_sum($tally->unknownPowers)];
        }

        return $questions;
    }

    /**
     * @param list<array<string, mixed>> $missing
     *
     * @return array<string, array<string, mixed>>
     */
    private static function byCause(array $missing): array
    {
        $causes = [];
        foreach ($missing as $entry) {
            $cause = (string) $entry['cause'];
            $causes[$cause] ??= ['raw' => 0, 'distinct' => 0, 'unoffered' => 0, 'missing' => []];
            $causes[$cause]['raw'] += $entry['raw'];
            $causes[$cause]['distinct'] += $entry['distinct'];
            $causes[$cause]['unoffered'] += $entry['unoffered'];
            $causes[$cause]['missing'][] = $entry;
        }
        ksort($causes, SORT_STRING);

        return $causes;
    }

    /**
     * @param array<string, array<string, mixed>> $cards
     *
     * @return array{0: array<string, array<string, mixed>>, 1: list<string>}
     */
    private static function cards(array $cards): array
    {
        ksort($cards, SORT_STRING);
        $remaining = [];
        $whole = [];
        foreach ($cards as $number => $card) {
            $card += ['executed' => 0, 'skipped' => [], 'notActivated' => [], 'unoffered' => []];
            if ([] === $card['skipped'] && [] === $card['unoffered']) {
                $whole[] = (string) $number;
                continue;
            }
            foreach (['skipped', 'notActivated', 'unoffered'] as $kind) {
                ksort($card[$kind], SORT_STRING);
                $card[$kind] = 'unoffered' === $kind ? $card[$kind] : array_values($card[$kind]);
            }
            $remaining[(string) $number] = $card;
        }

        return [$remaining, $whole];
    }

    /**
     * @param list<array{decks: array{0: string, 1: string}, seed: int, tally: Tally, end: string}> $games
     *
     * @return list<string>
     */
    private static function pairs(array $games): array
    {
        $pairs = [];
        foreach ($games as $game) {
            $pairs[implode(' — ', $game['decks'])][] = $game['seed'];
        }

        return array_map(
            static fn (string $pair, array $seeds): string => sprintf(
                '%s, graines %d à %d',
                $pair,
                min($seeds),
                max($seeds),
            ),
            array_keys($pairs),
            array_values($pairs),
        );
    }

    /**
     * @param array<string, int> $counts
     *
     * @return array<string, int> by appearances, then number
     */
    private static function sorted(array $counts): array
    {
        uksort($counts, static fn (string $a, string $b): int => [$counts[$b], $a] <=> [$counts[$a], $b]);

        return $counts;
    }
}
