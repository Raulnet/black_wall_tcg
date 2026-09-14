<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Service\GameSetup;

/**
 * <a id="qui-frappe"></a>
 * **417 — QUI inflige les dégâts, quand ce n'est pas la source de la capacité.**
 *
 * ```
 * 417.       Deal — Spells, Units, Abilities, and other game effects may Deal Damage to units.
 * 359.3.f.1. Some information used by abilities is referenced from the source of those abilities,
 *            or from one or more targets of a spell or ability. This can usually be recognized by
 *            the presence of words like "here," "my," or "its."
 * ```
 *
 * « *Choose a friendly unit and an enemy unit. **They** deal damage equal to their Mights to each
 * other* » (`Challenge`) : ce qui frappe n'est pas le sort mais une UNITÉ que l'étape 2 a désignée.
 * Le champ `source` du nœud le dit, et c'est ce que cette lecture rend — le RANG du pas qui a
 * désigné l'objet, jamais l'objet : une compilation est une fonction pure d'un `cardId` et de ses
 * choix figés, la stance d'`EffectStep` `#deux-cibles` et de `$actorStep` (411.1).
 *
 * <a id="le-bindingid-voyage-avec-le-rang"></a>
 * ## Pourquoi le `bindingId` voyage à côté du rang
 *
 * Il ne sert qu'à **une** vérification, et elle vaut sa place : quand le montant nomme lui aussi un
 * objet lié (« *equal to **their** Mights* », 13 nœuds du corpus), ce doit être le MÊME que celui
 * qui frappe. Sans cette comparaison, une carte où « *its* » désignerait un troisième objet lirait
 * en silence la Might de celui qui frappe — un nombre que la carte n'a pas écrit.
 *
 * **Mesuré sur les 17 nœuds `deal_damage` à `source` du corpus** : 13 nomment la même liaison des
 * deux côtés, 3 écrivent « *its* » sous la forme non marquée (`role: self` — `Last Breath`,
 * `Strike Down`, `Alpha Strike`) et 1 frappe par la source elle-même (`Carnivorous Snapvine`).
 * **Zéro n'en nomme deux différentes**, et c'est ce que la garde tient fermé.
 *
 * <a id="ce-quelle-ne-decide-pas"></a>
 * ## Ce que la source NE décide pas encore : l'événement
 *
 * Un « *when I deal damage* » verrait cette unité et non la carte. **Aucun émetteur n'est écrit**,
 * et c'est une MESURE et non un oubli : zéro capacité des 1 180 artefacts n'écoute un événement de
 * dégâts (task-121), donc un `GameEvent` posé ici n'aurait aucun écouteur et
 * {@see \App\Plugin\Riftbound\Game\Trigger\UnemittedEvent} tient sa table fermée **sur les
 * artefacts** — pas de verdict sans carte qui l'écoute. Le jour où un Set en imprimera une, la
 * source qu'elle nomme est celle-ci, et `EmittedEvent::$source` la porte déjà.
 *
 * **Ce que la source ne change pas non plus est `cause_kind`** (355.9.a.2) : une mort par dégâts
 * LÉTAUX passe par `Kill::announce()` sans item du tout, donc la clef est ABSENTE et « *when you
 * kill a unit with a spell* » ne part pas — le sort a infligé des dégâts, il n'a pas tué
 * ({@see \App\Plugin\Riftbound\Game\Action\Kill} `#avec-un-sort`). Faire porter l'unité à cette
 * clef aurait affirmé une cause que la 323.5 n'écrit pas.
 */
final readonly class DamageSource
{
    public function __construct(
        /** 355.15 — le rang du pas dont la cible est l'objet qui frappe. */
        public int $step,
        /** Le `bindingId` que ce rang a posé, pour la seule vérification de `#le-bindingid-voyage-avec-le-rang`. */
        public string $bindingId,
    ) {
    }
}
