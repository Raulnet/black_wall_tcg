# ADR 0930 — Un plan de jeu est une suite de plays dans le temps, découverte par le parcours des parties, et le mulligan se calcule des poids des cartes

**Date** : 2026-12-28
**Statut** : acceptée
**Décideur** : Raulnet (sept réponses, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/README.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/README.md)

## Contexte

E18 doit donner à un deck de Cyberpunk un plan de jeu par adversaire et par main de départ ([ADR 0924](0924-un-plan-de-jeu-decouvert-par-simulation-vaut-par-sa-decouverte-et-un-deck-en-a-un-par-archetype-adverse-et-par-main-de-depart.md)) et une réponse au mulligan ([ADR 0925](0925-la-decouverte-produit-aussi-les-mains-de-depart-et-le-mulligan-se-decide-par-la-chance-d-une-main-meilleure.md)), au-dessus des plays qu'E17 écrit ([ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)). Sept points revenaient à Raulnet : ce qu'est un plan, comment il se découvre, les pièces de la main ultime, la carte hors plan, la forme de la réponse au mulligan, ce qui suit un BREAK, et les parties qui nourrissent l'étape.

## Décision

Un plan de jeu est une suite de plays dans le temps. Il se découvre dans les parties, par un relevé du parcours. Les pièces de la main ultime sont les cartes du plan, pesées par la mesure. D'une carte hors plan le livre écrit trois faits, sans étiquette. Le livre porte les poids et la valeur d'une repioche, et la réponse au mulligan se calcule. Ce qui suit un BREAK se relève : un nouveau plan, le plan recommencé, ou un plan virtuel qui consiste à revenir au plan initial. E18 rejoue la série d'E17 avec les nouveaux relevés ; pour le moment les simulations sont courtes, pour tester le concept.

## Conséquences

1. **Un plan dit quoi viser et quand** : les plays du livre qu'un deck vise contre un adversaire, à une position, chacun avec le tour où il commence. Un deck en a plusieurs par matchup, et la main choisit entre eux.
2. **Le plan généraliste est celui calculé tous adversaires confondus** *(lecture de Fable, non contredite)* : c'est le plan par défaut de l'ADR 0886.
3. **Le parcours est la suite des plays qu'un siège a joués dans une partie**, tour par tour, comptée par adversaire et par position. Les plays sont ceux qu'on nomme à la campagne (E17/2.4) : une campagne ne connaît pas le livre autrement.
4. **Le DRIFT et le BREAK d'un plan se lisent comme ceux d'un play** ([ADR 0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md), [ADR 0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md)) : deux parcours de même début et de fins différentes sont des DRIFT mutuels, un parcours sans suite est un BREAK.
5. **Le poids d'une pièce est ce que sa présence dans une main gardée change au taux de victoire**, contre cet adversaire, à cette position. La main ultime est celle des six pièces qui pèsent le plus. Aucun nombre n'est choisi.
6. **Additionner les poids est un premier modèle** *(réserve de Fable)* : deux pièces d'un même play valent plus ensemble que séparées. La valeur prédite d'une main est confrontée à celle mesurée sur les mains exactes.
7. **Les trois faits d'une carte hors plan** : est-elle une pièce d'un autre play du livre ; porte-t-elle un Sell Tag ; que change sa présence dans une main gardée au taux de victoire.
8. **Toute main a sa réponse**, même jamais vue en simulation : garder ou changer est une comparaison entre la valeur de la main et celle d'une repioche, faite par une fonction pure, que le siège d'E19 appellera.
9. **La main partielle compte la chance de piocher la pièce manquante avant le tour où le plan en a besoin** *(complément de Fable, non contredit)* : ce tour vient du parcours.
10. **La réponse calculée est confrontée à la mesure** *(complément de Fable, non contredit)* : les campagnes jouent chaque départ main gardée et main changée.
11. **Les chances d'une main ultime et d'une main fonctionnelle sont publiées** ([ADR 0925](0925-la-decouverte-produit-aussi-les-mains-de-depart-et-le-mulligan-se-decide-par-la-chance-d-une-main-meilleure.md)) : elles se calculent sur la liste.
12. **Trois suites d'un BREAK, et une quatrième** : un nouveau plan ; le plan recommencé depuis sa première carte ; un plan virtuel de retour, ce qui est joué entre le BREAK et le retour sur la ligne là où elle a été quittée ; ou rien de cela avant la fin de la partie *(la quatrième est une lecture de Fable)*.
13. **Aucun frein à l'oscillation dans E18** *(proposition de Fable, non contredite)* : l'étape relève, elle ne bascule pas. Le frein de l'ADR 0886 se pose au cadrage d'E19.
14. **Les plans sortent des parties d'où sortent les plays** : la même série, mêmes listes et mêmes graines, donc les mêmes parties à l'octet, avec les relevés en plus.
15. **Les séries sont courtes tant que la machine de Raulnet ne tient pas de grosse simulation** : le premier livre teste le concept, chaque nombre porte son échantillon, et aucune fiche ne demande une série longue. Cela vaut aussi pour E17.
16. **Non tranché** : ce qui fait qu'une main « ouvre » un plan, donc ce qu'est une main fonctionnelle ; la fenêtre dans laquelle un retour se relève.

## Corps

| Question | Réponse de Raulnet |
|---|---|
| Qu'est-ce qu'un plan de jeu, concrètement ? | « une suite de plays dans le temps » |
| Comment un plan se découvre-t-il ? | « des parties, par un relevé du parcours » |
| Comment désigner les pièces de la main ultime, et ce que pèse chacune ? | « les cartes du plan, pesées par la mesure » |
| Que dit le livre de la sixième carte, celle qui n'est pas une pièce du plan ? | « trois faits, sans étiquette » |
| Sous quelle forme le livre donne-t-il la réponse au mulligan ? | « les poids et la valeur d'une repioche, la réponse se calcule » |
| Que fait E18 du retour après un BREAK ? | « un relevé de ce qui suit un BREAK, le plan/play peut être un nouveau plan, recommencer le plan, OU le nouveau plan est un plan virtuel qui consiste à revenir au plan initial » |
| Quelles parties nourrissent E18 ? | « la série d'E17, rejouée avec les nouveaux relevés, pour le moment les simulation seront relativement courte pour tester le concept. Ma machine actule ne tiendras pas de grosse simulation » |

## Origine

Rédigé le 2026-12-28 depuis la conversation, sans texte antérieur à recopier.
