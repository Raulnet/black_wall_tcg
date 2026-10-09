# Task 77 — le BACKLOG des mécaniques : une commande qui dit ce que chaque chantier débloque

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05 (demande Raulnet : « *une cmd console symfony pour lancer ce calcul et
générer le reporting pour riftbound et ensuite plus tard les autres jeux* »), HORS plan 8 —
de l'OUTILLAGE, pas une règle du jeu. Affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **Trois ⚖️, tous avec recommandation et tous
tranchables sans Raulnet parce qu'aucun ne touche une règle.** Zéro JS/CSS, zéro schéma.

## Le fait

Trois listes fermées et mesurées disent **ce que le moteur ne sait pas faire**, et aucune ne dit
**ce qu'un chantier débloquerait** :

| liste | où | ce qu'elle compte | sa limite |
|---|---|---|---|
| le vocabulaire des effets | `EffectDictionary.json` (41 ids), `riftbound:effects:coverage` § « effet par effet » | exécutable / écrit-inatteignable / sans handler | ne dit pas combien de cartes attendent chaque handler |
| les refus par famille | `riftbound:effects:coverage` (10 familles, détail au nom du champ) — 913 cartes | **le PREMIER refus de chaque carte** | une carte à trois obstacles n'est comptée que sur le premier ; écrire une mécanique fait entrer moins de cartes que son compte, et le reste **tombe sur la colonne suivante** (mesuré à chaque task : `#grain-action`, task-70 `#mesures`) |
| les événements sans émetteur | `UnemittedEvent` (5 événements, 20 cartes) | ce que le corpus écoute et que rien ne crie | idem |

La question posée est : « **si j'écris X, combien de cartes deviennent jouables, et lesquelles ?** ».
Personne n'y répond aujourd'hui autrement que par une **sonde jetable** — un compilateur patché à la
main, une couverture relue, la sonde retirée (task-42 T3, `docs/tasks/task-42-*.md`). C'est
exact et ça ne se rejoue pas.

## La mesure qu'on SAIT prendre, et celle qu'on ne sait pas

Le compilateur refuse par **exception** — `EffectNotCompilable`, **156 sites** dans sept fichiers
(`RiftboundEffectCompiler.php` 148, `CostModifierShape` 23, `ContinuousGrantShape` 16,
`XpConditionShape` 10, `PassiveAbility` 8…) — et **s'arrête au premier**. Deux grains existent
déjà, et le second est celui qui manquait :

- `compile(cardId)` — la CARTE : le premier refus de la première capacité refusée (ce que la
  couverture publie) ;
- `compileAbility(cardId, index, section)` — la CAPACITÉ : le premier refus **de chaque
  capacité**, séparément, Rules Text et Effect Text (`AbilitySection`).

Au grain de la capacité, une carte à trois capacités rend **trois motifs** au lieu d'un. Ce que ça
permet de dire, et ce que ça ne permet pas :

| question | réponse au grain capacité | vérité |
|---|---|---|
| « X est le SEUL obstacle de cette carte » | toutes ses capacités refusées le sont sur X | un **PLAFOND** : une capacité peut cacher un second refus derrière le premier — la carte entre **au mieux** |
| « X est UN des obstacles de cette carte » | au moins une capacité refusée sur X, d'autres ailleurs | exact — X ne suffit pas |
| « combien X débloque » | le compte des « seul obstacle » | **un plafond, jamais une promesse** — comme `riftbound:mulligan:oracle`, qui le dit à chaque run |

**Un compilateur qui continuerait après un refus** (collecter tous les motifs d'une capacité)
donnerait la réponse exacte, et c'est refusé d'avance (⚖️ n°1) : 156 sites à réécrire pour qu'un
chemin qui vient de dire « je ne sais pas lire ce nœud » **continue** avec ce nœud — il faudrait
inventer un nœud vide à sa place, c'est-à-dire compiler quelque chose que la carte ne dit pas.
Le plafond au grain capacité est ce que le code sait dire sans mentir.

## Mesure d'entrée (à rejouer)

Coverage **42 / 225 / 913**, inert 1 (main `50252c0f`) ; le nombre de capacités du corpus par
section (`abilities[]` + `effectTextAbilities[]` sur 1 180 artefacts) ; le temps d'un passage de
`riftbound:effects:coverage` (le backlog compile **chaque capacité** de chaque carte, donc plus :
publier les deux temps).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Command/RiftboundReportEffectCoverageCommand.php` (450 l.) — `:141`
  `measure(array $cards)` : **l'énumération du corpus et le classement par famille**, privés à la
  commande ; `:247` `effectStatuses()` (le tableau « effet par effet ») ; `:271`
  `dictionaryIds()` ; `:291` `corpus()` ; `:435` `journal()` — écrit `var/effects-coverage-run.json`
  que la console d'accueil lit (`EffectsCoverageRefusals.php:20` : « *Rien n'est calculé ici* ») ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundEffectCompiler.php:420` `compile()`, `:588`
  `compileAbility(cardId, abilityIndex, section, choices)` ; `EffectCompilation` (`refused()` /
  `executable()`) ; `EffectCompilationRefusal` (`:33-216`, 12 familles) ; `EffectNotCompilable`
  (`refusal`, `detail`) ;
- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php` — la table fermée des événements sans
  émetteur, avec producteur et règle ;
- `src/Plugin/Riftbound/Resources/Knowledge/EffectDictionary.json` — 41 effets ;
- `src/Command/GenerateCorpusBaselineCommand.php`, `ReadCorpusPositionCommand.php`
  (`app:deck:baseline`, `app:deck:position`) — **les commandes GÉNÉRIQUES du dépôt** : `--game=`,
  aucun jeu nommé, le plugin résolu par le slug ; `src/Core/Contract/DeckChainsInterface.php` +
  `DeckChainsService` — le contrat taggé qui rend `UNSUPPORTED_GAME` plutôt qu'une liste vide ;
  `PipelineHealthInterface` / `PipelineBreakdownInterface` — deux contrats de RAPPORT au Core ;
- `Makefile:347` `effects-coverage` ; `:426` `ast-gaps` (un rapport écrit dans `var/`) ;
- `docs/CARDAST.md` — « *ce que chaque rapport peut et ne peut pas voir* », la discipline à
  laquelle ce rapport s'ajoute.

## Spécification — trois tranches, un commit chacune

### T1 — l'énumération partagée, et le grain capacité

1. **⚖️ n°1 — le GRAIN : la capacité, premier refus par capacité (option A, recommandée)**, contre
   un mode « collecter tout » du compilateur (option B, refusée ci-dessus). Le rapport dit sur
   **chaque** ligne que « seul obstacle » est un plafond.
2. **Extraire l'énumération de `RiftboundReportEffectCoverageCommand::measure()`** dans un service
   (`RiftboundEffectsCoverageMeasure` ou le nom que le code suggère) que **les deux** commandes
   appellent — `#jamais-deux-listes` : le backlog et la couverture doivent compter les mêmes cartes,
   les mêmes familles, le même « inert ». **La sortie de `riftbound:effects:coverage` ne bouge pas
   d'un caractère** (un test la tient : le tableau et le journal sont identiques avant/après).
3. Le service gagne le grain capacité : pour chaque carte, pour chaque capacité (`abilities[]` et
   `effectTextAbilities[]`, `AbilitySection`), `compileAbility()` → `{section, index, refusal,
   detail}` ou `executable`. Les mots-clefs synthétisés (`compileKeywordAbility`, `[Vision]`…) sont
   des capacités aussi — les compter là où le compilateur les range, pas les inventer.

### T2 — le contrat au Core, la commande générique, le rapport

4. **⚖️ n°2 — tranché par la structure** (`.agent/plugin.md` : « *ne pas modifier `Core/` pour
   ajouter un jeu* ») : `src/Core/Contract/MechanicsBacklogInterface` (taggé, `supports(Game)` ou
   le slug — la forme de `DeckChainsInterface`), un service Core qui résout le plugin, et
   `src/Command/GenerateMechanicsBacklogCommand.php` — **`app:mechanics:backlog --game=riftbound`**,
   aucun jeu nommé dans `src/Command/` ni dans `src/Core/`. Un jeu sans implémentation
   (`magic`, `cyberpunk_tcg`) répond **« ce jeu n'a pas de backlog de mécaniques »** et un code de
   sortie non nul — jamais un rapport vide, « *ce jeu ne dérive rien* » et « *ce jeu n'a rien à
   dériver* » sont deux réponses opposées.
5. **Le payload du contrat est GÉNÉRIQUE** : une liste de `{mechanic: string, family: string,
   detail: string, rule: ?string, cards: {first: int, soleObstacle: int, shared: int},
   soleObstacleCards: list<{id, name}>, sharedCards: list<{id, name}>}` — des identifiants opaques
   côté Core, comme `session_decisions.kind`. Riftbound y range : les **familles × détails** de
   `EffectCompilationRefusal`, les **effets sans handler** du dictionnaire (avec le nombre de nœuds
   au corpus, lu sur les artefacts), et les **événements sans émetteur** (`UnemittedEvent`, ses
   écoutantes) — trois sources, **un** tableau.
6. **⚖️ n°3 — OÙ le rapport vit : `var/`, régénéré (option A, recommandée)**, comme
   `var/cardast-gaps.md` — c'est une **mesure**, et une mesure suivie dans git serait un chiffre
   qui bouge à chaque task sans qu'un test le lise ; **option B** : tracké sous `docs/` — refusée,
   la doctrine du dépôt range les mesures dans les dossiers de task et les index générés. Deux
   sorties : `var/mechanics-backlog-{slug}.md` (le rapport, **ordonné par `soleObstacle`
   décroissant puis `first`**, une section par source, chaque ligne avec ses cartes) et
   `var/mechanics-backlog-{slug}-run.json` (le journal, même contrat que
   `var/effects-coverage-run.json` : des comptes, jamais recalculés par un écran). `--output=` reste
   au choix de l'appelant, `--format=table|json|markdown` comme la couverture. `make
   mechanics-backlog GAME=riftbound`.
7. **Ce que le rapport DIT en tête, mot pour mot ou presque** : « *`soleObstacle` est un PLAFOND :
   une capacité peut cacher un second refus derrière le premier. Ce rapport ordonne des
   chantiers, il ne promet aucun compte.* » — et la ligne « *première refusée* » reste la seule
   comparable à la couverture.

### T3 — la première mesure, publiée

8. Le passage sur `main` : les **quinze premières lignes** du backlog (mécanique, `first`,
   `soleObstacle`, `shared`) recopiées dans ce dossier § `## Mesures`, avec les deux temps de
   passage. **Confronter** trois lignes à ce que des tasks ont réellement livré — `stun` (task-70 :
   11 → entrées + suivants), `counter` (72 : 7 → 2 + 5), `restrictions` de la 71 — : si le plafond
   d'aujourd'hui est **inférieur** à ce qu'une task a fait entrer hier, le rapport se trompe et il
   faut dire où ; s'il est supérieur, c'est le plafond qui fait son travail.
9. Documentation : `CLAUDE.md` racine (§ Commands, à côté de `effects-coverage` — **sans citer un
   numéro de règle**) ; `docs/CARDAST.md` (le rapport de plus, ce qu'il voit et ne voit pas) ;
   `.agent/plugin.md` (un contrat de plus dans la liste de ce qu'un plugin PEUT implémenter — pas
   « doit ») ; `.agent/architecture.md` si le Core gagne un dossier ; ce dossier ;
   `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

`riftbound:effects-coverage` **identique** avant/après (tableau et journal) ; le backlog sur
`main` ; `make test` (tests : le contrat sur un jeu sans implémentation, l'ordre du rapport, le
plafond ≥ le premier refus sur chaque ligne, l'extraction sans changement de sortie) ;
`test-suites-check` (un fichier de test dans exactement une suite — `cardast` pour la commande) ;
`stan` ; `cs` ; `rules-check`.

## Hors périmètre — nommé

- **un mode « collecter tout » du compilateur** (⚖️ n°1, B) ;
- **la console d'accueil** : elle lit `var/effects-coverage-run.json` ; qu'elle lise aussi ce
  journal est une remontée d'écran, pas cette task ;
- **Magic et Cyberpunk** : ils n'ont ni artefacts ni compilateur ; le contrat existe pour eux, pas
  l'implémentation — « Règlement seul » est un statut réel ;
- ordonner par autre chose que le compte (une priorité serait une opinion).

---

## Mesures

Prises sur la branche de la task (`dff5becd`), corpus de 1 180 artefacts régénérés, base de
développement montée par `make db`. Toutes se rejouent :

```bash
php bin/console riftbound:effects:coverage        # inchangée, avant comme après
php bin/console app:mechanics:backlog --game=riftbound
```

### La couverture n'a pas bougé, et c'est mesuré plutôt que promis

L'extraction de `measure()` dans `RiftboundEffectsCoverageMeasure` devait laisser la sortie de
`riftbound:effects:coverage` **identique au caractère près**. Elle l'est :

| Ce qui est comparé | Verdict |
|---|---|
| le tableau rendu au terminal | `diff` **vide** |
| `var/effects-coverage-run.json` | **identique**, à `measuredAt` près |
| les totaux | **42 jouables avec effet / 225 exécutables sans effet / 913 refusées**, inert **1** |

<a id="deux-temps"></a>
### Les deux temps de passage

Les deux commandes balaient les mêmes 1 180 artefacts ; le backlog les recompile **capacité par
capacité** en plus, soit 1 899 compilations de plus.

| Passage | 1er passage (cache froid) | Régime établi (3 passages) |
|---|---|---|
| `riftbound:effects:coverage` | 1,13 s | **0,33 s** |
| `app:mechanics:backlog --game=riftbound` | 0,51 s | **0,51 s** |

**Le grain capacité coûte ~1,5×**, et pas davantage : la lecture d'artefact est mutualisée, donc
ce qui s'ajoute est du travail de compilation et non des ouvertures de fichier. Publier le premier
passage à côté du régime établi évite la lecture fausse que la seule mesure à froid donnait — elle
faisait paraître le backlog **plus rapide** que la couverture.

### Le corpus au grain de la capacité

| Ce qui est compté | Valeur |
|---|---|
| capacités du Rules Text (`abilities`) | **1 869** sur 1 151 cartes |
| capacités de l'Effect Text (`effectTextAbilities`, 136) | **30** sur 30 cartes |
| **total** | **1 899** |
| dont ni `triggered` ni `activated` | **1 074** |

**Ce dernier nombre est ce qui a décidé de l'implémentation.** `compileAbility()` — la méthode de
résolution — ne connaît que les deux genres qui posent un item et refuse tout le reste sous
`unsupported_ability` : l'employer ici aurait compté refusées 1 074 capacités que `compile()`
accepte, mettant presque toute carte du corpus sous ce motif et ramenant `soleObstacle` à zéro
partout. Le grain capacité passe donc par `inspectAbility()` `#inspecter`, qui appelle
l'aiguillage **de la carte**.

<a id="la-partition"></a>
### Les 913 refusées se partitionnent SANS RESTE

| Ce qui est compté | Valeur |
|---|---|
| lignes du backlog | **302** |
| cartes dont une mécanique est le **seul** obstacle | **780** |
| cartes bloquées par **plusieurs** mécaniques | **133** |
| **somme** | **913** — le compte de refusées de la couverture |

Trois propriétés vérifiées sur le corpus, et chacune dit quelque chose :

- **les deux ensembles sont disjoints** (intersection vide) ;
- **aucune carte n'est « seul obstacle » de deux mécaniques à la fois** — c'est une conséquence de
  la définition, mesurée plutôt que crue ;
- **`#cartes-sans-verdict` a ZÉRO occupant aujourd'hui** : 780 + 133 = 913 veut dire que chaque
  carte refusée a au moins une capacité refusée. Aucune ne tombe sur un `no_artifact` ni sur un
  `malformed`. La branche reste écrite — un artefact manquant est un défaut de données, pas un
  chantier, et le jour où il y en aura un il ne doit pas gonfler un plafond.

<a id="quinze"></a>
### Les quinze premières lignes

Ordonnées par plafond décroissant puis premier refus. **`seul obstacle` est un PLAFOND** — la
carte entre *au mieux*, une capacité pouvant cacher un second refus derrière le premier.

| # | mécanique | famille | première | seul obstacle | partagé |
|---|---|---|---|---|---|
| 1 | `unsupported_trigger:filters` | `unsupported_trigger` | 33 | **31** | 2 |
| 2 | `unsupported_ability:replacement` | `unsupported_ability` | 31 | **22** | 12 |
| 3 | `trigger_subject_unknown:unrecorded/any` | `trigger_subject_unknown` | 25 | **21** | 4 |
| 4 | `unsupported_trigger:role:none` | `unsupported_trigger` | 20 | **20** | 2 |
| 5 | `unsupported_ability:static:operation:restrict_permission` | `unsupported_ability` | 20 | **15** | 10 |
| 6 | `unsupported_node:cost_gated` | `unsupported_node` | 15 | **15** | 0 |
| 7 | `unsupported_node:repeat` | `unsupported_node` | 14 | **14** | 0 |
| 8 | `unsupported_node:delayed` | `unsupported_node` | 12 | **12** | 2 |
| 9 | `unsupported_node:conditional:comparison` | `unsupported_node` | 11 | **11** | 2 |
| 10 | `unemitted_event:chosen` | `unemitted_event` | 10 | **10** | 0 |
| 11 | `unsupported_node:modifier:limited` | `unsupported_node` | 10 | **10** | 0 |
| 12 | `unsupported_node:conditional:existence:count` | `unsupported_node` | 10 | **10** | 0 |
| 13 | `event:chosen` | `unemitted_event_producer` | 10 | **10** | 0 |
| 14 | `unsupported_ability:static:operation:grant_permission` | `unsupported_ability` | 11 | **9** | 5 |
| 15 | `unsupported_keyword:grant_keyword:deflect` | `unsupported_keyword` | 10 | **9** | 5 |

**Les lignes 10 et 13 sont la MÊME population lue deux fois**, et c'est voulu : la source « refus »
range `chosen` sous le motif du compilateur, la source « événements » sous la table fermée avec sa
règle (355.8). Un lecteur qui sommerait les trois sources compterait ces dix cartes deux fois — le
rapport écrit les trois **en sections séparées** pour cette raison.

<a id="lecart-au-cadrage"></a>
### ÉCART AU CADRAGE — l'inégalité va dans l'autre sens

Les mesures de fin annonçaient « *le plafond ≥ le premier refus sur chaque ligne* ». **C'est
l'inverse qui est vrai**, sur les 302 lignes sans exception : `soleObstacle ≤ first`.

La démonstration tient en une phrase. `compile()` lève à la **première** capacité refusée, donc le
refus au grain carte EST celui de cette capacité ; une carte dont *toutes* les capacités refusées
portent un couple donné a donc ce couple pour premier refus. Les cartes « seul obstacle » sont un
**sous-ensemble** de celles comptées en « première » — `first` est ce que la couverture publie, et
`soleObstacle` en retire celles qui buttent aussi ailleurs. C'est ce sens-là qu'un test tient, sur
les 4 242 assertions du corpus réel (`RiftboundMechanicsBacklogTest` `#le-sens-de-linegalite`).

**Le plafond reste un plafond**, et le cadrage ne se trompait que sur la direction de la
comparaison : ce que `soleObstacle` majore n'est pas `first`, c'est **ce qu'un chantier ferait
entrer**.

<a id="la-confrontation"></a>
### La confrontation — les trois dernières tasks retrouvées dans le rapport

Le cadrage demandait de confronter trois lignes à ce que des tasks ont réellement livré. Chacune
avait publié une **somme close** : ce qui est entré, et ce qui est retombé sur la colonne suivante.
Le rapport d'aujourd'hui doit retrouver ce reste, carte par carte.

| Task | Ce que la task a publié | Ce que le backlog retrouve |
|---|---|---|
| **71** — les restrictions | `unsupported_trigger_restriction` = **19** : `event_qualifier` 8, `origin` 7, `ordinal` 2, `designation` 2 | **19**, aux quatre mêmes lignes et aux quatre mêmes comptes — `8 / 7 / 2 / 2` |
| **70** — `stun` (423) | 11 = 7 entrées + **4 retombées** : `Facebreaker`, `Heroic Charge`, `Zenith Blade`, `Back Off` | **4 / 4**, chacune à sa colonne suivante |
| **72** — `counter` (425) | 11 = 2 entrées + **9 retombées** | **9 / 9**, chacune à sa colonne suivante |

Le détail des treize retombées, parce que c'est lui qui répond à la question posée :

| Carte | Où le backlog la range aujourd'hui | Colonne |
|---|---|---|
| `Facebreaker`, `Heroic Charge` | `targeting_effect:stun:zone:battlefield` | seul obstacle |
| `Zenith Blade` | `unsupported_node:optional:sequence` | seul obstacle |
| `Back Off` | `unsupported_node:conditional:named:was_played_from_hand` | seul obstacle |
| `Not So Fast`, `Repulse` | `targeting_effect:counter:filter:includesAbilities` | seul obstacle |
| `Defy` | `targeting_effect:counter:filter:statComparisons` | seul obstacle |
| `Riposte` | `targeting_effect:counter:reference` | seul obstacle |
| `Rebuttal` | `targeting_effect:choose:unrecorded_restriction` | seul obstacle |
| `Flurry of Feathers` | `unsupported_node:choice:mode:1:unsupported_node:repeat` | seul obstacle |
| `Lilting Lullaby` | `unsupported_node:modifier:operation:restrict_permission` | seul obstacle |
| `Crumbling Sands` | `unsupported_node:conditional:event_occurred:card_played` | seul obstacle |
| `Hard Bargain` | `unsupported_ability:additional_cost:repeat` **et** `unsupported_node:unless` | **partagé** |

**Aucun plafond d'aujourd'hui n'est inférieur à ce qu'une task a fait entrer hier** : les trois
mécaniques fermées ont quitté le rapport, et leur reste s'y retrouve **en entier**, à l'unité près.

**`Hard Bargain` est le seul cas `partagé` des treize, et c'est la démonstration du champ** : deux
mécaniques la bloquent, donc écrire l'une des deux ne la fera pas entrer — ce que la colonne
`première` seule ne pouvait pas dire.

<a id="ce-que-la-confrontation-a-appris"></a>
### Ce que la confrontation a appris, et qui n'était pas prévu

**Un chantier ne se suit PAS en grepant le nom de sa mécanique.** Sur les treize retombées, quatre
seulement portent encore `stun` ou `counter` dans leur identifiant ; les neuf autres sont rangées
sous un nom qui ne dit rien du chantier qui les a laissées là. Chercher `counter` dans le rapport
en aurait trouvé **4 sur 9**.

C'est exactement le phénomène que le backlog existe pour rendre visible — « *le reste tombe sur la
colonne suivante* » — et c'est aussi sa limite d'usage : le rapport se lit **par ligne**, jamais par
recherche de nom. Une task qui veut savoir ce qu'elle a déplacé compare deux passages du rapport,
elle ne grep pas le sien.

## Journal des .agent

- `CLAUDE.md` racine, § Commands — la commande à côté d'`effects-coverage`, **sans citer un numéro
  de règle** (c'est la règle que ce fichier s'impose) ;
- `docs/CARDAST.md` `#le-quatrieme-rapport` — le rapport de plus, ce qu'il voit, ce qu'il ne voit
  pas, et pourquoi il ne remplace pas les trois autres ;
- `.agent/plugin.md` — un contrat de plus dans la liste de ce qu'un plugin **peut** implémenter
  (pas « doit ») ;
- `.agent/architecture.md` — `src/Core/Mechanics/`, le dossier que le Core gagne.

### Depuis `CLAUDE.md` § Commands (task-152, 2026-09-24)

```bash
# Et le MÊME corpus au grain de la CAPACITÉ : ce que le moteur ne sait pas faire, ordonné par ce
# que chaque chantier débloquerait — voir docs/tasks/task-77-le-backlog-des-mecaniques.md
# La couverture compte le PREMIER refus de chaque carte, donc une carte à trois obstacles n'y
# figure que sous le premier : écrire une mécanique fait entrer moins de cartes que son compte, et
# le reste tombe sur la colonne suivante. Cette commande compte un verdict par CAPACITÉ, ce qui
# permet de dire « cette mécanique est le seul obstacle de ces N cartes ».
# ⚠️ CE NOMBRE EST UN PLAFOND, et le rapport le dit à chaque passage : un compilateur s'arrête au
# premier refus de chaque capacité, donc une seconde forme peut attendre derrière la première. Il
# ORDONNE des chantiers, il ne promet aucun compte — la stance de `mulligan:oracle`. Seule la
# colonne « première » est comparable ligne à ligne avec `effects-coverage`, les deux traversant
# le même service d'énumération.
# Générique comme `app:deck:baseline` : aucun jeu n'est nommé dans la commande, et un jeu sans
# implémentation sort en code NON NUL avec son message plutôt qu'avec un rapport vide — « ce jeu
# ne dérive rien » et « ce jeu n'a rien à dériver » sont deux réponses opposées.
# Trois sources en un tableau, qui se RECOUVRENT volontairement (trois lectures d'un même corpus,
# jamais trois populations à sommer) : les familles x détails de refus, les effets du dictionnaire
# sans handler avec leurs nœuds au corpus, et les événements sans émetteur avec leur règle.
# Il écrit toujours `var/mechanics-backlog-{slug}.md` (le rapport, cartes comprises) et
# `var/mechanics-backlog-{slug}-run.json` (des comptes seuls, le contrat de
# `var/effects-coverage-run.json`). Régénérés, jamais suivis : c'est une mesure.
```
