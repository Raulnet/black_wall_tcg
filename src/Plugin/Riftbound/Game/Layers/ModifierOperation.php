<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Layers;

/**
 * **477.3.e — le sens d'un effet arithmétique**, et l'ordre dans lequel les deux s'appliquent.
 *
 * ```
 * 477.3.e.   This layer applies arithmetic in the following way.
 * 477.3.e.1. 1. Increases
 * 477.3.e.1.a. Positive values, or increases, to Might are applied first.
 * 477.3.e.2. 2. Decreases
 * 477.3.e.2.a. Negative values, or decreases, to Might are applied last.
 * ```
 *
 * <a id="pas-un-signe"></a>
 * ## Deux `case` et pas un entier signé, parce que la règle en fait deux SOUS-COUCHES
 *
 * Ranger « +2 » et « -2 » dans un seul entier signé donnerait le même total aujourd'hui et
 * perdrait ce que la 477.3.e dit : les hausses forment une sous-couche qui s'applique **entière**
 * avant les baisses. La distinction est invisible tant qu'aucun effet ne porte de limitation
 * (477.3.b, sans producteur — `LayersResolver` `#snapshotting`) et devient l'ordre de calcul dès
 * qu'un « *to a min of 1* » entre : appliquer -4 avant +2 sur une unité à 3 Might ne rend pas le
 * même nombre.
 *
 * **La 477.3.c interdit l'autre confusion** — « *Players cannot increase a numeric attribute by a
 * negative amount. If an effect would instruct a player to do so, they increase it by 0 instead.* »
 * Un montant est donc toujours positif ou nul (`EffectStep` `#coherence` le refuse négatif), et
 * c'est cette énumération, jamais son signe, qui dit dans quel sens il va.
 *
 * <a id="pas-que-l-arithmetique"></a>
 * ## Une TROISIÈME opération depuis la tranche 4, et elle n'a pas de sous-couche
 *
 * `grant_keyword` (477.2) est l'opération de la couche **Ability**, pas une troisième sous-couche
 * de la 477.3.e : elle n'ajoute ni ne retranche un nombre, elle donne un mot-clef dont la valeur
 * X sera *ensuite* sommée par l'Arithmetic (807.2). C'est pour ça qu'`applyTo()` **lève** devant
 * elle plutôt que de rendre un entier — un signe ici serait une réponse à une question qu'on ne
 * lui pose pas, et le seul appelant (`ActiveEffect::signedAmount()`) est déjà filtré par la couche
 * (`LayersResolver` `#arithmetique`).
 *
 * L'énumération porte les deux couches parce que `ActiveEffect` porte les deux : une seconde
 * énumération obligerait ce dernier à un champ nullable de plus, dont la moitié serait toujours
 * vide — et `EffectLayer` dit déjà laquelle des deux est en jeu.
 *
 * @see ActiveEffect   ce qui la porte
 * @see LayersResolver l'ordre dans lequel il les lit (`#ability`, `#arithmetique`)
 */
enum ModifierOperation: string
{
    /** 477.3.e.1 — appliquée en premier, avec toutes les autres hausses. */
    case Increase = 'increase';

    /** 477.3.e.2 — appliquée en dernier, avec toutes les autres baisses. */
    case Decrease = 'decrease';

    /**
     * **477.2.b** — « *Effects that use the words "give", "have", or "has" to describe keywords and
     * abilities are Ability-Altering Effects.* »
     *
     * Elle est la seule des trois à porter un **mot-clef** à côté de son montant, et
     * `ActiveEffect` `#coherence` refuse les deux moitiés séparées.
     */
    case GrantKeyword = 'grant_keyword';

    /**
     * <a id="restreindre"></a>
     * **La TROISIÈME sorte d'effet actif, et la seule qui RETIRE un droit** — « *They can't move it
     * this turn* » (144, {@see RestrictedPermission} `#le-miroir-du-ganking`).
     *
     * Elle vit sur la couche **Ability** avec `grant_keyword`, et pour la raison que la 477.2.b
     * donne : ce que la carte change n'est pas un nombre mais ce que l'objet **peut faire**. La
     * différence avec sa voisine est le sens — l'une accorde une permission, l'autre en retire une
     * — et c'est pourquoi `ActiveEffect` `#coherence` refuse un `keyword` et une `permission` sur
     * le même effet : ils décriraient deux choses sous une seule.
     *
     * **Elle n'a AUCUN montant** : une permission n'est pas une grandeur, donc son `amount` vaut
     * `0` comme celui d'un mot-clef redondant (810.2), et pour la même raison exactement.
     */
    case RestrictPermission = 'restrict_permission';

    /**
     * **477.1.a.1** — « *A unit's Might becomes 4 this turn* » : la Might est POSÉE à ce nombre dans
     * la couche Trait, puis les couches 2 et 3 la modifient (task-149, schéma 1.59). L'identifiant
     * est celui que la grammaire écrit (`set_trait`).
     */
    case SetTrait = 'set_trait';

    /**
     * <a id="prevent"></a>
     * **437.2 / 437.3 — un Prevent Value suivi sur une unité** (task-151, schéma 1.62, ADR 0093) :
     * `amount` est la valeur RESTANTE, décrémentée par les dégâts qu'elle absorbe
     * ({@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention}) ; à zéro l'effet est retiré
     * (437.3.a). Ce n'est pas une couche de la 477 : comme la restriction (144), l'effet est porté
     * par un `ActiveEffect` pour sa DURÉE (317.2.c) et lu là où les dégâts se marquent.
     */
    case Prevent = 'prevent';

    /**
     * <a id="double-damage"></a>
     * **369.1 / 370.1.b / 465.2.c.5 — « *Double all damage that would be dealt to it this turn* »**
     * (`Lotus Trap`, task-193, schéma 1.85, ADR 0121) : un Replacement de dégâts suivi sur l'unité pour sa
     * DURÉE (317.2.c), le jumeau multiplicatif du Prevent — lu au même site
     * ({@see \App\Plugin\Riftbound\Game\Damage\DamagePrevention} `#doubler`), jamais consommé. `amount`
     * vaut 0 : la règle ne chiffre rien, elle double.
     */
    case DoubleDamage = 'double_damage';

    /**
     * <a id="gain-control"></a>
     * **477.1.a / 390.5.b — « *You control it until I leave the board* »** (`Akshan, Mischievous`,
     * task-169, schéma 1.73) : le Controller est un TRAIT (477.1.a), et cet effet le tient tant que sa
     * SOURCE est sur le Board. Le contrôle lui-même est écrit sur l'objet au moment de l'application
     * (`CardInstance::setController()`, que tout le moteur lit) ; l'effet ne porte que ce qu'il faut
     * pour le RENDRE — `amount` est le siège qui contrôlait avant, rendu par le Cleanup quand la
     * source a quitté le Board ({@see \App\Plugin\Riftbound\Game\Cleanup\Cleanup} `#rendre-le-controle`).
     */
    case GainControl = 'gain_control';

    /**
     * <a id="grant-ability"></a>
     * **477.2.a — « *that unit has "When I conquer, …"* »** (`Relentless Pursuit`, task-169, schéma
     * 1.73) : une capacité ÉCRITE entre guillemets accordée à l'objet pour sa durée. L'effet ne porte
     * aucun montant (`0`) ; ce qu'il accorde est adressé par `ActiveEffect::$grantedCardId` et
     * `$grantedIndex`, et le détecteur de déclenchements l'écoute comme une capacité de l'objet
     * ({@see \App\Plugin\Riftbound\Game\Chain\AbilitySection} `#accordee`).
     */
    case GrantAbility = 'grant_ability';

    /** La sous-couche de la 477.3.e qui la porte, ou la couche elle-même quand il n'y en a pas. */
    public function rule(): string
    {
        return match ($this) {
            self::Increase => '477.3.e.1',
            self::Decrease => '477.3.e.2',
            self::GrantKeyword => '477.2',
            // 144 — ce que la restriction retire est la liste du Standard Move, pas une couche de
            // la 477 : elle est portée par un `ActiveEffect` pour sa DURÉE (317.2.c), et lue là où
            // la liste se construit.
            self::RestrictPermission => '144',
            self::SetTrait => '477.1.a.1',
            self::Prevent => '437.3',
            self::DoubleDamage => '370.1.b',
            self::GainControl => '477.1.a',
            self::GrantAbility => '477.2.a',
        };
    }

    /** La couche à laquelle cette opération appartient — la garde de cohérence d'`ActiveEffect`. */
    public function layer(): EffectLayer
    {
        return match ($this) {
            self::Increase, self::Decrease => EffectLayer::Arithmetic,
            // 437 — `#prevent` : rangé avec la restriction, hors des couches qui calculent.
            self::GrantKeyword, self::RestrictPermission, self::Prevent, self::GrantAbility,
            self::DoubleDamage => EffectLayer::Ability,
            self::SetTrait, self::GainControl => EffectLayer::Trait,
        };
    }

    /**
     * Le montant tel qu'il s'ajoute à la Might — un entier signé, dérivé et jamais stocké.
     *
     * Elle **lève** pour `grant_keyword` (`#pas-que-l-arithmetique`) : accorder un mot-clef n'est
     * pas une arithmétique, et le demander est du code moteur qui s'est trompé de couche.
     */
    public function applyTo(int $amount): int
    {
        return match ($this) {
            self::Increase => $amount,
            self::Decrease => -$amount,
            self::GrantKeyword, self::RestrictPermission, self::SetTrait, self::Prevent, self::GainControl,
            self::GrantAbility, self::DoubleDamage => throw new \LogicException(
                'Rule 477.2: granting, restricting or setting is not arithmetic — it has no signed amount.',
            ),
        };
    }
}
