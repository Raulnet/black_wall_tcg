# ADR 0112 — Schéma 1.78 — le regard avant de révéler

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : cadrage de la task-189 — « *Un schéma probable (la marque de reprise) — un numéro, un ADR* » ;
⚖️ n°1 tranché en A par Raulnet le 2026-10-06 (deux `Void Hatchling` = deux regards successifs)
**Task** : `docs/tasks/task-189-void-hatchling-regarder-avant-de-reveler.md`

## Contexte

```
369.1.     A Replacement Effect can usually be identified by the presence of the terms "as," "would," or "instead."
370.1.b.   When a Replacement Effect applies, it replaces the qualifying event with one or more Game Actions or
           events, or the qualifying instruction with another instruction.
370.1.c.   Replacement Effects are applied before any qualifying event has actually occurred.
370.2.     A Replacement Effect can only be applied once to an event …
372.1.     If it is a player being acted on, that player decides the order the Replacement Effects will apply.
424.1.a.2. Cards remain in the zone they are being Revealed from.
436.1.     Predicting a card is the act of looking at a single card from the top of the Main Deck and choosing
           whether or not to Recycle it.
```

`Void Hatchling` (« *If you would reveal cards from a deck, look at the top card first. You may recycle it. Then
reveal those cards.* ») remplace l'événement « révéler depuis un deck » par le même événement précédé d'un regard.
Le regard est une QUESTION posée en pleine résolution, au contrôleur, AVANT que les cartes révélées soient lues
— donc la résolution s'arrête, et la reprise doit savoir, à ce rang, quels regards ont déjà eu lieu : la 370.2
interdit d'en refaire un, et deux sources en font deux. Aucun champ du plateau ne le dit : la question de la 436.1
(l'arrêt `predict`) se pose et se referme sans rien laisser.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.77 à 1.78**, un seul numéro pour la task :

- **les clefs d'item `look:{rang}:{source}`** (`LookBeforeReveal` `#les-marques`) — la question du regard de
  cette source à ce rang : `looking` tant qu'elle est ouverte, puis `kept` ou `recycled:{instance}` ;
- **la clef d'item `look:{rang}`** — `revealed` : la révélation a eu lieu, aucun regard ne la précédera plus.

Elles ne sont écrites que là où un regard a eu lieu : une partie sans `Void Hatchling` n'en porte aucune, et ses
payloads sont identiques à ceux d'un 1.77.

Un payload 1.77 se lit « ***aucun regard n'a précédé une révélation*** », lecture EXACTE : le compilateur refusait
`replacement:reveal`, donc aucune source ne pouvait en demander un. La relecture **LÈVE** sur une valeur qui n'est
pas une chaîne.

L'arrêt du regard est l'arrêt `predict` existant (`SuspensionStage::Predict`) et non une valeur neuve : ce qui le
distingue d'une prédiction est la marque `looking` du rang, lue en premier par l'énumérateur et par la réponse.

## Conséquences

- **Un passage obligé** (`RevealFromDeck` `#le-passage-oblige`) : toute révélation depuis un deck traverse la même
  fonction, qui demande la source dont le regard doit précéder (`#regarder-dabord`) et LÈVE si un site révèle sans
  l'avoir demandé. Le sixième site, le jour où il s'écrit, est couvert sans y penser.
- **Deux sources, deux regards** dans l'ordre du balayage du Board : elles ont le même contrôleur (« *If YOU would
  reveal* »), donc la 372.1 ne pose aucune question d'ordre observable.
- Le regard d'un lot déjà REGARDÉ (« *look at the top N … you may reveal one from among them* », 424.1.a.2) porte
  sur sa première carte ; une carte recyclée reste « *among them* », et le lot se relit comme le préfixe restant
  plus les cartes recyclées par le regard (`LookBeforeReveal` `#le-lot-regarde`) — rien de plus n'est stocké.
