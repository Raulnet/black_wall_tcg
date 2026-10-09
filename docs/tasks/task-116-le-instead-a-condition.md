# Task 116 — le « *instead* » à CONDITION (359.3.e, 359.3.f.4) : « *Deal 2. If it's attacking, deal 4 instead* » — un montant qui se choisit à l'exécution, pas un Replacement

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
  (`src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive`) ; `Game/Effect/EffectStep.php` — `$amount: ?int` et la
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
6. Documentation : ce dossier ; `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive` — la table gagne sa forme
   (une phrase) ; `make measures-index`.

## Hors périmètre — nommé

- **le Replacement de la 370** (« *would … instead* », `static:would_instead` 5, `effect:replace`
  3, `replacement:entered_board` 5) : un point d'interception AVANT l'événement, toujours sans
  producteur ;
- **`Monster Harpoon`** et tout ce qui lit une carte cachée (811) ;
- **`Rage Amplifier`** (« *Your units have +1. If I'm Empowered, +2 instead* ») : c'est une PASSIVE
  (`static:conditional`), la même forme lue à la couche 477.3 — c'est la task-118.

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-14

Rejouables telles quelles (`set -a; . ./.agentenv; set +a` d'abord, dans le worktree) :

```bash
make effects-coverage
php bin/console riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30
php bin/console riftbound:game:measure --deck1="Leblanc Tempo Primer" --deck2="Teemo Turbo Tempo" --runs=30
```

### La couverture

| | avant (`c5413ddc`) | après |
|---|---|---|
| jouables avec effet | 77 | **81** |
| exécutables sans effet | 467 | **471** |
| refusées | 636 | **628** |
| déclencheurs inertes | 4 | 4 |

**HUIT cartes quittent la colonne refusée et AUCUNE n'y entre.** Le motif
`unsupported_node: conditional:replaces_previous` passe de **8 à 0** — il n'existe plus sous ce
nom, chaque reste portant le sien.

### La somme close des HUIT

| Carte | Issue | Détail |
|---|---|---|
| `Guttural Roar` (ven-072-166) | **entre** | `is_empowered` sur la cible liée, sur un `modifier` |
| `Siphoning Strike` (ven-146-166) | **entre** | le COMPTE de la task-84, sans aucun sujet |
| `Sudden Storm` (sfd-017-221) | **entre** | `is_attacker` sur la cible liée |
| `LeBlanc, Fragmented` (unl-172-219) | **entre** | `PhaseIs`, lisible sous un *look-back* |
| `LeBlanc, Fragmented` (unl-172a-219) | **entre** | idem |
| `Platewyrm Egg` (ven-075-166) | refusée | `unsupported_effect: add_resource:conditional` |
| `Monster Harpoon` (unl-014-219) | refusée | `unsupported_node: conditional:replaces_previous:existence:named_conditions` |
| `Tools of Empire` (ven-077-166) | refusée | `targeting_effect: modifier:reference` — **ÉCART AU CADRAGE** |

**⚠️ L'ÉCART AU CADRAGE est `Tools of Empire`**, et il est du genre que le backlog annonce à chaque
passage (« *ce nombre est un PLAFOND* ») : le dossier la comptait « à obstacle unique », elle en
porte un **second**. La cible de sa branche est écrite `determiner: "a"` **avec** une
`reference: target_binding` — « désigne une unité » et « c'est celle-là » dans le même nœud —, quand
`Guttural Roar` écrit la même phrase en `determiner: "self"`. C'est un fait de **grammaire**, hors
périmètre de cette tranche ; la fusion, elle, la traite comme les autres.

**`Platewyrm Egg` est le cas que le point 3 du cadrage demandait de vérifier, et la réponse est
non** : `AddAbility` porte un `int` nu, et `RiftboundActivatedAdds::abilityOf()` exige un nœud
`add_resource` **à la racine** de la capacité — une capacité dont l'effet est une séquence n'est
donc pas reconnue comme un `[Add]` (429.2). Une recette n'y a nulle part où vivre, et la compiler
ferait diverger le montant que l'offre annonce de celui que la résolution crédite. Refusée par son
nom.

### Ce que le ⚖️ n°2 a ouvert EN PLUS, et qui n'était pas dans les huit

`TargetState` gagne `is_empowered` et `is_attacker`, et le **même** enum sert les filtres de cible.
Les quatre refus `{move,stun}:filter:namedConditions:is_attacker` (3 + 1) tombent donc :

| Carte | Issue |
|---|---|
| `Overzealous Fan` (sfd-128-221) | **jouable** |
| `Thwonk!` (sfd-040-221) | **jouable** |
| `Shadow` (unl-194-219) | **jouable** — et SIXIÈME capacité du corpus à atteindre les fenêtres 338.1.a / 347.1 |
| `Existential Dread` (unl-134-219) | reste refusée, sur `conditional:replaces_previous:then:differs` |

**⚠️ `Overzealous Fan` est LA carte de la demande de Raulnet** (session 20, 2026-08-16 : « *je ne
peux pas la jouer et rien ne me dit pourquoi* »). Elle a porté **quatre motifs successifs**, chacun
plus profond que le précédent — `unemitted_event`, puis `cost_gated:optional`, puis
`cost_gated:optional:kill`, puis `move:filter:namedConditions:is_attacker` — et elle **n'en porte
plus aucun**. C'est la fin que la direction de `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action` promettait.

Conséquence sur deux tests qui l'exerçaient comme TÉMOIN d'un refus : ils sont re-pointés sur
`First Mate` (ogn-132-298), qui porte le même genre — un FILTRE que le ciblage ne lit pas, ici le
« *another* » de la 740 (`targeting_effect: ready:filter:excludes`).

### Les deux paires CPU contre CPU — 30 parties, graines 1..30

| Paire | Score | Pas | Terminées | Gels |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **14-16** | **17 270** | 30/30 | **0** |
| `Leblanc Tempo Primer` / `Teemo Turbo Tempo` | 26-4 | 10 660 | 30/30 | **0** |

**La paire de référence est INCHANGÉE au pas près** — 14-16 et 17 270 pas, la mesure que la task-107
publie —, et c'est ce qu'on attendait : aucune des deux listes ne porte une carte entrante.

<a id="vrai-faux"></a>
### Le compte de pas où la condition a été VRAIE / FAUSSE

La seconde paire a été choisie pour ça : `Leblanc Tempo Primer` porte **3 exemplaires** de
`LeBlanc, Fragmented` (un en Champion Zone, deux au main deck), et c'est la **seule** carte fusionnée
qu'une des 37 listes du corpus contienne — `Sudden Storm`, `Siphoning Strike` et `Guttural Roar` n'y
figurent nulle part (`grep -l` sur `Resources/Decks/*.txt`).

Relu des snapshots, sans rien instrumenter :

```sql
SELECT s.state::jsonb->>'currentPhase' AS phase,
       t->>'seatIndex' AS siege,
       s.state::jsonb->>'turnPlayerIndex' AS tour_de,
       count(*) AS n
FROM game_snapshots s, LATERAL jsonb_array_elements(s.state::jsonb->'pendingTriggers') t
WHERE t::text LIKE '%unl-172%'
GROUP BY 1, 2, 3;
```

| Déclenchements | Phase | Siège | Tour de | Condition |
|---|---|---|---|---|
| **7** (5 parties) | `main` | 0 | 1 | **FAUSSE** |

**Sept Deathknells, sept fois `draw 1`, zéro fois `draw 2`.** C'est un résultat et non un défaut : la
condition demande la Beginning Phase **du contrôleur** (304), et un Deathknell part au Cleanup (321)
— or rien ne tue une unité pendant sa propre Beginning Phase dans ces trente parties. Le nombre
imprimé est donc celui qui s'applique, ce qui est exactement ce que la carte dit.

**Ce que ça ne mesure PAS** : la branche `ifTrue` n'a aucun occupant *en partie*. Elle est éprouvée
au moteur (`EffectExecutorTest` `#le-montant-conditionnel`, les deux réponses sur le même pas) et à
la compilation (`RiftboundConditionalAmountTest`), et le dire est plus juste que de fabriquer un
plateau pour publier un « 1 ».

**`Overzealous Fan` est réellement atteinte** dans la seconde paire — **68 lignes de
`session_decisions`** portent son identifiant —, mais son « *when I defend* » n'est parti dans aucune
des trente parties.

## Journal des .agent

- **`src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md#un-montant-derive`** — la recette passe de deux formes à **trois**, et la
  troisième a son paragraphe (`#le-instead-est-un-montant`) : ce que le compilateur fusionne,
  pourquoi le rang ne bouge pas, les deux prédicats entrants, et l'exception `each` avec son zéro
  occupant ;
- **`src/Plugin/Riftbound/.agent/moteur/10-ciblage.md#letat-dun-objet`** — `TargetState` passe de quatre valeurs à **six**
  (`is_empowered`, `is_attacker`), avec ce que la seconde a de particulier (un marqueur de la 323.2
  et non un champ nommé) et le fait qu'elle a vidé quatre refus de ciblage. `is_token` reste le seul
  voisin nommé non écrit.

**Aucun schéma ne monte** — ni `Boardgame::SCHEMA_VERSION` ni le CardAst : rien n'est stocké, la
condition se relit à l'exécution (359.3.f.4).
