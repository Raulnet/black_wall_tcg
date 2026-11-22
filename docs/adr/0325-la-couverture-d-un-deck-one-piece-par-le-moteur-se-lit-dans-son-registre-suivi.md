# ADR 0325 — La couverture d'un deck One Piece par le moteur se lit dans son registre suivi

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la fiche E3/2.8, dans la contrainte du brief (« *n'écris rien sous `Game/`* ») et de l'[ADR 0250](0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md) — à confirmer par Raulnet
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md`

## Contexte

La mesure 5 de la fiche demande l'état que le registre du moteur donne à chaque carte du deck, « lu par la lecture
statique existante du moteur (`onepiece:engine:coverage`), sans la réécrire ». Cette lecture est `StaticCoverage`, une
classe de `Game/` marquée `#[Draft]` : aucune classe hors de `Game/` ne peut la nommer (`DraftGuardTest`).

## Décision

`Kpi/OnePieceEngineCoverageKpi` lit la **sortie suivie** de cette lecture, `resources/engine-coverage/one_piece.json`,
comme un fichier de données, carte par carte, sans nommer aucune classe du Draft ; une carte que le registre ne porte
pas est listée (`not_in_ledger`), le fichier absent rend « non mesuré ».

## Conséquences

- Le garde du Draft reste vert, et l'analyse ne dépend d'aucune classe que le Draft peut réécrire ou jeter.
- Le couplage est un **format de fichier** : si le moteur change la forme de son registre, le KPI rend des cartes
  `not_in_ledger` plutôt que de lever ; le garde `make onepiece-engine-coverage ARGS=--check` dit quand le fichier
  n'est plus ce que le moteur produit.
- Le registre ne couvre que les listes de `Resources/Decks/` : une carte d'un deck construit ailleurs n'a pas d'état
  (`limits.md#moteur-hors-listes`).

## Corps

La fiche, mot pour mot : « **Couverture du deck par le moteur** : pour chaque carte du deck, l'état que le registre du
moteur lui donne (jouable en entier, partielle, non exécutée, sans effet) et le manque nommé ; le compte par état. Lu
par la lecture statique existante du moteur (`onepiece:engine:coverage`), sans la réécrire. »

## Origine

`src/Plugin/OnePieceCardGame/document/deck-analyse/kpi-engine-coverage.md#source`.
