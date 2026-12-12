# Feature: Cyberpunk BO — Boardgame Human vs CPU (UI)

## Objectif
Le back-office Cyberpunk permet de jouer une partie Human vs CPU avec le vrai
plateau (cp-board-kit.html) et les animations (cp-anim-kit.html).

## Règles
- Chaque action du jeu = une task dédiée, reliée à son snapshot (état avant/après)
  et à son animation (cp-anim-kit.html)
- Chaque action a ses tests dédiés
- La DB locale est jetable : rien ne s'appuie sur une session existante

## User stories
- [ ] Je crée une partie Cyberpunk Human vs CPU depuis le BO
- [ ] Je vois le plateau se remplir (zones, cartes, dés, gigs)
- [ ] Chaque action que je joue a son animation
- [ ] Le journal liste mes actions avec leur snapshot

## Vagues

### V0 — Inventaire des actions
- [ ] 0.1 — Lister toutes les actions du jeu Cyberpunk (depuis cp-board-actions-animations.md)
- [ ] 0.2 — Principe snapshot/tampon (retenu de OnePiece, ADR 0363): snapshot = stream état adversaire, tampon = mouvements non persistés

### V1 — Start game
- [x] 1.1 — Pièces du setup affichées (deck 40, 3 legends, 6 dés fixer) ✅
- [x] 1.2 — Écran de création de partie (partials BO, decks Cyberpunk) ✅
- [x] 1.3 — Zone tirage d20 (le plus grand choisit qui commence, 7.5.1) ✅
- [x] 1.4 — Annonce du first player après le choix (7.5.2) ✅
- [x] 1.6 — Deck posé face cachée dans sa zone (dos de carte) ✅
- [x] 1.7/1.8 — 3 Legends mélangées puis posées face cachée ✅
- [x] 1.9 — 2 premières Legends du first player en spent (7.7.4) ✅
- [x] 1.11 — Main de départ affichée (cartes face visible pour le viewer) ✅
- [ ] 1.11.1 — Refactor testable: extraire render() dans board-render.js (module ES) + tests node:test dans tests/js/unit/cyberpunk-board.test.js
- [ ] 1.12 — Mulligan (rendre, mélanger, repiocher 6) — main → deck → main
- [ ] 1.14 — Début de partie, premier joueur commence — bannière

### V2 — Actions du tour (une task par action)
- [ ] 2.x — play, attack, steal, sell, call, roll_in, react, pass... (une task chacune)

### V3 — Animations
- [ ] 3.1 — Brancher cp-anim.js sur chaque action

### V4 — Journal & snapshots
- [ ] 4.1 — Journal des actions relié aux snapshots
