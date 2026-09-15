# Task 131 — deux CONDITIONS de passive (363, 383.1.b, 740.2.a) : « *if you've spent 4 or more to play a spell this turn* » et « *while a unit here is defending alone* » — neuf cartes

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : un cumul « *this turn* » se lit au registre du tour (schéma 1.35, la charge utile
`energy_spent` de la 1.42), une conjonction compose des prédicats qui existent (`AllOf`,
`UnitIsAlone`, `is_defender`).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

### `unsupported_ability:static:condition:comparison` — 5 cartes, 5 à obstacle unique

| Carte | Le texte | Le nœud (`condition`) |
|---|---|---|
| `Prepared Neophyte` (unl-004-219) | *If you've spent [4] or more to play a spell this turn, I have +4 [M].* | `comparison ≥ 4` sur `resource_spent {energy, of controller, scope this_turn, activityCardTypeIds [spell]}` |
| `Jhin, Meticulous Killer` (unl-089-219, -a) | *…If you've spent [4] or more to play a spell this turn, you may play me for [Mind].* | le même `comparison`, sur un `modifier` de COÛT (un coût alternatif conditionnel — 829 n'a qu'une valeur, `AlternatePlayCost`, la 122 l'a nommé pour `[Legion]`) |
| `Sivir, Mercenary` (sfd-143-221, -a) | *…If you've spent at least [Power][Power] this turn, I have +2 [M] and [Ganking].* | `comparison ≥ 2` sur `resource_spent {power, scope this_turn, activityCardTypeIds null}` — TOUT ce qui a été payé |

`.agent/moteur.md#compter-comparer-exister` nomme ce refus depuis la 98 : « *un cumul sur le tour
(`resource_spent:scope:this_turn`, trois passives)* ». La 98 a posé `energy_spent` (444.1, 356.7)
sur le fait `card_played` d'un SORT — une clef ABSENTE dit « non mesuré » —, et le registre du tour
(1.35) porte tous les faits du tour. **La somme existe, personne ne la fait.** Le Power dépensé,
lui, **n'est pas dans la charge utile** : à mesurer.

### `unsupported_ability:static:condition:logical:and` — 4 cartes, 4 à obstacle unique

| Carte | Le texte | Le nœud (`logical`, `conditions[]`) |
|---|---|---|
| `Wielder of Water` (ogn-055-298) | *While I'm attacking or defending alone, I have +2 [M].* | `and(or(named is_attacker self, named is_defender self), existence NIÉE d'une autre unité amie ici)` |
| `Wuju Bladesman` (ogs-019-024, Legend) | *While a friendly unit defends alone, it gets +2 [M].* | `and(named is_defender {a, unit, friendly, binding defending_unit}, existence niée …)` — une passive AMIE sur l'unité liée |
| `Forbidding Waste` (unl-210-219, Battlefield) | *While a unit here is defending alone, it has −2 [M].* | `and(named is_defender {a, unit, is_at_my_battlefield, binding}, existence niée …)` — un LIEU qui vise sa garnison, les DEUX camps |
| `Symbol of the Solari` (ogn-227-298) | *If a combat where you are the attacker ends in a tie, recall ALL units instead.* | `and(named is_attacker, named combat_tied)` sur un **Replacement** (370) — **refusée par son nom**, `static:replacement:combat_tied` |

« *alone* » est la 740.2.a — « *no other friendly units at the same location* » —, que
`UnitIsAlone` lit déjà (task-84 ; la grammaire l'écrit ici en existence NIÉE, la 84 sait lire
`negated`). « *defending* » est la désignation de la 464.2.c.3 / 323.2, que `is_attacker` lit
depuis la 116 (`TargetState`, `SubjectHasState`) et dont `is_defender` est le jumeau.

## Ce qui existe, `fichier:ligne`

- `Game/Effect/Condition/AllOf.php`, `UnitIsAlone.php` (740.2.a), `SubjectHasState` (`is_attacker`,
  116), `UnitExists` / `CountMatches` / `BoardPopulation` (84), `EventFactIs` (98) ;
  `TriggerConditionShape`, `ConditionalPassiveShape` (118 — la condition d'une passive, à DEUX
  endroits), `ExistenceConditionShape` `#trois-appelants` ;
- `Boardgame::$turnLedger` (1.35, `EmittedEvent[]`, vidé où `scoredThisTurn` l'est),
  `Game/Trigger/EventFact.php` (`energy_spent`, 444.1 ; `cause_kind`, `excess_damage`…), le site qui
  pose `energy_spent` sur le `card_played` d'un sort (98 — « *le cri d'un PERMANENT ne porte aucune
  Energy* ») ;
- `PassiveAbility` `#la-condition-est-lue` (la borne de la 476 : une condition de passive ne lit
  AUCUNE Might) ; `LayersResolver::friendlyGrants()`, `FriendlyGrant {condition, sourceOnly}` (84),
  le prédicat de LIEU d'une passive de Battlefield (`#le-here-dun-lieu-cible-aussi`, 118) ;
- `RiftboundEffectCompiler:1868` (`static:condition:comparison` nommé « *un motif qui dit la forme
  du nœud et pas le travail* »), `:7019-7221` (`conditional:logical:*`, le lecteur d'un `logical`
  d'EFFET — pas celui d'une passive) ;
- `AlternatePlayCost` (829, une valeur, sans condition — 122 `static:optional:alternate_cost:legion`).

## Spécification — deux tranches, un commit chacune

### T1 — les deux lecteurs

1. **⚖️ n°1 — « *spent X this turn* » est une SOMME sur le registre du tour** : **option A** — un
   `BoardPredicate` `ResourceSpentThisTurn(seat, resource, min, cardTypeIds)` lit
   `turnLedger` et somme la clef `energy_spent` des faits `card_played` du siège dont la carte a les
   types demandés (444.1, 356.7 — le montant réellement payé, remises comprises) ; **aucun compteur
   nouveau, aucun schéma** : un compte est une QUESTION posée au registre (ADR 0048). La 476 n'est
   pas relancée — aucune Might n'est lue. **Le Power dépensé** (Sivir) : si la charge utile ne le
   porte pas, c'est une clef de plus du vocabulaire fermé de la 1.42 (`power_spent`) — **un schéma
   qui monte, donc un ADR** ; mesurer d'abord, et si c'est le cas, l'écrire avec son ADR ou refuser
   Sivir par son nom (`resource_spent:power`) — les deux sont acceptables, le dossier dit lequel.
   Jhin (un coût alternatif CONDITIONNEL) : `AlternatePlayCost` n'a ni condition ni seconde valeur —
   refusée par son nom (`static:cost_modifier:alternate:conditional`), comme `Undying Legion`.
   **Option B** — un compteur `energySpentThisTurn` sur `Player` : un schéma pour un nombre que le
   registre porte déjà.
2. **⚖️ n°2 — « *and* » compile en `AllOf` de prédicats existants** : **option A** — le lecteur de
   condition de passive (118, `ConditionalPassiveShape` / `TriggerConditionShape`) accepte
   `logical: and` (et `or`, pour Wielder of Water) et compose `AllOf` / `AnyOf` de ce que chaque
   branche sait déjà lire — `is_attacker` / `is_defender` par `SubjectHasState` (la désignation de
   la 323.2, relue à chaque calcul), « *alone* » par `UnitIsAlone` (740.2.a) ; ce qui ne se lit pas
   dans une branche refuse la conjonction ENTIÈRE sous le nom de la branche (jamais « and »). Pour
   Wuju Bladesman et Forbidding Waste, le sujet de la condition est l'unité que la passive VISE
   (`defending_unit`, la liaison de la 84 — `FriendlyGrant::$condition` relue par objet) ; Forbidding
   Waste vise les DEUX camps (un lieu, `#le-here-dun-lieu-cible-aussi`). **Option B** — un `and`
   comme prédicat dédié : `AllOf` existe.
3. Symbol of the Solari : **refusée par son nom** — un Replacement de FIN DE COMBAT (740.3.a, la
   466) que la 120 n'a pas écrit ; `combat_tied` n'a pas de lecteur, et le « *instead* » de la 370
   intercepte un événement que rien ne crie.
4. Tests : Prepared Neophyte à 3 Might sans sort, 7 après un sort payé 4 le même tour, 3 de nouveau
   au tour suivant (le registre vidé) — un sort payé 3 puis un autre payé 1 = 4 (une somme, pas un
   maximum) ; une unité jouée pour 5 ne compte pas (`activityCardTypeIds [spell]`) ; Wielder of
   Water +2 en défense seule, 0 avec une amie au même lieu, 0 hors combat ; Wuju Bladesman +2 sur
   l'unité amie qui défend seule ; Forbidding Waste −2 sur l'unité ENNEMIE qui défend seule aussi.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des neuf, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Prepared Neophyte, Wielder of Water ou Wuju
   Bladesman. 0 gel. Le compte de conditions vraies / fausses par carte. **`make db-e2e` dans la
   batterie.**
6. Documentation : ce dossier ; `.agent/moteur.md#compter-comparer-exister` (la ligne « un cumul
   sur le tour » au présent, la conjonction) ; `make measures-index` ; si `power_spent` entre, son
   ADR et la ligne de `.agent/database.md`.

## Hors périmètre — nommé

- **Symbol of the Solari** (un Replacement de fin de Combat) ; **Jhin** (un coût alternatif à
  condition) ;
- **`static:condition:comparison` d'autres formes** (une Might sommée dans une passive — la borne
  de la 476) — refusées par leur nom ;
- **une politique CPU** — ADR 0065.
