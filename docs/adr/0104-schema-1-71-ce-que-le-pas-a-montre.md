# ADR 0104 — Schéma 1.71 — ce que le pas a montré, et le « * » d'un tour inséré

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-30
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°11 de la task-177 tranché en **B** le 2026-09-30 (« *une surimpression alimentée par le snapshot du pas, `state.shownThisStep` projeté en `shown`* »), avec les onze autres recommandations de la T0
**Task** : `docs/tasks/task-177-l-etat-des-unites-et-ce-que-la-partie-ne-montre-pas.md`

## Contexte

```
424.1.a.3.  The state of being Revealed lasts for the duration specified by the game effect that applied
            the state; if there is no duration specified and the state was caused by a Reveal action as
            instructed by a spell or ability, it lasts until the resolution of that spell or ability finishes.
108.6.c.    Represents cards that have been removed from play in a more difficult-to-recover way, or a
            temporary space to hold cards while effects are being processed.
738.        … The "*" denotes that a turn is an Additional Turn.
```

Une révélation et un aller-retour par le Bannissement se produisent PENDANT un pas : l'état écrit à la fin
du pas ne les garde pas, donc aucun écran ne pouvait les montrer. Deux voies étaient ouvertes (T0 de la
task-177) : (A) les consigner au journal comme faits de résolution, (B) une surimpression éphémère.

A écrivait des événements dans `session_decisions`, la seconde structure que refusent la doctrine « une
décision n'est pas un événement » (`.agent/database.md`) et §12.12 du design (« il n'y a pas d'`events[]` —
la structure unique est la suite des pas ») ; le replay, qui relit des snapshots, ne l'aurait pas rejouée.

Le relevé de la T0 affirmait aussi que le « * » de la 738 se DÉRIVE de `turnQueue`. C'est faux, et
l'implémentation l'a trouvé : pendant le tour où `Time Warp` est joué la file vaut `[A*, B]`, et pendant le
premier de deux tours insérés elle vaut aussi `[A*, B]`. Le fait doit être stocké.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.70 à 1.71**, deux clefs, toutes deux ABSENTES dans le cas courant :

- **`shownThisStep`** — la liste de ce que le pas qui a écrit ce payload a MONTRÉ : `{kind: reveal|banish,
  seat, cards[{instanceId, cardId}]}`, noté par `Boardgame::emit()` (le seul site d'émission du moteur) sur
  les événements `Reveal` et `Banish`. Deux champs en mémoire et non un : ce que CE pas note et sérialise,
  ce que le payload relu avait noté. Relire un état ne reporte jamais le fait au pas suivant, et aucun site
  n'a à « vider » quoi que ce soit. La projection le sert en `shown`, public et identique aux deux sièges
  (424.1 « *to all players* », 108.6.e) ;
- **`additionalTurn`** — `true` quand le tour COURANT est un tour supplémentaire, posé par
  `advanceToNextTurn()` quand le tour est tiré d'une file d'au moins deux éléments (le dernier est toujours
  le tour régulier repoussé). La projection le sert en `turn.additional`, avec `turn.queue` dérivé de
  `turnQueue`.

Un payload 1.70 se lit « ***ce pas n'a rien montré, ce tour est régulier*** ». La première lecture est
EXACTE (rien ne lisait ce fait) ; la seconde est INEXACTE pendant un tour inséré, et c'est la seule lecture
inexacte de la table des versions — elle ne touche que l'écran, aucune règle ne lisant le « * ». La relecture
**LÈVE** sur une sorte inconnue, un siège hors de la partie, une carte sans identifiant.

**Le Game Log de UX §69** (« *Card X resolved* », RECOMMANDÉ par le design) pourrait se nourrir du MÊME
champ du pas, sans une ligne dans `session_decisions` : c'est la forme licite de l'option A, le jour où il
sera écrit, et elle ne demande pas l'ADR que A demandait.

## Conséquences

- La doctrine « une décision n'est pas un événement » ne bouge pas : rien de ceci n'entre dans
  `session_decisions`.
- Aucune décision CPU ne lit ces clefs : la couverture et la mesure Lux/Garen sont inchangées.
- Les huit autres champs que la task-177 sert (`printedMight`, `mightCauses`, `buffs`, `damage` à la Base,
  `prevent`, `conditions`, `banishment`, le geste `move` grisé) sont des PROJECTIONS dérivées et ne montent
  aucun schéma.
