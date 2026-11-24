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
 * - **A fact** writes one line: its template when its kind has one (`choose_turn_order`, `mulligan`,
 *   `end_main_phase` — `turn.end`, E5/4.9), else its kind itself, `text: null` ([`JournalEntry`](JournalEntry.php)).
 * - **An imposed step of the setup** (turn 0, its moves said in order — never `partial`) writes one line per kind of
 *   move and seat, in the order of the moves: the two shuffles make ONE line, the five draws of a seat one line with
 *   their count, the Life cards of a seat one line with theirs.
 * - **A turn that begins** (`turn_start`, whatever wrote the rank) writes its line.
 *
 * <a id="debut-de-tour"></a>
 * - **The start of a turn** (an imposed step after the setup, its moves said in order — never `partial`, E5/4.8) writes
 *   at most three lines more per seat, in the order of its moves: `turn.refresh` when a card was set active or a DON!!
 *   came back or stood up — a Refresh where nothing changes writes nothing —, `turn.draw` with its count or
 *   `turn.no_draw`, `turn.don` with the number of DON!! placed — none when the DON!! deck is empty.
 *
 * <a id="donner"></a>
 * - **The fact `give_don`** (E5/4.10) writes `main.give_don` with the count of its `don` move and the number of the
 *   card that received — its name is the reading's (`JournalCardNames`), in the language served. A `partial` step
 *   keeps the admission: its kind, `text: null`.
 *
 * Any other rank writes nothing — a phase reached, a step of a battle, an effect: no template says them yet.
 * `turn` is the turn the line happens in — the turn of the previous state, then the turn begun from its `turn_start`
 * on.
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
        $lines = null === $fact ? [] : [self::fact($sequence, $before, $moves, $fact, $names)];
        $imposed = null === $fact && !$moves->partial;
        [$setup, $start] = [$imposed && 0 === $before->turn, $imposed && 0 < $before->turn];
        $turn = $before->turn;
        $groups = [];
        foreach ($moves->moves as $move) {
            if (StepMoveKind::TurnStart === $move->kind) {
                $turn = (int) $move->fields['turn'];
            }
            $group = $start && StepMoveKind::TurnStart !== $move->kind ? self::turn($move) : self::group($move, $setup);
            if (null === $group) {
                continue;
            }
            [$key, $seat, $weight] = $group;
            $id = $key->value . '|' . $seat . '|' . $turn;
            $groups[$id] ??= [$key, $seat, $turn, 0];
            $groups[$id][3] += $weight;
        }
        foreach ($groups as [$key, $seat, $turn, $count]) {
            $params = self::params($key, $seat, $turn, $count, $names);
            $lines[] = JournalEntry::of($sequence, $turn, $seat, $key, $params);
        }

        return $lines;
    }

    /** @param array<int, string> $names */
    private static function fact(
        int $sequence,
        GameState $before,
        StepMoves $moves,
        StepFact $fact,
        array $names,
    ): JournalEntry {
        $given = 'give_don' === $fact->kind ? self::given($before, $moves) : null;
        $key = match ($fact->kind) {
            'choose_turn_order' => 'first' === $fact->option ? JournalKey::TurnOrderFirst : JournalKey::TurnOrderSecond,
            'mulligan' => 'redraw' === $fact->option ? JournalKey::MulliganRedraw : JournalKey::MulliganKeep,
            'end_main_phase' => JournalKey::TurnEnd,
            'give_don' => null === $given ? null : JournalKey::MainGiveDon,
            default => null,
        };
        $params = ['subject' => $names[$fact->seat], ...$given ?? []];

        return null === $key
            ? new JournalEntry($sequence, $before->turn, $fact->seat, $fact->kind, ['subject' => $names[$fact->seat]])
            : JournalEntry::of($sequence, $before->turn, $fact->seat, $key, $params);
    }

    /**
     * [Above](#donner) — what the line of a `give_don` says: the count of its one `don` move and the NUMBER of the
     * card that received, which `JournalCardNames` names in the language served. Null when the step is `partial`.
     *
     * @return array{count: int, number: string}|null
     */
    private static function given(GameState $before, StepMoves $moves): ?array
    {
        $move = $moves->moves[0] ?? null;
        if ($moves->partial || null === $move || StepMoveKind::Don !== $move->kind) {
            return null;
        }
        $card = $before->seat((int) $move->fields['seat'])->cardsById()[(string) $move->fields['card']] ?? null;

        return null === $card ? null : ['count' => (int) $move->fields['count'], 'number' => $card->cardNumber];
    }

    /** @return array{JournalKey, int|null, int}|null the line a move of the setup belongs to: key, seat, weight */
    private static function group(StepMove $move, bool $setup): ?array
    {
        $fields = $move->fields;
        if (StepMoveKind::TurnStart === $move->kind) {
            return [JournalKey::TurnStart, (int) $fields['seat'], 1];
        }
        if (!$setup) {
            return null;
        }

        return match ($move->kind) {
            StepMoveKind::Shuffle => [JournalKey::DecksShuffled, null, 1],
            StepMoveKind::Designate => [JournalKey::Designated, (int) $fields['seat'], 1],
            StepMoveKind::Move => self::landing($fields['to']),
            default => null,
        };
    }

    /**
     * [Above](#debut-de-tour) — the line a move of the start of a turn belongs to: key, seat, weight (the DON!! placed
     * count by their number, every other move by one).
     *
     * @return array{JournalKey, int, int}|null
     */
    private static function turn(StepMove $move): ?array
    {
        $fields = $move->fields;
        $seat = (int) ($fields['seat'] ?? (is_array($fields['to'] ?? null) ? $fields['to']['seat'] : 0));

        return match ($move->kind) {
            StepMoveKind::Ready => [JournalKey::TurnRefresh, $seat, 1],
            StepMoveKind::Don => ZoneKind::DonDeck->value === $fields['from']
                ? [JournalKey::TurnDon, $seat, (int) $fields['count']]
                : [JournalKey::TurnRefresh, $seat, 1],
            StepMoveKind::NoDraw => [JournalKey::TurnNoDraw, $seat, 1],
            StepMoveKind::Move => [JournalKey::TurnDraw, $seat, 1],
            default => null,
        };
    }

    /** @return array{JournalKey, int, int}|null */
    private static function landing(mixed $to): ?array
    {
        if (!is_array($to)) {
            return null;
        }

        return match ($to['zone'] ?? null) {
            ZoneKind::Hand->value => [JournalKey::OpeningHand, (int) $to['seat'], 1],
            ZoneKind::Life->value => [JournalKey::Life, (int) $to['seat'], 1],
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
            JournalKey::OpeningHand, JournalKey::Life, JournalKey::TurnDraw, JournalKey::TurnDon => [
                ...$params,
                'count' => $count,
            ],
            JournalKey::TurnStart => [...$params, 'turn' => $turn],
            default => $params,
        };
    }
}
