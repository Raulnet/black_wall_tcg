# Phase 3 — E1 : le découpage proposé, à valider avant le premier cadrage

*Préparé le 2026-11-01 (Raulnet : « *On peut même déjà préparer l'étape 1 ?* »), pendant que la 237 se livre et avant la
239. Ce fichier n'est ni une task ni le README : c'est la **proposition de découpage** de l'étape, posée pour que Raulnet
la valide ou la corrige, après quoi chaque ligne devient une task cadrée dans ce dossier, dans l'ordre dit ici. Il se
périme le jour où la dernière task de E1 est cadrée — on le remplace alors par une ligne du README qui dit « découpée
le … ».*

> **Validé le 2026-11-06** ([ADR 0166](../../../adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md)) : le découpage et les ⚖️ n°6 à n°10 sur leur recommandation ; la task E est **en pause** (⚖️ n°11, décision Raulnet), E1 se ferme sur D. **Cadré le 2026-11-07** : A, B, C et D sont quarante tasks (`0.1` → `5.2`) au grain de l'ADR 0167, listées dans le [README](README.md). Le texte ci-dessous est celui de la proposition, inchangé.

<a id="ce-que-e1-doit-livrer"></a>
## Ce que E1 doit livrer, mot pour mot

Guideline §14, point 1 : « *`PlayGame` / `AnalyseGame` comme contrats, les cases, le service de croyance avec les trois
familles génériques, la source de pioche et la politique déclarée d'actions, le test d'invariance, Utrecht-A et Utrecht-B
en scénarios.* » Sept objets, trois natures : des **contrats** (§2.1, §9.1), un **service pur** (§3.1), des **scénarios**
(§9.2, §9.3, §2.3).

<a id="ce-qui-existe"></a>
## Ce qui existe déjà, et que E1 étend au lieu de refaire

| Objet de E1 | Ce qui existe | Où |
|---|---|---|
| la décision lit une vue, jamais le plateau | les politiques lisent `MulliganView`, `MainPhaseView`, `ChoiceView`… ; **un test structurel balaie `Game/Decision/`** et refuse `Boardgame`, `Player`, `Zone` dans toute signature publique | `tests/Plugin/Riftbound/Game/Decision/PolicyViewIsolationTest.php` |
| les niveaux d'information | la fabrique de la vue du mulligan dit ce qui lui est inaccessible (ordre des decks, main adverse, graine) — **niveau 1, implicite, sans vocabulaire** | `Game/Decision/Mulligan/MulliganView.php` |
| la graine, un flux par opération nommée | `Boardgame::randomizerFor($operation)`, `deriveSeed()`, `rngOperationCounts()` dans le snapshot | `Game/Boardgame.php:3783-3836` |
| une entrée déclarée réservée aux tests | `DeclaredMulliganPolicy`, `extraDrawsByTurn` — le modèle que les deux contrats de §9.1 généralisent | `Game/Decision/Mulligan/DeclaredMulliganPolicy.php`, `Service/Simulation/MulliganCounterfactualRunner.php` |
| une position figée rejouable | les plateaux pré-montés de la task-22 (`app:e2e:stage`) : un snapshot écrit par le moteur, consommé par l'e2e | `docs/tasks/task-22-plateaux-pre-montes-e2e.md` |
| les probabilités de pioche | `Hypergeometric`, stateless, Core | `src/Core/Math/Hypergeometric.php` |
| la légende cherchée par son tag | `RiftboundDeckCardResolver` (`<champion>, <titre>`), `RiftboundGroupResolver::tags()` | task-236 |
| les decks des deux positions de référence | `Utrecht Rq 1 Azir`, `Utrecht Rq 2 Viktor`, en base, analysés, avec playbook | task-236 |
| un contrat Core tagué, résolu par `supports(Game)` | `DeckChainsInterface`, `MechanicsBacklogInterface` — la forme des contrats optionnels | `.agent/plugin.md` § « contrats optionnels » |
| le JSON Schema d'une connaissance fermée | `CardAst.schema.json` et son validateur | `Resources/Schema/`, `JsonSchemaValidatorInterface` |

**Ce qui n'existe pas** : un vocabulaire des cases, un contexte d'analyse distinct du chemin de décision, une source de
pioche déclarée, une politique déclarée d'actions, un format de scénario, un service de croyance, une Connaissance.

<a id="decoupage"></a>
## Le découpage proposé — cinq tasks, dans l'ordre des dépendances

```
A  V1  les deux contextes et les cases        Core : PlayGame / AnalyseGame, l'enveloppe ; plugin : le vocabulaire des cases, le test de frontière
B  V3  les deux entrées déclarées du moteur    source de pioche, politique déclarée d'actions — graine null, tests seulement
C  V1  le format de scénario et son coureur    le schéma, le coureur à deux niveaux, le test d'invariance comme premier scénario
D  V2  le service de croyance                  la Connaissance, incrémental = recalcul, niveaux 1 et 2, les trois familles génériques
E  V5  Utrecht-A et Utrecht-B                  deux positions reconstruites, deux fiches, leurs variantes de renversement
```

A et B sont indépendants ; C dépend de B (un scénario écrit l'ordre des decks et les actions) et de A (l'IA sous test ne
voit que `PlayGame`) ; D dépend de A (les cases) ; E dépend de C et D. **Un seul agent à la fois** : l'ordre proposé est
A → B → C → D → E, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul (critère de l'étape).

### A — Les deux contextes d'évaluation et les cases d'information (V1)

- **Core** : deux contrats `PlayGame` et `AnalyseGame` ([⚖️ n°6](#arbitrages-e1), les noms), chacun ne donnant accès qu'à
  ce que §2.1 dit : la vue du siège, sa decklist, la decklist adverse **si la case est cochée**, la Connaissance, la
  Projection, pour `PlayGame` ; l'état complet et une vue de siège **par composition** pour `AnalyseGame`. L'**enveloppe
  de résultat** générique (⚖️ n°6 : nom du terme, valeur, échelle, statut, raison en clé) — la forme que tout ce que
  l'évaluateur rendra plus tard prendra, posée ici parce que les deux contextes la rendent.
- **Plugin** : le vocabulaire **fermé** des cases (§2.2), en deux familles, *information* et *calcul*, avec leurs
  dépendances ; les trois niveaux comme préréglages ; le niveau 3 **non cochable en partie**, refusé par le résolveur
  de siège. Les informations publiques et privées listées **avec leur règle** (811, 830, 108.5…) dans le docblock du
  plugin, jamais au Core.
- **Le test de frontière** : `PolicyViewIsolationTest` étendu — aucune classe de `Game/Decision/` ne dépend d'une
  classe du contexte d'analyse (§2.1, extension de l'ADR 0065).
- **Ce qu'elle ne fait pas** : aucune politique ne change ; la Connaissance et la Projection sont des types vides ou
  des interfaces dont D et E5 donnent le contenu (règle 6 de `DECOUPAGE.md`, points d'extension en V1).

### B — Les deux entrées déclarées du moteur (V3)

- **La source de pioche déclarée** (§9.1) : l'ordre du deck principal et du deck de runes écrit dans le scénario, à la
  mise en place et aux pioches ; là où `Boardgame::randomizerFor('shuffle…')` mélange aujourd'hui. **Graine `null`** :
  un `Boardgame` à graine nulle **exige** une source déclarée et **refuse** de tourner hors environnement de test
  (`APP_ENV`), pour que « déterminisme par construction » reste inaccessible en partie et en simulation.
- **La politique déclarée d'actions** : la liste des actions par décision, nommée par son contenu dans `decided_by`,
  comme `DeclaredMulliganPolicy` le fait pour le mulligan — généralisée à chaque genre d'attente que
  `RiftboundSeatPolicyResolver` connaît.
- **Mesure** : `game:measure` identique graine par graine (rien ne change quand la graine n'est pas nulle), et le
  snapshot **ne monte pas de version** si la source déclarée ne stocke rien de plus — à vérifier ; si elle doit se
  stocker (reprise d'un scénario), c'est une montée de schéma (1.106 → 1.107) et un ADR, ce que la task dit d'avance.

### C — Le format de scénario et son coureur (V1)

- **Le format** (§9.2, fiche `11-9-6` §4) : un JSON Schema fermé dans `Resources/Schema/`, un fichier par scénario dans
  `Resources/Scenarios/` ([⚖️ n°8](#arbitrages-e1)) — position figée (depuis le début avec la source de pioche de B, ou
  depuis un snapshot comme les plateaux pré-montés), deux lignes réalistes au moins, le triplet *propre / gênée /
  punitive* par ligne, le profil attendu, l'hypothèse décisive, la condition de renversement, le **verdict**, la
  confiance, et **l'historique des révisions** (une révision s'ajoute avec sa date et sa cause, jamais en remplaçant).
- **Le coureur** : un test PHPUnit paramétré par les fichiers, à deux niveaux — **verdict** (le siège sous test préfère-t-il
  la ligne attendue ?) et **explication** (composantes porteuses et hypothèse décisive). En E1 le niveau explication
  rend un refus **nommé** (« aucun évaluateur », E3 le lèvera), jamais un vert silencieux. L'IA sous test ne voit que
  `PlayGame` (A).
- **Le test d'invariance** (§2.3) comme première famille de scénarios : même historique public, même Projection, mains
  cachées différentes → même décision, joué sur les politiques **existantes** (`deck_plan`, `best_score:uniform`,
  `plays_everything`). C'est « le premier test de toute politique nouvelle » : il existe avant la première.

### D — Le service de croyance (V2)

- **La Connaissance** produite par un service pur du plugin à partir de **trois entrées et de rien d'autre** (§3.1) :
  l'historique public, les decklists connues selon les cases, les cases cochées. Deux modes, une logique :
  **incrémental** en partie, **recalcul** depuis l'historique en analyse — et le test qui prouve l'égalité des deux.
  Le snapshot de jeu ne stocke ni Connaissance ni Projection.
- **Niveau 1** : ce que la règle rend public, rien d'autre. **Niveau 2** : la decklist adverse, le comptage des cartes
  vues, les probabilités de pioche par `Hypergeometric`.
- **La plage adverse** : sans catalogue pour la légende adverse, **trois familles génériques** (pression sur les champs
  de bataille, qualité de ressources à long terme, combo différé), nommées, pour que la croyance ne soit jamais vide
  (`06-4-3` §8). En E1 ce sont des **noms** dans un vocabulaire fermé ; les Plays du magasin qui les incarnent sont E5.
- **Nom et découpage** : [⚖️ n°7](#arbitrages-e1).

### E — Utrecht-A et Utrecht-B en scénarios (V5)

- **Deux positions reconstruites** depuis le livre et la VOD (fiche `12-9-17` §4, point 6 : nos mots et des références de
  page, jamais le texte du livre), figées dans le format de C, decks `Utrecht Rq 1 Azir` et `Utrecht Rq 2 Viktor`.
- **Utrecht-A** (placement) : décision sous incertitude, verdict « probablement correct », condition de renversement ;
  composantes attendues *alignement* et *conversion* pour, *souplesse* et *risque* contre ; hypothèse décisive « la ligne
  terminale adverse existe ou non ». **Utrecht-B** (balayage terminal) : la porte 1 ouverte, verdict « clairement
  incorrect de ne pas la jouer », la séquence exacte à **trouver**, la porte 4 « aucune réponse possible ».
- **Les variantes de renversement** comme scénarios dérivés : une rune de moins, un attaquant retiré, une puissance
  modifiée, une réponse ajoutée → la porte se ferme, le verdict bascule.
- **Ce qui passe et ce qui ne passe pas en E1** : le niveau **verdict** de B peut déjà passer avec `plays_everything` ou
  pas — la mesure le dira et c'est publié sans verdict sur l'IA ; le niveau **explication** attend E3 ; la **séquence
  exacte** de B attend E3 (portes) et E4 (plans). E livre les fiches et les positions, **pas** une IA qui les réussit.
- **Reconstruire la position est le travail** (point 6 de la fiche) : c'est Raulnet qui tient la VOD et le livre ;
  la task cadre un format de dépôt de la position (une liste de cartes par zone, les puissances) et l'agent la figé.

<a id="arbitrages-e1"></a>
## ⚖️ à trancher, avec recommandation

Les deux que la guideline pose à E1, puis ceux que ce découpage fait apparaître.

6. **La forme de l'enveloppe de résultat Core et les noms des contrats.** Recommandation : les noms de la guideline,
   suffixés comme tout contrat du Core — `PlayGameInterface` et `AnalyseGameInterface` dans `src/Core/Contract/`, tagués
   et résolus par `supports(Game)` comme `DeckChainsInterface`. L'enveloppe : un objet valeur Core immuable `Term`
   (`name`, `value`, `scale`, `status` ∈ {`measured`, `unavailable`, `refused`}, `reason` en clé opaque du plugin), le
   Core transporte sans lire, comme `session_decisions.kind`. **Task A.**
7. **Le nom et le découpage des services du plugin.** Recommandation pour E1 : un seul service, `Game/Decision/Belief/`
   (il lit des vues, donc il vit dans `Decision/` et le test d'isolation le couvre), avec `BeliefService` (pur, deux
   méthodes : `extend(Knowledge, event)` et `rebuild(history)`) et un objet valeur `Knowledge`. Le `PlaybookHandler`,
   l'évaluateur et l'arbitre sont E2 et E3 : leur nom se fixe là. **Task D.**
8. **Où vivent les scénarios.** Recommandation : `src/Plugin/Riftbound/Resources/Scenarios/{slug}.json` suivis dans git,
   schéma dans `Resources/Schema/Scenario.schema.json`, la discipline de CardAst — un scénario est une connaissance
   fermée, validée, relue par diff. **Task C.**
9. **Les trois scénarios de `10-8-3` et *Charm* sous deux decks** (§9.3, « les premiers cas ») : en E1 avec Utrecht, ou
   en E3 avec l'évaluateur. Recommandation : **E3**, comme première task de l'étape — leurs cartes réelles restent à
   choisir (Q16, un travail de Playbook) et leur objet est le futur créé par l'évaluateur ; E1 garde les deux positions
   d'Utrecht que la roadmap nomme. La fiche `10-8-3` refuse « aucun scénario avant le moteur » : E3 commence donc par
   eux, avant l'évaluateur, ce qui tient la décision.
10. **La graine `null` : refus ou simple absence.** Recommandation : **refus hors test** — un `Boardgame` à graine nulle
    sans source déclarée lève, et avec source déclarée refuse de se construire hors `APP_ENV=test`. « Inaccessibles en
    partie » (§9.1) ne se garantit pas par une consigne. **Task B.**
11. **La position d'Utrecht : qui la reconstruit.** Recommandation : Raulnet dépose la position en texte (une zone par
    ligne, nos mots) dans `.local/`, la task E la fige au format de C et l'agent écrit les variantes. Sans ce dépôt,
    E livre le format et Utrecht-B seul si la fiche suffit, et le dit. **Task E.**

<a id="hors-e1"></a>
## Ce qui n'est pas E1, nommé

- L'évaluateur, ses lectures et ses portes (E3) ; le `PlaybookHandler` et l'index élargi (E2) ; les plans (E4) ; le
  Snapshot de l'IA, la Projection remplie, le modèle adverse et le coach (E5).
- La profondeur épistémique 2, le Bo3, la calibration par auto-jeu (hors v1, roadmap).
- Les scénarios de `10-8-3` et *Charm* (⚖️ n°9) ; les positions de référence au-delà d'Utrecht (Q17, E3).
- Toute évaluation de l'IA sur Utrecht : E publie ce qui passe et ne passe pas, sans verdict.

<a id="mesures-e1"></a>
## Ce que chaque task mesure

`make test` avant/après par suite ; `game:measure` Lux/Garen graine par graine (A, B, C, D : identique attendu) ;
`game:measure` Azir/Viktor 30 parties, la ligne zéro de la 236 (0-30) rejouée à chaque task pour voir si quelque chose
bouge — rien ne devrait avant E3 ; le nombre de scénarios et de variantes qui passent le niveau verdict (C, E), publié
sans verdict sur l'IA ; `make effects-coverage` identique ; `make stan`, `make cs-check`, `make docs-check`.
