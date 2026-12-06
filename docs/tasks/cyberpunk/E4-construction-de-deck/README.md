# Cyberpunk — E4 : Construction de deck

**Chantier :** cyberpunk · **Étape :** E4 · **Source :** demande de Raulnet du 2026-12-05, en conversation ([ADR 0563](../../../adr/0563-le-constructeur-de-deck-cyberpunk-l-ecran-tout-de-suite-standard-sideboard-la-carte-seule-le-constructeur-commun.md), [le cadrage](CADRAGE.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de Cyberpunk TCG se construit à l'écran ou s'importe d'une liste au format officiel, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format `standard`.

*Écrit par Fable sur la demande de Raulnet : ce chantier n'a pas de roadmap.*

## Critère de sortie

> le deck de référence `gig_control` s'importe par `make db`, se lit sur `/decks` avec sa checklist verte, et un deck se compose depuis le navigateur.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md) | Ce que le constructeur commun suppose de Riftbound | V0 |
| [1.1](1.1-les-sections-d-un-deck-cyberpunk-et-son-format-de-liste.md) | Les sections d'un deck Cyberpunk et son format de liste | V1 |
| [2.1](2.1-cyberpunkdecklistparser.md) | `CyberpunkDeckListParser` | V2 |
| [2.2](2.2-cyberpunkramlimits.md) | `CyberpunkRamLimits` | V2 |
| [2.3](2.3-cyberpunkcopylimit.md) | `CyberpunkCopyLimit` | V2 |
| [3.1](3.1-cyberpunkdecklegality.md) | `CyberpunkDeckLegality` | V3 |
| [3.2](3.2-cyberpunkdeckimporter.md) | `CyberpunkDeckImporter` | V3 |
| [4.1](4.1-cyberpunk-decks-import.md) | `cyberpunk:decks:import` | V4 |
| [5.1](5.1-decks-lit-un-deck-cyberpunk.md) | `/decks` lit un deck Cyberpunk | V5 |
| [5.2](5.2-l-ecran-du-constructeur-cyberpunk.md) | L'écran du constructeur Cyberpunk | V5 |

**Ordre de lancement** : 0.1 ‖ 1.1 ; puis 2.1 ‖ 2.2 ; puis 2.3 ‖ 3.2 ; puis 3.1 ; puis 4.1 ; puis 5.1 ; la 5.2 après la réponse de Raulnet au relevé de la 0.1.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1
- **V2** logique — 2.1, 2.2, 2.3
- **V3** métier — 3.1, 3.2
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1, 5.2

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-12-05 (ADR 0563) : l'écran tout de suite, `standard` par défaut, le sideboard gardé, la carte seule, le constructeur commun, pas de dés. Restent dans les fiches : la taille du sideboard (1.1), une carte sans RAM (2.2), les exemplaires du sideboard (2.3), la forme qui porte la légalité `standard` (3.1), le chemin du constructeur commun (0.1).

## Hors périmètre

- L'analyse de deck (KPI), le moteur, un mode « sealed » qui ouvre des boosters.

## Fermeture de l'étape

Fermée le 2026-12-06, 18 tasks sur 18. `make js-e2e-full` rejoué sur `main` à `01e9ddbf9`, après `make db-e2e` : 268 verts, 1 rouge en 1,4 h — `session-drag.spec.js:272` (Riftbound, « taper puis poser sur sa Base joue la carte »), le rouge connu, qui précède l'étape. Non rejoués sur `main` : `make test ARGS=tests/Api` en entier et la suite engine.
