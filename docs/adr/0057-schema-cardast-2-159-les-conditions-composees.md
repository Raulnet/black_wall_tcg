# ADR 0057 — Schéma CardAst 2.159 — `TriggerNode.alternatives`, UNE capacité et N conditions (383.2.a)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°1, n°2 et n°3 de la task-95 (options A), confirmés par Raulnet le 2026-09-07
**Task** : `docs/tasks/task-95-les-conditions-composees-dun-declencheur.md`

## Contexte

```
383.2.    Triggered Abilities have a Condition and an Effect.
383.2.a.  The Condition is the clause with When, At, or the Nth Time.
383.3.a.3 … Ornn, Blacksmith reads "When you play me or when I hold, look at the top 4 cards of
          your Main Deck…" …
383.1.    … An ability triggers once for each time its condition is met …
434.1.a.1 One card will be designated as the one being Attached … The other will become the
          Top-Most Card.
```

La 383.3.a.3 cite Ornn **mot pour mot comme UNE capacité** dont la Condition tient deux clauses. Le
règlement ne dit pas comment les séparer, et c'est ce vide que la grammaire héritait :
`TriggerClauseParser` ne compose que « *or VERBE* » — des ÉVÉNEMENTS sous un seul sujet — donc
« *or when **I** hold* », qui écrit un second sujet, tombait dans le leftover et **disparaissait en
silence**. Mesuré au site `TriggerClauseParser::subjectRestriction` : **20 cartes sur 8 phrasings**.

`Teemo, Strategist` (ogn-121-298) en est la forme aggravée, et c'est elle qui rend l'affaire
urgente plutôt que cosmétique : « *When I defend **or I'm played from [Hidden]*** » perdait sa
seconde clause **et** recollait le « *from [Hidden]* » de la clause perdue sur la clause gardée, en
`restrictions[]`. Une carte qui imprime « ou » affirmait « et » — donc elle n'aurait jamais
déclenché sur une simple défense.

## Décision

### 1. `TriggerNode.alternatives[]`, jamais deux capacités (⚖️ n°1, option A)

`TriggerNode` gagne une clef **optionnelle** `alternatives`, une liste de `TriggerAlternativeNode`
portant chacun ses propres `{events, logic, reference, subject}` — donc ses propres
`subject.restrictions`. Les champs de tête restent la **première** condition, si bien qu'un artefact
2.158 se lit « une seule condition » sans conversion.

**L'option B — scinder en DEUX capacités `triggered` de même effet — est refusée** pour une raison
d'adressage : le RANG d'une capacité est une **adresse** que les snapshots portent
(`sourceAbilityIndex` schéma Boardgame 1.22, `delayedAbilityIndex` 1.39), donc une scission
déplacerait toute capacité qui suit sur la carte. Et la 383.3.a.3 lit Ornn comme une capacité.

**La clef est ABSENTE et jamais `[]`** quand la clause n'écrit qu'une condition — le régime de
`useRestriction` et de `replacesPrevious` —, ce qui laisse les ~400 déclenchements du corpus
inchangés au byte près. Mesuré : **25 artefacts sur 1 180** ont bougé.

**Le connecteur imprimé n'est pas stocké.** `Sett, Brawler` (ogn-164-298) écrit « *and when I
conquer* », Ornn « *or* », et la 383.1 fait partir la capacité « *once for each time its condition
is met* » : ce sont deux conditions dont chacune suffit. Enregistrer le mot ferait croire à une
conjonction qu'aucune règle ne demande.

### 2. « *me or another Dragon* » est DEUX alternatives sur le MÊME événement (⚖️ n°2, option A)

`Gentle Gemdragon` (unl-104-219) écrit un verbe et deux objets. La seconde alternative reprend les
événements de la tête et ne diffère que par son sujet — `filtered {tags: [Dragon], excludes: self}`
— la 383.1 faisant partir la capacité une fois par condition remplie : jouer Gemdragon ne remplit
que la première.

**L'option B — une cinquième valeur d'`object` (`self_or_filtered`) — est refusée** : ce schéma a
déjà écrit puis retiré une cinquième valeur (`none`), et le détecteur devrait comparer deux choses
sous un mot.

### 3. « *attach an Equipment to me* » est un PARTICIPANT (⚖️ n°3, option A)

`TriggerRestrictionNode` gagne une **septième** sorte, `participant`, portant un `TargetNode` — la
seule des sept à porter un objet, les six autres étant des mots. Le sujet est `self` : la 434.1.a.1
fait de « me » le **Top-Most**, donc c'est lui que le fait atteint ; l'Equipment n'est pas ce à quoi
le fait arrive mais ce **avec quoi** il arrive, c'est-à-dire une circonstance.

**L'option B — sujet `filtered` sur l'Equipment — est refusée** : le « *to me* » serait perdu en
entier et la carte partirait sur n'importe quelle attache, n'importe où.

Deux cartes, mesurées, seules écoutantes d'`attach` au corpus : `Aphelios, Exalted` (sfd-049-221) et
`Jax, Unrelenting` (sfd-119-221), avec leurs réimpressions.

## Conséquences

- `report-gaps` — le site `TriggerClauseParser::subjectRestriction` descend de **38 à 13 cartes**,
  et aucun site n'est retiré : ce qui reste est nommé (7 lieux hors vocabulaire, 5 conditions sur la
  source, 1 objet qu'aucun `TargetNode` ne dit) ;
- **une grammaire qui dit plus ne fait pas jouer le moteur davantage** : la couverture est
  **identique** (64 / 353 / 763) au commit qui livre la grammaire, et `trigger_subject_unknown`
  passe de 31 à 6 cartes en changeant de camp, pas en s'ouvrant ;
- un défaut ANTÉRIEUR est réparé au passage et il vaut d'être nommé :
  `TriggerSubject::fromReference()` **jetait** les `restrictions` sur une référence de rôle `self`
  (`#les-restrictions-suivent`). C'est ce qui faisait disparaître le « *from [Hidden]* » de
  l'alternative de Teemo, et c'était déjà faux avant cette task pour toute clause de cette forme ;
- `AwaitingKind`, `SuspensionStage` et le schéma **Boardgame** ne bougent pas : un rang de capacité
  reste un rang, ce qui est toute la raison du ⚖️ n°1.
