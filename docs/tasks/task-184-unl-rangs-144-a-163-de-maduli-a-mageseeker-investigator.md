# Task 184 — UNL, rangs 144 à 163 : de Maduli the Gatekeeper à Mageseeker Investigator

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, sixième task)**, part au merge de la 183. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

Cette task est **celle du Standard Move** (144) : un battlefield-jeton qui l'étend (Baron Pit), un
coût appliqué qui le taxe (Mageseeker), une interdiction de Move (Vex), et un Move activé sous
condition de Might (Maduli).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement — la 180 a pu faire entrer Bandle Soldier)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Maduli the Gatekeeper | 144 | unité | `unsupported_node` | `conditional:comparison:right:stat_ref` | — |
| Pyke, Returned (×2) | 145 | unité Champion | `trigger_subject_unknown` | `filtered/unrecorded` | Teemo Turbo Tempo |
| Syndra, Transcendent | 146 | unité Champion | `unsupported_keyword` | `grant_keyword:repeat` | — |
| Baron Nashor (×3, dont 238) | 147 | unité | `unsupported_node` | `create_token:battlefield` | Vex Spiderlings, Baron Do Mf Things, Teemo Turbo Tempo |
| Cursed Sarcophagus | 148 | gear | `unsupported_field` | `banish.fromZone` | — |
| Vex, Apathetic (×2) | 150 | unité Champion | `trigger_subject_unknown` | `any/unrecorded` | Kennen Draft, Vex Champion Deck, Zed Lex 1, Vex Spiderlings |
| Bandle Soldier | 151 | unité | `unsupported_ability` | `static:level:replacement` | — |
| Crimson Pigeons | 154 | unité | `unsupported_ability` | `static:target:self` | Vi Champion Deck |
| Loyal Poro | 156 | unité | `unsupported_node` | `conditional:look_back` | Shen Champion Deck, Vi Champion Deck |
| Mageseeker Investigator | 163 | unité | `unsupported_ability` | `static:applied_cost` | Vi Champion Deck |

Dix textes, quinze impressions ; sept sont jouées par une liste de référence.

## 1. Maduli the Gatekeeper — « *I can't be readied. [Chaos]: Move me to an occupied enemy battlefield if my Might is greater than the total Might of enemy units there.* » (415.1, 377.2.b, 420.2.a, 355.4)

Deux textes : une interdiction (« can't be readied » — une restriction sur l'action Ready, 415, à
relire : relever si une `PassivePermission` sait **interdire** une action sur soi) et une activée
dont la **destination** est contrainte par une comparaison entre la Might de la source et la somme
des Might ennemies au lieu (355.4 : la destination se choisit aux choix ; 377.2.b : la condition
borne l'activation). `DerivedAmount` sait sommer une Might (101) ; la comparaison **entre deux
montants dérivés** manque (`comparison:right:stat_ref`). Une unité qui ne se redresse jamais
n'attaque qu'une fois : c'est le sens de la carte.

## 2. Pyke, Returned — « *[Hidden]. [Backline]. Once each turn, when an enemy unit dies while I'm at a battlefield, play a Gold gear token exhausted.* » (383.1.b, 371, 187.5, 184.1)

Un déclencheur **limité** (« once each turn » sur une déclenchée — relire la 383.1.b et ce qu'une
limite d'usage d'une déclenchée veut dire, par opposition à la 371 qui parle des remplacements),
sous condition de lieu de la source. Le Gold existe (166, 187.5) ; « exhausted » contraire au défaut
(184.1). `trigger_subject_unknown` : le sujet « an enemy unit » avec la clause « while I'm at a
battlefield » n'est pas lu. Une liste.

## 3. Syndra, Transcendent — « *While I'm in a showdown, your spells have [Repeat] [2][Chaos].* » (820.1.c, 820.4, 477.2.a, 308.1)

Un **octroi de `[Repeat]`** (820.4 : avoir Repeat est une caractéristique, donc octroyable, couche
2) aux sorts du contrôleur **tant que la source est dans un Showdown** (308.1). Le `[Repeat]` en
ressources existe (42) ; ce qui manque est un mot-clef à coût accordé par une passive à des cartes
**hors du Board** (en main, 366.2.a : s'applique d'où la carte se joue). Écrire l'octroi pour X (un
mot-clef à valeur quelconque).

## 4. Baron Nashor — « *As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. — I can't be chosen by enemy spells and abilities. — Other friendly units have +2 [M].* » (187.9, 369.3, 757, 757.1, 144.4)

Trois textes. **Un Battlefield-jeton ajouté au Board** (187.9) : un **sixième lieu** — le Board de
ce moteur a un nombre de battlefields fixé à la mise en place (`Boardgame::$battlefields`,
`setBattlefields()` de la 179) ; l'ajouter en jeu est un **schéma** (un lieu de plus, son contrôleur
nul, « *Units can move here from anywhere* » : une permission de Standard Move qui lève la 144.4
pour cette destination). « If you do, I enter there » : un Replacement d'entrée vers ce lieu
(369.3). « Can't be chosen » : la 757 (`Untargetable`, relever si la 128 l'a écrit). Le +2 aux
autres existe (`FriendlyGrant`). Trois listes — la carte qui déplace le plus de graines.

**⚖️ n°1 — le Baron Pit.** A : un Battlefield de plus dans l'état (schéma, ADR), ajouté **une fois**
(« if it's not there already »), qui reste jusqu'à la fin de la partie, avec sa permission de Move ;
l'écran a un lieu de plus à dessiner — remontée `plateau.md`, zéro JS. B : les trois textes
compilés sauf le premier (refus nommé `create_token:battlefield`), Baron entre en base. **A — tranché
par Raulnet le 2026-10-06** : sans le Pit, Baron est une autre carte.

## 5. Cursed Sarcophagus — « *When you play this, banish all units from your trash. [E]: Play a unit banished with this. (You must pay its costs.)* » (127.1, 349, 383.4.a.1)

Bannir **depuis le Trash** (`banish.fromZone`) — le Banish existe depuis une zone du Board ; la zone
d'origine manque. « Banished with this » : la marque `banishedBy` existe (170, schéma 1.74) ; jouer
depuis le Bannissement **en payant** est une origine de jeu de plus (après le Trash de la 179).

## 6. Vex, Apathetic — « *[Deflect]. When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't move it this turn.* » (809.1.c, 383.4.a, 423.1, 144, 420.2.a)

Un déclencheur sur le jeu **par l'adversaire** (sujet `any` : « an opponent plays a unit », filtré par
le lieu de la source), un Stun, puis une **interdiction de Move** sur cette unité pour le tour —
une restriction par instance au registre du tour (Standard Move ET Move par effet ? relire 144 et
420 : « can't move it » vise ce que l'adversaire fait mouvoir). Quatre listes.

## 7. Bandle Soldier — « *[Level 3][>] I enter ready.* » (824, 369.3)

Le Replacement d'entrée sous Level, écrit par la 179 (Scorchclaw) : relever au lancement si la
carte est déjà entrée ; sinon nommer pourquoi (le `static:level:replacement` seul, sans passive).

## 8. Crimson Pigeons — « *I have +2 [M] while I'm attacking with another unit.* » (364.3.a, 459)

Une passive sur soi conditionnée par **l'état de Combat de la source** (attaquante) et la présence
d'une autre unité attaquante amie — la 740.2.a inversée. `static:target:self` dit que la passive
« I have » conditionnelle n'est pas lue ; `Wily Newtfish` (182) ouvre le même chemin. Une liste.

## 9. Loyal Poro — « *[Deathknell][>] If I didn't die alone, draw 1.* » (808.1.c, 740.2.a, 359.3.f.4)

Un Deathknell sous condition **regardant en arrière** (`look_back`) : « alone » s'évalue **au moment
de la mort** (359.3.f.4 : l'information d'un déclencheur se lit depuis le déclencheur lui-même), pas
à la résolution — les faits de la mort au registre doivent porter la population du lieu à cet
instant. Deux listes.

## 10. Mageseeker Investigator — « *Opponents must pay [A] for each unit beyond the first to move multiple units to my battlefield at the same time.* » (204.4, 144.3, 144.3.c)

Un **coût appliqué** (204.4 : « must » devant une action) sur le Standard Move **simultané** de
plusieurs unités (144.3) vers le lieu de la source, par l'adversaire : N−1 Power. `CostResolver`
sait les coûts de jeu ; un coût appliqué à un **Move** est neuf (relever si l'offre `move:` sait
porter un coût au-delà de l'exhaust). Une liste.

## Ce qui existe (fichiers)

- `Boardgame::$battlefields` / `setBattlefields()` (179), `Battlefield.php`, le Standard Move ;
- `FriendlyGrant`, `PassivePermission` / `PassiveRestriction` (166, 171), `Untargetable` (128) ;
- `DerivedAmount` (101, 121), `TurnLedger`, `EventFacts` ;
- le Gold (166), `CreateToken`, `banishedBy` (170), `AlternatePlayCost` (179) ;
- `[Repeat]` en ressources (42), `KeywordsResolver`, `CostResolver` ;
- le Replacement d'entrée sous Level (179), `[Deflect]` (42).

## Tranches

- **T1 — les passives et les conditions** : Crimson Pigeons (n°8), Loyal Poro (n°9), Maduli
  (n°1), Bandle Soldier (n°7).
- **T2 — les déclencheurs et les octrois** : Pyke (n°2), Vex (n°6), Syndra (n°3), Cursed
  Sarcophagus (n°5), Mageseeker (n°10).
- **T3 — le Baron Pit** : Baron Nashor (n°4, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Baron Do Mf Things` / Garen et
  `Teemo Turbo Tempo` / `Voilbear Dragon Storm` (Baron, Pyke), `Vex Champion Deck` / Garen et `Zed
  Lex 1` / Garen (Vex), `Vi Champion Deck` / Garen (Pigeons, Loyal Poro, Mageseeker) ; combien de
  parties voient le Baron Pit ; 0 gel ; chaque déplacement **expliqué par la carte** ;
  `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 185.

## Sortie attendue

−10 textes UNL (15 impressions). Schéma attendu (le Baron Pit ; l'interdiction de Move par
instance) — un numéro, un ADR.

## Livrée

Worktree `agent-ad0e7da69ce76abeb` (branche `worktree-agent-ad0e7da69ce76abeb`), **opus-moteur**, 2026-10-06, sur
`main` `583d12a8`. **Sept textes entrent sur dix, onze impressions : UNL refusées 65 → 54** ; couverture 204 / 872 / 261
→ **204 / 883 / 250** ([`#couverture-184`](#couverture-184)). **Schéma d'état 1.80 → 1.81** (le Baron Pit,
[ADR 0116](../adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md)), CardAst inchangé (2.168) ; treize artefacts
réécrits par la grammaire (écart 5). Commits `3e6eb9c1` (T1), `4ea51a50` (T2), `257b1166` (T3), puis T4-T5. **Trois
textes gardent leur refus nommé** — `Maduli the Gatekeeper`, `Syndra, Transcendent`, `Cursed Sarcophagus` (écart 1).

- **T1 — les passives et les conditions.** `Crimson Pigeons` : le « *while* » placé APRÈS l'accord est lu
  (`StaticAbilityParser::splitTrailingCondition()`, 364.3.a, seulement quand la condition est reconnue), et « *attacking
  with another unit* » s'écrit `is_attacker` sur la source ET une existence d'une autre unité amie attaquante (464.2.c) ;
  la portée `self` entre sous cette condition lue (`PassiveAbility` `#self-sous-condition`). `Loyal Poro` : « *If I
  didn't die alone* » se lit sur la note prise à la mort (808.1.d.3 / 740.2.a, `NotedAtDeparture::accompanied()` — une
  note PRISE qui n'a pas constaté la solitude). `Bandle Soldier` : « *[Level 3][>] I enter ready* » est écrit par la
  grammaire comme le Replacement d'entrée de `Scorchclaw` (369.3 / 824.1.b.1 — la condition du niveau rejoint
  `watchedEvent.filters`), donc lu par le même lecteur.
- **T2 — les déclencheurs et le coût appliqué.** Une condition reconnue dans la clause d'un déclencheur (« *while I'm at
  a battlefield* », 383.2.a.1) est retirée du span avant la lecture du sujet : `Pyke` garde « *an enemy unit dies* » à un
  lieu `any`, `Vex, Apathetic` retrouve « *an opponent plays a UNIT* ». `Pyke` : « *Once each turn* » (383.3.e.1) —
  `TriggerListener::$perTurn`, compté par le détecteur au registre du tour sous la clef des activées bornées (377.2.b),
  noté au départ ; un « *you may* » en tête garde un refus (`use_restriction:optional`). `Vex` : le Stun et la
  permission de Move retirée (task-76) se posent sur l'objet du fait. `Mageseeker Investigator` : un coût appliqué (204.4)
  au Move SIMULTANÉ (144.3), que ce moteur n'offre pas, n'est jamais dû (`AppliedCostShape`).
- **T3 — le Baron Pit** (⚖️ n°1, A) : la grammaire écrit « *As you play me, add the Baron Pit …* » en Replacement
  d'entrée (`entered_board`, 369.3) ; `EntryLocationTokenShape` en tire le nom du jeton (`unl-t01`), et
  `PlayCard::enterTheBoard()` (`#le-lieu-ajoute`) AJOUTE le Battlefield-jeton (`Boardgame::addBattlefield()`, en queue,
  sans contrôleur, possédé par son créateur) et y fait entrer l'unité ; Contested s'applique (190.3.a.1). La permission
  « *Units can move here from anywhere* » (187.9 / 144.4, task-100) a son premier producteur.
- **T4 — la mesure** ([`#cpu-184`](#cpu-184)).
- **T5 — la documentation** ci-dessous et le [relevé d'UNL restant](#unl-restant-184) pour la 185.

### Écarts au cadrage, nommés

1. **Trois textes n'entrent pas**, et ce qui les débloquerait :
   - `Maduli the Gatekeeper` (`conditional:comparison:right:stat_ref`) — « *[Chaos]: Move me to an occupied enemy
     battlefield if my Might is greater than the total Might of enemy units there* » : la destination se choisit aux
     choix (355.4) parmi les Battlefields ennemis occupés — la question de la 449.1 avec un filtre de Location, refusée
     sous `move:to:battlefield:chosen` (`Call to Battle`) — et la condition compare deux montants dérivés dont le second
     se lit à la Location CHOISIE. Il faudrait le filtre de Location de la 449.1 puis un comparateur à deux `stat_ref` ;
     « *I can't be readied* » se lit déjà (task-100) ;
   - `Syndra, Transcendent` (`grant_keyword:repeat`) — la grammaire PERD le coût « *[2][Chaos]* » (`grantedCost: null`), et
     l'offre lit `[Repeat]` sur l'artefact de la carte jouée seulement (`repeatCostOf()`) : un mot-clef à coût accordé par
     une passive du Board à une carte en MAIN (366.2.a), sous la condition « *while I'm in a showdown* » (308.1), demande la
     capture du coût puis une seconde source pour l'offre et le paiement ;
   - `Cursed Sarcophagus` (`banish.fromZone`) — le Banish depuis le TRASH (427.1 « *from any other zone* ») n'est pas
     écrit, puis « *[E]: Play a unit banished with this (You must pay its costs)* » demande une origine de jeu
     `banishment` payante liée par `banishedBy` (schéma 1.74) dans une capacité activée.
2. **« *If you do* » est lu à la lettre** (`EntryLocationTokenShape` `#si-tu-le-fais`) : un Baron joué quand le Pit est
   déjà sur le Board entre à la Location choisie. La grammaire avait écrit l'autre lecture (« le Pit est là de toute
   façon »), en le disant faute de nœud ; le règlement ne tranche pas. Changer de lecture est une ligne de
   `PlayCard::addedEntryLocation()` — à confirmer par Raulnet.
3. **Le Replacement s'applique à toute entrée de Baron**, y compris jouée par un effet (419.3) : mesuré, la graine 4 de
   `Baron Do Mf Things` fait entrer Baron par `location:0:base` d'une résolution, et il entre dans le Pit.
4. **`Mageseeker Investigator` entre par vacuité** : sa taxe n'est due qu'au Move simultané de la 144.3, que
   `StandardMove` écarte (`#ecarte`). Le jour où la 144.3 aura un identifiant d'action à plusieurs instances,
   `AppliedCostShape` doit rendre le coût à son site — la garde est là.
5. **Artefacts réécrits par la grammaire (13)** : `Pyke` ×2 et `Vex` ×2 (la condition sort du sujet), `Baron` ×3 (le
   Replacement), `Crimson Pigeons` (le « *while* » final), `Bandle Soldier` et `Wuju Master` ×3 (la forme du Replacement
   de niveau — `Wuju Master` garde son premier refus, `static:level:target:each`), `Daisy!` (sujet `unrecorded` → `self`,
   même refus). `ChainLinkTest` passe `Vex` d'indéterminé à NOMINAL (une unité contre le sort de Fizz) et prend
   `rad-138-167` comme témoin d'un objet non écrit. Aucun déplacement de couverture hors UNL (OGN, OGS, SFD, RAD, VEN
   identiques carte à carte).
6. **`Pyke` est noté à son DÉPART et non à son accomplissement** (383.3.e.1 dit « *performed* ») : identiques pour une
   déclenchée sans « *you may* » ni cible ; une cible manquante (383.3.a.2) ferait moins que la carte, zéro occupant.
7. **Un seul schéma, pas deux** : l'interdiction de Move par instance que le cadrage attendait existait (la permission
   `move` d'un effet actif, schéma 1.36, task-76) — `Vex` n'a rien demandé de plus. Elle borne le Standard Move seul
   (420.2.a, « *They can't move it* »).
8. **Les numéros relus** : tous existent ; deux ne sont pas la règle qui décide — la 383.1.b (le « *Nth time* ») pour
   `Pyke`, dont la limite est la **383.3.e** ; la 359.3.f.4 (une information relue À L'EXÉCUTION) pour `Loyal Poro`, dont la
   solitude se lit sur la note de la **808.1.d.3**. « Dix textes, quinze impressions » : ce sont **quatorze** (Baron ×3,
   Pyke ×2, Vex ×2, sept uniques). 101, 121, 166, 171, 128, 179, 42, 170, 182 sont des numéros de TASK.
9. **Le relevé d'entrée** était celui du cadrage : `Bandle Soldier` n'était pas entrée, aucune impression n'avait changé
   de refus.
10. **L'« avant » CPU n'a pas été rejoué** : régénérer les artefacts sur le code de la base a été refusé par le garde
    d'autorisation du worktree. Les trois paires que la task-183 a mesurées sur un code identique (`a3b70f78` et
    `583d12a8` ne diffèrent que par la documentation — `git diff --stat a3b70f78 583d12a8 -- src/Plugin/Riftbound/Game
    src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast` est vide) servent d'« avant », en totaux et non graine par
    graine ; les trois autres (`Teemo` / `Voilbear`, `Zed Lex 1` / Garen, `Vi` / Garen) n'ont pas d'« avant » publié.
11. **`make test` a duré 11 min** (4 161 tests) : des parties CPU complètes du corpus jouent désormais `Baron Nashor`.

<a id="mesures"></a>
## Mesures

<a id="releve-184"></a>
### Le relevé d'entrée — `main` `583d12a8`, avant toute ligne de code

`make effects-coverage` : **204 / 872 / 261** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 99, SFD 45 / 243 / 0, **UNL 39 / 184 / 65**, VEN 21 / 119 / 97. Les quatorze
impressions du cadrage portent exactement les refus du tableau du relevé.

<a id="couverture-184"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`583d12a8`) | 204 | 872 | 261 |
| après | **204** | **883** | **250** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 99 | 6 / 42 / 99 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 39 / 184 / 65 | **39 / 195 / 54** |
| VEN | 21 / 119 / 97 | 21 / 119 / 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **11 lignes changent**, les onze impressions entrées (sans
effet de sort : des unités et leurs capacités). Aucune autre.

<a id="cpu-184"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur `257b1166`, base de la stack du worktree (`var/measure184.sh`, non suivi). « Avant » : les totaux de la
task-183 sur un code identique (écart 10), là où ils existent.

| Paire | avant (V / D, pas, cartes jouées) | après | Ce qui l'explique |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | identique — aucune carte de la task |
| Baron Do Mf Things / Garen Proving Grounds | 25-5, 23 205, 970 | **27-3, 20 897, 904** | le **Baron Pit apparaît dans 26 parties sur 30** (toutes sauf les graines 5, 6, 8, 19) |
| Teemo Turbo Tempo / Voilbear Dragon Storm | — | **5-25, 24 398, 1 418** | `Pyke` joué dans 11 parties (1, 3, 4, 9, 10, 18, 24-26, 29, 30) |
| Vex Champion Deck / Garen Proving Grounds | 3-27, 14 950, 862 | **3-27, 15 295, 892** | `Vex, Apathetic` jouée dans les 30 parties |
| Zed Lex 1 / Garen Proving Grounds | — | **8-22, 19 939, 1 059** | aucune carte de la task jouée |
| Vi Champion Deck / Garen Proving Grounds | — | **10-20, 18 661, 950** | `Crimson Pigeons` (16 parties), `Loyal Poro` (22), `Mageseeker Investigator` (17) |

**0 gel sur 180 parties** (30/30 terminées partout). Les parties « qui voient le Pit » sont les sessions dont un
snapshot porte trois `battlefields` ; les cartes jouées sont lues au journal `session_decisions` (gestes `play:`
acceptés) — Baron entre aussi par un jeu en résolution (écart 3), d'où 26 parties pour 12 parties à geste `play:` de Baron.

**Les gardes** : `make test` **4 161** verts (3 notices PHPUnit, les mêmes qu'à la base ; +12 : dix dans
`UnleashedRanksHundredFortyFourToHundredSixtyThreeTest`, un `withPerTurn` dans `TriggerListenerCopyTest`, un dans
`ChainLinkTest`), `make test-suites-check` (4 161), `make stan`, `make cs-check`, `make moteur-check`, `make docs-check`, `make adr-index`, `make js-check`, `make js-test` (287), `make db-e2e` et
`make js-e2e-full` : **99 passés** (26,3 min), aucun rouge.

<a id="unl-restant-184"></a>
### Le relevé d'UNL restant, par rang — pour la 185 (après `257b1166`, 54 impressions refusées)

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 13 | Lotus Trap | `unsupported_effect` | `double:attribute:none` |
| 17 | Square Up | `unsupported_ability` | `additional_cost:repeat:discard` |
| 20 | Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` |
| 45 | Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` |
| 50 | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` |
| 51 (×2) | Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` |
| 83 | Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` |
| 86 | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` |
| 89 (×2) | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| 101 | Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` |
| 118 (×2) | Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` |
| 138 | The List | `unsupported_node` | `name_tag` |
| 139 | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| 142 | Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost:than_the_designated` |
| 144 | Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` |
| 146 | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| 148 | Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` |
| 164 | Safety Inspector | `unsupported_node` | `for_each:reference:each_player` |
| 165 | Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` |
| 166 | Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` |
| 167 | Starhound | `targeting_effect` | `return:filter:tags` |
| 168 | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| 169 | Ashe, Focused | `targeting_effect` | `choose:filter:no_type` |
| 170 | Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` |
| 173 | Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` |
| 174 | Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` |
| 177 (×2) | Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` |
| 181, 226 (×3) | Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` |
| 182 | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| 186 | Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` |
| 191, 231 (×3) | Wuju Master | `unsupported_ability` | `static:level:target:each` |
| 192 | Alpha Strike | `unsupported_field` | `deal_damage.distribution` |
| 196 | Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` |
| 198 | Moonfall | `targeting_effect` | `choose:unrecorded_restriction` |
| 199, 235 (×3) | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| 200 | Mirror Image | `unsupported_node` | `become_copy_of:source` |
| 205 | Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` |
| 206 | Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` |
| 208 | Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` |
| 210 | Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` |
| 211 | Forgotten Library | `unsupported_node` | `conditional:then:predict` |
| 213 | Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` |
| 214 | Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` |
| 215 | Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` |

Les rangs 13 à 142 sont les refus nommés des tasks précédentes du plan, 144 à 148 ceux de cette task (écart 1) ; la 185
commence au rang 164.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — six ancres au présent : `07` `#le-lieu-ajoute` (et le Replacement de niveau
  réécrit), `11` `#pas-mort-seul` et `#attaquer-avec-une-autre`, `16` `#n-fois-par-tour` et `#un-cout-applique-jamais-du`,
  `17` `#la-condition-sort-du-sujet` ; `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.81** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-lieu-ajoute` (un lieu ajouté en partie n'a jamais été dessiné), et la
  branche à trois de `#ordre-physique-des-battlefields` a son producteur ; zéro ligne de JS ;
- `src/Plugin/Riftbound/document/deck-analyse/limits.md#might-infidele` — `Crimson Pigeons` sort de la table ;
- ADR 0116 ; `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
