<?php

declare(strict_types=1);

namespace App\Plugin\OnePieceCardGame\Game\Request;

use App\Plugin\OnePieceCardGame\Game\Draft;

/**
 * One answer a seat may give to the request in progress: what it does, what it designates, a value.
 *
 * <a id="identifiant"></a>
 * **The identifier is DERIVED from the content**, never numbered: `{kind}`, then `:` and the designated identities
 * joined by `,` when there are any, then `=` and the value when there is one — `no_block`, `block:s1-c04`,
 * `give_don:s0-d03,s0-c00`, `choose_option=2`. Two actions with the same content are the same action, the same state
 * returns the same identifiers whatever the order its sources were asked in, and a screen can compose the identifier of
 * the gesture it sends. The designations keep the order the producer gives: where order means something (a DON!!
 * then its receiver), it is part of the action.
 *
 * <a id="vers-le-fait"></a>
 * **An action CHOSEN becomes a fact** (fiche 1.2): the fact names the action by this identifier, so that a replay can
 * check the answer recorded was in the offer of the state it was recorded on.
 *
 * <a id="idle"></a>
 * **`idle`** — the head « si » of the effect this action activates or pays for is false now (`Resolve/HeadCondition`,
 * ADR 0309): chosen, its cost is paid and nothing happens for the clause the « si » governs. A VIEW served to a policy,
 * which may decline it (ADR 0065), never a rule: the action is legal and offered. It is not part of the identifier nor
 * of the shape served (`toArray()`), so it moves no fact and no trace.
 *
 * Not part of the state: an offer is recomputed from the state on every read, never stored (E5-5).
 */
#[Draft]
final readonly class LegalAction
{
    public string $id;

    /** @var list<string> */
    public array $designates;

    /** @param array<mixed> $designates card or DON!! identities, in the order that means something to the action */
    public function __construct(
        public ActionKind $kind,
        array $designates = [],
        public ?int $value = null,
        public bool $idle = false,
    ) {
        $this->designates = Identities::check($designates, sprintf('The action "%s"', $kind->value));
        $this->id = $kind->value
            . ([] === $this->designates ? '' : ':' . implode(',', $this->designates))
            . (null === $this->value ? '' : '=' . $this->value);
    }

    /**
     * The shape served to the screen — every key always present, so that a reader never guesses.
     *
     * @return array{id: string, kind: string, label: string, designates: list<string>, value: int|null}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'label' => $this->kind->label(),
            'designates' => $this->designates,
            'value' => $this->value,
        ];
    }
}
