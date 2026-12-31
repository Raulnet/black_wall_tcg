# Cyberpunk TCG — feuille de route

**Chantier :** `cyberpunk` · **Statut :** écrite le 2026-12-08, E0 → E6 fermées, E7 à une task de sa fermeture, E8 fermée le 2026-12-13, E9 en cours (paliers A et B cadrés), E10 décrite et non cadrée, E11 fermée le 2026-12-23, E12 fermée le 2026-12-24, E13 fermée le 2026-12-23, E17 cadrée le 2026-12-27, E18 cadrée le 2026-12-28 et reprise le 2026-12-30, E19 et E20 décrites le 2026-12-27 et non cadrées, E19 à cadrer avant E10, E21 décrite le 2026-12-30 et non cadrée
([ADR 0661](../../adr/0661-cyberpunk-et-one-piece-recoivent-une-ia-cyberpunk-commence-par-son-moteur-et-le-demarrage-d-une-partie.md)) ·
**Source :** demande Raulnet du 2026-12-08 (« *il va donc falloir prévoir une IA aussi pour cyberpunk et OnePiece* »,
« *en premier il faut le moteur et démarer une partie* »), [`.agent/plugin.md`](../../../.agent/plugin.md)

Ce fichier est la **feuille de route de Cyberpunk TCG**, distincte de `.agent/roadmap.md` (Riftbound et son IA) et de
celle de [One Piece](../one-piece/ROADMAP.md). Jusqu'ici le chantier n'en avait pas : ses huit étapes se sont ouvertes
une à une, sur demande. Elle suit [`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md) — chaque étape est cadrée en
tasks avec Raulnet **au moment de la démarrer**, jamais avant.

<a id="principe"></a>
## Le principe : une échelle, et chaque barreau est un état livrable

| Étape | Nom | Ce que le plugin sait faire à la sortie | État |
|---|---|---|---|
| **E0** | [Règlement](E0-reglement/README.md) | citer une règle par numéro, en base et par `/rules`, et lire la FAQ officielle par carte | fermée (7/7) |
| **E1** | [Corpus](E1-corpus/README.md) | lister, filtrer et afficher ses cartes, une ligne par impression | fermée (6/6) |
| **E2** | [Compilateur](E2-compilateur/README.md) | compiler le texte anglais de chaque carte en CardAst, sa couverture suivie par Set | fermée (17/17) |
| **E3** | [Plateau](E3-plateau/README.md) — la liste des gestes | donner au designer les gestes du plateau à animer ; **aucun plateau n'est monté** | fermée (1/1) |
| **E4** | [Construction de deck](E4-construction-de-deck/README.md) | construire ou importer un deck et le dire légal | fermée (18/18) |
| **E5** | [Analyse de deck](E5-analyse-de-deck/README.md) | mesurer un deck et le situer dans la ligne de base du corpus | fermée (28/28) |
| **E6** | [Design de l'analyse](E6-design-de-l-analyse/README.md) | montrer l'analyse sur la fiche du deck et dans le tiroir du constructeur | fermée (12/12) |
| **E7** | [Vues des interactions](E7-vues-des-interactions/README.md) | lire les interactions d'un deck en liste, en matrice et en Sankey | 7/8, reste la 5.3 |
| **E8** | [**Moteur**](E8-moteur/README.md) | **démarrer une partie**, puis la jouer CPU contre CPU jusqu'à la victoire | **palier A cadré le 2026-12-08** (quinze fiches — ADR 0662 à 0668), **palier B le 2026-12-09** (treize fiches — ADR 0688 à 0693), **palier C le 2026-12-10** (vingt fiches — ADR 0697 à 0699) ; **fermée le 2026-12-13**, 58 fiches sur 58 |
| **E9** | [Plateau](E9-plateau/README.md) | jouer une partie humain contre CPU dans le navigateur | paliers A et B cadrés le 2026-12-13 (cinq et seize fiches — ADR 0708, 0725, 0726), palier C à cadrer |
| **E10** | [IA](#e10) | décider par la chaîne à quatre étages du plugin, écrite en Rust (ADR 0890), en lisant le playbook | non cadrée ; se cadre après E17 à E19 (ADR 0926) |
| **E11** | [Moteur Rust](E11-moteur-rust/README.md) | réécrire le moteur en Rust, action par action, chaque action identique à l'octet au PHP | cadrée le 2026-12-14 (ADR 0812 à 0818) ; **fermée le 2026-12-23**, 48 fiches sur 48 |
| **E12** | [Comparaison et retrait du PHP](E12-retrait-du-moteur-php/README.md) | valider le Rust par quatre critères cumulés, y jouer le plateau, puis supprimer le moteur PHP | fermée le 2026-12-24 (vingt-huit fiches — ADR 0898, ADR 0903), 28/28 : le moteur PHP est supprimé, le Rust fait foi |
| **E13** | [Vitesse du moteur Rust](E13-vitesse-du-moteur-rust/README.md) | jouer ses simulations aussi vite que son profil le permet, et dire au jeu suivant comment migrer | cadrée le 2026-12-23 (treize fiches — ADR 0891, 0892, 0893, 0894, 0895) ; **fermée le 2026-12-23**, 13 fiches sur 13 |
| **E14** | [Simulations](E14-simulations/README.md) | décrire une campagne par une configuration, la jouer sur le Rust et comparer ses synthèses | fermée le 2026-12-25 (vingt fiches — ADR 0897, ADR 0900, ADR 0903, ADR 0905, ADR 0906, ADR 0907), 20/20 : une campagne se décrit, se joue sur le Rust et se compare ; la première étude est publiée ; la 5.3, ajoutée le 2026-12-27, montre la progression d'une campagne |
| **E15** | [Siège MCTS](E15-siege-mcts/README.md) | décider par une recherche MCTS sans plan, et compter les combos qu'elle joue | douze tasks livrées le 2026-12-27 (ADR 0896, ADR 0897, ADR 0912) ; l'étude des trois scénarios reste à jouer (ADR 0922) |
| **E16** | [Values](E16-values/README.md) | déclarer les values d'un deck, les mesurer contre les règles et contre l'adversaire, et lire le comportement du deck sur leur courbe | cadrée le 2026-12-25 et le 2026-12-26 (treize fiches — ADR 0908, ADR 0909, ADR 0910, ADR 0911), 13/13 |
| **E17** | [Playbook](E17-playbook/README.md) | écrire le livre d'un deck : ses plays, tirés des combos que les campagnes découvrent, avec leur ligne, leurs dérives et leur poids par matchup | cadrée le 2026-12-27 (vingt-deux fiches, dont 1.5, 2.9, 2.2, 2.4 et 2.10 livrées le 2026-12-29, 4.3, 3.1, 3.2, 3.3, 4.1, 4.2 et 5.1 le 2026-12-30, le premier livre étant un essai — ADR 0923, ADR 0926, ADR 0927, ADR 0928, ADR 0929, ADR 0933, ADR 0934, ADR 0936, ADR 0939, ADR 0945, ADR 0946, ADR 0952), 22/22 |
| **E18** | [Plans de jeu et mulligan](E18-plans-de-jeu-et-mulligan/README.md) | donner à un deck ses plans de jeu, des suites de plays dans le temps, et répondre pour toute main de départ s'il faut la garder | cadrée le 2026-12-28, reprise le 2026-12-30 (dix-neuf fiches — ADR 0924, ADR 0925, ADR 0930, ADR 0963, ADR 0964, ADR 0965, ADR 0966, ADR 0967, ADR 0968, ADR 0969, ADR 0970, ADR 0971, ADR 0972, ADR 0973, ADR 0974, ADR 0975, ADR 0976, ADR 0977), 13/19 |
| **E19** | [Siège à plan](#e19) | faire jouer son livre à un siège, mulligan compris, et le mesurer contre la recherche | décrite le 2026-12-27 (ADR 0926), non cadrée |
| **E20** | [Boucle de découverte](#e20) | rejouer découverte et livres jusqu'à ce que plus rien ne bouge | décrite le 2026-12-27 (ADR 0926), non cadrée |
| **E21** | [Découverte des KPI](#e21) | trouver seul des KPI que personne n'a définis, les garder en base et les lister, pour qu'ils soient ensuite définis à la main | décrite le 2026-12-30 (ADR 0955), non cadrée |

**L'ordre est celui de Raulnet** (2026-12-08) : le moteur d'abord, et dans le moteur, le démarrage d'une partie
d'abord. L'IA est le but ; elle est la dernière parce qu'elle décide dans une partie que le moteur doit savoir jouer.

**L'ordre de ce qui reste n'est pas celui des numéros** ([ADR 0926](../../adr/0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md)) : E17, E18, E19, puis E10 ; E20 ferme la boucle
et peut se cadrer avant ou après E10. Le plan de jeu et le playbook sont ce que la recherche d'E15 devait découvrir, et
c'est dans Cyberpunk qu'ils se construisent ([ADR 0923](../../adr/0923-riftbound-est-un-prototype-cyberpunk-recoit-le-plan-de-jeu-et-le-playbook-que-la-recherche-decouvre.md)).

<a id="etapes"></a>
## Les étapes à venir

### E8 — Moteur (palier A cadré)

- **Objectif** : une partie de Cyberpunk TCG à deux joueurs se démarre sur deux listes de decks importées, puis se
  joue CPU contre CPU de la mise en place à la victoire, avec un état sérialisé et versionné.
- **Critère de sortie** : `cyberpunk:game:init` et `cyberpunk:game:measure` existent ; la mesure CPU contre CPU est
  reproductible par graine, jets de dés compris ; `MechanicsBacklogInterface` publie ce que le moteur ne sait pas
  faire, par Set ; le comportement par défaut du plugin est un aveu nommé (une politique simple), jamais un seuil
  choisi.
- **Trois paliers, chacun un état utile seul** :

  | Palier | Ce qu'il livre | Chapitres du règlement |
  |---|---|---|
  | **A — démarrer une partie** | le vocabulaire et le contrat d'état ; la mise en place jouée sur deux des huit listes de `Resources/Decks/` : qui commence, les decks mélangés, les trois Legends face cachée, les six dés au Fixer, la main de départ et son mulligan ; `cyberpunk:game:init` rend cet état | `05`, `06`, `07` |
  | **B — jouer sans effet de carte** | le tour et ses deux phases, les actions de la phase principale, l'attaque et ses étapes, la victoire et la défaite, le traitement des règles ; une partie entière se termine | `01`, `08`, `09` |
  | **C — les effets** | l'exécuteur d'effets nourri par le CardAst, les effets déclenchés, activés, persistants et de remplacement, les mots-clefs ; le backlog des mécaniques publié | `10`, `11` |

- **Précédents à relire** : les tasks 01 → 09 de Riftbound et l'étape
  [E5 de One Piece](../one-piece/E5-moteur/README.md), pour leur **ordre** (vocabulaire et état, mise en place, tour,
  ressource, combat, effets, traitement des règles, décisions, projection). Aucune de leurs classes n'est reprise
  ([ADR 0064](../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
- **Ce que le palier A ne demande pas** : ni compilateur (une carte y est un identifiant dans une zone), ni combat, ni
  politique au-delà de deux décisions de mise en place — choisir de commencer ou non, et garder ou non sa main.
- **Hors périmètre** : le match en plusieurs manches et le side deck ; tout format à plus de deux joueurs ; l'écran
  (E9).

### E9 — Plateau (palier A cadré)

- **Objectif** : un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session du Core.
- **Critère de sortie** : une `VALIDATION.md` du chantier cochée par Raulnet ; `make js-e2e-full` vert.
- **Ses tests, dès la première task** ([ADR 0665](../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) : une cible e2e propre à Cyberpunk, à
  plusieurs workers ; une seule partie jouée en entier ; tout autre scénario part d'un point d'une partie de fixture,
  que le moteur (E8) a déjà enregistrée.
- **Le design existe** : le plateau (thème Night City), ses zones, la liste des gestes et leurs animations sont
  déposés — voir [§ Le design](#design). L'étape n'attend que le moteur.
- **Contrainte héritée** : le JS rend et envoie, il ne décide rien ; l'état vient du contrat d'attente et d'actions
  légales que le moteur sert, et une animation illustre un pas que le moteur a validé.

<a id="e10"></a>
### E10 — IA (non cadrée, après E17 à E19)

- **Objectif** : un siège CPU de Cyberpunk TCG décide par une chaîne à quatre étages
  ([ADR 0163](../../adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md)) qui est celle de son
  plugin, écrite directement en Rust ([ADR 0890](../../adr/0890-la-chaine-de-decision-vit-dans-chaque-plugin-et-migre-en-rust-cyberpunk-d-abord.md)),
  et qui lit le playbook de son deck.
- **Critère de sortie** : `PlayGameInterface` et `AnalyseGameInterface` implémentées ; un profil d'IA importé avec sa
  provenance ; la chaîne bat ou égale la politique d'aveu sur une paire de decks, écart publié. Son cadrage dit contre
  quels autres sièges elle se publie : le siège à plan d'E19 et `mcts`.
- **Ce qu'elle attend** : le playbook (E17), les plans de jeu et la réponse au mulligan (E18), le siège à plan (E19).
  Le moteur Rust fait foi depuis E12 : la chaîne n'a pas de version PHP. Ces trois étapes ont un numéro supérieur au
  sien : ce qu'elle attend d'elles s'écrit dans la prose de son README, pas dans l'en-tête de ses tasks ([ADR 0926](../../adr/0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md)).
- **Ce que son cadrage doit placer**, que d'autres fiches lui renvoient et que cette section ne portait pas : la
  croyance sur l'adversaire (la recherche tire aujourd'hui ce qui est caché sans rien inférer), les positions de
  référence (un bon coup déclaré, un accord mesuré), le coach et son vocabulaire, que les values d'E16 préparent.
- **Ce qu'elle ne porte plus** : le plan de jeu et le playbook, qui ont leurs étapes.

<a id="e17"></a>
### E17 — Playbook (cadrée le 2026-12-27)

- **Objectif** : chaque liste de Cyberpunk TCG a un playbook suivi : ses plays, tirés des combos que des campagnes jouées par `mcts` découvrent, chacun avec sa ligne, ses dérives, ce qui l'interrompt, sa provenance et son poids par adversaire et par position.
- **Critère de sortie** : un play et un playbook ont chacun un schéma versionné ; une chaîne est une suite de cartes qui ont réellement agi l'une sur l'autre, et une campagne en relève les liens ; une campagne relève, pour un début, s'il a tenu sa ligne, dérivé ou été interrompu, et ce que l'adversaire a joué avant ; le nombre de combos gardées est un réglage ; une campagne ne garde que ses combos les plus fortes, par siège et par position, aucune sans value, et leurs résultats s'indexent par combo ; la commande qui lance une campagne affiche la mémoire qu'elle a prise ; une campagne écrit toujours la ligne des plays qu'on lui nomme ; la bibliothèque et les playbooks se dérivent des campagnes stockées par une commande, s'écrivent dans des fichiers suivis avec leur empreinte, et ont leur garde ; un play écarté le reste d'une dérivation à l'autre ; le livre se lit par l'API, un play à travers les decks qui ont ses cartes ; le premier livre des dix listes est publié depuis les campagnes d'E17.
- **Ce qu'elle attend** : les combos comptées (E15) ; ses propres campagnes, jouées par `mcts`, que Raulnet lance. Elle n'attend pas l'étude du siège MCTS d'E15.
- **Ses décisions** : [ADR 0927](../../adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) — un play qui change en route est un DRIFT, interrompu sans chemin valide un BREAK ; [ADR 0928](../../adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) — la ligne d'un play est la suite qui creuse le plus de value, il vit dans une bibliothèque et se pèse par matchup ; [ADR 0929](../../adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) — deux plays de même première carte sont des DRIFT mutuels, un DRIFT peut être choisi ; [ADR 0945](../../adr/0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md) — un counter stoppe ou réduit un KPI de l'adversaire, un play relatif reste hors du livre.
- **Précédent relu** : le Play et le playbook de Riftbound, pour leur logique. Aucune de ses classes ni de ses colonnes n'est reprise
  ([ADR 0064](../../adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).
- **Ce qu'elle laisse derrière elle** : le retour après un BREAK et les conditions d'un play, pour E18 ; la mémoire du play décidé, pour E19 ; la table en base et l'écran du livre.

<a id="e18"></a>
### E18 — Plans de jeu et mulligan (cadrée le 2026-12-28, reprise le 2026-12-30)

- **Objectif** : un deck de Cyberpunk TCG a des plans de jeu, chacun une suite de plays dans le temps découverte dans le parcours des parties, par adversaire et par position, et son playbook dit pour toute main de départ s'il faut la garder ou la changer, et ce qui a suivi un BREAK.
- **Critère de sortie** : une campagne relève le parcours des plays qu'on lui nomme et ce qui suit un BREAK ; un plan de jeu et le poids des cartes en main ont leur contrat dans le playbook, à une version de plus ; les plans d'un deck, plan généraliste compris, se dérivent des campagnes stockées ; chaque carte a son poids en main et ses trois faits ; la valeur d'une main, celle d'une repioche et les chances d'une main ultime et d'une main fonctionnelle se calculent ; une commande dit ce que le livre répond pour une main, main partielle comprise ; la réponse calculée est publiée à côté de l'écart mesuré entre garder et changer ; les plans et les réponses des dix listes sont publiés depuis la série d'E17 rejouée, chaque nombre avec son échantillon.
- **Ce qu'elle attend** : le playbook (E17), dont elle étend le livre et rejoue la série.
- **Ses décisions** : [ADR 0924](../../adr/0924-un-plan-de-jeu-decouvert-par-simulation-vaut-par-sa-decouverte-et-un-deck-en-a-un-par-archetype-adverse-et-par-main-de-depart.md), [ADR 0925](../../adr/0925-la-decouverte-produit-aussi-les-mains-de-depart-et-le-mulligan-se-decide-par-la-chance-d-une-main-meilleure.md), et [ADR 0930](../../adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md) — un plan est une suite de plays dans le temps, découverte par le parcours des parties ; le mulligan se calcule des poids des cartes ; ce qui suit un BREAK se relève ; [ADR 0963](../../adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md) — les plays sont indexés par leurs cartes, le parcours relève tous les plays, counters compris, et un plan hors de portée ou BREAK est une croyance de plan, calculée.
- **Ce qu'elle laisse derrière elle** : le choix d'un plan en partie, la réponse au mulligan jouée, le DRIFT choisi et le retour après un BREAK, pour le siège d'E19 ; le frein à l'oscillation de l'ADR 0886, à poser à son cadrage.
- **Hors périmètre** : l'étiquette d'un deck ; l'adversaire se lit par sa signature de domaines. Toute série longue.

<a id="e19"></a>
### E19 — Siège à plan (décrite, non cadrée)

- **Objectif** : un siège de Cyberpunk TCG joue son livre — il répond au mulligan, puis appelle les coups du plan que
  sa main ouvre —, se choisit dans une campagne et à la création d'une partie, et se mesure contre la recherche.
- **Critère de sortie proposé** : un comportement nommé de plus, écrit en Rust, déterministe par sa graine ; ce qu'il
  fait quand son livre ne dit rien est un aveu nommé, lu au journal ; les trois scénarios de
  l'[ADR 0706](../../adr/0706-une-analyse-par-recherche-compare-plusieurs-scenarios-d-une-meme-partie.md) sont joués
  avec lui à la place de `baseline`, et l'écart entre deux scénarios a une mesure définie et publiée.
- **Ce qu'elle attend** : le playbook (E17), les plans et la réponse au mulligan (E18).
- **Ce que le siège décide en partie** : il retient le play décidé (ADR 0928) et peut choisir de dériver quand le contexte ouvre une meilleure value ([ADR 0929](../../adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md)).
- **⚖️ qui y tombent** : le repli d'un siège hors de son livre ; la mesure exacte de l'écart entre deux scénarios ; le
  volume de l'étude.

<a id="e20"></a>
### E20 — Boucle de découverte (décrite, non cadrée)

- **Objectif** : la découverte et les livres se rejouent jusqu'à ce que plus rien ne bouge
  ([ADR 0887](../../adr/0887-la-circularite-arrete-la-simulation-et-la-recherche-sans-plan-la-confirme.md)) : les
  campagnes jouent, les playbooks se dérivent, et l'on recommence tant qu'un playbook change.
- **Critère de sortie proposé** : une itération se lance et se reprend ; l'arrêt se teste à l'octet, par l'empreinte des
  playbooks ; le nombre maximal d'itérations est publié avec le résultat ; le « What if » de
  l'[ADR 0705](../../adr/0705-la-recherche-par-arbre-sert-aussi-le-what-if-et-l-analyse-brute-d-un-deck.md) rejoue une
  partie par la recherche et la compare à celle que le plan a jouée.
- **Ce qu'elle attend** : le siège à plan (E19). Elle ne dépend pas d'E10.
- **⚖️ qui y tombent** : le nombre d'itérations et le volume de chacune, que Raulnet lance.

<a id="e21"></a>
### E21 — Découverte des KPI (décrite, non cadrée)

- **Objectif** : le système trouve de lui-même des KPI que personne n'a définis et que rien ne mesure ; chacun est
  stocké en base avec son analyse et son index, sous un nom par défaut, et listé dans une vue, puis défini à la main par
  une étude, une task et un ADR
  ([ADR 0955](../../adr/0955-un-kpi-se-decouvre-par-le-moteur-se-stocke-en-base-sous-un-nom-par-defaut-puis-se-definit-par-une-etude-une-task-et-un-adr.md)).
- **Critère de sortie proposé** : une campagne remonte ses KPI candidats, chacun avec de quoi le refaire ; le même
  candidat retrouvé par une autre campagne retombe sur la même ligne ; une vue les liste, sous `/games` ou sous les
  simulations ; un KPI intégré ne remonte plus comme nouveau ; le nombre d'Units ou les vols possibles (ADR 0952), que
  l'on connaît déjà, sont retrouvés sans être demandés, ce qui prouve que l'écoute entend.
- **Ce qu'elle attend** : le siège `mcts` (E15) et les relevés d'E17, livrés. Elle ne dépend ni d'E19 ni d'E10.
- **Sa méthode n'est pas décidée** : [l'étude](../../etude/notes/2026-12-30-la-decouverte-des-kpi.md) en propose une,
  l'écoute des préférences de la recherche sur des capteurs tirés de l'état, à trancher au cadrage.
- **⚖️ qui y tombent** : la méthode et [les questions ouvertes de l'étude](../../etude/notes/2026-12-30-la-decouverte-des-kpi.md#questions) ;
  la clef qui fait qu'un KPI est le même d'une campagne à l'autre ; la table, au plugin ou au Core ; le partage avec
  E20, qui mesure le tempo (ADR 0954) ; le budget de tirages et le volume des campagnes, que Raulnet lance.

<a id="sans-etape"></a>
### Ce qui n'a pas d'étape

Nommé pour ne pas être perdu ([ADR 0926](../../adr/0926-le-raccord-entre-la-recherche-et-le-playbook-recoit-ses-etapes-dans-la-feuille-de-route-de-cyberpunk-cadrees-avant-e10.md)) ; chacun se place à un cadrage, ou reçoit sa fiche :

- **l'étiquette d'un deck** — un deck reste « non déterminé », une fiche dédiée est à venir (ADR 0910, point 31) ;
- **la mémoire du siège** — ce qu'il a vu puis ne voit plus (ADR 0913, point 1) ;
- **une recherche notée par les values** — une variante à comparer à la recherche notée par la fin de partie (ADR 0912) ;
- **la courbe de values d'une combo**.

<a id="design"></a>

### E11 — Moteur Rust (fermée le 2026-12-23)

- **Objectif** : le moteur de Cyberpunk TCG est réécrit en Rust, action par action dans l'ordre d'une partie, chaque action prouvée identique à l'octet au moteur PHP, jusqu'à jouer une partie entière CPU contre CPU sans PHP.
- **Critère de sortie** : le registre de parité ne porte plus aucune ligne « non migré » ; les 81 parties de référence jouées entièrement en Rust sont identiques à l'octet à celles du PHP ; la vitesse du Rust est publiée contre celle du PHP ; le moteur PHP n'a pas bougé et reste celui des parties.
- **Ce qu'elle attend** : le moteur PHP fermé (E8) et le palier B du plateau (E9), dans l'ordre de l'ADR 0725.
- **Ses décisions** : ADR 0700, 0709, 0725, 0812 à 0818, 0888, 0889.
- **Son résultat** : [les 81 parties à l'octet, et ce qui n'est pas prouvé](E11-moteur-rust/README.md#resultat).

### E12 — Retrait du moteur PHP (cadrée le 2026-12-23)

- **Objectif** : le moteur Rust de Cyberpunk TCG est validé contre le moteur PHP, le plateau et les sessions jouent sur lui, puis le moteur PHP est supprimé et le Rust fait foi.
- **Critère de sortie** : les quatre critères de l'ADR 0814 sont tenus ensemble — les 81 parties à l'octet, 1 620 parties sur d'autres graines, tous les scénarios des tests du moteur rejoués contre le Rust, le plateau joué sur le Rust ; le gel est posé ; `src/Plugin/CyberpunkTCG/Game/` n'existe plus et rien ne l'importe ; le Rust écrit `measure.md` ; le service ne répond plus « non migré » ; le contrat HTTP est en `1.1`.
- **Ce qu'elle attend** : rien — E13 est fermée. Ses quatre ⚖️ d'inventaire sont confirmés ([la liste](E12-retrait-du-moteur-php/README.md#e12-a)).
- **Ses décisions** : [ADR 0898](../../adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md), ADR 0814, 0709, 0725, 0894.
- **Ce qu'elle laisse derrière elle** : le Rust fait foi ; une fiche à part pour le vol d'un Gig par un effet ; puis E14 et E15 (ADR 0897).

### E13 — Vitesse du moteur Rust (fermée le 2026-12-23)

- **Objectif** : le moteur Rust de Cyberpunk TCG joue ses simulations aussi vite que son profil le permet, chaque gain mesuré et gardé par les 81 parties à l'octet, et ce que la migration a appris est écrit pour le jeu suivant.
- **Critère de sortie** : le profil d'une partie est publié ; chaque optimisation porte sa mesure avant et après ; le débit des simulations est publié pour le moteur seul et pour le jeu en parallèle, contre le PHP ; les 81 parties restent identiques à l'octet ; le guide de migration d'un moteur en Rust existe et ne nomme Cyberpunk que comme exemple.
- **Ce qu'elle attend** : le moteur Rust fermé (E11). Elle ne dépend ni d'E12 ni d'E10, et ne touche pas au plateau ([ADR 0891](../../adr/0891-la-migration-rust-de-cyberpunk-sert-de-reference-aux-autres-jeux-sa-vitesse-recoit-une-etape.md)).
- **Son résultat** : [de 22,3 à 1,96 ms par partie, 3 300 parties par seconde sur seize fils, le guide de migration](E13-vitesse-du-moteur-rust/README.md#resultat).

### E14 — Simulations (cadrée le 2026-12-24, fermée le 2026-12-25)

- **Objectif** : une campagne de simulations de Cyberpunk TCG se décrit par une configuration, se joue sur le moteur Rust, et rend une synthèse que l'on compare à celle d'une autre campagne, pour découvrir comment un deck doit se jouer selon son adversaire, sa position et sa main de départ.
- **Critère de sortie** : une campagne décrite en JSON se lance par une commande et depuis l'admin ; sa synthèse est en base avec sa configuration et sa graine, et se rejoue à l'identique ; elle se lit par adversaire, par position et par main de départ ; deux synthèses se comparent à l'écran ; une graine se joue en huit variantes ; le nombre de fils ne dépasse pas le plafond de la machine ; rien de ce qui est propre à Cyberpunk n'est dans le Core ni dans `native/core`.
- **Ce qu'elle attend** : le retrait du moteur PHP (E12) — son hasard par source réécrit une fois les parties de référence, ce qui ne se fait que quand le Rust est seul à faire foi ([ADR 0900](../../adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md)).
- **Ce qu'elle laisse derrière elle** : le siège MCTS et les combos, proposés comme E15 ([la proposition](E14-simulations/README.md#e15), [ADR 0896](../../adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md)).

### E15 — Siège MCTS (douze tasks livrées le 2026-12-27, l'étude à jouer)

- **Objectif** : un siège de Cyberpunk TCG décide par une recherche MCTS sans plan, déterministe par sa graine, se choisit dans une campagne et à la création d'une partie, et les suites de coups qu'il joue se comptent en combos par adversaire et par position.
- **Critère de sortie** : le comportement `mcts` se choisit dans une configuration et à la création d'une partie ; la recherche ne lit que ce que la vue de son siège permet, prouvé ; la même graine rend la même partie ; la synthèse porte les comptes de la recherche et les combos ; payer ou non un effet optionnel se compare ; un humain joue contre lui au plateau, son délai mesuré ; les trois scénarios sont publiés.
- **Ce qu'elle attend** : E14 et E16, fermées. Ses trois décisions de cadrage sont dans l'[ADR 0912](../../adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md).
- **Ce qu'elle laisse derrière elle** : les combos, que le playbook d'E17 reçoit, et le MCTS guidé par un plan, qui attend les plans d'E18.

### E16 — Values (cadrée le 2026-12-25)

- **Objectif** : les values d'un deck de Cyberpunk TCG se déclarent, se mesurent tour par tour contre la ligne de base des règles et contre le deck adverse, et se lisent d'abord en une courbe agrégée qui dit le comportement du deck, puis value par value ; la théorie est écrite pour tout jeu, et l'analyse se refait seule quand le règlement ou le corpus change.
- **Critère de sortie** : `docs/VALUES.md` porte la théorie et le contrat sans nommer un jeu ; le dossier `values/` de Cyberpunk déclare ses ressources et ses values, chaque défaut avec sa règle ; les cartes qui modulent une règle sont dérivées du CardAst dans un rapport suivi et gardé ; une règle renumérotée ou réécrite est signalée ; une campagne relève les values des deux sièges tour par tour ; la courbe agrégée des neuf listes est publiée, chaque point avec son échantillon.
- **Ce qu'elle attend** : E14, fermée — la campagne, sa synthèse et son étude.
- **Ce qu'elle laisse derrière elle** : la mesure dont le siège en recherche d'E15 a besoin pour comparer deux façons de jouer, et le vocabulaire du coach (E10) ; les plans de jeu sont à E18. Le numéro E15 reste au siège MCTS et aux combos.

## Le design : le plateau Night City et ses animations, déposés avant le moteur

Raulnet a fait préparer le plateau de Cyberpunk TCG (2026-12-02 → 2026-12-05, déposé dans `.local/design/cyberpunk/`,
hors dépôt comme Neon Rift et Ink Panel). **Rien n'en est câblé** : il a été écrit sans moteur, depuis le règlement et
le texte des cartes.

| Fichier | Ce qu'il porte |
|---|---|
| `cp-board-kit.html`, `theme-cp-night.css` | l'épreuve du plateau, thème **Night City**, et sa feuille |
| `cp-board-kit-2077.html`, `theme-cp-2077.css` | la même épreuve dans un second thème, *Neo-militarism 2077* |
| `cp-board-zones.md` | les neuf zones d'un joueur, leur visibilité, les états d'une carte, des Legends, des dés, la mise en place |
| `cp-board-actions-animations.md` | la liste des gestes à animer, chacun avec sa règle ou sa carte, sa priorité et sa visibilité ; les effets composés carte par carte |
| `getdesign-cyberpunk-animations.md` | le guide d'animation : vingt-cinq primitives, les séquences de la boucle de base, l'interruption, le câblage |
| `cp-anim-kit.html`, `cp-anim.css`, `cp-anim.js`, `cp-play.js` | l'épreuve des animations, la couche, un pilote de **référence** et le menu d'actions avec le glisser-déposer |

La liste des gestes est aussi dans le dépôt, livrée par [E3](E3-plateau/README.md)
([ADR 0517](../../adr/0517-la-liste-des-actions-du-plateau-cyberpunk-a-animer-s-ecrit-pour-le-designer.md)). Le reste
entre dans le dépôt avec le plateau, à l'étape E9.

Ce que ce design demande aux étapes d'avant le plateau, à reprendre à leur cadrage :

- **E8, palier A** — `cp-board-zones.md` est la liste des zones et des états que l'état d'une partie doit porter : la
  visibilité de chaque zone, l'**ordre de gauche à droite** des Legends, une Legend face cachée que son joueur
  connaît, l'empilement des dés au Fixer, le dé dans la couleur de son propriétaire même volé.
- **E8, paliers B et C** — le guide pose que le moteur valide un pas et que le front le rejoue : le moteur doit donc
  servir **la suite des pas** d'une action et l'offre d'actions **par carte**, que le menu d'actions lit. La section
  des demandes faites au joueur est la cible de design des attentes ; leurs noms se tranchent dans le plugin.
- **E9** — les hypothèses que le guide laisse ouvertes (glisser-déposer au-delà de la main, file d'effets à deux
  joueurs, sélecteur de valeur d'un dé) et le choix entre les deux thèmes se tranchent au cadrage du plateau.

<a id="ce-que-le-jeu-demande"></a>
## Ce que ce jeu demande à un moteur

Chaque point cite la règle qui le fonde, dans `src/Plugin/CyberpunkTCG/document/RULE_Cyberpunk_TCG_EN_2026.md`
(révision « NOV 17, 2026 ») ; ce qui n'est pas cité ici se lit au cadrage de E8, pas avant.

- **Deux joueurs, et la partie se vérifie elle-même** : une partie a deux joueurs (`1.4`), le jeu contrôle son état en
  continu (`1.8`) et une règle peut interrompre une action ou un effet en cours (`1.9`).
- **On gagne par les dés** : sept Gigs ou plus dans sa zone au **début** de son tour (`1.10`), vérifiés avant la
  première étape de la phase de départ (`1.10.1`) ; en prolongation, à tout moment (`1.11`). On perd en devant piocher
  dans un deck vide (`1.14`). Deux victoires ou deux défaites simultanées font une égalité (`1.13.1`, `1.17.1`).
- **Les dés sont des pièces de jeu, avec une valeur** : un Gig est un dé (`6.1`) dont la valeur est sa face du dessus
  (`6.3`) ; elle se règle ou se fixe (`6.4`, `6.5`). Un jet est un tirage (`6.2`) : c'est un hasard **en cours de
  partie**, que l'état doit pouvoir rejouer.
- **Un deck à deux parts** : trois Legends et un deck principal de 40 à 50 cartes (`7.3`), ce que la légalité de E4
  vérifie déjà.
- **La mise en place est une suite ordonnée** (`7.4`, de `7.5` à `7.9`) : un joueur tiré au sort **choisit** de
  commencer ou non (`7.5.2`) ; les trois Legends sont mélangées et posées face cachée (`7.7.1`, `7.7.3`) ; celui qui
  commence engage ses deux Legends de gauche, qui ne se redressent pas au premier tour (`7.7.4`) ; les six dés vont au
  Fixer dans l'ordre d4 → d20 (`7.8.1`) ; chacun pioche six cartes (`7.9.1`) et dispose d'un mulligan, celui qui
  commence se déclarant le premier (`7.9.2`).
- **Un tour a deux phases** (`8.1`) : la phase de départ, dont les actions sont imposées dans l'ordre (`8.6`), puis la
  phase principale, dont les actions se prennent dans l'ordre que le joueur veut (`8.10`) jusqu'à ce qu'il passe
  (`8.9`). Le chapitre `09` découpe l'attaque en étapes (déclaration, réaction, combat, vol).

<a id="arbitrages"></a>
## ⚖️ du chantier — posés pour le cadrage de E8

Chacun porte une recommandation de Fable. **Tranchés par Raulnet le 2026-12-08, sur la recommandation** : `CP-1`
([ADR 0662](../../adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md)), `CP-3` et `CP-4`
([ADR 0663](../../adr/0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md)), `CP-5`
([ADR 0664](../../adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)). `CP-2` est tranché le 2026-12-09 ([ADR 0688](../../adr/0688-les-jets-de-des-cyberpunk-se-tirent-de-la-graine-de-la-partie.md)).

**CP-1 — Un moteur en mémoire d'abord, ou une partie en base dès le palier A.** One Piece a commencé par un Draft en
mémoire ([ADR 0250](../../adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)) ;
Riftbound enregistre la mise en place comme l'état 0 d'une `GameSession`. *Recommandation* : l'état 0 d'une
`GameSession` dès le palier A, parce que « démarrer une partie » est le premier livrable demandé et qu'une partie
démarrée qui ne s'enregistre pas ne se reprend pas.

**CP-2 — Le hasard des dés.** *Recommandation* : chaque jet se tire de la graine de la partie, comme le mélange, pour
que la même graine rende la même partie à l'octet.

**CP-3 — Qui commence.** La règle `7.5.2` en fait un choix du joueur désigné. *Recommandation* : une décision de
siège enregistrée, dont la politique par défaut est un aveu nommé (« commence toujours »), jamais une valeur choisie.

**CP-4 — Le mulligan.** *Recommandation* : une décision de siège comme celle de Riftbound, politique par défaut
« garde sa main » ; ce qu'une politique de mulligan vaut se mesure, il ne se décide pas ici.

**CP-5 — Le périmètre de jeu.** *Recommandation* : deux joueurs, une manche, format `standard`, sans side deck — le
périmètre des moteurs de Riftbound et de One Piece.

## Hors périmètre du chantier, nommé

- Toute modification de Riftbound ou de One Piece : un besoin qui y mène est une fuite du Core et se traite comme telle.
- Le scripting Lua (`.agent/lua.md`) : la couche n'existe pour aucun jeu.
- Le jeu en ligne, le classement, les collections et les prix.
