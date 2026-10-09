# Task 81 — `cost_gated` : un coût de base NON standard, et « *you may pay X to Y* » EN RÉSOLUTION

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, TROISIÈME task du plan 9 (après la 80) — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Trois ⚖️ avec recommandation,
un quatrième tranché par la règle.** Zéro JS/CSS ; **le schéma Boardgame monte d'une valeur**
(`suspended.stage`, T2).

**⚖️ CONFIRMÉS par Raulnet le 2026-09-06 (les recommandations, option A partout où une option est nommée).** Chaîne validée : 74 → 75 → 76 → 79 → 80 → 81 → 82, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

`cost_gated` est le nœud « *[payer un coût] : [faire quelque chose]* », et le backlog le compte sous
**quatre lignes à obstacle unique** qui sont **deux** chantiers :

| ligne (`main e57ca3c8`) | première | seul obstacle | ce que c'est |
|---|---|---|---|
| `unsupported_node: cost_gated:optional:kill` | 7 | 7 | un coût de base **optionnel** (383.3.a) dont le coût est un `kill` — « *When I conquer, you may kill a gear. If you do, buff me* » (Adaptatron) |
| `unsupported_node: cost_gated:optional:exhaust` | 5 | 5 | idem, `exhaust` — « *you may exhaust me to …* » |
| `unsupported_node: cost_gated:optional:resource:xp` | 3 | 3 | idem, « *you may spend 3 XP to …* » (Kha'Zix) |
| `unsupported_node: cost_gated` | 15 | 15 | un `cost_gated` **NICHÉ** dans une résolution — « *Deal 2 to a unit. Its controller may play this spell again for [A]* » (Dancing Grenade), « *Kill a friendly unit to give +[M]* » (Deathgrip), « *Pay any amount of Energy to [Add] that much* » (Ancient Henge) |

**Le premier chantier est une branche qui manque, mesurée d'avance** : la task-52 a écrit l'arrêt
`OptionalCost` (383.3.a, schéma 1.27) pour un coût en **ressources** (`CardCost`, énergie et Power —
`cost_gated:optional:resource:*` au compilateur `:1773-1797`), et le docblock `#cout-de-base-discard`
nommait déjà la suite : « *Les coûts que `ActivationCost` sait payer (`exhaust`, `kill`,
`spend_buff`) n'apparaissent ici QUE sur des capacités optionnelles … et gagneront leur branche le
jour où le ⚖️ n°1 s'ouvrira.* » Il s'est ouvert à la 52 ; la branche n'a pas suivi. `xp:{n}` est
payable depuis la 64 (730.2). **15 cartes, un site, des moyens de paiement qui existent tous.**

**Le second est un arrêt de plus** : un coût demandé **au milieu** d'une résolution (34 nœuds
`cost_gated` nichés au corpus, dont 15 au premier refus), que `.agent/moteur.md` nomme non payé
depuis la 19 — « *Ce qui reste NON payé de la 419.3 est le paiement en cours de résolution* ». Le
recensement des nichés, par coût :

| coût niché | cartes | exemple |
|---|---|---|
| `resource:energy:1:opt` | 6 | Swift Scout (« *pay 1 to hide … instead* » — un **Replacement**, hors périmètre), Diana Lunari (« *you may pay 1. If you do, Predict* ») |
| `resource:power:1:opt` | 6 | Dancing Grenade, Jhin Meticulous Killer |
| `exhaust:opt` | 5 | Void Burrower, Piltover Enforcer (« *you may exhaust me to ready a unit* ») |
| `power+exhaust:opt` | 3 | The Boss (« *pay [A] and exhaust me to …* ») — un Replacement aussi |
| `exhaust:mand`, `discard:mand`, `banish:mand`, `kill:mand`, `energy:mand` | 3 + 1 + 2 + 1 + 1 | **des SÉQUENCES lues comme des coûts** : « *Discard 1, then draw 2* » (Lunar Boon), « *Exhaust all friendly units, then deal 12* » (Unchecked Power), « *Kill a friendly unit to give +[M]* » (Deathgrip) — dans un SORT, la 135.2.b en fait des instructions, pas un coût (383.3.b ne parle que des déclenchées) |
| `banish:opt`, `spend_buff:opt`, `xp:2:opt`, `burn:opt`, `recycle:opt` | 2 + 1 + 1 + 1 + 2 | Reinforce, Wildclaw Shaman, Insightful Investigator, Shadow Order Disciple, … |

```
383.3.a.   If a Triggered Ability contains "you may" … the controller of its source will choose
           whether or not to perform the Triggered Ability during finalization.
357.2.     [les coûts non standard : la source paie avec elle-même — exhaust, kill, spend_buff]
730.2.     [l'XP se dépense]
135.2.b.   Instructions are a type of text that appears on spells and within abilities.
419.3.     Game effects may result in cards being played as part of their resolution.
```

## Mesure d'entrée (à rejouer)

Coverage et backlog **après la 80** ; les quatre lignes avec leurs cartes ; les 34 nichés par coût
et par **position** (`spell_effect` / `triggered` / `static`) — les `static` sont des Replacements
(« *would … instead* », 31 cartes en `replacement`) et sortent du périmètre ; les
`:mand` nichés relus **un par un** : lesquels sont une séquence (T3) et lesquels un vrai coût ; les
« *pay any amount* » (3 : Bullet Time, Ancient Henge, Hextech Anomaly) — un montant **variable**,
nommé hors périmètre ; `game:measure` Lux/Garen et **une paire qui porte `Adaptatron`, `Piltover
Enforcer` ou `Kha'Zix, Evolving Hunter`**.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:1610-1680`
  `triggeredBaseCost()` — `#cout-de-base-optional`, `#cout-de-base-discard` (la phrase citée
  ci-dessus) ; `:1773-1797` les refus `cost_gated:optional:resource:*` — **le site de T1** ;
- `src/Plugin/Riftbound/Game/Play/SuspensionStage.php:124-146` `OptionalCost` — « *payer ou
  renoncer, deux gestes composés* », `basecost:pay:` / `basecost:decline:` (`.agent/routing.md`),
  « *il s'ouvre TOUJOURS, même quand le pool couvre* » (⚖️ n°3 de la 52) ; `:63` `Resolution`
  (419.3) ; `Predict`, `Location` (73) — les arrêts qui **suspendent une résolution** ;
- `src/Plugin/Riftbound/Game/Play/ActivationCost.php` (ou le nom courant — `exhaust`, `kill`,
  `spend_buff`, 357.2, task-29 T2) ; `PlayCard::assertXpPayable()` (730.2, task-64) ;
  `paidWith[]` (`exhaust`, `kill`, `spend_buff`, `xp:{n}`) — **le vocabulaire est déjà servi** ;
- `src/Plugin/Riftbound/Game/Effect/EffectExecutor.php:203` `execute()` → `?int` (le rang où l'on
  s'arrête), `PlayCard::resumeResolution()` (`:1322`) ; `SuspendedResolution` (schéma 1.15) ;
- `src/Plugin/Riftbound/Game/Decision/OptionalCost/DeclinesOptionalCostsPolicy.php` — la politique
  CPU d'un coût optionnel : elle **décline toujours** et le dit ; elle répondra aussi à T2 ;
- `src/Plugin/Riftbound/Game/Action/Burn.php` (task-79) — le moyen de paiement de `burn:opt` ;
- `.agent/moteur.md` § « Une résolution SAIT S'ARRÊTER pour demander » (419.3) et la phrase « *Ce
  qui reste NON payé de la 419.3* » — **à réécrire au présent** en T2.

## Spécification — trois tranches, un commit chacune

### T1 — le coût de base OPTIONNEL non standard (383.3.a × 357.2) — 15 cartes, un site

1. **Tranché par la règle** : `triggeredBaseCost()` accepte un coût `exhaust` / `kill` / `spend_buff`
   / `resource:xp` **optionnel** exactement comme il accepte les ressources — le même arrêt
   `OptionalCost`, les mêmes deux gestes (`basecost:pay:` offert **seulement si la source peut
   payer** — une unité prête pour `exhaust`, un Buff pour `spend_buff`, l'XP marqué pour `xp` ;
   `basecost:decline:` toujours), le même `paidWith` en identifiants, le même `declines_optional_
   costs`. **Rien de neuf dans `SuspensionStage`**, aucun schéma : la 52 a posé l'arrêt, la 29 les
   moyens ; cette tranche les branche. Un coût `kill` **désigne** (« *kill a gear* », 355.8) : c'est
   `kill:not_self`, la forme que `activated_cost:kill:not_self ×3` refuse aussi — **⚖️ n°1** :
   **option A (recommandée)** — `kill:self` seul ici (la source se paie avec elle-même, 357.2), et
   « *kill a gear* » (Adaptatron, 6 des 7) refusé par son nom `cost_gated:optional:kill:other`,
   parce qu'un coût qui désigne demande un arrêt `Target` **avant** l'arrêt `OptionalCost`, deux
   questions imbriquées que rien ne pose aujourd'hui ; **option B** — les deux : refusée dans cette
   tranche, à rouvrir avec le chiffre (6 cartes).
2. Coverage : `cost_gated:optional:kill` 7 → N, `:exhaust` 5 → 0, `:resource:xp` 3 → 0, somme close.

### T2 — le coût EN RÉSOLUTION : « *you may pay X. If you do, Y* » — un arrêt de plus

3. **⚖️ n°2 — un `SuspensionStage::ResolutionCost`** (le HUITIÈME arrêt, schéma **+1**, ADR),
   rendu par `execute()` au rang du `cost_gated` niché, avec `detail = {stepIndex, source, cost}`
   (le reste-à-payer, la forme de `pay`) et **deux réponses** : `rescost:pay:{instance}` (offert si
   payable : le pool pour les ressources, la source pour `exhaust`/`kill:self`/`spend_buff`, l'XP,
   le Main Deck pour `burn`) et `rescost:decline:{instance}` — la forme d'`OptionalCost`, à un autre
   moment ; **décliner saute le `then`** et la résolution **continue** au rang suivant (la 359.3.e
   laisse tomber une instruction, elle n'arrête pas la carte). Politique CPU :
   `declines_optional_costs` répond aussi ici (le même aveu, le même nom). **Option B** — réutiliser
   `OptionalCost` avec un `stepIndex` : refusée, les deux arrêts ne se referment pas pareil (décliner
   un coût de base **retire** la capacité, 383.3.a.2 ; décliner ici **saute un pas**) et un `stage`
   existe pour le dire (`SuspensionStage` `#pourquoi-un-quatrieme`).
4. **⚖️ n°3 — le paiement d'un coût en ressources PENDANT une résolution** : le pool est vide en
   résolution (444 paie à la finalisation) — **option A (recommandée)** : le geste `rescost:pay:`
   paie **depuis les sources** par la 444.2.c (les `add:*` restent offerts pendant l'arrêt, et le
   CPU tape par `most_runes_ready` avant de répondre), exactement le chemin de « *le siège CPU tape
   d'abord et achève son paiement* » de la 42 ; **option B** : un pool réservé — refusée, rien ne
   le stocke. Le `pay` de la 444 n'est **pas** rouvert : c'est un `choice` de plus, pas un `pay`.
5. Occupants de T2, dans l'ordre du chiffre : `exhaust:opt` (5 : Void Burrower, Piltover Enforcer
   — « *you may exhaust me to ready a unit* », un `ready` ciblé derrière), `power:1:opt` (Dancing
   Grenade — « *play this spell again* », un `play` en résolution 419.3 : **le `then` reste refusé**
   par son nom si `play` l'est), `energy:1:opt` (Diana Lunari), `xp:2:opt`, `spend_buff:opt`,
   `burn:opt` (Shadow Order Disciple, avec la 79). Les **Replacements** (`static` : Swift Scout, The
   Boss, Altar of Blood) ne sont **pas** des résolutions : hors périmètre, nommés.

### T3 — les « coûts » qui sont des SÉQUENCES, et la mesure

6. **Tranché par la règle (135.2.b)** : un `cost_gated:mand` niché dans un `spell_effect` — « *Discard
   1, then draw 2* », « *Exhaust all friendly units, then deal 12* », « *Kill a friendly unit to give
   +[M] equal to its Might* » — est une **suite d'instructions**, pas un coût : le compilateur le
   **lit comme une `sequence`** `[coût, then]` quand `optional: false` et que l'hôte est un sort (les
   déclenchées gardent la 383.3.b). Une instruction qui échoue (rien à défausser) laisse tomber la
   suivante ? **Non** : la 359.3.e.5 laisse tomber **cette** instruction et continue — dire pourquoi
   « *If you do* » n'apparaît pas dans ces textes. `Deathgrip` (« *equal to its Might* ») demande
   une liaison de Might au look-back : le dire, ne pas forcer.
7. `game:measure` Lux/Garen graine par graine (attendu : identique) ; la paire de la mesure
   d'entrée : coûts optionnels **offerts** / **payés** (0 sous `declines_optional_costs`, c'est
   l'aveu) / **déclinés** ; et la même paire sous `best_score:uniform` si la 74 a donné un
   répondeur qui paie — sinon le dire.
8. Documentation : ce dossier ; `.agent/database.md` (schéma + ADR) ; `.agent/routing.md`
   (`choice` — une source de plus, `rescost:` ; `paidWith` inchangé) ; `.agent/moteur.md`
   (`SuspensionStage` huit arrêts ; la phrase « *NON payé de la 419.3* » réécrite au présent ; le
   tableau des `kind`) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close (15 + 15 + les séquences), schéma **+1**, `SuspensionStage`
**8**, listes de corpus, `make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make
db-e2e`, backlog.

## Hors périmètre — nommé

- **« *Pay any amount of X* »** (3 cartes) — un montant variable choisi par le joueur, un
  `choice` de nombre qu'aucun genre ne porte ;
- **un coût optionnel qui DÉSIGNE** (`kill a gear`, 6 cartes) — deux arrêts imbriqués ;
- **les Replacements** (« *would … instead* », 31 + les `static` nichés) ;
- **`play` en résolution** (419.3, Dancing Grenade, Arcane Shift, Portal Rescue — 7 cartes) — le
  `then` de plusieurs occupants de T2, une task à part (« *rejeu depuis une zone* », nommé depuis
  la 19) ;
- `[Repeat]` (820) — task-82 ;
- tout JS/CSS.

---

## Livrée — 2026-09-06

Trois tranches, trois commits, dans l'ordre du dossier. **Aucun ⚖️ rouvert** : n°1 option A
(`kill:self` seul), n°2 option A (un huitième arrêt), n°3 option A (le paiement depuis les sources),
le « séquence et non coût » des `:mand` tranché par la 135.2.b.

> **⚠️ RENOMMÉ ET REJOINT LE 2026-09-06 — task-83.** Les deux gestes de cette task sont désormais
> `rescost:accept:{instance}` et `rescost:decline:{instance}` : le « you may » **NU** (383.3.a.3
> sans coût) est servi par le MÊME arrêt, le même genre et la même politique, avec la clef `cost`
> **absente** — donc « payer » aurait été un nom faux pour la moitié des occupants (⚖️ n°1 de la
> task-83, décision Raulnet, option A). **Et l'arrêt a son PREMIER occupant en partie réelle** : la
> phrase « *aucune carte du corpus n'atteint cet arrêt* » ci-dessous a cessé d'être vraie, cinq
> lignes `rescost:decline:` étant consignées sur une paire de mesure —
> `docs/tasks/task-83-you-may-en-resolution.md#premier-occupant`.

<a id="mesures"></a>
## Mesures

### ⚠️ Le tableau du cadrage était DÉDUIT — l'écart, relevé avant d'écrire une ligne

`make mechanics-backlog GAME=riftbound` d'entrée rend **onze** lignes `cost_gated` et non les
quatre du dossier. Les cartes citées ne sont pas toutes celles qui portent le motif :

| ligne du cadrage | relevé réel | écart |
|---|---|---|
| `cost_gated:optional:kill` 7 | **7** | — |
| `cost_gated:optional:exhaust` **5** | **8** | +3, et le cadrage nommait `Piltover Enforcer` / `Void Burrower`, qui sont des `cost_gated` **nichés** et non des coûts de tête |
| `cost_gated:optional:resource:xp` 3 | **3** | — |
| `cost_gated` (niché) 15 | **15** | — |
| *(non listées)* | `:composite` 3, `:spend_buff` 1, `:disempower` 1, `:banish` 1, `:burn` 1, `:discard` 1, `cost_gated:recycle` 1 | **+9 lignes** |

Couverture d'entrée : **46 jouables / 260 exécutables sans effet / 874 refusées** — conforme.

### T1 — le coût de base optionnel non standard (383.3.a × 357.2)

**12 cartes franchissent l'obstacle**, somme close :

| après T1 | cartes |
|---|---|
| deviennent **exécutables** | 2 — `Chemtech Cask` (sfd-063-221), `Fresh Beans` (unl-011-219) |
| `unsupported_field: channel.target` | 2 — les deux `Grand Duelist` |
| `effect:replace` | 3 — les trois `Green Father` |
| `effect:place_in_zone` | 1 — `Altar of Memories` |
| `targeting_effect: move:filter:namedConditions:is_attacker` | 1 — `Overzealous Fan` |
| `unsupported_node: stat_ref` | 3 — les trois `Kha'Zix, Evolving Hunter` |

Les lignes du backlog : `:exhaust` **8 → 0**, `:kill` **7 → `:kill:other` 6** (⚖️ n°1 — une seule
des sept vise la source), `:resource:xp` **3 → 0**, `:spend_buff` **1 → `:spend_buff:other` 1**
(renommée, même compte). Couverture **46 / 260 / 874 → 46 / 262 / 872**.

Les deux listes jouables gagnent les deux mêmes cartes. `Overzealous Fan` change de motif pour la
**troisième** fois, toujours plus profond, et les deux tests qui verrouillent l'identifiant servi
l'ont vu.

### T2 — le coût EN RÉSOLUTION (383.3.a.3, schéma 1.37, ADR 0050)

Les **15** cartes de `unsupported_node: cost_gated`, somme close :

| après T2 | cartes |
|---|---|
| `cost_gated:nested:mandatory` | **10** — la tranche 3 |
| `cost_gated:resolution:spend_buff:other` | 1 — `Wildclaw Shaman`, dont le coût désigne |
| `effect:play` | 3 — `Dancing Grenade`, `Reinforce`, `Void Burrower` (sfd-243-221) |
| `unsupported_node: optional:play` | 1 — `Void Burrower` (sfd-187-221) |

**Couverture INCHANGÉE : 46 / 262 / 872.**

<a id="zero-occupant"></a>
#### ⚠️ ZÉRO carte du corpus n'atteint l'arrêt, et le cadrage disait le contraire

Une sonde jetable sur les **1 180** artefacts (compilation complète, recherche d'un
`CostGatedInstruction` dans les pas rendus) répond **0**. Le cadrage annonçait six familles
d'occupants (`exhaust:opt` 5, `power:1:opt`, `energy:1:opt`, `xp:2:opt`, `spend_buff:opt`,
`burn:opt`) ; le relevé dit que **quatre** `cost_gated` optionnels seulement sont au premier
obstacle, et que les quatre passent la porte pour retomber sur un **`play` en résolution** (419.3) —
que le cadrage nomme lui-même hors périmètre.

C'est le régime de la tranche 2 de la task-65 (« *3 nœuds et 0 occupant exécutable* ») : l'arrêt est
écrit, éprouvé en unitaire (l'exécuteur, le compilateur, les bornes du `then`), et **ce qui
l'ouvrira est nommé** — un handler de `play` en résolution, pas une ligne de plus ici.

### T3 — les « coûts » qui sont des SÉQUENCES (135.2.b)

Les **10** cartes de `cost_gated:nested:mandatory`, somme close :

| après T3 | cartes |
|---|---|
| `cost_gated:sequence:resource` | **3** — `Ancient Henge`, `Bullet Time`, `Hextech Anomaly` (« *Pay ANY amount* », hors périmètre) |
| `effect:banish` | **4** — `Arcane Shift`, `Portal Rescue`, `Temporal Breach`, `Thrill of the Hunt` |
| `unsupported_node: modifier:amount:stat_ref` | 1 — **`Deathgrip`**, la liaison de Might que le cadrage annonçait |
| `unsupported_field: discard.target:none` | 1 — `Lunar Boon` |
| `targeting_effect: deal_damage:each:zone:battlefield` | 1 — `Unchecked Power` |

**Couverture INCHANGÉE : 46 / 262 / 872.** `Deathgrip` bute exactement où le cadrage disait qu'elle
buterait — « *equal to its Might* » demande une liaison de Might au look-back : dit, pas forcé.

### Remesures CPU contre CPU — identiques graine par graine

Les deux paires ont été jouées **avant** (`37a0cfa2`, l'arbre remis à l'entrée) et **après**, dans le
même conteneur :

| Paire | Victoires | Pas | Résolutions | Écart |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 24-6 | 13 230 | 390 | **aucun**, graine par graine |
| `Vi Champion Deck` / `Leblanc Tempo Primer` | 8-22 | 9 284 | 164 | **aucun**, graine par graine |

La seconde paire porte `Vi, Piltover Enforcer` et `Deathgrip`, les deux cartes que le cadrage
demandait de couvrir. **Aucune des 25 cartes que cette task déplace n'est dans la paire de
référence**, ce qui explique le premier zéro ; le second se lit autrement — les cartes concernées
sont bien dans les listes, et ce qui a changé est le **motif de leur refus**, jamais leur jouabilité.

### `best_score:uniform` ne paie pas, et c'est écrit dans le code

Le cadrage demandait la même paire sous `best_score:uniform` « *si la 74 a donné un répondeur qui
paie — sinon le dire* ». **Elle ne l'a pas** : `DeclinesOptionalCostsPolicy` est la **seule**
implémentation d'`OptionalCostPolicy`, et `RiftboundSeatPolicyResolver` garde l'aveu **nommément**
sous un profil qui note — les neuf lectures d'`ActionFeature` notent une action qui désigne un objet,
et « payer ou renoncer » n'en désigne aucun. Un `BestScoreOptionalCostPolicy` devrait comparer une
ressource à un effet, l'opinion que le ⚖️ n°3 de la task-31 lui interdit d'inventer.

### Hors périmètre — nommé, et confirmé par le relevé

- **« *Pay any amount of X* »** — 3 cartes, `cost_gated:sequence:resource` ;
- **un coût optionnel qui DÉSIGNE** — 6 `kill:other` + 1 `spend_buff:other` (tête) + 1
  `spend_buff:other` (résolution) ;
- **`play` en résolution** (419.3) — le `then` des quatre occupants de T2 ;
- les familles sans moyen de paiement — `banish`, `disempower`, `burn`, `discard`, `recycle`,
  chacune sur sa ligne ;
- tout JS/CSS : **zéro ligne**. Le navigateur composera `rescost:pay:` / `rescost:decline:` depuis
  `chain.items[]` comme il compose déjà `basecost:`, et cette ligne de front n'est pas écrite —
  l'écart est daté dans `.agent/routing.md` avec son jumeau.
