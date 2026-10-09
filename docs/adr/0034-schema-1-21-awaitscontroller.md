# ADR 0034 — Schéma Boardgame 1.21 — `awaitsController`, et un nom généralisable

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par les règles 337.1, 401.1 et 404
**Task** : `docs/tasks/task-29-capacites-activees.md`

## Contexte

La 401.1 pose un Pending Item pour une capacité « *being Activated or Triggered* », et les deux sont INDISCERNABLES une fois écrites.

## Décision

Le champ dit ce que la 337.1 demande — « cet item a-t-il encore des étapes de jeu pour son contrôleur ? » — et non par quelle porte l'item est entré.

## Conséquences

- Une partie reprise sur une activation en attente de paiement aurait vu le moteur la finaliser GRATUITEMENT.
- Un champ nommé « activée » aurait été exact aujourd'hui et faux demain : la 383.3.b.1 fait attendre son contrôleur à une DÉCLENCHÉE portant un coût.
- Le champ est TOUJOURS écrit, `false` compris — ici « le moteur la finit seul » et « la question ne se pose pas pour une carte » sont la même réponse.

## Corps

La **1.21** (task-29, tranche 1, 2026-08-25) a ajouté `awaitsController` sur chaque `ChainItem` —
*cet item a-t-il encore des étapes de jeu pour son contrôleur ?* (337.1, voir `ChainItem`
`#capacite-attendue`). Elle est arrivée avec le **second chemin** d'une capacité vers la Chain : la
401.1 pose un Pending Item « *representing the Ability that is either being **Activated** or
**Triggered*** », et une capacité **activée** doit être payée par celui qui l'a déclarée (404) là où
une déclenchée sans coût est finalisée par le moteur (383.3).

**Elle est stockée parce que rien ne la redérive**, et c'est la 1.14 un cran plus loin. Deux items de
capacité posés sur la Chain sont **indiscernables** une fois écrits — même `kind` (400), même
`sourceAbilityIndex`, même `origin: null`, la source ne bougeant pas (377.3.a.1) —, donc *par quel
chemin celui-ci est arrivé* n'est lisible nulle part ailleurs. Une partie reprise sur une activation
en attente de paiement aurait vu le moteur la finaliser **gratuitement** :
`RiftboundAdvanceSession::engineStepIsOutstanding()` sonde exactement
`oldestPending()?->awaitsItsController() === false` pour la 337.3.

**Le nom est généralisable, et c'est une décision** : un champ nommé « activée » aurait été exact
aujourd'hui et faux demain — la 383.3.b.1 (« *The cost must be paid in order to finalize the
Triggered Ability* ») fait attendre son contrôleur à une **déclenchée** portant un coût dans ses
instructions, et `Grand Duelist` est la carte du corpus qui la porte. Le champ dit donc ce que la
337.1 demande, et non par quelle porte l'item est entré.

Un payload 1.20 se lit **`false` partout**, et c'est la lecture EXACTE plutôt qu'un défaut : la 383.3
était le seul chemin d'une capacité vers la Chain — rien n'activait, et le seul coût qu'une
déclenchée puisse porter était refusé à la compilation sous `unsupported_node: cost_gated`. Toute
capacité d'un plateau 1.20 était donc, par construction, une capacité que le moteur finalisait seul.

**Le champ est TOUJOURS écrit, `false` compris**, à la différence de `sourceAbilityIndex` et
d'`origin` dont le `null` porte un sens : ici « le moteur la finit seul » et « la question ne se pose
pas pour une carte » sont la **même** réponse, donc une clef absente serait une seconde façon
d'écrire `false`. C'est la stance de `chain.items[].suspended` dans la projection, à l'autre bout de
la même chaîne.

## Origine

`.agent/database.md` (lignes 1017–1047), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
