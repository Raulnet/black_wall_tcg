# Task 141 — la clause de queue PERDUE d'une passive sur soi (grammaire) et un compte sur une population SANS TYPE (101, 113) : « *I have [Assault] equal to the number of enemy units here* », « *for each Equipment attached to me* » — dix cartes, aucun schéma

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **DIFFÉRÉE le 2026-09-22** ([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : les chantiers se dépilent dans l'ordre des Sets, et ses occupants sont UNL et VEN (`Ancient Warmonger`, `Repair Specialist`, `Crimson Pigeons`, `Disciple of Shen`, `Riven`, `Teemo` — `Teemo, Strategist` `ogn-121` est le seul OGN, et il sera repris à son rang de pile). Le cadrage et ses deux ⚖️ confirmés restent valables tels quels.
>
> **AMPUTÉE le 2026-09-24 (task-150)** : `Teemo, Strategist` ×4 **et** les deux `Riven, Shattered` sont entrés par la task-150, à leur rang de pile, avec la lecture que le ⚖️ n°2 ci-dessous confirmait (`DerivedAmountShape` `#le-compte-dun-lot` — un compte sur le LOT révélé par mot-clef imprimé, et un compte par tag + attache). La famille `count:filter:no_type` n'a plus d'occupant ; ce qui reste à cette task est sa PREMIÈRE moitié — la clause de queue perdue (grammaire) : `Ancient Warmonger`, `Repair Specialist`, `Crimson Pigeons`, `Disciple of Shen`. Voir [task-150](task-150-promising-future-wraith-of-echoes-teemo-time-warp-cannon-barrage-et-mobilize.md#somme-close-150).

**Cadrée le 2026-09-16, plan 22 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre les 4 dossiers », les recommandations en A).** Zéro JS/CSS, **aucun schéma
de partie** ; **la moitié de cette task est de la GRAMMAIRE** (`docs/CARDAST.md` d'abord, les trois
rapports `make ast-report`, `riftbound:ast:generate` et `riftbound:index:build` après chaque
changement) — le CardAst ne monte de version que si un champ nouveau entre, ce que le relevé
ci-dessous ne prévoit pas.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` et sur les ARTEFACTS (main `6f1ceff3`, 2026-09-16)

### `unsupported_ability:static:target:self` — 4 cartes, 4 à obstacle unique — **un trou de grammaire**

| Carte | Le texte imprimé | Ce que l'artefact porte | Ce qui est perdu |
|---|---|---|---|
| `Ancient Warmonger` (sfd-131-221) | *I have [Assault] **equal to the number of enemy units here**.* | `static {condition: null, modifier {grant_keyword assault, amount: null, permanent}}` | le MONTANT du mot-clef (un compte) |
| `Repair Specialist` (ven-076-166) | *I have [Assault] **equal to the number of gear you control**.* | idem | idem |
| `Crimson Pigeons` (unl-154-219) | *I have +2 [M] **while I'm attacking with another unit**.* | `static {condition: null, modifier {+2 might, permanent}}` | la CONDITION (« while … ») |
| `Disciple of Shen` (ven-117-166) | *I have [Shield 3] **while I'm at a battlefield with exactly one other unit you control**.* | `static {condition: null, modifier {grant_keyword shield, amount 3, permanent}}` | la CONDITION |

`PassiveAbility.php:61-100` `#pas-la-portee-self` l'a **mesuré et daté** : « *le `while` a été perdu
au site que la tranche 1 tarife (`ModifierGrantParser::trailingClause`, 8 cartes après elle,
`.agent/mesures.md#trailing-clause-tarife`)* … *L'appliquer donnerait +2 en permanence — appliquer
PLUS que la carte* … *Ce qui l'ouvrira n'est pas une ligne de moteur : c'est la grammaire du
`while`, puis un prédicat pour la condition* ». Et `#pas-la-portee-self-non-plus-pour-un-mot-clef` :
« *une Dependent Ability EXISTE déjà pour « I have [Text] » (828), et c'est elle qui les lirait le
jour où leur artefact porterait la bonne condition* ». **Les lecteurs existent** — la condition
d'une passive (118, `ConditionalPassiveShape`), `is_attacker` (116), `UnitIsAlone` (740.2.a, 84),
un compte (84, `CountMatches`), un montant de mot-clef dérivé (101 `#un-montant-derive`, 121) ; ce
qui manque est que **l'artefact les porte**. `RiftboundPassiveAbilityTest` `#crimson-pigeons`
« *rougit le jour où l'artefact change* » — c'est le test daté qui accompagne cette task.

### `unsupported_node:count:filter:no_type` — 6 cartes, 6 à obstacle unique

| Carte | Le texte | Le nœud (`count.of.filter`) | Ce qu'il faut lire |
|---|---|---|---|
| `Riven, Shattered` (ven-041-166) | *Deal 2 to it **for each Equipment attached to me**.* | `{cardTypeIds: [], tags: [Equipment], namedConditions: [is_attached_to_me]}` | une population par TAG (113 — un tag borne, `TagVocabulary`) ET par ATTACHE (718, `attachments[]` de la source) |
| `Teemo, Strategist` ×4 (ogn-121-298, -a, sfd-230-221, -star) | *… reveal the top 5 … Deal 1 to an enemy unit here **for each card with [Hidden]**, then recycle them.* | `{cardTypeIds: [], hasKeywordIds: [hidden]}` sur les cartes RÉVÉLÉES | une population par CARACTÉRISTIQUE imprimée (811.5 — « *may be checked or referenced by other Game Effects* ») parmi un lot révélé (99, 136 — le préfixe du deck) |
| la sixième — `Riven, Shattered` (ven-171-166) | *[Weaponmaster] / When I attack, choose an enemy unit here. Deal 2 to it for each Equipment attached to me.* | à relever sur l'artefact | une population sans type — à lire par le même lecteur ou refusée par son nom |

`DerivedAmountShape.php:304` refuse `count:filter:no_type` : « *une population qui n'est qu'un
tag* » (101). La 113 a écrit qu'un tag BORNE une population (`#le-tag-dune-population`) et la 122 l'a
appliqué à une condition d'entrée : « *une population qui n'a qu'un tag est bornée et
`TargetRequirement` cesse de lever* ». Ce qui reste est d'appliquer la même lecture à un COMPTE, et
d'ajouter deux prédicats que le corpus écrit : « *attached to me* » et « *with [Keyword]* ».

## Ce qui existe, `fichier:ligne`

- `Ast/Grammar/ModifierGrantParser.php` (`trailingClause`, `.agent/mesures.md#trailing-clause-tarife`),
  `Ast/Grammar/StaticAbilityParser.php`, `KeywordAbilityResolver.php` ; `docs/CARDAST.md` (la
  discipline, `#les-gardes-dentree`), `make ast-report`, `report-gaps` ; le schéma CardAst
  `Resources/Schemas/CardAst.schema.json` (les champs `condition` et `amount` d'un `modifier`
  EXISTENT — 2.162, ADR 0068) ;
- `Service/GameSetup/PassiveAbility.php:61-100` (`#pas-la-portee-self`, `targetOf()`),
  `ConditionalPassiveShape` (118), `ContinuousGrantShape` `#ce-quelle-ne-lit-pas` (828, « *I have
  [Text]* » — `Dependent Ability`), `FriendlyGrant {condition, sourceOnly}` (84), `LayersResolver`
  `#le-compte-dune-passive` (101 — un compte SEUL dans une passive, sans Might), `MightKeyword` à
  montant (`[Assault N]`, `[Shield N]`, 807.2 — la somme) ;
- `Game/Effect/Condition/{SubjectHasState, UnitIsAlone, CountMatches, BoardPopulation}.php` (84,
  116) ; `DerivedAmount` (101, `count × facteur`), `DerivedAmountShape.php:304` ; `TagVocabulary`
  (113) ; `CardInstance::attachments()` (718, 719) ; `PrintedCharacteristics` (le mot-clef imprimé,
  811.5) ; `PoolCandidates` (136 — le lot révélé) ;
- `tests/Plugin/Riftbound/Service/GameSetup/RiftboundPassiveAbilityTest.php` `#crimson-pigeons`
  (le refus DATÉ) ; `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive`, `#le-tag-dune-population`.

## Spécification — deux tranches, un commit chacune

### T1 — la grammaire, puis le compte

1. **⚖️ n°1 — la clause de queue d'une passive sur soi est LUE par la grammaire, et le moteur la
   lit par les lecteurs qui existent** : **option A** — `ModifierGrantParser::trailingClause`
   apprend deux formes : « *while <condition>* » (Crimson Pigeons — `is_attacker` ∧ ¬alone, la
   forme que la 131 lit ; Disciple of Shen — « *at a battlefield with exactly one other unit you
   control* » = un compte `== 1`, la 84) écrite dans `static.condition`, et « *equal to the number
   of <population>* » (Ancient Warmonger, Repair Specialist) écrite dans `modifier.amount` comme un
   `count` (101 — le champ existe) ; **aucun champ nouveau, donc le CardAst ne monte pas** ; les
   trois rapports avant/après, et `report-gaps` ne perd rien (une clause consommée sans être
   représentée est pire que visible — `#unrecorded`). Côté moteur, `PassiveAbility::targetOf()`
   ouvre la portée `self` **seulement** sous une condition ou un montant dérivé LU (la 84 et la
   101 le font déjà pour les autres portées ; un `self` à condition nulle et montant constant reste
   refusé — « appliquer plus que la carte »), et un `[Assault N]` / `[Shield N]` à montant dérivé
   est relu à chaque calcul par `#le-compte-dune-passive` (un compte SEUL, sans Might — la borne de
   la 476, tenue par `BoardPopulation` qui LÈVE sur une Might). `RiftboundPassiveAbilityTest`
   `#crimson-pigeons` change de sens : il tient l'ENTRÉE. **Option B** — un prédicat de moteur qui
   devine la clause depuis le texte : c'est la grammaire réécrite au mauvais étage.
2. **⚖️ n°2 — un compte se borne par une attache ou une caractéristique, comme par un tag** :
   **option A** — `DerivedAmountShape` accepte une population sans type dès qu'un tag (113), un
   prédicat d'attache (`is_attached_to_me` — `CardInstance::attachments()` de la source, 718 ; un
   nouveau `TargetState`-like sur la RELATION, lu par `BoardPopulation`) ou un mot-clef imprimé
   (`hasKeywordIds`, 811.5 — `PrintedCharacteristics`) la borne ; le compte de Teemo se fait sur le
   LOT révélé (136, `PoolCandidates`) et non sur le Board — `DerivedAmount` gagne une population
   « les cartes révélées à ce rang » (le préfixe du deck, rien de stocké). **Option B** — refuser
   l'attache et le mot-clef : deux prédicats que le corpus écrit sous un seul refus nommé.
3. Tests : Ancient Warmonger frappe avec +N pour N ennemis au lieu, 0 seul ; Repair Specialist
   +N gears contrôlés ; Crimson Pigeons +2 en attaquant accompagnée, 0 seule, 0 en défense ;
   Disciple of Shen `[Shield 3]` avec exactement une autre amie au lieu, rien avec zéro ou deux ;
   Riven 2 dégâts par Equipment attaché ; Teemo révèle 5 et frappe 1 par `[Hidden]` révélé, puis
   recycle ; le point fixe converge (aucune Might lue par un compte de passive) ; les artefacts
   régénérés ne perdent aucune clause (`report-gaps` avant/après).

### T2 — la mesure

4. `make ast-report` avant/après et le diff des artefacts des dix cartes ; `make effects-coverage`
   avant/après (relire l'état réel de `main` — **108/553/519** au cadrage), la somme close des dix,
   le backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` :
   Lux/Garen (**11-19, 18 369 pas**) et une paire qui porte Crimson Pigeons, Ancient Warmonger ou
   Riven ; 0 gel ; le compte d'applications par carte. **`make db-e2e` dans la batterie** ;
   `riftbound:index:build` régénéré (une grammaire qui bouge fait bouger l'index).
5. Documentation : ce dossier ; `PassiveAbility` `#pas-la-portee-self` réécrit au présent ;
   `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive` (l'attache et la caractéristique), `#le-tag-dune-population` ;
   `docs/CARDAST.md` si la discipline gagne une règle ; `make measures-index`,
   `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **les 8 cartes de `#trailing-clause-tarife` qui ne sont pas de portée `self`** — si la même
  réparation de grammaire les ouvre, le dire et les compter, sans les chasser ;
- **une Might lue par un compte de passive** (`static:amount:count:filter:might`, la 476) — reste
  refusée ;
- **une politique CPU** — ADR 0065.
