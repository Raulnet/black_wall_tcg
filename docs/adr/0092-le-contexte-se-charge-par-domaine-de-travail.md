# ADR 0092 — Le contexte auto-chargé se découpe par domaine de travail : le socle à la racine, le reste où il sert

**Date** : 2026-09-24
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 de la task-153, option A)
**Task** : `docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md`

## Contexte

`CLAUDE.md` racine importait les douze `.agent/*.md` à chaque tour, quel que soit le travail en cours, et le total n'était jamais passé sous la limite de l'outil sur une session de plugin.

## Décision

Option A : le socle (`architecture`, `conventions`, `plugin`, `database`) reste importé à la racine ; les huit autres sont importés par un `CLAUDE.md` de répertoire là où ils servent, et `lua.md` n'est importé nulle part tant que sa couche n'existe pas.

## Conséquences

- Aucun fichier `.agent/` ne change de chemin : seul change qui l'importe.
- Un répertoire qui reçoit plusieurs imports a un seul `CLAUDE.md` court (une phrase, puis les `@`).
- `src/Plugin/Riftbound/CLAUDE.md` n'importe rien de plus ; ses sous-répertoires portent les leurs.
- `lua.md` reste cité par `architecture.md` et se chargera le jour où `resources/lua/` ou `src/Core/Lua/` existera.

## Corps

| Fichier | Importé par | Pourquoi là |
|---|---|---|
| `architecture.md`, `conventions.md`, `plugin.md` | racine | le socle : vrai pour tout travail, y compris cadrer une task |
| `database.md` | racine | 202 citations, et tout schéma qui monte (plugin) comme toute entité (Core) le lit |
| `routing.md` | `src/Api/`, `src/Controller/`, `templates/`, `public/`, `src/Core/Session/` | le contrat HTTP et le bloc « session » |
| `frontend.md` | `templates/`, `public/` | Bootstrap, thème, pas de chaîne d'assets |
| `ai.md` | `src/Core/AI/`, `src/Core/Optimizer/`, `src/Plugin/Riftbound/Game/Decision/` | scorer, profils, optimiseur |
| `moteur.md` | `src/Plugin/Riftbound/Game/`, `src/Core/Session/`, `src/Api/` | la doctrine commune du moteur |
| `plateau.md` | `templates/`, `public/` | la doctrine commune du front de partie |
| `plan-de-deck.md` | `src/Core/Deck/`, `src/Plugin/Riftbound/Kpi/`, `src/Plugin/Riftbound/Resources/Decks/` | le cycle du plan |
| `roadmap.md` | `docs/tasks/` | il sert à CADRER, donc quand on ouvre un dossier de task |
| `lua.md` | **nulle part** tant que ni `resources/lua/` ni `src/Core/Lua/` n'existent ; le fichier reste, `architecture.md` le cite | une couche non implémentée ne se charge pas à chaque tour |

## Origine

`docs/tasks/task-153-le-contexte-se-charge-par-domaine-de-travail.md`, § « ⚖️ n°1 — ce qui reste importé à la racine (Raulnet) », option A, commit `2b41866d`.
