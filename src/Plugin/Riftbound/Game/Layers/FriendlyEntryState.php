<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **Ce qu'une passive AMIE dit de l'état d'entrée des AUTRES** (363, 740.1.a) — « *Other friendly
 * units enter ready* » (`Magma Wurm`), « *Your tokens enter ready* » (`Renata Glasc`).
 *
 * ```
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * 359.2.c. If it is a Unit, it enters the Board exhausted at the Location that was chosen.
 * ```
 *
 * <a id="option-a"></a>
 * ## Une passive RELUE à l'entrée, jamais un `ActiveEffect` posé
 *
 * ⚖️ **n°1 de la task-85, option A.** Une passive ne se stocke pas (363, `CostModifier`
 * `#derive-jamais-stocke`) : le site qui décide de l'état d'entrée balaie le Board du contrôleur au
 * moment où la carte entre, exactement comme `LayersResolver::friendlyGrants()` `#chaque-ami` le
 * fait pour une Might. L'option B — poser un `ActiveEffect` quand la source arrive — aurait
 * demandé de le **retirer** quand elle meurt, c'est-à-dire un second chemin qu'aucune règle
 * n'écrit.
 *
 * Ce que le balayage garantit sans un prédicat : « *friendly* » est tenu par la **collecte** (on ne
 * balaie que le contrôleur de la carte qui entre), donc il n'y a pas de booléen qu'un appelant
 * pourrait oublier d'interroger — le motif de `FriendlyGrant` mot pour mot.
 *
 * <a id="deux-sites"></a>
 * ## DEUX lecteurs, un seul producteur
 *
 * `Magma Wurm` parle d'unités **jouées** et `Renata Glasc` de **tokens**, qui n'entrent pas par le
 * même chemin : le premier passe par `PlayCard::enterTheBoard()` (359.2.c), le second par
 * `CreateToken::forSeat()` (184.1). Les deux consultent la même liste, produite une fois par
 * {@see \App\Plugin\Riftbound\Service\GameSetup\EntryStateShape} — un second lecteur aurait été un
 * second endroit où « *your tokens* » peut cesser de vouloir dire la même chose.
 *
 * <a id="trois-predicats"></a>
 * ## Quatre booléens, et chacun est une clause du corpus
 *
 * | Champ | La clause | Ce que le corpus écrit |
 * |---|---|---|
 * | `unitsOnly` | 141.1 — « *units* » | `filter.cardTypeIds: ["unit"]` |
 * | `tokensOnly` | 179 — « *your **tokens*** » | `filter.namedConditions: ["is_token"]` |
 * | `excludesSource` | « *Other* » | `filter.excludes.role: "self"` |
 * | `toControlledBattlefield` | « *to battlefields you control* » (task-230) | `subject.location: "controlled_battlefield"` |
 *
 * Tout autre champ du filtre **refuse** la capacité par son nom : un champ ignoré ferait entrer
 * prête une carte que la passive ne vise pas, le sens NON SÛR que ce dossier refuse partout.
 *
 * @see EntryState ce que la carte dit d'ELLE-MÊME
 */
final readonly class FriendlyEntryState
{
    public function __construct(
        /**
         * 359.2.c/d remplacée pour la population visée — `true` pour « *enter ready* ».
         *
         * Le corpus n'écrit que `true` aujourd'hui ; le champ porte les deux parce que la 359.2.d
         * a un défaut opposé et qu'une passive qui le remplacerait dirait `false`.
         */
        public bool $entersReady,
        /** 141.1 — « *units* » : la carte qui entre doit être une Unit, ce que la couche 0 dit. */
        public bool $unitsOnly,
        /** 179 — « *your tokens* » : seul un objet créé par un effet est visé. */
        public bool $tokensOnly,
        /** « *Other* » — la source de la passive est hors de sa propre passive. */
        public bool $excludesSource,
        /**
         * <a id="sous-un-niveau"></a>
         * **824.1.b.1 — la passive n'existe que sous le seuil d'un `[Level N]`** (`Wuju Master`,
         * task-186 : « *[Level 11][>] Your units enter ready* »), `null` quand la carte n'en pose
         * aucun. Elle est relue à CHAQUE entrée, sur le contrôleur de la SOURCE (824.1.c) — rien
         * n'est stocké, comme pour la passive elle-même (`#option-a`).
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="tout-controleur"></a>
         * **369.3 / 363 — « *Other units enter ready* »** (`Firebrand Raider`, task-210) : le filtre n'écrit aucun
         * contrôleur, donc la passive parle de l'entrée de TOUTE unité, amie ou ennemie. Le balayage visite alors
         * le Board des deux sièges pour cette passive-là ({@see \App\Plugin\Riftbound\Game\Play\EntryStateResolver}
         * `#la-passive-amie`). `false` partout ailleurs : « *friendly* », la lecture de `#option-a`.
         */
        public bool $anyController = false,
        /**
         * <a id="la-destination"></a>
         * **355.2 / 190.4.a — « *Units you play TO BATTLEFIELDS YOU CONTROL enter ready* »** (`The Exile`, task-230) :
         * la passive ne vise que l'objet qui entre à un Battlefield que le contrôleur de la SOURCE contrôle, relu à
         * l'instant de l'entrée ({@see \App\Plugin\Riftbound\Game\Play\EntryStateResolver} `#la-destination`).
         * « *you play* » (420) couvre les DEUX sites d'entrée, la carte jouée et le token UNIT créé à cette case
         * (⚖️ n°1 de la task-230 tranché B, `EntryStateShape` `#une-condition-sur-lentrant`) ; un token gear en reste
         * dehors par le TYPE (`unitsOnly`). `false` partout ailleurs : aucune destination n'est écrite.
         */
        public bool $toControlledBattlefield = false,
    ) {
    }
}
