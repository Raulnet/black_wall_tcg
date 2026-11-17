<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Fact;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\State\ArrayReader;

/**
 * A recorded fact: an action of a seat with what it cost (ADR 0224, E5-3). A game IS its seed plus the ordered list
 * of its facts (`FactLog`); a state is what applying them rebuilds.
 *
 * - `seat` — who acted;
 * - `kind` — one of the closed `FactKind` values, each citing its rule;
 * - `cards` — what it designates, by IDENTITY (`s0-c12`), never a card number; the meaning of each position is the
 *   kind's (`FactKind`);
 * - `option` — a closed choice when the rule closes it (first / second, redraw / keep, activate / decline), an opaque
 *   one for which effect or which choice of an effect, absent otherwise;
 * - `count` — how many DON!! a `give_don` gives, at least one (E5-4: one fact per call, « give n DON!! to this card »);
 * - `payment` — what it cost (`Payment`), present exactly on the kinds that can pay;
 * - `answers` — the identifier of the legal action this fact records (`LegalAction::$id`, built by `ActionFact`);
 *   this class neither reads nor checks it — `Referee::replay()` judges it again against the offer of its state.
 *
 * <a id="ce-que-le-fait-ne-verifie-pas"></a>
 * **It checks its own shape, never a rule**: whether the card is in the hand, whether the seat may attack, whether the
 * payment matches the cost is the rule that applies the fact (`FactApplier`). No preference either (ADR 0065).
 *
 * Serialised with a key only when it says something, the stance of the state: `option`, `count`, `answers` only when
 * set, `payment` only on a paying kind.
 */
#[Draft]
final readonly class Fact
{
    /** @param list<string> $cards */
    public function __construct(
        public int $seat,
        public FactKind $kind,
        public array $cards = [],
        public ?string $option = null,
        public ?int $count = null,
        public Payment $payment = new Payment(),
        public ?string $answers = null,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('No seat %d: seats are 0 and 1.', $seat));
        }
        $this->checkOption();
        if ((FactKind::GiveDon === $kind) !== (null !== $count) || (null !== $count && $count < 1)) {
            throw new \InvalidArgumentException('A count of one DON!! or more exactly on give_don (6.5.5, E5-4).');
        }
        if (!$kind->pays() && !$payment->isNone()) {
            throw new \InvalidArgumentException(sprintf('A %s fact pays nothing (%s).', $kind->value, $kind->rule()));
        }
    }

    public function withPayment(Payment $payment): self
    {
        return new self($this->seat, $this->kind, $this->cards, $this->option, $this->count, $payment, $this->answers);
    }

    /** @return array<string, mixed> the stable form: same fact, same keys in the same order */
    public function toArray(): array
    {
        $data = ['seat' => $this->seat, 'kind' => $this->kind->value, 'cards' => $this->cards];
        if (null !== $this->option) {
            $data['option'] = $this->option;
        }
        if (null !== $this->count) {
            $data['count'] = $this->count;
        }
        if ($this->kind->pays()) {
            $data['payment'] = $this->payment->toArray();
        }
        if (null !== $this->answers) {
            $data['answers'] = $this->answers;
        }

        return $data;
    }

    /** @param array<mixed> $data a payload this class wrote; anything else THROWS */
    public static function fromArray(array $data): self
    {
        $kind = FactKind::from(ArrayReader::string($data, 'kind'));
        $known = ['seat', 'kind', 'cards', 'option', 'count', 'payment', 'answers'];
        if ([] !== array_diff(array_keys($data), $known) || ($kind->pays() !== array_key_exists('payment', $data))) {
            throw new \InvalidArgumentException(sprintf('A %s fact payload has keys it cannot carry.', $kind->value));
        }

        return new self(
            ArrayReader::int($data, 'seat'),
            $kind,
            StringList::read($data, 'cards'),
            array_key_exists('option', $data) ? ArrayReader::string($data, 'option') : null,
            array_key_exists('count', $data) ? ArrayReader::int($data, 'count') : null,
            $kind->pays() ? Payment::fromArray(ArrayReader::array($data, 'payment')) : new Payment(),
            array_key_exists('answers', $data) ? ArrayReader::string($data, 'answers') : null,
        );
    }

    private function checkOption(): void
    {
        $options = $this->kind->options();
        $valid = match (true) {
            null !== $options => in_array($this->option, $options, true),
            $this->kind->hasOption() => true,
            default => null === $this->option,
        };
        if (!$valid) {
            throw new \InvalidArgumentException(sprintf(
                'A %s fact takes %s (%s), not "%s".',
                $this->kind->value,
                null === $options ? 'no option' : 'one of ' . implode(', ', $options),
                $this->kind->rule(),
                $this->option ?? 'none',
            ));
        }
    }
}
