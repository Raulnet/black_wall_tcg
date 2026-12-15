<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Ability\LineGenre;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\ActivationCost;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Effect\ProgramCost;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\Designation;
use App\Plugin\CyberpunkTCG\Game\Request\Effect\Asked;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Board;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\CallRules;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\GoSoloRules;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="le-prix"></a>
 * **The price of an offer** — cyberpunk E9/4.2, reading 8: the €$ an action of the turn pays, read by the readers the
 * offer itself judges the payment by, at each reading and never stored. `cost` of a served action:
 *
 * - a card played from the hand (`play_unit`, `play_gear`, `play_program`, `react_play_program`): its printed cost
 *   changed by the cost changes in force ([`ProgramCost`](../../Game/Effect/ProgramCost.php#le-cout-d-un-program),
 *   11.1.2.1) — the €$ to pay, never the cost of the card (FAQ A56);
 * - `play_legend`: its printed cost (4.5); `go_solo`: its cost plus what its Rival's lines add (11.29.1,
 *   `GoSoloRules::cost()`);
 * - `call_legend` and `react_call_legend`: 1 €$ (11.14.1), 0 under « for free » (`Gestures::callCost()`);
 * - `activate` and `react_activate`: the €$ of its activation cost (10.19.3, `ActivationCost::eddies()`), a `{Spend}`
 *   being no €$;
 * - `apply_effect` (cyberpunk E9/5.31, lines 6.6 and 6.7 of the board kit): when the optional instruction asked is
 *   « You may pay N €$ » (2.7), its N — the amount `EffectOffer` judges the payment by (11.1.2), read from the node the
 *   request asks (`Asked::of()`); `null` for any other optional instruction, which pays nothing;
 * - **`null` for every other action**: it pays no €$ — `sell_for_turn` gives one (the « +1 €$ » of the kit is the card
 *   sold entering the Eddies area, 11.12.1.1, not a price), an attack, a pass, a choice cost nothing.
 *
 * Without the CardAst (`$abilities` null) the printed cost is served, as the offer then judges it.
 *
 * <a id="le-gain"></a>
 * **The gain of an offer** — cyberpunk E9/4.4, ADR 0743: the €$ an action gives, `gain` of a served action beside its
 * `cost`. **`sell_for_turn` gives 1**: the card sold enters the Eddies area face down and ready (11.12.1.1), each
 * face-down card there is one Eddie (5.8.1.2), and one Eddie spent pays 1 €$ (5.8.1.3) — the « +1 €$ » of the kit.
 * No card of the corpus changes it: the one that sells (« Sell the top card of your deck ») is an effect, not the
 * action (11.12.2.2). **`null` for every other action**: none of them gives €$.
 */
final readonly class CyberpunkOfferPrices
{
    /** 11.12.1.1, 5.8.1.2, 5.8.1.3: the card sold is one ready Eddie, which pays 1 €$. */
    public const int SELL_GAIN = 1;

    private ?Persistents $persistents;

    public function __construct(private CharacteristicsReader $cards, private ?Abilities $abilities = null)
    {
        $this->persistents = null === $abilities ? null : new Persistents($abilities, $cards);
    }

    public function of(GameState $state, int $seat, LegalAction $action): ?int
    {
        if (ActionKind::ApplyEffect === $action->kind) {
            return $this->optionalPayment($state);
        }
        $card = $action->designates[0] ?? null;
        if (null === $card) {
            return null;
        }

        return match ($action->kind) {
            ActionKind::PlayUnit, ActionKind::PlayGear, ActionKind::PlayProgram, ActionKind::ReactPlayProgram
                => $this->ofHand($state, $seat, $card),
            ActionKind::PlayLegend, ActionKind::GoSolo => $this->legend($state, $seat, $card, $action->kind),
            ActionKind::CallLegend, ActionKind::ReactCallLegend => $this->gestures()?->callCost(
                $state,
                $seat,
                CallRules::COST,
            ) ?? CallRules::COST,
            ActionKind::Activate, ActionKind::ReactActivate => $this->activated($state, $seat, $action),
            default => null,
        };
    }

    /** [The gain of an offer](#le-gain): the €$ the action gives, `null` when it gives none. */
    public static function gain(LegalAction $action): ?int
    {
        return ActionKind::SellForTurn === $action->kind ? self::SELL_GAIN : null;
    }

    /** The €$ to pay for the card `$id` of the hand of `$seat`, `null` for a null cost or a card not there. */
    public function ofHand(GameState $state, int $seat, string $id): ?int
    {
        $card = Board::card($state->seat($seat), ZoneKind::Hand, $id);
        $printed = null === $card ? null : $this->cards->characteristics($card->card)->cost;
        if (null === $card || null === $printed) {
            return null;
        }

        return null === $this->abilities
            ? $printed
            : (new ProgramCost($this->abilities, null, $this->cards))->of($state, $seat, $card->card, $printed);
    }

    private function legend(GameState $state, int $seat, string $id, ActionKind $kind): ?int
    {
        $legend = Board::card($state->seat($seat), ZoneKind::Legends, $id);
        $printed = null === $legend ? null : $this->cards->characteristics($legend->card)->cost;
        if (null === $printed || ActionKind::PlayLegend === $kind || null === $this->persistents) {
            return $printed;
        }

        return GoSoloRules::cost($this->persistents, $state, $seat, $printed, $id);
    }

    private function activated(GameState $state, int $seat, LegalAction $action): ?int
    {
        $owner = $state->seat($seat);
        $card = Board::card($owner, ZoneKind::Field, $action->designates[0])
            ?? Board::card($owner, ZoneKind::Legends, $action->designates[0]);
        $index = Designation::indexOf('l', $action->designates[1] ?? '');
        if (null === $card || null === $index || null === $this->abilities) {
            return null;
        }
        foreach ($this->abilities->abilities($card->card)->lines as $line) {
            if ($line->index === $index && LineGenre::Activated === $line->genre && null !== $line->ability) {
                return ActivationCost::eddies($line->ability, $owner);
            }
        }

        return null;
    }

    /** 2.7: the €$ an optional « You may pay N €$ » pays when applied, `null` for any other optional instruction. */
    private function optionalPayment(GameState $state): ?int
    {
        if (null === $this->abilities || null === $state->effects->resolving) {
            return null;
        }
        $node = Asked::of($state, $this->abilities)->node;
        $amount = $node->fields['amount']['value'] ?? null;

        return 'pay' === $node->verb && \is_int($amount) ? $amount : null;
    }

    private function gestures(): ?Gestures
    {
        return null === $this->abilities || null === $this->persistents
            ? null
            : new Gestures($this->abilities, $this->cards, $this->persistents);
    }
}
