# ADR 0934 — La commande qui lance une campagne affiche la mémoire qu'elle a prise, rien n'en est stocké

**Date** : 2026-12-28
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-28) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md`](../tasks/cyberpunk/E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md)

## Contexte

Raulnet a demandé combien de mémoire prendrait une campagne de 100 000 parties. La seule mesure publiée est celle du moteur sous `baseline`, avant la coupe de l'[ADR 0933](0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md) ([la mémoire des combos](../../src/Plugin/CyberpunkTCG/document/engine/combos.md#memoire)). Il a joué la campagne n° 14 de la base de développement, 1 000 parties `mcts` contre `mcts` en 51 minutes ; sa sortie dit la durée et les victoires, pas la mémoire, qu'il aurait fallu relever à la main par `docker stats` pendant qu'elle tournait.

Fable a proposé deux destinations pour ces chiffres : affichés par la commande seulement, ou stockés sur la campagne par une colonne de plus.

## Décision

La commande qui lance une campagne affiche, à la fin, la mémoire que la campagne a prise. Ces chiffres sont affichés seulement : rien n'en est stocké.

## Conséquences

- **Deux mémoires** *(lecture de Fable)* : celle du moteur, au plus haut pendant la campagne, qu'il lit lui-même ; celle du processus PHP qui reçoit la synthèse et l'écrit.
- **Hors de la synthèse** *(lecture de Fable)* : deux lancers de la même campagne n'ont pas la même mémoire, et une campagne rejouée rend la même synthèse à l'octet ([ADR 0897](0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)). Les chiffres voyagent à côté d'elle dans la réponse du moteur.
- **Aucune migration, rien au Core** : `simulation_campaigns` ne change pas. Une campagne lancée par l'écran ou par l'API ne montre pas sa mémoire.
- **La durée s'affiche aussi sans `-v`** *(proposition de Fable, non contredite)* : aujourd'hui seule la barre de progression la dit.
- **Les stocker reste possible plus tard**, par une colonne, sans rien défaire.

## Corps

Raulnet, 2026-12-28, Fable lui ayant demandé s'il avait relevé la mémoire du service `engine` pendant la campagne n° 14 :

> « non pas de mesure docker stats, il faut peut être le rajouter dans l'ouput de la cmd »

Puis, à la question « affichés seulement, ou stockés sur la campagne ? » :

> « affichés seulement, cadre la fiche 2.7 »

## Origine

Rédigé le 2026-12-28 depuis la conversation ; la durée de la campagne n° 14 vient de la sortie que Raulnet a collée.
