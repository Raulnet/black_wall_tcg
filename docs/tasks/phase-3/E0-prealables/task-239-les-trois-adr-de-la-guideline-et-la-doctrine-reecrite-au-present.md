# Task 239 — Les trois ADR de la guideline §11.2, et la doctrine écrite réécrite au présent

**Étape :** phase-3/E0 · **Statut :** livrée · **Dépend de :** — · **Vague :** V0

**Cadrée le 2026-11-01** (Raulnet : « *Cadre la 239, les trois ADR de la guideline* »). **Task DOCUMENTAIRE**, la
dernière de l'étape E0 : zéro `src/`, zéro Docker, zéro test PHP ; trois ADR, quatre fichiers de doctrine réécrits,
cinq phrases balayées ailleurs. Affectée à `opus-moteur` ; un worktree n'est pas requis. Numéros libres : **ADR 0163,
0164, 0165**. Elle **ferme E0** : avec elle, les quatre tasks de l'étape sont livrées et l'étape E1 peut s'ouvrir.

Le fait qui la fonde est écrit dans la guideline §11.2 : « *Trois passages de la doctrine courante décrivent une IA que
l'étude a écartée. Ils ne sont pas réécrits ici : chacun demande un ADR et une réécriture au présent de son fichier* ».
Et la règle du dépôt qui l'impose est celle de `.agent/conventions.md` § « Où va l'historique » : **un fichier importé
décrit l'instant T ; quand une chose change, on remplace, on ne superpose pas** — l'ancien état et la raison vont dans
un ADR, ce qui reste est réécrit au présent, en une ou deux phrases, avec un lien. Depuis l'ADR 0159 (la phase 3 suit la
guideline), `.agent/ai.md` est importé à chaque session en décrivant un arbre de comportement que personne ne
construira : **deux vérités chargées en même temps**, ce que ce dépôt refuse partout ailleurs.

<a id="passages-239"></a>
## Les trois passages, et ce qui les remplace — recopié de la guideline §11.2

| Doctrine écrite | Ce que l'étude décide | Fiche |
|---|---|---|
| `.agent/ai.md` : un `BehaviorTree` à cinq priorités, une phase par numéro de tour, un `CardScorer` en produit de modificateurs | la chaîne à quatre étages (§7) ; la phase par la position et l'horloge (§6.3) ; le scorer linéaire existant **reste l'étage 4** et rien d'autre | `12-9-17`, `04-2-2`, `08-6-2` |
| `docs/PROJECT_GUIDELINES.md` §6 : « le game plan est un profil de poids » ; §8 : une matrice de poids par couple d'archétypes, interpolée par une distribution | le deck filtre par classes d'importance, le profil départage ; la Connaissance porte des **hypothèses de plans** avec plausibilité, jamais une interpolation de poids | `04-2-1` §8, `06-4-3` |
| `docs/PROJECT_GUIDELINES.md` §7 : un moteur de recherche Maxn / Expectiminimax / PIMC | **profondeur 1 par défaut**, le balayage terminal borné par le but et le budget ; une recherche plus profonde n'entre qu'après la confrontation et par une fiche | `09-7-5`, `12-9-17` §8 |

Et ce qui **reste vrai**, que la task ne touche pas : « *Le `Legend` comme prior précoce (§6 du même document) et la lecture
en différentiel des résultats de self-play (§8) restent vrais et sont repris ici (§2.2, §3.2, §7.3 étage 5)* ».

<a id="fichiers-239"></a>
## Ce qui existe, `fichier:ligne` — et ce que la guideline ne nomme pas

- `.agent/ai.md` (158 l., 9 314 o, **importé** à la racine) — `:22-36` « 1. BehaviorTree » avec les quatre nœuds et les
  cinq priorités ; `:38-44` la formule en **produit** `base × phase × board × combo × profile` ; `:73-77` « Chaque profil
  modifie le comportement global de l'arbre » et la table `attack_threshold / risk_tolerance / preferred_phase` ;
  `:101-105` « Valeur dynamique des cartes » dont « la phase de jeu (early/mid/late, déterminée par le numéro de tour) ».
  **Ce qui y est déjà vrai et reste** : l'ADR 0065 en tête, les paragraphes `ÉTAT —` (le scorer est une somme, neuf
  lectures citant leur règle, poids injectés, `uniform` seul comparable, `session_decisions`, `plays_everything`),
  l'optimiseur génétique, « Replay et What-If ».
- `docs/PROJECT_GUIDELINES.md` (382 l., non importé, mais **la doctrine fondatrice** que `CLAUDE.md` nomme « non
  négociable ») — §6 `:191-205` (le troisième point : « le game plan qui sort de cette analyse est un **profil de
  poids** ») ; §7 `:206-252` (le pipeline `:208-211` et le choix d'algorithme `:213-252`) ; §8 `:272-290` (la matrice
  `profil[mon_archétype][archétype adverse]` et l'interpolation). **Dans §7, l'inventaire des quatre sources de hasard
  et le paragraphe `rngSeed` / `rngDrawCount` sont VRAIS et cités par le moteur** : ils restent, mot pour mot. Dans §8,
  le sideboard, la population gelée et la lecture en différentiel restent.
- **Cinq mentions hors des trois passages**, que la guideline ne liste pas et qu'une réécriture qui les laisserait
  rendrait fausses par contraste :
  `.agent/architecture.md:89-96` (le sous-arbre `BehaviorTree/` dans la structure cible) et `:226` (« `AiEngine`
  consulte le `BehaviorTree`, le `CardScorer` et le `DecisionLogger` » dans le flux d'une partie) ;
  `.agent/plugin.md:45` (« L'IA dédiée peut surcharger le comportement générique du `BehaviorTree` ») ;
  `.agent/database.md:217` (« elles règlent le `BehaviorTree`, qui n'existe pas » — **vraie**, à garder, c'est un aveu) ;
  `CLAUDE.md:15` et `:339-340` (« a Maxn/Expectiminimax search engine », « Maxn/Expectiminimax + PIMC search »).
- `docs/guideline-ia-coach.md` §6.3 (phase et horloge du mode), §7 (les quatre étages, `:248-285`, dont §7.5 « Où cela
  vit »), §2.2, §3.2, §7.3 étage 5 — **les cibles des liens** que la doctrine réécrite porte.
- `docs/adr/0159-la-phase-3-suit-la-guideline-ia-et-coach.md` — nomme déjà les trois passages « à remplacer par ADR à
  l'étape 0, jamais par édition silencieuse ».
- `docs/adr/0000-format-des-adr.md`, `docs/adr/0161-*.md` — le gabarit et le dernier exemple ; `make adr-index`.
- `tools/docs/context_size.py` (`make context-size`) — la mesure du contexte auto-chargé ; `.agent/ai.md` est dans le
  bloc de la racine, donc la réécriture **se mesure**.

<a id="tranches-239"></a>
## Tranches

**T1 — ADR 0163 et `.agent/ai.md`** (la décision).
Livre : **ADR 0163** « La décision du CPU est une chaîne à quatre étages, pas un arbre de comportement » — Contexte :
les trois éléments de `ai.md` ; Décision : la chaîne §7, la phase par la position et l'horloge §6.3, le scorer linéaire
existant comme étage 4 ; Conséquences : `BehaviorTree/` et `AiEngine` ne sont pas construits, `preferred_phase` n'a
plus rien à régler, les deux nombres `design` restent des poids ; Corps : la ligne 1 de la table §11.2 et les trois
fiches **mot pour mot** (`12-9-17`, `04-2-2`, `08-6-2`, leur paragraphe de décision). `.agent/ai.md` réécrit au présent :
la section « 1. BehaviorTree » devient « 1. La décision — une chaîne à quatre étages » en **quatre à six lignes**, un
étage par ligne, lien vers §7 et l'ADR ; la formule en produit disparaît et le paragraphe `ÉTAT` qui la corrigeait
devient la phrase principale (le scorer est une somme pondérée de lectures, c'est l'étage 4) ; la table des profils
reste ([⚖️ n°2](#arbitrages-239)) mais sa phrase d'introduction dit ce qu'elle est — la source des deux poids `design` —
et non « modifie le comportement de l'arbre » ; « Valeur dynamique des cartes » : la phase est « la position et
l'horloge du mode (§6.3) », plus jamais le numéro de tour. **Rien n'est barré, rien n'est daté, aucun « ÉTAT — » ne
reste** : un `ÉTAT` est une superposition.
Vérifie : `make context-size` racine avant/après publié (l'attendu est une **baisse**) ; `make docs-check` ; `grep -n
"BehaviorTree\|produit\|numéro de tour" .agent/ai.md` vide.

**T2 — ADR 0164 et `PROJECT_GUIDELINES.md` §6, §8** (le plan).
Livre : **ADR 0164** « Le plan d'un deck est une hypothèse avec plausibilité, pas un profil de poids ni une matrice
interpolée » — Corps : la ligne 2 de la table et les fiches `04-2-1` §8, `06-4-3`. §6 : le troisième point devient « le
deck filtre par classes d'importance, le profil départage ; ce qui sort de l'analyse est un ensemble d'**hypothèses de
plans** avec leur plausibilité (guideline §4, §5) », le `Legend` comme prior **reste**, le point `GameStructure.json`
reste s'il est encore vrai (l'agent vérifie le champ et le dit). §8 : les deux premiers points (matrice, interpolation)
remplacés par deux phrases — l'archétype adverse est un modèle adverse à hypothèses pondérées (§3.2), et il **ne
choisit pas un profil de poids** ; sideboard, population gelée et différentiel **inchangés**.
Vérifie : `make docs-check` ; `grep -n "profil de poids\|matrice\|interpol" docs/PROJECT_GUIDELINES.md` vide.

**T3 — ADR 0165 et `PROJECT_GUIDELINES.md` §7** (la recherche).
Livre : **ADR 0165** « Profondeur 1 par défaut ; une recherche plus profonde n'entre qu'après la confrontation et par
une fiche » — Corps : la ligne 3 et les fiches `09-7-5`, `12-9-17` §8. §7.1 : le pipeline devient celui de la guideline
§7 (portes → espace de décision → comparaison en cinq étages et tirage à graine → profil de qualité), une ligne. §7.2 :
le titre devient « Ce que la décision parcourt », les trois points Maxn / PIMC / Expectiminimax remplacés par **un**
paragraphe (profondeur 1, balayage terminal borné par le but et le budget, graine ; la profondeur 2 nommée comme ce qui
n'entre qu'après la confrontation, §15) ; **l'inventaire des quatre sources de hasard et le paragraphe `rngSeed` /
`rngDrawCount` restent mot pour mot** ([⚖️ n°1](#arbitrages-239)) — seule la phrase « Utiliser Expectiminimax aux nœuds
concernés » tombe, le flag `isDeterministic()` restant nommé pour ce qu'il sert (le replay). §7.3 `LayersResolver`
inchangé.
Vérifie : `make docs-check` ; `grep -n "Maxn\|Expectiminimax\|PIMC" docs/PROJECT_GUIDELINES.md` vide ; les quatre
numéros de règle de l'inventaire toujours présents (`make rules-index GAME=riftbound` puis `make rules-check`, le
recensement bouge de zéro règle sur ce fichier).

**T4 — le balayage** (les cinq mentions).
Livre : `.agent/architecture.md` — le sous-arbre `BehaviorTree/` remplacé par ce que la guideline §7.5 « Où cela vit »
nomme ([⚖️ n°3](#arbitrages-239)), et l'étape 5 du flux d'une partie réécrite en une ligne (« le siège CPU décide par la
chaîne à quatre étages, `.agent/ai.md` ») ; `.agent/plugin.md:45` — une ligne (« l'IA d'un plugin fournit ses lectures,
ses portes et ses plans ; la chaîne est générique ») ; `.agent/database.md:217` — **inchangée** (vraie) ; `CLAUDE.md:15`
et `:339-340` — les deux mentions du moteur de recherche remplacées par « a depth-1 decision chain (guideline §7) »,
sans un mot de plus et **sans numéro de règle** (la section du fichier l'interdit). `.agent/roadmap.md` — rien, déjà au
présent.
Vérifie : `grep -rn "BehaviorTree\|Expectiminimax\|Maxn\|PIMC" CLAUDE.md .agent/ src/Plugin/Riftbound/.agent/` ne rend
que `.agent/database.md:217` ; `make context-size` racine avant/après publié ; `make docs-check`.

**Ordre** : T1 → T2 → T3 → T4, un commit par tranche (ADR et réécriture dans le même commit, c'est la règle : « *dans le
même commit, un ADR et sa ligne* »). `make adr-index` à chaque tranche.

<a id="arbitrages-239"></a>
## ⚖️ — posés avec recommandation, à confirmer par Raulnet avant lancement

1. **L'inventaire RNG et `rngSeed` de §7.2** : garder mot pour mot, ou réduire puisque le moteur les tient (`Boardgame`
   stocke la graine). **Recommandation : garder mot pour mot.** C'est vrai, cité par règle, et c'est ce qui fonde le
   déterminisme que la guideline §9 exige ; seul le choix d'algorithme était faux.
2. **La table des quatre profils de `.agent/ai.md`** (`attack_threshold`, `risk_tolerance`, `preferred_phase`) : garder
   ou retirer. **Recommandation : garder**, réintroduite pour ce qu'elle est : `.agent/database.md` dit que l'import des
   profils `design` reprend ses nombres de ce fichier — la retirer rendrait orpheline la provenance `design`. Seule la
   phrase « modifie le comportement global de l'arbre » tombe, et la colonne `preferred_phase` reçoit une note : « ne
   règle rien ».
3. **Le sous-arbre `AI/` de `.agent/architecture.md`** : le réécrire d'après la guideline §7.5 « Où cela vit », ou le
   réduire à `Decision/` sans détail. **Recommandation : d'après §7.5**, en six lignes au plus — l'arborescence cible est
   le seul endroit où un nouveau venu voit la forme avant le code, et la guideline a déjà tranché où chaque étage vit.
4. **Trois ADR ou un seul** : la guideline dit « chacun demande un ADR » et c'est **tranché par elle**, pas par cette
   task — trois.

<a id="sortie-239"></a>
## Sortie attendue

Une session ouverte à la racine charge un `.agent/ai.md` qui décrit la chaîne à quatre étages et rien d'autre ;
`docs/PROJECT_GUIDELINES.md` §6-8 dit ce que la guideline décide, avec ses quatre sources de hasard intactes ; aucun
fichier importé ne nomme un `BehaviorTree` sauf l'aveu de `database.md` ; `docs/adr/README.md` liste 0163-0165 ; E0 est à
4/4 et E1 peut s'ouvrir.

## Hors périmètre — nommé

- **Tout code** : `Core/AI/BehaviorTree/` n'existe pas et rien n'est à supprimer ; `FeatureScorerInterface` et les neuf
  lectures ne bougent pas.
- **La guideline elle-même** (`docs/guideline-ia-coach.md`) : elle décide, on ne la réécrit pas.
- **`docs/PROJECT_GUIDELINES.md` hors §6-8** — §4 et §5 (CardAst, `CardKnowledge`), §9 (snapshot), §12 (ordre
  d'implémentation) : s'ils ont vieilli, c'est une autre task, nommée ici pour ne pas être oubliée.
- **`.agent/lua.md`** : l'ADR 0159 dit qu'il reste ce qu'il est.
- **Les fiches de l'étude** (`docs/etude/fiches/`) : citées, jamais modifiées.

## Mesures

<a id="mesures-239"></a>
Rejouées dans le worktree, sur `main` = `b0bc2129` pour l'« avant » et après chacune des quatre tranches. Aucune
mesure de moteur : la task ne touche ni `src/` ni une donnée, donc `riftbound:game:measure` n'a rien à remesurer.

<a id="context-size-239"></a>
**`make context-size`** (octets / tokens approx.) :

| Répertoire | avant | après T1 | après T4 | écart |
|---|---|---|---|---|
| `.` (racine, `TOTAL importé par CLAUDE.md`) | 62 231 / 15 558 | 62 231 / 15 558 | 62 304 / 15 577 | **+73 / +19** |
| `src/Core/AI` (charge `.agent/ai.md`) | 71 407 / 17 852 | 71 103 / 17 776 | 71 176 / 17 794 | −231 / −58 |
| `src/Plugin/Riftbound/Game/Decision` | 107 623 / 26 906 | 107 319 / 26 830 | 107 392 / 26 848 | −231 / −58 |
| `.agent/ai.md` seul | 9 314 | 8 992 | 8 992 | −322 |

La racine **monte** de 73 octets : `.agent/ai.md` n'est pas dans le bloc de la racine (il se charge dans `src/Core/AI/`,
`src/Core/Optimizer/` et `Game/Decision/`, [ADR 0092](../../../adr/0092-le-contexte-se-charge-par-domaine-de-travail.md)),
donc sa baisse se lit sur ces trois répertoires ; à la racine, `.agent/architecture.md` baisse (8 221 → 8 158) et
`.agent/plugin.md` monte (4 811 → 4 937, le lien vers l'ADR 0163), `CLAUDE.md` +10 (24 077 → 24 087).

<a id="grep-239"></a>
**`grep -rn "BehaviorTree\|Expectiminimax\|Maxn\|PIMC" CLAUDE.md .agent/ src/Plugin/Riftbound/.agent/`** : **11 lignes
avant, 2 après** — `.agent/database.md:220` (l'aveu, gardé) et `.agent/roadmap.md:33` (« ne sont **pas construits** »,
déjà au présent, laissé comme le cadrage le dit). Les neuf retirées : `CLAUDE.md:15`, `:339`, `:340`, `.agent/ai.md:22`,
`:87`, `.agent/architecture.md:89`, `:96`, `:226`, `.agent/plugin.md:45`.

`grep -n "BehaviorTree\|produit\|numéro de tour" .agent/ai.md` : **2 lignes**, aucune dans un passage réécrit — `:16`
« *un produit du plan de jeu* » (le paragraphe ADR 0065, gardé tel quel) et `:129` « *que personne ne produit* »
(l'optimiseur) ; le produit de modificateurs et le numéro de tour ont disparu. `grep -c "ÉTAT" .agent/ai.md` : 4 → 0.

`grep -n "profil de poids\|matrice\|interpol" docs/PROJECT_GUIDELINES.md` : **3 lignes**, aucune dans §6 ni dans les
deux points remplacés de §8 — `:65` (table des couches, « profil de poids associé », hors §6-8), `:288` (« la matrice
complète de win-rate entre versions », §8 population gelée, gardée mot pour mot) et `:366` (§10, la même matrice de
win-rate). `grep -n "Maxn\|Expectiminimax\|PIMC" docs/PROJECT_GUIDELINES.md` : **2 lignes**, `:346` et `:382`, toutes
deux hors §7 (le `SearchEngine` de §11-12).

<a id="recensement-239"></a>
**Le recensement des citations** (`tools/rules/riftbound/cite-rulebook.py --format json`, par fichier) :

| Fichier | avant | après T3 | après T4 |
|---|---|---|---|
| `docs/PROJECT_GUIDELINES.md` | 22 règles (`115`, `116`, `124`, `187`, `312.2.d`, `340.1`, `359.3.d`, `409`, `417.5`, `445`, `469`, `470`, `475`, `476`, `477`, `479.2`, `479.4.b`, `480`, `481`, `482`, `483`, `707`), 1 inexistant (`480.5`) | identique | identique |
| `.agent/ai.md` | 9 (les neuf lectures) | identique | identique |
| `CLAUDE.md` (`rootClaude`) | 7 | 7 | 7 |

**Zéro règle de `PROJECT_GUIDELINES.md` perdue** : les quatre de l'inventaire (`116`, `480.5`, `115`, `417.5`) sont
toujours citées. Totaux : `docs/rules-citations.md` suivi portait 60 966 citations ; le recomptage au départ en rendait
déjà **60 960** (le fichier suivi avait 6 citations d'avance sur `main`) ; après T3 **60 980** = 60 960 + 20, les
citations recopiées par les trois ADR (15 + 2 + 3, des fiches qui citent `473.1.b`, `491.8.g`, `408.2`…). Toujours
1 970 règles. `make rules-index GAME=riftbound` puis `make rules-check` : vert (94 tests).

<a id="adr-index-239"></a>
**`make adr-index`** : 163 → **166 ADR** (0000 à 0165 ; le cadrage écrivait « 162 → 165 » en comptant sans l'ADR 0000).
**`make docs-check`** : vert à chaque tranche, 3 051 → 3 067 références `.md#ancre`, 0 cassée ; pire répertoire
`Game/Decision` 107 392 / 150 000. Au dernier commit, son `tasks-check` rougit **sur le seul `docs/tasks/INDEX.md`** :
l'en-tête passé à `livrée` le change, et l'index est régénéré par Fable (`make tasks-index`), pas par la task.

## Journal des .agent

- **`.agent/ai.md`** (T1, [ADR 0163](../../../adr/0163-la-decision-du-cpu-est-une-chaine-a-quatre-etages-pas-un-arbre.md)) — « 1. BehaviorTree » devient « 1. La décision — une chaîne à quatre
  étages », un étage par ligne avec ses liens à la guideline §7 ; « 2. CardScorer » devient « 2. Le scorer — l'étage 4
  de la comparaison », la formule en produit retirée et ce que disait son `ÉTAT` devenu la phrase principale ; « 3.
  DecisionLogger » devient « 3. Le journal des décisions (`session_decisions`) » ; la table des profils est réintroduite
  comme la source des deux poids `design`, `preferred_phase` marqué « ne règle rien » ; « Valeur dynamique des cartes »
  lit la phase sur la position et l'horloge (§6.3), et la note datée « Tenu depuis le … » est réécrite au présent ;
  l'optimiseur dit au présent qu'il est synchrone, sans Messenger. Aucun `ÉTAT —` ne reste (4 → 0).
- **`docs/PROJECT_GUIDELINES.md`** §6 et §8 (T2, [ADR 0164](../../../adr/0164-le-plan-d-un-deck-est-une-hypothese-avec-plausibilite.md)) ; §7.1 et §7.2 (T3, [ADR 0165](../../../adr/0165-profondeur-1-par-defaut.md)). Le champ
  `Legend Zone.visibility` de `GameStructure.json` **vaut déjà** `"Public Information"` : le « point de correction » de
  §6 n'était plus vrai et dit maintenant ce que le champ fonde.
- **`.agent/architecture.md`** (T4, ADR 0163) — le sous-arbre `AI/` suit la guideline §7.5 en cinq lignes
  (`LinearFeatureScorer`, `WeightProvenance`, et où la chaîne vit), l'étape 5 du flux d'une partie en une ligne.
- **`.agent/plugin.md`** (T4, ADR 0163) — une ligne : l'IA d'un plugin fournit ses lectures, ses portes et ses plans.
- **`CLAUDE.md`** racine (T4) — les deux mentions du moteur de recherche deviennent « a depth-1 decision chain
  (guideline §7) », sans numéro de règle (`rootClaude` 7 → 7).
- **`.agent/database.md:220`** et **`.agent/roadmap.md:33`** — inchangés, vrais.
