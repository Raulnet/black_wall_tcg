# ADR 0240 — Le lexique du compilateur One Piece 1.20 : « colors include », « effects of », et quatre familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.14-op-11.md`

## Contexte

La E4/5.1.14 mène `OP-11` à zéro reste `unnamed`. Deux de ses formes tiennent dans le schéma 1.8 mais n'ont pas de
forme au lexique. Gear Two (`OP11-080`) imprime « If your Leader's **colors include blue** », la face française « Si
votre Leader contient la couleur bleue » : une carte de plusieurs couleurs est considérée comme possédant chacune
d'elles (2.3.5), et le lexique lit déjà « your Leader's type includes "X" » comme le prédicat `includes` et son filtre.
Smoker (`OP11-005`) imprime « This Character cannot be K.O.'d **by effects of Characters without the ＜Special＞
attribute** » : les cartes dont l'effet est la cause, imprimées après le nom de l'effet, que `Cause.of` porte depuis le
schéma 1.7 (« using a Character's effect ») ; aucune forme ne lisait « of » après un effet. Quatre autres restes n'ont
pas de famille au registre : le choix d'un nombre (« Choose a cost and reveal 1 card … If the revealed card has the
chosen cost », six cartes, 1.3.5) ; une condition sur tous les Personnages d'un joueur (« If you only have Characters
with a type including "GERMA" »), dont le sens sans Personnage est une question posée à Raulnet ; une condition de trois
feuilles imprimée en liste (« If your Leader has the {Fish-Man} type, you have 3 or less Life cards and your opponent has
5 or more rested cards, … ») ; une anaphore par participe postposé (« the 1 Character played by this effect »). La règle
3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`selector:color` gagne la forme « colors include {color} »**, avec sa seule carte (`OP11-080`) : un filtre qui imprime
lui-même son verbe après un sujet possessif, comme « type includes {quote} » ; la condition porte le prédicat `includes`
et le filtre `color`.

**Le repli `effect_possessor` entre au lexique**, de genre `read`, son seul marqueur « of », rattaché au dictionnaire
`causes` : le lecteur de causes le lit après un groupe de la catégorie `effect` sans déterminant, quantité ni filtre, et
la sélection qui le suit est `Cause.of`. Il n'est pas rattaché au sélecteur, dont « of » précède des formes dans d'autres
sens (« the same number of cards ») : rattaché là, le repli s'appliquerait à toutes ses formes.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.20, `card-ledger.json` et `CardLedger.schema.json` en
1.12** : quatre familles entrent, chacune avec sa carte et ce qui la débloquerait — `chosen_value` (`OP11-066`, la
montée 1.9 proposée), `only_have` (`OP11-046`, une question de sens posée à Raulnet), `condition_list` (`OP11-023`, une
lecture du segmenteur, sans montée) et `postposed_participle` (`OP11-092`, une lecture du parseur de sélecteurs, sans
montée).

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : `OP-11` passe à zéro `unnamed`, aucune carte ne recule, aucune carte des listes de deck ne
  change d'artefact. La forme « effects of » fait aussi passer `OP14-003` (« by effects of your opponent's Characters
  with 5000 base power or less »). Les mesures sont dans la fiche E4/5.1.14.
- `instruction.md`, `lexicon.md` et `op-11.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.14, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.14-op-11.md`, section « Livrée ».
