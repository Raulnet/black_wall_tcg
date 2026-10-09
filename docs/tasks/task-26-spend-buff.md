# Task 26 — `spend_buff` (702.2.b), le retrait du compteur

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97` (task-25 en cours).** Pur moteur, une
tranche, zéro schéma (le compteur existe), zéro CSS, zéro JS. Troisième des huit suites du plan
(`.local/last_task_reporting.md`), et la plus petite après la task-24 : le **miroir** de
`Buff::place()` livré à la tranche 3 de la task-23. Les compteurs ci-dessous sont ceux de `main`
avant la task-25 ; ils se **re-mesurent** au démarrage.

## Le fait

```
702.2.   Buffs can be spent.
702.2.a. Spending a Buff is a Limited Action.
702.2.b. Spending a Buff removes a single Buff counter from a Unit.
702.2.b.1. A Buff cannot be spent from a Unit that does not have one.
702.2.b.2. A player can only spend Buffs on Units they control.
705.     If a Unit leaves the Board, any Buffs on it are removed.
```

Le corpus porte `spend_buff` sous **deux formes** que la grammaire produit déjà : en **effet**
(4 cartes, toutes refusées par ailleurs) et en **coût** (12 cartes, chantier 357.2 — task-29).
**Une** capacité écoute `buff_spent` : `Fae Dragon` (sfd-101-221), rangée au cas 1 de
`#grain-action` pour vacuité (`UnemittedEvent::BuffSpent`, reconduit à la tranche 3 avec le motif
« *rien ne le retire* » — la version précédente disait « *rien n'en pose* », devenue fausse).

## Références

- Règlement : 702-705 (Buffs), 426 (l'action Buff), 434 (Limited Actions), 357.2 (coûts non
  standard — hors périmètre, nommé), 703 (+1 Might).
- `Game/Action/Buff.php` — `place()` rend un booléen (426.1.c) et émet `unit_buffed` ; le
  précédent exact à mirorer.
- `Game/CardInstance.php` — `$buffed`, `placeBuff()`, `isBuffed()`.
- `Game/Trigger/UnemittedEvent.php` `BuffSpent`, `GameEvent.php` `UnitBuffed`.
- `Game/Effect/EffectExecutor.php` et le handler `buff` — la forme d'un handler à cible.
- `.agent/mesures.md#buff-remesure`, `#buff-sans-carte`.

## Existant

- `CardInstance::$buffed` (booléen, 702.3) ; `placeBuff()` rend `false` si déjà posé.
- `Buff::place()` émet **seulement** si le compteur a été posé — le premier émetteur du moteur dont
  le fait ne se produit pas à chaque appel. `spend()` aura la même propriété (702.2.b.1).
- Le compilateur refuse `spend_buff` sous `unsupported_effect` (effet) et `additional_cost` /
  `cost_gated` (coût). Les quatre cartes en effet restent refusées par une **autre** raison après
  cette task — mesuré d'avance à la tranche 3.

## Spécification — une tranche

1. **`Buff::spend(Boardgame, CardInstance $unit, int $seatIndex): bool`** — refuse si le siège
   ne contrôle pas l'unité (702.2.b.2, un `RefusalCode` nommé) ; rend `false` sans rien faire si
   aucun compteur (702.2.b.1 — pas une exception : la règle dit « *cannot* », et un effet qui
   ordonne de dépenser sur une unité nue **ne fait rien**, comme un Buff sur une unité déjà buffée) ;
   sinon retire le compteur et émet `GameEvent::BuffSpent` (siège, unité). `CardInstance::spendBuff()`
   rend le booléen, miroir de `placeBuff()`.
2. **Le handler d'effet `spend_buff`** dans `EffectExecutor`, cible unique (355.8), **dans le même
   commit que l'émetteur** (`#grain-action` : un handler arrive avec son cri, jamais après).
3. **`GameEvent::BuffSpent`** entre, `UnemittedEvent::BuffSpent` sort avec son docblock déménagé et
   daté. `Fae Dragon` retourne au refus (elle porte aussi `buff:determiner:up_to`, donc son motif
   est déjà connu).
4. **La Might redescend d'elle-même** : le résolveur lit `isBuffed()`, il n'y a rien à retirer.
   La 705 est déjà écrite dans `moveTo()` et ne bouge pas.
5. **Scénario task-08** : poser un Buff (Might 3 → 4), le dépenser (→ 3, `buff_spent` émis une
   fois), le dépenser de nouveau (rien, aucun événement), tenter sur une unité adverse (refus).

## Décisions ⚖️

### ⚖️ n°1 — l'écrire maintenant, ou avec les coûts non standard (357.2, task-29) ?

**Option A** : maintenant, une tranche, handler **inatteignable** depuis le corpus et daté — le
précédent exact de `discard` entre la 7b et la task-23, et de `buff` à la tranche 3. Elle ferme un
`UnemittedEvent` au lieu d'en reconduire le motif une quatrième fois, et la forme en **coût**
(12 cartes, l'entrée n°1 de la 357.2) se branchera sur un geste qui existe. **Option B** : la ranger
dans la tranche 2 de la task-29, où elle aurait son premier producteur réel. **Recommandation : A.**

**Tranché (Raulnet, 2026-08-25) : A.**

## Prescrit sans arbitrage

- Aucune carte n'entre ; `Fae Dragon` change de motif. Un test daté le tient.
- `riftbound:game:measure` : Lux/Garen attendu identique ; une paire portant `Fae Dragon` si un
  deck du corpus la porte (à mesurer), sinon dit.
- `projection` inchangée : `buffed` est déjà servi et passe simplement à `false`.

## Mesure de fin

`GameEvent` +1 émetteur, `UnemittedEvent` −1 verdict, déclencheurs neutralisés −1 (la ligne
`no_producer`), refusées +1 (`Fae Dragon`), listes de corpus (28 / 35) inchangées, `make test`
vert, stan muet, cs sans diff.

## Hors périmètre — nommé

- `spend_buff` comme **coût** (357.2, 12 cartes) — task-29, tranche 2 ;
- la 426.1.b.2 (plusieurs Buffs) — sans producteur, le booléen reste ;
- « *spend a buff* » comme condition (« *if you spent a buff this turn* ») — `unsupported_node`.

## Tranche 1 — livrée (2026-08-25)

Une seule tranche, comme le cadrage l'annonçait. **Zéro schéma, zéro CSS, zéro JS, zéro ligne de
`RiftboundEffectCompiler`**, et la paire CPU vs CPU de référence identique graine par graine. Ce que
la tranche n'avait pas prévu tient en deux lignes et vaut d'être lu : **`spend_buff` ne peut pas être
une `ExecutableEffect` aujourd'hui**, et **`Fae Dragon` ne retourne pas au refus parce qu'elle n'en
est jamais sortie** — donc c'est le premier émetteur du dépôt qui ne déplace aucun chiffre.

### Livré

**`CardInstance::spendBuff(): bool` `#le-miroir`** — le miroir exact de `placeBuff()`, jusqu'au
retour booléen et pour la même raison de règle : la 702.2.b.1 écrit « *cannot* » et non « *is
illegal* », donc une unité nue n'est pas un refus mais une **issue**, comme une unité déjà buffée
l'est pour la 426.1.c. Le booléen est ce que la Game Action lit pour crier ou se taire ; un `void`
d'un côté ferait chercher ailleurs pourquoi un déclenchement n'est pas parti. Elle ne vérifie **pas**
le contrôle : une instance ne connaît qu'elle-même, et « *units they control* » compare un siège.

**`Buff::spend(Boardgame, int $seatIndex, CardInstance): bool` `#le-miroir-de-place`** — le pendant
de `place()`, **dans le même fichier et avec la même signature** (le siège en deuxième position, pas
en troisième comme le cadrage l'écrivait : deux gestes du même compteur qui se lisent l'un sous
l'autre ne doivent pas s'ordonner autrement). Il retire le compteur, puis émet `buff_spent` **si**
il l'a retiré.

**Le refus `RefusalCode::UnitNotControlled` (702.2.b.2) `#un-refus-et-pas-une-issue`** — la seule
asymétrie des deux gestes, et elle est écrite. `place()` ne lève **jamais** (426.2.a laisse un Game
Effect buffer n'importe quelle unité, `#qui-buffe`) ; `spend()` refuse le siège qui ne contrôle pas
l'unité, parce que la 702.2.b.2 le dit en toutes lettres. Deux règles opposées sur le même compteur,
et les uniformiser ferait dépenser celui d'en face.

**Le contrôle est vérifié AVANT le compteur**, et l'ordre est une décision : une unité adverse
**sans** compteur doit se faire refuser pour ce qu'elle est, et non passer pour le no-op de la
702.2.b.1. Un refus dont la présence dépendrait du compteur serait un refus qu'un joueur ne pourrait
pas prédire. Un test à lui seul le tient
(`BuffTest::test_the_control_check_comes_before_the_counter_check`).

**`GameEvent::BuffSpent` (702.2.b) `#pas-si-nu`** — le **septième** émetteur, et
`UnemittedEvent::BuffSpent` sort. Son docblock est **déménagé et daté** sur le `case` de `GameEvent`
plutôt qu'effacé, précédent de `CardDiscarded`, d'`UnitBuffed` et de `BecameMighty` : c'est la
seconde fois que ce verdict voyait son motif remplacé (« *rien n'en pose* » → « *rien ne le
retire* »), et le raisonnement qui a fait attendre est celui qui avait raison. Il ne regarde pas en
arrière (`looksBack()` rend `false`) : l'unité est toujours sur le Board.

**Aucune montée de schéma** — le booléen `buffed` existe depuis la **1.17**, et le dépenser le
remet simplement à `false`. La Might redescend d'elle-même : le résolveur lit `isBuffed()`, il n'y a
rien à retirer (703). La 705 (`moveTo()`) ne bouge pas d'une ligne.

**Un scénario rejouable de plus** — `a spent buff stops holding the unit alive`, le **contraire
exact** de son voisin `aBuffCounterOutlivesTheTurn` sur le **même plateau à un geste près** : 3 Might
imprimés, 3 dégâts, un compteur posé. Là-bas la 3b (323.5) voit 4 et l'unité survit ; ici le compteur
a été dépensé, donc elle voit 3 contre 3 et la 142.4.b est atteinte — l'unité **meurt**, `base`
3 → 2, `trash` 0 → 1.

**Un fait de chemin de plus sur le runner** — `buffSpent`, lu de la file transitoire comme
`becameMighty` l'est depuis la task-25 et pour la même raison : un plateau d'arrivée ne distingue pas
« le compteur a été dépensé » de « il n'y en a jamais eu ». Le scénario en attend **1** pour **deux**
appels, ce qui affirme les deux moitiés de la 702.2.b d'un seul nombre — un `2` dirait qu'un compteur
unique a été dépensé deux fois, un `0` que rien ne s'est passé.

### Trouvé — ce que le cadrage ne prévoyait pas

**⚠️ n°1 — `spend_buff` NE PEUT PAS être une `ExecutableEffect`, et le handler n'est donc pas
écrit.** Le cadrage demandait « *le handler d'effet `spend_buff` dans `EffectExecutor`, cible unique
(355.8)* ». Trois faits mesurés l'en empêchent, et chacun suffirait :

1. **sa règle n'est pas une Game Action 4xx.** `ExecutableEffectTest::test_every_handler_cites_its_game_action()`
   exige `/^4\d\d$/`, et la 702.2.b vit dans « *700. Additional Rules* ». La 412 ouvre « *Types of
   Actions* » et énumère 413 à 444 : **Spend n'y figure pas**. C'est exactement le verdict que
   `modifier` a reçu à la tranche 2 de la task-23, pour la même raison, et affaiblir ce garde pour
   faire entrer un cas est ce que ce dépôt refuse ailleurs ;
2. **le dictionnaire lui refuse une cible.** `EffectDictionary.json` donne `targeting.required:
   false` à `spend_buff`, et la 704.1 le fonde (« *Buffs are counters, and thus are **not targeted**
   by spells and abilities* »), que la 355.10.c.1 redit depuis l'autre bout en citant précisément
   « *spend a buff to move a friendly unit* » — « *targets the friendly unit, but **not the
   buff*** ». Le dictionnaire fait autorité (`ExecutableEffectTest` le dit dans son propre docblock),
   donc `needsTarget()` vaudrait `false` ;
3. **conséquence directe, le handler serait AVEUGLE.** `EffectStep` refuse une instance **et** une
   `TargetRequirement` quand `needsTarget()` est faux (`assertCoherent()`, `named !== 0`), donc le
   pas ne porterait aucune unité et le handler n'aurait rien à dépenser.

**Ce que ça demanderait vraiment** est nommé : nommer l'unité est un **choix** parmi celles que le
siège contrôle (702.2.b.2), c'est-à-dire la machinerie de suspension de la tranche 7b appliquée à
des candidates **publiques** — un genre d'attente, un verbe `POST /action`, un `detail` de
projection, une politique CPU. C'est une tranche entière, et le cadrage annonçait « la plus petite
après la task-24 ».

**Le geste est donc livré sans appelant de résolution, et c'est ce que le ⚖️ n°1 a tranché** : son
premier appelant réel est le **coût** de la 357.2 (12 cartes du corpus, task-29), où le payeur nomme
l'unité et où la question du choix ne se pose pas de la même façon. L'option A a été retenue
précisément pour que ce coût-là « *se branche sur un geste qui existe* ».

**⚠️ n°2 — `Fae Dragon` ne retourne PAS au refus, et aucun chiffre ne bouge.** Le cadrage écrivait
« *refusées +1, déclencheurs neutralisés −1, la ligne `no_producer`* », par analogie avec les trois
émetteurs précédents. Mesuré :

- **`Fae Dragon` (sfd-101-221) est la SEULE écoutante de `buff_spent` au corpus** — un grep sur les
  1 180 artefacts, une carte, un `trigger.events: ["buff_spent"]` dont l'effet est un
  `create_token` ;
- **et elle est refusée depuis la tranche 3 de la task-23**, sous `targeting_effect:
  buff:determiner:up_to` — par son **autre** capacité, celle qui *pose* un compteur sur « *up to 4
  friendly units* » (355.13, `.agent/mesures.md#buff-sans-carte`).

Ce n'est pas un détail de comptage, c'est la **borne du cas 1 de `#grain-action`** : la vacuité ne
rend jouable qu'une carte dont le déclencheur inerte est le **seul** obstacle. Les trois émetteurs
précédents tombaient sur des cartes qui n'en avaient qu'un ; celui-ci tombe sur une carte qui en a
deux. **Un émetteur peut donc naître sans qu'aucun chiffre ne bouge**, et c'est la première fois que
ce dépôt peut l'écrire — `riftbound:effects:coverage --format=json` est **identique au byte près**
avant et après.

Le garde est daté : `RiftboundPlayableCardsTest` `#buff-spent-ne-bouge-rien` affirme le motif réel,
l'absence d'`inertTriggers`, et le déménagement de l'événement dans les deux enums. Il rougira le
jour où l'autre obstacle de cette carte tombera.

**⚠️ n°3 — aucun deck du corpus ne porte `Fae Dragon`**, donc la seconde paire CPU vs CPU que les
cinq remesures précédentes choisissaient « *pour la carte* » **n'existe pas**. Grep sur les 36
`Resources/Decks/*.txt`, zéro résultat. C'est dit plutôt que contourné.

**⚠️ n°4 — le bloc « Le fait » de ce dossier CITE DEUX RÈGLES QUI N'EXISTENT PAS, et c'est la
prémisse du ⚠️ n°1.** Relu ligne à ligne contre `document/RiftboundCoreRules_en_EN.md` :

| Ce que le cadrage écrit | Ce que le règlement écrit |
|---|---|
| `702.2. Buffs can be spent.` | « *Buffs can be **added or** spent.* » |
| `702.2.a. Spending a Buff is a Limited Action.` | « *To **Buff** a Unit, a player chooses a Unit and then places a buff on it…* » |
| `702.2.b.1. A Buff cannot be spent from a Unit that does not have one.` | « *…that does not have **a buff**.* » (sens identique) |
| `705. If a Unit leaves the Board…` | « *If a Unit leaves **play**, remove **all** Buffs from it.* », plus 705.1 sur la Champion Zone |
| Références : « 434 (Limited Actions) » | **434 est *Attach*.** Les deux types d'action sont la **410** |

La deuxième ligne est celle qui compte : **aucune règle ne dit que dépenser un Buff est une Limited
Action**, et c'est de cette phrase inventée que venait l'idée d'en faire une Game Action donc une
`ExecutableEffect`. Le règlement met la 702 dans « *700. Additional Rules* » et réserve les
« *Types of Actions* » de la 412 aux numéros 413-444 — d'où le ⚠️ n°1.

**Le bloc du cadrage est laissé tel quel** plutôt que corrigé en place, avec cette table en face :
c'est la discipline appliquée trois fois déjà dans `.agent/moteur.md` (`#une-action-enfin`,
`#became-mighty-relu`) — une citation fausse se **démentit datée**, parce que l'erreur est le
renseignement. Ce qu'elle apprend : une règle citée de mémoire dans un cadrage doit être re-grepée
avant d'en tirer une conséquence de structure.

### Mesuré

| | avant | après |
|---|---|---|
| `make test` | 1 718 (34 926 assertions) | **1 727** (34 989 assertions) |
| suite `engine` | 938 | **947** |
| `test-suites-check` | 1 718 = 938+195+497+88 | **1 727 = 947+195+497+88** |
| `make stan` | muet | **muet**, baseline inchangée (0 ligne) |
| `make cs` | 0 diff | **1 fichier réécrit** (`RefusalCode.php`, alignement du `case` ajouté), puis `cs-check` à 0 |
| `make db-e2e` | 114 / 15 / 20 / 108 pas | **114 / 15 / 20 / 108** — inchangés |

**`riftbound:effects:coverage`** — **rien ne bouge, et c'est le résultat** :

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 59 | **59** |
| refusées | 1 103 | **1 103** |
| déclencheurs neutralisés | 16 | **16** (`no_producer` **8**, inchangé) |
| chaque motif de refus | — | **inchangé, tête pour tête** |

Le cadrage attendait `18 / 58 / 1 104`, neutralisés `15`, `no_producer` `7`. Les vrais chiffres sont
ceux du tableau, et le pourquoi est le ⚠️ n°2.

**CPU vs CPU** — `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties, graines 1..30, base
jetable :

| | task-25 | task-26 |
|---|---|---|
| demi-tours | 17 / 52 / 29,2 / σ 9,6 | **identique** |
| victoires | 17 / 13 | **identique** |
| cartes jouées | 399 | **399** |
| taps | 1 918 | **1 918** |
| choix de cible | 33 | **33** |
| résolutions | 254 (`draw` 127, `deal_damage` 77, `kill` 50) | **identiques** |
| Burn Out | 0 | **0** |
| pas au total | 12 013 | **12 013** |

Suite **identique graine par graine** : `17,52,30,26,43,20,22,37,24,19,19,19,29,36,42,41,23,20,40,
30,37,17,23,34,44,32,36,21,22,20`. **Base de mesure supprimée.**

Ce zéro se lit comme celui de la tranche 3 de la task-23 et **non** comme celui de la task-24 : il
n'est pas structurel (une mesure CPU vs CPU verrait très bien un compteur dépensé — c'est un fait de
plateau, pas un clic humain), il est une **preuve de non-régression**. Une Game Action de plus n'a
bougé aucune partie parce que rien ne l'appelle encore.

### Écarté nommément

- **le handler d'effet `spend_buff`** — les trois raisons du ⚠️ n°1, et ce qui le débloquerait est
  une **attente** (un choix parmi les unités qu'on contrôle, 702.2.b.2), pas une ligne de plus dans
  `EffectExecutor`. `RiftboundEffectCompiler` n'a **pas bougé d'une ligne**, ce que le cadrage
  exigeait ;
- **`spend_buff` comme COÛT** (357.2, 12 cartes) — task-29, tranche 2, et c'est le premier appelant
  réel de `Buff::spend()` ;
- **la 426.1.b.2** (« *permission to be Buffed multiple times* ») — sans producteur, le booléen
  reste un booléen. Le jour où un effet l'accorde, c'est ce champ qui devient un compteur, et
  `spendBuff()` devient un décrément ;
- **« *if you spent a buff this turn* » comme condition** — `unsupported_node`, et rien de cette
  tranche ne l'approche : ce serait un fait du **passé** à retenir sur le plateau, la forme de
  `scoredThisTurn` (1.13) ou de `lastObservedMight` (1.19) ;
- **aucun scénario task-22 ni parcours Playwright neuf**, et la raison est plus forte que d'habitude :
  aucune carte du corpus n'atteint le geste, et aucune ne le pourra tant que le coût de la 357.2
  n'est pas écrit — un navigateur ne verrait donc rien, et la projection ne gagne aucun champ
  (`buffed` est servi depuis la tranche 3 et passe simplement à `false`) ;
- **aucune ligne de CSS, aucun JS, aucune montée de schéma.**

### À vérifier au merge

- **`make js-e2e` n'a pas été rejoué** (~7,5 min) : rien de cette tranche n'atteint le navigateur —
  aucun champ de projection, aucune ligne de `public/js/` — et `make db-e2e` remonte les quatre
  plateaux pré-montés aux mêmes comptes de pas (114 / 15 / 20 / 108), ce qui est la moitié qui
  pouvait bouger. C'est une prédiction, pas une mesure ;
- **le parcours `@long` n'a pas été rejoué** non plus : il déroule une partie CPU contre CPU sur
  `Lux` / `Garen`, dont la mesure est identique graine par graine, donc les mêmes 45 relances
  jusqu'à T46 sont attendues — même raisonnement, même statut de prédiction ;
- **l'environnement de ce worktree a demandé les mêmes artefacts dérivés que la task-25** :
  `riftbound:ast:generate` et `riftbound:index:build` après `make db-test` / `make db`. Sans le
  second, quinze tests de `DeckChainsControllerTest` échouent d'une façon qui ressemble à une
  régression et n'en est pas.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="spend-buff-remesure"></a>
**ET LE PENDANT EST ARRIVÉ LE 2026-08-25 — task-26, `buff_spent` (702.2.b), le SEPTIÈME émetteur.**
`Buff::spend()` retire le compteur que `place()` pose, et l'événement a quitté `UnemittedEvent` pour
`GameEvent` (6 émetteurs → **7**, 28 verdicts → **27**). C'est la seconde moitié de la 702.2 —
« *Buffs can be added **or spent*** » — et le miroir tient jusqu'au booléen : le cri suit le geste,
donc une unité **sans** compteur ne fait rien et ne crie rien (702.2.b.1, `GameEvent::BuffSpent`
`#pas-si-nu`).

**ET C'EST LE PREMIER ÉMETTEUR DU DÉPÔT QUI NE DÉPLACE AUCUN CHIFFRE. Mesuré :**

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 59 | **59** |
| refusées | 1 103 | **1 103** |
| déclencheurs neutralisés | 16 | **16** (`no_producer` **8**, inchangé) |
| tous les motifs de refus | — | **inchangés, tête pour tête** |
| listes de corpus | 26 / 33 | **26 / 33** |

Le rapport `--format=json` est **identique au byte près** avant et après.

<a id="duree-cpu-26"></a>
#### Ce que `spend_buff` y a changé — remesuré le 2026-08-25 (task-26)

**RIEN, et il n'y a qu'UNE paire cette fois** — c'est ce qui distingue cette remesure des cinq
précédentes, et c'est mesuré plutôt que choisi.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-25 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| task-26 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

Suite identique **graine par graine** (`17,52,30,26,43,20,22,37,24,19,19,19,29,36,42,41,23,20,40,
30,37,17,23,34,44,32,36,21,22,20`), 12 013 pas, et les trois effets résolus aussi (`draw` 127,
`deal_damage` 77, `kill` 50).

**Aucune SECONDE paire n'est mesurable, et c'est un fait du corpus** : les quatre remesures de la
task-23 et celle de la task-25 en choisissaient une « *pour la carte* » — le deck qui porte
`Discipline`, celui qui porte `Cleave`, celui qui porte les deux `Fiora`. Ici la carte serait
`Fae Dragon` (sfd-101-221), la seule écoutante de `buff_spent`, et **aucun des 36 decks du corpus ne
la porte** (grep sur `Resources/Decks/*.txt`, zéro résultat). Il n'y a donc pas de paire à choisir,
et le dire est la mesure.

**Ce zéro se lit comme celui de la tranche 3 de la task-23 et non comme celui de la task-24** : il
n'est pas structurel (une mesure CPU vs CPU verrait très bien un compteur dépensé, c'est un fait de
plateau et non un clic humain), il est une **preuve de non-régression** — une Game Action de plus
n'a bougé aucune partie parce que rien ne l'appelle encore. Le premier chiffre qui bougera est celui
de la task-29, quand le coût de la 357.2 fera dépenser des compteurs pour de bon.
