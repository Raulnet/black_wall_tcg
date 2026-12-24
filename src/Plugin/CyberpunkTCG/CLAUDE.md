# CLAUDE.md — plugin Cyberpunk TCG

Ce fichier est chargé **uniquement quand on travaille dans ce répertoire**. C'est tout le
mécanisme : travailler sur Riftbound charge la guidance de Riftbound, jamais celle-ci.

## Ce que ce plugin EST — un règlement, un corpus de cartes et un moteur

Un `document/`, une commande d'import du règlement et son parseur, chargés par `make db`, et le **corpus de cartes** : aucune des quatre
interfaces de plugin (`.agent/plugin.md`) ; son texte anglais est compilé hors ligne, et son moteur PHP (`Game/`) joue une partie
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
- **Les decks de la communauté sont sous `Resources/Decks/community/`**, que rien de ce qui lit les neuf listes ne voit :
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
- **Le moteur a son état, ses demandes et ses faits** : `Game/` est pur, sans Doctrine, Symfony ni Core (ADR 0662) —
  [son point d'entrée](document/engine/README.md).
- **La mise en place est la première règle du moteur**, jouée par sa boucle : pas imposés, réponse jugée par l'offre,
  fait — [la boucle](document/engine/README.md#la-boucle).
- **Le moteur tire tout son hasard d'un port à deux sources**, la graine ou une déclaration (ADR 0665) — [le
  hasard](document/engine/README.md#le-hasard).
- **Son tirage avec graine est reproduit en Rust**, prouvé par un vecteur suivi que `cyberpunk:chance:vector --check`
  garde — [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/1.3-le-contrat-du-tirage-seededchance-reproduit.md#livree).
- **Son contrat d'état se relit en Rust à l'octet** : `cyberpunk:state:export` exporte chaque état des parties mesurées
  et des fixtures, `make cyberpunk-rust-state-check` les relit et les réécrit —
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md#livree).
- **Ses faits se relisent en Rust à l'octet** : `cyberpunk:state:export` écrit à côté des états le journal de faits de
  chaque partie, `make cyberpunk-rust-fact-check` les relit et les réécrit —
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/2.1-les-faits-et-leur-application.md#livree).
- **Le Rust écrit ce même corpus, aux mêmes octets** : `make cyberpunk-state-export ENGINE=rust`, et les cinq contrôles
  sous la même option — [la fiche](../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/4.5-la-mesure-et-l-export-ecrits-par-le-rust.md#livree).
- **Ce que chaque siège voit de ces états est exporté** : `make cyberpunk-view-export` appelle la projection et le journal
  de l'écran pour chaque état et chaque siège, la référence à l'octet de la vue en Rust —
  [la fiche](../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/1.3-le-corpus-des-vues-ecrit-par-le-php.md#livree).
- **Ses cartes sont lues en Rust** : un export suivi de leurs CardAst et de leurs champs imprimés, écrit par le
  compilateur sans le moteur PHP et que `cyberpunk:cards:native --check` garde ; ce que le moteur PHP en lit est un
  contrôle à part, `cyberpunk:cards:vector` —
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md#livree).
- **Son moteur Rust répond par un contrat HTTP versionné**, quatre routes de jeu qui rendent ce que `Referee` et
  `GameMeasure` rendent, et six qu'E12 ajoute, toutes servies — [le contenu](document/engine/http.md),
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/1.5-le-contrat-http-du-service.md#livree).
- **Son moteur Rust se mesure contre le PHP par un harnais de parité** : `make cyberpunk-rust-parity` rejoue les parties
  mesurées et les fixtures, compare à l'octet chaque pas, offre, réponse et partie entière, et réécrit le registre suivi
  `resources/engine-parity/cyberpunk_tcg.json` — [le harnais](document/engine/README.md#le-harnais-de-parite),
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md#livree).
- **1 620 parties de plus sont comparées à l'octet, PHP contre Rust** : `make cyberpunk-rust-seeds` —
  [le résultat](document/engine/seeds.md).
- **Ses invariants d'état sont portés en Rust**, chaque message celui du PHP : `make cyberpunk-rust-invariant-check` —
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/2.2-les-invariants-de-l-etat.md#livree).
- **Ses demandes, ses offres et leur verdict se relisent en Rust à l'octet** : `make cyberpunk-rust-offer-check` —
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/2.3-les-offres-et-le-verdict-d-une-action.md#livree).
- **Son paiement est porté en Rust**, une fonction pure qu'appellent `play_unit`, `play_gear` et `call_legend`, prouvée sur chaque paiement des
  parties : `make cyberpunk-rust-pay-check` — [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/2.4-le-paiement.md#livree).
- **Sa mise en place, le début du tour, le Roll In, la vente d'une carte, une Unit ou un Gear joués, l'appel d'une
  Legend, une Legend jouée au field, la déclaration d'une attaque, la React Step, le combat, le Steal Step et le passage du tour sont portés en Rust** : jets, mélanges, mulligans, Legends
  dépensées, la Start Phase, `roll_in` et `roll_gig`,
  `sell_for_turn`, `play_unit` payé par son coût imprimé (sauf un coût qu'un effet change),
  `play_gear` équipé à son porteur (mêmes exceptions, et une ligne héritée non exécutée),
  `call_legend` payé 1 €$ (un appel qu'un effet rend gratuit est lu depuis la 3.25),
  `play_legend` et `go_solo` joués au field avec leurs Gears équipés et leur coût payé (un coût `go_solo` que le rival
  ou un effet à durée changerait est lu depuis la 3.25), `play_program` jugé, ses refus servis et un Program accepté
  servi (son texte en attente, 3.21 ; un coût qu'une ligne ou « your next Program » changerait est lu depuis la 3.25),
  `attack` déclaré et la React Step ouverte par `open_react_step` (les permissions d'attaque lues depuis la 3.27, ligne persistante comprise), la demande `react` offerte entière et
  `react_call_legend`, `block`, `react_play_program`, `react_activate` et `end_react_step` jugés et joués (un attaquant
  « can't be blocked » et {Blocker} donné par une ligne persistante sont lus depuis la 3.25), `activate` à la Main Phase jugé et joué
  (les coûts payés dans l'ordre imprimé, la carte dépensée — le porteur d'un Gear avec elle, ADR 0559 —, les déclencheurs
  `spend` entendus, l'effet ouvert aussitôt et la demande fermée, le contrôle de validité lisant les candidats depuis la
  3.20, un coût qu'un effet change et les lecteurs persistants de power lus depuis la 3.25, le combat retenu sur une
  marque servi depuis la 3.26), le pas `fight` servi (les powers comparées, les perdants — la power décide,
  des powers égales font perdre les deux —, chaque perdant vaincu par l'Unit adverse de power positive, ses Gears
  qui le suivent, une Legend vaincue retirée du jeu, la borne `next_time_this_turn` dépensée, l'attaque finie et la
  demande `main_phase` rouverte, les remplacements en attente ou rencontrant une défaite et le combat retenu sur une
  marque servis depuis la 3.26, les lecteurs persistants (combat gagné ou power) lus depuis la 3.25, l'interdiction
  de défaite lue depuis la 3.27, ligne persistante comprise), le Steal Step (`open_steal_step`,
  l'offre `steal`, les choix `steal_gig` et le déplacement groupé
  des dés, propriétaire et valeur conservés, remplacements déjà décidés appliqués, victoire d'overtime instantanée,
  remplacements nouveaux ou en attente servis depuis la 3.26, lecteurs persistants et `StealsFewer` lus depuis la
  3.25, les restrictions de vol lues depuis la 3.27, ligne persistante comprise), `pass_turn` et son obligation d'attaquer,
  `lose_lag`, `reset_turn_actions`, `begin_overtime`, `begin_turn`, servis par l'arbitre
  (`native/cyberpunk/src/referee/`, `native/cyberpunk/src/turn/`), les états que le PHP sert tous servis depuis la
  [4.1](../../../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md#livree) — les fiches
  [3.4](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.4-le-roll-in.md#livree),
  [3.5](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.5-passer-le-tour.md#livree),
  [3.6](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.6-vendre-une-carte.md#livree),
  [3.7](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.7-jouer-une-unit.md#livree),
  [3.8](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.8-jouer-un-gear.md#livree),
  [3.9](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.9-jouer-un-program.md#livree),
  [3.10](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.10-appeler-une-legend.md#livree),
  [3.11](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.11-une-legend-au-field.md#livree),
  [3.12](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.12-attaquer.md#livree),
  [3.13](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.13-la-react-step.md#livree),
  [3.14](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.14-le-combat.md#livree) et
  [3.15](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.15-le-vol-d-un-gig.md#livree), l'activation d'un effet portée par la
  [3.28](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.28-activer-un-effet.md#livree). La fin de partie est portée par la
  [3.16](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.16-la-fin-de-partie.md#livree) : `OvertimeWin` en module
  partagé (`native/cyberpunk/src/turn/overtime.rs`) et la concession (`native/cyberpunk/src/referee/concession.rs`),
  prouvée par son vecteur déclaré et servie par aucune route. Le comportement CPU
  `baseline` est porté par la [3.17](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.17-baseline-en-rust.md#livree) :
  les douze politiques de `Game/Policy/` en `native/cyberpunk/src/policy/`, prouvées par leur vecteur déclaré
  (33 offres, servis et refus) et servies par aucune route (branchement : 4.1/4.2). Le socle des effets est porté
  par la [3.18](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.18-le-socle-des-effets.md#livree) : la file et
  l'exécuteur de `Game/Effect/` en `native/cyberpunk/src/effect/` — `ask_effect_order`, `open_effect`,
  `order_effects` et `resolve_effect`, `optional_effect` (`apply_effect`,
  `decline_effect`), `ask_choice`, `resolve_instruction` passée over, `finish_effect`, `resume_main_phase` et
  `resume_react_step`, un effet sauté et sa cause (`SkippedEffect`, `SkippedGenre`) —, prouvés par le harnais et
  son vecteur déclaré (36 cas, `decline_effect` y compris, que le harnais ne rencontre jamais servi). Les
  conditions sont portées par la [3.19](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.19-les-conditions.md#livree) :
  les dix gestionnaires de `Game/Effect/Handler/*Condition.php` en `native/cyberpunk/src/effect/condition.rs`,
  lus à la tête d'`open_effect`, dans `ahead()` et dans les causes de `passed()` — prouvés par le harnais
  (28 334 comparées, 0 écart) et leur vecteur déclaré (92 cas, 92 verdicts servis, aucun refus — les lecteurs
  persistants de power que `CurrentPower::of()` lit servis depuis la 3.25, le combat retenu sur une marque depuis la
  3.26). Les cibles et les comptes sont portés par la
  [3.20](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.20-les-cibles-et-les-comptes.md#livree) :
  `choose_targets`, `choose_no_target`, `choose_option` et `choose_number` servis par l'offre, l'exécuteur
  et les réponses, `Counting`, `Counted`, `Designated`, `GigValues`, `TargetSpan` et `TargetRules` en
  `native/cyberpunk/src/effect/` (`targets.rs`, `target_rules.rs`, `gig_values.rs`, `counting.rs`,
  `designated.rs`), les douze formes de condition qui les demandaient servies — prouvés par le harnais
  (39 620 comparées, 0 écart, registre re-mesuré après le rebase sur la 3.29) et les vecteurs déclarés, `choose_no_target` (zéro occurrence au harnais,
  aveu nommé) couvert par le vecteur des effets ; relue en review : `seat_of` lit le contrôleur de zone
  (`GameState::controllerOf()`), jamais le propriétaire, chaque branche servie prouvée par un cas de vecteur
  discriminant ou une occurrence comptée. Les évènements entendus sont portés par la
  [3.29](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.29-les-evenements-entendus.md#livree) : `Seen`, `EventMatch`,
  `Hearing`, `Awaited` et `Triggered` de `Game/Effect/Event/` en `native/cyberpunk/src/effect/event/` et
  `native/cyberpunk/src/turn/triggering.rs` — les déclencheurs `{Play}`, `{Call}`, `{ATTACK}`, `{DEFEATED}` et ceux
  écrits en mots, les pas `start_of_turn_effects`, `end_of_turn_triggers` et `end_of_turn_effects`, les marques
  `first_time_each_turn` et rétrospectives, les lignes rencontrées pendantes ou sautées et nommées —, prouvés par le
  harnais et son vecteur déclaré (44 cas) ; les verbes du terrain sont portés par la
  [3.22](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.22-les-verbes-du-terrain.md#livree) :
  `ready`, `spend`, `defeat`, `gain_power`, `lose_power`, `give`, `have`, `equip`, `play`, `call` et le don de
  power commun `PowerGift` de `Game/Effect/Handler/` en `native/cyberpunk/src/effect/verbs.rs`, dispatchés par
  l'exécuteur (le « Give a friendly Unit these effects » compris) et révélés dans l'ordre des clefs du PHP —
  prouvés par le harnais (1 388/3 361 `resolve_instruction` comparées, 0 écart) et leur vecteur déclaré
  (28 cas, les branches à zéro occurrence au harnais — `equip` et `gain_power` verbes entiers — y compris) ;
  les verbes de zone sont portés par la
  [3.21](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.21-les-verbes-de-zone.md#livree) :
  `draw`, `discard`, `trash`, `bottom_deck`, `return`, `move`, `search`, `look_at`, `reveal` et le déplacement
  commun `Moves` de `Game/Effect/Handler/` en `native/cyberpunk/src/effect/zone_verbs.rs`, dispatchés par
  l'exécuteur et révélés dans l'ordre des clefs du PHP (`moved`, `afterPlayed`, `equipped`, `shown`) — une
  Legend déplacée retirée du jeu, les Gears suivant leur porteur, le bas de deck mélangé au hasard du jeu, le
  « Bottom-deck it after you play it » et son résidu au `finish_effect` —, et le texte d'un Program joué
  (`Triggered::played()`, proposition de la review 3.22) en `native/cyberpunk/src/effect/event/triggered.rs` et
  `native/cyberpunk/src/turn/program.rs`, qui conditionne `play_program`, `react_play_program` et le `play` par
  effet d'un Program — prouvés par le harnais (2 324/3 361 `resolve_instruction` comparées, 0 écart, les neuf
  lignes de verbes « migrées » sauf `move` à zéro occurrence) et leur vecteur déclaré (37 entrées depuis les
  reviews 3.21 : 35 cas servis, le verbe `move` entier et les branches à zéro occurrence au harnais y compris,
  et 2 cas d'erreur sous hasard déclaré — le mélange du bas de deck en cours de tour refuse avec l'exception
  exacte du PHP, `RefusedDraw` ou `UndeclaredDraw` selon le jet déclaré à l'état), la suite d'un Program joué
  en réaction étant prouvée par le cas `program-suite` du vecteur `react` (4 pas chaînés jusqu'à la reprise de
  la React Step) ;
  les verbes des Gigs et des Eddies sont portés par la
  [3.23](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.23-les-verbes-des-gigs-et-des-eddies.md#livree) :
  `steal`, `set`, `swap`, `reroll`, `adjust`, `increase`, `decrease` (`AdjustHandler`, la même classe pour les
  trois), `add`, `sell`, `pay` de `Game/Effect/Handler/` en `native/cyberpunk/src/effect/gigs.rs`, avec
  `GigMoves` en `effect/gig_moves.rs` et le `Moves::move` commun (main et Eddies area) de `effect/zone_verbs.rs`, port partagé avec la 3.21, dispatchés
  par l'exécuteur, le hasard de la partie threadé jusqu'au `reroll` et révélés dans l'ordre des clefs du PHP —
  prouvés par le harnais (3 163/3 361 `resolve_instruction` comparées, 0 écart, registre re-mesuré après le
  rebase sur la 3.21) et leur vecteur déclaré
  (29 cas, les branches à zéro occurrence au harnais — le `pay` entier, servi depuis la 3.26 après la levée de
  la garde de genre — y compris) ; les remplacements d'un `steal` y sont servis — déjà décidés dès la 3.23,
  nouveaux ou en attente depuis la 3.26 —, `StealsFewer` et les lecteurs persistants de power lus depuis la 3.25,
  le combat retenu sur une marque servi depuis la 3.26 ;
  les verbes de choix et de permission sont portés par la
  [3.24](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.24-les-verbes-de-choix-et-de-permission.md#livree) :
  `choose`, `use`, `ignore` et le gestionnaire `RestrictionHandler` que la modalité choisit — qui ÉCRIT
  l'interdiction, la permission ou l'obligation, sa lecture par un autre geste servie depuis la
  [3.27](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.27-les-restrictions.md#livree) — de
  `Game/Effect/Handler/` en `native/cyberpunk/src/effect/choice_verbs.rs`, dispatchés par l'exécuteur et
  révélés dans l'ordre des clefs du PHP (`chosen`, `used`, `ignored`, `restricted`) — prouvés par le
  harnais (3 361/3 361 `resolve_instruction` comparées, 0 écart, les lignes `attack`, `ignore` et `ready`
  « migrées ») et leur vecteur déclaré (28 cas — 22 pas, 3 offres, 3 réponses —, les verbes `choose` et
  `use` entiers, leurs demandes en amont et les formes de restriction à zéro occurrence au harnais —
  classe, `steal` + `cannot`, permission bornée au prochain attack dont le second bloc sous le choix
  `instead`, défaite épargnée, passive, `turn_played` — y compris) ;
  les effets persistants sont portés par la
  [3.25](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.25-les-effets-persistants.md#livree) :
  `Game/Effect/Persistent/` (`Persistents`, `ActivePersistent`, `PersistentPower`, `Gestures`, `Standing`,
  `StealsFewer`, `Placed`) et `Game/Effect/ProgramCost.php` en `native/cyberpunk/src/effect/persistent/` (nouveau :
  `mod.rs`, `reader.rs`, `power.rs`, `gestures.rs`, `cost.rs`, `steals.rs`), relus à chaque lecture de l'état — la
  power courante sous `PersistentPower::modifiers()` (conditions lues debout par `Standing::holds`, « for each » des
  Gears), `Gestures::winsFight()` dans `Fight::lost()`, `StealsFewer::of()` au vol, les coûts sous `ProgramCost::of()`
  et `Gestures::playCost()`/`played()`/`next()`, `callCost()`, `useCost()` (péage, minimum), `hasKeyword()`
  (imprimé, hérité, donné, eu) et `soloed()`, `inheritsUnexecuted()` — prouvés par le harnais (registre re-mesuré,
  0 écart) et leurs vecteurs, dont le vecteur déclaré `persistent-vector` (14 cas discriminants depuis la review,
  vérifiés en cassant chaque lecture) ; le lecteur ne sert que les formes que le recensement suivi épingle, toute
  forme hors de l'ensemble rendu « non porté » (garde défensive) ; ce que la 3.27 lit (permissions d'attaque lues
  par `Restrictions`, restrictions, interdictions de défaite), ligne persistante comprise, est servi depuis son
  rebase sur main, le combat retenu sur une marque et les remplacements étant servis depuis la 3.26 ;


  les remplacements sont portés par la
  [3.26](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.26-les-remplacements.md#livree) :
  `Replacements`, `ReplacementOrder`, `ReplacementForms`, `Action`, `Replaced` et `Pass` de
  `Game/Effect/Replacement/` en `native/cyberpunk/src/effect/replacement.rs` — la rencontre, le passage,
  l'ouverture, l'ordre entre plusieurs remplacements d'une même action (`order_replacements`,
  `apply_replacement`, ADR 0710, 0774, 0775), ce qui empêche (`prevents()`, E8/2.21, ADR 0528) et ce qui finit
  (`finished()`), le combat retenu sur une marque de défaite (`Attack::fought()`, 1.15, ADR 0880) —, prouvés par
  le harnais (les lignes `open_replacement`, `finish_effect`, `pay`, `order_replacements` et
  `apply_replacement` migrées, 0 écart) et leur vecteur déclaré (21 pas et 5 offres — 9 réponses acceptées,
  11 refusées —, dont le pas `ask_replacement_order` à zéro occurrence au harnais, aveu nommé, la chaîne
  `open-one` → `prevents-cannot` → `finished-applied` avec son jumeau refusé, la chaîne DEADMAN Transmitter
  jusqu'au bout sans « may » et l'ordre demandé pour une défaite par l'exécuteur et au premier passage du
  combat, review 3.26) ;
  les restrictions sont portées par la
  [3.27](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.27-les-restrictions.md#livree) :
  `Game/Effect/Restriction/` (`Restrictions`, `InForce`, `StealFilter`) en `native/cyberpunk/src/turn/restrictions.rs`,
  la lecture de place unique sur `native/cyberpunk/src/effect/paths.rs` — la restriction LUE par un autre geste
  (`Restrictions::forbids`, « can't attack », « can't ready », leur durée ; `PassRules`, `StealRules`/`StealFilter`,
  `Turn\Fight`, `turnable`, `AttackPermits::forbidding()`/`restricted()`/`obliged()` et les permissions `can` de
  `grants()`), y compris portée par une ligne persistante (`Restrictions::inForce()` sur `Persistents::active()`,
  livrée par la 3.25, lignes persistantes insérées avant les effets à durée dans l'ordre du PHP) et le nœud
  `delayed` (`EffectNodes::delayed()` : la forme bornée de `RestrictionHandler` et la création simple d'un
  `DelayedTrigger`) —, prouvés par le harnais après rebase sur main (registre re-mesuré : `answer` 12 320/12 320
  comparées dont les 47 `attack` autrefois refusées, `action/attack` 1 400/1 400, `effect_step/resolve_instruction`
  3 361/3 361, 0 écart) et leurs vecteurs déclarés (attack 27 cas, fight 39 pas, steal 47 cas, effects 26 pas),
  chaque branche servie épinglée par un cas discriminant vérifié en cassant le code ;
  l'activation d'un effet est portée par la
  [3.28](../../../docs/tasks/cyberpunk/E11-moteur-rust/3.28-activer-un-effet.md#livree) : `ActivateRules`, `QuickRules`
  (sa branche `react_activate`, le field et le Legends area, ADR 0801, ADR 0810) et `ActivateAnEffect` en
  `native/cyberpunk/src/turn/activate_rules.rs` et `native/cyberpunk/src/turn/activate.rs` — les refus servis, la forme
  canonique de la désignation de ligne exigée (`Offer::judge()`, review 3.28), le contrôle de validité lisant les
  candidats depuis la 3.20 (`EffectOffer::possible()` réutilisé), les coûts payés dans l'ordre
  imprimé, la carte dépensée, les déclencheurs `spend` entendus, l'effet ouvert aussitôt, la carte lue par son
  contrôleur (zone contrôlée, jamais le propriétaire) —, prouvés par le harnais (392 activations comparées, 0 écart)
  et son vecteur déclaré (28 cas, dont le cas contrôleur/propriétaire discriminant) ;
  les restrictions que la lecture des candidats rencontre sont lues depuis la 3.27, ligne persistante comprise ;
  le moteur est servi par les routes de jeu depuis la
  [4.1](../../../docs/tasks/cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md#livree) :
  l'offre entière de la demande `main_phase` (`TurnOffer::offer()` en `native/cyberpunk/src/turn/main_phase_offer.rs`,
  les candidats des sept règles jugés par le refus de chacune, triés par identifiant), l'état au repos (`advance`
  rend `{"step":null,"skipped":[],"state":…}`, `legal-actions` `{"offer":null}`) et `answer` sans demande (le
  refus `nothing_asked`, règle `7.4` au tour 0, `8.1` ensuite), une garde où le PHP lève sur le même état rendue
  `400 bad_request` avec son message (`Guard::Raised`, famille « paths » prouvée par les cas d'erreur du
  vecteur `restrictions`) — prouvés par le harnais (registre re-mesuré : `legal-actions` 12 436/12 436 dont les
  5 749 `main_phase` (5 694 autrefois refusées), famille `rest` 12 436 comparées, 0 écart) et les vecteurs (20 offres
  `main_phase` du vecteur `activate`, 68 offres ajoutées aux vecteurs de tour, le vecteur `main-phase` : 15 cas
  sur cartes réelles avec contre-cas et le balayage des 63 cartes hors listes (118 offres, 0 non servie), le
  vecteur `restrictions` (20 cas dont 10 erreurs rendues par le PHP) et le `rest-vector` (5 cas) ; les autres gardes
  rendent [`400 invalid_state` ou `unserved_form`](document/engine/http.md#erreurs-nommees), et aucune route ne répond `501`.
- **Une partie entière se joue en Rust sans aller-retour avec le PHP** : `POST /cyberpunk_tcg/play` lit deux listes, les
  tient à 7.3 et joue jusqu'au résultat, l'empreinte étant celle du PHP —
  [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md#livree).
- **Le PHP joue une partie sur le Rust par le contrat du Core** (`NativeGameEngineInterface`, fourni par
  `Native/CyberpunkNativeGameEngine`) : `cyberpunk:game:measure --engine=rust`, `--seed=N` pour une seule ; les sessions
  y passent par défaut, sauf sous `CYBERPUNK_SESSION_ENGINE=php` ([le réglage](document/engine/README.md#le-reglage-des-sessions)) — [la fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/4.3-le-pont-php.md#livree).
- **Les 81 parties de référence et leurs mises en place se jouent en Rust à l'octet**, tenues par `make
  cyberpunk-game-measure-check ENGINE=rust` contre `measure.md`, que les deux moteurs écrivent aux mêmes octets — [le garde](document/engine/README.md#le-garde-rust), [la
  fiche](../../../docs/tasks/cyberpunk/E11-moteur-rust/5.1-les-81-parties-a-l-octet-en-rust.md#livree). **Le moteur PHP
  fait foi, le Rust joue les sessions par défaut** ; ce qui manque pour le retirer est
  [E12](../../../docs/tasks/cyberpunk/E11-moteur-rust/README.md#reste-pour-e12).
- **Ce qui lit encore le moteur PHP hors de `Game/`** se recompte par `make cyberpunk-engine-readers`, avec la fiche d'E12
  qui le traite ; un nouvel import sans fiche fait rougir le garde — [le rapport](document/engine/retrait.md).
- **Un scénario d'un test du moteur s'écrit en un cas JSON** que le Rust rejouera, tenu par `Schema/ScenarioSchema` —
  [le format](document/engine/scenario.md).
- **La vitesse des deux moteurs se mesure sur les mêmes parties** : `cyberpunk:game:measure --speed=N`, avec
  `--engine=rust` pour le moteur Rust seul, le service seul et la partie vue de PHP, les deux premiers annoncés par
  l'en-tête `Server-Timing` (ADR 0889) ; `--no-fingerprint` joue ces parties sans leur empreinte, comme une simulation
  (ADR 0894) — [le débit publié et ce qui le limite](document/engine/speed.md).
- **Le moteur lit un deck sans base** : le port du corpus imprimé servi par `Cards/cards.json`, une liste lue en trois
  Legends et un main deck tenus à 7.3, et l'état d'origine d'une partie — [le deck d'une
  partie](document/engine/README.md#le-deck).
- **L'état du moteur a un contrat versionné**, 1.15, qui porte le tour, le pas de sa phase, les effets, leurs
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
- **Un effet en attente se résout par la file et l'exécuteur** (`Game/Effect/`), une instruction par pas imposé, ce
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
- **Une partie entière se joue pas par pas** (`Game/Turn/`) : la Start Phase, la phase principale — vente, appel d'une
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
- **`cyberpunk:game:measure` mesure la mise en place puis la partie entière** sans base sur toutes les paires de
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
| un **impact** (diff × citations) | rien ne cite un numéro de ce règlement |
| un **recensement des citations** | une première ligne de `src/` qui cite un numéro de ce règlement |
| une **normalisation** « une règle = une ligne » | rien : la conversion écrit déjà une entrée par ligne |

## Les commandes

```bash
make rules-index GAME=cyberpunk    # convertit le PDF, régénère l'index ET les 11 chapitres
make rules-check GAME=cyberpunk    # les quatre gardes de ce plugin
make rules-check                   # tous les plugins — la garde d'avant-merge

python3 tools/rules/cyberpunk/convert-rulebook.py document/RULECyberpunkTCG_EN_2026-11-17.pdf --output /tmp/x.md --report
python3 tools/rules/cyberpunk/diff-rulebook.py ANCIEN.md NOUVEAU.md        # deux révisions, règle par règle

php bin/console cyberpunk:rules:import --dry-run   # 11 chapitres, 680 règles ; make db l'enchaîne
php bin/console cyberpunk:decks:import --dry-run   # les listes de Resources/Decks et leur checklist ; --file=…
make cyberpunk-decks-import                        # make db, db-test et db-e2e l'enchaînent
make cyberpunk-decks-fetch ARGS="--limit=24"       # la communauté → Resources/Decks/community ; --sort=liked|recent, --refresh, --deck=UUID, --from=…
make cyberpunk-decks-import ARGS=--community       # ces listes-là en base, jamais par make db
make cyberpunk-game-init ARGS="--deck1='gig control GGY' --deck2='Hanako Control BBG' --seed=7"   # --seat1=human, --dry-run, --output=…

make cyberpunk-ast-census ARGS="--format=markdown --limit=0 --output=src/Plugin/CyberpunkTCG/document/ast/census.md"
php bin/console cyberpunk:ast:census --family=verbs --limit=0   # une famille ; --format=table|json|markdown
make cyberpunk-keywords-discover                                 # le garde d'entrée du dictionnaire des mots-clefs
php bin/console cyberpunk:keywords:discover --format=json       # --corpus, --dictionary ; n'écrit rien
make cyberpunk-ast-generate ARGS="--set=welcometonightcityretail"  # un CardAst par carte ; --card, --dry-run
make cyberpunk-ast-report ARGS="--set=welcometonightcityretail"    # nœuds unparsed et lignes non lues, par Set
make cyberpunk-ast-coverage                                      # réécrit la couverture suivie ; -check est son garde
php bin/console cyberpunk:interactions:report --format=markdown  # les clefs d'interaction, ce que l'index ne lit pas ; --graphs, --deck=
```

Les quatre premières tournent sur l'**HÔTE** — Python 3 standard, aucune dépendance, aucune base,
aucun conteneur ; la conversion lit le PDF par `pdftotext` et `pdfinfo` (poppler), et
`make rules-*` la saute en le disant s'ils manquent. Le détail de ce que les outils lisent et
refusent est dans `tools/rules/cyberpunk/README.md`. Le recensement, le garde et le compilateur tournent dans le
conteneur, sans base ni réseau.
