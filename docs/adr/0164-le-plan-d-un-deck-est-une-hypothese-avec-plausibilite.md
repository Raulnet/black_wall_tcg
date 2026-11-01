# ADR 0164 — Le plan d'un deck est une hypothèse avec plausibilité, pas un profil de poids ni une matrice interpolée

**Date** : 2026-11-01
**Statut** : acceptée
**Décideur** : Raulnet (Q41 tranchée le 2026-10-31, `06-4-3` validée le 2026-10-22, les fiches de l'étude validées le 2026-11-01)
**Task** : `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` (T2)

## Contexte

`docs/PROJECT_GUIDELINES.md` §6 disait que le game plan sortant de l'analyse d'un deck est un profil de poids pour la
fonction d'évaluation, et §8 que ce profil devient une matrice par couple d'archétypes, interpolée par la distribution
de l'archétype adverse ; la guideline `docs/guideline-ia-coach.md` §11.2 nomme ce passage comme le deuxième des trois
que l'étude a écartés. Les deux sections, **telles qu'elles étaient** (`docs/PROJECT_GUIDELINES.md`, commit
`30ea5d7f`, lignes 191-205 et 272-290), mot pour mot :

````markdown
## 6. Couche 2 — Deck & game plan

- Signaux d'archétype dérivés du deck (agrégation des `CardKnowledge`) : centre de
  gravité de la courbe d'Energy, densité Hunt/Assault (aggro/Conquer) vs
  Vision/Predict/Draw (control/Hold), concentration de paires à haute synergie avec
  courbe basse (combo).
- Le **Legend** (la 41ᵉ carte) sert de **prior précoce** sur l'archétype adverse, avant
  toute carte jouée — à dériver offline (table Legend → distribution d'archétypes
  typiques dans le méta courant), affiné en direct ensuite.
- Le "game plan" qui sort de cette analyse est un **profil de poids** concret pour la
  fonction d'évaluation runtime — pas du texte descriptif.
- **Point de correction identifié** : `GameStructure.json` a un champ
  `Legend Zone.visibility` vide (`""`). Il doit être `"Public Information"` — sans ça,
  l'inférence par Legend n'a pas de fondement légal dans le modèle de zones.

[…]

## 8. Couche 4 — Matchup & meta

- Le profil de poids devient une **matrice** `profil[mon_archétype][archétype adverse]`,
  pas un vecteur unique par deck.
- L'archétype adverse est inféré en direct (prior via Legend, affiné par les cartes
  révélées) comme une distribution de probabilité, pas une étiquette dure — le profil de
  poids utilisé est une interpolation pondérée par cette distribution.
- **Sideboard (40+8)** : entre les parties d'un même match, décision d'optimisation
  combinatoire à faible échelle (8 cartes max) — exhaustif ou glouton, toujours
  déterministe. Réutilise les cartes étiquetées "contre" tel archétype dans le graphe de
  synergie (§5.2).
- **Boucle self-play** : évaluer tout candidat contre **toute une population de versions
  gelées**, jamais seulement contre la dernière — pour éviter le cycle non-transitif
  inhérent à un métagame TCG (aucun deck n'est universellement dominant). Garder la
  matrice complète de win-rate entre versions plutôt qu'un rating scalaire (Elo/Glicko)
  tant que la transitivité du méta n'est pas empiriquement établie.
- Résultats de self-play à lire en **différentiel** (variation d'un seul paramètre à la
  fois), jamais en absolu — la fonction d'évaluation elle-même peut être mal calibrée.
````

## Décision

Le deck filtre par ses classes d'importance et le profil de l'IA départage ; ce qui sort de l'analyse d'un deck est un
ensemble d'hypothèses de plans avec leur plausibilité, et l'archétype adverse est un modèle à hypothèses pondérées qui
ne choisit aucun jeu de poids — jamais une matrice de poids interpolée.

## Conséquences

- `docs/PROJECT_GUIDELINES.md` §6 : le troisième point dit « le deck filtre, le profil départage » et nomme les
  hypothèses de plans (guideline §4, §5, §7.3) ; le `Legend` comme prior précoce **reste**.
- `docs/PROJECT_GUIDELINES.md` §6 : le « point de correction » `GameStructure.json` n'est plus vrai — le champ
  `Legend Zone.visibility` vaut `"Public Information"` — et se réécrit au présent comme ce qui fonde l'inférence par
  Legend.
- `docs/PROJECT_GUIDELINES.md` §8 : la matrice `profil[mon_archétype][archétype adverse]` et l'interpolation sont
  remplacées par deux phrases (le modèle adverse de la guideline §3.2 ; il ne choisit aucun jeu de poids) ; le
  sideboard, la population gelée, la matrice de win-rate entre versions et la lecture en différentiel **restent mot pour
  mot**.
- L'optimiseur continue de régler le profil (l'étage 4 de la comparaison) sans toucher à la règle de valeur du deck :
  aucun nombre ne traverse la frontière.

## Corps

`docs/guideline-ia-coach.md` (commit `fb461062`), §11.2, la ligne 2 de la table, mot pour mot :

| Doctrine écrite | Ce que l'étude décide | Fiche |
|---|---|---|
| `docs/PROJECT_GUIDELINES.md` §6 : « le game plan est un profil de poids » ; §8 : une matrice de poids par couple d'archétypes, interpolée par une distribution | le deck filtre par classes d'importance, le profil départage ; la Connaissance porte des **hypothèses de plans** avec plausibilité, jamais une interpolation de poids | `04-2-1` §8, `06-4-3` |

`docs/etude/fiches/04-2-1-fonction-objectif-du-deck.md` (commit `f34bcdba`), § « 4. Décision et pourquoi », mot pour
mot :


**Décision proposée :**
1. **L'origine de la fonction objectif : dérivée, puis confrontée.** Le format est déjà posé en `11-9-4` (classes d'importance par (archétype, objectif de position)). Le chapitre 2 fixe l'**origine** : l'archétype d'un deck et son plan sont **dérivés de l'étude du deck** (le dériveur de playbook, les chaînes de l'index d'interactions, les familles de KPI), les classes d'importance viennent du **gabarit de l'archétype** (donnée de Playbook), et la **confrontation** (simulation, snapshots, guides) valide ou corrige. C'est la règle du dépôt depuis le 2026-08-14 : le plan se dérive puis se confronte. Une étiquette écrite à la main (« ce deck est agro ») est une **hypothèse** à confronter, jamais une donnée que le moteur croit.
2. **Les caractéristiques sont de deux natures, et on ne les mélange pas.** Le livre met dans `φ(S)` des grandeurs lues (score, occupation) et des notions dérivées (souplesse, inévitabilité, pression). Chez nous : les **lectures d'état** (`StateReading` : points, main, Might, présences, `03-1-1`) sont des lectures fondées sur une règle, sans opinion ; les **termes dérivés** (souplesse = `|D(S)|`, classe d'inévitabilité, pression, qualité de main) sont calculés par l'évaluateur depuis les lectures, la plage et le Playbook. Le garde de `ActionFeature` (« une feature est une lecture, un poids est une opinion ») tient : **aucun terme dérivé n'entre dans les lectures**. Ce sont les classes d'importance du deck qui donnent un poids aux deux natures.
3. **La qualité de main reçoit une définition.** Le livre l'emploie sans la définir ; l'exemple Lux la précise : la part des cartes en main qui **servent une étape d'un Play viable du portefeuille dans l'horizon** (c'est la valeur marginale du chapitre 3, `05-3-1`), en classes. Jamais une note de « bonne carte ».
4. **Le cas Lux est notre premier test d'archétype.** Le corpus porte Lux Infinite Combo (boucle de `limits.md#boucles-de-ressources`, plan dérivé et confronté au guide) ; le scénario du livre devient un scénario scripté (Q21) : même plateau, un Scout qui peut conquérir, évalué sous l'objectif de Lux et sous un objectif agressif ; les verdicts doivent différer (garder le Scout contre conquérir). C'est le test déjà prévu par `11-9-4`, avec un deck nommé.
5. **Vocabulaire, reconfirmé (Q32).** *Fonction objectif* : la règle de valeur du deck, stable sur la partie. *Objectif de position* : pousser ou tenir, propriété de l'état (`08-6-1`). *Plan* : élément du portefeuille. La question du livre « quel est ton objectif ce tour-ci ? » porte sur l'objectif de position, pas sur la fonction objectif.
6. **Deux couches de poids, à ne pas confondre.** Le dépôt porte déjà des poids **mesurés** par l'optimiseur (`heuristic_weights`, provenance `measured`, sur les lectures du profil d'IA). Ce sont les poids du **profil qui départage**, pas la fonction objectif du deck. Le livre, lui, fait peser les caractéristiques **par le deck**. Les deux couches coexistent ; **comment elles se composent sans produire une somme calibrée** est la question Q41.

**Pourquoi :**
- Dériver puis confronter est la seule origine compatible avec la stratégie de validation du projet (analyse, simulation, parties réelles) ; une étiquette déclarée ne serait confrontable à rien.
- Séparer lectures et termes dérivés garde la frontière que le code tient déjà et que `docs/PROJECT_GUIDELINES.md` impose.
- Donner une définition à la qualité de main évite de laisser entrer une heuristique de « valeur de carte » par la porte du vocabulaire.

**Alternatives considérées :**
- *Un objectif codé par archétype dans le plugin* : refusé (logique en données, code générique ; c'est la règle « avancer par Set, code générique »).
- *Une fonction objectif unique pour tous les decks* : refusée (le livre, et le cas Lux).
- *Des poids numériques appris par l'optimiseur comme fonction objectif du deck* : non refusé mais **séparé** : l'optimiseur règle le profil, pas le deck (Q41).

**Ce qui ferait changer la décision :** si la dérivation classe mal l'archétype de nombreux decks face aux guides (confrontation), les gabarits se révisent ; si les classes d'importance ne séparent pas deux decks jugés très différents, cinq classes (`11-9-4`).

Et son § « 8. Réponse à Q41 (2026-10-31, Raulnet) », que la guideline §11.2 cite, mot pour mot :


**Tranché : le deck filtre, le profil départage.** Les deux couches ne se multiplient jamais :

1. **Les classes d'importance du deck** (Playbook, par archétype, `11-9-4`) agissent en **porte** : elles trient les options par **dominance** sur les caractéristiques que cet archétype déclare importantes. Une option dominée sur ce qui compte pour le deck est écartée ; ce qui passe est l'ensemble des options que le deck juge équivalentes.
2. **Les poids du profil d'IA** (`heuristic_weights`, provenance `neutral` / `design` / `measured`) ne s'appliquent **qu'entre les options restantes**. Ils départagent, ils ne reclassent pas ce que le deck a écarté.

**Pourquoi :** c'est la décision du 23:34 (le deck définit le plan, le profil départage) rendue opérationnelle, et c'est la seule composition où **aucun nombre ne traverse la frontière** : les classes restent ordinales, les poids restent sur des lectures, et l'optimiseur continue de régler le profil sans jamais toucher à la règle de valeur du deck. Un produit des deux fabriquerait la somme calibrée que `docs/PROJECT_GUIDELINES.md` interdit.

**Alternatives écartées :** *le profil filtre, le deck départage* (le deck cesserait d'être la règle de valeur première) ; *le deck choisit les lectures, le profil les pondère* (une seule note, le deck ne serait plus qu'un vocabulaire). *Reporter après `11-9-4`* : non retenu, la composition se tranche indépendamment de la forme exacte des classes.

**Ce qui la renverserait :** si, sur les scénarios scriptés, la porte du deck laisse presque toujours une seule option (le profil ne départage jamais) ou presque toutes (le deck ne filtre rien), la granularité des classes (`11-9-4`, trois ou cinq) est à revoir avant la composition.

`docs/etude/fiches/06-4-3-plage-de-continuations.md` (commit `f34bcdba`), § « 4. Décision et pourquoi », mot pour mot :


**Décision validée (2026-10-22) :**
1. Une **ligne** est une référence à un **Play ou plan du catalogue adverse** (même entité que nos Plays, §3.10). La plage est un ensemble de lignes avec une plausibilité relative.
2. **Niveau 1** (pas de decklist adverse) : a priori tiré du catalogue de la **légende** (si elle est publique, à confirmer). **Niveau 2** : affiné par la decklist adverse (les lignes qui exigent des cartes absentes de la liste sont retirées).
3. La plausibilité est **relative et normalisée à l'intérieur de la plage** : normaliser est naturel pour une croyance (alternatives qui se partagent la plausibilité), contrairement à la valeur d'une option (§3.8). En première version, **classes qualitatives** (peu plausible / plausible / dominante) plutôt que probabilités calculées.
4. `ε` est un **seuil d'inclusion sur l'échelle de plausibilité**, **distinct de `θ`** (seuil de valeur d'une option, échelle 0-10). Il ne se lit donc pas sur l'échelle des valeurs d'options. Sa forme (absolue ou relative à la ligne dominante) reste à fixer.
5. **Une observation faible n'élimine jamais une ligne** ; seule une impossibilité dure (carte déjà épuisée, règle) le fait.
6. Le suivi des **cartes** reste une couche secondaire (cases « comptage », « probabilités de pioche »), pas la forme principale de la croyance.

**Pourquoi :**
- Le livre déplace l'inférence des cartes vers les plans ; c'est aussi cohérent avec 3.3 (l'IA ne voit pas la main).
- Réutiliser les Plays comme « lignes » évite un second vocabulaire et profite de la découverte de jeux.
- Les probabilités calculées demandent des vraisemblances non calibrées ; des classes suffisent pour un coach.

**Alternatives considérées :**
- *Distribution complète sur les mains possibles* : refusée comme forme principale (état énorme, hors sujet pour le livre) ; gardée en couche secondaire.
- *Familles génériques de lignes* (pression sur les champs de bataille, qualité de ressources à long terme, combo différé) : **repli** si les catalogues par légende sont trop coûteux à écrire (voir Q23).

**Ce qui ferait changer la décision :** des catalogues adverses impossibles à tenir à jour, ou des relecteurs qui n'arrivent pas à classer les lignes de la même façon.

## Origine

`docs/guideline-ia-coach.md` §11.2 (commit `fb461062`) ; `docs/etude/fiches/` (commit `f34bcdba`) ;
`docs/PROJECT_GUIDELINES.md` avant réécriture (commit `30ea5d7f`) ; la task-239 (T2), consignée le 2026-11-01.
