# Cyberpunk — E16 : Values

**Chantier :** cyberpunk · **Étape :** E16 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E16, [ADR 0908](../../../adr/0908-la-value-se-decompose-en-ressources-un-document-du-core-et-un-dossier-par-jeu.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> les values d'un deck de Cyberpunk TCG se déclarent, se mesurent tour par tour contre la ligne de base des règles et contre le deck adverse, et se lisent d'abord en une courbe agrégée qui dit le comportement du deck, puis value par value ; la théorie est écrite pour tout jeu, et l'analyse se refait seule quand le règlement ou le corpus change.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> `docs/VALUES.md` porte la théorie et le contrat sans nommer un jeu ; le dossier `values/` de Cyberpunk déclare ses ressources et ses values, chaque défaut avec sa règle ; les cartes qui modulent une règle sont dérivées du CardAst dans un rapport suivi et gardé ; une règle renumérotée ou réécrite est signalée ; une campagne relève les values des deux sièges tour par tour ; la courbe agrégée des neuf listes est publiée, chaque point avec son échantillon.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Une seule task cadrée par Fable le 2026-12-25, à la demande de Raulnet (ADR 0908) : les deux documents, avec une première déclaration des ressources et des values de Cyberpunk, à corriger par Raulnet avant tout code. Les suivantes se cadrent sur ce qu'il en garde.

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-les-documents-des-values.md) | Les documents des values | V0 |

**La suite prévue, non cadrée** — une proposition de Fable, dans l'ordre : le dictionnaire des ressources en données, avec la garde de ses règles (V1) ; la comparaison de deux révisions du règlement Cyberpunk (V1) ; les cartes qui modulent une règle, dérivées du CardAst (V2) ; le relevé des values des deux sièges par le moteur Rust (V2) ; la synthèse d'une campagne qui les porte (V3) ; la courbe agrégée en pourcentage (V3) ; l'API et l'écran (V4) ; l'étude des neuf listes (V5).

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

L'ADR 0908 pose neuf points. Cinq restent ouverts, chacun avec la recommandation de Fable ; la 0.1 les instruit, elle n'en tranche aucun.

**E16-1 — La référence d'une value sans ligne de base des règles.** Les €$ en ont une ; la Power au field et les Gigs n'ont pas de « ce que la règle donne seule ». *Recommandation* : la ligne de base du corpus, mesurée sur les listes de référence ; elle demande une campagne jouée d'abord.

**E16-2 — Un pourcentage quand la référence vaut zéro.** Aucun Gig au premier tour. *Recommandation* : la courbe d'une value commence au premier tour où sa référence n'est pas nulle, et le dit.

**E16-3 — Où vivent les conversions d'une carte.** Dans le CardAst, ou dans un artefact dérivé à côté. *Recommandation* : à côté ; le CardAst dit ce qu'une carte fait, et son schéma ne bouge pas pour une lecture.

**E16-4 — Ce qu'une synthèse relève de l'adversaire.** Sa règle est « tout se lit du deck étudié » ; l'ADR 0908 demande les values des deux sièges. *Recommandation* : une partie nouvelle de la synthèse, dans une version de son format, sans toucher aux parties existantes.

**E16-5 — L'étude de Raulnet.** `.local/la-value-dans-un-tcg.md` n'est pas suivie. *Recommandation* : `docs/VALUES.md` en reprend la thèse et la cite ; le fichier reste où il est tant que Raulnet ne dit pas autre chose.

## Hors périmètre

Comparer deux façons de jouer le même coup : c'est le siège en recherche d'E15, et sous `baseline` une value décrit `baseline`. Les plans de jeu et le coach (E10). Les poids mesurés des values : la moyenne reste à poids égal. Riftbound, en pause, et One Piece : chacun aura son dossier `values/` par une étape de son chantier.
