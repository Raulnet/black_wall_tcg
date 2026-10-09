# Task 212 — RAD, rangs 70 à 107 : de Hold 'Em à Bedeviling Stranger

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
