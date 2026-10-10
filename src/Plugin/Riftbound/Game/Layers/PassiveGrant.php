<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;

/**
 * **Le droit qu'une passive ACCORDE, et À QUI** (363, 355.2.b, 144.4) — le miroir de
 * {@see PassiveRestriction}, champ pour champ.
 *
 * ```
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * 355.2.b. Some Game Effects may grant players permission to play Units to locations that are not
 *          normally Valid.
 * ```
 *
 * <a id="pourquoi-pas-friendlygrant"></a>
 * ## Ce n'est pas un `FriendlyGrant`, et la différence est la POPULATION
 *
 * {@see FriendlyGrant} accorde une **Might** ou un **mot-clef** à des objets amis, et la 740.1.a y
 * est tenue par la COLLECTE (`LayersResolver` `#chaque-ami` ne balaie que les objets d'un siège).
 * Ici le camp est une **donnée** — `Baron Pit` ouvre sa case à **toutes** les unités, amies comme
 * ennemies (« *Units can move here from anywhere* ») — donc le balayage porte sur les deux Boards
 * et le camp visé se lit sur l'accord, exactement comme pour une restriction
 * (`PassiveRestriction` `#la-population-nest-pas-celle-dun-accord`).
 *
 * Et l'accord ne pèse sur **aucune couche de la 479** : il n'entre dans aucune somme, son unique
 * lecture est une **liste de Locations**. C'est le régime de {@see PassiveRestriction} et pas
 * celui d'un accord continu.
 *
 * <a id="lobjet-peut-etre-en-MAIN"></a>
 * ## La seule chose qu'une restriction n'a pas à savoir : l'objet visé peut être en MAIN
 *
 * « *I can be played to an occupied battlefield* » vise une carte qui n'est **pas** un Game Object
 * (401, 108.7) : elle est encore en main, et la 363 dirait que la passive de sa propre source
 * n'est pas active. La **002** tranche — « *Card text supersedes rules text* » —, et c'est
 * pourquoi `$sourceOnly` se lit ici depuis l'ARTEFACT de la carte jouée
 * ({@see \App\Plugin\Riftbound\Game\Play\PlayPermissions} `#deux-origines`) et jamais par un
 * balayage de plateau, qui ne la trouverait pas.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est stocké, et aucun schéma ne monte
 *
 * Une passive se relit de l'artefact à chaque question (363), donc une source qui meurt cesse
 * d'accorder sans qu'aucun chemin n'ait à retirer quoi que ce soit — la stance de `FriendlyGrant`,
 * de `CostModifier` `#derive-jamais-stocke` et de `PassiveRestriction` `#rien-nest-stocke`.
 *
 * @see GrantedPermission le droit accordé
 * @see PermissionGrants  ce qui répond « une passive du Board accorde-t-elle ceci ? »
 */
final readonly class PassiveGrant
{
    public function __construct(
        public GrantedPermission $permission,
        /** 141.1 — « *Units* » : l'accord ne vise que les Units. */
        public bool $unitsOnly,
        /**
         * 740.1.a lue dans les DEUX sens, ou `null` pour « *Units* » sans camp (`Baron Pit`, qui
         * ouvre sa case à tout le monde). `null` est une réponse et non un défaut : il dit que la
         * carte ne nomme aucun camp.
         */
        public ?bool $friendlyOnly,
        /** 359.3.f.1 / 141.1.a.1 — « *here* » : l'objet visé est à la MÊME Location que la source. */
        public bool $atSourceLocation,
        /** « *Other* » — la source elle-même est hors de son propre accord. */
        public bool $excludesSource,
        /** L'accord ne vise que sa propre source — « *I can be played…* » (`#lobjet-peut-etre-en-MAIN`). */
        public bool $sourceOnly,
        /**
         * 363 — le « *While …* » de la capacité, relu à chaque question et jamais posé en
         * `ActiveEffect`. `null` dit « la carte ne conditionne rien », jamais « la condition est
         * vraie ».
         */
        public ?BoardPredicate $condition = null,
        // 442.1.c.1 (task-200) — « *up to three times* » : la borne d'un droit qui se COMPTE
        // (`GrantedPermission` `#plusieurs-empowerments`), `null` quand l'accord n'en porte pas.
        public ?int $times = null,
        // 806.4 (task-222) — « *Your GEAR WITH [DEPLOY] have [Action]* » : la population que la carte accordée doit
        // satisfaire (types et mot-clef), `null` quand l'accord ne la borne pas autrement que par ses champs ci-dessus.
        public ?\App\Plugin\Riftbound\Game\Play\TargetRequirement $population = null,
    ) {
    }
}
