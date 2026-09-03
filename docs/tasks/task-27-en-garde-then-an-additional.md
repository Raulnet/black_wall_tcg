# Task 27 — `En Garde` : « *then an additional … if …* », un trou de grammaire

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Pipeline **CardAst**, pas moteur : une
tranche, zéro schéma de partie, zéro CSS. Quatrième des huit suites du plan, et la seule qui touche
la grammaire. Elle est ici parce qu'elle corrige un artefact **livré en connaissance de cause**
(`.agent/mesures.md#en-garde-incomplet`) avant que d'autres « *, then* » n'entrent dans le moteur.

## Le fait

`En Garde` (ogn-046-298) lit :

> *Give a friendly unit +1 [M] this turn, **then an additional +1 [M] this turn if it is the only
> unit you control there**.*

Son artefact ne porte **que le premier `+1`**, avec zéro diagnostic et un `_unparsedContext` vide —
le piège que `docs/CARDAST.md` décrit mot pour mot (structurellement valide, sémantiquement faux,
invisible aux trois rapports). Depuis la tranche 2 de la task-23, la carte est **jouable** avec un
effet incomplet. C'est le côté sûr (le moteur applique moins que la carte, jamais plus) et c'est
nommé ; ça reste un artefact faux qui a franchi les trois gardes.

**Elle est seule, mesuré** : une seule carte du corpus porte « *then an additional* » ; les cinq
autres textes en « *, then* » sont des `cost_gated` refusés en bloc, donc rien d'autre n'y est
perdu en silence.

## Références

- `docs/CARDAST.md` — la discipline de débogage, et le rappel que « tous les rapports à zéro » ne
  prouve rien.
- `report-gaps` et ses trois sites `SILENT_DISCARD` — la doctrine : une perte se **tarife** avant de
  se corriger ; on n'efface jamais un site pour verdir le rapport.
- `SequenceEffectParser` (« *, then* » → `sequence`), `ConditionalEffectParser` (le nœud
  `conditional`, 26 cartes refusées sous ce nom), le vocabulaire des conditions.
- Règlement : 355.9.b (« *here* »), 477.3 (le `modifier`), 143.2 (Might).
- `.agent/mesures.md#en-garde-incomplet`, `#modifier-remesure`.

## Existant

- La grammaire sait produire une `sequence` de deux `modifier` et un `conditional` ; ce qu'elle
  ne sait pas, c'est la **condition** — « *it is the only unit you control there* », un compte
  d'unités amies à une Location (« *here* » = 355.9.b), ce qui n'est ni un `event_occurred` ni un
  `statComparison`.
- Le moteur refuse tout `conditional` (`unsupported_node: conditional`, 26 cartes) : un artefact
  juste fera donc **sortir** `En Garde` de la liste jouable.

## Spécification — une tranche, en deux temps

1. **Tarifer d'abord** : un site `SILENT_DISCARD` dans `SequenceEffectParser` (ou là où la clause
   est consommée) sur « *then an additional … if …* », qui compte les cartes — **une** attendue.
   `make ast-report` le montre ; rien d'autre ne bouge.
2. **Représenter ensuite, si le vocabulaire le porte** : second `modifier` sous un `conditional`
   dont la condition est une forme existante ou une forme **rule-grounded** nouvelle
   (« *only unit you control here* » = un filtre `controller: friendly` + `zone: here` + un
   compte `exactly 1`). Si ça demande un champ de plus au schéma CardAst, c'est le ⚖️. Régénération,
   diff corpus **additif sur une seule carte**, `report-unresolved` et `report-unparsed` toujours
   à zéro sur le Rules Text.

**Conséquence moteur, annoncée et non découverte** : `En Garde` sort — jouables avec effet
18 → 17, liste jouable avec une unité 35 → 34, `unsupported_node: conditional` 26 → 27. C'est le
résultat correct : le moteur cessait de jouer une carte à moitié. `riftbound:game:measure` : Lux/
Garen identique (aucun des deux ne la porte) ; `Lee Sin`/`Garen` à remesurer si `Lee Sin` la porte.

## Décisions ⚖️

### ⚖️ n°1 — représenter ou seulement tarifer ?

**Option A** : écrire le nœud, y compris s'il faut une forme de condition nouvelle — à la condition
qu'elle soit fondée sur une règle (355.9.b) et réutilisable (d'autres cartes disent « *if you
control no other units here* »). **Option B** : ne poser que le site `SILENT_DISCARD`, carte
comptée, correctif remis à un chantier « conditions de plateau » quand le moteur saura exécuter un
`conditional`. **Recommandation : A si une forme existante ou quasi-existante porte la condition,
B sinon** — un schéma qui monte pour une carte est ce que `PROJECT_GUIDELINES` refuse, et le
compte des autres textes « *if … here* » du corpus est ce qui départage (à mesurer au démarrage).

**Tranché (Raulnet, 2026-08-25) : A si une forme existante ou quasi-existante porte la condition, B sinon — le compte des autres « *if … here* » du corpus départage, mesuré au démarrage.**

## Prescrit sans arbitrage

- Le site `SILENT_DISCARD` est posé **quelle que soit l'option**, et il reste posé après le
  correctif s'il compte encore une carte (ce qu'un site fait par contrat).
- Aucun handler moteur : le `conditional` reste refusé, et c'est la task qui le lira (aucune n'est
  planifiée — la nommer dans le hors périmètre).
- Remesure `riftbound:deck-analyse:remeasure` : 0 écart attendu (aucun KPI ne lit ce nœud) ; un
  écart est un résultat.

## Mesure de fin

`report-gaps` +1 site (1 carte), artefact d'`En Garde` à deux instructions, `effects:coverage`
bouge d'**une** carte dans le sens annoncé, diff corpus sur un seul fichier, baseline inchangée.

## Hors périmètre — nommé

- l'exécution du `conditional` par le moteur (26 → 27 cartes) — un chantier « conditions » sans
  numéro dans le plan ;
- les cinq `cost_gated` en « *, then* » ;
- « *an additional* » ailleurs que derrière un `then` (à compter au démarrage — s'il y en a, le
  site les tarife aussi).

---

## Tranche 1 — livrée (2026-08-25)

**⚖️ n°1 tranché par la mesure : OPTION A.** Le critère était « *A si une forme existante ou
quasi-existante du vocabulaire porte la condition, B sinon* », et la forme **existe** — elle n'est
même pas quasi-existante. Le compte qui départage, mesuré au démarrage :

| Ce qui a été compté | Corpus |
|---|---|
| « *then an additional* » | **1** (`En Garde`) |
| « *the only unit you control* » | **1** (`En Garde`) |
| `alone` — le MÊME prédicat, que la **740.2.a** définit comme terme de carte | **11 autres** |
| matcheurs `alone` déjà écrits (`InEffectConditionParser`, `StaticAbilityParser`) | **6** |
| entrées de `NamedConditionId` qui porteraient la condition | **0** — et il n'en fallait aucune |

**Aucun champ de schéma n'a monté**, donc l'objection que le ⚖️ protégeait (« *un schéma qui monte
pour une carte est ce que PROJECT_GUIDELINES refuse* ») est sans objet. La condition s'écrit avec ce
qui existe : une `existence` **NIÉE** sur les unités amies, `excludes` retirant l'unité visée — la
forme que les six matcheurs `alone` construisent déjà — et le lieu par `location_of_binding`,
l'idiome d'`Heroic Charge` pour « *at its location* ». Le lien entre les deux instructions est la
**359.3.e.14** (« *linked instructions* »).

### Livré

- **le site `SILENT_DISCARD` d'abord**, `ModifierGrantParser::trailingClause` — ce que
  `tryParseArithmetic` consomme après le montant sans le lire. `ModifierGrantParser` était le seul
  parseur pertinent à ne pas recevoir l'`AstDiscardJournal` ; il le prend en troisième argument
  optionnel, comme ses quatre voisins ;
- **le correctif ensuite**, dans le même commit et dans cet ordre : `tryStripAdditionalConditionalGrant()`
  coupe la clause elliptique, `buildAdditionalConditionalGrant()` la reconstruit en
  `conditional`. L'artefact d'`En Garde` porte **deux** instructions, zéro diagnostic ;
- un test qui affirme **les deux moitiés du lien** et non le compte des pas
  (`RiftboundMightModifierFidelityTest::test_en_garde_carries_its_second_linked_instruction`) :
  les trois références sont comparées au `bindingId` du premier pas, jamais à un littéral.

### Trouvé

- **⚠️ LE SITE COÛTE 13 CARTES, PAS UNE — et le cadrage se trompait de niveau.** « *Elle est SEULE
  dans ce cas* » décrivait un IDIOME (« *then an additional* ») là où la perte était STRUCTURELLE.
  Instrumenté, le site en comptait **14** sur **dix idiomes** sans rapport ; `En Garde` était **une
  ligne sur quatorze**, et il en reste **13** après le correctif. C'est désormais le **second site
  le plus cher** du dépôt, derrière les 94 de `TriggerClauseParser::subjectRestriction` ;
- **⚠️ CINQ CARTES PERDENT DANS L'AUTRE SENS, et c'est la vraie trouvaille.** `Darius, Executioner`
  (×4) et `Garen, Commander` impriment « *Other friendly units have +1 [M] **here*** » et leur
  artefact écrit `zone: null` : un bonus **GLOBAL** là où la carte le borne à un battlefield. Le
  moteur y appliquerait **PLUS** que la carte — l'exact contraire du « côté sûr » que le dossier
  invoquait pour `En Garde`. **Un site peut tarifer des pertes de sens opposé**, et un compte seul
  ne le dit pas ;
- **TROIS cartes ont été écartées du tarif, et le refus est une mesure** : « *(including me)* »
  (`Rumble, Scrapper` ×2, `Aurok General`) lève une ambiguïté de LECTURE que le modèle porte déjà
  par l'ABSENCE d'`excludes`. Les compter aurait fait dire **17** à un site qui en coûte 14 ;
- **le garde `RiftboundMightModifierFidelityTest` se plaignait d'un silence qui n'existe plus.**
  Son docblock affirmait qu'aucune de ses trois cartes ne laisse « *de `_unparsedContext`, de
  diagnostic ni d'entrée au journal* » ; **deux d'entre elles** (`Crimson Pigeons`, `Friendship`)
  sont désormais tarifées par ce site. La phrase est démentie et datée sur place, les listes ne
  bougent pas d'un identifiant — **tarifer n'est pas réparer** ;
- **⚠️ LA BASELINE A BOUGÉ, là où le cadrage annonçait un diff nul — et le mouvement est ATTRIBUÉ.**
  `combatModifiers.modifierCopies.byScope.self` : un deck, q3 **5 → 6**. Prouvé mien en régénérant
  la baseline sur les artefacts d'AVANT (diff réduit à l'horodatage). La cause est une confusion
  **préexistante** de `RiftboundRecursionProfiler::collectMightModifiers()`, qui lit
  `target.determiner === 'self'` comme « *la carte se grandit elle-même* » — or `determiner: 'self'`
  est la FORME que `TargetNodeFactory::forReference()` écrit sur **toute** référence, et ne dit rien
  de ce qu'elle désigne. Mesuré sur le corpus : **97** modificateurs le portent avec `role: self`
  (lecture juste), **14** avec `role: target_binding` et **1** avec `role: event_param` (lecture
  fausse). `En Garde` est la 15e à rejoindre le mauvais camp. **Non corrigé ici** : c'est un
  chantier deck-analyse, et le corriger noierait un changement d'UN artefact dans un diff de KPI de
  tout le corpus.

### Mesuré

| | avant | après |
|---|---|---|
| artefacts modifiés | — | **1** (`ogn-046-298`), aucun binding renuméroté |
| `report-unresolved` | 6, tous `section: effect_text` | **identique** — zéro sur le Rules Text |
| `report-unparsed` | 0 | **0** |
| sites `SILENT_DISCARD` | 3 (94 / 6 / 1) | **4** (94 / **13** / 6 / 1) |
| `DANGLING_REFERENCE` | 0 | **0** — les trois références neuves résolvent |
| jouables avec effet | 18 | **17** |
| exécutables sans effet | 59 | **59** |
| refusées | 1 103 | **1 104** |
| `unsupported_node` | 163 (`conditional` ×26) | **164** (`conditional` ×**27**) |
| listes de corpus | 26 / 33 | 26 / **32** |
| `make test` | 1 727 | **1 728** (35 005 assertions) |
| `test-suites-check` | — | **1 728 = 947+196+497+88** |
| `deck-remeasure` | — | **429 valeurs, 0 écart** |
| `make db-e2e` | 114/15/20/108 | **114/15/20/108** |

`make stan` **[OK] No errors** (quatre erreurs introduites, corrigées — dont un `attribute`
nullable qui devenait un garde réel et non une annotation), `phpstan-baseline.neon` **inchangée**,
`make cs-check` à 0 après un réalignement de `cs`.

**CPU vs CPU** : `Lux Proving Grounds` / `Garen Proving Grounds` **IDENTIQUE graine par graine** —
17/52/29,2/σ9,6, 17-13, 399 cartes, 1 918 taps, 33 cibles, 254 résolutions (`draw` 127,
`deal_damage` 77, `kill` 50), 0 Burn Out, 12 013 pas. Une **seconde paire choisie POUR la carte**,
`Azir Emperor Of The Sands Germany Rocklho` (3 `En Garde`) contre le même `Garen` : **identique
elle aussi** avant et après (20,9 / σ5,7, 0-30, 136 cartes, 39 résolutions). Le zéro est rendu
PRÉCIS plutôt que supposé, comme celui de `Mistfall` à la tranche 3 de la task-23 : `En Garde`
atteint bien des mains (**6** lignes de `session_decisions` la citent dans leur `detail` de
mulligan) et apparaît dans **ZÉRO** décision d'action — ni retenue (`action_id`), ni parmi les
`alternatives`. Elle n'était donc **pas offerte avant non plus**, ce que l'identité des deux suites
confirme par l'autre bout. `Yi Proving Grounds`, l'autre porteuse, **n'est pas montable** (aucun
Champion Legend) — dit plutôt que contourné. Base de mesure supprimée.

### Écarté nommément

- **les 13 cartes qui restent au site**, dont les cinq du « *here* » : leur correctif est un
  chantier de **ciblage** (`TargetPhraseParser`) et non de grant, et un site se tarife avant de se
  corriger ;
- **la confusion `determiner: 'self'` du profileur de KPI** (15 cartes) — nommée ci-dessus, à
  reprendre côté deck-analyse ;
- **l'exécution du `conditional` par le moteur** (27 cartes), le hors-périmètre que ce dossier
  nommait déjà : aucune task ne le porte au plan ;
- **la condition n'est PAS enseignée à `InEffectConditionParser::parse()`**, et c'est une décision
  de sûreté mesurée par la lecture du code : `SequenceEffectParser::tryParseTrailingIf()` interroge
  ce parseur sur le « *if* » final de la phrase ENTIÈRE, **avant** que le grant ne soit vu. La lui
  apprendre sans la coupure produirait un artefact **plus faux** qu'avant — un `conditional`
  enveloppant tout le « *Give …* », donc le PREMIER `+1` rendu conditionnel et le second toujours
  perdu. Coupure et condition naissent donc au même endroit ;
- **aucun scénario task-22 ni parcours Playwright neuf** : la carte SORT de la liste jouable, donc
  un navigateur en voit strictement moins qu'avant, et `make db-e2e` remonte les quatre plateaux
  aux mêmes comptes.

### À vérifier au merge

- **`js-e2e` et le parcours `@long` n'ont pas été rejoués.** Rien de cette tranche n'atteint le
  navigateur — aucun champ de projection, aucun geste — et `make db-e2e` remonte à l'identique la
  moitié qui pouvait bouger. C'est une **prédiction, pas une mesure** ;
- **la baseline suivie porte un mouvement réel** (`resources/deck-baseline/riftbound.json`, une
  valeur et son q3). Le relire est le geste que le fichier existe pour provoquer.

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="en-garde-repare"></a>
**✅ RÉPARÉ LE 2026-08-25 — task-27, et la troisième puce ci-dessus était FAUSSE.** L'artefact
porte désormais les deux instructions : une `sequence` dont le second pas est un `conditional`
(`ModifierGrantParser` `#tryStripAdditionalConditionalGrant`). **Zéro champ de schéma n'a
monté**, et c'est ce qui a tranché le ⚖️ n°1 vers l'option A : la condition « *le seul que
vous contrôliez là* » est celle que le règlement NOMME (740.2.a, « *A unit is **alone** when
there are no other friendly units at the same location* »), et la forme qui la porte existait
déjà — une `existence` NIÉE sur les unités amies, `excludes` retirant l'unité visée, que SIX
matcheurs `alone` d'`InEffectConditionParser` et de `StaticAbilityParser` construisent depuis
longtemps. Le lieu est l'idiome d'`Heroic Charge` pour « *at its location* »
(`location_of_binding`), et le lien entre les deux instructions est la 359.3.e.14.

**Conséquence moteur, annoncée et mesurée dans le même sens** : `En Garde` **SORT** de la
liste jouable — le compilateur refuse tout `conditional`. Jouables avec effet **18 → 17**,
refusées **1 103 → 1 104**, `unsupported_node: conditional` **26 → 27**, liste jouable avec
une unité **33 → 32** (plateau vide inchangé à 26). `RiftboundEffectCompiler` n'a pas bougé
d'une ligne. C'est le résultat correct : le moteur cessait de jouer une carte à moitié, et
c'est la seule direction qu'un artefact réparé pouvait donner ici.
