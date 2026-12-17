# ADR 0877 — Les composants officiels de Rust et les images Docker officielles de base sont autorisés pour E11

**Date** : 2026-12-17
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-17) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md`

## Contexte

L'[ADR 0872](0872-les-telechargements-de-rust-sont-autorises-pour-toute-e11.md) autorise deux sources pour E11 :
l'image Docker officielle de Rust et crates.io. La fiche 1.1 en a utilisé deux de plus pour construire ses images :
`static.rust-lang.org`, le serveur officiel de Rust, d'où `rustup component add` installe `clippy` et `rustfmt`,
absents de l'image officielle ; et l'image Docker officielle `debian:trixie-slim`, qui porte seul l'exécutable final
(119 Mo au lieu de 1,3 Go). L'agent les a téléchargées avant que la question soit posée : l'écart a été rapporté à
Raulnet avant la fusion.

## Décision

Pour toute l'étape E11, `static.rust-lang.org` (composants officiels de Rust) et les images Docker officielles de
base (debian) sont autorisés, en plus de l'image Rust et de crates.io. La fiche 1.1 est fusionnée telle quelle.

## Conséquences

- `make start` de la pile principale télécharge ces images et ces composants à la première construction du service
  `engine`.
- Toute autre source se demande avant.

## Corps

Question posée à Raulnet le 2026-12-17 :

> « Fiche E11/1.1 (workspace Rust), prête à fusionner. L'ADR 0872 autorise deux sources : l'image Docker officielle de
> Rust et crates.io. L'agent en a utilisé deux de plus pour construire les images, et la fusion les ferait télécharger
> aussi sur votre pile principale au prochain make start : (1) static.rust-lang.org, le serveur officiel de Rust, pour
> installer clippy (analyse statique) et rustfmt (formatage), absents de l'image officielle ; sans eux la cible make
> cyberpunk-rust-lint n'existe pas. (2) l'image Docker officielle debian:trixie-slim (Docker Hub), qui porte seul
> l'exécutable final (119 Mo au lieu de 1,3 Go). Aucune donnée du projet n'est envoyée. Que décidez-vous pour ces deux
> sources ? »

Réponses proposées, sans recommandation : les deux, pour toute E11 ; debian oui, pas rust-lang.org ; aucune des deux.

Réponse de Raulnet, mot pour mot :

> Les deux, pour toute E11

## Origine

Rapport de l'agent de la fiche E11/1.1.
