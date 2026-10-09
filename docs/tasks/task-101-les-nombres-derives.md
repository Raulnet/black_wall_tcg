# Task 101 — les NOMBRES DÉRIVÉS (355.9.b, 359.3.f.4, 476) : un filtre sur une stat, un montant égal à une stat, un montant calculé

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-07, plan 14 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS, **aucun schéma** :
un montant dérivé est une RECETTE recompilée (l'instruction) et une lecture à l'exécution
(359.3.f.4), jamais un état ; `EffectStep::$amount` reste un entier ou `null`.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `1918e8a6`, 2026-09-07)

Quatre lignes, **29 cartes**, quatre natures — et une seule fonction refuse les trois premières :

| nature | ligne | cartes | ce que la carte écrit | le nœud |
|---|---|---|---|---|
| **(a) un FILTRE de cible sur une stat** | `kill:filter:statComparisons` — 7 (+ Alpha Wildclaw, Vilemaw ×2 en population de restriction — la 100) | Ambessa RaF `ven-136-166`/`136a`/`ven-187-166`, Blood Money `sfd-162-221`, Public Execution `ven-154-166`, Sandshifter `sfd-158-221`, Soul Harvest `unl-159-219` | « *kill a unit at a battlefield with 3 [M] or less* », « *with less Might than me* », « *with less Might than it* » | `filter.statComparisons[{operator, left: stat_ref(might, filtered_object), right: constant | stat_ref(might, self | binding)}]` |
| **(b) un montant ÉGAL à une stat LUE** | `stat_ref` — 8 | Get Excited! `ogn-008-298` (« *deal its Energy cost as damage* »), Kha'Zix `ven-180-166`/`unl-119`/`119a`, Yasuo `ogn-076-298`/`076a` (« *deal damage equal to my Might* ») | | `amount: stat_ref(might | energy_cost, of: self | target_binding)` — Yasuo est l'exemple LITTÉRAL de la 359.3.f.4 |
| **(c) un montant CALCULÉ** | `binary` — 7 | Kadregrin `ogn-038-298`, Right of Conquest `unl-015-219`, Riven `ven-041-166`/`ven-171-166`, Scrutinizing Sergeant `unl-157-219`, Seat of Power `sfd-217-221`, Show of Strength `sfd-106-221` | « *draw 1 for each of your Mighty units* », « *Deal 2 to it for each Equipment attached to me* » | `amount: {op: multiply, left: constant, right: count(population)}` — **toujours `multiply`**, jamais `add` |
| **(d) une PASSIVE à montant dérivé** | `static:amount:binary` — 6 | Ornn Forge God `sfd-085-221`/`085a`, Petal Pixie `unl-076-219`, Sett Kingpin `ogn-240-298`/`240a` | « *I have +1 [M] for each friendly gear* » | `modifier.amount: {multiply, constant(1), count(…)}` — entre dans le point fixe de la 476 |

```
355.9.b.  … A unit is a valid target for a spell that refers to a "unit at a battlefield," "enemy
          unit," "unit you control," or "unit with Might 4 or greater" only if it meets the
          appropriate criteria.
359.3.f.4 … "when I attack, deal damage equal to my Might to an enemy unit here." … This information
          is checked on execution of the referencing instruction.
476.      The layers are applied repeatedly until all effects operating on objects have been applied
          once and no changes have been processed.
477.3.a.  This layer deals with the mathematics of increasing and decreasing the numeric values …
758.1.    If a Game Object becomes untargetable … after becoming its target and before it resolves,
          the spell or ability will mistarget on resolution.
```

**Trois lecteurs existent, il manque le MONTANT** : `CountMatches`/`BoardPopulation` comptent une
population (84), `LayersResolver::of()` rend une Might résolue, `ComparisonConditionShape` compare —
mais `EffectStep::$amount` est figé à la compilation et `RiftboundEffectCompiler::amount()` refuse
tout ce qui n'est pas une constante (`:7928-7952`, un seul site pour `binary`, `stat_ref`, `count`).

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` ; Lux/Garen (12-18, 17 121 pas)
identique — aucune porteuse ; **Ambessa Fox And Wolf (Ambessa RaF, Public Execution) / Vi Champion
Deck (Soul Harvest, Right of Conquest)** et **Voilbear Dragon Storm (Kadregrin, Show of Strength) /
Orn Power Nexus 9 Seals (Ornn Forge God)** 30 parties avant/après ; Jinx Champion Deck Origin
(Get Excited!). Yasuo, Kha'Zix, Riven, Sandshifter, Blood Money, Petal Pixie, Sett Kingpin, Alpha
Wildclaw ne sont dans aucune liste.

## Ce qui existe, `fichier:ligne`

- `RiftboundEffectCompiler::amount()` `:7928-7952` — « *le nombre, qui doit être une constante* » ;
  `modifierAmount()` `:6193-6216` (le pendant pour un modificateur d'effet) ;
  `ContinuousGrantShape::arithmeticGrant()` `:219-227` (`static:amount:{kind}`) ;
- `targetTypes()` `:7828-7853` — `statComparisons` toléré seulement avec `zone` (`costBound`, la 88,
  `targetCostBound()` `:7552-7592` : `energy_cost ≤ constante`), refusé sinon ;
- `Game/Effect/EffectStep.php:158` `?int $amount` ; `EffectExecutor::dealDamage()` `:919-925`,
  `modify()` `:831-863` (le snapshot de la 92 lit déjà `UnitMight::of()` à l'exécution — **le patron**) ;
- `Game/Effect/Condition/CountMatches.php` (`quantity` imprimée), `BoardPopulation` ;
  `LayersResolver::of()` `:299-329` (476, `MAX_PASSES = 32`) ; `PassiveAbility::conditionOf()`
  `:727-754` (la borne : « *demander une Might résolue pendant `friendlyGrants()` relancerait le
  point fixe sur lui-même* ») ; `TotalMightIs.php:33-36` ;
- `TargetRequirement` (`state` 76, `zone`/`costBound` 88, `playerRole` 97) — aucune comparaison de
  Might ; `RiftboundTargetView::admits()`.

## Spécification — trois tranches, un commit chacune

### T1 — le filtre (355.9.b, 758.1)

1. **⚖️ n°1 — une cible « *with N [M] or less* »** : **option A (recommandée)** — `TargetRequirement`
   gagne `mightBound: {operator, bound}` où `bound` est une constante OU une **référence** (la Might de
   la source, ou d'un objet lié par rang — « *less Might than it* »), lue par `LayersResolver::of()`
   au moment de l'admission (355.9.b) et **relue à la résolution** (758.1 : une unité renforcée entre
   temps fait « *mistarget* », 359.3.e.6) — `costBound` de la 88 en est le jumeau pour un coût ;
   **option B** — une constante seule : cinq des huit comparent à une Might, pas à un nombre.
2. La même forme sert une POPULATION de restriction (Alpha Wildclaw, Vilemaw — `restrictedPopulation()`
   de la 89) : un `forbid()` lu à l'admission ou dans `totalMight()` peut lire une Might résolue,
   parce qu'il n'est pas dans la boucle de la 476.

### T2 — le montant (359.3.f.4, 476)

3. **⚖️ n°2 — un montant LU ou CALCULÉ** : **option A (recommandée)** — `EffectStep::$amount` reste
   `?int`, et le pas gagne une **recette** `DerivedAmount` (recompilée, jamais stockée) de deux
   formes fermées : `stat_ref` (une stat d'un objet — `self`, un binding — lue par `LayersResolver`
   ou par l'imprimé pour un coût) et `count × constante` (une `BoardPopulation` de la 84) ;
   `EffectExecutor` la résout **à l'exécution du pas** (359.3.f.4, « *checked on execution* ») avant
   d'appeler le handler, sur le modèle exact du snapshot de la 92 ; `multiply` seul, `add` et le reste
   refusés par leur nom ; **option B** — calculer à la compilation : la règle dit l'inverse, et une
   Might bouge entre la pose et la résolution.
4. Get Excited! lit le coût **imprimé** de la carte défaussée (un `target_binding` vers une carte au
   Trash — l'imprimé suffit, 131.4) ; Riven compte les Equipment attachés à `self` (`attachments[]`
   existe) ; Kadregrin et Show of Strength comptent les « Mighty » (708, la clef de la 98).

### T3 — la passive (477.3, 476)

5. **⚖️ n°3 — une passive dont le MONTANT est un compte** : **option A (recommandée)** — autorisée
   quand la population comptée **ne lit aucune Might** (des gears, des unités à `[Temporary]`, des
   unités buffées — les trois occupants) : le compte se relit à chaque passe du point fixe comme une
   condition de la 84, sans le relancer sur lui-même ; un compte qui lirait une Might (aucun occupant)
   reste refusé par son nom (`static:amount:count:might`) — la borne de `conditionOf()` mot pour mot ;
   **option B** — hors périmètre : trois textes, et le lecteur est celui de la T2.

### T4 — la mesure

6. Coverage avant/après, somme close des 29 (entrantes attendues : les 7 de (a), les 8 de (b), les 7
   de (c), les 6 de (d) si rien ne bute au-dessus — Kha'Zix dépense de l'XP, Riven a un `then` ;
   Vilemaw et Alpha Wildclaw sortent par la 100 si elle est passée) ; **Ambessa / Vi** et **Voilbear /
   Orn Power Nexus** avant/après ; Lux/Garen identique ; tests : Sandshifter offre une unité à 3 et
   pas à 4, et la refuse à la résolution si elle passe à 4 entre temps ; Yasuo inflige sa Might
   COURANTE (renforcée) ; Kadregrin pioche autant que de Mighty ; Ornn Forge God monte d'un par gear
   et redescend quand un gear meurt.
7. Documentation : ce dossier ; `.agent/moteur.md` (`#compter-comparer-exister` : le tableau gagne
   « un MONTANT », et la borne de la 476 dit ce qu'un compte de passive peut lire) ; `make rules-index` ;
   `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 29, aucun schéma, deux paires CPU publiées.

## Hors périmètre — nommé

- **`add`, `subtract`, « *twice* »** (432, `effect:double`) : aucun occupant sous `binary` ;
- **un compte de passive qui lit une Might** : zéro occupant, refusé par son nom ;
- **`count` contre `count`** en comparaison (2 nœuds, la 84) ;
- **le look-back de Might** (`#le-look-back-de-might`) : un instantané dans `facts` (la 98 en a le
  vocabulaire, pas la clef) ;
- tout JS/CSS.

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

<a id="couverture-101"></a>
### La couverture

```
riftbound:effects:coverage
make mechanics-backlog GAME=riftbound
```

| | avant (`258e9c64`) | T1 | T2 | après (T3) |
|---|---|---|---|---|
| jouables avec effet | 70 | 74 | 76 | **76** |
| exécutables sans effet | 390 | 398 | 407 | **412** |
| refusées | 720 | 708 | 697 | **692** |
| déclencheurs neutralisés | 4 | 4 | 4 | **4** |

| refus | avant | après |
|---|---|---|
| `targeting_effect: kill:filter:statComparisons` | 7 | **0** |
| `unsupported_node: stat_ref` | 8 | **0** (il reste `stat_ref:energy_cost` ×1) |
| `unsupported_node: binary` | 7 | **0** (il reste `count:filter:*` ×4) |
| `unsupported_ability: static:amount:binary` | 5 | **0** |
| `unsupported_ability: static:amount:stat_ref` | 2 | **2**, renommé `static:amount:stat_ref:passive` |
| `unsupported_node: count:filter:type:battlefield` | — | **2** |
| `unsupported_node: count:filter:no_type` | — | **2** |
| `unsupported_node: stat_ref:energy_cost` | — | **1** |

<a id="somme-close-101"></a>
### La somme close des 27 cartes relevées

Le cadrage annonçait **29 cartes**, en comptant `Alpha Wildclaw` et `Vilemaw` ×2 à part : elles sont
**sorties par la task-100**, qui les a fait descendre sur la borne de Might, et la T1 les a fait
entrer. Restent les **27** des quatre lignes du relevé, et chacune a une issue.

| ligne | carte | issue |
|---|---|---|
| (a) | `Ambessa, Risen and Fallen` ven-136-166 / `136a` / ven-187-166 | **entrées** (T1) — « *kill an enemy unit with less Might than me* » (355.9.b) |
| (a) | `Public Execution` ven-154-166 | **entrée** (T1) |
| (a) | `Sandshifter` sfd-158-221 | **entrée** (T1) — « *with 3 [M] or less* », la forme la plus fréquente |
| (a) | `Soul Harvest` unl-159-219 | **entrée** (T1) |
| (a) | `Blood Money` sfd-162-221 | refusée, motif **DÉPLACÉ** → `unsupported_node: conditional:matches_filter`. Sa borne de Might compile ; ce qui la retient est la condition qui la suit |
| (b) | `Yasuo, Remorseful` ogn-076-298 / `076a` | **entrées** (T2) — l'exemple LITTÉRAL de la 359.3.f.4 |
| (b) | `Ezreal, Dashing` sfd-082-221 / `082a` | **entrées** (T2) |
| (b) | `Kha'Zix, Evolving Hunter` ven-180-166 / unl-119-219 / `119a` | **entrées** (T2) — le montant lu sous le coût en XP de la task-64 |
| (b) | `Get Excited!` ogn-008-298 | refusée, motif **PRÉCISÉ** → `unsupported_node: stat_ref:energy_cost`. Voir l'écart n°1 |
| (c) | `Kadregrin the Infernal` ogn-038-298 | **entrée** (T2) — « *for each of your Mighty units* », la borne de Might dans une population |
| (c) | `Scrutinizing Sergeant` unl-157-219 | **entrée** (T2) |
| (c) | `Show of Strength` sfd-106-221 | **entrée** (T2) |
| (c) | `Right of Conquest` unl-015-219, `Seat of Power` sfd-217-221 | refusées, motif **PRÉCISÉ** → `count:filter:type:battlefield`. Voir l'écart n°2 |
| (c) | `Riven, Shattered` ven-041-166 / ven-171-166 | refusées, motif **PRÉCISÉ** → `count:filter:no_type` — leur population est un TAG (`Equipment`) sans classification |
| (d) | `Ornn, Forge God` sfd-085-221 / `085a` | **entrées** (T3) — « *+1 [M] for each friendly gear* » |
| (d) | `Petal Pixie` unl-076-219 | **entrée** (T3) — la population lit un mot-clef IMPRIMÉ (`[Temporary]`) |
| (d) | `Sett, Kingpin` ogn-240-298 / `240a` | **entrées** (T3) — la population lit `is_buffed` (704) |

**27 = 21 entrées + 1 déplacée + 5 précisées.**

**Une VINGT-HUITIÈME est entrée sans figurer au relevé** : `Stand United` (ogn-053-298), « *Buff a
friendly unit. Buffs give an additional +1 [M] to friendly units this turn.* » Son second pas est un
`each` sur les unités **buffées**, que `TargetState::Buffed` rend lisible — le critère est arrivé
pour `Sett, Kingpin` et il sert cette carte-là gratuitement. C'est ce qui explique l'écart entre les
27 cartes du relevé et les 28 sorties de la colonne « refusées » (720 → 692).

<a id="listes-jouables-101"></a>
### Les deux listes jouables

| | avant | après |
|---|---|---|
| plateau vide (`PLAYABLE`) | 203 | **209** |
| une unité au Battlefield | 226 | **233** |
| écart (`TARGETED_SPELLS`) | 23 | **24** |

Les six entrantes du plateau vide sont `Ezreal, Dashing` ×2, `Scrutinizing Sergeant`,
`Ornn, Forge God` ×2 et `Petal Pixie` — **aucune ne cible**, donc elles entrent des deux côtés.
La vingt-quatrième de l'écart est `Stand United`, dont le premier pas cible une unité amie.

<a id="cpu-101"></a>
### Les remesures CPU contre CPU (30 parties, graines 1..30)

```
riftbound:game:measure --deck1=… --deck2=…
```

| paire | avant | après |
|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18, 17 121 pas | **12-18, 17 121 pas** — identique |
| `Ambessa Fox And Wolf` / `Vi Champion Deck` | 22-8, 10 086 pas | **25-5, 10 695 pas** |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 14-16, 11 213 pas | **8-22, 15 523 pas** |

**Aucune paire ne GÈLE** : les trois concluent leurs 30 parties (« sans gagnant : 0 »).

**La première ne porte aucune entrante**, et l'égalité **au pas près** est ce qui le vérifie.

**La deuxième bouge de trois parties**, et c'est la borne de Might qui les déplace : `Ambessa Fox
And Wolf` joue les trois `Ambessa, Risen and Fallen` et `Public Execution`, `Vi Champion Deck` joue
`Soul Harvest` et `Right of Conquest` — les cinq premières entrent, la sixième reste refusée. Les
cibles désignées passent de 191 à 191 et les kills de 21 à 21 dans le tableau d'effets, mais les
cartes jouées montent de 376 à 414 et les résolutions de 323 à 369 : ce qui a changé est **ce que
le corpus laisse jouer**, la stance de `.agent/mesures.md#duree-cpu-16`.

**La troisième bouge le plus, et de six parties** : `Voilbear Dragon Storm` porte `Kadregrin the
Infernal` (le compte de Mighty) et `Show of Strength`, `Orn Power Nexus 9 Seals` porte `Ornn, Forge
God` — c'est-à-dire une entrante de chaque tranche. Les cartes jouées passent de 392 à 613, les
résolutions de 540 à 930, et le `attach` résolu 680 fois dit que la Might dérivée d'`Ornn` fait
tenir des unités que le Combat retirait avant. **Le sens de l'issue s'inverse** (14-16 → 8-22), ce
qui est le résultat publié tel quel : un montant qui monte avec les gears est exactement ce que la
carte imprime, et la mesure dit ce que le corpus en fait.

<a id="ecarts-101"></a>
## Écarts au cadrage — nommés

1. **`Get Excited!` n'entre pas, et le point 4 du cadrage était trop optimiste.** Il annonçait
   qu'elle lise le coût **imprimé** de la carte défaussée, par un `target_binding` vers une carte au
   Trash. L'imprimé suffirait en effet ; ce qui manque est le **rang** :
   `RiftboundPlayCardAction::chooseDiscard()` défausse la carte et n'écrit **rien** dans la table de
   cibles de la 355.15, donc `$targets[0]` est vide quand le pas suivant s'exécute. Un
   `target_binding` ne peut donc être lu que s'il désigne une CIBLE, et une défausse n'en est pas
   une. Le refus le dit par son nom (`stat_ref:energy_cost`), et ce qui le débloquerait est que le
   geste de la 422.1.a fige son choix comme la 355.15 fige une cible — une tranche à part.
   Conséquence : `DerivedStat` n'a **qu'une** valeur (`might`), et le champ `energy_cost` de la
   grammaire n'a aucun lecteur ici.
2. **`Right of Conquest` et `Seat of Power` n'entrent pas non plus** : leur population est
   `cardTypeIds: ['battlefield']`, et un Battlefield est une **case** du Board (141.1.a.1) et non un
   objet posé dessus. `BoardPopulation` balaie les deux Bases et les garnisons ; il ne trouverait
   aucun Battlefield et rendrait **zéro en silence**, c'est-à-dire moins que la carte sans une
   erreur. Le refus porte son nom (`count:filter:type:battlefield`) et ce qui l'ouvrirait est un
   balayage des cases contrôlées (190), à écrire à côté et jamais à la place.
3. **`Riven, Shattered` n'entre pas**, et son refus n'est pas celui que le cadrage prévoyait : le
   point 4 annonçait « les Equipment attachés à `self` », or la grammaire écrit une population
   **sans classification** (`cardTypeIds: []`, `tags: ['Equipment']`) plus un `is_attached_to_me`.
   Le premier des deux refuse (`count:filter:no_type`) : une population sans type ne dit pas QUOI
   compter, et la supposer l'écrirait.
4. **DEUX critères de population sont entrés que le cadrage ne nommait pas**, chacun exigé par un
   des trois occupants de ⚖️ n°3 : `TargetState::Buffed` (704, `Sett, Kingpin`) et le mot-clef
   IMPRIMÉ d'une candidate (`TargetRequirement::$keyword`, `Petal Pixie`). Les deux sont lus par
   **les deux** balayages — `BoardPopulation` et `RiftboundTargetView` — parce qu'un champ qu'un
   lecteur ignore est un bonus appliqué à tort. Le premier a une conséquence mesurée hors du
   relevé : `Stand United` entre.
5. **Le montant dérivé est lu UNE fois par pas et jamais par membre d'un `each`**, à l'inverse exact
   du snapshot de la 477.3.b (⚖️ n°3 de la task-92, un snapshot par CIBLE). Ce n'est pas un choix :
   la 477.3.b limite un effet *à sa cible*, la 359.3.f.4 lit une information *de l'instruction*.
   « *Deal damage equal to my Might to each enemy unit* » inflige donc le même nombre à tout le
   monde. Aucun occupant au corpus — la mesure est écrite pour que la règle soit relisible.
6. **`ContinuousGrant` gagne un champ et AUCUN schéma ne monte** : un accord continu se relit de
   l'artefact (363) et n'est jamais posé en `ActiveEffect`, donc rien de ce que porte
   `Boardgame::SCHEMA_VERSION` ne bouge. La version reste **1.43**.

## Journal des .agent

- `.agent/moteur.md` `#compter-comparer-exister` — le tableau gagne « un MONTANT », et la borne de
  la 476 dit ce qu'un compte de passive peut lire.
