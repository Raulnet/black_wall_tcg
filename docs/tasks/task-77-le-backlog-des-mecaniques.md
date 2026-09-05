# Task 77 — le BACKLOG des mécaniques : une commande qui dit ce que chaque chantier débloque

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
