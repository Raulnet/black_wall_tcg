<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * <a id="remplacer-ce-qui-me-choisit"></a>
 * **369.1 / 370.1.b / 355.9 — « *If a spell or ability that chooses me would stun me, give me -[M], or return me
 * to hand, give me +N [M] instead* »** (`Gangplank, Naval`, task-197).
 *
 * ```
 * 370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more Game Actions or
 *          events, or the qualifying instruction with another instruction.
 * 370.1.c. Replacement Effects are applied before any qualifying event has actually occurred.
 * ```
 *
 * Un Replacement d'INSTRUCTION porté par la source et posé sur elle : l'instruction qualifiante — un Stun, un
 * modificateur de Might négatif ou un retour en main — est remplacée par un modificateur de Might positif, quand
 * l'item qui l'exécute a CHOISI la source (355.9, « *chooses me* » : la source figure parmi les désignations de
 * l'item). Rien n'est stocké : la carte est relue à chaque instruction (363), et la condition de la 828.1.c
 * (`$requiresEmpowered`) au même instant.
 *
 * @see \App\Plugin\Riftbound\Service\GameSetup\ChosenReplacementShape le seul lecteur
 * @see \App\Plugin\Riftbound\Game\Effect\EffectExecutor `#remplacer-ce-qui-me-choisit`
 */
final readonly class ChosenReplacement
{
    /**
     * @param list<ChosenInstruction> $instructions ce qui qualifie (370.1)
     * @param int                     $mightIncrease le +N [M] posé à la place (477.3)
     * @param bool                    $requiresEmpowered 828.1.c — la Dependent Ability n'est active que sous le statut
     */
    public function __construct(
        public array $instructions,
        public int $mightIncrease,
        public EffectDuration $duration,
        public bool $requiresEmpowered,
    ) {
        if ($instructions === [] || $mightIncrease < 1) {
            throw new \LogicException('Rule 370.1.b: a replacement names what qualifies and what replaces it.');
        }
    }

    public function replaces(ChosenInstruction $instruction): bool
    {
        return in_array($instruction, $this->instructions, true);
    }
}
