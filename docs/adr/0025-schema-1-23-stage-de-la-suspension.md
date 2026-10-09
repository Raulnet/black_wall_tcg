# ADR 0025 — Schéma Boardgame 1.23 — `stage` : à quel moment du parcours la question a été posée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-26
**Statut** : acceptée
**Décideur** : tranché par les règles 383.3.b et 383.3.b.1
**Task** : `docs/tasks/task-39-cout-de-base-declenchee.md`

## Contexte

Le coût de base d'une capacité déclenchée pose sa question alors que l'item est encore Pending, avant que quoi que ce soit ait résolu.

## Décision

Le plateau porte LEQUEL des arrêts est ouvert — les deux écrivent le même objet, donc rien d'autre ne le dirait.

## Conséquences

- Une partie reprise sur un coût de base aurait REPRIS une résolution qui n'a jamais commencé, en sautant la fenêtre de la 359.3.c.
- Elle n'ajoute AUCUN champ à `ChainItem` : personne n'a « joué » une capacité déclenchée, donc il n'y a rien à défaire par la 358.5.
- La relecture LÈVE sur une valeur inconnue (`SuspensionStage::from()`).

## Corps

La **1.23** (task-39, 2026-08-26) a ajouté `stage` sur `suspended` — **à quel moment du parcours
d'un Chain Item la question a été posée**. Elle est arrivée avec le second arrêt que ce moteur
sache produire : la 383.3.b fait du coût écrit en tête d'une capacité déclenchée son **coût de
base**, et la 383.3.b.1 exige qu'il soit payé *pour la finaliser* — donc un `discard 1` (422.1.a)
qui pose sa question alors que l'item est encore **Pending**, avant que quoi que ce soit ait résolu.

**Elle est stockée parce que rien ne la redérive**, et c'est la 1.21 relue mot pour mot : les deux
arrêts écrivent le **même objet** — même item, même siège, même compte de désignations dues, et un
`stepIndex` entier dans les deux cas —, donc *lequel des deux est ouvert* n'est lisible nulle part
ailleurs. Une partie reprise sur un coût de base l'aurait vue **reprendre une résolution qui n'a
jamais commencé** : `PlayCard::resumeResolution()` repart au rang `stepIndex + 1` de l'effet,
c'est-à-dire qu'elle aurait fait piocher `Traveling Merchant` **sans que sa capacité soit
finalisée**, en sautant la fenêtre de la 359.3.c.

**Elle n'ajoute AUCUN champ à `ChainItem`, et c'est une décision** : `awaitsController` (1.21) dit
qu'un joueur a des **étapes de jeu** à accomplir sur cet item — une activation qu'il a déclarée
(404) et qu'il peut donc reprendre par la 358.5. Personne n'a « joué » une capacité déclenchée, donc
il n'y a rien à défaire, et le lui faire porter aurait rendu **reprenable** une capacité que la
383.3 pose toute seule. Ce qui fait attendre le siège est la **suspension**, que
`RiftboundTurnEngine::awaitedSeat()` lit déjà avant la Chain.

Un payload 1.22 se lit `resolution`, et c'est la lecture **EXACTE** plutôt qu'un défaut : l'unique
producteur d'une suspension avant cette tranche était `PlayCard::executeFrom()` (419.3, task-19
tranche 7b), et le coût de base de la 383.3.b n'existait pas — toute capacité déclenchée qui en
portait un était refusée sous `unsupported_node: cost_gated`. Tout arrêt d'un plateau 1.22 est donc,
par construction, l'arrêt d'une résolution.

**La relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), la stance
d'`AbilitySection::from()` et de `GrantableKeywords::from()` : un arrêt d'une troisième sorte ne
doit pas se lire comme une résolution, sans quoi le moteur reprendrait une exécution que personne
n'a commencée.

## Origine

`.agent/database.md` (lignes 719–749), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
