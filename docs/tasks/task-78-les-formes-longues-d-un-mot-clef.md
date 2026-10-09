# Task 78 — les FORMES LONGUES d'un mot-clef : un texte qui égale la définition EST le mot-clef

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05 (décision Raulnet : « *on peut appliquer ta première recommandation,
normaliser la grammaire. Voir aussi si d'autres mécaniques de règle n'ont pas le même souci* »),
HORS plan 8 — une task CardAst, pas une task de moteur. Affectée à OPUS** (`opus-moteur`, effort
medium, en worktree, un seul agent, une commande à la fois). **Un ⚖️ tranché par Raulnet, deux
tranchés par la règle.** Zéro JS/CSS, zéro schéma Boardgame ; **le schéma CardAst monte** (2.156 →
2.157).

## Le fait

Trois sets ont précédé le mot-clef que le quatrième a introduit, et leurs cartes écrivent en toutes
lettres ce que le texte de rappel du mot-clef dit entre parenthèses. La grammaire les lit comme
deux choses différentes, et tout ce qui compte des nœuds (le moteur, la couverture, le backlog,
l'index d'interactions, les KPI) les voit différentes.

**Mesuré le 2026-09-05 sur `main` `6d13efb2`** — le relevé prend chaque texte de rappel
`[Mot-clef N] (…)` imprimé au corpus (17 mots-clefs en portent un), le cherche phrase par phrase
dans le texte de règle des cartes qui **ne portent pas** le mot-clef, puis refait la passe à la
main sur les 24 actions définies aux 407-445 :

| mot-clef | règle | forme longue au corpus | cartes | ce que l'artefact écrit AUJOURD'HUI |
|---|---|---|---|---|
| `[Burn 2]` | 440 | « *put the top 2 cards of your Main Deck into your trash* » | `Minefield` (sfd-212-221) | `place_in_zone` (main_deck:top → trash, `exactly 2`) |
| `[Predict 2]` | 436 | « *look at the top two cards of your Main Deck. You may recycle one or both of them. Put those you don't back in any order* » | `The Candlelit Sanctum` (ogn-291-298) | `place_in_zone` → main_deck (une suite de pas) |
| `[Backline]` | 800 (Vendetta) | « *I must be assigned combat damage last* » | `Caitlyn, Patrolling` (ogn-068-298), `Soraka, Wanderer` (sfd-173-221, sfd-239-221) | une capacité `static` de la famille `replacement`/`assignment` — à relever |

**Et rien d'autre**, ce qui vaut d'être écrit : `[Accelerate]`, `[Deflect]`, `[Ganking]`,
`[Temporary]`, `[Level]`, `[Flow]`, `[Stun]`, `[Empower]`, `[Hunt]`, `[Vision]`, `[Tank]`,
`[Shield]`, `[Assault]` n'ont **aucune** forme longue au corpus (0 carte chacun). Les onze cartes
« *look at the top N cards … draw one … recycle the rest* » (Ivern, Ornn, Rift Herald, Stacked
Deck, Lightning Rush…) ne sont **pas** des Predict : elles piochent, la 436 ne pioche pas. `Void
Hatchling` (« *look at the top card first. You may recycle it* ») est un **Replacement** et non un
`[Vision]`. `Death from Below` (« *you may play this from your trash for …* ») n'est pas un
`[Flow]` : c'est un `play` conditionnel en résolution (419.3), déjà nommé par la 65.

```
135.2.d.3. The presence, absence, or exact wording of reminder text has no effect on game function.
440.1.     Burning is the act of moving cards from the top of a player's Main Deck to their trash.
440.2.     This action is formatted as "Burn X."
436.1.     [Predict X — look at the top X cards of your Main Deck, recycle any number, put the rest
           back in any order]
```

**Le ⚖️ que Raulnet a tranché, et le sens de la décision** : la 440.1 définit le Burn par
l'**acte**, la 440.2 par la **forme**. Lire la 440.2 comme une condition (« *n'est un Burn que ce
qui est imprimé "Burn X"* ») ferait de `Minefield` un déplacement de cartes qui ne déclenche jamais
« *when you burn* » ; lire la 440.1 en fait un Burn. **Décision (2026-09-05) : la définition
l'emporte sur la forme** — un texte qui égale la définition d'un mot-clef **est** ce mot-clef, et
la grammaire le normalise. Ce n'est PAS la 135.2.d.3 (qui parle du rappel) mais son miroir : le
rappel **est** la définition, donc un texte de règle identique au rappel dit la même chose. La
stance « offrir moins que la règle, jamais plus » ne s'applique pas ici : une écoutante
« *when you burn* » qui **manquerait** Minefield jouerait faux dans l'autre sens.

**Ce que ça ne décide pas** : aucune écoutante `burn` n'existe au corpus (0 nœud), donc la
conséquence en partie est vide aujourd'hui ; ce qui change est **l'identité du fait** dans tout ce
qui lit les artefacts.

## Mesure d'entrée (à rejouer)

`make ast-report` (les trois rapports, avant) ; coverage **46 / 227 / 907** (main `6d13efb2`,
après la 73) ; `make mechanics-backlog` — les lignes `place_in_zone`, `burn`, `predict`,
`backline` ; les quatre artefacts ci-dessus recopiés (le nœud actuel, pour le diff) ; **le relevé
rejoué** avec l'outil de la tranche 1, pour que sa liste soit celle du code et non celle de ce
dossier.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Ast/Grammar/ActionEffectParser.php:369-380` — le site qui a ajouté
  `place_in_zone` **pour Minefield** (« *put THE TOP 2 CARDS OF YOUR MAIN DECK into your trash*
  (Minefield sfd-212-221) names its source exactly the way …* ») : c'est le point où la forme longue
  a été rangée sous le verbe générique, avec la carte nommée dans le commentaire ;
- `src/Plugin/Riftbound/Ast/Grammar/EffectVerbMap.php:105-121` — `'burn' => 'burn'`, distinct de
  `burn_out` (431) ; `:70/:88` `score`/`scores` → `gain_point` (le précédent d'une **synonymie**
  déclarée dans la table des verbes) ;
- `src/Plugin/Riftbound/Ast/Grammar/KeywordAbilityResolver.php` — ce qu'un `[Mot-clef N]` devient
  (le nœud `burn {amount}`, le nœud `predict`, le mot-clef `backline`) : **la cible de la
  normalisation est le MÊME nœud**, produit par le même code, jamais une copie ;
- `src/Plugin/Riftbound/Ast/Grammar/CostClauseParser.php:363` — `[Burn 1]` comme **coût** ;
- `src/Plugin/Riftbound/Ast/Grammar/AstAssembler.php` `SCHEMA_VERSION`, `Resources/Schema/
  CardAst.schema.json:19` — les deux sites qui montent ensemble (`docs/CARDAST.md:216`) ;
- `src/Plugin/Riftbound/Resources/Knowledge/KeywordDictionary.json:594` `backline` (`defined:
  true`, `DEFENSE`), `EffectDictionary.json` `burn` / `predict` ;
- `src/Plugin/Riftbound/Command/RiftboundDiscoverKeywordsCommand.php` — **le garde d'entrée du
  vocabulaire** (`riftbound:keywords:discover`) : « *un set arrive avec de nouveaux mots-clefs et
  rien ne les annonce* ». Le relevé de cette task est son **jumeau** : un set arrive avec un
  mot-clef qui **rebaptise** une forme longue déjà imprimée, et rien ne l'annonce non plus ;
- `docs/CARDAST.md` — la discipline (« *structurellement valide, sémantiquement faux, invisible
  aux trois rapports* » — exactement le cas d'un `place_in_zone` qui est un Burn) ;
- `src/Plugin/Riftbound/Resources/Knowledge/CardAst/*.json` — 1 180 artefacts,
  `computedFromRulesTextHash` : une normalisation ne change pas le texte, donc le hash ne bouge pas
  et **c'est la version du schéma qui dit que l'artefact a changé**.

## Spécification — trois tranches, un commit chacune

### T1 — le RELEVÉ devient un garde, à côté de `keywords:discover`

1. **Tranché par la règle du dépôt** (« *écarter est permis, écarter en silence ne l'est pas* ») :
   le relevé de ce dossier s'écrit comme une **commande** et non comme une mesure jetable —
   `riftbound:keywords:long-forms` (ou une section de `riftbound:keywords:discover`, au choix du
   code : un garde d'entrée de plus dans la même famille). Elle prend chaque texte de rappel
   imprimé au corpus, le cherche **phrase par phrase** dans les textes de règle des cartes sans le
   mot-clef, et publie `{mot-clef, règle, carte, phrase}` ; `--write` n'existe pas (rien à écrire
   dans un dictionnaire — c'est la grammaire qui change). Elle **liste les 24 actions des 407-445**
   qui n'ont pas de mot-clef imprimé (`Draw`, `Kill`, `Recycle`…) comme hors de sa portée, pour que
   personne ne lise « 0 » comme « rien ».
2. Elle rend aujourd'hui **exactement** les trois lignes du tableau (4 cartes, 5 identifiants avec
   la variante), et le test le tient sur les artefacts. Les faux positifs du relevé manuel (les
   onze « *look at the top N* », Void Hatchling, Death from Below) doivent en être **absents** — si
   la phrase du rappel matche une carte qui n'est pas le mot-clef, c'est le relevé qui est trop
   large, et il faut dire pourquoi (la 436 ne pioche pas ; un Replacement n'est pas une action).

### T2 — la grammaire NORMALISE, et le dit

3. **Tranché par Raulnet (⚖️ n°1)** : la forme longue produit **le nœud du mot-clef**, par le même
   code (`KeywordAbilityResolver` pour `backline` et `predict`, la table des verbes pour `burn`),
   jamais un second chemin qui rendrait « le même » nœud à la main. Trois sites :
   - `burn` : « *put the top N cards of [your|their] Main Deck into [your|their] trash* » → `burn
     {amount: N}`, **avant** que `ActionEffectParser:369` ne la range en `place_in_zone` ; le
     commentaire qui nomme Minefield est **réécrit** (il dit le contraire aujourd'hui) ;
   - `predict` : « *look at the top N cards of your Main Deck. You may recycle [any number|one or
     both|…] of them. Put [the rest|those you don't] back in any order* » → `predict {amount: N}`
     (la forme de `[Predict N]`, 436.1) ; **pas** les formes qui piochent (Stacked Deck) ;
   - `backline` : « *I must be assigned combat damage last* » comme capacité seule → le mot-clef
     `backline` (la même chose que `[Backline]`, 800), et `tank` pour « *first* » si une carte
     l'écrit (0 aujourd'hui : le dire, ne pas l'écrire).
4. **⚖️ n°2 — tranché par la règle de `docs/CARDAST.md` : une normalisation se TRACE.** Le nœud
   produit porte `normalizedFrom: "long_form"` (ou le champ que le schéma suggère — un seul, fermé,
   absent partout ailleurs) : un lecteur qui compare Minefield à Kennen doit pouvoir voir que
   l'un a été **lu** et l'autre **normalisé** ; sans ça, la task-77 a montré qu'« *un chantier ne se
   suit pas au grep* ». Schéma **2.157**, `$comment` qui cite ce dossier et la décision.
5. `riftbound:ast:generate` : **exactement 4 cartes** (5 artefacts) bougent, aucun diagnostic
   nouveau, `report-unresolved` / `report-unparsed` / `report-gaps` **identiques** (le texte n'a pas
   changé, seule sa lecture) ; `riftbound:index:build` rejoué — l'index d'interactions gagne
   `event:burn` là où Minefield écoute ou produit, et c'est à publier.

### T3 — ce que le moteur en fait, mesuré et publié

6. **Aucune ligne de moteur** dans cette task, et c'est ce qu'il faut vérifier : `Minefield`
   passe de `unsupported_effect: place_in_zone` à `unsupported_effect: burn` (le handler n'existe
   pas, task de la réserve du plan 8) — **une colonne se vide dans une autre**, le lire ; `The
   Candlelit Sanctum` a désormais un nœud `predict` que la 61 **exécute** et un déclenchement
   `conquered` + `here` que la 71 compile : **elle peut ENTRER** — si oui, c'est la carte de la
   task, à montrer en partie (un plateau pré-monté d'`app:e2e:stage` n'est pas exigé, une mesure
   CPU suffit : un deck du corpus qui la porte, `game:measure --runs=30`, combien de `predict`
   résolus par elle) ; `Caitlyn` et `Soraka` tombent sur `unsupported_keyword: backline` (6 → 8 ou
   9) ou sur leur autre capacité — dire laquelle.
7. Coverage et backlog avant/après ; `make deck-remeasure` (un KPI compte-t-il `burn` ou
   `predict` ? — `document/deck-analyse/limits.md#mecaniques-ecartees` le dit ; si un chiffre publié
   bouge, c'est une **mesure**, pas une régression, et le dossier de la KPI le note) ;
   `app:deck:baseline` régénérée — **un diff sur `resources/deck-baseline/riftbound.json` est
   attendu et légitime** si une distribution lit ces nœuds ; sinon aucun diff, et c'est aussi une
   réponse ; les 26 playbooks : `riftbound:playbook:derive --dry-run`, zéro diff attendu (aucune de
   ces 4 cartes n'est une chaîne).
8. Documentation : ce dossier § Mesures ; `docs/CARDAST.md` (le quatrième garde d'entrée, et la
   règle « *une forme longue est le mot-clef* ») ; `src/Plugin/Riftbound/CLAUDE.md` (la ligne de
   commande) ; `CLAUDE.md` racine § Commands (à côté de `keywords:discover`, sans numéro de règle) ;
   un ADR (**la décision de Raulnet** : « *la définition l'emporte sur la forme* », avec les deux
   lectures de la 440 et pourquoi la stance « offrir moins » ne s'applique pas) — `make adr-index` ;
   `.agent/roadmap.md` — rien (une réserve du plan 8 nomme déjà le handler `burn`) ;
   `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

`make ast-report` identique ; artefacts : **4 cartes / 5 fichiers** bougent, schéma **2.157** ;
coverage avant/après ; backlog avant/après (`place_in_zone` 3 → 2, `burn` 5 → 6, `backline` 6 →
N) ; `make test` / `test-suites-check` (suite `cardast`) / `stan` / `cs` / `rules-check` ;
`deck-remeasure`, baseline, playbooks — chacun avec son diff ou son absence de diff, dits.

## Hors périmètre — nommé

- **le handler `burn`** (440, 5 → 6 cartes) et l'émetteur `burn` — réserve du plan 8 ;
- **les formes longues des ACTIONS sans mot-clef imprimé** (« *put it into your hand* » = Draw ?
  « *send it to base* » = Recall) — un vocabulaire fermé les range déjà (`draw`, `recall`), ce
  n'est pas le même souci : personne ne les a rebaptisées ;
- **la position officielle de Riot sur Minefield** (errata ou non) — le règlement chargé n'a pas
  de section d'errata ; le jour où une révision en porte une, `make rules-diff` la verra ;
- `[Tank]` en forme longue (0 carte) ; tout JS/CSS.

---

<a id="mesures"></a>
## Mesures — livrée le 2026-09-05

Toutes rejouées sur le corpus, jamais recopiées du cadrage. **Trois chiffres du cadrage étaient
faux, et c'est le relevé de la tranche 1 qui les a corrigés** — ce qui est exactement ce qu'il
existe pour faire (« *pour que sa liste soit celle du code et non celle de ce dossier* »).

### Le relevé (T1) — trois écarts au cadrage, tous en faveur du code

| Ce que le cadrage disait | Ce que le relevé mesure | Pourquoi |
|---|---|---|
| **5 artefacts** | **6** | `Soraka, Wanderer` est imprimée **trois** fois — `sfd-173-221`, `sfd-239-221` et sa variante `sfd-239-star-221`. La passe à la main n'en avait vu que deux |
| `[Backline]` **règle 800** | **826** | 800 est la tête de la famille des mots-clefs ; 826 est le titre en gras qui le **définit**. Le numéro est dérivé du document, jamais recopié |
| **24 actions** hors de portée | **27** | têtes nommées en gras des 407-445 que le corpus n'écrit jamais entre crochets, comptées mécaniquement |

**Un fait du règlement que le cadrage n'avait pas** : la **465.2.c.8** et la **465.2.c.9** nomment
`Caitlyn, Patrolling` **« *with the Backline ability* »** dans leurs propres exemples. Sur cette
carte-là, le ⚖️ n°1 n'est pas une interprétation — c'est ce que le règlement écrit.

**Les trois gardes du relevé, mesurés** : la recherche nue rend **plus de 500** couples
(mot-clef, carte). Le garde 135.2.d.3 (chercher hors des parenthèses) à lui seul en retire 29 des
32 qui restaient après l'attribution ; les deux autres — « une carte qui nomme le mot-clef le
porte », « une définition est close » — ramènent à **six**.

### Les artefacts (T2)

| Mesure | Avant | Après |
|---|---|---|
| Artefacts qui diffèrent **hors `schemaVersion`** | — | **6** sur 1 180 |
| `schemaVersion` | 2.156 | **2.157** (les 1 180) |
| `computedFromRulesTextHash` des six | — | **inchangé** — le texte n'a pas bougé |
| `make ast-gaps` | — | **identique**, à l'horodatage du run près |

Le second est le point de méthode : **tous** les artefacts diffèrent, et un seul champ le dit.
Le diff utile se lit `grep -v '"schemaVersion"'`, sans quoi les six vrais changements se noient
dans 1 174 lignes de version.

**Le rapport de trous est identique**, mesuré en régénérant sur la grammaire d'avant : les six
sites de rejet volontaire (38 / 9 / 7 / 6 / 5 / 1), les six diagnostics et la référence pendante
ne bougent pas d'une carte.

**L'index d'interactions**, la seule chose qui bouge à côté :

| Clef | Mouvement |
|---|---|
| `provides/event:burn` | **+ `sfd-212-221`** — c'est la ligne que la task existait pour écrire |
| `provides/fills:burn:self`, `provides/zone:self:trash` | + `sfd-212-221` |
| `provides/event:recycle`, `provides/fills:recycle:self` | − `ogn-291-298` |
| `provides/zone:self:main_deck`, `requires/zone:self:main_deck` | − `ogn-291-298` |

**Candlelit PERD quatre clefs, et c'est correct** : sa séquence à trois pas est devenue un
`predict` opaque, donc elle est enfin indexée comme `Dramatic Visionary`, qui imprime `[Predict 2]`
et n'a jamais publié ces clefs. Deux cartes qui font la même chose sont maintenant décrites pareil.

### Ce que le moteur en fait (T3)

`riftbound:effects:coverage` — **46 / 227 / 907 → 46 / 228 / 906** :

| Famille × détail | Avant | Après |
|---|---|---|
| `unsupported_effect: place_in_zone` | 3 | **2** |
| `unsupported_effect: burn` | 5 | **6** |
| `unsupported_keyword: backline` | 6 | **10** |
| `unsupported_ability: static:operation:restrict_permission` | 20 | **16** |
| `unsupported_node: optional:recycle` | 1 | **0** |

**Trois colonnes se vident dans une autre, et la somme est close** : `unsupported_effect` reste à
46 (`place_in_zone` −1, `burn` +1), `unsupported_keyword` monte de 4 exactement là où
`unsupported_ability` descend de 4. Aucune carte n'a disparu, elles ont changé de motif.

**`The Candlelit Sanctum` ENTRE** — `effectFree` 227 → 228, refusées 907 → 906. C'est la carte de
la task : son déclenchement `conquered` + `here` compile depuis la 71, son `predict` s'exécute
depuis la 61, et c'est **la forme longue seule** qui l'empêchait.

`make mechanics-backlog` — **303 → 302 lignes**, les mêmes mouvements, plus une lecture qui n'est
que là : **`unsupported_keyword: backline` garde `soleObstacle: 1`** en passant de 6 à 10 cartes
au premier refus. Écrire le mot-clef `[Backline]` ne rendrait donc **aucune** des quatre nouvelles
jouable — `Caitlyn` bute ensuite sur son activation, `Soraka` sur son `would_instead`.

### Candlelit en PARTIE — la mesure qui compte

`riftbound:game:measure --deck1="Kennen Draft" --deck2="Kai Sa Daughter Of The Void By Prohell"
--runs=30` (graines 1..30), la seule paire du corpus dont une liste porte la carte :

| | Avant | Après |
|---|---|---|
| **`predict` résolus** | **18** | **54** |
| Résolutions | 312 | 348 |
| Pas au total | 10 312 | 10 538 |
| Victoires | 7 / 23 | **7 / 23** |
| Demi-tours (min/max/moy/σ) | 17 / 40 / 22.7 / σ 5.5 | **identiques** |
| Cartes jouées / taps / cibles / choix | 388 / 1157 / 53 / 91 | **identiques** |

**+36 `predict` résolus par `The Candlelit Sanctum` sur 30 parties, et RIEN d'autre ne bouge** —
pas une victoire, pas un demi-tour, pas une carte jouée, graine par graine. C'est ce qu'on attend
d'une carte dont la politique CPU (`keeps_top_card`) répond `keep` à 100 % : le fait se produit,
il n'a aucune conséquence de plateau. Les 226 pas de plus sont l'attente `choice` ouverte et
refermée 36 fois.

### Ce qui ne bouge pas, et l'a été vérifié

| Contrôle | Résultat |
|---|---|
| `make deck-remeasure` | **429 valeurs, 0 écart** |
| `riftbound:playbook:derive` | **0 écrit, 26 inchangés**, zéro diff git |
| `resources/deck-baseline/riftbound.json` | **zéro diff attribuable à la task-78** |

**⚠️ LA BASELINE BOUGE QUAND MÊME, ET CE N'EST PAS CETTE TASK** — c'est la mesure la plus utile de
cette section. Le fichier suivi datait du **2026-08-26** et n'avait pas été régénéré depuis ; sa
régénération déplace **un** quantile (`combatModifiers.modifierCopies.scaledCards`, un deck de 0 à
1). Régénérée **deux fois sur le même corpus**, une fois sur la grammaire d'avant et une fois sur
celle d'après, elle est **identique au champ près** (`generatedAt`) : l'écart vient des tasks 65 à
73, dont aucune n'a rejoué `app:deck:baseline`. Le fichier est committé à jour avec cette
attribution plutôt que laissé périmé — « *le seul garde contre un changement de pipeline qui
déplace une distribution en silence est que la régénération produise un diff* », et ce diff-là a
mis dix jours à être lu.

**Détail de méthode à ne pas reperdre** : `riftbound:playbook:derive --dry-run` annonce
« 26 écrit(s), 0 inchangé(s) » là où le passage réel rend « 0 écrit(s), 26 inchangé(s) ». Le
dry-run dit ce qu'il **dériverait**, le passage réel compare au contenu sur disque. Seul le second
répond à « y a-t-il un diff ».

### La somme

| | Avant | Après |
|---|---|---|
| `make test` | 2 549 | **2 563** (7 en T1, 7 en T2) |
| `make stan` / `make cs` / `make test-suites-check` | verts | **verts** |
| `make rules-check` — numéros inexistants | 115 | **115** |

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md`, **mot pour mot** (task-152, 2026-09-24).

### Depuis `CLAUDE.md` § Commands (task-152, 2026-09-24)

```bash
# ITS TWIN, and the symmetrical blind spot: a set arrives with a keyword that RENAMES a long form
# already printed. Three sets preceded the keyword the fourth introduced, and their cards spell out
# in full what the keyword's reminder says in brackets — the grammar read them as two different
# things, and everything downstream (the engine, the coverage, the backlog, the interaction index,
# the KPI) saw them as different. This one takes every printed reminder, looks for it sentence by
# sentence in the rules text of the cards that do NOT carry the keyword, and publishes
# {keyword, rule, card, phrase}. THREE GUARDS, each citing a rule, take a bare search from 500+
# pairs to six — see docs/CARDAST.md#les-gardes-dentree for what each one refuses and why.
# NO --write, and that is the difference with its twin: the term is already in the dictionary; what
# is missing is that the GRAMMAR read the long form as the keyword, and a grammar is not written
# from a command. It also publishes the 27 named game actions the corpus never prints in brackets,
# as OUT OF ITS REACH — so that a "0" reads "nobody looked" rather than "there is none".
```
