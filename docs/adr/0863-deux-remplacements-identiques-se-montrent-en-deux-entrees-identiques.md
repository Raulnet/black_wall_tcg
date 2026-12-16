# ADR 0863 — Deux remplacements identiques se montrent en deux entrées identiques

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md`

## Contexte

La fiche E9/5.39 montre la demande `order_replacements` (règle 10.28.1) : une entrée par remplacement servi. Quand
deux Deadman Transmitter sont posés sur la même Unit, les deux entrées ont le même nom, le même texte et la même
vignette ; rien ne les distingue à l'écran.

## Décision

L'écran garde une entrée par remplacement servi, même quand deux entrées sont identiques. Rien n'est ajouté pour les
distinguer.

## Conséquences

- Aucun changement de code : c'est ce que la fiche 5.39 a livré.
- Le journal écrit ensuite « Applique le remplacement r1 », l'identifiant de l'offre : cette ligne n'est pas tranchée
  ici, elle relève de la question déjà ouverte des identifiants bruts dans le journal.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.39, deux Deadman Transmitter posés sur la même Unit (Meredith Stout) remplacent la même défaite : la
> demande order_replacements (règle 10.28.1) offre une entrée par remplacement. L'écran peint aujourd'hui deux entrées
> strictement identiques (même nom, même texte, même vignette), et le journal écrit ensuite « Applique le remplacement
> r1 », l'identifiant de l'offre. Comment l'écran doit-il montrer ces deux entrées ? »

Réponses proposées, sans recommandation : deux entrées identiques (en place) ; numérotées ; la carte illuminée ; une
seule entrée.

Réponse de Raulnet, mot pour mot :

> Deux entrées identiques (en place)

## Origine

Question de forme rapportée par l'agent de la fiche 5.39, posée après sa fusion sur `main`.
