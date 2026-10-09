# ADR 0123 — Schéma 1.86 — la remise retardée qui dure jusqu'à son usage

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-195 (plan 30, VEN rangs 34 à 55), sans ⚖️ — le champ suit une règle lue ; un seul numéro de schéma pour la task.
**Task** : `docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md`

## Contexte

```
390.4.   Delayed Passive Abilities are Passive Abilities that are applicable only during a specified window of
         time. The time that the Delayed Passive Ability applies will be recognized in the effect that initiates
         it.
317.2.c. Insert "3d. All "this turn" effects expire simultaneously."
```

`Astral Heron` (ven-044-166) — « *When you play your first card each turn, if I'm at a battlefield, your next card
costs [2][A][A] less.* » — pose une passive retardée dont la carte n'écrit AUCUNE borne de temps : seulement son
usage, la prochaine carte jouée. La grammaire l'écrit `delayed`, `scope: null`, `quantifier: first`, et le moteur la
refusait (`delayed:scope:none`) : les trois fenêtres qu'il connaissait (`this_turn`, `until_next_main_phase`,
`while_target_banished`) la feraient toutes durer moins que la carte — la 317.2.c la fermerait à la fin du tour où
elle est posée, alors que la prochaine carte du contrôleur peut venir au tour suivant.

Une capacité retardée vit dans l'état (`Boardgame::$delayedAbilities`, sa fenêtre sérialisée) : une fenêtre de plus
est une valeur que la relecture doit connaître.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.85 à 1.86**, un seul numéro pour la task :

- **`until_consumed`**, une valeur de `DelayedWindow` (`#jusqua-son-usage`) — ni la 317.2.c ni un tour ne la ferment
  (`Boardgame::expireDelayedAbilities()` ne retire que `this_turn`) ; l'entrée tombe quand la carte qu'elle remise
  est jouée (`first`, consommée par `CostResolver` `#consommer-une-fenetre`).
- Elle n'est donnée qu'à la forme exacte du corpus (`DelayedAbilityShape` `#sans-borne`) : aucune fenêtre écrite, la
  PREMIÈRE carte jouée, une charge utile de coût, aucun remplacement. Toute autre fenêtre non dite garde son refus.

Et sans champ d'état, dans la même task : « *your next CARD* » (aucun type écrit) se lit sur les cartes qui se jouent
— unité, gear, sort (419) — pour une remise de coût seulement ; la condition de source de tête (« *if I'm at a
battlefield* ») est relevée dans la Trigger Condition (383.2.a.1), une capacité retardée ne vivant pas dans une
branche (`TriggerEventConditionShape` `#letat-de-la-source`).

Un payload 1.85 se lit « ***aucune remise n'attend son usage*** », lecture EXACTE : le compilateur refusait la seule
carte qui la pose. La relecture **LÈVE** sur une fenêtre inconnue (`DelayedWindow::from()`).

## Conséquences

- Une remise d'`Astral Heron` posée et jamais utilisée reste sur le plateau jusqu'à la prochaine carte jouée par son
  contrôleur, quel que soit le tour — c'est ce que la carte écrit.
- Les autres pièces de la task (l'enveloppe `[Empowered]` sur une remise, le « *instead* » d'un surcoût, l'effet
  Disempower, le choix gardé, les procédures remplacées de la Channel Phase et du Score) ne montent aucun schéma : tout
  se relit de l'état stocké ou du corpus.
- CardAst reste **2.172** : aucune grammaire ne bouge.
