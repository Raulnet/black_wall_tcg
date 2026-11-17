<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game;

use App\Plugin\OnePieceCardGame\Game\Fact\DonOrigin;
use App\Plugin\OnePieceCardGame\Game\Fact\Fact;
use App\Plugin\OnePieceCardGame\Game\Fact\Payment;
use App\Plugin\OnePieceCardGame\Game\Fact\PaymentMode;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;
use App\Plugin\OnePieceCardGame\Game\State\DonCard;
use App\Plugin\OnePieceCardGame\Game\State\DonState;
use App\Plugin\OnePieceCardGame\Game\State\GameState;
use App\Plugin\OnePieceCardGame\Game\State\PendingRequest;

/**
 * The payment in progress (ADR 0224, E5-3) — the DON!! a seat is engaging to pay a cost, before the payment is made.
 *
 * <a id="ce-qu-il-tient"></a>
 * **What it holds**: what it is open FOR — the fact the payment will settle (play this card, activate this effect),
 * its payment still without DON!! —, the amount due in each `PaymentMode`, and the DON!! engaged, BY IDENTITY, since
 * the screen shows which ones are rested or picked. Held by the server, served to BOTH seats on every call
 * (`toArray()`, beside the state), never in a serialised state, a snapshot or the fact log.
 *
 * <a id="gestes"></a>
 * **Its gestures are checked against the RECORDED state**, which they never change: a DON!! engaged stays `active` in
 * the state until the payment is made. Engaging to rest takes an active DON!! of the paying seat's cost area
 * (8.3.1.5); engaging to return takes one of its cost area or given to its Leader or Characters (8.3.1.6, 10.2.10.1).
 * Never twice, never more than due — the cost asks for a number « égal » (8.3.1.5, 8.3.1.6), so a DON!! beyond it has
 * nothing to pay. Disengaging undoes an engagement. A refusal is a `PaymentRefused` carrying its reason.
 *
 * <a id="effectuer"></a>
 * **Settling** checks every engaged DON!! again against the state, requires exactly the amount due (8.3.1.3: a cost
 * that cannot be paid in full is not paid), and returns the ONE fact to apply: the fact it was open for, with its
 * payment — a number to rest, an origin per returned DON!!. The caller empties the buffer. **Abandoning** is emptying
 * it: no fact. Returning to a recorded state loses it, on purpose: no payment had happened.
 *
 * Giving DON!! (6.5.5) never goes through it: that is an action, recorded as a `give_don` fact.
 */
#[Draft]
final readonly class PaymentBuffer
{
    /**
     * @param list<string> $resting   ids of the DON!! engaged to rest, in the order they were engaged
     * @param list<string> $returning ids of the DON!! engaged to return, in the order they were engaged
     * @param list<string> $about     the cards the payment is for, as its requests name them
     */
    public function __construct(
        public ?Fact $for = null,
        public int $dueRest = 0,
        public int $dueReturn = 0,
        public array $resting = [],
        public array $returning = [],
        public int $cardsDue = 0,
        public array $about = [],
    ) {
    }

    public function isEmpty(): bool
    {
        return null === $this->for;
    }

    /**
     * THE `pay` REQUEST while the buffer is open (2.7.2), null when it is empty — served in place of the recorded
     * state's request, which stays the one the payment came from (`main`): the request lives where the buffer does,
     * never in a state, so going back to a recorded state loses it with the buffer. It waits for the paying seat, is
     * about the cards the fact designates (the card being paid for) and carries the DON!! to rest as its amount.
     */
    public function request(): ?PendingRequest
    {
        if (null === $this->for) {
            return null;
        }
        $about = [] === $this->about ? $this->for->cards : $this->about;

        return 0 < $this->cardsDue
            ? new PendingRequest($this->for->seat, RequestKind::Target, $about, $this->cardsDue)
            : new PendingRequest($this->for->seat, RequestKind::Pay, $about, $this->dueRest);
    }

    /**
     * Opens the payment of `$for`, whose own payment carries only the non-DON!! part (`Payment::$cards`). A cost that
     * makes the player choose cards (« trash N from your hand ») has them due first (`$cardsDue`): the request is then
     * a `target` (8.4.4), and `choosing()` writes them into the fact before any DON!! is engaged (`Cost/CostGestures`).
     *
     * @param list<string> $about the cards the requests name — the fact's own cards when empty
     */
    public function open(Fact $for, int $dueRest, int $dueReturn = 0, int $cardsDue = 0, array $about = []): self
    {
        if (!$this->isEmpty()) {
            throw new PaymentRefused('A payment is already in progress.');
        }
        if (!$for->kind->pays() || 0 !== $for->payment->rested || [] !== $for->payment->returned) {
            throw new \InvalidArgumentException('The buffer opens for a paying fact whose DON!! are not yet paid.');
        }
        if ($dueRest < 0 || $dueReturn < 0 || $cardsDue < 0) {
            throw new \InvalidArgumentException('An amount due is zero or more.');
        }

        return new self($for, $dueRest, $dueReturn, [], [], $cardsDue, $about);
    }

    /**
     * The cards of the cost chosen: `$cards` is the payment's whole list, in the order of the cost (8.3.1.1).
     *
     * @param list<string> $cards
     */
    public function choosing(array $cards): self
    {
        $for = $this->for ?? throw new PaymentRefused('No payment is in progress.');
        if (0 === $this->cardsDue) {
            throw new PaymentRefused('The cost asks for no card to choose.');
        }
        $payment = new Payment(0, [], $cards);

        return new self($for->withPayment($payment), $this->dueRest, $this->dueReturn, [], [], 0, $this->about);
    }

    public function engage(GameState $state, string $donId, PaymentMode $mode): self
    {
        $for = $this->for ?? throw new PaymentRefused('No payment is in progress.');
        if (in_array($donId, [...$this->resting, ...$this->returning], true)) {
            throw new PaymentRefused(sprintf('DON!! %s is already engaged.', $donId), $mode->rule());
        }
        $engaged = PaymentMode::Rest === $mode ? $this->resting : $this->returning;
        $due = PaymentMode::Rest === $mode ? $this->dueRest : $this->dueReturn;
        if (0 < $this->cardsDue || count($engaged) >= $due) {
            throw new PaymentRefused(sprintf('The cost asks for no more DON!! to %s.', $mode->value), $mode->rule());
        }
        self::eligible($state, $for->seat, $donId, $mode);

        return PaymentMode::Rest === $mode
            ? $this->with($for, [...$this->resting, $donId], $this->returning)
            : $this->with($for, $this->resting, [...$this->returning, $donId]);
    }

    public function disengage(string $donId): self
    {
        $for = $this->for ?? throw new PaymentRefused('No payment is in progress.');
        if (!in_array($donId, [...$this->resting, ...$this->returning], true)) {
            throw new PaymentRefused(sprintf('DON!! %s is not engaged.', $donId));
        }
        $without = static fn (array $ids): array => array_values(array_diff($ids, [$donId]));

        return $this->with($for, $without($this->resting), $without($this->returning));
    }

    /** The ONE fact the payment ends in, ready to apply; the caller empties the buffer. */
    public function settle(GameState $state): Fact
    {
        $for = $this->for ?? throw new PaymentRefused('No payment is in progress.');
        if (0 < $this->cardsDue || count($this->resting) !== $this->dueRest
            || count($this->returning) !== $this->dueReturn) {
            throw new PaymentRefused(sprintf(
                'The cost is not paid in full: %d of %d to rest, %d of %d to return.',
                count($this->resting),
                $this->dueRest,
                count($this->returning),
                $this->dueReturn,
            ), '8.3.1.3');
        }
        $origins = [];
        foreach ($this->resting as $id) {
            self::eligible($state, $for->seat, $id, PaymentMode::Rest);
        }
        foreach ($this->returning as $id) {
            $origins[] = DonOrigin::of(self::eligible($state, $for->seat, $id, PaymentMode::Return));
        }

        return $for->withPayment(new Payment($this->dueRest, $origins, $for->payment->cards));
    }

    /**
     * What both seats are served, beside — never inside — the state.
     *
     * @return array{
     *     for: array<string, mixed>|null,
     *     due: array{rest: int, return: int, cards: int},
     *     engaged: array{rest: list<string>, return: list<string>},
     * }
     */
    public function toArray(): array
    {
        return [
            'for' => $this->for?->toArray(),
            'due' => ['rest' => $this->dueRest, 'return' => $this->dueReturn, 'cards' => $this->cardsDue],
            'engaged' => ['rest' => $this->resting, 'return' => $this->returning],
        ];
    }

    /**
     * @param list<string> $resting
     * @param list<string> $returning
     */
    private function with(Fact $for, array $resting, array $returning): self
    {
        return new self($for, $this->dueRest, $this->dueReturn, $resting, $returning, $this->cardsDue, $this->about);
    }

    private static function eligible(GameState $state, int $seat, string $donId, PaymentMode $mode): DonCard
    {
        $dons = array_values(array_filter(
            $state->seat($seat)->dons,
            static fn (DonCard $don): bool => $don->id === $donId,
        ));
        $don = $dons[0] ?? throw new PaymentRefused(
            sprintf('DON!! %s is not one of seat %d\'s DON!!.', $donId, $seat),
            $mode->rule(),
        );
        $allowed = PaymentMode::Rest === $mode
            ? [DonState::Active]
            : [DonState::Active, DonState::Rested, DonState::Given];
        if (!in_array($don->state, $allowed, true)) {
            throw new PaymentRefused(sprintf(
                'DON!! %s is %s: %s.',
                $donId,
                $don->state->value,
                PaymentMode::Rest === $mode
                    ? 'only an active DON!! of the cost area is rested to pay'
                    : 'only a DON!! of the cost area or given to the Leader or a Character is returned',
            ), $mode->rule());
        }

        return $don;
    }
}
