> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `09` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 9. Traitement des règles

9.1. Principes du traitement des règles

9.1.1. Le traitement des règles fait référence aux procédures effectuées automatiquement selon les règles quand certains événements particuliers se sont produits ou se produisent durant la partie.

9.1.2. Le traitement des règles est résolu immédiatement quand l'événement correspondant se produit, même si d'autres actions sont en train d'être effectuées.

9.2. Traitement de la défaite

9.2.1. Dès le moment ou le traitement des règles commence, si un ou plusieurs joueurs remplissent l'une des conditions de défaite ci-dessous, ces joueurs perdent la partie.

9.2.1.1. Si le Leader d'un joueur subit des dégâts alors que ce joueur n'a plus de cartes dans sa Vie, ce joueur remplit une condition de défaite pour la partie.

9.2.1.2. Si l'un des joueurs n'a plus de cartes dans son deck, ce joueur remplit une condition de défaite pour la partie.

