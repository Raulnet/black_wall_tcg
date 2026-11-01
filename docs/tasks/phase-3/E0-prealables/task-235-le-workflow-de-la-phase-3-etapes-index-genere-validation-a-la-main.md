# Task 235 — Le workflow de la phase 3 : des dossiers d'étape, un index généré, une validation à la main, le suivi dans le dépôt

**Étape :** phase-3/E0 · **Statut :** livrée · **Dépend de :** — · **Vague :** V0

**Cadrée le 2026-11-01** (Raulnet, le jour de l'ADR 0159 : « *dans le projet galactic_citizen, on a mis en place un
workflow pour le suivi et le découpage des tasks. Peut-on appliquer le même workflow ou l'adapter ? Cadre la task de
workflow pour la phase 3, et aussi prévoir le `.claude/*.md` pour le découpage des futures features* »). **Task
d'OUTILLAGE DOCUMENTAIRE** : zéro `src/`, zéro schéma, zéro règle de jeu ; `tools/docs/`, `docs/tasks/`, `.claude/`,
trois lignes de `CLAUDE.md`. Affectée à `opus-moteur` ; un worktree n'est pas requis (rien sous `src/`), mais la T3
touche le `Makefile`, donc il reste conseillé. Numéro libre : **ADR 0160**. **Elle précède l'étape 0 de la phase 3**
et ne cadre aucune de ses tasks : elle donne la forme dans laquelle elles se cadreront.

Le fait qui la fonde : la phase 3 de `.agent/roadmap.md` est écrite en six étapes, et la roadmap dit que « chaque étape
se cadre en tasks avec Raulnet au moment de la démarrer » — mais **rien dans le dépôt ne porte le niveau « étape »**.
Une task existe (234 dossiers plats, numérotés, stables), une phase existe (une section de la roadmap avec des cases
`[ ]`), et entre les deux il n'y a ni dossier, ni table des tasks d'une étape, ni critère de sortie recopié, ni index
qui dise où en est l'étape 3 sans relire six fiches. Le suivi qui tient ce rôle depuis la task-24 vit dans
`.local/last_task_reporting.md` (846 lignes, **hors dépôt**, non suivi) — et le `README.md` des tasks dit lui-même
pourquoi c'est un défaut : « *un fichier hors dépôt ne survit à rien* ».

<a id="source-235"></a>
## La source : le workflow de Galactic Citizen, et ce qu'on n'en prend pas

Lu le 2026-11-01 en lecture seule dans `~/PhpstormProjects/galactic_citizen` (règle du périmètre : rien n'y est écrit, et
un fichier à réemployer se **rapatrie** dans `.local/` avant d'être lu par l'agent). Ce qu'il fait :

| Là-bas | Ce que c'est |
|---|---|
| `document/tasks/gen.py` (2 362 l.) | **source unique** : jalons → étapes (dossier) → tâches (fichier) ; `make doc` génère fiches, README d'étape, feuille de jalon, index. Un statut se change dans `gen.py`, jamais dans une fiche |
| six vagues W0–W5 | décisions · contrats · noyau sans I/O · services avec I/O · exposition · client et scénario |
| huit règles | un livrable sans « et » ; dépendances vers l'avant ; une tâche ajoute, ne modifie pas un contrat gelé (sinon refactor `R<n>`) ; service orphelin normal ; PHP et JS sœurs ; pas de fiche vide ; points d'extension en W1 ; **jamais renuméroter, insérer** (`W3.3.1`) |
| `M<n>/VALIDATION.md` | tenue à la main, **Gherkin en français**, une case par scénario, cochée dans le navigateur par `make checklist` (`checklist.py`, 788 l., stdlib) ; `make validation STEP=` rejoue le bloc console de mise en place |
| `.claude/SUIVI.md` | état courant + journal par session, tenu par le pilote, **dans le dépôt** |
| `.claude/agents/codeur.md` | implémente UNE fiche, ne touche ni fiches ni `gen.py`, ne commite pas |

**Ce qui ne passe pas la frontière, et pourquoi :**

- **La génération des fiches.** Là-bas une fiche est une donnée de dix lignes ; ici une task est un dossier de cadrage
  (~390 lignes en médiane sur 234) dont le corps **est** le raisonnement, écrit « mot pour mot » et cité par ancre depuis
  les ADR et les `.agent/`. Générer un tel dossier depuis un dictionnaire Python détruirait ce que le dépôt a de plus
  cher. **Ce qui se génère ici est l'INDEX**, la stance déjà prise par `make adr-index` et `make measures-index` : le
  contenu s'écrit à la main, l'index se dérive.
- **Le grain « une tâche = un livrable ».** 389 tâches pour cinq jalons là-bas ; ici le grain de la task est dicté par la
  règle de jeu (« cadrer par la règle, pas le nœud ») et par la mesure (chaque task rejoue `game:measure`). **La
  TRANCHE est l'équivalent de leur tâche**, et c'est à elle que la règle « un livrable, sans *et* » s'applique.
- **Les « contrats gelés ».** Le dépôt a déjà sa réponse, plus stricte : un contrat livré ne change que par une **montée
  de version** et un ADR (schéma d'état 1.59, index d'interactions 1.2, CardAst). Un refactor `R<n>` n'ajoute rien.
- **« PHP et JS sont des tâches sœurs ».** Sans objet : ici le JS rend et envoie, il ne décide rien (ADR du 2026-08-16),
  et aucun code n'est partagé entre les deux langages.

<a id="forme-235"></a>
## La forme retenue — quatre niveaux, dont un seul est nouveau

```
phase        .agent/roadmap.md                          existe : une section, des cases [ ]
  étape      docs/tasks/{chantier}/E{n}-{slug}/README.md   NOUVEAU : objectif, critère de sortie, table des tasks, vagues vides
    task     docs/tasks/task-NNN-*.md                   existe : plat, numéroté, stable — reçoit un EN-TÊTE d'une ligne
      tranche  « ## Tranches » de la task                existe : T1, T2… ; T2.1 s'insère, jamais ne renumérote
```

**Les tasks restent plates et numérotées.** Déplacer 234 fichiers dans des dossiers casserait des centaines de liens par
ancre (`check_anchors` les tient) pour un gain nul : l'appartenance d'une task à une étape est une **ligne d'en-tête**,
lue par l'index, pas un chemin. `{chantier}` est le nom du chantier qui regroupe les étapes — `phase-3` ici ; un Set
(`set-xxx`), un chantier d'écran ou un plugin en auront un autre, et c'est ce qui rend la forme réutilisable pour les
**futures features** : une feature = une étape dans un chantier, cadrée par le même README.

**L'en-tête d'une task**, une ligne après le titre, la seule chose que l'index lit :

```markdown
**Étape :** phase-3/E1 · **Statut :** cadrée | en cours | livrée | abandonnée · **Dépend de :** task-236, task-237 · **Vague :** V2
```

**Les six vagues**, renommées pour ne pas prétendre être l'outil d'un autre projet, et posées sur les couches que
l'ADR 0065 sépare déjà (`Game/` applique des valeurs, `Game/Decision/` lit des vues, `Service/GameSetup/` arbitre) :

| Vague | Contenu | Validation |
|---|---|---|
| **V0** décisions | les ⚖️ de la guideline tranchés, les ADR écrits, la doctrine réécrite au présent | l'ADR existe, `make adr-index` |
| **V1** contrats | interfaces Core, schémas JSON versionnés, dictionnaires, enveloppes, fixtures et scénarios | relu, versionné |
| **V2** noyau pur | services sans état externe (croyance, évaluateur, `D(S)`) | tests unitaires |
| **V3** lecture de l'état | services qui lisent snapshots, index, sessions — `Decision/` lit des vues | tests sur fixtures |
| **V4** exposition | commande console, politique dans `RiftboundSeatPolicyResolver`, API | `game:measure` rejoué, écart publié |
| **V5** écran et scénario | la vue, l'e2e court, le scénario joué | `VALIDATION.md` cochée par Raulnet |

**Les règles, adaptées** (elles vont dans `.claude/DECOUPAGE.md`, voir [T1](#tranches-235)) :

1. **Une tranche = un livrable vérifiable seul**, sans « et » dans son titre ; une task en a plusieurs et se ferme quand
   toutes le sont ou sont nommées hors périmètre.
2. **Les dépendances ne vont que vers l'avant** : une task de `E2` ne dépend que de tasks de `E0`–`E2`, jamais de `E3`.
3. **Un contrat livré ne change que par version + ADR** : schéma, index, dictionnaire. Pas de modification silencieuse.
4. **Un service orphelin est normal** : une V2 livre un service que rien n'appelle, sa validation est son test.
   L'`EffectExecutor` de la task-04 l'a été pendant quinze tasks.
5. **Pas de README d'étape vide** : si une vague n'a rien à livrer, le README le dit en une ligne et aucune task n'est créée.
6. **Les points d'extension se posent en V1** : chaque contrat dit ce que les étapes suivantes y ajouteront.
7. **On ne renumérote jamais, on insère** : une task garde son numéro (c'est déjà vrai depuis la 01), une tranche
   insérée est `T2.1`, une task abandonnée garde son fichier et passe `abandonnée` avec sa raison.
8. **Mécanique et décision découplées** (ADR 0065) : une task de politique livre le mécanisme ; la valeur vient du plan
   ou des simulations. C'est la règle que Galactic Citizen n'a pas et que ce dépôt ne peut pas omettre.

<a id="fichiers-235"></a>
## Ce qui existe, `fichier:ligne`

- `.agent/roadmap.md:30-70` — la phase 3 en six cases `[ ]`, chacune citant les § de la guideline ; aucune ne pointe
  encore un dossier d'étape.
- `docs/guideline-ia-coach.md` §14 (les six étapes, l'ordre des dépendances) et la liste des neuf ⚖️ (lignes 448-456),
  dont quatre tombent à l'étape 0 — ce sont les futurs ⚖️ du `README.md` de `E0`, pas ceux de cette task.
- `docs/tasks/README.md` — « Comment lire une tâche » (la grille des sept sections) ; aucune mention d'étape ni de vague.
- `docs/tasks/CLAUDE.md` — le `CLAUDE.md` de trois lignes du répertoire, qui importe `.agent/roadmap.md` ; **il
  n'importera pas l'index** (`make context-check` le tient).
- `tools/docs/adr_index.py`, `tools/docs/measures_index.py` — les deux générateurs d'index dont le troisième copie la
  forme : balayage `glob`, regex d'en-tête, fichier réécrit, « jamais tenu à la main » dans le docblock.
- `tools/docs/check_anchors.py` — tient chaque `chemin.md#ancre` ; les README d'étape et l'index y passent de fait.
- `Makefile:100-123` — `context-size`, `context-check`, `check-anchors`, `adr-index`, `measures-index`, `docs-check` ;
  `docs-check` est appelé par `rules-check`, le garde d'avant-merge.
- `.claude/agents/opus-moteur.md` — le brief de l'agent ; il lit la task, pas encore le README de son étape.
- `.local/last_task_reporting.md` (846 l.) — le suivi des plans 24 → 34, hors dépôt, dernière entrée 2026-10-15.
- `tools/rules/test_boundary.py` et les `test_*.py` de `tools/rules/*/` — la forme des tests `unittest` que `tools/docs/`
  n'a **pas encore** : aucun des sept scripts de `tools/docs/` n'est testé. La T2 ouvre `tools/docs/test_tasks_index.py`,
  le premier.

<a id="tranches-235"></a>
## Tranches

**T1 — la méthode et les six dossiers d'étape** (V0, documentaire).
Livre : `.claude/DECOUPAGE.md` (la forme ci-dessus : les quatre niveaux, l'en-tête, les six vagues, les huit règles, les
trois gabarits — README d'étape, en-tête de task, section de `VALIDATION.md` — et la procédure de cadrage : les ⚖️ se
posent avec une recommandation, Raulnet confirme, l'agent reçoit la task tranchée) ; `docs/tasks/phase-3/E0-prealables/`
… `E5-snapshot-et-coach/`, six `README.md` au gabarit, **objectif et critère de sortie recopiés mot pour mot** de la
roadmap et de la guideline §14, table des tasks vide sauf `E0` qui porte la 235, vagues vides nommées, les ⚖️ de la
guideline qui tombent dans l'étape listés comme « à trancher au cadrage de l'étape » ; `docs/tasks/README.md` gagne un
paragraphe « Étapes et chantiers » de dix lignes et un lien, rien de plus ; `.agent/roadmap.md` phase 3 : chaque case
`[ ]` gagne le lien vers son `README.md` (**une ligne par case, pas un récit** — c'est un fichier importé) ;
**ADR 0160** « Le découpage d'une feature suit étape → task → tranche, l'index se génère, la fiche s'écrit ».
Vérifie : `make docs-check` vert ; `make context-size` publié avant/après pour la racine et `docs/tasks/` (la différence
attendue est celle des six liens de la roadmap, quelques centaines d'octets) ; les six README ont les mêmes `##` dans le
même ordre (un test de la T2 le tiendra).

**T2 — l'index généré, et son garde** (V1 outillage).
Livre : `tools/docs/tasks_index.py` — balaie `docs/tasks/task-*.md`, lit **l'en-tête d'une ligne** (regex, rien
d'autre), et les `docs/tasks/*/E*/README.md`, écrit `docs/tasks/INDEX.md` : une table par chantier (étape, objectif en
une ligne, tasks `livrées/total`, lien README), puis une section par étape avec une case par task (`[x]` livrée,
`[ ]` cadrée, `[ ]` *(en cours)*, `[x]` ~~abandonnée~~ + raison) ; une dernière ligne **compte les tasks sans en-tête**
(234 au départ) sans les lister — ce sont les tasks d'avant la forme, et le chiffre dit si quelqu'un en rétro-tague ;
`--check` rend 1 si le fichier écrit diffère du suivi (la stance de `rules-check`) ; `tools/docs/test_tasks_index.py`
(`unittest`, stdlib : en-tête lu, en-tête absent compté, dépendance vers l'arrière **refusée** — une task de `E1` qui
dépend d'une task de `E2` fait échouer la génération, règle 2 —, idempotence, les six README au gabarit) ;
`make tasks-index`, `make tasks-check` ; `docs-check` appelle `tasks-check` **en troisième**, après `check-anchors`.
L'en-tête est posé sur **la 235 elle-même**, seule task à en porter un à la livraison.
Vérifie : `python3 -m unittest discover -s tools/docs` publié (0 → N) ; `make tasks-index` idempotente sur deux passages ;
`make docs-check` vert et rouge sur un en-tête cassé à la main puis rétabli ; `docs/tasks/INDEX.md` **n'est importé par
aucun `CLAUDE.md`** (`grep -rn "INDEX.md" CLAUDE.md docs/tasks/CLAUDE.md` vide).

**T3 — la validation à la main** (V5 outillage).
Livre : `docs/tasks/phase-3/VALIDATION.md`, une par chantier et non par étape (c'est Raulnet qui coche, un fichier
suffit), au gabarit Gherkin français de Galactic Citizen recopié dans `DECOUPAGE.md` — `## <n>. <titre> (E<k>)`,
« Référence », cases, pas `Étant donné / Quand / Alors / Et / Mais`, **une observation par ligne**, et les deux sections
de clôture « Limites connues, qui ne sont pas des écarts » et « Écarts constatés » (lignes datées) ; **vide de
scénarios** à la livraison, avec une seule section d'exemple jouable sur l'existant (la partie `Lux / Garen` par
`riftbound:game:init`, trois cases) pour prouver l'outil ; `make checklist` selon le [⚖️ n°3](#arbitrages-235) : si la
copie est déposée dans `.local/galactic_citizen/`, `tools/docs/checklist.py` + `tools/docs/test_checklist.py` en sont
l'adaptation (chemins, `--root docs/tasks`, exclusion de `INDEX.md`, docblock qui nomme la provenance et la date) ;
sinon la fiche se coche dans l'éditeur et la cible n'existe pas.
Vérifie : `make checklist` ouvre le menu, coche la case d'exemple, la ligne du markdown change et rien d'autre
(`git diff --stat` = 1 fichier) ; ses tests passent dans le même `unittest discover`.

**T4 — le suivi dans le dépôt** (V0, documentaire).
Livre : `.claude/SUIVI.md` — « État courant » (chantier, étape, task en cours, dernier ADR, dernier commit `main`,
`make test` du dernier merge) et « Journal » (une entrée par session, datée, dix lignes au plus, tenue par Fable au
merge) ; **`.local/last_task_reporting.md` rapatrié mot pour mot** dans `docs/tasks/journal-plans-24-a-34.md` (suivi,
non importé, lié depuis `SUIVI.md` ; le `.local` est ensuite supprimé par Raulnet, pas par l'agent) ; `CLAUDE.md` racine :
une section « Pilotage et suivi » de **trois lignes** (`SUIVI.md`, `DECOUPAGE.md`, `INDEX.md`), sans import ;
`.claude/agents/opus-moteur.md` : deux puces — « lis le README de l'étape de la task avant la task » et « ne touche ni
`SUIVI.md`, ni `INDEX.md`, ni les README d'étape : c'est Fable qui met à jour les statuts et les commite » ;
`docs/tasks/CLAUDE.md` inchangé.
Vérifie : `make context-size` racine avant/après (trois lignes de plus, publié) ; `make docs-check` vert ;
`git status` ne montre aucun fichier `.local/`.

**Ordre** : T1 → T2 → T4, et T3 quand le ⚖️ n°3 a sa réponse matérielle (la copie déposée ou non) ; T3 ne bloque ni T2
ni T4.

<a id="arbitrages-235"></a>
## ⚖️ — posés avec recommandation, à confirmer par Raulnet avant lancement

1. **Le grain.** La task reste l'unité (dossier, numéro, mesure) et la **tranche** porte la règle « un livrable sans
   *et* » — ou bien on descend au grain de Galactic Citizen, une fiche par livrable. **Recommandation : A.** La raison
   est écrite dans [la source](#source-235) : le corps d'une task est le raisonnement, pas une donnée.
2. **Les 234 tasks existantes.** Les rétro-taguer d'un en-tête (chantier `moteur`, `cardast`, `plateau`…) ou les laisser
   sans et les **compter**. **Recommandation : compter.** Un rétro-tag est une relecture de 234 fiches pour une
   information que leur `README.md` et la roadmap donnent déjà ; le compte dans l'index garde la porte ouverte, et une
   task reprise plus tard (une 167 qui sort de pause) reçoit son en-tête ce jour-là.
3. **`checklist.py`.** Rapatrier la copie (Raulnet dépose `document/tasks/checklist.py` et `test_checklist.py` dans
   `.local/galactic_citizen/`, l'agent l'adapte dans `tools/docs/` — 788 lignes stdlib déjà payées et testées) ou
   réécrire un outil plus petit, ou cocher dans l'éditeur sans outil. **Recommandation : rapatrier.** L'ADR 0064 porte
   sur deux plugins d'un même dépôt, pas sur deux projets ; ce qui est interdit est que l'agent lise hors du projet,
   pas qu'un fichier y entre par la main de Raulnet. **Si la copie n'est pas déposée au lancement, T3 livre la fiche et
   le gabarit sans la cible `make checklist`**, et le dit.
4. **Où vit le suivi.** `.claude/SUIVI.md` comme là-bas (c'est la forme demandée, « `.claude/*.md` ») ou
   `docs/tasks/SUIVI.md` à côté de l'index. **Recommandation : `.claude/SUIVI.md`**, avec l'historique de 846 lignes à
   part dans `docs/tasks/journal-plans-24-a-34.md` : un fichier que Fable relit à chaque session doit tenir en une
   page, et l'historique ne bouge plus.
5. **Les noms des vagues.** `V0`–`V5` avec les noms du dépôt, ou `W0`–`W5` à l'identique. **Recommandation : V.** Les
   contenus diffèrent (pas de « services avec I/O » ici, mais « lecture de l'état » ; pas de « client », mais « le JS ne
   décide rien »), et un même nom pour deux contenus ferait croire qu'un outil passe d'un projet à l'autre.
6. **Un index par chantier ou un seul.** `docs/tasks/INDEX.md` unique, une table par chantier. **Recommandation :
   unique.** Un seul fichier à vérifier dans `docs-check`, et le compte des sans-en-tête n'a de sens qu'au total.

<a id="claude-md-235"></a>
## Les `.claude/*.md` prévus — ce que chacun porte, et pourquoi là

Raulnet demande que le découpage des futures features ait sa place dans `.claude/`. Trois fichiers, et la règle qui les
sépare des `.agent/` : **un `.agent/*.md` dit comment le CODE est fait, un `.claude/*.md` dit comment le TRAVAIL est
fait** — ni l'un ni l'autre n'est importé en dehors de ce que `CLAUDE.md` choisit, et aucun des trois ne le sera.

| Fichier | Porte | Tenu par | Quand il change |
|---|---|---|---|
| `.claude/DECOUPAGE.md` | la méthode : les quatre niveaux, l'en-tête, les six vagues, les huit règles, les trois gabarits, la procédure de cadrage (⚖️ + recommandation → confirmation → agent). **C'est le fichier qu'on ouvre pour cadrer une feature**, quelle qu'elle soit | Fable, sur décision Raulnet (chaque changement de règle = un ADR) | rarement |
| `.claude/SUIVI.md` | l'état courant en une page, et le journal des sessions | Fable, à chaque merge | à chaque session |
| `.claude/agents/opus-moteur.md` | le brief de l'agent, qui existe ; gagne le README d'étape en lecture et l'interdiction d'écrire le suivi | Fable | quand la méthode change |

Ce qui **ne va pas** dans `.claude/` : les README d'étape et `VALIDATION.md` (ce sont des livrables du chantier, ils
vivent avec les tasks), l'index (généré, à côté de ce qu'il indexe), les ADR. Et ce qui reste **hors dépôt** : rien —
c'est le point de la T4.

<a id="sortie-235"></a>
## Sortie attendue

À la livraison, cadrer la première task de l'étape 0 (le convertisseur riftbound.gg) consiste à : ouvrir
`docs/tasks/phase-3/E0-prealables/README.md`, y lire les quatre ⚖️ de la guideline qui tombent là, écrire
`task-236-*.md` avec son en-tête `phase-3/E0`, l'ajouter à la table du README, lancer `make tasks-index`, et voir
`INDEX.md` passer `E0` de `1/1` à `1/2`. Rien de tout cela n'existe aujourd'hui.

## Hors périmètre — nommé

- **Aucune task de l'étape 0** n'est cadrée ici : ni le convertisseur, ni l'import des listes d'Utrecht, ni les trois ADR
  de la guideline §11.2. La 235 donne la forme ; la 236 sera la première à la prendre.
- **Aucune génération de fiche**, aucun `gen.py` : le corps d'une task s'écrit.
- **Aucun en-tête sur les 234 tasks existantes** (⚖️ n°2), aucun déplacement de fichier.
- **Aucune `VALIDATION.md` pour les phases 1 et 2**, et aucun scénario de la phase 3 écrit : la fiche est un gabarit avec
  un exemple.
- **`make validation STEP=`** (le rejeu du bloc console de mise en place) : pas de stack à redémarrer ici, `make start`
  suffit ; à rouvrir si un scénario de E5 le demande.
- **Rien sous `src/`**, aucun test PHP : `make test` n'est pas requis, et c'est vérifié comme la task-45 l'a fait — par
  `git status` sur les extensions (`.php`, `.js`, `.twig`, `.json`, `.yaml`) à zéro.

## Mesures

<a id="mesures-235"></a>
Mesuré le 2026-11-01 dans le worktree de l'agent, contre `main` `23c9363b`, sur l'hôte (Python 3, stdlib).

| Mesure | Avant | Après | Écart |
|---|---|---|---|
| `make context-size`, racine (`.`) | 61 619 o / 15 405 tok | 62 018 o / 15 504 tok | +399 o — la section « Pilotage et suivi » de `CLAUDE.md` (T4) |
| `make context-size`, `docs/tasks` | 71 555 o / 17 889 tok | 72 417 o / 18 104 tok | +862 o — les six liens de la roadmap (+463 o, T1) et les trois lignes de `CLAUDE.md` (+399 o) |
| `make context-size`, pire répertoire | `Game/Decision` 107 011 | `Game/Decision` 107 410 | +399 o, limite 150 000 |
| `python3 -m unittest discover -s tools/docs` | 0 test | 51 tests, OK | +51 : 10 `test_tasks_index.py`, 41 `test_checklist.py` (40 rapatriés, 1 ajouté) |
| `make docs-check`, trois passages | 1,41 · 1,41 · 1,68 s | 1,48 · 1,48 · 1,49 s | ≈ +0,07 s ; deux gardes → trois (`tasks-check` après `check-anchors`) |
| `check-anchors` | 3 021 références, 0 cassée | 3 046, 0 cassée | +25, toutes résolues |
| tasks avec / sans en-tête | 0 / 235 | 1 / 234 | la 235 seule |
| fichiers `.php` `.js` `.twig` `.json` `.yaml` modifiés | — | 0 | `git diff --name-only 23c9363b HEAD` |

Vérifications rejouées : `make tasks-index` deux fois, même empreinte (`md5sum`) ; un en-tête cassé à la main
(`**Vague :** W0`) fait rougir `make docs-check` (code 2, « en-tête malformé ligne 3 »), rétabli il repasse au vert ;
`make checklist` sur un port libre : le menu liste `phase-3/VALIDATION.md` et pas `INDEX.md`, un `POST /toggle` coche la
case d'exemple, `git diff --stat` = 1 fichier, 1 ligne ; décochée, le diff retombe à zéro.

**Écarts au cadrage, nommés :**

- **« deux gardes → trois », pas « trois → quatre »** : `docs-check` appelait `context-check` et `check-anchors` ; il
  appelle maintenant `tasks-check` en troisième.
- **Trois ⚖️ de la guideline tombent à l'étape 0, pas quatre** (n° 3, 4, 5) ; le n° 7 couvre E1 à E3 et figure dans
  leurs trois README, le n° 9 (« après l'étape 5 ») figure dans E5 avec cette mention ; E4 n'en a aucun, et le dit.
- **`.local/last_task_reporting.md` fait 852 lignes**, pas 846 : la copie est identique octet pour octet (`cmp`).
- **`tasks_index.py` lit DEUX lignes d'une task**, le titre (ligne 1) et l'en-tête (ligne 3) : l'index doit afficher un
  titre. Le statut `abandonnée` porte sa raison dans l'en-tête même (`abandonnée — {raison}`), pour que la règle 7 se
  lise sans ouvrir le corps.
- **Le test `grep -rn "INDEX.md" CLAUDE.md docs/tasks/CLAUDE.md` n'est pas vide** : `CLAUDE.md` nommait déjà
  `RULES_INDEX.md` et `MOTEUR_INDEX.md`, et la T4 y ajoute `docs/tasks/INDEX.md` par demande du cadrage. Ce qui est tenu
  est l'absence d'import : `grep -rn "@.*INDEX.md\|@.*SUIVI\|@.*DECOUPAGE" CLAUDE.md docs/tasks/CLAUDE.md` est vide.
- **`checklist.py` perd le rejeu `make validation STEP=`** (le tag `validation:` d'un bloc de code et son test) : hors
  périmètre nommé de cette task.
- **`tasks_index.py` ne recoupe pas la table `## Tasks` d'un README avec les en-têtes** : une task listée dans un README
  sans en-tête, ou l'inverse, ne fait pas rougir. À ouvrir si la dérive se voit.

## Journal des .agent

- `.agent/roadmap.md`, phase 3 : chaque case gagne une ligne `→ [README de l'étape](../../…)`, six lignes, aucun récit.
- `CLAUDE.md` racine : section « Pilotage et suivi », trois puces (`.claude/SUIVI.md`, `.claude/DECOUPAGE.md`,
  `docs/tasks/INDEX.md`), sans import.
- `.claude/agents/opus-moteur.md` : deux puces en tête de la discipline — lire le README de l'étape avant la task ; ne
  toucher ni `SUIVI.md`, ni `INDEX.md`, ni les README d'étape.
- `docs/tasks/README.md` : un paragraphe « Étapes et chantiers », dix lignes et ses liens.
- `docs/tasks/CLAUDE.md` : inchangé.
- Nouveaux, non importés : `.claude/DECOUPAGE.md`, `.claude/SUIVI.md`, `docs/tasks/INDEX.md` (généré),
  `docs/tasks/journal-plans-24-a-34.md` (clos), `docs/tasks/phase-3/` (six README, `VALIDATION.md`), ADR 0160.
