# ADR 0935 — Les vingt et une lectures du contrat d'un playbook, de la coupe des combos et de leur index sont validées

**Date** : 2026-12-28
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-28) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.3-le-contrat-d-un-playbook.md`](../tasks/cyberpunk/E17-playbook/1.3-le-contrat-d-un-playbook.md), [`2.5`](../tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md), [`2.6`](../tasks/cyberpunk/E17-playbook/2.6-les-resultats-indexes-par-combo.md)

## Contexte

Les fiches 1.3, 2.5 et 2.6 d'E17 ont été livrées avec des lectures que leurs agents ont dû faire seuls : dix, six et cinq, chacune posée à Raulnet avec une recommandation. La fiche 2.1 attendait celles de la 1.3.

## Décision

Les vingt et une lectures sont gardées.

**Le contrat d'un playbook (1.3)**

1. La ligne et les issues s'écrivent sur le début, pas sur le play.
2. La ligne est le play dont la value totale est la plus grande, pas la value moyenne.
3. La synthèse compte aussi, pour chaque première carte qui suit un début, les parties où une autre carte liée est venue ensuite.
4. Le contre garde ses propres parties ; celui d'un DRIFT peut en compter où la ligne a été tenue ensuite.
5. Un play écarté ne peut plus être une ligne ; ses suites restent candidates.
6. Le poids d'un play n'additionne que les campagnes qui ont écrit sa ligne, et les nomme.
7. Une campagne où la liste est l'adversaire la pèse aussi, si elle y est seule sous sa signature.
8. Un play nommé que personne n'a joué s'écrit à zéro partie et ne peut pas être une ligne.
9. « Pas d'accès » se lit de l'absence du play ; l'API dit à part « écarté », et pour qui.
10. Le playbook ne recopie de la bibliothèque que les cartes d'un play.

**La coupe des combos (2.5)**

11. Un début sans value reste écrit quand une combo gardée le prolonge.
12. Les suites hors du graphe, quand on les demande, ont leurs propres cent places.
13. La synthèse et le contenu HTTP passent en `2.0`.
14. Le plafond du réglage reste à 200.
15. Les longueurs restent mêlées, sans part réservée ni doublon écarté.
16. L'étude de la recherche (E15/5.1) se joue sans les suites hors du graphe.

**L'index par combo (2.6)**

17. Une campagne d'avant la 2.5 entre dans l'index, recoupée comme aujourd'hui.
18. Les suites hors du graphe restent hors de l'index.
19. Deux budgets de `mcts` différents font deux performances côte à côte.
20. Quand deux campagnes ont joué les mêmes parties, la somme garde celle qui a le plus de graines.
21. Après un changement des cartes ou du moteur, c'est Raulnet qui supprime les campagnes d'avant, pour l'instant.

## Conséquences

- **Le contrat des issues gagne un compte** (lecture 3) : la fiche 2.1 l'écrit au contrat de la 1.1, à son exemple et au schéma, puis le relève ; la 3.2 peut alors écrire un DRIFT dérive par dérive.
- **Le contre est approché** (lecture 4) : la 3.2 le dit là où elle l'écrit.
- **Le poids penche vers le haut tant qu'un play n'est pas nommé à toutes les campagnes** (lecture 6) : c'est la raison de la fiche 2.4.
- **L'API a une quatrième réponse**, « écarté », avec sa portée (lecture 9) : fiches 4.2 et 3.3.
- **Un début sans value est l'exception à « aucune combo sans value »** de l'[ADR 0933](0933-une-campagne-garde-ses-cent-combos-les-plus-fortes-par-siege-et-par-position-aucune-sans-value-et-leurs-resultats-s-indexent-par-combo.md) (lecture 11).
- **Une campagne ne dit pas avec quel moteur elle a été jouée** (lecture 21) : le lui faire dire serait une autre fiche, non cadrée.

## Corps

Raulnet, 2026-12-28, aux lectures des trois fiches présentées ensemble :

> « oui aux vingt et une lectures et l'index doit être déjà monté »

## Origine

Rédigé le 2026-12-28 depuis la conversation ; les lectures sont celles des sections « Livrée » des trois fiches, numérotées ici de 1 à 21 dans l'ordre des fiches.
