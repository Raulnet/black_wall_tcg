<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * <a id="amplifier-un-moins"></a>
 * **369.1 / 370.1.b / 355.9 — « *If a spell or ability you control would give -[M] to a unit it chooses, it gives
 * an additional -1 [M]* »** (`Mel, Newly Awakened`, task-207).
 *
 * ```
 * 370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more Game Actions or
 *          events, or the qualifying instruction with another instruction.
 * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
 * 372.     If more than one Replacement Effect applies to the same event being executed, then the controller
 *          of the object being acted on determines the order the Replacement Effects will apply.
 * ```
 *
 * Un Replacement d'INSTRUCTION porté par une passive du Board : l'instruction qualifiante — un modificateur de
 * Might NÉGATIF (477.3) exécuté par un item que le contrôleur de la source contrôle, posé sur une unité que cet
 * item a CHOISIE (355.9 : elle figure parmi ses désignations, jamais un membre d'un `each`) — est remplacée par
 * la même instruction, de `$additional` de plus. Le pendant de {@see \App\Plugin\Riftbound\Game\Damage\BonusDamage}
 * pour la Might, lu en UN site (`EffectExecutor` `#amplifier-un-moins`), au moment où le montant est arrêté —
 * donc AVANT le snapshotting de la 477.3.b, que le montant amplifié subit comme l'imprimé.
 *
 * Rien n'est stocké : la carte est relue à chaque instruction (363), et la condition de la 828.1.c
 * (`$requiresEmpowered`) au même instant.
 *
 * @see \App\Plugin\Riftbound\Service\GameSetup\MightReductionAmplifierShape le seul lecteur
 */
final readonly class MightReductionAmplifier
{
    /**
     * @param int  $additional        le « *additional -N [M]* » (477.3)
     * @param bool $includesAbilities 425.1.a / 355.9.a.2 — « *a spell OR ABILITY* » : les capacités en sont
     * @param bool $requiresEmpowered 828.1.c — la Dependent Ability n'est active que sous le statut
     */
    public function __construct(
        public int $additional,
        public bool $includesAbilities,
        public bool $requiresEmpowered,
    ) {
        if ($additional < 1) {
            throw new \LogicException('Rule 370.1.b: an amplifier replaces an instruction with a greater one.');
        }
    }
}
