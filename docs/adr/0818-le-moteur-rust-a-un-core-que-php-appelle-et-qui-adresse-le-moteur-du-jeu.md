# ADR 0818 — Le moteur Rust a un core que PHP appelle et qui adresse le moteur du jeu

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md`

## Contexte

Au cadrage de l'étape Rust, Fable a demandé où vit le code Rust du moteur Cyberpunk. Raulnet a répondu au-delà de l'emplacement : sur le sort du squelette C++, et sur l'architecture.

## Décision

Le dossier `native/` (C++) est purgé. Le Rust a, comme le PHP, un core que PHP appelle et qui, selon le jeu, adresse le moteur de ce jeu, derrière une interface.

## Conséquences

- Précise l'ADR 0812 : un seul service, dont le core ne nomme aucun jeu ; chaque jeu est un moteur enregistré, sans code partagé avec un autre (ADR 0064).
- Précise l'ADR 0738 : la purge de `native/` n'attend plus le premier code Rust (fiche E11/0.2).
- L'emplacement retenu par Fable sur cette réponse, à l'image de `src/Core` et `src/Plugin` : un workspace Rust sous `native/`, `native/core/` et `native/cyberpunk/` (fiche E11/1.1).

## Corps

La question posée par Fable :

> « Cadrage Rust — où vit le code Rust du moteur Cyberpunk dans le dépôt ? Aujourd'hui le squelette C++ est dans `native/` à la racine (`native/core/`, `native/plugins/cyberpunk/`), et tout le reste de Cyberpunk est dans `src/Plugin/CyberpunkTCG/`. Chaque jeu aura son propre moteur Rust, sans code partagé avec un autre (ADR 0064). »

Les réponses proposées : « `native/cyberpunk/` à la racine », « Dans le dossier du plugin ».

La réponse de Raulnet, en texte libre :

> « Le dossier native peut être purger, puisque qu'on abande le c++, ensuite l'objectif come pour le PHP, c'est d'avoir un core que le php peut appeler et que en fonction du jeux, le service peut appeler le bon service pour traiter la requête (SOLID, micro container, Interface, etc...) »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
