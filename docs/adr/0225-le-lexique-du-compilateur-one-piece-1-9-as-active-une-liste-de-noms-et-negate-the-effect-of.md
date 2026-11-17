# ADR 0225 — Le lexique du compilateur One Piece 1.9 : « as active », une liste de trois noms et « negate the effect of »

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.2-les-cartes-des-quatre-decks.md`

## Contexte

La seconde tranche de la E4/5.1.2 lit les textes des quatre decks que le moteur en Draft saute pour une cause `ast`.
Trois de leurs formes ne sont pas des formes du lexique 1.8, et aucun mot d'une langue n'entre dans une classe
(`grammar-literals.py`) : le parseur ne peut les lire que si le lexique les porte. La règle 3 du découpage veut qu'un
contrat livré ne change que par version et ADR. Aucune ne demande de champ nouveau : le schéma `CardAst` reste 1.6.

## Décision

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.9.** Un lexique 1.8 signifie ce qui suit : il n'a aucune des
formes ci-dessous.

- **`as active`** (`card-states:active`, `OP17-073`, `OP17-060`, `EB05-031`) : « add up to 1 DON!! card **as active**
  from your DON!! deck » est l'état d'arrivée de la carte DON!! ajoutée, comme `as rested` l'est déjà de
  `card-states:rested`. Le sens est celui de la règle 3.9.3 — une carte DON!! placée dans la zone de Coût y est
  redressée, sauf indication contraire : le texte imprime l'état que la règle donne déjà, et l'artefact le porte
  (`state: active`) plutôt que de le taire. La forme ne change rien à `set {selector} as active` (`set_active`), qui
  reste la forme la plus longue ; après le verbe `set_value`, qui fixe une valeur (4.12.1) et ne prend aucun état,
  l'état lu reste non lu (`_unparsed`) : « set X and Y **as active** » est `set_active` coupé par une coordination,
  qu'aucune forme ne lit.
- **`{name}, {name}, or {name}`** (`selector:name`, `OP17-061`, `PRB02-018`, `ST13-013`) : « [King], [Queen], or
  [Jack] » est **une** valeur `any` de trois noms — le filtre `name` le dit déjà de deux noms joints par `or`, et
  `{type}, {type}, or {type} type` de trois types. La forme sans virgule avant `or` (« [Sabo], [Portgas.D.Ace] or
  [Monkey.D.Luffy] ») n'entre pas : aucune carte des decks ne l'imprime, et elle se mesurera à son tour.
- **`negate the effect of {selector}`** et **`negate the effects of {selector}`** (`instructions:negate`, `EB05-021`,
  `OP09-093`, `OP17-063`, `OP16-117`, `P-100`) : « negate the effect of up to 1 of your opponent's Characters » rend
  invalide l'effet de la carte désignée, pour la durée imprimée (8.2.1.1). Le groupe du trou est la **carte** dont
  l'effet est invalidé : la cible est le `CardEffect` du schéma 1.2, `of` ce groupe, `window` à `null` — l'exemple
  même que le schéma donne de ce champ. Une anaphore qui suit (« … and K.O. **it** », « that Character cannot
  attack ») reprend la carte, jamais l'effet ; l'objet d'un verbe élidé de `negate` (« … Leader **and all of their
  Characters** ») est de même une carte dont l'effet est invalidé.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.6) ; aucune ambiguïté nouvelle n'est déclarée.
- Les artefacts régénérés : aucune carte ne recule dans le registre ; les mesures sont dans la fiche E4/5.1.2.
- `lexicon.md`, `selector.md` et `instruction.md` portent les formes et ce que le parseur en fait.

## Origine

Seconde tranche de la fiche 5.1.2 de l'étape E4 du chantier One Piece (les cartes des quatre decks), le 2026-11-17 :
les formes à lexique que la première tranche avait nommées (« as active », la liste de noms) et la forme que la
réponse de Fable à la question 5 demandait d'écrire (« negate the effect of »).
