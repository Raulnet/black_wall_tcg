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

### Tranche 2 — la confrontation (temps 2)

Sur au moins les deux decks de référence du dossier deck-analyse : `measure` en croisé
(`keeps_for:{critère}` contre `keep` et `unplayable_first_turn`, les quatre blocs habituels) et
`oracle` pour l'écart au plafond. Les nombres se publient dans le dossier deck-analyse comme les
mesures existantes. **Si le plan dérivé fait pire qu'`unplayable_first_turn`, c'est un résultat,
pas un échec** : il rouvre l'étude — c'est exactement le cycle, exercé pour la première fois.

## Décisions ouvertes ⚖️ — trois rendues le 2026-08-15, une reste à trancher sur données

1. **Le critère qui nomme LA chaîne** quand le deck en porte plusieurs — **la seule encore
   ouverte, et elle se tranche sur les données des 34 decks, pas sur une intuition.** Pistes :
   la probabilité d'assemblage (KPI 6 / `kpi-combo`), le nombre de copies des deux extrémités,
   une passe d'oracle par chaîne candidate. Protocole imposé : le dériveur calcule les candidats
   sur tout le corpus, la comparaison chiffrée est présentée à Raulnet, et le critère est nommé
   **après** — jamais avant.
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
