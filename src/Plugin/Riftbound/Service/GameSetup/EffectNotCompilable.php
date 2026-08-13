<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * Le refus de `RiftboundEffectCompiler`, remonté depuis le fond de la récursion.
 *
 * **Une exception de contrôle interne, et pas un refus de règle.** Elle ne sort jamais du
 * compilateur — `compile()` l'attrape et rend un `EffectCompilation::refused()` — et ne doit
 * surtout pas être confondue avec `TurnRuleViolationException`, qui dit à un joueur que la règle
 * lui refuse son coup. Ici, personne n'a rien demandé : on mesure ce qu'un artefact contient.
 *
 * Elle existe parce que le refus se découvre à n'importe quelle profondeur d'un arbre (un `amount`
 * dérivé sous un `sequence` sous un `spell_effect`) et qu'un `null` remonté de main en main
 * perdrait le motif — or c'est le motif qui est la valeur (`EffectCompilationRefusal`).
 *
 * @internal
 */
final class EffectNotCompilable extends \RuntimeException
{
    public function __construct(
        public readonly EffectCompilationRefusal $refusal,
        public readonly string $detail,
    ) {
        parent::__construct(sprintf('%s: %s', $refusal->value, $detail));
    }
}
