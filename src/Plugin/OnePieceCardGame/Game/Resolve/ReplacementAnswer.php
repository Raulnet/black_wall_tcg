<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Cost\OncePerTurn;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingKnockOut;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 8.1.3.4 — the answer to a K.O. that waits for its replacement, a `respond_to_effect` fact (`EffectAnswerApplier`
 * hands it here while `EffectResolution::$knockOut` is set):
 * - **applied** (option `t{n}`, the replacement's effect; cards: its card, then the DON!! it returns): the replacement
 *   is written executed (window `replacement`), its action is done (`KoReplacements::applied()`), and the K.O. does NOT
 *   happen — no window opens, the Character stays where it is, in its state (8.1.3.4.3: nothing else replaces it);
 * - **applied, its action asking more** (« place 3 cards from your trash … in any order »,
 *   `KoReplacements#en-plusieurs-demandes`): the K.O. keeps waiting with the replacement being applied
 *   (`PendingKnockOut::$applying`), and its player is asked, by `target` requests, each card then their order — each
 *   answer (`choose_target`, then `place_in_order`) checked against `KoReplacements::pick()`; the cards designated and
 *   ordered, the action is done and written executed, and the K.O. does not happen;
 * - **declined** (option `decline`, 8.1.3.4.1): each replacement the seat could apply is written not activated, with
 *   that rule, and the K.O. is tried again (`KnockOut::attempt()`): the other seat is asked if it has one (8.1.3.4.2),
 *   else the K.O. happens.
 * Then the Characters the same instruction K.O.s after this one (`PendingKnockOut::$then`).
 *
 * <a id="une-fois-pour-tous"></a>
 * **One application keeps them all** (`covered()`): the Characters the same instruction K.O.s or removes after this one
 * leave the field AT THE SAME TIME as it, and a replacement applied once replaces the situation for every one of them
 * it could replace — they stay, with no request more. The official FAQ says so: « If 2 of my Characters with a type
 * including "Red-Haired Pirates" would leave the field at the same time, do I have to rest 2 cards? — No. In this case,
 * rest 1 of your cards, and neither Character leaves the field. » (`qa_op17`); « you can either choose to rest two of
 * your cards to keep both Characters on the field, or do nothing » (`faq_op15-eb04`), « you may keep both … by adding 1
 * card from the top of your Life cards to your hand » (`faq_op15-eb04`). What it could replace is read on the state
 * BEFORE its action is done (a card rested to pay it is no longer one to rest).
 *
 * An answer that is not one of the choices of the seat asked is refused (`\DomainException`, with the rule).
 */
#[Draft]
final readonly class ReplacementAnswer
{
    public function __construct(private KoReplacements $replacements, private KnockOut $knockOut)
    {
    }

    public function answered(GameState $state, Fact $fact, PendingKnockOut $ko): GameState
    {
        if (null !== $ko->applying) {
            return $this->designated($state, $fact, $ko);
        }
        $choices = $this->replacements->choices($state, $ko, $fact->seat);
        $cleared = StateResolution::replaced($state->withPending(null), self::waiting($state->resolution, null));
        if (EffectAnswerApplier::DECLINE === $fact->option && [] === $fact->cards) {
            $resolution = $cleared->resolution;
            $noted = [];
            foreach ($choices as [$queued]) {
                if (!in_array($queued->effect . $queued->card, $noted, true)) {
                    $resolution = $resolution->noting(EffectOutcome::notActivated($queued, '8.1.3.4.1'));
                    $noted[] = $queued->effect . $queued->card;
                }
            }

            $declined = StateResolution::replaced($cleared, $resolution);

            return $this->knockOut->attempt($declined, $ko->declinedBy($fact->seat));
        }
        foreach ($choices as [$queued, $effect, $designates]) {
            if ($fact->option === $queued->effect && $fact->cards === KoReplacements::named($designates)) {
                $ko = $this->covered($cleared, $ko, $queued); // une fois pour tous, read before the action
                $cleared = OncePerTurn::activated($cleared, $queued->card, $effect->node); // 10.2.13.3, applied
                if (KoReplacements::PLACE_TRASH === KoReplacements::form($effect)) {
                    return $this->asked($cleared, $ko->applying($queued));
                }
                $executed = $cleared->resolution->noting(EffectOutcome::executed($queued));
                $noted = StateResolution::replaced($cleared, $executed);
                $replaced = $this->replacements->applied($noted, $queued, $effect, $designates, $this->knockOut);

                return null === $replaced->resolution->knockOut ? $this->knockOut->after($replaced, $ko) : $replaced;
            }
        }

        throw new \DomainException(sprintf(
            'Seat %d cannot replace the K.O. of %s that way (8.1.3.4, 8.1.3.4.5).',
            $fact->seat,
            $ko->card,
        ));
    }

    /**
     * [Une fois pour tous](#une-fois-pour-tous) — the K.O. without the cards of `$ko->then` that `$queued`, applied
     * now, could replace too: they leave at the same time, and stay with it.
     */
    private function covered(GameState $state, PendingKnockOut $ko, QueuedEffect $queued): PendingKnockOut
    {
        $then = [];
        foreach ($ko->then as $id) {
            $owner = self::owner($state, $id, null !== $ko->to);
            $other = null === $owner
                ? null
                : new PendingKnockOut($owner, $id, $ko->byEffectOf, [], [], null, [], $ko->to, $ko->top, $ko->faceUp);
            $same = null === $other ? [] : array_filter(
                $this->replacements->choices($state, $other, $queued->seat),
                static fn (array $choice): bool => $choice[0]->effect === $queued->effect
                    && $choice[0]->card === $queued->card,
            );
            if ([] === $same) {
                $then[] = $id;
            }
        }

        return new PendingKnockOut(
            $ko->seat,
            $ko->card,
            $ko->byEffectOf,
            $ko->declined,
            $then,
            $ko->applying,
            $ko->chosen,
            $ko->to,
            $ko->top,
            $ko->faceUp,
        );
    }

    /** The seat whose Character (or Stage, for a removal) `$id` is, or null when it is no longer there. */
    private static function owner(GameState $state, string $id, bool $stage): ?int
    {
        foreach ($state->seats as $side) {
            $here = in_array($id, $side->zone(ZoneKind::Character)->ids(), true)
                || ($stage && in_array($id, $side->zone(ZoneKind::Stage)->ids(), true));
            if ($here) {
                return $side->seat;
            }
        }

        return null;
    }

    /** 8.4.4, 3.1.7 — a card, or the order of the cards, the replacement being applied designates. */
    private function designated(GameState $state, Fact $fact, PendingKnockOut $ko): GameState
    {
        $pick = $this->replacements->pick($state, $ko);
        if (null === $pick || null !== $fact->option || RequestKind::Target !== $state->pending?->kind
            || !$pick->allows($fact->cards)) {
            throw new \DomainException(sprintf(
                'The replacement cannot designate [%s] (8.4.4.1, 3.1.7).',
                implode(', ', $fact->cards),
            ));
        }
        $cleared = $state->withPending(null);

        return $pick->ordered
            ? $this->done($cleared, $ko, $fact->cards)
            : $this->asked($cleared, $ko->choosing($fact->cards));
    }

    /**
     * The K.O. waiting with `$ko`'s replacement being applied: what one result only allows is taken, then its player
     * is asked the next card or the order (`target`) — or, everything designated, the action is done.
     */
    private function asked(GameState $state, PendingKnockOut $ko): GameState
    {
        $applying = $ko->applying ?? throw new \LogicException('No replacement is being applied.');
        while (null !== ($pick = $this->replacements->pick($state, $ko))) {
            $only = $pick->only();
            if (null === $only) {
                $waiting = StateResolution::replaced($state, self::waiting($state->resolution, $ko));
                $about = [$applying->card];

                return $waiting->withPending(new PendingRequest($applying->seat, RequestKind::Target, $about, 1));
            }
            if ($pick->ordered) {
                return $this->done($state, $ko, $only);
            }
            $ko = $ko->choosing($only);
        }

        return $this->done($state, $ko, $ko->chosen);
    }

    /**
     * 8.1.3.4 — the cards placed in the order designated, the replacement written executed, the K.O. not happening.
     *
     * @param list<string> $ordered
     */
    private function done(GameState $state, PendingKnockOut $ko, array $ordered): GameState
    {
        $applying = $ko->applying ?? throw new \LogicException('No replacement is being applied.');
        $placed = KoReplacements::placed($state, $applying->seat, $ordered);
        $resolution = self::waiting($placed->resolution, null)->noting(EffectOutcome::executed($applying));

        return $this->knockOut->after(StateResolution::replaced($placed->withPending(null), $resolution), $ko);
    }

    private static function waiting(EffectResolution $resolution, ?PendingKnockOut $ko): EffectResolution
    {
        return new EffectResolution(
            $resolution->queue,
            $resolution->current,
            $resolution->outcomes,
            $resolution->outside,
            $resolution->activated,
            $ko,
            $resolution->revealed,
        );
    }
}
