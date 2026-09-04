# ADR 0012 — `state` reste servi tel quel à côté de `projection`

**Date** : 2026-08-12
**Statut** : acceptée
**Décideur** : Raulnet
**Task** : `docs/tasks/task-09-projections-et-privacy.md`

## Contexte

`GET /state` sert le snapshot brut à côté de la projection masquée, donc un joueur qui ouvre les outils de développement lit la partie entière.

## Décision

`state` reste servi tel quel — R&D mono-joueur, et le projet publie ses mesures.

## Conséquences

- Les trois pistes envisagées (partie terminée / compte sans siège / route replay dédiée) sont écartées.
- La parade nommée, si un second joueur réel arrive, est de réserver la lecture de `state` à `ROLE_ADMIN`.
- Le passage de tout le bloc « session » derrière l'authentification (2026-08-16) a fermé une porte, pas un masque.

## Corps

> **2026-08-16 — la route n'est plus atteignable sans compte, et `state` n'a PAS bougé pour
> autant.** Tout le bloc « session » est passé derrière l'authentification, lectures comprises
> (décision Raulnet, `.agent/routing.md`). Ce n'est pas la parade `ROLE_ADMIN` nommée plus bas et
> il ne faut pas la lire comme telle : un compte connecté **sans siège** lit toujours le snapshot
> brut en entier, donc tout ce paragraphe reste exact — un joueur qui ouvre les outils de
> développement lit encore la partie entière. Ce que le revirement a fermé est une porte, pas un
> masque, et la parade reste à trois lignes le jour où un second joueur réel arrivera.

- [x] **Tranché (2026-08-12, `docs/tasks/task-09`)** : `state` reste servi tel quel. R&D
      mono-joueur — aucun adversaire humain à qui cacher quoi que ce soit, et le projet publie ses
      mesures. Les trois pistes envisagées (partie terminée / compte sans siège / route replay
      dédiée) sont écartées ; si un second joueur réel arrive un jour, la parade nommée est de
      réserver la lecture de `state` à `ROLE_ADMIN` — une garde de sécurité, pas une
      restructuration de route.

## Origine

`.agent/moteur.md` (lignes 2203–2216), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
