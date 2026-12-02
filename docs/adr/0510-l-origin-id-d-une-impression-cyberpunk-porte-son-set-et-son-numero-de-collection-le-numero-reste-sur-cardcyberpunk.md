# ADR 0510 — L'`originId` d'une impression Cyberpunk porte son Set et son numéro de collection ; le numéro seul reste sur `CardCyberpunk`

**Date** : 2026-12-02
**Statut** : acceptée — précise l'[ADR 0509](0509-une-carte-cyberpunk-a-une-impression-par-defaut-et-des-variantes-son-origin-id-est-le-numero-de-collection.md)
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md`

## Contexte

L'ADR 0509 fait du numéro de collection l'`originId` d'une impression. Mesuré sur le corpus le 2026-12-02 : 349 numéros distincts pour 867 impressions, 75 numéros portés par plusieurs cartes selon le Set (`002` par dix), 266 couples carte × numéro présents en anglais et en français avec des images différentes ; le couple (Set, numéro) est unique sur les 867. Une route du Core cherche une carte par `originId` seul.

## Décision

Raulnet, le 2026-12-02 : « Ok, il faut faire un correctif, donc oui rajouter l'id du set à l'originId et ensuite rajouter dans l'entity CardCyberpunk le collector_number qui servira pour filtrer par numéro de collection ».

## Conséquences

- L'`originId` d'une impression Cyberpunk est composé de l'identifiant de son Set et de son numéro de collection : il est unique dans le jeu.
- `CardCyberpunk` porte le numéro de collection seul, pour filtrer par numéro.
- Lecture de Fable, à confirmer : « l'id du set » est le code du Set dans la source (`welcometonightcityretail`, `…-fr`), stable d'un import à l'autre, et non l'identifiant de la ligne `card_set` en base ; la forme est `{code du Set}-{numéro}`.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
