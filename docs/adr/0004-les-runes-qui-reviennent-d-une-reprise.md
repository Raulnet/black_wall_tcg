# ADR 0004 — Les runes qui reviennent d'une reprise

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-19
**Statut** : acceptée
**Décideur** : Raulnet (⚖️, sous-tranche 5.1.5 de la task-19)
**Task** : `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`

## Contexte

La 444.2.a défait l'acte de jouer une carte ; restait à dire quelles runes reviennent avec elle.

## Décision

Reviennent les runes dont le produit est ENCORE dans le pool, jamais « celles tapées depuis la pose ».

## Conséquences

- Rien n'est daté sur l'item, le schéma reste 1.14, et la garde est la ressource (`AddAbilities` `#undo`).
- Une rune tapée avant la pose pour rien revient aussi ; une rune dont l'Energy a servi ne revient pas.
- L'option B (dater les taps) reste nommée pour le jour où une mesure montrerait que A trompe un joueur.

## Corps

> **⚖️ tranché (Raulnet) — reviennent les runes dont le produit est ENCORE dans le pool**,
> jamais « celles tapées depuis la pose » : rien n'est daté sur l'item, le schéma reste 1.14, et
> la garde est la ressource (`AddAbilities` `#undo`). Ce que ça coûte est dit et accepté — une
> rune tapée avant la pose pour rien revient aussi, une rune dont l'Energy a servi ne revient
> pas. L'option B (dater les taps) reste **nommée** pour le jour où une mesure montrerait que A
> trompe un joueur.

## Origine

`.agent/moteur.md` (lignes 206–211), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
