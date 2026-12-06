# Cyberpunk — E5 : Analyse de deck

**Chantier :** cyberpunk · **Étape :** E5 · **Source :** demande de Raulnet du 2026-12-06, en conversation ([ADR 0565](../../../adr/0565-l-analyse-de-deck-vient-ensuite-pour-cyberpunk-et-pour-one-piece.md), [ADR 0579](../../../adr/0579-l-etape-d-analyse-de-deck-de-cyberpunk-s-ouvre.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de Cyberpunk TCG s'analyse hors ligne : ses KPI, chacun fondé sur une règle du jeu, se calculent à l'import, se situent dans la ligne de base du corpus de decks et se lisent dans son constructeur.

*Écrit par Fable sur la demande de Raulnet : ce chantier n'a pas de roadmap.*

## Critère de sortie

> les huit decks de référence sont analysés par `make db`, leur ligne de base est suivie dans `resources/deck-baseline/`, et le constructeur Cyberpunk montre l'analyse du deck ouvert ; un deck Cyberpunk a sa vue de l'arbre d'interaction.

**Étape fermée le 2026-12-06** : 27 tasks livrées sur 27. `make js-e2e-full` rejoué sur `main` à `91cebf31a`, après `make db-e2e` : 271 verts, 1 rouge en 1,4 h — `session-drag.spec.js:272` (Riftbound, « taper puis poser sur sa Base joue la carte »), le rouge connu, qui précède l'étape. Non rejoués sur `main` : `make test ARGS=tests/Api` en entier et la suite engine. La 5.7 s'ajoute après cette fermeture ([ADR 0607](../../../adr/0607-le-constructeur-cyberpunk-recoit-l-apercu-de-carte.md)).

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md) | Ce que l'analyse d'un deck Cyberpunk demande | V0 |
| [0.2](0.2-ce-que-l-arbre-d-interaction-demande.md) | Ce que l'arbre d'interaction d'un deck Cyberpunk demande | V0 |
| [1.1](1.1-le-modele-de-jeu-de-l-analyse.md) | Le modèle de jeu de l'analyse | V1 |
| [1.2](1.2-cardcyberpunk-expose-son-sell-tag.md) | `CardCyberpunk` expose son Sell Tag | V1 |
| [1.3](1.3-le-vocabulaire-des-clefs-d-interaction.md) | Le vocabulaire des clefs d'interaction | V1 |
| [2.1](2.1-cyberpunkdeckpopulation.md) | `CyberpunkDeckPopulation` | V2 |
| [2.2](2.2-cyberpunkturnmodel.md) | `CyberpunkTurnModel` | V2 |
| [2.3](2.3-cyberpunkdrawkpi.md) | `CyberpunkDrawKpi` | V2 |
| [2.4](2.4-cyberpunksellkpi.md) | `CyberpunkSellKpi` | V2 |
| [2.5](2.5-cyberpunkcostkpi.md) | `CyberpunkCostKpi` | V2 |
| [2.6](2.6-cyberpunklegendkpi-et-cyberpunkcompositionkpi.md) | `CyberpunkLegendKpi` et `CyberpunkCompositionKpi` | V2 |
| [2.7](2.7-les-kpi-qui-lisent-le-texte-compile.md) | Les KPI qui lisent le texte compilé | V2 |
| [2.8](2.8-cyberpunkgigkpi.md) | `CyberpunkGigKpi` | V2 |
| [2.9](2.9-cyberpunkinteractionindex.md) | `CyberpunkInteractionIndex` | V2 |
| [2.10](2.10-cyberpunkdeckinteractions.md) | `CyberpunkDeckInteractions` | V2 |
| [3.1](3.1-cyberpunkdeckanalyse.md) | `CyberpunkDeckAnalyse` | V3 |
| [3.2](3.2-le-service-du-graphe-d-interaction.md) | Le service du graphe d'interaction | V3 |
| [4.1](4.1-make-db-analyse-les-decks-cyberpunk.md) | `make db` analyse les decks Cyberpunk | V4 |
| [4.2](4.2-la-ligne-de-base-de-corpus-de-cyberpunk.md) | La ligne de base de corpus de Cyberpunk | V4 |
| [4.3](4.3-l-api-d-analyse-du-constructeur-cyberpunk.md) | L'API d'analyse du constructeur Cyberpunk | V4 |
| [4.4](4.4-l-api-du-graphe-d-interaction-cyberpunk.md) | L'API du graphe d'interaction Cyberpunk | V4 |
| [5.1](5.1-le-tiroir-d-analyse-du-constructeur-cyberpunk.md) | Le tiroir d'analyse du constructeur Cyberpunk | V5 |
| [5.2](5.2-les-limites-et-la-verification-de-l-analyse.md) | Les limites et la vérification de l'analyse | V5 |
| [5.3](5.3-les-controles-des-kpi-et-les-tables-situables.md) | Les contrôles des KPI et les tables situables | V5 |
| [5.4](5.4-l-onglet-interactions-du-tiroir-d-analyse.md) | L'onglet « Interactions » du tiroir d'analyse | V5 |
| [5.5](5.5-les-limites-du-graphe-d-interaction.md) | Les limites du graphe d'interaction | V5 |
| [5.6](5.6-la-lisibilite-du-tiroir-d-analyse.md) | La lisibilité du tiroir d'analyse | V5 |
| [5.7](5.7-l-apercu-de-carte-du-constructeur-cyberpunk.md) | L'aperçu de carte du constructeur Cyberpunk | V5 |

**Ordre de lancement** : 0.1 ; la 0.2 dès que possible, ses fiches de code après les réponses de Raulnet ; puis 1.1 ‖ 1.2 ; puis 2.1 ‖ 2.2 ; puis 2.3 ‖ 2.4 ; puis 2.5 ‖ 2.6 ; puis 2.7 ‖ 2.8 ; puis 3.1 ; puis 4.1 ; puis 4.2 ; puis 4.3 ‖ 5.2 ; la 5.3 après la 4.2 ; puis 5.1. L'arbre d'interaction : 1.3 ; puis 2.9 ; puis 2.10 ; puis 3.2 ; puis 4.4 ‖ 5.5 ; puis 5.4 après la 5.1 ; puis 5.6. Après la fermeture : 5.7 (ADR 0607).

## Vagues

- **V0** questions ouvertes et décisions — 0.1, 0.2
- **V1** contrats — 1.1, 1.2, 1.3
- **V2** logique — 2.1 à 2.10
- **V3** métier — 3.1, 3.2
- **V4** exposants — 4.1, 4.2, 4.3, 4.4
- **V5** consommateurs — 5.1 à 5.7

## ⚖️ à trancher au cadrage de l'étape

Tranchés le 2026-12-06, les onze questions du relevé de la 0.1 (ADR 0580 à 0593) : une vente par tour comme hypothèse, le de-ramp en deux tables, l'appel non compté, le CardAst complet recompilé en mémoire, tout deck lisible analysé, le tiroir du constructeur seul, la Street Cred sous deux ordres de dés, les cartes qui modifient un Gig, les tours 1 à 10, les groupes d'effets en plus des verbes et mots-clefs, les deux sièges, le sideboard hors de l'analyse, la pioche du premier joueur. Tranchées le même jour, les questions du relevé de la 0.2 (ADR 0595 à 0601) : le graphe dans un onglet du tiroir du constructeur, servi par une route du plugin ; la règle et les caractéristiques imprimées fournissent ; la valeur d'un Gig en sous-clefs ; une carte qui se nourrit elle-même reliée à la règle ; une famille « contre l'adversaire ». L'index d'interactions se calcule en mémoire, comme l'analyse (ADR 0584).

## Hors périmètre

- Le moteur de jeu, la simulation de parties, l'IA.
- L'analyse de One Piece dans son constructeur (livrée par one-piece E2/5.4).
- L'analyse sur la fiche `/decks/{id}` et la page d'analyse : un contrat de vue au Core, une étape à part (ADR 0586).
