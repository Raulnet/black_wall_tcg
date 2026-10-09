# Task 154 — Sabotage, Dragon's Rage, Udyr, Warwick, Dazzling Aurora, Miss Fortune, Stealthy Pursuer / Back-Alley Bar, Acceptable Losses / Cull the Weak

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 15 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-24 (plan 25, première task)**, la suite d'OGN par rang de pile après la 151
([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : les rangs `ogn-156` à
`ogn-179`, avec les sœurs de mécanique tirées à elles (`ogn-258`, `ogn-277`, `ogn-209`). Part **au merge
de la 153**. Règles du plan 24 inchangées : une paire CPU qui joue une entrante, une offre qui dépend
d'un choix se chiffre au pire cas, ADR 0065 tenu, tout schéma monte AVEC son ADR, `make db-e2e` +
`make js-e2e` dans la batterie, couverture PAR SET dans `## Mesures`, les remontées au design se
consignent. **Les numéros de règle ci-dessous se relisent au `grep` au lancement** : le cadrage les a
trouvés par mot-clef, l'agent les confirme dans le texte.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `91f97800`, 2026-09-24 : 132/622/426, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Sabotage | 156 | `targeting_effect` | `choose:unrecorded_restriction` |
| Dragon's Rage | 258 | `targeting_effect` | `choose:unrecorded_restriction` |
| Udyr, Wildman | 157 | `unsupported_node` | `choice:restriction:unrecorded` |
| Warwick, Hunter | 159 | `targeting_effect` | `kill:filter:namedConditions:has_been_dealt_damage_this_turn` |
| Dazzling Aurora | 160 | `unsupported_node` | `repeat:times:until` |
| Miss Fortune, Captain (×2 impressions) | 162 | `targeting_effect` | `optional:ready:filter:no_type` |
| Stealthy Pursuer / Back-Alley Bar | 177 / 277 | `unsupported_trigger` | `direction:from` |
| Acceptable Losses / Cull the Weak | 179 / 209 | `unsupported_field` | `kill.source` |

## 1. Sabotage et Dragon's Rage — une restriction RELATIVE à un choix précédent (355, 424, 416, 420)

*Sabotage* : « *Choose an opponent. They reveal their hand. Choose a non-unit card from it, and recycle
that card.* » — la révélation d'une main est écrite (task-97, un regard) ; ce qui manque est le second
`choose` dont la population est **la main révélée** (« *from it* ») filtrée par type. *Dragon's Rage* :
« *Move an enemy unit. Then choose another enemy unit at its destination. They deal damage equal to
their Mights to each other.* » — le second choix est borné par **la destination du premier** (« *at its
destination* »), et « *another* » exclut le premier. Dans les deux cas la grammaire n'a pas enregistré la
restriction (`unrecorded`), donc le compilateur ne peut pas la vérifier : c'est d'abord une ligne de
grammaire (la restriction devient un champ du `choose`, `#le-nieme-objet-filtre` de la 150 en est la
forme la plus proche), puis une `TargetRequirement` dont le périmètre se calcule **au rang** à partir
d'un objet déjà choisi (la 132 sait poser N questions à un rang). « *They deal damage … to each other* »
est deux `deal` simultanés de montant dérivé (`DerivedAmount`, la 150), pas un combat.

## 2. Udyr — « *one you've not chosen this turn* » : des modes à MÉMOIRE de tour (387.1.b, 383.3.e.1)

Quatre modes, et la restriction est sur l'**historique** : un mode déjà choisi ce tour par cette carte
n'est plus offert. `TurnLedger` (1.35) porte déjà des faits du tour ; ce qu'il faut est un fait
« mode K de la capacité X choisi ce tour », consommé par `OptionChoiceShape` pour retirer le mode de
l'offre (pas le refuser : 355.16, un choix qui rendrait le geste illégal n'est pas proposé). Le coût
`Spend my buff` est écrit (151, `spend_buff` en coût). **⚖️ n°1** — où vit la mémoire : **A**, une entrée
de `TurnLedger` clefée (carte, index de mode), expirée au Cleanup de fin de tour, **sans schéma** si le
ledger est déjà porté par le snapshot ; B, un compteur sur `CardInstance` (schéma). A recommandée.

## 3. Warwick — « *damaged* » est un état lu, jamais stocké (142.3, 428)

« *kill all damaged enemy units here* » : « damaged » = a des dégâts marqués (142.3). Le filtre
`has_been_dealt_damage_this_turn` que la grammaire a posé est **faux** : il lit un fait du tour là où la
carte lit un état de l'objet. Le nommer et le corriger à la grammaire (`namedConditions: is_damaged`),
puis un prédicat de `MatchesFilterShape` sur `CardInstance::$damage > 0`. « *I enter ready* » est écrit
(état d'entrée, moteur 07).

## 4. Dazzling Aurora — révéler JUSQU'À (431.1.c, 424, 419, 356.1.b.1, 416)

« *reveal cards from the top of your Main Deck until you reveal a unit. Play it, ignoring its cost, and
recycle the rest.* » Un `repeat` borné par un **prédicat** et non par un nombre : révéler une à une
jusqu'au premier `unit`, borne dure = le deck (431.1.c : au-delà du deck, on s'arrête). Le lot révélé
est un `PoolSelection` (150), le `play … ignoring its cost` est écrit (`LimitedPlay`, 356.1.b.1), le
reste se recycle. Déclenché « *at the end of your turn* » (phase, écrit). Aucun choix du joueur : un pas
de moteur.

## 5. Miss Fortune — « *ready something else that's exhausted* » : une cible SANS type (415, 355.9.a)

La population est « tout objet exhausted autre que moi » : unités, gear, runes, legend — 355.9.a énumère
ce qui peut être cible. `TargetRequirement` exige aujourd'hui un type ; il lui faut un « tout objet du
plateau » avec le prédicat `exhausted` et l'exclusion de la source. Le déclencheur « *the first time I
move each turn* » est une occurrence ordinale sur un fait du tour (383.3.e.1) — `ordinal_occurrence`
existe pour les déclenchées (`PhaseTriggerParser`, `AstAssembler`), à brancher sur `moved`.
`[Accelerate]` (805) et `[Ganking]` (810) sont écrits.

## 6. Stealthy Pursuer et Back-Alley Bar — un déclencheur sur l'ORIGINE d'un mouvement (420, 445, 144.4)

« *When a friendly unit moves from my location* » / « *When a unit moves from here* » : l'événement
`moved` porte une destination ; il lui faut l'**origine**, et le détecteur doit savoir comparer l'origine
à la localisation de la source. Si `GameEvent::UnitMoved` ne porte pas déjà `from`, l'ajouter est un
champ d'événement (émis, jamais stocké : pas de schéma). *Stealthy Pursuer* ajoute « *I may be moved with
it* » : un `move` optionnel de la source vers la destination de l'événement (`EffectStep::$onEventObject`
donne l'objet, il faut sa destination). *Back-Alley Bar* : `+1 Might this turn` sur l'objet de
l'événement, écrit.

## 7. Acceptable Losses et Cull the Weak — « *Each player kills one of their* » (411.1, 355.10.e, 428)

Ce n'est **pas** un ciblage : 355.10.e, un ensemble choisi par d'autres joueurs n'est pas une cible.
Chaque joueur est **responsable** (411.1) d'un `kill` sur un de ses propres objets — donc N questions,
une par siège, chacune bornée à « mes unités » / « mon gear », dans l'ordre du tour à partir du joueur
courant (la forme de *Promising Future*, 150 : `holdsForLater` / `startsWithNextPlayer`). Le refus
`kill.source` dit que le compilateur ne sait pas qu'un `kill` peut avoir pour source **le joueur qui
choisit** ; c'est ce champ qu'il faut porter jusqu'à `EffectExecutor`. Un siège sans objet éligible ne
fait rien (359.3.e.11).

## Ce qui existe (fichiers ; les lignes se relisent sur `main` au lancement)

- `Service/GameSetup/RiftboundEffectCompiler.php` (`requirement()`, `kill.source` :1 occurrence,
  `ordinal_occurrence`), `OptionChoiceShape.php`, `MatchesFilterShape.php`, `RiftboundTargetChoice` ;
- `Game/Trigger/TurnLedger.php` (1.35), `Game/Effect/PoolSelection` et `LimitedPlay` (150),
  `Game/Play/PlayCard.php` `#chaque-siege-regarde` / `#chaque-siege-joue` ;
- `Ast/Grammar/PhaseTriggerParser.php`, `AstAssembler.php` (`ordinal_occurrence`),
  `RiftboundTriggerDetector` `#le-nieme-objet-filtre` ;
- `GameEvent::UnitMoved` / `EmittedEvent` (1.52), `EffectStep::$onEventObject`.

## Tranches

- **T1** — Warwick (n°3, grammaire + prédicat), Miss Fortune (n°5), Stealthy Pursuer / Back-Alley Bar
  (n°6) : trois lectures sans schéma.
- **T2** — Acceptable Losses / Cull the Weak (n°7), Dazzling Aurora (n°4).
- **T3** — Sabotage / Dragon's Rage (n°1, grammaire), Udyr (n°2, ⚖️ n°1 en A).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (**10-20 / 18 622**),
  `Baron Do Mf Things` / `Renekton Nexus` (Sabotage, Dazzling Aurora, Miss Fortune, Warwick),
  `Lee Sin Champion Deck` / `Viktor Champion Deck` (Udyr, Cull the Weak), 30 parties chacune, 0 gel ;
  Dragon's Rage, Stealthy Pursuer, Back-Alley Bar, Acceptable Losses ne sont dans **aucune liste du
  corpus** : un test de moteur chacune, et un plateau pré-monté si le geste est joueur ;
  `make db-e2e`, `make js-e2e` ; les sections du plugin, `make moteur-index GAME=riftbound`,
  `make adr-index`, `make measures-index`, `make rules-index GAME=riftbound`.

## Sortie attendue

−8 textes OGN (10 impressions), aucun schéma attendu (⚖️ n°1 en A) ; le filtre `is_damaged` nommé à
la grammaire ; `moved.from` porté par l'événement.

## Livrée

Worktree `agent-task-154`, cinq commits (`Task-154 T1` → `T5`), **opus-moteur**, 2026-09-24.

- **T1** — `Warwick, Hunter` : « *damaged* » s'écrit `is_damaged` à la grammaire (CardAst **2.163**) et se
  lit comme un ÉTAT (`TargetState::Damaged`, 142.2 / 143.3.a) ; `Miss Fortune, Captain` ×2 : « *something
  else that's exhausted* » est une population sans classification bornée par l'état (415.1, 355.9.a,
  355.9.a.4 — la Legend Zone est balayée, `RiftboundEffectCompiler` `#quelque-chose-dexhausted`) ;
  `Stealthy Pursuer` et `Back-Alley Bar` : `move_completed` porte `facts.moved_from` (420.1, schéma
  **1.63**), le détecteur compare la Location QUITTÉE à celle de la source (`#parti-dici`), et « *I may be
  moved with it* » est une quatrième destination dérivée (`EffectStep` `#avec-lobjet-du-fait`).
- **T2** — `Acceptable Losses` / `Cull the Weak` : un ONZIÈME arrêt, `SuspensionStage::EachSeatChoice`
  (411.1, 355.10.e), chaque siège désigne en résolution un objet qu'il contrôle, dans l'ordre du tour,
  et les objets meurent ensemble (`EachSeatDesignation`, lecteur unique ; `RiftboundEachSeatChoice`) ;
  `Dazzling Aurora` : « *reveal until you reveal a unit* » est un lot dont la taille se lit au deck
  (431.1.c, `PoolSelection::$untilCardTypeIds`, `PoolCandidates::sizeOf()`), la prise sans question.
- **T3** — `Udyr, Wildman` (⚖️ n°1 en A) : `modeRestriction: not_chosen_this_turn` à la grammaire, les
  modes retenus au registre du tour (`TurnLedger` `#les-modes-deja-choisis`), une capacité MODALE filtrée
  mode par mode (355.8, 402.3 — `RiftboundTargetChoice::abilityModeIsOpen()`) ; `Sabotage` :
  `lacksCardTypeIds` (le jumeau nié de `cardTypeIds`) et « *recycle that card* » lié au rang désigné ;
  `Dragon's Rage` : `atDestinationOf` à la grammaire, la destination du Move découle de la seconde
  désignation (`#a-sa-destination`). Schéma **1.63** complété et
  [ADR 0094](../adr/0094-schema-1-63-dou-part-un-move-et-les-modes-deja-choisis.md).
- **T4** — la mesure, ci-dessous. **T5** — la documentation.

### Écarts au cadrage, nommés

1. **Un schéma est monté, et il le fallait** : le cadrage disait `moved.from` « *émis, jamais stocké* »,
   or le registre du tour (1.35) SÉRIALISE les `EmittedEvent` et leurs `facts` (1.42) — une clef de
   faits de plus est une valeur de plus du payload. **1.63** porte les trois ajouts ensemble
   (`moved_from`, `turnLedger.chosenModes`, l'arrêt `each_seat_choice`), ADR 0094. Le registre garde la
   forme LISTE de 1.62 tant qu'aucun mode n'est retenu (`TurnLedger` `#deux-formes`).
2. **Le schéma CardAst monte aussi, 2.162 → 2.163** : `is_damaged`, `not_chosen_this_turn`,
   `lacksCardTypeIds`, `atDestinationOf`. **7 artefacts changent**, et seulement eux (Warwick, Udyr,
   Sabotage, Dragon's Rage, Aphelios ×3), sans aucune renumérotation de liaison.
3. **Numéros de règle corrigés** (relus au `grep`) : **387.1.b** (cité pour Udyr) parle des
   déclenchements réflexifs « *Do one of the following* » — remplacé par **355.3 / 355.16 / 402.3** ;
   **383.3.e.1** (aussi cité pour Udyr) borne une DÉCLENCHÉE « *N times each turn* », pas un mode — non
   repris ; **142.3** (cité pour « *damaged* ») dit QUI marque les dégâts — remplacé par **142.2 /
   143.3.a** ; **445** est le titre de la section Movement, sans texte — remplacé par **420.1 / 446.1** ;
   **144.4** n'a servi à rien.
4. **Le compte de la sortie attendue** : « −8 textes OGN (10 impressions) » — mesuré **−10 textes,
   −11 impressions** (les huit lignes du cadrage groupent `Stealthy Pursuer`/`Back-Alley Bar` et
   `Acceptable Losses`/`Cull the Weak` ; `Miss Fortune, Captain` a deux impressions).
5. **Miss Fortune** : « *the first time I move each turn* » était DÉJÀ honoré (le rang de la 383.1 sur
   `move_completed`) ; le seul refus était la cible sans type.
6. **Warwick** : le cadrage nommait `MatchesFilterShape` ; le `kill` d'un ensemble passe par
   `TargetRequirement::admitsState()`, donc le prédicat est un `TargetState` de plus.
7. **Sabotage demandait une seconde écriture** : `recycle.target` attendait derrière le `choose` (le
   recyclage d'une carte DÉSIGNÉE, `EffectExecutor` `#recycler-la-carte-designee`).
8. **Dragon's Rage — une lecture et son aveu** : les deux unités sont désignées à l'étape 2 et la
   destination du Move EN DÉCOULE (plutôt qu'une case nommée en résolution, 449.1, qui laisserait « *at
   its destination* » désigner dans un lieu que personne n'a nommé). Une seconde unité déjà à la
   Location de la première laisse le Move ignoré (446.1) et les dégâts échangés — moins que la carte.
9. **Udyr est le premier occupant d'une capacité MODALE** : `RiftboundModeChoice`
   `#un-mode-de-capacite-nest-pas-filtre` disait « zéro occupant » ; sans le filtre par mode, un mode sans
   cible gèlerait l'item (le défaut de la task-96). **Udyr n'est activé dans AUCUNE des 30 parties** de
   `Lee Sin Champion Deck` : le mécanisme est livré, la décision vient du plan (ADR 0065).
10. **Deux cartes de plus sont touchées sans entrer** : `Aphelios, Exalted` ×3 écrit le même idiome du
    tour et reste refusée plus tôt (`unsupported_trigger_restriction:participant`) ; `Harpoon Squad` passe
    de `direction:from` à `direction:from:location:battlefield` (un lieu autre que « *here* »).
11. **`PlayCard` gagne une dépendance optionnelle** (`?EachSeatDesignation`, `null` dans les trois
    montages à la main des tests, qui ne jouent aucune de ces cartes).

### Hors périmètre, et qui le reste

- ce qu'un siège CPU DÉCIDE de l'activation d'Udyr (ADR 0065 : un plan de jeu, pas une task de mécanique) ;
- le rendu de l'attente `each_seat_choice` pour un humain (remontée consignée,
  `src/Plugin/Riftbound/.agent/plateau.md#chaque-siege-designe-au-navigateur`) ;
- l'idiome [Repeat] de `Curtain Call` (« *you haven't already chosen* »), la restriction `participant`
  d'`Aphelios`, le « *from a battlefield* » d'`Harpoon Squad`.

## Mesures

<a id="couverture-154"></a>
### La couverture — `make effects-coverage`

| | Jouables avec effet | Exécutables sans effet | Refusées | Déclencheurs inertes |
|---|---|---|---|---|
| avant (`9590140a`) | 138 | 627 | 415 | 4 |
| **après** | **142** | **634** | **404** (−11) | 4 |

Aux familles : `choose:unrecorded_restriction` 7 → 5, `kill.source` 2 → 0, `direction:from` 3 → 0
(`Harpoon Squad` renommé `direction:from:location:battlefield`), `repeat:times:until` 1 → 0,
`choice:restriction:unrecorded` 1 → 0.

<a id="couverture-par-set-154"></a>
### Par Set — `var/set-coverage.php`

| Set | avant (jouables / sans effet / refusées) | après |
|---|---|---|
| OGS | 9 / 15 / **0** | 9 / 15 / **0** |
| OGN | 61 / 210 / **82** | 65 / 217 / **71** (−11) |
| SFD | 25 / 155 / **107** | 25 / 155 / **107** |
| UNL | 23 / 143 / **122** | 23 / 143 / **122** |
| VEN | 20 / 104 / **104** | 20 / 104 / **104** |

<a id="somme-close-154"></a>
### La somme close — chaque verdict qui a bougé

| Carte | Refus avant | Après |
|---|---|---|
| `Sabotage` (ogn-156-298) | `targeting_effect:choose:unrecorded_restriction` | **entre** (T3) |
| `Udyr, Wildman` (ogn-157-298) | `unsupported_node:choice:restriction:unrecorded` | **entre** (T3) |
| `Warwick, Hunter` (ogn-159-298) | `targeting_effect:kill:filter:namedConditions:has_been_dealt_damage_this_turn` | **entre** (T1) |
| `Dazzling Aurora` (ogn-160-298) | `unsupported_node:repeat:times:until` | **entre** (T2) |
| `Miss Fortune, Captain` (ogn-162-298, ogn-162a-298) | `targeting_effect:optional:ready:filter:no_type` | **entrent** (T1) |
| `Stealthy Pursuer` (ogn-177-298) | `unsupported_trigger:direction:from` | **entre** (T1) |
| `Acceptable Losses` (ogn-179-298) | `unsupported_field:kill.source` | **entre** (T2) |
| `Cull the Weak` (ogn-209-298) | `unsupported_field:kill.source` | **entre** (T2) |
| `Dragon's Rage` (ogn-258-298) | `targeting_effect:choose:unrecorded_restriction` | **entre** (T3) |
| `Back-Alley Bar` (ogn-277-298) | `unsupported_trigger:direction:from` | **entre** (T1) |
| `Harpoon Squad` (sfd-137-221) | `unsupported_trigger:direction:from` | reste, `direction:from:location:battlefield` |

Onze impressions entrent, une seule autre carte change de nom de refus.

<a id="cpu-154"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

« Avant » : les trois paires rejouées sur le code de `9590140a` dans ce worktree.

| Paire | avant (score / pas / gels) | après (score / pas / gels) | Ce que les entrantes y font |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 10-20 / 18 622 / 0 | **10-20 / 18 622 / 0** — identique | aucune entrante ; même table d'effets résolus |
| `Baron Do Mf Things` / `Renekton Nexus` | 17-13 / 18 772 / 0 | **29-1 / 20 609 / 0** (+1 837 pas) | `Baron` porte `Miss Fortune, Captain`, `Dazzling Aurora` ×3 et `Sabotage` ×2 : `ready` 51 → **174**, `play` **183** résolus (0 avant), `reveal` 43 → 39 ; `Renekton` porte `Warwick, Hunter` ×3 (`kill` **5**, 0 avant) |
| `Lee Sin Champion Deck` / `Viktor Champion Deck` | 30-0 / 20 938 / 0 | **29-1 / 20 927 / 0** (−11 pas) | `Viktor` porte `Cull the Weak` ×3 : `kill` 1 → **56**, **85** désignations par siège (Lee Sin 42, Viktor 43) ; `Udyr, Wildman` (Lee Sin) n'est **jamais activé** — zéro question de mode (355.3) |

**0 gel sur 90 parties.** Le basculement `Baron` / `Renekton` est le résultat et pas un défaut : trois
cartes de `Baron` sur quatre entrées jouent ici pour la première fois, dont `Dazzling Aurora` qui joue
une unité gratuite à chaque fin de tour.

<a id="batteries-154-fin"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 742 tests, 60 838 assertions, OK** (3 notices PHPUnit préexistantes) — 3 725 avant |
| `make test-suites-check` | OK — 3 742 = la somme des suites |
| `make stan`, `make cs` | verts ; `phpstan-baseline.neon` régénéré à **taille égale** (trois messages d'une dette gelée de `TargetPhraseParser` réécrits par le nouvel état `is_damaged`, 640 entrées avant et après) |
| `make db-e2e` puis `make js-e2e` | **68 passed**, sans retouche |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound`, `make moteur-index GAME=riftbound`, `make adr-index`, `make measures-index`, `make rules-index GAME=riftbound` | verts / régénérés |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#reveler-jusqua`, `#chaque-siege-designe` (neuves) ;
- `…/05-destinations-modes-et-retrait.md` — `#deux-destinations-de-plus`, `#un-mode-deja-choisi-ce-tour` (neuves) ;
- `…/10-ciblage.md` — `#trois-lectures-de-plus` (neuve) ;
- `…/12-montants-derives.md` — la phrase sur `kill.source`, réécrite au présent ;
- `…/14-couts-additionnels.md` — `repeat:times:until`, réécrit au présent ;
- `…/18-charge-utile-et-structure-du-tour.md` — `#direction-from`, remplacée ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.63** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — une remontée consignée : `#chaque-siege-designe-au-navigateur` ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
