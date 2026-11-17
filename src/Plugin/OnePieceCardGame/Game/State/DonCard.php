<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * One of a seat's ten DON!! cards (5.1.2): an identity, one of four states, and the card that holds it when given.
 *
 * <a id="une-identite-par-don"></a>
 * **One identity per DON!!, not counts per state.** DON!! cards are interchangeable when a cost is paid (3.9.2), and
 * the recorded payment is a NUMBER (ADR 0224). They stop being interchangeable once a DON!! is given: `DON!! −X`
 * makes the player choose WHICH to return among the cost area and the DON!! given to the Leader or a Character
 * (8.3.1.6), the payment buffer (fiche 1.2) engages specific active DON!! the screen shows rested, and the DON!!
 * given to a card that moves follow it (6.5.5.4). With one list of ten, the invariant « ten per seat » is a count,
 * each state is one enum, and no DON!! can be in two places.
 *
 * <a id="le-don-pointe-vers-sa-carte"></a>
 * **A given DON!! points to its holder; the card does not list its DON!!.** One source of truth: moving a card cannot
 * silently drop its DON!!, it leaves a holder that is no longer on the field, which `GameStateInvariants` reports.
 */
#[Draft]
final readonly class DonCard
{
    public function __construct(
        public string $id,
        public DonState $state = DonState::Deck,
        public ?string $holder = null,
    ) {
        if ((DonState::Given === $state) !== (null !== $holder)) {
            throw new \InvalidArgumentException(sprintf(
                'DON!! %s: a holder exactly when given (6.5.5.1, 4.4.2), state "%s".',
                $id,
                $state->value,
            ));
        }
    }

    public function withState(DonState $state): self
    {
        return new self($this->id, $state);
    }

    public function givenTo(string $holder): self
    {
        return new self($this->id, DonState::Given, $holder);
    }

    /** @return array<string, string> */
    public function toArray(): array
    {
        $data = ['id' => $this->id, 'state' => $this->state->value];
        if (null !== $this->holder) {
            $data['holder'] = $this->holder;
        }

        return $data;
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        $holder = array_key_exists('holder', $data) ? ArrayReader::string($data, 'holder') : null;

        return new self(ArrayReader::string($data, 'id'), DonState::from(ArrayReader::string($data, 'state')), $holder);
    }
}
