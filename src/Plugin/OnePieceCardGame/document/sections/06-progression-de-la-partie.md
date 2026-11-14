> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `06` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 6. Progression de la partie

6.1. Déroulement d'un tour

6.1.1. Un « tour » fait référence à une séquence comprenant la phase de Recharge, la phase de Pioche, la phase DON!!, la phase Principale et la phase de Fin.

6.1.2. Le joueur au tour actif est celui qui fait progresser la partie. Il exécute les phases selon l'ordre ci-dessous.

6.2. Phase de Recharge

6.2.1. Les effets en cours durant « jusqu'au début de votre prochain tour » prennent fin.

6.2.2. Vos effets « au début de votre tour/du tour de votre adversaire » ainsi que ceux de votre adversaire s'activent.

6.2.3. Renvoyez épuisée à votre zone de Coût toute carte DON!! donnée à des cartes dans votre zone du Leader et votre zone de Personnage (voir 6.5.5.1.).

6.2.4. Redressez toutes les cartes épuisées placées dans votre zone du Leader, zone de Personnage, zone de Lieu et zone de Coût.

6.3. Phase de Pioche

6.3.1. Le joueur au tour actif pioche 1 carte de son deck. Notez que le joueur jouant en premier ne pioche pas de carte durant son premier tour.

6.4. Phase DON!!

6.4.1. Placez face visible 2 cartes DON!! de votre deck DON!! dans votre zone de Coût. Notez que le joueur jouant en premier ne peut placer face visible que 1 carte DON!! dans sa zone de Coût durant son premier tour.

6.4.2. S'il n'y a qu'une seule carte DON!! dans le deck DON!!, placez 1 carte DON!! face visible dans la zone de Coût.

6.4.3. S'il n'y a plus de cartes dans le deck DON!!, ne placez pas de carte DON!! dans la zone de Coût.

6.5. Phase Principale

6.5.1. Vos effets « au début de la phase Principale » ainsi que ceux de votre adversaire s'activent.

6.5.2. Pendant la phase Principale, vous pouvez effectuer les actions de phase Principale suivantes : « 6.5.3. Jouer une carte », « 6.5.4. Activer l'effet d'une carte », « 6.5.5. Donner des cartes DON!! » et « 6.5.6. Combat ». Vous pouvez effectuer ces actions dans l'ordre de votre choix et autant de fois que vous le souhaitez.

6.5.2.1. Lorsque vous déclarez la fin de la phase Principale, avancez à « 6.6. Phase de Fin ».

6.5.3. Jouer une carte

6.5.3.1. Vous pouvez jouer une carte Personnage ou une carte Lieu en vous acquittant de son coût, ou activer une carte Événement ayant [Principale] depuis votre main. Vous pouvez effectuer ces actions dans l'ordre de votre choix et autant de fois que vous le souhaitez.

6.5.4. Activer l'effet d'une carte

6.5.4.1. Le joueur au tour actif peut activer les effets ayant [Principale] ou [Activation : Principale].

6.5.5. Donner des cartes DON!!

6.5.5.1. Placez 1 carte DON!! redressée de votre zone de Coût sous votre Leader ou une carte Personnage de manière à ce que la carte reste visible. On appelle cela « donner ».

6.5.5.2. Les cartes Leader et les cartes Personnage gagnent +1000 de puissance pendant votre tour pour chaque carte DON!! qui leur est donnée.

6.5.5.3. Vous pouvez donner autant de cartes DON!! que vous le souhaitez tant que cela est possible.

6.5.5.4. Quand une carte ayant reçu une carte DON!! est déplacée vers une autre zone, toutes les cartes DON!! qui lui ont été données sont placées dans la zone de Coût et sont épuisées.

6.5.6. Combat

6.5.6.1. Aucun des joueurs ne peut combattre au cours de son premier tour.

6.5.6.2. Pour plus d'informations sur les combats, veuillez vous référer à « 7. Attaques de carte et combats » un peu plus bas.

6.6. Phase de Fin

6.6.1. Il s'agit de la phase durant laquelle différents traitements de fin de tour sont effectuées. La phase de Fin suit la procédure suivante :

6.6.1.1. Les effets « Fin de votre tour » sont activés.

6.6.1.1.1. Les effets « Fin de votre tour » ne peuvent être activés et résolus qu'une seule fois.

6.6.1.2. Une fois que tous les traitements devant être effectués à ce stade l'ont été, les effets du joueur au tour actif qui durent « pour tout le tour » et « jusqu'à la fin du tour » deviennent invalides.

6.6.1.3. Les effets du joueur au tour non actif qui durent « pour tout le tour » et « jusqu'à la fin du tour » deviennent invalides.

6.6.1.4. Quand il n'y a aucun effet « Fin de votre tour » pour lesquels les conditions n'ont pas encore été remplies, le tour se termine, l'adversaire devient le joueur au tour actif et le jeu progresse à la phase de Recharge du tour suivant.

