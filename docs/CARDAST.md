# CardAst — le pipeline, et comment lui demander son état

> Point d'entrée du travail sur le pipeline CardAst. Remplace `CLAUDE_CODE_HANDOFF.md` comme
> document de référence : celui-ci reste consultable en **annexe historique**, pour le
> « pourquoi » de tel ou tel correctif, mais il ne décrit plus l'état courant.
>
> Lire aussi `docs/PROJECT_GUIDELINES.md` (déterminisme, vocabulaires fermés, changements
> ancrés dans les règles) et `src/Plugin/Riftbound/CLAUDE.md` (comment chercher une règle).

## Pourquoi ce document remplace le précédent

Le handoff **portait** l'état : « 868/952 résolues (91,2 %) », puis 92,1 %, puis 92,5 %… un
compteur recopié à la main à chaque session, et la prochaine carte à traiter listée à la
suite. Ça a marché tant que la métrique bougeait et qu'aucun outil ne la produisait.

Ce n'est plus vrai deux fois :

- **le corpus est à 100 % résolu**, donc le compteur qu'il suivait ne bouge plus jamais ;
- **trois commandes produisent l'état à la demande**, plus une par run. Un état recopié dans
  un fichier ne peut qu'être faux : celui du handoff annonçait encore 91,2 %.

Un document ne doit donc plus **contenir** l'état, mais dire **comment le demander**.

<a id="mesurer"></a>
## 1. Mesurer

```bash
make ast-generate      # régénère les 1 180 artefacts + le journal de run
make ast-report        # les trois rapports d'affilée (LIMIT=10 par défaut)
make ast-gaps          # le rapport complet dans var/cardast-gaps.md
```

Les trois commandes, et **ce que chacune peut voir** — c'est la seule chose à retenir :

| Commande | Lit | Répond à |
|---|---|---|
| `app:riftbound:cards:report-unresolved` | le tableau `diagnostics` | « un nœud n'a pas pu être construit » |
| `app:riftbound:cards:report-unparsed` | `_unparsedContext` | « un nœud a été construit **en jetant du texte** » |
| `app:riftbound:cards:report-gaps` | le **journal de run** + un scan | « le reste » : carte abandonnée et pourquoi, id dupliqué, anaphore non résolue, clause consommée **exprès** sans être représentée |

Surface d'options commune : `--dir`, `--limit`, `--format`, `--output`, `--fail-on-find`.
`report-unparsed` ajoute `--effect=<id>`, `report-gaps` ajoute `--category=<CAT>`.

### La métrique à suivre a changé de nature

**`report-unresolved` renvoie zéro et le restera.** C'est un bon résultat, et ça le rend
aveugle : il ne peut plus ni détecter une régression ni créditer un correctif. **Ce n'est plus
un signal de correction**, seulement un garde-fou qui doit rester silencieux.

Le taux qui bouge est celui de `report-unparsed` : **résoudre un nœud n'est pas le
comprendre**. Un parseur peut reconnaître `deal_damage`, émettre un nœud parfaitement valide,
et jeter la proposition qui disait *quelle* unité.

La colonne **WORDS** du rapport est le discriminant, et il faut la lire avant de se lancer :
un ratio mots/nœuds proche de 1 est du bruit de tokenisation (`gain_point` laisse traîner le
mot « point », le montant étant déjà parsé) ; au-delà de 3, c'est une clause perdue.

**Le ratio ne dit pas la difficulté.** `recycle` sortait à 2,3 mots/nœud — parfaitement
uniforme, 18 nœuds sur 22 valant exactement `the rest` — et c'était de l'anaphore, pas un
trailer. Uniforme ≠ simple.

### Le journal de run

`riftbound:ast:generate` écrit `var/cardast-run.json` **à chaque passage**, pas derrière une
option : un journal qu'on doit penser à activer est un journal qu'on n'a pas le jour où il
aurait servi. `--journal=""` le désactive ; une écriture qui échoue est signalée, jamais
fatale.

Il porte ce que **seule la boucle de génération a vu** : cartes abandonnées **avec la
raison**, ids vus deux fois, textes blanchis (`[NO TEXT]`), et les **rejets volontaires** des
parseurs. `report-gaps` le lit au lieu de re-déduire ; sans lui il tourne en mode dégradé et
le dit en tête.

<a id="discipline"></a>
## 2. La discipline, et pourquoi chaque point y est

Rien ici n'est théorique : chaque règle a été payée au moins une fois.

- **Ne jamais deviner comment un mot se canonicalise — le vérifier au tokenizer.** Trois fois
  de suite une comparaison écrite contre l'orthographe de surface n'a matché *aucune* carte :
  `exhausted` se canonicalise en `exhaust`, `enemy` en `opponent` (un token Player, pas un
  mot), `friendly` en `you`, et « at battlefields » au pluriel lexe en Object là où le
  singulier donne une Zone. Un petit script qui instancie `Lexer` + `LexiconIndex` +
  `SymbolIndex` coûte deux minutes.
- **Toujours partir du texte réel du corpus**, jamais d'une paraphrase retapée.
- **Toujours exécuter la vraie commande** ; ne jamais prédire le comportement d'un parseur en
  le relisant.
- **Zéro diagnostic ne veut pas dire correct.** Un chemin générique produit un résultat
  structurellement valide et sémantiquement faux. Inspecter le JSON produit.
- **Mesurer le diff sur tout le corpus**, avant/après, jamais sur la seule carte visée. Les
  artefacts sont gitignorés : prendre la ligne de base en **copiant le dossier** avant de
  régénérer, il n'y a pas de `git diff` de secours.
- **Un gros diff pour zéro gain est un signal d'erreur en soi.** Une passe a un jour touché
  229 fichiers sans faire bouger le compteur : la branche testait une variable assignée plus
  bas dans la méthode et ne se déclenchait jamais. Deux bugs de ce type (`$count`,
  `$namedConditions`) ont été trouvés ainsi, aucun par relecture.
- **Un lot qui répare un effet et en dégrade un autre**, ça arrive : `spend_buff` est passé de
  6 à 7 pendant que `move` s'améliorait, parce qu'un mot d'`ADJECTIVE_CONDITIONS` est aussi un
  nom. Seule la comparaison par effet le montre.
- **Consommer sans représenter est parfois pire que laisser dans `_unparsedContext`.** Si rien
  ne suit la clause, la consommer ne débloque rien et transforme une perte **visible** en
  perte invisible. Le faire uniquement avec une vraie représentation, ou l'enregistrer dans
  `AstDiscardJournal`.

<a id="rejets"></a>
## 3. Les rejets volontaires — `AstDiscardJournal`

Une clause qu'un parseur consomme **exprès** en ne stockant rien ne laisse **aucune trace** :
ni diagnostic, ni texte résiduel, ni référence pendante. C'est la catégorie la plus coûteuse,
parce que rien ne dit qu'elle existe.

`Ast/Diagnostics/AstDiscardJournal.php` est le canal. Il est passé par `AstAssemblerFactory`
aux parseurs concernés, **optionnel et `null` par défaut** : un parseur construit sans lui —
tout test unitaire — n'enregistre rien.

> **Si tu ajoutes une branche qui consomme sans rien stocker, enregistre-la.** Sinon la perte
> redevient invisible.

L'intérêt n'est pas de blâmer ces branches mais de les **tarifer**. Le commentaire du `here`
nu affirmait depuis longtemps « une simplification délibérée affectant beaucoup de cartes
**sans coût réel** » ; instrumenté, c'était **77 cartes sur 1 180**, chacune silencieusement
élargie de « à ce battlefield » à « n'importe où sur le plateau ». Corrigé le jour même. Un
site à trois cartes peut rester ; un site à quatre-vingts est une décision en attente.

<a id="discipline-schema"></a>
## 4. Discipline de schéma

- `AstAssembler::SCHEMA_VERSION` et le `schemaVersion` de `CardAst.schema.json` doivent bouger
  **ensemble** — ils ont divergé par le passé.
- Un champ **requis** oblige à synchroniser **tous** les sites de construction du nœud
  (`grep "'kind' => '…'"`), sinon les sorties existantes deviennent silencieusement invalides.
  Le nœud conditionnel en a neuf : `replacesPrevious` a donc été ajouté **optionnel**, émis
  seulement quand il vaut `true`, sur le modèle de `TriggeredAbilityNode.useRestriction`.
- Tout changement doit être **ancré dans une règle**, numéro **et** mécanisme. Un docblock qui
  cite « 164.2 » en en tirant la mauvaise conclusion a coûté une erreur propagée dans cinq
  KPI.
- `NoopJsonSchemaValidator` est toujours actif : **il n'y a pas de validation JSON Schema
  réelle branchée dans le pipeline**. « 100 % résolu » veut dire « aucun nœud `unresolved` »,
  pas « la sémantique est prouvée ».

<a id="aval"></a>
## 5. Ce que le pipeline alimente

L'AST n'est pas une fin : il nourrit les KPI d'analyse de deck
(`src/Plugin/Riftbound/document/deck-analyse/`). **Un KPI dérivé de l'AST ne vaut que ce que
vaut l'AST**, et ça s'est vérifié plusieurs fois :

- brancher la clause de limite de coût sur `play` a fait apparaître **3 cartes de plus** avec
  un « play from trash » — la borne d'usage de tout deck les contenant était sous-estimée ;
- deux défauts sur les tokens (le `repeat` non multiplié, 16 cartes ; le Might imprimé avec le
  symbole energy, 3 cartes) faussaient le KPI 24 sur **7 decks du corpus sur 16** : Jayce
  passait de +0,357 à +0,500 de Might, Garen doublait.

**Conséquence pratique** : après une correction de grammaire, remesurer les valeurs
documentées côté deck-analyse. Les gardes sur corpus réel de `RiftboundRecursionProfilerTest`
sont là pour crier quand la liste bouge — deux fois ils ont fait leur travail.

<a id="etat"></a>
## 6. Où en est le pipeline

Le tableau ci-dessous n'est **pas** l'état courant — demandez-le à `make ast-report`. C'est la
trajectoire, pour savoir si l'effort paie encore :

| | départ (2026-08-02) | après la série |
|---|---|---|
| Cartes perdant du texte | 252 / 1 180 (21,4 %) | **179 (15,2 %)** |
| Nœuds | 290 | **196** |
| Nœuds non résolus | 0 | 0 |

Ce qui reste n'est pas une liste de trous mais **des chantiers de modélisation**, chacun
demandant une décision :

| Chantier | Taille | Nature |
|---|---|---|
| **Paramètres d'événement** | ~45 cartes | Le vrai correctif des références pendantes : « When you ready a friendly unit, give **it** … » — l'unité rendue prête n'est capturée nulle part, le déclencheur ne retient que son *sujet* |
| Répartition de dégâts | 4 | « split among », « each of up to two units » |
| Montants dynamiques | 3 | « equal to my Assault », « equal to the damage marked on it » |
| Destinations restantes | 3 | « to a **different** battlefield » — la seule forme qui exigerait vraiment un ajout au vocabulaire `namedConditions` |
| Sujets composés | ~8 | Comparaisons de Might, adjectifs prénominaux, anaphores réciproques |

`gain_point` (20 nœuds) est du **bruit** : le mot « point » traîne à côté d'un montant déjà
parsé. À nettoyer côté lexique ou à ignorer.

## 7. Où est passé le reste

`docs/CLAUDE_CODE_HANDOFF.md` conserve, en annexe :

- le **journal des correctifs** carte par carte (« pourquoi ce code est écrit ainsi ») ;
- les **trous connus** volontairement laissés ouverts, référencés par
  `PROJECT_GUIDELINES.md` et `Resources/Schema/README.md` ;
- l'architecture détaillée des étages du pipeline.

Ses sections d'**état** (compteurs de résolution, « prochaine carte ») ont été supprimées :
elles annonçaient 91,2 % pour un corpus à 100 %, et les trois commandes les remplacent.
