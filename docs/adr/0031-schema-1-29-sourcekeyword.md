# ADR 0031 — Schéma Boardgame 1.29 — `sourceKeyword`, une capacité que le RÈGLEMENT écrit

**Date** : 2026-09-03
**Statut** : acceptée
**Décideur** : tranché par les règles 816.1.b et 816.3
**Task** : `docs/tasks/task-57-temporary.md`

## Contexte

`[Temporary]` est une capacité déclenchée qu'AUCUN artefact ne porte : sur les 15 porteuses du corpus, 7 impriment le mot-clef et 8 l'accordent.

## Décision

Le champ dit que c'est le MOT-CLEF qui définit la capacité, et `abilityIndex` devient NULLABLE.

## Conséquences

- Un TROISIÈME `AbilitySection` aurait été le geste évident et il est FAUX : la capacité n'est dans aucune des deux listes de l'artefact, et lui en inventer une troisième affirmerait qu'un artefact la contient.
- Deux items de capacité posés sur la Chain sont indiscernables une fois écrits, donc « par quoi celui-ci est défini » n'est lisible nulle part ailleurs.
- Une partie reprise sur un Temporary irait chercher `abilities[null]` et lèverait, ou pire résoudrait la mauvaise capacité.

## Corps

La **1.29** (task-57, 2026-09-03) a élargi **deux** champs et n'en a ajouté qu'un seul de
neuf — parce qu'une capacité **SYNTHÉTISÉE** par le règlement pose une question qu'aucun plateau ne
savait poser : *de quoi cette capacité est-elle faite, quand aucun artefact ne la porte ?*

```
816.1.b. Temporary is functionally short for "At the start of this permanent's controller's
         Beginning Phase, before scoring, kill this."
816.3.   Temporary is a characteristic.
```

- **`ChainItem::$sourceKeyword`** et **`PendingTrigger::$keyword`** — le `TriggeredKeyword` qui
  **ÉCRIT** la capacité, `null` quand elle se lit dans un artefact. C'est la clef neuve, et elle
  arrive avec son corollaire : **`PendingTrigger::$abilityIndex` devient NULLABLE**, parce qu'il
  n'existe **aucune liste** où compter un rang ;
- **`activeEffects[].keyword`** peut désormais porter `"temporary"` — le vocabulaire s'élargit une
  cinquième fois après `assault`/`shield` (1.18), `ganking` (1.20), `tank` et les mots-clefs de Play.

**UN TROISIÈME `AbilitySection` AURAIT ÉTÉ LE GESTE ÉVIDENT, ET IL EST FAUX.** La 1.22 a appris que
« *un rang seul a cessé d'être une adresse* » parce que l'artefact porte **deux** listes (schéma
CardAst 2.151) ; ici il n'y en a pas une troisième — la capacité n'est dans **aucune** des deux, et
lui inventer une section affirmerait qu'un artefact la contient. Le champ dit donc ce qui est vrai :
c'est le **mot-clef** qui la définit, et le compilateur la fabrique
(`RiftboundEffectCompiler::compileKeywordAbility()`).

**Elle est stockée parce que rien ne la redérive**, et c'est le motif de la 1.21 à un cran de plus :
deux items de capacité posés sur la Chain sont **indiscernables** une fois écrits — même `kind`,
même `origin: null`, même source qui ne bouge pas (377.3.a.1) —, donc *par quoi celui-ci est
défini* n'est lisible nulle part ailleurs. Une partie reprise sur un Temporary en attente irait
chercher `abilities[null]` et **lèverait**, ou pire, résoudrait la mauvaise capacité de la source.

**MESURÉ, et c'est ce qui a rendu le champ obligatoire plutôt que commode** : sur les 15 porteuses
du corpus, **7 impriment** le mot-clef (dont **deux cartes token**) et **8 l'accordent** par un
`grant_keyword` en couche Ability — donc **plus de la moitié** des Temporary d'une partie n'ont
aucune capacité à lire, par construction.

**Un payload 1.28 se lit « aucune capacité n'est écrite par un mot-clef »**, et c'est la lecture
**EXACTE** plutôt qu'un défaut : `compileKeywordAbility()` n'existait pas, `[Temporary]` était
refusé par son nom (`unsupported_keyword: temporary`, 9 cartes) et `beginning_phase_started`
n'avait aucun émetteur — aucun plateau 1.28 ne pouvait donc porter une capacité synthétisée.

**Et la relecture LÈVE sur une valeur inconnue** (`TriggeredKeyword::from()`), la stance
d'`AbilitySection::from()`, de `SuspensionStage::from()` et de `GrantableKeywords::from()` : un
mot-clef d'une sixième famille ne doit pas se lire comme un `null`, sans quoi le moteur résoudrait
une capacité que personne n'a écrite.

## Origine

`.agent/database.md` (lignes 915–958), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
