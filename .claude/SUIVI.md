# Suivi — l'état courant, et le journal des sessions

Tenu par Fable, à chaque merge ; une page, jamais un historique. Le découpage est dans
[`DECOUPAGE.md`](DECOUPAGE.md), l'avancement par étape dans [`docs/tasks/INDEX.md`](../docs/tasks/INDEX.md) (généré),
le suivi des plans 24 → 34 dans [`docs/tasks/journal-plans-24-a-34.md`](../docs/tasks/journal-plans-24-a-34.md) (clos).
Aucun `CLAUDE.md` n'importe ce fichier.

## État courant

| | |
|---|---|
| Chantier | `phase-3` |
| Étape | E0 — Préalables **fermée** (phase-3, 4/4) · E1 — étage information (phase-3, découpage **validé** A → D, ADR 0166, Utrecht en pause) · ecrans/E1 — vues paginées (1/1) |
| Task en cours | **E1/3.3** (`AnalyseGameContext`, l'état complet et la vue de siège par composition) — lancée au merge de la 3.2 ; E1 : 41 tasks (`0.1` → `5.2`), 31 livrées (0.1, 1.1 → 1.14, 2.1 → 2.14, 3.1, 3.2), tous les ⚖️ tranchés, Raulnet a autorisé l'enchaînement complet ; e2e à la fermeture de l'étape seulement |
| Dernier ADR | [0167](../docs/adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md) |
| Dernier commit `main` | `757810be` (E1/3.2, `RiftboundPlayGame`) |
| `make test` du dernier merge | 4 672 tests, 73 542 assertions, OK (3 notices préexistantes) — `main` après la 237 et la 239 ; `js-e2e` court 97/98 : `session-drag` « les marques retombent » rouge deux fois de suite (le tap clavier d'une rune ne s'applique pas), aucun fichier front touché depuis le dernier vert — à instruire avec le rouge intermittent de `GameSessionControllerTest` |

## Journal

Une entrée par session, datée, dix lignes au plus, la plus récente en haut.

### 2026-11-08 — la 2.14 reprise et livrée, la V2 fermée, la 3.1 lancée

- Session précédente coupée après le commit du code de la 2.14 (`882fa30d`) : fiche vide, mesures non jouées. L'agent relancé dans le même worktree a tout rejoué et commité la fiche (`2aa04c81`).
- **2.14 livrée** (`2aa04c81`, ff) : `DrawProbabilityCalculator` (`forSeat()` sur un relevé carte → copies sorties, `forOpponent()` sur le `SeenCards` adverse ; Champion choisi mis de côté 103.3.a.1 ; trois refus nommés dont « plus de copies sorties que déclarées »), 12 tests, engine 3 883 → 3 895, suites-check 4 929 → 4 941, `game:measure` Lux/Garen identique (427 s, `-d memory_limit=2G`). Écarts nommés : pour soi un relevé et non un `SeenCards` ; `SeenCard` porte la première zone (425.1 compté comme sorti) ; runes non calculées ; **une carte se reconnaît par la clef de `$mainCards`, pas par son nom** (arts alternatifs fusionnés par le builder, `cardId` servi par le masque) — réconciliation par nom pour la 3.8. **La V2 de E1 est fermée (2.1 → 2.14).** 3.1 lancée.
- **3.1 livrée** (`0eacc30b`, ff) : `PlayGameContextFactory` (une dépendance, le constructeur de composition ; aucun `Boardgame` ; decklist adverse construite SEULEMENT si la case est cochée ; `SeatWithoutDeck` dans `Exception/`), 6 tests dont la marche par réflexion de tout le graphe du contexte au niveau 1, engine 3 895 → 3 901, suites-check 4 947, `game:measure` Lux/Garen ET Azir/Viktor identiques graine par graine (481 s, 386 s). Écarts nommés : post-substitution = ce que le constructeur rend (aucune substitution déclarée par une session) ; snapshot lu seulement pour son appartenance à la session ; deux refus `InvalidArgumentException` en plus (snapshot d'une autre session, siège hors Duel) ; deck adverse exigé même au niveau 1. Environnement : engine segfault (139) quand joué EN MÊME TEMPS que deux `game:measure`, vert rejoué seul — ne pas paralléliser suites et mesures. 3.2 lancée.
- **3.2 livrée** (`757810be`, ff) : `RiftboundPlayGame` implémente `PlayGameInterface` (`supports()` sur le slug, `fromIds(…, forPlay: true)`, contexte construit par la 3.1 pour en jouer les refus, exactement un terme `Term::unavailable('evaluation', 'no_evaluator')`), 5 tests dont un de conteneur, engine 3 901 → 3 906, suites-check 4 952, les deux `game:measure` identiques. Écart nommé : `PlayGameService` déclaré `public: true` en `when@test` dans `config/services.yaml` (aucun appelant, le conteneur compilé le retirait ; même forme que `GameSessionLifecycle`) — la 3.4 aura le même besoin pour `AnalyseGameService`. Le test « exactement un terme » est fait pour rougir quand E3 arrive. 3.3 lancée.
- Worktree de la 2.13 (resté après son merge) retiré avec branche, volume et image ; fichiers root supprimés via un conteneur.

### 2026-11-07 — le découpage redéfini (ADR 0167), la 240 abandonnée, la 0.1 cadrée

- Raulnet : la 240 à sept tranches est trop grande ; le modèle est celui de Galactic Citizen — **une task = un contrat ou un service avec sa logique**, numérotée dans sa vague par étape (`0.1`, `1.1`, `2.4.1`…), V0 décisions · V1 contrats · V2 services logiques · V3 services métier · V4 exposants · V5 consommateurs. Quatre points fixés sur recommandation (fichier `E1/1.1-slug.md`, anciennes tasks gardent `task-NNN`, outillage en 0.1, dépendances `1.2` / `E0/0.3`).
- ADR 0167 écrit (ses six messages mot pour mot) ; `DECOUPAGE.md` réécrit (niveaux, en-tête, vagues, règles 1, 2, 7, procédure, gabarit) ; statuts des 0160 et 0161 amendés.
- task-240 **supprimée** (jamais commencée, décision Raulnet) ; **0.1 cadrée** (l'index lit les deux formes, refuse l'arrière, trie par tuple) — à lancer ; **les treize tasks de la task A (`1.1` → `3.4`) cadrées** le même jour, lues par l'index à la livraison de la 0.1.
- Les quatre ⚖️ du 2026-11-06 (domaine `Core/Evaluation/`, terme `no_evaluator`, accesseur qui refuse, niveau du siège par D) restent tranchés et se répartissent dans ces treize.
- **0.1 livrée** (`780bc5ab`, ff) : l'index lit les deux formes, 79 tests Python, aucune fiche à corriger ; écart nommé : le refus « vague vers l'arrière » ne s'applique qu'à la nouvelle forme (task-11 V1 dépend de task-10 V2 dans l'ancienne).
- **B, C, D cadrées** le même jour au même grain : 27 fiches (`1.8` → `5.2`), validées par l'index ; sept ⚖️ posés avec recommandation (B1 graine nulle jamais persistée, B2 codes de carte, C1 confiance en bande, C2 première action de la ligne, C3 caché = masque, D1 plausibilité `no_evidence`, D2 historique = projections masquées). Découvertes : `GameScenarioRunner` (test) porte déjà graine + decks + intentions ; `JsonSchemaValidatorInterface` est Noop, le lecteur valide.
- 1.1 lancée au merge ; les sept ⚖️ de B/C/D confirmés le soir même, chacun sur sa recommandation.
- Raulnet : « *tu peux enchaîner toutes les tasks une par une* » ; **plus d'e2e au merge**, l'e2e complet se joue **à chaque fin d'étape**.
- **1.1 livrée** (`16a444e6`, rebasée puis ff) : `Term` + `TermStatus`, core 137 → 145 tests, stan/cs/docs verts, `game:measure` Lux/Garen identique (391 s) ; écarts nommés : nom vide refusé en plus, `measured()` accepte `null` pour le refuser ; rouge d'environnement `HomeConsoleTest` sans `var/effects-coverage-run.json`. 1.2 lancée.
- **1.2 livrée** (`96858fe0`, ff) : `PlayGameInterface` taguée, ligne dans `.agent/plugin.md` ; aucun test ajouté, core 145 inchangé, stan/cs/docs verts, `game:measure` identique (371 s). Astuce d'environnement à garder : la stack principale tenant les ports 8000/5432, l'agent monte la sienne sans ports (`var/compose.ports.yaml`, `COMPOSE_FILE=compose.yaml:compose.override.yaml:var/compose.ports.yaml`). 1.3 lancée.
- **1.3 livrée** (`a466541e`, ff) : `AnalyseGameInterface` taguée, ligne dans `.agent/plugin.md`, core 145 inchangé, stan/cs/docs verts, `game:measure` identique (388 s). 1.4 lancée.
- **1.4 livrée** (`67c4690d`, ff) : `InformationBox` (7 cas, 2 familles, 19 règles vérifiées), `InformationLevel`, `InformationFamily` (écart nommé), 7 tests ; `game:measure` identique. **Découverte** : 12 fabriques de vue, niveau 1 confirmé partout **sauf `plays_everything`**, dont le lookahead joue sur une copie de l'état complet (ordre secret des decks) — publié, non retiré ; la fiche 5.2 l'attend rouge comme mesure, le masquage du lookahead sera une task après D. 1.5 lancée.
- **1.5 livrée** (`e1755570`, rebasée puis ff) : `InformationBoxes` + `InformationBoxesException` (dans `Exception/`, écart nommé), 10 tests, engine 3 651 → 3 661, `game:measure` identique. Écart à tenir par la 1.6 : l'ensemble ne retient pas s'il vient de `forPlay` ou `forAnalysis`, c'est le contexte qui choisit la fabrique. 1.6 lancée.
- **1.6 livrée** (`f9450b18`, ff) : `PlayGameContext` (refuse `full_state`, decklist adverse par accesseur qui refuse, propriété privée nullable), `InformationNotChecked`, `Knowledge::empty()`, `Projection::none()`, 8 tests, engine 3 661 → 3 669, `game:measure` identique. Écart nommé : `ownDecklist` toujours portée sans garde sur la case `own_decklist` (à revoir si RFT-IA-003 le demande). 1.7 lancée.
- **1.7 livrée** (`6cebec44`, ff) : `DecisionAnalysisBoundaryTest`, RFT-IA-001 structurel (texte hors docblocks pour le namespace d'analyse ; réflexion pour `Boardgame`/`Player`/`Zone` sur `Context/`, `Belief/`, `Projection/`, `Information/`), les deux rouges provoqués et consignés ; engine 3 669 → 3 671 ; `game:measure` identique. Écart nommé : les `use` groupés ne sont pas détectés. **La V1 de la task A est fermée (1.1 → 1.7).** 1.8 lancée.
- **1.8 livrée** (`5703f53b`, ff) : `RandomOperations` (deux méthodes, `shuffle` / `pickOne`), `RandomOperation` (enum des cinq noms RÉELS du moteur : `shuffle:main_deck`, `shuffle:rune_deck`, `battlefield_selection`, `turn_order`, `recycle`, plus `qualified()`), relevé des cinq appelants pour la 3.5 ; engine 3 671 → 3 674, `game:measure` identique. Les fiches 2.4 et 3.5 corrigées sur les noms. 1.9 lancée.
- **1.9 livrée** (`813c4637`, rebasée puis ff) : `DeclaredAnswers` (file par genre, `next` / `remaining` / `nameFor` au format `declared:a,b` de la politique du mulligan, genre `none` refusé, pas `readonly` : les curseurs bougent) + `NoDeclaredAnswer`, 14 tests, engine 3 674 → 3 688, `game:measure` identique. 1.10 lancée.
- **1.10 livrée** (`62fc5096`, ff) : `Scenario.schema.json` (draft 2020-12, fermé, 54 descriptions, `position` en `oneOf` from_start / from_snapshot, opérations aux noms réels, codes de carte, réponses par genre, confiance en bande), `Resources/Scenarios/README.md` ; aucun code PHP, engine 3 688 inchangé, `game:measure` identique. Écarts nommés : `behaviour` reste une chaîne (la liste vient en partie de la base), la couverture entière du deck par `orders` est à tenir par la 2.4 (déjà écrit dans sa fiche : exactement les cartes reçues). 1.11 lancée.
- **1.11 livrée** (`38765a73`, ff) : `Scenario` et onze parties sous `src/Plugin/Riftbound/Scenario/` (positions `fromStart`/`fromSnapshot`, `SeatUnderTest` avec `InformationBoxes` forPlay, confiance en enum, dates ISO strictes), `InvalidScenario` avec chemin et refus parmi 14, 32 tests, engine 3 688 → 3 720, `game:measure` identique. Écarts nommés : `formatVersion` et `behaviour` se vérifient au lecteur (2.12). 1.12 lancée.
- **1.12 livrée** (`0e8ab14d`, ff) : `Knowledge` à un champ par case (accesseurs qui refusent), `PublicFacts` + `SeatPublicFacts` (chaque champ avec sa règle), `SeenCards` + `SeenCard`, `DrawProbabilities` (portées, jamais calculées), 25 tests, engine 3 720 → 3 745, `game:measure` identique. Écarts nommés : `opponentPlans` laissé à la 1.13 ; l'état d'objet du Play Area (109) non porté ; `empty()` = aucune case, le couplage avec le contexte revient à la 3.9. 1.13 lancée.
- **1.13 livrée** (`2fa1f7b4`, ff) : `OpponentPlanFamily` (3 cas), `PlanHypothesis::unsupported()` avec `Term::unavailable('plausibility','no_evidence')`, `Knowledge::opponentPlans()` toujours présent et jamais vide, 11 tests, engine 3 745 → 3 756, `game:measure` identique. 1.14 lancée.
- **1.14 livrée** (`7eebe9d8`, ff) : `PublicStep`, `PublicHistory` (`last`, `upTo`, `count`), `InvalidPublicHistory` (cinq refus), 10 tests, engine 3 756 → 3 766, `game:measure` identique. **La V1 de E1 est fermée (1.1 → 1.14)**. 2.1 lancée.
- **2.1 livrée** (`4e84507b`, ff) : `PlayGameService` (copie de `MechanicsBacklogService`, `null` ≠ `[]`, session sans jeu → `null`), 5 tests, core 145 → 150, `game:measure` identique ; engine 3 766 OK sur main après la 1.14. Note d'environnement : la suite `core` dépend elle aussi des artefacts (`HomeConsoleTest`), à dire dans les briefs. 2.2 lancée.
- **2.2 livrée** (`b9785658`, ff) : `AnalyseGameService` (hors du chemin de décision, test de frontière rejoué seul), 5 tests, core 150 → 155, `game:measure` identique. 2.3 lancée.
- **2.3 livrée** (`42f7c043`, ff) : `SeededRandomOperations`, égale à `randomizerFor()` sur dix graines contre un vrai `Boardgame`, tirage 115 avant le plateau, 31 tests, engine 3 766 → 3 797, `game:measure` identique. 2.4 lancée.
- **2.4 livrée** (`ff8d8ea9`, ff) : `DeclaredRandomOperations` (ordres par code, table `cardId → publicCode` fournie à la construction : 45 impressions étoilées ont un code non déductible de l'id ; refus `DeclaredOrderMismatch` manquant/en trop/index, `NoDeclaredOrder`, seconde occurrence refusée faute de convention dans le schéma), 8 tests, engine 3 797 → 3 805, `game:measure` identique. 2.5 lancée.
- **2.5 livrée** (`ce12aab5`, ff) : `DeclaredMainPhasePolicy` + `DeclaredAnswerNotOffered` (générique par genre), branche `declared:` dans `MainPhasePolicyCatalog::fromName()` hors `names()`, modèle `#modele-2-6-2-11` écrit, 6 tests, engine 3 805 → 3 811, `game:measure` identique. Point pour la 3.6 (ajouté à sa fiche) : une seule `DeclaredAnswers` par partie, le résolveur étant rappelé à chaque pas. 2.6 lancée.
- **2.6 livrée** (`29c15e50`, ff) : `DeclaredPaymentPolicy` (l'identifiant déclaré est le tap `add:exhaust:`/`add:recycle:` de `RiftboundTurnActions::actionId()` ; une option vide ne consomme rien ; pas de catalogue pour `Pay`, inscription à la 3.6 ; limite nommée : rune interchangeable refusée par égalité stricte), 5 tests, engine 3 811 → 3 816, `game:measure` identique. 2.7 lancée.
- **2.7 livrée** (`7c8e8bd3`, ff) : `DeclaredReactionPolicy` (la passe se déclare `chain:pass_priority`, lue par le genre de l'offre), branche `declared:` dans `ReactionPolicyCatalog`, 7 tests, engine 3 816 → 3 823, `game:measure` identique. Piège pour la 3.6 (ajouté à sa fiche) : `deck_plan:declared:…` est capté par le catalogue de Main Phase, un profil déclaré se résout par genre, pas par la chaîne de catalogues. 2.8 lancée.
- **2.8 livrée** (`99919a6d`, ff) : `DeclaredShowdownPolicy` (passe `showdown:pass_focus` traduite en `null` par le genre de l'offre, taps `add:` rendus tels quels), branche `declared:` dans `ShowdownPolicyCatalog`, 8 tests, engine 3 823 → 3 831, `game:measure` identique. 2.9 lancée.
- **2.9 livrée** (`cff78ff5`, ff) : `DeclaredTargetPolicy` (une déclaration par cible demandée, le moteur posant une question par cible ; `target:{n}:done` déclaré tel quel ; pas de catalogue pour `Target`, inscription à la 3.6), 7 tests, engine 3 831 → 3 838, `game:measure` identique. 2.10 lancée.
- **2.10 livrée** (`5678707e`, ff) : `DeclaredChoicePolicy` (défausse 423.1.a, une déclaration par question ; pas de catalogue), 6 tests, engine 3 838 → 3 844, `game:measure` identique. Limite ajoutée à la fiche 3.6 : `Choice` couvre aussi le mode (355.3) et le remplacement, sans politique déclarée ; le profil déclaré garde `deck_plan` pour ces interfaces secondaires. 2.11 lancée.
- **2.11 livrée** (`de1491d9`, ff) : `DeclaredOrderTriggersPolicy` (une entrée `order:…` par lot, la permutation entière ; pas de catalogue ; le nom `declared:order:1,0,order:0,1` se redécoupe au préfixe), 9 tests, engine 3 844 → 3 853, `game:measure` identique. **Les sept politiques déclarées sont livrées**, bilan dans `2.11#bilan-2-5-2-11` : trois genres résolubles depuis un nom, quatre attendent la 3.6. 2.12 lancée.
- **2.12 livrée** (`e3f86026`, ff) : `ScenarioReader` + `ScenarioJsonNode` (JSON en objets, clef inconnue avec son chemin, `formatVersion`, slug ≠ fichier), `InvalidScenario` étendu (7 refus de lecture, `inFile()`), garde schéma ↔ lecteur par parcours récursif, 22 tests, engine 3 853 → 3 875, `game:measure` identique. `behaviour` non vérifiable sans base : c'est la 3.10 qui refuse (description du schéma corrigée). 2.13 lancée.
- **2.13 livrée** (`bac219aa`, ff) : `SeenCardsCounter` (relevé des clefs du masque en `#releve-du-masque-2-13` : légende, champion, base, trash, bannissement, unités par `controller`, Chain, `shown` ; `hand` adverse jamais lue ; copie = `instanceId`, carte = `cardId`), 8 tests, engine 3 875 → 3 883, `game:measure` identique. Écarts nommés : propriétaire = ce que le masque indique (une unité contrôlée se lit comme la sienne), révélation → `main_deck` par défaut. 2.14 lancée.
- Disque 96 % → 81 % : Docker nettoyé sur accord Raulnet (cache de build 47,8 Go, 251 volumes anonymes, images orphelines) ; `card_labs_db_data` et `black_wall_tcg_js_node_modules` épargnés.

### 2026-11-06 — E1 validée A → D, Utrecht en pause (ADR 0166)

- Les sept validations de `CADRAGE.md` prises une par une : découpage A → B → C → D → E et ⚖️ n°6 à n°10 sur leur recommandation.
- ⚖️ n°11 : Raulnet met **Utrecht en pause** (« compliqué de récupérer des choses précises de la VOD ») ; la task E n'est pas cadrée, E1 se ferme sur D, `.local/utrecht/` reste en l'état.
- ADR 0166 écrit (corps = les deux sections du cadrage, mot pour mot) ; README de E1 et `CADRAGE.md` annotés ; index ADR et tasks régénérés.
- **240 cadrée** le même jour (task A, V1, sept tranches T1 → T7) ; ses quatre ⚖️ propres (domaine `Core/Evaluation/`, terme `no_evaluator`, accesseur qui refuse, niveau du siège câblé par D) confirmés sur recommandation. À lancer.
- Toujours à instruire hors task : `session-drag` (js-e2e) et le rouge intermittent `GameSessionControllerTest`.

### 2026-11-02 — 237 et 239 livrées, E0 fermée

- 237 (pagination `/decks`) mergée `c813d925` : 4 672 tests dans le worktree, page 2 vérifiée sur la pile dev (« 26–46 of 46 ») ; ADR 0162 câblé (`make db` → `deck-analyse`).
- 239 mergée `8a92b762` : ADR 0163, 0164, 0165 ; `.agent/ai.md` réécrit (la chaîne à quatre étages, zéro `ÉTAT —`), `PROJECT_GUIDELINES.md` §6-8 au présent (sources de hasard intactes), `architecture.md`, `plugin.md`, `CLAUDE.md` balayés ; grep des quatre mots 11 → 2 lignes (les deux voulues).
- **E0 fermée : 4/4.** E1 : découpage proposé (`CADRAGE.md`, cinq tasks A → E, six ⚖️) à valider par Raulnet ; Utrecht : gabarit de position et chap. 12 en FR dans `.local/utrecht/`.
- `make test` 4 672 OK sur `main` ; `js-e2e` 97/98, `session-drag` rouge ×2 (flake connu, mais deux fois de suite).
- À instruire hors task : rouge intermittent `GameSessionControllerTest` (« Card ogn-007-298 is in hand but not in the Main Deck composition ») quand les 46 listes sont en base de test.

### 2026-11-01 — 236 et 238 livrées, 237 cadrée, ADR 0161

- 236 (convertisseur riftbound.gg, huit listes d'Utrecht) mergée `d49ca4e8` : 46 decks, 0 non résolu, baseline 38 → 46, remesure 429/429, Lux/Garen identique, Azir/Viktor 0-30 sans verdict ; 46 analyses en base de dev.
- Décision Raulnet : une task à en-tête vit dans le dossier de son étape (ADR 0161) ; 238 cadrée et livrée le soir même, quatre tasks déplacées, l'index refuse un dossier qui contredit l'en-tête.
- 237 (pagination `/decks`, chantier `ecrans`) cadrée, trois ⚖️ confirmés, lancée au merge de la 238.
- Raulnet : Ok pour câbler `app:deck:analyse` dans `make db` (ADR 0162) ; livré en commit séparé sur la branche de la 237.
- Suivante à cadrer : 239, les trois ADR de la guideline §11.2 (E0) ; puis E1 avec Raulnet.

### 2026-11-01 — task-235, le workflow de la phase 3

- Cadrée le jour de l'ADR 0159 ; six ⚖️ confirmés par Raulnet, chacun sur sa recommandation (ADR 0160).
- T1 : `.claude/DECOUPAGE.md`, six README d'étape sous `docs/tasks/phase-3/`, liens de la roadmap.
- T2 : `docs/tasks/INDEX.md` généré par `tools/docs/tasks_index.py`, `make tasks-check` dans `make docs-check`.
- T4 : ce fichier ; `.local/last_task_reporting.md` recopié dans `docs/tasks/journal-plans-24-a-34.md`.
- T3 : `docs/tasks/phase-3/VALIDATION.md` et `make checklist` (`tools/docs/checklist.py`, rapatrié de Galactic Citizen).
- Mergée en fast-forward (`22ec86a9`), worktree et branche retirés, `make test` 4 632 OK ; `.local/last_task_reporting.md` reste à supprimer par Raulnet.
- Puis la 236 cadrée le même soir (`6fcb54ff`) : convertisseur riftbound.gg et huit listes d'Utrecht, E0, sept ⚖️ posés.
