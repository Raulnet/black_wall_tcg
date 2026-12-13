# ADR 0794 — Les rouges connus hors Cyberpunk restent notés

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : aucune

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

`make stan`, `make cs-check`, `HomeConsoleTest` sans son fichier généré et le scénario `session-drag.spec.js:272` de Riftbound ne sont pas corrigés tant que Cyberpunk n'est pas fini.

## Conséquences

- Ils restent consignés dans `.claude/SUIVI.md`.

## Corps

La question posée par Fable :

> « Dernière question — les rouges connus hors Cyberpunk, tous antérieurs à cette session : `make stan` (19 erreurs), `make cs-check` (9 fichiers), le test `HomeConsoleTest` rouge quand le fichier généré `var/effects-coverage-run.json` manque, et le scénario e2e Riftbound `session-drag.spec.js:272` (« taper puis poser sur sa Base ») rouge depuis novembre. Tu as fixé l'ordre « Cyberpunk seulement ». Qu'en fait-on ? »

La réponse de Raulnet :

> « Les laisser notés »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
