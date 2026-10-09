# Task 175 — Les règles qu'OGS et OGN appliquent en partie

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 8 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-30 (plan 28, quatrième task)**, part au merge de la 174. OGS et OGN sont à
zéro carte refusée, mais le bilan du plan 26 (dossier de la 163) nomme cinq cas où le moteur
applique **moins** que la carte. Jamais plus — aucun n'est un effet faux, tous sont un effet
appauvri. Cette task les ferme, pour qu'une partie réelle d'OGS / OGN ne montre aucun comportement
plus pauvre que le carton. Numéros relus dans le texte le jour du cadrage.

## Le fait

| # | Carte | Ce que le moteur fait | Ce que la règle demande | Écart nommé par |
|---|---|---|---|---|
| 1 | The Boss + Unlicensed Armory | un seul remplacement offert, le premier trouvé | le contrôleur de l'objet **ordonne** les remplacements applicables | 160, écart n°4 |
| 2 | Fox-Fire | le groupe ne tient plus la somme à la résolution : toute l'instruction est ignorée | le contrôleur choisit un **sous-ensemble** qui la tient | 161, écart n°3 |
| 3 | Mystic Reversal | seules les **cibles** sont refaites | les lieux de jeu, les **modes**, les destinations et les cibles | 162 |
| 4 | Divine Judgment (et tout recyclage de runes) | les runes reviennent dans l'ordre de la Base | l'ordre est **au choix du propriétaire** | 162 |
| 5 | Blind Fury (et tout lot) | un sort d'un lot n'est pas offert : il est recyclé | le sort choisi est **joué** | 161, écart n°5 |

## 1. Deux remplacements sur le même événement (372, 372.1, 370.2, 373, 371.2.b)

372 : quand plusieurs Replacement Effects s'appliquent au même événement, **le contrôleur de
l'objet affecté** décide de l'ordre. 370.2 : chacun ne s'applique qu'**une fois** à un événement ou
à ce qui le remplace. 371.2.b : décliner un optionnel ne le consomme pas. Aujourd'hui une unité
sous The Boss **et** Armory ne se voit offrir que The Boss ; le décliner ne lui offre pas Armory.

Ce qui s'écrit : l'ensemble des remplacements applicables est matérialisé (`DeathReplacements`),
le contrôleur de l'objet en choisit **un** à appliquer parmi ceux qui restent — ou aucun s'ils sont
tous optionnels —, puis l'événement remplacé est réexaminé (un remplacement qui tue sa source crée
un événement que l'autre peut remplacer, l'exemple des deux Zhonya's de la 370.2). 373 : sur
plusieurs morts **simultanées**, chaque événement est traité à part et l'ordre est au contrôleur.
**⚖️ n°1** — la question d'ordre : **A**, réutiliser la question de la 160 (`ReplacementChoices`)
en lui donnant N réponses au lieu de deux, par le champ `answers` de la 172 ; B, un arrêt neuf.
**A**. Un schéma est possible si l'arrêt doit se souvenir de ce qui a déjà été appliqué (370.2).

## 2. Le sous-ensemble d'un groupe (355.11, 355.11.b)

355.11.b cite Fox-Fire : si le groupe ne remplit plus collectivement la restriction à la
résolution, le contrôleur **peut choisir un sous-ensemble** des cibles d'origine qui la remplit.
C'est une question posée **en résolution**, sur des cibles déjà désignées. La forme servie est
celle d'un « jusqu'à N » (355.13) restreint aux cibles d'origine, avec la borne de total de la 161
(`$totalMightAtMost`) qui retire de l'offre ce qui ferait dépasser. Zéro est une réponse : le
sous-ensemble vide tient toujours la somme.

## 3. Refaire les modes (751, 752.1, 752.2, 753, 753.1, 754, 755)

752.1 : les choix refaisables sont les **lieux de jeu, les modes, les destinations et les cibles**.
752.2 : pas ce qui est choisi « as you play this », ni les coûts additionnels optionnels. 753 :
n'importe quel sous-ensemble de ces choix, tant que l'état reste légal. La 162 refait les cibles
(`new_choices`, `target:{rang}:keep`). Ce qui manque : le **mode** d'un sort modal, qui change les
instructions à résoudre — donc les cibles à redemander ensuite — et la **destination** d'un Move.
755 : tout coût « to play » que les nouveaux choix feraient naître est ignoré (Deflect compris).
754 : une cible nouvelle déclenche ses Targeting Effects à ce moment.

## 4. L'ordre des runes recyclées (416.5, 416.5.a)

416.5 : deux cartes ou plus recyclées **au Main Deck** en même temps y entrent en ordre
**aléatoire** — vérifier que c'est bien ce que fait le moteur, avec la graine de la partie.
416.5.a : au **Rune Deck**, l'ordre est **au choix du propriétaire**. C'est une question d'ordre,
la forme de `order_triggers` (une permutation, `order:{rangs}`). **⚖️ n°2** — **A**, la poser
seulement quand les runes recyclées sont de **domaines différents** (deux runes identiques ne font
aucune différence observable : une question à réponse unique ne se pose pas) ; B, toujours. **A**.
Politique CPU nommée : l'ordre servi.

## 5. Jouer un sort d'un lot (419.3, 419.3.b, 424.4.a, 356.1.b.1)

La 161 a écrit le sort joué **en résolution** par la frame parquée (ADR 0070) pour Kai'Sa, depuis
la trash. Le lot d'un `reveal` ou d'un `look` filtre encore les sorts. Lever ce filtre : le sort
choisi dans le lot est posé Pending, la résolution d'origine se parque, et le reste du lot attend
(« then recycle the rest » s'exécute à la reprise). La 161 avait écarté ce cas parce qu'il
demandait le parquage du lot « each seat plays » : c'est ce qui s'écrit ici.

**Ce qui bougera** : les parties CPU où un lot contient un sort — la référence est à remesurer et
chaque déplacement s'explique par la carte.

## Ce qui existe (fichiers)

- `Game/Replacement/*` (`DeathReplacements`, `ReplacementChoices`, `ApplicableDeathReplacement`),
  `RiftboundReplacementChoice.php`, ADR 0098 ;
- `TargetRequirement` (`ANY_NUMBER`, `$totalMightAtMost`), `MightBoundShape::readTotal()`,
  `RiftboundTargetChoice.php` ;
- `Game/Effect/NewChoicesInstruction.php`, `Game/Play/NewChoicesReader.php`, `RiftboundModeChoice.php`,
  ADR 0099 ;
- `Game/Action/Recycle` (`runeToRuneDeck`), `RiftboundOrderTriggersActions.php`,
  `EachSeatKeepsInstruction.php` ;
- `PoolSelection.php`, `PoolCandidates.php`, `LimitedSpellReader`, `Game/Play/LimitedPlay.php`,
  `.agent/moteur/19-play-en-resolution.md` ;
- `public/js/session/answers.js` (172) pour ce que ces questions ajoutent à l'écran.

## Tranches

- **T1** — le sous-ensemble de Fox-Fire (n°2), l'ordre des runes (n°4).
- **T2** — les remplacements ordonnés (n°1, ⚖️ n°1).
- **T3** — refaire les modes et les destinations (n°3).
- **T4** — jouer un sort d'un lot (n°5).
- **T5 — la mesure et l'écran** : couverture (inchangée attendue), Lux/Garen et les paires de
  référence du plan 26, 30 parties, 0 gel, chaque déplacement expliqué ; chaque question neuve est
  jouable par un humain dans un navigateur (le panneau de la 172 la rend sans code de plus, à
  vérifier par un parcours) ; `make db-e2e`, `make js-e2e-full`.
- **T6 — la documentation** : le bilan « ce qu'OGN laisse ouvert » du dossier de la 163 est réécrit
  au présent.

## Sortie attendue

Les cinq écarts fermés, ou nommés avec leur raison. Couverture inchangée. Un schéma possible
(n°1), avec son ADR.

<a id="livree"></a>
## Livrée

Worktree `agent-task-175`, commits `Task-175 T1` → `T6`, **opus-moteur**, 2026-09-30. **Les six cas sont fermés**,
schéma **1.70**, [ADR 0102](../adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md). Couverture inchangée.

| # | Cas | Fermé par | La question, à l'écran |
|---|---|---|---|
| 1 | 372 — plusieurs Replacements sur la même mort | T2 : `DeathReplacements::choiceFor()`, `Kill` `#lordre-des-remplacements` | la question de la 160 avec N réponses : une candidate par Replacement (`choice:0:{clef}`), `decline` en verbe quand tous sont optionnels — désignation au plateau ou face au panneau, **aucun JS** |
| 2 | 355.11.b — le sous-ensemble de `Fox-Fire` | T1 : `stage` `subset`, `RiftboundTargetChoice` `#le-sous-ensemble` | une question de cible (`target:{rang}:{instance}`, `done`) bornée aux cibles d'origine, **aucun JS** |
| 3 | 752.1 — refaire le MODE (`Mystic Reversal`) | T3 : `RiftboundModeChoice` `#refaire-le-mode` | la question de la 355.3 (`mode:{rang}:{rank}`, `detail.modes`), puis la cible du mode, **aucun JS** |
| 4 | 416.5.a — l'ordre des runes recyclées | T1 : `stage` `rune_order`, `PlayCard` `#lordre-des-runes` | une suite de désignations à la Base (`choice:{rang}:{instance}`), **aucun JS** |
| 5 | 419.3 — jouer un sort d'un lot | T4 : `PoolCandidates` `#moins-que-la-carte`, `LimitedSpellPrice`, `PlayCard` `#le-reste-attend-le-sort` | le lot sert le sort en candidate comme toute carte, puis le Process of Play du sort (cibles, paiement) |
| 6 | 811.1.d.3 / 811.1.d.2 — ce qu'une carte cachée fait jouer ou vise | T4 : `ChainItem::hiddenAt()`, `PlayCard` `#au-battlefield-cache`, fait `hidden_at` | **aucune question** : le token de `Sprite Call` naît au Battlefield caché |

- **T1** — `Fox-Fire` : un groupe qui ne tient plus sa restriction ARRÊTE la résolution (`EffectExecutor`
  `#la-somme-relue`) ; le rang est défait (`ChainItem::forgetTargetsAt()`), ses cibles d'origine gardées
  (`subset:{rang}`), le contrôleur rechoisit par la question de cible — la somme et le lieu unique relus par l'offre
  ordinaire du « *any number* », zéro compris —, et le MÊME rang est rejoué. `Divine Judgment` : les runes d'un
  propriétaire, de domaines différents, attendent à sa Base (`rune_order:{rang}:{siège}`) et il désigne celle qui passe
  sous son Rune Deck ; d'un seul domaine, aucune question (⚖️ n°2, A — `EachSeatDesignation::sameDomains()`). **416.5
  vérifiée** : `Recycle::toMainDeck()` tire son ordre aléatoire de la graine de la partie, et plusieurs cartes
  désignées d'un Trash (« *up to N* ») partent désormais en UN acte (`EffectExecutor::recycleTargets()`).
- **T2** — 372 : `DeathReplacements::choiceFor()` rend tous les Replacements qui atteignent la mort (retardés, puis
  imprimés) ; dès que le contrôleur de l'objet en peut appliquer deux, `Kill` lève `ReplacementChoiceRequired` avec
  leurs `options`, la question est posée (`RiftboundReplacementChoice` `#lordre-des-remplacements`), la décision
  retient la CLEF, et le pas est rejoué. 371.2.b : un optionnel décliné n'est pas consommé. 370.2 : un Replacement
  appliqué remplace l'événement, et une mort qu'il crée (`Zhonya's Hourglass` qui se tue) repasse par le point
  d'interception comme un événement neuf. Siège CPU : `first_served_replacement` (un aveu), la politique du coût
  optionnel quand tous le sont.
- **T3** — 752.1 : les modes partent avec les cibles (`ChainItem::forgetModes()`), le nouveau contrôleur les rechoisit
  parmi ceux qui gardent des cibles légales (753.1), sans coût (755) ; sous un autre mode rien n'est gardé, une cible
  sans alternative se pose d'office (355.10.d.2).
- **T4** — 419.3 : un sort du lot est offert quand il est jouable ET payable pour le siège qui le jouerait
  (`LimitedSpellPrice`, le calcul du prix que le geste lit aussi) ; posé Pending depuis le dessus du Main Deck (la
  sixième origine) ou le Bannissement, la résolution PARQUE (ADR 0070), le reste du lot attend la sortie du sort
  (`pool_rest:{rang}`), et « *each player plays those cards* » reprend au même rang pour le siège suivant. `Blind
  Fury` joue un sort révélé. 811.1.d.3 / 811.1.d.2 : un seul lecteur du Battlefield caché, `ChainItem::hiddenAt()`
  — la carte jouée depuis sa Facedown Zone, ou la déclenchée de pose d'un permanent caché (le fait `hidden_at` de son
  `card_played`, l'objet du fait étant sa source).
- **T5** — la mesure et l'écran (ci-dessous), et deux gels que la remesure a trouvés, chacun avec sa carte :
  **un sort joué en résolution sans question** (`Recruit the Vanguard` gardé par `Promising Future`, graine 2 de
  `Lux Infinite Combo` / `Garen`) restait Pending — un pas du moteur le finalise
  (`RiftboundPlayCardAction` `#un-sort-sans-question`) ; **une déclenchée partie pendant une résolution arrêtée**
  (`First Mate` joué par un siège pendant que l'autre nommait sa case, graine 11 de `Jayce Aurora Blue 1` / `Garen`)
  était posée sur la Chain au milieu de la résolution — elle attend désormais dans `pendingTriggers` et le moteur la
  pose quand la résolution a fini (321, `RiftboundTriggerDetector` `#pas-pendant-une-resolution`,
  `RiftboundAdvanceSession` `#les-declenchements-en-attente`).
- **T6** — la documentation, dont le bilan du plan 26 réécrit au présent
  ([task-163](task-163-le-power-bi-domaine-ce-qui-compile-doit-etre-offert.md#bilan-plan-26)).

### Écarts au cadrage, nommés

1. **Numéros de règle** : tous relus au `grep` et justes. S'y ajoutent **374** (le contrôleur d'un Replacement
   optionnel décide de l'appliquer — d'où l'optionnel d'un autre siège tenu hors de l'ordre), **321** (« *while Chain
   Items are Resolving, a Cleanup cannot occur* », le second gel) et **358** / **359** (le sort sans question finalisé).
   **La 373 n'est pas écrite, et c'est un écart NOMMÉ** : sur deux morts SIMULTANÉES qu'un même Replacement pourrait
   remplacer (deux unités amies sous un seul `Zhonya's Hourglass`), l'ordre des événements n'est pas demandé — chaque
   mort passe par le point d'interception dans l'ordre du ménage, et la première prend le Replacement.
2. **⚖️ n°1 (A), la forme** : le champ `answers` de la 172 porte des VERBES, et N Replacements ne se disent pas en
   verbes ; les N réponses sont servies en **candidates** (`detail.candidates`, rang `ORDER_RANK` = 0) que la
   désignation de la 173 rend — c'est la même question (`replacementChoices`, le même rejeu), à N réponses.
3. **⚖️ n°2 (A), la forme** : le cadrage citait la permutation d'`order_triggers` ; l'ordre des runes est une
   **suite de désignations** (la rune désignée passe sous le Rune Deck, la suivante sous elle), l'équivalent exact
   sans énumérer les permutations de dix runes, et une forme existante.
4. **Un Replacement optionnel d'un AUTRE siège** que le contrôleur de l'objet n'entre dans aucun ordre : il n'est
   offert que seul (374). Aucune carte jouable du corpus ne pose un optionnel sur l'unité d'un autre.
5. **Un mode choisi par un autre joueur** (`Party Favors`, « *Each other player chooses* ») n'est pas refait par la
   751 : la 753 laisse au contrôleur le choix de CE qu'il refait, pas le choix d'un autre. **Les destinations**
   (752.1) se choisissent déjà à la résolution (449.1), donc par le contrôleur du moment ; **les lieux de jeu** ne
   concernent qu'un permanent, qu'aucun « *gain control of a spell* » ne vise.
6. **Le reste d'un lot n'attend que derrière un SORT** : derrière un permanent (qui résout à sa finalisation, 337.2),
   il part avant la prise, comme depuis la task-136 — même état observable.
7. **416.6 (`Dr. Mundo, Expert`, « *recycle 3 from your trash* »)** recycle toujours une carte à la fois dans l'ordre
   désigné, et non en un acte aléatoire (416.5) : les cartes quittent le Trash au fil des réponses, et les retenir
   demanderait une clef de plus sur un arrêt SFD hors du périmètre d'OGS/OGN.
8. **Deux défauts antérieurs, atteints par la remesure** (T5) : aucun n'est causé par une règle de cette task, les
   deux le sont par les parties qu'elle rend possibles — un sort sans question joué en résolution n'avait jamais eu de
   siège CPU pour le jouer (`Kai'Sa` décline), et une déclenchée pendant la case d'un autre siège n'avait jamais
   coïncidé.
9. **Le plateau `recycler-du-trash` est re-dérivé** : `Garen Proving Grounds` garde désormais `Recruit the Vanguard`
   au `Promising Future` du pas 37 (le sort est offert), ses quatre tokens prennent `t0`–`t3`, et le token du siège 0
   que le pas 89 déplace devient `t4:ogn-274-298` — la seule ligne changée.

<a id="mesures"></a>
## Mesures

<a id="couverture-175"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`), rejouées après

| | avant (`main` `8ff10e53`) | après |
|---|---|---|
| jouables avec effet / sans effet / refusées | 173 / 735 / 272 | **173 / 735 / 272** |
| OGN (effet / sans effet / refusées) | 84 / 269 / 0 | **84 / 269 / 0** |
| OGS | 9 / 15 / 0 | **9 / 15 / 0** |
| SFD | 34 / 195 / 58 | **34 / 195 / 58** |
| UNL | 25 / 146 / 117 | **25 / 146 / 117** |
| VEN | 21 / 110 / 97 | **21 / 110 / 97** |

**Écart nul, et c'était attendu** : la task n'ouvre aucune carte, elle rend plus exact ce que des cartes déjà
jouables font. Le rapport `effects-coverage` est identique ligne pour ligne.

<a id="cpu-175"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `--no-debug`

Le « avant » est **rejoué** dans ce worktree sur `main` `8ff10e53`, avant toute ligne de code.

| Paire | avant (score / pas) | après (score / pas) | écart |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 | **12-18 / 21 614** | nul |
| `Teemo Turbo Tempo` / `Voilbear Dragon Storm` | 4-26 / 19 780 | **4-26 / 19 780** | nul |
| `Endless Jinx` / `Garen Proving Grounds` | 10-20 / 20 763 | **10-20 / 20 763** | nul |
| `Vex Spiderlings` / `Best Of Ivern Rqutrecht` | 0-30 / 9 279 | **0-30 / 9 279** | nul |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 15-15 / 24 970 | **15-15 / 24 970** | nul |
| `Lux Infinite Combo` / `Garen Proving Grounds` | 0-30 / 21 393 | **0-30 / 21 406** | +13 pas |
| `Jayce Aurora Blue 1` / `Garen Proving Grounds` | 11-19 / 21 389 | **10-20 / 21 499** | -1 victoire, +110 pas |

**0 gel sur 420 parties** — après correction des deux gels que la remesure a d'abord trouvés (graine 2 de `Lux Infinite
Combo`, graine 11 de `Jayce Aurora Blue 1`, Livrée T5). `Teemo Turbo Tempo` / `Voilbear` est à **4-26 / 19 780** sur
`main` : le 8-22 / 19 377 du cadrage datait d'avant la 163.

**Les cinq paires de référence ne bougent pas, et c'est lu, pas supposé** : aucune ne porte `Promising Future`, `Blind
Fury`, `Void Rush`, `Fox-Fire`, `Divine Judgment` ni `Mystic Reversal` ; `Endless Jinx` porte deux `Unlicensed
Armory`, mais aucune de ses morts n'est atteinte par un second Replacement ; `Sprite Call` (`Teemo Turbo Tempo`) ne se
joue depuis Hidden que si un siège cache, et aucune politique CPU ne cache (ADR 0065).

**Chaque graine qui bouge a sa carte**, relevée dans les snapshots et le journal (`session_decisions`) des deux
passages :

- **`Promising Future` garde un SORT** (`#un-sort-du-lot`) : un sort joué depuis le dessus du Main Deck
  (`origin: main_deck`) apparaît dans les graines 1, 2, 6, 21 de `Lux Infinite Combo` (`Recruit the Vanguard`,
  `Back to Back`, `Confront` côté Garen) et dans **toutes** les graines qui bougent de `Jayce Aurora Blue 1` (2, 5, 6, 7,
  8, 9, 10, 11, 13, 14, 15, 16, 17, 18, 19, 20, 22, 23, 24, 25, 26, 27 — `Flurry of Blades`, `Mobilize`, `Catalyst of
  Aeons`, `Downstage Dramatics`, `Sprite Burst`, `Dredge Up` côté Jayce). Aucune graine sans sort de lot ne bouge chez
  `Jayce`.
- **416.5 — `Forge of the Future`** (« *Recycle up to 4 cards from trashes* », `Lux Infinite Combo`) : les cartes
  désignées d'un même Trash partent désormais en UN acte, dans l'ordre aléatoire de la graine
  (`EffectExecutor::recycleTargets()`), au lieu de l'ordre des désignations. Les graines 4, 10, 12, 13, 16, 17, 19 de
  `Lux Infinite Combo` n'ont aucun sort de lot et bougent par là : sur la graine 4, la première décision qui diffère
  (séquence 734) est la carte jouée juste après une activation de la Forge qui a recyclé quatre cartes — le fond du
  deck n'est plus le même, la pioche suivante non plus.

<a id="ecran-175"></a>
### L'écran — les questions neuves, par les formes existantes

| Question | Forme servie | Preuve |
|---|---|---|
| 355.11.b, le sous-ensemble | `awaiting.kind = target`, `detail.candidates` (les cibles d'origine) + `answers: ['done']` | `GameSessionFoxFireTest::test_a_group_that_no_longer_fits_serves_a_subset_question` (le chemin de `POST /action`) ; `session-answers.test.js` (le panneau compose `target:0:done`, la désignation `target:0:{instance}`) |
| 372, l'ordre des remplacements | `awaiting.kind = choice`, `rule = 372`, `detail.stepIndex = 0` + `detail.candidates` + `answers: ['decline']` quand tous sont optionnels | `GameSessionOptionalReplacementTest` (trois parcours : l'obligatoire, l'optionnel après un tap, le siège CPU) ; `session-answers.test.js` (face pour l'entrée retardée, `replace:decline:` au panneau) |
| 752.1, le mode refait | `awaiting.kind = choice`, `detail.modes` | `MysticReversalRemakesTheModeTest` ; `session-answers.test.js` (`mode:0:{rank}`) |
| 416.5.a, l'ordre des runes | `awaiting.kind = choice`, `detail.candidates` à la Base | `GroupSubsetAndRuneOrderTest` ; `session-answers.test.js` (`choice:0:{instance}`) |
| 419.3, un sort d'un lot | la candidate du lot, puis le Process of Play du sort | `PlayingASpellFromAPoolTest`, `KingsEdictAndBlindFuryTest` |
| 811.1.d.3 | aucune question | `HiddenBattlefieldBoundTest` ; `session-hidden.spec.js` sur le plateau `cacher-et-jouer` : après `Sprite Call` joué depuis la case, aucune `detail.locations`, et le siège 0 compte une unité de plus au Battlefield caché |

**Aucune ligne de JavaScript n'a été écrite pour ces questions** ; les tests JS ajoutés éprouvent que le panneau de la
172 et la désignation de la 173 composent les identifiants du moteur à partir du `detail` servi, mot pour mot.

<a id="gardes-175"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 951 tests, OK** (3 notices PHPUnit préexistantes) — 3 925 à l'entrée |
| `make test-suites-check` | vert |
| `make stan` / `make cs-check` | vert ; `phpstan-baseline.neon` inchangé |
| `make js-check` / `make js-test` | vert ; **269** tests JS unitaires (266 à l'entrée) |
| `make db-e2e` | vert, 19 plateaux montés — `recycler-du-trash` re-dérivé (Livrée, écart n°9) |
| `make js-e2e-full` | **87 passed** (25,6 min), dont le parcours `cacher-et-jouer` étendu à la 811.1.d.3 et `recycler-du-trash` re-dérivé |
| `make docs-check`, `make rules-check`, `make moteur-check GAME=riftbound` | vert |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#un-sort-du-lot` (neuf, au présent)
  remplace « un sort du lot n'est jamais offert » ; `#chaque-siege-garde` : l'ordre des runes (416.5.a) ; `Blind Fury`
  joue un sort révélé.
- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#le-replacement-optionnel` : la
  372 écrite au présent, l'optionnel d'un autre siège et la 373 nommés.
- `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md` — `#la-declenchee-dun-permanent-cache` et
  `#au-battlefield-cache` (neufs) remplacent l'écart nommé et la 811.1.d.3 « sans occupant ».
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `Mystic Reversal` refait le mode.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#nimporte-quel-nombre` : le sous-ensemble de la 355.11.b.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#un-remplacement-optionnel-au-navigateur` : la question d'ordre.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.70** de la table des versions ; `first_served_replacement`
  dans le vocabulaire de `decided_by`.
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` — régénéré (`make moteur-index GAME=riftbound`).
- `docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md` (neuf), `docs/adr/README.md` régénéré.
