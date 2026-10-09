# Task 29 — les capacités activées (376-381, 398, 338.1.a, 347.1)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 30 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
(convention `src/Plugin/Riftbound/.agent/plateau.md#touches` : une lettre désigne un geste sur la carte survolée). À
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

---

## Tranche 2 — livrée

### Livré

**Les coûts NON STANDARD de la 357.2**, dans la seule forme qui ne pose aucune question : ceux que
la **source paie avec elle-même**. `ActivationCost` porte les trois que ce moteur sait faire —
`exhaust` (414), `kill` (428.1.a.1) et `spend_buff` (702.2.b) — et la frontière est **mesurée** :
sur les 165 coûts non standard des capacités activées du corpus, **150 visent `self`**.

**Le critère n'est PAS la famille mais QUI PAIE**, et c'est ce qui rend le refus lisible en deux
lignes distinctes :

| Refus | Détail | Ce qu'il faudrait |
|---|---|---|
| une famille sans action | `activated_cost:disempower` | un geste que rien n'écrit |
| une famille écrite qui vise ailleurs | `activated_cost:kill:not_self` | une **Decision Request au milieu de l'étape 4** |

Les confondre ferait croire qu'un handler de plus ouvrirait les quinze cartes concernées, alors que
ce qui leur manque est de **demander quoi** — et l'étape 4 n'a aucun producteur pour ça (la 355.8
est avant le paiement, la 422.1.a pendant une *résolution*).

**Les DEUX familles sont vérifiées avant qu'une seule soit payée** (`PlayCard` `#deux-familles`),
et c'est `#avant` appliqué à la 356.7 : épuiser la source puis découvrir qu'elle n'a pas de compteur
la laisserait épuisée **pour rien**. Chaque coût cite la règle qui le rend incomplétable — la 414.4
(« *the Action must be able to be completed for the cost to be paid* ») et la 702.2.b.1 — et `Kill`
n'a pas de garde, un objet du Board pouvant toujours mourir.

**`Buff::spend()` a enfin un appelant**, ce que la task-26 avait annoncé mot pour mot : « *son
premier appelant sera le COÛT de la 357.2* ».

**`awaiting.detail` gagne `paidWith`**, et c'est la clef que la sous-tranche 5.1.3 avait promise —
« *la 357.2 posera un `discard` ou un `kill` de coût additionnel **à côté** de ces deux clefs, sans
réécrire ce qui est servi* ». `energy` et `power` n'ont pas bougé d'un caractère ; la clef est
**absente** quand il n'y a rien d'autre à payer (`RiftboundPlayCardAction` `#la-clef-annoncee`).
Un détail au passage : ce n'est pas un coût **additionnel** (356.2) mais le coût de base d'une
capacité (403.1.a), ce que le cadrage n'avait pas distingué.

**`activated_cost:exhaust` disparaît EN ENTIER** du rapport (58 → 0), et une capacité à `exhaust:self`
n'est offerte **qu'une fois par tour** — 414.1.b la refuse une seconde fois, et la 415.1 ne redresse
qu'à l'Awakening. C'est exactement la répétabilité que la 377 décrit (« *repeatable effects **with a
cost*** ») : le coût est ce qui la borne, et rien d'autre ne le fait.

### Trouvé

**⚠️ LA LEGEND ZONE EST SUR LE BOARD, et la tranche 1 ne la regardait pas.** La 107 est « *The
Board* » et la 108 « *Non-Board Zones* » : la **107.4** y met la Legend Zone, et la 107.4.c dit que
le Champion Legend qui s'y trouve « *is a Game Object* ». La 380 (« *while on the Board* ») le vise
donc au même titre qu'un permanent de la Base.

**C'est la MESURE qui l'a trouvé, pas une relecture** : sur les huit cartes qu'`exhaust:self` ouvre,
**deux sont des Legends** (`Blind Monk`, `Bounty Hunter`, plus leurs tirages) et **deux des Gear**
(`Poro Snax`, `Heart of Dark Ice`). Un Legend n'arrive **jamais** par une main — le montage le pose
(104) et rien ne l'en sort (107.4.d) —, donc l'oublier n'aurait pas *retardé* ses capacités : il les
aurait rendues **inatteignables pour toujours**, sans qu'aucun test de main ne rougisse. Les deux
lecteurs sont corrigés ensemble, l'offre et le refus (`RiftboundMoveView` `#retenue`).

**⚠️ ET LE MÊME DÉFAUT S'EST PRÉSENTÉ TROIS FOIS SUR CE CHANTIER** — « un lecteur qui suppose que
l'item pendant est une carte » — et il ne s'annonce pas de la même façon :

| Où | Comment il s'est manifesté |
|---|---|
| `RiftboundTargetChoice::requirementsOf()` (tranche 1) | **silencieux** — `[]` se lit « elle ne cible rien », donc résolution en visant `null` |
| `RiftboundSessionProjection::targetDetail()` (tranche 2) | **bruyant** — `LogicException` « *no card in the Chain zone* » |
| `RiftboundPlayCardAction::chooseTarget()` (tranche 2) | **bruyant** — « *stopped being playable mid-choice* » au moment où le joueur désigne |

Les deux derniers ont été trouvés **par le premier test sur une carte réelle**, et pas par lecture :
`Bounty Hunter` cible, sa source est sur le Board, et les deux chemins la cherchaient sur la Chain.
Le premier, lui, aurait tenu indéfiniment sans rien dire — c'est ce qui justifie de l'avoir corrigé
en tranche 1 « avant d'en avoir besoin ».

**Poro Snax porte sa capacité activée au rang 1 et non 0** (le rang 0 est son Play Effect
déclenché), ce qui est exactement ce que `RiftboundTurnActions` `#activate` dit de l'index : celui
de l'**artefact**, jamais un rang re-numéroté sur les seules activables. Un rang recalculé aurait
changé de valeur à chaque tranche.

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **71** |
| refusées | 1 099 | **1 091** |
| déclencheurs neutralisés | 17 | **17** |
| liste jouable, plateau vide | 29 | **29** |
| liste jouable, une unité au Battlefield | 35 | **35** |

**HUIT cartes entrent** — `Blind Monk` (ogn-257-298, ogn-304-298 et son `-star`), `Bounty Hunter`
(ogn-267-298, ogn-309-298 et son `-star`), `Poro Snax` (sfd-046-221) et `Heart of Dark Ice`
(sfd-052-221) — et **les deux listes de corpus ne bougent PAS**. Ce n'est pas une contradiction,
c'est la distinction que `CLAUDE.md` énonce déjà : cette commande compte des **compilations**, les
deux listes comptent ce qu'une **main** peut offrir. Les huit sont des Legends et des Gear, donc
aucune n'arrive par une main — les Legends par la 107.4.d, les Gear parce que
`RiftboundPlayableCards::kindOf()` ne les classe pas encore (351.1).

| motif | tranche 1 | tranche 2 |
|---|---|---|
| `unsupported_ability` | 378 | **318** (`activated_cost:exhaust` ×58 disparaît en entier) |
| `unsupported_effect` | 97 | **129** (`attach` ×29, `add_resource` ×23 arrivent) |
| `unsupported_node` | 167 | **182** |
| `targeting_effect` | 49 | **52** |

Les refus d'activation qui restent : `activated:use_restriction` ×56, `disempower` ×6, `recycle` ×5,
`cost_modifier` ×4, `power_without_domain` ×3, `discard` ×2, `kill:not_self` ×2,
`exhaust:not_self` ×1, `xp` ×1.

**CPU vs CPU — DEUX paires, et les DEUX sont identiques au chiffre près.**

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |

**La seconde paire est CHOISIE POUR LES CARTES** — `Ornn Poro Attack Force` porte **3 `Poro Snax` +
2 `Heart of Dark Ice`**, les deux Gear que la tranche ouvre — et son « avant » est pris sur le commit
de la tranche 1, `src/` remisé :

| `Ornn Poro Attack Force` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps |
|---|---|---|---|---|
| avant (tranche 1) | 17 / 34 / **20,0** / 3,7 | 4 / 26 | 129 | 440 |
| après (tranche 2) | 17 / 34 / **20,0** / 3,7 | 4 / 26 | 129 | 440 |

Suites identiques **graine par graine** dans les deux cas.

**Ce zéro a DEUX causes indépendantes, et il fallait les deux pour l'expliquer** — c'est ce qui le
distingue des zéros précédents de ce dossier :

1. **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`), donc aucune
   offre d'activation ne peut être prise, quelle qu'elle soit ;
2. **et même s'il le faisait**, les huit entrantes ne sont pas jouables depuis une main, donc elles
   n'arrivent sur le Board que si le montage les y met — ce qui n'est le cas que des Legends.

Chacune suffirait ; les deux tiennent. **Une mesure CPU vs CPU ne pourra rien dire de cette task
avant un `CardScorer`**, et c'est la limite à nommer plutôt qu'un défaut à corriger.

`make db-e2e` remonte les quatre plateaux **inchangés** (117 / 15 / 20 / 111). Compteurs :
`make test` 1 799 → **1 814** (35 361 assertions), `test-suites-check` 1 814 = 1 033 + 196 + 497 + 88,
`make stan` `[OK] No errors`, baseline inchangée, `cs` a réaligné un fichier puis `cs-check` à 0.

### Écarté nommément

- **les coûts qui visent AUTRE CHOSE que la source** — 15 des 165, sous `:not_self`. Ils demandent
  une **Decision Request au milieu de l'étape 4**, que rien ne pose : `Sky Cruiser` (« *discard a
  gear* ») est la plus proche, et c'est une attente de plus et non un handler ;
- **`disempower` (11) et `banish` (1)**, refusés par **vacuité d'action** et non par périmètre : le
  jour où l'un gagne son geste, il gagne son `case` dans `ActivationCost` ;
- **`useRestriction` (97) et `costModifiers` (7)**, reconduits de la tranche 1 : la 377.2.b décide
  *si* le geste est offert, ce qu'aucune ligne de cette task n'évalue ;
- **le `[Equip]` de la 818** (task-30) et **`deflect` (356.2.a.2)**, un surcoût **de cible** que la
  355.8 devrait porter — le hors-périmètre du cadrage, inchangé ;
- **les Gear ne sont toujours pas jouables depuis une main** (351.1), donc `Poro Snax` et
  `Heart of Dark Ice` entrent au compilateur sans entrer dans une partie. C'est un chantier à part
  et il est nommé ici parce que la mesure l'a rendu visible ;
- **aucune ligne de JS, aucune ligne de CSS, aucun parcours Playwright**, et aucun geste d'écran
  (⚖️ n°3).

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** Les deux paires CPU vs CPU sont
  identiques au chiffre près et la tranche n'ajoute aucun geste d'écran, donc le parcours long est
  attendu **à l'identique** — prédiction, pas mesure ;
- **personne n'a activé une capacité dans un navigateur.** Le geste est éprouvé de bout en bout sur
  le chemin HTTP, sur une carte du corpus, mais aucun plateau pré-monté ne l'atteint — et aucun ne
  le pourra tant qu'un Legend ou un Gear sera la seule source possible.

## Tranche 3 — livrée

### Livré

**Les DEUX fenêtres offrent une capacité activée**, et le fondement n'a rien eu à extrapoler : la
338.1.a et la 347.1 écrivent la **même phrase** — « *Play a Card **or Activated Ability** that is
legally timed* » —, et la 347.1.a la répète depuis l'autre bout (« *The card **or activated
ability** will start a Chain as normal* »). Les deux mots-clefs permissifs ont chacun une clause
écrite **pour les capacités**, distincte de celle des cartes :

| Règle | Ce qu'elle dit d'une capacité activée |
|---|---|
| 806.1.c.2 | « *This can be activated during **showdowns** on any player's turn* » |
| 813.1.c.2 | « *This can be activated during **Closed States** on any player's turn* » |
| 813.1.b | une `[Reaction]` porte « *all abilities and permissions of **Action*** » |
| 338.1.a.2 | un Closed State est réservé à `[Reaction]` — une `[Action]` nue n'y entre pas |
| 806.2 / 813.2 | une permission est « *inclusive of all other timings … or **by default*** » |

**`ActivationPermission` remplace le booléen que la tranche 1 avait posé**, et ce n'était pas un
raffinement : `PlayCard::activate(…, bool $isReaction)` **court-circuitait les trois bornes** du
moment. Exact pour une Reaction (813.2), **faux pour une Action** — la 806 ne lève que la 381 et la
145.2/151.2 pendant un Showdown, donc un booléen aurait laissé activer une `[Action]` nue sur une
Chain non vide, ce que la 338.1.a.2 refuse. Deux booléens auraient été deux vérités à tenir
d'accord ; un enum en fait une, et chaque `case` cite sa règle.

**Et la vérification est devenue un AIGUILLAGE et non un court-circuit.** Les 806.2 et 813.2 disent
qu'une permission **ajoute** une fenêtre sans en retirer aucune, donc `assertActivationTiming()`
teste les deux fenêtres puis **retombe** sur les trois bornes par défaut. Trois conséquences que la
forme donne gratuitement : une `[Action]` reste activable en Main Phase, une `[Reaction]` sur le
tour d'en face **hors** de toute fenêtre est refusée par la 381, et une `[Action]` sur une Chain
tombe sur `not_a_reaction` — le mot exact de ce qui lui manque.

**`RiftboundActivations::of()` résout le MOMENT au lieu de le refuser**, et c'est la découverte de
forme de la tranche. Elle commençait par `openStateOnItsTurn()` et rendait `[]` partout ailleurs :
la Main Phase était le seul « maintenant » qu'elle connaissait. `windowOn()` en connaît quatre, et
l'**ordre des deux premiers est une règle** :

| Le plateau dit | La permission exigée | La règle |
|---|---|---|
| une Chain existe | `[Reaction]` | 338.1.a.2, 813.1.c.2 |
| un Showdown Open | `[Action]`, que `[Reaction]` porte aussi | 308.1.a, 806.1.c.2 |
| Open State, son tour | **aucune** | 381, 145.2, 151.2 |
| Open State, le tour d'en face | rien n'est activable | 381 |

Un Showdown dont la Chain n'est pas vide est **d'abord** un Closed State (310.2, 336), donc le lire
dans l'autre sens y offrirait une `[Action]` nue. C'est la lecture que le Smart Pass fait déjà, dans
le même ordre et pour la même raison.

**Il n'y a toujours qu'un énumérateur** : les trois fenêtres lisent la même boucle, le même critère
de payabilité et les mêmes sources — donc une capacité impayable en Main Phase ne peut pas devenir
payable dans une fenêtre, ce qu'une seconde liste aurait fini par laisser arriver.

**`activateActions()` est le pendant de `playActions()`**, un seul émetteur pour les trois fenêtres.
Ce qui change d'une à l'autre est le `type` et la **règle citée** — `377` en Main Phase, `338.1.a`
dans la fenêtre, `347.1` dans le Showdown —, jamais la forme de l'action. La puce `.rb-ruleref` de
l'écran dit ce qui autorise le clic **ici**, et « 377 » y laisserait croire que la 381 suffit.

**Et l'EXÉCUTION n'a pas demandé une ligne.** `RiftboundApplySessionAction::activationIn()`
dispatche l'identifiant vers le **même** `RiftboundActivateAction::activate()` que la Main Phase,
donc le paiement (404), la fenêtre qui suit (406.4), la résolution et la reprise (404.2) restent
écrits une fois. La permission vient de la **capacité** (`RiftboundActivation::permission()`) et
jamais de la fenêtre appelante, ce qui est ce qui permet aux trois portes d'appeler la même ligne.
C'est le ⚖️ n°1 (option A) tenu jusqu'au bout : la tranche 3 n'avait qu'une **offre** à ouvrir.

### Trouvé

**⚠️ LE SMART PASS LISAIT UNE LISTE DE CARTES, et les deux règles disent « *or Activated
Ability* ».** `smartPasses()` comparait `reactions()` et `showdownPlays()` à `[]` — deux listes de
cartes de la **main** —, ce qui était exact tant qu'une carte était la seule réponse possible et
serait devenu faux à la ligne près : le moteur aurait passé pour un joueur qui avait une capacité à
activer, c'est-à-dire lui aurait retiré un droit **sans laisser de trace**, la 347.2.a comptant
quand même sa passe.

Il lit désormais la liste **entière** de la fenêtre — la même que la projection sert, que le journal
consigne en `alternatives` et que `POST /action` vérifie — et passe quand il n'en reste qu'une, la
passe. Deux choses en découlent, et la seconde est ce qui rend la première sûre : « *une seule
action* » se lit « *rien à répondre* » **quel que soit le genre de la réponse**, donc une quatrième
sorte de réponse n'aura pas à repasser ici ; et c'est `#jamais-deux-listes` vérifié une seconde fois
après la task-24, cette fois par une tranche qui **aurait dû** y toucher et n'a eu qu'à changer ce
qu'elle lit.

**⚠️ ET LE CADRAGE SE TROMPAIT SUR `Grand Duelist` — MESURÉ.** Il écrivait que « *la 383.3.b fait de
ce coût le coût de base, donc la tranche 2 la rouvre* ». Les quatre cartes concernées sont refusées
sous `unsupported_trigger: role:none` — `Grand Duelist` (sfd-205-221, sfd-251-221) et
`Fiora, Worthy` (sfd-180-221, sfd-180a-221) —, exactement ce que la task-25 avait déjà mesuré et
publié (`.agent/mesures.md#pas-cost-gated`). Leur coût `exhaust:self` est bien réel et
`ActivationCost::Exhaust` le servirait ; le compilateur refuse **plus tôt**, sur le sujet du
déclenchement.

C'est la **seconde fois** que ce même paragraphe est écrit de travers sur ces mêmes cartes : le
cadrage de la task-25 annonçait `cost_gated` et la mesure a dit `role:none` ; celui de la task-29 a
recopié la conclusion sans relire la mesure. Ce qui les rouvrira est donc la **grammaire du sujet**
d'abord, et la 383.3.b **ensuite** — dans cet ordre, et le champ qui les attend existe déjà
(`ChainItem::$awaitsController`, dont le nom a été choisi généralisable pour ce jour-là).

**⚠️ ET `additional_cost` / `accelerate` NE SONT PAS SERVIS PAR CE MÉCANISME — mesuré aussi.** Le
cadrage de la tranche 2 disait « *le même mécanisme sert `additional_cost` (×50) et `accelerate`
(×39) pour les cartes — à mesurer, pas promis* ». Mesuré : **53 cartes** sous `additional_cost` et
**15** sous `alternate_play_cost`, dont les verbes de coût sont `kill` ×9, `discard` ×6, `exhaust`
×5, `spend_buff` ×2, `recycle` ×2, `banish` ×1.

**Les verbes se recouvrent et la FORME non**, et c'est ce qui tranche : `ActivationCost` est bâti
sur « *la source paie avec elle-même* » (`#self`), or une carte jouée **depuis la main** n'est pas
un objet du Board (108.7) — elle ne peut ni s'épuiser (414), ni mourir (428), ni dépenser un
compteur (702.2.b). Les cinq `exhaust` et les neuf `kill` visent donc **autre chose**, c'est-à-dire
la famille `:not_self` que la tranche 2 a écartée nommément, et à laquelle il manque une **Decision
Request au milieu de l'étape 4** et non un handler. La 356.2 ajoute sa propre question par-dessus
(un coût additionnel *optionnel* se **décide**, 355.1.a pour `accelerate`). La réponse est donc non,
et elle est écrite plutôt que laissée en suspens.

### Mesuré

**AUCUNE COLONNE DE COUVERTURE NE BOUGE — 18 / 71 / 1 091**, déclencheurs neutralisés à 17, tous les
motifs de refus tête pour tête, les deux listes de corpus à 29 et 35. C'est attendu et non subi : la
tranche ne touche ni au compilateur ni à `RiftboundPlayableCards`.

<a id="tranche-3-sans-carte"></a>
**⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CES DEUX FENÊTRES, et c'est mesuré avant d'écrire comme pour
la tranche 1.** **55 capacités activées** portent une permission — **34** `[Reaction]`, **18**
`[Action]`, **3** `[Reaction]` accompagnées d'un `[Legion]` — sur **56 cartes**, et **aucune** de ces
cartes n'est exécutable :

| Ce qui les refuse | cartes |
|---|---|
| `unsupported_effect: add_resource` | **23** |
| `unsupported_ability: activated:use_restriction` | 12 |
| `unsupported_ability: replacement` | 3 |
| `unsupported_trigger: logic` | 2 |
| `unsupported_node: cost_gated` | 2 |
| `unemitted_event: conquered` | 2 |
| `unsupported_ability: activated_cost:power_without_domain` | 2 |
| `unsupported_ability: activated_cost:disempower` | 2 |
| `unsupported_keyword: grant_keyword:tank` | 2 |
| `trigger_subject_unknown: unrecorded/any` | 2 |
| six motifs à une carte | 6 |

**La plus grosse famille est la plus instructive** : 23 des 56 sont des capacités qui **ajoutent des
ressources**, c'est-à-dire la famille de la 164.2 généralisée — celle que la 429.2 fait résoudre
**hors** de la Chain et que ce moteur joue déjà, mais sous un autre chemin (`AddAbilities`). C'est
donc le corpus qui dit ce qu'une quatrième tranche ouvrirait le plus, et elle n'est pas dans cette
task.

C'est le **troisième « écrit et inatteignable »** de ce dossier après la tranche 1, et le quatrième
du dépôt après `discard` (7b) et `buff` (task-23). Le garde est **daté** :
`RiftboundActivationWindowsTest` `#tranche-3-sans-carte` compte les 56 et affirme le zéro — il
rougira le jour où une carte s'ouvrira, ce qui est exactement le jour où un scénario rejouable et un
parcours navigateur deviendront écrivables.

**CPU vs CPU — RIEN, et il n'y a qu'UNE paire**, le même cas que la tranche 1 poussé d'un cran :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,30,
39,17,23,34,44,32,36,41,24,22`), et les trois effets résolus aussi (`draw` 138, `deal_damage` 84,
`kill` 54). **Aucune seconde paire n'est mesurable** : il n'existe aucune carte à choisir, donc
aucun deck. Le dire **est** la mesure.

**Ce zéro a les deux causes de la tranche 2 et une troisième**, ce qui le rend le plus surdéterminé
du dossier : un siège CPU n'active jamais (`#never-activates`), les entrantes de la tranche 2 ne
sont pas jouables depuis une main, et **aucune capacité du corpus ne porte une permission
exécutable**. Chacune suffirait.

**`make db-e2e` remonte les quatre plateaux INCHANGÉS** — 117 / 15 / 20 / 111 pas, mêmes
checkpoints. Aucun geste d'écran n'a changé, donc aucun état pré-monté ne bouge.

**Compteurs** : `make test` 1 814 → **1 824** (35 396 assertions), `test-suites-check`
1 824 = **1 043**+196+497+88, `make stan` `[OK] No errors`, baseline **inchangée**, `make cs` a
réaligné un fichier puis `cs-check` à 0.

**Recette** : six tests d'offre (`RiftboundActivationWindowsTest` — les deux émetteurs avec leur
règle citée, la fenêtre qui grandit de un, l'appartenance refusée, la 813.1.b dans les deux sens, et
le garde daté du corpus) et quatre tests de timing (`PlayCardTest` — une `[Reaction]` sur une Chain
et sur le tour d'en face, une `[Action]` nue refusée sur une Chain, une `[Action]` dans un Showdown
sur le tour d'en face, et la fenêtre par défaut qui reste ouverte à qui porte une permission).

### Écarté nommément

- **aucun scénario rejouable, aucun parcours Playwright, aucun test d'API** — et pour une raison
  mesurée et non par choix : aucune carte du corpus n'atteint ces fenêtres
  (`#tranche-3-sans-carte`), donc il n'existe pas de suite de gestes réels à jouer. Ce qui les
  remplace est nommé plutôt que sous-entendu : dix tests d'offre et de timing, et un garde daté ;
- **les 23 capacités à `add_resource`**, la plus grosse famille des 56. Elles demandent un handler
  d'effet et non une fenêtre, et la 429.2 les fait résoudre **hors** de la Chain — donc les offrir
  ici sans ce handler poserait un item que la règle ne veut pas ;
- **`useRestriction` (12 des 56)**, reconduit des deux tranches précédentes : la 377.2.b décide *si*
  le geste est offert, ce qu'aucune ligne de cette task n'évalue ;
- **la 806.4 et la 813.4** — un mot-clef permissif **accordé sous condition**, y compris pendant que
  l'item est sur la Chain (806.4.a), avec sa reprise à l'étape 5 (806.4.b). C'est le pendant exact
  de ce que la task-28 a écrit pour Ambush côté **cartes** (`wouldHaveReaction()`), et il n'a aucun
  producteur côté capacités : aucune passive exécutable n'en accorde ;
- **le FOCUS n'est pas revérifié dans `PlayCard::activate()`** pour une activation de Showdown, à la
  différence de ce que `smartPasses()` fait de son côté. La 347 le donne au détenteur du Focus, et
  c'est `awaitedSeat()` qui le tient — le même arbitrage que pour `play:` dans cette fenêtre, dont
  le chemin n'a jamais rien vérifié d'autre non plus. Le noter ici évite de croire que la
  vérification existe ;
- **aucune ligne de JS, aucune ligne de CSS, aucun geste d'écran** (⚖️ n°3), et **aucune montée de
  schéma** : rien de neuf n'est stocké, la permission étant un fait de la carte.

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** La paire CPU vs CPU est identique au
  chiffre près, `make db-e2e` remonte les quatre plateaux inchangés et la tranche n'ajoute aucun
  geste d'écran, donc le parcours long est attendu **à l'identique** — une prédiction, pas une
  mesure ;
- **personne n'a activé une capacité dans une fenêtre, nulle part.** Ni dans un navigateur, ni sur
  le chemin HTTP, ni dans un scénario : le corpus ne le permet pas. Ce qui le débloquera est une
  **carte**, et la mesure dit laquelle chercher — une capacité à `add_resource` avec son handler, ou
  l'une des douze que `useRestriction` retient.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="activees-remesure"></a>
**ET 18 ET 63 LE 2026-08-25 — task-29, tranche 1, les capacités activées (377, 399, 401-406).**
**AUCUNE colonne ne bouge**, et c'est le premier mouvement de ce dossier dont la mesure
d'entrée l'avait annoncé **avant** la première ligne de code.

| | task-28 | task-29 tranche 1 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **63** |
| refusées | 1 099 | **1 099** |
| déclencheurs neutralisés | 17 | **17** |
| listes de corpus | 29 / 35 | **29 / 35** |

**Ce qui bouge est la PRÉCISION des refus**, et c'est le seul mouvement de ce genre depuis que
la task-04 a remplacé 361 `unsupported_ability: triggered` opaques par des motifs nommés : les
**172** `unsupported_ability: activated` deviennent **140 refus nommés sur dix familles**, et
**32 cartes** tombent sur un motif plus profond (`unsupported_effect` 69 → **97**, `attach`
×28 arrivant en tête ; `targeting_effect` 45 → **49**). `unsupported_ability` descend de 410 à
**378**.

| Famille | cartes | Ce qu'elle demande |
|---|---|---|
| `activated_cost:exhaust` | **58** | 357.2 — un coût non standard, et **105 des 106** du corpus sont un `exhaust:self` |
| `activated:use_restriction` | **56** | 377.2.b / 383.3.e — une condition qui décide *quand* le geste est offert |
| `activated_cost:disempower` | 6 | 357.2 |
| `activated_cost:recycle` | 5 | 357.2 |
| `activated_cost:kill` | 4 | 357.2 |
| `activated:cost_modifier` | 4 | 403.2 / 403.3 — la 356.4 vue depuis l'autre porte |
| `activated_cost:power_without_domain` | 3 | 163.2.b — le Power Universal, qu'aucune source ne produit |
| `activated_cost:discard` | 2 | 357.2 |
| `activated_cost:spend_buff` | 1 | 702.2.b — et c'est le **premier appelant** que `Buff::spend()` attendait |
| `activated_cost:xp` | 1 | 163 ne compte que l'Energy et le Power ; `unl-126-219` est seule |

<a id="tranche-1-sans-carte"></a>
**⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CE PROCESSUS AUJOURD'HUI**, et c'est un ÉCART AU CADRAGE
**mesuré avant d'écrire** plutôt que découvert après. Sur les 242 capacités activées du corpus,
**97 ont un coût standard** (Energy / Power seuls) et **deux seulement** portent un effet que ce
moteur compile — les deux de `Renata Glasc, Mastermind` (sfd-088-221 et son tirage jumeau). Or
cette carte porte une **troisième** capacité `static` (« *Use my abilities only while I'm at a
battlefield* », une 377.2.b), donc `#grain-action` la refuse entière.

C'est le troisième « écrit et inatteignable » de ce dépôt après `discard` (7b,
`#7b-sans-carte`) et `buff` (`#buff-sans-carte`), et les deux précédents ont été ouverts par
une tranche ultérieure. **Celle-ci le sera par la tranche 2** : `exhaust:self` ouvre **sept**
cartes — `Blind Monk` ×2, `Bounty Hunter` ×2 et leurs deux tirages `-star`, `Heart of Dark
Ice` — et deux de plus avec `discard` et `kill` (`Poro Snax`, `Sky Cruiser`).

<a id="activees-couts-remesure"></a>
**ET 18 ET 71 LE 2026-08-25 — task-29, tranche 2, les coûts NON STANDARD de la 357.2.**
**HUIT cartes entrent**, et les deux listes de corpus ne bougent PAS — ce qui n'est pas une
contradiction mais la distinction que ce fichier énonce depuis la task-16 : cette commande
compte des **compilations**, les deux listes comptent ce qu'une **main** peut offrir.

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **71** |
| refusées | 1 099 | **1 091** |
| déclencheurs neutralisés | 17 | **17** |
| `unsupported_ability` | 378 | **318** (`activated_cost:exhaust` ×58 disparaît en entier) |
| listes de corpus | 29 / 35 | **29 / 35** |

**Les huit sont des LEGENDS et des GEAR**, et c'est ce qui explique les listes immobiles :
`Blind Monk` (ogn-257-298, ogn-304-298 + `-star`) et `Bounty Hunter` (ogn-267-298,
ogn-309-298 + `-star`) sont des **Legends**, `Poro Snax` (sfd-046-221) et `Heart of Dark Ice`
(sfd-052-221) des **Gear**. Aucune n'arrive par une main — les premières par la 107.4.d, les
secondes parce que `RiftboundPlayableCards::kindOf()` ne classe pas encore les Gear (351.1).

<a id="la-legend-zone-est-sur-le-board"></a>
**⚠️ ET C'EST CETTE MESURE QUI A TROUVÉ UNE ZONE MANQUANTE** : la 107 est « *The Board* » et la
108 « *Non-Board Zones* » — la **107.4** y met la **Legend Zone**, et la 107.4.c dit que le
Champion Legend qui s'y trouve « *is a Game Object* ». La tranche 1 ne cherchait ses sources
qu'à la Base et aux Battlefields, donc la 380 (« *while on the Board* ») était appliquée à deux
zones sur trois.

**Ce n'est pas un retard, c'était une impasse** : un Legend n'arrive JAMAIS par une main — le
montage le pose (104) et rien ne l'en sort (107.4.d) —, donc ses capacités activées auraient
été écrites et **inatteignables pour toujours**, sans qu'aucun test de main ne rougisse. Les
deux lecteurs sont corrigés ensemble, l'offre et le refus (`RiftboundMoveView` `#retenue`).

<a id="trois-fois-le-meme-defaut"></a>
**⚠️ ET LE MÊME DÉFAUT S'EST PRÉSENTÉ TROIS FOIS SUR CE CHANTIER** — « un lecteur qui suppose
que l'item pendant est une **carte** » — et il ne s'annonce pas de la même façon, ce qui est le
renseignement :

| Où | Comment il se manifeste |
|---|---|
| `RiftboundTargetChoice::requirementsOf()` | **silencieux** — `[]` se lit « elle ne cible rien », donc résolution en visant `null` (359.3.e.6) |
| `RiftboundSessionProjection::targetDetail()` | **bruyant** — « *no card in the Chain zone* » |
| `RiftboundPlayCardAction::chooseTarget()` | **bruyant** — « *stopped being playable mid-choice* » |

Les deux derniers ont été trouvés **par le premier test sur une carte réelle** et pas par
lecture ; le premier, corrigé en tranche 1 « avant d'en avoir besoin », aurait tenu
indéfiniment sans rien dire. C'est l'argument de `docs/CARDAST.md` transposé au moteur : un
défaut bruyant se trouve, un défaut silencieux se cherche.

<a id="might-bonus"></a>
**UNE QUATRIÈME SOURCE D'ARITHMETIC DEPUIS LA TASK-30 (tranche 1, 2026-08-25) — le Might
Bonus d'une carte ATTACHÉE (137, 718.4, 434.1.d), et elle ne déplace AUCUNE colonne.**
C'est la première entrée du calcul de la 477.3 qui ne se lise pas sur l'objet dont on demande
la Might : elle se lit sur les cartes qui lui sont attachées (`Boardgame::attachedTo()`), donc
c'est la seule qui ait besoin du plateau.

**Le régime est celui du Buff et pas celui d'un effet** — ⚖️ n°1 de la task-30 (Raulnet,
option A) : une **source** recalculée à chaque lecture, jamais un `ActiveEffect` posé à
l'attache. La 137.3.a ne laisse pas vraiment le choix, « *stops applying **as soon as** the
card … is no longer Attached* » : la durée d'un Might Bonus n'est pas une durée, c'est
l'**attache elle-même**. Stocké, il aurait fallu le retirer, et un chemin de détachement
oublié l'aurait fait survivre à son gear. L'assertion qui distingue les deux options n'est
donc pas la valeur — un effet stocké rendrait le même 6 — mais l'**absence** : un test affirme
que `activeEffects` reste vide (`LayersResolverTest`).

**AUCUN SCHÉMA NE MONTE, et c'est mesuré plutôt que décidé** : `CardInstance::$attachedToInstanceId`
**existait déjà**, sérialisé dans les deux sens depuis longtemps, et n'avait **aucun
écrivain** — le grep que le docblock d'`UnemittedEvent::Attach` promettait. La tranche a donc
trouvé son champ écrit et sa version inchangée à **1.21** ; ce qu'elle ajoute est un
**lecteur** et deux règles de ménage, pas une donnée.

**La 719.5 est écrite en DEUX endroits, et le partage est celui de la 124.1 mot pour mot** :
la moitié qui porte sur l'objet lui-même vit dans `CardInstance::moveTo()` (un attaché qui
quitte le Board cesse d'être attaché — fondé sur la 719.3, « *at the same location* », puisque
le règlement ne dit rien en propre de ce cas-là), et celle qui porte sur les **autres** objets
vit au Cleanup (`Cleanup::detachFromAbsentTopMost()`), parce qu'une `CardInstance` ne connaît
pas le plateau (§7.3). Le mot qui les distingue de la 124.1 est « *remaining* » : la 124.1
**efface**, la 719.5 ne fait que **couper le lien** — un gear dont l'unité meurt reste
exactement où il était.

**Et un Move emporte les attachés** (719.3.a), dans `StandardMove::relocate()`. Le pas rendu
ne nomme que l'unité : la 718.5.c dit qu'un attaché « *cannot be moved separately* » et la
434.4.a que le changement de location d'une attache « *is not a Move* », donc l'inscrire ferait
crier `move_completed` (453) pour une carte que personne n'a bougée.

**Couverture INCHANGÉE au chiffre près** — 18 jouables / 71 exécutables / 1 091 refusées, 17
déclencheurs neutralisés, les deux listes de corpus à 29 et 35 : la tranche ne touche ni au
compilateur ni à l'offre, elle apprend au résolveur à lire un état que rien ne pose encore.

<a id="duree-cpu-29-1"></a>
#### Ce que les capacités activées y ont changé — remesuré le 2026-08-25 (task-29, tranche 1)

**RIEN, et il n'y a qu'UNE paire** — le même cas que `spend_buff` (`#duree-cpu-26`), pour une raison
un cran plus forte.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-28 tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 0 |
| task-29 tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 0 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), 13 630 pas, et les trois effets résolus aussi (`draw` 138,
`deal_damage` 84, `kill` 54).

**Aucune SECONDE paire n'est mesurable, et ce n'est pas faute d'avoir cherché** : les quatre
remesures de la task-23 et celles des task-25 et task-28 en choisissaient une « *pour la carte* ».
Ici il n'y a **aucune carte** — la tranche n'en ouvre pas une seule (`#tranche-1-sans-carte`), donc
il n'existe pas de deck à choisir. `spend_buff` était le cas voisin (une carte, dans aucun des 36
decks) ; celui-ci est plus net encore, et le dire **est** la mesure.

**Ce zéro se lit comme une preuve de non-régression** et non comme une limite : un Process of Play de
plus, un schéma de plus et quatre services de plus n'ont bougé aucune partie. Le premier chiffre qui
bougera est celui de la tranche 2, quand `exhaust:self` ouvrira sept cartes.

<a id="duree-cpu-29-2"></a>
#### Ce que les coûts non standard y ont changé — remesuré le 2026-08-25 (task-29, tranche 2)

**RIEN, sur les DEUX paires — et ce zéro a DEUX causes indépendantes**, ce qui le distingue de tous
les précédents de ce dossier.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |

**La seconde paire est CHOISIE POUR LES CARTES** — `Ornn Poro Attack Force` porte **3 `Poro Snax` +
2 `Heart of Dark Ice`** —, et son « avant » est pris sur le commit de la tranche 1, `src/` remisé :

| `Ornn Poro Attack Force` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps |
|---|---|---|---|---|
| avant | 17 / 34 / **20,0** / 3,7 | 4 / 26 | 129 | 440 |
| après | 17 / 34 / **20,0** / 3,7 | 4 / 26 | 129 | 440 |

Suites identiques **graine par graine** des deux côtés.

**Les deux causes, et chacune suffirait :**

1. **un siège CPU n'active jamais** — `FirstPlayThenFirstMovePolicy` `#never-activates`, l'aveu de
   la tranche 1. Aucune offre d'activation ne peut donc être prise, quelle qu'elle soit ;
2. **et même s'il le faisait**, les huit entrantes ne sont pas jouables depuis une main
   (`#activees-couts-remesure`), donc elles n'arrivent sur le Board que si le montage les y met.

**Une mesure CPU vs CPU ne pourra rien dire de cette task avant un `CardScorer`**, et c'est une
limite à nommer plutôt qu'un défaut à corriger : la 378 dit « *when and whether* », donc décider
d'activer EST le jugement que ce moteur ne sait pas porter. C'est la même phrase que les six
remesures précédentes — « une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse
jouer » — poussée jusqu'à son cas limite : ici ce n'est plus le corpus qui borne, c'est la politique.

<a id="duree-cpu-29-3"></a>
#### Ce que les deux fenêtres y ont changé — remesuré le 2026-08-25 (task-29, tranche 3)

**RIEN, et il n'y a qu'UNE paire** — le cas de la tranche 1 poussé d'un cran de plus.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), et les trois effets résolus aussi (`draw` 138,
`deal_damage` 84, `kill` 54).

**Aucune seconde paire n'est mesurable, et la raison a changé depuis la tranche 2** : il n'y a pas
de deck à choisir parce qu'il n'y a **aucune carte** à choisir — les 56 porteuses d'une permission
sont toutes refusées (`#activees-fenetres`). Le dire **est** la mesure, comme pour `spend_buff`
(`#duree-cpu-26`).

**Ce zéro est le plus surdéterminé du dossier** : un siège CPU n'active jamais
(`#never-activates`), les huit entrantes de la tranche 2 ne sont pas jouables depuis une main, et
aucune capacité du corpus ne porte une permission exécutable. **Chacune des trois suffirait.**

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le Process of Play d'une capacité activée, et ses deux fenêtres — déménagé de `.agent/moteur.md`

<a id="activees-le-processus"></a>
> **⚠️ LE MOTIF DE LA PREMIÈRE MOITIÉ A CHANGÉ LE 2026-08-25 — task-29, tranche 1.** Le
> **processus** d'une capacité activée est écrit : la 399 (« *Playing or activating Abilities
> follows the same steps of playing cards* ») et les 401-406 rejouent les 354-359 étape pour
> étape, donc `PlayCard::activate()` pose l'item et **les quatre étapes suivantes n'ont pas
> demandé une branche** — paiement, fenêtre, résolution et reprise lisaient déjà l'item et non
> la carte. C'est le ⚖️ n°1 (option A) tenu par la forme.
>
> **La FENÊTRE EST OUVERTE DEPUIS LA TRANCHE 3 (2026-08-25)**, et l'écart que ce paragraphe
> nommait est fermé : `activate:` est offert dans la fenêtre de la 338.1.a **et** dans le
> Showdown de la 347.1, par le même énumérateur et le même exécuteur qu'en Main Phase. Les
> deux règles écrivent la même phrase — « *Play a Card **or Activated Ability** that is legally
> timed* » — et les deux mots-clefs ont chacun une clause écrite **pour les capacités**
> (806.1.c.2, 813.1.c.2), donc rien n'a été extrapolé d'une règle rédigée pour un carton.
> Détail : `#activees-fenetres`.
>
> **Et le compte de 162 cartes est périmé DEUX fois** : il valait 170 au cadrage de la
> task-29, il en valait **172** à la mesure d'entrée, et il vaut **0** depuis — non pas parce
> que les cartes sont entrées (aucune ne l'est, `#activees-remesure`) mais parce que le refus
> opaque a été remplacé par **dix familles nommées**, dont `activated_cost:exhaust` ×58 et
> `activated:use_restriction` ×56.

<a id="activees-fenetres"></a>
> **⚠️ ET CE QUE LA FENÊTRE OFFRE N'A AUCUN OCCUPANT — mesuré avant d'écrire (tranche 3).**
> **55 capacités activées** portent une permission — 34 `[Reaction]`, 18 `[Action]`, 3
> `[Reaction]`+`[Legion]` — sur **56 cartes**, et **aucune de ces cartes n'est exécutable**.
> La plus grosse famille est la plus instructive : **23** sont refusées sous
> `unsupported_effect: add_resource`, c'est-à-dire la famille de la 164.2 **généralisée** —
> celle que la 429.2 fait résoudre hors de la Chain et que ce moteur joue déjà par un autre
> chemin (`AddAbilities`). Les autres : `activated:use_restriction` ×12, `replacement` ×3, puis
> huit motifs de un à deux.
>
> C'est le TROISIÈME « écrit et inatteignable » de cette task, et le quatrième du dépôt après
> `discard` et `buff`. Le garde est daté (`RiftboundActivationWindowsTest`
> `#tranche-3-sans-carte`) : il compte les 56 et affirme le zéro.
>
> **Trois choses que la tranche a écrites et qu'il ne faut pas relire de travers :**
>
> - **`ActivationPermission` remplace le booléen de la tranche 1, et ce n'est pas un
>   raffinement.** `activate(…, bool $isReaction)` **court-circuitait les trois bornes** :
>   exact pour une Reaction (813.2 — « *inclusive of all other timings* »), **faux** pour une
>   Action, que la 806 n'autorise que pendant un Showdown et que la 338.1.a.2 exclut d'un
>   Closed State. Le booléen aurait laissé activer une `[Action]` nue sur une Chain ;
> - **la vérification est un AIGUILLAGE et non un court-circuit** (806.2, 813.2 : une
>   permission *ajoute* une fenêtre sans en retirer aucune). `assertActivationTiming()` teste
>   les deux fenêtres puis **retombe** sur les trois bornes — donc une `[Action]` reste
>   activable en Main Phase, et une `[Reaction]` hors de toute fenêtre sur le tour d'en face
>   est refusée par la 381 ;
> - **l'ORDRE Chain → Showdown est une règle** : un Showdown dont la Chain n'est pas vide est
>   d'abord un Closed State (310.2, 336), donc le lire dans l'autre sens y offrirait une
>   `[Action]` nue. C'est la lecture que le Smart Pass fait déjà (`#smart-pass-showdown`), et
>   `RiftboundActivations::windowOn()` la reprend telle quelle.
>
> **Et l'exécution n'a pas demandé une ligne** : les trois portes appellent le **même**
> `RiftboundActivateAction::activate()`, avec la permission lue sur la **capacité** et jamais
> sur la fenêtre appelante. C'est le ⚖️ n°1 (un seul Process of Play) tenu jusqu'au bout — la
> tranche 3 n'avait qu'une **offre** à ouvrir.
**ET LA 347.1 OFFRE SA SECONDE MOITIÉ DEPUIS LE 2026-08-25 — task-29, tranche 3.** La règle
écrit « *Play a **Card or Activated Ability** that is legally timed* » et la 347.1.a le répète
(« *The card **or activated ability** will start a Chain as normal* ») ; seule la première
moitié était servie. Une capacité `[Action]` (806.1.c.2) entre désormais dans cette fenêtre
par le même émetteur et le même exécuteur que la Main Phase. **Aucune carte du corpus n'en
porte une d'exécutable** — 18 capacités `[Action]` sur 55 à permission, toutes sur des cartes
refusées (`#activees-fenetres`).

### `never_activates` n'a pas de valeur à lui dans `decided_by` — déménagé de `.agent/database.md`

**Un aveu de plus depuis la task-29, et il n'a PAS de valeur à lui dans cette colonne** :
`never_activates` — un siège CPU n'active jamais une capacité (377), parce que la 378 dit
« *when and whether* » et que ce jugement demande un `CardScorer`. Il ne s'écrit nulle part ici
parce que la Main Phase n'a qu'un genre d'attente (`Discretionary`) et donc qu'une politique par
profil : la ligne porte `first_play_then_first_move` comme avant, et l'aveu vit dans le docblock de
cette politique (`FirstPlayThenFirstMovePolicy` `#never-activates`). **Ce qu'il coûte reste
mesurable dans cette table** — les activations offertes sont dans `alternatives`, donc « il n'avait
rien à activer » et « il a choisi de ne pas activer » se distinguent après coup, exactement ce que la
task-12 a donné à `pass_always`.

**Et c'est vrai des DEUX FENÊTRES depuis la tranche 3 (2026-08-25) sans qu'une ligne ait été
écrite** : `pass_always` (338.1) et `pass_focus_always` (347.2) consignent leurs `alternatives`
depuis `reactionActions()` et `showdownActions()`, c'est-à-dire les mêmes énumérateurs que l'offre
sert et que `POST /action` vérifie. Une capacité activée déclinée dans une fenêtre y figure donc
comme une carte déclinée y figure déjà — le bénéfice de `#jamais-deux-listes`, constaté plutôt
qu'espéré.

### La clef `paidWith` — déménagé de `.agent/routing.md`

**ET L'ATTENTE `pay` A GAGNÉ UNE TROISIÈME CLEF LE 2026-08-25 — `paidWith`** (task-29, tranche 2),
et c'est celle que la sous-tranche 5.1.3 annonçait mot pour mot : « *la 357.2 posera un `discard` ou
un `kill` de coût additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi* ». C'est
ce qui arrive — `energy` et `power` n'ont pas bougé d'un caractère.

Elle porte les coûts **non standard** qu'une capacité activée paie avec sa propre source (357.2) —
`exhaust` (414), `kill` (428.1.a.1), `spend_buff` (702.2.b) — en **identifiants du moteur** et jamais
en phrases, comme tout ce payload. Trois choses, et un test tient chacune :

- **la clef est ABSENTE quand il n'y en a aucun**, et jamais `[]` : un tableau vide se lirait « on a
  regardé et il n'y a rien d'autre à payer », ce qui est une réponse ; la question ne se pose pas
  pour une carte, dont le coût n'a que des ressources. C'est la stance du `detail` de la 422.1.a,
  appliquée à une clef plutôt qu'à un siège ;
- **ce n'est PAS un coût additionnel de la 356.2**, contrairement à ce que la 5.1.3 supposait : c'est
  le coût de **base** d'une capacité (403.1.a), écrit avant le « : ». Le champ n'en change pas de
  forme, et la nuance est notée parce qu'elle décidera du jour où la 356.2 aura son producteur ;
- **elle ne dit pas COMMENT payer**, comme les deux autres : `exhaust` nomme ce qui sera fait à la
  source, pas un geste que le joueur choisirait — la 357.2 les fait payer « *in any order* » et les
  trois formes que ce moteur connaît visent toutes la source, donc il n'y a rien à trancher.
