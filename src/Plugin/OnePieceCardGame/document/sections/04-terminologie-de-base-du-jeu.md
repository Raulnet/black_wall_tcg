> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `04` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 4. Terminologie de base du jeu

4-1. Les effets

4-1-1. Les effets sont décrits dans le texte des cartes.

4-1-2. Les effets contiennent des mots-clés d'effet tels que [Activation : Principale], [Bloqueur], [Contre] ou [Déclenchement]. (Voir 10-1.)

4-2. Le joueur

4-2-1. Le « joueur » fait référence à une personne possédant une carte.

4-2-1-1. Quand le texte d'une carte fait référence à son « propriétaire », il s'agit du détenteur d'origine de la carte.

4-2-2. À la fin de la partie, chaque joueur récupère les cartes qui lui appartiennent.

4-3. Joueur au tour actif et joueur au tour non actif

4-3-1. Le « joueur au tour actif » est le joueur dont le tour est en cours.

4-3-2. Le « joueur au tour non actif » est le joueur dont le tour n'est pas en cours.

4-4. L'état des cartes

4-4-1. Les cartes dans la zone du Leader, la zone de Personnage, la zone de Lieu et la zone de Coût doivent être dans l'un des deux états suivants :

4-4-1-1. Redressée : carte positionnée verticalement du point de vue du joueur.

4-4-1-2. Épuisée : carte positionnée horizontalement du point de vue du joueur.

4-4-2. À titre d'exception, les cartes DON!! données ne sont ni redressées ni épuisées.

4-5. Piocher une carte

4-5-1. « Piocher une carte » est le fait d'ajouter la carte du dessus d'un deck à votre main sans la révéler à l'autre joueur.

4-5-2. Quand il est indiqué de « piocher 1 carte », ajoutez à votre main 1 carte du dessus de votre deck sans la révéler à l'autre joueur.

4-5-3. Quand il est indiqué de « piocher X cartes », rien ne se passe si X est égal à 0. Si X est égal à 1 ou plus, répétez la séquence « Piocher une carte. » autant de fois que X.

4-5-4. Quand il est indiqué de « piocher jusqu'à X carte(s) », rien ne se passe si X est égal à 0. Si X est égal à 1 ou plus, effectuez les actions suivantes :

4-5-4-1. Vous pouvez mettre fin à cette action.

4-5-4-2. Piocher 1 carte.

4-5-4-3. Si vous avez répété 4-5-4-2. X fois, mettez fin à cette action. Sinon, retournez à 4-5-4-1.

4-6. Application des dégâts

4-6-1. Le fait d'appliquer des dégâts est désigné comme « infliger des dégâts ».

4-6-2. Si une action inflige des dégâts à un Leader, le joueur dont le Leader a subi des dégâts doit effectuer la procédure suivante :

4-6-2-1. Si les dégâts subis sont de 1, le joueur dont le Leader a subi des dégâts déplace 1 carte du dessus des cartes de sa Vie vers sa main.

4-6-2-2. Si les dégâts subis sont de X, rien ne se passe si X est égal à 0. Si X est égal à 1 ou plus, le joueur répète la séquence « Si les dégâts subis sont de 1, (...) » (4-6-2-1.) autant de fois que X.

4-6-3. Si une carte avec [Déclenchement] est ajoutée à la main du joueur depuis sa zone de Vie pendant cette procédure, le joueur peut choisir d'activer ce [Déclenchement]. (Voir 10-1-5.)

4-6-3-1. Si une carte de la Vie ne peut pas être ajoutée à la main à cause d'un effet ou d'un effet de remplacement, [Déclenchement] ne peut pas être activé.

4-7. Jouer une carte

4-7-1. Jouer une carte fait référence au fait qu'un joueur s'acquitte de son coût et l'active, ou la joue depuis sa main.

4-7-2. Ne pas pouvoir jouer de carte signifie que vous ne pouvez pas activer ou jouer de carte de votre main en vous acquittant de son coût.

4-8. Jusqu'à X carte(s)

4-8-1. Si une indication mentionne « jusqu'à X carte(s) », lorsque l'effet est activé, choisissez entre 0 et X carte(s) juste avant l'application de l'effet. Puis, appliquez l'effet.

4-8-2. « Piochez jusqu'à X carte(s) » est une exception appliquée selon 4-5-4.

4-9. « De base »

4-9-1. Le terme « de base » apparaît dans certains textes de carte.

4-9-2. « De base » fait référence au nombre ou au texte de carte tel qu'il apparaît sur la carte.

4-9-2-1. S'il existe plusieurs effets fixant la puissance de base à une certaine valeur, que leur cible est la même carte et que les valeurs sont différentes, l'effet ayant la valeur la plus élevée est appliqué.

4-9-2-2. S'il existe plusieurs effets fixant le coût de base à une certaine valeur, que leur cible est la même carte et que les valeurs sont différentes, l'effet ayant la valeur la plus élevée est appliqué.

4-10. « Si » et « puis »

4-10-1. Si une clause suivie de « si » dans le texte ne peut pas être appliquée, la clause suivante ne peut pas non plus être appliquée.

4-10-2. Si une clause précédée de « puis » dans le texte ne peut pas être appliquée, la clause suivante peut tout de même être appliquée. Cependant, si 4-10-1 n'est pas résolu, la clause suivante ne peut pas être appliquée.

4-11. « Quitter »

4-11-1. Le terme « quitter » apparaît dans certains textes de carte.

4-11-2. « Quitter » fait référence au déplacement d'une carte de la zone où elle est placée vers une autre zone.

4-12. « Passez la puissance à 0 »

4-12-1. « Passez la puissance à 0 » indique que la puissance de la carte ciblée par cet effet est réduite au nombre de points de puissance stipulé au moment de l'activation de cet effet, et ce pendant la durée indiquée.

4-12-2. Rien ne se produit si l'effet « Passez la puissance à 0 » est appliqué à une carte dont la puissance est déjà négative.

