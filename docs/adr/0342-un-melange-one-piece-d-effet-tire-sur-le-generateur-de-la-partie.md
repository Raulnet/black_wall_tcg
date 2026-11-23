# ADR 0342 — Un mélange One Piece d'effet tire sur le générateur de la partie

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0342 → 0345), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md`

## Contexte

Onze cartes du corpus impriment « … then shuffle your deck » après une recherche dans le deck entier (« Play up to 1
[Smiley] from your deck », « Reveal up to 1 [Artificial Devil Fruit SMILE] from your deck »). La règle 3.2.4 veut que
le joueur « change aléatoirement l'ordre des cartes de ce deck ». Le moteur en Draft avait déjà une seule source de
hasard, `Game/Chance`, une fonction pure de la graine et d'un compteur que l'état porte (`GameState::$draws`), et ne
s'en servait que dans la mise en place et la repioche, des pas imposés. Le mélange d'un effet tombe au milieu d'une
résolution, entre deux faits.

## Décision

L'instruction `shuffle` d'un effet tire sur **le même générateur**, `Chance::shuffle()`, au moment où l'exécuteur
l'applique : le compteur de l'état avance d'un, et rien d'autre n'est ajouté à l'état. La suite des faits ne porte
aucun fait de mélange — aucun siège ne le décide —, et le rejeu, qui applique les mêmes faits dans le même ordre, refait
le même mélange au même rang du compteur. Un deck de zéro ou une carte est mélangé aussi : le compteur avance, la règle
demande le mélange, pas un résultat.

## Conséquences

- Aucune montée de version de l'état : `draws` existait et était sérialisé.
- Un mélange décidé par l'adversaire (« your opponent … shuffles their deck ») reste un manque nommé tant que
  `Resolve/Actor` ne transpose pas le champ `zone` d'une instruction.
- Une politique de siège qui tire au hasard continue de ne pas tirer ici (`Policy/PolicyChance`).

## Corps

Le mélange d'un effet avance le compteur de hasard de la partie, à sa place dans la résolution ; aucun fait ne
l'enregistre et le rejeu le refait.

## Origine

Rédigé pour la fiche 3.6.25 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#le-hasard`) et dans le docblock de `Game/Resolve/Shuffles.php`.
