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
| [1](#t1) | **Instrumenter avant de corriger** | à faire |
| [2](#t2) | Corriger la grammaire — deux cartes, deux défauts distincts | à faire |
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
## 1. Instrumenter avant de corriger — à faire

**Cette tâche ne répare rien, et c'est délibéré.**

Les trois rapports sont à zéro avec un journal frais, pendant que deux cartes sont mesurablement
fausses. Ce n'est pas un défaut des rapports : la branche qui laisse tomber ces champs n'est pas
câblée à `AstDiscardJournal`. Le `CLAUDE.md` racine énonce déjà la règle — *« si vous ajoutez une
branche qui consomme et ne stocke rien, enregistrez-la là, ou la perte redevient invisible »*.

- [ ] Câbler la branche `cost_modifier` à `AstDiscardJournal` (`Ast/Diagnostics/`) : un site
      d'enregistrement pour un `minimumCost` non repris, un pour un ensemble compté vide.
- [ ] Régénérer, puis lire `report-gaps` et compter les `SILENT_DISCARD`.
- [ ] **Vérifier par mutation** que le journal parle, comme pour le garde de l'axe des valeurs
      simulées ([étape 6, tâche 7](etape-6-journal.md#t7-balayage)).

**L'attendu est deux cartes. Si le compte est plus élevé, c'est lui le vrai chiffre**, et il change
la taille de la tâche 2. C'est exactement pourquoi l'instrumentation précède la correction :
l'étape 6 a payé 77 cartes pour apprendre qu'un `skip` non instrumenté coûte plus cher qu'il n'en a
l'air.

---

<a id="t2"></a>
## 2. Corriger la grammaire — à faire

Deux cartes, **deux défauts distincts**, et ils se trompent en sens opposés — donc pas un
correctif unique.

| Carte | Texte | Perdu | Nature |
|---|---|---|---|
| `Battering Ram` | « for each card **you've played this turn**, to a minimum of 1 » | `minimumCost` **et** l'ensemble compté | un compte d'**événement** rendu comme un compte de zone |
| `Shadowblade Lurker` | « for each card **with my name in your trash** » | zone **et** filtre de nom | surcompte la trash entière |

- [ ] `Needlessly Large Yordle` fait déjà correctement `event_count` sur une formulation voisine :
      commencer par lire cette branche-là. **C'est un choix de branche, pas une capacité à
      ajouter.**
- [ ] Le `minimumCost` est un champ du schéma qui existe et reste `null` — le remplir, pas
      l'inventer.
- [ ] Diff de corpus complet, avec **la copie du dossier avant** : les artefacts sont gitignorés,
      il n'y a pas de `git diff` de secours.
- [ ] Les trois rapports après, et le compte de `SILENT_DISCARD` de la tâche 1 doit **baisser**.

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
