# ADR 0941 — Un counter est une catégorie de play ; un play en porte une ou deux

**Date** : 2026-12-29
**Statut** : acceptée ; consigne pour le contrat d'un play (fiche 1.2), le relevé du contre (fiche 2.2) et le cadrage d'E18 et d'E19
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/README.md`](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

La fiche E17/2.8 posait, dans sa lecture 18, qu'un {Blocker} n'est pas un play : il ne joue aucune carte et n'agit que sur l'attaque. Raulnet le refuse par un exemple. Il a neuf Gigs, l'adversaire trois Units ; il joue un blocker et passe. L'adversaire attaque trois fois, il en bloque une : il lui reste sept Gigs au début de son tour, il a gagné. Ce blocage vaut la partie et ne tient à aucune autre de ses cartes.

Ce n'est pourtant pas une chaîne : une chaîne lie les cartes d'un siège entre elles, et l'adversaire n'y est jamais un maillon ([ADR 0938](0938-les-quinze-lectures-du-contrat-d-une-chaine-sont-validees.md), lecture 13). Raulnet en fait une catégorie à part, puis montre qu'elle se combine avec la chaîne : à son tour, l'adversaire a trois Units, donc un play visible pour prendre trois Gigs ; il pose *Overwatch* sur sa Legend, l'active en {Quick} et vainc une de ces Units.

## Décision

- **Un play a une ou deux catégories : chaîne, counter, ou les deux.**
- **Une chaîne** creuse la value du siège : ses cartes ont agi l'une sur l'autre (ADR 0936 et 0938, inchangés).
- **Un counter** réduit la value de l'adversaire : une carte du siège agit sur une carte ou une attaque adverse. Un blocage en est un.
- **Un counter peut être d'une seule carte** (le blocker joué puis qui bloque), ce qu'une chaîne ne peut pas.
- **Un counter peut fonctionner comme une chaîne** : plusieurs cartes du siège liées entre elles, dont la dernière agit sur l'adversaire. Ce play porte les deux catégories.
- **Un counter se joue à tout tour**, le sien comme celui de l'adversaire.
- **La catégorie dit l'intention, sans autre étiquette** : limiter les actions de l'adversaire pour qu'il soit moins fort est un counter ; monter en puissance plus vite que lui est une chaîne. « Contrôle », « Power » et « aggro » sont des images de Raulnet, pas des termes du livre.
- **Ce qu'il vise peut être un play public de l'adversaire** : ce que ses cartes en jeu lui permettent de faire au tour qui vient.

## Conséquences

- **La lecture 18 de la fiche 2.8 est réécrite** : un blocage n'est pas un maillon de chaîne, c'est un counter, que la fiche 2.8 ne relève pas.
- **Le contrat d'un play (fiche 1.2) reçoit sa catégorie**, et la fiche 2.2 s'élargit : le « contre » qu'elle relève contre le début d'un siège est le counter de l'autre. Le contrat et le relevé du counter sont à cadrer avec Raulnet avant de lancer la 2.2.
- **Counters et chaînes ne partagent pas les mêmes cent places** : un counter d'une carte, joué bien plus souvent qu'une chaîne, les prendrait toutes. La coupe du counter est à poser à ce cadrage.
- **Le choix de l'[ADR 0940](0940-le-siege-choisit-entre-un-play-fort-mais-sensible-au-contre-et-un-play-moins-fort-qui-garde-plusieurs-drift.md) s'élargit** : le siège choisit aussi entre creuser sa value et réduire celle de l'adversaire.

## Corps

Raulnet, 2026-12-29, à la lecture 18 de la fiche 2.8 :

> « Alors un "blocker" est un play. Et çà peut être un mono Play. Cyberpunk pour gagner il faut 7 GIG au debut de sont tour. Example: J'ai 9 gig acqui à mon tour, mon adversaire A 3 unit, je joue un blocker et je lui passe la main. Il attacke avec ses 3 unit une par une, j'en block une. fin du tour adverse, j'ai encore 7 gig. A mon tour j'ai gagner »

Puis :

> « Il faut reflechir à cette chaine car ce n'est pas un combo, c'est un "counter" c'est une nouvelle categorie de "PLAY" »

Puis, à la question de savoir si un counter vaut aussi pendant son propre tour :

> « Alors un counter, peut très fonctionner comme un combo. Example: même context a mon tour, mon adversaire a 3 unit donc un play (public) pour récupérer 3 gig et gagner (Grosse value), je joue owerwatch sur ma legend, je quick overwatch et elimine une de ses unit, et donc réduit sa value avec une chain. Donc un play peut avoir une ou 2 categories »

Puis, sur les deux branches de son exemple de *River Ward* :

> « alors control et power sont une image pour ilustrer l'intention. Control c'est pour limiter les action de mon adversaire pour qu'il soit moins fort. Power/Aggro Je monte en puissance plus vite que lui »

## Origine

Rédigé le 2026-12-29 depuis la conversation. « Une carte du siège agit sur une carte ou une attaque adverse » et la coupe à part sont des lectures de Fable, à confirmer au cadrage du counter.
