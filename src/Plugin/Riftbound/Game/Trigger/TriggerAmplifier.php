<?php

declare(strict_types=1);

namespace App\Plugin\Riftbound\Game\Trigger;

/**
 * **« *Your [Deathknell] effects trigger an additional time* »** (383.1) — ce qu'une passive AJOUTE
 * au compte des départs, et rien d'autre.
 *
 * ```
 * 383.1.    A Triggered Ability will trigger once for each time its condition is met.
 * 383.3.d.  If a player has multiple Abilities triggering at the same time, the player that
 *           controls the Abilities selects the order to place them on the Chain.
 * 808.1.c.  [Deathknell] is functionally short for "When I die, [Effect]."
 * 808.1.d.  The Trigger for this and similar effects that trigger on their source's death is the
 *           Permanent being Killed and sent to the Trash.
 * 471.1/2.  [Conquer et Hold, à un Battlefield NOMMÉ]
 * 359.3.f.1 "here" refers to the location of the source.
 * 363.      Passive Abilities are Abilities that apply as long as their source is on the board.
 * ```
 *
 * <a id="une-copie-et-pas-une-resolution"></a>
 * ## Ce que l'amplificateur produit est un `PendingTrigger` de PLUS (⚖️ n°2, option A)
 *
 * La 383.1 compte des **départs** — « *once for each time its condition is met* » —, donc « une
 * fois de plus » est une seconde capacité partie, placée sur la Chain comme la première et
 * ordonnée avec elle (383.3.d). L'autre lecture possible — résoudre l'item deux fois — est fausse
 * par la règle : la 383.3.d ordonne des **ITEMS**, pas des résolutions, et deux résolutions d'un
 * même item ne pourraient pas être séparées par une réponse de l'adversaire.
 *
 * <a id="rien-nest-stocke"></a>
 * **Rien n'est stocké** : la copie est un item de plus dans `pendingTriggers` (schéma 1.24, déjà
 * porté), et l'amplificateur lui-même se **relit** de l'artefact à chaque détection (363, la
 * stance de `PassiveGrant` `#rien-nest-stocke`). **Aucun schéma ne monte.**
 *
 * <a id="deux-criteres-une-regle-chacun"></a>
 * ## Deux critères, et chacun cite SA règle
 *
 * | Ce que la carte imprime | Ce que le détecteur vérifie | Règle |
 * |---|---|---|
 * | « *Your [Deathknell] effects…* » (`Karthus, Eternal`) | le fait est un `permanent_killed` qui nomme **la source de la capacité amplifiée** | 808.1.c/d — « *effects that trigger on their source's death* » |
 * | « *Your hold effects for holding **here**…* » (`Blue Sentinel`) | le `held` a été crié **à la Location de l'amplificateur** | 471.2 + 359.3.f.1 |
 * | « *Your conquer effects for conquering **here**…* » (`Red Brambleback`) | idem pour un `conquered` | 471.1 + 359.3.f.1 |
 *
 * Le « *Your* » est commun aux trois et se lit sur le **contrôleur de la capacité amplifiée**
 * (740.1.a) : une capacité amie peut partir d'un fait que l'adversaire a produit.
 */
final readonly class TriggerAmplifier
{
    /**
     * @param GameEvent $event            le fait dont les capacités sont amplifiées
     * @param bool      $atSourceLocation 359.3.f.1 — « *here* » : le fait doit avoir eu lieu à la
     *                                    Location de l'amplificateur
     * @param bool      $onTheDeadObject  808.1.d — la capacité amplifiée doit être celle de l'objet
     *                                    QUE le fait nomme, ce qui est la définition d'un
     *                                    `[Deathknell]` (808.1.c)
     * @param int       $additionalTimes  383.1 — combien de départs de PLUS, toujours ≥ 1
     */
    public function __construct(
        public GameEvent $event,
        public bool $atSourceLocation,
        public bool $onTheDeadObject,
        public int $additionalTimes,
    ) {
        if ($additionalTimes < 1) {
            // 383.1 — « *an additional time* » ajoute un départ ; zéro n'amplifie rien et serait
            // un amplificateur que rien ne distingue de son absence.
            throw new \LogicException('Rule 383.1: an amplifier adds at least one firing.');
        }
    }
}
