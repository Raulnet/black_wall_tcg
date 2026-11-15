# ADR 0186 — Le schéma du corpus One Piece passe en 1.1

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Fable, sur la mesure de la E1/2.1.1, par l'[ADR 0178](0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md) qui laisse les ⚖️ d'étape à leur recommandation — rédigé par l'agent
**Task** : `docs/tasks/one-piece/E1-corpus-et-mots-clefs/2.1-onepiececardnormalizer.md`

## Contexte

Le schéma 1.0 du corpus normalisé (`src/Plugin/OnePieceCardGame/Resources/Schema/Cards.schema.json`, E1/1.2) exigeait
un coût entier pour un Personnage, un Événement et un Lieu. La 2.1.1 a lu le Set OP-16 entier : l'Événement
`OP16-020` imprime un coût `-`, et dix Personnages impriment un texte `-`. Le normaliseur (2.1), qui rend un `-` par
`null`, aurait produit un document que le schéma refuse à tort.

## Décision

Le schéma passe en **1.1** : pour une catégorie qui PEUT porter un coût (Personnage, Événement, Lieu), le coût est
un entier **ou `null`** quand la carte imprime `-` ; il reste `null` obligatoire pour un Leader et une carte DON!!.
Un texte imprimé `-` est `null` — ce que le type `["string", "null"]` de la 1.0 permettait déjà, et que la 1.1 dit.
Aucun autre refus à tort n'a été trouvé par la mesure du normaliseur sur OP-16 (119 cartes, schéma 1.1 : zéro erreur).

## Conséquences

- **Ce que le règlement permet** : 2.7.5 dit « *Seules les cartes Personnage, les cartes Événement et les cartes Lieu
  possèdent un coût* » — quelles catégories ONT un coût, pas que chacune en imprime un ; aucune règle du chapitre 2
  ne dit ce que vaut un coût non imprimé, et le schéma ne l'écrit pas : `-` n'est pas `0`. Pour le texte, 2.8.5
  nomme « *une carte sans texte de carte* ».
- Le refus « Lieu sans coût » de `CardsSchemaTest` devient une **acceptation** (un coût `null` est admis pour les trois
  catégories) et un refus d'une autre nature : un `-` laissé tel quel en coût (chaîne) est refusé, comme tout ce que
  le normaliseur n'a pas converti.
- `getConvertedCost()` de `CardOnePiece` rend `cost ?? 0` (E1/1.1) : c'est la réponse de l'entité au calcul d'une
  courbe, pas une valeur du corpus ; elle n'est pas touchée.
- **Ce qu'un document 1.0 signifie** : seule la fixture `tests/Plugin/OnePieceCardGame/Fixtures/cards.normalized.sample.json`
  en existait ; elle est réécrite en 1.1 (version, et ses cartes dans l'ordre des numéros, celui que le normaliseur
  produit). Aucun corpus 1.0 n'a été écrit ni importé.

## Corps

**E1-13 — Le schéma du corpus en 1.1** (relevé de la 2.1.1) : un coût ou un texte imprimé `-` devient `null` ;
recommandation prise, la 2.1 l'écrit avec son ADR.

## Origine

`docs/tasks/one-piece/E1-corpus-et-mots-clefs/README.md`, ⚖️ E1-13, au commit `11d43f0b` — recopié mot pour mot.
