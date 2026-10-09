# ADR 0060 — Schéma Boardgame 1.43 — deux droits de plus retirés par un EFFET (`activeEffects[].permission`)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°2 de la task-100, confirmé par Raulnet le 2026-09-07 (option A)
**Task** : `docs/tasks/task-100-les-droits-retires-seconde-moitie.md`

## Contexte

```
054.1. Cards that forbid actions or effects, as a broad method of determination, supersede cards
       that allow or permit that same action or effect.
425.1. Countering is the act of negating the execution, activation, or otherwise playing of a card
       or ability by a player.
757.   Some Game Effects declare that a Game Object can't be chosen by a certain set of spells and
       abilities. Those effects designate the Game Object as Untargetable.
758.   Untargetable Game Objects are not legal targets for the indicated spells and abilities.
```

`RestrictedPermission` — la valeur d'`activeEffects[].permission`, écrite par la task-76 (schéma
1.36) — n'avait **qu'une** valeur, `move`. Les **7 nœuds** `modifier: {operation:
restrict_permission}` du corpus en écrivent sept identifiants ; six restaient refusés par leur nom
(`modifier:permission:{id}`), chacun demandant un lecteur que rien n'avait écrit.

La task-89 (les passives qui retirent un droit) et la task-100 (leur seconde moitié) ont écrit ces
lecteurs pour la source **passive**. Deux des six identifiants d'effet disent alors *exactement* ce
qu'une passive déjà lue dit : `chosen_by_enemy_spells` (`Twilight Shroud`, ven-031-166, « *this
turn* ») et `be_countered` (`Decree of Rage`, ven-015-166).

## Décision

`RestrictedPermission` gagne **`chosen_by_enemy_spells`** (758) et **`be_countered`** (425.1). Le
schéma `Boardgame` passe de **1.42 à 1.43** — une valeur de plus dans un champ existant monte la
version comme une clef de plus (ADR 0023, 0027, 0029, 0033), et c'est la première fois que ce
champ-là le fait.

Un payload 1.42 se lit « ***tout droit retiré par un effet est un Move*** », ce qui est la lecture
**EXACTE** et non un défaut : le compilateur refusait les six autres `permissionId` par leur nom,
donc aucun plateau antérieur ne pouvait en porter un autre.

L'**option B** — les deux cartes en réserve — est écartée pour une raison mesurée : les deux
lecteurs existent déjà, et il ne manquait que la valeur.

## Une question, deux sources — et un seul `forbid()`

`chosen_by_enemy_spells` est le premier droit que le corpus écrit **des deux côtés** : en passive
(`Ruin Runner`, 757, relue de l'artefact à chaque question) et en effet à durée (317.2.c, stockée
dans le snapshot). Les deux énumérations restent **séparées** — `PassivePermission`
`#pas-restrictedpermission` : l'une est stockée et relue par un `from()` qui lève, l'autre ne l'est
pas, et les fusionner aurait échangé une propriété contre rien.

Ce qui est unifié est la **question** : `PermissionRestrictions::forbid()` consulte les deux sources
(la table `PassivePermission::asEffect()` dit lesquelles se recouvrent), donc
`RiftboundTargetView::admits()` n'a **pas une ligne de plus** et un défaut de lecture ne peut pas
naître d'un côté seulement. C'est `#jamais-deux-listes` posé sur un prédicat.

Au même commit, `ActiveEffect::$permission` gagne son **lecteur unique**
(`PermissionRestrictions::forbiddenByEffect()`) : trois sites l'interrogent désormais — le Standard
Move (144), le ciblage (757) et le contre (425) —, et trois `foreach` identiques auraient divergé au
premier champ ajouté à `ActiveEffect`.

## Conséquences

- **la relecture LÈVE toujours sur une valeur inconnue** (`RestrictedPermission::from()`), la stance
  de la 1.36 : un droit qu'un moteur plus récent sait retirer ne doit pas se relire comme aucun
  droit retiré ;
- **`Decree of Rage` devient jouable et sa protection n'est OBSERVABLE dans aucune partie**, ce qui
  est nommé plutôt que promis : la grammaire écrit son « *can't be countered* » comme un pas de sa
  **résolution**, donc l'effet ne se pose qu'une fois le sort résolu — à ce moment l'item a quitté
  la Chain (359.3.d) et plus personne ne peut le contrer. Ce qui le rendrait réel est une lecture
  **statique** du texte à la finalisation, qu'aucun site n'a. Le lecteur est écrit parce que le
  droit existe et qu'un plateau peut le porter ;
- **les quatre autres `permissionId` gardent leur refus par leur nom** : `play_cards` et
  `play_spells` retirent un droit à un **JOUEUR**, or un `ActiveEffect` vit sur un objet — ce qui
  les débloquerait est un état par siège, à cadrer avec `Tianna Crownguard` ;
  `activate_this_ability` (×2) demande un lecteur d'activation.
