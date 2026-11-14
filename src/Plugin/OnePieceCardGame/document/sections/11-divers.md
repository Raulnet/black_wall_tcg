> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `11` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 11. Divers

11.1. Boucles infinies

11.1.1. Lors de certains traitements, il peut arriver qu'une action puisse ou doive être effectuée à l’infini. On appelle cela une boucle infinie et le cycle d'action partant du début jusqu'à la fin de la boucle s'appelle la boucle d'actions. Si un tel événement se produit, suivez la procédure suivante.

11.1.1.1. Si aucun des joueurs ne peut arrêter une boucle infinie, la partie se termine en match nul.

11.1.1.2. Si seulement un des joueurs a le choix d'arrêter la boucle infinie pendant la boucle d'actions, ce joueur annonce combien de fois il souhaite répéter la boucle d'actions. Effectuez la boucle d'actions autant de fois qu'annoncé et terminez-la à un moment permettant au joueur de choisir de mettre fin à la boucle infinie. Le joueur ne peut pas choisir de relancer la boucle même si la partie est exactement dans le même état (toutes les cartes dans toutes les zones sont les mêmes) qu'avant la boucle, sauf s'il est forcé de le faire.

11.1.1.3. Si les deux joueurs ont le choix d'arrêter la boucle infinie pendant la boucle d'actions, le joueur au tour actif annonce d'abord combien de fois il souhaite répéter la boucle d'actions. Puis, le joueur au tour non actif annonce combien de fois il souhaite répéter la boucle d'actions. Effectuez la boucle d'actions le nombre de fois le plus bas annoncé et terminez-la lorsque le joueur ayant annoncé le nombre le plus bas peut choisir de mettre fin à la boucle infinie. Les joueurs ne peuvent pas choisir de relancer la boucle même si la partie est exactement dans le même état (toutes les cartes dans toutes les zones sont les mêmes) qu'avant la boucle, sauf s'ils sont forcés de le faire.

11.2. Révéler des cartes

11.2.1. Quand une carte nécessite d'être déplacée d'une zone secrète vers une autre zone secrète comme dans « Ajoutez [Monkey D. Luffy] à votre main depuis votre deck », la carte déplacée doit toujours être révélée, même si aucune instruction ne le précise.

11.2.2. Quand une carte dans une zone secrète est révélée par l'effet d'une carte ou par un coût, cette carte est repassée à l'état « non révélée » après la résolution de l'effet ou du coût.

11.3. Regarder les zones secrètes

11.3.1. Certains effets permettent aux joueurs de regarder les zones secrètes. Ces effets ne s'appliquent qu'au joueur de cet effet, sauf indication contraire par la carte.

11.3.2. Les cartes restent dans leurs zones d'origine quand elles sont regardées.

11.3.3. Après avoir regardé des cartes dans une zone secrète, si rien n'est mentionné dans le texte de la carte concernant des actions à effectuer liées aux cartes regardées, celles-ci doivent être replacées dans leur zone d'origine et dans leur état d'origine.
