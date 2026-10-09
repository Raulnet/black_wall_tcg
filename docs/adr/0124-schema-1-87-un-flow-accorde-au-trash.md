# ADR 0124 — Schéma 1.87 et CardAst 2.173 — un `[Flow]` accordé au Trash, les cartes brûlées notées

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-198 (plan 30, VEN rangs 99 à 113), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de schéma d'état et un seul de CardAst pour la task.
**Task** : `docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md`

## Contexte

```
829.1.b.   "You may play this from your trash for its flow cost. Then banish it."
829.1.c.   Flow is formatted "Flow [Cost]".
829.1.c.1. This is an alternative cost, replacing the base cost of the card, paid during finalization of
           playing the card.
124.1.     Whenever a Game Object changes zones to or from a Non-Board Zone, all Temporary Modifications of all
           kinds cease to be tracked on it in all capacities.
440.1.     Burning is the act of putting cards from the top of a player's Main Deck into their trash.
387.1.     Reflexive Triggers … "When you do X, do Y" …
```

`Kennen, Storm of Shuriken` (ven-113-166, ×2) — « *When I conquer, give a spell in your trash [Flow] equal to its
cost this turn.* » La grammaire perdait « *equal to its cost* » sans trace (`ModifierGrantParser` ne lisait le coût
d'un mot-clef accordé que pour `[Repeat]` et `[Accelerate]`), et le moteur refusait l'accord (`grant_keyword:flow`) :
aucune famille de mot-clef accordé ne vivait hors du Board, et le Cleanup retire tout effet actif d'un objet absent
du Board.

`Forgotten Relic` (ven-108-166) — « *[Burn 1]. When you burn a unit this way, do this: Give a friendly unit +[M] equal
to the burned card's Might this turn.* » Le Reflexive Trigger (387.1) est conditionné par ce que le Burn de CETTE
résolution a brûlé : rien ne notait quelles cartes un Burn avait mises au Trash.

## Décision

**CardAst 2.173** : `ModifierEffectNode.grantedCost` est écrit pour `grantedKeywordId: flow` (829.1.c) comme pour
`repeat` / `accelerate` — la `ReferenceNode` du « *its cost* », qui nomme l'objet accordé. Deux artefacts changent
(`ven-113-166`, `ven-113a-166`) ; aucun champ ne s'ajoute.

**Schéma d'état 1.87**, un seul numéro pour la task :

- **le mot-clef d'effet actif `flow`** — la septième famille de `GrantableKeywords`, `AlternateCostKeyword`
  (`#la-septieme-famille`). L'effet vit sur une carte du TRASH : le Cleanup le garde tant qu'elle y est (la 124.1 ne
  le fait cesser que quand elle en sort), « *this turn* » le fait tomber à la 317.2.c. Le coût n'est pas stocké :
  « *equal to its cost* » est le coût IMPRIMÉ, relu par l'offre (`RiftboundPlayableCards` `#un-flow-accorde`) ; la
  carte jouée ainsi est un jeu « pour son Flow » (`AlternatePlayCost::Flow`), donc bannie en quittant la Chain
  (829.1.b).
- **la clef d'item `burned:{rang}`** — la liste des instances qu'un Burn a brûlées à ce rang (`ChainItem`
  `#les-cartes-brulees`), relue par le Reflexive Trigger qui choisit sa branche par le TYPE de la carte
  (`ReflexiveTriggerInstruction` `#le-type-du-brule`) ; la Might imprimée de la carte (711) voyage sur la charge
  utile de l'item Pending (`EventFact::Might`).

Un payload 1.86 se lit « ***aucun [Flow] accordé, aucune carte brûlée notée*** », lecture EXACTE : le compilateur
refusait les deux cartes. La relecture **LÈVE** sur un mot-clef inconnu (`GrantableKeywords::from()`) et sur une note
qui n'est pas une liste d'instances.

## Conséquences

- Un `[Flow]` accordé à une carte qui quitte le Trash puis y revient dans le même tour serait retiré au premier
  Cleanup où elle n'y est pas — un `instanceId` survit à un changement de zone dans ce moteur (`Cleanup`
  `#effets-tombes`) ; aucune carte du corpus ne le produit.
- Les autres pièces de la task (l'origine « *from trashes* », le coût obligatoire qui désigne une carte d'un Trash,
  la Might courante qui choisit une instruction, « *something here* », la défausse désignée par chaque siège,
  l'échange de Locations avec un désigné) ne montent aucun schéma : tout se relit de l'état stocké ou du corpus.
