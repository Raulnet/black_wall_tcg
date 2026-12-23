# ADR 0888 — Le moteur natif d'un jeu est un contrat optionnel du Core

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : la fiche cyberpunk E11/4.3 (cadrée par Fable le 2026-12-14) pour le contrat ; sa forme par l'agent qui l'a livrée, soumise à la review
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/4.3-le-pont-php.md`

## Contexte

L'ADR 0812 met le moteur natif dans un service à côté du PHP, l'ADR 0818 veut un seul point d'appel qui adresse le moteur du jeu. Seul le harnais de parité du plugin Cyberpunk lui parlait ; le Core n'avait aucun moyen de demander à un jeu s'il a un second moteur.

## Décision

Le Core reçoit un contrat optionnel, `NativeGameEngineInterface`, résolu par jeu (`supports(Game)`) par `NativeGameEngineService` : une question sur l'une des quatre routes de jeu, une réponse dont le contenu reste opaque.

## Conséquences

- **Trois réponses distinctes** : `null` quand le jeu n'a pas de moteur natif, `NativeGameEngineUnavailable` quand il en a un qui ne répond pas ou répond hors de son contrat, `NativeGameAnswer` sinon.
- **Un refus de règle est une réponse servie** : l'issue (`Served`, `Refused`, `NotMigrated`, `Rejected`, `Failed`) dit laquelle, le contenu est celui du moteur, mot pour mot.
- **Le Core ferme les routes et les issues, jamais le contenu** : elles sont la forme commune à tout moteur natif (`native/core/CONTRACT.md`) ; la requête et le contenu sont des tableaux que seul le plugin lit.
- **Aucun repli** : un moteur natif arrêté est une erreur, jamais une partie rejouée par l'autre moteur sous son nom.
- Un second jeu qui reçoit son moteur natif ajoute un fournisseur dans son plugin ; le Core ne bouge pas.

## Corps

Une méthode par route aurait donné quatre signatures identiques — un tableau reçu, un tableau rendu — puisque le Core ne lit ni la requête ni la réponse. Une méthode et une liste fermée de routes disent la même chose.

Le contrat ne reprend pas `GameSimulatorInterface` : celui-ci rend un `SimulatedMatch`, une issue que le Core lit, là où un pont vers un second moteur doit rendre l'état et les faits entiers pour être comparé.

## Origine

Rédigé pour la fiche E11/4.3, sans texte antérieur à recopier.
