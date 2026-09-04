# ADR 0024 — La task-30 ne fait PAS monter la version — une version dit ce qu'un payload peut PORTER

**Date** : 2026-08-25
**Statut** : acceptée
**Décideur** : tranché par la discipline de `SCHEMA_VERSION`
**Task** : `docs/tasks/task-30-attach-equipment-might-bonus.md`

## Contexte

L'attache de la 718 devient vivante, et le champ qui la porte (`CardInstance::$attachedToInstanceId`) était déjà là, sans aucun écrivain.

## Décision

La version NE MONTE PAS : un payload 1.21 pouvait déjà porter une attache, il n'en portait aucune parce que rien n'appelait `attachTo()`.

## Conséquences

- La monter aurait affirmé qu'un 1.21 se lit autrement qu'un 1.22, ce qui est faux — la lecture ancienne était EXACTE et non un défaut.
- Ce que la tranche ajoute n'est pas une donnée mais deux règles de MÉNAGE, et ni l'une ni l'autre ne se stocke (719.3, 719.5).
- « Être Top-Most » est une DÉRIVATION (719.2), la doctrine de `TurnState` (310) une fois de plus.

## Corps

**LA TASK-30 N'A PAS FAIT MONTER LA VERSION, et c'est le renseignement de sa tranche 1**
(2026-08-25). Elle fait vivre l'**attache** de la 718 — un gear posé sur une unité, son Might Bonus
qui module la Might du porteur (137.3), un Move qui l'emporte (719.3.a), un détachement quand le
porteur quitte le Board (719.5) — et le champ qui la porte, `CardInstance::$attachedToInstanceId`,
**était déjà là** : dans le constructeur, dans `jsonSerialize()`, dans `fromArray()`, et sans
**aucun écrivain** dans tout le moteur. Un payload 1.21 pouvait donc déjà porter une attache ; il
n'en portait aucune parce que rien n'appelait `attachTo()`.

Ce que ça dit de la discipline vaut d'être noté : **une version dit ce qu'un payload peut PORTER**,
et celle-ci le pouvait déjà. La monter aurait affirmé qu'un 1.21 se lit autrement qu'un 1.22, ce qui
est faux — les deux se lisent exactement pareil, et la lecture ancienne (« aucune carte n'est
attachée ») était **exacte** et non un défaut. Le champ était en avance sur son producteur, comme
`ChainItem::$awaitsController` l'est encore aujourd'hui.

**Ce que la tranche ajoute n'est pas une donnée mais deux règles de MÉNAGE**, et ni l'une ni l'autre
ne se stocke : `moveTo()` coupe le lien d'un attaché qui franchit la ligne Board / Non-Board (719.3,
à côté des dégâts et du compteur de Buff), et le Cleanup coupe ceux qui pendent au bout d'un
Top-Most absent (719.5, à côté de la 124.1). « Être Top-Most » n'est stocké nulle part non plus :
la 719.2 en fait la conséquence exacte de « quelque chose lui est attaché », donc c'est une
dérivation — la doctrine de `TurnState` (310) appliquée une fois de plus.

**La cohérence des trois champs est vérifiée à la RELECTURE** (`ActiveEffect` `#coherence`) :
couche, opération et mot-clef disent la même chose sous trois formes, et un payload où ils
divergeraient lève au lieu de se lire à moitié. Un `grant_keyword` rangé en Arithmetic serait
ignoré par les deux boucles du résolveur, sans erreur et sans trace.

## Origine

`.agent/database.md` (lignes 693–717), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
