<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Decision\Location;

/**
 * Une **case du Board** que la 451.1 propose comme destination, telle qu'une politique la voit.
 *
 * La parenté avec {@see \App\Plugin\Riftbound\Game\Decision\Choice\OfferedDiscard} et
 * {@see \App\Plugin\Riftbound\Game\Decision\Target\OfferedTarget} est voulue, et ce qui l'en
 * sépare tient en une phrase : **les deux autres désignent un OBJET, celle-ci une PLACE**. La 448.1
 * parle d'« *any space on the Board* », pas d'un Game Object (731), donc il n'y a ici ni instance,
 * ni carte, ni contrôleur — rien qu'un identifiant de Location.
 *
 * - **`id` est opaque** : la politique le rend tel quel, l'appelant seul sait l'exécuter. Le
 *   fabriquer ici serait une seconde définition du format d'action ;
 * - **`stepIndex`** dit *à quelle instruction* cette destination répond, parce qu'un texte peut
 *   porter plusieurs Moves (359.3.d) ;
 * - **aucune LECTURE n'y voyage**, à la différence des deux autres. `ActionFeature` note des
 *   actions portant une **instance** (142.4.b, 415.1, 137…), et une case n'en porte aucune : les
 *   deux lectures qui parleraient d'elle — `contested_battlefield` (190.3.a.1) et
 *   `enemy_controlled` (355.9.b) — sont lues aujourd'hui sur l'objet d'un `move:` de Main Phase, et
 *   les relire sur une case est un travail **nommé et non fait** (task-73, hors périmètre). Un
 *   `features` vide posé ici aurait laissé croire qu'un scoreur peut déjà répondre.
 */
final readonly class OfferedLocation
{
    public function __construct(
        public string $id,
        public int $stepIndex,
        public string $rule = '449.1',
    ) {
    }
}
