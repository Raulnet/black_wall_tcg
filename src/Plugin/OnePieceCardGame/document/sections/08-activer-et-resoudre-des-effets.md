> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `08` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 8. Activer et résoudre des effets

8.1. Les effets

8.1.1. « Effet » fait référence à un ordre induit par le texte d'une carte ainsi qu'à son coût.

8.1.2. Les effets peuvent inclure des mots impliquant un choix tel que « peut » ou « pouvez ». Quand un tel mot est inclus, les joueurs peuvent choisir de ne pas activer l'effet en question. Quand un tel mot n'est pas inclus, l'effet doit toujours être activé et appliqué dans la mesure du possible.

8.1.3. Les effets font généralement partie de l'une de ces quatre catégories : les « effets automatiques », les « effets d'activation », les « effets permanents » et les « effets de remplacement ».

8.1.3.1. Les « effets automatiques » s'activent toujours une fois et automatiquement quand l'événement d'activation mentionné dans le texte se produit dans la partie. Si le même événement se reproduit, l'effet s'active à nouveau automatiquement autant de fois que l'événement se produit, sauf indication contraire.

8.1.3.1.1. Les effets automatiques peuvent être définis comme [Jouée], [En attaquant], [En bloquant], [En cas de KO], [Fin de votre tour] et [Fin du tour adverse] dans un texte de carte. Les autres descriptions d'effets telles que « quand... » et « en cas de... », sont également considérées comme des effets automatiques.

8.1.3.1.2. Certains effets automatiques nécessitent un coût d'activation et/ou le fait de remplir certaines conditions.

8.1.3.1.3. Un effet automatique ne s'activera pas et ne peut pas être résolu si la carte satisfaisant la fenêtre d'activation de cet effet automatique est déplacée vers une autre zone avant que cet effet soit activé, même si la fenêtre d'activation est respectée.

8.1.3.2. Les « effets d'activation » peuvent être déclarés et activés par le joueur au tour actif pendant sa phase Principale (voir 6.5.4.).

8.1.3.2.1. Les effets d'activation peuvent être définis comme [Activation : Principale] ou [Principale] dans un texte de carte.

8.1.3.2.2. Certains effets d'activation nécessitent un coût d'activation et/ou le fait de remplir certaines conditions.

8.1.3.3. Les « effets permanents » affectent le jeu de manière constante tant qu'ils sont valides.

8.1.3.3.1. Les effets permanents peuvent être des effets qui, d'après le texte de carte, ne peuvent pas être classés comme des effets automatiques, d'activation ou de remplacement, mais comme des effets permanents.

8.1.3.3.2. Certains effets permanents nécessitent le fait de remplir certaines conditions pour que leur effet soit valide.

8.1.3.3.3. Certains effets permanents indiquent « selon les règles ». Dans ce cas, l’effet est valide et continue d’affecter le déroulement de la partie, même lorsque la carte se trouve dans une zone secrète.

8.1.3.3.4. Tant que les conditions d'un effet permanent sont remplies, celui-ci demeure valide et continue d'affecter la partie.

8.1.3.3.5. Si un effet permanent modifie son propre impact sur la partie, ou celui d’un autre effet permanent, pendant son application, que ce soit en raison de cet effet permanent lui-même ou d’un autre effet permanent, l’ordre suivant est utilisé pour traiter ces modifications, en tenant compte des effets continus déjà résolus : I. Le joueur dont c’est le tour applique ses effets permanents dans l’ordre de son choix. II. Le joueur dont ce n’est pas le tour applique ses effets permanents dans l’ordre de son choix. III. Si les étapes I et II modifient de nouveau l’état de la partie, répétez la procédure jusqu’à ce qu’aucune modification supplémentaire ne se produise.

8.1.3.4. Les « effets de remplacement » sont les effets dont le texte comprend « à la place ».

8.1.3.4.1. Si un remplacement est possible mais que vous choisissez de ne pas l'appliquer, l'effet de remplacement ne sera pas résolu.

8.1.3.4.2. Si plus d'un effet de remplacement peut être appliqué pour remplacer une situation, l'effet de remplacement de la carte qui a provoqué cet effet de remplacement prime, suivi par les effets de remplacement du joueur au tour actif dans l'ordre choisi par ce joueur. Puis, le joueur au tour non actif peut appliquer ses effets de remplacement dans l'ordre de son choix.

8.1.3.4.3. Lorsqu'une situation a été remplacée, elle ne peut plus être remplacée davantage par d'autres effets de remplacement.

8.1.3.4.4. Un effet de remplacement permet de remplacer toute la partie d'un effet indiquée par l'effet de remplacement, même si cet effet est toujours en cours d'application.

8.1.3.4.4.1. Si un effet est appliqué dans l'ordre en commençant par le texte le plus proche du haut de la carte et qu'un effet de remplacement est appliqué au milieu de ce texte, le texte restant est appliqué dans l'ordre après l'application de l'effet de remplacement.

8.1.3.4.5. S'il est impossible d'appliquer un effet de remplacement désigné par « à la place », cet effet de remplacement ne peut pas être appliqué.

8.1.3.4.6. Si les conditions d’activation d’un autre effet de remplacement sont remplies à la suite de l’activation d’un effet de remplacement, cet autre effet de remplacement peut être activé.

8.1.3.4.7. La partie d’un effet à laquelle un effet de remplacement a été appliqué est considérée comme un effet activé par le propriétaire de cet effet de remplacement.

8.1.4. Les effets peuvent être des effets ponctuels ou des effets continus.

8.1.4.1. Les effets ponctuels désignent des effets qui affectent la partie au moment de leur résolution et dont le traitement se termine immédiatement.

8.1.4.2. Les effets continus désignent des effets qui continuent d’affecter la partie pendant une durée déterminée.

8.2. Effets valides et invalides

8.2.1. Certains effets peuvent rendre des effets spécifiques valides ou invalides. Dans ce cas, appliquez l'effet en suivant les règles ci-dessous :

8.2.1.1. S'il est indiqué qu'un effet est partiellement ou totalement invalide sous certaines conditions spécifiques, l'effet invalide n'est pas appliqué. Si cet effet implique un choix, le choix n'est pas effectué. Si cet effet a un coût d'activation, ce coût ne peut pas être réglé.

8.2.1.2. S'il est indiqué qu'un effet est partiellement ou totalement valide uniquement sous certaines conditions spécifiques, cette partie est invalide si ces conditions ne sont pas remplies.

8.2.2. Les cartes dont les effets sont invalides ne sont pas considérées comme des cartes « sans effet de base ».

8.2.3. Les effets automatiques ou les effets d'activation qui ont déjà été activés et résolus ne sont pas invalidés par d'autres effets.

8.2.4. Si une carte dont un effet a été invalidé gagne un nouvel effet, cet effet n'est pas invalidé, sauf indication contraire.

8.3. Coût d'activation et conditions

8.3.1. Un effet peut indiquer que l'action avant les deux points (:) doit être effectuée. On appelle cela le coût d'activation de l'effet.

8.3.1.1. Si un coût d'activation comprend plusieurs actions, celles-ci doivent être effectuées dans l'ordre en commençant par le texte le plus proche du haut.

8.3.1.2. Puis, si des coûts d'activation sont ajoutés par d'autres effets, ils doivent être appliqués dans l'ordre de résolution de ces effets.

8.3.1.3. S'il n'est pas possible de s'acquitter du coût d'activation en partie ou dans sa totalité, le coût d'activation pour activer l'effet ne peut pas être réglé.

8.3.1.3.1. Dans le cas où les conditions d'acquittement d'un coût d'activation sont remplies, si vous activez un effet et que vous devenez incapable de vous en acquitter durant l'acquittement du coût d'activation, vous devez vous acquitter du coût maximum possible. L'effet décrit après les « : » ne peut pas être traité. De plus, veuillez consulter 10.2.13.5 pour le traitement de [Une fois par tour] dans ce cas.

8.3.1.4. Les coûts d'activation peuvent être désignés par « peut » ou « pouvez ». Le joueur peut choisir de ne pas s'acquitter du coût d'activation, mais dans ce cas, l’effet indiqué après « : » ne pourra pas être activé.

8.3.1.5. Les coûts d'activation peuvent être désignés par l'utilisation d'un symbole comme ①. Ce symbole signifie que le joueur doit choisir un nombre de cartes DON!! redressées dans sa zone de Coût égal au nombre dans le symbole et les épuiser.

8.3.1.6. Les coûts d'activation peuvent être indiqués par l'utilisation d'un symbole tel que « DON!! -X ». Cela signifie que le joueur doit choisir un nombre total de cartes DON!! égal à la valeur de X dans sa zone du Leader, sa zone de Personnage et sa zone de Coût, puis les renvoyer à son deck DON!!.

8.3.1.7. Quand un coût d'activation est remplacé par le biais d'un effet, il est possible d'appliquer ce remplacement au lieu de s'acquitter du coût d'activation. Si le coût d'activation n'est pas réglé tel que décrit dans le texte, l'effet suivant les deux points (:) ne sera pas appliqué.

8.3.1.8. Un texte d'effet peut inclure une clause « quand... ». On appelle cela la fenêtre d'activation de l'effet. Certains mots-clés ont aussi une fenêtre d'activation.

8.3.2. Un texte d'effet peut inclure des éléments tels que [DON!! xX], [Votre tour] et [Tour adverse]. On appelle cela la condition de l'effet.

8.3.2.1. Si un effet a plusieurs conditions, celles-ci doivent toutes être remplies.

8.3.2.2. Si d'autres conditions sont ajoutées par un autre effet, toutes ces conditions doivent aussi être remplies.

8.3.2.3. Certaines conditions peuvent être désignées par [DON!! xX]. Cette condition est remplie lorsque le nombre de cartes DON!! données à une carte est supérieur ou égal à la valeur de X. De plus, lorsque l'effet indiqué par [DON!! xX] ne remplit pas les conditions de [DON!! xX] et que cet effet a une condition de déclenchement, il ne sera pas déclenché au moment où cette condition est remplie, si les conditions de [DON!! xX] ne sont pas remplies à ce moment-là.

8.3.2.4. Certaines conditions peuvent être désignées par [Votre tour]. Cette condition est remplie lors de votre tour.

8.3.2.5. Certaines conditions peuvent être désignées par [Tour adverse]. Cette condition est remplie lors du tour de votre adversaire.

8.3.3. Un texte d'effet peut inclure « si ... ». Tant que cette clause n'est pas satisfaite, les effets mentionnés après la clause « si » ne peuvent pas être résolus.

8.4. Activation et résolution

8.4.1. Pour activer un effet, suivez la procédure suivante :

8.4.1.1. S'il y a des conditions pour l'activation, celles-ci doivent être remplies. Un effet ne peut pas être activé si les conditions ne sont pas remplies.

8.4.1.2. Indiquez l'effet qui doit être activé. S'il s'agit de l'effet d'une carte dans votre main, révélez cette carte.

8.4.1.3. Si des coûts d'activation sont nécessaires pour activer cet effet, déterminez tous ces coûts et acquittez-vous-en.

8.4.1.4. Activez l'effet.

8.4.1.5. Résolvez l'effet.

8.4.2. Quand vous activez l'effet d'une carte Événement, défaussez cette carte Événement et appliquez son effet.

8.4.3. Quand l'effet d'une carte dans la zone du Leader, la zone de Personnage ou la zone de Lieu est activé, appliquez son effet.

8.4.4. Quand « choisissez », « effectuez l'un des choix », « jusqu'à » ou toute autre expression indiquant un choix est incluse dans l'effet, les cartes, les joueurs ou tout autre élément doivent être choisis au moment indiqué durant la résolution de l'effet.

8.4.4.1. Quand le nombre devant être choisi est spécifié, le joueur doit choisir autant de cartes, joueurs ou autres éléments que possible jusqu'au nombre indiqué. Cependant, si « jusqu'à » est précisé, le joueur peut aussi ne rien choisir.

8.4.4.2. Quand les éléments à choisir sont des cartes non révélées dans une zone secrète et que le choix nécessite une information de la carte, les joueurs ne peuvent pas s'assurer que la carte choisie remplisse la condition requise. Par conséquent, un joueur peut décider de ne pas choisir une carte d'une zone secrète, même si elle pourrait remplir les conditions.

8.4.4.3. Quand il n'y a aucune instruction spécifique dans le texte concernant le choix d'une carte, d'un joueur ou de tout autre élément, si l'effet s'applique à une carte, il s’agira de la carte d'où provient l'effet. Si l'effet s'applique à un joueur, il s’agira du joueur de cet effet.

8.4.4.4. Quand vous choisissez des cartes du deck, consultez le recto des cartes et choisissez les cartes indiquées.

8.5. Activation d'une carte et activation d'un effet

8.5.1. L'activation d'une carte et l'activation d'un effet sont deux actions différentes.

8.5.2. L'activation d'une carte fait référence à l'utilisation d'une carte Événement de votre main.

8.5.3. L'activation d'un effet fait référence à l'activation de l'effet d'une carte.

8.5.4. Par exemple, quand une carte indique « quand vous activez un Événement », elle fait référence à l'activation d'une carte.

8.6. Ordre de résolution des effets

8.6.1. Si les fenêtres d'activation d'effets du joueur au tour actif et du joueur au tour non actif sont satisfaites en même temps, le joueur au tour actif résout ses effets en premier. Après leur résolution, si la fenêtre d'activation de l'effet d'une autre carte du joueur au tour actif est satisfaite, le joueur au tour non actif résout d'abord son effet de carte dont la fenêtre d'activation est satisfaite, puis l’effet de l’autre carte du joueur au tour actif peut être résolu.

8.6.1.1. Si les fenêtres d'activation d'effets A et B du joueur au tour actif sont satisfaites en même temps, que l'effet A est résolu en premier et autorise par conséquent la fenêtre d'activation d'un effet C, l'effet C peut être résolu après la résolution de l'effet B.

8.6.2. Si la fenêtre d'activation d'un effet est satisfaite pendant l'application de dégâts, l'effet peut être activé après que tous les dégâts ont été appliqués.

8.6.2.1. Si une carte de la Vie consultée pendant l'application des dégâts a [Déclenchement], vous pouvez temporairement suspendre l'application des dégâts, révéler la carte avec [Déclenchement] et activer cet effet [Déclenchement] au lieu d'ajouter cette carte à votre main.

8.6.3. Si la fenêtre d'activation d'un effet est satisfaite en activant une carte ou un effet, l'effet peut être activé après la résolution de l'effet de la carte précédemment activée.

