# Task 160 — Les quatre Legends d'OGN (Nine-Tailed Fox, Unforgiven, Swift Scout, The Boss), Unlicensed Armory et Kraken Hunter

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-25 (plan 26, deuxième task)**, part au merge de la 159. Quatre Legends = douze
impressions (trois chacune) pour quatre textes ; Unlicensed Armory partage le refus de The Boss et
Kraken Hunter est le reste nommé des 151 et 156. Règles du plan 24 inchangées ; numéros relus dans
le texte, à confirmer au `grep`.

## Le fait — RELEVÉ (main `14439c8d`, OGN 32)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Nine-Tailed Fox (×3) | 255 | `trigger_subject_unknown` | `filtered/unrecorded` | aucune |
| Unforgiven (×3) | 259 | `unsupported_node` | `choice:mode:1:unsupported_effect:move:from:base` | aucune |
| Swift Scout (×3) | 263 | `targeting_effect` | `place_in_zone:filter:tags` | Teemo Turbo Tempo |
| The Boss (×3) | 269 | `unsupported_ability` | `would_instead:die:optional` | aucune |
| Unlicensed Armory | 023 | `unsupported_ability` | `would_instead:die:optional` | Endless Jinx |
| Kraken Hunter | 150 | `unsupported_ability` | `additional_cost:optional:spend_buff:cost_modifier` | aucune |

## 1. Nine-Tailed Fox — « *When an enemy unit attacks a battlefield you control* » (383.4.e.1, 464.2.c.1, 464.2.c.3, 190.1)

Un Attack Trigger dont le sujet est filtré par **le contrôle du battlefield attaqué** : ennemi du
contrôleur de la Legend, et le battlefield contesté est contrôlé par ce joueur (190.1, contrôle
établi par la présence). Le détecteur ne sait pas enregistrer ce filtre (« unrecorded ») : la
grammaire écrit le lieu, le détecteur le lit au moment où l'unité gagne la désignation Attacker
(464.2.c.3). L'effet « -1 Might this turn, to a minimum of 1 » est écrit (Siphon Power, 157).

## 2. Unforgiven — « *Move a friendly unit to or from its base* » (144.4.a, 144.4.b, 420.1, 446.1)

Deux modes en un : vers la base (144.4.b, écrit) ou **depuis** la base vers un battlefield (144.4.a).
Le refus dit que le mode « from base » n'a pas de destination : c'est un `move` dont la destination
est **choisie** parmi les battlefields (la 157 a `atLocationOfStep`, la 155 la destination dérivée
de Zenith Blade — ici elle est libre). Un seul choix de siège : l'unité ; la direction découle de sa
position (355.16 : une unité en base ne peut aller qu'à un battlefield, et réciproquement — donc pas
un mode à demander, une **branche déterminée par l'état**, comme Solari Chief en 157).

## 3. Swift Scout — un Teemo depuis la Champion Zone OU le Board, et un coût de hide alternatif (108.3.d, 133.8.a, 421.2.a, 811)

Deux capacités. L'activée : « *Put a Teemo unit you own into your hand from your Champion Zone or
the board* » — un `place_in_zone` vers la main dont la population unit **deux zones** (108.3.d : la
Champion Zone est publique et jouable ; le Board) filtrée par tag (133.8.a) et par propriétaire
(« you own », pas « you control »). La passive : « *You may pay [1] to hide a card with [Hidden]
instead of [C]* » — un **coût alternatif** du Hide (421.2.a : le mot-clef fait payer un coût ; ici
un autre coût est permis). `HideCostShape` existe : vérifier s'il porte déjà l'alternative ; sinon
c'est une `GrantedPermission` de coût, la forme de Guerilla Warfare (161). Dans Teemo Turbo Tempo.

## 4. The Boss et Unlicensed Armory — « *would die … you may pay … recall it instead* » (369.1, 370.1.b, 371.2, 371.2.a, 372, 455)

Un remplacement **optionnel** de la mort : « *you may pay [C] and exhaust me to spend its buff and
recall it exhausted instead* » (The Boss, condition : unité buffée que vous contrôlez) et « *The next
time it dies this turn, you may pay [Fury] to recall it exhausted instead* » (Armory, posé par une
activée sur une unité choisie — une retardée de remplacement, 390). `DeathReplacementShape` écrit
les remplacements **obligatoires** ; l'optionnel demande au contrôleur **au moment de l'événement**
(371.2.a), avec un coût dans l'instruction — c'est un **arrêt** de résolution (la pile de
continuations, moteur 03), et si deux remplacements s'appliquent le contrôleur de l'objet ordonne
(372). 455 : le recall n'est pas un Move. The Boss porte aussi « *When you conquer, ready me* »
(écrit). **⚖️ n°1** — l'arrêt : **A**, une nouvelle `SuspensionStage` « replacement_choice » posée
par le point unique `ZoneTransfer` de la 155 avant que la mort ne s'exécute, schéma + ADR ; B,
décider sans demander (refusé : ce serait dire oui à la place du joueur). A.

## 5. Kraken Hunter — « *spend any number of buffs as an additional cost. Reduce my cost by [Body] for each* » (356.2.b, 356.4.f, 355.13, 702.2.b)

La forme de Commander Ledros (156 : `ActivationKill::$anyNumber`, une remise multipliée au site
unique du Total Cost) avec `spend_buff` à la place de `kill` — la 151 a écrit `spend_buff` en coût de
carte. Ce qui bloque est la **grammaire** : « for each buff you spend » est lu « for each friendly »
(158, écart n°3 ; la 158 a relié « for each buff spent » d'Albus — la forme au présent reste). Une
ligne de grammaire, puis la forme existante. `[Accelerate]` et `[Assault]` écrits.

## Ce qui existe (fichiers)

- `RiftboundTriggerDetector.php`, `Ast/Grammar/TriggerVerbMap.php`, `Game/Combat/*` (désignation
  Attacker, 464.2.c) ;
- `RiftboundMoveAction.php`, `MoveZoneShape.php`, `Game/Effect/ConditionalInstruction.php`
  (`$subjectIsSource`, la branche par état de la 157) ;
- `PlacementShape.php`, `RiftboundCardLocator.php`, `HideCostShape.php`, `Game/Layers/GrantedPermission.php` ;
- `DeathReplacementShape.php`, `ReplacementBodyShape.php`, `DelayedAbilityShape.php`,
  `Game/Zone/ZoneTransfer` (155), `Game/Effect/SuspensionStage`, `CostGatedInstruction` ;
- `AdditionalCostShape.php`, `Game/Play/ActivationKill.php` (`$anyNumber`), `#le-total-cost`,
  `Ast/Grammar/*` (« for each … spend »).

## Tranches

- **T1** — Kraken Hunter (n°5), Unforgiven (n°2), Nine-Tailed Fox (n°1).
- **T2** — Swift Scout (n°3).
- **T3** — The Boss / Unlicensed Armory (n°4, ⚖️ n°1 en A : schéma + ADR, numéros lus sur `main`).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen (référence lue sur `main` au
  lancement : la 159 l'aura déplacée), `Teemo Turbo Tempo` / `Endless Jinx` (Swift Scout, Armory),
  30 parties, 0 gel, le compte de remplacements proposés / acceptés (l'aveu décline : le dire) ;
  les Legends sans liste : tests de moteur, et un plateau pré-monté pour Unforgiven (geste joueur) ;
  `make db-e2e`, `make js-e2e`, indices.

## Sortie attendue

−6 textes OGN (14 impressions) : OGN 23 → 9 ; un schéma (le remplacement optionnel).

## Livrée

Worktree `agent-task-160`, commits `Task-160 T1` → `T5`, **opus-moteur**, 2026-09-25 → 2026-09-29 (la T3
interrompue par un redémarrage de la machine, reprise sur place).

- **T1** — `Kraken Hunter` : « *for each buff you spend* » lié à la liaison du coût par la grammaire,
  `ActivationSpendBuff::$anyNumber`, une clef `additional_spend_buff:{rang}` par buff sur l'item et la
  remise multipliée au site unique du Total Cost (356.4.f, 355.13, 702.2.b — la forme de Commander Ledros).
  `Unforgiven` : `ToOrFromBaseShape` fond les deux modes, `EffectStep::$movesToOrFromBase` — à sa Base la
  question de la 449.1 bornée aux Battlefields, ailleurs la Base sans question (144.4.a, 144.4.b, 420.1).
  `Nine-Tailed Fox` : CardAst **2.165** `controlled_battlefield`, le contrôle du Battlefield comparé au
  contrôleur de la source au moment de la désignation Attacker (190.2.b, 464.2.c.3, 740.1.a).
- **T2** — `Swift Scout` : `TargetZone::ChampionZone` (108.3.e), l'union « *or the board* »
  (`TargetRequirement::$alsoOnBoard`, 107.1.d), « *you own* » (`TargetRequirement::$ownedByChooser`, 127.1),
  un tag imprimé sur une cible lu (`targetTags()`, 133.8.a). Le coût de Hide alternatif était déjà écrit
  (`HideCostShape`). Un play depuis la Champion Zone garde son refus (`PlayEffectShape`).
- **T3** — `The Boss` / `Unlicensed Armory`, ⚖️ n°1 en **A** : `DeathReplacement::$optionalCost` et
  `DelayedInstruction::$replacementCost` (`ReplacementCost`, lu par `ReplacementBodyShape::readOptional()`),
  `Kill::isReplaced()` lève `ReplacementChoiceRequired` quand la décision manque ; le pas est ABANDONNÉ,
  la question posée (`Boardgame::replacementChoices()`), et le MÊME pas REJOUÉ une fois la décision
  retenue (`ReplacementChoices` `#rejouer-le-pas`) — le geste d'un humain par le chemin de `POST /action`.
  `RiftboundReplacementChoice` : `replace:accept` / `replace:decline`, les taps de la 444.2.c pendant
  l'attente, une question sans « oui » possible ne se pose pas. Le siège CPU répond par sa
  `OptionalCostPolicy` (le vrai coût pour sujet). Décliner laisse l'entrée retardée en place (371.2.b).
  Schéma **1.67**, [ADR 0098](../adr/0098-schema-1-67-le-remplacement-optionnel-et-les-buffs-depenses-pour-payer.md).
- **T4** — la mesure, ci-dessous. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Numéros de règle corrigés** (relus au `grep` sur `main`) : pour Nine-Tailed Fox, **190.1** (« *Control
   is established … through the course of play* ») est précisé en **190.2.b** (un Battlefield est contrôlé
   par un joueur ou par personne) et **740.1.a** (le contrôleur de la source) ; **383.4.e.1** et
   **464.2.c.1** restent justes mais la lecture se fait à la **464.2.c.3**. Pour Swift Scout, **108.3.d**
   (« *can be played from here* ») n'est pas ce qui se lit — une cible dans la Champion Zone est publique,
   **108.3.e** ; « *you own* » est **127.1** ; **421.2.a** et **811** ne demandaient rien (le coût
   alternatif était écrit). Pour The Boss, **374** (le contrôleur du Replacement est celui de la source)
   s'ajoute : c'est lui qui décide, pas le contrôleur de l'objet. **369.1, 370.1.b, 371.2, 371.2.a, 372,
   455, 356.2.b, 356.4.f, 355.13, 702.2.b, 144.4.a, 144.4.b, 420.1** sont justes.
2. **Le schéma est 1.67 et non 1.68** : la T1 avait monté 1.67 pour les buffs de Kraken Hunter, et la T3
   y ajoute `replacementChoices` au lieu de monter une seconde fois — **un seul schéma pour la task**, comme
   le cadrage l'annonçait (« *un schéma (le remplacement optionnel)* »), aucun payload 1.67 partiel n'ayant
   été servi par `main`. Un seul ADR (0098) pour les deux clefs.
3. **La `SuspensionStage` du ⚖️ n'est pas une valeur de plus de l'enum** : la mort ne suspend aucune
   résolution, elle suspend le PAS, donc la question vit sur le plateau (`replacementChoices`) et le pas se
   REJOUE au lieu de reprendre — l'arrêt demandé par A, avec la question au contrôleur et jamais un « oui »
   à sa place ; le mécanisme de reprise diffère de la lettre du ⚖️ (ADR 0098).
4. **372 n'est pas écrit** : deux Replacements sur la même mort ne sont pas ordonnés par le contrôleur de
   l'objet — le premier trouvé (imprimés, puis retardés) est le seul offert. Une unité buffée sous `The Boss`
   ET sous l'entrée d'`Unlicensed Armory` ne se voit offrir que `The Boss`, et le décliner ne lui offre pas
   l'Armory. Aucune liste montable ne porte les deux.
5. **`Altar of Blood` change de nom de refus** : `would_instead:die:optional` →
   `would_instead:die:optional:payer:controller_of_binding` — « *its controller may pay* » fait payer le
   contrôleur de l'objet et non celui du Replacement (374), et la carte ne l'écrit pas. Trois autres
   descendent d'une couche (T2) : `Bubble Bot` et `Danger Zone` (`filter:tags` → `filter:no_type`), `Angle
   Shot` (`choose:filter:tags` → `choose:filter:controllerRef`).
6. **Pas de plateau pré-monté pour Unforgiven** : aucune des 37 listes ne porte Yasuo ni `Unforgiven`, et un
   scénario e2e se monte sur une liste importée — en ajouter une pour lui déplacerait le corpus des decks
   hors du périmètre. Le geste joueur est tenu par les tests de moteur de la T1
   (`KrakenHunterUnforgivenAndNineTailedFoxTest`) ; celui de The Boss par `GameSessionOptionalReplacementTest`
   (la question, l'acceptation après un tap, le déclin, le siège CPU, la source épuisée).
7. **`Endless Jinx` n'a pas de mesure « avant »** : la paire n'avait jamais été mesurée sur `main`, et la
   rejouer sur `main` depuis ce worktree demandait des artefacts CardAst d'avant la T1. Sa mesure est une
   première référence, pas un écart.

## Mesures

<a id="couverture-160"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `9df4f3e4`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 160 / 677 / 343 | **160 / 691 / 329** |
| refusées OGN / OGS / SFD / UNL / VEN | 23 / 0 / 98 / 119 / 103 | **9 / 0 / 98 / 119 / 103** |

| Carte | avant | après |
|---|---|---|
| `Kraken Hunter` (ogn-150-298) | `additional_cost:optional:spend_buff:cost_modifier` | **entre** (T1) |
| `Unforgiven` ×3 (ogn-259, ogn-305, ogn-305-star) | `choice:mode:1:unsupported_effect:move:from:base` | **entrent** (T1) |
| `Nine-Tailed Fox` ×3 (ogn-255, ogn-303, ogn-303-star) | `filtered/unrecorded` | **entrent** (T1) |
| `Swift Scout` ×3 (ogn-263, ogn-307, ogn-307-star) | `place_in_zone:filter:tags` | **entrent** (T2) |
| `The Boss` ×3 (ogn-269, ogn-310, ogn-310-star) | `would_instead:die:optional` | **entrent** (T3) |
| `Unlicensed Armory` (ogn-023-298) | `would_instead:die:optional` | **entre** (T3) |
| `Altar of Blood` (unl-206-219) | `would_instead:die:optional` | `would_instead:die:optional:payer:controller_of_binding` |
| `Bubble Bot` (sfd-062-221), `Danger Zone` (sfd-182-221) | `…:filter:tags` | `…:filter:no_type` |
| `Angle Shot` (sfd-011-221) | `choose:filter:tags` | `choose:filter:controllerRef` |

**−6 textes OGN (14 impressions) : OGN 23 → 9**, la sortie attendue, et aucune autre carte n'entre ni ne
sort. Les quatorze entrent au second compte (« sans effet » : Legends, une activée de Gear, une unité).
`make ast-report` identique à `main` (7 diagnostics non résolus, tous `effect_text` ; 15 cas de lacune).

<a id="cpu-160"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : la référence publiée par la task-159 sur son code final, celui de `main`.

| Paire | avant (score / pas / gels) | après (score / pas / gels) |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16 / 21 111 / 0 | **14-16 / 21 111 / 0** |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 7-23 / 18 068 / 0 | **8-22 / 19 377 / 0** |
| `Endless Jinx` / `Garen Proving Grounds` | jamais mesurée | **11-19 / 20 373 / 0** |

**Lux/Garen ne bouge pas d'un pas** : aucune des six cartes n'est dans ces listes — l'écart est nul, et il
est nommé. **Teemo/Voilbear bouge par `Swift Scout`** : **185** activations sur 30 parties (toutes), +1
victoire, +1 309 pas. **`Unlicensed Armory`** est activée **108** fois dans **15** parties d'`Endless Jinx`.

<a id="remplacements-160"></a>
### Les Replacements optionnels proposés et acceptés

| | Endless Jinx / Garen |
|---|---|
| questions posées (`session_decisions.rule = 371.2.a`) | **27**, dans 10 parties |
| acceptées | **0** |
| déclinées | **27**, toutes `decided_by = declines_optional_costs` |

**L'aveu décline, et c'est le mécanisme et non la décision** (ADR 0065) : le seul `OptionalCostPolicy`
écrit est `declines_optional_costs`, donc aucun siège CPU ne paie [Fury] pour rappeler. Une mort dont le
coût ne pouvait pas être payé ne pose aucune question et n'est pas journalisée (`#une-offre-doit-etre-vraie`) :
elle n'est pas comptée ici. **0 gel sur 90 parties.**

<a id="e2e-160"></a>
### Les plateaux pré-montés — `make db-e2e`, `make js-e2e`

Les huit scénarios se montent (aucun ne bouge), `make js-e2e` rend **68 passed**. Aucun scénario nouveau :
aucune liste ne porte `Unforgiven` (Livrée, écart n°6).

<a id="batteries-160-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 826 tests, OK** (3 notices PHPUnit préexistantes) — 3 806 sur `main` ; `make test-suites-check` vert |
| `make stan`, `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make db-e2e` puis `make js-e2e` | **68 passed** |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#un-pas-rejoue` (neuve) ; la phrase « *les deux familles restent dehors* » réécrite au présent ;
- `…/05-destinations-modes-et-retrait.md` — `#vers-ou-depuis-la-base` (neuve) ;
- `…/06-sieges-cpu-et-offre.md` — `#le-remplacement-optionnel-cpu` (neuve) ;
- `…/07-etat-dentree-replacement-retardees.md` — `#le-replacement-optionnel` réécrite au présent (le refus mesuré par la task-124 remplacé par la question), `Unlicensed Armory` quatrième occupant du Replacement retardé ;
- `…/10-ciblage.md` — `#champion-zone-ou-board` (neuve) ;
- `…/14-couts-additionnels.md` — `#des-buffs-depenses-pour-payer` (neuve) ; `Kraken Hunter` retiré des deux listes « *reste refusé* » ;
- `…/17-sujet-des-declenchements.md` — `#un-battlefield-que-vous-controlez` (neuve) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.67** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#un-remplacement-optionnel-au-navigateur` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
