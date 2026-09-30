# ADR 0105 — Le comportement du CPU se choisit à la création d'une partie

**Date** : 2026-09-30
**Statut** : acceptée
**Décideur** : Raulnet (décision du 2026-09-30, entrée 3 de la task-178)
**Task** : `docs/tasks/task-178-les-retours-du-test-en-live.md`

## Contexte

Le 2026-08-10 (commit `7b489734`, « *L'écran de création ne demande plus le comportement du CPU, et
le CPU joue tout seul* »), l'écran de création a retiré le choix du comportement d'un siège CPU : il
n'existait alors qu'un profil qui jouait une partie entière, choisir se réduisait à arbitrer une
politique de Mulligan avant d'avoir vu une carte, et le plugin a reçu `defaultSeatBehaviour()` pour
que la colonne reste nommée sans que le client la fournisse. `POST /api/sessions` a gardé
`seats[].behaviour` et sa validation contre la liste que le plugin offre (`422` hors liste).

Depuis la task-176, un second profil joue une partie entière : `plays_everything`, qui regarde un pas
plus loin sur une copie ([ADR 0103](0103-un-profil-regarde-un-pas-plus-loin-sur-une-copie.md)). En
partie réelle, le défaut `deck_plan` ne joue que le Battlefield 0 (`FirstPlayThenFirstMovePolicy`
`#aveu`), et rien dans le navigateur ne permettait d'opposer l'autre profil.

## Décision

L'écran de création offre, pour chaque siège CPU, un sélecteur alimenté par la liste que le plugin
offre (`GameSessionSetupInterface::seatBehaviours()`) — une option par comportement avec son libellé
et sa description servis, le défaut du plugin présélectionné et nommé —, et `payloadOf()` envoie le
`behaviour` choisi. La raison du retour : un second profil existe, donc choisir n'est plus arbitrer
une politique de Mulligan mais choisir contre quel adversaire on joue.

## Conséquences

- Le plugin fournit le DÉFAUT, l'écran offre la LISTE, le serveur refuse tout identifiant hors liste
  en `422` : le client choisit parmi ce qui est servi, il n'invente rien.
- Le défaut garde son rôle : un appelant qui ne nomme rien (l'API sans `behaviour`, `startGame()` de
  l'e2e, un écran sans option) reçoit `defaultSeatBehaviour()`, et la colonne n'est jamais `NULL`
  pour un siège CPU.
- L'écran offre la liste ENTIÈRE, les profils de mesure compris (`keep`, `unplayable_first_turn`,
  `best_score:*`, `deck_plan:*`) : une liste filtrée par l'écran serait une seconde liste que le
  serveur ne tiendrait pas, et le libellé comme la description de chaque option disent déjà ce
  qu'elle est.
- Aucun libellé n'est écrit dans le JS : les options, leurs libellés et leurs descriptions viennent
  du gabarit, que le contrôleur alimente depuis le plugin ; la liste des parties écrit le libellé et
  garde l'identifiant en titre.

## Corps

*(décision prise pour la task-178, entrée 3 — aucun texte antérieur à recopier : la décision d'août
n'avait pas d'ADR, son seul texte est le commentaire de `session-new.js` `payloadOf()` et le bloc
« *Ce que le client n'a plus à fournir, le plugin le fournit* » de `.agent/database.md`, cités
ci-dessous tels qu'ils étaient au commit `2923a96f`.)*

> Rien : le comportement du CPU appartient au plugin, qui le pose côté serveur.
> L'envoyer d'ici en ferait une valeur que le client choisit, donc une valeur dont
> il pourrait mentir — même raison que pour le joueur d'un siège humain.

> **Ce que le client n'a plus à fournir, le plugin le fournit** (`defaultSeatBehaviour()`). L'écran
> de création ne demande plus de choisir une politique : c'est une décision de moteur, pas une
> préférence de joueur, et la faire arbitrer avant d'avoir vu une carte n'apprenait rien à personne.
> Le refus n'a pas disparu pour autant, il a changé de responsable — la colonne porte toujours un
> identifiant nommé, jamais `NULL`, et un identifiant hors de la liste fermée reste refusé en `422`.

## Origine

`public/js/session-new.js` (`payloadOf()`) et `.agent/database.md` (§ « Un siège dit qui décide »),
au commit `2923a96f` ; la décision d'août au commit `7b489734` (2026-08-10).
