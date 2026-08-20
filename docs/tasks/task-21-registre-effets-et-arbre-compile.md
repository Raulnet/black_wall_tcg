# Task 21 — Le registre d'effets et l'arbre compilé

**En file (cadrée le 2026-08-18, plan Claude/Raulnet ; relue le 2026-08-19 — ⚖️ 1 et 2
tranchés, critère de la tranche 2 précisé).** Pur moteur, aucun pixel, aucune grammaire.
Prolonge la décision d'architecture de la task-04 (« le CardAst est la source unique, le
PHP est le dictionnaire d'exécution — un handler par `effectId`, jamais un par carte »)
en donnant au dictionnaire la **forme** qui lui permet de grandir.

> **Note d'exécution** : la task touche `src/`, donc elle se mène en **worktree** — le
> serveur de dev exécute l'arbre principal, et une tranche à moitié écrite ne doit jamais
> être ce qu'il sert.

## Le fait

Le dictionnaire compte **41 effets** (`EffectDictionary.json` v1.10) et le moteur en exécute
**7**. Mesuré au 2026-08-18 (`riftbound:effects:coverage`, à re-mesurer en tranche 0) :
12 cartes compilent un effet, 61 sont exécutables sans rien exécuter, 1 107 refusées,
26 déclencheurs neutralisés. **Ces chiffres sont datés** : la task-20 (Effect Text,
schéma 2.151) a bougé les artefacts depuis — la baseline qui fait foi est celle que la
tranche 0 re-mesure, jamais celle-ci. Pour fermer l'écart, trois murs — tous de forme, aucun de
fond :

1. **Ajouter un effet touche quatre endroits et plus** : un `case` d'`ExecutableEffect`
   avec ses quatre matrices (`rule()`, `needsTarget()`, `takesAmount()`, `needsAmount()`),
   un bras du `match` d'`EffectExecutor` plus sa méthode privée, la logique d'`amount()`
   et, souvent, `UNREPRESENTED_FIELDS` dans `RiftboundEffectCompiler` (1 256 lignes qui
   grossissent à chaque tranche). À 41 effets, ce sont deux monolithes.
2. **`EffectStep` ne porte qu'`amount` et une cible.** C'était la bonne discipline de la
   tranche (`#pauvre` — le garde-fou « channel exhausted ») ; comme structure d'accueil
   des 34 effets restants (`move` veut `toZone`, `add_resource` veut `resource`,
   `create_object` veut `token`…), elle force soit un sac de champs nullable, soit un
   refus éternel.
3. **`CompiledEffect` est plat, l'AST est un arbre.** `conditional`, `optional`,
   `for_each`, `choose`… sont refusés en bloc (`UnsupportedNode`, le motif le plus fourni
   du corpus). Son docblock l'annonce lui-même : « le jour où ils entrent, ils entrent
   comme structure ici — pas comme un champ `condition` sur `EffectStep` ». Ce jour est
   cette task.

## Références

- Règles : 340.1 / 359.3.d (l'ordre du texte), 359.3.e.2/.5/.6 (ignorer, jamais refuser à
  la résolution), 355.5 / 355.8 / 355.15 (cibles figées, clefées par rang), §52 /
  RFT-GAME-012 (atomicité). Vérifier chaque numéro par `grep -nE "^NNN\."` sur
  `document/RiftboundCoreRules_en_EN.md`, jamais de mémoire.
- Décision d'architecture n°1 de l'index (`docs/tasks/README.md`, tranchée par Raulnet le
  2026-08-12) : CardAst source unique, dictionnaire de handlers PHP par `effectId`, Lua
  restant le mécanisme d'extension futur. Cette task n'y touche pas — elle l'outille.
- Vocabulaires : `Resources/Knowledge/EffectDictionary.json` (41 entrées, `targeting.required`
  et `parameters` par effet), `Resources/Schema/CardAst.schema.json` (forme du nœud `action`).
- Cartes témoins : `ogn-248-298` (six « Deal 1 to a unit » — la raison du clefage par
  rang), `Progress Day` (« Draw 4 » — le sort témoin depuis la task-03).

## Le principe qui découpe la task

Les deux vocabulaires de l'AST ne grandissent pas à la même vitesse, et c'est ce qui
choisit l'outillage de chacun :

| Vocabulaire | Taille | Croissance | Mécanisme |
|---|---|---|---|
| Effets (`effectId`) | 41, dont 7 faits | un par tranche, longtemps | **registre de services taggés** — un fichier par effet, découvert par tag DI |
| Structure (`kind`) | ~8, grammaire fermée | quasi nulle | **hiérarchie scellée + `match` exhaustif** — PHPStan garde la porte |

Un registre pour ce qui grandit, un `match` pour ce qui est clos. Les deux dans un
registre serait de la généralité gratuite ; les deux dans un `match` est le mur 1.

## Existant

| Quoi | Verdict |
|---|---|
| `EffectCompilation` (3 issues), `EffectCompilationRefusal` (motifs nommés/comptés), `EffectNotCompilable` | **conserver tel quel** — c'est la colonne vertébrale de « tous les effets ne sont pas résolus » |
| `EffectExecutor` — la boucle, l'atomicité, `#ignorees`, `onBoard()` | **conserver la sémantique, refaire la forme** : dispatcher sur registre, corps des 7 effets extraits à l'identique avec leurs docblocks |
| `RiftboundEffectCompiler` — artefact, capacités, triggers, inerties | **conserver** ; seuls `step()`, `amount()`, `requirement()` et `UNREPRESENTED_FIELDS` s'extraient |
| `ExecutableEffect` | **conserver les cases** (clef de registre typée, voir ⚖️ 1) ; **supprimer les quatre matrices** au profit des contrats testés |
| `EffectStep`, `CompiledEffect` | **mettre à jour** : invariants universels seuls sur le pas ; l'effet devient un arbre, l'API `targetRequirements(): array<int, TargetRequirement>` est conservée en dérivé |
| `ExecutableEffectTest` | **généraliser** en `EffectContractTest` (le supprimer, c'est le généraliser — le dire dans le commit) |
| `EffectExecutorTest`, `RiftboundEffectCompilerTest` | **mettre à jour la construction, jamais le sens** d'une assertion |
| `RiftboundPlayCardAction` — `detail.steps` du journal (l.560) | **conserver la FORME** — lecteur trouvé par la tranche 0 (contradiction B) : il écrit du journal persisté, servi par l'accesseur dérivé `steps()` de l'amendement tranche 3 |
| `riftbound:effects:coverage` | **mettre à jour la source** : le registre remplace l'enum comme liste du « fait » ; sortie inchangée |

## Spécification — six tranches verticales

### Tranche 0 — baseline et cartographie (aucun code de production)

Regénérer les artefacts si absents (`riftbound:ast:generate`), sauver la sortie complète
d'`effects:coverage` hors git (c'est l'étalon des tranches 1-3), relever le classement des
détails d'`UnsupportedNode` (décide la tranche 4) et d'`UnsupportedEffect` (décide l'ordre
des tranches 5+). Cartographier au grep : `ExecutableEffect::`, `new EffectStep(`,
`EffectExecutor`, `->steps` — sites de src/ ET tests/. `make test` complet, compte noté.
Si une cartographie contredit cette spec, s'arrêter et le dire.

#### Tranche 0 — livrée (2026-08-20), et la consigne d'arrêt a servi : TROIS contradictions

Mesurée sur `main` (`2372102`), aucun fichier suivi touché. L'étalon vit sous
`var/task-21-baseline/` (gitignoré, 6 fichiers — `effects-coverage.txt` est l'octet
pour octet des tranches 1 et 3).

- **Les artefacts sont bien post-task-20** : 1 180 fichiers, schéma **2.151** sur
  1 180/1 180, régénérés en bloc le 2026-08-17 (mtime — le dossier n'est pas suivi,
  `.gitignore:20`, donc `git log` n'y date rien) ;
- **Les quatre chiffres de tête sont INCHANGÉS** : 12 compilent / 61 exécutables sans
  exécuter / 1 107 refusées (somme des motifs exacte) / 26 déclencheurs neutralisés. La
  prudence de la spec (« chiffres datés ») était juste et sans conséquence sur les
  agrégats : aucune des 40 cartes Equipment de la task-20 ne franchit la compilation ;
- **Les classements, à la maille CARTE (premier refus rencontré, jamais un compte de
  nœuds — la maille à retenir pour tout chiffre de baisse annoncé)** :
  `unsupported_node` 181 cartes — `choose` 39, `modifier` 34, `conditional` 23,
  `cost_gated` 20, `create_token` 14, `optional` 13, puis la traîne ;
  `unsupported_effect` 77 cartes — `return` 17, `move` 11, `buff` 8, `predict` 7,
  `gain_xp` 6, `counter` 5, `stun` 5… Le classement indicatif du ⚖️ 3 (relevé
  2026-08-19 : `choose` ×32, `modifier` ×24) avait donc vieilli — têtes confirmées,
  chiffres et milieu de tableau déplacés. Note pour les tranches 5+ : `return` et
  `move` sont précisément les deux effets que le mur 2 cite (paramètres au-delà
  d'`amount`/cible) — la première tranche 5 portera la structure de payload ;
- **Trois contradictions spec/code, toutes tranchées le jour même** : A → le ⚖️ 1 est
  amendé (sa seconde justification était fausse, il tient sur le test de bijection
  seul) ; C → l'amendement de la tranche 2 (la commande de couverture lit
  `targeting.required` du dictionnaire) ; B → l'amendement de la tranche 3
  (`CompiledEffect::steps` survit en accesseur dérivé, `RiftboundPlayCardAction` entre
  dans la table « Existant »). Rien ne bloque la tranche 1 ;
- **`make test` : 1 530 tests, 34 072 assertions, OK** ; `test-suites-check` OK
  (`engine 750 + cardast 195 + deck 497 + core 88` — la suite `engine` a grossi de
  714 à 750 avec les tranches 5.3/5.4 de la task-19, et `CLAUDE.md` annonçait encore
  1 494, corrigé dans le commit de cette tranche) ;
- **La « liste du fait » de la couverture** (ce que le registre remplacera) :
  `RiftboundReportEffectCoverageCommand::effectStatuses()`, l.227 — boucle sur
  `dictionaryIds()` et interroge `ExecutableEffect::handlerFor()`. Depuis l'amendement
  C, le remplacement ne fournit qu'UNE réponse (« ce handler existe ») : la seconde
  (« cible-t-il ? ») vient du dictionnaire.

### Tranche 1 — le registre d'exécution

`Game/Effect/Handler/` : `EffectHandlerInterface`
(`#[AutoconfigureTag('riftbound.effect_handler')]`, `effect(): ExecutableEffect`,
`execute(Boardgame, int $seatIndex, EffectStep, ?string $chosen): void`), les 7 handlers
aux corps **copiés à l'identique** depuis les méthodes privées actuelles (docblocks et
numéros de règle compris), et `OnBoardTarget` — l'actuel `onBoard()` (359.3.e.2/.5),
partagé par les 5 handlers qui ciblent, écrit une fois.

`EffectExecutor` : `#[AutowireIterator('riftbound.effect_handler')]`, indexation par
`effect()->value` au constructeur. Deux `LogicException` : doublon d'effectId à la
construction ; handler absent au dispatch — inatteignable si le compilateur a fait son
travail, donc bug moteur, jamais refus joueur. La boucle `steps`/`targets` ne change pas
d'une ligne.

**Ferme la tranche** : `make test` complet vert ; couverture identique **octet pour
octet** à la baseline ; `EffectExecutor` sans aucune logique d'effet ;
`EffectHandlerRegistryTest` (chaque case a exactement un handler taggé ; doublon ⇒
`LogicException`).

### Tranche 2 — le registre de compilation, et le contrat testé contre le dictionnaire

`Service/GameSetup/Effect/` : `StepCompilerInterface`
(`#[AutoconfigureTag('riftbound.step_compiler')]`, `effect(): ExecutableEffect`,
`consumedFields(): array` — les clefs du nœud `action` que ce compilateur consomme —,
`compile(array $node): EffectStep` qui `@throws EffectNotCompilable`), les 7 compilateurs,
et `TargetRequirementFactory` — l'actuel `requirement()` + `targetTypes()` +
`targetController()` + `targetIsAtABattlefield()`, extrait **une fois** et consommé par
les 5 compilateurs ciblants. Une implémentation du ciblage, jamais sept.

`RiftboundEffectCompiler::step()` devient : registre (absent ⇒
`UnsupportedEffect($effectId)`) → **garde-fou générique** — tout champ non nul hors
`consumedFields()` ∪ `{kind, _unparsedContext}` ⇒ `UnsupportedField("$effectId.$champ")` ;
`_unparsedContext` non vide ⇒ `UnparsedContext` → délégation. `UNREPRESENTED_FIELDS`
disparaît ; vérifier qu'un test refuse chaque champ qu'elle listait (« channel exhausted »
reste refusé, et un test le dit).

Les matrices de l'enum tombent ; leurs vérités descendent là où elles agissent (le
compilateur exige ou interdit l'`amount`, pose ou non le requirement) et
`EffectStep::assertCoherent()` garde les invariants universels seuls : jamais
`targetInstanceId` ET `requirement`, jamais d'`amount` négatif. Les constructions internes
de pas (Combat, Cleanup) ne bougent pas.

`EffectContractTest`, les trois contrats génériques valables pour les 41 :

1. **Bijection** : ensemble des `StepCompiler` taggés = ensemble des `EffectHandler`
   taggés. Un effet compilable non exécutable serait le pire des états — des
   `CompiledEffect` que le runtime ne sait pas résoudre.
2. **Dictionnaire** : pour chaque compilateur, `targeting.required` ⇔ le pas compilé porte
   un requirement ; `parameters[amount].required` ⇔ compiler sans `amount` lève. Deux
   lectures qui doivent s'accorder, un test qui rougit si elles cessent — c'est
   `ExecutableEffectTest` généralisé.
3. **Champs** : `consumedFields()` ⊆ propriétés du nœud `action` dans
   `CardAst.schema.json` — un compilateur qui consomme un champ inexistant est mort-né.

**Ferme la tranche — critère précisé le 2026-08-19 (Raulnet)** : `make test` vert ;
couverture aux **mêmes comptes, mêmes cartes, mêmes motifs** que la baseline. L'octet
pour octet des tranches 1 et 3 ne s'applique pas ici, et c'est mesuré d'avance : le garde
générique peut nommer un **autre champ fautif** qu'`UNREPRESENTED_FIELDS` sur un nœud qui
en porte plusieurs (ordre des clefs du nœud contre ordre de la liste) — tout diff de
libellé de détail est **listé dans le commit**. Et si un **compte** bouge, c'est une
découverte, pas une régression : un champ que la liste en dur laissait passer en silence
— la classe de mensonge que `#pauvre` combat. Chaque cas est nommé et **validé avec
Raulnet avant merge** ; reproduire les anciens libellés pour garder le rapport
identique serait supprimer un motif pour le rendre vert, ce que ce dépôt interdit.
Enfin : plus aucun `effectId` en dur dans `step()` ; grep `needsTarget\(` muet hors
handlers/compilateurs.

**Amendement du 2026-08-20 (tranche 0, contradiction C — ⚖️ tranché, Raulnet)** : la
tranche doit donner à `riftbound:effects:coverage` sa **seconde source** avant de
supprimer la matrice. La commande dérive son troisième état (« écrit, inatteignable
(355.8) ») de `needsTarget()` (`RiftboundReportEffectCoverageCommand.php:227-236`) ;
sans remplacement, cinq lignes basculeraient en « exécutable » — un changement de
sortie que « sortie inchangée » interdit. **La source retenue est le DICTIONNAIRE** :
la commande lit `targeting.required` d'`EffectDictionary.json`, qu'elle boucle déjà
(`dictionaryIds()`), et le contrat n°2 de `EffectContractTest` garantit que cette
lecture dit vrai pour tout effet qui a un compilateur — zéro API de plus, deux vérités
tenues d'accord par le test. L'alternative (une méthode « cible ? » sur une interface
de registre, consommée par cette seule commande) est écartée nommément. Le docblock de
la commande (l.45, « six ») dit sept au passage.

### Tranche 3 — l'arbre : `CompiledNode`, rangs préfixes, sémantique plate conservée

`Game/Effect/Node/` : `CompiledNode` (hiérarchie scellée — un nœud par décision de
tranche, jamais d'avance), `ActionNode` (`EffectStep $step`, `int $rank` — posé **en ordre
préfixe à la compilation**, immuable : c'est la clef de la 355.15), `SequenceNode`
(`list<CompiledNode>` — 359.3.d, l'ordre est celui du texte).

`CompiledEffect` porte la racine ; `targetRequirements()` devient une marche préfixe qui
collecte `rank => requirement` — mêmes clefs qu'avant, `ChainItem` ne change pas. Le
contrôle « effet vide interdit » devient « un arbre sans `ActionNode` est interdit ». Le
docblock `#plat` est **réécrit, pas supprimé** — l'histoire de la décision reste lisible.

`EffectExecutor::execute()` marche l'arbre par un `match ($node::class)` **exhaustif** —
pas de default silencieux, un nœud inconnu est une `LogicException`, et PHPStan tient
l'exhaustivité. L'atomicité ne change pas : la marche entière est la résolution, aucune
fenêtre au milieu. `flatten()` construit l'arbre au lieu d'aplatir ; les refus
`UnsupportedNode` par `kind` ne bougent pas.

**Ferme la tranche** : `make test` vert ; couverture identique ; test des rangs nommé
d'après `ogn-248-298` (six actions ⇒ rangs 0..5) ; `ChainItem`,
`RiftboundPlayableCards`, `ReplayableScenarioTest` : zéro assertion modifiée.

**Amendement du 2026-08-20 (tranche 0, contradiction B — ⚖️ tranché, Raulnet) :
`CompiledEffect::steps` SURVIT, en accesseur dérivé.** La cartographie a trouvé trois
lecteurs de la liste plate que la table « Existant » ne listait pas : une **assertion**
(`RiftboundPlayableCardsTest.php:357`, qui lit `->steps` — « zéro assertion modifiée »
était donc intenable tel quel), le `detail.steps` du **journal persisté**
(`RiftboundPlayCardAction.php:560` — sa forme dans `session_decisions` ne doit pas
bouger : deux formes coexistantes dans un journal seraient un coût pour tout lecteur),
et la colonne « instructions » de la commande de couverture. `steps()` devient une
**marche préfixe qui collecte les `EffectStep`** — le même mécanisme que
`targetRequirements()`, déjà conservé en dérivé — et les trois lecteurs ne bougent pas
d'une ligne. L'alternative (tout suit l'arbre, le journal change de forme) est écartée
nommément. Attention au grep de cartographie : `->steps` est le motif le plus pollué
(`$run->steps` des scénarios, `$this->steps` de la projection, `$phase->steps()` — sans
rapport).

### Tranche 4 — le premier nœud structurel, choisi par la mesure

Reprendre le classement d'`UnsupportedNode` de la tranche 0 (re-mesurer s'il a vieilli) et
prendre le `kind` le plus compté **dont la sémantique est entièrement exécutable avec les
7 effets existants** — un nœud dont le corps exige des effets absents ne débloque rien, le
refus se déplace du nœud vers l'effet. Documenter le choix et le chiffre dans le docblock
du nœud. Puis : le nœud + son bras du `match` + la branche du walker, avec des refus
nommés pour les formes qu'on ne prend pas (même grille que `requirement()` en task-16 : le
détail dit le travail qui le ferme).

Si le nœud élu exige d'évaluer un prédicat contre le plateau (`conditional`) : extraire
`filter()`/`statFloors()` en un évaluateur **unique**, partagé compilation/résolution —
jamais deux implémentations des règles. Frontière tenue : ce qui tourne à la résolution
vit côté `Game/` et n'évalue que du **compilé** (`CompiledPredicate`), jamais un nœud AST.
Si le nœud élu exige une décision de joueur (`optional`) : ⚖️ 3, s'arrêter et cadrer.

**Ferme la tranche** : `UnsupportedNode` a baissé du chiffre annoncé, aucun compteur n'a
bougé dans le mauvais sens (un déplacement vers un motif plus précis est un progrès — le
documenter, comme `targeting_effect` 13→21 en task-16) ; un scénario rejouable joue une
vraie carte du corpus qui traverse le nœud.

### Tranches 5+ — un effet par tranche (modèle répétable)

Pour l'`effectId` que le classement d'`UnsupportedEffect` place en tête : lire l'entrée du
dictionnaire et la règle qu'elle cite ; inventorier les nœuds `action` **réels** du corpus
pour cet id (script de scratch sur les artefacts — on compile ce que le corpus contient,
pas ce que le schéma permet) ; puis la Game Action si elle manque, le handler, le
compilateur, leurs tests. Si l'effet porte des paramètres au-delà d'`amount`/cible,
**c'est ici** qu'entrent `StepPayload` (marqueur) + `?StepPayload $payload` sur
`EffectStep` + le payload readonly de l'effet avec ses assertions — pas avant : la
première carte qui en a besoin le justifie. Les formes non prises restent des refus que
`consumedFields()` nomme.

Deux tranches 5+ sont parallélisables : deux effets ne touchent aucun fichier commun —
c'est la propriété que l'architecture achète, et `EffectContractTest` rougit si un câblage
est incomplet.

**Ferme chaque tranche** : `EffectContractTest` vert **sans modification** ; la ligne
`UnsupportedEffect` de l'id a baissé du chiffre annoncé ; un scénario joue une carte
réelle portant l'effet ; avant/après d'`effects:coverage` dans la task, comme en task-16.

## Décisions ⚖️

1. **Tranchée (Raulnet, 2026-08-19) — AMENDÉE le 2026-08-20 (tranche 0, contradiction
   A)** : `ExecutableEffect` est **conservée** comme clef de registre typée (cases +
   `handlerFor()`, matrices supprimées). La justification est la liste fermée dont le
   test de bijection a besoin — **et elle seule** : la seconde (« les constructions
   internes de pas (Combat, Cleanup) gardent leur typage ») était **fausse**, la
   cartographie ayant mesuré que `new EffectStep(` n'a qu'UN site dans `src/` (le
   compilateur, l.1074) et zéro dans Combat/Cleanup — le docblock de `Cleanup` dit
   même l'inverse (« 321 tient parce qu'`EffectExecutor` ne connaît pas cette
   classe »). La décision tient sur un pied, et il suffit. Le coût est une ligne par
   nouvel effet, c'est tout. L'alternative « effectId string partout » est écartée
   nommément.
2. **Tranchée (Raulnet, 2026-08-19)** : `rule()` reste **sur l'enum** — greppable en un
   endroit, même style que `RefusalCode` ; les docblocks des handlers citent déjà leurs
   règles, l'autre option dispersait sans rien gagner.
3. **Ouverte — le premier nœud structurel** : la mesure de la tranche 0 propose, Raulnet
   dispose. Classement indicatif relevé le 2026-08-19 (avant re-mesure) : `choose` ×32,
   `modifier` ×24 — mais le garde de la tranche 4 prime : le plus compté **dont la
   sémantique est entièrement exécutable avec les 7 effets existants**. Et si l'élu est
   `optional` (« you may… ») : c'est un producteur de décision (`AwaitingKind`, Process
   of Play) — cadrage dédié avant d'écrire, pas un « le CPU dit toujours oui » improvisé.

## Critères d'acceptation

- Tranches 1 et 3 : couverture identique à la baseline **octet pour octet**. Tranche 2 :
  mêmes comptes, mêmes cartes, mêmes motifs — diff de libellés documenté, tout mouvement
  de compte validé avec Raulnet (voir le critère de la tranche). Tranches 4+ : les
  compteurs descendent, du chiffre annoncé, et l'avant/après est écrit dans la task.
- Le coût marginal d'un effet, constaté sur la première tranche 5 : un handler + un
  compilateur + leurs tests, **zéro édition** d'`EffectExecutor`, de
  `RiftboundEffectCompiler` ou d'un fichier d'un autre effet.
- `make test` (jamais `php bin/phpunit` sur l'hôte), `make stan` muet — la baseline ne
  grossit jamais —, `make cs-check` propre, à chaque tranche.
- Chaque tranche : un commit cohérent, roadmap et doc à jour dans le même geste.

## Hors périmètre

Le pipeline `Ast/` (Lexer, Grammar, Segmentation), le schéma et les dictionnaires de
`Resources/Knowledge/`, les triggers/écouteurs (`listeners()`, `InertTrigger`,
`RiftboundTriggerDetector` — la task-18 les couvre), le Process of Play,
`ChainProcess`/`ChainItem`, l'API des sessions, et tout pixel. Si une tranche croit devoir
y toucher, c'est un signal d'arrêt : en parler avant.
