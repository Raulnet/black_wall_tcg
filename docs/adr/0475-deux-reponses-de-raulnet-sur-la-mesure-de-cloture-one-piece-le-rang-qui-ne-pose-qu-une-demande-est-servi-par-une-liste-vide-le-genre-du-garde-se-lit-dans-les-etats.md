# ADR 0475 — Deux réponses de Raulnet sur la mesure de clôture One Piece : le rang qui ne pose qu'une demande est servi par une liste vide, le genre du garde se lit dans les états

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.2-la-mesure-de-cloture-aucun-rang-partial-aucune-ligne-sans-gabarit.md`

## Contexte

La E5/5.2 a mesuré les soixante-dix parties du protocole : 4 274 rangs `partial` sur 19 864. 2 481 d'entre eux sont des rangs imposés où rien ne bouge, qui ne posent que la demande suivante. Son garde, `make onepiece-step-closure`, tient les genres de pas servis sans `partial` ; le `kind` servi vaut `imposed` pour tous les pas imposés. L'agent a écrit l'option A de chaque question et posé les deux lectures.

## Décision

Raulnet, le 2026-11-30, sur les deux questions posées une par une :

1. **Le rang imposé qui ne pose que la demande suivante** — A : il reste `partial` ; B : il est servi en entier, par une liste vide ou par un genre nouveau qui nomme la demande. Réponse : « B liste vide ».
2. **Ce qu'est un genre de pas pour le garde** — A : le genre lu dans les états (`StepGenre`) ; B : le `kind` servi. Réponse : « A ».

## Conséquences

- Un rang imposé dont la seule différence est la demande posée est servi sans `partial`, sa liste de mouvements vide. Aucun genre de mouvement ne s'ajoute. C'est une task à part, la E5/5.2.1 ; elle vérifie ce que l'écran lit d'un rang sans mouvement.
- Le garde garde son découpage : le genre du fait, et pour un pas imposé ce qu'il a fait. Le genre « demande » entre dans la liste suivie le jour où la 5.2.1 est livrée.
- Les autres familles de rangs `partial` que la 5.2 nomme restent à décider une par une.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
