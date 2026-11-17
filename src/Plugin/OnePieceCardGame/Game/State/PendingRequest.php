<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\State;

use App\Plugin\OnePieceCardGame\Game\Draft;
use App\Plugin\OnePieceCardGame\Game\Request\Identities;
use App\Plugin\OnePieceCardGame\Game\Request\RequestKind;

/**
 * THE request waiting for an answer: the seat that must answer, what it waits for, and what it is about.
 *
 * <a id="une-seule-demande"></a>
 * **The state holds ONE request, or none** (`GameState::$pending`): the seat that is not asked has no request of its
 * own — the projection (E6) serves it `none`, which is no value of `RequestKind`.
 *
 * <a id="ce-sur-quoi"></a>
 * **`about` names objects by identity**, never by card number, and only what the state does not already say: the
 * Life card taken for `trigger`, the card being paid for in `pay`, the effect's source for `target`, `order` or
 * `choice`. A battle request (`attack_target`, `block`, `counter`) is about `GameState::$battle`, not a copy of it.
 * `amount` is the number the request carries when it has one — the cost to pay, the X of « jusqu'à X ». The fiche that
 * produces a request settles what it puts there.
 *
 * Re-read strictly: an unknown kind, a missing key or a malformed identity throws.
 */
#[Draft]
final readonly class PendingRequest
{
    /** @var list<string> */
    public array $about;

    /** @param array<mixed> $about */
    public function __construct(
        public int $seat,
        public RequestKind $kind,
        array $about = [],
        public ?int $amount = null,
    ) {
        if (0 !== $seat && 1 !== $seat) {
            throw new \InvalidArgumentException(sprintf('A request waits for seat 0 or 1, not %d.', $seat));
        }
        $this->about = Identities::check($about, sprintf('The `%s` request', $kind->value));
    }

    /** @return array{kind: string, seat: int, about: list<string>, amount: int|null} */
    public function toArray(): array
    {
        return ['kind' => $this->kind->value, 'seat' => $this->seat, 'about' => $this->about,
            'amount' => $this->amount];
    }

    /** @param array<mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            ArrayReader::int($data, 'seat'),
            RequestKind::from(ArrayReader::string($data, 'kind')),
            ArrayReader::array($data, 'about'),
            ArrayReader::nullableInt($data, 'amount'),
        );
    }
}
