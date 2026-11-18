# ADR 0242 — Le lexique du compilateur One Piece 1.22 : trois noms sans virgule, « a total of », et trois familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.16-op-13.md`

## Contexte

La E4/5.1.16 mène `OP-13` à zéro reste `unnamed`. Deux formes du Set sont lisibles dans le schéma 1.8 sans que le
lexique ait de quoi les reconnaître : « If your Leader is [Sabo], [Portgas.D.Ace] or [Monkey.D.Luffy] » (`OP13-016`),
trois noms sans virgule devant « or », quand le lexique ne connaît que « {name}, {name}, or {name} » (1.9, ADR 0225) ;
« If you have a total of 2 or more given DON!! cards » (`OP13-112`, et `OP12-015`, `OP12-024`, `ST31-003`,
`ST31-004`), la famille `group_total` que la E4/5.1.15 avait nommée après avoir mesuré puis retiré la forme « a total of
{n} » du sélecteur, qui lisait aussi à tort le total de deux joueurs (`OP04-116`, `OP09-114`, `OP11-114`) et de deux
zones (`OP04-040`). Trois restes du Set n'ont pas de famille au registre : une carte désignée par la phase où elle a été
placée (`OP13-003`), une relative après deux groupes coordonnés par « and » dont la portée est une question de sens
(`OP13-064`), un effet exécuté au début de la partie (`OP13-079`). La règle 3 du découpage veut qu'un contrat livré ne
change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**`selector:name` gagne la forme « {name}, {name} or {name} »**, la liste de trois noms sans virgule devant « or » :
une seule valeur `any`, comme la forme à virgule.

**Le repli `total` entre au lexique**, de genre `read`, son seul marqueur « a total of », rattaché au dictionnaire
`predicates` comme `only` : le lecteur de conditions (`GroupTotal`) ne le lit qu'après le sujet `you` SEUL et la forme
de `has`, l'objet une sélection comptée lue en entier — une quantité imprimée, ni propriétaire, ni zone, ni anaphore —,
la feuille finissant sur une ponctuation. La feuille est celle de « If you have 2 or more given DON!! cards », le
marqueur dans la source de l'objet et de sa quantité. Le total de deux joueurs et celui de deux zones ne sont pas lus.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.22, `card-ledger.json` et `CardLedger.schema.json` en
1.14** : trois familles entrent, chacune avec sa carte et ce qui la débloquerait — `placed_in_phase` (`OP13-003`, la
montée 1.9 proposée), `shared_relative` (`OP13-064`, une question de sens) et `game_start_effect` (`OP13-079`, la montée
1.9 proposée) ; `group_total` dit au présent ce qui la lit.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : six changent (`OP13-016`, `OP13-112`, `OP12-015`, `OP12-024`, `ST31-003`, `ST31-004`),
  aucune carte ne recule, aucune carte des listes de deck ne change d'artefact ; `OP04-116`, `OP09-114`, `OP11-114` et
  `OP04-040` sont inchangés. La fixture d'or `OP-12/OP12-015.json` bouge pour cette raison. Les mesures sont dans la
  fiche E4/5.1.16.
- `instruction.md`, `lexicon.md`, `selector.md` et `op-13.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.16, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.16-op-13.md`, section « Livrée ».
