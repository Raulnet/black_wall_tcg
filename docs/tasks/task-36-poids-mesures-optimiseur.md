# Task 36 — des poids MESURÉS : le premier pas de l'optimiseur (phase 5)

**Cadrée le 2026-08-25, sur `main` à `042e82f`.** Couche IA, **trois tranches + une mesure**,
zéro règle de jeu, zéro CSS. La task-31 a rendu la chose possible **et** nécessaire : la table
`heuristic_weights` existe avec sa colonne `provenance` et **0 poids `measured`** ;
`riftbound:game:measure --behaviour1/2` compare deux profils graine par graine ; et
`best_score:uniform` fait **pire** que l'aveu (13-17 contre 20-10 sur Lux/Garen). La première
question d'un optimiseur est donc écrite par la mesure elle-même : *quel vecteur bat
`first_play_then_first_move` ?*

## Le fait

`.agent/ai.md` décrit l'optimiseur génétique (`Core/Optimizer/`) : N individus (un jeu de poids
chacun), un `GameSimulator` qui les fait jouer, le taux de victoire, sélection, croisement,
mutation, G générations, `WeightUpdater`, `HeuristicSnapshot` — déclenché par Messenger. Rien
n'existe. Ce qui existe est le **simulateur** (`riftbound:game:measure`, 30 parties en ~90 s sur
base jetable — ~24 000 snapshots) et le **vecteur** (six lectures, `SeatWeights` injecté).

**Une contrainte de doctrine avant une ligne** : un poids mesuré est le résultat d'une boucle de
confrontation, jamais d'un choix — c'est ce que la colonne `provenance` existe pour dire, et ce que
`resources/deck-baseline/` impose partout ailleurs. Le résultat peut être « aucun vecteur ne bat
l'aveu », et il se publie.

## Références

- `.agent/ai.md` (l'algorithme, l'état depuis la 31 : somme, `FeatureScorerInterface`, `uniform`
  seul comparable), `.agent/database.md` (`heuristic_weights`, `provenance`, `ai_profiles`).
- `src/Core/AI/` (`HeuristicWeight`, `WeightProvenance`, `Scoring/`), `Game/Decision/Scoring/`
  (les six `ActionFeature`, `SeatWeights`, les trois `BestScorePolicy`).
- `RiftboundMeasureGameCommand` (le simulateur ; il écrit en base — ⚖️ n°1), `RiftboundGameSetup`
  (le dry-run 7 000 matches/s du mulligan — mais il s'arrête à la 117), `docs/tasks/task-31-…`
  (la mesure, la cause : « le siège bouge au lieu de poser »).
- `.agent/roadmap.md` phase 5, `.agent/architecture.md` (`Core/Optimizer/`, `MessageHandler/`).

## Existant / manquant

| Existe | Manque |
|---|---|
| le simulateur réel (`game:measure`), ~0,3 partie/s | un simulateur **sans base** (chaque partie écrit ~800 snapshots ; 30 parties = 90 s, une génération de 20 individus = 30 min) |
| six features, `uniform` | une feature qui porte l'**ordre de genre** que l'aveu code (poser avant de bouger) — sans elle, l'optimiseur cherchera à retrouver `first_play_then_first_move` |
| `heuristic_weights.provenance` | un écrivain `measured`, `OptimizerRun`, `HeuristicSnapshot` |

## Spécification

### Tranche 1 — le simulateur sans base, et la feature manquante

1. `GameSimulator` (Core, contrat) / `RiftboundGameSimulator` : monte et déroule une partie par
   le **même** chemin (`RiftboundStartGameSession` puis `advance()` en boucle) **sans écrire** —
   la mesure de la task-07 disait « le dry-run n'écrit rien », et c'est ce contrat étendu au tour
   entier. Il rend l'issue, la longueur, et rien d'autre. Mesure : parties/s, à comparer aux 0,3.
   **⚖️ n°1** dit s'il remplace ou double `game:measure`.
2. Une feature `in_hand` (ou `origin`) — « l'action pose une carte / déplace un objet du Board » —
   fondée sur la 353 vs 144 : c'est la connaissance que `ORDER = [Play, Move]` portait. Avec elle,
   un vecteur peut **exprimer** l'aveu, et l'optimiseur a un point de départ qui ne perd pas.
   Re-mesure `best_score:uniform` avec sept lectures — publiée.

### Tranche 2 — l'optimiseur

`OptimizerRun` / `HeuristicSnapshot` (entités, migration), `GeneticOptimizer` (N individus, G
générations, sélection / croisement / mutation — les **paramètres N, G, taux** sont des choix : les
nommer `design` comme les quatre profils, et publier leur effet), `WeightUpdater` qui écrit des
poids `measured` avec leur run, une commande `riftbound:ai:optimize --deck1 --deck2 --generations
--population --seed` — synchrone d'abord (⚖️ n°2), isolée par `game_id` + profil + paire.
Déterminisme : graines dérivées, deux runs = deux résultats identiques.

### Tranche 3 — la mesure

Un run sur Lux/Garen puis sur une seconde paire ; le vecteur retenu contre `deck_plan` par
`game:measure --behaviour1=best_score:{run}` sur **des graines que l'optimiseur n'a pas vues**
(sinon on mesure l'ajustement, pas la stratégie). Le tableau graine par graine. Le résultat peut
être « pas mieux », et le défaut ne change **pas** dans cette task (⚖️ n°1 de la 31 tient : il
changera sur ce chiffre, dans une task qui ne fait que ça).

## Décisions ⚖️

### ⚖️ n°1 — un simulateur sans base : remplace-t-il `game:measure` ?

**Option A** : les deux — `game:measure` reste la mesure **publiée** (snapshots relisibles, journal),
le simulateur est l'**intrant** de l'optimiseur ; ils traversent le même `advance()`, un test
affirme qu'ils rendent la même suite graine par graine. **Option B** : `game:measure` gagne un
`--dry-run`. **Recommandation : A** — une seconde façon de jouer un pas est interdite, mais une
seconde façon de **ne pas écrire** ne l'est pas, tant que le pas est le même.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — Messenger dès maintenant ?

`.agent/ai.md` le prévoit. **Option A** : synchrone (une commande, des heures possibles), Messenger
quand un run dépassera la session ; **Option B** : `RunOptimizerMessage` + handler dès la tranche 2.
**Recommandation : A** — une infrastructure sans mesure de son besoin.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°3 — la fonction d'aptitude

Le taux de victoire seul, ou victoire + longueur (une victoire plus courte vaut plus) ?
**Recommandation : le taux de victoire seul** dans cette task — la longueur est une seconde
opinion ; elle se mesure et se publie à côté, sans peser.

**Tranché (Raulnet, 2026-08-25) : A.**

## Mesure de fin

Parties/s du simulateur ; `best_score:uniform` à sept lectures vs six ; un run publié (générations,
meilleur vecteur, `provenance: measured`) ; le vecteur retenu vs `deck_plan` sur graines vierges,
deux paires ; `make test` +N ; tout le reste inchangé.

## Hors périmètre — nommé

Changer le défaut (une task à part, sur ce chiffre), `BehaviorTree`, `SearchEngine`, les profils
`design` (ils restent `design`), Messenger (⚖️ n°2).

---

## Tranche 1 — livrée (2026-08-26)

### Livré

- **`GameSimulatorInterface`** (Core, le **neuvième** contrat), `SimulationRequest`,
  `SimulatedMatch` et `GameSimulatorService` — le dispatcheur sur le motif de
  `GameSessionPlayService`, pour la cinquième fois. Aucun nom de jeu, aucun numéro de règle.
- **`RiftboundGameSimulator`** — monte par `RiftboundGameSetup` (la couche « règle du jeu » que
  `RiftboundStartGameSession` `#deux-couches` isole déjà) et déroule par le **même**
  `RiftboundAdvanceSession::advance()`, sans rien écrire.
- **Deux contrats extraits**, chacun sur le précédent de `UnitMight` : `RiftboundStateWriter`
  (trois gestes) et `DecisionJournal` (Core). Leurs jumeaux : `RiftboundInMemoryStateWriter` et
  `DiscardedDecisionJournal`.
- **La septième lecture** — `ActionFeature::OnBoard` (106), lue par `ZoneId::isOnBoard()`.
- **`riftbound:game:simulate`** — écart au cadrage assumé (voir plus bas).

### Trouvé

- **La septième lecture fait PIRE sous des poids uniformes**, ce que le cadrage n'envisageait pas :
  `best_score:uniform` passe de **13-17 à 3-27**, 290 cartes jouées à **119**, 14 choix de cible et
  126 résolutions à **zéro**. À poids +1, `on_board` donne un point de plus à un objet du Board,
  donc un `move:` bat un `play:` plus largement encore — le siège qui note bouge **encore plus** au
  lieu de poser.

  **Publié tel quel, et c'est une bonne nouvelle** : une lecture qui déplace une issue de quatorze
  victoires est le **levier** qu'un optimiseur cherche. Une feature qui n'aurait rien changé lui
  serait inutile.
- **La polarité d'un booléen est elle-même une opinion sous `uniform`.** Nommer la feature
  `in_hand` aurait *amélioré* la mesure, en cachant un choix dans le nom d'une lecture. Elle lit
  donc ce que le règlement lit (`isOnBoard()`, la scission 106), et le chiffre est ce qu'il est.
- **`riftbound:ai:profiles:import` doit être rejoué à chaque feature.** Un test de
  `RiftboundSeatWeights` a rougi en comparant `ActionFeature::uniform()` (7) à la base (6) — la
  table est dérivée, c'est la discipline de `game_rules`, et le test l'a dit avant nous.
- **Un anchor qui porte un COMPTE dérive** : `#deux-nombres-et-pas-six` est renommé
  `#deux-nombres-seulement`.

### Mesuré

| | avant | après |
|---|---|---|
| `riftbound:game:measure`, 30 graines | 105,6 s (**0,284 partie/s**) | — |
| `riftbound:game:simulate`, 30 graines | — | **19,9 s (1,51 partie/s), soit 5,3×** |
| suite par graine, Lux/Garen | `22,50,30,26,45,…` | **identique** |
| agrégats | 17/50/32,1/σ9,5, 20-10, 13 630 pas | **identiques** |
| `best_score:uniform` (siège 0) | 13-17, 290 cartes | **3-27, 119 cartes** |
| `make test` | 1 984 | **1 993** (36 340 assertions) |
| `heuristic_weights` | 6 `neutral`, 8 `design`, 0 `measured` | **7** / 8 / 0 |

`test-suites-check` 1 993 = 1198+208+499+88 · `make stan` [OK] · `make cs` 0/709 ·
`effects:coverage` **inchangée** (19 / 89 / 1 072).

### Écarté nommément

- **`riftbound:game:simulate` est un ÉCART AU CADRAGE** : la spécification demandait « parties/s »
  sans dire qui les produirait, et les deux candidats évidents étaient mauvais (un `--dry-run` est
  l'option B du ⚖️ n°1 ; un script à la racine échappe à `make stan` et `make cs`).
- **Le test des 30 graines n'est PAS dans `make test`** : trente parties persistantes écrivent
  ~24 000 snapshots. Il compare les deux chemins sur **une** graine et quatre champs — dont le
  **nombre de pas**, le plus discriminant.
- Messenger (⚖️ n°2), la longueur dans l'aptitude (⚖️ n°3), et toute lecture que le moteur ne fait
  pas déjà pour une raison de règle.

### À vérifier au merge

`make js-e2e`, `make js-test` et `make db-e2e` n'ont pas été rejoués — aucune ligne de JS, de CSS,
de projection ni de schéma ne bouge. Une prédiction, pas une mesure.

---

## Tranche 2 — livrée (2026-08-26)

### Livré

- **`OptimizerRun` et `HeuristicSnapshot`** (Core, migration `Version20260826025552`) et leurs
  dépôts. Les deux seules tables du schéma qui ne soient pas dérivées d'un fichier de code.
- **`GeneticOptimizer`** (Core) et son vocabulaire : `OptimizerSettings`, `CandidateEvaluator`,
  `EvaluatedCandidate`, `OptimizerOutcome`.
- **`WeightUpdater`** — le premier écrivain de `provenance: measured` du dépôt.
- **`RiftboundCandidateEvaluator`** et **`RiftboundCandidateWeights`** (plugin).
- **`riftbound:ai:optimize`**, synchrone (⚖️ n°2, option A).

### Trouvé

- **Une aptitude sur N parties ne prend que N+1 valeurs.** À six graines, sept valeurs pour douze
  individus : des ex æquo à chaque génération, départagés par l'ordre de l'offre — dont le premier
  est `uniform`. La première rédaction du test « deux graines, deux runs » a rougi pour cette raison
  exacte, et pas par un défaut de graine.
- **Doctrine ordonne ses écritures par TYPE** — `INSERT` avant `DELETE` —, donc rejouer un run
  faisait insérer la génération 0 pendant que l'ancienne était encore là.
  `uniq_heuristic_snapshot_run_generation` refusait. Deux `flush()` sont **nécessaires**.
- **Un profil `measured` survit à `riftbound:ai:profiles:import`**, par construction : l'import
  boucle sur `DesignedProfiles::all()` et ne supprime aucun profil qu'il ne déclare pas. Vérifié
  plutôt que corrigé.
- **L'ordre des refus suit le coût** (les réglages avant les decks), trouvé parce que le test
  tombait sur « Deck introuvable » là où il attendait un refus de réglage.

### Mesuré

`make test` 1 993 → **2 009** (36 403 assertions) · `test-suites-check` 2 009 = 1210+212+499+88 ·
`make stan` [OK], baseline inchangée · `make cs` 0/726 · `make db` rejouée ·
`effects:coverage` inchangée (19 / 89 / 1 072). Run de fumée (4 × 2 × 2, `--dry-run`) : 6,8 s.

### Écarté nommément

Messenger (⚖️ n°2) · la longueur dans l'aptitude (⚖️ n°3) · **l'alternance de siège** — la task-31 a
mesuré que le côté compte, donc alterner mélangerait deux mesures dans un nombre ; il faudrait deux
aptitudes et un ⚖️ que cette task n'a pas · le changement de défaut · le `BehaviorTree`.

### À vérifier au merge

`make js-e2e`, `make js-test` et `make db-e2e` n'ont pas été rejoués à ce commit — la migration
ajoute deux tables qu'aucun écran ne lit.

---

## Tranche 3 — livrée (2026-08-26)

### Livré

- **Deux runs réels**, publiés avec leurs réglages, leur courbe et leur temps.
- **`--mutation` exposée** — la commande promettait que les cinq réglages l'étaient, et c'était
  faux ; le premier run réel a montré que celui-là décide de ce que la recherche peut **atteindre**.
- **La confrontation sur graines vierges**, deux paires, publiée dans
  `.agent/mesures.md#duree-cpu-36`.
- **Le garde « zéro `measured` » RÉÉCRIT** : il affirmait un compte de base que l'optimiseur rend
  caduc ; il affirme désormais que **l'import ne peut jamais forger un `measured`**, ce qui est plus
  durable et vaut autant.

### Trouvé — LA MESURE

**Le premier run n'a rien trouvé, et pas faute de générations** : partant d'`uniform` (poids à +1),
une mutation σ 0,35 ne franchit zéro qu'à ~3σ, donc la région où un poids est **négatif** — la seule
qui exprime « poser avant bouger » — était hors d'atteinte. Courbe plate, vecteur retenu =
`uniform`. À σ 1,2 : **0,250 → 0,875**, et `on_board` **−1,03**.

**Sur des graines que l'optimiseur n'a pas vues** (les siennes vont de 3,5 × 10⁷ à 10⁹ ;
`game:measure` joue 1..30) :

| Siège 0 | Lux / Garen | Lee Sin / Garen |
|---|---|---|
| `deck_plan` — l'aveu | **20 / 10** | **21 / 9** |
| `best_score:uniform` (7 lectures) | 3 / 27 | — |
| **`best_score:lux-v2`** (mesuré) | **20 / 10** | **21 / 9** |

**Il ÉGALE l'aveu et ne le bat pas. Le défaut ne change pas.** Ce qu'il fait quand même : il referme
**tout** l'écart que le score avait creusé (dix-sept victoires), en retrouvant par la mesure une
connaissance qu'un humain avait codée en dur — `ORDER = [Play, Move]` écrit comme un poids négatif.

**Ce n'est pas le même chemin** : 14 graines sur 30 changent de longueur, et le vecteur joue **plus**
que l'aveu (461 cartes contre 427, 31 cibles contre 26, 302 résolutions contre 276) pour le même
nombre de victoires. **Sur la seconde paire il ne change rien du tout** — 246 cartes, 919 taps, 21
cibles, 98 résolutions identiques au chiffre près, 3 graines sur 30 de longueur différente, aucun
gagnant déplacé.

**Le taux du run est optimiste** : 0,875 sur ses graines, **0,667** sur les vierges. C'est
exactement pourquoi la confrontation existe, et pourquoi la commande écrit sa mise en garde.

### Mesuré

`make test` **2 009** (36 403 assertions) · `test-suites-check` 2 009 = 1210+212+499+88 ·
`make stan` [OK], baseline inchangée · `make cs` 0/726 · `effects:coverage` **19 / 89 / 1 072** ·
`make db-e2e` remonte les **sept** plateaux aux mêmes comptes (20/117/15/118/17/46/111) ·
base de mesure supprimée.

**Un passage de `make test` a rendu `zend_mm_heap corrupted` à 52 %**, sur une machine qui faisait
tourner Postgres et l'optimiseur en parallèle ; les deux passages suivants rendent 2 009 verts.
C'est une panne d'environnement de la même famille que le segfault de `make stan` de la task-24, et
un `make test` rouge se raconte.

### Écarté nommément

- **Le changement de défaut**, que la task interdit explicitement — et le chiffre le confirme :
  égaler n'est pas battre.
- **Un run par paire** : `lux-v2` est réglé contre Lux/Garen et la seconde paire mesure un
  **transfert**, ce qui est la question que `OptimizerRun` porte sa paire pour poser.
- **Un budget plus grand** : `OptimizerSettings` `#pourquoi-ces-valeurs` nomme la limite (une pente
  locale, pas un balayage), et l'augmenter est une mesure de plus, pas une correction.
- Messenger (⚖️ n°2), la longueur dans l'aptitude (⚖️ n°3), l'alternance de siège.

### À vérifier au merge

`make js-e2e`, `make js-test` et `make js-e2e-full` n'ont pas été rejoués — aucune ligne de JS, de
CSS ni de projection ne bouge sur les trois tranches, et `make db-e2e` remonte les sept plateaux
inchangés (mesuré, celui-là). Le parcours `@long` déroule Lux contre Garen sous `deck_plan`, dont la
remesure est identique graine par graine : une prédiction, pas une mesure.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="duree-cpu-36"></a>
#### La PREMIÈRE comparaison d'un vecteur MESURÉ à l'aveu — mesurée le 2026-08-26 (task-36)

**La task-31 avait produit le premier chiffre d'un profil qui note, et il perdait** (`#duree-cpu-31`,
13-17 contre 20-10). Celle-ci produit le premier chiffre d'un vecteur **réglé** — `provenance:
measured`, écrit par `riftbound:ai:optimize` — et la question qu'elle pose est celle que la task-31
laissait ouverte : *quel vecteur bat `first_play_then_first_move` ?*

**LE RUN, publié avec ses réglages** — c'est ce qui le rend refaisable, et c'est la condition d'un
`measured` :

| | `lux-v1` | `lux-v2` |
|---|---|---|
| réglages | 12 × 8 × 6, σ 0,35, graine 1 | 12 × 8 × **8**, σ **1,2**, graine 7 |
| parties simulées | 576 | 1 152 |
| temps | **201,5 s** (2,86 partie/s) | **466,7 s** (2,47 partie/s) |
| courbe (taux par génération) | 0 / 0 / 0 / **0,167** / 0 / 0 / 0 / 0 | 0,250 / 0,375 / 0,375 / 0,625 / **0,875** / 0,875 / 0,625 / 0,625 |
| vecteur retenu | **`uniform` inchangé** | `on_board −1,03`, `exhausted −1,94`, … |

<a id="le-pas-etait-trop-court"></a>
**⚠️ LE PREMIER RUN N'A RIEN TROUVÉ, ET LA CAUSE N'ÉTAIT PAS LE NOMBRE DE GÉNÉRATIONS.** Sa courbe
est plate et son « meilleur » est le vecteur de départ. La population part d'`uniform`, c'est-à-dire
de poids à **+1** ; une mutation d'écart-type 0,35 ne franchit zéro qu'à ~3σ, donc **la région où un
poids est NÉGATIF était pratiquement hors d'atteinte** — et c'est la seule qui exprime « poser avant
bouger », la connaissance que `ORDER = [Play, Move]` code en dur.

Ce n'était donc pas un manque de budget mais un **pas trop court**. `--mutation` est exposée pour
ça, et le second run le montre : à σ 1,2 la courbe monte de 0,250 à 0,875, et le vecteur retenu
porte `on_board` **négatif**. C'est la découverte de la tranche, et elle n'était dans aucun cadrage.

**LA CONFRONTATION, sur des graines que l'optimiseur N'A PAS VUES.** Les siennes sont tirées entre
1 et 10⁹ (les huit blocs relevés vont de 35 177 904 à 996 756 948) ; `riftbound:game:measure` joue
les graines **1 à 30**. La virginité est donc vérifiée et non supposée.

| Siège 0 | Lux / Garen | Lee Sin / Garen |
|---|---|---|
| `deck_plan` — **l'aveu** | **20 / 10** | **21 / 9** |
| `best_score:uniform` (6 lectures, task-31) | 13 / 17 | — |
| `best_score:uniform` (7 lectures, tranche 1) | **3 / 27** | — |
| **`best_score:lux-v2`** (mesuré) | **20 / 10** | **21 / 9** |

**LE VECTEUR MESURÉ ÉGALE L'AVEU ET NE LE BAT PAS**, sur les deux paires, et le résultat est publié
tel quel — la task écrivait que « *le résultat peut être « pas mieux », et il se publie* ». **Le
défaut ne change donc pas** : `deck_plan` garde `first_play_then_first_move`, et le ⚖️ n°1 de la
task-31 (« *ce dépôt change un défaut sur un chiffre* ») est respecté par le chiffre lui-même.

**Ce que ça vaut quand même, et c'est considérable** : l'optimiseur a refermé **tout** l'écart que
le score avait creusé — de 3-27 à 20-10, dix-sept victoires. Il a donc **retrouvé par la mesure**
une connaissance qu'un humain avait codée en dur, sans qu'on la lui donne : le vecteur retenu porte
`on_board` négatif, c'est-à-dire « poser avant bouger », qui **est** `ORDER = [Play, Move]` écrit
comme un poids.

**Ce n'est PAS le même chemin pour autant**, et c'est ce que la suite par graine dit :
**14 graines sur 30 changent de longueur** sur Lux/Garen, 16 sont identiques. Le total est le même,
les parties non — et le vecteur joue **plus** que l'aveu (461 cartes contre 427, 31 choix de cible
contre 26, 302 résolutions contre 276) pour le même nombre de victoires.

**LA SECONDE PAIRE MESURE UN TRANSFERT, et c'est la question que `OptimizerRun` porte la paire pour
poser** : `lux-v2` a été réglé contre `Lux / Garen`, donc l'appliquer à `Lee Sin / Garen` demande
s'il a appris quelque chose du jeu ou de cette liste-là. Réponse : **il ne change rien du tout** —
246 cartes, 919 taps, 21 cibles, 98 résolutions, **identiques au chiffre près**, et seules **3
graines sur 30** changent de longueur sans qu'aucune ne change de gagnant. Sur cette paire, le
vecteur et l'aveu prennent les mêmes décisions.

<a id="le-taux-du-run-est-optimiste"></a>
**⚠️ ET LE TAUX DU RUN EST OPTIMISTE — mesuré, et c'est exactement pourquoi les graines vierges
existent.** `lux-v2` rend **0,875** sur ses propres graines et **0,667** (20/30) sur les vierges.
L'écart n'est pas une erreur : une aptitude sur huit parties ne prend que neuf valeurs, la sélection
retient le meilleur de douze individus sur ce petit échantillon, et ce qu'elle retient est en partie
de la chance. C'est la raison pour laquelle la commande écrit sa propre mise en garde à la fin de
chaque run, et pour laquelle un `provenance: measured` ne vaut que confronté.

**Ce que ça ne dit PAS**, et c'est la phrase des treize remesures précédentes, retournée une seconde
fois : rien ici ne juge le **principe** du score, ni les sept lectures, ni l'algorithme. Ce qui est
mesuré est **un** vecteur, réglé contre **une** paire, avec **un** budget de 1 152 parties — et le
budget est nommé comme la limite la plus probable (`OptimizerSettings` `#pourquoi-ces-valeurs` : il
ne balaie pas un espace à sept dimensions, il en descend une pente locale).

## Journal des .agent

Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le 2026-09-04 (task-62), mot pour mot.

# LE SIMULATEUR SANS BASE — la MÊME partie que `riftbound:game:measure`, sans écrire une ligne
# (task-36, ⚖️ n°1 tranché par Raulnet : les deux existent). Il traverse le MÊME
# `RiftboundAdvanceSession::advance()` que `POST /api/sessions/{id}/advance` : `services.yaml`
# déclare un SECOND service de cette classe dont DEUX collaborateurs sur dix sont remplacés (un
# writer en mémoire, un journal jeté), donc les politiques, le moteur de tour, le compilateur
# d'effets et le Process of Play sont les mêmes INSTANCES DE CODE.
# MESURÉ : 1,51 partie/s contre 0,284 pour `game:measure` (19,9 s contre 105,6 s pour les mêmes 30
# graines, soit 5,3×), et la MÊME partie — 17/50/32,1/σ9,5, 20-10, 13 630 pas, suite identique
# GRAINE PAR GRAINE. L'aller-retour de sérialisation est CONSERVÉ : ce qui est économisé est la
# base et rien d'autre.
# CE QU'IL NE REMPLACE PAS, et c'est ce qui justifie les deux : aucun snapshot, aucun journal, donc
# aucune des colonnes que `game:measure` en tire (cartes, taps, cibles, résolutions par effet, Burn
# Out). Une partie simulée n'a pas d'histoire. Il n'a besoin d'AUCUNE base jetable.

### Ce que `.agent/ai.md` décrivait de l'optimiseur — déménagé de `.agent/ai.md`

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

### Depuis `CLAUDE.md` § Commands (task-152, 2026-09-24)

```bash
# L'OPTIMISEUR GÉNÉTIQUE (phase 5) — le premier écrivain de `provenance: measured` du dépôt.
# N individus (un vecteur de poids chacun), G générations, sélection par TAUX DE VICTOIRE SEUL
# (⚖️ n°3 — la longueur est mesurée et publiée à côté, jamais pesée), croisement uniforme, mutation
# gaussienne signée. SYNCHRONE (⚖️ n°2) : un run par défaut coûte 576 parties, ~3,5 min.
# DÉTERMINISTE : tout le hasard vient d'un `Randomizer` dérivé de la graine du run par opération
# NOMMÉE, donc deux runs de même graine sont le même run — sans quoi un poids `measured` serait un
# nombre que personne ne sait refaire. Un test le tient dans les deux sens.
# IL ÉCRIT `optimizer_runs`, `heuristic_snapshots` (la courbe, une ligne par génération) et un
# `AiProfile` jouable dans la foulée par `--behaviour1=best_score:{nom}`, chez `game:measure` comme
# sur `POST /api/sessions`. Un nom inconnu reste refusé en `422` à la création.
# LES CINQ RÉGLAGES SONT EXPOSÉS et étiquetés `design` : ce ne sont ni des rangs dans une
# distribution ni des affirmations sur le jeu, mais les réglages d'un algorithme de RECHERCHE — ils
# ne décident d'aucun coup. Le coût est publié AVANT le run, ce qui permet de dire non.
# ⚠️ `--mutation` DÉCIDE DE CE QUE LA RECHERCHE PEUT ATTEINDRE, et le premier run réel l'a montré :
# la population part d'`uniform` (poids à +1), donc à σ 0,35 un poids NÉGATIF — le seul qui exprime
# « poser avant bouger » — n'est atteint qu'à ~3σ. Huit générations à 0,35 rendent `uniform`
# inchangé, courbe plate ; à σ 1,2 la courbe monte de 0,25 à 0,875. Ce n'était pas un manque de
# générations mais un PAS TROP COURT.
# LE RÉSULTAT MESURÉ EST PUBLIÉ TEL QUEL : .agent/mesures.md#duree-cpu-36.
```

### Depuis `.agent/database.md` (task-152, 2026-09-24) — la provenance sur une base fraîche

**UN ZÉRO `measured` SUR UNE BASE FRAÎCHE DIT « aucun run n'a été gardé ici », et jamais « cette
colonne n'a pas de producteur »** : `make db` ne rejoue aucun run, parce qu'un run est une **mesure**
et qu'une mesure ne se reconstruit pas. Ce qu'un test garde est l'autre bord, et il vaut autant —
**l'import ne peut jamais forger un `measured`** : cette étiquette ne s'obtient que par un run, avec
sa graine, ses réglages et sa paire de decks.

**Le compte `neutral` SUIT LE VOCABULAIRE et montera encore**, ce qui est une propriété de `uniform`
et non un accident : ce profil est exhaustif par **construction**, donc une lecture de plus n'y est
pas une opinion de plus — c'est toujours l'absence de choix, sur une lecture de plus. Les quatre
profils de **conception**, eux, ne bougent pas : ils ne pondèrent que les deux lectures dont
`.agent/ai.md` publie un nombre, donc une lecture de plus leur est **absente** de plus.

### Depuis `.agent/database.md` (task-152, 2026-09-24) — `optimizer_runs` et `heuristic_snapshots`

Écrites par la task-36 (2026-08-26), et ce sont les deux seules tables de ce schéma qui **ne sont
pas dérivées d'un fichier de code**. La distinction décide de leur cycle de vie : `game_rules`,
`ai_profiles` et `heuristic_weights` se reconstruisent à chaque `make db` depuis leur source ; un run
est une **mesure**, donc il ne se reconstruit pas — il se **refait**, en rejouant
`{jeu}:ai:optimize` avec la même graine.

**Elles existent pour que `provenance: measured` ne soit pas une affirmation en l'air.** La colonne
promet « réglée contre un taux de victoire » ; sans ces deux tables, la promesse serait
invérifiable — un nombre étiqueté, et rien pour dire par quoi, sur combien de parties ni contre qui.
C'est l'exigence que `.playbook.json` `derivedFrom` tient déjà pour un plan de deck.

**La PAIRE de decks est un champ du run, et c'est le plus important après le taux.**
`.agent/moteur.md` répète depuis la task-07 qu'« *une mesure CPU vs CPU est d'abord une mesure de ce
que le corpus laisse jouer* », et treize remesures l'ont vérifié : un vecteur réglé contre une liste
n'est **pas** un verdict sur le jeu. Les deux références sont `ON DELETE SET NULL` — la stance de
`game_session_seats.deck_id`, un `{jeu}:decks:import` réécrivant les listes à chaque `make db` — et
les deux **noms** sont recopiés à côté, ce qui survit à la remise à zéro.

**`heuristic_snapshots` porte un JSON de poids là où `heuristic_weights` porte une ligne par
lecture**, et ce n'est pas une incohérence. La seconde doit répondre à « combien de poids de ce dépôt
sont réellement mesurés », donc porter une provenance par poids ; une génération intermédiaire n'a
aucune provenance à porter — elle n'a jamais été retenue, aucun siège ne l'a jouée. C'est une
**trace**, pas un profil.

**Les graines de chaque génération y sont recopiées**, et il le fallait : deux générations ne jouent
pas les mêmes parties, donc deux taux de ce tableau **ne se comparent pas** directement. Un taux qui
baisse d'une ligne à la suivante peut être le même vecteur sur des parties plus dures.

### Depuis `.agent/roadmap.md` (task-152, 2026-09-24) — le résultat de la phase 5

**Ce que la phase 5 a produit comme RÉSULTAT, et il est publié tel quel** : le vecteur mesuré
**égale** la politique d'aveu sur des graines vierges (20-10 et 21-9, deux paires) et ne la bat pas,
donc **le défaut ne change pas**. Il referme en revanche tout l'écart que le score avait creusé
(3-27 → 20-10) en retrouvant par la mesure une connaissance qu'un humain avait codée en dur.
`.agent/mesures.md#duree-cpu-36`.

### Depuis `.agent/ai.md` (task-152, 2026-09-24) — le résultat publié tel quel

**Le résultat est publié tel quel, et le DÉFAUT ne change pas** : un vecteur mesuré a battu la
politique d'aveu sur les deux paires, et le défaut du plugin reste `deck_plan` — pour une raison
**structurelle** et non une mesure. Un défaut ne peut pas nommer un profil `measured`, qu'aucune base
fraîche ne porte : `make db` ne rejoue aucun run, et un `behaviour` dont le profil n'existe pas est
refusé en `422` à la création. **Ce qui débloquerait le changement est un chemin par lequel un
`measured` existe dans une base fraîche**, et les deux formes possibles se contredisent chacune avec
une doctrine de ce dépôt — c'est donc un ⚖️ à part, pas une ligne de code
(`.agent/roadmap.md`, phase 5).
