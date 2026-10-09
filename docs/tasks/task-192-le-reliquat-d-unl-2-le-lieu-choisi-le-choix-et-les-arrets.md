# Task 192 — Le reliquat d'UNL (2/3) : le lieu choisi, le choix enregistré, et les arrêts en résolution

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 12 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, sur la section
[`#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert)
de la 187 ; deuxième des trois tasks de reliquat, par mécanique ; part au merge de la 191. Règles inchangées :
code générique, numéros **relus dans le texte**, relevé d'entrée refait au lancement, refus nommé avec raison et
coût, ADR 0065, zéro JS, `riftbound:playbook:derive` en T5.

Cette task prend les groupes **2** (le Move vers un lieu choisi et la restriction de choix que la grammaire avoue)
et **4** (les arrêts en résolution) de la 187. Deux chantiers partagés y dominent : **une destination de Move
choisie sous contrainte** (449.1, 355.4) — Call to Battle, Maduli, Moonfall —, et **une contrainte entre deux
choix** (355.5, 355.16) — Smoke and Mirrors, Moonfall, Resonating Strike (VEN 195) — que la grammaire avoue
(`unrecordedRestriction`) au lieu d'écrire.

## Le fait — RELEVÉ (main `fff71b2e` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Call to Battle | 101 | `move:to:battlefield:chosen` | 182 | la désignation par l'adversaire en résolution (355.10.e) et la destination notée — partagé |
| Maduli the Gatekeeper | 144 | `conditional:comparison:right:stat_ref` | 184 | le filtre de Location de la 449.1, puis un comparateur à deux `stat_ref` |
| Moonfall | 198 | `choose:unrecorded_restriction` | 186 | un `namedCondition` « where you have units » (CardAst), puis le Move partagé |
| Smoke and Mirrors | 83 | `choose:unrecorded_restriction` | 182 | un champ CardAst (Location d'un rang antérieur exclue), une borne 355.16, un ÉCHANGE simultané de Locations |
| The List | 138 | `name_tag` | 183 | un choix dans le vocabulaire (763.1) mémorisé sur l'instance (schéma), un filtre de cible sur ce tag |
| Deceiver ×3 | 199, 235 | `optional:discard:suspends` | 186 | la grammaire du coût composé, une défausse dans un coût de résolution (un arrêt), « another unit there » |
| Iascylla | 50 | `delayed:applied:suspends:move` | 180 | **une task avec son schéma** : une identité d'item retardé (392), le lieu noté à l'inscription (390.5.c) |

Sept textes, neuf impressions.

## 1. La destination choisie (449.1, 355.4, 355.10.e, 420.2.a)

Un Move par effet dont la destination se **choisit** parmi un sous-ensemble de lieux — « a battlefield you
control » (Call to Battle), « an occupied enemy battlefield » (Maduli), « a battlefield where you have units »
(Moonfall, Resonating Strike). La 449.1 dit que la source du Move fixe la légalité de la destination ; la 355.4 que
la destination se choisit aux choix. La question de case existe (125, `location:…`) : lui donner un **filtre de
lieux** écrit dans l'artefact (`namedCondition` sur la destination — l'ajout CardAst de Moonfall), puis :

- **Call to Battle** : le second Move est accompli **par l'adversaire** (411.1) sur une unité **qu'il choisit en
  résolution** (355.10.e : pas une cible) vers **la destination du premier** (notée sur l'item) ;
- **Maduli** : la destination choisie entre dans une comparaison **entre deux montants dérivés** (sa Might contre la
  somme des Might ennemies au lieu choisi — `DerivedAmount` ×2, un comparateur `stat_ref` / `stat_ref`), lue à
  l'activation (377.2.b) ; « I can't be readied » : la `PassivePermission` d'interdiction de Ready (415) ;
- **Moonfall** : le lieu choisi, un Move optionnel « up to one » vers lui, un modificateur collectif.

## 2. La contrainte entre deux choix (355.5, 355.16, 811.1.d.2.a)

**Smoke and Mirrors** (et Resonating Strike, VEN 195, le même aveu) : la seconde cible est contrainte **par la
première** (« at a different location ») — un champ CardAst (la Location d'un rang antérieur, exclue ou exigée), une
borne `TargetRequirement` qui lit le choix antérieur (355.16, `boundRank()` 182), puis **l'échange simultané de
deux Locations** (la 433 de la 168 échange deux caractéristiques ; ici deux lieux — Zed, VEN 198, échange aussi).
Jouée depuis la face cachée, la 811.1.d.2.a cite la carte : la première au lieu caché, la seconde ailleurs.

## 3. Le choix enregistré — nommer (763, 763.1, 355.1)

**The List** : « As you play this, name a tag » est un **choix de l'étape 2** (355.1), pas un déclencheur de pose ;
son vocabulaire est **tous les tags** (763.1 : un tag qui existe sur une carte ou un jeton — `TagVocabulary`, 113),
mémorisé sur l'instance (schéma : `namedTag`), relu par l'activée comme filtre de cible. `Fallen Feline` (VEN 199,
nommer un **sort**, 762) et `Ivern, Friend to All` (185, `gainedTags`) sont ses voisins : écrire « nommer dans un
vocabulaire » pour X vocabulaire (tags, noms de cartes).

## 4. Les arrêts en résolution (383.3.a.3, 392, 390.5.c)

- **Deceiver** : UN coût optionnel **composé** en résolution (« discard 1 and exhaust me ») — la grammaire l'écrit en
  deux pas ; `ResolutionCost` (117) sait le oui / non et les ressources, pas une **défausse** (qui demande une
  désignation en main : un arrêt de plus, le modèle de l'arrêt `predict`) ; « there » est écrit `self` (grammaire) ;
  puis la Reflection copie **une autre unité du lieu** (la copie de la 181, `CopyOf`, avec une désignation en
  résolution — `Mirror Image` l'a eue par la 186).
- **Iascylla** : une **capacité retardée** (390.2) qui s'arrête pour son « you may » (383.3.a.3) — l'arrêt est clefé
  par l'instance d'un item, qu'une retardée n'a pas (392 : relire ce qu'une Delayed Ability est quand elle part) ;
  « this battlefield » noté à l'inscription (390.5.c). **Une identité d'item pour une capacité retardée** (schéma)
  : c'est le chantier le plus cher de la task ; `Sanction` et `Tornado Warrior` (VEN 195, 198 : « at end of
  turn ») et `Astral Heron` (195, une remise retardée) en profiteront.

## Ce qui existe (fichiers)

- la question de case (125), `location:…`, le Move optionnel ; `EachSeatMayInstruction` (171), l'action par siège (185) ;
- `DerivedAmount` (101, 121, 180), `PassivePermission` / `PassiveRestriction` (166, 171) ;
- `boundRank()` (182), `$awayFromSource` (183), l'échange 433 (168) ;
- `TagVocabulary` (113), `gainedTags` (185), `OptionChoiceShape` (148) ;
- `ResolutionCost` (117), l'arrêt `predict` et la reprise marquée (189), `CopyOf` (181) ;
- `DelayedInstruction` (160), `TriggerListener`, la capacité liée d'Ashe (185).

## Tranches

- **T1 — la destination choisie** : le filtre de lieux dans l'artefact et la question ; Moonfall, Call to Battle,
  Maduli.
- **T2 — la contrainte entre deux choix et le nom** : Smoke and Mirrors (avec Resonating Strike si le même code la
  porte — la constater, VEN), The List.
- **T3 — les arrêts** : Deceiver, Iascylla.
- **T4 — la mesure** : couverture globale ET par Set ; Lux / Garen identique attendu (série de référence) ;
  `Leblanc Tempo Primer` / Garen (Deceiver), `Vex Champion Deck` / Garen (Iascylla) ; parties scénarisées pour les
  autres ; 0 gel.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, playbooks ; le relevé d'UNL
  restant pour la 193.

## Sortie attendue

−7 textes UNL (9 impressions) : UNL ~18 → ~9. Schéma attendu (le tag nommé ; l'identité d'une capacité retardée)
— un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue et un coût déjà nommé.

## Livrée

Worktree `agent-a425e94bac610b24f` (branche `worktree-agent-a425e94bac610b24f`), **opus-moteur**, 2026-10-08, sur `main`
`f71abe45` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `f71abe45` avant toute chose).
**Cinq textes d'UNL entrent sur les sept du cadrage (cinq impressions sur neuf) : UNL refusées 22 → 18**, et trois cartes
d'autres Sets entrent par le même code — `Shadow Dash` et `Resonating Strike` (VEN), `Cataclysm` (RAD) ; couverture
210 / 913 / 215 → **216 / 914 / 208** ([`#couverture-192`](#couverture-192)). CardAst **2.170** (`notAtLocationOf`, et
« *occupied* » écrit par ce qui occupe la case) ; **aucun schéma d'état, donc aucun ADR** (écart n°2). Commits
`ae8303e8` (T1-T2), `47a870bc` (T3), puis T4-T5. **Trois textes gardent un refus nommé** — `The List`, `Deceiver` ×3,
`Iascylla` ([`#ecarts-192`](#ecarts-192)).

- **T1 — la destination choisie.** UN filtre de lieux, `LocationFilter` (`Game/Effect/`) : le contrôleur d'un
  Battlefield (lu sur le Battlefield, jamais sur son carton) et ce qui l'occupe (170.11.a). Il est lu à DEUX endroits —
  la destination d'un Move (`EffectStep::$destinationFilter`, par `EffectExecutor::destinationsForStep()`, la question
  de la 449.1) et un Battlefield DÉSIGNÉ (`TargetRequirement::$battlefieldIs`, par `RiftboundTargetView`, 355.5) ;
  `RiftboundEffectCompiler::locationFilterOf()` le lit une fois pour les deux (`#un-battlefield-filtre`,
  `#le-battlefield-designe-filtre`). La grammaire écrit « *occupied* » par `containsFilter: {cardTypeIds: [unit]}` —
  `lacksNamedConditions: [is_open]` admettait une case vide contrôlée (`ActionEffectParser`) — et « *Choose a battlefield
  WHERE YOU HAVE UNITS* » par le `containsFilter` que le Move écrivait déjà (`SequenceEffectParser::
  recordChosenPlaceQualifier()`). **`Moonfall`** : le Battlefield désigné, le Move « *up to one* » vers lui, le
  modificateur sur « *enemy units there* ». **`Call to Battle`** : la destination « *a battlefield you control* » ; la
  destination liée est inscrite au rang du Move (`push()`), et « *Then, choose an opponent. They move a unit they
  control to the same battlefield* » est l'arrêt par siège de `Cull the Weak` pour un Move — l'adversaire désigne en
  résolution (355.10.e, 411.1), une unité déjà à la destination n'est pas offerte (355.4.a, `awayFrom`), et elle va là
  où la première est arrivée (`RiftboundEffectCompiler` `#ladversaire-deplace-le-sien`, `EffectExecutor`
  `#un-siege-deplace-le-sien`). **`Maduli the Gatekeeper`** : la destination « *an occupied enemy battlefield* », et
  « *if my Might is greater than the total Might of enemy units there* » est `MightAgainstDestination` — deux montants
  dérivés, lus à la case NOMMÉE juste avant le Move (359.3.f.2, `EffectStep` `#la-condition-de-la-destination`,
  `RiftboundEffectCompiler` `#la-condition-lit-la-destination`) ; « *I can't be readied* » se lisait déjà (task-100).
- **T2 — la contrainte entre deux choix.** **`Smoke and Mirrors`** : « *another unit you control AT A DIFFERENT
  LOCATION* » est `notAtLocationOf` (CardAst 2.170, « *another* » réaimé sur la première cible), lu par
  `TargetRequirement::$notAtLocationOfStep` ; la 355.16 tient la première cible par `colocated` (`boundRank()`), et la
  seconde n'est pas bornée au Battlefield caché (`admitsALocationBound()`, la 811.1.d.2.a cite la carte). « *If at least
  one of them has [Temporary], move each to the other's location* » est UN pas qui échange deux désignés
  (`EffectStep::$exchangesWithStep`, `$exchangeRequires`), le mot-clef lu par `KeywordsResolver::has()` à l'exécution
  (816.3). **`Resonating Strike`** (VEN) entre par le même code. **`The List` n'entre pas** (écart n°3).
- **T3 — les arrêts** : aucun code ; `Deceiver` ×3 et `Iascylla` gardent leur refus (écarts n°4 et n°5).
- **T4 — la mesure** ([`#cpu-192`](#cpu-192)).
- **T5 — la documentation**, et [le relevé d'UNL restant](#unl-restant-192) pour la 193.

<a id="ecarts-192"></a>
### Écarts au cadrage, nommés

1. **Un commit de code pour T1 et T2** : les deux tranches partagent le compilateur, la vue des cibles et le fichier de
   test (`ae8303e8`) ; T3 n'a pas de code (`47a870bc`, un test des refus et une citation corrigée).
2. **Aucun schéma d'état, donc aucun ADR** (le 0121 n'est pas consommé) : les deux schémas attendus étaient le tag nommé
   de `The List` et l'identité d'une capacité retardée d'`Iascylla`, et aucune des deux n'entre. Ce qui bouge est
   l'artefact, CardAst **2.169 → 2.170** : sept artefacts réécrits (`Smoke and Mirrors`, `Moonfall`, `Maduli`,
   `Resonating Strike`, et « *occupied* » sur `Dauntless Vanguard`, `Deadbloom Predator`, `Cataclysm`).
3. **`The List` n'entre pas** (`unsupported_node: name_tag`, inchangé). « *As you play this, name a tag* » est un choix
   de l'étape 2 (355.1) dont les options sont TOUT le vocabulaire de la 763.1, mémorisé sur l'instance quand la gear
   entre au Board, puis relu par l'activée comme filtre de cible. Le moteur n'a aucune question de finalisation sur un
   vocabulaire (`ModeQuestion` porte des modes à effets, pas des valeurs) ; la poser demande une question au moment de
   jouer (une forme d'identifiant d'action, son offre et sa garde), la valeur portée par l'item puis par l'instance (un
   schéma d'état), un filtre de cible qui la lit sur la source, et une politique CPU qui nomme (un aveu, ADR 0065).
   Coût : une tranche de grammaire (la 355.1 en choix et non en déclenchée) et une task de moteur avec son schéma.
   Jouée sans cela, la carte nommerait au hasard ou en résolution — FAUX.
4. **`Deceiver` ×3 n'entre pas** (`unsupported_node: optional:discard:suspends`, inchangé). Les trois chantiers de la
   186 restent entiers : la grammaire écrit « *you may discard 1 and exhaust me to …* » en DEUX pas (un `optional` de
   défausse, puis une porte d'épuisement obligatoire) et non en UN coût composé ; la défausse dans un coût optionnel
   demande une désignation en main que `ResolutionCost` ne pose pas ; « *there* » est écrit `self` ; et « *a copy of
   another unit there* » demande la désignation de la source de copie. Aucun n'a été écrit.
5. **`Iascylla` n'entre pas** (`unsupported_node: delayed:applied:suspends:move`, inchangé). Relu : la 392 dit qu'une
   Delayed Ability n'est associée à aucun permanent — l'arrêt d'une résolution est clefé par l'instance d'un item
   (`SuspendedResolution`), qu'une retardée n'a pas ; « *this battlefield* » est la Location où elle a tenu (383.4.d), à
   noter quand la retardée est générée. La **390.5.c** que le cadrage cite porte sur les Delayed LINKED Abilities (390.5),
   ce que cette carte n'est pas : c'est une Delayed Trigger (390.2). Coût inchangé : une task avec son schéma.
6. **Les numéros relus** : la **449.1**, la **355.4** et la **355.4.a** ; la **170.11.a** (« *occupied* » = une unité
   présente — la 170.11.c fait d'« *open* » les DEUX moitiés, d'où l'erreur de grammaire corrigée) ; la **199.1** ; la
   **355.5**, la **355.10.e**, la **355.16** et la **411.1** ; la **811.1.d.2.a** (son exemple est `Smoke and Mirrors`) ;
   la **420.1** et la **816.3** ; la **355.1**, la **763** et la **763.1** ; la **383.3.a.3**, la **383.4.d**, la **392**, la **390.2**
   et la **485** (Duel). La **377.2.b** citée pour `Maduli` (« *lue à l'activation* ») ne s'applique pas : elle porte sur une
   condition d'UTILISER une activée (« *use only while* »), et la carte pose un « *if* » sur l'instruction — la règle qui
   décide est la **359.3.f.2** (« *checked on execution of the instruction* », dont l'exemple est un Move vers « *an
   occupied enemy battlefield* »). La **433** (Swap) n'est pas l'échange de `Smoke and Mirrors` : elle échange deux
   valeurs numériques ; deux Locations s'échangent par deux Moves (420.1), la forme de `Tideturner`. La **359.3.f.4**
   d'abord citée pour la condition de `Maduli` est corrigée en 359.3.f.2 (`47a870bc`). 101, 121, 180, 166, 171, 182,
   183, 168, 113, 185, 148, 117, 189, 181, 160 et 125 sont des numéros de TASK.
7. **« *Occupied* » était faux dans l'artefact** (constaté, corrigé) : `lacksNamedConditions: [is_open]` sous `enemy`
   n'excluait rien (une case contrôlée par l'adversaire n'est jamais « *open* »). `Dauntless Vanguard` et `Deadbloom
   Predator` (la permission « *play me to an occupied enemy battlefield* ») gardent leur lecture : le moteur lisait déjà
   le bon état (`PlayPermissions::isAnOccupiedEnemyBattlefield()`), seul `OptionalPlayShape` relit la forme neuve.
8. **Entrées par le code générique, constatées** : `Shadow Dash` (VEN, « *to a battlefield where you have units* »),
   `Resonating Strike` (VEN, « *a battlefield you control and a unit you control at a different location* »),
   `Cataclysm` (RAD, « *to an occupied enemy battlefield* » — Set partiel non vérifié, non écrit exprès). Aucune n'est
   écrite pour elle-même.
9. **`Call to Battle` en Duel** : « *choose an opponent* » n'a qu'une réponse (485), et l'arrêt par siège est celui
   des adversaires (`onlyOpponentsDesignate`) ; le rang de la désignation du joueur n'est pas relu.
10. **`Maduli` : une case où la comparaison échoue reste offerte** — c'est une réponse dont le Move n'a pas lieu, ce
    que la carte dit ; la 355.16 n'interdit pas un choix qui rend l'instruction sans effet.
11. **Le relevé des listes** corrige le cadrage : `Leblanc Tempo Primer` joue `LeBlanc, Deceiver` et `Vex Champion
    Deck` joue `Iascylla` — deux cartes qui restent refusées ; **`Shen Champion Deck`** joue `Shadow Dash` et
    `Resonating Strike` (VEN, entrées par le même code), donc c'est la paire qui bouge. Aucune liste ne joue `Call to
    Battle`, `Maduli`, `Moonfall`, `Smoke and Mirrors` ni `The List` : elles ont leurs parties scénarisées
    (`UnleashedRemainderChosenPlacesTest`).

<a id="mesures"></a>
## Mesures

<a id="releve-192"></a>
### Le relevé d'entrée — `main` `f71abe45`, avant toute ligne de code

`make effects-coverage` : **210 / 913 / 215** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 43 / 99, SFD 45 / 243 / 0, **UNL 45 / 221 / 22**, VEN 21 / 122 / 94. Les neuf
impressions du cadrage sont refusées sous les noms du cadrage, à l'identique.

<a id="couverture-192"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`f71abe45`) | 210 | 913 | 215 |
| après | **216** | **914** | **208** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 43 / 99 | **7 / 43 / 98** |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 45 / 221 / 22 | **48 / 222 / 18** |
| VEN | 21 / 122 / 94 | **23 / 122 / 92** |

Comparaison carte à carte des deux `var/set-coverage.json` : **7 lignes changent** — `Call to Battle`, `Moonfall`,
`Smoke and Mirrors` (avec effet), `Maduli the Gatekeeper` (sans effet : une activée), `Shadow Dash`, `Resonating
Strike` (VEN, avec effet), `Cataclysm` (RAD, avec effet). Aucune autre. Artefacts CardAst : **7** diffèrent de la base
(`ogn-161-298`, `rad-084-167`, `sfd-093-221`, `unl-083-219`, `unl-144-219`, `unl-198-219`, `ven-034-166`), aucun autre ;
`report-unresolved` : 84 diagnostics avant et après (tous RAD).

<a id="cpu-192"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `ae8303e8` (T3 ne change que des commentaires), « avant » REJOUÉ dans le worktree sur le code de
`f71abe45` (`git checkout f71abe45 -- src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast
src/Plugin/Riftbound/Resources/Schema`, artefacts et index régénérés, `cache:clear --no-debug`, puis `git checkout HEAD
-- …` et régénération), base de dev de la stack du worktree. Graine par graine : la série des demi-tours (`Par graine`) ;
les gestes `play:` des cartes de la task relus dans `session_decisions` (les parties « après »).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence | aucune carte de la task |
| Shen Champion Deck | 9-21, 17 381, 918 | **6-24, 16 895, 923** | 3, 7, 9, 14, 23, 24, 27 (sept) | `Shadow Dash` (VEN) jouée sur 17 graines, `Resonating Strike` (VEN) sur 5 (10, 11, 18, 21, 23) — 21 graines au total ; les sept déplacées en sont toutes |
| Leblanc Tempo Primer | 5-25, 18 878, 1 199 | **5-25, 18 878, 1 199** | aucune | `LeBlanc, Deceiver` reste refusée (écart n°4) |
| Vex Champion Deck | 2-28, 15 563, 892 | **2-28, 15 563, 892** | aucune | `Iascylla` reste refusée (écart n°5) |

Séries « Shen » : avant `15,18,22,23,16,21,21,17,20,30,21,21,16,19,19,17,24,24,17,21,17,18,25,23,21,22,25,17,19,20`,
après `15,18,21,23,16,21,19,17,18,30,21,21,16,18,19,17,24,24,17,21,17,18,19,19,21,22,16,17,19,20`. Le bilan recule de
trois victoires : la mesure ne juge pas ce que la paire vaut, elle dit que deux cartes qui n'étaient jamais jouées le
sont désormais par une politique (`deck_plan`) qui ne les pèse pas.

**0 gel sur 210 parties** (« Terminées 30/30 » et « sans gagnant : 0 » partout : 90 avant, 120 après). Une première
passe « après » sans `--no-debug` a épuisé les 2 Go de mémoire (le journal du mode debug, pas le moteur) : rejouée avec
`--no-debug`, la discipline de la 191. `Call to Battle`, `Maduli`, `Moonfall`, `Smoke and Mirrors` et `Cataclysm` ne
sont dans aucune liste : les quatre premières ont leur partie scénarisée (`UnleashedRemainderChosenPlacesTest`, avec
`Resonating Strike`).

<a id="gardes-192"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 195 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 189 à l'entrée, +6 (`UnleashedRemainderChosenPlacesTest` : quatre parties scénarisées, `Resonating Strike` constatée, les trois refus tenus) ; recensements tenus à jour (`RiftboundPlayableCardsTest` : +`Call to Battle` dans la liste jouable avec une unité et dans les sorts ciblés ; `UnleashedRanksHundredFortyFourToHundredSixtyThreeTest` : `Maduli` quitte la liste des refus) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 195 = somme des suites) |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR inchangé (121, aucun ADR neuf) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (décision Raulnet du 2026-10-08 : l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="unl-restant-192"></a>
## Ce qu'UNL laisse ouvert après la 192 — le cadrage d'entrée de la 193

**18 impressions refusées sur 288, 14 noms.** Les trois de cette task qui n'entrent pas sont en tête, avec la raison
relue ici ([`#ecarts-192`](#ecarts-192)) ; les autres gardent les raisons et les coûts de
[`#unl-restant-191`](task-191-le-reliquat-d-unl-1-les-liaisons-entre-pas-et-les-couts.md#unl-restant-191).

| Carte | Refus | Task | Raison / coût |
|---|---|---|---|
| `The List` (138) | `unsupported_node: name_tag` | à cadrer | le choix de l'étape 2 sur le vocabulaire de la 763.1, la valeur sur l'instance (un schéma), un filtre de cible qui la lit, une politique CPU qui nomme (écart n°3) |
| `Deceiver` ×3 (199, 235) | `unsupported_node: optional:discard:suspends` | à cadrer | le coût composé en résolution (grammaire), la défausse dans un coût optionnel (un arrêt), la source de copie désignée (écart n°4) |
| `Iascylla` (50) | `unsupported_node: delayed:applied:suspends:move` | à cadrer | une identité d'item retardé et le lieu noté à l'inscription — une task avec son schéma (écart n°5) |
| `Death from Below` (186) | `unsupported_node: conditional:comparison:stat:might:target_binding` | à trancher | le rejeu « *from your trash* » pendant la résolution, le sort étant sur la Chain (351.2) |
| `Undying Loyalty` (168) | `unsupported_node: cost_modifier:condition:unrecorded` | 193 | un nœud CardAst lié en avant, une remise lue avec l'item à l'étape 3 |
| `Curtain Call` (182) | `unsupported_ability: additional_cost:repeat:instances` | 193 | l'offre en combinaisons, le mode par exécution |
| `Syndra, Transcendent` (146) | `unsupported_keyword: grant_keyword:repeat` | 193 | le coût capturé, une passive du Board lue par l'offre, les combinaisons |
| `Jhin, Meticulous Killer` ×2 (89) | `unsupported_ability: static:cost_gated` | 193 | inchangé |
| `Dancing Grenade` (20) | `unsupported_effect: play:source:controller_of_binding` | 193 | inchangé |
| `Bone Skewer` (139) | `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 193 | inchangé |
| `Cursed Sarcophagus` (148) | `unsupported_field: banish.fromZone` | 193 | inchangé |
| `Lotus Trap` (13) | `unsupported_effect: double:attribute:none` | 193 | inchangé |
| `Zilean, Time Mage` (86) | `unsupported_ability: replacement:card_played` | 193 | inchangé |
| `Elder Dragon` ×2 (118) | `unsupported_ability: static:lethal_damage_override` | 193 | inchangé |

Somme : 14 noms, 18 impressions (`Deceiver` ×3, `Jhin` ×2, `Elder Dragon` ×2). Ce que la 193 peut réemployer : l'arrêt
par siège pour un Move (`#un-siege-deplace-le-sien` — `Bone Skewer` fait jouer l'adversaire, pas bouger) et le filtre de
lieux (`#le-filtre-de-lieux`) ; `The List`, `Deceiver` et `Iascylla` demandent chacun un cadrage à part.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — trois sections au présent :
  `#le-filtre-de-lieux` (`LocationFilter`, lu par la destination d'un Move et par un Battlefield désigné),
  `#la-condition-de-la-destination` (`MightAgainstDestination`, lue à la case nommée) et `#echanger-deux-designes`
  (deux désignés échangent leurs Locations sous un mot-clef).
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#un-siege-deplace-le-sien` (l'arrêt
  par siège pour un Move vers la case d'un rang).
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#ailleurs-que-le-designe` (`notAtLocationOfStep`, la 355.16 et la
  811.1.d.2.a) ; `MOTEUR_INDEX.md` régénéré.
- `docs/rules-citations.md` — régénéré en dernière écriture.
