# ADR 0512 — `classification` reçoit un `game_id` : chaque jeu a son vocabulaire

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E1-corpus/1.3-classification-recoit-un-game-id-les-classifications-cyberpunk-en-base.md`

## Contexte

L'ADR 0511 demande les classifications d'une carte Cyberpunk en base. La cyberpunk E1/1.2 a mesuré et s'est arrêtée : `classification` est clefée sur `(category, origin_id)` sans `game_id`, seul Riftbound l'écrit ; les 39 étiquettes Cyberpunk ne rencontrent rien, mais `Unit`, `Gear` et `Legend` sont des lignes `cardType` de Riftbound et seraient partagées, `Program` serait une ligne neuve, et `DeckController::build` lit `findAllGroupedByCategory()` sans jeu — `Program` apparaîtrait dans le constructeur de deck de Riftbound.

## Décision

Raulnet, le 2026-12-02, entre « `classification` reçoit un `game_id` », « Vocabulaire partagé, liste filtrée » et « Les 39 étiquettes seulement » : « `classification` reçoit un `game_id` ».

## Conséquences

- `classification` porte un `game_id`, comme toute entité rattachée à un jeu : les types et les étiquettes d'un jeu sont séparés de ceux d'un autre, et les listes filtrent par jeu.
- C'est une modification du Core : la colonne, sa migration qui rattache les lignes existantes à Riftbound, la contrainte d'unicité, et les requêtes de Riftbound qui lisent le vocabulaire.
- L'import Cyberpunk écrit ensuite ses types et ses étiquettes dans son propre vocabulaire.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
