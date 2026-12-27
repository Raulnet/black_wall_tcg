# Cyberpunk — E16 : Values

**Chantier :** cyberpunk · **Étape :** E16 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E16, [ADR 0908](../../../adr/0908-la-value-se-decompose-en-ressources-un-document-du-core-et-un-dossier-par-jeu.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> les values d'un deck de Cyberpunk TCG se déclarent, se mesurent tour par tour contre la ligne de base des règles et contre le deck adverse, et se lisent d'abord en une courbe agrégée qui dit le comportement du deck, puis value par value ; la théorie est écrite pour tout jeu, et l'analyse se refait seule quand le règlement ou le corpus change.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> `docs/VALUES.md` porte la théorie et le contrat sans nommer un jeu ; le dossier `values/` de Cyberpunk déclare ses ressources et ses values, chaque défaut avec sa règle ; les cartes qui modulent une règle sont dérivées du CardAst dans un rapport suivi et gardé ; une règle renumérotée ou réécrite est signalée ; une campagne relève les values des deux sièges tour par tour ; la courbe agrégée des neuf listes est publiée, chaque point avec son échantillon.

*Recopié mot pour mot de la feuille de route du chantier.*

## Tasks

Treize tasks : la 0.1 cadrée le 2026-12-25 et livrée, neuf cadrées par Fable le 2026-12-26 sur les définitions que Raulnet a fermées (ADR 0909, ADR 0910).

| Task | Titre | Vague |
|---|---|---|
| [0.1](0.1-les-documents-des-values.md) | Les documents des values | V0 |
| [1.1](1.1-le-contrat-des-values-dans-la-synthese.md) | Le contrat des values dans la synthèse | V1 |
| [1.2](1.2-les-ressources-declarees-et-la-garde-de-leurs-regles.md) | Les ressources déclarées, et la garde de leurs règles | V1 |
| [2.1](2.1-le-releve-des-values-d-une-partie.md) | Le relevé des values d'une partie, en Rust | V2 |
| [2.2](2.2-les-cartes-qui-modulent-une-regle.md) | Les cartes qui modulent une règle, dérivées du CardAst | V2 |
| [2.4](2.4-la-power-d-un-bonus-declenche-par-l-attaque.md) | La Power d'un bonus déclenché par l'attaque | V2 |
| [2.3](2.3-la-power-d-une-unit-sans-cible.md) | La Power d'une Unit qui peut attaquer : sans cible, et avec ses bonus d'attaque | V2 |
| [3.1](3.1-la-campagne-additionne-les-values.md) | La campagne additionne les values | V3 |
| [3.2](3.2-la-lecture-des-values.md) | La lecture des values : pourcentages, courbe agrégée, étiquette | V3 |
| [4.1](4.1-l-api-des-values.md) | L'API des values d'une campagne | V4 |
| [5.3](5.3-le-pool-de-decks-d-un-scenario.md) | Le pool de decks d'un scénario | V5 |
| [5.1](5.1-l-ecran-des-values.md) | L'écran des values | V5 |
| [5.2](5.2-l-etude-des-values-des-neuf-listes.md) | L'étude des values des neuf listes | V5 |

**Ordre de lancement** : 1.1 ; 2.1 ; 3.1 ; 2.3 ; 1.2 ; 3.2 ; 2.4 ; 5.2 ; 2.2 ; 4.1 ; 5.1 ; 5.3. La 2.3, ajoutée à la review de la 2.1, passe avant toute campagne. Une seule fiche tourne à la fois. La 5.2 passe avant l'écran : c'est elle qui donne les chiffres sur lesquels Raulnet décide la règle de l'étiquette.

**Ce que ces fiches ne couvrent pas** : les values d'un combo, qui attendent la définition d'un combo (E15, ou une décision de Raulnet) ; l'étiquette écrite sur un deck et son accord avec l'analyse de la liste, qui attendent la 5.2.

## Vagues

- **V0** questions ouvertes et décisions — 0.1
- **V1** contrats — 1.1, 1.2
- **V2** logique — 2.1, 2.2, 2.3, 2.4
- **V3** métier — 3.1, 3.2
- **V4** exposants — 4.1
- **V5** consommateurs — 5.1, 5.2

## ⚖️ à trancher au cadrage de l'étape

L'ADR 0908 pose neuf points. Neuf questions en restaient ouvertes, chacune avec une recommandation ; Raulnet les a tranchées le 2026-12-26, une par une, et la 0.1 s'écrit sur ses réponses. E16-6 à E16-9, et le complément d'E16-2, viennent de la relecture de l'ADR que Raulnet a apportée le 2026-12-26.

**E16-1 — La référence d'une value sans ligne de base des règles.** Les €$ en ont une ; la Power au field et les Gigs n'ont pas de « ce que la règle donne seule ». *Recommandation* : la ligne de base du corpus, mesurée sur les listes de référence ; elle demande une campagne jouée d'abord.

**E16-1 tranché par Raulnet le 2026-12-26** (« *la référence seras le deck adverse, et la moyenne de toute les autre campagne. Comme pour des éléve en classe, chacun fait son control, reçois une note et ensuite ce positionne face à la moyenne* ») : une value sans ligne de base des règles a deux références, le deck adverse et la moyenne des autres campagnes. *Lecture de Fable* : la note est la valeur brute relevée, tour par tour ; elle se situe ensuite contre la moyenne du pool, et contre l'adversaire de la partie. Précisé par Raulnet (« *oui, lui comprit* ») : la moyenne compte toutes les campagnes, celle du deck qu'on situe comprise.

**E16-2 — Un pourcentage quand la référence vaut zéro.** Aucun Gig au premier tour. *Recommandation* : la courbe d'une value commence au premier tour où sa référence n'est pas nulle, et le dit. *Complément de la relecture* : à ce tour la value n'a pas de valeur, et la moyenne se fait sur les values qui en ont une, leur nombre publié — sinon le poids égal varie d'un tour à l'autre sans le dire.

**E16-2 tranché par Raulnet le 2026-12-26** (« *oui quand la référence vaut 0 on affiche 0%, pour les gig si il n'a aucun gig çà value est 0% Vs Adversaire (100%) & 0% vers la victoire Vs Adversaire X% vers la victoire* ») : une référence à zéro s'affiche 0 %. Les Gigs se lisent de deux façons : la part du joueur face à l'adversaire, et l'avancement vers la victoire, chacun des deux joueurs avec le sien. *Lecture de Fable* : la piste de victoire porte sa propre échelle, que la règle donne — le nombre de Gigs qui fait gagner, à citer par son numéro dans le dossier du plugin — ; elle n'a donc pas besoin de la moyenne des campagnes pour devenir un pourcentage. Reste à écrire par la 0.1 : le deck qui a un Gig quand la référence vaut zéro, et la part face à l'adversaire quand aucun des deux n'en a.

**E16-2 précisé par Raulnet le 2026-12-26** (« *Important il y auras toujours un gig, un tours commence tjours avec un GIG, et si un joueur n'as pas de GIG, c'est qu'ils sont chez l'adversaire donc 0% Vs 100%* ») : un joueur sans Gig a les siens chez l'adversaire, et la part se lit 0 % contre 100 %. *Relu par Fable dans le règlement du plugin* : le début de tour place un Gig de la zone du fixer dans la zone de Gigs du joueur, tant que le fixer en a. *Correction de Fable sur ses propres écrits* : « personne n'a de Gig au premier tour » était faux, et les Gigs ont bien une ligne de base des règles — un Gig par tour joué, jusqu'aux six dés ; le septième ne vient que d'un vol. Les deux cas laissés à la 0.1 plus haut ne se posent donc pas pour les Gigs.

**E16-3 — Où vivent les conversions d'une carte.** Dans le CardAst, ou dans un artefact dérivé à côté. *Recommandation* : à côté ; le CardAst dit ce qu'une carte fait, et son schéma ne bouge pas pour une lecture.

**E16-3 tranché par Raulnet le 2026-12-26** (« *Oui la A* ») : les conversions d'une carte vivent dans un artefact dérivé à côté du CardAst, dont le schéma ne bouge pas.

**E16-4 — Ce qu'une synthèse relève de l'adversaire.** Sa règle est « tout se lit du deck étudié » ; l'ADR 0908 demande les values des deux sièges. *Recommandation* : une partie nouvelle de la synthèse, dans une version de son format, sans toucher aux parties existantes.

**Sur E16-4, Raulnet le 2026-12-26** (« *Alors, justement ces "values" seront une moyenne de tout les match jouer, et on auras aussi une moyenne par domain Vs GGB, Vs RRG, etc...* ») : les values se publient à deux niveaux, la moyenne de tous les matchs joués et la moyenne par domaine adverse. *Remarque de Fable* : la synthèse est déjà rangée par signature adverse et par position ; le niveau « tous les matchs » est à ajouter.

**E16-4 tranché par Raulnet le 2026-12-26** (« *Oui, ce sont de nouvelle élément de la synthése* ») : les values des deux sièges entrent comme une partie nouvelle de la synthèse, dans une version suivante de son format ; les parties existantes ne bougent pas.

**E16-5 — L'étude de Raulnet.** `.local/la-value-dans-un-tcg.md` n'est pas suivie. *Recommandation* : `docs/VALUES.md` en reprend la thèse et la cite ; le fichier reste où il est tant que Raulnet ne dit pas autre chose.

**E16-5 tranché par Raulnet le 2026-12-26** (« *A* ») : l'étude de Raulnet reste dans `.local` ; `docs/VALUES.md` reprend sa thèse dans ses propres mots, sans la citer.

**E16-6 — Deux lectures du comportement d'un deck.** L'archétype tiré de la liste, qui sert de clef aux plans par matchup (ADR 0886), et la forme de la courbe agrégée, mesurée en partie (ADR 0908). *Recommandation de la relecture* : l'archétype de la liste reste la clef des plans tant que la courbe n'est pas mesurée sur assez de listes ; un désaccord entre les deux se publie comme un écart, il ne se lisse pas. *Remarque de Fable* : l'ADR 0886 nomme le prior d'archétype de Riftbound ; ce que Cyberpunk tire aujourd'hui d'une liste est à relever par la 0.1.

**E16-6 tranché par Raulnet le 2026-12-26** (« *La courbe de values est la référence, cars elle vient de campange, la liste doit la confirmer sinon il y à une erreur et il faut corriger, sois la campagne est trop courte ou manque d'echantillon, sois l'analyse de la liste est érroné et il faut la corriger* ») : la courbe de values fait foi, parce qu'elle vient des campagnes ; l'analyse de la liste doit la confirmer. Un désaccord est une erreur à corriger, et il a deux causes possibles : la campagne est trop courte ou manque d'échantillon, ou l'analyse de la liste est fausse. *Écart avec la relecture, noté par Fable* : elle recommandait la liste comme clef provisoire et un écart publié ; Raulnet retient la courbe comme référence et un écart corrigé. Le désaccord se publie le temps qu'on trouve laquelle des deux causes joue.

**E16-7 — Le bruit d'une value dans la moyenne.** À poids égal, une value stable et une value bruitée pèsent pareil, et le bruit de la seconde peut donner sa forme à la courbe : on lirait « Aggro » dans du hasard. *Recommandation de la relecture* : la courbe agrégée se publie toujours avec les courbes nommées, et chaque tour porte son nombre de parties. *Ajout de Fable* : le nombre de parties ne dit pas le bruit ; chaque point porte aussi sa dispersion, et une étiquette ne se lit que si la forme dépasse cette dispersion.

**E16-7 tranché par Raulnet le 2026-12-26** (« *la C mais pas "non déterminé" > "midrange"* ») : chaque point de courbe porte son nombre de parties et sa dispersion ; une étiquette Aggro, Late ou Contrôle ne se donne que si la forme sort de la dispersion, et le deck est sinon « Midrange ». La règle du « sort de la dispersion » ne se fixe pas d'avance : elle se décide sur la dispersion publiée des neuf listes *(proposition de Fable)*. *Réserve de Fable* : « Midrange » couvre alors deux cas, le deck réellement au milieu et la campagne trop courte ; le nombre de parties et la dispersion publiés à côté les séparent.

**E16-8 — Le dénominateur face au deck adverse.** *Recommandation de la relecture* : le pourcentage se calcule toujours contre la même ligne de base, constante d'un matchup à l'autre ; le deck adverse sert à comparer deux courbes, jamais de dénominateur. *Précision de Fable* : cette ligne est celle des règles quand elle existe, celle du corpus sinon (E16-1) ; celle du corpus est constante elle aussi, pour un corpus donné.

**Sur E16-8, Raulnet le 2026-12-26** (« *Attention: pour les Gig il y a 2 courbes différentes, La première comment les gig sont réparties ett combien de gig avant la victoire. 2 cour différente* ») : les Gigs portent deux courbes distinctes, leur répartition entre les deux joueurs, et le nombre de Gigs avant la victoire. *Lecture de Fable* : ce sont deux values nommées, chacune avec sa définition ; la répartition n'est pas une exception à une règle, c'est une value dont la référence est le total des Gigs en jeu.

**E16-8 tranché par Raulnet le 2026-12-26** (« *oui tout est obn* ») : chaque value se calcule en pourcentage de sa propre référence ; le deck adverse se lit comme une seconde courbe, calculée contre la même référence et posée à côté ; la value d'un joueur ne se divise jamais par celle de son adversaire. Les deux courbes des Gigs gardent leurs références propres.

**E16-9 — Une note par coup.** L'ADR 0908 n'écarte « une note unique pour un coup, hors contexte » que par une lecture de Fable, pas par une décision. *Recommandation* : `docs/VALUES.md` l'écrit comme une règle — aucune note de value par coup dans l'état ni dans une synthèse —, après un oui de Raulnet.

**E16-9 tranché par Raulnet le 2026-12-26** (« *Un value pour un coup n'as pas de sens et ce veras dans la moyenne, par contre les values des combos est intéressante* ») : aucune value ne se donne à un coup seul ; ce qu'un coup apporte se voit dans la moyenne. Un combo, lui, a ses values. *Remarque de Fable* : les combos se comptent par le siège en recherche d'E15 ; leurs values demandent donc cette étape, ou une définition du combo qui ne l'attende pas.

**Ajouté par Raulnet le 2026-12-26** (« *Oui la position est utile, mais aussi le tour moyen ou un combo est déclencher* ») : les values se découpent aussi par position, et un combo porte le tour moyen où il se déclenche.

**Les neuf questions sont tranchées** ([ADR 0909](../../../adr/0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md)).

### Les questions de la 0.1

La [0.1](0.1-les-documents-des-values.md) a laissé douze points « à trancher » : V1 à V3 dans [`docs/VALUES.md`](../../../VALUES.md#a-trancher), Q1 à Q9 dans [le dossier de Cyberpunk](../../../../src/Plugin/CyberpunkTCG/document/values/README.md#a-trancher). Raulnet les tranche une par une ; les deux documents se corrigent quand toutes le sont.

**V3 et Q6 tranchés par Raulnet le 2026-12-26** (« *A* ») : les Gigs entrent dans la value agrégée par une seule value, les Gigs du joueur contre ce que la règle donne à ce tour ; la répartition et la distance à la victoire restent deux courbes du détail, hors de la moyenne.

**V1 et Q2 tranchés par Raulnet le 2026-12-26** (« *Attention, la values est calculer à la fin du tours, pas au debus, Donc au debut du tour on joue un Gig, mais on peu s'enfaire voler un ou surtout en voler un à un autre. Donc oui le 0% rentre dans la moyenne* ») : une value se relève à la fin du tour, jamais au début ; un 0 % dû à une référence nulle entre dans la moyenne agrégée. *Lecture de Fable, à confirmer* : les values des deux joueurs se relèvent à la fin de chaque tour de la partie, celui de l'un comme celui de l'autre — c'est ce qui montre le Gig volé pendant le tour adverse.

**Q3 tranché par Raulnet le 2026-12-26** (« *oui la A, tour 1 du premier joueur à 3 eddies +1 vendus (dont 2 epuiser)* ») : la ligne de base des €$ compte la vente du tour même, 3 + le numéro du tour ; au tour 1 du premier joueur elle porte quatre sources de €$, dont deux épuisées. *Lecture de Fable, à confirmer* : `value_resource` mesure ce qui peut payer, donc 2 €$ à ce tour-là ; le document écrit les deux nombres, quatre sources et deux qui paient.

**Q4 tranché par Raulnet le 2026-12-26** (« *la A* ») : `value_card` compte les cartes reçues depuis le début de la partie, contre 6 + le numéro du tour ; la taille de la main est une courbe du détail, hors de la moyenne.

**Q5 tranché par Raulnet le 2026-12-26** (« *la A et 1, par contre il faut compter les bonus, on ne les veras pas au tours suivant çà feras un pique sur la courbe* ») : `value_power` prend la Power courante de toutes les Units au field, prêtes ou non, **bonus du tour compris** ; un bonus qui ne dure qu'un tour fait un pic sur la courbe, et c'est voulu. *Lecture de Fable, à confirmer* : la Power se relève donc avant que la fin du tour n'éteigne les effets « ce tour-ci », pas après ; le moment exact se fixe avec la règle de la fin du tour, dans le dossier du plugin.

**Q1 tranché par Raulnet le 2026-12-26** (« *on a garde aucune, au besoin on feara évoluer le model* ») : ni la Street Cred, ni le trash, ni les Legends ne sont des ressources avec leur value ; le modèle évoluera au besoin.

**Q8 tranché par Raulnet le 2026-12-26** (« *A, le vrai indicateur c'est value_card le deck est inutiles* ») : le deck n'a pas de value ; l'indicateur est `value_card`.

**Q9 tranché par Raulnet le 2026-12-26** (« *Oui, il compte, çà donnera un pique sur la courbe comme si un tour on gagner +€$, et inderectement la courbe power montera ou decendras pour l'adversaire car on joue plus de carte* ») : les €$ redressés en fin de tour comptent dans `value_resource` ; ils font un pic sur la courbe, et leur effet se lit ensuite sur la Power, la sienne ou celle de l'adversaire. *Lecture de Fable* : une value en explique une autre au tour suivant ; les courbes nommées se lisent ensemble, et c'est ce que le détail doit permettre.

**Q7 tranché par Raulnet le 2026-12-26** (« *A* ») : dans le bilan d'un combo, une ressource qui se renouvelle reste sur sa ligne « par tour », sans total ; le total jusqu'à la fin moyenne des parties se calcule à côté quand une campagne existe, et dépend du matchup.

**V2 tranché par Raulnet le 2026-12-26** (« *a* ») : chaque point de courbe publie son nombre de parties, l'écart entre les parties et la marge d'erreur sur la moyenne ; la seconde sert à dire si une forme sort du bruit, le premier dit si le deck est régulier.

**Les trois lectures de Fable confirmées par Raulnet le 2026-12-26** (« *Ok, on prend tes reco* ») : le moteur relève les values des deux joueurs à la fin de chaque tour de la partie, et la courbe agrégée se trace sur les points pris à la fin de son propre tour ; la ligne de base des €$ au tour 1 du premier joueur vaut 2, ce qui peut payer, le document écrivant aussi les quatre sources ; la Power se relève après les effets de fin de tour et avant que les bonus du tour s'éteignent.

**Q5 corrigé par Raulnet le 2026-12-26** (« *c'est une erreur le power est une "sum" et il ne faut compter que les carte ready* », puis « *la A et oui le premier tour du premier jouer c'est 2 €$* ») : `value_power` additionne la Power des Units qui ont pu attaquer pendant le tour, qu'elles l'aient fait ou non ; ce n'est pas une photo de fin de tour. La ligne de base des €$ au tour 1 du premier joueur vaut bien 2.

**Précisé par Raulnet le 2026-12-26** (« *pour la c'est les units + les gears + les powers* ») : la Power additionnée est celle des Units, de leurs Gears et des bonus de Power.

**Exemples donnés par Raulnet le 2026-12-26** (« *Pour les power tu as 2 exemple: "Dexter Deshawn off the grid" et "Wakako OKADA" 2 legend* ») : deux Legends dont l'appel donne +2 de Power à une Unit amie, ou −2 à une Unit adverse, ce tour-ci ; elles sont déroulées dans le dossier du plugin.

**Les douze points de la 0.1 sont tranchés** ([ADR 0910](../../../adr/0910-les-values-de-cyberpunk-se-relevent-a-la-fin-du-tour-quatre-entrent-dans-la-courbe-agregee.md)) ; les deux documents sont corrigés sur ces réponses.

**Décidé par Raulnet le 2026-12-26, à la review de la 1.1** (« *Important on a plus besoin de garder E14 à l'octet ici on rajoute les "VALUES" donc on le fait évoluer. la verification à l'octet c'état pour la migration, maintenant les campgane de simulation vont fournir en pluis les "VALUES"* ») : la synthèse d'E14 n'a plus à rester identique à l'octet ; elle évolue pour porter les values (ADR 0910, point 13).

**Tranché par Raulnet le 2026-12-26, à la review de la 2.1** (ADR 0910, points 15 et 16) : une Unit que rien n'empêche d'attaquer compte même sans cible (fiche 2.3) ; une Unit qui attaque plusieurs fois dans le tour compte une fois, pour le moment — « *certaine carte pourrais avoir une value dédier ?* », à reprendre plus tard.

**Tranché par Raulnet le 2026-12-26, à la review de la 2.3** (ADR 0910, point 18 ; ADR 0911) : un bonus systémique compte dans la Power (Saburo), un bonus que la carte peut avoir ou non selon ce qu'elle combat ne compte pas (Meredith Stout) ; le contenu servi reste en `1.7`.

**Tranché par Raulnet le 2026-12-26, à la review de la 3.2** (ADR 0910, points 20 à 25) : le bonus de Goro suit sa condition même après son attaque ; la marge compte les graines ; chaque campagne pèse pareil dans le pool ; chaque partie se situe contre la référence de sa position ; une référence presque nulle attend les chiffres de l'étude ; « tous les matchs » compte toutes les variantes. La formule de la marge de la value agrégée (moyenne des quatre marges, un plafond) reste celle de l'agent, non discutée.

**Tranché par Raulnet le 2026-12-26, après l'étude** (ADR 0910, points 26 à 29) : Goro garde son +5 quand une Legend part et que les autres restent face visible ; le 0 % de Power reste dans la moyenne ; la moyenne se fait sur le pool de decks d'un scénario de campagne ; dans « un deck contre X decks », le pool est le deck et ses X adversaires (fiche 5.3).

## Hors périmètre

Comparer deux façons de jouer le même coup : c'est le siège en recherche d'E15, et sous `baseline` une value décrit `baseline`. Les plans de jeu (E18, ADR 0926) et le coach (E10). Les poids mesurés des values : la moyenne reste à poids égal. Riftbound, en pause, et One Piece : chacun aura son dossier `values/` par une étape de son chantier.

**L'étiquette, tranchée par Raulnet le 2026-12-26** (ADR 0910, points 31 et 32) : elle n'est pas définie pour le moment, un deck reste « non déterminé », et elle fera l'objet d'une fiche dédiée quand on saura lire les KPI et les values. Rien n'est à coder : l'écran ne nomme aucun comportement, et la règle de `ShapeRule` reste une proposition de l'étude que rien n'adopte. Deux pistes sont gardées pour cette fiche : lire la forme contre le pool du scénario, et une étiquette par liste avec le détail par position.
