# ADR 0807 — Les deux cartes de Burn Bright sont interdites par la banlist

**Date** : 2026-12-13
**Statut** : remplacée par ADR-0809
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

L'ADR 0806 fait entrer Wired Reaver et Zhuo: Maine's Answer dans le corpus « sans être jouables ». Rien ne tenait ce « pas jouable » : le constructeur de deck accepte toute carte du corpus, et le moteur saute une ligne qu'il ne sait pas exécuter.

## Décision

« Pas jouable » est tenu par la banlist : les deux cartes sont interdites dans le format standard de Cyberpunk TCG, et l'interdiction est levée à la sortie de leurs règles.

## Conséquences

- La légalité est une donnée saisie à la main qu'aucun import n'écrit (`.agent/database.md`) : la fiche d'import dit comment ces deux lignes sont posées et survivent à `make db` sans qu'un importeur de cartes les écrive.

## Corps

La question posée par Fable :

> « Wired Reaver et Zhuo: Maine's Answer entrent dans le corpus sans être jouables : par quoi « pas jouable » est-il tenu ? (Aujourd'hui rien ne l'empêche : le constructeur de deck accepte toute carte du corpus, et le moteur saute une ligne qu'il ne sait pas exécuter.) »

La réponse de Raulnet, parmi « La légalité du deck les refuse », « Interdites par la banlist », « Absentes du constructeur », « Rien de plus pour l'instant » :

> « Interdites par la banlist »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
