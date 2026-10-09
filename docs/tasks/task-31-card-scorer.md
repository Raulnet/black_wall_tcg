# Task 31 — `CardScorer`, la première politique qui JUGE

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
- `.agent/mesures.md#duree-cpu-23-2`, `#duree-cpu-23-4` — les deux paires où une politique qui ne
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

  > **✅ FERMÉ LE 2026-08-26 — task-33.** L'offre n'énumère plus une annulation que le moteur
  > refuse : `AddAbility::stillInPool()` `#encore-la` est le prédicat unique, `RiftboundSeatOffer`
  > `#annulation-offerte` le pose par carte, et `RiftboundTurnActions` `#undoable-requis` **lève**
  > si le verdict manque. Le diagnostic ci-dessus était juste sur le fond et **faux sur le lieu** :
  > il désignait `RiftboundBaseView::describe()`, dont `of()` est recopiée dans la **projection** —
  > la marque y serait donc servie au navigateur, à côté du `gestures` qui dit déjà la même chose.
  > Elle est posée dans l'offre, qui n'est servie à personne.
  >
  > **Mesuré sur les 30 parties de `#duree-cpu-31`** : `alternatives` perd **3 172** entrées —
  > `add:ready:` 10 489 → 7 497, `add:takeback:` 264 → 84 — sur 3 894 décisions de Main Phase
  > **inchangées**, et la partie est identique graine par graine. Le journal cesse donc de
  > consigner comme « déclinés » 3 172 gestes que rien n'autorisait.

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

---

## Tranche 2 — livrée (2026-08-25)

### Livré

**Les deux tables, créées** — `ai_profiles` et `heuristic_weights`, avec leurs entités
(`src/Core/AI/Entity/`), leurs repositories, la migration `Version20260825120000`, et le premier
écrivain qu'elles aient jamais eu : `riftbound:ai:profiles:import`, câblée dans `make db`,
`make db-test` et `make db-e2e` **après** `game:create` (un profil porte un `game_id`).

**`WeightProvenance`, la colonne qui compte** — `neutral` / `design` / `measured`. Ce dépôt interdit
le seuil choisi, donc il doit pouvoir **compter** ceux qu'il porte quand même : l'aveu est dans la
**donnée** et pas dans un commentaire. Aujourd'hui : **6 poids `neutral`, 8 `design`, 0 `measured`**,
et un test l'affirme.

**Cinq profils, deux natures** (`DesignedProfiles`) : `uniform` (`neutral`, les six lectures à 1) et
les quatre de `.agent/ai.md` (`design`). L'import est **idempotent** et **retire** ce que sa source
ne déclare plus — un poids qui survivrait à sa déclaration se lirait comme un poids courant, le
défaut que `riftbound:playbook:derive` a déjà payé une fois.

**`SeatWeightsCatalog`**, lu par le résolveur et par l'écran de création, avec deux
implémentations — le montage de `PrintedCharacteristics` / `DeclaredCharacteristics` repris à
l'identique : `RiftboundSeatWeights` lit la base et **cache pour la session**,
`DeclaredSeatWeights` porte ce qu'un test (ou un `GameScenarioRunner` sans base) annonce.

**Une seule liste, aux deux bouts** : ce que le client peut demander vient de `heuristic_weights`,
donc `assertBehavioursExist()` refuse en **422 à la création** un profil que le résolveur ne saurait
pas résoudre. Un test parcourt l'offre et vérifie que chaque `best_score:` s'y résout.

### Trouvé

**⚠️ LE CADRAGE ÉTAIT FAUX, ET C'EST LA TRANCHE ENTIÈRE.** « *Fixtures pour les quatre profils* »
supposait deux tables existantes ; il n'y en avait aucune. Ce qui est livré est donc **deux entités,
une migration, un import et un chargeur** là où le dossier prévoyait un fichier de fixtures — et le
constat était déjà écrit à la fin de la tranche 1, ce qui a évité de le découvrir en écrivant.

**⚠️ LES QUATRE PROFILS DE `.agent/ai.md` NE PONDÈRENT QUE DEUX DES SIX LECTURES**, et c'est le
résultat le plus important de la tranche. Ce tableau publie **trois** valeurs par profil, dont
**deux seulement sont des nombres** :

| Valeur publiée | Lecture pondérée | Pourquoi celle-là |
|---|---|---|
| `attack_threshold` | `in_combat` (464.2.c) | le seuil au-delà duquel le profil engage, posé sur « cet objet est engagé » |
| `risk_tolerance` | `contested_battlefield` (190.3.a.1) | la tolérance au risque, posée sur le seul lieu où un coup puisse être puni (323.13, 464) |
| `preferred_phase` | **rien** | « early » / « late » n'est pas un nombre, et en fabriquer un serait le seuil choisi |

**Les quatre autres lectures sont ABSENTES de ces profils**, et l'absence est la réponse : ils n'ont
rien à dire de la Might, du camp, de l'épuisement ni du coût, parce que le document n'en dit rien.
La tentation était d'en dériver six par une formule — c'eût été de l'invention habillée en
dérivation. **Les nombres écrits sont exactement ceux que `.agent/ai.md` publie, et rien d'autre.**

La conséquence est assumée et se mesure : ces quatre profils **jugent peu**, produiront beaucoup
d'ex æquo, donc beaucoup de départages par l'ordre de l'offre — c'est-à-dire beaucoup de `first_*`
déguisé. C'est ce que « de conception » veut dire, et c'est ce que l'optimiseur de la phase 5 aura à
corriger en écrivant des lignes `measured`.

**Trois colonnes de `.agent/ai.md` ne sont PAS créées** — `attack_threshold`, `risk_tolerance` et
`preferred_phase` en tant que **colonnes** : elles règlent le `BehaviorTree`, qui n'existe pas, donc
personne ne les lirait. `risk_tolerance` était la plus tentante parce qu'un second document l'attend
(`.agent/plan-de-deck.md` lui confie « jusqu'où creuser » au mulligan) ; elle reste dehors pour la
même raison, et ce qui la débloquerait est nommé — un `--criterion` sur `riftbound:mulligan:oracle`.
**Leurs deux nombres entrent quand même**, posés sur les lectures dont ils nomment la posture.

**Le cache n'est pas une optimisation.** `RiftboundSeatPolicyResolver` résout un profil à **chaque
pas** — la mesure de référence en déroule 13 630. Sans mémoire, deux lectures d'une même partie
pourraient tomber de part et d'autre d'un `riftbound:ai:profiles:import`, et **la partie changerait
de stratégie en son milieu sans qu'une ligne ne plante**. C'est le raisonnement que
`.agent/database.md` tient déjà sur les decks.

**Un profil vide rend `null` et jamais un vecteur vide** : les deux se comportent pareil dans la
somme et disent le contraire. Un vecteur vide noterait tout à zéro, donc l'ordre de l'offre
trancherait tout — ce serait `first_*` **sous un autre nom, écrit dans `decided_by`**, et une mesure
ne pourrait plus le distinguer.

**Et l'interface a été imposée par un test unitaire existant** : `RiftboundSeatPolicyResolverTest`
construit son résolveur au `new`, sans conteneur. Lui passer un lecteur Doctrine l'aurait obligé à
monter l'ORM pour éprouver un repli de `behaviour`. `SeatWeightsCatalog` + `DeclaredSeatWeights` est
le montage que `UnitMight` a déjà — et il achète plus qu'un test : la couche qui **décide** ne
connaît ni Doctrine ni le corpus.

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| `make test` | 1 879 | **1 891** (35 845 assertions) |
| suite `engine` | 1 098 | **1 104** |
| suite `cardast` | 196 | **202** |
| `test-suites-check` | 1 879 | **1 891 = 1 104+202+497+88** |
| `make stan` | `[OK]` | **`[OK]`**, baseline inchangée |
| `make cs` | — | 2 fichiers réalignés, `cs-check` à 0 |
| `make db-e2e` | 117/15/20/111 | **117/15/20/111** |

**Contenu des deux tables** (`riftbound`) : **5 profils**, **14 poids** — 6 `neutral` (uniform ×6),
8 `design` (4 profils × 2 lectures), **0 `measured`**. Second passage de l'import : mêmes comptes,
zéro écriture nette.

### Écarté nommément

- **les trois colonnes du `BehaviorTree`**, ci-dessus, chacune avec ce qui la débloque ;
- **des poids à six lectures pour les profils de conception** : les dériver d'une formule aurait
  été de l'invention habillée en dérivation. Deux nombres publiés, deux poids écrits ;
- **`preferred_phase`**, qui n'est pas un nombre ;
- **la phase de jeu comme feature** (`early`/`mid`/`late`, que `.agent/ai.md` met dans sa formule) :
  elle se dérive du numéro de tour, donc elle est *lisible* — mais elle ne décrit pas une **option**,
  elle décrit le moment, donc elle vaudrait pareil pour toutes les alternatives d'une même décision
  et ne discriminerait rien. Sa place est dans un poids qui **varie** avec le tour, c'est-à-dire dans
  une couche que ni `HeuristicWeight` ni le scoreur linéaire ne portent ;
- **l'optimiseur génétique** (phase 5), seul écrivain légitime d'un poids `measured` ;
- **zéro ligne de CSS, zéro ligne de JS.**

### À vérifier au merge

- **`make db` doit être rejouée** sur la base de développement de Raulnet : la migration crée deux
  tables, et `best_score:` n'est offert que si `riftbound:ai:profiles:import` a tourné. Les trois
  cibles (`db`, `db-test`, `db-e2e`) l'enchaînent déjà ;
- `js-e2e` et `@long` non rejoués : aucune ligne de front ne bouge et les quatre plateaux
  pré-montés sont au pas près. **Prédiction**, pas mesure.

---

## Tranche 3 — livrée (2026-08-25)

### Livré

**`riftbound:game:measure --behaviour1=… --behaviour2=…`** — un profil **par siège**, parce
qu'opposer deux profils demande que les deux colonnes diffèrent : c'est la discipline des quatre
blocs de `riftbound:mulligan:measure`, faire varier une chose à la fois. Le défaut reste
`deck_plan` des deux côtés, donc une ligne de commande sans ces options mesure **exactement** ce
qu'elle mesurait avant — ce que les huit remesures déjà publiées exigent pour rester comparables.

Le relevé affiche les deux profils **toujours**, même identiques : un tableau qui les tairait quand
ils se ressemblent serait illisible à côté d'un tableau qui les nomme.

**Un profil inconnu échoue AVANT la première partie**, et **avant** la résolution des decks : un
profil se vérifie contre une liste fermée en mémoire, un deck demande deux requêtes, donc une ligne
de commande qui porte les deux fautes se plaint de la moins chère à trouver. La liste est celle de
l'écran de création, donc une mesure ne peut pas jouer un profil qu'une partie réelle refuserait.

### LA MESURE

**L'instrument est vérifié d'abord** : `deck_plan / deck_plan` sur `Lux Proving Grounds` /
`Garen Proving Grounds` reproduit la task-30 **au chiffre près** — 17/50/**32,1**/σ9,5, **20-10**,
427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas, `draw` 138 / `deal_damage` 84 /
`kill` 54, et la suite graine par graine identique. Deux relevés d'un même outil, donc.

#### Paire de référence — `Lux Proving Grounds` / `Garen Proving Grounds`

| Profils (siège 0 / siège 1) | demi-tours | victoires | cartes | cibles | résolutions | pas |
|---|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 50 / **32,1** / σ9,5 | **20 / 10** | 427 | 26 | 276 | 13 630 |
| **`best_score:uniform`** / `deck_plan` | 17 / 52 / **27,7** / σ9,4 | **13 / 17** | **290** | 14 | 126 | 11 651 |
| `deck_plan` / **`best_score:uniform`** | 17 / 55 / **32,2** / σ9,6 | **18 / 12** | 425 | — | 272 | — |

`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,30,39,17,23,34,44,32,36,41,24,22`
→ `19,43,19,25,31,52,20,24,36,19,27,19,41,19,44,38,20,35,21,36,33,20,36,17,19,23,21,26,19,29`

#### `Lee Sin Champion Deck` / `Garen Proving Grounds` — la paire du `+2 [M]` gaspillé

| Profils | demi-tours | victoires | cartes | cibles | `modifier` résolus |
|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 26 / **21,8** / σ2,9 | **21 / 9** | 246 | 23 | 40 |
| **`best_score:uniform`** / `deck_plan` | 17 / 28 / **22,1** / σ3,9 | **15 / 15** | 242 | 23 | 40 |

#### `Zed Look At The Moves` / `Garen Proving Grounds` — la paire de `Cleave`

| Profils | demi-tours | victoires | cartes | cibles | `grant_keyword` résolus |
|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 39 / **20,9** / σ5,7 | **0 / 30** | 205 | 34 | 17 |
| **`best_score:uniform`** / `deck_plan` | 17 / 42 / **22,6** / σ7,6 | **0 / 30** | **223** | **42** | **22** |

### Le résultat : `best_score:uniform` fait PIRE, et il est publié tel quel

**Sur la paire de référence, le siège qui note perd sept parties** — 20-10 devient 13-17. Sur
`Lee Sin`, il en perd six (21-9 → 15-15). Sur `Zed`, il ne gagne toujours rien (0-30) mais **survit
plus longtemps** et joue **plus** (205 → 223 cartes, 34 → 42 cibles, 17 → 22 `Cleave` résolus).

Le dossier prévoyait ce cas : « *le résultat peut être **pas mieux** — c'est une mesure, et elle se
publie telle quelle* ». **⚖️ n°1 (option A) est donc confirmé par le chiffre et non par prudence :
`deck_plan` garde `first_play_then_first_move`.**

<a id="pourquoi-pire"></a>
**POURQUOI, et c'est la trouvaille de la tranche.** La colonne « cartes jouées » le dit : **427 →
290**. `FirstPlayThenFirstMovePolicy` déclare `ORDER = [Play, Move]` — jouer avant bouger — et son
docblock donne le motif de règle : « *un Move suppose une unité posée, et rien d'autre que la 353 ne
l'y met* ». `best_score` **n'a aucun ordre de genre** : un `move:` et un `play:` concourent au même
score, et sous des poids uniformes une unité **déjà sur le plateau** l'emporte presque toujours —
elle porte `might` **et** `energy_cost` comme la carte en main, **plus** `contested_battlefield`
quand elle marche vers un lieu disputé. Le siège qui note **bouge au lieu de poser**, donc il
développe moins.

Ce n'est pas un défaut du scoreur : c'est ce que `uniform` **est**. Ces six lectures sont pesées au
même rang faute d'une mesure qui dise laquelle compte, et « ne préférer aucune » n'est pas « bien
jouer ». **L'ordre de genre codé en dur de la politique d'aveu s'avère porter une connaissance du
jeu que le vecteur uniforme n'a pas** — et c'est exactement le genre de chose qu'aucune lecture de
code n'aurait établi.

<a id="pas-un-effet-de-siege"></a>
**Et ce n'est pas un effet de siège**, ce que le troisième relevé contrôle : le même profil **sur le
siège 1** fait passer ce siège de 10 à 12 victoires — il **gagne** deux parties. L'écart n'est donc
pas « noter est mauvais » mais « noter coûte à qui a des cartes qui comptent » : `Lux Proving
Grounds` porte le retrait (`deal_damage`, `kill`), donc en poser moins se paie cher ; `Garen` en a
peu, donc réordonner lui coûte peu et le poids de `contested_battlefield` lui rapporte.

**Ce que ça ne dit PAS**, et c'est la phrase des huit remesures précédentes, retournée pour la
première fois : rien ici ne juge le **scoreur**, ni les six lectures, ni le principe. Ce qui est
mesuré est **un vecteur de poids qui n'en est pas un** — celui qui refuse de choisir. Comparer deux
profils réglés demandera des poids `measured`, donc l'optimiseur de la phase 5 ; ce que la task-31
livre est **l'axe sur lequel il les comparera**, et il vient de produire son premier chiffre.

### Mesuré

| | tranche 2 | tranche 3 |
|---|---|---|
| `make test` | 1 891 | **1 894** (35 852 assertions) |
| suite `cardast` | 202 | **205** |
| `test-suites-check` | 1 891 | **1 894 = 1 104+205+497+88** |
| `make stan` | `[OK]` | **`[OK]`**, baseline inchangée |
| `make cs` | — | 0 fichier à corriger |
| `riftbound:effects:coverage` | 18 / 93 / 1 069 | **18 / 93 / 1 069**, 14 déclencheurs neutralisés |
| `make db-e2e` | 117/15/20/111 | **117/15/20/111** |

Base de mesure **supprimée** (`black_wall_tcg_measure_test`), geste explicite comme le veut
`#base-jetable`.

### Écarté nommément

- **changer le défaut** : ⚖️ n°1 option A, et la mesure le confirme plutôt que de le contredire ;
- **corriger `uniform` pour qu'il gagne** — lui donner un poids de genre, normaliser les grandeurs,
  pénaliser le Move. Chacun serait un **seuil choisi** posé pour améliorer un chiffre, c'est-à-dire
  le contraire exact de ce que ce profil existe pour être ;
- **les quatre profils de conception mesurés** : ils ne pondèrent que deux lectures (tranche 2),
  donc un écart contre `uniform` serait l'écart d'un goût. Les mesurer aurait produit trois tableaux
  de plus et zéro renseignement ;
- **une seconde politique de cible comparée isolément** : la mesure oppose des **profils**, pas des
  genres, parce que `session_decisions.decided_by` porte un profil par décision et non un genre.
  Isoler un genre demanderait un `behaviour` composite, que le ⚖️ de la task-07 refuse ;
- **le `BehaviorTree`, `SearchEngine`, l'optimiseur génétique**, hors périmètre du dossier ;
- **zéro ligne de CSS, zéro ligne de JS**, sur les trois tranches.

### À vérifier au merge

- **`make db` doit être rejouée** : la migration de la tranche 2 crée deux tables, et `best_score:`
  n'est offert que si `riftbound:ai:profiles:import` a tourné ;
- `js-e2e` et le parcours `@long` n'ont été rejoués sur **aucune** des trois tranches. Les quatre
  plateaux pré-montés sont au pas près (117/15/20/111), aucune ligne de front ne bouge, et le profil
  par défaut est inchangé — donc le parcours long est attendu à l'identique. **C'est une prédiction,
  pas une mesure** ;
- **personne n'a joué une partie réelle sous `best_score:uniform` dans un navigateur.** Le profil est
  offert à la création, `GameSessionScoredSeatTest` le déroule sur le chemin HTTP, et 90 parties CPU
  vs CPU l'ont joué — mais aucun humain ne s'y est mesuré.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-31"></a>
#### La PREMIÈRE comparaison de deux politiques — mesurée le 2026-08-25 (task-31)

**Huit remesures de suite ont fini sur la même phrase** — « *rien ici ne juge la politique ;
comparer deux politiques demandera un `CardScorer`* » (`#duree-cpu-16`, `#duree-cpu-23-2`,
`#duree-cpu-23-4`…). Elle cesse d'être vraie ici : `riftbound:game:measure` porte
`--behaviour1/--behaviour2`, donc un relevé oppose enfin **deux profils sur les mêmes graines**.

**L'instrument est vérifié d'abord** : `deck_plan / deck_plan` reproduit la task-30 au chiffre près
(17/50/32,1/σ9,5, 20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas, suite
graine par graine identique). Deux relevés d'un même outil, donc, et non deux outils.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | cibles | résolutions |
|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 50 / **32,1** / σ9,5 | **20 / 10** | 427 | 26 | 276 |
| **`best_score:uniform`** / `deck_plan` | 17 / 52 / **27,7** / σ9,4 | **13 / 17** | **290** | 14 | 126 |
| `deck_plan` / **`best_score:uniform`** | 17 / 55 / **32,2** / σ9,6 | **18 / 12** | 425 | — | 272 |

**LE SIÈGE QUI NOTE PERD SEPT PARTIES**, et le résultat est publié tel quel : le dossier prévoyait
« *le résultat peut être **pas mieux*** ». ⚖️ n°1 (option A) est donc confirmé **par le chiffre** et
non par prudence — `deck_plan` garde `first_play_then_first_move`, `first_legal_target` et
`first_card_in_hand`.

Deux autres paires, choisies pour les cartes que les remesures précédentes nommaient :

| Paire | `deck_plan` | `best_score:uniform` au siège 0 |
|---|---|---|
| `Lee Sin Champion Deck` / `Garen` (le `+2 [M]` de `Discipline`) | 21,8 / **21-9** / 246 cartes | 22,1 / **15-15** / 242 cartes |
| `Zed Look At The Moves` / `Garen` (le `[Assault 3]` de `Cleave`) | 20,9 / **0-30** / 205 cartes / 34 cibles / 17 `grant_keyword` | 22,6 / **0-30** / **223** cartes / **42** cibles / **22** |

<a id="pourquoi-le-score-fait-pire"></a>
**POURQUOI, et c'est la trouvaille de la task.** La colonne « cartes jouées » le dit : **427 → 290**.
`FirstPlayThenFirstMovePolicy` déclare `ORDER = [Play, Move]` — jouer avant bouger — avec un motif de
règle (« *un Move suppose une unité posée, et rien d'autre que la 353 ne l'y met* », 141.1.a.1,
359.2.c). `best_score` **n'a aucun ordre de genre** : un `move:` et un `play:` concourent au même
score, et sous des poids uniformes une unité **déjà sur le plateau** l'emporte presque toujours —
elle porte `might` **et** `energy_cost` comme la carte en main, **plus** `contested_battlefield`
quand elle marche vers un lieu disputé. Le siège qui note **bouge au lieu de poser**, donc il
développe moins.

**Ce n'est pas un défaut du scoreur, c'est ce que `uniform` EST** : six lectures au même rang faute
d'une mesure qui dise laquelle compte, et « ne préférer aucune » n'est pas « bien jouer ». Ce que la
mesure établit est plus intéressant que le score lui-même — **l'ordre de genre codé en dur de la
politique d'aveu portait une connaissance du jeu que le vecteur uniforme n'a pas**, et aucune lecture
de code ne l'aurait montré.

## Journal des .agent

Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le 2026-09-04 (task-62), mot pour mot.

# Les PERSONNALITÉS d'IA et leurs poids — `ai_profiles` et `heuristic_weights`, les deux tables que
# `.agent/database.md` listait depuis le premier jour et qui n'existaient PAS avant la task-31
# (ni entité, ni table, ni migration). Entièrement DÉRIVÉES, la discipline de `game_rules` : la
# source est un fichier de code, la commande est idempotente, elle RETIRE ce qui n'est plus déclaré,
# et rien ne s'y saisit à la main. Câblée dans `make db`, `make db-test` et `make db-e2e` APRÈS
# `game:create`, parce qu'une ligne porte un `game_id`.
# CINQ profils, DEUX natures, et il ne faut jamais les confondre : `uniform` est NEUTRE (les HUIT
# lectures à 1, c'est-à-dire l'ABSENCE de choix — le seul profil comparable), les quatre de
# `.agent/ai.md` sont de CONCEPTION et ne pondèrent que DEUX des huit lectures, parce que ce tableau
# ne publie que deux NOMBRES par profil (`preferred_phase` n'en est pas un). Les six autres
# lectures leur sont absentes, et l'absence est la réponse.
# `heuristic_weights.provenance` est la colonne qui compte, et elle n'a d'équivalent nulle part
# ailleurs dans ce schéma : ce dépôt interdit le seuil choisi, donc il doit pouvoir COMPTER ceux
# qu'il porte quand même. Sur une base fraîche : 8 poids `neutral`, 8 `design`, ZÉRO `measured`.
# LE COMPTE `neutral` EST PASSÉ DE 7 À 8 LE 2026-08-30 (task-44, ⚖️ n°1) et c'est la SECONDE fois
# après `on_board` : `might_bonus` (137) entre dans le vocabulaire fermé, et `uniform` est exhaustif
# par CONSTRUCTION — un poids de plus n'y est pas une opinion de plus, c'est toujours l'absence de
# choix, sur une lecture de plus. Les quatre profils de conception, eux, ne bougent pas d'une ligne :
# ce tableau ne publie toujours que deux nombres.
# CE ZÉRO NE SE LIT PLUS COMME AVANT depuis la task-36 : il disait « cette colonne n'a pas de
# producteur », il dit maintenant « aucun run n'a été gardé dans cette base » — `make db` ne rejoue
# aucun run, parce qu'un run est une MESURE et qu'une mesure ne se reconstruit pas. Ce qu'un test
# garde depuis est l'autre bord, et il vaut autant : l'IMPORT ne peut jamais forger un `measured`.

### `ai_profiles`, `heuristic_weights` et `detail.scores` — déménagé de `.agent/database.md`

**Les deux tables ont été CRÉÉES le 2026-08-25 (task-31, tranche 2), et pas avant.** Le tableau
ci-dessus les listait depuis le premier jour, `.agent/architecture.md` les dessinait, et
`SessionDecision` promettait que « *ces colonnes arriveront avec eux* » — mais il n'existait ni
entité, ni table, ni migration. Le dossier de la task les croyait « *écrites, sans écrivain* » ; elles
n'étaient ni l'un ni l'autre.
**Le producteur de `measured` EXISTE depuis le 2026-08-26**, et c'était la ligne annoncée : la
colonne disait « *aucun — l'optimiseur génétique (phase 5)* » et l'optimiseur est écrit
(`riftbound:ai:optimize`). C'est le seul écrivain du dépôt qui pose un nombre sous cette étiquette.

**Mesuré aujourd'hui sur une base fraîche : 8 poids `neutral`, 8 `design`, ZÉRO `measured`** — et le
zéro ne se lit plus comme avant. Il ne dit plus « *cette colonne n'a pas de producteur* » mais
« *aucun run n'a été gardé dans cette base* », ce qui est une propriété de l'installation et non du
dépôt : `make db` ne rejoue aucun run, parce qu'un run est une **mesure** et qu'une mesure ne se
reconstruit pas.

Ce qu'un test garde depuis est donc l'autre bord, et il vaut autant : **l'import ne peut jamais
forger un `measured`**. `{jeu}:ai:profiles:import` reconstruit cinq profils depuis un fichier de
code, et aucun de ses poids ne porte l'étiquette qui certifie un taux de victoire — un `measured` ne
s'obtient que par un run, avec sa graine, ses réglages et sa paire de decks.

**⚠️ CE PARAGRAPHE A CESSÉ D'ÊTRE VRAI LE 2026-08-25 — task-31, ⚖️ n°2 (Raulnet, option A).** Les
deux champs ont un producteur, et ils vivent dans `detail` : `detail.scores` porte **une entrée par
alternative**, clefée par identifiant d'action, de la forme `{score: float, decisive: string|null}`.
Le Core continue de **stocker sans lire** — les noms de features y sont des identifiants du plugin,
comme `kind`, `rule` et `decided_by`.

Quatre choses, et un test tient chacune :

- **la clef est ABSENTE quand la politique ne note pas**, jamais `{}` : un tableau vide se lirait
  « on a évalué et tout valait zéro », ce qui est une réponse, et une réponse fausse. C'est la stance
  du `detail` de la 422.1.a et du `paidWith` de la 357.2 (`.agent/routing.md`), appliquée à une clef.
  **Le profil par défaut n'écrit donc rien du tout** — `deck_plan` garde ses politiques d'aveu (⚖️ n°1),
  et une partie jouée avant cette task se relit à l'octet près ;
- **`decisive` est nullable, et son `null` est un aveu** : aucune lecture n'a pesé — l'option n'en
  porte aucune (un `pass`, 305), ou le profil n'en pondère aucune. Un nom rendu là affirmerait une
  raison que le calcul n'a pas ;
- **le geste consigné EST celui de meilleur score**, parce que `choose()` et `explain()` sont deux
  appels de la même fonction pure sur les mêmes candidates. Un journal qui expliquerait un coup que la
  politique n'a pas joué serait faux exactement là où on regarde ;
- **les features ne sont PAS recopiées à côté des scores.** Elles vivent déjà dans `alternatives` du
  même journal, et les porter deux fois ferait deux vérités à tenir d'accord pour aucune question de
  plus — le motif qui a écarté le critère du bloc `plan` (⚖️ B de la task-15).

**Mesuré** : sur une partie CPU vs CPU à dix décisions consignées, le `scores` le plus large fait
**366 octets**, soit ~+0,4 Ko par décision notée et **zéro** pour un profil qui ne note pas. Le ⚖️
demandait le coût publié ; le voici, et il se recompte
(`GameSessionScoredSeatTest::test_the_scores_stay_a_few_hundred_bytes_per_decision`).

**Et `decided_by` porte le couple politique × profil** — `best_score:uniform` et jamais `uniform`
seul : deux parties jouées sous deux jeux de poids ne doivent pas se confondre après coup, ce qui est
la raison même pour laquelle un siège CPU n'a pas le droit d'avoir cette colonne vide.

### Ce que `.agent/ai.md` décrivait de la couche de score — déménagé de `.agent/ai.md`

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

> **Tenu depuis le 2026-08-25, et vérifiable au grep** : les trois politiques `best_score` ne
> contiennent aucun littéral numérique, leurs poids sont **injectés** (`SeatWeights`), et la source
> de ces poids est `heuristic_weights`. Ce que la table ajoute à la règle est la colonne
> `provenance` : un poids qui n'a pas été réglé contre un taux de victoire le **dit**, plutôt que de
> se faire passer pour un qui l'aurait été (`.agent/database.md`).

### Les quatre profils de conception, et ce qui n'avait pas de producteur — déménagé de `.agent/database.md`

**Les quatre profils de CONCEPTION ne bougent pas**, et l'asymétrie est celle de leur source : ils
ne pondèrent que les deux lectures dont `.agent/ai.md` publie un nombre, donc une lecture de plus
leur est **absente** de plus. `design` reste à 8.

**Ce que `.agent/ai.md` décrit en plus n'a pas de producteur** : le *score* de chaque alternative
et le modificateur déterminant supposent `CardScorer` et `HeuristicWeight`, qui n'existent pas.
`alternatives` porte donc les actions offertes sans leur score, ce qui est déjà ce qui manquait
pour lire une décision (« il a gardé sa main » ne dit pas s'il pouvait faire autrement).

### Depuis `.agent/database.md` (task-152, 2026-09-24) — `detail.scores`

**`detail.scores` porte UNE ENTRÉE PAR ALTERNATIVE**, clefée par identifiant d'action, de la forme
`{score: float, decisive: string|null}`. Le Core continue de **stocker sans lire** — les noms de
features y sont des identifiants du plugin, comme `kind`, `rule` et `decided_by`. Quatre choses, et
un test tient chacune :

- **la clef est ABSENTE quand la politique ne note pas**, jamais `{}` : un tableau vide se lirait
  « on a évalué et tout valait zéro », ce qui est une réponse, et une réponse fausse. C'est la stance
  du `detail` de la 422.1.a et du `paidWith` de la 357.2 (`.agent/routing.md`) ;
- **`decisive` est nullable, et son `null` est un aveu** : aucune lecture n'a pesé — l'option n'en
  porte aucune (un `pass`, 305), ou le profil n'en pondère aucune. Un nom rendu là affirmerait une
  raison que le calcul n'a pas ;
- **le geste consigné EST celui de meilleur score**, parce que `choose()` et `explain()` sont deux
  appels de la même fonction pure sur les mêmes candidates. Un journal qui expliquerait un coup que
  la politique n'a pas joué serait faux exactement là où on regarde ;
- **les features ne sont PAS recopiées à côté des scores.** Elles vivent déjà dans `alternatives` du
  même journal, et les porter deux fois ferait deux vérités à tenir d'accord pour aucune question de
  plus.

**Et `decided_by` porte le couple politique × profil** — `best_score:uniform` et jamais `uniform`
seul : deux parties jouées sous deux jeux de poids ne doivent pas se confondre après coup, ce qui est
la raison même pour laquelle un siège CPU n'a pas le droit d'avoir cette colonne vide.

### Depuis `.agent/ai.md` (task-152, 2026-09-24) — l'état de la couche de scoring

**ÉTAT — la couche EXISTE, sous un autre nom et sous une autre forme, et les deux écarts sont
nommés plutôt que corrigés en silence** (`docs/tasks/task-31-card-scorer.md`).

**Le NOM** : ce qui est écrit est `Core/Contract/FeatureScorerInterface`, parce que ce moteur note
une **action** et pas une carte. Une carte en main n'a pas de valeur tant qu'on n'a pas dit ce qu'on
en fait, et deux des trois genres notés (une cible désignée, une carte défaussée) ne sont pas des
coups de carte du tout.

**La FORME : une SOMME et non un produit**, et le motif est mesurable plutôt qu'esthétique. Sous des
poids **uniformes** — le seul jeu de poids qu'on ait le droit d'écrire sans mesure — un produit rend
la **même** valeur pour toutes les actions : la politique dégénérerait en « la première de la
liste », c'est-à-dire en l'aveu qu'elle est censée pouvoir concurrencer.

### Depuis `.agent/ai.md` (task-152, 2026-09-24) — ce que le vocabulaire sert à exprimer

**Trois entrées récentes disent ce que le vocabulaire sert à EXPRIMER** : `on_board` porte ce que
`ORDER = [Play, Move]` codait en dur — un poids négatif dit « poser avant bouger », un poids positif
le contraire, et aucune politique n'avait jamais pu dire ni l'un ni l'autre —, `might_bonus` rend
distinguables deux actions du **même** genre portées par la même carte, qui présentaient jusque-là un
vecteur identique, et `answers_opponent` est la seule qui décrive la **fenêtre** au lieu de l'objet :
sans elle, une Reaction notait exactement comme en Main Phase. Elle ne départage aucune réponse entre
elles — il n'y a qu'un item au dessus de la Chain —, elle déplace le rang de la **passe**, qui vaut
zéro. **La polarité d'une lecture n'est jamais choisie pour son effet** : nommer
`on_board` « `in_hand` » aurait amélioré la mesure sous des poids uniformes en cachant une opinion
dans le nom d'une lecture.

### Depuis `.agent/ai.md` (task-152, 2026-09-24) — l'état du DecisionLogger

**ÉTAT — la table existe sous un autre nom, et elle est complète.** `session_decisions`
(`src/Core/Session/`) consigne chaque décision — l'action retenue, les alternatives offertes, la
stratégie qui a répondu, et depuis la task-31 le **score** de chaque alternative avec sa lecture
déterminante (`detail.scores`). Elle porte les sièges **CPU comme humains**, d'où son nom : une
table nommée `ai_decision_logs` dont un rang sur deux vient d'un humain serait un nom faux. Le
contrat complet est dans `.agent/database.md`.

### Depuis `.agent/ai.md` (task-152, 2026-09-24) — l'état des quatre profils

**ÉTAT — ces quatre profils sont en BASE, étiquetés `design`, et ils ne pondèrent que DEUX des neuf
lectures.** Ce tableau publie trois valeurs par profil dont **deux seulement sont des nombres** :
`attack_threshold` est posé sur `in_combat` (464.2.c, « à quel point ce profil engage »),
`risk_tolerance` sur `contested_battlefield` (190.3.a.1, le seul lieu où un coup puisse être puni),
et `preferred_phase` sur **rien** — « early » n'est pas un nombre, et en fabriquer un serait le seuil
choisi que ce fichier interdit deux sections plus bas.

**Les SEPT autres lectures leur sont ABSENTES, et l'absence est la réponse** : ce tableau n'en dit
rien, donc elles ne contribuent pas. En dériver sept par une formule aurait été de l'invention
habillée en dérivation — et c'est ce qui fait qu'une lecture de PLUS au vocabulaire ne les touche
pas. **La conséquence est assumée** : ces profils jugent peu et produiront beaucoup d'ex æquo, donc
beaucoup de départages par l'ordre de l'offre — c'est-à-dire beaucoup de `first_*` déguisé. C'est ce
que « de conception » veut dire, et c'est pourquoi **seul `uniform` est comparable**.

**Les trois colonnes ci-dessus n'existent PAS en base**, et c'est une décision : elles règlent le
`BehaviorTree`, qui n'a aucune implémentation, donc personne ne les lirait. `risk_tolerance` est la
plus tentante — `.agent/plan-de-deck.md` lui confie « jusqu'où creuser » au mulligan — et reste
dehors pour la même raison ; ce qui la débloquerait est un `--criterion` sur
`riftbound:mulligan:oracle`. Détail : `src/Core/AI/Entity/AiProfile.php` `#ce-qu-elle-ne-porte-pas`.
