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
| `GET /rules/{index}` | RuleController   | Fiche d'une règle (`103.2.b`)  |
| `GET /deck`        | DeckController     | Shell du deck builder          |
| `GET /sessions`    | SessionController  | Liste des parties (**écrite**, **auth**) |
| `GET /games/{id}/sessions/new` | SessionController | Créer une partie (**auth**) |
| `GET /sessions/{id}` | SessionController | Shell de la partie (**écrit**, **auth**) |
| `GET /replay/{id}` | ReplayController   | Shell d'analyse de partie      |

### Les vues collection filtrent par la query string

`/cards` et `/decks` lisent leurs critères dans la query string via un objet de filtre
dédié (`CardListFilter`, `DeckListFilter`) qui **valide contre ses propres listes
blanches** — c'est ce même objet qui fournit les `<option>` du formulaire, donc une clé de
tri inconnue ne peut jamais atteindre le query builder.

**`domain` accepte un TABLEAU sur `/cards`** (`domain[]=4&domain[]=6`, la forme scalaire
`domain=4` restant lue) : plusieurs domaines cochés sont une **union** — au moins un des
domaines —, une puce supprimable chacun, et le contrôle est une **liste déroulante à cases à
cocher** (task-67, un revirement daté de `getdesign.md` §10.2). Les domaines y sont listés dans
l'ordre que le jeu **énumère** et non dans l'alphabet, porté par `domain.position` que
l'importeur du plugin écrit et sur lequel `DomainRepository::findAllOrdered()` trie — donc tout
écran qui liste les domaines en hérite. L'autre lecture, l'**identité de deck** (103.1.b,
« toutes les cartes d'une paire »), est un critère dérivé d'une Legend et vit ailleurs
(`RiftboundCatalogFilter::$identityDomainIds`).

**`deck` sur `/cards` est un critère d'identifiant qui IMPLIQUE SON JEU**, comme `set` : il rend
les cartes d'une liste, **toutes sections comprises** — Legend, Champion, main deck,
Battlefields, runes et sideboard (la population qui les écarte est celle d'une *pioche*, une
question de KPI), une carte présente dans deux sections sortant **une** fois. Le contrôle est un
`<select>` à un `<optgroup>` par jeu, et la fiche d'un deck y envoie
(`path('app_card_index', { game: …, deck: … })`).

### Le jeu courant est en session, tout le reste est dans l'URL

`App\Core\Game\Context\CurrentGame` porte le jeu sélectionné dans la navbar
(`docs/getdesign.md` §8.2). C'est la **seule** chose que ce projet garde en session côté
navigation, et elle obéit à une règle unique, écrite une fois et appliquée par tous les
contrôleurs rattachés à un jeu :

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

### Tout le bloc « session » demande un compte — lectures comprises

**Décision Raulnet du 2026-08-16**, et c'est un revirement daté :
[ADR 0036](../docs/adr/0036-tout-le-bloc-session-demande-un-compte.md). Ce qu'elle ne touche pas —
et c'est ce qui la garde petite :

- **le masquage par siège est inchangé.** Un compte connecté qui ne tient aucun siège voit
  exactement ce qu'un spectateur voyait — le siège seul donne une main (108.7, 128) ;
- **`state` reste servi brut à côté de `projection`**
  ([ADR 0012](../docs/adr/0012-state-reste-servi-tel-quel.md)) ;
- **`/sessions` liste TOUT**, y compris les parties des autres comptes et celles de
  `{jeu}:game:init` qui n'ont pas de joueur. Le filtre `?user=` est un **critère**, jamais une
  garde — les cacher ferait de la liste une vue partielle sans le dire ;
- **les règles de siège des écritures ne bougent pas.** La frontière entre lire et écrire a changé
  de place : elle n'est plus dans l'authentification, elle est dans le **siège** ;
- **`/rules`, `/decks`, `/cards` et `/api/rules/…` restent publics.**

**La création demandait déjà un compte, et sa raison n'a jamais été la protection d'une écriture** :
un siège humain *est* un compte (`game_session_seats.user_id`), donc une partie créée par un anonyme
aurait un joueur que rien ne nomme. Elle a maintenant de la compagnie, et le refus garde ses **deux
formes** — c'est la seule chose à retenir en ajoutant une route ici :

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
pas une page vide mais le règlement par défaut — `103.2.b` existe dans les trois documents
et n'y dit pas la même chose, « tous les jeux » n'y est pas une réponse. Le paramètre reste
optionnel pour que `/rules/103.2.b` demeure l'URL courte et citable de §12.6 : une règle se
cite par son numéro, jamais par un identifiant de ligne.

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
| `/api/sessions/{id}/journal`           | GET     | Journal des décisions (**écrite**) |
| `/api/rules/{gameSlug}/{index}`       | GET     | Une règle depuis son numéro        |
| `/api/decks/{id}/chains`              | GET     | Chaînes d'un deck (**écrite**)     |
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


double-clic et l'arrivée désordonnée sans une ligne de JS ; ce contrôle est du HTTP et vit dans le
contrôleur, là où le refus de règle (`422`, avec son numéro) vient du plugin. Comme la création,
la lecture est ouverte et l'action demande un compte, avec le `401` écrit à la main pour la même
raison.

`POST /api/sessions/{id}/advance` fait avancer la partie **d'un seul pas** — un pas étant tout ce
qui se produit sans qu'on le demande à personne : la décision d'un siège CPU, ou une tâche que les
règles imposent (readier, channeler, piocher). Le client rappelle tant qu'un pas revient.

C'est la répartition de §12.12 poussée jusqu'au bout : **le navigateur donne le rythme, jamais la
décision**. Il ne choisit pas ce qui se passe, seulement quand le montrer. La méthode bouclait
autrefois côté serveur jusqu'à ce que la partie attende un humain, si bien qu'une réponse portait
plusieurs choses déjà faites et que l'écran ne pouvait animer que leur résultat cumulé.

Trois conséquences, toutes vérifiées par un test :

- **la création et l'action n'avancent plus rien.** Il n'y a qu'une façon de jouer un pas, sinon
  un `201` rendrait un état qui n'est ni celui du montage ni celui de la partie ;
- **chaque pas écrit son propre snapshot**, donc la suite des états *est* le flux que le replay
  rejouera. C'est ce qui permet de ne pas écrire d'`events[]` à côté, et donc de ne pas produire
  les deux structures que §12.12 interdit ;
- **`step: null` n'est pas une erreur** : le moteur n'a plus rien à faire seul. Le client lit alors
  `projection.awaiting` (qui attend-on ?) et `projection.advance` (reste-t-il un pas ?) — deux
  questions distinctes, `none` couvrant aussi bien « une tâche attend le moteur » que « la partie
  est finie ».

Tout ce bloc exige un compte, lectures comprises ; ce que celle-ci exige **en plus** est un
siège — sauf dans une partie qui n'en a aucun d'humain, la partie de mesure que personne ne
pourrait dérouler autrement.

La projection et l'action passent par `GameSessionPlayInterface`, troisième contrat de siège après
`GameSessionSetupInterface` (monter) et `GameSessionLifecycleInterface` (franchir) — même
frontière à chaque fois : le Core porte le transport, le plugin porte la règle.

`/api/sessions/{id}/rollback` **reprend la partie depuis un état antérieur**, et c'est la
contrepartie écrite du `?sequence=N` ci-dessus : « reprendre depuis un état » commençait par pouvoir
en lire un, et cette route est la suite. C'est un outil de **mise au point** — repasser au même
endroit avec la même main pour observer un déclenchement — assumé comme tel plutôt que caché.

**Il n'efface rien, il ajoute**, et c'est la seule chose à retenir si on n'en retient qu'une.
L'immuabilité d'un snapshot est absolue (`.agent/database.md`, décision task-08 « ne rien
élaguer »), donc « revenir au début du tour 4 » n'est pas une suppression des états 5 à 27 : c'est un
**28e état** dont le contenu est la copie du quatrième, et `game_snapshots.rolled_back_from` en est
l'étiquette. Trois conséquences, toutes vérifiées par un test :

- les pas « annulés » restent lisibles par `?sequence=N`, et le journal des décisions qui les cite
  continue de pointer sur des états qui existent ;
- le retour est **dans le flux**, donc un replay le rejouera comme il rejoue le reste — il n'y a pas
  une histoire officielle et une histoire réelle, ce qui est exactement ce que §12.12 refuse ;
- rejouer les mêmes gestes après un retour redonne **les mêmes tirages** : `randomizerFor()` dérive
  son flux de `(graine, opération, occurrence)` et le compteur d'occurrences voyage *dans* le
  payload, donc un état recopié reprend son hasard là où il l'avait laissé. C'est ce qui rend l'outil
  utile plutôt que curieux — un retour qui redistribuerait les cartes ne servirait qu'à observer un
  autre défaut.

**Deux verbes sur une route, deux questions du même geste.** Le `GET` rend les points de reprise —
le premier état de chaque tour, dérivé d'un `GROUP BY` sur `turn_number`, l'état courant exclu — et
il demande **un compte et aucun siège**, comme toute lecture de partie : des rangs et des numéros
de tour, jamais une carte.
Le `POST` prend `{seq, target}` et écrit, donc il exige un compte et un siège, avec l'exception de
`/advance` mot pour mot — une partie sans siège humain reste manipulable, et c'est justement celle
qu'on met au point. `seq` périmé → `409`, cible inexistante → `404 NO_SNAPSHOT` (le même code que
`?sequence=N`, parce que c'est le même refus), cible qui n'est pas antérieure → `409
ALREADY_AT_TARGET` plutôt qu'un jumeau du dernier état écrit pour rien.

**Elle ne traverse aucun plugin — sauf pour la projection qu'elle rend**, et ce n'est pas une
économie mais un fait qui vaut d'être lu : recopier un état ne demande **aucune règle de jeu**,
puisqu'un snapshot est complet par contrat. C'est la première fois que cette propriété est
réellement éprouvée. Décider du statut qui en découle n'en demande pas davantage : le workflow pose
déjà les deux questions au plugin, et `GameSessionLifecycle::rewind()` obtient la réponse sans
qu'aucune méthode d'interface soit ajoutée. **Un second jeu aura le retour arrière sans écrire une
ligne.**

**Le statut suit l'état repris, et il ne pouvait pas ne pas le suivre.** Deux transitions de retour
ont été ajoutées à `config/packages/workflow.yaml` (`rewind_to_setup`, `rewind_to_play`), gardées par
les **mêmes** questions que `begin_play` et `conclude` lues à l'envers. Sans elles, revenir avant le
Mulligan laisserait une session `in_progress` — ou `finished` — par-dessus un plateau qui attend la
117 : `canBeginPlay()` répondrait non pour toujours et la partie serait morte debout. `winnerIndex`
tombe avec le statut, sinon une partie rouverte afficherait un gagnant sur un plateau où personne n'a
gagné. Elles ne vont **que** vers l'arrière : `begin_play` et `conclude` gardent le monopole des
règles 118 et 472, ce qui évite une seconde façon de gagner.

`GET /api/sessions/{id}/journal` est l'exception qui confirme la règle : il **ne traverse aucun
plugin**. Une décision consignée n'est que des identifiants opaques et du JSON (`session_decisions`,
`.agent/database.md`), donc le Core la relit sans rien interpréter — traduire `117` en « Mulligan »
ici remettrait la règle du jeu dans `src/Api/`. Elle demande **un compte et aucun siège**, comme
`/state` et le `GET` du retour arrière. Ce n'est pas un secret qu'on protège — une décision porte
des identifiants de cartes **déjà jouées**, jamais un ordre de deck ni une main en cours : c'est le
tiroir d'un écran de jeu, et il suit la porte de l'écran qui le montre.

`GET /api/decks/{id}/chains` sert la section « Chaînes » de l'écran d'analyse. Comme la création
de partie et l'analyse de deck, **il ne nomme aucun jeu** : il résout un deck, en déduit le jeu, et
demande à `DeckChainsService` le plugin qui sait répondre (`DeckChainsInterface`, taggé
`app.deck_chains`). **Un jeu sans cette capacité répond `404 UNSUPPORTED_GAME`**, jamais une liste
vide — « ce jeu ne dérive pas de chaînes » et « ce deck n'en a aucune » sont deux réponses opposées.
La charge utile de Riftbound — ses extrémités, `counted`, `selfPaired`, `link` et `powerBudget` —
est dans [`src/Plugin/Riftbound/.agent/routing.md`](../src/Plugin/Riftbound/.agent/routing.md).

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
