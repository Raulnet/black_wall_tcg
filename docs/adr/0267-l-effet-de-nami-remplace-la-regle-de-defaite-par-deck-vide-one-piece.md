# ADR 0267 — L'effet de Nami remplace la règle de défaite par deck vide One Piece

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *De mon point de vue, Oui, l'effect namie remplace la regle de defaite en cas de mise à zero de la pioche.
Mais je verrais peut être autre chose, si la pioche et un event que le jeux ecoute, à cette event le jeux verifie si la pioche et
vide donc ne peut plus piocher, et declenche un nouvelle event "lose_by_empty_draw" et namie ecoute cette event et le remplace si
celui-ci arrive* » ; puis, sur cette seconde phrase : « *C'est une idée à confirmer* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (l'artefact) et `E5-moteur/` (le moteur)

## Contexte

`OP03-040` imprime « When your deck is reduced to 0, you win the game instead of losing, according to the rules. ». On
pouvait y lire un effet de remplacement (`8.1.3.4`, le texte dit « instead ») ou un effet automatique ordinaire, qui se
déclencherait après que la défaite a été constatée. La forme restait nommée `game_result_replacement` au registre du
compilateur (fiche E4/5.1.6).

## Décision

L'effet de Nami **remplace la règle de défaite** quand le deck tombe à zéro.

**Une idée à confirmer, pas une décision** (Raulnet le précise) : la défaite par deck vide pourrait être un événement que
le jeu émet — il écoute ce qui vide le deck, vérifie que le deck est vide, émet l'événement de défaite — et qu'une carte
écoute et remplace quand il arrive.

## Conséquences

- L'artefact porte un effet de remplacement dont l'événement remplacé est la défaite par deck vide.
- La forme que cela prend dans le moteur n'est pas arrêtée : l'idée d'un événement de défaite remplaçable s'instruit au
  cadrage de la task du moteur, et se confirme avec Raulnet avant d'être écrite. Elle rejoint le chemin que le moteur
  suit déjà pour un K.O. et pour un dégât (consulter les remplacements avant d'appliquer).
- Précision de Fable sur le moment, par le règlement : la condition de défaite est d'avoir zéro carte dans son deck,
  constatée au traitement des règles (`1.2.1.1.2`, `9.2.1.2`) — pas de ne plus pouvoir piocher. Si l'idée est retenue, l'événement
  s'émettrait dès que le deck est à zéro, quelle que soit l'action qui l'a vidé.
