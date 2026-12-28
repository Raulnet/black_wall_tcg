# Le contrat HTTP du moteur natif — forme `1.5`

<a id="contrat"></a>

Ce document dit la **forme** de ce que le service `engine` reçoit et rend : les routes, l'enveloppe, les statuts, les
codes d'erreur et les deux versions. Elle appartient au core (`native/core/`) et ne nomme aucun jeu. Le **contenu** de
chaque route — ce qu'un moteur lit sous l'enveloppe et ce qu'il rend sous `result` — appartient au jeu et a son propre
document ; celui de Cyberpunk TCG est
[`src/Plugin/CyberpunkTCG/document/engine/http.md`](../../src/Plugin/CyberpunkTCG/document/engine/http.md).

Né avec la fiche [cyberpunk E11/1.5](../../docs/tasks/cyberpunk/E11-moteur-rust/1.5-le-contrat-http-du-service.md).
Le code qui le tient : `native/core/src/contract.rs` (la version, les routes), `native/core/src/engine.rs` (le trait
`GameEngine` et ses huit issues), `native/core/src/http.rs` (`route()`), et leurs tests sur un moteur factice
(`native/core/src/http/tests.rs`, `native/core/tests/service_test.rs`).

<a id="sans-etat"></a>
## Le service ne garde aucun état

Une requête porte tout ce dont le moteur a besoin, une réponse tout ce qu'il a produit. Rien ne se garde d'un appel à
l'autre : l'état d'une partie **voyage**, comme le moteur est pur
([ADR 0662](../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md)). Deux
requêtes identiques rendent le même `result`, octet pour octet ; seules diffèrent [les durées](#durees), dans un en-tête, et
[la mémoire](#memoire), à côté du `result`.

<a id="fils"></a>
### Plusieurs requêtes à la fois

Le service traite autant de requêtes en même temps qu'il a de fils ; les suivantes attendent, dans l'ordre d'arrivée.
**Rien d'une réponse n'en dépend**, [la mémoire](#memoire) exceptée : ni le nombre de fils, ni les requêtes voisines, ni leur ordre ne changent un octet d'un
corps. Une requête qui échoue (`500`) ne retire aucun fil au service.

**Plusieurs fils ne servent que les simulations ; tout le reste (un plateau, une session, un garde) tourne sur un fil.** Sans
réglage, le service a donc un seul fil. Celui qui lui demande beaucoup de parties à la fois en veut plus au démarrage du service, par la
variable d'environnement `ENGINE_THREADS`, et le relance sans elle ensuite ; [une campagne](#campagne) n'en a pas besoin, elle prend ses
fils elle-même. Absente ou vide, la variable vaut 1 ; autre chose qu'un nombre d'au moins 1 arrête le service, qui le dit. C'est un
réglage du service et non du contrat : aucune réponse d'un moteur n'en dépend, [`GET /health`](#sante) le dit ([ADR 0895](../../docs/adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md)).

<a id="reglages"></a>
**Le plafond de fils** se lit au démarrage dans `native_config.json`, le fichier que nomme `ENGINE_CONFIG` : une section par jeu
enregistré, sous son slug, où `maxThreads` (12 par défaut) appartient au core et les autres clefs au jeu
([`config.rs`](src/config.rs)). Une demande au-dessus du plafond y est ramenée, sans erreur ; le plafond n'en lance aucun. Ce
qui manque au fichier, ou le fichier entier, prend son défaut ; un JSON malformé, une clef inconnue ou une valeur fausse
arrête le service, qui le dit. `engine --default-config` écrit le fichier par défaut. Comme les fils, c'est un réglage du
service, que [`GET /health`](#sante) rend tel qu'il l'a lu : la version du contrat n'en dépend pas ([ADR 0900](../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md)).

Un client qui veut plusieurs réponses à la fois ouvre autant de connexions, et peut les garder ouvertes d'une requête à la
suivante.

<a id="versions"></a>
## Les deux versions

| Version | Ce qu'elle versionne | Où elle se lit | Valeur |
|---|---|---|---|
| `contract` | la forme : ce document | `native/core/src/contract.rs` (`CONTRACT`), `GET /health`, la première clef de chaque réponse | `1.5` |
| `content` | le contenu des routes d'UN jeu : son document | le moteur du jeu (`GameEngine::content()`), `GET /health` par jeu, la deuxième clef de chaque réponse d'un moteur | celle du jeu |

Toutes deux s'écrivent `MAJEUR.MINEUR`, des chiffres seulement. **Une requête de jeu porte les deux** dans son
enveloppe, et le service l'accepte si le majeur est le même que le sien et que le mineur demandé ne dépasse pas le sien
(`contract::accepts()`) : un majeur change quand une forme existante change, un mineur ajoute. Sinon,
`400 unsupported_contract` ou `400 unsupported_content`.

**Monter un numéro change chaque réponse**, puisque chacune commence par les deux. La forme `1.5` ajoute la clef optionnelle [`peakMemory`](#memoire) à côté d'un `result` ; la forme `1.4` ajoutait [la réponse en flux](#flux), qu'une requête demande ; la forme `1.3` ajoutait à
[`GET /health`](#sante) les clefs `threads` et `settings` ; la forme `1.2` ajoutait [la route `campaign`](#campagne) ; la forme `1.1` annonçait les dix autres routes de jeu et la clef optionnelle `fingerprint` de `play`, écrites sous `1.0` sans changer une réponse existante
([ADR 0894](../../docs/adr/0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md#version)). Une requête
écrite pour une forme `1.x` plus ancienne est toujours acceptée, et sa réponse porte `1.5`.

<a id="routes"></a>
## Les routes

| Méthode et chemin | Ce que la route fait |
|---|---|
| `GET /health` | l'état du service : sa version (celle du workspace Cargo), `contract`, chaque jeu enregistré avec la version de son contenu, et [les réglages de la machine](#sante) |
| `POST /{jeu}/advance` | avancer d'**un** pas imposé : un état → l'état suivant et ce que le pas a montré |
| `POST /{jeu}/answer` | répondre à la demande ouverte : un état, un siège, une action → l'état suivant, ou un refus de règle |
| `POST /{jeu}/legal-actions` | lister les actions légales de la demande ouverte d'un état |
| `POST /{jeu}/play` | jouer une partie entière : deux listes, une graine, un comportement par siège → la trace |
| `POST /{jeu}/origin` | bâtir l'état d'origine d'une partie sans la jouer : deux listes, et une graine ou une déclaration |
| `POST /{jeu}/decide` | choisir pour un siège : un état, un siège, un comportement → l'action qu'il prend, sans l'appliquer |
| `POST /{jeu}/view` | lire un état comme un siège le voit |
| `POST /{jeu}/step` | dire ce qui a mené d'un état au suivant, en forme d'écran, pour un siège |
| `POST /{jeu}/journal` | servir à un siège des lignes du journal d'une partie, masquées à la lecture |
| `POST /{jeu}/concede` | concéder : un état, un siège → l'état terminé, ou un refus de règle |
| `POST /{jeu}/campaign` | jouer une campagne de simulations : une configuration, une graine, des listes → sa synthèse seule |

`{jeu}` est le slug de la table `game` (`cyberpunk_tcg`). Les onze routes de jeu sont une liste **fermée**
(`GameRoute`) : un moteur n'en ajoute pas, et le core répond `404 no_route` à tout autre chemin, avant le moteur. Une
chaîne de requête (`?…`) est ignorée.

<a id="sante"></a>
**`GET /health` dit les réglages que le service applique**, pas ceux du fichier, qui a pu changer depuis : `threads`, les fils du service,
déjà ramenés au plafond ; `settings`, la section de chaque jeu enregistré telle qu'il l'a lue au démarrage, ses défauts compris
([les réglages](#reglages)). `maxThreads` y est au core, les autres clefs au jeu. C'est ce qu'une campagne recopie à côté de sa synthèse, qui
n'en dépend pas.

<a id="routes-ajoutees"></a>
**Un moteur peut ne pas servir une route** : il la reconnaît quand même, vérifie l'enveloppe et répond `501 not_migrated` sous le
nom de la route, jamais `404 no_route`, sans lire son contenu. Celui de Cyberpunk TCG les sert toutes.

Les six qui vont d'`origin` à `concede` servent une session. Ce qu'elles ont de commun d'un jeu à l'autre, le reste étant au document du jeu :

| Route | La requête porte | `result` porte |
|---|---|---|
| `origin` | `decks`, et l'un de `seed` ou `declared` | `state` |
| `decide` | `state`, `declared`, `seat`, `behaviour`, `answered` | `decision` : `{actionId, decidedBy}`, ou `null` quand rien n'est plus déclaré |
| `view` | `state`, `seat`, `action` | la vue du siège ; `action` relue en identités ; `unserved`, les clefs que le moteur ne rend pas encore, absent quand il les rend toutes |
| `step` | `before`, `after`, `declared`, `seat`, `by` | `step`, ou `null` quand le rejouer ne rend pas `after` |
| `journal` | `states`, `rows`, `steps`, `declared`, `seat` | `rows`, `steps` |
| `concede` | `state`, `seat` | `result`, `state` |

- **Un siège ne reçoit rien de ce qu'il ne voit pas** : `view`, `step` et `journal` masquent pour `seat` ; `null` y lit tout, et
  n'est que pour un appelant du serveur.
- **La session reste à l'appelant** : ses rangs, ses joueurs, qui est humain, et les textes que le jeu n'écrit pas dans son moteur.

<a id="sans-empreinte"></a>
**Une partie sans sa preuve.** Un moteur qui rend avec `play` de quoi prouver la partie — une empreinte, une trace — offre
de la refuser par une clef optionnelle du même nom, à `false` : la réponse garde ses clefs, `null` là où rien n'a été
calculé, les faits et la fin inchangés. C'est ce que demande une simulation.

<a id="campagne"></a>
**Une campagne est la seule requête qui prenne plusieurs fils pour elle.** Elle demande son nombre de fils dans sa configuration ; le
service lui en accorde au plus [le plafond](#reglages) divisé par le nombre de requêtes qu'il sert à la fois, au moins un : un service à un fil
la laisse aller jusqu'au plafond, et toutes les requêtes ensemble ne le dépassent jamais. `result` est la synthèse **seule**, la même à l'octet quel
que soit ce nombre ; le journal du service dit combien ont joué. Ce que portent la configuration et la synthèse est au jeu ; ce que le core en
fournit est le partage du travail (`threads::fold`, `GameEngine::handle_within`). La réponse n'arrive qu'à la fin, ou [au fil de l'eau](#flux) si la requête le demande, et
une campagne occupe un fil du service jusque-là : à un fil, toute autre requête attend.

<a id="enveloppe"></a>
## L'enveloppe d'une requête

Le corps d'une route de jeu est **un objet JSON** qui porte `contract` et `content`, puis les clefs du contenu :

```json
{"contract":"1.5","content":"2.1","state":{"version":"1.17","payload":{"seed":15,"…":"…"}},"declared":null}
```

Le core retire `contract` et `content` et remet **le reste de l'objet** au moteur (`EngineRequest::body`), avec la
route. L'ordre des clefs d'une requête ne porte aucun sens.

<a id="reponses"></a>
## Les quatre formes d'une réponse

Le corps d'une réponse est toujours un objet JSON dont **la première clef est `contract`**, et dont **la dernière
clef dit laquelle des quatre formes c'est**. Le statut le dit aussi : un appelant peut lire l'un ou l'autre, jamais les
deux ne se contredisent.

| Statut | Dernière clef | Forme | Ce qu'elle veut dire |
|---|---|---|---|
| `200` | `result` | `{"contract","content","result":…}`, ou `{"contract","content","peakMemory","result":…}` | le moteur a répondu ; une action acceptée en fait partie. [La mémoire](#memoire) n'est dite que par un moteur qui la mesure |
| `422` | `refusal` | `{"contract","content","refusal":{"code","rule","message"}}` | une **règle du jeu** refuse : la requête est lue et juste, la réponse est non |
| `501` | `not_migrated` | `{"contract","content","not_migrated":{"route","message"}}` | l'enveloppe est juste, mais ce moteur ne sait pas **encore** servir cette route, ou cet état sur cette route : la réponse nommée d'un moteur en cours de portage, jamais une erreur. Le moteur de Cyberpunk, porté entier, n'en rend plus |
| `400`, `404`, `405`, `500` | `error` | `{"contract","error":{"code","message"}}` | la requête n'a pas été traitée |

- **`result`** est écrit par le moteur et **recopié à l'octet** par le core (`RawJson`) : un moteur y écrit ses objets
  dans l'ordre de clefs et avec les échappements de l'implémentation qu'il reproduit. Le core vérifie seulement que
  c'est du JSON (sinon `500 engine_failure`).
- **`refusal`** : `code` est un identifiant du jeu, opaque au core ; `rule` est la règle numérotée qui refuse, ou
  `null` quand rien de numéroté ne refuse ; `message` est le texte du jeu.
- **`not_migrated`** : `route` est le chemin de la route (`advance`…), écrit par le core ; `message` par le moteur.
- Un **refus de règle n'est jamais une erreur**, ni l'inverse : une requête illisible, un jeu sans moteur ou un état
  que le contrat d'état du jeu refuse ont la forme `error`.

<a id="flux"></a>
## Une réponse en flux, quand la requête demande sa progression

Une requête longue peut demander où elle en est, par une clef que le contenu du jeu nomme ; aujourd'hui `progressEvery`, d'une
campagne de Cyberpunk. **Sans elle, la réponse est celle décrite plus haut, à l'octet.** Avec elle, la même réponse HTTP devient des lignes
JSON, chacune partie aussitôt écrite, et la dernière est la réponse ordinaire :

```
HTTP/1.1 200 OK
Content-Type: application/x-ndjson
Transfer-Encoding: chunked

{"contract":"1.5","content":"2.1","progress":{"done":0,"total":20000}}
{"contract":"1.5","content":"2.1","progress":{"done":2412,"total":20000}}
{"contract":"1.5","content":"2.1","result":{"…":"…"}}
```

- **Une ligne dont la dernière clef est `progress`** dit ce qui est fini et ce qu'il y a à faire, un compte sans ordre promis. La première part
  au début du travail ; aucune ne promet d'atteindre le total.
- **La dernière ligne est, à l'octet, le corps qu'aurait eu la réponse sans flux**, [la mémoire](#memoire) exceptée, et sa dernière clef dit
  [laquelle des quatre formes](#reponses) c'est. Le statut étant parti avant elle, il vaut `200` même devant un `error`. Un flux coupé avant
  cette ligne est un échec.
- **Une requête refusée avant de travailler n'est pas un flux** : elle garde son statut et son `application/json`. Un client en HTTP/1.0 non plus.
- **Un flux n'a pas de `Server-Timing`** : ses en-têtes partent avant que rien ne soit mesuré. [La mémoire](#memoire), dans le corps, y est.
- **Un client qui raccroche n'arrête pas le travail** ; le service cesse de lui écrire.

Un moteur y entre en appelant le `tell` que lui remet `GameEngine::handle_within`, et seulement si la requête le demande ;
`threads::beating` l'appelle à un rythme donné, d'un fil qui dort entre deux appels.

<a id="durees"></a>
## Les durées, à côté du corps

Chaque réponse, erreur comprise et [flux](#flux) excepté, porte l'en-tête HTTP `Server-Timing` (W3C) : des durées en **millisecondes**, à six
décimales.

```
Server-Timing: engine;dur=4.213000, service;dur=15.000021
```

| Durée | Ce qu'elle compte | Quand |
|---|---|---|
| `engine` | ce que le moteur du jeu a chronométré de son propre travail (`Outcome::Measured`) ; son document dit ce qu'il y met | seulement quand le moteur se mesure |
| `service` | tout le travail du service : le corps lu et décodé, le moteur, la réponse écrite en mémoire. Ni l'attente d'un fil libre, ni la lecture des en-têtes, ni l'envoi de la réponse | toujours |

**Une durée n'entre jamais dans le corps** : elle change d'un appel à l'autre, et un corps se compare à l'octet. Elle
n'est pas versionnée : un appelant qui l'ignore lit exactement ce qu'il lisait, un appelant qui en a besoin constate son
absence ([ADR 0889](../../docs/adr/0889-le-moteur-natif-annonce-ses-durees-a-cote-de-sa-reponse.md)).

<a id="memoire"></a>
## La mémoire, à côté du `result`

`peakMemory`, un entier d'**octets**, est la mémoire du service au plus haut pendant le travail d'une requête. Un moteur la demande pour les
routes longues (`Outcome::Measured`) ; son document dit lesquelles. **La clef est absente** quand le moteur ne la mesure pas, ou quand la
machine ne sait pas la dire : jamais un zéro, jamais `null`. Elle est dans le corps, et non dans un en-tête comme les durées, parce qu'[un flux](#flux)
n'a plus d'en-tête à la fin de son travail. Elle change d'un appel à l'autre : **ce qui se compare à l'octet est le `result`**, pas le corps.

- **Ce qu'elle compte** : la mémoire résidente de **tout le processus**, celle qu'il tenait avant la requête comprise, et ce que chacun de ses fils
  a pris. C'est ce que Linux nomme `VmHWM`, que le service remet à la mémoire du moment quand le travail commence, après avoir rendu au système
  celle qu'il gardait libre ([`memory.rs`](src/memory.rs), et `give_back` de l'exécutable, qui seul nomme l'allocateur) : un petit travail ne rend donc pas le pic d'un gros joué avant lui.
- **Ce qu'elle ne compte pas** : ce que le noyau tient pour le service, et l'envoi de la réponse.
- **Deux travaux à la fois ont un seul pic** : chacun peut rendre celui de l'autre, jamais moins que le sien.

<a id="erreurs"></a>
## Les erreurs

La liste est fermée ; elles sont vérifiées dans cet ordre.

| Statut | `code` | Quand | Qui la rend |
|---|---|---|---|
| `405` | `method_not_allowed` | `/health` appelé autrement qu'en `GET` | le core |
| `404` | `not_found` | le chemin ne nomme aucun jeu (`/`) | le core |
| `404` | `no_engine` | le jeu nommé n'a pas de moteur enregistré | le core |
| `404` | `no_route` | le chemin n'est pas l'une des routes de jeu | le core |
| `405` | `method_not_allowed` | une route de jeu appelée autrement qu'en `POST` | le core |
| `400` | `bad_request` | le corps n'est pas du JSON, pas un objet, ou `contract` / `content` manquent ou ne sont pas des chaînes | le core |
| `400` | `unsupported_contract` | `contract` n'est pas accepté ([les versions](#versions)) | le core |
| `400` | `unsupported_content` | `content` n'est pas accepté | le core |
| `400` | `bad_request` | le contenu n'a pas la forme de la route (une clef manquante, en trop, d'un mauvais type) | le moteur |
| `400` | `unreadable_state` | l'état reçu est refusé par le contrat d'état du jeu | le moteur |
| `400` | `invalid_state` | l'état se lit, mais une garde du moteur dit qu'aucune partie ne peut l'avoir produit | le moteur |
| `400` | `unserved_form` | l'état demande une forme que le moteur ne sert pas, qu'aucune carte de son corpus ne fait jouer | le moteur |
| `500` | `engine_failure` | le moteur a paniqué, ou a écrit sous `result` autre chose que du JSON ; le service continue de servir | le core |

<a id="erreurs-nommees"></a>
**Les deux erreurs nommées**, `invalid_state` et `unserved_form`, ont la forme de toute erreur, et leur `message` commence par **le nom de
ce qui est en cause**, suivi de ` : ` — la garde pour l'une, la forme pour l'autre. Le core compose ce message
(`Outcome::InvalidState`, `Outcome::UnservedForm`). La première est un défaut de l'appelant, la seconde une limite du moteur ; aucune
n'est un `501` : rien ne reste à porter. Un moteur en cours de portage répond `501` ; porté, il range chacune de ses gardes dans l'une des deux.

```json
{"contract":"1.5","error":{"code":"invalid_state","message":"empty_offer : The `order_effects` request is open with no legal option: 10.7 asks nothing."}}
{"contract":"1.5","error":{"code":"unserved_form","message":"node/unparsed : « [BREACH] If you do, a Rival discards 1 » is no choice nor created trigger."}}
```

Ces deux corps sont ceux du moteur de Cyberpunk, sur [deux états qu'aucune partie ne produit](../../src/Plugin/CyberpunkTCG/document/engine/http.md#erreurs-nommees).

<a id="exemples"></a>
## Un exemple par route

Les réponses ci-dessous sont celles du service tel qu'il tourne, sur le moteur de Cyberpunk TCG (contenu `2.1`) ;
`{"…":"…"}` abrège un état. Les requêtes entières, avec leurs états, sont dans le document du jeu.

`GET /health` → `200`

```json
{"service":"engine","version":"0.1.0","contract":"1.5","games":{"cyberpunk_tcg":"2.1"},"threads":1,"settings":{"cyberpunk_tcg":{"budgetMeasure":{"againstBaseline":{"playouts1000":90,"playouts200":360,"playouts50":360,"playouts5000":36},"againstBudgetBelow":{"playouts1000":90,"playouts200":180,"playouts5000":36}},"combos":{"limit":100},"maxThreads":12,"search":{"campaignPlayouts":200,"exploration":1.4142135623730951,"playouts":1000},"searchStudy":{"gamesPerPair":32}}}}
```

`POST /cyberpunk_tcg/legal-actions`, un état où rien n'est demandé → `200`

```json
{"contract":"1.5","content":"2.1","result":{"offer":null}}
```

`POST /cyberpunk_tcg/play`, deux listes et une graine → `200`

```json
{"contract":"1.5","content":"2.1","result":{"origin":{"…":"…"},"facts":[{"…":"…"}],"end":{"…":"…"},"fingerprint":"78914e7a1735…","trace":null}}
```

`POST /cyberpunk_tcg/play`, une liste trop courte → `422`

```json
{"contract":"1.5","content":"2.1","refusal":{"code":"deck_refused","rule":"7.3","message":"The deck « court » is refused: rule 7.3: 1 Legend card(s), a deck contains 3 (line 3); rule 7.3.2: a main deck of 0 cards, not 40 to 50."}}
```

`POST /cyberpunk_tcg/legal-actions`, un état qu'aucune partie ne produit — l'ordre des effets demandé, aucun en attente — → `400`

```json
{"contract":"1.5","error":{"code":"invalid_state","message":"empty_offer : The `order_effects` request is open with no legal option: 10.7 asks nothing."}}
```

Les quatre formes, `501 not_migrated` comprise, sont tenues par les tests du core sur un moteur factice ; les
exemples de chaque route, pour Cyberpunk, sont dans [son document](../../src/Plugin/CyberpunkTCG/document/engine/http.md#exemples). Les
erreurs, telles que le service les rend :

| Requête | Statut | Corps |
|---|---|---|
| `POST /one_piece/advance`, `{}` | `404` | `{"contract":"1.5","error":{"code":"no_engine","message":"le jeu « one_piece » n'a pas de moteur enregistré"}}` |
| `POST /cyberpunk_tcg/settle`, `{}` | `404` | `{"contract":"1.5","error":{"code":"no_route","message":"« settle » n'est pas une route de jeu ; les routes : advance, answer, legal-actions, play, origin, decide, view, step, journal, concede, campaign"}}` |
| `GET /cyberpunk_tcg/advance` | `405` | `{"contract":"1.5","error":{"code":"method_not_allowed","message":"/cyberpunk_tcg/advance ne répond qu'à POST, pas à GET"}}` |
| `POST /cyberpunk_tcg/advance`, `state=1` | `400` | `{"contract":"1.5","error":{"code":"bad_request","message":"le corps de la requête n'est pas du JSON : expected value at line 1 column 1"}}` |
| `POST /cyberpunk_tcg/legal-actions`, `{"contract":"2.0",…}` | `400` | `{"contract":"1.5","error":{"code":"unsupported_contract","message":"le service sert « contract » en 1.5, la requête demande 2.0"}}` |

<a id="ecriture"></a>
## L'écriture d'une réponse

Le core écrit son enveloppe et ses erreurs avec `serde_json`, en UTF-8 (« » non échappés). Ce qui doit être comparé à
l'octet à une autre implémentation est **le `result` d'un moteur**, et c'est le moteur qui l'écrit : le document de
chaque jeu dit comment. `Content-Type: application/json`, [un flux](#flux) excepté.

<a id="un-second-jeu"></a>
## Un second jeu

Un crate qui implémente `GameEngine` (`slug()`, `content()`, `handle()`), son enregistrement
([quatre endroits](../MIGRATION.md#enregistrer)), et un document de contenu sous son plugin. La forme ne change pas.
L'ordre dans lequel porter le reste, et la preuve de chaque marche : [`native/MIGRATION.md`](../MIGRATION.md).

Une simulation peut aussitôt le jouer [sur plusieurs fils](#fils), sans rien écrire pour cela ; tout le reste le joue sur un. Ce qu'il doit : que `handle()` ne lise que sa
requête et des données qui ne changent plus. Le trait exige `Send + Sync`, donc un état partagé et modifiable sans verrou ne se
compile pas ; un état derrière un verrou se compile, et c'est à lui de ne pas en avoir.

`handle_within()` est optionnelle : un moteur l'écrit pour servir [une campagne](#campagne) sur plusieurs fils, et pour dire
[où elle en est](#flux). Un moteur qui n'écrit que `handle()` ne change en rien.

Une autre, `reference_games()`, est optionnelle aussi et hors de ce contrat HTTP : aucune route ne l'appelle. Un
moteur l'écrit pour être mesuré par le banc de vitesse du core, `make engine-bench GAME={slug}`, à un fil ou à `THREADS=N`
([ADR 0892](../../docs/adr/0892-un-moteur-natif-fournit-ses-parties-de-reference-au-banc-du-core.md)).
