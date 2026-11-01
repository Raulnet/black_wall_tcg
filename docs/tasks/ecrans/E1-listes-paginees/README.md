# Écrans — E1 : Les vues collection paginées

**Chantier :** ecrans · **Étape :** E1 · **Source :** `.local/design/getdesign.md` §10.5 (hors dépôt, la spec de design), [`.agent/routing.md`](../../../../.agent/routing.md) § « Les vues collection filtrent par la query string »

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks. **Premier chantier hors phase 3** : une feature d'écran, cadrée dans la même forme.

## Objectif

> Toutes les vues collection du site (`/cards`, `/sessions`, `/decks`) sont paginées de la même façon : pagination classique, pas de défilement infini, `N–M sur T` toujours affiché, les critères rejoués d'une page à l'autre.

*Recopié du design §10.5 (« Pagination classique, pas de défilement infini. […] Le composant affiche toujours `N–M sur T`. Sans le total, on ne sait pas si on a tout vu. ») et de `.agent/routing.md` (« La pagination rejoue ces mêmes paramètres, sinon les critères disparaîtraient dès la page 2 »).*

## Critère de sortie

> Les trois vues rendent un `ResultPage`, incluent `templates/_pagination.html.twig` avec leurs critères, et un `?page=` hors bornes est ramené à la dernière page au lieu de rendre vide.

*État au cadrage (2026-11-01) : `/cards` et `/sessions` le font (`CardPage`, `SessionPage`) ; `/decks` rend toute la liste.*

## Tasks

| Task | Titre | Vague |
|---|---|---|
| [task-237](../../task-237-la-pagination-de-la-liste-des-decks.md) | La pagination de `/decks`, sur le modèle de `/cards` et de `/sessions` | V5 |

`/cards` et `/sessions` ont été paginés avant la forme des chantiers, sans task d'étape ; ils comptent comme faits et ne reçoivent pas de task rétroactive.

## Vagues

- **V0** décisions — rien à cadrer : la décision est dans le design §10.5
- **V1** contrats — rien de cadré : `ResultPage` et le partial existent
- **V2** noyau pur — rien de cadré
- **V3** lecture de l'état — rien de cadré
- **V4** exposition — rien de cadré
- **V5** écran et scénario — task-237

## ⚖️ à trancher au cadrage de l'étape

Aucun ⚖️ d'étape : la source est une spec déjà tranchée. Les ⚖️ de la 237 (taille de page, compte sans `Paginator`, création de ce chantier) sont dans la task.

## Hors périmètre

- La sélection multiple et la barre d'actions groupées (§10.6), l'état « échec de chargement » (§10.7, troisième cas).
- Tout défilement infini, tout JS de pagination.
- Les listes du plateau de jeu et du deck builder, qui ne sont pas des vues collection au sens de §10.
