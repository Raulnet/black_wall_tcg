> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `07` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 7. Attaques de carte et combats

7-1. Pendant la phase Principale, le joueur au tour actif peut épuiser sa carte Leader redressée dans sa zone du Leader ou une carte Personnage redressée dans sa zone de Personnage pour attaquer la carte Leader dans la zone du Leader ou une carte Personnage épuisée dans la zone de Personnage de son adversaire. Quand une attaque est effectuée, la partie progresse à Combat (voir 6-5-6.) et se poursuit dans l'ordre, de l'étape d'Attaque (voir 7-1-1.) jusqu'à l'étape de Dégâts (voir 7-1-4.).

7-1-1. Étape d'Attaque

7-1-1-1. Les attaques sont effectuées par la carte Leader ou par une carte Personnage dans la zone de Personnage. D'abord, le joueur au tour actif déclare son attaque en épuisant sa carte Leader redressée ou 1 carte Personnage redressée.

7-1-1-2. Puis, le joueur choisit la cible de son attaque. La cible peut être la carte Leader ou 1 des cartes Personnage épuisées dans la zone de Personnage de l'adversaire.

7-1-1-3. Les effets [En attaquant], « quand vous attaquez », « quand vous vous faites attaquer » ou [Attaque adverse] s'activent.

7-1-1-4. Si à la fin de l'étape d'Attaque, la carte attaquante ou la carte ciblée par l'attaque a changé de zone pour quelconque raison, avancez non pas à l'étape de Blocage (voir 7-1-2.), mais à Fin du combat (voir 7-1-5.).

7-1-2. Étape de Blocage

7-1-2-1. Le joueur attaqué ne peut activer qu'une seule fois l'effet [Bloqueur] d'une de ses cartes durant ce combat.

7-1-2-2. Quand un effet [Bloqueur] est activé, les effets [En bloquant] ou « quand vous bloquez » s'activent.

7-1-2-3. Si à la fin de l'étape de Blocage, la carte attaquante ou la carte ciblée par l'attaque a changé de zone pour quelconque raison, avancez non pas à l'étape de Contre (voir 7-1-3.), mais à Fin du combat (voir 7-1-5.).

7-1-3. Étape de Contre

7-1-3-1. Le joueur attaqué peut effectuer les actions suivantes dans n'importe quel ordre et autant de fois qu'il le souhaite :

7-1-3-1-1. Activer [(Symbole) Contre] : le joueur attaqué peut défausser depuis sa main une carte Personnage ayant [(Symbole) Contre] pour activer un effet augmentant la puissance de son Leader ou de 1 de ses cartes Personnage de la valeur du [(Symbole) Contre] pour la durée de ce combat.

7-1-3-1-2. Activer des cartes Événement : le joueur attaqué peut s'acquitter du coût d'une carte Événement de sa main ayant [Contre], puis la défausser pour activer l'effet [Contre].

7-1-3-1-3. Si à la fin de l'étape de Contre, la carte attaquante ou la carte ciblée par l'attaque a changé de zone pour quelconque raison, avancez non pas à l'étape de Dégâts (voir 7-1-4.), mais à Fin du combat (voir 7-1-5.).

7-1-4. Étape de Dégâts

7-1-4-1. Comparez la puissance de la carte attaquante et de la carte attaquée. Si la puissance de la carte attaquante est supérieure ou égale à la puissance de la carte attaquée, le combat est gagné et le résultat sera soit 7-1-4-1-1. soit 7-1-4-1-2., selon la catégorie de la carte attaquée.

7-1-4-1-1. Si c'est une carte Leader : 1 de dégâts est infligé à ce Leader.

7-1-4-1-1-1. Si l'adversaire n'a plus de Vie au moment où il est déterminé que des dégâts vont être infligés, le joueur attaquant remporte la partie.

7-1-4-1-1-2. Si l'adversaire a 1 Vie ou plus au moment où il est déterminé que des dégâts vont être infligés, l'adversaire ajoute à sa main la carte du dessus des cartes de sa Vie. À ce moment, si une carte ayant [Déclenchement] est ajoutée à la main de l'adversaire depuis sa zone de Vie, l'adversaire peut choisir de révéler cette carte et d'activer son effet [Déclenchement] au lieu de l'ajouter à sa main (voir 10-1-5.).

7-1-4-1-1-3. Si les dégâts subis sont de 2 ou plus à cause d'un effet tel que [Double attaque], répétez 7-1-4-1-1-2. autant de fois que de dégâts subis.

7-1-4-1-2. Si c'est une carte Personnage : cette carte Personnage est mise KO (voir 10-2-1.). Puis, avancez à Fin du combat (voir 7-1-5.).

7-1-4-2. Si la puissance de la carte attaquante est inférieure à la puissance de la carte attaquée, la carte attaquante perd le combat et rien ne se passe lors de celui-ci. Puis, avancez à Fin du combat (voir 7-1-5.).

7-1-5. Fin du combat

7-1-5-1. Le combat se termine.

7-1-5-2. Les effets « à la fin de ce combat » ou « si ce ... combat » s'activent.

7-1-5-3. Les effets « pour tout le combat » du joueur au tour actif deviennent invalides.

7-1-5-4. Les effets « pour tout le combat » du joueur au tour non actif deviennent invalides.

7-1-5-5. Le combat prend fin et la partie retourne à 6-5-2.

