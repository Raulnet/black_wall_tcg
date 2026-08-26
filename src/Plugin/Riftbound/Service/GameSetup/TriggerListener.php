<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

use App\Plugin\Riftbound\Ast\Grammar\TriggerSubject;
use App\Plugin\Riftbound\Game\Trigger\GameEvent;

/**
 * **Une capacité déclenchée que ce moteur sait faire partir** — l'artefact CardAst réduit à ce que
 * le détecteur compare, et rien de plus.
 *
 * <a id="pourquoi-typé"></a>
 * ## Pourquoi une classe plutôt que le nœud `trigger` tel quel
 *
 * `RiftboundEffectCompiler` est le seul endroit du dépôt qui lise la forme d'un artefact ; le
 * détecteur, lui, tourne sur un plateau. Rendre le tableau brut ferait lire la même forme à deux
 * classes, et c'est exactement ainsi que « vérifié à la compilation » et « évalué à l'exécution »
 * finissent par ne plus dire la même chose — un filtre refusé d'un côté, ignoré de l'autre, et une
 * capacité qui part quand elle ne devrait pas.
 *
 * **La garantie porte donc sur cette classe** : un `TriggerListener` n'existe que si tout ce qu'il
 * transporte est évaluable. Un champ que le compilateur ne sait pas honorer n'arrive pas ici
 * amputé, il fait refuser la carte (`EffectCompilationRefusal::UnsupportedTrigger`).
 *
 * <a id="source"></a>
 * ## `self` et `here` posent deux questions et ce moteur y répond pareil
 *
 * `object: self` demande « l'événement est-il arrivé à **moi** » (383.4.a, la Play Effect) ;
 * `location: here` demande « est-ce arrivé **là où je suis** » (359.3.f.1). Les deux se comparent
 * aujourd'hui au même identifiant, parce que les seules capacités `here` du corpus vivent **sur**
 * le battlefield dont elles parlent — un battlefield est sa propre localité. Elles cesseront de
 * coïncider le jour où une unité présente à un battlefield portera un `here`, ce qui demande que
 * quelque chose sache ranger des unités à un battlefield (task-06). `requiresTheSource()` porte la
 * réponse commune, les deux champs restent distincts pour que ce jour-là se voie.
 *
 * <a id="source-ou-participant"></a>
 * **⚠️ Et ce jour-là est ARRIVÉ à moitié, le 2026-08-26 (task-40, tranche 2).** Un fait de joueur —
 * un Conquer (469.1), un Combat gagné (466.3), une désignation posée (464.2.c.3) — porte sa
 * **localité** en source et les objets qui en **héritent** à côté (`EmittedEvent`
 * `#participants`) : sur le même événement, une unité répond `self` par la liste des participants
 * et un Battlefield répond `here` par la source. Ce que ce docblock annonçait s'est donc produit
 * sans que la réponse commune de `requiresTheSource()` cesse d'être exacte — c'est l'ÉVÉNEMENT qui
 * a gagné de quoi répondre aux deux, pas le listener qui a dû les séparer.
 */
final readonly class TriggerListener
{
    /**
     * @param int                 $abilityIndex le rang de la capacité dans `abilities[]` de l'artefact — ce que `ChainItem::$sourceAbilityIndex` porte
     * @param list<GameEvent>     $events       les événements écoutés (383.2.a) — jamais vide en pratique, un déclenchement qui n'en nomme aucun étant refusé à la compilation
     * @param string              $role         `reference.role` — `controller` (« c'est arrivé à toi ») ou `self` (« c'est arrivé à moi »), les deux que ce moteur sache comparer et qui se comparent pareil (`RiftboundEffectCompiler` `#role-self`)
     * @param string              $object       une constante `TriggerSubject::OBJECT_*`
     * @param string              $location     une constante `TriggerSubject::LOCATION_*`
     * @param list<string>        $cardTypeIds  les classifications acceptables de l'objet, `[]` si le sujet n'en restreint aucune
     * @param array<string, int>  $statFloors   `stat => minimum`, le `>=` de la 383 sur un coût imprimé
     */
    public function __construct(
        public int $abilityIndex,
        public array $events,
        public string $role,
        public string $object,
        public string $location,
        public array $cardTypeIds = [],
        public array $statFloors = [],
    ) {
    }

    public function listensTo(GameEvent $event): bool
    {
        return in_array($event, $this->events, true);
    }

    /**
     * L'événement doit-il être arrivé **à cette source-ci** ? Voir `#source`.
     */
    public function requiresTheSource(): bool
    {
        return $this->object === TriggerSubject::OBJECT_SELF
            || $this->location === TriggerSubject::LOCATION_HERE;
    }

    /**
     * Le sujet restreint-il **ce à quoi** l'événement est arrivé, au-delà de l'identité ?
     */
    public function filtersTheObject(): bool
    {
        return $this->object === TriggerSubject::OBJECT_FILTERED;
    }
}
