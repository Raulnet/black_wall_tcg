# Base de données Cyberpunk TCG — les versions du contrat d'état

> **Se consulte par ancre ou par titre, jamais entier**, et n'est `@`-importé par aucun `CLAUDE.md`.
> `.agent/database.md` (racine) garde le CONTRAT du Core — `game_snapshots.state` est un JSON opaque que le plugin
> possède et versionne — et un lien vers ce fichier.

## Les tables du plugin

<a id="tables"></a>

| Table | Rattachée à | Ce qu'elle porte |
|---|---|---|
| `cyberpunk_declaration` | `game_sessions.id` (unique, supprimée avec la partie) | la déclaration d'une partie sans graine (l'objet [`declared`](../document/engine/http.md#declared), reprise à son snapshot 0) et, pour une partie copiée à un point, son origine — [la ligne](../Entity/CyberpunkDeclarationRow.php#la-ligne), [E8/4.5](../../../../docs/tasks/cyberpunk/E8-moteur/4.5-les-parties-de-fixture.md) |
| `cyberpunk_combo_performances` | `game.id` et `simulation_campaigns.id` (supprimée avec l'un ou l'autre) | ce qu'une chaîne a fait dans une campagne : [l'index des chaînes](#combos) — [la ligne](../Entity/CyberpunkComboPerformance.php), [E17/2.6](../../../../docs/tasks/cyberpunk/E17-playbook/2.6-les-resultats-indexes-par-combo.md) |

<a id="combos"></a>
### `cyberpunk_combo_performances` — une chaîne, une ligne par matchup

**Entièrement dérivée des synthèses stockées**, rien n'y est saisi : une campagne la remplit en se stockant, `cyberpunk:combos:index` la reconstruit, `--check` dit si elle en diffère. `make db` ne l'enchaîne pas, parce
qu'aucune campagne ne survit à `make db`. [Ce qu'une ligne veut dire](../document/engine/combos.md#index).

| Colonnes | Ce qu'elles portent |
|---|---|
| `game_id`, `campaign_id` | le jeu, et la campagne |
| `combo` | ses cartes dans l'ordre, [une espace entre deux](../document/engine/combos.md#clef), comparées par octets (`COLLATE "C"`) |
| `links` | [ce qui les lie](../document/engine/combos.md#clef), en un texte : `1>0:equipped` ; vide pour une combo |
| `definition` | [ce que la ligne compte](../document/engine/combos.md#definitions) : `chain`, ou `combo` si sa synthèse est en `1.3` ou `2.0`. Les deux ne s'additionnent pas, et seule `chain` entre dans un playbook |
| `seat` | la part de la synthèse d'où elle vient, `deck` ou `opponent` |
| `signature`, `rival_signature`, `position` | celle de qui la joue, celle d'en face, et la position **de qui la joue** |
| `lists` | les listes adverses de ces parties, par nom, une espace entre deux |
| `conditions` | [l'empreinte](../document/engine/combos.md#lire-l-index) de ce qui doit être pareil pour additionner |
| `games`, `wins` | les parties, les victoires |
| `value_…`, `start_turn_…`, `gap_…`, `power_played_…`, `eddies_spent_…`, `rival_power_defeated_…`, `gigs_stolen_…` | chacune `total` et `in_wins` : tout ce qui [s'additionne](../document/engine/combos.md#additionner) |

- **Unique** sur `(campaign_id, seat, signature, rival_signature, position, definition, combo, links)` : c'est aussi par là qu'une campagne se relit, se réécrit et se supprime.
- **`(game_id, combo)` retrouve toutes les chaînes des mêmes cartes**, et toutes celles qui commencent par elles.
- Doctrine ajoute un index sur chacune des deux clefs étrangères, que les deux premiers rendent inutiles ; ils restent, sans quoi le schéma et la migration ne diraient plus la même chose.

## Le contrat de Cyberpunk est versionné, et sa version se lit à côté du payload

<a id="versions"></a>

`state::CURRENT` (`native/cyberpunk/src/state/mod.rs`) est ce que `game_snapshots.schema_version` reçoit pour un snapshot Cyberpunk ; le payload
est l'état que le moteur rend, tel quel, décrit clef par clef dans
[`document/engine/state.md`](../document/engine/state.md) et tenu par `Resources/Schema/GameState.schema.json`, que
`Schema/GameStateSchema` applique par le contrat `JsonSchemaValidatorInterface` du Core. Les trois règles de la racine
s'appliquent : une version dit ce qu'un payload peut PORTER ; on ne stocke que ce que rien ne redérive ; la relecture
(`state::read_value`) REFUSE (`400 unreadable_state`) sur une version, une clef ou une valeur inconnue.

**La dernière est la 1.17.** Chaque ligne dit ce qu'un payload de la version PRÉCÉDENTE signifie.

| Version | Date | Task | Ce qu'un payload de la version précédente signifie | ADR |
|---|---|---|---|---|
| **1.0** | 2026-12-08 | [E8/1.3](../../../../docs/tasks/cyberpunk/E8-moteur/1.3-le-contrat-d-etat-1-0.md) | aucune version ne la précède : l'état du palier A — les deux sièges et leurs neuf zones, la graine nullable et ses tirages, le tour, le premier joueur, la phase, la demande ouverte —, un dé ayant toujours une valeur | [0662](../../../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md), [0665](../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md), [0666](../../../../docs/adr/0666-un-de-de-gig-au-fixer-montre-sa-valeur-maximale.md) |
| **1.1** | 2026-12-09 | [E8/1.4](../../../../docs/tasks/cyberpunk/E8-moteur/1.4-le-tour-dans-l-etat-et-le-contrat-1-1.md) | un payload 1.0 est un état de la mise en place qu'aucun tour n'a touché, et se relit exactement : aucune carte en Lag ni équipée (`lag: false`, `equippedTo: null`), rien de vendu ni d'appelé ce tour (`soldThisTurn`, `calledThisTurn` à `null`), aucune attaque, aucun tour commencé les deux Fixers vides (`emptyFixerTurns: 0`), pas d'overtime, pas de résultat ; il ne porte jamais la phase `end`, et un payload 1.0 qui porte l'une de ces clefs lève | [0667](../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md), [0689](../../../../docs/adr/0689-une-carte-vendue-paie-des-le-tour-de-sa-vente.md), [0690](../../../../docs/adr/0690-une-carte-mise-en-eddies-par-un-effet-entre-face-cachee.md), [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.2** | 2026-12-09 | [E8/1.5](../../../../docs/tasks/cyberpunk/E8-moteur/1.5-les-demandes-et-les-actions-du-tour.md) | un payload 1.1 se relit tel quel : la 1.2 n'ajoute aucune clef, seulement les quatre demandes du tour (`roll_in`, `main_phase`, `react`, `steal`) aux valeurs de `request.kind` ; un payload 1.0 ou 1.1 qui pose l'une d'elles lève | [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.3** | 2026-12-09 | [E8/2.6](../../../../docs/tasks/cyberpunk/E8-moteur/2.6-la-start-phase.md) | un payload 1.0, 1.1 ou 1.2 ne s'est jamais arrêté dans une Start Phase : il se relit avec `phaseStep: null` ; un tel payload qui porte la clef lève | [0691](../../../../docs/adr/0691-le-premier-joueur-fait-sa-start-phase-entiere-au-tour-1.md), [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.4** | 2026-12-09 | [E8/2.10](../../../../docs/tasks/cyberpunk/E8-moteur/2.10-la-fin-du-tour-l-overtime-et-la-fin-de-partie.md) | un payload 1.3 se relit tel quel : la 1.4 n'ajoute aucune clef, seulement les quatre pas du contrôle de fin de tour (`end_of_turn_effects`, `lose_lag`, `reset_turn_actions`, `begin_overtime`) aux valeurs de `phaseStep` ; un payload d'avant la 1.4 qui en porte un lève | [0667](../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md), [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md) |
| **1.5** | 2026-12-10 | [E8/1.7](../../../../docs/tasks/cyberpunk/E8-moteur/1.7-les-effets-dans-l-etat-et-le-contrat-1-5.md) | un payload 1.4 se relit exactement, sans effet : la 1.5 ajoute `effects` (la file des effets en attente, l'effet en cours de résolution, les effets à durée, les déclencheurs créés par un effet, les premières fois du tour), que le palier B n'a jamais écrit — aucun effet ; un payload d'avant la 1.5 qui porte la clef lève | [0692](../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md), [0697](../../../../docs/adr/0697-le-palier-c-cyberpunk-execute-tout-le-corpus-set-par-set.md) |
| **1.6** | 2026-12-10 | [E8/1.8](../../../../docs/tasks/cyberpunk/E8-moteur/1.8-les-demandes-d-effet.md) | un payload 1.5 se relit tel quel : la 1.6 n'ajoute aucune clef, seulement les cinq demandes des effets (`optional_effect`, `choose_targets`, `choose_option`, `choose_number`, `order_effects`) aux valeurs de `request.kind` ; un payload d'avant la 1.6 qui pose l'une d'elles lève | [0698](../../../../docs/adr/0698-baseline-applique-tout-effet-facultatif-et-prend-le-premier-choix.md) |
| **1.7** | 2026-12-11 | [E8/2.13](../../../../docs/tasks/cyberpunk/E8-moteur/2.13-les-declencheurs-a-mot-clef.md) | un payload 1.5 ou 1.6 se relit avec `effects.resolver: null` : personne ne résout, la file sert le joueur du tour (10.13) ; un tel payload qui porte déjà `resolver` lève | — |
| **1.8** | 2026-12-11 | [E8/2.18](../../../../docs/tasks/cyberpunk/E8-moteur/2.18-les-declencheurs-ecrits-en-clair.md) | un payload 1.7 se relit tel quel : la 1.8 n'ajoute aucune clef, seulement le pas `end_of_turn_triggers` (8.16.1) aux valeurs de `phaseStep` ; un payload d'avant la 1.8 qui le porte lève | — |
| **1.9** | 2026-12-11 | [E8/2.21](../../../../docs/tasks/cyberpunk/E8-moteur/2.21-les-remplacements.md#livree) | un payload de 1.5 à 1.8 se relit avec `effects.replaced: []` et `effects.suspended: null` : aucun remplacement offert, aucun effet suspendu derrière l'un d'eux ; un tel payload qui porte déjà l'une de ces clefs lève | — |
| **1.10** | 2026-12-11 | [E8/2.22](../../../../docs/tasks/cyberpunk/E8-moteur/2.22-les-mots-clefs-d-effet.md#livree) | un payload 1.9 se relit tel quel : la 1.10 n'ajoute aucune clef, seulement une place de `effects.lasting[].at`, le mot-clef d'une ligne (`keywords.N`, {Go Solo} : la Legend peut attaquer ce tour, 11.29.1) ; un payload d'avant la 1.10 qui en porte une lève | — |
| **1.11** | 2026-12-11 | [E8/2.23](../../../../docs/tasks/cyberpunk/E8-moteur/2.23-le-corpus-entier.md#livree) | un payload 1.10 se relit tel quel : la 1.11 n'ajoute aucune clef, seulement une place de liaison, `effects.N.holder`, le porteur choisi d'un Gear qu'un effet joue (4.10.2, 11.7.3) ; un payload d'avant la 1.11 qui en porte une lève | — |
| **1.12** | 2026-12-11 | [E8/2.23.1](../../../../docs/tasks/cyberpunk/E8-moteur/2.23.1-les-formes-des-verbes-ecrits.md#livree) | un payload 1.11 se relit tel quel : la 1.12 n'ajoute aucune clef, seulement trois places de liaison — `effects.N.measured` (le Gig mesuré), `….by.{siège}` (la réponse d'un siège quand chaque joueur agit, 10.33) et `lines.{L}.…` (ce qu'une ligne plus tôt du même Program a lié, 4.14.2) ; un payload d'avant la 1.12 qui en porte une lève | — |
| **1.13** | 2026-12-12 | [E8/2.23.4](../../../../docs/tasks/cyberpunk/E8-moteur/2.23.4-les-persistants-et-les-remplacements-restants.md#livree) | un payload 1.12 se relit tel quel : la 1.13 n'ajoute aucune clef, seulement la demande `order_replacements` aux valeurs de `request.kind` — le joueur affecté choisit lequel des remplacements de même sorte qu'une action rencontre s'applique (10.28.1), qu'un payload d'avant prenait dans l'ordre des zones sans le demander ; un payload d'avant la 1.13 qui la pose lève | [0710](../../../../docs/adr/0710-l-ordre-des-remplacements-d-une-action-se-demande-au-joueur-affecte.md) |
| **1.14** | 2026-12-13 | [E8/2.23.5](../../../../docs/tasks/cyberpunk/E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md#livree) | un payload 1.13 se relit tel quel : la 1.14 n'ajoute aucune clef, seulement deux places — une liaison `triggers.N`, l'Unit qu'un Gear portait quand son {Defeated} s'est déclenché (11.6.3), et un effet à durée qui nomme un Program qu'aucune zone ne tient, envoyé sous le deck de son propriétaire une fois résolu (11.15.3) ; un payload d'avant la 1.14 qui en porte une lève | [0711](../../../../docs/adr/0711-le-porteur-d-un-gear-vaincu-et-le-program-envoye-sous-le-deck-sont-deux-places-du-contrat-1-14.md) |
| **1.15** | 2026-12-17 | [E11/2.2.2](../../../../docs/tasks/cyberpunk/E11-moteur-rust/2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md#livree) | un payload 1.14 se relit tel quel, et lève s'il porte la clef `fight` : une marque de `effects.replaced` peut la porter (`{attacker, target}`), le fight perdu d'un perdant dont la défaite attend un remplacement, dont il garde les bonus « while fighting » et « while attacking » jusqu'à sa défaite une fois l'attaque finie ([ADR 0880](../../../../docs/adr/0880-le-perdant-d-un-fight-garde-son-bonus-de-combat-jusqu-a-sa-defaite-meme-apres-la-fin-de-l-attaque.md)) |
| **1.16** | 2026-12-25 | [E14/0.1](../../../../docs/tasks/cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md#livree) | un payload 1.15 compte ses tirages en UN nombre, le rang dans un flux qu'on ne tire plus ; il se relit avec `randomDraws` par source — `{chooser, decks, dice}` —, à zéro partout pour une partie à graine, qui se poursuit donc sur des sources neuves, et rangé où en est sa déclaration pour une partie déclarée ; un tel payload qui porte déjà la forme par source lève. Les snapshots stockés ne sont pas réécrits ; le détail d'un de leurs pas qui avait tiré sous une graine ne se redérive plus et vaut `null` ([la relecture](../document/engine/state.md#tirages-1-16)) | [0900](../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md) |
| **1.17** | 2026-12-25 | [E14/4.3](../../../../docs/tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md#livree) | un payload 1.16 se relit tel quel, et lève s'il porte la clef `thief` : un effet peut la porter (`{zone, power}`), la zone et la Power de la pièce qui en est le voleur, juste avant qu'elle quitte le plateau (10.10.1) ; un voleur déjà parti dans un payload 1.16 s'y lit à sa Power imprimée ([la relecture](../document/engine/state.md#voleur-1-17)) | [0907](../../../../docs/adr/0907-la-derniere-power-et-la-zone-du-voleur-parti-se-stockent-l-etat-monte-en-1-17.md) |
