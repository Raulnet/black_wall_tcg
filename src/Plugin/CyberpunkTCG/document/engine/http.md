# Le contrat HTTP du moteur Rust de Cyberpunk TCG — contenu `3.8`

<a id="contrat"></a>

Ce document dit le **contenu** des onze routes de jeu de `cyberpunk_tcg`, toutes servies : ce que chacune lit sous
l'enveloppe, et ce qu'elle rend sous `result` ou `refusal`. La **forme** commune — l'enveloppe,
les deux versions, les statuts, les erreurs — est [`native/core/CONTRACT.md`](../../../../../native/core/CONTRACT.md) ;
la version du contenu est `routes::CONTENT` (`native/cyberpunk/src/routes.rs`), publiée par `GET /health`. **Le contenu `3.8`** accepte `gains` dans la `synthesis` d'une [`campaign`](#campaign), avec `combos`, et écrit alors [ce que chaque chaîne rapporte](combos.md#gains) dans une synthèse au format `3.8` ([E18/2.5](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md#livree)) ; une campagne qui ne le demande pas reçoit la même réponse.
Le contenu `3.7` acceptait déjà `after` dans la `synthesis` d'une [`campaign`](#campaign), avec `journeys`, et écrit alors [la suite de chaque BREAK](../playbook/README.md#suite-break) dans une synthèse au format `3.7` ([E18/2.2](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md#livree)) ; une campagne qui ne la demande pas reçoit la même réponse.
Le contenu `3.6` acceptait déjà `journeys` dans la `synthesis` d'une [`campaign`](#campaign), avec `combos`, et `journeyPlays` à côté de `plays`, chaque play avec son intention ; il écrit alors [le parcours](../playbook/README.md#parcours) de chaque siège dans une synthèse au format `3.6` ([E18/2.1](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md#livree)) ; une campagne qui ne le demande pas reçoit la même réponse.
Le contenu `3.5` acceptait déjà `units` dans la `synthesis` d'une [`campaign`](#campaign), avec `values` ou `combos`, et écrit alors [le nombre d'Units et les vols possibles](../values/README.md#units) dans une synthèse au format `3.5` ([E17/2.10](../../../../../docs/tasks/cyberpunk/E17-playbook/2.10-le-releve-des-units-et-des-vols-possibles.md#livree)) ; une campagne qui ne les demande pas reçoit la même réponse.
Le contenu `3.4` acceptait déjà `plays` dans la `configuration` d'une [`campaign`](#campaign), et écrit alors [la ligne des plays nommés](combos.md#nommer) dans une synthèse au format `3.4` ([E17/2.4](../../../../../docs/tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md#livree)) ; une campagne qui n'en nomme aucun reçoit la même réponse.
Le contenu `3.3` acceptait déjà `rival_plays` dans la `synthesis` d'une [`campaign`](#campaign), avec `starts` et `counters`, et rend alors [le contre](combos.md#contre) de chaque issue dans une synthèse au format `3.3` ([E17/2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md#livree)) ; une campagne qui ne le demande pas reçoit la même réponse.
Le contenu `3.2` acceptait déjà `counters` dans la `synthesis` d'une [`campaign`](#campaign), avec sa limite sous [`combos`](#combos), et rend alors [les counters](counters.md) dans une synthèse au format `3.2` ([E17/2.9](../../../../../docs/tasks/cyberpunk/E17-playbook/2.9-le-releve-des-counters.md#livree)) ; une campagne qui ne les demande pas reçoit la même réponse.
Le contenu `3.1` acceptait déjà `starts` dans la `synthesis` d'une [`campaign`](#campaign), et rend alors [les issues des débuts](combos.md#issues) dans une synthèse au format `3.1` ([E17/2.1](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md#livree)) ;
PHP demande la version courante, puisqu'il peut demander les uns et les autres. Le contenu `3.0` comptait déjà [des chaînes](combos.md#chaine) sous [`combos`](#combos) :
la requête n'en porte plus les `links`, que le moteur relève de la partie, la configuration refuse `outside`, et la synthèse d'une campagne qui demande `combos` est au format `3.0` ([E17/2.8](../../../../../docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md#livree)). Deux formes existantes changeaient, donc la version est majeure, et un client en `2.x` est refusé, même pour une route qui rend la même réponse.
Le contenu `2.1` ajoutait déjà [`peakMemory`](#memoire) à côté de la synthèse d'une [`campaign`](#campaign) ([E17/2.7](../../../../../docs/tasks/cyberpunk/E17-playbook/2.7-la-memoire-d-une-campagne-affichee.md#livree)) ;
un client d'avant l'ignore. **Ce numéro n'est pas [celui de la synthèse](synthesis.md#versions)**, même quand ils s'écrivent pareil : les deux montent chacun pour soi.
Le contenu `2.0` changeait ce que `combos.limit` compte dans une [`campaign`](#campaign),
[toutes longueurs confondues](combos.md#limite), et n'écrivait plus les suites hors du graphe que si `synthesis` demandait `outside` ([E17/2.5](../../../../../docs/tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md#livree)) : une forme existante changeait, donc la version est majeure, et un client en `1.x` est refusé.
Une campagne sans `combos` et toute autre route rendaient la même réponse. Le contenu `1.12` ajoutait déjà
à la requête d'une [`campaign`](#campaign) la clef optionnelle [`progressEvery`](#progression) ([E14/5.3](../../../../../docs/tasks/cyberpunk/E14-simulations/5.3-la-progression-d-une-campagne.md#livree)) ;
une campagne qui ne la demande pas reçoit la même réponse. Le contenu `1.11` ajoutait déjà
à la requête d'une [`campaign`](#campaign) la clef optionnelle [`combos`](#combos), et à sa synthèse les combos des deux sièges ([E15/3.3](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md#livree)) ;
une campagne qui ne les demande pas reçoit la même réponse. Le contenu `1.10` ajoutait déjà
à la synthèse d'une [`campaign`](#campaign) les [comptes de la recherche](synthesis.md#recherche) d'un siège qui cherche ([E15/3.2](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.2-les-comptes-de-la-recherche.md#livree)) ;
une campagne sans recherche reçoit la même réponse. Le contenu `1.9` ajoutait déjà le comportement `mcts`, la clef optionnelle [`search`](#search) de `decide`, `play` et `campaign`, et `decision.scores` ([E15/3.1](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.1-le-comportement-mcts.md#livree)) ; toute
requête d'avant reçoit la même réponse. Le contenu `1.8` comptait déjà
dans `attackPower` le bonus de Power que l'{Attack} d'une Unit lui donne, tant que sa condition tient ([E16/2.4](../../../../../docs/tasks/cyberpunk/E16-values/2.4-la-power-d-un-bonus-declenche-par-l-attaque.md#livree)).
Le contenu `1.7` y comptait déjà toute Unit que rien n'empêche d'attaquer, avec la Power de son attaque
([E16/2.3](../../../../../docs/tasks/cyberpunk/E16-values/2.3-la-power-d-une-unit-sans-cible.md#livree)).
Le contenu `1.6` jouait déjà une campagne qui demande `values` et rendait toute synthèse au format `1.1`
([E16/3.1](../../../../../docs/tasks/cyberpunk/E16-values/3.1-la-campagne-additionne-les-values.md#livree)). Le contenu `1.5` gardait déjà
le voleur parti : le vol d'un effet offre et refuse les Gigs selon la dernière Power de la pièce, et rend l'état `1.17`
([E14/4.3](../../../../../docs/tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md#livree)). Le contenu `1.4` ajoutait déjà
[`campaign`](#campaign). Le contenu `1.3` tirait déjà
chaque hasard de sa source — qui choisit, le deck de chaque siège, les dés — et rend l'état `1.16`, dont `randomDraws` les compte
une à une : sous une même graine, une partie n'est plus celle du contenu `1.2`
([E14/0.1](../../../../../docs/tasks/cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md#livree)).
Le contenu `1.2` n'offrait déjà plus un Gig qu'une interdiction protège de son voleur, au vol d'une attaque comme au vol par un effet, et le refusait
([E14/0.4](../../../../../docs/tasks/cyberpunk/E14-simulations/0.4-le-vol-d-un-gig-par-un-effet-lit-les-interdictions.md#livree)).
Le contenu `1.1` nommait déjà par sa place un corps d'attaque parti dans une zone cachée, servait cachée l'option d'une source
cachée, et nommait la source qu'une réponse révèle
([E14/0.3](../../../../../docs/tasks/cyberpunk/E14-simulations/0.3-le-masquage-d-une-attaque-et-du-journal-corrige.md#livree)).

**Le moteur Rust fait foi** : une route rend ce que `referee::Referee` et `whole_game` rendent
([E12/5.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#livree)).

<a id="aujourd-hui"></a>
## Ce que les routes font

Chacune **lit son corps entièrement** — clefs exactes, types, l'état par le contrat d'état
([`state.md`](state.md), relu par `state::read_value`), la déclaration face à la graine puis ses jets, les comportements
dans leur liste fermée —, **puis répond `200` ou `422` pour tout état qu'une partie produit**. Tout autre état reçoit `400` : la garde rencontrée
le nomme par l'une des [deux erreurs](#erreurs-nommees), aucune route ne répond `501`.

| Route | Ce qu'elle sert |
|---|---|
| [`advance`](#advance) | chaque pas imposé de la mise en place, du tour, de l'attaque, des effets et des remplacements ; un état au repos rend `{"step":null,"skipped":[],"state":…}` |
| [`legal-actions`](#legal-actions) | l'offre entière de chaque genre de demande ; `{"offer":null}` quand rien n'est demandé |
| [`answer`](#answer) | chaque genre de réponse, ou son refus avec sa règle ; sans demande ouverte, le refus `nothing_asked` (`7.4` au tour 0, `8.1` ensuite) |
| [`play`](#play) | une partie entière, de deux listes au résultat |
| [`origin`](#origin), [`decide`](#decide), [`view`](#view), [`step`](#step), [`journal`](#journal), [`concede`](#concede) | [les six routes d'une session](#routes-e12) |
| [`campaign`](#campaign) | une campagne de simulations entière, dont elle ne rend que la synthèse |

Les pas, les demandes et les réponses sont décrits, règle par règle, dans [le point d'entrée du moteur](README.md) ; la
fiche qui a livré chacun est dans [E11](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/README.md) et
[E12](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md).

**Qui appelle ces routes** : `CyberpunkNativeGameEngine`, le fournisseur du contrat du Core
([ADR 0888](../../../../../docs/adr/0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md)), par lequel
passent [les sessions](README.md#le-reglage-des-sessions) et `cyberpunk:game:measure`, qui joue ses parties et, sous
`--speed=N`, les chronomètre, sans leur empreinte sous `--no-fingerprint`, plusieurs à la fois sous `--parallel=K`.

<a id="ecriture"></a>
## L'écriture à l'octet

`result` est écrit dans la forme de `json_encode($value, JSON_THROW_ON_ERROR)`, celle des snapshots en base (`state::to_php_json`, la
[E11/1.2](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/1.2-le-contrat-d-etat-le-json-relu-et-reecrit-a-l-octet.md#livree)) :
chaque objet dans l'ordre de clefs que le contrat d'état écrit, `/` écrit `\/`, tout caractère hors ASCII en `\uXXXX`, et
**un objet vide s'écrit `[]`** (`revealed` d'un pas qui ne montre rien).

**Comparer à l'octet** : le corps d'une réponse `200` est exactement
`{"contract":"1.5","content":"3.8","result":` + *result* + `}`. Les deux versions étant fixées par la requête, le préfixe est connu
d'avance : ce qui reste, sans le `}` final, est le `result` à l'octet. Une [`campaign`](#campaign) exceptée : `peakMemory` y précède `result`, et change d'un appel à l'autre.

<a id="l-etat"></a>
## L'état

Dans une requête comme dans une réponse, un état s'écrit **sa version à côté de son payload**, comme
`game_snapshots.schema_version` à côté de `game_snapshots.state` :

```json
{"version":"1.17","payload":{"seed":15,"randomDraws":{"chooser":2,"decks":[2,2],"dice":9},"turn":8,"…":"…"}}
```

- Une requête porte toute version du contrat (`1.0` à `1.17`), relue par `state::read_value`. Un état refusé est l'erreur `400 unreadable_state`, le message de
  `UnreadableState`.
- Une réponse porte toujours la version courante, `1.17`, et le payload que le moteur écrit.

<a id="declared"></a>
**`declared`** — la déclaration d'une partie **sans graine** (une partie de fixture) : `null` pour une partie à graine,
sinon l'objet que la déclaration écrit (`rolls`, `decks`, `legends`, `mulligans`, `answers`, `gigs`).
Une graine et une déclaration ensemble, ou aucune des deux, sont refusées avec le message de `chance/mod.rs`
(`400 bad_request`). Puis elle est lue comme `Declaration::fromArray()` la lit (ses clefs, une liste par siège, ses jets), et, sur un état
du tour 0, ses ordres (`decks`, `legends`, `mulligans`) sont résolus contre l'origine relue de l'état comme
`setup/declaration.rs` les résout ; un refus porte le message de `DeclarationRefused` (`400 bad_request`). Ses rangs sont ceux
de `setup/declaration.rs` : deux par jet, puis quatre mélanges et deux mulligans, chacun reconnaissant sa pile par ses
cartes (`PileOrder`). Sur un état du tour, aucun rang n'est déclaré : la Roll In se lit à l'état (E11/3.4). Un tirage que la déclaration ne donne pas à l'état reçu 
est aussi `400 bad_request`, `UndeclaredDraw` ou `RefusedDraw` le disant dans son message : l'état et la déclaration ne sont pas ceux d'une
même partie.

<a id="search"></a>
**`search`** — les réglages de la recherche du comportement [`mcts`](README.md#mcts), sur `decide`, `play` et `campaign` :

```json
{"playouts": 200, "exploration": 1.4142135623730951}
```

| Clef | Valeur |
|---|---|
| `playouts` | le budget d'une décision, un entier de 1 à 4 294 967 295 |
| `exploration` | la constante d'UCB1, un nombre d'au moins 0 |

- **Exigée par `mcts`, refusée sans lui** : sans budget, `400 bad_request`, « The behaviour `mcts` searches within a budget of playouts, and none is given
  (ADR 0913). » ; donnée là où rien ne cherche, elle est refusée aussi, jamais ignorée. `null` n'est pas une façon de la taire.
- **Un seul réglage par requête** : deux sièges `mcts` cherchent avec le même.
- **Le moteur n'en invente pas** : l'appelant la prend des [réglages de la machine](native-config.md#clefs), que `GET /health` rend. La requête dit donc
  tout ce qui se joue, et se rejoue seule.

<a id="advance"></a>
## `POST /cyberpunk_tcg/advance` — avancer d'un pas imposé

**Requête** : `state`, `declared`.

**`200 result`** — `Referee::advance()` sur l'état :

| Clef | Valeur | Écrite par |
|---|---|---|
| `step` | le pas pris, ou `null` si l'état est au repos (une demande ouverte, ou la partie finie) | `StepTaken` : `step`, `rules`, `seat`, `revealed`, `draws` |
| `skipped` | les effets que le pas a atteints sans les résoudre, `[]` sinon | `StepTaken.skipped`, chacun `SkippedEffect` |
| `state` | l'état laissé par le pas ; l'état reçu, réécrit, quand `step` est `null` | `StepTaken::$state` |

**La demande ouverte** est `state.payload.request` (`{seat, kind}`), que l'état porte : elle n'est pas répétée. Ses
actions légales sont la route `legal-actions`.

<a id="answer"></a>
## `POST /cyberpunk_tcg/answer` — répondre à la demande ouverte

**Requête** : `state`, `declared`, `seat` (un entier — un siège qui n'est pas demandé est un refus de règle, pas une
requête fausse), `action` (l'identifiant d'une action, `play_unit:s0-m06`).

**`200 result`** — `Referee::answer()` a accepté :

| Clef | Valeur | Écrite par |
|---|---|---|
| `fact` | le fait que la réponse laisse | `Fact` : `seat`, `kind`, `option`, `designates`, `actionId` |
| `paid` | les identités dépensées pour payer, dans leur ordre, `[]` sinon | `Answer::$paid` |
| `skipped` | les effets sautés par la réponse | `Answer.skipped`, chacun `SkippedEffect` |
| `state` | l'état après la conséquence, **avant** les pas imposés suivants | `Answer::$state` |

**`422 refusal`** — `Referee::answer()` a refusé ; l'état est inchangé et n'est pas renvoyé :

| Clef | Valeur |
|---|---|
| `code` | `action_refused` |
| `rule` | `ActionVerdict::$rule` — la règle de la demande, ou celle de la première condition qui refuse ; `7.4` ou `8.1` quand rien n'est demandé |
| `message` | `ActionVerdict::$reason`, mot pour mot |

<a id="legal-actions"></a>
## `POST /cyberpunk_tcg/legal-actions` — lister les actions légales

**Requête** : `state` seul — une offre ne tire jamais au hasard.

**`200 result`** : `{"offer": …}`, `Referee::offer()` écrite (`request` : `seat`, `kind`,
`label`, `rule`, et `effect` pour une demande d'effet ; `legalActions` : chacune `LegalAction`, dans l'ordre
servi), ou `{"offer": null}` quand aucune demande n'est ouverte.

<a id="play"></a>
## `POST /cyberpunk_tcg/play` — jouer une partie entière

**Requête** :

| Clef | Valeur |
|---|---|
| `decks` | deux listes, siège 0 puis siège 1, chacune `{"name", "list"}` : son nom (celui du fichier `Resources/Decks/*.txt` sans `.txt`) et son texte, lu par `deck/list.rs` |
| `seed` | la graine, un entier : l'origine est `setup/origin.rs::of()` |
| `behaviours` | le comportement de chaque siège, dans la liste fermée de `CpuBehaviour` (`baseline`, `random`, `mcts`) ; un autre est refusé avec le message de `UnknownCpuBehaviour` (`400 bad_request`) |
| `search` | **optionnelle** : [les réglages de la recherche](#search), exigés dès qu'un des deux sièges est `mcts` |
| `trace` | `true` pour recevoir chaque entrée de la trace, `false` pour l'empreinte seule |
| `fingerprint` | **optionnelle** : `false` pour une partie sans empreinte ni trace ; absente ou `true`, la réponse d'avant à l'octet ([sans empreinte](#play-sans-empreinte)) |

**`200 result`** — la partie jouée comme `whole_game.rs::play()` la joue, de l'origine à la fin :

| Clef | Valeur |
|---|---|
| `origin` | l'état d'origine, `{version, payload}` |
| `facts` | chaque fait, dans l'ordre, `Fact` — ce que `FactLog` rejoue |
| `end` | l'état final, `{version, payload}` ; `end.payload.result` dit le vainqueur et la cause |
| `fingerprint` | le SHA-256 hexadécimal de `json_encode(origin)` suivi, entrée par entrée, de `json_encode(entrée)` — l'empreinte de `whole_game.rs`, dont `document/engine/measure.md` publie les douze premiers caractères par paire |
| `trace` | `null` si `trace` vaut `false` ; sinon chaque entrée dans l'ordre : `{"step": StepTaken, "state": payload}` pour un pas imposé, `{"fact": Fact, "state": payload}` pour une réponse — les entrées que l'empreinte hache, l'état sans sa version |

<a id="play-sans-empreinte"></a>
**Sans empreinte** (E13/1.2, [ADR 0894](../../../../../docs/adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md)) —
avec `"fingerprint":false`, le moteur n'écrit ni ne hache aucun état en route. Le `result` a les mêmes clefs dans le même
ordre, `origin`, `facts` et `end` à l'octet près ceux de la même partie avec empreinte, et finit par
`"fingerprint":null,"trace":null`. `"trace":true` avec `"fingerprint":false` est refusé, comme une valeur qui n'est pas un
booléen (`400 bad_request`).

**`422 refusal`** — une liste refusée par `deck/requirements.rs` : `code` `deck_refused`, `rule` la première règle
de ses fautes ou `null` quand la faute n'en a pas (une ligne illisible, un nom inconnu), `message` les disant.
Une partie qui ne finit pas dans sa borne (`whole_game.rs`), ou qu'une garde arrête, est
un défaut du moteur : ici `500 engine_failure`, le message au journal du service.

<a id="la-duree"></a>
**La durée `engine`** — `play` et [`campaign`](#campaign) sont les seules routes où ce moteur se mesure
([les durées](../../../../../native/core/CONTRACT.md#durees)). Pour `play`, elle va de l'origine bâtie au résultat, les pas, les offres, les
réponses des comportements et la liste des faits, **le temps de l'empreinte et de la trace retiré**
(`native/cyberpunk/src/whole_game.rs`, « la durée »). Le `result` ne la porte pas.

<a id="routes-e12"></a>
## Les six routes d'une session

| Route | Ce qu'elle rend | Fiche | Son module |
|---|---|---|---|
| [`origin`](#origin) | l'état d'origine d'une partie | E12/2.1 | `setup/origin.rs` |
| [`decide`](#decide) | l'action qu'un siège CPU choisit | E12/2.2 | `routes/decide.rs`, `policy/` |
| [`view`](#view) | ce qu'un siège voit d'un état | E12/2.4 à 2.6 | `view/` |
| [`step`](#step) | ce qui a mené d'un état au suivant | E12/2.7 | `step/` |
| [`journal`](#journal) | les lignes d'une partie pour un siège | E12/2.8 | `journal/` |
| [`concede`](#concede) | l'état terminé par une concession | E12/3.4 | `referee/concession.rs` |

<a id="regles-communes"></a>
**Ce qui vaut pour les six** :

- `state` s'écrit comme [plus haut](#l-etat), `declared` aussi ([la déclaration](#declared)). Toutes les clefs d'une requête
  sont obligatoires, [`search`](#search) de `decide` exceptée ; une clef sans objet vaut `null`. Une clef manquante, en trop ou d'un mauvais type est `400 bad_request`,
  un état refusé `400 unreadable_state`.
- **`seat`** est le siège qui lit, `0` ou `1`, ou `null` là où la route l'accepte : l'appelant lit alors tout, sans masque,
  comme `$forSeat` `null` du contrat du Core. Autre chose est `400 bad_request`, `A seat is 0 or 1, not 2.`.
- **Rien de la session n'entre ni ne sort** : ni son identifiant, ni le nom d'un joueur, ni qui est humain. Un rang (`sequence`)
  n'est lu que par `journal`, qui en nomme plusieurs.

<a id="textes"></a>
**Où passe la ligne entre le moteur et les textes** ([ADR 0898](../../../../../docs/adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md)) :
un texte que le moteur calcule (`label`, `question`, `reason`, `text` d'un geste) est rendu par la
route, à l'octet. Ceux des classes d'affichage du plugin sont ajoutés à la réponse en PHP :

| Clef que la route ne rend pas | Classe PHP qui l'ajoute |
|---|---|
| `names`, `name`, `chosenNames`, `about.name` | `CyberpunkDesignationNames` |
| `awaiting.options` | `CyberpunkOptionTexts` |
| `cards` (le nom, le texte et les mots-clefs de chaque carte vue) | `CyberpunkCardInfo`, `CyberpunkKeywordRules`, des `card` de l'état rendu |
| `text` et `refusedReason` lisible d'une ligne du journal | `CyberpunkJournalText`, `CyberpunkRefusalText` |

**Ces classes ne lisent aucune classe du moteur** (E12/4.3) : la vue et la ligne servies, l'état stocké, et ce que les cartes impriment
([`CyberpunkPrintedCards`](../../Service/GameSetup/CyberpunkPrintedCards.php#sans-moteur)). Un refus lisible compare l'état stocké à
`view.state` du siège refusé, où une carte qu'il ne voit pas a perdu son identité.

<a id="origin"></a>
### `POST /cyberpunk_tcg/origin` — l'état d'origine, sans jouer

**Requête** :

| Clef | Valeur |
|---|---|
| `decks` | deux listes, siège 0 puis siège 1, chacune `{"name","list"}`, comme pour [`play`](#play) |
| `seed` | la graine, un entier, ou `null` pour une partie déclarée |
| `declared` | la déclaration, ou `null` pour une partie à graine |

**`200 result`** : `{"state": …}`, l'état que `setup/origin.rs::of()` rend, au rang 0 : aucun pas n'est pris. Avec une
déclaration, `payload.seed` est `null`, et la déclaration est jugée contre l'origine comme `setup/declaration.rs::of()` la juge ; elle n'est
pas renvoyée.

**Erreurs** : une liste refusée est `422 deck_refused`, la même que pour `play` ; une graine et une déclaration ensemble, ou aucune
des deux, `400 bad_request` avec le message de `chance/mod.rs` ; une déclaration refusée, `400 bad_request` avec celui de
`DeclarationRefused`.

<a id="origin-ordre"></a>
**Un seul refus est rendu, le premier dans cet ordre** : les clefs et leurs types ; la graine OU la déclaration ; la forme de la
déclaration (`Declaration::fromArray()`) ; la liste du siège 0, puis celle du siège 1 ; les ordres de la déclaration contre l'origine
(`setup/declaration.rs`). Depuis la forme, c'est l'ordre de `CyberpunkDeclaredGames::start()`. `declared` ne vaut que `null` ou un objet : une
déclaration vide s'écrit `{}`, et non le `[]` de `json_encode()`.

```json
{"contract":"1.5","content":"3.8","decks":[{"name":"gig_control_ggy","list":"…"},{"name":"hanako_control_bbg","list":"…"}],"seed":1,"declared":null}
```

```json
{"state":{"version":"1.17","payload":{"seed":1,"randomDraws":{"chooser":0,"decks":[0,0],"dice":0},"turn":0,"…":"…"}}}
```

<a id="decide"></a>
### `POST /cyberpunk_tcg/decide` — ce qu'un siège CPU répond

**Requête** :

| Clef | Valeur |
|---|---|
| `state` | l'état, sa demande ouverte |
| `declared` | la déclaration, ou `null` |
| `seat` | le siège qui répond, `0` ou `1` ; jamais `null` |
| `behaviour` | un nom de la liste fermée de `CpuBehaviour` ; `null` pour une partie déclarée, dont aucun comportement ne répond, et obligatoirement |
| `answered` | pour une partie déclarée, combien de réponses ce siège a déjà données depuis l'état où la déclaration commence : le rang de la suivante (`DeclaredAnswers::rank()`), un entier d'au moins 0. `null` pour une partie à graine, et obligatoirement |

**`200 result`** : `{"decision": …}`.

| Clef | Valeur | Écrite par |
|---|---|---|
| `decision.actionId` | l'action, à remettre telle quelle à [`answer`](#answer) | `PolicyAnswer::$actionId`, `DeclaredAnswers::at()` |
| `decision.decidedBy` | ce qui a répondu : la politique du genre de demande, `random_legal_action`, `mcts:{budget}`, `only_legal_action`, ou `declared` | `PolicyAnswer::$decidedBy`, `DeclaredAnswers::DECIDED_BY` |

`decision` vaut `null` quand la déclaration n'a plus de réponse pour ce siège : le point est atteint. La route **choisit et n'applique
rien** ; une réponse déclarée hors de l'offre est rendue, et c'est `answer` qui la refuse.

**Erreurs** : un comportement inconnu est `400 bad_request`, avec le message de `UnknownCpuBehaviour` que `play` rend déjà ; un
comportement sans politique pour la demande, `400 bad_request` avec celui de `NoPolicyForRequest`. Un siège qui n'est pas demandé est
`422 action_refused`, la règle et le message de `answer`. Quand aucune demande n'est ouverte, `422 action_refused` aussi, la règle de
`answer` (`7.4` au tour 0, `8.1` ensuite) et un message propre à la route, celui de `answer` citant l'action qu'on lui donne :

```json
{"code":"action_refused","rule":"8.1","message":"No seat is asked anything: seat 0 has nothing to decide."}
```

<a id="decide-random"></a>
**`random` tire une action légale** (E12/2.3), chacune de même chance, par la graine de `state.payload` et l'état reçu : la même
requête rend toujours la même réponse. Le tirage est `Randomizer::getInt(0, n − 1)`, la place de l'action dans l'offre de `n`
actions, sur un `Xoshiro256StarStar` amorcé par les 32 octets bruts de
`sha256("random:{seed}:{empreinte}")` ; l'empreinte est le SHA-256 hexadécimal du JSON de l'état, sans sa version. Il ne touche ni à
`randomDraws` ni aux tirages de la partie, et ne demande aucune clef de plus. Les politiques de `baseline` ne lisent que l'offre.

<a id="decide-mcts"></a>
**`mcts` cherche, et rend ses notes** : `decision.scores`, une entrée par action offerte sous son identifiant. La clef est **absente** de toute autre réponse, une
demande à une seule action comprise.

```json
{"decision":{"actionId":"pass_turn","decidedBy":"mcts:50","scores":{"pass_turn":{"score":31,"decisive":null,"wins":17,"draws":0,"losses":14},"…":{"…":"…"}}}}
```

`score` est le nombre de tirages qui ont essayé l'action : l'action rendue a le plus haut, et leur somme est le budget. `wins`, `draws` et `losses` sont ce qu'ils ont
donné au siège. `decisive` vaut `null` : la recherche ne pondère aucune lecture. **Ces identifiants disent la main du siège**, comme son offre.

**Des [exemplaires réunis](README.md#les-exemplaires-reunis) gardent chacun leur entrée** : la première de l'offre, celle qui se joue, porte tous leurs tirages ; les autres portent
zéro partout. Un zéro dit donc « réunie avec une autre », ou, sous un budget plus petit que l'offre, « jamais essayée ».

<a id="decide-ordre"></a>
**Un seul refus est rendu, le premier dans cet ordre** : les clefs ; l'état ; la graine OU la déclaration, puis ce qu'elle porte ; le
siège, `0` ou `1` ; `behaviour` et `answered` ; l'offre de l'état, comme pour [`legal-actions`](#legal-actions), même quand la
déclaration répondrait ; la demande et son siège.

```json
{"contract":"1.5","content":"3.8","state":{"version":"1.17","payload":{"…":"…"}},"declared":null,"seat":0,"behaviour":"baseline","answered":null}
```

```json
{"decision":{"actionId":"go_first","decidedBy":"go_first"}}
```

<a id="view"></a>
### `POST /cyberpunk_tcg/view` — ce qu'un siège voit

**Requête** :

| Clef | Valeur |
|---|---|
| `state` | l'état entier |
| `seat` | `0`, `1`, ou `null` pour l'état sans masque |
| `action` | un identifiant que ce siège a composé depuis sa vue, une carte cachée y étant nommée par sa place (`call_legend:s0-legends-02`), à relire en identités ; `null` sinon |

**`200 result`**, dans cet ordre. Le sens de chaque clef est dans [`state.md`](state.md#projection) :

| Clef | Valeur | Écrite par |
|---|---|---|
| `masked` | `true` pour un siège, `false` sans siège | `view/mod.rs` |
| `viewer` | le siège qui lit | `view/mod.rs` |
| `turn`, `phase`, `firstPlayer`, `activeSeat` | ceux de l'état | `view/mod.rs` |
| `awaiting` | la demande ouverte, ou `null` : `{seat,kind,label,rule}` ; `effect`, `attack` et `question` selon la demande ; un corps parti dans une zone cachée au siège y est nommé par sa place | [`view/awaiting.rs`](../../../../../native/cyberpunk/src/view/awaiting.rs), [`view/arrivals.rs`](../../../../../native/cyberpunk/src/view/arrivals.rs) |
| `legalActions` | l'offre, au seul siège demandé, `[]` sinon : `{id,kind,label,rule,designates,cost,gain}` | [`view/mask.rs::actions()`](../../../../../native/cyberpunk/src/view/mask.rs), [`view/prices.rs`](../../../../../native/cyberpunk/src/view/prices.rs) |
| `acts` | `{play,sell,call,attack,effects}` au siège que `main_phase` demande, `null` sinon | [`view/acts.rs`](../../../../../native/cyberpunk/src/view/acts.rs) |
| `legendCall` | `{label,cost,reason}`, ou `null` | [`view/legend_call.rs`](../../../../../native/cyberpunk/src/view/legend_call.rs) |
| `board` | `{seats,attack}` | [`view/board/mod.rs`](../../../../../native/cyberpunk/src/view/board/mod.rs), [`view/mask.rs`](../../../../../native/cyberpunk/src/view/mask.rs) |
| `effects` | `{queue,resolving,suspended,replaced,sights}` | [`view/effects.rs`](../../../../../native/cyberpunk/src/view/effects.rs) |
| `costs` | `[{id,cost}]`, sa main ; les deux mains sans siège | [`view/readings.rs`](../../../../../native/cyberpunk/src/view/readings.rs) |
| `result` | `{winner,cause,rule}`, ou `null` | [`view/readings.rs`](../../../../../native/cyberpunk/src/view/readings.rs) |
| `state` | l'état masqué, sans sa version : `seed` et `randomDraws` absents, une carte cachée `{id,hidden,state}`, un corps d'`attack` ou d'`effects.replaced[].fight` parti dans une zone cachée au siège nommé par sa place | [`view/mask.rs::state()`](../../../../../native/cyberpunk/src/view/mask.rs), [`view/hidden.rs`](../../../../../native/cyberpunk/src/view/hidden.rs), [`view/mask.rs`](../../../../../native/cyberpunk/src/view/mask.rs) |
| `action` | l'identifiant reçu, ses places relues en identités ; `null` si la requête n'en porte pas | `view/mask.rs::unmask()` |

**Toute clef de ce tableau est toujours là** : `null` ou `[]` y est une réponse (`acts` d'un siège qu'on ne demande pas, `legalActions`
de l'autre), et la clef `unserved` que la [forme commune](../../../../../native/core/CONTRACT.md) prévoit pour un moteur qui n'en rend pas
encore une est absente.

Ce que `project()` rend et que la route ne rend pas : `game` et `sequence`, à la session ; `step` et `journalSteps`, qui ont leur route ;
et [les textes](#textes). **`action` est la seule clef qui dise une identité cachée** : elle est pour l'appelant, qui la remet à
`answer`, jamais pour le siège.

<a id="view-offres"></a>
**Les offres et les effets**, leurs clefs dans leur ordre :

| Objet | Clefs |
|---|---|
| `legalActions[]` | `id`, `kind`, `label`, `rule`, `designates`, `cost` (`null` quand l'action ne paie aucun €$), `gain` (`1` pour `sell_for_turn`, `null` sinon). Une carte cachée est nommée par sa place, puis la liste triée de nouveau par `id` ; une demande d'effet garde l'ordre de son offre |
| `awaiting.effect.arrivals` | pour un nombre qui ajuste un Gig : par désignation (`n1`, `n-1`, `n0`), `value` et `streetCred`. La clef est absente pour tout autre nombre |
| `acts.play`, `acts.sell` | `count`, `text`, ou `null` |
| `acts.call` | `cost`, `text`, ou `null` |
| `acts.attack` | `count`, `cards`, `text`, ou `null` |
| `acts.effects[]` | `id` (celui de l'offre), `card`, `line`, `label`, `text` |
| `legendCall` | `label`, `cost`, `reason` (`null` quand l'appel est offert, sinon `cause`, `rule`, `text`) |
| `effects.queue[]` | `effect`, `seat`, `source`, `card`, `line`, `text` ; dans l'ordre où la file est servie |
| `effects.resolving`, `effects.suspended` | les mêmes, puis `next` ; ou `null` |
| `effects.replaced[]` | `card`, `printed`, `line`, `text`, `verb`, `cards`, `dice`, `applied` |
| `effects.sights[]` | `card`, `printed`, `owner`, `zone`, `seats` ; sans siège, toutes |

Une source que le siège ne voit pas est nommée par sa place, sa carte et son texte à `null`.

<a id="view-board"></a>
**`board`** est le même pour les deux sièges et sans siège, à la source d'un modificateur de power près. Ses clefs, et ce que chacune
veut dire, sont dans [`view/board/mod.rs`](../../../../../native/cyberpunk/src/view/board/mod.rs) ; leur ordre :

| Objet | Clefs |
|---|---|
| `seats[]` | `seat`, `counts` (`hand`, `deck`, `field`, `legends`, `eddies`, `trash`, `removed`), `payable`, `readyLegends`, `gigs`, `streetCred` (`null` sans un Gig), `bodies`, `legendsAway`, `eddies` (`ready`, `total`), `dice` (`fixer`, `gig`) |
| `bodies[]` | `id`, `zone` (`field`, `legends`), `power`, `modifiers`, `state`, `lag`, `gears`, `cannotAttack` (`2.6`, `9.3.1.1` ou `null`), `cannotAttackReason` (`cause`, `card`, `text`, ou `null`), `goSolo` (`text`, `rule`, ou `null`) |
| `modifiers[]` | `source`, `card`, `amount`, `duration` (celle de l'effet, ou `persistent`). Une source que le siège ne voit plus est nommée par sa place et sa `card` est `null` |
| `legendsAway[]` | `card`, `zone` (`field`, `removed`), `text` |
| `dice.fixer[]`, `dice.gig[]` | `id`, `owner`, `shape`, `value`, `min`, `max` |
| `attack` | `null`, ou `attacker`, `target` (`null` contre le Gig area), `chosen`, `toSteal` (`null` contre une Unit) |

**Erreurs** : aucune propre. Un identifiant illisible est rendu tel quel : c'est `answer` qui le refuse. Un état dont
l'attaque nomme une carte qu'aucune zone ne tient, ou un Program, n'a pas de vue : `400 bad_request`, le message nommant la garde.

L'état `setup-first-or-second` lu par le siège 0, `board` et les sièges abrégés :

```json
{"contract":"1.5","content":"3.8","state":{"version":"1.17","payload":{"…":"…"}},"seat":0,"action":"go_first"}
```

```json
{"masked":true,"viewer":0,"turn":0,"phase":null,"firstPlayer":null,"activeSeat":null,"awaiting":{"seat":0,"kind":"first_or_second","label":"Premier ou second","rule":"7.5.2"},"legalActions":[{"id":"go_first","kind":"go_first","label":"Jouer premier","rule":"7.5.2","designates":[],"cost":null,"gain":null},{"id":"go_second","kind":"go_second","label":"Jouer second","rule":"7.5.2","designates":[],"cost":null,"gain":null}],"acts":null,"legendCall":{"label":"Call a Legend","cost":1,"reason":{"cause":"turn","rule":"11.14.2.1","text":"ce n'est pas votre tour"}},"board":{"seats":["…","…"],"attack":null},"effects":{"queue":[],"resolving":null,"suspended":null,"replaced":[],"sights":[]},"costs":[],"result":null,"state":{"turn":0,"…":"…"},"action":"go_first"}
```

<a id="step"></a>
### `POST /cyberpunk_tcg/step` — ce qu'un rang a fait

**Requête** :

| Clef | Valeur |
|---|---|
| `before` | l'état du rang d'avant, `{version,payload}` |
| `after` | l'état du rang lu, `{version,payload}` |
| `declared` | la déclaration, ou `null` |
| `seat` | `0`, `1`, ou `null` |
| `by` | ce qui a écrit le rang, l'une des trois formes ci-dessous |

| `by` | Ce qui est rejoué | Forme de `step` |
|---|---|---|
| `{"kind":"imposed"}` | `Referee::advance(before)` | `step/view.rs::imposed()` |
| `{"kind":"answer","seat","action","decidedBy"}` | `Referee::answer(before, seat, action)`, l'action par ses identités ; `decidedBy` est recopié, `null` pour un humain | `step/view.rs::answer()`, `powers` ajouté par `step/powers.rs` |
| `{"kind":"concession","seat"}` | `Concession::of(before, seat)` | `step/view.rs::conceded()` |

**`200 result`** : `{"step": …}`, les clefs de chaque pas dans [`step/view.rs`](../../../../../native/cyberpunk/src/step/view.rs) et
[`step/powers.rs`](../../../../../native/cyberpunk/src/step/powers.rs), masquées pour un siège par
[`view/mask.rs::step()`](../../../../../native/cyberpunk/src/view/mask.rs). **`{"step":null}` quand le rejouer ne laisse pas exactement
`after`** : une réponse, jamais une erreur. C'est aussi la réponse à une action que la règle refuse, à un pas imposé quand un
siège est demandé, à une concession refusée (la partie est finie, le siège n'est ni 0 ni 1), et au pas d'une partie à graine stocké avant
l'état `1.16` qui avait tiré : ses tirages ne se reprennent plus ([la relecture](state.md#tirages-1-16)).

<a id="step-sans-tirages"></a>
**Une partie sans graine tire de sa déclaration.** `declared` `null`, ou une déclaration refusée contre l'origine de la partie :
aucun tirage n'est donné, rien n'est rejoué, `{"step":null}` — le refus est rattrapé. Une concession ne tire pas :
son pas est rendu quand même.

**`powers` n'est que sur une réponse** : une carte jouée, une attaque. [`step/powers.rs`](../../../../../native/cyberpunk/src/step/powers.rs)
documente aussi `powers.given` pour un pas imposé, mais ni le rejeu ni l'avance d'une session ne l'appelle là : la route ne le rend pas.

**Deux textes restent au plugin** : `chosenNames` et `about.name` sont absents de la réponse ([les textes](#textes)).

Le rang 0 (`{"kind":"origin"}`) et un rang recopié par un retour arrière (`{"kind":"rollback","from":n}`) ne se demandent pas :
l'appelant les connaît sans ouvrir un état.

**Erreurs** : une autre forme de `by` est `400 bad_request`, comme une graine et une déclaration ensemble, une déclaration mal
formée, un tirage que la déclaration ne donne pas, et un état qui ne se rejoue pas ([les erreurs](#erreurs-nommees)).

La mise en place de la partie de graine 1, lue par le siège 0 : sa main par identités, l'autre par places.

```json
{"contract":"1.5","content":"3.8","before":{"version":"1.17","payload":{"…":"…"}},"after":{"version":"1.17","payload":{"…":"…"}},"declared":null,"seat":0,"by":{"kind":"imposed"}}
```

```json
{"step":{"kind":"imposed","step":"shuffle_and_draw","rules":["7.6.1","7.7.1","7.9.1"],"seat":null,"revealed":[],"shuffled":[{"seat":0,"zone":"deck"},{"seat":1,"zone":"deck"},{"seat":0,"zone":"legends"},{"seat":1,"zone":"legends"}],"drawn":[{"seat":0,"cards":["s0-m24","s0-m17","s0-m29","s0-m26","s0-m22","s0-m21"]},{"seat":1,"cards":["s1-hand-00","s1-hand-01","s1-hand-02","s1-hand-03","s1-hand-04","s1-hand-05"]}],"label":"Pioche 6"}}
```

<a id="journal"></a>
### `POST /cyberpunk_tcg/journal` — les lignes d'une partie, pour un siège

**Requête** :

| Clef | Valeur |
|---|---|
| `states` | les états dont les lignes demandées ont besoin, une fois chacun : `[{"sequence","state"}]` |
| `rows` | les lignes de décision à lire, dans leur ordre : `{sequence,seat,kind,rule,actionId,alternatives,detail,outcome}`, les valeurs que `GameSessionJournalController::describe()` écrit |
| `steps` | les rangs écrits par un pas imposé, à recomposer en lignes : `[1,3,11]` |
| `declared` | la déclaration, ou `null` |
| `seat` | `0`, `1`, ou `null` |

<a id="journal-fenetre"></a>
**Ce que la route reçoit pour ne pas rejouer toute la partie** : une ligne ne dépend que des deux états qui l'entourent, le rang `n` et
le rang `n-1`. L'appelant envoie donc les lignes qu'il veut et ces états-là, et rien n'oblige à redemander une ligne déjà lue par le
même siège. Une ligne refusée se lit sur le seul état du rang où elle a été tentée. C'est aussi l'appelant qui remonte les retours
arrière et choisit les rangs vivants. L'ordre des clefs d'une ligne reçue ne porte rien : la réponse les rend dans celui du contrat, et une
clef de `detail` que le moteur ne connaît pas est rendue telle quelle, après les autres.

**`200 result`** : `{"rows":[…],"steps":[…]}`. Une ligne refusée à l'autre siège est absente de `rows`. Chaque ligne de `rows` :

| Clef | Valeur | Écrite par |
|---|---|---|
| `sequence` | le rang de la ligne reçue | — |
| `actionId`, `alternatives`, `detail` | ceux de la ligne, masqués ; `alternatives` `null` pour le siège qui n'était pas demandé | [`journal/mod.rs`](../../../../../native/cyberpunk/src/journal/mod.rs) |
| `publicBy` | la règle qui rend l'action publique, `null` pour un refus | `journal/mod.rs::public_by()` |
| `masked` | quelque chose de ces trois clefs est caché ou nommé par sa place | `journal/mod.rs` |
| `turn` | le tour de l'état où la ligne a été donnée | [`journal/mod.rs`](../../../../../native/cyberpunk/src/journal/mod.rs) |
| `pieces` | ce que la phrase nomme, dans l'ordre de `detail.fact.designates` puis `detail.effect.source` : `{id,hidden,card,seat,zone,die}`, chaque clef sans objet `null` ; [ce qu'elles portent](#journal-pieces) | [`journal/sight.rs`](../../../../../native/cyberpunk/src/journal/pieces.rs) |
| `hand` | les cartes en main du siège de la ligne, dans l'état d'avant : ce que la phrase d'un mulligan compte | `CyberpunkJournalText` |

<a id="journal-pieces"></a>
**Une pièce** se lit dans les états :

| Pièce | Lue dans | Ce qu'elle porte |
|---|---|---|
| une carte | l'état d'après | `hidden` quand le siège ne la voyait ni avant ni après ; `card` alors `null`, et `seat`, `zone` disent où elle est |
| un dé `s0-d6` | l'état d'après | `seat`, son propriétaire, et `die` `{shape,value}` ; `value` est `null` quand aucune zone ne tient le dé |
| un effet `e3`, un remplacement `r0` | l'état d'**avant**, sa source dans celui d'après quand la réponse la révèle | la `card` de sa source ; `hidden` quand le siège ne la voyait ni avant ni après, `card` alors `null` |
| une ligne `l0` | comme un effet | la `card` et le `hidden` de la carte qui la précède |
| une option `o0` | — | son `id` ; `hidden` quand la source de l'effet qui la demande est cachée au siège, avant et après |
| un nombre, un type de carte, une Gig area | — | son `id`, et pour une Gig area son `seat` et sa `zone` |

`pieces` et `hand` portent ce que la phrase lit dans les deux états. L'appelant
recopie les autres clefs de sa ligne (`seat`, `controller`, `kind`, `rule`, `decidedBy`, `outcome`, `refusedCode`, `at`), écrit `text`,
`name` et `refusedReason`, et compte aussi comme masquée une ligne dont le refus rendu lisible cache une carte. Le texte de l'option
choisie d'un effet se lit de SA ligne stockée, `detail.effect` (`card`, `line`, `at`), **sauf une option servie `hidden`** : la phrase
n'en dit alors que le rang (« Option 1 »), comme `detail.effect.text` est tu.

Chaque ligne de `steps` est `{sequence,seat,turn,step,text}`, celle de
[`journal/steps.rs`](../../../../../native/cyberpunk/src/journal/steps.rs) sans `name` ; un rang en donne zéro, une ou plusieurs,
les mêmes pour tout lecteur. Un rang que le rejouer ne retrouve pas n'en donne aucune, ni aucun rang d'une partie sans graine dont
`declared` est `null` ou refusée contre son origine.

**Erreurs** : un état qui manque à `states`, ou un rang qui y est deux fois, est `400 bad_request`, le message nommant le rang ; une
ligne d'une autre forme aussi.

La vente du rang 14 de la même partie, et sa mise en place, lues par le siège 0 (`states` porte les rangs 2, 3, 13 et 14) :

```json
{"contract":"1.5","content":"3.8","states":[{"sequence":2,"state":{"…":"…"}},"…"],"rows":[{"sequence":14,"seat":1,"kind":"main_phase","rule":"8.10","actionId":"sell_for_turn:s1-m13","alternatives":["…"],"detail":{"fact":{"seat":1,"kind":"main_phase","option":"sell_for_turn","designates":["s1-m13"],"actionId":"sell_for_turn:s1-m13"}},"outcome":"accepted"}],"steps":[3],"declared":null,"seat":0}
```

```json
{"rows":[{"sequence":14,"actionId":"sell_for_turn:s1-m13","alternatives":null,"detail":{"fact":{"seat":1,"kind":"main_phase","option":"sell_for_turn","designates":["s1-m13"],"actionId":"sell_for_turn:s1-m13"}},"publicBy":"8.11.1","masked":true,"turn":1,"pieces":[{"id":"s1-m13","hidden":false,"card":"floor-it","seat":1,"zone":"eddies","die":null}],"hand":7}],"steps":[{"sequence":3,"seat":null,"turn":0,"step":"shuffle_and_draw","text":"Decks et Legends m\u00e9lang\u00e9s"},{"sequence":3,"seat":0,"turn":0,"step":"shuffle_and_draw","text":"Pioche 6"},{"sequence":3,"seat":1,"turn":0,"step":"shuffle_and_draw","text":"Pioche 6"}]}
```

<a id="journal-scores"></a>
**`detail.scores`**, [les notes d'une recherche](#decide-mcts), suit l'offre : `null` au siège à qui l'offre est tue, ses clefs nommées comme elle au siège qui l'a
reçue, tel quel à un appelant du serveur.

<a id="concede"></a>
### `POST /cyberpunk_tcg/concede` — un siège concède

**Requête** : `state` ; `seat`, `0` ou `1`, que ce siège soit demandé ou non, jamais `null`. Une concession ne tire rien au hasard : pas de `declared`.

**`200 result`** — `Concession::of()` :

| Clef | Valeur |
|---|---|
| `result` | la fin, comme `view` la rend : `{winner,cause,rule}`, le Rival gagnant, `concession`, 1.16 |
| `state` | l'état, tel quel sauf sa fin écrite et sa demande fermée |

**Aucun `fact`** : une concession n'est pas une réponse, et le moteur n'en écrit pas. Sa ligne de journal est celle de la session
(`CyberpunkSessionConcede`).

**`422 refusal`** — la partie est déjà finie : `code` `game_over`, `rule` celle de sa fin, `message` celui de `Concession::of()`. Concéder
pendant la mise en place est **accepté** : refuser une partie pas commencée (`game_not_started`, 8.2.1) est une règle de la session.

La règle est donc `1.10`, `1.11` ou `1.14` pour une partie gagnée ou perdue en jeu, et `1.16` seulement pour une partie déjà concédée.
**Un seul refus est rendu, le premier dans cet ordre** : les clefs ; l'état ; un `seat` entier ; le siège, `0` ou `1` ; la partie finie.
La route n'a aucune garde : tout état qui se lit reçoit sa concession ou son refus.

```json
{"contract":"1.5","content":"3.8","state":{"version":"1.17","payload":{"…":"…"}},"seat":1}
```

```json
{"result":{"winner":0,"cause":"concession","rule":"1.16"},"state":{"version":"1.17","payload":{"…":"…"}}}
```

```json
{"code":"game_over","rule":"1.16","message":"The game has already ended (concession): seat 0 has nothing to concede (1.16)."}
```

<a id="campaign"></a>
## `POST /cyberpunk_tcg/campaign` — jouer une campagne

Une [configuration](campaign.md), une graine et les listes → [la synthèse](synthesis.md), et rien d'autre de ses parties
([E14/3.1](../../../../../docs/tasks/cyberpunk/E14-simulations/3.1-la-campagne-jouee-par-le-service.md)). Son module est `campaign/`, lu et servi par
`routes/campaign.rs`.

| Clef | Valeur |
|---|---|
| `configuration` | [la configuration](campaign.md#clefs), ses huit clefs exactes, [`plays`](combos.md#nommer) si la campagne nomme des plays, et [`journeyPlays`](combos.md#nommer-parcours) si elle en nomme pour le parcours seul. Le service ne regarde pas si la liste y a accès : [PHP le fait](campaign.md#hors-du-schema) |
| `seed` | la graine de la campagne, un entier ; [celle de chaque partie](campaign.md#la-graine) en vient |
| `deck` | le deck étudié, `{"name", "list", "signature"}` : son nom est `configuration.deck`, `list` est son texte comme pour [`play`](#play), `signature` [son code de domaines](campaign.md#signature), reçu et jamais calculé |
| `opponents` | les listes adverses, de la même forme, dans n'importe quel ordre : celles que nomme `opponents.lists`, ni plus ni moins, ou toutes celles de `opponents.signature` |
| `search` | **optionnelle** : [les réglages de la recherche](#search), exigés dès que `configuration.behaviours` nomme `mcts` |
| `combos` | **optionnelle** : [ce qu'il faut pour compter les combos](#combos), exigé dès que `configuration.synthesis` demande `combos`, et refusé sinon |
| `progressEvery` | **optionnelle** : un nombre entier de secondes, au moins 1 ; la réponse devient [un flux](#progression) |

<a id="progression"></a>
**La progression** est celle de [la forme commune](../../../../../native/core/CONTRACT.md#flux), `done` étant les parties finies et `total` celles de la campagne : une
ligne au début, puis une toutes les `progressEvery` secondes, **que le compte ait bougé ou non** — c'est ce qui dit que le moteur joue encore. Rien n'en
entre dans la synthèse. Sans la clef, aucun compte n'est tenu ; avec elle, un compteur commun reçoit un par partie finie, et un fil de plus
dort entre deux lignes ([ce que ça coûte](../../../../../docs/tasks/cyberpunk/E14-simulations/5.3-la-progression-d-une-campagne.md#mesures)).

<a id="combos"></a>
**`combos`** — ce que le service ne sait pas lire lui-même, et que PHP envoie (`Simulation/Combos/CombosAsked`) :

| Clef | Valeur |
|---|---|
| `limit` | combien de chaînes garder par siège, position et signature adverse, toutes longueurs confondues ; PHP envoie [`combos.limit`](native-config.md#clefs) des réglages de la campagne, au moins 1 |
| `countersLimit` | combien de [counters d'une seule carte](counters.md#limite) garder de même ; PHP envoie [`combos.countersLimit`](native-config.md#clefs), au moins 1. Présente si et seulement si `synthesis` demande `counters` |
| `readings` | pour `eddies`, `cards`, `power` et `gigs` : `points`, ce que vaut une unité, et `lines`, ce que la règle donne à chaque tour, tels que [`values.json`](../../Resources/Values/values.json) les déclare ; `lines` vide, la règle ne donne rien. Une ligne écrite couvre un tour une fois et une seule, aux deux positions |

**`200 result`** : la synthèse, écrite dans [l'ordre de ses lignes](synthesis.md#comparer). Elle ne dépend ni du nombre de fils, ni de l'ordre des
listes et des variantes de la requête ; la durée `engine` est le temps passé à la jouer. **Les fils** :
`configuration.threads`, ramené à [ce que le service accorde](../../../../../native/core/CONTRACT.md#campagne).

<a id="memoire"></a>
**`peakMemory`** — la mémoire du service au plus haut pendant la campagne, en octets, **à côté de `result`** et jamais dans la synthèse ; dans la dernière
ligne d'[un flux](#progression). C'est [celle du processus entier](../../../../../native/core/CONTRACT.md#memoire), du début de la campagne à sa synthèse écrite, les
arbres de la recherche de chaque fil compris ; la clef manque quand la machine ne sait pas la dire. `campaign` est la seule route qui la rende.

| Refus | Quand |
|---|---|
| `422 deck_refused` | une liste que la règle 7.3 refuse, comme pour `play` |
| `400 bad_request` | une configuration qui n'a pas sa forme, une valeur en double, des listes qui ne sont pas celles qu'elle demande, `mcts` sans `search` ou `search` sans `mcts`, `combos` demandée sans son échelle ou l'inverse, `starts` ou `counters` demandée sans `combos`, `rival_plays` demandée sans `starts` ou sans `counters`, `counters` demandée sans `countersLimit` ou l'inverse, `plays` vide, `null` ou sans `combos`, ou dont un play n'est pas une chaîne, nomme une carte inconnue ou y est deux fois, `journeys` demandée sans `combos`, `journeyPlays` ou une `intention` sans `journeys`, un play sans `intention` avec elle, un counter d'une seule carte sans `counters`, `after` demandée sans `journeys`, `gains` demandée sans `combos` |
| `400 invalid_state`, `400 unserved_form` | une partie qu'une garde arrête : la campagne n'a pas de synthèse, le message dit `partie de rang N` |
| `500 engine_failure` | un défaut du moteur, le rang de la partie au journal du service |

**Qui l'appelle** : `Simulation/CyberpunkSimulationCampaign`, pour [`cyberpunk:campaign:launch`](campaign.md#lancer), avec son propre délai.

Quand plusieurs parties échouent, c'est la première dans l'ordre joué qui est nommée, quel que soit le nombre de fils.

```json
{"contract":"1.5","content":"3.8","configuration":{"format":"1.0","deck":"gig_control_ggy","opponents":{"lists":["hanako_control_bbg"]},"behaviours":{"deck":"baseline","opponent":"baseline"},"seeds":4,"variants":[{"deckHand":"keep","opponentHand":null,"first":"deck"}],"synthesis":["measures"],"threads":12},"seed":7,"deck":{"name":"gig_control_ggy","list":"…","signature":"ggy"},"opponents":[{"name":"hanako_control_bbg","list":"…","signature":"bbg"}]}
```

→ `200 {"contract":"1.5","content":"3.8","peakMemory":…,"result":{"format":"1.1","games":4,"opponents":[{"signature":"bbg","lists":["hanako_control_bbg"],"first":{"games":4,…},"second":{"games":0,…},"variants":null}]}}`

<a id="erreurs-nommees"></a>
## Les deux erreurs nommées

Une garde du moteur ([`Guard`](../../../../../native/cyberpunk/src/referee/guard.rs)) s'arrête là où il ne peut pas continuer, et
rend l'une des deux erreurs du [core](../../../../../native/core/CONTRACT.md#erreurs-nommees)
([E12/3.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/3.3-les-deux-erreurs-nommees.md#livree)). **Ce qui les
départage est l'endroit de la cause** :

| `code` | La cause est | `message` commence par |
|---|---|---|
| `invalid_state` | dans l'état, la réponse ou l'ordre des appels : aucune carte, même nouvelle, ne ferait parler la garde dans une partie | le nom de la garde : `empty_offer`, `card_in_no_area`, `unknown_card`, `no_attack`… |
| `unserved_form` | dans ce qu'une carte imprime, ou dans l'export des cartes : une carte nouvelle suffirait | la forme : `verb:draw/amount`, `persistent:…`, `condition:…`, `node/unparsed`… |

Deux états écrits à la main, tenus par `native/cyberpunk/tests/http_routes.rs`. `legal-actions` quand l'ordre des effets est demandé
et qu'aucun n'attend :

```json
{"contract":"1.5","error":{"code":"invalid_state","message":"empty_offer : The `order_effects` request is open with no legal option: 10.7 asks nothing."}}
```

`advance` quand se résout la ligne activée de Wired Reaver, que le compilateur ne lit pas et qu'aucune offre ne propose :

```json
{"contract":"1.5","error":{"code":"unserved_form","message":"node/unparsed : « [BREACH] If you do, a Rival discards 1 » is no choice nor created trigger."}}
```

Une garde du contrat d'état lui-même (`Guard::Raised` : une place d'effet inexistante, un tirage qu'une déclaration refuse) rend
`400 bad_request` avec son message, et un état illisible son `400 unreadable_state`. `play` bâtit lui-même ses états : une garde rencontrée en route y rend la même
erreur, et dénonce un défaut du moteur ou une carte nouvelle, jamais l'appelant.

<a id="exemples"></a>
## Les exemples

<a id="exemples-aujourd-hui"></a>
### Ce que le service rend aujourd'hui

Rejoués par `docker compose exec php curl -X POST --data-binary @… http://engine:8080/cyberpunk_tcg/{route}` et tenus
par `native/cyberpunk/tests/http_routes.rs`. `ÉTAT(nom)` est `{"version":"1.17","payload":…}`, le payload étant le
fichier `native/cyberpunk/tests/states/{nom}.json` tel quel ; `DÉCLARATION` est la déclaration de la fixture e2e
`cyberpunk-setup`, `{"rolls":[[14,9]],"decks":[[…6 cartes…],[]],"legends":[[],[]],"mulligans":[[],[]],"answers":[["go_first","keep_hand"],["keep_hand"]],"gigs":[[],[]]}`.

| Route | Corps envoyé (après `"contract":"1.5","content":"3.8"`) | Statut |
|---|---|---|
| `advance` | `"state":ÉTAT(delayed-trigger),"declared":null` | `200` (`finish_effect`, le Program tenu rendu au trash) |
| `answer` | `"state":ÉTAT(setup-first-or-second),"declared":DÉCLARATION,"seat":0,"action":"go_first"` | `200` |
| `answer` | le même, `"seat":1` | `422` |
| `answer` | `"state":ÉTAT(steal-chosen),"declared":null,"seat":0,"action":"go_first"` | `422` (aucune demande ouverte, le refus `nothing_asked` règle `8.1` ; au tour 0, règle `7.4`) |
| `legal-actions` | `"state":ÉTAT(steal-chosen)` | `200 {"offer":null}` (aucune demande ouverte) |
| `play` | `"decks":[{"name":"gig_control_ggy","list":…},{"name":"hanako_control_bbg","list":…}],"seed":7,"behaviours":["baseline","baseline"],"trace":false` | `200` |
| `play` | le même, et `"fingerprint":false` | `200`, finissant par `"fingerprint":null,"trace":null}}` |
| `play` | le même, la seconde liste réduite à une Legend | `422` (`deck_refused`, règle `7.3`) |
| `view` | `"state":ÉTAT(setup-first-turn),"seat":1,"action":"call_legend:s0-hand-00"` | `200` (la première carte de la main du siège 0 `{"id":"s0-hand-00","hidden":true,"state":null}`, `action` disant laquelle à l'appelant) |
| `journal` | `"states":[],"rows":[],"steps":[3],"declared":null,"seat":1` | `400` (`bad_request`, « l'état du rang 2 manque à « states » ») |
| `concede` | `"state":ÉTAT(setup-mulligan),"seat":1` | `200` (acceptée pendant la mise en place, le siège 0 gagnant) |
| `concede` | `"state":ÉTAT(overtime-won),"seat":0` | `422` (`game_over`, règle `1.11`) |

Le `200` est `{"contract":"1.5","content":"3.8","result":{"fact":{"seat":0,"kind":"first_or_second","option":"go_first","designates":[],"actionId":"go_first"},"paid":[],"skipped":[],"state":{…}}}`,
le `422` porte le refus de [l'exemple d'une partie](#exemples-du-php) (code `action_refused`, règle `7.5.2`) ;
les routes de la mise en place sont tenues en détail par `native/cyberpunk/tests/setup_contract.rs`. Les erreurs que ce contenu ajoute :

| Corps envoyé | Statut et corps rendu |
|---|---|
| `legal-actions`, l'état en version `0.9` | `400 {"contract":"1.5","error":{"code":"unreadable_state","message":"State contract version \"0.9\" is unknown: this engine reads 1.0, 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8, 1.9, 1.10, 1.11, 1.12, 1.13, 1.14, 1.15, 1.16, 1.17."}}` |
| `advance`, `ÉTAT(delayed-trigger)` (graine 15) et `DÉCLARATION` | `400 {"contract":"1.5","error":{"code":"bad_request","message":"A game with the seed 15 draws from it; it takes no declaration (ADR 0665)."}}` |
| `play`, un comportement `aggro` | `400 {"contract":"1.5","error":{"code":"bad_request","message":"Unknown CPU behaviour \"aggro\": expected baseline, random, mcts."}}` |

<a id="exemples-du-php"></a>
### Ce que les routes rendent sur une partie

La partie `gig_control_ggy` contre `hanako_control_bbg`, graine 1 (empreinte
`78914e7a1735`, gagnée au tour 11 par le siège 1, `seven_gigs`), jouée par `Referee` et `baseline` ; chaque `result`
ci-dessous est à l'octet, l'état abrégé en `"state":{…}`.

`advance` sur l'origine — le premier pas, deux tirages :

```json
{"step":{"step":"roll_for_chooser","rules":["7.5.1"],"seat":1,"revealed":{"rolls":[7,17],"chooser":1},"draws":[0,1]},"skipped":[],"state":{…}}
```

`legal-actions` au repos qui suit :

```json
{"offer":{"request":{"seat":1,"kind":"first_or_second","label":"Premier ou second","rule":"7.5.2"},"legalActions":[{"id":"go_first","kind":"go_first","label":"Jouer premier","rule":"7.5.2","designates":[]},{"id":"go_second","kind":"go_second","label":"Jouer second","rule":"7.5.2","designates":[]}]}}
```

`answer` du siège 1, `go_first` → `200` :

```json
{"fact":{"seat":1,"kind":"first_or_second","option":"go_first","designates":[],"actionId":"go_first"},"paid":[],"skipped":[],"state":{…}}
```

`answer` du siège 0, `go_first` → `422` :

```json
{"code":"action_refused","rule":"7.5.2","message":"Seat 0 is not asked: the `first_or_second` request waits for seat 1."}
```

Plus loin, une réponse qui paie et un pas qui montre une liste :

```json
{"fact":{"seat":0,"kind":"main_phase","option":"play_unit","designates":["s0-m08"],"actionId":"play_unit:s0-m08"},"paid":["s0-l2","s0-l1","s0-l3"],"skipped":[],"state":{…}}
{"step":{"step":"steal","rules":["11.5.1.6","9.20.2","9.24","1.11","1.13"],"seat":0,"revealed":{"stolen":[{"die":"s1-d4","owner":1,"value":4}]},"draws":[]},"skipped":[],"state":{…}}
```

`play` de cette partie, `trace: false` — `facts` en compte 165, l'empreinte entière étant celle que `whole_game.rs` calcule :

```json
{"origin":{"version":"1.17","payload":{…}},"facts":[…165 faits…],"end":{"version":"1.17","payload":{…,"result":{"winner":1,"cause":"seven_gigs"},…}},"fingerprint":"78914e7a1735…","trace":null}
```
