# Le modèle de jeu de l'analyse de deck Cyberpunk TCG

Chaque fait ci-dessous est lu dans `../RULE_Cyberpunk_TCG_EN_2026.md` (révision « NOV 17, 2026 ») et cité par son
numéro, ou dans la FAQ officielle `../FAQ_Cyberpunk_TCG_EN.md` (« NOVEMBER 9, 2026 ») et cité par sa question : la FAQ
fait foi là où elle tranche ([ADR 0562](../../../../../docs/adr/0562-la-faq-officielle-fait-foi-pour-le-compilateur-cyberpunk.md)).
Chaque choix que le règlement laisse au joueur est une **hypothèse** nommée, avec la décision qui la fixe.

Un **tour** est ici un tour du siège mesuré (son 1er, son 2e…), jamais un tour de la partie. Le modèle ne lit aucun
effet de carte : ce que l'analyse lit du texte compilé est dit [à part](#texte-compile).

<a id="population"></a>
## La population

Un deck légal contient 3 Legends et un main deck de 40 à 50 cartes non-Legend (7.3, 7.3.2) ; deux Legends ne
partagent pas un nom (7.3.1), et le main deck porte au plus 3 exemplaires d'une même combinaison nom + sous-titre
(7.3.3, 3.10.2). La population d'un tirage est le **main deck**, de taille variable : les Legends n'y entrent jamais,
elles commencent dans leur propre zone ([mise en place](#mise-en-place)).

Le side deck est nommé par le règlement (1.7.1) sans taille ni usage : il n'entre dans aucun calcul
([ADR 0592](../../../../../docs/adr/0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md)).

Tout deck **lisible** s'analyse — ses 3 Legends et un main deck —, que la checklist de construction (7.3 à 7.3.6) soit
verte ou non ; le verdict de légalité est recopié à côté des nombres
([ADR 0585](../../../../../docs/adr/0585-l-analyse-cyberpunk-analyse-tout-deck-lisible-meme-illegal.md)). Un deck sans
ses 3 Legends ou sans main deck n'a pas de population et est refusé avec sa raison.

<a id="ram"></a>
## La RAM

Les RAM Limits d'un deck sont, par couleur, la somme des RAM de ses 3 Legends (3.20.3 à 3.20.5.1) ; une carte du main
deck a une RAM au plus égale à la limite de sa couleur (3.20.5.2, 7.3.4). La RAM est une contrainte de
**construction** seulement : « RAM values do not dictate ability to play a card » (3.20.6.1), et les limites sont
figées une fois le deck composé (3.20.6). Elle ne paie rien et n'entre dans aucun modèle de tour.

<a id="sieges"></a>
## Les deux sièges

Un joueur est tiré au hasard (7.5.1) et **choisit** de jouer premier ou second (7.5.2) : aucun siège n'est imposé.
Chaque grandeur qui dépend du siège se calcule pour le premier et pour le second, côte à côte
([ADR 0591](../../../../../docs/adr/0591-l-analyse-cyberpunk-publie-les-deux-sieges-cote-a-cote.md)).

<a id="mise-en-place"></a>
## La mise en place

- Le main deck est mélangé (7.6). Les 3 Legends sont mélangées et posées **face cachée** dans la zone des Legends,
  dans un ordre aléatoire (7.7.1 à 7.7.3, 4.3). Une Legend face cachée est cachée, à son propriétaire aussi : « You
  cannot look at them unless specified otherwise » (5.7.4.1) ; il faut un effet pour la regarder (FAQ Q151, Q256,
  Q257).
- Le premier joueur **épuise ses deux Legends de gauche**, qui ne se redressent pas à son premier tour (7.7.4).
- Les six dés — d4, d6, d8, d10, d12, d20 (7.2) — sont posés dans la zone de fixer (7.8.1).

<a id="main-de-depart"></a>
## La main de départ et le mulligan

Chaque joueur pioche 6 cartes : sa main de départ (7.9.1). Il a **un** mulligan au plus : toute la main retourne au
deck, qui est remélangé, puis 6 nouvelles cartes sont piochées ; le premier joueur déclare et exécute le sien avant le
second (7.9.2, 7.9.3 à 7.9.3.3). La seconde main est un tirage **indépendant** de la première sur la même population :
le gain du mulligan se calcule exactement, sans politique de mulligan.

<a id="tour"></a>
## Ce qu'un tour donne

La Start Phase enchaîne, dans cet ordre (8.6) : la vérification des 7 Gigs (8.6.1), les effets de début de tour
(8.6.2), le **redressement** des cartes épuisées de la zone des Legends, du field et de la zone des Eddies (8.6.3), la
**pioche d'une carte** (8.6.4), puis l'entrée d'un Gig de la zone de fixer (8.6.5). La Main Phase offre de vendre pour
le tour (8.11), d'appeler une Legend (8.12), de jouer une carte (8.13), d'activer un effet (8.14) et d'attaquer (8.15) ;
la fin du tour résout ses effets, peut ouvrir l'overtime, puis passe la main (8.16 à 8.18).

<a id="pioche"></a>
## La pioche

Chaque tour pioche une carte (8.6.4), et le texte n'écrit aucune exception pour le premier tour du premier joueur : il
pioche à son premier tour
([ADR 0593](../../../../../docs/adr/0593-le-premier-joueur-pioche-a-son-premier-tour.md)). Les cartes **vues** au tour T
— la main de départ gardée plus les pioches — valent donc **6 + T**, pour les deux sièges.

<a id="horizon"></a>
## L'horizon

Chaque grandeur par tour se calcule des tours **1 à 10**
([ADR 0589](../../../../../docs/adr/0589-l-analyse-cyberpunk-calcule-les-tours-1-a-10.md)) : tous les dés sont
entrés au tour 6, l'overtime commence en général après 7 tours de chaque joueur (1.11.1), et la pioche, la vente et
les cartes qui modifient un Gig comptent encore au-delà.

<a id="eddies"></a>
## Le €$

Payer, c'est épuiser des Eddies et/ou des Legends de la zone des Legends à hauteur d'un coût (11.11.1, 11.20.1) ; le
coût d'une carte est le €$ à payer pour la jouer (3.11.1). Deux sources paient :

- **les Legends de leur zone**, 1 €$ chacune, face cachée ou face visible (5.7.2) ; elles ne sont jamais des Eddies
  (5.7.2.1). Une Legend face visible **sans Sell Tag** ne paie pas (5.7.2.2, 3.12.2) ;
- **les Eddies** : une carte vendue entre face cachée et **prête** dans la zone des Eddies (11.12.1, 11.12.1.1), et
  chaque Eddie paie 1 €$ (5.8.1.1 à 5.8.1.3). Une carte vendue paie dès le tour de sa vente et quitte la main pour
  toujours.

**Vendre pour le tour** est une action de la Main Phase : révéler une carte de la main qui porte un Sell Tag, puis la
vendre (8.11, 3.12.1, 11.12.2), une fois par tour (8.11.1). Les ventes par effet ne sont pas limitées et ne comptent
pas comme cette action (5.8.2.3, 11.12.2.2). Le Sell Tag est une caractéristique imprimée
(`CardCyberpunk::isEddiable()`).

Legends, field et Eddies se redressent à chaque Start Phase (8.6.3) : sans effet, tout le €$ d'un tour est
disponible à ce tour.

<a id="budget"></a>
## Le €$ par tour, sous l'hypothèse d'une vente par tour

Vendre une carte, c'est renoncer à la jouer : le règlement laisse ce choix au joueur. L'analyse publie le €$ par tour
**sous l'hypothèse qu'une carte est vendue à chaque tour où c'est possible**, nommée comme telle, avec à côté la
probabilité de pouvoir vendre à chacun de ces tours
([ADR 0580](../../../../../docs/adr/0580-l-analyse-cyberpunk-publie-le-budget-par-tour-sous-l-hypothese-d-une-vente-par-tour.md)).
C'est un **plafond** : il surestime un deck qui joue ses cartes à Sell Tag plutôt que de les vendre.

Au premier tour du premier joueur, une seule Legend paie (7.7.4) : 1 Legend + 1 Eddie = **2**. À tout autre tour T,
3 Legends + T Eddies = **3 + T**.

| Tour | Legends (premier) | Legends (second) | Plafond (premier) | Plafond (second) |
|---|---|---|---|---|
| 1 | 1 | 3 | 2 | 4 |
| 2 | 3 | 3 | 5 | 5 |
| 3 | 3 | 3 | 6 | 6 |
| 4 | 3 | 3 | 7 | 7 |
| 5 | 3 | 3 | 8 | 8 |
| 6 | 3 | 3 | 9 | 9 |
| 7 | 3 | 3 | 10 | 10 |
| 8 | 3 | 3 | 11 | 11 |
| 9 | 3 | 3 | 12 | 12 |
| 10 | 3 | 3 | 13 | 13 |

Une réduction de coût ne descend pas sous 1 €$ et une carte jouée « for free » ne paie rien (11.11.3, 11.11.4) : ces
coûts modifiés sont écrits dans le texte des cartes, que ce modèle ne lit pas ([texte compilé](#texte-compile)).

<a id="appel"></a>
## L'appel d'une Legend

Appeler une Legend coûte 1 €$ et la retourne face visible dans son orientation (11.14.1, 11.14.1.3), une fois par tour
(11.14.2, 5.7.3, 8.12.1), aussi pendant le tour adverse (8.12.2). Le joueur choisit une de ses Legends face cachée
(11.14.1.1), sans les connaître (5.7.4.1) : un appel révèle une Legend qu'il n'a pas vue.

L'appel **n'est pas retiré** du €$ par tour
([ADR 0583](../../../../../docs/adr/0583-l-appel-d-une-legend-n-est-pas-compte-dans-le-budget-par-tour.md)). Une Legend
sans Sell Tag cesse de payer une fois face visible (5.7.2.2) ; comme le modèle n'appelle aucune Legend, elle paie dans
la table tant qu'elle reste face cachée (5.7.2), et le fait est une limite de l'analyse.

<a id="de-ramp"></a>
## Le de-ramp — une Legend qui rejoint le field

Une Legend se joue de la zone des Legends au field comme une Unit en payant son coût (4.5, 5.7.5) ; elle entre dans
son orientation (4.5.1) et avec Lag (4.5.2). Une Legend au coût nul (« – ») n'a pas de coût et **ne peut pas** rejoindre
le field (3.11.2, 4.5.3). Ce qui fait d'une Legend une Legend qui peut rejoindre le field est donc **son coût
numérique**, pas le mot-clef `{Go Solo}` : la FAQ le confirme, « as long as the Legend has a numeric cost value, you
may pay its cost to play it to the field » (Q24)
([ADR 0581](../../../../../docs/adr/0581-une-legend-qui-peut-rejoindre-le-field-fait-perdre-une-ressource-le-de-ramp-est-a-prendre-en-compte.md)).
`{Go Solo}` la fait entrer prête et attaquer le tour même (11.29.1) ; elle peut payer son propre coût (FAQ Q10) et
être appelée puis jouée le même tour (FAQ Q8).

Une Legend partie au field ne paie plus depuis la zone des Legends : le deck perd 1 €$ à chacun des tours suivants —
le « de-ramp ». Le moment où elle part est un choix du joueur ; l'analyse ne le fait pas et publie **deux tables côte
à côte** ([ADR 0582](../../../../../docs/adr/0582-le-de-ramp-se-publie-en-deux-tables-cote-a-cote.md)) :

- **Legends gardées** — la [table du plafond](#budget) ;
- **une Legend partie au field** — à partir du premier tour où son coût est payable sous le plafond, une Legend de
  moins paie aux tours suivants. La Legend retenue est la moins chère de celles qui ont un coût (fiche
  [2.5](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/2.5-cyberpunkcostkpi.md)).

Un deck dont aucune Legend n'a de coût n'a que la première table.

<a id="lag"></a>
## Le Lag

Une Unit entre au field avec Lag (4.7, 11.3.1), comme une Legend qui la rejoint (4.5.2) : une Unit lagging n'attaque
pas et n'active pas d'effet `{Spend}` (11.3.1.1, 11.3.1.2), et toutes les Units perdent le Lag à la fin de chaque tour
(11.3.2). Une Unit jouée au tour T attaque donc au plus tôt à son tour suivant. `{Adrenaline}` la fait attaquer le
tour où elle est jouée (11.27.1, 11.27.2) ; `{Go Solo}` aussi, pour une Legend (11.29.1).

<a id="gigs"></a>
## Les Gigs et la Street Cred

Un dé est un Gig (6.1) ; il porte un d4, d6, d8, d10, d12 ou d20 (6.1.1), et sa valeur est sa face du dessus (6.3). La
Street Cred est la somme des valeurs des Gigs de la zone amie (11.2.1) ; sans aucun Gig, elle est « Null », qui ne
compte pas comme 0 (11.2.3, 5.11.4). Les Gigs ne paient rien : ils comptent pour la victoire et pour les conditions
`☆` (11.2.2).

À chaque Start Phase, un Gig de la zone de fixer entre en jeu (8.6.5) ; le joueur **choisit** lequel (8.6.5.1), le
d20 seulement quand il est le dernier (8.6.5.1.1). L'ordre est une politique : l'analyse publie l'espérance de la
Street Cred par tour, **dés seuls**, sous deux ordres côte à côte, le d20 en dernier dans les deux
([ADR 0587](../../../../../docs/adr/0587-la-street-cred-par-tour-se-publie-en-esperance-les-deux-ordres-de-des-cote-a-cote.md)).
L'espérance d'un dN est (N + 1) / 2 :

| Tour | Croissant (d4, d6, d8, d10, d12, d20) | Décroissant (d12, d10, d8, d6, d4, d20) |
|---|---|---|
| 1 | 2,5 | 6,5 |
| 2 | 6 | 12 |
| 3 | 10,5 | 16,5 |
| 4 | 16 | 20 |
| 5 | 22,5 | 22,5 |
| 6 à 10 | 33 | 33 |

Les dés seuls ne bougent plus après le tour 6, mais la valeur d'un Gig bouge par l'effet des cartes à tout tour :
l'analyse compte à part les cartes du deck qui augmentent, diminuent, fixent ou relancent un Gig, et celles qui lisent
sa valeur ([ADR 0588](../../../../../docs/adr/0588-l-analyse-prend-en-compte-les-cartes-qui-modifient-la-valeur-d-un-gig.md)).
Les Gigs volés dépendent de la partie et ne sont pas comptés.

<a id="vol"></a>
## Le vol

Une zone de Gigs adverse qui en porte au moins un est une cible d'attaque (9.3.2.2). Une Unit de puissance 0 ne vole
rien (9.20.1.1) ; de puissance P ≥ 1, elle vole ⌊P / 10⌋ + 1 Gigs (9.20.1.2) : une puissance de 10 ou plus en vole
deux. La puissance est l'imprimée plus celle de l'équipement et des effets (3.17.2) ; le modèle ne lit que l'imprimée.

<a id="victoire"></a>
## La victoire et la défaite

- **7 Gigs ou plus** dans la zone amie au début de son tour, avant le redressement, gagnent (1.10, 1.10.1, 8.6.1).
  Sans effet, un joueur n'a que six dés : 7 Gigs supposent au moins un vol.
- L'**overtime** commence après deux tours consécutifs où les deux joueurs commencent avec une zone de fixer vide —
  en général après 7 tours de chacun (1.11.1) ; la zone est vide quand elle ne porte plus aucun des six dés (FAQ
  Q193). En overtime, 7 Gigs gagnent à tout moment (1.11, 1.11.2).
- Une carte peut écrire une condition de victoire ou de défaite (1.12, 1.15).
- **Piocher dans un deck vide** fait perdre, et tenter de piocher plus de cartes qu'il n'en reste compte comme tel
  (1.14, 1.14.1, 8.6.4.1, 11.8.2.3). Un main deck de N cartes a vu ses N cartes au tour N − 6 ; la pioche du tour
  N − 5 fait perdre — au tour 35 pour 40 cartes, 45 pour 50, très au-delà de l'[horizon](#horizon).
- Chercher dans le deck n'en retire rien (11.17.3) ; « trash X » en retire X cartes (11.10.2.1).

<a id="texte-compile"></a>
## Ce que l'analyse lit du texte compilé

Les KPI qui lisent l'effet d'une carte lisent son **CardAst complet**, compilé en mémoire au moment de l'analyse par
le compilateur du plugin, comme l'import le fait : montants, seuils de Street Cred, coûts modifiés ; aucun artefact
sur disque n'est requis, et la version d'algorithme de l'analyse bouge avec le compilateur
([ADR 0584](../../../../../docs/adr/0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md)).
Ils comptent les cartes du deck **par groupe d'effets** (`Resources/Dictionary/effect-groups.json`, le vocabulaire du
filtre de `/cards`), pour la vue d'ensemble, et **par verbe et par mot-clef**, chacun avec sa règle, pour le détail
([ADR 0590](../../../../../docs/adr/0590-l-analyse-cyberpunk-compte-par-groupe-d-effets-et-par-verbe-et-mot-clef.md)).

<a id="deux-lectures"></a>
## Les points où le texte se contredit

- **Quand un Gig entre.** 5.10.1 garde les dés dans la zone de fixer « until you roll them in during you Main
  Phase » ; 8.6.5 fait entrer un Gig dans la Start Phase. Le modèle suit 8.6.5, l'ordre détaillé du tour ; dans les
  deux lectures un Gig entre par tour, avant toute attaque du tour, et aucun nombre ne change.
- **L'orientation d'une Legend jouée au field.** 4.5.1 (« in the same orientation ») contre 5.6.2 (« ready ») : la FAQ
  tranche pour 4.5.1, « It enters the field with lag, and in the same orientation it was in the Legends area » (Q24).
- **La formule du vol.** 9.20.1.2 imprime « X = (P / 10) + 1) », une parenthèse en trop ; l'exemple qui la suit
  (1 à 9 → 1 Gig, 10 à 19 → 2) ne laisse qu'une lecture, ⌊P / 10⌋ + 1.
