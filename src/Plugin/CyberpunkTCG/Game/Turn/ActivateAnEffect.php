<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Turn;

use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\ActivationCost;
use App\Plugin\CyberpunkTCG\Game\Effect\EffectEngine;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Readiness;
use App\Plugin\CyberpunkTCG\Game\State\SeatState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="activer-un-effet"></a>
 * The consequence of `activate` — cyberpunk E8/2.19, 8.14, 10.18 to 10.21: the offer judged the activation first
 * (`Request\Turn\ActivateRules`: a friendly face-up card, a line the engine executes, its costs payable, the effect
 * valid), so this pays and resolves, in the order of 10.20.
 *
 * 1. **10.20.2** — nothing to reveal: no activated line of the corpus is activated from a hidden area, and a face-down
 *    Legend shows no effect (3.4.1).
 * 2. **10.20.3** — no choice before the colon: no cost of the corpus asks one (10.8, 10.19.1); the targets after it are
 *    chosen while the effect resolves.
 * 3. **10.20.4** — the costs in printed order (10.19.3): `N €$` by [`Pay`](Pay.php#payer), the card that pays
 *    `{Spend}` set aside (11.20.1.1), and `{Spend}` the card itself — a Gear's holder for a line it inherits (11.19.1,
 *    ADR 0559). Each card spent is a `spend` event (« When this Unit or Legend is spent », E8/2.18): what it makes
 *    pending waits.
 * 4. **10.20.6** — the effect opens at once ([`EffectEngine::activate()`](../Effect/EffectEngine.php#activer)), before
 *    those pending effects (11.19.3.1, FAQ A191, A261, A309), the Main Phase request closed until all are resolved
 *    (10.18.1, 10.11.1) and `resume_main_phase` opens it again (10.20.7).
 */
final readonly class ActivateAnEffect
{
    private Triggering $triggering;

    public function __construct(private Pay $pay, CharacteristicsReader $cards, private EffectEngine $effects)
    {
        $this->triggering = new Triggering($cards, $effects);
    }

    public function consequence(GameState $state, int $seat, LegalAction $action): Played
    {
        $owner = $state->seat($seat);
        $card = self::card($owner, $action->designates[0] ?? '');
        $index = Designation::indexOf('l', $action->designates[1] ?? '') ?? -1;
        $ability = $this->effects->activatedLine($card->card, $index)->ability;
        $cost = $ability->cost ?? [];
        $spender = true === ($cost['spend'] ?? null) ? self::spender($owner, $card) : null;
        $eddies = null === $ability ? 0 : ActivationCost::eddies($ability, $owner); // E8/2.23.2, its cost change
        $spendFirst = null !== $spender && self::spendFirst((string) ($cost['text'] ?? ''));
        $spent = $spendFirst ? [$spender->id] : [];
        if ($eddies > 0) {
            [$owner, $paid] = $this->pay->spend($owner, $eddies, $spender?->id);
            $spent = [...$spent, ...$paid];
        }
        if (null !== $spender) {
            $owner = self::spent($owner, $spender->id);
            $spent = $spendFirst ? $spent : [...$spent, $spender->id];
        }
        $paid = $state->withSeat($owner);
        $paying = $this->triggering->spent($paid, $spent) ?? new Reached($paid, 0, []);
        [$opened] = $this->effects->activate($paying->state, $card->id, $index, $seat);

        return new Played($opened->withRequest(null), $spent, $paying->skipped);
    }

    /** 8.14: a friendly face-up card of the field or the Legends area — the offer named it. */
    private static function card(SeatState $owner, string $id): CardInstance
    {
        foreach ([ZoneKind::Field, ZoneKind::Legends] as $zone) {
            $card = Board::card($owner, $zone, $id);
            if (null !== $card) {
                return $card;
            }
        }

        throw new \LogicException(sprintf('%s is on neither the field nor the Legends area of its seat.', $id));
    }

    /** 11.19.1: the card spent — a Gear's holder, spent with it (ADR 0559). */
    private static function spender(SeatState $owner, CardInstance $card): CardInstance
    {
        $zone = null === $card->equippedTo ? null : $owner->zoneOf($card->equippedTo);

        return null === $zone ? $card : (Board::card($owner, $zone, (string) $card->equippedTo) ?? $card);
    }

    /** 10.19.3: `{Spend}` printed before `N €$` is paid first; « 1 €$, {Spend} », the corpus's form, pays €$ first. */
    private static function spendFirst(string $text): bool
    {
        $spend = strpos($text, '{Spend}');
        $eddies = strpos($text, '€$');

        return false !== $spend && (false === $eddies || $spend < $eddies);
    }

    private static function spent(SeatState $owner, string $id): SeatState
    {
        $zone = $owner->zoneOf($id) ?? throw new \LogicException(sprintf('%s is in no area of its seat.', $id));

        return $owner->withCards($zone, array_map(
            static fn (CardInstance $card): CardInstance => $card->id === $id
                ? $card->withReadiness(Readiness::Spent)
                : $card,
            $owner->cards($zone),
        ));
    }
}
