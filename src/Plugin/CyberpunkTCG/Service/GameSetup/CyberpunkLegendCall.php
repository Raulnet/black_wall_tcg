<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Service\GameSetup;

use App\Plugin\CyberpunkTCG\Game\Ability\Abilities;
use App\Plugin\CyberpunkTCG\Game\Card\CharacteristicsReader;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Gestures;
use App\Plugin\CyberpunkTCG\Game\Effect\Persistent\Persistents;
use App\Plugin\CyberpunkTCG\Game\Request\ActionKind;
use App\Plugin\CyberpunkTCG\Game\Request\LegalAction;
use App\Plugin\CyberpunkTCG\Game\Request\RequestKind;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\CallRules;
use App\Plugin\CyberpunkTCG\Game\Request\Turn\Payment;
use App\Plugin\CyberpunkTCG\Game\State\CardInstance;
use App\Plugin\CyberpunkTCG\Game\State\GameState;
use App\Plugin\CyberpunkTCG\Game\State\Phase;
use App\Plugin\CyberpunkTCG\Game\State\ZoneKind;

/**
 * <a id="l-appel"></a>
 * **`legendCall`** — what the button « Call a Legend » of the action menu of a face-down Legend says (cyberpunk
 * E9/5.6.1, ADR 0839): the button is always there, offered or greyed with the reason the call is not offered. Derived
 * at each reading, never stored, for the seat reading only: `null` without a seat, once the game is over, or when that
 * seat has no face-down Legend in its Legends area (11.14.1.1: nothing to call).
 *
 * `{label, cost, reason}`: `label` the label of the offer (`ActionKind::label()`, « Call a Legend »); `cost` its price,
 * the €$ the offer itself would charge (`CyberpunkOfferPrices`, 11.14.1, 0 under « for free »), served whether it is
 * offered or not; `reason` `null` when the call is offered (a `call_legend` or a `react_call_legend` of the offer
 * served designates each face-down Legend by its place), otherwise `{cause, rule, text}`, read in this order:
 *
 * - the seat is asked the Main Phase or the React Step: **what `CallRules::refusal()` refuses**, the reading the offer
 *   itself makes — `called` 11.14.2 (« once per turn », 8.12.1), `eddies` 11.1.2 (the cost paid in full: the €$
 *   payable, Eddies and Legends, 5.7.2, fall short);
 * - otherwise, `called` 11.14.2 when the seat called a Legend this turn; `pending` 10.11.1 while an effect's request is
 *   open, whichever seat it asks and whoever's turn it is (no game action until the pending effects are resolved);
 *   `turn` 11.14.2.1 when it is not its turn (the React Step, 11.14.2.2, is the case above); `phase` 11.14.2.1 out of
 *   its Main Phase; `pending` again in its Main Phase when no request is open (an effect resolving step by step,
 *   10.11.1) or one asks the Rival (an attack in progress, 9.1: an attack is a game action, taken until its steal or
 *   its fight).
 *
 * Nothing here names a card: the reason is a cause, a rule and a sentence, the Legend called this turn included
 * (`calledThisTurn` is never served from here), so a face-down Legend stays a place (5.7.4.1).
 */
final readonly class CyberpunkLegendCall
{
    /** [The reasons](#l-appel), in French like every label served. */
    public const string CALLED = 'une Legend a déjà été appelée ce tour';

    public const string EDDIES = 'pas assez d\'€$ payables';

    public const string TURN = 'ce n\'est pas votre tour';

    public const string PHASE = 'hors de la Main Phase';

    public const string PENDING = 'une demande est en cours';

    private const array EFFECT_REQUESTS = [
        RequestKind::OptionalEffect,
        RequestKind::ChooseTargets,
        RequestKind::ChooseOption,
        RequestKind::ChooseNumber,
        RequestKind::OrderEffects,
        RequestKind::OrderReplacements,
    ];

    public function __construct(private CharacteristicsReader $cards, private ?Abilities $abilities = null)
    {
    }

    /**
     * @return array{label: string, cost: int|null, reason: array{cause: string, rule: string, text: string}|null}|null
     */
    public function of(GameState $state, ?int $viewer): ?array
    {
        if (null === $viewer || null !== $state->result) {
            return null;
        }
        $legend = self::faceDown($state, $viewer);
        if (null === $legend) {
            return null;
        }
        $action = new LegalAction(ActionKind::CallLegend, [$legend->id]);

        return [
            'label' => ActionKind::CallLegend->label(),
            'cost' => (new CyberpunkOfferPrices($this->cards, $this->abilities))->of($state, $viewer, $action),
            'reason' => $this->reason($state, $viewer, $legend),
        ];
    }

    /** @return array{cause: string, rule: string, text: string}|null */
    private function reason(GameState $state, int $viewer, CardInstance $legend): ?array
    {
        $request = $state->request;
        $asked = null !== $request && $viewer === $request->seat;
        if ($asked && (RequestKind::MainPhase === $request->kind || RequestKind::React === $request->kind)) {
            $kind = RequestKind::MainPhase === $request->kind ? ActionKind::CallLegend : ActionKind::ReactCallLegend;
            $verdict = $this->rules($kind)->refusal($state, $viewer, new LegalAction($kind, [$legend->id]));

            return match ($verdict?->rule) {
                null => null,
                '11.14.2' => self::reasonOf('called', '11.14.2', self::CALLED),
                '11.1.2' => self::reasonOf('eddies', '11.1.2', self::EDDIES),
                default => throw new \LogicException(sprintf('An unread refusal of a call: %s.', $verdict->rule)),
            };
        }

        return match (true) {
            null !== $state->seat($viewer)->calledThisTurn => self::reasonOf('called', '11.14.2', self::CALLED),
            null !== $request && \in_array($request->kind, self::EFFECT_REQUESTS, true)
                => self::reasonOf('pending', '10.11.1', self::PENDING),
            $viewer !== $state->activeSeat => self::reasonOf('turn', '11.14.2.1', self::TURN),
            Phase::Main !== $state->phase => self::reasonOf('phase', '11.14.2.1', self::PHASE),
            null === $request => self::reasonOf('pending', '10.11.1', self::PENDING),
            default => self::reasonOf('pending', '9.1', self::PENDING),
        };
    }

    /** The rules the offer judges a call by (`TurnOffer`), « for free » read when the CardAst is. */
    private function rules(ActionKind $kind): CallRules
    {
        $gestures = null === $this->abilities
            ? null
            : new Gestures($this->abilities, $this->cards, new Persistents($this->abilities, $this->cards));

        return new CallRules(new Payment($this->cards), $kind, $gestures);
    }

    /** The first face-down Legend of the seat's Legends area, `null` when none is (11.14.1.1). */
    private static function faceDown(GameState $state, int $seat): ?CardInstance
    {
        foreach ($state->seat($seat)->cards(ZoneKind::Legends) as $card) {
            if (!$card->faceUp && null === $card->equippedTo) {
                return $card;
            }
        }

        return null;
    }

    /** @return array{cause: string, rule: string, text: string} */
    private static function reasonOf(string $cause, string $rule, string $text): array
    {
        return ['cause' => $cause, 'rule' => $rule, 'text' => $text];
    }
}
