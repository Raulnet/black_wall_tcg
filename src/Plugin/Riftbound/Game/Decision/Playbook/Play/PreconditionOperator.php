<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

/**
 * **La comparaison d'une précondition** — l'enum `operator` de `$defs.Precondition` de `Play.schema.json` (task 1.8),
 * six cas et pas un de plus. Chacun dit les {@see VariableType} qu'il admet ({@see self::types()}) ; c'est
 * {@see Precondition} qui refuse un opérateur que le type de sa variable n'admet pas — le schéma ne le sait pas.
 *
 * Il nomme ; il n'évalue rien (E3).
 */
enum PreconditionOperator: string
{
    /** Égal : tout type. */
    case Equals = 'equals';

    /** Différent : tout type. */
    case NotEquals = 'not_equals';

    /** Au moins, borne incluse : un compte. */
    case AtLeast = 'at_least';

    /** Au plus, borne incluse : un compte. */
    case AtMost = 'at_most';

    /** L'ensemble contient l'élément. */
    case Contains = 'contains';

    /** L'ensemble ne contient pas l'élément. */
    case NotContains = 'not_contains';

    /** @return list<VariableType> les types de variable que cet opérateur compare, dans l'ordre de l'enum */
    public function types(): array
    {
        return match ($this) {
            self::Equals, self::NotEquals => VariableType::cases(),
            self::AtLeast, self::AtMost => [VariableType::Integer],
            self::Contains, self::NotContains => [VariableType::Set],
        };
    }

    public function admits(VariableType $type): bool
    {
        return in_array($type, $this->types(), true);
    }
}
