<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Replacement;

/**
 * **370.1.b — ce qu'un Replacement de MORT met à la place de la mort**, en vocabulaire FERMÉ.
 *
 * ```
 * 370.1.b. When a Replacement Effect applies, it replaces the qualifying event with one or more
 *          Game Actions or events.
 * ```
 *
 * <a id="pourquoi-pas-executableeffect"></a>
 * ## Pourquoi ce n'est PAS `ExecutableEffect`, et pourquoi c'est une liste de six
 *
 * Un Replacement ne résout pas : il n'a ni Chain Item, ni cible désignée à l'étape 2, ni rang de
 * pas qu'un arrêt pourrait citer. Le faire passer par {@see
 * \App\Plugin\Riftbound\Game\Effect\EffectExecutor} aurait demandé de lui fabriquer un item que la
 * 330.1 ne lui donne pas — et aurait refermé le cycle `Kill` → `EffectExecutor` → `Kill`, puisque
 * le premier verbe de cette liste EST un Kill (`Zhonya's Hourglass`, « *kill this instead* »).
 *
 * **Les six sont MESURÉS et non choisis** : les cinq premiers sont exactement les verbes que les sept
 * Replacements de mort du corpus écrivent après leur « *instead* », le sixième (`banish`) celui du
 * Replacement RETARDÉ de `Smite` (391.3, task-144). Tout autre verbe est refusé
 * **par son nom** au lecteur ({@see \App\Plugin\Riftbound\Service\GameSetup\DeathReplacementShape}),
 * donc un huitième ne peut pas entrer en silence.
 *
 * **Deux d'entre eux n'ont pas d'`ExecutableEffect` du tout** — `recall` (456-460) et `spend_buff`
 * (702.2.b) — et c'est le fait à retenir avant d'en déduire quoi que ce soit sur le reste du
 * moteur : le corpus les écrit comme des instructions d'effet, `handlerFor()` n'en connaît aucun,
 * donc ils sont refusés partout ailleurs. Les écrire ici ne les ouvre **pas** à une résolution
 * ordinaire ; ça leur donne un exécuteur là où la 370 les met.
 */
enum ReplacementVerb: string
{
    /** **429** — « *kill this instead* » (`Zhonya's Hourglass`). */
    case Kill = 'kill';

    /**
     * **456-460** — l'objet repart à la Base de son contrôleur, et ce **n'est pas un Move** (458).
     *
     * Le verbe le plus fréquent de cette famille : les sept Replacements de mort du corpus le
     * portent tous.
     */
    case Recall = 'recall';

    /** **419** — « *heal it* » : les dégâts marqués tombent (143.3). */
    case Heal = 'heal';

    /** **415** — « *exhaust it* ». */
    case Exhaust = 'exhaust';

    /** **702.2.b** — « *spend its buff* » (`The Boss`). */
    case SpendBuff = 'spend_buff';

    /**
     * **428** — « *If it would die this turn, banish it instead* » (`Smite`, task-144), le seul
     * verbe de cette liste qu'un Replacement RETARDÉ (391.3) écrive sans les sept passives. Le
     * geste existe depuis la task-94 ({@see \App\Plugin\Riftbound\Game\Action\Banish}) : ce n'est
     * ni un Kill (428.2.a) ni une défausse, donc la mort remplacée ne crie aucun `permanent_killed`
     * et la carte ne passe pas par le Trash.
     */
    case Banish = 'banish';

    /** La règle qui décrit ce geste — celle du FAIT, jamais celle du Replacement qui l'ordonne. */
    public function rule(): string
    {
        return match ($this) {
            self::Kill => '429',
            self::Recall => '456',
            self::Heal => '419',
            self::Exhaust => '415',
            self::SpendBuff => '702.2.b',
            self::Banish => '428',
        };
    }
}
