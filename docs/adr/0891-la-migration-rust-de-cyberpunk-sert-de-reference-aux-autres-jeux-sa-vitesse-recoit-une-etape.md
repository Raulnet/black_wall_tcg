# ADR 0891 — La migration Rust de Cyberpunk sert de référence aux autres jeux, sa vitesse reçoit une étape

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (trois messages du 2026-12-23, à la lecture des mesures de la fiche E11/4.4)
**Task** : `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/README.md`

## Contexte

E11 s'est fermée sur un moteur Rust qui joue les 81 parties de référence à l'octet et 3,5 à 3,7 fois plus de parties par seconde que le PHP ([E11/4.4](../tasks/cyberpunk/E11-moteur-rust/4.4-la-vitesse-mesuree.md#mesures)). Ce portage visait l'identité à l'octet ; sa vitesse n'a été ni profilée ni travaillée, et son service joue une partie à la fois. Une passe e2e du plateau a montré par ailleurs qu'une partie y prend environ une seconde par pas, pour un moteur PHP qui joue la partie entière en 83 ms.

## Décision

La vitesse qui compte est celle des simulations, pas celle du plateau ; le moteur Rust de Cyberpunk reçoit une étape dédiée à sa vitesse (E13) ; et cette migration Rust est la référence des autres jeux : ce qu'elle apprend s'écrit pour eux.

## Conséquences

- **Le plateau n'est pas une cible de vitesse** : aucune fiche d'E13 ne touche à un écran, à une route de session ni à la suite e2e.
- **E13 mesure avant de changer** : sa première fiche est un profil, et aucune optimisation ne se cadre sans lui.
- **Ce qui sert tous les jeux vit dans `native/core`** : le banc de vitesse, le jeu en parallèle et le profil de compilation ne nomment aucun jeu, pour qu'un second moteur les reçoive sans les réécrire.
- **Ce qu'un second jeu doit lire est un guide** : E13 se ferme sur un document de migration — l'ordre suivi, les gardes, ce qui a coûté, ce qu'il faut écrire autrement dès le départ pour la vitesse.
- **Le moteur PHP reste la référence** : les 81 parties à l'octet gardent chaque changement d'E13.
- **Aucun facteur n'est promis** : la vitesse se publie, elle ne se fixe pas d'avance.
- Ajoute E13 à `docs/tasks/cyberpunk/ROADMAP.md`. Précise l'ADR 0709 (le Rust remplace le PHP jeu par jeu), dont le corps ne bouge pas.

## Corps

Les messages de Raulnet, mot pour mot, dans l'ordre :

> Ok, donc aucune importance de faire ces mesure. On a besoin de vitesse pour les simulations, pour le Board Player Vs CPU, la vitesse est suffisante

> Alors, par contre çà ne donne qu'un facteur X3.5 pour le rust Vs PHP, je penser gagner plus

> rajoute une nouvelle Etape avec ses tasks cadrer et lance un Opus la dessus. Important cette migration Rust doit nous servir de référence pour les autre jeux

Le premier répond à la mesure e2e du plateau ; le second aux nombres de la fiche E11/4.4 ; le troisième à la proposition de Fable de profiler le moteur avant de l'optimiser.

## Origine

Rédigé le 2026-12-23 depuis la conversation, sans texte antérieur à recopier.
