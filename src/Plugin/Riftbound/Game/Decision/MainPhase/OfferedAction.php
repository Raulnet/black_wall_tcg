<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\MainPhase;

/**
 * Une action que la Main Phase offre à ce siège, telle qu'une politique la voit.
 *
 * Trois champs et pas plus : ce qu'on rejoue (`id`), de quel genre il s'agit (`kind`, voir
 * {@see MainPhaseActionKind} `#pourquoi-pas-le-prefixe`) et la règle qui l'ouvre.
 *
 * <a id="id-opaque"></a>
 * **`id` est opaque pour la politique** : elle le rend tel quel à l'appelant, qui seul sait
 * l'exécuter. Une politique qui le fabriquerait ou le découperait serait une seconde définition du
 * format d'action — la faute que `RiftboundTurnActions` `#decoupe` documente déjà pour le
 * navigateur, et qui n'est pas moins grave ici.
 *
 * **Ni `instanceId` ni `cardId` n'y sont**, alors que l'offre les porte. Ce n'est pas un oubli :
 * une politique qui choisirait *quelle* carte jouer en la regardant serait un profil d'IA, avec
 * `CardScorer` et `HeuristicWeight` derrière lui (`.agent/ai.md`), et rien de tout cela n'existe.
 * Le jour où ce sera le cas, c'est ce champ-là qu'il faudra ajouter — et l'ajouter sera un geste
 * visible, là où le laisser passer d'avance aurait rendu le manque invisible.
 *
 * <a id="le-geste-visible"></a>
 * **CE JOUR EST LE 2026-08-25, et le geste est `features` (task-31).** Le paragraphe ci-dessus est
 * gardé tel quel parce qu'il est la condition qui vient d'être remplie — et ce qui entre n'est
 * **pas** `instanceId` : un identifiant d'instance ferait de la politique un second lecteur du
 * plateau, alors que `PolicyViewIsolationTest` lui interdit de le recevoir. Ce qui entre est le
 * résultat de la lecture, un vecteur de nombres déjà calculé par `RiftboundActionFeatures` sous
 * `Service/GameSetup/`, là où le plateau est légitimement accessible.
 *
 * **La frontière tient donc mieux qu'avec le champ annoncé** : la politique note ce qu'on lui a lu,
 * elle ne lit rien elle-même, et le vocabulaire des lectures est fermé
 * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature}).
 */
final readonly class OfferedAction
{
    public function __construct(
        public string $id,
        public MainPhaseActionKind $kind,
        public string $rule,
        /**
         * Ce que le moteur a lu de cette action (`#le-geste-visible`) — vide pour un `pass` (305),
         * qui ne touche aucun objet, et vide partout tant qu'aucun profil ne note
         * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature} `#absente`).
         *
         * @var array<string, float>
         */
        public array $features = [],
        /**
         * L'instance que l'action désigne (`play:`, `hide:`, `move:`…), servie À CÔTÉ de l'identifiant et jamais
         * découpée dedans — un identifiant d'instance contient lui-même des deux-points
         * (`RiftboundTurnActions` `#decoupe`). `null` pour une action qui ne désigne aucune carte (305). Elle
         * permet à une politique de reconnaître deux formes d'un même jeu, et une carte cachable qu'aucun `play:`
         * n'offre (task-176, {@see HidesWhatItCannotPlayPolicy}).
         */
        public ?string $instanceId = null,
        /**
         * 355.2 (task-219) — la Location qu'un `play:` nomme, servie à côté de l'identifiant pour la raison
         * d'`$instanceId` : reconnaître deux formes du MÊME geste ({@see TakesOfferedDiscount}). `null` ailleurs.
         */
        public ?string $destination = null,
        /**
         * 356.4.a (task-219) — cette forme déclare la remise qu'un objet du Board offre (`AdditionalCost::Discount`).
         */
        public bool $discounted = false,
    ) {
    }
}
