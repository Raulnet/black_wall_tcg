# ADR 0707 — Alt Cunningham n'offre que les Programs payables

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-13, réponse à la lecture prise par la cyberpunk E8/2.23.5) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md` (alt-cunningham-soulkiller-architect#1)

## Contexte

La ligne 1 d'Alt Cunningham fait jouer un Program depuis le trash en payant son coût. La 2.23.5 offre tous les Programs du trash, payables ou non, et un Program choisi que le siège ne peut pas payer n'est pas joué : l'effet est perdu. Les règles 11.7.1.1 (une carte qu'on ne peut pas payer est « invalide ») et 11.7.1.2 (une tentative invalide s'annule et l'état revient au dernier état légal) laissaient trois lectures : le choix perdu, le retour au choix, ou l'offre bornée aux Programs payables.

## Décision

Seuls les Programs que le siège peut payer, à leur coût modifié, sont offerts.

## Conséquences

- **L'offre de la 2.23.5 change** : un Program impayable n'est plus une option, donc aucun choix ne perd l'effet.
- **Sans Program payable dans le trash, rien n'est offert** et l'effet ne joue rien.
- **La lecture vaut pour la forme** *(lecture de Fable)* : tout effet qui fait jouer une carte en la payant borne son offre de la même façon, le code restant générique.
- **La mesure des 64 parties et les fixtures peuvent bouger** : `baseline` ne peut plus choisir un Program impayable.

## Corps

Raulnet, 2026-12-13 :

> « Alt Cunningham : seuls les Programs payables sont offerts »

## Origine

Conversation du 2026-12-13 ; les trois lectures sont dans le retour de Fable sur la 2.23.5.
