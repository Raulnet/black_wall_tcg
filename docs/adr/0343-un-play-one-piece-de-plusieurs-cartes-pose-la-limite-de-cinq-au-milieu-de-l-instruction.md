# ADR 0343 — Un `play` One Piece de plusieurs cartes pose la limite de cinq au milieu de l'instruction

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0342 → 0345), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md`

## Contexte

Cinq cartes impriment « play up to 2 Character cards … ». La règle 3.7.6.1 veut qu'un joueur qui a déjà cinq
Personnages et souhaite en jouer un nouveau défausse d'abord l'un des cinq. Le moteur en Draft savait poser cette
demande (`discard_character`) au milieu d'une instruction `play` d'**une** carte : l'instruction ne s'avance pas tant
que la demande attend, et l'exécuteur l'applique de nouveau une fois la défausse faite. Avec deux cartes, la première
peut remplir la cinquième place et la seconde trouver la zone pleine ; l'ordre dans lequel les deux sont posées n'est
écrit par aucune règle.

## Décision

- Les cartes d'un `play` de plusieurs cartes se choisissent en une seule réponse vérifiée, **dans l'ordre de leur
  sélection** (ADR 0301, 0310 : sélectionner, ranger, valider une fois), et se posent une à une dans cet ordre.
- Quand l'une trouve cinq Personnages, la boucle **s'arrête sur elle** : la demande `discard_character` est posée au
  milieu de l'instruction, qui ne s'avance pas. La défausse faite, l'exécuteur applique la même instruction avec la
  même désignation : les cartes déjà posées ne sont plus dans leur zone et sont passées (1.3.2), la carte de la demande
  est posée, celles d'après suivent, chacune jugée contre la limite à son tour.
- Rien n'est ajouté à l'état : la désignation est déjà gardée par la résolution en cours, et la demande en attente a
  sa forme.

## Conséquences

- Le joueur peut défausser une carte que la même instruction vient de poser : la règle ne l'interdit pas.
- Les `[Jouée]` des cartes posées s'ouvrent chacune à sa pose et s'ordonnent par la demande d'ordre (ADR 0296).

## Corps

Un `play` de plusieurs cartes les pose dans l'ordre de la sélection ; la limite de cinq s'y demande carte par carte,
au milieu de l'instruction, qui reprend avec les cartes restantes.

## Origine

Rédigé pour la fiche 3.6.25 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
et dans le docblock de `Game/Resolve/PlayByEffect.php` (`#plusieurs`).
