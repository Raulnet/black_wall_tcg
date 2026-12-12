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
- [ ] 1.3 — Tirage au sort: un d20 par joueur, le plus grand choisit qui commence (7.5.1) — anim lancer de dé + comparaison
- [ ] 1.4 — Choix premier/second — annonce
- [ ] 1.6 — Poser le deck dans sa zone — anim → zone Deck
- [ ] 1.7 — Mélanger les 3 Legends — anim mélange (tampon)
- [ ] 1.8 — Poser 3 Legends face cachée — anim → Legends area
- [ ] 1.9 — Dépenser 2 Legends (premier joueur) — ready → spent
- [ ] 1.11 — Piocher main de départ (6 cartes) — deck → main
- [ ] 1.12 — Mulligan (rendre, mélanger, repiocher 6) — main → deck → main
- [ ] 1.14 — Début de partie, premier joueur commence — bannière

### V2 — Actions du tour (une task par action)
- [ ] 2.x — play, attack, steal, sell, call, roll_in, react, pass... (une task chacune)

### V3 — Animations
- [ ] 3.1 — Brancher cp-anim.js sur chaque action

### V4 — Journal & snapshots
- [ ] 4.1 — Journal des actions relié aux snapshots
