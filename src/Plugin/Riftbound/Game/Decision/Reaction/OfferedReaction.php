<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Reaction;

/**
 * Un geste que la fenêtre de Reactions offre à ce siège, tel qu'une politique le voit.
 *
 * Quatre champs, les mêmes que {@see \App\Plugin\Riftbound\Game\Decision\MainPhase\OfferedAction}
 * et pour les mêmes motifs : ce qu'on rejoue (`id`), de quel genre il s'agit
 * ({@see ReactionActionKind}), la règle qui l'ouvre, et ce que le moteur a lu de l'objet touché.
 *
 * **`id` est opaque pour la politique** : elle le rend tel quel à l'appelant, qui seul sait
 * l'exécuter. Une politique qui le fabriquerait ou le découperait serait une seconde définition du
 * format d'action — la faute que `RiftboundTurnActions` `#decoupe` documente pour le navigateur, et
 * qui n'est pas moins grave ici.
 *
 * **Ni `instanceId` ni `cardId` n'y sont**, alors que l'offre les porte : c'est la frontière que
 * `OfferedAction` `#le-geste-visible` a tracée une fois pour toutes — la politique note ce qu'on lui
 * a **lu**, elle ne lit rien elle-même, et `PolicyViewIsolationTest` lui interdit de recevoir un
 * plateau.
 */
final readonly class OfferedReaction
{
    public function __construct(
        public string $id,
        public ReactionActionKind $kind,
        public string $rule,
        /**
         * Ce que le moteur a lu de ce geste — vide pour la passe (338.1.b), qui ne touche aucun
         * objet, et vide partout tant qu'aucun profil ne note
         * ({@see \App\Plugin\Riftbound\Game\Decision\Scoring\ActionFeature} `#absente`).
         *
         * @var array<string, float>
         */
        public array $features = [],
    ) {
    }
}
