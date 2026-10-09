# Task 92 — « *-X [M] this turn, to a minimum of 1* » : le SNAPSHOTTING de la 477.3.b

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-07

Base : `5b374cd5` (main, task-91 incluse). Deux commits, un par tranche. **Aucun schéma ne
monte** : `Boardgame::SCHEMA_VERSION` est inchangé, et aucun ADR n'a été écrit — le montant
snapshotté EST `ActiveEffect::$amount` (⚖️ n°1, option A).

### Couverture des effets — la somme est close

| | avant | après | écart |
|---|---|---|---|
| jouables avec effet | 58 | **60** | +2 |
| exécutables sans effet | 339 | **347** | +8 |
| refusées | 783 | **773** | **−10** |
| déclencheurs inertes | 4 | 4 | 0 |

**Les 10 sont exactement celles du relevé**, et aucune carte ne sort. Le partage entre les deux
colonnes n'est pas un hasard : les **deux** entrantes « jouables avec effet » sont les deux
**sorts** (`Smoke Screen` ogn-093-298, `Stupefy` ogn-095-298), les **huit** autres sont des
permanents dont l'effet limité vit dans une capacité déclenchée ou activée — les cinq
`Ahri, Inquisitive` (`ogn-119-298`, `ogn-119a-298`, `sfd-227-221`, `sfd-227-star-221`,
`ven-sp3-006`), `Blastcone Fae` (`ogn-097-298`), `Orb of Regret` (`ogn-090-298`) et
`Thousand-Tailed Watcher` (`ogn-116-298`).

`unsupported_node:modifier:limited` a **disparu** de `var/mechanics-backlog-riftbound.md` : sa
ligne comptait 10 cartes dont 10 au plafond, et elle n'a plus aucune occupante.

### La liste jouable — les deux réponses, et leur écart

| | avant | entrantes |
|---|---|---|
| plateau **vide** | — | 8 (les deux sorts CIBLENT, 355.8, donc ils restent dehors) |
| une unité à un Battlefield | — | 10 |
| écoutantes des **deux désignations** | — | 5 (les cinq `Ahri`) |

C'est la douzième fois que seul le **ciblage** déplace l'écart entre les deux listes
(`src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#liste-jouable-plateau`), et la première où une entrée se fait par le **montant**
d'un effet plutôt que par son effet, son sujet ou sa cible.

### La remesure CPU — la paire de référence BOUGE, et beaucoup

`riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
(graines 1..30, `deck_plan` des deux côtés).

| | avant | après |
|---|---|---|
| victoires | **21 / 9** | **16 / 14** |
| pas au total | 14 919 | **15 239** |
| demi-tours (min/max/moy/σ) | 17 / 29 / 23,0 / 3,6 | 17 / 33 / 22,1 / 3,8 |
| cartes jouées | 767 | **843** |
| choix de cible | 70 | **113** |
| résolutions | 438 | **541** |
| `modifier:might:increase:this_turn` | 50 | 76 |
| `modifier:might:decrease:this_turn` | **—** | **58** |
| `draw` | 223 | 291 |
| terminées | 30/30 | 30/30 |

Par graine (demi-tours) :

```
avant : 22,27,28,28,20,21,26,25,20,17,21,19,25,25,27,19,21,29,19,24,23,19,28,28,26,19,24,23,19,19
après : 33,29,21,30,20,19,24,25,20,17,21,19,25,25,23,19,21,22,19,24,19,19,17,23,23,19,25,23,19,19
```

**Ce n'est pas une régression, c'est la mesure que le cadrage annonçait** : `Stupefy` est à trois
exemplaires dans `Lux Proving Grounds`, et la ligne `modifier:might:decrease:this_turn` — **58
résolutions** là où il n'y en avait aucune — est le fait nouveau. Le sort tire aussi une carte
(`draw` 223 → 291), ce qui explique les 76 cartes jouées de plus et les 43 choix de cible de plus.
`Lux` perd cinq parties sur trente ; ce que la mesure dit est qu'un siège qui joue son sort de
Reaction pour −1 [M] et une pioche joue **autrement**, pas moins bien — aucune politique ne pèse
une baisse de Might, et le vecteur de poids n'a pas été rejoué.

### Ce qui reste refusé, et qui n'a aucun occupant

`modifier:limited:maximum` (477.3.e.1.b, une hausse plafonnée), `modifier:limited:increase` (la
formule du snapshot est celle d'une baisse), `modifier:limited:{amount|minimum}:{kind}` (une borne
ou un X **dérivés** du plateau, 478-479), et `static:amount:range` pour une **passive** — la
477.3.b dit « *not a passive ability* », et c'est la couche où le montant se relit (363). Les
quatre sont vérifiés par un test et mesurés à zéro carte.

### Commandes à rejouer

```bash
make test                       # 2 869 tests, 53 561 assertions, OK (3 notices PHPUnit préexistantes)
make stan                       # No errors
make cs-check
docker compose exec -T php php bin/console riftbound:effects:coverage
docker compose exec -T php php bin/console app:mechanics:backlog --game=riftbound
docker compose exec -T php rm -rf var/cache/prod
docker compose exec -T -e APP_ENV=prod php php -d memory_limit=3G bin/console \
    riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
```

### Écarts au cadrage — nommés

- **le garde de source de la 321 a changé de forme**, et le cadrage ne l'avait pas prévu :
  `CleanupTimingTest::test_the_effect_executor_cannot_run_a_cleanup()` interdisait la **chaîne**
  `Cleanup` dans `EffectExecutor.php`, or `UnitMight` vit dans `Game\Cleanup\`. Le garde compte
  désormais ses mentions au lieu de les interdire — toute occurrence qui ne serait pas cet import le
  fait rougir comme avant. L'alternative aurait été de déplacer l'interface, ce que son propre
  docblock réserve à un rangement qui n'était pas le périmètre de cette task ;
- **`ModifierInstruction` gagne un champ** (`minimum`) là où le cadrage ne nommait que
  `ActiveEffect` comme lieu possible. Ce n'est pas un état de partie : une instruction compilée se
  **recompile**, donc aucun schéma ne monte et la promesse du ⚖️ n°1 tient.
