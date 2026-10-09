# ADR 0019 — Schéma Boardgame 1.14 — `origin` sur le Chain Item

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-19
**Statut** : acceptée
**Décideur** : Raulnet (sous-tranche 5.1.4 de la task-19)
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

Le Chosen Champion se joue depuis sa zone, donc « d'où venait cette carte » a cessé d'avoir une seule réponse.

## Décision

Chaque Chain Item porte la zone d'où sa carte est partie — `hand` ou `champion_zone`, `null` pour une capacité dont la source ne bouge pas.

## Conséquences

- C'est ce champ que la reprise (444.2.a → 358.5) relit pour rendre la carte au bon endroit.
- Ce qui distingue les deux est `kind` et surtout pas `sourceAbilityIndex` : son `null` aurait fait relire une capacité comme une carte venue de la main.
- Un payload 1.13 se lit « venue de la main » pour un item-carte — la main était la seule origine que ce moteur eût.

## Corps

La **1.14** (task-19, sous-tranche 5.1.4, 2026-08-19) a donné à chaque **Chain Item** la zone d'où
sa carte est partie — `origin`, `hand` ou `champion_zone`, `null` pour une capacité dont la source
ne bouge pas. Elle est arrivée avec la seconde zone d'origine du Process of Play : le Chosen
Champion se joue depuis sa zone, donc « d'où venait cette carte » a cessé d'avoir une seule réponse,
et c'est ce champ que la reprise (444.2.a → 358.5) relira pour la rendre au bon endroit.

Un payload 1.13 se lit « venue de la main » pour un item-carte et « de nulle part » pour une
capacité, et c'est là encore la lecture **exacte** : la main était la seule origine que ce moteur
eût. **Ce qui distingue les deux est `kind` et surtout pas `sourceAbilityIndex`** — ce dernier
répond à « laquelle des capacités de la source », et son `null` aurait fait relire une capacité
comme une carte venue de la main, donc rendue par une reprise à une main où elle n'a jamais été.
C'est le genre de confusion qu'une lecture tolérante fabrique en silence, et un test de sérialisation
la tient.

## Origine

`.agent/database.md` (lignes 593–605), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
