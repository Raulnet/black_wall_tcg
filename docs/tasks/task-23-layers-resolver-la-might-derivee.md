# Task 23 — `LayersResolver` : la Might dérivée (473-480)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 38 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
de `docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#poser-une-carte` tombe avec. Le marqueur de blessure reste une **remontée au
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

---

## Tranche 0 — livrée (2026-08-25)

**Le résolveur vide, la preuve de la couture, et `projection.battlefields`.** Rien ne bouge dans le
jeu, et c'est le livrable : le seul contrôle capable de dire qu'un branchement n'a rien changé est
que trente parties reproduisent leurs chiffres au chiffre près.

### Livré

| Quoi | Où |
|---|---|
| `PrintedCharacteristics` — la **couche 0**, « qu'est-ce que la carte imprime » | `Game/Layers/PrintedCharacteristics.php` |
| `LayersResolver` — la seule implémentation de moteur d'`UnitMight`, `#vide` | `Game/Layers/LayersResolver.php` |
| `DeclaredMight` → **`DeclaredCharacteristics`** (⚖️ n°4 A), source déclarée | `Game/Layers/DeclaredCharacteristics.php` |
| `RiftboundPrintedMight` cesse d'implémenter `UnitMight` et implémente la couche 0 | `Service/GameSetup/RiftboundPrintedMight.php` |
| Deux alias au lieu d'un — `UnitMight` → résolveur, `PrintedCharacteristics` → corpus | `config/services.yaml` |
| `projection.battlefields` (⚖️ n°3 A) — champ, contrôleur, `contestedBy`, garnison décrite avec `damage` et `might` | `Service/GameSetup/RiftboundBattlefieldView.php` |
| `board.js` lit `projection.battlefields` ; `move.js` **nomme** le lieu | `public/js/session/board.js`, `move.js` |
| Le script de remesure, **suivi** pour la première fois | `scripts/measure-cpu-vs-cpu.php` |

**Aucun lecteur du Cleanup ni du Combat n'a changé de signature**, ce qui était le critère
d'acceptation n°1 : `Cleanup::outstandingBoardState()` et `CombatProcess::totalMight()`/`assign()`
sont intacts, et le seul diff de `Cleanup`/`CombatProcess` est… aucun.

### Trouvé

- **`UnitMight` posait DEUX questions sous un seul nom**, et le docblock de
  `RiftboundPrintedMight` l'avouait déjà (« Imprimé, et le mot est un aveu »). Les séparer est ce
  qui permet au résolveur de **ne pas savoir d'où viennent les imprimés** — corpus en partie
  réelle, map déclarée dans un scénario — et c'est la condition du ⚖️ n°4. La question de sortie
  reste dans `Game/Cleanup/` (c'est celle que la 142.4.b pose au Cleanup) ; l'interface **n'a pas
  déménagé**, et ce qui la déplacerait serait un troisième lecteur, pas un rangement ;
- **les scénarios rejouables traversent désormais le résolveur**, ce qui n'était pas acquis :
  `GameScenarioRunner` construisait un `DeclaredMight` et le passait tel quel au `Cleanup`. Il
  construit maintenant `new LayersResolver(new DeclaredCharacteristics($scenario->might))`, donc la
  famille éprouvera les couches de la tranche 1 sans une ligne de plus — un runner resté sur la map
  nue n'aurait jamais vu un `[Assault 2]` ;
- **`DeclaredCharacteristics` ne déclare toujours QUE la Might** (écart mineur au cadrage, assumé) :
  la map de mots-clefs arrivera avec le lecteur qui l'interroge, tranche 1. Un champ que personne ne
  lit ne dit pas s'il est juste, et une implémentation corpus qui rendrait `[]` en attendant
  affirmerait « cette carte n'a aucun mot-clef » — ce que les 28 + 25 porteurs du corpus démentent.
  **Le renommage, lui, est payé maintenant** : le faire à la tranche 1 aurait rouvert les treize
  mêmes fichiers de test pour une raison étrangère à ce qu'elle livre ;
- **la clef `might` d'une carte décrite change de sens selon la zone, et c'est la règle qui le
  veut** : `RiftboundHandView` sert la Might imprimée, ce qui est **exact** en main (711 — hors du
  Board, on lit l'imprimée) ; `RiftboundBattlefieldView` l'écrase par celle du résolveur. Une clef,
  une question, deux réponses parce que la règle en donne deux ;
- **la 711 est vraie par VACUITÉ aujourd'hui**, et c'est nommé plutôt que promis : le résolveur ne
  connaît que la couche 0, donc aucune garde ne l'obtient. La tranche 2 sera la première à devoir la
  tenir réellement, et elle nommera dans la foulée le look-back de la 359.3.e.13 ;
- **le champ `projection.battlefields` a fait tomber la DERNIÈRE lecture de `state` du navigateur**,
  et les trois autres qu'`.agent/moteur.md` listait (`state.players`, `state.turnPlayerIndex`,
  `state.firstPlayerIndex`) n'avaient déjà plus de lecteur depuis la suppression du JS du plateau.
  Le grep `state.` sur `public/js/` ne rend plus que des `projection.state` — les deux axes de la
  310, qui portent le même mot et ne sont pas le snapshot ;
- **`RiftboundSessionProjection` a onze dépendances**, une de plus que `.agent/conventions.md`
  n'en autorise. Le dépassement est **justifié sur place** plutôt que résolu par un découpage
  artificiel : la classe ne gagne pas une responsabilité, elle sert un champ. Ce qui la découperait
  vraiment est un regroupement des vues de **zone** (Base, Chain, Battlefields), et ce n'est pas le
  travail d'une tranche qui livre un résolveur.

### Mesuré

**La paire `Lux Proving Grounds` / `Garen Proving Grounds`, 30 parties, graines 1-30, base jetable
`black_wall_tcg_measure_test`, vrai chemin (`RiftboundStartGameSession` + `advance()` en boucle),
198,5 s.** Chaque colonne est celle que `#duree-cpu-16` et la 5.1.1 de la task-19 publient :

| | publié (task-16 / 19) | tranche 0 |
|---|---|---|
| demi-tours (min / max / moy. / σ) | 19 / 78 / **62,4** / 17,3 | 19 / 78 / **62,4** / 17,3 |
| terminées | 30/30 | **30/30** |
| victoires | 29 / 1 | **29 / 1** |
| cartes jouées (pas `play:`) | 657 | **657** |
| taps (`add:`) | 3 697 | **3 697** |
| choix de cible | 21 | **21** |
| résolutions | 612 | **612** |
| résolutions à effet `kill` / `deal_damage` | 107 / 199 | **107 / 199** |
| Burn Out | 49 | **49** |
| snapshots | 24 463 | **24 433 pas + 30 snapshots 0 = 24 463** |

**Aucune colonne ne bouge, et la suite des demi-tours est identique graine par graine** :
`68,78,38,64,73,61,77,72,72,19,73,71,63,72,72,76,75,72,77,44,52,19,48,77,71,71,72,67,22,55`. C'est
la preuve de la couture — la décision est la même, et sa forme aussi.

**La baseline de la task, `riftbound:effects:coverage`** : la sortie complète est **identique au
byte** avant et après (`diff` vide). Pour mémoire, c'est le point de départ des quatre tranches
suivantes :

| | tranche 0 |
|---|---|
| jouables avec effet | 12 |
| exécutables sans effet | 57 |
| refusées | 1 111 |
| déclencheurs neutralisés | 22 |
| `unsupported_keyword` | 224 (`accelerate` ×39, `deflect` ×37, `shield` ×22, `ambush` ×21) |
| `unsupported_node` | 184 (`choose` ×39, **`modifier` ×34**, `conditional` ×23, `cost_gated` ×22) |
| `unsupported_ability: static` | 131 |

**Compteurs** : `make test` **1 592 → 1 596** tests (34 346 → 34 372 assertions), suite `engine`
812 → **816** (`test-suites-check` : 1 596 = 816 + 195 + 497 + 88). `js-test` **inchangé à 205**
(le test de `destinationLabel()` gagne des assertions, pas un cas). `js-e2e` **45 → 47**
(le fichier neuf, 1,9 s) — le `43` que `CLAUDE.md` publiait était **déjà périmé de deux** avant
cette tranche, et il est corrigé avec. `make stan` muet, `phpstan-baseline.neon` **inchangé**,
`make cs` sans diff après passage.

### Écarté nommément

- **la map de mots-clefs de `DeclaredCharacteristics`** — voir « Trouvé », elle arrive avec son
  lecteur (tranche 1) ;
- **le rendu d'une unité blessée** : la donnée est servie (`damage`, `might`) et posée sur le nœud
  en `data-*`, aucun pixel ne la dessine. Le thème n'a pas de composant, et l'inventer dans
  `app.css` est ce que `.agent/frontend.md` interdit — remontée écrite dans
  `src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`, avec le cas *Incinerate* qui l'a fait naître ;
- **l'affordance de destination d'un Move** reste sans composant : la tranche a payé le **nom** du
  Battlefield (`move.js destinationLabel()`), pas le fait qu'un œil le lise — c'est toujours
  `aria-label` seul ;
- **`became_mighty` (709) reste dans `UnemittedEvent`** : le résolveur ne fait franchir aucun seuil,
  la couche 0 étant la seule écrite. Son docblock est daté plutôt que réécrit ;
- **aucune ligne de CSS**, et aucun `Boardgame::SCHEMA_VERSION` : la tranche 0 n'a besoin d'aucun
  état (c'est la conséquence n°1 du principe qui découpe la task), donc le schéma reste **1.15**.

### À vérifier au merge

- **`make js-e2e-full`** n'a pas été lancé depuis le worktree (le parcours `@long` coûte ~27 min
  depuis le 2026-08-24) ; `make js-e2e` complet est vert (47/47, 7,1 min), le parcours neuf compris ;
- **la base de mesure `black_wall_tcg_measure_test` est laissée en place** sur le Postgres du
  worktree : elle porte 30 parties et ~24 000 snapshots, et se supprime par
  `doctrine:database:drop --force` avec le `DATABASE_URL` du script ;
- **`scripts/` est un dossier NEUF à la racine**, hors `make stan` et `make cs` (leurs `paths` sont
  `src` et `tests`). C'est une décision de forme de dépôt à confirmer : soit le script y reste, soit
  il repart dans `.local/measure/` — auquel cas la task-23 recommencera à réécrire son instrument à
  chaque tranche, ce que ce fichier reproche par ailleurs.

---

## Tranche 1 — livrée (2026-08-25)

**Assault (807) et Shield (814) : la Might qui dépend d'une désignation.** La première couche du
résolveur, celle qui ne demande **aucun état** — trois entrées déjà sur le plateau (Might imprimée,
mot-clef imprimé, désignation posée par le Cleanup 323.2), donc aucune montée de `SCHEMA_VERSION` et
aucun `ActiveEffect`. C'est la conséquence n°1 du principe qui découpe la task, vérifiée plutôt
qu'annoncée.

### Livré

| Quoi | Où |
|---|---|
| `MightKeyword` — le vocabulaire fermé (807, 814), son marqueur de désignation et sa valeur implicite | `Game/Layers/MightKeyword.php` |
| `LayersResolver` applique les hausses d'Arithmetic, et **tient la 711** | `Game/Layers/LayersResolver.php` `#assault-et-shield` |
| `PrintedCharacteristics::keywordValue()` — la seconde question de la couche 0 | `Game/Layers/PrintedCharacteristics.php` `#mots-clefs` |
| `RiftboundPrintedMight` → **`RiftboundPrintedCharacteristics`**, et il lit DEUX sources | `Service/GameSetup/RiftboundPrintedCharacteristics.php` `#deux-sources` |
| `DeclaredCharacteristics` gagne sa map de mots-clefs, **avec son lecteur** | `Game/Layers/DeclaredCharacteristics.php` |
| Le compilateur cesse de refuser `assault` / `shield` **imprimés** — par un ensemble nommé, jamais par `IGNORED_KEYWORDS` | `Service/GameSetup/RiftboundEffectCompiler.php` `#appliques` |
| **464.2.c.3** — les unités présentes sont désignées à l'ouverture du Combat | `Game/Combat/CombatProcess.php` `#designations-maintenant` |
| **339.1** — la Chain ne repart pas résoudre un item dont la résolution est suspendue | `Game/Chain/ChainProcess.php` `#pas-pendant-une-suspension` |
| **419.3** — le Smart Pass ne prend plus une suspension pour une fenêtre | `Service/GameSetup/RiftboundSeatOffer.php` `#ni-la-419-3` |
| Le plateau pré-monté `defausse-attendue` + son parcours — la 7b enfin atteignable | `tests/js/e2e/scenarios/defausse-attendue.json`, `tests/js/e2e/session-discard.spec.js` |
| Les deux scénarios de la graine 26001, **re-dérivés** | `tests/js/e2e/scenarios/{cible-attendue,move-et-showdown}.json` |

**`CardInstance` ne porte toujours aucune statistique** et aucun lecteur du Cleanup ni du Combat n'a
changé de signature : `Cleanup::outstandingBoardState()`, `CombatProcess::totalMight()` et
`assign()` sont intacts. Ce qui a changé chez eux est **ce que le résolveur leur répond**.

### Trouvé

- **`CombatProcess::open()` lisait la 464.2.c.3.a comme si elle couvrait tout le monde**, et c'est le
  défaut le plus intéressant de la tranche. La 464.2.c.3 dit que les unités **présentes** au
  Battlefield contesté gagnent leur désignation « *now* » ; la `.a` ne concerne que celles qui
  arrivent **après**. Rien ne faisait courir de Cleanup entre l'ouverture du Combat et le Damage
  Step, donc la 465.2 sommait la Might d'unités **sans désignation**.

  **C'était invisible jusqu'à Assault**, et c'est ce qui en fait un cas d'école : personne ne lisait
  ces marqueurs sauf la 323.2 elle-même, qui les repose au Combat Cleanup de la 466.1. Le résultat
  était donc juste **à un moment près** — et la 465.2 dit « *using their current Might* », donc ce
  moment-là est précisément celui où un attaquant frappe plus fort. Mesuré avant correctif : un
  `[Assault 2]` ne s'appliquait qu'à la **létalité**, pas aux dégâts infligés, et l'attaquant
  renforcé survivait sans rien tuer. Le correctif est un **Cleanup rendu Outstanding** (319.7) et
  non un second écrivain : la 323.2 fait le travail, à l'instant où la règle le demande ;

- **DEUX défauts de la tranche 7b tombaient dès qu'un client bouclait sur `POST /advance`** pendant
  qu'une question était ouverte, et aucun n'était atteignable avant qu'une carte du corpus ne
  produise une suspension. La 7b avait éprouvé la suspension depuis un plateau monté à la main, où
  personne ne redemandait un pas au moteur entre la question et la réponse :

  | Ce qui arrivait | Pourquoi |
  |---|---|
  | « *cannot suspend while … already has* » | `readyToResolve()` (339.1) ne regardait pas la suspension : l'item reste Finalized et les passes sont comptées, donc le moteur repartait résoudre le même item |
  | « *seat 0 does not hold Priority (nobody does)* » | le Smart Pass prenait la résolution suspendue pour une fenêtre de la 359.3.c et passait pour un siège humain — or 312.1.b n'accorde Priority à personne pendant une résolution |

- **`Chemtech Enforcer` était bien le cas canonique, et le cadrage de la 7b s'était trompé sur ce qui
  la bloquait** — pas son effet, son `[Assault 2]`. La 7b l'avait constaté et daté
  (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#7b-sans-carte`) ; la tranche 1 le paie. Elle est **la première carte du corpus à
  atteindre le producteur `choice`**, et son plateau pré-monté la joue au **premier tour** : deux
  runes tapées, une carte posée, quinze pas ;

- **la 711 est TENUE et non plus vraie par vacuité**, et la garde est écrite bien qu'elle soit
  aujourd'hui redondante : la 323.2.c retire les désignations partout ailleurs qu'au Battlefield du
  Combat, donc rien hors du Board n'en porte. Elle répond à la règle et non à ce que le seul écrivain
  du moment fait ;

- **l'ordre de la 477.3.e est LU alors qu'il ne trie rien.** Assault et Shield ne sont que des
  hausses ; écrire la boucle « hausses d'abord » maintenant fera de la première baisse (tranche 2)
  un ajout et non une reprise — le même argument que la task-16 en plaçant le ciblage à l'étape 2 du
  Process of Play avant de savoir appliquer la 356.2.a.2 ;

- **un test qui monte un Combat doit partager SON résolveur avec son Cleanup**, et le montage faux
  est silencieux : `CombatProcessTest::combat()` construisait deux résolveurs, donc un attaquant
  pouvait frapper avec son `[Assault 2]` et mourir sans. En partie réelle il n'y en a qu'un
  (`config/services.yaml`, alias `UnitMight`) ; le helper le reflète désormais ;

- **`RiftboundPrintedMight` a changé de nom à la tranche qui rend le sien faux.** Il rend deux
  caractéristiques imprimées et non une, et lit deux sources — la base pour la Might, l'artefact
  CardAst pour les mots-clefs, parce que c'est le seul endroit où « cette carte porte `[Assault 2]` »
  est une donnée structurée plutôt qu'une phrase à relire.

### Mesuré

**`riftbound:effects:coverage`** — huit cartes entrent, vingt et une changent de motif :

| | tranche 0 | tranche 1 |
|---|---|---|
| jouables avec effet | 12 | **12** |
| exécutables sans effet | 57 | **65** |
| refusées | 1 111 | **1 103** |
| déclencheurs neutralisés | 22 | **22** |
| `unsupported_keyword` | 224 | **195** (`accelerate` ×39, `deflect` ×37, `ambush` ×21, **`tank` ×20**) |
| `unsupported_ability` | 388 | **397** |
| `unemitted_event` | 103 | **108** |
| `unsupported_node` | 184 | **186** |
| `unsupported_trigger` | 75 | **78** |
| `trigger_subject_unknown` | 31 | **32** |
| `unsupported_field` | 8 | **9** |
| liste jouable, plateau vide | 22 | **28** |
| liste jouable, une unité au Battlefield | 25 | **31** |
| Chosen Champions exécutables | 6 cartes / 3 noms | **7 / 4** (`Garen, Rugged` entre) |

Les huit entrantes : `Chemtech Enforcer`, `Stalwart Poro`, `Daring Poro` ×2, `Petty Officer`,
`Laurent Duelist`, `Zephyr Sage`, `Garen, Rugged`. Les deux dernières n'entrent pas dans les listes
jouables du balayage — elles coûtent 6 Energy **+ 1 Power** d'un domaine que ses runes Mind ne
produisent pas, le même motif que les quatre sorts ciblés absents depuis la task-16.

**La paire CPU vs CPU, 30 parties, graines 1-30, `riftbound:game:measure`, 81,7 s** — et c'est le
plus gros déplacement d'issue que ce dépôt ait mesuré :

| | tranche 0 | tranche 1 |
|---|---|---|
| demi-tours (min / max / moy. / σ) | 19 / 78 / **62,4** / 17,3 | 17 / 52 / **29,2** / 9,6 |
| terminées | 30/30 | **30/30** |
| victoires | **29 / 1** | **17 / 13** |
| cartes jouées | 657 | **399** |
| taps | 3 697 | **1 918** |
| choix de cible | 21 | **33** |
| résolutions | 612 | **254** |
| kill / deal_damage | 107 / 199 | **50 / 77** |
| Burn Out | 49 | **0** |

La cause tient en une ligne : `Garen Proving Grounds` porte **sept cartes** qu'il ne pouvait pas
jouer la veille (3 `Daring Poro`, 2 `Petty Officer`, 2 `Garen, Rugged`). Le camp qui subissait depuis
la task-16 joue enfin. **28 graines sur 30 raccourcissent, aucune ne s'allonge**, et les deux
immobiles (10 et 29) sont les deux parties les plus courtes de l'ancienne mesure. Détail et lecture :
`.agent/mesures.md#duree-cpu-23`.

**Compteurs** : `make test` **1 596 → 1 615** (34 372 → 34 430 assertions), suite `engine` 816 →
**835** (`test-suites-check` : 1 615 = 835 + 195 + 497 + 88). `js-test` **inchangé à 205** — la
tranche n'ajoute aucune logique pure au navigateur. `js-e2e` **47 → 51** (le fichier neuf, 4 tests,
7,5 s), `js-e2e-full` **48 → 52** et il coûte **16 min 50** au lieu de ~27 : le parcours `@long`
finit sa partie en **45 relances / T46 / 559,5 s** au lieu de 70 / T71 / 1 106 s, pour la même
raison que la remesure — la partie est deux fois plus courte. Le « 45 / T46 » **ressemble** au faux
chiffre du 2026-08-16 et n'a rien de commun avec lui : l'assertion `lifecycle === 'finished'` que la
tranche 8 a posée tient, et c'est elle qui rend le retour au même nombre lisible plutôt
qu'inquiétant. `make stan` muet, `phpstan-baseline.neon` **inchangé**, `make cs` sans diff après
passage, `make js-check` vert.

### Écarté nommément

- **`[Tank]` (815)**, le faux frère : il porte sur un Combat mais change l'**assignation** des dégâts
  (465.2.c) et non le Might. Vingt cartes du corpus le portent, il est désormais **en tête** des
  refus de mot-clef, et `MightKeyword` `#tank` dit pourquoi il n'y entre pas. `[Deflect]` (809) et
  `[Accelerate]` (805) sont dans le même cas, chacun pour une autre règle ;
- **`grant_keyword`** — un `modifier` qui **accorde** `[Assault 2]` reste refusé : c'est la couche
  Ability de la 477.2, elle arrive à la tranche 4, et `unsupported_node: modifier` ne bouge pas ;
- **le refus `:valued`** reste entier pour tout autre mot-clef paramétré (`[Accelerate 2]`,
  `[Empower 1]`) — une valeur que rien n'applique dit quelque chose que personne ne fait. Un `value`
  non entier sur un mot-clef de Might est refusé sous `:malformed_value` plutôt qu'appliqué à 1 ;
- **`became_mighty` (709) reste dans `UnemittedEvent`** : Assault et Shield peuvent faire franchir 5
  à une Might, mais l'événement demande un **détecteur de transition** que rien ne porte — c'est la
  tranche 2, avec les effets à durée, qui aura la question de plein fouet ;
- **aucune ligne de CSS**, aucun `SCHEMA_VERSION`, aucune montée de schéma CardAst ;
- **`Chemtech Enforcer` n'entre PAS dans « jouables avec effet »** et c'est exact : son effet est une
  capacité **déclenchée**, donc ses pas ne sont pas ceux de sa carte (383.3, `compileAbility()`
  `#une-capacite`). Le compteur des douze ne bouge pas.

### À vérifier au merge

- ~~**`make js-e2e-full`**~~ — **lancé et vert** : 52/52 en 16 min 50, `@long` compris. Le chiffre
  publié par `CLAUDE.md` est relevé dans le même commit ;
- **la base de mesure est SUPPRIMÉE** (`black_wall_tcg_measure_test`), et `make db-e2e` a été rejouée
  proprement en fin de tranche — quatre scénarios montés, aucune session orpheline ;
- **les deux scénarios de la graine 26001 ont été re-dérivés à la main**, en observant l'état à
  chaque pas. Un troisième passage de `make db-e2e` doit les remonter à l'identique ; c'est ce que la
  fin de tranche a fait, mais un merge qui déplacerait à nouveau le CPU les redéplacerait.

---

## Tranche 2 — livrée (2026-08-25)

**Le `modifier` arithmétique à durée, la liste des effets actifs (schéma 1.16) et la 317.2.c.**
C'est la tranche qui paie la **seconde moitié** du principe qui découpe la task : « une
caractéristique se dérive, un effet se stocke ». La tranche 1 n'avait que la première — Assault et
Shield se dérivent de trois choses déjà sur le plateau ; ici, un « *+2 [M] this turn* » joué au tour
4 n'est écrit nulle part ailleurs, donc il entre dans le snapshot.

### Livré

| Quoi | Où |
|---|---|
| `ActiveEffect` — l'effet qui s'applique encore, et **rien de plus** (⚖️ n°1 A) | `Game/Layers/ActiveEffect.php` |
| `EffectLayer` (477), `ModifierOperation` (477.3.e), `EffectDuration` (317.2.c) — trois vocabulaires fermés | `Game/Layers/` |
| `Boardgame::$activeEffects`, liste **ordonnée** — l'ordre EST le timestamp (480.1.a) | `Game/Boardgame.php` `#effets-actifs` |
| **`SCHEMA_VERSION` 1.16**, avec sa discipline : un 1.15 se lit « aucun effet actif », exact | `Game/Boardgame.php` |
| `CompiledInstruction` — un pas porte une Game Action **ou** un effet de couche | `Game/Effect/CompiledInstruction.php` `#pourquoi-deux` |
| `ModifierInstruction` — « une unité gagne +2 [M] ce tour » | `Game/Effect/ModifierInstruction.php` |
| Le handler : `EffectExecutor` **pose** l'effet au lieu de l'exécuter | `Game/Effect/EffectExecutor.php` `#modifier` |
| `LayersResolver` applique les deux sous-couches de la 477.3.e, et **borne à 0** (143.2.b) | `Game/Layers/LayersResolver.php` `#arithmetique`, `#jamais-negative` |
| **317.2.c** — la 3d a un corps, et sa place décide d'un comportement | `Game/Cleanup/Cleanup.php` `#apres-le-soin` |
| **124.1** — ce qui quitte le Board cesse de porter ses effets | `Game/Cleanup/Cleanup.php` `#effets-tombes` |
| Le compilateur accepte une forme et refuse les neuf autres **par leur nom** | `Service/GameSetup/RiftboundEffectCompiler.php` `#modifier`, `#limitation` |
| Deux scénarios rejouables — un `this turn` qui expire, un `permanent` qui reste | `tests/…/Scenario/ReplayableScenarioTest.php` |

### Trouvé

- **`UnitMight::of()` prend le PLATEAU depuis cette tranche**, et c'était inévitable plutôt qu'un
  choix : le ⚖️ n°1 range les effets sur `Boardgame`, donc la Might courante d'un objet dépend de
  l'état de la partie et une signature qui ne prendrait qu'une `CardInstance` ne peut plus y
  répondre. **Le cadrage l'avait écrit avant la première ligne de code** (« le résolveur est une
  fonction pure de `(Boardgame, lecteur d'imprimés)` »), donc c'est l'arrivée du second argument
  annoncé et non une reprise. Les **quatre** appels du dépôt avaient déjà un `Boardgame` sous la
  main ; `CombatProcess::totalMight()`/`assign()` gagnent un paramètre, ce que le critère
  d'acceptation n°1 de la tranche 0 (« aucun lecteur n'a changé de **rôle** ») laisse intact ;

- **`modifier` ne pouvait PAS être une `ExecutableEffect`**, et le test qui l'interdit existait
  déjà : `ExecutableEffectTest` confronte chaque `case` à `EffectDictionary.json` (41 entrées, où
  `modifier` n'existe pas — c'est un `kind` de nœud, pas un `effectId`) **et** exige que sa règle
  soit une Game Action `4xx`, alors que celle d'un modificateur est la 477.3. D'où
  `CompiledInstruction`, une interface à **deux** implémentations fermées ;

- **La 143.2.b et la 143.2.b.1 disent deux choses opposées, et il faut les deux.** « *If a unit's
  Might is ever less than 0, it is treated as 0…* » borne ce que le résolveur **rend** ; « *Although
  the unit's Might is treated as 0, it is not 0. Effects that calculate Might increases and
  decreases use the actual value* » interdit de borner **entre deux effets**. Le `max(0, …)` est
  donc appliqué une seule fois, à la sortie : borner en cours de route ferait qu'un `-5` puis un
  `+2` rendraient 2 là où la règle rend 0, ce qu'un test tient dans les deux sens ;

- **La limitation de la 477.3.b EST représentable au corpus, et c'est une découverte** : le cadrage
  la nommait sans savoir sous quelle forme elle arriverait, et c'est `amount.kind: range` avec un
  `minimum` — **seize** nœuds, tous des baisses (« *-4 [M] to a min of 1* »). Elle est donc refusée
  sur une forme réelle et non sur une hypothèse, sous `modifier:limited`, avec un test **daté** qui
  rougira le jour où le snapshotting sera écrit ;

- **L'effet tombe à DEUX endroits, et ce n'est pas un doublon.** À la **lecture**, la garde 711 du
  résolveur rend l'imprimée dès que l'objet quitte le Board — c'est ce qui rend la *valeur* juste à
  l'instant même. Au **ménage**, la 124.1 le retire de la liste — c'est ce qui empêche la
  **résurrection**, un `instanceId` survivant à un changement de zone dans ce moteur. Le siège est
  le Cleanup et non `CardInstance::moveTo()`, dont le docblock annonçait pourtant cette règle mot
  pour mot (« *le reste rejoint les dégâts quand il aura un producteur* ») : une `CardInstance` ne
  connaît pas le plateau (§7.3), et la 319 garantit qu'aucun objet ne franchit la ligne sans qu'un
  Cleanup suive — un seul site de retrait au lieu d'un par appelant, pour la même garantie ;

- **`became_mighty` (709) est RECONDUIT dans `UnemittedEvent`, avec son motif** — voir « Écarté
  nommément » ;

- **`En Garde` entre avec un artefact incomplet**, et c'est le seul écart au cadrage qui ne soit pas
  une décision — voir « Écarté nommément ».

### Mesuré

**`riftbound:effects:coverage`** — cinq cartes entrent, douze changent de motif, **aucune ne sort** :

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 12 | **17** |
| exécutables sans effet | 65 | **65** |
| refusées | 1 103 | **1 098** |
| déclencheurs neutralisés | 22 | **22** |
| `unsupported_node` | 186 | **169** (`modifier` ×34 quitte la tête) |
| `targeting_effect` | 23 | **33** |
| `unsupported_effect` | 75 | **77** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 31 | **34** |

Les cinq entrantes : `En Garde` (ogn-046-298), `Discipline` (ogn-058-298), `Primal Strength`
(ogn-154-298), `Punch First` (sfd-097-221), `Moonlight Affliction` (unl-066-219) — la dernière est
la **première baisse de Might** de ce moteur. `Discipline` est la seule à porter deux pas
(`modifier` puis `draw`, 359.3.d). Les douze qui changent de motif vont toutes vers un refus plus
**profond** : dix sous `targeting_effect` (leur `modifier` compile, c'est leur cible qui les
retient), deux sous `unsupported_effect`.

**La liste du plateau vide ne bouge pas**, et c'est exact : les cinq sorts **ciblent** tous, donc
aucun n'est jouable sans unité. L'écart entre les deux listes passe de 3 à 6, et sa composition dit
autre chose : deux des six seulement portent « *at a battlefield* » (355.10.b), les quatre autres se
contentent d'une unité à la **Base** (355.9.a.1) — ce que le test affirme désormais dans les deux
sens plutôt que dans un seul.

**La paire CPU vs CPU de référence ne bouge PAS D'UN CHIFFRE**, et c'est le résultat :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| tranche 1 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| tranche 2 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

Suite des demi-tours identique **graine par graine** — et la raison se vérifie en une ligne :
**aucun des deux decks ne porte l'une des cinq cartes**. C'est une preuve de non-régression plutôt
qu'une limite.

**Une SECONDE paire mesure ce que la tranche fait**, sur son propre axe : `Lee Sin Champion Deck`
porte 3 `Discipline`, l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose.

| `Lee Sin Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| avant | 17 / 30 / **21,3** / 3,2 | **17 / 13** | 199 | 810 | **0** | 75 | 0 |
| après | 17 / 29 / **21,5** / 3,3 | **18 / 12** | 247 | 917 | **23** | 120 | **40** |

**Quarante résolutions de `modifier` sur trente parties**, pour **deux graines** qui changent de
longueur (1 : 30 → 28, 2 : 20 → 29) et **une seule partie** qui change de gagnant. C'est ce qu'on
attend d'un `+2 [M] this turn` posé par une politique qui ne juge rien — `first_legal_target` prend
la tête d'une liste et vise volontiers une unité amie, ce qui est ici le seul cas où le bonus sert.
Rien de ces chiffres ne juge cette politique ; ils disent qu'il s'en produit.

**Compteurs** : `make test` **1 615 → 1 648** (34 430 → 34 597 assertions), suite `engine` 835 →
**868** (`test-suites-check` : 1 648 = 868 + 195 + 497 + 88). `js-test` **inchangé à 205** — la
tranche n'ajoute aucune logique au navigateur. `make stan` **muet**, `phpstan-baseline.neon`
**inchangé**, `make cs` sans diff après passage, `make js-check` vert.

### Écarté nommément

- **`became_mighty` (709) reste dans `UnemittedEvent`, et le refus est reconduit avec son motif.**
  Le fait se produit désormais pour de bon — la 710 en donne l'exemple mot pour mot — mais il vient
  de **deux** endroits sans point de passage commun (la résolution d'un `modifier`, la pose d'une
  désignation par le Cleanup 323.2), et deux autres suivront (le Buff, le mot-clef accordé). Un
  détecteur écrit dans le seul handler de cette tranche crierait pour un sort et se tairait pour un
  `[Assault 2]` : une carte qui écoute partirait une fois sur deux, et rien ne dirait laquelle —
  **pire** qu'un silence, et non ce que `#grain-action` cas 3 demande. Ce qui le débloque est nommé
  (`UnemittedEvent` `#became-mighty-relu`) : un point de passage unique qui compare la Might avant
  et après chaque changement d'état, donc un champ de plus dans le snapshot. Les quatre capacités
  qui écoutent restent inertes, et les 22 déclencheurs neutralisés ne bougent pas ;

- **⚠️ `En Garde` (ogn-046-298) entre avec un artefact INCOMPLET.** Son texte lit « *Give a friendly
  unit +1 [M] this turn, **then an additional +1 [M] this turn if it is the only unit you control
  there*** » ; l'artefact ne porte **que le premier `+1`**, avec zéro diagnostic et un
  `_unparsedContext` vide — le piège que `docs/CARDAST.md` décrit (« structurellement valide,
  sémantiquement faux », invisible aux trois rapports). Le compilateur ne peut pas le voir : il lit
  l'artefact, pas le texte. Trois choses : c'est un trou de **grammaire** dont le correctif est un
  site de `report-gaps` puis une régénération, jamais une exclusion par nom ici ; le moteur applique
  **moins** que la carte et jamais plus, le côté sûr — le même arbitrage que `[Hidden]` ; et elle
  est **seule** dans ce cas, mesuré (une seule carte du corpus porte « *then an additional* », et
  les cinq autres textes en « *, then* » sont des `cost_gated` refusés en bloc) ;

- **le snapshotting (477.3.b), la dépendance (478-479), le point fixe (476) et le timestamp perdu
  (480.2)** — les quatre sont sans producteur, aucun n'a de branche dans le résolveur, et la seule
  des quatre dont le corpus porte une forme est refusée par son nom (`modifier:limited`). Le tableau
  complet est dans `LayersResolver` `#snapshotting` ;

- **le look-back de la 359.3.e.13** est **nommé et non résolu** (`LayersResolver` `#look-back`) :
  `Death from Below` lit « *if it **had** 3 [M] or less* », donc la Might au moment du Kill, que ni
  la 711 ni la liste vidée par la 124.1 ne peuvent plus rendre. Ce n'est pas un manque de la tranche
  mais une conséquence exacte de ce qu'elle écrit ; ce qui le débloquerait est une table de valeurs
  retenues par la résolution, à côté des cibles figées que le `ChainItem` porte déjà ;

- **la couche Trait (477.1) et la couche Ability (477.2)** restent refusées par leur nom
  (`modifier:layer:trait`, `modifier:layer:ability`) : `EffectLayer` n'a **qu'un** `case`, et le
  résolveur le lit par un `match` exhaustif plutôt que par une comparaison — le jour où l'enum
  gagne un `case`, c'est l'analyse statique qui le dira ;

- **aucun scénario task-22 ni parcours Playwright neuf.** Les cinq sorts ouverts sont éprouvés là où
  le corpus existe (`RiftboundPlayableCardsTest`, `RiftboundEffectCompilerTest`) et le ménage l'est
  par deux scénarios rejouables ; un plateau pré-monté n'aurait rien montré de plus qu'une Might qui
  change dans `projection.battlefields`, ce que le parcours `session-battlefields.spec.js` de la
  tranche 0 constate déjà sur la même clef ;

- **aucune ligne de CSS**, aucune montée de schéma CardAst, aucun `report-gaps` instrumenté.

### À vérifier au merge

- **la base de mesure `black_wall_tcg_measure_test` est SUPPRIMÉE**, et `make db-e2e` a été rejouée
  proprement en fin de tranche ;
- **`make js-e2e-full`** (le parcours `@long`, ~17 min) n'a pas été relancé : la tranche ne touche
  ni le navigateur ni la paire de decks que ce parcours joue, et `make js-e2e` complet est vert.

---

## Tranche 3 — livrée (2026-08-25)

**Les Buffs (426, 701-704) : un compteur, +1 Might, et le second émetteur de ce chantier.** C'est la
tranche qui livre les **deux moitiés** que `#grain-action` exige — un handler arrive avec son cri —,
et la première depuis la 7b dont le résultat mesuré soit *un compte qui remonte* : deux cartes
retournent au refus, aucune n'entre.

### Livré

| Quoi | Où |
|---|---|
| `CardInstance::$buffed` — le compteur, un **booléen** (702.3), avec la frontière §7.3 écrite | `Game/CardInstance.php` `#un-booleen`, `#frontiere-7-3` |
| `placeBuff()` — pose, et **dit si elle a posé** (426.1.c) | `Game/CardInstance.php` `#ce-que-le-retour-dit` |
| **705** — le compteur tombe quand l'unité quitte le jeu | `Game/CardInstance.php` `#705-ici` |
| **`SCHEMA_VERSION` 1.17**, avec sa discipline : un 1.16 se lit « aucun compteur », exact | `Game/Boardgame.php` |
| `LayersResolver` lit la **troisième** source d'Arithmetic (+1, 703) | `Game/Layers/LayersResolver.php` `#buff`, `#trois-sources` |
| `ExecutableEffect::Buff` — une Game Action `4xx`, et pas un `modifier` | `Game/Effect/ExecutableEffect.php` `#pas-un-modificateur` |
| Le handler : `EffectExecutor` appelle le geste avec le siège qui exécute | `Game/Effect/EffectExecutor.php` |
| **`Game/Action/Buff`** — le geste ET son cri, dans la même classe | `Game/Action/Buff.php` `#rien-est-un-fait` |
| **`GameEvent::UnitBuffed`** (426), cinquième émetteur — il quitte `UnemittedEvent` | `Game/Trigger/GameEvent.php` `#pas-si-deja` |
| `UnemittedEvent::BuffSpent` garde son verdict et **change de motif** | `Game/Trigger/UnemittedEvent.php` `#buff-spent-relu` |
| `projection.battlefields[].units[].buffed` | `Service/GameSetup/RiftboundBattlefieldView.php` `#buffed` |
| `board.js` pose `data-buffed` **par présence** | `public/js/session/board.js` `#la-garnison` |
| Un scénario rejouable — un Buff posé deux fois qui ne tombe **pas** à la 3d | `tests/…/Scenario/ReplayableScenarioTest.php` |

**`CardInstance` ne porte toujours aucune statistique**, et aucun lecteur du Cleanup ni du Combat n'a
changé de signature.

### Trouvé

- **« Ne rien faire » est une ISSUE de la règle, et c'est ce qui décide de la forme du handler.** La
  426.1.c prend soin de séparer *choisir* de *Buffer* — une unité déjà buffée reste une cible légale
  et n'est pas Buffée —, et elle en donne l'observable : « *A unit reads "When you buff me, ready
  me." If that unit is chosen … and it is already buffed, its ability **will not trigger**.* » Un
  émetteur inconditionnel aurait donc produit un plateau **strictement conforme** (le compteur reste
  unique, 702.3) et une partie fausse. `Buff::place()` rend un booléen et le cri le suit — c'est le
  premier émetteur de ce moteur dont le fait ne se produit pas à chaque appel ;

- **la 705 est plus précise que la 124.1, et elle range le retrait à un TROISIÈME endroit.** Un
  `ActiveEffect` tombe au **ménage** (`Cleanup` `#effets-tombes`) parce qu'il vit sur une liste du
  `Boardgame` qu'une `CardInstance` ne connaît pas (§7.3) ; un compteur vit **sur l'objet**, donc son
  retrait n'a besoin que de l'objet — `moveTo()`, à côté des dégâts, et sous la condition déjà
  écrite. Ce n'est pas une incohérence mais deux règles de la même famille rangées chacune au plus
  près de la donnée qu'elle efface. **Le docblock de `moveTo()` annonçait exactement ce producteur**
  (« *le reste rejoint les dégâts quand il aura un producteur* ») ;

- **la 705.1 est gratuite**, et c'est ce qui valide la condition : « *Champions do not retain Buffs
  in the Champion Zone, even if they return there somehow* » — la Champion Zone est hors Board
  (108.3), donc elle tombe du bon côté de `isOnBoard()` sans un `case` à écrire pour elle ;

- **§7.3 ne dit pas « ce qui touche à la Might reste dehors ».** Il refuse les *statistiques résolues
  par couches*, et un compteur n'en est pas une : la 704 en fait un **Game Object** posé sur l'unité,
  donc une **entrée** du calcul de la 477.3, au même titre que `damage` (417.1.b) et `exhausted`
  (414). La frontière est « ce qui se **dérive** ne se range pas », et l'écrire une fois ici était le
  travail que le cadrage demandait ;

- **`buff` pouvait être une `ExecutableEffect` là où `modifier` ne le pouvait pas**, et les deux
  contrats d'`ExecutableEffectTest` disent pourquoi : `buff` est un `effectId` réel du vocabulaire
  fermé (`EffectDictionary.json`, `targeting.required: true`, aucun paramètre) **et** sa règle est
  une Game Action `4xx` (426). C'est la tentation qu'il fallait écarter — un Buff *vaut* +1 Might
  (703), donc le ranger avec les effets de couche paraissait naturel — et trois phrases du règlement
  l'interdisent : la 426.2 en fait une **Limited Action**, la 426.1.b décrit un **geste**, la 704 en
  fait un **objet**. Rangé en `ActiveEffect`, il aurait expiré à la 317.2.c et la 702.3 serait
  devenue intenable ;

- **le compilateur n'a PAS eu une ligne à écrire.** `buff` ayant rejoint `ExecutableEffect`,
  `step()` lui applique le contrôle de cible existant, et les huit porteuses du corpus se refusent
  d'elles-mêmes **par la forme de leur cible**, chacune avec son détail. C'est la première fois
  qu'un handler entre sans que `RiftboundEffectCompiler` bouge, et c'est la preuve que le découpage
  de la 355.9 tenait.

### Mesuré

**`riftbound:effects:coverage`** — aucune carte n'entre, **deux reviennent au refus**, **huit
changent de motif** :

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 17 | **17** |
| exécutables sans effet | 65 | **63** |
| refusées | 1 098 | **1 100** |
| déclencheurs neutralisés | 22 | **20** (`no_producer` 14 → **12**) |
| `unsupported_effect` | 77 | **69** (`buff` ×8 disparaît) |
| `targeting_effect` | 33 | **42** |
| `unsupported_trigger` | 78 | **79** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **34** |

Les **deux revenantes** : `Mistfall` (ogn-152-298, désormais `unsupported_trigger:
filter.controller`) et `Simian Ancestor` (sfd-047-221, `targeting_effect: ready:determiner:self`).
Les **huit** qui changent de motif et le détail de chacune sont dans `.agent/mesures.md#buff-sans-carte` ;
la plus proche d'être jouable est `Stand United` (ogn-053-298), dont le `buff` compile et que seule
la phrase suivante retient (`modifier:determiner:each`).

**Les deux listes de corpus ne bougent NI l'une NI l'autre** (28 / 34) : les deux revenantes n'y
étaient pas — un Gear à 3 Energy et une unité à 6 Energy + 1 Power d'un domaine que les runes Mind
du balayage ne produisent pas.

**Les DEUX paires CPU vs CPU sont identiques, graine par graine** :

| Paire | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| `Lux` / `Garen`, tranche 2 → 3 | 17 / 52 / **29,2** / 9,6 → **identique** | 17 / 13 | 399 | 1 918 | 33 | 254 |
| `Lee Sin` / `Garen`, tranche 2 → 3 | 17 / 29 / **21,5** / 3,3 → **identique** | 18 / 12 | 247 | 917 | 23 | 120 |

La seconde paire a été choisie **exprès** : `Lee Sin Champion Deck` est le seul deck du corpus (sur
36) à porter `Mistfall`, et il porte 5 exemplaires des huit cartes à `buff`. Le zéro se lit
précisément — `Mistfall` **atteint une main dans 13 des 30 parties** et n'apparaît **dans aucune
décision**, ni comme action retenue ni parmi les `alternatives` (deux requêtes sur
`session_decisions`, 0 et 0). Elle n'était donc pas offerte avant non plus, ce que l'identité des
deux suites confirme par l'autre bout.

**Compteurs** : `make test` **1 648 → 1 670** (34 597 → 34 672 assertions), suite `engine` 868 →
**890** (`test-suites-check` : 1 670 = 890 + 195 + 497 + 88). `js-test` **inchangé à 205** — la
tranche n'ajoute aucune logique pure au navigateur, seulement un `data-*`. `js-e2e` **inchangé à
51/51** (7,2 min) : deux assertions entrent dans un parcours existant plutôt qu'un fichier neuf.
`make db-e2e` remonte les quatre scénarios à l'identique (114 / 15 / 20 / 108 pas). `make stan`
**muet**, `phpstan-baseline.neon` **inchangé**, `make cs` sans diff après passage, `make js-check`
vert.

### Écarté nommément

- **`spend_buff` (702.2.b) n'a PAS de handler**, et le refus est mesuré plutôt que supposé : quatre
  cartes du corpus le portent en **effet** (toutes refusées par ailleurs — `determiner:any`,
  `reference` de la 355.15) et douze de plus le portent comme **coût** (357.2, un autre chantier).
  Il ne pourrait pas non plus être une `ExecutableEffect` : sa règle est la 702.2.b et non une Game
  Action `4xx`, ce qu'`ExecutableEffectTest` refuse. `UnemittedEvent::BuffSpent` reste donc
  `NoProducer`, avec un motif **remplacé** (`#buff-spent-relu`) : il disait « rien n'en pose », ce
  qui est devenu faux ; il dit maintenant « rien ne le retire » ;

- **`became_mighty` (709) reste dans `UnemittedEvent` pour la seconde fois**, et le motif se
  renforce : un compteur est la **troisième** source de franchissement du seuil de 5, toujours sans
  point de passage commun. Ce qui le débloquerait n'a pas changé — un détecteur de transition, donc
  un champ de plus dans le snapshot ;

- **la 426.1.b.2** (« *Some effects may grant a Game Object permission to be Buffed multiple
  times* ») — aucune carte exécutable n'accorde cette permission. Le jour où l'une le fera, c'est le
  **champ** qui devient un entier et la 703 (« *individually* ») est déjà écrite pour ça ;

- **aucun scénario task-22 ni parcours Playwright neuf**, et pour la raison de la 7b avant la
  tranche 1 : aucune carte du corpus n'atteint le handler, donc aucune suite de gestes réels ne
  produit un compteur. Ce que la tranche éprouve est le cycle complet au niveau du moteur
  (`BuffTest`, `EffectExecutorTest`, `LayersResolverTest`), le ménage par un scénario rejouable, et
  la **forme** du champ servi par deux assertions ajoutées à `session-battlefields.spec.js` (la clef
  est servie à `false`, l'attribut est absent) ;

- **aucune ligne de CSS**, aucune montée de schéma CardAst, aucun `report-gaps` instrumenté.

### À vérifier au merge

- **la base de mesure `black_wall_tcg_measure_test` est SUPPRIMÉE**, et `make db-e2e` a été rejouée
  proprement en fin de tranche ;
- **`make js-e2e-full`** (le parcours `@long`, ~17 min) n'a pas été relancé : la tranche ne touche
  ni la paire de decks que ce parcours joue ni la boucle du navigateur, et `make js-e2e` complet est
  vert.

---

## Tranche 4 — livrée (2026-08-25)

**`grant_keyword` (couche Ability, 477.2) et le point fixe de la 476.** La dernière tranche, et la
première dont le résolveur lise **deux** couches dans l'ordre du règlement : la 477.2 dit quels
mots-clefs un objet **a**, la 477.3 les somme à la désignation qui les rend actifs. C'est aussi la
seule des cinq dont le mouvement de corpus soit d'**une** carte — et cette carte-là en apporte une
seconde que personne n'avait prévue.

### Livré

| Quoi | Où |
|---|---|
| `EffectLayer::Ability` (477.2) — la seconde couche, et l'ordre des `case` EST celui de la 477 | `Game/Layers/EffectLayer.php` `#pourquoi-ability-d-abord` |
| `ModifierOperation::GrantKeyword` — une opération qui n'a pas de sous-couche, et dont `applyTo()` LÈVE | `Game/Layers/ModifierOperation.php` `#pas-que-l-arithmetique` |
| `ActiveEffect::$keyword` — la même liste porte les deux couches, et la cohérence des trois champs est vérifiée à la construction **et à la relecture** | `Game/Layers/ActiveEffect.php` `#deux-couches`, `#coherence` |
| **`SCHEMA_VERSION` 1.18**, avec sa discipline : un 1.17 se lit « tous ses effets sont de l'arithmétique », exact | `Game/Boardgame.php` |
| `LayersResolver::abilityLayer()` — imprimé **plus** accordé, sommés (807.2 / 814.2) | `Game/Layers/LayersResolver.php` `#ability` |
| **476** — le point fixe, borné par un plafond qui lève, et un test qui COMPTE les passages | `Game/Layers/LayersResolver.php` `#point-fixe` |
| `ModifierInstruction` porte le mot-clef, et son `label()` met le mot-clef à la place de l'attribut | `Game/Effect/ModifierInstruction.php` `#deux-couches` |
| Le compilateur : une branche par couche, et six mots-clefs refusés **par leur nom** | `Service/GameSetup/RiftboundEffectCompiler.php` `#deux-couches`, `#grant-keyword` |
| Un scénario rejouable — un mot-clef accordé « ce tour » qui tombe à la 3d | `tests/…/Scenario/ReplayableScenarioTest.php` |
| Le premier `[Action]` **seul** du corpus, offert par un Showdown | `tests/…/RiftboundSeatOfferTest.php` `#une-action-enfin` |

**`CardInstance` ne porte toujours aucune statistique**, et aucun lecteur du Cleanup ni du Combat n'a
changé de signature : `Cleanup::outstandingBoardState()`, `CombatProcess::totalMight()` et `assign()`
sont intacts depuis la tranche 2, qui leur avait donné leur second argument.

### Trouvé

- **La couche Ability tient dans la MÊME liste, et c'est ce qui la rend petite.** « *Give a unit
  [Assault 2] this turn* » se stocke exactement comme « *+2 [M] this turn* » — même cible, même
  durée, même expiration à la 3d, même chute à la 124.1. Une seconde liste sur `Boardgame` aurait
  demandé un **second ordre d'arrivée**, donc un second timestamp à tenir d'accord avec le premier,
  alors que la 480.3 en veut un pour tous les effets. Ce qui sépare les deux couches est donc ce que
  le résolveur en fait, pas où elles sont rangées (`ActiveEffect` `#deux-couches`) ;

- **Le point fixe se referme au SECOND passage, et il fallait le COMPTER pour le savoir.** Un
  `assertSame` sur la Might est vrai d'un passage comme de trois ; c'est une source d'imprimés qui
  compte ses appels (`RecordingCharacteristics`) qui rend le nombre de passages observable. Deux
  passages veut dire « le premier a calculé, le second a confirmé » — un troisième dirait que la
  couche Ability a bougé entre les deux, ce qui est exactement ce que la 476.3 décrit et que rien ne
  produit : `ActiveEffect` n'a **aucun champ de condition**, et la seule forme du corpus est refusée
  (`modifier:duration:while_condition`, 6 nœuds). Le test est **daté** et rougira ce jour-là ;

- **Une unité que rien ne modifie sort au PREMIER passage**, donc la boucle ne coûte rien au cas
  courant : elle part de la Might imprimée, et la comparaison est vraie tout de suite ;

- **⚠️ `Cleave` (ogn-004-298) est la PREMIÈRE carte exécutable du corpus à porter `[Action]` seul**
  (806.1), et c'est le résultat le plus intéressant de la tranche parce que personne ne le
  cherchait. `.agent/moteur.md` écrivait depuis la task-06 que « *aucune carte exécutable du corpus
  ne porte `[Action]` seul* » et que le lecteur (`RiftboundEffectCompiler::isAction()`) « *n'a
  simplement pas d'`[Action]` pure à trouver* ». Il en a une : un **Showdown** offre enfin autre
  chose que la passe du Focus (347.1), et la branche « vraie » d'`isAction()` est exercée par le
  corpus pour la première fois.

  **Le Smart Pass n'a PAS été étendu à cette fenêtre**, et c'est un écart nommé plutôt que subi —
  voir « Écarté nommément » ;

- **Le refus dit la COUCHE quand c'est la couche qui est fausse, et le MOT-CLEF quand c'est lui.**
  Un `grant_keyword` posé sur `layer: arithmetic` est refusé `modifier:operation:grant_keyword` (la
  couche ne sait pas accorder), un `[Ganking]` accordé sur la bonne couche est refusé
  `grant_keyword:ganking` (le mot-clef n'a pas de lecteur). L'ordre des contrôles est ce qui
  distingue les deux, et c'est la règle que la 7b avait établie : un refus plus profond est un refus
  plus juste ;

- **`grantedKeywordId` a changé de camp**, et c'est la seule différence entre les deux branches du
  compilateur : il est **interdit** sur la couche Arithmetic (rien ne l'y lirait) et il est la
  **charge utile** de la couche Ability. D'où deux listes de champs non représentés plutôt qu'une
  seule avec un cas particulier — « ce champ n'a pas de sens ici » et « ce champ est la question »
  sont deux choses opposées ;

- **L'implicite de la 807.1.b.3 est résolu par le COMPILATEUR**, à la même place que celui d'un
  mot-clef imprimé : quinze des trente-six nœuds `grant_keyword` de Might du corpus écrivent le
  mot-clef nu, donc ce n'est pas un cas de bord. Le résolveur ne connaît que des entiers, et il ne
  sait toujours pas d'où vient celui qu'il lit.

### Mesuré

**`riftbound:effects:coverage`** — **une** carte entre, **huit** changent de motif ou de détail,
aucune ne sort :

| | tranche 3 | tranche 4 |
|---|---|---|
| jouables avec effet | 17 | **18** |
| exécutables sans effet | 63 | **63** |
| refusées | 1 100 | **1 099** |
| déclencheurs neutralisés | 20 | **20** |
| `unsupported_node` | 169 | **163** (`modifier:layer:ability` ×9 disparaît) |
| `unsupported_keyword` | 195 | **200** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **35** |
| Chosen Champions exécutables | 7 / 4 | **7 / 4** |

Les **neuf** cartes que `modifier:layer:ability` retenait, et ce qui les retient maintenant :
`Cleave` est jouable ; `Block` sous `grant_keyword:tank`, `Vault Breaker` et `Gem Jammer` sous
`:ganking`, `Fading Memories` et `Turn to Dust` sous `:temporary` ; `Brynhir Thundersong` et
`Decree of Rage` sous `modifier:operation:restrict_permission`, `Decree of Insight` sous
`:ignore_keyword`. Détail dans `.agent/mesures.md#grant-keyword-remesure`.

**Pourquoi UNE seule sur les trente-six porteuses d'un `[Assault]`/`[Shield]` accordé** : le motif
ne comptait que **9 cartes**, les autres étant déjà refusées plus haut. Les sept qui portaient
pourtant la forme acceptée restent dehors pour une raison étrangère à la couche —
`unsupported_ability: additional_cost` (`Blood Rush`, `Square Up`, `Gust Monk`),
`trigger_subject_unknown` (`Heart of the Tempest` ×2), et un second `grant_keyword` d'un autre
mot-clef sur la même carte pour les deux dernières.

**Les DEUX paires CPU vs CPU, 30 parties, graines 1-30.** La paire de référence est **identique
graine par graine** — aucun des deux decks ne porte `Cleave` :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 3 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 |
| tranche 4 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 |

**La seconde paire est choisie POUR la carte**, comme aux tranches 2 et 3 : `Zed Look At The Moves`
est l'un des deux decks du corpus (sur 36) à porter `Cleave`, en deux exemplaires.

| `Zed Look At The Moves` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `grant_keyword` |
|---|---|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / 5,7 | 0 / 30 | 188 | 605 | 24 | 14 | 0 |
| après | 17 / 39 / **20,9** / 5,7 | 0 / 30 | **205** | **622** | **34** | **31** | **17** |

**Dix-sept résolutions sur trente parties, et aucune graine ne change** — ni de longueur, ni de
gagnant. C'est ce qu'on attend d'un `[Assault 3]` posé par une politique qui ne juge rien :
`first_legal_target` vise la tête d'une liste, donc souvent une unité **au repos**, où un bonus
d'attaquant ne sert à rien. Dix des dix-sept poses ont posé un vrai choix de cible (les sept autres
n'avaient qu'une candidate, 355.10.d.2), ce que l'écart 24 → 34 dit exactement.

**Compteurs** : `make test` **1 670 → 1 696** (34 672 → **34 772/34 774** assertions — ce compte-là
oscille de deux d'un passage à l'autre sur le **même** commit, ce qui a été vérifié en le relançant
quatre fois, et n'est donc pas un effet de la tranche), suite `engine` 890 → **916**
(`test-suites-check` : 1 696 = 916 + 195 + 497 + 88). `js-test` **inchangé à 205** et `js-e2e`
**inchangé à 51/51** (7,3 min) — la tranche n'ajoute aucune logique au navigateur.

**`make js-e2e-full` : 52/52 en 17 min 2**, le parcours `@long` compris — c'est la dernière tranche,
donc le signal d'avant-merge complet a été payé. Ce parcours rend **45 relances, jusqu'à T46, en
561,7 s** et `lifecycle === 'finished'` : les mêmes chiffres que la tranche 1 (45 / T46 / 559,5 s),
ce qui est le contrôle qu'on attendait — il joue la paire `Lux` / `Garen`, qui ne porte pas `Cleave`,
donc la partie doit être **identique** et elle l'est.

`make db-e2e` remonte les quatre scénarios à l'identique (114 / 15 / 20 / 108 pas). `make stan`
**muet**, `phpstan-baseline.neon` **inchangé**, `make cs` sans diff après passage, `make js-check`
vert.

### Écarté nommément

- **Le Smart Pass n'est PAS étendu au Showdown**, alors que la condition posée par `.agent/moteur.md`
  vient d'être remplie (« *le jour où une `[Action]` deviendra exécutable…* »). Il est **possible**
  aujourd'hui et ne l'était pas hier — sans réponse existante, il aurait fait disparaître la fenêtre
  entière, exactement ce que l'ordre des deux moitiés de la task-12 protégeait —, donc c'est un
  **ajout** et non une reprise, et il tient dans sa propre tranche. Ce que ça coûte en attendant est
  un clic à un siège humain qui n'a rien à jouer ;

- **`became_mighty` (709) reste dans `UnemittedEvent` pour la troisième fois**, et le motif se
  renforce une fois de plus : un mot-clef **accordé** est la quatrième source de franchissement du
  seuil de 5, toujours sans point de passage commun. Ce qui le débloquerait n'a pas changé d'un mot —
  un détecteur de **transition**, donc un champ de plus dans le snapshot ;

- **Le snapshotting (477.3.b), la dépendance (478-479), la couche Trait (477.1) et le timestamp
  perdu (480.2)** — les quatre sont sans producteur et n'ont **aucune branche** dans le résolveur.
  `EffectLayer` n'a toujours que deux `case`, lus par des `match` exhaustifs plutôt que par des
  comparaisons : le jour où un troisième entre, c'est l'analyse statique qui le dira ;

- **`grant_keyword` de `ganking`, `deflect`, `tank`, `temporary`, `repeat`, `flow`** — 74 des 110
  nœuds `grant_keyword` du corpus, refusés **par leur nom** et verrouillés un par un par un test
  daté. Chacun est une autre task : une permission de Move, un surcoût (356.2.a.2), une assignation
  (465.2.c), un Kill de fin de tour (816), une seconde résolution ;

- **`restrict_permission` (54 nœuds) et `ignore_keyword`** — la 477.2 nomme trois gestes (« *grant,
  remove, or replace* ») et cette tranche n'en écrit qu'un. Le refus a changé de détail sans changer
  de camp : `modifier:layer:ability` est devenu `modifier:operation:restrict_permission`, ce qui est
  un refus plus profond et non un refus de plus ;

- **aucun scénario task-22 ni parcours Playwright neuf**, pour la raison des tranches 2 et 3 : ce
  qu'un navigateur verrait de cette tranche est une `might` qui monte pendant un Combat, sur la clef
  que `session-battlefields.spec.js` constate déjà. Le cycle est éprouvé au moteur
  (`LayersResolverTest`, `EffectExecutorTest`, `RiftboundEffectCompilerTest`), le ménage par un
  scénario rejouable, et l'offre par `RiftboundSeatOfferTest` sur un plateau réel ;

- **aucune ligne de CSS**, aucune montée de schéma CardAst, aucun `report-gaps` instrumenté.

### À vérifier au merge

- **la base de mesure `black_wall_tcg_measure_test` est SUPPRIMÉE**, et `make db-e2e` a été rejouée
  proprement en fin de tranche ;
- ~~**`make js-e2e-full`**~~ — **lancé et vert** : 52/52 en 17 min 2, `@long` compris, et le
  parcours long reproduit la partie de la tranche 1 au chiffre près (45 relances, T46, 561,7 s).

---

## Bilan de la task — les cinq tranches

**Ce que la task-23 a déplacé, tranche par tranche.** Chaque colonne est une mesure prise le jour de
la tranche, jamais une valeur recopiée :

| | tranche 0 | tranche 1 | tranche 2 | tranche 3 | tranche 4 |
|---|---|---|---|---|---|
| **ce qu'elle livre** | la couture, vide | Assault / Shield (807, 814) | le `modifier` à durée (477.3) + 317.2.c | les Buffs (426, 701-704) | `grant_keyword` (477.2) + point fixe 476 |
| jouables avec effet | 12 | 12 | **17** | 17 | **18** |
| exécutables sans effet | 57 | **65** | 65 | **63** | 63 |
| refusées | 1 111 | **1 103** | **1 098** | **1 100** | **1 099** |
| déclencheurs neutralisés | 22 | 22 | 22 | **20** | 20 |
| `unsupported_keyword` | 224 | **195** | 195 | 195 | **200** |
| `unsupported_node` | 184 | 186 | **169** | 169 | **163** |
| liste jouable, plateau vide | 22 | **28** | 28 | 28 | 28 |
| liste jouable, une unité | 25 | **31** | **34** | 34 | **35** |
| `SCHEMA_VERSION` | 1.15 | 1.15 | **1.16** | **1.17** | **1.18** |
| `make test` | 1 596 | 1 615 | 1 648 | 1 670 | **1 696** |
| suite `engine` | 816 | 835 | 868 | 890 | **916** |
| `js-test` | 205 | 205 | 205 | 205 | 205 |
| `js-e2e` | 47 | 51 | 51 | 51 | 51 |
| `js-e2e-full` | non lancé | 52 (16 min 50) | non lancé | non lancé | **52 (17 min 2)** |
| Lux / Garen, demi-tours | 62,4 | **29,2** | 29,2 | 29,2 | 29,2 |
| Lux / Garen, victoires | 29 – 1 | **17 – 13** | 17 – 13 | 17 – 13 | 17 – 13 |

**Deux lectures qui ne se voient pas dans le tableau.** La colonne « refusées » **remonte** à la
tranche 3 (1 098 → 1 100), et c'est le comportement voulu plutôt qu'une régression — un émetteur qui
naît fait revenir au refus les cartes que sa vacuité rendait jouables, et c'est le seul chiffre de ce
dépôt dont une hausse soit une bonne nouvelle (`src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`). Et le plus gros
déplacement d'issue du chantier est celui de la tranche 1, qui n'ouvre pourtant **aucune** carte de
la première colonne : appliquer un mot-clef imprimé ne fait rien exécuter, ça change qui **meurt**.

### Les critères d'acceptation, un par un

| Critère du cadrage | Tenu par |
|---|---|
| `UnitMight` a **une** implémentation de moteur (`LayersResolver`) et une déclarée ; aucun lecteur du Cleanup ni du Combat n'a changé de **rôle** | tranche 0 (la couture) ; les deux lecteurs gagnent un `Boardgame` à la tranche 2, ce que le cadrage annonçait comme le second argument du résolveur |
| un payload 1.15 se relit sans erreur et sans effet actif | `BoardgameSerializationTest::testABoardWrittenBeforeTheLayersReadsAsNoActiveEffect()`, plus ses trois voisins pour les 1.16, 1.17 et 1.18 |
| `assault` / `shield` imprimés ne sont plus un motif de refus | tranche 1 — `unsupported_keyword` 224 → 195, `MightKeyword` partagé par le résolveur et le compilateur |
| `Chemtech Enforcer` est jouable **et** son discard pose une attente `choice` en partie réelle | tranche 1 — le plateau pré-monté `defausse-attendue` et `session-discard.spec.js`, **vus dans un navigateur** |
| un `+2 [M] this turn` cesse à la sous-étape 3d, et un test le tient au pas près | tranche 2 — le scénario rejouable `a this-turn bonus expires at the end of the turn`, et son jumeau `permanent` qui tient l'autre moitié |
| une limitation (477.3.b) **lève** ; un test daté le verrouille | tranche 2 — `modifier:limited`, 16 nœuds, `test_a_limited_modifier_is_refused_because_nothing_snapshots()` |
| `effects:coverage` : `unsupported_keyword` et `unsupported_node: modifier` descendent, chaque carte déplacée sous un motif plus précis ou dans la liste jouable | tranches 1 à 4 — 224 → 200 et le motif `modifier:*` réduit à ses formes nommées ; chaque déplacement est publié carte par carte dans `.agent/moteur.md` |
| `#grain-action` relu | tranche 3 — le second émetteur du dépôt (`unit_buffed`) : les déclencheurs neutralisés tombent de 22 à 20 et les refus **remontent** de 1 098 à 1 100, ce que la doctrine appelle le seul chiffre dont une hausse soit une bonne nouvelle |

**Un critère a été tenu autrement que le cadrage ne le prévoyait** : « le point fixe (476) est nommé
et non écrit » disait la spécification, et il est **écrit** — borné, avec un test qui compte ses
passages. Ce qui reste non écrit est ce que la 476.2 suppose (une couche qui cesse ou commence de
s'appliquer), et il n'a pas de producteur.

### Ce qui reste hors périmètre, relu à la fin

Chaque ligne était nommée au cadrage ; aucune n'a gagné de producteur entre-temps, et le relire
maintenant est ce qui empêche de croire que la task les a couvertes.

| Hors périmètre | Où c'est refusé | Ce qui le débloquerait |
|---|---|---|
| la **dépendance** (478-479) | aucune branche ; l'exemple de la 479 est une passive | une passive exécutable (`unsupported_ability: static`, 134 cartes) |
| le **snapshotting** (477.3.b) | `modifier:limited`, 16 nœuds | lire la Might **au moment d'appliquer** et retenir la valeur bornée, donc un champ de plus sur `ActiveEffect` |
| la couche **Trait** (477.1) | `modifier:layer:trait`, 12 nœuds | `set_trait`, `become_copy_of` — une task à part |
| les **permissions** (`restrict_permission` 54, `grant_permission` 18, `ignore_keyword`) | `modifier:operation:*` | elles ne touchent pas la Might : une task à part |
| le **Might Bonus** des Equipment (137, 477.3.d) | `modifier:duration:while_attached` | le handler `attach`, avec l'Effect Text de la task-20 |
| `became_mighty` (709) | `UnemittedEvent`, 4 capacités inertes | un détecteur de **transition** — quatre sources de franchissement, aucun point de passage commun |
| `spend_buff` (702.2.b) | `UnemittedEvent::BuffSpent` | un handler, dont la règle n'est pas une Game Action `4xx` |
| **`En Garde` incomplet** | rien — la carte est jouable | un trou de **grammaire** : l'artefact ne porte que le premier `+1` de « *then an additional +1* », avec zéro diagnostic. Le moteur applique **moins** que la carte, jamais plus (`.agent/mesures.md#en-garde-incomplet`) |
| toute politique CPU qui **choisit** en lisant une Might | `first_legal_target` reste un aveu | `CardScorer` — et c'est précisément la mesure que cette task rend possible : depuis la tranche 2, un choix de cible **change une caractéristique** au lieu de retirer un objet |

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="assault-shield-remesure"></a>
**ET 12 ET 65 DEPUIS LE 2026-08-25** — tranche 1 de la task-23, Assault (807) et Shield (814).
**Huit** cartes entrent dans la seconde colonne, aucune dans la première : un mot-clef de Might
n'exécute rien, il **modifie** une caractéristique, donc la carte qui le porte reste « jouable
sans rien exécuter ». C'est le premier mouvement de ce compte depuis le 2026-08-16 dont la
cause soit un **applicateur** et non un émetteur, et le seul du dépôt où une carte entre parce
qu'un autre composant fait le travail (`RiftboundEffectCompiler` `#appliques`).

| Ce qui entre | Ce qu'elle imprime |
|---|---|
| `Chemtech Enforcer` (ogn-003-298) | `[Assault 2]` **et** « *when you play me, discard 1* » — la carte qui rend la 7b atteignable (`#7b-atteint`) |
| `Stalwart Poro` (ogn-052-298), `Zephyr Sage` (ogs-005-024) | `[Shield]` nu, donc X = 1 (814.1.b.3) |
| `Daring Poro` (ogn-210-298, unl-225-219), `Petty Officer` (ogn-215-298) | `[Assault]` nu |
| `Laurent Duelist` (sfd-156-221) | `[Assault 2]` |
| `Garen, Rugged` (ogs-007-024) | `[Assault 2]` **et** `[Shield 2]` — le seul du corpus à porter les deux |

**Vingt et une autres changent de MOTIF sans changer de camp**, et c'est le comportement voulu
— un refus plus profond est un refus plus juste : `unsupported_ability` 388 → **397**,
`unemitted_event` 103 → **108**, `unsupported_trigger` 75 → **78**, `unsupported_node` 184 →
**186**, `trigger_subject_unknown` 31 → **32**, `unsupported_field` 8 → **9**. La ligne qui
descend est celle qu'on visait : `unsupported_keyword` **224 → 195**, et `tank` (815) monte en
tête des restes avec ses 20 cartes — le faux frère que `MightKeyword` `#tank` refuse
nommément, parce qu'il change l'**assignation** des dégâts (465.2.c) et non le Might.

**Les Chosen Champions exécutables passent de 6 cartes / 3 noms à 7 / 4** : `Garen, Rugged`
entre. Il n'est pas dans les listes ci-dessous pour la raison qui les borne — elles mettent le
corpus **en main** et la Champion Zone y est vide.

<a id="modifier-remesure"></a>
**ET 17 ET 65 DEPUIS LE 2026-08-25 AU SOIR** — tranche 2 de la task-23, le `modifier`
arithmétique à durée (477.3). C'est la **première** fois depuis la task-16 que la colonne de
gauche bouge, et le mouvement est propre : **cinq cartes entrent, aucune ne sort, douze
changent de motif**, et `unsupported_node` descend de **186 à 169** — `modifier` (×34) quitte
la tête du rapport.

| Ce qui entre | Ce qu'elle exécute | Ce qui la refusait |
|---|---|---|
| `En Garde` (ogn-046-298) | `modifier:might:increase:this_turn` | `unsupported_node: modifier` |
| `Discipline` (ogn-058-298) | le même, **puis** `draw` (359.3.d, deux pas dans l'ordre du texte) | idem |
| `Primal Strength` (ogn-154-298) | `+7 [M] this turn` | idem |
| `Punch First` (sfd-097-221) | `+5 [M] this turn` | idem |
| `Moonlight Affliction` (unl-066-219) | `-10 [M] this turn` — la **première baisse** de ce moteur (477.3.e.2) | idem |

**Douze cartes changent de motif**, toutes vers un refus plus profond : dix passent sous
`targeting_effect` (leur `modifier` compile désormais, et c'est leur **cible** qui les retient
— `determiner:each` de la 355.10.d, `determiner:self`) et deux sous `unsupported_effect`. Les
compteurs : `targeting_effect` 23 → **33**, `unsupported_effect` 75 → **77**,
`unsupported_node` 186 → **169**, refusées 1 103 → **1 098**.

<a id="en-garde-incomplet"></a>
**⚠️ UNE DES CINQ ENTRE AVEC UN ARTEFACT INCOMPLET, et c'est nommé plutôt que caché.**
`En Garde` lit « *Give a friendly unit +1 [M] this turn, **then an additional +1 [M] this turn
if it is the only unit you control there*** » ; son artefact ne porte **que le premier `+1`**,
avec zéro diagnostic et un `_unparsedContext` vide — le piège que `docs/CARDAST.md` décrit en
toutes lettres (« structurellement valide, sémantiquement faux », invisible aux trois
rapports). Le compilateur ne peut pas le voir : il lit l'artefact, pas le texte.

Trois choses, dans l'ordre où elles comptent :

- **c'est un trou de GRAMMAIRE et non de moteur.** Le corriger est un travail de pipeline (un
  site de `report-gaps`, puis une régénération), pas une exclusion par nom dans le
  compilateur — ce dépôt en refuse partout ;
- **le moteur applique MOINS que la carte, jamais plus**, et c'est le côté sûr : le même
  arbitrage que `[Hidden]` plus haut dans ce fichier (« aujourd'hui le moteur offre *moins*
  que la règle, ce qui est sûr ; l'oublier ferait offrir une carte cachée sans ses
  restrictions, ce qui serait faux ») ;
- **elle est SEULE dans ce cas**, mesuré : une seule carte du corpus porte « *then an
  additional* », et les cinq autres textes en « *, then* » sont des `cost_gated` refusés en
  bloc, donc rien n'y est perdu en silence.

<a id="buff-remesure-offre"></a>
**ET 17 ET 63 DEPUIS LE 2026-08-25 AU SOIR** — tranche 3 de la task-23, le compteur de **Buff**
(426, 701-704). C'est le mouvement du **cas 1** de `#grain-action` pour la seconde fois de ce
dépôt : **aucune carte n'entre, deux reviennent au refus, huit changent de motif**.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 17 | **17** |
| exécutables sans effet | 65 | **63** |
| refusées | 1 098 | **1 100** |
| `unsupported_effect` | 77 | **69** |
| `targeting_effect` | 33 | **42** |
| déclencheurs neutralisés | 22 | **20** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **34** |

**Les deux listes de corpus ne bougent PAS**, et c'est exact : les deux cartes retournées au
refus (`Mistfall`, `Simian Ancestor`) n'y étaient pas — la première est un **Gear** à 3 Energy
que le balayage n'offre pas, la seconde une unité à 6 Energy + 1 Power d'un domaine que les
runes Mind du balayage ne produisent pas, le même motif que les sorts absents depuis la
task-16.

<a id="buff-sans-carte"></a>
**⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CE HANDLER AUJOURD'HUI**, exactement comme la 7b avant
que la tranche 1 ne lui ouvre `Chemtech Enforcer` (`#7b-sans-carte`, `#7b-atteint`). Les
**huit** porteuses d'une instruction `buff` sont refusées par la **forme de leur cible**, et
chaque ligne dit son travail :

| Carte | Détail du refus | Ce que la règle demande |
|---|---|---|
| `Fae Dragon` (sfd-101-221), `Kinkou Monk` (ogn-141-298) | `buff:determiner:up_to` | 355.13 — zéro à N cibles |
| `Navori Fighting Pit` (ogn-283-298) | `buff:filter:namedConditions` | « *a unit **here*** » (355.9.b) |
| `Peak Guardian` (ogn-223-298) | `buff:determiner:self` | « *buff **me*** » (355.15) |
| `Pit Rookie` (ogn-136-298) | `buff:filter:excludes` | « *another* friendly unit » (355.9.b) |
| `Showstopper` (ogn-270-298) | `buff:zone:base` | « *in your base* », une seconde source de candidats |
| `Spirit's Refuge` (ogn-063-298) | `triggered:buff` | 355.5.b — une capacité déclenchée qui cible |
| `Stand United` (ogn-053-298) | `modifier:determiner:each` | son **second** pas, pas son Buff |

**`Stand United` est la plus proche** : son `buff` compile pour de bon, et seule la phrase
suivante la retient (« *Buffs give an additional +1 [M] to friendly units this turn* », un
`modifier` à cible `each`). Ce qui la débloquerait est donc un pas de la 355.10.d et non le
Buff. `RiftboundEffectCompilerTest` `#buff-sans-carte` verrouille ces sept formes une par une,
**daté** : le jour où l'une s'ouvre, ce test rougit.

<a id="grant-keyword-remesure"></a>
**ET 18 ET 63 DEPUIS LE 2026-08-25 AU SOIR** — tranche 4 de la task-23, la couche **Ability**
(477.2) et le point fixe de la 476. **Une seule carte entre**, huit changent de motif ou de
détail, aucune ne sort — le plus petit mouvement de tout ce chantier, et il est mesuré plutôt
qu'espéré.

| | tranche 3 | tranche 4 |
|---|---|---|
| jouables avec effet | 17 | **18** |
| exécutables sans effet | 63 | **63** |
| refusées | 1 100 | **1 099** |
| déclencheurs neutralisés | 20 | **20** |
| `unsupported_node` | 169 | **163** (`modifier:layer:ability` ×9 disparaît) |
| `unsupported_keyword` | 195 | **200** (`grant_keyword:*` ×5 entre) |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **35** |

**L'entrante est `Cleave`** (ogn-004-298), « *[Action] — Give a unit [Assault 3] this turn* »,
1 Energy. Les **neuf** cartes que `modifier:layer:ability` retenait se répartissent ainsi, et
chaque ligne dit ce qui la retient *maintenant* :

| Carte | Ce qui la refuse après la tranche 4 |
|---|---|
| `Cleave` (ogn-004-298) | **rien** — elle est jouable |
| `Block` (ogn-057-298) | `unsupported_keyword: grant_keyword:tank` (815, une assignation) |
| `Vault Breaker` (unl-010-219), `Gem Jammer` (sfd-007-221) | `grant_keyword:ganking` (une permission de Move) |
| `Fading Memories` (ogn-180-298), `Turn to Dust` (unl-070-219) | `grant_keyword:temporary` (816, un Kill de fin de tour) |
| `Brynhir Thundersong` (ogn-026-298), `Decree of Rage` (ven-015-166) | `modifier:operation:restrict_permission` |
| `Decree of Insight` (ven-061-166) | `modifier:operation:ignore_keyword` |

**Pourquoi UNE seule et pas les trente-six porteuses d'un `[Assault]`/`[Shield]` accordé** :
`modifier:layer:ability` ne retenait que **9 cartes**, les autres étant déjà refusées plus
haut. Les sept qui portaient pourtant la forme acceptée (cible unique, montant constant,
durée connue) restent dehors pour une raison qui n'a rien à voir avec la couche —
`additional_cost` pour trois (`Blood Rush`, `Square Up`, `Gust Monk`),
`trigger_subject_unknown` pour deux (`Heart of the Tempest` ×2), et un `grant_keyword`
d'un autre mot-clef sur la même carte pour les deux dernières.

<a id="buff-remesure"></a>
**ET UN SECOND ÉMETTEUR EST NÉ LE 2026-08-25 — tranche 3 de la task-23, `unit_buffed` (426).** Le
handler `buff` et son émetteur sont écrits dans le même commit (la règle de cette section), donc
l'événement a quitté `UnemittedEvent` pour `GameEvent` (4 émetteurs → **5**, 30 verdicts → **29**)
et les **deux** capacités qui l'écoutaient ont cessé d'être inertes. Leurs cartes sont **retournées
au refus**, sous un motif plus profond que celui qu'elles n'avaient plus :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Mistfall` (ogn-152-298) | `unsupported_trigger: filter.controller` |
| `Simian Ancestor` (sfd-047-221) | `targeting_effect: ready:determiner:self` |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 17 | **17** |
| exécutables sans effet | 65 | **63** |
| refusées | 1 098 | **1 100** |
| déclencheurs neutralisés | 22 | **20** (`no_producer` 14 → **12**) |
| `unsupported_effect` | 77 | **69** (`buff` ×8 disparaît) |
| `targeting_effect` | 33 | **42** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **34** |

**Aucune carte n'est entrée en échange**, comme pour la 7b (`#7b-remesure`) : le handler `buff` est
écrit et **inatteignable depuis le corpus** (`#buff-sans-carte`). Les huit porteuses d'un `buff`
changent toutes de motif vers un refus plus **précis** — leur instruction compile, c'est la **forme
de leur cible** qui les retient.


**Une émission de plus est aussi une émission de MOINS ailleurs, et il faut le savoir** : l'émetteur
suit le **geste** et non l'instruction. La 426.1.c le dit en toutes lettres (« *If that unit is
chosen for a game effect that would buff it and it is already buffed, its ability will **not
trigger*** »), donc `Buff::place()` rend un booléen et `unit_buffed` ne part que si le compteur a
réellement été posé. C'est le premier émetteur de ce moteur dont le fait **ne se produit pas à
chaque fois qu'on le demande**, et un cri inconditionnel aurait produit un plateau strictement
conforme (le compteur reste unique) avec une partie fausse.

<a id="duree-cpu-23"></a>
#### Ce qu'Assault et Shield y ont changé — remesuré le 2026-08-25 (task-23, tranche 1)

**Mêmes graines, même paire, même chemin**, et cette fois l'instrument aussi est le même d'une
mesure à l'autre : `riftbound:game:measure` a remplacé le script de la tranche 0 et a reproduit ses
chiffres au chiffre près avant de servir ici (`#pourquoi-une-commande`).

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours (min / max / moy. / σ) | victoires | cartes jouées | taps | cibles | résolutions | kill / deal_damage | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant (task-16 → task-23 tranche 0) | 19 / 78 / **62,4** / 17,3 | **29 / 1** | 657 | 3 697 | 21 | 612 | 107 / 199 | 49 |
| après (tranche 1) | 17 / 52 / **29,2** / 9,6 | **17 / 13** | 399 | 1 918 | 33 | 254 | 50 / 77 | **0** |

**C'est le plus gros déplacement d'issue que ce dépôt ait mesuré**, et il se lit dans une seule
colonne : `Garen Proving Grounds` porte **3 `Daring Poro` + 2 `Petty Officer` + 2 `Garen, Rugged`**,
c'est-à-dire sept cartes qu'il ne pouvait pas jouer la veille. Le camp qui subissait depuis la
task-16 joue enfin, et le 29-1 redevient un 17-13.

**Les parties sont deux fois plus courtes, et la cause n'est pas Assault** : c'est que les deux camps
posent des unités, donc un Battlefield change de mains au lieu d'être tenu sans opposition. Les
**49 Burn Out tombent à 0** dans le même mouvement — plus aucune partie ne va assez loin pour épuiser
un deck. La suite des demi-tours est **plus courte sur 28 graines sur 30**, jamais plus longue, et
les deux qui ne bougent pas (10 et 29) sont les deux parties les plus courtes de l'ancienne mesure —
elles finissaient avant qu'aucune de ces cartes ne soit posée.

`68,78,38,64,73,61,77,72,72,19,73,71,63,72,72,76,75,72,77,44,52,19,48,77,71,71,72,67,22,55`
→ `17,52,30,26,43,20,22,37,24,19,19,19,29,36,42,41,23,20,40,30,37,17,23,34,44,32,36,21,22,20`

**Ce que ça CONFIRME, une troisième fois** : la task-07 écrivait qu'« une paire dont un seul camp
peut agir ne mesure que la vitesse d'un Conquer non contesté », la task-16 l'a relu un cran plus loin
(« un seul camp peut *retirer* »), et cette mesure-ci en donne la contraposée — dès que le second
camp peut agir, l'écart de victoires s'effondre. **Une mesure CPU vs CPU reste d'abord une mesure de
ce que le corpus laisse jouer.**

**Ce que ça ne dit PAS** : rien ici ne juge `first_play_then_first_move` ni ne mesure la valeur d'un
`[Assault 2]`. Les 33 choix de cible et les 50 kills disent qu'il s'en produit, jamais qu'ils soient
bons — et le déplacement mesuré est celui du **nombre de cartes jouables**, pas celui d'une
stratégie. Comparer deux politiques demandera un `CardScorer`.

**Et il déplace les plateaux pré-montés de la task-22**, ce qui n'était pas prévisible : les deux
scénarios de la graine 26001 ont dû être **re-dérivés** — le siège CPU pose désormais un `Daring
Poro` au tour 4, le mène au Battlefield 0, et un Showdown s'ouvre sur le tour adverse. Le siège
humain y répond par `showdown:pass_focus` là où il passait son tour, et l'état `cible-attendue` offre
**4 candidates au lieu de 2**. Un checkpoint qui affirme ses valeurs fait rougir `make db-e2e`
bruyamment, ce qui est exactement l'ordre dans lequel on veut l'apprendre.

<a id="duree-cpu-23-2"></a>
#### Ce que le `modifier` à durée y a changé — remesuré le 2026-08-25 (task-23, tranche 2)

**La paire de référence ne bouge PAS D'UN CHIFFRE**, et c'est le résultat plutôt qu'une absence de
résultat :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| tranche 1 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| tranche 2 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

La suite des demi-tours est identique **graine par graine**, et la raison est vérifiable en une
ligne : **aucun des deux decks ne porte l'une des cinq cartes que la tranche ouvre**. C'est la
quatrième fois que ce dossier écrit la même phrase — « une mesure CPU vs CPU est d'abord une mesure
de ce que le corpus laisse jouer » —, et la première fois qu'elle se lit comme une **preuve de
non-régression** plutôt que comme une limite : une tranche qui ajoute une instruction ne doit rien
déplacer là où l'instruction n'est jamais exécutée.

**Une SECONDE paire a donc été mesurée, sur son propre axe**, et c'est elle qui montre ce que la
tranche fait. `Lee Sin Champion Deck` porte 3 `Discipline` (« *Give a unit +2 [M] this turn. Draw
1.* ») ; l'adversaire est le même `Garen Proving Grounds`, pour ne faire varier qu'une chose :

| `Lee Sin Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| avant (tranche 1) | 17 / 30 / **21,3** / 3,2 | **17 / 13** | 199 | 810 | **0** | 75 | 0 |
| après (tranche 2) | 17 / 29 / **21,5** / 3,3 | **18 / 12** | 247 | 917 | **23** | 120 | **40** |

**Quarante résolutions de `modifier` sur trente parties**, et l'écart est petit partout ailleurs :
**deux graines sur trente** changent de longueur (1 : 30 → 28, 2 : 20 → 29), les vingt-huit autres
sont identiques, et **une seule partie change de gagnant**. C'est ce qu'on attend d'un `+2 [M] this
turn` posé par une politique qui ne juge rien : il ne change une issue que lorsqu'il tombe sur une
unité qui va se battre, ce qui est rare quand personne ne le vise pour ça.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux trois mesures précédentes : rien ici ne
juge `first_legal_target`, qui prend la tête d'une liste et **vise volontiers une unité amie** —
ici, c'est même le seul cas où le `+2` sert. Les 40 résolutions disent qu'il s'en produit, jamais
qu'elles soient bonnes. Comparer deux politiques demandera un `CardScorer`, et cette tranche est ce
qui rend la comparaison possible : c'est la première fois qu'un choix de cible **change une
caractéristique** plutôt que de retirer un objet.

<a id="duree-cpu-23-3"></a>
#### Ce que le compteur de Buff y a changé — remesuré le 2026-08-25 (task-23, tranche 3)

**RIEN, sur les DEUX paires, et le second zéro est celui qui coûte le plus cher à obtenir.**

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| tranche 3 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

| `Lee Sin Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 29 / **21,5** / 3,3 | 18 / 12 | 247 | 917 | 23 | 120 | 40 |
| tranche 3 | 17 / 29 / **21,5** / 3,3 | 18 / 12 | 247 | 917 | 23 | 120 | 40 |

Les deux suites de demi-tours sont identiques **graine par graine**, et la première l'était déjà
attendue : aucun des deux decks de référence ne porte l'une des dix cartes que la tranche déplace.

**La seconde paire, elle, en porte une — et c'est là que la mesure apprend quelque chose.**
`Lee Sin Champion Deck` est le seul deck du corpus (sur 36) à contenir `Mistfall` (ogn-152-298), la
carte que l'émetteur `unit_buffed` fait **retourner au refus** ; il porte aussi 5 exemplaires des
huit cartes à instruction `buff`. Il a donc été mesuré exprès, et le zéro se lit précisément :

- **`Mistfall` atteint une main dans 13 des 30 parties**, et n'apparaît **dans aucune décision** —
  ni comme action retenue, ni parmi les `alternatives` (deux requêtes sur `session_decisions`, 0 et
  0). Elle n'était donc **pas offerte avant non plus**, ce que l'identité des deux suites confirme
  par l'autre bout : une carte jouée puis retirée aurait déplacé au moins une graine ;
- **les huit cartes à `buff` ne sont pas offertes** puisqu'aucune ne compile (`#buff-sans-carte`),
  donc elles ne pouvaient rien déplacer.

**Ce que ça dit, et c'est la cinquième fois que ce dossier l'écrit** : une mesure CPU vs CPU est
d'abord une mesure de ce que le corpus laisse jouer. Ici elle vaut comme **preuve de
non-régression** — un handler et un émetteur de plus n'ont bougé aucune partie — et elle ne peut
rien dire de plus tant qu'une carte n'atteint pas le handler.

<a id="duree-cpu-23-4"></a>
#### Ce que la couche Ability y a changé — remesuré le 2026-08-25 (task-23, tranche 4)

**La paire de référence ne bouge pas d'un chiffre**, pour la raison qui vaut depuis la tranche 2 :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte `Cleave`, la seule carte que la tranche
ouvre.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 3 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 |
| tranche 4 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 |

**La seconde paire est CHOISIE POUR LA CARTE**, et c'est la troisième fois que ce dossier le fait :
`Zed Look At The Moves` est l'un des **deux** decks du corpus (sur 36) à porter `Cleave` — deux
exemplaires —, l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose.

| `Zed Look At The Moves` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `grant_keyword` |
|---|---|---|---|---|---|---|---|
| avant (tranche 3) | 17 / 39 / **20,9** / 5,7 | **0 / 30** | 188 | 605 | 24 | 14 | 0 |
| après (tranche 4) | 17 / 39 / **20,9** / 5,7 | **0 / 30** | **205** | **622** | **34** | **31** | **17** |

**Dix-sept résolutions de `modifier:grant_keyword:assault:this_turn` sur trente parties**, et
**aucune graine ne change de longueur ni de gagnant** — la suite des demi-tours est identique.
C'est un résultat et non une absence de résultat : `Cleave` est jouée dix-sept fois, dont dix avec
un vrai choix de cible (les sept autres n'avaient qu'une candidate, 355.10.d.2), et le `[Assault 3]`
qu'elle accorde ne change une issue que s'il tombe sur une unité qui va **se battre**.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux quatre mesures précédentes :
`first_legal_target` prend la tête d'une liste et vise volontiers une unité amie **au repos**, donc
un bonus d'attaquant y est presque toujours perdu. Les dix-sept résolutions disent qu'il s'en
produit, jamais qu'elles soient bonnes — et c'est précisément le genre de coup qu'un `CardScorer`
saurait placer, ce que cette tranche rend mesurable pour la suivante.

**Le 0/30 des deux relevés est antérieur à la tranche** et n'est pas son résultat : `Zed Look At The
Moves` perd ses trente parties avant comme après, ce qui est ce qui rend la comparaison lisible —
une paire déséquilibrée mesure ce qu'on y ajoute sans que le déséquilibre bouge.

## Journal des .agent

Commentaires déménagés depuis le bloc `## Commands` de `CLAUDE.md` le 2026-09-04 (task-62), mot pour mot.

# La REMESURE CPU contre CPU, reproductible (`.agent/mesures.md#duree-cpu-16`) — N parties montées
# et déroulées par le VRAI chemin (`RiftboundStartGameSession` puis `advance()` en boucle, un
# snapshot par pas), graines 1..N, et un tableau de ce qui s'y est produit : demi-tours, victoires,
# cartes jouées, taps, cibles, choix, résolutions par effet, Burn Out, et la suite des longueurs
# GRAINE PAR GRAINE — c'est elle, et pas la moyenne, qui dit si deux relevés décrivent la même
# partie. Chaque tranche de la task-23 la rejoue et publie l'écart : une issue qui bouge est le
# résultat, pas un défaut.
# ELLE ÉCRIT ~24 000 SNAPSHOTS POUR 30 PARTIES, donc jamais dans une base qu'on garde : on lui
# passe une base jetable par `DATABASE_URL`, montée comme `db-test` PLUS `riftbound:decks:import`
# (la mesure résout ses decks par leur NOM). Les six lignes qui la montent sont dans le docblock de
# la commande. Ni la commande ni la cible ne la SUPPRIMENT — geste explicite, comme `db-test`.
# Elle a remplacé le `scripts/measure-cpu-vs-cpu.php` de la tranche 0 (task-23, tranche 1) : une
# commande passe par `make stan`/`make cs`, et elle échappe au piège du conteneur compilé qu'un
# script bootant le kernel à la main a payé une fois (task-19, 5.1.1).
# ELLE OPPOSE DEUX PROFILS depuis le 2026-08-25 (task-31) : `--behaviour1/--behaviour2` donnent à
# chaque siège le sien, donc un relevé est enfin une COMPARAISON et non un constat. Le défaut reste
# le profil par défaut du plugin des deux côtés, donc une ligne sans ces options mesure exactement
# ce qu'elle mesurait avant — ce que les huit remesures déjà publiées exigent pour rester
# comparables. Un profil inconnu échoue AVANT la première partie, et avant même la résolution des
# decks : un profil se vérifie contre une liste fermée en mémoire, un deck demande deux requêtes.
# ⚠️ SON PREMIER RÉSULTAT EST QUE LE SCORE FAIT PIRE, et il est publié tel quel : sur la paire de
# référence, `best_score:uniform` fait passer le siège 0 de 20-10 à 13-17, et la cause se lit dans
# une seule colonne — 427 cartes jouées contre 290. `first_play_then_first_move` déclare un ORDRE
# de genres (jouer avant bouger) que le vecteur uniforme n'a pas, donc le siège qui note bouge au
# lieu de poser et développe moins. Ce n'est pas un défaut du scoreur : c'est ce qu'« aucun poids
# choisi » veut dire. Détail, contrôle de siège et les deux autres paires :
# .agent/mesures.md#duree-cpu-31 et #pourquoi-le-score-fait-pire.
# La base jetable prend une étape de plus depuis la task-31 — `riftbound:ai:profiles:import` —,
# sans quoi un `--behaviour` `best_score:…` échoue avant la première partie. Les sept lignes qui la
# montent sont dans le docblock de la commande.

### Le résolveur de couches, la 317.2.c et la fin des lectures de `state` — déménagé de `.agent/moteur.md`

      <a id="7b-atteint"></a>
      **✅ ATTEINT LE 2026-08-25 — tranche 1 de la task-23, et par la carte que le cadrage nommait.**
      `Chemtech Enforcer` (ogn-003-298) est jouable : ce qui la refusait était bien son `[Assault 2]`
      et pas son effet, et le `LayersResolver` l'**applique** désormais (807). Son Play Effect pose
      donc la question — première fois qu'une carte du corpus atteint ce producteur —, et les deux
      pièces que la 7b avait dû écarter sont livrées avec : le plateau pré-monté
      `tests/js/e2e/scenarios/defausse-attendue.json` (graine 2, `Jinx Champion Deck Origin`, **15
      pas** — deux runes tapées et une carte posée au **premier tour**) et le parcours
      `tests/js/e2e/session-discard.spec.js`, quatre tests. **Le geste a été vu dans un navigateur.**

      **Le scénario porte DEUX checkpoints, et le second est le ⚖️ n°1 de la 7b vérifié de bout en
      bout** : `defausse-attendue-adverse` affirme que le siège 1 reçoit `awaiting.kind`,
      `awaiting.seat` et `awaiting.rule` — « il doit défausser » est public (328) — et que
      `awaiting.detail` est **absent** chez lui (108.7, 422.1.a). C'est la première fois que le
      masquage d'un `detail` est constaté par une production plutôt que par un test.

      **DEUX DÉFAUTS SONT TOMBÉS AVEC**, et aucun n'était atteignable avant : la 7b avait éprouvé la
      suspension depuis un plateau monté à la main, où personne ne redemandait un pas au moteur
      entre la question et la réponse. Les deux se produisaient dès qu'un client bouclait sur
      `POST /advance` pendant qu'une question était ouverte :

      | Ce qui arrivait | Pourquoi | Où c'est corrigé |
      |---|---|---|
      | « *cannot suspend while … already has* » | `readyToResolve()` (339.1) ne regardait pas la suspension : l'item reste Finalized et les passes sont comptées, donc le moteur repartait résoudre le même item | `ChainProcess::readyToResolve()` `#pas-pendant-une-suspension` |
      | « *seat 0 does not hold Priority (nobody does)* » | le **Smart Pass** prenait une résolution suspendue pour une fenêtre de la 359.3.c et passait pour un siège humain — or 312.1.b n'accorde Priority à personne pendant une résolution | `RiftboundSeatOffer::smartPasses()` `#ni-la-419-3` |
- [x] **317.2.c — ÉCRITE (task-23, tranche 2, 2026-08-25).** « *All "this turn" effects expire
      simultaneously.* » Son producteur est arrivé : le `modifier` arithmétique à durée
      (`ActiveEffect`, schéma **1.16**), et `Cleanup::expireThisTurnEffects()` a un corps d'une
      ligne — « simultanément » est tenu par la **forme** (un seul retrait pour toute la durée), pas
      par une boucle qui dirait la même chose.

      **Sa PLACE décide d'un comportement, et c'est la troisième fois que la numérotation du
      règlement le fait dans cette routine.** Une unité de 3 Might imprimés, sous un `+2 [M] this
      turn`, avec **4 dégâts** marqués : la 3b (323.5) la voit à Might 5 et ne la tue pas, la 3c
      (317.2.b) efface ses dégâts, et la 3d la ramène à 3 sur un plateau où plus rien ne la
      menace — elle **survit**. Le seul ordre qui la tuerait est 3d avant 3b, que le règlement
      exclut, et la 322 ne rattrape rien puisque le 3c est passé. Un scénario rejouable le tient au
      pas près (`a this-turn bonus expires at the end of the turn`), et son jumeau `permanent`
      tient l'autre moitié — sans lui, « la 3d vide la liste » se lirait aussi bien.

      <a id="le-resolveur-existe"></a>
      **⚠️ `LayersResolver` EXISTE depuis le 2026-08-25 (task-23, tranche 0) et ne débloquait
      RIEN de ce fichier**, ce qu'il faut lire une fois pour ne pas cocher trop tôt les entrées qui
      le nomment. **La tranche 1 lui a donné sa première couche le même jour** — Assault (807) et
      Shield (814), lus depuis les désignations que le Cleanup pose (323.2) — et **cette
      entrée-ci n'en fait pas partie** : la 317.2.c attend un effet à DURÉE, donc la tranche 2 et son
      schéma 1.16. Ce qu'un mot-clef de Might change se lit ailleurs (`#assault-shield-remesure`,
      `#duree-cpu-23`). Il implémente `UnitMight` — la seule implémentation de moteur, les deux lecteurs
      (Cleanup 323.5, Combat `totalMight()`/`assign()`) n'ont pas changé de signature — et il ne
      connaît que la **couche 0** : ce que la carte imprime, lu par `PrintedCharacteristics`
      (`RiftboundPrintedMight` en partie réelle, `DeclaredCharacteristics` dans un scénario). Le
      livrable de cette tranche est la **couture**, et sa preuve est que rien ne bouge : `make test`
      à l'identique, scénarios task-08 à l'identique, `effects:coverage` à l'identique (12 / 57 /
      1 111), et la paire CPU vs CPU de `#duree-cpu-16` reproduite au chiffre près.

      Ce que chaque tranche suivante débloque est nommé dans `docs/tasks/task-23-…md` : Assault et
      Shield (807/814) à la 1, le `modifier` arithmétique à durée **et cette 317.2.c** à la 2, les
      Buffs (701-704) à la 3 — **écrits le 2026-08-25**, `LayersResolver` `#buff` : le compteur de
      la 426 vaut +1 (703) et se lit sur l'objet, donc la 317.2.c ne le regarde pas et la 705 le
      retire quand l'unité quitte le jeu —, `grant_keyword` et le point fixe de la 476 à la 4,
      **écrits le même jour** (`LayersResolver` `#ability`, `#point-fixe`) : la couche 477.2 accorde
      un mot-clef de Might, l'Arithmetic le **somme** à l'imprimé (807.2), et la boucle de la 476 est
      bornée par un plafond qui lève. **La task-23 est close** ; ce que le résolveur ne sait toujours
      pas faire est nommé dans `LayersResolver` `#snapshotting` et n'a aucun producteur.


      **Et il vient d'y en avoir une de plus, écrite plutôt que subie (2026-08-16)** :
      `state.battlefields[i].units` est désormais lu pour dessiner les unités présentes à un
      Battlefield, qui n'étaient rendues nulle part (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#poser-une-carte`). Rien
      d'autre ne pouvait les servir — `projection` **ne décrit pas les battlefields du tout** —, et
      le choix était donc entre une lecture de plus et une carte qui disparaît de l'écran. Ce n'est
      pas une fuite d'information (la 107.1.d fait des Battlefields une zone publique) mais c'est
      une dépendance de plus, et le vrai correctif est nommé : **`projection.battlefields`**, qui
      servirait le champ, sa garnison et son contrôleur. Il n'existe pas, et le jour où on le fera,
      c'est cette lecture-ci qu'il faudra reprendre en premier.

      <a id="plus-aucune-lecture-de-state"></a>
      **PAYÉ LE 2026-08-25, ET C'ÉTAIT LA DERNIÈRE — `public/js/` ne lit plus `state` du tout**
      (task-23, tranche 0, ⚖️ n°3 tranché par Raulnet). `projection.battlefields` sert le champ,
      son contrôleur, **qui le conteste** (190.3.a.1 / 464.2.c.1 — l'index et pas un booléen) et sa
      garnison **décrite**, chaque unité avec son `controller`, son `exhausted`, son `damage`
      (143.1) et sa `might` **courante** (142.4.b, servie par le `LayersResolver`). La lecture
      ci-dessus a bien été la première reprise, comme annoncé.

      **Ce qui restait de la liste « à reprendre » est tombé AVEC, sans qu'on l'ait cherché** :
      `state.players`, `state.turnPlayerIndex` et `state.firstPlayerIndex` n'avaient déjà plus de
      lecteur depuis la reprise du plateau (le JS de 2026-08-16 est parti en entier), donc le grep
      `state.` sur `public/js/` ne rend plus que des lectures de `projection.state` — les deux axes
      de la 310, qui portent le même mot et ne sont pas le snapshot.

      **La parade `ROLE_ADMIN` reste à trois lignes**, et c'est ce que la discipline protégeait :
      plus aucun écran ne dépend de `state` pour ce que `projection` sait dire. Le champ **est**
      servi aux deux sièges et rien n'y est masqué — 107.1.d, une zone publique — donc il ne change
      rien au raisonnement de masquage ; ce qu'il change est qu'il n'y a plus de lecteur à reprendre
      le jour où la parade se pose.

**Ce que ça ne remet pas en cause** : l'IA, elle, ne triche pas. Une politique lit une

### Ce que les tranches 2 et 4 ne rendent PAS à l'écran, et la carte qui est arrivée — déménagé de `.agent/plateau.md`

**La tranche 2 de la task-23 (2026-08-25) ne rend RIEN de neuf à l'écran, et c'est nommé** : elle
fait exécuter au moteur un `modifier` arithmétique à durée (« *Give a unit +2 [M] this turn* »,
477.3), donc la **Might servie change** — `projection.battlefields[].units[].might` descend et
remonte —, et c'est tout ce qu'un navigateur en voit. La clef est celle que la tranche 0 a payée et
que `session-battlefields.spec.js` constate déjà ; le nœud la porte en `data-might`, et **aucun
pixel ne la dessine**. La remontée reste celle de `#unite-blessee` : le thème n'a pas de composant
pour un chiffre posé sur une carte, et l'inventer dans `app.css` est ce que `.agent/frontend.md`
interdit. Ce que la tranche ajoute à cette remontée est un second producteur — une Might qui bouge
sans qu'aucun dégât n'ait été marqué —, donc le composant demandé doit distinguer **blessée** de
**renforcée**, ce que la seule donnée `damage` ne disait pas.

**La tranche 4 (2026-08-25) ne rend RIEN de neuf non plus, et elle ajoute une DIFFICULTÉ à la même
remontée.** Un mot-clef accordé (« *Give a unit [Assault 3] this turn* », 477.2) ne change la
`might` servie **que pendant un Combat**, parce qu'il ne vaut rien sans sa désignation (807.1.d.1) :
à l'écran, la même unité affiche 3 tout le tour puis 6 le temps d'un Showdown, sans qu'aucun geste
ne se soit produit entre les deux. Le composant demandé doit donc distinguer un **quatrième** état —
une Might qui monte parce qu'une désignation la rend active, et qui retombe avec elle. C'est la
seule chose que cette tranche ajoute côté écran, et elle n'a toujours ni pixel ni classe.

**Ce que la tranche ouvre et qui, lui, se VERRA** : `Cleave` (ogn-004-298) est la première carte
exécutable du corpus à porter `[Action]` seul, donc la première qu'un **Showdown** puisse offrir
(347.1). Un joueur qui tient un Showdown y voyait toujours « Passer le Focus » et rien d'autre ; il
peut désormais y jouer une carte, par le glissé de la 5.2 et sans une ligne de JS de plus — l'offre
vient du serveur, et l'écran ne fait que la dessiner (`.agent/mesures.md#une-action-enfin`).

**Ce que la tranche N'A PAS pu rendre, et c'est nommé** : aucune carte du corpus ne compile une
instruction de défausse (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#7b-sans-carte`), donc **aucun scénario task-22 ni aucun
parcours Playwright** ne peut atteindre cet écran. Le geste est écrit, éprouvé en unitaire
(`tests/js/unit/session-discard.test.js`) et son attente l'est de bout en bout sur le chemin HTTP
depuis un plateau monté à la main — mais personne ne l'a encore vu dans un navigateur. Ce qui le
débloquerait est une carte, pas une ligne de code.

**LA CARTE EST ARRIVÉE LE 2026-08-25** (task-23, tranche 1) : `Chemtech Enforcer` (ogn-003-298)
porte `[Assault 2]` **et** « *when you play me, discard 1* », et c'est le mot-clef qui la refusait —
le résolveur de couches l'applique désormais (807). Les deux pièces manquantes sont livrées :
le plateau pré-monté `defausse-attendue` (graine 2, **15 pas**, la carte posée au premier tour) et
`tests/js/e2e/session-discard.spec.js`, **quatre** tests. **Le glissé main → Trash a été vu dans un
navigateur**, ainsi que le chemin sans souris.

Trois choses que ce premier passage a apprises :

- **le scénario affirme le MASQUAGE**, et c'est ce qu'un parcours ne pouvait pas faire seul : un
  second checkpoint (`defausse-attendue-adverse`) lit la projection du siège **1** et vérifie que
  `awaiting.detail` y est **absent** pendant que `kind`, `seat` et `rule` y sont servis. Le ⚖️ n°1 de
  la 7b est donc constaté par la **production** de `make db-e2e`, une fois pour tous les parcours ;
- **la case Trash porte bien deux gestes, et le tiroir cède** — la discipline « la question ouverte
  gagne le nœud » vérifiée à l'écran plutôt qu'en lecture ;
- **deux défauts de MOTEUR tombaient dès qu'un client bouclait sur `POST /advance`** pendant la
  question, et aucun n'était atteignable depuis un plateau monté à la main. Ils sont nommés dans
  `docs/tasks/task-23-layers-resolver-la-might-derivee.md#7b-atteint` : la Chain repartait résoudre l'item suspendu (339.1 ne regardait
  pas la suspension), et le **Smart Pass** prenait la résolution suspendue pour une fenêtre de la
  359.3.c.

### `projection.battlefields` — déménagé de `.agent/routing.md`

**ET UN CHAMP DE ZONE DEPUIS LE 2026-08-25 — `projection.battlefields`** (task-23, tranche 0,
⚖️ n°3 tranché par Raulnet). C'est la dette que `.agent/moteur.md` nommait depuis le 2026-08-16 :
la projection ne décrivait **pas les battlefields du tout**, donc le plateau lisait le snapshot
**brut** pour dessiner les unités présentes, faute d'autre source. Elle est payée, et c'était la
**dernière** lecture de `state` du navigateur.

Sa charge utile est une liste ordonnée de `{index, card, controller, contestedBy, units}`, et la
garnison est une liste de cartes **décrites** portant chacune `controller`, `exhausted`, `damage`,
`might` et — depuis la tranche 3 — `buffed`. Six choses, et un test tient chacune :

- **la carte du lieu et ses unités sont décrites par le MÊME décrivant** que `chain.items[].card` —
  nom, illustration, coût viennent du corpus, que le navigateur n'a pas. Un `index` est **servi** et
  non compté par l'écran : c'est le rang que `PlayLocation` écrit (`battlefield:2`) ;
- **`might` est la Might COURANTE** (142.4.b, 473-480), servie par le `LayersResolver` et **jamais
  recalculée par l'écran**. Elle vaut l'imprimée tant que la couche 0 est la seule écrite, et c'est
  exactement ce que la tranche 0 veut prouver ; le jour où un `[Assault 2]` s'applique, l'écran
  affiche la valeur **que le Cleanup compare aux dégâts** et pas une valeur relue du corpus ;
- **`damage` et `might` valent `null` sur la carte du LIEU** — la 142.4.b ne parle que des Units et
  la 143.1 ne marque de dégâts que sur elles. `damage: 0` sur un lieu affirmerait qu'il peut être
  blessé ; sur une unité, en revanche, `0` est un **fait** et jamais une absence de réponse ;
- **`contestedBy` est l'index du siège et pas un booléen** : la 464.2.c.1 en fait l'**Attacker**
  d'un Combat, donc c'est le nom qui compte. `controller` vaut `null` quand personne ne contrôle,
  ce que la 190.2.b appelle un état légal ;
- **il est servi IDENTIQUE aux deux sièges**, comme `chain` : 107.1.d met les Battlefields sur le
  Board, zone publique, et la 141.1.a.1 y met les unités des deux joueurs au même endroit. Il n'y a
  pas de branche par siège à oublier parce qu'il n'y a rien à masquer — l'exact contraire du
  `detail` de la 422.1.a, qui se tait devant un siège parce que ses candidates sont une main ;
- **`buffed` est servi À CÔTÉ de `might` et ne la répète pas** (426, 703, 704, task-23 tranche 3).
  Un compteur vaut déjà +1 dans la `might` — le résolveur l'y applique — donc le champ ne sert pas à
  recomposer un total : il dit qu'un **objet** est posé sur cette unité (704), ce qu'aucun nombre ne
  dit. Deux unités à Might 4 dont l'une est buffée ne sont pas dans le même état, et c'est cet état
  que la 702.2.b (dépenser), la 705 (quitter le jeu) et tout déclenchement sur `unit_buffed`
  manipulent. Un **booléen**, parce que la 702.3 borne le compte à un ; public comme le reste du
  champ, un compteur étant posé sur le Board (107.1.d) ;
- **`empowered` est servi à côté de `buffed` et ne dit PAS la même chose** (441.1.a, 441.2,
  task-41). Un compteur est un objet posé sur l'unité **et** un +1 dans la `might` ; le statut
  Empowered n'est ni l'un ni l'autre — il ne pèse sur **aucun** nombre de ce payload, et c'est
  exactement pour ça qu'il doit être servi : rien d'autre ne le dirait. Ce qu'il change est ce
  qu'une carte **fait** (828.1.b.1, « *While I have the Empowered status, this card gains …* »),
  donc deux unités identiques sur toutes les colonnes ne jouent pas pareil.

  Un **booléen**, et ici la règle écrit le type elle-même (441.1.a, « *binary state* ») là où celui
  du Buff se déduisait d'une borne. **La clef est TOUJOURS présente**, `false` compris : la 441.1.a
  ne connaît que deux états, donc « il ne l'est pas » et « la question ne se pose pas » sont la même
  chose. Public comme le reste du champ — la 441.2 borne l'état aux objets « *on the board* »
  (107.1.d).

  **Il est servi à la BASE aussi** (`seats[i].permanents`), et la 827.1.a dit pourquoi : `[Empower]`
  est « *normally present on permanents and legends* », c'est-à-dire là où ils sont posés. Le servir
  au seul Battlefield ferait un écran muet sur le cas le plus fréquent — le défaut exact que la
  Might de la Base a coûté une fois (`.agent/mesures.md#might-a-la-base`).

  **⚠️ Et `buffed`, LUI, n'est toujours pas servi à la Base** — un défaut antérieur, trouvé en
  écrivant la ligne ci-dessus, nommé dans `RiftboundBaseView` `#le-buff-manque-ici` et **non
  corrigé** : il est inatteignable (aucune carte du corpus ne compile un `buff`), et le corriger
  déplacerait un payload pour une raison sans rapport.
