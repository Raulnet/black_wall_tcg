# ADR 0119 — Schéma 1.83 — le lieu d'un jeu, le lieu d'un retour, et le joueur qui choisit contrôle

**Date** : 2026-10-07
**Statut** : acceptée
**Décideur** : la task-187 (plan 29), sans ⚖️ — chaque champ suit une règle lue ; un seul numéro de schéma pour la task.
**Task** : `docs/tasks/task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md`

## Contexte

```
190.6.c.  If an Ability of a Battlefield indicates that a specific player makes a choice, that player is the
          Ability's controller. They take responsibility for adding it to the chain if applicable and make all
          choices required by the ability. They and only they control the ability, regardless of who controls
          the Battlefield.
359.3.f.1. "Here" refers to the Location of the source of the effect.
383.1.b.  If an ability triggers "the [Nth] time" something happens …
```

Trois Battlefields d'UNL et un quatrième déjà jouable demandent chacun un fait que rien ne redérive une fois
l'instant passé, et tous les quatre nomment le joueur qui choisit :

- `Star Spring` — « *The first time a player plays a non-token unit HERE each turn, they may move another unit they
  control here to its base* » : le rang se compte sur les jeux PASSÉS du tour, et une unité jouée ici peut être partie
  depuis ; le plateau ne dit plus où elle a été jouée.
- `Valley of Idols` — « *When a player plays a unit HERE, they may pay [1] to [Buff] it* » : le détecteur comparait le
  carton du lieu à l'objet du fait (la carte jouée), et la capacité **ne partait jamais**.
- `Ripper's Bay` — « *When a unit HERE is returned to a player's hand, that player may pay [1] to channel 1 rune
  exhausted* » : la carte est en main quand le détecteur regarde ; seul le fait peut dire d'où elle est partie.
- `Abandoned Hall` — « *When a player plays a spell, they may give a unit they control here +1 [M] this turn* » :
  l'exemple même de la 190.6.c.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.82 à 1.83**, un seul numéro pour la task :

- **le fait `at` d'un `card_played` de PERMANENT** (`PlayCard` `#la-ou-le-permanent-est-joue`) — la Location où il
  est joué (`base:N` / `battlefield:N`), la clef que la 1.79 a ouverte pour le Stun. Relue par « *plays a unit here* »
  (`TriggerListener` `#un-jeu-ici`) sur le fait courant ET sur les faits passés du tour, un rang par joueur ;
- **le fait `moved_from` d'un `returned`** (`ReturnToHand` `#dou-part-le-retour`) — la Location que la carte renvoyée
  en main a quittée, la clef que la 1.63 a ouverte pour le Move ; le siège du fait devient le PROPRIÉTAIRE, dans la
  main duquel la carte arrive (108.7).

Et sans champ d'état : **la capacité d'un Battlefield qui nomme le joueur qui choisit est contrôlée par lui**
(`ChooserControlsShape` `#le-joueur-qui-choisit-controle`) — une déclenchée dont l'effet ouvre sur un « *they may* »
du joueur du fait part à SON siège (`TriggerListener` `#la-190-6-c`), et « *they control* » y devient « *friendly* » ;
le Replacement « *its controller may pay* » pose sa question au contrôleur de l'objet (`DeathReplacement`
`#son-controleur-choisit`). Le contrôleur d'un item est déjà dans l'état ; seule sa valeur change.

Un payload 1.82 se lit « ***aucun jeu n'a noté son lieu, aucun retour n'a noté son départ*** », lecture EXACTE :
`Valley of Idols` ne partait jamais, le compilateur refusait `Star Spring` et `Ripper's Bay`. La relecture **LÈVE** sur
une Location malformée (`EventFact::accepts()`).

## Conséquences

- Une partie sans `Valley of Idols`, `Star Spring` ni `Ripper's Bay` a des payloads qui ne diffèrent d'un 1.82 que par
  le fait `at` des permanents joués et `moved_from` des retours en main — aucun lecteur d'avant ne les lit.
- `Valley of Idols` part désormais, et son item est contrôlé par le joueur qui a joué l'unité (190.6.c) : les parties
  dont une liste le porte bougent.
- Un fait `returned` crié avant la 1.83 nomme le CONTRÔLEUR de la carte ; après, son propriétaire. Les deux coïncident
  pour toute carte qui n'a pas changé de contrôleur (189).
