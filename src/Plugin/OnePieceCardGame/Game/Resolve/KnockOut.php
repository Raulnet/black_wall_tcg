<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingKnockOut;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 10.2.1.2 — « Mettre KO » : a Character of the Character area placed in its owner's trash — by a battle lost
 * (7.1.4.1.2, `Battle/DamageStep`) or by an effect (`FieldVerbs`, the instruction `ko`). The ONE place a K.O. happens,
 * so that the windows it satisfies open wherever it comes from.
 *
 * <a id="en-cas-de-ko"></a>
 * **[En cas de KO]** (10.2.17.1): « lorsque cette carte est mise KO sur le terrain, la fenêtre d'activation est
 * satisfaite et vous devez vérifier si les conditions d'activation sont remplies. Si toutes les conditions d'activation
 * sont remplies, l'effet est activé sur le terrain. Puis, la carte Personnage ayant activé l'effet [En cas de KO] est
 * défaussée et l'effet [En cas de KO] est résolu pendant que la carte se trouve dans la Défausse. » So, in that order:
 * - the conditions of the effect are read ON THE FIELD, on the state before the move (`Cost/Restrictions`, the one
 *   reading): `[DON!! xX]` counts the DON!! the Character still holds (8.3.2.3), `[Your Turn]` the turn; one that does
 *   not hold: not activated, with its rule — and never read again from the trash, where the card holds no DON!!
 *   (6.5.5.4);
 * - then the card moves (`Move/MoveCard::inGame()`: its DON!! back rested, its effects in progress gone, 3.1.6);
 * - then the effect joins the queue, window `on_ko`, and resolves FROM THE TRASH (`ResolveEffects`): 10.2.17.2 is the
 *   exception to 8.1.3.1.3 that this change of zone between activation and resolution is.
 * Its timing is the executor's (8.6.2, 8.6.3): in a battle, it resolves before the End of the battle (7.1.5), the
 * executor running before the steps.
 *
 * <a id="quand-un-personnage-est-mis-ko"></a>
 * **« When … is K.O.'d »** (8.1.3.1.1, `WindowEvents`): the same K.O. opens the `when` windows of the cards IN PLAY —
 * both fields' Leader, Character and Stage areas, the K.O.'d card aside — whose event is this K.O.: its subject read on
 * the Character as it was on the field, its cause (`$byEffectOf`). A `when` window this engine does not read justly is
 * a skip, named. They resolve from the field like any effect.
 *
 * <a id="ce-qui-n-est-pas-un-ko"></a>
 * **What is not a K.O.** (10.2.1.3: « Si une carte Personnage est défaussée grâce à une autre méthode, elle n'est pas
 * considérée comme étant "mise KO" »): a Character trashed for a sixth one (3.7.6.1), returned to the hand or the deck
 * by a cost, trashed by any other instruction — none comes here, none opens these windows.
 *
 * <a id="un-ko-protege"></a>
 * **A K.O. something in play protects** (`KoGuards`, 1.3.3, 8.1.3.4, 4.11.2 — a K.O. « leaves » the field), read on
 * the Character still on the field and on the cause, BEFORE anything opens:
 * - **forbidden** (« cannot be K.O.'d », « cannot be removed from the field », 1.3.3: the effect that prevents wins):
 *   the K.O. does not happen — the card stays where it is, in its state, nothing opens; the prohibition is written
 *   executed (window `permanent`);
 * - **replaceable** (`KoReplacements`, 8.1.3.4): a replacement that can be applied (8.1.3.4.5) is a REQUEST to its
 *   player, `choice` — never decided here (ADR 0065). The K.O. waits in the state (`PendingKnockOut`); applied
 *   (`ReplacementAnswer`), it does not happen — no `[En cas de KO]`, no « when … is K.O.'d », the card stays —, and the
 *   replacement is written executed (window `replacement`); declined (8.1.3.4.1, written not activated), the other seat
 *   is asked, then the K.O. happens;
 * - **unreadable** (a form `KoGuards` does not read, a replacement whose action is not applied): the K.O. happens — a
 *   battle cannot be skipped; an effect that K.O.s was skipped before, by `Interference` —, the protection is written
 *   SKIPPED with its gap, and the windows this K.O. opens are skipped with it: a K.O. that should have been replaced
 *   must not open `[En cas de KO]`. An effect in play the AST did not read (`Interference::unread()`) does the same to
 *   the windows.
 * The Characters the same instruction K.O.s after this one (« K.O. up to 2 ») wait with it (`PendingKnockOut::$then`).
 *
 * Several effects of ONE seat opening together are ordered by that seat (8.6.1.1, ADR 0296, `EffectOrder`), like those
 * of a card played (`Play/PlayEffects`).
 */
#[Draft]
final readonly class KnockOut
{
    public const string ON_KO = 'on_ko';

    public function __construct(
        private CompiledTexts $texts,
        private Interference $interference,
        private WindowEvents $events,
        private KoGuards $guards,
        private KoReplacements $replacements,
    ) {
    }

    /**
     * 10.2.1.2 — `$seat`'s Character `$cardId` K.O.'d, by a battle (`$byEffectOf` null) or by that seat's effect; then
     * the Characters `$then` the same instruction K.O.s, by the same cause.
     *
     * @param list<string> $then
     */
    public function of(GameState $state, int $seat, string $cardId, ?int $byEffectOf, array $then = []): GameState
    {
        return $this->attempt($state, new PendingKnockOut($seat, $cardId, $byEffectOf, [], $then));
    }

    /**
     * <a id="un-renvoi"></a>
     * ADR 0331, 4.11.2 — `$seat`'s card `$cardId` RETURNED from the field to `$to` by `$bySeat`'s effect, then the
     * cards `$then` the same instruction returns: what protects a card from leaving the field applies as at a K.O. —
     * a prohibition makes the return impossible (1.3.3, 1.3.2), a replacement asks its player (8.1.3.4) — and nothing
     * a K.O. opens opens (10.2.1.3). A Stage is returned with no protection read: none names a Stage. To the Life
     * (`FieldVerbForms#ajouter-a-la-vie`), `$top` and `$faceUp` say where and how it lands (3.10.2, 3.10.2.1).
     *
     * @param list<string> $then
     */
    public function leaving(
        GameState $state,
        int $seat,
        string $cardId,
        int $bySeat,
        ZoneKind $to,
        array $then = [],
        bool $top = false,
        bool $faceUp = false,
    ): GameState {
        $ko = new PendingKnockOut($seat, $cardId, $bySeat, [], $then, null, [], $to, $top, $faceUp);
        if (in_array($cardId, $state->seat($seat)->zone(ZoneKind::Stage)->ids(), true)) {
            return $this->after(MoveCard::inGame($state, $seat, $cardId, ZoneKind::Stage, $to), $ko);
        }

        return $this->attempt($state, $ko);
    }

    /**
     * The K.O. tried — again, after a seat declined its replacement (8.1.3.4.1): forbidden, it does not happen;
     * replaceable, the seat asked (8.1.3.4.2) is asked and the K.O. waits; else it happens. Then the next one.
     */
    public function attempt(GameState $state, PendingKnockOut $ko): GameState
    {
        $card = $state->seat($ko->seat)->cardsById()[$ko->card]
            ?? throw new \LogicException(sprintf('Card %s is not seat %d\'s (10.2.1.2).', $ko->card, $ko->seat));
        if (null === $ko->to && KoProhibitions::forbids($state, $ko->card, $ko->byEffectOf)) { // 1.3.3, resolved
            return $this->after($state, $ko);
        }
        $forbidding = $this->guards->prohibition($state, $ko->seat, $card, $ko->byEffectOf, null !== $ko->to);
        if (null !== $forbidding) { // 1.3.3
            $noted = $state->resolution->noting(EffectOutcome::executed($forbidding));
            $state = $this->guards->consumed(StateResolution::replaced($state, $noted), $forbidding); // ADR 0272

            return $this->after($state, $ko);
        }
        $asked = $this->replacements->asked($state, $ko);
        if (null !== $asked) {
            $resolution = $state->resolution;
            $waiting = new EffectResolution(
                $resolution->queue,
                $resolution->current,
                $resolution->outcomes,
                $resolution->outside,
                $resolution->activated,
                $ko,
                $resolution->revealed,
            );

            return StateResolution::replaced($state, $waiting)
                ->withPending(new PendingRequest($asked, RequestKind::Choice, [$ko->card]));
        }

        if (null !== $ko->to) { // un renvoi: the move, no window (10.2.1.3)
            $moved = MoveCard::inGame($state, $ko->seat, $ko->card, ZoneKind::Character, $ko->to);
            $placed = ZoneKind::Life === $ko->to
                ? MoveCard::inLife($moved, $ko->seat, $ko->card, $ko->top, $ko->faceUp)
                : $moved;

            return $this->after($placed, $ko);
        }

        return $this->after($this->happens($state, $ko->seat, $card, $ko->byEffectOf), $ko);
    }

    /** The K.O. done or replaced: the next Character of the same instruction, if any is still in its area. */
    public function after(GameState $state, PendingKnockOut $ko): GameState
    {
        foreach ($ko->then as $index => $id) {
            foreach ($state->seats as $side) {
                $stage = null !== $ko->to && in_array($id, $side->zone(ZoneKind::Stage)->ids(), true);
                if ($stage || in_array($id, $side->zone(ZoneKind::Character)->ids(), true)) {
                    $rest = array_slice($ko->then, $index + 1);

                    $by = $ko->byEffectOf;

                    return null === $ko->to || null === $by
                        ? $this->of($state, $side->seat, $id, $by, $rest)
                        : $this->leaving($state, $side->seat, $id, $by, $ko->to, $rest, $ko->top, $ko->faceUp);
                }
            }
        }

        return $state;
    }

    /** 10.2.1.2 — the K.O. happens: its windows opened on the field, then the card to the trash. */
    private function happens(GameState $state, int $seat, CardInstance $card, ?int $byEffectOf): GameState
    {
        $cardId = $card->id;
        $opened = [...$this->own($state, $seat, $card, $byEffectOf), ...$this->waiting($state, $seat, $card, $byEffectOf)];
        $resolution = $state->resolution;
        $unread = $this->guards->unread($state, $seat, $card, $byEffectOf);
        if (null !== $unread) {
            [$queued, $gap] = $unread;
            $resolution = $resolution->noting(EffectOutcome::skipped($queued, $gap->cause, $gap->missing, $gap->node));
        }
        $altered = [] === $opened ? null : ($unread[1] ?? $this->interference->unread($state));
        $kept = [];
        foreach ($opened as [$queued, $effect, $gap]) {
            $gap = $altered ?? $gap;
            $rule = null === $gap && self::ON_KO === $queued->window
                ? Restrictions::failed($state, $seat, $cardId, $effect->node)
                : null;
            if (null !== $gap) {
                $resolution = $resolution->noting(
                    EffectOutcome::skipped($queued, $gap->cause, $gap->missing, $gap->node),
                );
            } elseif (null !== $rule) {
                $resolution = $resolution->noting(EffectOutcome::notActivated($queued, $rule));
            } else {
                $kept[] = $queued;
            }
        }
        $moved = MoveCard::inGame($state, $seat, $cardId, ZoneKind::Character, ZoneKind::Trash);
        // 10.2.13.4 — the move forgot what the card activated this turn; the rest is the resolution noted here.
        $resolution = new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            $resolution->outside,
            $moved->resolution->activated,
            $resolution->knockOut,
            $resolution->revealed,
        );

        return StateResolution::replaced($moved, self::queued($resolution, $kept));
    }

    /**
     * 10.2.17.1 — the card's own `[En cas de KO]` effects; and its own « When this Character is K.O.'d ».
     *
     * <a id="quand-cette-carte"></a>
     * **« When this Character is K.O.'d »** (8.1.3.1.1, its cause read as for any K.O. event, 10.2.1.3) is activated
     * on the field at the K.O. and resolves from the trash, as an `[En cas de KO]` (10.2.17.1): the FAQ answers so of
     * « [Opponent's Turn] When this Character is K.O.'d by your opponent's effect, you may trash 1 card from your
     * hand: Play this Character from your trash » (`qa_op09`: the card is trashed « when this Character is K.O.'d »,
     * then played from the trash). It joins the queue under the window `on_ko`, whose reading it shares; a form not
     * read is skipped, named.
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect, 2: Gap|null}>
     */
    private function own(GameState $state, int $seat, CardInstance $card, ?int $byEffectOf): array
    {
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            $event = WindowEvents::event($effect, WindowEvents::KO);
            $itself = 'this' === $event?->node('subject')?->string('owner');
            if (CompiledEffect::TEXT === $effect->section && $effect->opensOn(self::ON_KO)) {
                $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), self::ON_KO);
                $opened[] = [$queued, $effect, null];
            } elseif (null !== $event && $itself) {
                $gap = WindowEvents::effectGap($effect);
                if (null === $gap && !$this->events->knockedOut($state, $seat, $event, $seat, $card, $byEffectOf)) {
                    continue;
                }
                $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), self::ON_KO);
                $opened[] = [$queued, $effect, $gap];
            }
        }

        return $opened;
    }

    /**
     * 8.1.3.1.1 — the `when` windows of the OTHER cards in play whose event is a K.O. and whose subject is this one; a
     * window this engine cannot read justly is opened at every K.O. and skipped, named — never left unseen.
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect, 2: Gap|null}>
     */
    private function waiting(GameState $state, int $seat, CardInstance $card, ?int $byEffectOf): array
    {
        $opened = [];
        foreach ($state->seats as $side) {
            foreach ([ZoneKind::Leader, ZoneKind::Character, ZoneKind::Stage] as $zone) {
                foreach ($side->zone($zone)->cards as $other) {
                    foreach ($other->id === $card->id ? [] : $this->texts->effects($other->cardNumber) as $effect) {
                        $event = WindowEvents::event($effect, WindowEvents::KO);
                        if (null === $event || 'this' === $event->node('subject')?->string('owner')) {
                            continue;
                        }
                        $gap = WindowEvents::effectGap($effect);
                        if (null === $gap
                            && !$this->events->knockedOut($state, $side->seat, $event, $seat, $card, $byEffectOf)) {
                            continue;
                        }
                        $number = $other->cardNumber;
                        $queued = new QueuedEffect($side->seat, $other->id, $number, $effect->id(), WindowEvents::WHEN);
                        $opened[] = [$queued, $effect, $gap];
                    }
                }
            }
        }

        return $opened;
    }

    /**
     * The effects kept join the queue, seat by seat — in a group when one seat has several (8.6.1.1, `EffectOrder`).
     *
     * @param list<QueuedEffect> $kept
     */
    private static function queued(EffectResolution $resolution, array $kept): EffectResolution
    {
        return EffectOrder::queued($resolution, $kept);
    }
}
