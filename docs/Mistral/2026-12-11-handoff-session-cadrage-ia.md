# Handoff — session de cadrage IA avec Vibe (10-11 décembre 2026)

*Ce fichier rend la conversation reprise dans le projet : il se lit depuis le CLI (ou par un agent local) pour reprendre le travail exactement où il s'est arrêté. Il embarque la roadmap complète telle que discutée, et pointe les deux fichiers à commiter. Après relecture, ce document vit dans le dépôt ; il se met à jour par sections datées, jamais en effaçant.*

## 1. Ce qui s'est passé

Session de cadrage IA avec Raulnet, sur la base du dépôt lu intégralement (README, `.agent/roadmap.md`, `.agent/ai.md`, Phase 3 en cours E3→E5, Phase 5 optimiseur terminée, mesure task-36 : **1,51 partie/s** au simulateur, 0,284 à `{jeu}:game:measure`). Résultats : une roadmap IA en huit axes (A à H), une note de conception à commiter dans `docs/etude/notes/`, une bibliographie à commiter dans `docs/books/`.

## 2. Fichiers à commiter (livrés hors du dépôt, à relire puis verser)

| Fichier | Destination | Contenu |
|---|---|---|
| `2026-12-10-ia-par-jeu-plans-versionnes-archetypes-appris.md` | `docs/etude/notes/` | Note de conception : frontières (IA par jeu, simulateur par jeu, pièces d'identité, deux registres de coup), structure des plans (deck → sous-plan → playbook) avec les tables et la doctrine d'invalidation, plan dans la simulation, inversion contextuelle |
| `bibliographie-ia-tcg.md` | `docs/books/` | Sources externes par axe, avec règles de lecture et journal de relecture |

## 3. Décisions de la session, en une ligne chacune

- **Le projet est offline uniquement** : le débit se juge en volume de batch et en confort à l'écran, pas en latence.
- **Le moteur PHP reste le moteur** : aucune réécriture ; l'extraction natif (Rust/C++) est conditionnée par un chiffre (E2), et porterait sur la boucle de simulation, interprète des mêmes opérations compilées.
- **Avant tout natif** : parallélisme par processus (×8 sur 8 cœurs, JSONL par worker, collecte unique, graine dérivée du worker) et invalidation ciblée par diff de règlement (H4), pas globale.
- **Une IA par jeu, un outillage partagé** : le Core fournit contrats et formats ; les lectures, poids, plans et combos vivent dans les plugins. Une task qui nomme un jeu dans le Core est fausse.
- **Un simulateur par jeu, versionné** : tout produit de mesure cite `rules_version` ; à un diff, `design` se reconstruit, `measured` se refait.
- **Pièces d'identité déclarées par le plugin** (Legend/Champion Riftbound, Leader One Piece, trio Cyberpunk) : entrées de signature à part entière, inconnues du Core.
- **Plans** : un plan par deck (`plan_version` aligné sur `rules_version`), un sous-plan par archétype adverse détecté, un playbook par sous-plan (cartes et combos victorieux, `provenance` design→measured).
- **Deux registres de coup** : l'instant (portes §7.1) et la construction (au nom d'une réservation du plan, explicable par renvoi au plan, pas par un score).
- **L'inversion contextuelle est le produit recherché** : l'archétype est un prior, jamais un ordre (aggro qui défend, contrôle qui attaque) ; le scoreboard des matchups publie fréquence et taux de succès des inversions.
- **Le plan entre dans la simulation par le siège** (`behaviour`), jamais par `SimulationRequest` ; les poids s'optimisent **sans plan**, la confrontation plan+poids est une mesure à part.
- **Archétypes appris, pas déclarés** : clustering sur signatures mesurées en simulation ; les clusters qui résistent aux familles connues se publient.
- **Traçabilité du règlement (Axe H)** : pas un AST exécutable (le moteur n'interprète pas les règles en jeu) ; un test fonctionnel par point de règle avec sa référence, matrice règle ↔ code ↔ test, contexte JSON par test (`context_*.json`, stables), diff ciblé.
- **L'étude de Ferreira alimente le moteur à quatre endroits** : lectures (E3), coach (D), playbook (variables.md), signatures (G) — le mot est Core, la mesure est plugin ; les formules du livre sont stylisées, la calibration vient de l'optimiseur.

## 4. Questions ouvertes à reprendre

- **Q-A** : positions de référence de la matrice de matchups (rejoint Q17 de l'étude, au-delà d'Utrecht).
- **Q-B** : stabilité de la classification d'un deck à trois cartes près (à tester, pas à décider).
- **Q-C** : `plan_version` dans le snapshot existant ou colonne liée (tranché par la première task qui écrit `deck_plan`).
- **Q12/Q17** : déjà ouvertes par l'étude, inchangées.
- La confrontation E3 (Q17 avant le test d'accord) reste l'étape en cours : c'est par elle que tout commence.

## 5. La roadmap complète, telle que cadrée

# Plan de travail IA — Black Wall TCG

Plan aligné sur la roadmap existante du dépôt (`.agent/roadmap.md`, guideline `docs/guideline-ia-coach.md`, ADR 0159/0163/0166). Conventions reprises telles quelles : une étape n'est démarrée que quand la précédente est testée, chaque task rejoue `riftbound:game:measure` et publie son écart (même nul), un écart est nommé avec ce qui le débloque.

**Chiffre directeur** : le simulateur rend **1,51 partie/s** (mesuré task-36), `game:measure` 0,284. **Le projet est offline uniquement** : pas de service en ligne, pas de latence imposée par un adversaire distant — la seule contrainte de délai est le **confort de l'utilisateur devant l'analyse** (une revue qui prend une nuit se lance la veille ; un conseil CPU pendant une partie locale attend des secondes, pas des millisecondes). Conséquence : la recherche par simulation est contrainte par le **volume**, pas par le temps réel ; le critère "temps réel" du plan est ramené à "délai acceptable à l'écran", et c'est le batch (B3) et le mining (F) qui fixent les vrais besoins en débit. C'est le fil rouge de ce plan.

---

## Principe structurant — Une IA par jeu, un outillage partagé

Les trois jeux chargés (Riftbound, Cyberpunk TCG, One Piece, plus les placeholders) sont **radicalement différents**, et l'IA de chacun **n'est pas celle des autres**. La règle découpe tout le plan en deux colonnes :

**Le Core est un outillage, jamais une IA.** Il fournit des contrats et des services génériques, réutilisables par chaque plugin :
- le scoreur (`FeatureScorerInterface`), l'optimiseur génétique, le simulateur (pattern par tag)
- la recherche de coup (Axe C), le batch et le cache d'analyse (Axe B)
- le format d'explication et le gabarit de sortie du coach (Axe D)
- le cadre de mining (Axe F)

**Chaque plugin porte sa propre IA.** Tout ce qui touche au jeu vit chez lui :
- ses lectures/features (déjà le cas : les neuf lectures citent leurs règles, ex. `might` 142.4.b)
- ses poids `design`/`measured`, ses profils, ses politiques de siège
- son espace de décision `D(S)` et ses plans de deck (un plan One Piece n'a pas la forme d'un plan Riftbound)
- ses patterns et combos extraits par le mining (F) — un combo Riftbound n'a aucun sens ailleurs

Conséquence pratique pour chaque task du plan : **la task livre le contrat Core + l'implémentation Riftbound** (jeu de référence, comme partout ailleurs dans le dépôt). Un second jeu ne prouve la frontière que s'il ne touche aucune ligne du Core — même doctrine que `CoreKnowsNoPluginTest` et la frontière mécanique/décision (ADR 0065).

**Règle anti-dérive** : si une task de ce plan se met à nommer un jeu dans le Core, elle est fausse. Le vocabulaire du Core reste celui des nombres et des contrats.

**Un simulateur par jeu, et il vieillit avec ses règles** : chaque plugin porte **son** simulateur (`GameSimulatorInterface` taguée, un par jeu — déjà le pattern du dépôt), car un boardgame Riftbound ne se déroule ni ne se note comme One Piece ou Cyberpunk. Corollaire non négociable : **les règles évoluent**, donc tout ce que la mesure produit est marqué `rules_version` — poids `measured`, analyses en cache (B3.2), dataset de mining (F1.3), signatures et matrices d'archétypes (G). À chaque diff de règlement (task-47) : la version avance, les artefacts périmés sont **invalidés, pas réutilisés**, et les campagnes concernées sont relancées. Le Core ne sait rien de tout cela ; il sait seulement qu'un producteur de mesure cite une version, et qu'un consommateur la compare à la sienne.

---

## Axe A — Terminer la Phase 3 en cours (E3 → E5)

*Le socle existant : ne rien inventer, fermer ce qui est cadré.*

### Task A1 — Étape 3 : Évaluateur (E3, en cours)
- A1.1 Lectures par lieu (scission d'`on_board`)
- A1.2 Flux, termes de système, horloge du mode, phase
- A1.3 Paramètres du mode ; portes et `D(S)`
- A1.4 Comparaison en cinq étages + tirage à graine
- A1.5 Trancher **Q17** (positions de référence au-delà d'Utrecht) *avant* le test d'accord sur les bandes
- A1.6 Test d'accord sur les bandes + publication de l'écart

### Task A2 — Étape 4 : Plans (E4)
- A2.1 Portefeuille de plans
- A2.2 Réservations, liens et horizon
- A2.3 Frein à l'oscillation
- A2.4 Composition du tour
- A2.5 **Structure de plan : un plan par deck, un sous-plan par archétype adverse, un playbook par sous-plan** — le playbook contient les cartes et combos qui conduisent à la victoire contre cet archétype précis (les briques viennent du mining F/G ; à défaut de données, un playbook `design` écrit à la main, remplacé le jour où la mesure existe — même doctrine que `WeightProvenance`)
- A2.6 **Versionnage des plans** : un plan porte `plan_version` aligné sur `rules_version` (même discipline que les snapshots versionnés du dépôt) ; un plan périmé n'est pas servi, il est signalé comme tel
- A2.7 **Deux registres de coup, jamais confondus** : le **coup de l'instant** (gain immédiat, arithmétique, portes §7.1) et le **coup de construction** (pierre d'un objectif plusieurs tours après) ; un coup de construction accepte de perdre localement ce que le plan a réservé pour plus tard, et cette acceptation doit être **explicable** (renvoi au plan et à la réservation qu'il sert, pas un simple score plus bas)
- A2.8 **L'inversion contextuelle : l'archétype est un prior, jamais un ordre** — un deck aggro peut devoir **défendre** à l'instant T pour préserver son plan ("maintenir sa fenêtre"), un deck contrôle peut **attaquer** à l'instant T car la meilleure défense est l'attaque *dans ce contexte* ; le comportement n'est pas la carte de visite de l'archétype, c'est un **choix calculé face au contexte**, et c'est précisément ce que la sortie doit mettre en évidence : l'exception au stéréotype, identifiée, comprise et expliquée (le coach doit pouvoir dire *"ton aggro défend ici, et c'est la bonne ligne : sa fenêtre du tour 4 meurt s'il trade mal maintenant"*)
- A2.9 **Le plan dans la simulation, par le siège seulement** : un siège simulé joue avec un plan si son `behaviour` en référence un (résolu par la même chaîne que la vraie partie) ; `SimulationRequest` n'injecte **jamais** de plan — on ne mesure pas des configurations que le jeu réel ne peut pas produire ; et un run d'optimisation de poids se joue **sans plan** (mesure à configuration constante), la confrontation "plan + poids" étant une mesure **à part**, publiée séparément — sinon un poids `measured` certifierait un nombre que le plan a produit

### Task A3 — Étape 5 : Snapshot de l'IA et coach (E5)
- A3.1 Projection conservée + modèle adverse
- A3.2 Bluff en deux formes
- A3.3 Gabarit de sortie et profil de qualité (l'étage 4 **explique, ne décide pas**)
- A3.4 Revue du coach (cas d'étude)
- A3.5 Magasin des Plays et découverte
- A3.6 Mémoire du deck (en dernier)
- A3.7 Trancher **Q12** (conservation du modèle adverse / données personnelles)

*Hors v1, déjà nommés dans la roadmap : profondeur épistémique 2, déviation délibérée, calibration par auto-jeu, Bo3.*

---

## Axe B — Replay, What-If et batch d'analyse (Phase 4)

*L'infrastructure qui rend l'IA consultable : le joueur relit, compare, comprend.*

### Task B1 — ReplayEngine
- B1.1 Contrat Core `ReplayEngineInterface` (même pattern que `GameSimulatorInterface`)
- B1.2 Rejeu d'une séquence de snapshots → état final ; test : le rejeu fidèle redonne exactement la partie historique
- B1.3 Endpoint de navigation (`?sequence=N` existe déjà, `/rollback` existe)

### Task B2 — What-If (branche depuis un snapshot)
- B2.1 Table `game_states.parent_state_id` (branche = enfant d'un snapshot) si pas déjà porté par le schéma
- B2.2 Appliquer un coup alternatif depuis un snapshot + continuer la simulation (graine dérivée, déterminisme de `LinearFeatureScorer` conservé)
- B2.3 Comparer deux lignes de temps : diff d'états + diff de lectures (features) à chaque étape
- B2.4 Exposer la comparaison à l'UI (le coach consomme la même sortie que la décision, §0 guideline)

### Task B3 — Batch d'analyse post-partie
- B3.1 Job/commande `riftbound:game:analyse` : parcourir les snapshots d'une partie et produire l'analyse de chaque décision (stockée, jamais recalculée à la lecture)
- B3.2 Cache par `hash(snapshot) + rules_version` : une même position n'est jamais analysée deux fois
- B3.3 Queue Messenger (le ⚖️ n°2 option A de task-36 : débloqué par un chiffre — ici c'est le volume de batch qui le produit, pas un run)

---

## Axe C — Recherche de coup (expectimax/MCTS), offline d'abord

*Le complément manquant à la chaîne à quatre étages : comparer des lignes **par simulation**, pas seulement par lectures.*

**Décision de cadrage (⚖️ à trancher en ouvrant C1)** : la recherche vit au-dessus de la chaîne existante, elle ne la remplace pas. Les portes (§7.1) s'appliquent avant toute recherche ; le scoreur reste l'évaluation de feuille ; les poids `measured` restent le vocabulaire.

### Task C1 — Prototype expectimax offline en PHP
- C1.1 Mesurer le coût d'un pli d'horizon 1 tour (combien de simulations/s sur 1 coup ; publier le chiffre à côté de 1,51 partie/s)
- C1.2 Échantillonnage de l'incertain (main adverse, pioche) par `BeliefService` existant — expectimax Monte-Carlo
- C1.3 Budget borné par coup (ex. N simulations ou T ms), graine dérivée de la position
- C1.4 Sortie : par coup candidat, `{simulations, taux_victoire, variance}` — le niveau statistique d'explication
- C1.5 Confrontation sur les graines de Utrecht (A/B) : politique actuelle vs politique + recherche, écart publié même nul

### Task C2 — MCTS (UCT) si C1 est concluant
- C2.1 Arbre avec nœuds d'information (estimation progressive si le budget le justifie, sinon UCT simple)
- C2.2 Réutilisation d'arbre entre coups consécutifs d'une même partie (si les snapshots le permettent sans tricher)
- C2.3 Comparaison expectimax vs MCTS à budget égal (le même nombre de simulations, graines partagées)

### Task C3 — Passage en partie locale (conditionnel, confort à l'écran)
- C3.1 Chiffrer le délai acceptable **à l'écran** en partie locale contre un CPU : le projet étant offline, la contrainte est le confort (secondes par coup), pas une latence réseau — un coup de CPU qui réfléchit 2-3 secondes est acceptable, 30 secondes ne l'est pas
- C3.2 Si PHP ne tient pas ce délai à l'écran → c'est un **déclencheur de l'Axe E**, avec le volume de batch (B3/F) ; ne pas optimiser avant d'avoir mesuré

---

## Axe D — Explicabilité à trois niveaux

*Vous avez le niveau décomposition (`decisive()`, contributions) et la provenance des poids. Manquent les niveaux statistique et contrefactuel.*

### Task D1 — Niveau statistique (dépendant de C1)
- D1.1 Format d'explication enrichi : `meilleur_coup + alternatives[]` avec taux, variance, nombre de simulations
- D1.2 Le journal des décisions (existant) étendu : à chaque décision, le classement des alternatives

### Task D2 — Niveau contrefactuel (dépendant de B2)
- D2.1 "Si tu avais joué X" : la contre-ligne simulée, avec la lecture qui a divergé en premier
- D2.2 Gabarit de sortie unique : le coach (E5, A3.3) consomme exactement ce format — un seul format pour le temps réel et la revue

### Task D3 — Règles déclenchées
- D3.1 Petites heuristiques d'annotation par coup ("échange favorable", "létal", "réponse à la fenêtre") évaluées pendant la simulation
- D3.2 Test : une annotation ne décide jamais ; elle n'explique que ce que le calcul a fait

---

## Axe E — Débit et extraction native (conditionné par un chiffre)

*Rien ne bouge tant que le débit PHP suffit aux axes A-D. Tout ce qui précède produit les chiffres qui décident.*

### Task E1 — Mesure et optimisation PHP (toujours en premier)
- E1.1 Benchmark standardisé du simulateur (parties/s, déjà 1,51 ; ajouter simulations/coup et mémoire/parte)
- E1.2 Profilage de la boucle chaude (état en arrays plutôt qu'objets, abstractions de la boucle, JIT) — cible ×2 à ×5
- E1.3 Publier le tableau : coût par axe (B3, C1, C2, D) selon débit actuel et optimisé
- E1.4 **Parallélisme trivial avant toute réécriture** : le projet est offline et le batch est embarrassant — un cœur = un worker = un bloc de graines. Un processeur moderne à 8 cœurs rend ~12 parties/s (8 × 1,51) **sans toucher au moteur** : c'est le levier ×8 le moins cher du plan, à écrire une fois dans les commandes de campagne (un pool de processus CLI, pas de service)
- E1.5 **Invalidation ciblée, pas globale** : un diff de règlement (tous les ~3 mois par jeu, avec nouvelles cartes et nouvelles mécaniques) n'invalide que ce que **les règles touchées** concernent (H4) : re-mesurer les cellules de matchups touchées, pas la matrice entière ; ré-ingérer les cartes nouvelles, pas le corpus. La charge de recalcul se pilote par le périmètre du diff, pas par "tout refaire"

### Task E2 — Décision d'extraction (⚖️ numéroté)
- E2.1 Critère d'ouverture (projet **offline**) : un volume de batch (B3/D/F : campagnes de simulation, matrices de matchups, dataset de mining) que PHP ne tient pas **en temps humain raisonnable** *même parallélisé et ciblé* (E1.4 + E1.5), ou un délai à l'écran en partie locale (C3) dégradé au-delà du confort. **L'argument de la cadence est le principal candidat** : avec des règlements mis à jour tous les ~3 mois sur 3 jeux (nouvelles cartes + nouvelles mécaniques), la charge se répète par cycle et croît avec les corpus ; le jour où un cycle de re-mesure complet (3 jeux) dépasse une session de travail, le natif devient rentable — le chiffre qui le prouve se publie à chaque cycle
- E2.2 Périmètre de la frontière (déjà propre dans le dépôt) : opérations compilées + état sérialisé + poids `measured` traversent ; le natif **interprète les mêmes opérations**, il ne connaît aucun jeu
- E2.3 Choix de langue (Rust recommandé, C++ équivalent), contrat de communication (HTTP+JSON en local, sans état)
- E2.4 Tests croisés de cohérence : mêmes opérations, mêmes graines → mêmes états finaux (la même discipline que le rejeu fidèle de B1.2)

### Task E3 — Portage de la boucle (si E2 tranché)
- E3.1 Interpréteur des opérations structurées en natif
- E3.2 Boucle expectimax/MCTS au-dessus
- E3.3 Parité mesurée : débit natif vs PHP publié dans `.agent/mesures.md` (via le dossier de task, discipline task-62)

---

## Axe F — Mining : tendances, séquences, combos

*L'ambition de départ : découvrir ce que vous n'avez pas identifié. Dépend de B3 (le batch produit le dataset) et de la Phase 5 (l'optimiseur prouve que la mesure marche).*

**Périmètre** : cadres, commandes et formats au Core ; campagnes et résultats **par plugin** — les tables `carte_stats`/`sequences_gagnantes`/`combos_detectes` sont par jeu, jamais partagées. Un combo Riftbound n'a aucun sens en One Piece.

### Task F1 — Dataset de parties
- F1.1 Campagne de simulation batch (styles variés : politique par défaut, vecteurs mesurés, politiques délibérément différentes pour la diversité)
- F1.2 Logging intégral : état initial, coups, graines, résultat — dans le même schéma que les snapshots (`simulated = true`, `run_id`)
- F1.3 Versionner par `rules_version` (les patterns meurent à chaque diff de règles ; task-47 s'applique)

### Task F2 — Extraction
- F2.1 Stats de cartes : winrate par carte, par tour de jeu, par archetype
- F2.2 Séquences : patterns d'ordre de coups surreprésentés dans les parties gagnantes
- F2.3 Synergies : co-occurrence dans les decks gagnants ; gain conjoint > somme des gains séparés (définition statistique d'un combo)
- F2.4 Arbre de décision lisible (profondeur 3-4) sur features existantes → règles quasi-verbales ; validation : redécouvre-t-il des combos connus de la communauté ?

### Task F3 — Retour dans le dépôt
- F3.1 Tables pré-calculées (`carte_stats`, `sequences_gagnantes`, `combos_detectes`)
- F3.2 Le coach et le deck-builder consomment ces tables ; le LLM (traducteur, jamais source de vérité) les raconte

## Axe G — Archétypes de deck et matchups (appris, pas déclarés)

*Aggro, Contrôle, Midrange, Combo, Ramp, Tempo... Les grandes familles existent dans tous les TCG, mais leur définition concrète varie par jeu. Objectif : pour chaque deck, **déterminer son archétype et sa façon de jouer contre chaque autre archétype**, non pas à la main, mais par la mesure — simulations et analyses de parties. Dépend de F1 (le dataset) et s'appuie sur `DeckKnowledge`/`GamePlan` déjà compilés.*

**Périmètre** : la taxonomie et les matchs sont **par plugin** ; le Core ne fournit que le cadre (contrat de classification, formats, commandes). "Aggro" Riftbound et "Aggro" One Piece partagent le nom, pas les lectures.

**Les pièces d'identité varient par jeu, et la signature doit les exposer** : Riftbound joue autour d'une **Legend et d'un Champion**, One Piece d'un **Leader**, Cyberpunk de **trois Legends**. Ces pièces ne sont pas des cartes comme les autres : elles imposent le plan du deck avant la première carte jouée. La classification ne les hardcode donc jamais — chaque plugin déclare ses **pièces d'identité** (contrat Core `DeckIdentityInterface` ou équivalent) et le classificateur les reçoit comme des entrées de signature à part entière : le Leader One Piece pèse sur l'archétype différemment du trio de Legends Cyberpunk, et le cadre n'a pas à savoir pourquoi.

### Task G1 — Signature de deck (features de classification)
- G1.1 Signatures mesurables par deck, issues de ce qui est déjà lu : courbe de coûts, ratio de réponses, vitesse de mise en pression, ressources économisées, rapport dégâts/durée moyenne des parties simulées
- G1.2 Les signatures viennent des **parties simulées** (F1), pas du texte du deck : c'est la façon de jouer qui classe, pas la liste de cartes
- G1.3 Contrat Core `DeckClassifierInterface` + implémentation Riftbound
- G1.4 Signatures des **pièces d'identité** déclarées par le plugin (Legend/Champion Riftbound, Leader One Piece, trio de Legends Cyberpunk) : leur rôle dans les parties simulées est une entrée de signature à part entière, fournie par le plugin — le Core ne connaît ni Legend ni Leader

### Task G2 — Détection d'archétypes (non supervisé d'abord)
- G2.1 Clustering des decks sur leurs signatures (le nombre de familles émerge des données ; k-fixé seulement si le clustering ne sépare pas)
- G2.2 Nommer les clusters par leurs signatures dominantes ("aggro" = pression rapide et partie courte ; "contrôle" = réponses tardives et partie longue) — le nom est une **lecture de la mesure**, pas une opinion
- G2.3 Vérification : les clusters retrouvent-ils les familles que la communauté du jeu nomme déjà ?
- G2.4 Si un cluster résiste aux familles connues, c'est exactement le genre de découverte que l'Axe F cherche — le publier, ne pas le forcer dans une case

### Task G3 — Matrice de matchups
- G3.1 Campagne batch croisée : chaque archétype contre chaque autre, graines partagées par cellule (comparabilité, discipline des blocs de graines)
- G3.2 Matrice de winrate archétype A × archétype B, avec intervalle (nombre de parties par cellule publié)
- G3.3 Écart type par matchup : les cellules serrées sont dites serrées, pas départagées

### Task G4 — Playbook de matchup (le retour dans l'IA)
- G4.1 Pour chaque cellule de la matrice : **comment** l'archétype gagne et perd (séquences discriminantes, issues de F2) — le plan de jeu s'adapte à l'archétype adverse détecté
- G4.2 Alimente l'étage 3 de la comparaison (mémoire du deck, §7.3) et les plans (E4) : un deck aggro contre un contrôle n'a pas le même horizon ni les mêmes portes qu'en miroir
- G4.3 Détection de l'archétype adverse **en cours de partie** : au fur et à mesure des coups observés, la croyance sur l'archétype adverse se resserre (`BeliefService` existant, deuxième usage de la même brique)
- G4.4 Le coach (E5) raconte le matchup : "ton deck est X, il joue Y, la matrice dit que cette ligne est celle qui gagne" — même format de sortie, toujours traducteur
- G4.5 Le playbook du matchup alimente le **sous-plan adverse** de A2.5 : détection de l'archétype adverse en partie ⇒ choix du sous-plan, et le coach peut dire *pourquoi* un coup de construction accepte une perte locale ("il réserve pour la fenêtre du tour 4 que ton playbook gagne")
- G4.6 **Le scoreboard des inversions** : la campagne de matchups publie, par archétype × contexte, la fréquence des comportements contre-intuitifs (aggro qui défend, contrôle qui attaque) et leur taux de succès ; si l'agressivité d'un archétype varie selon le matchup au point d'inverser son identité de jeu, c'est une **découverte à publier**, pas une anomalie à lisser — c'est la mise en évidence recherchée : un comportement et un choix **calculé, compris et identifié face à un contexte**, pas une exécution docile du stéréotype de l'archétype

### Task G5 — Boucle de validation
- G5.1 A/B mesuré : IA avec playbook de matchup vs IA sans, sur les mêmes graines ; écart publié même nul
- G5.2 Sensibilité : la classification d'un deck est-elle stable quand trois cartes changent ? (la frontière aggro/midrange est floue par nature, la sortie doit porter son incertitude)

---

## Cadrage physique — où vivent les plans, sous-plans et playbooks

### Tables (schéma doctrine du dépôt : chaque entité a sa migration avant tout service)

- **`deck_plan`** — un plan par deck : `deck_id`, `rules_version`, `plan_version`, `provenance` (`design`/`measured`, même enum que les poids), portefeuille (réservations, horizon, frein à l'oscillation), horodatage du run qui l'a produit
- **`deck_plan_matchup`** — le sous-plan par archétype adverse : FK `deck_plan`, FK archétype (issu de G2), stratégie, seuils d'adaptation
- **`deck_plan_playbook`** — les cartes et combos victorieux du sous-plan : FK `deck_plan_matchup`, référence carte (corpus du plugin), séquence (issue du mining F2), `confidence` (nombre de parties mesurées)
- **`archetype`** — par jeu, issu du clustering G2 : `game_id`, nom, signatures, `rules_version`

### Doctrine d'invalidation (le cœur du cadrage)

1. **Lecture** : un plan est servi uniquement si `deck_plan.rules_version` == la version courante du jeu ; sinon refus explicite, jamais de service dégradé silencieux
2. **Diff de règlement** (task-47) : la version avance ⇒ les plans `design` sont **reconstruits** (ils sont dérivés), les plans `measured` sont **invalidés et relancés** (une mesure ne se reconstruit pas, elle se refait — même stance que `WeightUpdater` et ADR 0090)
3. **Un run de même nom écrase** : stance de l'import et du dériveur ; un plan dérivé se reconstruit, deux plans de même nom rendraient ambigu ce qu'une partie a joué
4. **Le snapshot cite `plan_version`** : rejouer une partie historique rejoue le plan qui existait *ce jour-là*, pas celui d'aujourd'hui
5. **Frontière** : ces tables vivent côté Core (schéma générique), leur contenu est produit par les plugins ; aucune colonne ne nomme un jeu

---

## Axe H — Traçabilité du règlement : un test fonctionnel par point de règle

*Le règlement n'est pas un AST exécutable (le moteur n'interprète pas les règles en jeu — doctrine existante) ; il est la source de vérité qui **traque** le moteur. Chaque point de règle a son test fonctionnel avec sa référence, et ce test valide la règle — ou la fait rougir.*

### Task H1 — Le test fonctionnel ancré à sa règle
- H1.1 Convention de nommage : chaque test cite sa règle dans son nom ou son docblock (`Rule4151Test`, `@rule 415.1`), comme les features citent déjà leurs règles (`might` 142.4.b)
- H1.2 Le test valide le **comportement**, jamais la formulation : une action du moteur, un état attendu ; reformuler la règle en assertion serait une tautologie qui ne détecterait que les coquilles
- H1.3 Deux faces par règle, quand les deux ont un sens : la face positive (le moteur fait ce que la règle autorise) et la face de refus (le moteur refuse ce que la règle interdit) — le grain d'un refus est déjà une doctrine du dépôt
- H1.4 Les définitions et règles structurelles qui ne se testent pas seules se testent **via** les mécaniques qui les consomment ; le lien se déclare quand même, pour que la couverture les compte
- H1.5 **Structure des répertoires** (venue de projets antérieurs, reprise telle quelle) : un répertoire racine de tests fonctionnels par règlement, **un sous-répertoire par chapitre**, **un fichier par groupe de règles** du chapitre, et un répertoire `Utils/` qui porte un **`context_*.json` par test** (l'état d'entrée — même rôle qu'un snapshot en fixture, H3) ; chaque test porte son annotation de point de règle (`@rule` ou attribut), jamais le nom du fichier seul

### Task H2 — La matrice règle ↔ code ↔ test
- H2.1 Extraction : chaque citation de règle (test, feature, mécanique, doc) alimente la matrice — la même extraction sert à l'explicabilité et aux diffs (H4)
- H2.2 Rapport de couverture : `règle → {implémentée par, testée par, lue par}` ; la question "règle oubliée ou non pertinente ?" devient lisible, et une règle sans témoin se tranche **à l'écrit** (le miroir de task-50 effects coverage, côté règlement)
- H2.3 Ligne rouge CI : une mécanique qui cite une règle sans test fait rougir la suite ; une nouvelle règle ingérée sans test fait rougir le rapport

### Task H3 — Contextes et fixtures par règle
- H3.1 Les `context_*.json` du répertoire `Utils/` (H1.5) sont des **états d'entrée** : un test ne rejoue jamais une partie entière, il démarre à la position qui parle (même stance que task-242 : partir d'un état enregistré)
- H3.2 Le contexte cite la règle qu'il sert, et il est **réutilisable entre tests du même point** ; la matrice (H2) compte les contextes comme elle compte les fixtures
- H3.3 Un contexte référencé par un test reste stable : le modifier, c'est modifier le sens du test — donc un changement de contexte est un commit visible, pas un ajustement silencieux

### Task H4 — Diff de règlement ciblé
- H4.1 À un diff (task-47), l'ancre stable de chaque règle dit *laquelle* a changé, donc quels tests, features et poids `measured` sont invalidés : `rules_version` devient une **liste de règles touchées**, pas seulement un numéro
- H4.2 Publication : chaque diff sort avec son tableau d'impact (tests rouges attendus, mécaniques à relire, mesures à refaire)

---

## Ordre de dépendance (résumé)

1. **A1 (E3)** → socle : rien ne se construit sur un évaluateur non fermé
2. **A2 (E4), A3 (E5)** en parallèle de **B1-B2** (le replay/what-if ne dépend pas des plans)
3. **B3** dès que B1 tient (le batch donne le dataset F1 et le cache D)
4. **C1** après A1 (l'évaluation de feuille doit être stable) ; **C2/C3** selon résultats
5. **D1** avec C1 ; **D2** avec B2 ; **D3** indépendant, petit
6. **E1** en continu ; **E2/E3** uniquement sur chiffre
7. **F** après B3 + Phase 5 ; c'est le lot le plus long, il vit de volume
8. **G** après F1 (signatures mesurées sur parties simulées) ; G3/G4 s'appuient sur la matrice et alimentent en retour E4 (plans) et l'étage 3 de la comparaison
9. **H** en continu, dès l'ingestion d'un règlement (H1/H2 portent sur l'existant, H4 s'active à chaque diff) ; indépendant des axes IA, il les sert tous (explicabilité H2.1, invalidations H4.1)

**Validation de la frontière multi-jeux** : chaque axe est livré "contrat Core + implémentation Riftbound" ; la preuve que la frontière tient arrive quand un second jeu (Cyberpunk ou One Piece, selon ce qui sortira des placeholders) consomme le même outillage **sans qu'une ligne du Core ne bouge**. C'est un critère de fermeture, pas une étape : la première task qui l'exige est celle qui le constate.

## Mis de côté (nommés, avec débloqueur)

- **RL / auto-jeu pour calibration** : cité hors v1 par la roadmap ; débloqué par E3 (pas de RL sur une boucle PHP)
- **Recherche en partie locale (CPU)** : débloquée par C3 (confort à l'écran) → E2 ; en offline, la recherche offline (batch, revue) reste la voie principale
- **Profondeur épistémique 2, Bo3, déviation délibérée** : déjà nommés dans `.agent/roadmap.md`, inchangés