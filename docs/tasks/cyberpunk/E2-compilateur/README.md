# Cyberpunk — E2 : Compilateur

**Chantier :** cyberpunk · **Étape :** E2 · **Source :** demande de Raulnet du 2026-12-03, en conversation ([ADR 0516](../../../adr/0516-cyberpunk-e2-s-ouvre-le-compilateur-du-texte-anglais-commence-par-son-recensement.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> le texte de règle anglais de chaque carte de Cyberpunk TCG est compilé hors ligne, de façon déterministe, en connaissance structurée validée par un schéma versionné, écrit pour ce jeu.

*Écrit par Fable sur la demande de Raulnet : ce chantier n'a pas de roadmap.*

## Critère de sortie

> à écrire avec Raulnet au cadrage du schéma, sur le recensement (0.1) et le dictionnaire (1.1).

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-le-recensement-des-formes-du-texte-anglais.md) | Le recensement des formes du texte anglais | V0 |
| [1.1](1.1-le-dictionnaire-ferme-des-mots-clefs.md) | Le dictionnaire fermé des mots-clefs | V1 |
| [1.2](1.2-le-symbole-street-cred-entre-au-dictionnaire.md) | Le symbole ☆ (Street Cred) entre au dictionnaire | V1 |
| [1.3](1.3-les-eddies-au-dictionnaire-le-signe-plus-en-notation.md) | Les Eddies au dictionnaire, le signe plus en notation | V1 |
| [2.1](2.1-le-cardast-du-set-welcome-to-night-city-retail.md) | Le CardAst du Set « Welcome to Night City — Retail » | V2 |
| [2.2](2.2-les-trois-lignes-en-question-se-compilent.md) | Les trois lignes en question se compilent | V2 |
| [2.3](2.3-les-ecarts-de-la-relecture-sont-corriges.md) | Les écarts de la relecture sont corrigés | V2 |
| [2.4](2.4-gunpoint-diplomacy-et-cyberpsychosis-se-compilent.md) | Gunpoint Diplomacy et Cyberpsychosis se compilent | V2 |
| [2.5](2.5-le-texte-herite-d-un-gear.md) | Le texte hérité d'un Gear | V2 |
| [2.6](2.6-le-compilateur-suit-la-faq-officielle.md) | Le compilateur suit la FAQ officielle | V2 |
| [2.8](2.8-le-compilateur-apprend-les-renvois.md) | Le compilateur apprend les renvois | V2 |
| [3.1](3.1-la-relecture-independante-du-cardast.md) | La relecture indépendante du CardAst | V3 |
| [5.1](5.1-cards-filtre-le-corpus-cyberpunk.md) | `/cards` filtre le corpus Cyberpunk | V5 |
| [5.2](5.2-un-bouton-remet-les-filtres-a-zero-sauf-le-jeu.md) | Un bouton remet les filtres à zéro, sauf le jeu | V5 |
| [5.3](5.3-les-reponses-de-raulnet-sur-les-filtres.md) | Les réponses de Raulnet sur les filtres | V5 |

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1, 1.2, 1.3
- **V2** logique — 2.8 (ADR 0602), 2.6 (ADR 0562), 2.5, 2.4, 2.3, 2.2 ; 2.1 (une task en tranches : le schéma, le compilateur, la couverture par Set, le Set prioritaire — ADR 0534)
- **V3** métier — 3.1 (une relecture, aucun code)
- **V4** exposants — rien de cadré
- **V5** consommateurs — 5.3 (ADR 0547 à 0550), 5.2 ; 5.1 (une task en tranches : le catalogue du plugin, les facettes de l'AST, l'écran — ADR 0546)

## ⚖️ à trancher au cadrage de l'étape

Le schéma de l'AST et son découpage en tasks, après lecture du recensement.

## Hors périmètre

- Le moteur, l'IA, l'analyse de deck, les decks ; le texte français des impressions (l'anglais est la langue de référence, comme pour One Piece).
