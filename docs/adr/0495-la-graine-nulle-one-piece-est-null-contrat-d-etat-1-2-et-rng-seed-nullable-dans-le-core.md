# ADR 0495 — La graine nulle One Piece est `null` : contrat d'état 1.2 et `rng_seed` nullable dans le Core ; les cinq réponses de la fiche E5/5.4

**Date** : 2026-12-01
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md`

## Contexte

L'ADR 0493 demande qu'une partie One Piece se crée sous une graine nulle, ses tirages déclarés. La fiche E5/5.4 s'est arrêtée à son livrable 2 : `GameState::$seed` est un `int`, `game_sessions.rng_seed` un `INT NOT NULL` du Core et `GameSessionSetupInterface::start()` ne prend qu'un entier, donc `null` ne passe pas sans une version de plus. La fiche a rendu deux lectures chiffrées et cinq questions.

## Décision

Raulnet, le 2026-12-01, a répondu aux cinq questions de la fiche, posées une par une :

1. **La graine nulle : A ou B ?** — « A + migration du Core » : `seed: null`, contrat d'état One Piece 1.2 ; `game_sessions.rng_seed` devient nullable et `GameSessionSetupInterface::start(?int)`.
2. **Ce qu'une partie de fixture devient après son dernier point** — « Déclarée pour toujours » : un scénario ne joue après son point aucun geste qui attende une réponse CPU ou un tirage non déclaré ; sinon le moteur lève.
3. **Les environnements de la fabrique** — « `test` seul » : l'outil de la task 242 se lance sous `APP_ENV=test`.
4. **Les réponses du siège CPU** — « Une politique déclarée » : une politique de `Game/Policy/` choisie pour la session déclarée (journal `controller: cpu`, paiement en un geste, `policyPicks` comme indice de reprise).
5. **La remise à zéro d'office à la limite** (ADR 0469, 0481) — « Déclarée comme toute réponse » : la position ne dépend que de la déclaration.

## Conséquences

- Le contrat d'état One Piece monte en 1.2 : `seed` porte un entier ou `null` ; les versions 1.0 et 1.1 se relisent telles quelles.
- Le Core change, hors du périmètre initial de la fiche : une migration rend `game_sessions.rng_seed` nullable, et `GameSessionSetupInterface::start()` prend `?int`. Riftbound partage ce contrat ; son comportement ne change pas.
- `Chance` et `PolicyChance` lèvent sur une graine `null` sans déclaration.
- La lecture B (`0` réservé) est écartée : `0` reste une graine comme une autre.
- Les livrables 3 à 7 de la fiche reprennent sur ces réponses.

## Corps

*(décision dite en conversation : les réponses de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-12-01, sans texte antérieur à recopier.
