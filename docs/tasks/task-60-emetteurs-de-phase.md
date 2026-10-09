# Task 60 — Les émetteurs de phase : la fin du tour a des écoutantes, et elles étaient mal étiquetées

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 14 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-03, CINQUIÈME et DERNIÈRE task du plan 5 — affectée à OPUS** (`opus-moteur`,
effort medium). **Discipline de contexte** : jamais un fichier >400 lignes ni une sortie volumineuse
en entier ; `grep`/`sed -n` par tranches ≤ 80 lignes ; coverage par `--format=json --output=fichier`
+ script filtré ; `make test` par `tail -6`. **Règle transverse** : rejoue la mesure d'entrée ;
contradiction de périmètre → arrêt et rapport. **Sa remesure s'écrit dans `.agent/mesures.md`**
avec un renvoi d'une ligne dans `.agent/moteur.md`.

## Le fait

```
316.2.   The following Tasks become Outstanding in the specified order:
316.3.   1. Each player's Rune Pool empties.
316.4.   2. At the start of Main Phase game effects take place.
317.1.   Ending Step
317.1.a. At the end of the turn Game Effects take place.
318.     Cleanup   319. [a Cleanup becomes Outstanding] after every Move, resolution, transition.
344.     A Showdown begins when Control of a Battlefield is Contested during a Cleanup …
415.1.   Readying is an action that marks a non-spell Game Object on the board as available.
464.1.   Combat will open in one of two ways …
466.7.   1. Combat ends.
```

La task-57 a écrit le **premier émetteur de phase** (`beginning_phase_started`, 315.2.a.1) et n'a
écrit QUE lui, parce que c'est celui que `[Temporary]` écoute. Cette task écrit les autres — ceux
que le corpus écoute — et donne un occupant à la **dernière tâche vide du tour**, `EndingEffects`
(317.1.a), dont `.agent/moteur.md` dit depuis la task-04 : « *aucune capacité du corpus n'écoute la
fin d'un tour* ».

**Cette phrase est FAUSSE, et c'est la trouvaille du cadrage.** Six cartes disent « *At the end of
your turn* » (`Sona, Harmonious`, `Dazzling Aurora`, `Dark Child - Starter`, `Blighted Battleaxe`,
`Glowstone`, `Sona` sp2) et la grammaire les range sous **`cleanup_started`** :
`PhaseTriggerParser` (ligne 137, et son docblock l'assume) mappe « *end of … turn* » sur le Cleanup
de la 318, « *the only "end of X" case the corpus actually uses* ». Or un Cleanup devient
Outstanding après CHAQUE Move, résolution et transition (319) — des dizaines de fois par tour.
Émettre `cleanup_started` là où le moteur nettoie ferait readier les runes de Sona à chaque pas.
Le moment que ces cartes nomment est l'**Ending Step** (317.1) — la tâche vide.

## Mesure d'entrée (2026-09-03, `main` `c37be79`, coverage 31/180/969, inert 7, `GameEvent` 17 — à REJOUER)

Écoutantes par événement (`trigger.events`, artefacts), et refus `unemitted_event` du rapport :

| Événement | Écoutantes (capacités) | Refus | Ce que le texte dit |
|---|---|---|---|
| `cleanup_started` | 6 (`Sona` ×2, `Dazzling Aurora`, `Dark Child`, `Blighted Battleaxe`, `Glowstone`) | 3 | **« *At the end of your turn* » — la 317.1.a, MAL ÉTIQUETÉE** |
| `unit_readied` | 9 (`Pirate's Haven` filtered, `Fretful Feline`, `Jayce` ×2, `Irelia, Fervent` ×5 en `chosen\|unit_readied`) | 4 | « *When I become ready* », « *When you ready a friendly unit* » (415) |
| `showdown_started` | 2 (`Diana, Lunari` ×2, `any/here`) | 2 | « *When a showdown begins here* » (344) |
| `combat_opened` | 1 (`Threshold of the Gray`, `any/here`) | 1 | « *When combat starts here* » (464.1) |
| `combat_ended` | 2 (`Affectionate Poro`, `Mournful Witness`, `self`) | 2 | « *When a combat that I was in ends* » (466.7) |
| `main_phase_started` | 1 (`Bottled Constellation`) | 1 | « *At the start of your Main Phase* » (316.4) |

**21 capacités, 13 cartes refusées en premier obstacle.** `UnemittedEvent` porte les six avec leur
producteur nommé (318, 415 — « *ReadyAll et le handler `ready`* », 316, 344, 465/323.13, 466.7).
`GameEvent` compte 17 émetteurs. Le tour a **une** tâche vide : `RiftboundTurnEngine`
`TurnTaskId::EndingEffects => []`. La 316.4 n'a PAS de tâche à elle (`.agent/moteur.md` :
« *elle rejoindra 315.2.a.1 et 317.1.a en même temps qu'elles* ») — `MainRunePool` (316.3) est la
seule position de la Main Phase.

## Références

`RiftboundTurnEngine` (la table des tâches, `EndingEffects => []`), `TurnTaskId` (`MainRunePool`
`#advancesPosition`), `Game/Action/ReadyAll` (415.3.a) et le handler `ready` (`ExecutableEffect::
Ready`) — DEUX producteurs d'un même fait, `GameEvent::BecameMighty` `#became-mighty-relu` (« *un
cri écrit dans un seul des producteurs se tairait pour les autres* »), `CombatProcess::open()`
(344/464.1, le `asCombat`) et sa Resolution (466.7, `closeShowdown()`), `EmittedEvent::
$participantInstanceIds` (466.3.c, task-40 T2 — « *a combat that I was in* »), `GameEvent`/
`UnemittedEvent`/`EventProducer` (le déménagement, précédent task-57 : `sourceInstanceId` NUL pour
un fait qui ne nomme aucun objet), `RiftboundTriggerDetector` (les sujets `any/here` : la source du
fait est le CARTON du lieu, précédent `Zaun Warrens` conquered), `PhaseTriggerParser` (lignes
34 et 137), `SequenceEffectParser` (2844, 3557 — le même mappage), `EventDictionary.json`
(`cleanup_started`, `main_phase_started`, `beginning_phase_started`), `docs/tasks/task-02` (le
critère de découpe d'un pas : « *un pas se termine là où une fenêtre s'ouvre* », `ChannelRunes`).
Règles : 316.2-316.4, 317.1, 318-319, 344, 415, 464.1, 466.7, 383.4.e.

## Spécification

### T1 — GRAMMAIRE : « *end of your turn* » cesse d'être un Cleanup

1. **Un événement de plus au dictionnaire**, nommé d'après la règle et sur le modèle de
   `beginning_phase_started` : **`ending_step_started`** (317.1 « *Ending Step* »). Le
   `PhaseTriggerParser` (et les deux sites de `SequenceEffectParser`) y mappent « *end of … turn* » ;
   `cleanup_started` reste au dictionnaire pour ses alias (« *cleanup occurs* », « *special
   cleanup* ») et se retrouve avec **ZÉRO écoutante** — mesurer et l'écrire. Artefacts régénérés :
   6 fichiers bougent, un `eventId` chacun, RIEN d'autre ; `make ast-report` inchangé ; `deck-
   remeasure` 0 écart (un `event:` de clef de chaîne bouge de nom : vérifier `playbook:derive
   --dry-run`, un playbook qui suit `event:cleanup_started` serait à re-dériver — aucun attendu).
   `effects:coverage --format=json` : SEULE la ligne `unemitted_event: cleanup_started` change de
   nom, au chiffre près.

### T2 — MOTEUR : six émetteurs, un point de passage chacun

2. **`ending_step_started`** est crié par `EndingEffects` (317.1.a), pour le joueur du tour —
   `sourceInstanceId: null`, le précédent de la 57. La tâche cesse d'être vide : **le tour n'a
   plus AUCUNE tâche vide**, réécrire le paragraphe de `.agent/moteur.md` (et retirer la phrase
   fausse « *aucune capacité n'écoute la fin d'un tour* », en disant pourquoi elle l'était).
3. **`main_phase_started`** (316.4) est crié DANS la tâche `MainRunePool`, après la 316.3 — **pas
   une tâche de plus** (⚖️ tranché par le critère de la task-02) : aucune fenêtre ne s'ouvre entre
   « le pool se vide » et « les effets ont lieu », donc c'est UN pas, comme les deux runes de
   `ChannelRunes`. Un snapshot par tour pour un cri ne se justifie pas ; le docblock de `MainRunePool`
   porte désormais 316.3 ET 316.4, et `advancesPosition()` ne bouge pas.
4. **`unit_readied`** (415) est crié depuis UN point de passage que `ReadyAll` (415.3.a) et le
   handler `ready` (l'effet) empruntent tous deux — s'il n'existe pas, l'écrire (`Game/Action/Ready`,
   sur le modèle de `ZoneTransfer` adopté par Kill/Discard/Return/Recycle à la task-55). Un cri
   posé dans un seul des deux producteurs est la faute que `became_mighty` a nommée. Conséquence à
   MESURER et publier : l'Awakening Phase readie TOUT (415.3.a), donc `Fretful Feline` gagne +2 à
   chaque début de tour et `Pirate's Haven` déclenche une fois par unité readiée — c'est ce que les
   cartes disent, et le compte par partie se publie. `Irelia, Fervent` écoute `chosen|unit_readied`
   en `logic: or` (task-40 T1 : accepté sur des événements) — `chosen` n'a pas d'émetteur, donc la
   moitié qui a un cri suffit à faire PARTIR la capacité ; le dire.
5. **`showdown_started`** (344) et **`combat_opened`** (464.1) sont criés par `CombatProcess::
   open()` selon `asCombat` — un seul site, deux faits. La SOURCE est le carton du Battlefield
   (107.2) : les trois écoutantes disent « *here* » (`subject.location: here`), donc le détecteur
   compare la Location de l'écoutante à celle du fait — le précédent exact de `Zaun Warrens`
   (« *when you conquer here* », task-40 T2). Vérifier que `is_at_my_battlefield`/`here` d'un
   déclenchement se lit déjà ainsi ; sinon refuser par le nom du sujet, jamais élargir.
6. **`combat_ended`** (466.7) est crié à la Resolution du Combat, avec les **participants** dans
   `participantInstanceIds` (466.3.c, la forme de `combat_won`) — « *a combat that I was in* » se
   lit sur les participants et jamais sur la source. Une unité MORTE dans ce Combat n'y écoute
   plus : sa capacité n'est plus sur le Board, et la 808.1.d.3 ne concède le look-back qu'à
   `permanent_killed` (`GameEvent::looksBack()`, task-52 le redit pour `Mask Mother`) — le dire, ne
   pas l'ouvrir.
7. **Déménagement `UnemittedEvent → GameEvent`** pour les six (17 → **23** émetteurs — cinq de plus
   et `cleanup_started` qui reste MUET par vacuité : zéro écoutante après T1, `EventProducer`
   `#vacuite` demande de le re-mesurer au prochain chantier plutôt que de l'émettre pour rien).
   Chaque écoutante ENTRE ou tombe PLUS PROFOND sous son motif suivant — ni `inert` ni le refus ne
   doivent bouger par un autre chemin. Attendus par la forme : `Dark Child` (« *ready 2 runes* » —
   `ready` cible des runes ? mesurer), `Fretful Feline` et `Pirate's Haven` (un `modifier` sur soi /
   sur la readiée — la liaison de l'événement à sa cible, `EmittedEvent::$sourceInstanceId`) sont
   les candidates ; `Sona` est un `static:triggered` (plus profond), `Dazzling Aurora` un `reveal`,
   `Bottled Constellation` un `cost_gated:kill`, `Diana` un `cost_gated` + `predict`, `Jayce` un
   `choice` (task-58), `Threshold` un `add_resource` à DEUX bénéficiaires (« *the attacker and
   defender each* » — `each_player`-like, mesurer).
8. **Refus par leur nom** : un sujet `here` sur un événement qui n'a pas de Location
   (`ending_step_started`, `main_phase_started` — aucun attendu, mesurer), `logic: and`, un
   déclenchement de phase d'un AUTRE joueur (« *each player's* », si le corpus en porte).

### Mesures de fin

Coverage avant/après avec la somme close des **13** cartes des six événements (entrantes + plus
profond + retours au refus — les `inert` peuvent monter si une écoutante était comptée inerte,
publier) ; `GameEvent` 17 → 23 ; `unemitted_event` −13 sur ces lignes, les autres tête pour tête ;
les deux listes de corpus. **Le compte de snapshots par partie ne bouge PAS** (aucune tâche de
plus : c'est l'assertion du point 3 — `game:measure` publie les pas, comparer). `game:measure`
Lux/Garen graine par graine + une paire qui porte `Fretful Feline`/`Pirate's Haven`/`Dark Child`
(balayer les 36 listes) ; publier le nombre de cris par événement et par partie (`unit_readied`
sera le plus fréquent — c'est attendu, pas un défaut). `make test`/`test-suites-check`/`stan`
(baseline inchangée)/`cs`/`rules-index` + `rules-check` (une citation de plus, 317.1)/**`db-e2e`**
(un cri de plus ne déplace un plateau que si une écoutante y est — mesurer). Documentation :
dossier, **`.agent/mesures.md`** (`#duree-cpu-60`, `#phases-remesure`) + renvoi `.agent/moteur.md`
(le paragraphe des tâches vides — il n'en reste AUCUNE — et la phrase fausse corrigée avec sa
cause), `EventDictionary.json`, `docs/CARDAST.md` si le mappage change la discipline, `CLAUDE.md`
racine (bloc `effects:coverage`), le CLAUDE.md du plugin (le dictionnaire des événements).

## Hors périmètre — nommé

`chosen` (10 écoutantes — un cri à l'étape 2 de la 355, la task-58 pose le pas mais n'émet pas :
une task à part, parce que « *being chosen* » demande de décider si la cible d'une CAPACITÉ compte
comme pour un sort), `ability_activated` (3), `recycle` (2), `draw` (1), `left_board` (1),
`combat_ended` pour une unité MORTE dans le Combat (look-back), `*_phase_ended` (aucun au corpus,
le docblock du parseur le dit), le mode MANUAL d'une fenêtre, tout JS/CSS.

## LIVRÉE — 2026-09-04

Les six émetteurs de phase sont écrits, **le tour n'a plus aucune tâche vide**, et la
« trouvaille du cadrage » est confirmée : dix cartes disent « *At the end of your turn* » et la
grammaire les rangeait sous le Cleanup de la 318.

**Coverage : 32 / 183 / 965 → 32 / 185 / 963**, `inert` **7 inchangé** (`unit_stunned` ×6,
`card_seen_while_looking` ×1). Les deux listes de corpus passent de **94 / 103** à **96 / 105**,
l'**ÉCART restant 9** pour la dix-neuvième mesure.

**LA GRAMMAIRE BOUGE — CardAst 2.153 → 2.154**, et c'est une **valeur de plus** dans l'enum
`EventId` du schéma : `ending_step_started`. **Dix cartes / onze capacités** changent d'un
`eventId` et de rien d'autre.

**ZÉRO SCHÉMA DE PLATEAU** : `Boardgame::SCHEMA_VERSION` reste **1.30**. Un événement vit dans une
file transitoire que rien ne sérialise (`Boardgame` `#transitoire`), donc six cris de plus ne
posent aucun champ.

**`GameEvent` passe de 16 à 22 émetteurs** — et non de 17 à 23 comme le cadrage l'annonçait : il
comptait un émetteur de trop, ce que `grep -c '^    case '` tranche en une ligne.

### La somme close des 13, événement par événement

**13 = 2 ENTRANTES + 11 refusées PLUS PROFOND**, au chiffre près, et **aucune** ne retourne au
refus — `inert` ne bouge pas d'un cran, parce qu'aucune des 13 n'était comptée inerte : elles
étaient toutes refusées sous `unemitted_event`, comme les neuf de `beginning_phase_started` à la
task-57.

| Événement | Cartes | Ce qu'elles deviennent |
|---|---|---|
| `cleanup_started` → `ending_step_started` (317.1.a) | **3** | `unsupported_field: ready.amount` (`ogs-017-024`), `unsupported_node: repeat` (`ogn-160-298`), `unsupported_node: conditional:named:is_at_battlefield` (`ven-sp2-006`) |
| `unit_readied` (415) | **4** | **1 ENTRANTE** (`ven-071-166`), `unsupported_node: choice:mode:1:unsupported_keyword:grant_keyword:deflect` ×2 (`ven-088-166`, `ven-088a-166`), `unsupported_trigger: filter.controller` (`ogn-143-298`) |
| `showdown_started` (344) | **2** | `unsupported_trigger: role:self` ×2 (`unl-079-219`, `unl-079a-219`) |
| `combat_opened` (464.1) | **1** | `unsupported_trigger: role:self` (`ven-166-166`) |
| `combat_ended` (466.7) | **2** | **1 ENTRANTE** (`ven-028-166`), `unsupported_node: conditional:logical` (`ven-024-166`) |
| `main_phase_started` (316.4) | **1** | `unsupported_node: cost_gated:optional:kill` (`ven-067-166`) |
| **Total** | **13** | **2 entrantes + 11 plus profond** |

### Les deux entrantes

| Carte | Ce qu'elle écoute | Où elle entre |
|---|---|---|
| `ven-071-166` **Wrathbound Sentinel** | « *when I become ready* » (415) | **exécutable**, et dans les **deux** listes de corpus |
| `ven-028-166` **Mournful Witness** | « *when a combat that I was in ends* » (466.7) | **exécutable**, et dans les **deux** listes |

Les deux entrent des **deux côtés** parce que ce qu'elles écoutent n'est pas un ciblage : rien de
ce qu'elles font ne dépend d'une unité déjà au plateau, donc l'ÉCART entre les deux listes ne
bouge pas.

### Écarts au cadrage, nommés

- **Le cadrage annonçait « 6 fichiers bougent » à la T1 ; il en bouge DIX (11 capacités).** Il
  comptait le `PhaseTriggerParser` et voyait les « deux sites de `SequenceEffectParser` » comme un
  seul mappage ; ce sont deux **enveloppes de Delayed Ability** (« *disempower it at end of turn* »,
  « *ready 2 runes at the end of this turn* ») qui portent le même événement en position **nichée** —
  cinq capacités de plus, sur cinq cartes que le tableau d'écoutantes du cadrage ne listait pas ;
- **`GameEvent` comptait 16 émetteurs et non 17**, donc 22 et non 23 après la task ;
- **`main_phase_started` a QUATRE écoutantes au corpus et non une** (le cadrage n'en voyait qu'une,
  `Bottled Constellation`) : trois sont des enveloppes `delayed_ability` (« *at the start of your
  next Main Phase* »), nichées comme celles de la T1. Une seule est au motif de refus, parce que
  les trois autres sont refusées plus tôt ;
- **`cleanup_started` NE RESTE PAS dans `UnemittedEvent`**, contrairement au point 7 du cadrage. Il
  n'a plus **aucune** écoutante après la T1, et `UnemittedEventTest`
  `test_no_verdict_exists_without_a_card_that_listens_for_it` interdit exactement ça — « *un `case`
  ajouté « pour la suite » est un verdict que personne n'a confronté à une carte réelle* ». Lui
  écrire une exception aurait affaibli le garde ; le retirer ne perd **rien**, `of()` rendant
  `null` et le compilateur retombant sur le **même** refus (`UnemittedEvent`
  `#cleanup-started-est-parti`). L'identifiant reste au **dictionnaire** pour ses alias, et le jour
  où une grammaire en produira un, `test_every_event_the_corpus_listens_for_is_accounted_for`
  rougira — ce qu'il est écrit pour faire ;
- **⚠️ LE POINT 4 DU CADRAGE SE TROMPE SUR `Irelia, Fervent`** : il annonçait que « *`chosen` n'a
  pas d'émetteur, donc la moitié qui a un cri suffit à faire PARTIR la capacité* ». C'est faux du
  moteur écrit : `RiftboundEffectCompiler::inertOrRefused()` `#meme-motif` **lève** dès qu'un
  événement du nœud est non émis alors qu'un autre l'est (`if ($listened !== []) { throw
  $refusal; }`), donc les **cinq** capacités `chosen|unit_readied` restent refusées sous `chosen`.
  Mesuré : `unemitted_event: chosen` vaut **10 avant et 10 après**, tête pour tête. Changer ce
  garde ferait partir une capacité sur la moitié de ses déclencheurs, ce qui est un mouvement à
  part et hors périmètre ;
- **LE POINT 5 N'A DEMANDÉ AUCUNE LIGNE, et le « here » n'a jamais été la question** : les trois
  écoutantes de `showdown_started` et `combat_opened` portent `reference.role: self` avec
  `subject.object: any`, et le compilateur n'admet `role: self` qu'accolé à `object: self`
  (`RiftboundEffectCompiler` `#role-self`). Elles sont donc refusées par le **nom de leur sujet**
  (`unsupported_trigger: role:self`) **avant** que leur `location: here` ne soit lu — c'est ce que
  le cadrage demandait (« *sinon refuser par le nom du sujet, jamais élargir* »), obtenu sans
  toucher au détecteur. La source servie est quand même le carton du Battlefield et les
  participants les unités présentes, pour le jour où une carte passera le rôle ;
- **LE POINT 8 N'A AUCUN OCCUPANT, mesuré** : les onze écoutantes d'`ending_step_started` et les
  quatre de `main_phase_started` portent **toutes** `subject.location: any`, donc aucun sujet
  `here` ne se pose sur un événement sans Location. Aucun `logic: and`, aucun déclenchement de
  phase d'un autre joueur non plus ;
- **`combat_ended` est crié PAR SIÈGE et non une fois**, ce que le cadrage ne prévoyait pas : la
  461 définit un Combat comme opposant « *units controlled by two opposing players* », donc « *a
  combat that I was in* » arrive aux **deux**. Un cri unique n'en servirait qu'un — le détecteur
  exige que le fait soit arrivé au **contrôleur** de la capacité (383) — et chaque cri porte les
  unités de **son** siège en participants, de sorte qu'une unité entende exactement une fois
  (`CombatProcess::announceCombatEnd()` `#un-cri-par-camp`).

### Hors périmètre, inchangé

`chosen` (10 écoutantes), `ability_activated` (3), `recycle` (2), `draw` (1), `left_board` (1), le
`combat_ended` d'une unité **morte** dans le Combat (look-back, 808.1.d.3), les `*_phase_ended`
(aucun au corpus), et tout JS/CSS.

## Mesures

<a id="phases-remesure"></a>
### Les six émetteurs de phase — deux entrantes, somme close (task-60, 2026-09-04)

Mesure d'entrée **REJOUÉE** sur `main` `6aa6f11` (et non sur le `c37be79` du cadrage), corpus et
artefacts régénérés dans le worktree :

| | avant | après |
|---|---|---|
| compilent un effet | 32 | **32** |
| exécutables sans rien exécuter | 183 | **185** |
| refusées | 965 | **963** |
| déclencheurs neutralisés (`inert`) | 7 | **7** |
| listes de corpus (plateau vide / une unité) | 94 / 103 | **96 / 105** |
| ÉCART entre les deux listes | 9 | **9** |
| `GameEvent` (émetteurs) | 16 | **22** |
| `UnemittedEvent` (verdicts) | 18 | **12** |
| CardAst `schemaVersion` | 2.153 | **2.154** |
| `Boardgame::SCHEMA_VERSION` | 1.30 | **1.30** |

`unemitted_event` perd **exactement** ses six lignes de phase et garde les cinq autres tête pour
tête :

| Détail | avant | après |
|---|---|---|
| `chosen` | 10 | **10** |
| `ability_activated` | 3 | **3** |
| `recycle` | 2 | **2** |
| `draw` | 1 | **1** |
| `left_board` | 1 | **1** |
| `unit_readied` | 4 | **0** |
| `cleanup_started` → `ending_step_started` | 3 | **0** |
| `combat_ended` | 2 | **0** |
| `showdown_started` | 2 | **0** |
| `main_phase_started` | 1 | **0** |
| `combat_opened` | 1 | **0** |

<a id="la-t1-ne-deplace-rien"></a>
### La T1 seule ne déplace AUCUNE colonne, et c'est ce qui rend la T2 attribuable

Le commit de grammaire a été mesuré **isolément** avant d'écrire une ligne de moteur : coverage
**32 / 183 / 965** au chiffre près, `inert` 7, et les clefs `effects`, `playable`, `effectFree` et
`refusedCards` du `--format=json` **identiques**. La seule différence du rapport entier est le
**nom** de la ligne `unemitted_event: cleanup_started ×3`, devenue `ending_step_started ×3`.

`make ast-report` inchangé : **unresolved 6**, tous `section: effect_text`, **unparsed 0**, et les
**six** sites `SILENT_DISCARD` toujours là (94 / 9 / 7 / 6 / 5 / 1) — aucun site retiré.
`deck-remeasure` **429 valeurs, 0 écart** ; `playbook:derive` **0 écrit, 26 inchangés, 10 sans
chaîne**, donc aucun playbook ne suivait `event:cleanup_started`.

<a id="duree-cpu-60"></a>
### La remesure CPU contre CPU — la paire de référence NE BOUGE PAS, graine par graine

`Lux Proving Grounds` / `Garen Proving Grounds`, 30 graines, `deck_plan` des deux côtés :

| | avant (T1) | après (T2) |
|---|---|---|
| demi-tours (min / max / moy / σ) | 17 / 40 / 23,7 / σ 4,9 | **17 / 40 / 23,7 / σ 4,9** |
| terminées | 30/30 | **30/30** |
| victoires | 24 / 6 | **24 / 6** |
| **pas au total** | **12 645** | **12 645** |
| cartes jouées | 539 | **539** |
| taps (`add:`) | 2 502 | **2 502** |
| choix de cible | 57 | **57** |
| résolutions | 351 | **351** |
| par effet | `deal_damage` 96, `draw` 185, `kill` 51, `modifier` 19 | **identique** |

La suite **graine par graine** est identique au chiffre près
(`22,31,19,28,25,21,26,27,27,19,19,19,19,23,23,26,23,20,26,28,32,17,26,19,40,21,17,23,24,22`).

**LES 12 645 PAS SONT L'ASSERTION DU POINT 3 DU CADRAGE**, mesurée plutôt que promise : la 316.4
est criée **dans** la tâche `MainRunePool` et non dans une tâche à elle, donc **aucun snapshot de
plus** n'est écrit — un pas de plus par tour aurait ajouté ~682 pas sur ces 30 parties (un par
Main Phase, cf. le compte de cris ci-dessous).

Le zéro est **structurel** et non un hasard : ni `Lux Proving Grounds` ni `Garen Proving Grounds`
ne porte l'une des deux entrantes, et les six cris n'ont **aucune écoutante exécutable** dans ces
deux listes. C'est le cas de `Fae Dragon` / `buff_spent` et de `Captain Farron` pour la sixième
fois.

<a id="la-seconde-paire-bouge"></a>
### La seconde paire BOUGE, et une partie qui ne se concluait PAS se conclut

`Shen Champion Deck` (3 × `Mournful Witness`, ven-028-166, l'une des deux entrantes) contre
`Garen Proving Grounds`, mêmes 30 graines :

| | avant (T1) | après (T2) |
|---|---|---|
| demi-tours | 5 / 24 / 18,5 / σ 3,1 | **17 / 24 / 19,3 / σ 1,7** |
| **terminées** | **29/30** (sans gagnant : 1) | **30/30** (sans gagnant : 0) |
| victoires | 0 / 29 | **0 / 30** |
| pas au total | 7 795 | **8 460** |
| cartes jouées | 269 | **321** |
| taps (`add:`) | 1 004 | **1 118** |
| choix de cible | 34 | **39** |
| résolutions | 98 | **110** |
| par effet | `deal_damage` 2, `draw` 79, `modifier` 45 | `deal_damage` **6**, `draw` **86**, `empower` **1**, `modifier` 45 |

**La graine 20 passait à 5 demi-tours sans gagnant et en fait 19 avec un vainqueur.** C'est la
seule graine dont l'issue change ; les 29 autres allongent ou restent égales
(`17,18,19,17,18,18,17,20,18,22,22,19,20,24,22,19,20,20,19,5,…` devient
`19,18,19,17,18,20,19,20,18,22,22,19,20,24,22,19,20,20,19,19,…`). L'écart-type s'effondre de
σ 3,1 à σ 1,7, parce que la valeur aberrante disparaît.

**Le sens de la marche est celui qu'on attend d'une carte qui entre** : `Mournful Witness` cesse
d'être refusée, donc le siège 0 la pose (269 → 321 cartes jouées) et en résout l'effet (98 → 110).
Le résultat de la paire, lui, ne bouge pas d'un pouce — **0 / 30** avant comme après.

<a id="les-cris-par-partie"></a>
### Combien de cris, par événement et par partie

Sonde **jetable** sur `Boardgame::emit()` (le motif des sondes de la task-42 T3 et de la task-52
T2), 30 parties de la paire de référence, retirée après lecture :

| Événement | cris | par partie |
|---|---|---|
| **`unit_readied`** (415) | **3 049** | **101,6** |
| `beginning_phase_started` (315.2) | 712 | 23,7 |
| `move_completed` (453) | 699 | 23,3 |
| **`main_phase_started`** (316.4) | 682 | 22,7 |
| **`ending_step_started`** (317.1) | 682 | 22,7 |
| `card_played` (353) | 539 | 18,0 |
| `permanent_killed` (428) | 299 | 10,0 |
| `conquered` (469.1) | 194 | 6,5 |
| `gains_defender_designation` | 177 | 5,9 |
| `held` (469.2) | 166 | 5,5 |
| **`showdown_started`** (344) | 158 | 5,3 |
| `gains_attacker_designation` | 127 | 4,2 |
| **`combat_opened`** (464.1) | 127 | 4,2 |
| `combat_won` (466.3) | 107 | 3,6 |
| **`combat_ended`** (466.7) | 107 | 3,6 |
| `became_mighty` (709) | 23 | 0,8 |
| **Total** | **7 848** | 261,6 |

**`unit_readied` est le plus fréquent de tout l'enum, à quatre fois le second, et c'est ce que la
règle dit** : la 415.3.a redresse **tous** les objets qu'un joueur contrôle à chaque Awakening
Phase, donc une capacité qui l'écoute part une fois par objet redressé et par tour. Ce n'est pas un
défaut à borner — c'est ce que « *when you ready a friendly unit* » demande.

**Les trois cris de phase se recoupent, et le recoupement est un contrôle** :
`main_phase_started` et `ending_step_started` valent **exactement 682** — un par tour joué —, et
`beginning_phase_started` en vaut **712**, soit 30 de plus : une partie qui se conclut avant son
Ending Step a bien ouvert sa Beginning Phase. Le total de demi-tours (23,7 de moyenne × 30) le
confirme.

**`combat_ended` (107) égale `combat_won` (107) sur cette paire**, ce qui n'est pas une identité de
règle : le premier est crié **par siège encore présent** au Battlefield (461, `#un-cri-par-camp`) et
le second une fois par Combat qui a un vainqueur (466.3). Les deux coïncident ici parce qu'un Combat
gagné laisse un seul camp debout — c'est même la définition de la 466.3.a — et que les Combats sans
résultat n'ont aucun occupant. Un Combat dont les deux camps survivent en crierait deux.

## Journal des .agent

### La structure du tour, telle que `.agent/moteur.md` l'énonce désormais

Trois choses y sont **remplacées** plutôt que superposées, la règle de
`.agent/conventions.md` § « Où va l'historique » :

- « **Il reste UNE tâche nommée et vide** » devient « **AUCUNE tâche du tour n'est vide** » :
  `TurnTaskId::hasProducer()` répond `true` partout. Le `match` est gardé quand même — une tâche
  ajoutée demain sans producteur doit pouvoir le **dire** ;
- l'entrée `- [ ] **317.1.a**` disparaît de la liste des écartés, et avec elle sa phrase
  « *Aucune capacité du corpus n'écoute la fin d'un tour* », qui était **fausse** : dix cartes
  l'écoutent, et la grammaire les rangeait sous le Cleanup de la 318. Le paragraphe qui la remplace
  dit pourquoi elle l'était ;
- l'entrée `- [ ] **316.4**` disparaît aussi, remplacée par un paragraphe qui dit **où** elle est
  criée et pourquoi ce n'est pas une tâche : le critère de découpe d'un pas
  ([ADR 0008](../adr/0008-le-critere-de-decoupe-d-une-tache.md)), plus le renvoi à la remesure qui
  le **vérifie** (12 645 pas avant et après).

La liste des écartés n'y garde donc que la **317.2.f**, dont la condition de levée n'a pas bougé :
un Chain Item réellement posé pendant l'Expiration Step.

### Ce qui n'a PAS bougé, et pourquoi c'est notable

- **`.agent/routing.md`** — aucune ligne. Un cri ne pose ni attente ni clef de projection, donc le
  contrat d'état est intact : les neuf `AwaitingKind` gardent leurs producteurs, `awaiting.detail`
  sa forme, et aucun motif d'`unplayable` n'entre. **Zéro ligne de JS ou de CSS** ;
- **`.agent/database.md`** — aucune ligne. `Boardgame::SCHEMA_VERSION` reste **1.30** : la file
  d'événements est transitoire et rien ne la sérialise (`Boardgame` `#transitoire`), donc six cris
  de plus ne posent aucun champ. Le tableau des versions n'a pas de ligne à gagner ;
- **le `CLAUDE.md` racine** — aucune ligne. Son bloc `effects:coverage` ne publie plus de chiffres
  depuis la task-62 ; il renvoie au dossier de la task qui a livré chaque mouvement, ce que cette
  section fait ;
- **le `CLAUDE.md` du plugin** — aucune ligne. Sa mention du schéma 2.153 date l'entrée des deux
  aveux de la task-58 et reste exacte ; la 2.154 n'ajoute aucun champ, seulement une **valeur** à
  l'enum `EventId`.

### `docs/rules-citations.md` gagne des lignes, et `make rules-check` reste vert

Les docblocks neufs citent la 317.1, la 316.2-316.4, la 319, la 344, la 415, la 461, la 464.1 et la
466.7 — toutes des règles que le règlement **porte**. Le recensement est régénéré par
`make rules-index` et son garde passe.
