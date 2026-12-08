# ADR 0662 — Le moteur Cyberpunk est pur, et sa partie est en base dès le palier A

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ `CP-1` de la feuille de route, réponse « *En base dès le palier A* » à la question de cadrage de E8) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md`

## Contexte

Le moteur de One Piece a commencé par un Draft en mémoire, branché sur les sessions du Core bien plus tard
([ADR 0250](0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)). Le premier
livrable demandé au moteur de Cyberpunk est une partie **démarrée** (ADR 0661).

## Décision

Le moteur de Cyberpunk s'écrit pur, sous `src/Plugin/CyberpunkTCG/Game/`, testable sans base ; et dès le palier A il
est branché sur les contrats de siège du Core : `cyberpunk:game:init` et `POST /api/sessions` créent une
`GameSession`, l'état 0 est enregistré, et les décisions de la mise en place se jouent par `/action` et `/advance`
jusqu'au premier tour.

## Conséquences

- **Deux couches, un seul sens d'import** : `Game/` n'importe ni Doctrine, ni Symfony, ni le Core ; le branchement vit
  sous `Service/GameSetup/` et importe `Game/`. Un test le tient.
- **Aucun attribut `Draft`** : il n'y a pas de moteur provisoire à côté d'un moteur servi.
- **Le contrat d'état est versionné dès la première livraison** : un schéma JSON, sa version écrite dans
  `game_snapshots.schema_version`, une relecture qui lève sur une valeur inconnue.
- **Le palier A ne livre pas d'écran de partie** : le plateau est l'étape E9.

## Corps

Voir `docs/tasks/cyberpunk/ROADMAP.md`, ⚖️ `CP-1`.

## Origine

Réponse de Raulnet à la question de cadrage du 2026-12-08, sans texte antérieur à recopier.
