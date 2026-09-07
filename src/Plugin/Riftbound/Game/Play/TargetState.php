<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\CardInstance;

/**
 * **Un ÉTAT que la candidate doit porter** — le sixième critère de {@see TargetRequirement}.
 *
 * <a id="un-etat-nest-pas-une-caracteristique"></a>
 * ## Pourquoi un enum et pas un booléen par état
 *
 * Le corpus écrit « *a stunned enemy unit* » (423.1.a) et « *an exhausted unit* » (414.1) dans le
 * **même** champ `filter.namedConditions`, avec la même grammaire, et un lecteur qui porterait un
 * booléen par nom en aurait autant que le dictionnaire en contient — dont vingt qu'aucune carte ne
 * pose sur un filtre de cible. Une valeur par occupant **mesuré**, et pas une de plus : c'est la
 * discipline de {@see TargetTag} `#minuscule` et de {@see TargetController} `#absence`.
 *
 * <a id="ce-quil-ny-a-pas"></a>
 * ## Les trois voisins NOMMÉS et non ajoutés
 *
 * `is_buffed` (704), `is_empowered` (441) et `is_token` (179) sont des états binaires du même
 * genre, **stockés sur `CardInstance` comme ces deux-là**, et chacun a déjà un lecteur écrit
 * ailleurs (`.agent/plateau.md#unite-blessee`). Aucun n'occupe un filtre de **cible** aujourd'hui
 * — ils vivent sur un filtre de passive (`is_buffed` ×2 sur `Lee Sin, Centered`, `is_token` ×1 sur
 * `Soul Shepherd`), que cette classe ne sert pas. Les ajouter ici écrirait un champ que rien ne
 * remplit ; ils restent refusés **par leur nom** (`filter:namedConditions:is_buffed`), ce qui les
 * garde comptés.
 *
 * <a id="binaire-des-deux-cotes"></a>
 * ## Les deux valeurs sont des états STOCKÉS, jamais dérivés
 *
 * La 423.1.a écrit « *Stunned is a binary state* » et la 414.1 fait de l'épuisement la même chose :
 * les deux sont des champs de {@see CardInstance}, posés et retirés par un geste nommé, et aucune
 * couche de la 477 ne les recalcule. C'est ce qui rend {@see admits()} sûre — elle **lit**, elle ne
 * résout rien, donc elle ne peut pas se retrouver dans le point fixe de la 476.
 */
enum TargetState: string
{
    /** 423.1.a — « *Stunned is a binary state. A Unit is Stunned or it isn't.* » */
    case Stunned = 'is_stunned';

    /** 414.1 — l'objet est Exhausted (couché), l'autre binaire que le plateau stocke. */
    case Exhausted = 'is_exhausted';

    /**
     * <a id="ready-est-lexhausted-lu-a-lenvers"></a>
     * **415.2** — « *"Ready" is a state for Game Objects on the board that other game effects and
     * rules can reference.* »
     *
     * C'est le MÊME champ que {@see self::Exhausted}, lu à l'envers, et c'est pour ça qu'il entre
     * sans qu'aucun état soit stocké de plus : la 414.1 et la 415.1 décrivent les deux orientations
     * d'une seule carte, donc « ready » est exactement « pas exhausted » et jamais un troisième
     * état. Écrire un booléen `isReady()` sur `CardInstance` aurait fait deux écritures à tenir
     * d'accord pour une seule vérité.
     *
     * Elle entre parce qu'une carte la DEMANDE : `Dune Drake` (ogn-131-298) lit « *if there is a
     * **ready** enemy unit here* », le premier occupant du filtre d'existence qu'aucun des deux
     * autres états n'avait (`ExistenceConditionShape` `#zero-occupant` disait exactement ça).
     */
    case Ready = 'is_ready';

    /**
     * <a id="buffed-est-un-objet-pose"></a>
     * **704** — « *A Buff counter is an object placed on a Game Object.* »
     *
     * Le QUATRIÈME état, et il tient le critère du `#binaire-des-deux-cotes` mot pour mot : un
     * compteur est **posé** sur la carte (426.1), le plateau l'écrit (`CardInstance::$buffed`,
     * schéma 1.17), la 705 l'emporte au changement de zone, et aucune couche de la 477 ne le
     * recalcule. Le lire ne peut donc pas relancer le point fixe de la 476, ce qui est exactement
     * ce que la population d'un montant de PASSIVE exige ({@see
     * \App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape} `#la-borne-de-la-476`).
     *
     * Il entre parce qu'une carte le DEMANDE : `Sett, Kingpin` (ogn-240-298) lit « *I have +1 [M]
     * for each other friendly **buffed** unit here* », le premier occupant de ce filtre — la place
     * exacte que `.agent/moteur.md#letat-dun-objet` lui réservait en le déclarant « refusé par son
     * nom, faute de lecteur ».
     */
    case Buffed = 'is_buffed';

    /** La règle qui fonde cet état comme critère de désignation. */
    public function rule(): string
    {
        return match ($this) {
            self::Stunned => '423.1.a',
            self::Exhausted => '414.1',
            self::Ready => '415.2',
            self::Buffed => '704',
        };
    }

    /**
     * Cette candidate porte-t-elle l'état ?
     *
     * **La lecture est celle du plateau COURANT** : ni l'un ni l'autre n'est snapshotté, donc une
     * unité qui cesse d'être Stunned entre l'offre et la résolution cesse d'être une candidate —
     * la stance de `CostModifier` `#derive-jamais-stocke`, appliquée à un critère de cible.
     */
    public function admits(CardInstance $instance): bool
    {
        return match ($this) {
            self::Stunned => $instance->isStunned(),
            self::Exhausted => $instance->isExhausted(),
            // 415.1.a — « *rotate the card 90 degrees OPPOSITE of Exhausting* » : les deux états
            // sont les deux orientations d'une même carte (`#ready-est-lexhausted-lu-a-lenvers`).
            self::Ready => !$instance->isExhausted(),
            // 704 / 426.1 — le compteur est POSÉ sur l'objet, donc la question est « en porte-t-il
            // un ? » et jamais « combien » : la 426.1.b.2 borne le nombre à un.
            self::Buffed => $instance->isBuffed(),
        };
    }
}
