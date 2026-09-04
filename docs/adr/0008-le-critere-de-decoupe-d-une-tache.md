# ADR 0008 — Le critère de découpe d'une tâche

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-02-chain-priority-focus.md`

## Contexte

Une relecture externe proposait de couper un pas là où l'état intermédiaire est légal, ce qui aurait coupé `ChannelRunes` en deux.

## Décision

Un pas se termine là où une FENÊTRE D'OPPORTUNITÉ s'ouvre, jamais au milieu d'une tâche imposée.

## Conséquences

- Channeler les deux runes de la 315.3.b reste UNE tâche ; jouer un sort se coupe entre payer/finaliser et résoudre.
- L'animation peut toujours décomposer visuellement.
- Un trigger « quand une rune est channelée » entrera en file après la tâche complète, jamais entre les deux runes.

## Corps

- [x] **Le critère de découpe d'une tâche — tranché (2026-08-12, `docs/tasks/task-02`), et pas
      avec le critère proposé.** La relecture proposait « l'état intermédiaire est-il un état
      légal ? », qui aurait coupé `ChannelRunes` en deux. Le critère retenu : **un pas se termine
      là où une fenêtre d'opportunité s'ouvre**, jamais au milieu d'une tâche imposée — channeler
      les deux runes de la 315.3.b reste UNE tâche, et jouer un sort se coupe entre payer/finaliser
      et résoudre, précisément parce qu'une Reaction peut s'y insérer (`Get Excited!`, ogn-008, est
      l'exemple canonique). L'animation, elle, peut toujours décomposer visuellement. Conséquence
      assumée : un trigger « quand une rune est channelée » entrera en file après la tâche
      complète, jamais entre les deux runes — à relire le jour où le corpus en présente un.

## Origine

`.agent/moteur.md` (lignes 2138–2146), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
