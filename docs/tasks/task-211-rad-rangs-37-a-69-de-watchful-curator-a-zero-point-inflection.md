# Task 211 — RAD, rangs 37 à 69 : de Watchful Curator à Zero Point Inflection

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 32 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-09, deuxième du plan 32** ([le plan et sa population en
attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)), écrite sur le relevé que la 210 a
rendu ([`#releve-211`](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#releve-211)) : **51 noms / 64
impressions** RAD au vocabulaire connu, et 30 noms / 38 impressions qui attendent le règlement, qu'on ne touche pas.
Règles inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée), numéros **relus
dans le texte** au `grep -nE "^NNN\."` (la 210 en a relu cinq autrement — ce dossier cite ceux qu'elle a validés et
nomme les siens comme à relire), relevé d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé
avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5.

## Le fait — RELEVÉ (main `a14a4c8b`, la 210 mergée ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Diagnostic CardAst | Listes |
|---|---|---|---|---|---|---|
| Watchful Curator | 37 | unité | `unsupported_ability` | `static:target:filter:cardTypeIds:gear` | — | — |
| Riven, Broken Blade | 43 (et 43a) | unité Champion | `unsupported_ability` | `unresolved` | `trigger clause: unknown_verb` (« *become exhausted* ») | — |
| K'Sante, Dauntless | 45 (et 45a) | unité Champion | `unsupported_effect` | `double:attribute:none` | — (témoin refusé de trois tests) | — |
| Resplendent Rostrum | 46 | gear | `unsupported_ability` | `unresolved` | `trigger clause: unknown_verb` (« *become exhausted* ») | — |
| Fanfare | 47 | sort | `unsupported_node` | `unresolved` | feuille non reconnue : « *The next three times …* » | — |
| High Note | 48 | sort | `unsupported_node` | `unresolved` | « *–[M] … equal to* » : forme arithmétique non reconnue | — |
| Improvised Projectile | 56 | sort | `targeting_effect` | `deal_damage:no_target` | — | — |
| Piltovan Guidebot | 57 | unité | `unsupported_node` | `optional:unresolved` | feuille non reconnue : « *have my base Might become equal to* » | — |
| Clocktower Guardian | 67 | unité | `unsupported_effect` | `optional:play:from:unrecorded` | — (bougé par la 210 : le Banish du dessus se lit) | — |
| Orianna, Mechanical Marvel | 68 (et 68a) | unité Champion | `unsupported_ability` | `unresolved` | sujet de passive non reconnu (« *Once each turn, … you may pay … less* ») | — |
| Zero Point Inflection | 69 | gear | `trigger_subject_unknown` | `unrecorded/any` | — | — |

Onze textes, quatorze impressions ; aucune liste de référence ne les joue (`grep -l` dans `Resources/Decks/*.txt` au
lancement, pour le confirmer). **K'Sante, Dauntless est le témoin refusé de trois tests** (`RiftboundPlayCardActionTest:63`,
`GameSessionUnplayableHandTest:112`, `RiftboundPlayableCardsTest:2477` — « un Chosen Champion que le compilateur
refuse ») : s'il entre, le rôle passe à un Champion RAD qui attend le règlement — `Kai'Sa` (rad-063-167, `[Disarm]`) ou
`Ahri` (rad-038-167), le geste de la 210 pour Hunker Down.

## 1. Watchful Curator — « *Your gear have [Deflect]. (Opponents must pay [C] to choose each with a spell or ability.)* » (809.1.c, 809.2, 809.3, 133.4.a.2)

Un accord de mot-clef **statique à une population de gear** : la passive « *<population> have [X]* » existe pour les
unités (« *Friendly units here have [Assault]* », 161) ; le refus dit que le filtre de population par type de carte
`gear` n'est pas lu. Deflect lui-même est un coût additionnel obligatoire posé au choix de la cible (809.1.d :
`DeflectBudget`, `AdditionalCost`, `CardCost`) — relever qu'il se lit sur un gear désigné comme sur une unité (809.3 :
une caractéristique du permanent, 133.4.a.2 : gear est un permanent), et que deux sources se somment (809.2). Écrire pour
X : tout « *<population de permanents> have [mot-clef]* », le filtre de type compris.

## 2. Riven, Broken Blade — « *When I become exhausted, choose one that hasn't been chosen this turn — [Buff] me. / Spend my buff to [Stun] an enemy unit. / Spend my buff to ready me.* » (414.2, 414.3.a, 383.1, 383.2.c, 204.3, 702.2.b, 702.2.b.1, 423.1, 415.1)

Trois choses, dont deux partagées. (a) **Le déclencheur « *when I become exhausted* »** (414.2 : « Exhausted » est un
état que les effets référencent ; 414.3.a : la plupart des Exhaust sont des coûts — un coût d'activation, le Standard Move)
— la grammaire ne connaît pas le verbe ; relever quel événement le moteur crie quand un objet s'épuise (par un coût, par
un Move, par un effet) et l'écrire une fois pour `Resplendent Rostrum` (n°4) et `Seraphine` (138, task-213). (b) **Des
modes à exclusion par tour** : « *choose one that hasn't been chosen this turn* » — un `choice` dont les modes déjà pris
ce tour par cette source ne sont plus offerts (le registre du tour, `TurnLedger` / `usedAbilities`, 209 : écrire « ce
mode a été pris » par source et par tour). (c) **« *Spend my buff to X* » comme coût dans une instruction** (204.3 : « *[do
X] to [do Y]* » ; 702.2.b, 702.2.b.1 : rien à dépenser sans buff → le mode est inerte, pas refusé) — `Buff::spend()` est
un coût d'activation (`ActivationCosts`, 29) ; le porter en `cost_gated` à la résolution. Stun (423) et Ready (415)
existent. Deux impressions.

## 3. K'Sante, Dauntless — « *[Shield]. When I attack or defend, double the [Shield] of a unit you control here this turn.* » (814, 432.1, 432.1.a, 432.2.a, 710)

Le Double (432.1 : augmenter un attribut numérique de sa valeur courante ; 432.1.a : un effet pour la durée dite) d'une
**valeur de mot-clef** — le X de `[Shield X]` (814, à relire : la forme « *Shield [X]* », X omis = 1, et la règle de
sommation de deux sources comme la 809.2). Le refus `double:attribute:none` dit que « *the [Shield] of a unit* » n'est pas
un attribut que le Double sait lire ; `ModifierInstruction` porte déjà un `double` (vérifier sur quoi). Écrire pour X : le
Double de tout mot-clef à valeur (Deflect, Shield, Assault, Disarm demain), lu à la résolution (432.1 : « *current
value* ») et posé comme `grant_keyword` du montant lu pour `this_turn` (432.1.a). Le déclencheur « *When I attack or
defend* » existe. **Témoin de trois tests**, deux impressions.

## 4. Resplendent Rostrum — « *[exhaust]: Draw 1 and channel 1 rune exhausted. / When I become exhausted, give a friendly unit +3 [M] this turn.* » (414.2, 414.3.a, 413, 430.2)

L'activée est lue et jouable depuis la 210 (`channel 1 rune exhausted`, 430.2). Le déclencheur « *when I become
exhausted* » (n°2) — ici c'est **le coût de sa propre activée qui le déclenche** (414.3.a) : l'événement doit être crié par
le paiement du coût, pas seulement par un Exhaust d'effet.

## 5. Fanfare — « *The next three times you play a unit this turn, draw 1.* » (390.2, 383.1, 383.3.e, 383.3.e.1, 413)

Une **capacité retardée à N déclenchements** (390.2 : un déclencheur cadré dans le tour ; 383.3.e.1 : « *N times each
turn* » — ici « *the next three times* » : trois fois puis plus rien, ce tour). `DelayedAbility` existe (86, 92, 209 :
« *the next time* », « *the next unit you play this turn* » — `Last Caress` 154, `Firelights' Hideout` 162 en portent la
forme à une occurrence). Écrire pour X : un compte d'occurrences restantes sur l'entrée retardée, décrémenté à chaque
déclenchement, l'entrée retirée à zéro ou à la fin du tour.

## 6. High Note — « *[Reaction]. Give a unit –[M] this turn equal to the number of exhausted units you control.* » (710, 414.2, 432.1.a)

Un modificateur de Might **à montant dérivé** d'un **compte de population** (les unités épuisées que vous contrôlez,
414.2 — `BoardPopulation` sait `exhausted: true`, `DerivedAmount` sait un compte par zone), avec une forme
grammaticale neuve : « *–[M] … equal to* » sans nombre devant le symbole. La grammaire refuse « *grant did not match a
recognized arithmetic shape* » ; `Pride of Nazumah` (147, task-214 : « *[Assault] equal to my [Shield]* ») partage le
« *equal to* » sur un mot-clef. Écrire pour X : « *±[M] equal to <compte>* », signe compris.

## 7. Improvised Projectile — « *[Action]. Choose a friendly gear. Deal damage equal to its Energy cost to a unit at a battlefield.* » (206, 355.3, 417.1)

Un **choix de gear comme liaison** (355 : un objet désigné, qui n'est pas la cible des dégâts), un montant dérivé du
**coût imprimé** de cette liaison (206 : « *always use its printed or copied cost* » ; `EventFact::BaseEnergyCost`, 205, lit
un coût de base — ici sur un objet du Board), et la cible des dégâts (« *a unit at a battlefield* ») que le compilateur
perd (`deal_damage:no_target`) parce que « *its* » se lie au gear. `Mechanical Bandit` (111) et `Meticulous
Restorationist` (120, task-213) lisent aussi un coût ; `Trifarian Captain` (129) un coût d'Energy ET de Power.

## 8. Piltovan Guidebot — « *When you play a card, you may have my base Might become equal to that card's Energy cost this turn.* » (477.1.a.1, 477.1.c, 710, 383.3.a.3, 206)

Un **« *becomes* » de Might** (477.1.a.1 : « *A unit's Might becomes 4 this turn* » se pose dans la couche des traits —
`LayersResolver`, la couche écrite par la 149) à montant dérivé du fait du déclencheur (le coût d'Energy de la carte
jouée : `EventFact::BaseEnergyCost`, ADR 0131), optionnel en résolution (383.3.a.3 : le « *you may* » n'est pas en tête
de l'effet). `Lulu` (110, task-212 : « *another unit's base Might become 4 this turn* ») partage la forme — l'écrire une
fois, pour X : « *<unit>'s base Might become(s) <montant>* ». Relever ce que « base Might » change par rapport à
« Might » (710 : l'évaluation courante ; la 477.1.a.1 pose l'assignation dans la couche 1, AVANT les modificateurs).

## 9. Clocktower Guardian — « *When you play me or when I hold, [Predict 3]. / [Deathknell][>] Banish the top card of your Main Deck. You may play it, ignoring its Energy cost.* » (436.1.a, 808, 427.1, 419.1.a, 383.3.a.3, 356.1.b.2)

`[Predict 3]` existe (436.1.a : regarder trois, recycler un nombre quelconque, remettre le reste dans l'ordre choisi) et
Deathknell (808). Le Banish du dessus est lu depuis la 210 ; ce qui reste est **un jeu optionnel, à la résolution**, de la
carte que le pas d'avant a bannie (419.1.a : une origine que l'effet ouvre ; 383.3.a.3 : décidé à la résolution) en
ignorant **la seule** Energy (356.1.b.2 : le Power reste dû). Le refus `optional:play:from:unrecorded` dit que l'origine
du jeu optionnel n'est pas inscrite — la 210 a écrit la permission bornée (« *until your next Ending Phase* ») et le jeu
de la SOURCE bannie (`PlayEffectShape` `#la-source-bannie`) ; ici c'est la **liaison** bannie, tout de suite. Écrire pour
X : « *you may play it, ignoring its <coût>* » sur la liaison du pas précédent, quelle que soit sa zone.

## 10. Orianna, Mechanical Marvel — « *Once each turn, while I'm at a battlefield, you may pay [1][C] less to play a gear.* » (356.4, 356.4.a, 356.4.b, 364.3, 364.3.a, 383.3.e)

Une **remise conditionnelle, optionnelle et limitée par tour** : une passive conditionnelle (364.3.a, « *while* » : la
source à un Battlefield), qui applique une remise (356.4.a : par une autre carte ; 356.4.b : « *cost [amount] less* ») à
un gear joué, **une fois par tour** (la forme de la 383.3.e, posée sur une passive — le registre du tour, 209) et **si le
joueur le veut** (« *you may* » : offrir le prix remisé à côté du prix plein, comme un coût alternatif — relever comment
l'offre présente deux prix). Les remises existent (`CostReduction`, `PlayEffectShape`, `AdditionalCostShape` ; `Hunters'
Circle` 163, task-215 : « *the first unit or gear they play here on their turn costs [1] less* » partage le « une fois
par tour »). Grammaire : le sujet « *Once each turn, … you may pay X less* » n'est pas reconnu. Deux impressions.

## 11. Zero Point Inflection — « *When you play a card, draw 2. / When you draw 1 or more cards with 9 or more other cards in your hand, discard your hand, kill this, and choose an opponent. They score 1 point.* » (383.1, 383.2.a.1, 413.2.b, 422.1, 428, 467)

Le premier texte est lu. Le second est un **déclencheur sur le Draw** (413 — relever si le tirage est un événement crié
avec son sujet : le refus `trigger_subject_unknown: unrecorded/any` dit que non ; `Titanic Shrine` 89 et `Meticulous
Restorationist` 120 ont le même refus sur un Play filtré), avec une **condition de taille de main** (383.2.a.1 : la
conditionnelle qui suit la condition en fait partie — « *9 or more OTHER cards* », la main moins les tirées ;
`ComparisonConditionShape` sait `handSize`), puis : défausser toute la main (422.1 — « *your hand* » = toute la
population), tuer la source (428), choisir un adversaire (task-97) et **lui faire marquer un point** (467 : relire comment un
point se marque hors Hold et Conquer — `ScoreHolds` marque les points de Hold ; `Cosmic Vista` 160 (task-215) et
`Evelynn` (attend le règlement) écrivent aussi « *score 1 point* »). Écrire « *<player> score(s) N point(s)* » pour X,
avec la fin de partie qu'un point peut déclencher.

## Ce qui existe (fichiers)

- `DeflectBudget`, `AdditionalCost`, `CardCost` (809), l'accord statique de mot-clef aux unités (161) ;
- `TurnLedger` / `usedAbilities` (209 : « once each turn »), `NamedChoice` / `ModeQuestion` (les modes) ;
- `ActivationCosts` et `Buff::spend()` (29, 702.2.b), `Stun` (423), `Ready` (415) ;
- `ModifierInstruction` (`double`), `LayersResolver` (la couche des traits, 149 ; `grant_keyword`) ;
- `DelayedAbility`, `DelayedWindow` (86, 92, 209), `EventFact::BaseEnergyCost` (205, ADR 0131) ;
- `DerivedAmount`, `BoardPopulation` (`exhausted`), `ComparisonConditionShape` (`handSize`) ;
- `BanishFromDeckTopInstruction`, `PlayEffectShape` `#la-source-bannie`, `RiftboundPlayableCards` `#le-bannissement-ouvert`
  (210) ; `PoolSelection` (Predict) ;
- `CostReduction` (`PlayEffectShape`, `AdditionalCostShape`), `ScoreHolds` (467), `Discard` (422), `Kill` (428) ;
- les trois tests à témoin : `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayCardActionTest.php:63`,
  `tests/Api/GameSessionUnplayableHandTest.php:112`,
  `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPlayableCardsTest.php:2477`.

## Tranches

- **T0 — le relevé d'entrée** : `make effects-coverage`, `var/set-coverage.php` (recopié depuis l'arbre principal si
  absent), Lux / Garen « avant » graine par graine ; les listes qui jouent l'une des quatorze impressions (aucune
  attendue).
- **T1 — les déclencheurs et le registre du tour** : l'événement « *become exhausted* » (Riven n°2, Rostrum n°4), les
  modes à exclusion par tour et « *Spend my buff to* » (Riven), le Draw crié avec son sujet et la condition de main, le
  point marqué par effet (Zero Point Inflection n°11), la retardée à N occurrences (Fanfare n°5).
- **T2 — les montants dérivés et les couches** : High Note (n°6), Improvised Projectile (n°7), Piltovan Guidebot (n°8, le
  « *becomes* » pour Lulu aussi), K'Sante (n°3, le Double d'un mot-clef à valeur).
- **T3 — les accords et les prix** : Watchful Curator (n°1), Orianna (n°10), Clocktower Guardian (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; Lux Proving Grounds / Garen Proving Grounds 30 parties, « avant »
  graine par graine (**identique attendu**) ; une paire de plus seulement si une liste joue l'une des quatorze ; 0 gel ;
  `make db-e2e` ; pas de `js-e2e`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; le relevé
  des **40 noms / 50 impressions** RAD restantes au vocabulaire connu, par rang, pour la 212 (et les 30 qui attendent,
  inchangées).

## Sortie attendue

−11 textes RAD (14 impressions) : **RAD 15 · 60 · 102 → ~19 · 70 · 88** si tout entre (quatre sorts, le reste en « sans
effet »). Schéma d'état possible (le compte d'occurrences d'une retardée ; un mode pris ce tour par une source ; une
remise optionnelle usée ce tour) — un numéro (**1.96**), un ADR (**0138**) ; CardAst **2.180** si la grammaire gagne une
forme. Aucun ⚖️ : chaque carte suit une règle lue.

## Livrée

Worktree `agent-task-211` (branche `worktree-agent-task-211`), **opus-moteur**, 2026-10-09, sur `main` `fcf3609e`.
**Neuf textes sur onze entrent — onze impressions sur quatorze —, et deux textes de tasks suivantes avec eux** (`Lulu,
Whimsical`, la forme du « *becomes* » que le cadrage voulait écrite une fois ; `Seraphine, Not Alone` ×3, le même
« *When I become exhausted* ») : RAD **15 · 60 · 102 → 18 · 72 · 87**, couverture globale 248 / 1017 / 102 → **251 /
1029 / 87** ([`#couverture-211`](#couverture-211)) ; les cinq Sets publiés restent à zéro refusée. `Orianna, Mechanical
Marvel` ×2 et `Zero Point Inflection` gardent un refus NOMMÉ ([écarts n°1 et n°2](#ecarts-211)). **CardAst 2.180** et
**schéma d'état 1.96**, un **[ADR 0138](../adr/0138-schema-1-96-l-epuisement-crie-et-la-retardee-a-n-occurrences.md)**
pour les deux. Le prochain ADR est **0139**, le prochain schéma d'état **1.97**, le prochain CardAst **2.181**. Aucun ⚖️.

- **T1 — les déclencheurs et le registre du tour** (414.1, 414.1.c, 414.2, 414.3.a, 204.3.b, 702.2.b, 702.2.b.1, 390.2).
  « *When I become / is exhausted* » est l'`EventId` `unit_exhausted` (CardAst 2.180), crié par un point de passage
  unique (`Game/Action/Exhaust`, `#le-jumeau-de-ready`) depuis chaque site qui épuise un objet du Board — sauf le coût
  d'un `[Add]`, que la 444.2.a laisse défaire (`#pas-un-add`) : `Resplendent Rostrum` (sa propre `[exhaust]` le fait
  partir), `Riven, Broken Blade` ×2, `Seraphine, Not Alone` ×3. « *Spend my buff to X* » est une porte imposée sur la
  SOURCE (`CostGatedInstruction` `#ma-propre-amelioration`) : inerte sans buff, jamais refusée ; les modes « *that
  hasn't been chosen this turn* » se lisaient depuis la 163. `Fanfare` : « *the next three times* » est la clef `times`
  du `delayed`, recopiée en compte restant sur l'entrée (`DelayedAbility` `#n-fois`, schéma 1.96).
- **T2 — les montants dérivés et les couches** (477.3.a, 477.3.b, 206, 477.1.a.1, 477.1.c, 383.4.a, 432.1, 432.1.a,
  814.2). `High Note` : le tiret demi-cadratin est le signe moins (`Lexer`), et « *equal to the number of* » un compte nu
  (`RiftboundEffectCompiler` `#un-compte-nu`). `Improvised Projectile` : « *equal to its Energy cost* » se replie en
  `energy_cost`, lu sur le gear désigné par le lecteur de `#le-cout-de-la-defaussee`. `Piltovan Guidebot` (et `Lulu`) :
  « *have <X>'s base Might become …* » est le `set_trait` de `Dragon Form`, son montant le coût imprimé de l'objet du
  fait (`DerivedAmount` `#lobjet-du-fait`). `K'Sante, Dauntless` ×2 : le Double d'une valeur de mot-clef
  (`DerivedAmount` `#la-valeur-doublee`), écrit pour Assault, Shield, Deflect.
- **T3 — les accords et les prix** (133.4.a.2, 809.2, 809.3, 427.1, 419.1.a, 383.3.a.3, 356.1.b.2). `Watchful Curator` :
  « *Your gear have [Deflect]* » borne la population aux gear (`FriendlyGrant` `#les-gear`). `Clocktower Guardian` : le
  rang du Banish du dessus RETIENT la carte (`EffectExecutor` `#le-rang-retient-la-bannie`), et le `play` optionnel lié
  la joue depuis le Bannissement, l'Energy seule ignorée. `Orianna` : la grammaire écrit la remise (`useRestriction`,
  `optional`), le moteur la refuse par son nom (`CostModifierShape` `#une-remise-offerte`).

Code en un commit (`edeb4383`), mesure et documentation ensuite. Les parties scénarisées : `RadianceExhaustAndOccurrencesTest`
(5), `RadianceDerivedAmountsTest` (5), `RadianceGrantsAndPricesTest` (3).

<a id="ecarts-211"></a>
### Écarts au cadrage, nommés

1. **`Orianna, Mechanical Marvel` ×2 n'entre pas** — refus nommé `unsupported_ability` · `static:cost_modifier:optional`
   (`CostModifierShape` `#une-remise-offerte`). La grammaire la lit entière (CardAst 2.180 : `useRestriction:
   once_per_turn`, `optional: true`, la condition « *while I'm at a battlefield* » sur la statique). La lire comme une
   remise ordinaire l'aurait appliquée à CHAQUE gear et sans que le joueur la choisisse — plus que la carte. Le coût de
   l'ouvrir : une seconde forme de l'offre au prix remisé (le geste d'`AlternatePlayCost::OpenedThisTurn`,
   `RiftboundPlayableCards` `#une-forme-ouverte-par-le-tour`), l'usage noté au registre du tour à la finalisation
   (`TurnLedger` `#les-capacites-utilisees`, la 383.3.e lue sur une passive), et un aveu CPU qui choisisse la forme dans
   `Game/Decision/` (ADR 0065) — trois morceaux, dont aucun ne se borne à cette carte ; `Hunters' Circle` (163, task-215)
   partage le « une fois par tour ».
2. **`Zero Point Inflection` n'entre pas** — refus inchangé `trigger_subject_unknown` · `unrecorded/any`. Trois
   manques, relevés et non écrits : (a) **la pioche crie par CARTE** (413.1, `GameEvent::Draw` `#un-cri-par-carte`), et
   « *When you draw 1 or more cards* » est un fait par ACTE de pioche — un « *Draw 2* » la ferait partir deux fois, et
   le second départ ferait marquer un second point à l'adversaire ; il faudrait la taille de l'acte sur le cri ; (b) la
   condition « *with 9 or more OTHER cards in your hand* » (383.2.a.1) se compte hors des cartes de cet acte ; (c) la
   grammaire perd « *and choose an opponent* » (`_unparsedContext` du `kill`), si bien que « *They score 1 point* » se
   lie au joueur du fait — le pioché — au lieu de l'adversaire choisi. Le point marqué par effet est la 194.1.c (et non
   la 467, qui est le Hold et le Conquer) ; `gain_point` le lit déjà.
3. **Deux textes de tasks suivantes entrent avec la 211** : `Lulu, Whimsical` (rad-110-167, task-212) — « *you may have
   another unit's base Might become 4 this turn* » est la forme que le cadrage voulait écrite une fois — et `Seraphine,
   Not Alone` ×3 (rad-138-167, rad-138a-167, rad-sp5-005, task-213) — « *When you play me or when I become exhausted* »
   et une passive déjà lisible. Le relevé de la 212 compte donc **40 noms / 49 impressions** et non 40 / 50
   ([`#releve-212`](#releve-212)).
4. **Cinq numéros du cadrage sont relus autrement.** « *383.3.e.1* » pour `Fanfare` : la 383.3.e.1 borne une
   déclenchée imprimée « *N times each turn* » ; « *the next three times* » est le compte d'occurrences d'une capacité
   RETARDÉE qui s'épuise ensuite — la 390.2 seule. « *432.1.a* » et « *710* » pour `High Note` : la 432 est le Double ; la
   baisse est la couche Arithmetic (477.3.a), le montant arrêté à l'application (477.3.b). « *355.3* » pour `Improvised
   Projectile` : la 355.3 est le choix d'un MODE ; choisir un gear est la 355.5. « *710* » pour `K'Sante` : la valeur
   doublée est celle du mot-clef (814.1.b.2, sommée par la 814.2), pas une Might. « *467* » pour `Zero Point Inflection` :
   voir l'écart n°2. Relus : 133.4.a.2, 194.1.c, 204.3.b, 206, 355.5, 356.1.b.2, 356.4.a, 383.2.a.1, 383.2.c, 383.3.a.3,
   383.3.e, 383.3.e.1, 383.4.a, 390.2, 413.1, 414.1, 414.1.c, 414.2, 414.3.a, 419.1.a, 423.1, 427.1, 432.1, 432.1.a,
   444.2.a, 477.1.a.1, 477.1.c, 477.3.a, 477.3.b, 702.2.b, 702.2.b.1, 807.1.b.2, 808.1.c, 809.1.b.2, 809.2, 809.3,
   814.1.b.2, 814.1.b.3, 814.2, 823.1.c.3.
5. **Un `[Add]` ne crie pas `unit_exhausted`** (`Exhaust` `#pas-un-add`) : le cadrage demandait l'événement « *par un
   coût, par un Move, par un effet* », et le coût d'un `[Add]` en est un — mais la 444.2.a laisse défaire le paiement
   qu'il sert, et la stance de `GameEvent::AbilityActivated` `#pas-un-add` est déjà celle-là. Rien du corpus n'écoute
   l'épuisement d'une rune.
6. **`Riven, Deserter` ×2 et `Reckless Innovator` changent de refus** (task-213 / task-212) : leur « *When another
   friendly unit becomes / is exhausted* » et « *When I become exhausted* » se lisent ; ce qui reste est une seconde
   capacité (`Exhaust a friendly unit: Ready a unit …`, `unresolved`) et un mode « *Pay [C] to draw 1* »
   (`cost_gated:sequence:resource`). La forme passive « *is exhausted* » (rad-114a-167) est lue pour que les deux
   impressions d'une carte disent la même chose.
7. **Deux artefacts hors des quatorze et des textes entrés bougent sans changer de verdict** : `The Empyrean`
   (rad-060-167, qui attend le règlement — `[Show Off]`) — « *[Predict] equal to its Power cost* » se replie en
   `power_cost` comme « *Energy cost* » — et `Reckless Innovator` (écart n°6).
8. **T1, T2 et T3 sont un seul commit de code (`edeb4383`)** : les trois tranches touchent les mêmes fichiers (`RiftboundEffectCompiler`,
   `EffectExecutor`, les parseurs de grammaire, le schéma).
9. **L'« avant » CPU a tourné sur l'arbre du worktree AVANT toute ligne de moteur**, pas dans un worktree de base
   (`var/basewt`) : la passe a été lancée au relevé d'entrée, sur `fcf3609e` tel quel, et seuls des parseurs de grammaire
   et cinq artefacts RAD (qu'aucune des deux listes ne joue) ont été réécrits pendant qu'elle tournait — rien que la
   partie lise. Elle rend la référence de la 210 graine par graine.
10. **Les témoins refusés changent de carte** : `K'Sante, Dauntless` → `Kai'Sa, Rebel` (rad-063-167, `[Disarm]`, qui attend
   le règlement) dans `RiftboundPlayCardActionTest`, `GameSessionUnplayableHandTest` et `RiftboundPlayableCardsTest`.
11. **Aucun rendu ne manque à l'écran** qui soit propre à la 211 : l'épuisement, le compte d'une retardée et la porte
   imposée ne posent aucune question nouvelle ; zéro ligne de JS, aucune remontée consignée.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-211"></a>
### Le relevé d'entrée — `main` `fcf3609e`, avant toute ligne de code

`var/set-coverage.php` : **248 / 1017 / 102** ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, UNL 54 · 234 · 0,
VEN 41 · 196 · 0, **RAD 15 · 60 · 102**. Les quatorze impressions refusaient comme le relevé du cadrage l'écrit. Aucune
liste de `Resources/Decks/*.txt` ne joue l'une d'elles (`grep` vide). `make test` : 4 376.

<a id="couverture-211"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`fcf3609e`) | après |
|---|---|---|
| global (avec effet / sans effet / refusées) | 248 / 1017 / 102 | **251 / 1029 / 87** (dont 4 déclencheurs inertes, 2 instructions inertes) |
| RAD (177) | 15 · 60 · 102 | **18 · 72 · 87** |
| OGS · OGN · SFD · UNL · VEN | 0 refusée | 0 refusée |

Diff carte par carte : **vingt impressions bougent** — quinze entrent, cinq changent de refus.

| Carte | avant | après |
|---|---|---|
| rad-037-167 Watchful Curator | `unsupported_ability` · `static:target:filter:cardTypeIds:gear` | sans effet |
| rad-043-167, rad-043a-167 Riven, Broken Blade | `unsupported_ability` · `unresolved` | sans effet |
| rad-045-167, rad-045a-167 K'Sante, Dauntless | `unsupported_effect` · `double:attribute:none` | sans effet |
| rad-046-167 Resplendent Rostrum | `unsupported_ability` · `unresolved` | sans effet |
| rad-047-167 Fanfare | `unsupported_node` · `unresolved` | avec effet |
| rad-048-167 High Note | `unsupported_node` · `unresolved` | avec effet |
| rad-056-167 Improvised Projectile | `targeting_effect` · `deal_damage:no_target` | avec effet |
| rad-057-167 Piltovan Guidebot | `unsupported_node` · `optional:unresolved` | sans effet |
| rad-067-167 Clocktower Guardian | `unsupported_effect` · `optional:play:from:unrecorded` | sans effet |
| rad-068-167, rad-068a-167 Orianna, Mechanical Marvel | `unsupported_ability` · `unresolved` | `unsupported_ability` · `static:cost_modifier:optional` |
| rad-069-167 Zero Point Inflection | `trigger_subject_unknown` · `unrecorded/any` | inchangé |
| rad-110-167 Lulu, Whimsical (task-212) | `unsupported_node` · `optional:unresolved` | sans effet |
| rad-138-167, rad-138a-167, rad-sp5-005 Seraphine, Not Alone (task-213) | `trigger_subject_unknown` · `unrecorded/any` | sans effet |
| rad-105-167 Reckless Innovator (task-212) | `unsupported_ability` · `unresolved` | `unsupported_node` · `choice:mode:1:unsupported_node:cost_gated:sequence:resource` |
| rad-114-167, rad-114a-167 Riven, Deserter (task-213) | `unsupported_ability` · `unresolved` | `unsupported_node` · `unresolved` |

<a id="cardast-211"></a>
### La grammaire — diff de corpus et `make ast-report`

Ligne de base copiée avant toute régénération, binding ids canonicalisés : **19 artefacts sur 1 367** diffèrent — les
quatorze impressions des onze textes moins `Watchful Curator` et `Clocktower Guardian` (que seul le moteur attendait)
et `Zero Point Inflection` (inchangée), plus `Lulu`, `Seraphine` ×3, `Riven, Deserter` ×2, `Reckless Innovator` et
`The Empyrean`.

| Rapport | avant | après |
|---|---|---|
| `report-unresolved` | 92 diagnostics, 77 fichiers | **80**, 67 fichiers |
| `report-unparsed` | 17 cartes, 17 nœuds | **13**, 13 |
| `report-gaps` | SILENT_DISCARD 4 · NO_ABILITY_FROM_TEXT 1 · DIAGNOSTIC 92 · UNPARSED_CONTEXT 17 · DANGLING_REFERENCE 2 | 4 · 1 · **80** · **13** · 2 |
| `TriggerClauseParser::subjectRestriction` | 9 cartes | **6** (les trois `Seraphine`) |

Les douze `unresolved` qui partent : Riven, Broken Blade ×2, Rostrum, Fanfare, High Note, Guidebot, Orianna ×2,
Reckless Innovator, Lulu, et un des deux de chaque `Riven, Deserter`. Les quatre `_unparsedContext` qui partent :
K'Sante ×2, Improvised Projectile, The Empyrean.

<a id="cpu-211"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur `fcf3609e` (l'arbre du worktree avant toute ligne de moteur, écart n°9), « après » sur `edeb4383` ; base de
dev (`make db`), `cache:clear --no-debug` avant chaque passe. Aucune liste ne joue l'une des quatorze impressions, ni
`Lulu` ni `Seraphine` : une seule paire, attendue identique.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique à la référence de la 210 |

**L'écart est nul, et c'est le résultat attendu** : aucune des deux listes ne joue une carte qui entre, et le cri `unit_exhausted` part désormais à chaque Standard Move et à chaque coût d'activée sans qu'aucune carte de la paire ne l'écoute — taps, choix de cible et résolutions sont identiques (5 441 / 506 / 1 037). **0 gel sur 60 parties** (« Terminées 30/30 », « sans gagnant : 0 » aux deux passes).

<a id="gardes-211"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 389 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 376 à l'entrée, +13 (`RadianceExhaustAndOccurrencesTest` 5, `RadianceDerivedAmountsTest` 5, `RadianceGrantsAndPricesTest` 3) ; recensements tenus (`RiftboundPlayableCardsTest` : 5 cartes jouables de plus, 6 avec une unité au plateau, `High Note` dans les sorts ciblés, `K'Sante` ×2 dans les auditeurs de désignation, l'enveloppe nue à 4 ; `ChainYieldTest` : 4 `unresolved` ; `RiftboundRecursionProfilerTest` : 107 `role: self` avec les deux `Riven, Deserter` ; `ChainLinkTest` : `Titanic Shrine` témoin d'un sujet non écrit à la place de `Seraphine` ; `StandardMoveTest` lit le cri de la 453 hors du cri de son coût ; les trois témoins refusés, écart n°10) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 389) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 139 (ADR 0138) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` | rejoué, manifeste écrit ; `make js-e2e*` **non joués** (Fable au merge), aucune ligne de JS |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, `make ast-report`, puis
`riftbound:game:measure --no-debug --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(`-d memory_limit=2G`) sur la base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-212"></a>
## Le relevé pour la 212 — les 49 impressions RAD restantes au vocabulaire connu, par rang

Sur `edeb4383` (`var/set-coverage.php`) : **40 noms, 49 impressions** au vocabulaire connu, et **30 noms, 38
impressions** qui attendent le règlement (dossier 210, [`#attend-le-reglement`](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#attend-le-reglement), inchangés).

| Rang | Carte | Nom | Refus | Détail |
|---|---|---|---|---|
| 68 | `rad-068-167` | Orianna, Mechanical Marvel | `unsupported_ability` | static:cost_modifier:optional |
| 68 | `rad-068a-167` | Orianna, Mechanical Marvel | `unsupported_ability` | static:cost_modifier:optional |
| 69 | `rad-069-167` | Zero Point Inflection | `trigger_subject_unknown` | unrecorded/any |
| 70 | `rad-070-167` | Hold 'Em | `unsupported_node` | cost_modifier:condition:unrecorded |
| 74 | `rad-074-167` | Raving Witness | `unsupported_node` | conditional:unresolved |
| 79 | `rad-079-167` | Avalanche | `unparsed_context` | deal_damage |
| 89 | `rad-089-167` | Titanic Shrine | `trigger_subject_unknown` | unrecorded/any |
| 95 | `rad-095-167` | Momentary Companion | `unsupported_node` | conditional:unresolved |
| 98 | `rad-098-167` | Siren's Song | `unparsed_context` | move |
| 99 | `rad-099-167` | Suave Negotiator | `unsupported_node` | unresolved |
| 100 | `rad-100-167` | The Waters' Wage | `unsupported_node` | conditional:replaces_previous:unresolved |
| 105 | `rad-105-167` | Reckless Innovator | `unsupported_node` | choice:mode:1:unsupported_node:cost_gated:sequence:resource |
| 107 | `rad-107-167` | Bedeviling Stranger | `targeting_effect` | conditional:then:return |
| 111 | `rad-111-167` | Mechanical Bandit | `unsupported_field` | reveal.target:zone:owner:target_binding |
| 114 | `rad-114-167` | Riven, Deserter | `unsupported_node` | unresolved |
| 114 | `rad-114a-167` | Riven, Deserter | `unsupported_node` | unresolved |
| 115 | `rad-115-167` | Transpositionist | `unparsed_context` | optional:play |
| 120 | `rad-120-167` | Meticulous Restorationist | `trigger_subject_unknown` | unrecorded/any |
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

La 212 prend les rangs 70-110 du plan (dossier 210, `#plan-32`) : `Hold 'Em`, `Raving Witness`, `Avalanche`, `Titanic
Shrine`, `Momentary Companion`, `Siren's Song`, `Suave Negotiator`, `The Waters' Wage`, `Reckless Innovator` (son mode
« *Pay [C] to draw 1* »), `Bedeviling Stranger` — `Lulu` est entrée avec la 211. `Orianna` ×2 et `Zero Point Inflection`
restent au relevé sous leur refus nommé ([écarts n°1 et n°2](#ecarts-211)).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md` — `#lepuisement-crie`.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#n-fois`.
- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#ma-propre-amelioration`.
- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#un-compte-nu`, `#la-valeur-doublee`,
  `#le-cout-de-la-carte-jouee`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#les-gear-dune-population`.
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#jouer-la-bannie`.
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#une-remise-offerte` (le refus nommé d'Orianna).
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.96** de la table des versions.
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
