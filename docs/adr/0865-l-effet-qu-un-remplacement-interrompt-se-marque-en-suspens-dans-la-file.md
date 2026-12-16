# ADR 0865 — L'effet qu'un remplacement interrompt se marque « EN SUSPENS » dans la file

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md`

## Contexte

Quand un remplacement interrompt un effet en cours de résolution, la file des effets du plateau (fiche E9/5.39)
garde cet effet visible jusqu'à sa reprise et le marque « EN SUSPENS ». La file porte déjà le titre « EN ATTENTE ».
L'épreuve de design ne montre pas ce cas et ne donne aucun mot.

## Décision

L'effet interrompu porte « EN SUSPENS ».

## Conséquences

- Aucun changement de code : c'est ce que la fiche 5.39 a livré.
- Ce cas reste tenu par des tests unitaires seulement : aucune partie enregistrée ne l'atteint.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.39, effet interrompu par un remplacement (règles 10.24 à 10.29). Quand un remplacement interrompt un effet
> en cours de résolution, la file des effets du plateau garde cet effet visible jusqu'à sa reprise et le marque « EN
> SUSPENS ». La file porte déjà le titre « EN ATTENTE » pour les effets qui ne se résolvent pas encore. L'épreuve de
> design ne montre pas ce cas et ne donne aucun mot. Ce cas n'est tenu que par des tests unitaires (aucune partie
> enregistrée ne l'atteint). Quel mot l'effet interrompu doit-il porter ? »

Réponses proposées, sans recommandation : « EN SUSPENS » (en place) ; « INTERROMPU » ; « SUSPENDU » ; « REPREND
APRÈS ».

Réponse de Raulnet, mot pour mot :

> « EN SUSPENS » (en place)

## Origine

Question de forme rapportée par l'agent de la fiche 5.39, posée après sa fusion sur `main`.
