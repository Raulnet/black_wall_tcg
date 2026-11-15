# Les listes de deck One Piece — les deux formes lues

Ce dossier porte une liste de deck par fichier `.txt`, en UTF-8, dans l'une des deux formes ci-dessous
([fiche E2/1.2](../../../../../docs/tasks/one-piece/E2-construction-de-deck/1.2-les-sections-d-un-deck-one-piece-et-son-format-de-liste.md),
[fiche E2/2.1.1](../../../../../docs/tasks/one-piece/E2-construction-de-deck/2.1.1-le-format-de-liste-de-onepiecetopdecks.md),
[ADR 0198](../../../../../docs/adr/0198-le-format-de-liste-one-piece-est-celui-de-onepiecetopdecks.md)). Le parseur
reconnaît la forme au premier caractère du texte : `[` ouvre la forme JSON, tout le reste est la forme à lignes. Les
sections stockées sont celles de `Deck/OnePieceDeckSection` : `leader` et `main` (Règles complètes 5.1.2).

## La forme JSON — celle de onepiecetopdecks, la référence

- Un tableau JSON de chaînes : `["Nom du deck","OP12-081","OP17-084","OP17-084",…]`.
- Le premier élément est le nom du deck ; chacun des suivants est un numéro de carte, **un par exemplaire** : les
  répétitions s'additionnent et ne sont pas signalées.
- Un élément qui n'est pas un numéro de carte est refusé avec sa **position** dans le tableau (le nom est l'élément 1) :
  le rapport dit « élément 7 », jamais « ligne 7 ».
- Un JSON invalide, un tableau vide ou un premier élément qui n'est pas un nom refusent la liste entière.

## La forme à lignes — celle de la vue Texte et des démonstrations

- La première ligne non vide est `# Nom du deck`.
- Une ligne par carte : `4xOP16-001` ou `4 OP16-001` — la quantité, puis le numéro de carte. Un nom après le numéro
  est toléré et ignoré (`4xOP16-001 Nom`). Deux lignes du même numéro s'additionnent, et le rapport le dit.
- Les lignes vides et celles qui commencent par `//` sont ignorées.

## Dans les deux formes

- Le Leader est la carte dont la catégorie est Leader, où qu'elle soit dans la liste.
- Aucune entrée ne nomme une DON!! : le deck DON!! (dix cartes, 5.1.2) est un fait du jeu, pas une section.
- Un numéro désigne la **carte**, jamais une impression : `OP16-001_p1` est refusé
  ([ADR 0191](../../../../../docs/adr/0191-une-ligne-de-carte-one-piece-par-impression-les-sets-sont-ceux-du-selecteur.md)).

## Ce que le dossier porte

Deux listes de démonstration (`demonstration-*.txt`, forme à lignes) et quatre listes réelles exportées de
onepiecetopdecks (`koala_hand_cream_11_10_2026.txt`, `black_teach_sabotee_yp_11_08_2026.txt`,
`purple_kaido_shimomon_11_12_2026.txt`, `robin_dalen_11_12_2026.txt`, forme JSON, copiées telles quelles). `make db` les importe toutes : une liste qui
nomme une carte absente du corpus fait sortir `onepiece:decks:import` en erreur, et n'entre donc pas ici.

Une liste exportée d'un autre outil qui ne se lit pas ouvre une fiche ; les formes ne s'élargissent pas en silence.
