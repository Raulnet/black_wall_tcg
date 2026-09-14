# Task 117 — le coût optionnel qui DÉSIGNE (355.12, 383.3.a.3) : « *you may kill a gear. If you do, buff me* »

**Cadrée le 2026-09-14, plan 17 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : les deux arrêts existent
(`Target` 1.25, `ResolutionCost` 1.37), et ce que cette task change est QUAND l'objet du coût est
désigné — à la finalisation, comme la 355.12 l'écrit.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `5d0ae913`, 2026-09-14)

`unsupported_node:cost_gated:optional:kill:other` — **6 cartes à obstacle unique**, en réserve
depuis le plan 9 (« *un coût optionnel qui DÉSIGNE (kill a gear, 6)* ») :

| Carte | Le texte | Le coût | Le « then » |
|---|---|---|---|
| `Adaptatron` (ogn-056-298) | *When I conquer, you may kill a gear. If you do, buff me.* | un gear (any) | `buff` — écrit |
| `Pickpocket` (sfd-074-221) | *When you play me, you may kill a gear with Energy cost ≤ 1. If you do, play a Gold gear token exhausted.* | un gear, `costBound` (88) | `create_token` + état d'entrée (96, 85) — écrits ; le token Gold compile depuis la 112 |
| `Dusk Rose Lab` (unl-209-219) | *At the start of your Beginning Phase, you may kill a unit you control here to draw 1.* | une unité amie « here » (359.3.f.1) | `draw` — écrit |
| `Jayce, Man of Progress` (ven-175-166, sfd-084-221) | *When you play me, you may kill a friendly gear. If you do, you may play a gear with Energy cost ≤ 7 from hand this turn, ignoring its Energy cost.* | un gear ami | une PASSIVE RETARDÉE (390.4) qui ignore l'Energy (356.1) — **à mesurer** : la 86 lit une remise retardée, pas un « ignore » |
| `Bottled Constellation` (ven-067-166) | *At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point.* | **TROIS** objets | `score` — écrit |

**Le refus est nommé au compilateur, avec son motif d'époque** — `RiftboundEffectCompiler.php
#le-cout-qui-designe` (:2500-2534) : « *« you may kill a gear » demande un objet du Board (355.8)
AVANT que la question « payes-tu ? » ait un sens : ce sont deux arrêts imbriqués, et
`SuspensionStage` `#jamais-les-deux` en interdit deux à la fois* » — le ⚖️ n°1 de la task-81. **La
task-83 a depuis tranché la même question pour le « you may » NU**, et la règle est la 355.12 :

```
355.12. If a spell specifies that a player may perform a Game Action on some number of Game
        Objects, then all choices are considered targeted and chosen independently of the
        decision to perform the Game Action.
```

« *Un « you may kill a gear » désigne donc son gear avec les autres cibles (355.5, 355.8), et seul le
oui/non se déplace* » (`.agent/moteur.md#le-cout-en-resolution`). Ce qui manque n'est donc pas un
second arrêt imbriqué : c'est de lire le coût d'un `cost_gated` **comme une cible de l'item**, puis
de ne poser en résolution que la question de la 383.3.a.3 — l'arrêt `ResolutionCost` existant, avec
son `rescost:accept:` / `rescost:decline:`.

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/RiftboundEffectCompiler.php:2500-2534` — `optionalBaseCost()`, le refus et le
  prédicat `paysWithItself()` ; `:2392-2451` — `cost_gated:optional`, `CostGatedInstruction` ;
- `Game/Effect/CostGatedInstruction.php` — le « *you may pay X. If you do, Y* » de la 81, dont le
  `then` vit DANS le pas ; `SuspensionStage::ResolutionCost` (1.37) ; `RiftboundOptionalCost…`
  (les actions `rescost:`) ; `.agent/moteur.md#le-cout-en-resolution` — « *la cible est choisie à la
  finalisation, et c'est la 355.12 qui le dit* » ;
- `Game/Play/TargetRequirement.php` — `costBound` (88), `zone`, `cardTypeIds`, `controller` ; la
  table des cibles `ChainItem::$choices['target:{rang}']` (355.15) ; `RiftboundTargetChoice::
  satisfiable()` (355.8) et `satisfiableAbility()` (402.3) ;
- `Game/Action/Kill` (428) — le geste ; `PlayCard::withdrawPendingAbility()` `#retiree` (383.3.a.2) ;
- la politique CPU : `first_legal_target` pour la cible, `declines_optional_costs` pour le oui/non —
  **un siège CPU ne paiera jamais**, et c'est l'aveu à publier.

## Spécification — deux tranches, un commit chacune

### T1 — le coût lu comme une cible

1. **⚖️ n°1 — l'objet du coût est une CIBLE de l'item** : **option A** — le compilateur lit le
   `kill` d'un `cost_gated:optional` comme un `TargetRequirement` au rang du pas (`target:{rang}`),
   désigné à l'étape 2 avec les autres cibles (355.12), et le `CostGatedInstruction` porte en
   résolution la seule question oui/non (383.3.a.3, arrêt `ResolutionCost`) : accepter tue la cible
   retenue (428) puis exécute le `then`, décliner saute le pas (359.3.e.6). **Une capacité dont ce
   coût n'a aucune cible légale est RETIRÉE** (383.3.a.2, `#retiree`) — le moteur offre moins que la
   règle (un « you may » sans objet aurait pu simplement être décliné), la stance déjà prise par la
   83 pour le « you may » nu et nommée telle quelle. **Option B** — un arrêt `Target` ouvert en
   résolution après le oui : deux arrêts pour un pas, ce que 1.15 ne porte pas.
2. **⚖️ n°2 — PLUSIEURS objets dans un coût** : **option A** — `Bottled Constellation` (trois
   objets, « *and/or* ») reste **refusée par son nom** (`cost_gated:optional:kill:several`) : la table
   de la 355.15 porte une cible par rang, et « trois » demanderait N rangs pour UN pas ou une cible
   à cardinalité — un chantier à part (la 820.3 de la 82 a la même forme). **Option B** — dérouler
   en trois cibles de trois rangs : les rangs sont l'adresse des arrêts, un pas à trois rangs
   casserait `#executer-n-fois`.
3. **Le `then` de Jayce** (« *you may play a gear … from hand this turn, ignoring its Energy cost* »)
   : c'est une passive RETARDÉE (390.4, `#une-capacite-retardee`) dont l'effet est `ignoresCost` sur
   l'Energy (356.1.b, la 88 l'écrit pour un `play` en résolution) — mesurer si `delayedAt()` et
   `CostResolver` `#la-remise-dune-fenetre` la portent ; sinon **refusée par son nom**
   (`delayed:applied:ignore_energy`), Jayce restant dehors avec sa raison. Les quatre autres
   entrent.
4. Tests : Adaptatron avec un gear ennemi sur le Board → cible désignée à la finalisation, question
   posée à la résolution, accepter tue et buffe, décliner ne tue pas et ne buffe pas ; sans gear →
   la déclenchée est retirée ; Pickpocket → `costBound` respecté, le token Gold entre EXHAUSTED ;
   Dusk Rose Lab → « here » (359.3.f.1) ; Bottled Constellation refusée ; un siège CPU décline
   (`declines_optional_costs`), la ligne de journal porte l'alternative.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **77/467/636**), la somme close des six, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 270 pas**) et une paire qui porte Adaptatron, Pickpocket ou Dusk Rose Lab. 0 gel.
   Le compte de `rescost:decline:` sur ces cartes — **l'aveu publié** : un siège CPU ne paie jamais.
6. Documentation : ce dossier ; `.agent/moteur.md#le-cout-en-resolution` — « *ce qui reste refusé* »
   perd `cost_gated:optional:kill:other` et gagne `:several` ; `make measures-index`.

## Hors périmètre — nommé

- **un coût à N objets** (`:several`, Bottled Constellation) et la 820.3 de la 82 : une cible à
  cardinalité, un chantier ;
- **le « you may » qui COMPOSE deux coûts** (`cost_gated:optional:composite`, 5 cartes) — la réserve
  depuis le plan 14 ;
- **une politique CPU qui paie** : la décision viendra du plan de jeu et des simulations (ADR 0065).
