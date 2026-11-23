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
redérive ; la relecture (`GameStateVersion::read()`) LÈVE sur une version, une clef ou une valeur inconnue.

**La dernière est la 1.0.** Chaque ligne dit ce qu'un payload de la version PRÉCÉDENTE signifie.

| Version | Date | Task | Ce qu'un payload de la version précédente signifie | ADR |
|---|---|---|---|---|
| **1.0** | 2026-11-23 | [E5/1.4](../../../../docs/tasks/one-piece/E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md) | aucune version ne la précède : l'état du moteur en Draft, figé tel quel | [0365](../../../../docs/adr/0365-un-snapshot-one-piece-porte-l-etat-tel-quel-les-mouvements-sont-servis-a-cote.md) |
