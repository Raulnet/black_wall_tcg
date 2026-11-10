# ADR 0172 — `Scenario.schema.json` 2 — la position gelée et la bande de référence

**Date** : 2026-11-10
**Statut** : acceptée
**Décideur** : Raulnet (ADR 0169, ⚖️ E3-9 et E3-4) — rédigé par l'agent de la 1.18
**Task** : `docs/tasks/phase-3/E3-evaluateur/1.18-scenario-schema-json-v2-from-state-et-bande-de-reference.md`

## Contexte

Un scénario `formatVersion` 1 part de deux positions : `from_start` (deux decks en base et des tirages déclarés) ou
`from_snapshot` (une session et un rang). La seconde **cite une session et un rang que `make db` efface** (⚖️ E3-9,
ADR 0169) : une position de milieu de partie ne survit pas à une reconstruction de la base, et elle ne s'écrit pas à
la main depuis l'écran.

Q17 (ADR 0169) demande des **positions de référence** — huit à douze, tirées de parties jouées par Raulnet contre le
CPU, **classées à la main dans une bande** de pertinence puis **relues par une seconde personne** ; l'écart de plus
d'un point sur une même position tranche l'échelle 0-10 contre 0-5 (⚖️ n°8). Cette lecture humaine n'avait aucune
place dans le format. Enfin ⚖️ E3-4 fait du temps atteint un fait **déclaré**, « *par une action de session, ou
l'option d'un scénario* » : le format n'avait pas cette option.

## Décision

**`Scenario.schema.json` passe en `formatVersion` 2**, en une montée, qui ajoute quatre choses — toutes optionnelles
sauf la position, et toutes refusées sous `formatVersion` 1 (une condition `allOf` de la racine) :

- **une troisième position, `from_state`** : `{state, seat, source}`. `state` est le payload de `Boardgame::toArray()`
  tel quel, avec sa `schemaVersion` — le seul objet OUVERT du format, son contrat étant celui de `Boardgame`. `seat`
  est le siège dont la position a été gelée. `source` (`{session, rank, frozen_at}`, `session` entier ou texte) est
  une **provenance**, jamais une référence relue : c'est l'état écrit dans le fichier qui se monte ;
- **`reference_band`** : `{band, reader, read_at, second_reader?: {name, band, read_at}}`, `band` une valeur de
  `PertinenceBand` (task 1.9). Le second relecteur ne peut pas être le premier (Q17 : la relecture différée par la même
  personne n'en tient pas lieu) ; absent, le test d'accord est en attente ;
- **`clock`** : `{time_reached_at_turn, acting_seat}`, le temps atteint déclaré par le scénario (⚖️ E3-4), lu en
  `ModeClock::timeReachedAt()` ;
- **`draft`** : un gabarit gelé dont les champs requis sont encore « à écrire » — il se lit et se valide, il ne se
  joue pas.

**Un v1 se relit exactement** : le lecteur refuse une clef de la v2 dans un fichier 1 (`not_in_format_version`) avant
de lire, et l'objet lu depuis le seul scénario suivi est identique, propriété par propriété, à celui d'avant la montée,
les propriétés neuves à leur valeur neutre.

**Une `schemaVersion` étrangère est refusée** (`state_schema_version`) : une position gelée sous 1.107 ne se relit pas
sous 1.108 en silence. Une position classée par un humain ne change pas de sens avec le contrat d'état sans qu'on la
re-gèle.

## Conséquences

- `riftbound:scenario:freeze` (task 4.2) écrit ce fichier depuis une session de l'application ; c'est à elle de
  retrouver les deux listes, qu'un état ne porte pas : un `from_state` se monte aujourd'hui sans deck, se joue comme un
  `from_snapshot` (un `deck_plan` se replie faute de liste, et le journal le nomme), et son explication est le refus
  nommé `no_decklist`.
- Le rapport d'accord (tasks 2.19 et 4.3) lit `reference_band` et ses deux lectures.
- L'horloge du moteur (task 3.3) applique `clock` à la position montée ; la 1.18 ne fait que la porter.
- Chaque montée de `Boardgame::SCHEMA_VERSION` rend illisibles les positions `from_state` suivies tant qu'elles ne sont
  pas re-gelées : c'est le prix voulu du refus, et il se paie fichier par fichier.
- Un état gelé sans graine entière (une partie déclarée) ne se monte pas : sa source de tirages n'est pas dans l'état.

## Corps

Voir le dossier de la task, section `## Mesures` (`#mesures-1-18`).

## Origine

`docs/tasks/phase-3/E3-evaluateur/1.18-scenario-schema-json-v2-from-state-et-bande-de-reference.md`.
