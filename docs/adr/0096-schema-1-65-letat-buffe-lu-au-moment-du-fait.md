# ADR 0096 — Schéma 1.65 — l'état Buffed noté au moment de la mort, et les dégâts infligés comme fait du tour

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-24
**Statut** : acceptée
**Décideur** : opus-moteur, sous le cadrage de la task-157 (aucun ⚖️ ouvert) — un schéma nommé par le brief (« *si tu le montes, c'est 1.65 avec l'ADR 0096* »)
**Task** : `docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md`

## Contexte

```
705.       If a Unit leaves play, remove all Buffs from it.
359.3.f.3. Some information used by triggered abilities is referenced from the trigger condition of
           the ability. This information is checked when the trigger condition is fulfilled.
417.1.e.1. Only Valid Damage is Dealt.
390.2.     Delayed Triggers are Triggered Abilities that can be recognized by describing a specific
           time of the turn, or by structuring a Triggered Ability with a specific frame of time as a
           restriction.
```

`Vanguard Helm` (ogn-228-298) : « *When a buffed friendly unit dies, buff another friendly unit.* »
Le détecteur lit une mort APRÈS le Cleanup, quand l'unité est déjà au Trash : la 705 lui a retiré son
Buff, donc `is_buffed` répondait `false` par construction — la carte était refusée par son nom
(`filter.namedConditions:is_buffed:looks_back`). C'est exactement le cas que le schéma 1.57
([ADR 0080](0080-schema-1-57-letat-lu-au-moment-du-fait.md)) a réglé pour l'état Stunned.

`Imperial Decree` (ogn-221-298) : « *When any unit takes damage this turn, kill it.* » Aucune Game
Action de ce moteur ne criait qu'une unité SUBIT des dégâts : `deal_damage` était un événement du
dictionnaire sans émetteur, et la retardée était refusée (`delayed:trigger:deal_damage`).

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.64 à 1.65**, pour deux ajouts livrés par la même task :

1. les `facts` d'un `permanent_killed` gagnent la clef **`buffed`** (`EventFact::Buffed`, règle 705),
   posée `true` par le site unique du Kill (`Kill::announce()`) AVANT que la sortie ne fasse tomber
   le Buff, ABSENTE sinon — le jumeau exact de `stunned`. `SubjectCondition::Buffed` la relit au
   look-back (`isRecordedByTheFact()`, `admits()`) ;
2. `turnLedger[].event` gagne la valeur **`deal_damage`** (`GameEvent::DamageDealt`, règle 417),
   criée par les trois sites où un dégât se marque — un sort ou une capacité, une répartition, le
   Combat Damage Step (465.2.d) —, après le marquage et pour un dégât non nul seulement (417.1.e.1,
   437.4). Tout événement émis entre au registre du tour ; celui-ci y entre donc aussi.

**L'alternative écartée — relire le Buff sur un historique des instances** : aucune donnée du plateau
ne dit qu'une carte du Trash portait un Buff ; il faudrait stocker les attributs de chaque mort, alors
que la 359.3.f.3 ne demande qu'un fait au moment du déclenchement, et que la 1.57 a déjà posé la forme.

## Ce qu'un payload 1.64 signifie

**« *Aucune unité tuée n'était Buffed, aucune unité n'a subi de dégâts ce tour.* »** C'est la lecture
**EXACTE** pour ce que le moteur en fait : le compilateur refusait `is_buffed:looks_back` et
`delayed:trigger:deal_damage`, donc rien ne lisait ces faits. La relecture **LÈVE** sur une valeur de
`buffed` qui n'est pas un booléen (`EventFact::accepts()`) et sur un événement inconnu
(`GameEvent::from()`).

## Conséquences

- `Vanguard Helm` et `Imperial Decree` entrent ;
- une retardée qui DÉCRIT une population sans viser d'objet porte désormais l'objet qui l'a fait
  partir dans l'identité de son item (`RiftboundTriggerDetector::delayedFirings()`) : c'est lui que
  « *kill it* » nomme (383.4.a) ;
- chaque dégât infligé ajoute une entrée au registre du tour — une ligne de plus par unité blessée,
  qu'aucun autre lecteur ne consulte aujourd'hui.
