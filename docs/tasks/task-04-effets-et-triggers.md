# Task 04 — Exécuteur d'effets et Triggered Abilities

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Dépend de : 03. Débloque : 05 (morts, triggers de mort), 06 (combat). La décision
d'architecture est tranchée — voir ci-dessous.**

> **Tranches 1 et 2 livrées le 2026-08-13** — l'exécuteur, les paliers 1-2, les premiers Spells, la
> fenêtre de Reactions, `riftbound:effects:coverage`, puis les **Triggered Abilities** une fois la
> grammaire du sujet mergée. Ce fichier garde sa spécification telle quelle, et l'état de ce qui est
> fait est en bas — « Ce que la tranche 1 a livré », puis « La tranche 2 est livrée ».
>
> Deux décisions de Raulnet ont cadré la tranche : le périmètre s'arrête aux **3 sorts mesurés**
> plutôt que d'embarquer le producteur de cibles, et **`[Hidden]` est ignoré** plutôt que de rendre
> sa carte injouable (811.3), la mécanique partant en roadmap comme écart nommé.

## Objectif

Un Chain Item qui résout produit ses effets ; une condition remplie déclenche les
Triggered Abilities ; la résolution est atomique. À la fin : les Spells du corpus dont les
effets sont couverts se jouent réellement, et tout effet non couvert est **nommé**, jamais
sauté en silence.

## Références

- Guideline §50 (Triggered), §51 (Activated), §52 (Resolution atomique), RFT-GAME-011/012.
- Règles : 338 (Execute), 340 (Resolve), 382 (ordonner les déclenchements simultanés),
  408-444 (le vocabulaire des Game Actions : Draw 413, Exhaust 414, Ready 415, Recycle
  416, Deal 417, Heal 418… — la cible de tout mapping d'effets).
- `docs/PROJECT_GUIDELINES.md` : déterminisme, vocabulaires fermés, offline/runtime.
- `.agent/lua.md` (couche décrite, jamais implémentée) et `.agent/ai.md` (« l'optimiseur
  utilise des effets PHP pré-compilés, PAS les scripts Lua »).

## La décision : d'où viennent les effets exécutables — TRANCHÉE (Raulnet, 2026-08-12)

Trois conceptions coexistaient dans la documentation :

| Option | Pour | Contre |
|---|---|---|
| (a) Interpréter le **CardAst** à runtime | Déjà là : 100 % du corpus compilé, vocabulaire fermé (`EffectDictionary`), déterministe, une seule source de vérité | Le CardAst a été conçu pour l'analyse ; certains nœuds sont descriptifs plus qu'exécutables |
| (b) **Lua** par carte (`.agent/lua.md`) | Extension sans toucher au PHP | Zéro script écrit, sandbox à construire, et l'optimiseur ne l'utilisera de toute façon pas |
| (c) **PHP pré-compilé** par carte | Rapide, simple | Recopie à la main ce que le CardAst sait déjà — deux sources de vérité qui divergeront |

**La décision retenue** : (a) avec le squelette de (c) — un `EffectExecutor` qui mappe
chaque `effectId` du vocabulaire fermé (`draw`, `deal`, `heal`, `exhaust`, `ready`,
`recycle`, `burn`, `kill`…) vers une opération PHP sur le `Boardgame`, et qui **lit
l'arbre CardAst** de la carte pour savoir quoi appeler avec quels arguments. **Le CardAst
est la source unique** ; le PHP est le dictionnaire d'exécution, un handler par
`effectId`, jamais un handler par carte. Lua reste ce que `.agent/lua.md` annonce : le
mécanisme d'extension **futur** pour ce que le vocabulaire fermé n'exprime pas — rien à
construire tant qu'aucune carte ne l'exige. `RiftboundActivatedAdds` a déjà pris ce
chemin pour `add_resource` et sert de précédent.

## Existant

| Quoi | Verdict |
|---|---|
| Artefacts CardAst (`Resources/Knowledge/CardAst/*.json`, non suivis — `riftbound:ast:generate` d'abord) | **Conserver** : l'entrée de l'exécuteur si (a) est retenu. L'exécuteur ne parse jamais du texte. |
| `AbilityShapeClassifier` — classe déjà Static/Triggered/Activated/Replacement/SpellEffect | **Conserver** : la détection des Triggered (§50 : When/At/The first time) est un fait **compilé**, pas une regex runtime. |
| Tâches nommées vides : `BeginningEffects`, `EndingEffects` (« game effects take place ») | **Mettre à jour** : les brancher sur l'exécuteur — c'est exactement ce qu'elles attendaient. |
| `AwaitingKind::Target` (355.8), `Choice` (355.3), `OrderTriggers` (382) | **Mettre à jour** : gagnent leurs producteurs ici, chacun le jour où un effet du périmètre l'exige. |
| Journal `AstDiscardJournal` / discipline SILENT_DISCARD du pipeline | **Conserver le principe, le transposer** : voir « couverture » ci-dessous. |

## Spécification

### 0. La fenêtre de Reactions arrive ICI, avec les Spells (amendement 2026-08-13)

La task-03 a établi, règlement en main, qu'une Unit finalisée résout immédiatement (337.2,
359.2) : la fenêtre de Reactions n'existe qu'avant la résolution d'un **Spell** (359.3.c).
C'est donc cette tâche — le premier Spell jouable — qui donne son producteur à
`AwaitingKind::Reaction`, avec ses deux moitiés (contrat task-07) : le chemin humain
(`awaiting: reaction`, le Pass dans `legalActions`, chaque Pass = un pas consigné) et la
politique CPU `pass_always`. Le cycle FEPR de `ChainProcess` (task-02) l'attend.

### 1. Resolution atomique (§52, RFT-GAME-012)

`EffectExecutor::resolve(ChainItem)` termine **tout** l'effet avant que quoi que ce soit
d'autre ne soit traité. Les triggers levés pendant la résolution sont collectés, pas
résolus : ils deviennent des Outstanding Tasks (382) une fois la résolution finie. Un
effet en cours ne crée jamais de pas d'`advance` — sauf s'il exige une décision (cible,
mode) qui n'a pas pu être prise à la finalisation ; ces cas se recensent dans le corpus
avant d'être codés.

### 2. Triggered Abilities

- Le moteur émet des événements internes nommés (vocabulaire fermé, dérivé de ce que les
  triggers du corpus écoutent réellement — recenser d'abord). **Internes** : consommés par
  le détecteur de triggers dans le même pas, jamais persistés ni exposés — ce ne sont pas
  les `events[]` que §12.12 interdit.
- Détection : condition remplie → l'ability va sur la Chain comme Pending (même processus
  que jouer, §51) ; plusieurs simultanées → `order_triggers` si un choix existe.
- Le Front et l'IA ne déclenchent jamais rien (RFT — le moteur détecte, §50).

### 3. Couverture mesurée, jamais devinée

Le pendant runtime de `report-gaps` : chaque `effectId` du dictionnaire est `exécutable`
ou `écarté nommément`. Une commande (suggestion : `riftbound:effects:coverage`, même
famille que `riftbound:kpi:coverage`) croise le vocabulaire avec les handlers écrits et
publie le reste — jamais un handler silencieusement absent qui ferait d'une carte jouée
une carte à moitié résolue. Un Chain Item dont un effet n'est pas couvert **refuse de se
jouer** (code de refus dédié, ex. `effect_not_executable`) plutôt que de résoudre
partiellement : la carte reste injouable et le rapport dit pourquoi.

### 4. Ordre d'extension

1. Effets à cible unique évidente et opération déjà portée par `Boardgame`/actions
   existantes (draw, channel, recycle, exhaust, ready) ;
2. `deal`/`heal` — exigent le suivi des dégâts sur `CardInstance` (préalable posé ici,
   consommé par task-05 et 06) ;
3. cibles à choisir (355.8) → producteur `target` ; modes (750) → `choice` ;
4. triggers (When/At), puis 382.

Chaque palier élargit la liste des cartes jouables — mesurable par la commande de
couverture, corpus entier, à chaque palier.

## Décisions ouvertes ⚖️

- Le vocabulaire des événements internes : à dériver du recensement des triggers du corpus
  (les artefacts CardAst les portent) — montrer le recensement avant de figer l'enum.

## Critères d'acceptation

- Un Spell réel du corpus (choisi avec Raulnet dans le palier 1) se joue de bout en bout ;
  un Spell hors périmètre est refusé avec `effect_not_executable`, jamais résolu à moitié.
- Un trigger réel se déclenche par le moteur seul et passe par la Chain.
- La commande de couverture tourne sur tout le corpus et son chiffre figure dans la
  roadmap (« N cartes jouables / 1 180 artefacts »).
- Atomicité testée : un effet qui lève un trigger termine avant que le trigger n'entre en
  file.

## Hors périmètre

Les morts et le Victory Check (task-05 — le suivi des dégâts est posé ici, ses
conséquences non) ; le combat (task-06) ; les Replacement Effects et Passive/Static
continus (`LayersResolver` — les écarter nommément dans la roadmap avec ce qui les
débloque) ; toute exécution Lua.

---

## Ce que la tranche 1 a livré (2026-08-13)

### Les chiffres, mesurés par `make effects-coverage`

```
1180 cartes du corpus : 3 jouables avec effet, 30 exécutables sans effet, 1147 refusées.

  motif                 cartes   en tête
  targeting_effect      24       deal_damage ×21, ready ×3
  unsupported_ability   740      triggered ×361, activated ×159, static ×131, additional_cost ×50
  unsupported_effect    62       kill ×13, move ×11, return ×10, counter ×5
  unsupported_keyword   224      accelerate ×39, deflect ×37, shield ×22, ambush ×21
  unsupported_node      97       choose ×32, modifier ×24, cost_gated ×8, conditional ×6
```

La liste jouable est de **neuf cartes** : six unités et trois sorts (`Progress Day`,
`Premonition`, `Consult the Past`, qui piochent). `targeting_effect` est la ligne au meilleur
rapport travail/gain — ses quatre handlers sont déjà écrits, et 24 cartes s'ouvrent d'un coup le
jour où la 355.8 a un producteur.

### Les critères d'acceptation

| Critère | État |
|---|---|
| Un Spell réel du corpus se joue de bout en bout | ✅ `GameSessionPlaySpellTest` — `Consult the Past`, sur le chemin HTTP, en trois pas |
| Un Spell hors périmètre est refusé avec `effect_not_executable` | ✅ même fichier, `422` avec le code fermé |
| La commande de couverture tourne sur tout le corpus, chiffre en roadmap | ✅ `riftbound:effects:coverage` + `make effects-coverage` |
| Atomicité testée | ⚠️ **structurelle, pas mesurée** — `EffectExecutor::execute()` ne rend jamais la main, mais aucun trigger n'existe pour le prouver. Le test viendra avec la tranche 2 |
| Un trigger réel se déclenche par le moteur seul | ❌ **tranche 2** |

### La décision ouverte, refermée par le corpus

Le vocabulaire des événements internes n'a **rien à inventer** : les artefacts CardAst portent
déjà `trigger.events[]`, tiré d'un `EventDictionary.json` fermé de 48 entrées. Le recensement,
à valider avec Raulnet avant d'écrire l'enum de la tranche 2 — 581 nœuds `triggered` sur
550 cartes, **34 événements distincts** :

```
205 card_played · 72 conquered · 58 gains_attacker_designation · 53 held · 46 permanent_killed
 43 move_completed · 25 gains_defender_designation · 14 beginning_phase_started · 11 combat_won
 10 cleanup_started · 10 chosen · 10 became_empowered · 9 unit_readied · 6 unit_stunned
  5 card_discarded · 5 recycle · 5 attach · 4 became_mighty · 4 main_phase_started
  3 ability_activated · 3 might_changed · 2 unit_buffed · 2 showdown_started · 2 combat_ended
  2 banish · 1 chacun : left_board, card_seen_while_looking, buff_spent, reveal, card_hidden,
    draw, returned, burn, combat_opened
```

**`card_played` à 205 est le point d'entrée évident**, et c'est aussi celui que la tranche 1 rend
déclenchable : elle est le premier code qui *joue* réellement une carte.

### Trois défauts que la tranche a trouvés plutôt qu'introduits

1. **`AwaitingKind::producers()` avait dérivé.** Son docblock annonçait un test qui n'existait pas,
   et la task-03 y a ajouté un producteur (`pay`) sans l'y déclarer. `AwaitingKindProducerTest`
   comble le trou, dans les deux sens.
2. **`RiftboundPlayableCardsTest` ne mesurait pas ce qu'il annonçait.** « Exactement cinq unités »
   était vérifié sur une main de cinq cartes choisies. Le balayage du corpus entier remplace la
   coïncidence par une mesure.
3. **`RiftboundTurnEngine::outstanding()` lisait « un item est Pending »** là où la 336 et la 310.2
   disent « une Chain existe ». Indiscernable jusqu'ici ; avec un sort qui *lingers*, un
   `[Reaction]` joué sur le tour adverse aurait laissé ce tour piocher en plein état Closed.

### Ce qui reste, nommé

- **la tranche 2** : les Triggered Abilities, la 382, et l'atomicité enfin mesurable ;
- ~~**jouer une `[Reaction]` dans la fenêtre** (338.1.a) : la règle est là, l'offre de paiement
  depuis un état Closed ne l'est pas — `RiftboundMainPhaseView` ne la construit que pour la Main
  Phase~~ — **livré par la task-12, tranche 1 (2026-08-14)**, et la vue n'était pas à écrire : elle
  ne consultait déjà pas la phase, seulement son nom le prétendait. Elle s'appelle
  `RiftboundSeatOffer` et la fenêtre *filtre* son offre par `[Reaction]`. Détail dans
  `.agent/roadmap.md`, entrée `reaction` ;
- **la mécanique `[Hidden]`** (811.1.c Hide, 811.1.d les restrictions, 811.6) : écartée nommément
  en roadmap, avec ce qui la débloque ;
- **le producteur de cibles** (355.8), qui vaut 24 cartes sans un handler de plus.

---

## La tranche 2 est livrée (2026-08-13)

La grammaire a suivi (`TriggerNode.subject`, schéma 2.150, commit `8ae9a24`), et le signal convenu
est arrivé : `RiftboundEffectCompilerTest::test_a_trigger_is_refused_while_the_artifact_does_not_carry_its_subject`
a rougi. Le plan gardé plus bas a été réécrit tel quel, branché sur `subject`.

### Les chiffres, mesurés

Le compilateur réel, sur les 1 180 artefacts :

```
1180 cartes : 37 exécutables (3 avec un effet de résolution), 1143 refusées.

  motif                     cartes   en tête
  unsupported_ability         382    activated ×162, static ×131, additional_cost ×50
  unsupported_keyword         224    accelerate ×39, deflect ×37, shield ×22
  unemitted_event             161    conquered ×29, permanent_killed ×26, move_completed ×19
  unsupported_node            154    choose ×38, modifier ×33, cost_gated ×18
  unsupported_effect           91    return ×17, kill ×15, move ×11
  unsupported_trigger          75    logic ×22, filters ×19, role:self ×10
  targeting_effect             29    deal_damage ×23, ready ×5
  trigger_subject_unknown      26    unrecorded/any ×25, any/unrecorded ×1
  unsupported_field             1    channel.target ×1
```

**Le motif qui bouge est `trigger_subject_unknown` : 133 cartes → 26.** Il ne compte plus « aucun
déclenchement n'est lisible » mais « celui-ci vient d'une clause dont la grammaire a jeté la
restriction » — un trou de pipeline tarifé dans `report-gaps`, pas une limite du moteur.

| Mesure | Avant | Après |
|---|---|---|
| cartes **jouables** | 9 | **11** (`Cloud Drake`, `Yordle Explorer` entrent) |
| cartes qui **écoutent** | 0 | **4** |

Les quatre écoutantes sont `Cloud Drake` (383.4.a, `object: self`), `Grove of the God-Willow`
(`location: here`), `Lady of Luminosity - Starter` et `Yordle Explorer` (`object: filtered`). Deux
d'entre elles ne sont **pas** jouables et n'ont pas à l'être : un battlefield et une Legend sont
posés par le montage.

### Les critères d'acceptation

| Critère | État |
|---|---|
| Un trigger réel se déclenche par le moteur seul | ✅ `GameSessionTriggerTest` — le Hold de `Grove of the God-Willow`, sans qu'on demande rien à personne |
| Atomicité mesurée | ✅ les déclenchements sont **collectés** pendant le pas et posés sur la Chain à la fin, jamais résolus en cours de route |
| 382 / l'ordre entre joueurs | ✅ 383.3.d.1, dérivé de l'ordre du tour — l'autre moitié (383.3.d) est un écart nommé, voir plus bas |

### Ce que la tranche a trouvé plutôt qu'introduit

1. **La 337.2 dit « *that item* », et le code résolvait le plus récent.** Indiscernable jusqu'ici, et
   plus du tout : quand la 444 arrête un pas entre `begin()` et `complete()`, un déclenchement
   détecté à ce moment-là se pose **au-dessus** de la carte qui attend. `PlayCard::complete()`
   retirait alors la capacité en croyant retirer l'unité, sans qu'une ligne ne plante.
   `ChainProcess::resolveImmediate()` est la correction, et elle cite la règle mot pour mot.
2. **`RiftboundPlayableCardsTest` mesurait toujours sa propre réponse.** Son balayage « du corpus
   entier » mettait `self::PLAYABLE` en main : il serait devenu rouge si une des neuf avait cessé
   d'être jouable, et **vert** si une dixième l'était devenue — ce qui est exactement arrivé, deux
   fois. Il lit désormais les identifiants dans la base. C'est le même défaut que celui que la
   tranche 1 reprochait à la task-03, reproduit une couche plus loin.

### Les écarts assumés

- **383.3.d — l'ordre à l'intérieur d'un même siège.** La règle en fait un choix du joueur ; ce
  moteur ordonne par la lecture des zones puis par le rang de la capacité. Le producteur qui le
  fermerait est `AwaitingKind::OrderTriggers`, et il n'est observable qu'à partir de deux capacités
  d'un même siège faisant des choses différentes — aucune partie de cette tranche n'en produit.
- **Une carte à moitié comprise n'écoute pas**, même si son déclenchement est impeccable
  (`RiftboundEffectCompiler::listeners()` `#ecoute`). Six cartes sont écartées par ce seul contrôle,
  et aucune n'est atteignable aujourd'hui — ce sont des unités et un gear qui ne sont pas jouables.
- **Les zones qui écoutent** sont la Base, la Legend Zone et les battlefields. La Champion Zone et
  le Trash sont dehors : la 383.2.c.1 fait dépendre l'écoute de la zone où la capacité est active, et
  l'artefact ne dit pas encore laquelle.

---

## L'état d'avant, gardé pour le plan (2026-08-13)

Le recensement des 34 événements a été **validé par Raulnet**, et la tranche a démarré dessus. Elle
s'est arrêtée sur un défaut du **pipeline CardAst**, pas du moteur de partie.

### Le cas, vérifié mot pour mot

| Carte | Texte imprimé |
|---|---|
| `Cloud Drake` (ven-048-166) | « When you play **me**, draw 1. » |
| `Yordle Explorer` (sfd-100-221) | « When you play a card **with Power cost 🌈🌈 or more**, draw 1. » |

Leurs nœuds `triggered` sont **identiques au byte près** — mêmes `events`, même
`reference: {role: controller}`, `filters: []` pour les deux — avec **zéro diagnostic** et un
`_unparsedContext` vide. Un moteur qui les croit fait piocher `Cloud Drake` à *chaque* carte jouée
par son contrôleur, au lieu d'une fois en entrant sur le plateau (383.4.a, une **Play Effect**).

Le défaut a été trouvé par le test de bout en bout, pas par lecture : `Grove of the God-Willow`
(« when you hold **here** ») partait **deux fois**, une par battlefield tenu, faute que le nœud
porte sa localité.

### L'ampleur, mesurée

**380 déclenchements sur les 520** dont `filters` est vide portent dans leur texte une restriction
que le nœud ne représente pas :

| Forme perdue | Combien |
|---|---|
| « When **I** … » (auto-référence) | 171 |
| « When you play **me** » (383.4.a) | 147 |
| « **here** » (localité) | 44 |
| « When you play **this** » | 13 |
| « play a X **with / that costs** » | 5 |

C'est exactement le piège que `docs/CARDAST.md` décrit — structurellement valide, sémantiquement
faux — et il est **invisible aux trois rapports de santé**, puisque rien n'enregistre la perte.

### Ce qui a été livré, et ce qui a été retiré

**Livré : le diagnostic**, décision de Raulnet du 2026-08-13. `GameEvent` (le vocabulaire fermé des
deux événements dont le fait se produit déjà), le contrôle de représentabilité d'un déclenchement
dans `RiftboundEffectCompiler`, et trois motifs de refus que la couverture compte :

```
trigger_subject_unknown   133 cartes   card_played ×117, held ×16
unemitted_event           160 cartes   conquered ×29, permanent_killed ×25, move_completed ×19
unsupported_trigger        68 cartes   logic ×22, filters ×19, role:self ×10, role:none ×8
```

Les 361 refus opaques `unsupported_ability: triggered` sont devenus des refus **nommés**, chacun
pointant vers un chantier distinct.

**Retiré : toute la machinerie qui n'avait plus d'entrée** — le détecteur de déclenchements,
l'émission d'événements et sa file sur `Boardgame`, `ChainItem::sourceAbilityIndex` (le schéma reste
en 1.9), et les branches de finalisation et de résolution d'une capacité. Elles étaient écrites et
correctes ; les garder aurait été du code que rien n'exécute, ce que ce dépôt refuse ailleurs
(« une valeur sans producteur lève plutôt que de figurer dans un `match` qui ne s'exécute jamais »).
Elles se réécrivent en une heure le jour où la grammaire suit — ce document dit comment.

### Ce qui débloque la tranche 2 — **fait**

**Un chantier de pipeline, pas de moteur** : `TriggerClauseParser` doit représenter le **sujet** du
déclenchement dans `trigger` — « me » (383.4.a), « this », « here » (localité), et le filtre de
carte des cinq derniers cas. Avec sa discipline habituelle : mesure sur tout le corpus avant/après,
les trois rapports de santé, et un site `AstDiscardJournal` si une branche continue de consommer
sans représenter.

Le test `RiftboundEffectCompilerTest::test_a_trigger_is_refused_while_the_artifact_does_not_carry_its_subject`
**rougira** ce jour-là, et c'est le signal convenu que la tranche 2 peut reprendre.

> **Livré le 2026-08-13** (schéma 2.150, commit `8ae9a24`). Le test a rougi comme annoncé ; il porte
> désormais le nom de ce qu'il vérifie encore — qu'un artefact **antérieur** au champ est refusé —
> et la tranche 2 est écrite. Voir la section du haut.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le grain d'un refus mesuré, et les déclenchements bloqués par la grammaire — déménagé de `.agent/moteur.md`

**Mesuré (2026-08-16)** : les refus passent de **1 133 à 1 107**, `unemitted_event` de **136 à
103**, la liste jouable de **12 à 24** sur un plateau vide (15 → 27 avec une unité). Sept cartes ne
changent pas de camp mais de **motif** : leur déclencheur devient inerte et une *autre* capacité les
refuse (`unsupported_ability` 382 → 388, `trigger_subject_unknown` 30 → 31), ce qui est le
comportement voulu — un refus plus profond est un refus plus juste. Le cas 3 est inchangé, tête pour
tête.

> **Refermé le 2026-08-13** : la grammaire a livré `TriggerNode.subject`, puis le moteur a repris.
> Cette section garde le diagnostic parce qu'il est la meilleure illustration du piège que
> `docs/CARDAST.md` décrit — structurellement valide, sémantiquement faux, invisible aux trois
> rapports — et parce que les 26 cartes qui restent refusées le sont encore pour cette raison.

**Le CardAst ne disait pas de QUOI un déclenchement parle**, et c'est ce qui a arrêté la tranche 2.
`Cloud Drake` (« *when you play **me*** ») et `Yordle Explorer` (« *when you play a card **with
Power cost 🌈🌈 or more*** ») produisent des nœuds `triggered` **identiques au byte près**, avec zéro
diagnostic et `_unparsedContext` vide. Les croire ferait piocher le premier à chaque carte jouée au
lieu d'une fois en entrant.

Mesuré : **380 déclenchements sur les 520** dont `filters` est vide portent une restriction que le
nœud ne représente pas — 171 « *When I …* », 147 « *When you play me* » (les Play Effects de la
383.4.a), 44 « *here* », 13 « *When you play this* », 5 filtres de coût.

- [x] **Le diagnostic est livré** (décision Raulnet, 2026-08-13) : `GameEvent` (les deux événements
      dont le fait se produit déjà — 353 et 469.2), le contrôle de représentabilité dans
      `RiftboundEffectCompiler`, et trois motifs que `riftbound:effects:coverage` compte —
      `trigger_subject_unknown` **133**, `unemitted_event` **160**, `unsupported_trigger` **68**.
      Les 361 refus opaques `unsupported_ability: triggered` sont devenus des refus nommés.
- [x] **La machinerie a été retirée**, et c'est la même décision : détecteur, émission d'événements,
      file sur `Boardgame`, `ChainItem::sourceAbilityIndex`, branches de finalisation et de
      résolution d'une capacité. Écrites, correctes, et sans aucune entrée — donc du code mort.
      `docs/tasks/task-04` garde le plan pour les réécrire.
- [x] **Ce qui débloque — FAIT (2026-08-13, agent Opus supervisé, commit `8ae9a24`)** :
      `TriggerNode.subject`, **requis**, schéma 2.150 — `object: self|filtered|any|unrecorded` +
      `location: any|here|unrecorded`, le vocabulaire fondé sur la taxonomie de la 383.4 elle-même
      (383.4.a.4 : « Abilities that trigger when ANOTHER object is played are not considered Play
      Effects » — cette phrase EST l'axe `self`/reste). **530 des 623 déclenchements** du corpus
      portent désormais leur restriction ou son absence explicite ; les 93 restants sont tarifés
      dans `report-gaps` (site `TriggerClauseParser::subjectRestriction`, le plus cher jamais
      instrumenté). Diff corpus purement additif, unresolved/unparsed à zéro, 1 139 tests verts.

      **Découverte payée au passage, à ne pas reperdre** : le parseur posait bien le reste de la
      clause dans `_unparsedContext`, mais `AstAssembler` ne recopiait jamais ce champ dans
      l'artefact — `report-unparsed` lisait donc un champ structurellement vide et annonçait zéro
      sur un corpus qui jetait ~300 restrictions. **D'autres nœuds peuvent avoir le même trou**
      (un champ produit par un parseur que l'assembleur ne recopie pas), et rien ne le détecte
      aujourd'hui.
- [x] **La tranche 2 est reprise et livrée (2026-08-13).** Le compilateur lit `subject` au lieu de
      refuser en bloc, et la machinerie retirée a été réécrite depuis le plan : `EmittedEvent`, la
      file transitoire de `Boardgame` (jamais sérialisée, un test l'affirme), les deux émetteurs
      (`PlayCard::begin()` pour la 353/419.1, `ScoreHolds` pour la 469.2), `RiftboundTriggerDetector`,
      `ChainItem::$sourceAbilityIndex` (schéma **1.10**), et la FEPR d'une capacité —
      finalisation par le moteur, fenêtre de Reactions, résolution sans qu'aucune carte ne bouge.

      **Mesuré** : `trigger_subject_unknown` passe de **133 cartes à 26**, la liste jouable de
      **9 à 11** (`Cloud Drake` et `Yordle Explorer` entrent), et **4 cartes écoutent** — les deux
      précédentes plus `Grove of the God-Willow` (un battlefield) et `Lady of Luminosity - Starter`
      (une Legend), qui ne sont pas jouables et n'ont pas à l'être.

      **Un défaut trouvé au passage, et il valait la tranche** : la 337.2 dit « *that item* resolves
      immediately », et `PlayCard::complete()` résolvait le plus récent. Les deux réponses
      coïncidaient tant que rien ne posait d'item pendant qu'une carte attendait son paiement (444) ;
      depuis les déclenchements, une unité payée en deux temps faisait quitter la Chain à la
      **capacité** posée au-dessus d'elle, en silence. `ChainProcess::resolveImmediate()` corrige.

### La fenêtre de Reactions, et pourquoi elle est arrivée avec les sorts — déménagé de `.agent/moteur.md`

- [x] `reaction` (309.1.a) — **producteur écrit par la task-04, tranche 1.** Un **sort** finalisé
      *lingers* sur la Chain (359.3) et la 359.3.c ouvre la fenêtre : chaque siège passe Priority à
      son tour (338.1.b, 339.2), chaque passe est un pas et une décision consignée, et quand tous
      ont passé la Chain résout (339.1, 340) — un pas de moteur, sans journal, puisque personne n'a
      choisi. Les deux moitiés du contrat task-07 sont là : le chemin humain (`chain:pass_priority`,
      offert par le moteur et **composé** par l'écran depuis la 5.5, `#plus-de-legalactions`) et la
      politique CPU **`pass_always`**, dont le nom est un aveu et non une stratégie
      (`PassAlwaysPolicy` `#aveu`).

**Pourquoi `reaction` est arrivée avec les sorts et pas avant — à lire une fois pour ne pas le
réimplémenter de travers.** La 337.2 fait résoudre un **Unit** ou un **Gear** *dès sa finalisation* :
les étapes 2 (Execute) et 3 (Pass) de la FEPR sont sautées, personne ne reçoit Priority, et jouer
une unité **est un seul pas**. La 359.2 le dit depuis l'autre bout — « *A Permanent leaves the Chain
and becomes a Game Object* ». La fenêtre appartient aux **sorts**, et c'est pour ça qu'elle n'a pas
pu naître une tranche plus tôt.

**Un défaut que ce producteur a révélé, et qu'il faut ne pas reperdre** :
`RiftboundTurnEngine::outstanding()` lisait « un item est **Pending** » là où la 336 et la 310.2
disent « une **Chain existe** ». Les deux réponses coïncidaient tant qu'un permanent résolvait dans
son propre pas ; avec un sort qui reste Finalized pendant la fenêtre, elles divergent, et un
`[Reaction]` joué sur le tour adverse (813.1.c.1) aurait laissé ce tour piocher sa carte en plein
état Closed — sans que rien ne plante.

La dernière suppose l'ordre des déclenchements d'un même siège (383.3.d), dont **aucune paire
n'existe au corpus** — ce n'est donc plus `LayersResolver` qui manque mais une carte qui pose la
question. Une valeur sans producteur **lève** plutôt que de figurer dans un `match` qui ne
s'exécute jamais. L'attente `choice`, elle, porte **trois** questions et cite la règle de celle qui
est ouverte : la 422.1.a (une carte de la main), la 383.3.b (un coût de base) et la 355.3 (un mode). `AwaitingKindProducerTest`
vérifie les deux sens depuis la task-04 — le test que `producers()` annonçait sans qu'il existe, et
dont l'absence avait laissé `pay` dériver hors de la liste pendant toute une tranche.
