# ADR 0910 — Les values de Cyberpunk se relèvent à la fin du tour, quatre entrent dans la courbe agrégée

**Date** : 2026-12-26
**Statut** : acceptée — complète l'[ADR 0909](0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md)
**Décideur** : Raulnet (conversation du 2026-12-26) — rédigé par Fable
**Task** : [cyberpunk E16/0.1](../tasks/cyberpunk/E16-values/0.1-les-documents-des-values.md)

## Contexte

La fiche E16/0.1 a écrit `docs/VALUES.md` et la première déclaration des values de Cyberpunk, et laissé douze points « à trancher » : trois pour tout jeu (V1 à V3), neuf pour Cyberpunk (Q1 à Q9). Le plus lourd : la distance à la victoire monte seule, un Gig entrant à chaque tour, et tirait toute courbe agrégée vers la forme « Late ». Raulnet les a tranchés un par un, sur une table d'options et une recommandation de Fable à chaque fois.

## Décision

1. **Les Gigs entrent dans la courbe agrégée par une seule value**, les Gigs du joueur contre ce que la règle donne à ce tour ; la répartition et la distance à la victoire restent deux courbes du détail, hors de la moyenne (V3, Q6).
2. **Une value se calcule à la fin du tour, pas au début** : on pose son Gig au début, et on voit à la fin ce qu'on a volé ou perdu (Q2).
3. **Un 0 % dû à une référence nulle entre dans la moyenne** (V1).
4. **La ligne de base des €$ compte la vente du tour** : 3 + le numéro du tour ; au tour 1 du premier joueur, trois Legends et une carte vendue, dont deux épuisées (Q3).
5. **`value_card` compte les cartes reçues** ; la taille de la main est une courbe du détail (Q4).
6. **`value_power` est une somme : la Power des Units qui ont pu attaquer pendant le tour, qu'elles l'aient fait ou non, bonus du tour compris** ; un bonus qui ne dure qu'un tour fait un pic sur la courbe (Q5). Raulnet a d'abord accepté « toutes les Units au field, prêtes ou non », puis l'a corrigé : seules comptent celles qui peuvent agir, pour voir la différence entre une carte de X Power et la même avec {Go Solo}, et l'effet d'une carte qui retire {Go Solo} ou {Adrenaline}.
7. **Ni la Street Cred, ni le trash, ni les Legends ne sont des ressources avec leur value** ; le modèle évoluera au besoin (Q1).
8. **Le deck n'a pas de value** : le vrai indicateur est `value_card` (Q8).
9. **Les €$ redressés en fin de tour comptent** : ils font un pic sur la courbe, et leur effet se lit ensuite sur la Power, la sienne ou celle de l'adversaire (Q9).
10. **Dans le bilan d'un combo, une ressource qui se renouvelle reste sur sa ligne « par tour », sans total** (Q7).
11. **Chaque point de courbe publie son nombre de parties, l'écart entre les parties et la marge d'erreur sur la moyenne** (V2).
12. **Le moteur relève les values des deux joueurs à la fin de chaque tour de la partie** ; la courbe agrégée se trace sur les points pris à la fin de son propre tour.
13. **La synthèse d'E14 n'a plus à rester identique à l'octet** : la vérification à l'octet servait à la migration ; les campagnes fournissent désormais les values en plus, et la synthèse évolue.
14. **La Power d'une Unit est la somme de tout ce qu'elle a reçu pendant le tour** : une Unit de 4 qui reçoit +2, puis −2 d'une réaction adverse, compte 4. Le bonus s'annule dans la moyenne face à un deck qui a la réponse, et fait un pic face à un deck qui ne l'a pas.
15. **Une Unit que rien n'empêche d'attaquer compte dans la Power même quand elle n'a aucune cible.**
16. **Une Unit qui attaque plusieurs fois dans le tour compte sa Power une seule fois**, pour le moment : ce sont des cas particuliers, dont l'effet se lit sur les autres courbes — la Power de l'adversaire qui descend, ses Gigs qui chutent. Le modèle pourra évoluer, une carte pouvant un jour avoir sa value dédiée.
17. **Un bonus « pendant qu'elle attaque » s'ajoute à la somme pour toute Unit qui peut attaquer, avec ou sans cible** : avec Saburo, chaque Unit ARASAKA qui peut attaquer compte +1.
18. **Il y a deux genres de bonus de Power.** Un bonus **systémique** s'applique à toute Unit qu'il vise, et compte dans la Power : celui de Saburo, pour les Units ARASAKA. Un bonus **non systémique**, que la carte peut avoir ou non selon ce qu'elle combat, ne compte pas : celui de Meredith Stout contre une Legend.
19. **Un bonus de Power déclenché par {Attack} est systémique** : il compte dès que l'Unit peut attaquer et que sa condition est remplie, qu'elle attaque ou non. Goro Takemura qui peut attaquer compte 4 ; toutes ses Legends face visible, 9 ; une Legend retirée, 4 de nouveau.
20. **Tout s'additionne au fur et à mesure, et le bonus de Goro suit sa condition même après son attaque** : Goro joué, 4 ; toutes les Legends face visible, 4 + 5 = 9 ; il attaque et reçoit −2 de Wakako, 7 ; une Legend quitte le jeu, 7 − 5 = 2. Fable recommandait de garder le +5 une fois déclenché ; Raulnet le retire avec sa condition.
21. **La marge d'erreur compte les graines, pas les parties** : une graine rejouée contre chaque adversaire et dans chaque variante est une seule mesure. Une campagne peut viser des adversaires choisis (seulement des decks BBG, en variantes), et passer de 20 graines à 200 pour niveler le bruit.
22. **Dans la moyenne de la classe, chaque campagne pèse pareil**, quelle que soit sa taille.
23. **Chaque partie se situe contre la référence de sa propre position avant la moyenne** ; les values quand on commence et quand on ne commence pas sont un indice en soi.
24. **Une référence presque nulle n'est pas traitée avant les chiffres de l'étude** (fiche E16/5.2) : ni plafond, ni seuil pour l'instant.
25. **« Tous les matchs » compte toutes les variantes, imposées et libre** : imposer un choix, même improbable, met en évidence un comportement et peut faire découvrir un KPI non mesuré. Fable recommandait la seule variante libre ; Raulnet les garde toutes.
26. **Quand une Legend quitte le jeu et que les autres restent face visible, Goro garde son +5**, comme le moteur le lit : la condition se juge sur les Legends amies qui restent. Elle tombe si une Legend est face cachée, ou si la dernière part.
27. **On garde tout : le 0 % de Power entre dans la moyenne, aussi aux tours où la référence est nulle.** Un deck sans Power sur le field vaut 0. Fable proposait deux fois de sortir la Power de l'agrégée à ces tours ; Raulnet confirme sa décision.
28. **La classe est le pool de decks d'un scénario de campagne** : une classe d'élèves, c'est un pool de decks. Une campagne joue une simulation pour un pool de decks, et les résultats s'enregistrent par deck. Un scénario mesure un deck contre X decks, X decks contre X decks, et ainsi de suite ; c'est le scénario qui donne les values. La classe n'est donc pas « toutes les campagnes stockées », ce que la fiche E16/4.1 a codé faute de définition.
29. **Dans un scénario « un deck contre X decks », la moyenne de Power se fait sur le deck et ses X adversaires.**
30. **Le terme « classe » ne s'emploie pas** : c'était un exemple de comparaison. On dit le **pool** de decks d'un scénario. Les points plus haut qui disent « la classe » se lisent ainsi ; les citations restent mot pour mot.
31. **L'étiquette d'un deck n'est pas définie pour le moment : un deck reste « non déterminé ».** Aucun deck ne reçoit Aggro, Late, Contrôle ou Midrange, ni à l'écran ni dans la lecture. L'étiquette fera l'objet d'une fiche dédiée, quand on saura lire les KPI et les values. Ce point remplace, jusqu'à cette fiche, le « Midrange » par défaut d'E16-7.
32. **Deux pistes sont retenues pour cette fiche** : la forme d'une courbe se lit contre le pool de son scénario, pas seule ; un deck porte une étiquette par liste, avec le détail par position en dessous.

## Conséquences

- **Quatre values entrent dans la courbe agrégée de Cyberpunk** : les €$, les cartes reçues, la Power au field, les Gigs contre le rythme de la règle. Trois courbes restent au détail : la répartition des Gigs, la distance à la victoire, la taille de la main *(mise en forme de Fable)*.
- **Pour tout jeu** *(lecture de Fable sur le point 1, écrite dans `docs/VALUES.md`)* : une piste de victoire entre dans la moyenne contre le rythme que la règle lui donne, pas contre son échelle de victoire, qui monte pour tous les decks.
- **La Power additionnée est celle des Units, de leurs Gears et des bonus de Power** *(précision de Raulnet ; « les powers » lus par Fable comme les bonus que des effets donnent)* : c'est la Power courante que la règle définit, dont le numéro est dans le dossier du plugin.
- **La Power n'est pas une photo de fin de tour** *(mise en forme de Fable sur le point 6, acceptée)* : le moteur note, pendant le tour, quelles Units pouvaient attaquer, et prend la Power de chacune à ce moment. Une Unit ordinaire jouée ce tour ne compte qu'au tour suivant ; avec {Adrenaline} ou {Go Solo}, elle compte tout de suite. La lecture de Fable « entre les deux pas de la fin du tour » était une erreur, relevée par Raulnet. « Prête » au sens de l'orientation ne suffit pas : une Unit entre prête et ne peut pas attaquer.
- **La ligne de base des €$ au tour 1 du premier joueur vaut 2**, ce qui peut payer ; le document écrit aussi les quatre sources *(lecture de Fable sur le point 4, confirmée)*.
- **Le total d'un Eddie jusqu'à la fin moyenne des parties se calcule à côté du bilan**, quand une campagne existe ; il dépend du matchup *(proposition de Fable, acceptée avec le point 10)*.
- **La marge d'erreur est celle qui dit si une forme sort du bruit** ; l'écart entre les parties dit si le deck est régulier *(lecture de Fable sur le point 11)*.
- **Une value en explique une autre au tour suivant** *(lecture de Fable sur le point 9)* : les courbes nommées se lisent ensemble.
- **Sous `baseline`, qui ne réagit pas, les €$ redressés en fin de tour montent la value sans servir** *(réserve de Fable)* : la value dit ce qu'on peut payer, pas ce qu'on a payé.
- **Sur le point 13** *(lecture de Fable)* : une seule version courante du format de la synthèse suffit, sans garder l'ancienne en parallèle ; les tables et les empreintes de l'étude d'E14 changeront quand elle sera rejouée. Les gardes du **jeu** — les 81 parties et les 483 cas de scénario — ne sont pas visées : relever une value ne change aucun coup, elles restent vertes sans effort et continuent de tenir le moteur (ADR 0902).
- **Sur le point 14** *(mise en forme de Fable)* : pour chaque Unit qui a pu attaquer, on retient sa Power avec tous les bonus et malus du tour, donc celle qu'elle a juste avant que la fin du tour retire les effets « ce tour-ci » — ou celle qu'elle avait en quittant le field, si elle le quitte avant. Fable avait proposé « la Power de son attaque » ; Raulnet a retenu la somme. C'est par domaine adverse que le pic se lit ou disparaît.
- **Sur le point 15** *(raison donnée par Fable, acceptée)* : l'absence de cible vient de l'adversaire, pas de la carte ; au tour 1 du premier joueur, l'adversaire n'a ni Gig ni Unit, et {Go Solo} ou {Adrenaline} ne se verraient pas. Le moteur n'offre pas d'attaque sans cible : la fiche E16/2.3 lui fait dire qu'une Unit pourrait attaquer.
- **Sur les points 14 à 17, la règle d'ensemble** *(mise en forme de Fable, après trois propositions écartées par Raulnet)* : `value_power` additionne, pour chaque Unit que rien n'empêche d'attaquer, **la Power avec laquelle elle attaque ou attaquerait** — imprimée, Gears, bonus et malus du tour, bonus « pendant qu'elle attaque » —, une fois par Unit. Fable avait proposé d'écarter ce dernier bonus ; Raulnet l'a compté.
- **Sur le point 19** : Fable recommandait de ne compter ce bonus que déclenché ; Raulnet l'a compté dès que sa condition est remplie. La fiche E16/2.4 le fait.
- **Restent ouverts** (ADR 0909) : la règle qui dit quand une forme sort du bruit, à décider sur la dispersion publiée ; les values d'un combo, qui demandent une définition du combo ; la campagne de référence à jouer avant que `value_power` ait un pourcentage.

## Corps

Raulnet, 2026-12-26, mot pour mot, dans l'ordre des questions :

> « A »

> « Attention, la values est calculer à la fin du tours, pas au debus, Donc au debut du tour on joue un Gig, mais on peu s'enfaire voler un ou surtout en voler un à un autre. Donc oui le 0% rentre dans la moyenne »

> « oui la A, tour 1 du premier joueur à 3 eddies +1 vendus (dont 2 epuiser) »

> « la A »

> « la A et 1, par contre il faut compter les bonus, on ne les veras pas au tours suivant çà feras un pique sur la courbe »

> « on a garde aucune, au besoin on feara évoluer le model »

> « A, le vrai indicateur c'est value_card le deck est inutiles »

> « Oui, il compte, çà donnera un pique sur la courbe comme si un tour on gagner +€$, et inderectement la courbe power montera ou decendras pour l'adversaire car on joue plus de carte »

> « A »

> « a »

> « Ok, on prend tes reco »

Puis, sur deux des lectures de Fable :

> « "la Power se relève après les effets de fin de tour et avant que les bonus du tour s'éteignent" c'est une erreur le power est une "sum" et il ne faut compter que les carte ready. Comme çà on peut voir la diff entre un deck qui joue une carte avec X power et un autre X Power + go solo. Et On verrais aussi les deck qui jour MaxTac Supression qui supprime go solo ou adrenaline. »

> « la A et oui le premier tour du premier jouer c'est 2 €$ »

> « pour la c'est les units + les gears + les powers »

Puis, à la review de la fiche E16/1.1 :

> « Important on a plus besoin de garder E14 à l'octet ici on rajoute les "VALUES" donc on le fait évoluer. la verification à l'octet c'état pour la migration, maintenant les campgane de simulation vont fournir en pluis les "VALUES" »

> « Non les power est une "SUM" donc si l'unit 4 power reçois +2 et que l'adversaire "quick" avec wakako -2, l'unit au total à 4. çà nivel ma moyenne, Mais face à d'autre deck mon Power est haut mais face à un deck GXX qui contient wakako mon PowerUp est moins bon. En gros Des pique de power dans la courbe face à certain deck et pas de pick face à d'autre »

Puis, à la review de la fiche E16/2.1, sur une Unit sans cible :

> « B »

Sur une Unit qui attaque deux fois :

> « ALors ici effectivement on a un soucis example: "Johnny Silverhand: Never Stop Fighting", cette carte re devient ready une fois si elle gagne un combats. Donc je peu attacker une unit gagner puis attaquer une autre unit ou les Gig. Pour moi ce sont des cas particulier. çà pourras être modifier dans le temps, certaine carte pourrais avoir une value dédier ? Mais pour le moment on ne compte le que le power de la carte une fois. Et on verra l'impact dans les autres courbe. Si on attacke plusieur unit la courbe de l'adversaire décend, si on prend des gig c'est la gig_value qui chute, etc... (On pourras le faire évoluerplus tard »

Sur un bonus « pendant qu'elle attaque » :

> « Encore une fois! le power est une "SUM" avec saburo toute les unit "arasaka" qui peuvent attaquer (avec ou sans cible) on +1, donc le +1 s'ajoute à la sum »

Sur un bonus « pendant un combat » :

> « Alors on a 2 type de bonus. Ici celui de meredith n'est pas systemique, la carte peut avoir ou le non le bonus (donc non çà ne compte pa dasn le power), mais pour Saburo ce bonus est systemique, il s'applqiue au unit arazaka. Donc il compte dans le power »

Sur le bonus de Goro Takemura, déclenché par {Attack} :

> « Non, c'est un bonus systemique: comme pour le reste, le bonus ce declenche à l'attaque, Mais le power compte "SUM" si tu peux attaquer, donc SI goro peut attaquer 4 power, si toute les legernd sont "face up" 9 power. Qu'il attack ou pas. si une legend est retirer le power reviens à 4 »

Sur Goro qui a vraiment attaqué, puis perd une Legend :

> « Encore une fois c'est un "SUM" tout s'aditionne au fur est à mesure. 1 goro est jouer 4 power, 2 toute les les legend sont face up 4+5=9, 3 goro attack, l'adversaire "quick" avec wakako 9-2=7, 4 unelegend est "bottom-deck" 7-5=2. Tout s'additionne au fur est à mesure. Ainsi on vois la courbe de power_value monté face à un deck et s'effondré face à un autre »

Sur la marge d'erreur, à la review de la fiche E16/3.2 :

> « Oui, la A, on pourras très si on veux, lancer un pull de scenario contre des deck dédier example: je ne test mon deck contre que des deck BBG en varaint. mais on peu très bien vouloir aussi dire passé de 20 graines à 200 pour pousser affiné la simulations (nivelé le bruit) »

À la question « est-ce que chaque campagne pèse pareil dans la moyenne de la classe (option A) ? » :

> « A »

Sur un niveau qui mêle les deux positions :

> « A: c'esun indice intéressant de connaitre les VALUES si on commence ou pas »

À la question « est-ce qu'on attend les chiffres de l'étude avant de traiter une référence presque nulle (option A) ? » :

> « A »

Sur ce que « tous les matchs » contient :

> « Non toute les variante imposer et libre, on a besoin de mettre en evidence certain comportement et même decouvrire des KPI non mesurer en imposant des choix même imporbable »

À la question « quand une Legend quitte le jeu et que les autres restent face visible, est-ce que Goro garde son +5, comme le moteur le lit ? » :

> « oui rine »

*(Lu par Fable comme « oui, rien à changer ».)*

Après l'étude, sur la Power aux tours où sa référence est nulle :

> « Non, on garde tout, le 0% rentre dans la moyenne, si le deck n'as pas de power sur le field la valeur est à 0 pourquoi çà bloque ??? »

Sur ce qu'est la classe :

> « une class d'élève === un pull de deck, on cherche à connaitre les "VALUES" d'un deck contre les autres, Donc une campagne joues c'est simulation pour un pull de decks est ensuite les resultat sont enregistré par deck. Les scenario de campagne peuvent mesurer un deck Vs X deck, X deck Vs X decks, etc.... Le scenario de la campagne donne les values »

Sur le scénario « un deck contre X decks » :

> « Oui, le deck et ses X adversaires, écris la fiche 4.2 »

Sur le vocabulaire :

> « Important le terme "classe" ne doit pas être utiliser. Ce term était un example de comparaison »

À la question « on lit la forme contre le pool (A) ? » :

> « a »

À la question « une étiquette par liste avec le détail par position (A) ? » :

> « Oui, une par liste avec le détail par position »

À la question du nom d'une liste stable sous le pool :

> « Pour le moment l'etiquette n'est pas claire, donc à definit pour le moment on reste sur "non déterminé", l'etiquette feras partie d'une fiche dédier à partir du moment ou on sauras lire les KPI et Values »
