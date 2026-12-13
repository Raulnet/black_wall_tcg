# ADR 0809 — La légalité déclarée par la source suffit à refuser les deux cartes de Burn Bright

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.7-les-deux-cartes-de-burn-bright-entrent-au-corpus-refusees-par-la-source.md`

## Contexte

L'ADR 0807 tenait « pas jouable » par la banlist. L'agent de la fiche E1/1.7 s'est arrêté comme prévu : aucune voie du dépôt ne pose une ligne de banlist qui survive à `make db`, et la source déclare déjà les deux cartes « not-legal » en `standard`, ce que la checklist d'un deck refuse déjà.

## Décision

Rien n'est posé dans la banlist. Wired Reaver et Zhuo: Maine's Answer sont refusées par la légalité que la source déclare, et redeviennent légales le jour où la source le dit.

## Conséquences

- Remplace l'ADR 0807. La règle « la banlist est saisie à la main, aucun import ne l'écrit » ne bouge pas.
- Leurs mots-clefs restent non définis (ADR 0805) : une légalité rendue par la source ne les rend pas exécutables.

## Corps

La question posée par Fable :

> « Burn Bright — comment poser l'interdiction ? Les deux cartes sont au corpus et en base (non fusionné). L'agent a trouvé deux faits. 1) La source les déclare déjà « not-legal » en standard : la checklist d'un deck les refuse déjà (« not legal according to the corpus source: Wired Reaver »), sans aucune ligne de banlist. 2) Aucune voie du dépôt ne pose une ligne de banlist qui survive à `make db` : la banlist est saisie à la main et aucun import ne l'écrit (règle du dépôt, fiche E4/3.1). Que fait-on ? »

La réponse de Raulnet, parmi « La source suffit », « Une banlist suivie dans le plugin », « À la main, en base » :

> « La source suffit »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
