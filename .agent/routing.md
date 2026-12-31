# Routing et controllers

## Approche hybride Twig + API async

Le projet n'est pas une SPA. L'architecture est "thin shell" :
- Les controllers Twig rendent un shell HTML minimal avec les données d'initialisation
- Le JS charge les données dynamiques via des appels API asynchrones
- La session Symfony standard gère l'authentification (pas de JWT)

## Controllers Twig (`src/Controller/`)

Rendent uniquement la structure HTML et les données initiales via `data-*` attributes.
Aucune logique de jeu lourde — juste la récupération des données minimales pour le shell.

Le HTML rendu utilise Bootstrap 5.3 comme unique librairie de design — voir
`.agent/frontend.md`.

| Route              | Controller         | Description                    |
|--------------------|--------------------|--------------------------------|
| `GET /`            | HomeController     | Page d'accueil                 |
| `GET /cards`       | CardController     | Grille de cartes paginée       |
| `GET /cards/{id}`  | CardController     | Fiche d'une carte              |
| `GET /rules`       | RuleController     | Navigateur de règlement        |
| `GET /rules/{index}` | RuleController   | Fiche d'une règle (`103.3.b`)  |
| `GET /deck`        | DeckController     | Shell du deck builder          |
| `GET /sessions`    | SessionController  | Liste des parties (**écrite**, **auth**) |
| `GET /games/{id}/sessions/new` | SessionController | Créer une partie (**auth**) ; `404` pour un jeu sans moteur ou sans écran de partie (`GameSessionScreenlessInterface`, qu'aucun jeu n'implémente aujourd'hui — [ADR 0703](../docs/adr/0703-new-game-est-rouvert-pour-cyberpunk-son-plateau-reste-ouvert.md)) |
| `GET /sessions/{id}` | SessionController | Shell de la partie (**écrit**, **auth**) |
| `GET /games/{id}/simulations` | SimulationController | Les campagnes de simulations d'un jeu (**écrit**, **auth**), puis `/new`, `/{campaign}`, `/comparison?one=&other=` et `/settings` ; `404` pour un jeu sans `SimulationScreenInterface` |
| `GET /replay/{id}` | ReplayController   | Shell d'analyse de partie      |

### Les vues collection filtrent par la query string

`/cards` et `/decks` lisent leurs critères dans la query string via un objet de filtre
dédié (`CardListFilter`, `DeckListFilter`) qui **valide contre ses propres listes
blanches** — c'est ce même objet qui fournit les `<option>` du formulaire, donc une clé de
tri inconnue ne peut jamais atteindre le query builder.

**`domain` accepte un TABLEAU sur `/cards`** (`domain[]=4&domain[]=6`, la forme scalaire restant lue) : une **union**,
une puce par domaine, listés dans l'ordre que le jeu énumère (`domain.position`) —
[task-67](../docs/tasks/task-67-selecteur-de-domaines-et-leur-ordre.md#journal-des-agent).

**`deck` sur `/cards` est un critère d'identifiant qui IMPLIQUE SON JEU**, comme `set` : les cartes d'une liste,
toutes sections comprises, une fois chacune —
[task-103](../docs/tasks/task-103-filtrer-les-cartes-par-deck.md#journal-des-agent).

**Le catalogue d'un plugin peut filtrer par MÉCANIQUE**, des chaînes opaques validées contre la liste blanche que le
plugin publie — [Riftbound](../src/Plugin/Riftbound/.agent/routing.md#le-filtre-par-mecanique).

### Le jeu courant est en session, tout le reste est dans l'URL

`App\Core\Game\Context\CurrentGame` porte le jeu sélectionné dans la navbar
(`docs/getdesign.md` §8.2). C'est, avec la langue, la **seule** chose que ce projet garde en
session côté navigation, et elle obéit à une règle unique, écrite une fois et appliquée par tous
les contrôleurs rattachés à un jeu :

| L'URL dit | Effet |
|---|---|
| `?game=1` | le jeu 1 devient courant, et le reste |
| `?game=0`, `?game=` | le contexte est vidé — « tous les jeux », explicitement |
| rien | le jeu courant s'applique par défaut |

**L'URL l'emporte toujours et met le contexte à jour, jamais l'inverse** : un lien, un
signet ou une adresse collée doit montrer ce qu'il annonce. Le jeu résolu repasse ensuite
par l'objet de filtre de la page, de sorte qu'un jeu hérité de la session produise la même
puce supprimable et le même compteur « N of TOTAL » qu'un jeu saisi — §8.2 prévient du coût
de cette mémorisation (des listes implicitement filtrées) et c'est là qu'il se paie.

Conséquence à ne pas oublier en écrivant un lien : **`path('app_card_index')` ne vide plus
la liste de ses critères**, puisque l'absence de `game` signifie désormais « applique le
contexte ». Un bouton « tout effacer » et la croix d'une puce doivent passer `game: 0`.

**La langue suit la même règle, pour toute requête** : `?locale=` d'une langue de `framework.enabled_locales` (`en`,
`fr`) est retenu en session par `App\Core\Locale\CurrentLocale`, que son écouteur pose avant le `LocaleListener` de
Symfony, une autre valeur est ignorée sans rien vider ([ADR 0514](../docs/adr/0514-la-langue-choisie-tient-sur-tout-le-site-retenue-en-session.md)).

### Tout le bloc « session » demande un compte — lectures comprises

Toutes ces routes demandent un compte, lectures comprises
([ADR 0036](../docs/adr/0036-tout-le-bloc-session-demande-un-compte.md)). Ce que la décision ne touche pas : le masquage par siège, `state` servi brut à côté de `projection`
([ADR 0012](../docs/adr/0012-state-reste-servi-tel-quel.md)), `/sessions` qui liste TOUT (`?user=` est un critère,
jamais une garde), les règles de siège des écritures, et `/rules`, `/decks`, `/cards`, `/api/rules/…` qui restent
publics. Un siège humain *est* un compte, d'où la création déjà gardée. Le refus garde **deux formes** :

| Route | Refus | Pourquoi cette forme |
|---|---|---|
| `GET /sessions` | `IsGranted` → redirection `/login` | c'est un écran HTML |
| `GET /sessions/{id}` | `IsGranted` → redirection `/login` | c'est un écran HTML |
| `GET /games/{id}/sessions/new` | `IsGranted` → redirection `/login` | c'est un écran HTML |
| `GET /api/sessions/{id}/state` | `401` JSON `UNAUTHENTICATED`, écrit à la main | un `IsGranted` déclencherait le point d'entrée du pare-feu `form_login`, donc une **redirection** que `fetch()` suivrait pour finir par parser du HTML |
| `GET /api/sessions/{id}/journal` | idem | idem |
| `GET /api/sessions/{id}/rollback` | idem | idem |
| `POST /api/sessions` | idem | idem |
| `POST /api/sessions/{id}/action` | idem, **plus un siège** (`403 NOT_A_PLAYER`) | idem |
| `POST /api/sessions/{id}/advance` | idem | idem |
| `POST /api/sessions/{id}/rollback` | idem | idem |
| `POST /api/sessions/{id}/concede` | idem, **plus un siège** (`403 NOT_A_PLAYER`) | idem |

Les trois lectures JSON n'exigent **aucun siège**, et c'est ce qui les distingue encore des
écritures de la même route : lire où l'on peut revenir n'écrit rien.

Deux conséquences sur le payload de `POST /api/sessions`, toutes deux vérifiées par un test :

- **le joueur ne s'envoie pas.** Le siège humain reçoit l'utilisateur de la requête ; un champ
  que le client remplirait serait un champ qu'on pourrait mentir ;
- **un seul siège humain**, refusé en `422`. Deux demanderaient un hotseat (une interface
  capable de cacher une main à quelqu'un qui regarde le même écran) ou un multijoueur, dont
  aucun n'existe. **Zéro reste valide** : c'est une partie CPU contre CPU, ce que la mesure
  produit. La commande n'est pas concernée — elle n'authentifie personne, et c'est son usage.

**Le règlement fait exception, et c'est délibéré.** `/rules` porte bien un `?game=`, mais le
jeu n'y est pas un critère : c'est l'identité du document. Un contexte vide n'y donne donc
pas une page vide mais le règlement par défaut — `103.3.b` existe dans les trois documents
et n'y dit pas la même chose, « tous les jeux » n'y est pas une réponse. Le paramètre reste
optionnel pour que `/rules/103.3.b` demeure l'URL courte et citable de §12.6 : une règle se
cite par son numéro, jamais par un identifiant de ligne.
**Le texte servi est celui de la locale de référence du jeu** (`game.rules_locale`, repli `en_EN`) ; seule l'API
lit `?locale=`, et `meta.locale` nomme ce qu'elle a servi ([ADR 0180](../docs/adr/0180-la-locale-de-reference-d-un-reglement-est-sur-game.md)).

Conséquence recherchée : une liste filtrée est une URL partageable, et une page peut en
pré-sélectionner une autre par un simple lien — la fiche d'un jeu envoie vers
`/cards?game=1&set=3` (set déjà sélectionné) et `/decks?game=1`, sans une ligne de JS.
La pagination (`templates/_pagination.html.twig`) rejoue ces mêmes paramètres, sinon les
critères disparaîtraient dès la page 2.

## Controllers API (`src/Api/`)

Retournent exclusivement du JSON. Utilisés par le JS pour les interactions dynamiques.

| Route                                  | Méthode | Description                        |
|----------------------------------------|---------|------------------------------------|
| `/api/sessions`                        | POST    | Créer une partie (**écrite**)      |
| `/api/sessions/{id}/state`             | GET     | État d'une partie (**écrite**)     |
| `/api/sessions/{id}/action`            | POST    | Rejouer une action légale (**écrite**) |
| `/api/sessions/{id}/advance`           | POST    | **Un** pas du moteur (**écrite**)  |
| `/api/sessions/{id}/rollback`          | GET     | Points de reprise (**écrite**)     |
| `/api/sessions/{id}/rollback`          | POST    | Reprendre plus tôt (**écrite**)    |
| `/api/sessions/{id}/concede`           | POST    | Concéder, à tout moment (**écrite**) |
| `/api/sessions/{id}/journal`           | GET     | Journal des décisions (**écrite**) |
| `/api/rules/{gameSlug}/{index}`       | GET     | Une règle depuis son numéro        |
| `/api/decks/{id}/chains`              | GET     | Chaînes d'un deck (**écrite**)     |
| `/api/onepiece/decks/{id}`            | GET · PATCH · DELETE | État, renommer, supprimer un deck One Piece (**écrite**) |
| `/api/onepiece/decks/{id}/cards/{number}` | PUT  | Quantité d'un numéro (**écrite**)  |
| `/api/onepiece/decks/{id}/leader`     | PUT · DELETE | Poser, retirer le Leader (**écrite**) |
| `/api/onepiece/decks/{id}/clear`      | POST    | Vider une section ou le deck (**écrite**) |
| `/api/onepiece/decks/{id}/catalog`    | GET     | Catalogue du constructeur pour ce deck (**écrite**) |
| `/api/onepiece/decks/{id}/import/review` · `/import` | POST | Revoir, appliquer une liste (**écrite**) |
| `/api/cyberpunk/decks/{id}`           | GET · PATCH · DELETE | État, renommer, supprimer un deck Cyberpunk (**écrite**) |
| `/api/cyberpunk/decks/{id}/cards`     | POST    | Ajouter, retirer, fixer une carte dans une section (**écrite**) |
| `/api/cyberpunk/decks/{id}/clear`     | POST    | Vider une section ou le deck (**écrite**) |
| `/api/cyberpunk/decks/{id}/catalog`   | GET     | Catalogue du constructeur pour ce deck (**écrite**) |
| `/api/cyberpunk/decks/{id}/import`    | POST    | Revoir (`dryRun`), appliquer une liste (**écrite**) |
| `/api/onepiece/decks/{id}/analysis`   | GET · POST | L'analyse stockée d'un deck One Piece située dans la ligne de base, la rejouer (**écrite**) |
| `/api/onepiece/decks/{id}/interactions` | GET | Le graphe d'interaction d'un deck One Piece, recalculé à chaque lecture (**écrite**) |
| `/api/cyberpunk/decks/{id}/analysis`  | GET · POST | L'analyse stockée d'un deck Cyberpunk, chaque KPI et ses positions dans la ligne de base, la rejouer (**écrite**) |
| `/api/cyberpunk/decks/{id}/interactions` | GET | Le graphe d'interaction d'un deck Cyberpunk, recalculé à chaque lecture (**écrite**) |
| `/api/cyberpunk/decks/{id}/analysis/drawing` | GET | Le dessin de l'analyse d'un deck Cyberpunk pour le tiroir, en HTML (**écrite**) |
| `/api/{gameSlug}/simulation-campaigns` | GET · POST | Lister, créer une campagne de simulations (**écrite**, **auth**) |
| `/api/{gameSlug}/simulation-campaigns/{id}` | GET | Une campagne et sa synthèse (**écrite**, **auth**) |
| `/api/{gameSlug}/simulation-campaigns/{id}/launch` | POST | La lancer, `202` sans attendre (**écrite**, **auth**) |
| `/api/{gameSlug}/simulation-campaigns/comparison` | GET | Deux synthèses côte à côte (**écrite**, **auth**) |
| `/api/cyberpunk/simulation-campaigns/{id}/values` | GET | Les values d'une campagne Cyberpunk dans le pool de son scénario, `?level=` (**écrite**, **auth**) |
| `/api/cyberpunk/simulation-campaigns/values` | GET | Celles de plusieurs côte à côte, `?campaigns=3,5&level=` (**écrite**, **auth**) |
| `/api/{gameSlug}/simulation-settings` | GET · PUT | Les réglages du moteur natif, écrits et appliqués (**écrite**, **auth**) |
| `/api/{gameSlug}/playbooks/{list}`    | GET     | Le playbook d'une liste, une position à la fois : la question est au plugin (**écrite**, **auth**) |
| `/api/{gameSlug}/playbooks/{list}/plans` | GET  | Les plans d'une liste, une tranche à la fois (**écrite**, **auth**) |
| `/api/{gameSlug}/playbooks/{list}/hand` | GET   | Ce que le livre répond à une main de départ (**écrite**, **auth**) |
| `/api/{gameSlug}/plays`               | GET     | Les plays que des cartes ouvrent, `?cards=` (**écrite**, **auth**) |
| `/api/{gameSlug}/plays/{play}`        | GET     | Un play et ce que chaque liste en dit (**écrite**, **auth**) |
| `/api/deck/{id}/profile`              | GET     | Profil analysé d'un deck           |
| `/api/replay/{snapshotId}`            | GET     | Charger un snapshot                |
| `/api/replay/{snapshotId}/what-if`    | POST    | Simuler une décision alternative   |

Ce tableau est une **cible**, pas un inventaire : du bloc « session », les cinq premières lignes
existent, les deux de `replay` non. Le pluriel y est la
convention réellement suivie par le code écrit depuis (`/api/decks/{id}`, `/api/rules`), et les
lignes non écrites gardent le singulier de la rédaction initiale — elles seront corrigées quand
elles seront implémentées, pas avant.

Son payload est `{seats: [{deck, controller?, behaviour?, name?}, …], seed?, matchId?}`, et
`seats` est **ordonné** : la position d'un siège dans le tableau est sa position dans l'état de
la partie. La porter par l'ordre plutôt que par une clef évite qu'un client envoie deux sièges 0.

**Ces deux routes ne nomment aucun jeu**, et c'est la règle à retenir pour les suivantes. La
création résout des identifiants de deck, en déduit le jeu, et demande à `GameSessionService` le
plugin qui sait le monter — la même forme que l'analyse de deck. Un contrôleur de jeu ne porte que
du HTTP : lire un JSON, résoudre des identifiants, traduire un refus de règle en code de statut.
Toute la stratégie du projet (analyse → simulation → parties réelles) suppose que ces chemins
traversent le **même** service ; une seconde façon de démarrer une partie rendrait les trois
incomparables.

`GET /api/sessions/{id}/state` **recopie un snapshot, il n'en calcule aucun**. `state` est un
payload que le plugin possède ; un contrôleur qui déciderait ici de ce qu'est « la main du joueur
0 » remettrait la règle du jeu dans `src/Api/`. `?sequence=N` rend un état antérieur — « reprendre
depuis un état » commence par pouvoir en lire un.

**La vue de jeu ne rend aucun état dans son HTML.** Le premier geste de son JS est d'appeler cette
route, y compris à l'ouverture. Servir l'état dans le HTML puis le rafraîchir en JSON donnerait
deux sérialisations du même plateau, dont une seule serait éprouvée.

À côté de `state`, la réponse porte `projection` : ce que le **siège qui regarde** a le droit de
voir, calculé par le plugin (`GameSessionPlayInterface`). Le Core n'en porte que le **contrat**, et
il tient en quatre phrases :

- **`awaiting.kind` est un vocabulaire FERMÉ que le plugin possède**, et c'est le seul champ que
  l'interface consulte pour savoir quoi afficher. Le client **imprime** l'identifiant, il ne le
  traduit jamais et n'en compose aucune phrase ; un `kind` inconnu du front est une erreur
  bruyante, jamais un repli sur « lecture seule » ;
- **`awaiting.detail` dit ce que l'attente doit DIRE, jamais une façon d'y répondre** — énumérer des
  objets à désigner n'en est pas une, composer une réponse pour le joueur en serait une ;
- **aucune entrée ne porte d'`id`** : le client **compose** l'identifiant canonique du geste qu'il
  envoie, et `POST /action` vérifie son appartenance à l'offre du moteur — `legalActions` n'est pas
  servi ([ADR 0003](../docs/adr/0003-le-retrait-de-legalactions.md)) ;
- **une ABSENCE et un VIDE ne disent pas la même chose** : une clef absente dit « pas ta question »,
  `null`, `[]` ou `0` disent « on a regardé, et voici la réponse ».

**La forme servie de chaque `detail`, chaque champ de `projection` et leurs invariants sont ceux de
Riftbound, donc dans son plugin** : [`src/Plugin/Riftbound/.agent/routing.md`](../src/Plugin/Riftbound/.agent/routing.md), qui
se consulte par titre, jamais entier.

`POST /api/sessions/{id}/action` prend `{seq, actionId}` et **rien d'autre** : le siège se déduit
de l'utilisateur authentifié — un siège que le client nommerait serait un siège dont il pourrait
mentir — et l'action est un identifiant que le client compose et que le serveur vérifie contre
l'offre du moteur ([ADR 0003](../docs/adr/0003-le-retrait-de-legalactions.md)). `seq` périmé →
`409`, ce qui tue le double-clic et l'arrivée désordonnée sans une ligne de JS ; ce contrôle est du
HTTP et vit dans le contrôleur, là où le refus de règle (`422`, avec son numéro) vient du plugin.
L'action demande un compte et un siège, avec le `401` écrit à la main pour la même raison.

`POST /api/sessions/{id}/advance` fait avancer la partie **d'un seul pas** — un pas étant tout ce
qui se produit sans qu'on le demande à personne : la décision d'un siège CPU, ou une tâche que les
règles imposent (readier, channeler, piocher). Le client rappelle tant qu'un pas revient.

**Un moteur natif qui ne sert pas une route de session rend `503 ENGINE_UNAVAILABLE`** (injoignable, trop lent, hors
contrat) **ou `502 ENGINE_FAILED`** (il a répondu sans servir), en JSON, sans rien avoir écrit — jamais un `422`
([`NativeEngineErrors`](../src/Api/NativeEngineErrors.php#deux-pannes)).

**Le navigateur donne le rythme, jamais la décision** : la création et l'action n'avancent rien, chaque pas écrit
son snapshot, `step: null` n'est pas une erreur, et la route exige un siège sauf dans une partie sans humain
([ADR 0089](../docs/adr/0089-advance-fait-un-seul-pas.md)).

La projection et l'action passent par `GameSessionPlayInterface`, troisième contrat de siège après
`GameSessionSetupInterface` (monter) et `GameSessionLifecycleInterface` (franchir) — même
frontière à chaque fois : le Core porte le transport, le plugin porte la règle.

`/api/sessions/{id}/rollback` **reprend la partie depuis un état antérieur**, et c'est la
contrepartie écrite du `?sequence=N` ci-dessus : « reprendre depuis un état » commençait par pouvoir
en lire un, et cette route est la suite. C'est un outil de **mise au point** — repasser au même
endroit avec la même main pour observer un déclenchement — assumé comme tel plutôt que caché.

**Il n'efface rien, il AJOUTE** un état, copie de la cible, étiqueté `rolled_back_from`
([ADR 0088](../docs/adr/0088-rolled-back-from-est-une-provenance-d-etat.md)), et rejouer les mêmes gestes redonne les
mêmes tirages. Le `GET` rend les points de reprise (compte, aucun siège) ; le `POST {seq, target}` exige un siège sauf
partie sans humain (`409` périmé, `404 NO_SNAPSHOT`, `409 ALREADY_AT_TARGET`). Aucun plugin n'est traversé hors
projection, et le statut suit l'état repris par `rewind_to_setup` / `rewind_to_play`, qui ne vont que vers l'arrière
— [task-08](../docs/tasks/task-08-historique-replay-whatif.md#journal-des-agent).

`POST /api/sessions/{id}/concede` **concède pour le siège de l'utilisateur, à tout moment** — hors de son tour, pendant
une demande posée à l'autre siège : sans payload ni `seq`, par le contrat optionnel `GameSessionConcedeInterface` ; un
jeu qui ne l'implémente pas répond `422 CONCESSION_UNSUPPORTED`, un refus de règle garde le code du plugin, et la
réponse est celle de `/action` ([ADR 0425](../docs/adr/0425-la-concession-passe-par-une-route-du-core-utilisable-a-tout-moment.md)).

`GET /api/sessions/{id}/journal` relit les décisions consignées (`session_decisions`, `.agent/database.md`) sans
rien interpréter, puis traverse le plugin par le contrat optionnel `GameSessionJournalInterface`, avec le siège de
l'utilisateur : le fournisseur du jeu rend les lignes que ce siège peut lire, et le Core les recopie sans les ouvrir.
Un jeu sans fournisseur sert son journal entier, et un compte qui n'est aucun siège le lit entier
([ADR 0819](../docs/adr/0819-le-journal-d-une-partie-traverse-le-plugin-par-un-contrat-optionnel-du-core.md)).

`GET /api/decks/{id}/chains` sert la section « Chaînes » de l'écran d'analyse. Comme la création
de partie et l'analyse de deck, **il ne nomme aucun jeu** : il résout un deck, en déduit le jeu, et
demande à `DeckChainsService` le plugin qui sait répondre (`DeckChainsInterface`, taggé
`app.deck_chains`). **Un jeu sans cette capacité répond `404 UNSUPPORTED_GAME`**, jamais une liste
vide — « ce jeu ne dérive pas de chaînes » et « ce deck n'en a aucune » sont deux réponses opposées.
La charge utile de Riftbound — ses extrémités, `counted`, `selfPaired`, `link` et `powerBudget` —
est dans [`src/Plugin/Riftbound/.agent/routing.md`](../src/Plugin/Riftbound/.agent/routing.md).

**Le constructeur de One Piece a son API sous `/api/onepiece/decks/{id}`**, à côté de `/api/decks/{id}` qui reste celle
de Riftbound : chaque écriture répond par l'état complet du deck (`DeckBuildState.schema.json`), un refus du plugin
garde son statut et rend sa valeur en capitales pour code, un deck d'un autre jeu répond `404 UNKNOWN_DECK`, une
écriture sans compte `401` JSON — la table des routes est dans
[la fiche E2/4.2](../docs/tasks/one-piece/E2-construction-de-deck/4.2-l-api-du-constructeur-one-piece.md#mesures-e2-4-2).
**Son graphe d'interaction est sous `/api/onepiece/decks/{id}/interactions`** : une lecture sans compte, rien stocké,
`data.status` à `not_measured` sans les artefacts du compilateur, `422 INTERACTIONS_REFUSED` pour un deck illisible —
[la fiche E8/4.1](../docs/tasks/one-piece/E8-graphe-d-interaction/4.1-l-api-du-graphe-d-interaction-one-piece.md#livree-one-piece-e8-4-1).

**Le constructeur de Cyberpunk a son API sous `/api/cyberpunk/decks/{id}`**, de la forme de `/api/decks/{id}` sans en
partager le code ([ADR 0564](../docs/adr/0564-le-constructeur-de-deck-a-une-base-commune-au-core-et-des-vues-assets-controleurs-et-services-dedies-par-jeu.md)) :
l'état complet et son `ETag` à chaque réponse, `If-Match` comparé à cet `ETag` (`409 STALE_VERSION` avec l'état),
`Idempotency-Key`, l'import en `dryRun` par défaut puis `replace` ou `merge` nommé, un refus du plugin avec son statut et
sa valeur en capitales, `404 UNKNOWN_DECK` pour un deck d'un autre jeu — la table des routes est dans
[la fiche E4/4.2](../docs/tasks/cyberpunk/E4-construction-de-deck/4.2-l-api-du-constructeur-cyberpunk.md#routes).
**Son analyse est sous `/api/cyberpunk/decks/{id}/analysis`** : `GET` relit l'analyse stockée (`data: null` sans analyse),
`POST {revision}` la rejoue (`409 STALE_REVISION`, `422 ANALYSIS_REFUSED`), chaque position portant les clefs qui mènent
à sa valeur — [la fiche E5/4.3](../docs/tasks/cyberpunk/E5-analyse-de-deck/4.3-l-api-d-analyse-du-constructeur-cyberpunk.md#livree-cyberpunk-e5-4-3).
**Son graphe d'interaction est sous `/api/cyberpunk/decks/{id}/interactions`** : une lecture sans compte, rien stocké,
`422 INTERACTIONS_REFUSED` pour un deck illisible — [la fiche E5/4.4](../docs/tasks/cyberpunk/E5-analyse-de-deck/4.4-l-api-du-graphe-d-interaction-cyberpunk.md#livree-cyberpunk-e5-4-4).
**Le dessin de son analyse est sous `/api/cyberpunk/decks/{id}/analysis/drawing`**, seule route de `/api/` qui réussit en
`text/html` : un fragment pour le tiroir, ses refus restant l'enveloppe JSON (`404 UNKNOWN_DECK`, `422 ANALYSIS_REFUSED`) —
[la fiche E6/4.1](../docs/tasks/cyberpunk/E6-design-de-l-analyse/4.1-la-route-du-dessin-de-l-analyse.md#livree-cyberpunk-e6-4-1).

**Les simulations sont sous `/api/{gameSlug}/simulation-campaigns` et `/simulation-settings`**, génériques par jeu : un jeu sans
campagnes répond `404 UNSUPPORTED_GAME`, et aucune route de campagne n'interroge le moteur — la table des routes et de leurs
refus est dans [la fiche E14/4.1](../docs/tasks/cyberpunk/E14-simulations/4.1-l-api-des-campagnes.md#routes).
**Les values d'une campagne Cyberpunk sont sous `/api/cyberpunk/simulation-campaigns`**, hors du chemin générique : le Core ne connaît
pas ce mot. Un niveau à la fois, `reading: null` en `200` quand la campagne ne les a pas comptées —
[leurs refus](../src/Plugin/CyberpunkTCG/document/engine/campaign.md#api-values).

**Le livre d'un jeu est sous `/api/{gameSlug}/playbooks` et `/plays`**, par `PlaybookInterface` : un jeu sans livre, ou sans cette part, répond `404 UNSUPPORTED_GAME`, et le
Core ne lit ni la question ni la réponse — [ce que sert Cyberpunk, et ses refus](../src/Plugin/CyberpunkTCG/document/playbook/README.md#api).

## Format de réponse API

Succès :
```json
{
    "success": true, 
    "data": { ... }, 
    "meta": { ... }
}
```
Erreur :
```json
{ 
    "success": false, 
    "error": { 
        "code": "INVALID_ACTION", 
        "message": "..."
    }
}
```
## Règles

- Aucune logique de jeu dans les controllers — uniquement appel de services
- Les controllers API catchent les exceptions métier et les transforment en JSON
- Les routes API sont préfixées `/api/` et retournent toujours `application/json`
- Les routes Twig redirigent vers `/` si la session est expirée
- Les controllers respectent les limites de `.agent/conventions.md` (méthodes < 50
  lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10 dépendances par
  constructeur) — un controller trop chargé signale une action à déplacer dans un service
