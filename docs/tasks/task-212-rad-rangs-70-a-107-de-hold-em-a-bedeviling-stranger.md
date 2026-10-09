# Task 212 — RAD, rangs 70 à 107 : de Hold 'Em à Bedeviling Stranger

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 20 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-09, troisième du plan 32** ([le plan et sa population en
attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)), écrite sur le relevé que la 211 a
rendu ([`#releve-212`](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#releve-212)) : **40
noms / 49 impressions** RAD au vocabulaire connu, et 30 noms / 38 impressions qui attendent le règlement, qu'on ne
touche pas. Règles inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."` (les 210 et 211 en ont relu cinq chacune autrement), relevé
d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065
tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5.

**Le reliquat du plan 32 se cadre après la 215**, pas ici : `Orianna, Mechanical Marvel` ×2 (la remise optionnelle une
fois par tour — trois morceaux nommés, [écart n°1 de la
211](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)) et `Zero Point Inflection`
(la pioche criée par acte, la main hors des cartes tirées, l'adversaire choisi qui marque — écart n°2) restent refusées
par leur nom jusqu'à la task de reliquat, où elles rejoindront ce que les 212 → 215 laisseront. `Lulu, Whimsical` est
entrée avec la 211.

## Le fait — RELEVÉ (main `4e4b703f`, la 211 mergée ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Diagnostic CardAst | Listes |
|---|---|---|---|---|---|---|
| Hold 'Em | 70 | sort | `unsupported_node` | `cost_modifier:condition:unrecorded` | — | — |
| Raving Witness | 74 | unité | `unsupported_node` | `conditional:unresolved` | condition « *If it's [Mighty]* » non reconnue | — |
| Avalanche | 79 | sort | `unparsed_context` | `deal_damage` | « *in bases* » perdu | — |
| Titanic Shrine | 89 | gear | `trigger_subject_unknown` | `unrecorded/any` | — | — |
| Momentary Companion | 95 | unité | `unsupported_node` | `conditional:unresolved` | condition « *if it's not your turn* » non reconnue | — |
| Siren's Song | 98 | sort | `unparsed_context` | `move` | « *that moved this turn* » perdu | — |
| Suave Negotiator | 99 | unité | `unsupported_node` | `unresolved` | « *You and that player each draw 1* » : feuille non reconnue | — |
| The Waters' Wage | 100 | sort | `unsupported_node` | `conditional:replaces_previous:unresolved` | condition « *if it's your turn and you played this from face down* » | — |
| Reckless Innovator | 105 | unité | `unsupported_node` | `choice:mode:1:unsupported_node:cost_gated:sequence:resource` | — (le déclencheur se lit depuis la 211) | — |
| Bedeviling Stranger | 107 | unité | `targeting_effect` | `conditional:then:return` | — | — |

Dix textes, dix impressions ; aucune liste de référence attendue (`grep -l` dans `Resources/Decks/*.txt` au lancement).

## 1. Hold 'Em — « *[Action]. This costs [2] less if you've played a unit or gear to a battlefield this turn. / Give a unit +3 [M] this turn.* » (356.4, 356.4.a, 356.4.b, 364.3.a, 366.1)

Une remise **sur la carte elle-même** (356.4.a : « *by the card being played* », 366.1 : une passive hors du Board qui
se décrit) **conditionnée par un fait du tour** : « *you've played a unit or gear to a battlefield this turn* ». Le refus
`condition:unrecorded` dit que le registre du tour ne tient pas ce fait — `TurnLedger` sait les capacités utilisées, le
XP gagné (182), les dégâts subis par instance (194) ; relever ce qu'un Play crie (`GameEvent`, le lieu de pose) et y
inscrire « une unité ou un gear posé à un Battlefield ce tour » par siège. Écrire pour X : une remise de carte
conditionnée par un fait du tour du registre.

## 2. Raving Witness — « *When I move, reveal the top card of your Main Deck. If it's [Mighty], draw it. Otherwise, recycle it. (A unit is Mighty while it has 5+ [M].)* » (424.1, 424.1.a.2, 706, 707, 413, 416.1.a)

Un Reveal du dessus (le passage obligé `RevealFromDeck`, 189 ; la carte reste sur le deck, 424.1.a.2) puis une condition
**sur la carte révélée** : « *[Mighty]* » (706 / 707 : une description d'UNITÉ — 5+ Might ; sur une carte hors du
Board, c'est la Might imprimée, et une carte qui n'est pas une unité n'est pas Mighty). `MightBound` / `MightComparison`
savent lire une borne de Might ; `CardInstance` sait `Mighty` sur le Board — l'écrire pour une carte d'un lot révélé.
Puis « *draw it* » (413 : tirer une carte nommée, pas le dessus) et « *Otherwise, recycle it* » (416.1.a).

## 3. Avalanche — « *Deal 3 to all units in bases.* » (417.1, 107.3, 107.2)

Un Deal à une population **par zone** : toutes les unités dans les Bases (107.3, à relire : la Base de chaque joueur ;
« *in bases* » = les deux). La grammaire jette « *in bases* » ; le compilateur a les filtres de lieu (`LocationFilter`,
192 : « *here* », « *at a battlefield* »). Écrire pour X : « *in bases* » comme filtre de lieu, à côté de « *at a
battlefield* ».

## 4. Titanic Shrine — « *When you play a unit with Might greater than each other unit on the board, exhaust me to draw 1.* » (383.1, 383.2.a.1, 204.3.b, 710, 413)

Un déclencheur sur un **Play filtré par comparaison** — la Might de l'unité jouée contre **chaque** autre unité du Board
(710, la Might courante ; au moment de la pose, 383.2.c) : le refus `trigger_subject_unknown: unrecorded/any` dit que le
sujet du Play (la carte jouée) n'est pas lu avec ses caractéristiques par ce filtre — `Meticulous Restorationist` (120,
task-213 : « *a card with Energy cost [7] or more* ») partage la forme : écrire le filtre du sujet pour X (une
comparaison de stat du sujet, à une constante ou à une population). Puis un **coût dans l'instruction** (204.3.b :
« *exhaust me to draw 1* » — le coût est payé en résolution, et une source déjà épuisée ne le paie pas : le `cost_gated`
sur `exhaust:self` existe).

## 5. Momentary Companion — « *[Hidden]. When you play me, if it's not your turn, give me [Temporary].* » (811, 383.2.a.1, 816.1.b)

Hidden existe (811, 198). La condition « *if it's not your turn* » (383.2.a.1 : elle fait partie de la condition du
déclencheur) n'est pas reconnue — le moteur sait le joueur du tour (`Boardgame`, « *during an opponent's turn* » existe
pour une permission de jeu, 166) : l'écrire comme condition de déclenchement pour X (« *it's (not) your turn* »). Puis
accorder `[Temporary]` à la source (816.1.b : tuée au début de la Beginning Phase de son contrôleur — `Temporary` existe
sur `CardInstance` et au moteur de tour ; l'accord par effet existe depuis `Mirror Image`, 181).

## 6. Siren's Song — « *[Reaction]. Move an enemy unit that moved this turn.* » (420.1, 445, 355.5)

Un Move (420) d'une cible filtrée par **un fait du tour par instance** : « *that moved this turn* » — `SourceMovedThisTurn`
existe comme condition de SOURCE (le registre par instance de la 194) ; ici c'est un **filtre de cible**. La grammaire
jette la relative. Écrire pour X : un filtre de cible sur un fait du tour de l'instance (moved, dealt damage, …).

## 7. Suave Negotiator — « *When you play me, choose an opponent. You and that player each draw 1.* » (task-97, 413, 411)

Le choix d'un adversaire existe (task-97). « *You and that player each draw 1* » : un Draw par **deux sièges nommés** (le
contrôleur et la liaison) — `EachSeatDesignation` / `EachSeatMayInstruction` savent « *each player* » ; ici c'est une
population de deux joueurs dont l'un est une liaison. Écrire pour X : « *<player> and <player> each <action>* ».

## 8. The Waters' Wage — « *[Hidden]. Play a Gold gear token exhausted. If it's your turn and you played this from face down, play three ready Gold gear tokens instead.* » (187.5, 439, 811, 383.2.a.1, 204.3)

Un jeton Gold (187.5 : `CreateToken` le connaît — `Reckless Innovator` n°9 l'écrit aussi) posé **épuisé** (une pose
épuisée / prête : `EntryState`), puis un `instead` conditionnel (le `replaces_previous` de la 210, à branche de même
genre) dont la condition est double : « *it's your turn* » (n°5) **et** « *you played this from face down* » (811 : jouer
depuis Hidden — `PlayPermissions` / `RiftboundPlayableCards` savent l'origine facedown ; le fait doit être lu sur l'item
qui résout : `Agony's Embrace` (153, task-214, « *when you play a card from face down* ») et `Evelynn` (attend) le
relisent). Écrire pour X : l'origine de jeu de l'item comme condition.

## 9. Reckless Innovator — « *[Accelerate]. When I become exhausted, choose one — Play a Gold gear token exhausted. / Pay [Chaos] to draw 1.* » (823, 414.2, 355.3, 204.3.b, 444, 187.5)

Le déclencheur se lit depuis la 211 (`unit_exhausted`) ; ce qui reste est un **mode à coût** : « *Pay [Chaos] to draw 1* »
— un coût de ressource dans l'instruction (204.3.b : payé en résolution, 444 : retiré du Rune Pool), que le `cost_gated`
sait pour `exhaust` / `kill` / `spend_buff` (29) et refuse ici sur `resource`. Le mode « *Play a Gold gear token
exhausted* » est celui du n°8. Écrire pour X : un coût de ressource en résolution — avec l'arrêt « payer ou non » que
`Portal Rescue` et les « *you may pay X to* » (208) connaissent déjà.

## 10. Bedeviling Stranger — « *[Hidden]. When you play me, choose a battlefield. If there are 4 or more units there, you may return an enemy unit there to its owner's hand.* » (355.5, 383.3.a.3, 056.2)

Le **choix d'un Battlefield comme liaison** existe depuis la 210 (`Rally for War`), avec une condition de **compte à la
liaison** (« *4 or more units there* » — `BoardPopulation` sait compter, `LocationFilter` sait « *there* » sur une
liaison), puis un retour **optionnel** (383.3.a.3 : décidé à la résolution) d'une unité ennemie **du lieu lié** vers la
main de son propriétaire (056.2 : la zone du propriétaire ; `ZoneTransfer` / `PlaceInZone` savent le retour en main,
`Battlefield Armorer` 130 (task-213) le reprend). Le refus `conditional:then:return` dit que la branche « *return* »
sous une conditionnelle n'est pas compilée comme cible.

## Ce qui existe (fichiers)

- `TurnLedger` (les faits du tour : capacités usées, XP, dégâts par instance), `GameEvent` (ce qu'un Play crie),
  `CostModifierShape` (211 : la remise lue, `#une-remise-offerte`) ;
- `RevealFromDeck` (189), `PoolSelection`, `MightBound` / `MightComparison`, `CardInstance` (`Mighty`, `Temporary`) ;
- `LocationFilter` (192), `BoardPopulation` ;
- `RiftboundTriggerDetector`, `SubjectCondition` (le filtre du sujet d'un déclencheur), `EventFact::BaseEnergyCost` (205) ;
- `SourceMovedThisTurn` (condition de source), `ActivationCosts`, `cost_gated` (29, 208) ;
- `EachSeatDesignation`, `EachSeatMayInstruction`, le choix d'un joueur (task-97) ;
- `CreateToken` (Gold, 187.5), `EntryState`, `PlayPermissions` (l'origine facedown, 198), `ReplaceOnTheTargetState` /
  `InsteadOnTheTargetStateShape` (210, `#un-modificateur-a-la-place`) ;
- `ZoneTransfer`, `PlaceInZone` (le retour en main), la question optionnelle en résolution (383.3.a.3, 199).

## Tranches

- **T0 — le relevé d'entrée** : `make effects-coverage`, `var/set-coverage.php` (recopié depuis l'arbre principal si
  absent), Lux / Garen « avant » graine par graine depuis un worktree de base détaché ; les listes qui jouent l'une des
  dix (aucune attendue).
- **T1 — les faits du tour et les conditions de déclenchement** : Hold 'Em (n°1), Siren's Song (n°6), Momentary
  Companion (n°5), Titanic Shrine (n°4, le filtre du sujet pour Meticulous Restorationist aussi), The Waters' Wage (n°8,
  l'origine facedown de l'item).
- **T2 — les populations et les lots** : Avalanche (n°3), Raving Witness (n°2), Suave Negotiator (n°7), Bedeviling
  Stranger (n°10).
- **T3 — les coûts en résolution** : Reckless Innovator (n°9, le coût de ressource dans un mode).
- **T4 — la mesure** : couverture globale ET par Set ; Lux Proving Grounds / Garen Proving Grounds 30 parties, « avant »
  graine par graine (**identique attendu**) ; 0 gel ; `make db-e2e` ; pas de `js-e2e`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; le relevé
  des **30 noms / 39 impressions** RAD restantes au vocabulaire connu, par rang, pour la 213 (Orianna et Zero Point
  Inflection comptées dans le reliquat, et les 30 qui attendent, inchangées).

## Sortie attendue

−10 textes RAD (10 impressions) : **RAD 18 · 72 · 87 → ~23 · 77 · 77** si tout entre (cinq sorts). Schéma d'état
possible (un fait du tour de plus au registre : « posé à un Battlefield ce tour » ; l'origine facedown notée sur l'item)
— un numéro (**1.97**), un ADR (**0139**) ; CardAst **2.181** si la grammaire gagne une forme. Aucun ⚖️ : chaque carte
suit une règle lue.

## Livrée

Worktree `agent-task-212` (branche `worktree-agent-task-212`), **opus-moteur**, 2026-10-09, sur `main` `3387ca1d`.
**Les dix textes entrent — les dix impressions —, et `Meticulous Restorationist` (rad-120-167, task-213) avec eux** :
RAD **18 · 72 · 87 → 22 · 79 · 76**, couverture globale 251 / 1029 / 87 → **255 / 1036 / 76** ([`#couverture-212`](#couverture-212)) ;
les cinq Sets publiés restent à zéro refusée. **CardAst 2.181**, **schéma d'état inchangé (1.96)**, un
**[ADR 0139](../adr/0139-cardast-2-181-deux-faits-nommes-et-trois-lectures-du-cout-dans-l-instruction.md)**. Le prochain
ADR est **0140**, le prochain schéma d'état **1.97**, le prochain CardAst **2.182**. Aucun ⚖️.

- **T1 — les faits du tour et l'origine** (355.2, 356.4.a, 383.1.b, 420.1, 304, 710, 383.2.c, 204.3.a, 383.3.b.1,
  414.1.c, 811, 419.1.a). `Hold 'Em` : « *you've played a unit or gear to a battlefield this turn* » est un
  `event_occurred` dont l'objet porte `is_at_battlefield`, relu au registre sur le lieu que le `card_played` d'un
  permanent note à la pose (`EventOccurredConditionShape` `#pose-a-un-battlefield`). `Siren's Song` : `has_moved_this_turn`
  sur la cible (`TargetRequirement` `#qui-a-bouge-ce-tour`). `Momentary Companion` : « *it's not your turn* » est un
  `not`. `Titanic Shrine` : la marge de Might de l'unité jouée sur chaque autre unité (`TriggerListener`
  `#au-dessus-de-chaque-autre`), et « *exhaust me to* » en tête est le coût de base, payé à la finalisation
  (`PlayCard` `#epuiser-la-source`). `The Waters' Wage` : l'origine facedown se lit sur l'item qui résout
  (`ItemWasPlayedFromFacedown`), et un « *instead* » gardé par un fait que la résolution ne change pas garde ses deux
  branches (`RiftboundEffectCompiler` `#une-branche-a-la-place`). `Meticulous Restorationist` : « *with Energy cost [7] or
  more* » est le seuil de coût imprimé que le filtre lisait déjà.
- **T2 — les populations et les lots** (417.1, 107.1, 707, 708, 711, 424.1.a.2, 416.1.a, 411.1, 413, 355.5, 383.3.a.3,
  359.3.e.6, 056.2). `Avalanche` : « *in bases* » est le `allLocations` de « *at battlefields* ». `Raving Witness` :
  Mighty se lit hors du Board sur l'imprimée (`SubjectIsMighty` `#mighty-ou-quil-soit`). `Suave Negotiator` : deux `draw`,
  le second accompli par le joueur choisi. `Bedeviling Stranger` : la cible du « *you may return* » gardé est désignée à
  l'étape 2 (`RiftboundEffectCompiler` `#la-designation-dun-you-may-garde`).
- **T3 — le coût de ressource dans l'instruction** (444.2, 204.3.b, 383.3.a.3, 187.5). `Reckless Innovator` : « *Pay
  [Chaos] to draw 1* » est la question d'un « *you may pay* » (`#payer-est-deja-un-choix`).

Code en un commit (`04af8b19`), mesure et documentation ensuite. Les parties scénarisées : `RadianceTurnFactsAndOriginTest`
(6), `RadiancePopulationsAndLotsTest` (5), `RadianceCostsInResolutionTest` (3).

<a id="ecarts-212"></a>
### Écarts au cadrage, nommés

1. **Le schéma d'état ne monte pas** (1.96 reste ; le cadrage le disait « possible ») : le lieu de pose d'un permanent
   est déjà sur le fait `card_played` (`EventFact::At`, task-187), l'origine de jeu déjà sur l'item (`ChainItem::$origin`,
   schéma 1.51), le Move d'un objet déjà au registre du tour. Rien de ce que les dix cartes lisent n'est neuf dans un
   payload ; seul le CardAst monte (2.181), ADR 0139.
2. **`Meticulous Restorationist` (rad-120-167, task-213) entre avec la 212** : « *a card with Energy cost [7] or more* »
   est la forme Energy du seuil « *with Power cost … or more* » que `TriggerSubjectClassifier::costRestrictedObject()`
   lisait. Le relevé de la 213 compte donc **29 noms / 38 impressions** reliquat compris, et non 30 / 39
   ([`#releve-213`](#releve-213)).
3. **`Agony's Embrace` ×2 (rad-153-167, rad-175-167, task-214) change de refus** : « *Then, if it's not your turn,
   discard 1* » se lit (`not` de `is_your_turn`) ; ce qui reste est la défausse dans une branche
   (`conditional:then:discard`, une désignation de main sous condition).
4. **`Titanic Shrine` paie à la FINALISATION, pas en résolution** : le cadrage citait la 204.3.b (« *en résolution* ») ;
   « *exhaust me to draw 1* » est la PREMIÈRE partie de l'effet d'une déclenchée, donc la 204.3.a et la 383.3.b.1 —
   le coût de base. Le `cost_gated` sur `exhaust:self` du cadrage était celui d'un « *you may* » ; le coût imposé est neuf
   (`ExecutableEffect::Exhaust` peut nommer sa source, 355.10.d).
5. **« *Pay [Chaos] to draw 1* » n'est jamais imposé** (444.2), donc la porte est celle d'un « *you may pay* » : le test
   `test_a_nested_mandatory_resource_cost_is_refused_by_its_own_name` est réécrit
   (`test_a_nested_mandatory_resource_cost_is_a_question`). Un tel coût en TÊTE d'une déclenchée garde son refus nommé.
6. **`The Waters' Wage` n'est pas une fusion de montant** (`#fusionner` exige que la branche redise le pas à un nombre
   près) : la branche joue trois jetons prêts au lieu d'un épuisé. La lecture retenue garde les deux branches par la
   condition et sa négation, et elle n'est admise que pour une condition qui ne lit que le Turn Player et l'origine de
   l'item — toute autre garde la fusion et ses refus.
7. **La désignation de `Bedeviling Stranger` se fait à l'étape 2 et non en résolution** — l'écart que la task-165 a
   nommé pour `Azir` (`#la-seconde-designation`). Sans unité ennemie au Battlefield choisi, la capacité n'a pas de cible
   (355.8) ; elle ne ferait de toute façon rien d'autre.
8. **`Momentary Companion` lit sa condition en résolution**, alors que la 383.2.a.1 la range dans la Trigger Condition :
   le Turn Player ne change pas entre la détection et la résolution (306), la réponse est la même.
9. **Cinq numéros du cadrage sont relus autrement.** « *107.3* » pour `Avalanche` : la 107.3 est la Facedown Zone, les
   Bases sont la 107.1. « *706* » pour Mighty : il n'y a pas de 706 numérotée ; la description est la 707, le seuil la
   708. « *204.3.b* » pour `Titanic Shrine` : la 204.3.a (écart n°4). « *445* » pour `Siren's Song` : un titre de
   section, le Move est la 420.1. « *366.1* » pour `Hold 'Em` : la passive hors du Board ; la remise de la carte jouée
   est la 356.4.a, que le moteur lit déjà comme telle. Relus : 056.2, 107.1, 107.2, 107.3, 187.5, 204.3, 204.3.a,
   204.3.b, 304, 355.3, 355.5, 356.4, 356.4.a, 356.4.b, 364.3.a, 366.1, 383.1, 383.1.b, 383.2.a.1, 383.2.c, 383.3.a.3,
   383.3.b, 383.3.b.1, 390.2, 411.1, 413.1, 414.2, 416.1.a, 417.1, 419.1.a, 420.1, 424.1, 424.1.a.2, 439, 444.1, 444.2,
   707, 708, 709, 710, 711, 811.1, 816.1.b, 823.
10. **T1, T2 et T3 sont un seul commit de code (`04af8b19`)** : les trois tranches touchent les mêmes fichiers
    (`RiftboundEffectCompiler`, les parseurs de grammaire, le schéma).
11. **Les témoins changent** : `ChainLinkTest` prend `Exemplar of Demacia` (rad-155-167, `[Deploy]`, qui attend le
    règlement) comme sujet non écrit à la place de `Titanic Shrine` ; `ChainYieldTest` perd `Suave Negotiator` de ses
    `unresolved`.
12. **`Elnuk Herd` (rad-081-167) est relevé, pas touché** : « *then recycle me if I was played from face down* » est jeté
    par `ModifierGrantParser::trailingClause` (journal) alors que la carte se compte « sans effet » ; la condition qu'elle
    porte est celle que `was_played_from_facedown` nomme désormais, mais la queue entière reste jetée. Hors périmètre,
    nommé pour le relevé.
13. **Aucun rendu ne manque à l'écran** qui soit propre à la 212 : le coût de base épuisé ne pose aucune question, le
    « *you may pay* » et le « *you may return* » réemploient les attentes existantes ; zéro ligne de JS.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-212"></a>
### Le relevé d'entrée — `main` `3387ca1d`, avant toute ligne de code

`var/set-coverage.php` : **251 / 1029 / 87** ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, UNL 54 · 234 · 0,
VEN 41 · 196 · 0, **RAD 18 · 72 · 87**. Les dix impressions refusaient comme le relevé du cadrage l'écrit. Aucune liste
de `Resources/Decks/*.txt` ne joue l'une d'elles (`grep` vide). `make test` : 4 389.

<a id="couverture-212"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`3387ca1d`) | après |
|---|---|---|
| global (avec effet / sans effet / refusées) | 251 / 1029 / 87 | **255 / 1036 / 76** |
| RAD (177) | 18 · 72 · 87 | **22 · 79 · 76** |
| OGS · OGN · SFD · UNL · VEN | 0 refusée | 0 refusée |

Diff carte par carte : **treize impressions bougent** — onze entrent, deux changent de refus.

| Carte | avant | après |
|---|---|---|
| rad-070-167 Hold 'Em | `unsupported_node` · `cost_modifier:condition:unrecorded` | avec effet |
| rad-074-167 Raving Witness | `unsupported_node` · `conditional:unresolved` | sans effet |
| rad-079-167 Avalanche | `unparsed_context` · `deal_damage` | avec effet |
| rad-089-167 Titanic Shrine | `trigger_subject_unknown` · `unrecorded/any` | sans effet |
| rad-095-167 Momentary Companion | `unsupported_node` · `conditional:unresolved` | sans effet |
| rad-098-167 Siren's Song | `unparsed_context` · `move` | avec effet |
| rad-099-167 Suave Negotiator | `unsupported_node` · `unresolved` | sans effet |
| rad-100-167 The Waters' Wage | `unsupported_node` · `conditional:replaces_previous:unresolved` | avec effet |
| rad-105-167 Reckless Innovator | `unsupported_node` · `choice:mode:1:unsupported_node:cost_gated:sequence:resource` | sans effet |
| rad-107-167 Bedeviling Stranger | `targeting_effect` · `conditional:then:return` | sans effet |
| rad-120-167 Meticulous Restorationist (task-213) | `trigger_subject_unknown` · `unrecorded/any` | sans effet |
| rad-153-167, rad-175-167 Agony's Embrace (task-214) | `unsupported_node` · `conditional:unresolved` | `unsupported_node` · `conditional:then:discard` |

<a id="cardast-212"></a>
### La grammaire — diff de corpus et `make ast-report`

Ligne de base copiée avant toute régénération, binding ids canonicalisés : **11 artefacts sur 1 367** diffèrent — les
huit textes que la grammaire perdait (`Titanic Shrine` compris), `Meticulous Restorationist`, `Agony's Embrace` ×2.
`Reckless Innovator` et `Bedeviling Stranger` n'attendaient que le moteur.

| Rapport | avant | après |
|---|---|---|
| `report-unresolved` | 80 diagnostics | **74** |
| `report-unparsed` | 13 cartes, 13 nœuds | **11**, 11 |
| `report-gaps` | 100 cas : SILENT_DISCARD 4 · NO_ABILITY_FROM_TEXT 1 · DIAGNOSTIC 80 · UNPARSED_CONTEXT 13 · DANGLING_REFERENCE 2 | **91** : 3 · 1 · 74 · 11 · 2 |
| `TriggerClauseParser::subjectRestriction` | 6 cartes | **4** (`Zero Point Inflection`, `Exemplar of Demacia` ×2, `Yone, Blademaster`) |
| `DynamicCostReductionParser::trailingClause` | 1 carte (`Hold 'Em`) | **0** — le site ne compte plus rien |

Les six `unresolved` qui partent : Raving Witness, Momentary Companion, Suave Negotiator, The Waters' Wage, Agony's
Embrace ×2. Les deux `_unparsedContext` : Avalanche, Siren's Song.

<a id="cpu-212"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur `3387ca1d` (worktree de base détaché `var/basewt`, son `vendor/` et ses artefacts régénérés, retiré en fin
de task), « après » sur `04af8b19` ; base de dev (`make db`), `cache:clear --no-debug` avant la passe. Aucune liste ne
joue l'une des onze impressions : une seule paire, attendue identique.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique graine par graine à la référence de la 211 |

**L'écart est nul, et c'est le résultat attendu** : aucune des deux listes ne joue une carte qui entre ; taps, choix de
cible et résolutions sont identiques (5 441 / 506 / 1 037). **0 gel sur 60 parties** (« Terminées 30/30 », « sans
gagnant : 0 » aux deux passes).

<a id="gardes-212"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 403 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 389 à l'entrée, +14 (`RadianceTurnFactsAndOriginTest` 6, `RadiancePopulationsAndLotsTest` 5, `RadianceCostsInResolutionTest` 3) ; recensements tenus (`RiftboundPlayableCardsTest` : 8 cartes jouables de plus, 9 avec une unité au plateau, `Hold 'Em` dans les sorts ciblés ; `ChainYieldTest` : 3 `unresolved` ; `ChainLinkTest` : `Exemplar of Demacia` témoin d'un sujet non écrit ; `RiftboundEffectCompilerTest` : écart n°5) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 403) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 140 (ADR 0139) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` | rejoué ; `make js-e2e*` **non joués** (Fable au merge), aucune ligne de JS |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, `make ast-report`, puis
`riftbound:game:measure --no-debug --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(`-d memory_limit=2G`) sur la base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-213"></a>
## Le relevé pour la 213 — les 35 impressions RAD restantes au vocabulaire connu, par rang

Sur `04af8b19` (`var/set-coverage.php`) : **27 noms, 35 impressions** au vocabulaire connu, plus le **reliquat** (2 noms,
3 impressions : `Orianna, Mechanical Marvel` ×2, `Zero Point Inflection` — cadrés après la 215, [écarts n°1 et n°2 de la
211](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)), et **30 noms, 38
impressions** qui attendent le règlement (dossier 210, [`#attend-le-reglement`](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#attend-le-reglement), inchangés).

| Rang | Carte | Nom | Refus | Détail |
|---|---|---|---|---|
| 111 | `rad-111-167` | Mechanical Bandit | `unsupported_field` | reveal.target:zone:owner:target_binding |
| 114 | `rad-114-167` | Riven, Deserter | `unsupported_node` | unresolved |
| 114 | `rad-114a-167` | Riven, Deserter | `unsupported_node` | unresolved |
| 115 | `rad-115-167` | Transpositionist | `unparsed_context` | optional:play |
| 129 | `rad-129-167` | Trifarian Captain | `unsupported_field` | optional:reveal |
| 130 | `rad-130-167` | Battlefield Armorer | `unsupported_trigger` | role:none:reference_differs |
| 132 | `rad-132-167` | Heimerdinger, Academy Instructor | `unsupported_ability` | unresolved |
| 139 | `rad-139-167` | Boy Who Shattered Time | `unsupported_node` | delayed:applied:unresolved |
| 140 | `rad-140-167` | Chronobreak | `unsupported_node` | unresolved |
| 143 | `rad-143-167` | Iron Revenant | `unsupported_ability` | activated_cost:banish:not_self |
| 144 | `rad-144-167` | Realm of Death | `unsupported_node` | unresolved |
| 145 | `rad-145-167` | Lady of Clockwork | `unsupported_node` | unresolved |
| 147 | `rad-147-167` | Pride of Nazumah | `unsupported_node` | unresolved |
| 150 | `rad-150-167` | Blade of the Exile | `unsupported_ability` | activated_cost:unresolved |
| 151 | `rad-151-167` | Starry-Eyed Songstress | `unsupported_ability` | unresolved |
| 152 | `rad-152-167` | Encore | `targeting_effect` | choose:filter:no_type |
| 153 | `rad-153-167` | Agony's Embrace | `unsupported_node` | conditional:then:discard |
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
| 175 | `rad-175-167` | Agony's Embrace | `unsupported_node` | conditional:then:discard |
| 181 | `rad-181-167` | Yone, Blademaster | `trigger_subject_unknown` | self/unrecorded |
| 184 | `rad-184-167` | Packed Amphitheater | `unsupported_ability` | unresolved |

Le reliquat, inchangé : `rad-068-167`, `rad-068a-167` Orianna, Mechanical Marvel (`unsupported_ability` ·
`static:cost_modifier:optional`) ; `rad-069-167` Zero Point Inflection (`trigger_subject_unknown` · `unrecorded/any`).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#exhaust-me`, `#payer-est-deja-un-choix`.
- `src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md` — `#toi-et-ce-joueur`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#qui-a-bouge-ce-tour`, `#dans-les-bases`,
  `#la-designation-dun-you-may-garde`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#mighty-ou-quil-soit`, `#une-branche-a-la-place`.
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#pose-a-un-battlefield`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#au-dessus-de-chaque-autre`.
- Aucune ligne de schéma dans `src/Plugin/Riftbound/.agent/database.md` : le schéma d'état ne monte pas (écart n°1).
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
