# Étape 11 — journal de chantier

> **L'état officiel de l'étape est dans [`roadmap.md`](roadmap.md#etape-11)**, qui reste le seul
> endroit du dossier disant ce qui n'existe pas encore. Ce fichier porte le **chemin** — le
> découpage en tâches, ce que chacune vérifie et ce qu'elle a trouvé — et disparaît quand l'étape
> est livrée. Même contrat que [le journal de l'étape 6](etape-6-journal.md).
>
> Les quatre interdits de l'étape sont dans [`roadmap.md`](roadmap.md#etape-11) et ne sont pas
> recopiés ici.

**Objet : lire le `cost_modifier` que l'AST écrit déjà.** Ni corriger un parseur en premier, ni
toucher aux KPI en premier — voir l'ordre ci-dessous, qui est le sujet de l'étape autant que son
résultat.

<a id="reprise"></a>
## Reprise — mesurer, pas se souvenir

```bash
make start && make test && make stan
make ast-report LIMIT=5     # les trois doivent être à zéro ; s'ils ne le sont pas, c'est le sujet
git log --oneline -8
```

| # | Tâche | État |
|---|---|---|
| [0](#t0) | Ce qui est déjà mesuré, et qu'il ne faut pas re-dériver | **fait** (2026-08-06) |
| [1](#t1) | **Instrumenter avant de corriger** | **fait** (2026-08-07) — l'attendu était 2 cartes, [c'en est 11](#t1-compte) |
| [2](#t2) | Corriger la grammaire — ~~deux cartes, deux défauts~~ **11 cartes, quatre défauts** | à faire |
| [3](#t3) | Écrire le lecteur | à faire — **une décision en ouverture** |
| [4](#t4) | Les gardes | à faire |
| [5](#t5) | Remesurer ce que ça déplace | à faire |

---

<a id="t0"></a>
## 0. Ce qui est déjà mesuré — **fait**

Tout ceci est acquis et n'a pas à être re-dérivé. Le détail et les renvois de règle sont dans
[`roadmap.md`](roadmap.md#etape-11).

| Fait | Valeur |
|---|---|
| `cost_modifier` sur le coût propre | **35 nœuds, 27 cartes** (26 plats, 9 échelonnés) |
| sur le coût d'autres cartes | 14 nœuds, 11 cartes |
| sur un coût d'activation | 9 nœuds, 7 cartes |
| monnaie visée | `energy` 32 · `power` **+ domaine** 17 · `power` seul 2 |
| réductions échelonnées | 14, dont **12 avec leur ensemble compté** |
| capacités activées | 242, **toutes pourvues de leurs `costs`** |
| les trois rapports de santé | **zéro**, journal du 2026-08-06 compris |

**Le cas de référence** : `Rhasa the Sunderer`, energy 10 / power 1, texte réduisant la seule
`energy`. Réponse attendue du lecteur : `max(0, 1)` = **1 rune de son domaine**, jamais 0.

<a id="t0-piege"></a>
### Le piège que cette étape s'est déjà tendu

Le cadrage a d'abord annoncé « 242 capacités activées **sans** coût ». Le champ s'appelle `costs`
au pluriel, la mesure interrogeait `cost`, et les 242 sont en réalité toutes pourvues. C'est mot
pour mot l'erreur de l'[étape 9](roadmap.md#etape-9), commise en la citant.

**Toute affirmation de cette étape se vérifie contre la forme du schéma**
(`Resources/Schema/CardAst.schema.json`), jamais contre une clef supposée. La forme d'une `activated`
est `['costModifiers', 'costs', 'effect', 'kind', 'permissiveKeywordIds', 'useRestriction']`.

---

<a id="t1"></a>
## 1. Instrumenter avant de corriger — **fait** (2026-08-07)

**Cette tâche ne répare rien, et c'est délibéré.**

Les trois rapports sont à zéro avec un journal frais, pendant que deux cartes sont mesurablement
fausses. Ce n'est pas un défaut des rapports : la branche qui laisse tomber ces champs n'est pas
câblée à `AstDiscardJournal`. Le `CLAUDE.md` racine énonce déjà la règle — *« si vous ajoutez une
branche qui consomme et ne stocke rien, enregistrez-la là, ou la perte redevient invisible »*.

`DynamicCostReductionParser` prend donc un `AstDiscardJournal` optionnel comme les trois parseurs
déjà instrumentés, câblé par `AstAssemblerFactory` et nul partout ailleurs. **Trois sites** et non
deux : les deux annoncés, plus celui qui a tout révélé.

| Site | Ce qu'il enregistre |
|---|---|
| `::countedSet` | un qualificatif de l'ensemble compté que `TargetPhraseParser` n'a pas consommé |
| `::minimumCost` | la phrase énonce un plancher et le nœud garde `minimumCost: null` |
| `::trailingClause` | tout ce que la méthode a dépassé après avoir construit le modificateur |

Le troisième n'était pas demandé. Il l'a été parce que la méthode se terminait par un
`return $modifier` qui ne regardait jamais ce qui restait — et le commentaire du correctif Monch
nommait déjà cette perte sans jamais la chiffrer (« 6 other corpus cards … in ways not fully
understood »).

**Régénération strictement no-op** : 0 fichier différent sur 1 180, 100 % des cartes résolues,
`report-unresolved` et `report-unparsed` toujours à zéro. Instrumenter n'a rien déplacé, ce qui est
la condition pour croire ce que le journal dit ensuite.

<a id="t1-compte"></a>
### Le compte : 11 cartes, pas 2

```
DynamicCostReductionParser::trailingClause   9 cartes / 11 occ.
DynamicCostReductionParser::countedSet       2 cartes /  2 occ.
DynamicCostReductionParser::minimumCost      1 carte  /  1 occ.
```

Les deux premiers sites confirment exactement l'attendu — `Battering Ram` (sfd-012-221) et
`Shadowblade Lurker` (ven-096-166) pour l'ensemble compté, `Battering Ram` seul pour le plancher.
**Le troisième est le vrai chiffre de l'étape**, et il triple la tâche 2 :

| Perte | Cartes | Effet sur l'artefact |
|---|---|---|
| une **condition** finale entière | `Production Surge` sfd-076-221, `Shock Blast` ven-059-166, `Undying Loyalty` unl-168-219, `Keeper of Law` ven-119-166 | la réduction se lit **inconditionnelle** |
| la restriction **de zone** | `Void Drone` sfd-010-221, `Drag Under` sfd-164-221 | idem — et [la branche écrite pour l'attraper est morte](#t1-morte) |
| `instead` | `Master Yi, Unstoppable` unl-059-219 et unl-059a-219, `Concentrate` unl-091-219 | deux `static` aux conditions **emboîtées** (XP ≥ 6 et XP ≥ 11) et rien ne dit que la seconde remplace la première : à 11 XP un lecteur les **cumule** |

Vérifié dans les artefacts, pas déduit du journal : `sfd-010-221` est bien un `static` à
`condition: null`, `sfd-076-221` un `cost_modifier` posé dans une `sequence` sans condition nulle
part, `unl-091-219` deux `static` indépendants.

**Les onze se trompent dans le même sens** — chacune fait lire la carte **moins chère** qu'elle
n'est. C'est la confirmation empirique de ce que le cadrage affirmait : les valeurs publiées sont
des planchers.

<a id="t1-morte"></a>
### Une branche morte, trouvée par le site qu'on n'avait pas demandé

`Void Drone` et `Drag Under` ont un correctif écrit, commenté et argumenté : la clause
*« to play from anywhere other than your hand »* devait produire un `conditional` niant
`was_played_from_hand`. Elle ne s'exécute jamais. Le pas qui consomme `to play` juste après le mot
de direction passe **avant** la comparaison, donc la queue commence à `from` et ne peut pas égaler
le motif de huit tokens que la branche attend.

Zéro diagnostic, un correctif présent, et l'inverse de ce qu'il annonce dans l'artefact. C'est le
même genre que la [tâche 0](#t0-piege) : une affirmation vérifiée contre une intention plutôt que
contre la sortie.

<a id="t1-mutation"></a>
### Vérifié par mutation, pas par lecture

Comme pour le garde de l'axe des valeurs simulées ([étape 6, tâche 7](etape-6-journal.md#t7-balayage)) :

- neutraliser la branche `and enter ready` fait **apparaître** `Monch` (unl-035-219) dans
  `::trailingClause` avec l'échantillon `and entered_board ready` — le site réagit donc à une perte
  **nouvelle**, il ne récite pas une liste ;
- vider la liste des queues reconnues allonge l'échantillon de `Battering Ram` de
  `to a minimum of energy` **et ne fait réagir aucune autre carte** — la troncature sert donc à
  quelque chose, et aucune carte du corpus ne fait aujourd'hui suivre un compte d'un plancher
  légitime.

Contre-vérification du site `::minimumCost` sur le corpus entier plutôt que par mutation :
**6 cartes énoncent un plancher de coût**, 5 le portent dans leur artefact
(`Herald of Scales`, `Eager Apprentice`, `Applied Researchers`, `Vex, Cheerless`, `Stargazer`),
`Battering Ram` seule ne l'a pas. Le site est donc complet pour ce parseur, et le plancher des
autres passe par d'autres chemins qui, eux, le gardent.

---

<a id="t2"></a>
## 2. Corriger la grammaire — à faire

**11 cartes, quatre défauts distincts** — le cadrage en annonçait deux, la [tâche 1](#t1-compte) a
donné le vrai chiffre. Ils ne se règlent pas d'un correctif commun : les deux premiers sont un
choix de branche dans le compte, les deux autres une clause finale jamais lue.

| # | Défaut | Cartes | Ce qu'il faut |
|---|---|---|---|
| a | compte d'**événement** rendu comme un compte de zone, `minimumCost` perdu au passage | `Battering Ram` | `Needlessly Large Yordle` fait déjà `event_count` sur une formulation voisine — **choisir la bonne branche**, pas ajouter une capacité |
| b | zone **et** filtre de nom perdus → surcompte la trash entière | `Shadowblade Lurker` | le qualificatif est dans le texte, `TargetPhraseParser` ne le consomme pas |
| c | **condition finale** entière perdue → réduction inconditionnelle | `Production Surge`, `Shock Blast`, `Undying Loyalty`, `Keeper of Law`, plus `Void Drone` et `Drag Under` pour la zone | lire la queue au lieu de la dépasser ; pour les deux dernières, [la branche existe et est morte](#t1-morte) |
| d | `instead` perdu → paliers **cumulés** au lieu de remplacés | `Master Yi, Unstoppable` (×2), `Concentrate` | un palier supérieur **remplace** l'inférieur ; deux `static` sans lien ne le disent pas |

- [ ] Le `minimumCost` est un champ du schéma qui existe et reste `null` — le remplir, pas
      l'inventer.
- [ ] **Le docblock de la classe est faux et fait partie du correctif** : il affirme qu'un
      *« leading If <condition>, »* couvre `Production Surge` et `Undying Loyalty`, alors que ces
      deux cartes portent une condition **finale** (`This costs [E]2 less if you control a Mech.`)
      que rien ne lit. Une classe qui documente une couverture qu'elle n'a pas est ce qui a fait
      croire l'étape terminée à deux cartes près.
- [ ] Diff de corpus complet, avec **la copie du dossier avant** : les artefacts sont gitignorés,
      il n'y a pas de `git diff` de secours.
- [ ] Les trois rapports après, et les trois compteurs de `SILENT_DISCARD` de la tâche 1 doivent
      **baisser** — c'est désormais la mesure du progrès de cette tâche, chiffre par chiffre.

---

<a id="t3"></a>
## 3. Écrire le lecteur — à faire

<a id="t3-decision"></a>
### La décision à prendre en ouverture de séance

**Le lecteur modifie-t-il `isPayable`, ou ajoute-t-il un champ à côté ?**

| | Ce que ça implique |
|---|---|
| **modifier `isPayable`** | déplace des valeurs publiées de trois KPI **et** la ligne de base — dans le bon sens (les chiffres actuels sont des planchers) mais à assumer et à remesurer |
| **un champ séparé** | la discipline que `maxUses` a inaugurée : une réponse d'une autre nature vit sur son propre axe |

L'argument pour le champ séparé : une réduction a **trois parties** — le montant et la monnaie sont
dans l'AST et se dérivent, **si elle s'applique** est un état de partie, donc une hypothèse
d'appelant ([les hypothèses inertes](limits.md#hypotheses-inertes)). Replier un plafond dans une
probabilité est exactement ce que le [KPI 20](kpi-permission.md#kpi-20) refuse avec `payable` et le
[KPI 13](kpi-supply.md#kpi-13) avec `scaledCards`.

**Cette décision fixe la taille de la tâche.** À trancher avant d'écrire, pas pendant.

### Ce qu'il rend

- [ ] Les composantes réduites **`(E′, P′)`**, jamais un scalaire converti. Le converti se
      recalcule ensuite par `max(E′, P′)`.
- [ ] Le **domaine** d'une réduction de Power est conservé : réduire « 1 Power de Chaos » n'est pas
      réduire « 1 rune ».
- [ ] La part **échelonnée** est séparée de la part **plate** : la première dépend d'une quantité de
      partie, la seconde non.
- [ ] `minimumCost` est un plancher et s'applique en dernier.

---

<a id="t4"></a>
## 4. Les gardes — à faire

- [ ] **Rhasa ne descend jamais à zéro.** Le cas de référence, et celui qui attrape la soustraction
      sur le converti.
- [ ] Une réduction de Power **domaine-spécifique** ne réduit pas une rune d'un autre domaine.
- [ ] Le plancher de `Battering Ram` est respecté.
- [ ] `Shadowblade Lurker` compte les cartes **de son nom**, pas la trash entière.
- [ ] Un balayage, pas une liste : toute carte portant un `cost_modifier` passe le garde, donc la
      28ᵉ est couverte dès que le corpus l'apporte — l'idiome de
      `RiftboundDrawablePopulationTest`.

---

<a id="t5"></a>
## 5. Remesurer ce que ça déplace — à faire

- [ ] `make deck-remeasure` : les documents publient des valeurs que ce lecteur peut faire bouger,
      et **aucun test ne les garde** (les tests tournent sur fixtures, par choix).
- [ ] Si des valeurs bougent, elles ne peuvent que **monter** — lire le coût imprimé sous-estime
      toujours la jouabilité. Une baisse est un défaut, pas un raffinement.
- [ ] `make deck-baseline` en dernier, et vérifier le diff comme le 2026-08-06 : comparer les
      **multi-ensembles de valeurs** chemin par chemin, pour distinguer « une réponse a bougé » de
      « un deck a été ajouté ».

---

<a id="hors-perimetre"></a>
## Hors périmètre, et pourquoi

- **L'étape 10 (le playbook).** Elle demande de trancher l'[étape 4](roadmap.md#etape-4) d'abord —
  archétype comme prior déclaré. Les six guides de `.local/DeckGuide/` restent de la matière
  première ([note](roadmap.md#etape-10-matiere)).
- **La trash comme ressource disputée.** Que chaque `Recycle` payé à `Vi, Destructive` renchérisse
  Rhasa d'autant est réel et noté ([roadmap](roadmap.md#etape-11-trash)) : lire un coût est
  faisable, arbitrer une dépense entre deux consommateurs est une décision, donc de la simulation.
- **Les hypothèses d'appelant inertes.** Trois cas mesurés, aucun n'est un défaut de KPI. Leur
  place est le playbook, pas cette étape.
