<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Journal;

use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EndCause;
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
 * <a id="remettre-a-zero"></a>
 * - **The fact `reset_idle_turns`** (ADR 0469, E5/4.36.1) writes `main.reset_idle_turns`, `subject` the seat that
 *   reset the count of the turns passed; a `partial` step keeps the admission.
 *
 * <a id="activer"></a>
 * - **The fact `activate_effect`** (E5/4.24) writes `main.activate` with the number of the card activated (the fact's
 *   card, its name the reading's), its rank said in full ([`CostSteps`](../Step/CostSteps.php)); the cost has no line
 *   of its own, its moves say it, and the effect writes its own at the rank that resolves it. A `partial` step keeps
 *   the admission.
 *
 * <a id="donner"></a>
 * - **The fact `give_don`** (E5/4.10) writes `main.give_don` with the count of its `don` move and the number of the
 *   card that received — its name is the reading's (`JournalCardNames`), in the language served. A `partial` step
 *   keeps the admission: its kind, `text: null`.
 *
 * <a id="jouer-un-personnage"></a>
 * - **The fact `play_card` of a Character** (E5/4.12) writes `main.play_character` with `cost`, the DON!! its `don`
 *   move rested (0 without one), and the number of the card its `move` placed; **of a Stage** (E5/4.17),
 *   `main.play_stage` with the same params — the Stage it replaced has no line, its `move` to the trash says it;
 *   **of an Event** (E5/4.25), `main.play_event` with the same params, the card its `move` put on top of the trash —
 *   its effect has no line here (ADR 0419), nor the cost of its effect paid with it (E5/5.2.4) — the card is the first
 *   `move` from the hand. A `partial` step keeps the admission.
 *
 * <a id="sixieme"></a>
 * - **The sixth Character** (E5/4.18) writes two lines, one per fact: its `play_card` writes `main.play_character` —
 *   `cost` its `don`, the card the one the `discard_character` request of the state after is about (`$after`), kept
 *   in the hand and revealed (2.7.2, 3.7.6.1) —, its `discard_character` writes `main.discard_character` with the
 *   number of the Character its `move` put in the trash; the card then placed has no line of its own.
 *
 * <a id="attaquer"></a>
 * - **The facts of an attack** (E5/4.13) write one line each, as the rulebook writes two acts:
 *   `battle.declare_attack` with the number of the card its `rest` move rested, `battle.attack_target` with the number
 *   of the card its `attack` move aims at. A `partial` step keeps the admission.
 *
 * <a id="bloquer"></a>
 * - **The fact `block`** (E5/4.14) writes `battle.block` with the number of the card its `rest` move rested — the
 *   blocker —, or `battle.no_block` when it serves no move. A `partial` step keeps the admission.
 *
 * <a id="contrer"></a>
 * - **The fact `counter` of a Character** (E5/4.15) writes `battle.counter_character` with the number of the card its
 *   `move` trashed and `amount`, the one of its `power` move; **of an Event `[Contre]`** (E5/4.25),
 *   `battle.counter_event` with the number of the card its first `move` trashed from the hand and `cost`, the DON!!
 *   its `don` move rested (0 without one) — the cost of its `[Contre]` has no line (E5/5.2.4); `battle.no_counter` when it serves no move. A `partial` step keeps the admission.
 *
 * <a id="degat"></a>
 * - **The Damage step** (an imposed step during a battle, E5/4.16, E5/4.26) writes, at its `clash` — the first move
 *   of the rank, or behind an effect that comes first (E5/5.2.3, E5/5.2.3.1) —, `battle.clash` with `attack` and
 *   `defense` (E5/4.33, ADR 0432) — the seat of that line is the attacker's —, then
 *   one line per card it took, the seat that takes it named: `battle.damage` for a Life card to the hand (`subject`
 *   the seat hit) — two under `[Double attaque]` —, `battle.banish` for a Life card trashed by `[Exil]` (`number`),
 *   `battle.ko` for its Character K.O.'d (`number`, its name the reading's), and `battle.damage` for the damage to a
 *   Leader without Life that ends the game, before `game.victory` (ADR 0452); or `battle.failed` when the attack is
 *   lower — the attacker's, its powers said again (`attack`, `defense`, ADR 0452). A Life card whose `[Déclenchement]` is
 *   asked has no line at that rank, a card leaving no zone for the trash none, the End of the battle (`expire`) none.
 *   Each line stands at its move, among the lines of the effect the rank also serves; the final blow's damage is the
 *   last of them. A `partial` step writes nothing, as before.
 *
 * <a id="declenchement"></a>
 * - **The fact `respond_to_trigger`** (E5/4.26) writes, declined, `battle.damage` (`subject` the seat that declines) —
 *   the line of a simple damage: nothing says a question was asked —; activated, `battle.damage` THEN `battle.trigger`
 *   with the number of the card its `move` revealed (E5/4.33, ADR 0431): every damage to the Leader writes its line, at
 *   the rank of the answer, so that nothing is read before it. A `partial` step keeps the admission.
 *
 * <a id="fin"></a>
 * - **The end of the game** (E5/4.28): the fact `concede` writes `game.concede` (`subject` the seat that concedes); the
 *   `game_over` move of a rank — any rank, `partial` or not, as a `turn_start` — writes its result last:
 *   `game.victory` (`subject` the winner), `game.double_defeat` or `game.draw` (no seat, no hole). A turn taken after
 *   the seat's own (`turn_start` with `extra`) writes `turn.extra` after its `turn.start`.
 *
 * <a id="effet"></a>
 * - **An effect** (E5/4.19): each `effect` move of a rank, `partial` or not, writes its line where it stands among the
 *   moves ([`EffectLines`](EffectLines.php)) — `effect.resolve`, `effect.nothing` or `effect.skipped`; an effect not
 *   activated or waiting for its cost writes none.
 *
 * <a id="cartes"></a>
 * - **The cards an effect moves** (E5/4.20): each card move whose reason the step kept writes its line where it stands
 *   ([`EffectCardLines`](EffectCardLines.php)) — by count per seat or by card; its `ko`, its DON!! and a `reveal`'s
 *   cards are said by those lines, a `shuffle` or a `flip` by none.
 *
 * <a id="valeurs"></a>
 * - **The values and the states an effect poses** (E5/4.21): each `rest`, `ready`, `power`, `cost` or `mark` an effect
 *   posed writes its line per card where it stands ([`EffectValueLines`](EffectValueLines.php)), in any rank said in
 *   full; an `expire` none.
 *
 * <a id="don"></a>
 * - **The DON!! an effect moves** (E5/4.22): each `don` move of a route [`EffectDons`](../Step/EffectDons.php) serves
 *   writes its line where it stands ([`EffectDonLines`](EffectDonLines.php)), in an imposed rank said in full.
 *
 * - **A replacement, a protection that plays** (E5/4.27, 4.27.1): the answer to a replacement writes `effect.replace`
 *   (the fact replaced named) or `effect.decline`, then `battle.ko` or `effect.ko` when the K.O. declined happens in
 *   the rank; a `prevent` move `effect.prevent` where it stands ([`ReplacementLines`](ReplacementLines.php)).
 *
 * - **An answer to an effect that asks** (E5/4.23): its fact writes `effect.choose`, `effect.choose_count`,
 *   `effect.choose_nothing`, `effect.decline` or `effect.option` when its rank is said in full
 *   ([`AnswerLines`](AnswerLines.php)); any other keeps the admission.
 *
 * Any other rank writes nothing — a phase reached, a step of a battle: no template says them yet.
 * `turn` is the turn the line happens in — the turn of the previous state, then the turn begun from its `turn_start`
 * on.
 */
final class RankLines
{
    /**
     * @param array<int, string> $names the subject of each seat, by position
     * @param GameState|null     $after the state of the rank read — the card a sixth Character's `play_card` keeps
     *
     * @return list<JournalEntry>
     */
    public static function of(
        int $sequence,
        GameState $before,
        StepMoves $moves,
        ?StepFact $fact,
        array $names,
        ?GameState $after = null,
    ): array {
        $lines = null === $fact ? [] : [...self::damaged(self::fact($sequence, [$before, $after], $moves, $fact, $names)),
            ...ReplacementLines::knockedOut($sequence, $before, $moves, $fact)]; // E5/4.27.1: the K.O. after a refusal
        $imposed = null === $fact && !$moves->partial;
        $states = [$before, ...null === $after ? [] : [$after]];
        if ($imposed && null !== $before->battle) {
            $over = self::over($sequence, $before->turn, $moves, $names);
            $said = self::said($sequence, $before->turn, $moves, $states, $names);
            $battled = self::battled($sequence, $before, $moves, $names);
            $lines = [];
            foreach ($moves->moves as $position => $move) {
                $lines = [...$lines, ...array_filter([EffectLines::of($sequence, $before->turn, $move, $states)]),
                    ...$said[$position] ?? [], ...$battled[$position] ?? []];
            }

            return [...$lines, ...self::finalBlow($sequence, $before, $moves, $names), ...$over];
        }
        [$grouped, $turn] = self::grouped($sequence, $before->turn, $moves, $imposed, $states, $names);

        return [...$lines, ...$grouped, ...self::over($sequence, $turn, $moves, $names)];
    }

    /**
     * The lines of the moves in order: one per kind of move and seat for the setup and the start of a turn, one per
     * `turn_start`, one per `effect` where it stands.
     *
     * @param list<GameState>    $states
     * @param array<int, string> $names
     *
     * @return array{list<JournalEntry>, int} the lines, and the turn the last of them happens in
     */
    private static function grouped(
        int $sequence,
        int $turn,
        StepMoves $moves,
        bool $imposed,
        array $states,
        array $names,
    ): array {
        [$setup, $start] = [$imposed && 0 === $turn, $imposed && 0 < $turn];
        [$groups, $counts] = [[], []];
        $said = $moves->partial ? [] : self::said($sequence, $turn, $moves, $states, $names, $imposed);
        foreach ($moves->moves as $position => $move) {
            if (StepMoveKind::TurnStart === $move->kind) {
                $turn = (int) $move->fields['turn'];
            }
            foreach ($said[$position] ?? [] as $index => $line) {
                $groups['said|' . $position . '|' . $index] = $line;
            }
            $prevented = ReplacementLines::prevented($sequence, $turn, $move, $states); // E5/4.27
            if (null !== $prevented || null !== $move->verb) {
                $groups += null === $prevented ? [] : ['prevent|' . $position => $prevented];
                continue; // a card an effect moves, its K.O., its DON!!: EffectCardLines (E5/4.20)
            }
            $effect = EffectLines::of($sequence, $turn, $move, $states);
            $group = $start && StepMoveKind::TurnStart !== $move->kind ? self::turn($move) : self::group($move, $setup);
            if (null !== $effect || null === $group) {
                $groups += null === $effect ? [] : ['effect|' . $position => $effect];
                continue;
            }
            [$key, $seat, $weight] = $group;
            $id = $key->value . '|' . $seat . '|' . $turn;
            $groups[$id] ??= [$key, $seat, $turn];
            $counts[$id] = ($counts[$id] ?? 0) + $weight;
            if (StepMoveKind::TurnStart === $move->kind && true === ($move->fields['extra'] ?? false)) {
                $extra = JournalKey::TurnExtra->value . '|' . $seat . '|' . $turn;
                [$groups[$extra], $counts[$extra]] = [[JournalKey::TurnExtra, $seat, $turn], 1];
            }
        }
        $lines = [];
        foreach ($groups as $id => $group) {
            if ($group instanceof JournalEntry) {
                [$lines[], $turn] = [$group, $group->turn];
                continue;
            }
            [$key, $seat, $turn] = $group;
            $params = self::params($key, $seat, $turn, $counts[$id], $names);
            $lines[] = JournalEntry::of($sequence, $turn, $seat, $key, $params);
        }

        return [$lines, $turn];
    }

    /**
     * [Above](#cartes) — the lines of the cards an effect moves (an imposed rank) and of what it poses (any rank said
     * in full, [`EffectValueLines`](EffectValueLines.php)), by the position of the move they stand at.
     *
     * @param list<GameState>    $states
     * @param array<int, string> $names
     *
     * @return array<int, list<JournalEntry>>
     */
    private static function said(
        int $sequence,
        int $turn,
        StepMoves $moves,
        array $states,
        array $names,
        bool $imposed = true,
    ): array {
        $cards = $imposed ? EffectCardLines::of($sequence, $turn, $moves->moves, $states, $names) : [];
        $dons = $imposed ? EffectDonLines::of($sequence, $turn, $moves->moves, $states, $names) : [];
        $said = EffectValueLines::of($sequence, $turn, $moves->moves, $states, $names);
        foreach ([$cards, $dons] as $before) {
            foreach ($before as $position => $lines) {
                $said[$position] = [...$lines, ...$said[$position] ?? []];
            }
        }
        ksort($said);

        return $said;
    }

    /**
     * [Above](#declenchement) — the line of a fact, preceded by `battle.damage` when it is an activated
     * `[Déclenchement]`: the Life card it revealed is a damage taken (ADR 0431), said by the seat that answers.
     *
     * @return list<JournalEntry>
     */
    private static function damaged(JournalEntry $line): array
    {
        if (JournalKey::BattleTrigger->value !== $line->key) {
            return [$line];
        }
        $subject = ['subject' => $line->params['subject']];

        return [JournalEntry::of($line->sequence, $line->turn, $line->seat, JournalKey::BattleDamage, $subject), $line];
    }

    /**
     * [Above](#fin) — the line of the `game_over` a rank serves: `game.victory` its winner, `game.double_defeat` or
     * `game.draw` no seat — `game.draw_idle_turns` for the draw of six turns passed (ADR 0462); none without one.
     *
     * @param array<int, string> $names
     *
     * @return list<JournalEntry>
     */
    private static function over(int $sequence, int $turn, StepMoves $moves, array $names): array
    {
        $lines = [];
        foreach ($moves->moves as $move) {
            if (StepMoveKind::GameOver !== $move->kind) {
                continue;
            }
            $winner = $move->fields['winner'];
            $lines[] = match ($move->fields['result']) {
                'victory' => JournalEntry::of($sequence, $turn, (int) $winner, JournalKey::GameVictory, [
                    'subject' => $names[(int) $winner],
                ]),
                'double_defeat' => JournalEntry::of($sequence, $turn, null, JournalKey::GameDoubleDefeat, []),
                default => JournalEntry::of($sequence, $turn, null, self::draw($move->fields['causes']), []),
            };
        }

        return $lines;
    }

    /** The line of a draw: by its cause, the one both seats carry (`idle_turns`, ADR 0462, or the loop). */
    private static function draw(mixed $causes): JournalKey
    {
        return is_array($causes) && EndCause::IdleTurns->value === ($causes[0] ?? null)
            ? JournalKey::GameDrawIdleTurns
            : JournalKey::GameDraw;
    }

    /**
     * @param array{GameState, GameState|null} $states the state before, and the state after when the reading has it
     * @param array<int, string>               $names
     */
    private static function fact(
        int $sequence,
        array $states,
        StepMoves $moves,
        StepFact $fact,
        array $names,
    ): JournalEntry {
        [$before, $after] = $states;
        $answer = AnswerLines::of($sequence, $before, $moves, $fact, $names, $after);
        if (null !== $answer) {
            return $answer; // AnswerLines: an answer to an effect, its rank said in full (E5/4.23)
        }
        $given = match ($fact->kind) {
            'give_don' => self::given($before, $moves),
            'play_card' => self::played($before, $moves, $after),
            'discard_character' => self::trashed($before, $moves),
            'declare_attack' => self::named($before, $moves, StepMoveKind::Rest),
            'choose_attack_target' => self::named($before, $moves, StepMoveKind::Attack),
            'block' => self::blocked($before, $moves),
            'counter' => self::countered($before, $moves),
            'respond_to_trigger' => self::triggered($before, $moves),
            'activate_effect' => $moves->partial ? null : self::number($before, $fact->cards[0] ?? null),
            default => null,
        };
        $key = match ($fact->kind) {
            'choose_turn_order' => 'first' === $fact->option ? JournalKey::TurnOrderFirst : JournalKey::TurnOrderSecond,
            'mulligan' => 'redraw' === $fact->option ? JournalKey::MulliganRedraw : JournalKey::MulliganKeep,
            'end_main_phase' => JournalKey::TurnEnd,
            'give_don' => null === $given ? null : JournalKey::MainGiveDon,
            'play_card' => null === $given ? null : self::playKey($moves),
            'discard_character' => null === $given ? null : JournalKey::MainDiscardCharacter,
            'declare_attack' => null === $given ? null : JournalKey::BattleDeclareAttack,
            'choose_attack_target' => null === $given ? null : JournalKey::BattleAttackTarget,
            'block' => null === $given ? null : ([] === $given ? JournalKey::BattleNoBlock : JournalKey::BattleBlock),
            'counter' => null === $given ? null : match (true) {
                [] === $given => JournalKey::BattleNoCounter,
                isset($given['cost']) => JournalKey::BattleCounterEvent,
                default => JournalKey::BattleCounterCharacter,
            },
            'respond_to_trigger' => null === $given ? null
                : ([] === $given ? JournalKey::BattleDamage : JournalKey::BattleTrigger),
            'concede' => $moves->partial ? null : JournalKey::GameConcede,
            'reset_idle_turns' => $moves->partial ? null : JournalKey::MainResetIdleTurns,
            'activate_effect' => null === $given ? null : JournalKey::MainActivate,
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

    /**
     * [Above](#jouer-un-personnage) — what the line of a Character played says: the DON!! rested and the NUMBER of the
     * card placed. Null when the step is `partial`.
     *
     * @return array{cost: int, number: string}|null
     */
    private static function played(GameState $before, StepMoves $moves, ?GameState $after): ?array
    {
        if ($moves->partial) {
            return null;
        }
        $placed = self::fromHand($moves);
        $id = $placed->card ?? self::sixth($after);
        $don = $moves->moves[0] ?? null;
        $cost = StepMoveKind::Don === $don?->kind ? (int) $don->fields['count'] : 0;
        $number = self::number($before, $id);

        return null === $number ? null : ['cost' => $cost, ...$number];
    }

    /**
     * [Above](#sixieme) — the card a sixth Character's `play_card` kept in the hand, revealed (2.7.2, 3.7.6.1): the
     * one the `discard_character` request of the state after is about. Null without that request.
     */
    private static function sixth(?GameState $after): ?string
    {
        $pending = $after?->pending;

        return RequestKind::DiscardCharacter === $pending?->kind ? $pending->about[0] ?? null : null;
    }

    /**
     * [Above](#sixieme) — what the line of a `discard_character` says: the NUMBER of the Character its `move` put in
     * the trash. Null when the step is `partial`.
     *
     * @return array{number: string}|null
     */
    private static function trashed(GameState $before, StepMoves $moves): ?array
    {
        foreach ($moves->partial ? [] : $moves->moves as $move) {
            $from = $move->fields['from'] ?? null;
            if (StepMoveKind::Move === $move->kind && is_array($from) && ZoneKind::Character->value === $from['zone']) {
                return self::number($before, $move->card);
            }
        }

        return null;
    }

    /**
     * [Above](#jouer-un-personnage) — the card played: the FIRST `move` from the hand — the card placed after its
     * payment and a Stage replaced, the Event before the moves of its effect's cost (E5/5.2.4). Null for none.
     */
    private static function fromHand(StepMoves $moves): ?StepMove
    {
        foreach ($moves->moves as $move) {
            $from = $move->fields['from'] ?? null;
            if (StepMoveKind::Move === $move->kind && is_array($from) && ZoneKind::Hand->value === $from['zone']) {
                return $move;
            }
        }

        return null;
    }

    /** [Above](#jouer-un-personnage) — the key of a card played: by the zone its `move` from the hand reaches. */
    private static function playKey(StepMoves $moves): JournalKey
    {
        $to = self::fromHand($moves)?->fields['to'] ?? null;

        return match (is_array($to) ? $to['zone'] : null) {
            ZoneKind::Stage->value => JournalKey::MainPlayStage,
            ZoneKind::Trash->value => JournalKey::MainPlayEvent,
            default => JournalKey::MainPlayCharacter,
        };
    }

    /**
     * [Above](#attaquer) — what the line of a fact of an attack says: the NUMBER of the card its one move names, the
     * attacker rested (`rest`) or the target aimed at (`attack`). Null when the step is `partial`.
     *
     * @return array{number: string}|null
     */
    private static function named(GameState $before, StepMoves $moves, StepMoveKind $kind): ?array
    {
        $move = $moves->moves[0] ?? null;
        if ($moves->partial || 1 !== count($moves->moves) || $kind !== $move?->kind) {
            return null;
        }
        $cards = $move->fields['cards'] ?? null;
        $id = StepMoveKind::Rest === $kind ? (is_array($cards) ? $cards[0] ?? null : null) : $move->fields['target'];

        return self::number($before, $id);
    }

    /**
     * [Above](#bloquer) — what the line of a `block` says: the NUMBER of the blocker its `rest` move rested, nothing
     * when it serves no move (« Ne pas bloquer »). Null when the step is `partial`.
     *
     * @return array{number?: string}|null
     */
    private static function blocked(GameState $before, StepMoves $moves): ?array
    {
        if ($moves->partial) {
            return null;
        }
        if ([] === $moves->moves) {
            return [];
        }

        $cards = $moves->moves[0]->fields['cards'] ?? null;

        return is_array($cards) ? self::number($before, $cards[0] ?? null) : null;
    }

    /**
     * [Above](#contrer) — what the line of a `counter` says: the NUMBER of the card its `move` trashed and the amount
     * of its `power` move — a Character —, or the DON!! its `don` move rested — an Event, the card its last `move` —;
     * nothing when it serves no move (« Ne pas contrer »). Null when the step is `partial`.
     *
     * @return array{number?: string, amount?: int, cost?: int}|null
     */
    private static function countered(GameState $before, StepMoves $moves): ?array
    {
        if ($moves->partial || [] === $moves->moves) {
            return $moves->partial ? null : [];
        }
        [$move, $power] = [$moves->moves[0], $moves->moves[1] ?? null];
        if (StepMoveKind::Power !== $power?->kind) {
            $trashed = self::fromHand($moves);
            $number = self::number($before, $trashed?->card);
            $cost = StepMoveKind::Don === $move->kind ? (int) $move->fields['count'] : 0;

            return null === $number ? null : ['cost' => $cost, ...$number];
        }
        $number = self::number($before, $move->card);

        return null === $number ? null : [...$number, 'amount' => (int) $power->fields['amount']];
    }

    /**
     * [Above](#declenchement) — what the line of a `respond_to_trigger` says: nothing more for a declined one, whose
     * line is the damage's; the NUMBER of the card its `move` revealed for an activated one. Null when `partial`.
     *
     * @return array{number?: string}|null
     */
    private static function triggered(GameState $before, StepMoves $moves): ?array
    {
        $move = $moves->moves[0] ?? null;
        if ($moves->partial || null === $move || 1 !== count($moves->moves)) {
            return null;
        }
        $to = $move->fields['to'] ?? null;

        return is_array($to) && ZoneKind::Hand->value === $to['zone'] ? [] : self::number($before, $move->card);
    }

    /**
     * [Above](#degat) — the lines of a rank of the Damage step, by the position of the move they stand at: the powers
     * compared at its `clash`, wherever it stands — an effect may come first (E5/5.2.3.1) —, then the attack failed, or
     * one line per card it took — a Life card to the hand, a Life card banished, a Character K.O.'d. A card leaving no
     * zone for the trash (10.1.5.3) and the End (`expire`) write none.
     *
     * @param array<int, string> $names
     *
     * @return array<int, list<JournalEntry>>
     */
    private static function battled(int $sequence, GameState $before, StepMoves $moves, array $names): array
    {
        $active = (int) $before->activeSeat;
        $lines = [];
        foreach ($moves->moves as $position => $move) {
            if (StepMoveKind::Clash === $move->kind) {
                $params = ['attack' => (int) $move->fields['attack'], 'defense' => (int) $move->fields['defense']];
                $keys = true === $move->fields['won'] ? [JournalKey::BattleClash]
                    : [JournalKey::BattleClash, JournalKey::BattleFailed];
                $lines[$position] = array_map(static fn (JournalKey $key): JournalEntry
                    => JournalEntry::of($sequence, $before->turn, $active, $key, $params), $keys);
                if (true !== $move->fields['won']) {
                    return $lines; // the attack failed: nothing taken
                }
                continue;
            }
            $prevented = ReplacementLines::prevented($sequence, $before->turn, $move, [$before]);
            $took = self::took($sequence, $before, $move, $names[1 - $active]);
            $lines[$position] = [...null === $prevented ? [] : [$prevented], // E5/4.27: the K.O. forbidden
                ...null === $took ? [] : [JournalEntry::of($sequence, $before->turn, 1 - $active, ...$took)]];
        }

        return $lines;
    }

    /**
     * [Above](#degat) — what a battle took by `$move`, as a key and its params: a Life card to the hand, a Life card
     * banished, a Character K.O.'d; null for any other move — a card an effect moves among them.
     *
     * @return array{JournalKey, array<string, string>}|null
     */
    private static function took(int $sequence, GameState $before, StepMove $move, string $defender): ?array
    {
        $from = $move->fields['from'] ?? null;
        $to = $move->fields['to'] ?? null;
        if (StepMoveKind::Move !== $move->kind || !is_array($from) || !is_array($to) || null !== $move->verb) {
            return null;
        }
        [$key, $params] = match ($from['zone']) {
            ZoneKind::Life->value => ZoneKind::Hand->value === $to['zone']
                ? [JournalKey::BattleDamage, ['subject' => $defender]]
                : [JournalKey::BattleBanish, self::number($before, $move->card)],
            ZoneKind::Character->value => [JournalKey::BattleKo, self::number($before, $move->card)],
            default => [null, null],
        };
        if (null === $key) {
            return null;
        }

        return [$key, $params ?? throw new \LogicException(sprintf(
            'The card a battle took at rank %d is in no seat of the state before.',
            $sequence,
        ))];
    }

    /**
     * [Above](#degat) — the damage of the final blow, last of the battle's lines: the rank ends the game by a damage to
     * a Leader without Life (1.2.1.1.1, ADR 0452), its `game_over` naming the attacker the winner and the defender lost
     * for `no_life`.
     *
     * @param array<int, string> $names
     *
     * @return list<JournalEntry>
     */
    private static function finalBlow(int $sequence, GameState $before, StepMoves $moves, array $names): array
    {
        $active = (int) $before->activeSeat;
        foreach ($moves->moves as $move) {
            $causes = $move->fields['causes'] ?? null;
            if (StepMoveKind::GameOver === $move->kind && 'victory' === $move->fields['result']
                && $active === (int) $move->fields['winner'] && is_array($causes)
                && 'no_life' === ($causes[1 - $active] ?? null)) {
                $subject = ['subject' => $names[1 - $active]];

                return [JournalEntry::of($sequence, $before->turn, 1 - $active, JournalKey::BattleDamage, $subject)];
            }
        }

        return [];
    }

    /** @return array{number: string}|null the NUMBER of the card `$id` in `$before`, null when no seat holds it */
    private static function number(GameState $before, mixed $id): ?array
    {
        foreach ($before->seats as $seat) {
            $card = $seat->cardsById()[(string) $id] ?? null;
            if (null !== $card) {
                return ['number' => $card->cardNumber];
            }
        }

        return null;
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
