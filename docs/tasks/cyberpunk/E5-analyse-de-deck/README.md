# Cyberpunk — E5 : Analyse de deck

**Chantier :** cyberpunk · **Étape :** E5 · **Source :** demande de Raulnet du 2026-12-06, en conversation ([ADR 0565](../../../adr/0565-l-analyse-de-deck-vient-ensuite-pour-cyberpunk-et-pour-one-piece.md), [ADR 0579](../../../adr/0579-l-etape-d-analyse-de-deck-de-cyberpunk-s-ouvre.md))

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> un deck de Cyberpunk TCG s'analyse hors ligne : ses KPI, chacun fondé sur une règle du jeu, se calculent à l'import, se situent dans la ligne de base du corpus de decks et se lisent dans son constructeur.

*Écrit par Fable sur la demande de Raulnet : ce chantier n'a pas de roadmap.*

## Critère de sortie

> les huit decks de référence sont analysés par `make db`, leur ligne de base est suivie dans `resources/deck-baseline/`, et le constructeur Cyberpunk montre l'analyse du deck ouvert.

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md) | Ce que l'analyse d'un deck Cyberpunk demande | V0 |

**Ordre de lancement** : 0.1 seule ; les fiches suivantes s'écrivent après les réponses de Raulnet à son relevé.

## Vagues

- **V0** questions ouvertes et décisions — 0.1

## ⚖️ à trancher au cadrage de l'étape

Rien n'est tranché. Le relevé de la 0.1 rapporte les questions : le modèle de jeu que l'analyse retient, les familles de KPI, ce que l'analyse lit du texte compilé, la page ou le tiroir qui la montre.

## Hors périmètre

- Le moteur de jeu, la simulation de parties, l'IA.
- L'analyse de One Piece dans son constructeur (livrée par one-piece E2/5.4).
