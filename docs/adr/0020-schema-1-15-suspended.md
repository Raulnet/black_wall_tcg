# ADR 0020 — Schéma Boardgame 1.15 — `suspended`, la résolution qui s'arrête pour demander

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-24
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°2, tranche 7b de la task-19)
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

La 422.1.a fait choisir les cartes à défausser à celui qui exécute, au milieu d'une résolution.

## Décision

Le plateau porte l'arrêt : quel item résout, quel siège répond, à quel rang on s'est arrêté, et combien de désignations restent dues.

## Conséquences

- Elle est stockée parce que rien ne la dérive : la 340.1 exécute « in their entirety », donc un item encore sur la Chain ne dit rien de la distance parcourue.
- Sans elle, les pas d'avant la question se rejoueraient.
- Un payload 1.14 se lit `null` : une résolution commencée était, par construction, déjà finie.

## Corps

La **1.15** (task-19, tranche 7b, 2026-08-24) a ajouté `suspended` — la **résolution qui s'est
arrêtée pour demander** (419.3, 422.1.a) : quel item résout, quel siège doit répondre, à quel rang
d'instruction on s'est arrêté, et combien de désignations restent dues. Elle est arrivée avec la
première instruction que ce moteur sache poser en question au milieu d'une résolution — un
`Discard`, dont la 422.1.a fait choisir les cartes à celui qui l'exécute.

**Elle est stockée parce que rien ne la dérive** : la 340.1 exécute les effets d'un item « *in their
entirety* », donc un Chain Item encore sur la Chain ne dit rien de la distance parcourue par sa
résolution — et « jusqu'où » est exactement ce qu'une partie reprise doit savoir, sans quoi les pas
d'avant la question se rejoueraient. Un payload 1.14 se lit `null`, et c'est la lecture **exacte**
et non un défaut : la seule instruction qui suspende est un Discard, et le handler n'existait pas —
une résolution commencée était donc, par construction, déjà finie.

## Origine

`.agent/database.md` (lignes 607–618), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
