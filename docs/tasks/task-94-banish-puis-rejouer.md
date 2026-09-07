# Task 94 — `banish` (427), puis REJOUER « *ignoring its cost* » (356.1.b.1) : la suite de la 88

**Cadrée le 2026-09-07, plan 12 (la dernière) — affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **Quatre ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS.
**Un schéma monte** (⚖️ n°3) : `ChainItem::$origin` gagne la valeur `banishment`, la stance du 1.32
pour `trash`. **Dépend de la 88** (`play` en résolution, permanents) et en reprend le vocabulaire.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

`effect:banish` / `unsupported_effect:banish` — **4 cartes** au plafond, toutes des SORTS qui
bannissent une unité **puis la rejouent** ; `unsupported_effect:optional:banish` (2) et
`unsupported_node:cost_gated:optional:banish` (1) à côté. Le corpus porte **28 nœuds `banish`** sur
23 cartes, sous cinq formes :

| forme | nœuds | exemples |
|---|---|---|
| `kind: banish` en **COÛT** (« *Banish X, then …* ») | 9 | les quatre ci-dessous, `ogn-062-298`, `sfd-090-221`, `sfd-243-221`, `ven-101-166`, `ven-102-166` |
| action, cible **fraîche** (`a` / `all` / `each`) | 8 | `ogn-242-298` Baited Hook, `ven-089-166` Wild Claw (parmi des révélées), `unl-148-219`, `ven-110-166`, `ven-188-166`, `ven-022-166` ×2 |
| action, `reference.role: self` (« *Banish this* ») | 3 | `sfd-200-221` Arcane Shift, `ogn-122-298`, `sfd-090-221` |
| action, `target_binding` (l'objet d'un pas antérieur) | 3 | `unl-007-219`, `unl-169-219`, `ven-106-166` |
| action, `event_param` (la carte d'un événement) | 5 | `unl-181-219`, `unl-226-219`, `ven-022-166`, `ven-102-166` Ravenbloom Prefect |

Les quatre au plafond, et ce qu'elles font APRÈS :

| carte | texte | qui joue | destination |
|---|---|---|---|
| Portal Rescue `ogn-102-298` `[Action]` | « *Banish a friendly unit, then play it to base, ignoring its cost* » | `source: null` → le contrôleur de la résolution (411) | `toZone: base` du contrôleur — **dérivée** |
| Temporal Breach `ven-066-166` `[Hidden]` | « *Banish **a** unit, then **its owner** plays it to the same location, ignoring its cost* » | `owner_of_binding` — l'ADVERSAIRE si la cible est à lui | `location_of_binding` — **dérivée** |
| Thrill of the Hunt `unl-184-219` `[Reaction]` | « *Banish a friendly unit, then its owner plays it to **any battlefield**, ignoring its cost* » | `owner_of_binding` | `battlefield`, sans `location` — **une QUESTION** |
| Arcane Shift `sfd-200-221` `[Action]` | « *Banish a friendly unit, then its owner plays it, ignoring its cost. Deal 3 to an enemy unit at a battlefield. **Banish this.*** » | `owner_of_binding` | `toZone: null` — la 355.2 entière, **une question** ; puis un `deal_damage` compilé, puis `banish self` |

```
427.1.   Banishing is the action of placing a card from any other zone into Banishment.
427.2.   When a card is Banished it is placed directly into the Banishment zone from its origin.
427.2.a. Banish is not a subset of Kill. 427.2.b. Banish is not a subset of Discard.
427.4.   Banishing is a Limited Action. 427.4.a Players may only Banish cards or permanents when
         Game Effects direct them to do so.
356.1.b.1 If a card allows a player to play a card "ignoring its cost," its base Energy cost and
         base Power cost are set to zero.
356.5.a. If an effect allows a player to play a card ignoring "any and all costs," set the total
         cost to [0], including any non-standard costs.
124.     A Game Object that changes zones to or from a Non-Board Zone becomes a new object for the
         purposes of tracking that object.  124.1 … Damage is cleared. Counters are removed. Granted
         Keywords are no longer granted. Statuses are cleared.
411.1.   Game Actions may be the responsibility of up to one player. The player that performs the
         Game Action is responsible for it.
359.3.d. … execute the game effect of the spell … and then place the card in the Trash of the owning player.
```

**Deux corrections au cadrage du plan 11.** Les quatre écrivent « *ignoring **its** cost* » : c'est
la **356.1.b.1** (Energy ET Power de base à zéro), et la 356.5 (« *any and all costs* », les coûts
non standard compris) n'est écrite par **aucune** — la 88 met la 356.1 dans `CostResolver`, celle-ci
en hérite. Et le Bannissement **existe** : `Player::$banishment`, `ZoneId::Banishment`, une zone
PUBLIQUE (108.6, à l'inverse de la main) — rien n'y écrit hors la relecture et la sortie Flow
(829.1.b.1), et `UnemittedEvent::Banish` attend son émetteur.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement (la 88 sera passée) ; `make mechanics-backlog` (les trois lignes,
plus le second obstacle par carte — Arcane Shift est une séquence à trois pas) ; `game:measure` :
**Temporal Breach** est dans **Teemo Turbo Tempo** (×2), Jayce Aurora Blue 1 (×1) et Kai'Sa (×2) —
mesurer Teemo Turbo Tempo contre Kai'Sa Daughter of the Void, 30 parties, avant/après ; Lux/Garen
identique graine par graine. Les trois autres ne sont dans aucune liste.

## Ce qui existe, `fichier:ligne`

- le refus : `RiftboundEffectCompiler.php:5874-5886` `step()` — `ExecutableEffect::handlerFor('banish')`
  rend `null` → `UnsupportedEffect 'banish'` ; `Game/Effect/ExecutableEffect.php:40-575` (21 `case`,
  aucun `Banish`), `handlerFor()` `:886-888` ;
- `Game/Player.php:30,49,208,227` `$banishment` (`Zone` non ordonnée) ; `Game/ZoneId.php:34,76-78`
  `Banishment`, non cachée ; `Game/Trigger/UnemittedEvent.php:168` `Banish` (427) ;
- **le modèle** : `EffectExecutor::kill()` `:806-813` — résoudre la cible, déléguer à
  `Kill::byInstruction()` ; la liaison d'un pas au précédent : `EffectExecutor::chosenFor()` `:320-323`
  lit `$targets[$step->boundToStep ?? $index]`, `RiftboundEffectCompiler::boundToStep()` `:5394-5406`
  reconnaît `{determiner: self, reference: {role: target_binding}}` — la forme des quatre `then` ;
  `owner_of_binding` / `controller_of_binding` sont déjà vérifiés contre le `bindingId` pour `return`
  et `move` (`:6383-6511`) ;
- `Game/Play/CostResolver.php:91-119` `totalFor()` — « *la 356.1 n'est pas lue* » (`:100-102`, la 88 la
  lit) ; `PlayCard::fromOrigin()` et `originZone()` (un `match` qui lève, `.agent/moteur.md
  #la-troisieme-origine`) ; la sortie de Chain 359.3.d / 829.1.b.1 (`alternateCost: flow` →
  Bannissement) ;
- **la 88** : `play` en résolution, permanents seuls (337.2, un pas synchrone), 356.1 dans `CostResolver`.

## Spécification — trois tranches, un commit chacune

### T1 — le handler (427)

1. **⚖️ n°1 — la FORME du geste** : **option A (recommandée)** — `ExecutableEffect::Banish` et une
   Game Action `Banish::byInstruction()` sur le modèle de `Kill` : la carte va au Bannissement de son
   **propriétaire** (108.6), depuis n'importe quelle zone (427.2 — le Board, la Chain, la main, le
   Trash), **sans** passer par le Trash ni crier `permanent_killed` (427.2.a/b) ; un cri
   `GameEvent::Banish` par carte (427.5 énumère « *one or more* » mais un Kill crie par unité et
   le corpus n'écoute qu'au singulier), `UnemittedEvent::Banish` quitte la table ; les formes
   **cible fraîche**, **`target_binding`** et **`self`** sont lues, `event_param` reste refusé par
   son nom (`banish:event_param`, famille F de la 71) ; **option B** — un `Kill` vers une autre zone :
   la 427.2.a l'interdit en toutes lettres.
2. **⚖️ n°2 — « *Banish this* » depuis la CHAIN** (Arcane Shift, 3 nœuds `self`) : **option A
   (recommandée)** — le pas s'exécute **immédiatement**, la carte quitte la Chain pour le Bannissement
   (427.2, « *directly … from its origin* »), et la sortie de la 359.3.d trouve un item **sans carte**
   à trasher — un `null` qui est un fait, pas un défaut, comme un item contré ; **option B** — marquer
   l'item et le laisser sortir par la porte Flow (829.1.b.1) : une seconde façon d'écrire « va au
   Bannissement au lieu du Trash », et un `ChainItem` de plus à stocker. Le pas est le **dernier**
   des trois cartes, mesuré — un `self` suivi d'un autre pas lèverait.
3. **La 124** : un objet banni est un **nouvel objet** — `Banish` passe par `CardInstance::moveTo()`,
   qui efface déjà dégâts, compteurs, statuts et effets accordés (124.1) ; les attachés d'une unité
   bannie sont rappelés par le Cleanup (149.3, 323.7) comme pour un Kill — mesuré, pas réécrit.

### T2 — rejouer (356.1.b.1, 355.2, 411)

4. **⚖️ n°3 — l'ORIGINE** : **option A (recommandée)** — `ChainItem::$origin` gagne `banishment`
   (**schéma 1.41**, ADR : « *aucune carte n'a été jouée depuis le Bannissement* »), quatrième origine
   de `PlayCard::fromOrigin()` après la main, la Champion Zone et le Trash, **conditionnelle** comme le
   Trash (`#la-troisieme-origine`) : ouverte par le seul `then` d'un `banish` qui vient de s'exécuter,
   sur la carte liée (`target_binding`), jamais par l'offre — le Bannissement n'est une origine pour
   personne (427.4) ; **option B** — rejouer « depuis nulle part » avec `origin: null` : `null` dit
   « cet item est une capacité », et une reprise (358.5) ne saurait pas où rendre la carte.
5. **« *ignoring its cost* »** : `ignoresCost: all` du nœud → la **356.1.b.1** dans `CostResolver::
   totalFor()`, sur la ligne que la 88 a écrite pour la 356.1 : les coûts de BASE à zéro, puis 356.2
   à 356.6 comme d'habitude — un `[Deflect]` sur la cible (809.1.c) ou une surtaxe (356.3) se paie
   encore, et c'est ce que « *its cost* » et non « *any and all costs* » veut dire. Le pool est vide
   en résolution : ce qui reste dû se paie depuis les sources (444.2.c, la stance de
   `#le-cout-en-resolution`), et une carte impayable après remise fait **ignorer** le pas (359.3.e.6)
   — l'unité reste au Bannissement, ce qui est la lettre de la carte.
6. **QUI joue** : `owner_of_binding` → le siège **propriétaire** est responsable du play (411.1),
   donc l'unité entre sous SON contrôle (359.2), épuisée (359.2.c) — et sur Temporal Breach le
   propriétaire peut être l'**adversaire** du contrôleur de la résolution ; `source: null` (Portal
   Rescue) → le contrôleur de la résolution (411). Aucune question ne se pose à l'autre siège : la
   Location est **dérivée** (point 7) et le coût est nul.
7. **⚖️ n°4 — la DESTINATION** : **option A (recommandée)** — deux dérivées et deux questions :
   `base` (Portal Rescue) et `location_of_binding` (Temporal Breach — la Location de la cible **lue
   avant** le banish et gardée dans le pas, puisque `moveTo()` l'efface) ne demandent rien ; « *any
   battlefield* » (Thrill of the Hunt) et `toZone: null` (Arcane Shift — la 355.2 entière, ce que
   `locationsFor()` rend pour ce siège) sont une **question** au propriétaire, `SuspensionStage::Location`
   **réemployé** avec un énumérateur qui rend des Locations depuis une **liste** et non depuis un objet
   du Board — la même forme servie (`{stepIndex, source, locations[]}`, `location:{stepIndex}:{id}`),
   et c'est exactement le second énumérateur que `create_token:destination:choice` (439.2.b.1, 8
   cartes, `.agent/moteur.md`) attend — **la 88 l'a ÉCRIT** (`Game/Play/PlayDestinations.php`, les
   cases de la 355.2.a pour une carte que la 419.3 fait jouer, `.agent/moteur.md#le-play-en-resolution`) :
   le RÉEMPLOYER, jamais en écrire un troisième ;
   **option B** — forcer la Base pour les deux : offre **moins** que la carte, la 355.2.b « *any
   battlefield* » comprise. La 355.10.d.2 s'applique : une seule Location légale ne pose pas la question.

### T3 — la mesure

8. Coverage avant/après, somme close des 4 + 2 + 1 (entrantes attendues : Portal Rescue, Temporal
   Breach, Thrill of the Hunt, Arcane Shift si son `deal_damage` compile ; Baited Hook et Wild Claw
   restent sur `play:pool_selection` — réserve — et Ravenbloom Prefect sur son coût optionnel `self`
   en réaction, nommé) ; les 28 nœuds `banish` recomptés par forme (combien compilent) ;
   **Teemo Turbo Tempo / Kai'Sa** avant/après ; Lux/Garen identique ; tests de plateau : bannir puis
   rejouer à la même Location sous contrôle de l'ADVERSAIRE (Temporal Breach), un Bannissement qui
   n'est ni un Kill (aucun `permanent_killed`, aucun Deathknell) ni un Trash, « *Banish this* ».
9. Documentation : ce dossier ; l'ADR 1.41 ; `.agent/database.md` (une ligne au tableau) ;
   `.agent/moteur.md` (`#la-troisieme-origine` → une QUATRIÈME, réécrit au présent ; la 425 qui
   nomme le Bannissement) ; `.agent/routing.md` (`chain.items[].origin` gagne `banishment`, une
   phrase) ; `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 7, 28 nœuds recomptés, schéma 1.41 avec son ADR, Teemo/Kai'Sa
publié tel quel.

## Hors périmètre — nommé

- **`banish` sur `event_param`** (5 nœuds — « *the gear played* ») : la famille F de la 71 ;
- **un `banish` parmi des RÉVÉLÉES** (Baited Hook, Wild Claw — `play:pool_selection`) : la réserve
  du plan 11, le régime de `#predire-au-navigateur` ;
- **Ravenbloom Prefect** : un coût optionnel « *Banish this* » d'une déclenchée en réaction ;
- **la 356.5** (« *any and all costs* ») : aucune des quatre ne l'écrit ;
- **la 427.3 / 393** (« *cards banished by the same object* », Linked Abilities) : aucune des quatre
  ne relit ce qu'elle a banni ailleurs que par `target_binding` ;
- **un SORT rejoué** en résolution : hors périmètre de la 88 aussi (pile de continuations) ;
- tout JS/CSS (le Bannissement n'a aucune case sur le plateau — remontée `.agent/plateau.md`, à nommer
  dans la task : une zone publique de plus à dessiner).
