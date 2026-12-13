# ADR 0700 — Le moteur Cyberpunk sera remplacé par du C++, pour la vitesse des simulations

**Date** : 2026-12-12
**Statut** : acceptée, amendée par ADR-0709
**Décideur** : Raulnet (conversation du 2026-12-12, après l'audit du moteur natif et la review du découpage E11) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E11-moteur-natif/README.md` (cadrage en relecture)

## Contexte

L'audit du 2026-12-12 a montré que `native/` est un squelette qui ne joue aucune carte, et la review du découpage E11 a relevé que le moteur PHP de Cyberpunk n'est pas fini (E8 à 49/57) et que rien ne disait pourquoi le remplacer.

## Décision

Le moteur PHP de Cyberpunk se termine d'abord ; à moyen terme il est remplacé par un moteur C++, dont le but est la vitesse des simulations qui servent à analyser les decks, les combos et les taux de victoire.

## Conséquences

- **L'ordre est fixé : E8 se ferme avant tout port.** Le C++ se porte contre un moteur PHP terminé, qui reste la référence de la parité.
- **Le but est une vitesse mesurée, sur des simulations.** La vitesse d'une partie Cyberpunk en PHP se mesure avant le port, et le gain du C++ se publie contre elle.
- **Ce que le C++ doit servir est l'analyse** — decks, combos, taux de victoire : c'est le simulateur CPU contre CPU qui compte d'abord, avant les sessions web.
- **D'ici le remplacement, rien ne se mesure ni ne s'étiquette `native`** sur le squelette actuel.
- **Le moteur PHP fait foi.** Il n'est supprimé que si le C++ a tout confirmé ; d'ici là il reste le moteur des parties et la référence contre laquelle le C++ se compare.

## Corps

Raulnet, 2026-12-12, après la review du découpage E11 :

> « Ok, donc en premier mes à jours le CLAUDE.md et termine le moteur PHP »

puis :

> « Le project à moyen sera de remplacer le moteur PHP par du c++ pour pouvoir ameliorer la vitesse des simulations pour analyser les decks , les combos, winrate et autre »

puis, à la question de la suppression de `src/Plugin/CyberpunkTCG/Game/` :

> « Non pour le moment le moteur PHP fait fois, donc on ne le supprime que si le C++ à tout confirmer »

## Origine

Conversation du 2026-12-12, sans texte antérieur à recopier. La review est dans `docs/Mistral/features/cyberpunk-natif/review-e11-2026-12-12.md`, l'audit dans `.local/audit-moteur-natif-cyberpunk.md` (hors dépôt).
