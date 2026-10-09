# Task 57 — `[Temporary]` (816) : le Kill de début de tour, et le premier émetteur de PHASE

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-02, DEUXIÈME task du plan 5 — affectée à OPUS** (décision du 2026-08-31 :
toutes les tranches moteur vont à Opus). **Discipline de contexte** : jamais un fichier
>400 lignes ni une sortie volumineuse en entier ; `grep`/`sed -n` par tranches ≤ 80 lignes ;
coverage par `--format=json --output=fichier` + python filtré ; `make test` par `tail -6`. Un
premier Opus est MORT de saturation sur la task-56 en lisant trop : c'est la règle qui a tué, pas
une suggestion. **Règle transverse** : rejoue la mesure d'entrée ; contradiction de périmètre →
arrêt et rapport. **Sa remesure s'écrit dans `.agent/mesures.md`** (le découpage de
`moteur.md` du 2026-09-02, décision Raulnet) avec un renvoi d'une ligne dans `.agent/moteur.md`.

## Le fait

```
816.     Temporary
816.1.   Temporary is a Triggered Ability keyword.
816.1.a. It is present on Permanents.
816.1.b. It is functionally short for "At the start of this permanent's controller's Beginning
         Phase, before scoring, kill this."
816.1.c. The Trigger Condition is the controller of the permanent's Beginning Phase starting.
816.2.   Multiple instances of Temporary are redundant.
816.3.   Temporary, and whether or not a permanent has Temporary, is a characteristic of the
         permanent and may be checked or referenced by other Game Effects.
```

Trois choses que la règle décide d'avance, et qu'il ne faut pas rediscuter :

- **c'est une capacité DÉCLENCHÉE** (816.1), donc un item sur la Chain (383), avec sa fenêtre —
  jamais un Kill direct posé par la tâche du tour. Le précédent est le Deathknell (808) ;
- **le moment est nommé** : « *at the start of the Beginning Phase, before scoring* » — c'est
  exactement `TurnTaskId::BeginningEffects` (315.2.a.1), la tâche que le moteur traverse VIDE
  depuis la task-03 (`RiftboundTurnEngine` : `BeginningEffects, EndingEffects => []`) et dont
  `.agent/moteur.md` dit depuis la task-04 qu'elle attend « *un émetteur de sa famille* ». Elle
  précède `BeginningHold` (315.2.b) dans l'enum : « before scoring » est déjà l'ordre ;
- **c'est une CARACTÉRISTIQUE** (816.3), lue comme un `[Assault X]` ou un `[Tank]` l'est — sur
  toutes les sources du résolveur (imprimé, accordé par un `modifier`, accordé par un token créé).
  Une seule lecture, `KeywordsResolver` `#un-seul-lecteur`.

## Mesure d'entrée (2026-09-02, `main` `9ce2c4d` vert 2 292/41 509/0, coverage 29/177/974, inert 7 — à REJOUER)

Sonde sur les artefacts et le rapport JSON de couverture :

- **7 cartes impriment `[Temporary]`** (nœud `keyword`, `keywordId: temporary`) : `ogn-274-298`
  (le token Sprite lui-même), `sfd-104-221`, `sfd-186-221`, `unl-078-219`, `unl-081-219`,
  `unl-085-219`, `unl-t07` (un token). La grammaire n'expanse PAS le mot-clef en capacité
  déclenchée dans l'artefact (`sfd-104-221` porte un `keyword` nu) — `KeywordAbilityResolver`
  connaît la forme `temporary → triggered(beginning_phase_started)` mais elle n'est pas dans le
  corpus ; à MESURER avant d'écrire, ne pas supposer ;
- **8 cartes l'ACCORDENT** par un `modifier` `layer: ability`, `operation: grant_keyword`,
  `grantedKeywordId: temporary`, **toutes en `duration: permanent`** : `ogn-180-298` (Fading
  Memories, « a unit or gear »), `unl-070-219` (Turn to Dust, « a gear »), et six en `determiner:
  self` — `ogn-069-298`, `unl-165-219`, `unl-199-219`, `unl-200-219`, `unl-235-219`,
  `unl-235-star-219` — dont une (`unl-199-219`) porte une `reference: target_binding` (une liaison
  de la 359.3.e.14, la forme que la task-56 accepte sous `namesItsSource()`) ;
- **en PREMIER obstacle** (`unsupported_keyword`) : `temporary` **9** cartes, `grant_keyword:
  temporary` **2** cartes — **11 au total**. Les autres porteuses butent plus tôt (task-56 :
  `unl-235-219` ×2 sous `unsupported_trigger: logic`, etc.) ;
- **11 nœuds `create_token` Sprite** (task-55, refusés sous `unsupported_keyword: temporary`) :
  descripteur `{cardTypeIds: [unit], tags: [Sprite], might: 3, entersReady: false,
  grantedKeywordIds: [temporary]}` — un token créé AVEC un mot-clef que sa carte n'imprime pas ;
- **`beginning_phase_started` est un `UnemittedEvent`** (`EventProducer::EngineFact`, règle
  315.2) écouté par **16 artefacts** (aucun n'est une expansion de Temporary — ce sont d'autres
  cartes, « *at the start of your Beginning Phase, …* ») dont **9** sont refusées avec lui en
  premier obstacle (`unemitted_event: beginning_phase_started` 9). Un émetteur les sort de
  l'inertie : celles dont c'était le SEUL obstacle entrent ou retournent au refus — le cas 1 de
  `#grain-action` dans les deux sens, à mesurer.

## Références

`TurnTaskId::BeginningEffects` (315.2.a.1) et `RiftboundTurnEngine` (la tâche vide),
`GameEvent`/`UnemittedEvent`/`EventProducer` (le déménagement d'un événement, précédent
`conquered` task-40 T2), `RiftboundTriggerDetector` (les écouteurs, l'attache 718.3, l'oreille
conditionnelle `requiresEmpowered` — le modèle d'une oreille SYNTHÉTISÉE par le moteur),
`Game/Action/Kill` (428.1.a.1, l'unique implémentation — jamais une seconde),
`GrantableKeywords`/`GrantableKeyword` (quatre familles : Might, Move, Play, Assignment — la
cinquième arrive), `KeywordsResolver` (`#un-seul-lecteur`), `ActiveEffect` `#coherence` (un
mot-clef redondant porte `amount` 0), `CreatedToken` (task-55, le descripteur lu, et son
`grantedKeywordIds` non lu), `.agent/database.md` (montée de version 1.20 : un vocabulaire qui
s'élargit est une montée). Règles : 816, 315.2, 383, 808 (le précédent), 124.1, 186.1 (un token
tué cesse d'exister), 428.

## Spécification

1. **⚖️ n°1 (tranché par la règle) — le déclenchement est SYNTHÉTISÉ par le moteur depuis la
   CARACTÉRISTIQUE (816.3), jamais lu dans l'artefact.** Un `[Temporary]` accordé par `Fading
   Memories` ou porté par un Sprite n'a aucune capacité dans un artefact ; l'imprimé en a une
   (un nœud `keyword`) qui ne dit rien de plus. Le détecteur pose donc, quand
   `beginning_phase_started` part pour le siège N, une capacité « kill this » pour CHAQUE
   permanent du Board contrôlé par N qui porte le mot-clef — lu par `KeywordsResolver`, donc sur
   toutes les sources (imprimé, `ActiveEffect`, token). C'est l'oreille synthétique de la task-41
   (`requiresEmpowered`) poussée d'un cran : là l'oreille était conditionnelle, ici elle est
   entière. **Une par permanent** (816.2 : redondant — deux instances, un item), et le contrôleur
   de l'item est celui du permanent (816.1.c).
2. **⚖️ n°2 (tranché par la règle) — sur la CHAIN, jamais un Kill direct.** 816.1 dit Triggered
   Ability, donc l'item passe par la 383 (finalisation, fenêtre de Reactions, résolution par
   `EffectExecutor` → `Kill`). Un siège dont deux permanents portent Temporary reçoit un LOT de
   deux → l'attente `order_triggers` (383.3.d, task-40 2b) a enfin un occupant RÉEL ; le mesurer
   (c'est le parcours que `src/Plugin/Riftbound/.agent/plateau.md#ordonner-des-declenchements` attend depuis 210
   parties vides). Le Kill emprunte `Game/Action/Kill` — 428.1.a.1, `permanent_killed` crié,
   Deathknell du permanent tué qui part (808), un token tué qui cesse d'exister (186.1, déjà dans
   `ZoneTransfer`).
3. **L'ÉMETTEUR `beginning_phase_started` naît AVEC** (la règle « un cri arrive avec ce qui
   l'écoute »), crié par la tâche `BeginningEffects` pour le joueur du tour (315.2.a.1) — donc
   cette tâche cesse d'être vide, et le paragraphe de `.agent/moteur.md` sur les deux tâches vides
   du tour (315.2.a.1 / 317.1.a) se réécrit pour la PREMIÈRE. Conséquence à MESURER : les 16
   écoutantes du corpus cessent d'être inertes — déménagement `UnemittedEvent → GameEvent`
   (16 → 17 émetteurs), `unemitted_event: beginning_phase_started` 9 → 0, et chacune entre OU
   retourne au refus sous son motif suivant. `EventProducer` `#vacuite` : la 317.1.a reste vide
   et sans émetteur (c'est la task-60), le dire.
4. **CINQUIÈME famille de `GrantableKeyword`**, type-séparée comme les quatre autres (⚖️ n°1 de la
   task-28) : redondante (816.2 → `amount` 0, `ActiveEffect` `#coherence`), jamais sommée, jamais
   lue par le résolveur de Might. Nom à choisir d'après sa NATURE (816.1 : *Triggered Ability
   keyword*) — pas d'après son effet. `GrantableKeywords::from()` l'accepte, donc
   `grant_keyword:temporary` compile (couche Ability, `duration: permanent` — le premier accord
   permanent de ce moteur : vérifier que `EffectDuration::permanent` survit au 317.2.c et tombe
   à la 124.1, ce que `EffectDuration` documente déjà).
5. **Le SPRITE entre** : `CreatedToken` lit `grantedKeywordIds` (la task-55 l'avait laissé non
   lu et REFUSÉ par son nom — le refus tombe parce qu'un lecteur existe, jamais parce qu'on
   l'ignore) et le token créé porte un `ActiveEffect` permanent `grant_keyword: temporary` dès sa
   création (ou la forme que le résolveur lit — UNE seule, pas une propriété de plus sur
   `CardInstance`). Un `grantedKeywordIds` qui nomme un mot-clef qu'aucune famille ne connaît
   reste refusé par son nom (`create_token:granted_keyword:{mot}`).
6. **Schéma** : `activeEffects[].keyword` peut porter `temporary` là où un 1.28 ne le pouvait
   pas → **montée de version** (précédent 1.20, Ganking : « une valeur de plus dans un champ
   existant est une montée comme une autre »). Justifier dans le docblock de `SCHEMA_VERSION` et
   dans `.agent/database.md`, avec la lecture exacte d'un payload ancien (« aucun Temporary
   accordé — rien ne pouvait en poser un »).
7. **Refus par leur nom** : `[Temporary]` sur un non-permanent (816.1.a — un sort qui
   l'imprimerait, zéro occupant attendu : mesurer, refuser par son nom si un existe), une
   `reference` non nulle et non `role: self` sur un `grant_keyword:self` (task-53/56).

### Mesures de fin

Coverage avant/après avec DEUX sommes closes : les **11** de `temporary` (entrantes + nommés +
plus profond) et les **9** de `unemitted_event: beginning_phase_started` (entrantes + retours au
refus + plus profond) — les deux au chiffre près ; `inert` (les neutralisés peuvent MONTER si une
écoutante de `beginning_phase_started` était comptée inerte, ou descendre — publier) ; les deux
listes de corpus ; `GameEvent` 16 → 17. `game:measure` Lux/Garen graine par graine (avant par
WIP-commit, jamais `git stash` nu) + une paire choisie sur ce que le deck JOUE — balayer les 36
listes contre les 7 + 8 + les porteuses de Sprite AVANT ; publier le nombre de Kill par Temporary
et le nombre de lots `order_triggers` (zéro se publie). `make test`/`test-suites-check`/`stan`
(baseline inchangée)/`cs`/`rules-index` + `rules-check`/**`db-e2e`** (un permanent qui meurt à
un Beginning Phase déplace une partie — re-dériver si un plateau pré-monté diverge, précédent
task-56). Documentation : dossier (« livrée », écarts), **`.agent/mesures.md`** (`#duree-cpu-57`,
`#temporary-remesure`) + renvoi dans `.agent/moteur.md`, le paragraphe des tâches vides du tour,
`.agent/database.md` (la version), bloc `effects:coverage` du `CLAUDE.md` racine, vocabulaire.

## Hors périmètre — nommé

`cleanup_started`, `unit_readied`, `main_phase_started`, `showdown_started`, `combat_opened`
(task-60 — cette task n'émet QUE `beginning_phase_started`, parce que c'est celui que `[Temporary]`
écoute) ; le `[Temporary]` que la 816.3 laisse « *referenced by other Game Effects* » (un
`conditional` ou un filtre `hasKeyword: temporary` — mesurer, refuser par son nom) ; l'ordre
HUMAIN d'un lot de Temporary côté navigateur (le geste existe depuis la task-40, zéro JS attendu —
vérifier que rien de servi ne change de forme) ; `[Flow]`, `[Repeat]`, `replacement`, `choose`
(plan 5 et réserve) ; tout JS/CSS.

---

## LIVRÉE — 2026-09-03

**Coverage 29 / 177 / 974 → 31 / 180 / 969**, `inert` **SEPT INCHANGÉ**, listes de corpus
**91 / 100 → 92 / 101** (écart 9), `GameEvent` **16 → 17**, schéma **1.28 → 1.29**.
Les deux sommes se referment au chiffre près : **11 = 4 + 0 + 7** et **9 = 1 + 0 + 8**.
`make test` **2 291 → 2 303** verts, suites 2 303 = 1 483 + 218 + 499 + 103, PHPStan propre
(baseline **inchangée**), `cs` propre, `rules-check` vert, `db-e2e` reconstruite et les **huit**
plateaux pré-montés remontés. Détail : `.agent/mesures.md#temporary-remesure` et `#duree-cpu-57`.

### Écarts au cadrage — nommés

1. **`inert` ne bouge pas, et le cadrage prévoyait qu'il PUISSE monter ou descendre.** Les neuf
   écoutantes de `beginning_phase_started` n'étaient pas comptées inertes mais refusées sous
   `unemitted_event`, donc leur cri les fait **entrer** au lieu de les **rendre**. C'est le premier
   émetteur du dossier dont aucune carte ne retourne au refus.

2. **Le schéma monte pour une raison que le cadrage n'avait pas nommée.** Il annonçait un
   élargissement du vocabulaire d'`activeEffects[].keyword` (précédent 1.20) — c'est vrai, et
   **insuffisant** : une capacité que la 816.1.b **synthétise** n'est dans aucune des deux listes de
   l'artefact, donc `ChainItem` et `PendingTrigger` ont eu besoin d'un champ neuf
   (`sourceKeyword`) et `abilityIndex` a dû devenir **nullable**. Un troisième `AbilitySection`
   aurait été le geste évident et il est faux.

3. **Le premier occupant de « `Kill` peut nommer sa source » est LE RÈGLEMENT** (816.1.b) et non un
   nœud du corpus : les dix `kill:determiner:self` que la task-56 a mesurés butent tous plus tôt.

4. **Un numéro de règle a été inventé puis corrigé** : la première rédaction citait `183.1` pour les
   mots-clefs d'un token. Il n'existe pas — la règle est la **184.3** (« *The effect may grant
   temporary abilities or modifications to the token* »). Détecté par le recensement de citations
   (`docs/rules-citations.md`, les « numéros inexistants »), corrigé dans quatre fichiers, le
   recensement rendant **97** avant comme après.

5. **`order_triggers` n'a toujours PAS d'occupant en partie CPU**, là où le cadrage espérait « son
   premier occupant RÉEL ». Il en a un sur le chemin **HTTP** (`GameSessionTemporaryTest` monte deux
   Temporary d'un même siège et constate l'attente), et zéro en partie — voir le point suivant.

6. **Le nombre de Kill par Temporary en partie CPU est ZÉRO, avec sa cause mesurée** : le Sprite
   naît à la Base, `first_play_then_first_move` le mène à un Battlefield le tour même, et le Combat
   le tue avant sa Beginning Phase (22 des 34 sessions le montrent mort avec une désignation de
   Combat et `damage: 4` sur Might 3 ; 33 sur 34 disparaissent en phase Main).
   `.agent/mesures.md#le-sprite-meurt-avant-son-tour`.

### Deux défauts plus vieux que la task, tombés avec elle

- **`ChainItem::awaitsItsController()` lisait `sourceAbilityIndex === null`** pour distinguer une
  carte d'une capacité, là où `RiftboundChainView` `#source` dit depuis la task-19 que le
  discriminant est `kind`. Une capacité synthétisée (qui n'a pas de rang) était donc lue comme une
  **carte** et **gelait la partie** sous une attente `pay` à `detail: null` ;
- **`EffectExecutor::kill()` passait par `onBoard()`**, qui ignore `onSource` : la résolution
  rendait `steps: ["kill"]` et **rien ne mourait**. Latent depuis la task-56, inatteignable tant
  que `Kill` n'avait pas le droit de nommer sa source.

### Ce qui n'a pas pu être vérifié depuis un worktree

`make js-e2e` : un worktree frais ne porte que les fichiers suivis, donc il lui manque les 611 Mo
de `public/images/game/*/cards/`. Le contrôle qui le remplace est celui du bloc `js-test` du
`CLAUDE.md` racine, et **aucune ligne de JS/CSS n'a été écrite** — le geste d'ordre existe depuis
la task-40 et rien de servi ne change de forme.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="temporary-remesure"></a>
#### Ce que `[Temporary]` (816) a déplacé — remesuré le 2026-09-03 (task-57)

**`riftbound:effects:coverage` rend 29 / 177 / 974 → 31 / 180 / 969**, `inert` **SEPT INCHANGÉ**
(`unit_stunned` ×6, `card_seen_while_looking` ×1), listes de corpus **91 / 100 → 92 / 101**
(l'ÉCART reste **9**, pour la dix-septième mesure). `GameEvent` passe de **16 à 17** émetteurs et
`UnemittedEvent` perd `beginning_phase_started`.

**LES DEUX SOMMES SE REFERMENT AU CHIFFRE PRÈS**, et c'est ce que le cadrage demandait :

| Somme | Total | Entrantes | Refusées PAR LEUR NOM | Refusées PLUS PROFOND |
|---|---|---|---|---|
| le mot-clef (`temporary` 9 + `grant_keyword:temporary` 2) | **11** | **4** | 0 | **7** |
| l'événement (`unemitted_event: beginning_phase_started`) | **9** | **1** | 0 | **8** |

Les quatre entrantes du mot-clef : `ogn-180-298` (Fading Memories) et `unl-070-219` (Turn to Dust)
**jouables**, `ogn-274-298` (Sprite) et `unl-t07` **exécutables** — les deux dernières sont des
cartes TOKEN, donc aucune main ne les tient. Sur les sept refusées plus profond, **six** changent
de catégorie et **une** — `sfd-104-221` — tombe sous `unsupported_keyword: grant_keyword:deflect`,
c'est-à-dire un AUTRE mot-clef de son propre texte : le mouvement de Ganking, d'Ambush,
d'Accelerate, de Deflect et de Tank pour la **sixième** fois.

L'entrante de l'événement est `unl-084-219` (Sprite Queen), **exécutable**.

**AUCUNE CARTE NE RETOURNE AU REFUS**, ce qui distingue cet émetteur des cinq précédents : les
neuf écoutantes de `beginning_phase_started` n'étaient pas comptées **inertes** — elles étaient
refusées sous `unemitted_event`, donc leur cri les fait ENTRER au lieu de les rendre. C'est
pourquoi `inert` ne bouge pas d'un cran, là où `became_mighty` (task-25) et `returned` (task-53)
faisaient remonter la troisième colonne.

**LE MOT-CLEF EST LA CINQUIÈME FAMILLE DE `GrantableKeyword`**, après Might (807/814), Move (810),
Play (822) et Assignment (815) — et la première nommée par sa **NATURE** plutôt que par ce qu'elle
modifie : la 816.1 en fait un *Triggered Ability keyword*, donc il ne modifie **rien** et fait
PARTIR une capacité (383). Les trois lecteurs du registre l'ont reçue **sans qu'aucun ne bouge
d'une ligne**, pour la seconde fois consécutive après `AssignmentKeyword`.

**LA CAPACITÉ EST SYNTHÉTISÉE PAR LE MOTEUR ET N'EST DANS AUCUN ARTEFACT** (816.1.b), et c'est ce
qui a coûté le champ de schéma : sur les 15 porteuses, **7 impriment** le mot-clef (dont deux
tokens) et **8 l'accordent** par un `grant_keyword` en couche Ability — un Temporary accordé, ou
porté par un token, n'a **aucune** capacité à lire. `ChainItem::$sourceKeyword` et
`PendingTrigger::$keyword` portent donc « c'est le MOT-CLEF qui écrit cette capacité », et
`abilityIndex` devient nullable : il n'y a **aucune liste** où compter un rang. Un troisième
`AbilitySection` aurait été le geste évident et il est FAUX — l'artefact n'en porte que deux.

<a id="duree-cpu-57"></a>
#### La remesure CPU contre CPU — 2026-09-03 (task-57)

**LA PAIRE DE RÉFÉRENCE NE BOUGE PAS D'UN CHIFFRE**, graine par graine :

| `Lux Proving Grounds` / `Garen Proving Grounds`, 30 graines | demi-tours | victoires | pas | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant (`main` `e67d6b8`) | 17 / 34 / 23,5 / σ 4,5 | 21 – 9 | 12 378 | 506 | 2 433 | 55 | 349 |
| après | 17 / 34 / 23,5 / σ 4,5 | 21 – 9 | 12 378 | 506 | 2 433 | 55 | 349 |

Le motif est **structurel et non chanceux** : aucune des deux listes ne porte une des 15 porteuses
du mot-clef ni un créateur de Sprite, donc rien de cette task ne peut y partir. C'est le cas de
`Fae Dragon`, de `combat_won`, de `Captain Farron` et d'`Icevale Archer` pour la **sixième** fois.

**LA SECONDE PAIRE A DONC ÉTÉ CHOISIE SUR CE QUE LE DECK JOUE**, en balayant les 36 listes contre
les porteuses : `Jayce Aurora Blue 1` (3 × Turn to Dust, 1 × Sprite Queen, 2 × Sprite Burst) contre
`Garen Proving Grounds`.

| 30 graines | demi-tours | victoires | pas | cartes | taps | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 22 / 18,5 / σ 1,3 | 0 – 30 | 6 515 | 143 | 652 | **0** |
| après | 17 / 23 / 18,7 / σ 1,6 | **1 – 29** | 6 839 | 154 | 734 | **11** (`create_object` 10, `deal_damage` 1) |

**Trois graines sur trente diffèrent** (3, 11, 18), et le siège 0 gagne sa **première** partie de
cette paire. Les résolutions passent de **zéro à onze** : c'est la première fois que ce deck
exécute quoi que ce soit.

<a id="le-sprite-meurt-avant-son-tour"></a>
**⚠️ ET LE NOMBRE DE KILL PAR TEMPORARY EST ZÉRO — la cause est MESURÉE et non supposée.** Le
cadrage demandait de le publier, zéro compris ; le publier sans son motif aurait laissé croire à un
émetteur muet, ce qu'il n'est pas.

Trois sondes, dans l'ordre où elles ont été faites :

- **`Jayce` / `Garen`, 30 graines** : `create_object` 10, **aucune** ligne `kill` ;
- **`Jayce` / `Lux`, 60 graines** : `create_object` 24 et `kill` **74** — et ces 74 ne sont PAS des
  Temporary : la paire de référence porte **déjà `kill` 50 AVANT** la task, donc ce sont les sorts
  de Lux. Une colonne qui monte n'est pas une colonne qu'on a fait monter ;
- **la base de mesure, interrogée directement** : **34** sessions portent un Sprite
  (`t0:ogn-274-298`, la carte qui IMPRIME le mot-clef). Sur le dernier instantané où le token
  existe encore, **22 sur 34** portent une désignation de Combat **et** des dégâts (`damage: 4` sur
  `lastObservedMight: 3`), et **33 sur 34** disparaissent en phase **MAIN** — jamais à une
  Beginning Phase.

Le Sprite naît à la Base, `first_play_then_first_move` le mène à un Battlefield **le tour même**,
et le Combat le tue par la 323.5 (dégâts létaux) avant que la Beginning Phase de son contrôleur
n'arrive. **Ce qui borne cette mesure est la POLITIQUE CPU et non le corpus**, pour la neuvième
fois du dossier — et c'est le pendant exact de `#never-activates` : un aveu nommé déplace un
chiffre qu'aucune règle ne déplace.

**LES LOTS `order_triggers` VALENT ZÉRO EUX AUSSI**, et pour la même raison : deux Temporary d'un
même siège au même Beginning Phase demandent deux tokens **vivants** en même temps, ce que la
phrase ci-dessus rend impossible. Le producteur RÉEL que le cadrage espérait n'est donc pas
atteint par une partie CPU — il l'est par le chemin HTTP, où `GameSessionTemporaryTest` monte deux
Temporary d'un même siège et constate l'attente.

**Ce que ça ne dit PAS**, et c'est la phrase des trente remesures précédentes : rien ici ne juge une
politique. Ce qui est mesuré est le nombre de cartes jouables et ce qu'un `[Temporary]` tue — jamais
qu'il soit bon de créer un Sprite.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La 315.2.a.1 cesse d'être vide — déménagé de `.agent/moteur.md`

- [x] **315.2.a.1 — ÉCRITE (task-57, 2026-09-03), et il n'en reste qu'UNE des deux.** La tâche
      `BeginningEffects` cesse d'être vide : elle **émet** `beginning_phase_started`, que la 816.1.c
      fait la Trigger Condition de `[Temporary]` — donc un game effect a bel et bien lieu là. C'est
      le **quinzième** émetteur de `GameEvent` (16 → 17 avec lui) et le **premier qui ne nomme aucun
      objet** : une phase n'est pas un Game Object, donc son `sourceInstanceId` est `null` et les
      neuf écoutantes du corpus portent toutes `subject.object: any`.

      **Ses NEUF écoutantes cessent d'être refusées sans qu'AUCUNE ne revienne au refus**, ce qui
      distingue cet émetteur des cinq précédents : elles n'étaient pas comptées **inertes** mais
      refusées sous `unemitted_event`, donc le cri les fait ENTRER (une exécutable) ou les laisse
      tomber PLUS PROFOND (huit) — `inert` reste à **SEPT** au chiffre près, là où `became_mighty`
      (task-25) et `returned` (task-53) faisaient remonter la troisième colonne.
      Détail : `.agent/mesures.md#temporary-remesure`.
