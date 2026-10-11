<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Effect;

/**
 * **Les modes à puces d'une carte, et le rang du nœud qui les porte** (355.3).
 *
 * ```
 * 355.    2. Make relevant choices.
 * 355.3.  For Spells and Abilities with a bulleted list of modes to choose from, make the
 *         appropriate choices now.
 * 355.15. These choices cannot be changed after this step.
 * ```
 *
 * <a id="pourquoi-pas-un-pas"></a>
 * ## Pourquoi ce n'est PAS une cinquième nature d'instruction
 *
 * Un `conditional` (359.3.d) et une désignation (355.5) sont des **pas** parce qu'ils occupent un
 * rang dans l'ordre du texte : la 359.3.d exécute « *from top to bottom* » et les deux ont un
 * moment. Un mode n'en a pas — il est choisi à l'étape **2**, avant le Total Cost (356) et bien
 * avant la résolution (340), et ce qu'il produit n'est pas « un pas qui choisit » mais **l'effet
 * entier de la carte**. Le compiler en pas aurait demandé un rang à ce qui n'en a pas, et surtout
 * aurait fait diverger les rangs de la table des cibles selon le mode retenu — la clef que
 * `CompiledEffect` `#par-rang` tient depuis la task-16.
 *
 * D'où une **question posée à côté** de l'effet : tant qu'elle est ouverte,
 * {@see \App\Plugin\Riftbound\Service\GameSetup\EffectCompilation}`::$effect` vaut `null` — la
 * carte est exécutable et *ce qu'elle exécute* n'est pas encore décidé —, et une fois le rang
 * figé dans `ChainItem::$choices` la compilation rend la branche retenue comme si la carte
 * n'avait jamais eu de modes.
 *
 * <a id="labels"></a>
 * ## Ce qu'une option porte, et ce qu'elle ne porte pas
 *
 * `steps` est la liste des **identifiants d'instruction** du mode (`return`, `modifier:…`),
 * exactement ce que `riftbound:effects:coverage` imprime et ce que `session_decisions.detail.steps`
 * consigne. Jamais une phrase : le client imprime l'identifiant, comme partout dans ce payload
 * (`.agent/routing.md`).
 *
 * `rank` est **servi explicitement** plutôt que déduit de la position, la leçon de
 * `awaiting.detail.triggers[].rank` (382, task-40 tranche 2b) : c'est lui que
 * `mode:{stepIndex}:{rank}` recompose, et compter dans un tableau que l'écran a réordonné est
 * exactement l'erreur qu'un champ évite.
 */
final readonly class ModeQuestion
{
    /**
     * @param int                  $stepIndex le rang du nœud `choice` — **0** pour les dix-neuf que
     *                                        le corpus écrit à la racine de leur effet, un `choice`
     *                                        niché étant refusé par son nom (`choice:nested`)
     * @param list<list<string>>   $modes     les identifiants d'instruction de chaque mode, dans
     *                                        l'ordre où la carte les imprime
     */
    public function __construct(
        public int $stepIndex,
        public array $modes,
        /**
         * <a id="a-un-autre-siege"></a>
         * **355.3 posée à l'ADVERSAIRE** — « *Each other player chooses Cards or Runes* » (`Party
         * Favors`, task-148) : la 487 ne met qu'un adversaire en face, donc la question va à lui
         * et non au contrôleur (337.1). `false` est le cas normal.
         */
        public bool $askedToAnOpponent = false,
        /**
         * <a id="pas-deux-fois-par-tour"></a>
         * **355.3 — « *Choose one you've not chosen this turn* »** (`Udyr, Wildman`, task-154,
         * CardAst 2.163) : un mode que CETTE capacité a déjà pris ce tour n'est pas offert, et ce
         * qu'elle a pris se lit au registre du tour
         * ({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#les-modes-deja-choisis`).
         */
        public bool $notChosenThisTurn = false,
        /**
         * <a id="pas-deux-fois-par-item"></a>
         * **820.2 / 355.3 — « *Choose one you haven't already chosen* »** (`Curtain Call`, task-206, CardAst 2.177) :
         * les modes que les exécutions PRÉCÉDENTES du même item ont pris, qui ne sont pas offerts à celle-ci
         * (`RiftboundEffectCompiler` `#un-mode-par-execution`). Vide pour la première exécution et pour toute autre
         * carte.
         *
         * @var list<int>
         */
        public array $excludedModes = [],
        /**
         * <a id="un-mode-garde"></a>
         * **355.3 — la condition sous laquelle un mode PEUT être choisi** (`Demon Shade`, task-227, CardAst 2.189
         * `modeConditions`), clefée par le rang imprimé ; un mode absent de la table n'en a pas. Elle se lit sur le
         * Board de l'étape 2, quand la question se pose : un mode dont la condition est fausse reste SERVI, marqué non
         * sélectionnable avec sa raison, et une réponse qui le choisit est refusée
         * (`RiftboundModeChoice` `#un-mode-garde-reste-servi`).
         *
         * @var array<int, Condition\BoardPredicate>
         */
        public array $conditions = [],
    ) {
        if (count($modes) < 2) {
            // Le schéma CardAst exige `minItems: 2`, et un « choix » d'un seul mode n'en est pas un
            // — même arbitrage que la 383.3.d sur un lot d'un déclenchement et que la 355.10.d.2
            // sur une cible unique.
            throw new \LogicException('Rule 355.3: a modal choice needs at least two modes.');
        }
    }
}
