# Task 210 — RAD, rangs 6 à 34 : de Scorched Earth à Hunker Down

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
