# Task 185 — UNL, rangs 164 à 177 : de Safety Inspector à Ivern, Friend to All

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 15 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, septième task)**, part au merge de la 184. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

Cette task est **celle des Bird, Cat, Dog et Poro** : cinq textes nomment cette famille de tags, et
deux en lisent la **couverture** (le compte de tags distincts parmi ses unités, dérivé une fois par
Friendship à la 180).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Safety Inspector | 164 | unité | `unsupported_node` | `for_each:reference:each_player` | Kennen Draft |
| Shadow's Call | 165 | sort | `targeting_effect` | `choose:filter:lacksKeywordIds` | Lux Infinite 1, Lux Infinite Combo |
| Stalking Wolf | 166 | unité | `unsupported_ability` | `additional_cost:mandatory:kill:action` | — |
| Starhound | 167 | unité | `targeting_effect` | `return:filter:tags` | — |
| Undying Loyalty | 168 | sort | `unsupported_node` | `cost_modifier:condition:unrecorded` | — |
| Ashe, Focused | 169 | unité Champion | `targeting_effect` | `choose:filter:no_type` | Azir Emperor Of The Sands, Kennen Draft, Lux Infinite Combo, Lux Infinite 1 |
| Atakhan | 170 | unité | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` | Ambessa Fox And Wolf |
| Sacrifice | 173 | sort | `unsupported_ability` | `additional_cost:mandatory:kill` | Leblanc Tempo Primer, Lux Infinite Combo, Lux Infinite 1 |
| Shard of Undoing | 174 | gear | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` | — |
| Ivern, Friend to All (×2) | 177 | unité Champion | `unsupported_node` | `choose_option:chosen_option:grant_tag` | — |

Dix textes, onze impressions ; six sont jouées par une liste de référence.

## 1. Safety Inspector — « *You may spend 3 XP as an additional cost to play me. When you play me, each player must kill one of their units. If you paid my additional cost, you don't kill a unit this way.* » (356.2.b, 730.2, 411.1, 303.2.a, 356.4.f.1)

Un coût optionnel en XP (183, Conscription) et un Play Effect accompli **par chaque joueur** sur ses
propres unités (411.1, dans l'ordre du tour 303.2.a — la forme de `EachSeatMayInstruction`, 171,
mais **obligatoire** : chaque siège choisit, aucun ne peut décliner s'il a une unité), avec une
exemption du contrôleur sous « if you paid » (`foldPaidCostCondition`, 169). Une liste.

## 2. Shadow's Call — « *Choose a friendly unit without [Temporary]. Give it [Temporary]. Draw 2.* » (816, 816.1.b, 477.2.a)

Un filtre de cible **par absence de mot-clef** (`lacksKeywordIds` : le filtre par présence existe,
l'absence manque) et l'octroi de `[Temporary]` — un mot-clef **déclenché** (816.1.b) accordé par un
effet : relever si `KeywordsResolver` sait rendre un Temporary accordé visible au déclencheur du
début de Beginning Phase. Deux listes (les Lux Infinite).

## 3. Stalking Wolf — « *[Ambush]. As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You may play me to its battlefield (even if you don't have other units there).* » (822.1.b, 822.1.c, 822.3, 356.2.a.1, 355.10.c)

Un coût obligatoire qui désigne (117) avec un filtre de **tags** ; puis une **destination
additionnelle** dérivée de l'objet du coût (le lieu de l'unité tuée — Forgotten Signpost, 180),
offerte même sans unité (ce que la 822.1.b n'autoriserait pas : « *where you control Units* ») — la
permission de la carte s'ajoute à celle d'Ambush (822.3.a). La destination se choisit aux choix, le
coût se paie après : relire 355 et 357 pour l'ordre (l'unité est encore là au moment du choix).

## 4. Starhound — « *When you play me, return a Bird, Cat, Dog, or Poro from your trash to your hand.* » (355.10.a, 129)

Le Return depuis le Trash existe (129, `PlaceInZone`) ; le filtre par **liste de tags** (« l'un de
ces quatre ») manque — `return:filter:tags`. Écrire le filtre pour X tags (`TagVocabulary`, 113).

## 5. Undying Loyalty — « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro. Play a unit with cost no more than [2] and no more than [A] from your trash, ignoring its cost.* » (356.4, 356.4.b, 355, 206, 128.6)

Une remise **conditionnée par le choix de cible** (la cible est choisie à l'étape des choix, 355,
avant le paiement, 357 — la remise lit donc le tag de la cible choisie), et un jeu depuis le Trash
sans coût, filtré par le coût imprimé (206) en Energy **et** en Power (`Heedless Resurrection`,
183, ouvre le filtre par coût). Le Trash est Public, donc la carte est une cible (355.10.a).

## 6. Ashe, Focused — « *When you play me, choose an opponent. They reveal their hand. Choose a card revealed this way and banish it. When they hold, return it to their hand (even if I'm no longer on the board).* » (424.3.a, 427, 390.5, 383.4.d.2.b, 355.10.a)

Révéler la main (97), choisir **une carte de n'importe quel type** dans la main révélée
(`choose:filter:no_type` : le choix sans filtre de type manque), la bannir (427), et poser un
**déclencheur retardé lié** (390.5) sur le prochain Hold de cet adversaire (383.4.d.2.b : le Hold
d'un joueur) qui rend la carte — **même si Ashe a quitté le Board** : le lien survit à sa source
(`banishedBy` de la 170 marque la carte ; le retour est une instruction retardée, 160). Quatre
listes — la carte qui déplace le plus de graines.

## 7. Atakhan — « *You may kill a friendly unit as an additional cost to play me. If you do, I cost [1] less for each Energy it costs and [Order] less for each Power it costs. [Ganking]. When I attack, the defender must kill one of their units here.* » (356.2.b, 356.4.b, 206, 810, 411.1)

Un coût optionnel qui désigne (126) dont la **remise est dérivée de l'objet du coût** (le coût
imprimé de l'unité tuée, 206, par composante — Energy et Power, 356.4.c). Puis un déclencheur
d'attaque dont l'action est accomplie **par le défenseur** sur ses unités au lieu (411.1, la forme
de Safety Inspector n°1). Une liste.

## 8. Sacrifice — « *[Reaction]. As an additional cost to play this, kill a friendly [Mighty] unit. Draw 2 and channel 1 rune exhausted.* » (356.2.a.1, 707, 412)

Un coût obligatoire qui désigne (117) avec un filtre **Mighty** (707 : une description, « 5+
Might », déjà au dictionnaire — relever si le filtre de coût sait lire une description). Channel
existe (412). Trois listes.

## 9. Shard of Undoing — « *The first time a friendly unit dies during your Beginning Phase each turn, each opponent must kill one of their units.* » (383.1, 383.1.b, 315, 411.1)

Un déclencheur ordinal (« the first time », 383.1 — `ordinal` au registre, 75) **borné à une
phase** (la Beginning Phase du contrôleur, 315 : la phase d'un fait au registre, écrite par la 180
pour Shadow Watcher) ; 383.1.b : plusieurs morts simultanées, le contrôleur en choisit une comme
déclencheur. L'action par chaque adversaire : n°1.

## 10. Ivern, Friend to All — « *As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird, Cat, Dog, and Poro.* » (148, 477.1.a, 471.2, 194.1.c)

Un **choix d'option au jeu** (148) dont l'effet est un **tag accordé à la source** (477.1.a, couche
Trait — la 149 sait poser un trait ; le tag choisi est mémorisé : schéma, le modèle de The List,
183), puis un Score conditionnel sur la **couverture complète** des quatre tags (le compte de
Friendship, 180, comparé à 4). Le Score par effet existe (Renata, 167 : un Gain 194.1.c).

## Ce qui existe (fichiers)

- le coût qui désigne (117, 126), `foldPaidCostCondition` (169), `EachSeatMayInstruction` (171) ;
- `TagVocabulary` (113), la couverture de tags (180), la couche Trait (149) ;
- `PlaceInZone` (129), `revealHand` (97), `banishedBy` (170), `DelayedInstruction` (160) ;
- `[Ambush]` (42 / 110), `AlternatePlayCost` (179), `ignoresCost` (135) ;
- `TurnLedger` (`ordinal`, 75 ; la phase, 180), `KeywordsResolver` ;
- `OptionChoiceShape` (148), le Score par effet (167).

## Tranches

- **T1 — les coûts qui désignent** : Sacrifice (n°8), Stalking Wolf (n°3), Atakhan (n°7), Safety
  Inspector (n°1).
- **T2 — les tags** : Starhound (n°4), Undying Loyalty (n°5), Shadow's Call (n°2), Ivern (n°10).
- **T3** — Ashe (n°6), Shard of Undoing (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Lux Infinite Combo` / Garen et
  `Lux Infinite 1` / Garen (Shadow's Call, Ashe, Sacrifice — `-d memory_limit=2G`), `Kennen Draft` /
  Garen (Safety Inspector, Ashe), `Ambessa Fox And Wolf` / Garen (Atakhan), `Leblanc Tempo Primer` /
  Garen (Sacrifice) ; 0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`,
  `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 186.

## Sortie attendue

−10 textes UNL (11 impressions). Schéma probable (le tag choisi d'Ivern) — un numéro, un ADR. Aucun
⚖️ : chaque carte suit une règle lue.

## Livrée

Worktree `agent-ad321a5996dfd1dbf` (branche `worktree-agent-ad321a5996dfd1dbf`), **opus-moteur**, 2026-10-06, sur
`main` `f57da3ee` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `f57da3ee` avant toute chose).
**Neuf textes entrent sur dix, dix impressions : UNL refusées 54 → 44** ; couverture 204 / 883 / 250 → **206 / 891 /
240** ([`#couverture-185`](#couverture-185)). **Schéma d'état 1.81 → 1.82** (le lieu du tué, le tag gagné, la fenêtre
d'une capacité liée — [ADR 0117](../adr/0117-schema-1-82-le-lieu-du-tue-et-le-tag-choisi.md)), CardAst inchangé (2.168) ;
quatre artefacts réécrits par la grammaire (écart 6). Commits `a4f12def` (T1), `6df5c0ab` (T2), `b8414c85` et `4c769be2`
(T3), `08c6948c` et `6960a5fa` (T4, les deux gels que la mesure a trouvés), puis T4-T5. **Un texte garde son refus nommé** — `Undying Loyalty` (écart 1).

- **T1 — les coûts qui désignent.** `Sacrifice` : `is_mighty` est la borne de Might de la 708 (`MightBound::mighty()`, lue
  sur la Might courante — `RiftboundEffectCompiler` `#une-cible-mighty`), que la population du coût garde. `Stalking Wolf`
  : « *a Bird, Cat, Dog, or Poro* » est une disjonction (`TargetRequirement::$anyTags`, `#lun-de-ces-tags`) ; « *You may
  play me to its battlefield* » garde la Location de l'objet tué à la finalisation (822.3.a — `ChainItem`
  `#le-lieu-du-tue`, `CardAdditionalCost` `#vers-le-lieu-du-tue`). `Atakhan` : les deux remises par composante lues sur le
  coût IMPRIMÉ de l'unité tuée (356.4.b / 356.4.c / 206 — `CardAdditionalCost` `#le-cout-de-lobjet-tue`) ; « *the
  defender must kill one of their units here* » est désigné par l'adversaire à la Location de la source (411.1, 462 —
  `EffectStep` `#les-adversaires-designent`, `EachSeatDesignation` `#ici`). `Safety Inspector` : « *each player must kill
  one of their units* » s'écrit comme `Cull the Weak`, et « *If you paid my additional cost, you don't kill a unit this
  way* » exempte le contrôleur selon la décision de l'étape 2 (356.4.f.1 — `EffectStep` `#le-controleur-exempte`). Les
  trois lectures « *must* » de la grammaire (une par carte) sont devenues UNE (`tryParsePlayersMustActOnOneOfTheirs()`),
  le performeur en `source`. `Starhound` entre par la même disjonction de tags.
- **T2 — les tags.** `Shadow's Call` : « *without [Temporary]* » exclut un mot-clef imprimé OU accordé
  (`TargetRequirement::$lacksKeyword`, lu par `KeywordsResolver`) ; l'octroi de `[Temporary]` existait. `Ivern, Friend to
  All` ×2 : un mode par option dont le pas porte SA valeur (`OptionChoiceShape` `#ivern`), `GainTagInstruction` pose le tag
  sur la source (`CardInstance` `#les-tags-gagnes`), et tout lecteur de tags l'entend — le Score de la couverture se lit
  par les quatre existences que la grammaire écrivait déjà.
- **T3** — `Ashe, Focused` : « *choose an opponent* » désigne un JOUEUR (la grammaire omettait `playerRole`) ; la capacité
  liée « *When they hold, return it to their hand* » est INSCRITE par sa génératrice (390.5 — `RiftboundEffectCompiler`
  `#la-capacite-liee`), sa fenêtre dure tant que la carte reste bannie (`DelayedWindow` `#tant-quelle-reste-bannie`), elle
  part au Hold d'un adversaire seul (`DelayedInstruction` `#par-un-adversaire`) et rend la carte depuis le Bannissement.
  `Shard of Undoing` : le rang « *the first time … during your Beginning Phase* » est borné à une phase du tour de son
  contrôleur (`TriggerListener` `#pendant-ta-phase`), et « *each opponent must kill one of their units* » est désigné par
  l'adversaire (T1).
- **T4 — la mesure** ([`#cpu-185`](#cpu-185)).
- **T5 — la documentation** ci-dessous et le [relevé d'UNL restant](#unl-restant-185) pour la 186.

### Écarts au cadrage, nommés

1. **`Undying Loyalty` n'entre pas** (`cost_modifier:condition:unrecorded`, inchangé) — « *This costs [2] less if you
   choose a Bird, Cat, Dog, or Poro* » : la grammaire PERD la condition (`DynamicCostReductionParser` la journalise), et
   elle porte sur la cible d'un pas POSTÉRIEUR (le `play` du Trash, désigné à l'étape 2, 355.10.a). Il faudrait (a) une
   condition `matches_filter` liée en avant au pas `play` (un nœud CardAst neuf : la liaison est posée après le
   modificateur), (b) une remise de la carte jouée dont la condition lit la cible figée de l'item à l'étape 3 (356.4.b ;
   `CostResolver` évalue aujourd'hui une condition sur la SOURCE, sans l'item). Zéro liste de référence.
2. **`Stalking Wolf` : l'offre n'est pas étendue.** La permission « *to its battlefield* » est lue là où la 822.3 retire
   la case (822.3.a) ; à l'offre, la case est déjà donnée par `[Ambush]` tant que l'objet désigné y est (822.1.b — le
   Kill se paie à l'étape 4, 357.2). Une carte qui porterait cette permission SANS Ambush serait offerte moins que son
   texte — zéro occupant.
3. **« *the defender* » est l'adversaire.** La grammaire écrit `source: opponent` : en Duel (462, 464.2.c.2), le Defender
   d'un Combat où la source attaque est l'adversaire de son contrôleur. Un Mode à plus de deux sièges demanderait un rôle
   `defender` lu sur le Combat.
4. **`Atakhan` : l'offre chiffre la forme déclarée au prix NU.** Personne n'est mort tant que la carte est en main, donc
   la remise ne s'applique qu'au paiement — un siège qui ne couvre pas le prix plein ne voit pas la forme déclarée. Moins
   que la carte, jamais plus.
5. **La capacité liée d'`Ashe` vit dans une fenêtre nommée par sa ZONE** (`while_target_banished`) : la seule zone qu'une
   capacité liée du corpus atteigne. Une liée qui suivrait un autre geste garderait son refus ; c'est là qu'il faudrait
   stocker la zone d'arrivée sur l'entrée (ADR 0117).
6. **Artefacts réécrits par la grammaire (4)** : `Safety Inspector`, `Shard of Undoing`, `Atakhan` (le performeur en
   `source`, la forme de `Cull the Weak`) et `Ashe, Focused` (`playerRole: opponent` sur le choix du joueur). Aucun autre ;
   aucun déplacement de couverture hors de ces dix impressions (OGN, OGS, SFD, RAD, VEN identiques carte à carte).
7. **Les numéros relus** : tous existent ; plusieurs ne sont pas la règle qui décide — la **708** (« *is Mighty as long
   as its Might is 5 or greater* ») et non la 707 pour `Sacrifice`, la **430** (Channel) et non la 412 (le titre « *Types
   of Actions* ») ; la **133.8.a** (les tags) et non la 129 (« *Back Side* ») pour `Starhound` ; la **822.3.a** pour
   `Stalking Wolf` ; la **356.4.c** (une remise par composante) et la **462 / 464.2.c.2** pour `Atakhan` ; la **390.5.a /
   390.5.c.1** pour `Ashe`. La 148 du cadrage d'`Ivern` est `Gear` : c'est le numéro de la TASK de `OptionChoiceShape`. 183,
   169, 171, 97, 170, 160, 113, 180, 149, 42, 110, 179, 135, 75 et 167 sont des numéros de TASK.
8. **Le relevé d'entrée** était celui du cadrage : aucune des onze impressions n'était entrée ni n'avait changé de refus.
9. **Onze impressions annoncées, dix comptées** : `Ivern, Friend to All` ×2 et huit uniques.
10. **Premier gel trouvé par la mesure, corrigé** (`Lux Infinite Combo`, graine 11) : `Promising Future` faisait jouer
    `Sacrifice` sans unité amie [Mighty] — un coût additionnel OBLIGATOIRE qui désigne sans candidate —, et l'item restait
    Pending sans que rien puisse le payer. Un sort joué par un effet n'est désormais pas joué quand ce coût est impayable
    (204.2.a / 419.3.c, `RiftboundLimitedSpellReader`), la garde que l'offre de la main posait déjà.
11. **Second gel trouvé par la mesure, corrigé** (`Leblanc Tempo Primer`, huit graines) : l'unité tuée pour payer
    `Sacrifice` (`Ekko, Recurrent`, `Glasc Mixologist`) partait en Deathknell PENDANT le paiement ; deux départs du même
    siège demandaient l'ordre de la 383.3.d avant que le paiement soit fini, et personne ne finissait la carte. Ce qui part
    pendant qu'une CARTE est jouée attend sa finalisation (357 / 383.3, `Boardgame` `#une-carte-en-cours-de-jeu`). La même
    impasse attendait tout coût de Kill sur une unité à Deathknell (`Cruel Patron`) : aucune partie mesurée ne l'avait vue.
12. **La couche 477.1 n'a toujours pas de producteur général** : seul le gain d'un tag par sa source est écrit
    (`GainTagInstruction`) ; « *I gain that tag* » d'une autre cible garde un refus nommé (`modifier:trait:grant_tag:target`).

<a id="mesures"></a>
## Mesures

<a id="releve-185"></a>
### Le relevé d'entrée — `main` `f57da3ee`, avant toute ligne de code

`make effects-coverage` : **204 / 883 / 250** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 99, SFD 45 / 243 / 0, **UNL 39 / 195 / 54**, VEN 21 / 119 / 97. Les onze
impressions du cadrage portent exactement les refus du tableau du relevé.

<a id="couverture-185"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`f57da3ee`) | 204 | 883 | 250 |
| après | **206** | **891** | **240** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 99 | 6 / 42 / 99 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 39 / 195 / 54 | **41 / 203 / 44** |
| VEN | 21 / 119 / 97 | 21 / 119 / 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **10 lignes changent**, les dix impressions entrées
(`Shadow's Call` et `Sacrifice` avec effet de sort, les huit autres sans). Aucune autre.

<a id="cpu-185"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur `6960a5fa`, « avant » REJOUÉ dans le worktree sur le code de `f57da3ee` (`git checkout f57da3ee --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`, artefacts et index régénérés, puis
`git checkout HEAD -- …` et régénération), base de la stack du worktree (`var/measure185.sh`, non suivi). Les cartes
jouées sont lues au journal `session_decisions` (gestes `play:` acceptés).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune | identique — aucune carte de la task |
| Lux Infinite Combo / Garen Proving Grounds | 0-30, 22 127, 1 438 | **0-30, 22 976, 1 671** | 20 (longueurs) | `Sacrifice` jouée dans les 30 parties, `Shadow's Call` dans 29, `Ashe, Focused` dans 25 |
| Lux Infinite 1 / Garen Proving Grounds | 1-29, 27 052, 1 654 | **0-30, 26 053, 1 785** | 23, dont la 10 (victoire → défaite) | `Shadow's Call` dans les 30 parties, `Sacrifice` dans 28 (les graines 4 et 25 : `Shadow's Call` seule) |
| Kennen Draft / Garen Proving Grounds | 7-23, 17 702, 1 002 | **7-23, 17 702, 1 002** | aucune | ni `Safety Inspector` ni `Ashe` n'est jouée en 30 parties |
| Ambessa Fox And Wolf / Garen Proving Grounds | 14-16, 17 977, 836 | **15-15, 17 896, 838** | 4, 14 (défaite → victoire), 27 et 28 (victoire → défaite) | `Atakhan` joué dans 12 parties, dont les quatre déplacées |
| Leblanc Tempo Primer / Garen Proving Grounds | 6-24, 18 184, 1 031 | **6-24, 18 701, 1 192** | 14, dont 3, 8, 27 (→ victoire) et 4, 25, 28 (→ défaite) | `Sacrifice` jouée dans 27 parties, dont les quatorze déplacées |

**0 gel sur 180 parties** (30/30 terminées partout) — après DEUX correctifs que la mesure a trouvés (écarts 10 et 11). Le
motif de la requête de cartes compte aussi `unl-175` et `unl-176` (hors task) : ils ne sont cités ici pour aucune graine.

**Les gardes** : `make test` **4 172** verts (3 notices PHPUnit, les mêmes qu'à la base ; +11 : onze dans
`UnleashedRanksHundredSixtyFourToHundredSeventySevenTest`), `make test-suites-check` (4 172), `make stan`, `make cs-check`,
`make moteur-check`, `make docs-check`, `make adr-index`, `make js-check`, `make js-test` (287), `make db-e2e` et
`make js-e2e-full` : **99 passés** (24,4 min), aucun rouge.

<a id="unl-restant-185"></a>
### Le relevé d'UNL restant, par rang — pour la 186 (après la T3, 44 impressions refusées)

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 13 | Lotus Trap | `unsupported_effect` | `double:attribute:none` |
| 17 | Square Up | `unsupported_ability` | `additional_cost:repeat:discard` |
| 20 | Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` |
| 45 | Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` |
| 50 | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` |
| 51 (×2) | Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` |
| 83 | Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` |
| 86 | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` |
| 89 (×2) | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| 101 | Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` |
| 118 (×2) | Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` |
| 138 | The List | `unsupported_node` | `name_tag` |
| 139 | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| 142 | Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost:than_the_designated` |
| 144 | Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` |
| 146 | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| 148 | Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` |
| 168 | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| 181, 226 (×3) | Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` |
| 182 | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| 186 | Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` |
| 191, 231 (×3) | Wuju Master | `unsupported_ability` | `static:level:target:each` |
| 192 | Alpha Strike | `unsupported_field` | `deal_damage.distribution` |
| 196 | Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` |
| 198 | Moonfall | `targeting_effect` | `choose:unrecorded_restriction` |
| 199, 235 (×3) | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| 200 | Mirror Image | `unsupported_node` | `become_copy_of:source` |
| 205 | Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` |
| 206 | Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` |
| 208 | Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` |
| 210 | Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` |
| 211 | Forgotten Library | `unsupported_node` | `conditional:then:predict` |
| 213 | Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` |
| 214 | Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` |
| 215 | Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` |

Les rangs 13 à 148 sont les refus nommés des tasks précédentes du plan, 168 celui de cette task (écart 1) ; la 186
commence au rang 178.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — dix ancres au présent : `14` `#la-borne-mighty`, `#le-lieu-du-tue` et
  `#le-cout-de-lobjet-tue`, `10` `#lun-de-ces-tags` et `#sans-ce-mot-clef`, `07` `#la-capacite-liee`, `16`
  `#pendant-ta-phase` et `#pendant-un-paiement`, `05` `#le-tag-choisi`, `11` `#chacun-des-siens` ; `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.82** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#le-tag-gagne` (un tag gagné n'est dessiné nulle part) et
  `#la-capacite-liee-attend` (aucune marque pour la carte qu'Ashe a bannie) ; zéro ligne de JS ;
- ADR 0117 ; `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
