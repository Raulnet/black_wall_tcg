# Task 23 — `LayersResolver` : la Might dérivée (473-480)

**Cadrée le 2026-08-25 (Fable, sur demande de Raulnet). Les quatre ⚖️ sont TRANCHÉS le même jour
(Raulnet) : option A partout — les effets actifs sur `Boardgame`, Assault + Shield ensemble,
`projection.battlefields` dès la tranche 0, `DeclaredCharacteristics` pour le simulateur. Les
tranches se livrent dans l'ordre, une par une, chacune mergée avant la suivante.** Pur moteur, plus une projection. C'est le chantier que `.agent/moteur.md` nomme le plus
souvent comme « ce qui le débloquerait » : la 317.2.c (les effets « ce tour »), le producteur
`choice` de la 7b (inatteignable derrière `assault`), les capacités `static` (131 cartes), et toute
IA qui juge — `CardScorer` n'a rien à comparer tant que les cartes ne changent rien au plateau.

> **Note d'exécution** : la task touche `src/`, donc elle se mène en **worktree**
> (`.claude/worktrees/agent-a7b1a2f7fc541526d` est prêt — `vendor`, `CardAst`,
> `InteractionIndex.json` COPIÉS, jamais symlinkés). Chaque tranche re-mesure
> `riftbound:effects:coverage` **et** la paire CPU vs CPU (`#duree-cpu-16`) — c'est la première
> task depuis la 16 dont une tranche change l'**issue** d'un Combat, pas seulement sa longueur.

## Le fait

Le moteur lit la Might **imprimée** partout où la règle demande la Might **courante**.
`UnitMight::of()` a deux lecteurs — le Cleanup (323.5, la 142.4.b : « *Lethal Damage … greater
than or equal to that Unit's Might* ») et le Combat (`totalMight()` pour les dégâts, `assign()` pour
la létalité) — et deux implémentations : `RiftboundPrintedMight` (le corpus) et `DeclaredMight`
(le simulateur, sans base). Son docblock dit déjà ce que cette task est : « *C'est donc
l'emplacement du futur `LayersResolver`, pas un contournement en attendant : le jour où il existe,
il implémente cette interface et les modificateurs entrent par là sans qu'un seul appelant du
Cleanup change.* »

Ce que le corpus attend derrière cette couture, mesuré sur les 1 180 artefacts (2026-08-25) :

| Ce que le CardAst porte | Cartes / nœuds | Ce que le moteur en fait |
|---|---|---|
| mot-clef imprimé `assault` (807) | 28 cartes (X = 2 ×12, 3 ×3, 4 ×1, omis ×12) | `unsupported_keyword` |
| mot-clef imprimé `shield` (814) | 25 cartes | `unsupported_keyword` |
| mot-clef imprimé `tank` (815) | 24 cartes | `unsupported_keyword` — **pas une Might** (assignation des dégâts) |
| nœud `modifier` | **353 cartes** — `attribute: might` 211, `layer: arithmetic` 212, `ability` 191, `trait` 12 | `unsupported_node: modifier` (34 en tête de refus) |
| `modifier.duration` | `permanent` 226, `this_turn` 177, `while_condition` 6, `until_turn` 2, `while_attached` 2 | rien n'expire (317.2.c vide) |
| `modifier.operation` | `increase` 181, `grant_keyword` 110 (`ganking` 29, `assault` 25, `deflect` 20, `shield` 11), `restrict_permission` 54, `decrease` 30, `become_copy_of` 8 | — |
| Buffs (426, 701-704) | `unsupported_effect: buff` 8 | aucun compteur sur `CardInstance` |
| Might Bonus des Equipment (137, 477.3.d) | 40 cartes, schéma 2.151 (task-20) | `attach` sans handler |

Et les refus qui bornent tout : `unsupported_keyword` **224**, `unsupported_node` **184**,
`unsupported_ability: static` **131**. Ces trois lignes sont les plus grosses du rapport, et elles
sont les trois faces d'un même manque — un objet dont les caractéristiques se **dérivent**.

**Le cas vu en partie réelle** (Raulnet, session 2, 2026-08-25) : le CPU joue *Incinerate* (« Deal
2 ») sur *Flame Chompers* (Might 3). Le cycle est juste — ciblage, fenêtre, résolution, `damage: 2`,
guérison en fin de tour (317.2.b) — et **rien ne se voit** : la projection ne sert ni `damage` ni
Might, et le plateau n'a aucun marqueur de blessure. La Might dérivée est la donnée qui rendra ce
chiffre lisible ; sans elle, servir `damage` seul serait servir un numérateur sans dénominateur.

## Références

- **473-480** — les couches : 477 l'ordre (Trait → Ability → Arithmetic, et dans Arithmetic les
  hausses avant les baisses, 477.3.e), 476 le point fixe (« *applied repeatedly until … no changes* »),
  477.3.b le **snapshotting** d'une limitation, 478-479 la **dépendance**, 480 le **timestamp**
  (« *not rote values* », relatif, perdu quand le texte devient Inactive — 480.2).
- **807** Assault (« *While I am an attacker, I have +X [M]* », X omis = 1, valeurs **sommées**
  807.2), **814** Shield (le miroir, défenseur), **815** Tank (assignation, pas Might).
- **142.4.b** Lethal Damage contre la Might **courante** ; **707-711** Mighty (≥ 5, évalué sur la
  Might courante sur le Board, **imprimée** hors Board — 711).
- **701-704** Buffs : un compteur, un seul par unité (702.3), **+1 Might chacun** (703).
- **137 / 477.3.d** Might Bonus, appliqué dans Arithmetic tant qu'attaché.
- **317.2.c** — « *All 'this turn' effects expire simultaneously* », sous-étape 3d de l'Ending
  Special Cleanup (à côté de la 3c qui soigne, écrite par la task-05).
- **323.2** — les désignations Attacker/Defender sont posées par le Cleanup (`statusMarkers`), seul
  écrivain (464.2.c.3.a).
- `docs/PROJECT_GUIDELINES.md` §7.3 — `CardInstance` refuse les statistiques résolues par couches.
- `UnitMight` `#pourquoi-une-couture`, `#frontiere`, `#null` ; `DeclaredMight` ; `CardInstance`.

## Le principe qui découpe la task

**Une caractéristique se dérive, un effet se stocke.** La Might d'une unité n'est jamais un champ :
elle se recalcule à chaque lecture depuis la Might imprimée, les mots-clefs imprimés, les désignations
du Combat, les compteurs, et la liste des **effets actifs** — et cette liste-là est un fait du plateau
qu'aucune lecture ne retrouve (un `+2 [M] this turn` posé au tour 4 n'est écrit nulle part ailleurs),
donc elle entre dans le snapshot. C'est la doctrine de `TurnState` (dérivé, jamais stocké) et de
`Showdown` (stocké parce que rien ne le redérive) appliquées ensemble, chacune à sa moitié.

Trois conséquences qui ordonnent les tranches :

1. **la première tranche n'a besoin d'aucun état** — Assault et Shield se dérivent de trois choses
   déjà sur le plateau (Might imprimée, mot-clef imprimé, désignation 323.2). Zéro schéma, zéro
   handler : un résolveur qui remplace `RiftboundPrintedMight` et rien d'autre ;
2. **la seconde en a un** — le premier `modifier` à durée demande la liste des effets actifs
   (montée de `SCHEMA_VERSION`, 1.16) et la 317.2.c pour la vider ;
3. **le point fixe, la dépendance et le snapshotting n'ont pas de producteur** tant qu'aucun effet
   à limitation (« *to a max of 5* ») ni aucun effet qui en altère un autre n'est exécutable. Ils
   sont **nommés et non écrits**, avec le cas du règlement qui les débloque (479, Discipline +
   passive « increased to 5 »), et un test daté verrouille que le résolveur **lève** devant une
   limitation plutôt que de l'ignorer.

## Existant

- `UnitMight` (interface), `RiftboundPrintedMight` (corpus, mémorisé par `cardId`), `DeclaredMight`
  (map déclarée, simulateur) — les deux lecteurs `Cleanup::outstandingBoardState()` et
  `CombatProcess::totalMight()`/`assign()`.
- `Showdown::designationOf()` + `Cleanup` 323.2 → `CardInstance::statusMarkers()` porte `attacker`
  / `defender` (seul écrivain aujourd'hui de ces marqueurs).
- `CardInstance` : `damage`, `exhausted`, `attachedToInstanceId`, `statusMarkers` — **aucune
  statistique**, par doctrine.
- `RiftboundEffectCompiler` : `IGNORED_KEYWORDS = [action, reaction, hidden]`,
  `assertIgnorableKeyword()` refuse tout mot-clef à valeur (`:valued`), `UnsupportedNode` pour
  `modifier`. `RiftboundCardAstReader` mémorise les artefacts par carte.
- `Cleanup::expireThisTurnEffects()` — nommée, vide (317.2.c).
- `GameEvent` / `UnemittedEvent::BecameMighty` (709) — l'événement existe dans la table, sans
  émetteur.
- Le rapport `riftbound:effects:coverage` et les deux listes de `RiftboundPlayableCardsTest` (22 / 25).
- La dette `projection.battlefields`, vue de trois endroits (`.agent/moteur.md`, fin) — les unités
  d'un Battlefield sont dessinées depuis `state.*`.

## Spécification — cinq tranches verticales

### Tranche 0 — la remesure et le résolveur vide

Un `LayersResolver` dans `Game/Layers/` qui implémente `UnitMight` et rend **exactement** ce que
`RiftboundPrintedMight` rend (il l'enveloppe : la Might imprimée est la couche 0), branché à la
place de celui-ci dans les deux lecteurs ; `DeclaredMight` devient sa source « déclarée » pour le
simulateur. Aucun chiffre ne bouge — `make test`, les scénarios task-08, la paire CPU vs CPU (30
parties, mêmes graines) reproduits à l'identique, et c'est la preuve que la couture tient. La tranche
re-mesure `effects:coverage` et publie la baseline de la task.

### Tranche 1 — Assault et Shield (807, 814) : la Might qui dépend d'une désignation

Le résolveur lit le mot-clef imprimé (via `RiftboundCardAstReader`, X omis = 1, valeurs sommées) et
la désignation sur `statusMarkers` : `+X` tant que l'unité est Attacker (807.1.d.1) ou Defender.
Le compilateur cesse de refuser `assault` et `shield` **imprimés** (ils sortent du refus
`:valued` comme cas nommés, pas par élargissement d'`IGNORED_KEYWORDS` — un mot-clef de Might n'est
pas « seulement une permission », il est **appliqué**). Hors Board, la Might reste imprimée (711).

Ce qui change, et qu'on mesure : `totalMight()` en Combat, la létalité en assignation, le 323.5.
Cartes attendues : les 28 + 25 porteurs, **moins** celles qu'un autre motif retient (à publier,
comme la 7b l'a fait). `Chemtech Enforcer` (ogn-003-298, `[Assault 2]` + Play effect discard) est
le cas canonique : il fait **atteindre** le producteur `choice` de la 7b pour la première fois
depuis le corpus — le scénario task-22 `defausse-attendue` et son parcours Playwright, écartés le
2026-08-24 faute de carte, **s'écrivent dans cette tranche**.

Remesure CPU vs CPU obligatoire : un Attacker qui frappe plus fort change des issues, pas des
longueurs.

### Tranche 2 — le `modifier` arithmétique à durée, et la 317.2.c

Le handler du nœud `modifier` pour `layer: arithmetic`, `attribute: might`, `operation: increase`
/ `decrease`, `amount: constant`, `duration: this_turn` **ou** `permanent`, cible unique (le
producteur `target` de la 355.8 existe). Un effet appliqué devient un `ActiveEffect` sur
`Boardgame` — source, cible, couche, opération, montant, durée, **rang d'arrivée** (le timestamp de
la 480, qui « *n'est pas une valeur* » mais un ordre : l'ordre de la liste suffit, 480.3) — et le
résolveur le lit dans l'ordre de la 477.3.e (hausses puis baisses). **Schéma 1.16.** La 317.2.c
vide les `this_turn` à la sous-étape 3d. Un effet dont la cible quitte le Board tombe (359.3.e.12).

Refus maintenus et comptés : `amount` non constant (`stat_ref`, `double_attribute`), toute
**limitation** (« *to a max* », « *to a min* » — le snapshotting 477.3.b lève, test daté),
`while_condition`, `until_turn`, cibles multiples `each`.

### Tranche 3 — les Buffs (426, 701-704) : un compteur, +1

Le handler `buff` (Limited Action 426) : un compteur unique par unité (702.3, la seconde pose ne
fait rien), lu par le résolveur en Arithmetic (+1, 703), retiré par `spend` s'il a un producteur,
tombant avec l'unité. `CardInstance` gagne le compteur (**objet** de la 704, pas une statistique —
c'est la frontière de §7.3, à écrire dans le docblock). Émetteur `unit_buffed` avec le handler, la
règle de `#grain-action` (cas 3) : un handler sans son cri est le mensonge du 2026-08-16.

### Tranche 4 — `grant_keyword` (couche Ability, 477.2) et le point fixe de la 476

Le premier effet de la couche **Ability** : « *give it [Assault 2] this turn* » — un mot-clef
accordé se somme au mot-clef imprimé (807.2), donc le résolveur de la tranche 1 lit désormais
**deux** sources. C'est ici que la 476 devient observable (l'exemple de Fiora : une couche qui
dépend d'une autre), et que le point fixe s'écrit — borné, avec un plafond qui lève, comme la 322.
Puis les `restrict_permission` / `grant_permission` (54 + 18), qui ne touchent pas la Might et sont
une autre task.

### Ce que chaque tranche livre aussi — la projection

**`projection.battlefields`** se paie à la tranche 0 ou 1 (⚖️ n°3) : le champ, sa garnison décrite
(le même décrivant que `card` et `source`), son contrôleur, et pour chaque unité `damage` **et**
`might` — la Might **dérivée**, servie, jamais recalculée par l'écran. La lecture `state.battlefields`
de `.agent/plateau.md#poser-une-carte` tombe avec. Le marqueur de blessure reste une **remontée au
design** (aucun composant du thème) ; ce que la task rend est la donnée.

## Décisions ⚖️

### ⚖️ n°1 — où vit la liste des effets actifs, et ce qu'elle porte

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-25)** : `Boardgame::$activeEffects`, liste ordonnée d'`ActiveEffect`
  (source `instanceId`, cible `instanceId`, couche, opération, montant, durée, **rien d'autre**) ;
  l'ordre de la liste **est** le timestamp (480.1.a : « *not rote values* »). Schéma 1.16 avec sa
  discipline : un payload 1.15 se lit « aucun effet actif », exact puisque rien n'en posait.
  La Might n'y est jamais — elle se dérive.
- **Option B** : ranger l'effet sur la cible (`CardInstance::$modifiers`). Refusable : un effet
  « *units you control here* » n'a pas **une** cible, et §7.3 refuse déjà que l'instance porte ce
  qui se résout par couches.

### ⚖️ n°2 — le grain de la tranche 1 : Assault + Shield ensemble, ou Assault seul

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-25)** : les **deux**, même commit — c'est le même code lu par deux
  désignations, et livrer l'un sans l'autre fausserait tous les Combats d'une remesure (un attaquant
  renforcé contre un défenseur qui ne l'est pas).
- **Option B** : Assault seul, Shield en 1b. Coût : une remesure CPU vs CPU qu'on sait biaisée.

### ⚖️ n°3 — `projection.battlefields` : dans cette task, ou toujours dehors

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-25)** : à la tranche 0 (le champ, la garnison, `damage`, `might` imprimée),
  enrichie sans changement de forme par les tranches suivantes. Sans elle, **rien de ce que la task
  change n'est visible** dans un navigateur, et la seule vérification serait la base — c'est la
  situation de *Incinerate* en session 2, reproduite exprès.
- **Option B** : dehors, la dette reste vue de ses trois endroits. Coût : une task moteur entière
  qu'aucun parcours Playwright ne peut constater.

### ⚖️ n°4 — le simulateur et les scénarios task-08 : déclarer les mots-clefs, ou brancher le corpus

`DeclaredMight` déclare la Might par `cardId` parce que le simulateur court sans base. La tranche 1
lit des **mots-clefs** ; un scénario qui éprouve un Combat avec Assault doit donc pouvoir les
déclarer aussi.

- **Option A (recommandée, et TRANCHÉE — Raulnet, 2026-08-25)** : `DeclaredMight` devient `DeclaredCharacteristics` — Might **et**
  mots-clefs à valeur, par `cardId` — même geste, même docblock (« une map vide est une
  déclaration »). Le résolveur ne sait pas d'où viennent les imprimés.
- **Option B** : un second runner à corpus. Refusé d'avance par `.agent/moteur.md` (« la seconde
  façon de jouer un pas que cette famille existe pour éviter »).

## Prescrit sans arbitrage

- **`CardInstance` ne porte jamais une Might**, ni imprimée ni dérivée (§7.3, `UnitMight`
  `#pourquoi-une-couture`) ; le compteur de Buff est un objet (704), pas une statistique ;
- **le résolveur est une fonction pure** de `(Boardgame, lecteur d'imprimés)` — pas de cache entre
  deux lectures (un Cleanup en fait onze), les tests de `Game/` restent sans base ;
- **hors Board, la Might est imprimée** (711) — un `+2 this turn` ne suit pas une unité au Trash, et
  le look-back de la 359.3.e.13 (`Death from Below`, « *it had 3 [M] or less* ») lit la Might
  **au moment du Kill**, ce que l'effet actif tombé avec l'unité ne permet plus — à nommer dans la
  tranche 2, pas à résoudre ;
- **chaque tranche re-mesure** `effects:coverage` (les refus par cartes, publiés avec leur nouveau
  motif) **et** la paire `Lux Proving Grounds` / `Garen Proving Grounds` (30 parties, graines 1-30),
  et compare à `#duree-cpu-16` — une issue qui bouge est le résultat, pas un défaut ;
- **le compilateur refuse par le nom** ce que le résolveur ne sait pas (`modifier:limited`,
  `modifier:while_condition`, `keyword:granted` avant la tranche 4) — jamais un `default` silencieux ;
- **`became_mighty` (709) reste dans `UnemittedEvent`** jusqu'à ce qu'une transition soit
  observable — la tranche 2 est la première où une Might franchit 5 ; l'émetteur arrive avec elle ou
  se refuse nommément ;
- **Tank (815), Deflect (809), Accelerate (805), Ganking, Ambush, Hunt** ne sont pas des
  caractéristiques de Might : ils restent refusés sous leur nom, et chacun est une autre task.

## La recette (esquisse — à affiner au tranchage)

1. `make test` (les scénarios task-08 gagnent un Combat à Assault, un `+2 this turn` qui expire à la
   3d, un Buff qui ne se pose pas deux fois) ; stan muet, baseline inchangée, cs ;
2. `riftbound:effects:coverage` avant/après **par tranche**, les cartes déplacées nommées ;
3. la paire CPU vs CPU, 30 parties, mêmes graines, tableau comparé à `#duree-cpu-16` ;
4. `make js-e2e` avec un parcours sur `projection.battlefields` (`damage`/`might` servis), et le
   parcours `defausse-attendue` à la tranche 1 ;
5. le grep `state.battlefields` dans `public/js/` : **zéro** après la tranche 0/1 (⚖️ n°3 A).

## Critères d'acceptation

- `UnitMight` a **une** implémentation de moteur (`LayersResolver`) et une déclarée ; aucun lecteur
  du Cleanup ni du Combat n'a changé de signature ;
- un payload 1.15 se relit sans erreur et sans effet actif ;
- `assault` / `shield` imprimés ne sont plus un motif de refus ; `Chemtech Enforcer` est jouable
  **et** son discard pose une attente `choice` en partie réelle ;
- un `+2 [M] this turn` cesse à la sous-étape 3d, et un test le tient au pas près ;
- une limitation (477.3.b) **lève** ; un test daté le verrouille ;
- `effects:coverage` : `unsupported_keyword` et `unsupported_node: modifier` descendent, chaque carte
  déplacée sous un motif plus précis ou dans la liste jouable ; `#grain-action` relu.

## Hors périmètre — nommé

- la dépendance (478-479) et le snapshotting (477.3.b) — sans producteur, ils lèvent ;
- la couche Trait (477.1 : `set_trait`, `become_copy_of` 8, `grant_tag`) ;
- les permissions (`restrict_permission` 54, `grant_permission` 18) — pas une Might ;
- le Might Bonus des Equipment (137, 477.3.d) — derrière le handler `attach` (task à part, avec
  l'Effect Text de la task-20) ;
- `Mighty` comme condition (`while_condition` 6) et son événement (709) ;
- toute politique CPU qui **choisit** en lisant une Might — `first_legal_target` reste un aveu, et
  c'est précisément la mesure que cette task rend possible pour la suivante (`CardScorer`).
