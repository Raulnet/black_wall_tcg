# Index des tasks — one-piece

Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans `make docs-check`. L'index de tous les chantiers est [`docs/tasks/INDEX.md`](../INDEX.md) ; la feuille de route de celui-ci, [`ROADMAP.md`](ROADMAP.md).

## Bilan

| Étape | Livrées | En cours |
|---|---|---|
| One Piece — E0 : Règlement | 13/17 | 0 |
| One Piece — E1 : Corpus et mots-clefs | 34/37 | 0 |
| One Piece — E2 : Construction de deck | 22/22 | 0 |
| One Piece — E3 : Analyse de deck | 16/16 | 0 |
| One Piece — E4 : Compilateur | 66/66 | 0 |
| One Piece — E5 : Moteur | 109/109 | 0 |
| One Piece — E6 : Plateau | 62/62 | 0 |
| One Piece — E8 : Graphe d'interaction | 10/10 | 0 |
| One Piece — E9 : Design de l'analyse | 1/1 | 0 |
| **Total** | **333/340** | **0** |

## one-piece

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E0 | le règlement officiel de One Piece Card Game est dans `src/Plugin/OnePieceCardGame/document/`, chargé en base par `onepiece:rules:import` (câblé dans `make db`), indexé par numéro et découpé par chapitre, avec le `CLAUDE.md` du plugin qui dit comment le chercher. | 13/17 | [README](E0-reglement/README.md) |
| E1 | chaque carte de One Piece Card Game est une ligne `cards` + `cards_one_piece` (CTI), rattachée à son Set, importée de façon idempotente, navigable par `/cards`, et chaque mot-clef qu'elle imprime est déclaré dans un dictionnaire fermé du plugin. | 34/37 | [README](E1-corpus-et-mots-clefs/README.md) |
| E2 | un deck de One Piece Card Game se construit à l'écran ou s'importe d'une liste, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format. | 22/22 | [README](E2-construction-de-deck/README.md) |
| E3 | un deck se mesure par des KPI hypergéométriques propres au plugin, situés dans une ligne de base de corpus suivie (`resources/deck-baseline/one_piece.json`). | 16/16 | [README](E3-analyse-de-deck/README.md) |
| E4 | le texte de règle de chaque carte est compilé hors ligne, de façon déterministe, en connaissance structurée validée par un schéma versionné — le pendant du `CardAst` de Riftbound, écrit pour ce jeu. | 66/66 | [README](E4-compilateur/README.md) |
| E5 | une partie de One Piece Card Game à deux joueurs se joue CPU contre CPU du Setup à la victoire, par les trois contrats de siège du Core, avec un état sérialisé et versionné. | 109/109 | [README](E5-moteur/README.md) |
| E6 | un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session existantes. | 62/62 | [README](E6-plateau/README.md) |
| E8 | un deck de One Piece Card Game a son graphe d'interaction : les cartes qui fournissent une chose, celles qui la demandent, et la clef qui les relie. | 10/10 | [README](E8-graphe-d-interaction/README.md) |
| E9 | l'analyse d'un deck One Piece se lit, d'après le design déposé, sur la fiche du deck et dans le tiroir de son constructeur. | 1/1 | [README](E9-design-de-l-analyse/README.md) |

### One Piece — E0 : Règlement

- [x] [1.1](E0-reglement/1.1-le-reglement-en-markdown-une-entree-par-ligne.md) — Le règlement en markdown, une entrée par ligne · V1
- [x] [1.1.1](E0-reglement/1.1.1-rules-mk-la-recette-qui-garde-la-conversion.md) — `rules.mk`, la recette qui garde la conversion · V1
- [x] ~~[1.1.2](E0-reglement/1.1.2-le-reglement-sans-ligne-vide-entre-deux-entrees.md) — Le règlement sans ligne vide entre deux entrées~~ · V1 — abandonnée : livrée puis annulée le jour même : sans ligne vide, l'aperçu markdown fond toutes les règles en un paragraphe (Raulnet : « on a perdu les retours à la ligne entre chaque règle »)
- [x] [1.1.3](E0-reglement/1.1.3-les-numeros-du-reglement-s-ecrivent-a-points.md) — Les numéros du règlement s'écrivent à points · V1
- [x] [1.2](E0-reglement/1.2-la-locale-de-reference-d-un-reglement-est-sur-game.md) — La locale de référence d'un règlement est sur `game` · V1
- [x] [1.3](E0-reglement/1.3-rulereferenceextractorinterface-la-grammaire-des-renvois-appartient-au-plugin.md) — `RuleReferenceExtractorInterface`, la grammaire des renvois appartient au plugin · V1
- [x] [2.1](E0-reglement/2.1-onepiecerulebookparser.md) — `OnePieceRulebookParser` · V2
- [x] [2.2](E0-reglement/2.2-onepiecerulereferenceextractor.md) — `OnePieceRuleReferenceExtractor` · V2
- [x] [2.3](E0-reglement/2.3-index-rulebook-l-index-par-numero.md) — `index-rulebook.py`, l'index par numéro · V2
- [x] [2.4](E0-reglement/2.4-split-rulebook-un-fichier-par-chapitre.md) — `split-rulebook.py`, un fichier par chapitre · V2
- [x] ~~[3.1](E0-reglement/3.1-les-ancetres-d-une-regle-se-lisent-de-son-parent.md) — Les ancêtres d'une règle se lisent de son parent~~ · V3 — abandonnée : ADR 0183 : les numéros du règlement One Piece s'écrivent à points, le code commun n'a plus à changer pour ce jeu
- [x] [4.1](E0-reglement/4.1-onepiece-rules-import.md) — `onepiece:rules:import` · V4
- [x] ~~[4.2](E0-reglement/4.2-rules-mk-la-recette-du-reglement.md) — `rules.mk`, la recette du règlement~~ · V4 — abandonnée : sans objet : la recette est née avec la 1.1.1, a reçu l'index (2.3) et le découpage (2.4), et la 2.4 a réécrit son en-tête au présent ; il ne reste rien à livrer
- [x] [5.1](E0-reglement/5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md) — `/rules` et l'API servent la locale de référence du jeu · V5
- [x] ~~[5.1.1](E0-reglement/5.1.1-un-numero-a-tirets-s-adresse-et-s-affiche.md) — Un numéro à tirets s'adresse et s'affiche~~ · V5 — abandonnée : ADR 0183 : les numéros du règlement One Piece s'écrivent à points, le code commun n'a plus à changer pour ce jeu ; ce qui en reste vrai est la 5.1.2
- [x] [5.1.2](E0-reglement/5.1.2-l-ecran-des-regles-sert-un-reglement-qui-n-est-pas-en-anglais.md) — L'écran des règles sert un règlement qui n'est pas en anglais · V5
- [x] [5.2](E0-reglement/5.2-le-guide-de-recherche-du-plugin.md) — Le guide de recherche du plugin · V5

### One Piece — E1 : Corpus et mots-clefs

- [x] [0.1](E1-corpus-et-mots-clefs/0.1-la-source-des-cartes-mesuree-sur-un-set.md) — La source des cartes, mesurée sur un Set · V0
- [x] [0.2](E1-corpus-et-mots-clefs/0.2-ce-que-le-core-suppose-de-riftbound-pour-les-cartes.md) — Ce que le Core suppose de Riftbound pour les cartes · V0
- [x] [1.1](E1-corpus-et-mots-clefs/1.1-cardonepiece-et-sa-table.md) — `CardOnePiece` et sa table · V1
- [x] [1.2](E1-corpus-et-mots-clefs/1.2-le-schema-du-corpus-normalise.md) — Le schéma du corpus normalisé · V1
- [x] [1.2.1](E1-corpus-et-mots-clefs/1.2.1-le-corpus-dit-la-langue-d-une-carte.md) — Le corpus dit la langue d'une carte · V1
- [x] [1.3](E1-corpus-et-mots-clefs/1.3-le-dictionnaire-ferme-des-mots-clefs.md) — Le dictionnaire fermé des mots-clefs · V1
- [x] [1.3.1](E1-corpus-et-mots-clefs/1.3.1-le-dictionnaire-des-mots-clefs-porte-la-forme-anglaise.md) — Le dictionnaire des mots-clefs porte la forme anglaise · V1
- [x] [1.4](E1-corpus-et-mots-clefs/1.4-card-legality-porte-restreinte-et-paire-interdite.md) — `card_legality` porte « restreinte » et « paire interdite » · V1
- [x] ~~[1.5](E1-corpus-et-mots-clefs/1.5-la-couche-de-design-ink-panel-entre-dans-le-depot.md) — La couche de design Ink Panel entre dans le dépôt~~ · V1 — abandonnée : ADR 0184 : Ink Panel n'habille que le plateau en partie ; la couche entre dans le dépôt avec le plateau (E6), pas avec le corpus
- [x] [1.6](E1-corpus-et-mots-clefs/1.6-cardcataloginterface-le-catalogue-de-cartes-d-un-jeu.md) — `CardCatalogInterface`, le catalogue de cartes d'un jeu · V1
- [x] [2.1](E1-corpus-et-mots-clefs/2.1-onepiececardnormalizer.md) — `OnePieceCardNormalizer` · V2
- [x] [2.1.1](E1-corpus-et-mots-clefs/2.1.1-onepiececardlistpage-une-page-de-la-liste-officielle.md) — `OnePieceCardListPage`, une page de la liste officielle · V2
- [x] [2.1.2](E1-corpus-et-mots-clefs/2.1.2-le-brut-1-1-la-serie-d-une-impression-et-sa-note.md) — Le brut 1.1, la série d'une impression et sa note · V2
- [x] [2.1.3](E1-corpus-et-mots-clefs/2.1.3-le-normaliseur-tient-le-corpus-entier.md) — Le normaliseur tient le corpus entier · V2
- [x] [2.1.4](E1-corpus-et-mots-clefs/2.1.4-une-reimpression-divergente-est-rattachee-et-rapportee.md) — Une réimpression divergente est rattachée et rapportée · V2
- [x] [2.1.5](E1-corpus-et-mots-clefs/2.1.5-onepiececardlistpage-lit-une-page-anglaise.md) — `OnePieceCardListPage` lit une page anglaise · V2
- [x] [2.1.6](E1-corpus-et-mots-clefs/2.1.6-le-normaliseur-complete-le-corpus-par-la-recolte-anglaise.md) — Le normaliseur complète le corpus par la récolte anglaise · V2
- [x] [2.2](E1-corpus-et-mots-clefs/2.2-onepiecekeywordextractor.md) — `OnePieceKeywordExtractor` · V2
- [x] [2.3](E1-corpus-et-mots-clefs/2.3-onepiececardimagedownloader.md) — `OnePieceCardImageDownloader` · V2
- [x] [2.4](E1-corpus-et-mots-clefs/2.4-onepiececardfilter.md) — `OnePieceCardFilter` · V2
- [x] [3.1](E1-corpus-et-mots-clefs/3.1-onepiececardimporter.md) — `OnePieceCardImporter` · V3
- [x] [3.1.1](E1-corpus-et-mots-clefs/3.1.1-une-ligne-par-impression-et-les-sets-du-selecteur.md) — Une ligne par impression, et les Sets du sélecteur · V3
- [x] [3.2](E1-corpus-et-mots-clefs/3.2-onepiececardcatalog.md) — `OnePieceCardCatalog` · V3
- [x] [4.1](E1-corpus-et-mots-clefs/4.1-onepiece-cards-fetch.md) — `onepiece:cards:fetch` · V4
- [x] [4.1.1](E1-corpus-et-mots-clefs/4.1.1-onepiece-cards-fetch-recolte-les-sets-absents.md) — `onepiece:cards:fetch` récolte les Sets absents · V4
- [x] [4.1.2](E1-corpus-et-mots-clefs/4.1.2-le-corpus-recupere-les-numeros-manquants-bases-anglaises-et-liste-asia-en.md) — Le corpus récupère les numéros manquants : bases anglaises et liste asia-en · V4
- [x] [4.1.3](E1-corpus-et-mots-clefs/4.1.3-les-deux-cartes-a-impression-francaise-illisible-et-les-crochets-d-asia-en.md) — Les deux cartes à impression française illisible, et les crochets d'asia-en · V4
- [x] [4.2](E1-corpus-et-mots-clefs/4.2-onepiece-game-create.md) — `onepiece:game:create` · V4
- [x] [4.3](E1-corpus-et-mots-clefs/4.3-onepiece-keywords-discover.md) — `onepiece:keywords:discover` · V4
- [x] [4.4](E1-corpus-et-mots-clefs/4.4-onepiece-cards-import.md) — `onepiece:cards:import` · V4
- [x] [4.5](E1-corpus-et-mots-clefs/4.5-cards-delegue-au-catalogue-du-jeu.md) — `/cards` délègue au catalogue du jeu · V4
- [x] [4.5.1](E1-corpus-et-mots-clefs/4.5.1-cards-n-offre-que-les-options-du-jeu-choisi.md) — `/cards` n'offre que les options du jeu choisi · V4
- [x] [5.1](E1-corpus-et-mots-clefs/5.1-cards-navigue-le-corpus-one-piece.md) — `/cards` navigue le corpus One Piece · V5
- [x] ~~[5.1.1](E1-corpus-et-mots-clefs/5.1.1-la-notation-ink-panel-mots-clefs-et-couleurs.md) — La notation Ink Panel, mots-clefs et couleurs~~ · V5 — abandonnée : ADR 0184 : Ink Panel n'habille que le plateau en partie ; les mots-clefs liés à leur règle restent dus par la 5.1, en Neon Rift
- [x] ~~[5.1.2](E1-corpus-et-mots-clefs/5.1.2-la-modale-d-apercu-de-carte-dans-la-planche.md) — La modale d'aperçu de carte dans la planche~~ · V5 — abandonnée : ADR 0184 : Ink Panel n'habille que le plateau en partie ; la modale d'aperçu reste celle de la plateforme
- [x] [5.1.3](E1-corpus-et-mots-clefs/5.1.3-cards-dit-la-langue-d-une-carte.md) — `/cards` dit la langue d'une carte · V5
- [x] [5.1.4](E1-corpus-et-mots-clefs/5.1.4-un-mot-clef-s-affiche-dans-la-langue-de-sa-carte.md) — Un mot-clef s'affiche dans la langue de sa carte · V5

### One Piece — E2 : Construction de deck

- [x] [1.1](E2-construction-de-deck/1.1-la-legalite-d-un-deck-se-resout-par-jeu.md) — La légalité d'un deck se résout par jeu · V1
- [x] [1.2](E2-construction-de-deck/1.2-les-sections-d-un-deck-one-piece-et-son-format-de-liste.md) — Les sections d'un deck One Piece, son format de liste · V1
- [x] [1.3](E2-construction-de-deck/1.3-les-cartes-qui-modifient-la-construction.md) — Les cartes qui modifient la construction, en liste suivie · V1
- [x] [1.4](E2-construction-de-deck/1.4-deckbuilderinterface-le-constructeur-de-deck-d-un-jeu.md) — `DeckBuilderInterface`, le constructeur de deck d'un jeu · V1
- [x] [1.5](E2-construction-de-deck/1.5-la-feuille-du-constructeur-one-piece-entre-dans-le-depot.md) — La feuille du constructeur One Piece entre dans le dépôt · V1
- [x] [2.1](E2-construction-de-deck/2.1-onepiecedecklistparser.md) — `OnePieceDeckListParser` · V2
- [x] [2.1.1](E2-construction-de-deck/2.1.1-le-format-de-liste-de-onepiecetopdecks.md) — Le format de liste de onepiecetopdecks · V2
- [x] [2.2](E2-construction-de-deck/2.2-onepiececopylimit.md) — `OnePieceCopyLimit` · V2
- [x] [2.3](E2-construction-de-deck/2.3-onepiecedeckverdict.md) — `OnePieceDeckVerdict` · V2
- [x] [3.1](E2-construction-de-deck/3.1-onepiecedecklegality.md) — `OnePieceDeckLegality` · V3
- [x] [3.2](E2-construction-de-deck/3.2-onepiecedeckimporter.md) — `OnePieceDeckImporter` · V3
- [x] [3.3](E2-construction-de-deck/3.3-onepiecebuildcatalog.md) — `OnePieceBuildCatalog` · V3
- [x] [3.4](E2-construction-de-deck/3.4-onepiecedeckmutator.md) — `OnePieceDeckMutator` · V3
- [x] [3.5](E2-construction-de-deck/3.5-onepiecedeckserializer.md) — `OnePieceDeckSerializer` · V3
- [x] [3.6](E2-construction-de-deck/3.6-onepieceimportreview.md) — `OnePieceImportReview` · V3
- [x] [4.1](E2-construction-de-deck/4.1-onepiece-decks-import.md) — `onepiece:decks:import` · V4
- [x] [4.2](E2-construction-de-deck/4.2-l-api-du-constructeur-one-piece.md) — L'API du constructeur One Piece · V4
- [x] [5.1](E2-construction-de-deck/5.1-decks-et-la-page-d-un-deck-pour-one-piece.md) — `/decks` lit un deck One Piece · V5
- [x] [5.2](E2-construction-de-deck/5.2-l-ecran-du-constructeur-one-piece.md) — L'écran du constructeur One Piece · V5
- [x] [5.2.1](E2-construction-de-deck/5.2.1-les-listes-set-et-mot-clef-du-constructeur.md) — Les listes Set et mot-clef du constructeur · V5
- [x] [5.3](E2-construction-de-deck/5.3-l-import-d-une-liste-dans-le-constructeur.md) — L'import d'une liste dans le constructeur · V5
- [x] [5.4](E2-construction-de-deck/5.4-le-constructeur-montre-l-analyse-du-deck.md) — Le constructeur montre l'analyse du deck · V5

### One Piece — E3 : Analyse de deck

- [x] [1.1](E3-analyse-de-deck/1.1-deckanalyseresult-payloads-le-champ-opaque-d-un-second-jeu.md) — `DeckAnalyseResult::$payloads`, le champ opaque d'un second jeu · V1
- [x] [1.2](E3-analyse-de-deck/1.2-le-modele-de-jeu-de-l-analyse.md) — Le modèle de jeu de l'analyse · V1
- [x] [2.1](E3-analyse-de-deck/2.1-onepiecedeckpopulation.md) — `OnePieceDeckPopulation` · V2
- [x] [2.2](E3-analyse-de-deck/2.2-onepieceturnmodel.md) — `OnePieceTurnModel` · V2
- [x] [2.3](E3-analyse-de-deck/2.3-onepiecedrawkpi.md) — `OnePieceDrawKpi` · V2
- [x] [2.4](E3-analyse-de-deck/2.4-onepiecedonkpi.md) — `OnePieceDonKpi` · V2
- [x] [2.5](E3-analyse-de-deck/2.5-onepiecedefensekpi.md) — `OnePieceDefenseKpi` · V2
- [x] [2.6](E3-analyse-de-deck/2.6-onepiecelifekpi.md) — `OnePieceLifeKpi` · V2
- [x] [2.7](E3-analyse-de-deck/2.7-onepiececompositionkpi.md) — `OnePieceCompositionKpi` · V2
- [x] [2.8](E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md) — Les KPI qui lisent l'effet compilé, premier lot · V2
- [x] [2.9](E3-analyse-de-deck/2.9-les-kpi-qui-lisent-l-effet-compile-second-lot.md) — Les KPI qui lisent l'effet compilé, second lot · V2
- [x] [2.10](E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md) — Les trois corrections de l'analyse par l'effet · V2
- [x] [3.1](E3-analyse-de-deck/3.1-onepiecedeckanalyse.md) — `OnePieceDeckAnalyse` · V3
- [x] [4.1](E3-analyse-de-deck/4.1-make-db-analyse-les-decks-one-piece.md) — `make db` analyse les decks One Piece · V4
- [x] [4.2](E3-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-one-piece.md) — La ligne de base de corpus de One Piece · V4
- [x] [5.1](E3-analyse-de-deck/5.1-les-limites-de-l-analyse.md) — Les limites de l'analyse · V5

### One Piece — E4 : Compilateur

- [x] [0.1](E4-compilateur/0.1-la-recolte-anglaise-complete.md) — La récolte anglaise complète · V0
- [x] [0.2](E4-compilateur/0.2-le-recensement-des-formes-du-texte-anglais.md) — Le recensement des formes du texte anglais · V0
- [x] [1.1](E4-compilateur/1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md) — Le corpus porte la face anglaise de chaque carte · V1
- [x] [1.2](E4-compilateur/1.2-cardast-schema-json.md) — `CardAst.schema.json` · V1
- [x] [1.2.1](E4-compilateur/1.2.1-cardast-schema-json-1-2.md) — `CardAst.schema.json` 1.2 · V1
- [x] [1.3](E4-compilateur/1.3-les-dictionnaires-fermes-du-compilateur.md) — Les dictionnaires fermés du compilateur · V1
- [x] [1.3.1](E4-compilateur/1.3.1-les-dictionnaires-apres-le-schema-et-le-lexique.md) — Les dictionnaires après le schéma et le lexique · V1
- [x] [1.4](E4-compilateur/1.4-le-lexique-anglais.md) — Le lexique anglais · V1
- [x] [1.4.1](E4-compilateur/1.4.1-le-lexique-apres-le-lexeur-le-segmenteur-et-les-selecteurs.md) — Le lexique après le lexeur, le segmenteur et les sélecteurs · V1
- [x] [1.4.2](E4-compilateur/1.4.2-le-lexique-apres-le-parseur-d-instructions.md) — Le lexique après le parseur d'instructions · V1
- [x] [1.4.3](E4-compilateur/1.4.3-le-lexique-apres-le-schema-1-2.md) — Le lexique après le schéma 1.2 · V1
- [x] [2.1](E4-compilateur/2.1-onepiecetextlexer.md) — `OnePieceTextLexer` · V2
- [x] [2.2](E4-compilateur/2.2-onepieceeffectsegmenter.md) — `OnePieceEffectSegmenter` · V2
- [x] [2.3](E4-compilateur/2.3-onepieceselectorparser.md) — `OnePieceSelectorParser` · V2
- [x] [2.3.1](E4-compilateur/2.3.1-le-parseur-de-selecteurs-apres-le-parseur-d-instructions.md) — Le parseur de sélecteurs après le parseur d'instructions · V2
- [x] [2.3.2](E4-compilateur/2.3.2-le-parseur-de-selecteurs-sur-le-schema-1-2.md) — Le parseur de sélecteurs sur le schéma 1.2 · V2
- [x] [2.4](E4-compilateur/2.4-onepieceinstructionparser.md) — `OnePieceInstructionParser` · V2
- [x] [2.4.1](E4-compilateur/2.4.1-le-parseur-d-instructions-l-acteur-la-cause-la-zone.md) — Le parseur d'instructions : l'acteur, la cause, la zone objet · V2
- [x] [2.4.2](E4-compilateur/2.4.2-le-parseur-d-instructions-l-alternative-et-les-valeurs-calculees.md) — Le parseur d'instructions : l'alternative et les valeurs calculées · V2
- [x] [2.4.3](E4-compilateur/2.4.3-les-conditions-de-l-attaque-et-les-formes-longues-d-un-mot-clef.md) — Les conditions de l'attaque et les formes longues d'un mot-clef · V2
- [x] [2.5](E4-compilateur/2.5-onepiececostparser.md) — `OnePieceCostParser` · V2
- [x] [3.1](E4-compilateur/3.1-onepieceastassembler.md) — `OnePieceAstAssembler` · V3
- [x] [3.1.1](E4-compilateur/3.1.1-l-assembleur-et-les-rapports-sur-le-schema-1-2.md) — L'assembleur et les rapports sur le schéma 1.2 · V3
- [x] [3.2](E4-compilateur/3.2-onepieceastvalidator.md) — `OnePieceAstValidator` · V3
- [x] [4.1](E4-compilateur/4.1-onepiece-ast-generate.md) — `onepiece:ast:generate` · V4
- [x] [4.2](E4-compilateur/4.2-les-trois-rapports-du-compilateur.md) — Les trois rapports du compilateur · V4
- [x] [4.3](E4-compilateur/4.3-le-fichier-de-couverture-suivi.md) — Le fichier de couverture suivi · V4
- [x] [4.3.1](E4-compilateur/4.3.1-le-registre-par-carte.md) — Le registre par carte · V4
- [x] [4.3.2](E4-compilateur/4.3.2-les-gardes-de-couverture-recompilent.md) — Les gardes de couverture recompilent · V4
- [x] [5.1](E4-compilateur/5.1-op-01-le-set-temoin.md) — `OP-01`, le Set témoin · V5
- [x] [5.1.0](E4-compilateur/5.1.0-op-01-rejoue-sur-le-schema-1-2.md) — `OP-01` rejoué sur le schéma 1.2 · V5
- [x] [5.1.1](E4-compilateur/5.1.1-op-02.md) — `OP-02` · V5
- [x] [5.1.2](E4-compilateur/5.1.2-les-cartes-des-quatre-decks.md) — Les cartes des quatre decks · V5
- [x] [5.1.3](E4-compilateur/5.1.3-la-montee-1-7-et-les-dernieres-cartes-des-decks.md) — La montée 1.7 et les dernières cartes des decks · V5
- [x] [5.1.4](E4-compilateur/5.1.4-les-quatre-dernieres-cartes-des-decks.md) — Les quatre dernières cartes des decks · V5
- [x] [5.1.5](E4-compilateur/5.1.5-la-montee-1-8.md) — La montée 1.8 · V5
- [x] [5.1.6](E4-compilateur/5.1.6-op-03.md) — `OP-03` · V5
- [x] [5.1.7](E4-compilateur/5.1.7-op-04.md) — `OP-04` · V5
- [x] [5.1.8](E4-compilateur/5.1.8-op-05.md) — `OP-05` · V5
- [x] [5.1.9](E4-compilateur/5.1.9-op-06.md) — `OP-06` · V5
- [x] [5.1.10](E4-compilateur/5.1.10-op-07.md) — `OP-07` · V5
- [x] [5.1.11](E4-compilateur/5.1.11-op-08.md) — `OP-08` · V5
- [x] [5.1.12](E4-compilateur/5.1.12-op-09.md) — `OP-09` · V5
- [x] [5.1.13](E4-compilateur/5.1.13-op-10.md) — `OP-10` · V5
- [x] [5.1.14](E4-compilateur/5.1.14-op-11.md) — `OP-11` · V5
- [x] [5.1.15](E4-compilateur/5.1.15-op-12.md) — `OP-12` · V5
- [x] [5.1.16](E4-compilateur/5.1.16-op-13.md) — `OP-13` · V5
- [x] [5.1.17](E4-compilateur/5.1.17-op14-eb04.md) — `OP14-EB04` · V5
- [x] [5.1.18](E4-compilateur/5.1.18-op15-eb04.md) — `OP15-EB04` · V5
- [x] [5.1.19](E4-compilateur/5.1.19-op-16.md) — `OP-16` · V5
- [x] [5.1.20](E4-compilateur/5.1.20-op-17.md) — `OP-17` · V5
- [x] [5.1.21](E4-compilateur/5.1.21-op-18.md) — `OP-18` · V5
- [x] [5.1.22](E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md) — Les extensions, les decks de démarrage et les promos · V5
- [x] [5.1.23](E4-compilateur/5.1.23-une-precision-imprimee-une-fois.md) — Une précision imprimée une fois · V5
- [x] [5.1.24](E4-compilateur/5.1.24-la-montee-1-9-la-selection-les-valeurs-et-les-comptes.md) — La montée 1.9 : la sélection, les valeurs et les comptes · V5
- [x] [5.1.25](E4-compilateur/5.1.25-la-montee-1-9-les-evenements-et-les-conditions.md) — La montée 1.9 : les événements et les conditions · V5
- [x] [5.1.26](E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md) — La montée 1.9 : les instructions et les remplacements · V5
- [x] [5.1.26.1](E4-compilateur/5.1.26.1-la-montee-1-9-les-sept-familles-restantes.md) — La montée 1.9 : les sept familles restantes · V5
- [x] [5.1.27](E4-compilateur/5.1.27-les-formes-lisibles-sans-montee.md) — Les formes lisibles sans montée · V5
- [x] [5.1.28](E4-compilateur/5.1.28-les-reponses-du-22-novembre.md) — Les réponses du 22 novembre : Zoro, Brook, la main posée au deck · V5
- [x] [5.1.29](E4-compilateur/5.1.29-les-cartes-entrees-le-22-novembre.md) — Les cartes entrées le 22 novembre : zéro reste sans nom · V5
- [x] [5.1.30](E4-compilateur/5.1.30-les-cartes-que-l-ast-retient-au-moteur.md) — Les cartes que l'AST retient au moteur · V5
- [x] [5.1.31](E4-compilateur/5.1.31-la-montee-1-10.md) — La montée 1.10 : la zone alternative, le destinataire alternatif, la carte combattue, deux acteurs, les DON!! données à une carte · V5
- [x] [5.2](E4-compilateur/5.2-onepiece-index-build.md) — `onepiece:index:build` · V5
- [x] [5.3](E4-compilateur/5.3-la-documentation-du-pipeline.md) — La documentation du pipeline · V5
- [x] [5.4](E4-compilateur/5.4-la-faq-officielle.md) — La FAQ officielle · V5

### One Piece — E5 : Moteur

- [x] [0.1](E5-moteur/0.1-ce-que-les-quatre-decks-demandent.md) — Ce que les quatre decks demandent · V0
- [x] [1.1](E5-moteur/1.1-le-vocabulaire-et-l-etat.md) — Le vocabulaire et l'état · V1
- [x] [1.2](E5-moteur/1.2-le-fait-enregistre-et-le-tampon-de-paiement.md) — Le fait enregistré et le tampon de paiement · V1
- [x] [1.3](E5-moteur/1.3-les-demandes-et-les-actions-legales.md) — Les demandes et les actions légales · V1
- [x] [1.4](E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md) — Le contrat d'état 1.0 : ce qu'un snapshot One Piece porte · V1
- [x] [2.1](E5-moteur/2.1-la-mise-en-place.md) — La mise en place · V2
- [x] [2.2](E5-moteur/2.2-le-tour.md) — Le tour · V2
- [x] [2.3](E5-moteur/2.3-jouer-une-carte-en-la-payant.md) — Jouer une carte en la payant · V2
- [x] [2.4](E5-moteur/2.4-donner-des-don.md) — Donner des DON!! · V2
- [x] [2.5](E5-moteur/2.5-le-combat-en-cinq-etapes.md) — Le combat en cinq étapes · V2
- [x] [2.6](E5-moteur/2.6-le-traitement-des-regles-et-les-deux-defaites.md) — Le traitement des règles et les deux défaites · V2
- [x] [3.1](E5-moteur/3.1-la-puissance-derivee-et-les-effets-en-cours.md) — La puissance dérivée et les effets en cours · V3
- [x] [3.1.1](E5-moteur/3.1.1-le-tiret-vaut-zero.md) — Le tiret vaut zéro · V3
- [x] [3.2](E5-moteur/3.2-l-executeur-d-effets.md) — L'exécuteur d'effets · V3
- [x] [3.3](E5-moteur/3.3-les-mots-clefs-d-effet-des-decks.md) — Les mots-clefs d'effet des decks · V3
- [x] [3.4](E5-moteur/3.4-les-couts-d-effet-et-l-activation.md) — Les coûts d'effet et l'activation · V3
- [x] [3.4.1](E5-moteur/3.4.1-l-action-facultative-a-cout-don-x.md) — L'action facultative à coût `DON!! −X` · V3
- [x] [3.5](E5-moteur/3.5-l-etape-de-contre.md) — L'étape de Contre · V3
- [x] [3.6](E5-moteur/3.6-les-verbes-restants-des-decks.md) — Les verbes restants des decks · V3
- [x] [3.6.1](E5-moteur/3.6.1-jouer-une-carte-par-un-effet.md) — Jouer une carte par un effet · V3
- [x] [3.6.2](E5-moteur/3.6.2-les-couts-d-effet-restants.md) — Les coûts d'effet restants · V3
- [x] [3.6.3](E5-moteur/3.6.3-activer-un-effet-et-chercher-dans-le-deck.md) — Activer un effet et chercher dans le deck · V3
- [x] [3.6.4](E5-moteur/3.6.4-en-cas-de-ko-et-le-don-par-effet.md) — `[On K.O.]` et le don par effet · V3
- [x] [3.6.5](E5-moteur/3.6.5-annuler-interdire-remplacer.md) — Annuler, interdire, remplacer · V3
- [x] [3.6.6](E5-moteur/3.6.6-l-evenement-joue-par-un-effet-et-le-cout-de-son-main.md) — L'Événement joué par un effet et le coût de son `[Main]` · V3
- [x] [3.6.7](E5-moteur/3.6.7-les-conditions-restantes.md) — Les conditions restantes · V3
- [x] [3.6.8](E5-moteur/3.6.8-ce-que-l-ast-des-decks-a-demasque.md) — Ce que l'AST des decks a démasqué · V3
- [x] [3.6.9](E5-moteur/3.6.9-le-nom-seul-sur-le-terrain-et-ce-que-la-seconde-tranche-de-l-ast-a-demasque.md) — Le nom seul sur le terrain et ce que la seconde tranche de l'AST a démasqué · V3
- [x] [3.6.10](E5-moteur/3.6.10-l-effet-qui-peut-etre-active-et-les-permanents-hors-du-terrain.md) — L'effet qui « peut être activé » et les permanents hors du terrain · V3
- [x] [3.6.11](E5-moteur/3.6.11-le-moteur-lit-le-schema-1-7.md) — Le moteur lit le schéma 1.7 · V3
- [x] [3.6.12](E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md) — Le compte de noms et la clause en deux parties · V3
- [x] [3.6.13](E5-moteur/3.6.13-un-effet-dont-le-si-est-faux-n-est-pas-propose.md) — Un effet dont le « si » est faux n'est pas proposé · V3
- [x] [3.6.14](E5-moteur/3.6.14-le-cout-avant-le-si.md) — Le coût avant le « si » · V3
- [x] [3.6.15](E5-moteur/3.6.15-le-moteur-lit-le-schema-1-8.md) — Le moteur lit le schéma 1.8 · V3
- [x] [3.6.16](E5-moteur/3.6.16-les-reponses-du-22-novembre-couts-durees-fins.md) — Les réponses du 22 novembre : coûts, « si » faux, durées, défausse, double défaite · V3
- [x] [3.6.17](E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md) — Les demandes d'ordre, et le combat de Zoro · V3
- [x] [3.6.18](E5-moteur/3.6.18-le-corpus-entier-premier-lot-return-fin-de-tour-blocage.md) — Le corpus entier, premier lot : `return`, la fin de son tour, le blocage, l'attaque interdite sur une cible · V3
- [x] [3.6.19](E5-moteur/3.6.19-le-corpus-entier-deuxieme-lot.md) — Le corpus entier, deuxième lot : l'acteur, l'anaphore sur `place`, la Vie comme coût, `includes`, la défausse du deck, `choose` · V3
- [x] [3.6.20](E5-moteur/3.6.20-le-corpus-entier-troisieme-lot-permanents-et-protections.md) — Le corpus entier, troisième lot : les effets permanents et les protections · V3
- [x] [3.6.21](E5-moteur/3.6.21-le-corpus-entier-quatrieme-lot.md) — Le corpus entier, quatrième lot : la Vie retournée, révéler du deck, activer un effet, les événements de fenêtre, « Choose a cost » · V3
- [x] [3.6.22](E5-moteur/3.6.22-le-corpus-entier-cinquieme-lot.md) — Le corpus entier, cinquième lot : les événements « depuis », la Vie par un effet, les coûts restants, les DON!!, les filtres, les permanents non lus · V3
- [x] [3.6.23](E5-moteur/3.6.23-le-corpus-entier-sixieme-lot.md) — Le corpus entier, sixième lot : les événements « depuis », les interdictions, les remplacements non exécutés, les fenêtres restantes, les valeurs fixées · V3
- [x] [3.6.24](E5-moteur/3.6.24-le-corpus-entier-septieme-lot.md) — Le corpus entier, septième lot : ce que le sixième a laissé — les permanents non lus, les fenêtres restantes, les valeurs fixées, les sélecteurs, les remplacements · V3
- [x] [3.6.25](E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md) — Le corpus entier, huitième lot : les mécanismes qui manquent — mélanger, jouer plusieurs cartes, les fenêtres « devient épuisé », « quand tu actives », les DON!! à plusieurs · V3
- [x] [3.6.26](E5-moteur/3.6.26-les-reponses-du-23-novembre.md) — Les réponses du 23 novembre : le K.O. d'un Lieu, « up to 1 » d'un remplacement, « in any order », l'Événement joué par un effet · V3
- [x] [3.6.27](E5-moteur/3.6.27-l-origine-que-l-artefact-dit-deja.md) — L'origine que l'artefact dit déjà : `add` du terrain à la Vie, `this card`, l'interdiction sans origine · V3
- [x] [3.6.28](E5-moteur/3.6.28-le-moteur-lit-le-schema-1-10.md) — Le moteur lit le schéma 1.10 : la zone alternative, le destinataire alternatif, la carte combattue, deux acteurs, les DON!! données à une carte · V3
- [x] [3.6.29](E5-moteur/3.6.29-le-corpus-entier-neuvieme-lot.md) — Le corpus entier, neuvième lot : les plus grosses lignes du relevé, les coûts qui mettent K.O., les cartes rangées au deck adverse, changer la cible de l'attaque · V3
- [x] [4.1](E5-moteur/4.1-onepiece-game-draft.md) — `onepiece:game:draft` · V4
- [x] [4.2](E5-moteur/4.2-ce-qu-une-partie-n-a-pas-execute.md) — Ce qu'une partie n'a pas exécuté · V4
- [x] [4.3](E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md) — Créer une partie : `GameSessionSetupInterface` · V4
- [x] [4.4](E5-moteur/4.4-jouer-une-action-et-avancer.md) — Jouer une action et avancer : `GameSessionPlayInterface`, un snapshot par pas et par fait · V4
- [x] [4.5](E5-moteur/4.5-la-projection-par-siege.md) — La projection par siège, et le compteur de hasard du CPU dans l'état · V4
- [x] [4.6](E5-moteur/4.6-les-mouvements-d-un-pas-servis-a-cote-de-l-etat.md) — Les mouvements d'un pas, servis à côté de l'état · V4
- [x] [4.7](E5-moteur/4.7-le-journal-leger-gabarits-et-lignes-servies.md) — Le journal léger : les gabarits, leurs deux langues, les lignes servies · V4
- [x] [4.8](E5-moteur/4.8-le-debut-de-tour-ses-mouvements-et-ses-lignes.md) — Le début de tour : ses mouvements et ses lignes de journal · V4
- [x] [4.9](E5-moteur/4.9-la-fin-de-la-phase-principale-et-la-fin-de-tour-ses-mouvements-et-sa-ligne.md) — La fin de la phase Principale et la fin de tour : ses mouvements et sa ligne de journal · V4
- [x] [4.10](E5-moteur/4.10-donner-des-don-son-mouvement-et-sa-ligne.md) — Donner des DON!! : son mouvement et sa ligne de journal · V4
- [x] [4.11](E5-moteur/4.11-le-tampon-de-paiement-d-un-humain.md) — Le tampon de paiement d'un humain : sa ligne en base, ses gestes, ce que la projection en sert · V4
- [x] [4.12](E5-moteur/4.12-jouer-un-personnage-ses-mouvements-et-sa-ligne.md) — Jouer un Personnage : ses mouvements et sa ligne de journal · V4
- [x] [4.13](E5-moteur/4.13-l-attaque-declaree-et-sa-cible-leurs-mouvements-et-leurs-lignes.md) — L'attaque déclarée et sa cible : leurs mouvements et leurs lignes de journal · V4
- [x] [4.13.1](E5-moteur/4.13.1-les-cibles-d-un-attaquant-servies-avec-l-offre.md) — Les cibles d'un attaquant, servies avec l'offre · V4
- [x] [4.14](E5-moteur/4.14-bloquer-et-ne-pas-bloquer-leurs-mouvements-et-leurs-lignes.md) — Bloquer et ne pas bloquer : leurs mouvements et leurs lignes de journal · V4
- [x] [4.15](E5-moteur/4.15-contrer-avec-un-personnage-et-ne-pas-contrer-leurs-mouvements-et-leurs-lignes.md) — Contrer avec un Personnage et ne pas contrer : leurs mouvements et leurs lignes de journal · V4
- [x] [4.16](E5-moteur/4.16-le-degat-et-la-fin-du-combat-leurs-mouvements-et-leurs-lignes.md) — Le dégât et la fin du combat : leurs mouvements et leurs lignes de journal · V4
- [x] [4.17](E5-moteur/4.17-jouer-un-lieu-et-le-remplacer-ses-mouvements-et-sa-ligne-de-journal.md) — Jouer un Lieu et le remplacer : ses mouvements et sa ligne de journal · V4
- [x] [4.18](E5-moteur/4.18-le-sixieme-personnage-sa-defausse-son-mouvement-et-sa-ligne-de-journal.md) — Le sixième Personnage : sa défausse, son mouvement et sa ligne de journal · V4
- [x] [4.19](E5-moteur/4.19-l-effet-qui-s-ouvre-et-se-resout-sa-carte-sa-fenetre-son-issue.md) — L'effet qui s'ouvre et se résout : sa carte, sa fenêtre, son issue · V4
- [x] [4.20](E5-moteur/4.20-les-cartes-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes-de-journal.md) — Les cartes déplacées par un effet : leurs mouvements et leurs lignes de journal · V4
- [x] [4.20.1](E5-moteur/4.20.1-la-carte-revelee-par-une-recherche-se-montre.md) — La carte révélée par une recherche se montre · V4
- [x] [4.21](E5-moteur/4.21-les-etats-et-les-valeurs-poses-par-un-effet-leurs-mouvements-et-leurs-lignes.md) — Les états et les valeurs posés par un effet : leurs mouvements et leurs lignes · V4
- [x] [4.21.1](E5-moteur/4.21.1-la-ligne-d-une-valeur-posee-ecrit-sa-duree.md) — La ligne d'une valeur posée écrit sa durée · V4
- [x] [4.21.2](E5-moteur/4.21.2-la-duree-ecrite-au-journal-est-celle-ou-l-effet-finit-lors-de-la-prochaine-phase-de-recharge.md) — La durée écrite au journal est celle où l'effet finit ; « lors de la prochaine phase de Recharge » · V4
- [x] [4.22](E5-moteur/4.22-les-don-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes.md) — Les DON!! déplacées par un effet : leurs mouvements et leurs lignes · V4
- [x] [4.22.1](E5-moteur/4.22.1-le-seuil-de-don-d-une-carte-servi-par-la-projection.md) — Le seuil de DON!! d'une carte, servi par la projection · V4
- [x] [4.23](E5-moteur/4.23-les-demandes-d-effet-servies-ce-que-l-ecran-doit-pouvoir-dire-et-leurs-reponses.md) — Les demandes d'effet servies : ce que l'écran doit pouvoir dire, et leurs réponses · V4
- [x] [4.23.1](E5-moteur/4.23.1-ce-que-la-demande-d-effet-sert-en-plus-elle-defausse-le-texte-de-chaque-option-la-destination-d-un-rangement.md) — Ce que la demande d'effet sert en plus : elle défausse, le texte de chaque option, la destination d'un rangement · V4
- [x] [4.23.2](E5-moteur/4.23.2-regarder-garder-et-ranger-en-une-seule-demande.md) — Regarder, garder et ranger en une seule demande · V4
- [x] [4.24](E5-moteur/4.24-le-cout-d-un-effet-paye-par-un-humain-et-l-activation-gestes-mouvements-ligne.md) — Le coût d'un effet payé par un humain, et l'activation : gestes, mouvements, ligne · V4
- [x] [4.24.1](E5-moteur/4.24.1-le-cout-facultatif-sa-ligne-payee-ne-pas-payer-en-un-geste-le-cout-avant-l-effet-la-demande-qui-le-nomme.md) — Le coût facultatif : sa ligne payée, « ne pas payer » en un geste, le coût avant l'effet, la demande qui le nomme · V4
- [x] [4.25](E5-moteur/4.25-jouer-un-evenement-contrer-par-un-evenement-leurs-mouvements-et-leurs-lignes.md) — Jouer un Événement, contrer par un Événement : leurs mouvements et leurs lignes · V4
- [x] [4.26](E5-moteur/4.26-le-declenchement-double-attaque-et-exil-leurs-mouvements-et-leurs-lignes.md) — Le [Déclenchement], [Double attaque] et [Exil] : leurs mouvements et leurs lignes · V4
- [x] [4.27](E5-moteur/4.27-les-remplacements-et-la-protection-qui-joue-leurs-mouvements-et-leurs-lignes.md) — Les remplacements et la protection qui joue : leurs mouvements et leurs lignes · V4
- [x] [4.27.1](E5-moteur/4.27.1-le-remplacement-nomme-le-fait-remplace-prevent-porte-la-carte-qui-protege-le-ko-ecrit-apres-un-refus.md) — Le remplacement nomme le fait remplacé ; `prevent` porte la carte qui protège ; le K.O. écrit après un refus · V4
- [x] [4.28](E5-moteur/4.28-la-fin-de-partie-et-la-concession-leurs-mouvements-et-leurs-lignes.md) — La fin de partie et la concession : leurs mouvements et leurs lignes · V4
- [x] [4.29](E5-moteur/4.29-incliner-des-don-d-avance-le-tampon-sans-carte-en-paiement.md) — Incliner des DON!! d'avance : le tampon sans carte en paiement · V4
- [x] [4.30](E5-moteur/4.30-le-tampon-de-paiement-au-contre-par-un-evenement.md) — Le tampon de paiement au contre par un Événement · V4
- [x] [4.31](E5-moteur/4.31-la-carte-du-sixieme-personnage-servie-aux-deux-joueurs-des-son-paiement.md) — La carte du sixième Personnage, servie aux deux joueurs dès son paiement · V4
- [x] [4.32](E5-moteur/4.32-le-combat-sans-blocage-ni-contre-offerts-servi-comme-les-autres.md) — Le combat sans blocage ni contre offerts, servi comme les autres · V4
- [x] [4.33](E5-moteur/4.33-les-lignes-du-journal-reprises-le-degat-les-puissances-le-nom-des-cartes.md) — Les lignes du journal reprises : le dégât, les puissances, le nom des cartes · V4
- [x] [4.34](E5-moteur/4.34-le-journal-par-pages.md) — Le journal par pages · V4
- [x] [4.35](E5-moteur/4.35-la-concession-la-route-du-core-et-son-contrat.md) — La concession : la route du Core et son contrat · V4
- [x] [4.36](E5-moteur/4.36-la-partie-nulle-apres-trois-tours-passes-par-chaque-joueur.md) — La partie nulle après trois tours passés par chaque joueur · V4
- [x] [4.36.1](E5-moteur/4.36.1-une-action-qui-remet-le-compte-des-tours-passes-a-zero-une-reponse-a-un-effet-compte.md) — Une action qui remet le compte des tours passés à zéro ; une réponse à un effet compte · V4
- [x] [4.36.2](E5-moteur/4.36.2-le-cpu-n-empeche-la-nulle-que-face-a-un-cpu-l-identifiant-reset-idle-turns-sans-le-compte.md) — Le CPU n'empêche la nulle que face à un CPU ; l'identifiant `reset_idle_turns` sans le compte · V4
- [x] [5.1](E5-moteur/5.1-la-mesure-du-draft.md) — La mesure du Draft · V5
- [x] [5.2](E5-moteur/5.2-la-mesure-de-cloture-aucun-rang-partial-aucune-ligne-sans-gabarit.md) — La mesure de clôture : aucun rang `partial`, aucune ligne sans gabarit · V5
- [x] [5.2.1](E5-moteur/5.2.1-le-rang-impose-qui-ne-pose-que-la-demande-est-servi-par-une-liste-vide.md) — Le rang imposé qui ne pose que la demande est servi par une liste vide · V5
- [x] [5.2.2](E5-moteur/5.2.2-l-etape-du-combat-franchie-le-mouvement-battle-step.md) — L'étape du combat franchie : le mouvement `battle_step` · V5
- [x] [5.2.3](E5-moteur/5.2.3-la-fin-du-combat-et-le-degat-avec-l-effet-qui-s-y-resout.md) — La fin du combat et le dégât, avec l'effet qui s'y résout · V5
- [x] [5.2.3.1](E5-moteur/5.2.3.1-la-ligne-de-la-comparaison-quand-un-effet-precede-le-clash.md) — La ligne de la comparaison quand un effet précède le `clash` · V5
- [x] [5.2.4](E5-moteur/5.2.4-l-effet-d-un-evenement-applique-dans-le-rang-de-son-fait.md) — L'effet d'un Événement appliqué dans le rang de son fait · V5
- [x] [5.2.5](E5-moteur/5.2.5-les-rangs-imposes-autour-d-un-remplacement.md) — Les rangs imposés autour d'un remplacement · V5
- [x] [5.2.6](E5-moteur/5.2.6-le-rang-ou-s-applique-l-effet-d-un-declenchement-active.md) — Le rang où s'applique l'effet d'un `[Déclenchement]` activé · V5
- [x] [5.2.7](E5-moteur/5.2.7-le-rang-final-ou-un-effet-se-clot-et-les-derniers-rangs-a-instruire.md) — Le rang final où un effet se clôt, et les derniers rangs à instruire · V5
- [x] [5.3](E5-moteur/5.3-instruction-les-parties-humain-contre-cpu-qui-ne-finissent-pas.md) — Instruction : les parties humain contre CPU qui ne finissent pas · V5
- [x] [5.4](E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md) — Une partie sous une graine nulle : les tirages et les réponses déclarés · V5
- [x] [5.5](E5-moteur/5.5-les-rangs-partial-des-parties-humain-contre-cpu.md) — Les rangs `partial` des parties humain contre CPU · V5
- [x] [5.6](E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md) — La déclaration d'une partie, persistée et relue · V5

### One Piece — E6 : Plateau

- [x] [4.1](E6-plateau/4.1-creer-une-partie-one-piece-a-l-ecran.md) — Créer une partie One Piece à l'écran : le joueur, les deux decks, le siège CPU · V4
- [x] [4.2](E6-plateau/4.2-le-demarrage-du-plateau.md) — Le démarrage du plateau : le design Ink Panel entre dans le dépôt, un état se rend zone par zone · V4
- [x] [4.2.1](E6-plateau/4.2.1-le-plateau-en-deux-langues.md) — Le plateau en deux langues : anglais et français · V4
- [x] [4.3](E6-plateau/4.3-la-mise-en-place-et-le-mulligan-a-l-ecran.md) — La mise en place et le mulligan à l'écran · V4
- [x] [4.4](E6-plateau/4.4-la-vie-le-debut-de-partie-et-le-debut-de-tour-a-l-ecran.md) — La Vie, le début de partie et le début de tour à l'écran · V4
- [x] [4.5](E6-plateau/4.5-finir-sa-phase-principale-et-la-fin-de-tour-a-l-ecran.md) — Finir sa phase Principale et la fin de tour à l'écran · V4
- [x] [4.6](E6-plateau/4.6-donner-des-don-a-l-ecran.md) — Donner des DON!! à l'écran · V4
- [x] [4.6.1](E6-plateau/4.6.1-le-glisser-deposer-branche-donner-des-don-au-glisser.md) — Le glisser-déposer branché : donner des DON!! au glisser · V4
- [x] [4.6.2](E6-plateau/4.6.2-le-journal-qui-defile.md) — Le journal qui défile · V4
- [x] [4.7](E6-plateau/4.7-jouer-un-personnage-a-l-ecran-et-le-tampon-de-paiement.md) — Jouer un Personnage à l'écran, et le tampon de paiement · V4
- [x] [4.8](E6-plateau/4.8-etre-attaque-a-l-ecran-l-attaque-adverse-bloquer-contrer.md) — Être attaqué à l'écran : l'attaque adverse, bloquer, contrer · V4
- [x] [4.9](E6-plateau/4.9-le-degat-le-ko-et-la-fin-du-combat-a-l-ecran.md) — Le dégât, le K.O. et la fin du combat à l'écran · V4
- [x] [4.10](E6-plateau/4.10-attaquer-a-l-ecran-l-attaquant-la-cible-la-validation.md) — Attaquer à l'écran : l'attaquant, la cible, la validation · V4
- [x] [4.11](E6-plateau/4.11-jouer-un-lieu-et-le-sixieme-personnage-a-l-ecran.md) — Jouer un Lieu et le sixième Personnage à l'écran · V4
- [x] [4.12](E6-plateau/4.12-l-effet-joue-a-l-ecran-la-carte-qui-agit-en-jeu-son-issue.md) — L'effet joué à l'écran : la carte qui agit, « En jeu », son issue · V4
- [x] [4.12.1](E6-plateau/4.12.1-le-texte-de-l-effet-au-panneau-en-jeu.md) — Le texte de l'effet au panneau « En jeu » · V4
- [x] [4.12.2](E6-plateau/4.12.2-les-mots-clefs-du-texte-de-l-effet-en-pastilles.md) — Les mots-clefs du texte de l'effet, en pastilles · V4
- [x] [4.12.3](E6-plateau/4.12.3-la-pastille-d-un-texte-annule-est-barree-le-seuil-de-don-s-ecrit-en-multiplication.md) — La pastille d'un texte annulé est barrée ; le seuil de DON!! s'écrit « ×N » · V4
- [x] [4.13](E6-plateau/4.13-les-cartes-deplacees-par-un-effet-a-l-ecran.md) — Les cartes déplacées par un effet, à l'écran · V4
- [x] [4.13.1](E6-plateau/4.13.1-la-carte-revelee-part-de-sa-zone-et-va-du-panneau-a-la-main.md) — La carte révélée part de sa zone et va du panneau à la main · V4
- [x] [4.14](E6-plateau/4.14-les-valeurs-les-marques-et-les-durees-a-l-ecran.md) — Les valeurs, les marques et les durées, à l'écran · V4
- [x] [4.15](E6-plateau/4.15-les-don-par-effet-a-l-ecran.md) — Les DON!! par effet, à l'écran · V4
- [x] [4.16](E6-plateau/4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md) — Les demandes d'effet à l'écran : cibler, ne rien choisir, oui ou non, choisir une option · V4
- [x] [4.16.1](E6-plateau/4.16.1-la-fenetre-de-defausse-le-texte-de-l-option-a-son-bouton-la-destination-d-un-rangement-ecrite.md) — La fenêtre de défausse, le texte de l'option à son bouton, la destination d'un rangement écrite · V4
- [x] [4.17](E6-plateau/4.17-la-fenetre-de-consultation-branchee-regarder-garder-ranger-defausser-ordonner-ses-effets.md) — La fenêtre de consultation branchée : regarder, garder, ranger, défausser, ordonner ses effets · V4
- [x] [4.17.2](E6-plateau/4.17.2-une-candidate-que-l-ecran-ne-dessine-pas-est-posee-de-dos-et-designee.md) — Une candidate que l'écran ne dessine pas est posée de dos et désignée · V4
- [x] [4.18](E6-plateau/4.18-activer-un-effet-et-payer-son-cout-a-l-ecran.md) — Activer un effet et payer son coût, à l'écran · V4
- [x] [4.18.1](E6-plateau/4.18.1-activer-par-le-menu-de-la-carte-epuiser-ou-renvoyer-par-le-menu-de-la-don.md) — Activer par le menu de la carte ; épuiser ou renvoyer par le menu de la DON!! · V4
- [x] [4.18.2](E6-plateau/4.18.2-le-cout-facultatif-a-l-ecran-pay-don-t-pay-et-le-refus-pendant-les-cartes-d-un-cout.md) — Le coût facultatif à l'écran : « Pay ①? », « Don't pay », et le refus pendant les cartes d'un coût · V4
- [x] [4.19](E6-plateau/4.19-jouer-un-evenement-et-contrer-par-un-evenement-a-l-ecran.md) — Jouer un Événement et contrer par un Événement, à l'écran · V4
- [x] [4.20](E6-plateau/4.20-le-declenchement-double-attaque-et-exil-a-l-ecran.md) — Le [Déclenchement], [Double attaque] et [Exil], à l'écran · V4
- [x] [4.21](E6-plateau/4.21-les-remplacements-et-la-protection-qui-joue-a-l-ecran.md) — Les remplacements et la protection qui joue, à l'écran · V4
- [x] [4.22](E6-plateau/4.22-la-fin-de-partie-et-conceder-a-l-ecran.md) — La fin de partie et concéder, à l'écran · V4
- [x] [4.23](E6-plateau/4.23-consulter-une-pile-le-trash-et-sa-propre-vie.md) — Consulter une pile : le Trash, et sa propre Vie · V4
- [x] [4.24](E6-plateau/4.24-passer-un-geste-sauter-a-la-fin-d-un-pas.md) — Passer un geste : sauter à la fin d'un pas · V4
- [x] [4.25](E6-plateau/4.25-les-gestes-d-affichage-agrandir-une-carte-masquer-les-mains-ranger-sa-main-et-ses-personnages.md) — Les gestes d'affichage : agrandir une carte, masquer les mains, ranger sa main et ses Personnages · V4
- [x] [4.26](E6-plateau/4.26-le-selecteur-de-langue-du-plateau.md) — Le sélecteur de langue du plateau · V4
- [x] [4.27](E6-plateau/4.27-reprendre-la-partie-le-retour-arriere-a-l-ecran.md) — Reprendre la partie : le retour arrière à l'écran · V4
- [x] [4.28](E6-plateau/4.28-les-touches-du-plateau-et-leur-liste.md) — Les touches du plateau et leur liste · V4
- [x] [4.29](E6-plateau/4.29-incliner-ses-don-puis-jouer-a-l-ecran.md) — Incliner ses DON!! puis jouer, à l'écran · V4
- [x] [4.30](E6-plateau/4.30-le-contre-au-double-clic-echap-refuse-le-contre-par-un-evenement.md) — Le contre au double clic, Échap refuse, le contre par un Événement · V4
- [x] [4.30.1](E6-plateau/4.30.1-une-carte-porte-le-meme-nom-au-panneau-et-dans-le-journal.md) — Une carte porte le même nom au panneau et dans le journal · V4
- [x] [4.31](E6-plateau/4.31-le-sixieme-personnage-au-panneau.md) — Le sixième Personnage au panneau · V4
- [x] [4.32](E6-plateau/4.32-le-journal-charge-au-defilement.md) — Le journal chargé au défilement · V4
- [x] [4.32.1](E6-plateau/4.32.1-le-journal-d-une-page-rechargee-reste-cale-en-bas-quand-la-police-arrive-apres.md) — Le journal d'une page rechargée reste calé en bas quand la police arrive après · V4
- [x] [4.33](E6-plateau/4.33-le-detail-d-une-carte-au-panneau-en-jeu.md) — Le détail d'une carte au panneau « En jeu » · V4
- [x] [4.34](E6-plateau/4.34-la-fenetre-du-mulligan-agrandie.md) — La fenêtre du mulligan agrandie · V4
- [x] [4.35](E6-plateau/4.35-le-lien-games-de-la-barre-d-outils-en-bouton.md) — Le lien « Games » de la barre d'outils, en bouton · V4
- [x] [4.36](E6-plateau/4.36-le-dos-des-cartes-sur-le-plateau.md) — Le dos des cartes sur le plateau · V4
- [x] [4.36.1](E6-plateau/4.36.1-trois-reprises-le-dos-allege-la-carte-du-mulligan-bornee-l-icone-de-sortie.md) — Trois reprises : le dos allégé, la carte du mulligan bornée, l'icône de sortie · V4
- [x] [4.37](E6-plateau/4.37-le-menu-contextuel-d-une-carte-et-son-detail-en-fenetre.md) — Le menu contextuel d'une carte, et son détail en fenêtre · V4
- [x] [4.37.1](E6-plateau/4.37.1-la-fenetre-de-detail-la-carte-a-gauche-le-texte-a-droite-un-menu-sans-contour-le-retour-en-premier.md) — La fenêtre de détail : la carte à gauche, le texte à droite ; un menu sans contour ; le retour en premier · V4
- [x] [4.37.2](E6-plateau/4.37.2-la-carte-de-la-fenetre-a-30-pour-cent-de-la-hauteur-le-texte-toujours-a-droite-le-menu-au-trait-fin.md) — La carte de la fenêtre à 30 % de la hauteur, le texte toujours à droite, le menu au trait fin · V4
- [x] [4.37.3](E6-plateau/4.37.3-le-texte-de-la-fenetre-de-detail-suit-la-hauteur-de-l-ecran.md) — Le texte de la fenêtre de détail suit la hauteur de l'écran · V4
- [x] [4.37.4](E6-plateau/4.37.4-la-fenetre-de-detail-grandit-de-moitie-son-en-tete-aussi.md) — La fenêtre de détail grandit de moitié, son en-tête aussi · V4
- [x] [4.37.5](E6-plateau/4.37.5-les-espacements-de-la-fenetre-de-detail-suivent-l-unite-de-la-fenetre.md) — Les espacements de la fenêtre de détail suivent l'unité de la fenêtre · V4
- [x] [4.38](E6-plateau/4.38-les-tours-passes-a-l-ecran-le-compte-le-bouton-qui-le-remet-a-zero-la-nulle.md) — Les tours passés à l'écran : le compte, le bouton qui le remet à zéro, la nulle · V4
- [x] [4.38.1](E6-plateau/4.38.1-les-tours-passes-un-seul-avertissement-l-identifiant-nu-la-nulle-de-l-e2e-sur-un-plateau-monte.md) — Les tours passés : un seul avertissement, l'identifiant nu, la nulle de l'e2e sur un plateau monté · V4
- [x] [4.39](E6-plateau/4.39-l-etape-du-combat-franchie-a-l-ecran-le-mouvement-battle-step.md) — L'étape du combat franchie, à l'écran : le mouvement `battle_step` · V4
- [x] [4.40](E6-plateau/4.40-le-combat-et-son-effet-dans-un-meme-rang-a-l-ecran-la-bande-de-fin-l-effet-en-tete-d-un-rang-de-ko.md) — Le combat et son effet dans un même rang, à l'écran : la bande de Fin, l'effet en tête d'un rang de K.O. · V4
- [x] [4.41](E6-plateau/4.41-les-rangs-de-remplacement-de-declenchement-et-de-fin-de-partie-a-l-ecran.md) — Les rangs de remplacement, de `[Déclenchement]` et de fin de partie, à l'écran · V4
- [x] [5.1](E6-plateau/5.1-la-cloture-une-partie-entiere-jouee-a-l-ecran-les-lignes-de-la-liste-rattachees.md) — La clôture : une partie entière jouée à l'écran, les lignes de la liste rattachées · V5

### One Piece — E8 : Graphe d'interaction

- [x] [0.1](E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md) — Ce que le graphe d'interaction d'un deck One Piece demande · V0
- [x] [1.1](E8-graphe-d-interaction/1.1-le-vocabulaire-des-clefs-d-interaction-one-piece.md) — Le vocabulaire des clefs d'interaction One Piece · V1
- [x] [2.1](E8-graphe-d-interaction/2.1-onepieceinteractionindex.md) — `OnePieceInteractionIndex` · V2
- [x] [2.2](E8-graphe-d-interaction/2.2-onepiece-interactions-report.md) — `onepiece:interactions:report` · V2
- [x] [2.3](E8-graphe-d-interaction/2.3-onepiecedeckinteractions.md) — `OnePieceDeckInteractions` · V2
- [x] [3.1](E8-graphe-d-interaction/3.1-le-service-du-graphe-d-interaction-one-piece.md) — Le service du graphe d'interaction One Piece · V3
- [x] [4.1](E8-graphe-d-interaction/4.1-l-api-du-graphe-d-interaction-one-piece.md) — L'API du graphe d'interaction One Piece · V4
- [x] [5.1](E8-graphe-d-interaction/5.1-les-onglets-du-tiroir-d-analyse-one-piece.md) — Les onglets du tiroir d'analyse du constructeur One Piece · V5
- [x] [5.2](E8-graphe-d-interaction/5.2-l-onglet-interactions-du-tiroir-one-piece.md) — L'onglet « Interactions » du tiroir One Piece · V5
- [x] [5.3](E8-graphe-d-interaction/5.3-les-limites-et-la-verification-du-graphe-one-piece.md) — Les limites et la vérification du graphe d'interaction One Piece · V5

### One Piece — E9 : Design de l'analyse

- [x] [0.1](E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md) — Ce que le design de l'analyse One Piece demande · V0
