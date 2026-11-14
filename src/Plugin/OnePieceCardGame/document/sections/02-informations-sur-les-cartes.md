> **Généré — ne pas éditer à la main.** Source : `OnePiece_Regles_completes_fr_FR.md`, version `1.2.1`, mise à jour du `28/08/2026`.
> Chapitre `02` sur 11 ; le document entier reste la source unique.
> En-tête du document : `# ONE PIECE CARD GAME - Règles complètes` · `Version 1.2.1` · `Dernière mise à jour : 28/08/2026` · `Contenu des Règles complètes`.
> Régénérer : `python3 tools/rules/onepiece/split-rulebook.py src/Plugin/OnePieceCardGame/document/OnePiece_Regles_completes_fr_FR.md --output src/Plugin/OnePieceCardGame/document/sections --write` (ou `make rules-index GAME=onepiece`). Vérifier : la même commande avec `--check`.

## 2. Informations sur les cartes

2.1. Nom de la carte

2.1.1. Il s'agit du nom qui lui est propre.

2.1.2. Certains textes contiennent du texte entre crochets [ ] sans clarification particulière. Il fait référence aux cartes dont le nom de carte est indiqué entre les crochets [ ].

2.1.2.1. Certains textes contiennent une partie de nom de carte entre guillemets « ». Elle fait référence aux cartes dont le nom de carte contient le texte indiqué entre les guillemets.

2.1.3. À titre d'exception, certaines cartes reçoivent leur nom de carte à partir de leur texte. Traitez ces cartes comme ayant ce nom par défaut, y compris lors de la création du deck et quand elles se trouvent dans une zone secrète.

2.2. Catégorie de la carte

2.2.1. Il s'agit de la catégorie de la carte.

2.2.2. Il existe cinq catégories de carte : les cartes Leader, Personnage, Événement, Lieu et DON!!.

2.2.3. Les cartes de catégorie Leader sont placées dans la zone du Leader.

2.2.3.1. Quand le texte d'une carte fait référence à un « Leader » ou à une « carte Leader », il s'agit d'une carte de catégorie Leader placée dans la zone du Leader.

2.2.4. Les cartes de catégorie Personnage sont placées dans la zone de Personnage.

2.2.4.1. Quand le texte d'une carte fait référence à un « Personnage », il s'agit d'une carte de catégorie Personnage placée dans la zone de Personnage.

2.2.4.2. Quand le texte d'une carte fait référence à une « carte Personnage », il s'agit d'une carte de catégorie Personnage qui se trouve hors de la zone de Personnage.

2.2.4.3. Quand le texte d'une carte fait référence à un « Leader et/ou des cartes Personnage », il s'agit pour ce dernier d'une carte de catégorie Personnage placée dans la zone de Personnage.

2.2.5. Les cartes de la catégorie Événement peuvent activer leurs effets en étant déplacées dans la Défausse depuis la main du joueur.

2.2.5.1. Quand le texte d'une carte fait référence à un « Événement » ou à une « carte Événement », il s'agit d'une carte de catégorie Événement.

2.2.6. Les cartes de la catégorie Lieu sont placées dans la zone de Lieu.

2.2.6.1. Quand le texte d'une carte fait référence à un « Lieu », il s'agit d'une carte de catégorie Lieu.

2.2.6.2. Quand le texte d'une carte fait référence à une « carte Lieu », il s'agit d'une carte de catégorie Lieu qui se trouve hors de la zone de Lieu.

2.3. Couleur

2.3.1. Il s'agit des couleurs de la carte. Elles peuvent être mentionnées dans le texte d'une carte.

2.3.2. Toutes les cartes ont des couleurs qui sont indiquées par les couleurs des sections de l'hexagone situé dans le coin inférieur gauche de la carte.

2.3.3. Il existe six couleurs : rouge, vert, bleu, violet, noir et jaune.

2.3.3.1. Dans l'hexagone, la partie supérieure droite correspond au rouge, la partie droite au vert, la partie inférieure droite au bleu, la partie inférieure gauche au violet, la partie gauche au noir et la partie supérieure gauche au jaune.

2.3.4. Certaines cartes possèdent plusieurs couleurs comme rouge et bleu ou vert et violet.

2.3.5. Les cartes ayant plusieurs couleurs, comme rouge et vert, sont considérées comme des cartes possédant chacune de ces couleurs.

2.3.6. Les cartes ayant plusieurs couleurs sont parfois appelées « multicolores » dans le texte des cartes.

2.4. Type

2.4.1. Il s'agit des types de la carte. Ils peuvent être mentionnés dans le texte d'une carte.

2.4.2. Certaines cartes peuvent avoir plusieurs types. Quand une carte a plusieurs types, ceux-ci sont séparés par une barre oblique (/).

2.4.3. Certains textes contiennent du texte entre accolades { }. Il fait référence aux cartes dont le type est indiqué entre les accolades { }.

2.4.3.1. Certains textes contiennent une partie d'un type entre guillemets « ». Elle fait référence aux cartes dont le type contient le texte indiqué entre les guillemets.

2.4.4. À titre d'exception, certaines cartes reçoivent des types à partir de leur texte. Traitez ces cartes comme ayant ces types par défaut, y compris lors de la création du deck et quand elles se trouvent dans une zone secrète.

2.5. Attribut

2.5.1. Il s'agit des attributs de la carte. Ils peuvent être mentionnés dans le texte d'une carte.

2.5.2. Il existe six attributs : Tranche, Frappe, Distance, Spécial, Sagesse et ?.

2.5.3. Certaines cartes possèdent plusieurs attributs comme Tranche et Frappe ou Distance et Spécial.

2.5.4. Si une carte a plusieurs attributs comme Tranche et Frappe, elle est considérée comme une carte possédant chacun de ces attributs.

2.5.5. Seules les cartes Leader et les cartes Personnage possèdent des attributs.

2.5.6. Certains textes contiennent du texte entre chevrons < >. Il fait référence aux cartes dont l'attribut est indiqué entre les chevrons < >.

2.5.7. À titre d'exception, certaines cartes reçoivent des attributs à partir de leur texte. Traitez ces cartes comme ayant ces attributs par défaut, y compris lors de la création du deck et quand elles se trouvent dans une zone secrète.

2.6. Puissance

2.6.1. Il s'agit de la force de la carte au combat. (Voir 7. Attaques de carte et combats)

2.6.2. Seules les cartes Leader et les cartes Personnage ont une puissance.

2.6.3. Un effet peut augmenter ou réduire la valeur de puissance inscrite.

2.7. Coût

2.7.1. Il s'agit du coût nécessaire pour jouer la carte depuis votre main. (Voir 6.5.3.1.)

2.7.2. Pour jouer une carte Personnage de votre main, vous devez d'abord révéler la carte que vous souhaitez jouer, choisir un nombre de cartes DON!! redressées dans votre zone de Coût égal au coût de la carte, épuiser ces cartes DON!! défausser la carte révélée, puis activer et résoudre l’effet.

2.7.3. Pour activer une carte Événement de votre main, vous devez d'abord révéler la carte que vous souhaitez activer, choisir un nombre de cartes DON!! redressées dans votre zone de Coût égal au coût de la carte, épuiser ces cartes DON!! puis défausser la carte révélée pour l'activer.

2.7.4. Pour jouer une carte Lieu de votre main, vous devez d'abord révéler la carte que vous souhaitez jouer, choisir un nombre de cartes DON!! redressées dans votre zone de Coût égal au coût de la carte, épuiser ces cartes DON!! puis jouer la carte révélée.

2.7.5. Seules les cartes Personnage, les cartes Événement et les cartes Lieu possèdent un coût.

2.7.6. Un effet peut augmenter ou réduire la valeur de coût inscrite.

2.8. Texte de la carte

2.8.1. Il s'agit des effets de la carte.

2.8.2. Le texte des cartes Leader, Personnage et Lieu n'est valide que dans leur zone respective (zone du Leader, zone de Personnage et zone de Lieu), sauf indication contraire.

2.8.3. Le texte est appliqué dans l'ordre, en commençant par le texte le plus proche du haut.

2.8.4. Certains textes incluent des explications détaillées de mots-clés d'effet ou d'autres effets entre parenthèses ( ). Celles-ci sont appelés « notes explicatives » et servent à fournir des explications supplémentaires sur les effets.

2.8.4.1. Les notes explicatives n'influencent pas la manière de jouer.

2.8.4.2. À titre d'exception, certains textes d'effet peuvent être mis entre parenthèses pour faciliter la compréhension de l'effet.

2.8.5. Une carte sans texte de carte peut être décrite dans un effet comme n'ayant « pas d'effet de base ».

2.9. Vie

2.9.1. Il s'agit de la valeur de Vie d'une carte Leader.

2.9.2. Au début de la partie, chaque joueur pioche depuis le dessus de son deck un nombre de cartes égal à la valeur de Vie indiquée sur sa carte Leader et les place face cachée dans sa zone de Vie sans regarder leur contenu.

2.9.2.1. À ce stade, les cartes doivent être placées dans le même ordre de façon à ce que la carte du dessus du deck soit au-dessous de la zone de Vie.

2.9.3. Seules les cartes Leader possèdent de la Vie.

2.9.4. Un effet peut augmenter la valeur de Vie inscrite.

2.10. (Symbole) Contre

2.10.1. Il s'agit d'une augmentation de la puissance d'une carte Personnage, qui peut être activée pendant l'étape de Contre.

2.10.2. Seules les cartes Personnage possèdent un (Symbole) Contre.

2.10.3. Selon l’effet, la valeur du (Symbole) Contre peut être différente de la valeur inscrite sur la carte.

2.10.4. Si une carte possède plusieurs (Symboles) Contre, seule la valeur la plus élevée est appliquée.

2.11. [Déclenchement]

2.11.1. Il s'agit d'un effet qui peut être activé par un joueur quand il subit des dégâts au lieu d'ajouter à sa main la carte de sa zone de Vie.

2.11.2. [Déclenchement] fait partie du texte de la carte.

2.12. Droit d'auteur

2.12.1. Il s'agit de la mention du droit d'auteur de la carte. Elle n'a aucune incidence sur la manière de jouer.

2.13. Rareté

2.13.1. Il s'agit de la rareté de la carte. Elle n'a aucune incidence sur la manière de jouer.

2.14. Numéro de la carte

2.14.1. Il sert lors de la préparation d'une partie.

2.14.2. Lors de la préparation d'une partie, il ne doit pas y avoir plus de 4 cartes ayant le même numéro de carte dans votre deck.

2.14.3. Il s'agit du numéro de carte de cette carte. Il peut être mentionné dans le texte d'une carte.

2.15. Symbole du bloc

2.15.1. Il indique le bloc auquel cette carte appartient. Il n'a aucune incidence sur la manière de jouer.

2.16. Illustration

2.16.1. Il s'agit de l'illustration de la carte, qui s'inspire de son contenu. Elle n'a aucune incidence sur la manière de jouer.

2.17. Nom de l'illustrateur

2.17.1. Il s'agit du nom de l'artiste qui a réalisé l'illustration de la carte. Il n'a aucune incidence sur la manière de jouer.

