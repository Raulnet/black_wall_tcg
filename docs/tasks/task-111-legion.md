# Task 111 — `[Legion]` (812) : la SECONDE capacité dépendante du corpus, lue au registre du tour

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 16 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-14
(options A, les recommandations — « on suit les recommandations en A et on peut les enchaîner »).** Zéro JS/CSS, **aucun schéma de partie** : ce que la 812.1.c demande de savoir
— « *une carte différente a-t-elle été Finalized par ce joueur ce tour-ci* » — est un fait que le
registre du tour porte depuis le schéma 1.35 (`Boardgame::turnLedger()`), et une capacité
dépendante se RELIT à chaque question, jamais stockée (`LevelAbility`, 824, task-64).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `3cc7b4ce`, 2026-09-14)

`unsupported_ability:static:triggered` — **8 cartes, toutes à obstacle unique**, et les huit sont
des `[Legion]` dont le texte dépendant est une capacité DÉCLENCHÉE « *When you play me* » :

| Carte | Le texte dépendant |
|---|---|
| `Dangerous Duo` (ogn-016-298) | give a unit +2 [M] this turn |
| `Darius, Executioner` (ogn-243-298, -a, sfd-236-221, -star) | ready me — **plus une passive à part** (« *Other friendly units have +1 [M] here* ») |
| `Scrapyard Champion` (ogn-020-298) | discard 2, then draw 2 |
| `Trifarian Gloryseeker` (ogn-217-298) | buff me |
| `Vanguard Captain` (ogn-218-298) | play two 1 [M] Recruit unit tokens here |

Les quatre effets dépendants sont **tous écrits** (modify, ready, discard/draw, buff, create_token —
tasks 19, 41, 96) : ce qui manque est la lecture du mot-clef, pas un handler.

```
812.1.    Legion is a Dependent Keyword.
812.1.b.1 Legion is functionally short for "If you have played another card this turn, this card
          gains [Text]."
812.1.c   As long as a card different than the one with the Legion ability has been Finalized by
          you on the same turn then the Dependent Ability is Active on the card with Legion.
812.2     All instances of Legion on cards a player controls are satisfied by that player playing a
          single card.
812.3     Legion, and whether or not a card has Legion, is a characteristic of the card and may be
          checked or referenced by other Game Effects.
```

**La grammaire l'écrit déjà comme une capacité dépendante** (`Ast/Grammar/KeywordAbilityResolver.php:35`,
`:93`) : un nœud `static` à condition `has_played_card_this_turn` dont le `grant` **dispatche sur la
forme du [Text]** — « *same dispatch as legion* » pour `level` (:37). C'est la raison du refus :
`PassiveAbility::friendlyGrantsIn()` lit la SORTE d'abord (`#lordre-des-refus`, :286) et refuse un
`static` dont le pas est un `triggered` par son nom. `[Level N]` (824) a la **même** forme et un
lecteur à lui, `LevelAbility` (`isDependentAbility()` :103, `grantsIn()` :123, `restrictionsIn()`
:178) — mais ses douze cartes portent des **accords** (Might, mot-clef), jamais une déclenchée.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/LevelAbility.php` — le modèle : une capacité dépendante RELUE à chaque calcul
  (`.agent/moteur.md`, « *la SEPTIÈME source* »), sa condition lue sur le joueur (`PlayerXpAtLeast`),
  jamais un `ActiveEffect` ;
- `Game/Trigger/TurnLedger.php:64` — les faits du tour courant, appendus au seul site d'émission
  (`Boardgame.php:1989`), vidés là où `scoredThisTurn` l'est ; **`card_played` y est crié à la
  résolution d'un sort et à la POSE d'un permanent** (419.4.a, task-72), avec le siège ;
- `Service/GameSetup/RiftboundEffectCompiler.php` — le compilateur des déclenchées
  (`TriggerListener`, les `alternatives` de la 95) ; `Game/Trigger/` — `RiftboundTriggerDetector`,
  qui lit un `TriggerListener` et décide si la capacité PART ;
- `Ast/Grammar/InEffectConditionParser.php:633` — le **même** `NamedConditionId`
  `has_played_card_this_turn` sert aussi des conditions d'effet (« *if you've played another card
  this turn* » : Noxian Guillotine, Battering Ram, Undying Legion…) — un second lecteur du même
  fait, à mesurer, pas à supposer ;
- `Game/TriggeredKeyword.php` (schéma 1.29, `sourceKeyword`) — les mots-clefs qui ÉCRIVENT une
  déclenchée (`temporary`, `hunt`, `quick_draw`, `vision`, `weaponmaster`) ; `[Legion]` n'y est
  pas, et **c'est un ⚖️** ;
- `tests/Plugin/Riftbound/Service/GameSetup/LevelAbilityTest.php`, `RiftboundTriggerDetectorTest`.

## Spécification — deux tranches, un commit chacune

### T1 — la lecture

1. **⚖️ n°1 — OÙ la condition de la 812.1.c se lit** : **option A (recommandée)** — au moment où
   la déclenchée PART (`RiftboundTriggerDetector`), comme une restriction de plus sur l'écouteur :
   le `TriggerListener` compilé depuis un `[Legion]` porte `dependsOnLegion: true`, et le détecteur
   ne fait partir la capacité que si le registre du tour porte un `card_played` du **même siège**
   pour une **autre** instance, ANTÉRIEUR au fait courant (812.1.c : « *has been Finalized … on
   the same turn* » — le « *When you play me* » de la carte elle-même ne compte pas, 812.1.c dit
   « *a card different* »). C'est la stance de `[Level N]` : relu à l'instant, jamais stocké, et
   l'ordre du registre porte l'antériorité (la 383.1.b, `#la-nieme-fois`). **Option B** — poser la
   déclenchée sur la Chain et la RETIRER à la résolution si la condition n'est pas remplie
   (383.3.a.2) : un item qui apparaît puis disparaît pour une capacité qui, par la 812.1.c, n'est
   pas Active — donc n'a jamais dû partir (383.2).
2. **Le `[Text]` dépendant se compile comme s'il était nu** — la 812.1.b.2 en fait une capacité,
   et `KeywordAbilityResolver` la range déjà dans le nœud ; ce qui change est **un** champ sur le
   `TriggerListener` et **un** test dans le détecteur. Un `[Legion]` dont le [Text] n'est PAS une
   déclenchée (une passive, une activée — 812.1.b.1 « *any text* ») garde son refus par son nom
   (`static:legion:{forme}`), zéro occupant au corpus pour la déclenchée, à mesurer.
3. **⚖️ n°2 — `sourceKeyword`** : **option A (recommandée)** — `TriggeredKeyword` gagne `legion`
   (schéma 1.29 : « *une valeur de plus dans un champ existant monte la version comme une clef de
   plus* », ADR 0023) — **c'est un schéma, 1.46**, parce que `ChainItem::$sourceKeyword` voyage dans
   un snapshot et que `TriggeredKeyword::from()` LÈVE sur une valeur inconnue. Il dit d'où vient
   l'item que le navigateur décrit, ce que `hunt` et `vision` disent déjà. **Option B** — ne pas le
   marquer : un item de Legion sur la Chain se lirait comme une déclenchée imprimée, et la 812.3
   (« *may be checked by other Game Effects* ») n'aurait aucune prise. Si A : ADR et ligne de la
   table de `.agent/database.md`, le docblock de `SCHEMA_VERSION` disant ce qu'un payload 1.45
   signifie (« *aucune déclenchée n'est née d'un `[Legion]`* »).
4. **⚠️ FINALISÉE N'EST PAS RÉSOLUE, et le registre ne crie pas ce que la 812.1.c demande** (posé
   par Raulnet le 2026-09-14, « définis-moi une carte finalisée »). La 812.1.c compte une carte
   **Finalized** — l'item a passé la 358 (Check Legality) et est devenu un Finalized Chain Item
   (329.3), que son effet ait eu lieu ou non. Or `card_played` est crié à la RÉSOLUTION d'un sort
   (419.4.a, task-72) : un sort **contré** (425) a été finalisé, quitte la Chain sans résoudre et
   **ne crie jamais `card_played`** — il compte pourtant pour `[Legion]`. Un permanent, lui, résout
   dès sa finalisation (337.2), donc son cri est au bon instant. **Ce que la T1 fait** : lire le
   registre sur le fait de la FINALISATION et non de la résolution — soit un fait existant crié à la
   358 (à mesurer : `GameEvent::Chosen` est crié à la finalisation, `#trois-engine-facts-de-moins`,
   mais par CIBLE et pas par carte), soit un fait de plus, `card_finalized` (329.3), crié par le
   site unique qui finalise (`ChainProcess::finalize()`), un cri par carte, avec son siège. S'il
   est ajouté : c'est une valeur de plus de `GameEvent` dans un champ que le registre du tour
   sérialise — **vérifier si `TurnLedger` relit les événements par un `from()` qui lève** ; si oui
   c'est une ligne de plus dans le même schéma 1.46, pas un second. Aucune capacité du corpus
   n'écoute « when a card is finalized » (à mesurer), donc le fait n'entre dans aucun déclencheur.
   Zéro occupant CPU attendu du cas contré (un siège CPU ne contre jamais — `pass_always`), à dire.
5. **812.2 est vraie sans une ligne** — chaque instance lit le même registre —, et **812.3 reste
   nommée** : « *has Legion* » comme critère d'une autre carte n'a aucun occupant lisible, à
   mesurer (`grep -l legion` sur les artefacts hors des huit).
6. Tests : un `[Legion]` joué en PREMIÈRE carte du tour ne part pas ; joué après une autre carte
   du même siège, il part ; une carte de l'ADVERSAIRE jouée avant ne compte pas (812.1.c « *by
   you* ») ; le registre vidé au tour suivant (1.35) ; **un sort du même siège CONTRÉ plus tôt dans le tour compte** (finalisé, pas résolu) ; `Darius` — la déclenchée dépendante ET sa
   passive indépendante coexistent.

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **77/446/657**) ; la somme close des huit ;
   `make mechanics-backlog` — la ligne `static:triggered` doit disparaître ou nommer ce qui reste ;
   **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen (référence
   **14-16, 17 270 pas**) et une paire dont une liste porte un `[Legion]` (Darius est dans plusieurs
   listes : à mesurer, `grep -l "Darius" Resources/Decks/*.txt`), avec le compte de déclenchées
   parties / retenues dans `session_decisions` et les snapshots. 0 gel.
8. Documentation : ce dossier (Livrée, `## Mesures`, `## Journal des .agent`) ; `.agent/moteur.md`
   — la table des sources de `LayersResolver` ne bouge pas (ce n'est pas une couche), une phrase
   sous « Les déclenchements » ; `.agent/database.md` si le schéma monte ; `make measures-index`.

## Hors périmètre — nommé

- **`has_played_card_this_turn` comme condition d'EFFET** (`InEffectConditionParser.php:633`) :
  le même fait, un autre lecteur (`BoardPredicate`, task-84) — à mesurer dans la T2 et, s'il a des
  occupants, à cadrer à part : ce dossier lit le registre pour une déclenchée, pas pour un pas ;
- **un `[Legion]` dont le [Text] est une passive ou une activée** — refusé par son nom, zéro
  occupant attendu ;
- **812.3**, « *has Legion* » lu par une autre carte — nommé, sans occupant connu.

## Livrée — 2026-09-14, deux tranches

**T1** (`73e21a6d`) la lecture, le schéma **1.46** et son [ADR 0066](../adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md) ;
**T2** la mesure, plus **une entrante que le cadrage attendait à zéro** — quatre `[Legion]` rangés
dans `permissiveKeywordIds` d'une capacité ACTIVÉE, qui étaient offerts **sans** leur condition.

Les deux ⚖️ sont tenus tels quels :

- **⚖️ n°1 (option A)** — la 812.1.c se lit au **détecteur**, sur le `TriggerListener`
  (`requiresLegion`, `underLegionCondition()`), relue à l'instant où la capacité pourrait partir et
  **jamais stockée** : le régime d'`[Empowered]` (828.1.c) et de `[Level N]` (824) mot pour mot.
  {@see \App\Plugin\Riftbound\Service\GameSetup\LegionAbility} est le lecteur de la forme — la même
  que celle des deux autres Dependent Abilities, `KeywordAbilityResolver` les rangeant par le même
  `buildDependentAbility()`.
- **⚖️ n°2 (option A)** — `TriggeredKeyword` gagne `legion` (812.3), donc **schéma de partie 1.46**.
  `legion` est le SEUL de la famille dont la capacité ne soit pas au règlement, ce que
  `synthesizesItsAbility()` sépare : les trois lecteurs de `sourceKeyword` (le ciblage, les modes, la
  résolution) posent désormais cette question là où ils demandaient « ce champ est-il posé ? », et
  `compileKeywordAbility()` **LÈVE** pour lui.

<a id="finalisee-nest-pas-resolue"></a>
### Le point 4 — FINALISÉE n'est pas RÉSOLUE, et il a décidé du fait à lire

`card_played` part à la **RÉSOLUTION** depuis la task-72 (419.4.a), donc un sort **contré** (425) est
finalisé, quitte la Chain sans résoudre et ne le crie **jamais** — alors que la 812.1.c le compte.
Aucun fait existant ne convenait : `GameEvent::Chosen` part bien du site de la finalisation, mais
**par cible retenue** (une carte sans cible n'en crie aucun, une carte à trois cibles en crierait
trois). Le registre lit donc **`GameEvent::CardFinalized`** (329.3), une valeur de plus dans le même
schéma 1.46, criée par le **seul** site où la 329.3 a lieu — `ChainProcess::finalize()` —, un cri
par **CARTE** :

- **une capacité n'en crie aucun** (400, 812.1.c « *a card* »), ce qu'un test tient ;
- **le cri part AVANT la résolution d'un permanent** (337.2), donc avant son propre `card_played`, et
  la porteuse s'exclut par son **instance** (« *a card different* ») et non par un rang de registre ;
- **aucune carte du corpus ne l'écoute**, mesuré sur les 1 180 artefacts : il n'entre dans aucun
  déclencheur et ne porte **aucune** charge utile (1.42).

**Le cas du sort contré est éprouvé sur un plateau monté à la main et nulle part ailleurs** — un
siège CPU ne contre jamais (`pass_always`), donc les 60 parties de mesure n'en produisent aucun
(`RiftboundTriggerDetectorTest::test_a_countered_spell_still_satisfies_legion`).

<a id="mesures"></a>
## Mesures

### La couverture — `make effects-coverage`

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`bfbdaffe`) | 77 | **446** | **657** |
| après T1 | 77 | 454 | 649 |
| après T2 | 77 | **450** | **653** |

`static:triggered` **disparaît** de `unsupported_ability` (218 → 214 cartes) et de
`var/mechanics-backlog-riftbound.md`. La ligne qui le remplace est
`activated:dependent_keyword:legion`, **4 cartes**.

### La somme close des huit `[Legion]` déclenchés

| Carte | Le `[Text]` | Compile | Dans la liste jouable |
|---|---|---|---|
| `Dangerous Duo` (ogn-016-298) | give a unit +2 [M] this turn | oui | **oui** (3 Energy) |
| `Trifarian Gloryseeker` (ogn-217-298) | buff me | oui | **oui** (2 Energy) |
| `Scrapyard Champion` (ogn-020-298) | discard 2, then draw 2 | oui | non — `power: 1` Fury |
| `Vanguard Captain` (ogn-218-298) | play two 1 [M] Recruit tokens here | oui | non — `power: 1` Order |
| `Darius, Executioner` (ogn-243-298, `-243a`, `sfd-236-221`, `-star`) | ready me | oui | non — `power: 1` Order |

**Les six absences sont un motif de BALAYAGE et non un refus** : le balayage n'a que douze runes
**Mind**, donc toute carte à Power d'un autre domaine reste dehors (164.2.b,
`src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`) — le motif d'absence le plus fréquent de ces deux listes.
Les deux listes datées gagnent donc exactement `ogn-016-298` et `ogn-217-298` (223 → 225 et
248 → 250), et `TARGETED_SPELLS` ne bouge pas.

**Les trois `[Legion]` dont le `[Text]` n'est pas une déclenchée gardent le refus que leur FORME leur
donne**, et c'est un **écart nommé** au cadrage (point 2, qui proposait `static:legion:{forme}`) :

| Carte | Refus conservé |
|---|---|
| `Trifarian Assessor` (ogn-012-298) | `static:cost_modifier:condition:named:has_played_card_this_turn` |
| `Darius, Decimator` (ogn-254-298 #1) | `static:action` |
| `Undying Legion` (unl-025-219) | `static:optional` |

Chacun **dit déjà le travail que sa forme demande** ; `static:legion:{forme}` n'aurait nommé que
l'enveloppe. Aucun compte ne bouge — les trois étaient refusées avant comme après.

<a id="les-quatre-permissifs"></a>
### ⚠️ L'entrante que le cadrage attendait à ZÉRO — quatre `[Legion]` sur une ACTIVÉE

Le point 2 annonçait « *un `[Legion]` dont le [Text] est une passive ou une activée — refusé par son
nom, zéro occupant attendu* ». **Mesuré : quatre occupants, et ils n'étaient pas refusés.**

La grammaire range **tout** mot-clef écrit après le « : » d'une activée dans `permissiveKeywordIds`,
`[Legion]` compris — `Sun Disc` (ogn-021-298, « *:exhaust:: [Legion] — The next unit you play this
turn enters ready* ») et les trois `Hand of Noxus` (ogn-253-298, ogn-302-298, ogn-302-star-298,
« *:exhaust:: [Reaction], [Legion] — [Add] [1]* »). Or les **deux** lecteurs du champ n'en tirent que
`isReaction()` et `isAction()` (813.1, 806.1) : `legion` y était **ignoré**, donc la capacité était
offerte et exécutée sans que la 812.1.c soit jamais posée — c'est-à-dire **PLUS que la carte**, le
silencieusement-faux que `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` interdit.

Le refus porte donc son nom, `activated:dependent_keyword:legion`, et il est posé **au grain de la
CARTE** : c'est le site que `assertActivatable()` emploie déjà pour une remise qu'il ne sait pas
chiffrer (« *rend la capacité injouable plutôt que jouable à son prix imprimé* »). Le moteur offre
**moins** que la carte, ce qui est sûr.

Conséquence mesurée, et c'est la seule : les trois `Hand of Noxus` quittent la liste datée de
`RiftboundActivationWindowsTest` (les capacités à permission qui n'ADDent que des ressources et
résolvent à leur finalisation, 429.2) ; `Sun Disc` n'y était pas, sa capacité ne portant aucune
permission. **Aucune des quatre n'était dans une liste jouable datée.**

**Ce qui le débloquerait** est un porteur de condition sur `RiftboundActivation`, du même régime que
`restriction` (377.2.b) : relu à l'offre contre le registre du tour, jamais stocké.

<a id="cpu-111"></a>
### Les deux paires CPU contre CPU — 30 parties, graines 1..30, 0 gel

| Paire | avant | après | Écart |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16, 17 270 pas** | **14-16, 17 270 pas** | aucun, **identique graine par graine** |
| `Rumble Champion Deck` / `Garen Proving Grounds` | 0-30, **12 127 pas**, 601 cartes jouées, 499 résolutions | 0-30, **13 565 pas**, 673 cartes jouées, 568 résolutions | **+1 438 pas**, +72 cartes, +69 résolutions |

**30/30 terminées des deux côtés, 0 gel, 0 Burn Out.** La paire de référence ne porte aucun
`[Legion]` et ne bouge pas d'un pas ; la seconde en joue **trois exemplaires** de `Dangerous Duo`
(`rumble_champion_deck.txt`), la seule carte du corpus à la fois `[Legion]`-déclenchée et payable par
ce balayage. Les deux mesures d'après sont **identiques** avant et après l'entrante de la T2 : aucune
des deux listes ne porte l'une des quatre cartes à `[Legion]` permissif.

### Ce que la 812.1.c refuse en partie — partis contre non partis

| | fois |
|---|---|
| `Dangerous Duo` **finalisées** (`card_finalized` à son instance) | **50** |
| capacités `[Legion]` **parties** (item de Chain à `sourceKeyword: legion`) | **9**, sur **8** des 30 parties |
| donc **non parties**, faute d'une AUTRE carte finalisée plus tôt dans le tour | **41** |

C'est la 812.1.c en action et non un aveu de politique : quatre fois sur cinq, le `Dangerous Duo`
d'un siège CPU est la **première** carte de son tour, donc sa Dependent Ability n'est pas Active.
Les deux nombres se relisent du même registre que le moteur, par une requête sur les snapshots — le
`sourceKeyword: legion` de la 1.46 est ce qui rend le premier **comptable après coup**, ce qu'aucune
colonne ne disait avant.

### Les deux lignes « hors périmètre » du cadrage, mesurées

- **`has_played_card_this_turn` comme condition d'EFFET** (`InEffectConditionParser.php:633`) :
  **ZÉRO occupant.** Les 11 occurrences du `conditionId` au corpus sont exactement les 11 enveloppes
  `[Legion]` (8 déclenchées + 3 autres formes) ; aucune n'est un `conditional` de pas. Il n'y a donc
  **rien à cadrer à part**, et les cartes que le cadrage citait de mémoire (`Noxian Guillotine`,
  `Battering Ram`, `Undying Legion`) écrivent leur « *if you've played another card this turn* » sous
  l'enveloppe du mot-clef et non dans un effet ;
- **812.3, « *has Legion* » lu par une autre carte** : **zéro occupant lisible**, confirmé. Les quatre
  artefacts qui mentionnent `legion` hors des 11 enveloppes le portent en `permissiveKeywordIds`
  (`#les-quatre-permissifs`) — c'est le mot-clef de la carte elle-même, jamais un critère sur une
  autre.

### 812.2 — vraie sans une ligne

« *All instances of Legion on cards a player controls are satisfied by that player playing a single
card* » : trois Legion d'un même siège lisent le **même** registre par la **même** question
({@see \App\Plugin\Riftbound\Game\Trigger\TurnLedger} `#la-812-1-c`) et répondent la même chose.
Aucun code n'a été écrit pour elle.

### Les tests

| | avant | après |
|---|---|---|
| `make test` | **3 069** | **3 096** (59 107 assertions) |
| `make stan` | propre | propre |
| `make cs` | propre | propre |
| `make test-suites-check` | OK | OK (somme = total = 3 096) |

## Journal des .agent

- **`.agent/moteur.md`** — une entrée `#le-legion` sous « Les déclenchements » : la troisième
  Dependent Ability, sa condition lue au registre du tour, le fait de la **finalisation** (et
  pourquoi ce n'est pas `card_played`), l'item marqué `legion` en plus de son rang, et ce qui reste
  dehors par son nom ;
- **`.agent/database.md`** — la ligne **1.46** de la table des versions de schéma, la constante
  `GameEvent::from()` ajoutée à la liste des relectures qui **LÈVENT**, et « *la dernière est la
  1.46* » ;
- **aucune ligne de `.agent/plateau.md`** : rien de cette tranche n'atteint un pixel. Un item né d'un
  `[Legion]` se dessine comme n'importe quelle déclenchée — même `kind`, même forme, même
  identifiant —, et `sourceKeyword` était déjà servi pour `hunt` et `vision`.
