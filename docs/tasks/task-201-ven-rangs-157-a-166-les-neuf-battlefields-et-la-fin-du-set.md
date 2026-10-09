# Task 201 — VEN, rangs 157 à 166 : les neuf battlefields, et la fin du Set

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 13 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-07 (plan 30, huitième et dernière task)**, part au merge de la 200. Règles du
plan inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, ADR
0065 tenu, zéro ligne de JS, `riftbound:playbook:derive` rejoué en T5. Cette task **ferme VEN** :
tout ce que les 194 → 200 ont laissé refusé par son nom entre dans son périmètre, relevé au
lancement — soit il entre, soit son refus est confirmé avec sa raison et son coût, dans une section
« Ce que VEN laisse ouvert ». **Aucune carte n'est écartée en silence.** La forme est celle de la 171
(SFD) et de la 187 (UNL).

## La règle commune aux neuf (190.6, 190.6.a, 190.6.b, 190.6.c, 190.6.d)

Celle des 171 et 187 : « you » est le contrôleur du lieu ; une capacité qui nomme un joueur (« any
player », « the attacker and defender », « each spell that… ») désigne son contrôleur par le texte
(190.6.c, écrit par la 187) ; une capacité d'un lieu non contrôlé est posée par le Turn Player
(190.6.b). **Sept des neuf lieux modifient un COÛT** : un surcoût, une remise, une exemption, un
coût additionnel — `CostResolver` lit déjà le carton d'un lieu contrôlé comme source (171,
`#le-carton-dun-lieu`) ; ici la plupart s'appliquent **quel que soit le contrôleur** (« any player »,
« players », « each spell »), et plusieurs portent sur un objet **au lieu** plutôt que sur le joueur.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Dragon Roost | 157 | `unsupported_ability` | `additional_cost:applies_to_other` | — |
| Heisho, Shell of the World | 158 | `unsupported_ability` | `static:operation:ignore_keyword` | Jayce Aurora Blue 1, Endless Jinx |
| Kinkou Temple | 159 | `unsupported_ability` | `static:target:filter:hasKeywordIds` | Shen Champion Deck |
| Mystic Vortex | 160 | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Renekton Draft |
| Piltovan Forge | 161 | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | — |
| Protective Sands | 162 | `unsupported_node` | `conditional:branch:cost_gated:suspends` | Renekton Nexus |
| Risen Altar | 163 | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | Ambessa Fox And Wolf |
| Sandswept Tomb | 164 | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | — |
| Threshold of the Gray | 166 | `unsupported_field` | `add_resource.source` | Shen Champion Deck, Jayce Aurora Blue 1, Zed Champion Deck |

Neuf textes, neuf impressions ; six sont dans une liste de référence. Les lieux des listes se
jouent **dès le premier tour** (la leçon de la 171).

## 1. Dragon Roost — « *Any player may pay [A][A] as an additional cost to play a Dragon. If they do, they play it to this battlefield.* » (356.2.b, 356.4.f.1, 355.2.b, 190.6.c)

Un coût additionnel **optionnel offert par un lieu à tout joueur** (`applies_to_other` : la source
du coût n'est pas la carte jouée — `CostModifier` sait un surcoût ; un coût optionnel posé par un
tiers, pour une carte filtrée par tag, manque) dont le paiement ouvre une **permission de lieu**
(355.2.b, Ocean Drake 199 : jouer à ce battlefield, même non contrôlé).

## 2. Heisho, Shell of the World — « *Players ignore [Deflect] while paying for spells and abilities choosing something here.* » (809.1.c, 356.2.a.2)

« Ignore [X] » (Dune Surfer 194, Decree of Insight 196) pour **les deux joueurs**, borné aux items
qui ciblent un objet **au lieu**. Deux listes.

## 3. Kinkou Temple — « *Units here with [Tank] have +1 [M].* » (815, 477.2.a)

Le `FriendlyGrant` de lieu filtré par mot-clef — Black Flame Altar (187, `hasKeywordIds`) : si la 187
l'a écrit pour X mot-clef, constater. Une liste.

## 4. Mystic Vortex — « *During showdowns here, cards with [Reaction] cost [A] more to play.* » (308.1, 341, 356.5, 811.6)

Un **surcoût** (356.5 — Helm of Suppression, 195) sur les cartes à `[Reaction]` (y compris une carte
cachée, 811.6 : le mot-clef accordé à la face cachée) pour **tout joueur**, pendant un Showdown **à
ce lieu** (308.1, 341 : relever comment le Showdown courant et son lieu se lisent). Une liste.

## 5. Piltovan Forge — « *While you control this battlefield, the first friendly gear activated ability played each turn costs [1] less.* » (190.6.a, 356.4, 206.1, 377)

La condition « while you control » (171), une remise sur **le coût d'une capacité activée** (206.1 :
le coût de base d'une capacité — `appliesTo:ability_activation_cost` : `CostModifier` porte sur les
cartes ; l'étendre aux activations, `ActivationCosts`) d'un gear ami, **la première du tour**
(`$firstEachTurn`, 171). Risen Altar (n°7) partage l'extension.

## 6. Protective Sands — « *When you conquer here, if you control 4 or fewer runes, you may pay [1] to draw 1.* » (383.4.c, 190.6.d, 117)

Un Conquer Effect de lieu (171, Seat of Power) conditionné par le compte de runes (194) avec un
coût optionnel en résolution (117, `ResolutionCost` — `conditional:branch:cost_gated:suspends` : la
porte à coût sous une condition, qui suspend ; la 160 et la 189 ont écrit la reprise d'un pas sous
porte). Une liste.

## 7. Risen Altar — « *[Empower] costs of your units here cost [1] or [A] less.* » (827.1.c.3, 356.4, 206.1)

Une remise **au choix** (« [1] or [A] less » : l'union d'options du `eitherDiscount`, 168) sur le
coût d'**Empower** (827.1.c.3 : un texte qui altère le coût d'Empower compte pour ce coût) des
unités du contrôleur **au lieu** — une remise d'activation (n°5) filtrée par le lieu de la source
de l'activée. Une liste.

## 8. Sandswept Tomb — « *Each spell that chooses one or more units here that are friendly to it costs [A] less.* » (356.4, 355.9, 359.3.f.4)

Une remise sur les sorts **selon leurs cibles** (`filter:targetsFilter` : les cibles choisies à
l'étape 2, 355, lues avant le paiement, 357 — « friendly to it » : amies du contrôleur du sort,
359.3.f.4) : au moins une unité amie **au lieu**. `Repulse` (182) lit les cibles d'un item ; ici
c'est une remise qui les lit pendant le jeu.

## 9. Threshold of the Gray — « *When combat starts here, the attacker and defender each [Add] [1].* » (459, 429.1, 190.6.c, 460)

Un déclencheur sur le **début d'un Combat** au lieu (460 : relever l'événement crié — Affectionate
Poro (194) attend sa fin), dont l'effet est un `[Add]` **pour chacun des deux joueurs** (429.1 :
dans le Rune Pool de chacun — `add_resource.source` : l'Add n'a pas de joueur destinataire
explicite dans le CardAst ; « the attacker and defender » les désigne, 190.6.c). Trois listes — la
carte de la task qui déplace le plus de graines.

## 10. Le reliquat du Set

Au lancement, relever **toutes** les refusées de VEN (`var/set-coverage.php`). Celles que les
194 → 200 ont laissées par leur nom sont reprises ici, dans l'ordre de collection — Endless Riches
(194) si elle est devenue une task dédiée **n'en fait pas partie** : elle a son dossier. Soit elles
entrent, soit leur refus est confirmé avec sa raison et son coût ; ce qui demande une task entière
est **nommé et cadré à part**, pas écrit ici.

## Ce qui existe (fichiers)

- `Battlefield.php`, `FriendlyGrant` (`$anySide`, `$tags`), les battlefields des 159, 171, 187
  (`ThisBattlefieldIsControlled`, le contrôleur désigné par le texte 190.6.c) ;
- `CostResolver` (`#le-carton-dun-lieu`), `CostModifier` (`$firstEachTurn`, `eitherDiscount`, le
  plancher 195, le surcoût 195), `ActivationCosts` ;
- « ignore [X] » (194, 196), le filtre par mot-clef (187) ;
- `ResolutionCost` (117), la reprise sous porte (160, 189) ;
- le Conquer Effect de lieu (171), le compte de runes (194) ;
- les cibles d'un item (182), le Showdown (308, 341), le Combat (459-466) ;
- `AddAbilities`, l'Add à montant (171, 180), les permissions de lieu (199).

## Tranches

- **T1 — les coûts par lieu** : Piltovan Forge (n°5) et Risen Altar (n°7, la remise d'activation),
  Mystic Vortex (n°4), Sandswept Tomb (n°8), Dragon Roost (n°1).
- **T2 — les passives et les déclencheurs** : Heisho (n°2), Kinkou Temple (n°3), Protective Sands
  (n°6), Threshold of the Gray (n°9).
- **T3** — le reliquat (n°10).
- **T4 — la mesure** : couverture globale ET par Set ; **toutes les paires de référence du plan 30**
  rejouées, 30 parties, « avant » graine par graine (un battlefield qui entre change la partie dès
  le premier tour) : Lux Proving Grounds / Garen Proving Grounds, `Shen Champion Deck` / Garen,
  `Jayce Aurora Blue 1` / Garen, `Zed Champion Deck` / Garen, `Endless Jinx` / Garen, `Renekton
  Nexus` / Garen, `Renekton Draft` / Garen, `Ambessa Fox And Wolf` / Garen ; 0 gel ; chaque
  déplacement **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation et le bilan de VEN** : couverture d'entrée et de sortie du plan 30, les
  refus laissés ouverts, et **le bilan des cinq Sets** (OGS, OGN, SFD, UNL, VEN) — ce qui reste
  refusé par Set, nommé, avant Radiance ; `riftbound:playbook:derive`.

## Sortie attendue

−9 textes VEN, plus le reliquat. **VEN à zéro refusée**, ou la liste nommée de ce qui reste. Aucun
schéma attendu des neuf lieux ; le reliquat peut en demander un.

## Livrée

Worktree `agent-a7c8dd394a0101a84` (branche `worktree-agent-a7c8dd394a0101a84`), **opus-moteur**, 2026-10-08, sur `main`
`f99b34fa` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `f99b34fa` avant toute chose).
**Huit des neuf Battlefields entrent VRAIS, `Kinkou Temple` était déjà entrée (187), et `Stargazer` entre avec eux par la
même écriture : VEN refusées 19 → 11** ; couverture 232 / 975 / 131 → **232 / 983 / 123** ([`#couverture-201`](#couverture-201)).
**CardAst 2.176 sous l'[ADR 0128](../adr/0128-cardast-2-176-la-zone-d-ou-une-carte-remisee-est-jouee.md)** (le prochain
ADR est **0129**) ; le schéma d'état reste **1.89** (rien ne se stocke). Aucun ⚖️. `Dragon Roost` garde un refus nommé
(écart n°5), et le reliquat de VEN est relevé et nommé ([`#ven-laisse-ouvert`](#ven-laisse-ouvert)).

- **T1 — les coûts par lieu** (`50319d03`). Le filtre d'une passive de lieu porte trois champs de plus, retirés du filtre
  et portés à part (`CostModifierShape` `#les-champs-dun-lieu`) :
  - **`Mystic Vortex`** — « *cards with [Reaction]* » : `CostModifier::$carriesKeyword` (`PrintedOnlyKeyword::Reaction`),
    `[Reaction]` imprimé ou donné par la règle — jouée face cachée (811.6), `[Quick-Draw]` (819.1.b), `[Ambush]`
    (822.1.b) — (`CostResolver` `#porter-un-mot-clef`) ; « *During showdowns here* » est `SourceIsInShowdown`, qui lit
    désormais le carton d'un lieu comme sa Location ; et le carton d'un lieu NON contrôlé est balayé pour ce qui ne nomme
    pas « *you* » (190.6.b, `CostResolver` `#le-lieu-sans-controleur`).
  - **`Sandswept Tomb`** — « *that chooses one or more units here that are friendly to it* » : `CostModifier::$choosesOneOf`,
    lu sur les cibles que l'item a choisies (355.9, 359.3.f.4, `#selon-ses-cibles`).
  - **`Piltovan Forge`, `Risen Altar`** — la remise d'ACTIVATION (206.1) : `CostModifier::$onActivationCost` décrit la
    SOURCE de la capacité, seul `CostResolver::totalForAbility()` la balaie (`#les-remises-dactivation`) ; « *[Empower]
    costs* » se borne à l'`[Empower]` (827.1.c.3, `$onlyOnEmpower`, sa restriction `not_empowered`), « *the first … each
    turn* » au registre `ability_activated` (377.2.a), « *your units here* » à la Location de la source
    (`TargetRequirement::$atSourceLocation`). `RiftboundActivations::resolved()` et l'attente `pay` demandent désormais
    toujours le prix au site unique (écart n°2).
  - **`Stargazer`** — la MÊME écriture du mot-clef porté (`[Flow]`, lu sur `alternate_play_cost` par
    `RiftboundPrintedCharacteristics`), et l'origine que la grammaire perdait : **CardAst 2.176**
    `CostModifierNode.appliesToZone`, lue en `PlayOriginRequirement::FromTrash` (419.1.a, 829.1.b ; ADR 0128).
- **T2 — les passives et les déclencheurs** (`87721946`).
  - **`Heisho, Shell of the World`** — « *Players ignore [Deflect] while paying for spells and abilities choosing something
    here* » : `IgnoreDeflectHereShape` (le compilateur la laisse passer), relue par `RiftboundDeflectCost` `#ignorer-ici`
    pour tout objet choisi À ce lieu, pour tout joueur (809.1.c, 190.6).
  - **`Protective Sands`** — une branche qui n'est qu'une porte de coût devient la porte, sa condition en
    `CostGatedInstruction::$guard` (`#une-porte-gardee`, `RiftboundEffectCompiler` `#la-porte-dune-branche`), relue au
    rang de la porte : fausse, aucune question (359.3.d, 383.3.a.3).
  - **`Threshold of the Gray`** — « *the attacker and defender each [Add] [1]* » : `ExecutableEffect::AddResource` est
    accompli par chaque siège (`performedByEachSeat()`, 429.1) ; le déclencheur `combat_opened` « *here* » (464.1) était
    déjà écouté.
- **T3 — le reliquat** (`bb06ac01`) : aucun code ; 11 impressions, 8 noms, chacune avec son refus, sa raison et son coût,
  et cinq regroupements transversaux ([`#ven-laisse-ouvert`](#ven-laisse-ouvert)). `Kinkou Temple` constatée (son test).
- **T4 — la mesure** ([`#cpu-201`](#cpu-201)). **T5 — la documentation**, [le bilan des cinq Sets](#bilan-cinq-sets),
  [le relevé final de VEN](#releve-ven-201).

<a id="ecarts-201"></a>
### Écarts au cadrage, nommés

1. **Les numéros faux du cadrage, corrigés** : le surcoût de `Mystic Vortex` est la **356.3** (« *Apply cost increases* »)
   et non la 356.5 (« *modifications to the total cost* ») ; « *combat starts* » est la **464.1** (le Combat s'OUVRE) et non
   la 460 (quand un Combat a lieu) ; le « 117 » de `Protective Sands` est un numéro de TASK (la 117 du règlement est le
   Mulligan). « *the attacker and defender* » se lit « *each player* » parce qu'un Combat n'oppose que deux joueurs
   (**316.7.d**). Les numéros relus : 117, 190.6, 190.6.a, 190.6.b, 190.6.c, 190.6.d, 206.1, 308.1, 308.1.a, 316.7.d, 341,
   355.2.b, 355.9, 356.2.a.2, 356.2.b, 356.3, 356.4, 356.4.a, 356.4.e, 356.4.f.1, 356.5, 359.3.f.4, 377, 377.2.a, 383.4.c,
   419.1.a, 419.4.b, 429.1, 459, 460, 464.1, 477.2.a, 809.1.c, 811.6, 815, 819.1.b, 822.1.b, 827.1.c.1, 827.1.c.3,
   829.1.b. 159, 168, 171, 182, 187, 189, 194, 195, 196, 197, 198, 199 et 160 sont des numéros de TASK.
2. **Une remise de carte JOUÉE n'atteint plus aucune capacité activée** (356.4.a : « *the card being played* »). Le balayage
   partagé de `totalForAbility()` appliquait à une activation les remises de carte du Board (et celles de sa source, « *I
   cost less* »), dès qu'elle imprimait sa propre remise ; `Ornn's Forge` aurait remisé un `[Equip]`. Il ne balaie plus que
   les remises d'activation. Re-mesuré : Lux / Garen identique à la référence.
3. **`withCost()` perdait trois composantes qui désignent** (`spendBuff`, `exhaust`, `returned`) en remisant une
   activation : corrigé au passage, puisque toute activation repasse désormais par le site unique.
4. **« *the first friendly gear activated ability played each turn* » se lit au registre `ability_activated`, crié à la
   RÉSOLUTION** (377.2.a) : une activation de gear encore sur la Chain ne consomme pas le rang. Un `[Add]` d'un gear, hors
   Chain (429.2), ne le consomme pas non plus.
5. **`Dragon Roost` (157) garde son refus** (`unsupported_ability: additional_cost:applies_to_other`). « *Any player may
   pay [A][A] as an additional cost to play a Dragon. If they do, they play it to this battlefield* » est un coût
   additionnel OPTIONNEL qu'une AUTRE carte offre (356.2.b.1 « *on the card being played or another card* ») : il faudrait
   le déclarer à l'étape 2 sur un item qui ne l'imprime pas (un champ de l'item, donc un schéma d'état), l'offrir par forme
   ET par Location (le paiement impose la Location et l'ouvre, 355.2.b), et le journaliser. Une tranche moteur ; aucune
   liste ne la joue.
6. **`[Ambush]` porte `[Reaction]` sans lire la destination** (822.1.b : « *as long as I'm being played to a battlefield
   where you control Units* ») : le seul lecteur, `Mystic Vortex`, est borné à un Showdown, où une unité sans `[Action]` ne
   se joue que par son `[Ambush]` (308.1.a). Une unité à `[Ambush]` ET `[Action]` jouée en Base pendant ce Showdown serait
   taxée à tort — zéro occupant dans les listes qui jouent le lieu.
7. **`Stargazer` lit le `[Flow]` IMPRIMÉ** : un `[Flow]` accordé à une carte du Trash (`Kennen, Storm of Shuriken`, 829)
   n'est pas remisé — moins que la carte.
8. **`Sandswept Tomb` sans item ne remise rien** : l'offre chiffre une carte en main avant ses choix, donc au plus cher ;
   le paiement, qui lit les cibles de l'item, est le prix vrai (la stance de `onlyIfItChoosesTheSource`, task-168).
9. **`Threshold of the Gray` crédite le Rune Pool de CHAQUE joueur dans l'ordre du tour** (303.2.a) : en Duel, l'attaquant
   et le défenseur sont les deux joueurs (316.7.d) ; un mode à plus de deux joueurs demanderait de lire les désignations.
10. **`riftbound:playbook:derive`** — voir [`#gardes-201`](#gardes-201).
11. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="ven-laisse-ouvert"></a>
## Ce que VEN laisse ouvert — le reliquat (n°10), relevé au lancement

Relevé sur `main` `f99b34fa` + task-201 (T1, T2) : **11 impressions VEN refusées, 8 noms**. Aucune n'entre en T3 —
chacune demande une tranche ou une task à elle, et le cadrage les veut nommées et cadrées à part, pas écrites ici. Chaque
ligne reprend le refus, la raison et le coût **tels que la task qui l'a laissée les a nommés** (sa section « Écarts au
cadrage, nommés »), relus contre l'artefact au lancement : aucun refus n'a changé de nom depuis la 202.

| Rang | Carte | Refus | Task | Raison | Coût |
|---|---|---|---|---|---|
| 39 | `Crumbling Sands` | `unsupported_node: conditional:event_occurred:card_played` | 195 (écart n°2) | la grammaire jette « *another* » ; un sort sur la Chain est finalisé (419.4.b), donc le sort contré compterait et la carte jouerait FAUSSE | CardAst (un `excludes` du fait pointant la cible du `counter`, qui n'a pas de liaison) + le filtre d'exclusion au registre — une tranche avec sa grammaire |
| 40 | `Decree of Focus` | `targeting_effect: choose:unrecorded_restriction` | 195 (écart n°3) | la grammaire avoue « *in combat with an enemy Fury unit or being chosen by an enemy Fury spell* » | CardAst (une disjonction de deux relations) + deux prédicats de cible (459, 164.1, 355.9) — une tranche avec sa grammaire ; Sideboard d'une liste |
| 69 | `Mel, Newly Awakened` ×2 | `unsupported_ability: static:empowered:target:each` | 196 (écart n°3) | ses deux `[Text]` sont des populations sous `[Empowered]` sans lecteur : « *can't be countered* » (425.1) passif et un amplificateur de -[M] | une `PassivePermission` de plus relue par `Counter::perform()` sous la condition de la source, et un lecteur d'amplificateur — une tranche moteur |
| 89 | `Wild Claw` | `targeting_effect: empower:determiner:self` | 197 (écart n°3), 199 | « *Then you may do this: Empower it* » est un Reflexive Trigger (387.1, 388.1) posé par un SORT ; ce moteur ne pose un Reflexive que depuis une déclenchée | le Reflexive posé par un sort (un rang de capacité à relire sur un sort) — une tranche moteur |
| 132 | `Fallen Feline` | `unsupported_node: name_tag` | 199 (écart n°2) | nommer un tag en résolution (762) | un arrêt de plus (`SuspensionStage`, schéma d'état), un énumérateur sur un vocabulaire, une politique CPU, la valeur mémorisée sur l'instance (un champ d'état) et deux lecteurs — une task avec son schéma |
| 137 | `Shady Spectacles` | `unsupported_ability: static:choose` | 200 (écart n°3) | « *As this is attached to a unit, choose another friendly unit* » : un choix posé à l'attache (718) | le même arrêt mémorisé que `Fallen Feline`, à l'attache, puis la copie révocable (477.1.b) — une task avec son schéma |
| 145, 192, 192★ | `Curator of the Sands` ×3 | `unsupported_trigger: filter:none` | 200 (écart n°2) | la grammaire PERD le sujet « *a unit, gear, or activated ability with Energy cost [7] or more* » | le sujet à deux natures (coût imprimé 206, coût de base 206.1) dans la grammaire, un fait `ability_activated` qui porte le coût de base (un `EventFact`, schéma d'état) et le filtre d'écoute — une tranche à elle |
| 157 | `Dragon Roost` | `unsupported_ability: additional_cost:applies_to_other` | **201** (écart n°5) | un coût additionnel OPTIONNEL qu'une AUTRE carte offre à tout joueur (356.2.b.1 « *or another card* »), dont le paiement impose la Location (355.2.b) | la déclaration à l'étape 2 d'un coût que la carte jouée n'imprime pas (un champ de l'item, donc un schéma d'état), l'offre par forme ET par Location, et le journal — une tranche moteur ; aucune liste ne la joue |

<a id="regroupements-transversaux"></a>
### Les regroupements transversaux proposés — ce qui débloquerait plusieurs Sets d'un coup

Cinq chantiers couvrent tout ce que VEN laisse ouvert, et trois débordent sur UNL. Chacun se cadre comme une task à part :

1. **Nommer / choisir en résolution, mémorisé sur l'instance** — `Fallen Feline` (VEN 132), `Shady Spectacles` (VEN 137),
   `The List` (UNL 138) ; à cadrer avec eux `Deceiver` ×3 et `Mirror Image` (UNL, la même mémoire d'un choix). Une
   `SuspensionStage` de plus, un énumérateur sur un vocabulaire fermé (noms de sorts, tags de `TagVocabulary`, unités
   amies), une politique CPU par genre, et **un champ d'état sur `CardInstance`** : un schéma et son ADR. Le plus large
   des cinq — six impressions sur deux Sets.
2. **Le Reflexive Trigger posé par un sort** — `Wild Claw` (VEN 89), et `Stargazer` n'en dépend plus (entrée ici). Un
   rang de capacité relu sur un sort résolu (387.1, 388.1) ; aucun schéma attendu.
3. **Les deux pertes de grammaire d'un fait du tour** — `Crumbling Sands` (« *another* » jeté) et `Curator of the
   Sands` ×3 (le sujet à deux natures), avec `Undying Loyalty` (UNL 168, la condition liée en avant). Trois tranches de
   CardAst qui partagent le même lecteur (`EventOccurredConditionShape`, le registre du tour) ; `Curator` seul monte le
   schéma d'état (un `EventFact` de coût de base).
4. **Les populations passives sous `[Empowered]`** — `Mel` ×2 : une `PassivePermission` relue au contre (425.1) et un
   amplificateur de -[M] ; un chantier moteur sans grammaire.
5. **Les coûts offerts par une autre carte** — `Dragon Roost` (VEN 157), et du même côté de l'offre `Curtain Call`
   (UNL 182, des instances de `[Repeat]` à combiner) et `Jhin` ×2 (UNL 89, un coût alternatif au choix) : l'offre cesse
   d'être une liste de formes de la carte jouée seule. `Decree of Focus` reste à part (une grammaire de cible).

<a id="mesures"></a>
## Mesures

<a id="releve-201"></a>
### Le relevé d'entrée — `main` `f99b34fa`, avant toute ligne de code

`make effects-coverage` : **232 / 975 / 131** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 38 / 180 / 19** — le relevé de la 202
([`#releve-ven-202`](task-202-endless-riches-le-passage-oblige-vers-le-trash.md#releve-ven-202)) à l'identique. Le cadrage
(relevé sur `44cbdbe1`) tient pour les huit refusées des neuf lieux, sous les noms du cadrage ; **`Kinkou Temple` (159)
n'est plus refusée** — entrée avec la 187 (`FriendlyGrant` `#avec-ce-mot-clef`, le filtre par mot-clef de `Black Flame
Altar`), constatée par son test.

<a id="couverture-201"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`f99b34fa`) | 232 | 975 | 131 |
| après | 232 | **983** | **123** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 38 / 180 / 19 | **38 / 188 / 11** |

Comparaison carte à carte des deux `var/set-coverage.json` : **8 lignes changent, toutes VEN**, toutes « refusée →
exécutable sans effet de résolution » (des Battlefields et une unité : passives et déclencheurs) — `Heisho`, `Mystic
Vortex`, `Piltovan Forge`, `Protective Sands`, `Risen Altar`, `Sandswept Tomb`, `Threshold of the Gray`, `Stargazer`.
Après T1 seule : 5 lignes (les quatre coûts de lieu et `Stargazer`). **Artefacts CardAst : un seul change** (`ven-098-166`,
`appliesToZone`, CardAst 2.176), les identifiants de liaison canonisés ; `make ast-report` identique avant/après à
l'horodatage du journal près.

<a id="cpu-201"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `87721946` (T2 ; T3 et T5 ne touchent aucun code), « avant » REJOUÉ dans le worktree sur le code de
`f99b34fa` (`git checkout f99b34fa -- src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`,
artefacts régénérés, `cache:clear --no-debug`, 232 / 975 / 131 relu, puis `git checkout HEAD -- …`, 232 / 983 / 123 relu),
tout commité, base de dev de la stack du worktree, chaque liste contre `Garen Proving Grounds`. **Les listes qui jouent les
lieux** (`grep -l` dans `Resources/Decks/*.txt`) : `Heisho` — `Jayce Aurora Blue 1`, `Endless Jinx` ; `Kinkou Temple` —
`Shen Champion Deck` ; `Mystic Vortex` — `Renekton Draft` ; `Protective Sands` — `Renekton Nexus` ; `Risen Altar` —
`Ambessa Fox And Wolf` ; `Threshold of the Gray` — `Shen Champion Deck`, `Jayce Aurora Blue 1`, `Zed Champion Deck` ;
aucune ne joue `Dragon Roost`, `Piltovan Forge`, `Sandswept Tomb` ni `Stargazer`. Une graine est déplacée quand son nombre
de demi-tours diffère ; le lieu posé par graine est lu au snapshot 0 de chaque session (`var/bf-201.sql`, non suivi).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique, aussi après T1 seule | aucun lieu de la task ; le retrait des remises de carte du coût d'une activation (écart n°2) ne bouge rien |
| Shen Champion Deck | 8-22, 17 225, 988 | **7-23, 17 535, 981** | 5 : 6, 22, 23, 24, 29 | `Threshold of the Gray` posé aux 11 graines 5, 6, 10, 22-27, 29, 30 — toutes les graines déplacées en sont ; `Kinkou Temple` (graines 3, 4, 11, 15-19) inchangée par construction |
| Jayce Aurora Blue 1 | 22-8, 27 036, 1 304 | **23-7, 28 066, 1 326** | 2 : 6, 23 | `Threshold of the Gray` (mêmes 11 graines) ; `Heisho` posé aux 8 autres graines, aucune déplacée |
| Zed Champion Deck | 7-23, 17 038, 981 | **8-22, 17 487, 974** | 5 : 5, 6, 25, 27, 30 | `Threshold of the Gray` (mêmes 11 graines), toutes les graines déplacées en sont |
| Endless Jinx | 10-20, 20 310, 1 120 | **10-20, 20 310, 1 120** | aucune | `Heisho` posé à 11 graines : aucun objet à `[Deflect]` n'y est choisi contre Garen |
| Renekton Nexus | 2-28, 15 951, 825 | **2-28, 16 146, 825** | aucune (+195 pas) | `Protective Sands` posé à 11 graines : **13** questions « *you may pay [1] to draw 1* » posées (`rescost:decline:…:ven-162-166`), **13** déclinées par `deck_plan` — les pas de la porte, sans rien changer d'autre |
| Renekton Draft | 1-29, 14 615, 801 | **1-29, 14 615, 801** | aucune | `Mystic Vortex` posé à 8 graines : aucune carte à `[Reaction]` jouée pendant un Showdown à ce lieu |
| Ambessa Fox And Wolf | 19-11, 19 500, 950 | **20-10, 19 885, 961** | 3 : 10, 25, 30 | `Risen Altar` posé aux 11 graines 5, 6, 10, 22-27, 29, 30 — toutes les graines déplacées en sont |

**Toute graine déplacée a posé le lieu qui l'explique** (15 sur 15). **0 gel sur 240 parties retenues** (« Terminées 30/30 »
et « sans gagnant : 0 » partout, avant comme après).

<a id="scenarios-201"></a>
### Les textes qu'aucune liste ne joue — leur partie scénarisée

`VendettaBattlefieldsTest` (9 tests) : `Piltovan Forge` (le premier gear activé du tour, sous contrôle), `Sandswept Tomb`
(une cible amie ici, pas ailleurs, pas l'ennemie), `Stargazer` (depuis le Trash et pas depuis la main, le plancher) ;
`Mystic Vortex`, `Risen Altar`, `Heisho`, `Protective Sands`, `Threshold of the Gray` et `Kinkou Temple` y ont aussi la leur.
`Dragon Roost` reste refusée (écart n°5).

<a id="gardes-201"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 285 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 276 à l'entrée, +9 (`VendettaBattlefieldsTest` ; `RiftboundPlayableCardsTest` : `Stargazer` entre dans les deux listes jouables ; `VendettaRanksEightyTwoToNinetyEightTest` : `Stargazer` entre) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 285) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 129 (ADR 0128) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (consigne de la session : l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge (le dériveur lit l'index d'interactions, que l'exécutabilité ne touche pas) |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="bilan-cinq-sets"></a>
## Le bilan des cinq Sets — avant Radiance

| | entrée du plan 30 (task-194, `main` `aac92070`) | sortie du plan 30 (task-201) |
|---|---|---|
| couverture (avec effet / sans effet / refusées) | 217 / 917 / 204 | **232 / 983 / 123** |
| VEN (237 impressions) | 23 · 122 · 92 | **38 · 188 · 11** |
| UNL (288) | 49 · 225 · 14 | 49 · 225 · 14 |
| SFD (288) · OGN (353) · OGS (24) | 0 · 0 · 0 refusées | 0 · 0 · 0 refusées |
| RAD (148, Set partiel sans règlement) | 7 · 43 · 98 | 7 · 43 · 98 (non touché) |

**Les cinq Sets publiés laissent 25 impressions refusées sur 1 190 (19 noms)** : OGS, OGN et SFD à zéro ; UNL 14 (11
noms) ; VEN 11 (8 noms). Chacune garde son refus, sa raison et son coût, nommés par la task qui l'a laissée — rien n'est
écarté en silence.

| Set | Refusées | Ce qui reste, et ce qui le débloquerait |
|---|---|---|
| OGS | 0 | — |
| OGN | 0 | — |
| SFD | 0 | — |
| UNL | 14 (11 noms) | `Dancing Grenade` (l'offre au contrôleur de la cible en résolution, une task avec son schéma), `Iascylla` (un retardé appliqué qui suspend un Move), `Bone Skewer` (l'adversaire joue une carte révélée de sa main), `Jhin` ×2 (un coût alternatif au choix, avec sa remontée d'écran), `Zilean` (un Replacement optionnel au site de création d'un jeton, un compte d'usage — schéma), `Deceiver` ×3 (une défausse optionnelle qui suspend), `Death from Below` (la Might d'un objet parti, regardée en arrière), `Curtain Call` (des instances de `[Repeat]` à combiner), `Syndra, Transcendent` (le coût d'un `[Repeat]` accordé, perdu par la grammaire), `The List` (nommer en résolution, schéma), `Undying Loyalty` (la condition liée au pas `play` suivant, perdue par la grammaire) — chacun relevé par [`task-193`](task-193-le-reliquat-d-unl-3-jouer-hors-du-chemin-les-replacements-et-les-degats.md) et [`task-187` `#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert) |
| VEN | 11 (8 noms) | [`#ven-laisse-ouvert`](#ven-laisse-ouvert) — `Crumbling Sands`, `Decree of Focus`, `Mel` ×2, `Wild Claw`, `Fallen Feline`, `Shady Spectacles`, `Curator of the Sands` ×3, `Dragon Roost` |

**Les chantiers qui débloqueraient le plus, sur deux Sets** ([`#regroupements-transversaux`](#regroupements-transversaux)) :
nommer / choisir en résolution mémorisé sur l'instance (`Fallen Feline`, `Shady Spectacles`, `The List`, et `Deceiver` /
`Mirror Image` à cadrer avec eux — un schéma), puis les coûts offerts hors de la carte jouée (`Dragon Roost`, `Curtain
Call`, `Jhin`), puis les pertes de grammaire d'un fait du tour (`Crumbling Sands`, `Curator`, `Undying Loyalty`).

<a id="releve-ven-201"></a>
## Le relevé final de VEN (`main` + task-201)

**11 impressions VEN refusées (8 noms)**, par motif : `unsupported_node` 2, `unsupported_ability` 4, `unsupported_trigger` 3,
`targeting_effect` 2. Par tranche de rang : 1–50 : 2, 51–100 : 3, 101–150 : 3, 151–200 : 3.

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `empower:determiner:self` |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#le-carton-dun-lieu` réécrit au présent (un lieu
  sans contrôleur est balayé), `#le-lieu-sans-controleur`, `#un-mot-clef-porte`, `#selon-ses-cibles`,
  `#les-remises-dactivation`, `#ignorer-deflect-ici`, `#chacun-ajoute`.
- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#une-porte-gardee` ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-prix-dun-lieu-a-lecran` (l'offre sert un prix de lieu sans sa source,
  et `Sandswept Tomb` ne remise qu'au paiement). `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md`
  régénérés. Le schéma d'état ne monte pas : la table des versions de `src/Plugin/Riftbound/.agent/database.md` ne bouge pas.
