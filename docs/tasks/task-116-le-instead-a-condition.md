# Task 116 — le « *instead* » à CONDITION (359.3.e, 359.3.f.4) : « *Deal 2. If it's attacking, deal 4 instead* » — un montant qui se choisit à l'exécution, pas un Replacement

**Cadrée le 2026-09-14, plan 17 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet (2026-09-14,
« on suit les recommandations en A »).** Zéro JS/CSS, **aucun schéma** : le montant se lit à
l'exécution comme un `DerivedAmount` (task-101, 359.3.f.4), et rien n'est stocké.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `5d0ae913`, 2026-09-14)

`unsupported_node:conditional:replaces_previous` — **8 cartes, la famille de tête du backlog, toutes
à obstacle unique**, sept textes :

| Carte | Le texte | La condition | Le lecteur |
|---|---|---|---|
| `Guttural Roar` (ven-072-166) | *Give a unit +2 [M] this turn. If it's [Empowered], give it +4 instead.* | la CIBLE est Empowered | `TargetState` : `is_empowered` — **nommé non écrit** (task-76 : « trois voisins… restent refusés par leur nom »), le champ `CardInstance::$empowered` existe (1.26) |
| `Tools of Empire` (ven-077-166) | *Give a unit +2 [M]. If THIS is [Empowered], +4 instead.* | la SOURCE est Empowered | un prédicat sur la source (`EmpoweredAbility`, 828, relit déjà `empowered` de la source) |
| `Platewyrm Egg` (ven-075-166) | *[Add] [1]. If this is [Empowered], [Add] [2] instead.* | la source est Empowered | idem — et c'est un `[Add]` (429), le montant d'une ressource |
| `LeBlanc, Fragmented` (unl-172-219, -a) | *[Deathknell] Draw 1. If it's your Beginning Phase, draw 2 instead.* | la PHASE courante | **aucun `BoardPredicate` ne lit la phase** — `Boardgame` la porte (`Phase::cases()`, la structure du tour) |
| `Siphoning Strike` (ven-146-166) | *Deal 4. If you control 7 or more runes, deal 7 instead.* | un COMPTE | `CountMatches` (task-84, « *les runes se comptent par ce balayage* ») |
| `Sudden Storm` (sfd-017-221) | *Deal 2. If it's attacking, deal 4 instead.* | la cible est ATTAQUANTE | la désignation (323.2, « *seul écrivain des désignations* ») — `is_attacker` est refusé ailleurs par son nom (`stun:filter:namedConditions:is_attacker`, 3 cartes) : un lecteur à écrire, qui sert deux familles |
| `Monster Harpoon` (unl-014-219) | *Deal 2. If you control a facedown card, deal 4 instead.* | une carte CACHÉE | le Hide (811) n'a aucun producteur — **reste refusée par son nom** |

**Ce que la grammaire écrit** : un nœud `conditional` à `replacesPrevious: true` juste après
l'instruction qu'il remplace — le compilateur le refuse en bloc (`RiftboundEffectCompiler.php:5774-5779`,
`conditionalStep()`). **Ce que ce n'est PAS** : un Replacement de la 370 (« *would … instead* »), qui
intercepte un ÉVÉNEMENT avant qu'il ait lieu et reste hors périmètre (task-90, `static:would_instead`).
Ici, « *instead* » porte sur l'instruction de la carte elle-même : c'est **un seul pas dont le
montant dépend d'une condition lue à l'exécution** — la 359.3.f.4, « *checked on execution of the
referencing instruction* », que la task-101 a écrite pour « *equal to my Might* ».

```
359.3.e.   (une instruction se résout dans l'ordre du texte ; une qui échoue est ignorée)
359.3.f.4. Information referenced by an instruction is checked on execution of the referencing
           instruction.
```

## Ce qui existe, `fichier:ligne`

- `Service/GameSetup/RiftboundEffectCompiler.php:5774` — `conditionalStep()`, le refus ;
  `Game/Effect/DerivedAmount.php:59` — la recette d'un montant lu à l'exécution (deux formes :
  la Might de la source, un compte × facteur), résolue par `EffectExecutor::perform()`
  (`.agent/moteur.md#un-montant-derive`) ; `Game/Effect/EffectStep.php` — `$amount: ?int` et la
  recette à côté ;
- `Game/Effect/Condition/` — les prédicats de la 84 : `CountMatches`, `UnitExists`,
  `SourceIsAtABattlefield`, `SourceIsInShowdown`, `EventFactIs`, `AllOf`/`AnyOf`/`Not`… ;
  `ExistenceConditionShape` `#trois-appelants` — le lecteur de grammaire d'une condition ;
- `Game/Play/TargetState.php:43-81` — `is_stunned`, `is_exhausted`, `is_ready`, `is_buffed` ;
  `is_empowered` est le voisin nommé (441) ; `CardInstance::$empowered` (schéma 1.26) ;
- `Game/Boardgame.php` — la phase courante (`Phase`, `TurnState`) ; `Game/Cleanup` 323.2 — les
  désignations attaquant/défenseur, et leur lecteur côté Combat (`CombatProcess`) ;
- `docs/tasks/task-101-les-nombres-derives.md` — le modèle : « *une recette, résolue au moment
  qu'écrit la règle* », la borne de la 476 pour une passive.

## Spécification — deux tranches, un commit chacune

### T1 — le montant conditionnel

1. **⚖️ n°1 — UNE instruction, un montant choisi à l'exécution** : **option A** — le compilateur
   fusionne le `conditional:replacesPrevious` avec l'instruction qu'il suit en **un seul pas**, dont
   `DerivedAmount` gagne une TROISIÈME forme : `conditional{condition: BoardPredicate, ifTrue: int,
   ifFalse: int}`, résolue par `EffectExecutor::perform()` au moment de l'exécution (359.3.f.4), la
   cible étant celle du pas (la 355.15 la porte au même rang). Le rang du pas ne bouge pas — les
   tables de cibles, de modes et d'arrêts sont clefées par le rang (`#executer-n-fois`), donc deux
   pas auraient dédoublé les cibles. **Option B** — deux pas et une branche : `branch()` ne sait pas
   suspendre (`#une-branche-ne-suspend-pas`) et un `each` snapshotterait deux fois.
2. **⚖️ n°2 — les conditions qui entrent, et le lecteur de chacune** : **option A** — entrent
   celles qu'un prédicat existant ou trivial lit : le compte de runes (`CountMatches`), la source
   Empowered (un prédicat `SourceIsEmpowered`, la lecture d'`EmpoweredAbility` sortie en
   `BoardPredicate`), la CIBLE Empowered (`TargetState::Empowered`, la valeur nommée par la 76 —
   lue au rang par la table de cibles, comme `mightBound` l'est à la résolution), la PHASE
   (`PhaseIs`, un prédicat de plateau nouveau qui lit `Boardgame` — le Deathknell de LeBlanc part
   au Cleanup, donc « *your Beginning Phase* » est la phase du tour courant ET le Turn Player, 304),
   et la désignation ATTAQUANT (`TargetState::Attacker`, lue sur la désignation de la 323.2 —
   **le même lecteur sert `stun:filter:namedConditions:is_attacker`**, 3 cartes, à entrer si c'est
   une valeur et à nommer sinon). `Monster Harpoon` **reste refusée par son nom**
   (`conditional:replaces_previous:facedown`, le Hide sans producteur). **Option B** — n'entrer que
   les conditions déjà lues : quatre cartes sur huit pour un pas qui existe déjà.
3. **Le montant remplacé peut être une RESSOURCE** (`Platewyrm Egg`, un `[Add]`) : `AddAbility`
   porte un montant entier — vérifier qu'il accepte une recette, sinon le dire (`add_resource:
   conditional`) et le laisser refusé par son nom ; **et un MODIFICATEUR** (Guttural Roar, Tools of
   Empire) : `ModifierInstruction` avec le snapshotting de la 92 (477.3.b) lit le montant AVANT de
   snapshotter.
4. Tests : Siphoning Strike à 6 puis 7 runes (4 puis 7 dégâts), Sudden Storm sur une attaquante et
   une non-attaquante, Guttural Roar sur une Empowered, Tools of Empire source Empowered ou non,
   LeBlanc mourant en Beginning Phase puis en Main Phase, Monster Harpoon refusée ; un `each` avec
   montant conditionnel lit la condition **une fois par pas** (la stance de la 101) — à trancher :
   la condition porte sur « it » (la cible) donc par CIBLE quand elle lit la cible, par pas sinon ;
   écrire les deux cas.

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **77/467/636**), la somme close des huit, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (référence **14-16, 17 270 pas**) et une paire qui porte une entrante (`grep -l` sur les 37
   listes — Sudden Storm, Siphoning Strike, LeBlanc sont probables). 0 gel. Le compte de pas où la
   condition a été vraie / fausse, relu des snapshots.
6. Documentation : ce dossier ; `.agent/moteur.md#un-montant-derive` — la table gagne sa forme
   (une phrase) ; `make measures-index`.

## Hors périmètre — nommé

- **le Replacement de la 370** (« *would … instead* », `static:would_instead` 5, `effect:replace`
  3, `replacement:entered_board` 5) : un point d'interception AVANT l'événement, toujours sans
  producteur ;
- **`Monster Harpoon`** et tout ce qui lit une carte cachée (811) ;
- **`Rage Amplifier`** (« *Your units have +1. If I'm Empowered, +2 instead* ») : c'est une PASSIVE
  (`static:conditional`), la même forme lue à la couche 477.3 — c'est la task-118.
