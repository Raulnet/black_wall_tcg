# Index des tasks — cyberpunk

Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans `make docs-check`. L'index de tous les chantiers est [`docs/tasks/INDEX.md`](../INDEX.md) ; la feuille de route de celui-ci, [`ROADMAP.md`](ROADMAP.md).

## Bilan

| Étape | Livrées | En cours |
|---|---|---|
| Cyberpunk — E0 : Règlement | 7/7 | 0 |
| Cyberpunk — E1 : Corpus | 8/8 | 0 |
| Cyberpunk — E2 : Compilateur | 17/17 | 0 |
| Cyberpunk — E3 : Plateau | 1/1 | 0 |
| Cyberpunk — E4 : Construction de deck | 18/18 | 0 |
| Cyberpunk — E5 : Analyse de deck | 28/28 | 0 |
| Cyberpunk — E6 : Design de l'analyse | 12/12 | 0 |
| Cyberpunk — E7 : Vues des interactions | 7/8 | 0 |
| Cyberpunk — E8 : Moteur | 65/65 | 0 |
| Cyberpunk — E9 : Plateau | 63/63 | 0 |
| Cyberpunk — E11 : Moteur Rust | 48/48 | 0 |
| Cyberpunk — E12 : Retrait du moteur PHP | 28/28 | 0 |
| Cyberpunk — E13 : Vitesse du moteur Rust | 13/13 | 0 |
| Cyberpunk — E14 : Simulations | 20/20 | 0 |
| Cyberpunk — E15 : Siège MCTS | 12/12 | 0 |
| Cyberpunk — E16 : Values | 13/13 | 0 |
| Cyberpunk — E17 : Playbook | 22/22 | 0 |
| Cyberpunk — E18 : Plans de jeu et mulligan | 14/20 | 0 |
| **Total** | **396/403** | **0** |

## cyberpunk

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E0 | le règlement officiel de Cyberpunk TCG est chargé en base par `cyberpunk:rules:import` (câblé dans `make db`), une ligne par numéro, et se consulte par `/rules` et par l'API comme celui de Riftbound et de One Piece. | 7/7 | [README](E0-reglement/README.md) |
| E1 | chaque carte de Cyberpunk TCG est une ligne `cards` et sa ligne de plugin (CTI), rattachée à son Set, avec son image, importée de façon idempotente par `make db`. | 8/8 | [README](E1-corpus/README.md) |
| E2 | le texte de règle anglais de chaque carte de Cyberpunk TCG est compilé hors ligne, de façon déterministe, en connaissance structurée validée par un schéma versionné, écrit pour ce jeu. | 17/17 | [README](E2-compilateur/README.md) |
| E3 | le designer dispose de la liste complète des gestes du plateau de Cyberpunk TCG à animer, avant qu'un plateau ne soit monté. | 1/1 | [README](E3-plateau/README.md) |
| E4 | un deck de Cyberpunk TCG se construit à l'écran ou s'importe d'une liste au format officiel, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format `standard`. | 18/18 | [README](E4-construction-de-deck/README.md) |
| E5 | un deck de Cyberpunk TCG s'analyse hors ligne : ses KPI, chacun fondé sur une règle du jeu, se calculent à l'import, se situent dans la ligne de base du corpus de decks et se lisent dans son constructeur. | 28/28 | [README](E5-analyse-de-deck/README.md) |
| E6 | l'analyse d'un deck Cyberpunk se lit, d'après le design déposé, sur la fiche du deck et dans le tiroir de son constructeur. | 12/12 | [README](E6-design-de-l-analyse/README.md) |
| E7 | les interactions d'un deck Cyberpunk se lisent en trois vues : la liste offre / demande, une matrice cartes × clefs, un Sankey cartes → clef → cartes. | 7/8 | [README](E7-vues-des-interactions/README.md) |
| E8 | une partie de Cyberpunk TCG à deux joueurs se démarre sur deux listes de decks importées, puis se joue CPU contre CPU de la mise en place à la victoire, avec un état sérialisé et versionné. | 65/65 | [README](E8-moteur/README.md) |
| E9 | un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session du Core. | 63/63 | [README](E9-plateau/README.md) |
| E11 | le moteur de Cyberpunk TCG est réécrit en Rust, action par action dans l'ordre d'une partie, chaque action prouvée identique à l'octet au moteur PHP, jusqu'à jouer une partie entière CPU contre CPU sans PHP. | 48/48 | [README](E11-moteur-rust/README.md) |
| E12 | le moteur Rust de Cyberpunk TCG est validé contre le moteur PHP, le plateau et les sessions jouent sur lui, puis le moteur PHP est supprimé et le Rust fait foi. | 28/28 | [README](E12-retrait-du-moteur-php/README.md) |
| E13 | le moteur Rust de Cyberpunk TCG joue ses simulations aussi vite que son profil le permet, chaque gain mesuré et gardé par les 81 parties à l'octet, et ce que la migration a appris est écrit pour le jeu suivant. | 13/13 | [README](E13-vitesse-du-moteur-rust/README.md) |
| E14 | une campagne de simulations de Cyberpunk TCG se décrit par une configuration, se joue sur le moteur Rust, et rend une synthèse que l'on compare à celle d'une autre campagne, pour découvrir comment un deck doit se jouer selon son adversaire, sa position et sa main de départ. | 20/20 | [README](E14-simulations/README.md) |
| E15 | un siège de Cyberpunk TCG décide par une recherche MCTS sans plan, déterministe par sa graine, se choisit dans une campagne et à la création d'une partie, et les suites de coups qu'il joue se comptent en combos par adversaire et par position. | 12/12 | [README](E15-siege-mcts/README.md) |
| E16 | les values d'un deck de Cyberpunk TCG se déclarent, se mesurent tour par tour contre la ligne de base des règles et contre le deck adverse, et se lisent d'abord en une courbe agrégée qui dit le comportement du deck, puis value par value ; la théorie est écrite pour tout jeu, et l'analyse se refait seule quand le règlement ou le corpus change. | 13/13 | [README](E16-values/README.md) |
| E17 | chaque liste de Cyberpunk TCG a un playbook suivi : ses plays, tirés des combos que des campagnes jouées par `mcts` découvrent, chacun avec sa ligne, ses dérives, ce qui l'interrompt, sa provenance et son poids par adversaire et par position. | 22/22 | [README](E17-playbook/README.md) |
| E18 | un deck de Cyberpunk TCG a des plans de jeu, chacun une suite de plays dans le temps découverte dans le parcours des parties, par adversaire et par position, et son playbook dit pour toute main de départ s'il faut la garder ou la changer, et ce qui a suivi un BREAK. | 14/20 | [README](E18-plans-de-jeu-et-mulligan/README.md) |

### Cyberpunk — E0 : Règlement

- [x] [1.1](E0-reglement/1.1-le-reglement-revision-nov-17-2026-remplace-celui-du-sep-1.md) — Le règlement, révision « NOV 17, 2026 », remplace celui du « SEP 1 » · V1
- [x] [1.2](E0-reglement/1.2-la-faq-officielle-convertie-et-indexee-par-carte.md) — La FAQ officielle, convertie et indexée par carte · V1
- [x] [2.1](E0-reglement/2.1-cyberpunkrulebookparser.md) — `CyberpunkRulebookParser` · V2
- [x] [2.2](E0-reglement/2.2-cyberpunkrulereferenceextractor.md) — `CyberpunkRuleReferenceExtractor` · V2
- [x] [3.1](E0-reglement/3.1-game-rules-porte-le-titre-de-sommaire-d-une-regle.md) — `game_rules` porte le titre de sommaire d'une règle · V3
- [x] [3.2](E0-reglement/3.2-chercher-par-titre-de-sommaire-demande-le-chapitre.md) — Chercher par titre de sommaire demande le chapitre · V3
- [x] [4.1](E0-reglement/4.1-cyberpunk-rules-import-rebranche-dans-make-db.md) — `cyberpunk:rules:import` rebranché dans `make db` · V4

### Cyberpunk — E1 : Corpus

- [x] [1.1](E1-corpus/1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md) — Le corpus Cyberpunk, ses Sets et ses images · V1
- [x] [1.2](E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md) — L'impression par défaut, ses variantes, et la fiche détail · V1
- [x] [1.3](E1-corpus/1.3-classification-recoit-un-game-id-les-classifications-cyberpunk-en-base.md) — `classification` reçoit un `game_id`, les classifications Cyberpunk en base · V1
- [x] [1.4](E1-corpus/1.4-la-fiche-detail-cyberpunk-suit-son-guide-de-design.md) — La fiche détail Cyberpunk suit son guide de design · V1
- [x] [1.5](E1-corpus/1.5-le-deux-points-de-spend-ne-s-affiche-qu-une-fois.md) — Le deux-points de `{Spend}` ne s'affiche qu'une fois · V1
- [x] [1.6](E1-corpus/1.6-le-deux-points-apres-call-est-retire-a-l-affichage.md) — Le deux-points après `{Call}` est retiré à l'affichage · V1
- [x] [1.7](E1-corpus/1.7-les-deux-cartes-de-burn-bright-entrent-au-corpus-refusees-par-la-source.md) — Les deux cartes de Burn Bright entrent au corpus, refusées par la source · V1
- [x] [1.7.1](E1-corpus/1.7.1-les-tests-du-catalogue-suivent-le-corpus-a-156-cartes.md) — Les tests du catalogue suivent le corpus à 156 cartes · V1

### Cyberpunk — E2 : Compilateur

- [x] [0.1](E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md) — Le recensement des formes du texte anglais · V0
- [x] [1.1](E2-compilateur/1.1-le-dictionnaire-ferme-des-mots-clefs.md) — Le dictionnaire fermé des mots-clefs · V1
- [x] [1.2](E2-compilateur/1.2-le-symbole-street-cred-entre-au-dictionnaire.md) — Le symbole ☆ (Street Cred) entre au dictionnaire · V1
- [x] [1.3](E2-compilateur/1.3-les-eddies-au-dictionnaire-le-signe-plus-en-notation.md) — Les Eddies au dictionnaire, le signe plus en notation · V1
- [x] [2.1](E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md) — Le CardAst du Set « Welcome to Night City — Retail » · V2
- [x] [2.2](E2-compilateur/2.2-les-trois-lignes-en-question-se-compilent.md) — Les trois lignes en question se compilent · V2
- [x] [2.3](E2-compilateur/2.3-les-ecarts-de-la-relecture-sont-corriges.md) — Les écarts de la relecture sont corrigés · V2
- [x] [2.4](E2-compilateur/2.4-gunpoint-diplomacy-et-cyberpsychosis-se-compilent.md) — Gunpoint Diplomacy et Cyberpsychosis se compilent · V2
- [x] [2.5](E2-compilateur/2.5-le-texte-herite-d-un-gear.md) — Le texte hérité d'un Gear · V2
- [x] [2.6](E2-compilateur/2.6-le-compilateur-suit-la-faq-officielle.md) — Le compilateur suit la FAQ officielle · V2
- [x] [2.7](E2-compilateur/2.7-riot-shield-reboot-optics-et-synapse-burnout.md) — Riot Shield, Reboot Optics et Synapse Burnout · V2
- [x] [2.8](E2-compilateur/2.8-le-compilateur-apprend-les-renvois.md) — Le compilateur apprend les renvois · V2
- [x] [3.1](E2-compilateur/3.1-la-relecture-independante-du-cardast.md) — La relecture indépendante du CardAst · V3
- [x] [5.1](E2-compilateur/5.1-cards-filtre-le-corpus-cyberpunk.md) — `/cards` filtre le corpus Cyberpunk · V5
- [x] [5.2](E2-compilateur/5.2-un-bouton-remet-les-filtres-a-zero-sauf-le-jeu.md) — Un bouton remet les filtres à zéro, sauf le jeu · V5
- [x] [5.3](E2-compilateur/5.3-les-reponses-de-raulnet-sur-les-filtres.md) — Les réponses de Raulnet sur les filtres · V5
- [x] [5.4](E2-compilateur/5.4-le-bouton-reset-dans-les-barres-de-filtres-des-autres-jeux.md) — Le bouton « Reset » dans les barres de filtres des autres jeux · V5

### Cyberpunk — E3 : Plateau

- [x] [0.1](E3-plateau/0.1-la-liste-des-actions-du-plateau-a-animer.md) — La liste des actions du plateau à animer · V0

### Cyberpunk — E4 : Construction de deck

- [x] [0.1](E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md) — Ce que le constructeur commun suppose de Riftbound · V0
- [x] [1.1](E4-construction-de-deck/1.1-les-sections-d-un-deck-cyberpunk-et-son-format-de-liste.md) — Les sections d'un deck Cyberpunk et son format de liste · V1
- [x] [2.1](E4-construction-de-deck/2.1-cyberpunkdecklistparser.md) — `CyberpunkDeckListParser` · V2
- [x] [2.2](E4-construction-de-deck/2.2-cyberpunkramlimits.md) — `CyberpunkRamLimits` · V2
- [x] [2.3](E4-construction-de-deck/2.3-cyberpunkcopylimit.md) — `CyberpunkCopyLimit` · V2
- [x] [3.1](E4-construction-de-deck/3.1-cyberpunkdecklegality.md) — `CyberpunkDeckLegality` · V3
- [x] [3.2](E4-construction-de-deck/3.2-cyberpunkdeckimporter.md) — `CyberpunkDeckImporter` · V3
- [x] [3.3](E4-construction-de-deck/3.3-cyberpunkbuildcatalog.md) — `CyberpunkBuildCatalog` · V3
- [x] [3.4](E4-construction-de-deck/3.4-cyberpunkdeckmutator.md) — `CyberpunkDeckMutator` · V3
- [x] [3.5](E4-construction-de-deck/3.5-cyberpunkdeckserializer.md) — `CyberpunkDeckSerializer` · V3
- [x] [3.6](E4-construction-de-deck/3.6-cyberpunkimportreview.md) — `CyberpunkImportReview` · V3
- [x] [3.7](E4-construction-de-deck/3.7-les-regles-de-construction-decidees-le-2026-12-06.md) — Les règles de construction décidées le 2026-12-06 · V3
- [x] [4.1](E4-construction-de-deck/4.1-cyberpunk-decks-import.md) — `cyberpunk:decks:import` · V4
- [x] [4.2](E4-construction-de-deck/4.2-l-api-du-constructeur-cyberpunk.md) — L'API `/api/cyberpunk/decks/{id}` · V4
- [x] [4.3](E4-construction-de-deck/4.3-le-pool-de-decks-de-reference.md) — Le pool de decks de référence · V4
- [x] [5.1](E4-construction-de-deck/5.1-decks-lit-un-deck-cyberpunk.md) — `/decks` lit un deck Cyberpunk · V5
- [x] [5.2](E4-construction-de-deck/5.2-l-ecran-du-constructeur-cyberpunk.md) — L'écran du constructeur Cyberpunk · V5
- [x] [5.3](E4-construction-de-deck/5.3-l-import-d-une-liste-a-l-ecran.md) — L'import d'une liste à l'écran · V5

### Cyberpunk — E5 : Analyse de deck

- [x] [0.1](E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md) — Ce que l'analyse d'un deck Cyberpunk demande · V0
- [x] [0.2](E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md) — Ce que l'arbre d'interaction d'un deck Cyberpunk demande · V0
- [x] [1.1](E5-analyse-de-deck/1.1-le-modele-de-jeu-de-l-analyse.md) — Le modèle de jeu de l'analyse · V1
- [x] [1.2](E5-analyse-de-deck/1.2-cardcyberpunk-expose-son-sell-tag.md) — `CardCyberpunk` expose son Sell Tag · V1
- [x] [1.3](E5-analyse-de-deck/1.3-le-vocabulaire-des-clefs-d-interaction.md) — Le vocabulaire des clefs d'interaction · V1
- [x] [2.1](E5-analyse-de-deck/2.1-cyberpunkdeckpopulation.md) — `CyberpunkDeckPopulation` · V2
- [x] [2.2](E5-analyse-de-deck/2.2-cyberpunkturnmodel.md) — `CyberpunkTurnModel` · V2
- [x] [2.3](E5-analyse-de-deck/2.3-cyberpunkdrawkpi.md) — `CyberpunkDrawKpi` · V2
- [x] [2.4](E5-analyse-de-deck/2.4-cyberpunksellkpi.md) — `CyberpunkSellKpi` · V2
- [x] [2.5](E5-analyse-de-deck/2.5-cyberpunkcostkpi.md) — `CyberpunkCostKpi` · V2
- [x] [2.6](E5-analyse-de-deck/2.6-cyberpunklegendkpi-et-cyberpunkcompositionkpi.md) — `CyberpunkLegendKpi` et `CyberpunkCompositionKpi` · V2
- [x] [2.7](E5-analyse-de-deck/2.7-les-kpi-qui-lisent-le-texte-compile.md) — Les KPI qui lisent le texte compilé · V2
- [x] [2.8](E5-analyse-de-deck/2.8-cyberpunkgigkpi.md) — `CyberpunkGigKpi` · V2
- [x] [2.9](E5-analyse-de-deck/2.9-cyberpunkinteractionindex.md) — `CyberpunkInteractionIndex` · V2
- [x] [2.10](E5-analyse-de-deck/2.10-cyberpunkdeckinteractions.md) — `CyberpunkDeckInteractions` · V2
- [x] [3.1](E5-analyse-de-deck/3.1-cyberpunkdeckanalyse.md) — `CyberpunkDeckAnalyse` · V3
- [x] [3.2](E5-analyse-de-deck/3.2-le-service-du-graphe-d-interaction.md) — Le service du graphe d'interaction · V3
- [x] [4.1](E5-analyse-de-deck/4.1-make-db-analyse-les-decks-cyberpunk.md) — `make db` analyse les decks Cyberpunk · V4
- [x] [4.2](E5-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-cyberpunk.md) — La ligne de base de corpus de Cyberpunk · V4
- [x] [4.3](E5-analyse-de-deck/4.3-l-api-d-analyse-du-constructeur-cyberpunk.md) — L'API d'analyse du constructeur Cyberpunk · V4
- [x] [4.4](E5-analyse-de-deck/4.4-l-api-du-graphe-d-interaction-cyberpunk.md) — L'API du graphe d'interaction Cyberpunk · V4
- [x] [5.1](E5-analyse-de-deck/5.1-le-tiroir-d-analyse-du-constructeur-cyberpunk.md) — Le tiroir d'analyse du constructeur Cyberpunk · V5
- [x] [5.2](E5-analyse-de-deck/5.2-les-limites-et-la-verification-de-l-analyse.md) — Les limites et la vérification de l'analyse · V5
- [x] [5.3](E5-analyse-de-deck/5.3-les-controles-des-kpi-et-les-tables-situables.md) — Les contrôles des KPI et les tables situables · V5
- [x] [5.4](E5-analyse-de-deck/5.4-l-onglet-interactions-du-tiroir-d-analyse.md) — L'onglet « Interactions » du tiroir d'analyse · V5
- [x] [5.5](E5-analyse-de-deck/5.5-les-limites-du-graphe-d-interaction.md) — Les limites du graphe d'interaction · V5
- [x] [5.6](E5-analyse-de-deck/5.6-la-lisibilite-du-tiroir-d-analyse.md) — La lisibilité du tiroir d'analyse · V5
- [x] [5.7](E5-analyse-de-deck/5.7-l-apercu-de-carte-du-constructeur-cyberpunk.md) — L'aperçu de carte du constructeur Cyberpunk · V5

### Cyberpunk — E6 : Design de l'analyse

- [x] [0.1](E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md) — Ce que le design de l'analyse demande · V0
- [x] [1.1](E6-design-de-l-analyse/1.1-le-contrat-de-fiche-de-deck-au-core.md) — Le contrat de fiche de deck au Core · V1
- [x] [1.2](E6-design-de-l-analyse/1.2-la-fiche-commune-laisse-un-jeu-fournir-sa-legalite.md) — La fiche commune laisse un jeu fournir sa légalité · V1
- [x] [2.1](E6-design-de-l-analyse/2.1-la-selection-what-stands-out.md) — La sélection « What stands out » · V2
- [x] [2.2](E6-design-de-l-analyse/2.2-la-checklist-de-legalite-en-anglais.md) — La checklist de légalité en anglais · V2
- [x] [3.1](E6-design-de-l-analyse/3.1-la-couche-deck-analysis-cp-css-entre-dans-le-depot.md) — La couche `deck-analysis-cp.css` entre dans le dépôt · V3
- [x] [3.2](E6-design-de-l-analyse/3.2-les-blocs-de-l-analyse-et-ses-sept-familles.md) — Les blocs de l'analyse et ses sept familles, dessinés au serveur · V3
- [x] [3.3](E6-design-de-l-analyse/3.3-la-table-offre-demande-et-la-place-du-graphe.md) — La table offre / demande et la place du graphe · V3
- [x] [3.4](E6-design-de-l-analyse/3.4-la-colonne-de-synthese-et-le-resume-de-legalite.md) — La colonne de synthèse et le résumé de légalité · V3
- [x] [4.1](E6-design-de-l-analyse/4.1-la-route-du-dessin-de-l-analyse.md) — La route du dessin de l'analyse · V4
- [x] [5.1](E6-design-de-l-analyse/5.1-le-tiroir-du-constructeur-au-design.md) — Le tiroir du constructeur au design · V5
- [x] [5.2](E6-design-de-l-analyse/5.2-la-fiche-d-un-deck-cyberpunk-au-design.md) — La fiche d'un deck Cyberpunk au design · V5

### Cyberpunk — E7 : Vues des interactions

- [x] [0.1](E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md) — Ce que la matrice et le Sankey des interactions demandent · V0
- [x] [2.1](E7-vues-des-interactions/2.1-la-vue-de-la-matrice-cartes-clefs.md) — La vue de la matrice cartes × clefs · V2
- [x] [2.2](E7-vues-des-interactions/2.2-les-noeuds-et-les-liens-du-sankey.md) — Les nœuds et les liens du Sankey · V2
- [x] [3.1](E7-vues-des-interactions/3.1-le-gabarit-et-la-feuille-de-la-matrice.md) — Le gabarit et la feuille de la matrice · V3
- [x] [4.1](E7-vues-des-interactions/4.1-le-dessin-sert-la-matrice-et-le-sankey.md) — Le dessin sert la matrice et le Sankey · V4
- [x] [5.1](E7-vues-des-interactions/5.1-le-bouton-et-la-fenetre-de-la-matrice.md) — Le bouton et la fenêtre de la matrice · V5
- [x] [5.2](E7-vues-des-interactions/5.2-le-sankey-au-navigateur.md) — Le Sankey au navigateur · V5
- [ ] [5.3](E7-vues-des-interactions/5.3-le-retrait-du-graphe-en-svg.md) — Le retrait du graphe en SVG · V5

### Cyberpunk — E8 : Moteur

- [x] [1.1](E8-moteur/1.1-le-vocabulaire-et-l-etat.md) — Le vocabulaire et l'état · V1
- [x] [1.1.1](E8-moteur/1.1.1-un-de-au-fixer-montre-sa-valeur-maximale.md) — Un dé au Fixer montre sa valeur maximale · V1
- [x] [1.2](E8-moteur/1.2-les-demandes-et-les-actions-legales.md) — Les demandes et les actions légales · V1
- [x] [1.3](E8-moteur/1.3-le-contrat-d-etat-1-0.md) — Le contrat d'état 1.0 · V1
- [x] [1.4](E8-moteur/1.4-le-tour-dans-l-etat-et-le-contrat-1-1.md) — Le tour dans l'état, et le contrat 1.1 · V1
- [x] [1.5](E8-moteur/1.5-les-demandes-et-les-actions-du-tour.md) — Les demandes et les actions du tour · V1
- [x] [1.6](E8-moteur/1.6-le-cardast-en-partie-et-le-registre-du-moteur.md) — Le CardAst en partie et le registre du moteur · V1
- [x] [1.7](E8-moteur/1.7-les-effets-dans-l-etat-et-le-contrat-1-5.md) — Les effets dans l'état, et le contrat 1.5 · V1
- [x] [1.8](E8-moteur/1.8-les-demandes-d-effet.md) — Les demandes d'effet · V1
- [x] [2.1](E8-moteur/2.1-le-hasard-tire-de-la-graine.md) — Le hasard tiré de la graine · V2
- [x] [2.2](E8-moteur/2.2-le-deck-d-une-partie.md) — Le deck d'une partie · V2
- [x] [2.2.1](E8-moteur/2.2.1-la-limite-d-exemplaires-compte-le-sideboard.md) — La limite d'exemplaires compte le sideboard · V2
- [x] [2.3](E8-moteur/2.3-la-mise-en-place.md) — La mise en place · V2
- [x] [2.3.1](E8-moteur/2.3.1-les-legends-se-depensent-apres-les-mulligans.md) — Les Legends se dépensent après les mulligans · V2
- [x] [2.4](E8-moteur/2.4-la-partie-declaree.md) — La partie déclarée · V2
- [x] [2.5](E8-moteur/2.5-les-caracteristiques-d-une-carte-en-partie.md) — Les caractéristiques d'une carte en partie · V2
- [x] [2.6](E8-moteur/2.6-la-start-phase.md) — La Start Phase · V2
- [x] [2.7](E8-moteur/2.7-payer-vendre-et-appeler-une-legend.md) — Payer, vendre et appeler une Legend · V2
- [x] [2.8](E8-moteur/2.8-jouer-une-carte.md) — Jouer une carte · V2
- [x] [2.9](E8-moteur/2.9-l-attaque.md) — L'attaque · V2
- [x] [2.10](E8-moteur/2.10-la-fin-du-tour-l-overtime-et-la-fin-de-partie.md) — La fin du tour, l'overtime et la fin de partie · V2
- [x] [2.11](E8-moteur/2.11-la-partie-declaree-joue-un-tour.md) — La partie déclarée joue un tour · V2
- [x] [2.12](E8-moteur/2.12-la-file-des-effets-en-attente-et-l-executeur.md) — La file des effets en attente et l'exécuteur · V2
- [x] [2.13](E8-moteur/2.13-les-declencheurs-a-mot-clef.md) — Les déclencheurs à mot-clef · V2
- [x] [2.14](E8-moteur/2.14-les-verbes-de-la-main-et-du-deck.md) — Les verbes de la main et du deck · V2
- [x] [2.15](E8-moteur/2.15-la-power-derivee-les-effets-a-duree-et-les-verbes-du-terrain.md) — La Power dérivée, les effets à durée et les verbes du terrain · V2
- [x] [2.16](E8-moteur/2.16-les-verbes-des-gigs.md) — Les verbes des Gigs · V2
- [x] [2.17](E8-moteur/2.17-les-textes-de-program-et-les-choix.md) — Les textes de Program et les choix · V2
- [x] [2.18](E8-moteur/2.18-les-declencheurs-ecrits-en-clair.md) — Les déclencheurs écrits en clair · V2
- [x] [2.19](E8-moteur/2.19-les-effets-actives-et-leurs-couts.md) — Les effets activés et leurs coûts · V2
- [x] [2.20](E8-moteur/2.20-les-effets-persistants.md) — Les effets persistants · V2
- [x] [2.21](E8-moteur/2.21-les-remplacements.md) — Les remplacements · V2
- [x] [2.22](E8-moteur/2.22-les-mots-clefs-d-effet.md) — Les mots-clefs d'effet · V2
- [x] [2.23](E8-moteur/2.23-le-corpus-entier.md) — Le corpus entier · V2
- [x] [2.23.1](E8-moteur/2.23.1-les-formes-des-verbes-ecrits.md) — Les formes des verbes écrits · V2
- [x] [2.23.2](E8-moteur/2.23.2-l-attaque-par-un-effet-et-les-interdictions-a-duree.md) — L'attaque par un effet et les interdictions à durée · V2
- [x] [2.23.3](E8-moteur/2.23.3-les-evenements-et-les-conditions-restants.md) — Les événements et les conditions restants · V2
- [x] [2.23.4](E8-moteur/2.23.4-les-persistants-et-les-remplacements-restants.md) — Les persistants et les remplacements restants · V2
- [x] [2.23.5](E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md) — La destination d'un Program et la mémoire d'un Gear · V2
- [x] [2.23.6](E8-moteur/2.23.6-un-effet-n-offre-que-les-cartes-payables.md) — Un effet qui fait jouer en payant n'offre que les cartes payables · V2
- [x] [2.23.7](E8-moteur/2.23.7-le-defeated-d-un-gear-se-lit-sur-son-porteur-vaincu.md) — Le {Defeated} d'un Gear se lit sur son porteur vaincu · V2
- [x] [2.23.8](E8-moteur/2.23.8-spend-a-rival-unit-offre-toute-unit-rivale.md) — « Spend a rival Unit » offre toute Unit rivale · V2
- [x] [2.23.9](E8-moteur/2.23.9-une-legend-sur-le-field-est-aussi-une-unit.md) — Une Legend sur le field est aussi une Unit · V2
- [x] [2.23.10](E8-moteur/2.23.10-le-quick-d-une-legend-du-legends-area-s-offre-en-react-step.md) — Le {Quick} d'une Legend du Legends area s'offre en React Step · V2
- [x] [2.23.11](E8-moteur/2.23.11-le-quick-d-un-gear-equipe-a-une-legend-du-legends-area-s-offre-en-react-step.md) — Le {Quick} d'un Gear équipé à une Legend du Legends area s'offre en React Step · V2
- [x] [2.23.12](E8-moteur/2.23.12-river-ward-s-active-sans-gear-jouable-en-main.md) — River Ward s'active sans Gear jouable en main · V2
- [x] [2.23.13](E8-moteur/2.23.13-un-remplacement-dont-la-carte-a-quitte-le-jeu-ne-s-offre-plus.md) — Un remplacement dont la carte a quitté le jeu ne s'offre plus · V2
- [x] [3.1](E8-moteur/3.1-la-politique-d-aveu-de-la-mise-en-place.md) — La politique d'aveu de la mise en place · V3
- [x] [3.2](E8-moteur/3.2-la-politique-d-aveu-du-tour.md) — La politique d'aveu du tour · V3
- [x] [3.3](E8-moteur/3.3-baseline-devant-les-effets.md) — `baseline` devant les effets · V3
- [x] [4.1](E8-moteur/4.1-creer-une-partie.md) — Créer une partie · V4
- [x] [4.1.1](E8-moteur/4.1.1-new-game-est-masque-pour-cyberpunk.md) — « New game » est masqué pour Cyberpunk · V4
- [x] [4.2](E8-moteur/4.2-avancer-et-repondre.md) — Avancer et répondre · V4
- [x] [4.3](E8-moteur/4.3-la-projection-par-siege.md) — La projection par siège · V4
- [x] [4.3.1](E8-moteur/4.3.1-la-nature-de-la-demande-de-l-autre-siege-est-publique.md) — La nature de la demande de l'autre siège est publique · V4
- [x] [4.4](E8-moteur/4.4-cyberpunk-game-init.md) — `cyberpunk:game:init` · V4
- [x] [4.5](E8-moteur/4.5-les-parties-de-fixture.md) — Les parties de fixture · V4
- [x] [4.6](E8-moteur/4.6-avancer-repondre-et-projeter-un-tour.md) — Avancer, répondre et projeter un tour · V4
- [x] [4.7](E8-moteur/4.7-les-parties-de-fixture-du-tour.md) — Les parties de fixture du tour · V4
- [x] [4.8](E8-moteur/4.8-les-demandes-d-effet-par-les-routes.md) — Les demandes d'effet par les routes · V4
- [x] [4.9](E8-moteur/4.9-les-parties-de-fixture-des-effets.md) — Les parties de fixture des effets · V4
- [x] [4.10](E8-moteur/4.10-le-backlog-des-mecaniques-par-set.md) — Le backlog des mécaniques, par Set · V4
- [x] [5.1](E8-moteur/5.1-la-mesure-du-palier-a.md) — La mesure du palier A · V5
- [x] [5.2](E8-moteur/5.2-la-mesure-d-une-partie-entiere.md) — La mesure d'une partie entière · V5
- [x] [5.3](E8-moteur/5.3-la-mesure-de-cloture.md) — La mesure de clôture · V5

### Cyberpunk — E9 : Plateau

- [x] [3.1](E9-plateau/3.1-la-page-de-partie-et-ses-zones.md) — La page de partie et ses zones, à la place du plateau de Mistral · V3
- [x] [3.2](E9-plateau/3.2-les-ecrans-de-creation.md) — Les écrans de création d'une partie Cyberpunk · V3
- [x] [3.3](E9-plateau/3.3-les-trois-legends-en-vignettes.md) — Les trois Legends en vignettes · V3
- [x] [3.4](E9-plateau/3.4-le-kit-d-animation-recoit-la-modale-de-reaction-b15.md) — Le kit d'animation reçoit la modale de réaction (B15) · V3
- [x] [3.5](E9-plateau/3.5-le-kit-d-animation-recoit-la-modale-d-ajustement-d-un-gig.md) — Le kit d'animation reçoit la modale d'ajustement d'un Gig · V3
- [x] [4.1](E9-plateau/4.1-la-partie-de-test-du-plateau.md) — La partie de test du plateau · V4
- [x] [4.2](E9-plateau/4.2-ce-que-la-projection-sert-au-plateau.md) — Ce que la projection sert au plateau · V4
- [x] [4.3](E9-plateau/4.3-le-journal-masque-par-siege.md) — Le journal masqué par siège · V4
- [x] [4.4](E9-plateau/4.4-ce-que-la-projection-sert-encore.md) — Ce que la projection sert encore · V4
- [x] [5.1](E9-plateau/5.1-la-mise-en-place-a-l-ecran.md) — La mise en place à l'écran · V5
- [x] [5.2](E9-plateau/5.2-le-lecteur-de-pas.md) — Le lecteur de pas · V5
- [x] [5.3](E9-plateau/5.3-le-roll-in.md) — Le roll in · V5
- [x] [5.4](E9-plateau/5.4-le-menu-d-actions.md) — Le menu d'actions d'une carte · V5
- [x] [5.4.1](E9-plateau/5.4.1-chaque-action-du-menu-prend-la-forme-d-un-bouton-de-vos-gestes.md) — Chaque action du menu prend la forme d'un bouton de VOS GESTES · V5
- [x] [5.4.2](E9-plateau/5.4.2-les-entrees-du-menu-sans-symbole-reservent-sa-place.md) — Les entrées du menu sans symbole réservent sa place · V5
- [x] [5.5](E9-plateau/5.5-sell-for-turn.md) — Sell for Turn · V5
- [x] [5.6](E9-plateau/5.6-call-a-legend.md) — Call a Legend · V5
- [x] [5.6.1](E9-plateau/5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md) — Call a Legend au clic droit, avec son bouton et son prix · V5
- [x] [5.7](E9-plateau/5.7-jouer-une-unit.md) — Jouer une Unit · V5
- [x] [5.8](E9-plateau/5.8-jouer-un-gear.md) — Jouer un Gear · V5
- [x] [5.9](E9-plateau/5.9-attaquer-une-unit.md) — Attaquer une Unit : le Fight · V5
- [x] [5.10](E9-plateau/5.10-attaquer-un-gig.md) — Attaquer un Gig : le Steal · V5
- [x] [5.11](E9-plateau/5.11-la-react-step.md) — La React Step, sans réponse · V5
- [x] [5.12](E9-plateau/5.12-passer-le-tour.md) — Passer le tour et la fin du tour · V5
- [x] [5.13](E9-plateau/5.13-le-refus.md) — Le refus · V5
- [x] [5.14](E9-plateau/5.14-la-fin-de-partie.md) — La fin de partie · V5
- [x] [5.15](E9-plateau/5.15-l-overtime.md) — L'overtime · V5
- [x] [5.16](E9-plateau/5.16-la-concession.md) — La concession · V5
- [x] [5.17](E9-plateau/5.17-le-glisser-deposer.md) — Le glisser-déposer · V5
- [x] [5.17.1](E9-plateau/5.17.1-le-scenario-du-glisser-ne-rougit-plus-sous-charge.md) — Le scénario du glisser ne rougit plus sous charge · V5
- [x] [5.17.2](E9-plateau/5.17.2-les-trois-scenarios-qui-rougissent-encore-sous-charge.md) — Les trois scénarios qui rougissent encore sous charge · V5
- [x] [5.18](E9-plateau/5.18-la-partie-jouee-en-entier.md) — La partie jouée en entier, et la clôture du palier B · V5
- [x] [5.19](E9-plateau/5.19-l-ecran-lit-ce-que-la-projection-sert.md) — L'écran lit ce que la projection sert · V5
- [x] [5.20](E9-plateau/5.20-l-envoi-qui-n-aboutit-pas.md) — L'envoi qui n'aboutit pas · V5
- [x] [5.21](E9-plateau/5.21-le-tour-de-l-adversaire.md) — Le tour de l'adversaire · V5
- [x] [5.21.1](E9-plateau/5.21.1-les-scenarios-du-tour-de-l-adversaire-ne-dependent-plus-de-l-horloge.md) — Les scénarios du tour de l'adversaire ne dépendent plus de l'horloge · V5
- [x] [5.22](E9-plateau/5.22-les-retouches-de-forme.md) — Les retouches de forme · V5
- [x] [5.23](E9-plateau/5.23-les-lectures-ajoutees-au-plateau.md) — Les lectures ajoutées au plateau · V5
- [x] [5.24](E9-plateau/5.24-le-journal-a-l-ecran.md) — Le journal à l'écran · V5
- [x] [5.24.1](E9-plateau/5.24.1-le-journal-prend-les-specifications-de-celui-de-one-piece.md) — Le journal prend les spécifications de celui de One Piece · V5
- [x] [5.24.2](E9-plateau/5.24.2-le-journal-suit-one-piece-refus-pas-imposes-nom-du-joueur.md) — Le journal suit One Piece : refus, pas imposés, nom du joueur · V5
- [x] [5.25](E9-plateau/5.25-la-barre-laterale-en-trois-zones-et-sa-barre-d-outils.md) — La barre latérale en trois zones, et sa barre d'outils · V5
- [x] [5.25.1](E9-plateau/5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md) — Les gestes servis, et la Demande réduite à « Terminer le tour » · V5
- [x] [5.26](E9-plateau/5.26-la-file-des-effets-et-l-effet-en-cours.md) — La file des effets et l'effet en cours · V5
- [x] [5.27](E9-plateau/5.27-ordonner-les-effets-declenches-ensemble.md) — Ordonner les effets déclenchés ensemble · V5
- [x] [5.28](E9-plateau/5.28-bloquer.md) — Bloquer · V5
- [x] [5.29](E9-plateau/5.29-les-autres-reponses-de-la-react-step.md) — Les autres réponses de la React Step · V5
- [x] [5.30](E9-plateau/5.30-jouer-un-program.md) — Jouer un Program · V5
- [x] [5.31](E9-plateau/5.31-l-effet-facultatif.md) — L'effet facultatif · V5
- [x] [5.32](E9-plateau/5.32-choisir-une-cible-parmi-des-cartes.md) — Choisir une cible parmi des cartes · V5
- [x] [5.33](E9-plateau/5.33-choisir-un-gig.md) — Choisir un Gig · V5
- [x] [5.34](E9-plateau/5.34-choisir-un-nombre.md) — Choisir un nombre · V5
- [x] [5.34.1](E9-plateau/5.34.1-la-modale-d-ajustement-ecrit-l-arrivee.md) — La modale d'ajustement écrit l'arrivée · V5
- [x] [5.35](E9-plateau/5.35-choisir-une-option.md) — Choisir une option · V5
- [x] [5.36](E9-plateau/5.36-la-fenetre-de-consultation.md) — La fenêtre de consultation · V5
- [x] [5.37](E9-plateau/5.37-activer-un-effet.md) — Activer un effet · V5
- [x] [5.38](E9-plateau/5.38-une-legend-au-field-et-go-solo.md) — Une Legend au field, et {Go Solo} · V5
- [x] [5.39](E9-plateau/5.39-les-remplacements.md) — Les remplacements · V5
- [x] [5.40](E9-plateau/5.40-les-effets-de-l-adversaire.md) — Les effets de l'adversaire · V5
- [x] [5.41](E9-plateau/5.41-la-partie-d-effets-jouee-en-entier-et-la-cloture-du-palier-c.md) — La partie d'effets jouée en entier, et la clôture du palier C · V5
- [x] [5.42](E9-plateau/5.42-plus-aucun-identifiant-brut-n-est-montre-au-joueur.md) — Plus aucun identifiant brut n'est montré au joueur · V5
- [x] [5.43](E9-plateau/5.43-la-source-d-un-effet-partie-en-zone-cachee-est-masquee-partout.md) — La source d'un effet partie en zone cachée est masquée partout · V5
- [x] [5.44](E9-plateau/5.44-le-texte-et-le-modificateur-d-une-source-cachee-sont-masques.md) — Le texte et le modificateur d'une source cachée sont masqués · V5

### Cyberpunk — E11 : Moteur Rust

- [x] [0.1](E11-moteur-rust/0.1-rust-explique-a-raulnet.md) — Rust expliqué à Raulnet · V0
- [x] [0.2](E11-moteur-rust/0.2-le-squelette-c-purge.md) — Le squelette C++ purgé · V0
- [x] [1.1](E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md) — Le workspace Rust, son core et son conteneur · V1
- [x] [1.2](E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md) — Le contrat d'état : le JSON relu et réécrit à l'octet · V1
- [x] [1.3](E11-moteur-rust/1.3-le-contrat-du-tirage-seededchance-reproduit.md) — Le contrat du tirage : SeededChance reproduit · V1
- [x] [1.4](E11-moteur-rust/1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md) — Le contrat des cartes : les CardAst et les caractéristiques lus · V1
- [x] [1.5](E11-moteur-rust/1.5-le-contrat-http-du-service.md) — Le contrat HTTP du service · V1
- [x] [1.6](E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md) — Le harnais de parité et son registre · V1
- [x] [2.1](E11-moteur-rust/2.1-les-faits-et-leur-application.md) — Les faits et leur application · V2
- [x] [2.2](E11-moteur-rust/2.2-les-invariants-de-l-etat.md) — Les invariants de l'état · V2
- [x] [2.2.1](E11-moteur-rust/2.2.1-une-legend-equipee-renvoyee-sous-le-deck-est-retiree-du-jeu.md) — Une Legend équipée renvoyée sous le deck est retirée du jeu · V2
- [x] [2.2.2](E11-moteur-rust/2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md) — L'attaque prend fin dès qu'une de ses cartes quitte le terrain · V2
- [x] [2.3](E11-moteur-rust/2.3-les-offres-et-le-verdict-d-une-action.md) — Les offres et le verdict d'une action · V2
- [x] [2.4](E11-moteur-rust/2.4-le-paiement.md) — Le paiement · V2
- [x] [3.1](E11-moteur-rust/3.1-la-mise-en-place-qui-commence.md) — La mise en place : qui commence · V3
- [x] [3.2](E11-moteur-rust/3.2-la-mise-en-place-le-mulligan.md) — La mise en place : le mulligan · V3
- [x] [3.3](E11-moteur-rust/3.3-le-debut-du-tour.md) — Le début du tour · V3
- [x] [3.4](E11-moteur-rust/3.4-le-roll-in.md) — Le Roll In · V3
- [x] [3.5](E11-moteur-rust/3.5-passer-le-tour.md) — Passer le tour · V3
- [x] [3.6](E11-moteur-rust/3.6-vendre-une-carte.md) — Vendre une carte · V3
- [x] [3.7](E11-moteur-rust/3.7-jouer-une-unit.md) — Jouer une Unit · V3
- [x] [3.8](E11-moteur-rust/3.8-jouer-un-gear.md) — Jouer un Gear · V3
- [x] [3.9](E11-moteur-rust/3.9-jouer-un-program.md) — Jouer un Program · V3
- [x] [3.10](E11-moteur-rust/3.10-appeler-une-legend.md) — Appeler une Legend · V3
- [x] [3.11](E11-moteur-rust/3.11-une-legend-au-field.md) — Une Legend au field · V3
- [x] [3.12](E11-moteur-rust/3.12-attaquer.md) — Attaquer · V3
- [x] [3.13](E11-moteur-rust/3.13-la-react-step.md) — La React Step · V3
- [x] [3.14](E11-moteur-rust/3.14-le-combat.md) — Le combat · V3
- [x] [3.15](E11-moteur-rust/3.15-le-vol-d-un-gig.md) — Le vol d'un Gig · V3
- [x] [3.16](E11-moteur-rust/3.16-la-fin-de-partie.md) — La fin de partie · V3
- [x] [3.17](E11-moteur-rust/3.17-baseline-en-rust.md) — baseline en Rust · V3
- [x] [3.18](E11-moteur-rust/3.18-le-socle-des-effets.md) — Le socle des effets · V3
- [x] [3.19](E11-moteur-rust/3.19-les-conditions.md) — Les conditions · V3
- [x] [3.20](E11-moteur-rust/3.20-les-cibles-et-les-comptes.md) — Les cibles et les comptes · V3
- [x] [3.21](E11-moteur-rust/3.21-les-verbes-de-zone.md) — Les verbes de zone · V3
- [x] [3.22](E11-moteur-rust/3.22-les-verbes-du-terrain.md) — Les verbes du terrain · V3
- [x] [3.23](E11-moteur-rust/3.23-les-verbes-des-gigs-et-des-eddies.md) — Les verbes des Gigs et des Eddies · V3
- [x] [3.24](E11-moteur-rust/3.24-les-verbes-de-choix-et-de-permission.md) — Les verbes de choix et de permission · V3
- [x] [3.25](E11-moteur-rust/3.25-les-effets-persistants.md) — Les effets persistants · V3
- [x] [3.26](E11-moteur-rust/3.26-les-remplacements.md) — Les remplacements · V3
- [x] [3.27](E11-moteur-rust/3.27-les-restrictions.md) — Les restrictions · V3
- [x] [3.28](E11-moteur-rust/3.28-activer-un-effet.md) — Activer un effet · V3
- [x] [3.29](E11-moteur-rust/3.29-les-evenements-entendus.md) — Les événements entendus · V3
- [x] [4.1](E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md) — Le moteur Cyberpunk servi par les routes de jeu · V4
- [x] [4.2](E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md) — La partie entière jouée en Rust · V4
- [x] [4.3](E11-moteur-rust/4.3-le-pont-php.md) — Le pont PHP · V4
- [x] [4.4](E11-moteur-rust/4.4-la-vitesse-mesuree.md) — La vitesse mesurée · V4
- [x] [5.1](E11-moteur-rust/5.1-les-81-parties-a-l-octet-en-rust.md) — Les 81 parties à l'octet en Rust · V5

### Cyberpunk — E12 : Retrait du moteur PHP

- [x] [0.1](E12-retrait-du-moteur-php/0.1-l-inventaire-de-ce-qui-lit-le-moteur-php.md) — L'inventaire de ce qui lit le moteur PHP · V0
- [x] [1.1](E12-retrait-du-moteur-php/1.1-les-routes-nouvelles-ecrites-au-contrat.md) — Les routes nouvelles écrites au contrat · V1
- [x] [1.2](E12-retrait-du-moteur-php/1.2-le-format-d-un-cas-de-scenario-cartes-comprises.md) — Le format d'un cas de scénario, cartes comprises · V1
- [x] [1.3](E12-retrait-du-moteur-php/1.3-le-corpus-des-vues-ecrit-par-le-php.md) — Le corpus des vues, écrit par le PHP · V1
- [x] [2.1](E12-retrait-du-moteur-php/2.1-l-origine-d-une-partie-en-rust.md) — L'origine d'une partie en Rust · V2
- [x] [2.2](E12-retrait-du-moteur-php/2.2-la-decision-d-un-siege-cpu-servie-par-le-rust.md) — La décision d'un siège CPU servie par le Rust · V2
- [x] [2.3](E12-retrait-du-moteur-php/2.3-le-comportement-qui-joue-au-hasard-en-php-et-en-rust.md) — Le comportement qui joue au hasard, en PHP et en Rust · V2
- [x] [2.4](E12-retrait-du-moteur-php/2.4-la-vue-d-un-siege-le-masque-et-ses-lectures.md) — La vue d'un siège : le masque et ses lectures · V2
- [x] [2.5](E12-retrait-du-moteur-php/2.5-le-board-de-la-vue.md) — Le board de la vue · V2
- [x] [2.6](E12-retrait-du-moteur-php/2.6-les-effets-et-les-offres-de-la-vue.md) — Les effets et les offres de la vue · V2
- [x] [2.7](E12-retrait-du-moteur-php/2.7-le-pas-d-un-rang-en-forme-d-ecran.md) — Le pas d'un rang en forme d'écran · V2
- [x] [2.8](E12-retrait-du-moteur-php/2.8-le-journal-d-une-partie-servi-par-le-rust.md) — Le journal d'une partie servi par le Rust · V2
- [x] [2.9](E12-retrait-du-moteur-php/2.9-l-export-des-scenarios-des-tests-du-moteur.md) — L'export des scénarios des tests du moteur · V2
- [x] [3.1](E12-retrait-du-moteur-php/3.1-les-graines-en-plus-comparees-a-l-octet.md) — Les graines en plus, comparées à l'octet · V3
- [x] [3.2](E12-retrait-du-moteur-php/3.2-les-scenarios-rejoues-par-le-rust.md) — Les scénarios rejoués par le Rust · V3
- [x] [3.3](E12-retrait-du-moteur-php/3.3-les-deux-erreurs-nommees.md) — Les deux erreurs nommées · V3
- [x] [3.4](E12-retrait-du-moteur-php/3.4-la-route-de-la-concession.md) — La route de la concession · V3
- [x] [3.5](E12-retrait-du-moteur-php/3.5-les-cartes-et-la-couverture-ecrites-sans-le-moteur-php.md) — Les cartes et la couverture écrites sans le moteur PHP · V3
- [x] [3.6](E12-retrait-du-moteur-php/3.6-le-rust-calcule-coverage-json.md) — Le Rust calcule `coverage.json` · V3
- [x] [4.1](E12-retrait-du-moteur-php/4.1-une-session-creee-et-jouee-sur-le-rust.md) — Une session créée et jouée sur le Rust · V4
- [x] [4.2](E12-retrait-du-moteur-php/4.2-la-projection-le-journal-et-la-concession-d-une-session-sur-le-rust.md) — La projection, le journal et la concession d'une session sur le Rust · V4
- [x] [4.3](E12-retrait-du-moteur-php/4.3-les-textes-d-affichage-lisent-la-vue.md) — Les textes d'affichage lisent la vue · V4
- [x] [4.4](E12-retrait-du-moteur-php/4.4-les-parties-declarees-et-les-fixtures-sur-le-rust.md) — Les parties déclarées et les fixtures sur le Rust · V4
- [x] [4.5](E12-retrait-du-moteur-php/4.5-la-mesure-et-l-export-ecrits-par-le-rust.md) — La mesure et l'export écrits par le Rust · V4
- [x] [5.0](E12-retrait-du-moteur-php/5.0-les-listes-de-decks-portent-leurs-domaines.md) — Les listes de decks portent leurs domaines · V5
- [x] [5.1](E12-retrait-du-moteur-php/5.1-le-plateau-joue-sur-le-rust.md) — Le plateau joué sur le Rust · V5
- [x] [5.2](E12-retrait-du-moteur-php/5.2-le-gel-la-derniere-reference-du-php.md) — Le gel : la dernière référence du PHP · V5
- [x] [5.3](E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md) — Le retrait du moteur PHP · V5

### Cyberpunk — E13 : Vitesse du moteur Rust

- [x] [0.1](E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md) — Le profil d'une partie jouée en Rust · V0
- [x] [1.1](E13-vitesse-du-moteur-rust/1.1-le-banc-de-vitesse-du-core.md) — Le banc de vitesse du core · V1
- [x] [1.2](E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md) — La partie jouée sans empreinte · V1
- [x] [2.1](E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md) — Le profil de compilation release · V2
- [x] [2.2](E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md) — Les cartes préparées au chargement · V2
- [x] [2.3](E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md) — L'état modifié en place · V2
- [x] [2.4](E13-vitesse-du-moteur-rust/2.4-les-auditeurs-filtres-avant-d-etre-batis.md) — Les auditeurs filtrés avant d'être bâtis · V2
- [x] [2.5](E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md) — Une carte désignée par son numéro · V2
- [x] [2.6](E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md) — Les effets persistants lus une fois par offre · V2
- [x] [2.7](E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md) — L'allocateur du service · V2
- [x] [3.1](E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md) — Les parties jouées en parallèle · V3
- [x] [4.1](E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md) — Le débit des simulations publié · V4
- [x] [5.1](E13-vitesse-du-moteur-rust/5.1-le-guide-de-migration-d-un-moteur-en-rust.md) — Le guide de migration d'un moteur en Rust · V5

### Cyberpunk — E14 : Simulations

- [x] [0.1](E14-simulations/0.1-le-hasard-tire-par-source.md) — Le hasard tiré par source · V0
- [x] [0.2](E14-simulations/0.2-le-plafond-de-fils-mesure.md) — Le plafond de fils mesuré · V0
- [x] [0.3](E14-simulations/0.3-le-masquage-d-une-attaque-et-du-journal-corrige.md) — Le masquage d'une attaque et du journal corrigé · V0
- [x] [0.4](E14-simulations/0.4-le-vol-d-un-gig-par-un-effet-lit-les-interdictions.md) — Le vol d'un Gig par un effet lit les interdictions · V0
- [x] [1.1](E14-simulations/1.1-le-contrat-d-une-campagne.md) — Le contrat d'une campagne · V1
- [x] [1.2](E14-simulations/1.2-la-synthese-et-ses-comptes.md) — La synthèse et ses comptes · V1
- [x] [1.3](E14-simulations/1.3-native-config-json-genere-au-build.md) — `native_config.json`, généré au build · V1
- [x] [2.1](E14-simulations/2.1-la-signature-de-domaines-d-un-deck.md) — La signature de domaines d'un deck · V2
- [x] [2.2](E14-simulations/2.2-les-comptes-d-une-partie-en-rust.md) — Les comptes d'une partie, en Rust · V2
- [x] [2.3](E14-simulations/2.3-le-mulligan-et-le-premier-joueur-imposes.md) — Le mulligan et le premier joueur imposés · V2
- [x] [2.4](E14-simulations/2.4-la-main-de-depart-dans-les-comptes.md) — La main de départ dans les comptes · V2
- [x] [3.1](E14-simulations/3.1-la-campagne-jouee-par-le-service.md) — La campagne jouée par le service · V3
- [x] [3.2](E14-simulations/3.2-les-huit-variantes-d-une-graine.md) — Les huit variantes d'une graine · V3
- [x] [3.3](E14-simulations/3.3-le-lanceur-php.md) — Le lanceur PHP · V3
- [x] [4.1](E14-simulations/4.1-l-api-des-campagnes.md) — L'API des campagnes · V4
- [x] [4.2](E14-simulations/4.2-le-worker-des-campagnes-et-deux-restes.md) — Le worker des campagnes, et deux restes · V4
- [x] [4.3](E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md) — Gorilla Arms garde pour voleur l'Unit partie · V4
- [x] [5.1](E14-simulations/5.1-l-ecran-des-campagnes.md) — L'écran des campagnes · V5
- [x] [5.2](E14-simulations/5.2-la-premiere-etude.md) — La première étude · V5
- [x] [5.3](E14-simulations/5.3-la-progression-d-une-campagne.md) — La progression d'une campagne · V5

### Cyberpunk — E15 : Siège MCTS

- [x] [1.1](E15-siege-mcts/1.1-la-vue-de-siege-de-la-recherche.md) — La vue de siège de la recherche · V1
- [x] [1.2](E15-siege-mcts/1.2-le-contrat-des-combos.md) — Le contrat des combos · V1
- [x] [2.1](E15-siege-mcts/2.1-le-tirage-de-ce-qui-est-cache.md) — Le tirage de ce qui est caché · V2
- [x] [2.2](E15-siege-mcts/2.2-la-recherche.md) — La recherche : un MCTS sans plan, déterministe par sa graine · V2
- [x] [3.1](E15-siege-mcts/3.1-le-comportement-mcts.md) — Le comportement `mcts` · V3
- [x] [3.2](E15-siege-mcts/3.2-les-comptes-de-la-recherche.md) — Les comptes de la recherche dans la synthèse · V3
- [x] [3.3](E15-siege-mcts/3.3-les-combos-comptees.md) — Les combos comptées par la campagne · V3
- [x] [4.1](E15-siege-mcts/4.1-le-budget-mesure.md) — Le budget de la recherche, mesuré · V4
- [x] [4.2](E15-siege-mcts/4.2-un-humain-contre-le-mcts.md) — Un humain contre le MCTS au plateau · V4
- [x] [4.3](E15-siege-mcts/4.3-une-legend-face-cachee-n-a-pas-de-classification.md) — Une Legend face cachée n'a pas de classification · V4
- [x] [4.4](E15-siege-mcts/4.4-les-exemplaires-reunis-et-les-budgets-retenus.md) — Les exemplaires réunis et les budgets retenus · V4
- [x] [5.1](E15-siege-mcts/5.1-les-trois-scenarios.md) — Les trois scénarios publiés · V5

### Cyberpunk — E16 : Values

- [x] [0.1](E16-values/0.1-les-documents-des-values.md) — Les documents des values · V0
- [x] [1.1](E16-values/1.1-le-contrat-des-values-dans-la-synthese.md) — Le contrat des values dans la synthèse · V1
- [x] [1.2](E16-values/1.2-les-ressources-declarees-et-la-garde-de-leurs-regles.md) — Les ressources déclarées, et la garde de leurs règles · V1
- [x] [2.1](E16-values/2.1-le-releve-des-values-d-une-partie.md) — Le relevé des values d'une partie, en Rust · V2
- [x] [2.2](E16-values/2.2-les-cartes-qui-modulent-une-regle.md) — Les cartes qui modulent une règle, dérivées du CardAst · V2
- [x] [2.3](E16-values/2.3-la-power-d-une-unit-sans-cible.md) — La Power d'une Unit qui peut attaquer : sans cible, et avec ses bonus d'attaque · V2
- [x] [2.4](E16-values/2.4-la-power-d-un-bonus-declenche-par-l-attaque.md) — La Power d'un bonus déclenché par l'attaque · V2
- [x] [3.1](E16-values/3.1-la-campagne-additionne-les-values.md) — La campagne additionne les values · V3
- [x] [3.2](E16-values/3.2-la-lecture-des-values.md) — La lecture des values : pourcentages, courbe agrégée, étiquette · V3
- [x] [4.1](E16-values/4.1-l-api-des-values.md) — L'API des values d'une campagne · V4
- [x] [5.1](E16-values/5.1-l-ecran-des-values.md) — L'écran des values · V5
- [x] [5.2](E16-values/5.2-l-etude-des-values-des-neuf-listes.md) — L'étude des values des neuf listes · V5
- [x] [5.3](E16-values/5.3-le-pool-de-decks-d-un-scenario.md) — Le pool de decks d'un scénario · V5

### Cyberpunk — E17 : Playbook

- [x] [1.1](E17-playbook/1.1-le-contrat-des-issues-d-un-debut.md) — Le contrat des issues d'un début · V1
- [x] [1.2](E17-playbook/1.2-le-contrat-d-un-play.md) — Le contrat d'un play · V1
- [x] [1.3](E17-playbook/1.3-le-contrat-d-un-playbook.md) — Le contrat d'un playbook · V1
- [x] [1.4](E17-playbook/1.4-le-contrat-d-une-chaine.md) — Le contrat d'une chaîne · V1
- [x] [1.5](E17-playbook/1.5-le-contrat-d-un-counter.md) — Le contrat d'un counter · V1
- [x] [2.1](E17-playbook/2.1-le-releve-des-issues-d-un-debut.md) — Le relevé des issues d'un début · V2
- [x] [2.2](E17-playbook/2.2-le-releve-du-contre.md) — Le relevé du contre · V2
- [x] [2.3](E17-playbook/2.3-le-nombre-de-combos-gardees-un-reglage.md) — Le nombre de combos gardées, un réglage · V2
- [x] [2.4](E17-playbook/2.4-les-plays-nommes-a-une-campagne.md) — Les plays nommés à une campagne · V2
- [x] [2.5](E17-playbook/2.5-la-coupe-des-combos-reprise.md) — La coupe des combos reprise · V2
- [x] [2.6](E17-playbook/2.6-les-resultats-indexes-par-combo.md) — Les résultats indexés par combo · V2
- [x] [2.7](E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md) — La mémoire d'une campagne, affichée · V2
- [x] [2.8](E17-playbook/2.8-le-releve-des-liens-reels.md) — Le relevé des liens réels · V2
- [x] [2.9](E17-playbook/2.9-le-releve-des-counters.md) — Le relevé des counters · V2
- [x] [2.10](E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md) — Le relevé des Units et des vols possibles · V2
- [x] [3.1](E17-playbook/3.1-la-bibliotheque-des-plays-derivee.md) — La bibliothèque des plays, dérivée · V3
- [x] [3.2](E17-playbook/3.2-le-playbook-d-un-deck-derive.md) — Le playbook d'un deck, dérivé · V3
- [x] [3.3](E17-playbook/3.3-un-play-ecarte.md) — Un play écarté · V3
- [x] [4.1](E17-playbook/4.1-la-commande-qui-derive-le-livre.md) — La commande qui dérive le livre · V4
- [x] [4.2](E17-playbook/4.2-l-api-du-livre.md) — L'API du livre · V4
- [x] [4.3](E17-playbook/4.3-les-campagnes-d-e17.md) — Les campagnes d'E17 · V4
- [x] [5.1](E17-playbook/5.1-le-premier-livre-publie.md) — Le premier livre publié · V5

### Cyberpunk — E18 : Plans de jeu et mulligan

- [x] [1.1](E18-plans-de-jeu-et-mulligan/1.1-le-contrat-du-parcours.md) — Le contrat du parcours · V1
- [x] [1.2](E18-plans-de-jeu-et-mulligan/1.2-le-contrat-de-la-suite-d-un-break.md) — Le contrat de la suite d'un BREAK · V1
- [x] [1.3](E18-plans-de-jeu-et-mulligan/1.3-le-contrat-d-un-plan-de-jeu.md) — Le contrat d'un plan de jeu · V1
- [x] [1.4](E18-plans-de-jeu-et-mulligan/1.4-le-contrat-de-la-main.md) — Le contrat de la main · V1
- [x] [1.5](E18-plans-de-jeu-et-mulligan/1.5-le-contrat-de-l-index-des-plays.md) — Le contrat de l'index des plays · V1
- [x] [1.6](E18-plans-de-jeu-et-mulligan/1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md) — Le contrat de ce qu'une chaîne rapporte · V1
- [x] [2.1](E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md) — Le relevé du parcours · V2
- [x] [2.2](E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md) — Le relevé de la suite d'un BREAK · V2
- [x] [2.3](E18-plans-de-jeu-et-mulligan/2.3-le-calcul-du-mulligan.md) — Le calcul du mulligan · V2
- [x] [2.4](E18-plans-de-jeu-et-mulligan/2.4-l-index-des-plays-derive.md) — L'index des plays, dérivé · V2
- [x] [2.5](E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md) — Le relevé de ce qu'une chaîne rapporte · V2
- [x] [2.6](E18-plans-de-jeu-et-mulligan/2.6-ce-qu-une-chaine-rapporte-dans-le-playbook-et-son-etiquette.md) — Ce qu'une chaîne rapporte, dans le playbook, et son étiquette · V2
- [x] [2.7](E18-plans-de-jeu-et-mulligan/2.7-la-derivation-choisit-les-campagnes-d-une-liste.md) — La dérivation choisit les campagnes d'une liste · V2
- [ ] [3.1](E18-plans-de-jeu-et-mulligan/3.1-les-plans-d-un-deck-derives.md) — Les plans d'un deck, dérivés · V3
- [ ] [3.2](E18-plans-de-jeu-et-mulligan/3.2-le-poids-des-cartes-en-main-derive.md) — Le poids des cartes en main, dérivé · V3
- [ ] [3.3](E18-plans-de-jeu-et-mulligan/3.3-la-reponse-au-mulligan-confrontee-a-la-mesure.md) — La réponse au mulligan confrontée à la mesure · V3
- [ ] [4.1](E18-plans-de-jeu-et-mulligan/4.1-la-commande-d-une-main.md) — La commande d'une main · V4
- [ ] [4.2](E18-plans-de-jeu-et-mulligan/4.2-l-api-des-plans.md) — L'API des plans · V4
- [x] [4.3](E18-plans-de-jeu-et-mulligan/4.3-la-serie-d-e17-rejouee.md) — La série d'E17 rejouée · V4
- [ ] [5.1](E18-plans-de-jeu-et-mulligan/5.1-les-plans-des-dix-listes-publies.md) — Les plans des dix listes publiés · V5
