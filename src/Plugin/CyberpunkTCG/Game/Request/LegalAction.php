<?php

declare(strict_types=1);

namespace App\Plugin\CyberpunkTCG\Game\Request;

/**
 * One answer a seat may give to the request open: what it does, and what it designates.
 *
 * <a id="identifiant"></a>
 * **The identifier is DERIVED from the content**, never numbered nor drawn: the kind, then `:` and the designated
 * identities joined by `,` when there are any — `go_first`, `keep_hand`, and tomorrow `attack:s0-m12,s1-m03`. The
 * same state therefore returns the same identifiers, whatever the seed and whatever the order the actions were built
 * in; a declared game (fiche 2.4) can name an answer before the game is played, and a screen can compose the
 * identifier of the gesture it sends. The designations keep the order the producer gives: where order means
 * something, it is part of the action.
 *
 * An identity is a card instance's `id` (or, later, a die's): never a card number of the corpus, never a `:` or a `,`.
 * The two answers of the setup designate nothing.
 */
final readonly class LegalAction
{
    public string $id;

    /** @var list<string> */
    public array $designates;

    /** @param list<string> $designates the identities this action is about, in the order that means something */
    public function __construct(
        public ActionKind $kind,
        array $designates = [],
    ) {
        foreach ($designates as $identity) {
            if ('' === $identity || 1 === preg_match('/[\s:,=]/', $identity)) {
                throw new \InvalidArgumentException(sprintf(
                    'The action "%s" designates "%s", which is not an identity.',
                    $kind->value,
                    $identity,
                ));
            }
        }
        $this->designates = $designates;
        $this->id = $kind->value . ([] === $this->designates ? '' : ':' . implode(',', $this->designates));
    }

    /**
     * The action an identifier names, read back — `null` when it names none: an unknown kind, or a designation that is
     * not an identity. It says nothing of legality: only the offer does (`Offer::judge()`).
     */
    public static function parse(string $id): ?self
    {
        $parts = explode(':', $id, 2);
        $kind = ActionKind::tryFrom($parts[0]);
        if (null === $kind) {
            return null;
        }
        try {
            return new self($kind, isset($parts[1]) ? explode(',', $parts[1]) : []);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    /**
     * The shape served to the seat that answers — every key always present.
     *
     * @return array{id: string, kind: string, label: string, rule: string, designates: list<string>}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind->value,
            'label' => $this->kind->label(),
            'rule' => $this->kind->rule(),
            'designates' => $this->designates,
        ];
    }
}
