# ADR 0198 — Le format de liste One Piece est celui de onepiecetopdecks

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *J'ai rajouté des decks pour OnePiece dans .local/OnePiece/Decks, avec le bon format qu'on retrouve sur le site https://onepiecetopdecks.com/deck-list/* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E2-construction-de-deck/2.1.1-le-format-de-liste-de-onepiecetopdecks.md`

## Contexte

⚖️ E2-3 avait été tranché sans liste réelle ([ADR 0193](0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md)) :
une ligne par carte, `4xOP16-001`. Raulnet dépose quatre listes réelles ; leur forme est un tableau JSON de chaînes,
le nom du deck d'abord, puis un numéro de carte par exemplaire.

## Décision

Le format de liste de référence est ce tableau JSON. Le format à lignes reste lu : il sert la vue Texte d'un deck et
les listes de démonstration.

## Conséquences

- Le parseur reconnaît la forme d'un texte à son premier caractère ; les deux formes rendent le même résultat.
- Trois des quatre listes réelles nomment des cartes absentes de la liste officielle française (Sets `OP-01` à
  `OP-08`, `ST-01` à `ST-14`) : elles ne s'importent pas tant que ⚖️ E1-10 est ouvert. Vérifié le 2026-11-15 : la
  liste officielle française ne sert pas ces Sets, même demandés par leur identifiant.

## Origine

`.local/OnePiece/Decks/`, déposé le 2026-11-15.
