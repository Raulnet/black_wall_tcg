<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

use App\Plugin\Riftbound\Game\Effect\Condition\BoardPredicate;
use App\Plugin\Riftbound\Game\Play\MightBound;

/**
 * **Le droit qu'une passive retire, et À QUI** (363, 054.1, 757-758) — le pendant exact de
 * {@see FriendlyGrant} pour une capacité qui ne donne rien mais interdit.
 *
 * ```
 * 363.     Passive Abilities are Abilities that apply as long as their source is on the board.
 * 740.1.a. A "friendly" object is an object controlled by the same player.
 * 054.1.   Cards that forbid actions or effects … supersede cards that allow or permit that same
 *          action or effect.
 * ```
 *
 * <a id="la-population-nest-pas-celle-dun-accord"></a>
 * ## Une différence de POPULATION, et c'est elle qui interdit de réutiliser `FriendlyGrant`
 *
 * Un accord de la 363 ne descend que sur les objets du contrôleur de la source, donc
 * `LayersResolver` `#chaque-ami` tient la 740.1.a par la **collecte** et `FriendlyGrant` n'a aucun
 * booléen « friendly ». Une restriction est écrite par l'ADVERSAIRE aussi souvent que par soi —
 * `Vilemaw` interdit aux unités ENNEMIES, `Minotaur Reckoner` à TOUTES —, donc le camp visé est
 * une **donnée** ici, et le balayage porte sur les deux Boards. C'est la stance de `CostResolver`
 * `#le-total-cost` (« *une surtaxe est écrite par l'adversaire* ») et non celle des accords.
 *
 * <a id="rien-nest-stocke"></a>
 * ## Rien n'est stocké, et aucun schéma ne monte
 *
 * Une passive s'applique « *as long as its source is on the board* » : elle se **relit** de
 * l'artefact à chaque question, comme un `FriendlyGrant` ou un `CostModifier`
 * (`#derive-jamais-stocke`). Une source qui meurt cesse d'interdire sans qu'aucun chemin n'ait à
 * retirer quoi que ce soit, et c'est ce qui distingue cette famille des `ActiveEffect` de la
 * task-76, qui expirent à la 317.2.c parce qu'un effet leur a donné une durée.
 *
 * @see PassivePermission      le droit retiré
 * @see PermissionRestrictions ce qui répond « cet objet-ci est-il interdit de X ? »
 */
final readonly class PassiveRestriction
{
    public function __construct(
        public PassivePermission $permission,
        /** 141.1 — « *Units* » : la restriction ne vise que les Units. */
        public bool $unitsOnly,
        /**
         * 740.1.a lue dans les DEUX sens, ou `null` pour « *Units* » sans camp
         * (`Minotaur Reckoner`, qui interdit aux deux). `null` est une réponse et non un défaut :
         * il dit que la carte ne nomme aucun camp.
         */
        public ?bool $friendlyOnly,
        /** 359.3.f.1 / 141.1.a.1 — « *here* » : la MÊME Location que la source. */
        public bool $atSourceLocation,
        /** « *Other* » — la source elle-même est hors de sa propre restriction. */
        public bool $excludesSource,
        /** La restriction ne vise que sa propre source — « *I can't be chosen…* ». */
        public bool $sourceOnly,
        /**
         * 363 — le « *While …* » (ou le « *unless* » NIÉ, ADR 0052) de la capacité, relu à chaque
         * question et jamais posé en `ActiveEffect`. `null` dit « la carte ne conditionne rien »,
         * jamais « la condition est vraie ».
         */
        public ?BoardPredicate $condition = null,
        /**
         * <a id="la-borne-de-might"></a>
         * **355.9.b / 710 — « *…with less Might than me* »** — la Might COURANTE que l'objet visé
         * doit avoir pour que la restriction l'atteigne (`Alpha Wildclaw`, `Vilemaw`).
         *
         * `null` dit « la carte ne compare aucune Might », jamais « n'importe laquelle ». Elle est
         * relue à chaque question comme la condition juste au-dessus, et par le même motif : une
         * unité renforcée sort de la population sans qu'aucun chemin ait à retirer quoi que ce
         * soit.
         *
         * **Elle ne peut pas relancer le point fixe de la 478** : `LayersResolver` ne consulte
         * jamais {@see PermissionRestrictions}, donc lire une Might résolue depuis une restriction
         * est une lecture de sortie et non une couche de plus.
         */
        public ?MightBound $mightBound = null,
        /**
         * <a id="des-types"></a>
         * **141.1 / 416.1 — « *enemy units AND gear* »** (`Mageseeker Warden`, task-148) : les
         * classifications que la restriction vise quand elles sont plusieurs, lues à la couche 0 —
         * `[]` veut dire « la carte n'en nomme aucune » ou « seulement *units* », que `$unitsOnly`
         * porte déjà. Un Readying vise aussi des runes (416.1), qu'une telle liste écarte.
         *
         * @var list<string>
         */
        public array $cardTypes = [],
        /**
         * <a id="jusqua-son-tour"></a>
         * **115.1.c — « *until THEIR third turn* »** (`Forgotten Monument`, task-171, ⚖️ n°1 en A) :
         * la restriction vise un joueur tant qu'il n'a pas COMMENCÉ ce tour-là — son propre compte,
         * DÉRIVÉ du numéro du tour et du premier joueur ({@see \App\Plugin\Riftbound\Game\Boardgame::turnsStartedBy()}),
         * jamais stocké. `null` partout ailleurs : une passive n'a pas de durée (363), celle-ci est
         * une borne sur la population.
         */
        public ?int $untilOwnTurn = null,
        /**
         * <a id="et-les-capacites"></a>
         * **426.1.a — « *Your spells AND ABILITIES* »** (`Mel, Newly Awakened`, task-207) : une restriction qui
         * porte sur des items de la Chain vise aussi les CAPACITÉS (`includesAbilities` de l'artefact). `false`
         * partout ailleurs — un droit d'objet du Board ne se pose pas à une capacité.
         */
        public bool $includesAbilities = false,
    ) {
    }
}
