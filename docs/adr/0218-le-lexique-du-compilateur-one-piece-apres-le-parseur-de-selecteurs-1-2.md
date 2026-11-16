# ADR 0218 — Le lexique du compilateur One Piece reçoit les formes que le parseur de sélecteurs 1.2 lit en entier

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : la fiche E4/2.3.2 ; **l'ADR lui-même est une décision de Fable** (« toute montée a son ADR »), donnée au rebase de la task — forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/2.3.2-le-parseur-de-selecteurs-sur-le-schema-1-2.md`

## Contexte

Le parseur de sélecteurs apprend les nœuds du schéma 1.2 ([ADR 0216](0216-le-schema-cardast-one-piece-1-2-permet-les-familles-du-set-temoin.md)) :
l'alternative entre deux caractéristiques (`FilterAny`), la valeur lue sur d'autres cartes (`CardValue`), la relative.
Le lexique 1.5 ([ADR 0217](0217-le-lexique-du-compilateur-one-piece-apres-le-schema-1-2.md)) avait écarté deux formes
parce qu'un parseur les aurait lues **fausses** (`{attribute} or {attribute} attribute`, `with both the {type} type
and a {name}`), et ne portait ni le comparateur imprimé avant « power » (« 2000 or less power ») ni « a different
color than ». La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR.

## Décision

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.6.** Un lexique 1.5 signifie ce qui suit : il n'a aucune
des formes ci-dessous, et son repli `negation` ne porte que « without », « without a », « without an ».

- **`with the {attribute} or {attribute} attribute`** (`selector:attribute`, EB05-057) : le parseur la lit en un
  `FilterAny` de deux filtres `attribute` — le schéma n'a pas de `ReferenceAlternatives` pour un attribut ;
- **`with both the {type} type`** (`selector:type`, EB05-005) : le second filtre requis suit, `and a [Trigger]`, une
  forme de `has_keyword` déjà portée ; la forme longue `with both the {type} type and a {name}` n'est pas écrite ;
- **`{n} or less power`, `{n} or more power`, `with {n} or more power`** (`selector:power` et `selector:or_less` /
  `selector:or_more`, OP01-120, OP03-002, ST01-002, OP09-019, ST10-004) : trois ambiguïtés `compound`, le comparateur
  étant imprimé entre le nombre et « power » ; le parseur lit le comparateur candidat d'une forme `compound`, comme
  `between` pour `with a cost of {n} to {m}` ;
- **`color than`** (`selector:color`, OP01-002, EB01-020) et le marqueur **« a different »** du repli `negation` : « a
  different color than the returned Character » est le filtre `color` nié dont la valeur est une `CardValue`.

**`a total of {n}` n'entre pas** : le comparateur qui suit se lit désormais après toute quantité qui finit sur son
nombre, mais le parseur d'instructions coupe « you and your opponent have a total of … » en deux feuilles, dont la
seconde deviendrait une lecture résolue et fausse (neuf cartes, mesuré).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.3) ; `LexiconTest` déclare les trois ambiguïtés nouvelles.
- Les artefacts régénérés : aucun nœud ne descend d'état, les mesures sont dans la fiche E4/2.3.2.
- `lexicon.md` porte les formes, le marqueur et la raison de `a total of {n}`.

## Origine

Fiche 2.3.2 de l'étape E4 du chantier One Piece, livrée le 2026-11-16 ; l'ADR demandé par Fable au rebase sur la
E4/2.4.1.
