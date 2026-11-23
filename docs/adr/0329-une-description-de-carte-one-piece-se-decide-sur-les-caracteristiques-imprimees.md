# ADR 0329 — Une description de carte One Piece se décide sur les caractéristiques imprimées de sa face anglaise

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : tranché par le brief de la fiche E3/2.9 (« *L'appartenance de B à la description se décide sur ses caractéristiques du corpus (nom, types, catégorie, coût, puissance, couleur)* ») ; la liste des filtres lus et la stance du non-lu sont rédigées par l'agent de la fiche
**Task** : `docs/tasks/one-piece/E3-analyse-de-deck/2.9-les-kpi-qui-lisent-l-effet-compile-second-lot.md`

## Contexte

Deux KPI du second lot (`effect_search_targets`, `effect_chains`) décident si une carte du deck répond à une
description du texte compilé (« reveal up to 1 {Impel Down} type card », « play up to 1 Character card with a cost of 2
or less », « if there is a Character with a cost of 12 or more »). Le texte compilé est anglais (ADR 0206) ; le corpus
porte une face anglaise par carte (ADR 0208) ; certaines cartes changent leur coût sur le terrain (« This Character
gains +12 cost »).

## Décision

Une carte répond à une description sur ses caractéristiques **imprimées**, telles que le corpus les stocke, sur sa
**face anglaise** pour le nom et les types ; les filtres lus sont `name`, `name_including`, `type`, `type_including`,
`other_than`, `cost`, `base_cost`, `power`, `base_power`, `color`, `attribute`, `has_keyword` et leurs `any`, niés ou
non ; tout autre filtre ou catégorie rend la description **non lue**, nommée par sa forme, et aucune carte n'est dite y
répondre ou non.

## Conséquences

- Une valeur modifiée en partie n'est pas lue : sur le deck Koala, les neuf conditions « a Character with a cost of 12
  or more » ne trouvent aucune carte (`unmatched`) alors que trois cartes du deck gagnent +12 de coût sur le terrain.
- La même lecture sert aux deux KPI (`Kpi/OnePieceCardDescription`) : une forme de plus s'ajoute une fois.
- `OnePiecePopulationCard` porte le nom et les types anglais ; aucun KPI existant ne les lit.

## Corps

Le brief, mot pour mot : « **Enchaînements** : une paire (A, B) entre cartes DISTINCTES du deck quand un effet de A
désigne une carte que B est — A la cherche, la joue depuis la main / la Défausse / le deck, ou demande qu'elle soit en
jeu (condition « If you have [B] »). L'appartenance de B à la description se décide sur ses caractéristiques du corpus
(nom, types, catégorie, coût, puissance, couleur). »

## Origine

`docs/tasks/one-piece/E3-analyse-de-deck/2.9-les-kpi-qui-lisent-l-effet-compile-second-lot.md` ;
`src/Plugin/OnePieceCardGame/document/deck-analyse/kpi-search.md#description`.
