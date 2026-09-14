# Task 121 — la SOURCE des dégâts (417) : « *They deal damage equal to their Mights to each other* » — une unité qui frappe à la place de la carte

**Cadrée le 2026-09-14, plan 18 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : la source d'un dégât est
un fait de l'ÉVÉNEMENT (`EmittedEvent.source`, qui existe), et le montant une recette lue à
l'exécution (`DerivedAmount`, 101/116/119).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `f716d8de`, 2026-09-14)

`unsupported_field:deal_damage.source` — **6 cartes à obstacle unique**, la plus grande famille
restante après les Replacements :

| Carte | Le texte | La forme |
|---|---|---|
| `Challenge` (ogn-128-298) | *Choose a friendly unit and an enemy unit. They deal damage equal to their Mights to each other.* | DUEL : deux cibles, deux dégâts croisés |
| `Gentlemen's Duel` (ogs-008-024) | *Give a friendly unit +3 [M] this turn. Then choose an enemy unit. They deal damage equal to their Mights to each other.* | duel après un modificateur |
| `Marching Orders` (sfd-114-221) | *[Repeat] [3] … Choose a friendly unit anywhere and an enemy unit at a battlefield. They deal damage equal to their Mights to each other.* | duel, `[Repeat]` (82) |
| `Carnivorous Snapvine` (ogn-149-298) | *When you play me, choose an enemy unit at a battlefield. We deal damage equal to our Mights to each other.* | duel SOURCE ↔ cible |
| `Last Breath` (ogn-260-298) | *Ready a friendly unit. It deals damage equal to its Might to an enemy unit at a battlefield.* | un seul sens, source = une cible liée |
| `Alpha Strike` (unl-192-219) | *Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields.* | une RÉPARTITION — **reste refusée** (`distribution`, 119) |

```
417.   Deal — Spells, Units, Abilities, and other game effects may Deal Damage to units.
417.x  (la source d'un dégât : ce qui l'inflige ; 465.2 pour le combat)
```

Le champ `deal_damage.source` du CardAst dit QUI inflige : la carte (le défaut, lu) ou un objet
LIÉ (`target_binding` — « *it* », « *they* », « *we* »). Le compilateur refuse le second par son nom.
Ce que la source change : le **montant** (la Might de CET objet, lue à l'exécution — 359.3.f.4),
l'**événement** (`EmittedEvent.source` — un « *when I deal damage* » doit voir l'unité, pas le
sort), et la 355.15 (les cibles sont dans la table de l'item, pas dans le geste).

## Ce qui existe, `fichier:ligne`

- `Game/Action/` — le geste des dégâts (417 ; `Deal…`), `EmittedEvent::$source` (98) ;
  `Game/Effect/DerivedAmount.php:182-206` — `ofSourceStat()`, `ofModifiedStat()` (119), `ofCount()`,
  `ofCondition()` (116) ; il manque **« la Might d'une cible LIÉE au rang N »** ;
- `RiftboundEffectCompiler` — le refus `unsupported_field:deal_damage.source` ; `#executer-n-fois`
  (82, `[Repeat]`) ; la liaison `target_binding` (359.3.e.14, task-35) ;
- `Game/Layers/UnitMight` — la Might courante ; `docs/tasks/task-101-les-nombres-derives.md`.

## Spécification — deux tranches, un commit chacune

### T1 — la source liée

1. **⚖️ n°1 — un duel est DEUX pas de dégâts, chacun avec sa source** : **option A** — le
   compilateur déroule « *They deal damage equal to their Mights to each other* » en deux
   instructions `deal_damage` au MÊME rang de cibles (A frappe B avec la Might de A ; B frappe A
   avec la Might de B), chacune portant `source: binding N` et un `DerivedAmount::ofBoundStat(N,
   Might)` — la forme de plus. Les deux dégâts sont infligés « *to each other* », donc les deux
   Might se lisent AVANT le premier coup (359.3.f.4 : à l'exécution de l'instruction — et les deux
   instructions sont le même pas de résolution, un Cleanup n'ayant pas lieu entre elles, 321).
   **Option B** — un geste `duel` à part : un vocabulaire de plus pour deux dégâts.
2. **`EmittedEvent.source` porte l'UNITÉ** qui frappe, pas la carte : « *when I deal damage* »
   (à mesurer : quels écouteurs) voit l'unité ; `cause_kind` (355.9.a.2, 98) garde l'item qui
   RÉSOUT pour la mort qui en découle (« *with a spell* »).
3. **Alpha Strike reste refusée** (`distribution`, 119 — `UNREPRESENTED_FIELDS`).
4. Tests : Challenge — A(3) et B(5) : A prend 5, B prend 3, les deux lues avant le premier coup ;
   Gentlemen's Duel — le +3 s'applique avant le duel (359.3.d) ; Carnivorous Snapvine — la source
   est la carte elle-même en tant qu'unité posée ; Last Breath — un seul sens ; Marching Orders
   avec `[Repeat]` — deux duels, deux choix de cibles (820.2.a).

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **85/481/614**), la somme close des six, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Challenge, Gentlemen's Duel, Last Breath ou
   Carnivorous Snapvine. 0 gel. Le compte de duels résolus et de morts qui en découlent.
6. Documentation : ce dossier ; `.agent/moteur.md#un-montant-derive` — la forme de plus ;
   `make measures-index`.

## Hors périmètre — nommé

- **une répartition** (Alpha Strike, `distribution`) ;
- **« *when I deal damage* »** comme déclencheur : si un écouteur existe, il s'ouvre par la source
  posée ici — à mesurer, pas à écrire à part.
