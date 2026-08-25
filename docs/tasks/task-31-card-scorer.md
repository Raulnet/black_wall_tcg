# Task 31 — `CardScorer`, la première politique qui JUGE

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Couche IA (`.agent/ai.md`), **trois
tranches plus une mesure**, deux tables qui gagnent un écrivain (`ai_profiles`, `heuristic_weights`),
zéro règle de jeu nouvelle, zéro CSS. Huitième et dernière des suites : un score ne mesure quelque
chose que sur un moteur qui laisse jouer assez de cartes, et les six tasks précédentes en ouvrent.

## Le fait

Toutes les politiques CPU de ce moteur sont des **aveux** nommés : `first_play_then_first_move`,
`first_legal_target` (vise volontiers une amie), `pass_always`, `pass_focus_always`,
`first_card_in_hand`, `most_runes_ready`, et `never_activates` après la task-29. Cinq remesures de
suite ont fini par la même phrase — « *rien ici ne juge la politique ; comparer deux politiques
demandera un `CardScorer`* ». `.agent/ai.md` décrit la couche :
`score = base × phase × board × combo × profil`, poids dans `heuristic_weights`, **jamais un score
en dur**, réglés contre un taux de victoire mesuré.

## Références

- `.agent/ai.md` (la couche, les quatre profils, « ne jamais coder de score en dur »),
  `docs/PROJECT_GUIDELINES.md` (déterminisme, pas d'LLM, seuils mesurés).
- `session_decisions.alternatives` — parmi quoi chaque siège a choisi : la donnée qui rend un
  choix comparable (`.agent/database.md`).
- `riftbound:game:measure` — 30 graines, une paire, la suite des longueurs graine par graine.
- `ResolvedSeatProfile::policyFor()` — un profil complet, une politique par genre d'attente
  (⚖️ task-07 : un mot, un profil).
- `resources/deck-baseline/` — la seule forme de seuil autorisée : une position dans une
  distribution mesurée, jamais une note.
- `.agent/moteur.md#duree-cpu-23-2`, `#duree-cpu-23-4` — les deux paires où une politique qui ne
  juge rien a gaspillé un `+2` et un `[Assault 3]` sur une amie au repos.

## Existant

Les tables `ai_profiles` et `heuristic_weights` (écrites, sans écrivain), le journal, la mesure, le
résolveur de profil. Ce qui n'existe pas : une fonction `(Boardgame, action) → score`, un profil
qui la nomme, une mesure à deux profils.

## Spécification

### Tranche 1 — le score sans poids

`CardScorer` comme fonction **pure** `(Boardgame, action, poids) → float`, avec des **features**
rule-grounded et un vecteur de poids **injecté** ; le premier profil est `uniform` (tous les poids
à 1), ce qui rend la politique `best_score` **mesurable contre `first_*`** sans qu'aucun poids
ait été choisi. Features candidates, chacune une lecture du plateau que le moteur fait déjà : Might
de la cible (142.4.b), amie ou ennemie, Battlefield contesté ou non (190.3), coût restant après le
coup, unité au repos ou en Combat. **Aucun seuil.** Une politique `best_score:{profil}` par genre
(Main Phase, cible, choix), chacune nommée, l'égalité de score départagée par l'ordre de l'offre
(l'aveu qui reste, dit).

### Tranche 2 — `ai_profiles` et `heuristic_weights` ont un écrivain

Fixtures pour les quatre profils de `.agent/ai.md`, lecture au démarrage de la partie, cache pour
la session, `behaviour` qui nomme le profil. Le Core stocke sans lire ; le plugin possède la liste.

### Tranche 3 — la boucle de mesure

`riftbound:game:measure --behaviour1=… --behaviour2=…` compare deux profils sur les mêmes graines ;
le tableau graine par graine dit si l'issue bouge. C'est le **temps 2** du cycle du plan appliqué
au jeu entier, et l'intrant de l'optimiseur génétique (phase 5) — qui n'est pas dans cette task.

## Décisions ⚖️

### ⚖️ n°1 — le profil par défaut

`deck_plan` devient-il `best_score:uniform` en Main Phase, ou garde-t-il
`first_play_then_first_move` tant qu'aucune mesure ne dit que le score fait mieux ?
**Recommandation : garder l'aveu par défaut jusqu'à la mesure de la tranche 3** — le projet change
un défaut sur un chiffre, jamais sur une intuition.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — la place du score dans le journal

`.agent/ai.md` promet le score de chaque alternative et le modificateur déterminant dans
`session_decisions`. Les écrire dans `detail` (Core stocke sans lire, contrat tenu) ? C'est une
croissance de la table — à confirmer, avec le coût mesuré (lignes × alternatives).

**Tranché (Raulnet, 2026-08-25) : A — dans `detail`, coût mesuré et publié.**

### ⚖️ n°3 — les features sont-elles du plugin ou du Core ?

`.agent/ai.md` met `CardScorer` dans `Core/AI/Scoring/` et `RiftboundCardScorer` dans le plugin.
Une feature lit une règle (« contesté », « Might »), donc elle est **plugin** ; le Core ne porte
que la forme (`(features, poids) → score`) et le contrat. **Recommandation : le contrat au Core,
toutes les features dans le plugin.**

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

Une paire mesurée sous deux profils, publiée avec l'écart : `best_score:uniform` contre `first_*`
sur Lux/Garen et sur une paire choisie pour la cible (`Lee Sin`/`Garen`, où le +2 de `Discipline`
ne servait qu'à une amie au repos ; `Zed Look At The Moves`/`Garen` pour `Cleave`). Le résultat
peut être « **pas mieux** » — c'est une mesure, et elle se publie telle quelle.

## Hors périmètre — nommé

L'optimiseur génétique (phase 5), le `BehaviorTree`, `.rb-bd__waiting` (« l'IA calcule » — aucun
calcul asynchrone n'existe encore), `SearchEngine` (Maxn/Expectiminimax), `against` (le plan
qu'on croit affronter).

---

## Tranche 1 — livrée (2026-08-25)

### Livré

**Au Core, la FORME d'un score et rien du jeu** (⚖️ n°3, option A) :
`Core/Contract/FeatureScorerInterface` (`(features, poids) → score`, plus `decisive()`) et son unique
implémentation `Core/AI/Scoring/LinearFeatureScorer`. **Aucun numéro de règle, aucun nom de feature,
aucune valeur par défaut** dans ces deux fichiers — la frontière se vérifie au grep, comme celle de
`CLAUDE.md`.

**Au plugin, six lectures fermées** — `Game/Decision/Scoring/ActionFeature`, chacune citant sa règle
et son lecteur existant : `might` (142.4.b, le `LayersResolver`), `enemy_controlled` (355.9.b),
`contested_battlefield` (190.3.a.1), `exhausted` (414.1), `in_combat` (464.2.c),
`energy_cost` (163.1). **Une feature est une LECTURE, un poids est une OPINION** : « une grosse unité
vaut mieux qu'une petite » n'est écrit dans aucun de ces fichiers.

**Trois politiques qui notent**, une par genre — `BestScoreMainPhasePolicy` (410.1),
`BestScoreTargetPolicy` (355.8), `BestScoreChoicePolicy` (422.1.a) — derrière le profil
`best_score:uniform`, dont les poids valent **tous 1** et sont **injectés** (`SeatWeights`). Aucune
des trois ne contient un littéral numérique.

**`session_decisions.detail.scores`** (⚖️ n°2) — un score et sa lecture déterminante par
alternative, clefés par identifiant d'action. C'est le producteur que `.agent/ai.md` promettait
depuis le premier jour et que `.agent/database.md` déclarait absent.

**Le défaut NE CHANGE PAS** (⚖️ n°1, option A) : `deck_plan` garde `first_play_then_first_move`,
`first_legal_target` et `first_card_in_hand`. Un test l'affirme par l'ABSENCE de la clef `scores`
dans son journal.

### Trouvé

**⚠️ LE CADRAGE ÉTAIT FAUX SUR SON « EXISTANT » : `ai_profiles` et `heuristic_weights` N'EXISTENT
PAS.** Le dossier écrit « *Les tables `ai_profiles` et `heuristic_weights` (écrites, sans écrivain)* » ;
elles ne sont ni des entités, ni des tables, ni une migration — seulement deux lignes du tableau de
`.agent/database.md` et un schéma de `.agent/architecture.md`. Ce qu'elles ont, c'est ce que
`SessionDecision` en dit : « *ces colonnes arriveront avec eux* ». La tranche 2 ne pose donc pas des
fixtures sur des tables existantes, elle **crée les deux tables**.

**⚠️ ET UNE ANNULATION ÉTAIT OFFERTE COMME UN COUP — trouvé en partie réelle, pas par lecture.** Le
premier passage de `GameSessionScoredSeatTest` a jammé sur *« Rule 429.1: what this card added has
been spent, so exhausting it cannot be undone »* : la politique choisissait `add:ready:` (reprendre
une rune épuisée), le moteur le refusait, et le siège rechoisissait la même au pas suivant —
**indéfiniment**.

Deux choses en sortent, et il faut les séparer :

- **ce qui est corrigé ici** : `add:ready:` (429.1) et `add:takeback:` (164.2.b) ne sont pas des
  `[Add]`, ce sont des **annulations**. `MainPhaseActionKind::Undo` les distingue, et
  `MainPhaseView::candidates()` `#pas-une-annulation` les retire de ce qu'un score classe. Le retrait
  est sur la **vue** et non dans les politiques, pour que `choose()` et `explain()` voient la même
  liste. **L'offre n'a rien perdu** : le journal les consigne toujours dans ses `alternatives`, et un
  joueur les trouve à l'écran ;
- **ce qui reste OUVERT et nommé** : `RiftboundTurnActions::addActions()` offre `add:ready:` pour
  **toute** rune épuisée, y compris quand la ressource a servi — donc l'offre et l'exécution ne sont
  pas d'accord. Un humain y récolte un `422`, ce qui est bruyant et correct au niveau HTTP ; ce qui
  est faux est l'**offre**, donc `unplayable`, `alternatives` et le journal, qui affirment tous les
  trois qu'il pouvait reprendre sa rune. Le corriger demande de porter le prédicat de
  `AddAbilities::takeBackResources()` jusqu'à `RiftboundBaseView::describe()` sans en faire une
  seconde lecture — c'est un chantier de l'offre et non du score, et il est laissé dehors
  délibérément.

**Aucune politique n'a jamais exercé ce chemin avant**, et c'est pourquoi le défaut a tenu :
`FirstPlayThenFirstMovePolicy` écrit noir sur blanc que « *les actions `[Add]` ne sont jamais
prises* ». La première politique qui juge est aussi la première à prendre au sérieux la liste
entière.

**Et l'architecture a été décidée par un test qui existait déjà** : `PolicyViewIsolationTest` refuse
qu'une politique reçoive un `Boardgame`, or une feature est par définition une lecture du plateau.
Les deux se concilient en séparant **lire** de **juger** — `RiftboundActionFeatures` lit sous
`Service/GameSetup/`, la politique ne reçoit que des nombres. Les trois docblocks qui annonçaient ce
jour (`OfferedAction`, `OfferedTarget`, `OfferedDiscard` : « *le jour où ce sera le cas, c'est ce
champ-là qu'il faudra ajouter — et l'ajouter sera un geste visible* ») sont donc honorés **mieux
qu'ils ne le demandaient** : ce qui entre n'est pas l'`instanceId` qu'ils nommaient mais le résultat
de la lecture, ce qui garde la frontière au lieu de la percer.

**Une somme et non le produit de `.agent/ai.md`**, et le motif est mesurable : sous des poids
uniformes, `base × 1 × 1 × 1 × 1` rend **la même valeur pour toutes les actions**, donc la politique
dégénérerait en « la première de la liste » — l'aveu qu'elle est censée pouvoir concurrencer, et le
⚖️ n°1 n'aurait aucun chiffre à produire. Un modificateur à zéro annulerait en prime quatre lectures
non nulles, et `base_score` n'a aucun producteur.

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 858 | **1 879** (35 777 assertions) |
| suite `engine` | 1 077 | **1 098** |
| `test-suites-check` | 1 858 = 1 077+196+497+88 | **1 879 = 1 098+196+497+88** |
| `make stan` | `[OK] No errors` | **`[OK] No errors`**, baseline inchangée |
| `make cs` | — | 6 fichiers réalignés, `cs-check` à 0 |
| `riftbound:effects:coverage` | 18 / 93 / 1 069 | **18 / 93 / 1 069**, motif par motif |
| déclencheurs neutralisés | 14 | **14** |
| `make db-e2e` | 117/15/20/111 | **117/15/20/111** |

**La couverture ne bouge pas et c'est le résultat attendu** : une politique n'ouvre aucune carte —
elle choisit dans une offre, elle ne l'élargit pas.

**LE COÛT DU ⚖️ n°2, MESURÉ** (`GameSessionScoredSeatTest` `#le-cout`) : sur une partie CPU vs CPU à
dix décisions consignées, le `scores` le plus large fait **366 octets** — une entrée par alternative,
chacune de la forme `"play:p0:ogn-175-298:0:base":{"score":3,"decisive":"might"}`. La croissance est
donc de l'ordre de **+0,4 Ko par décision notée**, et **zéro** pour un profil qui ne note pas, la
clef étant absente. Le chiffre sur trente parties se lit à la tranche 3.

### Écarté nommément

- **le défaut `deck_plan`** — ⚖️ n°1 option A, et c'est la décision et non un reste : il changera sur
  le chiffre de la tranche 3 ou pas du tout ;
- **le « coût restant après le coup »** que le cadrage nommait parmi les features candidates : il se
  dérive du `PaymentSolver`, dont la combinaison de runes est choisie par la politique de **paiement**
  — laquelle répond **après** celle de Main Phase (`mainPhase()` appelle `choose()` puis
  `tapBefore()`). La lecture serait périmée à l'instant où elle sert. `energy_cost` (163.1) la
  remplace, et c'est un fait de la carte vrai aux deux instants ;
- **les quatre genres non notés** — mulligan (117), paiement (444), Reactions (338.1), Showdown
  (347). Le premier a déjà un critère mesuré (`keeps_for:…`, task-14) qu'un score remplacerait sans
  rien mesurer de plus ; les trois autres sont des **passes**, où « noter » voudrait dire juger
  s'il faut répondre — la 378 (« *when and whether* ») est le jugement que ce moteur ne porte pas
  encore, et `never_activates` le nomme déjà ;
- **la normalisation des features.** Sous `uniform`, une grandeur (`might`) écrase un booléen : une
  unité à Might 7 pèse sept fois « elle est ennemie ». Diviser par un maximum serait un **seuil
  choisi** ; c'est ce que `uniform` **est**, et c'est ce que la mesure chiffre ;
- **le tirage au sort des ex æquo** : `randomizerFor()` rendrait le départage reproductible **et
  invisible** — une mesure ne pourrait plus distinguer « le score a tranché » de « le hasard a
  tranché ». L'ordre de l'offre est arbitraire et **lisible** ;
- **le `BehaviorTree`, l'optimiseur et `SearchEngine`**, hors périmètre du dossier ;
- **zéro ligne de CSS, zéro ligne de JS** : rien de cette tranche n'atteint un écran.

### À vérifier au merge

- `js-e2e` et le parcours `@long` n'ont pas été rejoués. Les quatre plateaux pré-montés sont au pas
  près (117/15/20/111) et aucune ligne de front ne bouge, donc le parcours long est attendu à
  l'identique — c'est une **prédiction**, pas une mesure ;
- la paire CPU vs CPU de référence n'est pas rejouée dans cette tranche : le profil par défaut n'a
  pas changé, donc elle est attendue identique graine par graine. Elle est **mesurée** à la
  tranche 3, où elle sert de « avant » à la comparaison.
