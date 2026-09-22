# Task 142 — OGS à ZÉRO : le Bonus Damage (712-715), « *ready N runes* » (415, 355.9.a.1), le Replacement RETARDÉ (390.3, 370) et « *that battlefield* » (383.2.a) — quatre cartes de Proving Grounds et leurs cinq compagnes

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
  troisième** (`.agent/moteur.md#une-capacite-retardee`, « *demande un point d'interception AVANT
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
(`.agent/moteur.md#le-replacement-optionnel`, une file de décisions AVANT le Cleanup).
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
