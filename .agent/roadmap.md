# Roadmap de développement

## Jeu de démarrage

Seul **Riftbound** est implémenté dans un premier temps.
L'architecture multi-jeux est en place dès le départ, mais les autres plugins (Magic, Flesh & Blood, Cyberpunk TCG...)
sont des placeholders vides jusqu'à leur développement effectif.

---

## Phase 1 — Fondations (Core + Riftbound)

### 1.1 Initialisation du projet
- [ ] Installation Symfony 8, Doctrine, Messenger, Twig
- [ ] Configuration base de données MySQL 8
- [ ] Structure des répertoires `src/Core/`, `src/Plugin/`, `resources/lua/`
- [ ] Fichiers `.agent/` et `CLAUDE.md` en place

### 1.2 Domaine Game et Card
- [ ] Entité `Game` + migration
- [ ] Entité `CardSet` + migration
- [ ] Entité abstraite `Card` (CTI Doctrine, discriminateur `game_type`)
- [ ] Entité `CardRiftbound extends Card` avec ses attributs spécifiques
- [ ] Entité `CardEffect`
- [ ] Entité `CardCombo`
- [ ] Fixtures : une ligne `games` pour Riftbound, un premier set, quelques cartes

### 1.3 Domaine Deck
- [ ] Entité `Deck`, `DeckCard`, `DeckProfile`
- [ ] Interface `DeckAnalyzerInterface`
- [ ] Implémentation `RiftboundDeckAnalyzer` (archétype, vitesse, courbe de mana, combos détectées)
- [ ] Déclenchement automatique du `DeckAnalyzer` à la création/modification du deck (event Symfony)
- [ ] Controller Twig + shell deck builder
- [ ] API `GET /api/deck/{id}/profile`

### 1.5 Browser de cartes
- [ ] `CardController` (Twig) — shell du browser
- [ ] API `GET /api/cards/{gameSlug}` — liste paginée et filtrée
- [ ] API `GET /api/cards/{gameSlug}/filters` — filtres disponibles par jeu (générés par le plugin)
- [ ] Ajout d'une méthode `getFilterableAttributes(): array` dans `GameRulesInterface` (ou une interface dédiée `CardBrowserInterface`)
- [ ] Implémentation `RiftboundCardBrowser` — retourne les filtres Riftbound
- [ ] JS : construction dynamique des filtres, appels async, pagination

### 1.4 Domaine User
- [ ] Entité `User`, authentification Symfony Security
- [ ] Pages login/register

---

## Phase 2 — Moteur de jeu Riftbound

### 2.1 Contrats et plugin
- [ ] Interfaces `GameRulesInterface`, `AiStrategyInterface`, `CardScorerInterface`, `StateSerializerInterface`
- [ ] Implémentation `RiftboundRules` (règles de base, actions valides, fin de partie)
- [ ] `RiftboundPlugin` comme point d'entrée

### 2.2 Session et snapshots
- [ ] Entité `GameSession`, `GameSnapshot`, `AiDecisionLog`
- [ ] Service `StateSerializer` — sérialisation/désérialisation complète de l'état
- [ ] Prise de snapshot à chaque tour
- [ ] Controller Twig + shell de partie
- [ ] API `POST /api/session`, `GET /api/session/{id}/state`

### 2.3 Actions joueur
- [ ] API `POST /api/session/{id}/action`
- [ ] Validation des actions via `RiftboundRules`
- [ ] Résolution des effets PHP de base (dégâts, soin, pioche...)
- [ ] JS : chargement async de l'état, soumission des actions

---

## Phase 3 — IA Riftbound

### 3.1 Heuristiques et profils
- [ ] Entité `AiProfile`, `HeuristicWeight`
- [ ] Fixtures : profils agressif, défensif, midrange, combo
- [ ] Fixtures : poids heuristiques initiaux pour les cartes Riftbound

### 3.2 BehaviorTree
- [ ] `NodeInterface`, `SelectorNode`, `SequenceNode`, `ConditionNode`, `ActionNode`
- [ ] `BehaviorTreeRunner`
- [ ] Arbre de comportement Riftbound (coup létal → défense critique → combo → archétype → défaut)

### 3.3 Scoring et décision
- [ ] `CardScorer` — calcul de valeur contextuelle (phase × board × combo × profil)
- [ ] `ActionEvaluator` — évaluation de toutes les actions possibles
- [ ] `RiftboundCardScorer` — implémentation spécifique
- [ ] `DecisionLogger` — production des `AiDecisionLog`
- [ ] `AiEngine` — point d'entrée, orchestre BehaviorTree + Scorer + Logger

### 3.4 Scripting Lua
- [ ] `LuaSanitizer` — validation liste noire
- [ ] `LuaScriptLoader` — chargement et cache des scripts
- [ ] `GameContext` — fonctions exposées aux scripts Lua
- [ ] Premiers scripts Lua pour les cartes Riftbound à effets custom

---

## Phase 4 — Replay et analyse

- [ ] `ReplayEngine` — rechargement d'un snapshot
- [ ] API `GET /api/replay/{snapshotId}`, `POST /api/replay/{snapshotId}/what-if`
- [ ] Controller Twig + shell d'analyse de partie
- [ ] API `GET /api/session/{id}/decisions` — logs décisionnels IA
- [ ] Interface joueur : visualisation tour par tour, comparaison décisions IA vs joueur

---

## Phase 5 — Optimiseur génétique

- [x] Entité `OptimizerRun`, `HeuristicSnapshot` — **task-36 (2026-08-26)**, avec leur migration.
      Les deux seules tables du schéma qui ne soient **pas dérivées d'un fichier de code** : un run
      est une mesure, donc il ne se reconstruit pas à chaque `make db` — il se **refait**, en
      rejouant la commande avec la même graine
- [x] `GameSimulator` — **task-36**, `GameSimulatorInterface` au Core et `RiftboundGameSimulator`
      au plugin. Il ne fait pas jouer « deux instances IA » l'une contre l'autre mais un vecteur
      contre le **profil par défaut du plugin**, et l'écart au texte est nommé dans `.agent/ai.md` ;
      il traverse le **même** `advance()` que `POST /api/sessions/{id}/advance` et rend
      **1,51 partie/s** contre 0,284 pour `{jeu}:game:measure`
- [x] `GeneticOptimizer` — **task-36**. Taux de victoire **seul** (⚖️ n°3), croisement uniforme,
      mutation gaussienne signée, élitisme. Déterministe par graine, ce qu'un test tient dans les
      deux sens — sans quoi un poids `measured` serait un nombre que personne ne sait refaire
- [x] `WeightUpdater` — **task-36**, le premier écrivain de `provenance: measured` du dépôt
- [ ] `RunOptimizerMessage` + `RunOptimizerHandler` (Symfony Messenger) — **écarté par le ⚖️ n°2 de
      la task-36 (option A)** et non oublié : un run par défaut coûte 576 parties, soit ~3,5 min,
      c'est-à-dire une commande qu'on lance et qu'on regarde. Ce qui le débloque est un **chiffre** —
      le jour où un run dépassera une session de travail
- [x] Commande Symfony pour lancer manuellement un run d'optimisation — **task-36**,
      `riftbound:ai:optimize`, plus `riftbound:game:simulate` pour le débit du simulateur

**Ce que la phase 5 a produit comme RÉSULTAT, et il est publié tel quel** : le vecteur mesuré
**égale** la politique d'aveu sur des graines vierges (20-10 et 21-9, deux paires) et ne la bat pas,
donc **le défaut ne change pas**. Il referme en revanche tout l'écart que le score avait creusé
(3-27 → 20-10) en retrouvant par la mesure une connaissance qu'un humain avait codée en dur.
`.agent/mesures.md#duree-cpu-36`.

**⚠️ ET LE SECOND PASSAGE LE BAT — task-44, tranche 2 (2026-08-30), et le défaut ne change QUAND
MÊME PAS.** Deux runs de plus (`fiora-v1` et `lux-v3`, 768 parties chacun, σ 1,2, même graine de
run, une paire chacun), et `lux-v3` fait **17-13 contre 16-14** sur la paire de référence **et**
**9-21 contre 1-29** sur la seconde : la condition littérale du ⚖️ n°3 (« battre l'aveu sur les deux
paires, graines vierges ») est **remplie** pour la première fois.

**Ce qui l'empêche est STRUCTUREL et n'avait pas été envisagé** : un défaut ne peut pas nommer un
profil `measured`. Une base fraîche n'en porte **aucun** — `make db` ne rejoue aucun run, parce
qu'une mesure ne se reconstruit pas —, et un `behaviour` dont le profil n'existe pas est refusé en
**`422` à la création de la partie**. Le poser en défaut ferait échouer toute création de siège CPU
sur une installation neuve. **La marge d'UNE partie sur trente** sur la paire de référence est
publiée à côté, dans le bruit, et ne décide de rien : le premier motif suffit.

**Ce qui débloquerait le changement est nommé plutôt que laissé ouvert** : un chemin par lequel un
`measured` existe dans une base fraîche. Les deux formes possibles se contredisent chacune avec une
doctrine de ce dépôt (rejouer un run à chaque `make db` ; promouvoir un vecteur en `design`, ce qui
lui retire l'étiquette qui le fonde), donc c'est un **⚖️ à part** et pas une ligne de code.
`.agent/mesures.md#duree-cpu-44-2`.

---

## Phase 6 — Ajout des jeux suivants

> À commencer uniquement quand Riftbound est stable et testé.

- [ ] Plugin Magic (entité `CardMagic`, règles pile/priorité, IA dédiée)
- [ ] Plugin Flesh & Blood (entité `CardFleshAndBlood`, système de pitch, chaîne d'actions)
- [ ] Plugin Cyberpunk TCG
- [ ] Autres jeux selon priorité

---

## Mis de côté — nommé, pas oublié

Ce que la conception a décrit et que le code **n'implémente délibérément pas**, parce que rien ne
le produirait encore. Écarter est permis, écarter en silence ne l'est pas : c'est la règle que
`document/deck-analyse/limits.md#mecaniques-ecartees` applique aux mécaniques et que cette section
applique au moteur de partie. Chaque ligne porte **ce qui la débloquerait**, pour qu'on sache la
reprendre plutôt qu'avoir à la redécouvrir.

**Cette section a été DÉCOUPÉE le 2026-08-20 (décision Raulnet), et c'est un déménagement sans
réécriture** : pas une phrase n'a été résumée, reformulée ni « améliorée » en passant. Elle était
devenue le gros du fichier ; elle vit désormais dans trois fichiers dont la doctrine ci-dessus
reste le préambule commun. Une référence historique qui dit « `.agent/roadmap.md`, Mis de côté »
se relit par cette table :

| Où c'est parti | Ce qui s'y lit |
|---|---|
| `src/Plugin/Riftbound/.agent/moteur/` (par ancre, depuis `MOTEUR_INDEX.md` — ADR 0076 ; `.agent/moteur.md` n'en garde que la doctrine commune) | le cycle de vie de partie, le contrat d'état pour le front (`awaiting`, `legalActions`), le grain d'un refus, les déclenchements, la structure du tour, le Cleanup, les mesures CPU vs CPU, le masquage `projection`/`state` |
| `src/Plugin/Riftbound/.agent/plan-de-deck.md` (par ancre — ADR 0076 ; `.agent/plan-de-deck.md` n'en garde que la doctrine commune) | le plan d'un deck (`deck_plan`), le cycle du plan, les confrontations « dérivation contre guide », les études externes |
| `src/Plugin/Riftbound/.agent/plateau.md` (par ancre — ADR 0076 ; `.agent/plateau.md` n'en garde que la doctrine commune) | la suppression du JS du plateau, l'indicateur de tour, et toutes les remontées au design |

**INGÉRER UN NOUVEAU SET DE CARTES — la task jumelle de l'outillage du règlement (task-45 → 47).**
Les trois tasks du triptyque couvrent le **règlement** de bout en bout : le convertir, dire ce qui
a changé, dire ce que ça touche. Un Set est d'abord un problème de **cartes**, et rien de tout ça
ne l'aide : `cards.json`, la normalisation, la génération des artefacts, les trois rapports
CardAst, les dictionnaires que le corpus fait bouger. La discipline existe déjà
(`docs/CARDAST.md`), le runbook non — il n'y a aucun équivalent des sept étapes de
`src/Plugin/Riftbound/CLAUDE.md` § « Mettre à jour le règlement » pour un corpus qui grandit.
Ce qui le débloque est un **Set réel** : un runbook de cartes écrit sans corpus neuf serait une
suite de gestes que personne n'a rejoués, exactement ce que la task-46 a payé une fois.

**LES 94 CITATIONS VERS UN NUMÉRO QUE LE RÈGLEMENT NE PORTE PAS — mesurées, listées, non
corrigées** (task-47, ⚖️ n°2 : au-delà de vingt, on liste et on ouvre). Elles portent sur **33
numéros distincts** et se lisent en une phrase : une **révision antérieure** du règlement
numérotait autrement, et les docblocks de `Ast/Grammar/` l'ont gardée — `472.x` pour les couches
(20 occurrences, elles sont en 473-480 aujourd'hui), `741.x` pour « *alone* » et « *in combat* »
(12), `181.1`/`182.1.d`/`184.5` pour l'état d'entrée d'un token (14), une famille Combat en
`459`-`466` (19). Cinq sont **légitimes** : leur propre texte les dément (« *ces numéros
n'existent pas* »), ou ce sont des notations. Le détail file par file est dans
`docs/rules-citations.md` § « Citations vers un numéro que le règlement ne porte pas ». Ce qui le
débloque n'est pas une commande : c'est de **relire le règlement citation par citation** pour
chacune, ce qu'aucun garde ne peut faire — `document/deck-analyse/roadmap.md#etape-12-citations`
l'a déjà démontré sur six autres.

**⚠️ DIX DES 94 SONT CETTE DOCUMENTATION**, et c'est nommé plutôt que caché : nommer un numéro
périmé pour le décrire **est** une citation de ce numéro, donc le recensement compte les cinq
familles listées ci-dessus (**+5**) et les cinq que le dossier de la task-47 reprend (**+5**). Le
compte valait **84** avant que cette entrée soit écrite. Les soustraire
demanderait au recenseur de savoir qu'un texte parle *d'*une citation au lieu d'en faire une —
c'est-à-dire de lire, ce que la grammaire ne fait pas et ne doit pas prétendre faire.

**Et SEPT citations de plus sont fausses SANS être détectables** : `449-453` est cité pour Recall
dans `Lexicon.json` (×2), `EffectDictionary.json`, `CardAst.schema.json` (×2),
`ActionEffectParser.php`, `TriggerVerbMap.php` et `EffectVerbMap.php`, alors que Recall est en
**454-458** — `#etape-12-citations` avait corrigé les entrées `returned` et `recall`, et ces
sept-là ont survécu à la même passe. Le numéro **existe**, donc aucune vérification d'existence ne
les verra jamais. Elles ne sont pas corrigées ici pour la raison qui vaut pour les 84 : deux
d'entre elles vivent dans un `$comment` de `CardAst.schema.json`, dont toute modification demande
de décider si le schéma monte de version.

**Le règlement de TOURNOI n'est pas indexé, et ne le sera pas tant que rien ne le cite**
(`src/Plugin/Riftbound/document/RiftboundTournamentRules_en_EN.md`, task-45) : le générateur sait
le lire — **53 entrées, 0 anomalie**, mesuré —, mais aucune ligne de `src/` ni aucune task ne
s'appuie sur une de ses règles, et il n'a pas d'`#### Last Updated:` que l'index puisse citer. Un
index dérivé que personne n'ouvre est un fichier de plus à garder d'accord avec sa source. Ce qui
le débloque est un premier appelant, pas une commande à écrire.

**⚠️ ET UNE TROISIÈME RAISON EST TOMBÉE LE 2026-08-29** (task-45, ⚖️ n°1 rouvert), mesurée sans
qu'on la cherche : le **découpage par section** le REFUSE. Ses règles pendent directement sous une
partie plutôt que sous une section, donc **24 lignes numérotées** n'auraient aucun fichier — le
répertoire rendrait 49 fichiers d'apparence complète pour un document amputé. Les deux autres
règlements numérotés passent sans une orpheline (Cyberpunk 51 sections, le français 38). Les deux
premières raisons portaient sur l'utilité ; celle-ci porte sur la **forme du document**, et c'est
la seule qu'un appelant ne lèverait pas.

---

## Conventions de suivi

- Une phase n'est démarrée que quand la précédente est testée
- Chaque entité a sa migration Doctrine avant tout développement de service
- Chaque service a ses tests unitaires avant d'être intégré dans un controller
