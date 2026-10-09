# Task 205 — Les faits du tour que la grammaire perd

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, plan 31. Le regroupement n°3 de la 201 : trois textes sur deux Sets lisent **un fait du tour**
(un sort joué, une capacité activée, un coût payé) et la grammaire en perd un morceau — un « *another* », un sujet à deux
natures, une condition liée en avant. Le lecteur est le même (`EventOccurredConditionShape`, le registre du tour) ; ce
sont trois tranches de CardAst qui le nourrissent, et une seule monte un schéma. Règles du plan inchangées.

## Le fait

| Carte | Set / rang | Refus | Laissé par | Ce que la grammaire perd |
|---|---|---|---|---|
| Crumbling Sands (`ven-039-166`) | VEN 39 | `unsupported_node: conditional:event_occurred:card_played` | 195 (écart n°2) | « *another* » — le sort contré ne doit pas compter |
| Curator of the Sands (`ven-145`, `ven-192`, `ven-192-star`) | VEN 145 / 192 ×2 | `unsupported_trigger: filter:none` | 200 (écart n°2) | le sujet « *a unit, gear, or activated ability with Energy cost [7] or more* » |
| Undying Loyalty (`unl-168-219`) | UNL 168 | `unsupported_node: cost_modifier:condition:unrecorded` | 191 (écart n°3) | la condition porte sur la cible d'un pas POSTÉRIEUR |

> **Crumbling Sands** — *[Reaction] / Counter a spell if an opponent has played another spell this turn.*
>
> **Curator of the Sands** — *When you play a unit, gear, or activated ability with Energy cost [7] or more, you may
> exhaust me to ready up to 2 runes.*
>
> **Undying Loyalty** — *This costs [2] less if you choose a Bird, Cat, Dog, or Poro. / Play a unit with cost no more
> than [2] and no more than [A] from your trash, ignoring its cost.*

## Les pièces

1. **Crumbling Sands** — « *another spell* » : un sort sur la Chain est **finalisé** (419.4.b), donc le sort que
   Crumbling Sands contre a bien été « joué ce tour » ; sans l'exclusion, la carte jouerait FAUSSE (elle se contrerait
   elle-même sur n'importe quel sort). CardAst : un `excludes` du fait `event_occurred:card_played` pointant **la cible
   du `counter`** (une liaison que la grammaire n'a pas aujourd'hui — la poser, pour X instruction qui désigne) ; moteur :
   le filtre d'exclusion au registre du tour (`#le-registre-du-tour`), par identité d'item.
2. **Curator of the Sands** — un sujet à deux natures : une **carte jouée** (coût imprimé, 206) ou une **capacité
   activée** (coût de base, 206.1). La grammaire doit écrire la disjonction (deux déclencheurs sous un même « *you may* »,
   ou un déclencheur à deux sujets) ; le moteur doit porter sur le fait `ability_activated` le **coût de base** de la
   capacité — un `EventFact` de plus, **un schéma d'état** (le fait est stocké dans le registre du tour du payload). Le
   seuil « *[7] or more* » lit le coût imprimé / de base, jamais le total payé (356.4 : une remise ne change pas le coût
   imprimé) — le dire dans le docblock.
3. **Undying Loyalty** — « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro* » : la remise porte sur **la
   cible d'un pas postérieur** (356.4.b : les remises se lisent à l'étape 3, APRÈS le choix de l'étape 2). CardAst : un
   nœud de condition **lié en avant** (la condition d'un `cost_modifier` pointe le pas « *play a unit … from your trash* »
   qui désigne) ; moteur : la remise lue **avec l'item** (ses cibles déjà choisies, 355.9 — la stance de `$choosesOneOf`
   de la 201, `#selon-ses-cibles`). L'origine Trash au coût ignoré existe (198 `withDesignatedOrigin()`, 202).

## Ce qui existe (fichiers)

- `EventOccurredConditionShape`, le registre du tour (`turn_history`, `ability_activated` 377.2.a, `card_played`),
  `UseRestrictionNode` à deux conditions (199) ;
- `CostModifier::$choosesOneOf` (201), `CostResolver::totalForAbility()` ; `RiftboundActivation`, `ActivationCosts` ;
- `Counter::perform()` (425), les cibles d'un item (182) ;
- `withDesignatedOrigin()` (198), `AlternatePlayCost`, « ignoring its cost » (Bone Skewer attend la même chose — 208) ;
- la table des versions d'état ; dernier schéma au lancement (la task-204 en a monté un : relever).

## Tranches

- **T1 — Crumbling Sands** : la liaison `excludes` dans la grammaire, le filtre au registre, son test (un sort contré
  qui est le SEUL sort adverse du tour : rien ; un second sort : contre).
- **T2 — Curator of the Sands** : la disjonction, l'`EventFact` de coût de base, **le schéma et son ADR**, son test
  (une activée à [7], une carte à [7], une carte à [6] remisée de [1] vers [7] payés — ne déclenche pas).
- **T3 — Undying Loyalty** : le nœud lié en avant, la remise lue avec l'item, son test (une cible Poro : [0] ; une autre :
  [2]).
- **T4 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — Curator est une Legend : les
  listes Nasus) ; Lux / Garen identique ; 0 gel.
- **T5 — la documentation**, playbooks rejoués, le relevé des restantes.

## Sortie attendue

−5 (VEN −4, UNL −1). **Un schéma d'état** (l'`EventFact` de coût de base) et son ADR. Aucun ⚖️.

## Livrée

Worktree `agent-aabc27a0bf594f293` (branche `worktree-agent-aabc27a0bf594f293`), **opus-moteur**, 2026-10-08, sur `main`
`d06e312b` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `d06e312b` avant toute chose).
**Les cinq impressions entrent : VEN refusées 9 → 5, UNL 11 → 10** ; couverture 239 / 993 / 135 → **241 / 996 / 130**
([`#couverture-205`](#couverture-205)). **Schéma d'état 1.91** et son
**[ADR 0131](../adr/0131-schema-1-91-le-cout-de-base-d-une-capacite-activee.md)** (le prochain ADR est **0132**, le prochain
schéma **1.92**) ; CardAst inchangé (2.176 : les trois tranches emploient des formes que le schéma porte déjà). Aucun ⚖️.

- **T1 — Crumbling Sands** (`9420701f`). « *another* » est une exclusion : `InEffectConditionParser` écrit `excludes`
  en `target_binding` pendant, et `SequenceEffectParser::bindTheExcludedDesignation()` le lie à la cible de
  l'instruction gardée de la même phrase (`excluded_designation_1`, littéral fixe, pour X instruction qui désigne). Le
  compilateur hisse cette désignation avant le `conditional` (`#la-designation-de-lexclu`, 355.5 — sur la Chain pour un
  `counter`, 355.9.a.2) et fait de son rang le SUJET du prédicat ; `EventOccurredThisTurn` (`#un-autre-que-le-designe`)
  écarte le fait dont l'objet est ce sujet, par instance, et lit « *an opponent has played* » comme un fait d'un siège
  adverse (`$byOpponent`, 740.1.a, 411.1). Diff CardAst : `ven-039-166` seule.
- **T2 — Curator of the Sands** (`57569093`). Le sujet à deux natures devient deux clauses d'une même Condition
  (383.2.a, `alternatives` de la 2.159) : la tête `card_played` (« *a unit or gear with Energy cost [7] or more* », coût
  IMPRIMÉ, 206), l'alternative `ability_activated` au même seuil (coût de BASE, 206.1). **Schéma 1.91** :
  `EventFact::BaseEnergyCost`, posé sur l'item par `PlayCard::activate()` depuis `RiftboundActivation::baseEnergy()`
  (l'imprimé que `withCost()` garde à côté du prix remisé, `#le-cout-de-base`) et recopié sur le fait
  `ability_activated` à la résolution (377.2.a). `RiftboundTriggerDetector` `#le-cout-de-base-dune-capacite` lit l'un ou
  l'autre selon le fait, jamais le total payé (356.4) ; un seuil en Power sur une capacité est refusé par son nom
  (`stat_of_ability:power_cost`, zéro occupant). Diff CardAst : les trois `Curator` seules.
- **T3 — Undying Loyalty** (`d13db75e`). « *if you choose a Bird, Cat, Dog, or Poro* » est écrit
  (`InEffectConditionParser::tryParseYouChooseObject()`, un `matches_filter` sur une liaison pendante) et lié EN AVANT
  à la cible du jeu depuis le Trash (`SequenceEffectParser::bindForwardChoice()`, `forward_choice_1`). La remise est
  lue avec l'item à l'étape 3, sur la désignation de ce rang (`StepDesignation`, `CostModifier::$designatedAtStep`
  `#la-cible-dun-rang`, `CostModifierShape` `#la-condition-liee-en-avant`) ; sans item l'offre chiffre au plus cher, et
  le compilateur vérifie que le rang désigne (`#le-rang-lie-en-avant`). Diff CardAst : `unl-168-219` seule ;
  `SILENT_DISCARD` `DynamicCostReductionParser::trailingClause` 2 → 1. `phpstan-baseline.neon` −2 entrées (dette remboursée :
  `bindForwardChoice()` rend une liste).
- **T4 — la mesure** ([`#cpu-205`](#cpu-205)) et **T5 — la documentation** (ce dossier, la ligne 1.91 de la table des
  versions, trois sections de `.agent/moteur/`, le [relevé des 15 restantes](#releve-205)), en un commit.

Les parties scénarisées : `TurnFactsTheGrammarLostTest` (11 tests — Crumbling Sands : le seul sort adverse du tour est
celui qu'elle contre → rien, un second → contré, un sort de son propre camp → rien ; Curator : une activée de base [7]
remisée à [5] déclenche, une activée de base [6] non, une carte imprimée [7] payée [5] déclenche, une carte imprimée [6]
payée [7] non ; Undying Loyalty : cible Poro → [0] Energy, autre cible → [2], aucune cible → [2]).

<a id="ecarts-205"></a>
### Écarts au cadrage, nommés

1. **Le numéro du cadrage pour la remise d'Undying Loyalty est faux** : « *356.4.b : les remises se lisent à l'étape 3,
   APRÈS le choix de l'étape 2* » — la 356.4.b dit la FORME d'une remise (« *cost [amount] less* ») ; l'ordre vient des
   étapes elles-mêmes, 355 (« *2. Make relevant choices* », 355.5) puis 356 (« *3. Determine Total Cost* », 356.4).
   Cité ainsi dans le code. Relus aussi : 133.8, 206, 206.1, 355.5, 355.9.a.2, 355.9.b, 355.9.c, 356.4, 359.3.e.6,
   359.3.e.14, 377.2, 377.2.a, 383.2.a, 411.1, 419.4.b, 425.1, 425.1.a, 740.1.a.
2. **Deux citations fausses rencontrées et corrigées dans le code touché** : le docblock de
   `tryParseExpensiveCardOrAbilityTrigger` citait 417.6.b.2.a (la source d'un dégât) pour « *une capacité n'est pas une
   carte* » — retirée ; les tags imprimés sont cités 133.8 (la 150.2 parle des Equipment) dans le code neuf. Les 150.2
   préexistantes ailleurs ne sont pas réécrites (`docs/rules-citations.md`).
3. **Le cadrage disait « *la liaison que la grammaire n'a pas aujourd'hui — la poser* » côté grammaire seulement** : le
   moteur a dû aussi HISSER la désignation de la branche (un pas de branche ne porte pas de cible,
   `#les-rangs-dune-branche`). La cible se choisit donc à l'étape 2 (355.5), ce qui est la règle pour un sort.
4. **Un `card_played` ennemi ne relit plus le contrôleur de l'objet** : le siège du fait dit déjà l'adversaire (411.1),
   et un sort contré est au Trash de son propriétaire. Seule `Crumbling Sands` porte cette forme au corpus (mesuré sur les
   13 artefacts `event_occurred`).
5. **Le sujet à deux natures n'a pas eu besoin d'une montée de CardAst** : la forme `alternatives` (2.159) et un sujet
   filtré par seuil (celui de `Lux, Illuminated`) existaient ; `TriggerSubject::filteredByConditions()` et le
   `matches_filter` que l'assembleur ne recopiait jamais ne servent plus à `Curator`.
6. **La base d'une capacité ne porte que l'Energy** (`base_energy_cost`) : le Power de base n'a aucun lecteur ; un seuil
   en Power sur une capacité est refusé par son nom.
7. **Le rang lié en avant est compté sur l'artefact et vérifié sur l'effet compilé**, pas lu dans les liaisons de
   l'aplatissement : `RiftboundPrintedCharacteristics` (qui lit les remises) ne compile pas. Borne nommée dans
   `#le-rang-lie-en-avant` : un pas désignant inséré AVANT le rang le décalerait sans que le garde le voie — l'unique
   occupant n'en insère aucun.
8. **La condition de Undying Loyalty lit TYPES et TAGS imprimés de la désignation**, et rien d'autre ; tout autre champ du
   filtre refuse par son nom (`condition:matches_filter:{champ}`).
9. **Aucune liste ne joue les trois cartes** (37 `Resources/Decks/*.txt`, `grep -il`, aucune liste Nasus non plus — la
   Legend `Curator` n'est la Legend d'aucune liste) : seule la référence se mesure ; `TurnFactsTheGrammarLostTest` tient lieu
   de parties scénarisées.
10. **Le relevé d'entrée publié par la 204 a été REFAIT avant la première ligne** (`#releve-entree-205`) : il retrouve les
    20, et RAD 12 · 50 · 115 depuis l'import Radiance (`c83dfecc`), au lieu des 7 · 43 · 98 de la 204.
11. **`InteractionIndex` ne lit pas les `alternatives`** (limite préexistante, celle d'`Ornn, Blacksmith`) : `Curator`
    n'y est plus listée sous `ability_activated`, seulement sous sa tête `card_played`. Aucune liste ne joue la carte ;
    la paire de référence a été rejouée avec l'index reconstruit, identique.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-205"></a>
### Le relevé d'entrée — `main` `d06e312b`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **239 / 993 / 135** (dont 4 déclencheurs inertes, 2 instructions
inertes) ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 51 · 226 · 11**, **VEN 38 · 190 · 9**, RAD 12 · 50 · 115
(Set partiel, non touché). **20 impressions refusées sur les cinq Sets publiés** — les cinq de la task sous leur nom :

| Carte | Refus d'entrée |
|---|---|
| `ven-039-166` Crumbling Sands | `unsupported_node` · `conditional:event_occurred:card_played` |
| `ven-145-166`, `ven-192-166`, `ven-192-star-166` Curator of the Sands | `unsupported_trigger` · `filter:none` |
| `unl-168-219` Undying Loyalty | `unsupported_node` · `cost_modifier:condition:unrecorded` |

Les 15 autres sont celles du [relevé de sortie](#releve-205), inchangées.

<a id="couverture-205"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`d06e312b`) | après T1 (`9420701f`) | après T2 (`57569093`) | après (`d13db75e`) |
|---|---|---|---|---|
| global (avec effet / sans effet / refusées) | 239 / 993 / 135 | 240 / 993 / 134 | 240 / 996 / 131 | **241 / 996 / 130** |
| dont déclencheur inerte · instruction inerte | 4 · 2 | 4 · 2 | 4 · 2 | 4 · 2 |
| UNL (288) | 51 · 226 · 11 | idem | idem | **52 · 226 · 10** |
| VEN (237) | 38 · 190 · 9 | 39 · 190 · 8 | 39 · 193 · 5 | **39 · 193 · 5** |
| OGS · OGN · SFD | 0 · 0 · 0 refusées | idem | idem | 0 · 0 · 0 refusées |
| RAD (177, non touché) | 12 · 50 · 115 | idem | idem | 12 · 50 · 115 |

`Crumbling Sands` et `Undying Loyalty` entrent « avec effet » (un sort), les trois `Curator` « sans effet » (une Legend :
une déclenchée).

<a id="cardast-205"></a>
### Le diff CardAst — corpus entier, liaisons canonisées

Copie des 1 367 artefacts avant toute ligne, régénération complète après chaque tranche, comparaison fichier par fichier
(`binding_N` / `cost_binding_N` canonisés) : **T1 → `ven-039-166` seule ; T2 → les trois `Curator` ; T3 → `unl-168-219`
seule** — cinq artefacts au total, aucun hors des cartes visées. `make ast-report` : identique à l'entrée (98
`UNRESOLVED_NODE`, 26 cartes à `_unparsedContext`, 134 cas sur 5 catégories) sauf `SILENT_DISCARD`
`DynamicCostReductionParser::trailingClause` **2 cartes → 1** (la clause d'Undying Loyalty est représentée).

<a id="cpu-205"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Listes qui jouent les cinq impressions (`grep -il` sur les 37 `Resources/Decks/*.txt`) : **aucune**, MainDeck ni
Sideboard, et aucune liste Nasus (`Curator` est une Legend). Seule la référence se mesure. « Avant » rejoué dans le
worktree après commit, sur `Game/`, `Service/` et `Ast/` de `d06e312b` (le fichier neuf `StepDesignation.php` retiré),
artefacts et index régénérés ; « après » sur `d13db75e`.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence, avant et après |

**0 gel sur 90 parties** (« Terminées 30/30 », « sans gagnant : 0 » aux trois passes) : « avant », « après » avec l'index
d'interactions de l'entrée, et « après » rejoué avec l'index reconstruit (écart n°11) — les trois identiques graine par
graine. Les cinq impressions, qu'aucune liste ne joue, sont tenues par `TurnFactsTheGrammarLostTest` (voir Livrée).

<a id="gardes-205"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 318 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 306 à l'entrée, +12 (`TurnFactsTheGrammarLostTest` 11, `EventFactsTest` 1) ; les refus nommés des cinq impressions retirés de quatre recensements (`VendettaRanksThirtyFourToFiftyFiveTest`, `VendettaRanksFiftyNineToEightyTest`, `VendettaRanksOneHundredThirtyFourToOneHundredFiftySixTest`, `UnleashedRemainderPlayAndDamageTest`), `SpellOwnCostTest` compte cinq entrantes |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` **−2 entrées** (T3, dette remboursée) |
| `make test-suites-check` | vert (4 318) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 132 (ADR 0131) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(`-d memory_limit=2G`) sur la base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-205"></a>
## Le relevé des 15 restantes — ce sur quoi la 206 se cadre (`main` + task-205)

**15 impressions refusées sur les cinq Sets publiés (11 noms)** : OGS, OGN, SFD à zéro ; UNL 10 (7 noms) ; VEN 5 (4 noms).
Chacune garde son refus ; le plan 31 (206 → 209) les prend par regroupement.

| Carte | Nom | Refus | Détail | Task du plan 31 |
|---|---|---|---|---|
| `unl-050-219` | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | 209 |
| `unl-086-219` | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | 209 |
| `unl-089-219` | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | 206 |
| `unl-089a-219` | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | 206 |
| `unl-139-219` | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | 208 |
| `unl-146-219` | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` | 206 |
| `unl-182-219` | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` | 206 |
| `unl-199-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-star-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `ven-040-166` | Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | 208 |
| `ven-069-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | 207 |
| `ven-069a-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | 207 |
| `ven-089-166` | Wild Claw | `targeting_effect` | `empower:determiner:self` | 207 |
| `ven-157-166` | Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | 206 |

La colonne « Task » reprend le [cadrage du plan 31](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets).

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.91** de la table des versions (« *aucune capacité activée n'a
  dit son coût de base* », ADR 0131), « La dernière est la 1.91 », `EventFact::from()` ajouté aux relectures qui lèvent.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#un-autre-que-le-designe` (Crumbling Sands).
- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#la-cible-dun-rang` (Undying Loyalty).
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#le-cout-de-base-dune-capacite` (Curator).
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
