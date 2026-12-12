# ADR 0710 — L'ordre des remplacements d'une action se demande au joueur affecté

**Date** : 2026-12-12
**Statut** : acceptée
**Décideur** : cadrage de la fiche cyberpunk E8/2.23.4 (« *il se demande, par une demande d'effet, et `baseline` y répond par sa politique d'ordre de la 3.3 ; le contrat d'état monte si l'état doit porter ce choix* ») — rédigé par l'agent d'implémentation
**Task** : `docs/tasks/cyberpunk/E8-moteur/2.23.4-les-persistants-et-les-remplacements-restants.md`

## Contexte

Depuis la 2.21, une action qui rencontre plusieurs remplacements de même sorte les offre dans l'ordre des zones, sans rien demander. Les règles 10.28.1 et 10.28.2 laissent ce choix au joueur affecté. Deux Deadman Transmitters équipés à une même Unit en sont le cas du corpus (FAQ A72).

## Décision

- Quand deux remplacements de même sorte au moins, aucun encore décidé, portent sur la même action, le moteur ouvre la demande d'effet `order_replacements` au joueur affecté par l'action (10.28.1).
- Une réponse `apply_replacement:r{i}` désigne une marque de `effects.replaced` par sa place. La marque choisie est gardée et les autres marques non décidées de la même action sont retirées. Le geste ou l'instruction rejoue ensuite son passage, qui ouvre le remplacement choisi.
- Si l'action ne se fait plus une fois ce remplacement appliqué, les autres ne sont pas offerts (10.25). Sinon, ils sont marqués de nouveau au passage suivant, sans jamais revenir sur un remplacement déjà décidé (10.29.1).
- Entre plusieurs remplacements facultatifs, le joueur affecté choisit lequel est offert en premier, puis le contrôleur de ce remplacement répond à son « *may* » (10.28.2).
- `baseline` répond par la politique `first_met_replacement`, qui prend le premier remplacement servi : celui de la première zone, comme avant la 2.23.4.
- Le contrat d'état monte à 1.13 sans ajouter de clef : `order_replacements` rejoint les valeurs de `request.kind`. Un payload d'avant la 1.13 se relit tel quel, et lève s'il pose cette demande.

## Conséquences

- Avec deux Deadman Transmitters sur une Unit, le joueur choisit lequel est vaincu ; les deux ordres sont testés.
- Sur les 64 parties de la mesure, aucune ne rencontre deux remplacements de même sorte : `apply_replacement` y compte 0.
- Les trois parties de fixture Cyberpunk sont réenregistrées. Seule leur version de contrat change.

## Corps

Le livrable de la fiche :

> « **L'ordre entre plusieurs remplacements d'une même action, au choix du joueur affecté** (`10.28.1`, `10.28.2`), que la 2.21 n'a pas demandé : il se demande, par une demande d'effet, et `baseline` y répond par sa politique d'ordre de la 3.3 ; le contrat d'état monte si l'état doit porter ce choix. »

## Origine

La fiche E8/2.23.4, cadrée par Fable.
