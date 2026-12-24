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

## Livrée le 2026-12-24

**La cause est bien celle que la fiche nomme, et elle seule** : à chaque pas, `addSnapshot()` appelait `contains()`, qui
hydratait tous les états de la partie (550 en moyenne aux rangs 500 à 600).
Le nombre de requêtes, lui, ne dépendait pas du rang : c'est le poids d'une seule qui croissait.

**La solution** : `GameSession::$snapshots` est déclarée `fetch: 'EXTRA_LAZY'`. C'est la plus simple, parce qu'une
ligne du Core suffit aux trois jeux sans toucher un seul appelant ; et `contains()` sur un état neuf répond alors sans
requête, `add()` ne charge rien et `count()` devient un `COUNT`. Aucune migration, aucun changement de réponse HTTP,
d'ordre ni de `sequence`.

**Le garde** : `tests/Core/Session/GameSnapshotWriteTest.php` compte les snapshots hydratés pendant une écriture
(attendu 0, rendu 12 sans le correctif) et pendant un retour arrière (attendu 1, l'état recopié ; rendu 12). Il tient
aussi le doublon, le compte et l'ordre des rangs après écriture.

### Ce qui lit encore toute la partie

| Lecture | Besoin de tout ? | Suite |
|---|---|---|
| `PublicHistoryFactory` (Riftbound), par `PlayGameContextFactory` et `ChainViewFactory` : la Connaissance publique d'un siège | oui, chaque état jusqu'au rang lu | gardée ; [un siège `chain:` la refait à chaque décision](#siege-chain-244) |
| `E2eFixtureRecorder` (Core) : enregistre une fixture depuis une partie entière | oui | gardée |
| `CyberpunkRustDeclarations::liveSequences()` : la ligne vivante d'une partie **sans graine**, à chaque décision d'un siège CPU déclaré | non : le rang et le rang recopié suffisent, `ranksOf()` les rend sans payload | nommée, inchangée (plugin ; parties déclarées de test et d'e2e seulement) |
| `RiftboundMeasureGameCommand` : le dernier état d'une partie finie | non : `findLatest()` suffit | nommée, inchangée (une fois par partie, hors du site) |
| `ScenarioRunner`, `RiftboundGameSimulator`, `RiftboundInMemoryStateWriter` : `last()` | non | nommées, inchangées : la collection y est celle d'une partie montée en mémoire, déjà chargée |

**Ne lisent pas toute la partie** : le retour arrière (`findOneBySequence()`, `turnStarts()`), les journaux Cyberpunk
(`ranksOf()` sans payload, puis les seuls rangs voulus) et One Piece (les rangs de la page), la liste des parties
(`countBySessions()`). `GET /api/sessions/{id}/state` chargeait toute la collection pour son `snapshotCount` : il fait
désormais un `COUNT`, sans que son code ait changé.

## Mesures

<a id="cout-d-un-pas-244"></a>
### Le coût d'un pas selon son rang, avant et après — 2026-12-24

**Comment.** Le service que traverse `POST /api/sessions/{id}/advance`, sans la couche HTTP : à chaque pas,
l'`EntityManager` vidé, la session relue, `findLatest()`, `GameSessionPlayService::advance()`, puis `project()` sans siège.
`APP_DEBUG=0` pour les temps ; les requêtes sont comptées dans un second passage en `APP_DEBUG=1`. CPU contre CPU,
graine 7 : « gig control GGY » contre « Hanako Control BBG » (`baseline`, moteur Rust à un fil ; finie au rang 571, puis reprise au
rang 7 par le retour arrière pour atteindre 600), « Lux Proving Grounds » contre « Garen Proving Grounds »
(`deck_plan`). « Avant » est le code de `main` `b00cc9244`. L'index d'interactions de Riftbound n'était pas généré, dans
les deux passages : le temps absolu de ses pas peut différer sur une base complète, pas l'écart avant/après.

| Partie | Rangs | Temps moyen avant | après | Requêtes avant | après | Snapshots hydratés avant | après | Entités hydratées avant | après |
|---|---|---|---|---|---|---|---|---|---|
| Cyberpunk | 1 à 100 | 17,8 ms | 12,9 ms | 15,1 | 14,1 | 50,5 | 1 | 54,5 | 5 |
| Cyberpunk | 200 à 300 | 46,6 ms | 12,3 ms | 15,0 | 14,0 | 250 | 1 | 254 | 5 |
| Cyberpunk | 500 à 600 | 101,5 ms | 14,6 ms | 15,1 | 14,1 | 549,8 | 1 | 553,8 | 5 |
| Riftbound | 1 à 100 | 31,6 ms | 17,7 ms | 51,4 | 50,4 | 50,5 | 1 | 87,8 | 38,3 |
| Riftbound | 200 à 300 | 102,9 ms | 25,0 ms | 71,3 | 70,3 | 250 | 1 | 299 | 50,0 |
| Riftbound | 500 à 600 | 204,2 ms | 27,4 ms | 81,2 | 80,2 | 550 | 1 | 610,4 | 61,4 |

**Les états écrits sont les mêmes** : l'empreinte des 599 et des 600 états est identique avant et après.

**Ce qui monte encore côté Riftbound est le plateau, pas le rang** : 119 états des rangs 18 à 136, rejoués à
l'identique au-delà du rang 600 par un retour arrière, coûtent 19,7 ms contre 18,2, pour le même nombre d'entités (40,2).

<a id="siege-chain-244"></a>
### Un siège `chain:` de Riftbound relit encore toute la partie — 2026-12-24

« Utrecht Rq 1 Azir » contre « Utrecht Rq 2 Viktor », `chain:uniform` aux deux sièges, graine 21, après le correctif :
43 pas sur 299 hydratent toute la partie, ceux où la chaîne construit sa vue (`ChainViewFactory`). Ils prennent 274 ms
au rang 9, 1 209 ms au rang 89 et 2 889 ms au rang 297. La part de la relecture et celle du calcul de la décision ne sont
pas séparées ici. C'est une lecture du plugin, qui a besoin de l'historique ; ce comportement n'est pas le défaut.
