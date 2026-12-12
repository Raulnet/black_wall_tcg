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
- [ ] 1.1 — Écran de création de partie (deck, comportement CPU)
- [ ] 1.2 — Setup animé (mulligan, first player)

### V2 — Actions du tour (une task par action)
- [ ] 2.x — play, attack, steal, sell, call, roll_in, react, pass... (une task chacune)

### V3 — Animations
- [ ] 3.1 — Brancher cp-anim.js sur chaque action

### V4 — Journal & snapshots
- [ ] 4.1 — Journal des actions relié aux snapshots
