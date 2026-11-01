# Task 239 — Les trois ADR de la guideline §11.2, et la doctrine écrite réécrite au présent

**Étape :** phase-3/E0 · **Statut :** cadrée · **Dépend de :** — · **Vague :** V0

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

*À remplir par la livraison : `make context-size` racine avant/après (octets, tokens) ; le `grep` des quatre mots dans les
fichiers importés avant/après (compte de lignes) ; `make docs-check`, `make rules-check` (le recensement sur
`PROJECT_GUIDELINES.md` : mêmes règles citées avant et après) ; `make adr-index` 162 → 165.*

## Journal des .agent

*À remplir par la livraison : `.agent/ai.md` (réécrit), `.agent/architecture.md` (sous-arbre `AI/`, flux étape 5),
`.agent/plugin.md` (une ligne), `CLAUDE.md` racine (deux mentions) — chacun avec son ADR en lien.*
