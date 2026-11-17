# ADR 0260 — Le dégât d'une `[Double Attack]` One Piece est un seul dégât de 2, remplacé en entier

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Non Dans One Piece TCG, Double Attack inflige 2 dégâts lors d'une seule attaque, et non deux attaques
distinctes.* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md`

## Contexte

`EB05-052` imprime « If you would take damage, you may trash this Character instead. ». Face à une attaque
`[Double Attack]` (`10.1.2.1` : les dégâts infligés passent à 2 au lieu de 1), Fable recommandait de lire le dégât de 2
comme deux dégâts de 1 successifs (`4.6.2.2`), le remplacement n'en effaçant qu'un. Le moteur en Draft ne proposait pas
le remplacement dans ce cas. Raulnet refuse cette lecture.

## Décision

`[Double Attack]` inflige **2 dégâts lors d'une seule attaque** : ce n'est pas deux attaques, ni deux fois « subir un
dégât ». Le joueur subit un dégât, dont la valeur est 2. Lecture de Fable de ce que cela fait au remplacement, à
corriger par Raulnet si elle est fausse : un remplacement de « subir un dégât » remplace ce dégât **en entier** — les
deux cartes de Vie restent en place.

## Conséquences

- Le remplacement est proposé une seule fois par attaque, avant le dégât, quelle que soit sa valeur.
- `4.6.2.2` décrit comment un dégât de X s'APPLIQUE (une carte de Vie après l'autre) ; il ne fait pas du dégât X
  événements à remplacer.
