# Task 92 — « *-X [M] this turn, to a minimum of 1* » : le SNAPSHOTTING de la 477.3.b

**Cadrée le 2026-09-07, plan 12 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Trois ⚖️ CONFIRMÉS par Raulnet le 2026-09-07 (options A).** Zéro JS/CSS, **aucun schéma**
(⚖️ n°1) : ce que la règle demande de « se souvenir » est un MONTANT, et `ActiveEffect::$amount`
le porte déjà.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

`unsupported_node:modifier:limited` — **10 cartes** (10 seul obstacle), 6 textes distincts, tous de
la forme « *give … -X [M] this turn, to a minimum of 1 [M]* » ; le nœud porte
`amount: {kind: "range", amount: N, minimum: 1, maximum: null}` et `duration: this_turn`.

| carte | source | cible | X |
|---|---|---|---|
| Ahri, Inquisitive `ogn-119-298` (+4 impressions) | déclenchée, « *When I attack or defend* » | « *an enemy unit here* » (`controller: enemy`, `is_at_my_battlefield`) | 2 |
| Blastcone Fae `ogn-097-298` | déclenchée, `card_played` (`[Hidden]` ignoré, 811.3) | « *a unit* » | 2 |
| Orb of Regret `ogn-090-298` | activée, coût `exhaust` | « *a unit* » | 1 |
| Smoke Screen `ogn-093-298` | sort `[Reaction]` | « *a unit* » | 4 |
| Stupefy `ogn-095-298` | sort `[Reaction]`, séquence (puis « *Draw 1* ») | « *a unit* » | 1 |
| Thousand-Tailed Watcher `ogn-116-298` | déclenchée, `card_played` (`[Accelerate]`) | « *enemy units* » (`each`) | 3 |

```
477.3.b.   When an arithmetic effect from a source that is not a passive ability has a limitation
           that applies, it is limited at the time of its application, and is "remembered" at that
           limited level for the duration of its effect. This process is called "snapshotting."
           Example: If an effect gives a unit "-4 [M] to a min of 1 this turn" choosing a unit with
           2 [M], then the effect will generate -1 [M] this turn.
477.3.e.2.b If there is a restriction or limitation to this decrease and it isn't from a passive
           ability, the limitation is "snapshotted" for the duration of the effect.
477.3.c.   Players cannot increase a numeric attribute by a negative amount. If an effect would
           instruct a player to do so, they increase it by 0 instead.
143.2.b.   If a unit's Might is ever less than 0, it is treated as 0 when referenced …
```

**Le règlement ne définit AUCUN plancher de Might à 1** — « *to a minimum of 1* » est le texte de la
carte, et la 477.3.b dit exactement quoi en faire : le limiter **à l'application** et s'en souvenir.
C'est le *snapshotting* que `LayersResolver` `#snapshotting` nomme non écrit depuis la task-23, avec
la dépendance (478-479) et la couche Trait. Son exemple est mot pour mot l'une des six cartes.
**Aucune des six n'est une passive** — la borne de la 477.3.b est vide au corpus, et c'est nommé.

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement ; `make mechanics-backlog` (la ligne, plus le second obstacle par
carte : Blastcone Fae est citée par la **811.1.d.2** — le play-effect d'une carte Hidden choisit
parmi les objets du même Battlefield — mais `[Hidden]` est IGNORÉ (ADR 0006), donc elle entre sans
cette restriction, ce qui offre PLUS que la règle et doit être **dit** ; Stupefy est une séquence).
**La paire de référence BOUGERA** : Stupefy est à 3 exemplaires dans **Lux Proving Grounds** (et dans
Lux Infinite 1/Combo, Rumble ×2, Viktor, Kai'Sa) ; Thousand-Tailed Watcher dans cinq listes (Kai'Sa
×3, LeBlanc, Ornn, Rumble Mecha, Teemo). Lux/Garen 30 parties avant/après est donc une mesure et non
une non-régression — publier l'écart tel quel.

## Ce qui existe, `fichier:ligne`

- le refus : `Service/GameSetup/RiftboundEffectCompiler.php:5843-5849` `modifierAmount()`,
  `LIMITED_AMOUNT = 'range'` (`:460`) → `UnsupportedNode 'modifier:limited'`, docblock `:5814-5837` ;
- `Game/Layers/ActiveEffect.php` — `sourceInstanceId`, `targetInstanceId`, `layer`, `operation`,
  `amount` (**non signé**, le signe est l'opération), `duration`, `keyword`, `permission` ;
- `Game/Layers/LayersResolver.php:280-306` `of()` (point fixe 476, `max(0, $next)` = 143.2.b),
  `:382` `applyLayers()`, `:772`/`:922` hausses avant baisses (477.3.e.1/e.2) ;
- `Game/Effect/EffectExecutor.php:701-720` `modify()` — le site UNIQUE qui pose un `ActiveEffect`
  arithmétique depuis une instruction ; `Game/Cleanup/Cleanup.php:686` `expireThisTurnEffects()`
  (317.2.c) ;
- `Boardgame::SCHEMA_VERSION` inchangé.

## Spécification — deux tranches, un commit chacune

### T1 — le snapshot (477.3.b)

1. **⚖️ n°1 — CE QUI est stocké** : **option A (recommandée)** — le montant **snapshotté** :
   `modify()` lit la Might COURANTE de la cible par `LayersResolver::of()` (toutes couches, 476) et
   pose `ActiveEffect(amount = min(X, max(0, might − minimum)))` — « *remembered at that limited
   level* » EST le montant stocké, donc **aucun champ, aucun schéma** ; **option B** — stocker X et
   le minimum et re-limiter à chaque lecture : ce n'est PAS un snapshot (la 477.3.b dit « *at the
   time of its application* »), et une unité renforcée après coup verrait la baisse regrandir.
2. **⚖️ n°2 — une cible DÉJÀ au plancher** (Might ≤ 1) : **option A (recommandée)** — poser l'effet
   avec `amount = 0` : le fait a eu lieu (la carte a résolu sur elle, la 477.3.c écrit « *by 0
   instead* » pour le cas voisin), un effet à zéro n'entre dans aucune somme et expire comme les
   autres, et `permission` en pose déjà à 0 ; **option B** — ne rien poser : « *give -2* » ne
   laisserait aucune trace, et un lecteur futur (« *when an effect reduces my Might* ») ne le saurait
   pas. La garde « *toute autre valeur lève* » de `permission` ne s'applique pas : ici 0 est calculé.
3. **La compilation garde son refus pour une PASSIVE** (477.3.b, « *not a passive ability* ») : un
   `range` sur un `static` reste refusé, sous le nom `static:amount:range` — zéro occupant, mesuré,
   et c'est la couche où le montant se RELIT (363) et ne se snapshotte pas.
4. **⚖️ n°3 — `each` (Thousand-Tailed Watcher)** : **option A (recommandée)** — un snapshot PAR
   unité, chacune lue à sa propre Might, dans l'ordre du balayage existant ; **option B** — un
   snapshot commun : n'a aucun sens de règle. Test : deux unités à 2 et 5 sous « *-3 to a minimum
   of 1* » → -1 et -3.
5. Le `maximum` du nœud (`null` partout) reste refusé par son nom s'il apparaît (`modifier:limited:
   maximum`) — une hausse plafonnée est la 477.3.e.1.b, même mécanisme, aucun occupant.

### T2 — la mesure

6. Coverage avant/après, somme close des 10 ; **Lux/Garen 30 parties avant/après**, l'écart publié
   (Stupefy entre) ; deux tests sur plateau monté : l'exemple de la 477.3.b (2 Might, -4 → -1, et
   la Might reste 1 même si l'unité gagne +2 ensuite — elle passe à 3, pas à 1 : c'est ce que le
   snapshot garantit), et une cible à 1 (⚖️ n°2).
7. Documentation : ce dossier ; `.agent/moteur.md` (« *le snapshotting (477.3.b) … n'a aucun
   producteur* » cesse d'être vrai — remplacer, pas superposer : ce qui reste non écrit est la
   dépendance 478-479 et la couche Trait) ; le docblock `#snapshotting` de `LayersResolver` ;
   `make rules-index` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close 10, Lux/Garen avant/après publié, aucun schéma.

## Hors périmètre — nommé

- **la 811.1.d.2** (Blastcone Fae jouée depuis Hidden choisit « here ») — `[Hidden]` ignoré, ADR 0006 ;
- **une passive limitée** (477.3.b, « *not a passive* » — relue, jamais snapshottée) : zéro occupant ;
- **la dépendance (478-479) et la couche Trait (477.1)** — les deux autres manques de `#snapshotting` ;
- **`[Accelerate]` déclaré par un siège CPU** (Thousand-Tailed Watcher) — `.agent/plateau.md`, aucune
  politique ne déclare ;
- tout JS/CSS (`#unite-blessee` : une Might qui baisse n'est toujours pas dessinée).
