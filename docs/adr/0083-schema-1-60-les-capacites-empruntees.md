# ADR 0083 — Schéma 1.60 — les capacités EMPRUNTÉES (477.2)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-23
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°7 de la task-149, option A, confirmé d'avance le 2026-09-23 — « a partout »)
**Task** : `docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md`

## Contexte

```
477.2.a.  This layer deals with non-Copy effects that grant, remove, or replace the abilities or
          rules text of Game Objects.
359.3.f.1 Some information used by abilities is referenced from the source of those abilities …
          words like "here," "my," or "its."
401.1.    Add a Pending Item to the chain representing the Ability that is … Activated.
```

`Heimerdinger, Inventor` (ogn-111-298) : « *I have all [Exhaust] abilities of all friendly legends,
units, and gear.* » La seule carte du corpus à cette forme, refusée sous
`static:operation:grant_ability_pool`. Une capacité empruntée demande deux choses que rien ne
portait : l'ÉNUMÉRATION (les activées des amis dont le coût porte `[Exhaust]`) et l'ADRESSE de
l'item — un `ChainItem` de capacité se recompilait depuis la carte de SA source
(`ChainItem::effectAddress()`), or la source est Heimerdinger et le texte celui d'un autre.

## Décision

**⚖️ n°7 (option A).** `ChainItem` gagne **`borrowedCardId`** — la carte du TEXTE, absente quand le
texte est celui de la source — et `Boardgame::SCHEMA_VERSION` passe de **1.59 à 1.60**.

| Ce qui change | Où |
|---|---|
| la passive se lit comme une POPULATION de prêteurs, relue à chaque offre | `BorrowedAbilitiesShape`, `RiftboundEffectCompiler::lendersOf()` |
| l'offre énumère les activées `[Exhaust]` des amis du Board et de la Legend Zone, la source exceptée | `RiftboundActivations` `#emprunter` |
| l'identifiant gagne un segment : `activate:{instance}:borrowed:{cardId}:{index}` | `RiftboundTurnActions` `#emprunte` |
| l'item garde la SOURCE pour instance (elle s'épuise, « *me* » la désigne) et lit son effet à l'adresse du texte | `ChainItem` `#la-capacite-empruntee`, `#ladresse` |
| le coût, la reprise et le paiement relisent la capacité dans la liste du texte | `RiftboundActivations::pendingOn()`, `RiftboundActivationCostChoice`, `RiftboundPlayableCards` |

**Seules les capacités IMPRIMÉES sont prêtées** : un emprunteur n'en prête aucune, ce qui ferme la
boucle de deux emprunteurs face à face. Un `[Add]` emprunté reste un `[Add]` (429.2) et se résout à
sa finalisation par le même chemin que celui de sa carte.

**L'option B — nommer la carte et ne rien écrire — est écartée** : un deck de mesure la joue
(`Viktor Champion Deck`).

## Ce qu'un payload 1.59 signifie

**« *Aucune capacité n'est empruntée.* »** C'est la lecture **EXACTE** et non un défaut : le
compilateur refusait la passive, donc aucun moteur 1.59 n'a posé d'item emprunté. La clef est
**ABSENTE** quand le texte est celui de la source, et la relecture **LÈVE** sur une valeur qui n'est
pas une chaîne non vide — la FORME, jamais l'appartenance au corpus, que `Game/` ne lit pas (§7.3).

## Conséquences

- `Heimerdinger, Inventor` entre ;
- le navigateur ne compose pas encore l'identifiant emprunté : `gestures` porte `borrowedCardId`, et
  la porte est une remontée consignée (`src/Plugin/Riftbound/.agent/plateau.md#emprunter-au-navigateur`) ;
- la citation « 472.2.a » de la grammaire est corrigée en 477.2.a (`CardAst.schema.json`,
  `StaticAbilityParser`) — un `$comment` et un commentaire, sans montée du schéma CardAst.

## Origine

Rédigé pour la task-149, ⚖️ n°7 (option A), confirmé d'avance par Raulnet le 2026-09-23.
