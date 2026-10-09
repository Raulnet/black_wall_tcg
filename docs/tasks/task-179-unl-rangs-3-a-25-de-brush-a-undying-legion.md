# Task 179 — UNL, rangs 3 à 25 : de Brush à Undying Legion

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 17 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-05 (plan 29, première task)**, sur le relevé d'UNL que la 171 a rendu
([`#releve-unl`](task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#releve-unl), `main` `5b66b223` :
185 / 792 / 203, UNL **108 impressions refusées / 88 noms**). Règles du plan 27 inchangées : ordre
de collection, code générique (écrit pour X, jamais pour la carte imprimée), numéros **relus dans le
texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une carte qui n'entre pas garde
un refus nommé avec sa raison et son coût. ADR 0065 tenu (mécanique et décision découplées), zéro
ligne de JS (un écart d'écran se consigne dans `plateau.md`).

Le plan 29 dépile UNL par rang en neuf tasks de ~10 textes : **179** (3-25), 180 (31-51), 181 (53-82),
182 (83-108), 183 (118-142), 184 (144-163), 185 (164-177), 186 (181-200), 187 (205-215, les huit
battlefields, et la fin du Set).

## Le fait — RELEVÉ (main `5b66b223`, UNL 108 impressions / 88 noms)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Brush (jeton) | t03 | `unsupported_effect` | `optional:replace` | — (créé par Green Father) |
| Buff (jeton) | t04 | `unsupported_ability` | `static:permission:multiple_buffs` | — |
| Towering Pairofant | 8 | `unsupported_ability` | `replacement:entered_board:condition:event_occurred` | Vi Champion Deck |
| Lotus Trap | 13 | `unsupported_effect` | `double:attribute:none` | — |
| Monster Harpoon | 14 | `unsupported_node` | `conditional:replaces_previous:existence:named_conditions` | — |
| Right of Conquest | 15 | `unsupported_node` | `count:filter:type:battlefield` | Vi Champion Deck |
| Scorchclaw | 16 | `unsupported_ability` | `replacement:entered_board:condition:comparison` | — |
| Square Up | 17 | `unsupported_ability` | `additional_cost:repeat:discard` | Vi Champion Deck |
| Dancing Grenade | 20 | `unsupported_effect` | `play:source:controller_of_binding` | — |
| Undying Legion | 25 | `unsupported_ability` | `static:optional:alternate_cost:legion` | — |

Dix textes, dix impressions. Avec le ⚖️ n°1 en A, **Green Father** (rangs 195 et 233, trois
impressions, `unsupported_effect` `replace`, liste Best Of Ivern Rqutrecht) entre dans cette task et
quitte la 186.

## 1. Brush — « *Bird, Cat, Dog, Poro, and Ivern units here have +1 [M]. — When you score here, you may replace this with the battlefield it replaced.* » (438, 438.1.a, 438.5, 438.7, 438.7.b, 438.7.c, 184)

Un **jeton de Battlefield**. Deux textes : une passive de lieu à filtre de **tags** (le `FriendlyGrant`
`$anySide` des battlefields de la 159, le tag lu par `TagVocabulary` de la 113 — « here » vaut pour
les unités des deux joueurs, la carte ne dit pas « friendly ») et un déclencheur de Score optionnel
dont l'effet est le **Swap Back** de la 438.7 : le jeton cesse d'exister et la carte d'origine revient
à sa place en héritant des effets et statuts courants (438.7.b) ; rien en Banishment → jamais
(438.7.c).

**⚖️ n°1 — A** : écrire la 438 **entière** ici, avec son seul producteur — `Green Father` (« *When
you conquer or hold, you may exhaust me to replace that battlefield with a Brush battlefield token* »,
un Legend) —, parce qu'un jeton sans producteur n'est jouable par aucune paire CPU et que les deux
cartes sont la même règle. Le Battlefield remplacé va en Banishment comme **Replaced** et non comme
Banished (438.4, 438.5, 438.5.a) ; le jeton est le **même Game Object** pour ce qui le visait
(438.1.a) : contrôle, unités présentes, carte face cachée, Score déjà pris ce tour restent ceux du
lieu. B : refus nommé des deux, la 438 confiée à la 186. **A**, schéma attendu (le lieu remplacé doit
se relire depuis l'état).

## 2. Buff — « *A unit may have no more than one buff at a time.* » (702.3, 702.3.a)

Le carton-rappel du compteur, et son texte **est** la 702.3. Relever d'abord ce que le moteur fait
d'un second Buff posé sur une unité déjà Buffée (`buffs: int` depuis le schéma 1.58 — lire qui peut
monter au-delà de 1 et sous quelle règle). Si la 702.3.a est appliquée, la carte entre comme une
passive sans effet propre, la stance de `[Unique]` (169) ; si elle ne l'est pas, c'est un défaut à
nommer et à corriger par la règle, pas par la carte.

## 3. Towering Pairofant — « *[Assault]. If a unit died this turn, I enter ready.* » (369.3, 370.3)

Un Replacement d'entrée (369.3) sous condition d'un **fait du tour** : une unité (n'importe laquelle,
la carte ne dit pas « friendly ») est morte ce tour — au registre du tour (`TurnLedger`). Le motif
`replacement:entered_board:condition:*` porte aussi `Shadow Watcher` (37 : une unité AMIE morte
pendant TA Beginning Phase), `Scorchclaw` (n°7), `Bandle Soldier` (151) et `Wuju Master` (191) :
l'écrire générique sur le prédicat ; celles dont le prédicat existe entrent en avance, les autres
gardent un refus qui nomme l'obstacle suivant.

## 4. Lotus Trap — « *[Hidden]. [Reaction]. Choose a unit…* » : le doublement (432, 432.1.a)

Texte tronqué au relevé — le lire en entier au lancement. Le refus `double:attribute:none` dit que
l'attribut doublé n'est pas lu. 432.1.a : doubler crée un effet qui module l'attribut du montant
**courant au moment de l'action** pour la durée dite — un `ModifierInstruction` au montant dérivé
(`DerivedAmount::ofBoundStat()`, 121), snapshotté à l'application (477.3.b, la 92). Jouée depuis la
face cachée, sa cible se prend au lieu où elle était cachée (811.1.d.2).

## 5. Monster Harpoon — « *[Action]. Deal 2 to a unit at a battlefield. If you control a facedown card, deal 4 to it instead.* » (369.1, 421, 811.5.a)

Un « instead » qui remplace l'instruction précédente par une condition d'**existence** : le
contrôleur a une carte face cachée (à n'importe quel lieu qu'il contrôle). Le `replaces_previous`
existe (Combat Experience et d'autres le partagent) ; ce qui manque est la condition nommée. Un seul
Deal de 4, pas 2 puis 4.

## 6. Right of Conquest — « *Draw 1, then draw 1 for each battlefield you or allies control.* » (190.2, 190.2.b, 483.2.a)

Le compte des battlefields contrôlés : `PlayerStat::OtherBattlefieldsControlled` (171, Seat of Power)
en est la variante « other » ; ici tous. « *or allies* » sans référent en Duel, la lecture de la 171.

## 7. Scorchclaw — « *[Hunt 2]. [Level 3][>] I have +1 [M] and enter ready.* » (823.1.c, 824.1.b.1, 824.1.c, 369.3)

`[Hunt 2]` : relever si `Hunt` est écrit pour X (823.1.c.3, 823.2 — les valeurs accordées se
somment). La Dependent Ability de `[Level 3]` porte **deux** effets : une passive de Might (le
`static:level` existe) et un Replacement d'entrée (n°3), dont la condition est une comparaison d'XP
du contrôleur lue **au moment où la carte entre** (370.3 : évalué en entrant dans la zone).

## 8. Square Up — « *[Repeat] — Discard 1. Give a unit [Assault 4] this turn.* » (820.1.c, 820.1.c.1, 820.1.d, 820.2, 356.2.b)

Un `[Repeat]` dont le coût est une **action** et non des ressources. 820.1.c.1 : c'est un Additional
Cost payé aux étapes de jeu de la carte — le chemin du coût optionnel composite (126) et de la
défausse en coût. La carte défaussée est choisie au paiement ; l'exécution répétée refait ses choix
(820.2, 820.2.a : la seconde cible peut différer). Les « when you discard me » partent (178, entrée 1).

## 9. Dancing Grenade — « *Deal 2 to a unit. Its controller may play this spell again for [A]. If they do, this deals 1 additional Bonus Damage for each time this spell has dealt damage…* » (712, 713, 417.4, 417.5)

Texte tronqué — le lire en entier. Trois choses neuves : **un autre joueur** (le contrôleur de
l'unité visée) se voit offrir de jouer CE sort, pour un coût écrit ; le sort rejoué change de
contrôleur (`playedBy`, 162) et repasse par les étapes de jeu (cible, paiement) ; un **compte porté
par le sort** (le nombre de fois qu'il a infligé des dégâts) alimente son Bonus Damage. Relire où va
la carte entre deux jeux (elle ne passe pas par le Trash de son propriétaire si elle est rejouée —
à établir par le texte et la règle des sorts joués par un effet, 390.3.a).

**⚖️ n°2 — A** : l'écrire — l'offre faite au siège du contrôleur de la cible par un oui / non
existant (`rescost:`, comme Card Sharp), le sort joué en résolution par la frame parquée (ADR 0070,
la 161), le compte sur l'item de Chain avec schéma. B : refus nommé avec son coût. **A.**

## 10. Undying Legion — « *[Legion][>] You may play me from your trash for [3][C].* » (812.1.b.1, 812.1.c, 366.1)

La 366.1 cite la carte : la passive ne s'applique que lorsqu'elle est au Trash. Une **origine de
jeu** de plus (le Trash, après la main, la Champion Zone et la face cachée) à un **coût alternatif**
écrit, ouverte seulement quand `[Legion]` est active (812.1.c : une AUTRE carte finalisée par ce
joueur ce tour, `CardFinalized` de la 111). Le Trash est Public : l'offre se sert aux deux sièges
sans masquage. `Death from Below` (186) et `Jhin` (89) partagent « play … for [coût] » : lire le coût
alternatif génériquement.

## Ce qui existe (fichiers)

- `FriendlyGrant.php` (`$anySide`, `$tags`), `TagVocabulary`, les battlefields de la 159 et de la 171 ;
- `TurnLedger`, les Replacements d'entrée (`Accelerate`, Master Yi), `static:level` ;
- `DerivedAmount::ofBoundStat()` (121), le snapshot d'un montant (92) ;
- `PlayerStat::OtherBattlefieldsControlled` (171) ;
- le coût optionnel composite (126), `[Repeat]` en ressources (42, 171 Marai Spire), la défausse en coût ;
- `EachSeatMayInstruction` (171), `playedBy` (162), la frame parquée (ADR 0070) ;
- `Hide.php`, jouer depuis la face cachée (135), `CardFinalized` / `[Legion]` (111).

## Tranches

- **T1** — les entrées et les passives : Towering Pairofant (n°3), Scorchclaw (n°7), Buff (n°2),
  Right of Conquest (n°6).
- **T2** — les sorts : Lotus Trap (n°4), Monster Harpoon (n°5), Square Up (n°8), Undying Legion (n°10).
- **T3** — Brush et Green Father (n°1, ⚖️ n°1), Dancing Grenade (n°9, ⚖️ n°2).
- **T4 — la mesure** : couverture globale ET par Set (`var/set-coverage.php`), carte à carte ;
  paires CPU 30 parties, « avant » rejoué sur la base : Lux Proving Grounds / Garen Proving Grounds
  (référence **12-18 / 21 614**), `Vi Champion Deck` / Garen (Pairofant, Right of Conquest, Square
  Up), `Best Of Ivern Rqutrecht` / Garen (Green Father, Brush) ; 0 gel ; chaque déplacement
  **expliqué par la carte**, graine par graine ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; `.agent` du plugin
  par ancre ; le relevé d'UNL restant, par rang, pour que la 180 parte sur un fait frais.

## Sortie attendue

−10 textes UNL (10 impressions), plus Green Father (3) ; UNL 108 → ~95. Schéma attendu pour la 438
(et le compte de Dancing Grenade) — un numéro, un ADR (prochain : **0110** ; schéma courant 1.75,
CardAst 2.167, 4 042 tests).

## Livrée

Worktree `agent-a5e722f9cf7f96a2b` (branche `worktree-agent-a5e722f9cf7f96a2b`), **opus-moteur**, 2026-10-05, sur
`main` `4969f02d`. **Dix impressions entrent, sept des dix textes du cadrage plus `Green Father` ×3** ; trois textes
gardent un refus nommé. Couverture 185 / 792 / 203 → **187 / 800 / 193**, UNL refusées 108 → **98**
([`#couverture-179`](#couverture-179)). Schéma d'état **1.76**
([ADR 0110](../adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md)) ; CardAst inchangé (2.167), aucun
artefact ne change. Commits `e0041cb4` (T1), `daf9bc3a` (T2-T3), puis T4-T5.

- **T1 — les entrées et les passives.** `Towering Pairofant` : « *If a unit died this turn* » lu par le lecteur de la 151
  (`EventOccurredConditionShape`) à l'instant de l'entrée (369.3, 370.3 — `EntryStateShape` `#un-fait-du-tour`).
  `Scorchclaw` : le Replacement d'entrée du `[Level 3]` lit l'XP du contrôleur par `XpConditionShape` (824.1.b.1 —
  `#un-seuil-dxp`) ; `[Hunt 2]` était déjà écrit pour X. `Buff` : son texte EST la 702.3, que `Buff::place()` applique
  déjà (702.3.a) — la carte entre sans restriction de plus (`PassiveAbility` `#le-rappel-de-la-702-3`). `Right of
  Conquest` : `PlayerStat::BattlefieldsControlled` (190.2), la lecture de la 171 sans exclusion de source.
- **T2 — les sorts.** `Monster Harpoon` : « *if you control a facedown card* » sans zone écrite est la population de la
  149 (107.3.a — `ExistenceConditionShape` `#une-carte-face-cachee`), sous le `replaces_previous` existant : un seul
  Deal, de 4. `Undying Legion` : le Trash s'ouvre à son coût `[3][Fury]` tant qu'une autre carte a été finalisée ce
  tour (366.1, 812.1.c — `OptionalPlayShape` `#legion-depuis-le-trash`, `AlternatePlayCost::Legion`).
- **T3 — la 438 (⚖️ n°1 en A).** `Game/Action/Replace` : le jeton garde l'instance du lieu (438.1.a), le remplacé part
  au Bannissement de son propriétaire marqué `replacedBy` (438.5, 438.5.a), le Swap Back le rend sous la même instance
  (438.7.b), rien à échanger ne fait rien (438.7.c), un jeton remplacé cesse d'exister (438.6).
  `ExecutableEffect::Replace` (le pas porte le jeton, `null` = Swap Back), `RiftboundEffectCompiler` `#replace`.
  `Green Father` ×3 et `Brush` entrent.
- **T4 — la mesure** ([`#cpu-179`](#cpu-179)).
- **T5 — la documentation et le relevé d'UNL restant** ([`#releve-unl-180`](#releve-unl-180)).

### Écarts au cadrage, nommés

1. **⚖️ n°2 — la condition du A ne tient pas dans cette task : `Dancing Grenade` garde son refus**
   (`unsupported_effect: play:source:controller_of_binding`). Le A demande TROIS pièces dont aucune n'existe : une offre
   faite au siège du contrôleur de la CIBLE en pleine résolution (le joueur désigné par un rang lié, et non un « *you
   may* » du contrôleur — `EachSeatMayInstruction` pose la question à chaque siège, pas à un siège lié) ; le rejeu du sort
   QUI RÉSOUT depuis la Chain, par un autre contrôleur, repassant par cible et paiement (la frame de la 161 joue une
   carte d'une zone, pas l'item en cours) ; et le compte « *each time this spell has dealt damage this turn* », porté par
   l'objet à travers ses rejeux (417.4, 713), qu'aucune clef d'item ne garde. Coût estimé : une task entière avec son
   schéma (la clef du compte). Le refus reste par son nom, la carte n'est jouable nulle part.
2. **`Lotus Trap` garde son refus** (`double:attribute:none`), et **le numéro du cadrage est faux** : le texte entier
   (relu au corpus) est « *Choose a unit. Double all damage that would be dealt to it this turn.* » — ce n'est PAS la
   432 (doubler un attribut numérique, 432.1.a) mais un **Replacement** de dégâts pour le tour (369 / 370, « *would* »),
   le jumeau multiplicatif de la prévention (437, `DamagePrevention`). La grammaire perd « *damage that would be dealt* »
   (aucun attribut écrit), donc il faudrait un attribut de CardAst (schéma 2.168), une sorte d'effet actif « dégâts
   reçus doublés » (schéma d'état) et un lecteur au site de `DamagePrevention`. Coût : une task.
3. **`Square Up` garde son refus** (`additional_cost:repeat:discard`) : un `[Repeat]` dont le coût est une DÉFAUSSE
   (820.1.c.1, 356.2.b) demande que la déclaration de la répétition passe par le chemin des coûts de carte non standard
   (`CardAdditionalCost`, la question « quelle carte » posée au paiement) au lieu du montant en ressources que
   `AdditionalCost::Repeat` additionne. Les deux chemins existent séparément ; les joindre est un chantier de l'offre
   (`RiftboundPlayableCard` `#au-plus-un`). Coût : une tranche.
4. **`Dancing Grenade` : numéros du cadrage** — relus au `grep -nE` : la 712 est un **titre** (« *#### 712. Bonus
   Damage* »), la substance est 713-715 ; la 390.3.a parle des « *then recycle/banish it* » retardés et ne dit pas où va
   un sort rejoué. Sans objet pour une carte qui n'entre pas, nommé pour la task qui la reprendra.
5. **`Shadow Watcher`** (rang 37) change de nom de refus sans entrer : `replacement:entered_board:condition:event_occurred`
   → `…:event_occurred:phase` — le prédicat existe, la phase (« *during your Beginning Phase* ») non.
6. **`Bandle Soldier`** (151) et **`Wuju Master`** (191), que le cadrage citait pour le même motif, butent ailleurs
   (`static:level:replacement`, `static:level:target:each`) : rien n'entre en avance.
7. **Commits** : T2 et T3 partagent un commit — `RiftboundEffectCompiler` et le fichier de test de la task portent les
   deux tranches, et `git add -p` n'est pas disponible ici.
8. **`GameSessionTriggerTest`** prenait `Brush` comme « *un Battlefield dont le Score n'écoute pas, faute d'effet
   exécutable* ». Brush entrant, plus AUCUN Battlefield refusé du corpus n'écoute `held` ni `conquered` (mesuré) : le
   siège prend `Bandle Tree`, qui n'écoute aucun Score, et la moitié « non exécutable » est nommée sans occupant.
9. **Aucun siège CPU ne remplace un lieu** : le « *you may exhaust me* » de `Green Father` est le coût de base OPTIONNEL
   de sa déclenchée (383.3.a), que `declines_optional_costs` décline — 99 fois sur 30 parties
   `Best Of Ivern Rqutrecht` / Garen. C'est l'aveu de l'ADR 0065 : le mécanisme est livré, la décision viendra du plan.

<a id="mesures"></a>
## Mesures

### Le relevé d'entrée — `main` `4969f02d`, avant toute ligne de code

`make effects-coverage` : **185 / 792 / 203** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, SFD 45 / 240 / 2, **UNL 26 / 154 / 108**, VEN 21 / 114 / 93. Les dix textes du dossier et les
trois `Green Father` sont refusés sous les motifs du relevé de la 171, mot pour mot : **aucune carte du dossier n'était
déjà entrée**.

<a id="couverture-179"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`4969f02d`) | 185 | 792 | 203 |
| après | **187** | **800** | **193** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| SFD | 45 / 240 / 2 | 45 / 240 / 2 |
| UNL | 26 / 154 / 108 | **28 / 162 / 98** |
| VEN | 21 / 114 / 93 | 21 / 114 / 93 |

Comparaison carte à carte des deux `var/set-coverage.json` — **10 cartes entrent, toutes d'UNL** : `Towering
Pairofant`, `Scorchclaw`, `Undying Legion`, `Green Father` ×3, `Brush`, `Buff` (sans effet) ; `Monster Harpoon`,
`Right of Conquest` (avec effet). **Un refus change de nom sans entrer** : `Shadow Watcher` (`…:event_occurred` →
`…:event_occurred:phase`). Aucune autre ligne ne bouge.

<a id="cpu-179"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `4969f02d` (`git checkout 4969f02d -- src`, `cache:clear --no-debug`), « après » sur
`daf9bc3a`.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — identique graine par graine |
| Vi Champion Deck / Garen Proving Grounds | 9-21, 16 341, 790 | **10-20, 16 917, 845** | 14 sur 30 |
| Best Of Ivern Rqutrecht / Garen Proving Grounds | 3-27, 15 098, 887 | **3-27, 15 308, 887** | aucune en demi-tours ; +210 pas |

**0 gel sur 180 parties** (30/30 terminées partout).

- **Vi** — `Towering Pairofant` et `Right of Conquest` deviennent jouables (`Square Up` reste refusée). Les **14 graines
  déplacées** en demi-tours (2, 3, 4, 10, 11, 12, 14, 15, 17, 18, 19, 22, 29, 30) jouent TOUTES au moins l'une des deux,
  lu au journal (`session_decisions`, `play:` de `unl-008-219` / `unl-015-219`) : Pairofant ×2 (2, 10, 14, 17, 29),
  ×1 (3, 11, 18, 19, 22), Right of Conquest seule (4, 12, 15, 30). Neuf autres graines les jouent sans que le nombre de
  demi-tours bouge (1, 5, 6, 7, 20, 21, 24, 25, 26). `draw` résolu 37 → **72** (+35, les pioches de Right of Conquest) ;
  cartes jouées 790 → 845.
- **Ivern** — `Green Father` (le Legend de la liste) écoute désormais : **99** déclenchements dont le coût de base
  optionnel « *exhaust me* » est décliné (`basecost:decline`, `declines_optional_costs`), sans remplacer aucun lieu.
  Les +210 pas sont ces déclenchements (pose, Priority, retrait 383.3.a.2) ; aucune issue ne bouge, aucune graine ne se
  déplace en demi-tours.
- **Lux / Garen** — aucune des cartes entrantes n'est dans ces listes : référence **12-18 / 21 614**, identique.

### Les gardes d'avant de rendre

`make test` **4 049 tests verts** (4 042 → 4 049 : +8 du fichier de la task, −1 par le provider de
`RiftboundPassiveRestrictionTest` devenu celui du `Buff` ; 3 notices PHPUnit, celles de la base) ; `make stan` sans
erreur ; `make cs-check` propre ; `make test-suites-check` (4 049 = somme des suites) ; `make docs-check` (0 ancre
cassée) ; `make moteur-check GAME=riftbound` ; `make adr-index` (111 ADR) ; `make js-check`, `make js-test` (287) ;
`make db-e2e` puis `make js-e2e-full` **99 passés** ; `make rules-check` vert après le recensement régénéré.

<a id="releve-unl-180"></a>
## Le relevé d'UNL restant — ce sur quoi la 180 se cadre (`main` + task-179)

**98 impressions UNL refusées** (80 noms), par motif : `unsupported_ability` 31, `unsupported_node` 31, `targeting_effect` 14, `trigger_subject_unknown` 7, `unsupported_effect` 6, `unsupported_trigger` 5, `unsupported_field` 3, `unsupported_keyword` 1.

Par tranche de rang : 1–50 : 12, 51–100 : 22, 101–150 : 25, 151–200 : 24, 201–250 : 15 (rangs `t…` des jetons comptés à leur numéro).

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 13 | `unl-013-219` Lotus Trap | `unsupported_effect` | `double:attribute:none` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a unit. … |
| 17 | `unl-017-219` Square Up | `unsupported_ability` | `additional_cost:repeat:discard` | [Repeat] — Discard 1 (You may pay the additional cost to repeat this spell's effect.) / Give a unit [Assault 4] this turn. (+4 :rb_might: while it's an attacker.) |
| 20 | `unl-020-219` Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` | Deal 2 to a unit. Its controller may play this spell again for :rb_rune_rainbow:. If they do, this deals 1 additional Bonus Damage for each time this spell has dealt dama… |
| 31 | `unl-031-219` Combat Experience | `unsupported_ability` | `static:level:duration:this_turn` | [Reaction] (Play any time, even before spells and abilities resolve.) / Give a unit +1 :rb_might: this turn. / [Level 6][>] Give it +3 :rb_might: this turn instead. (Whil… |
| 37 | `unl-037-219` Shadow Watcher | `unsupported_ability` | `replacement:entered_board:condition:event_occurred:phase` | If a friendly unit died during your Beginning Phase this turn, I enter ready. |
| 38 | `unl-038-219` Skyward Strike | `unsupported_ability` | `static:level:action` | Move an enemy unit. / [Level 6][>] [Stun] an enemy unit. (While you have 6+ XP, get the effect. A stunned unit doesn't deal combat damage this turn.) |
| 40 | `unl-040-219` Wuju Apprentice | `unsupported_ability` | `static:level:triggered` | [Hunt] (When I conquer or hold, gain 1 XP.) / [Level 6][>] When you play me, draw 1. (While you have 6+ XP, get the effect.) |
| 42 | `unl-042-219` Back Off | `unsupported_node` | `conditional:named:was_played_from_hand` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Action] (Play on your turn or in showdowns.) / [Stun] a unit. (It doesn't deal combat … |
| 45 | `unl-045-219` Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` | [Action][>] Exhaust a unit you control, :rb_exhaust:: Move a different unit you control to the location of the unit you exhausted to pay for this ability. |
| 46 | `unl-046-219` Friendship | `unsupported_node` | `modifier:amount:binary:right:tag_coverage_count` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a unit. Give it +1 :rb_might: this turn for each of the following tags among your units — B… |
| 49 | `unl-049-219` Honeyfruit | `unsupported_ability` | `static:level:activated` | This enters exhausted. / [Reaction][>] :rb_exhaust:: [Add] :rb_rune_rainbow:. (Abilities that add resources can't be reacted to.) / [Level 6][>] [>>][Reaction][>] :rb_exh… |
| 50 | `unl-050-219` Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | When I hold, at the start of your next Main Phase, you may move an enemy unit to this battlefield. |
| 51 | `unl-051-219` Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` | When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a Bi… |
| 51 | `unl-051a-219` Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` | When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a Bi… |
| 53 | `unl-053-219` Scuttle Crab | `unsupported_node` | `modifier:operation:grant_permission` | (Units with 0 :rb_might: can conquer and hold.) / When you play me, draw 1. / [Deathknell][>] Choose an opponent. They reveal their hand. You can look at their facedown c… |
| 54 | `unl-054-219` Tricksy Tentacles | `targeting_effect` | `move:filter:namedConditions:is_same_controller` | Move any number of enemy units with the same controller and a total Might of 8 or less to a single location. |
| 55 | `unl-055-219` Vex, Mocking | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | [Shield] (+1 :rb_might: while I'm a defender.) / [Tank] (I must be assigned combat damage first.) / When you [Stun] an enemy unit at a battlefield, you may move me to tha… |
| 55 | `unl-055a-219` Vex, Mocking | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | [Shield] / [Tank] / When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield. |
| 64 | `unl-064-219` Fate Weaver | `targeting_effect` | `reveal:filter:statComparisons:energy_cost` | When you play me, look at the top 4 cards of your Main Deck. You may reveal a spell with Energy cost :rb_energy_4: or more from among them and draw it. Recycle the rest. |
| 72 | `unl-072-219` Crescent Strike | `targeting_effect` | `deal_damage:reference` | [Action] (Play on your turn or in showdowns.) / Choose a battlefield and an enemy unit there. Deal 4 to that unit and 1 to each other enemy unit there. |
| 78 | `unl-078-219` Sprite Fountain | `unsupported_node` | `activate_triggers:card_played` | [Temporary] (Kill this at the start of its controller's Beginning Phase, before scoring.) / When you play this, play a ready 3 :rb_might: Sprite unit token with [Temporar… |
| 79 | `unl-079-219` Diana, Lunari | `unsupported_trigger` | `role:self` | When a showdown begins here, you may pay :rb_energy_1:. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it. (To Predict, look at t… |
| 79 | `unl-079a-219` Diana, Lunari | `unsupported_trigger` | `role:self` | When a showdown begins here, you may pay :rb_energy_1:. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it. |
| 80 | `unl-080-219` Hwei, Brooding Painter | `unsupported_node` | `type_branch` | When I move, draw 1, then discard 1. Then, do the following based on the discarded card's type: / Spell — Draw 1. / Gear — Ready up to 2 runes. / Unit — Give me +3 :rb_mi… |
| 81 | `unl-081-219` Keeper of Masks | `unsupported_node` | `create_token:undescribed_might:Reflection` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Temporary] (Kill me at the start of my controller's Beginning Phase, before scoring.) … |
| 82 | `unl-082-219` Lillia, Fae Fawn | `trigger_subject_unknown` | `self/unrecorded` | [Accelerate] (You may pay :rb_energy_1::rb_rune_mind: as an additional cost to have me enter ready.) / When I move from a location, play a 3 :rb_might: Sprite unit token … |
| 82 | `unl-082a-219` Lillia, Fae Fawn | `trigger_subject_unknown` | `self/unrecorded` | [Accelerate] / When I move from a location, play a 3 :rb_might: Sprite unit token with [Temporary] there. |
| 83 | `unl-083-219` Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Action] (Play on your turn or in showdowns.) / Choose a unit you control and another u… |
| 86 | `unl-086-219` Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead. |
| 88 | `unl-088-219` Gutter Palace | `unsupported_node` | `conditional:existence:zone:role:none` | At the start of your Beginning Phase, if you have exactly 4 cards in hand and exactly 4 units at battlefields, you win the game. / Discard 1, :rb_exhaust:: Play a 1 :rb_m… |
| 89 | `unl-089-219` Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) / If you've spent :rb_energy_4: or more to play a spell this turn, you may play m… |
| 89 | `unl-089a-219` Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | [Vision] / If you've spent :rb_energy_4: or more to play a spell this turn, you may play me for :rb_rune_mind:. |
| 90 | `unl-090-219` LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` | [Backline] (I must be assigned combat damage last.) / Your [Temporary] effects at my battlefield don't trigger. |
| 90 | `unl-090a-219` LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` | [Backline] / Your [Temporary] effects at my battlefield don't trigger. |
| 101 | `unl-101-219` Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` | Move a unit you control to a battlefield you control. Then, choose an opponent. They move a unit they control to the same battlefield. |
| 103 | `unl-103-219` Disposal Order | `unsupported_node` | `choice:mode:0:targeting_effect:choose:zone:trash` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose one — / Choose up to 3 cards from opponents' trashes. Their owners recycle them. / Draw 1. |
| 104 | `unl-104-219` Gentle Gemdragon | `unsupported_trigger` | `alt:0:filter.tags` | When you play me or another Dragon, ready up to 2 runes. |
| 106 | `unl-106-219` Repulse | `targeting_effect` | `counter:filter:lacksTargetsFilter` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a friendly unit at a battlefield. Counter an enemy spell or ability that chooses it and no … |
| 108 | `unl-108-219` Wily Newtfish | `unsupported_ability` | `static:condition:named:has_gained_xp_this_turn` | If you've gained XP this turn, I have +1 :rb_might: and [Ganking]. (I can move from battlefield to battlefield.) |
| 118 | `unl-118-219` Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` | Any amount of your damage is enough to kill enemy units. / When you play me, choose up to one enemy unit at each location. Deal 1 to them. |
| 118 | `unl-118a-219` Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` | Any amount of your damage is enough to kill enemy units. / When you play me, choose up to one enemy unit at each location. Deal 1 to them. |
| 122 | `unl-122-219` Crescent Guardian | `unsupported_ability` | `static:additional_cost` | If you've played a spell this turn, you may pay :rb_rune_chaos: as an additional cost to play me. If you do, I enter ready. |
| 124 | `unl-124-219` Isolate | `unsupported_effect` | `move:from:battlefield:chosen` | Move an enemy unit from a battlefield to its base. Then, if there's an enemy unit alone at that battlefield, draw 1. |
| 134 | `unl-134-219` Existential Dread | `unsupported_node` | `conditional:replaces_previous:then:differs` | [Action] (Play on your turn or in showdowns.) / [Repeat] :rb_energy_2: (You may pay the additional cost to repeat this spell's effect.) / [Stun] an attacking enemy unit. … |
| 135 | `unl-135-219` Insightful Investigator | `targeting_effect` | `choose:zone:owner:target_binding` | When you play me, choose an opponent. They reveal their hand. You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1. |
| 138 | `unl-138-219` The List | `unsupported_node` | `name_tag` | As you play this, name a tag. (For example, Miss Fortune, Demacia, and Poro are tags.) / :rb_exhaust:: Give a unit with the named tag -2 :rb_might: this turn. |
| 139 | `unl-139-219` Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / Choose a battlefield. An opponent reveals their hand. You may choose a unit from it. Th… |
| 140 | `unl-140-219` Conscription | `targeting_effect` | `conditional:then:choose` | You may spend 5 XP as an additional cost to play this. / Choose an enemy unit at a battlefield with 3 :rb_might: or less. If you paid the additional cost, choose any enem… |
| 141 | `unl-141-219` Evelynn, Entrancing | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Backline] (I must be assigned combat damage last.) / When you play me from face down o… |
| 142 | `unl-142-219` Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost` | [Reaction] (Play any time, even before spells and abilities resolve.) / As an additional cost to play this, kill a friendly unit. / Play a unit from your trash that costs… |
| 144 | `unl-144-219` Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` | I can't be readied. / :rb_rune_chaos:: Move me to an occupied enemy battlefield if my Might is greater than the total Might of enemy units there. |
| 145 | `unl-145-219` Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Backline] (I must be assigned combat damage last.) / Once each turn, when an enemy uni… |
| 145 | `unl-145a-219` Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` | [Hidden] / [Backline] / Once each turn, when an enemy unit dies while I'm at a battlefield, play a Gold gear token exhausted. |
| 146 | `unl-146-219` Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` | While I'm in a showdown, your spells have [Repeat] :rb_energy_2::rb_rune_chaos:. (You may pay the additional cost to repeat the spell's effect.) |
| 147 | `unl-147-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. (It has "Units can move here from anywhere.") / I ca… |
| 147 | `unl-147a-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. / I can't be chosen by enemy spells and abilities. /… |
| 148 | `unl-148-219` Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` | When you play this, banish all units from your trash. / :rb_exhaust:: Play a unit banished with this. (You must pay its costs.) |
| 150 | `unl-150-219` Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` | [Deflect] (Opponents must pay :rb_rune_rainbow: to choose me with a spell or ability.) / When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't m… |
| 150 | `unl-150a-219` Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` | [Deflect] / When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't move it this turn. |
| 151 | `unl-151-219` Bandle Soldier | `unsupported_ability` | `static:level:replacement` | [Level 3][>] I enter ready. (While you have 3+ XP, get the effect.) |
| 154 | `unl-154-219` Crimson Pigeons | `unsupported_ability` | `static:target:self` | I have +2 :rb_might: while I'm attacking with another unit. |
| 156 | `unl-156-219` Loyal Poro | `unsupported_node` | `conditional:look_back` | [Deathknell][>] If I didn't die alone, draw 1. (When I die, get the effect. I wasn't alone if there were other friendly units here.) |
| 163 | `unl-163-219` Mageseeker Investigator | `unsupported_ability` | `static:applied_cost` | Opponents must pay :rb_rune_rainbow: for each unit beyond the first to move multiple units to my battlefield at the same time. |
| 164 | `unl-164-219` Safety Inspector | `unsupported_node` | `for_each:reference:each_player` | You may spend 3 XP as an additional cost to play me. / When you play me, each player must kill one of their units. If you paid my additional cost, you don't kill a unit t… |
| 165 | `unl-165-219` Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` | Choose a friendly unit without [Temporary]. Give it [Temporary]. Draw 2. (Kill it at the start of its controller's Beginning Phase, before scoring.) |
| 166 | `unl-166-219` Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` | [Ambush] (You may play me as a [Reaction] to a battlefield where you have units.) / As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You may … |
| 167 | `unl-167-219` Starhound | `targeting_effect` | `return:filter:tags` | When you play me, return a Bird, Cat, Dog, or Poro from your trash to your hand. |
| 168 | `unl-168-219` Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` | This costs :rb_energy_2: less if you choose a Bird, Cat, Dog, or Poro. / Play a unit with cost no more than :rb_energy_2: and no more than :rb_rune_rainbow: from your tra… |
| 169 | `unl-169-219` Ashe, Focused | `targeting_effect` | `choose:filter:no_type` | When you play me, choose an opponent. They reveal their hand. Choose a card revealed this way and banish it. When they hold, return it to their hand (even if I'm no longe… |
| 170 | `unl-170-219` Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` | You may kill a friendly unit as an additional cost to play me. If you do, I cost :rb_energy_1: less for each Energy it costs and :rb_rune_order: less for each Power it co… |
| 173 | `unl-173-219` Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` | [Reaction] (Play any time, even before spells and abilities resolve.) / As an additional cost to play this, kill a friendly [Mighty] unit. (A unit is Mighty while it has … |
| 174 | `unl-174-219` Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` | The first time a friendly unit dies during your Beginning Phase each turn, each opponent must kill one of their units. |
| 177 | `unl-177-219` Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` | As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. / When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird, C… |
| 177 | `unl-177a-219` Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` | As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. / When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird, C… |
| 181 | `unl-181-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and… |
| 182 | `unl-182-219` Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` | [Repeat] — :rb_energy_1: / :rb_rune_rainbow: / :rb_energy_1::rb_rune_rainbow: (You may pay each additional cost to repeat this spell's effect.) / Choose one you haven't a… |
| 186 | `unl-186-219` Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | Kill a unit at a battlefield. Then, if it had 3 :rb_might: or less, you may play this from your trash for :rb_rune_rainbow:. |
| 191 | `unl-191-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. (While you have 6+ XP, get the effect.) / [Level 11][>] Your units enter ready. |
| 192 | `unl-192-219` Alpha Strike | `unsupported_field` | `deal_damage.distribution` | [Action] (Play on your turn or in showdowns.) / Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields. Then for each unit thi… |
| 196 | `unl-196-219` Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` | I enter ready. / Reduce my cost by :rb_energy_1: for each of the following tags among your units — Bird, Cat, Dog, and Poro. / When I attack while your units have all 4 t… |
| 198 | `unl-198-219` Moonfall | `targeting_effect` | `choose:unrecorded_restriction` | [Action] (Play on your turn or in showdowns.) / Choose a battlefield where you have units. You may move up to one enemy unit to that battlefield. Then give enemy units th… |
| 199 | `unl-199-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 200 | `unl-200-219` Mirror Image | `unsupported_node` | `create_token:undescribed_might:Reflection` | Choose a unit. Play a ready Reflection unit token to your base. It becomes a copy of that unit. Give it [Temporary]. (Kill it at the start of its controller's Beginning P… |
| 205 | `unl-205-219` Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` | When a player plays a spell, they may give a unit they control here +1 :rb_might: this turn. |
| 206 | `unl-206-219` Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` | If a unit here would die during combat, its controller may pay :rb_rune_rainbow::rb_rune_rainbow::rb_rune_rainbow: to heal it, exhaust it, and recall it instead. |
| 208 | `unl-208-219` Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` | Units here with [Temporary] have [Shield]. (+1 :rb_might: while they're defenders.) |
| 210 | `unl-210-219` Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` | While a unit here is defending alone, it has -2 :rb_might:. (It's alone if there are no other friendly units here.) |
| 211 | `unl-211-219` Forgotten Library | `unsupported_node` | `conditional:then:predict` | While you control this battlefield, when you play a spell, if you spent :rb_energy_4: or more, [Predict]. (Look at the top card of your Main Deck. You may recycle it.) |
| 213 | `unl-213-219` Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` | Units here have ":rb_exhaust:: Gain 1 XP." |
| 214 | `unl-214-219` Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` | When a unit here is returned to a player's hand, that player may pay :rb_energy_1: to channel 1 rune exhausted. |
| 215 | `unl-215-219` Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` | The first time a player plays a non-token unit here each turn, they may move another unit they control here to its base. |
| 226 | `unl-226-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and… |
| 226 | `unl-226-star-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and… |
| 231 | `unl-231-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. / [Level 11][>] Your units enter ready. |
| 231 | `unl-231-star-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. / [Level 11][>] Your units enter ready. |
| 235 | `unl-235-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 235 | `unl-235-star-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 238 | `unl-238-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. / I can't be chosen by enemy spells and abilities. /… |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` — `#legion-depuis-le-trash` (neuve) ;
- `…/moteur/07-etat-dentree-replacement-retardees.md` — `#un-fait-du-tour-a-lentree` (neuve) ;
- `…/moteur/09-banish-burn-zones-controle.md` — `#replace` (neuve) ;
- `…/moteur/12-montants-derives.md` — `#tous-les-battlefields` (neuve) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-lieu-remplace-a-lecran` (remontée, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.76** de la table des versions
  ([ADR 0110](../adr/0110-schema-1-76-replace-et-le-trash-ouvert-par-legion.md)), et « *La dernière est la 1.76* »
  (elle disait 1.62, une dérive antérieure corrigée au passage) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md`
  régénérés ; `.agent/*.md` racine (`@`-importés) : **rien**.
