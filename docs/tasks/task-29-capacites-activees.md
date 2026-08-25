# Task 29 — les capacités activées (376-381, 398, 338.1.a, 347.1)

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Moteur, **trois tranches**, un schéma
probable (un item de Chain de sorte `ability` posé par un joueur, avec son coût pendant), un ⚖️ de
plateau à part (le geste « activer »). Sixième des huit suites, et la plus grosse : **170 cartes**
refusées sous `unsupported_ability: activated`, le premier motif du corpus. C'est elle qui peut
doubler — les coûts non standard (357.2) ouvrent trois motifs à la fois (`activated`,
`additional_cost` ×50, `accelerate` ×39).

## Le fait

```
377.     Activated Abilities are repeatable effects with a cost. They follow a process of going
         onto the chain and resolving, similar to Playing a Card.
377.1.   Cost before ":", effect after.
377.3.a.1. The ability goes on the Chain without a card to represent it.
381.     Activable only on its controller's turn, in Open State — sauf [Reaction] (338.1.a, 347.1).
145.2 / 151.2. Not during a Showdown for Units and Gear.
398.     Playing or Activating Abilities — le Process of Play parallèle.
357.2.   Non-standard costs, paid in any order.
358.     A cost not paid undoes the activation.
```
*(À citer mot pour mot au démarrage.)*

## Références

- `Game/Chain/ChainItem.php` (`kind: ability`, `sourceAbilityIndex`, `origin` — schéma 1.10/1.14),
  `ChainProcess` (la FEPR d'une capacité déclenchée : finalisation, fenêtre, résolution).
- `Game/Play/PlayCard.php` — le Process of Play, la 444, la reprise 444.2.a (`#undo`).
- `Game/Action/AddAbilities.php` — les deux capacités `[Add]` de la 164.2, hors Chain (429.2) :
  les **seules** capacités activées du moteur aujourd'hui, et l'exception à ne pas généraliser.
- `RiftboundSeatOffer` (l'énumérateur unique des trois fenêtres), `RiftboundPlayableCards`.
- `AwaitingKind::Pay`, `awaiting.detail` `{energy, power}` (la 5.1.3 annonçait « *un `discard` ou
  un `kill` de coût additionnel à côté* »).
- `Game/Effect/EffectExecutor.php` — les handlers existants (`discard`, `kill`, `exhaust`,
  `spend_buff` après la task-26) : chaque coût non standard est un geste déjà écrit **comme effet**.
- `.agent/moteur.md` entrée `reaction` (« *les capacités activées de la 338.1.a, faute d'une carte
  dont l'artefact en porte une d'exécutable* ») et task-24 (« *`showdownPlays()` les offrira* »).

## Existant

- Un item de Chain de sorte `ability` existe et sait finaliser, ouvrir une fenêtre et résoudre —
  posé **par le détecteur** (383), jamais par un joueur.
- Le paiement de la 444 sur un item Pending, en Energy/Power, avec sa reprise.
- Ce qui n'existe pas : `activate:{instance}:{index}` dans une offre, un coût non standard, une
  politique CPU pour ce genre de décision.

## Spécification

### Tranche 1 — le processus et le coût standard

1. `activate:{instance}:{index}` dans l'offre de Main Phase (381, 145.2, 151.2), pour une capacité
   dont le coût est **standard** (Energy/Power) et l'effet déjà compilable.
2. La 398 comme **le même** Process of Play (⚖️ n°1) : un item `ability` Pending, la 444, la
   fenêtre de la 359.3.c, la résolution par `EffectExecutor`, aucune carte ne bouge (377.3.a.1).
3. Le compilateur accepte une capacité activée à coût standard et effet compilable ; **le compte
   des entrantes se fait sur les artefacts AVANT d'écrire** (combien des 170 ont un coût standard
   ET un effet compilable — c'est la mesure d'entrée de la task).
4. Politique CPU `never_activates` (un aveu, alternatives consignées) ; chemin humain par
   `POST /action`. Le geste d'écran est un ⚖️ de plateau **hors de cette task**.

### Tranche 2 — les coûts non standard (357.2)

Exhaust-self (le plus fréquent), `discard`, `spend_buff` (task-26), `kill a friendly unit`. Ce que
la 357.2 ajoute est « *in any order* » et la 358 (un coût non payé défait l'activation).
`awaiting.detail` de la 444 gagne les clefs annoncées. Le même mécanisme sert `additional_cost`
(×50) et `accelerate` (×39) pour les **cartes** — à mesurer, pas promis.

### Tranche 3 — les fenêtres

Une capacité `[Reaction]` offerte dans la 338.1.a et la 347.1 ; `RiftboundSeatOffer` la filtre par
le **même** énumérateur ; les deux Smart Pass relisent `reactionActions()` / `showdownPlays()` sans
changer. `Grand Duelist` (task-25, `cost_gated: exhaust:self`) devient le cas canonique d'une
**déclenchée** à coût — la 383.3.b fait de ce coût le coût de base, donc la tranche 2 la rouvre.

## Décisions ⚖️

### ⚖️ n°1 — un seul Process of Play ou deux ?

**Option A** : `PlayCard` prend une source de sorte `ability` (même Chain, même 444, même reprise,
mêmes fenêtres). **Option B** : un `ActivateAbility` parallèle. **Recommandation : A** — la task-12
a payé une fois pour un seul énumérateur ; deux Process divergeraient exactement sur les fenêtres.

**Tranché (Raulnet, 2026-08-25) : A.**

### ⚖️ n°2 — la reprise (444.2.a) d'une activation

Rendre une activation annulée ne rend **aucune carte** mais doit rendre les runes. La garde par
ressource d'`AddAbilities` `#undo` s'applique-t-elle telle quelle ? **Recommandation : oui, et le
vérifier par un test** — sinon la 358 pour une capacité est un cas à part, nommé.

**Tranché (Raulnet, 2026-08-25) : A — même garde, vérifiée par un test.**

### ⚖️ n°3 — le geste d'écran (hors task, à poser avec le front)

Clic droit sur la carte (déjà pris par la reprise, 5.3), un bouton sur la carte, ou une lettre
(convention `.agent/plateau.md#touches` : une lettre désigne un geste sur la carte survolée). À
trancher dans une task de plateau, pas ici — la tranche 1 se recette par `POST /action`.

**Tranché (Raulnet, 2026-08-25) : hors task, confirmé — aucun geste d'écran ici.**

## Mesure de fin

`activated` 170 → mesuré, cartes entrantes nommées par tranche, Lux/Garen remesurée à chaque
tranche, une paire choisie pour une capacité activée, `js-e2e` en non-régression.

## Hors périmètre — nommé

Le geste d'écran (⚖️ n°3), `deflect` (356.2.a.2 — un surcoût **de cible**, à brancher sur la
tranche 2 mais nommé ici), `[Equip]` (818 — task-30, une capacité activée du gear qui suppose
cette task), choisir **laquelle** activer (task-31).

---

## La mesure d'entrée — faite AVANT d'écrire, et elle inverse le découpage

Comptée sur les 1 180 artefacts (`abilities` + `effectTextAbilities`), en confrontant chaque nœud
`kind: activated` au compilateur lui-même plutôt qu'à une lecture : **242 capacités activées sur
226 cartes**.

### Par famille de coût, avec ce que le moteur sait exécuter de leur effet

| Famille de coût (356.7) | capacités | effet compilable | dont à cible |
|---|---|---|---|
| `exhaust` | 105 | **20** | 15 |
| **STANDARD** (Energy / Power seuls) | **97** | **2** | 0 |
| `disempower` + `exhaust` | 11 | 7 | 6 |
| `exhaust` + `kill` | 6 | 2 | 1 |
| `spend_buff` | 6 | 0 | 0 |
| `discard` | 4 | 0 | 0 |
| `recycle` | 3 | 0 | 0 |
| `kill` | 3 | 0 | 0 |
| `discard` + `exhaust` | 3 | 1 | 1 |
| `exhaust` + `recycle` | 2 | 1 | 0 |
| `banish` | 1 | 0 | 0 |
| `cost_choice` | 1 | 0 | 0 |

**105 des 106 coûts `exhaust` sont un `exhaust:self`** — `determiner: self`, aucun filtre, aucune
zone. Le cent-sixième est un « *exhaust a friendly unit* ». C'est de loin la forme la plus régulière
du corpus, et c'est ce qui rend la tranche 2 petite.

### Combien de CARTES chaque tranche ouvre — simulé sur le compilateur entier

Un compte par capacité ne dit pas ce qu'une tranche ouvre : une carte n'est jouable que si **toutes**
ses capacités passent (`#tout-ou-rien`). La simulation rejoue donc `fromAbilities()` en ouvrant les
familles une par une :

| Scénario | cartes exécutables gagnées |
|---|---|
| **tranche 1** — coût standard seul | **0** |
| tranche 1 + `exhaust` | **7** — `Blind Monk` ×2, `Bounty Hunter` ×2 (+2 tirages `-star`), `Heart of Dark Ice` |
| + `discard`, `spend_buff`, `kill` | **9** — plus `Poro Snax` et `Sky Cruiser` |

<a id="ecart-decoupage"></a>
### ⚠️ ÉCART AU CADRAGE, mesuré : la tranche 1 n'ouvre AUCUNE carte

Le dossier découpait « coût standard » en tranche 1 et « coût non standard » en tranche 2 en
supposant que la première porterait le gros du corpus. La mesure dit l'inverse : les **deux** seules
capacités à coût standard dont l'effet compile sont celles de `Renata Glasc, Mastermind`
(sfd-088-221 et son tirage jumeau), et cette carte porte une **troisième** capacité `static` —
« *Use my abilities only while I'm at a battlefield* », une 377.2.b — qui la refuse entière.

**Le découpage est GARDÉ tel quel malgré ça**, et c'est une décision plutôt qu'une omission :

- la tranche 1 livre le **processus** (401-406), qui est ce que le ⚖️ n°1 tranche et ce dont les
  deux suivantes dépendent. C'est le précédent exact de `discard` (7b) et de `buff` (task-23
  tranche 3) — « écrit et inatteignable depuis le corpus » est un état connu de ce dépôt, et il a
  été résolu les deux fois par une tranche ultérieure ;
- découper autrement aurait mélangé le Process of Play et les coûts non standard (357.2) dans un
  seul commit, c'est-à-dire exactement ce que le cadrage sépare pour de bonnes raisons.

**Ce que ça change pour la recette** : le test d'API monte son plateau **à la main**, comme
`GameSessionChoiceTest` l'a fait pour la 7b, et le dit dans son docblock (`#plateau-monte`).

### Deux blocages que le cadrage n'avait pas vus

`useRestriction` — **97 occurrences** — est la 377.2.b (« *a condition on "using" or "playing" it* »)
et la 383.3.e (« *once each turn* »). Les deux décident **si le geste est offert**, ce qu'aucune
ligne de cette task n'évalue : les ignorer offrirait une activation que la règle interdit. Elles sont
refusées sous `activated:use_restriction`. Les **50** dominantes portent sur des capacités `empower`,
refusées par leur effet de toute façon.

`costModifiers` — **7 occurrences**, toutes visant `ability_activation_cost` — est la 403.2/403.3,
la 356.4 vue depuis l'autre porte. Refusé sous `activated:cost_modifier`.

### Deux ressources que le règlement ne connaît pas ici

- **`xp`** (`unl-126-219`, seule du corpus) — la 163 ne compte que l'Energy et le Power. Refusée
  sous `activated_cost:xp`, **nommée** plutôt que « malformée » : c'est ce qui en fait une ligne du
  rapport ;
- **un Power sans domaine** (×3) — le Power Universal de la 163.2.b, qu'aucune source de ce moteur
  ne produit (`PaymentSolver` l'écarte déjà). Refusé sous `activated_cost:power_without_domain`.

---

## Tranche 1 — livrée

### Livré

**Le Process of Play a une SECONDE porte** (399 : « *Playing or activating **Abilities** follows the
same steps of playing cards* »), et c'est le ⚖️ n°1 en option A tenu par la forme plutôt que promis :
`PlayCard::activate()` pose l'item, et **les quatre étapes suivantes n'ont pas demandé une branche** —
l'offre rend l'item en `pending`, `RiftboundPaymentAction` le paie par les mêmes `add:*`,
`ChainProcess::finalize()` ouvre la fenêtre de la 406.4, et `RiftboundPlayCardAction::resolve()` le
résout en lisant `sourceAbilityIndex`, ce qu'il faisait déjà pour une déclenchée.

⚠️ **Une correction de RÈGLE au cadrage** : le dossier citait la **398** comme le Process of Play
parallèle. La 398 est le **titre de section** ; la règle est la **399**, et les étapes sont les
**401 à 406** (401.1 poser l'item, 402 les choix, 403 le coût, 404 payer, 405 la légalité, 406
finaliser). Elles rejouent les 354-359 étape pour étape, ce qui est l'argument entier de l'option A —
et il est plus fort que ce que le cadrage lui prêtait. Vérifié au `grep`.

**`activate:{instance}:{index}`** — un quatrième préfixe, et il ne pouvait être aucun des trois
autres (`RiftboundTurnActions` `#activate`). Il porte un **index** là où `play:` et `move:` portent
une destination, et pour la raison inverse : ceux-là déplient un choix que la règle offre (355.2,
144.4), celui-ci déplie une **ambiguïté que la carte porte** — la 377.1 autorise plusieurs « : » sur
un carton, et `Renata Glasc` en écrit deux. Sa découpe est la plus simple des trois parce que sa
queue est **obligatoire** (`#queue-obligatoire`), ce qui lève l'ambiguïté que `parsePlay()` doit
écarter par une invariante.

**SCHÉMA 1.20 → 1.21** — `ChainItem::$awaitsController`. C'est le seul champ que la tranche ajoute,
et il est nécessaire : deux items de capacité posés sur la Chain sont **indiscernables** une fois
écrits (même `kind`, même `sourceAbilityIndex`, même `origin: null`), donc « par quel chemin
celui-ci est arrivé » n'est lisible nulle part ailleurs. Sans lui, une partie reprise sur une
activation en attente de paiement l'aurait vue **finalisée gratuitement** :
`engineStepIsOutstanding()` sonde exactement `oldestPending()?->awaitsItsController() === false`
pour la 337.3.

**Le NOM du champ est généralisable, et c'est une décision** : « activée » aurait été exact
aujourd'hui et faux demain — la 383.3.b.1 (« *The cost must be paid in order to finalize the
Triggered Ability* ») fait attendre son contrôleur à une **déclenchée**, et `Grand Duelist` est la
carte du corpus qui la porte. Le champ dit donc ce que la 337.1 demande — *reste-t-il des étapes de
jeu pour son contrôleur ?* — et la tranche 2 s'y branchera sans le renommer.

**⚖️ n°2 vérifié plutôt que supposé, et il tient** : `unplay:{instance}` reprend une activation par
le **même** chemin qu'une carte, et la garde par ressource d'`AddAbilities` `#undo` s'y applique
telle quelle — un test d'API tape une rune, renonce, et constate qu'elle est revenue prête et que
l'Energy est repartie. Ce qui diffère est ce qu'il y a à défaire : **rien n'a quitté de zone**
(377.3.a.1), donc la 358.5 n'a qu'un item à retirer. La garde de `withdrawable()` lit désormais
`awaitsController` et non le `kind` — lire le `kind` refuserait la reprise d'une activation *au motif
exact qui la rend reprenable* —, et une **déclenchée** reste irreprenable, ce qu'un test distingue
explicitement du cas précédent.

**Un refus de plus au vocabulaire fermé** : `RefusalCode::NotDuringShowdown` (145.2 / 151.2). Aucun
voisin ne disait ça — `NotAReaction` refuse une **Chain** (338.1.a.2), `WrongTurnPosition` une
position de tour (303) — et la **381 seule ne suffisait pas** : elle borne à un *Open State*, or la
310 fait du « Showdown Open » un Open State, donc elle laisserait passer ce que ces deux règles
refusent. C'est tout l'intérêt de lire les trois.

**`RiftboundPaymentSources` — une extraction, zéro changement de comportement.** L'énumération des
sources de paiement (357.1.a) vivait dans `RiftboundPlayableCards`, son unique lecteur ; la 377 lui
en donne un second (« quelles **capacités** puis-je payer ? »), et deux copies d'une même liste
finissent par se contredire — la forme de défaut que `#jamais-deux-listes` a déjà payée deux fois.

**Un défaut SILENCIEUX corrigé en passant, et il n'était pas atteignable avant** :
`RiftboundTargetChoice::requirementsOf()` cherchait la source d'un item **uniquement dans la Zone de
la Chain**. C'était juste tant qu'une capacité déclenchée qui cible refusait sa carte (355.5.b) ; la
402.2 ouvre l'autre porte — une capacité **activée** fait ses choix par son contrôleur, comme une
carte — et une activation à cible aurait rendu `[]`, c'est-à-dire « elle ne cible rien », puis résolu
en visant `null` sans affecter personne (359.3.e.6), **avec l'air de fonctionner**. Le commentaire
qui disait « *seule la première branche a une entrée aujourd'hui* » est corrigé avec.

### Trouvé

- **la 399 et non la 398** (ci-dessus), et les 401-406 comme parallèle exact des 354-359 ;
- **la 402.3** — « *If legal options are not available for an **Activated Ability**, it is not legal
  to activate it* » — est l'équivalent pour une capacité de la 355.8 pour une carte. Le cadrage ne
  la citait pas ; elle est ce qui fondera le refus d'une activation sans cible légale ;
- **le coût d'une capacité est PLUS PRÉCIS que celui d'une carte**, ce qui n'était pas prévisible :
  l'artefact écrit **un nœud par symbole avec son domaine**, là où le corpus normalisé donne un total
  de Power et la liste des domaines de la carte. L'ambiguïté des 41 cartes bi-domaine de `CardCost`
  `#domaine` **ne se pose donc pas** pour une activation — ce qui ne veut pas dire qu'elle ne peut
  pas apparaître autrement : deux symboles de domaines **réellement différents** restent
  irreprésentables, et c'est refusé nommément (`activated_cost:two_domains`) ;
- **l'attente `pay` d'une activation aurait servi `detail: null`** si `pendingCost()` n'avait pas
  gagné sa branche — sur la seule attente dont le reste-à-payer est toute la charge utile. Trouvé par
  le test d'API, pas par lecture ;
- **`RiftboundActivations::of()` ne peut PAS servir le paiement**, et c'est la subtilité de la
  classe : elle commence par vérifier le moment, et le moment d'un paiement est un état **Closed**
  (401.1) que la 381 refuse — elle rendrait `[]` exactement quand la question se pose. D'où
  `pendingOn()`, le pendant exact de `pendingCost()` `#cout-sans-payabilite`.

### Mesuré

| | task-28 | task-29 tranche 1 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **63** |
| refusées | 1 099 | **1 099** |
| déclencheurs neutralisés | 17 | **17** |
| liste jouable, plateau vide | 29 | **29** |
| liste jouable, une unité au Battlefield | 35 | **35** |

**Aucune colonne ne bouge**, exactement comme la mesure d'entrée l'annonçait. Ce qui bouge est la
**précision des refus** : les 172 `unsupported_ability: activated` opaques deviennent 140 refus
nommés sur dix familles, et 32 cartes tombent sur un motif **plus profond**.

| motif | avant | après |
|---|---|---|
| `unsupported_ability` | 410 | **378** |
| dont `activated` | **172** | **0** |
| dont `activated_cost:exhaust` | — | **58** |
| dont `activated:use_restriction` | — | **56** |
| dont `activated_cost:disempower` | — | 6 |
| dont `activated_cost:recycle` | — | 5 |
| dont `activated_cost:kill` | — | 4 |
| dont `activated:cost_modifier` | — | 4 |
| dont `activated_cost:power_without_domain` | — | 3 |
| dont `activated_cost:discard` | — | 2 |
| dont `activated_cost:spend_buff` | — | 1 |
| dont `activated_cost:xp` | — | 1 |
| `unsupported_effect` | 69 | **97** (`attach` ×28 arrive en tête) |
| `targeting_effect` | 45 | **49** |

**CPU vs CPU — `Lux Proving Grounds` / `Garen Proving Grounds`, IDENTIQUE au chiffre près** :
17 / 50 / **32,1** / σ 9,5, **20-10**, 30/30 terminées, 427 cartes, 2 047 taps, 26 cibles, 276
résolutions (`draw` 138, `deal_damage` 84, `kill` 54), 0 Burn Out, 13 630 pas en 102,2 s. La suite
par graine est identique elle aussi.

**Aucune SECONDE paire n'est mesurable, et c'est un fait du corpus** — le même cas que `spend_buff`
(task-26) : la tranche n'ouvre **aucune** carte, donc il n'existe pas de deck à choisir « pour la
carte ». Le dire est la mesure. La première paire mesurable arrivera avec la tranche 2, et
`Blind Monk` / `Bounty Hunter` sont les cartes à chercher dans les listes ce jour-là.

`make db-e2e` remonte les quatre plateaux **inchangés** (117 / 15 / 20 / 111). Compteurs :
`make test` 1 769 → **1 799** (35 290 assertions), `test-suites-check` 1 799 = 1 018 + 196 + 497 + 88,
`make stan` `[OK] No errors`, baseline inchangée, `cs` a réaligné trois fichiers puis `cs-check` à 0.

### Écarté nommément

- **la tranche 1 n'ouvre aucune carte**, et le découpage est gardé quand même (`#ecart-decoupage`).
  Le test d'API monte donc son plateau à la main, et son docblock dit ce que la tranche 2 rendra
  inutile ;
- **`never_activates` n'est PAS une politique à part**, et c'est un écart au cadrage : la Main Phase
  n'a **qu'un** genre d'attente (`Discretionary`), donc **qu'une** politique par profil
  (`ResolvedSeatProfile::policyFor()`) — lui donner son propre nom aurait demandé un second genre que
  la 410.1 ne sépare pas. L'aveu est écrit sur `FirstPlayThenFirstMovePolicy` `#never-activates`, à
  côté de `#sans-add`, et le docblock dit **pourquoi les deux ne se lisent pas pareil** : `#sans-add`
  est fondé par une règle (la 316.3 viderait le pool), celui-ci n'est fondé par rien — la 378 dit
  « *when and whether* », donc c'est exactement le jugement qu'un `CardScorer` porterait. Ce que
  l'aveu coûte reste **mesurable** : les activations offertes sont dans les `alternatives` du
  journal, donc « il n'avait rien à activer » et « il a choisi de ne pas activer » se lisent après
  coup ;
- **le geste d'écran** (⚖️ n°3) — aucune ligne de JS, aucune ligne de CSS, aucun parcours Playwright ;
- **les fenêtres de la 338.1.a et de la 347.1** — c'est la tranche 3. `RiftboundActivation` porte
  déjà `isReaction` et `isAction`, lus **sur la capacité** et non sur la carte (la 377.1 met le
  mot-clef après le « : », donc deux capacités d'une même source n'ont pas la même fenêtre), et les
  deux valent `false` en pratique jusque-là ;
- **la 402.3** (aucune option légale → l'activation n'est pas légale) — écrite nulle part, et sans
  sujet : aucune activation compilable du corpus ne cible. Elle arrivera avec la tranche 2, où 15
  des 20 capacités à `exhaust:self` compilables ciblent ;
- **la 402.1** (le « you may » d'une déclenchée) et la **404.2** appliquée à une **déclenchée** — la
  reprise est écrite pour une activation, pas pour un item que personne n'a déclaré ;
- **la 405.2** (un effet qui créerait un état illégal), comme la 358.3 pour une carte.

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** La tranche n'ajoute aucun geste d'écran
  et la paire CPU vs CPU est identique au chiffre près, donc le parcours long est attendu **à
  l'identique** — c'est une prédiction et non une mesure ;
- le test d'API monte son plateau à la main : **personne n'a activé une capacité dans un
  navigateur**, et personne ne le peut avant la tranche 2.
