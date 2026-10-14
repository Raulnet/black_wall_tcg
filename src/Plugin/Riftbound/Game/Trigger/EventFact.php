<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

use App\Plugin\Riftbound\Game\Chain\ChainItemKind;
use App\Plugin\Riftbound\Game\Play\ShownOffNote;

/**
 * **La CHARGE UTILE d'un fait** — ce qu'un événement porte en plus de « quoi, à qui, à quoi »
 * ({@see EmittedEvent}), et le vocabulaire FERMÉ de ce qu'il a le droit de porter (task-98).
 *
 * <a id="pourquoi-un-vocabulaire"></a>
 * ## Pourquoi une table clefée et non six champs (⚖️ n°1 de la task-98, option A)
 *
 * Six champs nullables sur `EmittedEvent` auraient posé **cinq `null`** sur chaque fait du registre
 * du tour (schéma 1.35) et rouvert le constructeur au septième. Une table clefée par cet enum dit la
 * même chose sans écrire ce que personne n'a mesuré : **une clef ABSENTE dit « non mesuré »**, jamais
 * `0` ni `false` — la stance du `paidWith` de la 357.2 et du `detail` de la 423.1.a
 * (`.agent/routing.md`, « une ABSENCE et un VIDE ne disent pas la même chose »).
 *
 * La différence est observable sur `excess_damage` : un Conquer **sans Combat** (471.1, une unité
 * qui entre sur un lieu vide) n'assigne aucun dégât, donc la clef est absente — et « *if you
 * assigned 3 or more excess damage* » ne part pas. Un Combat où l'assignation a été exacte porte
 * la clef à **`0`**, qui est un fait : on a mesuré, et il n'y avait pas d'excédent.
 *
 * <a id="six-clefs"></a>
 * ## Les six clefs, leur règle et leur type
 *
 * | Clef | Type | Règle | Ce qu'elle dit |
 * |---|---|---|---|
 * | `cause_kind` | `ChainItemKind` | 355.9.a.2 | l'item de la Chain qui a produit le fait était un **sort** ou une **capacité** |
 * | `energy_spent` | `int` | 356.7 / 445.1 | l'Energy réellement retirée du Rune Pool pour cet item |
 * | `excess_damage` | `int` | 467.2.c.4 | ce que l'assignation a mis **au-delà** du létal |
 * | `after_attack` | `bool` | 466.2.c | le siège du fait portait la désignation **Attaquant** |
 * | `open_battlefield` | `bool` | 170.11.c | le Battlefield était **inoccupé et non contrôlé** |
 * | `mighty_participants` | `int` | 708 | combien de participants sont **Mighty** (Might ≥ 5) |
 *
 * **Aucune n'est un cumul sur le tour.** `energy_spent` est celui de CE play (« *if you spent 4 or
 * more* » parle du sort qui vient d'être joué), l'excédent est celui du Conquer qui déclenche. Un
 * cumul demanderait le registre du tour (1.35) et n'a **aucun occupant** au corpus — nommé, pas
 * écrit ({@see \App\Plugin\Riftbound\Service\GameSetup\ComparisonConditionShape} `#la-portee`).
 */
enum EventFact: string
{
    /** 355.9.a.2 — « *"Spell" and "ability" refer to objects on the Chain* ». */
    case CauseKind = 'cause_kind';

    /** 356.7 / 445.1 — l'Energy du Total Cost effectivement retirée du pool. */
    case EnergySpent = 'energy_spent';

    /** 467.2.c.4 — le reliquat au-delà du minimum létal. */
    case ExcessDamage = 'excess_damage';

    /** 466.2.c — la désignation Attaquant, lue au moment du fait. */
    case AfterAttack = 'after_attack';

    /** 170.11.c — « *unoccupied and uncontrolled* ». */
    case OpenBattlefield = 'open_battlefield';

    /** 170.11.b / 190.2.b (task-214) — « *uncontrolled* » : personne ne contrôlait le lieu avant le Conquer. */
    case WasUncontrolled = 'was_uncontrolled';

    /** 708 — « *A Unit "is Mighty" as long as its Might is 5 or greater* ». */
    case MightyParticipants = 'mighty_participants';

    /**
     * <a id="additional-cost-paid"></a>
     * **356.4.f.1 — « *An optional additional cost was "paid" if the player made the DECISION to
     * pay it* »**, et c'est pourquoi c'est un booléen et non un montant.
     *
     * La règle écrit la phrase suivante en toutes lettres : « *It doesn't matter how much the
     * player actually paid.* » Un nombre serait donc faux deux fois — une remise de la 356.4.f peut
     * ramener le coût à zéro sans que la décision cesse d'avoir été prise, et un coût NON standard
     * (357.2) ne se chiffre pas du tout.
     *
     * **Elle est ABSENTE quand la carte n'écrit AUCUN coût additionnel optionnel**, et `false`
     * quand elle en écrit un que le contrôleur a décliné — deux réponses différentes, la stance
     * d'{@see EventFacts} `#absente`.
     */
    case AdditionalCostPaid = 'additional_cost_paid';

    /**
     * <a id="stunned"></a>
     * **424.1.a / 359.3.e.13 — l'objet tué était-il Stunned ?** (schéma 1.57, task-148,
     * [ADR 0080](../../../../../docs/adr/0080-schema-1-57-letat-lu-au-moment-du-fait.md))
     *
     * `CardInstance::moveTo()` remet `stunned` à zéro au changement de zone (124.1), et le
     * détecteur regarde APRÈS le Cleanup : « *When you kill a stunned enemy unit* » (`Solari
     * Shrine`) répondait donc `false` par construction. Le site unique du Kill la pose AVANT le
     * déplacement, la stance du « *would* » de la 422.4 — un instantané de l'état au moment du fait.
     *
     * **Posée `true` quand l'objet était Stunned, ABSENTE sinon** : un `false` écrit sur chaque mort
     * serait une mesure que personne ne lit, et l'absence dit exactement « pas Stunned » ici parce
     * que le seul écrivain est le Kill, qui regarde toujours.
     */
    case Stunned = 'stunned';

    /**
     * <a id="dou-part-le-move"></a>
     * **421.1 — « *Moving is the act of a Game Object moving between TWO Locations* »**, la
     * première des deux : la Location QUITTÉE, `base:{siège}` ou `battlefield:{rang}` (task-154,
     * schéma 1.63). Posée par `StandardMove::complete()` AVANT le déplacement — une fois l'unité
     * arrivée, rien sur le plateau ne dit plus d'où elle venait — et relue par un « *When a unit
     * moves FROM here* » (`Back-Alley Bar`) ou « *from my location* » (`Stealthy Pursuer`).
     * La destination n'y est pas : elle se lit sur le plateau, où l'unité EST.
     */
    case MovedFrom = 'moved_from';

    /**
     * <a id="buffed"></a>
     * **702.2.a / 705 / 359.3.f.3 — l'objet tué était-il Buffed ?** (schéma 1.65, task-157,
     * [ADR 0096](../../../../../docs/adr/0096-schema-1-65-letat-buffe-lu-au-moment-du-fait.md))
     *
     * La 705 retire tous les Buffs d'une unité qui quitte le jeu, et le détecteur regarde APRÈS le
     * Cleanup : « *When a buffed friendly unit dies* » (`Vanguard Helm`) répondait donc `false` par
     * construction. La 359.3.f.3 dit que l'information d'une déclenchée se lit « *when the trigger
     * condition is fulfilled* » — au moment de la mort. Le jumeau exact de `#stunned` : posée `true`
     * par le site unique du Kill AVANT le déplacement, ABSENTE sinon.
     */
    case Buffed = 'buffed';

    /**
     * <a id="le-lieu-du-choix"></a>
     * **355.8 / 383.1 — la Location de l'objet CHOISI au moment du choix** (schéma 1.66, task-159,
     * `The Dreaming Tree`), `base:{siège}` ou `battlefield:{rang}`, ABSENTE pour un objet hors du
     * Board. Posée par `ChainProcess::finalize()` sur chaque `chosen`, et c'est elle qui rend
     * lisible « *a friendly unit HERE … for the first time each turn* » sur un fait PASSÉ : l'unité
     * a pu bouger depuis, le registre garde où elle était quand on l'a choisie.
     */
    case ChosenAt = 'chosen_at';

    /**
     * <a id="la-capacite-dune-unite"></a>
     * **355.6 / 141 — l'item qui a CHOISI est-il la capacité d'une UNITÉ ?** (schéma 1.74, task-170,
     * `Prodigal Explorer` : « *… with spells or UNIT abilities* »). `cause_kind` dit `ability` sans
     * dire de quel objet ; la source d'une capacité peut quitter le Board avant qu'on relise le
     * registre, donc la sorte se note au moment du choix. Posée `true` par `ChainProcess::finalize()`
     * sur chaque `chosen` d'une capacité dont la source est une unité, ABSENTE sinon — la stance de
     * `#stunned`.
     */
    case CauseUnit = 'cause_unit';

    /**
     * <a id="la-note-de-depart"></a>
     * **808.1.d.3 / 710 — la Might COURANTE de l'unité au moment où elle quitte le Board** (schéma
     * 1.69, task-165, [ADR 0100](../../../../../docs/adr/0100-schema-1-69-la-note-prise-au-depart.md)).
     *
     * « *Before the card is moved to the Trash, note its location, its attributes, and any other
     * details related to the effect of its triggered ability* » : hors du Board la Might vaut
     * l'imprimée (711), et la 359.3.e.12 la rend indéfinie — « *If I was [Mighty]* » (`Unsung Hero`)
     * ne se relit donc que sur la note. Posée par {@see \App\Plugin\Riftbound\Game\Action\DepartureNote},
     * le seul écrivain, sur toute UNITÉ qui meurt ; ABSENTE pour ce qui n'est pas une unité.
     */
    case Might = 'might';

    /**
     * **808.1.d.3 / 740.2.a — l'unité était-elle SEULE à sa Location au moment de partir ?** (schéma
     * 1.69, task-165) — « *If I died alone* » (`Lonely Poro`). Le jumeau de `#stunned` : posée `true`
     * par la note de départ AVANT le déplacement, ABSENTE sinon.
     */
    case Alone = 'alone';

    /**
     * <a id="joue-depuis-la-face-cachee"></a>
     * **811.1.d.2 / 811.1.d.5 — le Battlefield où un PERMANENT joué depuis sa face cachée était caché**
     * (schéma 1.70, task-175) : posé sur le `card_played` d'un permanent dont l'item venait d'une Facedown
     * Zone, ABSENT sinon. Sa déclenchée de pose (« *a play effect of a hidden permanent* ») le porte, et
     * ses choix s'y bornent (`ChainItem::hiddenAt()`).
     */
    case HiddenAt = 'hidden_at';

    /**
     * **377.2.a — la capacité activée qui a résolu appartenait à un GEAR** (task-171, schéma 1.75) :
     * `true` sur un `ability_activated` dont la source est un gear à la résolution, ABSENT sinon.
     * Noté par l'émetteur parce que le qualifier ne lit que le fait (`EventQualifier::OfGear`).
     */
    case OfGear = 'of_gear';

    /**
     * <a id="la-ou-le-fait-est-arrive"></a>
     * **383.4.a / 424.1 — la Location de l'OBJET du fait au moment du fait** (schéma 1.79, task-181,
     * `Vex, Mocking` : « *When you [Stun] an enemy unit at a battlefield, you may move me to THAT
     * battlefield* »), `base:{siège}` ou `battlefield:{rang}`, ABSENTE pour un fait qui ne la pose pas.
     * Posée par le site unique du Stun (`Stun::perform()`), et c'est elle qui rend « *that battlefield* »
     * exact quand l'unité étourdie meurt ou bouge avant la résolution : le lieu du fait n'est pas
     * celui où l'objet se trouve ENSUITE. Lue par `EffectExecutor` `#avec-lobjet-du-fait`.
     */
    case At = 'at';

    /**
     * <a id="le-cout-de-base"></a>
     * **206.1 — l'Energy du coût de BASE de la capacité activée qui a résolu** (schéma 1.91, task-205,
     * [ADR 0131](../../../../../docs/adr/0131-schema-1-91-le-cout-de-base-d-une-capacite-activee.md)).
     *
     * ```
     * 206.1. Effects that need to determine an ability's cost for any purpose use its base cost,
     *        ignoring any alterations to that base cost unless otherwise specified.
     * ```
     *
     * « *When you play a unit, gear, or ACTIVATED ABILITY with Energy cost [7] or more* » (`Curator of the
     * Sands`, l'exemple même de la 206.1) : une capacité n'est pas une carte, rien du corpus ne la chiffre
     * une fois sur la Chain, et une remise (« *costs [1] less for each point …* ») change ce qui est PAYÉ,
     * jamais la base. Posée par `PlayCard::activate()` sur l'item, à partir de l'imprimé de la capacité
     * (`RiftboundActivation` `#le-cout-de-base`), et recopiée sur le fait `ability_activated` qu'il crie
     * à sa résolution (377.2.a). ABSENTE sur tout autre fait.
     */
    case BaseEnergyCost = 'base_energy_cost';

    /**
     * <a id="la-taille-de-lacte"></a>
     * **414.1 — le nombre de cartes de l'ACTE de pioche, posé sur son DERNIER cri** (schéma 1.98, task-218).
     *
     * ```
     * 414.1. Drawing a card takes a single card from a zone and adds it to the player's Hand.
     * ```
     *
     * La pioche crie par carte (`GameEvent::Draw` `#un-cri-par-carte`) ; « *When you draw 1 or more cards* »
     * (`Zero Point Inflection`) compte l'ACTE — un « *Draw 2* » est un acte de deux cartes. Le dernier cri de
     * l'acte porte sa taille, et lui seul : une écoute par acte part sur ce cri-là, une fois, et « *9 or more
     * OTHER cards* » se compte hors de ces cartes-là (383.2.a.1). **Et l'acte d'ÉPUISEMENT** (task-232, 144.3.c / 370.1.a.2,
     * `Exhaust` `#un-acte`) : le dernier cri `unit_exhausted` d'une Game Action porte le nombre d'objets que le siège qui agit
     * y a épuisés, absent quand un autre siège a agi (`Exhaust` `#le-siege-qui-agit`). ABSENTE sur tout autre cri et tout
     * autre fait.
     */
    case ActSize = 'act_size';

    /**
     * <a id="le-montant-de-la-reduction"></a>
     * **479.4 — de combien un effet a réduit la Might de l'unité** (schéma 1.101, task-223) : le montant de l'effet
     * arithmétique négatif posé (`GameEvent::MightReduced` `#une-might-reduite`), au moins 1. « *by 1 or more* »
     * (`Ahri, Confident`) le compare. ABSENTE sur tout autre fait.
     */
    case ReducedBy = 'reduced_by';

    /**
     * <a id="lobjet-montre"></a>
     * **832.1.c.2 / 832.1.d.1 — ce que l'étape 2 a MONTRÉ** (schéma 1.102, task-224) : la décision de `[Show Off]`
     * et la NOTE de chaque objet montré ({@see \App\Plugin\Riftbound\Game\Play\ShownOffNote}), clefées par le
     * rang de l'instance (832.2), encodées en JSON parce qu'une charge utile ne porte que des scalaires.
     *
     * **DEUX lecteurs, UN fait** — la stance d'`#additional-cost-paid` : l'effet du sort relit l'item à sa
     * résolution, la déclenchée de pose (« *When you play me, if you showed off a card* ») ne le peut plus (337.2),
     * donc le cri `card_played` porte la même clef. **ABSENTE quand la carte n'a pas `[Show Off]`**, `false` quand
     * le contrôleur n'a rien montré : deux réponses, et seule la seconde se compte.
     */
    case ShownOff = 'shown_off';

    /**
     * <a id="la-taxe-payee"></a>
     * **204.4.b — le Move de ce fait a PAYÉ le coût appliqué de cette Location** (task-229, schéma 1.105, `Gravity
     * Field`), `battlefield:{rang}`, ABSENTE pour un Move qui n'a rien payé. Posée par `StandardMove::complete()`, et
     * c'est ce que le déclencheur du Move emporte sur la Chain (`EventFacts` `#voyage`) : un Move qu'il instruit vers
     * ce même Battlefield est couvert par ce paiement — « *one or more units* », un seul « *must pay* » par cause
     * (`StandardMove` `#un-paiement-par-cause`).
     */
    case AppliedCostPaid = 'applied_cost_paid';

    /**
     * <a id="lobjet-du-cout-paye"></a>
     * **355.10.c / 357.2 — l'objet qu'un coût additionnel du play a DÉSIGNÉ en se payant** (schéma 1.106, task-230,
     * `Spirit of the Forge` : « *… equal to the Energy cost of the gear you returned* »), son `instanceId`. Dérivé par
     * `ChainItem::playFacts()` de la clef `paid_designation` de l'item (`ChainItem` `#lobjet-du-cout`) et porté par le
     * cri `card_played` : la déclenchée de pose est un AUTRE item, qui ne relit que la charge utile de son cri
     * (`#lobjet-montre`, 337.2), et le relit comme son propre objet de coût (`ChainItem::paidDesignation()`).
     * ABSENTE quand le play n'a rien désigné pour payer.
     */
    case PaidDesignation = 'paid_designation';

    /** `#lobjet-montre` — une table `{rang: note}` non vide, chaque note lisible. */
    private static function readsAsShownOffNotes(string $value): bool
    {
        $notes = json_decode($value, true);

        if (!is_array($notes) || $notes === []) {
            return false;
        }

        try {
            foreach ($notes as $rank => $note) {
                if (!is_int($rank) && !ctype_digit((string) $rank)) {
                    return false;
                }

                ShownOffNote::fromArray($note);
            }
        } catch (\UnexpectedValueException) {
            return false;
        }

        return true;
    }

    /** Le numéro de règle qui fonde cette clef — cité par le journal et par un refus. */
    public function rule(): string
    {
        return match ($this) {
            self::CauseKind => '355.9.a.2',
            self::EnergySpent => '445.1',
            self::ExcessDamage => '467.2.c.4',
            self::AfterAttack => '466.2.c',
            self::OpenBattlefield => '170.11.c',
            self::WasUncontrolled => '170.11.b',
            self::MightyParticipants => '708',
            self::AdditionalCostPaid => '356.4.f.1',
            self::Stunned => '424.1.a',
            self::MovedFrom => '421.1',
            self::Buffed => '705',
            self::ChosenAt => '355.8',
            self::CauseUnit => '355.6',
            self::Might => '710',
            self::Alone => '740.2.a',
            self::HiddenAt => '811.1.d.2',
            self::OfGear => '377.2.a',
            self::At => '383.4.a',
            self::BaseEnergyCost => '206.1',
            self::ActSize => '414.1',
            self::ReducedBy => '479.4',
            self::ShownOff => '832.1.d.1',
            self::AppliedCostPaid => '204.4.b',
            self::PaidDesignation => '355.10.c',
        };
    }

    /**
     * **Cette valeur est-elle du type que la clef déclare ?** — le garde du vocabulaire fermé,
     * posé à l'écriture comme à la relecture ({@see EventFacts}).
     *
     * Un `bool` n'est PAS accepté là où un entier est attendu et réciproquement : PHP les convertit
     * en silence, et un `excess_damage: true` se relirait `1` sans que rien ne le dise.
     */
    public function accepts(mixed $value): bool
    {
        return match ($this) {
            self::CauseKind => is_string($value) && ChainItemKind::tryFrom($value) !== null,
            self::EnergySpent, self::ExcessDamage, self::MightyParticipants, self::BaseEnergyCost => is_int($value) && $value >= 0,
            self::Might => is_int($value),
            self::ActSize, self::ReducedBy => is_int($value) && $value >= 1,
            self::AfterAttack, self::OpenBattlefield, self::WasUncontrolled, self::AdditionalCostPaid, self::Stunned, self::Buffed,
            self::Alone, self::CauseUnit, self::OfGear => is_bool($value),
            // 197 — une Location : une Base (107.1.b) ou un Battlefield (107.2.b), par son rang.
            self::MovedFrom, self::ChosenAt, self::At => is_string($value) && preg_match('/^(base|battlefield):\d+$/', $value) === 1,
            // 832.1.d.1 — `false` (rien de montré), ou les notes clefées par rang, relues sans perte.
            self::ShownOff => $value === false || (is_string($value) && self::readsAsShownOffNotes($value)),
            // 811.1.d.2 — un Battlefield, jamais une Base : une carte ne se cache qu'à un Battlefield.
            self::HiddenAt, self::AppliedCostPaid => is_string($value) && preg_match('/^battlefield:\d+$/', $value) === 1,
            // 355.10.c — un objet, par son identifiant d'instance.
            self::PaidDesignation => is_string($value) && $value !== '',
        };
    }
}
