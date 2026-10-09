# Task 86 — les CAPACITÉS RETARDÉES (390) : « *this turn* », « *the next time* », « *at the end of this turn* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

---

## Livrée — 2026-09-06 (trois tranches, `opus-moteur` en worktree)

### T1 — le porteur

- **`Boardgame::$delayedAbilities`** (+ `$delayedAbilitiesPosted`), schéma **1.38**,
  [ADR 0051](../adr/0051-schema-1-38-les-capacites-retardees.md) — l'option A du ⚖️ n°1. Une entrée
  porte la **recette** (`EffectAddress` + le rang du pas), le contrôleur, la fenêtre, le
  quantificateur et l'objet lié ; l'effet se **rejoue** par `RiftboundEffectCompiler::delayedAt()`.
- **`DelayedInstruction`** — une TROISIÈME nature de `CompiledInstruction`, à côté de la Game Action
  (408-444) et de l'effet de couche (473-480) : elle n'agit sur rien, elle inscrit une attente. Sa
  porte est dans `flattenInto()` pour la raison du `modifier` et du `create_token`.
- **`CompiledEffect::$address`** — optionnelle, lue par le seul pas de la 390, jamais sérialisée. Un
  `delayed` sans adresse **LÈVE** ; une inscription **nichée** (branche de `conditional`, `then` d'un
  `cost_gated`) est refusée par son nom, son rang n'étant relisible par personne.
- **`DelayedAbilityShape`** — le lecteur unique et le seul qui NOMME ce que la famille refuse ; il
  réemploie `CostModifierShape` pour la remise (`delayedModifierOf()`) plutôt que d'en écrire une
  seconde lecture.

### T2 — les lecteurs (⚖️ n°2, option A : la même liste, un lecteur de plus)

- **l'état d'entrée** — `EntryStateResolver` `#la-fenetre`, la **troisième** source après le texte de
  la carte et la passive amie, et la seule qui ne se lise sur aucune carte du Board. Deux fenêtres
  qui se contredisent LÈVENT (370.2, zéro occupant) ;
- **la remise** — `CostResolver` `#la-remise-dune-fenetre`, l'« *any other card or **effect*** » de
  la 356.4.a. **Rien n'est consommé dans `totalFor()`** : ce site a trois lecteurs dont l'offre, qui
  chiffre sans jouer ; la consommation d'un `first` vit dans `consumeDelayedDiscounts()`, appelée par
  `PlayCard::complete()` juste après `pay()` ;
- **la fermeture** — `Cleanup::expireThisTurnEffects()` (317.2.c), le troisième geste de ce 3d.

### T3 — la mesure et la documentation

Ce dossier (« Mesures »), `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee`, `.agent/database.md` (ligne
1.38), `src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau`, l'ADR 0051, `docs/rules-citations.md`
régénéré.

## Mesures

<a id="mesures"></a>

### Couverture — 51/299/830 → **53/301/826**

`make effects-coverage`, tout le corpus (1 180 cartes). **Somme close des 12 cartes au premier refus
`unsupported_node: delayed`** — chacune est retrouvée après :

| Carte | Ce que la carte écrit | Après |
|---|---|---|
| `ogn-129-298` Confront | « *Units you play this turn enter ready. Draw 1* » | **jouable avec effet** |
| `sfd-004-221` Bushwhack | « *Friendly units enter ready this turn* » | **jouable avec effet** |
| `ogn-021-298` Sun Disc | « *The next unit you play this turn enters ready* » | **exécutable sans effet** — son `delayed` compile, la carte n'a pas de spell effect ; son activation reste refusée sur `[Legion]` (812.1) |
| `ogn-031-298` Raging Firebrand | « *the next spell you play this turn costs [5] less* » | **exécutable sans effet**, même motif |
| `unl-073-219` Deadly Flourish | « *When it dies this turn, play a Gold gear token* » | `delayed:trigger:permanent_killed` |
| `ogs-020-024` Highlander | « *The next time it dies this turn, recall it exhausted **instead*** » | `delayed:trigger:permanent_killed` — un Replacement (390.3) que l'artefact ne distingue pas d'un déclencheur |
| `unl-175-219` Tactical Retreat | « *The next time it would die this turn … **instead*** » | `delayed:trigger:permanent_killed`, même motif |
| `unl-095-219` Grim Resolve | « *When it wins a combat this turn, gain 2 XP* » | `delayed:trigger:combat_won` |
| `ogn-221-298` Imperial Decree | « *When any unit takes damage this turn, kill it* » | `delayed:trigger:deal_damage` |
| `sfd-166-221` Rally the Troops | « *When a friendly unit is played this turn, buff it* » | `delayed:applied:action:buff` |
| `ogn-032-298` Ravenborn Tome | « *The next spell … deals 1 Bonus Damage* » | `delayed:applied:modifier` |
| `unl-216-219` The Academy | « *give your next spell this turn [Repeat]* » | `delayed:applied:modifier` |

**Les 3 cartes `unsupported_node: delayed_ability` ne bougent pas** (Forgotten Relic, Iascylla,
Targon's Peak), et `Sanction` garde son `choice:mode:0:unsupported_node:delayed_ability`.

**19 nœuds `delayed` au corpus**, dont 17 `scope: this_turn` et 2 sans fenêtre dite
(`Fizz, Trickster`, `Astral Heron` — refusés `delayed:scope:none`, hors périmètre).

**La liste jouable gagne UNE carte sur les DEUX plateaux** — `ogn-129-298`, plateau vide comme
plateau à une unité. Bushwhack compile et n'entre dans aucune des deux : son coût n'est pas payable
par le balayage, ce que `#liste-jouable-plateau` décrit depuis la task-16.

<a id="cpu-86"></a>
### Remesure CPU contre CPU — 30 parties, graines 1..30, `deck_plan` contre `deck_plan`

**Paire de référence `Lux Proving Grounds / Garen Proving Grounds`** — et elle porte `Confront`,
donc l'entrante de la tranche : la mesure n'a pas eu à changer de paire.

| | avant (`221a19cf`) | après |
|---|---|---|
| Victoires | **24 / 6** | **21 / 9** |
| Demi-tours (min/max/moy/σ) | 17 / 34 / 24.2 / 3.6 → σ 4.1 | 17 / 29 / **23.0** / σ 3.6 |
| Pas au total | 15 032 | 14 919 |
| Cartes jouées | 728 | **767** |
| Résolutions | 403 | **438** |
| `delayed` résolu | — | **46** |
| `draw` résolu | 183 | **223** |

**Par graine (demi-tours)**
avant : `22,27,28,28,25,19,26,23,25,17,21,19,25,25,23,28,21,27,28,24,34,19,28,27,25,19,32,23,19,19`
après : `22,27,28,28,20,21,26,25,20,17,21,19,25,25,27,19,21,29,19,24,23,19,28,28,26,19,24,23,19,19`

**Les issues BOUGENT, et c'est le résultat plutôt qu'un défaut** : `Confront` devient jouable dans
`Garen Proving Grounds`, donc le siège 1 pose des unités prêtes et pioche une carte de plus par
copie. 39 cartes jouées de plus, 40 pioches de plus, et trois parties changent de camp.

**Seconde paire, `Rumble Mecha Zero Battering Ram / Garen Proving Grounds`** (Bushwhack d'un côté,
Confront de l'autre) :

| | avant | après |
|---|---|---|
| Victoires | 0 / 30 | 0 / 30 |
| Pas au total | 9 199 | 9 789 |
| Cartes jouées | 380 | **456** |
| Résolutions | 178 | **247** |
| `delayed` résolu | — | **61** |
| `create_object` résolu | — | **23** |

**L'issue ne bouge pas et le jeu s'approfondit** : 76 cartes jouées de plus, le token Gold de
Bushwhack créé 23 fois. C'est la lecture que `.agent/moteur.md` répète depuis la task-07 — *une
mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse jouer*.

<a id="plateaux-86"></a>
### Le plateau pré-monté qui a bougé

`make db-e2e` a rougi sur `cible-attendue` : le siège CPU pose une unité de plus
(`Vanguard Sergeant`), donc l'attente `target` offre **quatre** candidates au lieu de trois. Le
checkpoint et le compte du parcours `session-target.spec.js` suivent la mesure.

**Et la pile mixte a disparu du dossier** : la déclenchée du Legend part désormais **après** que le
sort a résolu (séquence 148) au lieu de s'empiler dessus (séquence 144), donc plus aucun état
pré-monté ne tient un sort **et** une capacité. L'écart est nommé
(`src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau`) et ce qui le rendrait est un scénario, pas un
producteur.

### Ce que la tranche N'A PAS fait — hors périmètre nommé

- **le déclencheur retardé (390.2)**, cinq cartes. Il demande un Chain Item dont la **source** a
  quitté le plateau : `PendingTrigger` et `ChainItem` sont clefés sur un `instanceId` non nul et
  l'effet se relit par `compileAbility(cardId, abilityIndex, section)` — un `delayed` niché demande
  une **quatrième coordonnée**, le rang du pas, à travers les deux structures et les six sites
  d'appel. C'est l'écart au cadrage de cette livraison (voir ci-dessous) ;
- les **Replacements retardés** (390.3) avec la 370, et ils ne sont pas distinguables d'un
  déclencheur dans l'artefact ;
- **`scope: null`** (2 nœuds), le **Bonus Damage** (712) et le `[Repeat]` accordé à un sort, tous
  refusés par leur nom ;
- **tout JS/CSS** : les deux fichiers `tests/js/e2e/` touchés le sont pour suivre une mesure de
  plateau, pas pour écrire un geste.

### Écart au cadrage — nommé

**La tranche T2 point 3 (le déclencheur retardé) n'est PAS livrée.** Le cadrage la plaçait avec les
deux autres lecteurs ; elle demande une coordonnée de plus (`stepIndex`) sur `PendingTrigger`, sur
`ChainItem` — donc une seconde montée de schéma — et à travers les six appelants de
`compileAbility()`, ce qui en fait une tranche à part plutôt qu'un lecteur de plus. Les cinq cartes
concernées gardent un refus **nommé par leur événement**, et la 390.2 est ce qu'il ouvrirait.
