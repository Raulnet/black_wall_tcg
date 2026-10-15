<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Query;

/**
 * The **mechanic** criteria of the deck builder catalogue — one value per dimension of the interaction index's
 * facet (`Ast/Index/MechanicFacet#facette`, task-234).
 *
 * `mechanic` is the facet's `verb`; `as`, `whose`, `what`, `from` and `to` refine it. Each value is checked against
 * the whitelist the index publishes (`InteractionIndex::mechanicValues()`): a value no card carries is dropped
 * rather than echoed, the same stance as every other criterion of `RiftboundCatalogFilter` — a hand-edited url
 * never 500s and never reaches the query builder.
 *
 * **Nothing here scores or ranks**: a card carries an entry matching every criterion, or it does not.
 */
final readonly class RiftboundMechanicCriteria
{
    /** Query-string parameter => facet dimension. `mechanic` is the user-facing name of the verb. */
    public const PARAMETERS = [
        'mechanic' => 'verb',
        'as' => 'as',
        'whose' => 'whose',
        'what' => 'what',
        'from' => 'from',
        'to' => 'to',
    ];

    /** @param array<string, string> $values facet dimension => value, only the criteria actually set */
    public function __construct(public array $values = [])
    {
    }

    /**
     * @param array<string, mixed>        $query
     * @param array<string, list<string>> $whitelist facet dimension => the values the index publishes
     */
    public static function fromQuery(array $query, array $whitelist): self
    {
        $values = [];
        foreach (self::PARAMETERS as $parameter => $dimension) {
            $value = $query[$parameter] ?? null;
            if (\is_string($value) && \in_array($value, $whitelist[$dimension] ?? [], true)) {
                $values[$dimension] = $value;
            }
        }

        return new self($values);
    }

    public function isActive(): bool
    {
        return $this->values !== [];
    }

    /**
     * The criteria as query-string parameters, unset ones omitted.
     *
     * @return array<string, string>
     */
    public function toQuery(): array
    {
        $parameters = [];
        foreach (self::PARAMETERS as $parameter => $dimension) {
            if (isset($this->values[$dimension])) {
                $parameters[$parameter] = $this->values[$dimension];
            }
        }

        return $parameters;
    }
}
