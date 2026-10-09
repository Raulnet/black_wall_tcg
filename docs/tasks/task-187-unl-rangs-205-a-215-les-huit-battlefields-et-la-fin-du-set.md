# Task 187 — UNL, rangs 205 à 215 : les huit battlefields, et la fin du Set

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 21 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, neuvième et dernière task)**, part au merge de la 186. Règles du
plan inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, ADR
0065 tenu, zéro ligne de JS. Cette task **ferme UNL** : tout ce que les 179 → 186 ont laissé refusé
par son nom entre dans son périmètre, relevé au lancement — soit il entre, soit son refus est
confirmé avec sa raison et son coût, dans une section « Ce qu'UNL laisse ouvert ». **Aucune carte
n'est écartée en silence.** La forme est celle de la 171 pour SFD.

## La règle commune aux huit (190.6, 190.6.a, 190.6.b, 190.6.c, 190.6.d)

Un Battlefield contrôlé a ses capacités contrôlées par son contrôleur ; non contrôlé, elles sont
contrôlées par **personne**, et le Turn Player les met sur la Chain (190.6.b) ; une capacité qui dit
qu'un joueur précis choisit a ce joueur pour contrôleur (190.6.c) ; « you » est le contrôleur du
lieu (190.6.d). **Six des huit lieux parlent d'« a player » / « they »** et non de « you » : leur
contrôleur est le joueur que la capacité nomme (190.6.c), **pas** celui du lieu — la 171 a écrit le
cas « you » (`ThisBattlefieldIsControlled`) ; le cas « the player who… » est neuf et commun à
Abandoned Hall, Altar of Blood, Ripper's Bay et Star Spring.

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Abandoned Hall | 205 | `targeting_effect` | `optional:modifier:filter:controllerRef` | — |
| Altar of Blood | 206 | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` | — |
| Black Flame Altar | 208 | `unsupported_ability` | `static:target:filter:hasKeywordIds` | — |
| Forbidding Waste | 210 | `unsupported_ability` | `static:condition:alone:controller:any` | Best Of Ivern Rqutrecht |
| Forgotten Library | 211 | `unsupported_node` | `conditional:then:predict` | — |
| Gardens of Becoming | 213 | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` | Vex Champion Deck |
| Ripper's Bay | 214 | `trigger_subject_unknown` | `unrecorded/any` | Vex Champion Deck, Lux Infinite Combo |
| Star Spring | 215 | `unsupported_trigger` | `filter.lacksNamedConditions` | Leblanc Tempo Primer, Ambessa Fox And Wolf, Vi Champion Deck |

Huit textes, huit impressions ; quatre sont dans une liste de référence. Les lieux des listes se
jouent **dès le premier tour** : une entrée déplace des graines dès la mise en place (la leçon de
la 171).

## 1. Abandoned Hall — « *When a player plays a spell, they may give a unit they control here +1 [M] this turn.* » (190.6.c, 419.4.a, 383.3.a)

Un déclencheur dont le contrôleur est **le joueur qui a joué le sort** (190.6.c), avec une cible
optionnelle parmi **ses** unités au lieu (`controllerRef` : « they control » relatif au joueur de
l'événement, pas au contrôleur du lieu). Les deux sièges peuvent le déclencher au même tour.

## 2. Altar of Blood — « *If a unit here would die during combat, its controller may pay [A][A][A] to heal it, exhaust it, and recall it instead.* » (369.1, 370.1.b, 371.2, 418.1, 455, 465, 190.6.c)

Le remplacement optionnel de mort de la 160 (Unlicensed Armory, `Zhonya`, 120) avec un **payeur
désigné** (le contrôleur de l'unité — 190.6.c), un coût en Power en résolution (`ResolutionCost`,
117 — trois Power universels), borné aux morts **en Combat** (465 : une mort par dégâts de Combat,
au Cleanup du Combat — relire où la mort est criée). Heal (418.1), exhaust, recall (455) existent.

## 3. Black Flame Altar — « *Units here with [Temporary] have [Shield].* » (814, 816, 477.2.a)

Un `FriendlyGrant` de lieu (`$anySide`, 159) filtré par **mot-clef** (`hasKeywordIds`) — un
Temporary **accordé** compte aussi (Shadow's Call, 185 : relu par couche). Écrire le filtre pour X
mot-clef.

## 4. Forbidding Waste — « *While a unit here is defending alone, it has -2 [M].* » (740.2.a, 459, 364.3.a)

Une passive de lieu sur **toute** unité (`controller:any`) sous condition d'état de Combat
(défenseur) et de solitude (740.2.a) — Crimson Pigeons (184) ouvre « attaquante avec une autre » ;
ici « défenseur seul ». Une liste.

## 5. Forgotten Library — « *While you control this battlefield, when you play a spell, if you spent [4] or more, [Predict].* » (190.6.a, 190.6.d, 436.1)

Le « while you control » de la 171 (`ThisBattlefieldIsControlled`), un déclencheur sur le jeu d'un
sort par le contrôleur avec la condition d'Energy dépensée (Jhin, 182 ; Virtuoso, 186), puis un
Predict (136). Le refus `conditional:then:predict` dit que le compilateur n'enchaîne pas la
condition et le Predict : relever si la 182 l'a fermé.

## 6. Gardens of Becoming — « *Units here have "[E]: Gain 1 XP."* » (477.2.a, 377, 730.1, 174.8)

Une **activée accordée** par une passive à une population (la 171 l'écrit pour « friendly legends
have » — `GrantedActivationShape`, empruntée par le Legend) : ici la population est « units here »,
des deux côtés, chaque unité activant la sienne (exhaust de l'unité, pas du lieu). Écrire l'octroi
pour X population. Une liste.

## 7. Ripper's Bay — « *When a unit here is returned to a player's hand, that player may pay [1] to channel 1 rune exhausted.* » (190.6.c, 129, 412)

Un déclencheur sur un **Return en main depuis ce lieu** (`PlaceInZone` vers la main, 129 — crier
l'événement avec le lieu d'origine et le propriétaire), dont le contrôleur est **le joueur qui
reçoit la carte** (190.6.c), avec un coût optionnel en résolution (117). Deux listes. La 171 l'a pris
pour exemple d'`unrecorded` dans les tests : les mettre à jour quand elle entre.

## 8. Star Spring — « *The first time a player plays a non-token unit here each turn, they may move another unit they control here to its base.* » (190.6.c, 383.1, 383.1.b, 420.1)

Un déclencheur ordinal **par joueur** (« the first time a player… each turn » : un compte par siège
au registre, `ordinal` 75 ; la 171 a dérivé « their third turn » par joueur), filtré « non-token »
(`lacksNamedConditions` : l'absence d'une condition nommée), contrôlé par ce joueur (190.6.c), avec
un Move optionnel d'une **autre** unité du même joueur au lieu vers sa base. Trois listes — la carte
qui déplace le plus de graines.

## 9. Le reliquat du Set

Au lancement, relever **toutes** les refusées d'UNL (`var/set-coverage.php`). Celles que les
179 → 186 ont laissées par leur nom sont reprises ici, dans l'ordre de collection — à ce jour :
`Lotus Trap` (13, un Replacement de dégâts « double all damage that would be dealt to it »),
`Square Up` (17, un `[Repeat]` payé par une défausse), `Dancing Grenade` (20, une offre au contrôleur
de la cible en pleine résolution, le rejeu de l'item en cours, un compte par item — le coût le plus
élevé des trois : si une task entière est confirmée, elle est **nommée et cadrée à part**, pas
écrite ici). Soit elles entrent, soit leur refus est confirmé avec sa raison et son coût.

## Ce qui existe (fichiers)

- `Battlefield.php`, `FriendlyGrant` (`$anySide`, `$tags`), les battlefields de la 159 et de la 171
  (`ThisBattlefieldIsControlled`, `GrantedActivationShape`) ;
- le remplacement optionnel de mort (120, 160), `ResolutionCost` (117), Heal / Recall ;
- `KeywordsResolver`, `LayersResolver`, la condition de Combat (184) ;
- `PlaceInZone` (129), `TurnLedger` (`ordinal` 75, par joueur 171), le Move optionnel (125) ;
- `energy_spent` (131), le Predict (136).

## Tranches

- **T1 — la règle commune** : le contrôleur d'une capacité de lieu désigné par le texte (190.6.c),
  puis Abandoned Hall (n°1), Ripper's Bay (n°7), Star Spring (n°8).
- **T2 — les passives de lieu** : Black Flame Altar (n°3), Forbidding Waste (n°4), Gardens of
  Becoming (n°6), Forgotten Library (n°5).
- **T3** — Altar of Blood (n°2), puis le reliquat (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; **toutes les paires de référence du plan 29**
  rejouées (un battlefield qui entre change la partie dès le premier tour) : Lux Proving Grounds /
  Garen Proving Grounds, `Vex Champion Deck` / Garen, `Best Of Ivern Rqutrecht` / Garen, `Lux
  Infinite Combo` / Garen, `Leblanc Tempo Primer` / Garen, `Ambessa Fox And Wolf` / Garen, `Vi
  Champion Deck` / Garen, `Teemo Turbo Tempo` / `Voilbear Dragon Storm`, `Baron Do Mf Things` /
  Garen ; 30 parties, 0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`,
  `make js-e2e-full`.
- **T5 — la documentation et le bilan d'UNL** : couverture d'entrée et de sortie du plan 29, les
  refus laissés ouverts, et **le relevé de VEN par rang** (93 au cadrage) pour le plan 30.

## Sortie attendue

−8 textes UNL, plus le reliquat. **UNL à zéro refusée**, ou la liste nommée de ce qui reste. Aucun
schéma attendu des huit lieux ; le reliquat peut en demander un.

## Livrée

Worktree `agent-ad07b3e776103ab8d` (branche `worktree-agent-ad07b3e776103ab8d`), **opus-moteur**, 2026-10-07, sur `main`
`317f16b9` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `317f16b9` avant toute chose).
**Les huit Battlefields entrent, huit impressions : UNL refusées 35 → 27**, et trois cartes d'autres Sets entrent par
le même code générique (`Jayce, Brilliant Inventor` ×2, `Kinkou Temple` — VEN) ; couverture 208 / 898 / 232 →
**208 / 909 / 221** ([`#couverture-187`](#couverture-187)). Schéma d'état **1.83**
([ADR 0119](../adr/0119-schema-1-83-le-lieu-d-un-jeu-et-le-lieu-d-un-retour.md)) ; CardAst inchangé (2.168), deux
artefacts réécrits par la grammaire (`Ripper's Bay`, `Altar of Blood`). Commits `f4b8d88e` (T1-T2), `e791de92` (T3),
puis T4-T5. **Le reliquat n'est pas écrit** (consigne du lancement) : les 27 impressions d'UNL qui restent sont publiées
par mécanique dans [`#unl-laisse-ouvert`](#unl-laisse-ouvert), chacune avec le refus, la raison et le coût que la task
qui l'a laissée a nommés.

- **T1 — la règle commune (190.6.c).** `ChooserControlsShape` (`#le-joueur-qui-choisit-controle`) lit, sur l'artefact
  d'un Battlefield, la déclenchée qui ouvre sur un « *they may* » du joueur du fait (un `optional`, ou un `cost_gated`
  optionnel, dont le joueur est « *a player* » ou un paramètre de siège de l'événement) : elle est marquée, son écouteur
  part au siège du FAIT (`TriggerListener` `#la-190-6-c`, `RiftboundTriggerDetector`), et « *they control* » y devient
  « *friendly* » (`#ils-controlent`). Écrit une fois pour `Abandoned Hall`, `Ripper's Bay`, `Star Spring` — et
  `Valley of Idols`. `Ripper's Bay` : « *to a player's hand* » ne restreint rien (108.7, `TriggerSubjectClassifier`), le
  « *here* » du sujet est la Location QUITTÉE (`RiftboundEffectCompiler` `#ici-ecrit-en-predicat`, le fait `moved_from`
  posé par `ReturnToHand` `#dou-part-le-retour`, dont le siège devient le propriétaire). `Star Spring` : « *non-token* »
  (`TriggerListener` `#sans-cet-etat`), « *here* » sur un `card_played` relu sur le fait `at` que pose désormais le jeu
  d'un permanent (`PlayCard` `#la-ou-le-permanent-est-joue`, `TriggerListener` `#un-jeu-ici`), le rang compté PAR JOUEUR
  sur les jeux passés du tour au même lieu, et « *another unit* » exclut l'unité JOUÉE (`TargetExclusion`
  `#lobjet-du-fait`, liée à la question par `RiftboundTargetChoice` `#lobjet-du-fait-exclu`).
- **T2 — les passives de lieu.** `Black Flame Altar` : la population « *with [Temporary]* » (`FriendlyGrant`
  `#avec-ce-mot-clef`, imprimé ou accordé à durée). `Forbidding Waste` : « *alone* » compté au siège de l'unité visée
  (`UnitIsAlone` `#ami-du-sujet`), sur une liaison des deux camps (`PassiveAbility` `#la-population-dune-liaison`).
  `Gardens of Becoming` : l'activée accordée à « *units here* », des deux camps (`GrantedActivationPopulation`
  `#les-deux-camps`, `RiftboundActivations` `#accordees`). `Forgotten Library` : « *if you spent [4] or more* » est relevé
  dans la Condition (383.2.a.1, `TriggerEventConditionShape` `#lenergie-du-jeu`) avec l'état de la 190.6.a
  (`#sous-le-controle-du-lieu`), et `[Predict]` cesse d'être enfermé dans une branche.
- **T3 — `Altar of Blood`.** « *ITS CONTROLLER may pay [A][A][A]* » pose la question de la 371.2.a au contrôleur de
  l'unité qui allait mourir, qui paie de son pool (`DeathReplacement` `#son-controleur-choisit`, 190.6.c, 374) ;
  « *here* » et « *during combat* » sont désormais écrits par la grammaire (`ReplacementAbilityParser`) et lus sur l'objet
  (740.2.c, `#en-combat`).
- **T4 — la mesure** ([`#cpu-187`](#cpu-187)).
- **T5 — la documentation**, [le bilan d'UNL](#bilan-unl), [ce qu'UNL laisse ouvert](#unl-laisse-ouvert) et
  [le relevé de VEN](#releve-ven).

<a id="ecarts-187"></a>
### Écarts au cadrage, nommés

1. **Deux commits de code et non trois** : T1 et T2 partagent le compilateur, le détecteur et le fichier de test ; ils
   sont un commit (`f4b8d88e`), `Altar of Blood` (T3) un autre.
2. **Un schéma monte, contre « *aucun schéma attendu* »** : `Star Spring` compte des jeux PASSÉS « *here* », ce que le
   plateau ne dit plus — le fait `at` est posé sur le `card_played` d'un permanent ; `Ripper's Bay` lit d'où part une
   carte déjà en main — le fait `moved_from` sur `returned`. Les deux clefs existaient (1.79, 1.63) ; c'est leur port par
   ces événements qui monte la version (1.83, ADR 0119).
3. **`Valley of Idols` ne partait jamais** (constaté, corrigé) : son « *here* » comparait le carton du lieu à l'objet du
   fait (`requiresTheSource()`), et une unité jouée ne « concerne » pas le carton. Elle part désormais, et son item est
   contrôlé par le joueur qui a joué l'unité (190.6.c) — `Vi Champion Deck` la porte.
4. **Une baisse continue sans plancher s'AJOUTAIT** (`LayersResolver::continuous()`, corrigé) : le sens est l'opération,
   le montant toujours positif ; `Forbidding Waste` est la première passive à porter une baisse sans plancher, et elle
   aurait donné +2. Zéro occupant avant.
5. **Entrées par le code générique, constatées** : `Jayce, Brilliant Inventor` ×2 (VEN, « *a non-token gear* »,
   `#sans-cet-etat`) et `Kinkou Temple` (VEN, « *Units here with [Tank] have +1 [M]* », `#avec-ce-mot-clef`). Aucune n'est
   écrite exprès.
6. **`Revna the Lorekeeper` change de lecture sans changer de colonne** : « *When you play a spell, if you spent [4] or
   more, ready me* » est relevé dans la Condition comme `Forgotten Library` (383.2.a.1) — sous [4], la capacité ne part
   plus au lieu de partir et ne rien faire. `Virtuoso` (effet en séquence) garde sa lecture en résolution.
7. **Les numéros relus** : la **190.6.c** et son exemple (`Abandoned Hall`) ; la **740.2.c** pour « *during combat* » (le
   cadrage citait la 465, l'étape où les dégâts de Combat sont infligés : la mort qu'Altar remplace est celle d'une unité
   EN COMBAT) ; la **436.1** pour Predict ; la **383.2.a.1** pour le « *if* » de `Forgotten Library` ; la **816.3**
   (« *whether or not a permanent has Temporary … may be checked* ») et la **814.3** ; la **108.7** pour la main du
   propriétaire. La **129** citée pour `Ripper's Bay` est « *Back Side* » et la **412** « *Types of Actions* » : ce sont
   les numéros des TASKS 129 (`PlaceInZone`) et 412 n'est pas lue ; la **430** (Channel) est la règle. 159, 171, 120, 160,
   117, 184, 185, 75, 125, 131, 136, 182, 186 sont des numéros de TASK.
8. **Le relevé d'entrée** est celui du cadrage, à une différence de total près : `make effects-coverage` rend **232**
   refusées (RAD en porte 100 et non 99 depuis la mise à jour du corpus), pas 231.
9. **Le reliquat n'est pas écrit** (consigne du lancement) : `Lotus Trap`, `Square Up`, `Dancing Grenade` gardent le
   refus et le coût que la 179 a nommés ; aucune n'entre par le code des huit lieux.
10. **Un mot-clef accordé par une AUTRE passive n'est pas vu** par « *with [Keyword]* » (lu pendant la couche qui le
    calcule) — zéro occupant.

<a id="mesures"></a>
## Mesures

<a id="releve-187"></a>
### Le relevé d'entrée — `main` `317f16b9`, avant toute ligne de code

`make effects-coverage` : **208 / 898 / 232** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 100, SFD 45 / 243 / 0, **UNL 43 / 210 / 35**, VEN 21 / 119 / 97. Les huit lieux
sont refusés sous les noms du cadrage, à l'identique ; le reliquat est celui de [`#unl-restant-186`](task-186-unl-rangs-181-a-200-de-virtuoso-a-mirror-image.md#unl-restant-186).

<a id="couverture-187"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`317f16b9`) | 208 | 898 | 232 |
| après | **208** | **909** | **221** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 100 | 6 / 42 / 100 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 43 / 210 / 35 | **43 / 218 / 27** |
| VEN | 21 / 119 / 97 | **21 / 122 / 94** |

Comparaison carte à carte des deux `var/set-coverage.json` : **11 lignes changent** — les huit lieux, `Jayce, Brilliant
Inventor` ×2 et `Kinkou Temple` (VEN), toutes en exécutables sans effet. Aucune autre. Artefacts CardAst : **2** diffèrent
de la base après canonisation des liaisons (`unl-206-219`, `unl-214-219`), aucun autre.

<a id="cpu-187"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur `e791de92`, « avant » REJOUÉ dans le worktree sur le code de `317f16b9` (`git checkout 317f16b9 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`, `cache:clear`, artefacts et index
régénérés — 0 artefact différent de la base —, puis `git checkout HEAD -- …` et régénération, 2 artefacts différents,
ceux de la task), base de la stack du worktree. Graine par graine : vainqueur, nombre de snapshots et gestes `play:`
acceptés (`game_sessions`, `session_decisions`) ; le lieu de chaque graine est lu au snapshot 0 (`state.battlefields`).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune (tours par graine identiques à la référence) | aucun des lieux |
| Vex Champion Deck / Garen Proving Grounds | 3-27, 15 295, 892 | **2-28, 15 563, 892** | 3, 4, 11, 15, 16, 17, 18, 19 — dont la 3 (victoire → défaite) | **exactement** les huit graines où `Gardens of Becoming` est en jeu (l'activée « *[E]: Gain 1 XP* » offerte aux unités ici) ; les onze graines de `Ripper's Bay` sont identiques |
| Best Of Ivern Rqutrecht / Garen Proving Grounds | 7-23, 16 487, 973 | **5-25, 15 884, 947** | 6, 22, 23, 24, 25, 26, 27, 30 — dont la 25 et la 27 (victoire → défaite) | huit des onze graines où `Forbidding Waste` est en jeu (-2 [M] au défenseur seul) ; les trois autres (5, 10, 29) n'ont pas de défenseur seul qui change l'issue d'un Combat |
| Lux Infinite Combo / Garen Proving Grounds | 0-30, 22 976, 1 671 | **0-30, 22 976, 1 671** | aucune | `Ripper's Bay` en jeu sur onze graines, sans retour en main qui en change le cours |
| Leblanc Tempo Primer / Garen Proving Grounds | 5-25, 18 878, 1 199 | **5-25, 18 878, 1 199** | aucune | `Star Spring` en jeu sur onze graines : aucune unité n'est jouée À un Battlefield (0 geste `play:` vers un lieu sur les 270 parties — le CPU pose ses unités en Base), donc « *plays a unit here* » ne part pas |
| Ambessa Fox And Wolf / Garen Proving Grounds | 15-15, 17 896, 838 | **15-15, 17 896, 838** | aucune | idem, `Star Spring` (huit graines) |
| Vi Champion Deck / Garen Proving Grounds | 10-20, 18 661, 950 | **10-20, 18 661, 950** | aucune | idem, `Star Spring` (onze graines) et `Valley of Idols` (onze graines) |
| Teemo Turbo Tempo / Voilbear Dragon Storm | 5-25, 24 398, 1 418 | **5-25, 24 398, 1 418** | aucune | aucun des lieux |
| Baron Do Mf Things / Garen Proving Grounds | 27-3, 21 184, 913 | **27-3, 21 184, 913** | aucune | aucun des lieux |

**0 gel sur 540 parties** (270 avant, 270 après ; « sans gagnant : 0 » partout). `Abandoned Hall`, `Altar of Blood`,
`Black Flame Altar` et `Forgotten Library` ne sont dans aucune liste : chacun a sa partie scénarisée dans
`UnleashedBattlefieldsTest`, comme les quatre autres. `Jayce, Brilliant Inventor` (`Jayce Aurora Blue 1`) et `Kinkou
Temple` (`Shen Champion Deck`) ne sont dans aucune paire de référence.

**`riftbound:playbook:derive` rejoué** : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne
bouge (les entrées sont des lieux et des exécutables sans effet, que la dérivation ne lit pas).

**Les gardes** : voir [`#gardes-187`](#gardes-187).

<a id="gardes-187"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 186 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 178 à l'entrée, +8 (`UnleashedBattlefieldsTest`, neuf parties scénarisées ; un test de `DeathReplacementShapeTest` fusionné) ; recensements tenus à jour (`RiftboundPlayableCardsTest` : listes jouables +`Jayce` ×2, somme des « *you may* » 16 → 15, famille composée 19 → 22 entrées ; `TheIdentityOfAFactTest`, `TriggerSubjectTest`, `RiftboundEffectCompilerTest`, `RiftboundPassiveAbilityTest`, `TriggerListenerCopyTest`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 186 = somme des suites) |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; `MOTEUR_INDEX`, l'index des ADR (0119) et `.agent/mesures.md` régénérés |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e-full` | **99 passed** (23,9 min, `@long` compris), aucun rouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2=… --runs=30` (`-d memory_limit=2G`) sur la base de dev (`make db`,
`cache:clear --no-debug`).

<a id="bilan-unl"></a>
## Le bilan d'UNL — plan 29, tasks 179 → 187

| | entrée de la 179 (`main` `4969f02d`) | entrée de la 187 (`main` `317f16b9`) | sortie de la 187 |
|---|---|---|---|
| couverture (avec effet / sans effet / refusées) | 185 / 792 / 203 | 208 / 898 / 232 | **208 / 909 / 221** |
| UNL (avec effet · sans effet · refusées) | 26 · 154 · 108 | 43 · 210 · 35 | **43 · 218 · 27** |
| OGN · OGS · SFD refusées | 0 · 0 · 2 | 0 · 0 · 0 | 0 · 0 · 0 |
| VEN (avec effet · sans effet · refusées) | 21 · 114 · 93 | 21 · 119 · 97 | 21 · 122 · 94 |
| RAD | — | 6 · 42 · 100 | 6 · 42 · 100 (non touché) |

**UNL ferme à 27 impressions refusées sur 288** (22 noms), chacune avec son refus, sa raison et son coût
([`#unl-laisse-ouvert`](#unl-laisse-ouvert)) : le compte des refusées d'UNL est passé de 108 à 27 sur le plan, les
huit Battlefields compris. SFD ne compte plus aucune refusée à l'entrée de la 187. Aucune carte d'UNL n'a été écartée en
silence ; les comptes de VEN et de RAD bougent aussi entre les deux entrées pour des raisons extérieures au plan
(corpus, Sets partiels).

<a id="unl-laisse-ouvert"></a>
## Ce qu'UNL laisse ouvert — par mécanique (le cadrage d'entrée des tasks 191 → 193)

Chaque ligne reprend le refus, la raison et le coût **tels que la task qui l'a laissée les a nommés** (section « Écarts
au cadrage, nommés » de son dossier). Les plus chers, chacun « une task avec son schéma » : `Dancing Grenade`,
`Iascylla`, `Lotus Trap` ; `Elder Dragon`, `Zilean` et `The List` demandent aussi un schéma. Les moins chers (« une
tranche ») : `Square Up`, puis `Forgotten Signpost` et `Ivern` (une tranche de grammaire et une de moteur chacune).

### 1. `[Repeat]`, coûts additionnels et alternatifs

| Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|
| `Square Up` (17) | `unsupported_ability: additional_cost:repeat:discard` | 179 | un `[Repeat]` payé par une DÉFAUSSE doit passer par le chemin des coûts non standard (`CardAdditionalCost`), pas par le montant en ressources d'`AdditionalCost::Repeat` | joindre les deux chemins de l'offre (`RiftboundPlayableCard` `#au-plus-un`) — **une tranche** |
| `Curtain Call` (182) | `unsupported_ability: additional_cost:repeat:instances` | 186 | trois instances de `[Repeat]` à coûts distincts | une offre en combinaisons (820.1.c.2, 820.3) et un mode par exécution que « *you haven't already chosen* » contraint (`modeRestriction: unrecorded`) |
| `Syndra, Transcendent` (146) | `unsupported_keyword: grant_keyword:repeat` | 184 | la grammaire PERD le coût « *[2][Chaos]* » ; l'offre ne lit `[Repeat]` que sur l'artefact de la carte jouée | capturer le coût, puis une seconde source à l'offre et au paiement : un mot-clef accordé par une passive du Board à une carte en MAIN (366.2.a), sous « *while I'm in a showdown* » |
| `Jhin, Meticulous Killer` ×2 (89) | `unsupported_ability: static:cost_gated` | 182 | un coût ALTERNATIF depuis la main au choix du joueur (366.2.a), là où l'offre est clefée par instance | une seconde forme du même geste : un segment d'identifiant, `PlayCard::begin()` qui la porte, l'écran qui la compose |
| `Undying Loyalty` (168) | `unsupported_node: cost_modifier:condition:unrecorded` | 185 | la grammaire PERD la condition, qui porte sur la cible d'un pas POSTÉRIEUR (le `play` du Trash) | une condition liée en avant au pas `play` (un nœud CardAst) et une remise qui lit la cible figée de l'item à l'étape 3 (356.4.b) |
| `Heedless Resurrection` (142) | `targeting_effect: play:filter:statComparisons:energy_cost:than_the_designated` | 183 | la cible se choisit à l'étape 2, le Kill du coût se paie à l'étape 4 (357.2) | borner la cible par les unités amies tuables, puis le Kill par la cible choisie (355.16) |

### 2. Le Move vers un lieu CHOISI, et la restriction de choix que la grammaire avoue

| Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|
| `Call to Battle` (101) | `unsupported_effect: move:to:battlefield:chosen` | 182 | une unité choisie par l'ADVERSAIRE à la résolution (355.10.e) et la destination du premier Move notée pour le second | la désignation par l'adversaire en résolution et la destination notée — **partagé** avec `Maduli` et `Moonfall` |
| `Maduli the Gatekeeper` (144) | `unsupported_node: conditional:comparison:right:stat_ref` | 184 | la destination se choisit (355.4) parmi les Battlefields ennemis occupés, et la condition compare deux montants dérivés dont un lu au lieu CHOISI | le filtre de Location de la 449.1, puis un comparateur à deux `stat_ref` |
| `Moonfall` (198) | `targeting_effect: choose:unrecorded_restriction` | 186 | « *a battlefield where you have units* » n'a aucun `namedCondition` (un ajout CardAst) ; le Move bute ensuite sur `move:to:battlefield:chosen` | deux chantiers, le second partagé |
| `Smoke and Mirrors` (83) | `targeting_effect: choose:unrecorded_restriction` | 182 | la grammaire AVOUE « *at a different location* » au lieu de l'écrire | un champ CardAst (Location d'un rang antérieur exclue), une borne `TargetRequirement` (355.16) et un ÉCHANGE simultané de Locations |
| `The List` (138) | `unsupported_node: name_tag` | 183 | « *As you play this, name a tag* » (763) est écrit en déclenchée de pose et non en choix de l'étape 2 (355.1) | un choix dans le vocabulaire 763.1 mémorisé sur l'instance (un schéma), puis un filtre de cible sur ce tag |

### 3. Les liaisons entre pas — coût → effet, carte révélée → condition, dernière connaissance

| Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|
| `Forgotten Signpost` (45) | `unsupported_ability: activated_cost:exhaust:not_self` | 180 | le coût existe (`ActivationExhaust`), pas le lien : « *the unit you exhausted to pay* » est écrit comme un `choose` neuf ; la brancher sans le lien la rendrait jouable FAUSSE | la liaison du coût dans l'artefact, un pas qui lit la désignation de l'étape 4, l'exclusion de la cible du Move — **une tranche de grammaire et une de moteur** |
| `Ivern, Nurturer` ×2 (51) | `unsupported_node: conditional:event_occurred:reveal` | 180 | « *if you revealed…* » est écrit en fait du TOUR et non en carte révélée par cette résolution ; le « *do this* » (387.1) n'est pas écrit | la condition liée à la carte choisie (387.1 / 388.1) et une seconde forme de `ReflexiveTriggerInstruction` — **une tranche de chaque** |
| `Death from Below` (186) | `unsupported_node: conditional:comparison:stat:might:target_binding` | 186 | la Might de la cible TUÉE (à noter avant le Kill), puis « *you may play this from your trash for [A]* » alors que le sort est encore sur la Chain | deux chantiers |

### 4. Les arrêts en résolution — coût optionnel composé, capacité retardée

| Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|
| `Deceiver` ×3 (199, 235) | `unsupported_node: optional:discard:suspends` | 186 | UN coût optionnel composé en résolution (383.3.a.3), écrit en deux pas ; une défausse en coût de résolution demande une désignation en main que `ResolutionCost` ne pose pas ; « *there* » écrit `self` ; la source de copie | trois chantiers : la grammaire du coût composé, une défausse dans un coût de résolution (un arrêt), la désignation de la source de copie |
| `Iascylla` (50) | `unsupported_node: delayed:applied:suspends:move` | 180 | une RETARDÉE devrait s'arrêter pour son « *you may* » (383.3.a.3), et l'arrêt est clefé par l'instance d'un item qu'une retardée n'a pas (392) ; « *this battlefield* » à noter à l'inscription (390.5.c) | **une task avec son schéma** (une identité d'item retardé, le lieu noté) |

### 5. Jouer une carte hors du chemin standard — autre contrôleur, autre zone, rejeu

| Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|
| `Dancing Grenade` (20) | `unsupported_effect: play:source:controller_of_binding` | 179 | une offre au siège du contrôleur de la CIBLE en pleine résolution, le rejeu depuis la Chain du sort QUI RÉSOUT par un autre contrôleur, le compte « *each time this spell has dealt damage* » porté par l'item (417.4, 713) | **une task entière avec son schéma** — à cadrer à part |
| `Bone Skewer` (139) | `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 183 | la grammaire écrit un rôle et non une désignation de joueur ; le jeu par l'ADVERSAIRE d'une carte de sa main vers un Battlefield n'a pas de chemin | ce chemin de jeu, puis « *When they do, [Stun] it* » en déclencheur lié à ce jeu |
| `Cursed Sarcophagus` (148) | `unsupported_field: banish.fromZone` | 184 | le Banish depuis le TRASH (427.1) n'est pas écrit | l'écrire, puis « *[E]: Play a unit banished with this* » — une origine de jeu `banishment` liée par `banishedBy` dans une activée |

### 6. Replacements et dégâts

| Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|
| `Lotus Trap` (13) | `unsupported_effect: double:attribute:none` | 179 | ce n'est pas la 432 mais un REPLACEMENT de dégâts pour le tour (369 / 370), le jumeau multiplicatif de la prévention (437) ; la grammaire perd « *damage that would be dealt* » | un attribut CardAst, une sorte d'effet actif « dégâts reçus doublés » (un schéma), un lecteur au site de `DamagePrevention` — **une task** |
| `Zilean, Time Mage` (86) | `unsupported_ability: replacement:card_played` | 182 | un Replacement OPTIONNEL sur le jeu d'un token, « *once each turn* » (371.1, 371.2.b) ; la question optionnelle n'existe que pour une mort | une question au site de création et un compte d'usage par tour (un schéma) |
| `Elder Dragon` ×2 (118) | `unsupported_ability: static:lethal_damage_override` | 183 | savoir QUI a infligé les dégâts (142.4.c) ; `CardInstance::$damage` est un nombre sans provenance | marquer la provenance (un schéma), la lire aux sites 142.4.b / 323.5 et à l'assignation (465.2.c.5) ; puis « *at EACH location* », une désignation par Location que la grammaire avoue |

Somme : 6 + 5 + 3 + 2 + 3 + 3 = 22 noms, **27 impressions** (`Deceiver` ×3, `Ivern`, `Jhin`, `Elder Dragon` ×2) —
`Moonfall` et `Smoke and Mirrors` sont rangées en 2 avec le Move auquel elles butent ensuite. Aucune n'est entrée par le
code des huit lieux.

<a id="releve-ven"></a>
## Le relevé de VEN — ce sur quoi le plan 30 se cadre (`main` + task-187)

**94 impressions VEN refusées** (77 noms), par motif : `unsupported_ability` 33, `unsupported_node` 25, `targeting_effect` 17, `unsupported_trigger` 9, `unsupported_effect` 7, `unsupported_keyword` 2, `unsupported_field` 1.

Par tranche de rang : 1–50 : 18, 51–100 : 24, 101–150 : 29, 151–200 : 23.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 2 | `ven-sp2-006` Sona, Harmonious | `targeting_effect` | `conditional:then:ready` | At the end of your turn, if I'm at a battlefield, ready up to 4 friendly runes. |
| 4 | `ven-004-166` Dune Surfer | `unsupported_ability` | `static:operation:ignore_keyword` | You ignore [Tank] while assigning combat damage here. |
| 10 | `ven-010-166` Consuming Curse | `unsupported_node` | `modifier:attribute:bonus_damage` | [Action] (Play on your turn or in showdowns.) / Deal 2 to a unit at a battlefield. This deals 1 Bonus Damage for each card with this name in your trash. |
| 13 | `ven-013-166` Shadow Assassin | `unsupported_ability` | `replacement:entered_board:condition:zone:trash` | I enter ready if you have a card with my name in your trash. |
| 15 | `ven-015-166` Decree of Rage | `targeting_effect` | `deal_damage:filter:domainIds` | [Action] (Play on your turn or in showdowns.) / This can't be countered. / Deal 4 to an enemy Calm (:rb_rune_calm:) unit. |
| 17 | `ven-017-166` Morgana, Vindictive | `unsupported_node` | `marked_damage` | [Ambush] (You may play me as a [Reaction] to a battlefield where you have units.) / When you play me, deal damage to a unit equal to the damage marked on it. |
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. / Skip your Draw Phase. / You may play cards from your trash. / If a card would go to your trash … |
| 24 | `ven-024-166` Affectionate Poro | `unsupported_node` | `conditional:named:has_been_dealt_damage_this_turn` | When a combat that I was in ends, if I haven't been dealt damage this turn, draw 1. |
| 25 | `ven-025-166` Esteemed Hierophant | `unsupported_ability` | `static:action` | While you control 7 or more runes, prevent all damage that enemy spells and abilities would deal to me. |
| 29 | `ven-029-166` Ol' Poro | `unsupported_ability` | `static:permission:duration:until_turn` | I can't be played on your first, second, or third turns. |
| 34 | `ven-034-166` Resonating Strike | `targeting_effect` | `choose:unrecorded_restriction` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Reaction] (Play on your turn or in showdowns.) / Choose a battlefield you co… |
| 35 | `ven-035-166` Sanction | `unsupported_node` | `choice:mode:0:unsupported_effect:delayed:applied:disempower` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose one — / Empower a unit. Disempower it at end of turn. / Disempower a unit that's … |
| 36 | `ven-036-166` Sandstone Chimera | `unsupported_ability` | `static:replacement` | While I'm at a battlefield, players only channel 1 rune at the start of their Channel Phase. |
| 37 | `ven-037-166` Tomb-Raider Barbara | `targeting_effect` | `conditional:then:choose` | When you play me, if you control 7 or more runes, choose an enemy gear. If it's [Empowered], disempower it. Otherwise, kill it. |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) / Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that… |
| 44 | `ven-044-166` Astral Heron | `unsupported_node` | `delayed:scope:none` | When you play your first card each turn, if I'm at a battlefield, your next card costs :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: less. |
| 45 | `ven-045-166` Helm of Suppression | `unsupported_ability` | `static:cost_modifier:condition:instead` | [Empower] :rb_energy_4::rb_rune_calm: (:rb_energy_4::rb_rune_calm:: Empower this. Use only if not Empowered.) / Opponents' spells cost :rb_energy_1: more. If th… |
| 53 | `ven-053-166` Otterpus | `unsupported_ability` | `replacement:conquered` | If a player would score 1 point from conquering or holding during their first or second turn, they draw 1 instead. |
| 55 | `ven-055-166` Applied Researchers | `unsupported_ability` | `static:empowered:cost_modifier` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) / [Empowered][>] Your spells cost :rb_energy_1::rb_rune_rainbow: less, to a mini… |
| 59 | `ven-059-166` Shock Blast | `unsupported_node` | `cost_modifier:condition:existence:filter:no_type` | [Action] (Play on your turn or in showdowns.) / This costs :rb_energy_2: less if you control something that's [Empowered]. / Deal 4 to a unit at a battlefield. |
| 61 | `ven-061-166` Decree of Insight | `unsupported_node` | `modifier:operation:ignore_keyword` | [Reaction] (Play any time, even before spells and abilities resolve.) / Ignore [Deflect] while paying this spell's cost. / Give an enemy Body (:rb_rune_body:) u… |
| 63 | `ven-063-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 63 | `ven-063a-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 65 | `ven-065-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) / When I conquer, if you've played a non-token unit, a non-token gear, … |
| 67 | `ven-067-166` Bottled Constellation | `unsupported_node` | `cost_gated:optional:kill:several` | At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point. |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. / [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) / [Empowered][>] Your spells and abilities can't be … |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. / [Empower] :rb_energy_3: / [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give … |
| 74 | `ven-074-166` Legion Marauder | `unsupported_ability` | `activated_cost:cost_choice` | [Empower] — :rb_energy_1: or :rb_rune_body: (Pay either cost: Empower me. Use only if not Empowered.) / [Empowered][>] I have +1 :rb_might:. |
| 75 | `ven-075-166` Platewyrm Egg | `unsupported_effect` | `add_resource:conditional` | This enters exhausted. / [Empower] — :rb_energy_1:, :rb_exhaust: (Pay the cost: Empower this. Use only if not Empowered.) / [Reaction][>] :rb_exhaust:: [Add] :r… |
| 80 | `ven-080-166` Noxian Demolitionist | `targeting_effect` | `optional:kill:filter:statComparisons:energy_cost` | When I conquer, you may kill a gear with Energy cost no more than my Might. |
| 82 | `ven-082-166` Profiteer | `unsupported_node` | `cost_gated:optional:disempower:other` | When you play me, you may disempower something you control to empower a legend, unit, or gear. |
| 83 | `ven-083-166` Rampage | `targeting_effect` | `modifier:determiner:the` | As you play this, you may pay :rb_rune_body: as an additional cost. / Choose a friendly unit and an enemy unit. If you paid the additional cost, give the friend… |
| 85 | `ven-085-166` Decree of Strength | `targeting_effect` | `choose:filter:domainIds` | Choose an opponent. They reveal their hand and you choose a Mind (:rb_rune_mind:) card from it. They recycle that card. |
| 86 | `ven-086-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: (:rb_rune_body::rb_rune_body:: Empower me. Use only if not Empowered.) / [Empowered][>] If a spell or ability that choose… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `optional:empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 91 | `ven-091-166` Corrupted Dragon | `unsupported_ability` | `replacement:entered_board:condition:logical` | If your score is not within 3 points of the Victory Score, I enter ready. / When I attack, you may move any number of enemy units here each with 5 :rb_might: or… |
| 95 | `ven-095-166` Shadow Order Disciple | `unsupported_node` | `cost_gated:optional:burn` | When I move, you may [Burn 1] to give me +1 :rb_might: this turn. (To Burn 1, put the top card of your Main Deck into your trash.) |
| 96 | `ven-096-166` Shadowblade Lurker | `unsupported_ability` | `static:cost_modifier:countedBy:count:zone:filter:sharesNameWithSource` | I cost :rb_energy_2: less for each card with my name in your trash. |
| 97 | `ven-097-166` Spiderling | `unsupported_ability` | `static:amount:count:filter:excludes` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / I have +1 :rb_might: for each other unit you control here with my name. / You… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
| 99 | `ven-099-166` Tornado Warrior | `targeting_effect` | `optional:empower:filter:no_type` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / When you play me from face down, you may empower something here. Disempower i… |
| 101 | `ven-101-166` Gust Monk | `unsupported_node` | `cost_gated:banish` | You may pay :rb_energy_1: as an additional cost to play me. / When you play me, if you paid the additional cost, banish a card from any trash to give a unit [As… |
| 103 | `ven-103-166` Shadows of the Past | `unsupported_effect` | `return:from:trash:owner:none` | Return up to 2 units from trashes to their owners' hands. |
| 104 | `ven-104-166` Tail-Cloaked Matriarch | `unsupported_effect` | `play:binding:unrecorded` | [Empower] :rb_energy_2::rb_rune_chaos: (:rb_energy_2::rb_rune_chaos:: Empower me. Use only if not Empowered.) / When I become [Empowered], you may choose a unit… |
| 106 | `ven-106-166` Wind and Ghosts | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | [Action] (Play on your turn or in showdowns.) / Choose a unit at a battlefield. If it has 3 :rb_might: or less, banish it. Otherwise, return it to its owner's h… |
| 107 | `ven-107-166` Decree of Discord | `targeting_effect` | `return:filter:domainIds` | Return any number of enemy Order (:rb_rune_order:) units with total Might 5 or less to their owners' hands. |
| 108 | `ven-108-166` Forgotten Relic | `unsupported_node` | `delayed:nested:subject` | When you play this or at the start of your Beginning Phase, [Burn 1]. When you burn a unit this way, do this: Give a friendly unit +:rb_might: equal to the burn… |
| 111 | `ven-111-166` Minah Swiftfoot | `unsupported_node` | `choice:mode:0:unsupported_field:discard.source:each_player:chooses` | When I move to a battlefield, choose one — / Each player discards 1. / Each player draws 1. |
| 112 | `ven-112-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. (It has "When I attack, you may banish a unit from your trash. If you do, give me [Ass… |
| 112 | `ven-112a-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. / [Action][>] :rb_energy_1::rb_rune_chaos:: Move me and a Shadow Clone you control to … |
| 113 | `ven-113-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. (Put the top 2 cards of your Main Deck into your trash.) / When I conquer, give a spell in your trash [Flow] equal to its cost this … |
| 113 | `ven-113a-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. / When I conquer, give a spell in your trash [Flow] equal to its cost this turn. |
| 114 | `ven-114-166` Kharox | `targeting_effect` | `optional:sequence` | [Empower] :rb_energy_6::rb_rune_chaos::rb_rune_chaos: (:rb_energy_6::rb_rune_chaos::rb_rune_chaos:: Empower me. Use only if not Empowered.) / When I become [Emp… |
| 115 | `ven-115-166` Ocean Drake | `targeting_effect` | `optional:return:filter:lacksTags` | You may play me to an open battlefield. / When you play me, you may return a non-Dragon unit to its owner's hand. |
| 117 | `ven-117-166` Disciple of Shen | `unsupported_ability` | `static:target:self` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / I have [Shield 3] while I'm at a battlefield with exactly one other unit you … |
| 119 | `ven-119-166` Keeper of Law | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:controller:friendly` | I cost :rb_energy_2::rb_rune_order: less if you control a battlefield with exactly two units there. |
| 125 | `ven-125-166` Hungry Wolf | `unsupported_node` | `modifier:permission:activate_this_ability` | :rb_rune_order:: Ready me and give me +1 :rb_might: this turn. Use only if you've chosen an enemy unit this turn and only once each turn. |
| 127 | `ven-127-166` Lacerate | `unsupported_effect` | `disempower` | Choose a unit. If it's [Empowered], disempower it. Then kill it if it has 3 :rb_might: or less. / [Flow] :rb_energy_4::rb_rune_order::rb_rune_order: (You may pl… |
| 129 | `ven-129-166` Sacred Protector | `unsupported_ability` | `static:condition:unresolved` | I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control. |
| 130 | `ven-130-166` Aurok General | `unsupported_ability` | `static:empowered:target:each` | [Empower] :rb_energy_3::rb_rune_order: (:rb_energy_3::rb_rune_order:: Empower me. Use only if not Empowered.) / [Empowered][>] Your units that are [Empowered] h… |
| 131 | `ven-131-166` Decree of Unity | `targeting_effect` | `kill:filter:domainIds` | Kill an enemy Chaos (:rb_rune_chaos:) unit or gear. |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` | When you play me, name a spell. / While I'm at a battlefield, opponents can't play spells with that name. |
| 134 | `ven-134-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) / I can be [Empowered] up to three times. / I have +2 :rb_might: for each time I'm [Empowered]. / While I'm… |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` | [Equip] :rb_energy_1::rb_rune_order: (:rb_energy_1::rb_rune_order:: Attach this to a unit you control.) / As this is attached to a unit, choose another friendly… |
| 139 | `ven-139-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: (:rb_energy_3::rb_rune_rainbow:: Empower this. Use only if not Empowered.) / [Action][>] :rb_exhaust:: If it's your tur… |
| 142 | `ven-142-166` Dominus | `unsupported_node` | `grant_ability:activated` | [Action] (Play on your turn or in showdowns.) / This turn, double a unit's Might and give it ":rb_rune_rainbow::rb_rune_rainbow:: Ready me." |
| 143 | `ven-143-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. (I become Empowered if I'm not already.) / [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 148 | `ven-148-166` Shadow Dash | `unsupported_effect` | `move:to:battlefield:chosen` | Move an enemy unit to a battlefield where you have units. If you have exactly two units there, they each get +1 :rb_might: this turn. / [Flow] :rb_energy_5::rb_… |
| 149 | `ven-149-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: (:rb_energy_2::rb_rune_rainbow::rb_rune_rainbow:: Empower me. Use only if not Empowered.) / :rb_energy… |
| 152 | `ven-152-166` Rebuttal | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a spell with Energy cost no more than :rb_energy_4:.  You may pay :rb_rune_rainbo… |
| 156 | `ven-156-166` Lightning Rush | `targeting_effect` | `optional:choose:filter:no_type` | Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. / [Flow] :rb_energy_2::rb_rune_rainb… |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
| 173 | `ven-173-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] / When I conquer, if you've played a non-token unit, a non-token gear, and a spell this turn, you score 1 point. |
| 178 | `ven-178-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 181 | `ven-181-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: / [Empowered][>] If a spell or ability that chooses me would stun me, give me -:rb_might:, or return me to hand, give me … |
| 185 | `ven-185-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) / I can be [Empowered] up to three times. / I have +2 :rb_might: for each time I’m [Empowered]. / While I'm… |
| 186 | `ven-186-166` Morgana, Vindictive | `unsupported_node` | `marked_damage` | [Ambush] / When you play me, deal damage to a unit equal to the damage marked on it. |
| 189 | `ven-189-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: / [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready… |
| 189 | `ven-189-star-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: / [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready… |
| 191 | `ven-191-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. / [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 191 | `ven-191-star-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. / [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 194 | `ven-194-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: / :rb_energy_1:, :rb_exhaust:: Ready a gear. / [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gea… |
| 194 | `ven-194-star-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: / :rb_energy_1:, :rb_exhaust:: Ready a gear. / [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gea… |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — au présent, remplacé et non superposé : `17` `#le-joueur-qui-choisit` (190.6.c,
  « *here* » écrit en prédicat, « *another* » = l'objet du fait, « *non-token* ») à la place du paragraphe qui nommait les
  refus d'`Abandoned Hall` et de `Star Spring` ; `18` `#avec-ce-mot-clef` (la population avec un mot-clef, la baisse
  continue qui se retranche) ; `11` « *alone* » au siège du visé (`Forbidding Waste` sort des refus nommés), « *while you
  control this battlefield* » avec le « *if* » relevé ; `07` le payeur d'`Altar of Blood` ; `06` l'activée accordée aux
  deux camps ; `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.83** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-joueur-qui-choisit-controle` (l'item d'une capacité de lieu peut
  appartenir à l'autre siège ; le panneau de la Chain ne dit pas pourquoi) ; zéro ligne de JS ;
- ADR 0119 ; `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
