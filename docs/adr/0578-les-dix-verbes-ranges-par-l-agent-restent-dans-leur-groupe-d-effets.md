# ADR 0578 — Les dix verbes rangés par l'agent restent dans leur groupe d'effets

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/5.3-les-reponses-de-raulnet-sur-les-filtres.md`

## Contexte

Dix verbes n'étaient pas nommés par le découpage de l'[ADR 0550](0550-un-filtre-par-groupe-d-effets-s-ajoute-a-celui-des-verbes-choisir-un-groupe-choisit-ses-verbes.md) ; la E2/5.3 les a rangés : `choose` → Deck search ; `roll`, `ignore`, `control`, `become` → Gigs ; `have`, `use` → Power and keywords ; `name` → Playing cards ; `win_fight`, `lose_fight` → Combat. Question posée : valider ce rangement ?

## Décision

Raulnet, le 2026-12-06 : « Oui, tel quel ».

## Conséquences

- Le dictionnaire `effect-groups.json` garde ce rangement ; la marque `placed` des dix verbes peut tomber.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-06, sans texte antérieur à recopier.
