# ADR 0267 — La défaite par deck vide One Piece est un événement qu'un effet peut remplacer

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *De mon point de vue, Oui, l'effect namie remplace la regle de defaite en cas de mise à zero de la pioche.
Mais je verrais peut être autre chose, si la pioche et un event que le jeux ecoute, à cette event le jeux verifie si la pioche et
vide donc ne peut plus piocher, et declenche un nouvelle event "lose_by_empty_draw" et namie ecoute cette event et le remplace si
celui-ci arrive* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (l'artefact) et `E5-moteur/` (le moteur)

## Contexte

`OP03-040` imprime « When your deck is reduced to 0, you win the game instead of losing, according to the rules. ». On
pouvait y lire un effet de remplacement (`8.1.3.4`, le texte dit « instead ») ou un effet automatique ordinaire, qui se
déclencherait après que la défaite a été constatée. La forme restait nommée `game_result_replacement` au registre du
compilateur (fiche E4/5.1.6).

## Décision

L'effet de Nami **remplace la règle de défaite** quand le deck tombe à zéro.

Raulnet en donne aussi la mécanique : la défaite par deck vide n'est pas un constat muet, c'est un **événement** que le
jeu émet — le jeu écoute ce qui vide le deck, vérifie que le deck est vide, émet l'événement de défaite — et une carte
peut écouter cet événement et le remplacer quand il arrive.

## Conséquences

- L'artefact porte un effet de remplacement dont l'événement remplacé est la défaite par deck vide.
- Le moteur émet la défaite par deck vide comme un événement remplaçable, au moment où la règle la constate, et consulte
  les remplacements avant de terminer la partie — le chemin qu'il suit déjà pour un K.O. et pour un dégât.
- Précision de Fable sur le moment, par le règlement : la condition de défaite est d'avoir zéro carte dans son deck,
  constatée au traitement des règles (`1.2.1.1.2`, `9.2.1.2`) — pas de ne plus pouvoir piocher. L'événement s'émet donc
  dès que le deck est à zéro, quelle que soit l'action qui l'a vidé.
