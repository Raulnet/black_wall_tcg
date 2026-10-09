<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Play;

use App\Plugin\Riftbound\Game\CardInstance;
use App\Plugin\Riftbound\Game\Combat\Showdown;

/**
 * **Un ÉTAT que la candidate doit porter** — le sixième critère de {@see TargetRequirement}.
 *
 * <a id="un-etat-nest-pas-une-caracteristique"></a>
 * ## Pourquoi un enum et pas un booléen par état
 *
 * Le corpus écrit « *a stunned enemy unit* » (424.1.a) et « *an exhausted unit* » (415.1) dans le
 * **même** champ `filter.namedConditions`, avec la même grammaire, et un lecteur qui porterait un
 * booléen par nom en aurait autant que le dictionnaire en contient — dont vingt qu'aucune carte ne
 * pose sur un filtre de cible. Une valeur par occupant **mesuré**, et pas une de plus : c'est la
 * discipline de {@see TargetTag} `#minuscule` et de {@see TargetController} `#absence`.
 *
 * <a id="ce-quil-ny-a-pas"></a>
 * ## Le voisin NOMMÉ et non ajouté
 *
 * `is_token` (179) est un état binaire du même genre, **stocké sur `CardInstance` comme les
 * autres**, et il a déjà un lecteur écrit ailleurs (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`). Il
 * n'occupe aucun filtre de **cible** aujourd'hui — il vit sur un filtre de passive (×1 sur
 * `Soul Shepherd`), que cette classe ne sert pas. L'ajouter ici écrirait un champ que rien ne
 * remplit ; il reste refusé **par son nom** (`filter:namedConditions:is_token`), ce qui le garde
 * compté.
 *
 * <a id="binaire-des-deux-cotes"></a>
 * ## Les deux valeurs sont des états STOCKÉS, jamais dérivés
 *
 * La 424.1.a écrit « *Stunned is a binary state* » et la 415.1 fait de l'épuisement la même chose :
 * les deux sont des champs de {@see CardInstance}, posés et retirés par un geste nommé, et aucune
 * couche de la 479 ne les recalcule. C'est ce qui rend {@see admits()} sûre — elle **lit**, elle ne
 * résout rien, donc elle ne peut pas se retrouver dans le point fixe de la 478.
 *
 * **Les SEPT valeurs le tiennent**, la désignation comprise : un marqueur de la 323.2 est posé par
 * le Cleanup et relu tel quel, jamais recalculé — `LayersResolver` le **lit** pour `[Assault]`
 * (807.1.d.1) au lieu de l'écrire, donc l'interroger ici ne relance aucune couche.
 */
enum TargetState: string
{
    /** 424.1.a — « *Stunned is a binary state. A Unit is Stunned or it isn't.* » */
    case Stunned = 'is_stunned';

    /** 415.1 — l'objet est Exhausted (couché), l'autre binaire que le plateau stocke. */
    case Exhausted = 'is_exhausted';

    /**
     * <a id="ready-est-lexhausted-lu-a-lenvers"></a>
     * **416.2** — « *"Ready" is a state for Game Objects on the board that other game effects and
     * rules can reference.* »
     *
     * C'est le MÊME champ que {@see self::Exhausted}, lu à l'envers, et c'est pour ça qu'il entre
     * sans qu'aucun état soit stocké de plus : la 415.1 et la 416.1 décrivent les deux orientations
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
     * compteur est **posé** sur la carte (427.1), le plateau l'écrit (`CardInstance::$buffed`,
     * schéma 1.17), la 705 l'emporte au changement de zone, et aucune couche de la 479 ne le
     * recalcule. Le lire ne peut donc pas relancer le point fixe de la 478, ce qui est exactement
     * ce que la population d'un montant de PASSIVE exige ({@see
     * \App\Plugin\Riftbound\Service\GameSetup\DerivedAmountShape} `#la-borne-de-la-476`).
     *
     * Il entre parce qu'une carte le DEMANDE : `Sett, Kingpin` (ogn-240-298) lit « *I have +1 [M]
     * for each other friendly **buffed** unit here* », le premier occupant de ce filtre — la place
     * exacte que `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md#letat-dun-objet` lui réservait en le déclarant « refusé par son
     * nom, faute de lecteur ».
     */
    case Buffed = 'is_buffed';

    /**
     * <a id="empowered-est-un-etat-du-board"></a>
     * **442.2** — « *"Empowered" is a state for Game Objects on the board that other game effects
     * and abilities can reference.* »
     *
     * Le CINQUIÈME état, et il tient le critère du `#binaire-des-deux-cotes` comme les quatre
     * autres : le plateau l'écrit (`CardInstance::$empowered`, schéma 1.26), la 442.2 le borne au
     * Board, la 124.1 l'emporte au changement de zone, et aucune couche de la 479 ne le recalcule
     * — ce que `Empowered` CHANGE est ce que la carte **fait** (828.1.b.1), jamais un nombre que
     * le résolveur somme.
     *
     * Il entre parce qu'une carte le DEMANDE : `Guttural Roar` (ven-072-166) lit « *Give a unit +2
     * [M] this turn. If it's [Empowered], give it +4 instead.* », et `Tools of Empire`
     * (ven-077-166) pose la même question sur sa propre source — la place exacte que ce docblock
     * lui réservait en le déclarant « refusé par son nom, faute d'occupant ».
     */
    case Empowered = 'is_empowered';

    /**
     * <a id="attaquant-est-une-designation"></a>
     * **466.2.c.3 / 323.2** — « *The attacker and defender gain the Attacker or Defender
     * designation now…* », et la 323.2 en est le **seul écrivain**.
     *
     * Le SIXIÈME état, et le seul qui ne soit pas un champ nommé de {@see CardInstance} : il vit
     * dans `statusMarkers()`, la liste de chaînes opaques que le Cleanup repose à chaque passage.
     * Ce n'est pas une exception au `#binaire-des-deux-cotes` mais la même chose sous un autre
     * rangement — un marqueur est posé ou il ne l'est pas, et personne ne le dérive.
     *
     * Il entre parce qu'une carte le DEMANDE : `Sudden Storm` (sfd-017-221) lit « *Deal 2. If it's
     * attacking, deal 4 instead.* », et le même lecteur sert les filtres de cible que la grammaire
     * écrivait déjà (`filter:namedConditions:is_attacker`).
     */
    case Attacker = 'is_attacker';

    /**
     * <a id="defenseur-est-le-jumeau"></a>
     * **466.2.c.3 / 323.2** — « *The attacker and defender gain the Attacker or Defender
     * designation now…* » : la MÊME phrase que {@see self::Attacker}, lue de l'autre côté.
     *
     * Le SEPTIÈME état, et le seul dont l'entrée n'ait rien coûté : la 323.2 pose les deux
     * marqueurs au même pas, `Showdown::DEFENDER` existe depuis la task-06, et la grammaire écrit
     * déjà `is_defender` dans le même champ que son jumeau
     * ({@see \App\Plugin\Riftbound\Ast\Grammar\TargetPhraseParser}). Ce qui manquait était un
     * `case`.
     *
     * Il entre parce que trois cartes le DEMANDENT : `Wielder of Water` (ogn-055-298, « *While I'm
     * attacking or defending alone…* », l'exemple que la 364.3.a cite mot pour mot),
     * `Wuju Bladesman` (ogs-019-024) et `Forbidding Waste` (unl-210-219).
     */
    case Defender = 'is_defender';

    /**
     * **185.1 — « *Your **token** units have [Tank]* »** (`Lillia, Protector of Dreams`, task-145).
     *
     * ```
     * 185.1.   "Token" is an intrinsic category of Game Objects, in the same way "card" is.
     * 185.1.a. Token Game Objects cannot lose their token nature …
     * ```
     *
     * Le HUITIÈME, et le seul qui ne soit pas un ÉTAT : c'est une catégorie intrinsèque, stockée
     * sur l'instance depuis le schéma 1.28 (`CardInstance::$isToken`, `readonly` par la 185.1.a).
     * Il entre ici plutôt que dans un vocabulaire à lui pour la raison qui y a fait entrer
     * `is_attacker` : ce qu'une population sait exiger est ce qu'une cible sait exiger, et une
     * seule liste sert les deux. Il n'est lu que sur un objet du Board et ne relance aucune couche.
     */
    case Token = 'is_token';

    /**
     * <a id="blessee-est-un-etat-lu"></a>
     * **142.2 / 143.3.a — « *kill all **damaged** enemy units here* »** (`Warwick, Hunter`,
     * task-154).
     * ```
     * 142.2.   Damage is a value tracked per-Unit.
     * 143.3.a. When spells, abilities, or other game effects deal damage, Units mark that damage on
     *          them temporarily.
     * ```
     * Le NEUVIÈME, et il tient le `#binaire-des-deux-cotes` par une lecture et non par un champ de
     * plus : le plateau STOCKE déjà les dégâts marqués (`CardInstance::damage()`), et « *damaged* »
     * est exactement « en porte-t-il au moins un ? ». Ce n'est PAS l'historique du tour
     * (`has_been_dealt_damage_this_turn`, la question d'`Affectionate Poro`) : une unité soignée
     * (419) après avoir été touchée n'est plus « damaged », et c'est ce que la carte lit. Aucune
     * couche de la 479 ne recalcule des dégâts, donc la lecture ne relance pas la 478.
     */
    case Damaged = 'is_damaged';

    /**
     * <a id="chosen-champion"></a>
     * **103.3.a.3 — « *your Chosen Champion* »** (`Hallowed Tomb`, task-159) : un STATUT posé au
     * montage (`CardInstance` `#chosen-champion`, schéma 1.66) et non un état du plateau, lu ici
     * parce que la question est la même — « cette candidate le porte-t-elle ? » — et qu'il survit au
     * changement de zone, ce qu'une désignation dans le Trash demande.
     */
    case ChosenChampion = 'is_chosen_champion';

    /**
     * <a id="attache-ou-detache"></a>
     * **718 / 718.1 — « *an ATTACHED Equipment* », « *a DETACHED Equipment* »** (`Grandmaster at
     * Arms`, task-170) : l'état d'Attachement de la candidate. Le corpus écrit le premier en
     * `namedConditions: ["is_attached"]` et le second en `lacksNamedConditions` ; la valeur
     * `is_detached` n'est donc jamais lue d'un artefact — c'est le compilateur qui la pose
     * (`RiftboundEffectCompiler` `#attacher-un-equipment-decrit`).
     */
    case Attached = 'is_attached';

    case Detached = 'is_detached';

    /** La règle qui fonde cet état comme critère de désignation. */
    public function rule(): string
    {
        return match ($this) {
            self::Stunned => '423.1.a',
            self::Exhausted => '414.1',
            self::Ready => '415.2',
            self::Buffed => '704',
            self::Empowered => '441.2',
            self::Attacker, self::Defender => '464.2.c.3',
            self::Token => '185.1',
            self::Damaged => '142.2',
            self::ChosenChampion => '103.2.a.3',
            self::Attached, self::Detached => '718.1',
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
            // 416.1.a — « *rotate the card 90 degrees OPPOSITE of Exhausting* » : les deux états
            // sont les deux orientations d'une même carte (`#ready-est-lexhausted-lu-a-lenvers`).
            self::Ready => !$instance->isExhausted(),
            // 704 / 427.1 — le compteur est POSÉ sur l'objet, donc la question est « en porte-t-il
            // un ? » et jamais « combien » : la 427.1.b.2 borne le nombre à un.
            self::Buffed => $instance->isBuffed(),
            // 442.2 — l'état est BORNÉ au Board, et `CardInstance::moveTo()` le retire en
            // franchissant la ligne : lire le champ suffit, il ne survit à aucune sortie.
            self::Empowered => $instance->isEmpowered(),
            // 323.2 — la désignation est un marqueur que le Cleanup repose ; la lire est la
            // lecture que `LayersResolver` fait déjà pour `[Assault]` (807.1.d.1).
            self::Attacker => in_array(Showdown::ATTACKER, $instance->statusMarkers(), true),
            // 323.2 — le jumeau du dessus, posé par le même pas (`#defenseur-est-le-jumeau`).
            self::Defender => in_array(Showdown::DEFENDER, $instance->statusMarkers(), true),
            self::Token => $instance->isToken,
            // 142.2 / 143.3.a — des dégâts MARQUÉS, lus tels que le plateau les porte.
            self::Damaged => $instance->damage() > 0,
            self::ChosenChampion => $instance->isChosenChampion,
            // 718 / 718.1 — le lien est porté par l'attaché (`Boardgame::attachedTo()`), lu tel quel.
            self::Attached => $instance->attachedToInstanceId() !== null,
            self::Detached => $instance->attachedToInstanceId() === null,
        };
    }
}
