# Task 244 — L'écriture d'un snapshot ne relit pas la partie

**Cadrée le 2026-12-24**, sur la décision de Raulnet du même jour ([ADR 0903](../adr/0903-avant-le-gel-les-listes-portent-leurs-domaines-apres-e12-trois-fiches-precedent-e14.md), point 1). **Task du CORE**, transversale aux jeux, trouvée par la fiche [cyberpunk E12/4.1](cyberpunk/E12-retrait-du-moteur-php/4.1-une-session-creee-et-jouee-sur-le-rust.md).

## Le fait qui la fonde

`GameSession::addSnapshot()` (`src/Core/Session/Entity/GameSession.php`) appelle `$this->snapshots->contains($snapshot)`, ce qui charge toute la collection des snapshots de la partie, chacun avec son état complet. Écrire un pas coûte 17 ms en moyenne sur les cent premiers rangs et 73 ms du 200e au 300e, pour tout jeu ([le relevé](cyberpunk/E12-retrait-du-moteur-php/README.md)).

## Livrable

1. **Écrire un snapshot ne charge plus les précédents** : le coût d'un pas ne dépend plus du rang. La solution est choisie sur mesure (collection `EXTRA_LAZY`, écriture par le dépôt sans passer par la collection, ou autre) ; les trois jeux passent par le même chemin.
2. **Le relevé avant et après**, en `## Mesures` : le temps d'un pas aux rangs 1 à 100, 200 à 300 et 500 à 600, sur une partie Cyberpunk et une partie Riftbound.
3. **Ce qui lit encore toute la collection** est listé (retour arrière, journal, relecture) : une lecture qui en a besoin la garde, les autres sont nommées sans être changées.

## Hors périmètre

- Stocker un état initial et les seuls mouvements : un cadrage à part, plus tard, avec Raulnet (ADR 0903, point 1).
- Le schéma de `game_snapshots` : aucune migration.

## Critères d'acceptation

- Les tests `tests/Core/Session`, `tests/Api` et l'e2e des trois jeux touchés par le chemin d'écriture à 0.
- Un test qui échoue si écrire un snapshot charge la collection (compte des requêtes ou des entités hydratées).
- `make stan` sans erreur nouvelle.
