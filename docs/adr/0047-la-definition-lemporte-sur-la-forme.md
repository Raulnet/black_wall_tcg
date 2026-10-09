# ADR 0047 — La définition l'emporte sur la forme : un texte qui égale la définition d'un mot-clef EST ce mot-clef

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-05
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-78)
**Task** : `docs/tasks/task-78-les-formes-longues-d-un-mot-clef.md`

## Contexte

Trois sets ont précédé le mot-clef que le quatrième a introduit, et leurs cartes écrivent en toutes
lettres ce que le texte de rappel du mot-clef dit entre parenthèses. La grammaire les lisait comme
deux choses différentes, et tout ce qui compte des nœuds — le moteur, la couverture, le backlog,
l'index d'interactions, les KPI — les voyait différentes.

```
135.2.d.3. The presence, absence, or exact wording of reminder text has no effect on game function.
440.1.     Burning is the act of moving cards from the top of a player's Main Deck to their trash.
440.2.     This action is formatted as "Burn X."
436.1.     [Predict X — look at the top X cards of your Main Deck, recycle any number, put the rest
           back in any order]
826.3.     It is functionally short for "I must be assigned lethal damage after any other unit with
           the same controller as me that does not have [Backline] during the Combat Damage step."
```

La 440.1 définit le Burn par l'**acte**, la 440.2 par la **forme**. Les deux lectures ne rendent pas
le même verdict sur `Minefield` (sfd-212-221, « *When you conquer here, put the top 2 cards of your
Main Deck into your trash.* »), qui n'imprime pas le crochet.

## Décision

**La définition l'emporte sur la forme.** Un texte de règle qui égale la définition d'un mot-clef
**est** ce mot-clef, et la grammaire le **normalise** — elle réécrit la ligne dans la forme courte
et laisse la grammaire existante la lire, de sorte que le nœud produit soit celui du mot-clef, par
le même code.

## Conséquences

- **Lire la 440.2 comme une condition ferait de `Minefield` un déplacement de cartes qui ne
  déclenche jamais « *when you burn* »** ; lire la 440.1 en fait un Burn. C'est le sens de la
  décision, et il vaut à l'identique pour la 436.1 et la 826.3.
- **Ce n'est PAS la 135.2.d.3 mais son miroir.** Cette règle dit qu'un *rappel* n'a aucune fonction
  de jeu ; ici le rappel **est** la définition, donc un texte de règle identique au rappel dit la
  même chose. La conséquence pratique est inverse et il ne faut pas la confondre : la normalisation
  s'applique au texte de règle et **jamais** au rappel — sinon `Kennen, Storm of Shuriken`, qui
  imprime `[Burn 2]` *et* son rappel, gagnerait un second Burn.
- **La stance « offrir moins que la règle, jamais plus » ne s'applique pas ici**, et c'est le point
  qui distingue cette décision de tous les refus du moteur. Cette stance protège contre un moteur
  qui promettrait un texte qu'il n'exécute pas ; ici le risque est **dans l'autre sens** — une
  écoutante « *when you burn* » qui **manquerait** `Minefield` jouerait faux sans qu'aucun rapport
  ne le voie.
- **Ce que ça ne décide pas** : aucune écoutante `burn` n'existe au corpus (0 nœud), donc la
  conséquence en partie est vide aujourd'hui. Ce qui change est **l'identité du fait** dans tout ce
  qui lit les artefacts.
- **La normalisation se TRACE** (⚖️ n°2, tranché par la règle de `docs/CARDAST.md`) : le nœud produit
  porte `normalizedFrom: "long_form"`, schéma CardAst **2.157**. Le nœud est celui du mot-clef au
  byte près — c'est le but —, donc ce champ est la **seule** chose qui distingue `Minefield` de
  `Kennen, Storm of Shuriken`, et sans lui « un chantier ne se suit pas au grep » (leçon de la
  task-77). Le champ est **absent** quand la carte imprime la forme courte, jamais `printed` : une
  absence dit « la question ne se pose pas », et fabriquer une seconde valeur affirmerait une
  provenance sur 1 180 artefacts que personne n'a mesurée.
- **Le texte n'a pas changé, donc `computedFromRulesTextHash` ne bouge pas** : c'est la version du
  schéma qui dit que l'artefact a changé.
- **Deux gardes, et ils doivent se confronter.** `riftbound:keywords:long-forms` **cherche** sans
  rien déclarer (il part des rappels imprimés au corpus) ; `LongFormNormalizer` **déclare** trois
  motifs. Les deux peuvent diverger le jour où un set imprime une quatrième formulation — c'est le
  seul risque du dispositif —, donc `LongFormNormalizationTest` exige qu'ils nomment exactement les
  mêmes cartes, dans les deux sens.
- **Le règlement va plus loin que la décision sur une carte**, et il vaut d'être connu : la 465.2.c.8
  et la 465.2.c.9 nomment `Caitlyn, Patrolling` **« *with the Backline ability* »** dans leurs propres
  exemples. Sur celle-là, la décision n'est pas une interprétation — c'est ce que le règlement écrit.

## Corps

*(la décision est écrite ici pour la première fois — il n'y a pas de texte antérieur à recopier.)*

## Origine

Rédigé pour la task-78, tranche 2. Décision prise par Raulnet le 2026-09-05 au cadrage de la task
(« *on peut appliquer ta première recommandation, normaliser la grammaire* »).
