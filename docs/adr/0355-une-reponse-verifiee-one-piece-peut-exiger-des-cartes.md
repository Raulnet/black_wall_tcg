# ADR 0355 — Une réponse vérifiée One Piece peut exiger des cartes

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0355 → 0357), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.26-les-reponses-du-23-novembre.md`

## Contexte

`EB01-030` *Loguetown* : « [Activate: Main] You may place this card and 1 card from your hand at the bottom of your deck
in any order: Draw 2 cards. » L'ADR 0348 laisse le joueur ordonner les deux cartes, par la demande d'ordre existante
(ADR 0301, 0310) : une seule réponse vérifiée (`Request/Arrangement`) qui porte la sélection et l'ordre complet. Les
candidates sont la carte elle-même et les cartes de la main ; la sélection en nomme deux, et la carte elle-même **doit**
en être. La réponse vérifiée ne savait dire que des candidates, des tailles et `sides` : une sélection de deux cartes de
la main y aurait été acceptée par `judge()`, puis refusée au paiement (`8.3.1.3`).

## Décision

- La réponse vérifiée porte un champ de plus, `required` : les candidates que toute sélection nomme. `judge()` refuse
  une sélection qui en omet une ; `Resolve/Pick::allows()` juge de même, si bien que l'offre et l'applicateur ne
  divergent pas.
- La forme servie (`Arrangement::toArray()`, sous `arrangements` de l'offre) gagne la clef `required`, toujours
  présente, `[]` quand rien n'est exigé.
- Une politique qui tire (`Policy/ArrangedAnswer`) tire les autres cartes, puis l'ordre de toutes ; sans carte exigée,
  ses tirages ne changent pas.
- Le coût se lit comme une seule action, `place_hand` avec `withThis` : le « place this card » du coût est absorbé, la
  carte elle-même ordonnée avec celles de la main (`Cost/CostReading#avec-cette-carte`).

## Conséquences

- Le panneau de l'écran (E6) qui ordonne des cartes (ADR 0301) lit `required` pour les présélectionner.
- Rien n'est ajouté à l'état, ni au fait : le fait enregistré reste l'ordre final.

## Corps

Une réponse vérifiée peut exiger des cartes parmi ses candidates (`required`), jugées par l'offre comme par
l'applicateur.

## Origine

Rédigé pour la fiche 3.6.26 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#reponse-verifiee`) et dans les docblocks de `Game/Request/Arrangement.php` et `Game/Resolve/Pick.php`.
