> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `10` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 10. Mots-clés d'effet et mots-clés

10-1. Mots-clés d'effet

10-1-1. [Initiative]

10-1-1-1. [Initiative] est un mot-clé d'effet qui permet à une carte Personnage d'attaquer durant le tour où elle a été jouée.

10-1-2. [Double attaque]

10-1-2-1. [Double attaque] est un mot-clé d’effet qui permet de passer à 2 au lieu de 1 les dégâts infligés à la Vie d'un Leader par une attaque d'une carte ayant cet effet.

10-1-3. [Exil]

10-1-3-1. [Exil] est un mot-clé d'effet qui permet de défausser une carte de la zone de Vie de l'adversaire au lieu qu'elle soit ajoutée à sa main quand une carte ayant cet effet inflige des dégâts à la Vie d'un Leader par une attaque. À ce moment-là, l'effet [Déclenchement] n'est pas activé.

10-1-4. [Bloqueur]

10-1-4-1. [Bloqueur] est un mot-clé d'effet dont la fenêtre d'activation est satisfaite lorsque l'une de vos autres cartes est attaquée, vous permettant d'activer l'effet en épuisant cette carte pendant votre étape de Blocage. La carte ayant [Bloqueur] prend la place de la carte attaquée.

10-1-5. [Déclenchement]

10-1-5-1. [Déclenchement] est un mot-clé d'effet qui, lorsque vous subissez des dégâts et qu'une carte dans votre zone de Vie a [Déclenchement], vous permet de révéler cette carte et d'activer son [Déclenchement] au lieu de l'ajouter à votre main.

10-1-5-2. Vous pouvez aussi choisir de ne pas activer [Déclenchement]. Dans ce cas, ajoutez la carte à votre main sans la révéler.

10-1-5-3. Quand vous subissez des dégâts et activez [Déclenchement], la carte même dont l'effet [Déclenchement] est en cours d'activation n'appartient à aucune zone pendant ce temps. Après la fin du traitement de l'effet [Déclenchement] en cours, cette carte est placée dans la Défausse de son propriétaire, sauf indication contraire.

10-1-6. [Initiative : Personnage]

10-1-6-1. [Initiative : Personnage] est un mot-clé d'effet qui permet d'attaquer une carte Personnage adverse durant le tour où l'une de vos cartes Personnage est jouée.

10-1-7. [Imblocable]

10-1-7-1. [Imblocable] est un mot-clé d'effet qui empêche votre adversaire d'activer [Bloqueur] lorsqu'une carte possédant cet effet attaque durant le combat.

10-2. Mots-clés

10-2-1. KO

10-2-1-1. « KO » est un mot-clé qui fait référence à une carte Personnage défaussée lorsqu'elle perd un combat, ou à une carte Personnage défaussée à cause de l'effet d'une carte.

10-2-1-2. « Mettre KO » en tant qu'instruction signifie placer une carte Personnage de la zone de Personnage dans la Défausse de son propriétaire.

10-2-1-3. [En cas de KO] et les effets « ne peut pas être mise KO » ou similaires ne sont valides que si la carte est mise KO à cause d'un effet ou du résultat d'un combat. Si une carte Personnage est défaussée grâce à une autre méthode, elle n'est pas considérée comme étant « mise KO ».

10-2-2. [Activation : Principale]

10-2-2-1. [Activation : Principale] est un mot-clé indiquant qu'un effet peut être activé pendant la phase Principale, hors combat.

10-2-3. [Principale]

10-2-3-1. [Principale] est un mot-clé apparaissant seulement sur les cartes Événement, qui ne peut être utilisé que pendant la phase Principale, hors combat. Il indique qu'un effet peut être activé en utilisant une carte Événement pendant la phase Principale, hors combat.

10-2-3-1-1. À titre d'exception, [Principale] peut également être activé par d'autres effets, tels que [Déclenchement].

10-2-4. [Contre]

10-2-4-1. [Contre] est un mot-clé apparaissant seulement sur les cartes Événement, qui ne peut être utilisé que pendant l'étape de Contre de votre adversaire. Il indique qu'un effet peut être activé en utilisant une carte Événement pendant l'étape de Contre.

10-2-4-1-1. À titre d'exception, [Contre] peut également être activé par d'autres effets, tels que [Déclenchement].

10-2-4-1-2. [Contre] ne peut pas être activé par un effet autre qu'un effet indiquant « activez [Contre] ».

10-2-5. [En attaquant]

10-2-5-1. [En attaquant] est un mot-clé indiquant que la fenêtre d'activation est satisfaite et qu'un effet s'active lorsque vous déclarez une attaque pendant votre étape d'Attaque (voir 7-1-1.).

10-2-6. [Jouée]

10-2-6-1. [Jouée] est un mot-clé indiquant que la fenêtre d'activation est satisfaite et qu'un effet s'active quand la carte est jouée.

10-2-7. [Fin de votre tour]

10-2-7-1. [Fin de votre tour] est un mot-clé indiquant que la fenêtre d'activation est satisfaite et qu'un effet s'active lors de la phase de Fin de votre tour (voir 6-6-1-1.).

10-2-8. [Fin du tour adverse]

10-2-8-1. [Fin du tour adverse] est un mot-clé indiquant que la fenêtre d'activation est satisfaite et qu'un effet s'active lors de la phase de Fin du tour de votre adversaire.

10-2-9. [DON !! xX]

10-2-9-1. [DON!! xX] est un mot-clé désignant une condition qui est satisfaite quand cette carte n'a de base aucune ou moins de cartes DON!! que X et qu'on lui donne des cartes DON!! afin que le nombre de cartes DON!! reçues soit supérieur ou égal à X.

10-2-10. DON!! -X

10-2-10-1. « DON!! -X » est un mot-clé désignant une condition nécessitant que vous choisissiez un nombre total de cartes DON!! égal à la valeur de X dans votre zone du Leader, votre zone de Personnage et votre zone de Coût et que vous les renvoyiez à votre deck DON!!.

10-2-11. [Votre tour]

10-2-11-1. [Votre tour] est un mot-clé désignant une condition qui est remplie pendant votre tour.

10-2-12. [Tour adverse]

10-2-12-1. [Tour adverse] est un mot-clé désignant une condition qui est remplie pendant le tour de votre adversaire.

10-2-13. [Une fois par tour]

10-2-13-1. [Une fois par tour] est un mot-clé indiquant qu'un effet ne peut être activé et résolu qu'une fois pendant ce tour.

10-2-13-2. Lorsqu'il y a plusieurs cartes ayant le même effet, les effets [Une fois par tour] peuvent être activés et résolus une fois pour chaque carte.

10-2-13-3. Après qu'un effet [Une fois par tour] a été résolu une fois, il ne peut pas être activé à nouveau, même si les conditions peuvent être remplies durant ce tour. De plus, le coût d'activation de cette carte ne peut pas être de nouveau réglé pendant ce tour.

10-2-13-4. Si une carte est déplacée vers une nouvelle zone après que son effet [Une fois par tour] a été résolu une fois, si cette carte revient à nouveau sur le terrain, l'effet [Une fois par tour] peut être activé à nouveau, car elle est considérée comme une nouvelle carte. (Voir 3-1-6.)

10-2-13-5. Si un effet [Une fois par tour] est activé, mais que vous devenez incapable de vous acquitter du coût d'activation pendant son acquittement et que, par conséquent, l'effet qui suit n'est pas traité, vous ne pouvez pas activer à nouveau l'effet [Une fois par tour]. (Voir 8-3-1-3.)

10-2-14. Défausser

10-2-14-1. « Défausser » est un mot-clé indiquant qu'une carte doit être choisie depuis la main et placée dans la Défausse.

10-2-15. [En bloquant]

10-2-15-1. [En bloquant] est un mot-clé indiquant que la fenêtre d'activation est satisfaite et qu'un effet s'active pendant l'étape de Blocage quand vous avez activé votre [Bloqueur] (voir 7-1-2-2.).

10-2-16. [Attaque adverse]

10-2-16-1. [Attaque adverse] est un mot-clé indiquant que la fenêtre d'activation est satisfaite quand votre adversaire déclare une attaque pendant son étape d'Attaque (voir 7-1-1.) et qu'un effet s'active après les effets [En attaquant] et tout autre effet de l'étape d'Attaque de votre adversaire, s'il y en a qui ont été activés (voir 7-1-1-3.).

10-2-17. [En cas de KO]

10-2-17-1. [En cas de KO] est un mot-clé indiquant que lorsque cette carte est mise KO sur le terrain, la fenêtre d'activation est satisfaite et vous devez vérifier si les conditions d'activation sont remplies. Si toutes les conditions d'activation sont remplies, l'effet est activé sur le terrain. Puis, la carte Personnage ayant activé l'effet [En cas de KO] est défaussée et l'effet [En cas de KO] est résolu pendant que la carte se trouve dans la Défausse.

10-2-17-2. [En cas de KO] est différent des autres effets automatiques, car la carte Personnage change de zone entre l'activation et la résolution de l'effet.

