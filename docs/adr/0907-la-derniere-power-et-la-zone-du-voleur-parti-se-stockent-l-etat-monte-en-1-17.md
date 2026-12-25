# ADR 0907 — La dernière Power et la zone du voleur parti se stockent : l'état monte en 1.17

**Date** : 2026-12-25
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-25) — rédigé par Fable
**Task** : [cyberpunk E14/4.3](../tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md)

## Contexte

L'[ADR 0906](0906-le-vol-d-un-effet-garde-pour-voleur-l-unit-partie-gorilla-arms-s-aligne-sur-la-regle.md) aligne Gorilla Arms sur la règle : l'Unit partie reste le voleur, lue comme elle était quand elle était encore valide. L'agent de la fiche 4.3 s'est arrêté avant d'écrire : l'état `1.16` garde l'identité de l'Unit, pas sa dernière Power (les Gears sont détachés, les effets à durée retirés) ni sa zone (une Legend partie n'est plus lue comme une Unit). Appetite for Destruction, que la fiche prenait pour juste, ne l'est donc que sur l'identité. Fable a présenté trois points, un par un, sur une table d'options.

## Décision

1. **La dernière Power et la zone du voleur se stockent, et l'état monte en `1.17`.** Quand une pièce quitte le plateau alors qu'un effet en attente ou en cours la nomme comme voleur, on garde ces deux informations. Les deux cartes, Unit et Legend, deviennent justes.
2. **La Power gardée est celle de juste avant le départ**, bonus à durée et Gear compris, pas celle du déclenchement.
3. **Quand le Gear part seul après le déclenchement, l'Unit restée sur le plateau reste le voleur**, avec sa Power courante. C'est une conséquence notée de la correction, sans test dédié : aucune carte ne produit ce cas, aucune action n'étant permise pendant qu'un effet attend.
4. **Gorilla Arms détruit pendant la réaction, avant le vol, ne donne aucun second vol** : le Gear n'est plus là quand l'Unit vole, rien ne se déclenche. Un test le tient.

## Conséquences

- La fiche 4.3 est réécrite sur ces quatre points. Un état d'avant `1.17` reste lisible.
- Zéro octet changé est attendu dans les 81 parties, les 729 mises en place et les 483 scénarios, aucune carte du corpus ne produisant le cas *(attente de l'agent, non vérifiée)* : la fiche le prouve ou nomme chaque octet.
- Le point 4 est le comportement attendu du moteur d'aujourd'hui *(lecture de Fable, non vérifiée)* ; le test dira s'il le tient.
- L'agent a relevé une autre lecture d'une pièce partie, celle d'une Legend qui vole selon sa Power : la fiche la sonde et la nomme.
- Les numéros de règle sont dans la fiche et le code du plugin.

## Corps

Raulnet, 2026-12-25, mot pour mot, dans l'ordre des points :

> « Oui on stocke la Power et la zone, état 1.17, point suivant »

> « Oui la Power juste avant le départ, point suivant »

> « Comment un gear peut être supprimer avant le vol d'un gig ? »

> « Dans le premier cas. Une Unit avec Gorilla attack les gig, l'dversaire réagie avec un "quick" et detruit gorrilla. Dans ce cas au vol de gig l'unit n'as plus gorrilla et donc ne peut pas voler un autre gig »

> « Oui écris la fiche ainsi, et attend avant de relancer on va faire un udpate »
