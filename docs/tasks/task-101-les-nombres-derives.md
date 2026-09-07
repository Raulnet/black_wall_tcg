# Task 101 — les NOMBRES DÉRIVÉS (355.9.b, 359.3.f.4, 476) : un filtre sur une stat, un montant égal à une stat, un montant calculé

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
