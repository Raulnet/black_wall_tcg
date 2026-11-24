<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepFact;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMove;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoveKind;
use App\Plugin\OnePieceCardGame\Service\GameSetup\Step\StepMoves;

/**
 * The lines ONE rank writes (one-piece E5/4.7) — a pure function of what `projection.step` reads (E5/4.6): the state
 * of the previous rank, the moves of the step, the fact of its journal line if it has one.
 *
 * <a id="d-ou"></a>
 * - **A fact** writes one line: its template when its kind has one (`choose_turn_order`, `mulligan`), else its kind
 *   itself, `text: null` ([`JournalEntry`](JournalEntry.php)).
 * - **An imposed step of the setup** (turn 0, its moves said in order — never `partial`) writes one line per kind of
 *   move and seat, in the order of the moves: the two shuffles make ONE line, the five draws of a seat one line with
 *   their count, the Life cards of a seat one line with theirs.
 * - **A turn that begins** (`turn_start`, whatever wrote the rank) writes its line.
 *
 * Any other rank writes nothing — a phase reached, a step of a battle, an effect: no template says them yet.
 * `turn` is the turn the line happens in — the turn of the previous state, the turn begun for `turn.start`.
 */
final class RankLines
{
    /**
     * @param array<int, string> $names the subject of each seat, by position
     *
     * @return list<JournalEntry>
     */
    public static function of(int $sequence, GameState $before, StepMoves $moves, ?StepFact $fact, array $names): array
    {
        $lines = null === $fact ? [] : [self::fact($sequence, $before->turn, $fact, $names)];
        $setup = null === $fact && !$moves->partial && 0 === $before->turn;
        $groups = [];
        foreach ($moves->moves as $move) {
            $group = self::group($move, $setup);
            if (null === $group) {
                continue;
            }
            [$key, $seat, $turn] = $group;
            $id = $key->value . '|' . $seat . '|' . $turn;
            $groups[$id] ??= [$key, $seat, $turn ?? $before->turn, 0];
            ++$groups[$id][3];
        }
        foreach ($groups as [$key, $seat, $turn, $count]) {
            $params = self::params($key, $seat, $turn, $count, $names);
            $lines[] = JournalEntry::of($sequence, $turn, $seat, $key, $params);
        }

        return $lines;
    }

    /** @param array<int, string> $names */
    private static function fact(int $sequence, int $turn, StepFact $fact, array $names): JournalEntry
    {
        $key = match ($fact->kind) {
            'choose_turn_order' => 'first' === $fact->option ? JournalKey::TurnOrderFirst : JournalKey::TurnOrderSecond,
            'mulligan' => 'redraw' === $fact->option ? JournalKey::MulliganRedraw : JournalKey::MulliganKeep,
            default => null,
        };
        $subject = ['subject' => $names[$fact->seat]];

        return null === $key
            ? new JournalEntry($sequence, $turn, $fact->seat, $fact->kind, $subject)
            : JournalEntry::of($sequence, $turn, $fact->seat, $key, $subject);
    }

    /** @return array{JournalKey, int|null, int|null}|null the line a move belongs to: key, seat, its own turn */
    private static function group(StepMove $move, bool $setup): ?array
    {
        $fields = $move->fields;
        if (StepMoveKind::TurnStart === $move->kind) {
            return [JournalKey::TurnStart, (int) $fields['seat'], (int) $fields['turn']];
        }
        if (!$setup) {
            return null;
        }

        return match ($move->kind) {
            StepMoveKind::Shuffle => [JournalKey::DecksShuffled, null, null],
            StepMoveKind::Designate => [JournalKey::Designated, (int) $fields['seat'], null],
            StepMoveKind::Move => self::landing($fields['to']),
            default => null,
        };
    }

    /** @return array{JournalKey, int, null}|null */
    private static function landing(mixed $to): ?array
    {
        if (!is_array($to)) {
            return null;
        }

        return match ($to['zone'] ?? null) {
            ZoneKind::Hand->value => [JournalKey::OpeningHand, (int) $to['seat'], null],
            ZoneKind::Life->value => [JournalKey::Life, (int) $to['seat'], null],
            default => null,
        };
    }

    /**
     * @param array<int, string> $names
     *
     * @return array<string, int|string>
     */
    private static function params(JournalKey $key, ?int $seat, int $turn, int $count, array $names): array
    {
        $params = null === $seat ? [] : ['subject' => $names[$seat]];

        return match ($key) {
            JournalKey::OpeningHand, JournalKey::Life => [...$params, 'count' => $count],
            JournalKey::TurnStart => [...$params, 'turn' => $turn],
            default => $params,
        };
    }
}
