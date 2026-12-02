# Base de données One Piece Card Game — les versions du contrat d'état

> **Se consulte par ancre ou par titre, jamais entier**, et n'est `@`-importé par aucun `CLAUDE.md`.
> `.agent/database.md` (racine) garde le CONTRAT du Core — `game_snapshots.state` est un JSON opaque que le plugin
> possède et versionne — et un lien vers ce fichier.

## Le contrat de One Piece est versionné, et sa version se lit à côté du payload

<a id="versions"></a>

`GameStateVersion::CURRENT` est ce que `game_snapshots.schema_version` reçoit pour un snapshot One Piece ; le payload
est `GameState::toArray()` tel quel, décrit clef par clef dans
[`document/engine/state.md`](../document/engine/state.md) et tenu par `Resources/Schema/GameState.schema.json`. Les
trois règles de la racine s'appliquent : une version dit ce qu'un payload peut PORTER ; on ne stocke que ce que rien ne
redérive ; la relecture (`GameStateVersion::read()`) LÈVE sur une version, une clef ou une valeur inconnue, et la
reprise (`GameStateVersion::resume()`) lève aussi sur un état d'autres artefacts `CardAst` que ceux servis.

**La dernière est la 1.2.** Chaque ligne dit ce qu'un payload de la version PRÉCÉDENTE signifie.

| Version | Date | Task | Ce qu'un payload de la version précédente signifie | ADR |
|---|---|---|---|---|
| **1.2** | 2026-12-01 | [E5/5.4](../../../../docs/tasks/one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md) | un payload 1.1 porte une graine entière : il se relit tel quel ; `seed: null` (une partie dont les tirages sont déclarés, `game_sessions.rng_seed` nul avec elle) n'y figure jamais | [0495](../../../../docs/adr/0495-la-graine-nulle-one-piece-est-null-contrat-d-etat-1-2-et-rng-seed-nullable-dans-le-core.md) |
| **1.1** | 2026-11-29 | [E5/4.36](../../../../docs/tasks/one-piece/E5-moteur/4.36-la-partie-nulle-apres-trois-tours-passes-par-chaque-joueur.md) | un payload 1.0 n'a pas la clef `lastGestureTurn` (le dernier tour où un geste a compté) : il se relit avec un compte de tours passés à zéro, la clef écrite au tour d'avant le sien (`turn − 1`, 0 avant le premier) ; la cause de fin `idle_turns` n'y figure jamais | [0462](../../../../docs/adr/0462-une-partie-one-piece-est-nulle-quand-les-deux-joueurs-passent-leur-tour-trois-fois-de-suite.md), [0463](../../../../docs/adr/0463-trois-reponses-de-raulnet-sur-la-partie-nulle-one-piece-une-don-donnee-ne-compte-pas-un-compte-commun-le-compte-montre.md) |
| **1.0** | 2026-11-23 | [E5/1.4](../../../../docs/tasks/one-piece/E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md), [E5/4.3](../../../../docs/tasks/one-piece/E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md) | aucune version ne la précède : l'état du moteur en Draft, figé tel quel, et la clef `artefacts` qui nomme le numéro du schéma des artefacts `CardAst` de la partie ([E5/4.4](../../../../docs/tasks/one-piece/E5-moteur/4.4-jouer-une-action-et-avancer.md)), entrée avant le premier snapshot d'une partie jouée, et la clef `policyPicks`, le compteur de hasard des politiques de siège ([E5/4.5](../../../../docs/tasks/one-piece/E5-moteur/4.5-la-projection-par-siege.md)), entrée sans changer de numéro | [0365](../../../../docs/adr/0365-un-snapshot-one-piece-porte-l-etat-tel-quel-les-mouvements-sont-servis-a-cote.md), [0366](../../../../docs/adr/0366-le-contrat-d-etat-one-piece-1-0-garde-outcomes-revealed-et-number-et-nomme-la-version-des-artefacts.md), [0369](../../../../docs/adr/0369-la-mise-en-place-one-piece-s-ecrit-en-trois-snapshots-la-clef-artefacts-porte-le-numero-du-schema.md), [0372](../../../../docs/adr/0372-un-enchainement-de-phases-one-piece-ecrit-un-snapshot-le-compteur-de-hasard-du-cpu-vit-dans-l-etat.md) |

## Le tampon de paiement d'un humain — `one_piece_payment_buffer`

<a id="tampon-de-paiement"></a>

**Une table du plugin, une ligne au plus par partie, sans historique**
([ADR 0363](../../../../docs/adr/0363-le-tampon-de-paiement-one-piece-d-un-humain-vit-dans-une-ligne-en-base-sans-historique.md)) :
`session_id` (clef unique vers `game_sessions`, `ON DELETE CASCADE`), `sequence` (le rang sur lequel le tampon a été
ouvert) et `buffer` (JSON, `PaymentBuffer::toArray()` tel quel, avec `about` — la carte que nomment les demandes du
paiement — et `ahead`, les DON!! engagées d'avance). Entité `Entity/OnePiecePaymentBufferRow`, sans
logique ; dépôt `Repository/OnePiecePaymentBufferRowRepository` ; lue et écrite par `Service/GameSetup/OnePiecePayments`.
Le Core ne la lit pas et aucun autre jeu non plus (ADR 0064).

**Ni un snapshot, ni un fait** (ADR 0224) : la ligne est écrasée à chaque geste, supprimée au paiement ou à
l'abandon, et **une ligne qui ne porte pas le dernier rang est nulle** — ignorée et supprimée à la lecture. Ce qu'elle
sert est décrit dans [`document/engine/state.md`](../document/engine/state.md#payment).

## La déclaration d'une partie sans graine — `one_piece_declaration`

<a id="declaration"></a>

**Une table du plugin, une ligne au plus par partie, écrite une fois**
([ADR 0498](../../../../docs/adr/0498-une-partie-de-fixture-one-piece-porte-sa-declaration-le-serveur-de-l-e2e-la-relit.md)) :
`session_id` (clef unique vers `game_sessions`, `ON DELETE CASCADE`) et `declaration` (JSON, `Declaration::toArray()`
tel quel — [la forme](../Game/Declared/Declaration.php#la-forme)). Entité `Entity/OnePieceDeclarationRow`, sans logique ;
dépôt `Repository/OnePieceDeclarationRowRepository` ; écrite par `Service/GameSetup/OnePieceDeclaredGames::start()`
avec la session, dans la même transaction et en environnement `test` seul, relue par `of()` dans tout environnement
pour une session sans graine. Le Core ne la lit pas et aucun autre jeu non plus (ADR 0064).

**Elle ne porte aucun rang** : l'état porte `draws` et `policyPicks`, si bien qu'un retour arrière reprend la
déclaration au bon rang sans toucher la ligne. Une ligne est une suite par partie : une branche après un point est une
autre partie. **Aucun import ne l'écrit** : `make db`, `make db-test` et `make db-e2e` la recréent vide avec le schéma ;
dans la base de l'e2e, la porte de copie des parties de fixture la recopie avec chaque point
([`OnePieceE2eFixtures`](../Service/GameSetup/OnePieceE2eFixtures.php#porte-de-copie), ADR 0505).
