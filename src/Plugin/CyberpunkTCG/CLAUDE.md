# CLAUDE.md — plugin Cyberpunk TCG

Ce fichier est chargé **uniquement quand on travaille dans ce répertoire**. C'est tout le
mécanisme : travailler sur Riftbound charge la guidance de Riftbound, jamais celle-ci.

## Ce que ce plugin EST — un règlement, un corpus de cartes et un moteur

Un `document/`, une commande d'import du règlement et son parseur, chargés par `make db`, et le **corpus de cartes** : aucune des quatre
interfaces de plugin (`.agent/plugin.md`) ; son texte anglais est compilé hors ligne, et son moteur, écrit en Rust (`native/cyberpunk/`), joue une partie
de la mise en place à la victoire.

- **Les cartes sont en base** : `make db` crée le jeu `cyberpunk_tcg` et importe le corpus suivi
  `Cards/cards.json` par `cyberpunk:game:create`, qui télécharge ensuite les images absentes du disque, sous une barre
  de progression, et ne fait aucune requête quand il n'en manque aucune ou sous `--no-images` (ADR 0881) — ses Sets (`card_set.origin_id` = le code de la source), et **une
  ligne `card` par impression** (`Entity/CardCyberpunk`, table `card_cyberpunk`), chaque langue gardée (ADR 0502) ;
  les mots-clefs d'une carte sont tous les termes entre accolades de son texte anglais (ADR 0503, ADR 0504).
- **`Card::$originId` est le code du Set et le numéro de collection de l'impression**
  (`welcometonightcityretail-fr-005a`), unique dans le jeu ; le numéro seul (`005a`, `β005a`, unique seulement dans un
  Set) est `CardCyberpunk::$collectorNumber`, indexé ; l'identifiant d'impression de la source est
  `CardCyberpunk::$printingId`, clef de l'import et nom de l'image, et `$defaultPrinting` marque l'impression par
  défaut de la carte, les autres étant ses variantes (ADR 0509, ADR 0510) — [la
  fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md).
- **Le type et les classifications d'une impression sont aussi en base**, dans le vocabulaire `classification` de ce
  jeu (catégories `cardType` et `tag`), liés à chaque impression ; la colonne `printed_classifications` reste le
  corpus tel qu'imprimé (ADR 0511, ADR 0512) — [la
  fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.3-classification-recoit-un-game-id-les-classifications-cyberpunk-en-base.md).
- **La fiche détail** est `templates/card/cyberpunk_tcg/detail.html.twig`, dans l'ordre de son guide de design ; les
  impressions d'une carte se lisent par `Twig/CyberpunkCardExtension` (`cyberpunk_printings()`), et son texte par
  `cyberpunk_rules_markup()` — [la fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.4-la-fiche-detail-cyberpunk-suit-son-guide-de-design.md).
- **Le corpus vient d'une API tierce** (netdeck.gg), dont les réponses sont gardées telles quelles dans un cache
  ignoré (`var/cyberpunk/cardlist-cache/*.json`) : `cyberpunk:cards:fetch` le relit sans requête et réécrit le
  corpus à l'octet ; `--refresh` (là, sur `cyberpunk:cards:import` ou sur `cyberpunk:game:create`) interroge la
  source, écrase le cache et retélécharge chaque image, signée cinq minutes, par-dessus celle du disque, dans
  `public/images/game/cyberpunk_tcg/cards/` (ignoré par git) (ADR 0506, ADR 0881) — [la fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md).
- **Le texte anglais des cartes est recensé** : `cyberpunk:ast:census` compte ses formes famille par
  famille, publie le résidu mot pour mot et rapproche chaque terme entre accolades et chaque verbe du règlement, lu et
  jamais écrit à la main ; sa sortie est `document/ast/census.md` — [la
  fiche](../../../docs/tasks/cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md).
- **Le texte anglais de chaque carte est compilé en CardAst** (`Ast/`, schéma `Resources/Schema/CardAst.schema.json`,
  vocabulaires fermés sous `Resources/Dictionary/`) : une fonction pure du texte et des dictionnaires, un artefact par
  carte (ignoré par git), sa couverture par Set suivie dans `resources/ast-coverage/cyberpunk_tcg*.json` ; un doute
  reste `unparsed` et s'enregistre dans `Resources/Dictionary/questions.json` — [son point
  d'entrée](document/ast/README.md), [la fiche](../../../docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md).
- **Les mots-clefs forment un dictionnaire fermé**, `Resources/Dictionary/keywords.json` (schéma
  `Resources/Schema/Keywords.schema.json`) : une entrée par terme entre accolades du corpus et pour les symboles `☆`
  (Street Cred, ADR 0533) et `€$` (Eddies, ADR 0540), son genre lu du groupe du glossaire, la règle qui le définit et
  une carte témoin par forme ; seul un terme entre accolades est un mot-clef de tête de ligne pour le compilateur. Sa
  liste `notations` porte `+`, une notation de valeur que le règlement ne définit pas (`+N` un bonus de N, `N+` « N ou
  plus », ADR 0541). `cyberpunk:keywords:discover` sort non nul quand une carte imprime un terme ou un symbole qui
  n'est ni déclaré, ni notation, ni dans la liste `undecided` (vide aujourd'hui) ; un terme capitalisé entre crochets
  que le règlement ne définit pas encore (`[BREACH]`, `[CHROME X]`) y est déclaré non défini et n'est compilé par rien
  (ADR 0805) — [sa fiche](../../../docs/tasks/cyberpunk/E1-corpus/1.7-les-deux-cartes-de-burn-bright-entrent-au-corpus-refusees-par-la-source.md#livree-cyberpunk-e1-1-7), [la
  fiche](../../../docs/tasks/cyberpunk/E2-compilateur/1.1-le-dictionnaire-ferme-des-mots-clefs.md), [celle des
  symboles](../../../docs/tasks/cyberpunk/E2-compilateur/1.3-les-eddies-au-dictionnaire-le-signe-plus-en-notation.md).
- **`/cards` a son catalogue** (`Query/CyberpunkCardCatalog`, `CardCatalogInterface`) : les critères du corpus et
  ceux de l'AST (le mot-clef que la carte porte, genre de capacité, verbe ou effet sur un mot-clef — ADR 0549 —, groupe
  d'effets de `Resources/Dictionary/effect-groups.json` — ADR 0550), que l'import écrit sur chaque impression en
  compilant le texte (`card_cyberpunk.ast_*`) ; un critère à plusieurs valeurs est un `<select multiple>` (ADR 0546)
  et une carte s'y montre une fois par défaut — [la fiche](../../../docs/tasks/cyberpunk/E2-compilateur/5.1-cards-filtre-le-corpus-cyberpunk.md),
  [celle des réponses](../../../docs/tasks/cyberpunk/E2-compilateur/5.3-les-reponses-de-raulnet-sur-les-filtres.md).
- **Un deck a trois sections**, `Deck/CyberpunkDeckSection` (`legends`, `main`, `sideboard`), et un format de liste
  suivi dont le deck de référence est `Resources/Decks/gig_control_ggy.txt` ; il porte la carte, pas une impression
  (ADR 0563) — [son document](document/deck/README.md).
- **Les listes de `Resources/Decks/` sont des decks importés** : `cyberpunk:decks:import`, que `make db`, `make db-test`
  et `make db-e2e` lancent après `cyberpunk:game:create`, les écrit par `Service/DeckImport/CyberpunkDeckImporter` (une
  liste refusée entière, jamais à moitié) et publie la checklist de chacune. La checklist est
  `Deck/CyberpunkDeckLegality` (`DeckLegalityInterface`), une ligne par règle de 7.3, le format `standard` par défaut lu
  dans `card_cyberpunk.legalities` et dans la liste saisie à la main du Core ; ses règles de construction sont dans
  [son document](document/deck/README.md#la-checklist-de-legalite).
- **Les decks de la communauté sont sous `Resources/Decks/community/`**, que rien de ce qui lit les dix listes ne voit :
  `cyberpunk:decks:fetch` écrit les plus aimés d'abord et les retrouve par UUID, sans jamais garder un auteur,
  et refuse un deck identique à une liste présente — [son document](document/deck/README.md#les-decks-de-la-communaute).
- **Le nom et le titre d'une liste portent le code de ses domaines** (`yyr`, `bbb`), calculé depuis ses Legends par
  `CyberpunkListDomains` — [la règle](document/deck/README.md#le-code-de-domaines).
- **`/decks/{id}` lit un deck Cyberpunk** par `templates/deck/cyberpunk_tcg/` et `Twig/CyberpunkDeckExtension` :
  Legends, limites de RAM, main deck par type, checklist dont chaque règle mène à `/rules` — [la
  fiche](../../../docs/tasks/cyberpunk/E4-construction-de-deck/5.1-decks-lit-un-deck-cyberpunk.md).
- **Le serveur du constructeur de deck est sous `Deck/Build/`** (ADR 0564) : le catalogue jugé par la RAM du deck,
  les gestes, l'état, la revue d'une liste collée — [son document](document/deck/README.md#le-serveur-du-constructeur).
- **L'écran du constructeur** est `Deck/CyberpunkDeckBuilder` (`DeckBuilderInterface`), le gabarit
  `templates/deck/cyberpunk_tcg/build.html.twig` et le module `public/js/deckbuilder-cyberpunk/`, qui rend ce que
  `/api/cyberpunk/decks/{id}` sert et ne décide rien — [son document](document/deck/README.md#lecran-du-constructeur).
- **L'analyse de deck** a son modèle de jeu et ses hypothèses dans [`document/deck-analyse/`](document/deck-analyse/README.md) ;
  `Deck/Analysis/CyberpunkDeckAnalyse` (`DeckAnalyseInterface`) la calcule, et `make db` analyse les listes importées
  (`make deck-analyse GAME=cyberpunk_tcg`), `db-test` et `db-e2e` n'en analysant aucune.
  `GET · POST /api/cyberpunk/decks/{id}/analysis` la sert au constructeur (`Deck/Build/Analysis/`) — [la
  fiche](../../../docs/tasks/cyberpunk/E5-analyse-de-deck/4.3-l-api-d-analyse-du-constructeur-cyberpunk.md#livree-cyberpunk-e5-4-3).
  Le tiroir « Analysis » du constructeur la montre par onglets, un par famille, sans rien calculer
  (`public/js/deckbuilder-cyberpunk/analysis*.js`) — [la fiche](../../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.1-le-tiroir-d-analyse-du-constructeur-cyberpunk.md#livree-cyberpunk-e5-5-1).
  `GET /api/cyberpunk/decks/{id}/interactions` sert son graphe d'interaction (`Deck/Build/Interaction/`) — [la
  fiche](../../../docs/tasks/cyberpunk/E5-analyse-de-deck/4.4-l-api-du-graphe-d-interaction-cyberpunk.md#livree-cyberpunk-e5-4-4).
  L'onglet « Interactions » du tiroir le dessine en SVG, sans bibliothèque, et replie pour l'œil ce que le serveur sert
  (`public/js/deckbuilder-cyberpunk/interactions*.js`) — [la fiche](../../../docs/tasks/cyberpunk/E5-analyse-de-deck/5.4-l-onglet-interactions-du-tiroir-d-analyse.md#livree-cyberpunk-e5-5-4).
- **Le moteur est en Rust et fait foi** : `native/cyberpunk/` est pur, sans base ni réseau (ADR 0662), et le service `engine`
  le sert ; le PHP garde la session, ses snapshots et ses textes (`Service/GameSetup/`) et n'a aucune règle du tour —
  [son point d'entrée](document/engine/README.md). Le moteur PHP retiré se lit sous l'étiquette git `cyberpunk-e12-gel-php`.
- **La mise en place est la première règle du moteur**, jouée par sa boucle : pas imposés, réponse jugée par l'offre,
  fait — [la boucle](document/engine/README.md#la-boucle).
- **Le moteur tire tout son hasard d'un port à deux sources**, la graine ou une déclaration (ADR 0665) — [le
  hasard](document/engine/README.md#le-hasard).
- **Il répond par un contrat HTTP versionné**, onze routes de jeu, toutes servies — [le contenu](document/engine/http.md) —, que le
  PHP interroge par le contrat du Core (`NativeGameEngineInterface`, `Native/CyberpunkNativeGameEngine`) : les sessions, les
  fixtures et la mesure y passent, et un service arrêté est une erreur, jamais une partie jouée autrement —
  [les sessions](document/engine/README.md#le-reglage-des-sessions).
- **Ses cartes sont un export suivi** (`native/cyberpunk/data/cards.json`), écrit par le compilateur et gardé par
  `make cyberpunk-cards-native-check` ; ce qu'il exécute de chaque ligne est déclaré par ses gestionnaires et suivi dans
  `native/cyberpunk/data/coverage.json` (`make cyberpunk-rust-coverage-check`).
- **`document/engine/measure.md` est la seule référence suivie** : 900 mises en place et 100 parties, réécrites et comparées à
  l'octet par `make cyberpunk-game-measure-check` (ADR 0902). La graine d'une paire est le rang de ses listes triées par nom
  de fichier — [ce qui tient le moteur](document/engine/README.md#ce-qui-le-tient).
- **Le corpus des états de ces parties s'exporte et se contrôle** : `make cyberpunk-state-export`, puis
  `make cyberpunk-rust-{state,fact,offer,pay,invariant}-check`, chacun relu, rejoué et comparé à l'octet.
- **Ses vecteurs et ses cas de scénario sont des données figées** (`native/cyberpunk/tests/`) : écrits par le moteur PHP avant son
  retrait, plus rien ne les réécrit — [les vecteurs](../../../native/cyberpunk/tests/README.md), [les
  cas](document/engine/scenario.md), et [1 620 parties comparées alors](document/engine/seeds.md).
- **Sa vitesse se mesure** par `cyberpunk:game:measure --speed=N` : le moteur seul, le service seul et la partie vue de PHP
  (ADR 0889), `--no-fingerprint` comme une simulation (ADR 0894) — [le débit et ce qui le
  limite](document/engine/speed.md).
- **Le budget de `mcts` se mesure** par `make cyberpunk-budget-play` (E15/4.1), aux volumes de `native_config.json` : le temps d'une décision et
  les parties gagnées à 50, 200, 1 000 et 5 000 tirages — [le rapport](document/engine/search-budget.md). Une
  décision en prend 1 000 au plateau et 200 en campagne par défaut (ADR 0921), réglables — [les clefs](document/engine/native-config.md#clefs).
- **Un humain joue contre `mcts` au plateau** (E15/4.2) : l'écran de création dit le budget lu du service, la Demande dit que
  l'adversaire cherche, le journal porte les comptes d'une recherche (`search`, [sa
  forme](Service/GameSetup/CyberpunkJournalSearch.php#forme)), tus au siège d'en face — [le délai mesuré](document/engine/search-budget.md#delai-au-plateau).
- **Une campagne de simulations se décrit par un JSON à schéma** (`Simulation/CyberpunkSimulationCampaign`), se
  joue et se stocke par `cyberpunk:campaign:launch` ou par [ses routes](document/engine/campaign.md#api), et rend sa synthèse en comptes par signature adverse et par position, avec les
  relevés des values des deux sièges si elle les demande (`Simulation/CyberpunkCampaignSynthesis`) — [la
  configuration](document/engine/campaign.md), [la synthèse](document/engine/synthesis.md). La signature d'un deck est son code de
  domaines, lu du texte de sa liste (`Simulation/CyberpunkDeckSignature`) — [les dix](document/engine/campaign.md#signature). Sa progression ne se compte que
  demandée : `-v` à la commande, `SIMULATION_PROGRESS_SECONDS` pour l'écran — [la progression](document/engine/campaign.md#progression).
- **Une campagne compte aussi les chaînes de ses deux sièges** quand sa configuration demande `combos` : des suites de 2 à 4 cartes qui ont réellement agi l'une sur l'autre en quatre tours (posée sur elle, jouée, ciblée ou déclenchée par elle), classées
  par la value qu'elles creusent, les premières de chaque siège, toutes longueurs confondues et aucune sans value (`combos.limit` de `native_config.json`, 100 par défaut, 200 au plus). Le moteur relève les liens au pas où ils ont lieu (`count/links.rs`) et compte
  (`campaign/combos/`), PHP n'envoie que l'échelle, `Simulation/SynthesisCombos` garde ; l'API en sert une position à la fois. Une synthèse en `1.3` ou `2.0` porte des combos, liées sur le papier, et reste lisible — [le contrat](document/engine/combos.md).
  Demandée avec elle, `starts` ajoute ce que chaque début est devenu, suivi de telle carte, interrompu ou fini avec la partie (`campaign/combos/issues.rs`, `Simulation/SynthesisStarts`) — [les issues](document/engine/combos.md#issues).
  Avec `starts` et `counters`, `rival_plays` ajoute à chaque issue ce que l'adversaire a joué pendant ce temps, et celles de ses cartes qui ont fait un counter, sans dire que l'issue en vient (`campaign/combos/replies.rs`, `Simulation/SynthesisRivalPlays`, format `3.3`) — [le contre](document/engine/combos.md#contre).
  La clef `plays` de la configuration nomme des chaînes du deck étudié, écrites quelle que soit leur value, à zéro partie si personne ne les a jouées (`campaign/combos/named.rs`, `Simulation/NamedPlays`, `Simulation/SynthesisNamedPlays`, format `3.4`) — [les plays nommés](document/engine/combos.md#nommer).
  `journeys` relève le parcours de chaque siège par ces plays et par ceux de `journeyPlays`, qui ne forcent aucune ligne, counters d'une seule carte compris (`campaign/combos/journeys.rs`, `Simulation/SynthesisJourneys`, format `3.6`) — [les noms du parcours](document/engine/combos.md#nommer-parcours).
  Demandée avec lui, `after` dit ce qui a suivi chaque BREAK, d'un parcours ou d'un début de chaîne (`campaign/combos/after.rs`, `Simulation/SynthesisAfter`, format `3.7`) — [la suite d'un BREAK](document/engine/combos.md#demander-suite).
  `gains` écrit sur chaque chaîne ce qu'elle rapporte, huit sommes au-dessus de ce que la règle donne, dont la garde refait la value (`campaign/combos/count.rs`, `Simulation/SynthesisGains`, format `3.8`) — [ce qu'elle rapporte](document/engine/combos.md#gains).
- **Elle compte aussi leurs counters** si elle demande `counters` avec `combos` : ce qu'une carte du siège prend ou interdit à l'adversaire, sa forme (défendre, attaquer, contrôler) et ce qu'elle réduit (chaîne, Power, Gigs, €$, cartes, tempo). Le moteur relève chaque acte à son pas (`count/counters.rs`) et compte (`campaign/combos/counters.rs`) :
  une liste par siège, `combos.countersLimit` lignes au plus, classées par ce qu'elles ont pris, et une marque sur les chaînes qui en sont ; `Simulation/SynthesisCounters` garde, au format `3.2`. Aucun écran ne les montre — [le contrat](document/engine/counters.md).
- **`units` y ajoute le nombre d'Units qui peuvent attaquer et les Gigs qu'elles peuvent voler**, à côté de la Power, sur les tours des values, les chaînes et les counters (`count/fielded.rs`, `Simulation/SynthesisUnits`, format `3.5`) : un plafond, qu'aucune value ni aucun classement ne lit — [ce qu'ils disent](document/values/README.md#units).
- **Leurs résultats s'indexent par cartes et par liens** dans `cyberpunk_combo_performances`, dérivée des synthèses : remplie quand une campagne est stockée, reconstruite par
  `make cyberpunk-combos-index` (`ARGS=--check` est son garde), lue par `Simulation/Combos/ComboPerformances`. Une ligne dit si elle compte une chaîne ou une combo, qui ne s'additionnent pas — [l'index](document/engine/combos.md#index).
- **Un play a son contrat**, une suite de cartes liées et ses dérives, sans aucun poids, avec sa catégorie, chaîne, counter ou les deux, et la bibliothèque qui les porte tous le sien (`Play.schema.json`, `PlayLibrary.schema.json`).
  Le playbook d'une liste en porte le poids, par signature adverse et par position (`Playbook.schema.json`) — [le contrat](document/playbook/README.md).
- **La bibliothèque se dérive des campagnes stockées d'un scénario** (`Playbook/PlayLibrary`, `Playbook/StoredLibraryCampaigns`) : un play y est nommé par ses cartes et ses liens, une campagne que `mcts` n'a pas jouée des deux côtés est refusée,
  et `Playbook/LibraryGuard` tient ce que les schémas ne disent pas — [comment](document/playbook/README.md#derivee).
- **Le playbook d'une liste se dérive de la bibliothèque et des campagnes qu'elle cite** (`Playbook/DeckPlaybook`, `Playbook/StoredDeckPlaybooks`) : le poids de chaque play lu de l'index, la ligne de chaque début, tenue, DRIFT ou BREAK, et leur contre ;
  deux campagnes qui ne s'additionnent pas arrêtent tout, l'écart nommé, et `Playbook/PlaybookGuard` tient ce que le schéma ne dit pas — [comment](document/playbook/README.md#playbook-derive).
- **`cyberpunk:playbook:derive` écrit le livre**, `Resources/Plays/library.json` et `Resources/Decks/{liste}.playbook.json`, depuis les campagnes finies d'un scénario (`Playbook/StoredBook`) : `make cyberpunk-playbook-derive`, `ARGS=--dry-run`, `ARGS="--deck=yyr"`,
  et `make cyberpunk-playbook-derive-check`, sa garde, qui demande les campagnes en base. `make cyberpunk-playbook-show DECK=yyr_river` montre les plays d'une liste, leur ligne et leur poids. [Comment](document/playbook/README.md#deriver).
  Une liste que la seconde passe a rejouée ne se dérive que d'elle (`Playbook/CampaignChoice`), et `--dry-run` dit les campagnes de chaque liste : [la règle](document/playbook/README.md#choix-campagnes).
- **Les plays sont indexés par leurs cartes** dans `Resources/Plays/index.json`, tiré de la bibliothèque seule (`Playbook/PlayIndex`) : d'une carte vers ses pools, d'un pool vers ses plays. La commande ci-dessus l'écrit ; `ARGS=--index` l'écrit seul, sans base.
  `Playbook/PlayPools` dit, pour des cartes données, les pools complets et ceux à qui il en manque, nommées — [l'index](document/playbook/README.md#index-des-plays).
- **Le parcours d'un siège**, la suite des plays nommés qu'il a joués dans une partie, se compte par campagne et par signature adverse, au format `3.6` d'une synthèse ; les plans d'une liste en sortent — [le parcours](document/playbook/README.md#parcours).
- **La suite d'un BREAK**, le nouveau plan ouvert et l'ancien rejoint, se compte jusqu'à la fin de la partie, au format `3.7` d'une synthèse, et s'écrit dans les plans — [le contrat](document/playbook/README.md#suite-break).
- **Un plan de jeu**, la suite des plays qu'une liste vise dans le temps, sa ligne, ses DRIFT et ce qui suit son BREAK, se dérive dans son playbook depuis le format `2.1` (`Playbook/DeckPlans`), par signature adverse et par position, puis tous adversaires confondus, pour une liste dont une campagne a relevé le parcours ; une autre liste garde son playbook à l'octet. `make cyberpunk-playbook-show` montre le premier et sa ligne — [le contrat](document/playbook/README.md#plan), [la dérivation](document/playbook/README.md#plans-derives).
- **La main de départ**, le poids de chaque carte dans une main gardée, la valeur d'une repioche, et la réponse au mulligan qui s'en calcule, plans ouverts et croyances de plan compris, a son contrat, au format `2.2`. Les poids se dérivent des mains gardées (`Playbook/DeckHands`), pour une liste dont une campagne a relevé la main de départ ; une autre garde son playbook à l'octet, et une carte qu'aucune main n'a portée n'a pas de poids, ni la liste de réponse. `Playbook/Mulligan` calcule la réponse pour une main et un board, sans base ; `make cyberpunk-playbook-show` montre les poids — [le contrat](document/playbook/README.md#main), [la dérivation](document/playbook/README.md#main-derivee), [le calcul](document/playbook/README.md#calcul-main).
  `make cyberpunk-playbook-hand DECK=yyr_river ARGS="--position=first …"`, six cartes par leur slug, donne cette réponse avec son échantillon (`Playbook/AnsweredHand`), sans base — [comment](document/playbook/README.md#demander).
  `make cyberpunk-playbook-mulligan DECK=yyr_river` confronte cette réponse aux parties gardées et changées des campagnes en base (`Playbook/Trial/`), main par main, sans rien écrire ni corriger — [ce qu'elle prouve et ce qu'elle ne prouve pas](document/playbook/README.md#confronter).
- **Ce qu'une chaîne rapporte**, huit sommes qui redonnent sa value, le gain du siège et celui de l'adversaire pour les €$, les cartes, les Gigs et la Power, se compte par campagne, au format `3.8` d'une synthèse, et s'écrit dans le poids du playbook, au `2.3`, quand toutes ses campagnes l'ont compté — [le contrat](document/engine/combos.md#gains).
  Une étiquette pour l'humain, « apporte » et « coûte », s'en calcule à la lecture (`Playbook/ChainLabel`), sans être écrite dans aucun fichier : la page du livre, `make cyberpunk-playbook-show` et l'API la montrent — [sa règle](document/playbook/README.md#etiquette).
  Un playbook porte la plus petite version qui dit son contenu, et le livre se lit en `2.0` à `2.3` mêlées (`Playbook/PlaybookFormat`) — [laquelle](document/playbook/README.md#format-playbook).
- **Un livre d'essai est publié**, dix listes, deux de leur seconde passe (2 560 et 2 640 parties), huit de la première (80) : `make cyberpunk-playbook-tables` écrit ses tables des seuls fichiers du livre (`Playbook/Tables/BookPage`, `document/playbook/book.md`), et un test est rouge
  tant qu'un livre redérivé n'a pas les siennes — [ce qu'il ne permet pas de dire](document/playbook/README.md#limites-du-livre).
- **Le livre se lit par l'API** (`Playbook/CyberpunkPlaybook`, `PlaybookInterface` du Core) : `GET /api/cyberpunk_tcg/playbooks/{liste}`, une signature et une position à la fois, et `/plays/{id}`, un play à travers les listes, désigné par l'empreinte de ses cartes et de ses liens (`Playbook/PlayAddress`).
  `/playbooks/{liste}/plans` en sert les plans (`Playbook/ServedPlans`), `/playbooks/{liste}/hand` la réponse de la commande d'une main (`Playbook/HandQuestion`), `/plays?cards=` l'index.
  Un playbook qui ne sort pas de la bibliothèque écrite est refusé — [les routes](document/playbook/README.md#api).
- **Un play s'écarte à la main**, pour tous les decks ou pour des listes, dans `Resources/Plays/discarded.json`, par ses cartes, ses liens et un motif : il reste dans la bibliothèque et sort des playbooks. Une faute, ou un play que la bibliothèque n'a pas,
  arrête la dérivation (`Playbook/DiscardedPlaysFile`, `Playbook/DiscardedPlays`) — [comment](document/playbook/README.md#ecarter).
- **Les values d'un deck sont déclarées** dans `Resources/Values/values.json` (schéma `Values.schema.json`) : ressources, défauts de
  règle, taux, values nommées et leurs lignes de base. [Le dossier des values](document/values/README.md) dit la même chose en
  toutes lettres, ce qu'un test tient : les deux se corrigent ensemble. Chaque règle citée y porte l'empreinte de son texte,
  que `make rules-check` relit — [la garde](../../../tools/rules/cyberpunk/README.md#values).
- **Les cartes qui modulent un défaut et les conversions de chaque carte sont dérivées** du CardAst (`Values/`) : `cyberpunk:values:cards`
  écrit `resources/card-conversions/cyberpunk_tcg.json` et `document/values/cards.md`, suivis. Seul le lien d'une marque à un défaut est
  écrit à la main (`Resources/Values/marks.json`), sans nommer de carte ; ce qu'aucune marque ne prend est publié —
  [comment](document/values/README.md#conversions).
- **Les courbes de values d'une campagne se lisent de sa synthèse** (`Simulation/Values/CyberpunkValuesReading`) : chaque value en
  pourcentage de sa référence, la value agrégée, par adversaire, position et variante, chaque point avec ses parties, son écart et sa
  marge — [la lecture et la formule de la marge](document/values/README.md#lecture). Aucune étiquette de deck n'en sort.
  [Deux routes](document/engine/campaign.md#api-values) la servent, un niveau à la fois (`Simulation/Values/CampaignValues`) ; le pool de decks d'une campagne est
  celui de [son scénario](document/values/README.md#scenario), que `CampaignScenario` seul choisit. La page d'une campagne les dessine en SVG, sans rien calculer — [l'écran](document/values/README.md#ecran).
- **Une première étude de neuf listes jouées par `baseline`** (toutes sauf `bbg_meta_2026`, venue après) : victoires par adversaire et par position, valeur de commencer, mains de
  départ, chaque compte avec son échantillon — [l'étude](document/study/README.md), [ses tables](document/study/tables.md), générées.
- **L'étude des values de ces neuf listes** : la courbe agrégée et les courbes nommées de chaque liste, à chaque niveau, et une règle proposée pour dire
  quand une forme sort du bruit, que rien n'applique (`Simulation/Values/Study/`, `cyberpunk:values:study`) — [l'étude](document/study/values/README.md).
- **L'étude de la recherche** joue les dix listes sous trois scénarios, `mcts` contre `mcts`, `baseline` contre `mcts`, `mcts` contre `baseline`, au volume de
  `native_config.json` (`Simulation/SearchStudy/`, `cyberpunk:search:study`). Elle est prête et **pas encore jouée** : ses tables ne portent que trois parties d'essai — [l'étude](document/study/search/README.md).
- **Les campagnes dont sortira le playbook** jouent les dix listes, `mcts` des deux côtés, au nombre de graines qu'on lui donne (`Simulation/PlaybookSeries/`,
  `cyberpunk:playbook:series`, `make cyberpunk-playbook-series`). La première passe découvre ; la seconde nomme les plays du livre, une fois celui-ci dérivé, et relève les parcours et les mains de départ —
  [la série et son coût](document/study/playbook/README.md).
- **Le moteur lit un deck sans base** : le port du corpus imprimé servi par l'export des cartes, une liste lue en trois
  Legends et un main deck tenus à 7.3, et l'état d'origine d'une partie — [le deck d'une
  partie](document/engine/README.md#le-deck).
- **L'état du moteur a un contrat versionné**, 1.17, qui porte les tirages comptés par source, le tour, le pas de sa phase, les effets, leurs
  demandes, le siège qui les résout et les remplacements offerts, sa relecture levant sur une version inconnue — [le contrat](document/engine/state.md), [ses
  versions](.agent/database.md#versions).
- **Les demandes du tour et des effets ont leur offre**, lue de l'état, des caractéristiques des cartes et du CardAst,
  sans rien exécuter, celle d'un effet dans un ordre écrit — [les
  demandes](document/engine/README.md#demandes) ; ces caractéristiques se lisent du corpus suivi et du CardAst
  — [les caractéristiques](document/engine/README.md#les-caracteristiques).
- **Le moteur lit les capacités d'une carte de son CardAst**, jamais recompilé en partie, et son registre suivi
  (`resources/engine-coverage/cyberpunk_tcg.json`), écrit par le moteur Rust, dit, ligne par ligne et par Set, ce qu'il
  exécute — [les
  capacités](document/engine/README.md#les-capacites) ; son backlog des mécaniques (`MechanicsBacklogInterface`) se lit
  de ce registre, par Set — [le backlog](document/engine/README.md#le-backlog).
- **Un effet en attente se résout par la file et l'exécuteur** (`effect/`), une instruction par pas imposé, ce
  qu'il exécute étant ce que ses gestionnaires enregistrent — [les effets](document/engine/README.md#les-effets). Un
  effet regarde, cherche ou révèle sans rien stocker : qui voit quoi se dérive du CardAst — [les
  vues](document/engine/README.md#la-projection-par-siege). La Power courante se dérive à chaque lecture, un effet à
  durée finissant à son pas — [les effets](document/engine/README.md#les-effets). Un effet sur un Gig garde sa
  valeur dans ses faces, et sept Gigs en overtime gagnent aussitôt — [les effets](document/engine/README.md#les-effets).
  Le texte d'un Program se résout quand il est joué, la carte hors de toute zone jusqu'au trash, et un choix, un
  déclencheur créé et un coût modifié ont leur lecteur — [les effets](document/engine/README.md#les-effets). Un
  déclencheur écrit en clair est entendu là où le moteur émet son événement — [les effets](document/engine/README.md#les-effets).
  Un effet activé paie ses coûts dans l'ordre imprimé et se résout aussitôt — [les effets](document/engine/README.md#les-effets).
  Un effet persistant s'applique tant que sa source est active, relu à chaque lecture — [les effets](document/engine/README.md#les-effets).
  Un remplacement s'applique avant l'action et à sa place, là où elle se fait — [les effets](document/engine/README.md#les-effets).
  Une interdiction, une permission ou une obligation à durée s'écrit sans montant et se lit là où son verbe se fait —
  [les interdictions](document/engine/README.md#les-interdictions-a-duree).
  Les mots-clefs d'effet s'appliquent chacun par sa règle — [les mots-clefs](document/engine/README.md#les-mots-clefs).
  Un effet qui joue ou appelle une carte passe par le geste du tour — [les effets](document/engine/README.md#les-effets).
  Une forme écrite se lit dans la classe commune qui la sert, jamais pour une carte — [les formes](document/engine/README.md#les-formes-ecrites).
- **Une position s'atteint par une partie déclarée** : une origine sans graine, ses tirages et les réponses de ses
  sièges déclarés par ce qu'ils fixent, jamais par un rang, jouée jusqu'à un point nommé du tour (ADR 0665) — [la
  partie déclarée](document/engine/README.md#la-partie-declaree).
- **Un siège CPU répond par un comportement nommé** : `baseline`, le défaut, commence, garde sa main, joue la
  première action légale dans un ordre écrit, appel d'une Legend compris, et prend le premier choix servi d'un effet,
  en lisant l'offre et jamais l'état (ADR 0663, ADR 0693, ADR 0698, ADR 0699, ADR 0065) ; `random` tire une action
  légale par la graine et l'état, pour jouer ce que `baseline` ne joue jamais — [ce qui répond](document/engine/README.md#politiques).
- **Une partie se crée par `POST /api/sessions`** (`Service/GameSetup/CyberpunkSessionSetup`), son snapshot 0 étant
  l'état d'origine (ADR 0669) — [créer une partie](document/engine/README.md#creer-une-partie).
- **Une partie se démarre aussi par `cyberpunk:game:init`**, par le même service que la route, sans avancer — [la
  commande](document/engine/README.md#cyberpunk-game-init).
- **La mise en place se joue par `/advance` et `/action`**, un pas imposé ou une réponse par snapshot, jusqu'au tour 1
  — [avancer et répondre](document/engine/README.md#jouer-une-partie).
- **Une partie entière se joue pas par pas** (`turn/`) : la Start Phase, la phase principale — vente, appel d'une
  Legend, cartes jouées, attaque, passer —, la fin du tour et l'overtime, jusqu'à une fin instantanée qui conclut la
  session, un effet sauté nommé dans son pas — [le tour](document/engine/README.md#le-tour).
- **Une partie déclarée a sa déclaration en base** (`cyberpunk_declaration`), se crée en `test` seulement, et ses
  points nommés — la mise en place, le tour, l'overtime, les effets, les remplacements, le plateau — s'enregistrent en parties de fixture que `make db-e2e`
  recopie une fois par worker — [les parties de
  fixture](document/engine/README.md#les-parties-de-fixture).
- **Un siège lit une projection masquée** : sa main, les comptes des zones cachées et ce qui est public, chaque carte
  cachée nommée par sa place, offre comprise, jamais la graine, et le plateau que l'écran peint (Power courante, Street
  Cred), et les effets — la file servie, l'effet en cours, les cartes qu'il montre — [la projection](document/engine/README.md#la-projection-par-siege) ; un humain concède à tout moment du tour
  — [la concession](document/engine/README.md#jouer-une-partie).
- **`cyberpunk:game:measure` mesure la mise en place puis la partie entière** sur le service, sans base sur toutes les paires de
  listes, rejouées à l'octet, effets sautés comptés par carte, son rapport suivi — [le palier
  A](document/engine/README.md#le-palier-a), [le palier B](document/engine/README.md#le-palier-b).
- **`Cards/symbol-manifest.json` dessine les mots-clefs du texte** : `Service/CyberpunkKeywordMarkup` y cherche chaque
  terme entre accolades et pose son SVG tel quel, un terme inconnu restant une étiquette `.rb-keyword` ; il est la
  seule frontière d'échappement du texte de la fiche.

Trois conséquences du règlement à connaître avant de chercher quoi que ce soit :

- **le règlement est en base.** `cyberpunk:rules:import` le lit par son propre parseur
  (`Service/RuleImport/CyberpunkRulebookParser`), chaque règle rangée sous son titre de sommaire, et `make db`,
  `make db-test`, `make db-e2e` l'enchaînent après `cyberpunk:game:create` ; `/rules` et
  `GET /api/rules/cyberpunk_tcg/{numéro}` le servent. Ses renvois se lisent par
  `Service/RuleImport/CyberpunkRuleReferenceExtractor` : un renvoi vers un sous-titre sans numéro mène au titre de
  sommaire, ancré à l'écran par son chapitre et son titre (ADR 0535) —
  [la fiche](../../../docs/tasks/cyberpunk/E0-reglement/4.1-cyberpunk-rules-import-rebranche-dans-make-db.md) ;
- **la mise en place, le tour entier et la fin de partie sont implémentés** (`01`, `07`, `08`, `09`), et des effets (`10`) ceux que ses gestionnaires lisent : le CardAst décrit une carte, il n'exécute rien.
  Le recensement LIT des numéros dans le règlement pour `document/ast/census.md`, et les dictionnaires et le compilateur en citent, chacun tenu par un test qui le relit
  dans le document ;
- **les outils de Riftbound ne s'appliquent pas ici**, et c'est une règle et non un manque
  ([ADR 0064](../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : un
  plugin ne partage aucun outil avec un autre, ce qui se partage vit au Core par une interface.
  L'outillage de ce règlement est `tools/rules/cyberpunk/`, il n'importe rien de
  `tools/rules/riftbound/`, et un test de frontière le tient dans les deux sens.

## Chercher une règle

`document/RULE_Cyberpunk_TCG_EN_2026.md` fait **1 042 lignes** (les Comprehensive Rules
officielles, révision « NOV 17, 2026 ») et **n'est pas auto-chargé** — seuls les douze
`.agent/*.md` le sont. Le lire en entier coûte **~20 000 tokens** et n'a aucune raison d'être.

**Il est DÉRIVÉ du PDF suivi** (`document/RULECyberpunkTCG_EN_2026-11-17.pdf`) par
`tools/rules/cyberpunk/convert-rulebook.py` : il ne s'édite jamais à la main, `make rules-check`
rougit dès qu'il cesse d'être la conversion du PDF ([la
fiche](../../../docs/tasks/cyberpunk/E0-reglement/1.1-le-reglement-revision-nov-17-2026-remplace-celui-du-sep-1.md)).

**Trois accès, dans cet ordre.**

### 1. Le numéro connu — `grep`, et le piège de CE format

```
grep -nE "^1\.10 " document/RULE_Cyberpunk_TCG_EN_2026.md
```

**Une ESPACE après le numéro, et surtout pas un point.** C'est la forme de ce document
(`1.4.1 The Official Rules are…`) et le piège le plus coûteux pour qui vient d'un autre
règlement : `^1\.10\.` ne rend **rien**, sans la moindre erreur.

**L'ancrage `^` compte tout autant** : sans lui, le motif remonte aussi les renvois, qui citent le
numéro de leur cible (« *See 11.8 Draw* »).

Retirer l'espace finale (`grep -nE "^1\.10"`) rend la règle **et toutes ses sous-règles**
(`1.10.1`), ce qui est souvent ce qu'on veut.

### 2. L'index — `document/RULES_INDEX.md`

**Généré, jamais édité à la main** : `make rules-index GAME=cyberpunk` le régénère,
`make rules-check` rougit quand il cesse de correspondre au document. Six tables :

| Table | Entrées | Ce qu'elle donne |
|---|---|---|
| Chapitres | **11** | `01 GAME OVERVIEW` … `11 TERMS` |
| Sous-titres numérotés | **33** | numéro, titre, chapitre |
| Sous-titres sans numéro | **36** | titre, chapitre — 41 au document, dont 5 sont les groupes du glossaire |
| Termes | **28** en **5 groupes** | le glossaire du chapitre 11 |
| Renvois | **70 résolus / 0 non** | chaque « *See X* » et sa cible |
| Anomalies | **5** | ce que la grammaire a vu sans pouvoir le ranger |

Il coûte ~5 000 tokens : le `grep` ci-dessus reste le premier accès, l'index sert à trouver le
**numéro** quand on ne connaît que le mot.

### 3. `Read` d'un CHAPITRE — `document/sections/`

```
Read document/sections/11-terms.md          # tout le glossaire
Read document/sections/09-attack-fight-and-steal.md
ls   document/sections/                     # la table des matières, gratuite
```

Onze fichiers, un par chapitre, **verbatim** — le découpage choisit un intervalle de lignes et
n'en réécrit aucune, donc `grep -nE "^11\.8 "` y est aussi juste que sur le document. Il ne
remplace pas les deux premiers : il sert quand on connaît le **chapitre** sans le numéro, ou
qu'on veut lire une famille entière.

**Sa vraie raison est un COÛT, et il est mesuré** :

| | lignes | ~tokens |
|---|---|---|
| le document entier | 1 042 | **~20 000** |
| un chapitre, en médiane | 60 | **~1 300** |
| le plus gros (`11-terms.md`) | 266 | ~5 400 |
| le plus petit (`02-golden-rules.md`) | 50 | ~880 |

Un `Read` accidentel du document est donc **borné par la structure** plutôt que par une consigne.
Ne jamais éditer un fichier de section : `make rules-index GAME=cyberpunk` les réécrit, et
`--check` refuse un fichier périmé **ou en trop**.

## Chercher dans la FAQ officielle

`document/FAQ_Cyberpunk_TCG_EN.md` est la FAQ officielle (« Rules FAQ », révision « NOVEMBER 9, 2026 ») : 310
questions, 25 générales et 285 réparties en 141 sections de carte. **Dérivée** du PDF suivi
(`document/FAQ_Cyberpunk_TCG_EN_2026-11-09.pdf`) par `tools/rules/cyberpunk/convert-faq.py`, elle ne s'édite jamais
à la main : `make rules-index GAME=cyberpunk` la régénère avec son index, `make rules-check` rougit quand l'un des deux
ne correspond plus ([la fiche](../../../docs/tasks/cyberpunk/E0-reglement/1.2-la-faq-officielle-convertie-et-indexee-par-carte.md)).

- **Par carte** : `document/FAQ_INDEX.md` donne, pour chaque section, la carte du corpus, son slug (le nom de son
  artefact CardAst) et ses numéros de question ; la section se lit par `grep -n -A40 "^### JOHNNY SILVERHAND: ROCKING"`.
- **Par mot-clef** : une icône s'écrit `{ALT}` (`{Go Solo}`, `{Spend}`) ; l'index range les questions générales par
  icône, et `grep -n "{Blocker}"` les trouve toutes.
- **Par numéro** : une entrée est deux lignes, `Q12 …` puis `A12 …` — `grep -nE "^[QA]12 "`.

## Les conventions de nommage de CE document, mesurées

N'en connaître qu'une fait rater le reste **en silence**, ce qui est la seule façon dont une
recherche se trompe ici.

| Convention | Exemple | Ce qu'un `grep` rate |
|---|---|---|
| **chapitre** — deux chiffres, une espace | `## 01 GAME OVERVIEW` | `grep "^## 1 "` ne rend rien : le numéro est **rembourré** (`01`), et le premier segment des règles ne l'est pas (`1.10`) |
| **sous-titre numéroté** (61) | `##### 3.9 NAME` | il n'existe **aucune règle `3.9`** — le sous-titre porte le numéro, les règles commencent à `3.9.1`. Mesuré : **zéro** des 61 sous-titres numérotés a une règle de son propre numéro |
| **sous-titre nu** (41) | `##### WIN CONDITIONS` | aucun numéro du tout : un `grep` par numéro ne le trouvera jamais. C'est l'index qui le donne |
| **glossaire en GROUPES** | `##### GAME ACTIONS` puis `##### 11.8 DRAW` | le groupe est un sous-titre nu ; il ne se cherche pas par numéro, et deux de ses cinq groupes ont une règle d'introduction (`11.21`, `11.26`) qu'aucun sous-titre ne porte |
| **icône** entre accolades | `11.27.1 The {ADRENALINE} keyword…`, `##### 11.27 ADRENALINE` | le PDF imprime une image ; la conversion écrit son texte alternatif, `{ALT}` dans le texte et nu dans un sous-titre qui n'est qu'une icône. `{7.5-7.9}` et `{7.6}` sont, eux, imprimés entre accolades |
| **renvois NUMÉROTÉS** | « *See 11.8 Draw* », « *See 10 EFFECTS > Activated Effects* » | un chapitre y est cité **sans** son zéro (`See 1 GAME OVERVIEW`, jamais `01`) ; deux renvois restent par nom seul (« *See Ending an Attack* »). La table « Renvois » de l'index les résout par leur numéro et vérifie le nom |

Tous les sous-titres sont au rang `#####` : la conversion n'en écrit pas d'autre.

## Ce que l'index publie comme anomalies

Le générateur **lit** `document/` et n'y écrit jamais, et le document ne se corrige pas à la main :
il est la conversion du PDF. Ce que l'index trouve est donc **publié** dans sa table des anomalies
(5 aujourd'hui) — **cinq phrases sans numéro** sous les sous-titres de la phase principale
(`8.11 SELL FOR TURN` … `8.15 ATTACK`), imprimées ainsi par le PDF.

Le texte de la révision porte aussi des défauts que la conversion **garde** : une accolade en trop
(« *See 10 EFFECTS > Pending Resolution}* », 9.5, résolu puisque la ponctuation ne compte pas), une
formule recollée à sa règle (« *X = (P / 10) + 1)* », 9.20.1.2), et deux règles qui se
contredisent sans qu'aucune garde le voie (5.10.1 fait lancer les Gigs « *during you Main Phase* »,
8.6.5 dans la Start Phase ; 4.5.1 fait entrer une Legend « *in the same orientation* », 5.6.2
« *ready* »). Chacune a sa lecture : 8.6.5 fait foi
([ADR 0687](../../../docs/adr/0687-un-gig-se-lance-a-la-start-phase.md)), et 4.5.1 aussi (FAQ, A24).

## Ce que cet outillage n'a PAS

Nommé plutôt que laissé à découvrir. Ce sont des outils de **Riftbound**, écrits pour son format
et pour son corpus, et Cyberpunk écrira les siens dans `tools/rules/cyberpunk/` le jour où ils
auront un occupant :

| Manque | Ce qui le débloquerait |
|---|---|
| un **impact** (diff × citations) | seules les values citent des règles, et leur garde les relit |
| un **recensement des citations** | une première ligne de `src/` qui cite un numéro de ce règlement |
| une **normalisation** « une règle = une ligne » | rien : la conversion écrit déjà une entrée par ligne |

## Les commandes

```bash
make rules-index GAME=cyberpunk    # convertit le PDF, régénère l'index ET les 11 chapitres
make rules-check GAME=cyberpunk    # les gardes de ce plugin, dont les règles que les values citent
make rules-check                   # tous les plugins — la garde d'avant-merge

python3 tools/rules/cyberpunk/convert-rulebook.py document/RULECyberpunkTCG_EN_2026-11-17.pdf --output /tmp/x.md --report
python3 tools/rules/cyberpunk/diff-rulebook.py ANCIEN.md NOUVEAU.md        # deux révisions, règle par règle
python3 tools/rules/cyberpunk/check-values.py document/RULE_Cyberpunk_TCG_EN_2026.md --print 8.6.4   # l'empreinte d'une règle à citer

php bin/console cyberpunk:rules:import --dry-run   # 11 chapitres, 680 règles ; make db l'enchaîne
php bin/console cyberpunk:decks:import --dry-run   # les listes de Resources/Decks et leur checklist ; --file=…
make cyberpunk-decks-import                        # make db, db-test et db-e2e l'enchaînent
make cyberpunk-decks-fetch ARGS="--limit=24"       # la communauté → Resources/Decks/community ; --sort=liked|recent, --refresh, --deck=UUID, --from=…
make cyberpunk-decks-import ARGS=--community       # ces listes-là en base, jamais par make db
make cyberpunk-game-init ARGS="--deck1='gig control GGY' --deck2='Hanako Control BBG' --seed=7"   # --seat1=human, --dry-run, --output=…

make cyberpunk-combos-index                        # l'index des chaînes, depuis les campagnes stockées ; --dry-run, --check ; jamais par make db
make cyberpunk-ast-census ARGS="--format=markdown --limit=0 --output=src/Plugin/CyberpunkTCG/document/ast/census.md"
php bin/console cyberpunk:ast:census --family=verbs --limit=0   # une famille ; --format=table|json|markdown
make cyberpunk-keywords-discover                                 # le garde d'entrée du dictionnaire des mots-clefs
php bin/console cyberpunk:keywords:discover --format=json       # --corpus, --dictionary ; n'écrit rien
make cyberpunk-ast-generate ARGS="--set=welcometonightcityretail"  # un CardAst par carte ; --card, --dry-run
make cyberpunk-ast-report ARGS="--set=welcometonightcityretail"    # nœuds unparsed et lignes non lues, par Set
make cyberpunk-ast-coverage                                      # réécrit la couverture suivie ; -check est son garde
make cyberpunk-values-cards                                      # les conversions des cartes, après un changement du corpus ; -check est son garde
php bin/console cyberpunk:interactions:report --format=markdown  # les clefs d'interaction, ce que l'index ne lit pas ; --graphs, --deck=
```

Les quatre premières tournent sur l'**HÔTE** — Python 3 standard, aucune dépendance, aucune base,
aucun conteneur ; la conversion lit le PDF par `pdftotext` et `pdfinfo` (poppler), et
`make rules-*` la saute en le disant s'ils manquent. Le détail de ce que les outils lisent et
refusent est dans `tools/rules/cyberpunk/README.md`. Le recensement, le garde et le compilateur tournent dans le
conteneur, sans base ni réseau.
