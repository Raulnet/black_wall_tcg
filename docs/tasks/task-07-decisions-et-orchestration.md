# Task 07 — Décisions, orchestration, boucle IA

**Transversale : avance tranche par tranche avec 02→06. Première tranche exécutable dès
maintenant (voir §4).**

## Objectif

Chaque point où la partie attend quelqu'un est servi des deux côtés : un humain reçoit
l'attente et ses actions légales puis l'exécution s'arrête ; un CPU reçoit une vue masquée
et répond par une politique **nommée**. C'est la §85 de la guideline (le cycle décisionnel
fondamental) — dont le dépôt possède déjà le squelette, qu'il s'agit d'étendre sans le
casser.

## Références

- Guideline §21-22 (Mulligan humain/IA — fait), §33-35 (une décision à la fois), §45
  (interruption humaine), §61-64 (Decision Request/Provider, boucle, arrêt), §80-82
  (Next Decision, orchestrateur, principe d'arrêt), RFT-GAME-004/005/019/020/021.
- `.agent/routing.md` (`advance` un pas, création/action n'avancent rien),
  `.agent/database.md` (sièges, `behaviour`, `session_decisions`).

## Existant — le squelette est là, le vérifier avant d'étendre

| Quoi | Verdict |
|---|---|
| `advance` un-pas, arrêt structurel sur siège humain (le pas n'existe pas si `awaiting.seat` est humain), boucle côté client | **Conserver — c'est l'arbitrage rendu** (README). La « boucle automatique AI » de §63 est déjà réalisée par le client qui rappelle. |
| `RiftboundSeatPolicyResolver`, `behaviour` opaque, résolution à la création (une faute de frappe échoue tôt) | **Conserver et étendre** : le résolveur gagne une dimension (voir §2). |
| Politiques de mulligan + `MulliganView` (masquage structurel) | **Conserver** — c'est le modèle à généraliser, pas un cas particulier. |
| `session_decisions` (décision, alternatives, `decided_by`, refus) | **Conserver** ; chaque nouveau kind de décision y écrit, une tâche imposée jamais (la distinction est documentée en base). |
| `CpuMulliganStep` | **Conserver** comme patron du « pas CPU » : les nouveaux kinds suivent sa forme. |

## Spécification

### 1. Le contrat d'une décision, quel que soit le kind

Pour chaque `AwaitingKind` qui gagne un producteur (03 : `pay`, `reaction` ; 04 :
`target`, `choice`, `order_triggers` ; 06 : `showdown`, `choose_staged`), la tranche qui
le produit livre **les deux moitiés dans le même commit** :

- **humain** : `projection.awaiting` porte le kind, sa règle, le siège ; `legalActions`
  liste les réponses (dont l'équivalent du Pass quand la règle en offre un) ; `POST
  /action` les accepte ; l'exécution s'arrête (RFT-GAME-019) ;
- **CPU** : une politique nommée répond, sa décision et ses alternatives vont dans
  `session_decisions` (`decided_by` = la politique, RFT-GAME-024).

Un kind produit sans l'une des deux moitiés est un blocage de partie pour un type de
siège : interdit.

### 2. Les politiques CPU au-delà du mulligan

`behaviour` reste UNE chaîne opaque en base (contrat Core) désignant un **profil** ; côté
plugin, le résolveur mappe profil × kind → politique. Le profil par défaut (`deck_plan`,
avec son repli lisible dans la partie) s'étend : chaque kind reçoit une politique par
défaut délibérément simple et nommée pour ce qu'elle fait (`pass_always` pour reaction,
`first_legal` pour target…) — une partie mesurée doit nommer ce qui a répondu, pas
prétendre à l'intelligence. `AiEngine`/`CardScorer` (`.agent/ai.md`) remplaceront ces
politiques **derrière la même interface** : c'est le point d'insertion, rien d'autre ne
bouge.

### 3. Les vues masquées, généralisées

`MulliganView` devient le patron : chaque kind définit la vue que sa décision a le droit
de lire (RFT-GAME-023 — jamais la main adverse, jamais l'ordre d'un deck). Une politique
reçoit sa vue, pas le `Boardgame`. La task-09 porte le versant projection/HTTP de la même
règle ; ici c'est le versant IA, structurel comme aujourd'hui.

### 4. Première tranche — exécutable sans attendre 02

Deux écarts déjà connus, fermables tout de suite :

- **`END_TURN` est-il consigné ?** La 305 (finir la Main Phase) est une décision du Turn
  Player (§65) ; vérifier qu'elle écrit sa ligne `session_decisions` pour les deux types
  de sièges, l'ajouter sinon.
- **Le test du contrat des deux moitiés** : pour les kinds déjà produits (`mulligan`,
  `discretionary`), un test qui vérifie « chaque kind produit a un chemin humain ET un
  répondeur CPU » — le garde-fou sur lequel les tranches suivantes s'appuieront.

## Décisions ouvertes ⚖️ — rendues (Raulnet, 2026-08-15)

- **La granularité des profils — tranchée : un `behaviour` = un profil complet.** Un siège
  mesuré se nomme d'un mot, le contrat en base ne bouge pas ; le résolveur du plugin mappe
  profil × kind → politique, et les profils d'IA de la phase 3 s'insèreront derrière la
  même interface.
- **Le profil par défaut `deck_plan` devient ACTIF — tranché le même jour.** Chaque kind de
  la Main Phase reçoit sa politique par défaut délibérément simple et nommée pour ce
  qu'elle fait (un aveu, jamais une prétention de stratégie) : jouer une carte jouable,
  bouger une unité — ce qui rend enfin les combats et les fins par points atteignables en
  CPU vs CPU. La durée de partie se REMESURE et remplace le chiffre de la task-06 en
  roadmap (71 demi-tours, variance zéro — un chiffre daté d'avant les politiques actives).
  Les mesures du mulligan ne bougent pas : elles nomment leurs politiques explicitement.

## Critères d'acceptation

- Le test du contrat des deux moitiés passe pour chaque kind produit, et échoue si un enum
  gagne un producteur sans répondeur CPU ou sans chemin `POST /action`.
- Une partie mixte humain/CPU s'arrête à chaque décision humaine et n'avance jamais à sa
  place ; une partie CPU/CPU va au bout par `advance` seul.
- `session_decisions` raconte une partie complète : qui, quoi, parmi quoi, décidé par
  quelle politique — y compris les Pass et le END_TURN.
- `make test`, `make stan` muets.

## Hors périmètre

`AiEngine`, `BehaviorTree`, `CardScorer`, `HeuristicWeight` (phase 3 roadmap — le point
d'insertion est défini ici, pas leur contenu) ; `.rb-bd__waiting` ; les décisions d'un
`SearchEngine`.
