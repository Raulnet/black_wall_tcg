# ADR 0893 — Le service natif alloue par mimalloc

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (« *garde fat, et on décide l'allocateur après la 2.3* », puis « *ok pour les 4 autres* » sur la recommandation de Fable, le 2026-12-23)
**Task** : `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md`

## Contexte

L'allocateur du système portait 40 % du temps d'une partie au profil de la fiche E13/0.1. Les fiches 2.2 à 2.6 ont retiré neuf allocations sur dix (de 633 276 à 56 471 par partie), et la question restait de savoir ce qu'un autre allocateur gagnerait encore. Mesuré trois fois : 35 % avant les optimisations (2.1), 20 % après la 2.3, 26 % sur le code de la 2.5.

## Décision

Les exécutables du workspace natif, `engine` et `bench`, allouent par mimalloc ; l'allocateur se pose dans `native/service`, jamais dans `native/core` ni dans le crate d'un jeu.

## Conséquences

- **Une partie passe de 2,43 à 1,80 ms au banc** sur le code de la 2.5 (−26 %), contre 1,89 ms pour jemalloc ([les mesures](../tasks/cyberpunk/E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md)).
- **Le pic de mémoire du banc passe de 14 à 21 Mo.**
- **Une dépendance de plus dans le service**, deux paquets dans `Cargo.lock`. L'image de compilation ne change pas : mimalloc ne demande que le compilateur C qu'elle porte déjà. jemalloc demandait `make`, qu'elle n'a pas.
- **Un second moteur le reçoit sans rien écrire** : il est lié par le service, qui enregistre les moteurs.
- **`native/core` ne nomme pas l'allocateur** : un autre exécutable bâti sur le core garde celui du système.
- **Aucun octet d'une réponse ne change.**

## Corps

La recommandation de Fable, validée par Raulnet : « L'allocateur : je recommande mimalloc, à mesurer une dernière fois après les 2.5 et 2.6 ; il ajoute une dépendance au service et monte la mémoire du banc de 14 à 21 Mo. » La dernière mesure, faite sur le code de la 2.5 par quatre lancements de dix passages à tour de rôle, confirme le choix.

## Origine

Rédigé le 2026-12-23 depuis la conversation et les mesures des fiches E13/2.1, 2.3 et 2.5.
