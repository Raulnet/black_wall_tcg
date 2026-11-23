<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Effect\CurrentKeywords;
use App\Plugin\OnePieceCardGame\Game\Effect\EffectKeyword;
use App\Plugin\OnePieceCardGame\Game\Resolve\BlockProhibitions;
use App\Plugin\OnePieceCardGame\Game\Resolve\Prohibitions;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\Orientation;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * What the ATTACKED seat could choose during a battle — the three places where a request is posed only when there is
 * a real choice.
 *
 * <a id="reponse-unique"></a>
 * **A request with one answer is not posed.** Without [Bloqueur] the `block` request would offer « Ne pas bloquer »
 * alone; without a Counter the `counter` request « Ne pas contrer » alone; a Life card without [Déclenchement] the
 * `trigger` request « Ajouter à ma main » alone. None asks anything, so none is posed, and the step goes on. Each
 * method below says whether there is something to choose; the step poses its request when it says yes.
 *
 * <a id="qui-bloque"></a>
 * - 7.1.2.1, 10.1.4.1 — `blockers()`: the attacked seat's cards whose [Bloqueur] may be activated. « Lorsque l'une de
 *   vos AUTRES cartes est attaquée », « en épuisant cette carte »: a card of its Leader or Character area that has
 *   [Bloqueur] now (`Effect/CurrentKeywords`), is ACTIVE (it is activated by resting it) and is not the card attacked.
 *   The Leader is not excluded: no rule keeps a Leader from carrying [Bloqueur]. None that an effect in progress
 *   forbids to activate it, on the card or on its player (`Resolve/BlockProhibitions`, 1.3.3). None when the attacker
 *   has [Imblocable] (10.1.7.1). A card whose printed power is « - » blocks like any other, at 0 (ADR 0253).
 * - 7.1.3.1 — `counters()`: the cards of its hand it may counter with — a Character with a Counter it may trash
 *   (7.1.3.1.1, `CounterValues`: there is always a Leader to receive it), an Event with `[Contre]` it may activate
 *   (7.1.3.1.2, `CounterEvents`).
 * - 10.1.5.1 — `hasTrigger()`: the Life card taken has a [Déclenchement] — a `trigger` section in its artefact — its
 *   owner may activate.
 *
 * Hiding from the opponent that a [Déclenchement] was declined (10.1.5.2), when the `trigger` request is posed for
 * some Life cards only, is the work of the per-seat projection (E6), not of this class.
 */
#[Draft]
final readonly class DefenderChoices
{
    public function __construct(
        private CurrentKeywords $keywords,
        private CompiledTexts $texts,
        private CounterValues $values,
        private CounterEvents $events,
    ) {
    }

    /** @return list<string> the attacked seat's cards that may block (7.1.2.1, 10.1.4.1, 10.1.7.1) */
    public function blockers(GameState $state): array
    {
        $battle = $state->battle;
        $active = $state->activeSeat;
        if (null === $battle || null === $battle->target || null === $active) {
            return [];
        }
        $attacker = $state->seat($active)->cardsById()[$battle->attacker] ?? null;
        if (null === $attacker || $this->keywords->has($state, $active, $attacker, EffectKeyword::Unblockable)) {
            return [];
        }
        $side = $state->seat(1 - $active);
        $blockers = array_filter(
            [...$side->zone(ZoneKind::Leader)->cards, ...$side->zone(ZoneKind::Character)->cards],
            fn (CardInstance $card): bool => $card->id !== $battle->target
                && Orientation::Active === $card->orientation && !Prohibitions::restForbidden($state, $card->id)
                && !BlockProhibitions::forbids($state, $card->id, 1 - $active)
                && $this->keywords->has($state, 1 - $active, $card, EffectKeyword::Blocker),
        );

        return array_values(array_map(static fn (CardInstance $card): string => $card->id, $blockers));
    }

    /** @return list<string> the attacked seat's cards it may counter with (7.1.3.1), hand order of each kind */
    public function counters(GameState $state): array
    {
        $active = $state->activeSeat;
        if (null === $state->battle || null === $active) {
            return [];
        }

        return [...$this->values->inHand($state, 1 - $active), ...$this->events->offered($state, 1 - $active)];
    }

    /** 10.1.5.1 — the Life card `$cardId` of `$seat`, being taken, has a [Déclenchement] to activate. */
    public function hasTrigger(GameState $state, int $seat, string $cardId): bool
    {
        $card = $state->seat($seat)->cardsById()[$cardId]
            ?? throw new \LogicException(sprintf('Card %s is not seat %d\'s (10.1.5.1).', $cardId, $seat));
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            if (CompiledEffect::TRIGGER === $effect->section) {
                return true;
            }
        }

        return false;
    }
}
