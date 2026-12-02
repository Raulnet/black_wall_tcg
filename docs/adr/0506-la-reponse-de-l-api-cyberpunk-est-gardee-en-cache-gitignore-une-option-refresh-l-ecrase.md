# ADR 0506 — La réponse de l'API Cyberpunk est gardée en cache gitignoré ; une option `refresh` l'écrase

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md`

## Contexte

La fiche cyberpunk E1/1.1 prévoit une récolte unique de l'endpoint dans un cache gitignoré, rejouable sans réseau par une option qui nomme le cache.

## Décision

Raulnet, le 2026-12-02, pendant que la task s'écrit : « Pour cyberpunk, on doit pouvoir stocker dans un gitignore la reponse *.json de l'api, de manière a ne pas faire trop d'appel à leur API, avec une option refresh dans la command symfony qui fait l'import si on veux ecraser le cache ».

## Conséquences

- La réponse de l'API est gardée telle quelle, en fichiers `*.json` gitignorés.
- Par défaut, la commande lit ce cache et ne fait aucun appel à l'API quand il existe.
- Une option `--refresh` rappelle l'API et écrase le cache.
- Lecture de Fable : l'option est portée par la commande d'import, qui avec elle refait la récolte avant d'importer, et par la commande de récolte.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
