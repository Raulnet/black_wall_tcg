<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Playbook\Play;

use App\Plugin\Riftbound\Exception\InvalidPlay;

/**
 * **Une précondition d'un Play** — `$defs.Precondition` de `Play.schema.json` (task 1.8) : une variable du vocabulaire
 * fermé, un opérateur, une valeur. Elle NOMME une condition ; l'évaluer contre ce qu'un siège voit est E3.
 *
 * <a id="types"></a>
 * ## Ce que le schéma délègue ici : le type
 *
 * Deux refus que seul l'objet tient, parce que seul il connaît `variable->type()` :
 *
 * - **l'opérateur** doit admettre le type de la variable ({@see PreconditionOperator::types()}) — `at_least` sur un
 *   ensemble, `contains` sur un compte sont refusés ({@see InvalidPlay::OPERATOR_TYPE}) ;
 * - **la valeur** doit être du type de la variable ({@see InvalidPlay::VALUE_TYPE}) : un entier pour `integer` (un
 *   booléen n'en est pas un), un booléen pour `boolean`, et pour `set` **un élément** — un texte non vide (une phase,
 *   un archétype, un identifiant de carte) ou un entier (un index de Battlefield, un siège), ce que
 *   {@see VariableType::Set} dit qu'un ensemble porte ; pour `named_class` un texte (le nom d'une classe, comparé
 *   par `equals` / `not_equals`). Un texte vide est refusé ({@see InvalidPlay::EMPTY}), comme le `minLength` du
 *   schéma.
 *
 * `$path` est celui de la précondition dans le fichier (`steps[0].preconditions[1]`, `abandonWhen[0]`) ; construite
 * sans chemin, elle ne connaît pas son rang et écrit `preconditions[*]`.
 */
final readonly class Precondition
{
    public function __construct(
        public PreconditionVariable $variable,
        public PreconditionOperator $operator,
        public int|bool|string $value,
        string $path = 'preconditions[*]',
    ) {
        $type = $variable->type();
        if (!$operator->admits($type)) {
            throw InvalidPlay::operatorType($path . '.operator', $operator, $variable);
        }
        if (\is_string($value) && trim($value) === '') {
            throw InvalidPlay::empty($path . '.value');
        }
        if (!self::valueFits($value, $type)) {
            throw InvalidPlay::valueType($path . '.value', $variable, get_debug_type($value));
        }
    }

    private static function valueFits(int|bool|string $value, VariableType $type): bool
    {
        return match ($type) {
            VariableType::Integer => \is_int($value),
            VariableType::Boolean => \is_bool($value),
            VariableType::Set => \is_int($value) || \is_string($value),
            VariableType::NamedClass => \is_string($value),
        };
    }
}
