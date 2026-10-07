# Task 201 — VEN, rangs 157 à 166 : les neuf battlefields, et la fin du Set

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
