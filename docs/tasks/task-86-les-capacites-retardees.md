# Task 86 — les CAPACITÉS RETARDÉES (390) : « *this turn* », « *the next time* », « *at the end of this turn* »

**Cadrée le 2026-09-06, plan 10 (après la 85) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec recommandation — CONFIRMÉS par Raulnet le 2026-09-06 (options A) —, un tranché par
la règle.** Zéro JS/CSS ; **le schéma Boardgame monte** (une capacité retardée n'a pas de source sur
le Board, donc rien ne la redérive).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `cd61a47c`)

| ligne | 1er refus | seul obstacle | forme dans l'artefact | ce que la carte écrit |
|---|---|---|---|---|
| `unsupported_node: delayed` | 12 | 12 | `delayed {eventId, filter, boundTo, scope: this_turn, quantifier: first\|each, appliedEffect}` — **19 nœuds**, 17 `this_turn` | « *Units you play this turn enter ready* » (Confront, Bushwhack, Sun Disc « *the next unit* »), « *When it dies this turn, play a Gold gear* » (Deadly Flourish), « *When it wins a combat this turn, …* » (Grim Resolve), « *The next time it dies this turn, …* » (Highlander, Tactical Retreat — un **Replacement retardé**, 390.3), « *When any unit takes damage this turn, kill it* » (Imperial Decree), « *the next spell you play this turn costs 5 less* » (Raging Firebrand), « *deals 1 Bonus Damage* » (Ravenborn Tome), « *When a friendly unit is played this turn, buff it* » (Rally the Troops), « *give your next spell this turn [Repeat]* » (The Academy) |
| `unsupported_node: delayed_ability` | 3 | 3 | `delayed_ability {ability: triggered {…}}` | « *ready 2 runes at the end of this turn* » (Targon's Peak — `ending_step_started`), « *at the start of your next Main Phase, you may move an enemy unit here* » (Iascylla), Forgotten Relic (« *when you burn a unit this way* » — 79) |

```
390.    Delayed Abilities are a type of Ability that specifies a window of applicability during
        which they are active.
390.1.  Delayed Abilities can be any other type of Ability, and contain all of the properties of
        that type in addition to the properties of Delayed Abilities.
390.2.  Delayed Triggers are Triggered Abilities that can be recognized by describing a specific
        time of the turn, or by structuring a Triggered Ability with a specific frame of time …
390.3.  Delayed Replacements are Replacement Effects that … specify the effect they are replacing at
        a specific time, or "the [Nth] time" …
390.4.  Delayed Passive Abilities are Passive Abilities that are applicable only during a specified
        window of time. The time that the Delayed Passive Ability applies will be recognized in the
        effect that initiates it.
317.2.c. [l'Expiration Step — « this turn » tombe ici]
```

**Trois sortes sous un nœud, et la 390 les nomme** : un déclencheur retardé (« *when X this turn* »,
quantifier `each` ou `first`), une passive retardée (« *units you play this turn enter ready* »,
« *the next spell costs 5 less* » — un `CostModifier` à fenêtre), et un Replacement retardé
(« *the next time it would die* » — hors périmètre avec la 370). **Ce qu'elles ont en commun** : une
capacité **sans source sur le Board** (le sort qui l'a créée est au Trash), avec une **fenêtre**, que
le plateau doit **porter** — c'est le `pendingTriggers` de la 40 et le `turnLedger` de la 75 : « un
instant que rien ne redérive ».

## Mesure d'entrée (à rejouer)

Coverage **après la 85** ; les 19 nœuds `delayed` par sorte (déclencheur / passive / replacement),
par `scope` (`this_turn` 17, `null` 2 — Fizz), par `quantifier`, par `eventId`, et par **effet
appliqué** (compile-t-il seul ?) ; les 3 `delayed_ability` ; `game:measure` Lux/Garen et **une paire
portant `Confront`, `Rally the Troops` ou `Deadly Flourish`**.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Boardgame.php` — `$pendingTriggers` (1.24, `#un-lot-nest-pas-un-pas`),
  `$activeEffects` (1.16, `expireThisTurn`), `$turnLedger` (1.35) : **trois précédents** d'un état
  porté parce que rien ne le redérive, et **deux qui expirent au même point** ;
- `src/Plugin/Riftbound/Game/Cleanup/Cleanup.php:658` `expireThisTurnEffects()` (317.2.c) — **le
  point d'expiration** d'une fenêtre `this_turn` ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php:236` `collect()` — les
  écoutantes viennent des objets du Board (`listenersIn()`) ; `:338` `synthesized()` — les
  écoutantes **sans artefact** (`[Temporary]`, `[Weaponmaster]`, `[Vision]`, `[Hunt]`) : **le
  précédent d'une écoutante qui n'est pas lue sur une carte** ; `TriggerListener` ;
- `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php` — trois sortes (arithmétique, mot-clef,
  permission), `expireThisTurn`, posé par un pas d'effet ; `CostModifier` (59, `#derive-jamais-
  stocke` — **un coût se relit, jamais ne se stocke** : « *the next spell costs 5 less* » est le
  contre-exemple, une remise **créée** par une résolution et non lue sur une carte du Board) ;
- `src/Plugin/Riftbound/Game/Play/PlayCard.php:1899` — l'état d'entrée (85) : « *units you play this
  turn enter ready* » est une lecture de plus au même site, avec une fenêtre ;
- `.agent/database.md` § versionnage — « *une version dit ce qu'un payload peut PORTER* ».

## Spécification — trois tranches, un commit chacune

### T1 — le porteur : `Boardgame::$delayedAbilities` (schéma +1, ADR)

1. **⚖️ n°1 — la FORME** : **option A (recommandée, CONFIRMÉE par Raulnet le 2026-09-06)** — une liste `delayedAbilities[]` sur
   `Boardgame`, chaque entrée `{id, controllerIndex, sourceCardId, window: this_turn|until_next_
   main_phase|…, quantifier: each|first, listener: <la forme compilée du déclencheur>,
   appliedEffect: <CompiledEffect ou sa recette>}`, **vidée à la 317.2.c** pour `this_turn` (le
   site d'`expireThisTurnEffects()`), retirée après usage si `first` ; « *un payload 1.37 signifie :
   aucune capacité retardée n'est en attente* » ; **option B** — une quatrième sorte d'`ActiveEffect`
   : refusée, un `ActiveEffect` est une **couche** (477) posée sur un objet, une capacité retardée
   n'est posée sur rien. La recette de l'effet est **rejouée** (l'artefact + le rang du nœud + les
   liaisons figées, la stance de « *une compilation reste une fonction pure* ») et jamais un
   `CompiledEffect` sérialisé.
2. **Tranché par la règle** : le pas `delayed` d'une résolution **pose** l'entrée (390.4 : « *recognized
   in the effect that initiates it* ») avec `boundTo` résolu en instance (« *when **it** dies* »),
   sans rien exécuter ; `EffectExecutor` gagne le bras, `ExecutableEffect::Delay` (ou le nom que le
   vocabulaire suggère — ce n'est pas une Game Action, comme `choose` et `create_token` ont leur
   porte).

### T2 — les LECTEURS : déclencheur retardé, état d'entrée retardé, coût retardé

3. **Déclencheur retardé** : `RiftboundTriggerDetector::collect()` lit `delayedAbilities` **après**
   les objets du Board (383.3.d.1 pour l'ordre), produit un déclenchement dont la **source est
   absente** (`sourceInstanceId: null`, la stance de `burn` — 79) et le contrôleur celui de l'entrée ;
   `quantifier: first` retire l'entrée quand elle part ; `each` la laisse jusqu'à la fenêtre.
   Occupants : Deadly Flourish, Grim Resolve, Imperial Decree, Rally the Troops, Targon's Peak
   (`ending_step_started` — un `delayed_ability` = un déclencheur retardé à fenêtre `this_turn`),
   Iascylla (`main_phase_started` du **prochain** tour — fenêtre `until_next_main_phase`, une
   deuxième valeur de `window`, si elle coûte une ligne).
4. **État d'entrée retardé** : « *units you play this turn enter ready* » (Confront, Bushwhack, Sun
   Disc « *the next unit* » = `first`) — le site de la 85 lit aussi `delayedAbilities` dont
   `appliedEffect` est `ready self` et dont le filtre admet la carte jouée. **⚖️ n°2** (CONFIRMÉ par Raulnet le 2026-09-06) : **option A
   (recommandée)** — la même liste, un lecteur de plus (deux lecteurs, un porteur) ; **option B** —
   un `ActiveEffect` de sorte `entry_state` : refusée, même motif que le ⚖️ n°1 de la 85.
5. **Coût retardé** (« *the next spell you play this turn costs 5 less* », Raging Firebrand ; The
   Academy « *give your next spell [Repeat]* ») : `CostResolver::totalFor()` relit `delayedAbilities`
   comme il relit les `CostModifier` du Board (356.4, `#derive-jamais-stocke` — ici c'est la
   **création** de la remise qui est stockée, sa **valeur** se relit) ; `first` la consomme au
   paiement. **Ravenborn Tome** (« *deals 1 Bonus Damage* », 712) refusé par son nom si le Bonus
   Damage n'a pas de lecteur (mesurer).
6. **Replacements retardés** (Highlander, Tactical Retreat — « *the next time it would die* ») :
   **hors périmètre** avec la 370, refusés `delayed:replacement`.

### T3 — la mesure

7. Lux/Garen graine par graine ; la paire de la mesure d'entrée : capacités retardées posées /
   parties / expirées sans partir, par carte ; taille des snapshots avant/après (le porteur).
8. Documentation : ce dossier ; `.agent/database.md` (schéma + ADR, la ligne du tableau) ;
   `.agent/moteur.md` (§ « Les déclenchements » : les écoutantes sans source ; § Cleanup : ce que la
   317.2.c fait tomber, trois choses) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close (12 + 3), schéma **+1**, listes de corpus, `make test` /
`test-suites-check` / `stan` / `cs` / `rules-check` / `db-e2e`, backlog.

## Hors périmètre — nommé

- **les Replacements retardés** (390.3 — 2 cartes) avec les Replacements (370) ;
- **`scope: null`** (Fizz — une fenêtre non dite, 2 nœuds) ;
- **le Bonus Damage** (712) s'il n'a pas de lecteur ;
- `[Repeat]` accordé à un sort (The Academy) — un accord de mot-clef sur un sort en main ;
- tout JS/CSS.
