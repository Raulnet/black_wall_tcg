# ADR 0128 — CardAst 2.176 — la zone d'où une carte remisée est jouée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-201 (VEN, les neuf Battlefields et la fin du Set), sans ⚖️ — chaque pièce suit une règle lue ; un seul numéro de schéma pour la task, le schéma d'état inchangé (1.89).
**Task** : `docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md`

## Contexte

```
419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
829.1.b. "You may play this from your trash for its flow cost. Then banish it."
356.4.a. Discounts may be applied by the card being played or by any other card or effect.
```

`Stargazer` (ven-098-166) — « *Spells with [Flow] you play FROM YOUR TRASH cost [2] less, to a minimum of [1].* » La
task-197 l'a laissée refusée sous `static:cost_modifier:filter:hasKeywordIds` en nommant la vraie raison : la
grammaire PERDAIT l'origine. `TargetPhraseParser` lisait bien la relative « *you play from your trash* » dans la
`zone` du sujet, mais `StaticAbilityParser` ne recopiait que son `filter` dans le `cost_modifier` — l'artefact disait
alors « *Spells with [Flow] you play* », c'est-à-dire PLUS que la carte (un sort à `[Flow]` joué depuis la main aurait
été remisé). La task-201 écrit le filtre par mot-clef porté pour `Mystic Vortex` (« *cards with [Reaction]* ») et
`Stargazer` à la fois — la même ligne de refus, une seule écriture — et l'écrire sans l'origine aurait fait entrer
`Stargazer` FAUSSE.

## Décision

**CardAst 2.176** : `CostModifierNode.appliesToZone` (optionnel, un `ZoneRefNode`) — la zone d'où la carte remisée
est JOUÉE (419.1.a), recopiée de la `zone` du sujet quand il en nomme une. Absent partout ailleurs : **un seul
artefact change** (`ven-098-166`), `make ast-report` identique.

Le moteur la lit en `PlayOriginRequirement::FromTrash` (« *you play from your trash* » : le Trash du joueur qui
joue), relue au site du coût comme l'origine de la task-118 ; toute autre zone refuse par son nom
(`static:cost_modifier:appliesToZone:{zone}`).

**Schéma d'état inchangé (1.89)** : les neuf Battlefields et `Stargazer` n'ajoutent rien au plateau — une remise, un
surcoût, une porte gardée, un « *ignore [Deflect]* » et un `[Add]` par siège se relisent tous du corpus et du plateau
courant (`CostModifier` `#derive-jamais-stocke`).

## Conséquences

- `Stargazer` entre VRAIE : un sort à `[Flow]` IMPRIMÉ joué depuis le Trash (829.1.b) ; un `[Flow]` ACCORDÉ (`Kennen,
  Storm of Shuriken`) n'est pas compté — moins que la carte, nommé dans la task.
- Un `cost_modifier` dont le sujet nomme une autre zone, ou qui aurait déjà une origine par sa condition, refuse par
  son nom plutôt que d'en lire une.
