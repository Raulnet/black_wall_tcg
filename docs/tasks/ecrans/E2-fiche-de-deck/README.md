# Écrans — E2 : Fiche de deck

**Chantier :** ecrans · **Étape :** E2 · **Source :** demande de Raulnet du 2026-12-06, en conversation ([ADR 0622](../../../adr/0622-l-analyse-d-un-deck-se-trouve-aussi-dans-la-vue-du-deck.md), [ADR 0623](../../../adr/0623-la-vue-d-un-deck-recoit-un-bouton-edit-pour-le-modifier.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> depuis la fiche d'un deck, quel que soit son jeu, on lit son analyse, on la rejoue et on ouvre son constructeur.

*Écrit par Fable sur la demande de Raulnet.*

## Critère de sortie

> la fiche d'un deck Cyberpunk et celle d'un deck One Piece montrent leur analyse et permettent de la rejouer ; la fiche d'un deck dont le jeu a un constructeur porte un bouton « Edit ».

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-l-analyse-dans-la-vue-du-deck-demande.md) | Ce que l'analyse dans la vue du deck demande | V0 |
| [5.1](5.1-le-bouton-edit-de-la-fiche-d-un-deck.md) | Le bouton « Edit » de la fiche d'un deck | V5 |

**Ordre de lancement** : 5.1 tout de suite ; 0.1 ensuite, ses fiches de code après les réponses de Raulnet.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — rien de cadré
- **V2** logique — rien de cadré
- **V3** métier — rien de cadré
- **V4** exposants — rien de cadré
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Les questions sortent du relevé de la 0.1 et se posent à Raulnet une par une.

## Hors périmètre

- Les KPI eux-mêmes et les graphes d'interaction (cyberpunk E5, one-piece E3 et E8).
- L'écran d'analyse de Riftbound, sauf ce qu'un contrat commun l'oblige à rejouer.
