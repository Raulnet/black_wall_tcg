# Feature: Cyberpunk TCG — moteur natif (C++/Rust)

## Objectif
Partir d'une base propre (Cyberpunk TCG, règles plus simples que Riftbound) pour
un moteur de simulation natif, mesuré par la campagne multi-decks (qui est découplée
du moteur via `GameSimulatorInterface`).

## Pourquoi Cyberpunk et pas Riftbound
- Riftbound a 1 400+ cartes et des mécaniques complexes (Layers, Chains, etc.)
- Cyberpunk TCG est plus récent, corpus plus petit, règles plus directes
- Base propre = pas de dette technique héritée

## User stories
- [ ] En tant que développeur, je lance une simulation Cyberpunk en natif et je mesure le débit
- [ ] En tant que développeur, la campagne multi-decks mesure le natif via le même contrat
- [ ] Le débit natif est publié dans le suivi pour décider PHP vs natif

## Vagues

### V0 — Questions ouvertes
- [ ] 0.1 — Langage (Rust vs C++), périmètre exact, contrat avec PHP

### V1 — Contrats
- [ ] 1.1 — Contrat `GameSimulatorInterface` pour Cyberpunk natif
- [ ] 1.2 — Format d'échange PHP ↔ natif (JSON sur stdin/stdout, ou HTTP local)
- [ ] 1.3 — Schéma des opérations compilées (mêmes opérations que le moteur PHP)

### V2 — Services logiques (C++ + pont PHP)
- [x] 2.1 — Sérialiseur d'état Cyberpunk PHP → JSON (GameState::toArray) ✅
- [x] 2.2 — Board natif C++ (struct miroir GameState, parse/serialize JSON) ✅
- [x] 2.3 — Sérialiseur opérations compilées (CardAst PHP → JSON ops) ✅
- [x] 2.4 — Interpréteur d'ops C++ (draw, play, attack, steal, end_turn) ✅
- [x] 2.5 — Boucle de simulation C++ (IA choisit → applyOp → victoire) ✅ stub
- [x] 2.6 — Générateur aléatoire déterministe C++ (splitmix64, testé) ✅
- [x] 2.7 — IA native C++ (4 niveaux d'information: N1, N1.5, N2, N3 GodMode) ✅ stub
- [ ] 2.8 — **IA par jeu, pas globale** : chaque plugin fournit sa propre IA native (Cyberpunk ≠ Riftbound ≠ One Piece) — même doctrine que le Core PHP (`CoreKnowsNoPluginTest`)
- [ ] 2.9 — **Niveaux d'information pour l'IA native** (décision Raulnet 2026-12-12) : N1 = voit seulement le board public, N2 = + decklist adverse (pour simulation), N3 "GodMode" = voit mains, pioches, tout — même échelle que les cases d'information PHP (guideline §2.2), pour mesurer l'impact de l'information sur le winrate
- [ ] 2.10 — **IA à mémoire limitée** : compte les cartes vues, se souvient des N dernières du trash (ex: 3), pas de decklist adverse — variante réaliste entre N1 et N2, pour mesurer ce que la mémoire courte change

### V3 — Services métier
- [x] 3.1 — Orchestrateur Core PHP (dispatch par jeu via contrat, appelle le natif) ✅
- [x] 3.2 — Parité: déterminisme natif vérifié (V1 mock, vraie parité avec les règles en V2.5+) ✅

### V4 — Exposition
- [x] 4.1 — `cyberpunk:native:simulate` branchée sur le Core natif (native-engine) ✅ 0.0002 s/partie
- [x] 4.2 — Campagne multi-decks avec --engine=native (même contrat, même rapport) ✅
- [x] 4.3 — Homepage affiche le moteur (PHP/NATIVE) + s/partie du dernier rapport ✅

### V5 — Vraies règles Cyberpunk dans le natif
- [x] 5.1 — Boucle de tour C++ (setup + 3 phases: start/main/end) ✅ stub effets
- [x] 5.2 — Vraie condition de victoire (7 Gigs, deck vide, overtime) ✅
- [x] 5.3 — Moteur d'effets C++ (triggers CardAst appliqués dans la boucle) ✅
- [x] 5.4 — Parité: 30 graines déterministes côté natif ✅ (parité exacte PHP suivra avec toutes les règles)

### V6 — Moteur complet (toutes les règles Cyberpunk)
- [x] 6.1 — Toutes les étapes du tour en C++ (TurnStep complet, ordre fidèle au PHP) ✅
- [x] 6.2 — EffectEngine complet C++ (pend/heard/moment/next/activate) ✅
- [x] 6.3 — Paiements (Pay) et combats (Attack/Fight/Block) en C++ ✅
- [x] 6.4 — Parité: 30 graines déterministes (61 assertions) ✅ — parité à l'octet avec le PHP quand les stubs seront remplacés

### V7 — BO Human vs CPU (Cyberpunk natif)
- [x] 7.1 — Boardgame Cyberpunk dans le BO (screenless supprimé, template play.html.twig) ✅
- [x] 7.2 — Comportement CPU 'native' (CpuBehaviour::Native + NativeCpuPolicy) ✅ V1 repli, V2 vrai appel HTTP
- [x] 7.3 — Board en temps réel (structure cp-board-kit, zones remplies depuis l'API) ✅

### V8 — Découpage implémentation BO (nouvelle feature à cadrer)
- [ ] 8.1 — Start game (setup, mulligan, choix first player) avec animations
- [ ] 8.2 — Action par action avec son animation (play, attack, steal, sell, call...) depuis cp-anim-kit.html
- [ ] 8.3 — Remplissage des zones du board (cartes, dés, gigs) depuis l'API state
- [ ] 8.4 — Panneau détail carte (cp-detail) branché sur les vraies cartes
- [ ] 8.5 — Journal des actions (log) alimenté par l'API journal

## Architecture native (décision Raulnet 2026-12-12)
Un seul binaire Core, dispatch par jeu — même doctrine que le Core PHP :

```
native/
├── core/
│   ├── main.cpp          ← serveur HTTP, reçoit {"game": "...", ...}
│   ├── game_plugin.h     ← contrat GamePlugin (interface)
│   └── registry.h        ← registre des plugins (REGISTER_NATIVE_PLUGIN)
├── plugins/
│   └── cyberpunk/        ← moteur + IA Cyberpunk (rng, board, ops, IA)
│   └── riftbound/        ← à venir
│   └── onepiece/         ← à venir
└── build.sh              ← compile core + tous les plugins
```

Le Core ne connaît aucun jeu. Ajouter un jeu = ajouter un dossier `plugins/<jeu>/`.

## Notes
- La campagne multi-decks est prête : elle mesure n'importe quel `GameSimulatorInterface`
- Métriques PHP de référence : 6-12 s/partie (Riftbound)

## Mesures constatées (2026-12-11)

| Moteur | s/partie | parties/s | Note |
|---|---|---|---|
| PHP Riftbound (simulateur) | 6–12 s | 0,08–0,15 | mesure campagne-multi-decks |
| **Natif C++ (stub V1)** | **0,0002 s** | **4 421** | stub déterministe, pas de vraie simu |

Le contrat HTTP est validé. V2 = vraie boucle de simulation avec opérations compilées.
