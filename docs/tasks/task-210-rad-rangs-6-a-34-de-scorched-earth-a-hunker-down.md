# Task 210 — RAD, rangs 6 à 34 : de Scorched Earth à Hunker Down

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 26 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-09, première du plan 32** — le plan qui dépile **Radiance au vocabulaire connu** pendant que son
règlement n'est pas publié. Décision Raulnet du 2026-10-09 : « *en attendant les règles pour le nouveau Set Radiance,
on peut déjà commencer l'AST des cartes RAD* ». Règles des plans 29 à 31 inchangées : ordre de collection, code
générique (écrit pour X, jamais pour la carte imprimée), numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé
d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu,
zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5 (étape 11 du runbook de la 188).

<a id="plan-32"></a>
## Le plan 32 — ce qu'il dépile, et ce qu'il laisse nommé au règlement

Relevé sur `main` `6e15dcce` (`var/set-coverage.php`, corpus 1 367) : **RAD 12 · 50 · 115** (177 impressions). Les 115
refusées se séparent en deux populations, et la séparation est la décision de Raulnet du 2026-10-06 (un mot-clef se lit
dans le règlement, jamais dans son rappel — [ADR 0047](../adr/0047-la-definition-lemporte-sur-la-forme.md) à l'envers) :

| Population | Impressions | Noms | Ce qu'on en fait |
|---|---|---|---|
| **vocabulaire connu** — aucun `[Deploy]`, `[Disarm]`, `[Show Off]`, aucun jeton Bomb | 77 | 61 | **le plan 32**, six tasks par rang |
| **mot-clef neuf** — la carte porte un des trois mots-clefs, ou un jeton Bomb (qui porte `[Deploy]`) | 38 | 30 | **attend le règlement de Radiance** |

Les six tasks, par rang de collection (le découpage de la 194) :

| Task | Rangs | Textes | De … à … |
|---|---|---|---|
| **210** | 6-34 | 11 (13 impressions) | Scorched Earth → Hunker Down |
| 211 | 37-69 | 11 | Watchful Curator, Riven, K'Sante, Resplendent Rostrum, Fanfare, High Note, Improvised Projectile, Piltovan Guidebot, Clocktower Guardian, Orianna, Zero Point Inflection |
| 212 | 70-110 | 11 | Hold 'Em, Raving Witness, Avalanche, Titanic Shrine, Momentary Companion, Siren's Song, Suave Negotiator, The Waters' Wage, Reckless Innovator, Bedeviling Stranger, Lulu |
| 213 | 111-144 | 11 | Mechanical Bandit, Transpositionist, Meticulous Restorationist, Trifarian Captain, Battlefield Armorer, Heimerdinger, Seraphine, Boy Who Shattered Time, Chronobreak, Iron Revenant, Realm of Death |
| 214 | 145-181 | 9 | Lady of Clockwork, Pride of Nazumah, Blade of the Exile, Starry-Eyed Songstress, Encore, Agony's Embrace, Last Caress, Neeko, Yone |
| 215 | 158-166 | 8 | les huit battlefields : Black Market, Black Rose Sanctum, Cosmic Vista, Firelights' Hideout, Hunters' Circle, Packed Amphitheater, Rakelstake, Ruined Monastery |

Seul le dossier 210 est écrit ; chaque suivant s'écrit au merge du précédent, sur le relevé qu'il rend (la méthode du
plan 29). Deux noms de la 214 portent une question que seul le règlement tranchera peut-être — `Neeko` (« *choose 3
different legends in addition to your starting legend* » : une règle de construction de deck que le document chargé
n'écrit pas ; la 107.4.d.1 ne couvre que l'ajout en Legend Zone) et `Lady of Clockwork` (« *becomes a unit gear* », que
les 149.3 et 152.2 nomment déjà) — elles seront tranchées à l'écriture de la 214, pas ici.

<a id="attend-le-reglement"></a>
### Les 30 noms qui attendent le règlement — nommés, pas écartés

**Aucun de ces mots-clefs n'entre dans `KeywordDictionary.json`, aucune mécanique n'en est écrite, aucun test ne les lit**
tant que le règlement de Radiance n'est pas déposé (runbook de la [task-46](task-46-ingestion-d-un-nouveau-reglement.md)) :
le rappel imprimé est une définition partielle (`[Disarm N]` porte une valeur, `[Show Off]` un filtre « *a card with
Energy cost [7] or more* », `[Deploy]` une condition de pose ET une déclenchée de mort), et trois Sets ont déjà montré
qu'une forme longue et son mot-clef divergent quand on les lit séparément
([CARDAST.md#les-gardes-dentree](../CARDAST.md#les-gardes-dentree)). Une carte qui porte un texte connu à côté d'un
mot-clef neuf attend **entière** : « faire entrer trois textes sur quatre n'est pas une option » (194, Endless Riches).

| Mot-clef | Noms (impressions) |
|---|---|
| `[Deploy]` (18) | Banner of Conquest, Detonation Amplifier, Blossoming Dreamroot, Command: Attack, Gravity Field, Overloaded Traveler, Pillaged Armory, Portable Portal, Jarvan IV (2), The Good Stuff, Concert Poster, Dockside Lock-Up, The Ball, Exemplar of Demacia (2), Demacian Standard — et les quatre porteurs du **jeton Bomb** : Amateur Demolitionist, Ziggs (2), Satchel Charge, Hexplosives Expert (2) |
| `[Disarm]` / `[Disarm N]` (8) | Ahri (2), Mysterious Chronomancer, Clanging Sentry, Kai'Sa (2), Disposal Expert, Siren of the Shallows, Evelynn (3) |
| `[Show Off]` (3) | The Empyrean, Primordial Roar, Rousing Display |
| jeton Bomb sans le mot (1) | Hexplosive Minefield |

`make keywords-discover` les voit (trois `[Termes]` qu'aucun dictionnaire ne déclare) : c'est le garde d'entrée qui dira,
le jour du règlement, que la task des mots-clefs neufs peut s'écrire — une par mot-clef, dans cet ordre : Deploy (le plus
porté), Disarm, Show Off.

## Le fait — RELEVÉ (main `6e15dcce` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Diagnostic CardAst | Listes |
|---|---|---|---|---|---|---|
| Scorched Earth | 6 | sort | `unsupported_field` | `deal_damage.distribution` | `_unparsedContext` « *at a single battlefield* » | — |
| Rally for War | 7 | gear | `targeting_effect` | `choose:filter:no_type` | — (artefact touché par la 208) | — |
| Runeblade Anvil | 12 | unité | `targeting_effect` | `banish:no_target` | « *the top card of your Main Deck* » perdu, pas 2 `unresolved` | — |
| Akali | 15 (et sp2) | unité Champion | `targeting_effect` | `banish:no_target` | idem, sur la seconde déclenchée | — |
| Coalesced Energy | 16 | sort | `unparsed_context` | `recycle` | « *all your runes, then channel 4 runes exhausted* » perdu | — |
| Drakehound Packmaster | 18 | unité | `unsupported_field` | `reveal.target:none` | « *the top card of each opponent's Main Deck* » perdu | — |
| Firebrand Raider | 19 | unité | `unsupported_ability` | `replacement:entered_board:filter:controller:any` | 4e texte `unresolved` | — |
| Ekko | 21 (et 21a) | unité Champion | `unparsed_context` | `play` | « *ignoring my cost* » perdu ; « *Banish me, then play me* » lu en `cost_gated` | Lux Infinite Combo, Lux Infinite 1, LeBlanc Tempo Primer |
| Entrenched Boar | 26 | unité | `unsupported_ability` | `unresolved` | la forme « *You may have me enter ready* » non lue | — |
| Iridescent Avian | 27 | unité | `unsupported_node` | `conditional:replaces_previous:then:differs` | — | — |
| Hunker Down | 34 | sort | `unsupported_node` | `unresolved` | « *It can't move this turn* » : feuille non reconnue | — (témoin refusé de deux tests) |

Onze textes, treize impressions ; trois listes de référence jouent Ekko. **Hunker Down est le témoin refusé** de
`GameSessionPlaySpellTest` et de `RiftboundPlayableCardsTest::…2378` (posé par la 208) ; s'il entre, les deux tests
changent de témoin — un sort RAD qui attend le règlement (`Primordial Roar`, `[Show Off]`) tient le rôle, et la 211
fera de même pour `K'Sante, Dauntless` (trois tests).

## 1. Scorched Earth — « *[Action]. Deal 5 damage split among units at a single battlefield.* » (355.14, 355.14.b, 355.14.c, 355.14.e, 355.14.g, 355.11.b)

Le Split existe : la désignation « *up to N* » à la finalisation (355.14.b-c, task-132), la répartition à la résolution
(355.14.e, `SuspensionStage::Split`, politique `lethal_in_order` — task-186, ADR 0118), et le compilateur **réécrit**
`distribution: split` en `up_to` (`RiftboundEffectCompiler`, le docblock qui cite la 355.14.e). Ce qui manque est en deux
moitiés : la grammaire **jette** la contrainte de lieu (« *at a single battlefield* » → `_unparsedContext`) — c'est une
contrainte **collective** sur le groupe de cibles (355.11.b : le groupe doit la remplir ensemble), à représenter et non à
consommer ; le compilateur refuse ensuite `distribution` sur cette forme-là (« *split among units* » sans « *any
number* »). Écrire pour X : tout Split dont les cibles doivent partager un lieu.

## 2. Rally for War — « *Choose an occupied enemy battlefield. Play three 1 [M] Recruit unit tokens there.* » (355, 187.1, 439, 348, 194)

Un **choix de Battlefield** comme liaison de pas (`choose` sans type : la grammaire ne sait pas qu'on choisit une zone),
filtré « *occupied* » (des unités s'y trouvent) et « *enemy* » (contrôlé par un adversaire — relire le contrôle d'un
Battlefield, 348 / 194), puis trois jetons Recruit (187.1 ; `CreateToken` et `repeat` existent) **à la liaison**. La
grammaire a déjà bougé sur cet artefact (208). `Bedeviling Stranger` (107, task-212 : « *choose a battlefield. If there
are 4 or more units there* ») et `Encore` (152, 214) partagent le `choose` de zone : l'écrire une fois.

## 3. Runeblade Anvil et 4. Akali — « *banish the top card of your Main Deck. Until your next Ending Phase, you may play that card. (You still pay its costs.)* » (427, 108.6, 419.1.a, 317, 356)

Deux cartes, un même couple d'instructions, et `Clocktower Guardian` (67, task-211) le reprend avec « *ignoring its
Energy cost* » (356.1.b.2) : **l'écrire une fois**. (a) Le Banish **depuis le dessus du deck** (427.1, la carte quitte une
zone cachée pour le Banishment 108.6) — la grammaire perd « *the top card of your Main Deck* » et le pas suivant devient
`unresolved` ; `PoolSelection` et `RevealFromDeck` (189) savent prendre le dessus du deck. (b) Une **permission de jeu
depuis le Banishment** (419.1.a : par défaut la main ou la zone de Champion ; l'origine Trash existe par
`AlternatePlayCost` / `TrashPermission`, 179 et 198) au coût imprimé, bornée « *until your next Ending Phase* » (317 —
une fenêtre qui **traverse les tours** : `DelayedWindow` connaît `this_turn`, `until_next_main_phase`, `until_consumed` ;
relever celle qu'il faut, pour X = « until your next <phase> »). Les deux premiers textes d'Akali (« *The first / second
time I move each turn* », `[Add]`) sont lus (`ordinal_occurrence`).

Runeblade Anvil porte aussi « *When you play this or when this leaves the board* » (deux événements, lus) et une
activée `[2][Chaos], [exhaust]: Kill this` (lue).

## 5. Coalesced Energy — « *At the end of your turn, recycle all your runes, then channel 4 runes exhausted.* » (317.1, 416.1.b, 416.1.c, 430.1, 414)

Le déclencheur « *at the end of your turn* » existe (194, Sona). La grammaire **jette tout l'effet** : « *recycle all
your runes* » (416.1.b : les runes retournent au Rune Deck — une population de runes du Board, pas une carte) puis
« *channel 4 runes exhausted* » (430.1, les runes posées épuisées — relever si `Channel` sait poser épuisé : `Resplendent
Rostrum` (46), `Ruined Monastery` (166) et `Jarvan IV` l'écrivent aussi). Écrire « recycle <population de runes> » et
« channel N runes exhausted » pour X.

## 6. Drakehound Packmaster — « *When you play me, reveal the top card of each opponent's Main Deck. Choose one and banish it, then play it, ignoring its cost. Recycle the rest.* » (424.1, 424.1.a.2, 427, 419.1.a, 356.1.b.1, 416.1.c)

Un Reveal **sur le deck de chaque adversaire** (424 ; le passage obligé `RevealFromDeck`, 189 — la grammaire perd « *the
top card of each opponent's Main Deck* », d'où `reveal.target:none`), un choix parmi les révélées (`PoolSelection`), le
Banish de l'élue puis son jeu **depuis le Banishment** en ignorant son coût (356.1.b.1 : Energy ET Power à zéro — la même
origine que le n°3, par le contrôleur de la capacité et non le propriétaire de la carte, 411), et le recyclage du reste
**chez son propriétaire** (416.1.c). En Duel « *each opponent* » est l'unique adversaire (la lecture de rôle de la 208,
Bone Skewer).

## 7. Firebrand Raider — « *I enter ready. / When you play me, ready all enemy units. / Other units enter ready. / Units don't ready during the Awaken Phase.* » (369.3, 370.3, 359.2.c, 415, 315.1.b, 364)

Quatre textes. Les deux premiers sont lus et exécutables (`EntryStateShape` ; `ReadyAll` sur les unités ennemies, 415).
Le troisième est un **Replacement d'entrée posé par un objet du Board sur d'AUTRES objets, de tout contrôleur**
(369.3 / 370.3 : « *other units* » = toute unité sauf la source, amie ou ennemie — le refus `filter:controller:any`
dit que le site d'entrée ne lit que le Replacement de la carte qui entre). Le quatrième n'a **aucune forme** en
grammaire : une passive (364) qui **retire les unités de la tâche de l'Awaken Phase** (315.1.b : le joueur du tour
redresse tout ce qu'il contrôle) — ni un Skip (443, qui remplacerait la tâche par rien) ni une permission sur une
action de joueur : une exclusion d'objets d'une tâche de phase, pour X = « <objets> don't ready during <phase> ».
C'est le texte le plus cher de la task ; s'il ne tient pas dans la tranche, la carte garde un refus nommé (raison et
coût), les trois autres textes n'entrent pas seuls.

## 8. Ekko — « *I enter ready. / [Assault]. / [Action][>] Discard 1, [1][Fury]: Banish me, then play me to your base, ignoring my cost.* » (204, 427, 419.1.a, 356.1.b.1, 359.2.c)

Une activée à fenêtre `[Action]` dont les coûts sont lus (défausse 1, `[1][Fury]`) et dont l'effet est **mal formé** par
la grammaire : « *Banish me, then play me* » est une **séquence** (deux instructions, 359.2.b), pas un coût dans
l'instruction (204.3 : « *[do X] to [do Y]* » — il n'y a pas de « to ») ; le nœud `cost_gated` est faux et « *ignoring my
cost* » est jeté. Puis le jeu de la source **depuis le Banishment**, à la Base (une destination fixée, pas choisie), en
ignorant son coût (356.1.b.1) — la troisième occurrence de l'origine Banishment dans cette task : **une seule
écriture**. Deux impressions, trois listes : c'est la carte qui fera bouger les paires CPU.

## 9. Entrenched Boar — « *You may have me enter ready. If you do, I can't move this turn.* » (369.3, 370.3, 371, 445)

Le Replacement d'entrée **optionnel** : « *you may have me enter ready* » est la forme « *you may* » du Replacement
(371 : un Replacement optionnel pose une question à son site — la 209 a écrit la question au site de création,
`ReplacementSite::TokenCreation` ; ici c'est le **site d'entrée sur le Board**, le troisième site), avec une politique
CPU nommée (un aveu, comme `applies_token_copies`). « *If you do* » lit la réponse. Puis « *I can't move this turn* » :
une **restriction de mouvement sur un objet** (445 ; `PlayerRestrictionInstruction` restreint un joueur, pas un
objet), durée `this_turn` — la même feuille que `Hunker Down` (n°11) : l'écrire une fois.

## 10. Iridescent Avian — « *[exhaust]: [Buff] a unit. If it's already buffed, give it +2 [M] this turn instead.* » (426.1.b.1, 426.1.c, 701, 432.1.a)

Un Buff (426 ; l'unité qui en a déjà un n'en reçoit pas un second, 426.1.b.1) et un « *instead* » **conditionnel qui
remplace le pas précédent par un pas d'une AUTRE sorte** (un modificateur `+2 [M] this turn` à la place du Buff) : le
compilateur accepte `replaces_previous` quand la branche est du même genre que le pas remplacé, et refuse ici
(`then:differs`). La condition « *already buffed* » se lit **avant** le Buff (c'est lui qui est remplacé ; 426.1.c donne
la forme inverse « *Then, if it was buffed this way* »). Écrire le `replaces_previous` pour X = toute branche.

## 11. Hunker Down — « *[Reaction]. Ready a friendly unit. It can't move this turn. Draw 1.* » (415, 445, 413)

Ready d'une cible amie (lu), **la restriction de mouvement sur l'objet** (n°9, une feuille `unresolved` aujourd'hui),
Draw 1 (lu). Le témoin de deux tests (voir le relevé) change si la carte entre.

## Ce qui existe (fichiers)

- le Split : `SuspensionStage::Split`, `Game/Decision/Split/` (`LethalInOrderSplitPolicy`, `SplitView`), la réécriture
  `distribution → up_to` dans `RiftboundEffectCompiler` (132, 186) ;
- `CreateToken` (187), `repeat`, `MoveZoneShape` et `occupied` (le filtre existe pour un Move) ;
- `Banish` (427), `PoolSelection`, `RevealFromDeck` (189, le passage obligé du Reveal), `Recycle` (416) ;
- `AlternatePlayCost` / `TrashPermission` (179, 198 : l'origine Trash — le modèle de l'origine Banishment),
  `RiftboundPlayableCards::fromTrash()` ;
- `DelayedWindow` (`this_turn`, `until_next_main_phase`, `until_consumed`), `DelayedAbilityShape` ;
- `EntryStateShape` (le Replacement d'entrée, 179/184), `ReplacementSite` et `RiftboundReplacementChoice` (209 : la
  question d'un Replacement et sa politique CPU) ;
- `ReadyAll` (28, 415), `RiftboundGameSetup` (l'Awaken Phase, 315.1) ;
- `PlayerRestrictionInstruction` (une restriction de joueur — le modèle de la restriction d'objet) ;
- `ConditionalInstruction`, le `replaces_previous` du compilateur ;
- les deux tests à témoin : `tests/Api/GameSessionPlaySpellTest.php:89`,
  `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php:2378`.

## Tranches

- **T0 — le relevé d'entrée** : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php` (le script
  est dans `var/`, non suivi : le recopier depuis l'arbre principal du dépôt si le worktree ne l'a pas), les paires CPU
  « avant » graine par graine (Lux / Garen, et les trois listes d'Ekko contre Garen Proving Grounds).
- **T1 — l'origine Banishment et le dessus du deck** : Runeblade Anvil (n°3), Akali (n°4), Drakehound Packmaster (n°6),
  Ekko (n°8) — la grammaire garde « *the top card of …* » et « *ignoring … cost* », la séquence d'Ekko est redressée,
  le moteur offre le jeu depuis le Banishment avec sa fenêtre et son coût.
- **T2 — les Replacements d'entrée et la restriction d'objet** : Entrenched Boar (n°9, la question au site d'entrée),
  Hunker Down (n°11), Firebrand Raider (n°7 — le 3e texte, puis le 4e ou son refus nommé).
- **T3 — le Split situé, le choix de zone, le reste** : Scorched Earth (n°1), Rally for War (n°2), Coalesced Energy
  (n°5), Iridescent Avian (n°10).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué graine par graine :
  Lux Proving Grounds / Garen Proving Grounds (**identique attendu**), `Lux Infinite Combo` / Garen, `Lux Infinite 1` /
  Garen, `LeBlanc Tempo Primer` / Garen (Ekko — chaque déplacement **expliqué par la carte**) ; 0 gel ;
  `make db-e2e` ; pas de `js-e2e` (Fable le joue au merge).
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; le
  **relevé des 50 RAD restantes au vocabulaire connu, par rang**, pour la 211 (et les 30 qui attendent, inchangées).

## Sortie attendue

−11 textes RAD (13 impressions) : **RAD 12 · 50 · 115 → ~25 · 50 · 102** si tout entre. Schéma d'état possible (la
fenêtre d'une permission de jeu qui traverse les tours ; la restriction de mouvement d'un objet ; la question au site
d'entrée) — un numéro (**1.95**), un ADR (**0137**) ; CardAst **2.179** si la grammaire gagne une forme. Aucun ⚖️ : chaque
carte suit une règle lue, et la population qui attend le règlement est tranchée d'avance (2026-10-06).

## Livrée

Worktree `agent-task-210` (branche `worktree-agent-task-210`), **opus-moteur**, 2026-10-09, sur `main` `b956a3d0`.
**Les onze textes entrent — les treize impressions** : RAD **12 · 50 · 115 → 15 · 60 · 102**, couverture globale
245 / 1007 / 115 → **248 / 1017 / 102** ([`#couverture-210`](#couverture-210)) ; les cinq Sets publiés restent à zéro
refusée. **CardAst 2.179** et **schéma d'état 1.95**, un
**[ADR 0137](../adr/0137-schema-1-95-jouer-depuis-le-bannissement-et-la-question-a-l-entree.md)** pour les deux. Le
prochain ADR est **0138**, le prochain schéma d'état **1.96**, le prochain CardAst **2.180**. Aucun ⚖️.

- **T1 — l'origine Banishment et le dessus du deck** (427.1, 419.1.a, 317, 356.1.b.1, 424.1, 411). « *banish the top
  card of your Main Deck* » est lu (liaison fixe `banish_target_1`) et « *Until your next Ending Phase, you may play
  that card* » s'écrit `grant_permission` `be_played` à durée `until_next_ending_phase` ; le compilateur fusionne les
  deux en `BanishFromDeckTopInstruction` (`#bannir-le-dessus-du-deck`), l'exécuteur pose
  `CardInstance::$playableFromBanishmentBy` (`#jouable-depuis-le-bannissement`), l'offre la sert au coût imprimé
  (`RiftboundPlayableCards` `#le-bannissement-ouvert`, `RiftboundPlayableCard::$fromBanishment`) et la fenêtre se ferme au
  début de l'Ending Phase du siège (`RiftboundTurnEngine` `#la-fenetre-se-ferme`) : `Runeblade Anvil`, `Akali, Brash` ×2.
  `Drakehound Packmaster` : « *the top card of each opponent's Main Deck* » (`all_opponents`) est le lot de `Blind
  Fury`, révélé par le contrôleur. `Ekko, Revolutionary` ×2 : « *ignoring my cost* » est lu, et la SOURCE que le pas
  d'avant bannit se joue depuis le Bannissement (`PlayEffectShape` `#la-source-bannie`).
- **T2 — les Replacements d'entrée et la restriction d'objet** (369.3, 371.2, 374, 363, 315.1.b, 415.3.a, 420.1).
  `Entrenched Boar` : « *You may have me enter ready. If you do, I can't move this turn* » est un Replacement d'entrée
  `optional` ; la question se pose au site d'entrée (`ReplacementSite::BoardEntry` `#le-site-dentree`,
  `EntryStateResolver` `#la-question-a-lentree`), l'acte s'arrête et se rejoue, appliquer pose le `restrict_permission`
  `move` du tour (`EntryState` `#si-vous-le-faites`) ; la politique CPU est `applies_optional_entry_state`
  (`Game/Decision/Replacement/`, un aveu). `Hunker Down` : « *It can't move this turn* ». `Firebrand Raider` : « *Other
  units enter ready* » sans contrôleur atteint les deux sièges (`FriendlyEntryState` `#tout-controleur`), « *Units don't
  ready during the Awaken Phase* » retire la population du Readying sans effet (`PassivePermission` `#pas-pendant-lawaken`)
  — **les quatre textes entrent**.
- **T3 — le Split situé, le choix de zone, le reste** (355.14, 355.11.b, 170.11.a, 190.2.b, 439.2.c, 187.1, 416.1.b,
  430.2, 426.1.b.1). `Scorched Earth` : « *split among units at a single battlefield* » → `any` + `is_at_same_location`,
  donc jusqu'à 5 cibles au même lieu. `Rally for War` : « *occupied* » est le `containsFilter` d'une unité sur la
  désignation, « *there* » le Battlefield désigné (`CreatedToken` `#au-battlefield-designe`). `Coalesced Energy` : « *all
  your runes* » est le groupe de « *your runes* », et « *X, then Y* » sur un GROUPE est une suite et non une porte de coût
  (204.3, `EffectWrapperParser` `#un-groupe-nest-pas-un-cout`) ; le recyclage par membre (`#recycler-ses-runes`).
  `Iridescent Avian` : la réécriture d'`Existential Dread` admet une branche modificateur (`#un-modificateur-a-la-place`).

Code en un commit (`955cee5b`), mesure et documentation ensuite. Les parties scénarisées : `RadianceBanishmentOriginTest`
(6), `RadianceEntryAndRestrictionTest` (5), `RadianceSplitZoneAndRunesTest` (6).

<a id="ecarts-210"></a>
### Écarts au cadrage, nommés

1. **T1, T2 et T3 sont un seul commit de code** (`955cee5b`) : les trois tranches touchent les mêmes fichiers
   (`RiftboundEffectCompiler`, les parseurs de grammaire, le schéma) ; la mesure et la documentation sont à part.
2. **La séquence d'Ekko n'est pas redressée en `sequence`** : « *Banish X, then play it* » est écrit `cost_gated` depuis
   `Portal Rescue` (task-94), et le compilateur l'aplatit en deux pas (`costGatedSequenceInto()`) — la même suite. Redresser
   la seule forme d'Ekko aurait fait deux écritures d'un même idiome. Ce qui change est la lecture d'un « *then* » posé
   sur un GROUPE (`#un-groupe-nest-pas-un-cout`) : `Coalesced Energy` et `Unchecked Power` (ogn-123-298, artefact changé,
   compilation identique pas à pas).
3. **Cinq numéros du cadrage sont relus autrement.** « *348 / 194* » pour le contrôle d'un Battlefield : la 348 ferme un
   Showdown, la 194 compte les points — le contrôle est la 190.2.b. « *370.3* » pour « *Other units enter ready* » : la
   370.3 parle d'un Replacement actif dans la zone où son objet entre ; une passive qui parle des autres est la 363. « *432.1.a* »
   pour `Iridescent Avian` : la 432 est le Double — le Buff est la 426.1.b.1, et la 426.1.c écrit la forme inverse. « *445* »
   est le titre de section « Movement » : la restriction est le droit `move` retiré (420.1, 054.1). « *430.1* » pour
   « *exhausted* » : c'est la 430.2. Relus : 054.1, 108.2.a, 108.6.a, 124, 170.11.a, 187.1, 190.2.b, 204.3, 315.1.b, 317,
   355.5, 355.10.a, 355.10.d, 355.11.b, 355.14.a, 355.14.c, 356.1.b.1, 359.2.b, 359.3.e.6, 363, 369.3, 370.1.c, 371.2,
   371.2.a, 374, 413.1.a, 415.3.a, 415.3.b, 416.1.b, 416.1.c, 419.1.a, 420.1, 424.1, 426.1.b.1, 427.1, 427.5, 430.2, 439.2.c.
4. **Le quatrième texte de `Firebrand Raider` entre** (le cadrage le donnait pour candidat au refus nommé) : la tâche de
   l'Awaken Phase est le seul Readying SANS effet (`Ready::apply()`, `$byAnEffect`), donc la population se lit à ce point
   de passage, à côté de « *I can't be readied* ».
5. **« *Until your next Ending Phase* » se ferme au DÉBUT de l'Ending Phase du siège** (la tâche `EndingEffects`, 317.1) :
   une permission posée pendant l'Ending Phase de ce siège, après cette tâche, attend la suivante. La permission nomme le
   siège qui a résolu la capacité ; la carte est cherchée dans le Bannissement de chaque propriétaire.
6. **Les trois listes « d'Ekko » jouent `Ekko, Recurrent`** (ogn-110-298), pas `Ekko, Revolutionary` : aucune liste de
   référence ne joue l'une des treize impressions (`Voilbear Dragon Storm` joue `Eager Drakehound`, pas `Drakehound
   Packmaster`). Les quatre paires sont donc attendues identiques graine par graine ([`#cpu-210`](#cpu-210)).
7. **L'« avant » CPU vient d'un worktree de base** (`var/basewt`, `git worktree` détaché sur `b956a3d0`, son propre
   `vendor/` et ses artefacts régénérés), parce que la première passe « avant » tournait sur un arbre que la tâche
   modifiait : elle a été arrêtée et refaite. Seule `Lux Proving Grounds` vient de la première passe — elle ne touche
   aucune carte de Radiance et rend la référence de la 209 graine par graine. Le worktree de base est retiré en fin de task.
8. **Deux artefacts hors des treize bougent** : `Clocktower Guardian` (rad-067-167, task-211) — son Banish du dessus se lit,
   le refus passe de `banish:no_target` à `optional:play:from:unrecorded` (le recensement de
   `RiftboundPlayableCardsTest` passe de 6 à 7) — et `Unchecked Power` (écart n°2).
9. **RAD se range 15 · 60 · 102, pas « ~25 · 50 · 102 »** : trois des treize sont des sorts (« avec effet ») ; les dix
   autres sont des unités et un gear dont le texte n'est pas un effet de jeu (« exécutables sans effet »).
10. **Le relevé pour la 211 compte 51 noms** (64 impressions), pas 50 ([`#releve-211`](#releve-211)) : le décompte se refait
    sur le texte, la population « attend le règlement » restant à 30 noms / 38 impressions.
11. **Le Split situé n'est vérifié qu'à la compilation** (`maximum` 5, `sameLocation`) : la désignation d'un groupe au
    même lieu est le mécanisme de `Fox-Fire` (355.11.b, task-161), déjà joué.
12. **Les témoins refusés changent de carte** : `Hunker Down` → `Primordial Roar` (rad-082-167, `[Show Off]`, qui attend
    le règlement) dans `GameSessionPlaySpellTest` et `RiftboundPlayableCardsTest` ; `ChainYieldTest` perd trois
    `unresolved` (Anvil, Akali ×2), `RiftboundActivationWindowsTest` gagne Ekko ×2.
13. **Deux rendus manquent à l'écran** — une carte jouable depuis le Bannissement, la question `board_entry` : remontée
    consignée (`plateau.md` `#jouer-depuis-le-bannissement-a-lecran`), zéro ligne de JS.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-210"></a>
### Le relevé d'entrée — `main` `b956a3d0`, avant toute ligne de code

`var/set-coverage.php` : **245 / 1007 / 115** ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, UNL 54 · 234 · 0,
VEN 41 · 196 · 0, **RAD 12 · 50 · 115**. Les treize impressions refusaient comme le relevé du cadrage l'écrit, à une
exception près : `Ekko, Revolutionary` refusait `unparsed_context` · `play` (« *ignoring my cost* »). `make test` : 4 359.

<a id="couverture-210"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`b956a3d0`) | après (`955cee5b`) |
|---|---|---|
| global (avec effet / sans effet / refusées) | 245 / 1007 / 115 | **248 / 1017 / 102** (dont 4 déclencheurs inertes, 2 instructions inertes) |
| RAD (177) | 12 · 50 · 115 | **15 · 60 · 102** |
| OGS · OGN · SFD · UNL · VEN | 0 refusée | 0 refusée |

Diff carte par carte : **quatorze impressions bougent** — les treize, et `Clocktower Guardian` (écart n°8).

| Carte | avant | après |
|---|---|---|
| rad-006-167 Scorched Earth | `unsupported_field` · `deal_damage.distribution` | avec effet |
| rad-007-167 Rally for War | `targeting_effect` · `choose:filter:no_type` | avec effet |
| rad-012-167 Runeblade Anvil | `targeting_effect` · `banish:no_target` | sans effet |
| rad-015-167, rad-sp2-005 Akali, Brash | `targeting_effect` · `banish:no_target` | sans effet |
| rad-016-167 Coalesced Energy | `unparsed_context` · `recycle` | sans effet |
| rad-018-167 Drakehound Packmaster | `unsupported_field` · `reveal.target:none` | sans effet |
| rad-019-167 Firebrand Raider | `unsupported_ability` · `replacement:entered_board:filter:controller:any` (+ 4e texte `unresolved`) | sans effet |
| rad-021-167, rad-021a-167 Ekko, Revolutionary | `unparsed_context` · `play` | sans effet |
| rad-026-167 Entrenched Boar | `unsupported_ability` · `unresolved` | sans effet |
| rad-027-167 Iridescent Avian | `unsupported_node` · `conditional:replaces_previous:then:differs` | sans effet |
| rad-034-167 Hunker Down | `unsupported_node` · `unresolved` | avec effet |
| rad-067-167 Clocktower Guardian (task-211) | `targeting_effect` · `banish:no_target` | `unsupported_effect` · `optional:play:from:unrecorded` |

<a id="cardast-210"></a>
### La grammaire — diff de corpus et `make ast-report`

Ligne de base copiée avant toute régénération, binding ids canonicalisés : **14 artefacts sur 1 367** diffèrent — les
douze impressions dont le texte change (`Iridescent Avian` ne bouge pas : seul le moteur l'attendait), `Clocktower
Guardian` et `Unchecked Power`.

| Rapport | avant | après |
|---|---|---|
| `report-unresolved` | 98 diagnostics, 83 fichiers | **92**, 77 fichiers |
| `report-unparsed` | 26 cartes, 26 nœuds | **17**, 17 |
| `report-gaps` | SILENT_DISCARD 4 · NO_ABILITY_FROM_TEXT 1 · DIAGNOSTIC 98 · UNPARSED_CONTEXT 26 · DANGLING_REFERENCE 3 | 4 · 1 · **92** · **17** · **2** |

Les six `unresolved` qui partent : Anvil, Akali ×2, Boar, Hunker Down (×1 chacune) et le 4e texte de Firebrand ; le
`DANGLING_REFERENCE` qui part est celui de `Clocktower Guardian`.

<a id="cpu-210"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur `b956a3d0` (le worktree de base `var/basewt`, écart n°7), « après » sur `955cee5b` ; base de dev (`make db`),
`cache:clear --no-debug` avant la passe « après ». Aucune des quatre listes ne joue l'une des treize impressions (écart n°6).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique à la référence |
| Lux Infinite Combo | 0-30, 22 976, 1 671 | **0-30, 22 976, 1 671** | aucune — série `21,22,20,19,18,18,20,21,22,22,20,21,23,24,21,19,17,20,22,23,19,19,17,21,19,19,17,29,19,24` |
| Lux Infinite 1 | 1-29, 27 304, 1 861 | **1-29, 27 304, 1 861** | aucune — série `20,28,26,26,32,26,24,22,27,25,28,29,28,25,27,22,21,28,22,22,19,26,26,27,27,25,21,23,22,18` |
| Leblanc Tempo Primer | 5-25, 19 103, 1 199 | **5-25, 19 103, 1 199** | aucune — série `17,18,23,26,18,18,19,20,18,24,18,21,18,18,20,26,21,24,25,19,19,18,17,21,24,20,18,24,19,18` |

**L'écart est nul sur les quatre paires, et c'est le résultat attendu** : les trois listes « d'Ekko » jouent `Ekko,
Recurrent`, que la task ne touche pas, et `Unchecked Power` (dont l'artefact change) n'est dans aucune des quatre.
**0 gel sur 240 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passe, avant et après).

<a id="gardes-210"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 376 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 359 à l'entrée, +17 (`RadianceBanishmentOriginTest` 6, `RadianceEntryAndRestrictionTest` 5, `RadianceSplitZoneAndRunesTest` 6) ; recensements tenus (`RiftboundPlayableCardsTest` : 4 cartes jouables de plus, `Hunker Down` dans les sorts ciblés, l'enveloppe nue à 7 ; `RiftboundActivationWindowsTest` : Ekko ×2 ; `ChainYieldTest` : 6 `unresolved` ; les deux témoins refusés) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 376) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 138 (ADR 0137) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` | rejoué, manifeste écrit ; `make js-e2e*` **non joués** (Fable au merge), aucune ligne de JS |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, `make ast-report`, puis
`riftbound:game:measure --no-debug --deck1="…" --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-211"></a>
## Le relevé pour la 211 — les 64 impressions RAD restantes au vocabulaire connu, par rang

Sur `955cee5b` (`var/set-coverage.php`) : **51 noms, 64 impressions** au vocabulaire connu, et **30 noms, 38
impressions** qui attendent le règlement ([`#attend-le-reglement`](#attend-le-reglement), inchangés).

| Rang | Carte | Nom | Refus | Détail |
|---|---|---|---|---|
| 5 | `rad-sp5-005` | Seraphine, Not Alone | `trigger_subject_unknown` | unrecorded/any |
| 37 | `rad-037-167` | Watchful Curator | `unsupported_ability` | static:target:filter:cardTypeIds:gear |
| 43 | `rad-043-167` | Riven, Broken Blade | `unsupported_ability` | unresolved |
| 43 | `rad-043a-167` | Riven, Broken Blade | `unsupported_ability` | unresolved |
| 45 | `rad-045-167` | K'Sante, Dauntless | `unsupported_effect` | double:attribute:none |
| 45 | `rad-045a-167` | K'Sante, Dauntless | `unsupported_effect` | double:attribute:none |
| 46 | `rad-046-167` | Resplendent Rostrum | `unsupported_ability` | unresolved |
| 47 | `rad-047-167` | Fanfare | `unsupported_node` | unresolved |
| 48 | `rad-048-167` | High Note | `unsupported_node` | unresolved |
| 56 | `rad-056-167` | Improvised Projectile | `targeting_effect` | deal_damage:no_target |
| 57 | `rad-057-167` | Piltovan Guidebot | `unsupported_node` | optional:unresolved |
| 67 | `rad-067-167` | Clocktower Guardian | `unsupported_effect` | optional:play:from:unrecorded |
| 68 | `rad-068-167` | Orianna, Mechanical Marvel | `unsupported_ability` | unresolved |
| 68 | `rad-068a-167` | Orianna, Mechanical Marvel | `unsupported_ability` | unresolved |
| 69 | `rad-069-167` | Zero Point Inflection | `trigger_subject_unknown` | unrecorded/any |
| 70 | `rad-070-167` | Hold 'Em | `unsupported_node` | cost_modifier:condition:unrecorded |
| 74 | `rad-074-167` | Raving Witness | `unsupported_node` | conditional:unresolved |
| 79 | `rad-079-167` | Avalanche | `unparsed_context` | deal_damage |
| 89 | `rad-089-167` | Titanic Shrine | `trigger_subject_unknown` | unrecorded/any |
| 95 | `rad-095-167` | Momentary Companion | `unsupported_node` | conditional:unresolved |
| 98 | `rad-098-167` | Siren's Song | `unparsed_context` | move |
| 99 | `rad-099-167` | Suave Negotiator | `unsupported_node` | unresolved |
| 100 | `rad-100-167` | The Waters' Wage | `unsupported_node` | conditional:replaces_previous:unresolved |
| 105 | `rad-105-167` | Reckless Innovator | `unsupported_ability` | unresolved |
| 107 | `rad-107-167` | Bedeviling Stranger | `targeting_effect` | conditional:then:return |
| 110 | `rad-110-167` | Lulu, Whimsical | `unsupported_node` | optional:unresolved |
| 111 | `rad-111-167` | Mechanical Bandit | `unsupported_field` | reveal.target:zone:owner:target_binding |
| 114 | `rad-114-167` | Riven, Deserter | `unsupported_ability` | unresolved |
| 114 | `rad-114a-167` | Riven, Deserter | `unsupported_ability` | unresolved |
| 115 | `rad-115-167` | Transpositionist | `unparsed_context` | optional:play |
| 120 | `rad-120-167` | Meticulous Restorationist | `trigger_subject_unknown` | unrecorded/any |
| 129 | `rad-129-167` | Trifarian Captain | `unsupported_field` | optional:reveal |
| 130 | `rad-130-167` | Battlefield Armorer | `unsupported_trigger` | role:none:reference_differs |
| 132 | `rad-132-167` | Heimerdinger, Academy Instructor | `unsupported_ability` | unresolved |
| 138 | `rad-138-167` | Seraphine, Not Alone | `trigger_subject_unknown` | unrecorded/any |
| 138 | `rad-138a-167` | Seraphine, Not Alone | `trigger_subject_unknown` | unrecorded/any |
| 139 | `rad-139-167` | Boy Who Shattered Time | `unsupported_node` | delayed:applied:unresolved |
| 140 | `rad-140-167` | Chronobreak | `unsupported_node` | unresolved |
| 143 | `rad-143-167` | Iron Revenant | `unsupported_ability` | activated_cost:banish:not_self |
| 144 | `rad-144-167` | Realm of Death | `unsupported_node` | unresolved |
| 145 | `rad-145-167` | Lady of Clockwork | `unsupported_node` | unresolved |
| 147 | `rad-147-167` | Pride of Nazumah | `unsupported_node` | unresolved |
| 150 | `rad-150-167` | Blade of the Exile | `unsupported_ability` | activated_cost:unresolved |
| 151 | `rad-151-167` | Starry-Eyed Songstress | `unsupported_ability` | unresolved |
| 152 | `rad-152-167` | Encore | `targeting_effect` | choose:filter:no_type |
| 153 | `rad-153-167` | Agony's Embrace | `unsupported_node` | conditional:unresolved |
| 154 | `rad-154-167` | Last Caress | `unsupported_node` | unresolved |
| 158 | `rad-158-167` | Black Market | `unsupported_node` | optional:unresolved |
| 159 | `rad-159-167` | Black Rose Sanctum | `unsupported_ability` | static:for_each |
| 160 | `rad-160-167` | Cosmic Vista | `unsupported_node` | conditional:unresolved |
| 162 | `rad-162-167` | Firelights' Hideout | `unsupported_node` | unresolved |
| 163 | `rad-163-167` | Hunters' Circle | `unsupported_ability` | static:for_each |
| 164 | `rad-164-167` | Packed Amphitheater | `unsupported_ability` | unresolved |
| 165 | `rad-165-167` | Rakelstake | `unsupported_ability` | static:for_each |
| 166 | `rad-166-167` | Ruined Monastery | `unsupported_node` | optional:discard:suspends |
| 167 | `rad-167-167` | Neeko, Blending In | `unsupported_ability` | static:condition:unresolved |
| 168 | `rad-168-167` | Boy Who Shattered Time | `unsupported_node` | delayed:applied:unresolved |
| 170 | `rad-170-167` | Iron Revenant | `unsupported_ability` | activated_cost:banish:not_self |
| 171 | `rad-171-167` | Lady of Clockwork | `unsupported_node` | unresolved |
| 172 | `rad-172-167` | Pride of Nazumah | `unsupported_node` | unresolved |
| 174 | `rad-174-167` | Starry-Eyed Songstress | `unsupported_ability` | unresolved |
| 175 | `rad-175-167` | Agony's Embrace | `unsupported_node` | conditional:unresolved |
| 181 | `rad-181-167` | Yone, Blademaster | `trigger_subject_unknown` | self/unrecorded |
| 184 | `rad-184-167` | Packed Amphitheater | `unsupported_ability` | unresolved |

La 211 prend les rangs 37-69 du plan ([`#plan-32`](#plan-32)) : `Watchful Curator`, `Riven, Broken Blade` ×2,
`K'Sante, Dauntless` ×2, `Resplendent Rostrum`, `Fanfare`, `High Note`, `Improvised Projectile`, `Piltovan Guidebot`,
`Clocktower Guardian` (désormais `optional:play:from:unrecorded`), `Orianna, Mechanical Marvel` ×2, `Zero Point
Inflection` — et `Seraphine, Not Alone` (rad-sp5-005, l'impression spéciale du rang 138) se range avec sa 213.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#bannir-le-dessus-du-deck`, `#recycler-ses-runes`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#la-question-a-lentree`,
  `#tout-controleur`, `#un-modificateur-a-la-place`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#pas-pendant-lawaken`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#un-split-situe`, `#au-battlefield-designe`.
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#le-deck-de-chaque-adversaire`.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.95** de la table des versions.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#jouer-depuis-le-bannissement-a-lecran` (remontée consignée, zéro ligne de JS).
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
