# ADR 0726 — Une task ne teste et ne valide que son action

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-13) — rédigé par Fable
**Task** : aucune — précise l'ADR 0725

## Contexte

L'ADR 0725 découpe le plateau et la migration Rust en une task par action. Restait à dire ce que ce grain achète.

## Décision

Une task par action sert à ne tester et ne valider qu'une action, et non toute la suite e2e à chaque fois, qui serait trop longue ; la même règle vaut pour le Rust.

## Conséquences

- **Les gardes d'une task du plateau sont ceux de son action** : son test unitaire et son spec e2e, partis de son point de fixture. Ni `make js-e2e` ni `make js-e2e-full` ne se rejouent à chaque task.
- **Les gardes d'une task de la migration sont ceux de son action** : son test Rust et sa parité contre le PHP sur cette action, pas la comparaison de toutes les parties.
- **La suite entière se joue à la fermeture d'un palier ou d'une étape**, consignée dans son README — la règle du 2026-11-07 étendue au Rust, dont la comparaison complète est l'étape finale de l'ADR 0725.
- **Ce que Raulnet valide d'une task est une action** : une capture ou un geste à l'écran, un résultat de parité.
- **Un merge qui touche un fichier partagé par plusieurs actions** (le gabarit, le lecteur de pas, l'arbitre) rejoue les specs des actions qui le lisent *(lecture de Fable, confirmée par Raulnet le même jour)* : c'est la seule exception.
- **Le plateau se teste sur UNE partie de test**, dont chaque action est un point : on ne rejoue pas toutes les parties mesurées du moteur pour une task d'écran.

## Corps

Raulnet, 2026-12-13 :

> « Important aussi pour le workflow, le faite d'avoir une Task par Action, c'est pour n'avoir à tester est valider q'une action et pas Tout le E2E à chauqe fois sinon çà seras trop long, même chose pour le Rust »

puis, sur l'exception et le cadrage du palier B du plateau :

> « Ok pour l'exception, cadre le palier B du plateau, mais on ne lance que une partie de test, pas besoin de rejouer les 36 parties »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
