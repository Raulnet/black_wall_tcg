# ADR 0077 — Schéma 1.54 — un droit retiré à un JOUEUR, pour le tour (054.1)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-145, option A, confirmé d'avance le 2026-09-22 — « a partout »)
**Task** : `docs/tasks/task-145-brynhir-draven-shakedown-volibear-defy-mask-of-foresight-reinforce-et-spirits-refuge.md`

## Contexte

```
054.1. Cards that forbid actions or effects, as a broad method of determination, supersede cards
       that allow or permit that same action or effect.
353.   The Process of Play
317.2.c. Insert "3d. All 'this turn' effects expire simultaneously."
```

**Trois textes du corpus retirent un droit à un JOUEUR, et non à un objet** :

- `Brynhir Thundersong` (ogn-026-298) — « *When you play me, opponents can't play cards this
  turn.* » ;
- `Lilting Lullaby` (unl-190-219) — « *Counter a spell. Its controller can't play spells this turn.* » ;
- et deux `activate_this_ability` (ogn-068-298, ven-125-166, unl-160-219, unl-026-219), qui
  retirent un droit sur UNE capacité.

La task-76 avait posé le droit retiré sur un OBJET — `ActiveEffect::$permission`, schéma 1.36
([ADR 0049](0049-schema-1-36-la-permission-retiree.md)), trois valeurs lues depuis la task-100
(`move`, `chosen_by_enemy_spells`, `be_countered`) — et nommé le reste : « *`play_cards`,
`play_spells` … retirent un droit à un JOUEUR, or un `ActiveEffect` vit sur un objet* ». Il
manquait un **porteur**.

## Décision

**⚖️ n°1 (option A) — le joueur porte ses droits retirés.** `Boardgame::SCHEMA_VERSION` passe de
**1.53 à 1.54**, et `Player` gagne `restrictions` : une liste sans doublon d'entrées
`{permission, duration}`, `permission` dans le vocabulaire fermé `PlayerRestriction` :

| Valeur | Ce qu'elle interdit | Règle |
|---|---|---|
| `play_cards` | toute carte, de toute zone | 054.1, 353 |
| `play_spells` | un SORT ; une unité ou un gear reste jouable | 054.1, 353 |

La seule durée est `this_turn` : l'entrée est vidée à la **317.2.c**, au même pas que les
`ActiveEffect` « *this turn* », les capacités retardées à fenêtre de tour et le Stun.

**Le lecteur est UNIQUE** — `Player::forbiddenToPlay()` — et deux sites le consultent : l'offre
de la main (`RiftboundPlayableCards::among()`, la cascade commune à la main, à la Champion Zone,
au Trash et à la face cachée ; verdict `play_forbidden`, couche `restricted`) et le refus doublé
de `PlayCard::begin()` (une liste peut être contournée, une règle non).

**L'option B — un `ActiveEffect` posé sur la LEGEND du joueur — est refusée** : une Legend n'est
pas le joueur (107.4.d), et un effet « sur un objet » que rien ne calcule dans une couche mentirait
sur sa nature.

## Ce qu'un payload 1.53 signifie

**« *Aucun joueur n'est interdit de rien.* »** C'est la lecture **EXACTE** et non un défaut : le
compilateur refusait `modifier:permission:play_cards` et `modifier:permission:play_spells` par leur
nom, donc aucune carte ne pouvait poser un tel droit, et `Player::fromArray()` ne connaissait aucune
clef qui le porte.

## Ce qui NE monte PAS avec elle

**`activate_this_ability` garde son refus par son nom** : il retire un droit sur UNE capacité
(399), c'est-à-dire un troisième porteur — ni l'objet, ni le joueur.

**La clef est ABSENTE quand la liste est vide**, ce qui garde un snapshot sans ces cartes byte
pour byte identique à un payload 1.53 ; et la relecture **LÈVE** sur un droit inconnu
(`PlayerRestriction::from()`) comme sur une durée autre que `this_turn`.

## Conséquences

- `PlayerRestrictionInstruction` pose le droit — sur les ADVERSAIRES du contrôleur de la résolution
  (`all_opponents`, 740.1.a) ou sur le CONTRÔLEUR de l'objet qu'un pas antérieur a désigné
  (`controller_of_binding`, 189) —, traité par son TYPE dans `EffectExecutor::perform()` ;
- `UnplayableReason` gagne `play_forbidden` (couche `restricted`, règle 054.1) ;
- le refus doublé emploie le code existant `action_not_offered` : aucun `RefusalCode` de plus, et
  la vue n'a rien à traduire de neuf.

## Origine

Rédigé pour la task-145, ⚖️ n°1 (option A), confirmé d'avance par Raulnet le 2026-09-22.
