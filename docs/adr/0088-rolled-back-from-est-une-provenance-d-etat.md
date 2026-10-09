# ADR 0088 — `rolled_back_from` : un retour arrière est la provenance d'un état, pas une décision ni un fait du jeu

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-15
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-08-historique-replay-whatif.md`

## Contexte

Revenir plus tôt dans une partie devait se faire sans casser l'immuabilité des snapshots.

## Décision

Le retour écrit un état de plus, copie d'un antérieur, et `game_snapshots.rolled_back_from` (un entier nullable) porte le rang recopié.

## Conséquences

- La colonne n'est pas dans `session_decisions` : aucun siège n'a décidé.
- Elle n'est pas dans `state` : aucune règle ne la produit.
- Un entier et non une clef étrangère, comme `session_decisions.sequence`.
- Deux transitions de retour (`rewind_to_setup`, `rewind_to_play`) réalignent `status` et `winner_index`.

## Corps

**La colonne est ici et pas dans `session_decisions`**, et ce n'est pas un choix de rangement. Un
retour arrière n'est la décision d'aucun **siège** : `alternatives` serait vide, `seat_index`
désignerait quelqu'un qui n'a rien choisi, et `controller` mentirait dans une partie CPU contre CPU —
exactement les trois raisons pour lesquelles cette table refuse déjà les tâches imposées. Ce n'est
pas non plus un fait du **jeu** : aucune règle ne le produit, donc il n'a rien à faire dans `state`,
que le Core ne doit ni lire ni écrire. Reste ce qu'il est réellement — la **provenance** d'un état, de
la même nature que `sequence`, `turn_number` et `schema_version` : une colonne que le Core possède
sans ouvrir le payload.

Et ça garde vraie la phrase dont tout le reste dépend, « la suite des snapshots EST le flux » : le
retour est un état de plus dans la même suite, et la colonne en est l'étiquette plutôt qu'une seconde
structure posée à côté.

**Un entier et non une clef étrangère**, comme `session_decisions.sequence` : c'est le **rang** que
`?sequence=N` manipule, et un retour doit rester lisible même si l'état qu'il cite disparaissait un
jour. Nullable et rétroactivement nulle — aucun état écrit avant n'en recopie un autre, rien ne
pouvait le faire.

**Ce qui vit hors du snapshot doit suivre**, et c'est la seule vraie difficulté du geste : le
`status` de la session et son `winner_index` ne sont pas dans le payload. Deux transitions de retour
(`rewind_to_setup`, `rewind_to_play`) les réalignent sur l'état repris, gardées par les mêmes
questions que `begin_play` et `conclude` lues à l'envers ; `winner_index` s'efface avec le statut.
Sans ça, une partie ramenée avant son Mulligan resterait `finished` sur un plateau qui attend la
117 — et `canBeginPlay()` répondrait non pour toujours.

## Origine

`.agent/database.md` (lignes 381–404), au commit `d008d422` — recopié mot pour mot par la task-152 (2026-09-24), seul le
préfixe d'indentation commun a été retiré.
