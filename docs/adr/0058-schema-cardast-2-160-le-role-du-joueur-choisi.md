# ADR 0058 — Schéma CardAst 2.160 — `TargetNode.playerRole`, « *a player* » n'est pas « *an opponent* » (355.9.a)

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : écart au cadrage de la task-97, décidé par l'agent d'implémentation et soumis à Raulnet
**Task** : `docs/tasks/task-97-choisir-un-joueur.md`

## Contexte

```
355.9.a.  A target is a valid choice if it meets all of the following requirements … It is a
          permanent or rune on the board, a spell or ability on the chain, A PLAYER or zone, or
          specified explicitly or implicitly as being in some other zone.
740.2.a.  An opponent is any player that is not you or your teammate.
```

Le cadrage de la task-97 pose son ⚖️ n°1 en ces termes : la forme `player` de `TargetRequirement`
porte « `controller: opponent | any` », « *an opponent* » en Duel n'ouvre aucune question et
« *a player* » ouvre l'attente. Il constate **dans la même page** que « le `choose` de joueur a
partout la même forme brute : `filter: {}`, `determiner: a`, `zone: null` ».

Les deux phrases ne peuvent pas être vraies ensemble. Un joueur n'a ni classification, ni Location,
ni tag : `TargetPhraseParser` rend `null` sur « *a player* » comme sur « *an opponent* », et les
douze impressions du corpus produisent le **même `TargetNode` byte pour byte**. Mesuré : deux cartes
écrivent « *a player* » (`Bewitching Spirit` unl-121-219, `Blade Twirler` ven-002-166), onze
écrivent « *an opponent* », et rien dans l'artefact ne les sépare.

**Deviner depuis le filtre vide est expressément interdit par la grammaire elle-même** —
`SequenceEffectParser` écrit depuis la task-05 que « *le caractère joueur doit être ENREGISTRÉ au
parse, pas déduit de l'AST* : le schéma modélise les joueurs comme des rôles de `ReferenceNode`,
jamais comme des cibles filtrées, donc "an opponent" ressort avec un filtre vide — indiscernable
d'un filtre qui a échoué à parser ». `Sabotage` porte les deux cas dans la même séquence.

## Décision

`TargetNode` gagne une clef **optionnelle** `playerRole`, vocabulaire fermé à deux valeurs (`any`,
`opponent`), émise par le seul site de grammaire qui mint une désignation de joueur
(`SequenceEffectParser::playerRoleChosen()`). Le schéma passe de **2.159 à 2.160**.

**C'est un ÉCART au cadrage, qui écrivait « schéma CardAst inchangé »**, et il est assumé plutôt que
contourné. Les deux façons de le respecter étaient toutes deux fausses :

- **tout lire comme « *a player* »** laisserait le contrôleur se désigner **lui-même** sur les onze
  cartes qui disent « *an opponent* » — c'est-à-dire appliquer PLUS que la carte, le sens non sûr
  que ce dépôt refuse depuis la task-43 ;
- **tout lire comme « *an opponent* »** retirerait aux deux autres un choix que la règle leur
  donne — moins que la carte, ce qui est le côté sûr, mais ce serait aussi retirer d'un coup le
  producteur de la troisième forme de `detail` que le ⚖️ n°1 demande.

**La clef est ABSENTE et jamais `null`** sur les ~1 500 sélections d'objet du corpus, le régime de
`unrecordedRestriction` et de `fromAmong` : un artefact 2.159 se relit donc « cette sélection
désigne un objet » sans conversion. Mesuré : **13 artefacts sur 1 180** la portent.

**Elle dit DEUX choses d'un seul champ**, et c'est délibéré : *que* la sélection désigne un joueur —
ce que `filter` ne peut pas dire — et *lequel*. Deux champs auraient permis d'écrire un rôle sans le
marqueur, c'est-à-dire un état que rien ne relit.

## Conséquences

- côté moteur, `TargetRequirement::$playerRole` est le **huitième** champ et le seul EXCLUSIF : posé,
  `cardTypeIds` est vide et tout autre critère fait **lever** le constructeur — un joueur n'a aucune
  propriété d'objet, donc un critère posé à côté ne décrirait aucune population ;
- le refus `targeting_effect: choose:filter:no_type` (**12 cartes**) quitte la table de couverture,
  et ce qui reste sous ce nom est **une** carte — le second `choose` d'`Ashe, Focused` (« *a card
  revealed this way* »), qui est un vrai trou de grammaire et non un joueur ;
- `AwaitingKind` ne gagne aucune valeur (la stance du ⚖️ n°1 de la task-83) et **le schéma Boardgame
  ne monte pas** : un joueur choisi est un choix figé de l'item (355.15), écrit dans `choices` sous
  `player:{siège}` — une valeur de plus dans un champ opaque par contrat, comme la déclaration d'un
  coût additionnel (task-82) ;
- le corpus bouge de **13 artefacts**, purement additifs, et `report-unresolved` comme
  `report-unparsed` sont inchangés.
