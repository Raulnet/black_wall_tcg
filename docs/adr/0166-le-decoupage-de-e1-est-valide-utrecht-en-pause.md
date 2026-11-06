# ADR 0166 — Le découpage de E1 est validé A → D sur ses recommandations, Utrecht-A et Utrecht-B sont en pause

**Date** : 2026-11-06
**Statut** : acceptée
**Décideur** : Raulnet (les sept validations de `CADRAGE.md` prises une par une le 2026-11-06 : le découpage et les ⚖️ n°6 à n°10 sur leur recommandation ; le n°11 : « *On met en pause la partie sur Utrecht, c'est compliqué de récupérer des choses précises de la VOD* »)
**Task** : `docs/tasks/phase-3/E1-etage-information/CADRAGE.md` (le découpage proposé ; les tasks A à D se cadrent dans ce dossier, dans cet ordre)

## Contexte

L'étape E1 de la phase 3 avait son découpage **proposé** depuis le 2026-11-01 (`CADRAGE.md`, commit `dd2e0bb1`) : cinq
tasks A → E, deux ⚖️ de la guideline (n°6, n°7) et quatre que le découpage faisait apparaître (n°8 à n°11), chacun avec
une recommandation, à valider par Raulnet avant le premier cadrage.

## Décision

Le découpage A → B → C → D est validé tel quel, et les ⚖️ n°6 à n°10 sont tranchés sur leur recommandation ; la task E
(Utrecht-A et Utrecht-B en scénarios) est **mise en pause** : reconstruire une position précise depuis la VOD coûte trop
pour ce que le livre seul permet, et E1 se ferme sur D.

## Conséquences

- L'ordre des tasks est A → B → C → D, un seul agent à la fois, et chacune rejoue `riftbound:game:measure` et publie
  l'écart, même nul.
- Les contrats s'appellent `PlayGameInterface` et `AnalyseGameInterface`, dans `src/Core/Contract/`, tagués et résolus
  par `supports(Game)` ; l'enveloppe est l'objet valeur Core `Term` (`name`, `value`, `scale`, `status` ∈ {`measured`,
  `unavailable`, `refused`}, `reason` opaque) — task A (⚖️ n°6).
- Le service de croyance est `BeliefService` sous `Game/Decision/Belief/`, pur, deux méthodes `extend` et `rebuild`,
  avec l'objet valeur `Knowledge` — task D (⚖️ n°7).
- Les scénarios vivent dans `src/Plugin/Riftbound/Resources/Scenarios/{slug}.json`, schéma
  `Resources/Schema/Scenario.schema.json`, suivis dans git — task C (⚖️ n°8).
- Les trois scénarios de `10-8-3` et *Charm* ouvrent E3, avant l'évaluateur ; rien d'eux en E1 (⚖️ n°9).
- Une graine `null` sans source déclarée lève ; avec source déclarée, le `Boardgame` refuse de se construire hors
  `APP_ENV=test` — task B (⚖️ n°10).
- La task E n'est **pas cadrée** : le dépôt `.local/utrecht/` (gabarit, Utrecht-A et Utrecht-B préremplis, chapitre 12
  en français) reste tel quel, et E se cadre le jour où une position est reconstruite — ce que la roadmap nomme pour
  E1 (« Utrecht-A et Utrecht-B en scénarios ») est donc livré en partie, et le README de l'étape le dit (⚖️ n°11).
- Le premier scénario de C est le test d'invariance, joué sur les politiques existantes ; sans E, il est en E1 le seul
  scénario écrit.

## Corps

`docs/tasks/phase-3/E1-etage-information/CADRAGE.md`, commit `dd2e0bb1`, sections « Le découpage proposé » et « ⚖️ à
trancher, avec recommandation », mot pour mot :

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


## Origine

`docs/tasks/phase-3/E1-etage-information/CADRAGE.md#decoupage` et `#arbitrages-e1`, commit `dd2e0bb1` ; les sept
validations prises une par une par Raulnet le 2026-11-06, consignées ici le jour même.
