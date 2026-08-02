# Riftbound CardAst — Guide de passation pour Claude Code

> Document vivant, mis à jour à la fin de chaque session de travail sur le pipeline
> CardAst. Lis aussi `docs/PROJECT_GUIDELINES.md` (design de référence, principes
> d'architecture) avant de commencer. Ce guide-ci est opérationnel : état courant,
> méthodologie de debug, trous connus, prochaine étape.

## 1. Contexte

Le pipeline (`riftbound:ast:generate`) parse le texte de règles de chaque carte en AST
structuré (`CardAst.schema.json`). Il tourne entièrement en PHP réel — **exécute toujours
la vraie commande, ne devine jamais le comportement d'un parseur en le relisant**. Une
session de conception antérieure a tourné sur un miroir Python (faute d'exécution PHP
disponible à l'époque) ; ce miroir n'existe plus dans ce repo et n'est plus pertinent —
le PHP réel est la seule source de vérité depuis longtemps.

```bash
# Une carte
php bin/console riftbound:ast:generate --card-id ogn-XXX-298 --show-diagnostics

# Tout le corpus (résumé + comptage)
php bin/console riftbound:ast:generate --show-diagnostics

# Lister les cartes non résolues (préférer à un script Python ad hoc)
php bin/console app:riftbound:cards:report-unresolved --limit=20

# Lister les noeuds qui ont resolu MAIS perdu du texte (voir §2ter)
php bin/console app:riftbound:cards:report-unparsed --limit=20
php bin/console app:riftbound:cards:report-unparsed --effect=channel

# Tout ce qui a ete ignore / abandonne / non resolu, avec les cartes (voir §2bis).
# Lit le journal ecrit par ast:generate ; tourne en mode degrade sans lui.
php bin/console app:riftbound:cards:report-gaps
php bin/console app:riftbound:cards:report-gaps --category=DANGLING_REFERENCE --limit=100

# Les trois d'un coup, dans le conteneur
make ast-report            # LIMIT=10 par defaut, surchargeable : make ast-report LIMIT=40
make ast-gaps              # ecrit le rapport complet dans var/cardast-gaps.md (GAPS_FILE=...)
```

Les trois commandes partagent la même surface d'options : `--dir`, `--limit`,
`--format`, `--output=FILE`, `--fail-on-find`. `report-unparsed` ajoute `--effect=<id>` pour
ne travailler que sur un verbe à la fois ; `report-gaps` ajoute `--category=<CAT>` et sort
en Markdown par défaut.

`report-unresolved` trie par ordre alphabétique de fichier, ce qui correspond à l'ordre
des IDs pour `ogn-XXX-298` tant que XXX reste à 3 chiffres (les variantes
`ogn-XXXa-298`/`-star-` s'intercalent).

<a id="gaps"></a>
## 2bis. `report-gaps` — ce qui ne laisse aucune trace

Les deux rapports ci-dessus ont un point commun qui les limite : **ils dépendent de
l'artefact pour signaler lui-même son problème.** `report-unresolved` lit le tableau
`diagnostics`, `report-unparsed` lit `_unparsedContext`. Un parseur qui jette une clause en
silence, une passe d'antécédents qui ne trouve rien, une carte du corpus qui n'atteint jamais
un fichier — aucun des deux ne peut le voir. Ce sont les cas les plus coûteux, précisément
parce que rien ne dit qu'ils ont eu lieu.

### Deux sources, parce qu'aucune ne sait tout

**`riftbound:ast:generate` écrit un journal de run à chaque passage** —
`var/cardast-run.json`, systématiquement, pas derrière une option : un journal qu'on doit
penser à activer est un journal qu'on n'a pas le jour où il aurait servi. Une écriture qui
échoue est signalée et jamais fatale ; `--journal=""` le désactive.

Ce découpage **est** la conception, et la première version l'avait raté : elle re-déduisait
tout en scannant les artefacts et le corpus, donc elle pouvait dire *qu'*une carte n'avait pas
de fichier mais jamais *pourquoi*, et elle portait sa propre copie du placeholder `[NO TEXT]`
que le générateur normalise déjà — **deuxième source de vérité** pour une bizarrerie de
données, promise à se périmer en silence.

| Catégorie | Source | Cartes (2026-08-02) | Ce que ça veut dire |
|---|---|---|---|
| `SILENT_DISCARD` | journal | **2 sites** (1 carte chacun) | Un parseur consomme une clause exprès sans la représenter — **une ligne par site**, avec ce qu'il coûte |
| `SKIPPED_CARD` | journal | 0 | Le générateur a abandonné la carte, **avec la raison** |
| `DUPLICATE_CARD_ID` | journal | **1** | Même id deux fois : la seconde génération écrase la première |
| `MISSING_ARTIFACT` | les deux | 0 | Pas de fichier **et** rien dans le journal pour l'expliquer |
| `ORPHAN_ARTIFACT` | scan | 0 | Fichier sans carte — seul un scan peut le voir, le générateur ne regarde jamais les fichiers qu'il n'écrit pas |
| `NO_ABILITY_FROM_TEXT` | les deux | **2** | Texte présent, `abilities` vide — rien de modélisé |
| `DIAGNOSTIC` | artefact | 0 | L'artefact signale lui-même son problème |
| `UNPARSED_CONTEXT` | artefact | 198 | Résolu mais du texte jeté — détail via `report-unparsed` |
| `DANGLING_REFERENCE` | artefact | **48** | Anaphore dont la passe d'antécédents n'a rien trouvé |

Sans journal le rapport tourne quand même, en mode dégradé, et le dit en tête : il remonte
alors **5 faux positifs de plus** (les runes dont le texte a été blanchi), ce qui est la
démonstration la plus courte de ce que le journal apporte.

Le journal signale aussi un run **partiel** (`--card-id`, `--limit`) : le rapport avertit que
ses catégories par carte ne couvrent que ce que ce run a touché, au lieu de laisser lire un
`SKIPPED_CARD: 0` comme un état du corpus.

Trois trouvailles au premier passage, toutes invisibles jusque-là :

- **`sfd-193-221` (Grandmaster at Arms) est deux fois dans `cards.normalized.json`.** Le
  corpus annonce 1 181 cartes pour 1 180 artefacts, et l'écart n'était imputé à rien. La
  seconde génération écrase la première sans un mot.
- **48 cartes portent un pronom qui ne pointe nulle part.** « Double a friendly unit's Might.
  Give **it** [Temporary] » (Last Stand), « Banish a friendly unit, then play **it** »
  (Portal Rescue), « When you ready a friendly unit, give **it** +1 [M] » (Pirate's Haven) —
  l'antécédent existe dans la même capacité et n'est pas relié. Le nœud est structurellement
  valide et ne porte aucun texte résiduel : ni `report-unresolved` ni `report-unparsed` ne
  pouvaient le voir.
- **2 cartes ont du texte et zéro capacité modélisée** (`Reflection`, `XP Tracker`), toutes
  deux des tokens dont le texte est explicatif — donc probablement correct, mais c'est au
  lecteur d'en juger, pas au pipeline de le taire.

<a id="discards"></a>
### `SILENT_DISCARD` — la catégorie que les deux autres rapports ne peuvent pas avoir

Une clause qu'un parseur consomme **volontairement** en ne stockant rien ne laisse ni
diagnostic, ni texte résiduel, ni référence pendante : l'artefact est structurellement
parfait et dit tranquillement autre chose que la carte. `AstDiscardJournal`
(`Ast/Diagnostics/`) est le canal par lequel ces branches se signalent ; il est passé par
`AstAssemblerFactory` aux parseurs concernés, **optionnel et `null` par défaut**, donc chaque
test unitaire construit son parseur sans lui et n'enregistre rien.

**Le premier passage a chiffré une affirmation qui traînait dans le code, et elle était
fausse :**

| Site | Cartes | Occ. | Statut |
|---|---|---|---|
| ~~`TargetPhraseParser::bareHere`~~ | ~~77~~ | ~~81~~ | **corrigé** — voir ci-dessous |
| `TargetPhraseParser::secondTypeAfterQualifier` | 1 | 1 | Le second type est récupéré, le qualificatif de localisation n'est reporté sur aucun des deux |
| `PermissionModifierParser::hereTrailer` | 1 | 1 | Une permission limitée au battlefield de la source est stockée comme illimitée |

Le commentaire de `bareHere` disait « une simplification délibérée et de longue date affectant
beaucoup de cartes **sans coût réel** » — une assertion que personne ne pouvait vérifier.
Mesure : **77 cartes sur 1 180 (6,5 %)**, chacune **silencieusement élargie** de « à ce
battlefield » à « n'importe où sur le plateau ». Plus de cartes que n'importe quel groupe
d'effet d'`_unparsedContext` (le plus gros, `deal_damage`, en compte 27).

<a id="barehere"></a>
#### Le correctif : `here` → `is_at_my_battlefield`

Ce n'était **ni un nouveau vocabulaire ni une nouvelle lecture** — c'était une incohérence,
et trois autres endroits du code avaient déjà tranché dans l'autre sens :

- « at my battlefield », dans la même méthode : « *'my' narrows to the SAME location as the
  ability's own source specifically* » ;
- le filtre imbriqué plus bas : « *'here' is load-bearing… so it becomes
  is_at_my_battlefield rather than being consumed and dropped **the way a bare 'here' is
  elsewhere in this method*** » — il pointait littéralement la branche fautive ;
- `StaticAbilityParser` pour Void Gate : « *'here' becomes is_at_my_battlefield (the source
  IS the battlefield)* ».

Ancré dans la règle **462.2.b**, qui traite une référence à « here » comme l'endroit où
l'objet a réellement atterri — donc une localisation, pas un ornement.

Le cas spécial « attacking HERE » disparaît au passage : il aboutissait exactement à la même
condition, il n'est plus un cas spécial.

Diff mesuré : **80 fichiers**, et sur tout le corpus la **seule** valeur qui change est
`null → 'is_at_my_battlefield'`, 82 fois, toujours dans `filter.namedConditions`. Rien
d'autre ne bouge. 0 régression `report-unresolved`, 149 tests verts, `_unparsedContext`
inchangé (le mot était déjà consommé), et le site a disparu du journal.

Vérification sémantique sur le corpus : `Captain Farron` (« Other friendly units here »)
sort `ctrl: friendly + is_at_my_battlefield`, `Yasuo, Remorseful` (« an enemy unit here »)
sort `ctrl: enemy + is_at_my_battlefield` — ce qui confirme que « my » désigne la
localisation de la **source**, pas un battlefield contrôlé.

**La boucle complète en une session** : instrumenter → tarifer → corriger. Le journal n'a pas
servi à constater un trou, il a servi à démontrer qu'un trou qu'on croyait gratuit ne l'était
pas.

**Un rejet n'est pas un bug.** L'intérêt du journal n'est pas de blâmer ces branches mais de
les **tarifer** : un site qui couvre trois cartes peut rester ainsi indéfiniment, un site qui
en couvre quatre-vingts est une décision de modélisation en attente.

L'instrumentation **n'a modifié aucun artefact** (diff corpus : 0 fichier) — elle observe.

**Ce n'est toujours pas une preuve de complétude** : seuls les sites instrumentés parlent. Un
rejet non instrumenté reste exactement aussi invisible qu'avant, donc `SILENT_DISCARD: 3`
veut dire « trois sites connus », jamais « trois sites ».

**Discipline de signal.** Un rapport qui crie au loup finit ignoré : les cartes dont le
générateur a blanchi le texte sont exclues de `NO_ABILITY_FROM_TEXT` — via la liste du
journal, donc le littéral `[NO TEXT]` ne vit qu'à un seul endroit.

`make ast-gaps` écrit le rapport complet dans `var/cardast-gaps.md` (gitignoré) : c'est celui
qu'on **lit**, là où les deux autres sont ceux qu'on **surveille**.

<a id="metrique"></a>
## 2ter. La métrique a changé de nature (2026-08-02)

**`report-unresolved` renvoie zéro sur tout le corpus** — 1 180 artefacts, 0 diagnostic.
C'est un bon résultat, et ça rend la commande aveugle : elle ne peut plus ni détecter une
régression ni créditer un correctif. Une métrique saturée donne un faux sentiment de
complétude.

Résoudre un nœud n'est pas le comprendre. Un parseur peut reconnaître `deal_damage`,
émettre un nœud parfaitement valide, et jeter la proposition qui disait **quelle** unité :
les mots restants tombent dans `_unparsedContext` et rien ne les regardait.

**C'est ce taux qu'il faut suivre désormais, et `report-unparsed` est fait pour ça :**

| | départ | `from <zone>` | `channel` | `play` | `deal_damage` | `recycle` | `move` |
|---|---|---|---|---|---|---|---|
| Cartes | 252 / 1 180 (21,4 %) | 250 | 223 | 220 | 213 | 203 | **198 (16,8 %)** |
| Nœuds | 290 | 287 | 258 | 251 | 244 | 224 | **219** |

Soit **−24 % de nœuds** sur la série, sans une seule régression `report-unresolved`.

La colonne **WORDS** du rapport est le discriminant à lire : elle sépare le bruit du sens
sans qu'on ait à ouvrir les cartes.

- `channel` — 29 nœuds, **29 mots**, tous exactement `exhausted` : uniforme, et matériel
  (une rune épuisée ne paie pas d'Energy ce tour-ci) ;
- `gain_point` — 20 nœuds, **20 mots**, tous le mot `point` : résidu de tokenisation, le
  montant est déjà parsé à côté. Aucun sens perdu ;
- `play` — 29 nœuds, **238 mots** : ~8 mots par nœud, du vrai sens par terre.

Un ratio mots/nœuds proche de 1 est du bruit ; au-delà de 3, c'est une clause perdue.

### Correctif de ce lot : le trailer `from <zone>`

`ActionEffectParser` ne lisait « FROM *zone* » que pour `play`, `return`, `move` et
`place_in_zone`. Trois nœuds du corpus portaient ce trailer sur deux autres verbes et le
perdaient : `banish` (Cursed Sarcophagus, « banish all units **from your trash** ») et
`recycle` (Dr. Mundo, Forge of the Future). Ajouter les deux `effectId` à la liste suffit —
le trailer était déjà générique.

Diff mesuré sur tout le corpus : **3 fichiers**, 3 nœuds, 0 régression, `SCHEMA_VERSION`
inchangée (aucun champ ni kind nouveau, seulement un champ existant enfin renseigné).
Détail appréciable au passage : « from trash**es** » (pluriel, les deux joueurs) sort sans
`owner`, « from **your** trash » avec `role: controller`.

**Ce que ce correctif ne fait pas**, parce que l'inverse a d'abord été supposé : il ne
rend **pas** `banish` lisible comme du retrait de plateau. 19 des 21 nœuds `banish` du
corpus ne portent aucune zone parce que leur texte n'en nomme aucune — ils bannissent
« me »/« this » (`determiner: self`) ou quelque chose d'anaphorique (« banish one **from
among them** », les 5 cartes révélées une clause plus tôt). Un seul nœud gagne une zone
ici. Distinguer un banish qui creuse le deck d'un retrait adverse demande de résoudre
l'anaphore, ce qui est un tout autre chantier — voir
`src/Plugin/Riftbound/document/deck-analyse/kpi-board.md#kpi-23` pour la raison pour
laquelle le KPI de retrait exclut l'effet en entier.

### Correctif de ce lot : `channel … exhausted` — 29 nœuds, tombés à 0

Le plus propre du corpus, et le plus rentable : **29 nœuds sur 28 cartes, tous exactement
le mot `exhausted`**, aucune ambiguïté à lever.

La règle 430.2 est explicite — « that rune **enters the board exhausted** rather than
ready » — et 430.5 donne la forme de surface. La différence est matérielle : une rune
épuisée ne paie pas d'Energy ce tour-ci (164.2.a exige une rune prête), donc « channel 1 »
et « channel 1 exhausted » produisent la même taille de plateau et une ressource
utilisable différente.

**Le champ existait depuis le début.** `enterExhausted` est dans `CardAst.schema.json`
avec pour `$comment` littéral *« Channel-specific: 'Channel 1 rune exhausted' »* — et
aucun parseur ne l'avait jamais renseigné depuis ce chemin. Les 29 nœuds jetaient le mot
dans `_unparsedContext` et se lisaient comme des channels ordinaires. C'est un champ conçu
pour un cas, et le cas n'était pas branché.

**Le piège, et il était déjà tombé une fois dans ce même fichier.** Le Lexicon replie
`exhaust`/`exhausts`/`exhausted` sur un unique token ACTION canonique `exhaust`. Le test
doit donc porter sur `'exhaust'`, jamais sur la surface `'exhausted'` — la branche de
création de tokens (Gold gear) plus haut dans `ActionEffectParser` avait été écrite contre
le mot brut et **ne matchait aucune carte du corpus** jusqu'à correction. Son commentaire
le dit ; c'est ce qui a évité de refaire l'erreur ici.

Diff mesuré : **28 fichiers**, `channel` passe de 29 nœuds non parsés à **0**, 0 régression
`report-unresolved`, `SCHEMA_VERSION` inchangée. Vérification du JSON produit :
`enterExhausted: true` sur exactement 29 nœuds, `null` sur les 5 channels simples restants
(`Obelisk of Power`, `Virtuoso` ×3, `Sandstone Chimera`) — aucun faux positif, aucun faux
négatif, aucun `amount` déplacé.

`null` plutôt que `false` quand le mot est absent : null veut dire « la carte n'a rien
dit », et le défaut « prête » appartient aux règles (430), pas à une assertion que le
parseur poserait sur chaque nœud.

Aucun KPI ne lit `channel` aujourd'hui, donc aucune valeur d'analyse ne bouge. L'intérêt
est en aval : c'est le préalable à une dérivation de la génération de runes, qui ferait
sortir `extraDrawsByTurn` et consorts de leur statut d'entrée manuelle.

### Correctif de ce lot : `play` — limite de coût et réduction, 29 → 22 nœuds

Deux clauses, toutes deux avec un champ de schéma **existant et jamais rempli depuis ce
chemin** — le même motif que `enterExhausted`.

**1. La limite de coût sur le candidat** (`statComparisons`, schéma 2.97). Trois
formulations de surface, une seule forme canonique, vérifiée au tokenizer réel — « no more
than » est un unique token Operator `at most`, « costing » reste un Word :

```
with energy cost | at most <E2>
with cost        | at most <E2> and at most <rune_any>
costing          | at most <E3> and at most <rune_any>
```

**Sur quelle statistique tombe chaque comparaison vient du symbole, pas de la phrase** :
les formes à deux comparaisons ne nomment jamais Energy ni Power, elles disent « cost … et
… » et laissent `[E]2` contre `[Rainbow]` porter la distinction.

`EffectWrapperParser::tryChooseWithCostLimit()` avait construit cette forme le premier,
pour la phrase Choose, et son docblock nommait déjà ce lot comme volontairement laissé de
côté (« Spectral Matron ogn-226-298 **et ~8 autres**… use a different wording »). C'est
donc une dette identifiée par une session antérieure, pas une découverte.

**2. La réduction de coût** (`costReduction`, schéma 2.68, `$comment` décrivant exactement
ce cas) : `reducing its [Energy] cost by <symbole>` — Wild Claw, Reinforce.

**Pourquoi la limite débloque plus qu'elle-même** : la clause est assise entre le nom de la
cible et les trailers `from ZONE` / `ignoring its cost`. Tant qu'elle n'était pas consommée,
**tout ce qui la suivait restait bloqué derrière elle** — ces cartes perdaient leur queue
entière, pas une clause. La limite est donc tentée **des deux côtés** du trailer de zone :
la plupart des cartes écrivent la limite en premier, Fizz Trickster (sfd-140-221) écrit la
zone en premier, et l'anglais ne fixe pas d'ordre.

Diff mesuré : **9 fichiers**, `play` de 29 à 22 nœuds, 0 régression `report-unresolved`,
`SCHEMA_VERSION` inchangée. Six cartes se résolvent entièrement (Spectral Matron, Rell,
Fizz, Undying Loyalty, Glasc Mixologist, Wild Claw, Reinforce), Jayce (2 tirages) gagne sa
limite et sa zone et garde `this turn`.

**Conséquence en aval, et c'est la première du genre.** `RiftboundRecursionProfilerTest` a
échoué au passage suivant : **3 cartes de plus exposent un « play from trash »** — Spectral
Matron, Glasc Mixologist, Undying Loyalty. Leur `from your trash` était bloqué par la clause
de coût, donc elles se lisaient comme des « play » ordinaires et la borne d'usage de tout
deck les contenant était sous-estimée en silence. C'est la deuxième fois que ce garde
sur corpus réel paie. Voir
`src/Plugin/Riftbound/document/deck-analyse/usage-bound.md#trois-cartes-tardives`.

### Correctif de ce lot : le qualificatif de localisation, 34 → 27 nœuds `deal_damage`

**Le seul lot où la bonne réponse n'était pas de consommer.** `TargetPhraseParser` avait
déjà une branche pour « at a battlefield » qui **consommait et jetait** — une simplification
assumée, faite pour débloquer ce qui suivait (« Give a unit at a battlefield 4 Might »).

`report-unparsed` a montré six nœuds `deal_damage` où le qualificatif est **la dernière
chose de la clause** (Flurry of Blades, Unchecked Power, Tibbers, Rocket Barrage, Yone). Là,
le consommer n'aurait rien débloqué : ça aurait uniquement transformé une perte **visible**
en perte invisible, et fait baisser le taux sans rien améliorer. C'est précisément ce que
cette métrique existe pour empêcher.

D'où une **vraie représentation** plutôt qu'un rejet : `TargetNode.zone`, dont le `$comment`
dit « Where the target is drawn from… **Null defaults to the board** ». Un `zone: null`
affirmait donc « n'importe où sur le plateau », un ensemble **strictement plus large** que ce
que la carte décrit. La branche « there » juste au-dessus utilisait déjà cette forme pour le
même genre de restriction : c'est une incohérence qu'on ferme, pas une forme qu'on invente.

Trois formes de surface, et **c'est le pluriel qui bloquait** — vérifié au tokenizer réel :

```
"at a battlefield" -> at | a | 'battlefield zone'   (token ZONE)
"in a base"        -> in | a | 'base'               (token ZONE)
"at battlefields"  -> at | 'battlefield'            (token OBJECT !)
```

Le pluriel perd son déterminant **et** lexe comme l'Object type-de-carte, pas comme une
Zone : un test écrit contre le singulier ne pouvait structurellement pas l'attraper.

Le singulier a été corrigé en même temps, délibérément : représenter le pluriel en
continuant de jeter le singulier aurait rendu l'AST incohérent entre deux formulations de la
même idée.

Diff mesuré : **73 fichiers** — de loin le plus large de ces lots, le singulier étant très
répandu. Le diff structurel field-par-field confirme que **seuls** `target.zone` (76
écritures : 71 `battlefield`, 5 `base`) et des entrées de `_unparsedContext` bougent ; aucun
montant, aucune cible, aucun `effectId`. 0 régression `report-unresolved`, 149 tests verts,
`SCHEMA_VERSION` inchangée.

### Correctif de ce lot : « the rest », 22 → 2 nœuds `recycle`

Le plus uniforme rencontré — **18 des 22 nœuds sont exactement `the rest`** — et pourtant
pas un trailer : c'est de l'**anaphore**, la famille repoussée deux fois (le `banish` « from
among them », le `play` « one of them »). Le ratio mots/nœuds de 2,3 signalait bien
l'uniformité, mais uniforme ne veut pas dire simple : c'est la limite de cet indicateur.

Trois formes, aucune ne contenant de mot d'objet — d'où un `target: null` pur et la phrase
entière perdue :

```
"the rest"            -> the | rest              (Determiner|Word)
"the remaining cards" -> the | remaining | card  (…|Word|Object)
"the other"           -> the | other             (Determiner|Determiner)
```

**Ce que ça a demandé de trancher.** Le `$comment` du champ `excludes` listait justement
« 'the other' referring to the remainder of a previously revealed/chosen set » parmi les
formes **volontairement non modélisées**, avec « Revisit once GrammarMatcher has a real
coverage budget ». La conclusion de ce lot est que **ça n'avait pas sa place dans
`excludes`** : une carte bannie part en Banishment, une carte jouée part sur le plateau —
elle a *physiquement quitté* le groupe regardé. Le reste est donc un fait d'état de jeu à la
résolution, pas une exclusion à décrire. Le décrire comme une exclusion redirait ce que le
changement de zone dit déjà. Le `$comment` du schéma a été mis à jour en conséquence
(prose uniquement, `SCHEMA_VERSION` inchangée).

La représentation est donc `determiner: 'each'` sur **`fromAmong`** — le pool ajouté en
schéma 2.130 pour la formulation sœur « from among them », que **ces mêmes cartes portent
déjà sur leur étape de banish**. Laissé pendant (`targetBindingId: null`), la passe
d'antécédents de `SequenceEffectParser` le remplit : **18 des 21 se résolvent sur un vrai
antécédent** (`reveal_target_1`). Les 3 pendants restants sont légitimes — `Divine Judgment`
(« the rest » après quatre choix distincts : aucun antécédent unique n'existe) et `Rek'Sai`
(dont le « play **one** » est lui-même encore non parsé).

**Un bug de placement, attrapé par la mesure et non par la relecture.** La première version
testait `$count >= 2` dans un retour anticipé — or `$count` n'est assigné qu'**après** ces
retours. Variable indéfinie, condition toujours fausse, branche jamais déclenchée : le
rapport a affiché **229 fichiers modifiés pour 0 nœud gagné**, une renumérotation de
bindings sans le moindre bénéfice. Un diff de corpus qui bouge beaucoup sans que le
compteur bouge est un signal d'erreur en soi, et c'est ce qui l'a révélé. Corrigé :
21 fichiers, 20 nœuds.

Diff mesuré : **21 fichiers**, `recycle` de 22 à 2, 0 régression `report-unresolved`,
149 tests verts. Le diff structurel champ par champ ne montre que `_unparsedContext`,
`target.determiner` et `target.fromAmong.*` — rien d'autre.

Les 2 restants sont d'une autre nature : « recycle that spell **after you play it** » (Fizz,
un ordre temporel) et « recycle **one or both of them** » (Candlelit Sanctum, un choix de
quantité sur un pool).

### Correctif de ce lot : `any number of your [adj] units`, 29 → 24 nœuds `move`

**Le lot qui confirme le pronostic plutôt que de l'infirmer.** `move` avait été signalé deux
fois comme à laisser : 29 nœuds pour **21 contextes distincts**, presque un par carte, et un
`toZone` nul quasiment partout. C'est bien ce que le dépouillement montre — mais il y avait
un amas propre dedans, et le repérer a demandé de sonder le parseur plutôt que de lire le
rapport.

**Le blocage était sur le SUJET, pas sur la destination.** En passant les phrases réelles à
`TargetPhraseParser`, trois retournaient `null` — donc la clause entière était perdue, sujet
*et* destination :

```
any number of your units        -> NULL   (Bard, Mercurial   ×3)
any number of your token units  -> NULL   (Azir, Sovereign   ×2)
an attacking unit               -> NULL   (Overzealous Fan   ×1)
a unit to the same battlefield  -> consumed=2/6  (sujet OK, destination perdue)
```

La branche `any number of` existait — pour « any number of **friendly** units » — et
s'arrêtait net sur le possessif `your`, qui n'est traité que par la branche démarrant la
phrase *entière* par « your ». Ajouter le possessif et un adjectif prénominal issu
d'`ADJECTIVE_CONDITIONS` suffit ; `is_token` et `is_attacker` étaient déjà dans le
vocabulaire fermé, donc **aucune extension de dictionnaire**.

**Et débloquer le sujet a libéré la destination** : `toZone` se remplit maintenant tout seul,
avec `location.namedConditions: ['is_open']` pour « to an open battlefield » (Bard) et
`location.reference: self` pour « to this battlefield » (Azir). Même cascade que la limite de
coût du lot `play`.

**Une régression, attrapée par le diff de corpus.** La première version consommait
l'adjectif sans regarder ce qui suit — or plusieurs entrées d'`ADJECTIVE_CONDITIONS` sont
aussi des noms. « spend **any number of buffs** » (Albus Ferros) s'est fait manger son nom
comme qualificatif et a perdu sa phrase : `spend_buff` est passé de 6 à 7 pendant que `move`
s'améliorait. Un lot qui répare un effet et en dégrade un autre est exactement ce que la
mesure sur tout le corpus existe pour montrer. Corrigé en n'acceptant l'adjectif que si un
mot d'`OBJECT_TYPE_WORDS` suit.

**Portée volontairement étroite** : consommer un adjectif prénominal partout où un nom est
attendu serait la correction générale, mais `TargetPhraseParser` est le parseur le plus
réutilisé du pipeline et plusieurs de ces adjectifs se résolvent déjà par d'autres chemins.
Une bascule de comportement à l'échelle du corpus ne vaut pas 5 nœuds sans être mesurée pour
elle-même. C'est ce qui laisse « an attacking unit » (1 nœud) de côté.

Diff mesuré : **5 fichiers**, exactement les 5 nœuds, 0 régression, 149 tests verts. Le diff
structurel, une fois écarté le bruit de renumérotation des bindings, ne montre que
`target.*`, `toZone.*` et `_unparsedContext`.

### Prochaines cibles

Sur `move`, les 24 restants n'ont pas de second amas : le thème récurrent est le
**vocabulaire de destination** (`the same` / `a different` battlefield, `here`, `there`, « to
that enemy unit's battlefield », « to a single location ») et des sujets composés portant des
comparaisons de Might. Les deux premiers demanderaient d'étendre le vocabulaire fermé des
`namedConditions` — une décision de conception ancrée dans les règles, pas un ajout de
parseur à faire au fil d'un lot.

Sur `deal_damage`, les 27 nœuds restants ne se traitent plus par une clause :

| Reste | Nœuds | Nature |
|---|---|---|
| « instead » | 5 | **Remplacement** — « deal 5 to it instead » veut dire *à la place de*, pas *en plus*. Sans représentation, l'AST cumule les deux dégâts. Perte matérielle, surtout pas à consommer |
| « split among », « each of up to two units » | 4 | **Répartition** de dégâts entre plusieurs cibles |
| « equal to my Assault », « equal to the damage marked on it » | 3 | Montant **dynamique** contre une référence |
| « for each Equipment attached to me » | 2 | **Mise à l'échelle** |
| « here », « at the same location », « in combat », « unless… » | 5 | Anaphore, contexte de combat, condition |

Ce qui reste sur `play` n'est plus un problème mais cinq, tous de nature différente — d'où
l'arrêt là aussi plutôt qu'un forçage :

| Reste | Nœuds | Nature |
|---|---|---|
| « here », « to an occupied enemy battlefield », « to the same location » | 6 | Trailers de **localisation** — le plus gros groupe cohérent restant |
| « one », « one of them » | 3 | **Anaphore** — même blocage que le `banish` du lot précédent |
| « two 1 [M] Tentacle unit tokens » | 3 | Un `create_token` mal formé en `play` |
| « no more Energy than **the killed unit** », « less than **your points** » | 2 | Comparaison contre une **référence**, pas une constante — `matchCostLimit` ne fait que du constant, délibérément |
| « this turn », « you control » | 2 | Durée, et un suffixe de cible non consommé |

Hors `play` et `deal_damage`, par rendement :

- **`gain_point` — 20 nœuds, 20 mots (`point`)** : résidu de tokenisation pur, à ignorer
  ou à nettoyer côté lexique. Aucun sens perdu.

**Note de correction** : un état antérieur de ce document annonçait que `deal_damage`
débloquerait le croisement réponse × Might du KPI 23. C'est faux — aucun nœud `deal_damage`
du corpus ne porte de contrainte de Might. Ces contraintes (« kill a unit with 2 [M] or
less ») sont sur `kill`, et c'est là qu'il faudra aller pour ce croisement.

## 2. État actuel

- **868/952 cartes résolues (91.2%)**, mesuré en PHP réel. **Toutes les cartes `ogn-*`
  et `ogs-*` sont résolues.** Le scope `sfd-*`/`unl-*` reste explicitement demandé par
  l'utilisateur (confirmé à nouveau plusieurs fois) — la liste `report-unresolved`
  commence désormais à `unl-020-219` (partiellement améliorée cette session, voir §7 —
  reste 1 sous-problème réel non résolu).
- **877/952 cartes résolues (92.1%)** — mise à jour la plus récente de ce compteur ;
  voir §7 pour le détail des cartes résolues après `unl-020-219`. **Le trou "position
  Predict" documenté depuis plusieurs sessions a été comblé cette session** (23+
  fichiers déjà "résolus" corrigés silencieusement, voir §7) — le compteur de 952 ne
  bouge pas pour ce fix précis (c'était déjà compté "résolu", juste faux), mais la
  fiabilité du corpus déjà "résolu" s'améliore nettement.
- **881/952 cartes résolues (92.5%)** — les 4 dernières cartes `sfd-*` de la liste
  `report-unresolved` (`sfd-201-221`/`sfd-249-221` Chem-Baroness, `sfd-211-221` Marai
  Spire, `sfd-213-221` Ornn's Forge) sont maintenant résolues, sur instruction explicite
  de l'utilisateur de suivre STRICTEMENT l'ordre du `report-unresolved` plutôt que de
  sauter aux cartes `unl-*` suivantes. **La liste `report-unresolved` ne contient plus
  aucune carte `sfd-*`** — elle recommence désormais à `unl-016-219`. Voir §7 pour le
  détail des 3 nouveaux concepts de schéma construits.
- **883/952 cartes résolues (92.8%)** — `unl-016-219` (Scorchclaw) et `unl-035-219`
  (Monch) résolus, sur demande explicite ("continue sur unl-016-219"). Le gap "and
  enter ready/exhausted comme second grant d'un Static composé" (documenté depuis la
  session qui avait ajouté les bail-outs `return null` explicites dans
  `ModifierGrantParser`/`DynamicCostReductionParser`) est comblé SANS nouveau nœud de
  schéma — voir §7 pour le détail (`_companionReplacement`, un DEUXIÈME `AbilityNode`
  top-level construit par `AstAssembler`). Aucun bump de `schemaVersion` pour ce fix.
- **884/952 cartes résolues (92.9%)** — `unl-020-219` (Dancing Grenade) résolu, sur
  demande explicite ("continue sur unl-020-219"). Deux sous-problèmes ("If they do,"
  généralisé au-delà de "If you do," ; "deals N additional Bonus Damage for each
  time X" via `ModifierEffectNode.attribute='bonus_damage'` + `EventCountValueNode`
  avec `of.role='self'`) — voir §7. Aucun bump de `schemaVersion` non plus (seulement
  de nouveaux sites de construction PHP pour des concepts déjà dans le schéma).
- **887/952 cartes résolues (93.2%)** — `unl-051-219`/`unl-051a-219` (Ivern, Nurturer)
  résolues, sur demande explicite ("continue sur unl-051-219"), + `unl-192-219`
  (Alpha Strike) résolue en bonus par le même fix partagé (`splitAtDoThisOrFirstComma`,
  voir §7). Nouveau branchement `InEffectConditionParser` pour "you revealed X"
  (`EventOccurredConditionNode`, `eventId='reveal'`). **2 sous-problèmes silencieux
  restent sur Ivern malgré 0 diagnostic** (partitif "from among them" / "the rest") —
  voir §8. Aucun bump de `schemaVersion`.
- **888/952 cartes résolues (93.3%)** — `unl-073-219` (Deadly Flourish) résolu, sur
  demande explicite ("continue sur unl-073-219"). Nouveau `DelayedEffectNode.boundTo`
  (schéma 2.101) pour "When IT dies this turn, <effect>" - regarde un objet DÉJÀ LIÉ
  (target_binding) plutôt qu'une catégorie de futurs objets via `filter` (mutuellement
  exclusifs) — voir §7.
- **908/952 cartes résolues (95.4%)** — session la plus longue à ce jour : 17 cartes
  résolues d'affilée (`unl-078` → `unl-140`, en STRICT ordre `report-unresolved`, sur
  confirmation répétée de l'utilisateur à chaque point d'étape). Schéma **2.101 → 2.108**
  (7 bumps : `boundTo`/`TypeBranchEffectNode`/`CreateTokenEffectNode.bindingId`/
  `CreateTokenEffectNode.copySource`/`TriggerSuppressorNode`/`ReplacementAbilityNode.
  useRestriction`/`LethalDamageOverrideNode`/`NameTagEffectNode`+`hasNamedTag`). Voir §7
  pour le détail complet, session par session. Une régression a été introduite ET
  corrigée EN COURS DE SESSION (widening `ActionEffectParser`'s "and"/"then" continuation
  à un verbe nu a cassé `ogn-071/134/138-298` — "channel N rune(s) EXHAUSTED" partage le
  même canonical que l'action "exhaust" - corrigé en exigeant qu'il reste au moins un mot
  après le verbe). `unl-095-219` (Grim Resolve) a été commencée puis EXPLICITEMENT
  abandonnée sur demande de l'utilisateur ("continus vers la carte suivante") — reste
  non résolue, voir §9 pour l'état exact où elle a été laissée.
- **908/952 cartes résolues (95.4%) — INCHANGÉ** : session de correction d'un bug
  **silencieux-mais-faux** (aucune carte non résolue traitée, donc le compteur ne bouge
  pas — c'était déjà compté "résolu", juste sémantiquement faux). Point de départ : une
  question de l'utilisateur sur `ogn-048-298` (Meditation) — l'AST écrasait la **phase de
  lancement** (rule 349/356) et la **phase de résolution** en un seul `cost_gated`, avec
  `additionalCost: null`. Diagnostic : `SequenceEffectParser::stripAsAdditionalCostToPlay()`
  jetait le marqueur "As an additional cost to play this" puis laissait la machinerie de
  résolution absorber le coût. **3 sorts corrigés** (Meditation `ogn-048-298`, Heedless
  Resurrection `unl-142-219`, Sacrifice `unl-173-219`) : le coût de lancement va désormais
  sur `SpellEffectAbilityNode.additionalCost` (un `AdditionalCostAbilityNode`), et l'effet
  lit `paid_additional_cost` via un `conditional` (Meditation) — voir §7. Schéma **2.108 →
  2.109** (champ `optional` requis sur `AdditionalCostAbilityNode`, rule 356 optionnel vs
  mandatory). Bonus : gap `TargetPhraseParser` "friendly **Mighty** unit" (adjectif APRÈS
  contrôleur) comblé (Sacrifice était doublement cassée : cible perdue dans
  `_unparsedContext` EN PLUS de la mauvaise phase). **Filet anti-régression ajouté**
  (`report-unresolved` est aveugle à ce bug, 0 diagnostic) : `AstAssemblerFactory` extrait
  le câblage du pipeline, et `tests/Plugin/Riftbound/Ast/AdditionalCostPhaseTest.php`
  verrouille la forme d'AST des 3 sorts + un invariant corpus (tout nœud `additional_cost`
  porte un `optional` booléen). Diff corpus complet before/after (snapshots comparés,
  `schemaVersion` neutralisé) : 48 fichiers touchés = 44 `optional=true` + 4
  `optional=false` (exactement les coûts mandatory) + 3 sorts restructurés + 4
  renumérotations cosmétiques de `bindingId` ; **zéro régression**.
- **909/952 cartes résolues (95.5%)** — `unl-095-219` (Grim Resolve) résolu, sur demande
  explicite ("continuons ... en suivant l'ordre de l'id"). AUCUN bump de schéma
  (`combat_won` était déjà dans l'enum EventId) : `SequenceEffectParser` accepte un premier
  step `'modifier'` comme antécédent-binding (gaté sur un `target_binding` dangling
  réellement présent en aval, via `hasDanglingTargetBinding()`) + nouvelle méthode
  `EffectWrapperParser::parseWhenBoundWinsCombatDelayedEffect`. `gain_xp` reste
  `target: null` (convention corpus, l'XP est une ressource de JOUEUR — rule 729/731).
  Voir §9. Diff corpus : 1 seul changement sémantique réel + 123 renumérotations
  cosmétiques `binding_N` ; zéro régression.
- **911/952 cartes résolues (95.7%)** — `unl-143-219`/`unl-143a-219` (Kha'Zix, Mutating
  Horror) résolues, AUCUN bump de schéma. (1) Condition "an enemy unit is alone here" via
  un nouveau branchement `InEffectConditionParser` réutilisant le nœud `existence(exactly
  1)` d'Isolate (unl-124), `zone.location = self`. (2) Bug SILENCIEUX corpus-wide corrigé :
  "give <target> <grant> AND <effet>" perdait la clause "and <effet>" (0 diagnostic) —
  `EffectWrapperParser` produit maintenant une `sequence [grant, action]` quand le membre
  après "and" est une action (corrige aussi ogn-027/027a "and ready me", améliore unl-155
  "and Stun"). Voir §9. Diff : 6 changements sémantiques réels (tous améliorations) + 123
  renumérotations cosmétiques ; zéro régression.
- **913/952 cartes résolues (95.9%)** — `unl-145-219`/`unl-145a-219` (Pyke, Returned)
  résolues, **schéma bumpé 2.109 → 2.110** (`TriggeredAbilityNode.useRestriction`
  optionnel). "Once each turn, when an enemy unit dies while I'm at a battlefield, play a
  Gold gear token exhausted." — 3 pièces : (1) classifieur route "Once each turn, when..."
  (sans would/instead) vers Triggered ; (2) `AstAssembler::buildTriggeredAbility` strippe
  "Once each turn," → `useRestriction(once_per_turn)` ET extrait la condition intervenante
  "while I'm at a battlefield" → `TriggeredAbilityNode.condition` (slot existant, jamais
  construit avant ; **`InEffectConditionParser` injecté dans `AstAssembler`** — le besoin
  documenté en §8 pour unl-211) ; (3) l'effet token créé était déjà géré. **Bug SILENCIEUX
  corrigé au passage** : l'extraction générale de "while <cond>" dans le trigger a aussi
  rempli la condition de `unl-150-219`/`unl-150a-219` ("When an opponent plays a unit while
  I'm at a battlefield, ...") qui la perdait silencieusement (elles gardent leur diagnostic
  préexistant SANS RAPPORT sur /effect/steps/1). Diff : 10 changements sémantiques réels
  (tous améliorations) + 123 renumérotations cosmétiques ; zéro régression, tests au vert.
- **914/952 cartes résolues (96.0%)** — `unl-146-219` (Syndra, Transcendent) résolue,
  **schéma 2.110 → 2.111** (`is_in_showdown` dans `NamedConditionId`). "While I'm in a
  showdown, your spells have [Repeat]..." — la condition "I'm in a showdown" (Showdown =
  état de jeu formel, rules 144.1.c/154/806) via un nouveau branchement additif dans
  `InEffectConditionParser`, sibling exact d'`is_in_combat`. 1 carte, changement purement
  additif (branche exact-match), zéro risque de régression.
- **917/952 cartes résolues (96.3%)** — `unl-147-219`/`unl-147a-219`/`unl-238-219` (Baron
  Nashor) résolues, **schéma 2.111 → 2.112** (`TokenSpecNode.name` + `CreateTokenEffectNode
  .onlyIfAbsent`, deux champs optionnels non-required). "As you play me, add the Baron Pit
  battlefield token to the board if it's not there already. If you do, I enter there." —
  skeleton matcher dédié `tryParseAddNamedBattlefieldTokenEntry` (même discipline que
  Tideturner/Bone Skewer) : produit un TriggeredAbilityNode (card_played/self, comme
  unl-138 "As you play this") dont l'effet est `sequence[create_token(battlefield token
  NOMMÉ "Baron Pit", destination=board, onlyIfAbsent=true, bindingId), move self →
  toZone.location=target_binding]`. **Le "If you do," est plié dans la séquence** (le
  token de battlefield nommé est garanti présent après le create quoi qu'il arrive — même
  classe de gap "dépendance inter-étapes runtime" que pronom→binding Choose, §8). Les
  tokens de battlefield NOMMÉS restent sinon non modélisés ("Brush" de unl-195/233 tombe
  toujours en `_unparsedContext` — ce matcher ne couvre QUE la forme "As you play me, add",
  pas "replace that battlefield with"). Diff corpus : 3 changements sémantiques réels
  (unl-147/147a nouvellement résolues, unl-238 corrigée silencieusement), zéro cosmétique
  (bindingId fixe, pas le compteur global), zéro régression, tests au vert.
- **919/952 cartes résolues (96.5%)** — `unl-150-219`/`unl-150a-219` (Ashe, Frost Archer)
  résolues, **schéma 2.112 → 2.113** (`move` dans `PermissionId`). "...[Stun] it. They
  can't move it this turn." — le step "They can't move it this turn" (non résolu) devient
  un `restrict_permission` sur l'OBJET "it" (target_binding dangling, cohérent avec le
  "[Stun] it" du step précédent), `permissionId='move'`, duration this_turn ; branche
  dédiée dans `SequenceEffectParser::parseWithPossiblePronounSubject` ("They" mover est
  redondant — seul le contrôleur peut bouger l'unité, même convention que "Units can't
  move to base"). La condition "while I'm at a battlefield" avait déjà été remplie à la
  session unl-145. 2 cartes, zéro régression.
- **920/952 cartes résolues (96.6%)** — `unl-156-219` (Deathknell) résolue, AUCUN bump de
  schéma. "If I didn't die alone, draw 1." — la NÉGATION de "I died alone" (déjà géré) :
  "not alone" = il y AVAIT d'autres unités amies = même nœud `existence` mais `negated:
  false` (le reminder de la carte le confirme verbatim). Branche additive exact-match dans
  `InEffectConditionParser`, 1 carte.
- **921/952 cartes résolues (96.7%)** — `unl-163-219` (Mageseeker Investigator) résolue,
  **schéma 2.113 → 2.114** (`AppliedCostNode` + `AppliedCostActionNode`). "Opponents must
  pay [A] for each unit beyond the first to move multiple units to my battlefield at the
  same time." — rule **204.4** cite CETTE carte VERBATIM comme son propre exemple canonique
  d'**Applied Cost** : une habileté passive qui TAXE une Game Action (ici, bouger 2+ unités
  vers mon battlefield simultanément) au lieu de modifier un coût de play/activation/keyword
  (distinct de `CostModifierNode`, rule 204.1/204.2/820 ; l'Applied Cost s'attache à la Game
  Action elle-même — rule 204.4.a/204.4.c, hors chaîne et non réactible 204.4.b). Nouvelle
  branche dédiée dans `StaticAbilityParser` (verbe `must` + `pay` + symbole + squelette
  exact "for each unit beyond the first to move multiple units to my battlefield at the same
  time"), payer=`all_opponents`, cost=[A] (`power`/domain null), `perUnitBeyondFirst=true`,
  action move → destination battlefield location=self, `simultaneous=true`. 1 carte, branche
  exact-match, zéro régression (rapport 38→37 diagnostics, exactement −1).
- **922/952 cartes résolues (96.8%)** — `unl-164-219` (Safety Inspector) résolue,
  **schéma 2.114 → 2.115** (`SelectorFilterNode.controllerRef` + `ActionExemptionNode`).
  "each player must kill one of their units. If you paid my additional cost, you don't kill
  a unit this way." — DEUX sous-problèmes couplés (build complet demandé explicitement par
  l'utilisateur) : (1) l'action distributive OBLIGATOIRE via un `for_each` sur `each_player`
  dont le corps est un kill ; "their" scope l'appartenance de l'unité tuée au joueur ITÉRÉ
  via le nouveau `controllerRef` (role='each_player') que l'enum fixe friendly/enemy
  (relatif au contrôleur de la carte) ne peut pas exprimer — nouvelle méthode
  `SequenceEffectParser::tryParseEachPlayerMustKillOwnUnit`. (2) L'auto-exemption "you don't
  kill a unit this way" → nouveau `ActionExemptionNode` (player=controller, actionEffectId
  lu depuis le verbe après "don't", "this way" référence l'action distributive sœur),
  construit dans `parseWithPossiblePronounSubject` ; le `conditional` englobant
  (paid_additional_cost) était déjà correctement produit par le chemin embedded-if. 1 carte,
  zéro régression (rapport 37→35 diagnostics = −2), tests au vert.
- **923/952 (97.0%)** — `unl-166-219` (Stalking Wolf) résolue, AUCUN bump de schéma.
  "As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You may
  play me to its battlefield (even if you don't have other units there)." — QUATRIÈME
  forme de consequence pour `PlayCostAbilityParser::parseConsequence()` ("you may play me
  to its ZONE"), reconnue en squelette exact-match : construit un `ActionEffectNode
  (effectId='play', toZone.location=target_binding)` pointant sur le binding du coût de
  kill (déjà assigné par `bindCostChoiceTarget`) — la destination explicite via
  target_binding remplace de facto la condition par défaut, donc "even if you don't have
  other units there" est simplement consommé sans nœud dédié. 1 carte, zéro régression.
- **925/952 (97.2%)** — `unl-169-219` (Ashe, Focused) + `unl-170-219` (Atakhan)
  résolues, **schéma 2.115 → 2.116** (`TriggeredAbilityNode.linkedTo` +
  `AdditionalCostAbilityNode.consequence` élargi en single-ou-array de `CostModifierNode`).
  - Ashe, Focused : "Choose an opponent. They reveal their hand. Choose a card revealed
    this way and banish it. When they hold, return it to their hand (even if I'm no
    longer on the board)." — DEUX sous-problèmes construits ensemble sur confirmation
    explicite de l'utilisateur après question posée (AskUserQuestion) : (1) "Choose X and
    banish it" (continuation d'action après un Choose, gap non couvert par le "and
    <second target>" existant) ; (2) rule **390.5** (Delayed **Linked** Ability) —
    "even if I'm no longer on the board" = la fenêtre d'activité de la SECONDE habileté
    est liée à la zone de l'OBJET affecté par la première (la carte bannie, rule
    390.5.a/390.5.c.1), pas à la présence de la source sur le board (défaut rule
    383.2.c). Nouveau `AstAssembler::tryParseAsheFocusedRevealBanishReturn` — skeleton
    matcher complet retournant l'habileté primaire + un marqueur interne
    `_companionTriggered` (même mécanisme que `_companionReplacement`, expansé dans
    `assemble()` en un DEUXIÈME `TriggeredAbilityNode` top-level portant `linkedTo`).
    Références cross-ability délibérées (le trigger/`linkedTo` de la 2e habileté
    réutilisent les bindingId de la 1ère) — justifié spécifiquement par la sémantique de
    la rule 390.5.
  - Atakhan : "You may kill a friendly unit as an additional cost to play me. If you do,
    I cost [E]1 less for each Energy it costs and [O]1 less for each Power it costs." —
    câblage RÉEL (jamais fait avant) de `CostModifierNode.linkedCostBinding` (conçu
    depuis longtemps, jamais construit) : `DynamicCostReductionParser::parse()` gagne un
    2e paramètre optionnel `$linkedBindingId`, une branche "for each Energy/Power it
    costs" (WHICH cost component lire = déduit du `resource` de `reductionPerMatch`
    lui-même, pas un champ séparé), et une récursion pour le second "and [reduction] for
    each [autre resource] it costs" (deux `CostModifierNode` indépendants liés au MÊME
    objet sacrifié) — nécessite un token de continuation synthétique ("costs") car la
    2e clause n'a pas son propre verbe. `PlayCostAbilityParser` injecte maintenant
    `DynamicCostReductionParser` et tente ce chemin dans sa branche "if you do" avant le
    fallback `sequenceParser`. Diff corpus avant/après (bindingId + schemaVersion
    neutralisés) : uniquement les 2 cartes visées, zéro régression.
- **927/952 (97.4%)** — `unl-172-219`/`unl-172a-219` (LeBlanc, Fragmented) résolues,
  **schéma 2.116 → 2.117** (`NamedConditionId` : `is_beginning_phase`/`is_awaken_phase`/
  `is_draw_phase`/`is_main_phase`). "Draw 1. If it's your Beginning Phase, draw 2
  instead." — condition de phase COURANTE ("is-it-phase-X-right-now"), distincte du
  trigger "at the start of X Phase" (`PhaseTriggerParser`) et de la narrowing
  HISTORIQUE "died during X Phase" (`EventOccurredConditionNode.phase`, schéma 2.93) —
  nouvelle branche additive dans `InEffectConditionParser`, `of=controller` (même
  convention que `has_played_card_this_turn`/`combat_tied`). 2 cartes, zéro régression.
- **928/952 (97.5%)** — `unl-174-219` (Shard of Undoing) résolue, **schéma 2.117 → 2.118**
  (`OrdinalOccurrenceConditionNode.phase`, même champ/vocabulaire que
  `EventOccurredConditionNode.phase`, flaggé comme gap connu depuis la session qui a
  ajouté ce dernier). "The first time a friendly unit dies during your Beginning Phase
  each turn, each opponent must kill one of their units." — DEUX sous-problèmes :
  (1) `FirstTimeTriggerParser`'s trailer "each turn"/"in a turn" élargi pour reconnaître
  aussi "during your <Phase> Phase each turn" (le gap documenté depuis la création de ce
  parseur) ; (2) nouvelle méthode `SequenceEffectParser::tryParseEachOpponentMustKillOwnUnit`
  — contrairement à "each player must kill" (unl-164, un vrai `for_each`/`controllerRef`
  car s'applique AUSSI au contrôleur), "each opponent" dans le scope 1v1 Duel du projet
  (CLAUDE.md) est toujours exactement UN joueur : simple kill mandatory avec
  `target.filter.controller='enemy'`, même simplification qu'Atakhan
  (`tryParseDefenderMustKillOwnUnitHere`). Tous les 4 autres sites de construction
  `ordinal_occurrence` mis à jour avec `'phase' => null` pour rester cohérents avec
  `EventOccurredConditionNode.phase`'s convention (clé toujours présente). Zéro
  régression (vérifié cette fois avec un script de normalisation Python dédié
  `normalize_and_diff.py`, plus robuste que le diff manuel pour isoler les vrais
  changements sémantiques du bruit `binding_N`/`schemaVersion`).
- **930/952 (97.7%)** — `unl-177-219`/`unl-177a-219` (Ivern, Friend to All) résolues,
  **schéma 2.118 → 2.119** (`ModifierEffectNode.operation='grant_tag'` + `grantedTag` +
  `ReferenceNode.role='chosen_option'`). "As you play me, choose Bird, Cat, Dog, or Poro.
  I gain that tag. / When I conquer or hold, score 1 point if your units have all of the
  following tags among them — Bird, Cat, Dog, and Poro." — DEUX pièces : (1) nouveau
  `AstAssembler::tryParseChooseTagThenGainTag` (skeleton matcher, appelé depuis
  `buildStaticAbility` comme Baron Nashor — `AbilityShapeClassifier` ne route QUE "As you
  play THIS" vers Triggered, pas "As you play ME" ; élargir le classifieur aurait cassé 3
  familles de cartes déjà résolues via le chemin Static, donc géré via un matcher dédié à
  la place) : `ChooseOptionEffectNode` (options=tags comme strings abstraites) +
  `ModifierEffectNode` (layer='trait', rule 477.1.a liste Tags parmi les traits) ; (2)
  nouvelle méthode `SequenceEffectParser::tryParseScorePointIfCollectiveTagsPresent` — "have
  all of the following tags AMONG THEM" = check COLLECTIF (chaque tag doit apparaître sur
  AU MOINS UNE unité, pas forcément toutes sur la même), décomposé en un AND de 4
  `ExistenceConditionNode` (un par tag) — AUCUN nouveau nœud pour cette partie. Zéro
  régression.
- **933/952 (98.0%)** — `unl-181-219` (Virtuoso) résolue + 2 cartes bonus
  (`unl-226-219`/`unl-226-star-219`, texte identique) + 8 cartes silencieusement
  améliorées (`ogn-091-298`, `ogn-103-298`, `unl-005-219`, `unl-109-219`, `unl-149-219`/
  `unl-149a-219`, `unl-183-219`, `unl-205-219`, `unl-227-219`/`unl-227-star-219`), **schéma
  2.119 → 2.120** (`NamedConditionId.is_banished_with_me`). Carte demandée explicitement en
  entier après question posée (AskUserQuestion) — 3 sous-problèmes empilés :
  1. **Bug SILENCIEUX corpus-wide corrigé (17 cartes, 0 diagnostic partout)** : "When you
     play A SPELL/UNIT/GEAR/RUNE, ..." — le TYPE de l'objet joué n'était jamais capturé
     nulle part (`TriggerClauseParser` le laisse dans `_unparsedContext`, jamais converti
     en filtre), et un "it" référençant cet objet plus tard restait un `target_binding`
     dangling à vie — gap explicitement flaggé par le COMMENTAIRE PRÉEXISTANT du code lui
     même (`AstAssembler::buildTriggeredAbility`, citant "ogn-112-298... 'it' means the
     just-played spell... deliberately declined to guess"). Fix : `MatchesFilterConditionNode`
     (déjà dans le schéma, conçu mais jamais câblé — son propre `$comment` décrit VERBATIM
     ce cas) construit dans `TriggerNode.filters`, et nouvelle méthode
     `SequenceEffectParser::fillDanglingReferencesWithEventParam()` (sibling de
     `fillDanglingTargetBindings`) qui résout tout `target_binding` dangling restant vers
     `ReferenceNode(role='event_param', eventParam='card')` plutôt qu'un binding — l'objet
     est inhérent à l'ÉVÉNEMENT du trigger, pas un Choose. Scopé strictement à
     `card_played` (seul verbe évidencé avec ce trailer "a TYPE" dans le corpus) pour ne
     pas toucher d'autres conventions `_unparsedContext` déjà établies pour d'autres verbes.
  2. Nouveau `NamedConditionId is_banished_with_me` (rule 395/397, Linked Abilities —
     "any units banished by effects OTHER THAN component Linked Abilities in the same set
     cannot be played/referenced", exemple canonique Zero Drive dans le rulebook lui-même,
     verbatim "banished with X") : concept d'ATTRIBUTION (un objet affecté par UNE
     habileté liée spécifique, pas par le banish de n'importe quelle autre carte) — utilisé
     comme `SelectorFilterNode.namedConditions`, même pattern qu'`is_attached_to_me`. Partagé
     par 5 cartes (`unl-148-219`, `sfd-090-221` restent NON traitées — hors scope de cette
     session, `unl-181`/`unl-226`/`unl-226-star` traitées).
  3. Nouvelle méthode `SequenceEffectParser::tryParseIfBanishedWithMeThenClear` (skeleton
     matcher complet condition+effet en UN bloc, car "each" dans le then-branch n'a aucun
     mécanisme de binding vers le filtre de la condition — juste une reformulation du MÊME
     filtre) : `existence(exactly 4, filter={cardTypeIds, namedConditions:[is_banished_with_me]},
     zone=banishment/controller)` puis `sequence[place_in_zone(each→trash), channel(4),
     draw(1)]`.
  Diff corpus vérifié via `normalize_and_diff.py` : uniquement des filtres ADDITIFS (aucune
  perte d'info), zéro régression, tests au vert.
- **934/952 (98.1%)** — `unl-186-219` (Death from Below) résolue + 1 carte bonus
  (`unl-025-219`, silencieusement fausse, 0 diagnostic), **schéma 2.120 → 2.121**
  (`ActionEffectNode.alternateCost`). "Kill a unit at a battlefield. Then, if it had 3
  Might or less, you may play this from your trash for [Rainbow]." — DEUX pièces :
  (1) nouvelle branche additive dans `InEffectConditionParser` pour "if it had/has N
  [Might] or less/more" → `ComparisonConditionNode` + `StatRefValueNode`, "it" reste un
  `target_binding` dangling rempli ensuite par le pass antécédent standard de
  `SequenceEffectParser` (aucun mécanisme nouveau nécessaire, juste jamais câblé pour ce
  patron précis) ; (2) rule **356.1.a** ("play a card 'for [Cost]', replace the card's
  Base Costs with [Cost]") — nouveau champ `alternateCost` (ResourceCostNode single-ou-array)
  sur `ActionEffectNode`, TROISIÈME sibling de `ignoresCost`(waiver total)/`costReduction`
  (réduction partielle dynamique) : un REMPLACEMENT total du coût. Câblé dans
  `ActionEffectParser`'s bloc existant play/return/move (trailer "for SYMBOL+"), avec
  petite méthode `symbolToResourceCost` dupliquée localement (même pattern que
  `PHASE_WORDS` ailleurs) plutôt que d'injecter une dépendance supplémentaire pour un seul
  usage. **Piège rencontré et corrigé EN COURS DE SESSION** : la première version mettait
  `'alternateCost' => null` inconditionnellement dans `$firstAction` (le tableau de base
  partagé par QUASIMENT TOUTE construction d'action dans cette classe très réutilisée) —
  provoquait un diff de 541 fichiers (une nouvelle clé `null` apparaissant partout, pas une
  régression sémantique mais un bruit énorme et contraire à la convention "clé omise sauf
  si réellement utilisée" déjà établie cette session pour `linkedTo`/`useRestriction`).
  Corrigé en ajoutant la clé conditionnellement (`if (isset($alternateCost))`) après coup.
  Bonus : `unl-025-219` ("You may play me from your trash for [E]3[Fury].") partageait le
  MÊME bug de coût alternatif perdu silencieusement (0 diagnostic), corrigée par le même
  fix sans travail supplémentaire. Diff corpus final (après correction du piège) : 21
  fichiers touchés, tous attribuables soit à ce fix soit à la réapparition de fixes de
  session déjà validés (artefact `git stash` documenté en §9) — zéro régression réelle.
- **935/952 (98.2%)** — `unl-188-219` (Hextech Gauntlets) résolue, **schéma 2.121 → 2.122**
  (`CostModifierNode.reductionPerMatch` élargi pour accepter un `StatRefValueNode` en plus
  de `ResourceCostNode`/array). "[Equip] [E3][Rainbow]. This ability's Energy cost is
  reduced by the Might of the unit you choose." — DEUX pièces dans
  `KeywordAbilityResolver::buildEquip` : (1) le trailer (symboles de coût + phrase de
  réduction) était donné TOUT ENTIER à `CostClauseParser`, provoquant "non-symbol token
  interrupting a symbol cost run" — désormais coupé au premier point avant le parse du
  coût ; (2) `ActivatedAbilityNode.costModifiers` (conçu, jamais construit nulle part —
  même famille que `linkedCostBinding`/`AppliedCostNode` avant leurs sessions respectives)
  enfin câblé via `appliesTo='ability_activation_cost'` (également jamais construit) : la
  réduction est DYNAMIQUE (le Might d'une unité choisie, pas un montant fixe), donc
  `reductionPerMatch` élargi plutôt qu'un nouveau champ — même pattern que
  `ActionEffectNode.costReduction` (Rumble, Hotheaded) qui établissait déjà cette
  correspondance StatRefValueNode="reduced by <stat>". "the unit you choose" = la cible
  d'attach elle-même (rule 818.1.c.2) — `bindingId` partagé entre le coût et l'effet,
  assigné SEULEMENT quand la réduction dynamique est présente (pas sur les ~43 autres
  cartes Equip du corpus, pour éviter un diff cosmétique inutile). **Piège rencontré** :
  premier essai avec `'choose'` au lieu de `'chosen'` dans le match exact (le mot "choose"
  se canonicalise en `'chosen'`, comme `isChoose()` ailleurs) — 0 diagnostic mais
  `costModifiers` restait vide silencieusement ; détecté en inspectant le JSON généré, pas
  le compteur de diagnostics (même discipline que d'habitude). Diff corpus vérifié via
  `normalize_and_diff.py` : uniquement cette carte touchée, zéro régression.
- **938/952 (98.5%)** — `unl-189-219` (Bashful Bloom) résolue + 2 cartes bonus
  (`unl-230-219`/`unl-230-star-219`, texte identique), AUCUN bump de schéma. "[E4],
  [Exhaust]: Play a ready 3 Might Sprite unit token with [Temporary]. This ability costs
  [E]1 less for each friendly unit with [Temporary]." — même famille que Hextech Gauntlets
  (session précédente) mais réduction COMPTÉE plutôt que dynamique-par-stat : nouvelle
  méthode `AstAssembler::extractCostModifiers` (même pattern "extraire une phrase de fin
  vers un champ dédié" que `extractUseRestriction`), réutilise directement
  `DynamicCostReductionParser::parse()` (sa grammaire "I/This cost(s) X less... for each..."
  déjà complète, y compris le `countedBy`) avec le sujet "This ability" strippé au lieu de
  "I"/"This", et `appliesTo` réécrit en `'ability_activation_cost'` après coup (le
  troisième site de construction de ce champ, après Hextech Gauntlets). Nouvelle
  dépendance `DynamicCostReductionParser` injectée dans `AstAssembler` (constructeur +
  `AstAssemblerFactory`). Diff corpus vérifié cette fois avec un stash COMPLET de `src/`
  (git stash partiel devenu peu fiable — plusieurs constructeurs de cette session
  dépendent les uns des autres, un stash partiel produit un pipeline qui ne compile plus
  plutôt qu'un faux diff silencieux, détecté via `[ERROR] Failed to build the parser
  pipeline` dans le log) : 920→938 sur toute la session cumulée (au lieu du commit HEAD),
  zéro changement inattendu sur les 44 fichiers touchés.
- **939/952 (98.6%)** — `unl-190-219` (Lilting Lullaby) résolue, **schéma 2.122 → 2.123**
  (`PermissionId.play_spells`). "[Reaction]. Counter a spell. Its controller can't play
  spells this turn." — en fait DÉJÀ presque entièrement câblé : le mécanisme générique
  "SUBJECT can't VERB... this turn" existait déjà dans
  `SequenceEffectParser::parseWithPossiblePronounSubject` (réutilise `PermissionModifierParser`
  avec un sujet-pronom enveloppé en TargetNode, `EffectSubjectParser` reconnaît déjà "its
  controller" → `controller_of_binding` dangling, rempli par le pass antécédent standard).
  Le SEUL manque réel : `play_spells` absent de la table `PermissionModifierParser::PHRASES`
  (seul `play_cards`, générique tout-type, existait — trop large pour cette carte qui ne
  restreint QUE les sorts). Ajout d'une simple entrée de table, aucune nouvelle
  architecture. Diff corpus : uniquement cette carte touchée, zéro régression.
- **940/952 (98.7%)** — `unl-194-219` (Shadow) résolue, AUCUN bump de schéma. "If you play
  me to a battlefield, I enter ready. / [Action][>] [E1][Rainbow], [Exhaust]: [Stun] an
  enemy unit attacking here." — DEUX pièces, toutes deux réutilisant des
  `NamedConditionId` déjà existants (aucun nouveau nœud) :
  1. La condition du Replacement "you play me to a battlefield" (restreint le override
     d'état d'entrée à la destination "battlefield" plutôt que "base", rule 355.2) →
     nouvelle branche additive dans `InEffectConditionParser` réutilisant
     `is_at_battlefield` (déjà existant, "checks whether THIS object itself is at a
     battlefield") — la destination est déjà déterminée au moment où ce Replacement est
     évalué.
  2. **Bug SILENCIEUX corrigé au passage** (0 diagnostic) : "an enemy unit ATTACKING here"
     perdait entièrement "attacking"/"here" dans `_unparsedContext`. Nouvelle gestion dans
     `TargetPhraseParser` d'un adjectif POST-nom "attacking"/"defending" sur un FILTRE de
     cible (distinct du branchement EXISTANT d'`InEffectConditionParser` pour "if it's
     attacking" sur une référence déjà liée — même `NamedConditionId` `is_attacker`/
     `is_defender`, position grammaticale différente) → `namedConditions`. "here"
     immédiatement après un tel adjectif est désormais converti en `is_at_my_battlefield`
     (au lieu du skip générique habituel) — cas narrow, ne touche PAS le skip générique
     "here" ailleurs (simplification délibérée affectant beaucoup d'autres cartes, hors
     scope). Diff corpus vérifié (`TargetPhraseParser` est une classe très partagée) :
     uniquement cette carte touchée, zéro régression.
- **941/952 (98.8%)** — `unl-196-219` (Daisy!) résolue en entier (3 sous-problèmes,
  construits sur demande explicite après question posée), **schéma 2.123 → 2.124**
  (`TagCoverageCountValueNode`, nouveau membre de `ValueNode` + `CostModifierNode
  .countedBy` élargi). "I enter ready. / Reduce my cost by [E]1 for each of the following
  tags among your units — Bird, Cat, Dog, and Poro. / When I attack while your units have
  all 4 tags, [Stun] an enemy unit here."
  1. "Reduce my cost by..." — forme IMPÉRATIVE sans sujet "I"/"This" (jamais reconnue par
     `DynamicCostReductionParser`, qui exige un sujet explicite) — nouveau skeleton exact
     dans `StaticAbilityParser::parse()`, checké tôt comme les autres formes verbe-en-tête
     déjà présentes (Victory Score, Bonus Damage).
  2. `TagCoverageCountValueNode` (nouveau nœud) : "for each of the following tags among Y"
     compte COMBIEN de tags DISTINCTS d'une liste sont couverts par AU MOINS UNE unité
     parmi Y (0 à N), un concept d'agrégation différent de `CountValueNode` (compte des
     OBJETS correspondant à UN filtre) — le pendant "comptage" du check collectif booléen
     déjà construit pour Ivern (unl-177-219, "have all of the following tags among them").
  3. **Bug SILENCIEUX corrigé** (0 diagnostic) : la condition de la 3e habileté "while
     your units have all 4 tags" était perdue enTIèrement (`condition: null`) — "all 4
     tags" ne les nomme pas, mais fait référence SANS AMBIGUÏTÉ aux 4 mêmes tags nommés
     explicitement au paragraphe précédent DE LA MÊME CARTE (Bird/Cat/Dog/Poro) —
     nouvelle branche dans `InEffectConditionParser` réutilisant tel quel le mécanisme
     AND-of-existence d'Ivern (aucun nouveau nœud pour cette partie), tags codés en dur
     car lus directement dans le texte imprimé de cette carte (pas une invention).
  Diff corpus vérifié : uniquement cette carte touchée, zéro régression.
- **942/952 (98.9%)** — `unl-198-219` (Moonfall) résolue + ~9 cartes améliorées
  silencieusement, AUCUN bump de schéma. "Choose a battlefield where you have units. You
  may move up to one enemy unit to that battlefield. Then give enemy units there -2 Might
  this turn." — DEUX bugs corpus-wide corrigés, tous deux via le pattern "dangling
  target_binding rempli par le pass antécédent standard" déjà établi :
  1. **"to THAT battlefield" perdait sa cible (`location`) en silence** — `matchZoneTrailer`
     (`ActionEffectParser`) gérait déjà `determiner==='this'` (self) mais PAS `'that'` :
     tombait sur `location: null`. Touchait au moins `unl-112-219`, `unl-055-219`/
     `unl-055a-219` en plus de Moonfall — ces 3 dernières référencent la destination d'un
     trigger de MOVE plutôt qu'un Choose explicite (mécanisme d'antécédent différent, pas
     encore câblé) donc restent avec un binding dangling non rempli après ce fix — pas une
     régression (au pire égal à l'état précédent, souvent mieux : le JSON signale
     maintenant explicitement "ceci a besoin d'un binding" au lieu de perdre l'info
     silencieusement).
  2. **"units THERE" (dans un filtre de cible) n'était géré nulle part** — seul "here"
     (skip générique, position self) existait dans `TargetPhraseParser` ; "there" (un
     battlefield déjà établi PLUS TÔT dans la même habileté) faisait complètement échouer
     le parseur de grant en aval. Nouvelle branche ajoutant `TargetNode.zone`
     (zoneId='battlefield', location=target_binding dangling) — même convention
     qu'Isolate/Kha'Zix pour "at that battlefield"/"here". Diff corpus (`TargetPhraseParser`
     très partagée) : ~9 cartes bonus touchées, TOUTES des améliorations additives
     (`_unparsedContext: ["there"]` → zone réel, ou `zone: null` → zone réel), zéro
     régression, compteur diagnostics inchangé sauf Moonfall (+1 fully-resolved).
- **943/952 (99.1%)** — `unl-204-219` (Keeper's Verdict) résolue + `sfd-169-221` bonus,
  **schéma 2.124 → 2.125** (`ZoneRefNode.position` nouvelle valeur `'top_or_bottom'`).
  "Banish target unit. Its owner places it on the top or bottom of their Main Deck." —
  1. Verbe "places" absent du Lexicon (reste le mot brut) — nouvelle entrée dédiée
     `EffectVerbMap` (`'places' => 'place_in_zone'`), séparée de `'put'` plutôt qu'une règle
     de stemming (cette map est un lookup plat sans normalisation).
  2. Nouveau bloc dans `ActionEffectParser` pour la destination "on the top or bottom of
     ZONE" (`ZoneRefNode.position = 'top_or_bottom'`, schéma 2.125) — distinct de `'top'`
     seul (2.95, Predict) : ici un VRAI CHOIX fait par le joueur au moment du placement,
     pas un espace réservé spéculatif comme `'bottom'` l'était.
  3. **Bug corrigé avant merge** (pas un régression déjà publiée, trouvé en cours de
     construction) : la 1ère implémentation créait un `bindingId` neuf et surnuméraire
     (`place_target_1`) pour le "owner" de la destination au lieu de réutiliser le
     `target_binding` ENCORE dangling (`targetBindingId: null`) du pronom "it" ciblé plus
     tôt par le Banish — corrigé en détectant `reference.role === 'target_binding'` et en
     construisant la référence "owner" avec CE MÊME binding (toujours null à ce stade), pour
     que le pass antécédent standard (`fillDanglingTargetBindings`) les résolve ENSEMBLE au
     final `binding_1` unifié — vérifié : `target.reference.targetBindingId`,
     `source.targetBindingId` et `toZone.owner.targetBindingId` affichent bien tous
     `binding_1` dans le JSON généré.
  Diff corpus vérifié (stash complet `src/`, 27 fichiers changés) : uniquement
  `unl-204-219` et `sfd-169-221` nouvellement résolues, les 25 autres sont des artefacts de
  stash déjà connus (retour de fixes de sessions précédentes), zéro régression réelle.
- **944/952 puis 945/952 (99.3%)** — `unl-205-219` (Abandoned Hall) puis `unl-215-219`
  (Star Spring) résolues, AUCUN bump de schéma (tout réutilise des champs déjà existants :
  `SelectorFilterNode.controllerRef` schéma 2.115, `ReferenceNode.role='any_player'`
  préexistant). Les deux partagent le même gap racine : un trigger sur sujet FIXE
  ("a player"/rôle `any_player`, `TriggerSubjectParser::ROLE_PATTERNS`) suivi d'un pronom
  "they"/"they control" dans l'effet, jamais résolu nulle part — `AstAssembler
  ::buildTriggeredAbility` ne comblait le dangling `target_binding` QUE quand le sujet du
  trigger était un TargetNode filtré avec bindingId (cas Stealthy Pursuer), jamais pour un
  rôle fixe sans binding.
  1. **`unl-205-219`** : "When a player plays a spell, they may give a unit THEY CONTROL
     here +1 Might this turn." — `TargetPhraseParser` ne reconnaissait que "you control"/
     "opponent controls" (enum friendly/enemy), jamais "they control" (le joueur
     DYNAMIQUEMENT identifié par le trigger, pas forcément le contrôleur de l'habileté) —
     nouvelle branche produisant `SelectorFilterNode.controllerRef` (dangling
     `target_binding`, champ ajouté CONDITIONNELLEMENT au filtre partagé, jamais en
     unconditionnel — cf. l'incident `alternateCost` à 541 fichiers). Comblé par une
     nouvelle méthode `SequenceEffectParser::fillDanglingControllerRefsWithFixedRole()`,
     scopée EXPRÈS au seul champ `controllerRef` (pas une marche générique comme
     `fillDanglingTargetBindings`/`fillDanglingReferencesWithEventParam`) : un
     `target_binding` dangling peut AUSSI légitimement désigner "la carte jouée" (comblé
     par le pass `card`-eventParam voisin, pour la MÊME habileté déclenchée par
     `card_played`) — sans ce scoping étroit, testé et confirmé bogué en cours de route (le
     pass `card` généraliste volait le nœud et résolvait "they control" vers la carte
     jouée au lieu du joueur), `unl-218-219` (hors scope, "they may pay...to [Buff] IT")
     illustre déjà ce même piège NON résolu ailleurs dans le corpus — documenté comme trou
     connu ci-dessous plutôt que traité maintenant.
  2. **`unl-215-219`** : "The first time a player plays a non-token unit here each turn,
     they may move another unit they control here to its base." — `FirstTimeTriggerParser`
     est un point d'entrée de grammaire SÉPARÉ (pas de passage par
     `buildTriggeredAbility`), donc nécessite sa PROPRE copie du même comblement — mais ici
     SANS concurrence avec un pass `card`-eventParam (cette classe n'en a pas), donc la
     variante NON scopée `fillDanglingReferencesWithFixedRole()` (marche générique,
     sœur de `fillDanglingReferencesWithEventParam`) est sûre et suffisante. Trois
     sous-problèmes supplémentaires sur cette seule carte :
     a. `TriggerVerbMap::match()` ne consomme que le verbe nu ("plays"), jamais son objet
        ("a non-token unit here") — nouveau bloc dédié (skeleton à la main, PAS une
        dépendance `TargetPhraseParser` injectée pour une seule carte) reconnaissant
        déterminant + "non-token" (réutilise le vocabulaire déjà établi de
        `TargetPhraseParser` pour la négation `lacksNamedConditions=['is_token']`) + mot de
        type d'objet + "here" (`namedConditions=['is_at_my_battlefield']`, même lecture que
        Lee Sin/Kog'Maw pour "ceci partage le MÊME battlefield que la source de
        l'habileté") — produit un second filtre `matches_filter` sur `event_param='card'`,
        AJOUTÉ à côté du filtre `ordinal_occurrence` existant (`TriggerNode.filters` est
        déjà une LISTE).
     b. **Bug PRÉEXISTANT découvert et corrigé, corpus-wide** (8 cartes bonus touchées,
        AUCUNE régression) : `ActionEffectParser::matchZoneTrailer()`'s propre règle
        "'base' non qualifié = base du contrôleur de l'habileté" (rule 355.2.a, pensée pour
        Play uniquement) se déclenchait AUSSI pour Move quand le déterminant était
        "its"/"their" — car le code appelant CONSOMMAIT déjà ce déterminant avant d'appeler
        `matchZoneTrailer`, qui voyait donc "to its base" comme un "to base" nu et
        appliquait sa propre valeur par défaut AVANT que le code appelant ait la chance de
        construire la référence `controller_of_binding` correcte (qui exigeait
        `toZone.owner === null`, déjà faux à ce stade). Résultat : TOUTE carte "move X to
        its/their base" où X n'est pas nécessairement le contrôleur de l'habileté (unités
        ennemies, unités du joueur du trigger...) donnait silencieusement le MAUVAIS
        contrôleur de base (celui de l'habileté au lieu de celui de l'unité déplacée),
        zéro diagnostic. Corrigé en faisant gagner `$ownerDeterminer` INCONDITIONNELLEMENT
        sur ce que `matchZoneTrailer` avait déjà décidé, plutôt que seulement quand son
        propre `owner` était encore null. Cartes corrigées : `ogn-191-298`, `unl-137-219`,
        `unl-236-219`/`unl-236-star-219`, `unl-201-219`, `ogn-168-298`, `sfd-043-221`,
        `unl-124-219`, `unl-207-219` (vérifiées une à une : texte imprimé + JSON généré,
        toutes passent de `role: 'controller'` erroné à `role: 'controller_of_binding'`
        correct).
     c. `source` de l'action `move` (le "they" sujet de la phrase) comblé par le
        `fillDanglingReferencesWithFixedRole()` non-scopé du point (a) ci-dessus.
  Trou connu laissé ouvert (hors scope, non dans `report-unresolved` — "résout" déjà avec 0
  diagnostic, silencieusement faux comme Virtuoso/Moonfall l'étaient avant leurs fixes) :
  **`unl-218-219`** ("When a player plays a unit here, they may pay [E]1 to [Buff] it.") —
  AstAssembler's own eventParamFilter mechanism only fires when the unparsed context is
  EXACTLY "a SPELL/UNIT/GEAR/RUNE" with nothing after (`!isset($unparsedCanon[2])`), donc
  "a unit HERE" (3 mots) ne construit AUCUN filtre — "a unit" ET "here" disparaissent
  silencieusement ; ce même trigger a aussi DEUX pronoms dangling ("they"=joueur,
  "it"=carte jouée) qui ne peuvent PAS être résolus par une marche non-scopée unique (la
  même ambiguïté structurelle qui a motivé le scoping de
  `fillDanglingControllerRefsWithFixedRole` au point 1 ci-dessus) — nécessiterait
  d'étendre `buildTriggeredAbility`'s eventParamFilter à un objet+"here" comme fait pour
  `FirstTimeTriggerParser` au point 2a, PUIS un ordre de comblement qui distingue
  correctement "they" (joueur) de "it" (carte) structurellement, pas juste par position.
  Diff corpus vérifié (`php bin/phpunit`, diagnostics avant/après, inspection JSON
  carte-par-carte des 8 cartes `move...to base` touchées) : zéro régression.
- **946/952 (99.4%)** — `unl-206-219` (Altar of Blood) résolue, **schéma 2.125 → 2.126**
  (`CostGatedEffectNode.payer`, optionnel). "If a unit here would die during combat, its
  controller may pay [Rainbow][Rainbow][Rainbow] to heal it, exhaust it, and recall it
  instead." — même famille `would_instead` que Soraka, Wanderer (schéma 2.83,
  `tryParseWouldDieConditionalInsteadHealExhaustRecall`), nouveau skeleton exact sœur
  (`tryParseWouldDieDuringCombatCostGatedHealExhaustRecall`) avec 2 différences :
  1. Pas de condition imbriquée ("if it has less Might than me" chez Soraka) —
     `condition: null`. "during combat" (qualifie QUELS morts sont surveillées — 'event' est
     un enum fermé à 2 valeurs sans sous-qualificatif) matché littéralement mais non
     représenté, même simplification déjà acceptée pour "here" dans le skeleton de Soraka.
  2. Le remplacement est COST-GATED ("its controller MAY PAY... to...") au lieu
     d'inconditionnel — `WouldInsteadEffectNode.replacement` est déjà `EffectNode`-typé, un
     wrapper `cost_gated` y tient sans changement de schéma. Coût = 3× symboles Rainbow →
     tokenise en `rune_any` (PAS `:rb_rune_rainbow:` littéral — vérifié via debug direct
     dans le parseur, pas deviné) → array de 3 `ResourceCostNode` (`resource:'power',
     domain:null`), même motif que sfd-214-221 (4 rainbow) déjà dans le corpus.
     **Vrai gap découvert** : `CostGatedEffectNode` n'avait AUCUN champ pour "qui paie" —
     toujours implicitement le contrôleur de l'habileté partout ailleurs dans le corpus,
     mais ici c'est "SON contrôleur" (celui de l'unité mourante, pas forcément celui de la
     battlefield) — nouveau champ optionnel `payer` (`ReferenceNode`), null partout
     ailleurs (comportement implicite inchangé), ici `role='controller_of_binding'` pointant
     sur `subject.bindingId`.
  Diff corpus vérifié : uniquement bump de `schemaVersion` sur les 3 cartes Soraka
  (sfd-173-221/sfd-239-221/sfd-239-star-221, sœurs du même mécanisme `would_instead`),
  aucun changement structurel, zéro régression.
- **947/952 (99.5%)** — `unl-210-219` (Forbidding Waste) résolue, AUCUN bump de schéma
  (tout réutilise `controllerRef`/`is_at_my_battlefield`/`existence` déjà établis). "While a
  unit here is defending alone, it has -2 Might. (It's alone if there are no other friendly
  units here.)" — sœur exacte du skeleton déjà existant pour Wuju Bladesman
  (`ogs-019-024`, "While a friendly unit defends alone, it gets +2 Might.") avec 3
  différences :
  1. Pas de restriction de contrôleur sur le sujet ("a unit", pas "a friendly unit") —
     `controller: null` sur le filtre du sujet lié.
  2. "here" sur le sujet lui-même → `namedConditions: ['is_at_my_battlefield']` (lecture déjà
     établie pour les qualificatifs "AT MY BATTLEFIELD", Lee Sin/Kog'Maw).
  3. **Diminution, pas augmentation** ("-2 Might" contre "+2" chez Wuju Bladesman) — le
     signe est un token PUNCT('-') séparé que `$earlyCanon` (filtre TOUTE ponctuation sans
     distinction, contrairement à `ModifierGrantParser::stripPunctuationKeepSigns`) perd —
     détecté en scannant les `$tokens` bruts directement (même motif que
     `ModifierGrantParser`), pas deviné.
  **Bug évité par construction, pas trouvé après coup** : le texte de rappel dit "no other
  FRIENDLY units here" — "friendly" relatif à l'unité qui MEURT, pas au contrôleur de
  l'habileté (contrairement à Wuju Bladesman où le sujet est DÉJÀ fixé à `'friendly'`, donc
  les deux lectures coïncident). Comme le sujet ici est non-restreint ('a unit', n'importe
  quel contrôleur), utiliser l'enum fixe `controller: 'friendly'` aurait été faux pour un
  sujet ennemi — même `controllerRef` (schéma 2.115) que Safety Inspector's "each player
  must kill one of THEIR units" pour la même raison structurelle.
  Diff corpus vérifié : uniquement bump cosmétique de `schemaVersion` sur `ogs-019-024`
  (Wuju Bladesman, skeleton voisin), zéro régression. `php bin/phpunit` : seul l'échec connu.
- **948/952 (99.6%)** — `unl-211-219` (Forgotten Library) résolue, AUCUN bump de schéma.
  "While you control this battlefield, when you play a spell, if you spent [E]4 or more,
  [Predict]." — PAS un problème de condition interne (l'"if you spent..." imbriqué
  fonctionnait déjà, cité dans le commentaire même d'`InEffectConditionParser` comme
  partagé avec Revna the Lorekeeper/Virtuoso) mais un problème de CLASSIFICATION DE FORME :
  `AbilityShapeClassifier` ne routait "While X," vers Triggered QUE si suivi immédiatement
  d'un "when" APRÈS un marqueur FIXE "Once each turn," — un "While <condition libre>,
  when..." tombait par défaut sur Static, où `StaticAbilityParser` essayait (et échouait)
  de lire "when you play a spell, if you spent..., Predict." comme sujet+grant.
  1. `AbilityShapeClassifier` : nouvelle branche générique (pas un mot littéral comme "Once
     each turn," — le contenu de la condition "While" varie) : si le premier token est
     "while" ET le token juste après sa propre virgule est "when", route vers Triggered.
  2. `AstAssembler::buildTriggeredAbility` : nouveau strip symétrique de la clause "While
     X," en tête (avant le "when...") — PAS le même mécanisme que le "while" DÉJÀ géré à
     l'intérieur d'une clause trigger ("when a unit dies WHILE I'm at a battlefield", une
     condition imbriquée AVANT la première virgule DU trigger) : ici la clause "While" est
     SÉPARÉE, sa propre virgule PRÉCÈDE tout le "when...". Condition parsée et stockée
     comme `TriggeredAbilityNode.condition`, ANDée avec la condition interne si les deux
     coexistaient un jour (non évidencé ensemble dans le corpus, mais pas silencieusement
     écrasée par prudence).
  3. Vérifié que "you control this battlefield" produit EXACTEMENT la même représentation
     `existence`/`self` déjà utilisée pour 3 autres cartes corpus avec ce même idiome
     (`sfd-208-221`, `sfd-211-221`, `sfd-213-221`, déjà "résolues" avant cette session) —
     simplification préexistante documentée (le hint de contrôleur 'friendly' est
     silencieusement perdu quand la cible résolue est un pronom/self à filtre vide), PAS
     une régression ni un nouveau bug introduit ici, juste la cohérence avec l'existant.
  Diff corpus vérifié : uniquement bump de `schemaVersion` (+ décalage cosmétique de
  compteur `binding_N` global) sur les 3 cartes sœurs "While you control this
  battlefield", structure de condition identique avant/après, zéro régression.
  `php bin/phpunit` : seul l'échec connu.
- **949/952 (99.7%)** — `unl-214-219` (Ripper's Bay) résolue, **schéma 2.126 → 2.127**
  (`EventId.returned`). "When a unit here is returned to a player's hand, that player may
  pay [E]1 to channel 1 rune exhausted." — voix PASSIVE ("is returned"), un gap DOCUMENTÉ
  depuis la création de `TriggerClauseParser` (son propre docblock cite "When a unit here
  is returned to a player's hand..." verbatim comme exemple de voix passive non gérée).
  1. **La mécanique de parsing existait DÉJÀ** : `tryParsePassiveMultiVerb()` gère déjà le
     motif générique "SUBJECT is/are VERB" (y compris son propre commentaire citant Ripper's
     Bay NOMMÉMENT pour la branche "contexte de fin avant la vraie virgule" — "to a player's
     hand" avant la virgule réelle). Seul manquait : `'return'` absent de
     `TriggerVerbMap::SINGLE_VERBS` (diagnostic `unknown_verb`).
  2. **Nouveau `EventId` requis** : `EventDictionary.json` a bien une entrée `return`
     (alias `returned`) mais jamais câblée à un `EventId` de `TriggerNode` — aucune carte
     du corpus ne déclenchait encore sur cet événement (seul l'usage CÔTÉ EFFET existait,
     `EffectVerbMap`). Ajout `'returned'` (forme passée, même convention que
     `recalled`/`recall`) — distinct de `recalled` (rule 449-453, toujours vers Base) et de
     `move_completed` : `'return'` va toujours vers la MAIN, jamais la Base (même
     distinction déjà notée par `EffectVerbMap` côté effet).
  3. "that player" (l'effet) résolvait DÉJÀ correctement vers
     `{role:'event_param', eventParam:'player'}` via `EffectSubjectParser` — SANS
     modification supplémentaire (le commentaire de cette classe citait déjà ce card comme
     motivation historique, sous un nom de carte différent — vraisemblablement une
     renumérotation antérieure au corpus actuel).
  **Gap distinct laissé ouvert** (préexistant, PAS introduit ici, affecte 30+ cartes
  corpus) : "channel N rune EXHAUSTED" — le mot "exhausted" tombe dans
  `_unparsedContext` plutôt que `ActionEffectNode.enterExhausted` sur TOUTE carte
  "channel...exhausted" du corpus (vérifié sur `ogn-137-298`, déjà ainsi avant cette
  session) — simplification établie et acceptée, hors scope de ce fix.
  Diff corpus vérifié : 949/952 (+1 exact), aucun nouveau diagnostic ailleurs. Le `git
  diff` complet montre ~950 fichiers touchés mais c'est l'artefact cumulé habituel de
  cette session entière (bump `schemaVersion` partout + rattrapage de fixes antérieurs
  jamais re-régénérés en full-corpus, ex. `unl-230-219` : cost_modifier de
  `extractCostModifiers` déjà construit plus tôt cette session, jamais persisté avant
  cette régénération complète) — pas des régressions de CE tour. `php bin/phpunit` :
  seul l'échec connu.
- `CardAst.schema.json` en version **2.127**. Historique des bumps (tous avec grounding
  précis dans le rulebook, voir §7 pour le détail ; **2.50→2.57 : sessions non
  journalisées ici, voir les messages de commit de la période**) :

  | Version | Ajout |
  |---|---|
  | 2.37 | `ignoresCost` / `fromZone` / `toZone` sur `ActionEffectNode` |
  | 2.38 | `take_additional_turn` dans `EffectId` |
  | 2.39 | `grant_ability_pool` + nœud `AbilityPoolNode` |
  | 2.40 | `spend_buff` dans `EffectId` |
  | 2.41 | `OrdinalOccurrenceConditionNode` dans `ConditionNode` |
  | 2.42 | `quantifier` (`'first'\|'each'`) sur `DelayedEffectNode` |
  | 2.43 | nouveau `ShortfallEffectNode` dans `EffectNode` |
  | 2.44 | `EventOccurredConditionNode` dans `ConditionNode` |
  | 2.45 | `WaiveOwnCostEffectNode` + champ optionnel `additionalCost` sur `SpellEffectAbilityNode` |
  | 2.46 | `is_at_my_battlefield` dans `NamedConditionId` |
  | 2.47 | `CostGatedEffectNode.cost` élargi en single-ou-array |
  | 2.48 | `CreateTokenEffectNode.destination` élargi en nullable (voir §7) |
  | 2.49 | `self_before_move` dans `ReferenceNode.role` (voir §7, Tideturner) |
  | 2.50–2.57 | (sessions non journalisées ici — voir git log : ogn-157/164 ChoiceEffectNode, ogn-200 domain-branch, ogn-221 DelayedEffectNode.eventId, ogn-227 combat_tied...) |
  | 2.58 | `TriggerAmplifierNode` (Karthus/Red Brambleback, commit 21a19e2) |
  | 2.59 | `UseRestrictionNode` + champ optionnel `ActivatedAbilityNode.useRestriction` (rules 377.2.b/429.3, "Use only to play spells" — Daughter of the Void ×3, Lux ogs-014) |
  | 2.60 | `hide_ignoring_costs` dans PermissionId (rule 811.1.b, Guerilla Warfare ogn-264) |
  | 2.61 | `ChosenAmountValueNode` ("Pay any amount of X … that much" — Bullet Time ogn-268 + 2 sœurs sfd ; hypothèse text-grounded documentée, pas de règle numérotée) |
  | 2.62 | `VictoryScoreModifierNode` (rule 478.3, Aspirant's Climb ogn-276) |
  | 2.63 | `this_game` dans `OrdinalOccurrenceConditionNode.scope` (Obelisk of Power ogn-284, The Arena's Greatest ogn-290) |
  | 2.64 | `ActivateTriggersEffectNode` (rule 383.4.c, Reckoner's Arena ogn-286) |
  | 2.65 | `at_least` dans `TargetNode.determiner` (forme "N+" — Grand Plaza ogn-293, ogs-004, ogs-023) + EffectId `win_game` (rule 323.1, EffectDictionary v1.8) |
  | 2.66 | `BonusDamageModifierNode` (rules 712-715 + 417.1.e.1, Annie ogs-001 / Void Gate ogn-296) |
  | 2.67 | `reveal` dans `EventId` (rule 424, Void Hatchling sfd-018-221 — nouveau sous-cas `ReplacementAbilityNode` "would reveal" sans "instead") |
  | 2.68 | `ActionEffectNode.costReduction` (rule 356.4.b, Rumble Hotheaded sfd-026/026a — réduction dynamique via `StatRefValueNode` sur un objet lié, distinct de `CostModifierNode`) |
  | 2.69 | `was_played_from_hand` dans `NamedConditionId` (Rek'Sai, Breacher sfd-029/029a — filtre "played from anywhere OTHER THAN hand") |
  | 2.70 | `UseRestrictionNode.frequency` (`'once_per_turn'`, Azir Ascendant sfd-050/050a — le "sibling gap" que ce nœud flaggait lui-même depuis sa création) |
  | 2.71 | `EventCountValueNode` (Needlessly Large Yordle sfd-055-221 — compte d'ÉVÉNEMENTS, pas d'objets, pour `CostModifierNode.countedBy`) |
  | 2.72 | `ModifierEffectNode.copyScope` (`'text_only'`) + `attached_to` dans `ReferenceNode.role` (Svellsongur sfd-059-221 — copie dynamique du texte d'une unité liée) |
  | 2.73 | `is_attached_to_me` dans `NamedConditionId` + `double_attribute` dans `ModifierEffectNode.operation` + `might_bonus` dans `.attribute` (Gearhead sfd-068-221 — doublement multiplicatif du Might Bonus, rule 137) |
  | 2.74 | `ModifierEffectNode.grantedCost` (Temporal Portal sfd-078/unl-216 — cost-shaped, distinct de `amount` car Repeat/Accelerate déclarent un paramètre "cost", pas "number") |
  | 2.75 | `EachPlayerOptionalActionNode` dans `EffectNode` (Card Sharp sfd-081-221 — action optionnelle "may X" jouée indépendamment par chaque joueur, réutilise `ForEachChoiceEffectNode` pour compter les "did") |
  | 2.76 | `activate_my_abilities` dans `PermissionId` (Renata Glasc sfd-088/088a — restriction "Use only while..." portant sur TOUTES les habilités, pas une seule) |
  | 2.77 | `keywords_only` dans `ModifierEffectNode.copyScope` (Kato the Arm sfd-112-221 — copie des mots-clés actifs de la source, distinct de `grant_ability_pool` qui ne couvre que les habilités à coût Exhaust) |
  | 2.78 | `reductionIsChoice` sur `CostModifierNode` + `targets_me` dans `NamedConditionId` (Irelia sfd-141/141a — "cost X or Y less" = alternative, pas cumul ; "spells that choose me" = rule 355.10 targeting) |
  | 2.79 | `optional_additional_costs_paid` dans `CostModifierNode.appliesTo` (Ezreal sfd-149/149a — réduction universelle des coûts additionnels optionnels, rule 356.2.b) |
  | 2.80 | `ResourceSpentValueNode` (Sivir sfd-143/143a — total cumulatif d'une ressource dépensée ce tour, distinct de `EventCountValueNode` qui compte des événements discrets) |
  | 2.81–2.82 | `is_in_combat` + `CostModifierNode.direction` (Vex, Cheerless sfd-146-221 — première carte du corpus à AUGMENTER un coût plutôt qu'à le réduire ; session non journalisée en détail ici, trouvée déjà appliquée non-committée en début de session suivante) |
  | 2.83 | `WouldInsteadEffectNode.condition` (Soraka, Wanderer sfd-173/239/239-star — "if it has less Might than me" greffé sur le mécanisme `would_instead` existant, qualificatif absent jusqu'ici) |
  | 2.84 | `became_mighty` dans `EventId` (rule 709, Fiora Worthy sfd-180/180a + Grand Duelist sfd-205/251 — "becomes Mighty" est un événement nommé formellement par la règle, distinct du prédicat continu `is_mighty`) |
  | 2.85 | `activate_ability` dans `UseRestrictionNode.purposes[].action` (Fire Below the Mountain sfd-189/244 — "Use only to play gear OR use gear abilities", deux purposes à la fois) |
  | 2.86 | `UseRestrictionNode.condition` (Emperor of the Sands sfd-197/247 — "Use only if you've played an Equipment this turn", réutilise `EventOccurredConditionNode`) |
  | 2.87 | `score` dans `PermissionId` (Forgotten Monument sfd-209-221 — action Scoring nue, rule 462/463, distincte de `score_points` déjà existant) |
  | 2.88 | `until_turn` dans `DurationNode.kind` + champ `ordinal` (même carte — "until their third turn", une vraie expiration temporelle plutôt que `permanent`) |
  | 2.89 | `count` + `sourceCardTypeIds` sur `EventOccurredConditionNode` (Prodigal Explorer sfd-199/248 — "chosen enemy units and/or gear TWICE this turn WITH spells or unit abilities" : compte ≥N au lieu d'"au moins un", + filtre sur la SOURCE de l'événement plutôt que sur l'objet affecté) |
  | 2.90 | `activityCardTypeIds` sur `ResourceSpentValueNode` (Prepared Neophyte unl-004 + Jhin unl-089/089a — "spent [E]4 or more TO PLAY A SPELL this turn", total scopé à une activité plutôt qu'à tout paiement du tour) |
  | 2.91 | `scope: 'triggering_play'` sur `ResourceSpentValueNode` (Revna the Lorekeeper unl-005 + 4 sœurs — "if you spent [E]4 or more" SANS "this turn", scopé au paiement de LA carte qui vient de déclencher le trigger, pas un total cumulatif du tour) |
  | 2.92 | `to` nullable sur `ExcessDamageValueNode` (Yeti Brawler unl-018 + 4 sœurs — "if you assigned 3 or more excess damage" SANS "to <cible>", en fait la forme MAJORITAIRE du corpus, Tryndamere avec "to enemy units" étant l'exception) |
  | 2.93 | `phase` sur `EventOccurredConditionNode` (Shadow Watcher unl-037 — "died DURING YOUR BEGINNING PHASE this turn", vocabulaire fermé à 3 phases réutilisé de `PhaseTriggerParser`) |
  | 2.94 | `main_phase_started` dans `EventId` (Iascylla unl-050 + Blue Sentinel unl-087/087a — "at the start of your next Main Phase", 4e phase jamais évidencée jusqu'ici dans `PhaseTriggerParser::PHASE_EVENT_MAP`) |
  | 2.95 | `position` sur `ZoneRefNode` (`'top'\|'bottom'`) — comble le trou "Predict position" documenté depuis plusieurs sessions (30+ cartes "look/reveal the top N cards of your Main Deck" perdant silencieusement la position), sur confirmation explicite de l'utilisateur |
  | 2.96 | `look_at_facedown_cards` dans `PermissionId` (Scuttle Crab unl-053 — "You can look at their facedown cards this turn", rule 128 Privacy, exception temporaire) |
  | 2.97 | `filtered_object` dans `ReferenceNode.role` — premier câblage réel de `SelectorFilterNode.statComparisons` (existait dans le schéma sans jamais être construit) : "with less/more Might than X" et "with N Might or less/more" (Alpha Wildclaw unl-057 + 11 autres cartes du corpus, dont Windsinger sfd-138 déjà documentée comme trou depuis plusieurs sessions) |
  | 2.98 | `ResourceBonusModifierNode` (Chem-Baroness sfd-201/249 — "your Gold [ADD] an additional [E]1" ; amplifie le MONTANT d'un `add_resource` exécuté par un objet filtré, par ANALOGIE avec `BonusDamageModifierNode` plutôt que sur une règle citée directement — rule 713 scope explicitement Bonus Damage aux actions Deal, flaggé comme hypothèse de confiance moindre) |
  | 2.99 | `matching_keyword_additional_cost` dans `CostModifierNode.appliesTo` + `appliesToKeywordId` (Marai Spire sfd-211 — "friendly [Repeat] costs cost [E]1 less" ; réduit le coût additionnel du mot-clé Repeat/Accelerate lui-même, rule 820/805, pas un coût de jeu — nouvelle dépendance `KeywordIdLookupInterface` injectée dans `StaticAbilityParser`) |
  | 2.100 | `appliesToOrdinal` dans `CostModifierNode` (Ornn's Forge sfd-213 — "the first friendly non-token gear played each turn costs [E]1 less" ; réutilise `OrdinalOccurrenceConditionNode` (ordinal=1, scope='this_turn', eventId='card_played') pour restreindre une réduction à la seule PREMIÈRE correspondance par tour, au lieu de toutes comme `matching_play_cost` seul) |
  | 2.101 | `boundTo` dans `DelayedEffectNode` (+ `filter` élargi en nullable) — Deadly Flourish unl-073-219 : "When it dies this turn, ..." regarde un objet DÉJÀ LIÉ (target_binding) plutôt qu'une catégorie de futurs objets, mutuellement exclusif avec `filter` |
  | 2.102 | `TypeBranchEffectNode` (Hwei, Brooding Painter unl-080-219 — sibling de `DomainBranchEffectNode` (Twisted Fate) keyé par `CardTypeId` au lieu de `DomainId`, pour "do the following based on the discarded card's type: TYPE — EFFECT.") |
  | 2.103 | `CreateTokenEffectNode.bindingId` (Keeper of Masks unl-081-219 — "They become copies of me." référence un token juste créé, jamais possible avant) |
  | 2.104 | `CreateTokenEffectNode.token` élargi en nullable + `copySource` (Zilean, Time Mage unl-086-219 — "play that token and an additional copy of it instead", rule 375 : une copie RUNTIME d'un objet référencé, pas un `TokenSpecNode` imprimé) + `ReplacementAbilityNode.useRestriction` (le même `UseRestrictionNode` qu'`ActivatedAbilityNode`, réutilisé pour "Once each turn, if you would...") |
  | 2.105 | `TriggerSuppressorNode` (LeBlanc, Everywhere at Once unl-090-219 — sibling NÉGATIF de `TriggerAmplifierNode` : suppression totale d'une catégorie plutôt qu'amplification) |
  | 2.106 | `LethalDamageOverrideNode` (Elder Dragon unl-118-219 — renversement de la règle 460.2.c.2 pour une catégorie source/cible, sibling de `TriggerAmplifierNode`/`BonusDamageModifierNode`) |
  | 2.107 | `AdditionalCostAbilityNode` accepté directement dans `StaticAbilityNode.modifier` (Crescent Guardian unl-122-219 — condition ability-level sur un coût additionnel via le slot `condition` existant, jamais possible avant) |
  | 2.108 | `NameTagEffectNode` + `SelectorFilterNode.hasNamedTag` (The List unl-138-219 — mécanique "Name" **non ancrée dans une règle citée**, hypothèse text-grounded confirmée explicitement par l'utilisateur, même niveau de confiance que `is_open`/`combat_tied`) |
  | 2.109 | `optional` (booléen, requis) sur `AdditionalCostAbilityNode` (rule 356 : coût additionnel OPTIONNEL "you may" vs MANDATORY "As an additional cost..." — essentiel pour le générateur de coups légaux : optional=true crée 2 variantes de lancement, optional=false une seule ; Meditation/Heedless/Sacrifice, voir §7) |
  | 2.110 | `useRestriction` (optionnel, non-required) sur `TriggeredAbilityNode` (Pyke, Returned unl-145-219/unl-145a-219 — "Once each turn," sur une habileté déclenchée, rule 383.1 ; réutilise le `UseRestrictionNode` frequency='once_per_turn' déjà porté par Activated/Replacement ; clé OMISE sur les autres triggered, présente seulement quand le préfixe est strippé) |
  | 2.111 | `is_in_showdown` dans `NamedConditionId` (Syndra, Transcendent unl-146-219 — "While I'm in a showdown, ..." ; Showdown = état de jeu formel rules 144.1.c/154/806, sibling exact d'`is_in_combat`) |
  | 2.112 | `TokenSpecNode.name` + `CreateTokenEffectNode.onlyIfAbsent` (Baron Nashor unl-147-219/unl-147a-219/unl-238-219 — "add the Baron Pit battlefield token to the board if it's not there already" ; token de battlefield PRÉDÉFINI NOMMÉ (rule 184) + garde d'unicité ; deux champs optionnels non-required, omis pour tout token anonyme) |
  | 2.113 | `move` dans `PermissionId` (Ashe, Frost Archer unl-150-219/unl-150a-219 — "They can't move it this turn" ; restriction de déplacement d'un OBJET, target=l'objet comme move_to_base, distinct des move_to_base/move_here_from_anywhere spécifiques) |
  | 2.114 | `AppliedCostNode` + `AppliedCostActionNode` (Mageseeker Investigator unl-163-219 — rule 204.4 cite cette carte VERBATIM comme exemple canonique d'Applied Cost : une passive qui taxe une Game Action ("move multiple units to my battlefield") plutôt qu'un coût de play/activation/keyword ; distinct de `CostModifierNode`. payer=all_opponents, cost=[A], perUnitBeyondFirst, action move→battlefield self, simultaneous) |
  | 2.115 | `SelectorFilterNode.controllerRef` (ReferenceNode optionnel) + `ActionExemptionNode` (Safety Inspector unl-164-219 — "each player must kill one of their units" : `for_each` sur each_player + kill dont "their" est scopé au joueur itéré via `controllerRef`=each_player, que l'enum friendly/enemy relatif au contrôleur ne peut exprimer ; "you don't kill a unit this way" : exemption du contrôleur de l'action distribuée sœur, gâtée sur paid_additional_cost) |
  | 2.116 | `TriggeredAbilityNode.linkedTo` (ReferenceNode optionnel, rule 390.5 Delayed Linked Ability) + `AdditionalCostAbilityNode.consequence` élargi en single-ou-array de `CostModifierNode` (Ashe, Focused unl-169-219 + Atakhan unl-170-219 — voir §7/§9 pour le détail complet) |
  | 2.117 | `NamedConditionId` : `is_beginning_phase`/`is_awaken_phase`/`is_draw_phase`/`is_main_phase` (LeBlanc, Fragmented unl-172-219/unl-172a-219 — "If it's your Beginning Phase, ..." condition de phase COURANTE, distincte du trigger PhaseTriggerParser et de la narrowing historique EventOccurredConditionNode.phase) |
  | 2.118 | `OrdinalOccurrenceConditionNode.phase` (même champ/vocabulaire que `EventOccurredConditionNode.phase`, schéma 2.93 — Shard of Undoing unl-174-219, gap documenté depuis la création de `FirstTimeTriggerParser`) |
  | 2.119 | `ModifierEffectNode.operation='grant_tag'` + `grantedTag` (string ou ReferenceNode) + `ReferenceNode.role='chosen_option'` (Ivern, Friend to All unl-177-219/unl-177a-219 — "choose Bird, Cat, Dog, or Poro. I gain that tag." ; rule 477.1.a liste Tags parmi les traits altérables, ADDITIF contrairement à `set_trait` ; réutilise `ChooseOptionEffectNode` pour le choix, `grantedTag` relit la valeur choisie) |
  | 2.120 | `NamedConditionId.is_banished_with_me` (Virtuoso unl-181-219/unl-226-219/unl-226-star-219 — "if there are four spells banished WITH ME" ; rule 395/397 Linked Abilities, attribution d'un objet affecté à UNE habileté liée spécifique, filtre `SelectorFilterNode.namedConditions` même pattern qu'`is_attached_to_me`) |
  | 2.121 | `ActionEffectNode.alternateCost` (Death from Below unl-186-219 + unl-025-219 — rule 356.1.a "play a card 'for [Cost]', replace the card's Base Costs with [Cost]" ; troisième sibling de `ignoresCost`/`costReduction`, un REMPLACEMENT total plutôt qu'un waiver ou une réduction) |
  | 2.122 | `CostModifierNode.reductionPerMatch` élargi pour accepter un `StatRefValueNode` (Hextech Gauntlets unl-188-219 — "This ability's Energy cost is reduced by the Might of the unit you choose" ; réduction DYNAMIQUE d'un coût d'activation, même pattern que `ActionEffectNode.costReduction`, `appliesTo='ability_activation_cost'` enfin construit) |
  | 2.123 | `PermissionId.play_spells` (Lilting Lullaby unl-190-219 — "Its controller can't play spells this turn" ; sibling scopé-par-type de `play_cards`, générique tout-type, trop large pour cette carte) |
  | 2.124 | `TagCoverageCountValueNode` (nouveau membre de `ValueNode`, `CostModifierNode.countedBy` élargi) (Daisy! unl-196-219 — "Reduce my cost by [E]1 for each of the following tags among your units" ; compte combien de tags DISTINCTS d'une liste sont couverts par au moins une unité, pendant "comptage" du check collectif booléen d'Ivern) |
  | 2.125 | `ZoneRefNode.position='top_or_bottom'` (Keeper's Verdict unl-204-219 + sfd-169-221 — "places it on the top or bottom of their Main Deck" ; vrai CHOIX du joueur au moment du placement, distinct de `'bottom'` (spéculatif, jamais évidencé seul dans le corpus)) |
  | 2.126 | `CostGatedEffectNode.payer` (optionnel, `ReferenceNode`) (Altar of Blood unl-206-219 — "its controller may pay [Rainbow][Rainbow][Rainbow] to..." ; null partout ailleurs = contrôleur implicite de l'habileté, ici `controller_of_binding` pointant sur le sujet `would_instead` puisque le payeur n'est pas forcément le contrôleur de la battlefield) |
  | 2.127 | `EventId.returned` (Ripper's Bay unl-214-219 — "a unit here is returned to a player's hand" ; `EventDictionary.json`'s `return` entry jamais câblée à un `TriggerNode.events` avant cette carte, distinct de `recalled`/rule 449-453 (toujours Base) puisque `return` va toujours vers la Main) |

- **Bug de désynchronisation corrigé** : `AstAssembler::SCHEMA_VERSION` était figé à
  `'1.8'` alors que le schéma déclarait `'2.36'` — tous les fichiers générés étaient
  invalides contre leur propre schéma depuis un moment, jamais détecté car
  `src/Core/Validation/NoopJsonSchemaValidator.php` ne valide rien réellement.
  Resynchronisé, mais **aucune validation JSON Schema réelle n'est câblée dans le
  pipeline** — reste un vrai trou de robustesse, pas corrigé cette session.
- **1086/1180 (92.0%) résolues, et 1180/1180 CONFORMES au schéma** — chiffres COURANTS,
  après l'entrée du set Vendetta (`ven-*`, 228 cartes) le 2026-08-01, la passe
  `unrecognized leaf effect`, la passe de conformité, puis la passe sur les 10 premières
  de `report-unresolved`. Les 952 cartes pré-Vendetta restent à 100% de résolution ; les
  117 diagnostics restants sont tous `ven-*`, sur 94 cartes. Le corpus compte 1180 cartes (l'artefact orphelin `sfd-245-221` a été supprimé).
  Résolution et conformité sont deux axes DIFFÉRENTS : `report-unresolved` ne voit pas la
  conformité, la validation de schéma ne voit pas la sémantique. Voir le journal de
  session en fin de §7 et le backlog chiffré en §9. Les lignes ci-dessous restent la
  progression historique sur le corpus de 952.
- **952/952 (100%) — le corpus d'alors (952 cartes, hors Vendetta) était entièrement
  résolu (0 diagnostic `UNRESOLVED_NODE` partout).** `report-unresolved` ne listait plus
  AUCUNE carte.
  Trois entrées traitées, STRICTEMENT dans l'ordre `report-unresolved` : `unl-219-219`
  (Vaults of Helia), `unl-t04` (Buff, token), `unl-t08` (XP Tracker, token). **AUCUN
  bump de schéma** (`schemaVersion` reste `2.127`) :
  1. **`unl-219-219`** : n'avait besoin d'AUCUN nouveau code — déjà réparée
     silencieusement par un fix de code d'une session antérieure (probablement le
     `cost_modifier`/`held` de la session `unl-214`), juste jamais régénérée depuis.
     Une régénération corpus-entier suffisait.
  2. **`unl-t04` (Buff)** : "A unit may have no more than one buff at a time." —
     verbatim la phrase que le docblock de classe de `PermissionModifierParser` cite
     déjà depuis plusieurs sessions comme la règle DÉFAUT (rule 702.3) que
     `multiple_buffs` (Lee Sin, Ascetic : "I can have any number of buffs") lève en
     exception. Le concept de schéma (`PermissionId.multiple_buffs`) existait déjà,
     jamais rattaché au bon côté (restriction plutôt que grant) : "may" fait croire à
     un `grant_permission` (`PermissionModifierParser::GRANT_VERBS`), mais la phrase
     énonce une LIMITE, pas un octroi — nouveau skeleton exact-match dans
     `StaticAbilityParser::parse()` (avant le parsing de sujet générique, même
     convention que Victory Score/Bonus Damage/Elder Dragon) produisant directement
     un `restrict_permission` sur `multiple_buffs`, cible "a unit". Zéro nouveau champ
     de schéma.
  3. **`unl-t08` (XP Tracker)** : 3 phrases ("Track gained XP here." / "Some cards get
     bonuses based on your [Level]." / "Some cards can spend XP for powerful
     effects.") — toutes du texte de rappel PUR décrivant des règles déjà modélisées
     ailleurs en termes génériques (rule 729.1.a, 824, 730.2), sans mécanique propre à
     CE token (aucun montant, aucune cible, aucun coût nommé). Même catégorie que
     l'ability vide `{kind: sequence, steps: []}` qu'`AstAssembler::buildStaticAbility`
     produit déjà naturellement pour une ligne ENTIÈREMENT parenthétique (Baron Pit,
     Reflection — investigué cette session via un agent Explore dédié : le mécanisme
     n'est PAS une détection sémantique de "reminder text", c'est un effet de bord
     émergent de 5 étages génériques quand la liste de tokens hors-ponctuation est
     VIDE — `AbilitySegmenter::stripReminder` réduit une ligne 100% parenthétique à un
     `head` vide, `AbilityShapeClassifier::classify` route tokens-vides vers Static
     par défaut, `StaticAbilityParser::parse([])` échoue puis `AstAssembler` retente
     `SequenceEffectParser::parse([])` qui renvoie `sequence[]` vide). Ces 3 lignes ne
     sont PAS vides (texte réel après tokenisation), donc le mécanisme naturel ne se
     déclenche pas tout seul — 3 skeletons exact-match ajoutés dans
     `StaticAbilityParser::parse()` (mêmes canonicalWords vérifiés contre le
     tokenizer réel, pas devinés) produisant chacun directement `sequence[]`.
  Diff corpus : régénération complète (952 fichiers touchés au total, dont la
  majorité = bruit `schemaVersion`/renumérotation déjà présent avant cette session
  depuis les sessions précédentes non regénérées) ; `bin/phpunit` : 6/6 tests, 1 seul
  échec **pré-existant sans rapport avec ce travail** (voir §8).
- **1103/1181 (93.4%) résolues ; 1180/1180 conformes au schéma ; schéma 2.129 → 2.130.**
  Session « 10 premières cartes `ven-*` de `report-unresolved` », traitées STRICTEMENT dans
  l'ordre du rapport, sur demande explicite de l'utilisateur. Le compteur passe de 1087 à
  1103 (10 cartes visées + 6 cartes bonus partageant le même correctif) et le rapport tombe
  de 94 à 78 cartes / 117 à 100 diagnostics. Les **2 cartes qui plantaient** le pipeline
  (`EXCEPTION`) sont réparées, donc `Cards skipped (exceptions)` retombe à 0.
  1. **`ven-004-166` (Dune Surfer)** — `StaticAbilityParser::tryParseIgnoreKeyword` (écrit à
     une session précédente en même temps que `operation='ignore_keyword'`, schéma 2.129)
     appelait `KeywordIdLookupInterface::idForTerm()`, une méthode **qui n'existe pas** :
     `Call to undefined method` → carte non générée du tout. Corrigé en réutilisant
     `isKnownKeywordId()` + `TermNormalizer::normalize()` (le terme normalisé EST l'id, comme
     dans `AbilitySegmenter`). Deuxième bug dans la même méthode : elle retournait un
     `ModifierEffectNode` NU en tête d'`abilities`, ce que `AbilityNode` n'autorise pas —
     enveloppé dans un `StaticAbilityNode`. Corrige aussi `ven-158-166` (Heisho).
  2. **`ven-022-166` (Endless Riches)** — 3 sous-problèmes, dont un silencieux :
     `AbilityShapeClassifier` route désormais un « Skip … » en tête vers Replacement
     (**rule 443.4** : « Skip is a Replacement Effect », et la **rule 443.1.a** prend
     littéralement « Skip your Draw phase » comme exemple) ; nouveau
     `ReplacementAbilityParser::tryParseSkipOwnPhase` (watchedEvent = `draw_phase_started`,
     replacement = nouveau **`NoEffectNode`**) ; nouveau
     `tryParseWouldEnterTrashBanishInstead` (nouveaux **`EventId 'entered_trash'`** et
     **`NamedConditionId 'is_coming_from_main_deck'`**, ce dernier utilisé NÉGATIVEMENT via
     `lacksNamedConditions`, exactement comme `was_played_from_hand` chez Rek'Sai) ; et
     `SequenceEffectParser::tryParseBanishOwnZonesThenBurn` pour « banish your hand and
     trash, then [Burn 7] » qui partait ENTIÈREMENT en `_unparsedContext` sans lever le
     moindre diagnostic (bug silencieux classique §8).
  3. **`ven-024-166` (Affectionate Poro)** + **`ven-028-166` (Mournful Witness)** — nouveau
     `TriggerClauseParser::tryParseCombatIWasInEndsTrigger` (« a combat » est un NOM
     D'ÉVÉNEMENT, pas un sujet que `TriggerSubjectParser` peut lier — même famille que le
     `tryParseShowdownBeginsTrigger` existant), nouvel **`EventId 'combat_ended'`**
     (**rule 466.7** « 1. Combat ends. » / 466.7.b) avec `reference='self'` pour « that I was
     in », exactement comme `combat_won`/`combat_lost` encodent déjà « When I win a combat ».
     Nouveau **`NamedConditionId 'has_been_dealt_damage_this_turn'`** pour « if I haven't
     been dealt damage this turn » (négation via `LogicalConditionNode 'not'`) : un
     `EventOccurredConditionNode` était impossible ici, son `filter` décrit des CATÉGORIES
     d'objets et ne sait pas dire « et cet objet est cette carte-ci ».
  4. **`ven-025-166` (Esteemed Hierophant)** — nouveau
     `StaticAbilityParser::tryParsePreventCategorisedDamageToSelf` (impératif sans sujet) +
     nouveau nœud **`DamageSourceFilterNode`** (`ActionEffectNode.damageSource`, clé ajoutée
     CONDITIONNELLEMENT — cf. l'incident `alternateCost` à 541 fichiers) : la **rule
     417.6.b** énumère unit/spell/ability comme l'ENSEMBLE COMPLET des sources de dégâts, et
     une Ability n'étant pas une carte, `SelectorFilterNode` ne peut pas la décrire.
  5. **`ven-029-166` (Ol' Poro)** — nouveau `PermissionId 'be_played'` (être joué TOUT COURT,
     distinct des `play_to_*`/`played_here` qui ne restreignent que la DESTINATION, et de
     `play_cards`/`play_spells` dont la cible est le JOUEUR), placé en DERNIER dans
     `PermissionModifierParser::PHRASES` car `matchPhrase()` fait un match par PRÉFIXE.
     « on your first, second, or third turns » converti en `DurationNode
     kind='until_turn', ordinal=4` : les ordinaux listés forment nécessairement une suite
     contiguë depuis 1, donc « tours 1..N » et « jusqu'au tour N+1 » disent la même chose.
  6. **`ven-036-166` (Sandstone Chimera)** — nouvel **`EventId 'channel_phase_started'`**
     (complète la famille beginning/awaken/draw/main avec la dernière phase de la rule
     315.3) ; « players only channel 1 rune » est une RÉGLE REMPLACÉE, pas un modificateur :
     la **rule 430.4.a** fixe le défaut (« A player Channels two Runes during the Channel
     Phase »), donc `StaticAbilityNode.modifier` = `ReplacementAbilityNode` (même forme que
     le Skip du point 2, avec un channel réduit au lieu de rien).
  7. **`ven-037-166` (Tomb-Raider Barbara)** — `'empowered' => 'is_empowered'` ajouté à
     `InEffectConditionParser::ADJECTIVE_STATE_WORDS` (extension explicitement annoncée par
     le commentaire préexistant de `tryParseSelfStateClause`, qui désignait déjà cette table
     comme le bon endroit dès qu'une carte écrirait « if IT's [Empowered] ») — corrige aussi
     `ven-072-166` et `ven-127-166`. **Bug silencieux corrigé au passage** :
     `SequenceEffectParser` ne cherchait l'antécédent (le step `choose`) qu'au PREMIER
     NIVEAU de la séquence, donc un Choose placé sous une condition intervenante (« if you
     control 7 or more runes, choose an enemy gear ») ne servait d'antécédent à personne et
     les « it » suivants restaient `targetBindingId: null`, sans diagnostic. Nouvelle méthode
     `collectChooseBindingIds()` qui descend dans `conditional.then`/`else` et les `sequence`
     imbriquées ; le garde-fou « exactement UN Choose dans toute la séquence » est inchangé
     et couvre maintenant aussi les Choose imbriqués.
  8. **`ven-042-166`/`ven-042a-166` (Shen, Scourge of Shadows)** — nouveau
     `InEffectConditionParser::tryParseThereIsExactCount` pour la tournure existentielle avec
     compte EXACT (« there is exactly one other unit you control here »), gardé par le token
     OPERATOR « exactly » (canonical `equal`) pour ne pas toucher les autres phrases en
     « there is/are » du corpus (Dune Drake, les rappels « alone »). Corrige en bonus
     `ven-138-166`/`ven-138a-166`/`ven-170-166`.
  Vérification zéro-régression : snapshot complet du corpus avant/après + diff normalisé
  (`binding_N` canonicalisés, `schemaVersion` neutralisé) → **seules les cartes visées et
  les 6 cartes bonus changent**, toutes en amélioration. `php bin/phpunit` : 68/69, l'unique
  échec (`OpenAiSchemaCompatibilityTest`, « Schema must not contain const ») est le bug
  PRÉ-EXISTANT documenté en §8. Validation JSON Schema hors PHP (`python3` + `jsonschema`) :
  **1180/1180 conformes**.
- **1136/1181 (96.2%) résolues ; 1180/1180 conformes au schéma ; schéma toujours 2.130.**
  Deux lots supplémentaires de 10 cartes `ven-*`, toujours en ordre STRICT de
  `report-unresolved`. Le rapport tombe de 78 à **45 cartes / 49 diagnostics**.
  **Lot 2** (`ven-044` → `ven-069a`) :
  1. **`ven-044-166` (Astral Heron)** — nouveau branchement `AstAssembler` pour
     « your first card each turn » (filtre `ordinal_occurrence` sur le trigger, perdu
     en silence auparavant : le trigger se lisait « à CHAQUE carte jouée ») + nouvelle
     méthode `EffectWrapperParser::tryNextOwnCardCostReduction`. **Premier encodage
     abandonné** : « your next card » avait été rendu par `CostModifierNode
     .appliesToOrdinal` ordinal 2 (déduit du fait que le trigger ne part que sur la 1ʳᵉ
     carte du tour) — une inférence, et surtout un modificateur CONTINU là où la carte
     décrit un effet à usage unique. Réencodé sur le précédent corpus exact, Raging
     Firebrand `ogn-031-298` (« the next spell you play this turn costs [E]5 less ») :
     un `DelayedEffectNode` (`quantifier='first'`, `eventId='card_played'`,
     `appliedEffect` = `CostModifierNode` en `own_play_cost`). La **rule 391** justifie
     la forme mot pour mot dans son propre exemple Ravenborn Tome : « The next spell is
     a specific time » — c'est le quantificateur qui définit la fenêtre. `scope` élargi
     à `null` (schéma 2.130) car cette carte, seule de la famille, n'imprime PAS
     « this turn » : écrire `this_turn` aurait ajouté une restriction absente du texte.
  2. **`ven-045-166` (Helm of Suppression)** — `TargetPhraseParser` accepte le possessif
     `Opponents'` en tête ; `tryParseMatchingPlayCostModifier` élargi (« to play »
     optionnel, série de symboles) ; « this is [Empowered] » ajouté à
     `tryParseSubjectAdjectiveState` ; nouveau
     `SequenceEffectParser::tryParseCostOverrideOfPreviousModifier` (« they cost X more
     instead » reprend le filtre du modificateur précédent).
  3. **`ven-047-166`** + 12 cartes — nouvel **`EventId 'became_empowered'`**
     (**rule 441.2.a**, qui qualifie explicitement la transition d'ÉVÉNEMENT
     référençable) via `TriggerVerbMap`.
  4. **`ven-053-166` (Otterpus)** — nouveau `ReplacementAbilityParser::
     tryParseWouldScoreEarlyTurnsDrawInstead` + nouveau champ optionnel
     **`ReplacementAbilityNode.duration`** (`until_turn` ordinal 3).
  5. **`ven-054-166`/`ven-060-166`** — nouveau **`DisempowerCostNode`** (rule 442.1,
     8 cartes) + **`DiscardCostNode.target`** (« Discard a gear/spell »).
  6. **`ven-061-166` (Decree of Insight)** — nouveau **`SelectorFilterNode.domainIds`**
     (cycle des 6 « Decree », domaine écrit « Body (:rb_rune_body:) ») + nouvelle
     `DurationNode.kind='while_paying'` pour « Ignore [Deflect] while paying this
     spell's cost ».
  7. **`ven-065-166` (Swain, Visionary)** — nouveau
     `SequenceEffectParser::tryParseIfPlayedCardListThisTurn` : la LISTE à virgules dans
     la clause `if` cassait `splitAtDoThisOrFirstComma` (la condition s'arrêtait au
     premier élément, le reste partait dans l'effet).
  8. **`ven-069-166`/`ven-069a-166` (Mel, Newly Awakened)** — nouveau
     **`SelectorFilterNode.includesAbilities`** (une Ability n'est pas une carte, rule
     417.6.b.2.a) + nouveau nœud **`StatGrantAmplifierNode`** (jumeau structurel de
     `BonusDamageModifierNode` pour les grants de Might). **`DamageSourceFilterNode`
     créé plus tôt dans la session a été SUPPRIMÉ et remplacé** par
     `ActionEffectNode.damageSource: SelectorFilterNode` + `includesAbilities` — deux
     mécanismes concurrents pour « spells and abilities » auraient été une dette inutile.
     **Garde-fou ajouté à `StaticAbilityParser`** : ce parseur lit un corps comme UNE
     seule phrase sans jamais vérifier qu'il l'a consommé en entier, donc un corps
     multi-phrases résolvait en décrivant seulement la première (bug silencieux). Il
     rend maintenant `unresolved` dans ce cas, ce qui route vers `SequenceEffectParser`
     (les deux appelants ont déjà ce repli). **Le garde-fou ignore le texte de rappel
     entre parenthèses ET les fragments d'un seul mot** — sans quoi il régressait
     `unl-094-219` (dont le texte source est défectueux : `ambush` traîne hors de la
     parenthèse fermante) ; régression détectée et corrigée en cours de session.
  **Lot 3** (`ven-071` → `ven-090`) :
  9. **`ven-071-166`/`ven-088-166`/`ven-088a-166`** — `TriggerVerbMap` : phrase
     `'become ready' => ['unit_readied']`. Sur Jayce, **bug silencieux majeur corrigé** :
     « choose one to give me this turn — [Assault 2] / [Deflect 2] / [Ganking] » voyait
     ses 3 options devenir 3 `KeywordAbilityNode` de premier niveau (« cette carte A les
     trois en permanence ») — `AbilityGrouper` garde désormais les lignes-mots-clés
     DANS la liste d'options ouverte par le tiret, et
     `SequenceEffectParser::tryParseChooseOneKeywordToGrant` produit un `choice` de 3
     grants `this_turn`.
  10. **`ven-074-166` (Legion Marauder)** — nouveau **`CostChoiceNode`** («  [Empower] —
     [E]1 or [Body] », dont le rappel dit « Pay EITHER cost »), le trou explicitement
     documenté depuis l'arrivée de Vendetta.
  11. **`ven-078-166`** + `ven-128-166` + `unl-049-219` — support du marqueur `[>>]`
     (mot-clé imbriqué dans le trailer d'un mot-clé dépendant) :
     `KeywordAbilityResolver::tryResolveNestedKeyword` reconstruit un segment
     `KeywordWithTrailer` et se rappelle lui-même, donc le mot-clé interne hérite de
     TOUTE la table de mappage. Corrige aussi silencieusement `unl-049-219`, qui perdait
     entièrement sa condition `[Level 6]`. **`StaticAbilityNode.modifier` élargi à
     `ActivatedAbilityNode`** (12e révision) pour accueillir cette forme.
  12. **`ven-079-166` (Dame the Despoiler)** — `StatRefValueParser` accepte la référence
     POSSESSIVE (« its Might », forme courte de « the Might of X ») ; la branche
     `set_trait` d'`EffectWrapperParser` accepte une durée en fin de phrase et une
     continuation « , then <effet> ».
  13. **`ven-083-166` (Rampage)** — `TargetPhraseParser` accepte enfin le déterminant
     **« the »** (admis uniquement devant un mot de contrôleur ou de type, « The first
     time… »/« the rest »/« the top card » continuent d'échouer comme avant) ;
     `resolveMutualParticipants` sait sauter les étapes intercalées quand la séquence ne
     contient QUE deux `choose`.
  14. **`ven-086-166` (Gangplank, Naval)** — nouvel **`EventId 'might_reduced'`** (le
     seul des trois événements surveillés qui n'avait pas d'id ; l'omettre aurait
     silencieusement réduit un remplacement à 3 branches à 2) + filtre
     `matches_filter` sur `event_param='source'` réutilisant `targets_me`
     (rule 355.10 : un effet peut affecter sans choisir).
  15. **`ven-089-166` (Wild Claw)** + `ven-114-166` partiellement —
     `tryParseOptionalDoThis` pour la 3e forme de « do this: » (« you may do this: »,
     sans condition ni for-each devant).
  16. **`ven-090-166` (Cataclysmic Duel)** — squelette à DEUX phrases
     `tryParseEachPlayerKeepsOneUnitKillRest` (« the rest » ne peut se dire qu'en
     excluant le binding du Choose, donc les deux phrases se traitent ensemble).
  Vérification anti-régression (les deux lots) : scan du corpus entier comparant le
  NOMBRE de diagnostics par carte à l'état de début de session → **zéro carte en
  régression, 41 cartes améliorées**. Diff normalisé hors `ven-*` : seules
  `unl-049-219`, `unl-106-219`, `ogn-145-298`, `sfd-045-221` changent, toutes en
  amélioration additive. `php bin/phpunit` : 68/69 (l'échec `OpenAiSchemaCompatibilityTest`
  reste le bug PRÉ-EXISTANT de §8). Validation JSON Schema hors PHP : **1180/1180**.
- **1147/1181 (97.1%) résolues ; 1180/1180 conformes au schéma ; schéma toujours 2.130.**
  Lot 4 (`ven-091` → `ven-114`), toujours en ordre STRICT de `report-unresolved`. Le
  rapport tombe de 45 à **34 cartes / 37 diagnostics**.
  1. **`ven-091-166`** — `tryParseScoreWithinVictoryRange` accepte la forme NIÉE
     (« is NOT within 3 points of the Victory Score »), enveloppée dans le `not`
     `LogicalConditionNode` existant.
  2. **`ven-106-166`** — **entrée morte corrigée** : `tryParseBoundStatComparison`
     testait `'has'`, or « has » se canonicalise en `'have'` (token MODIFIER) — la
     branche n'avait donc jamais pu matcher cette forme (Death from Below l'atteignait
     via « had », qui reste un mot brut).
  3. **`ven-111-166`** — les options d'un « Choose one — » étaient parsées par
     `wrapperParser->parse()` SANS reconnaissance de sujet, donc « Each player
     discards 1 » échouait. Elles passent maintenant par
     `parseWithPossiblePronounSubject` (sur-ensemble strict). Les 8 autres cartes
     « Choose one » du corpus vérifiées une à une : inchangées.
  4. **`ven-114-166`** — `TargetPhraseParser` accepte « **in** their ZONE » à côté de
     « from their ZONE » ; nouveau `SequenceEffectParser::tryParseChooseThenActionOnIt`
     (« Choose X **and** <verbe> it » — le « and » de cette position ne savait produire
     qu'une SECONDE CIBLE, jamais une continuation verbale), branché aussi dans
     `tryParseOptionalDoThis`.
  5. **`ven-104-166`** — nouveau `EffectWrapperParser::tryParseChooseWithCostLimits` :
     « with Energy cost no more than [E]3 and Power cost no more than [Rainbow] » →
     `SelectorFilterNode.statComparisons`. Ce champ existait depuis le schéma 2.97 mais
     n'avait JAMAIS été construit pour un coût : `TargetPhraseParser` ne reçoit que des
     chaînes canoniques, et le montant d'un symbole ([E]3 → 3) n'existe que sur le
     token — d'où la construction ici, où les tokens sont encore disponibles. **Trou
     connexe laissé ouvert et documenté** : la formulation « a unit costing no more than
     [E]3 and no more than [Rainbow] » (Spectral Matron `ogn-226-298` + ~8 autres) perd
     toujours la clause en `_unparsedContext`, silencieusement.
  6. **`ven-092-166`/`ven-092a-166`** — nouvel **`EventId 'might_changed'`** +
     `TriggerClauseParser::tryParseOwnMightThresholdTrigger` : « When my Might becomes 10
     or more » = l'événement de changement + le seuil en `ComparisonConditionNode` dans
     `TriggerNode.filters`. C'est exactement la décomposition que la **rule 709** donne
     déjà pour `became_mighty` (« at the moment its Might changes from being less than 5
     to being 5 or greater ») ; `became_mighty` garde son id parce que la rule NOMME ce
     seuil, un seuil arbitraire de carte doit rester une donnée.
  7. **`ven-097-166` (Spiderling)** — nouveau `PermissionId
     'any_number_of_copies_in_deck'` : lève la limite de la **rule 103.2.b** (« up to 3
     copies of the same named card »), l'exact opposé du rappel du mot-clé `[Unique]`.
     Seule permission de CONSTRUCTION DE DECK du catalogue ; `target` = le JOUEUR, un
     deck n'étant pas un objet adressable.
  8. **`ven-098-166` (Stargazer)** — `TargetPhraseParser` consomme le trailer « you play
     from your ZONE » (contrôleur + zone). Toute la machinerie `matching_play_cost` +
     `minimumCost` existait déjà : le sujet s'arrêtait simplement à « [Flow] », laissant
     « you play from your trash » là où `StaticAbilityParser` attendait le verbe.
     **Piège** : la branche a dû être placée APRÈS la consommation de « with <mot-clé> »,
     sinon `$pos` pointait encore sur « with ».
  9. **`ven-108-166` (Forgotten Relic)** — trois pièces : nouvel **`EventId 'burn'`**
     (l'`EffectId` du même nom existait déjà côté exécution ; même appairage des deux
     côtés que channel/recycle/banish) ; nouveau
     `EffectWrapperParser::tryParseReflexiveTriggerDoThis` — « When you burn a unit THIS
     WAY, do this: … » est un déclencheur RÉFLEXIF (rule 390.2), enveloppé dans le
     `DelayedAbilityEffectNode` existant, avec « a unit » converti en `matches_filter`
     sur l'objet de l'événement (sinon « quand tu burn N'IMPORTE QUOI ») ; et
     `tryParseGrantEqualToBurnedCardStat` pour « +[Might] equal to the burned card's
     Might » (ni `ModifierGrantParser` ni `StatRefValueParser` ne savent lire un
     possessif sur un groupe nominal anaphorique).
  10. **Bug silencieux corrigé au passage** (2 cartes, 0 diagnostic) : « When you play
     this **or at the start of your Beginning Phase** » ne gardait que `card_played` —
     la boucle de continuation « or <verbe> » s'arrête dès le premier tour, l'objet du
     verbe (« this »/« me ») s'intercalant entre le verbe et le « or ». Les deux cartes
     (`ven-108-166`, `unl-084-219`) se lisaient « uniquement quand tu me joues ».
     Nouveau balayage dédié après la boucle, avec retrait des mots consommés de
     `_unparsedContext`.
  Vérification anti-régression : **zéro carte en régression, 52 améliorées** (comptage
  des diagnostics par carte vs début de session). Diff normalisé hors `ven-*` :
  `unl-049-219`, `unl-084-219`, `unl-106-219`, `ogn-145-298`, `sfd-045-221` — toutes en
  amélioration. `1180/1180` conformes au schéma ; `php bin/phpunit` 68/69 (échec
  `OpenAiSchemaCompatibilityTest` PRÉ-EXISTANT, §8).
- **1181/1181 cartes résolues (100%)** — session du 2026-08-01, schéma **2.130 → 2.131**.
  Les 4 dernières cartes `ven-*` de `report-unresolved` (`ven-132-166` Fallen Feline,
  `ven-137-166` Shady Spectacles, `ven-157-166` Dragon Roost, `ven-164-166` Sandswept
  Tomb) sont traitées ; **`report-unresolved` est vide**. Détail en fin de §7. Un bug
  silencieux de troncature de coût trouvé au passage (2 cartes non-`ven` corrigées).
  Diff normalisé sur tout le corpus : **6 fichiers**, tous voulus, aucune régression.
  `1180/1180` conformes au schéma ; `php bin/phpunit` 68/69 (même échec pré-existant).

## 3. Architecture rapide

```
Ast/
├── Lexing/        Lexer, LexicalToken, LexiconIndex, SymbolIndex
├── Segmentation/   AbilitySegmenter, AbilityGrouper, dictionnaires JSON
└── Grammar/        ~28 classes, un parseur par "forme" de grammaire
    ├── AbilityShapeClassifier   → décide Static/Triggered/Activated/Replacement/SpellEffect
    ├── AstAssembler             → orchestrateur final, assemble tout
    ├── TargetPhraseParser       → LE parseur le plus réutilisé (sujets, cibles, filtres)
    ├── StaticAbilityParser, TriggerClauseParser, SequenceEffectParser, EffectWrapperParser,
    │   ActionEffectParser, CostClauseParser, PlayCostAbilityParser, InEffectConditionParser, ...
    └── ...
Command/GenerateCardAstCommand.php   → point d'entrée CLI, câble toutes les dépendances
Command/ (app:riftbound:cards:report-unresolved) → outil de diagnostic/régression
Resources/Schema/CardAst.schema.json → LE contrat de sortie, versionné
Resources/Knowledge/
    ├── Lexicon.json, KeywordDictionary.json, TagDictionary.json, EffectDictionary.json,
    │   EventDictionary.json → dictionnaires (vocabulaire fermé)
    └── CardAst/*.json        → sortie générée (pas versionnée à la main)
```

`TargetPhraseParser` est le cœur du système — la majorité des correctifs passent par lui
(sujets de phrase, cibles d'effet, filtres de zone/type/contrôleur). Quand un nouveau
patron de texte échoue, vérifie toujours en premier si c'est un problème de
**sujet/cible** avant de chercher ailleurs.

### 3.1 Passe de refactoring (session « optimisation », zéro changement de comportement)

Une session a été consacrée uniquement à la **forme** du code, sans toucher à la
sémantique : corpus régénéré **byte-identique** au commit à chaque étape (voir §4 pour le
harnais). Ce qui a changé, et qu'il faut connaître avant d'éditer ces fichiers :

- **Quatre `parse()`/`classify()` géantes ont été décomposées** en méthodes `tryParse*`
  nommées, une par squelette de carte, chaînées par `??` dans un dispatcher court :
  `StaticAbilityParser` (1126 → 59 lignes), `InEffectConditionParser` (802 → 41),
  `AbilityShapeClassifier` (298 → 30), plus le découpage `parseNonGrantVerb` /
  `parseKeywordOrStatGrant` du dispatch sujet+verbe. **L'ORDRE de la chaîne `??` est
  sémantique** (les squelettes étroits masquent les génériques) — insérer une nouvelle
  forme au bon rang, jamais en fin de chaîne par défaut.
- **Quatre utilitaires statiques partagés** remplacent des copies privées identiques :
  `Grammar/SentenceSplitter::split()`, `Grammar/UnresolvedNodeFactory::fromTokens()`,
  `Grammar/TargetNodeFactory::forReference()` (58 sites, le TargetNode « référence
  seule »), `Segmentation/TermNormalizer::normalize()` (clé de lookup du
  KeywordDictionary). Statiques et non injectés, comme
  `ModifierGrantParser::stripPunctuationKeepSigns()` : le pipeline est câblé à la main.
  ⚠️ `TargetNodeFactory` fige l'**ordre des clés** du TargetNode, qui part tel quel dans
  le JSON — ne jamais réécrire ce littéral à la main à côté.
- **Volontairement NON touchés** : `TargetPhraseParser::parse()`, `ActionEffectParser::
  parse()`, `EffectWrapperParser::parse()`, `SequenceEffectParser::parse()`,
  `AstAssembler::buildTriggeredAbility()`. Ce ne sont pas des chaînes d'alternatives
  indépendantes mais des **scanners linéaires à état** (`$pos`, `$quantity`,
  `$impliedController`, `$condition`… accumulés de proche en proche). Les découper
  mécaniquement obligerait à faire circuler un sac d'état entre méthodes, ce qui nuirait
  à la lisibilité au lieu de l'améliorer — c'est une refonte à décider, pas une passe
  mécanique.

## 4. Méthodologie de debug

**Principe numéro un : ne jamais deviner un token, toujours le vérifier.** La quasi-
totalité des bugs trouvés viennent de la même famille d'erreur : supposer qu'un mot se
canonicalise d'une façon sans vérifier. Piège classique : deux mots différents
("you"/"friendly", "an"/"a") canonicalisent parfois vers **le même token**, créant des
ambiguïtés que le code doit lever explicitement (voir §7, régressions "buff").

**Procédure standard pour chaque carte :**
```bash
# 1. Vérifier la tokenisation RÉELLE (petit script scratch, jamais à la main) :
#    require vendor/autoload.php; instancier Lexer+LexiconIndex+SymbolIndex, tokenize().
# 2. Comparer avec ce que le parseur attend (grep la constante/le tableau concerné,
#    ne pas supposer sa forme).
# 3. Corriger, tester sur LA CARTE RÉELLE (texte exact du JSON du corpus, jamais retapé) :
php bin/console riftbound:ast:generate --card-id XXX --show-diagnostics
# 4. Mesurer l'impact global et détecter les régressions :
php bin/console riftbound:ast:generate --show-diagnostics
php bin/console app:riftbound:cards:report-unresolved --limit=20
```

**Note d'environnement** : `bin/console` casse en `APP_ENV=dev` tant que
`hautelook/alice-bundle` n'est pas installé dans `vendor/` (les bundles Nelmio/Alice sont
déclarés `dev`+`test` dans `config/bundles.php`). Contournement immédiat pour le
pipeline, qui n'a besoin d'aucun de ces bundles : préfixer par `APP_ENV=prod`. Le vrai
correctif est `composer install`.

**Harnais pour un changement à comportement CONSTANT** (refactoring, renommage,
extraction de méthode — voir §3.1) : là où un fix de parseur se mesure avec le diff
normalisé (`normalize_and_diff.py`, qui canonicalise `binding_N` et neutralise
`schemaVersion`), un refactoring pur doit viser strictement plus fort — la sortie doit
rester **byte-identique**, renumérotation de `bindingId` comprise :

```bash
cp -r src/Plugin/Riftbound/Resources/Knowledge/CardAst /tmp/baseline_ast   # AVANT
APP_ENV=prod php bin/console riftbound:ast:generate --show-diagnostics      # doit rester 952/952
diff -rq /tmp/baseline_ast src/Plugin/Riftbound/Resources/Knowledge/CardAst # doit être VIDE
```

Ce harnais a attrapé deux régressions réelles pendant la passe de refactoring (une
variable `$verb` non reportée dans une méthode extraite, une chaîne d'appels mal
assemblée) — les deux étaient invisibles au `php -l` et l'une ne cassait que 2 cartes sur
952.

## 5. Pièges récurrents (check-list avant de fermer un ticket)

- [ ] **Texte EXACT du JSON du corpus**, jamais une reformulation à la main.
- [ ] **Champ requis ajouté à un type existant du schéma** → `grep -rn "'kind' =>
      'ton_type'"` côté PHP pour retrouver TOUS les points de construction et y ajouter
      le champ. Sinon les sorties existantes deviennent invalides silencieusement.
- [ ] **Revalidé les cartes déjà "résolues"**, pas juste la nouvelle ? Un fix peut
      changer discrètement le comportement d'autres cartes qui passaient déjà par le
      même code — mesure toujours le diff AVANT/APRÈS sur tout le corpus
      (`--show-diagnostics` sans `--card-id`), pas juste la carte ciblée.
- [ ] **Le nouveau code est-il vraiment atteint ?** Vérifie avec le JSON généré réel, pas
      en relisant le code — un patron peut être intercepté plus tôt par un autre
      parseur, ou une mauvaise variable utilisée (ex. `tokens` brut au lieu de `words`
      déjà nettoyé).
- [ ] **Volume vérifié avant d'investir** (`grep`/script Python rapide sur
      `cards.json`) ? 1-2 cartes isolées avec un concept nouveau = documenter comme
      trou connu par défaut — mais si l'utilisateur demande explicitement de construire
      quand même (c'est arrivé plusieurs fois cette session), le faire proprement plutôt
      que de réinsister sur le volume.
- [ ] **Une carte "résout" avec 0 diagnostic ne veut pas dire qu'elle est correcte.**
      Piège découvert plusieurs fois cette session : un motif peut "matcher" un chemin
      de code générique qui produit un résultat structurellement valide mais
      SÉMANTIQUEMENT FAUX (ex. `determiner: 'each'` au lieu de `'a'`, ou une info entière
      perdue dans `_unparsedContext` sans jamais lever de diagnostic). Inspecte le JSON
      généré, pas seulement le compteur de diagnostics, surtout pour un patron qui
      touche beaucoup de cartes d'un coup.
- [ ] **Un fix touchant un mot/token partagé (canonicalisation) peut casser d'autres
      cartes qui passent par la MÊME branche de code pour une raison différente.**
      Découvert deux fois cette session avec le mot "buff" (nom vs adjectif vs verbe,
      trois lectures possibles du même token canonique) : teste explicitement quelques
      cartes voisines qui touchent la même zone de `TargetPhraseParser`, pas seulement
      la carte ciblée par le fix.
- [ ] **Bump `schemaVersion`** dans `CardAst.schema.json` ET dans
      `AstAssembler::SCHEMA_VERSION` (les deux doivent rester synchronisés — c'est
      justement ce qui avait dérivé avant cette session, voir §2).
- [ ] **Pour mesurer un diff avant/après sans le bruit `binding_N`/`schemaVersion`**,
      préférer un petit script Python de normalisation (canonicalise `binding_N` par
      ordre d'apparition dans chaque fichier + neutralise `schemaVersion`) à un `diff -rq`
      brut — sinon CHAQUE fichier touché par le compteur global `nextBindingId` (souvent
      100+) ressort comme "différent", noyant les vrais changements sémantiques. Si le
      diff isolé via `git stash` d'un fichier remonte une carte que tu n'as PAS touchée
      cette session, vérifie si ce fichier porte AUSSI du travail non-committé d'une
      session PRÉCÉDENTE avant de le traiter comme une régression — `git stash` revient
      au dernier COMMIT, pas à "l'état juste avant tes propres modifications" (piège
      découvert §9). **Dès qu'une session a ajouté une dépendance de constructeur** (ex.
      injecter `DynamicCostReductionParser` dans `AstAssembler`), un `git stash` PARTIEL
      (seulement certains fichiers) casse la compilation du pipeline (constructeur/factory
      désynchronisés) au lieu de produire un faux diff silencieux — repérable via
      `[ERROR] Failed to build the parser pipeline` dans le log de génération, PAS un
      diff vide qui semblerait rassurant à tort. Dans ce cas, préférer un stash COMPLET de
      `src/` (baseline = dernier commit HEAD, pas "juste avant cette session") plutôt que
      d'essayer d'isoler un seul fichier.

## 6. Discipline de schéma (rappel de PROJECT_GUIDELINES.md §2)

- Vocabulaire fermé partout — jamais de texte libre à deviner en aval. Nouveau concept
  de jeu → l'ajouter au dictionnaire concerné (`EffectDictionary.json`,
  `EventDictionary.json`, `KeywordDictionary.json`, `Lexicon.json`) plutôt que de
  l'absorber comme cas particulier dans un parseur.
- Chaque nouveau nœud de schéma **doit** citer un numéro de règle exact (`grep` dans
  `src/Plugin/Riftbound/document/RiftboundCoreRules_en_EN.md`), ou être marqué
  explicitement comme hypothèse non confirmée.
- Avant d'inventer un nouveau nœud : vérifier si un mécanisme existant peut être
  réutilisé/élargi (ex. `appliesTo: 'matching_play_cost'` existait déjà pour Eager
  Apprentice et n'a eu besoin que d'un second point d'entrée grammatical pour Herald of
  Scales — pas de nouveau nœud du tout). Quand un élargissement est nécessaire, préférer
  la forme "single-ou-array" déjà utilisée par `CostModifierNode.reductionPerMatch` et
  `CostGatedEffectNode.cost` plutôt qu'une refonte de structure.
- Un champ optionnel non-required est presque toujours plus sûr qu'un changement de
  structure existante — voir `SpellEffectAbilityNode.additionalCost` (§7).

## 7. Journal des correctifs de cette session (pour comprendre le "pourquoi" du code)

Chronologique, du premier au dernier ticket fermé. Sert de référence si un comportement
semble étrange — la raison est probablement ici plutôt qu'un bug à re-corriger.

- **ogn-101-298 (Mushroom Pouch)** — préfixe de zone nu ("a facedown card") déjà résolu
  avant le début de cette session.
- **Bug racine `EffectWrapperParser`** : le scan du premier "to" dans toute la phrase
  pour trouver la frontière coût/effet se faisait piéger quand un "then" précédait un
  "to" interne à l'effet lui-même (`"Banish a unit, then play it TO base..."`). Un
  `then` qui apparaît AVANT tout `to` est maintenant préféré comme séparateur. A réparé
  ogn-102-298, ogn-123-298, unl-184-219 (ce dernier a aussi nécessité de rejouer
  `EffectSubjectParser` dans la récursion de `EffectWrapperParser::parse()`, qui se
  situe SOUS la couche de strip de sujet de `SequenceEffectParser`).
- **Bug silencieux de déterminant de cible** (`TargetPhraseParser` +
  `ActionEffectParser`) : tout motif `VERBE N NOM-sans-article` (ex. "Channel 1 rune
  exhausted") tombait sur `determiner: 'each'` au lieu de `'a'` — un bare-noun default
  conçu pour les règles statiques ("Units can't move to base") appliqué à tort après un
  montant numérique déjà consommé. Touchait ~25 cartes déjà comptées "résolues" mais
  sémantiquement fausses (Mobilize, Catalyst of Aeons, Aphelios Exalted, Virtuoso,
  Sona Harmonious...). Corrigé dans `ActionEffectParser::parse()` juste après l'appel à
  `targetParser->parse()` — ne touche PAS les vrais "all"/"each" explicites.
- **`ActionEffectNode.ignoresCost` + `fromZone`/`toZone` pour l'effet `play`** (schéma
  2.37) : rule 356.1.b.1/b.2. 22 cartes avec "ignoring (its/their) (Energy/Power)
  cost(s)" après `play`, dont ~18 "résolvaient" déjà silencieusement en perdant cette
  info dans `_unparsedContext`.
- **`take_additional_turn`** nouvel EffectId (schéma 2.38, rule 734-738, Time Warp — le
  seul cas cité par le rulebook lui-même comme exemple canonique malgré 1 seule
  occurrence corpus). Token Lexicon multi-mots `take_turn`.
- **`set_trait` (layer=trait) câblé** pour "increase/decrease POSSESSIF Might to
  VALEUR" (rule 472.1.a.1 : assignation de Might, pas un delta arithmétique malgré le
  verbe "increase"). + strip du préfixe "This turn," en tête de phrase avec application
  correcte de la `duration` sur le `ModifierEffectNode` résultant.
- **Bug de tokenisation apostrophe possessive** dans le lookup de tags : "Dragons'" ne
  matchait jamais le tag "Dragon" car `rtrim(..., 's')` ne strippe pas l'apostrophe
  finale. `rtrim(..., "s'")` corrige.
- **Alias Lexicon manquant `"mights"` → STAT `might`** (le pluriel n'avait aucun alias) —
  bloquait "equal to their/our Mights" sur 6 cartes.
- **"Choose A and B" (deux cibles distinctes) + échange mutuel de dégâts** ("They/We deal
  damage equal to {their,our} Mights to each other", 6 cartes + 3 cartes bonus qui
  perdaient aussi silencieusement leur second binding : Crescent Strike, Riposte, Stare
  Down). `isChoose` ne vérifiait jamais s'il restait du texte après le premier match —
  corrigé pour tenter un second `targetParser->parse()` après un "and". Nouvelle
  méthode `tryParseMutualDamage()` + `resolveMutualParticipants()` : aucun nouveau nœud
  de schéma, juste deux `ActionEffectNode(deal_damage)` standards se ciblant l'un
  l'autre via `ReferenceNode(role: target_binding)`. Cas volontairement non géré :
  "Choose two units." (Clash of Giants, unl-110-219) — un seul binding `quantity=2`, pas
  deux bindings nommés ; renvoie un `UnresolvedEffectNode` honnête plutôt qu'un résultat
  faux.
- **`ogn-111-298` (Heimerdinger, Inventor)** : nouveau
  `ModifierEffectNode.operation = 'grant_ability_pool'` + nœud `AbilityPoolNode` (schéma
  2.39), rule 472.2.a. A aussi révélé un bug distinct : la boucle de fusion de types
  multi-mots ne gérait que "X or/and Y" et cassait sur les listes Oxford-comma à 3+
  éléments ("legends, units, and gear") car les virgules sont supprimées avant l'appel.
- **"Buff" comme nom propre** (rule 426.1.a/702.2.b) : `TargetPhraseParser` ne
  reconnaissait "buff" QUE comme adjectif, jamais comme nom ("a buff"/"any number of
  buffs"). A résolu ogn-150-298 (Kraken Hunter). + nouveau `EffectId = 'spend_buff'`
  (schéma 2.40) pour "spend" en position d'effet (pas de coût) — a résolu ogn-230-298
  (Albus Ferros). **Ce fix a causé deux régressions distinctes, corrigées plus tard dans
  la session — voir plus bas.**
- **`ogn-118-298` + 4 cartes sœurs** (ordinal "the Nth time... each turn") : correction
  d'une erreur de CATÉGORISATION, pas un vrai trou technique — j'avais classé ceci comme
  "a besoin d'un compteur runtime pour EXISTER dans l'AST", ce qui était faux. Le
  parseur (`FirstTimeTriggerParser.php`) extrayait déjà l'ordinal et le scope, juste sans
  nœud typé pour les recevoir. Nouveau `OrdinalOccurrenceConditionNode` (schéma 2.41,
  rule 383.1) — même séparation offline/online qu'`ExistenceConditionNode` (décrire une
  condition ≠ l'évaluer contre l'état de partie ; le COMPTAGE réel reste un problème
  Couche 3). Reste non résolu : `unl-174-219` (Shard of Undoing) — clause de phase
  supplémentaire ("during your Beginning Phase") entre le verbe et "each turn", le
  trailer n'est reconnu que s'il vaut EXACTEMENT `['each','turn']`/`['in','a','turn']`.
- **`ogn-129-298` (Confront)**, sur demande explicite malgré 1 carte : nouveau champ
  `DelayedEffectNode.quantifier` (`'first'|'each'`, schéma 2.42). `'first'` = sujet
  "the NEXT X" (comportement historique, 4 cartes). `'each'` = sujet pluriel nu sans
  "the next" ("Units you play this turn enter ready.") — applique l'effet à CHAQUE futur
  objet correspondant, pas juste le premier.
- **`ogn-134-298`/`ogn-138-298`**, sur demande explicite malgré la complexité
  architecturale : nouveau `ShortfallEffectNode` (schéma 2.43, `action` +
  `ifShort`) — bundle les deux étapes dans un seul nœud plutôt qu'un mécanisme de
  référence croisée vers "le résultat de l'étape précédente". Rule 430.4 cite
  littéralement Catalyst of Aeons comme son propre exemple canonique.
- **`ogn-140-298` (Herald of Scales)** — pas de bump schéma : `appliesTo:
  'matching_play_cost'` existait déjà (Eager Apprentice), juste jamais relié à la forme
  grammaticale "SUJET Energy/Power costs are reduced by X" (sujet en tête au lieu
  d'après "for"). Le fix apostrophe "Dragons'" servait déjà cette carte.
- **`ogn-144-298`/`unl-008-219`**, sur demande explicite malgré 2 cartes : nouveau
  `EventOccurredConditionNode` (schéma 2.44) — condition sur un ÉVÉNEMENT HISTORIQUE
  filtré ("if an enemy unit has died this turn"), distinct des `NamedConditionId` fixes
  `has_X_this_turn` qui sont scopés au controller.
- **`ogn-146-298`/`ogn-207-298` (Wallop, Call to Glory)**, sur demande explicite malgré
  le changement architectural : `SpellEffectAbilityNode` gagne un champ optionnel
  `additionalCost` (schéma 2.45) plutôt que de scinder un groupe en deux entrées
  top-level d'`abilities`. `PlayCostAbilityParser` gagne `parseWithRemainder()`
  (refactor interne, `parse()` devient un wrapper fin) pour rapporter les tokens NON
  consommés après le coût. Nouveau `WaiveOwnCostEffectNode` pour "ignore this spell's
  cost" (rule 356.1.b.1 appliqué à SOI, pas à un autre objet joué). Vérifié : le chemin
  existant pour les permanents (Brazen Buccaneer, Clockwork Keeper, Commander Ledros,
  Kraken Hunter) n'a pas régressé.
- **`ogn-151-298` (Lee Sin, Centered) — RÉGRESSION #1 du fix "buff"** : "Other buffed
  FRIENDLY UNITS at my battlefield" — le check `$nextIsType` (décide si "buff"/"token"
  est un nom nu ou un adjectif) ne regardait qu'UN mot après, sans sauter par-dessus un
  mot de contrôleur intercalé. Corrigé pour sauter un mot contrôleur optionnel avant de
  vérifier le mot-type. Bonus : nouveau `NamedConditionId is_at_my_battlefield` (schéma
  2.46) pour "at my battlefield" (8 cartes, même classe de perte silencieuse que le bug
  de déterminant plus haut — Kog'Maw, LeBlanc, Petal Pixie, Sett Kingpin...), distinct de
  `is_at_battlefield` (qui vérifie juste "suis-je à UN battlefield").
- **`ogn-152-298` (Mistfall) — RÉGRESSION #2 du fix "buff"** : "When YOU BUFF a friendly
  unit" — 'you' et 'friendly' partagent le MÊME token canonique, donc
  `TargetPhraseParser` prenait "you buff" pour un `[Buff]` nu précédé d'un préfixe
  contrôleur implicite au lieu de "vous" (sujet du trigger) + "buff" (le verbe). Corrigé
  avec un flag `$viaControllerPrefix` : dans cette position précise, "buff" est TOUJOURS
  traité comme l'adjectif `is_buffed`, jamais comme le nom nu. A aussi débloqué
  `sfd-047-221` (Simian Ancestor). Découvert ensuite : "pay SYMBOL and exhaust this/me"
  (coût composé joint par "and") faisait planter `CostClauseParser::parseSymbolGroup`.
  Corrigé en isolant la série de symboles avant de vérifier "and exhaust" —
  `CostGatedEffectNode.cost` élargi en single-ou-array (schéma 2.47). A résolu Mistfall +
  Spirit Wheel (3 cartes au total).

**Leçon retenue deux fois cette session** : un fix touchant un mot dont la
canonicalisation est PARTAGÉE avec un autre mot (ex. "buff" = nom objet ET adjectif ET
verbe ; "you"/"friendly" = même token) doit être testé contre plusieurs cartes voisines
touchant la même branche de code, pas seulement la carte ciblée par le fix initial.

- **Nouvelle session — `CreateTokenEffectNode`/`TokenSpecNode` enfin câblés** (schéma
  2.48). Point de départ : `ogn-177-298` (prochaine carte dans l'ordre des IDs,
  "When a friendly unit moves from my location, I may be moved with it.") s'est révélé
  nécessiter un nouveau concept — une destination de `move`/`play` qui RÉFÉRENCE
  l'emplacement noté au moment du trigger ("there"/"its location"), grounding solide
  (rule 359.3.f.3 exemple canonique Lillia, Fae Fawn ; rule 811.1.d.2 exemple canonique
  Tideturner) mais touchant une architecture réelle (Move/Play destination-par-référence)
  sur seulement 4 textes de cartes. Question posée à l'utilisateur : construire cette
  architecture maintenant, ou d'abord corriger un bug plus grave découvert en creusant
  (`unl-082-219`/`unl-082a-219`, déjà comptées "résolues" à zéro diagnostic, perdaient
  silencieusement TOUT le contenu d'un effet `play` de création de token — Might, tag,
  mot-clé, destination — dans `_unparsedContext`). L'utilisateur a choisi de traiter le
  bug `play`/token en premier ; **`ogn-177-298` reste donc la prochaine carte non
  traitée, et le concept "destination par référence" (`there`/`its location`) reste un
  trou ouvert** — voir §8 pour le detail des 4 cartes concernées, à reprendre en
  premier lors de la prochaine session.
- **Bug racine identifié** : `CardAst.schema.json` avait DÉJÀ un `CreateTokenEffectNode`
  + `TokenSpecNode` conçus (commentaire citant Assembly Rig/Bashful Bloom comme
  exemples) et un `RepeatEffectNode` générique, mais AUCUN des deux n'était construit
  nulle part dans le PHP (`grep -rln "create_token\|TokenSpec" src/.../Ast/` ne
  remontait aucun fichier avant cette session) — un schéma conçu puis jamais câblé, pas
  un manque de conception. `ActionEffectParser`'s branche `effectId === 'play'` tombait
  systématiquement sur son chemin générique pour tout "Play [N] [ready] [X Might] TYPE
  unit|gear token(s)...", produisant `amount: null, target: null` et TOUT le texte
  descriptif (Might, tag, mot-clé, destination) dans `_unparsedContext` — **sans jamais
  lever de diagnostic**, donc invisible à `report-unresolved`. Mesuré sur le corpus :
  **93 mentions de "play...token" à travers ~70 cartes**, dont au moins
  `unl-082-219`/`unl-082a-219`/`ogn-222-298`/`sfd-019-221`/`ogn-265-298`/etc. déjà
  comptées "résolues" avec ce résultat silencieusement faux.
- **Fix** : nouvelle méthode privée `ActionEffectParser::tryParseTokenCreation()`,
  appelée en tout premier dès que `effectId === 'play'` (avant l'extraction
  amount/target générique, qui échoue de toute façon sur cette forme mais silencieusement).
  Reconnaît `[a|COUNT] [ready]? [N Might]? TAG-WORDS (unit|gear) token(s) [with
  KEYWORD]* [to/into/in/at ZONE | here | there]? [exhausted]? [for each SCALE]?` et
  construit un `CreateTokenEffectNode`, enveloppé dans un `RepeatEffectNode` si le
  compte réel (littéral pluriel OU scaling "for each") n'est pas 1. Règles utilisées :
  181.1 (le texte peut renverser l'état ready/exhausted par défaut), 182.1.d (un token
  UNIT entre EXHAUSTED par défaut), 149.1 (le Gear entre READY par défaut), 184.5 (Gold
  gear token = nom canonique du rulebook lui-même), 355.2 (destinations Play valides).
  **Discipline "honnête" appliquée strictement** : la méthode ne renvoie un résultat que
  si elle a consommé TOUT le texte de la clause — tout reste non reconnu (`bail out`,
  retourne `null`) fait retomber sur l'ancien chemin générique (`UnresolvedEffectNode`
  ou `_unparsedContext` selon le cas), jamais un résultat partiel qui prétendrait être
  complet.
- **`CreateTokenEffectNode.destination` élargi en nullable** (schéma 2.48, seul bump de
  version cette entrée) : `null` = aucune destination énoncée dans le texte, le token
  peut être joué vers n'importe quelle destination Play légale (rule 355.2) — confirmé
  par le texte de rappel de `ogs-015-024` lui-même ("They can be played to your base or
  to battlefields you control."). Distinct d'un `here`/`there` explicite, qui résout
  vers l'emplacement courant de la SOURCE de l'habileté (même
  `TargetNode(reference={role:'self'})` que sfd-050-221 utilise déjà pour `move`).
- **Bugs annexes NON corrigés, découverts en creusant** (voir §8 pour le detail) :
  `sfd-198-221` ("for each Equipment you control" scaling le COMPTE de tokens créés) et
  `unl-160-219` (donnée source suspecte : une icône Energy-1 apparaît là où un chiffre
  de Might est attendu — aucune autre carte "Bird unit token" du corpus n'a cette
  forme). Les deux retombent proprement sur l'ancien comportement (`_unparsedContext`,
  zéro diagnostic, **pas une régression** — c'était déjà leur état avant cette session)
  plutôt que de produire un résultat inventé.
- **Diff avant/après mesuré sur les 952 cartes** (stash/pop du fix, régénération complète
  des deux côtés + `report-unresolved --limit=500 --format=json`) : ensemble EXACT de
  200 fichiers / 250 diagnostics identique des deux côtés — zéro régression, zéro
  nouvelle résolution comptée (attendu : les cartes fixées avaient déjà 0 diagnostic
  avant, donc n'apparaissaient pas dans ce rapport). Nouveau contrôle indépendant :
  `grep -l '"create_token"' CardAst/*.json | wc -l` → **49 cartes** construisent
  maintenant un vrai `CreateTokenEffectNode`.

- **Nouvelle session — groupe "destination par référence"** (`unl-082-219`/
  `unl-082a-219`, `ogn-177-298`), traité en 2 sous-cas distincts. **Aucun bump de
  schéma nécessaire** — les deux réutilisent des champs déjà existants
  (`ZoneRefNode.location: TargetNode`, `ReferenceNode.role='event_param'` +
  `eventParam`, `ReferenceNode.role='target_binding'` + `targetBindingId`), juste
  jamais câblés pour ce cas précis.
  - **`unl-082-219`/`unl-082a-219` (Lillia, Fae Fawn)** — "When I move from a
    location, play a 3 Might Sprite unit token with Temporary THERE." Rule 359.3.f.3
    cite ce texte comme son propre exemple canonique : "her triggered ability will...
    note the location she moved from". Problème : "there" ici est l'emplacement
    D'ORIGINE (avant le move), PAS l'emplacement courant de soi (qui a déjà changé au
    moment où l'effet se résout) — contrairement à TOUS les autres "here"/"there" du
    corpus (`ogn-222-298` "moves TO a battlefield... here" = nouvel emplacement =
    self ; `unl-199-219` "conquer/hold... there" = pas de move du tout = self aussi).
    `ActionEffectParser::tryParseTokenCreation()` (leaf parser) n'a AUCUNE visibilité
    sur la clause de trigger qui a produit l'effet — plutôt que de faire remonter le
    contexte du trigger à travers toute la chaîne d'appel (`SequenceEffectParser` →
    `EffectWrapperParser` → `ActionEffectParser`, ~4 signatures à toucher pour 2
    cartes), **nouvelle méthode `AstAssembler::markMoveOriginLocationWord()`** : le
    SEUL point du pipeline qui a déjà à la fois le `TriggerNode` construit ET les
    tokens de l'effet pas encore parsés. Si `events` contient `move_completed` ET le
    premier mot du `_unparsedContext` de la clause de trigger (déjà capturé par
    `TriggerClauseParser` mais jusqu'ici jamais LU par `AstAssembler` — bug annexe
    corrigé au passage) vaut "from", réécrit le token "there" en un sentinel
    (`ActionEffectParser::MOVE_ORIGIN_SENTINEL`, une nouvelle constante PUBLIC) avant
    de passer au parseur de séquence. `tryParseTokenCreation()` reconnaît ce sentinel
    et construit `reference: {role: 'event_param', eventParam: 'from'}` au lieu de
    `{role: 'self'}`. Un "there" ordinaire (n'importe quel autre trigger) n'est jamais
    réécrit et continue de résoudre vers self, sans changement.
  - **`ogn-177-298` (Stealthy Pursuer)** — "When a friendly unit moves from my
    location, I may be moved with it." Trois pièces manquantes, toutes ajoutées :
    (1) `EffectSubjectParser` ne reconnaissait jamais "I" comme sujet de PHRASE
    D'EFFET (seulement "it"/"them"/"they"/"you"/"its controller"/etc.) — ajouté,
    `role: 'self'` (même lecture que `TriggerSubjectParser::ROLE_PATTERNS['i']`, qui
    existait déjà côté trigger). (2) Le sujet du TRIGGER ("a friendly unit") n'avait
    jamais de `bindingId` nulle part dans le pipeline — `AstAssembler` en assigne
    maintenant un (`EffectWrapperParser::TRIGGER_SUBJECT_BINDING_ID`, nom fixe
    'trigger_subject', pas de compteur par-carte : aucune carte du corpus n'a besoin
    de PLUS d'un binding de sujet de trigger) chaque fois que `trigger.reference` est
    un TargetNode filtré (pas un rôle fixe) sans bindingId déjà posé. (3) Nouvelle
    méthode `EffectWrapperParser::tryParsePassiveMoveWith()` reconnaissant
    spécifiquement "be moved with it/them" (voix PASSIVE — `ActionEffectParser` ne
    reconnaît QUE la voix active SUJET-VERBE, documenté explicitly dans son propre
    docblock) après que "I"/"may" ont déjà été strippés : construit un
    `ActionEffectNode(move, target=self, toZone={battlefield, location=
    {role:'target_binding', targetBindingId:'trigger_subject'}})`. Pas de mécanisme
    général de voix passive construit — cette forme exacte n'a qu'UNE occurrence dans
    tout le corpus, grounding scopé à cette carte précisément plutôt que généralisé
    sans second exemple pour le confirmer.
  - **Diff avant/après mesuré sur les 952 cartes** (avant = snapshot de la session
    précédente, `after_files2.txt`) : exactement **UN SEUL** fichier disparaît du
    rapport (`ogn-177-298.json`, désormais résolu), aucun autre changement, zéro
    régression. Compteur global : 752 → **753/952** cartes résolues (`unl-082-219`/
    `unl-082a-219` restent comptées "résolues" comme avant — leur fix corrige une
    incorrection SÉMANTIQUE silencieuse, ne change pas leur statut diagnostic, même
    classe de correction que la session précédente).
  - **`ogn-199-298`/`sfd-050-221`/`sfd-050a-221` (Tideturner)** — traité dans la
    FOULÉE de la même session, sur confirmation explicite de l'utilisateur malgré la
    complexité annoncée à l'avance (3 mécanismes distincts identifiés avant de
    commencer, voir le paragraphe juste au-dessus pour l'estimation initiale).
    Résolu via UNE méthode dédiée et étroitement scopée plutôt que 3 mécanismes
    généraux — `SequenceEffectParser::tryParseChooseThenSwapMove()` reconnaît le
    SQUELETTE structurel exact "[you may] choose <FILTRE libre>. move me to its
    location and it to my original location." (seul le FILTRE du Choose varie ; tout
    le reste est vérifié mot-à-mot en canonique) et construit directement les 3 steps
    (`choose` + 2× `move`), plutôt que de généraliser la résolution pronom→binding
    Choose (qui reste un vrai trou ouvert PARTOUT ailleurs dans le pipeline — voir
    juste ci-dessous) ou l'analyse elliptique "and X to Y" pour un futur cas encore
    non vu. `ogn-199-298` : Choose précédé de "you may" → tout le triplet
    [choose, move, move] enveloppé dans UN SEUL `OptionalEffectNode` (décliner le
    choix invalide "its"/"it" pour le reste, donc invalide le swap entier).
    `sfd-050-221`/`sfd-050a-221` : Choose SANS "you may" (obligatoire) → les 3 steps
    posés à plat dans la séquence, sans enveloppe optional. Nouveau
    `ReferenceNode.role = 'self_before_move'` (schéma 2.49, rule 811.1.d.2 citée mot
    pour mot) pour "my original location" : la position de self AVANT le premier Move
    de CETTE MÊME séquence, distincte d'un `role='self'` classique (qui lirait déjà
    la NOUVELLE position au moment où le second Move se résout). `sfd-050-221`/
    `sfd-050a-221` gardent leurs 2 autres diagnostics pré-existants et SANS RAPPORT
    (condition "it's equipped" non reconnue, "Use only once per turn" non reconnu) —
    pas dans le périmètre de ce fix, juste décalés d'un cran dans `/effect/steps/N`
    par l'insertion du second Move.
  - **Diff avant/après** (même méthode, snapshot `after2_files.txt` de juste avant ce
    fix) : `ogn-199-298.json` disparaît seul du rapport, rien d'autre ne bouge.
    754/952 cartes résolues au final pour la session complète (752 → 753 → 754).

- **Nouvelle session — fin du bloc ogn/ogs (772 → 796/952, schéma 2.58 → 2.66).**
  Cartes résolues dans l'ordre du rapport : ogn-244 (Divine Judgment,
  `for_each(each_player)` + 4 `choose` `exactly 2` — attention : `card` n'est PAS un
  `CardTypeId`, filtre vide + zone hand), ogn-247/299/299-star + ogs-014 ("Use only to
  play spells" → `useRestriction`), ogn-252 (split AstAssembler des paragraphes de
  spell qui sont des triggered abilities hors-board, rule 385.2 qui cite la carte mot
  pour mot — discriminant : "When" + "from your trash" + PAS de "this turn"), ogn-264,
  ogn-266 (méthode dédiée `tryParseChooseBattlefieldAreaGrant`, "there" → zone
  battlefield `location=target_binding` du Choose), ogn-268 (Bullet Time), ogn-269/310/
  310-star (The Boss : classifieur `when`+would+instead → Replacement AVANT la branche
  Triggered ; squelette exact dans `ReplacementAbilityParser` réutilisant
  static+`would_instead` comme ogn-077 ; "spend" canonicalise en "lose" !), ogn-276,
  ogn-284/290 (ordinal `this_game` + sujet "that player" → `event_param:player` +
  `gain N point` dans matchGain), ogn-286 (`activate_triggers`), ogn-293 + ogs-004 +
  ogs-023 (forme "N+" : le Lexer gardait "7+" comme "7" — pattern élargi à
  `[0-9]+\+?`, déterminant `at_least`), ogn-296 + ogs-001 (BonusDamageModifierNode),
  ogs-019 (défenseur seul, binding `defending_unit` pour le "it" du corps).
- **TROIS bugs silencieux corpus-wide corrigés au passage** (même classe "0 diagnostic
  mais sémantiquement faux" que les sessions précédentes) :
  1. **Inversion de signe des débuffs** : le "-" de "-N Might" est un token Punctuation
     que TOUS les appelants de `ModifierGrantParser` filtraient avant l'appel — les ~25
     débuffs du corpus étaient enregistrés `operation: increase`. Nouveau helper
     `ModifierGrantParser::stripPunctuationKeepSigns()` (garde un '-' devant un
     Number), appliqué dans `EffectWrapperParser` et `StaticAbilityParser`. 23 fichiers
     générés portent maintenant `decrease` (0 avant).
  2. **Branche "up to" morte** dans `TargetPhraseParser` : elle testait deux mots
     séparés `'up','to'` alors que le Lexer émet UN token canonique `'up to'` — les 15
     cartes "up to N X" perdaient cible+quantité dans `_unparsedContext`. Corrigé
     (+ 'one' accepté comme nombre dans cette position, + "other" après "up to N").
  3. **Grant composé "Give X +N … and Y -N …"** : la seconde moitié disparaissait
     silencieusement (sfd-196, ogn-266). Continuation "and" dans le give-branch
     d'`EffectWrapperParser`, avec re-liaison de "another" → `target_binding` de la
     première cible (`compound_grant_first`) au lieu du `excludes: self` par défaut.
- Autres verbes/permissions câblés : `win` → `win_game` (+ "the game" consommé),
  `hide_ignoring_costs`, alias `mights`… voir table des versions.
- **Les 2 échecs phpunit sont préexistants** (mock anonyme `LlmClientInterface` sans
  `generateCardAst`, et un second test qui interdit `const`/`oneOf` dans le schéma
  alors que le schéma commité en contient 58 — jamais vert depuis le commit initial ;
  voir §8 pour le détail).
  Le filet de sécurité reste le diff corpus avant/après, appliqué à chaque fix de
  cette session (zéro régression à chaque mesure).

- **Nouvelle session — début du scope `sfd-*`/`unl-*` (796 → 817/952, schéma 2.66 →
  2.73).** Confirmé explicitement par l'utilisateur en début de session (le scope
  n'avait été que suggéré, pas validé, à la fin de la session précédente — voir §9 de
  l'époque). Deux fixes trouvés déjà en cours (non commités) au début de cette session
  et validés/conservés tels quels : `sfd-004-221` (Bushwhack, "Friendly units enter
  ready this turn" — collision de canonicalisation "you"/"friendly", même famille de
  bug que les régressions "buff" de sessions antérieures) et `sfd-017-221` (Sudden
  Storm, "If it's attacking, deal 4 to it instead" — `is_attacker`/`is_defender`
  réutilisés sur une référence liée plutôt que `self`). Cartes résolues dans l'ordre du
  rapport ensuite :
  - **`sfd-018-221` (Void Hatchling)** — "If you would reveal cards from a deck, look
    at the top card first. You may recycle it. Then reveal those cards." Un TROISIÈME
    sous-motif "would" sans "instead" (les deux autres : `would+instead` → Replacement,
    et le "enter ready/exhausted" bare). Nouveau `EventId 'reveal'` (rule 424, schéma
    2.67) + nouvelle branche dans `AbilityShapeClassifier` (match littéral exact, PAS
    généralisé à "if...would..." sans "instead" — trop risqué de confondre avec un
    conditionnel ordinaire) + `ReplacementAbilityParser::tryParseWouldRevealFromDeck()`
    reconstruisant à la main le processus Predict (rule 436) + reveal, avec un vrai
    `bindingId` liant "the top card" → "those cards" (pas de `targetBindingId: null`
    pendant). **Découverte en creusant, PAS corrigée (voir §8)** : le motif "look at the
    top N card(s) of your Main Deck" (Predict) perd systématiquement la position/zone
    dans `_unparsedContext` sur 30+ cartes déjà comptées "résolues" (ex. ogn-025-298,
    ogn-291-298, unl-032-219…) — direction confirmée avec l'utilisateur : documenter,
    pas corriger cette session (aurait demandé un concept "position top/bottom" sur
    `ZoneRefNode`, hors scope du fix ciblé).
  - **`sfd-026-221`/`sfd-026a-221` (Rumble, Hotheaded)** — "you may recycle another
    friendly unit to play a Mech from your trash. Reduce its Energy cost by the Might
    of the unit you recycled." Nouveau `ActionEffectNode.costReduction` (schéma 2.68,
    rule 356.4.b) — distinct de `CostModifierNode` car la valeur est un
    `StatRefValueNode` lisant le Might d'un objet lié PAR une étape antérieure de la
    MÊME séquence, pas un compte/montant fixe. Nouvelle méthode
    `SequenceEffectParser::tryParseRecycleThenPlayCostReducedByRecycledMight()` : fusionne
    la 2e phrase (orpheline sinon, le coût ayant déjà été payé au moment où elle
    s'exécuterait séparément) directement dans le nœud `play` de la 1re phrase, en
    posant un vrai `bindingId` sur la cible du coût `recycle`.
  - **`sfd-027-221` (Dunebreaker)** — "If you have two or fewer cards in your hand, I
    enter ready." Nouvelle branche dans `InEffectConditionParser` : `ComparisonConditionNode`
    sur `StatRefValueNode.stat='hand_size'` (déjà dans le schéma, jamais câblé à cette
    phrase) — aucun bump de schéma nécessaire.
  - **`sfd-029-221`/`sfd-029a-221` (Rek'Sai, Breacher)** — "Friendly units played from
    anywhere other than a player's hand have [Accelerate]." Nouveau
    `NamedConditionId 'was_played_from_hand'` (schéma 2.69) utilisé via
    `lacksNamedConditions` (cette carte le NIE) — comble le trou "'other than <zone>'
    comme préposition de négation" documenté depuis longtemps dans le `$comment` de
    `SelectorFilterNode.excludes`. Nouvelle branche dans `TargetPhraseParser` consommant
    "played from anywhere other than a player's hand" comme qualificatif de filtre.
  - **`sfd-036-221` (Lonely Poro) + `unl-221-219`** — "[Deathknell] — If I died alone,
    draw 1." Réutilise TEL QUEL le concept "alone" (rule 741.1, existence négée "no
    other friendly units") déjà construit pour Wielder of Water ("I'm attacking or
    defending alone"), juste au passé ("died" au lieu de "'m") — aucun bump de schéma.
  - **`sfd-050-221`/`sfd-050a-221` (Azir, Ascendant)** — les 2 SEULS diagnostics
    restants sur cette carte après le fix Tideturner d'une session antérieure : "If
    it's equipped" (`ADJECTIVE_STATE_WORDS['attach'] = 'is_equipped'` — "equipped" ET
    "attached" canonicalisent vers le MÊME token 'attach', mappé vers `is_equipped` ici
    faute d'une carte "it's attached" concurrente à cette position exacte — à revisiter
    si une apparaît) et "Use only once per turn" (nouveau `UseRestrictionNode.frequency`,
    schéma 2.70, exactement le "sibling gap" que ce nœud flaggait lui-même dans son
    propre `$comment` depuis sa création à la session 2.59). Reste un trou silencieux
    NON corrigé sur cette carte : "attach one of its Equipment to me" perd son contenu
    dans `_unparsedContext` sans lever de diagnostic (voir §8).
  - **`sfd-054-221`/`sfd-054a-221` (Jax, Unmatched)** — "Each Equipment in your hand has
    [Quick-Draw]." Bug de tokenisation : le Lexer découpe "Quick-Draw" en 3 tokens
    (Word "Quick" + Punctuation "-" + Action "draw", "Draw" seul matchant le verbe
    ordinaire de pioche) plutôt qu'un seul token hyphéné — MAIS la couche appelante
    (`StaticAbilityParser`) strip déjà toute la ponctuation AVANT d'atteindre
    `ModifierGrantParser`, donc même le hyphen a disparu : "Quick" et "Draw" arrivent
    ADJACENTS sans séparateur du tout. Nouvelle méthode
    `ModifierGrantParser::mergeHyphenatedKeywordTokens()` fusionnant deux tokens
    adjacents en un seul si leur jonction `mot1_mot2` est un `KeywordId` connu — 'quick_draw'
    est le SEUL id hyphéné du dictionnaire, donc cette fusion ne matche jamais rien
    d'autre par accident.
  - **`sfd-055-221` (Needlessly Large Yordle)** — "I cost [Energy]2[Calm] less for each
    point you scored from holding this turn." Nouveau `EventCountValueNode` (schéma
    2.71, rule 466.2.b) — un compte d'ÉVÉNEMENTS (`eventId='held'`, scope
    `this_turn`), pas d'OBJETS (`CountValueNode.of` est un `TargetNode`, ne peut pas
    représenter ceci). `CostModifierNode.countedBy` élargi pour accepter les deux.
    Confirmé explicitement par l'utilisateur avant de construire (investissement réel
    pour 1 seule carte).
  - **`sfd-059-221` (Svellsongur)** — "As this is attached to a unit, copy that unit's
    text to this Equipment's effect text for as long as this is attached to it."
    Nouveau `ReferenceNode.role='attached_to'` (schéma 2.72, rule 719 — le Top-Most Card
    qu'un objet Attached référence, une lecture LIVE comme `self`, pas un binding
    Choose) + nouveau `ModifierEffectNode.copyScope='text_only'` (distinct du
    `become_copy_of` existant de Deceiver/Mirror Image, qui copie TOUT l'objet — ici
    seul le texte de règles est copié, Might/coût/type restent ceux de l'Equipment).
    Squelette exact dans `StaticAbilityParser` (aucun sujet ordinaire à parser du tout).
    Confirmé explicitement par l'utilisateur avant de construire.
  - **`sfd-068-221` (Gearhead)** — "Each Equipment attached to me gives double its base
    Might bonus." DEUX concepts nouveaux à la fois, confirmés explicitement par
    l'utilisateur avant de construire : `NamedConditionId 'is_attached_to_me'` (schéma
    2.73 — direction MIROIR de `attached_to` ci-dessus : filtre les objets QUI pointent
    vers self, plutôt que de référencer ce vers quoi self pointe) et
    `ModifierEffectNode.operation='double_attribute'` + `.attribute='might_bonus'`
    (rule 137, un modificateur MULTIPLICATIF ×2 fixe — pas de "multiply by N" générique
    faute d'une 2e carte pour confirmer une généralisation). Squelette exact dans
    `StaticAbilityParser`.
  - **`sfd-071-221` (Breakneck Mech)** — "I enter ready if you control another Mech."
    Le "if" traînant sur un `ReplacementAbilityNode` (motif "enter ready/exhausted, if
    ...") était déjà repéré comme trou dans le docblock de `ReplacementAbilityParser`
    lui-même, citant CETTE carte. Fix trivial : brancher l'`InEffectConditionParser`
    déjà injecté au lieu de construire un `UnresolvedConditionNode` à la main. **Bonus
    gratuit** : a aussi résolu `sfd-094-221`, qui passait par exactement le même chemin
    de code (même classe de bug partagé que "buff" — un fix touchant un point de
    branchement commun profite à toutes les cartes qui y passent, pas seulement la
    carte ciblée).
  - **`sfd-072-221` (Dropboarder)** — "if you control two or more gear, ready me."
    `TargetPhraseParser` ne reconnaissait que la forme numérique "N+" (schéma 2.65)
    pour `determiner='at_least'`, jamais la forme en toutes lettres "N or more" — nouvelle
    branche acceptant les deux formes (chiffre OU `NUMBER_WORDS`) suivies de "or more".
    **Bonus gratuit** : a aussi résolu `sfd-176-221` (Xin Zhao, Vigilant — "two or more
    other units in your base"), qui a en plus révélé un sous-bug distinct (l'exclusion
    "other" après un déterminant `at_least` n'était jamais vérifiée, contrairement à
    `up_to`/`all` qui l'étaient déjà) — corrigé dans la même passe.
  - **Diff avant/après mesuré après CHAQUE fix individuel** (pas seulement en fin de
    session) via `riftbound:ast:generate --show-diagnostics` (corpus entier) +
    `report-unresolved --limit=15` : zéro régression détectée à chaque étape. Compteur
    final : 796 → **817/952** (+21, dont 2 déjà en cours au début de session).
  - **Trois décisions de scope posées explicitement à l'utilisateur cette session**
    (`sfd-055-221`, `sfd-059-221`, `sfd-068-221`) — dans les 3 cas la réponse a été de
    construire plutôt que documenter, contrairement à la discipline par défaut
    "1-2 cartes isolées = documenter" des sessions précédentes. Une 4e proposition
    (généraliser le fix Predict/Reveal aux 30+ cartes touchées par le gap "top N
    cards", voir `sfd-018-221` ci-dessus) a reçu la réponse inverse : isoler, documenter,
    ne pas généraliser cette session.

- **Nouvelle session — suite du scope `sfd-*`/`unl-*` (817 → 825/952, schéma 2.73 →
  2.77).** Confirmé à nouveau explicitement par l'utilisateur en début de session
  ("continue avec sfd-078-221 en suivant l'ordre"). Cartes résolues dans l'ordre :
  - **`sfd-078-221` (Temporal Portal) + `unl-216-219` (The Academy)** — "Give the next
    spell you play this turn [Repeat] equal to its cost." / "give your next spell this
    turn [Repeat] equal to its base cost." Motif déjà repéré comme trou dans le
    `$comment` d'`AdditionalCostAbilityNode` depuis la session où ce nœud a été
    construit ("~4 corpus cards", "GRANTED via a modifier rather than printed"). Trois
    correctifs séparés : (1) `EffectWrapperParser::parseDelayedEffect()` accepte
    désormais un "Give" en tête (jamais géré, la branche "Give <target> <grant>"
    échouait avant même d'atteindre ce code puisque `TargetPhraseParser` n'a aucune
    grammaire "the next X you play this turn") ; (2) la même méthode accepte "your
    next TYPE" en plus de "the next TYPE", et rend "you play" OPTIONNEL (unl-216-219 ne
    l'a pas du tout) ; (3) nouveau `ModifierEffectNode.grantedCost` (schéma 2.74) —
    Repeat/Accelerate déclarent un paramètre "cost" dans `KeywordDictionary.json`, pas
    "number" comme Shield/Deflect/Predict, donc `amount` (un `ValueNode` numérique) ne
    convient pas ; "equal to its cost" devient une référence EN BLOC (`ReferenceNode`,
    pas un `ResourceCostNode` décomposé) vers l'objet dont le coût est copié, car le
    DOMAINE du coût de la carte pas encore jouée est inconnu au moment du parsing.
    Nouvelle méthode `ModifierGrantParser::matchEqualToItsCost()`. "base" canonicalise
    en Zone ('base', le terrain) — collision positionnelle résolue en ne vérifiant ce
    mot qu'immédiatement avant le mot littéral "cost".
  - **`sfd-081-221` (Card Sharp)** — "you and each opponent may play a Gold gear token
    exhausted. For each opponent who did, you play a Gold gear token exhausted."
    Confirmé explicitement par l'utilisateur avant de construire. Nouveau
    `EachPlayerOptionalActionNode` (schéma 2.75) — distinct de `ChooseOptionEffectNode`
    (choix entre options NOMMÉES comme "Cards or Runes") car "may X" n'a aucune option
    nommée, juste accepter/décliner, effectué indépendamment par chaque joueur nommé
    par `chooser` (`role='each_player'` ici). Réutilise `ForEachChoiceEffectNode`
    (`matchingOption='did'`, une valeur sentinelle fixe plutôt qu'un nom d'option
    imprimé) pour compter/itérer les joueurs ayant accepté — pas de nouveau mécanisme
    de comptage. Nouvelle méthode
    `SequenceEffectParser::tryParseEachPlayerOptionalThenForEachWhoDid()`.
  - **`sfd-088-221`/`sfd-088a-221` (Renata Glasc, Mastermind)** — "Use my abilities
    only while I'm at a battlefield." La MÊME restriction rule 377.2.b que "Use this
    ability only while..." (déjà câblée comme étape finale À L'INTÉRIEUR d'un
    `ActivatedAbilityNode` précis), mais ici une phrase autonome restreignant TOUTES
    les habilités de la carte à la fois. Nouveau `PermissionId 'activate_my_abilities'`
    (schéma 2.76), squelette exact dans `StaticAbilityParser`.
  - **`sfd-096-221` (Laurent Bladekeeper) + `sfd-138-221` (Windsinger)** — "Ganking (I
    can move...)" / "Hidden (Hide now...)" IMPRIMÉS SANS CROCHETS dans la donnée
    source (vérifié jusque dans `cards.json` brut ET le `richText`/`accessibilityText`
    d'origine — un vrai défaut de donnée, pas un bug de normalisation de ce projet).
    Seulement 2 cartes sur tout le corpus affectées (recherché systématiquement).
    Plutôt que documenter comme trou de données et abandonner, nouveau chemin dans
    `AbilitySegmenter` reconnaissant un mot-clé NU (sans crochets) quand (a) c'est
    l'unique contenu de la ligne après le retrait du rappel entre parenthèses ET (b)
    `KeywordDictionary.isKnownKeywordId()` le confirme — pas une supposition sur du
    texte libre : les DEUX conditions (forme + dictionnaire fermé) doivent tenir, donc
    aucune phrase ordinaire commençant par un mot qui ressemble à un mot-clé ne peut
    déclencher ceci par accident. `AbilitySegmenter` est une classe FONDAMENTALE (stage
    1, traverse chaque carte) — diff avant/après tout le corpus vérifié malgré
    l'absence de test dédié (`AbilitySegmenterTest` mentionné dans son propre docblock
    n'existe pas dans ce repo).
  - **`sfd-112-221` (Kato the Arm)** — "give a friendly unit my keywords and +Might
    equal to my Might this turn." Confirmé explicitement par l'utilisateur avant de
    construire. Nouveau `copyScope='keywords_only'` (schéma 2.77, troisième valeur
    sœur de `text_only` ajouté pour Svellsongur) + nouvelle méthode
    `ModifierGrantParser::tryParseMyKeywordsAndMightGrant()` reconnaissant le squelette
    exact "my keywords and might equal to my might" et construisant DEUX
    `ModifierEffectNode` (copie des mots-clés + gain de Might dynamique via
    `StatRefValueNode`) plutôt qu'un mécanisme de don composé générique.
  - **Diff avant/après mesuré après CHAQUE fix** (comme la session précédente) : zéro
    régression à chaque étape, y compris pour les deux changements touchant des classes
    partagées/fondamentales (`AbilitySegmenter`, `TargetPhraseParser` déjà touché à la
    session précédente). Compteur final : 817 → **825/952** (+8).
  - **Un trou silencieux annexe repéré en cours de route, non corrigé** :
    `sfd-138-221` (Windsinger) — "return another unit at a battlefield with 3 Might or
    less to its owner's hand" perd "with 3 Might or less" (une comparaison de stat sur
    le filtre de cible, `SelectorFilterNode.statComparisons` existe déjà mais n'est
    câblé nulle part) dans `_unparsedContext` SANS lever de diagnostic — la carte
    compte quand même comme "résolue" (0 diagnostic) avant et après ce fix, donc hors
    du périmètre direct de cette session ; documenté en §8.
  - **Correction de communication** : les questions posées à l'utilisateur via
    `AskUserQuestion` doivent être phrasées ENTIÈREMENT en français (citations
    littérales du texte anglais des cartes exceptées) — une première formulation
    mélangeait du français et de l'anglais, corrigée immédiatement par l'utilisateur.
    Sauvegardé en mémoire persistante pour les sessions futures.

- **Suite immédiate de la même session — 825 → 831/952, schéma 2.77 → 2.80.**
  - **`sfd-141-221`/`sfd-141a-221` (Irelia, Graceful)** — "Your spells that choose me
    cost [Energy]1 or [Rainbow] less." Deux ajouts : (1) `NamedConditionId 'targets_me'`
    (schéma 2.78, rule 355.10 — "choose" est le verbe formel du jeu pour le ciblage),
    câblé comme qualificatif de filtre "that chosen me" dans `TargetPhraseParser`
    (piège découvert en testant : "choose" canonicalise en 'chosen', pas 'choose' —
    vérifié contre le tokenizer réel, pas supposé) ; (2) `CostModifierNode.
    reductionIsChoice` (schéma 2.78) — "or" entre deux symboles de coût signifie une
    réduction ALTERNATIVE (le payeur choisit laquelle appliquer), pas cumulée comme
    Master Yi's "and" — `DynamicCostReductionParser`'s boucle de scan de symboles
    étendue pour accepter "or" entre deux Symbols en plus d'une suite consécutive.
    `StaticAbilityParser` route désormais vers `appliesTo='matching_play_cost'` quand
    le sujet du "cost(s) X less" n'est pas un pronom self (`$subjectMatch['target']
    ['reference'] === null`), pas seulement via la forme "X costs are reduced by Y"
    déjà câblée.
  - **`sfd-149-221`/`sfd-149a-221` (Ezreal, Prodigy)** — "Optional additional costs you
    pay cost [Energy]1 or [Rainbow] less." Nouveau `appliesTo='optional_additional_costs_paid'`
    (schéma 2.79, rule 356.2.b) — réduction universelle de TOUT coût additionnel
    optionnel payé par le contrôleur, sans filtre de type de carte du tout (contrairement
    à `matching_play_cost`). Squelette exact dans `StaticAbilityParser`, délègue
    directement à `costReductionParser` pour la partie "cost X or Y less" déjà
    réutilisable depuis le fix Irelia.
  - **Bug silencieux corpus-wide corrigé au passage** : `ModifierGrantParser::
    tryParseArithmetic` n'avait AUCUNE notion d'une continuation "and KEYWORD" après un
    gain de Might (seulement "to a minimum/maximum of..."/"for each...") — "I have +2
    Might and [Ganking]" perdait silencieusement le don du mot-clé, SANS diagnostic, sur
    **5 cartes** dont 3 déjà comptées "résolues" avant ce fix (`unl-075-219`,
    `unl-047-219`, `unl-108-219` — découvert en creusant `sfd-143-221`/`sfd-143a-221`
    qui présentaient le même motif). Corrigé en détectant "and KEYWORD_CONNU" en fin de
    tokens AVANT d'appeler `tryParseArithmetic`, et en construisant les deux
    `ModifierEffectNode` (arithmétique + `grant_keyword`) séparément plutôt que
    d'essayer de faire gérer les deux formes par une seule méthode.
  - **`sfd-143-221`/`sfd-143a-221` (Sivir, Mercenary)** — "If you've spent at least
    [Rainbow][Rainbow] this turn, I have +2 Might and [Ganking]." Confirmé
    explicitement par l'utilisateur avant de construire. Nouveau `ResourceSpentValueNode`
    (schéma 2.80) — un TOTAL CUMULATIF d'une ressource dépensée ce tour (compte le
    nombre de symboles Rainbow consécutifs après "at least", pas un seul token
    numérique), distinct d'`EventCountValueNode` (compte des ÉVÉNEMENTS discrets, pas
    un montant de ressource) et de `StatRefValueNode` (lit une valeur ACTUELLE, pas un
    cumul par tour). "spent" canonicalise en 'lose' (même alias que "spend a buff"
    déjà noté pour The Boss, vérifié à nouveau contre le tokenizer réel).
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur final de cette session complète : 796 → **831/952** (+35, sur les deux
    tours de travail cumulés).

- **Nouvelle session — suite du scope `sfd-*`/`unl-*` (831 → 851/952, schéma 2.80 →
  2.85).** En arrivant, `sfd-146-221` (Vex, Cheerless) et son bump 2.81/2.82
  (`is_in_combat`, `CostModifierNode.direction`) étaient déjà résolus dans l'arbre de
  travail mais NON committés et non journalisés ici — travail conservé tel quel, pas
  re-vérifié en détail (juste confirmé par `report-unresolved` que `sfd-146-221` ne
  réapparaissait plus). Cartes résolues ensuite, dans l'ordre du rapport :
  - **`sfd-173-221`/`sfd-239-221`/`sfd-239-star-221` (Soraka, Wanderer)** — "If another
    unit you control here would die, if it has less Might than me, instead heal it,
    exhaust it, and recall it." Le pattern `repl_instead_event_effect` (forme "If
    <subject> would <event>, instead <effect>") était documenté comme NON géré depuis
    la création de `ReplacementAbilityParser`. Nouvelle méthode
    `tryParseWouldDieConditionalInsteadHealExhaustRecall()` (skeleton EXACT, comme
    `tryParseBuffedWouldDieCostGatedRecall`/The Boss avant elle) — réutilise le même
    encodage `StaticAbilityNode` + `WouldInsteadEffectNode` plutôt que
    `ReplacementAbilityNode` (l'enum `EventId` de `TriggerNode` n'a pas d'événement
    "mourrait" hypothétique, seulement des événements RÉELLEMENT survenus). Nouveau
    `WouldInsteadEffectNode.condition` (schéma 2.83, requis, nullable) — le nœud n'avait
    aucune place pour un qualificatif embarqué avant ; les 2 sites de construction
    existants (The Boss ici, et `EffectWrapperParser::parseWouldInsteadEffect` pour "The
    next time... would...") mis à jour avec `condition: null`.
  - **`sfd-175-221` (Undertitan)** — "As I'm revealed from your deck, [Add] Energy2."
    Rule 709... pardon, rule 424.1.a.1 : "the act of being Revealed" est référençable
    par une carte elle-même. `AbilityShapeClassifier` routait tout "As X," vers Static
    (branche déjà existante pour "While/As <condition>, <replacement>"/conditions
    passives) — nouvelle branche EXACTE (`as i'm reveal from your main deck`) routant
    vers Triggered à la place, puisque c'est un événement discret, pas une condition
    continue. `TriggerClauseParser::tryParseRevealedFromDeckTrigger()` (même patron que
    `tryParseSeenWhileLookingTrigger`, juste amorcé par "As" au lieu de "When") construit
    `events: ['reveal']`, `reference: {role: self}`. "from your deck" consommé sans
    représentation dédiée (même convention que "here").
  - **`sfd-180-221`/`sfd-180a-221` (Fiora, Worthy) + `sfd-205-221`/`sfd-251-221` (Grand
    Duelist)** — "When a unit you control becomes [Mighty], ..." Rule 709 définit
    formellement "becomes Mighty" comme la transition Might <5 → Might ≥5, un événement
    NOMMÉ par la règle elle-même, distinct du prédicat continu `is_mighty` (rule 706).
    Nouveau `EventId 'became_mighty'` (schéma 2.84) + entrée `TriggerVerbMap::PHRASES`
    (`'become mighty' => ['became_mighty']`) — 4 cartes résolues d'un coup (2 texte
    partagés en double-print).
  - **`sfd-184-221` (Relentless Pursuit)** — "Move a friendly unit. You may attach an
    Equipment with the same controller to it. This turn, that unit has "When I conquer,
    you may move me to my base."" Trois correctifs distincts :
    1. **Nouveau mécanisme "grant d'une habileté Triggered complète mi-effet"** — le
       mécanisme `grant_ability` existant (schéma, `StaticAbilityParser`) ne gérait que
       le cas Activated (COÛT:EFFET, un deux-points comme marqueur). Nouvelle méthode
       `EffectWrapperParser::tryParseGrantedTriggeredAbility()`, appelée en tout premier
       dès que le premier mot non-ponctuation vaut "have" (jamais atteint autrement à ce
       niveau) — reconstruit un vrai `TriggeredAbilityNode` en réutilisant
       `TriggerClauseParser` + son propre `parse()` récursivement, exactement les deux
       mêmes briques qu'`AstAssembler` utilise pour une habileté Triggered top-level.
       Nouvelle méthode publique `TriggerClauseParser::parseInline()` — nécessaire car
       `SequenceEffectParser::parseWithPossiblePronounSubject()` (le chemin emprunté ici,
       sujet pronom "that unit") strip TOUTE la ponctuation AVANT d'appeler
       `EffectWrapperParser::parse()`, contrairement à l'appelant top-level
       d'`AstAssembler` qui passe des tokens ponctués intacts — la virgule attendue par
       `parse()` pour séparer trigger/effet n'existe donc plus à ce niveau ;
       `parseInline()` retrouve la même frontière via le nombre de mots consommés par
       sujet+verbe plutôt que via une virgule.
    2. **"that unit" comme sujet d'effet** — `EffectSubjectParser` ne reconnaissait
       "that PLAYER" que pour un joueur, jamais "that OBJECT-TYPE" pour un objet lié
       (21 cartes du corpus utilisent cette forme). Nouvelle branche
       `role: 'target_binding'`, symétrique à "it"/"them".
    3. **Bug silencieux corpus-wide `move ... to <zone>`** : `ActionEffectParser` ne
       capturait JAMAIS de destination pour l'effet `move` (le bloc `fromZone`/`toZone`
       n'était câblé que pour `play`/`return`) — 18 cartes du corpus perdaient
       silencieusement "to (my/your/its/their) base/hand/..." dans `_unparsedContext`
       SANS diagnostic. `move` ajouté au même bloc, + gestion des déterminants
       "my/your/its/their" (absents de `ZONE_TRAILER_DETERMINERS`, qui ne couvre que
       "your/the/a/an/any/that/their" au sens ZONE, pas OWNER) : "my"/"your" →
       `owner: {role: controller}` (le contrôleur de l'HABILETÉ, pas de l'objet déplacé —
       confirmé par sfd-109-221 "move an enemy gear to YOUR base") ; "its"/"their" →
       `owner: {role: controller_of_binding}` sur la cible déplacée elle-même (bindingId
       assigné à la demande, même patron que la branche `return`'s owner's-hand
       existante).
  - **`sfd-189-221`/`sfd-244-221` (Fire Below the Mountain)** — "Use only to play gear or
    use gear abilities." Extension du mécanisme `UseRestrictionNode` existant (schéma
    2.59) : nouveau `action: 'activate_ability'` dans `purposes[]` (schéma 2.85) en plus
    de `'play'` — cette carte a DEUX purposes à la fois plutôt qu'un seul. Nouvelle
    branche dans `AstAssembler::extractUseRestriction()`, vérifiée AVANT la branche
    simple à 4 mots (aucune collision : tailles de tableau différentes).
  - **Diff avant/après mesuré après CHAQUE fix** (corpus complet, `--show-diagnostics`
    sans `--card-id` + `report-unresolved --format=json --limit=1000`) : zéro
    régression à chaque étape, uniquement les fichiers ciblés disparaissent du rapport.
    Compteur : 831 → **851/952** (dont sfd-146-221 déjà résolu en arrivant, non recompté
    ici).

- **Suite immédiate de la même session — 851 → 856/952, schéma 2.85 → 2.88.**
  - **`sfd-197-221`/`sfd-247-221` (Emperor of the Sands)** — "Your Sand Soldiers have
    [Weaponmaster]." / "Sand Soldiers you play have [Weaponmaster]." + "Use only if
    you've played an Equipment this turn." Quatre correctifs distincts, tous des trous
    de dictionnaire/grammaire plutôt que des cas particuliers : (1) tag `"Sand Soldier"`
    manquant dans `TagDictionary.json` (le token créé par la MÊME carte utilisait déjà ce
    nom, juste jamais enregistré comme tag filtrable) ; (2) le lookup de tag à DEUX MOTS
    ne gérait pas le pluriel du second mot ("Soldiers" vs "Soldier" enregistré) —
    corrigé dans `TargetPhraseParser` avec un rtrim symétrique au cas un-mot déjà
    existant ; (3) nouveau branchement pour un sujet TAG NU sans déterminant du tout
    ("Sand Soldiers you play have...", jamais géré — seul le cas bare OBJECT_TYPE_WORDS
    l'était) ; (4) `you play` ajouté comme qualificatif contrôleur-impliquant, symétrique
    à `you control` déjà câblé. Nouveau `UseRestrictionNode.condition` (schéma 2.86,
    optionnel) réutilisant `EventOccurredConditionNode` (déjà construit pour "if a unit
    has died this turn", jamais branché depuis `AstAssembler::extractUseRestriction`) —
    seul le squelette "you've played a/an TYPE this turn" est reconnu ; "Equipment" est
    codé en dur comme TAG (pas de lookup de tag disponible dans `AstAssembler`).
  - **`sfd-209-221` (Forgotten Monument)** — "Players can't score here until their third
    turn." Nouveau sujet bare "Players"/"player" dans `TargetPhraseParser` (retour
    anticipé vers `role: 'each_player'`, aucun filtre à construire pour un sujet
    JOUEUR). Nouveau `PermissionId 'score'` (schéma 2.87, rule 462/463 — l'action
    Scoring nue, distincte de `score_points` déjà existant qui exige le mot "points"
    après). **Piège évité** : le match de `PermissionModifierParser` est un match de
    PRÉFIXE (`array_slice($words,0,$n)===$phrase`) — matcher juste "score" et retourner
    `duration: permanent` aurait SILENCIEUSEMENT perdu "until their third turn" (une
    vraie carte "peut ne jamais scorer" transformée en "ne peut jamais scorer, point
    final" — bien pire que la classe habituelle de perte "location qualifier"). Nouveau
    `DurationNode.kind = 'until_turn'` + champ `ordinal` (schéma 2.88) construit
    explicitement pour ce trailer plutôt que de laisser `duration` par défaut à
    `permanent`.
  - **`sfd-207-221` (Emperor's Dais)** — "When you conquer here, you may pay [E]1 and
    return a unit you control here to its owner's hand. If you do, play a 2 Might Sand
    Soldier unit token here." `RecallCostNode` existait déjà dans le schéma (construit
    pour Legion Quartermaster sfd-044-221) mais explicitement PAS câblé dans
    `CostClauseParser` partagé — son propre `$comment` avertit qu'un branchement
    généraliste de "return"/"recall" comme verbe de coût CASSE le motif bien plus
    fréquent "Return it to its owner's hand instead of..." (une phrase d'EFFET normale,
    pas un coût), régression mesurée +24 à l'époque. Câblé ici de façon volontairement
    ÉTROITE : uniquement à l'intérieur de la branche déjà gardée "SYMBOL suivi de 'and
    VERBE'" (la même qui gère déjà "pay [rune] and exhaust"), jamais dans
    l'aiguillage général des verbes de coût — donc aucun risque de raviver la
    régression déjà mesurée. Diff avant/après : zéro régression, y compris sur
    `sfd-044-221` lui-même (toujours identique, pas construit via ce chemin).
  - **Trou annexe repéré en creusant `sfd-044-221` (Legion Quartermaster), NON
    corrigé** : cette carte "résout" déjà avec 0 diagnostic, mais via une
    misclassification — "As an additional cost to play me, return a friendly gear to
    its owner's hand." (un coût PUR, sans conséquence séparée) produit un
    `StaticAbilityNode` dont le `modifier` est une simple `ActionEffectNode(return)`,
    au lieu d'un `AdditionalCostAbilityNode`. Schema-légal (l'union `EffectNode` de
    `StaticAbilityNode.modifier` inclut `ActionEffectNode`) mais sémantiquement FAUX —
    même classe "0 diagnostic mais faux" que d'habitude, découverte incidemment, pas
    dans le périmètre de ce fix ciblé sur `sfd-207-221`.
  - **Tag `"Gold"` ajouté à `TagDictionary.json`** (même trou que "Sand Soldier" —
    utilisé par le token créé, jamais enregistré) en creusant `sfd-201-221`/
    `sfd-249-221` (Chem-Baroness) : a débloqué le SUJET de la 2e habileté ("your Gold
    [ADD]...") mais PAS la carte entière — voir §8, nouveau concept "amplificateur de
    montant de ressource" non construit.
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur : 851 → **856/952**.
  - **Deux cartes de battlefield laissées de côté délibérément** (`sfd-211-221` Marai
    Spire — "friendly [Repeat] costs cost [E]1 less", réduction du coût additionnel du
    mot-clé Repeat, pas du coût de jeu d'une carte ; `sfd-213-221` Ornn's Forge — "the
    first friendly non-token gear played each turn costs [E]1 less", réduction limitée
    à la PREMIÈRE occurrence par tour) — chacune 1 seule carte du corpus, chacune un
    concept nouveau réel non trivial, non proposées explicitement à l'utilisateur cette
    fois (session déjà longue) ; documentées ci-dessous plutôt que construites, à
    reprendre en priorité si l'utilisateur confirme l'investissement.

- **Suite immédiate — 856 → 858/952, schéma 2.88 → 2.89, sur demande explicite de
  l'utilisateur ("continue sur sfd-199-221").**
  - **`sfd-199-221`/`sfd-248-221` (Prodigal Explorer)** — "Use only if you've chosen
    enemy units and/or gear twice this turn with spells or unit abilities." Le shape
    `UseRestrictionNode.condition` le plus complexe rencontré jusqu'ici — trois
    dimensions à la fois : (1) TYPE/CONTRÔLEUR de l'objet choisi ("enemy units and/or
    gear" → `filter.cardTypeIds=['unit','gear']`, lecture inclusive : l'un OU l'autre
    OU les deux suffisent, cohérente avec "and/or") ; (2) un COMPTE minimum plutôt
    qu'une simple existence ("twice" → nouveau champ `EventOccurredConditionNode.count`,
    schéma 2.89 — ce nœud ne représentait jusqu'ici que "au moins un", jamais un seuil
    explicite) ; (3) la SOURCE de l'événement plutôt que l'objet affecté ("with spells
    or unit abilities" → nouveau champ `EventOccurredConditionNode.sourceCardTypeIds`,
    schéma 2.89 — aucun champ existant ne représentait "quel TYPE d'objet a PROVOQUÉ
    l'événement", seulement "sur quel objet l'événement est arrivé"). Réutilise
    l'`EventId 'chosen'` déjà existant (rule 355.10) plutôt qu'un nouveau nœud dédié —
    les deux nouveaux champs sont optionnels/nullables, donc les 2 sites de
    construction préexistants (Spoils of War, Towering Pairofant) n'ont eu besoin que
    d'ajouter `count: null, sourceCardTypeIds: null` pour rester valides. Skeleton
    EXACT (même discipline que les autres cas à 1-2 cartes de cette session) — "and/or"
    se tokenise en DEUX tokens Connector séparés ("and" puis "or"), le "/" ne portant
    aucun token propre.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 856 → **858/952**.
  - **Suite immédiate, cartes `unl-*`** — **`unl-004-219`/`unl-089-219`/`unl-089a-219`
    (Prepared Neophyte, Jhin, Meticulous Killer)** : "If you've spent [E]4 or more TO
    PLAY A SPELL this turn, ..." Nouveau `ResourceSpentValueNode.activityCardTypeIds`
    (schéma 2.90) — le nœud (construit pour Sivir) ne comptait jusqu'ici qu'un total
    NON scopé ; ici la dépense doit spécifiquement avoir eu lieu EN JOUANT une carte du
    type donné. **`unl-005-219` (Revna the Lorekeeper) + 4 sœurs** : "When you play a
    spell, if you spent [E]4 or more, ..." — même comparaison mais SANS "this turn" ni
    clause d'activité, les deux étant déjà implicites du trigger "When you play a
    spell," englobant. Réutiliser `scope: 'this_turn'` (cumulatif) aurait été
    **sémantiquement faux** ici (un joueur ayant dépensé en dessous du seuil sur CETTE
    carte pourrait quand même satisfaire la condition via une dépense antérieure non
    liée le même tour) — nouveau `scope: 'triggering_play'` (schéma 2.91) au lieu de
    réutiliser l'existant. Seul `unl-005-219` entièrement résolu par ce fix ; les 4
    autres cartes partageant ce texte butent sur un SECOND problème distinct (voir §8 :
    `unl-211-219` a un classifieur cassé pour "While X, when Y," ; `unl-181/226/226-star
    -219` (Virtuoso) ont une seconde condition "if there are four spells banished with
    me" nécessitant un concept "Linked Abilities" (rule 393) non construit).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 858 → **862/952**.
  - **`unl-016-219` (Scorchclaw) / `unl-035-219` (Monch) — correctif de PRÉCISION,
    compteur inchangé.** "[Level 3][>] I have +1 Might and enter ready." /
    "...I cost [E]2 less and enter ready." `AbilityShapeClassifier` classifiait ces
    deux cartes en Replacement à tort : son scan "entered_board suivi de ready/exhaust"
    ne s'arrêtait qu'à la ponctuation, jamais à "and" — trouvait "enter ready" plus loin
    dans la phrase alors que le VRAI verbe de la phrase est "have"/"cost" (un grant
    Static composé, "and enter ready" n'étant que la SECONDE moitié). Corrigé (les DEUX
    boucles de scan du classifieur, la nue et celle après une condition "While/As/If"
    en tête) en arrêtant aussi sur "and" — vérifié : aucune carte du corpus n'a de
    SUJET multi-mots joint par "and" avant "enter ready" (seul le cas "compound
    predicate" existe). **Mais** une fois reclassifiées en Static, `ModifierGrantParser`
    et `DynamicCostReductionParser` acceptaient TOUS DEUX silencieusement le grant
    principal ("+1 Might" / "cost [E]2 less") en ignorant purement et simplement le
    "and enter ready" qui suivait (AUCUN diagnostic) — la carte serait passée de
    "honnêtement non résolue" à "faussement résolue", perdant l'info "entre en jeu prêt"
    sans laisser de trace. Les deux parseurs bloquent maintenant EXPLICITEMENT sur ce
    trailer précis (`return null`, retombe sur le chemin honnête `unresolved` avec le
    texte complet) plutôt que de le construire (aucun nœud du schéma ne représente
    "override continu de l'état d'entrée par défaut" — voir §8). **Piège découvert en
    testant** : un premier `return null` générique dans `DynamicCostReductionParser`
    ("si un reliquat quelconque existe, refuser") a régressé 6 cartes qui toléraient
    déjà un reliquat légitime non entièrement compris (Battering Ram, Master Yi
    Unstoppable...) — retiré, remplacé par un match EXACT du seul trailer visé.

- **RÉSOLU cette session — `unl-016-219` (Scorchclaw) / `unl-035-219` (Monch), sur
  demande explicite ("continue sur unl-016-219"). 881 → 883/952.** Le concept
  "override continu de l'état d'entrée par défaut" que le bail-out ci-dessus
  documentait comme absent du schéma a été construit, SANS ajouter de nouveau nœud :
  plutôt qu'un troisième schéma concept, le "and enter ready/exhausted" final devient
  un DEUXIÈME `AbilityNode` de niveau supérieur (`ReplacementAbilityNode`, la même
  forme que `ReplacementAbilityParser` construit déjà pour "I enter ready." en
  autonome), partageant la MÊME condition que la Static ability principale — une
  restructuration de `KeywordAbilityResolver`/`AstAssembler` plutôt qu'un nouveau
  concept de schéma, la seconde option que le gap documenté avait elle-même
  envisagée.
  - **`ModifierGrantParser::parse()`** : au lieu de `return null` sur le trailer "and
    enter ready/exhausted" (l'ancien bail-out), le détecte et le retire AVANT
    `tryParseArithmetic` (même mécanisme que le trailing "and KEYWORD" déjà existant
    pour "have +2 Might and [Ganking]"), puis ajoute une entrée marqueur
    `['kind' => 'entry_state', 'effectId' => ...]` en dernière position de la liste
    retournée au lieu d'un second `'modifier'`.
  - **`DynamicCostReductionParser::parse()`** : même principe côté "I cost X less" —
    au lieu de `return null`, retourne le `CostModifierNode` complet avec une clé
    interne `_companionEntryStateEffectId` (jamais exposée dans la sortie finale,
    retirée par l'appelant).
  - **`StaticAbilityParser`** : aux deux sites d'appel ("have" → `grantParser`, "cost
    X less" → `costReductionParser`), extrait le marqueur/la clé interne et l'expose
    comme `_companionReplacement` (`{effectId, target}`) sur le `StaticAbilityNode`
    retourné — toujours une clé interne, jamais un champ du schéma.
  - **`KeywordAbilityResolver::buildDependentStatic`** : pour le cas Level/Legion
    (Scorchclaw), le trailer "I have +1 Might and enter ready" n'a PAS de condition
    "if" à lui — la condition pertinente pour le companion Replacement est celle du
    Level/Legion lui-même (`$condition`, XP >= N), pas celle (absente) que
    `StaticAbilityParser::parse()` aurait résolue en interne. Récupère le résultat
    complet de `staticParser->parse()` (au lieu de n'en garder que `['modifier']`
    comme avant) pour faire suivre `_companionReplacement` jusqu'à l'appelant.
  - **`AstAssembler::assemble()`** : point d'expansion UNIQUE (les deux chemins,
    top-level via `buildStaticAbility` et Level/Legion via `KeywordAbilityResolver`,
    convergent ici) — après chaque `buildAbilityNode()`, si `_companionReplacement`
    est présent, retire la clé (jamais dans la sortie finale) et ajoute une SECONDE
    entrée à `$abilities` via la nouvelle méthode `buildEntryStateReplacement($condition,
    $target, $effectId)`, qui construit le `ReplacementAbilityNode` en réutilisant
    EXACTEMENT la même forme que `ReplacementAbilityParser` (watchedEvent sur
    `entered_board`, `filters=[$condition]`) — narrowé au cas sujet=self uniquement
    (les deux cartes du corpus sont "I have.../I cost...", pas de sujet filtré non-self
    évidencé).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 881 → **883/952**.

- **RÉSOLU cette session — `unl-020-219` (Dancing Grenade), sur demande explicite
  ("continue sur unl-020-219"). 883 → 884/952.** "Deal 2 to a unit. Its controller
  may play this spell again for [Rainbow]. If they do, this deals 1 additional Bonus
  Damage for each time this spell has dealt damage this turn." Deux sous-problèmes
  distincts, tous les deux résolus SANS bump de `schemaVersion` (aucun nouveau nœud
  ni champ requis — seulement de nouveaux sites de construction PHP pour des concepts
  déjà dans le schéma) :
  - **"If THEY do,"** — `SequenceEffectParser::isIfYouDo()` (utilisée par le merge
    "you may X. If you do, Y." -> UN SEUL `cost_gated`) ne reconnaissait que le
    pronom "you" littéralement. Ici le coût optionnel est payé par "its controller"
    (le contrôleur de l'UNITÉ CIBLÉE, pas forcément le joueur qui contrôle le sort),
    d'où "If THEY do,". Mais la phrase 2 ("Its controller may play this spell again
    for [Rainbow].") était en fait DÉJÀ résolue à part entière comme un `cost_gated`
    complet et autonome (via `parseWithPossiblePronounSubject` ->
    `EffectWrapperParser::tryParsePlayForCost`, coût et effet dans LA MÊME phrase,
    ordre inversé — pas le merge "phrase 1 = coût, phrase 2 = effet" habituel). "If
    they do, <effet>" est donc une TROISIÈME phrase dont l'effet doit s'ajouter au
    'then' du `cost_gated` DÉJÀ construit (un second step, pas un nouveau step
    top-level 'conditional' avec `condition="they do"` — qui n'est de toute façon pas
    une vraie condition de règles, juste le vocabulaire interne de ce pipeline pour
    "le coût optionnel précédent a été payé"). Nouvelle méthode
    `isIfPronounDo()` (généralise `isIfYouDo` à "you"/"they"/"it") + nouveau bloc de
    fusion après `parseWithPossiblePronounSubject` dans la boucle principale : si le
    step qui vient d'être construit est déjà un `cost_gated` ET que la phrase
    suivante est "If <pronom> do,", son `then` devient un `sequence` des DEUX effets.
  - **"this deals 1 additional Bonus Damage for each time this spell has dealt
    damage this turn"** — un octroi Bonus Damage (rule 712-715) PONCTUEL sur un objet
    SPÉCIFIQUE ("this"), pas une grant Static continue (`BonusDamageModifierNode`,
    catégorie-large) : réutilise `ModifierEffectNode.attribute='bonus_damage'`, le
    MÊME mécanisme déjà câblé pour "The next spell you play this turn deals 1 Bonus
    Damage" (Ravenborn Tome), avec un montant DYNAMIQUE au lieu d'un nombre imprimé.
    "for each time X has dealt damage this turn" est un COMPTE D'ÉVÉNEMENTS
    (`EventCountValueNode`, `eventId='deal_damage'`), pas un compte d'objets
    (`isLeadingForEach`'s propre commentaire, écrit lors d'une session antérieure,
    avait déjà anticipé ce cas exact sans le construire). Le "this spell" interne
    compte les événements SOURCÉS PAR CETTE MÊME CARTE — `EventCountValueNode.of`
    (jusqu'ici documenté comme "le JOUEUR dont on compte les occurrences",
    role=controller pour Needlessly Large Yordle) accepte déjà `role='self'` SANS
    aucun changement de schéma (`ReferenceNode.role` l'a toujours inclus
    génériquement) — seulement une clarification du `$comment` pour documenter le
    double usage joueur/objet. Nouvelle méthode
    `tryParseDealsAdditionalBonusDamageForEachTime()` dans `EffectWrapperParser`,
    squelette EXACT (1 seule carte du corpus) — voit encore le "this" en tête (le
    seul branchement de cette classe où le pronom-sujet n'a PAS déjà été retiré par
    l'appelant : `EffectSubjectParser` ne reconnaît pas "this" comme sujet du tout,
    seulement "it"/"they"/"its X").
  - **Diff avant/après mesuré** : zéro régression. Compteur : 883 → **884/952**.

- **RÉSOLU cette session — `unl-051-219`/`unl-051a-219` (Ivern, Nurturer), sur demande
  explicite ("continue sur unl-051-219"). 884 → 887/952 (+3, `unl-192-219` Alpha
  Strike résolue en bonus par le même fix partagé).** "...Recycle the rest. Then if
  you revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit." Deux
  sous-problèmes, aucun bump de `schemaVersion` (nouveaux sites de construction PHP
  uniquement) :
  - **"if you revealed a Bird, Cat, Dog, or Poro,"** — nouveau branchement dans
    `InEffectConditionParser` : "you revealed X" -> `EventOccurredConditionNode`
    (`eventId='reveal'`, déjà dans `EventId` depuis Void Hatchling schéma 2.67),
    délègue le TAIL "a Bird, Cat, Dog, or Poro" directement à
    `TargetPhraseParser::parse()` — vérifié en isolation (script scratch instanciant
    la vraie classe) que cette liste de tags jointe par virgules/or SANS mot de type
    de carte trailing ("units") est déjà l'exemple ILLUSTRÉ dans le propre docblock
    de cette méthode, jamais construit avec ce genre d'exemple avant. `tags` en
    array = sémantique OR (même convention que `cardTypeIds`).
  - **"do this:" comme séparateur condition/effet** — `splitAtFirstComma` (utilisé
    par les deux branches `isEmbeddedIf`/`isLeadingForEach`) coupait à la PREMIÈRE
    virgule rencontrée, qui ici tombe À L'INTÉRIEUR de la liste de tags elle-même
    ("if you revealed a Bird," ',' Cat, Dog, or Poro, do this: ...") — tronquant la
    condition à "you revealed a Bird" et perdant ", Cat, Dog, or Poro" (silencieusement
    absorbé dans le 'then', qui devenait donc lui-même incompréhensible). Nouvelle
    méthode `splitAtDoThisOrFirstComma()` : cherche explicitement le triplet de tokens
    "do"/"this"/":" (vocabulaire PROPRE À CE PIPELINE pour introduire un effet, jamais
    une grammaire de règles) avant de retomber sur le comportement `splitAtFirstComma`
    d'origine si absent — partagée par les deux branches, ce qui a aussi débloqué
    `unl-192-219` (Alpha Strike : "for each unit this kills, do this: Gain 1 XP.")
    SANS action explicite dessus, en bonus, zéro régression mesurée.
  - **2 sous-problèmes SILENCIEUX restent sur `unl-051-219`/`unl-051a-219` malgré 0
    diagnostic** (sélection partitive "from among them" + complément "the rest") —
    voir §8, PAS corrigés cette session (n'ont jamais levé de diagnostic, donc hors
    du périmètre de ce fix ciblé).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 884 → **887/952**.

- **RÉSOLU cette session — `unl-073-219` (Deadly Flourish), sur demande explicite
  ("continue sur unl-073-219"). 887 → 888/952.** "Deal 3 to an enemy unit. When IT
  dies this turn, play a Gold gear token exhausted." Nouveau champ
  `DelayedEffectNode.boundTo` (schéma 2.101, `filter` élargi en nullable en
  contrepartie — exactement un des deux non-null). Tous les `DelayedEffectNode`
  précédents (Ravenborn Tome, Sun Disc, Temporal Portal, Confront, Imperial Decree)
  regardent une CATÉGORIE de futurs objets via `filter` (aucun objet concret n'existe
  encore au moment de la résolution — "the next spell you play this turn"). Ici "it"
  réfère au MÊME objet déjà ciblé par un step antérieur du même effet (l'unité qui
  vient de subir les dégâts) — un `filter` aurait été sémantiquement FAUX (se
  déclencherait aussi si une AUTRE unité ennemie meurt ce tour pour une raison sans
  rapport, ce que "it" exclut explicitement). `boundTo` porte une référence
  `target_binding` DANGLING (`targetBindingId: null`) — pas besoin de câblage
  supplémentaire : la passe de post-traitement déjà existante de
  `SequenceEffectParser` (`fillDanglingTargetBindings`, qui résout déjà "it"/"its"
  ailleurs) parcourt tout l'arbre construit RÉCURSIVEMENT et l'a comblée
  automatiquement en `binding_1`, vérifié dans le JSON généré. Nouvelle méthode
  `parseWhenBoundDiesDelayedEffect()` dans `EffectWrapperParser`, essayée AVANT les
  deux branches sœurs déjà existantes (`parseWhenTakesDamageDelayedEffect`/
  `parseWhenPlayedDelayedEffect`) pour que "it"/"that" comme sujet nu (pas un mot de
  type filtrable) ne tombe pas dedans et échoue. Squelette EXACT, narrowé à l'événement
  "dies" uniquement (1 seule carte du corpus avec ce motif "when it/that <event> this
  turn"). Les 4 sites de construction PHP préexistants de `DelayedEffectNode` mis à
  jour avec `boundTo: null` (nouveau champ requis).
  - **Diff avant/après mesuré** : zéro régression. Compteur : 887 → **888/952**.

  - **`unl-018-219` (Yeti Brawler) + `unl-187-219`/`unl-229-219`/`unl-229-star-219`
    (Piltover Enforcer) + `unl-217-219` (Trapping Grounds)** — "if you assigned 3 or
    more excess damage" SANS "to <cible>" du tout. `ExcessDamageValueNode.to` élargi en
    nullable (schéma 2.92) — c'est en fait la forme MAJORITAIRE du corpus (5 cartes sur
    6), Tryndamere ("to enemy units") étant l'unique carte à nommer une cible. 5 cartes
    résolues d'un coup.
  - **`unl-037-219` (Shadow Watcher)** — "If a friendly unit died DURING YOUR BEGINNING
    PHASE this turn, I enter ready." Nouveau champ `EventOccurredConditionNode.phase`
    (schéma 2.93, vocabulaire fermé à 3 valeurs `beginning`/`awaken`/`draw`, réutilisant
    le même mapping que `PhaseTriggerParser::PHASE_EVENT_MAP` sans le partager
    directement — celui-ci est privé et clé sur des EventId, pas sur cet enum `phase`).
    `unl-174-219` (Shard of Undoing, trou déjà documenté depuis une session antérieure)
    a besoin du MÊME concept mais sur `OrdinalOccurrenceConditionNode` (un filtre de
    trigger, pas une condition embarquée) — pas câblé là, voir §8.
  - **`unl-020-219` (Dancing Grenade), sur demande explicite ("continue sur
    unl-020-219") — AMÉLIORÉE mais toujours non résolue, 2 des 3 sous-problèmes
    corrigés.** "Deal 2 to a unit. Its controller may play this spell again for
    [Rainbow]. If they do, this deals 1 additional Bonus Damage for each time this
    spell has dealt damage this turn."
    1. **"Its controller may play this spell again for [Rainbow]"** résolu :
       `EffectWrapperParser::tryParsePlayForCost()` (déjà construit pour "you may play
       me for Rainbow", Nocturne) élargi pour accepter "play this spell again for
       SYMBOL" en plus de "play me for SYMBOL" (même lecture self, juste épelée
       différemment).
    2. **"Its controller" comme ACTEUR (pas le contrôleur par défaut)** résolu : (a)
       `SequenceEffectParser::parseWithPossiblePronounSubject()` propageait déjà le
       sujet-pronom stripé vers `ActionEffectNode.source` pour un effet `action`/
       `modifier` nu, mais PAS pour un effet enveloppé `optional`/`cost_gated` (trou
       documenté explicitement dans son propre commentaire) — élargi pour les DEUX
       formes d'enveloppe. (b) `SequenceEffectParser::fillDanglingTargetBindings()` ne
       remplissait que le rôle `target_binding`, jamais `controller_of_binding`/
       `owner_of_binding` (qui partagent exactement la même forme `role`+
       `targetBindingId` par la propre description de `ReferenceNode`) — élargi aux
       trois rôles. Résultat : `source: {role: controller_of_binding, targetBindingId:
       binding_1}` correctement lié à la cible de "Deal 2 to a unit" du step 1.
       **Bonus découvert en vérifiant l'absence de régression** : 2 autres cartes déjà
       "résolues" (`ogn-213-298`, `sfd-005-221`) avaient aussi un `targetBindingId`
       DANGLANT sur ce même rôle, maintenant correctement rempli — même classe
       silencieuse que d'habitude, corrigée en passant par le même fix générique.
    3. **"If they do, this deals 1 additional Bonus Damage for each time this spell
       has dealt damage this turn" — NON résolu, laissé délibérément.** Vérifié contre
       le rulebook (rule 713 : "Bonus Damage is an intrinsic property that can be
       GRANTED TO Deal actions" — ce n'est jamais une action autonome, toujours un
       amendement d'un Deal EN COURS). "if they do" ici signifie "si la RELECTURE du
       sort a eu lieu", et le Bonus Damage s'applique à l'action Deal 2 REJOUÉE par
       cette relecture — un amendement récursif à une ré-exécution du sort lui-même,
       que l'architecture actuelle (séquence linéaire d'étapes) ne peut pas exprimer
       sans un vrai nouveau concept de "rattachement à l'instance Deal en cours de
       relecture". Bâtir une approximation (une action `deal_damage` autonome) aurait
       été un GUESS non conforme à la règle citée — délibérément non fait plutôt que
       deviner. `EventCountValueNode(eventId='deal_damage', of={role:'self'},
       scope='this_turn')` couvrirait bien le compte auto-référentiel SI le mécanisme
       de rattachement existait — la seule pièce manquante est ce rattachement.
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur : 862 → **868/952** (unl-020-219 non comptée, reste non résolue).

- **Suite immédiate, sur demande explicite ("continue sur unl-042-219" puis
  suivantes) — 868 → 871/952, schéma 2.93 → 2.94.**
  - **`unl-042-219` (Back Off)** — "If you played this from your hand, draw 1." La
    forme POSITIVE du `NamedConditionId 'was_played_from_hand'` déjà construit (schéma
    2.69, Rek'Sai Breacher) pour sa lecture NÉGATIVE ("played from anywhere OTHER THAN
    a player's hand" via `lacksNamedConditions`) — aucun nouveau schéma nécessaire,
    juste un second site de construction dans `InEffectConditionParser` pour la forme
    positive nue sur soi-même.
  - **`unl-049-219` (Honeyfruit)** — "[Level 6][>] [Reaction] :rb_exhaust:: [Add]
    [E]1[Rainbow]. (Use this ability only while you have 6+ XP.)" Le "cas bizarre du
    corpus" explicitement flaggé comme non géré depuis la construction de
    `KeywordAbilityResolver::buildDependentStatic` : un trailer Level/Legion de FORME
    ACTIVATED (colon cost:effect), que `StaticAbilityNode.modifier` ne peut pas
    représenter du tout (son union n'a pas de variante Activated). Le texte de rappel
    donne lui-même la bonne représentation, quasiment mot pour mot : rule 377.2.b cite
    littéralement "Use this ability only while I'm at a battlefield" comme exemple
    canonique — nouveau `KeywordAbilityResolver::buildDependentAbility()` : essaie
    D'ABORD de construire un `ActivatedAbilityNode` top-level (pas un wrapper Static)
    avec `useRestriction.condition` = la comparaison XP du Level (réutilise
    `UseRestrictionNode.condition`, schéma 2.86), retombe sur `buildDependentStatic`
    sinon.
  - **`unl-050-219` (Iascylla) + `unl-087-219`/`unl-087a-219` (Blue Sentinel)** —
    "When I hold, at the start of your next Main Phase, you may move an enemy unit to
    this battlefield." / "When I hold, [Add] Rainbow at the start of your next Main
    Phase." Rule 390.2 (Delayed Triggers, "recognized by describing a specific time of
    the turn") : un trigger dont la RÉSOLUTION crée un second trigger différé. Nouveau
    `EventId 'main_phase_started'` (schéma 2.94, 4e phase jamais évidencée dans
    `PhaseTriggerParser::PHASE_EVENT_MAP` jusqu'ici) + support de "next" dans
    `PhaseTriggerParser` (consommé sans filtre, contrairement à "first" qui a besoin
    d'un `OrdinalOccurrenceConditionNode(this_game)` — "next" est déjà intrinsèquement
    un coup unique du simple fait d'être un trigger IMBRIQUÉ créé par la résolution
    d'un autre). DEUX formes de phrase distinctes selon où tombe la clause temporelle :
    (1) EN TÊTE ("at the start of..., EFFECT" — Iascylla) — nouvelle branche dans
    `AstAssembler::buildTriggeredAbility` déléguant directement à
    `PhaseTriggerParser::parse()`, réutilisant le même mécanisme d'imbrication que
    `KeywordAbilityResolver::buildNestedTriggered` pour les trailers Legion/Level ; (2)
    EN QUEUE, SANS VIRGULE ("EFFECT at the start of..." — Blue Sentinel, "[Add] Rainbow
    at the start of...") — nouvelle branche séparée scannant un token Duration n'importe
    où dans les tokens d'effet, découpant en tête+queue, et injectant une virgule
    SYNTHÉTIQUE avant d'appeler `PhaseTriggerParser::parse()` sur la queue (qui exige
    toujours une virgule pour séparer clause/effet), puis réinjectant la tête comme
    l'effet réel du trigger imbriqué. **`unl-087-219`/`unl-087a-219` comptaient déjà
    "résolues" (0 diagnostic) AVANT ce fix** — "at the start of your next Main Phase"
    silencieusement perdu dans `_unparsedContext`, rendant un effet DIFFÉRÉ
    indiscernable d'un effet IMMÉDIAT (même classe "0 diagnostic mais faux" que
    d'habitude) ; corrigé au passage sans changer le compteur de diagnostics de ces
    deux cartes précises.
  - **Bonus trouvé en creusant Iascylla** : `effectId='move'` perdait aussi "to THIS
    battlefield" (déterminant "this" absent de `ZONE_TRAILER_DETERMINERS`, qui n'avait
    que your/the/a/an/any/that/their) — ajouté, avec une lecture self-référentielle
    (`location: {reference: {role: 'self'}}`) pour "this battlefield" spécifiquement,
    même idée que "here"/"there" ailleurs dans cette classe. A aussi amélioré (sans
    changer leur statut diagnostic) `sfd-177-221`/`sfd-177a-221` (Azir, Sovereign), qui
    partagent la même clause de destination mais ont un problème de cible séparé
    ("any number of your token units") non corrigé ici.
    - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
      Compteur : 868 → **871/952**.

- **`unl-051-219`/`unl-051a-219` (Ivern, Nurturer) — trou "Predict position" comblé sur
  confirmation EXPLICITE de l'utilisateur (question posée, réponse "construire
  maintenant" plutôt que documenter/traiter étroitement).** "When you play me or when
  I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among
  them and draw it. Recycle the rest. Then if you revealed a Bird, Cat, Dog, or Poro,
  do this: [Buff] a friendly unit."
  - **Le trou lui-même** : `ZoneRefNode` n'avait aucun concept de POSITION (top/bottom)
    dans une zone ordonnée (un deck) — "look at/reveal the top N cards of your Main
    Deck" perdait systématiquement cette info, un trou documenté depuis la session
    `sfd-018-221` (Void Hatchling) et grossièrement mesuré à 30+ cartes. Nouveau champ
    `ZoneRefNode.position` (`'top'|'bottom'`, schéma 2.95, 'bottom' spéculatif — jamais
    évidencé dans le corpus, ajouté pour éviter un second bump le jour où une carte
    "bottom" apparaît).
  - **Mécanisme déjà à moitié construit, jamais branché pour "look"** :
    `ActionEffectParser::tryParseRevealTop()` existait déjà (construit pour
    `effectId='reveal'`, ex. "Reveal the top 5 cards of your Main Deck") mais n'était
    JAMAIS appelé pour `effectId='predict'` (le verbe "look" canonicalise en 'predict',
    pas en 'reveal' — vérifié contre le tokenizer réel) — élargi pour couvrir les deux,
    plus la gestion du "at" que "look" a et que "reveal" n'a pas ("look AT the top..."
    vs "reveal the top...").
  - **Mesure de l'impact** : `grep` sur les fichiers déjà générés — **23 fichiers**
    contenant `zoneId=main_deck` ont maintenant `position:'top'` correctement posé
    (silencieusement corrigés, aucun ne change de statut diagnostic puisqu'ils
    comptaient déjà "résolus" avec 0 diagnostic malgré la perte). `sfd-018-221` (Void
    Hatchling, construction à la main dans `ReplacementAbilityParser` pour le motif
    "would reveal") mis à jour au passage pour la même cohérence.
  - **`unl-051-219`/`unl-051a-219` elles-mêmes restent NON résolues** — le step 1
    (`predict`, la cible "the top 3 cards") est maintenant correct, mais 3
    sous-problèmes RESTANTS sur cette carte précise n'ont pas été construits cette
    session (voir §8) : sélection PARTITIVE "a unit FROM AMONG THEM" (choisir un
    élément du groupe déjà lié `reveal_target_1`, un concept de binding jamais câblé
    ainsi nulle part dans ce pipeline), "recycle THE REST" (le complémentaire d'une
    sélection partitive — encore un concept absent), et la condition finale "if you
    revealed a Bird, Cat, Dog, or Poro, do this: [Buff]..." (vérifie le TAG de ce qui a
    été révélé au step précédent, plus le motif "do this:" comme séparateur
    cost-less). Compteur de diagnostics de la carte réduit (de ~4-5 à 2), mais toujours
    non comptée résolue.
  - **Diff avant/après mesuré sur tout le corpus** : zéro régression.

- **`unl-052-219` (Nami, Headstrong) — 871 → 872/952, sur demande explicite ("continue
  sur unl-052-219").** "When I hold, the next time you play a unit this turn, ready it
  and [Buff] it." Une DEUXIÈME forme de surface pour le `DelayedEffectNode` déjà
  construit ("the next TYPE you play this turn") : "the next TIME you play a TYPE this
  turn" — nouvelle branche dans `EffectWrapperParser::parseDelayedEffect()` reconnaissant
  ce squelette et retombant sur exactement le même `quantifier='first'` que la forme
  déjà câblée. `appliedEffect` ("ready it and [Buff] it") avait aussi besoin d'une
  nouvelle branche : deux VERBES D'ACTION NUS ("ready"/"buff", pas la forme replacement
  "enters ready" déjà gérée) joints par "and" — déléguée à `ActionEffectParser`
  directement pour chaque moitié (résout déjà le pronom "it" via
  `TargetPhraseParser::PRONOUNS`) plutôt que construite à la main, avec le
  `target.reference` de chaque action réécrit vers `event_param` après coup.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 871 → **872/952**.

- **`unl-053-219` (Scuttle Crab) — 872 → 873/952, sur demande explicite ("continue sur
  unl-053-219").** "[Deathknell][>] Choose an opponent. They reveal their hand. You can
  look at their facedown cards this turn. Gain 1 XP." Deux correctifs :
  1. **"They reveal THEIR HAND"** — `ActionEffectNode` n'avait aucune façon de
     représenter "révéler tout le contenu d'une ZONE" (contrairement à `target`, objet
     par objet) — nouvelle utilisation de `fromZone` (déjà existant pour play/return)
     pour `effectId='reveal'` avec `target=null`. Propriétaire de la zone laissé comme
     référence `target_binding` DANGLANTE (`targetBindingId: null`) plutôt que résolue
     à la main — le mécanisme de remplissage d'antécédent déjà existant dans
     `SequenceEffectParser` (qui remplit déjà `source` sur ce même nœud) la résout
     automatiquement vers le MÊME binding, sans logique nouvelle. **Bonus gratuit** :
     a aussi corrigé silencieusement 2 cartes déjà "résolues" (`ogn-192-298`
     Mindsplitter, `ogn-156-298` Sabotage) qui perdaient "their hand" de la même façon.
  2. **"You can look at their facedown cards this turn"** — nouveau
     `PermissionId 'look_at_facedown_cards'` (schéma 2.96, rule 128 Privacy) : "look"
     canonicalise en Action 'predict' (le même token que le processus Predict), mais
     ici c'est une permission temporaire de VOIR des cartes normalement illisibles, pas
     une résolution Predict — matché comme sa propre phrase fermée dans
     `PermissionModifierParser` pour ne pas confondre les deux lectures.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 872 → **873/952**.

- **`unl-056-219` (Yuumi, Magical Cat) — 873 → 874/952, sur demande explicite
  ("continue sur unl-056-219").** "When I attack or defend, give one of your OTHER
  units here +3 Might and [Tank] this turn." `TargetPhraseParser`'s "one of your..."
  branch (déjà construite) n'avait jamais de vérification "other" après "of your" —
  contrairement aux branches sœurs `all`/`up_to`/`at_least`, qui l'ont déjà (le même
  genre de trou trouvé et corrigé pour Xin Zhao, Vigilant plus tôt cette session).
  "other units" tombait alors sur la boucle de mots-type attendant directement un
  mot-type/tag et échouait entièrement. Nouvelle vérification symétrique, même
  discipline que les 3 autres.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 873 → **874/952**.

- **`unl-057-219` (Alpha Wildclaw) — 874 → 877/952, sur demande explicite ("continue sur
  unl-057-219"). Comble le trou `statComparisons` documenté depuis la session
  Windsinger.** "Your units here WITH LESS MIGHT THAN ME can't be chosen by enemy
  spells and abilities." `SelectorFilterNode.statComparisons` existait dans le schéma
  depuis plusieurs sessions mais n'était JAMAIS construit nulle part (aucun site de
  construction dans tout le PHP) — premier câblage réel dans `TargetPhraseParser`,
  juste avant le check existant "with KEYWORD" (les deux commencent par "with").
  Nouveau `ReferenceNode.role='filtered_object'` (schéma 2.97) : `statComparisons`
  vit À L'INTÉRIEUR du filtre qui décrit déjà l'objet candidat, donc son propre
  `ComparisonConditionNode.left` doit nommer CE MÊME candidat implicite — aucun rôle
  fixe existant ('self', 'controller'...) ne convenait, ni un binding (il n'y a
  toujours qu'un seul `filtered_object` en jeu à la fois, contrairement à
  `target_binding`). Deux formes reconnues : "with less/more Might THAN X" (X = "me"
  → self, ou "the chosen unit" → target_binding dangling, rempli par le mécanisme
  d'antécédent déjà existant) et "with N Might OR LESS/MORE" (seuil constant).
  - **Volume mesuré AVANT de construire** : 12 cartes du corpus au total pour les deux
    formes combinées (`unl-057-219`/`unl-105-219`/`unl-107-219`/`unl-060-219`/
    `unl-060a-219` pour "than X" ; `sfd-138-221` Windsinger/`unl-132-219`/`sfd-162-221`/
    `unl-140-219`/`ogn-169-298`/`sfd-158-221`/`unl-159-219` pour "N Might or less/more").
  - **10 des 11 autres cartes (hors unl-057-219 elle-même) comptaient déjà "résolues"
    AVANT ce fix** — silencieusement fausses (le qualificatif de comparaison perdu sans
    diagnostic), la même classe de bug que d'habitude ; seules `unl-057-219`,
    `unl-060-219`/`unl-060a-219` ont réellement changé de statut diagnostic (elles
    avaient un AUTRE problème en plus, désormais résolu aussi). `unl-140-219`
    (Conscription) reste non résolue pour une raison SÉPARÉE, sans rapport
    (structure de coût additionnel), non régressée par ce fix.
  - **Diff avant/après mesuré** : zéro régression. Compteur : 874 → **877/952**.

- **Les 4 dernières cartes `sfd-*` non résolues (`sfd-201-221`/`sfd-249-221`,
  `sfd-211-221`, `sfd-213-221`) — 877 → 881/952, sur instruction explicite de
  l'utilisateur ("Il reste 4 cartes sfd non résolus, il faut suivre l'ordre fournis par
  la command resolve").** J'étais sur le point de sauter à `unl-073-219` en traitant ces
  4 cartes comme des trous déjà documentés (§8) ; l'utilisateur a corrigé : l'ordre
  retourné par `report-unresolved` doit être suivi STRICTEMENT, y compris en revenant en
  arrière sur des cartes déjà documentées comme trou, plutôt que de sauter aux cartes
  "neuves" suivantes. Les 3 concepts ci-dessous ont donc été construits au lieu d'être
  laissés comme trous.
  - **`sfd-201-221`/`sfd-249-221` (Chem-Baroness)** — "While your score is within 3
    points of the Victory Score, your Gold [ADD] an additional Energy1." Nouveau
    `ResourceBonusModifierNode` (schéma 2.98) : amplifie le MONTANT de ressource qu'un
    effet `add_resource` produit pour des objets filtrés (`sourceFilter` = "your Gold",
    tags=['Gold'], controller='friendly' — PAS un TargetNode d'effet normal, mais QUI
    exécute l'action bonifiée). Grounding par ANALOGIE avec `BonusDamageModifierNode`
    plutôt que par une règle citée directement pour le mécanisme d'amplification
    lui-même (rule 713 ne scope explicitement que les actions Deal) — flaggé comme
    hypothèse de confiance moindre dans le `$comment` du schéma, à l'instar de
    `is_open`/`combat_tied`/`was_played_from_hand`. Nouveau branchement dans
    `StaticAbilityParser` juste avant le check existant "have"/"give" (le verbe "[ADD]"
    n'est ni l'un ni l'autre).
  - **`sfd-211-221` (Marai Spire)** — "While you control this battlefield, friendly
    [Repeat] costs cost [E]1 less." Nouveau `CostModifierNode.appliesTo=
    'matching_keyword_additional_cost'` + `appliesToKeywordId` (schéma 2.99) : réduit le
    COÛT ADDITIONNEL du mot-clé Repeat/Accelerate lui-même (rule 820/805, Optional
    Additional Cost), pas un coût de jeu de carte comme `matching_play_cost`. "Repeat"
    n'est pas un type/tag de carte que la grammaire de sujet partagée connaît (les noms
    de mots-clés vivent dans `KeywordDictionary`, pas `Lexicon.json`) — reconnu comme
    squelette exact avant même toute tentative de parsing du sujet, plutôt que
    d'enseigner à la grammaire partagée une lecture "nom de mot-clé comme nom commun"
    sur un seul exemple. A nécessité l'ajout d'une nouvelle dépendance
    `KeywordIdLookupInterface` (déjà utilisée par `TargetPhraseParser`) dans le
    constructeur de `StaticAbilityParser` — seul site de construction mis à jour
    (`GenerateCardAstCommand.php`, vérifié par grep).
  - **`sfd-213-221` (Ornn's Forge)** — "While you control this battlefield, the first
    friendly non-token gear played each turn costs [E]1 less." Nouveau
    `CostModifierNode.appliesToOrdinal` (schéma 2.100) : réutilise
    `OrdinalOccurrenceConditionNode` (ordinal=1, scope='this_turn',
    eventId='card_played') — le même nœud déjà utilisé par `TriggerNode.filters` pour
    "the first time X each turn" (rule 383.1) — plutôt que d'inventer un nouveau type de
    nœud, pour restreindre la réduction à la seule PREMIÈRE correspondance par tour, au
    lieu de chaque correspondance comme `matching_play_cost` seul (Eager Apprentice).
    "the first friendly non-token gear" ne passe pas par la grammaire de sujet partagée
    (le "non-token" intercalé entre le mot de contrôleur et le mot de type de carte
    n'est pas un cas que le préfixe contrôleur-puis-type/adjectif reconnaît) — reconnu
    comme squelette exact, comme les deux fixes précédents de ce lot.
  - **Diff avant/après mesuré après CHAQUE fix** : zéro régression à chaque étape.
    Compteur final : 877 → **881/952**. La liste `report-unresolved` ne contient plus
    aucune carte `sfd-*`.

- **Nouvelle session (la plus longue à ce jour) — poursuite stricte de `unl-*`
  (888 → 908/952, schéma 2.101 → 2.108).** Confirmée en début de session
  ("Continuons les AST des cartes en suivant le HANDOFF.md, on ne fait que les cartes
  commençant par sfd et unl en suivant l'ordre de l'id"). L'utilisateur a validé la
  poursuite à PLUSIEURS reprises via des points d'étape explicites (après 7, 13, 14, 15,
  16 puis 17 cartes) plutôt qu'une seule confirmation initiale — pattern à reproduire :
  proposer un point d'arrêt après un lot de cartes plutôt que d'enchaîner indéfiniment
  sans check-in. 17 cartes résolues dans l'ordre STRICT du rapport :
  - **`unl-078-219` (Sprite Fountain)** — "Repeat this gear's play effect." Aucun bump de
    schéma : réutilise `ActivateTriggersEffectNode` (déjà construit pour "activate the
    conquer effects of..." Reckoner's Arena) avec `eventId='card_played'` (rule 383.4.a,
    "Play Effects" est une catégorie nommée par la règle) et `of={role:self}` — force la
    PROPRE Play Effect de cette carte à se redéclencher, plutôt qu'une catégorie
    multi-objets.
  - **`unl-079-219`/`unl-079a-219` (Diana, Lunari)** — "When a showdown begins here,
    ..." Nouvelle branche `TriggerClauseParser::tryParseShowdownBeginsTrigger()` pour le
    cas "sujet nom d'événement abstrait" documenté depuis longtemps comme non géré
    (`showdown_started`, déjà dans `EventId`, jamais construit). **Deux bugs corpus-wide
    "0 diagnostic mais faux" trouvés en inspectant le JSON généré malgré la résolution
    apparente** : (1) `ActionEffectParser`'s continuation "X, then Y" dupliquait le
    contenu de la seconde moitié dans le `_unparsedContext` de la PREMIÈRE action
    (présent depuis la création de ce mécanisme, ex. ogn-200-298) — corrigé en vidant
    `_unparsedContext` quand une seconde action est effectivement séparée ; (2)
    `SequenceEffectParser`'s antécédent-binding ne captait jamais le cas où
    `tryParseRevealTop()` avait déjà posé un bindingId FIXE (`reveal_target_1`) sur
    `steps[0]` — nouvelle méthode `findAlreadyBoundBindingId()`, corrige aussi
    silencieusement `sfd-041-221` (déjà "résolue").
  - **`unl-080-219` (Hwei, Brooding Painter)** — "do the following based on the
    discarded card's type: Spell — X. Gear — Y. Unit — Z." Nouveau `TypeBranchEffectNode`
    (schéma 2.102, sibling de `DomainBranchEffectNode`/Twisted Fate keyé par `CardTypeId`
    au lieu de `DomainId`) + `ActionEffectParser` assigne désormais toujours un
    `bindingId` fixe (`discarded_card_1`) à un "discard 1" nu, même précédent que
    `reveal_target_1`.
  - **`unl-081-219` (Keeper of Masks)** — "play two Reflection unit tokens here. They
    become copies of me." Nouveau `CreateTokenEffectNode.bindingId` (schéma 2.103,
    jamais possible de référencer un token venant d'être créé avant) +
    `SequenceEffectParser::tryParseTokensBecomeCopiesOf()` pour le sibling PLURIEL du
    "becomes a copy of" singulier déjà construit.
  - **`unl-083-219` (Smoke and Mirrors)** — "Choose A and (another) B. If at least one of
    them has [Temporary], move each to the other's location." Aucun nouveau nœud :
    `resolveMutualParticipants()` (déjà bâti pour l'échange mutuel de dégâts) réutilisé
    pour résoudre les deux bindings, condition = `LogicalConditionNode(or)` de deux
    `matches_filter`, effet = deux `move` réciproques (même schéma que le "each other"
    de dégâts, juste pour `move`).
  - **`unl-086-219` (Zilean, Time Mage)** — "Once each turn, if you would play a token
    unit while I'm at a battlefield, you may play that token and an additional copy of
    it instead." Le plus gros morceau architectural de la session : schéma 2.104
    (`CreateTokenEffectNode.token` nullable + `copySource`, rule 375 — une copie RUNTIME
    d'un objet référencé, jamais un `TokenSpecNode` imprimé connu au parsing ;
    `ReplacementAbilityNode.useRestriction`, le même `UseRestrictionNode`
    qu'`ActivatedAbilityNode`). `AbilityShapeClassifier` route désormais "Once each
    turn," + would+instead vers Replacement (strip du marqueur avant le check déjà
    existant). Nouvelle `ReplacementAbilityParser::tryParseWouldPlayTokenAdditionalCopyInstead()`.
  - **`unl-088-219` (Gutter Palace)** — "if you have exactly 4 cards in hand and exactly
    4 units at battlefields, you win the game." Aucun bump de schéma :
    `LogicalConditionNode(and)` de `ComparisonConditionNode` (hand_size, "exactly" →
    OPERATOR 'equal') et `ExistenceConditionNode` avec `determiner='exactly'` (compte au
    lieu d'une simple présence).
  - **`unl-090-219`/`unl-090a-219` (LeBlanc, Everywhere at Once)** — "Your [Temporary]
    effects at my battlefield don't trigger." Nouveau `TriggerSuppressorNode` (schéma
    2.105), sibling NÉGATIF de `TriggerAmplifierNode` (suppression totale au lieu d'une
    amplification). `StaticAbilityParser`'s reconnaisseur "Your <catégorie> effects..."
    (bâti pour Karthus/Red Brambleback) étendu au mot-clé `temporary` et au trailer "at
    my battlefield" (forme alternative de "for X-ing here").
  - **`unl-095-219` (Grim Resolve) — COMMENCÉE PUIS ABANDONNÉE sur demande explicite de
    l'utilisateur** ("continus vers la carte suiviante" en pleine investigation). État
    exact où le travail a été laissé : le widening de l'antécédent-binding pour accepter
    `kind==='modifier'` (pas seulement `'action'`) avait été ÉCRIT mais était REVERT via
    `git checkout` avant le commit suivant — **aucune trace dans le code actuel**. Le
    besoin réel : "Give a friendly unit +3 Might this turn. When it wins a combat this
    turn, gain 2 XP." a besoin (1) du widening ci-dessus (steps[0] est `'modifier'`, pas
    `'action'`) et (2) d'un nouveau branchement dans `EffectWrapperParser::parseDelayedEffect()`
    (`parseWhenBoundWinsCombatDelayedEffect`, sibling de `parseWhenBoundDiesDelayedEffect`
    pour `eventId='combat_won'`) qui devra explicitement RÉÉCRIRE le `target` de l'action
    `gain_xp` construite (normalement `null` = self implicite, FAUX ici car "it" = l'unité
    liée, pas la carte source du sort). Reste la PREMIÈRE carte du `report-unresolved`.
  - **`unl-103-219` (Disposal Order)** — "Choose one — Choose up to 3 cards from
    opponents' trashes. Their owners recycle them. Draw 1." Deux bugs : (1)
    `tryParseChooseOneOption()` supposait 1 phrase = 1 mode (vrai partout ailleurs), ici
    le PREMIER mode contient 2 phrases (aucune info de retour-à-la-ligne ne survit à la
    tokenisation) — un mode "Choose"-mené re-rentre dans `parse()` lui-même plutôt que
    `wrapperParser` seul ; (2) `TargetPhraseParser` gagne un trailer "from opponents'
    ZONE" (`owner={role:all_opponents}`).
  - **`unl-110-219` (Clash of Giants)** — "Choose two units. They deal damage equal to
    their Mights to each other." Comble le trou documenté depuis le fix mutual-damage
    original : `resolveMutualParticipants()` gagne un Cas 0 qui SPLIT un unique `choose`
    quantity=2 en deux `choose` distincts (second excluant le premier) — représentation
    seulement, pas un changement de sens de règle. Aucun nouveau nœud.
  - **`unl-118-219`/`unl-118a-219` (Elder Dragon)** — "Any amount of your damage is
    enough to kill enemy units." Nouveau `LethalDamageOverrideNode` (schéma 2.106,
    sibling de `TriggerAmplifierNode`/`BonusDamageModifierNode`) — renverse la règle
    460.2.c.2 pour une catégorie source/cible.
  - **`unl-122-219` (Crescent Guardian)** — "If you've played a spell this turn, you may
    pay [Chaos] as an additional cost to play me. If you do, I enter ready." Schéma
    2.107 : `AdditionalCostAbilityNode` accepté directement dans `StaticAbilityNode.modifier`
    (réutilise le slot `condition` existant plutôt que d'ajouter un champ condition à
    `AdditionalCostAbilityNode` lui-même). `PlayCostAbilityParser` reçoit désormais
    `StaticAbilityParser` comme second appelant (APRÈS extraction de la condition
    ability-level). + "you've played a spell this turn" via `EventOccurredConditionNode`
    (`filter.controller='friendly'` suffit, pas besoin de nouveau champ) + "I enter
    ready" comme conséquence "if you do" (réutilise le même effet que
    `ReplacementAbilityParser` construit pour un "enter ready" autonome).
  - **`unl-124-219` (Isolate)** — "Move an enemy unit from a battlefield to its base.
    Then, if there's an enemy unit alone at that battlefield, draw 1." Aucun nouveau
    nœud : `ZoneRefNode.location` (déjà dans le schéma, jamais peuplé pour un "from a
    battlefield" nu) reçoit un bindingId frais, référencé par la condition. "an enemy
    unit is alone" = `ExistenceConditionNode(determiner='exactly', quantity=1)` (rule
    741.1 : pour un objet quantifié existentiellement, "alone" ⟺ un compte de 1 exact).
  - **`unl-135-219` (Insightful Investigator)** — "pay 2 XP to choose a card from their
    hand. ... If you do, they discard that card and draw 1." Quatre pièces, aucun
    schéma : `CostClauseParser` accepte "N XP" après "pay" (existait déjà après
    "spend"/"lose") ; `EffectWrapperParser` gagne un branchement "choose" en position de
    leaf effect cost_gated (bindingId fixe `cost_gated_choice_1`, `isChoose()` vit sur
    `SequenceEffectParser` seul, inaccessible sans dépendance circulaire) ;
    `TargetPhraseParser` gagne "from their ZONE" (owner = target_binding pendant) ;
    nouveau `fillDanglingActionTarget()` (remplit UNIQUEMENT le champ `target`, jamais
    `source`, quand un même `followUpEffect` porte DEUX références pendantes vers des
    antécédents DIFFÉRENTS) + `parseWithPossiblePronounSubject` propage désormais le
    sujet-pronom stripé dans les steps internes d'un résultat `'sequence'`, pas
    seulement une `'action'` nue.
  - **`unl-138-219` (The List)** — "As you play this, name a tag. ... Give a unit with
    the named tag -2 Might this turn." Schéma 2.108 : `NameTagEffectNode` +
    `SelectorFilterNode.hasNamedTag` — **AUCUNE règle du CoreRules ne définit "Name"
    formellement**, hypothèse text-grounded uniquement, construite sur confirmation
    explicite de l'utilisateur malgré l'absence de citation (même niveau de confiance
    que `is_open`/`combat_tied`). `AbilityShapeClassifier` route "As you play this,"
    vers Triggered (même discriminant que "As I'm revealed..." pour Undertitan).
  - **`unl-139-219` (Bone Skewer)** — "An opponent reveals their hand. You may choose a
    unit from it. They play that unit to that battlefield, ignoring any and all costs.
    When they do, [Stun] it." Aucun nouveau schéma : `ReferenceNode.role='chosen_opponent'`
    était DÉJÀ dans l'enum fermé mais JAMAIS construit nulle part (même trou que
    `CreateTokenEffectNode` avant sa découverte) — utilisé comme rôle FIXE (pas un
    binding par-carte), donc "their hand"/"it"/"they" se construisent directement à
    chaque mention sans mécanisme de cross-référence. "When they do, [Stun] it." n'est
    PAS un vrai trigger différé (rule 391) : jouer et stun ne peuvent qu'arriver
    ENSEMBLE, conditionnés par LE MÊME choix optionnel — tout le reste (choose + play +
    stun) enveloppé dans UN SEUL `OptionalEffectNode` (même raisonnement que Tideturner).
  - **`unl-140-219` (Conscription)** — "You may spend 5 XP as an additional cost to play
    this.\nChoose an enemy unit... If you paid the additional cost, choose any enemy
    unit... instead. Take control of it, exhaust it, and recall it." Trois pièces,
    aucun schéma : (1) `PlayCostAbilityParser` consommait INCONDITIONNELLEMENT la phrase
    suivant le coût comme "conséquence" — correct pour un permanent (Static-shape, rien
    après en général) mais FAUX pour un sort (toujours du texte après) — ne consomme
    désormais que si `parseConsequence()` résout réellement quelque chose ; (2)
    `ActionEffectParser`'s continuation "and"/"then" élargie à un verbe nu via
    `EffectVerbMap` (liste à virgules dont la virgule médiane est déjà strippée) — **a
    causé une régression** (ogn-071/134/138-298, "channel N rune(s) EXHAUSTED" partage
    le canonical 'exhaust') corrigée en exigeant au moins un mot après le verbe (l'état
    modificateur terminal n'a jamais d'objet propre, contrairement à un vrai "exhaust
    IT" autonome) ; `EffectVerbMap` gagne `'exhaust'` (déjà un `EffectId` valide, jamais
    câblé comme verbe, contrairement à son sibling `'ready'`) ; (3) nouvelle
    `tryParseConditionalWiderChoiceInstead()` — un "choose X. If Y, choose Z instead."
    est UN SEUL choix dont la contrainte se relâche conditionnellement, pas deux choix
    indépendants : réutilise le bindingId du premier `choose` plutôt que d'en créer un
    nouveau. **Bonus gratuit** : `unl-170-219` corrigée par le même fix #1 sans action
    dédiée.
  - **Diff avant/après mesuré après CHAQUE fix** (corpus complet, `--show-diagnostics`
    sans `--card-id` + `report-unresolved --format=json --limit=500`, + un `git stash`
    complet pour les changements touchant des classes fondamentales) : zéro régression
    NETTE à chaque étape (une régression a été trouvée ET corrigée EN COURS DE SESSION,
    voir `unl-140-219` ci-dessus — jamais committée seule). Compteur final : **888 →
    908/952 (95.4%)**.

### Session suivante — bug de PHASE d'un coût additionnel de sort (silencieux, 0 diagnostic)

- **Point de départ** : question de l'utilisateur sur `ogn-048-298` (Meditation, "As an
  additional cost to play this, you may exhaust a friendly unit. If you do, draw 2.
  Otherwise, draw 1."). L'AST produisait un `cost_gated` (construction de RÉSOLUTION,
  cf. Adaptatron/Ancient Henge) avec `additionalCost: null` — écrasant la phase de
  lancement (rule 349/356) et la phase de résolution. Résout à 100% sans diagnostic →
  `report-unresolved` NE PEUT PAS le détecter, seule l'inspection de l'AST le révèle.
- **Cause racine** : `SequenceEffectParser::stripAsAdditionalCostToPlay()` reconnaissait
  le marqueur "As an additional cost to play me/this," et retournait UNIQUEMENT les tokens
  après la virgule — jetant l'information de phase, puis la machinerie générique
  `looksLikeCostGateStart`/`isIfYouDo` absorbait le coût dans l'effet. Documenté comme
  simplification intentionnelle dans le docblock du parseur.
- **Portée corpus** : 6 cartes portent le marqueur en TÊTE. 3 **unités** ("play me")
  passaient déjà correctement par le dispatch Static → `PlayCostAbilityParser`
  (`additional_cost`). 3 **sorts** ("play this") passaient par `SequenceEffectParser` et
  étaient TOUS mal modélisés : Meditation (optionnel → `cost_gated`), Heedless
  Resurrection `unl-142-219` + Sacrifice `unl-173-219` (mandatory → l'action `kill` du
  coût atterrissait comme premier step de la séquence de résolution).
- **Correctif** (aucun sort ne passait par le bon chemin ; le champ `additionalCost` de
  `SpellEffectAbilityNode` existait DÉJÀ pour Wallop/Call to Glory, réutilisé) :
  1. `PlayCostAbilityParser` — branche du marqueur de tête élargie de `me` à `me|this` ;
     sous-forme optionnelle "...to play this, **you may** `<cost>`" détectée séparément
     (`optional=true`, le "If you do/Otherwise" reste dans le remainder = l'effet du
     sort) ; pour le mandatory "play this", garde anti-absorption (ne consomme la phrase
     suivante comme conséquence que si `parseConsequence()` la résout vraiment — sinon
     c'est l'effet du sort, comme le fix Conscription §7). Le comportement "play me"
     (permanents, Cruel Patron/Stalking Wolf) est **inchangé mot pour mot**.
  2. `SequenceEffectParser` — nouvelle branche : "If you do, X[. Otherwise, Y]." en
     PREMIER step (aucun step précédent) ne peut référencer qu'un coût additionnel
     extrait en amont → `conditional` sur le prédicat `paid_additional_cost` (rule 356),
     la lecture de résolution du choix de lancement. Purement additive : aucun effet du
     corpus ne commence par "if you do" SAUF si son coût a été extrait (garde
     `count($steps)===0`, ne concurrence jamais le merge cost_gated).
  3. `TargetPhraseParser` — gap orthogonal exposé par Sacrifice ("kill a friendly
     **[Mighty]** unit") : l'adjectif-prédicat était géré AVANT le contrôleur ("Mighty
     friendly unit") mais pas APRÈS ("friendly Mighty unit"), bloquant le mot de type et
     faisant échouer TOUTE la cible (perdue dans `_unparsedContext`, target=null).
     Miroir ajouté après consommation du contrôleur (exclut `token`/`buff`, dont la
     lecture nom-nu n'a de sens qu'en position pré-contrôleur). Purement additif :
     contrôleur+adjectif échouait TOUJOURS avant, donc null→résolu uniquement. Blast
     radius mesuré = **Sacrifice seule** (seule carte du corpus en ordre
     contrôleur-puis-adjectif).
  4. `KeywordAbilityResolver` — `optional=true` sur Repeat/Accelerate (rule 356.2,
     famille des coûts optionnels).
- **Modèle final** (validé conceptuellement avec l'utilisateur AVANT implémentation) :
  `additionalCost` = coût de la phase de lancement ; `effect` = résolution, lisant
  éventuellement `paid_additional_cost`. Pour Meditation : `additionalCost{optional:true,
  exhaust friendly unit}` + `effect{conditional(paid_additional_cost, draw 2, draw 1)}`.
- **Infra anti-régression** (le cœur de la demande de l'utilisateur) :
  `AstAssemblerFactory` extrait le câblage à-la-main du pipeline
  (`GenerateCardAstCommand::buildAssembler` y délègue désormais) pour que les tests
  régénèrent l'AST via le MÊME câblage que la commande — pas un artefact figé.
  `tests/Plugin/Riftbound/Ast/AdditionalCostPhaseTest.php` : 5 tests / 1079 assertions —
  forme d'AST des 3 sorts, garde du chemin permanent inchangé (Cruel Patron), et
  **invariant corpus** (tout nœud `additional_cost` de tout le corpus porte un `optional`
  booléen — seul garde-fou vu que `NoopJsonSchemaValidator` ne valide rien).
- **Diff corpus before/after** (snapshots dans un scratch, comparés en neutralisant la
  ligne `schemaVersion` qui bouge partout) : 48 fichiers = 44 `optional=true` + 4
  `optional=false` (exactement Cruel Patron/Heedless/Stalking Wolf/Sacrifice) + 3 sorts
  restructurés + 4 renumérotations cosmétiques de `bindingId` (compteur global-séquentiel
  pré-existant). **Zéro régression**, résolution 908/952 inchangée. À noter : `bin/phpunit`
  complet a 2 échecs **pré-existants** sans rapport (prouvés en rejouant sur le code
  stashé), détaillés en §8.

### Session 2026-08-01 — arrivée du set Vendetta (`ven-*`) et mots-clés 827-829

**Déclencheur** : `RiftboundCardNormalizer::isCorpusCard()` excluait le préfixe `ven-`,
pris pour un marqueur de carte placeholder. C'est en fait le code du **set Vendetta** —
228 vraies cartes imprimées. Le filtre est passé à `xxx-`, le corpus de 953 à 1181 cartes.

**Impact mesuré immédiatement après** (`report-unresolved --limit=1000`) : 239
diagnostics sur 145 cartes, **toutes `ven-`** — les 953 cartes pré-existantes restent à
zéro. Résolution globale 1036/1181 (87.7%).

**Traité cette session : les 3 mots-clés Vendetta** (108 des 239 diagnostics, tous du
même message « keyword 'X' with trailer has no KeywordAbilityResolver mapping ») :
`empower` (51), `empowered` (42), `flow` (15). Les trois étaient **déjà** dans
`KeywordDictionary.json` (le dictionnaire suit le rulebook, qui documente 827-829 depuis
toujours) — c'est l'enum `KeywordId` du schéma qui était en retard, pas le dictionnaire.

Schéma **2.127 → 2.128** :
- `KeywordId` += `empower`/`empowered`/`flow` (règles 827/828/829).
- `NamedConditionId` += `is_empowered` — un prédicat de STATUT (famille
  `is_exhausted`/`is_ready`/`is_stunned`), distinct du mot-clé homonyme qui, lui, nomme
  l'habileté dépendante `[Empowered][>] <texte>`. Même distinction état/mot-clé que
  `is_mighty` documente déjà.
- `EffectId` += `empower` (règle 441) — canonique du Lexicon depuis toujours, jamais
  câblé faute de carte l'imprimant. Son inverse `disempower` n'est **pas** ajouté : aucun
  parseur ne le construit, et un `EffectId` que rien n'émet serait une affirmation
  invérifiable sur le corpus.
- Nouveau nœud `AlternatePlayCostAbilityNode` (`kind: alternate_play_cost`) dans l'union
  `AbilityNode`, pour Flow. **Pourquoi un nœud et pas la forme existante** : la sémantique
  brute (`effectId: play` + `fromZone: trash` + `alternateCost`) existe déjà et sert la
  forme NON mot-clée de `unl-186-219`/`unl-025-219` — chemin inchangé. Mais elle ne peut
  pas porter QUEL mot-clé accorde la permission, et tout consommateur demandant « cette
  carte a-t-elle Flow ? » devrait pattern-matcher un effet play-depuis-trash et deviner.
  Même précédent que `AdditionalCostAbilityNode.keywordId` pour repeat/accelerate.
  Champ `costs` en ET implicite (un coût Flow est un RUN de symboles), pas `costChoices`
  en OU — la règle 829.2 fait choisir entre INSTANCES du mot-clé, pas à l'intérieur d'une.

`KeywordAbilityResolver` : 3 branches. `empowered` n'a demandé **aucune machinerie
nouvelle** — c'est grammaticalement la même forme dépendante que legion/level, donc
`buildDependentAbility()` avec la condition `is_empowered` suffit et hérite de tout le
dispatch de forme existant. `empower` construit un Activated (coût = trailer, effet fixé
par le mot-clé, `useRestriction` = `not is_empowered`). `flow` construit le nouveau nœud.

**Piège évité (règle 827 vs texte de carte)** : Kayle, Justified (`ven-134-166`/
`ven-185-166`) abrège son reminder text en « ([E]3: Empower me.) », sans le « Use only if
not Empowered » des 49 autres. Ce n'est PAS un contre-exemple à traiter en lisant le
reminder (`KeywordAbilityNode.reminderText` : *never parsed for meaning*) : la carte porte
une ligne d'habileté séparée « I can be [Empowered] up to three times » qui relaxe le
défaut au niveau règles. La restriction est donc appliquée inconditionnellement depuis 827,
et réconcilier les deux est le travail du `LayersResolver`, pas de cette étape.

**Résultat mesuré** : 239 → **153 diagnostics**, 145 → **117 cartes**. Les 108
« no mapping » tombent à 0. **Zéro régression hors `ven-`** (les 153 restants sont tous
`ven-`). 46/51 Empower, 15/15 Flow, ~37/42 Empowered construits ; `flow` est émis comme
`keywordId` sur exactement 15 cartes, ce qui débloque `RiftboundCardProfile::hasFlow()`.

**+17 diagnostics apparus dans d'autres catégories** : ce n'est pas une régression mais
l'effet attendu du dispatch — un trailer `[Empowered][>] …` auparavant opaque (un seul
« no mapping ») est désormais parsé, et seule sa partie interne échoue, avec un message
précis. 5 résidus délibérés portent leur propre raison plutôt que la générique, pour
rester comptables :
- 2 cartes « coût Empower en alternatives » (`[Empower] — [E]1 or [Body]`, `ven-074-166`) :
  `ActivatedAbilityNode.costs` est un ET implicite sans niveau OU. Décision de schéma.
- 3 cartes « phrase de modificateur de coût après le coût » (`ven-032-166`/`ven-050-166`/
  `ven-001-166`) : demande `DynamicCostReductionParser` avec `appliesTo` forcé à
  `ability_activation_cost`, que cette classe exclut explicitement aujourd'hui.

**Validation JSON Schema réelle effectuée à la main** (le pipeline ne valide rien, cf.
`NoopJsonSchemaValidator`), via `python3 + jsonschema` :
- 46/46 nœuds Empower, 15/15 Flow, 31/37 Empowered valides contre leur `$def`.
- Les 6 Empowered invalides le sont sur un `TriggeredAbilityNode` IMBRIQUÉ, pas sur la
  partie construite ici.
- **Constat majeur, préexistant** : au commit HEAD, **617/952 artefacts déjà committés
  échouaient la validation** (aujourd'hui 723/1181, même proportion). La cause dominante
  (693 occurrences) est `ActivatedAbilityNode/TriggeredAbilityNode.effect` qui ne valide
  sous aucun membre de l'union `EffectNode`. C'est exactement ce que `NoopJsonSchemaValidator`
  laisse s'accumuler depuis le début — **le plus gros trou du pipeline aujourd'hui**, et
  un chantier à part entière (voir §8).
- `bin/phpunit` : 58/59. L'échec `OpenAiSchemaCompatibilityTest` (« Schema must not contain
  const » / « oneOf ») est **préexistant et prouvé** en rejouant le test sur le schéma de
  HEAD — le schéma utilise `const`/`oneOf` partout depuis longtemps, ce test est périmé.

**Effet de bord à connaître** : les compteurs `nextBindingId` de `SequenceEffectParser` et
`PlayCostAbilityParser` sont **globaux au run**, jamais remis à zéro entre deux cartes.
Insérer `ven-*` (qui précède `ogn-*` dans `cards.json`) a donc renuméroté les `binding_N`
de 205 artefacts non-`ven`, sans aucun changement sémantique. Toute future extension
réécrira de même l'intégralité du corpus. Non corrigé cette session (hors périmètre
demandé) — c'est un candidat évident : remettre le compteur à zéro par carte rendrait les
artefacts stables et les diffs futurs lisibles.

### Session 2026-08-01 (suite) — `unrecognized leaf effect` sur `ven-*`

Suite directe de l'entrée précédente, sur demande explicite (« continue sur les
`unrecognized leaf effect` »). **52 → 30**, total corpus **153 → 131 diagnostics**,
1075/1181 résolues (91.0%). Toujours **zéro régression hors `ven-`** — vérifié en
comparant les artefacts non-`ven` : 0 ligne sémantique changée (uniquement
`schemaVersion` et renumérotation `bindingId`).

**Schéma 2.128 → 2.129.**

**1. Les trois verbes d'action Vendetta (21 des 52).** `burn` (règle 440), `empower`
(441), `disempower` (442). Tous les trois étaient **déjà** des canoniques Lexicon de type
ACTION **et** déjà des entrées `EffectDictionary.json` — seuls `EffectVerbMap` et l'enum
`EffectId` manquaient. C'est exactement pour ça qu'ils sortaient en « unrecognized leaf
effect » plutôt qu'en trou de dictionnaire : le tokeniseur les reconnaissait, la
grammaire ne savait pas quoi en faire.

- `burn` prend un montant sans cible (forme générique de `draw`/`discard`),
  `empower`/`disempower` une cible sans montant (forme de `stun`/`ready`). Les deux
  tombent du chemin générique nombre-puis-syntagme-cible sans aucun cas particulier.
- `burn` n'est **surtout pas** aliasé sur `burn_out` : la règle 431 (Burn Out) est
  l'effet de remplacement quand on pioche dans un deck vide, la règle 440 (Burn) est un
  mill délibéré. `EffectDictionary.json` les garde séparés depuis toujours pour ça.
- `disempower` et `burn` avaient été volontairement écartés de l'enum `EffectId` en 2.128
  (« un EffectId que rien ne construit est une affirmation invérifiable ») — ils y entrent
  maintenant que `EffectVerbMap` les construit réellement. L'ordre était le bon.

Vérifié sémantiquement, pas seulement « 0 diagnostic » : `Burn 3` produit
`amount: {constant, 3}` + `target: null`, `empower me` une cible `role: self`.
`disempower it` (`ven-037-166`/`ven-127-166`) sort avec `targetBindingId: null` — c'est le
trou pronom→binding Choose déjà documenté en §8, **pas** une régression : le même
`targetBindingId: null` existe 62 fois dans 42 fichiers non-`ven` antérieurs.

**2. Permission à sujet-objet en position d'effet (1 des 52).** « This can't be
countered. » (`ven-015-166`). Nouvelle valeur `permissionId: be_countered` +
`['be','counter']` dans la table de `PermissionModifierParser` (tokenisation vérifiée en
exécutant le Lexer sur le texte réel : « countered » → canonique ACTION `counter`, donc
la phrase est exactement `['be','counter']` — cette table a déjà été buguée pour avoir été
écrite depuis l'anglais de surface).

Le vrai blocage n'était pas le catalogue mais **l'atteignabilité** : la famille permission
avait deux routes, `StaticAbilityParser` (habileté Static entière) et `SequenceEffectParser`
(étape de séquence dont `EffectSubjectParser` a résolu le sujet en **joueur** — « They
can't move it », « opponents can't play cards »). Un sujet **objet** en position d'effet
n'avait aucune route. D'où `EffectWrapperParser::tryObjectSubjectPermission()`, placé
**après** `ActionEffectParser` et non avant : il ne peut donc que convertir un nœud qui
allait être `unresolved`, jamais changer la sortie d'une carte qui résolvait déjà. C'est
cette propriété qui rend sûr un ajout sur le chemin feuille le plus partagé du pipeline.
`PermissionModifierParser` est passé en 10ᵉ dépendance de `EffectWrapperParser` (limite de
`.agent/conventions.md` atteinte, pas dépassée) et sa construction remontée dans
`AstAssemblerFactory` — il n'a aucune dépendance propre, donc aucun cycle.

`ven-069-166`/`ven-069a-166` (« Your spells and abilities can't be countered ») ne sont
**pas** réglées par là : le sujet est une paire coordonnée de classes d'objets que
`TargetPhraseParser` ne parse pas d'un bloc. C'est le trou « sujet coordonné », distinct,
qui alimente aussi les 12 « static ability subject did not match ».

**3. Découverte majeure — la cause racine de l'invalidité de schéma corpus-wide.**
En validant les nouveaux nœuds un par un contre leur `$def`, la seule erreur restante
était `Additional properties are not allowed ('_unparsedContext' was unexpected)`.
Mesuré ensuite sur tout le corpus : **`_unparsedContext` n'apparaît que sur UN seul kind
de nœud, `action` (978 occurrences), et n'est déclaré nulle part dans le schéma.**
Déclarer cette seule propriété sur `ActionEffectNode` ferait passer le corpus de
**445 valides sur 1181 à 1118 sur 1181**. Les 63 fichiers restants relèvent de vraies
dérives à traiter séparément (28 `modifier` hors union, 20 `consequence` manquant,
12 `effect` hors union, 3 `appliesToFilter` manquant).

**Appliqué, sur décision explicite de l'utilisateur** (l'alternative écartée était de
retirer `_unparsedContext` de la sortie et de le garder comme diagnostic hors artefact —
défendable, mais elle perdrait la seule trace en-artefact du texte silencieusement absorbé,
c'est-à-dire ce qui rend trouvable la classe de bug « 0 diagnostic mais faux »). Le champ
est donc déclaré sur `ActionEffectNode` avec un `$comment` disant explicitement aux
consommateurs qu'un tableau non vide signale un nœud **incomplet**, jamais de la donnée à
interpréter.

Aucune régénération nécessaire : la déclaration ne change pas la sortie du pipeline. Le
changement est plié dans 2.129 plutôt que de bumper une 2.130, parce que 2.129 n'a jamais
été committé — bumper aurait réécrit les 1181 artefacts pour rien.

**4. Un test de non-régression, et une deuxième dérive trouvée dans la foulée.**
`tests/Plugin/Riftbound/Ast/CardAstUndeclaredPropertyTest.php` vérifie que tout nœud
généré n'émet que des propriétés déclarées pour son `kind`. Ce n'est délibérément **pas**
un validateur complet (types, `required`, enums restent hors périmètre — les couvrir
demande une vraie dépendance de validation JSON Schema, que le projet n'a pas) : il cible
exactement la dérive qui s'est produite et exactement ce que réintroduirait un champ
ajouté à un parseur sans entrée de schéma correspondante.

Il a immédiatement trouvé un second cas : `CostModifierNode.duration` sur `unl-219-219`
(Vaults of Helia, « your non-token units cost [E]1 more to play **this turn** »). Vraie
donnée, correctement produite par le parseur depuis toujours — le schéma ne déclarait
simplement pas qu'un modificateur de coût pouvait être temporaire. Ajouté (absent =
permanent).

**Résultat de la validation JSON Schema réelle : 445 → 1119 fichiers valides sur 1181.**
Les 62 restants sont de vraies dérives réparties sur tous les sets (`unl` 25, `sfd` 23,
`ogn` 9, `ven` 5) et sur 5 causes distinctes : 28 `modifier` hors union, 20 `consequence`
manquant sur un `additional_cost`, 11 `effect` hors union, 5+1 `consequence` hors union,
3 `appliesToFilter` manquant. C'est le prochain chantier de conformité, distinct du
backlog `report-unresolved`.

### Session 2026-08-01 (fin) — conformité au schéma : 445 → **1180/1180**

Sur demande explicite (« les 62 fichiers non conformes »). **Le corpus entier valide
contre son propre schéma pour la première fois de la vie du pipeline.** Aucune régression
de résolution (131 diagnostics, inchangé) ; `bin/phpunit` 69 tests, seul l'échec
préexistant `OpenAiSchemaCompatibilityTest` subsiste.

Le diagnostic a réduit les 62 fichiers à **4 causes seulement**, plus un orphelin. Trois
des quatre sont le **même bug** : une propriété `required` mais *nullable* que certains
sites de construction **omettent** au lieu d'émettre `null`. C'est invisible autrement —
le nœud résout avec zéro diagnostic, et `NoopJsonSchemaValidator` ne valide rien.

| Cause | Nœuds | Nature | Correctif |
|---|---|---|---|
| `cost_modifier.appliesToFilter` absent | 34 | bug de parseur | `'appliesToFilter' => null` sur les 4 sites `own_play_cost` (`PlayCostAbilityParser`, `EffectWrapperParser`, `DynamicCostReductionParser` ×2) |
| `additional_cost.consequence` absent | 20 | bug de parseur | `'consequence' => null` dans `KeywordAbilityResolver::buildAdditionalCost()` (Repeat/Accelerate) |
| `sequence.steps` vide vs `minItems: 1` | 7 | nœud sans contenu | l'assembleur ne produit plus d'habileté « vide » |
| `triggered` imbriqué en position d'`effect` | 3 | trou de modélisation | nouveau `DelayedAbilityEffectNode` |

**Les 4 sites `appliesToFilter`** avaient tous `appliesTo => 'own_play_cost'`, et le
`$comment` du champ dit lui-même « Null for own_play_cost » — l'intention était claire,
seule l'écriture manquait. Trouvés en grepant TOUS les sites `'kind' => 'cost_modifier'`
comme l'impose le CLAUDE.md racine ; les 9 autres sites l'émettaient correctement.

**Les habiletés sans contenu** venaient de lignes entièrement constituées de texte de
rappel entre parenthèses : « (I enter exhausted.) » (`ven-058-166`), « (Units with 0
[Might] can conquer and hold.) » (`unl-053-219`), « (I become a copy of something when
played…) » (`unl-t06`), plus les 3 lignes de flavour de XP Tracker (`unl-t08`). Le rappel
est strippé en amont, ce qui laissait un `StaticAbilityNode` avec une séquence VIDE — un
nœud qui affirme quelque chose de faux (« il y a une habileté statique ici, et elle ne
fait rien ») et qu'on ne peut pas distinguer d'un parse qui n'a rien produit.
`AstAssembler::isContentFree()` le supprime désormais, volontairement étroit (Static, sans
condition, modificateur = séquence vide ; rien d'autre n'est jamais supprimé). Cohérent
avec l'intention affichée du schéma lui-même (« CardAst encodes ONLY the semantics of
rules.text ») : le texte de rappel est non contraignant par les règles. Rien n'est perdu
qui ne l'était déjà — le nœud vide ne portait pas non plus le texte de rappel. **Trou
séparé qui reste ouvert** : le texte de rappel des lignes NON mot-clées n'est conservé
nulle part (`KeywordAbilityNode.reminderText` ne couvre que les segments mot-clés).
3 cartes passent à `abilities: []` (`unl-t06`, `unl-t08`, `ven-t04`) — état déjà établi et
accepté, 20 artefacts étaient dans ce cas avant.

**`DelayedAbilityEffectNode`** (nouveau, dans l'union `EffectNode`) : `AstAssembler`
construisait déjà un `TriggeredAbilityNode` en position d'`effect` pour la règle 390.2
(Delayed Trigger — « When I hold, **at the start of your next Main Phase**, you may
move… », Iascylla `unl-050-219` ; Blue Sentinel `unl-087-219`/`unl-087a-219`), les deux
sites étant explicitement commentés et rule-cités. Mais `TriggeredAbilityNode` n'est pas
membre de `EffectNode`, donc les 3 artefacts étaient invalides. Une **enveloppe** à un
champ plutôt que d'ajouter `TriggeredAbilityNode` dans l'union : l'union reste fermée aux
habiletés nues (sinon n'importe quel trigger pourrait s'imbriquer n'importe où en silence),
et le nœud nomme explicitement le concept de la règle 390.2. Distinct de `DelayedEffectNode`,
dont la chose surveillée est un OBJET futur (filtre/binding) — ici c'est une PHASE, qui
n'a aucun objet sur quoi filtrer.

**Orphelin supprimé** : `sfd-245-221.json`, artefact généré dont la carte n'existe plus
dans `cards.normalized.json` (seul fichier resté en `schemaVersion` 2.127, jamais
régénéré). Le corpus passe à 1180 cartes / 1180 artefacts, sans orphelin ni manquant.

**Garde-fou** : `tests/Plugin/Riftbound/Ast/CardAstSchemaContractTest.php` vérifie
désormais les deux sens — aucune propriété non déclarée, **et** aucune propriété `required`
manquante. Il aurait attrapé 3 des 4 causes ci-dessus. Il reste volontairement un
contrôle de NOMS de propriétés : types, enums et résolution des unions `oneOf` demandent
une vraie dépendance de validation JSON Schema, que le projet n'a toujours pas.

**Tout est plié dans `schemaVersion` 2.129** (une seule régénération pour l'ensemble de la
session, 2.129 n'ayant jamais été committé).

### Session 2026-08-01 (suite) — les 10 premières cartes de `report-unresolved`

Sur demande explicite : générer, lire les 10 premières non résolues, les corriger une par
une dans l'ordre. **9 sur 10 faites.** 131 → **117 diagnostics**, 106 → **94 cartes**,
**1086/1180 (92.0%)**. Corpus toujours **1180/1180 conforme** au schéma, zéro régression
hors `ven-`, `bin/phpunit` 69 tests (seul l'échec préexistant `OpenAiSchemaCompatibility`).

Les 10 se regroupaient en 4 familles, pas 10 problèmes distincts :

**1. `ven-016`/`ven-019`/`ven-019a` (+ la condition de `ven-001`) — « 4 or fewer ».**
Le tokeniseur émet `[Number][Connector:or][Word]` pour « 4 or fewer runes » ET pour « 3 or
more other gear », qui résolvait déjà : seul le dernier mot diffère. Il manquait donc un
déterminant `at_most`, miroir exact de `at_least`. **Pas** replié sur `up_to` bien que les
deux se lisent comme un plafond : `up_to` est une permission de SÉLECTION (« choose up to
two units », le joueur peut en prendre moins), `at_most` ici est une BORNE DE COMPTE dans
une `ExistenceConditionNode`. Même mot en anglais, deux concepts de jeu — les confondre
rendrait une condition indistinguable d'un choix.

**2. `ven-001` — modificateur de coût sur le coût d'activation, avec condition.**
« [Empower] [E]5. This ability costs [E]3 less if you control 4 or fewer runes. »
`buildEmpower` découpe désormais à la première fin de phrase (même split que `buildEquip`
pour Equip) et parse la seconde phrase. Deux adaptations de `DynamicCostReductionParser`,
toutes deux documentées par cette classe comme des limites volontaires : `appliesTo` forcé
à `ability_activation_cost` (le sujet est littéralement « This ability »), et le « if »
FINAL découpé avant l'appel — laissé en place, toute la clause « if you control 4 or fewer
runes » serait silencieusement perdue, le nœud résolvant quand même mais faux. D'où le
nouveau champ `CostModifierNode.condition` : ce modificateur vit dans
`ActivatedAbilityNode.costModifiers`, qui — contrairement à une réduction portée par une
habileté Static — n'a aucun nœud englobant avec un emplacement de condition.
Débloque aussi `ven-032`/`ven-050` (« for each rune you control »), soit 3 cartes de plus
que la seule `ven-001`.

**3. `ven-005`/`ven-006` — marqueur de phase caché DANS la condition.**
« If you control fewer runes than an opponent **at the start of your Beginning Phase**,
give me +1 [Might] this turn. » Lue comme Static, la clause de phase finit à l'intérieur
de la condition, où `InEffectConditionParser` n'en fait rien — et l'habileté se
prétendrait permanente au lieu de se déclencher une fois par Beginning Phase. Nouveau
`StaticAbilityParser::tryParsePhaseTriggerInsideCondition()`, frère de
`tryParseTrailingPhaseTrigger` (qui traite le même marqueur quand il traîne le CORPS) :
même réordonnancement « marqueur, virgule, corps », seule la provenance des morceaux
change. Le reste de la clause devient la condition du trigger.
Plus `InEffectConditionParser::tryParseControlCountComparison()` pour « you control fewer
X than an opponent » — une comparaison de DEUX COMPTES, placée juste avant
`tryParseSubjectExistenceOrEvent` qui, ouvrant sur les mêmes mots « you control »,
l'aurait sinon lue comme « il existe une rune que tu contrôles » en jetant silencieusement
toute la comparaison. `ComparisonConditionNode` + `CountValueNode` existaient déjà : aucun
ajout de schéma.

**4. `ven-021`/`ven-021a` — « If I'm [Empowered] ».** Une branche dans
`tryParseSelfStateClause`, à côté de `mighty`. `is_empowered` existait déjà (ajouté avec
les mots-clés Vendetta). « Empowered » n'a aucune entrée Lexicon et reste un `Word` brut —
vérifié en exécutant le Lexer sur le texte réel, pas supposé.

**5. `ven-010` — Bonus Damage + « card with this name ».** Les deux concepts existaient :
`ModifierEffectNode.attribute='bonus_damage'` (rule 712-715) est exactement ce que
`unl-020-219` produit déjà. Nouvelle méthode SŒUR plutôt qu'une généralisation de celle
d'`unl-020` : les deux diffèrent sur ce qui compte — événements là-bas
(`EventCountValueNode`), objets ici (`CountValueNode`). Garder la carte qui marche
intouchée. Nouveau champ `SelectorFilterNode.sharesNameWithSource` (rule 132 Name, rule
103.2.b « same named card ») ; à noter que « with this name » apparaît aussi sur
`sfd-190/191/192-221` mais **uniquement dans le reminder text** du mot-clé Unique, jamais
parsé — `ven-010` est donc son premier usage contraignant.

**Erreur attrapée en cours de route par le garde-fou** : ma première version de la
comparaison de comptes posait une clé `controller` sur le `TargetNode` lui-même. Le nœud
résolvait parfaitement, mais `TargetNode` n'a pas cette propriété — le contrôleur vit sur
le FILTRE. `CardAstSchemaContractTest` l'aurait attrapée ; c'est exactement la classe de
bug qu'il a été écrit pour voir.

**Non faite : `ven-004`** — « You ignore [Tank] while assigning combat damage here. »
Voir §8 : c'est un vrai concept nouveau (3 cartes Vendetta), pas un trou de câblage, et le
vocabulaire de portée reste à trancher.

### Session du 2026-08-01 — les 4 dernières cartes (100%), schéma 2.130 → 2.131

Point de départ : `report-unresolved` listait 6 diagnostics sur 4 cartes, toutes `ven-*`.

- **`ven-132-166` (Fallen Feline)** — « When you play me, name a spell. / While I'm at a
  battlefield, opponents can't play spells with that name. » Le schéma 2.130 avait DÉJÀ
  préparé les trois pièces (`NameTagEffectNode.names='card_name'`,
  `SelectorFilterNode.hasNamedCard`, `ModifierEffectNode.permissionFilter`) sans que le
  code parseur ne soit écrit — vérifier ce point avant de re-concevoir quoi que ce soit.
  Ajouté : le littéral `['name','a','spell']` dans `EffectWrapperParser` (jumeau de
  `['name','a','tag']` de The List), et le trailer `['with','that','name']` dans
  `PermissionModifierParser`. Ce trailer était **silencieusement jeté** : sans lui la
  carte interdisait TOUS les sorts adverses, pas seulement celui nommé.
- **`ven-137-166` (Shady Spectacles)** — squelette exact
  `tryParseAttachedCopyOfChosenUnit`, posé juste à côté de `tryParseAttachedTextCopy`
  (Svellsongur `sfd-059-221`, la carte sœur : même clause « As this is attached to a
  unit, », même trailer « for as long as this is attached to it »). Trois différences que
  le chemin générique rate silencieusement, toutes documentées dans le code : c'est
  l'unité ÉQUIPÉE (`role='attached_to'`) qui devient la copie (donc copie COMPLÈTE, pas
  de `copyScope` — le `text_only` de Svellsongur n'existe que parce que LUI copie sur un
  Gear) ; la SOURCE est une unité réellement choisie (donc étape `choose` + binding) ;
  et « another » exclut l'unité équipée, pas ce Gear (un Gear n'est pas une unité, donc
  `excludes: role='self'` serait une exclusion vide qui laisserait la carte copier une
  unité sur elle-même).
- **`ven-157-166` (Dragon Roost)** — « Any player may pay [Rainbow][Rainbow] as an
  additional cost to play a Dragon. If they do, they play it to this battlefield. »
  Deux champs neufs sur `AdditionalCostAbilityNode` (schéma 2.131) : `payer`
  (même nom et même convention null-veut-dire-le-contrôleur que `CostGatedEffectNode.payer`,
  ajouté pour Altar of Blood) et `appliesTo` (la carte TAXÉE, ici un Dragon quelconque —
  partout ailleurs c'est « me »/« this », donc implicite et laissé non représenté).
  `PlayCostAbilityParser` accepte désormais le sujet `any player may` en plus de
  `you may`. La conséquence « If they do, … » est construite à la main : passer par
  `SequenceEffectParser` donnait deux pronoms pointant sur un `targetBindingId` null —
  valide au schéma, mais désignant le vide.
- **`ven-164-166` (Sandswept Tomb)** — « Each spell that chooses one or more units here
  that are friendly to it costs [Rainbow] less. » Nouveau `SelectorFilterNode.targetsFilter`
  (schéma 2.131) : la généralisation à valeur de CLASSE du prédicat `targets_me` existant,
  qui ne sait dire que « choisit cette carte-ci » (tout ce dont Irelia avait besoin).
  Nouveau rôle `controller_of_filtered_object` pour « friendly TO IT » : ami du contrôleur
  du SORT, qui n'est pas forcément celui du champ de bataille — `controller: 'friendly'`
  (toujours relatif au contrôleur de la capacité) aurait été faux. Le « here » est ici
  porteur de sens et devient `is_at_my_battlefield`, contrairement au « here » nu jeté
  ailleurs. **Piège vérifié au tokenizer** : « chooses » canonicalise en `choose` (token
  Action) alors que « choose » nu canonicalise en `chosen` (token Target) — deux formes
  du même verbe anglais, deux canoniques différentes ; la première version du squelette
  ne matchait rien à cause de ça.

**Bug silencieux trouvé au passage (hors périmètre initial, corrigé).**
`PlayCostAbilityParser` ne gardait que `$costResult[0]` : une suite de symboles comme
`[E]1[Fury]` parse en PLUSIEURS `CostNode`, et tous les suivants étaient jetés. Trois
cartes concernées, dont Dragon Roost lui-même (1 Rainbow enregistré au lieu de 2) —
c'est-à-dire un coût strictement moins cher qu'imprimé. `costChoices` accepte désormais
un tableau de 2+ `CostNode` comme UNE alternative (les entrées de `costChoices` sont un
OU ; à l'intérieur d'une entrée c'est un ET), même motif simple-ou-tableau que
`consequence`. Corrige `sfd-013-221` (Blast Corps Cadet) et `sfd-109-221` (Akshan).

**Piège de compteur partagé** : `appliesTo` tirait d'abord son binding du même compteur
que les `cost_binding_N`. Comme ces compteurs sont globaux à un run de corpus entier, ça
renumérotait le `cost_binding_N` de toutes les cartes parsées APRÈS Dragon Roost — 7
fichiers de diff ne disant strictement rien. Compteur séparé.

Vérification : `1181/1181` résolues, `report-unresolved` vide, diff normalisé =
**6 fichiers** (les 4 cartes visées + les 2 coûts tronqués), `1180/1180` conformes au
schéma (`python3` + `jsonschema`), `php bin/phpunit` 68/69 (échec
`OpenAiSchemaCompatibilityTest` PRÉ-EXISTANT — vérifié en re-testant le schéma committé).

## 8. Trous connus, documentés et volontairement laissés ouverts

- **`EventDictionary.json` avait été écrasé par `EffectDictionary.json` — RÉPARÉ le
  2026-08-02.** Symptôme : contenu strictement identique à l'EffectDictionary (même clé
  `effects` au lieu de `events`, mêmes 40 entrées, seul un octet final différent), et **33 des
  39 événements réellement émis par les AST** sans aucune entrée (`conquered`, `held`,
  `became_mighty`, `entered_board`, `card_played`…). Rien ne l'a signalé : le schéma continuait
  de valider, puisque l'autorité réelle est `$defs.EventId` de `CardAst.schema.json`.
  La règle **370.1.a** nomme le vice de forme : « An event is the singular moment that results
  from a **Game Action** being performed **or from a Game Object changing state** ». Le fichier
  écrasé ne contenait que la première moitié — les actions — pas la seconde, qui est
  précisément ce que les déclencheurs observent.
  **Origine, trouvée par `git log`** : le commit `baffc1b` (« Refactor EventDictionary
  structure… Remove deprecated events, add refined actions ») a substitué les actions aux
  événements, et **la version a reculé de 1.8 à 1.6** — le signe qu'on mélangeait deux
  lignées. Le bon contenu vivait encore en `d4b089f` (v1.8, clé `events`, 36 événements).
  **Réparation** : restauration de la v1.8 puis complétion des 12 événements ajoutés depuis
  par le schéma (`became_empowered`, `entered_trash`, `combat_ended`, `burn`, `might_changed`…),
  chacun décrit à partir de l'ancrage règle que le `$comment` de `$defs.EventId` documente
  déjà — aucune formulation inventée. Résultat en **v2.0, 48 événements, identiques à l'enum
  et dans le même ordre**, et **0 événement orphelin** sur les 1 180 AST.
  **Règle de préséance, désormais écrite dans le docblock de `TriggerVerbMap`** : en cas de
  désaccord, le schéma gagne et c'est le dictionnaire qu'on corrige. Le dictionnaire apporte
  ce que l'enum n'a pas — ancrage règle, alias, paramètres de déclencheur — mais ne fait
  jamais autorité.
  *Suite donnée le 2026-08-02* : `PROJECT_GUIDELINES.md` corrigé (les trois compteurs étaient
  faux : 27→40 effets, 25→48 événements, 22→26 mots-clés) et `Schema/README.md` réécrit.
  Restent les mentions dans `Resources/Prompt/**` et le `README.md` racine, qui décrivent le
  pipeline de génération par LLM — supprimé le même jour, voir l'entrée suivante.

- **La chaîne LLM a été supprimée (2026-08-02).** `Core/Llm/OpenAiClient`,
  `Core/Llm/LlmClientInterface`, `Analyzer/CardAstGenerator` et
  `Analyzer/CardAstConsistencyChecker` : aucun appelant, vestiges de l'époque où le texte des
  cartes était analysé par un modèle. Le pipeline déterministe `Ast/` les avait remplacés.
  Retirer `OpenAiClient` seul était impossible — `CardAstGenerator` déclare
  `LlmClientInterface` au constructeur, donc l'autowiring cassait ; les quatre partent
  ensemble. `JsonDecoder` est conservé (utilisé par `RiftboundReportUnresolvedNodesCommand`).
  Nettoyés aussi : le service dans `config/services.yaml` et les trois `OPENAI_*` de `.env`.
  **Ne pas réintroduire ce chemin** — `PROJECT_GUIDELINES.md` pose le runtime comme
  explicitement non-LLM, et la génération CardAst est une fonction pure du texte des règles
  et des dictionnaires fermés.

- **Deux schémas vides supprimés (2026-08-02).** `CardKnowledge.schema.json` et
  `DeckKnowledge.schema.json` faisaient **3 octets** (`{}`) avec zéro consommateur. Un
  contrat vide est pire que pas de contrat : il se lit comme une garantie qui n'existe pas —
  constaté en cherchant ce que la couche `DeckKnowledge` attendait de l'analyse de deck, pour
  ne trouver qu'un `{}`. L'intention des couches 1 et 2 reste écrite là où elle a sa place,
  dans `PROJECT_GUIDELINES.md` §3. **`CardAst.schema.json` est désormais le seul schéma du
  projet**, et le seul réellement consommé (11 fichiers).

- **Deux `effectId` sans ancrage dans une action nommée (constaté 2026-08-02).** Le contrôle
  croisé `EffectDictionary` ↔ actions 408-444 est propre à deux exceptions près, dans les
  deux sens :
  - `444. **Pay**` est une action des règles **sans `effectId`**. Probablement volontaire —
    payer est une mécanique de coût, modélisée par `CostNode` plutôt que par un effet — mais
    ce n'est écrit nulle part.
  - `return` et `place_in_zone` sont des `effectId` **qui ne correspondent à aucune action
    nommée**. `return` n'apparaît jamais sous la forme `NNN. **Return**` ; il n'existe qu'en
    prose (« return it to your hand »). C'est gênant parce que `return` est l'`effectId`
    central de la borne d'usage (`usage-bound.md`) : toute la récursion trash → main repose
    dessus. Les 7 autres `effectId` hors 408-444 sont bien ancrés ailleurs (`recall` → 454,
    `gain_xp` → 728, `take_additional_turn` → 734, `gain_control` → 188, `win_game` → 194,
    `gain_point` → 471, `spend_buff` → 745).
  À trancher : soit documenter que `return`/`place_in_zone` sont des primitives de zone
  dérivées de la 108 (mouvements entre zones) plutôt que des actions de la 407, soit les
  renommer. Ne rien changer avant d'avoir tranché — `return` est utilisé par tout le corpus.

- **`OpenAiSchemaCompatibilityTest` a été SUPPRIMÉ (2026-08-02).** Les entrées de journal
  ci-dessus parlent d'un « échec pré-existant » et de suites `68/69` ou `69/70` : c'était
  lui, et il n'existe plus. **La suite est verte, 86/86.** Ne pas le chercher, ne pas le
  recréer. Il vérifiait que `CardAst.schema.json` respecte les contraintes des Structured
  Outputs d'OpenAI — pas de `const`, pas de `oneOf`, `additionalProperties: false` partout.
  Deux raisons de le retirer plutôt que de le réparer : (a) plus rien n'envoie ce schéma à
  un LLM, `OpenAiClient` n'a aucun appelant, et le runtime est explicitement non-LLM
  (`PROJECT_GUIDELINES.md`) ; (b) le `const` qu'il refusait est **délibéré** — c'est ainsi
  que chaque nœud épingle son `kind`, et le schéma le documente. Un test qui contraint la
  conception au nom d'un consommateur disparu produit exactement le bruit qu'il a produit :
  un échec permanent que chaque session devait ré-expliquer. Si un jour le schéma doit
  repasser dans un LLM, la contrainte se pose sur une **projection** du schéma, pas sur le
  schéma lui-même.

- **« Ignorer un mot-clé » (`ven-004-166`, `ven-061-166`, `ven-158-166`)** — non
  construit, en attente d'une décision de modélisation. Les trois cartes : « You ignore
  [Tank] while assigning combat damage here », « Ignore [Deflect] while paying this
  spell's cost », « Players ignore [Deflect] while paying for spells and abilities
  choosing something here ». Ce n'est pas `remove_keyword` : retirer Tank d'une unité
  l'enlèverait pour tout le monde, alors qu'ignorer ne vaut que pour un joueur donné dans
  un contexte donné. Ancrage règles solide et net — la clause « while … » de chaque carte
  ne fait que redire le domaine que la règle donne déjà au mot-clé : rule 815.1.c (« Tank
  alters how players can elect to assign combat damage during combat ») et rule 809.1.c
  (Deflect fait payer du Power **en payant** pour choisir). Ce qui reste ouvert : (a)
  `ignore` n'a **aucun canonique Lexicon** (reste un `Word` brut, vérifié), (b) faut-il
  une opération `ignore_keyword` sur `ModifierEffectNode` avec un vocabulaire de portée
  fermé (`assigning_combat_damage` / `paying_to_choose`), ou la portée est-elle redondante
  puisqu'impliquée par le mot-clé ? (c) le « here » de `ven-004`/`ven-158` a besoin d'une
  portée de lieu que `ModifierEffectNode` n'a pas. Ne pas construire avant d'avoir tranché
  (b) et (c) — inventer le vocabulaire au jugé est précisément ce que
  `docs/PROJECT_GUIDELINES.md` interdit.

- **Résolution générale pronom→binding Choose** — "its"/"it" dans une phrase
  référençant un objet choisi dans une phrase PRÉCÉDENTE reste NON câblée de façon
  générale, malgré le fix Tideturner (§7) : ce fix reconnaît un squelette de phrase
  EXACT plutôt que de résoudre le pronom génériquement. Le mécanisme de binding EXISTE
  (`TargetNode.bindingId`, `ReferenceNode.role='target_binding'` + `targetBindingId`)
  mais n'est câblé nulle part de façon générale — grep sur `targetBindingId'] = ` dans
  `Ast/Grammar/*.php` : les SEULES résolutions réelles actuelles sont le cas spécial
  mutual-damage d'une session antérieure (`resolveMutualParticipants()`) et
  `tryParseChooseThenSwapMove()` de cette session (Tideturner uniquement) ; partout
  ailleurs (`EffectSubjectParser`, `TargetPhraseParser`, `InEffectConditionParser`,
  `EffectWrapperParser`), le pronom résout en `targetBindingId: null` — un binding
  JAMAIS rempli, silencieusement dangling. Généraliser nécessiterait de suivre "quel
  est le dernier binding établi" à travers `SequenceEffectParser::parse()` (qui
  connaît déjà `$this->nextBindingId` mais ne le passe à aucun sous-parseur) — pas
  fait, volume/cartes concrètes concernées non mesuré cette session.
- **`sfd-198-221`** — "Play a 2 Might Sand Soldier unit token FOR EACH Equipment you
  control." : le scaling "for each X" du nouveau `tryParseTokenCreation()` (§7) délègue
  à `TargetPhraseParser::parse()` pour résoudre X, qui échoue sur "Equipment" seul (un
  TAG sans mot de cardType/déterminant devant — "Equipment" n'est jamais précédé de
  "a"/"each" ici). Gap pré-existant dans `TargetPhraseParser`, pas nouveau ni propre à
  cette carte (le même `for each` scaling échouerait pareil ailleurs, ex.
  `ModifierGrantParser`) — 1 carte isolée, documenté plutôt que corrigé. La carte a
  aussi une seconde phrase ("Then ready two of them.") qui référence les tokens
  fraîchement créés via "them" — `CreateTokenEffectNode` n'a pas de `bindingId`
  actuellement, autre gap lié si cette carte est reprise.
- **`unl-160-219`** — "Play two :rb_energy_1: :rb_might: Bird unit tokens with
  [Deflect]." : une icône Energy-1 apparaît là où un chiffre de Might est attendu (les
  4 autres cartes "N Might Bird unit token" du corpus n'ont jamais cette forme) —
  probable défaut de la donnée source normalisée, pas un vrai nouveau patron
  grammatical. `tryParseTokenCreation()` refuse honnêtement (bail out) plutôt que de
  deviner ; retombe sur l'ancien comportement `_unparsedContext`, pas une régression.
- **`unl-174-219` (Shard of Undoing)** — clause de phase supplémentaire dans un trigger
  ordinal ("during your Beginning Phase"), voir §7.
- **`unl-110-219` (Clash of Giants)** — "Choose two units" (binding unique
  `quantity=2`), pas de rôle "premier/second membre d'une paire" dans le schéma, voir
  §7 (échange mutuel de dégâts).
- **`ogn-071-298` (Party Favors)** — déjà résolu avec des concepts dédiés
  (`ChooseOptionEffectNode`, `ForEachChoiceEffectNode`, rôle `chosen_player`) — bon
  exemple de référence si un futur cas similaire réapparaît.
- **"for each" dans une conséquence de coût additionnel** (2 cartes) — référence
  implicite à la cible du coût additionnel lui-même, pas encore résolu
  (`PlayCostAbilityParser::parseReduceMyCost`).
- **`unl-188-219` (Hextech Gauntlets)** — "non-symbol token interrupting a symbol cost
  run", cas différent de la régression Mistfall (celui-ci concerne une réduction de coût
  dynamique, pas un "and exhaust"), pas encore investigué.
- **Validation JSON Schema réelle absente du pipeline** (`NoopJsonSchemaValidator`) —
  voir §2. Le seul filet de sécurité actuel est la mesure diff avant/après sur tout le
  corpus ; une vraie validation attraperait les schémas structurellement invalides
  immédiatement plutôt que de compter sur ça.
- **RÉSOLU cette session (schéma 2.95, voir §7 `unl-051-219`)** — le motif "look
  at/reveal the top N card(s) of your Main Deck" perdant la POSITION (top/bottom) est
  comblé : nouveau `ZoneRefNode.position`, `ActionEffectParser::tryParseRevealTop()`
  élargi à `effectId='predict'` (le verbe "look") en plus de `'reveal'`. 23+ fichiers
  déjà "résolus" corrigés silencieusement. Reste : les cartes utilisant une
  STRUCTURE DE SUJET différente ("Each opponent reveals the top card of THEIR Main
  Deck" — ogn-025-298 — passe par un chemin `for_each_player` distinct, non couvert
  par ce fix) peuvent encore avoir le même trou ; non ré-audité exhaustivement après
  ce fix, seule la forme verbe-en-tête directe est confirmée corrigée.
- **`sfd-050-221`/`sfd-050a-221` (Azir, Ascendant)** — "you may attach one of its
  Equipment to me" (dans le `then` du `conditional` sur `is_equipped`) perd tout son
  contenu (`target=null`, `_unparsedContext=['one','of','its','Equipment','to','me']`)
  SANS lever de diagnostic — même classe "0 diagnostic mais faux" que d'autres trous
  déjà documentés. Nécessiterait un concept "un objet parmi les Equipment attachés à
  une référence liée" (partitif depuis un objet lié, pas une zone) — pas construit
  cette session, la carte comptait déjà comme "résolue" avant et après ce fix (seuls
  les 2 VRAIS diagnostics de la carte ont été corrigés, voir §7).
- **`InEffectConditionParser::ADJECTIVE_STATE_WORDS['attach'] = 'is_equipped'`** —
  "equipped" ET "attached" canonicalisent vers le MÊME token Action 'attach' (vérifié
  contre le tokenizer réel). Mappé vers `is_equipped` uniquement parce qu'aucune carte
  du corpus n'utilise "it's attached" à cette position exacte pour l'instant — si une
  carte future en ajoute une, il faudra désambiguïser par le TYPE de l'objet lié
  (unit → `is_equipped`, gear → `is_attached`), pas par le mot seul. Même famille de
  piège que les régressions "buff"/"you"-"friendly" de sessions antérieures.
- **`unl-020-219` (Dancing Grenade) — reste 1 sous-problème après le fix de cette
  session (voir §7 pour les 2 déjà résolus)** — "If they do, this deals 1 additional
  Bonus Damage FOR EACH TIME THIS SPELL HAS DEALT DAMAGE THIS TURN." Rule 713 confirme
  que le Bonus Damage est TOUJOURS un amendement d'une action Deal EN COURS, jamais une
  action autonome — ici, l'action Deal amendée est celle de la RELECTURE du sort
  elle-même (déclenchée par le step précédent), un rattachement récursif à une
  ré-exécution du sort qu'aucun mécanisme actuel ne représente. `EventCountValueNode`
  couvrirait le compte auto-référentiel ("for each time this spell has dealt damage
  this turn" → `eventId='deal_damage', of={role:'self'}`) SI le rattachement existait —
  seule la pièce "amender le Deal en cours de relecture" manque. 1 carte, pas construit
  cette session (deviner une approximation aurait contredit la règle citée).
- **`unl-051-219`/`unl-051a-219` (Ivern, Nurturer) — 2 sous-problèmes SILENCIEUX
  restants (0 diagnostic, carte comptée "résolue" depuis le fix ci-dessous, voir §7)** :
  (1) sélection PARTITIVE "a unit FROM AMONG THEM" — choisir un élément parmi un
  groupe déjà lié (`reveal_target_1`), un filtre + une référence de binding combinés
  simultanément, jamais câblé nulle part dans ce pipeline (le mécanisme
  `target_binding` existant est toujours soit un pronom NU soit un filtre NU, jamais
  les deux à la fois) — les mots "from among them and draw it" tombent dans
  `_unparsedContext` de l'action 'reveal' SANS diagnostic ; (2) "recycle THE REST" —
  le complémentaire d'une sélection partitive (tout ce qui n'a PAS été choisi dans un
  groupe lié), concept absent également — "the rest" tombe pareillement dans
  `_unparsedContext` de l'action 'recycle'. Ni (1) ni (2) ne lèvent de diagnostic
  (l'action 'reveal'/'recycle' elle-même RÉSOUT, juste incomplètement) - même classe
  de bug "0 diagnostic mais faux" que d'habitude, PAS corrigée cette session (hors
  scope du fix ci-dessous, qui n'a résolu que le 3e sous-problème, celui qui LEVAIT
  effectivement un diagnostic).
- **RÉSOLU cette session (voir §7 `unl-016-219`/`unl-035-219`)** — "and enter
  ready/exhausted" comme second grant d'un Static composé (`unl-016-219` Scorchclaw,
  `unl-035-219` Monch). Résolu SANS nouveau nœud de schéma : restructuration de
  `KeywordAbilityResolver`/`AstAssembler` (la seconde option envisagée ici) pour
  qu'une seule phrase produise DEUX `AbilityNode` top-level (un Static + un
  `ReplacementAbilityNode` partageant la même condition) via un marqueur interne
  `_companionReplacement`, jamais exposé dans la sortie finale.
- **`unl-211-219` (Forgotten Library)** — "While you control this battlefield, WHEN YOU
  PLAY A SPELL, if you spent [E]4 or more, [Predict]." Un `AbilityShapeClassifier`
  cassé pour "While <condition>, when <trigger>...", jamais rencontré avant : la
  classifieur route tout ce qui commence par "While"/"As" vers Static par défaut (sauf
  le sous-cas Replacement "enter ready"), donc `StaticAbilityParser` essaie de lire
  "when you play a spell, if you spent..." comme un SUJET de cible ordinaire et échoue.
  `TriggeredAbilityNode.condition` existe déjà dans le schéma mais n'est JAMAIS
  construit nulle part dans le pipeline (`AstAssembler::buildTriggeredAbility` code en
  dur `'condition' => null`) — le mécanisme correct existe, juste jamais câblé.
  Corriger proprement demanderait (1) une branche classifieur dédiée "While X, when Y"
  → Triggered, (2) extraire "While X," comme `TriggeredAbilityNode.condition` (besoin
  d'injecter `InEffectConditionParser` dans `AstAssembler`, qui ne l'a pas
  actuellement). 1 seule carte du corpus avec ce motif — pas construit cette session.
- **`unl-181-219`/`unl-226-219`/`unl-226-star-219` (Virtuoso)** — après le fix
  `triggering_play` de cette session, il ne reste qu'UN second diagnostic sur ces 3
  cartes : "Then, if there are FOUR SPELLS BANISHED WITH ME, put each in its trash,
  channel 4 runes, and draw 1." "Banished WITH ME" fait référence à la règle 393
  (Linked Abilities)/427.3.a : les cartes bannies PAR l'effet banish de CETTE carte
  spécifique restent LIÉES à elle, distinctes d'objets bannis par un autre effet du
  même nom. Aucun champ existant ne représente "objets dans une zone, liés à une
  source spécifique" (`ZoneRefNode` n'a que `owner`/`location`, pas de concept de
  lien) — un vrai nouveau concept "Linked Abilities", pas construit cette session
  (1 carte, 3 impressions).
- **RÉSOLU (schéma 2.98, voir §7)** — "your Gold [ADD] an additional [E]1"
  (`sfd-201-221`/`sfd-249-221`, Chem-Baroness) : nouveau `ResourceBonusModifierNode`,
  câblé par analogie avec `BonusDamageModifierNode`.
- **RÉSOLU (schéma 2.99, voir §7)** — `sfd-211-221` (Marai Spire) : nouveau
  `CostModifierNode.appliesTo='matching_keyword_additional_cost'` + `appliesToKeywordId`.
- **RÉSOLU (schéma 2.100, voir §7)** — `sfd-213-221` (Ornn's Forge) : nouveau
  `CostModifierNode.appliesToOrdinal`, réutilisant `OrdinalOccurrenceConditionNode`.
- **`sfd-044-221` (Legion Quartermaster)** — "As an additional cost to play me, return
  a friendly gear to its owner's hand." Compte "résolue" (0 diagnostic) mais
  MAL-CLASSIFIÉE : produit un `StaticAbilityNode` dont le modifier est une simple
  `ActionEffectNode(return)`, au lieu d'un `AdditionalCostAbilityNode` (schema-légal,
  sémantiquement faux — même classe que les autres trous "0 diagnostic mais faux").
  Découvert en creusant `sfd-207-221` cette session (voir §7), pas dans le périmètre
  de ce fix, pas corrigé.
- **`effectId='attach'` a AUCUNE destination** — `ActionEffectNode` capture l'Equipment
  ciblé (`target`) mais n'a aucun champ pour "attach EQUIPMENT TO UNIT" (l'objet auquel
  on l'attache), contrairement à `move`/`play`/`return` qui ont `toZone`. Trouvé en
  creusant `sfd-184-221` (Relentless Pursuit) cette session : "attach an Equipment...
  to it" perd "to it" dans `_unparsedContext` SANS diagnostic (carte comptée "résolue"
  quand même, le seul VRAI diagnostic de la carte était ailleurs — voir §7). Même gap
  confirmé sur `sfd-011-221` (Angle Shot, déjà "résolue" avant cette session) : "Attach
  that Equipment to that unit" perd "to that unit" (ET "or detach that Equipment from
  that unit", une clause alternative jamais du tout regardée) de la même façon. Corriger
  proprement demanderait un nouveau champ (`attachTo: TargetNode|null`, `toZone` n'étant
  pas la bonne forme puisque la destination est un OBJET, pas une zone) — pas construit
  cette session (repéré en marge d'un autre fix, documenté plutôt que généralisé
  immédiatement). `sfd-011-221` a aussi "an Equipment WITH THE SAME CONTROLLER" (un
  filtre de contrôleur DYNAMIQUE comparé à un objet lié, alors que
  `SelectorFilterNode.controller` n'accepte qu'une valeur fixe `'friendly'|'enemy'`) —
  un second sous-problème distinct, également non résolu.
- **RÉSOLU cette session (schéma 2.97, voir §7 `unl-057-219`)** — `sfd-138-221`
  (Windsinger) et le trou `SelectorFilterNode.statComparisons` plus généralement sont
  comblés : "with N Might or less/more" et "with less/more Might than X" sont
  maintenant câblés dans `TargetPhraseParser` (12 cartes du corpus au total).
- **`unl-117-219` (Arachnoid Horror)** — "I can be played to an occupied battlefield if
  an enemy unit is alone there. Friendly units can be played to an occupied battlefield
  if an enemy unit is alone there." Compte "résolue" (0 diagnostic) mais SILENCIEUSEMENT
  FAUSSE : `permissionId='play_to_occupied_battlefield'` est construit sans AUCUNE
  condition, perdant entièrement "if an enemy unit is alone there" — le permis devient
  "toujours autorisé" au lieu de "autorisé seulement si...". Découvert en creusant
  `unl-124-219`/`unl-143-219` (même sous-concept "alone" ⟺ exactement 1, voir §7), pas
  corrigé cette session : `PermissionId`/le mécanisme `grant_permission` n'a actuellement
  aucun slot pour une condition par-instance (contrairement à `UseRestrictionNode.condition`,
  qui gate l'ability ENTIÈRE, pas une décision de destination ponctuelle) — nécessiterait
  soit un nouveau champ sur le `ModifierEffectNode(operation='grant_permission')`, soit
  une réutilisation détournée de `duration.while_condition` (sémantiquement imprécis :
  ce n'est pas un état continu mais une condition évaluée AU MOMENT de jouer vers CETTE
  battlefield précise). 1 carte, à reprendre si l'investissement est confirmé.
- **`unl-140-219` (Conscription) — RÉSOLU cette session (voir §7)** — a aussi révélé et
  corrigé une régression corpus-wide en cours de route (`ActionEffectParser`'s
  continuation "and"/"then" élargie à un verbe nu a d'abord cassé
  `ogn-071/134/138-298`, "channel N rune(s) EXHAUSTED" partageant le canonical `exhaust`
  avec l'action autonome — corrigé avant tout commit en exigeant au moins un mot après
  le verbe candidat).
- **`sfd-044-221` (Legion Quartermaster) — incohérence de modélisation révélée par la
  session "phase de coût additionnel" (§7)** : "As an additional cost to play me, return
  a friendly gear to its owner's hand." est un coût additionnel MANDATORY sur un
  permanent, mais est modélisé comme un `static` (pas un `additional_cost`) — il ne fait
  donc PAS partie des 4 nœuds `optional=false` de l'audit corpus (Cruel Patron, Heedless,
  Stalking Wolf, Sacrifice). Cohérent en apparence (0 diagnostic) mais route par un
  chemin différent des autres coûts mandatory de permanent. Non corrigé cette session
  (hors périmètre du bug de phase des SORTS) — à harmoniser si confirmé.
- **`unl-166-219` (Stalking Wolf) — conséquence `unresolved` pré-existante** : "As an
  additional cost to play me, kill a Bird/Cat/Dog/Poro... **You may play me to its
  battlefield** (even if you don't have other units there)." La 2e phrase (placement
  conditionnel du permis de jeu) tombe en `consequence: {kind: unresolved}` — le même
  gap "play me to a specific battlefield" que d'autres cartes. Intact cette session (le
  chemin `additional_cost` "play me" a été délibérément laissé mot pour mot inchangé) —
  documenté, pas nouveau.
- **`unl-163-219` (Mageseeker Investigator) — GAP documenté, non résolu (péage de
  mouvement scalé)** : "Opponents must pay :rb_rune_rainbow: for each unit beyond the first
  to move multiple units to my battlefield at the same time." Les opposants paient 1
  Rainbow PAR unité au-delà de la première lorsqu'ils déplacent PLUSIEURS unités vers mon
  battlefield SIMULTANÉMENT. Reste `{kind: unresolved}` (diagnostic "static ability verb
  after subject was not have/has, ni cost-reduction ni permission catalog"). C'est un
  **PÉAGE "must pay X to <action>"** : ni un `grant_permission` ni un `restrict_permission`
  (le catalogue permission ne modélise QUE autorisé/interdit, pas "autorisé mais à un
  coût"). Analogue CONCEPTUEL = Deflect (rule 809 : "cost an amount of Power ... more to
  play as an additional cost for each time they choose me") — mais Deflect est un KEYWORD
  opaque (résolu comme `keyword`, jamais décomposé en nœud de schéma), donc aucun nœud
  "payer-pour-agir" réutilisable n'existe. SEULE carte du corpus avec ce motif, AUCUN
  numéro de règle propre (bespoke). Résolution propre = concevoir un nouveau nœud de péage
  (payeur=`opponents`, coût=1 Rainbow, scaling `for each <X> beyond the first`, action
  déclenchante="move ≥2 units to my battlefield at the same time"), à marquer comme
  hypothèse text-grounded (même niveau de confiance que `is_open`/`combat_tied`). Volume 1
  carte — délibérément laissé ouvert sur demande de l'utilisateur, à reprendre avec une
  vraie phase de conception plutôt qu'un cas mineur.
- **Tests `bin/phpunit` cassés, PRÉ-EXISTANTS et sans rapport** (prouvés en rejouant sur
  le code stashé avant les changements de la session §7 phase) : un test attend qu'une
  clé JSON Schema (`const`) soit absente du schéma alors que `CardAst.schema.json` en
  contient plusieurs dizaines (un par node kind) depuis toujours — jamais causé par le
  travail CardAst ; à corriger séparément si le harnais de test doit repasser au vert.

## 9. Prochaine étape

**1181/1181 (100%) résolues ; 1180/1180 conformes au schéma ; schéma 2.131.**
`report-unresolved` ne retourne **plus aucune carte** : le corpus Vendetta inclus est
intégralement résolu pour la première fois. `Cards skipped (exceptions)` est à **0**.

**Il n'y a donc plus de « prochaine carte » au sens `report-unresolved`.** Comme la
dernière fois que ce cas s'est produit (à 952/952, avant Vendetta), la suite du travail
sur ce pipeline consiste à reprendre les trous « 0 diagnostic mais silencieusement
faux » documentés en §8, que `report-unresolved` ne peut pas voir par construction — il
ne détecte que les diagnostics levés.

Les 4 dernières cartes (toutes `ven-*`) ont été traitées lors de la session du
2026-08-01 ; voir la fin du §7 pour le détail. Rappel : **`NoopJsonSchemaValidator`
reste actif** — « 100% résolu » veut dire « aucun nœud `unresolved` restant », pas
« toute la sémantique est prouvée correcte ».

Backlog historique (avant cette session, conservé pour mémoire — tout est traité) :

| Diagnostic restant | Occ. |
|---|---|
| `unrecognized leaf effect` | 11 |
| sujet de static ability non reconnu | 8 |
| condition `if` embarquée non reconnue | 6 |
| `trigger clause: unknown_verb` | 4 |
| trailer de mot-clé dépendant non résolu | 3 |
| verbe de static ability non reconnu | 3 |
| coût Empower en alternatives (`ven-163-166`, un modificateur de coût mal aiguillé) | 1 |
| `trigger clause: unknown_subject` | 1 |

Deux chantiers restants, à arbitrer avec l'utilisateur plutôt qu'à présumer :

1. **La conformité au schéma est FAITE : 1180/1180.** Le corpus valide intégralement
   contre `CardAst.schema.json` (vérifié hors PHP avec `python3` + `jsonschema`), pour la
   première fois. Voir le détail des 4 causes en fin de §7.
   `CardAstSchemaContractTest` garde les deux sens (propriété non déclarée, propriété
   `required` manquante). **Ce n'est pas une preuve de justesse sémantique** : « conforme »
   veut dire « la forme respecte le contrat », pas « le sens est bon » — les cas de §8
   restent invisibles à cette validation comme à `report-unresolved`.
2. **Ajouter une vraie dépendance de validation JSON Schema** (aucune n'est installée ;
   `NoopJsonSchemaValidator` est là faute de mieux). Tant qu'il n'y en a pas, la
   validation complète se fait à la main hors PHP, et `CardAstSchemaContractTest` ne
   couvre que les NOMS de propriétés — ni les types, ni les enums, ni la résolution des
   unions `oneOf`. C'est maintenant le maillon faible du garde-fou.

Rappel de méthode inchangé : les cas « 0 diagnostic mais silencieusement faux » de §8 ne
sont visibles NI par `report-unresolved` NI par la validation de schéma — seule
l'inspection du JSON généré les attrape.

Historique (avant Vendetta) : **952/952 (100%)** — le corpus d'alors était entièrement
résolu, `report-unresolved` ne retournait plus AUCUNE carte (voir §2 pour le détail des 3
dernières cartes traitées : `unl-219-219`, `unl-t04`, `unl-t08`). Il n'y avait donc
**plus de "prochaine carte" au sens `report-unresolved`** —
la suite du travail sur ce pipeline, si l'utilisateur souhaite continuer, consiste à
reprendre un des trous "0 diagnostic mais silencieusement faux" documentés en §8
(ex. `unl-148-219`/`sfd-090-221`/`unl-218-219` ci-dessous, ou tout autre trou listé en
§8) plutôt qu'à suivre `report-unresolved` (qui ne peut plus rien indiquer par
construction — il ne détecte que les diagnostics levés, pas les cas silencieusement
faux). Rappel important : **`NoopJsonSchemaValidator` reste actif** (§2/§8) — "100%
résolu" signifie "aucun nœud `unresolved` restant", pas "toute sémantique est
prouvée correcte".

Historique (session précédente, pour mémoire) : le scope `unl-*` était confirmé —
continuer STRICTEMENT dans l'ordre `report-unresolved` (rappel constant depuis
plusieurs sessions : ne jamais sauter à une carte "neuve" avant d'avoir
traité/documenté celle qui précède).

Résumé condensé de cette session (détail complet en §2/§7, chronologique) : `unl-166-219`
(Stalking Wolf) → `unl-169-219` (Ashe, Focused, rule 390.5 Delayed Linked Ability) →
`unl-170-219` (Atakhan, `linkedCostBinding`) → `unl-172-219`/`unl-172a-219` (LeBlanc,
Fragmented) → `unl-174-219` (Shard of Undoing) → `unl-177-219`/`unl-177a-219` (Ivern,
Friend to All, `grant_tag` + choix collectif de tags) → `unl-181-219` (Virtuoso,
`is_banished_with_me` + fix corpus-wide du binding "it" après "play a TYPE", 17 cartes) →
`unl-186-219` (Death from Below, `alternateCost` rule 356.1.a) → `unl-188-219`/
`unl-189-219` (Hextech Gauntlets/Bashful Bloom, `costModifiers`/`ability_activation_cost`
enfin câblés) → `unl-190-219` (Lilting Lullaby, `PermissionId.play_spells`) → `unl-194-219`
(Shadow, `is_at_battlefield` réutilisé + fix "attacking here") → `unl-196-219` (Daisy!,
`TagCoverageCountValueNode`, 3 sous-problèmes) → `unl-198-219` (Moonfall, fix corpus-wide
"to that battlefield" + "units there", ~9 cartes bonus) → `unl-204-219` (Keeper's Verdict,
`ZoneRefNode.position='top_or_bottom'` + `sfd-169-221` bonus) → `unl-205-219` (Abandoned
Hall, `controllerRef` pour "they control") → `unl-215-219` (Star Spring,
`FirstTimeTriggerParser` objet+"here" + fix corpus-wide `matchZoneTrailer`'s "its/their
base", 8 cartes bonus) → `unl-206-219` (Altar of Blood, `CostGatedEffectNode.payer`) →
`unl-210-219` (Forbidding Waste, skeleton sœur de Wuju Bladesman + `controllerRef`) →
`unl-211-219` (Forgotten Library, `AbilityShapeClassifier`/`AstAssembler` : "While X, when
Y," routé et strippé comme Triggered) → `unl-214-219` (Ripper's Bay, `EventId.returned` +
`TriggerVerbMap` — le mécanisme voix-passive existait déjà). Schéma **2.115 → 2.127**.

**Méthodologie établie cette session, à réutiliser** :
- Vérifier zéro-régression via un script Python dédié (`normalize_and_diff.py` — canonicalise
  `binding_N` par ordre d'apparition + neutralise `schemaVersion`) plutôt qu'un `diff -rq`
  brut (voir §5).
- Un `git stash push -- <fichiers>` PARTIEL revient au dernier COMMIT, pas à "juste avant
  cette session" — si un fichier porte aussi du travail non-committé d'une session
  PRÉCÉDENTE, ce travail réapparaît comme un "faux positif de diff" dans le snapshot
  "before" (pas une vraie régression, vérifier avant de s'inquiéter). Dès qu'une session a
  ajouté une dépendance de constructeur (ex. injecter un nouveau parser dans
  `AstAssembler`), un stash partiel CASSE LA COMPILATION du pipeline au lieu de produire un
  diff silencieux (`[ERROR] Failed to build the parser pipeline` dans le log) — dans ce cas
  utiliser un stash COMPLET de `src/` comparé au commit HEAD à la place.
- Ajouter un nouveau champ optionnel à un nœud PARTAGÉ par de nombreux sites de construction
  (ex. `ActionEffectNode`) avec une valeur par défaut `null` INCONDITIONNELLE produit un
  diff massif inutile (541 fichiers observés une fois) — toujours ajouter la clé
  CONDITIONNELLEMENT (`if (isset($value)) { $array['champ'] = $value; }`).

**Trou connu laissé ouvert (hors scope de cette session)** : `unl-148-219`
("Play a unit banished with this.") et `sfd-090-221` ("Play all units banished with this,
ignoring their costs.") partagent le concept `is_banished_with_me`/rule 395-397 tout juste
câblé pour Virtuoso, mais restent NON traitées — pas dans l'ordre `report-unresolved`
actuel (elles "résolvent" déjà avec 0 diagnostic, silencieusement fausses comme Virtuoso
l'était). `unl-218-219` ("When a player plays a unit here, they may pay [E]1 to [Buff]
it.") partage le trigger `any_player`+"here" de `unl-205-219`/`unl-215-219` MAIS a EN PLUS
deux pronoms dangling ambigus ("they"=joueur, "it"=carte) dans la MÊME habileté — le
scoping `controllerRef`-only de `fillDanglingControllerRefsWithFixedRole` ne suffit pas
ici (aucun des deux pronoms dangling n'est dans un `controllerRef`). À reprendre
explicitement si l'utilisateur le demande (voir §2 pour le détail complet).

**Ces 3 cartes ont été traitées cette session** (voir §2 pour le détail) :
`unl-219-219` (Vaults of Helia — déjà réparée par un fix antérieur, juste régénérée),
`unl-t04` (Buff — `restrict_permission`/`multiple_buffs`), `unl-t08` (XP Tracker — 3
skeletons reminder-only → `sequence[]` vide). `report-unresolved` est maintenant vide.

```bash
php bin/console riftbound:ast:generate --show-diagnostics
```

Pour confirmer qu'aucune carte n'est retombée non-résolue après un futur changement :

```bash
php bin/console app:riftbound:cards:report-unresolved --limit=20
```
