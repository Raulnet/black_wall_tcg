# Task 52 — les « you may » (383.3.a), le coût de base OPTIONNEL et l'optionnel en résolution

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-08-31, deuxième task du plan 4 — affectée à OPUS** : c'est la task du plan la
plus exposée à un cadrage faux, et la règle transverse vaut dans les deux sens — chaque point
ci-dessous se REJOUE en mesure d'entrée avant d'écrire. Zéro CSS, zéro JS attendus ; **zéro
montée de schéma sauf si une suspension nouvelle l'exige — à nommer si c'est le cas.**

## Le fait

```
383.3.a.   If a Triggered Ability says "you may" … as the FIRST part of its Effect, the controller
           chooses whether or not to perform the Triggered Ability during finalization.
383.3.a.2. [si décliné] the Triggered Ability is removed from the chain and is considered to have
           not triggered.
383.3.a.3. If "you may" appears in any LATER part of the Effect, it is decided ON RESOLUTION.
383.3.b.   [le coût qui suit le « you may » de tête est le coût de BASE de la capacité]
```

La task-39 a écrit le coût de base OBLIGATOIRE (383.3.b) et a laissé les « you may » hors
périmètre (⚖️ n°1 option B de l'époque, `cost_gated:optional`). Deux motifs du rapport les
portent : `unsupported_node: cost_gated:optional` (**22** cartes en premier obstacle) et
`unsupported_node: optional` (**32**).

## Mesure d'entrée (2026-08-31, `main` = task-51 mergée, sondes rejouables)

- **`cost_gated` : 126 nœuds / 123 cartes.** Formes optionnelles dominantes : coût `resource`
  ×51 (39 triggered + 9 static + 3 spell_effect), `exhaust` ×27 (quasi tous `self`), `kill` ×7,
  `recycle` ×2, `xp` et divers. Les non-optionnels (`discard` ×8…) sont la 383.3.b déjà écrite ou
  refusée ailleurs — ne pas y toucher.
- **`optional` : 104 nœuds / 96 cartes.** L'effet INTERNE est le plus souvent lui-même SANS
  handler : `move` ×16, `play` ×15, `reveal` ×9 (+9 `static`/play, `return` ×5, `banish` ×3) —
  ouvrir l'enveloppe ne fera donc entrer que la minorité dont l'intérieur compile (`ready` ×5,
  `deal_damage` ×4, `discard` ×3…), le reste tombant sur un refus PLUS PROFOND, qui est le
  mouvement voulu.
- **Le vocabulaire d'attente est FERMÉ à neuf** (`AwaitingKind`, §12.12 : « c'est ce qui empêche
  d'inventer un dixième `kind` en passant »). Il n'existe AUCUNE attente oui/non nue.

## Références

`docs/tasks/task-39-*.md` (le coût de base, `#le-cout-de-base`), `SuspensionStage` `#deux-axes`
(schémas 1.23/1.25 — les trois moments, la relecture qui LÈVE), `PlayCard::withdrawPendingAbility()`
`#retiree` (383.3.a.2 a DÉJÀ son geste : la cible introuvable de la task-40 T3 retire l'item
« considered to have not triggered »), l'attente `pay` et ses DEUX sorties (444.2.a/c, `.agent/
moteur.md`), `AwaitingKind::producers()`, `RiftboundTriggerDetector`, `ChainProcess`,
`.agent/routing.md` (les quatre `detail`), `.agent/database.md` (`session_decisions`, les aveux).
Règles par `grep` sur `document/sections/` : 383.3, 356.2.b, 359.3.e.

## Spécification — deux tranches

### Tranche 1 — le coût de base optionnel en RESSOURCES (383.3.a + 383.3.b)

1. **Périmètre : les `cost_gated:optional` dont le coût est `resource`** (Energy / Power à domaine
   nommé — les formes que `CardCost` sait dire). L'item déclenché est posé Pending, et son
   contrôleur décide s'il paie — la question est servie par **l'attente `pay` EXISTANTE** sur
   l'item Pending (elle attend déjà le contrôleur d'un Pending, sert un reste-à-payer, et a le
   précédent des deux sorties). La sortie « non » est un identifiant composé (la forme d'`unplay:`,
   mais PAS `unplay:` — personne n'a joué cette capacité, rien à reprendre par la 358.5) qui
   applique la 383.3.a.2 par `withdrawPendingAbility()`, déjà écrit.
2. **⚖️ n°1 (tranché) — AUCUN dixième `AwaitingKind`.** Tout ce qui ne se sert pas par une attente
   existante sans la tordre est REFUSÉ PAR SON NOM : `cost_gated:optional:exhaust` (le oui/non nu —
   aucune attente ne le porte), `:kill`, `:recycle`, `:xp`. La ligne `cost_gated:optional` (22)
   se SCINDE en lignes nommées, somme close — le mouvement des cinq refus opaques précédents, qui
   est un livrable même si peu de cartes entrent.
3. **⚖️ n°3 (tranché) — un optionnel ne s'auto-répond JAMAIS.** Le « pool couvre → le moteur paie
   sans insérer de pas » de la 444 ne s'applique PAS ici : payer sans demander déciderait OUI à la
   place du contrôleur (383.3.a donne le choix, le moteur ne le prend pas). L'attente se pose
   TOUJOURS, même à coût nul couvert.
4. **⚖️ n°2 (tranché) — la politique CPU est un AVEU : `declines_optional_costs`** — un siège CPU
   décline toujours (ne jamais payer est le seul choix sans jugement ; payer demanderait un
   `CardScorer`). Les deux moitiés dans le même commit (chemin humain + politique), la ligne de
   journal porte l'option déclinée dans `alternatives` — « il a choisi de ne pas payer » doit se
   distinguer de « il n'avait pas le choix ».
5. **Le plateau porte LEQUEL des arrêts est ouvert** : si un moment nouveau de suspension est
   nécessaire (`SuspensionStage`), c'est une montée de version du schéma Boardgame, à faire dans
   la discipline de la 1.25 (la relecture LÈVE sur une valeur inconnue, la lecture ancienne est
   EXACTE et dite). Si l'existant suffit, le dire et pourquoi.

### Tranche 1 — LIVRÉE (2026-08-31)

**La mesure d'entrée du cadrage est CONFIRMÉE**, rejouée avant d'écrire une ligne de `src/` :
`cost_gated` **126 nœuds / 123 cartes**, `optional` **104 / 96**, et en **premier obstacle**
`cost_gated:optional` **22 cartes**, `optional` **32**. Un seul chiffre est affiné, et il ne
change aucun périmètre : le « coût resource ×51 » du cadrage est **46 purs + 5 mixtes**
(`exhaust` **et** `resource` dans le même nœud), donc le périmètre réel de la tranche est les
**9** cartes de premier obstacle dont le coût est une ressource **et rien d'autre**.

#### Ce que la couverture rend, somme CLOSE

| | avant | après |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 142 | **144** |
| refusées | 1 019 | **1 017** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_node: cost_gated:optional` | **22** | **0** |

Les 22 se répartissent **au chiffre près** — `14 + 6 + 2 = 22` :

| Ce qui arrive | Combien | Détail |
|---|---|---|
| refusées **par leur nom** | **14** | `:kill` 5, `:exhaust` 3, `:composite` 2, `:burn` 1, `:discard` 1, `:disempower` 1, `:spend_buff` 1 |
| refusées **plus profond** | **6** | `unsupported_effect:play` +2, `:move` +1, `unsupported_node:create_token` +1, `targeting_effect:grant_keyword:determiner:self` +1, `:ready:determiner:each` +1 |
| **entrent** | **2** | `Icevale Archer` (unl-065-219), `Mask Mother` (ven-094-166) |

C'est la **sixième** fois qu'un refus opaque devient des lignes nommées — après `activated`
(task-29), `conditional` (task-35), son `existence`, `use_restriction` (task-41 T2) et les coûts
additionnels (task-42 T3) — et la première où le mouvement s'accompagne d'entrantes.

**Les deux listes de corpus gagnent les MÊMES deux cartes** — 74 / 81 → **76 / 83**, l'écart
restant à **7** pour la treizième fois : ni l'une ni l'autre ne cible **depuis une main**, leur
cible étant celle d'une capacité choisie une fois la carte posée.

<a id="mask-mother-nentre-que-dans-la-couverture"></a>
#### ⚠️ Une des deux entrantes n'atteint JAMAIS ce chemin, et c'est mesuré

`Mask Mother` lit « *When you discard **me**, you may pay [1] to …* » : elle écoute sa **propre**
défausse, donc sa capacité devrait partir depuis le **Trash**. Or `GameEvent::looksBack()` ne
concède le *look-back* qu'à `permanent_killed` (808.1.d.3), et le détecteur n'écoute que la Base,
la Legend Zone et les Battlefields. Elle **compile**, elle est **jouable**, et son « you may » est
inatteignable — le cas de `Fae Dragon`/`buff_spent` sous une autre forme.

`Icevale Archer` (« *When I attack, you may pay [1] to give a unit here -1 [M] this turn* ») est
donc le **seul** occupant réel de la tranche, et c'est elle que le test HTTP déroule.

#### Ce que la tranche a écrit, et les deux points de forme

- **AUCUN dixième `AwaitingKind`** (⚖️ n°1). La question est servie par l'attente **`pay`** — même
  genre, même `detail` `{energy, power}`, mêmes `add:` de la 444.2.c — plus **deux actions** dans
  la même offre : `basecost:pay:{instance}` (383.3.a, offerte **seulement** si le pool couvre) et
  `basecost:decline:{instance}` (383.3.a.2, **toujours** offerte). C'est le mouvement de la
  task-39 pour `choice` et de la task-40 pour `target` : une seconde source d'une attente
  existante.
- **Un optionnel ne s'auto-répond jamais** (⚖️ n°3) : l'attente se pose **même quand le pool
  couvre**, à l'inverse de la 444. `PlayCard::openOptionalBaseCost()` `#toujours-ouvert` porte le
  motif — payer sans demander déciderait *oui* à la place du contrôleur.
- **La sortie « non » n'est PAS un `unplay:`** : elle applique la 383.3.a.2 par
  `withdrawPendingAbility()`. `PlayCard::declineOptionalBaseCost()` `#pas-une-reprise` :
  la 444.2.a défait un **acte de jeu** (358.5), or personne n'a joué cette capacité.
- **La politique CPU est l'aveu `declines_optional_costs`** (⚖️ n°2), livrée dans le même commit
  que le chemin humain. Elle est le **neuvième** champ de `ResolvedSeatProfile` et **la seule que
  `policyFor()` ne rende pas** — cette fonction associe UNE politique à un genre, et `Pay` en a
  déjà une (444, `most_runes_ready`). Les deux répondent sous ce genre sans répondre à la même
  question ; les fondre ferait consigner `most_runes_ready` pour une décision qu'elle n'a pas
  prise. `SeatDecisionContractTest` exige son nom comme celui des huit autres.

<a id="le-schema-monte"></a>
#### Le schéma monte — Boardgame **1.27**, et la discipline de la 1.25 tenue

`suspended.stage` gagne une **quatrième** valeur, `optional_cost`. Aucune clef n'est ajoutée : les
**quatre** arrêts écrivent le même objet — même item, même siège, même compte dû —, donc *lequel
est ouvert* n'est lisible nulle part ailleurs. Sans lui, une partie reprise ici verrait
`pendingAbility()` finaliser **gratuitement** une capacité dont personne n'a dit s'il la payait.

Un payload **1.26** se lit « *tout arrêt de ce plateau est une résolution, un coût de base ou une
cible* », et c'est la lecture **EXACTE** plutôt qu'un défaut : le compilateur refusait tout
`cost_gated:optional` par son nom, donc rien ne pouvait ouvrir un arrêt de cette sorte. La
relecture **LÈVE** toujours sur une valeur inconnue (`SuspensionStage::from()`).

<a id="pas-un-geste-de-carte-52"></a>
#### ⚠️ ÉCART AU CADRAGE, nommé : les deux actions ne portent PAS d'`instanceId`

Le cadrage annonçait « *zéro CSS, zéro JS* », et une entrée d'offre porteuse d'`instanceId` le
rendait **impossible** : `RiftboundSeatGestures` `#vocabulaire` **lève** sur un verbe qu'il ne
connaît pas, donc les deux nouvelles actions auraient exigé deux `KINDS` **et** deux branches de
`context-menu.js`. Trouvé en exécutant le premier test HTTP, jamais par lecture.

Ce qui a été écrit n'est pas un contournement mais la lecture juste du champ : la clef
`instanceId` d'une entrée d'offre dit « *ce geste se fait SUR cette carte* », ce qui est vrai des
neuf verbes que ce menu connaît — et **faux ici**. La carte est la **source** d'une capacité (400)
et ce que le contrôleur décide porte sur la **capacité** : la 383.3.a.2 la retire de la Chain sans
que la carte bouge d'un pouce (377.3.a.1). Poser « Décliner » dans le menu d'une unité qui est au
Battlefield en train de se battre serait exactement l'entrée qu'un menu ne doit pas faire croire.
`RiftboundTurnActions` `#pas-un-geste-de-carte` porte le raisonnement.

**Le navigateur ne perd rien de composable** : l'identifiant se dérive de `chain.items[]`, là où la
surimpression de §12.13 dessine déjà l'item Pending et où `unplay:` est composé depuis la
sous-tranche 5.3. **Ce qui reste à écrire est une ligne de front**, nommée ici plutôt que
promise — c'est l'écart daté que la 5.5 avait laissé à `target` avant la 7a, et il ne concerne
aucun siège CPU.

#### Les mesures de fin

| Mesure | Résultat |
|---|---|
| `riftbound:effects:coverage` | **19 / 144 / 1 017**, somme close ci-dessus |
| listes de corpus | **76 / 83**, écart 7 |
| `riftbound:game:measure` Lux/Garen | **17 / 50 / 27,1 / σ7,8**, 16-14, 12 648 pas, 448 cartes, 2 173 taps, 36 cibles, 269 résolutions, `draw` 129 / `deal_damage` 92 / `kill` 48 — **identique à la valeur publiée** (task-43 T2/T3), suite **graine par graine** comprise |
| seconde paire | **aucune n'est mesurable** — voir ci-dessous |
| `make test` | **2 253 tests, 41 375 assertions**, OK (3 notices PHPUnit **antérieures**) |
| `test-suites-check` | 2 253 = 1 433 + 218 + 499 + 103 |
| `make stan` | **[OK] No errors**, `phpstan-baseline.neon` **INCHANGÉE** |
| `make cs` | 2 fichiers reformatés (imports), 0 restant |

<a id="aucune-seconde-paire"></a>
**⚠️ ET AUCUNE SECONDE PAIRE N'EST MESURABLE, ce qui EST la mesure** : ni `Icevale Archer` ni
`Mask Mother` n'est dans **aucune** des 36 listes du corpus. C'est le cas de `Fae Dragon` avec
`buff_spent` (`#duree-cpu-26`), de `combat_won` (task-40 T2) et de `Captain Farron`
(`#duree-cpu-43-3`) pour la **quatrième** fois : il n'y a pas de paire à choisir, et le dire est
la mesure. Le relevé de référence vaut donc comme **preuve de non-régression** et rien d'autre.

**Et même avec une liste qui la porterait, un siège CPU ne paierait pas** : `declines_optional_costs`
décline toujours (⚖️ n°2). Le premier chiffre que ce coût déplacera demandera un `CardScorer`,
donc la task-44 — la phrase des vingt-cinq remesures précédentes, sur un genre de question de plus.

### Tranche 2 — l'optionnel EN RÉSOLUTION (383.3.a.3), bornée par la mesure

1. **Mesurer d'abord** : parmi les 32 cartes en premier obstacle `optional`, lesquelles enveloppent
   un effet exécutable ? Et parmi celles-ci, lesquelles CIBLENT ?
2. **N'ouvrir QUE ce qu'une attente existante sert sans se tordre.** Piste à instruire (pas un
   acquis) : un optionnel qui CIBLE peut se répondre par l'attente `target` existante avec une
   porte « aucune » — MAIS la 355.8 exige des cibles pour poser, et un optionnel en résolution
   n'est pas un ciblage de pose : lire la 359.3.e avant, et si la règle ne le fonde pas, NE PAS
   l'écrire. Un optionnel sans cible (« you may draw 1 ») est le oui/non nu : refusé par son nom.
3. **Le repli est un livrable** : si rien n'entre proprement, la tranche 2 se réduit à SCINDER
   `optional` (32) en lignes nommées par effet interne (`optional:move`, `optional:play`…), somme
   close — la lisibilité, sixième fois — PLUS une **remontée au design écrite** : le dixième
   `kind` (une confirmation oui/non) est un amendement de §12.12, pas une invention en passant.
   La remontée se rédige dans le dossier, elle ne s'implémente pas.

### Tranche 2 — LIVRÉE (2026-08-31), et c'est le REPLI, mesuré avant d'être choisi

**Le point 1 du cadrage a été mesuré avant d'écrire une ligne**, par une sonde jetable : le
compilateur patché pour rendre le nœud `optional` **transparent** (il aplatit son `effect` au lieu
de refuser), la couverture relue, la sonde retirée. Sur les **32** cartes de premier obstacle :

| Ce que l'enveloppe ouverte donnerait | Combien |
|---|---|
| **entreraient** | **2** — `ogn-224-298` (jouable), `sfd-032-221` (exécutable) |
| tomberaient **plus profond** | **30** |

`19 / 144 / 1 017` deviendrait `20 / 145 / 1 015`, et les trente se répartiraient sur dix motifs
(`unsupported_effect:play` +7, `:move` +6, `:return` +5, `:reveal` +2 ; `unsupported_node:cost_gated`
+3, `:choose` +2, `:conditional:matches_filter` +1 ; `targeting_effect:deal_damage:zone:battlefield`
+2, `:kill:filter:statComparisons` +1 ; `unsupported_field:channel.target` +1). **La somme se
referme : 30 + 2 = 32.**

#### Où le « you may » se pose, mesuré carte par carte

| Où l'`optional` se trouve | Cartes | Règle | Quand la question se pose |
|---|---|---|---|
| **première** partie de l'Effect d'une **capacité déclenchée** | **29** | 383.3.a | à la **finalisation** |
| dans un **`spell_effect`** | **3** | 359.3.d | à la **résolution** |
| plus loin dans l'Effect (en plus de la première) | 2 (`sfd-170-221`, `sfd-170a-221`) | 383.3.a.3 | à la **résolution** |
| niché plus bas (`ogn-281-298`) | 1 | — | — |

#### Le point 2 : la piste `target` est REFUTÉE par la règle, pas écartée par prudence

Le cadrage demandait de lire la **359.3.e** avant de l'écrire. Elle s'intitule « *Handling illegal
and impossible instructions* » et ne parle **que** de ça :

```
359.3.e.6.  Instructions that can't be followed, either because of illegal targets or other
            circumstances, are ignored.
359.3.e.7.  If all of an instruction's Targets become Invalid or Unavailable …, that instruction
            will not execute.
359.3.e.9.  The process for a card's choice becoming Invalid or Unavailable is referred to as
            mistargeting.
```

Une instruction **ignorée faute de cible** et une instruction **déclinée par son contrôleur** sont
deux faits opposés, et la 359.3.e ne connaît que le premier. Répondre au « you may » par une porte
« aucune » de l'attente `target` ferait **du mistargeting le vocabulaire d'une décision** — et la
383.3.a.1 dit le contraire en toutes lettres : « *The decision of "may" … is solely whether or not
to **perform** said triggered ability* ». La décision porte sur la **capacité**, jamais sur une
cible. **La piste n'est donc pas écrite**, ce que le point 2 du cadrage demandait explicitement.

**Et les DEUX entrantes le confirment plutôt que d'y échapper** : `sfd-032-221` est un 383.3.a nu
(« *When you play me, you may kill a gear* ») — un oui/non **sans coût**, donc l'attente `pay` ne
peut pas le servir : son `detail` vaudrait `{energy: 0, power: []}`, c'est-à-dire « *on a regardé et
il ne reste rien à payer* », la réponse exacte que `.agent/routing.md` interdit de fabriquer.
`ogn-224-298` est un **sort**, donc sa question se pose à la résolution, plus loin encore de toute
attente existante.

#### Ce que la tranche écrit : la SEPTIÈME scission, somme close

`unsupported_node: optional` passe de **32 cartes à ZÉRO**, remplacé par **onze** lignes nommées par
l'**effet interne** — parce que c'est lui qui dit le travail, les 30 tombant de toute façon plus
profond une fois l'enveloppe ouverte :

| ligne | cartes | | ligne | cartes |
|---|---|---|---|---|
| `optional:play` | **7** | | `optional:deal_damage` | 2 |
| `optional:move` | **6** | | `optional:reveal` | 2 |
| `optional:return` | **5** | | `optional:channel` | 1 |
| `optional:kill` | 3 | | `optional:ready` | 1 |
| `optional:discard` | 3 | | `optional:sequence` | 1 |
| | | | `optional:choose` | 1 |

**7 + 6 + 5 + 3 + 3 + 2 + 2 + 1 + 1 + 1 + 1 = 32**, et un test DATÉ l'affirme sur le corpus entier
(`RiftboundPlayableCardsTest` `#optional-somme-close`) : il rougit le jour où une carte entre, où
une ligne apparaît, ou où un handler d'effet interne en fait tomber une plus profond.

**AUCUNE colonne ne bouge** — 19 / 144 / 1 017, déclencheurs neutralisés 6, listes de corpus
76 / 83 — et c'est la SEPTIÈME fois qu'un refus opaque devient des lignes nommées sans qu'une carte
n'entre, après `activated` (task-29), `conditional` (task-35), son `existence`, `use_restriction`
(task-41 T2), les coûts additionnels (task-42 T3) et la passive amie (task-43 T2).

<a id="remontee-dixieme-kind"></a>
## REMONTÉE AU DESIGN — le dixième `AwaitingKind` : une confirmation OUI/NON

> **⚠️ SERVIE LE 2026-09-06 SANS DIXIÈME `kind` — task-83, ⚖️ n°1, décision Raulnet (option A).**
> Le oui/non nu est servi par la source `choice` de la 383.3.a.3 que la task-81 a écrite, avec la
> clef `cost` **ABSENTE** : ce n'est pas le `{energy: 0, power: []}` que cette section refusait, et
> l'absence est le vocabulaire de ce dépôt pour « la question ne se pose pas ». Les deux gestes sont
> `rescost:accept:{instance}` et `rescost:decline:{instance}` — `pay` renommé `accept`, un pas
> gratuit ne se payant pas. **La décision de cette section tient donc**, et ce qui a changé est ce
> que la 81 a rendu disponible entre-temps. La remontée reste ouverte au design pour l'option B.
> Détail et mesures : `docs/tasks/task-83-you-may-en-resolution.md#mesures`.

**Elle est rédigée ici et ne s'implémente pas** (⚖️ n°1 du cadrage : le vocabulaire de §12.12 est
fermé côté design, et un dixième `kind` est un **amendement de la spécification**, pas une invention
en passant).

### Ce que la règle demande

```
383.3.a.   If a Triggered Ability says "you may" or "they may" as the first part of its Effect,
           the controller of its source will choose whether or not to perform the Triggered
           Ability during finalization.
383.3.a.1. The decision of "may" when it appears in this way is solely whether or not to perform
           said triggered ability.
383.3.a.2. If the controller … chooses not to perform …, it is removed from the chain and is
           considered to have not triggered.
383.3.a.3. If "you may" … appears in any later part of the Effect …, it is decided on resolution.
```

Une question **binaire, sans coût, sans cible, sans candidate à énumérer**, posée au contrôleur
d'un item — à la **finalisation** (383.3.a) ou **pendant une résolution** (383.3.a.3, 359.3.d pour
un sort).

### Pourquoi aucune des neuf ne la sert

| Attente | Ce qu'elle sert | Pourquoi elle se tordrait |
|---|---|---|
| `pay` (444) | un **reste-à-payer** `{energy, power}` | le servir à `{0, []}` dirait « *on a regardé, il ne reste rien* » — une réponse, et une réponse fausse |
| `target` (355.8) | une **désignation** que la règle exige pour poser | 383.3.a.1 décide de la capacité, pas d'une cible ; et une porte « aucune » ferait du **mistargeting** (359.3.e.9) le mot d'une décision |
| `choice` (422.1.a) | des candidates **de la main** | il n'y a aucune carte à désigner |
| `order_triggers` (382) | une **permutation** | un ordre d'un élément n'en est pas un, et il n'y a rien à ordonner |
| les cinq autres | mulligan, réaction, showdown, discrétionnaire, `none` | aucune ne pose une question sur un item Pending |

### Ce que la tranche 1 a servi sous `pay`, et pourquoi ça N'EST PAS ce cas

La tranche 1 sert **le « you may **payer** »** — un 383.3.a dont la première instruction est un
coût en **ressources**. Il y a alors un reste-à-payer réel, les `add:` de la 444.2.c y répondent, et
`basecost:pay:` / `basecost:decline:` sont les deux issues. **Le oui/non NU n'a pas ce nombre**, et
c'est toute la différence : servir `{0, []}` serait affirmer qu'on a mesuré quelque chose.

### La forme proposée, à trancher par le design

- **`kind: confirm`** (383.3.a / 383.3.a.3), `seat` = le contrôleur de l'item ;
- **`detail` = `{stepIndex, source: {instanceId, cardId, name, location}}`** — la forme de la 7a
  moins les `candidates`, parce qu'il n'y a rien à énumérer. **Aucune clef `id`** : le navigateur
  compose, comme partout ;
- **deux actions dans l'offre** : `confirm:yes:{instance}` et `confirm:no:{instance}`, la seconde
  appliquant la 383.3.a.2 (`withdrawPendingAbility()`, déjà écrit) à la finalisation, et
  l'instruction **ignorée** (359.3.e.6) à la résolution ;
- **servi aux deux sièges** : la Chain pose ses cartons face visible (328), donc « il doit répondre »
  est public ; il n'y a **rien** de privé à masquer, ce qui distingue cette attente de `choice` ;
- **`SuspensionStage`** gagnerait une **cinquième** valeur pour le cas 383.3.a.3 / 359.3.d (une
  suspension **pendant** une résolution qui n'attend ni carte de main ni cible), le cas 383.3.a
  réutilisant le moment de la tranche 1 ;
- **politique CPU** : un aveu de plus, sur le modèle de `declines_optional_costs` — et le même
  arbitrage, un siège CPU **décline toujours** tant qu'aucun `CardScorer` ne sait comparer un effet
  à rien.

### Ce que ça vaut, chiffré

**DEUX cartes** sur 1 180 entreraient aujourd'hui (`sfd-032-221` par la 383.3.a, `ogn-224-298` par
la 359.3.d), et **trente** attendraient un handler d'effet interne. C'est le chiffre à mettre en
regard du coût — un `kind` de plus dans un vocabulaire fermé, une branche de projection, une
politique, un moment de suspension, et **la première ligne de JS de plateau depuis la task-40**
(aucun des neuf modules ne sait rendre une confirmation). **Le dossier publie le nombre, il ne
recommande rien** : c'est au design de dire si deux cartes valent une dixième attente.

### Mesures de fin

Coverage avant/après (somme close par ligne scindée, entrantes listées, refusées-plus-profond
comptées), les deux listes de corpus re-mesurées, `riftbound:game:measure` Lux/Garen (attendu :
identique si aucun des deux decks ne porte d'entrante — vérifier) + une paire choisie sur ce que
le deck JOUE ; `make test`/`test-suites-check`/`stan` (baseline inchangée)/`cs`/`rules-check` ;
documentation (dossier, `.agent/moteur.md` `#duree-cpu-52` + l'entrée `cost_gated` mise à jour,
bloc `effects:coverage` du `CLAUDE.md` racine, `.agent/routing.md` si l'attente `pay` gagne une
sortie, `.agent/database.md` si `decided_by` gagne un aveu).

## Hors périmètre — nommé

Les coûts optionnels non-ressource (exhaust/kill/recycle/xp — refusés par leur nom) ; le oui/non
nu et le dixième `AwaitingKind` (remontée au design) ; les `optional` de `static` (×9, la famille
des passives) ; les 356.2.b sur une CARTE jouée (task-42 T3 les a tarifés — `Clockwork Keeper`
attend son lecteur de montant) ; toute politique CPU qui PAIE un optionnel (task-44/`CardScorer`).

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="le-cout-optionnel-remesure"></a>
#### Ce que le « you may » de la 383.3.a y a changé — task-52, tranche 1 (2026-08-31)

**19 / 142 / 1 019 → 19 / 144 / 1 017**, et c'est la **sixième** fois qu'un refus opaque devient
des lignes nommées — mais la **première** où le mouvement s'accompagne d'entrantes.

| | avant | après |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 142 | **144** |
| refusées | 1 019 | **1 017** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_node: cost_gated:optional` | **22** | **0** |
| listes de corpus | 74 / 81 | **76 / 83** |

**La somme se referme au chiffre près — `14 + 6 + 2 = 22`** :

| Ce qui arrive aux 22 | Combien | Détail |
|---|---|---|
| refusées **par leur nom** | **14** | `:kill` 5, `:exhaust` 3, `:composite` 2, `:burn` 1, `:discard` 1, `:disempower` 1, `:spend_buff` 1 |
| refusées **plus profond** | **6** | `unsupported_effect:play` +2, `:move` +1, `unsupported_node:create_token` +1, `targeting_effect:grant_keyword:determiner:self` +1, `:ready:determiner:each` +1 |
| **entrent** | **2** | `Icevale Archer` (unl-065-219), `Mask Mother` (ven-094-166) |

<a id="loptionnel-se-scinde"></a>
#### Ce que le « you may » NU y a changé — task-52, tranche 2 (2026-08-31)

**RIEN dans les trois colonnes** — 19 / 144 / 1 017, déclencheurs neutralisés 6, listes de corpus
76 / 83 — et c'est la **SEPTIÈME** fois qu'un refus opaque devient des lignes nommées sans qu'une
carte n'entre. `unsupported_node: optional` comptait **32 cartes** sous un seul mot et en compte
**ZÉRO**, remplacé par **onze** lignes dont la somme est 32 au chiffre près :

| ligne | cartes | ligne | cartes |
|---|---|---|---|
| `optional:play` | **7** | `optional:deal_damage` | 2 |
| `optional:move` | **6** | `optional:reveal` | 2 |
| `optional:return` | **5** | `optional:channel` | 1 |
| `optional:kill` | 3 | `optional:ready` | 1 |
| `optional:discard` | 3 | `optional:sequence` | 1 |
| | | `optional:choose` | 1 |

**Le nom est celui de l'EFFET INTERNE et pas celui de l'enveloppe**, et c'est mesuré plutôt que
choisi : une **sonde jetable** — l'`optional` rendu transparent dans `flattenInto()`, la couverture
relue, la sonde retirée, le motif de la task-37 et de la task-42 tranche 3 — dit que **30 des 32**
tomberaient de toute façon plus profond une fois l'enveloppe ouverte, leur `play`, `move`, `return`
ou `reveal` n'ayant aucun handler. Nommer l'enveloppe aurait dit « une question sans porte » de
trente cartes dont ce n'est pas le premier obstacle.

<a id="la-piste-target-est-refutee"></a>
**⚠️ ET LA PISTE QUE LE CADRAGE DONNAIT À INSTRUIRE EST RÉFUTÉE PAR LA RÈGLE, pas écartée par
prudence.** Elle proposait de répondre à un « you may » qui CIBLE par l'attente `target` avec une
porte « aucune ». La **359.3.e** s'intitule « *Handling illegal and impossible instructions* » et ne
connaît qu'un seul mécanisme — une instruction **ignorée** parce que ses cibles sont devenues
invalides (359.3.e.6, e.7), ce que la e.9 appelle le **mistargeting**. Décliner **volontairement**
est le fait opposé, et la **383.3.a.1** le dit : « *The decision of "may" … is solely whether or not
to **perform** said triggered ability* » — la décision porte sur la **capacité**, jamais sur une
cible. Une porte « aucune » ferait du mistargeting le vocabulaire d'une décision.

**Les DEUX cartes que l'enveloppe ouverte ferait entrer le confirment** : `sfd-032-221` est un
383.3.a **nu** (« *when you play me, you may kill a gear* »), donc **sans coût** — l'attente `pay`
servirait `{energy: 0, power: []}`, c'est-à-dire « *on a regardé et il ne reste rien à payer* », la
réponse exacte que `.agent/routing.md` interdit de fabriquer ; et `ogn-224-298` est un **sort**,
dont le « you may » se décide à la **résolution** (359.3.d), plus loin encore de toute attente.

**LE DIXIÈME `AwaitingKind` EST DONC UNE REMONTÉE AU DESIGN, rédigée et non implémentée** — forme
proposée, les cinq raisons pour lesquelles aucune des neuf ne sert la question, et le chiffre qu'elle
vaut (DEUX cartes sur 1 180) : `docs/tasks/task-52-les-you-may.md#remontee-dixieme-kind`.

**Où le « you may » se pose, mesuré carte par carte** : **29** des 32 sont la **première** partie de
l'Effect d'une capacité déclenchée (383.3.a, décidé à la finalisation — le moment que la tranche 1 a
ouvert), **3** vivent dans un `spell_effect` (359.3.d, décidé à la résolution), **2** en portent un
SECOND plus loin (383.3.a.3), et **1** est niché plus bas.

<a id="duree-cpu-52"></a>
#### La remesure CPU contre CPU — et il n'y a QU'UNE paire (task-52, tranches 1 ET 2)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-51 tranche 1 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-52 tranche 1 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-52 tranche 2 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,
28,35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out. **La ligne « avant » est la valeur PUBLIÉE** et non un second passage : un chiffre du
dossier qui se reproduit au caractère près est ce qui rend le contrôle utile.

**⚠️ ET AUCUNE SECONDE PAIRE N'EST MESURABLE, ce qui EST la mesure** : ni `Icevale Archer` ni
`Mask Mother` n'est dans **aucune** des 36 listes du corpus. C'est le cas de `Fae Dragon` avec
`buff_spent` (`#duree-cpu-26`), de `combat_won` (task-40, tranche 2) et de `Captain Farron`
(`#duree-cpu-43-3`) pour la **quatrième** fois : il n'y a pas de paire à choisir, et le dire est
la mesure.

**Et même avec une liste qui la porterait, rien ne bougerait** : `declines_optional_costs` décline
toujours (⚖️ n°2), donc aucun coût optionnel n'est jamais payé dans une mesure. C'est la phrase
des vingt-cinq remesures précédentes sur un genre de question de plus — le premier chiffre que ce
coût déplacera demandera un `CardScorer`, donc la task-44.

**La tranche 2 rend le relevé au CARACTÈRE près**, et son zéro est d'une nature encore plus forte :
elle ne change **qu'une chaîne de refus** sur des cartes qui sont refusées avant comme après, donc
aucun plateau ne peut différer. C'est une preuve de non-régression qu'on aurait pu déduire, et qui
est **mesurée** parce que la déduire est exactement ce que ce dossier a payé une fois
(`#long-etait-vert-sur-un-gel`).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le coût OPTIONNEL de la 383.3.a — déménagé de `.agent/moteur.md`

<a id="le-cout-optionnel"></a>
**✅ ET LE « *you may* » A SON PRODUCTEUR DEPUIS LE 2026-08-31 — 383.3.a, task-52 tranche 1**,
c'est-à-dire ce que le ⚖️ n°1 de la task-39 avait explicitement laissé pour plus tard. C'est
la **quatrième** source de suspension et la **troisième** de l'attente `pay`, et rien n'a été
inventé pour elle :

```
383.3.a.   If a Triggered Ability contains an optional cost within instructions at the
           beginning of the effect …, the controller chooses whether to pay that cost.
383.3.a.2. If they decline …, the Triggered Ability is removed from the chain and is
           considered to have not triggered.
```

**AUCUN dixième `AwaitingKind`** (⚖️ n°1 de la task-52) : la question est servie par l'attente
**`pay`** — même genre, même `detail` `{energy, power}`, mêmes `add:` de la 444.2.c — plus
**deux actions** dans la même offre, `basecost:pay:{instance}` (383.3.a, offerte seulement si
le pool couvre) et `basecost:decline:{instance}` (383.3.a.2, **toujours** offerte). C'est le
mouvement que la task-39 avait fait pour `choice` et la task-40 pour `target`.

Quatre choses, et chacune est une façon de se tromper :

- **un optionnel ne s'auto-répond JAMAIS** (⚖️ n°3) : le « le pool couvre → le moteur paie
  sans insérer de pas » de la 444 ne vaut pas ici, parce que payer sans demander déciderait
  **oui** à la place du contrôleur. L'attente se pose même à coût couvert
  (`PlayCard::openOptionalBaseCost()` `#toujours-ouvert`) ;
- **décliner n'est PAS un `unplay:`** : la 444.2.a défait un **acte de jeu** (358.5), or
  personne n'a joué cette capacité — la 383.3 l'a posée toute seule. La sortie applique la
  383.3.a.2 par `withdrawPendingAbility()`, écrit depuis la task-40 tranche 3 ;
- **le plateau porte LEQUEL des quatre arrêts est ouvert** — schéma **1.27**,
  `SuspensionStage::OptionalCost`. Sans lui, une partie reprise ici verrait
  `pendingAbility()` finaliser **gratuitement** une capacité dont personne n'a dit s'il la
  payait ;
- **la politique CPU est l'aveu `declines_optional_costs`**, livrée dans le même commit que
  le chemin humain. C'est la **seule** politique du profil que `policyFor()` ne rende pas :
  cette fonction associe UNE politique à un genre, et `Pay` en a déjà une (444,
  `most_runes_ready`) — les deux répondent sous ce genre sans répondre à la même question
  ({@see OptionalCostPolicy} `#une-seconde-question-sous-pay`).

**Mesuré** : `cost_gated:optional` **22 → 0**, remplacé par **14** cartes sous sept lignes
nommées, **6** refusées plus profond et **2** entrantes — somme close. 19 / 142 / 1 019 →
**19 / 144 / 1 017**, listes de corpus 74/81 → **76/83** (l'écart reste 7 pour la treizième
fois). Détail : `#le-cout-optionnel-remesure`.

### `declines_optional_costs`, le neuvième nom de politique — déménagé de `.agent/database.md`

**Un aveu de PLUS depuis la task-52 (2026-08-31), et celui-là a bien sa valeur** :
`declines_optional_costs` — un siège CPU ne paie jamais un « *you may* » (383.3.a), parce que
comparer une **ressource** à un **effet** est le jugement que la 378 formule pour l'activation et
que ce moteur ne sait pas porter. C'est le neuvième nom de politique de cette colonne, et il répond
sous `kind = pay` **à côté** de `most_runes_ready` : les deux servent la même attente sans répondre
à la même question — « quelles runes taper » (444.2.c) contre « veux-tu payer celui-ci » (383.3.a).

**Il porte le nom de la politique même quand le pool ne couvre PAS**, et ce n'est pas
`only_legal_action` : `basecost:pay:` n'est alors pas offert, mais les **taps** de la 444.2.c le
sont — il restait donc un geste à faire, et ce siège ne le fait pas *parce que sa politique ne paie
jamais*. `alternatives` porte les deux, donc une mesure distingue après coup « il ne pouvait pas
payer » de « il a choisi de ne pas payer », ce que la task-12 a donné à `pass_always`.

### La troisième source de l'attente `pay` et ses deux réponses — déménagé de `.agent/routing.md`

**ET L'ATTENTE `pay` A GAGNÉ UNE TROISIÈME SOURCE ET DEUX RÉPONSES LE 2026-08-31 — le coût
OPTIONNEL d'une capacité déclenchée** (383.3.a ; task-52, tranche 1). **Aucune clef ne bouge**, et
c'est le ⚖️ n°1 : le vocabulaire d'`AwaitingKind` est fermé (§12.12) et rien de ce que la 383.3.a
demande ne le tord — le siège attendu est le contrôleur d'un item Pending (337.1), la question
porte un reste-à-payer, et les `add:` de la 444.2.c y répondent déjà.

Ce que la tranche ajoute est **deux actions dans la même offre**, à côté des `add:` :

| Action | Règle | Quand elle est offerte |
|---|---|---|
| `basecost:pay:{instance}` | 383.3.a | **seulement si le pool couvre** — une offre doit être vraie |
| `basecost:decline:{instance}` | 383.3.a.2 | **toujours** — la règle laisse renoncer quel que soit le pool |

Quatre choses, et un test tient chacune :

- **l'attente se pose MÊME quand le pool couvre**, à l'inverse de la 444 (⚖️ n°3) : payer sans
  demander déciderait *oui* à la place du contrôleur, or la 383.3.a lui donne le choix. C'est la
  seule attente de ce contrat dont un « il n'y a rien à demander » serait faux ;
- **`decline` n'est PAS un `unplay:`**, et les deux ne se confondent que de loin : la 444.2.a défait
  un **acte de jeu** (358.5), or personne n'a joué cette capacité — la 383.3.a.2 la déclare « *to
  have not triggered* ». Deux règles, deux verbes, et le client **imprime** celui qu'on lui sert ;
- **aucune des deux ne porte d'`instanceId`**, alors que leur identifiant en contient un — la seule
  entrée d'offre de ce dossier dans ce cas, et c'est une décision. La clef `instanceId` dit « *ce
  geste se fait SUR cette carte* », ce dont `gestures` tire le menu contextuel ; ici la carte est la
  **source** d'une capacité (400) et ce qu'on décide porte sur la **capacité**, qui quitte la Chain
  sans que la carte bouge (377.3.a.1). « Décliner » dans le menu d'une unité en train de se battre
  serait exactement l'entrée qu'un menu ne doit pas faire croire
  (`RiftboundTurnActions` `#pas-un-geste-de-carte`) ;
- **le navigateur compose depuis `chain.items[]`**, là où la surimpression de §12.13 dessine déjà
  l'item Pending et où `unplay:` est composé depuis la sous-tranche 5.3. **Cette ligne de front
  n'est pas écrite**, et l'écart est daté ici plutôt que promis : c'est celui que la 5.5 avait
  laissé à `target` avant la 7a, et il ne concerne aucun siège CPU.
