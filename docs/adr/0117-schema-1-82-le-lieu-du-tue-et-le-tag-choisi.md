# ADR 0117 — Schéma 1.82 — le lieu du tué, le tag gagné et la fenêtre d'une capacité liée

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : la task-185 (plan 29), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de schéma pour la task.
**Task** : `docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md`

## Contexte

```
822.3.    If there are no units at the location chosen before Finalization completes for any reason, then it is no
          longer a valid location by Ambush's reasoning and cannot be played there
822.3.a.  Other effects and permissions may still enable this Unit to be able to be played to the selected location,
          but Ambush's permission will not be valid
477.1.a.  This layer deals with effects that grant, remove, or replace inherent traits of Game Objects. Name Super Type
          Type Tags Controller Cost Domain
390.5.a.  If that Ability affects a Game Object, the Delayed Linked Ability's window will be as long as that Game Object
          is in an appropriate zone.
390.5.c.1. If the Linked Ability causes the affected Game Objects to change zone to a non-board zone, the appropriate zone
          for the Delayed Linked Ability will be the zone the Game Object is moved to.
```

Trois cartes de la task-185 demandent chacune un fait que rien ne redérive une fois l'instant passé :

- `Stalking Wolf` — « *As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You may play me to
  its battlefield (even if you don't have other units there)* » : la garde de la 822.3 se relit à la finalisation, APRÈS
  le paiement du Kill (357.2) ; l'objet tué est alors au Trash, et rien ne dirait plus à quelle Location il était.
- `Ivern, Friend to All` — « *As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag* » : le tag choisi (un mode
  de la 355.3) n'est écrit nulle part une fois l'item résolu, et tout lecteur de tags doit l'entendre (le Score de la même
  carte compte la couverture des quatre tags parmi les unités amies).
- `Ashe, Focused` — « *Choose a card revealed this way and banish it. When they hold, return it to their hand (even if
  I'm no longer on the board)* » : la capacité liée (390.5) dure tant que la carte reste bannie — une fenêtre qui n'est
  ni le tour (317.2.c) ni la prochaine Main Phase, les deux seules qu'une entrée retardée savait porter.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.81 à 1.82**, un seul numéro pour la task :

- **la clef d'item `additional_kill_location`** (`ChainItem` `#le-lieu-du-tue`) — la Location (`battlefield:N` /
  `base:N`) que l'objet tué pour payer occupait, écrite par `PlayCard::killForCost()` AVANT le Kill quand le coût de la
  carte porte la permission (`CardAdditionalCost::$permitsTheKilledLocation`), relue par la garde de la 822.3 : la
  Location choisie reste valide si c'est celle-là (822.3.a). L'offre n'est pas étendue — Ambush offre déjà la case tant
  que l'objet désigné y est (822.1.b) ;
- **`gainedTags` d'une instance** (`CardInstance` `#les-tags-gagnes`) — les tags que l'objet a gagnés, en `originId`,
  écrits par la seule `GainTagInstruction`, effacés quand l'objet franchit la ligne Board / hors Board (124.1), lus par le
  lecteur unique des tags (`ReadsDeclaredCharacteristics::tagsOf()`), donc par tout filtre, toute population et toute
  existence sans une ligne de plus ;
- **la fenêtre `while_target_banished`** d'une entrée retardée (`DelayedWindow` `#tant-quelle-reste-bannie`) — la
  capacité liée qu'une génératrice inscrit (`RiftboundEffectCompiler` `#la-capacite-liee`) dure tant que l'objet qu'elle
  vise reste banni ; le détecteur la retire sans la faire partir dès que ce n'est plus le cas, et `first` la retire en
  partant.

Un payload 1.81 se lit « ***aucun objet tué n'a laissé de Location, aucun objet n'a gagné de tag, aucune capacité liée
n'attend*** », lecture EXACTE : le compilateur refusait `additional_cost:mandatory:kill:action`,
`choose_option:chosen_option:grant_tag` et `choose:filter:no_type`. La relecture **LÈVE** sur une Location qui n'est pas
une chaîne, une liste de tags malformée et une fenêtre inconnue.

## Conséquences

- Une partie sans `Stalking Wolf`, `Ivern, Friend to All` ni `Ashe, Focused` a des payloads identiques à ceux d'un 1.81.
- Un tag gagné est un trait de l'objet pour TOUS ses lecteurs (filtres de cible, populations, existences, coûts) : la
  couche 477.1 n'a toujours pas de producteur général — seul le gain d'un tag par sa source en a un.
- La fenêtre liée est nommée par sa zone (le Bannissement), la seule qu'une capacité liée du corpus atteigne ; une
  capacité liée à un autre geste (un Kill, un Recycle) garderait son refus, et c'est là qu'il faudrait stocker la zone
  d'arrivée sur l'entrée.
