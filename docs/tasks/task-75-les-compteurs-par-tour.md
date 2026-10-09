# Task 75 — les COMPTEURS PAR TOUR (383.1.b) : « *the first time … each turn* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, TROISIÈME task du plan 8 (après la 74) — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec recommandation,
un troisième tranché par la règle.** Zéro JS/CSS.

**⚖️ CONFIRMÉS par Raulnet le 2026-09-05 (les recommandations, option A partout où une option est nommée).** Ordre du plan 8 validé : 73 → 74 → 75 → 76, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

La task-71 a enregistré la famille **B** du sujet d'un déclenchement — « *un ORDINAL / une
fréquence* » — et l'a refusée par son nom : « *un compteur par tour, que rien ne porte* »
(`unsupported_trigger_restriction: ordinal`, **une task à part, cadrée sur ces chiffres**). Les
voici.

**Mesuré sur les artefacts (2.156, `50252c0f`)** — trois formes grammaticales pour un même fait de
plateau, **16 cartes** (variantes `a`/`star` exclues) :

| forme dans l'AST | cartes | exemples |
|---|---|---|
| `trigger.filters[]: {kind: ordinal_occurrence, ordinal: N, scope: this_turn}` | **11** | `Wraith of Echoes` (« *the first time a friendly unit dies each turn, draw 1* »), `Miss Fortune, Captain` (« *the first time I move each turn* »), `Yasuo, Windrider` ×2 (« *the third time I move in a turn, you score 1 point* »), `Lucian, Merciless` (« *the first time I conquer each turn, ready me* »), `Draven, Audacious` (« *the first time I win a combat each turn* »), `Blade Twirler`, `Star Spring`, `Shard of Undoing` (« *during your Beginning Phase* » en plus) |
| `trigger.subject.restrictions[]: {kind: ordinal, n, scope: turn}` (task-71) | **4** | `Darius, Trifarian` (« *your second card in a turn* »), `Astral Heron` (« *your first card each turn* »), `Frigid Jewel` (« *draw your second card each turn* »), `The Dreaming Tree` (« *chooses … for the first time each turn* ») |
| `static.condition: {kind: ordinal_occurrence, ordinal: 2}` | **1** | `Kayn, Unleashed` (« *If I have moved twice this turn, I don't take damage* ») |
| `cost_modifier.appliesToOrdinal` | **2** | `Ornn's Forge`, `Piltovan Forge` (« *the first friendly … played each turn costs 1 less* ») |

**Ce que ces seize demandent est UN fait** : combien de fois **tel événement** s'est produit **ce
tour**, pour **tel siège** ou **tel objet**, **avant celui-ci**. Rien sur le plateau ne le porte :
`Boardgame::$scoredThisTurn` (`:866`, 470) est le seul registre de tour, et il ne compte qu'un
Battlefield scoré.

```
383.1.   Triggered Abilities can usually be recognized by … the phrase "the [Nth] time" followed by
         a game action or event. Examples: … "The first time I move each turn, you may ready
         something else that's exhausted."
383.1.b. If an ability triggers "the [Nth] time" something happens and that trigger condition is
         met multiple times simultaneously, the ability's controller picks one of those instances
         to serve as the trigger condition. The ability triggers only once, due to the chosen
         condition. Example: Wraith of Echoes … Two other friendly units die simultaneously …
383.3.e. Some Triggered Abilities will trigger "once each turn," or "N times each turn."
383.3.e.1. Such a Triggered Ability will only be performed the specified number of times each
         turn. If its trigger condition would be fulfilled and it has already been performed that
         many times, it does not trigger.
371.     Some Replacement Effects will begin with "once each turn," or "N times each turn."
```

**Deux compteurs et non un, et il ne faut pas les confondre** : la 383.1.b compte les
**événements** (« *the Nth time X happens* » — ce que cette task écrit), la 383.3.e compte les
**exécutions d'une capacité** (« *once each turn, when …* » — un compteur par capacité, hors
périmètre, nommé). La 371 est la même chose pour un Replacement (31 cartes refusées en bloc,
hors périmètre).

## Mesure d'entrée (à rejouer)

Coverage 42/225/913 ; les seize cartes ci-dessus **avec le motif qui les refuse AUJOURD'HUI** —
il n'est pas `ordinal` pour la plupart : `unsupported_trigger: filters` (33, dont les onze
`ordinal_occurrence` de la première ligne), `unsupported_trigger_restriction: ordinal` (**2** sur
les 4 : les deux autres tombent avant, sur un autre motif — dire lequel), `unemitted_event: draw`
(1 — `Frigid Jewel`), `unemitted_event: chosen` (10, dont `The Dreaming Tree`),
`static:cost_modifier:*` pour les deux Forges. **La somme close de cette task est « 16 = entrées +
motifs suivants »**, et l'entrée dépend d'un événement **émis** : `move_completed`, `conquered`,
`combat_won`, `permanent_killed`, `card_played` existent (`GameEvent`, 26 cas) ; `draw` et `chosen`
n'existent pas.

`game:measure` Lux/Garen 30 parties (référence) ; **une paire qui porte `Wraith of Echoes` ou
`Miss Fortune, Captain`** (à trouver dans `Resources/Decks/*.txt`) — c'est la paire de la
tranche 3.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Boardgame.php:866` `$scoredThisTurn`, `:1285-1294` ses deux lecteurs,
  `:1765` **sa remise à zéro** (le point du tour où un registre par tour se vide — le même pour
  celui-ci), `:2175` / `:2232` sa sérialisation ; `:572` `SCHEMA_VERSION = '1.33'` ;
- `src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php:83` — `event`, `seatIndex`,
  `sourceInstanceId`, `participantInstanceIds` : la charge utile d'un fait, **celle qu'un compteur
  doit indexer** ; `GameEvent.php` — 26 événements ; `RiftboundTriggerDetector::detect()` — le
  lecteur des `filters` d'un déclenchement, qui LÈVE aujourd'hui sur ce qu'il ne lit pas ;
- `src/Plugin/Riftbound/Game/Trigger/` — `TriggerNode.subject.restrictions[]` (task-71, T2) et le
  refus par famille `EffectCompilationRefusal::UnsupportedTriggerRestriction` (`:207`) `#par-famille`
  — la ligne `ordinal` dit déjà « *un compteur par tour* » ;
- `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php:157-161` — `appliesToOrdinal`
  refusé par son nom ; `:393-400` les prédicats nommés qu'un coût sait lire, et la note sur
  `has_played_card_this_turn` (« *un compteur de tour ET une portée* ») ;
- `src/Plugin/Riftbound/Game/Effect/Condition/BoardPredicate.php` — `isSatisfiedBy(Boardgame,
  seatIndex, ?subject)` : la forme d'une condition de plateau (Kayn) ;
- `.agent/database.md` § « Le contrat de Riftbound est versionné » — « *on ne stocke que ce que rien
  ne redérive* » : **un compte d'événements passés n'est redérivable de rien** (un snapshot ne porte
  pas les événements, §12.12 interdit `events[]`), donc il se **stocke** ;
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#un-lot-nest-pas-un-pas` — `pendingTriggers` (schéma 1.24), le précédent d'un
  champ de plateau ajouté parce qu'un **instant** n'était porté nulle part.

## Spécification — trois tranches, un commit chacune

### T1 — le REGISTRE du tour, stocké, vidé, servi à personne

1. **⚖️ n°1 — la FORME : un journal des événements du tour, ou des compteurs nommés.**
   **Option A (recommandée)** : `Boardgame::$turnLedger` — la liste des `EmittedEvent` du tour
   courant (événement, siège, source, participants), **appendue par le seul émetteur** (là où
   `GameEvent` est crié, un site et un seul) et **vidée** où `scoredThisTurn` l'est (`:1765`,
   315). Un compte est alors une **question** posée au registre (« combien de `move_completed`
   dont la source est cette instance, avant celui-ci ? ») et jamais un champ — donc un lecteur de
   plus ne touche pas au schéma. **Option B** : des compteurs clefés `{event, seat|instance}`
   incrémentés à l'émission — plus petits, mais chaque nouvelle question (« *par siège* », « *par
   objet* », « *pendant la Beginning Phase* ») ajoute une clef et une écriture. **Le coût de A est
   la taille du snapshot** : la mesurer (octets par snapshot avant/après sur Lux/Garen, ~420 pas)
   et publier ; si elle double, B est la réponse et le dossier le dit.
   Schéma **1.34 ou suivant** (« *un payload précédent signifie : aucun événement ce tour* » — exact,
   puisque rien ne comptait), ADR.
2. **Tranché par la règle — QUAND un événement compte** : il entre au registre **à l'émission**, et
   « *the Nth time* » se lit **avant** que le détecteur ne place le déclenchement (383.1 : le compte
   est celui de la condition, pas de l'exécution). Un événement compte pour le siège de
   `seatIndex` **et** pour chaque instance de `sourceInstanceId` / `participantInstanceIds` — les
   deux portées que les seize cartes emploient (« *your second card* », « *the first time **I** move* »).
3. **Rien n'est servi** : `projection` ne porte pas le registre (aucun pixel ne le lit, et §12.12
   interdit un flux d'événements à côté des snapshots). `state` le porte parce que le snapshot est
   complet par contrat.

### T2 — les LECTEURS : le déclenchement (383.1), et rien d'autre en silence

4. **`trigger.filters[]: ordinal_occurrence`** (11 cartes) — `RiftboundTriggerDetector` compte au
   registre les événements du **même** genre et de la **même** portée que le sujet (`self` → la
   source ; `filtered`/`any` avec `reference.role: controller` → le siège) survenus ce tour, et ne
   place le déclenchement que si le compte vaut **N − 1**. `scope: this_game` (2 cartes) reste
   refusé par son nom. **`Shard of Undoing`** (« *during your Beginning Phase* ») ajoute une
   fenêtre : la famille C de la 71 est écrite, la composer ou la nommer.
5. **`subject.restrictions[]: ordinal`** (4 cartes) — la même question par le chemin de la 71 ;
   `Darius` et `Astral Heron` **entrent** si `card_played` compte pour le siège ; `Frigid Jewel`
   attend `draw` et `The Dreaming Tree` attend `chosen`, **deux événements sans émetteur** :
   ils restent sur `unemitted_event`, et **cette task n'écrit pas d'émetteur** — un `draw` crié
   réveillerait toutes les écoutantes du corpus, ce qui est une task de déclenchements et non de
   compteurs.
6. **⚖️ n°2 — la 383.1.b, les événements SIMULTANÉS.** Deux unités amies meurent au même Combat
   Damage Step ; « *the first time* » ne doit partir **qu'une fois**, et le contrôleur **choisit**
   laquelle sert de condition. **Option A (recommandée)** : le registre est rempli événement par
   événement dans l'ordre de la file, donc le second ne trouve plus « N − 1 » et le déclenchement
   part une fois — sur le **premier de la file**, un aveu nommé (`decided_by` n'a rien à porter :
   personne n'a décidé) ; **option B** : une attente `choice` de plus pour désigner l'instance —
   refusée d'avance : zéro carte du corpus fait dépendre l'EFFET de l'instance choisie
   (`Wraith of Echoes` pioche 1 quelle que soit l'unité), donc la question n'aurait pas de
   conséquence, et « *une question sans conséquence ne se pose pas* ». Un test à deux morts
   simultanées tient « une seule fois ».
7. **Coverage** : `unsupported_trigger: filters` 33 → N, `unsupported_trigger_restriction:
   ordinal` 2 → 0, la somme close des 16 carte par carte.

### T3 — le COÛT et la CONDITION, puis la mesure

8. **`cost_modifier.appliesToOrdinal`** (`Ornn's Forge`, `Piltovan Forge`) — `CostModifierShape`
   lit le registre (« *le premier Gear ami joué ce tour* » = aucun `card_played` de Gear pour ce
   siège au registre) ; le résolveur de coût relit à chaque calcul (356.4, `CostModifier` `#derive-jamais-stocke`)
   donc rien n'est stocké de plus. À écrire si le registre porte le **type** de la carte jouée
   (il porte l'instance, et le type se relit) ; sinon nommer.
9. **`Kayn`** (« *if I have moved twice this turn, I don't take damage* ») — le prédicat est dix
   lignes (`BoardPredicate` sur le registre), mais l'effet est une **prévention** (`static:
   would_instead` / `prevent_damage`, sans handler) : écrire le prédicat **seulement** s'il a un
   second occupant ; sinon nommer, la carte reste refusée sur son effet.
10. **La mesure** : Lux/Garen graine par graine (attendu : identique — les deux listes ne portent
    aucune des seize) ; la paire de la mesure d'entrée : combien de déclenchements « *first time* »
    partis par partie, et **combien retenus** par le compteur (la différence entre « part à chaque
    fois » et « part une fois par tour » — c'est le chiffre de la task) ; la taille des snapshots
    avant/après (⚖️ n°1).
11. Documentation : ce dossier ; `.agent/database.md` (schéma + ADR, la ligne du tableau) ;
    `.agent/moteur.md` (§ « Les déclenchements » : la famille B **écrite**, le tableau des sept
    familles de la 71 mis au présent — « *un compteur par tour* » devient « *le registre du tour* »,
    remplacé et jamais barré) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 16, listes de corpus, schéma **+1**, taille de snapshot
avant/après, `make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make db-e2e` (le
`state` porte une clef de plus, les scénarios lisent `projection` : identiques attendus).

## Hors périmètre — nommé

- **383.3.e — « once each turn »**, un compteur par **capacité** et non par événement (ce qu'une
  capacité a déjà **fait** ce tour) ; le même registre pourrait le porter (l'identité de la capacité
  placée) — à cadrer sur le compte des cartes qui l'écrivent ;
- **371 — les Replacement « once each turn »** (31 cartes en `replacement`) ;
- **les émetteurs `draw` et `chosen`** (`Frigid Jewel`, `The Dreaming Tree`) ;
- **`scope: this_game`** (2 cartes) — un registre de partie, pas de tour ;
- `has_played_card_this_turn` comme condition de coût (`CostModifierShape:390`) — le même
  registre, un lecteur de plus, à ouvrir avec ses occupants ;
- tout JS/CSS.

## Mesures

### T1 — la taille des snapshots (⚖️ n°1)

<a id="taille-snapshot-75"></a>
La question du ⚖️ n°1 était « *si elle double, B est la réponse* ». **Elle ne double pas.**

Protocole rejouable : `make db` (base fraîche), puis
`riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(graines 1..30), puis
`select count(*), sum(octet_length(state::text)), round(avg(octet_length(state::text))) from game_snapshots;`

| | snapshots | total | moyenne par snapshot |
|---|---|---|---|
| avant (schéma 1.34) | 12 675 | 403 005 225 o | **31 795 o** |
| après (schéma 1.35) | 12 675 | 414 098 127 o | **32 670 o** |
| écart | 0 | +11 092 902 o | **+875 o, soit +2,75 %** |

Le maximum observé après est de 36 071 octets. Le motif du faible écart est structurel : un tour
porte quelques dizaines de faits à quatre champs, là où un snapshot porte deux decks, deux mains et
deux Boards.

**La partie elle-même ne bouge pas d'un pas**, ce qui est la seconde moitié de la mesure : 24-6,
**12 645 pas**, 539 cartes jouées, 2 502 taps, 57 choix de cible, 351 résolutions, et la ligne
« par graine » identique **graine par graine** avant et après — le registre est écrit et n'est encore
lu par personne.

### T2 — la couverture, et la somme close des seize

<a id="couverture-75"></a>

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| entrée | 46 | 228 | 906 |
| après T2 | 46 | **234** | **900** |

**Six artefacts de plus, trois cartes**, toutes de la forme `object: self` / `scope: this_turn` :
`Yasuo, Windrider` (ogn-205-298 + variante), `Lucian, Merciless` (sfd-113-221 + variante) et
`Yasuo, Windrider` de Spirit Forged (sfd-235-221 + variante étoile). Elles entrent en
**« exécutables sans effet »** et non en « jouables avec effet » : ce sont des unités, donc le
verdict porte sur la carte jouée et pas sur la capacité qui écoute.

`unsupported_trigger` : **92 → 83**, et la ligne `filters` (33) s'est **éclatée par genre** —
`filters:matches_filter` ×17, `filters:ordinal_occurrence:scope:this_game` ×2,
`filters:ordinal_occurrence:phase:beginning` ×1, `filters:unnamed` pour le reste.
`unsupported_trigger_restriction: ordinal` : **2 → 0**.

**La somme close des seize cartes** (18 artefacts hors variantes `a`/`star`, `Kayn` ayant deux
tirages et `Astral Heron` portant les deux clefs), avec le motif que chacune porte **aujourd'hui** :

| Carte | Forme | Après T2 |
|---|---|---|
| `Yasuo, Windrider` (ogn-205-298) | `filters` ordinal 3, `self` | **entrée** |
| `Lucian, Merciless` (sfd-113-221) | `filters` ordinal 1, `self` | **entrée** |
| `Yasuo, Windrider` (sfd-235-221) | `filters` ordinal 3, `self` | **entrée** |
| `Miss Fortune, Captain` (ogn-162-298) | `filters` ordinal 1, `self` | le déclenchement compile ; `unsupported_node: optional:ready` |
| `Draven, Audacious` (sfd-148-221) | `filters` ordinal 1, `self` | idem ; `targeting_effect: choose:filter:no_type` |
| `Blade Twirler` (ven-002-166) | `filters` ordinal 1, `self` | idem ; `targeting_effect: choose:filter:no_type` |
| `Obelisk of Power` (ogn-284-298) | `filters` ordinal 1, **`this_game`** | `unsupported_trigger: filters:ordinal_occurrence:scope:this_game` |
| `The Arena's Greatest` (ogn-290-298) | idem | idem |
| `Shard of Undoing` (unl-174-219) | `filters` ordinal 1 + **`phase: beginning`** | `unsupported_trigger: filters:ordinal_occurrence:phase:beginning` |
| `Star Spring` (unl-215-219) | `filters` ordinal 1 **+ `matches_filter`** | `unsupported_trigger: filters:matches_filter` (task-80) |
| `Wraith of Echoes` (ogn-118-298) | `filters` ordinal 1, sujet filtré | `unsupported_trigger: role:none` — sa `reference` est un filtre et non un rôle |
| `Darius, Trifarian` (ogn-027-298) | `restrictions` ordinal 2 | `unsupported_trigger: determiner:each` |
| `Astral Heron` (ven-044-166) | les DEUX clefs, ordinal 1 | idem — `determiner:each` |
| `Frigid Jewel` (unl-074-219) | `restrictions` ordinal 2 | `unemitted_event: draw` — **aucun émetteur écrit ici** |
| `The Dreaming Tree` (ogn-292-298) | `restrictions` ordinal 1 | `unemitted_event: chosen` — idem |
| `Kayn, Unleashed` (ogn-189-298) | `static.condition` | `unsupported_ability: static:condition:ordinal_occurrence` (T3) |
| `Ornn's Forge` (sfd-213-221) | `cost_modifier.appliesToOrdinal` | `unsupported_ability: static:cost_modifier:condition:existence` (T3) |
| `Piltovan Forge` (ven-161-166) | idem | idem |

**Trois écarts au cadrage, tous mesurés** :

- **`Darius` et `Astral Heron` n'entrent PAS**, là où le cadrage écrivait « *entrent si `card_played`
  compte pour le siège* ». Leur sujet porte `determiner: each`, que ce moteur ne lit pas et que la
  task-75 ne touche pas — le rang était le **second** obstacle, pas le premier ;
- **`Wraith of Echoes` non plus**, et pour une raison de la même nature : sa `reference` est un
  filtre et non un rôle (`role:none`, 21 cartes). C'est pourtant la carte que la 383.1.b cite en
  exemple, donc la 383.1.b est écrite et **éprouvée en unitaire** plutôt que sur elle ;
- **un rang sur un sujet FILTRÉ est refusé par son nom** (`ordinal:filtered_subject`), et ce garde a
  **zéro occupant** : le registre porte des faits et non les objets tels qu'ils étaient, donc
  compter « la première unité amie morte ce tour » demanderait de redécrire une carte déjà au
  Trash. Le refus est posé **après** `filter()`, pour ne pas déplacer un motif plus profond.

### T3 — le coût, la condition, et la mesure en partie

<a id="deux-lecteurs-sans-occupant"></a>
**Les deux autres lecteurs du même registre sont NOMMÉS et NON ÉCRITS, chacun sur une mesure** :

- **`cost_modifier.appliesToOrdinal`** (`Ornn's Forge` sfd-213-221, `Piltovan Forge` ven-161-166) —
  le compte existe, et `CostResolver` relit tout à chaque calcul (356.4, `CostModifier`
  `#derive-jamais-stocke`), donc rien ne serait stocké de plus. **Ce qui manque est un occupant** :
  les deux cartes sont refusées **plus haut**, sur la condition de leur passive
  (`static:cost_modifier:condition:existence`, 3 cartes). Écrire ce lecteur n'ouvrirait personne.
  `CostModifierShape` `#ordinal-sans-occupant` ;
- **`static.condition: ordinal_occurrence`** (`Kayn, Unleashed`, ogn-189, **une** carte en deux
  tirages) — le prédicat serait dix lignes de `BoardPredicate` sur le registre. Ce qui la retient
  est son EFFET, une prévention de dégâts (`restrict_permission: take_damage`) **sans handler** :
  le prédicat rendrait la carte lisible sans la rendre jouable. Le cadrage demandait « *à écrire
  seulement s'il a un second occupant* » — il n'en a pas. `PassiveAbility`
  `#ordinal-nest-pas-le-frein`.

<a id="cpu-75"></a>
### La mesure CPU contre CPU

**Paire de référence — `Lux Proving Grounds / Garen Proving Grounds`, 30 parties, graines 1..30 :
IDENTIQUE graine par graine**, avant et après les trois tranches. 24-6, 12 645 pas, 539 cartes
jouées, 2 502 taps, 57 choix de cible, 351 résolutions, la même ligne « par graine ». Aucune des
deux listes ne porte l'une des seize.

**Paire qui porte une entrante — `Fiora Champion Deck / Viktor Champion Deck`**, 30 parties,
graines 1..30. `Fiora Champion Deck` joue **2 × `Lucian, Merciless`** (« *the first time I conquer
each turn, ready me* »), l'une des trois cartes que la T2 fait entrer.

| | valeur |
|---|---|
| issue | 19-11, 30/30 terminées, 11 233 pas |
| résolutions | 505 (`attach` 409, `predict` 23, `modifier:might` 22, **`ready` 21**, `draw` 17, `kill` 13) |
| **déclenchements « *first time* » consultés** | **21** sur 30 parties |
| **partis** | **21** |
| **retenus par le compteur** | **0** |

Les 21 `ready` de la ligne d'effets **sont** ces 21 déclenchements : la sonde jetable posée sur
`atTheRightOccurrence()` rend `FIRE 1 vu=0` vingt et une fois et `HELD` **jamais**. Le second
passage, compteur **neutralisé**, rend la partie **identique au caractère près** — mêmes 505
résolutions, mêmes 21 `ready`, même 19-11.

**Ce que ce zéro dit, et ce qu'il ne dit pas** : aucun siège de cette paire ne conquiert **deux
fois dans le même tour** avec Lucian au Board, donc le compteur n'a jamais eu à retenir quoi que ce
soit — il ne s'agit **pas** d'un lecteur qui ne serait pas branché, la sonde le montrant consulté
21 fois. La 383.1.b et le rang 3 (« *the third time I move* ») restent donc éprouvés en **unitaire**
seulement, et pour une raison mesurée : **aucune liste du corpus ne porte `Yasuo, Windrider`**, ni
`ogn-205-298` ni `sfd-235-221`, les deux seules cartes à rang supérieur à 1 qui compilent.

