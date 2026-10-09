<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

/**
 * **357.2 / 429.1.a — « *Kill a friendly unit or gear* » comme COÛT d'une capacité activée**, avec la
 * population qu'il fait désigner — task-149 (`Malzahar, Fanatic`).
 *
 * ```
 * 357.2.   Some costs require actions other than spending resources.
 * 403.2.   … determine … the costs to be paid …
 * 429.1.a. A Kill Instruction … a Game Object is Killed.
 * ```
 *
 * <a id="le-troisieme-qui-designe"></a>
 * ## Le TROISIÈME coût d'activation qui désigne, et le premier sur le BOARD
 *
 * Le recyclage désigne dans le Trash (417.6, {@see ActivationRecycle}), la défausse dans la main
 * (423.1.a, {@see ActivationDiscard}) ; celui-ci désigne un **objet du Board** — une zone publique
 * (107.1.d), donc sa question voyage aux deux sièges comme celle du recyclage. Il partage l'arrêt
 * de la 1.44 ({@see SuspensionStage::ActivationCost}) : ce qui décide de l'énumérateur est la
 * composante impayée ({@see ActivationCosts::componentDueAt()}), et **aucun schéma ne monte**.
 *
 * **Ce n'est PAS `ActivationCost::Kill`**, qui fait mourir la SOURCE (« *Kill this* ») et ne
 * demande rien : celui-ci porte une population, la stance de `#pourquoi-une-classe` chez le
 * recyclage.
 *
 * <a id="pas-la-source"></a>
 * **La source est HORS de la population** (`TargetExclusion::source()`), et c'est un écart nommé :
 * la 357.2 laisse payer « *in any order* », donc tuer la source puis l'épuiser serait illégal
 * (415.4) et l'épuiser puis la tuer légal. Ce moteur paie les coûts de soi à l'achèvement, APRÈS la
 * désignation ; offrir la source ferait désigner un coût que l'achèvement ne pourrait plus payer.
 * Le moteur offre donc MOINS que la carte (ADR 0006).
 */
final readonly class ActivationKill
{
    public function __construct(
        public TargetRequirement $requirement,
        /**
         * <a id="any-number"></a>
         * **355.13 — « *kill ANY NUMBER of friendly units* »** (task-156, `Commander Ledros`) : de zéro
         * à toutes les candidates, une désignation à la fois, et le contrôleur s'arrête quand il veut
         * (l'entrée `keep` de l'arrêt). L'arrêt s'ouvre sur le nombre de candidates du moment
         * (`PlayCard::openActivationCost()`), et chaque mort est inscrite sur l'item
         * ({@see \App\Plugin\Riftbound\Game\Chain\ChainItem} `#tues-pour-payer`). `false` : UN objet.
         */
        public bool $anyNumber = false,
    ) {
        if ($requirement->zone !== null) {
            throw new \LogicException('Rule 429.2.a: a Kill cost designates a Game Object on the board.');
        }
    }

    /**
     * **403.3 — au moins une candidate est-elle là ?** Un Kill ne désigne qu'UN objet par coût dans
     * le corpus, donc la question est une existence.
     *
     * @param list<mixed> $eligible
     */
    public function payableWith(array $eligible): bool
    {
        return $eligible !== [];
    }
}
