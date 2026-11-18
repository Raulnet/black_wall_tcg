# ADR 0241 — Le lexique du compilateur One Piece 1.21 : « only have », et trois familles

**Date** : 2026-11-18
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet (« tu peux enchaîner les tasks ») ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.15-op-12.md`

## Contexte

La E4/5.1.15 mène `OP-12` à zéro reste `unnamed`. La question de sens que la E4/5.1.14 avait posée sur « If you only
have Characters with a type including "GERMA" » (Vinsmoke Yonji `OP11-046`) est tranchée par l'ADR 0262 pour la forme
« If the only Characters on your field are {Impel Down} type Characters » (`OP16-022`) : la condition demande au moins
un Personnage, et tous du type nommé. Fable demande d'écrire « you only have X » dans la MÊME représentation que « the
only X … are … », pour qu'une seule règle s'applique ; le lexique n'a aucun marqueur pour « only » entre un joueur et
`have`. Trois restes d'`OP-12` et d'`OP-11` n'ont pas de famille au registre : un compte imprimé « a total of N » devant
un seul groupe (« If you have a total of 2 or more given DON!! cards »), lisible dans le schéma 1.8 mais dont la forme
au lexique lirait à tort le total de deux groupes comme un seul — mesuré, puis retiré ; un fait passé dont le verbe a un
objet (« If this Leader battles your opponent's Character during this turn »), que ni `ConditionLeaf.duration` (une
durée ATTENDUE) ni le filtre `past_event` (un verbe et une durée) ne portent ; une condition imprimée après « This
effect can be activated when » derrière une fenêtre entre crochets (`OP11-043`). La règle 3 du découpage veut qu'un
contrat livré ne change que par version et ADR. Le schéma `CardAst` reste 1.8.

## Décision

**Le repli `only` entre au lexique**, de genre `read`, son seul marqueur « only », rattaché au dictionnaire
`predicates` : le lecteur de conditions le lit après le sujet `you` d'une feuille, devant la forme de `has`, l'objet une
sélection de Personnages filtrés lue en entier ; la feuille porte le sujet `all` `character` de la zone `field` de
`your`, le prédicat `is` et l'objet imprimé — la représentation de `OP16-022`.

**`lexicon.en.json` et `Lexicon.schema.json` montent en 1.21, `card-ledger.json` et `CardLedger.schema.json` en
1.13** : trois familles entrent, chacune avec sa carte et ce qui la débloquerait — `group_total` (`OP12-015`, une
lecture à écrire avec une garde, sans montée), `past_event_object` (`OP12-020`, la montée 1.9 proposée) et
`declared_condition` (`OP11-043`, une décision) ; `only_have` dit au présent ce qui l'a lue et ce qui reste.

## Conséquences

- Aucun schéma `CardAst` ne bouge (1.8).
- Les artefacts régénérés : `OP-12` passe à zéro `unnamed`, aucune carte ne recule, aucune carte des listes de deck ne
  change d'artefact. « you only have » fait passer `EB03-038`, `OP13-095` et `OP18-087`, et lit la condition
  d'`OP11-046` et d'`OP17-118`. Les mesures sont dans la fiche E4/5.1.15.
- `instruction.md`, `lexicon.md` et `op-12.md` portent les lectures et les restes nommés.

## Corps

*(rédigé directement pour la E4/5.1.15, sans texte antérieur à recopier : le corps est la décision ci-dessus.)*

## Origine

`docs/tasks/one-piece/E4-compilateur/5.1.15-op-12.md`, section « Livrée ».
