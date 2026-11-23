<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\Node;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\State\ActiveEffect;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Modification;
use App\Plugin\OnePieceCardGame\Game\State\ModifiedValue;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateEffects;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The instructions that act on a card of the FIELD, APPLIED to what was designated (`FieldTargets`) — 1.3.2 holding
 * everywhere: a card that is no longer where the instruction acts is left alone, and the rest is done.
 *
 * <a id="les-verbes"></a>
 * - **`ko`** (10.2.1.2) — the Character goes from the Character area to its OWNER's trash, on top (3.5.2), by
 *   `KnockOut`, the one place a K.O. happens: its DON!! return rested (6.5.5.4), its effects in progress end (3.1.6),
 *   its `[Une fois par tour]` are forgotten (10.2.13.4), and the windows a K.O. satisfies open — its `[En cas de KO]`
 *   (10.2.17), the « when … is K.O.'d » of the cards in play — with the effect's seat as the cause (10.2.1.3).
 * - **`rest`**, **`set_active`** (4.4.1) — the card is turned rested / active, the DON!! of the cost area too; one
 *   already in that state does not change (1.3.2.1); a card an effect in progress forbids to be rested (1.3.3, ADR
 *   0261, `Prohibitions::restForbidden()`) is not rested — the action is impossible, the rest of the effect applies.
 * - **`give_modifier`**, predicate **`gains`** (8.1.4.2) — an effect in progress per modification: its power or cost
 *   raised or lowered by the signed amount (2.6.3, 2.7.6), each keyword granted (10.1), on the cards designated —
 *   identities fixed now (8.4.4) —, for its duration, the effect being the seat's; none designated, nothing written.
 * - <a id="renvoyer"></a>**`return`** — the Character or Stage leaves the field for its OWNER's hand, or the bottom
 *   of its owner's deck (the last returned the bottom card), by `Move/MoveCard::inGame()`: its DON!! go to the cost
 *   area rested (6.5.5.4), it is a new card (3.1.6) — its effects in progress end, its `[Une fois par tour]` are
 *   forgotten (10.2.13.4), what it battled too (ADR 0306). Not a K.O. (10.2.1.2): no window of a K.O. opens. A
 *   protection of `leave` in play is not applied to it: such an effect is skipped before
 *   (`KoGuards::mayAlterLeaving()`, `Interference`). **`place`** of a card of the field to the bottom of its
 *   owner's deck is the same move (`FieldVerbForms#placer`), several of the player's own in the order of their
 *   selection (3.1.7, ADR 0302).
 * - **`trash`** of a Character or a Stage (`FieldVerbForms#defausser-du-terrain`) — the move of a `return`, to the top
 *   of its owner's trash: not a K.O. (10.2.1.3), no window of a K.O. opens. A **`ko` of a Stage** is that move too
 *   (`FieldVerbForms#ko-d-un-lieu`, ADR 0346).
 * - **`add`** of a Character to its owner's Life (`LifeVerbForms#ajouter-a-la-vie`) — the move of a `return`, by
 *   `KnockOut::leaving()` (ADR 0331), the card landing on top (`$tops`) or at the bottom, face up or down as printed
 *   (3.10.2, 3.10.2.1, `Move/MoveCard::inLife()`): not a K.O., no window of a K.O. opens.
 * - **`choose`** (8.4.4) — nothing: what was designated stays in the resolution for the anaphora after it
 *   (`FieldVerbForms#choisir`).
 */
#[Draft]
final class FieldVerbs
{
    /**
     * @param list<string> $ids  what the instruction designates
     * @param list<string> $tops of an `add` to the Life, the cards that land on top
     */
    public static function apply(
        GameState $state,
        QueuedEffect $effect,
        Node $instruction,
        array $ids,
        KnockOut $knockOut,
        array $tops = [],
    ): GameState {
        $verb = FieldVerbForms::verb($instruction);

        return match ($verb) {
            'ko' => FieldVerbForms::stageKnockedOut($instruction) // ADR 0346: a Stage is placed in the trash
                ? self::returned($state, $effect->seat, $ids, ZoneKind::Trash, $knockOut)
                : self::knockedOut($state, $effect->seat, $ids, $knockOut),
            'rest' => self::oriented($state, array_values(array_filter( // 1.3.3, ADR 0261: cannot be rested
                $ids,
                static fn (string $id): bool => !Prohibitions::restForbidden($state, $id),
            )), Orientation::Rested),
            'set_active' => self::oriented($state, $ids, Orientation::Active),
            FieldVerbForms::RETURN, FieldVerbForms::PLACE
                => self::returned($state, $effect->seat, $ids, FieldVerbForms::destination($instruction), $knockOut),
            FieldVerbForms::TRASH => self::returned($state, $effect->seat, $ids, ZoneKind::Trash, $knockOut),
            FieldVerbForms::ADD => self::toLife($state, $effect->seat, $ids, $tops, $instruction, $knockOut),
            FieldVerbForms::CHOOSE => $state, // 8.4.4: designated, kept for the anaphora, nothing done
            FieldVerbForms::RETARGET => self::retargeted($state, $effect->seat, $ids), // #changer-la-cible
            default => self::modified($state, $effect, $instruction, $ids),
        };
    }

    /**
     * `FieldVerbForms#changer-la-cible` — the attack in progress aimed at the card designated, still the seat's Leader
     * or Character, when the attack is aimed at that seat; else nothing (1.3.2).
     *
     * @param list<string> $ids
     */
    private static function retargeted(GameState $state, int $seat, array $ids): GameState
    {
        $battle = $state->battle;
        $side = $state->seat($seat);
        $own = [...$side->zone(ZoneKind::Leader)->ids(), ...$side->zone(ZoneKind::Character)->ids()];
        if (null === $battle || [] === $ids || !in_array($ids[0], $own, true)
            || !in_array($battle->target, $own, true)) {
            return $state;
        }

        return $state->withBattle($battle->withTarget($ids[0]));
    }

    /**
     * @param list<string> $ids the Characters designated, each K.O.'d by an effect of `$seat` (`KnockOut`), in order —
     *                          one whose K.O. waits for a replacement holds the others (`PendingKnockOut::$then`)
     */
    private static function knockedOut(GameState $state, int $seat, array $ids, KnockOut $knockOut): GameState
    {
        foreach ($ids as $index => $id) {
            foreach ($state->seats as $side) {
                if (in_array($id, $side->zone(ZoneKind::Character)->ids(), true)) {
                    return $knockOut->of($state, $side->seat, $id, $seat, array_slice($ids, $index + 1));
                }
            }
        }

        return $state;
    }

    /**
     * [Renvoyer](#renvoyer) — each card designated, still in the Character or Stage area of its owner, to `$to`.
     *
     * @param list<string> $ids
     */
    private static function returned(
        GameState $state,
        int $seat,
        array $ids,
        ?ZoneKind $to,
        KnockOut $knockOut,
    ): GameState {
        if (null === $to) {
            throw new \LogicException('A `return` is applied once its destination is read (`FieldVerbForms`).');
        }
        foreach ($ids as $index => $id) { // ADR 0331: through `KnockOut::leaving()`, its protections of `leave` read
            foreach ($state->seats as $side) {
                foreach ([ZoneKind::Character, ZoneKind::Stage] as $zone) {
                    if (in_array($id, $side->zone($zone)->ids(), true)) {
                        return $knockOut->leaving($state, $side->seat, $id, $seat, $to, array_slice($ids, $index + 1));
                    }
                }
            }
        }

        return $state;
    }

    /**
     * [Renvoyer](#renvoyer) to the Life — each Character designated, still in its owner's Character area, to the
     * top (`$tops`) or the bottom of its owner's Life, face up when printed so (3.10.2.1).
     *
     * @param list<string> $ids
     * @param list<string> $tops
     */
    private static function toLife(
        GameState $state,
        int $seat,
        array $ids,
        array $tops,
        Node $instruction,
        KnockOut $knockOut,
    ): GameState {
        $faceUp = 'face_up' === $instruction->string('state');
        foreach ($ids as $index => $id) {
            foreach ($state->seats as $side) {
                if (in_array($id, $side->zone(ZoneKind::Character)->ids(), true)) {
                    $rest = array_slice($ids, $index + 1);
                    $top = in_array($id, $tops, true);

                    return $knockOut->leaving($state, $side->seat, $id, $seat, ZoneKind::Life, $rest, $top, $faceUp);
                }
            }
        }

        return $state;
    }

    /** @param list<string> $ids */
    private static function oriented(GameState $state, array $ids, Orientation $to): GameState
    {
        $don = Orientation::Rested === $to ? DonState::Rested : DonState::Active;
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                $cards = array_map(
                    static fn (CardInstance $card): CardInstance => in_array($card->id, $ids, true)
                        ? $card->withOrientation($to)
                        : $card,
                    $side->zone($zone)->cards,
                );
                $side = $side->withZone(new CardZone($zone, $cards));
            }
            $side = $side->withDons(array_map(
                static fn (DonCard $card): DonCard => in_array($card->id, $ids, true)
                    && in_array($card->state, [DonState::Active, DonState::Rested], true)
                    ? $card->withState($don)
                    : $card,
                $side->dons,
            ));
            $state = $state->withSeat($side);
        }

        return $state;
    }

    /** @param list<string> $ids */
    private static function modified(GameState $state, QueuedEffect $effect, Node $instruction, array $ids): GameState
    {
        $cards = array_values(array_filter($ids, static fn (string $id): bool => str_contains($id, '-c')));
        if ([] === $cards) {
            return $state;
        }
        $reading = FieldVerbForms::reading($instruction);
        $source = (string) $instruction->id();
        $modifications = [];
        if (null !== $reading['modifier']) {
            [$value, $amount] = $reading['modifier'];
            $modifications[] = new Modification(ModifiedValue::from($value), $effect->card, $source, $amount);
        }
        if (null !== $reading['value']) { // 4.9.2.1, 4.9.2.2: the base fixed, not an amount added
            [$value, $amount] = $reading['value'];
            $modifications[] = new Modification(ModifiedValue::from($value), $effect->card, $source, $amount);
        }
        foreach ($reading['grants'] as $keyword) {
            $modifications[] = new Modification(ModifiedValue::Keyword, $effect->card, $source, keyword: $keyword);
        }
        $effects = $state->effects;
        foreach ($modifications as $modification) {
            $effects = $effects->with(new ActiveEffect($effect->seat, $modification, $cards, $reading['duration']));
        }

        return StateEffects::replaced($state, $effects);
    }
}
