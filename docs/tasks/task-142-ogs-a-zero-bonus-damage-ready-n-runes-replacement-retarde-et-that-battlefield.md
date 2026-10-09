# Task 142 — OGS à ZÉRO : le Bonus Damage (712-715), « *ready N runes* » (415, 355.9.a.1), le Replacement RETARDÉ (390.3, 370) et « *that battlefield* » (383.2.a) — quatre cartes de Proving Grounds et leurs cinq compagnes

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 16 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

> **⚖️ CONFIRMÉS d'avance par Raulnet le 2026-09-22 (« a partout », options A)** — la task s'enchaîne au merge de la précédente sans resolliciter.

**Cadrée le 2026-09-22, plan 23 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Première task de l'ordre par Set**
([ADR 0074](../adr/0074-les-chantiers-se-depilent-dans-lordre-des-sets.md)) : la pile commence par
les quatre refus de Proving Grounds, et chacune emmène ses compagnes de motif des autres Sets. Zéro
JS/CSS. **Aucun schéma** annoncé — le Bonus Damage se relit (363), les runes sont désignées (355.15),
un Replacement retardé est une RECETTE de `delayedAbilities` (1.38), et « *that battlefield* » se
lit à la détection (383.2.a). Si l'un des quatre ⚖️ en demande un, il monte AVEC son ADR.

## Le fait — RELEVÉ par `var/set-coverage.php` (main `0d3fdd32`, 2026-09-22)

OGS : 24 cartes, 8 jouables, 12 exécutables sans effet, **4 refusées** — les quatre ci-dessous. La
task ferme le Set à zéro et, par ses compagnes, **9 cartes du corpus** (3 OGN, 1 UNL — et
Ravenborn Tome, la forme retardée du Bonus Damage, `ogn-032`, prise ici parce que c'est la même
règle et non le même motif).

| Rang | Carte | Texte | Refus |
|---|---|---|---|
| 1 | `Annie, Fiery` (ogs-001-024, unit 5[1] 4[M]) | *Your spells and abilities deal 1 Bonus Damage.* | `static:bonus_damage_modifier` |
| — | `Void Gate` (ogn-296-298, battlefield) | *Spells and abilities affecting units here each deal 1 Bonus Damage.* | idem |
| — | `Ravenborn Tome` (ogn-032-298, gear 3) | *[Exhaust]: The next spell you play this turn deals 1 Bonus Damage.* | `delayed:applied:modifier:attribute:bonus_damage` |
| 2 | `Dark Child - Starter` (ogs-017-024, legend) | *At the end of your turn, ready 2 runes.* | `unsupported_field: ready.amount` |
| — | `Sona, Harmonious` (ogn-073-298, unit) | *While I'm at a battlefield, ready 4 friendly runes at the end of your turn.* | idem |
| 3 | `Highlander` (ogs-020-024, spell 4, `[Reaction]`) | *Choose a friendly unit. The next time it dies this turn, recall it exhausted instead.* | `delayed:replacement` |
| — | `Tactical Retreat` (unl-175-219, spell, `[Reaction]`) | *Choose a friendly unit. The next time it would die this turn, heal it, exhaust it, and recall it instead.* | idem |
| — | `Unlicensed Armory` (ogn-023-298, gear 2) | *Discard 1, [Exhaust]: Choose a friendly unit. The next time it dies this turn, **you may pay [Fury]** to recall it exhausted instead.* | idem — **reste dehors, voir ⚖️ n°3** |
| 4 | `Might of Demacia - Starter` (ogs-023-024, legend) | *When you conquer, if you have 4+ units at that battlefield, draw 2.* | `conditional:existence:zone:role:event_param` |

**Les deux Legends starter sont jouées par les decks Proving Grounds** — à vérifier en T1 : les
listes nomment « *Annie, Dark Child* » et « *Garen, Might of Demacia* », que `RiftboundDeckCardResolver`
résout vers une impression ; si c'est l'OGN et non la starter, la task ferme quand même la starter
(le Set est le critère) et le dossier le dit.

## 1. Le Bonus Damage (712-715) — une propriété du DEAL, relue, jamais stockée

```
713.    Bonus Damage is an intrinsic property that can be granted to Deal actions …
714.    If more than one instance … all instances are summed and applied once.
714.1.  Bonus Damage can only be a positive value …
715.2.  If the Deal action has multiple targets, the amount … to each target is increased … individually.
715.3.  If the Deal action Splits damage, then the Bonus Damage applies to the amount … that will be Split.
715.4.  If no damage was Dealt, then Bonus Damage will not apply.
417.5.  Bonus Damage is a property granted to the action of Dealing …
```

**Trois sources écrivent la même propriété**, et la règle les somme (714) :

| Source | Portée | Ce qui la borne | Régime |
|---|---|---|---|
| `Annie, Fiery` | « *Your* spells and abilities » — le CONTRÔLEUR de l'item qui résout (740.1.a) | aucune | une passive AMIE, relue à chaque Deal (363) — la stance de `CostModifier` `#derive-jamais-stocke` |
| `Void Gate` | « *affecting units **here*** » — les CIBLES à ce Battlefield, les DEUX camps | par cible (715.2) | la carte d'un LIEU en source, le balayage des deux Boards de `PermissionRestrictions` `#les-deux-boards` (89) — pas `friendlyGrants()`, qui ne balaie que le contrôleur |
| `Ravenborn Tome` | « *The next spell you play this turn* » | `first`, `this_turn` | une **passive retardée** (390.4), le TROISIÈME lecteur de `delayedAbilities` après l'état d'entrée (`EntryStateResolver` `#la-fenetre`) et la remise (`CostResolver` `#la-remise-dune-fenetre`) |

**Le site est unique** : `EffectExecutor::dealDamage()` (`:1590`) demande le bonus à un lecteur
(`BonusDamage::forDeal(game, item, target)`) qui somme les trois sources et rend un entier ≥ 0
(714.1, 714.2). Il s'applique **par cible** (715.2) et **au montant à répartir** pour un split
(715.3 — sans occupant ici, Volibear est en 145). **715.4 est structurelle** : un Deal de 0 ne
demande rien.

**« *affecting units here* »** — le Bonus de Void Gate se lit sur la Location de la CIBLE au moment
du Deal, pas sur celle de la source : un sort joué depuis la Base qui frappe au Void Gate le porte.

**Ce qui est REFUSÉ par son nom** : un Bonus Damage à montant DÉRIVÉ (zéro occupant), un Bonus
posé sur un joueur adverse (« *opponents' spells deal* », zéro occupant), et 715.4.a (« *replaced or
reduced* ») — `prevent_damage` n'a pas de handler (`Unyielding Spirit` est en 145), donc l'ordre
prévention/bonus n'a pas encore de site.

**⚖️ n°1 — où vit le lecteur de Bonus Damage.**
- **Option A (recommandée)** : un service `Game/Damage/BonusDamage` relu à chaque Deal, trois
  sources, aucun `ActiveEffect` — le Tome consomme son entrée `first` au **Deal** du sort et non à
  son play (« *deals* » est ce que la règle borne, et un sort sans Deal ne consommerait rien —
  ⚠️ à trancher en T1 sur le texte : « *The next spell you play* » se consomme au PLAY (390.2, la
  stance de la remise de la 86, consommée « *sur le chemin qui paie* ») et s'applique aux Deals de
  CE sort, ce qui demande de noter sur le `ChainItem` que le sort porte le bonus — `ChainItem::$choices`
  est opaque et convient, aucun schéma).
- Option B : poser un `ActiveEffect` de sorte « bonus_damage » sur l'objet. Refusé : ce n'est pas
  une couche de la 477 et le Bonus d'Annie est sur le JOUEUR.

## 2. « *Ready N runes* » (415, 355.9.a.1) — N désignations, le rang de la 132 sans `done`

```
355.9.a.1. "Unit," "gear," and "rune" refer to objects on the Board unless specified otherwise.
355.10.a.  … e.g., "Ready a legend" targets a legend, because the Legend Zone is Public.
415.1.c.   If a Unit is instructed to be Readied while it is already Ready, nothing additional happens.
```

« *Ready 2 runes* » désigne deux runes du Board (355.9.a.1, l'exemple de la 355.10.a le dit pour
une Legend), donc c'est une attente `target` à **N réponses** — la forme de « *up to N* »
(task-132, `TargetRequirement::$maximum`, `remaining` servi) **sans** `target:{rang}:done` tant que
N n'est pas atteint : « *ready 2* » n'écrit pas « *up to* », donc zéro n'est pas une réponse
(355.13 lue à l'envers). Quand moins de N candidates existent, le rang se referme sur ce qu'il a
(la stance de la 422.4 « *as many as possible* », lue ici pour un Ready).

**Une rune est une carte de la BASE** (430.1, mesuré par la 84 : `rune` est une classification du
corpus), donc la population est `cardTypeIds: ['rune']`, contrôleur `friendly` (Sona écrit
« *friendly* », Dark Child « *runes* » — les DEUX sont bornées au contrôleur par la 740.1.a lue sur
une Legend ? **NON** : « *ready 2 runes* » sans « friendly » peut désigner une rune ADVERSE, et
c'est la lettre — à tenir tel quel, offert aux deux Boards, et nommé au dossier).

**Une rune déjà prête est une candidate** (415.1.c, « *nothing additional happens* ») ; le refus
`state: is_exhausted` n'est PAS à poser — la carte ne l'écrit pas.

**Les deux déclenchent « *at the end of your turn* »** — `ending_step_started` (317.1.a, émetteur de
la 60) — et Sona porte en plus une CONDITION de déclenchée (118, `SourceIsAtABattlefield`, lue à la
détection). La Legend Zone écoute (383.2.c, déjà vrai).

**⚖️ n°2 — un `amount` exact sur une désignation.**
- **Option A (recommandée)** : `TargetRequirement` gagne `minimum` à côté de `maximum` (132) ; le
  rang pose `min(N, candidates)` questions et n'offre `done` qu'à partir de `minimum`. `ready.amount`
  se compile en `minimum = maximum = N`. Aucun schéma : les N désignations vivent dans
  `ChainItem::$choices` sous `target:{rang}:{ordinal}` comme en 132.
- Option B : N pas `ready` à un rang chacun (la stance du `repeat` de la 82). Refusé : « *ready 2* »
  est UNE instruction (355.14.a par analogie — un objet par désignation, une instruction), et
  dérouler N rangs ferait N faits `unit_readied` là où il en faut N aussi mais sous UN acte.

## 3. Le Replacement RETARDÉ de la mort (390.3, 370) — un `DelayedAbility` que `Kill::isReplaced()` consulte

```
390.3.  Delayed Replacements are Replacement Effects that can be recognized by specifying the
        effect they are replacing at a specific time, or "the [Nth] time" in the description …
370.1.a.1. Modifying or replacing an event is the same as modifying or replacing that Game Action.
455.    A Recall is when a Permanent is relocated from anywhere to its Base without it being a Move.
```

**Tout existe sauf la jointure**, et c'est mesuré à la lecture des deux sites :

- `Game/Replacement/DeathReplacements::applicableFor()` (`#un-registre-relu`, `#les-deux-boards`,
  `#le-premier-applicable`, task-120) balaie les PASSIVES des deux Boards et rend le premier
  Replacement applicable (370.2) ; `Kill::isReplaced()` `#linterception` est le point unique des
  deux causes de la 428.1.a. Les verbes sont `ReplacementVerb` — `kill`, `recall`, `heal`, `exhaust`,
  `spend_buff` — exécutés par le point d'interception et jamais par `EffectExecutor`
  (`#pourquoi-pas-executableeffect`) ;
- `Boardgame::delayedAbilities()` (`:1894`, schéma 1.38) porte les RECETTES retardées avec
  `DelayedWindow`, `DelayedQuantifier` et `boundToInstanceId` ; deux sortes sur trois sont écrites
  (le déclencheur 390.2, la passive 390.4) et **`delayed:replacement` est le refus nommé de la
  troisième** (`src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee`, « *demande un point d'interception AVANT
  l'événement (370.1.c)* »). Le point existe depuis la 120.

**Ce qui s'écrit** : `DelayedAbilityShape` lit la forme « *The next time it dies this turn, X
instead* » (le `instead` est enregistré depuis le schéma CardAst 2.158, ADR 0053) en une entrée
`replacement` liée à l'instance désignée (`boundToInstanceId`, 355.15), `first`, `this_turn` ;
`DeathReplacements::applicableFor()` consulte **ces entrées AVANT les passives** (370.2 laisse le
contrôleur choisir l'ordre — aucun occupant ne cumule les deux, mesuré, et l'ordre « le retardé
d'abord » est nommé comme convention) ; l'entrée `first` **quitte le plateau dès qu'elle a servi**
(la stance de la remise de la 86). Le verbe est une SÉQUENCE de `ReplacementVerb` — Highlander
`[recall, exhaust]`, Tactical Retreat `[heal, exhaust, recall]` — dans l'ordre du texte (359.3.d) ;
`heal` et `exhaust` existent déjà.

**« *recall it exhausted* »** : la 455 ne change pas l'orientation, donc `exhaust` est un verbe
posé APRÈS le recall, et l'ordre importe pour rien d'observable aujourd'hui (aucun fait n'est crié
entre deux verbes) — nommé, pas tranché.

**⚖️ n°3 — Unlicensed Armory reste dehors, et sous un AUTRE nom.** Son « *you may pay [Fury] to
recall it exhausted instead* » est le Replacement OPTIONNEL de la 371.2 : la question se pose hors
de toute résolution, au milieu de la 323.5 — le refus `would_instead:die:optional` de The Boss et
d'Altar of Blood, dont la 124 a mesuré que la pile de continuations ne suffit pas
(`src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#le-replacement-optionnel`, une file de décisions AVANT le Cleanup).
- **Option A (recommandée)** : la carte compile sa partie retardée et **bute sur
  `would_instead:die:optional`**, comme The Boss — le refus DESCEND d'une couche et nomme le vrai
  chantier ; elle sera reprise avec The Boss à son rang de pile (`ogn-269`, task ~147).
- Option B : écrire la file de décisions ici. Refusé : c'est le chantier structurel de la 124 T3,
  quatre cartes, et sa place est au rang de The Boss.

## 4. « *if you have 4+ units at THAT battlefield* » (383.2.a, 469.1) — une population au lieu du FAIT, lue à la détection

```
383.2.a. … the condition is part of the trigger condition — a triggered ability whose condition is
         false does not trigger. (task-118)
469.1.   Conquer: A player gains Control of a Battlefield they did not yet Score this turn.
```

`ExistenceConditionShape` `#la-zone-nest-pas-le-board` (`:81-84`) nomme ce cas mot pour mot :
« *sa zone porte `reference.role: event_param` — le Battlefield que le déclenchement a nommé, pas
celui de la source … ce qui le débloquerait est une population au lieu du FAIT* ». Le fait
`conquered` porte le Battlefield en **source** (`EmittedEvent`, ce que `TriggerAmplifier` compare
déjà pour « *here* », task-122), et la condition d'une déclenchée se lit **à la détection**
(`TriggerListener` `#la-condition`, 118), c'est-à-dire l'instant où le fait est sous la main.

**Ce qui s'écrit** : `TriggerConditionShape` (le quatrième aiguilleur, 118) accepte une existence
ou un compte dont la zone est `battlefield` + `role: event_param`, et le prédicat (`CountMatches`,
population `unit` / `friendly`) reçoit la Location du fait au lieu de `atSourceLocation`. **Rien
n'est stocké** : le Battlefield n'est lu que dans `TriggerListener::listensTo()`, jamais porté par
le `PendingTrigger`. « *you have 4+* » est `CountComparison >= 4` sur `controller: friendly`
(740.1.a, relatif à la source — une Legend est contrôlée par son siège).

**⚖️ n°4 — lire le lieu du fait à la détection, sans champ.**
- **Option A (recommandée)** : `BoardPopulation` gagne un paramètre de Location EXPLICITE (un
  index de Battlefield) à côté d'`atSourceLocation`, fourni par le détecteur depuis le fait ; le
  refus `zone:role:event_param` tombe pour un déclencheur et **reste** pour un `conditional` de
  résolution (359.3.e) — là le fait est loin, et `eventInstanceId` (1.52) ne nomme pas un Battlefield.
- Option B : porter le Battlefield sur `PendingTrigger`. Refusé : un schéma pour une lecture que
  la 383.2.a fait à la détection.

## Ce qui existe, `fichier:ligne`

- `Game/Effect/EffectExecutor.php:898, :1590` (`dealDamage()`) ; `Game/Action/*` (le Deal, la 417) ;
  `Game/Layers/LayersResolver.php` (`friendlyGrants()` `#chaque-ami`, `#pas-le-carton-du-lieu`) ;
  `Game/Play/PermissionRestrictions` `#les-deux-boards` (le balayage à réemployer pour Void Gate) ;
- `Game/Play/TargetRequirement.php:237` (`$maximum`, 132), `:250` (`$sameLocation`) ;
  `Service/GameSetup/RiftboundTargetChoice` (`remaining`, `target:{rang}:done`) ;
  `Game/Action/Ready` (415, le point de passage unique de `be_readied`, task-100) ;
- `Game/Replacement/DeathReplacements.php:71` (`applicableFor()`), `ReplacementVerb.php:38-55` ;
  `Game/Action/Kill.php` (`isReplaced()` `#linterception`) ; `Game/Delayed/DelayedWindow.php:38`,
  `DelayedQuantifier.php:21` ; `Service/GameSetup/DelayedAbilityShape.php:79` ;
  `Boardgame.php:1894` (`delayedAbilities()`), `expireDelayedAbilities()` (317.2.c) ;
  `Game/Play/CostResolver.php:403-451` et `EntryStateResolver.php:155-185` (les deux lecteurs de
  passive retardée — le modèle du troisième) ;
- `Service/GameSetup/ExistenceConditionShape.php:54-93` (`#la-zone-nest-pas-le-board`, le refus
  nommé), `TriggerConditionShape` (118), `TriggerListener.php` (`#la-condition`),
  `Game/Effect/Condition/CountMatches.php`, `BoardPopulation.php`, `CountComparison.php` ;
  `Game/Trigger/TriggerAmplifier.php` (122 — la comparaison « *here* » au Battlefield du fait).

## Tranches

- **T1 — le Bonus Damage** : `BonusDamage` (trois sources), `dealDamage()` le consulte, la passive
  retardée du Tome ; tests par source, la somme (714), le par-cible (715.2), le zéro (715.4). Annie
  Fiery, Void Gate, Ravenborn Tome entrent.
- **T2 — `ready N` et « *that battlefield* »** : `minimum` sur `TargetRequirement`, le rang à N
  réponses ; la Location du fait dans `TriggerConditionShape`. Dark Child, Sona, Might of Demacia
  entrent.
- **T3 — le Replacement retardé** : `DelayedAbilityShape` lit la troisième sorte,
  `DeathReplacements` la consulte, la séquence de verbes. Highlander et Tactical Retreat entrent,
  Unlicensed Armory descend sur `would_instead:die:optional`.
- **T4 — la mesure** : `make effects-coverage` (OGS doit rendre **0 refusée**), **la couverture PAR
  SET** (ADR 0074 §4 — le tableau des cinq Sets, avant/après), les deux paires CPU (Lux/Garen la
  référence, **11-19 / 18 369** ; `Annie Proving Grounds` / `Yi Proving Grounds`, la paire qui joue
  Annie Fiery, Highlander, Aspirant's Climb), `make db-e2e`, `make js-e2e`, somme close des neuf.

## Sortie attendue

OGS **0 refusée** sur 24. Corpus : 514 → 506 refusées au plus (Unlicensed Armory descend d'une
couche sans entrer). Le dossier publie le tableau par Set, la paire CPU qui joue une entrante, et les
quatre écarts nommés : le Replacement optionnel (Armory, avec The Boss), 715.4.a sans site, un Bonus
dérivé sans occupant, l'ordre « retardé avant passive » comme convention.

## Mesures

**Livrée le 2026-09-22**, en quatre tranches, sur la branche `worktree-agent-task-142` (base
`98b05dad`). Les quatre ⚖️ sont tranchés en **option A**, comme Raulnet l'avait confirmé d'avance.

<a id="couverture-142"></a>
### La couverture — `make effects-coverage`, avant et après

```bash
make effects-coverage
```

| | avant (`98b05dad`) | après | écart |
|---|---|---|---|
| jouables avec effet | 109 | **111** | **+2** |
| exécutables sans effet | 557 | **564** | **+7** |
| **refusées** | **514** | **505** | **−9** |
| déclencheurs neutralisés | 4 | 4 | 0 |

<a id="couverture-par-set-142"></a>
### La couverture PAR SET (ADR 0074 §4) — le premier relevé de l'ordre par Set

```bash
cp ../../../var/set-coverage.php var/set-coverage.php   # script de mesure, non suivi
docker compose exec -T php php var/set-coverage.php     # écrit var/set-coverage.json
```

| Set | Cartes | Jouables | Exécutables | Refusées avant | **Refusées après** |
|---|---|---|---|---|---|
| **OGS Proving Grounds** | 24 | 8 → **9** | 12 → **15** | 4 | **0** |
| OGN Origins | 353 | 42 → 42 | 169 → **173** | 142 | **138** |
| SFD Spiritforged | 287 | 22 → 22 | 148 → 148 | 117 | **117** |
| UNL Unleashed | 288 | 20 → **21** | 131 → 131 | 137 | **136** |
| VEN Vendetta | 228 | 17 → 17 | 97 → 97 | 114 | **114** |

**OGS est à ZÉRO**, ce que la task promettait. SFD et VEN ne bougent d'aucune carte : les quatre
motifs fermés n'ont aucun occupant chez elles, et c'est la mesure et non une supposition.

<a id="somme-close-142"></a>
### La somme close — NEUF entrantes, une DESCENTE, et une DIXIÈME que le cadrage ne nommait pas

| Carte | Set | Avant | Après |
|---|---|---|---|
| `Annie, Fiery` (ogs-001-024) | OGS | `unsupported_ability: static:bonus_damage_modifier` | **ENTRANTE** |
| `Dark Child - Starter` (ogs-017-024) | OGS | `unsupported_field: ready.amount` | **ENTRANTE** |
| `Highlander` (ogs-020-024) | OGS | `unsupported_node: delayed:replacement` | **ENTRANTE** |
| `Might of Demacia - Starter` (ogs-023-024) | OGS | `unsupported_node: conditional:existence:zone:role:event_param` | **ENTRANTE** |
| `Ravenborn Tome` (ogn-032-298) | OGN | `unsupported_node: delayed:applied:modifier:attribute:bonus_damage` | **ENTRANTE** |
| `Sona, Harmonious` (ogn-073-298) | OGN | `unsupported_field: ready.amount` | **ENTRANTE** |
| `Void Gate` (ogn-296-298) | OGN | `unsupported_ability: static:bonus_damage_modifier` | **ENTRANTE** |
| **`Targon's Peak` (ogn-289-298)** | OGN | `unsupported_field: delayed:applied:ready.amount` | **ENTRANTE — non nommée au cadrage** |
| `Tactical Retreat` (unl-175-219) | UNL | `unsupported_node: delayed:replacement` | **ENTRANTE** |
| `Unlicensed Armory` (ogn-023-298) | OGN | `unsupported_node: delayed:replacement` | refusée **une couche plus bas** — `unsupported_ability: would_instead:die:optional` |

**`Targon's Peak` est un gain de la T2 que le cadrage n'avait pas vu** : « *When you conquer here,
ready 2 runes at the end of this turn* » écrit son `ready 2 runes` dans l'écriture **NICHÉE** de la
390.2 (`delayed_ability`), donc son refus portait le préfixe de la capacité retardée. Le compte de
désignations étant lu par le compilateur d'effet et non par le lecteur de retardée, elle est entrée
sans une ligne de plus — **9 entrantes pour 8 annoncées**.

**Les détails de refus qui ont bougé**, et le seul qui MONTE est la descente d'`Unlicensed Armory` :

| Détail | avant | après |
|---|---|---|
| `unsupported_ability:static:bonus_damage_modifier` | 2 | **0** |
| `unsupported_field:ready.amount` | 2 | **0** |
| `unsupported_field:delayed:applied:ready.amount` | 1 | **0** |
| `unsupported_node:delayed:applied:modifier:attribute:bonus_damage` | 1 | **0** |
| `unsupported_node:delayed:replacement` | 3 | **0** |
| `unsupported_node:conditional:existence:zone:role:event_param` | 1 | **0** |
| `unsupported_ability:would_instead:die:optional` | 4 | **5** |

<a id="cpu-142"></a>
### Les paires CPU contre CPU — 30 parties, graines 1..30, `APP_ENV=prod`

```bash
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=3G bin/console riftbound:game:measure \
    --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=3G bin/console riftbound:game:measure \
    --deck1="Annie Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
```

<a id="la-reference-a-bouge"></a>
**⚠️ LA PAIRE DE RÉFÉRENCE A BOUGÉ, et c'est attendu plutôt qu'un défaut** : le cadrage annonçait
« *inchangé 11-19 / 18 369* », or `Lux Proving Grounds` joue **`Void Gate`** et `Garen Proving
Grounds` joue **`Might of Demacia - Starter`** — DEUX entrantes sur la paire de référence. Le
cadrage avait posé la question (« *à vérifier en T1 : si c'est l'OGN et non la starter…* ») : la
réponse mesurée est que les deux Legends starter des decks Proving Grounds sont bien les
impressions **OGS**, résolues en `ogs-017-024` et `ogs-023-024`.

| | Lux / Garen avant | Lux / Garen **après** | Annie / Garen avant | Annie / Garen **après** |
|---|---|---|---|---|
| Victoires | 11 / 19 | **10 / 20** | 0 / 30 | **0 / 30** |
| Pas au total | 18 369 | **18 621** | 14 249 | **17 336** |
| Demi-tours (min/max/moy/σ) | 17 / 33 / 21.8 / 4.0 | **17 / 33 / 22.1 / 4.0** | 17 / 22 / 19.1 / 1.4 | **17 / 24 / 19.6 / 1.9** |
| Cartes jouées | 1 061 | **1 078** | 830 | **878** |
| Terminées | 30/30 | **30/30** | 30/30 | **30/30** |
| Gels | 0 | **0** | 0 | **0** |

**Combien de fois chaque entrante a résolu**, lu sur la table des effets :

| Effet résolu | Lux/Garen avant → après | Annie/Garen avant → après | Ce que ça dit |
|---|---|---|---|
| `ready` | 38 → **38** | 38 → **325** | `Dark Child - Starter` (Annie) tire « *ready 2 runes* » à chaque Ending Step, **deux désignations par départ** : +287 |
| `deal_damage` | 129 → **133** | 73 → **76** | le Bonus Damage ne change pas le NOMBRE de Deals, il change leur MONTANT — l'écart est celui d'une partie qui diverge |
| `draw` | 329 → **337** | 71 → **71** | `Might of Demacia - Starter` pioche 2 quand la 383.2.a.1 est vraie, et **ne part plus du tout** quand elle est fausse |
| `delayed` | 42 → **42** | 37 → **37** | aucune des deux paires n'inscrit de Replacement retardé : `Highlander` est dans `Yi Proving Grounds`, hors mesure |
| `create_object` | 229 → **230** | 226 → **229** | dérive de partie |
| `kill` | 50 → **52** | — | dérive de partie |

**Aucune ligne de Bonus Damage n'est comptée séparément**, et c'est une limite de l'outil nommée
plutôt que contournée : `riftbound:game:measure` compte des **effets résolus**, et un Bonus Damage
n'est pas un effet — c'est un nombre ajouté à un Deal (713). Ce qui l'atteste est la divergence des
deux paires, `Void Gate` étant posée au Board dès le montage.

<a id="la-paire-du-cadrage-est-impossible"></a>
**⚠️ ÉCART AU CADRAGE : `Annie Proving Grounds` / `Yi Proving Grounds` NE SE MONTE PAS**, et c'est
**antérieur à cette task** — vérifié en rejouant la commande sur `98b05dad`, qui rend le même refus :

```
"Yi Proving Grounds" has no Champion Legend to place in the Legend Zone.
```

La cause est la **liste** (`yi_proving_grounds.txt` nomme `Master Yi, Wuju Bladesman` en Legend et
`Master Yi, Honed` en Champion), qu'aucune ligne de cette task ne touche. La seconde paire est donc
**`Annie Proving Grounds` / `Garen Proving Grounds`**, qui couvre QUATRE entrantes sur neuf —
`Annie, Fiery` ×2, `Dark Child - Starter`, `Void Gate` et `Might of Demacia - Starter`. **Aucune
paire du corpus ne joue `Highlander` ou `Tactical Retreat`** : la première n'est que dans
`Yi Proving Grounds`, la seconde dans aucune liste.

<a id="batteries-142"></a>
### Les batteries

| Commande | Résultat |
|---|---|
| `make test` | **3 549 tests, 60 651 assertions, OK** (3 notices PHPUnit préexistantes) |
| `make stan` | **No errors** |
| `make cs` | propre |
| `make db-e2e` | **8/8 états montés** (`attaque-cible`, `capacite-offerte`, `cible-attendue`, `defausse-attendue`, `equipement-offert`, `main-phase-runes`, `marchand-bouge`, `move-et-showdown`) |
| `make js-e2e` | **68 passed** (10,1 min) |

<a id="hors-perimetre-142"></a>
### Ce qui reste HORS PÉRIMÈTRE, nommé

| Ce qui reste dehors | Refus | Ce qui le débloquerait |
|---|---|---|
| le Replacement **OPTIONNEL** (371.2) — `Unlicensed Armory`, `The Boss` ×3, `Altar of Blood` | `would_instead:die:optional` (5 cartes) | une **file de décisions demandées AVANT le Cleanup**, que le Cleanup relirait sans s'interrompre (task-124 T3) — le rang de pile de `The Boss` (`ogn-269`) |
| **715.4.a** — « *replaced or reduced* » | aucun site | `prevent_damage` n'a pas de handler ; l'ordre prévention/bonus n'a rien à ordonner |
| **715.3** — le Bonus au montant à RÉPARTIR d'un split | `deal_damage.distribution` | `Volibear, Furious` est au rang de pile de la task-145 |
| un **Bonus Damage DÉRIVÉ** | `bonus_damage:amount:{kind}` | zéro occupant |
| un Bonus posé sur les sorts de l'**adversaire** | `bonus_damage:sourceController:enemy` | zéro occupant |
| une **PRÉSENCE** bornée au lieu du fait | `zone:role:event_param:presence` | le même champ sur `UnitExists` ; zéro occupant |
| un `conditional` de **RÉSOLUTION** qui nomme le lieu du fait | `conditional:existence:zone:role:event_param` | zéro occupant depuis cette task — le refus reste écrit, parce que là le fait est loin |
| l'ordre « **retardé avant passive** » (370.2) | — | une **CONVENTION nommée** et non une règle : la 370.2 laisse le contrôleur choisir, et aucun plateau du corpus ne cumule les deux (mesuré — une seule passive de mort compile, `Zhonya's Hourglass`, et aucune liste ne la joue avec `Highlander` ni `Tactical Retreat`) |
| un `ready N` dont le nombre est **DÉRIVÉ** | `ready:amount:{kind}` | zéro occupant |
| un « *up to N* » **et** un montant sur le même `ready` | `ready:determiner:up_to:amount` | zéro occupant |
| un Replacement retardé **sans liaison**, sur un **autre événement**, ou qui vise sa **SOURCE** | `delayed:replacement:{unbound,…,{verbe}:target:self}` | zéro occupant chacun (392 pour le dernier) |

<a id="journal-des-agent-142"></a>
### Journal des `.agent`

**Aucun schéma ne monte**, ce que le cadrage annonçait et que les quatre tranches ont tenu : le
Bonus Damage se relit (363) ou vit dans `ChainItem::$choices` (opaque par contrat), les N
désignations d'un `ready` vivent sous `target:{rang}:{ordinal}` comme en 132, un Replacement retardé
est une RECETTE de `delayedAbilities` (1.38) et « *that battlefield* » est lu à la détection sans
qu'aucun `PendingTrigger` ne le porte.
