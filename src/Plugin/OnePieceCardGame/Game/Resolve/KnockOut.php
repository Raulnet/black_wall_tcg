<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Resolve;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Cost\Restrictions;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Play\PlayEffects;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\EffectResolution;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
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
 * <a id="un-ko-qui-pourrait-etre-remplace"></a>
 * **A K.O. something in play could alter** (`Interference` on the verb `ko`, and `leave`, 4.11.2: a replacement « would
 * be K.O.'d », a prohibition « cannot be K.O.'d », a permanent effect not read): the K.O. of an effect never happens
 * then — the effect itself is skipped —, but a battle K.O.s without reading them yet (fiche 3.6.5). The effects this
 * K.O. would open are then skipped with that gap: a K.O. that should have been replaced must not open [En cas de KO].
 * And the replacement or prohibition that may have applied to a BATTLE K.O. is itself written as skipped
 * (`KoProtections`): the battle's outcome does not change, the trace counts and names it.
 *
 * Several effects of ONE seat opening together are ordered by that seat (8.6.1.1): skipped, cause `moteur`, like those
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
        private KoProtections $protections,
    ) {
    }

    /** 10.2.1.2 — `$seat`'s Character `$cardId` K.O.'d, by a battle (`$byEffectOf` null) or by that seat's effect. */
    public function of(GameState $state, int $seat, string $cardId, ?int $byEffectOf): GameState
    {
        $card = $state->seat($seat)->cardsById()[$cardId]
            ?? throw new \LogicException(sprintf('Card %s is not seat %d\'s (10.2.1.2).', $cardId, $seat));
        $opened = [...$this->own($seat, $card), ...$this->waiting($state, $seat, $card, $byEffectOf)];
        $resolution = $state->resolution;
        foreach (null === $byEffectOf ? $this->protections->inBattle($state, $seat, $card) : [] as $unread) {
            $resolution = $resolution->noting($unread);
        }
        $altered = [] === $opened ? null : $this->interference->gap($state, ['ko'], $seat, []);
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

        return StateResolution::replaced($moved, self::queued($resolution, $kept));
    }

    /**
     * 10.2.17.1 — the card's own `[En cas de KO]` effects; and its own « When this Character is K.O.'d », a `when`
     * window this engine does not read (it would resolve from the trash like an `[En cas de KO]`): skipped, named.
     *
     * @return list<array{0: QueuedEffect, 1: CompiledEffect, 2: Gap|null}>
     */
    private function own(int $seat, CardInstance $card): array
    {
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            $event = WindowEvents::event($effect, WindowEvents::KO);
            if (CompiledEffect::TEXT === $effect->section && $effect->opensOn(self::ON_KO)) {
                $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), self::ON_KO);
                $opened[] = [$queued, $effect, null];
            } elseif ('this' === $event?->node('subject')?->string('owner')) {
                $queued = new QueuedEffect($seat, $card->id, $card->cardNumber, $effect->id(), WindowEvents::WHEN);
                $opened[] = [$queued, $effect, WindowEvents::effectGap($effect)];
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
     * The effects kept join the queue, seat by seat — or, several of one seat opening together, are skipped (8.6.1.1).
     *
     * @param list<QueuedEffect> $kept
     */
    private static function queued(EffectResolution $resolution, array $kept): EffectResolution
    {
        foreach ([0, 1] as $seat) {
            $mine = array_values(array_filter(
                $kept,
                static fn (QueuedEffect $queued): bool => $queued->seat === $seat,
            ));
            foreach ($mine as $queued) {
                $resolution = 1 === count($mine)
                    ? $resolution->queued($queued)
                    : $resolution->noting(
                        EffectOutcome::skipped($queued, EffectOutcome::CAUSE_ENGINE, PlayEffects::ORDER),
                    );
            }
        }

        return $resolution;
    }
}
