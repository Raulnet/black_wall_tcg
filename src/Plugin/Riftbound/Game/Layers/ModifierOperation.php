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

    /** La sous-couche de la 477.3.e qui la porte, ou la couche elle-même quand il n'y en a pas. */
    public function rule(): string
    {
        return match ($this) {
            self::Increase => '477.3.e.1',
            self::Decrease => '477.3.e.2',
            self::GrantKeyword => '477.2',
        };
    }

    /** La couche à laquelle cette opération appartient — la garde de cohérence d'`ActiveEffect`. */
    public function layer(): EffectLayer
    {
        return match ($this) {
            self::Increase, self::Decrease => EffectLayer::Arithmetic,
            self::GrantKeyword => EffectLayer::Ability,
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
            self::GrantKeyword => throw new \LogicException(
                'Rule 477.2: granting a keyword is not arithmetic — it has no signed amount.',
            ),
        };
    }
}
