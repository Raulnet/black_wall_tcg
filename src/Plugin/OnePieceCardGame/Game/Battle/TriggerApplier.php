<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Battle;

use App\Plugin\OnePieceCardGame\Game\Card\CompiledEffect;
use App\Plugin\OnePieceCardGame\Game\Card\CompiledTexts;
use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\FactApplier;
use App\Plugin\OnePieceCardGame\Game\Fact\FactKind;
use App\Plugin\OnePieceCardGame\Game\Move\MoveCard;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\CardInstance;
use App\Plugin\OnePieceCardGame\Game\State\CardZone;
use App\Plugin\OnePieceCardGame\Game\State\EffectOutcome;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\NoZone;
use App\Plugin\OnePieceCardGame\Game\State\QueuedEffect;
use App\Plugin\OnePieceCardGame\Game\State\StateResolution;
use App\Plugin\OnePieceCardGame\Game\State\ZoneKind;

/**
 * 10.1.5 — the `respond_to_trigger` fact: the owner of the Life card taken activates its [Déclenchement] or declines.
 *
 * <a id="decliner"></a>
 * - **`decline`** (10.1.5.2): « ajoutez la carte à votre main sans la révéler » — the top card of the Life goes to the
 *   hand, face down, the same move as a Life card with no [Déclenchement] (the public consequence a projection must
 *   make indistinguishable, E6).
 *
 * <a id="activer"></a>
 * - **`activate`** (10.1.5.1, 8.6.2.1): the card is revealed « au lieu de l'ajouter à votre main ». It leaves the Life
 *   and belongs to NO zone while its effect is activated (10.1.5.3): it is held beside the resolution
 *   (`State/NoZone`), and each effect of its `trigger` section joins the queue of the executor (`Resolve/`, 8.6),
 *   window `trigger`. The executor resolves it — or SKIPS it with its cause, as any effect —, and the card then goes
 *   to its owner's trash (`Resolve/TriggerAftermath`). The choice stays the player's: an effect the engine skips is
 *   written in the trace, the card follows 10.1.5.3 all the same. Two effects in the section opening together would be
 *   ordered by their player (8.6.1.1): the `order` request is not written, both are skipped, cause `moteur`.
 *
 * The damage was suspended (8.6.2.1): nothing here touches the battle — `DamageStep` resumes once no request is
 * pending and no effect waits. It refuses (`\DomainException`, with the rule) a seat not asked, another card than the
 * one taken, an option other than the two.
 */
#[Draft]
final readonly class TriggerApplier implements FactApplier
{
    public const string ACTIVATE = 'activate';
    public const string DECLINE = 'decline';

    public function __construct(private CompiledTexts $texts)
    {
    }

    public function kinds(): array
    {
        return [FactKind::RespondToTrigger];
    }

    public function apply(GameState $state, Fact $fact): GameState
    {
        $pending = $state->pending;
        if (null === $pending || RequestKind::Trigger !== $pending->kind || $pending->seat !== $fact->seat
            || $fact->cards !== $pending->about) {
            throw new \DomainException(sprintf(
                'Seat %d is asked no [Déclenchement] about these cards (10.1.5.1).',
                $fact->seat,
            ));
        }
        $side = $state->seat($fact->seat);
        $life = $side->zone(ZoneKind::Life)->cards;
        $top = $life[0] ?? null;
        if (null === $top || $top->id !== $fact->cards[0]) {
            throw new \DomainException('The [Déclenchement] answered is the top card of the Life taken (3.10.2).');
        }
        $state = $state->withPending(null);
        $turn = $state->turn;

        return match ($fact->option) {
            self::DECLINE => $state->withSeat(MoveCard::to($side, $top->id, ZoneKind::Life, ZoneKind::Hand, $turn)),
            self::ACTIVATE => $this->activate(
                $state->withSeat($side->withZone(new CardZone(ZoneKind::Life, array_slice($life, 1)))),
                $fact->seat,
                $top,
            ),
            default => throw new \DomainException('A [Déclenchement] is activated or declined (10.1.5.1, 10.1.5.2).'),
        };
    }

    /** 10.1.5.3 — the card in no zone, its `trigger` effects in the executor's queue. */
    private function activate(GameState $state, int $seat, CardInstance $card): GameState
    {
        $state = NoZone::holding($state, $card->withFaceUp(false));
        $opened = [];
        foreach ($this->texts->effects($card->cardNumber) as $effect) {
            if (CompiledEffect::TRIGGER === $effect->section) {
                $number = $card->cardNumber;
                $opened[] = new QueuedEffect($seat, $card->id, $number, $effect->id(), CompiledEffect::TRIGGER);
            }
        }
        $resolution = $state->resolution;
        if (1 === count($opened)) {
            return StateResolution::replaced($state, $resolution->queued($opened[0]));
        }
        foreach ($opened as $queued) {
            $resolution = $resolution->noting(EffectOutcome::skipped(
                $queued,
                EffectOutcome::CAUSE_ENGINE,
                'ordre de plusieurs effets d\'un joueur ouverts ensemble (8.6.1.1, demande `order`)',
            ));
        }

        return StateResolution::replaced($state, $resolution);
    }
}
