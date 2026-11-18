# ADR 0238 — Le lexique du compilateur One Piece 1.18 : « either », et deux familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.12-op-09.md`

## Contexte

La E4/5.1.12 mène `OP-09` à zéro reste `unnamed`. Une de ses formes tient dans le schéma 1.8 mais n'a pas de marqueur
au lexique : deux sujets que « either » annonce, joints par « or » (« if **either you or your opponent** has 0 Life
cards », `OP09-118` ; trois cartes du corpus avec `P-104` et `P-107`). Deux autres restes n'ont pas de famille au
registre : un complément imprimé après la seconde branche d'une alternative entre deux descriptions d'une même
catégorie (« {Cross Guild} type Character card or Character card with a type including "Baroque Works" **with a cost of
5 or less** », `OP09-046`), dont le sens — borne-t-il les deux branches ? — est une question posée à Raulnet ; et une
liste de mots-clefs donnés que ferme « or » (« gains [Double Attack], [Banish] **or** [Blocker] », `OP09-084`), que le
parseur lisait comme si la carte les gagnait tous, une lecture résolue et fausse. La règle 3 du découpage veut qu'un
contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**Le lexique gagne le repli `read` `either`** : « either » devant le premier de deux sujets que joint le connecteur
« or » en annonce l'alternative, celle que « or » dit seul ; le parseur de conditions ne lit le marqueur qu'en tête
d'une condition, comme une composée `or` de deux feuilles.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.18, `card-ledger.json` et `CardLedger.schema.json` en
1.10** : deux familles entrent, chacune avec sa carte et ce qui la débloquerait — `trailing_complement` (`OP09-046`, une
question de sens pour Raulnet : si le complément vaut pour les deux branches, le schéma 1.8 le porte ; sinon, la
famille `alternative_in_group` de la montée 1.9) et `alternative_grant` (`OP09-084`, une alternative d'instructions à
décider, `grants` disant ce qui est donné, tout entier).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : `OP-09` passe à zéro `unnamed`. Deux cartes reculent, délibérément : « gains [Double
  Attack], [Banish] or [Blocker] » (`OP09-084`) et « gains [Rush], [Banish] or [Unblockable] » (`OP18-085`) donnaient
  les trois mots-clefs, un nœud résolu et faux ; elles passent de traitées à non lues, nommées `alternative_grant`.
  Aucune carte des listes de deck ne change d'artefact. Les mesures sont dans la fiche E4/5.1.12.
- `instruction.md`, `lexicon.md` et `op-09.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.12, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.12-op-09.md`, section « Livrée ».
