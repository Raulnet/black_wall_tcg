# La couverture du deck par le moteur

Un KPI, `engine_coverage`, calculé par `Kpi/OnePieceEngineCoverageKpi`. Il ne calcule rien : il recopie, pour chaque
carte du deck, ce que la lecture statique du moteur en dit.

<a id="source"></a>
## Ce qui est lu, et pourquoi pas le moteur lui-même

La lecture statique du moteur est `onepiece:engine:coverage` (`make onepiece-engine-coverage`), et le moteur est du
code Draft qu'aucune classe hors de `Game/` ne nomme ([ADR 0250](../../../../../docs/adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md),
`DraftGuardTest`). Ce KPI lit donc **sa sortie suivie**, `resources/engine-coverage/one_piece.json`, comme un fichier
de données — gardée par `make onepiece-engine-coverage ARGS=--check`, qui rougit sur une carte qui a bougé
([ADR 0325](../../../../../docs/adr/0325-la-couverture-d-un-deck-one-piece-par-le-moteur-se-lit-dans-son-registre-suivi.md)).
Le registre ne dépend pas des artefacts gitignorés : ce KPI est mesuré même quand les quatre autres ne le sont pas, et
« non mesuré » seulement quand le fichier manque.

<a id="engine-coverage"></a>
## `engine_coverage` — la forme du payload

**Mesure** : pour chaque carte du deck, Leader compris (`cards`, `[{number, copies, state, effects, executable,
remainders}]`, dans l'ordre du deck) : son état au registre du moteur — `jouable_en_entier` (chaque effet exécutable
en entier), `partielle` (au moins un, pas tous), `non_executee` (aucun), `sans_effet` (l'artefact n'écrit aucun
effet) —, ses effets, ceux exécutables en entier, et ses restes, le manque nommé, recopiés tels que le registre les
écrit ; le compte de cartes distinctes et d'exemplaires par état (`by_state`) ; les cartes du deck que le registre ne
porte pas (`not_in_ledger`), comptées dans aucun état ; `unread`, les cartes que le compilateur ne lit pas en entier
([lecture](kpi-effect.md#lecture)), nul quand les artefacts sont absents. **Règle** : aucune — c'est un état de
l'outillage, pas un fait du jeu. **Ne mesure pas** : une carte hors des listes de `Resources/Decks/`, que le registre
ne couvre pas ([limite](limits.md#moteur-hors-listes)) ; ce qu'une partie exécute réellement
(`make onepiece-game-skipped`).
