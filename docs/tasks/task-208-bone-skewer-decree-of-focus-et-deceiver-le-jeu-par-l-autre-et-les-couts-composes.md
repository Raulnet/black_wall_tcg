# Task 208 — Bone Skewer, Decree of Focus et Deceiver : le jeu par l'autre siège, et les coûts composés en résolution

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 22 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, plan 31. Ce qui reste hors regroupement et ne monte **aucun schéma** : trois textes, cinq
impressions sur deux Sets. Chacun est « une tranche de grammaire et une de moteur », nommé ainsi par la task qui l'a
laissé. Règles du plan inchangées.

## Le fait

| Carte | Set / rang | Refus | Laissé par |
|---|---|---|---|
| Bone Skewer (`unl-139-219`) | UNL 139 | `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 193 (écart n°3) |
| Decree of Focus (`ven-040-166`) | VEN 40 | `targeting_effect: choose:unrecorded_restriction` | 195 (écart n°3) |
| Deceiver ×3 (`unl-199`, `unl-235`, `unl-235-star`) | UNL 199 / 235 | `unsupported_node: optional:discard:suspends` | 192 (écart n°4) |

> **Bone Skewer** — *[Hidden] / Choose a battlefield. An opponent reveals their hand. You may choose a unit from it.
> They play that unit to that battlefield, ignoring any and all costs. When they do, [Stun] it.*
>
> **Decree of Focus** — *[Reaction] / Choose a friendly unit that's in combat with an enemy Fury unit or that's being
> chosen by an enemy Fury spell. Give it +4 [M] this turn.*
>
> **Deceiver** — *When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there.
> It becomes a copy of another unit there. Give it [Temporary].*

## Les pièces

1. **Bone Skewer** — grammaire : le **rôle** « *an opponent* » puis « *they* » (le siège désigné, la stance de « their
   trash » de la 199), « *When they do* » en **déclencheur lié** (390.5 — un déclencheur posé par l'effet sur l'événement
   qu'il provoque) ; moteur : **le jeu par l'AUTRE siège** vers une Location désignée, « *ignoring any and all costs* »
   (411.1, 419.3) — `PlayCard` pour un siège qui n'est pas le contrôleur de l'item, origine la main révélée
   (`RevealFromHand` existe : le relire), Location forcée (355.2.b, la stance de Dragon Roost — 206 : si la task-206 est
   passée, réutiliser ; sinon l'écrire ici et la task-206 la reprend), puis `[Stun]` sur l'unité jouée (le binding).
2. **Decree of Focus** — grammaire : une **disjonction de deux relations** sur la cible (« *in combat with an enemy Fury
   unit* » OU « *being chosen by an enemy Fury spell* ») ; moteur : deux prédicats de cible — en combat avec une unité
   adverse dont le domaine est Fury (459, 164.1 — le combat appaire attaquants et défenseurs à un lieu : « *in combat
   with* » = au même combat ouvert, camp opposé), et choisie par un item de Chain adverse dont la carte est Fury (355.9,
   les cibles d'un item — 182). Un `TargetRequirement` à disjonction, pour X relations.
3. **Deceiver** — trois chantiers nommés par la 192 : (a) la grammaire du **coût optionnel composé** en résolution
   (« *you may discard 1 and exhaust me* », 383.3.a.3 — un seul « you may » pour deux composantes) ; (b) la **défausse**
   comme composante de `ResolutionCost` (117, 160 : il porte Energy / Power / Exhaust / Buff ; ajouter Discard, avec sa
   désignation — la carte à défausser est un choix) ; (c) la **source de copie** « *another unit there* » (une unité à
   la Location du conquer/hold, autre que le jeton — une désignation ; si la task-204 est passée, c'est sa mémoire qui porte
   le choix, sinon une cible ordinaire au pas de la copie), puis `CopyOf` (181) et `[Temporary]`. « *there* » = le lieu
   du conquer / hold (383.4.c), que la grammaire écrivait `self` — corriger.

## Ce qui existe (fichiers)

- `RevealFromHand` / `RevealFromDeck` (189), `PlayCard`, `withDesignatedOrigin()` (198), « ignoring its cost » (Undying
  Loyalty — 205) ; `Stun` ; le déclencheur lié (390.5) ;
- `TargetRequirement` (`$atSourceLocation` 201, `$lacksTags` 199, `in a showdown` 200), le Combat (459-466), les cibles
  d'un item (182), les domaines (164.1) ;
- `ResolutionCost` (117, 160), `CostGatedInstruction` (`$mandatory` 198, `$guard` 201), `Discard` (422) ;
- `CreateToken`, `CopyOf` (181), `[Temporary]`, le Conquer / Hold (383.4.c) ;
- `UnleashedRemainderPlayAndDamageTest` (193) — retirer les noms qui entrent.

## Tranches

- **T1 — Bone Skewer** : le rôle et le déclencheur lié, le jeu par l'autre siège, son test (deux unités en main
  adverse ; l'une jouée à la Location choisie, stunnée).
- **T2 — Decree of Focus** : la disjonction, les deux prédicats, son test (un cas par branche, un cas où aucune ne tient).
- **T3 — Deceiver** : le coût composé, la défausse en `ResolutionCost`, la source de copie, son test (conquer, discard +
  exhaust, le jeton copie, `[Temporary]` le tue au tour suivant).
- **T4 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — Deceiver est une Legend :
  les listes LeBlanc) ; Lux / Garen identique ; 0 gel.
- **T5 — la documentation**, playbooks rejoués, le relevé des restantes.

## Sortie attendue

−5 (UNL −4, VEN −1). Aucun schéma attendu. Aucun ⚖️.

## Livrée

Worktree `agent-a5c86e00b054a84ea` (branche `worktree-agent-a5c86e00b054a84ea`), **opus-moteur**, 2026-10-09, sur `main`
`e196b8a1` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `e196b8a1` avant toute chose).
**Les cinq impressions entrent : UNL refusées 6 → 2, VEN 1 → 0** ; couverture 243 / 1002 / 122 → **245 / 1005 / 117**
([`#couverture-208`](#couverture-208)). **CardAst 2.178** et son
**[ADR 0135](../adr/0135-cardast-2-178-le-declencheur-lie-et-la-disjonction-de-relations.md)** — le cadrage n'attendait
aucun schéma (écart n°1) ; **aucun schéma d'état** (1.93 inchangé). Le prochain ADR est **0136**, le prochain schéma d'état
**1.94**, le prochain CardAst **2.179**. Aucun ⚖️.

- **T1 — Bone Skewer** (`e86b1a57`). « *An opponent reveals their hand* » : un RÔLE et non une désignation, l'adversaire
  en Duel (`EffectStep::$byOpponent` `#ladversaire-accomplit`, `RiftboundEffectCompiler` `#la-main-de-ladversaire`) ;
  « *You may choose a unit from it* » se lit « *up to one* » (355.12, 355.13, `#you-may-choose`) — une cible du lanceur
  dans la main d'en face ; « *They play that unit to that battlefield, ignoring any and all costs* » : le PROPRIÉTAIRE la
  joue depuis sa main (`#joue-par-ladversaire`, `LimitedPlay` `#qui-joue`), vers le Battlefield DÉSIGNÉ
  (`LimitedPlayDestination::DesignatedBattlefield` `#le-battlefield-designe`, `LimitedPlay::$locationOfStep`), rendu valide
  et imposé à l'étape 2 même sans contrôle (`PlayCard` `#la-location-imposee`, 355.2.b), sans rien payer (356.1.b) ni rien
  décider (ADR 0065) ; « *When they do, [Stun] it* » est une déclenchée ENGENDRÉE par ce jeu (390.5) : CardAst 2.178
  l'écrit en `delayed_ability` liée (`linkedTo`), le compilateur la pose derrière le `play` (`#quand-ils-le-font`), et
  l'exécuteur ne la crée que si le rang a joué sa carte (`ReflexiveTriggerInstruction::$playedAtStep`
  `#quand-ils-le-font`) — un item Pending dont l'objet est la carte jouée (390.5.a).
- **T2 — Decree of Focus** (`802fdff8`). CardAst 2.178 : `SelectorFilterNode.anyOfFilters` (une disjonction), `inCombatWith`
  et `chosenBy` (deux relations), écrits par `SequenceEffectParser::relationDisjunction()` à la place de l'aveu
  `unrecordedRestriction`. Moteur : `TargetRelation` / `TargetRelationKind` (`Game/Play`), lues en
  `TargetRequirement::$anyOfRelations` (`#une-des-relations`) par `TargetRelationShape` (`#une-disjonction-de-relations`)
  et tenues par `RiftboundTargetView` (`#une-relation-tient`) — en Combat contre une unité de l'autre désignation au même
  Battlefield (459, 464.2.c.3, 462), ou désignée par un sort de la Chain (355.6, 355.15). Pour N relations.
- **T3 — Deceiver** (`5d3f6e71`, `7cb8f88d`). « *you may discard 1 and exhaust me to …* » est UN `cost_gated` au coût
  composé (CardAst 2.178 : `SequenceEffectParser` ne coupe plus la phrase à « *and* », `CostClauseParser` lit « *discard
  N and <coût>* »), et le « *you may* » de TÊTE en fait le coût de BASE de la déclenchée (383.3.a, 383.3.b — écart n°2) :
  le oui épuise la Legend, la défausse de la 422.1.a suit (`RiftboundEffectCompiler` `#you-may-discard`, `headedByAPaidMay`
  porte les phrases suivantes) ; « *there* » est le Battlefield du fait (383.4.c / 383.4.d — `ActionEffectParser` laisse le
  pronom à son antécédent, `CreatedToken::$atTheEventBattlefield` `#la-ou-le-fait-a-eu-lieu`) ; « *a copy of another unit
  there* » est une désignation de l'item posée avant la copie (`#la-source-est-une-designation`, `atEventLocations` lu sur
  `event_param: battlefield`, `RiftboundTargetChoice::eventLocations()`), « *another* » relatif au jeton ; `CopyOf` (181)
  et `[Temporary]` suivent.
- **T4 — la mesure** ([`#cpu-208`](#cpu-208)) et **T5 — la documentation** (ce dossier, `moteur/19` `#joue-par-ladversaire`,
  `moteur/03` `#quand-ils-le-font`, `moteur/10` `#une-des-relations`, `moteur/04` `#you-may-discard-and`, `moteur/05`
  `#la-ou-le-fait-a-eu-lieu`, `plateau.md` `#le-jeu-par-lautre-siege-a-lecran`, le [relevé des 2 restantes](#releve-208)),
  en un commit.

Les parties scénarisées : `BoneSkewerDecreeAndDeceiverTest` (6 — Bone Skewer compilé ; deux unités en main adverse, celle
que le lanceur choisit jouée par son propriétaire au Battlefield désigné qu'il ne contrôle pas, sans payer, puis stunnée
par l'item de la déclenchée liée, relu tel quel en 1.93, l'autre restée en main ; rien de choisi, rien de joué ni de posé ;
Decree of Focus — chaque relation seule, les deux, aucune (une unité ennemie qui n'est pas Fury, un sort Calm, un sort
Fury AMI) ; Deceiver — la tenue, la source de copie désignée parmi les deux unités du Battlefield tenu, le oui qui épuise
la Legend, la défausse, le jeton prêt au Battlefield, copie de l'unité désignée, `[Temporary]`, mort au début de la
Beginning Phase suivante ; une main vide : « payer » n'est pas offert).

<a id="ecarts-208"></a>
### Écarts au cadrage, nommés

1. **Un numéro de CardAst, alors que le cadrage n'attendait « aucun schéma »** : aucun schéma d'ÉTAT ne monte (1.93
   inchangé), mais la grammaire de deux cartes ne pouvait pas s'écrire sans champ — une relation entre la candidate et un
   autre objet, et leur disjonction (`anyOfFilters`, `inCombatWith`, `chosenBy`) — et l'artefact de trois autres change de
   forme. **CardAst 2.178 et l'ADR 0135**, un seul numéro pour la task.
2. **Deux numéros du cadrage sont relus autrement.** « *383.3.a.3 — un seul « you may » pour deux composantes* » : le
   « *you may* » de `Deceiver` est la TÊTE de l'effet, donc la 383.3.a (décidé à la finalisation) et la 383.3.b (le coût
   qui le suit est le coût de BASE) — et non la 383.3.a.3, qui décide en résolution un « *you may* » d'une partie
   ultérieure ; il n'y a donc pas de défausse dans un `ResolutionCost` mais une défausse de coût de base, la forme de
   `#you-may-discard` (task-158) étendue à un coût composé. « *390.5 — un déclencheur posé par l'effet sur l'événement
   qu'il provoque* » : exact, et l'item créé prend la forme de la 388.1 (la branche d'un sort, `#un-reflexe-pose-par-un-sort`)
   — le jeu se faisant pendant la résolution, la fenêtre de la 390.5.a ne lui survit pas. « *459* » est le titre de la
   section Combat : l'appariement est la 464.2.c.3 (les désignations) et la 462 (deux camps). « *182* » est un numéro de
   TASK (les cibles d'un item). Relus : 164.1, 191.1, 199.1, 355.2.a, 355.2.b, 355.5, 355.6, 355.7, 355.9, 355.9.b, 355.10,
   355.12, 355.13, 355.15, 356.1.b, 356.7, 383.3, 383.3.a, 383.3.a.1, 383.3.a.2, 383.3.a.3, 383.3.b, 383.3.b.1, 383.4.c,
   383.4.d, 383.4.d.2.b, 387, 388, 390.5, 390.5.a–c, 411.1, 419.3, 422, 422.3, 424.3.a, 439.2, 460, 461, 462, 464.2.c,
   477.1.b, 485, 740.1.a, 811.1.d, 816.
3. **« *An opponent* » est lu sur le RÔLE, la stance de la 199** (`#le-role-plutot-que-le-rang`) : en Duel (485) un seul
   siège en face ; aucune désignation n'est posée — un Mode à plus de deux sièges demanderait de choisir l'adversaire.
   « *they* » est réécrit en `owner_of_binding` de la carte désignée, la forme que `PlayEffectShape::byOwner()` lisait déjà.
4. **« *You may choose* » est lu « *up to one* » (355.12, 355.13, `#you-may-choose`)** : générique, borné aux séquences
   dont chaque pas suivant nomme la liaison de la désignation, et lu APRÈS l'échange de `Tideturner` ; le diff carte par
   carte ne bouge que `Bone Skewer` (vérifié par trace sur le corpus entier).
5. **La note `played:N` est posée aussi pour un PERMANENT joué par un effet** (`PlayCard` `#note-le-jeu`, jusque-là pour un
   sort seulement) : la clef existe depuis la task-168, aucun schéma ne monte ; le snapshot d'une résolution qui joue un
   permanent la porte désormais.
6. **811.1.d.3 n'est pas relue pour `Bone Skewer` caché** : la carte jouée l'est par l'ADVERSAIRE (« *causes YOU to play*
   » ne s'applique pas), et la 811.1.d.2 borne déjà « *Choose a battlefield* » au Battlefield caché ; la borne de
   `PlayCard::hiddenBound()` rend la même case.
7. **La source de copie de `Deceiver` est une cible de l'item, choisie à la finalisation** (355.5, 355.12), et non une
   question de résolution ni la mémoire de la task-204 : « *another* » ne peut viser que le jeton, qui n'existe pas encore ;
   l'exclusion est retirée plutôt que lue contre un rang sans objet. Une unité désignée partie du Battlefield fait ignorer la
   copie (359.3.e.6) : le jeton reste une Reflection sans caractéristiques copiées, `[Temporary]` compris.
8. **Deux témoins de test changent de carte** : le sort non exécutable de `GameSessionPlaySpellTest` (`#elle-a-change-208`)
   et la carte refusée de `RiftboundPlayableCardsTest` deviennent `Hunker Down` (rad-034-167, 1 Energy, `[Reaction]`) —
   plus aucun sort des cinq Sets publiés n'est refusé, et Radiance n'est travaillée qu'après son règlement.
9. **Un artefact de Radiance change, sans changer de verdict** : `Rally for War` (rad-007-167) écrivait « *play a token
   THERE* » `self` comme `Deceiver` ; la phrase est laissée à son antécédent (`location_of_binding`), la carte garde son
   refus (`choose:filter:no_type`). RAD reste 12 · 50 · 115.
10. **`Deceiver` ×3 est « exécutable sans effet »** dans la couverture : une Legend dont la seule capacité est une déclenchée
    (la stance de `Mel` à la task-207) ; elle joue (42 copies dans les 30 parties de `Leblanc Tempo Primer`).
11. **Le commit T3 laissait un recensement rouge** (`RiftboundPlayableCardsTest`, les « *you may* » refusés : `Deceiver` ×3
    sortait de `optional:discard:suspends`) : corrigé au commit suivant (`7cb8f88d`), avant la mesure.
12. **Le relevé d'entrée a été REFAIT avant la première ligne** ([`#releve-entree-208`](#releve-entree-208)) : il retrouve
    les 7 et RAD 12 · 50 · 115.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-208"></a>
### Le relevé d'entrée — `main` `e196b8a1`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **243 / 1002 / 122** (dont 4 déclencheurs inertes, 2 instructions
inertes) ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 53 · 229 · 6**, **VEN 40 · 196 · 1**, RAD 12 · 50 · 115
(Set partiel, non touché). **7 impressions refusées sur les cinq Sets publiés** — les cinq de la task sous leur nom :

| Carte | Refus d'entrée |
|---|---|
| `unl-139-219` Bone Skewer | `unsupported_field` · `reveal.from:hand:owner:chosen_opponent` |
| `unl-199-219`, `unl-235-219`, `unl-235-star-219` Deceiver | `unsupported_node` · `optional:discard:suspends` |
| `ven-040-166` Decree of Focus | `targeting_effect` · `choose:unrecorded_restriction` |

Les 2 autres sont celles du [relevé de sortie](#releve-208) : `unl-050-219` Iascylla, `unl-086-219` Zilean.

<a id="couverture-208"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`e196b8a1`) | T1 (`e86b1a57`) | T2 (`802fdff8`) | après (`7cb8f88d`) |
|---|---|---|---|---|
| global (avec effet / sans effet / refusées) | 243 / 1002 / 122 | 244 / 1002 / 121 | 245 / 1002 / 120 | **245 / 1005 / 117** |
| UNL (288) | 53 · 229 · 6 | 54 · 229 · 5 | 54 · 229 · 5 | **54 · 232 · 2** |
| VEN (237) | 40 · 196 · 1 | 40 · 196 · 1 | **41 · 196 · 0** | 41 · 196 · 0 |
| OGS · OGN · SFD | 0 · 0 · 0 refusées | = | = | = |
| RAD (177, non touché) | 12 · 50 · 115 | = | = | 12 · 50 · 115 |

Diff carte par carte (`var/set-coverage.json`, verdict, effet, refus, détail) : **cinq impressions bougent et aucune
autre** — `Bone Skewer` et `Decree of Focus` → « avec effet », `Deceiver` ×3 → « sans effet » (écart n°10).

<a id="cardast-208"></a>
### Le diff CardAst — corpus entier, liaisons canonisées (`schemaVersion` et l'empreinte du texte écartés)

| Tranche | Artefacts changés |
|---|---|
| T1 | `unl-139-219` (« *When they do* » en `delayed_ability` liée) |
| T2 | `ven-040-166` (`anyOfFilters`) |
| T3 | `unl-199-219`, `unl-235-219`, `unl-235-star-219` (le coût composé, « *there* », « *another* ») et `rad-007-167` (écart n°9) |

`make ast-report` : 1 367 artefacts écrits, 0 carte abandonnée, 98 diagnostics `UNRESOLVED_NODE` (tous Radiance) ; les
rejets volontaires passent de cinq sites à **quatre** — `SequenceEffectParser::chooseObjectQualifier` n'avait plus que
`Decree of Focus`.

<a id="cpu-208"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Listes qui jouent les cartes (`grep -il` sur les 37 `Resources/Decks/*.txt`) : `Bone Skewer` au MainDeck de `Baron Do Mf
Things` (×2) et de `Teemo Turbo Tempo` (×1) ; `Deceiver` est la Legend de `Leblanc Tempo Primer` (« *LeBlanc, Deceiver* ») ;
`Decree of Focus` au **Sideboard** d'`Ornn Fire Below The Mountain` (×2). Mesurées : la référence et ces quatre listes,
contre `Garen Proving Grounds`. « Avant » rejoué dans le worktree après le commit `7cb8f88d`, sur `Game/`, `Service/`,
`Ast/` et `Resources/Schema/` de `e196b8a1` (artefacts et index régénérés), « après » sur `7cb8f88d`. Base de dev (`make db`).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique à la référence |
| Baron Do Mf Things | 29-1, 22 342, 974 | **24-6, 21 591, 968** | **14** : 1, 2, 7, 11, 12, 13, 14, 17, 19, 23, 24, 25, 28, 30 — chacune résout `Bone Skewer` (ci-dessous) |
| Teemo Turbo Tempo | 1-29, 19 129, 1 143 | **1-29, 18 986, 1 127** | **3** : 10 (26 → 20), 16 (25 → 23), 23 (23 → 19) — chacune résout `Bone Skewer` |
| Leblanc Tempo Primer | 5-25, 18 878, 1 199 | **5-25, 19 103, 1 199** | aucune — série identique ; +225 pas, +5 choix de cible (`Deceiver`, ci-dessous) |
| Ornn Fire Below The Mountain | 11-19, 21 549, 1 039 | **11-19, 21 549, 1 039** | aucune — `Decree of Focus` est au Sideboard |

**Chaque graine déplacée s'explique par `Bone Skewer`**, rejouée seule (`--seed=N`) : les 14 de `Baron` et les 3 de `Teemo`
résolvent la déclenchée liée et son Stun (`reflexive:` ≥ 1, `stun` ≥ 1), une graine non déplacée (`Teemo` 1, `Baron` 3) n'en
résout aucune ; `Baron` 4 en résout une sans changer de longueur. La carte n'était pas jouable avant (refusée) ; le siège
CPU la joue désormais, et le texte fait jouer à l'ADVERSAIRE une unité gratuite sur un Battlefield — `Baron` perd cinq
parties (29-1 → 24-6). Les tables d'effets le disent : `Baron` `reveal` 31 → 57, `stun` 0 → 18, `play` 205 → 216 ;
`Teemo` `reveal` 8 → 25, `stun` 0 → 6, `play` 36 → 46. **`Deceiver` déclenche sans rien changer** : à chaque conquête ou
tenue la source de copie est désignée (5 désignations de plus quand deux unités ou plus sont au Battlefield), puis le siège
CPU décline le « *you may* » — son défaut décline tout coût de base optionnel (`declines_optional_costs`,
`RiftboundSeatPolicyResolver`) —, la capacité est retirée (383.3.a.2) ; les tables d'effets sont identiques
(`become_copy_of` 42 avant comme après : `Mirror Image`). Le oui est tenu par la partie scénarisée.

**0 gel sur 300 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passe, avant et après).

<a id="gardes-208"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 352 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 346 à l'entrée, +6 (`BoneSkewerDecreeAndDeceiverTest`) ; recensements tenus (`RiftboundPlayableCardsTest` : les « *you may* » refusés, 9 → 6, et le témoin `#elle-a-change-208` ; `GameSessionPlaySpellTest` ; `RiftboundEffectCompilerTest` : la main d'en face révélée par un autre que son propriétaire ; `VendettaRanksThirtyFourToFiftyFiveTest`, `UnleashedRanksFiftyThreeToEightyTwoTest`, `UnleashedRanksHundredEighteenToHundredFortyTwoTest`, `UnleashedRemainderPlayAndDamageTest`, `UnleashedRemainderChosenPlacesTest` : les cinq impressions entrent) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 352) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 136 (ADR 0135) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="…" --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-208"></a>
## Le relevé des 2 restantes — ce sur quoi la task-209 se cadre (`main` + task-208)

**2 impressions refusées sur les cinq Sets publiés (2 noms)** : OGS, OGN, SFD, VEN à zéro ; UNL 2. Chacune garde son refus ;
la task-209 les prend.

| Carte | Nom | Refus | Détail | Ce qui manque | Task du plan 31 |
|---|---|---|---|---|---|
| `unl-050-219` | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | une capacité retardée (390.2) qui s'arrête pour son « *you may* » (383.3.a.3) : l'arrêt est clefé par l'instance d'un item, qu'une retardée n'a pas (392) ; « *this battlefield* » noté à l'inscription (390.5.c) | 209 |
| `unl-086-219` | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | un Replacement OPTIONNEL « *once each turn* » (371.1, 371.2.b) au site de création d'un jeton, dont le refus n'use pas la limite | 209 |

La colonne « Task » reprend le [cadrage du plan 31](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets).

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#joue-par-ladversaire`.
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#quand-ils-le-font`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#une-des-relations`.
- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#you-may-discard-and`.
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#la-ou-le-fait-a-eu-lieu`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-jeu-par-lautre-siege-a-lecran` (remontée consignée, zéro ligne de JS).
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
