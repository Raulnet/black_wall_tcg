# Domaine IA et Optimiseur

Toutes les classes de ce domaine respectent les limites de `.agent/conventions.md`
(méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10
dépendances par constructeur). `AiEngine` en particulier, qui orchestre plusieurs
services, doit rester un point d'entrée fin — déléguer, ne pas accumuler de logique.

## Architecture de l'IA

L'IA est composée de trois couches qui communiquent :

### 1. BehaviorTree (`Core/AI/BehaviorTree/`)

Arbre hiérarchique de nœuds qui structure la prise de décision :

- `SelectorNode` — essaie ses enfants jusqu'au premier succès
- `SequenceNode` — tous les enfants doivent réussir (logique ET)
- `ConditionNode` — évalue une condition sur le `GameState`
- `ActionNode` — exécute une action et retourne succès/échec

Priorité de l'arbre (de haut en bas) :
1. Coup létal disponible → attaque létale
2. Danger de mort → action défensive
3. Combo activable → séquence de combo
4. Action selon archétype de deck
5. Coup par défaut (meilleur score disponible)

### 2. CardScorer (`Core/AI/Scoring/`)

Calcule la valeur contextuelle d'une carte selon la formule :
```text
score = base_score × phase_modifier (early / mid / late) × board_modifier (board vide, board adverse menaçant...) × combo_modifier (combo partielle en main) × ai_profile_modifier (agressif, défensif, combo...)
```
Les modificateurs sont stockés dans `heuristic_weights` en base.
Ils sont lus au démarrage de chaque partie et cachés en mémoire pour la durée de la session.

> **État depuis le 2026-08-25 (task-31) : la couche EXISTE, sous un autre nom et sous une autre
> forme, et les deux écarts sont datés plutôt que corrigés en silence.**
>
> **Le nom.** Ce qui est écrit est `Core/Contract/FeatureScorerInterface` et non
> `CardScorerInterface` : ce que ce moteur note est une **action**, pas une carte. Une carte en main
> n'a pas de valeur tant qu'on n'a pas dit ce qu'on en fait, et deux des trois genres notés (une
> cible désignée, une carte défaussée) ne sont pas des coups de carte du tout. Un contrat nommé
> `CardScorer` dont un appel sur trois ne parle d'aucune carte serait un nom faux, et ce dépôt en a
> déjà renommé un pour cette raison (`ai_decision_logs` → `session_decisions`).
>
> **La forme : une SOMME et non un produit**, et le motif est mesurable plutôt qu'esthétique. Sous
> des poids **uniformes** — le seul jeu de poids qu'on ait le droit d'écrire sans mesure — un produit
> rend `base × 1 × 1 × 1 × 1`, c'est-à-dire **la même valeur pour toutes les actions** : la politique
> dégénérerait en « la première de la liste », l'aveu qu'elle est censée pouvoir concurrencer, et le
> ⚖️ n°1 (« le défaut ne changera que sur un chiffre ») n'aurait aucun chiffre à produire. En prime,
> un produit demande un `base_score` par carte que rien ne produit, et un modificateur à zéro
> annulerait quatre lectures non nulles.
>
> **Ce qui est fidèle**, en revanche : les poids sont **injectés** et jamais écrits dans une
> politique (« ne jamais coder de score en dur »), et le Core ne connaît **aucune** notion de jeu —
> les **huit** lectures vivent dans le plugin (`Game/Decision/Scoring/ActionFeature`), chacune citant
> sa règle : `might` (142.4.b), `enemy_controlled` (355.9.b), `contested_battlefield` (190.3.a.1),
> `exhausted` (414.1), `in_combat` (464.2.c), `energy_cost` (163.1), — depuis la task-36 —
> `on_board` (106), et — depuis la task-44 — `might_bonus` (137). ⚖️ n°3 de la task-31, option A.
>
> **La HUITIÈME est entrée pour une raison symétrique de la septième** (task-44, ⚖️ n°1, option A) :
> celle-là rendait exprimable un **ordre de genres**, celle-ci rend distinguables deux actions du
> **même** genre. Les sept d'avant lisent un `[Equip]` (818) et un « *exhaust : draw 1* » portés par
> la même carte avec un vecteur **identique** — même Might, même contrôleur, même épuisement, même
> Location, même coût —, donc un profil pouvait préférer l'un à l'autre sans jamais le faire *pour
> ce qu'il fait*. Elle passe le test d'entrée ci-dessous sans indulgence : le `LayersResolver` somme
> déjà les Might Bonus des cartes attachées (137.3) depuis la task-30.
>
> **La septième porte ce que `ORDER = [Play, Move]` codait en dur**, et elle a été ajoutée pour
> qu'un vecteur puisse **exprimer** l'aveu : un poids négatif sur `on_board` dit « poser avant
> bouger », un poids positif dit le contraire, et aucune politique n'avait jamais pu dire ni l'un ni
> l'autre. Sa polarité lit la scission 106 (`ZoneId::isOnBoard()`) et **n'a pas été choisie pour son
> effet** — la nommer `in_hand` aurait amélioré la mesure sous des poids uniformes en cachant une
> opinion dans le nom d'une lecture.
>
> **Une feature est une LECTURE, un poids est une OPINION** — c'est la frontière qui décide de ce qui
> a le droit d'entrer dans ce vocabulaire. Le test d'entrée est « *le moteur fait-il déjà cette
> lecture pour une raison de règle ?* » ; « cette carte est-elle bonne » n'y répond pas.
>
> **Le profil `uniform` est le seul comparable aujourd'hui** : tous ses poids valent 1, ce qui n'est
> pas un défaut mais une **absence de choix**. Les quatre profils ci-dessous ne le sont pas — voir
> l'encadré qui les accompagne.

### 3. DecisionLogger (`Core/AI/Decision/`)

> **État : la table existe, sous un autre nom, et n'a que la moitié de ces champs.**
> `session_decisions` (`src/Core/Session/`) consigne déjà chaque décision — l'action retenue, les
> alternatives offertes, et la stratégie qui a répondu — pour les sièges **CPU comme humains**,
> d'où son nom : le tiroir de la vue de jeu suit les deux. Ce qui manque est ce qui suppose un
> moteur de score : le **score** de chaque alternative et le modificateur déterminant, qui
> arriveront avec `CardScorer` et `HeuristicWeight`. Voir `.agent/database.md`.
>
> **⚠️ LA SECONDE MOITIÉ EST ARRIVÉE LE 2026-08-25 (task-31, ⚖️ n°2)** : `session_decisions.detail`
> porte `scores`, une entrée par alternative avec son score et sa lecture déterminante. La clef est
> **absente** — jamais `{}` — quand la politique ne note pas, donc le profil par défaut n'écrit rien
> et une partie antérieure se relit à l'octet près. Mesuré : ~366 octets pour la décision la plus
> large d'une partie. Le contrat complet est dans `.agent/database.md`.

Produit un `AiDecisionLog` pour chaque action, contenant :
- l'action choisie et son score final
- toutes les alternatives évaluées et leur score
- la raison principale du choix (quel modificateur a été déterminant)
- le contexte complet au moment de la décision

## Profils de comportement (AiProfile)

Chaque profil modifie le comportement global de l'arbre :

| Profil    | attack_threshold | risk_tolerance | preferred_phase |
|-----------|-----------------|----------------|-----------------|
| Agressif  | 0.3             | 0.8            | early           |
| Défensif  | 0.7             | 0.2            | late            |
| Midrange  | 0.5             | 0.5            | mid             |
| Combo     | 0.6             | 0.4            | mid/late        |

> **Ces quatre profils sont en BASE depuis le 2026-08-25 (task-31, tranche 2), étiquetés `design`,
> et ils ne pondèrent que DEUX des huit lectures.** Ce tableau publie trois valeurs par profil dont
> **deux seulement sont des nombres** : `attack_threshold` est posé sur `in_combat` (464.2.c, « à
> quel point ce profil engage »), `risk_tolerance` sur `contested_battlefield` (190.3.a.1, le seul
> lieu où un coup puisse être puni), et `preferred_phase` sur **rien** — « early » n'est pas un
> nombre, et en fabriquer un serait le seuil choisi que ce fichier interdit deux sections plus bas.
>
> **Les SIX autres lectures leur sont ABSENTES**, et l'absence est la réponse : ce tableau n'en
> dit rien, donc elles ne contribuent pas. En dériver six par une formule aurait été de l'invention
> habillée en dérivation — et c'est ce qui fait qu'une lecture de PLUS au vocabulaire ne les touche
> pas : `might_bonus` (task-44) leur est absente comme les cinq autres l'étaient déjà.
>
> **La conséquence est assumée** : ces profils jugent peu et produiront beaucoup d'ex æquo, donc
> beaucoup de départages par l'ordre de l'offre — c'est-à-dire beaucoup de `first_*` déguisé. C'est
> ce que « de conception » veut dire. **Seul `uniform` est comparable** ; un écart mesuré entre l'un
> de ces quatre et lui serait l'écart d'un goût, pas d'une stratégie.
>
> **Les trois colonnes ci-dessus n'existent PAS en base**, et c'est une décision : elles règlent le
> `BehaviorTree`, qui n'a aucune implémentation. `risk_tolerance` est la plus tentante — 
> `.agent/plan-de-deck.md` lui confie « jusqu'où creuser » au mulligan — et reste dehors pour la même
> raison ; ce qui la débloquerait est un `--criterion` sur `riftbound:mulligan:oracle`. Détail :
> `src/Core/AI/Entity/AiProfile.php` `#ce-qu-elle-ne-porte-pas`.

## DeckProfile

Calculé une fois avant la partie par `DeckAnalyzer` (implémenté par chaque plugin).
Contient : archétype, vitesse (0.0→1.0), courbe de mana, couleurs dominantes, combos détectées.

Le profil IA et le profil de deck interagissent — un deck aggro joué par une IA défensive
produira un comportement sous-optimal intentionnel (simulation d'un joueur "mal aligné").

## Valeur dynamique des cartes

La valeur d'une carte n'est JAMAIS statique. Elle dépend de :
- La phase de jeu (early/mid/late, déterminée par le numéro de tour)
- L'état du plateau (board vide, créatures menaçantes en face...)
- Les cartes en main (combos partielles)
- Le profil IA actif

Ne jamais coder de score en dur dans le code PHP — toujours passer par `HeuristicWeight`.

> **Tenu depuis le 2026-08-25, et vérifiable au grep** : les trois politiques `best_score` ne
> contiennent aucun littéral numérique, leurs poids sont **injectés** (`SeatWeights`), et la source
> de ces poids est `heuristic_weights`. Ce que la table ajoute à la règle est la colonne
> `provenance` : un poids qui n'a pas été réglé contre un taux de victoire le **dit**, plutôt que de
> se faire passer pour un qui l'aurait été (`.agent/database.md`).

## Optimiseur génétique (`Core/Optimizer/`)

Processus offline, déclenché via Symfony Messenger.

> **État depuis le 2026-08-26 (task-36) : il EXISTE, et il est SYNCHRONE.** `riftbound:ai:optimize`
> écrit un `OptimizerRun`, sa courbe (`heuristic_snapshots`) et un `AiProfile` dont chaque poids
> porte `provenance: measured` — le premier de ce dépôt. Les sept points de l'algorithme ci-dessous
> sont écrits, à deux écarts près, tous deux datés.
>
> **Messenger n'est PAS là** (⚖️ n°2 de la task-36, option A) : un run par défaut coûte 576 parties,
> soit ~3,5 min, c'est-à-dire une commande qu'on lance et qu'on regarde. Le jour où un run dépassera
> une session de travail, c'est ce chiffre-là qui le dira. Une infrastructure sans mesure de son
> besoin est ce que ce dossier refuse partout ailleurs.
>
> **Le point 2 dit « chaque individu contre les autres » et ce n'est PAS ce qui est écrit** : chaque
> individu joue contre le **profil par défaut du plugin** (`deck_plan`, donc les politiques d'aveu),
> jamais contre ses pairs. C'est la question que la task-31 a laissée ouverte — *quel vecteur bat
> `first_play_then_first_move` ?* — et un tournoi entre individus y aurait répondu par un classement
> relatif dont rien ne dirait s'il vaut mieux que l'aveu. Le jour où un round-robin arrivera, ce sera
> une seconde aptitude et non un remplacement.
>
> **Le point 3 est le taux de victoire SEUL** (⚖️ n°3, option A). La longueur est mesurée et publiée
> à côté (`heuristic_snapshots.average_turns`), et elle ne pèse dans aucun tri : « une victoire plus
> courte vaut mieux » est une opinion que rien n'a mesurée, et que `.agent/mesures.md#duree-cpu-16`
> contredit même sur une paire à retrait.
>
> **Ce qui fait jouer les individus est un simulateur SANS BASE**, écrit à côté de
> `{jeu}:game:measure` et non à sa place (⚖️ n°1, option A) : il traverse le **même** `advance()`,
> avec deux collaborateurs d'écriture remplacés par configuration, et rend 1,51 partie/s contre
> 0,284. Ce qu'il **renonce** à savoir est ce qui l'empêche de remplacer la mesure : aucun snapshot,
> aucun journal, donc aucune des colonnes que `game:measure` en tire.
>
> **Et le premier run réel a trouvé quelque chose que le cadrage n'avait pas prévu** : partant
> d'`uniform` (tous les poids à +1), une mutation d'écart-type 0,35 ne franchit zéro qu'à ~3σ, donc
> la recherche ne peut pas atteindre la région où un poids **négatif** exprime « poser avant
> bouger ». Une courbe plate n'y était pas un manque de générations mais un **pas trop court**, et
> `--mutation` est exposée pour ça. Le résultat mesuré se lit dans `.agent/mesures.md#duree-cpu-36`.
>
> **⚠️ ET LE SECOND PASSAGE (task-44, tranche 2, 2026-08-30) A BATTU L'AVEU** — `lux-v3`, 17-13 et
> 9-21 sur graines vierges contre 16-14 et 1-29 — **sans que le défaut change**, pour une raison qui
> n'est pas une mesure : un défaut ne peut pas nommer un profil `measured`, qu'aucune base fraîche
> ne porte. Le raisonnement complet et les deux vecteurs sont dans `.agent/mesures.md#duree-cpu-44-2`.
>
> **Deux choses que ces deux runs ajoutent à l'algorithme ci-dessous, et aucune n'y change une
> ligne** : le poids `on_board` **négatif** est retrouvé une seconde et une troisième fois (−1,73 et
> −4,18), donc ce n'est pas un accident de la task-36 ; et le **transfert** rend le résultat inverse
> de l'attendu — le vecteur réglé sur une paire bat, **sur l'autre paire**, celui qui y avait été
> réglé. Une aptitude sur huit graines ne distingue donc pas deux vecteurs, ce que
> `#le-taux-du-run-est-optimiste` annonçait d'un run isolé et qui vaut aussi entre deux.

### Algorithme :
1. Générer N individus (chacun = un jeu de poids `HeuristicWeight`)
2. `GameSimulator` fait jouer chaque individu contre les autres
3. Mesurer le taux de victoire de chaque individu
4. Garder les K meilleurs, générer N-K nouveaux par croisement/mutation
5. Répéter pour G générations
6. Appliquer les meilleurs poids via `WeightUpdater`
7. Archiver dans `HeuristicSnapshot`

### Important :
- L'optimiseur utilise des effets PHP pré-compilés, PAS les scripts Lua, pour la performance
- Chaque run est tracé dans `OptimizerRun` avec le taux de victoire par génération — **écrit**
- On peut revenir à n'importe quelle génération via `HeuristicSnapshot` — **écrit**, et ce n'est pas
  de l'archivage : un run dont on ne verrait que la fin ne dirait pas si le vecteur retenu est le
  fruit de huit générations ou le premier tirage que rien n'a battu
- Les runs sont isolés par `game_id` + `name`, et portent la **paire de decks** contre laquelle ils
  ont réglé. `ai_profile_id` y est aussi (le profil qu'ils écrivent) ; `deck_archetype` **non** —
  rien ne dérive d'archétype aujourd'hui (`.agent/plan-de-deck.md`, la taxonomie à cinq axes), et
  une colonne qui nommerait un fait que personne ne produit serait un champ toujours vide
- **Le déterminisme est une propriété testée** : tout le hasard vient d'un `Randomizer` dérivé de la
  graine du run par opération nommée, donc deux runs de même graine sont le même run — sans quoi
  `provenance: measured` certifierait un nombre que personne ne sait refaire

## Replay et What-If

`ReplayEngine` peut recharger n'importe quel `GameSnapshot` et rejouer depuis ce point.
Utilisé pour :
- Analyser les décisions de l'IA (interface joueur)
- Cibler l'entraînement de l'optimiseur sur les moments critiques
- Permettre au joueur de tester des décisions alternatives
