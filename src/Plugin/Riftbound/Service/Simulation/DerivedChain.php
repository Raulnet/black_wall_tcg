<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\Simulation;

use App\Plugin\Riftbound\Game\Decision\Mulligan\ChainDistanceCriterion;
use App\Plugin\Riftbound\Game\Decision\Mulligan\KeepsForPlanPolicy;

/**
 * Une chaîne d'un deck, **résolue une fois**, et les deux objets qu'elle produit : le critère qui
 * la mesure et la politique qui garde pour elle.
 *
 * Cette classe existe pour une raison et une seule : **les deux doivent venir de la même
 * dérivation**. Un critère qui mesure la chaîne A pendant qu'une politique garde pour la chaîne B
 * produirait deux nombres parfaitement formés, dans deux champs correctement nommés, décrivant
 * deux plans — et la table croisée les afficherait côte à côte comme si elle croisait quelque
 * chose. C'est la forme la plus coûteuse du défaut que l'étape 12 a payé deux fois : deux lectures
 * d'un même fait qui divergent sans bruit.
 *
 * Les rôles ne sont donc lus qu'ici, et tout ce qui en découle passe par cet objet.
 */
final readonly class DerivedChain
{
    /**
     * @param string             $key   la clef que l'index de l'étape 12 écrit
     * @param list<list<string>> $roles une liste de cartes par extrémité de la chaîne
     */
    public function __construct(
        public string $key,
        public array $roles,
    ) {
    }

    /**
     * La courbe complète : un critère par distance, du plus exigeant au plus lâche.
     *
     * Le dernier point possible est absent, et c'est `ChainDistanceCriterion` qui le refuse : une
     * distance égale au nombre de rôles est satisfaite par toute main, main vide comprise.
     *
     * @return list<ChainDistanceCriterion>
     */
    public function criteria(): array
    {
        $curve = [];
        for ($distance = 0; $distance < \count($this->roles); ++$distance) {
            $curve[] = new ChainDistanceCriterion($this->key, $this->roles, $distance);
        }

        return $curve;
    }

    /** La politique qui garde pour ce point de la courbe — même chaîne, mêmes cartes. */
    public function policyAt(ChainDistanceCriterion $criterion): KeepsForPlanPolicy
    {
        return new KeepsForPlanPolicy($criterion, $this->cards());
    }

    /**
     * Toutes les cartes de la chaîne, tous rôles confondus — ce que la politique garde.
     *
     * Aplatir les rôles est correct **ici et pas dans le critère** : garder une carte parce
     * qu'elle sert la chaîne ne demande pas de savoir quelle extrémité elle est, alors que
     * *mesurer* la distance l'exige — deux fournisseurs ne valent pas un fournisseur et un
     * consommateur.
     *
     * @return list<string>
     */
    public function cards(): array
    {
        $cards = [];
        foreach ($this->roles as $role) {
            foreach ($role as $cardId) {
                $cards[$cardId] = true;
            }
        }

        return array_keys($cards);
    }
}
