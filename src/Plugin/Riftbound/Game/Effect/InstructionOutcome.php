<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **359.3.e.6 / 359.3.e.14 — ce qu'il est advenu d'une instruction, en TROIS valeurs** (task-225, RUP5, ⚖️ n°2
 * tranché en A).
 *
 * ```
 * 359.3.e.6.    Instructions that can't be followed because of illegal targets, or because they reference
 *               information that is unavailable, are considered Ignored. Instructions that can't be followed for
 *               any other reason are Negated.
 * 359.3.e.14.a. In order for a later linked instruction to execute, its earlier linked instruction must have
 *               executed or been negated. If the earlier linked instruction is Ignored, the later linked
 *               instruction will also be Ignored.
 * 359.3.e.14.b. If the Game Action performed in an earlier linked instruction is Negated, this will not affect the
 *               later linked instruction, unless the later linked instruction directly references the Game Action
 *               being performed.
 * ```
 *
 * <a id="pourquoi-trois"></a>
 * ## Pourquoi trois et pas deux
 *
 * Le moteur n'avait qu'un mot, « ignorée », pour toute instruction qui n'a pas eu lieu. RUP5 le scinde avec une
 * conséquence différente sur l'instruction LIÉE qui suit : après une **ignorée** (cible illégale, information
 * indisponible), la liée est ignorée ; après une **niée** (l'événement remplacé ou sauté, l'action impossible pour
 * une autre raison), la liée s'exécute — sauf si elle référence l'action même (« *if you do* »), et ce cas est porté
 * par une porte ({@see CostGatedInstruction}), qui ne suit que si le coût a été payé.
 *
 * <a id="rien-de-stocke"></a>
 * **Rien n'est stocké** : une issue vit le temps d'une résolution (340.1), dans la boucle d'`EffectExecutor::execute()`,
 * comme `$channeled` et `$controllers` (`EffectExecutor` `#le-manque-est-transitoire`). Aucun schéma d'état ne monte.
 */
enum InstructionOutcome: string
{
    case Executed = 'executed';

    /** 359.3.e.6 — une cible illégale ou une information indisponible. */
    case Ignored = 'ignored';

    /** 359.3.e.6 / 359.3.e.14.b — l'événement remplacé ou sauté, l'action impossible pour une autre raison. */
    case Negated = 'negated';

    /**
     * 359.3.e.14.a / 359.3.e.14.b — une instruction LIÉE à celle-ci peut-elle s'exécuter ?
     *
     * @param bool $referencesTheAction la liée référence-t-elle l'action elle-même (« *if you do* », 359.3.e.14.b) ?
     */
    public function letsALinkedInstructionRun(bool $referencesTheAction = false): bool
    {
        return match ($this) {
            self::Executed => true,
            self::Ignored => false,
            self::Negated => !$referencesTheAction,
        };
    }
}
