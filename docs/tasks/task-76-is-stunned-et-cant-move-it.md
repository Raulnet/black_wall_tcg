# Task 76 — `is_stunned` partout où un prédicat de plateau se lit, et « *They can't move it this turn* »

**Cadrée le 2026-09-05, QUATRIÈME et dernière task du plan 8 (après la 75) — affectée à OPUS**
(`opus-moteur`, effort medium, en worktree, un seul agent, une commande à la fois). **Trois ⚖️
avec recommandation, un quatrième tranché par la règle.** Zéro JS/CSS.

**⚖️ CONFIRMÉS par Raulnet le 2026-09-05 (les recommandations, option A partout où une option est nommée).** Ordre du plan 8 validé : 73 → 74 → 75 → 76, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

La task-70 a écrit l'état Stunned (423.1.a, schéma 1.33), l'effet `stun` et l'événement
`unit_stunned`, et a nommé hors périmètre **deux choses que le corpus fait de cet état** :

- **le LIRE** — « *While there's a stunned enemy unit here, I have +2 [M]* » (`Kennen, Keeper of
  Balance`), « *Stunned enemy units here have −8 [M]* » (`Leona, Zealot`), « *If an opponent
  controls a stunned unit, I cost 2 less and enter ready* » (`Monch`), « *When you kill a stunned
  enemy unit* » (`Solari Shrine`) ;
- **le PROLONGER d'une interdiction** — « *[Stun] it. They can't move it this turn* » (`Vex,
  Apathetic`, le Chosen Champion de `Vex Champion Deck`).

**Mesuré sur les artefacts (2.156)** : `namedConditions: is_stunned` sur **6 cartes** (4 sans les
variantes), portées par **quatre lecteurs différents** ; `modifier: {operation:
restrict_permission, permissionId: move, duration: this_turn}` dans un effet sur **5 nœuds**
(`unsupported_node: modifier:operation:restrict_permission ×5`) ; et **20 capacités** `static:
operation:restrict_permission` (des passives — « *can't be chosen* », 756 — **hors périmètre**, ce
n'est pas la même règle).

| carte | où `is_stunned` se lit | motif de refus aujourd'hui (à vérifier d'entrée) |
|---|---|---|
| `Kennen, Keeper of Balance` (ven-135-166) | `static.condition: {existence, filter: [is_stunned, is_at_my_battlefield], controller: enemy}` → `+2 [M]` sur `self` | `static:condition:existence` (le ⚖️ n°1 de la 43 : `condition: null` seul) |
| `Leona, Zealot` (ogn-079-298) | `static.target.filter.namedConditions: [is_stunned]` + `here`, `−8 [M]` avec un plancher | `static:target:filter:namedConditions` (`PassiveAbility` `#le-filtre`) |
| `Monch` (unl-035-219) | `cost_modifier.condition: {existence, is_stunned, controller: enemy}` + « *enter ready* » | `static:cost_modifier:condition:existence` |
| `Solari Shrine` (ogn-072-298) | `trigger.subject.filter.namedConditions: [is_stunned]` sur `permanent_killed` | `unsupported_trigger: filter.namedConditions` |

```
423.1.a. Stunned is a binary state. A Unit is Stunned or it isn't.
423.1.a.2. Stunned Units lose the Stunned status during step 3d of the end of turn cleanup.
144.     Standard Move [la Discretionary Action, 420.3]
810.1.c.1. [Ganking] … It does not restrict or remove options from the Unit's Standard Move.
```

## Mesure d'entrée (à rejouer)

Coverage 42/225/913 ; les quatre lignes du tableau **avec leur motif réel** (le tableau ci-dessus
est déduit des lecteurs, pas relevé) ; les **5 nœuds `restrict_permission`** dans un effet — quelle
`permissionId` chacun (`move` ? `be_chosen` ?), quelle durée ; `is_exhausted` sur les mêmes
lecteurs (`targeting_effect: move:filter:namedConditions:is_exhausted ×3`, `buff:…:is_exhausted
×1`) — parce que c'est le **même champ** et le même genre d'état (414, un binaire stocké) ;
`game:measure` **Vex Champion Deck / Zed Champion Deck** sous `deck_plan` (la mesure de la 70,
tranche 3 : combien de `unit_stunned` émis, et Vex Apathetic est-elle jouée).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/CardInstance.php` — `$stunned`, `isStunned()`, `stun()` (task-70,
  schéma 1.33) ; `$exhausted` (414) ; `Game/Action/Stun.php` ;
- `src/Plugin/Riftbound/Game/Play/TargetRequirement.php:121-127` — `cardTypeIds`, `controller`,
  `atBattlefield`, `atSourceLocation`, `tag`, `onChain` : **aucun prédicat d'état** — c'est le champ
  qui manque, et il manque aux quatre lecteurs de la même façon ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:323-328` — « *le SEUL
  `namedConditions` qu'un nœud de cible puisse porter ici : "here"* », et la liste de ce qui est
  refusé par son nom : `is_exhausted` (414), **`is_stunned` (423)**, `is_buffed` (704)… ; `:5081`
  le refus détaillé `filter:namedConditions:{prédicat}` ; `:3617` le refus d'`existence` sur
  `named_conditions` ;
- `src/Plugin/Riftbound/Service/GameSetup/PassiveAbility.php:273-278` — la condition de la
  capacité refusée (`static:condition:*`, ⚖️ n°1 de la 43 option A) ; `#le-filtre` — les champs de
  `filter` que la passive amie sait honorer ;
- `src/Plugin/Riftbound/Service/GameSetup/CostModifierShape.php:393-400` — les trois prédicats
  nommés qu'un coût sait lire (`is_at_battlefield`, `is_in_showdown`, `is_in_combat`), tous sur la
  SOURCE ; `Game/Effect/Condition/` — `BoardPredicate`, `UnitIsAlone`, `PlayerXpAtLeast`, `AllOf` ;
- `src/Plugin/Riftbound/Game/Layers/LayersResolver.php` — la passive amie (363, `#chaque-ami`) et
  `[Level N]` (824) : une condition **relue à chaque calcul, jamais stockée** — le régime que la
  condition de Kennen doit suivre ;
- `src/Plugin/Riftbound/Game/Layers/ActiveEffect.php:99-122` — ce qu'un effet actif stocke
  (arithmétique 477.3, mot-clef accordé 477.2, `expireThisTurn`) ; `Cleanup.php:658`
  `expireThisTurnEffects()` (317.2.c) ; `:284` le 3d ;
- `src/Plugin/Riftbound/Game/Action/StandardMove.php:143` `destinations()` — **le seul lecteur
  d'une permission de Move** (144.4.c Ganking, par `gankingDestinations()`), et donc le seul site
  où une **restriction** se lit ; `:301` `byInstruction()` (le Move par effet, 449) ;
- `src/Plugin/Riftbound/Game/Trigger/RiftboundTriggerDetector.php` — le lecteur du filtre d'un
  sujet (task-71) ;
- `Resources/Decks/vex_champion_deck.playbook.json` — le plan de Vex, `event:unit_stunned`.

## Spécification — trois tranches, un commit chacune

### T1 — le PRÉDICAT D'ÉTAT sur une cible, sur un sujet, sur une existence

1. **⚖️ n°1 — un champ FERMÉ et non un booléen** : `TargetRequirement` gagne `state:
   ?TargetState` — un enum fermé `{stunned (423.1.a), exhausted (414)}`, une valeur par carte qui
   l'occupe et **pas une de plus** (`is_buffed` 704, `is_empowered` 441 ont d'autres lecteurs déjà
   écrits — `#la-troisieme-marque` — et aucun occupant sur un filtre de cible aujourd'hui : les
   nommer, pas les ajouter). **Option A (recommandée)** : les deux — `is_exhausted` est la même
   ligne de code sur quatre cartes de plus (`move:filter:…`, `buff:filter:…`) ; **option B** :
   `stunned` seul, `exhausted` à la task suivante. Un `namedConditions` hors de l'enum reste refusé
   sous `filter:namedConditions:{nom}`, le détail existant.
2. **Les lecteurs, dans l'ordre où le refus les atteint** : (a) la cible d'un effet
   (`RiftboundTargetChoice::legalFor()` filtre sur l'état — 4 cartes `is_exhausted`, 0 `is_stunned`
   au corpus : l'écrire quand même, c'est le même prédicat) ; (b) le **sujet** d'un déclenchement
   (`Solari Shrine` : `permanent_killed` dont la victime était Stunned — **look-back** : l'unité est
   au Trash à l'instant du fait et `stunned` tombe-t-il avec la zone ? Lire `CardInstance` : si le
   statut est effacé au changement de zone, le détecteur doit lire l'état **avant** — la 808.1.d.3
   et `GameEvent::looksBack()` sont le précédent) ; (c) une **existence** (`conditional:existence:
   named_conditions ×9` en `unsupported_node`, et `static:condition:existence` pour Kennen) — un
   `BoardPredicate` `UnitExists(requirement)` qui balaie le Board avec le même `TargetRequirement`,
   composé par `AllOf` avec `here`/`is_at_my_battlefield` (359.3.f.1).
3. **Coverage** : `filter:namedConditions:is_exhausted` 4 → 0, `is_stunned` sur les lecteurs (a)(b)
   ; la somme close par carte.

### T2 — « *They can't move it this turn* » : une RESTRICTION de Standard Move, stockée, expirée

4. **⚖️ n°2 — ce que « *can't move it* » interdit : le Standard Move SEUL.** La restriction est le
   miroir de la permission `[Ganking]` (810), qui « *does not restrict or remove options from the
   Unit's Standard Move* » (810.1.c.1) — les deux parlent de la **144**. Un Move **par effet** (449,
   `Ride the Wind` de la 73) reste possible : la carte dit « *they* can't move it », le joueur, et
   un effet n'est pas le joueur (420.2.a). **Option A (recommandée)** : `StandardMove::
   destinations()` rend `[]` pour une unité sous restriction, `byInstruction()` ne la lit pas ;
   **option B** : les deux — refusée : elle contredirait la 73 sans qu'une carte le demande.
5. **Tranché par la règle — la FORME stockée** : un `ActiveEffect` de plus, d'une **troisième
   sorte** (`restriction: move`, à côté de l'arithmétique et du mot-clef accordé), `expireThisTurn`,
   posé sur l'instance stunnée par le pas `modifier` qui suit le `stun`, **expiré à la 317.2.c** avec
   les autres « *this turn* » — et non au 3d avec le Stun : les deux durent le tour, mais ce sont
   deux règles (423.1.a.2 contre 317.2.c), et les confondre ferait tomber l'une avec l'autre le
   jour où une carte n'en écrirait qu'une. Schéma **+1** (une valeur de plus dans un champ existant,
   ADR 0023/0033), ADR ; « *un payload précédent signifie : aucune unité n'est interdite de
   Move* ».
6. **`gestures` et `unplayable`** : une unité sous restriction n'offre **aucun** `move:` — absente,
   jamais grisée (« *un geste sans verdict est absent* », `.agent/routing.md`) ; `projection` ne
   sert pas la restriction (aucun pixel, comme `stunned` : sixième et **septième** ligne du tableau
   `#unite-blessee`, à nommer sans dessiner).
7. Les **5 nœuds** `restrict_permission` d'effet : `Vex, Apathetic` entre si son déclenchement
   compile (task-71 : « *an opponent plays a unit while I'm at a battlefield* » — `reference.role:
   opponent`, `condition: is_at_battlefield` sur `self` : vérifier le motif d'entrée, il est
   peut-être **au-dessus** du `modifier`) ; les quatre autres par leur `permissionId` — une autre
   permission reste refusée par son nom.

### T3 — la CONDITION d'une passive (Kennen, Monch), et la mesure de Vex

8. **⚖️ n°3 — ouvrir `static.condition` à l'EXISTENCE, pour un prédicat fermé.** Le ⚖️ n°1 de la
   43 a gardé `condition: null` seul, en refusant les vingt autres **par leur nom** ; deux ont
   désormais un prédicat écrit en T1. **Option A (recommandée)** : `PassiveAbility` accepte
   `condition: {kind: existence}` dont le filtre entre dans `TargetRequirement` (+ `here`), et
   `LayersResolver` relit le `BoardPredicate` à chaque calcul (le régime de `[Level N]`, 824 :
   « *relue à chaque calcul et jamais posée en `ActiveEffect`* ») — `Kennen` gagne +2 quand une
   unité ennemie Stunned est à son Battlefield, et le reperd au 3d **sans qu'aucun chemin n'ait à
   retirer quoi que ce soit** ; `Monch` par `CostModifierShape` (`condition:existence`, le quatrième
   prédicat nommé, sur le **Board** et non sur la source — dire pourquoi c'est licite : la 356.4.a
   nomme « *the card being played* » et sa remise se relit au moment du coût). **Option B** :
   Kennen seul ; Monch attend (« *enter ready* » est un second effet, `static:action`).
9. **`Leona, Zealot`** — un `−8 [M]` avec **plancher** (« *to a minimum of 1* ») sur des cibles
   filtrées par état : le plancher est la 477.3 avec une borne que `LayersResolver` ne porte pas
   (`#snapshotting` nomme les couches sans producteur) — **nommer, ne pas forcer** ; la carte reste
   refusée sur `static:amount:*` ou le motif réel.
10. **La mesure** : Lux/Garen graine par graine (identique attendu) ; **Vex / Zed** sous `deck_plan`
    : `unit_stunned` émis, `Vex, Apathetic` jouée (elle est Chosen Champion : `play:` depuis la
    Champion Zone), unités interdites de Move et **combien de `move:` en moins** dans les
    `alternatives` du siège adverse (c'est le chiffre de T2) ; le plan de Vex confronté une seconde
    fois (temps 2 du cycle, `.agent/plan-de-deck.md`).
11. Documentation : ce dossier ; `.agent/database.md` (schéma + ADR) ; `.agent/moteur.md` (§ « Ce
    que l'OFFRE porte » — les prédicats d'état ; `LayersResolver` huit sources si Kennen ; « *Les
    déclenchements* » — le filtre d'état d'un sujet) ; `.agent/routing.md` (`TargetRequirement`
    n'est pas servi — rien) ; `.agent/plateau.md#unite-blessee` (septième état, aucun pixel) ;
    `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close par carte (6 `is_stunned` + 4 `is_exhausted` + 5
`restrict_permission`), listes de corpus, schéma **+1**, `TargetRequirement` un champ de plus,
`ActiveEffect` une sorte de plus, `BoardPredicate` un ou deux de plus. `make test` /
`test-suites-check` / `stan` / `cs` / `rules-check`, `make db-e2e`.

## Hors périmètre — nommé

- **les 20 passives `static:operation:restrict_permission`** (« *can't be chosen by enemy spells* »,
  756 Untargetability ; « *can't attack* »…) — d'autres permissions, d'autres lecteurs ;
- **le plancher** de `Leona` (477.3 avec borne) ;
- `is_buffed` / `is_empowered` sur un filtre de cible — zéro occupant ;
- une condition de passive autre qu'`existence` (`comparison`, `logical`) ;
- le rendu (`.agent/plateau.md`), tout JS/CSS.
