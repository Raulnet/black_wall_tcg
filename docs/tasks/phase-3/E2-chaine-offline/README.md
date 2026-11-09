# Phase 3 — E2 : Chaîne offline

**Chantier :** phase-3 · **Étape :** E2 · **Source :** [`.agent/roadmap.md`](../../../../.agent/roadmap.md#phase-3--ia-riftbound) case 2, [guideline §14](../../../guideline-ia-coach.md#14-ordre-de-construction) point 2

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> **2. Chaîne offline** — l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck suivi dans git, les versions de classification (§4, §5)

*Recopié mot pour mot de la case de la roadmap, retours à la ligne joints.*

## Critère de sortie

> Chaque étape est testable seule, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul. L'ordre est celui des dépendances, pas une préférence.
>
> 2. **Chaîne offline** : l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck, les versions de classification.

*Recopié mot pour mot de la guideline §14 : sa phrase d'ouverture, puis le point de l'étape.*

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-les-enums-fermes-de-la-classification.md) | Les enums fermés de la classification : `EffectFamily`, `Cadence`, `Side`, `Speed` (A) | V1 |
| [1.2](1.2-resourcesource.md) | `ResourceSource`, une source de ressources et ses cinq propriétés (A) | V1 |
| [1.3](1.3-cardclassification.md) | `CardClassification`, ce que l'index général dit d'une carte seule (A) | V1 |
| [1.4](1.4-classificationversion.md) | `ClassificationVersion`, ce qu'une décision enregistrera de la classification (A) | V1 |
| [1.5](1.5-la-section-classification-de-l-index-general.md) | La section `classification` de l'index général : schéma 1.2 → 1.3 et son lecteur (A) | V1 |
| [1.6](1.6-preconditionvariable.md) | `PreconditionVariable`, le vocabulaire fermé des préconditions d'un Play (B) | V1 |
| [1.6.1](1.6.1-publicfacts-porte-le-tour-le-score-et-le-tenant-d-un-champ-de-bataille.md) | `PublicFacts` porte le tour, le score et le tenant de chaque champ de bataille (B, insérée le 2026-11-08) | V1 |
| [1.6.2](1.6.2-preconditionvariable-lit-le-tour-le-score-et-les-champs-tenus.md) | `PreconditionVariable` lit le tour, le score et les champs de bataille tenus (B, insérée le 2026-11-08) | V1 |
| [1.7](1.7-reservation.md) | `Reservation`, le vecteur d'une étape sur les dimensions du coût (B) | V1 |
| [1.8](1.8-play-schema-json.md) | `Play.schema.json`, le schéma fermé d'un Play, et le README du magasin (B) | V1 |
| [1.9](1.9-play-l-objet-valeur.md) | `Play` et ses parties, l'objet valeur d'un Play (B) | V1 |
| [1.10](1.10-les-trois-plays-des-familles-de-08-6-4.md) | Les trois Plays des familles de `08-6-4`, écrits à la main (B) | V1 |
| [1.11](1.11-playbook-schema-json-v2.md) | `Playbook.schema.json`, la v2 qui englobe la v1 (C) | V1 |
| [1.12](1.12-deckplaybook-v2-les-objets-valeur.md) | `DeckPlaybook` v2 : `PlayReference` et `DeckValues` (C) | V1 |
| [1.13](1.13-deckindex-schema-json.md) | `DeckIndex.schema.json`, ce qu'un index de deck porte (D) | V1 |
| [1.14](1.14-deckindex-les-objets-valeur.md) | `DeckIndex`, `CardUsage`, `DeckIndexVersion`, l'index du deck en objets (D) | V1 |
| [2.1](2.1-resourcesourcereader.md) | `ResourceSourceReader`, les sources de ressources d'une carte depuis son AST (A) | V2 |
| [2.2](2.2-replaceablepowerreader.md) | `ReplaceablePowerReader`, la puissance remplaçable d'une carte (A) | V2 |
| [2.3](2.3-cardclassifier.md) | `CardClassifier`, de l'AST et des dictionnaires à `CardClassification` (A) | V2 |
| [2.4](2.4-playreader.md) | `PlayReader`, le lecteur qui valide un fichier de Play (B) | V2 |
| [2.5](2.5-preconditionboxchecker.md) | `PreconditionBoxChecker`, une précondition contre des cases d'information (B) | V2 |
| [2.6](2.6-deckplaybookloader-lit-la-v2.md) | `DeckPlaybookLoader` lit la v2, et toujours la v1 (C) | V2 |
| [2.7](2.7-riftboundplaybookwriter-ecrit-la-v2.md) | `RiftboundPlaybookWriter` écrit la v2 avec ses aveux (C) | V2 |
| [2.8](2.8-usagecompiler.md) | `UsageCompiler`, du Playbook et de la classification aux usages d'une carte (D) | V2 |
| [2.9](2.9-deckindexreader.md) | `DeckIndexReader`, le lecteur d'un index de deck et sa fraîcheur (D) | V2 |
| [3.1](3.1-interactionindexbuilder-elargi.md) | `InteractionIndexBuilder` élargi : la section `classification` et le schéma 1.3 (A) | V3 |
| [3.2](3.2-playstore.md) | `PlayStore`, le magasin des Plays et ce qui sert en partie (B) | V3 |
| [3.3](3.3-riftboundplaybookderiver-ecrit-la-v2.md) | `RiftboundPlaybookDeriver` écrit la v2 : références vides, données en aveux (C) | V3 |
| [3.4](3.4-deckindexcompiler.md) | `DeckIndexCompiler`, du Playbook d'un deck à son `index.json` (D) | V3 |
| [4.1](4.1-index-build-publie-la-classification.md) | `riftbound:index:build` publie la classification (A) | V4 |
| [4.2](4.2-playbook-derive-ecrit-la-v2-des-34-listes.md) | `riftbound:playbook:derive` écrit la v2 pour les 34 listes (C) | V4 |
| [4.3](4.3-deck-index-build.md) | `riftbound:deck-index:build` et les 34 index de deck suivis (D) | V4 |
| [5.1](5.1-deck-index-check.md) | `make deck-index-check`, le garde qui recompile et rougit sur un diff (D) | V5 |
| [5.2](5.2-la-mesure-de-cloture-de-e2.md) | La mesure de clôture de E2 (—) | V5 |

Les **trente-quatre** tasks (trente-deux cadrées le 2026-11-08, deux insérées le même jour par la règle 7 : `1.6.1`, `1.6.2`) sont les quatre blocs A → D du [`CADRAGE.md`](CADRAGE.md), validé le 2026-11-08 ([ADR 0168](../../../adr/0168-le-decoupage-de-e2-est-valide-sur-ses-recommandations.md)), au grain de l'[ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) : un contrat ou un service par fiche, numérotée dans sa vague. L'ordre de lancement est celui des numéros, un seul agent à la fois ; chaque task rejoue les deux `riftbound:game:measure`, qui doivent rester identiques graine par graine sur toute l'étape.

**Étape fermée le 2026-11-09** : 34 tasks livrées sur 34 (`1.1` → `5.2`, dont `1.6.1` et `1.6.2` insérées), la dernière mergée en `7d3fea55` ; mesure de clôture dans la [fiche 5.2](5.2-la-mesure-de-cloture-de-e2.md#mesures-5-2) (cardast 331 → 490, deck 565 → 780, engine 3 983 → 4 125, chaque écart sommé par task ; les deux `game:measure` nuls graine par graine : E2 n'a déplacé aucune partie à graine entière, les 34 Playbooks v2 compris). Ce que l'étape a posé : l'index général en schéma 1.3 avec sa section `classification` (`1.3:sha256:a46b8fa5…`, médiane 4, 13 familles, **484 non classées sur 1 409**), le schéma du Play et trois Plays `candidate`, le Playbook v2 et ses 34 fichiers en aveux, les 34 index de deck suivis à zéro usage, et `make deck-index-check` dans le garde d'avant-merge. Signal de fin d'étape sur `main` : `make rules-check` complet vert ; `make js-e2e-full` **98 / 99**, le seul rouge est `session-drag` « taper puis poser sur sa Base joue la carte, et les marques retombent », rouge pour la **quatrième fois de suite** sans qu'aucun fichier front ait bougé — à instruire hors task, consigné dans `SUIVI.md`. Ce que E2 laisse à E3 et hors de la phase 3 est nommé dans la fiche 5.2.

## Vagues

- **V0** décisions — rien à livrer : les ⚖️ se tranchent à la validation, en un ADR (0168) écrit par Fable
- **V1** contrats — `1.1`, `1.2`, `1.3`, `1.4`, `1.5`, `1.6`, `1.6.1`, `1.6.2`, `1.7`, `1.8`, `1.9`, `1.10`, `1.11`, `1.12`, `1.13`, `1.14`
- **V2** services logiques — `2.1`, `2.2`, `2.3`, `2.4`, `2.5`, `2.6`, `2.7`, `2.8`, `2.9`
- **V3** services métier — `3.1`, `3.2`, `3.3`, `3.4`
- **V4** exposants — `4.1`, `4.2`, `4.3`
- **V5** consommateurs — `5.1`, `5.2`

## ⚖️ à trancher au cadrage de l'étape

Recopiés mot pour mot de la guideline §15 (`docs/guideline-ia-coach.md`), numéros d'origine conservés :

7. **Le nom et le découpage des services** du plugin : service de croyance, interpréteur du Playbook, évaluateur, arbitre (étapes 1 à 3).

Le n° 7 couvre les étapes 1 à 3 : chacune tranche le nom et le découpage des services qu'elle livre.

**Tranché pour E2 le 2026-11-08** ([ADR 0168](../../../adr/0168-le-decoupage-de-e2-est-valide-sur-ses-recommandations.md)), avec les huit ⚖️ `E2-1` → `E2-9` que le `CADRAGE.md` a fait apparaître, chacun sur sa recommandation.

## Hors périmètre

> **Ce qui n'entre pas en v1, nommé** : la profondeur épistémique 2 (après la confrontation, §15), la déviation délibérée en jeu (`09-7-4`), la calibration par auto-jeu (`02-9`), le Bo3 (§2.2).

*Recopié mot pour mot de la roadmap, phase 3.* Ce que portent les autres étapes du chantier n'est pas ici.
