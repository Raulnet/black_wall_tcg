<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Service\GameSetup\Step;

use App\Plugin\OnePieceCardGame\Game\Battle\TriggerApplier;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * The `[Déclenchement]` of a Life card a damage took (10.1.5, one-piece E5/4.26) — its two answers and the way of its
 * card, read in the two states and the fact, never in the engine. Its EFFECT is not said here (ADR 0419): the rank
 * where it applies is read by [`BattleEffectSteps#declenchement`](BattleEffectSteps.php#declenchement) and
 * [`EffectCardRest#joue`](EffectCardRest.php#joue) (one-piece E5/5.2.6).
 *
 * <a id="refuse"></a>
 * - **Declined** (`add_to_hand`, option `decline`, 10.1.5.2): `move {card, from: life, to: hand, faceDown: false}` —
 *   « sans la révéler »: the card is named by its place in the hand to the other seat (`StepNames`), exactly as the
 *   Life card of a simple damage (`LifeSteps`). **The secret** ([below](#secret)): nothing else says a question was
 *   asked. The outcomes of the rank before (a replacement of the damage declined, E5/5.2.5) are emptied by the fact
 *   (`Procedure/AdvancingRules`): the resolution is otherwise the same.
 *
 * <a id="active"></a>
 * - **Activated** (`reveal_trigger`, option `activate`, 10.1.5.1, 10.1.5.3): the card revealed and held in no zone —
 *   `move {card, revealed, from: life, to: outside, faceDown: false}`, `revealed` its name by place in the Life for the
 *   seat that did not see it (`StepMove#revele`), its identity at arrival for both (`resolution.outside` is served as
 *   is). Its effects join the queue in the same rank: queued, not applied — the effect is the next ranks'.
 *
 * <a id="apres"></a>
 * - **After its effect** (10.1.5.3, `Resolve/TriggerAftermath`): the imposed rank that starts with the card in no zone
 *   and nothing of it left to resolve — no effect queued nor resolving — places it on its owner's trash,
 *   `move {card, from: outside, to: trash, faceDown: false}`, then the battle goes on (`DamageSteps`). A `[Déclenchement]`
 *   whose cost was refused (8.3.1.4) is not activated and reaches this rank all the same. A rank where its effect is
 *   done first serves the effect's moves, then this one
 *   ([`BattleEffectSteps#declenchement`](BattleEffectSteps.php#declenchement)).
 *
 * <a id="secret"></a>
 * **The kind of the step** a declined `[Déclenchement]` writes is served, to any reader but the seat asked (the other
 * seat, and a reader without a seat), as `imposed` with no seat — the kind of the rank where a simple damage moves its
 * Life card: the moves, the journal line (`battle.damage`) and the counts then read as a simple damage's, to the
 * identity of the card.
 */
final class TriggerSteps
{
    public const string FACT = 'respond_to_trigger';

    /** @return list<StepMove>|null the moves of a `respond_to_trigger` fact, null when the states are not it */
    public static function fact(GameState $before, GameState $after, StepFact $fact): ?array
    {
        $pending = $before->pending;
        if (self::FACT !== $fact->kind || RequestKind::Trigger !== $pending?->kind || $pending->seat !== $fact->seat
            || 1 !== count($pending->about) || null !== $after->outcome
            || json_encode($before->battle?->toArray()) !== json_encode($after->battle?->toArray())
            || json_encode($before->effects->toArray()) !== json_encode($after->effects->toArray())) {
            return null;
        }
        $card = $pending->about[0];
        $life = ['seat' => $fact->seat, 'zone' => ZoneKind::Life->value];
        if (TriggerApplier::DECLINE === $fact->option) {
            $hand = ['seat' => $fact->seat, 'zone' => ZoneKind::Hand->value];
            $was = $before->resolution->withoutOutcomes(); // [above](#refuse): the outcomes a fact empties
            $same = json_encode($was->toArray()) === json_encode($after->resolution->toArray());

            return $same ? [StepMove::card($card, $life, $hand, false, $before, $after)] : null;
        }
        $held = array_map(static fn ($one): string => $one->id, $after->resolution->outside);
        if (TriggerApplier::ACTIVATE !== $fact->option || !in_array($card, $held, true)) {
            return null;
        }
        $outside = ['seat' => $fact->seat, 'zone' => StepPlaces::OUTSIDE];

        return [StepMove::revealed($card, $life, $outside, $before, $after)];
    }

    /**
     * [Above](#apres) — the card of an activated `[Déclenchement]` placed on the trash: `[]` when no card is held in no
     * zone before, its one move when the two states read as 10.1.5.3, null otherwise.
     *
     * @return list<StepMove>|null
     */
    public static function aftermath(GameState $before, GameState $after): ?array
    {
        $resolution = $before->resolution;
        if ([] === $resolution->outside) {
            return [];
        }
        if (1 !== count($resolution->outside) || [] !== $resolution->queue || null !== $resolution->current
            || null !== $resolution->knockOut) {
            return null;
        }
        $card = $resolution->outside[0]->id;
        $seat = NoZone::seatOf($resolution->outside[0]);
        $released = NoZone::released($before, $card)->resolution;
        $trash = $after->seat($seat)->zone(ZoneKind::Trash)->ids();
        if (json_encode($released->toArray()) !== json_encode($after->resolution->toArray())
            || $card !== ($trash[0] ?? null)) {
            return null;
        }
        $where = ['seat' => $seat, 'zone' => StepPlaces::OUTSIDE];
        $whence = ['seat' => $seat, 'zone' => ZoneKind::Trash->value];

        return [StepMove::card($card, $where, $whence, false, $before, $after)];
    }

    /**
     * [Above](#secret) — the kind and the seat of the step `$fact` wrote, as `$forSeat` reads it.
     *
     * @return array{string, int|null}
     */
    public static function served(?StepFact $fact, ?int $forSeat): array
    {
        if (null === $fact) {
            return ['imposed', null];
        }
        if (self::FACT === $fact->kind && TriggerApplier::DECLINE === $fact->option && $forSeat !== $fact->seat) {
            return ['imposed', null];
        }

        return [$fact->kind, $fact->seat];
    }
}
