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

### V2 — Services logiques
- [ ] 2.1 — Sérialiseur d'état Cyberpunk → JSON
- [ ] 2.2 — Désérialiseur JSON → état natif

### V3 — Services métier
- [ ] 3.1 — Orchestrateur natif (lance le binaire, envoie l'état, reçoit le résultat)

### V4 — Exposition
- [ ] 4.1 — Commande `cyberpunk:game:simulate --native`
- [ ] 4.2 — Campagne multi-decks branchée sur le natif (même contrat)

## Notes
- La campagne multi-decks est prête : elle mesure n'importe quel `GameSimulatorInterface`
- Métriques PHP de référence : 6-12 s/partie (Riftbound)

## Mesures constatées (2026-12-11)

| Moteur | s/partie | parties/s | Note |
|---|---|---|---|
| PHP Riftbound (simulateur) | 6–12 s | 0,08–0,15 | mesure campagne-multi-decks |
| **Natif C++ (stub V1)** | **0,0002 s** | **4 421** | stub déterministe, pas de vraie simu |

Le contrat HTTP est validé. V2 = vraie boucle de simulation avec opérations compilées.
