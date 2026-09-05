# Task 78 — les FORMES LONGUES d'un mot-clef : un texte qui égale la définition EST le mot-clef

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
