# Task 60 — Les émetteurs de phase : la fin du tour a des écoutantes, et elles étaient mal étiquetées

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
