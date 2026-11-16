# Le modèle de jeu de l'analyse de deck One Piece

Chaque fait ci-dessous est lu dans `../OnePiece_Regles_completes_fr_FR.md` et cité par son numéro à points. Le modèle
ne lit **aucun effet de carte** : il ne compte que ce que le règlement impose à toute partie.

Un **tour** est ici un tour du siège mesuré (son 1er, son 2e…), jamais un tour de la partie.

<a id="deck"></a>
## Le deck

Un joueur joue exactement 1 Leader, un deck de 50 cartes et un deck DON!! de 10 cartes (5.1.2). Le deck ne contient
que des Personnages, des Événements et des Lieux (5.1.2.1), et au plus 4 cartes d'un même numéro (5.1.2.3). Les
KPI mesurent le deck tel qu'il est (`OnePiecePopulation::size()`) : 50 pour un deck légal.

<a id="main-de-depart"></a>
## La main de départ

Le deck est mélangé (5.2.1.2), puis chaque joueur pioche 5 cartes pour former sa main de départ (5.2.1.6).

<a id="repioche"></a>
## La repioche

En commençant par le premier joueur, chacun peut choisir de repiocher **une fois** : toute la main retourne au deck,
qui est remélangé, puis 5 cartes sont piochées (5.2.1.6, 5.2.1.6.1). La seconde main est un tirage **indépendant** de
la première, sur la même population de 50 : le gain de la repioche se calcule exactement, sans politique.

<a id="vie"></a>
## La Vie

**Après** la repioche (5.2.1.7 suit 5.2.1.6), chaque joueur pioche face cachée, du dessus du deck, autant de cartes que
la valeur de Vie de son Leader et les place dans sa zone de Vie (5.2.1.7, 2.9.2) ; seul le Leader a une Vie (2.9.3).
Main et Vie viennent du même mélange : les cartes de Vie sont un tirage sans remise de taille Vie parmi les
50 − 5 cartes restantes, et l'ensemble main + Vie est un tirage uniforme de 5 + Vie cartes. Le deck compte ensuite
45 − Vie cartes.

<a id="pioche"></a>
## La pioche

En phase de Pioche, le joueur actif pioche 1 carte ; le premier joueur ne pioche pas à son premier tour (6.3.1).
Les cartes **vues** au tour T (la main de départ gardée plus les pioches, Vie exclue) valent donc 5 + (T − 1) en
premier et 5 + T en second.

<a id="don"></a>
## Les DON!!

En phase DON!!, le joueur place 2 DON!! de son deck DON!! dans sa zone de Coût ; le premier joueur n'en place qu'1 à
son premier tour (6.4.1) ; s'il n'en reste qu'une, il en place une (6.4.2), s'il n'en reste aucune, aucune (6.4.3).
Le deck DON!! comptant 10 cartes (5.1.2), la zone de Coût en porte 10 au plus. En phase de Recharge, toutes les DON!!
épuisées de la zone de Coût se redressent, et celles données à des cartes y reviennent épuisées puis se redressent
(6.2.3, 6.2.4) : sans effet, toutes les DON!! d'un tour sont disponibles à ce tour. La ressource est **déterministe**.

<a id="tables"></a>
## Les deux tables déterministes

| Tour | Cartes vues (premier) | Cartes vues (second) | DON!! (premier) | DON!! (second) |
|---|---|---|---|---|
| 1 | 5 | 6 | 1 | 2 |
| 2 | 6 | 7 | 3 | 4 |
| 3 | 7 | 8 | 5 | 6 |
| 4 | 8 | 9 | 7 | 8 |
| 5 | 9 | 10 | 9 | 10 |
| 6 | 10 | 11 | 10 | 10 |
| 7 | 11 | 12 | 10 | 10 |
| 8 | 12 | 13 | 10 | 10 |
| 9 | 13 | 14 | 10 | 10 |
| 10 | 14 | 15 | 10 | 10 |

<a id="cout"></a>
## Le coût

Le coût est ce qu'il faut payer pour jouer la carte depuis la main (2.7.1) : on choisit autant de DON!! redressées de
la zone de Coût que le coût, et on les épuise — Personnage (2.7.2), Événement (2.7.3), Lieu (2.7.4). Seules ces trois
catégories ont un coût (2.7.5). Un effet peut le modifier (2.7.6), ce que le modèle ignore. Une carte est **jouable**
au tour T si son coût est au plus les DON!! du tour T ; le règlement permet d'en jouer plusieurs dans la phase
Principale (6.5.3.1).

<a id="contre"></a>
## Le Contre

Le (Symbole) Contre augmente la puissance pendant l'étape de Contre (2.10.1) ; seuls les Personnages en ont un
(2.10.2), et seule la plus haute valeur s'applique (2.10.4). Le joueur attaqué l'active en **défaussant** de sa main
un Personnage qui le porte (7.1.3.1.1) : la défense tenue en main est un tirage. Un Événement `[Contre]` se paie de
son coût puis se défausse (7.1.3.1.2) ; le mot-clef n'apparaît que sur des Événements et ne s'utilise que pendant
l'étape de Contre de l'adversaire (10.2.4.1). `[Bloqueur]` est un mot-clef d'effet : la carte s'épuise pendant l'étape
de Blocage et prend la place de la carte attaquée (10.1.4.1).

<a id="declenchement"></a>
## Le Déclenchement

Quand le Leader subit un dégât et que la Vie n'est pas vide, la carte du dessus de la Vie rejoint la main ; si elle
porte `[Déclenchement]`, son propriétaire peut la révéler et activer l'effet au lieu de l'ajouter à sa main
(7.1.4.1.1.2, 2.11.1, 10.1.5.1) ; il peut aussi y renoncer (10.1.5.2). La probabilité d'un `[Déclenchement]` parmi
les cartes de Vie est un tirage de taille Vie.

<a id="epuisement"></a>
## L'épuisement du deck

Les deux conditions de défaite sont : plus de Vie quand le Leader subit des dégâts (1.2.1.1.1), et plus de carte dans
le deck (1.2.1.1.2). La seconde se constate par le traitement des règles **dès que le deck est vide** (9.2.1.2),
immédiatement (9.1.2), et non à une pioche impossible. Sans effet de pioche ni de retour au deck, le deck de
45 − Vie cartes se vide à la (45 − Vie)-ième pioche : au tour 46 − Vie en premier, au tour 45 − Vie en second.

<a id="ce-qui-n-est-pas-compte"></a>
## Ce que le modèle ne compte pas

- une Vie perdue qui rejoint la main (7.1.4.1.1.2) : elle dépend de la partie adverse, pas du deck ;
- tout effet : pioche, recherche, DON!! ajoutées ou retirées (10.2.10), coût modifié (2.7.6), Vie modifiée (2.9.4),
  valeur de Contre modifiée (2.10.3) ;
- les cartes rendues au deck ou défaussées en cours de partie.
