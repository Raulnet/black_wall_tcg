# Task 168 — SFD, rangs 129 à 154 : de Temptation à Guards!

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 19 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-29 (plan 27, cinquième task)**, part au merge de la 167. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Attendus **déjà écrits** : le jeu d'un sort depuis la trash (161, Kai'Sa), la
lecture de la valeur d'un mot-clef (164, Lucian), les remises comptées (164 / 165).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Temptation | 129 | `unsupported_effect` | `move:to:battlefield:chosen` | — |
| Ancient Warmonger | 131 | `unsupported_ability` | `static:target:self` | Teemo Turbo Tempo |
| Beast Below | 132 | `unsupported_effect` | `return:to:hand:owner:foreign_binding` | — |
| Harpoon Squad | 137 | `unsupported_trigger` | `direction:from:location:battlefield` | — |
| Fizz, Trickster | 140 | `unsupported_effect` | `optional:play:spell` | Endless Jinx, Kennen Draft, Kennen Miracle, Zed Lex 1, Zed Look At The Moves |
| Irelia, Graceful (×2) | 141 | `unsupported_ability` | `static:cost_modifier:reduction:choice` | — |
| Sivir, Mercenary (×2) | 143 | `unsupported_ability` | `static:condition:resource_spent:power` | — |
| Switcheroo | 145 | `unsupported_effect` | `swap_values` | Endless Riches Jinx, Kennen Miracle, Teemo Turbo Tempo, Zed Look At The Moves |
| Ezreal, Prodigy (×2) | 149 | `unsupported_ability` | `static:cost_modifier:appliesTo:optional_additional_costs_paid` | — |
| Guards! | 154 | `targeting_effect` | `ready:determiner:self` | Azir Emperor Of The Sands |

Dix textes, treize impressions. **C'est la tranche la plus jouée du Set** : Fizz est dans cinq
listes, Switcheroo dans quatre.

## 1. Temptation — « *Move an enemy unit to a location where there's a unit with the same controller* » (420.1, 449.1, 447.2, 198.1, 355.10.b)

Une cible (l'unité ennemie) et une **destination** restreinte par une relation : un lieu —
battlefield **ou base** (198.1) — où se trouve déjà une unité du même contrôleur que la cible. La
destination est une restriction de Move (449.1, 355.10.b), choisie par le lanceur. Un lieu où la
cible est déjà ne compte pas (un Move change de lieu, 446.1). `[Repeat] [2]` écrit.

## 2. Ancient Warmonger — « *I have [Assault] equal to the number of enemy units here* » (807.1.b, 807.2, 364.2, 477.2.a, 740.1.b)

Un mot-clef **à valeur dérivée** : l'Assault Value est un compte (unités ennemies au lieu de la
source), recalculé à chaque lecture — c'est une passive (364.2), donc **pas** mémorisée (477.3.b ne
vaut que pour une source non passive). La réciproque de Lucian (164) : là on lisait une valeur, ici
on l'écrit. `static:target:self` est refusé depuis la 56 (« portée `self` des passives non
rouverte ») : c'est cette task qui la rouvre, pour une passive qui s'accorde un mot-clef à
elle-même. `[Accelerate]` écrit.

## 3. Beast Below — « *When you play me, return another friendly unit and an enemy unit to their owners' hands* » (383.4.a, 355.9.b, 183, 186.1)

Deux cibles, chacune renvoyée à la main de **son** propriétaire (`foreign_binding` : le renvoi
d'un objet qu'on ne possède pas). Un jeton renvoyé cesse d'exister (186.1). « another » exclut la
source. Les deux renvois sont simultanés (370.1.a.2 : un seul Game Action).

## 4. Harpoon Squad — « *When I move from a battlefield, give me +2 [M] this turn* » (446.1, 447.1, 456.1)

Un déclencheur sur l'**Origine** d'un Move (447.1) : quitter un battlefield, vers la Base ou vers
un autre battlefield. Un Recall ne déclenche pas (456.1). L'émetteur `moved` existe et porte la
destination ; il lui faut l'origine (`direction: from`).

## 5. Fizz, Trickster — « *When you play me, you may play a spell from your trash with Energy cost no more than [3], ignoring its Energy cost. Recycle that spell after you play it* » (419.3, 356.1.b.2, 206, 390.3.a)

La forme de Kai'Sa (161) avec une borne **fixe** : attendue écrite. 390.3.a : « then recycle it »
est une Delayed Replacement — si le sort quittait la Chain après finalisation, il est recyclé au
lieu d'aller à la trash. **Constater d'abord** : si la 161 a fait entrer Fizz, le dossier le dit et
passe ; sinon n'écrire que la différence.

## 6. Irelia, Graceful — « *Your spells that choose me cost [1] or [A] less* » (356.4.a, 356.4.b, 356.4.d, 355.6)

Une remise **au choix du joueur** entre deux composants (1 Énergie ou 1 Power universelle), sur
les sorts amis qui **ciblent** la source (« choose » = cibler, 383.4.b.3). Le Total Cost se calcule
à l'étape 3, après les choix de l'étape 2 : les cibles sont connues. La remise « or » est un choix
de plus dans le calcul du coût — le `PaymentSolver` doit proposer les deux options.

## 7. Sivir, Mercenary — « *If you've spent at least [A][A] this turn, I have +2 [M] and [Ganking]* » (364.3.a, 166, 167, 357.1, 810)

Une passive conditionnée par la **Power dépensée ce tour** — deux au moins, de n'importe quel
domaine. Le registre du tour compte des événements ; la dépense de Power n'y est pas. Elle s'y
inscrit au paiement (357.1), par montant. Le Rune Pool se vide (167) mais le **dépensé** reste un
fait du tour. `[Accelerate]` écrit.

## 8. Switcheroo — « *Swap the Might of two units at the same battlefield this turn* » (433, 433.1.a, 433.1.b, 433.1.c, 477.3)

433 donne la mécanique exacte : la différence des deux Might, un Increase sur la plus basse, un
Decrease sur la plus haute, tous deux de la durée de l'effet. Ce sont deux `modifier` mémorisés
(477.3.b) — **aucun schéma** : `ActiveEffect::$amount` porte déjà un montant. Deux cibles
`colocated` à un battlefield, de n'importe quel camp. `[Hidden]`, `[Action]` écrits.

## 9. Ezreal, Prodigy — « *Optional additional costs you pay cost [1] or [A] less* » (356.4.c, 356.4.c.1, 356.4.f, 356.4.f.1)

L'exemple de la 356.4.c : une remise **de composant**, appliquée au coût additionnel optionnel dès
qu'il est ajouté, avant toute remise du total (356.4.d). Elle vaut pour **tous** les coûts
additionnels optionnels payés par le joueur — Accelerate, Repeat, ceux écrits sur les cartes. Le
« or » est celui d'Irelia (n°6). « When you play me, discard 1, then draw 2 » : à vérifier écrit.

## 10. Guards! — « *Play a 2 [M] Sand Soldier unit token. You may pay [Y] to ready it* » (187.3, 439.2.c, 204.3.b, 415, 355.10.d)

Un jeton créé par le sort, puis un coût dans l'instruction (204.3.b, payé à la résolution) pour le
**préparer**. « it » désigne le jeton que cette résolution vient de créer : ni une cible ni la
source (`determiner:self`, le refus, est une mauvaise lecture). `CreatedToken` porte le jeton ;
`ready` doit savoir le prendre comme liaison. `[Hidden]` écrit.

## Ce qui existe (fichiers)

- `MoveZoneShape.php`, `RiftboundLocationChoice.php`, `PlayDestinations.php` ;
- `Game/Layers/MightKeyword.php`, `PassiveGrant.php`, `ConditionalPassiveShape.php`, `DerivedAmountShape.php` ;
- le handler `return`, `TargetRequirement.php`, `TargetExclusion.php` ;
- `RiftboundTriggerDetector.php`, `TriggerListener.php`, `EmittedEvent` (l'origine d'un Move) ;
- `OptionalPlayShape.php`, `LimitedPlay.php` (161) ;
- `CostModifierShape.php`, `CostResolver.php`, `PaymentSolver.php`, `PaymentOption.php` ;
- `TurnLedger`, `TurnHistoryConditionShape.php`, `RunePoolPayment.php` ;
- `ModifierInstruction.php`, `ModifierOperation.php` ;
- `CreatedToken.php`, `RiftboundResolutionCost.php`, `CostGatedInstruction.php`.

## Tranches

- **T1** — Fizz (n°5, constat), Switcheroo (n°8), Guards! (n°10), Beast Below (n°3).
- **T2** — Temptation (n°1), Harpoon Squad (n°4), Ancient Warmonger (n°2), Sivir (n°7).
- **T3** — les remises « or » : Irelia (n°6), Ezreal (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; **cinq paires** parce que la tranche est
  jouée : Lux/Garen identique attendu, `Teemo Turbo Tempo` / `Voilbear Dragon Storm` (Warmonger,
  Switcheroo), `Endless Jinx` / `Garen` (Fizz), une paire `Zed` et une paire `Kennen` au choix ; 30
  parties, 0 gel ; chaque référence déplacée est **expliquée par la carte** qui la déplace ; `make
  db-e2e`, `make js-e2e-full` si un plateau bouge, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (13 impressions). Un schéma possible (la Power dépensée au registre du tour, si
`TurnLedger` est stocké — il ne l'est pas aujourd'hui, il est absent de la projection).

## Livrée

Worktree `agent-task-168`, commits `Task-168 T1` → `T5`, **opus-moteur**, 2026-10-01. **Les dix textes entrent (treize
impressions)**, et trois impressions d'autres Sets entrent en avance par les mêmes formes : SFD refusées 52 → **39**,
couverture 175 / 739 / 266 → **179 / 751 / 250** ([`#couverture-168`](#couverture-168)). Schéma d'état **1.72**
([ADR 0106](../adr/0106-schema-1-72-le-power-depense-ce-tour.md)).

- **T1 — Fizz, Switcheroo, Guards!, Beast Below.** `Fizz, Trickster` : « *Recycle that spell after you play it* » est le
  recyclage lié de `Kai'Sa` (161) sous la condition que le rang ait JOUÉ sa carte (`LimitedPlayWasMade`, le jeu noté
  sur l'item qui résout — `PlayCard` `#note-le-jeu`, `RiftboundEffectCompiler` `#apres-lavoir-joue`, 390.3.a,
  359.3.e.14.a). `Switcheroo` : deux désignations à un rang bornées à une Location, puis un Increase sur la plus basse et
  un Decrease sur la plus haute de la différence arrêtée (`ModifierInstruction::$swapsTheTwo`, `#echanger`, 433.1.b),
  aucun schéma. `Guards!` : la liaison d'un `create_token` cité entre dans la table et l'instance créée est notée sur une
  clef de travail de l'item (`#le-token-cite`, 359.3.e.14). `Beast Below` : la grammaire donne à la seconde moitié de
  « *X and Y to their owners' hands* » sa propre liaison (056.2) ; `Star-Crossed` (UNL) entre par la même grammaire.
- **T2 — Temptation, Harpoon Squad, Ancient Warmonger, Sivir.** `Temptation` : la question de la 449.1 bornée aux
  Locations où une autre unité du même contrôleur se trouve, Base comprise (`#la-ou-sont-les-siens`, 198.1).
  `Harpoon Squad` : « *When I move from a battlefield* » lit l'Origine que `move_completed` porte
  (`#depuis-un-battlefield`, 447.1). `Ancient Warmonger` : le X d'`[Assault]` est un compte, recompté à chaque lecture
  (`#un-x-compte`, 807.1.b) ; `Repair Specialist` (VEN) entre par la même forme. `Sivir, Mercenary` ×2 : le Power
  dépensé ce tour est tenu par le joueur (`Player` `#le-power-depense`, schéma 1.72, 444.1).
- **T3 — les remises « [1] or [A] ».** `Irelia, Graceful` ×2 (`CostModifier` `#qui-me-choisit`, 383.4.b.3, 356.4.d) et
  `Ezreal, Prodigy` ×3 (`CostResolver` `#les-couts-optionnels`, 356.4.c, 356.4.f.1) : le choix d'une Energy ou d'un
  Power est celui du payeur, fait en payant (`CardCost` `#un-ou-l-autre-en-moins`) — `PaymentSolver` offre la réunion
  des répartitions, `PlayCard` fixe avant la 358.2 celle que le pool couvre.
- **T4 — la mesure** ([`#couverture-168`](#couverture-168), [`#cpu-168`](#cpu-168), [`#gardes-168`](#gardes-168)).
- **T5 — la documentation.** Schéma 1.72 et ADR 0106 ; aucune montée du CardAst (2.167) : un `amount` de
  `grant_keyword` était déjà un `ValueNode`, et les liaisons sont des chaînes.

### Écarts au cadrage, nommés

1. **Numéros** : tous relus au `grep -nE "^NNN\."`. `Beast Below` citait la **183**, qui dit le propriétaire d'un
   TOKEN ; « *to their owners' hands* » est la **056 / 056.2** (une carte va dans la zone de son propriétaire). Les
   autres numéros du cadrage portent ce qu'il leur fait dire.
2. **Deux défauts de grammaire, trouvés et corrigés** : la seconde moitié de « *X and Y to their owners' hands* »
   recopiait la liaison de la première (l'unité ennemie serait partie dans la main de l'ami) ; « *[Assault] equal to the
   number of …* » était jeté sans trace ni `_unparsedContext`, le mot-clef lu à X = 1 (807.1.b.3). 4 artefacts
   changent (`sfd-131-221`, `sfd-132-221`, `unl-128-219`, `ven-076-166`), `make ast-report` identique.
3. **Fizz — « *after you play it* » est une condition, pas une fenêtre** : la frame parquée de l'ADR 0070 attend la
   sortie du sort, qui va au Trash (359.3.d) puis en est recyclé — le même état final que la 390.3.a, comme pour
   `Kai'Sa`. L'écart avec `Kai'Sa` est que rien n'est recyclé quand rien n'a été joué (359.3.e.14.a) ; le « *Then recycle
   it* » de `Kai'Sa` garde sa lecture de la 161.
4. **Temptation — la grammaire écrit `battlefield` pour « *a location* »** : le moteur lit la Location de la 198.1, Base
   comprise, sur la seule forme reconnue (`holdsAFellowOf()`) ; la grammaire n'est pas touchée.
5. **Sivir — le compteur vit sur le JOUEUR et non dans le registre du tour** que le cadrage nommait : le seul geste qui
   retire du Power (`Player::spendPowerFor()`) n'a pas le plateau. Il se vide au même endroit que le registre (ADR 0106).
6. **Irelia — l'offre d'une carte en main ne remise pas** : rien n'est encore désigné (356.4.d), donc un sort payable
   SEULEMENT avec la remise n'est pas offert depuis la main ; une fois l'item Pending, le prix la porte. Moins que la
   carte, jamais plus.
7. **« [1] or [A] » — l'Energy d'abord quand le pool couvre les deux répartitions** (`CardCost::settledBy()`), la stance
   de `RunePoolPayment` `#un-choix-non-offert` : le siège a choisi en tapant ses runes. Une remise de Power tombe sur le
   `[C]` avant le `[A]` (la part colorée domine). Deux `Ezreal` sur une composante à deux ressources : la première se
   choisit, la seconde retire de l'Energy tant qu'il en reste — exact pour `[Accelerate]`, moins que la carte au-delà.
8. **Écran** : le reste-à-payer affiche le coût AVANT une remise au choix ; consigné
   (`plateau.md#le-reste-a-payer-dune-remise-au-choix`), zéro ligne de JS. Les autres questions de la tranche (la Location
   de `Temptation`, les deux désignations de `Switcheroo`, le « *you may pay* » de `Guards!`) sont servies sous des formes
   existantes.
9. **Entrées en avance** : `Star-Crossed` (UNL), `Repair Specialist` (VEN) et `Ezreal, Prodigy` `ven-sp5-006` (VEN).
10. **Les listes du cadrage** : `Ancient Warmonger` est au SIDEBOARD de `Teemo Turbo Tempo`, `Switcheroo` à celui
    d'`Endless Riches Jinx` et de `Zed Look At The Moves`. Les paires `Zed` et `Kennen` mesurées sont `Zed Look At The
    Moves` (`Fizz` ×3) et `Kennen Miracle Yt` (`Fizz` ×2, `Switcheroo` ×1). Le CPU `deck_plan` décline tout « *you
    may* » : le jeu depuis le Trash de `Fizz` n'est jamais pris en mesure, et son recyclage n'arrive donc jamais.

## Mesures

<a id="releve-168"></a>
### Le relevé d'entrée — `main` `354af25b`, avant toute ligne de code

Couverture 175 / 739 / 266 ; refusées OGN 0 / OGS 0 / SFD 52 / UNL 117 / VEN 97. Les dix textes sous le refus que le
lancement nommait (`Fizz, Trickster` sous `delayed:scope:none`). 4 004 tests PHP, schéma 1.71.

<a id="couverture-168"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `354af25b`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 175 / 739 / 266 | **179 / 751 / 250** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 36 · 199 · 52 | **39 · 209 · 39** |
| UNL | 25 · 146 · 117 | **26 · 146 · 116** |
| VEN | 21 · 110 · 97 | **21 · 112 · 95** |

Comparaison carte à carte des deux `var/set-coverage.json` — **16 cartes changent, toutes entrent** :

| Set | Cartes |
|---|---|
| SFD (13 impressions, les dix textes) | `Temptation`, `Ancient Warmonger`, `Beast Below`, `Harpoon Squad`, `Fizz, Trickster`, `Irelia, Graceful` ×2, `Sivir, Mercenary` ×2, `Switcheroo`, `Ezreal, Prodigy` ×2, `Guards!` |
| UNL (en avance) | `Star-Crossed` |
| VEN (en avance) | `Repair Specialist`, `Ezreal, Prodigy` (`ven-sp5-006`) |

Aucune carte ne change de nom de refus ni ne descend d'une couche. **CardAst** : 4 artefacts sur 1 180 changent
(`sfd-131-221`, `sfd-132-221`, `unl-128-219`, `ven-076-166`), `make ast-report` identique avant/après.

<a id="cpu-168"></a>
### Les cinq paires CPU — `riftbound:game:measure --no-debug`, `deck_plan`, 30 parties, graines 1..30

Le « avant » est **rejoué** sur le code de `main` `354af25b` dans ce worktree (artefacts régénérés). Les jeux se comptent
dans `session_decisions` (`play:` acceptés, siège 0).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task après (fois / parties) |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique | aucune |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 4-26 / 19 780 / 0 | **4-26 / 19 742 / 0** | `Switcheroo` 30 / 23 |
| `Endless Jinx` / `Garen Proving Grounds` | 10-20 / 20 763 / 0 | **10-20 / 19 840 / 0** | `Fizz` 54 / 29 |
| `Zed Look At The Moves` / `Garen Proving Grounds` | 4-26 / 15 284 / 0 | **6-24 / 16 651 / 0** | `Fizz` 38 / 22 |
| `Kennen Miracle Yt` / `Garen Proving Grounds` | 2-28 / 15 665 / 0 | **1-29 / 15 759 / 0** | `Fizz` 19 / 15, `Switcheroo` 13 / 13 |

**Chaque déplacement a sa carte**, graine par graine (vainqueur après > avant) :

- **Lux/Garen** ne joue aucune carte que la task ouvre : identique à l'unité près.
- **Teemo/Voilbear** : même score ; deux graines s'échangent (9 : Voilbear → Teemo, 11 : Teemo → Voilbear), toutes deux
  avec `Switcheroo` joué (deux fois chacune) — 30 échanges posés (`modifier:might:swap:this_turn` ×30).
- **Endless Jinx/Garen** : même score ; six graines changent de vainqueur (5, 7, 15, 23, 26, 28), toutes avec `Fizz`
  joué. Le « *you may play a spell from your trash* » est DÉCLINÉ à chaque fois par `deck_plan` (`rescost:decline`,
  `declines_optional_costs`) : rien n'est joué depuis le Trash, rien n'est recyclé (`limited_play_was_made` faux ×41) ;
  ce qui bouge est une unité 3 [M] de plus au Board.
- **Zed Look At The Moves/Garen** : 4-26 → 6-24 ; les graines 1 et 10 passent à Zed, `Fizz` joué dans les deux.
- **Kennen Miracle Yt/Garen** : 2-28 → 1-29 ; les graines 2 et 10 passent à Garen (`Fizz` joué), la 29 passe à Kennen
  sans qu'aucune carte de la task ne soit jouée — `Fizz` et `Switcheroo` y sont OFFERTS trois fois et déclinés, et un
  ensemble d'alternatives qui change déplace la décision.

**0 gel sur 300 parties** (30/30 terminées partout). **La référence Lux/Garen du plan reste 12-18 / 21 614.**
`Teemo Turbo Tempo`/Voilbear devient 4-26 / 19 742, `Endless Jinx`/Garen 10-20 / 19 840.

<a id="gardes-168"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 015 tests, OK** (3 notices PHPUnit préexistantes) — 4 004 à l'entrée, +11 : `SpiritforgedRanksOneTwentyNineToOneFiftyFourTest` (13 tests), deux lignes de refus retirées (`Fizz`, `Sivir` ×2), `Guards!` sorti de « *the three that stay out* » |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make js-check` / `make js-test` | verts (287 tests) ; aucun JS touché |
| `make ast-report` | identique : 4 artefacts changent |
| `make test-suites-check` | vert (4 015 = somme des suites) |
| `make db-e2e` + `make js-e2e` | **98 passed** (13,5 min) |
| `make js-e2e-full` | **99 passed** (27,3 min), `@long` compris — aucun plateau pré-monté ne bouge, aucun scénario re-dérivé |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; 0 ancre cassée ; index des ADR régénéré (ADR 0106) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

Rejouer la mesure : `riftbound:game:measure --no-debug --deck1=… --deck2=… --runs=30` sur la base de dev (`make db`,
puis `cache:clear --no-debug`), `docker compose exec -T php php var/set-coverage.php` (la couverture par Set).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#apres-lavoir-joue` (neuve) ;
- `…/moteur/05-destinations-modes-et-retrait.md` — `#la-ou-sont-les-siens`, `#leurs-proprietaires` (neuves) ;
- `…/moteur/12-montants-derives.md` — `#echanger`, `#un-x-compte` (neuves) ;
- `…/moteur/03-fenetres-continuations-et-regards.md` — `#le-token-cite` (neuve) ;
- `…/moteur/16-grain-du-refus-et-declenchements.md` — `#depuis-un-battlefield` (neuve) ;
- `…/moteur/11-conditions-de-plateau.md` — `#le-power-du-tour` (neuve) ;
- `…/moteur/15-rune-pool-et-total-cost.md` — `#un-ou-l-autre-en-moins`, `#qui-me-choisit`, `#les-couts-optionnels` (neuves) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-reste-a-payer-dune-remise-au-choix` (neuve, consignée, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.72** de la table des versions ([ADR 0106](../adr/0106-schema-1-72-le-power-depense-ce-tour.md)) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
