# ADR 0861 — Les remplacements reçoivent une neuvième liste de deck et une sixième partie enregistrée

**Date** : 2026-12-15
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-15, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md`

## Contexte

Trois cartes portent un remplacement que le moteur exécute (Deadman Transmitter, Jackie Welles: Mama's Favorite, Alt
Cunningham: Mother of Daemons). Aucune des huit listes de `Resources/Decks/` ne les contient, donc aucune partie
enregistrée ne pose de remplacement : la fiche E9/5.39 n'a pu éprouver son écran que par des tests unitaires.

## Décision

Une neuvième liste de deck rejoint `Resources/Decks/` et une sixième partie de fixture, à part, enregistre les
remplacements ; les cinq parties existantes ne changent pas.

## Conséquences

- La mesure du moteur (`cyberpunk:game:measure`) passe de 64 à 81 paires ordonnées, chaque liste étant aussi mesurée contre elle-même, et son rapport suivi est réécrit. La question posée disait « de 56 à 72 » : ce compte, qui oubliait ces paires, était faux.
- L'analyse des decks gagne une liste, rejouée par `make db`.
- La fiche E9/5.39 reçoit son spec d'écran sur les points de la nouvelle partie.

## Corps

La question posée par Fable :

> « Les remplacements « instead » (5.39). Trois cartes en portent un que le moteur exécute : Deadman Transmitter (FAQ
> Q72-Q74), Jackie Welles: Mama's Favorite (« you may pay 1 €$ … instead », règle 10.26, FAQ Q122-Q126) et Alt
> Cunningham: Mother of Daemons (FAQ Q38). Aucune des huit listes de decks du dépôt ne contient ces cartes, donc aucune
> partie enregistrée ne pose de remplacement : l'agent a livré l'écran (la modale d'ordre des remplacements, l'action
> remplacée écrite, l'effet suspendu) éprouvé par des tests unitaires seulement, jamais dans un navigateur. Pour le
> jouer à l'écran, il propose une neuvième liste (Jackie Mama's Favorite en Legend, deux Deadman Transmitter) et une
> sixième partie enregistrée à part ; les cinq parties existantes ne bougeraient pas, mais la mesure du moteur
> passerait de 56 à 72 paires et l'analyse des decks gagnerait une liste. Que fait-on ? »

Les réponses proposées : « Ajouter la liste et la partie », « Une partie sans nouvelle liste du dépôt », « Fusionner
tel quel ».

La réponse de Raulnet :

> « Ajouter la liste et la partie »

## Origine

Conversation du 2026-12-15, sans texte antérieur à recopier.
