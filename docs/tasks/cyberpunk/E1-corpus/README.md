# Cyberpunk — E1 : Corpus

**Chantier :** cyberpunk · **Étape :** E1 · **Source :** demande de Raulnet du 2026-12-02, en conversation (citée dans la fiche [1.1](1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> chaque carte de Cyberpunk TCG est une ligne `cards` et sa ligne de plugin (CTI), rattachée à son Set, avec son image, importée de façon idempotente par `make db`.

*Écrit par Fable sur la demande de Raulnet : ce chantier n'a pas de roadmap.*

## Critère de sortie

> `make db` crée le jeu `cyberpunk_tcg` et importe ses cartes, leurs Sets et leurs images depuis un corpus suivi dans le dépôt ; `/cards` les montre.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md) | Le corpus Cyberpunk, ses Sets et ses images | V1 |
| [1.2](1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md) | L'impression par défaut, ses variantes, et la fiche détail | V1 |
| [1.3](1.3-classification-recoit-un-game-id-les-classifications-cyberpunk-en-base.md) | `classification` reçoit un `game_id`, les classifications Cyberpunk en base | V1 |
| [1.4](1.4-la-fiche-detail-cyberpunk-suit-son-guide-de-design.md) | La fiche détail Cyberpunk suit son guide de design | V1 |
| [1.5](1.5-le-deux-points-de-spend-ne-s-affiche-qu-une-fois.md) | Le deux-points de `{Spend}` ne s'affiche qu'une fois | V1 |
| [1.6](1.6-le-deux-points-apres-call-est-retire-a-l-affichage.md) | Le deux-points après `{Call}` est retiré à l'affichage | V1 |
| [1.7](1.7-les-deux-cartes-de-burn-bright-entrent-au-corpus-refusees-par-la-source.md) | Les deux cartes de Burn Bright entrent au corpus, refusées par la source | V1 |
| [1.7.1](1.7.1-les-tests-du-catalogue-suivent-le-corpus-a-156-cartes.md) | Les tests du catalogue suivent le corpus à 156 cartes | V1 |

## Vagues

- **V0** questions ouvertes et décisions — rien de cadré
- **V1** contrats — 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.7.1 (une task en tranches : la demande de Raulnet est une task, pas un découpage)
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — rien de cadré

## ⚖️ à trancher au cadrage de l'étape

Quatre, pris sur recommandation dans la fiche 1.1 et à confirmer par Raulnet : une ligne `card` par impression ; les impressions françaises importées avec leur langue ; les images téléchargées à la récolte ; le sort de l'ancien `Cards/cards.json`.

## Hors périmètre

- Le règlement en base (ADR 0086), les mots-clefs, les filtres du catalogue, les decks, l'analyse, le compilateur, le moteur.
