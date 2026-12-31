# Index des tasks — par chantier et par étape

Généré par `tasks_index.py` (`make tasks-index`), jamais tenu à la main ; `make tasks-check` le vérifie dans `make docs-check`. La forme est dans [`.claude/DECOUPAGE.md`](../../.claude/DECOUPAGE.md) : d'une task, seul son en-tête d'une ligne est lu.

## cyberpunk

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E0 | le règlement officiel de Cyberpunk TCG est chargé en base par `cyberpunk:rules:import` (câblé dans `make db`), une ligne par numéro, et se consulte par `/rules` et par l'API comme celui de Riftbound et de One Piece. | 7/7 | [README](cyberpunk/E0-reglement/README.md) |
| E1 | chaque carte de Cyberpunk TCG est une ligne `cards` et sa ligne de plugin (CTI), rattachée à son Set, avec son image, importée de façon idempotente par `make db`. | 8/8 | [README](cyberpunk/E1-corpus/README.md) |
| E2 | le texte de règle anglais de chaque carte de Cyberpunk TCG est compilé hors ligne, de façon déterministe, en connaissance structurée validée par un schéma versionné, écrit pour ce jeu. | 17/17 | [README](cyberpunk/E2-compilateur/README.md) |
| E3 | le designer dispose de la liste complète des gestes du plateau de Cyberpunk TCG à animer, avant qu'un plateau ne soit monté. | 1/1 | [README](cyberpunk/E3-plateau/README.md) |
| E4 | un deck de Cyberpunk TCG se construit à l'écran ou s'importe d'une liste au format officiel, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format `standard`. | 18/18 | [README](cyberpunk/E4-construction-de-deck/README.md) |
| E5 | un deck de Cyberpunk TCG s'analyse hors ligne : ses KPI, chacun fondé sur une règle du jeu, se calculent à l'import, se situent dans la ligne de base du corpus de decks et se lisent dans son constructeur. | 28/28 | [README](cyberpunk/E5-analyse-de-deck/README.md) |
| E6 | l'analyse d'un deck Cyberpunk se lit, d'après le design déposé, sur la fiche du deck et dans le tiroir de son constructeur. | 12/12 | [README](cyberpunk/E6-design-de-l-analyse/README.md) |
| E7 | les interactions d'un deck Cyberpunk se lisent en trois vues : la liste offre / demande, une matrice cartes × clefs, un Sankey cartes → clef → cartes. | 7/8 | [README](cyberpunk/E7-vues-des-interactions/README.md) |
| E8 | une partie de Cyberpunk TCG à deux joueurs se démarre sur deux listes de decks importées, puis se joue CPU contre CPU de la mise en place à la victoire, avec un état sérialisé et versionné. | 65/65 | [README](cyberpunk/E8-moteur/README.md) |
| E9 | un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session du Core. | 63/63 | [README](cyberpunk/E9-plateau/README.md) |
| E11 | le moteur de Cyberpunk TCG est réécrit en Rust, action par action dans l'ordre d'une partie, chaque action prouvée identique à l'octet au moteur PHP, jusqu'à jouer une partie entière CPU contre CPU sans PHP. | 48/48 | [README](cyberpunk/E11-moteur-rust/README.md) |
| E12 | le moteur Rust de Cyberpunk TCG est validé contre le moteur PHP, le plateau et les sessions jouent sur lui, puis le moteur PHP est supprimé et le Rust fait foi. | 28/28 | [README](cyberpunk/E12-retrait-du-moteur-php/README.md) |
| E13 | le moteur Rust de Cyberpunk TCG joue ses simulations aussi vite que son profil le permet, chaque gain mesuré et gardé par les 81 parties à l'octet, et ce que la migration a appris est écrit pour le jeu suivant. | 13/13 | [README](cyberpunk/E13-vitesse-du-moteur-rust/README.md) |
| E14 | une campagne de simulations de Cyberpunk TCG se décrit par une configuration, se joue sur le moteur Rust, et rend une synthèse que l'on compare à celle d'une autre campagne, pour découvrir comment un deck doit se jouer selon son adversaire, sa position et sa main de départ. | 20/20 | [README](cyberpunk/E14-simulations/README.md) |
| E15 | un siège de Cyberpunk TCG décide par une recherche MCTS sans plan, déterministe par sa graine, se choisit dans une campagne et à la création d'une partie, et les suites de coups qu'il joue se comptent en combos par adversaire et par position. | 12/12 | [README](cyberpunk/E15-siege-mcts/README.md) |
| E16 | les values d'un deck de Cyberpunk TCG se déclarent, se mesurent tour par tour contre la ligne de base des règles et contre le deck adverse, et se lisent d'abord en une courbe agrégée qui dit le comportement du deck, puis value par value ; la théorie est écrite pour tout jeu, et l'analyse se refait seule quand le règlement ou le corpus change. | 13/13 | [README](cyberpunk/E16-values/README.md) |
| E17 | chaque liste de Cyberpunk TCG a un playbook suivi : ses plays, tirés des combos que des campagnes jouées par `mcts` découvrent, chacun avec sa ligne, ses dérives, ce qui l'interrompt, sa provenance et son poids par adversaire et par position. | 22/22 | [README](cyberpunk/E17-playbook/README.md) |
| E18 | un deck de Cyberpunk TCG a des plans de jeu, chacun une suite de plays dans le temps découverte dans le parcours des parties, par adversaire et par position, et son playbook dit pour toute main de départ s'il faut la garder ou la changer, et ce qui a suivi un BREAK. | 17/20 | [README](cyberpunk/E18-plans-de-jeu-et-mulligan/README.md) |

### Cyberpunk — E0 : Règlement

- [x] [1.1](cyberpunk/E0-reglement/1.1-le-reglement-revision-nov-17-2026-remplace-celui-du-sep-1.md) — Le règlement, révision « NOV 17, 2026 », remplace celui du « SEP 1 » · V1
- [x] [1.2](cyberpunk/E0-reglement/1.2-la-faq-officielle-convertie-et-indexee-par-carte.md) — La FAQ officielle, convertie et indexée par carte · V1
- [x] [2.1](cyberpunk/E0-reglement/2.1-cyberpunkrulebookparser.md) — `CyberpunkRulebookParser` · V2
- [x] [2.2](cyberpunk/E0-reglement/2.2-cyberpunkrulereferenceextractor.md) — `CyberpunkRuleReferenceExtractor` · V2
- [x] [3.1](cyberpunk/E0-reglement/3.1-game-rules-porte-le-titre-de-sommaire-d-une-regle.md) — `game_rules` porte le titre de sommaire d'une règle · V3
- [x] [3.2](cyberpunk/E0-reglement/3.2-chercher-par-titre-de-sommaire-demande-le-chapitre.md) — Chercher par titre de sommaire demande le chapitre · V3
- [x] [4.1](cyberpunk/E0-reglement/4.1-cyberpunk-rules-import-rebranche-dans-make-db.md) — `cyberpunk:rules:import` rebranché dans `make db` · V4

### Cyberpunk — E1 : Corpus

- [x] [1.1](cyberpunk/E1-corpus/1.1-le-corpus-cyberpunk-ses-sets-et-ses-images.md) — Le corpus Cyberpunk, ses Sets et ses images · V1
- [x] [1.2](cyberpunk/E1-corpus/1.2-l-impression-par-defaut-ses-variantes-et-la-fiche-detail.md) — L'impression par défaut, ses variantes, et la fiche détail · V1
- [x] [1.3](cyberpunk/E1-corpus/1.3-classification-recoit-un-game-id-les-classifications-cyberpunk-en-base.md) — `classification` reçoit un `game_id`, les classifications Cyberpunk en base · V1
- [x] [1.4](cyberpunk/E1-corpus/1.4-la-fiche-detail-cyberpunk-suit-son-guide-de-design.md) — La fiche détail Cyberpunk suit son guide de design · V1
- [x] [1.5](cyberpunk/E1-corpus/1.5-le-deux-points-de-spend-ne-s-affiche-qu-une-fois.md) — Le deux-points de `{Spend}` ne s'affiche qu'une fois · V1
- [x] [1.6](cyberpunk/E1-corpus/1.6-le-deux-points-apres-call-est-retire-a-l-affichage.md) — Le deux-points après `{Call}` est retiré à l'affichage · V1
- [x] [1.7](cyberpunk/E1-corpus/1.7-les-deux-cartes-de-burn-bright-entrent-au-corpus-refusees-par-la-source.md) — Les deux cartes de Burn Bright entrent au corpus, refusées par la source · V1
- [x] [1.7.1](cyberpunk/E1-corpus/1.7.1-les-tests-du-catalogue-suivent-le-corpus-a-156-cartes.md) — Les tests du catalogue suivent le corpus à 156 cartes · V1

### Cyberpunk — E2 : Compilateur

- [x] [0.1](cyberpunk/E2-compilateur/0.1-le-recensement-des-formes-du-texte-anglais.md) — Le recensement des formes du texte anglais · V0
- [x] [1.1](cyberpunk/E2-compilateur/1.1-le-dictionnaire-ferme-des-mots-clefs.md) — Le dictionnaire fermé des mots-clefs · V1
- [x] [1.2](cyberpunk/E2-compilateur/1.2-le-symbole-street-cred-entre-au-dictionnaire.md) — Le symbole ☆ (Street Cred) entre au dictionnaire · V1
- [x] [1.3](cyberpunk/E2-compilateur/1.3-les-eddies-au-dictionnaire-le-signe-plus-en-notation.md) — Les Eddies au dictionnaire, le signe plus en notation · V1
- [x] [2.1](cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md) — Le CardAst du Set « Welcome to Night City — Retail » · V2
- [x] [2.2](cyberpunk/E2-compilateur/2.2-les-trois-lignes-en-question-se-compilent.md) — Les trois lignes en question se compilent · V2
- [x] [2.3](cyberpunk/E2-compilateur/2.3-les-ecarts-de-la-relecture-sont-corriges.md) — Les écarts de la relecture sont corrigés · V2
- [x] [2.4](cyberpunk/E2-compilateur/2.4-gunpoint-diplomacy-et-cyberpsychosis-se-compilent.md) — Gunpoint Diplomacy et Cyberpsychosis se compilent · V2
- [x] [2.5](cyberpunk/E2-compilateur/2.5-le-texte-herite-d-un-gear.md) — Le texte hérité d'un Gear · V2
- [x] [2.6](cyberpunk/E2-compilateur/2.6-le-compilateur-suit-la-faq-officielle.md) — Le compilateur suit la FAQ officielle · V2
- [x] [2.7](cyberpunk/E2-compilateur/2.7-riot-shield-reboot-optics-et-synapse-burnout.md) — Riot Shield, Reboot Optics et Synapse Burnout · V2
- [x] [2.8](cyberpunk/E2-compilateur/2.8-le-compilateur-apprend-les-renvois.md) — Le compilateur apprend les renvois · V2
- [x] [3.1](cyberpunk/E2-compilateur/3.1-la-relecture-independante-du-cardast.md) — La relecture indépendante du CardAst · V3
- [x] [5.1](cyberpunk/E2-compilateur/5.1-cards-filtre-le-corpus-cyberpunk.md) — `/cards` filtre le corpus Cyberpunk · V5
- [x] [5.2](cyberpunk/E2-compilateur/5.2-un-bouton-remet-les-filtres-a-zero-sauf-le-jeu.md) — Un bouton remet les filtres à zéro, sauf le jeu · V5
- [x] [5.3](cyberpunk/E2-compilateur/5.3-les-reponses-de-raulnet-sur-les-filtres.md) — Les réponses de Raulnet sur les filtres · V5
- [x] [5.4](cyberpunk/E2-compilateur/5.4-le-bouton-reset-dans-les-barres-de-filtres-des-autres-jeux.md) — Le bouton « Reset » dans les barres de filtres des autres jeux · V5

### Cyberpunk — E3 : Plateau

- [x] [0.1](cyberpunk/E3-plateau/0.1-la-liste-des-actions-du-plateau-a-animer.md) — La liste des actions du plateau à animer · V0

### Cyberpunk — E4 : Construction de deck

- [x] [0.1](cyberpunk/E4-construction-de-deck/0.1-ce-que-le-constructeur-commun-suppose-de-riftbound.md) — Ce que le constructeur commun suppose de Riftbound · V0
- [x] [1.1](cyberpunk/E4-construction-de-deck/1.1-les-sections-d-un-deck-cyberpunk-et-son-format-de-liste.md) — Les sections d'un deck Cyberpunk et son format de liste · V1
- [x] [2.1](cyberpunk/E4-construction-de-deck/2.1-cyberpunkdecklistparser.md) — `CyberpunkDeckListParser` · V2
- [x] [2.2](cyberpunk/E4-construction-de-deck/2.2-cyberpunkramlimits.md) — `CyberpunkRamLimits` · V2
- [x] [2.3](cyberpunk/E4-construction-de-deck/2.3-cyberpunkcopylimit.md) — `CyberpunkCopyLimit` · V2
- [x] [3.1](cyberpunk/E4-construction-de-deck/3.1-cyberpunkdecklegality.md) — `CyberpunkDeckLegality` · V3
- [x] [3.2](cyberpunk/E4-construction-de-deck/3.2-cyberpunkdeckimporter.md) — `CyberpunkDeckImporter` · V3
- [x] [3.3](cyberpunk/E4-construction-de-deck/3.3-cyberpunkbuildcatalog.md) — `CyberpunkBuildCatalog` · V3
- [x] [3.4](cyberpunk/E4-construction-de-deck/3.4-cyberpunkdeckmutator.md) — `CyberpunkDeckMutator` · V3
- [x] [3.5](cyberpunk/E4-construction-de-deck/3.5-cyberpunkdeckserializer.md) — `CyberpunkDeckSerializer` · V3
- [x] [3.6](cyberpunk/E4-construction-de-deck/3.6-cyberpunkimportreview.md) — `CyberpunkImportReview` · V3
- [x] [3.7](cyberpunk/E4-construction-de-deck/3.7-les-regles-de-construction-decidees-le-2026-12-06.md) — Les règles de construction décidées le 2026-12-06 · V3
- [x] [4.1](cyberpunk/E4-construction-de-deck/4.1-cyberpunk-decks-import.md) — `cyberpunk:decks:import` · V4
- [x] [4.2](cyberpunk/E4-construction-de-deck/4.2-l-api-du-constructeur-cyberpunk.md) — L'API `/api/cyberpunk/decks/{id}` · V4
- [x] [4.3](cyberpunk/E4-construction-de-deck/4.3-le-pool-de-decks-de-reference.md) — Le pool de decks de référence · V4
- [x] [5.1](cyberpunk/E4-construction-de-deck/5.1-decks-lit-un-deck-cyberpunk.md) — `/decks` lit un deck Cyberpunk · V5
- [x] [5.2](cyberpunk/E4-construction-de-deck/5.2-l-ecran-du-constructeur-cyberpunk.md) — L'écran du constructeur Cyberpunk · V5
- [x] [5.3](cyberpunk/E4-construction-de-deck/5.3-l-import-d-une-liste-a-l-ecran.md) — L'import d'une liste à l'écran · V5

### Cyberpunk — E5 : Analyse de deck

- [x] [0.1](cyberpunk/E5-analyse-de-deck/0.1-ce-que-l-analyse-d-un-deck-cyberpunk-demande.md) — Ce que l'analyse d'un deck Cyberpunk demande · V0
- [x] [0.2](cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md) — Ce que l'arbre d'interaction d'un deck Cyberpunk demande · V0
- [x] [1.1](cyberpunk/E5-analyse-de-deck/1.1-le-modele-de-jeu-de-l-analyse.md) — Le modèle de jeu de l'analyse · V1
- [x] [1.2](cyberpunk/E5-analyse-de-deck/1.2-cardcyberpunk-expose-son-sell-tag.md) — `CardCyberpunk` expose son Sell Tag · V1
- [x] [1.3](cyberpunk/E5-analyse-de-deck/1.3-le-vocabulaire-des-clefs-d-interaction.md) — Le vocabulaire des clefs d'interaction · V1
- [x] [2.1](cyberpunk/E5-analyse-de-deck/2.1-cyberpunkdeckpopulation.md) — `CyberpunkDeckPopulation` · V2
- [x] [2.2](cyberpunk/E5-analyse-de-deck/2.2-cyberpunkturnmodel.md) — `CyberpunkTurnModel` · V2
- [x] [2.3](cyberpunk/E5-analyse-de-deck/2.3-cyberpunkdrawkpi.md) — `CyberpunkDrawKpi` · V2
- [x] [2.4](cyberpunk/E5-analyse-de-deck/2.4-cyberpunksellkpi.md) — `CyberpunkSellKpi` · V2
- [x] [2.5](cyberpunk/E5-analyse-de-deck/2.5-cyberpunkcostkpi.md) — `CyberpunkCostKpi` · V2
- [x] [2.6](cyberpunk/E5-analyse-de-deck/2.6-cyberpunklegendkpi-et-cyberpunkcompositionkpi.md) — `CyberpunkLegendKpi` et `CyberpunkCompositionKpi` · V2
- [x] [2.7](cyberpunk/E5-analyse-de-deck/2.7-les-kpi-qui-lisent-le-texte-compile.md) — Les KPI qui lisent le texte compilé · V2
- [x] [2.8](cyberpunk/E5-analyse-de-deck/2.8-cyberpunkgigkpi.md) — `CyberpunkGigKpi` · V2
- [x] [2.9](cyberpunk/E5-analyse-de-deck/2.9-cyberpunkinteractionindex.md) — `CyberpunkInteractionIndex` · V2
- [x] [2.10](cyberpunk/E5-analyse-de-deck/2.10-cyberpunkdeckinteractions.md) — `CyberpunkDeckInteractions` · V2
- [x] [3.1](cyberpunk/E5-analyse-de-deck/3.1-cyberpunkdeckanalyse.md) — `CyberpunkDeckAnalyse` · V3
- [x] [3.2](cyberpunk/E5-analyse-de-deck/3.2-le-service-du-graphe-d-interaction.md) — Le service du graphe d'interaction · V3
- [x] [4.1](cyberpunk/E5-analyse-de-deck/4.1-make-db-analyse-les-decks-cyberpunk.md) — `make db` analyse les decks Cyberpunk · V4
- [x] [4.2](cyberpunk/E5-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-cyberpunk.md) — La ligne de base de corpus de Cyberpunk · V4
- [x] [4.3](cyberpunk/E5-analyse-de-deck/4.3-l-api-d-analyse-du-constructeur-cyberpunk.md) — L'API d'analyse du constructeur Cyberpunk · V4
- [x] [4.4](cyberpunk/E5-analyse-de-deck/4.4-l-api-du-graphe-d-interaction-cyberpunk.md) — L'API du graphe d'interaction Cyberpunk · V4
- [x] [5.1](cyberpunk/E5-analyse-de-deck/5.1-le-tiroir-d-analyse-du-constructeur-cyberpunk.md) — Le tiroir d'analyse du constructeur Cyberpunk · V5
- [x] [5.2](cyberpunk/E5-analyse-de-deck/5.2-les-limites-et-la-verification-de-l-analyse.md) — Les limites et la vérification de l'analyse · V5
- [x] [5.3](cyberpunk/E5-analyse-de-deck/5.3-les-controles-des-kpi-et-les-tables-situables.md) — Les contrôles des KPI et les tables situables · V5
- [x] [5.4](cyberpunk/E5-analyse-de-deck/5.4-l-onglet-interactions-du-tiroir-d-analyse.md) — L'onglet « Interactions » du tiroir d'analyse · V5
- [x] [5.5](cyberpunk/E5-analyse-de-deck/5.5-les-limites-du-graphe-d-interaction.md) — Les limites du graphe d'interaction · V5
- [x] [5.6](cyberpunk/E5-analyse-de-deck/5.6-la-lisibilite-du-tiroir-d-analyse.md) — La lisibilité du tiroir d'analyse · V5
- [x] [5.7](cyberpunk/E5-analyse-de-deck/5.7-l-apercu-de-carte-du-constructeur-cyberpunk.md) — L'aperçu de carte du constructeur Cyberpunk · V5

### Cyberpunk — E6 : Design de l'analyse

- [x] [0.1](cyberpunk/E6-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-demande.md) — Ce que le design de l'analyse demande · V0
- [x] [1.1](cyberpunk/E6-design-de-l-analyse/1.1-le-contrat-de-fiche-de-deck-au-core.md) — Le contrat de fiche de deck au Core · V1
- [x] [1.2](cyberpunk/E6-design-de-l-analyse/1.2-la-fiche-commune-laisse-un-jeu-fournir-sa-legalite.md) — La fiche commune laisse un jeu fournir sa légalité · V1
- [x] [2.1](cyberpunk/E6-design-de-l-analyse/2.1-la-selection-what-stands-out.md) — La sélection « What stands out » · V2
- [x] [2.2](cyberpunk/E6-design-de-l-analyse/2.2-la-checklist-de-legalite-en-anglais.md) — La checklist de légalité en anglais · V2
- [x] [3.1](cyberpunk/E6-design-de-l-analyse/3.1-la-couche-deck-analysis-cp-css-entre-dans-le-depot.md) — La couche `deck-analysis-cp.css` entre dans le dépôt · V3
- [x] [3.2](cyberpunk/E6-design-de-l-analyse/3.2-les-blocs-de-l-analyse-et-ses-sept-familles.md) — Les blocs de l'analyse et ses sept familles, dessinés au serveur · V3
- [x] [3.3](cyberpunk/E6-design-de-l-analyse/3.3-la-table-offre-demande-et-la-place-du-graphe.md) — La table offre / demande et la place du graphe · V3
- [x] [3.4](cyberpunk/E6-design-de-l-analyse/3.4-la-colonne-de-synthese-et-le-resume-de-legalite.md) — La colonne de synthèse et le résumé de légalité · V3
- [x] [4.1](cyberpunk/E6-design-de-l-analyse/4.1-la-route-du-dessin-de-l-analyse.md) — La route du dessin de l'analyse · V4
- [x] [5.1](cyberpunk/E6-design-de-l-analyse/5.1-le-tiroir-du-constructeur-au-design.md) — Le tiroir du constructeur au design · V5
- [x] [5.2](cyberpunk/E6-design-de-l-analyse/5.2-la-fiche-d-un-deck-cyberpunk-au-design.md) — La fiche d'un deck Cyberpunk au design · V5

### Cyberpunk — E7 : Vues des interactions

- [x] [0.1](cyberpunk/E7-vues-des-interactions/0.1-ce-que-la-matrice-et-le-sankey-demandent.md) — Ce que la matrice et le Sankey des interactions demandent · V0
- [x] [2.1](cyberpunk/E7-vues-des-interactions/2.1-la-vue-de-la-matrice-cartes-clefs.md) — La vue de la matrice cartes × clefs · V2
- [x] [2.2](cyberpunk/E7-vues-des-interactions/2.2-les-noeuds-et-les-liens-du-sankey.md) — Les nœuds et les liens du Sankey · V2
- [x] [3.1](cyberpunk/E7-vues-des-interactions/3.1-le-gabarit-et-la-feuille-de-la-matrice.md) — Le gabarit et la feuille de la matrice · V3
- [x] [4.1](cyberpunk/E7-vues-des-interactions/4.1-le-dessin-sert-la-matrice-et-le-sankey.md) — Le dessin sert la matrice et le Sankey · V4
- [x] [5.1](cyberpunk/E7-vues-des-interactions/5.1-le-bouton-et-la-fenetre-de-la-matrice.md) — Le bouton et la fenêtre de la matrice · V5
- [x] [5.2](cyberpunk/E7-vues-des-interactions/5.2-le-sankey-au-navigateur.md) — Le Sankey au navigateur · V5
- [ ] [5.3](cyberpunk/E7-vues-des-interactions/5.3-le-retrait-du-graphe-en-svg.md) — Le retrait du graphe en SVG · V5

### Cyberpunk — E8 : Moteur

- [x] [1.1](cyberpunk/E8-moteur/1.1-le-vocabulaire-et-l-etat.md) — Le vocabulaire et l'état · V1
- [x] [1.1.1](cyberpunk/E8-moteur/1.1.1-un-de-au-fixer-montre-sa-valeur-maximale.md) — Un dé au Fixer montre sa valeur maximale · V1
- [x] [1.2](cyberpunk/E8-moteur/1.2-les-demandes-et-les-actions-legales.md) — Les demandes et les actions légales · V1
- [x] [1.3](cyberpunk/E8-moteur/1.3-le-contrat-d-etat-1-0.md) — Le contrat d'état 1.0 · V1
- [x] [1.4](cyberpunk/E8-moteur/1.4-le-tour-dans-l-etat-et-le-contrat-1-1.md) — Le tour dans l'état, et le contrat 1.1 · V1
- [x] [1.5](cyberpunk/E8-moteur/1.5-les-demandes-et-les-actions-du-tour.md) — Les demandes et les actions du tour · V1
- [x] [1.6](cyberpunk/E8-moteur/1.6-le-cardast-en-partie-et-le-registre-du-moteur.md) — Le CardAst en partie et le registre du moteur · V1
- [x] [1.7](cyberpunk/E8-moteur/1.7-les-effets-dans-l-etat-et-le-contrat-1-5.md) — Les effets dans l'état, et le contrat 1.5 · V1
- [x] [1.8](cyberpunk/E8-moteur/1.8-les-demandes-d-effet.md) — Les demandes d'effet · V1
- [x] [2.1](cyberpunk/E8-moteur/2.1-le-hasard-tire-de-la-graine.md) — Le hasard tiré de la graine · V2
- [x] [2.2](cyberpunk/E8-moteur/2.2-le-deck-d-une-partie.md) — Le deck d'une partie · V2
- [x] [2.2.1](cyberpunk/E8-moteur/2.2.1-la-limite-d-exemplaires-compte-le-sideboard.md) — La limite d'exemplaires compte le sideboard · V2
- [x] [2.3](cyberpunk/E8-moteur/2.3-la-mise-en-place.md) — La mise en place · V2
- [x] [2.3.1](cyberpunk/E8-moteur/2.3.1-les-legends-se-depensent-apres-les-mulligans.md) — Les Legends se dépensent après les mulligans · V2
- [x] [2.4](cyberpunk/E8-moteur/2.4-la-partie-declaree.md) — La partie déclarée · V2
- [x] [2.5](cyberpunk/E8-moteur/2.5-les-caracteristiques-d-une-carte-en-partie.md) — Les caractéristiques d'une carte en partie · V2
- [x] [2.6](cyberpunk/E8-moteur/2.6-la-start-phase.md) — La Start Phase · V2
- [x] [2.7](cyberpunk/E8-moteur/2.7-payer-vendre-et-appeler-une-legend.md) — Payer, vendre et appeler une Legend · V2
- [x] [2.8](cyberpunk/E8-moteur/2.8-jouer-une-carte.md) — Jouer une carte · V2
- [x] [2.9](cyberpunk/E8-moteur/2.9-l-attaque.md) — L'attaque · V2
- [x] [2.10](cyberpunk/E8-moteur/2.10-la-fin-du-tour-l-overtime-et-la-fin-de-partie.md) — La fin du tour, l'overtime et la fin de partie · V2
- [x] [2.11](cyberpunk/E8-moteur/2.11-la-partie-declaree-joue-un-tour.md) — La partie déclarée joue un tour · V2
- [x] [2.12](cyberpunk/E8-moteur/2.12-la-file-des-effets-en-attente-et-l-executeur.md) — La file des effets en attente et l'exécuteur · V2
- [x] [2.13](cyberpunk/E8-moteur/2.13-les-declencheurs-a-mot-clef.md) — Les déclencheurs à mot-clef · V2
- [x] [2.14](cyberpunk/E8-moteur/2.14-les-verbes-de-la-main-et-du-deck.md) — Les verbes de la main et du deck · V2
- [x] [2.15](cyberpunk/E8-moteur/2.15-la-power-derivee-les-effets-a-duree-et-les-verbes-du-terrain.md) — La Power dérivée, les effets à durée et les verbes du terrain · V2
- [x] [2.16](cyberpunk/E8-moteur/2.16-les-verbes-des-gigs.md) — Les verbes des Gigs · V2
- [x] [2.17](cyberpunk/E8-moteur/2.17-les-textes-de-program-et-les-choix.md) — Les textes de Program et les choix · V2
- [x] [2.18](cyberpunk/E8-moteur/2.18-les-declencheurs-ecrits-en-clair.md) — Les déclencheurs écrits en clair · V2
- [x] [2.19](cyberpunk/E8-moteur/2.19-les-effets-actives-et-leurs-couts.md) — Les effets activés et leurs coûts · V2
- [x] [2.20](cyberpunk/E8-moteur/2.20-les-effets-persistants.md) — Les effets persistants · V2
- [x] [2.21](cyberpunk/E8-moteur/2.21-les-remplacements.md) — Les remplacements · V2
- [x] [2.22](cyberpunk/E8-moteur/2.22-les-mots-clefs-d-effet.md) — Les mots-clefs d'effet · V2
- [x] [2.23](cyberpunk/E8-moteur/2.23-le-corpus-entier.md) — Le corpus entier · V2
- [x] [2.23.1](cyberpunk/E8-moteur/2.23.1-les-formes-des-verbes-ecrits.md) — Les formes des verbes écrits · V2
- [x] [2.23.2](cyberpunk/E8-moteur/2.23.2-l-attaque-par-un-effet-et-les-interdictions-a-duree.md) — L'attaque par un effet et les interdictions à durée · V2
- [x] [2.23.3](cyberpunk/E8-moteur/2.23.3-les-evenements-et-les-conditions-restants.md) — Les événements et les conditions restants · V2
- [x] [2.23.4](cyberpunk/E8-moteur/2.23.4-les-persistants-et-les-remplacements-restants.md) — Les persistants et les remplacements restants · V2
- [x] [2.23.5](cyberpunk/E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md) — La destination d'un Program et la mémoire d'un Gear · V2
- [x] [2.23.6](cyberpunk/E8-moteur/2.23.6-un-effet-n-offre-que-les-cartes-payables.md) — Un effet qui fait jouer en payant n'offre que les cartes payables · V2
- [x] [2.23.7](cyberpunk/E8-moteur/2.23.7-le-defeated-d-un-gear-se-lit-sur-son-porteur-vaincu.md) — Le {Defeated} d'un Gear se lit sur son porteur vaincu · V2
- [x] [2.23.8](cyberpunk/E8-moteur/2.23.8-spend-a-rival-unit-offre-toute-unit-rivale.md) — « Spend a rival Unit » offre toute Unit rivale · V2
- [x] [2.23.9](cyberpunk/E8-moteur/2.23.9-une-legend-sur-le-field-est-aussi-une-unit.md) — Une Legend sur le field est aussi une Unit · V2
- [x] [2.23.10](cyberpunk/E8-moteur/2.23.10-le-quick-d-une-legend-du-legends-area-s-offre-en-react-step.md) — Le {Quick} d'une Legend du Legends area s'offre en React Step · V2
- [x] [2.23.11](cyberpunk/E8-moteur/2.23.11-le-quick-d-un-gear-equipe-a-une-legend-du-legends-area-s-offre-en-react-step.md) — Le {Quick} d'un Gear équipé à une Legend du Legends area s'offre en React Step · V2
- [x] [2.23.12](cyberpunk/E8-moteur/2.23.12-river-ward-s-active-sans-gear-jouable-en-main.md) — River Ward s'active sans Gear jouable en main · V2
- [x] [2.23.13](cyberpunk/E8-moteur/2.23.13-un-remplacement-dont-la-carte-a-quitte-le-jeu-ne-s-offre-plus.md) — Un remplacement dont la carte a quitté le jeu ne s'offre plus · V2
- [x] [3.1](cyberpunk/E8-moteur/3.1-la-politique-d-aveu-de-la-mise-en-place.md) — La politique d'aveu de la mise en place · V3
- [x] [3.2](cyberpunk/E8-moteur/3.2-la-politique-d-aveu-du-tour.md) — La politique d'aveu du tour · V3
- [x] [3.3](cyberpunk/E8-moteur/3.3-baseline-devant-les-effets.md) — `baseline` devant les effets · V3
- [x] [4.1](cyberpunk/E8-moteur/4.1-creer-une-partie.md) — Créer une partie · V4
- [x] [4.1.1](cyberpunk/E8-moteur/4.1.1-new-game-est-masque-pour-cyberpunk.md) — « New game » est masqué pour Cyberpunk · V4
- [x] [4.2](cyberpunk/E8-moteur/4.2-avancer-et-repondre.md) — Avancer et répondre · V4
- [x] [4.3](cyberpunk/E8-moteur/4.3-la-projection-par-siege.md) — La projection par siège · V4
- [x] [4.3.1](cyberpunk/E8-moteur/4.3.1-la-nature-de-la-demande-de-l-autre-siege-est-publique.md) — La nature de la demande de l'autre siège est publique · V4
- [x] [4.4](cyberpunk/E8-moteur/4.4-cyberpunk-game-init.md) — `cyberpunk:game:init` · V4
- [x] [4.5](cyberpunk/E8-moteur/4.5-les-parties-de-fixture.md) — Les parties de fixture · V4
- [x] [4.6](cyberpunk/E8-moteur/4.6-avancer-repondre-et-projeter-un-tour.md) — Avancer, répondre et projeter un tour · V4
- [x] [4.7](cyberpunk/E8-moteur/4.7-les-parties-de-fixture-du-tour.md) — Les parties de fixture du tour · V4
- [x] [4.8](cyberpunk/E8-moteur/4.8-les-demandes-d-effet-par-les-routes.md) — Les demandes d'effet par les routes · V4
- [x] [4.9](cyberpunk/E8-moteur/4.9-les-parties-de-fixture-des-effets.md) — Les parties de fixture des effets · V4
- [x] [4.10](cyberpunk/E8-moteur/4.10-le-backlog-des-mecaniques-par-set.md) — Le backlog des mécaniques, par Set · V4
- [x] [5.1](cyberpunk/E8-moteur/5.1-la-mesure-du-palier-a.md) — La mesure du palier A · V5
- [x] [5.2](cyberpunk/E8-moteur/5.2-la-mesure-d-une-partie-entiere.md) — La mesure d'une partie entière · V5
- [x] [5.3](cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md) — La mesure de clôture · V5

### Cyberpunk — E9 : Plateau

- [x] [3.1](cyberpunk/E9-plateau/3.1-la-page-de-partie-et-ses-zones.md) — La page de partie et ses zones, à la place du plateau de Mistral · V3
- [x] [3.2](cyberpunk/E9-plateau/3.2-les-ecrans-de-creation.md) — Les écrans de création d'une partie Cyberpunk · V3
- [x] [3.3](cyberpunk/E9-plateau/3.3-les-trois-legends-en-vignettes.md) — Les trois Legends en vignettes · V3
- [x] [3.4](cyberpunk/E9-plateau/3.4-le-kit-d-animation-recoit-la-modale-de-reaction-b15.md) — Le kit d'animation reçoit la modale de réaction (B15) · V3
- [x] [3.5](cyberpunk/E9-plateau/3.5-le-kit-d-animation-recoit-la-modale-d-ajustement-d-un-gig.md) — Le kit d'animation reçoit la modale d'ajustement d'un Gig · V3
- [x] [4.1](cyberpunk/E9-plateau/4.1-la-partie-de-test-du-plateau.md) — La partie de test du plateau · V4
- [x] [4.2](cyberpunk/E9-plateau/4.2-ce-que-la-projection-sert-au-plateau.md) — Ce que la projection sert au plateau · V4
- [x] [4.3](cyberpunk/E9-plateau/4.3-le-journal-masque-par-siege.md) — Le journal masqué par siège · V4
- [x] [4.4](cyberpunk/E9-plateau/4.4-ce-que-la-projection-sert-encore.md) — Ce que la projection sert encore · V4
- [x] [5.1](cyberpunk/E9-plateau/5.1-la-mise-en-place-a-l-ecran.md) — La mise en place à l'écran · V5
- [x] [5.2](cyberpunk/E9-plateau/5.2-le-lecteur-de-pas.md) — Le lecteur de pas · V5
- [x] [5.3](cyberpunk/E9-plateau/5.3-le-roll-in.md) — Le roll in · V5
- [x] [5.4](cyberpunk/E9-plateau/5.4-le-menu-d-actions.md) — Le menu d'actions d'une carte · V5
- [x] [5.4.1](cyberpunk/E9-plateau/5.4.1-chaque-action-du-menu-prend-la-forme-d-un-bouton-de-vos-gestes.md) — Chaque action du menu prend la forme d'un bouton de VOS GESTES · V5
- [x] [5.4.2](cyberpunk/E9-plateau/5.4.2-les-entrees-du-menu-sans-symbole-reservent-sa-place.md) — Les entrées du menu sans symbole réservent sa place · V5
- [x] [5.5](cyberpunk/E9-plateau/5.5-sell-for-turn.md) — Sell for Turn · V5
- [x] [5.6](cyberpunk/E9-plateau/5.6-call-a-legend.md) — Call a Legend · V5
- [x] [5.6.1](cyberpunk/E9-plateau/5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md) — Call a Legend au clic droit, avec son bouton et son prix · V5
- [x] [5.7](cyberpunk/E9-plateau/5.7-jouer-une-unit.md) — Jouer une Unit · V5
- [x] [5.8](cyberpunk/E9-plateau/5.8-jouer-un-gear.md) — Jouer un Gear · V5
- [x] [5.9](cyberpunk/E9-plateau/5.9-attaquer-une-unit.md) — Attaquer une Unit : le Fight · V5
- [x] [5.10](cyberpunk/E9-plateau/5.10-attaquer-un-gig.md) — Attaquer un Gig : le Steal · V5
- [x] [5.11](cyberpunk/E9-plateau/5.11-la-react-step.md) — La React Step, sans réponse · V5
- [x] [5.12](cyberpunk/E9-plateau/5.12-passer-le-tour.md) — Passer le tour et la fin du tour · V5
- [x] [5.13](cyberpunk/E9-plateau/5.13-le-refus.md) — Le refus · V5
- [x] [5.14](cyberpunk/E9-plateau/5.14-la-fin-de-partie.md) — La fin de partie · V5
- [x] [5.15](cyberpunk/E9-plateau/5.15-l-overtime.md) — L'overtime · V5
- [x] [5.16](cyberpunk/E9-plateau/5.16-la-concession.md) — La concession · V5
- [x] [5.17](cyberpunk/E9-plateau/5.17-le-glisser-deposer.md) — Le glisser-déposer · V5
- [x] [5.17.1](cyberpunk/E9-plateau/5.17.1-le-scenario-du-glisser-ne-rougit-plus-sous-charge.md) — Le scénario du glisser ne rougit plus sous charge · V5
- [x] [5.17.2](cyberpunk/E9-plateau/5.17.2-les-trois-scenarios-qui-rougissent-encore-sous-charge.md) — Les trois scénarios qui rougissent encore sous charge · V5
- [x] [5.18](cyberpunk/E9-plateau/5.18-la-partie-jouee-en-entier.md) — La partie jouée en entier, et la clôture du palier B · V5
- [x] [5.19](cyberpunk/E9-plateau/5.19-l-ecran-lit-ce-que-la-projection-sert.md) — L'écran lit ce que la projection sert · V5
- [x] [5.20](cyberpunk/E9-plateau/5.20-l-envoi-qui-n-aboutit-pas.md) — L'envoi qui n'aboutit pas · V5
- [x] [5.21](cyberpunk/E9-plateau/5.21-le-tour-de-l-adversaire.md) — Le tour de l'adversaire · V5
- [x] [5.21.1](cyberpunk/E9-plateau/5.21.1-les-scenarios-du-tour-de-l-adversaire-ne-dependent-plus-de-l-horloge.md) — Les scénarios du tour de l'adversaire ne dépendent plus de l'horloge · V5
- [x] [5.22](cyberpunk/E9-plateau/5.22-les-retouches-de-forme.md) — Les retouches de forme · V5
- [x] [5.23](cyberpunk/E9-plateau/5.23-les-lectures-ajoutees-au-plateau.md) — Les lectures ajoutées au plateau · V5
- [x] [5.24](cyberpunk/E9-plateau/5.24-le-journal-a-l-ecran.md) — Le journal à l'écran · V5
- [x] [5.24.1](cyberpunk/E9-plateau/5.24.1-le-journal-prend-les-specifications-de-celui-de-one-piece.md) — Le journal prend les spécifications de celui de One Piece · V5
- [x] [5.24.2](cyberpunk/E9-plateau/5.24.2-le-journal-suit-one-piece-refus-pas-imposes-nom-du-joueur.md) — Le journal suit One Piece : refus, pas imposés, nom du joueur · V5
- [x] [5.25](cyberpunk/E9-plateau/5.25-la-barre-laterale-en-trois-zones-et-sa-barre-d-outils.md) — La barre latérale en trois zones, et sa barre d'outils · V5
- [x] [5.25.1](cyberpunk/E9-plateau/5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md) — Les gestes servis, et la Demande réduite à « Terminer le tour » · V5
- [x] [5.26](cyberpunk/E9-plateau/5.26-la-file-des-effets-et-l-effet-en-cours.md) — La file des effets et l'effet en cours · V5
- [x] [5.27](cyberpunk/E9-plateau/5.27-ordonner-les-effets-declenches-ensemble.md) — Ordonner les effets déclenchés ensemble · V5
- [x] [5.28](cyberpunk/E9-plateau/5.28-bloquer.md) — Bloquer · V5
- [x] [5.29](cyberpunk/E9-plateau/5.29-les-autres-reponses-de-la-react-step.md) — Les autres réponses de la React Step · V5
- [x] [5.30](cyberpunk/E9-plateau/5.30-jouer-un-program.md) — Jouer un Program · V5
- [x] [5.31](cyberpunk/E9-plateau/5.31-l-effet-facultatif.md) — L'effet facultatif · V5
- [x] [5.32](cyberpunk/E9-plateau/5.32-choisir-une-cible-parmi-des-cartes.md) — Choisir une cible parmi des cartes · V5
- [x] [5.33](cyberpunk/E9-plateau/5.33-choisir-un-gig.md) — Choisir un Gig · V5
- [x] [5.34](cyberpunk/E9-plateau/5.34-choisir-un-nombre.md) — Choisir un nombre · V5
- [x] [5.34.1](cyberpunk/E9-plateau/5.34.1-la-modale-d-ajustement-ecrit-l-arrivee.md) — La modale d'ajustement écrit l'arrivée · V5
- [x] [5.35](cyberpunk/E9-plateau/5.35-choisir-une-option.md) — Choisir une option · V5
- [x] [5.36](cyberpunk/E9-plateau/5.36-la-fenetre-de-consultation.md) — La fenêtre de consultation · V5
- [x] [5.37](cyberpunk/E9-plateau/5.37-activer-un-effet.md) — Activer un effet · V5
- [x] [5.38](cyberpunk/E9-plateau/5.38-une-legend-au-field-et-go-solo.md) — Une Legend au field, et {Go Solo} · V5
- [x] [5.39](cyberpunk/E9-plateau/5.39-les-remplacements.md) — Les remplacements · V5
- [x] [5.40](cyberpunk/E9-plateau/5.40-les-effets-de-l-adversaire.md) — Les effets de l'adversaire · V5
- [x] [5.41](cyberpunk/E9-plateau/5.41-la-partie-d-effets-jouee-en-entier-et-la-cloture-du-palier-c.md) — La partie d'effets jouée en entier, et la clôture du palier C · V5
- [x] [5.42](cyberpunk/E9-plateau/5.42-plus-aucun-identifiant-brut-n-est-montre-au-joueur.md) — Plus aucun identifiant brut n'est montré au joueur · V5
- [x] [5.43](cyberpunk/E9-plateau/5.43-la-source-d-un-effet-partie-en-zone-cachee-est-masquee-partout.md) — La source d'un effet partie en zone cachée est masquée partout · V5
- [x] [5.44](cyberpunk/E9-plateau/5.44-le-texte-et-le-modificateur-d-une-source-cachee-sont-masques.md) — Le texte et le modificateur d'une source cachée sont masqués · V5

### Cyberpunk — E11 : Moteur Rust

- [x] [0.1](cyberpunk/E11-moteur-rust/0.1-rust-explique-a-raulnet.md) — Rust expliqué à Raulnet · V0
- [x] [0.2](cyberpunk/E11-moteur-rust/0.2-le-squelette-c-purge.md) — Le squelette C++ purgé · V0
- [x] [1.1](cyberpunk/E11-moteur-rust/1.1-le-workspace-rust-son-core-et-son-conteneur.md) — Le workspace Rust, son core et son conteneur · V1
- [x] [1.2](cyberpunk/E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md) — Le contrat d'état : le JSON relu et réécrit à l'octet · V1
- [x] [1.3](cyberpunk/E11-moteur-rust/1.3-le-contrat-du-tirage-seededchance-reproduit.md) — Le contrat du tirage : SeededChance reproduit · V1
- [x] [1.4](cyberpunk/E11-moteur-rust/1.4-le-contrat-des-cartes-les-cardast-et-les-caracteristiques-lus.md) — Le contrat des cartes : les CardAst et les caractéristiques lus · V1
- [x] [1.5](cyberpunk/E11-moteur-rust/1.5-le-contrat-http-du-service.md) — Le contrat HTTP du service · V1
- [x] [1.6](cyberpunk/E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md) — Le harnais de parité et son registre · V1
- [x] [2.1](cyberpunk/E11-moteur-rust/2.1-les-faits-et-leur-application.md) — Les faits et leur application · V2
- [x] [2.2](cyberpunk/E11-moteur-rust/2.2-les-invariants-de-l-etat.md) — Les invariants de l'état · V2
- [x] [2.2.1](cyberpunk/E11-moteur-rust/2.2.1-une-legend-equipee-renvoyee-sous-le-deck-est-retiree-du-jeu.md) — Une Legend équipée renvoyée sous le deck est retirée du jeu · V2
- [x] [2.2.2](cyberpunk/E11-moteur-rust/2.2.2-l-attaque-prend-fin-des-qu-une-de-ses-cartes-quitte-le-terrain.md) — L'attaque prend fin dès qu'une de ses cartes quitte le terrain · V2
- [x] [2.3](cyberpunk/E11-moteur-rust/2.3-les-offres-et-le-verdict-d-une-action.md) — Les offres et le verdict d'une action · V2
- [x] [2.4](cyberpunk/E11-moteur-rust/2.4-le-paiement.md) — Le paiement · V2
- [x] [3.1](cyberpunk/E11-moteur-rust/3.1-la-mise-en-place-qui-commence.md) — La mise en place : qui commence · V3
- [x] [3.2](cyberpunk/E11-moteur-rust/3.2-la-mise-en-place-le-mulligan.md) — La mise en place : le mulligan · V3
- [x] [3.3](cyberpunk/E11-moteur-rust/3.3-le-debut-du-tour.md) — Le début du tour · V3
- [x] [3.4](cyberpunk/E11-moteur-rust/3.4-le-roll-in.md) — Le Roll In · V3
- [x] [3.5](cyberpunk/E11-moteur-rust/3.5-passer-le-tour.md) — Passer le tour · V3
- [x] [3.6](cyberpunk/E11-moteur-rust/3.6-vendre-une-carte.md) — Vendre une carte · V3
- [x] [3.7](cyberpunk/E11-moteur-rust/3.7-jouer-une-unit.md) — Jouer une Unit · V3
- [x] [3.8](cyberpunk/E11-moteur-rust/3.8-jouer-un-gear.md) — Jouer un Gear · V3
- [x] [3.9](cyberpunk/E11-moteur-rust/3.9-jouer-un-program.md) — Jouer un Program · V3
- [x] [3.10](cyberpunk/E11-moteur-rust/3.10-appeler-une-legend.md) — Appeler une Legend · V3
- [x] [3.11](cyberpunk/E11-moteur-rust/3.11-une-legend-au-field.md) — Une Legend au field · V3
- [x] [3.12](cyberpunk/E11-moteur-rust/3.12-attaquer.md) — Attaquer · V3
- [x] [3.13](cyberpunk/E11-moteur-rust/3.13-la-react-step.md) — La React Step · V3
- [x] [3.14](cyberpunk/E11-moteur-rust/3.14-le-combat.md) — Le combat · V3
- [x] [3.15](cyberpunk/E11-moteur-rust/3.15-le-vol-d-un-gig.md) — Le vol d'un Gig · V3
- [x] [3.16](cyberpunk/E11-moteur-rust/3.16-la-fin-de-partie.md) — La fin de partie · V3
- [x] [3.17](cyberpunk/E11-moteur-rust/3.17-baseline-en-rust.md) — baseline en Rust · V3
- [x] [3.18](cyberpunk/E11-moteur-rust/3.18-le-socle-des-effets.md) — Le socle des effets · V3
- [x] [3.19](cyberpunk/E11-moteur-rust/3.19-les-conditions.md) — Les conditions · V3
- [x] [3.20](cyberpunk/E11-moteur-rust/3.20-les-cibles-et-les-comptes.md) — Les cibles et les comptes · V3
- [x] [3.21](cyberpunk/E11-moteur-rust/3.21-les-verbes-de-zone.md) — Les verbes de zone · V3
- [x] [3.22](cyberpunk/E11-moteur-rust/3.22-les-verbes-du-terrain.md) — Les verbes du terrain · V3
- [x] [3.23](cyberpunk/E11-moteur-rust/3.23-les-verbes-des-gigs-et-des-eddies.md) — Les verbes des Gigs et des Eddies · V3
- [x] [3.24](cyberpunk/E11-moteur-rust/3.24-les-verbes-de-choix-et-de-permission.md) — Les verbes de choix et de permission · V3
- [x] [3.25](cyberpunk/E11-moteur-rust/3.25-les-effets-persistants.md) — Les effets persistants · V3
- [x] [3.26](cyberpunk/E11-moteur-rust/3.26-les-remplacements.md) — Les remplacements · V3
- [x] [3.27](cyberpunk/E11-moteur-rust/3.27-les-restrictions.md) — Les restrictions · V3
- [x] [3.28](cyberpunk/E11-moteur-rust/3.28-activer-un-effet.md) — Activer un effet · V3
- [x] [3.29](cyberpunk/E11-moteur-rust/3.29-les-evenements-entendus.md) — Les événements entendus · V3
- [x] [4.1](cyberpunk/E11-moteur-rust/4.1-le-moteur-cyberpunk-servi-par-les-routes-de-jeu.md) — Le moteur Cyberpunk servi par les routes de jeu · V4
- [x] [4.2](cyberpunk/E11-moteur-rust/4.2-la-partie-entiere-jouee-en-rust.md) — La partie entière jouée en Rust · V4
- [x] [4.3](cyberpunk/E11-moteur-rust/4.3-le-pont-php.md) — Le pont PHP · V4
- [x] [4.4](cyberpunk/E11-moteur-rust/4.4-la-vitesse-mesuree.md) — La vitesse mesurée · V4
- [x] [5.1](cyberpunk/E11-moteur-rust/5.1-les-81-parties-a-l-octet-en-rust.md) — Les 81 parties à l'octet en Rust · V5

### Cyberpunk — E12 : Retrait du moteur PHP

- [x] [0.1](cyberpunk/E12-retrait-du-moteur-php/0.1-l-inventaire-de-ce-qui-lit-le-moteur-php.md) — L'inventaire de ce qui lit le moteur PHP · V0
- [x] [1.1](cyberpunk/E12-retrait-du-moteur-php/1.1-les-routes-nouvelles-ecrites-au-contrat.md) — Les routes nouvelles écrites au contrat · V1
- [x] [1.2](cyberpunk/E12-retrait-du-moteur-php/1.2-le-format-d-un-cas-de-scenario-cartes-comprises.md) — Le format d'un cas de scénario, cartes comprises · V1
- [x] [1.3](cyberpunk/E12-retrait-du-moteur-php/1.3-le-corpus-des-vues-ecrit-par-le-php.md) — Le corpus des vues, écrit par le PHP · V1
- [x] [2.1](cyberpunk/E12-retrait-du-moteur-php/2.1-l-origine-d-une-partie-en-rust.md) — L'origine d'une partie en Rust · V2
- [x] [2.2](cyberpunk/E12-retrait-du-moteur-php/2.2-la-decision-d-un-siege-cpu-servie-par-le-rust.md) — La décision d'un siège CPU servie par le Rust · V2
- [x] [2.3](cyberpunk/E12-retrait-du-moteur-php/2.3-le-comportement-qui-joue-au-hasard-en-php-et-en-rust.md) — Le comportement qui joue au hasard, en PHP et en Rust · V2
- [x] [2.4](cyberpunk/E12-retrait-du-moteur-php/2.4-la-vue-d-un-siege-le-masque-et-ses-lectures.md) — La vue d'un siège : le masque et ses lectures · V2
- [x] [2.5](cyberpunk/E12-retrait-du-moteur-php/2.5-le-board-de-la-vue.md) — Le board de la vue · V2
- [x] [2.6](cyberpunk/E12-retrait-du-moteur-php/2.6-les-effets-et-les-offres-de-la-vue.md) — Les effets et les offres de la vue · V2
- [x] [2.7](cyberpunk/E12-retrait-du-moteur-php/2.7-le-pas-d-un-rang-en-forme-d-ecran.md) — Le pas d'un rang en forme d'écran · V2
- [x] [2.8](cyberpunk/E12-retrait-du-moteur-php/2.8-le-journal-d-une-partie-servi-par-le-rust.md) — Le journal d'une partie servi par le Rust · V2
- [x] [2.9](cyberpunk/E12-retrait-du-moteur-php/2.9-l-export-des-scenarios-des-tests-du-moteur.md) — L'export des scénarios des tests du moteur · V2
- [x] [3.1](cyberpunk/E12-retrait-du-moteur-php/3.1-les-graines-en-plus-comparees-a-l-octet.md) — Les graines en plus, comparées à l'octet · V3
- [x] [3.2](cyberpunk/E12-retrait-du-moteur-php/3.2-les-scenarios-rejoues-par-le-rust.md) — Les scénarios rejoués par le Rust · V3
- [x] [3.3](cyberpunk/E12-retrait-du-moteur-php/3.3-les-deux-erreurs-nommees.md) — Les deux erreurs nommées · V3
- [x] [3.4](cyberpunk/E12-retrait-du-moteur-php/3.4-la-route-de-la-concession.md) — La route de la concession · V3
- [x] [3.5](cyberpunk/E12-retrait-du-moteur-php/3.5-les-cartes-et-la-couverture-ecrites-sans-le-moteur-php.md) — Les cartes et la couverture écrites sans le moteur PHP · V3
- [x] [3.6](cyberpunk/E12-retrait-du-moteur-php/3.6-le-rust-calcule-coverage-json.md) — Le Rust calcule `coverage.json` · V3
- [x] [4.1](cyberpunk/E12-retrait-du-moteur-php/4.1-une-session-creee-et-jouee-sur-le-rust.md) — Une session créée et jouée sur le Rust · V4
- [x] [4.2](cyberpunk/E12-retrait-du-moteur-php/4.2-la-projection-le-journal-et-la-concession-d-une-session-sur-le-rust.md) — La projection, le journal et la concession d'une session sur le Rust · V4
- [x] [4.3](cyberpunk/E12-retrait-du-moteur-php/4.3-les-textes-d-affichage-lisent-la-vue.md) — Les textes d'affichage lisent la vue · V4
- [x] [4.4](cyberpunk/E12-retrait-du-moteur-php/4.4-les-parties-declarees-et-les-fixtures-sur-le-rust.md) — Les parties déclarées et les fixtures sur le Rust · V4
- [x] [4.5](cyberpunk/E12-retrait-du-moteur-php/4.5-la-mesure-et-l-export-ecrits-par-le-rust.md) — La mesure et l'export écrits par le Rust · V4
- [x] [5.0](cyberpunk/E12-retrait-du-moteur-php/5.0-les-listes-de-decks-portent-leurs-domaines.md) — Les listes de decks portent leurs domaines · V5
- [x] [5.1](cyberpunk/E12-retrait-du-moteur-php/5.1-le-plateau-joue-sur-le-rust.md) — Le plateau joué sur le Rust · V5
- [x] [5.2](cyberpunk/E12-retrait-du-moteur-php/5.2-le-gel-la-derniere-reference-du-php.md) — Le gel : la dernière référence du PHP · V5
- [x] [5.3](cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md) — Le retrait du moteur PHP · V5

### Cyberpunk — E13 : Vitesse du moteur Rust

- [x] [0.1](cyberpunk/E13-vitesse-du-moteur-rust/0.1-le-profil-d-une-partie-jouee-en-rust.md) — Le profil d'une partie jouée en Rust · V0
- [x] [1.1](cyberpunk/E13-vitesse-du-moteur-rust/1.1-le-banc-de-vitesse-du-core.md) — Le banc de vitesse du core · V1
- [x] [1.2](cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md) — La partie jouée sans empreinte · V1
- [x] [2.1](cyberpunk/E13-vitesse-du-moteur-rust/2.1-le-profil-de-compilation-release.md) — Le profil de compilation release · V2
- [x] [2.2](cyberpunk/E13-vitesse-du-moteur-rust/2.2-les-cartes-preparees-au-chargement.md) — Les cartes préparées au chargement · V2
- [x] [2.3](cyberpunk/E13-vitesse-du-moteur-rust/2.3-l-etat-modifie-en-place.md) — L'état modifié en place · V2
- [x] [2.4](cyberpunk/E13-vitesse-du-moteur-rust/2.4-les-auditeurs-filtres-avant-d-etre-batis.md) — Les auditeurs filtrés avant d'être bâtis · V2
- [x] [2.5](cyberpunk/E13-vitesse-du-moteur-rust/2.5-une-carte-designee-par-son-numero.md) — Une carte désignée par son numéro · V2
- [x] [2.6](cyberpunk/E13-vitesse-du-moteur-rust/2.6-les-effets-persistants-lus-une-fois-par-offre.md) — Les effets persistants lus une fois par offre · V2
- [x] [2.7](cyberpunk/E13-vitesse-du-moteur-rust/2.7-l-allocateur-du-service.md) — L'allocateur du service · V2
- [x] [3.1](cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md) — Les parties jouées en parallèle · V3
- [x] [4.1](cyberpunk/E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md) — Le débit des simulations publié · V4
- [x] [5.1](cyberpunk/E13-vitesse-du-moteur-rust/5.1-le-guide-de-migration-d-un-moteur-en-rust.md) — Le guide de migration d'un moteur en Rust · V5

### Cyberpunk — E14 : Simulations

- [x] [0.1](cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md) — Le hasard tiré par source · V0
- [x] [0.2](cyberpunk/E14-simulations/0.2-le-plafond-de-fils-mesure.md) — Le plafond de fils mesuré · V0
- [x] [0.3](cyberpunk/E14-simulations/0.3-le-masquage-d-une-attaque-et-du-journal-corrige.md) — Le masquage d'une attaque et du journal corrigé · V0
- [x] [0.4](cyberpunk/E14-simulations/0.4-le-vol-d-un-gig-par-un-effet-lit-les-interdictions.md) — Le vol d'un Gig par un effet lit les interdictions · V0
- [x] [1.1](cyberpunk/E14-simulations/1.1-le-contrat-d-une-campagne.md) — Le contrat d'une campagne · V1
- [x] [1.2](cyberpunk/E14-simulations/1.2-la-synthese-et-ses-comptes.md) — La synthèse et ses comptes · V1
- [x] [1.3](cyberpunk/E14-simulations/1.3-native-config-json-genere-au-build.md) — `native_config.json`, généré au build · V1
- [x] [2.1](cyberpunk/E14-simulations/2.1-la-signature-de-domaines-d-un-deck.md) — La signature de domaines d'un deck · V2
- [x] [2.2](cyberpunk/E14-simulations/2.2-les-comptes-d-une-partie-en-rust.md) — Les comptes d'une partie, en Rust · V2
- [x] [2.3](cyberpunk/E14-simulations/2.3-le-mulligan-et-le-premier-joueur-imposes.md) — Le mulligan et le premier joueur imposés · V2
- [x] [2.4](cyberpunk/E14-simulations/2.4-la-main-de-depart-dans-les-comptes.md) — La main de départ dans les comptes · V2
- [x] [3.1](cyberpunk/E14-simulations/3.1-la-campagne-jouee-par-le-service.md) — La campagne jouée par le service · V3
- [x] [3.2](cyberpunk/E14-simulations/3.2-les-huit-variantes-d-une-graine.md) — Les huit variantes d'une graine · V3
- [x] [3.3](cyberpunk/E14-simulations/3.3-le-lanceur-php.md) — Le lanceur PHP · V3
- [x] [4.1](cyberpunk/E14-simulations/4.1-l-api-des-campagnes.md) — L'API des campagnes · V4
- [x] [4.2](cyberpunk/E14-simulations/4.2-le-worker-des-campagnes-et-deux-restes.md) — Le worker des campagnes, et deux restes · V4
- [x] [4.3](cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md) — Gorilla Arms garde pour voleur l'Unit partie · V4
- [x] [5.1](cyberpunk/E14-simulations/5.1-l-ecran-des-campagnes.md) — L'écran des campagnes · V5
- [x] [5.2](cyberpunk/E14-simulations/5.2-la-premiere-etude.md) — La première étude · V5
- [x] [5.3](cyberpunk/E14-simulations/5.3-la-progression-d-une-campagne.md) — La progression d'une campagne · V5

### Cyberpunk — E15 : Siège MCTS

- [x] [1.1](cyberpunk/E15-siege-mcts/1.1-la-vue-de-siege-de-la-recherche.md) — La vue de siège de la recherche · V1
- [x] [1.2](cyberpunk/E15-siege-mcts/1.2-le-contrat-des-combos.md) — Le contrat des combos · V1
- [x] [2.1](cyberpunk/E15-siege-mcts/2.1-le-tirage-de-ce-qui-est-cache.md) — Le tirage de ce qui est caché · V2
- [x] [2.2](cyberpunk/E15-siege-mcts/2.2-la-recherche.md) — La recherche : un MCTS sans plan, déterministe par sa graine · V2
- [x] [3.1](cyberpunk/E15-siege-mcts/3.1-le-comportement-mcts.md) — Le comportement `mcts` · V3
- [x] [3.2](cyberpunk/E15-siege-mcts/3.2-les-comptes-de-la-recherche.md) — Les comptes de la recherche dans la synthèse · V3
- [x] [3.3](cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md) — Les combos comptées par la campagne · V3
- [x] [4.1](cyberpunk/E15-siege-mcts/4.1-le-budget-mesure.md) — Le budget de la recherche, mesuré · V4
- [x] [4.2](cyberpunk/E15-siege-mcts/4.2-un-humain-contre-le-mcts.md) — Un humain contre le MCTS au plateau · V4
- [x] [4.3](cyberpunk/E15-siege-mcts/4.3-une-legend-face-cachee-n-a-pas-de-classification.md) — Une Legend face cachée n'a pas de classification · V4
- [x] [4.4](cyberpunk/E15-siege-mcts/4.4-les-exemplaires-reunis-et-les-budgets-retenus.md) — Les exemplaires réunis et les budgets retenus · V4
- [x] [5.1](cyberpunk/E15-siege-mcts/5.1-les-trois-scenarios.md) — Les trois scénarios publiés · V5

### Cyberpunk — E16 : Values

- [x] [0.1](cyberpunk/E16-values/0.1-les-documents-des-values.md) — Les documents des values · V0
- [x] [1.1](cyberpunk/E16-values/1.1-le-contrat-des-values-dans-la-synthese.md) — Le contrat des values dans la synthèse · V1
- [x] [1.2](cyberpunk/E16-values/1.2-les-ressources-declarees-et-la-garde-de-leurs-regles.md) — Les ressources déclarées, et la garde de leurs règles · V1
- [x] [2.1](cyberpunk/E16-values/2.1-le-releve-des-values-d-une-partie.md) — Le relevé des values d'une partie, en Rust · V2
- [x] [2.2](cyberpunk/E16-values/2.2-les-cartes-qui-modulent-une-regle.md) — Les cartes qui modulent une règle, dérivées du CardAst · V2
- [x] [2.3](cyberpunk/E16-values/2.3-la-power-d-une-unit-sans-cible.md) — La Power d'une Unit qui peut attaquer : sans cible, et avec ses bonus d'attaque · V2
- [x] [2.4](cyberpunk/E16-values/2.4-la-power-d-un-bonus-declenche-par-l-attaque.md) — La Power d'un bonus déclenché par l'attaque · V2
- [x] [3.1](cyberpunk/E16-values/3.1-la-campagne-additionne-les-values.md) — La campagne additionne les values · V3
- [x] [3.2](cyberpunk/E16-values/3.2-la-lecture-des-values.md) — La lecture des values : pourcentages, courbe agrégée, étiquette · V3
- [x] [4.1](cyberpunk/E16-values/4.1-l-api-des-values.md) — L'API des values d'une campagne · V4
- [x] [5.1](cyberpunk/E16-values/5.1-l-ecran-des-values.md) — L'écran des values · V5
- [x] [5.2](cyberpunk/E16-values/5.2-l-etude-des-values-des-neuf-listes.md) — L'étude des values des neuf listes · V5
- [x] [5.3](cyberpunk/E16-values/5.3-le-pool-de-decks-d-un-scenario.md) — Le pool de decks d'un scénario · V5

### Cyberpunk — E17 : Playbook

- [x] [1.1](cyberpunk/E17-playbook/1.1-le-contrat-des-issues-d-un-debut.md) — Le contrat des issues d'un début · V1
- [x] [1.2](cyberpunk/E17-playbook/1.2-le-contrat-d-un-play.md) — Le contrat d'un play · V1
- [x] [1.3](cyberpunk/E17-playbook/1.3-le-contrat-d-un-playbook.md) — Le contrat d'un playbook · V1
- [x] [1.4](cyberpunk/E17-playbook/1.4-le-contrat-d-une-chaine.md) — Le contrat d'une chaîne · V1
- [x] [1.5](cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md) — Le contrat d'un counter · V1
- [x] [2.1](cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md) — Le relevé des issues d'un début · V2
- [x] [2.2](cyberpunk/E17-playbook/2.2-le-releve-du-contre.md) — Le relevé du contre · V2
- [x] [2.3](cyberpunk/E17-playbook/2.3-le-nombre-de-combos-gardees-un-reglage.md) — Le nombre de combos gardées, un réglage · V2
- [x] [2.4](cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md) — Les plays nommés à une campagne · V2
- [x] [2.5](cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md) — La coupe des combos reprise · V2
- [x] [2.6](cyberpunk/E17-playbook/2.6-les-resultats-indexes-par-combo.md) — Les résultats indexés par combo · V2
- [x] [2.7](cyberpunk/E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md) — La mémoire d'une campagne, affichée · V2
- [x] [2.8](cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md) — Le relevé des liens réels · V2
- [x] [2.9](cyberpunk/E17-playbook/2.9-le-releve-des-counters.md) — Le relevé des counters · V2
- [x] [2.10](cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md) — Le relevé des Units et des vols possibles · V2
- [x] [3.1](cyberpunk/E17-playbook/3.1-la-bibliotheque-des-plays-derivee.md) — La bibliothèque des plays, dérivée · V3
- [x] [3.2](cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md) — Le playbook d'un deck, dérivé · V3
- [x] [3.3](cyberpunk/E17-playbook/3.3-un-play-ecarte.md) — Un play écarté · V3
- [x] [4.1](cyberpunk/E17-playbook/4.1-la-commande-qui-derive-le-livre.md) — La commande qui dérive le livre · V4
- [x] [4.2](cyberpunk/E17-playbook/4.2-l-api-du-livre.md) — L'API du livre · V4
- [x] [4.3](cyberpunk/E17-playbook/4.3-les-campagnes-d-e17.md) — Les campagnes d'E17 · V4
- [x] [5.1](cyberpunk/E17-playbook/5.1-le-premier-livre-publie.md) — Le premier livre publié · V5

### Cyberpunk — E18 : Plans de jeu et mulligan

- [x] [1.1](cyberpunk/E18-plans-de-jeu-et-mulligan/1.1-le-contrat-du-parcours.md) — Le contrat du parcours · V1
- [x] [1.2](cyberpunk/E18-plans-de-jeu-et-mulligan/1.2-le-contrat-de-la-suite-d-un-break.md) — Le contrat de la suite d'un BREAK · V1
- [x] [1.3](cyberpunk/E18-plans-de-jeu-et-mulligan/1.3-le-contrat-d-un-plan-de-jeu.md) — Le contrat d'un plan de jeu · V1
- [x] [1.4](cyberpunk/E18-plans-de-jeu-et-mulligan/1.4-le-contrat-de-la-main.md) — Le contrat de la main · V1
- [x] [1.5](cyberpunk/E18-plans-de-jeu-et-mulligan/1.5-le-contrat-de-l-index-des-plays.md) — Le contrat de l'index des plays · V1
- [x] [1.6](cyberpunk/E18-plans-de-jeu-et-mulligan/1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md) — Le contrat de ce qu'une chaîne rapporte · V1
- [x] [2.1](cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md) — Le relevé du parcours · V2
- [x] [2.2](cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md) — Le relevé de la suite d'un BREAK · V2
- [x] [2.3](cyberpunk/E18-plans-de-jeu-et-mulligan/2.3-le-calcul-du-mulligan.md) — Le calcul du mulligan · V2
- [x] [2.4](cyberpunk/E18-plans-de-jeu-et-mulligan/2.4-l-index-des-plays-derive.md) — L'index des plays, dérivé · V2
- [x] [2.5](cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md) — Le relevé de ce qu'une chaîne rapporte · V2
- [x] [2.6](cyberpunk/E18-plans-de-jeu-et-mulligan/2.6-ce-qu-une-chaine-rapporte-dans-le-playbook-et-son-etiquette.md) — Ce qu'une chaîne rapporte, dans le playbook, et son étiquette · V2
- [x] [2.7](cyberpunk/E18-plans-de-jeu-et-mulligan/2.7-la-derivation-choisit-les-campagnes-d-une-liste.md) — La dérivation choisit les campagnes d'une liste · V2
- [x] [3.1](cyberpunk/E18-plans-de-jeu-et-mulligan/3.1-les-plans-d-un-deck-derives.md) — Les plans d'un deck, dérivés · V3
- [x] [3.2](cyberpunk/E18-plans-de-jeu-et-mulligan/3.2-le-poids-des-cartes-en-main-derive.md) — Le poids des cartes en main, dérivé · V3
- [x] [3.3](cyberpunk/E18-plans-de-jeu-et-mulligan/3.3-la-reponse-au-mulligan-confrontee-a-la-mesure.md) — La réponse au mulligan confrontée à la mesure · V3
- [ ] [4.1](cyberpunk/E18-plans-de-jeu-et-mulligan/4.1-la-commande-d-une-main.md) — La commande d'une main · V4
- [ ] [4.2](cyberpunk/E18-plans-de-jeu-et-mulligan/4.2-l-api-des-plans.md) — L'API des plans · V4
- [x] [4.3](cyberpunk/E18-plans-de-jeu-et-mulligan/4.3-la-serie-d-e17-rejouee.md) — La série d'E17 rejouée · V4
- [ ] [5.1](cyberpunk/E18-plans-de-jeu-et-mulligan/5.1-les-plans-des-dix-listes-publies.md) — Les plans des dix listes publiés · V5

## ecrans

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E1 | Toutes les vues collection du site (`/cards`, `/sessions`, `/decks`) sont paginées de la même façon : pagination classique, pas de défilement infini, `N–M sur T` toujours affiché, les critères rejoués d'une page à l'autre. | 1/1 | [README](ecrans/E1-listes-paginees/README.md) |
| E2 | depuis la fiche d'un deck, quel que soit son jeu, on lit son analyse, on la rejoue et on ouvre son constructeur. | 2/2 | [README](ecrans/E2-fiche-de-deck/README.md) |
| E3 | un deck de One Piece Card Game ou de Cyberpunk TCG montre, comme un deck de Riftbound, les cartes de sa liste qui s'enchaînent. | 1/1 | [README](ecrans/E3-chaines-de-deck/README.md) |

### Écrans — E1 : Les vues collection paginées

- [x] [task-237](ecrans/E1-listes-paginees/task-237-la-pagination-de-la-liste-des-decks.md) — La pagination de `/decks`, sur le modèle de `/cards` et de `/sessions` · V5

### Écrans — E2 : Fiche de deck

- [x] [0.1](ecrans/E2-fiche-de-deck/0.1-ce-que-l-analyse-dans-la-vue-du-deck-demande.md) — Ce que l'analyse dans la vue du deck demande · V0
- [x] [5.1](ecrans/E2-fiche-de-deck/5.1-le-bouton-edit-de-la-fiche-d-un-deck.md) — Le bouton « Edit » de la fiche d'un deck · V5

### Écrans — E3 : Chaînes de deck

- [x] [0.1](ecrans/E3-chaines-de-deck/0.1-ce-que-les-chaines-de-one-piece-et-de-cyberpunk-demandent.md) — Ce que les chaînes de One Piece et de Cyberpunk demandent · V0

## one-piece

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E0 | le règlement officiel de One Piece Card Game est dans `src/Plugin/OnePieceCardGame/document/`, chargé en base par `onepiece:rules:import` (câblé dans `make db`), indexé par numéro et découpé par chapitre, avec le `CLAUDE.md` du plugin qui dit comment le chercher. | 13/17 | [README](one-piece/E0-reglement/README.md) |
| E1 | chaque carte de One Piece Card Game est une ligne `cards` + `cards_one_piece` (CTI), rattachée à son Set, importée de façon idempotente, navigable par `/cards`, et chaque mot-clef qu'elle imprime est déclaré dans un dictionnaire fermé du plugin. | 34/37 | [README](one-piece/E1-corpus-et-mots-clefs/README.md) |
| E2 | un deck de One Piece Card Game se construit à l'écran ou s'importe d'une liste, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format. | 22/22 | [README](one-piece/E2-construction-de-deck/README.md) |
| E3 | un deck se mesure par des KPI hypergéométriques propres au plugin, situés dans une ligne de base de corpus suivie (`resources/deck-baseline/one_piece.json`). | 16/16 | [README](one-piece/E3-analyse-de-deck/README.md) |
| E4 | le texte de règle de chaque carte est compilé hors ligne, de façon déterministe, en connaissance structurée validée par un schéma versionné — le pendant du `CardAst` de Riftbound, écrit pour ce jeu. | 66/66 | [README](one-piece/E4-compilateur/README.md) |
| E5 | une partie de One Piece Card Game à deux joueurs se joue CPU contre CPU du Setup à la victoire, par les trois contrats de siège du Core, avec un état sérialisé et versionné. | 109/109 | [README](one-piece/E5-moteur/README.md) |
| E6 | un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session existantes. | 62/62 | [README](one-piece/E6-plateau/README.md) |
| E8 | un deck de One Piece Card Game a son graphe d'interaction : les cartes qui fournissent une chose, celles qui la demandent, et la clef qui les relie. | 10/10 | [README](one-piece/E8-graphe-d-interaction/README.md) |
| E9 | l'analyse d'un deck One Piece se lit, d'après le design déposé, sur la fiche du deck et dans le tiroir de son constructeur. | 1/1 | [README](one-piece/E9-design-de-l-analyse/README.md) |

### One Piece — E0 : Règlement

- [x] [1.1](one-piece/E0-reglement/1.1-le-reglement-en-markdown-une-entree-par-ligne.md) — Le règlement en markdown, une entrée par ligne · V1
- [x] [1.1.1](one-piece/E0-reglement/1.1.1-rules-mk-la-recette-qui-garde-la-conversion.md) — `rules.mk`, la recette qui garde la conversion · V1
- [x] ~~[1.1.2](one-piece/E0-reglement/1.1.2-le-reglement-sans-ligne-vide-entre-deux-entrees.md) — Le règlement sans ligne vide entre deux entrées~~ · V1 — abandonnée : livrée puis annulée le jour même : sans ligne vide, l'aperçu markdown fond toutes les règles en un paragraphe (Raulnet : « on a perdu les retours à la ligne entre chaque règle »)
- [x] [1.1.3](one-piece/E0-reglement/1.1.3-les-numeros-du-reglement-s-ecrivent-a-points.md) — Les numéros du règlement s'écrivent à points · V1
- [x] [1.2](one-piece/E0-reglement/1.2-la-locale-de-reference-d-un-reglement-est-sur-game.md) — La locale de référence d'un règlement est sur `game` · V1
- [x] [1.3](one-piece/E0-reglement/1.3-rulereferenceextractorinterface-la-grammaire-des-renvois-appartient-au-plugin.md) — `RuleReferenceExtractorInterface`, la grammaire des renvois appartient au plugin · V1
- [x] [2.1](one-piece/E0-reglement/2.1-onepiecerulebookparser.md) — `OnePieceRulebookParser` · V2
- [x] [2.2](one-piece/E0-reglement/2.2-onepiecerulereferenceextractor.md) — `OnePieceRuleReferenceExtractor` · V2
- [x] [2.3](one-piece/E0-reglement/2.3-index-rulebook-l-index-par-numero.md) — `index-rulebook.py`, l'index par numéro · V2
- [x] [2.4](one-piece/E0-reglement/2.4-split-rulebook-un-fichier-par-chapitre.md) — `split-rulebook.py`, un fichier par chapitre · V2
- [x] ~~[3.1](one-piece/E0-reglement/3.1-les-ancetres-d-une-regle-se-lisent-de-son-parent.md) — Les ancêtres d'une règle se lisent de son parent~~ · V3 — abandonnée : ADR 0183 : les numéros du règlement One Piece s'écrivent à points, le code commun n'a plus à changer pour ce jeu
- [x] [4.1](one-piece/E0-reglement/4.1-onepiece-rules-import.md) — `onepiece:rules:import` · V4
- [x] ~~[4.2](one-piece/E0-reglement/4.2-rules-mk-la-recette-du-reglement.md) — `rules.mk`, la recette du règlement~~ · V4 — abandonnée : sans objet : la recette est née avec la 1.1.1, a reçu l'index (2.3) et le découpage (2.4), et la 2.4 a réécrit son en-tête au présent ; il ne reste rien à livrer
- [x] [5.1](one-piece/E0-reglement/5.1-rules-et-l-api-servent-la-locale-de-reference-du-jeu.md) — `/rules` et l'API servent la locale de référence du jeu · V5
- [x] ~~[5.1.1](one-piece/E0-reglement/5.1.1-un-numero-a-tirets-s-adresse-et-s-affiche.md) — Un numéro à tirets s'adresse et s'affiche~~ · V5 — abandonnée : ADR 0183 : les numéros du règlement One Piece s'écrivent à points, le code commun n'a plus à changer pour ce jeu ; ce qui en reste vrai est la 5.1.2
- [x] [5.1.2](one-piece/E0-reglement/5.1.2-l-ecran-des-regles-sert-un-reglement-qui-n-est-pas-en-anglais.md) — L'écran des règles sert un règlement qui n'est pas en anglais · V5
- [x] [5.2](one-piece/E0-reglement/5.2-le-guide-de-recherche-du-plugin.md) — Le guide de recherche du plugin · V5

### One Piece — E1 : Corpus et mots-clefs

- [x] [0.1](one-piece/E1-corpus-et-mots-clefs/0.1-la-source-des-cartes-mesuree-sur-un-set.md) — La source des cartes, mesurée sur un Set · V0
- [x] [0.2](one-piece/E1-corpus-et-mots-clefs/0.2-ce-que-le-core-suppose-de-riftbound-pour-les-cartes.md) — Ce que le Core suppose de Riftbound pour les cartes · V0
- [x] [1.1](one-piece/E1-corpus-et-mots-clefs/1.1-cardonepiece-et-sa-table.md) — `CardOnePiece` et sa table · V1
- [x] [1.2](one-piece/E1-corpus-et-mots-clefs/1.2-le-schema-du-corpus-normalise.md) — Le schéma du corpus normalisé · V1
- [x] [1.2.1](one-piece/E1-corpus-et-mots-clefs/1.2.1-le-corpus-dit-la-langue-d-une-carte.md) — Le corpus dit la langue d'une carte · V1
- [x] [1.3](one-piece/E1-corpus-et-mots-clefs/1.3-le-dictionnaire-ferme-des-mots-clefs.md) — Le dictionnaire fermé des mots-clefs · V1
- [x] [1.3.1](one-piece/E1-corpus-et-mots-clefs/1.3.1-le-dictionnaire-des-mots-clefs-porte-la-forme-anglaise.md) — Le dictionnaire des mots-clefs porte la forme anglaise · V1
- [x] [1.4](one-piece/E1-corpus-et-mots-clefs/1.4-card-legality-porte-restreinte-et-paire-interdite.md) — `card_legality` porte « restreinte » et « paire interdite » · V1
- [x] ~~[1.5](one-piece/E1-corpus-et-mots-clefs/1.5-la-couche-de-design-ink-panel-entre-dans-le-depot.md) — La couche de design Ink Panel entre dans le dépôt~~ · V1 — abandonnée : ADR 0184 : Ink Panel n'habille que le plateau en partie ; la couche entre dans le dépôt avec le plateau (E6), pas avec le corpus
- [x] [1.6](one-piece/E1-corpus-et-mots-clefs/1.6-cardcataloginterface-le-catalogue-de-cartes-d-un-jeu.md) — `CardCatalogInterface`, le catalogue de cartes d'un jeu · V1
- [x] [2.1](one-piece/E1-corpus-et-mots-clefs/2.1-onepiececardnormalizer.md) — `OnePieceCardNormalizer` · V2
- [x] [2.1.1](one-piece/E1-corpus-et-mots-clefs/2.1.1-onepiececardlistpage-une-page-de-la-liste-officielle.md) — `OnePieceCardListPage`, une page de la liste officielle · V2
- [x] [2.1.2](one-piece/E1-corpus-et-mots-clefs/2.1.2-le-brut-1-1-la-serie-d-une-impression-et-sa-note.md) — Le brut 1.1, la série d'une impression et sa note · V2
- [x] [2.1.3](one-piece/E1-corpus-et-mots-clefs/2.1.3-le-normaliseur-tient-le-corpus-entier.md) — Le normaliseur tient le corpus entier · V2
- [x] [2.1.4](one-piece/E1-corpus-et-mots-clefs/2.1.4-une-reimpression-divergente-est-rattachee-et-rapportee.md) — Une réimpression divergente est rattachée et rapportée · V2
- [x] [2.1.5](one-piece/E1-corpus-et-mots-clefs/2.1.5-onepiececardlistpage-lit-une-page-anglaise.md) — `OnePieceCardListPage` lit une page anglaise · V2
- [x] [2.1.6](one-piece/E1-corpus-et-mots-clefs/2.1.6-le-normaliseur-complete-le-corpus-par-la-recolte-anglaise.md) — Le normaliseur complète le corpus par la récolte anglaise · V2
- [x] [2.2](one-piece/E1-corpus-et-mots-clefs/2.2-onepiecekeywordextractor.md) — `OnePieceKeywordExtractor` · V2
- [x] [2.3](one-piece/E1-corpus-et-mots-clefs/2.3-onepiececardimagedownloader.md) — `OnePieceCardImageDownloader` · V2
- [x] [2.4](one-piece/E1-corpus-et-mots-clefs/2.4-onepiececardfilter.md) — `OnePieceCardFilter` · V2
- [x] [3.1](one-piece/E1-corpus-et-mots-clefs/3.1-onepiececardimporter.md) — `OnePieceCardImporter` · V3
- [x] [3.1.1](one-piece/E1-corpus-et-mots-clefs/3.1.1-une-ligne-par-impression-et-les-sets-du-selecteur.md) — Une ligne par impression, et les Sets du sélecteur · V3
- [x] [3.2](one-piece/E1-corpus-et-mots-clefs/3.2-onepiececardcatalog.md) — `OnePieceCardCatalog` · V3
- [x] [4.1](one-piece/E1-corpus-et-mots-clefs/4.1-onepiece-cards-fetch.md) — `onepiece:cards:fetch` · V4
- [x] [4.1.1](one-piece/E1-corpus-et-mots-clefs/4.1.1-onepiece-cards-fetch-recolte-les-sets-absents.md) — `onepiece:cards:fetch` récolte les Sets absents · V4
- [x] [4.1.2](one-piece/E1-corpus-et-mots-clefs/4.1.2-le-corpus-recupere-les-numeros-manquants-bases-anglaises-et-liste-asia-en.md) — Le corpus récupère les numéros manquants : bases anglaises et liste asia-en · V4
- [x] [4.1.3](one-piece/E1-corpus-et-mots-clefs/4.1.3-les-deux-cartes-a-impression-francaise-illisible-et-les-crochets-d-asia-en.md) — Les deux cartes à impression française illisible, et les crochets d'asia-en · V4
- [x] [4.2](one-piece/E1-corpus-et-mots-clefs/4.2-onepiece-game-create.md) — `onepiece:game:create` · V4
- [x] [4.3](one-piece/E1-corpus-et-mots-clefs/4.3-onepiece-keywords-discover.md) — `onepiece:keywords:discover` · V4
- [x] [4.4](one-piece/E1-corpus-et-mots-clefs/4.4-onepiece-cards-import.md) — `onepiece:cards:import` · V4
- [x] [4.5](one-piece/E1-corpus-et-mots-clefs/4.5-cards-delegue-au-catalogue-du-jeu.md) — `/cards` délègue au catalogue du jeu · V4
- [x] [4.5.1](one-piece/E1-corpus-et-mots-clefs/4.5.1-cards-n-offre-que-les-options-du-jeu-choisi.md) — `/cards` n'offre que les options du jeu choisi · V4
- [x] [5.1](one-piece/E1-corpus-et-mots-clefs/5.1-cards-navigue-le-corpus-one-piece.md) — `/cards` navigue le corpus One Piece · V5
- [x] ~~[5.1.1](one-piece/E1-corpus-et-mots-clefs/5.1.1-la-notation-ink-panel-mots-clefs-et-couleurs.md) — La notation Ink Panel, mots-clefs et couleurs~~ · V5 — abandonnée : ADR 0184 : Ink Panel n'habille que le plateau en partie ; les mots-clefs liés à leur règle restent dus par la 5.1, en Neon Rift
- [x] ~~[5.1.2](one-piece/E1-corpus-et-mots-clefs/5.1.2-la-modale-d-apercu-de-carte-dans-la-planche.md) — La modale d'aperçu de carte dans la planche~~ · V5 — abandonnée : ADR 0184 : Ink Panel n'habille que le plateau en partie ; la modale d'aperçu reste celle de la plateforme
- [x] [5.1.3](one-piece/E1-corpus-et-mots-clefs/5.1.3-cards-dit-la-langue-d-une-carte.md) — `/cards` dit la langue d'une carte · V5
- [x] [5.1.4](one-piece/E1-corpus-et-mots-clefs/5.1.4-un-mot-clef-s-affiche-dans-la-langue-de-sa-carte.md) — Un mot-clef s'affiche dans la langue de sa carte · V5

### One Piece — E2 : Construction de deck

- [x] [1.1](one-piece/E2-construction-de-deck/1.1-la-legalite-d-un-deck-se-resout-par-jeu.md) — La légalité d'un deck se résout par jeu · V1
- [x] [1.2](one-piece/E2-construction-de-deck/1.2-les-sections-d-un-deck-one-piece-et-son-format-de-liste.md) — Les sections d'un deck One Piece, son format de liste · V1
- [x] [1.3](one-piece/E2-construction-de-deck/1.3-les-cartes-qui-modifient-la-construction.md) — Les cartes qui modifient la construction, en liste suivie · V1
- [x] [1.4](one-piece/E2-construction-de-deck/1.4-deckbuilderinterface-le-constructeur-de-deck-d-un-jeu.md) — `DeckBuilderInterface`, le constructeur de deck d'un jeu · V1
- [x] [1.5](one-piece/E2-construction-de-deck/1.5-la-feuille-du-constructeur-one-piece-entre-dans-le-depot.md) — La feuille du constructeur One Piece entre dans le dépôt · V1
- [x] [2.1](one-piece/E2-construction-de-deck/2.1-onepiecedecklistparser.md) — `OnePieceDeckListParser` · V2
- [x] [2.1.1](one-piece/E2-construction-de-deck/2.1.1-le-format-de-liste-de-onepiecetopdecks.md) — Le format de liste de onepiecetopdecks · V2
- [x] [2.2](one-piece/E2-construction-de-deck/2.2-onepiececopylimit.md) — `OnePieceCopyLimit` · V2
- [x] [2.3](one-piece/E2-construction-de-deck/2.3-onepiecedeckverdict.md) — `OnePieceDeckVerdict` · V2
- [x] [3.1](one-piece/E2-construction-de-deck/3.1-onepiecedecklegality.md) — `OnePieceDeckLegality` · V3
- [x] [3.2](one-piece/E2-construction-de-deck/3.2-onepiecedeckimporter.md) — `OnePieceDeckImporter` · V3
- [x] [3.3](one-piece/E2-construction-de-deck/3.3-onepiecebuildcatalog.md) — `OnePieceBuildCatalog` · V3
- [x] [3.4](one-piece/E2-construction-de-deck/3.4-onepiecedeckmutator.md) — `OnePieceDeckMutator` · V3
- [x] [3.5](one-piece/E2-construction-de-deck/3.5-onepiecedeckserializer.md) — `OnePieceDeckSerializer` · V3
- [x] [3.6](one-piece/E2-construction-de-deck/3.6-onepieceimportreview.md) — `OnePieceImportReview` · V3
- [x] [4.1](one-piece/E2-construction-de-deck/4.1-onepiece-decks-import.md) — `onepiece:decks:import` · V4
- [x] [4.2](one-piece/E2-construction-de-deck/4.2-l-api-du-constructeur-one-piece.md) — L'API du constructeur One Piece · V4
- [x] [5.1](one-piece/E2-construction-de-deck/5.1-decks-et-la-page-d-un-deck-pour-one-piece.md) — `/decks` lit un deck One Piece · V5
- [x] [5.2](one-piece/E2-construction-de-deck/5.2-l-ecran-du-constructeur-one-piece.md) — L'écran du constructeur One Piece · V5
- [x] [5.2.1](one-piece/E2-construction-de-deck/5.2.1-les-listes-set-et-mot-clef-du-constructeur.md) — Les listes Set et mot-clef du constructeur · V5
- [x] [5.3](one-piece/E2-construction-de-deck/5.3-l-import-d-une-liste-dans-le-constructeur.md) — L'import d'une liste dans le constructeur · V5
- [x] [5.4](one-piece/E2-construction-de-deck/5.4-le-constructeur-montre-l-analyse-du-deck.md) — Le constructeur montre l'analyse du deck · V5

### One Piece — E3 : Analyse de deck

- [x] [1.1](one-piece/E3-analyse-de-deck/1.1-deckanalyseresult-payloads-le-champ-opaque-d-un-second-jeu.md) — `DeckAnalyseResult::$payloads`, le champ opaque d'un second jeu · V1
- [x] [1.2](one-piece/E3-analyse-de-deck/1.2-le-modele-de-jeu-de-l-analyse.md) — Le modèle de jeu de l'analyse · V1
- [x] [2.1](one-piece/E3-analyse-de-deck/2.1-onepiecedeckpopulation.md) — `OnePieceDeckPopulation` · V2
- [x] [2.2](one-piece/E3-analyse-de-deck/2.2-onepieceturnmodel.md) — `OnePieceTurnModel` · V2
- [x] [2.3](one-piece/E3-analyse-de-deck/2.3-onepiecedrawkpi.md) — `OnePieceDrawKpi` · V2
- [x] [2.4](one-piece/E3-analyse-de-deck/2.4-onepiecedonkpi.md) — `OnePieceDonKpi` · V2
- [x] [2.5](one-piece/E3-analyse-de-deck/2.5-onepiecedefensekpi.md) — `OnePieceDefenseKpi` · V2
- [x] [2.6](one-piece/E3-analyse-de-deck/2.6-onepiecelifekpi.md) — `OnePieceLifeKpi` · V2
- [x] [2.7](one-piece/E3-analyse-de-deck/2.7-onepiececompositionkpi.md) — `OnePieceCompositionKpi` · V2
- [x] [2.8](one-piece/E3-analyse-de-deck/2.8-les-kpi-qui-lisent-l-effet-compile-premier-lot.md) — Les KPI qui lisent l'effet compilé, premier lot · V2
- [x] [2.9](one-piece/E3-analyse-de-deck/2.9-les-kpi-qui-lisent-l-effet-compile-second-lot.md) — Les KPI qui lisent l'effet compilé, second lot · V2
- [x] [2.10](one-piece/E3-analyse-de-deck/2.10-les-trois-corrections-de-l-analyse-par-l-effet.md) — Les trois corrections de l'analyse par l'effet · V2
- [x] [3.1](one-piece/E3-analyse-de-deck/3.1-onepiecedeckanalyse.md) — `OnePieceDeckAnalyse` · V3
- [x] [4.1](one-piece/E3-analyse-de-deck/4.1-make-db-analyse-les-decks-one-piece.md) — `make db` analyse les decks One Piece · V4
- [x] [4.2](one-piece/E3-analyse-de-deck/4.2-la-ligne-de-base-de-corpus-de-one-piece.md) — La ligne de base de corpus de One Piece · V4
- [x] [5.1](one-piece/E3-analyse-de-deck/5.1-les-limites-de-l-analyse.md) — Les limites de l'analyse · V5

### One Piece — E4 : Compilateur

- [x] [0.1](one-piece/E4-compilateur/0.1-la-recolte-anglaise-complete.md) — La récolte anglaise complète · V0
- [x] [0.2](one-piece/E4-compilateur/0.2-le-recensement-des-formes-du-texte-anglais.md) — Le recensement des formes du texte anglais · V0
- [x] [1.1](one-piece/E4-compilateur/1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md) — Le corpus porte la face anglaise de chaque carte · V1
- [x] [1.2](one-piece/E4-compilateur/1.2-cardast-schema-json.md) — `CardAst.schema.json` · V1
- [x] [1.2.1](one-piece/E4-compilateur/1.2.1-cardast-schema-json-1-2.md) — `CardAst.schema.json` 1.2 · V1
- [x] [1.3](one-piece/E4-compilateur/1.3-les-dictionnaires-fermes-du-compilateur.md) — Les dictionnaires fermés du compilateur · V1
- [x] [1.3.1](one-piece/E4-compilateur/1.3.1-les-dictionnaires-apres-le-schema-et-le-lexique.md) — Les dictionnaires après le schéma et le lexique · V1
- [x] [1.4](one-piece/E4-compilateur/1.4-le-lexique-anglais.md) — Le lexique anglais · V1
- [x] [1.4.1](one-piece/E4-compilateur/1.4.1-le-lexique-apres-le-lexeur-le-segmenteur-et-les-selecteurs.md) — Le lexique après le lexeur, le segmenteur et les sélecteurs · V1
- [x] [1.4.2](one-piece/E4-compilateur/1.4.2-le-lexique-apres-le-parseur-d-instructions.md) — Le lexique après le parseur d'instructions · V1
- [x] [1.4.3](one-piece/E4-compilateur/1.4.3-le-lexique-apres-le-schema-1-2.md) — Le lexique après le schéma 1.2 · V1
- [x] [2.1](one-piece/E4-compilateur/2.1-onepiecetextlexer.md) — `OnePieceTextLexer` · V2
- [x] [2.2](one-piece/E4-compilateur/2.2-onepieceeffectsegmenter.md) — `OnePieceEffectSegmenter` · V2
- [x] [2.3](one-piece/E4-compilateur/2.3-onepieceselectorparser.md) — `OnePieceSelectorParser` · V2
- [x] [2.3.1](one-piece/E4-compilateur/2.3.1-le-parseur-de-selecteurs-apres-le-parseur-d-instructions.md) — Le parseur de sélecteurs après le parseur d'instructions · V2
- [x] [2.3.2](one-piece/E4-compilateur/2.3.2-le-parseur-de-selecteurs-sur-le-schema-1-2.md) — Le parseur de sélecteurs sur le schéma 1.2 · V2
- [x] [2.4](one-piece/E4-compilateur/2.4-onepieceinstructionparser.md) — `OnePieceInstructionParser` · V2
- [x] [2.4.1](one-piece/E4-compilateur/2.4.1-le-parseur-d-instructions-l-acteur-la-cause-la-zone.md) — Le parseur d'instructions : l'acteur, la cause, la zone objet · V2
- [x] [2.4.2](one-piece/E4-compilateur/2.4.2-le-parseur-d-instructions-l-alternative-et-les-valeurs-calculees.md) — Le parseur d'instructions : l'alternative et les valeurs calculées · V2
- [x] [2.4.3](one-piece/E4-compilateur/2.4.3-les-conditions-de-l-attaque-et-les-formes-longues-d-un-mot-clef.md) — Les conditions de l'attaque et les formes longues d'un mot-clef · V2
- [x] [2.5](one-piece/E4-compilateur/2.5-onepiececostparser.md) — `OnePieceCostParser` · V2
- [x] [3.1](one-piece/E4-compilateur/3.1-onepieceastassembler.md) — `OnePieceAstAssembler` · V3
- [x] [3.1.1](one-piece/E4-compilateur/3.1.1-l-assembleur-et-les-rapports-sur-le-schema-1-2.md) — L'assembleur et les rapports sur le schéma 1.2 · V3
- [x] [3.2](one-piece/E4-compilateur/3.2-onepieceastvalidator.md) — `OnePieceAstValidator` · V3
- [x] [4.1](one-piece/E4-compilateur/4.1-onepiece-ast-generate.md) — `onepiece:ast:generate` · V4
- [x] [4.2](one-piece/E4-compilateur/4.2-les-trois-rapports-du-compilateur.md) — Les trois rapports du compilateur · V4
- [x] [4.3](one-piece/E4-compilateur/4.3-le-fichier-de-couverture-suivi.md) — Le fichier de couverture suivi · V4
- [x] [4.3.1](one-piece/E4-compilateur/4.3.1-le-registre-par-carte.md) — Le registre par carte · V4
- [x] [4.3.2](one-piece/E4-compilateur/4.3.2-les-gardes-de-couverture-recompilent.md) — Les gardes de couverture recompilent · V4
- [x] [5.1](one-piece/E4-compilateur/5.1-op-01-le-set-temoin.md) — `OP-01`, le Set témoin · V5
- [x] [5.1.0](one-piece/E4-compilateur/5.1.0-op-01-rejoue-sur-le-schema-1-2.md) — `OP-01` rejoué sur le schéma 1.2 · V5
- [x] [5.1.1](one-piece/E4-compilateur/5.1.1-op-02.md) — `OP-02` · V5
- [x] [5.1.2](one-piece/E4-compilateur/5.1.2-les-cartes-des-quatre-decks.md) — Les cartes des quatre decks · V5
- [x] [5.1.3](one-piece/E4-compilateur/5.1.3-la-montee-1-7-et-les-dernieres-cartes-des-decks.md) — La montée 1.7 et les dernières cartes des decks · V5
- [x] [5.1.4](one-piece/E4-compilateur/5.1.4-les-quatre-dernieres-cartes-des-decks.md) — Les quatre dernières cartes des decks · V5
- [x] [5.1.5](one-piece/E4-compilateur/5.1.5-la-montee-1-8.md) — La montée 1.8 · V5
- [x] [5.1.6](one-piece/E4-compilateur/5.1.6-op-03.md) — `OP-03` · V5
- [x] [5.1.7](one-piece/E4-compilateur/5.1.7-op-04.md) — `OP-04` · V5
- [x] [5.1.8](one-piece/E4-compilateur/5.1.8-op-05.md) — `OP-05` · V5
- [x] [5.1.9](one-piece/E4-compilateur/5.1.9-op-06.md) — `OP-06` · V5
- [x] [5.1.10](one-piece/E4-compilateur/5.1.10-op-07.md) — `OP-07` · V5
- [x] [5.1.11](one-piece/E4-compilateur/5.1.11-op-08.md) — `OP-08` · V5
- [x] [5.1.12](one-piece/E4-compilateur/5.1.12-op-09.md) — `OP-09` · V5
- [x] [5.1.13](one-piece/E4-compilateur/5.1.13-op-10.md) — `OP-10` · V5
- [x] [5.1.14](one-piece/E4-compilateur/5.1.14-op-11.md) — `OP-11` · V5
- [x] [5.1.15](one-piece/E4-compilateur/5.1.15-op-12.md) — `OP-12` · V5
- [x] [5.1.16](one-piece/E4-compilateur/5.1.16-op-13.md) — `OP-13` · V5
- [x] [5.1.17](one-piece/E4-compilateur/5.1.17-op14-eb04.md) — `OP14-EB04` · V5
- [x] [5.1.18](one-piece/E4-compilateur/5.1.18-op15-eb04.md) — `OP15-EB04` · V5
- [x] [5.1.19](one-piece/E4-compilateur/5.1.19-op-16.md) — `OP-16` · V5
- [x] [5.1.20](one-piece/E4-compilateur/5.1.20-op-17.md) — `OP-17` · V5
- [x] [5.1.21](one-piece/E4-compilateur/5.1.21-op-18.md) — `OP-18` · V5
- [x] [5.1.22](one-piece/E4-compilateur/5.1.22-les-extensions-les-decks-de-demarrage-et-les-promos.md) — Les extensions, les decks de démarrage et les promos · V5
- [x] [5.1.23](one-piece/E4-compilateur/5.1.23-une-precision-imprimee-une-fois.md) — Une précision imprimée une fois · V5
- [x] [5.1.24](one-piece/E4-compilateur/5.1.24-la-montee-1-9-la-selection-les-valeurs-et-les-comptes.md) — La montée 1.9 : la sélection, les valeurs et les comptes · V5
- [x] [5.1.25](one-piece/E4-compilateur/5.1.25-la-montee-1-9-les-evenements-et-les-conditions.md) — La montée 1.9 : les événements et les conditions · V5
- [x] [5.1.26](one-piece/E4-compilateur/5.1.26-la-montee-1-9-les-instructions-et-les-remplacements.md) — La montée 1.9 : les instructions et les remplacements · V5
- [x] [5.1.26.1](one-piece/E4-compilateur/5.1.26.1-la-montee-1-9-les-sept-familles-restantes.md) — La montée 1.9 : les sept familles restantes · V5
- [x] [5.1.27](one-piece/E4-compilateur/5.1.27-les-formes-lisibles-sans-montee.md) — Les formes lisibles sans montée · V5
- [x] [5.1.28](one-piece/E4-compilateur/5.1.28-les-reponses-du-22-novembre.md) — Les réponses du 22 novembre : Zoro, Brook, la main posée au deck · V5
- [x] [5.1.29](one-piece/E4-compilateur/5.1.29-les-cartes-entrees-le-22-novembre.md) — Les cartes entrées le 22 novembre : zéro reste sans nom · V5
- [x] [5.1.30](one-piece/E4-compilateur/5.1.30-les-cartes-que-l-ast-retient-au-moteur.md) — Les cartes que l'AST retient au moteur · V5
- [x] [5.1.31](one-piece/E4-compilateur/5.1.31-la-montee-1-10.md) — La montée 1.10 : la zone alternative, le destinataire alternatif, la carte combattue, deux acteurs, les DON!! données à une carte · V5
- [x] [5.2](one-piece/E4-compilateur/5.2-onepiece-index-build.md) — `onepiece:index:build` · V5
- [x] [5.3](one-piece/E4-compilateur/5.3-la-documentation-du-pipeline.md) — La documentation du pipeline · V5
- [x] [5.4](one-piece/E4-compilateur/5.4-la-faq-officielle.md) — La FAQ officielle · V5

### One Piece — E5 : Moteur

- [x] [0.1](one-piece/E5-moteur/0.1-ce-que-les-quatre-decks-demandent.md) — Ce que les quatre decks demandent · V0
- [x] [1.1](one-piece/E5-moteur/1.1-le-vocabulaire-et-l-etat.md) — Le vocabulaire et l'état · V1
- [x] [1.2](one-piece/E5-moteur/1.2-le-fait-enregistre-et-le-tampon-de-paiement.md) — Le fait enregistré et le tampon de paiement · V1
- [x] [1.3](one-piece/E5-moteur/1.3-les-demandes-et-les-actions-legales.md) — Les demandes et les actions légales · V1
- [x] [1.4](one-piece/E5-moteur/1.4-le-contrat-d-etat-1-0-ce-qu-un-snapshot-porte.md) — Le contrat d'état 1.0 : ce qu'un snapshot One Piece porte · V1
- [x] [2.1](one-piece/E5-moteur/2.1-la-mise-en-place.md) — La mise en place · V2
- [x] [2.2](one-piece/E5-moteur/2.2-le-tour.md) — Le tour · V2
- [x] [2.3](one-piece/E5-moteur/2.3-jouer-une-carte-en-la-payant.md) — Jouer une carte en la payant · V2
- [x] [2.4](one-piece/E5-moteur/2.4-donner-des-don.md) — Donner des DON!! · V2
- [x] [2.5](one-piece/E5-moteur/2.5-le-combat-en-cinq-etapes.md) — Le combat en cinq étapes · V2
- [x] [2.6](one-piece/E5-moteur/2.6-le-traitement-des-regles-et-les-deux-defaites.md) — Le traitement des règles et les deux défaites · V2
- [x] [3.1](one-piece/E5-moteur/3.1-la-puissance-derivee-et-les-effets-en-cours.md) — La puissance dérivée et les effets en cours · V3
- [x] [3.1.1](one-piece/E5-moteur/3.1.1-le-tiret-vaut-zero.md) — Le tiret vaut zéro · V3
- [x] [3.2](one-piece/E5-moteur/3.2-l-executeur-d-effets.md) — L'exécuteur d'effets · V3
- [x] [3.3](one-piece/E5-moteur/3.3-les-mots-clefs-d-effet-des-decks.md) — Les mots-clefs d'effet des decks · V3
- [x] [3.4](one-piece/E5-moteur/3.4-les-couts-d-effet-et-l-activation.md) — Les coûts d'effet et l'activation · V3
- [x] [3.4.1](one-piece/E5-moteur/3.4.1-l-action-facultative-a-cout-don-x.md) — L'action facultative à coût `DON!! −X` · V3
- [x] [3.5](one-piece/E5-moteur/3.5-l-etape-de-contre.md) — L'étape de Contre · V3
- [x] [3.6](one-piece/E5-moteur/3.6-les-verbes-restants-des-decks.md) — Les verbes restants des decks · V3
- [x] [3.6.1](one-piece/E5-moteur/3.6.1-jouer-une-carte-par-un-effet.md) — Jouer une carte par un effet · V3
- [x] [3.6.2](one-piece/E5-moteur/3.6.2-les-couts-d-effet-restants.md) — Les coûts d'effet restants · V3
- [x] [3.6.3](one-piece/E5-moteur/3.6.3-activer-un-effet-et-chercher-dans-le-deck.md) — Activer un effet et chercher dans le deck · V3
- [x] [3.6.4](one-piece/E5-moteur/3.6.4-en-cas-de-ko-et-le-don-par-effet.md) — `[On K.O.]` et le don par effet · V3
- [x] [3.6.5](one-piece/E5-moteur/3.6.5-annuler-interdire-remplacer.md) — Annuler, interdire, remplacer · V3
- [x] [3.6.6](one-piece/E5-moteur/3.6.6-l-evenement-joue-par-un-effet-et-le-cout-de-son-main.md) — L'Événement joué par un effet et le coût de son `[Main]` · V3
- [x] [3.6.7](one-piece/E5-moteur/3.6.7-les-conditions-restantes.md) — Les conditions restantes · V3
- [x] [3.6.8](one-piece/E5-moteur/3.6.8-ce-que-l-ast-des-decks-a-demasque.md) — Ce que l'AST des decks a démasqué · V3
- [x] [3.6.9](one-piece/E5-moteur/3.6.9-le-nom-seul-sur-le-terrain-et-ce-que-la-seconde-tranche-de-l-ast-a-demasque.md) — Le nom seul sur le terrain et ce que la seconde tranche de l'AST a démasqué · V3
- [x] [3.6.10](one-piece/E5-moteur/3.6.10-l-effet-qui-peut-etre-active-et-les-permanents-hors-du-terrain.md) — L'effet qui « peut être activé » et les permanents hors du terrain · V3
- [x] [3.6.11](one-piece/E5-moteur/3.6.11-le-moteur-lit-le-schema-1-7.md) — Le moteur lit le schéma 1.7 · V3
- [x] [3.6.12](one-piece/E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md) — Le compte de noms et la clause en deux parties · V3
- [x] [3.6.13](one-piece/E5-moteur/3.6.13-un-effet-dont-le-si-est-faux-n-est-pas-propose.md) — Un effet dont le « si » est faux n'est pas proposé · V3
- [x] [3.6.14](one-piece/E5-moteur/3.6.14-le-cout-avant-le-si.md) — Le coût avant le « si » · V3
- [x] [3.6.15](one-piece/E5-moteur/3.6.15-le-moteur-lit-le-schema-1-8.md) — Le moteur lit le schéma 1.8 · V3
- [x] [3.6.16](one-piece/E5-moteur/3.6.16-les-reponses-du-22-novembre-couts-durees-fins.md) — Les réponses du 22 novembre : coûts, « si » faux, durées, défausse, double défaite · V3
- [x] [3.6.17](one-piece/E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md) — Les demandes d'ordre, et le combat de Zoro · V3
- [x] [3.6.18](one-piece/E5-moteur/3.6.18-le-corpus-entier-premier-lot-return-fin-de-tour-blocage.md) — Le corpus entier, premier lot : `return`, la fin de son tour, le blocage, l'attaque interdite sur une cible · V3
- [x] [3.6.19](one-piece/E5-moteur/3.6.19-le-corpus-entier-deuxieme-lot.md) — Le corpus entier, deuxième lot : l'acteur, l'anaphore sur `place`, la Vie comme coût, `includes`, la défausse du deck, `choose` · V3
- [x] [3.6.20](one-piece/E5-moteur/3.6.20-le-corpus-entier-troisieme-lot-permanents-et-protections.md) — Le corpus entier, troisième lot : les effets permanents et les protections · V3
- [x] [3.6.21](one-piece/E5-moteur/3.6.21-le-corpus-entier-quatrieme-lot.md) — Le corpus entier, quatrième lot : la Vie retournée, révéler du deck, activer un effet, les événements de fenêtre, « Choose a cost » · V3
- [x] [3.6.22](one-piece/E5-moteur/3.6.22-le-corpus-entier-cinquieme-lot.md) — Le corpus entier, cinquième lot : les événements « depuis », la Vie par un effet, les coûts restants, les DON!!, les filtres, les permanents non lus · V3
- [x] [3.6.23](one-piece/E5-moteur/3.6.23-le-corpus-entier-sixieme-lot.md) — Le corpus entier, sixième lot : les événements « depuis », les interdictions, les remplacements non exécutés, les fenêtres restantes, les valeurs fixées · V3
- [x] [3.6.24](one-piece/E5-moteur/3.6.24-le-corpus-entier-septieme-lot.md) — Le corpus entier, septième lot : ce que le sixième a laissé — les permanents non lus, les fenêtres restantes, les valeurs fixées, les sélecteurs, les remplacements · V3
- [x] [3.6.25](one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md) — Le corpus entier, huitième lot : les mécanismes qui manquent — mélanger, jouer plusieurs cartes, les fenêtres « devient épuisé », « quand tu actives », les DON!! à plusieurs · V3
- [x] [3.6.26](one-piece/E5-moteur/3.6.26-les-reponses-du-23-novembre.md) — Les réponses du 23 novembre : le K.O. d'un Lieu, « up to 1 » d'un remplacement, « in any order », l'Événement joué par un effet · V3
- [x] [3.6.27](one-piece/E5-moteur/3.6.27-l-origine-que-l-artefact-dit-deja.md) — L'origine que l'artefact dit déjà : `add` du terrain à la Vie, `this card`, l'interdiction sans origine · V3
- [x] [3.6.28](one-piece/E5-moteur/3.6.28-le-moteur-lit-le-schema-1-10.md) — Le moteur lit le schéma 1.10 : la zone alternative, le destinataire alternatif, la carte combattue, deux acteurs, les DON!! données à une carte · V3
- [x] [3.6.29](one-piece/E5-moteur/3.6.29-le-corpus-entier-neuvieme-lot.md) — Le corpus entier, neuvième lot : les plus grosses lignes du relevé, les coûts qui mettent K.O., les cartes rangées au deck adverse, changer la cible de l'attaque · V3
- [x] [4.1](one-piece/E5-moteur/4.1-onepiece-game-draft.md) — `onepiece:game:draft` · V4
- [x] [4.2](one-piece/E5-moteur/4.2-ce-qu-une-partie-n-a-pas-execute.md) — Ce qu'une partie n'a pas exécuté · V4
- [x] [4.3](one-piece/E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md) — Créer une partie : `GameSessionSetupInterface` · V4
- [x] [4.4](one-piece/E5-moteur/4.4-jouer-une-action-et-avancer.md) — Jouer une action et avancer : `GameSessionPlayInterface`, un snapshot par pas et par fait · V4
- [x] [4.5](one-piece/E5-moteur/4.5-la-projection-par-siege.md) — La projection par siège, et le compteur de hasard du CPU dans l'état · V4
- [x] [4.6](one-piece/E5-moteur/4.6-les-mouvements-d-un-pas-servis-a-cote-de-l-etat.md) — Les mouvements d'un pas, servis à côté de l'état · V4
- [x] [4.7](one-piece/E5-moteur/4.7-le-journal-leger-gabarits-et-lignes-servies.md) — Le journal léger : les gabarits, leurs deux langues, les lignes servies · V4
- [x] [4.8](one-piece/E5-moteur/4.8-le-debut-de-tour-ses-mouvements-et-ses-lignes.md) — Le début de tour : ses mouvements et ses lignes de journal · V4
- [x] [4.9](one-piece/E5-moteur/4.9-la-fin-de-la-phase-principale-et-la-fin-de-tour-ses-mouvements-et-sa-ligne.md) — La fin de la phase Principale et la fin de tour : ses mouvements et sa ligne de journal · V4
- [x] [4.10](one-piece/E5-moteur/4.10-donner-des-don-son-mouvement-et-sa-ligne.md) — Donner des DON!! : son mouvement et sa ligne de journal · V4
- [x] [4.11](one-piece/E5-moteur/4.11-le-tampon-de-paiement-d-un-humain.md) — Le tampon de paiement d'un humain : sa ligne en base, ses gestes, ce que la projection en sert · V4
- [x] [4.12](one-piece/E5-moteur/4.12-jouer-un-personnage-ses-mouvements-et-sa-ligne.md) — Jouer un Personnage : ses mouvements et sa ligne de journal · V4
- [x] [4.13](one-piece/E5-moteur/4.13-l-attaque-declaree-et-sa-cible-leurs-mouvements-et-leurs-lignes.md) — L'attaque déclarée et sa cible : leurs mouvements et leurs lignes de journal · V4
- [x] [4.13.1](one-piece/E5-moteur/4.13.1-les-cibles-d-un-attaquant-servies-avec-l-offre.md) — Les cibles d'un attaquant, servies avec l'offre · V4
- [x] [4.14](one-piece/E5-moteur/4.14-bloquer-et-ne-pas-bloquer-leurs-mouvements-et-leurs-lignes.md) — Bloquer et ne pas bloquer : leurs mouvements et leurs lignes de journal · V4
- [x] [4.15](one-piece/E5-moteur/4.15-contrer-avec-un-personnage-et-ne-pas-contrer-leurs-mouvements-et-leurs-lignes.md) — Contrer avec un Personnage et ne pas contrer : leurs mouvements et leurs lignes de journal · V4
- [x] [4.16](one-piece/E5-moteur/4.16-le-degat-et-la-fin-du-combat-leurs-mouvements-et-leurs-lignes.md) — Le dégât et la fin du combat : leurs mouvements et leurs lignes de journal · V4
- [x] [4.17](one-piece/E5-moteur/4.17-jouer-un-lieu-et-le-remplacer-ses-mouvements-et-sa-ligne-de-journal.md) — Jouer un Lieu et le remplacer : ses mouvements et sa ligne de journal · V4
- [x] [4.18](one-piece/E5-moteur/4.18-le-sixieme-personnage-sa-defausse-son-mouvement-et-sa-ligne-de-journal.md) — Le sixième Personnage : sa défausse, son mouvement et sa ligne de journal · V4
- [x] [4.19](one-piece/E5-moteur/4.19-l-effet-qui-s-ouvre-et-se-resout-sa-carte-sa-fenetre-son-issue.md) — L'effet qui s'ouvre et se résout : sa carte, sa fenêtre, son issue · V4
- [x] [4.20](one-piece/E5-moteur/4.20-les-cartes-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes-de-journal.md) — Les cartes déplacées par un effet : leurs mouvements et leurs lignes de journal · V4
- [x] [4.20.1](one-piece/E5-moteur/4.20.1-la-carte-revelee-par-une-recherche-se-montre.md) — La carte révélée par une recherche se montre · V4
- [x] [4.21](one-piece/E5-moteur/4.21-les-etats-et-les-valeurs-poses-par-un-effet-leurs-mouvements-et-leurs-lignes.md) — Les états et les valeurs posés par un effet : leurs mouvements et leurs lignes · V4
- [x] [4.21.1](one-piece/E5-moteur/4.21.1-la-ligne-d-une-valeur-posee-ecrit-sa-duree.md) — La ligne d'une valeur posée écrit sa durée · V4
- [x] [4.21.2](one-piece/E5-moteur/4.21.2-la-duree-ecrite-au-journal-est-celle-ou-l-effet-finit-lors-de-la-prochaine-phase-de-recharge.md) — La durée écrite au journal est celle où l'effet finit ; « lors de la prochaine phase de Recharge » · V4
- [x] [4.22](one-piece/E5-moteur/4.22-les-don-deplacees-par-un-effet-leurs-mouvements-et-leurs-lignes.md) — Les DON!! déplacées par un effet : leurs mouvements et leurs lignes · V4
- [x] [4.22.1](one-piece/E5-moteur/4.22.1-le-seuil-de-don-d-une-carte-servi-par-la-projection.md) — Le seuil de DON!! d'une carte, servi par la projection · V4
- [x] [4.23](one-piece/E5-moteur/4.23-les-demandes-d-effet-servies-ce-que-l-ecran-doit-pouvoir-dire-et-leurs-reponses.md) — Les demandes d'effet servies : ce que l'écran doit pouvoir dire, et leurs réponses · V4
- [x] [4.23.1](one-piece/E5-moteur/4.23.1-ce-que-la-demande-d-effet-sert-en-plus-elle-defausse-le-texte-de-chaque-option-la-destination-d-un-rangement.md) — Ce que la demande d'effet sert en plus : elle défausse, le texte de chaque option, la destination d'un rangement · V4
- [x] [4.23.2](one-piece/E5-moteur/4.23.2-regarder-garder-et-ranger-en-une-seule-demande.md) — Regarder, garder et ranger en une seule demande · V4
- [x] [4.24](one-piece/E5-moteur/4.24-le-cout-d-un-effet-paye-par-un-humain-et-l-activation-gestes-mouvements-ligne.md) — Le coût d'un effet payé par un humain, et l'activation : gestes, mouvements, ligne · V4
- [x] [4.24.1](one-piece/E5-moteur/4.24.1-le-cout-facultatif-sa-ligne-payee-ne-pas-payer-en-un-geste-le-cout-avant-l-effet-la-demande-qui-le-nomme.md) — Le coût facultatif : sa ligne payée, « ne pas payer » en un geste, le coût avant l'effet, la demande qui le nomme · V4
- [x] [4.25](one-piece/E5-moteur/4.25-jouer-un-evenement-contrer-par-un-evenement-leurs-mouvements-et-leurs-lignes.md) — Jouer un Événement, contrer par un Événement : leurs mouvements et leurs lignes · V4
- [x] [4.26](one-piece/E5-moteur/4.26-le-declenchement-double-attaque-et-exil-leurs-mouvements-et-leurs-lignes.md) — Le [Déclenchement], [Double attaque] et [Exil] : leurs mouvements et leurs lignes · V4
- [x] [4.27](one-piece/E5-moteur/4.27-les-remplacements-et-la-protection-qui-joue-leurs-mouvements-et-leurs-lignes.md) — Les remplacements et la protection qui joue : leurs mouvements et leurs lignes · V4
- [x] [4.27.1](one-piece/E5-moteur/4.27.1-le-remplacement-nomme-le-fait-remplace-prevent-porte-la-carte-qui-protege-le-ko-ecrit-apres-un-refus.md) — Le remplacement nomme le fait remplacé ; `prevent` porte la carte qui protège ; le K.O. écrit après un refus · V4
- [x] [4.28](one-piece/E5-moteur/4.28-la-fin-de-partie-et-la-concession-leurs-mouvements-et-leurs-lignes.md) — La fin de partie et la concession : leurs mouvements et leurs lignes · V4
- [x] [4.29](one-piece/E5-moteur/4.29-incliner-des-don-d-avance-le-tampon-sans-carte-en-paiement.md) — Incliner des DON!! d'avance : le tampon sans carte en paiement · V4
- [x] [4.30](one-piece/E5-moteur/4.30-le-tampon-de-paiement-au-contre-par-un-evenement.md) — Le tampon de paiement au contre par un Événement · V4
- [x] [4.31](one-piece/E5-moteur/4.31-la-carte-du-sixieme-personnage-servie-aux-deux-joueurs-des-son-paiement.md) — La carte du sixième Personnage, servie aux deux joueurs dès son paiement · V4
- [x] [4.32](one-piece/E5-moteur/4.32-le-combat-sans-blocage-ni-contre-offerts-servi-comme-les-autres.md) — Le combat sans blocage ni contre offerts, servi comme les autres · V4
- [x] [4.33](one-piece/E5-moteur/4.33-les-lignes-du-journal-reprises-le-degat-les-puissances-le-nom-des-cartes.md) — Les lignes du journal reprises : le dégât, les puissances, le nom des cartes · V4
- [x] [4.34](one-piece/E5-moteur/4.34-le-journal-par-pages.md) — Le journal par pages · V4
- [x] [4.35](one-piece/E5-moteur/4.35-la-concession-la-route-du-core-et-son-contrat.md) — La concession : la route du Core et son contrat · V4
- [x] [4.36](one-piece/E5-moteur/4.36-la-partie-nulle-apres-trois-tours-passes-par-chaque-joueur.md) — La partie nulle après trois tours passés par chaque joueur · V4
- [x] [4.36.1](one-piece/E5-moteur/4.36.1-une-action-qui-remet-le-compte-des-tours-passes-a-zero-une-reponse-a-un-effet-compte.md) — Une action qui remet le compte des tours passés à zéro ; une réponse à un effet compte · V4
- [x] [4.36.2](one-piece/E5-moteur/4.36.2-le-cpu-n-empeche-la-nulle-que-face-a-un-cpu-l-identifiant-reset-idle-turns-sans-le-compte.md) — Le CPU n'empêche la nulle que face à un CPU ; l'identifiant `reset_idle_turns` sans le compte · V4
- [x] [5.1](one-piece/E5-moteur/5.1-la-mesure-du-draft.md) — La mesure du Draft · V5
- [x] [5.2](one-piece/E5-moteur/5.2-la-mesure-de-cloture-aucun-rang-partial-aucune-ligne-sans-gabarit.md) — La mesure de clôture : aucun rang `partial`, aucune ligne sans gabarit · V5
- [x] [5.2.1](one-piece/E5-moteur/5.2.1-le-rang-impose-qui-ne-pose-que-la-demande-est-servi-par-une-liste-vide.md) — Le rang imposé qui ne pose que la demande est servi par une liste vide · V5
- [x] [5.2.2](one-piece/E5-moteur/5.2.2-l-etape-du-combat-franchie-le-mouvement-battle-step.md) — L'étape du combat franchie : le mouvement `battle_step` · V5
- [x] [5.2.3](one-piece/E5-moteur/5.2.3-la-fin-du-combat-et-le-degat-avec-l-effet-qui-s-y-resout.md) — La fin du combat et le dégât, avec l'effet qui s'y résout · V5
- [x] [5.2.3.1](one-piece/E5-moteur/5.2.3.1-la-ligne-de-la-comparaison-quand-un-effet-precede-le-clash.md) — La ligne de la comparaison quand un effet précède le `clash` · V5
- [x] [5.2.4](one-piece/E5-moteur/5.2.4-l-effet-d-un-evenement-applique-dans-le-rang-de-son-fait.md) — L'effet d'un Événement appliqué dans le rang de son fait · V5
- [x] [5.2.5](one-piece/E5-moteur/5.2.5-les-rangs-imposes-autour-d-un-remplacement.md) — Les rangs imposés autour d'un remplacement · V5
- [x] [5.2.6](one-piece/E5-moteur/5.2.6-le-rang-ou-s-applique-l-effet-d-un-declenchement-active.md) — Le rang où s'applique l'effet d'un `[Déclenchement]` activé · V5
- [x] [5.2.7](one-piece/E5-moteur/5.2.7-le-rang-final-ou-un-effet-se-clot-et-les-derniers-rangs-a-instruire.md) — Le rang final où un effet se clôt, et les derniers rangs à instruire · V5
- [x] [5.3](one-piece/E5-moteur/5.3-instruction-les-parties-humain-contre-cpu-qui-ne-finissent-pas.md) — Instruction : les parties humain contre CPU qui ne finissent pas · V5
- [x] [5.4](one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md) — Une partie sous une graine nulle : les tirages et les réponses déclarés · V5
- [x] [5.5](one-piece/E5-moteur/5.5-les-rangs-partial-des-parties-humain-contre-cpu.md) — Les rangs `partial` des parties humain contre CPU · V5
- [x] [5.6](one-piece/E5-moteur/5.6-la-declaration-d-une-partie-persistee-et-relue.md) — La déclaration d'une partie, persistée et relue · V5

### One Piece — E6 : Plateau

- [x] [4.1](one-piece/E6-plateau/4.1-creer-une-partie-one-piece-a-l-ecran.md) — Créer une partie One Piece à l'écran : le joueur, les deux decks, le siège CPU · V4
- [x] [4.2](one-piece/E6-plateau/4.2-le-demarrage-du-plateau.md) — Le démarrage du plateau : le design Ink Panel entre dans le dépôt, un état se rend zone par zone · V4
- [x] [4.2.1](one-piece/E6-plateau/4.2.1-le-plateau-en-deux-langues.md) — Le plateau en deux langues : anglais et français · V4
- [x] [4.3](one-piece/E6-plateau/4.3-la-mise-en-place-et-le-mulligan-a-l-ecran.md) — La mise en place et le mulligan à l'écran · V4
- [x] [4.4](one-piece/E6-plateau/4.4-la-vie-le-debut-de-partie-et-le-debut-de-tour-a-l-ecran.md) — La Vie, le début de partie et le début de tour à l'écran · V4
- [x] [4.5](one-piece/E6-plateau/4.5-finir-sa-phase-principale-et-la-fin-de-tour-a-l-ecran.md) — Finir sa phase Principale et la fin de tour à l'écran · V4
- [x] [4.6](one-piece/E6-plateau/4.6-donner-des-don-a-l-ecran.md) — Donner des DON!! à l'écran · V4
- [x] [4.6.1](one-piece/E6-plateau/4.6.1-le-glisser-deposer-branche-donner-des-don-au-glisser.md) — Le glisser-déposer branché : donner des DON!! au glisser · V4
- [x] [4.6.2](one-piece/E6-plateau/4.6.2-le-journal-qui-defile.md) — Le journal qui défile · V4
- [x] [4.7](one-piece/E6-plateau/4.7-jouer-un-personnage-a-l-ecran-et-le-tampon-de-paiement.md) — Jouer un Personnage à l'écran, et le tampon de paiement · V4
- [x] [4.8](one-piece/E6-plateau/4.8-etre-attaque-a-l-ecran-l-attaque-adverse-bloquer-contrer.md) — Être attaqué à l'écran : l'attaque adverse, bloquer, contrer · V4
- [x] [4.9](one-piece/E6-plateau/4.9-le-degat-le-ko-et-la-fin-du-combat-a-l-ecran.md) — Le dégât, le K.O. et la fin du combat à l'écran · V4
- [x] [4.10](one-piece/E6-plateau/4.10-attaquer-a-l-ecran-l-attaquant-la-cible-la-validation.md) — Attaquer à l'écran : l'attaquant, la cible, la validation · V4
- [x] [4.11](one-piece/E6-plateau/4.11-jouer-un-lieu-et-le-sixieme-personnage-a-l-ecran.md) — Jouer un Lieu et le sixième Personnage à l'écran · V4
- [x] [4.12](one-piece/E6-plateau/4.12-l-effet-joue-a-l-ecran-la-carte-qui-agit-en-jeu-son-issue.md) — L'effet joué à l'écran : la carte qui agit, « En jeu », son issue · V4
- [x] [4.12.1](one-piece/E6-plateau/4.12.1-le-texte-de-l-effet-au-panneau-en-jeu.md) — Le texte de l'effet au panneau « En jeu » · V4
- [x] [4.12.2](one-piece/E6-plateau/4.12.2-les-mots-clefs-du-texte-de-l-effet-en-pastilles.md) — Les mots-clefs du texte de l'effet, en pastilles · V4
- [x] [4.12.3](one-piece/E6-plateau/4.12.3-la-pastille-d-un-texte-annule-est-barree-le-seuil-de-don-s-ecrit-en-multiplication.md) — La pastille d'un texte annulé est barrée ; le seuil de DON!! s'écrit « ×N » · V4
- [x] [4.13](one-piece/E6-plateau/4.13-les-cartes-deplacees-par-un-effet-a-l-ecran.md) — Les cartes déplacées par un effet, à l'écran · V4
- [x] [4.13.1](one-piece/E6-plateau/4.13.1-la-carte-revelee-part-de-sa-zone-et-va-du-panneau-a-la-main.md) — La carte révélée part de sa zone et va du panneau à la main · V4
- [x] [4.14](one-piece/E6-plateau/4.14-les-valeurs-les-marques-et-les-durees-a-l-ecran.md) — Les valeurs, les marques et les durées, à l'écran · V4
- [x] [4.15](one-piece/E6-plateau/4.15-les-don-par-effet-a-l-ecran.md) — Les DON!! par effet, à l'écran · V4
- [x] [4.16](one-piece/E6-plateau/4.16-les-demandes-d-effet-a-l-ecran-cibler-ne-rien-choisir-oui-ou-non-choisir-une-option.md) — Les demandes d'effet à l'écran : cibler, ne rien choisir, oui ou non, choisir une option · V4
- [x] [4.16.1](one-piece/E6-plateau/4.16.1-la-fenetre-de-defausse-le-texte-de-l-option-a-son-bouton-la-destination-d-un-rangement-ecrite.md) — La fenêtre de défausse, le texte de l'option à son bouton, la destination d'un rangement écrite · V4
- [x] [4.17](one-piece/E6-plateau/4.17-la-fenetre-de-consultation-branchee-regarder-garder-ranger-defausser-ordonner-ses-effets.md) — La fenêtre de consultation branchée : regarder, garder, ranger, défausser, ordonner ses effets · V4
- [x] [4.17.2](one-piece/E6-plateau/4.17.2-une-candidate-que-l-ecran-ne-dessine-pas-est-posee-de-dos-et-designee.md) — Une candidate que l'écran ne dessine pas est posée de dos et désignée · V4
- [x] [4.18](one-piece/E6-plateau/4.18-activer-un-effet-et-payer-son-cout-a-l-ecran.md) — Activer un effet et payer son coût, à l'écran · V4
- [x] [4.18.1](one-piece/E6-plateau/4.18.1-activer-par-le-menu-de-la-carte-epuiser-ou-renvoyer-par-le-menu-de-la-don.md) — Activer par le menu de la carte ; épuiser ou renvoyer par le menu de la DON!! · V4
- [x] [4.18.2](one-piece/E6-plateau/4.18.2-le-cout-facultatif-a-l-ecran-pay-don-t-pay-et-le-refus-pendant-les-cartes-d-un-cout.md) — Le coût facultatif à l'écran : « Pay ①? », « Don't pay », et le refus pendant les cartes d'un coût · V4
- [x] [4.19](one-piece/E6-plateau/4.19-jouer-un-evenement-et-contrer-par-un-evenement-a-l-ecran.md) — Jouer un Événement et contrer par un Événement, à l'écran · V4
- [x] [4.20](one-piece/E6-plateau/4.20-le-declenchement-double-attaque-et-exil-a-l-ecran.md) — Le [Déclenchement], [Double attaque] et [Exil], à l'écran · V4
- [x] [4.21](one-piece/E6-plateau/4.21-les-remplacements-et-la-protection-qui-joue-a-l-ecran.md) — Les remplacements et la protection qui joue, à l'écran · V4
- [x] [4.22](one-piece/E6-plateau/4.22-la-fin-de-partie-et-conceder-a-l-ecran.md) — La fin de partie et concéder, à l'écran · V4
- [x] [4.23](one-piece/E6-plateau/4.23-consulter-une-pile-le-trash-et-sa-propre-vie.md) — Consulter une pile : le Trash, et sa propre Vie · V4
- [x] [4.24](one-piece/E6-plateau/4.24-passer-un-geste-sauter-a-la-fin-d-un-pas.md) — Passer un geste : sauter à la fin d'un pas · V4
- [x] [4.25](one-piece/E6-plateau/4.25-les-gestes-d-affichage-agrandir-une-carte-masquer-les-mains-ranger-sa-main-et-ses-personnages.md) — Les gestes d'affichage : agrandir une carte, masquer les mains, ranger sa main et ses Personnages · V4
- [x] [4.26](one-piece/E6-plateau/4.26-le-selecteur-de-langue-du-plateau.md) — Le sélecteur de langue du plateau · V4
- [x] [4.27](one-piece/E6-plateau/4.27-reprendre-la-partie-le-retour-arriere-a-l-ecran.md) — Reprendre la partie : le retour arrière à l'écran · V4
- [x] [4.28](one-piece/E6-plateau/4.28-les-touches-du-plateau-et-leur-liste.md) — Les touches du plateau et leur liste · V4
- [x] [4.29](one-piece/E6-plateau/4.29-incliner-ses-don-puis-jouer-a-l-ecran.md) — Incliner ses DON!! puis jouer, à l'écran · V4
- [x] [4.30](one-piece/E6-plateau/4.30-le-contre-au-double-clic-echap-refuse-le-contre-par-un-evenement.md) — Le contre au double clic, Échap refuse, le contre par un Événement · V4
- [x] [4.30.1](one-piece/E6-plateau/4.30.1-une-carte-porte-le-meme-nom-au-panneau-et-dans-le-journal.md) — Une carte porte le même nom au panneau et dans le journal · V4
- [x] [4.31](one-piece/E6-plateau/4.31-le-sixieme-personnage-au-panneau.md) — Le sixième Personnage au panneau · V4
- [x] [4.32](one-piece/E6-plateau/4.32-le-journal-charge-au-defilement.md) — Le journal chargé au défilement · V4
- [x] [4.32.1](one-piece/E6-plateau/4.32.1-le-journal-d-une-page-rechargee-reste-cale-en-bas-quand-la-police-arrive-apres.md) — Le journal d'une page rechargée reste calé en bas quand la police arrive après · V4
- [x] [4.33](one-piece/E6-plateau/4.33-le-detail-d-une-carte-au-panneau-en-jeu.md) — Le détail d'une carte au panneau « En jeu » · V4
- [x] [4.34](one-piece/E6-plateau/4.34-la-fenetre-du-mulligan-agrandie.md) — La fenêtre du mulligan agrandie · V4
- [x] [4.35](one-piece/E6-plateau/4.35-le-lien-games-de-la-barre-d-outils-en-bouton.md) — Le lien « Games » de la barre d'outils, en bouton · V4
- [x] [4.36](one-piece/E6-plateau/4.36-le-dos-des-cartes-sur-le-plateau.md) — Le dos des cartes sur le plateau · V4
- [x] [4.36.1](one-piece/E6-plateau/4.36.1-trois-reprises-le-dos-allege-la-carte-du-mulligan-bornee-l-icone-de-sortie.md) — Trois reprises : le dos allégé, la carte du mulligan bornée, l'icône de sortie · V4
- [x] [4.37](one-piece/E6-plateau/4.37-le-menu-contextuel-d-une-carte-et-son-detail-en-fenetre.md) — Le menu contextuel d'une carte, et son détail en fenêtre · V4
- [x] [4.37.1](one-piece/E6-plateau/4.37.1-la-fenetre-de-detail-la-carte-a-gauche-le-texte-a-droite-un-menu-sans-contour-le-retour-en-premier.md) — La fenêtre de détail : la carte à gauche, le texte à droite ; un menu sans contour ; le retour en premier · V4
- [x] [4.37.2](one-piece/E6-plateau/4.37.2-la-carte-de-la-fenetre-a-30-pour-cent-de-la-hauteur-le-texte-toujours-a-droite-le-menu-au-trait-fin.md) — La carte de la fenêtre à 30 % de la hauteur, le texte toujours à droite, le menu au trait fin · V4
- [x] [4.37.3](one-piece/E6-plateau/4.37.3-le-texte-de-la-fenetre-de-detail-suit-la-hauteur-de-l-ecran.md) — Le texte de la fenêtre de détail suit la hauteur de l'écran · V4
- [x] [4.37.4](one-piece/E6-plateau/4.37.4-la-fenetre-de-detail-grandit-de-moitie-son-en-tete-aussi.md) — La fenêtre de détail grandit de moitié, son en-tête aussi · V4
- [x] [4.37.5](one-piece/E6-plateau/4.37.5-les-espacements-de-la-fenetre-de-detail-suivent-l-unite-de-la-fenetre.md) — Les espacements de la fenêtre de détail suivent l'unité de la fenêtre · V4
- [x] [4.38](one-piece/E6-plateau/4.38-les-tours-passes-a-l-ecran-le-compte-le-bouton-qui-le-remet-a-zero-la-nulle.md) — Les tours passés à l'écran : le compte, le bouton qui le remet à zéro, la nulle · V4
- [x] [4.38.1](one-piece/E6-plateau/4.38.1-les-tours-passes-un-seul-avertissement-l-identifiant-nu-la-nulle-de-l-e2e-sur-un-plateau-monte.md) — Les tours passés : un seul avertissement, l'identifiant nu, la nulle de l'e2e sur un plateau monté · V4
- [x] [4.39](one-piece/E6-plateau/4.39-l-etape-du-combat-franchie-a-l-ecran-le-mouvement-battle-step.md) — L'étape du combat franchie, à l'écran : le mouvement `battle_step` · V4
- [x] [4.40](one-piece/E6-plateau/4.40-le-combat-et-son-effet-dans-un-meme-rang-a-l-ecran-la-bande-de-fin-l-effet-en-tete-d-un-rang-de-ko.md) — Le combat et son effet dans un même rang, à l'écran : la bande de Fin, l'effet en tête d'un rang de K.O. · V4
- [x] [4.41](one-piece/E6-plateau/4.41-les-rangs-de-remplacement-de-declenchement-et-de-fin-de-partie-a-l-ecran.md) — Les rangs de remplacement, de `[Déclenchement]` et de fin de partie, à l'écran · V4
- [x] [5.1](one-piece/E6-plateau/5.1-la-cloture-une-partie-entiere-jouee-a-l-ecran-les-lignes-de-la-liste-rattachees.md) — La clôture : une partie entière jouée à l'écran, les lignes de la liste rattachées · V5

### One Piece — E8 : Graphe d'interaction

- [x] [0.1](one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md) — Ce que le graphe d'interaction d'un deck One Piece demande · V0
- [x] [1.1](one-piece/E8-graphe-d-interaction/1.1-le-vocabulaire-des-clefs-d-interaction-one-piece.md) — Le vocabulaire des clefs d'interaction One Piece · V1
- [x] [2.1](one-piece/E8-graphe-d-interaction/2.1-onepieceinteractionindex.md) — `OnePieceInteractionIndex` · V2
- [x] [2.2](one-piece/E8-graphe-d-interaction/2.2-onepiece-interactions-report.md) — `onepiece:interactions:report` · V2
- [x] [2.3](one-piece/E8-graphe-d-interaction/2.3-onepiecedeckinteractions.md) — `OnePieceDeckInteractions` · V2
- [x] [3.1](one-piece/E8-graphe-d-interaction/3.1-le-service-du-graphe-d-interaction-one-piece.md) — Le service du graphe d'interaction One Piece · V3
- [x] [4.1](one-piece/E8-graphe-d-interaction/4.1-l-api-du-graphe-d-interaction-one-piece.md) — L'API du graphe d'interaction One Piece · V4
- [x] [5.1](one-piece/E8-graphe-d-interaction/5.1-les-onglets-du-tiroir-d-analyse-one-piece.md) — Les onglets du tiroir d'analyse du constructeur One Piece · V5
- [x] [5.2](one-piece/E8-graphe-d-interaction/5.2-l-onglet-interactions-du-tiroir-one-piece.md) — L'onglet « Interactions » du tiroir One Piece · V5
- [x] [5.3](one-piece/E8-graphe-d-interaction/5.3-les-limites-et-la-verification-du-graphe-one-piece.md) — Les limites et la vérification du graphe d'interaction One Piece · V5

### One Piece — E9 : Design de l'analyse

- [x] [0.1](one-piece/E9-design-de-l-analyse/0.1-ce-que-le-design-de-l-analyse-one-piece-demande.md) — Ce que le design de l'analyse One Piece demande · V0

## phase-3

| Étape | Objectif | Tasks | README |
|---|---|---|---|
| E0 | **0. Préalables** — le convertisseur riftbound.gg → format du dépôt et l'import des huit listes d'Utrecht (§9.4 ; ⚖️ champion choisi, ⚖️ `Resources/Decks/` ou dossier de test) ; les trois ADR de §11.2 et la réécriture au présent de `.agent/ai.md` et de `docs/PROJECT_GUIDELINES.md` §6-8 | 4/4 | [README](phase-3/E0-prealables/README.md) |
| E1 | **1. Étage information** — `PlayGame` / `AnalyseGame`, les cases, le service de croyance et ses trois familles génériques, la source de pioche et la politique déclarée d'actions (graine `null`, tests seulement), le test d'invariance, Utrecht-A et Utrecht-B en scénarios (§2, §3.1, §9) | 41/41 | [README](phase-3/E1-etage-information/README.md) |
| E2 | **2. Chaîne offline** — l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck suivi dans git, les versions de classification (§4, §5) | 34/34 | [README](phase-3/E2-chaine-offline/README.md) |
| E3 | **3. Évaluateur** — lectures par lieu (scission d'`on_board`), flux, termes de système, horloge du mode et paramètres du mode, phase ; portes et `D(S)` ; comparaison en cinq étages et tirage à graine (§6, §7). **Q17** se tranche ici, avant le test d'accord sur les bandes : les positions de référence au-delà d'Utrecht | 57/60 | [README](phase-3/E3-evaluateur/README.md) |
| E4 | **4. Plans** — portefeuille, réservations, liens et horizon, frein à l'oscillation, composition du tour (§3.3, §5) | 0/32 | [README](phase-3/E4-plans/README.md) |
| E5 | **5. Snapshot de l'IA et coach** — Projection conservée, modèle adverse, bluff en deux formes, gabarit de sortie et profil de qualité, revue, cas d'étude ; magasin des Plays et découverte ; mémoire du deck en dernier (§3, §8). **Q12** se tranche ici : durée de conservation du modèle d'un adversaire humain et données personnelles | 0/0 | [README](phase-3/E5-snapshot-et-coach/README.md) |

### Phase 3 — E0 : Préalables

- [x] [task-235](phase-3/E0-prealables/task-235-le-workflow-de-la-phase-3-etapes-index-genere-validation-a-la-main.md) — Le workflow de la phase 3 : des dossiers d'étape, un index généré, une validation à la main, le suivi dans le dépôt · V0
- [x] [task-236](phase-3/E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md) — Le convertisseur riftbound.gg → format du dépôt, et les huit listes d'Utrecht dans le corpus · V2
- [x] [task-238](phase-3/E0-prealables/task-238-les-tasks-dans-le-dossier-de-leur-etape.md) — Les tasks dans le dossier de leur étape : le déplacement, l'index qui le vérifie, les liens réécrits · V0
- [x] [task-239](phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md) — Les trois ADR de la guideline §11.2, et la doctrine écrite réécrite au présent · V0

### Phase 3 — E1 : Étage information

- [x] [0.1](phase-3/E1-etage-information/0.1-l-index-lit-la-numerotation-par-vague.md) — L'index des tasks lit la numérotation par vague · V0
- [x] [1.1](phase-3/E1-etage-information/1.1-term-l-enveloppe-de-resultat-core.md) — `Term`, l'enveloppe de résultat Core · V1
- [x] [1.2](phase-3/E1-etage-information/1.2-playgameinterface.md) — `PlayGameInterface`, le contrat du contexte de jeu · V1
- [x] [1.3](phase-3/E1-etage-information/1.3-analysegameinterface.md) — `AnalyseGameInterface`, le contrat du contexte d'analyse · V1
- [x] [1.4](phase-3/E1-etage-information/1.4-informationbox-et-informationlevel.md) — `InformationBox` et `InformationLevel`, le vocabulaire des cases et ses préréglages · V1
- [x] [1.5](phase-3/E1-etage-information/1.5-informationboxes-l-ensemble-valide.md) — `InformationBoxes`, l'ensemble coché validé · V1
- [x] [1.6](phase-3/E1-etage-information/1.6-playgamecontext.md) — `PlayGameContext`, avec `Knowledge` et `Projection` vides · V1
- [x] [1.7](phase-3/E1-etage-information/1.7-le-test-de-frontiere-rft-ia-001.md) — Le test de frontière RFT-IA-001 · V1
- [x] [1.8](phase-3/E1-etage-information/1.8-randomoperations-le-contrat-des-operations-aleatoires.md) — `RandomOperations`, le contrat des opérations aléatoires du moteur · V1
- [x] [1.9](phase-3/E1-etage-information/1.9-declaredanswers-les-reponses-declarees-nommees-par-leur-contenu.md) — `DeclaredAnswers`, les réponses déclarées d'un siège, nommées par leur contenu · V1
- [x] [1.10](phase-3/E1-etage-information/1.10-scenario-schema-json.md) — `Scenario.schema.json`, le format d'un scénario scripté · V1
- [x] [1.11](phase-3/E1-etage-information/1.11-scenario-l-objet-valeur.md) — `Scenario`, l'objet valeur d'un scénario lu · V1
- [x] [1.12](phase-3/E1-etage-information/1.12-knowledge-le-contenu-des-niveaux-1-et-2.md) — `Knowledge`, le contenu de la Connaissance aux niveaux 1 et 2 · V1
- [x] [1.13](phase-3/E1-etage-information/1.13-planhypothesis-et-les-trois-familles-generiques.md) — `PlanHypothesis` et `OpponentPlanFamily`, les trois familles génériques du plan adverse · V1
- [x] [1.14](phase-3/E1-etage-information/1.14-publichistory-l-historique-public-d-un-siege.md) — `PublicHistory`, l'historique public tel qu'un siège l'a vu · V1
- [x] [2.1](phase-3/E1-etage-information/2.1-playgameservice.md) — `PlayGameService`, le résolveur du contexte de jeu · V2
- [x] [2.2](phase-3/E1-etage-information/2.2-analysegameservice.md) — `AnalyseGameService`, le résolveur du contexte d'analyse · V2
- [x] [2.3](phase-3/E1-etage-information/2.3-seededrandomoperations.md) — `SeededRandomOperations`, le hasard d'aujourd'hui derrière le contrat · V2
- [x] [2.4](phase-3/E1-etage-information/2.4-declaredrandomoperations.md) — `DeclaredRandomOperations`, la source de pioche déclarée · V2
- [x] [2.5](phase-3/E1-etage-information/2.5-declareddiscretionarypolicy.md) — `DeclaredMainPhasePolicy`, la politique déclarée pour la Main Phase (411.1) · V2
- [x] [2.6](phase-3/E1-etage-information/2.6-declaredpaymentpolicy.md) — `DeclaredPaymentPolicy`, la politique déclarée pour le paiement (445) · V2
- [x] [2.7](phase-3/E1-etage-information/2.7-declaredreactionpolicy.md) — `DeclaredReactionPolicy`, la politique déclarée pour la Reaction (359.3.c) · V2
- [x] [2.8](phase-3/E1-etage-information/2.8-declaredshowdownpolicy.md) — `DeclaredShowdownPolicy`, la politique déclarée pour le Showdown · V2
- [x] [2.9](phase-3/E1-etage-information/2.9-declaredtargetpolicy.md) — `DeclaredTargetPolicy`, la politique déclarée pour le ciblage · V2
- [x] [2.10](phase-3/E1-etage-information/2.10-declaredchoicepolicy.md) — `DeclaredChoicePolicy`, la politique déclarée pour le choix (355, 423.1.a) · V2
- [x] [2.11](phase-3/E1-etage-information/2.11-declaredordertriggerspolicy.md) — `DeclaredOrderTriggersPolicy`, la politique déclarée pour l'ordre des déclenchées · V2
- [x] [2.12](phase-3/E1-etage-information/2.12-scenarioreader.md) — `ScenarioReader`, le lecteur qui valide un fichier de scénario · V2
- [x] [2.13](phase-3/E1-etage-information/2.13-seencardscounter.md) — `SeenCardsCounter`, le comptage des cartes adverses vues · V2
- [x] [2.14](phase-3/E1-etage-information/2.14-drawprobabilitycalculator.md) — `DrawProbabilityCalculator`, les probabilités de pioche par `Hypergeometric` · V2
- [x] [3.1](phase-3/E1-etage-information/3.1-playgamecontextfactory.md) — `PlayGameContextFactory`, le contexte d'un siège depuis un snapshot · V3
- [x] [3.2](phase-3/E1-etage-information/3.2-riftboundplaygame.md) — `RiftboundPlayGame`, l'implémentation du contrat de jeu · V3
- [x] [3.3](phase-3/E1-etage-information/3.3-analysegamecontext.md) — `AnalyseGameContext`, l'état complet et la vue de siège par composition · V3
- [x] [3.4](phase-3/E1-etage-information/3.4-riftboundanalysegame.md) — `RiftboundAnalyseGame`, l'implémentation du contrat d'analyse · V3
- [x] [3.5](phase-3/E1-etage-information/3.5-boardgame-delegue-ses-operations-aleatoires.md) — `Boardgame` et la mise en place délèguent leurs opérations aléatoires au contrat · V3
- [x] [3.6](phase-3/E1-etage-information/3.6-la-graine-nulle-refusee-hors-test.md) — La graine `null` : exigée déclarée, refusée hors test et sur le chemin de session · V3
- [x] [3.7](phase-3/E1-etage-information/3.7-publichistoryfactory.md) — `PublicHistoryFactory`, l'historique public d'un siège depuis une session · V3
- [x] [3.8](phase-3/E1-etage-information/3.8-beliefservice-extend-et-rebuild.md) — `BeliefService`, la Connaissance par `extend` et `rebuild`, et leur égalité · V3
- [x] [3.9](phase-3/E1-etage-information/3.9-playgamecontextfactory-porte-la-connaissance.md) — `PlayGameContextFactory` porte la Connaissance · V3
- [x] [3.10](phase-3/E1-etage-information/3.10-scenariorunner-verdict-et-explication.md) — `ScenarioRunner`, le coureur à deux niveaux : verdict et explication · V3
- [x] [5.1](phase-3/E1-etage-information/5.1-les-scenarios-joues-par-phpunit-et-le-premier-fichier.md) — Les scénarios joués par PHPUnit, et le premier fichier · V5
- [x] [5.2](phase-3/E1-etage-information/5.2-le-test-d-invariance.md) — Le test d'invariance : mêmes faits publics, mains cachées différentes, même décision · V5

### Phase 3 — E2 : Chaîne offline

- [x] [1.1](phase-3/E2-chaine-offline/1.1-les-enums-fermes-de-la-classification.md) — Les enums fermés de la classification : `EffectFamily`, `Cadence`, `Side`, `Speed` · V1
- [x] [1.2](phase-3/E2-chaine-offline/1.2-resourcesource.md) — `ResourceSource`, une source de ressources et ses cinq propriétés · V1
- [x] [1.3](phase-3/E2-chaine-offline/1.3-cardclassification.md) — `CardClassification`, ce que l'index général dit d'une carte seule · V1
- [x] [1.4](phase-3/E2-chaine-offline/1.4-classificationversion.md) — `ClassificationVersion`, ce qu'une décision enregistrera de la classification · V1
- [x] [1.5](phase-3/E2-chaine-offline/1.5-la-section-classification-de-l-index-general.md) — La section `classification` de l'index général : schéma 1.2 → 1.3 et son lecteur · V1
- [x] [1.6](phase-3/E2-chaine-offline/1.6-preconditionvariable.md) — `PreconditionVariable`, le vocabulaire fermé des préconditions d'un Play · V1
- [x] [1.6.1](phase-3/E2-chaine-offline/1.6.1-publicfacts-porte-le-tour-le-score-et-le-tenant-d-un-champ-de-bataille.md) — `PublicFacts` porte le tour, le score et le tenant de chaque champ de bataille · V1
- [x] [1.6.2](phase-3/E2-chaine-offline/1.6.2-preconditionvariable-lit-le-tour-le-score-et-les-champs-tenus.md) — `PreconditionVariable` lit le tour, le score et les champs de bataille tenus · V1
- [x] [1.7](phase-3/E2-chaine-offline/1.7-reservation.md) — `Reservation`, le vecteur d'une étape sur les dimensions du coût · V1
- [x] [1.8](phase-3/E2-chaine-offline/1.8-play-schema-json.md) — `Play.schema.json`, le schéma fermé d'un Play, et le README du magasin · V1
- [x] [1.9](phase-3/E2-chaine-offline/1.9-play-l-objet-valeur.md) — `Play` et ses parties, l'objet valeur d'un Play · V1
- [x] [1.10](phase-3/E2-chaine-offline/1.10-les-trois-plays-des-familles-de-08-6-4.md) — Les trois Plays des familles de `08-6-4`, écrits à la main · V1
- [x] [1.11](phase-3/E2-chaine-offline/1.11-playbook-schema-json-v2.md) — `Playbook.schema.json`, la v2 qui englobe la v1 · V1
- [x] [1.12](phase-3/E2-chaine-offline/1.12-deckplaybook-v2-les-objets-valeur.md) — `DeckPlaybook` v2 : `PlayReference` et `DeckValues` · V1
- [x] [1.13](phase-3/E2-chaine-offline/1.13-deckindex-schema-json.md) — `DeckIndex.schema.json`, ce qu'un index de deck porte · V1
- [x] [1.14](phase-3/E2-chaine-offline/1.14-deckindex-les-objets-valeur.md) — `DeckIndex`, `CardUsage`, `DeckIndexVersion`, l'index du deck en objets · V1
- [x] [2.1](phase-3/E2-chaine-offline/2.1-resourcesourcereader.md) — `ResourceSourceReader`, les sources de ressources d'une carte depuis son AST · V2
- [x] [2.2](phase-3/E2-chaine-offline/2.2-replaceablepowerreader.md) — `ReplaceablePowerReader`, la puissance remplaçable d'une carte · V2
- [x] [2.3](phase-3/E2-chaine-offline/2.3-cardclassifier.md) — `CardClassifier`, de l'AST et des dictionnaires à `CardClassification` · V2
- [x] [2.4](phase-3/E2-chaine-offline/2.4-playreader.md) — `PlayReader`, le lecteur qui valide un fichier de Play · V2
- [x] [2.5](phase-3/E2-chaine-offline/2.5-preconditionboxchecker.md) — `PreconditionBoxChecker`, une précondition contre des cases d'information · V2
- [x] [2.6](phase-3/E2-chaine-offline/2.6-deckplaybookloader-lit-la-v2.md) — `DeckPlaybookLoader` lit la v2, et toujours la v1 · V2
- [x] [2.7](phase-3/E2-chaine-offline/2.7-riftboundplaybookwriter-ecrit-la-v2.md) — `RiftboundPlaybookWriter` écrit la v2 avec ses aveux · V2
- [x] [2.8](phase-3/E2-chaine-offline/2.8-usagecompiler.md) — `UsageCompiler`, du Playbook et de la classification aux usages d'une carte · V2
- [x] [2.9](phase-3/E2-chaine-offline/2.9-deckindexreader.md) — `DeckIndexReader`, le lecteur d'un index de deck et sa fraîcheur · V2
- [x] [3.1](phase-3/E2-chaine-offline/3.1-interactionindexbuilder-elargi.md) — `InteractionIndexBuilder` élargi : la section `classification` et le schéma 1.3 · V3
- [x] [3.2](phase-3/E2-chaine-offline/3.2-playstore.md) — `PlayStore`, le magasin des Plays et ce qui sert en partie · V3
- [x] [3.3](phase-3/E2-chaine-offline/3.3-riftboundplaybookderiver-ecrit-la-v2.md) — `RiftboundPlaybookDeriver` écrit la v2 : références vides, données en aveux · V3
- [x] [3.4](phase-3/E2-chaine-offline/3.4-deckindexcompiler.md) — `DeckIndexCompiler`, du Playbook d'un deck à son `index.json` · V3
- [x] [4.1](phase-3/E2-chaine-offline/4.1-index-build-publie-la-classification.md) — `riftbound:index:build` publie la classification · V4
- [x] [4.2](phase-3/E2-chaine-offline/4.2-playbook-derive-ecrit-la-v2-des-34-listes.md) — `riftbound:playbook:derive` écrit la v2 pour les 34 listes · V4
- [x] [4.3](phase-3/E2-chaine-offline/4.3-deck-index-build.md) — `riftbound:deck-index:build` et les 34 index de deck suivis · V4
- [x] [5.1](phase-3/E2-chaine-offline/5.1-deck-index-check.md) — `make deck-index-check`, le garde qui recompile et rougit sur un diff · V5
- [x] [5.2](phase-3/E2-chaine-offline/5.2-la-mesure-de-cloture-de-e2.md) — La mesure de clôture de E2 · V5

### Phase 3 — E3 : Évaluateur

- [x] [1.1](phase-3/E3-evaluateur/1.1-publicfacts-porte-la-might-courante-et-l-etat-des-runes.md) — `PublicFacts` porte la Might courante de chaque unité et l'état prêt / épuisé des runes · V1
- [x] [1.1.1](phase-3/E3-evaluateur/1.1.1-un-jeton-en-base-est-une-unite-pour-les-faits-publics.md) — Un jeton en base est une unité pour les faits publics : `base_units` et `might` le comptent · V1
- [x] [1.2](phase-3/E3-evaluateur/1.2-les-lectures-par-lieu-statereading-scinde.md) — Les lectures par lieu : `StateReading` scindé et `BattlefieldReadings` · V1
- [x] [1.3](phase-3/E3-evaluateur/1.3-flow-flowclass-flowwindow.md) — `Flow`, `FlowClass` et `FlowWindow`, le vocabulaire d'un flux et de sa fenêtre · V1
- [x] [1.4](phase-3/E3-evaluateur/1.4-playgamecontext-porte-l-index-du-deck-et-la-classification.md) — `PlayGameContext` porte l'index du deck du siège et la classification · V1
- [x] [1.5](phase-3/E3-evaluateur/1.5-modeparameters.md) — `ModeParameters`, les paramètres du mode : Victory Score, champs, overtime · V1
- [x] [1.6](phase-3/E3-evaluateur/1.6-modeclock-l-horloge-dans-l-etat-contrat-1-107.md) — `ModeClock`, l'horloge dans l'état : contrat 1.106 → 1.107 · V1
- [x] [1.7](phase-3/E3-evaluateur/1.7-positionphase.md) — `PositionPhase` — early / mid / late / overtime, et ses quatre conditions nommées · V1
- [x] [1.8](phase-3/E3-evaluateur/1.8-evaluationterm-et-evaluatorversion.md) — `EvaluationTerm`, le vocabulaire fermé des termes, et `EvaluatorVersion` · V1
- [x] [1.9](phase-3/E3-evaluateur/1.9-pertinenceband-et-l-echelle-0-10-provisoire.md) — `PertinenceBand` et l'échelle 0-10 provisoire ; `θ` comme frontière de bande · V1
- [x] [1.10](phase-3/E3-evaluateur/1.10-preconditionvariable-les-derivees-de-e3-et-play-schema-v2.md) — `PreconditionVariable` : les dérivées de E3 par insertion, `Play.schema.json` 1 → 2 · V1
- [x] [1.11](phase-3/E3-evaluateur/1.11-option-et-optiongroup.md) — `Option` et `OptionGroup`, la clef de regroupement d'une action · V1
- [x] [1.12](phase-3/E3-evaluateur/1.12-gate-et-gateresult.md) — `Gate` et `GateResult`, les quatre portes et leurs réponses · V1
- [x] [1.13](phase-3/E3-evaluateur/1.13-decisionspace.md) — `DecisionSpace`, `D(S)` : les options au-dessus de `θ`, `|D|`, critique et forcé · V1
- [x] [1.14](phase-3/E3-evaluateur/1.14-linecostvector-et-linecostdimension.md) — `LineCostVector` et `LineCostDimension`, les six dimensions du coût d'une ligne · V1
- [x] [1.15](phase-3/E3-evaluateur/1.15-comparisonstage-et-comparisontrace.md) — `ComparisonStage` (cinq étages, recours) et `ComparisonTrace`, ce que la décision consigne · V1
- [x] [1.16](phase-3/E3-evaluateur/1.16-chainview.md) — `ChainView`, ce que la politique de la chaîne lit · V1
- [x] [1.17](phase-3/E3-evaluateur/1.17-decisionversions.md) — `DecisionVersions`, ce que §10 enregistre dans `detail` · V1
- [x] [1.18](phase-3/E3-evaluateur/1.18-scenario-schema-json-v2-from-state-et-bande-de-reference.md) — `Scenario.schema.json` 1 → 2 : la position `from_state`, la bande de référence, l'horloge déclarée · V1
- [x] [2.1](phase-3/E3-evaluateur/2.1-stockreader.md) — `StockReader`, de `PublicFacts` aux stocks en différence moi moins lui, par lieu · V2
- [x] [2.2](phase-3/E3-evaluateur/2.2-flowreader.md) — `FlowReader`, deux pas de `PublicHistory` et une fenêtre → les classes de flux · V2
- [x] [2.3](phase-3/E3-evaluateur/2.3-expectedincomereader.md) — `ExpectedIncomeReader`, 2 + ramp visible, depuis les `ResourceSource` des permanents publics · V2
- [x] [2.4](phase-3/E3-evaluateur/2.4-pointtemporeader.md) — `PointTempoReader` — `N(s)`, `PT`, et l'écart en overtime · V2
- [x] [2.5](phase-3/E3-evaluateur/2.5-positionphasereader.md) — `PositionPhaseReader`, la phase depuis `N(s)`, le revenu contre les tours clés et l'horloge · V2
- [x] [2.6](phase-3/E3-evaluateur/2.6-rebuilddelayreader.md) — `RebuildDelayReader`, le retard de reconstruction adverse en classes 0 / 1 / 2 et plus · V2
- [x] [2.7](phase-3/E3-evaluateur/2.7-inevitabilityreader.md) — `InevitabilityReader`, la classe depuis les indices publics, sans simuler · V2
- [x] [2.8](phase-3/E3-evaluateur/2.8-handqualityreader-et-servedplaysstate.md) — `HandQualityReader` et `ServedPlaysState` — qualité de main, carte active / latente / morte · V2
- [x] [2.9](phase-3/E3-evaluateur/2.9-rangewidthreader.md) — `RangeWidthReader`, la largeur de plage depuis les hypothèses de plans de la Connaissance · V2
- [x] [2.10](phase-3/E3-evaluateur/2.10-stateevaluator.md) — `StateEvaluator`, la composition des lecteurs en `array<string, Term>` · V2
- [x] [2.11](phase-3/E3-evaluateur/2.11-optionpertinence.md) — `OptionPertinence`, le niveau 0-10 d'une option depuis les termes de son état d'arrivée · V2
- [x] [2.12](phase-3/E3-evaluateur/2.12-optiongrouper.md) — `OptionGrouper`, de `A(S)` aux options en trois niveaux, le groupe non classé compté · V2
- [x] [2.12.1](phase-3/E3-evaluateur/2.12.1-la-chaine-ne-decide-jamais-un-geste-de-rune.md) — La chaîne ne décide jamais un geste de rune : `add` et `undo` sortent de `A(S)`, écartés et dits · V2
- [x] [2.13](phase-3/E3-evaluateur/2.13-responseaudit.md) — `ResponseAudit`, la porte 4 sur les ressources publiques adverses, incertain par la classification · V2
- [x] [2.14](phase-3/E3-evaluateur/2.14-decisionspacebuilder.md) — `DecisionSpaceBuilder`, `D(S)` depuis les pertinences et `θ` ; `D(S) = A(S)` dit quand `θ` est un aveu · V2
- [x] [2.15](phase-3/E3-evaluateur/2.15-dominance.md) — `Dominance`, l'étage 1 sur (gain, vecteur de coût), puis les classes d'importance quand elles sont mesurées · V2
- [x] [2.15.1](phase-3/E3-evaluateur/2.15.1-une-dimension-non-lue-des-deux-cotes-ne-rend-pas-la-paire-incomparable.md) — Une dimension de coût non lue des deux côtés ne rend pas la paire incomparable : l'étage 1 compare enfin · V2
- [x] [2.16](phase-3/E3-evaluateur/2.16-linecomparator.md) — `LineComparator`, les cinq étages puis le recours, chacun muet avant le précédent, et la trace · V2
- [x] [2.17](phase-3/E3-evaluateur/2.17-decisiondraw.md) — `DecisionDraw`, le tirage à graine sous `decision_tiebreak:{n}` ; première option sans graine · V2
- [x] [2.18](phase-3/E3-evaluateur/2.18-chainmainphasepolicy.md) — `ChainMainPhasePolicy`, la politique pure qui lit `ChainView` et rend l'identifiant et la trace · V2
- [x] [2.19](phase-3/E3-evaluateur/2.19-agreementreport.md) — `AgreementReport`, deux lectures de bandes sur les mêmes positions → les écarts de plus d'un point · V2
- [x] [3.1](phase-3/E3-evaluateur/3.1-la-projection-masquee-sert-la-might-courante-et-l-etat-des-runes.md) — La projection masquée sert déjà la Might courante et l'état des runes : le prouver, et la carte cachée · V3
- [x] [3.2](phase-3/E3-evaluateur/3.2-playgamecontextfactory-porte-l-index-au-niveau-des-cases-du-siege.md) — `PlayGameContextFactory` porte l'index du deck compilé au niveau des cases du siège et la classification · V3
- [x] [3.3](phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md) — L'horloge dans le moteur : le temps atteint déclaré, le compte des tours supplémentaires, la fin 408.2.b · V3
- [x] [3.4](phase-3/E3-evaluateur/3.4-riftboundplaygame-terms-rend-les-termes-de-stateevaluator.md) — `RiftboundPlayGame::terms()` rend les termes de `StateEvaluator` ; le test « exactement un terme » réécrit · V3
- [x] [3.5](phase-3/E3-evaluateur/3.5-terminalsweep.md) — `TerminalSweep`, les portes 1 et 2 sur des copies, bornées par le but et le budget du tour · V3
- [x] [3.5.1](phase-3/E3-evaluateur/3.5.1-le-balayage-deduplique-ses-etats-et-porte-un-budget-de-copies.md) — Le balayage déduplique ses états, restreint son but, et porte un budget de copies par décision, dit dans la trace · V3
- [x] [3.5.2](phase-3/E3-evaluateur/3.5.2-la-porte-1-restreint-son-but-au-lieu-qui-peut-scorer.md) — La porte 1 restreint son but au lieu qui peut scorer, comme la porte 2 · V3
- [x] [3.6](phase-3/E3-evaluateur/3.6-chainviewfactory.md) — `ChainViewFactory`, l'arbitre joue chaque option sur une copie et construit `ChainView` · V3
- [x] [3.6.1](phase-3/E3-evaluateur/3.6.1-le-vecteur-de-l-etage-4-ne-melange-pas-la-might-de-l-action-et-celle-du-plateau.md) — Le vecteur de l'étage 4 ne mélange pas la Might de l'action et celle du plateau · V3
- [x] [3.7](phase-3/E3-evaluateur/3.7-le-resolveur-resout-chain-profil-detail-porte-la-trace-et-les-versions.md) — `RiftboundSeatPolicyResolver` résout `chain:{profil}` ; `detail` porte la trace et `DecisionVersions` ; le repli nommé · V3
- [x] [3.7.1](phase-3/E3-evaluateur/3.7.1-un-tap-de-paiement-ne-reconstruit-pas-la-vue.md) — Un tap de paiement ne reconstruit pas la vue : la décision engagée se lit dans le journal · V3
- [x] [4.1](phase-3/E3-evaluateur/4.1-game-measure-chain-uniform-contre-deck-plan-publie-sans-verdict.md) — `riftbound:game:measure --behaviour1=chain:uniform` sur les deux paires contre `deck_plan`, publié sans verdict · V4
- [x] [4.1.1](phase-3/E3-evaluateur/4.1.1-la-lecture-du-cout-en-energie-passe-le-montant-ecrit-d-un-repeat.md) — La lecture du coût en énergie passe le montant écrit d'un `[Repeat]` ; le sens 2 de la mesure rejoué · V4
- [x] [4.2](phase-3/E3-evaluateur/4.2-riftbound-scenario-freeze.md) — `riftbound:scenario:freeze`, d'un snapshot d'une session à une position `from_state` suivie · V4
- [x] [4.3](phase-3/E3-evaluateur/4.3-riftbound-scenario-agreement.md) — `riftbound:scenario:agreement`, le rapport d'accord sur les positions de référence · V4
- [x] [5.1](phase-3/E3-evaluateur/5.1-les-trois-scenarios-de-10-8-3.md) — Les trois scénarios de `10-8-3`, à la main, verts aux deux niveaux · V5
- [x] [5.2](phase-3/E3-evaluateur/5.2-charm-sous-deux-decks.md) — *Charm* sous deux decks — fixtures de decks, de Playbooks v2 et d'index ; deux options pour une action · V5
- [ ] [5.3](phase-3/E3-evaluateur/5.3-une-position-porte-1-ouverte-et-sa-variante-degradee.md) — Une position « porte 1 ouverte » et sa variante dégradée — le balayage trouve, puis ne trouve plus · V5
- [ ] [5.4](phase-3/E3-evaluateur/5.4-les-positions-de-reference-de-raulnet-q17-et-le-rapport-d-accord.md) — Les positions de référence de Raulnet (Q17) : gelées, classées, relues ; le rapport d'accord publié · V5
- [ ] [5.5](phase-3/E3-evaluateur/5.5-la-mesure-de-cloture-de-e3.md) — La mesure de clôture de E3 (A → F, avant/après), la chaîne mesurée, et le `js-e2e-full` de fin d'étape · V5

### Phase 3 — E4 : Plans

- [ ] [1.1](phase-3/E4-plans/1.1-planviability-les-quatre-classes-d-un-plan-et-leurs-conditions-nommees.md) — `PlanViability`, les quatre classes d'un plan et leurs conditions nommées · V1
- [ ] [1.2](phase-3/E4-plans/1.2-playprogressstatus-et-playprogress-un-play-en-cours-son-etape-son-statut-et-sa-condition-d.md) — `PlayProgressStatus` et `PlayProgress`, un Play en cours, son étape, son statut et sa condition de reprise · V1
- [ ] [1.3](phase-3/E4-plans/1.3-planrigidity-les-trois-classes-de-rigidite-d-un-deck-lues-du-playbook-ou-avouees.md) — `PlanRigidity`, les trois classes de rigidité d'un deck, lues du Playbook ou avouées · V1
- [ ] [1.4](phase-3/E4-plans/1.4-pressureclass-les-quatre-classes-de-07-5-2-et-le-terme-pressure-rendu-sur-cette-echelle.md) — `PressureClass`, les quatre classes de `07-5-2`, et le terme `pressure` rendu sur cette échelle · V1
- [ ] [1.5](phase-3/E4-plans/1.5-switchcause-la-cause-evenement-nommee-d-une-bascule-de-plan-un-vocabulaire-ferme.md) — `SwitchCause`, la cause-événement nommée d'une bascule de plan, un vocabulaire fermé · V1
- [ ] [1.6](phase-3/E4-plans/1.6-planinprogress-et-portfolio-un-plan-avec-son-role-sa-viabilite-et-ses-plays-en-cours-la-li.md) — `PlanInProgress` et `Portfolio`, un plan avec son rôle, sa viabilité et ses Plays en cours ; la liste ordonnée · V1
- [ ] [1.7](phase-3/E4-plans/1.7-affordabilityclass-et-budget-le-vecteur-b-s-sur-les-quatre-dimensions-de-reservation.md) — `AffordabilityClass` et `Budget`, le vecteur `B(S)` sur les quatre dimensions de `Reservation` · V1
- [ ] [1.8](phase-3/E4-plans/1.8-playlinks-les-exclusions-et-habilitations-lues-du-play-et-resolues-contre-le-magasin.md) — `PlayLinks`, les exclusions et habilitations lues du Play et résolues contre le magasin · V1
- [ ] [1.9](phase-3/E4-plans/1.9-portfolioversions-ce-que-detail-versions-gagne-la-version-du-portefeuille-et-du-deriveur-d.md) — `PortfolioVersions`, ce que `detail.versions` gagne : la version du portefeuille et du dériveur de prior · V1
- [ ] [2.1](phase-3/E4-plans/2.1-reservationledger-le-budget-b-s-depuis-les-etapes-a-venir-du-play-actif-et-les-plans-viabl.md) — `ReservationLedger`, le budget `B(S)` depuis les étapes à venir du Play actif et les plans viables · V2
- [ ] [2.2](phase-3/E4-plans/2.2-affordabilityreader-le-vecteur-de-cout-d-une-option-rapporte-au-budget-dimension-par-dimen.md) — `AffordabilityReader`, le vecteur de coût d'une option rapporté au budget, dimension par dimension · V2
- [ ] [2.3](phase-3/E4-plans/2.3-planhorizonreader-un-play-dont-l-horizon-ne-tient-pas-dans-l-horloge-est-caduc.md) — `PlanHorizonReader`, un Play dont l'horizon ne tient pas dans l'horloge est caduc · V2
- [ ] [2.4](phase-3/E4-plans/2.4-preconditionrevalidator-les-preconditions-de-l-etape-courante-revalidees-a-chaque-evenemen.md) — `PreconditionRevalidator`, les préconditions de l'étape courante revalidées à chaque événement et à la reprise · V2
- [ ] [2.5](phase-3/E4-plans/2.5-portfolioprior-l-etat-initial-du-portefeuille-depuis-planprior-du-playbook-et-la-main-gard.md) — `PortfolioPrior`, l'état initial du portefeuille depuis `planPrior` du Playbook et la main gardée · V2
- [ ] [2.6](phase-3/E4-plans/2.6-portfoliorebuilder-l-etat-courant-du-portefeuille-rebati-depuis-l-historique-public-et-le.md) — `PortfolioRebuilder`, l'état courant du portefeuille rebâti depuis l'historique public et le journal du siège · V2
- [ ] [2.7](phase-3/E4-plans/2.7-portfoliostate-implements-planstate-le-portefeuille-a-la-place-de-servedplaysstate-par-ins.md) — `PortfolioState implements PlanState`, le portefeuille à la place de `ServedPlaysState`, par insertion · V2
- [ ] [2.8](phase-3/E4-plans/2.8-switchguard-la-bascule-de-plan-cause-exigee-classe-haute-franchie-retour-a-la-classe-basse.md) — `SwitchGuard`, la bascule de plan : cause exigée, classe haute franchie, retour à la classe basse et reprise revalidée · V2
- [ ] [2.9](phase-3/E4-plans/2.9-turncomposer-la-composition-du-tour-dans-l-ordre-des-plans-viables.md) — `TurnComposer`, la composition du tour dans l'ordre des plans viables · V2
- [ ] [2.10](phase-3/E4-plans/2.10-portfolioreading-la-lecture-7-3-derouler-promouvoir-temporiser-critique.md) — `PortfolioReading`, la lecture §7.3 : dérouler, promouvoir, temporiser, critique · V2
- [ ] [2.11](phase-3/E4-plans/2.11-alignmentstage-etendu-il-compte-les-plays-qu-une-option-sert-dans-la-composition.md) — `AlignmentStage` étendu : il compte les Plays qu'une option sert dans la composition · V2
- [ ] [3.1](phase-3/E4-plans/3.1-portfoliofactory-cote-arbitre-le-portefeuille-d-une-decision-et-chainview-qui-le-porte.md) — `PortfolioFactory` côté arbitre : le portefeuille d'une décision, et `ChainView` qui le porte · V3
- [ ] [3.2](phase-3/E4-plans/3.2-chainmainphasepolicy-lit-le-portefeuille-la-lecture-7-3-dans-la-decision-le-repli-critique.md) — `ChainMainPhasePolicy` lit le portefeuille : la lecture §7.3 dans la décision, le repli critique nommé, `detail.portfolio` · V3
- [ ] [3.3](phase-3/E4-plans/3.3-le-frein-dans-la-politique-une-bascule-de-plan-passe-par-switchguard-une-refusee-garde-le.md) — Le frein dans la politique : une bascule de plan passe par `SwitchGuard`, une refusée garde le plan et le dit · V3
- [ ] [3.4](phase-3/E4-plans/3.4-les-trois-plays-communs-valides-raulnet-relit-early-pressure-first-entrant-punish-score-le.md) — Les trois Plays communs validés : Raulnet relit `early-pressure`, `first-entrant-punish`, `score-lead-hold-retake` · V3
- [ ] [3.5](phase-3/E4-plans/3.5-le-deriveur-ecrit-planprior-les-roles-des-plays-communs-par-deck-derives-de-la-ligne-de-ba.md) — Le dériveur écrit `planPrior` : les rôles des Plays communs par deck, dérivés de la ligne de base de corpus · V3
- [ ] [4.1](phase-3/E4-plans/4.1-les-34-playbooks-reecrits-avec-plays-et-planprior-les-34-index-recompiles-le-deck-index-ch.md) — Les 34 Playbooks réécrits avec `plays` et `planPrior` ; les 34 index recompilés, le `deck-index-check` qui bouge, dit · V4
- [ ] [4.2](phase-3/E4-plans/4.2-game-measure-imprime-la-lecture-du-portefeuille-bascules-detours-compositions-lectures-cri.md) — `game:measure` imprime la lecture du portefeuille : bascules, détours, compositions, lectures critiques · V4
- [ ] [4.3](phase-3/E4-plans/4.3-riftbound-scenario-freeze-et-scenario-agreement-portent-le-portefeuille-un-scenario-v2-acc.md) — `riftbound:scenario:freeze` et `scenario:agreement` portent le portefeuille ; un scénario v2 accepte un `portfolio` déclaré · V4
- [ ] [5.1](phase-3/E4-plans/5.1-un-triplet-de-scenarios-par-famille-la-meme-position-avec-la-reponse-propre-genee-punitive.md) — Un triplet de scénarios par famille : la même position avec la réponse propre, gênée, punitive · V5
- [ ] [5.2](phase-3/E4-plans/5.2-le-detour-et-l-oscillation-en-scenarios-bascule-avec-cause-acceptee-sans-cause-refusee-ret.md) — Le détour et l'oscillation en scénarios : bascule avec cause acceptée, sans cause refusée, retour trop tôt refusé, détour complet · V5
- [ ] [5.3](phase-3/E4-plans/5.3-la-composition-a-deux-plays-en-scenario-deux-qui-tiennent-dans-le-budget-deux-qui-s-exclue.md) — La composition à deux Plays en scénario : deux qui tiennent dans le budget, deux qui s'excluent, une habilitation · V5
- [ ] [5.4](phase-3/E4-plans/5.4-la-mesure-de-cloture-de-e4-a-f-avant-apres-la-ligne-chain-uniform-avec-portefeuille-et-le.md) — La mesure de clôture de E4 (A → F, avant/après), la ligne `chain:uniform` avec portefeuille, et le `js-e2e-full` de fin d'étape · V5

### Phase 3 — E5 : Snapshot de l'IA et coach

*Aucune task cadrée.*

---

**239 tasks sans en-tête** — celles d'avant la forme, comptées sans être listées ([ADR 0160](../adr/0160-le-decoupage-d-une-feature-suit-etape-task-tranche.md), ⚖️ n°2).
