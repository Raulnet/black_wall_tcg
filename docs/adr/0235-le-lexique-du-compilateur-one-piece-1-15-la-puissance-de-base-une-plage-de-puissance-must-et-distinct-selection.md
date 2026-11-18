# ADR 0235 — Le lexique du compilateur One Piece 1.15 : la puissance de base, une plage de puissance, « must », et `distinct_selection`

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.9-op-06.md`

## Contexte

La E4/5.1.9 mène `OP-06` à zéro reste `unnamed`. Trois de ses formes tiennent dans le schéma 1.8 et n'ont pas de forme
au lexique : « with **a base power of** 6000 or more » (sept cartes du corpus ; le lexique n'a que « with {n} base
power »), « with **2000 to 5000** power » (trois cartes ; la plage n'a de forme que pour le coût, « with a cost of {n}
to {m} ») et « your opponent **must** place 1 card … » (une carte ; aucun dictionnaire ne lit « must »). Une quatrième,
« Play up to 4 {GERMA 66} type Character cards **with different card names** … » (six cartes), demande un champ que le
schéma n'a pas : `Count.distinct` (1.7) rend distinct un compte, jamais une sélection, et le registre n'a pas de famille
pour elle. La règle 3 du découpage veut qu'un contrat livré ne change que par version et ADR. Le schéma `CardAst` reste
1.8.

## Décision

**`selector:base_power` gagne « with a base power of {n} »** (4.9.2), le comparateur lu après lui comme pour « with a
cost of {n} ».

**`selector:power` et `selector:between` partagent « with {n} to {m} power »** (2.6.1), une ambiguïté `compound` comme
celle du coût : la forme porte le filtre `power` et le comparateur `between`, de bornes `{n}` et `{m}` (`valueMax`).

**Le repli `obligation` entre** (`kind: read`, marqueur « must », dictionnaire `instructions`) : « must » entre un sujet
et le verbe d'une instruction en dit la forme obligatoire, celle que l'absence de « may » dit déjà (8.1.2 : « Quand un
tel mot n'est pas inclus, l'effet doit toujours être activé et appliqué dans la mesure du possible ») ; l'instruction se
lit comme sans le marqueur, `optional` faux. Rien de plus n'est écrit : le marqueur n'a pas de champ, parce qu'il ne dit
rien que l'artefact ne dise déjà.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.15, `card-ledger.json` et `CardLedger.schema.json` en 1.7** :
la famille `distinct_selection` entre, avec sa carte (`OP06-062`, 2.1) et ce qui la débloquerait — un champ
`Selector.distinct` (le même `DistinctId`), proposé pour la montée 1.9, pas pris.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : aucune carte ne recule dans le registre ; `OP-06` passe à zéro `unnamed`, douze cartes
  passent à `treated` dont sept hors d'`OP-06` ; aucune carte des listes de deck ne change d'artefact. Les mesures sont
  dans la fiche E4/5.1.9.
- `selector.md`, `instruction.md`, `lexicon.md` et `op-06.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.9, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.9-op-06.md`, section « Livrée ».
