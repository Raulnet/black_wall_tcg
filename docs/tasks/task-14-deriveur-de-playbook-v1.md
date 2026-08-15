# Task 14 — Dériveur de playbook, v1 (chaîne + mulligan)

**Hors de la série 01→13** : cette task ne traduit pas la guideline workflow mais « Le cycle du
plan » (`.agent/roadmap.md`, guideline corrigée le 2026-08-14 — le plan d'un deck se **dérive**
de son étude, se **confronte** en simulation puis en parties réelles, et tout écart **corrige
l'étude**). Cadrée le 2026-08-14, **sans code** : les ⚖️ se posent au moment d'écrire.

## Objectif

Un deck du corpus obtient un `Resources/Decks/{slug}.playbook.json` **dérivé de son étude** — la
chaîne nommée depuis l'inventaire de l'étape 12, les valeurs visées de la main d'ouverture lues
dans ses KPI — et un siège CPU en `deck_plan` cesse de se replier : `KeepsForPlanPolicy` répond,
le snapshot nomme la politique du plan. Le même jour, la dérivation est **confrontée** en
simulation : `riftbound:mulligan:measure` chiffre la politique dérivée contre les politiques
existantes, `riftbound:mulligan:oracle` chiffre son écart au plafond. Le comportement obtenu
n'est pas « un fichier existe » : c'est « un plan dérivé joue, et son écart est mesuré ».

**Borne assumée : le mulligan seulement.** Le moteur ne sait jouer que 11 cartes et un siège CPU
n'en joue aucune (task-07) ; toute section « quoi jouer au tour N » serait dérivable mais
**inconfrontable** — ce que la stratégie interdit : une analyse doit être confrontable avant
d'être juste. Chaque section future du playbook s'ajoute quand le moteur sait exercer ce qu'elle
affirme, pas avant.

## Références

- `.agent/roadmap.md` « Le cycle du plan » et « Ce qu'une étude externe du playbook a ajouté » ;
  `.agent/database.md` (`deck_plan`, « le repli se lit dans la partie et non dans la colonne »).
- `src/Plugin/Riftbound/document/deck-analyse/` : étape 10 (mesure croisée du mulligan), étape 12
  (inventaire de chaînes), `kpi-draw`, `kpi-combo`, `limits.md#on-the-play-deux-decks`.
- Règle 117 — le seul point de règle que la v1 touche.

## Existant — tout est écrit sauf le dériveur

| Quoi | Verdict |
|---|---|
| `RiftboundDeckInteractions::derive` — l'inventaire des chaînes d'un deck (pairings, clefs) | **Conserver** : la source de la chaîne. Le dériveur le lit, ne le réimplémente jamais — l'étape 12 a payé deux fois pour apprendre que deux dérivations d'un même fait divergent en silence. |
| `ChainCriteriaFactory` / `DerivedChain` — résout une chaîne **nommée**, rend la courbe de critères | **Conserver le contrat, mettre à jour le docblock** : il cite l'ancienne doctrine (« la raison même pour laquelle un playbook est déclaré »). Le contrat, lui, ne bouge pas : chaîne nommée, jamais de repli silencieux. Ce qui change est *qui nomme*. |
| `DeckPlaybookLoader` — lit `{slug}.playbook.json` : `archetype`, `entries[]` (`criterion`, `chains`, `combos`, `against`, `onThePlay`) | **Conserver et mettre à jour** : le format existant est celui que le dériveur remplit — pas de second format. Le docblock (« hand-written… not generated ») et le message d'erreur (« A plan is declared, never derived ») citent l'ancienne doctrine. |
| `KeepsForPlanPolicy` (`keeps_for:{critère}`) + `RiftboundSeatPolicyResolver` | **Conserver** : les consommateurs, en attente de données. Seul le critère de chaîne est câblé — suffisant pour la v1, qui dérive une chaîne. |
| Les 27 KPI, `resources/deck-baseline/`, `riftbound:deck-analyse:remeasure` | **Conserver** : la source des valeurs visées, et la discipline de suivi (un chiffre publié se re-mesure). |
| `riftbound:mulligan:measure` / `riftbound:mulligan:oracle` | **Conserver** : le temps 2 tout entier, déjà écrit. L'oracle a déjà produit l'argument de cette task : le critère actuel sature au tour 2. |

## Spécification

### Tranche 1 — le dériveur

Une commande (nom ⚖️ n°4) produit `Resources/Decks/{slug}.playbook.json` depuis l'étude du deck :

- la **chaîne** : nommée depuis l'inventaire de l'étape 12, sous un critère de sélection
  **mesuré** (⚖️ n°1) quand le deck en porte plusieurs ;
- les **valeurs visées du mulligan** : le `criterion` de l'entrée, construit depuis les KPI du
  deck — jamais un seuil choisi ;
- la **traçabilité** : chaque valeur du fichier cite sa mesure (quel KPI, quelle dérivation).
  C'est la différence contractuelle entre une hypothèse et un verdict : une hypothèse cite ce
  qui la fonde, un verdict ne cite rien ;
- la **provenance** : le fichier porte de quoi identifier la version de l'étude qui l'a produit
  (⚖️ n°2), pour que le snapshot puisse un jour dire quel plan — et quelle version — a joué ;
- **idempotence** : deux runs sur le même corpus produisent le même fichier, et le fichier est
  **suivi dans git** (⚖️ n°3) — toute dérive de l'étude produit alors un diff, même raisonnement
  que `deck-baseline`.

Un guide de deck lu reste un **intrant de contrôle**, jamais la source : si la dérivation ne
retrouve pas le plan que le guide décrit, l'écart s'instruit (vraisemblablement dans
`limits.md`), il ne s'écrase pas.

### Tranche 2 — la confrontation (temps 2) — **bloquée par le ⚖️ n°1**

**Les deux decks de référence du dossier deck-analyse — `Zed Lex 1` et `Lux Infinite Combo` —
portent tous deux plusieurs chaînes, donc ils font partie des 26 refusés.** La confrontation ne
peut pas se faire là où les mesures existantes sont publiées tant que le critère de sélection n'est
pas nommé ; la faire sur l'un des 6 decks dérivés mesurerait un plan contre des chiffres que
personne n'a publiés pour lui.

Sur au moins les deux decks de référence du dossier deck-analyse : `measure` en croisé
(`keeps_for:{critère}` contre `keep` et `unplayable_first_turn`, les quatre blocs habituels) et
`oracle` pour l'écart au plafond. Les nombres se publient dans le dossier deck-analyse comme les
mesures existantes. **Si le plan dérivé fait pire qu'`unplayable_first_turn`, c'est un résultat,
pas un échec** : il rouvre l'étude — c'est exactement le cycle, exercé pour la première fois.

## Décisions ouvertes ⚖️ — trois rendues le 2026-08-15, une reste à trancher sur données

1. **Le critère qui nomme LA chaîne** quand le deck en porte plusieurs — **la seule encore
   ouverte.** Le protocole a été suivi : le dériveur calcule les candidats sur tout le corpus,
   **refuse** les decks à plusieurs chaînes plutôt que d'en préférer une, et publie la comparaison
   (`riftbound:playbook:derive --candidates`). Les données sont ci-dessous ; le critère se nomme
   **après**.

   **L'état du corpus, chaînes utilisables comme plan** — 34 decks : **2** sans chaîne, **6** à une
   seule (leur playbook est écrit), **26** refusés. 27 chaînes écartées sous deux motifs mesurés
   (`out_of_hand`, `degenerate` — voir « Ce que la tranche 1 a trouvé »).

   **Les trois candidats envisagés ne s'accordent que sur 7 des 26 decks (27 %)** :

   | Candidat | Ex æquo | Sans réponse | Ce que la mesure lui reproche |
   |---|---|---|---|
   | assemblage max (KPI 6, main d'ouverture) | 2 / 26 | 0 | sélectionne la clef la plus **large**, pas le plan : sur `Zed Lex 1` il désigne `zone:self:hand` là où l'étape 10 a étudié `event:move_completed` |
   | goulot d'exemplaires max (min des deux bouts) | 6 / 26 | 0 | peu discriminant, et un compte de copies ne dit rien de ce que la chaîne **fait** |
   | plafond max (étape 12) | 3 / 26 | **3 / 26** | n'existe que sur les clefs `event:` — ce n'est pas un ordre total sur les candidats |

   **Une quatrième piste est apparue dans les données et n'a pas été prise**, parce qu'elle décide
   de *ce qui compte comme une chaîne* : restreindre les candidats à la nature `trigger_enabling`
   (les clefs `event:`), qui est ce que les étapes 10 et 12 appellent une chaîne — `zone:` et
   `resource:` étant `cost_enabling`. Le corpus donnerait alors **9** decks sans chaîne, **11** à
   une seule et **14** à plusieurs. Elle ne clôt donc pas le ⚖️ seule, mais elle réduit de 26 à 14
   les decks où il se pose, et elle écarte `zone:self:hand`, qui gagne aujourd'hui la colonne
   assemblage sans décrire aucun plan.

   Une cinquième reste non mesurée : **une passe d'oracle par chaîne candidate**. Elle est la seule
   qui jugerait une chaîne par ce qu'elle **rapporte** plutôt que par sa forme, et le coût est réel
   (≈ 90 chaînes × N parties × 11 branches). À instruire si aucune des quatre ci-dessus ne
   convainc — mais l'oracle est un **plafond**, jamais une stratégie, donc ce qu'il mesurerait est
   l'écart d'une chaîne à son propre plafond, pas sa supériorité sur une autre.
2. **La provenance — tranchée (Raulnet, 2026-08-15)** : un bloc `derivedFrom` au niveau du
   fichier — date de dérivation, empreinte du corpus (la liste du deck), et pour **chaque**
   valeur du playbook la mesure qui la fonde (quel KPI, quelle dérivation). C'est l'exigence de
   traçabilité de la spec regroupée sous une forme que le snapshot pourra citer au temps 3.
3. **Le suivi git — tranché (Raulnet, 2026-08-15)** : suivi, comme `deck-baseline`. Le diff est
   le seul garde contre une étude qui bouge en silence.
4. **`archetype` — tranché (Raulnet, 2026-08-15)** : valeur d'aveu nommée en v1 (`underived` ou
   équivalent), jamais une prétention — même logique que `never_plays_a_card`. L'archétype réel
   viendra avec l'étude qui sait le fonder (DeckProfile / CardKnowledge). Si le loader refuse la
   valeur d'aveu, c'est le loader qu'on amende, pas l'aveu qu'on maquille. Le **nom de la
   commande** suit la convention existante (`riftbound:playbook:derive`) — réglé par convention,
   pas un arbitrage.

## Ce que la tranche 1 a trouvé — livrée le 2026-08-14

Trois découvertes, toutes issues du même endroit : **le KPI 6 et `ChainDistanceCriterion` ne posent
pas la même question, et rien ne le disait.** Le premier demande « ce deck peut-il assembler la
chaîne ? » et tient pour toujours disponible ce qui n'est jamais tiré (Chosen Champion 108.3.d,
Champion Legend) ; le second ne regarde que la **main**.

- **Une chaîne peut être hors de portée de toute main** (`out_of_hand`). Quand une extrémité n'a
  aucun exemplaire tirable, le critère reste à distance ≥ 1 pour toujours et `KeepsForPlanPolicy`
  mulliganerait **toutes** les mains jusqu'à la limite, après une carte qu'aucune pioche ne peut
  donner. C'est un défaut qui n'aurait rien fait planter.
- **Une « chaîne » peut n'avoir qu'un bout** (`degenerate`) : une extrémité entièrement contenue
  dans l'autre, donc deux rôles qui sont la même carte. Le KPI 6 le diagnostique en **refusant de
  chiffrer** ; le test passe donc par le silence de la mesure et non par un second calcul de
  recouvrement. `ChainDistanceCriterion` ne s'en apercevrait pas — il vérifie que deux rôles sont
  non vides, jamais qu'ils sont **distincts**.
- **44 chaînes portent un rôle garanti**, et leur chiffre d'assemblage répond alors à la question
  du KPI, pas à celle du mulligan. Sur `Zed Lex 1`, `zone:self:hand` a le Legend d'un bout et le
  Chosen Champion de l'autre : le KPI publie **1,0000**, ce qui est vrai de SA question. Le nombre
  est marqué d'un astérisque plutôt que tu ou corrigé.

**Recoupement qui valide l'approche** : la probabilité d'assemblage est le KPI 6 posé sur les deux
extrémités, en main d'ouverture (tour 0 — `cardsSeen()` ajoute une pioche par tour, donc le tour 1
en verrait cinq et répondrait à autre chose). Sur `Zed Lex 1` / `event:move_completed` elle rend
**0,1354**, exactement la forme close que l'étape 10 publie pour `chain_distance:…:d0`.

**Le point `d0` n'est pas un seuil coupé** : c'est la définition de « la chaîne tourne » — une
chaîne à laquelle il manque un rôle ne peut pas être jouée. L'étape 10 l'a mesuré dans les deux
sens (`keeps_for:d0` domine faiblement `keeps_for:d1`, et se tromper de point coûte quatre fois
plus cher que de ne pas jouer le plan).

## Critères d'acceptation

- Le dériveur tourne sur **tout le corpus** sans erreur ; relancé, il ne produit **aucun diff**.
- Chaque valeur d'un playbook produit est traçable à une mesure nommée — un test le vérifie sur
  la structure du fichier, pas sur un exemple.
- Sur un deck avec playbook, une partie `deck_plan` ne se replie plus : le snapshot porte
  `keeps_for:{critère}` — le contrat « le repli se lit dans la partie » montre pour la première
  fois un plan suivi.
- Les mesures du temps 2 existent pour les decks de référence et sont publiées dans le dossier
  deck-analyse.
- Les docblocks et messages qui citent « déclaré, jamais dérivé » (`ChainCriteriaFactory`,
  `DeckPlaybookLoader`) sont repris **dans le même chantier** — pas un de plus ne doit survivre.
- `make test`, `make stan` muets.

## Hors périmètre

- Toute section du playbook au-delà du mulligan (« quoi jouer au tour N ») — inconfrontable tant
  que le moteur ne l'exerce pas.
- `CardKnowledge` (graphe de synergies événement → écouteur, combos par cycles de causalité —
  les deux idées de l'étude externe) : enrichissement des versions suivantes du dériveur,
  phase 3. La v1 n'en a pas besoin : la chaîne et les KPI suffisent.
- **Persister le `MulliganOutcome`** — le successeur immédiat (temps 3 du cycle), item roadmap à
  part entière, séquencé juste derrière cette task.
- Les profils d'IA et `risk_tolerance` — l'autre moitié du tableau du mulligan : le playbook dit
  *ce qu'on cherche*, jamais *jusqu'où creuser*.
- `against` (le plan qu'on croit affronter) et les critères non-chaîne de
  `RiftboundSeatPolicyResolver`.
