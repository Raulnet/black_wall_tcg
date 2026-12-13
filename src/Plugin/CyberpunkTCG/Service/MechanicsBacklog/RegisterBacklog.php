<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\MechanicsBacklog;

use App\Core\Contract\MechanicsBacklogInterface;
use App\Plugin\CyberpunkTCG\Game\Coverage\LineVerdict;
use App\Plugin\CyberpunkTCG\Game\Coverage\SkipCause;

/**
 * <a id="le-backlog"></a>
 * **The mechanics backlog, read from the register of the engine and from nothing else** — cyberpunk E8/4.10. A pure
 * function of the tracked register (`resources/engine-coverage/cyberpunk_tcg.json`, E8/1.6), never a second count:
 * what a line misses is what the register says it misses (`missing`), and a card's obstacles are the union of what
 * its skipped lines miss.
 *
 * <a id="le-grain"></a>
 * ## The grain: one row per Set and per capability
 *
 * - `mechanic` — a capability the engine does not execute, `dimension:value` as the register writes it
 *   (`verb:steal`) ; a form a handler does not read, `form:` then the form the register names ; a line the compiler
 *   leaves `unparsed` or a Gear whose bearer is `bearer_unsaid`, the cause itself, since nothing the engine writes
 *   unblocks it;
 * - `family` — the Set, a code of the register's `sets`: a card printed in two Sets counts in both;
 * - `detail` — the cause of the register's closed vocabulary ({@see SkipCause}) the capability belongs to;
 * - `rule` — always `null`: the register cites no rule, and reading one elsewhere would be a second source;
 * - a card is named by its slug, as `id` and as `name`: the register carries no other name.
 *
 * <a id="les-comptes"></a>
 * ## The three counts, and why `soleObstacle` stays a ceiling
 *
 * `first` is the first obstacle of the card's first skipped line, in the printed order — one per card, so the
 * `first` of a Set sum to the cards of that Set the register does not execute (verified, {@see verify()}).
 * `soleObstacle` counts the cards whose every obstacle is this one, `shared` those it blocks among others. The first
 * is a CEILING: targets, filters and quantities are not a dimension of the register (they are the verb's load), so a
 * handler written for a capability may still leave a form unread, and an `unparsed` line hides what the grammar has
 * not read yet.
 *
 * <a id="l-ordre"></a>
 * ## The order
 *
 * Set by Set in the register's order, then, within a Set, the largest `soleObstacle`, the largest `first`, the
 * largest `shared`, the mechanic's name: a sort on measures, never a weight. **An empty list is an answer**: the
 * register executes every line, which is not « this game cannot answer » ({@see CyberpunkMechanicsBacklog::supports()}).
 *
 * @phpstan-import-type BacklogRow from MechanicsBacklogInterface
 */
final class RegisterBacklog
{
    public const string GAME = 'cyberpunk_tcg';

    /**
     * @param array<mixed> $register the register as it is written
     *
     * @return list<BacklogRow>
     */
    public static function rows(array $register): array
    {
        if (self::GAME !== ($register['game'] ?? null)) {
            throw new \InvalidArgumentException(sprintf('The register is not the one of « %s ».', self::GAME));
        }
        $tally = [];
        foreach ((array) ($register['cards'] ?? []) as $card) {
            $card = (array) $card;
            $obstacles = self::obstacles((array) ($card['lines'] ?? []));
            foreach ([] === $obstacles ? [] : (array) ($card['sets'] ?? []) as $set) {
                $tally[(string) $set][] = [(string) ($card['card'] ?? ''), $obstacles];
            }
        }
        self::verify((array) ($register['sets'] ?? []), $tally);
        $rows = [];
        foreach (array_keys((array) ($register['sets'] ?? [])) as $set) {
            array_push($rows, ...self::ofSet((string) $set, $tally[$set] ?? []));
        }

        return $rows;
    }

    /**
     * What a card misses, in the printed order of its lines: each obstacle and the cause it belongs to.
     *
     * @param array<mixed> $lines
     *
     * @return array<string, string> mechanic => cause, the first key being the card's first obstacle
     */
    private static function obstacles(array $lines): array
    {
        $obstacles = [];
        foreach ($lines as $entry) {
            $line = LineVerdict::fromArray((array) $entry);
            if (null === $line->cause) {
                continue;
            }
            if (\in_array($line->cause, [SkipCause::Unparsed, SkipCause::BearerUnsaid], true)) {
                $obstacles[$line->cause->value] ??= $line->cause->value;
            }
            foreach ($line->missing as $missing) {
                if (SkipCause::Form === $line->cause) {
                    $obstacles['form:' . $missing] ??= SkipCause::Form->value;
                    continue;
                }
                $dimension = SkipCause::tryFrom(explode(':', $missing, 2)[0]) ?? $line->cause;
                $obstacles[$missing] ??= $dimension->value;
            }
        }

        return $obstacles;
    }

    /**
     * The backlog and the register give the same counts: in every Set, the cards with an obstacle are those the
     * register neither executes nor finds without ability. A register that disagrees with itself throws.
     *
     * @param array<mixed>                                          $sets
     * @param array<string, list<array{string, array<string, string>}>> $tally
     */
    private static function verify(array $sets, array $tally): void
    {
        foreach ($sets as $set => $counts) {
            $counts = (array) $counts;
            $skipped = (int) ($counts['cards'] ?? 0) - (int) ($counts['cardsExecuted'] ?? 0)
                - (int) ($counts['cardsWithoutAbility'] ?? 0);
            $blocked = \count($tally[(string) $set] ?? []);
            if ($skipped !== $blocked) {
                throw new \UnexpectedValueException(sprintf(
                    'The register counts %d cards not executed in « %s », its lines %d: rewrite it with '
                    . '`make cyberpunk-engine-coverage`.',
                    $skipped,
                    $set,
                    $blocked,
                ));
            }
        }
        $unknown = array_diff(array_keys($tally), array_map('strval', array_keys($sets)));
        if ([] !== $unknown) {
            throw new \UnexpectedValueException(sprintf('The register counts no Set « %s ».', implode(', ', $unknown)));
        }
    }

    /**
     * @param list<array{string, array<string, string>}> $cards
     *
     * @return list<BacklogRow>
     */
    private static function ofSet(string $set, array $cards): array
    {
        $rows = [];
        foreach ($cards as [$slug, $obstacles]) {
            $first = array_key_first($obstacles);
            foreach ($obstacles as $mechanic => $cause) {
                $row = $rows[$mechanic] ?? self::row((string) $mechanic, $set, $cause);
                $row['cards']['first'] += $mechanic === $first ? 1 : 0;
                $named = ['id' => $slug, 'name' => $slug];
                if (1 === \count($obstacles)) {
                    ++$row['cards']['soleObstacle'];
                    $row['soleObstacleCards'][] = $named;
                } else {
                    ++$row['cards']['shared'];
                    $row['sharedCards'][] = $named;
                }
                $rows[$mechanic] = $row;
            }
        }
        usort($rows, static fn (array $one, array $other): int => [
            $other['cards']['soleObstacle'], $other['cards']['first'], $other['cards']['shared'], $one['mechanic'],
        ] <=> [
            $one['cards']['soleObstacle'], $one['cards']['first'], $one['cards']['shared'], $other['mechanic'],
        ]);

        return $rows;
    }

    /** @return BacklogRow */
    private static function row(string $mechanic, string $set, string $cause): array
    {
        return [
            'mechanic' => $mechanic,
            'family' => $set,
            'detail' => $cause,
            'rule' => null,
            'cards' => ['first' => 0, 'soleObstacle' => 0, 'shared' => 0],
            'soleObstacleCards' => [],
            'sharedCards' => [],
        ];
    }
}
