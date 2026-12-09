# ADR 0693 — baseline joue la première action légale dans un ordre écrit

**Date** : 2026-12-09
**Statut** : acceptée
**Décideur** : Raulnet (question 6 sur 6 du palier B, 2026-12-09, réponse « *Première action légale* ») — rédigé par Fable
**Task** : cadrage du palier B de `docs/tasks/cyberpunk/E8-moteur/README.md`

## Contexte

Le critère de sortie de E8 veut que le comportement par défaut du plugin soit « un aveu nommé (une politique simple), jamais un seuil choisi ». `baseline` commence et garde sa main ([ADR 0663](0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md)) ; restait son tour.

## Décision

`baseline` joue la première action légale dans un ordre fixe et écrit : lancer le plus petit dé du Fixer, vendre la première carte vendable, jouer la première carte payable, attaquer dès qu'une cible existe (le Gig area d'abord), voler le premier dé, ne pas réagir, puis passer. Aucun score, aucun seuil.

## Conséquences

- **Chaque politique du tour est un aveu nommé**, écrit en `decided_by`.
- **Aucun second comportement** (« passe toujours ») n'est offert au palier B.
- **L'ordre est une donnée de la politique**, pas du moteur ([ADR 0065](0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

## Corps

Voir le README de l'étape E8, section « ⚖️ à trancher au cadrage de l'étape », palier B.

## Origine

Réponse de Raulnet du 2026-12-09, sans texte antérieur à recopier.
