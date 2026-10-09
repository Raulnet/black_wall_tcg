# ADR 0107 — Schéma 1.73 — le contrôle borné par la source et la capacité accordée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-01
**Statut** : acceptée
**Décideur** : Raulnet pour le contrôle borné d'`Akshan, Mischievous` (⚖️ n°2 de la task-167, tranché en A : « *une `EffectDuration` liée à une instance source, schéma si `ActiveEffect` ne porte pas la source* ») ; cadrage de la task-169 pour la capacité accordée (« *un schéma possible : la capacité accordée pour le tour de Relentless Pursuit* »), la forme tranchée par l'implémentation et nommée comme écart au cadrage
**Task** : `docs/tasks/task-169-zaun-punk-deathgrip-rally-the-troops-et-les-sept-suivantes-de-sfd.md`

## Contexte

```
477.1.a.   This layer deals with effects that grant, remove, or replace inherent traits of Game Objects. Name Super Type Type Tags Controller Cost Domain
390.5.b.   If the Delayed Linked Ability references the source of the abilities, its window will be as long as the source is in an appropriate zone.
477.2.a.   [Ability-Altering Effects] — effects that use the words "give", "have", or "has" to describe keywords and abilities.
323.7.     Recall … all Permanents and Runes in Bases other than their controller's.
```

`Akshan, Mischievous` : « *move an enemy gear to your base. You control it until I leave the board. If it's an
Equipment, attach it to me.* » Le contrôle est un TRAIT (477.1.a), et sa fenêtre est celle de la SOURCE (390.5.b) :
rien ne le redérive une fois Akshan parti — il faut savoir QUI contrôlait avant. `ActiveEffect` porte déjà
`sourceInstanceId` ; il lui manquait une opération et une durée.

`Relentless Pursuit` : « *This turn, that unit has "When I conquer, you may move me to my base"* ». Une capacité
DÉCLENCHÉE, écrite entre guillemets, accordée à l'objet pour le tour. `ActiveEffect` ne savait accorder qu'un
mot-clef (`grant_keyword`) ; la capacité, elle, est un texte que l'item doit pouvoir relire à la résolution, avec
pour source l'objet qui l'A (le « *me* », et l'arrêt du « *you may* » clefé par l'instance de l'item, 419.3).

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.72 à 1.73**, un seul numéro pour les deux formes :

- **`gain_control` / `while_source_on_board`** — une opération de la couche Trait et une durée. L'exécuteur
  écrit le contrôle sur l'objet (`CardInstance::setController()`, que tout le moteur lit) et pose l'effet, dont
  `amount` est le siège qui contrôlait AVANT. Le Cleanup (323.3, `Cleanup` `#rendre-le-controle`) retire l'effet
  dont la source n'est plus sur le Board et rend le contrôle ; la 323.7 rappelle ensuite l'objet s'il est dans
  une Base qui n'est pas celle de son contrôleur. Une source déjà partie à la résolution ne prend rien.
- **`grant_ability`** — une opération de la couche Ability, `amount` à `0`, adressée par deux clefs ABSENTES
  ailleurs : `grantedCardId` (la carte dont l'effet accorde) et `grantedIndex` (le rang du pas qui accorde dans
  l'effet de cette carte). Le détecteur écoute la capacité comme une capacité de l'objet ; l'item porte la
  **section `granted`** (`AbilitySection`), le rang, et `borrowedCardId` (le texte relu) — la forme de la
  capacité empruntée de la 149, donc tous les sites qui recompilent par `borrowedCardId ?? cardId` la relisent
  sans changer. Un déclenchement en attente gagne `borrowedCardId`, ABSENT ailleurs.

Un payload 1.72 se lit « ***aucun contrôle borné, aucune capacité accordée*** », lecture EXACTE : le compilateur
refusait `move:to:base:owner:controller` et `modifier:operation:grant_ability`. La relecture **LÈVE** sur une
opération, une durée ou une section inconnues.

## Conséquences

- Le contrôle reste un état de l'objet et non une couche recalculée : la couche Trait n'en porte que la
  fenêtre. Un second changement de contrôle posé par-dessus rendrait, au départ de la source, le siège noté au
  premier — aucune carte du corpus ne pose les deux.
- Seul l'effet d'une CARTE (un sort) adresse une capacité accordée : un pas de capacité qui en accorderait une
  refuse sa compilation (`grant_ability:in_ability`), aucun n'existe au corpus.
- Une capacité accordée autre que déclenchée garde son refus par son nom (`grant_ability:activated`, `Dominus`).
- La vue de l'ordre des déclenchements imprime `granted[N]` comme elle imprime `rules_text[N]` : aucun JS.
