# Base de données Cyberpunk TCG — les versions du contrat d'état

> **Se consulte par ancre ou par titre, jamais entier**, et n'est `@`-importé par aucun `CLAUDE.md`.
> `.agent/database.md` (racine) garde le CONTRAT du Core — `game_snapshots.state` est un JSON opaque que le plugin
> possède et versionne — et un lien vers ce fichier.

## Les tables du plugin

<a id="tables"></a>

| Table | Rattachée à | Ce qu'elle porte |
|---|---|---|
| `cyberpunk_declaration` | `game_sessions.id` (unique, supprimée avec la partie) | la déclaration d'une partie sans graine (`Declaration::toArray()`, reprise à son snapshot 0) et, pour une partie copiée à un point, son origine — [la ligne](../Entity/CyberpunkDeclarationRow.php#la-ligne), [E8/4.5](../../../../docs/tasks/cyberpunk/E8-moteur/4.5-les-parties-de-fixture.md) |

## Le contrat de Cyberpunk est versionné, et sa version se lit à côté du payload

<a id="versions"></a>

`GameStateVersion::CURRENT` est ce que `game_snapshots.schema_version` reçoit pour un snapshot Cyberpunk ; le payload
est `GameState::toArray()` tel quel, décrit clef par clef dans
[`document/engine/state.md`](../document/engine/state.md) et tenu par `Resources/Schema/GameState.schema.json`, que
`Schema/GameStateSchema` applique par le contrat `JsonSchemaValidatorInterface` du Core. Les trois règles de la racine
s'appliquent : une version dit ce qu'un payload peut PORTER ; on ne stocke que ce que rien ne redérive ; la relecture
(`GameStateVersion::read()`) LÈVE `UnreadableState` sur une version, une clef ou une valeur inconnue.

**La dernière est la 1.12.** Chaque ligne dit ce qu'un payload de la version PRÉCÉDENTE signifie.

| Version | Date | Task | Ce qu'un payload de la version précédente signifie | ADR |
|---|---|---|---|---|
| **1.0** | 2026-12-08 | [E8/1.3](../../../../docs/tasks/cyberpunk/E8-moteur/1.3-le-contrat-d-etat-1-0.md) | aucune version ne la précède : l'état du palier A — les deux sièges et leurs neuf zones, la graine nullable et ses tirages, le tour, le premier joueur, la phase, la demande ouverte —, un dé ayant toujours une valeur | [0662](../../../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md), [0665](../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md), [0666](../../../../docs/adr/0666-un-de-de-gig-au-fixer-montre-sa-valeur-maximale.md) |
| **1.1** | 2026-12-09 | [E8/1.4](../../../../docs/tasks/cyberpunk/E8-moteur/1.4-le-tour-dans-l-etat-et-le-contrat-1-1.md) | un payload 1.0 est un état de la mise en place qu'aucun tour n'a touché, et se relit exactement : aucune carte en Lag ni équipée (`lag: false`, `equippedTo: null`), rien de vendu ni d'appelé ce tour (`soldThisTurn`, `calledThisTurn` à `null`), aucune attaque, aucun tour commencé les deux Fixers vides (`emptyFixerTurns: 0`), pas d'overtime, pas de résultat ; il ne porte jamais la phase `end`, et un payload 1.0 qui porte l'une de ces clefs lève | [0667](../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md), [0689](../../../../docs/adr/0689-une-carte-vendue-paie-des-le-tour-de-sa-vente.md), [0690](../../../../docs/adr/0690-une-carte-mise-en-eddies-par-un-effet-entre-face-cachee.md), [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.2** | 2026-12-09 | [E8/1.5](../../../../docs/tasks/cyberpunk/E8-moteur/1.5-les-demandes-et-les-actions-du-tour.md) | un payload 1.1 se relit tel quel : la 1.2 n'ajoute aucune clef, seulement les quatre demandes du tour (`roll_in`, `main_phase`, `react`, `steal`) aux valeurs de `request.kind` ; un payload 1.0 ou 1.1 qui pose l'une d'elles lève | [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.3** | 2026-12-09 | [E8/2.6](../../../../docs/tasks/cyberpunk/E8-moteur/2.6-la-start-phase.md) | un payload 1.0, 1.1 ou 1.2 ne s'est jamais arrêté dans une Start Phase : il se relit avec `phaseStep: null` ; un tel payload qui porte la clef lève | [0691](../../../../docs/adr/0691-le-premier-joueur-fait-sa-start-phase-entiere-au-tour-1.md), [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.4** | 2026-12-09 | [E8/2.10](../../../../docs/tasks/cyberpunk/E8-moteur/2.10-la-fin-du-tour-l-overtime-et-la-fin-de-partie.md) | un payload 1.3 se relit tel quel : la 1.4 n'ajoute aucune clef, seulement les quatre pas du contrôle de fin de tour (`end_of_turn_effects`, `lose_lag`, `reset_turn_actions`, `begin_overtime`) aux valeurs de `phaseStep` ; un payload d'avant la 1.4 qui en porte un lève | [0667](../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md), [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.5** | 2026-12-10 | [E8/1.7](../../../../docs/tasks/cyberpunk/E8-moteur/1.7-les-effets-dans-l-etat-et-le-contrat-1-5.md) | un payload 1.4 se relit exactement, sans effet : la 1.5 ajoute `effects` (la file des effets en attente, l'effet en cours de résolution, les effets à durée, les déclencheurs créés par un effet, les premières fois du tour), que le palier B n'a jamais écrit — `Effects::none()` ; un payload d'avant la 1.5 qui porte la clef lève | [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md), [0697](../../../../docs/adr/0697-le-palier-c-cyberpunk-execute-tout-le-corpus-set-par-set.md) |
| **1.6** | 2026-12-10 | [E8/1.8](../../../../docs/tasks/cyberpunk/E8-moteur/1.8-les-demandes-d-effet.md) | un payload 1.5 se relit tel quel : la 1.6 n'ajoute aucune clef, seulement les cinq demandes des effets (`optional_effect`, `choose_targets`, `choose_option`, `choose_number`, `order_effects`) aux valeurs de `request.kind` ; un payload d'avant la 1.6 qui pose l'une d'elles lève | [0698](../../../../docs/adr/0698-baseline-applique-tout-effet-facultatif-et-prend-le-premier-choix.md) |
| **1.7** | 2026-12-11 | [E8/2.13](../../../../docs/tasks/cyberpunk/E8-moteur/2.13-les-declencheurs-a-mot-clef.md) | un payload 1.5 ou 1.6 se relit avec `effects.resolver: null` : personne ne résout, la file sert le joueur du tour (10.13) ; un tel payload qui porte déjà `resolver` lève | — |
| **1.8** | 2026-12-11 | [E8/2.18](../../../../docs/tasks/cyberpunk/E8-moteur/2.18-les-declencheurs-ecrits-en-clair.md) | un payload 1.7 se relit tel quel : la 1.8 n'ajoute aucune clef, seulement le pas `end_of_turn_triggers` (8.16.1) aux valeurs de `phaseStep` ; un payload d'avant la 1.8 qui le porte lève | — |
| **1.9** | 2026-12-11 | [E8/2.21](../../../../docs/tasks/cyberpunk/E8-moteur/2.21-les-remplacements.md#livree) | un payload de 1.5 à 1.8 se relit avec `effects.replaced: []` et `effects.suspended: null` : aucun remplacement offert, aucun effet suspendu derrière l'un d'eux ; un tel payload qui porte déjà l'une de ces clefs lève | — |
| **1.10** | 2026-12-11 | [E8/2.22](../../../../docs/tasks/cyberpunk/E8-moteur/2.22-les-mots-clefs-d-effet.md#livree) | un payload 1.9 se relit tel quel : la 1.10 n'ajoute aucune clef, seulement une place de `effects.lasting[].at`, le mot-clef d'une ligne (`keywords.N`, {Go Solo} : la Legend peut attaquer ce tour, 11.29.1) ; un payload d'avant la 1.10 qui en porte une lève | — |
| **1.11** | 2026-12-11 | [E8/2.23](../../../../docs/tasks/cyberpunk/E8-moteur/2.23-le-corpus-entier.md#livree) | un payload 1.10 se relit tel quel : la 1.11 n'ajoute aucune clef, seulement une place de liaison, `effects.N.holder`, le porteur choisi d'un Gear qu'un effet joue (4.10.2, 11.7.3) ; un payload d'avant la 1.11 qui en porte une lève | — |
| **1.12** | 2026-12-11 | [E8/2.23.1](../../../../docs/tasks/cyberpunk/E8-moteur/2.23.1-les-formes-des-verbes-ecrits.md#livree) | un payload 1.11 se relit tel quel : la 1.12 n'ajoute aucune clef, seulement trois places de liaison — `effects.N.measured` (le Gig mesuré), `….by.{siège}` (la réponse d'un siège quand chaque joueur agit, 10.33) et `lines.{L}.…` (ce qu'une ligne plus tôt du même Program a lié, 4.14.2) ; un payload d'avant la 1.12 qui en porte une lève | — |
