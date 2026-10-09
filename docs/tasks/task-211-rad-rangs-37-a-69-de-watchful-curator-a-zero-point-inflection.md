# Task 211 — RAD, rangs 37 à 69 : de Watchful Curator à Zero Point Inflection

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
