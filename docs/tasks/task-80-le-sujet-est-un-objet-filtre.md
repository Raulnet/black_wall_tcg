# Task 80 — le SUJET d'un déclenchement est un OBJET filtré : `role:none`, `filter.controller`, `matches_filter`, `excludes`

**Cadrée le 2026-09-05, DEUXIÈME task du plan 9 (après la 79) — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Deux ⚖️ avec recommandation,
deux tranchés par la règle.** Zéro JS/CSS, zéro schéma : rien n'est stocké, un filtre se relit au
plateau à l'instant du fait.

**⚖️ CONFIRMÉS par Raulnet le 2026-09-06 (les recommandations, option A partout où une option est nommée).** Chaîne validée : 74 → 75 → 76 → 79 → 80 → 81 → 82, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

Le backlog met en tête, à obstacle unique, **quatre lignes qui sont UNE question** : « *de quel
objet parle ce déclenchement, et à qui appartient-il ?* ».

| motif (`main e57ca3c8`) | première | seul obstacle | ce que le nœud écrit |
|---|---|---|---|
| `unsupported_trigger: filters` | 33 | **31** | `trigger.filters[]` — **18** `matches_filter` (l'objet de l'événement doit avoir un type / un contrôleur) + **17** `ordinal_occurrence` (**task-75**, à retirer d'ici) |
| `unsupported_trigger: role:none` | 20 | **20** | `trigger.reference` absent : l'acteur n'est pas un joueur, c'est **l'objet** — « *When **a friendly unit** dies* », « *When **an enemy unit** attacks a battlefield you control* », « *When **a unit** moves from here* » |
| `unsupported_trigger: filter.controller` | 9 | — | `subject.filter.controller: friendly|enemy` — « *When you kill a stunned **enemy** unit* », « *When an **enemy** unit here dies* » |
| `unsupported_trigger: filter.excludes` | 6 | — | « *When **another** friendly unit dies* », « *a unit **other than me*** » |

Ce sont **~55 cartes** (variantes comprises), toutes refusées parce que le détecteur compare un
**siège** (`RiftboundTriggerDetector::matches()` `:718` — `controllerIndex !== event->seatIndex`)
là où la carte parle d'un **objet** dont le contrôleur se lit **relativement à la source**
(740.1.a). La task-71 a fermé le vocabulaire du sujet (`object`, `location`, `direction`,
`restrictions`) et n'a compilé du `filter` que `cardTypeIds` et `statComparisons`
(`RiftboundEffectCompiler` `#filtre`) : cette task compile le **reste du filtre** et le **rôle
absent**, sans rouvrir la grammaire.

```
383.4.a. [le sujet d'un déclenchement — ce à quoi le fait est arrivé]
740.1.a. "Friendly" and "enemy" are relative to the controller of the source …
189.     Control [le contrôleur d'un permanent]
```

**Ce que `role:none` veut dire, mesuré** : 213 déclenchements du corpus n'ont **aucune** référence
de joueur, et 193 compilent quand même — le compilateur **aplatit** un rôle niché quand le sujet
est `self` (`#role-niche`) : « *When **I** attack* » a pour acteur la source. Les **20** refusés
sont ceux dont le sujet est **`filtered` ou `any`** sans rôle : la question « *qui* » n'a pas de
réponse en siège, elle en a une en **objet**.

## Mesure d'entrée (à rejouer)

Coverage et backlog **après la 79** ; les quatre lignes du tableau avec leurs cartes ; les 18
`matches_filter` par forme (`of: event_param card` × `cardTypeIds` spell/unit/gear, `of:
target_binding`, `controller: friendly`) ; les 20 `role:none` par événement écouté
(`permanent_killed`, `move_completed`, `gains_attacker_designation`, `became_mighty`…) ; les 9
`filter.controller` et les 6 `excludes` idem ; `game:measure` Lux/Garen (référence) et **une
paire qui porte `Vanguard Helm`, `Spectral Centaur` ou `Nine-Tailed Fox`** (à trouver au `grep`).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:210` `MATCHABLE_ROLES =
  [controller, self]` ; `:1544` le refus `role:{none}` ; `:1507-1509` le refus `filters` en bloc ;
  `:1854` `#role-niche` et `triggerRole()` ; `:2150-2215` `#filtre` — les deux champs évalués,
  `EVALUATED_FILTER_FIELDS`, le refus `filter.{champ}` par nom (`:2187`, `:2207`) ; la table du
  docblock : « *`excludes` : lisible, et aucune des deux cartes concernées n'a d'effet exécutable
  de toute façon* » — **à remesurer**, la 73 et la 78 ont fait entrer des effets depuis ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTriggerDetector.php:684-718` `matches()` —
  **le** site : compare `source.controllerIndex` au `seatIndex` de l'événement ; `:773`
  `atABattlefield()`, `:814` `underTheRightCircumstances()` (task-71 T3, les deux circonstances) ;
  `:236` `collect()` ; `hunted()` `:627-651` — « *MY controller* » lu sur le **participant** : le
  précédent d'un déclenchement dont l'acteur est un objet ;
- `src/Plugin/Riftbound/Game/Trigger/EmittedEvent.php:83` — `seatIndex`, `sourceInstanceId`,
  `participantInstanceIds` : **ce qu'un filtre d'objet a à lire**, et ce qu'il n'a pas (le type d'une
  carte se relit du corpus par `cardIdOf()`, le contrôleur par `CardInstance::controllerIndex()`) ;
- `src/Plugin/Riftbound/Game/Play/TargetRequirement.php` — `cardTypeIds`, `controller`
  (`TargetController` friendly/enemy relatif à un siège), `tag` : **le même prédicat** qu'une cible
  (`#jamais-deux-listes` — un filtre de sujet et un filtre de cible sont la même phrase, `#filtre`
  le dit déjà pour `cardTypeIds`) ; la task-76 y ajoute `state` ;
- `docs/tasks/task-71-le-sujet-des-declenchements.md` — les sept familles, la G (« *sujet
  COMPOSÉ* », 20 cartes) nommée non forcée ; `TriggerNode.subject` (schéma 2.155/2.156).

## Spécification — trois tranches, un commit chacune

### T1 — `role:none` : l'acteur est l'OBJET, et le contrôleur se lit sur lui (740.1.a)

1. **Tranché par la règle** : quand `reference` est absent et que le sujet est `filtered`/`any`, le
   déclenchement part pour **tout** événement dont un participant satisfait le sujet, **quel que
   soit le siège** de l'événement — « *When a unit moves from here* » (Back-Alley Bar) part pour
   une unité adverse comme pour la sienne. `matches()` ne compare le siège **que** si un rôle le
   demande ; sinon il demande au sujet. Un `MATCHABLE_ROLES` gagne `none` **explicitement** (pas un
   `default`), et le refus `role:{autre}` (`opponent` 3, `self_or_teammate` 5, `any_player` 1,
   `each_player` 1…) reste par son nom — **`opponent` entre s'il coûte une ligne** (le siège ≠ la
   source, 740.1.a) : 3 cartes, le dire.
2. **Le contrôleur d'un participant** (`filter.controller: friendly|enemy`, 9 cartes) se lit sur
   `CardInstance::controllerIndex()` **relativement à `source.controllerIndex`** (740.1.a), par le
   prédicat de `TargetRequirement` (`TargetController`) et non par une seconde comparaison ; un
   participant qui a quitté le Board (mort) se lit **au look-back** (808.1.d.3, `GameEvent::
   looksBack()`) — c'est le cas de « *When you kill a stunned enemy unit* » (Solari Shrine, avec la
   76) et de « *When an enemy unit here dies* » (Nasus, avec « *here* » déjà compilé par la 71).
3. **⚖️ n°1 — un événement à PLUSIEURS participants** (un Combat qui tue trois unités, un `burn`
   de trois cartes) : **option A (recommandée)** — le déclenchement part **une fois par participant
   qui satisfait le filtre** (383.1 : « *when X happens* » — trois morts sont trois faits ; c'est ce
   que `Vanguard Helm` « *When a buffed friendly unit dies, buff another* » veut dire, et la 383.1.b
   ne concerne que les « *Nth time* » de la 75) ; **option B** — une fois par événement : refusée,
   elle ferait perdre deux Buffs sur trois. Test à deux morts simultanées dont une seule est
   `buffed`.

### T2 — `filters[]: matches_filter` (18) et `excludes` (6)

4. **Tranché par la règle de `#jamais-deux-listes`** : un `matches_filter` sur `event_param: card`
   (« *When you play a **spell*** », « *When a **unit** you control dies* ») est un **filtre de sujet
   écrit à l'ancienne** — la même phrase que `subject.filter`, produite par une grammaire d'avant la
   71. Le compilateur le **lit comme un sujet** (même `TargetRequirement`, même évaluation), sans
   régénérer les artefacts ni toucher la grammaire ; un `matches_filter` sur `target_binding` (une
   liaison vers un pas d'effet) ou sur `event_param` autre que `card`/`unit` reste refusé **par son
   nom** (`filters:matches_filter:of:{role}`). Les `ordinal_occurrence` sont la 75 : s'ils y sont
   déjà écrits, rien ; sinon ils restent refusés sous **leur** nom et plus sous `filters`.
5. **`excludes`** (« *another* », « *other than me* ») : le participant ≠ la source
   (`selfInstanceId`), une ligne ; `excludes` vers autre chose que `self` refusé par son nom.
6. **⚖️ n°2 — `filter.namedConditions`** (5 cartes : `is_mighty`, `is_token`, `is_stunned`) —
   **option A (recommandée)** : `is_stunned` et `is_exhausted` par la 76 (déjà écrits si la 76 est
   mergée), `is_token` par `CardInstance::isToken()` (schéma 1.28, une ligne), **`is_mighty`
   nommé non écrit** (709, une lecture de Might au look-back que la 25 a bornée) ; **option B** :
   tout ou rien — refusée.

### T3 — la mesure

7. Coverage et backlog : les quatre lignes vers zéro ou vers leur motif suivant, **somme close par
   carte** (~55) ; ce que le docblock `#filtre` affirmait (« *aucune des deux cartes … d'effet
   exécutable* ») **remesuré** et réécrit au présent.
8. `game:measure` Lux/Garen graine par graine (attendu : identique — dire si une liste porte une
   entrante) ; la paire de la mesure d'entrée : déclenchements partis par événement et **par
   participant** (le chiffre du ⚖️ n°1), et une partie qui gèle serait un défaut de la T1 (un
   déclenchement qui part sur l'événement de l'adversaire est un pas de plus sur **son** tour —
   `pendingTriggers` et la 383.3.d le portent depuis la 40, vérifier).
9. Documentation : ce dossier ; `.agent/moteur.md` (§ « Les déclenchements » : `role:none` n'est plus
   un refus, le tableau des sept familles de la 71 au présent, `#filtre` du compilateur — trois
   champs évalués de plus) ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Coverage avant/après, somme close, `MATCHABLE_ROLES` +1 (ou +2), `EVALUATED_FILTER_FIELDS` +2 ou
+3, listes de corpus, `make test` / `test-suites-check` / `stan` / `cs` / `rules-check`, `make
db-e2e`, backlog.

## Hors périmètre — nommé

- **`role:self_or_teammate`** (5), **`any_player`/`each_player`** (2) — des rôles de Mode à
  équipes, vides en Duel : à écrire comme `controller` avec le motif dit ;
- **la famille G de la 71** (« *When you play me OR when I hold* », 20 cartes) — une scission de
  phrase ;
- **`is_mighty`** (709) au look-back ;
- **`matches_filter` sur une liaison** (`target_binding`, 7 nœuds) — un filtre sur le résultat d'un
  pas d'effet, pas sur un participant ;
- tout JS/CSS.
