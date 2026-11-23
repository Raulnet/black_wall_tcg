# ADR 0351 — Le lexique 1.32 du compilateur One Piece : trois formes lues sans montée

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.30-les-cartes-que-l-ast-retient-au-moteur.md`

## Contexte

Le registre du moteur porte 142 cartes dont un manque a la cause `ast`. La E4/5.1.30 lit, sans montée de schéma
(`CardAst` 1.9), celles dont une forme voisine existe. Trois familles du registre du compilateur se disaient
« lisibles dans le schéma 1.8 » et attendaient un mot du lexique ou une lecture du segmenteur : `activation_clause`
(`OP17-040`), `zone_left` (`OP05-100`), `condition_list` (`OP11-023`). La règle 3 du découpage veut qu'un dictionnaire
ne change que par version et ADR.

## Décision

- **`connectors.json` monte en 1.4** (avec son schéma) : l'entrée `activation` (8.3.1) ferme un coût d'activation
  imprimé SANS deux points (« you may trash 1 card from your hand **to activate this effect.** ») ; elle tient la
  place des deux points, n'est pas un `Link` et ne lie aucune instruction.
- **Le lexique anglais monte en 1.32** (avec son schéma) : la forme « to activate this effect » de
  `connectors:activation` ; la forme active « leave » de `instructions:leave` (4.11), dont l'objet sans préposition
  est la zone quittée, écrite en `from` comme « would be removed from the field ».
- **Une condition imprimée en liste** (« If A, B and C, … ») se lit comme une `ConditionCompound` `and` : le
  segmenteur garde la feuille entre deux virgules quand elle s'ouvre sur le joueur sans « you may », porte un `and` et
  finit sur une virgule qui n'ouvre ni une liste ni `then` ; le lecteur de conditions joint d'une virgule seule.
- **Le registre `card-ledger.json` monte en 1.29** (avec son schéma) : les notes des trois familles disent qu'elles
  sont lues. Aucune famille n'entre ni ne sort.

Le schéma `CardAst` reste 1.9.

## Conséquences

- Trois artefacts changent sur le corpus entier, et eux seuls : `OP17-040`, `OP05-100`, `OP11-023` (`partial` →
  `treated`) ; leurs tests d'or sont rafraîchis. Toutes les formes sont des singletons du corpus anglais.
- La garde du segmenteur est mesurée sur les trois cartes qui impriment « If …, … and …, » avec un corps
  (`EB04-031`, `OP15-058`, `OP16-075`) : aucune ne change.
- `segmenter.md#cout-sans-deux-points`, `#condition-en-liste` et `instruction.md#zone-quittee` portent les lectures.

## Corps

*(rédigé directement pour la E4/5.1.30, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.30-les-cartes-que-l-ast-retient-au-moteur.md`, section « Livrée ».
