# ADR 0336 — La valeur modifiée d'une carte One Piece par son propre permanent ne se lit que sur le terrain

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : tranché par la règle 2.2.4.1 et la FAQ officielle de Bandai (`OP17-085`, `OP17-089`, `OP17-092`,
`OP17-094`, `OP17-119`) ; rédigé par l'agent de la fiche E3/2.10
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md`

## Contexte

L'[ADR 0333](0333-une-description-de-carte-one-piece-lit-le-cout-modifie-par-le-permanent-de-la-carte.md) fait lire à
une description le coût modifié par l'effet permanent que la carte porte elle-même, sans dire dans quelle zone. Une
description vise une carte sur le terrain (« if there is a Character with a cost of 12 or more ») ou hors de lui
(« look at 3 … a Character card with a cost of 2 or less », « play … from your trash »).

## Décision

Une description ne lit la valeur modifiée que lorsqu'elle désigne un **Personnage** — une carte dans la zone de
Personnage (2.2.4.1) — ; une **carte Personnage** (2.2.4.2), une carte d'une autre catégorie ou un `base_cost` /
`base_power` (4.9.2) lisent la valeur imprimée.

## Conséquences

- Les neuf conditions « a Character with a cost of 12 or more » du deck Koala et la condition du Leader `OP12-081`
  (« 2 or more Characters with a cost of 8 or more ») trouvent les cartes qui gagnent du coût sur le terrain.
- Une recherche dans le deck, un jeu depuis la main ou la Défausse ne voient jamais le +X : sur les six listes, six
  paires en dépendent, que la lecture « dans toutes les zones » retirerait — black_teach `OP10-082` et `ST27-003` →
  `PRB02-015` (`play_from_trash`), koala `OP17-081` → `EB05-047`, `OP15-088`, `OP17-089`, `OP17-119`
  (`recover_from_trash`) ; aucun site de recherche ne dépend du choix.
- La FAQ le dit carte par carte pour les cartes d'OP17 : « *This effect only gives this Character +12 cost while this
  card is on the field.* » ; pour `EB05-047`, `OP15-088` et `PRB02-015`, la FAQ en cache ne répond pas, et c'est la
  règle 2.2.4.1 qui s'applique.

## Corps

La FAQ officielle, mot pour mot, sur `OP17-089` (Jaguar.D.Saul) — la même réponse est donnée pour `OP17-085`,
`OP17-092`, `OP17-094` et `OP17-119` : « *Does the effect “This Character gains +12 cost.” also give this card +12
cost while it is in my hand, trash, or deck?* » — « *No. This effect only gives this Character +12 cost while this
card is on the field.* »

La règle 2.2.4.1, mot pour mot : « Quand le texte d'une carte fait référence à un « Personnage », il s'agit d'une carte
de catégorie Personnage placée dans la zone de Personnage. »

## Origine

`docs/tasks/one-piece/E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md` ;
`src/Plugin/OnePieceCardGame/document/deck-analyse/kpi-search.md#valeur-modifiee`.
