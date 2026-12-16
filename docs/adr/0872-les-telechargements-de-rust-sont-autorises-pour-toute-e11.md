# ADR 0872 — Les téléchargements de Rust sont autorisés pour toute E11

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md`

## Contexte

Aucune requête vers un tiers ne part sans l'accord de Raulnet. Le moteur Rust est compilé par son conteneur
([ADR 0815](0815-le-moteur-rust-est-compile-par-son-conteneur-jamais-suivi.md)) : la fiche 1.1 d'E11 télécharge
l'image Docker officielle de Rust et les dépendances du workspace depuis crates.io, et une fiche suivante peut en
ajouter une.

## Décision

Pour toute l'étape E11, les agents peuvent télécharger l'image Docker officielle de Rust depuis Docker Hub et les
paquets Rust depuis crates.io, à la 1.1 et chaque fois qu'une fiche ajoute une dépendance nommée dans sa fiche.

## Conséquences

- Chaque dépendance retenue est nommée dans la fiche qui l'ajoute, avec sa version et sa raison (critère de la 1.1) ;
  `Cargo.lock` est suivi.
- L'accord ne couvre que ces deux sources et ces téléchargements : `make db` (images One Piece) et
  `cyberpunk:cards:fetch --refresh` restent soumis à une demande.
- Aucune donnée du projet n'est envoyée.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « E11 est déjà cadrée depuis le 14 décembre (46 fiches, ADR 0812 à 0818) ; je viens de la mettre à jour sur la mesure
> d'aujourd'hui (81 parties de référence au lieu de 64). Sa première fiche de code, la 1.1 (le workspace Rust et son
> conteneur), a besoin du réseau : télécharger l'image Docker officielle de Rust depuis Docker Hub, puis les
> dépendances Rust (sérialisation JSON, serveur HTTP, hachage SHA-256) depuis crates.io, le dépôt public de paquets
> Rust. Aucune donnée du projet n'est envoyée, ce sont des téléchargements. Autorisez-vous ces téléchargements pour
> E11 ? »

Réponses proposées, sans recommandation : oui, pour toute E11 ; oui, pour la 1.1 seule ; non, pas maintenant.

Réponse de Raulnet, mot pour mot :

> Oui, pour toute E11

## Origine

Message de Raulnet du 2026-12-16 : « On peut déjà commencer le cadrage de E11 ».
