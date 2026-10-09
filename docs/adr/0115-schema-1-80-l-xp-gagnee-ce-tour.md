# ADR 0115 — Schéma 1.80 — l'XP gagnée ce tour

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : cadrage de la task-182 — « *Schéma possible (la limite « once each turn » d'un remplacement, une fin
de partie par instruction) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.* »
**Task** : `docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md`

## Contexte

```
730.1. To Gain XP, increase the value of XP marked on the Player gaining it.
730.2. To Spend XP, reduce the value of XP marked on the Player spending it.
364.3. Passive Abilities can be conditional.
```

`Wily Newtfish` — « *If you've gained XP this turn, I have +1 [M] and [Ganking]* » — lit un fait du TOUR que rien
ne porte : l'XP marquée sur le joueur (`Player::$xp`) ne le dit pas, une dépense (730.2) la faisant redescendre dans
le même tour sans défaire le gain. Aucun événement du vocabulaire fermé ne nomme le gain d'XP
(`EffectEventMap.json` : `gain_xp` → `relation: none`), donc le registre du tour (schéma 1.35) n'en garde aucune
trace non plus.

Les deux schémas que le cadrage envisageait ne sont pas montés : la fin de partie par instruction existait déjà
(`Boardgame::winGame()`, task-159 — `Gutter Palace` n'a demandé qu'une population « *at battlefields* »), et la limite
« *once each turn* » d'un remplacement (`Zilean, Time Mage`) n'est pas écrite : la carte garde son refus.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.79 à 1.80**, un seul numéro pour la task :

- **`players[].xpGainedThisTurn`** (`Player` `#lxp-gagnee`) — la somme des gains d'XP réellement posés par
  `Player::addXp()` depuis le début du tour, remise à zéro au même endroit que le registre du tour et le Power dépensé
  (`Boardgame` `#le-power-depense`), ABSENTE du payload à zéro. Relue par `XpGainedThisTurn` (730.1), le prédicat que
  `TurnHistoryConditionShape` donne à `has_gained_xp_this_turn`.

C'est la stance du Power dépensé (1.72, [ADR 0106](0106-schema-1-72-le-power-depense-ce-tour.md)) et pas celle de
l'Energy dépensée (une somme du registre, task-131) : aucun fait du registre ne porte le gain, donc rien ne le
redérive — et on ne stocke que ce que rien ne redérive.

Un payload 1.79 se lit « ***aucune XP gagnée ce tour*** », lecture EXACTE : le compilateur refusait
`static:condition:named:has_gained_xp_this_turn`, donc aucun lecteur ne demandait ce fait. La relecture **LÈVE** sur
une valeur qui n'est pas un entier positif.

## Conséquences

- Une partie sans gain d'XP a des payloads identiques à ceux d'un 1.79.
- Une dépense d'XP ne défait pas le gain du tour (730.2), et un gain de l'adversaire n'est pas le sien (740.1.a).
- Le prédicat ne lit aucune Might : il peut porter la condition d'une passive sans relancer la 476
  (`ResourceSpentThisTurn` `#elle-ne-relance-pas-la-476`).
