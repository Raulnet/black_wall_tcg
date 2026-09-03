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

**C'est un REVIREMENT, daté et assumé (décision Raulnet, 2026-08-16 soir, à la reprise du
plateau).** Cette section disait « lire une partie est public : une partie jouée est un
résultat de mesure, et ce projet publie ses mesures », et la liste comme la vue de partie
étaient ouvertes aux visiteurs anonymes. Elles ne le sont plus.

Ce qui a changé n'est pas la doctrine de publication mais **ce que ces écrans sont devenus** :
`/sessions/{id}` n'est pas la publication d'une manche, c'est l'écran où on la **joue** — la
main, le glisser-déposer, le retour arrière. Un anonyme y recevait un plateau dont chaque
geste allait se faire refuser par l'API, et une projection de spectateur. Publier une mesure
reste un objectif du projet ; ce n'est simplement pas le travail d'un écran de jeu, et le lui
faire faire donnait une porte ouverte sans lecteur. `/sessions` a suivi la même porte : la
laisser ouverte pendant que la vue se ferme n'aurait donné qu'un catalogue de liens vers
`/login`.

**Ce que le revirement ne touche pas**, et c'est ce qui le garde petit :

- **le masquage par siège est inchangé.** Un compte connecté qui ne tient aucun siège voit
  exactement ce qu'un spectateur voyait — le siège seul donne une main (108.7, 128). Se
  connecter ouvre la porte, ça ne donne rien derrière ;
- **`state` reste servi brut à côté de `projection`** (décision task-09) ;
- **`/sessions` liste toujours TOUT**, y compris les parties des autres comptes et celles de
  `{jeu}:game:init` qui n'ont pas de joueur. Le filtre `?user=` reste un **critère**, jamais
  une garde — les cacher ferait de la liste une vue partielle sans le dire ;
- **les règles de siège des écritures** (« l'appelant doit tenir un siège, sauf partie sans
  siège humain ») ne bougent pas. La frontière entre lire et écrire a simplement changé de
  place : elle n'est plus dans l'authentification, elle est dans le **siège** ;
- **`/rules`, `/decks`, `/cards` et `/api/rules/…` restent publics.** Ce sont des
  publications, et rien de ce qui précède ne les concerne.

La **création** demandait déjà un compte, et sa raison n'a jamais été la protection d'une
écriture : un siège humain *est* un compte (`game_session_seats.user_id`), donc une partie
créée par un anonyme aurait un joueur que rien ne nomme. Elle a maintenant de la compagnie, et
le refus garde ses **deux formes** — c'est la seule chose à retenir en ajoutant une route ici :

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
voir. Deux champs y comptent, et `docs/getdesign.md` §12.12 dit pourquoi :

- **`awaiting`** — le seul champ que l'interface consulte pour savoir quoi afficher. Vocabulaire
  fermé (`AwaitingKind`, neuf valeurs, **les neuf** avec un producteur depuis le 2026-08-26 —
  task-40, tranche 2b), chaque attente citant sa règle.
  Un `kind` inconnu du front est une erreur bruyante, jamais un repli sur « lecture seule ». Son
  `detail` porte ce que l'attente doit dire — le reste-à-payer de la 444 (`{energy, power}`), et
  depuis la tranche 7a la question de la 355.8 (`{stepIndex, source, candidates}`) — et jamais une
  façon d'y répondre : voir plus bas pourquoi énumérer des objets à **désigner** n'en est pas une ;
- **`unplayable`** par carte de la main — `null` quand le moteur l'offre, sinon `{layer, reason,
  rule, detail}` : voir la section qui suit, qui n'est plus une contrepartie mais **l'autre
  moitié** de la réponse.

**Il y avait un troisième champ, `legalActions`, et il a été RETIRÉ le 2026-08-20** (⚖️ Raulnet,
sous-tranche 5.5 de la task-19). La clef est **absente** de la réponse — ni `null`, ni `[]` : un `[]`
se lirait « rien n'est ouvert », ce qui est une réponse, et une réponse fausse la plupart du temps.
Un test l'affirme par son absence sur les deux sièges d'une même réponse.

**Le contrat qu'il portait n'a pas bougé d'un pouce**, seul son trajet a disparu :

- **le front n'a jamais dérivé aucune légalité, et il en dérive toujours zéro.** Il **compose**
  l'identifiant canonique du geste qu'il envoie — `declared:0,2` (117.1), `pass` (305),
  `add:exhaust:`/`add:recycle:` et leurs annulations (164.2), `play:{instance}[:{location}]`
  (353, 355.2.a), `unplay:{instance}` (444.2.a), `chain:pass_priority` (338.1.b) — à partir de ce
  qu'il dessine déjà. Il ne réimplémente aucune règle pour ça : une instance et une case ne sont
  pas une légalité ;
- **`POST /action` vérifie l'appartenance à l'offre**, exactement comme avant. Rien ne devient
  « accepté parce que bien formé », et le refus reste un `422` au code fermé (`action_not_offered`) ;
- **l'offre existe toujours côté moteur**, avec trois lecteurs : `unplayable` (qui a besoin de
  savoir ce qui EST offert pour poser son `null`), la validation ci-dessus, et les `alternatives`
  du journal — « parmi quoi ce siège a choisi » reste une question qu'une partie doit savoir
  répondre après coup.

**Le coût est nommé et accepté** : l'attente `target` (355.8) est la seule dont les identifiants ne
vivaient QUE dans ce champ — le rang d'une instruction n'est pas composable sans connaître
l'instruction pendante. Entre ce retrait et la tranche 7, un humain qui joue un sort à cible tombe
donc dans une attente à laquelle rien ne sait plus répondre ; le rollback la défait, les sièges CPU
sont indemnes, et la tranche 7 servira les candidates par **`awaiting.detail`**, la forme que le
`{energy, power}` du paiement a installée — jamais un retour de la liste globale.

**ET SON `detail` SERT UN TOTAL ET NON UN IMPRIMÉ DEPUIS LE 2026-08-27** (task-42, tranche 1) :
`energy` et `power` portent le Total Cost de la **356**, c'est-à-dire l'imprimé **plus** les coûts
additionnels que le joueur a déclarés à l'étape 2 (356.2.b.1). **Aucune clef ne bouge**, et c'est le
point : la sous-tranche 5.1.3 promettait que « *la 357.2 posera un `discard` ou un `kill` de coût
additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi* », et un coût additionnel
en **ressources** ne pose même pas de clef — il change le **nombre**.

Un client qui lirait le coût imprimé de la carte taperait donc une rune de moins et resterait devant
un item Pending indéfiniment. Il n'a rien à lire : le reste-à-payer est servi, et il l'était déjà.

**ET L'ATTENTE `pay` A GAGNÉ UNE TROISIÈME SOURCE ET DEUX RÉPONSES LE 2026-08-31 — le coût
OPTIONNEL d'une capacité déclenchée** (383.3.a ; task-52, tranche 1). **Aucune clef ne bouge**, et
c'est le ⚖️ n°1 : le vocabulaire d'`AwaitingKind` est fermé (§12.12) et rien de ce que la 383.3.a
demande ne le tord — le siège attendu est le contrôleur d'un item Pending (337.1), la question
porte un reste-à-payer, et les `add:` de la 444.2.c y répondent déjà.

Ce que la tranche ajoute est **deux actions dans la même offre**, à côté des `add:` :

| Action | Règle | Quand elle est offerte |
|---|---|---|
| `basecost:pay:{instance}` | 383.3.a | **seulement si le pool couvre** — une offre doit être vraie |
| `basecost:decline:{instance}` | 383.3.a.2 | **toujours** — la règle laisse renoncer quel que soit le pool |

Quatre choses, et un test tient chacune :

- **l'attente se pose MÊME quand le pool couvre**, à l'inverse de la 444 (⚖️ n°3) : payer sans
  demander déciderait *oui* à la place du contrôleur, or la 383.3.a lui donne le choix. C'est la
  seule attente de ce contrat dont un « il n'y a rien à demander » serait faux ;
- **`decline` n'est PAS un `unplay:`**, et les deux ne se confondent que de loin : la 444.2.a défait
  un **acte de jeu** (358.5), or personne n'a joué cette capacité — la 383.3.a.2 la déclare « *to
  have not triggered* ». Deux règles, deux verbes, et le client **imprime** celui qu'on lui sert ;
- **aucune des deux ne porte d'`instanceId`**, alors que leur identifiant en contient un — la seule
  entrée d'offre de ce dossier dans ce cas, et c'est une décision. La clef `instanceId` dit « *ce
  geste se fait SUR cette carte* », ce dont `gestures` tire le menu contextuel ; ici la carte est la
  **source** d'une capacité (400) et ce qu'on décide porte sur la **capacité**, qui quitte la Chain
  sans que la carte bouge (377.3.a.1). « Décliner » dans le menu d'une unité en train de se battre
  serait exactement l'entrée qu'un menu ne doit pas faire croire
  (`RiftboundTurnActions` `#pas-un-geste-de-carte`) ;
- **le navigateur compose depuis `chain.items[]`**, là où la surimpression de §12.13 dessine déjà
  l'item Pending et où `unplay:` est composé depuis la sous-tranche 5.3. **Cette ligne de front
  n'est pas écrite**, et l'écart est daté ici plutôt que promis : c'est celui que la 5.5 avait
  laissé à `target` avant la 7a, et il ne concerne aucun siège CPU.

**ET L'ATTENTE `pay` A GAGNÉ UNE QUATRIÈME CLEF LE 2026-08-29 — `anyPower`** (task-42, tranche 2 ;
809.1.c.1). Elle porte le surcoût de `[Deflect]` : un Power que la règle laisse payer dans
**n'importe quel** domaine. Quatre choses, et un test tient chacune :

- **elle est ABSENTE quand rien ne taxe**, jamais `0` — la stance de `paidWith` mot pour mot : un
  zéro se lirait « on a regardé et il n'y a rien d'autre à payer », ce qui est une réponse, et la
  question ne se pose que si une cible à `[Deflect]` a été désignée (355.8) ;
- **elle n'entre PAS dans `power`**, et ce n'est pas un choix de forme : les clefs de `power` sont
  le vocabulaire fermé des **domaines** (`ZoneId` et `CardCost` `#domaine`), et « n'importe lequel »
  n'en est pas un. Y écrire `any` ferait passer un non-domaine pour un domaine — un écran qui
  dessine une icône par couleur n'en aurait aucune, et un lecteur qui somme les valeurs compterait
  juste par accident ;
- **elle ne dit pas COMMENT payer**, comme les trois autres : c'est un nombre, et la façon de le
  couvrir reste les `add:*` que l'offre porte déjà. Aucun rang n'est composé pour le joueur, ce que
  la 5.1.3 a retiré et qui ne revient pas ;
- **aucune ligne de JS ne bouge avec elle.** Le navigateur imprime ce reste-à-payer, il ne le
  compose pas — donc une clef de plus est une clef de plus à afficher, et rien à décider.

**ET L'ATTENTE `pay` A GAGNÉ UNE TROISIÈME CLEF LE 2026-08-25 — `paidWith`** (task-29, tranche 2),
et c'est celle que la sous-tranche 5.1.3 annonçait mot pour mot : « *la 357.2 posera un `discard` ou
un `kill` de coût additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi* ». C'est
ce qui arrive — `energy` et `power` n'ont pas bougé d'un caractère.

Elle porte les coûts **non standard** qu'une capacité activée paie avec sa propre source (357.2) —
`exhaust` (414), `kill` (428.1.a.1), `spend_buff` (702.2.b) — en **identifiants du moteur** et jamais
en phrases, comme tout ce payload. Trois choses, et un test tient chacune :

- **la clef est ABSENTE quand il n'y en a aucun**, et jamais `[]` : un tableau vide se lirait « on a
  regardé et il n'y a rien d'autre à payer », ce qui est une réponse ; la question ne se pose pas
  pour une carte, dont le coût n'a que des ressources. C'est la stance du `detail` de la 422.1.a,
  appliquée à une clef plutôt qu'à un siège ;
- **ce n'est PAS un coût additionnel de la 356.2**, contrairement à ce que la 5.1.3 supposait : c'est
  le coût de **base** d'une capacité (403.1.a), écrit avant le « : ». Le champ n'en change pas de
  forme, et la nuance est notée parce qu'elle décidera du jour où la 356.2 aura son producteur ;
- **elle ne dit pas COMMENT payer**, comme les deux autres : `exhaust` nomme ce qui sera fait à la
  source, pas un geste que le joueur choisirait — la 357.2 les fait payer « *in any order* » et les
  trois formes que ce moteur connaît visent toutes la source, donc il n'y a rien à trancher.

**PAYÉ le 2026-08-22 (tranche 7a de la task-19, ⚖️ n°1 tranché par Raulnet la veille).** L'attente
`target` sert `detail` = `{stepIndex, source: {instanceId, cardId, name}, candidates: [{instanceId,
cardId, name, location}, …]}` — la carte qui demande, le rang de son instruction, et les objets
qu'on peut désigner. Quatre choses à ne pas défaire, et un test tient chacune :

- **aucune candidate ne porte d'`id`.** Le navigateur compose `target:{stepIndex}:{instance}` comme
  il compose `play:` et `move:`, et servir l'identifiant tout fait ramènerait la liste globale sous
  un autre nom, pour un seul genre d'attente ;
- **c'est une PROJECTION de l'offre, jamais une seconde énumération** : les candidates servies sont
  exactement celles contre lesquelles `POST /action` vérifie ;
- **rien ne fuit, et sans garde à écrire** : les cibles de la 355.9 sont des objets du Board (zone
  publique, 107.1.d) et l'item qui les demande attend sur la Chain, où le carton est posé face
  visible (328) ;
- **la doctrine du `detail` tient** — « ce que l'attente doit dire, jamais une façon d'y répondre » —
  parce qu'une cible **est** un objet que le joueur désigne (355.8) : l'énumérer ne décide rien à sa
  place, là où un rang de paiement était une combinaison de runes composée POUR lui.

**ET CETTE ATTENTE A UNE SECONDE SOURCE DEPUIS LE 2026-08-27, sans qu'un seul champ change**
(task-40, tranche 3) : la cible d'une capacité **déclenchée** (355.5.b). La forme servie est la
**même** — `{stepIndex, source, candidates}`, sans clef `id`, servie aux deux sièges — parce que
c'est la même question, posée par la même règle (355.8), à laquelle on répond par le même
identifiant composé. C'est exactement ce que la seconde source de `choice` avait donné à la
task-39, sur l'autre attente ; le navigateur n'a **rien à distinguer**, et c'est ce qui a permis à
cette tranche de ne pas écrire une ligne de JS.

Ce qui diffère est invisible du client et le reste : l'item est **Pending** au lieu de `finalized`,
personne ne l'a joué (`awaitsController` reste `false`), et sa source ne bouge pas (377.3.a.1) —
donc `chain.items[].source` la nomme, comme il nomme déjà toute capacité.

**Le `stepIndex` y vaut le rang de l'instruction qui cible**, et non 0 par convention : une capacité
peut en porter plusieurs, et c'est le même rang que `target:{stepIndex}:{instance}` recompose.

**Le vocabulaire d'`unplayable` ne gagne AUCUN motif avec elle**, à la différence de la seconde
source de `choice` : l'attente s'ouvre sur un item que le moteur vient de poser, donc aucune carte
de main n'est offerte pendant ce temps et il n'y a rien à griser.

**ET DEPUIS LE 2026-08-24, UNE TROISIÈME ATTENTE PORTE UN `detail` — la première qui se TAISE devant
un siège** (tranche 7b de la task-19, ⚖️ n°1 tranché par Raulnet le 2026-08-22). L'attente `choice`
(422.1.a — le contrôleur d'une résolution désigne une carte de sa main à défausser) sert
`detail` = `{stepIndex, remaining, source: {instanceId, cardId, name}, candidates: [{instanceId,
cardId, name}, …]}`. Quatre choses, et un test tient chacune :

- **la clef `detail` est ABSENTE pour le siège qui n'est pas attendu** — ni `null`, ni un objet
  vide. Les candidates sont la **main** du choisissant (108.7, 128) là où celles d'une cible sont
  des objets du Board, et la 422.1.a le dit mot pour mot : « *may use **Private Information** to do
  so* ». C'est le précédent exact de `seats[i].champion.unplayable` — trois formes, trois sens ;
- **ce que l'adversaire garde est l'attente elle-même** (`kind`, `seat`, `rule`), et c'est ce qu'il
  a le droit de savoir : « il doit défausser » est public, l'item résolvant sur la Chain où le
  carton est posé face visible (328) ;
- **`remaining` est la quatrième clef que la 355.8 n'a pas**, et la 422.5 l'impose — « *Discard X* »
  pose X questions successives, donc un écran qui ne le dirait pas ferait croire à la dernière à
  chaque fois. À l'inverse, une candidate **ne porte pas de `location`** : elles sont toutes dans la
  même zone, et une clef qui répéterait « hand » sur chaque ligne serait une seconde vérité ;
- **aucune candidate ne porte d'`id`**, comme pour une cible : le navigateur compose
  `choice:{stepIndex}:{instanceId}`, et `POST /action` vérifie l'appartenance à l'offre.

**ET CETTE ATTENTE A UNE SECONDE SOURCE DEPUIS LE 2026-08-26, sans qu'un seul champ change**
(task-39) : le **coût de base** d'une capacité déclenchée (383.3.b, 383.3.b.1). La forme servie est
la **même** — `{stepIndex, remaining, source, candidates}`, masquée de la même façon — parce que
c'est la même question, posée au même siège, par la même règle 422.1.a. Ce qui diffère est
invisible du client et le reste : l'item est **Pending** au lieu de `finalized`, et sa résolution
n'a pas commencé. Le navigateur n'a donc **rien à distinguer**, et c'est ce qui a permis à cette
tranche de ne pas écrire une ligne de JS.

**Le `stepIndex` y vaut 0**, le rang du nœud de coût : la 383.3.b ne parle que du coût « *at the
beginning of the effect* », et le corpus n'en écrit qu'un par capacité.

**Le vocabulaire d'`unplayable` gagne un motif avec elle** : `awaiting_choice` (422.1.a), distinct
d'`awaiting_target` alors que les deux disent « une question est ouverte ». Le client **imprime
l'identifiant** — c'est la doctrine de cette section —, donc un joueur qui le cherche doit tomber
sur la règle qui le concerne.

**ET UNE TROISIÈME SOURCE — LES MODES DE LA 355.3**, la seule dont le `detail` change de **forme**
sous un même `kind` : `{stepIndex, source: {instanceId, cardId, name}, modes: [{rank, steps:
[effectId…]}, …]}` — `remaining` et `candidates` sont **absentes**, on ne désigne pas un objet, on
tranche une branche. Quatre choses, et un test tient chacune :

- **il est servi aux DEUX sièges** : les modes sont imprimés sur une carte que la 328 pose face
  visible, donc il n'y a rien à masquer — l'inverse du `detail` de la 422.1.a ;
- **l'identifiant est `mode:{stepIndex}:{rank}`**, pas `choice:` — ce dernier porte déjà une
  **instance**, et un rang de mode n'en est pas une. C'est le modèle d'`order:{rangs}` : un préfixe
  nomme la question, jamais le genre ;
- **aucune entrée ne porte d'`id`**, et `rank` est servi explicitement plutôt que déduit de la
  position : le navigateur compose, `POST /action` vérifie l'appartenance à l'offre. `steps` porte
  les identifiants d'instruction de la branche, jamais une phrase ;
- **le vocabulaire d'`unplayable` ne gagne aucun motif** : aucune carte de main n'est offerte
  pendant qu'un mode est ouvert.

**Le navigateur n'a pas de porte pour elle** — `discard.js` lit le `detail` de `choice` pour une
main. L'écart est celui que `target` a eu avant la 7a et `basecost:` depuis la task-52 ; il ne
concerne aucun siège CPU, dont la politique `first_mode` répond par la même offre.
Détail : `docs/tasks/task-58-les-choix-de-letape-2.md`.

**ET UNE QUATRIÈME ATTENTE PORTE UN `detail` DEPUIS LE 2026-08-26 — `order_triggers`** (382, dont
la 383.3.d est la sous-règle ; task-40, tranche 2b). C'est la **dernière** des neuf valeurs
d'`AwaitingKind` à avoir gagné un producteur, donc les neuf portent désormais leur question ou
n'en ont pas.

Elle sert `detail` = `{triggers: [{rank, event, abilityIndex, section, source: {instanceId, cardId,
name, location}}, …]}` — les capacités d'un **même siège** qui viennent de partir et qu'il doit
ordonner avant qu'elles n'atteignent la Chain. Six choses, et un test tient chacune :

- **l'identifiant est `order:{rangs}`** — `order:1,0` —, et c'est la grammaire de `declared:0,2`
  (117.1) et non celle de `target:` ou de `choice:`. La différence est de nature : la réponse est
  une **permutation** et pas une désignation, donc il n'y a rien à pointer et tout à réordonner ;
- **des RANGS et non des `instanceId`**, ce qui est une règle plutôt qu'une commodité : la 808.2.a
  décrit **deux Deathknell d'un même permanent** (« *The controller will choose the order to add
  these Triggers to the chain* »), donc un identifiant d'instance ne distinguerait pas les deux
  entrées. `rank` est servi **explicitement** sur chaque entrée plutôt que déduit de la position :
  le navigateur compose une liste dans son propre ordre, et compter dans un tableau réordonné est
  exactement l'erreur qu'un champ évite ;
- **aucune entrée ne porte d'`id`**, comme pour une cible et pour une candidate de défausse : le
  navigateur compose, `POST /action` vérifie l'appartenance à l'offre, et servir l'identifiant tout
  fait ramènerait `legalActions` sous un autre nom ;
- **`source` est la forme de la 7a, pas une cinquième** : les quatre clefs de
  `awaiting.detail.candidates` et de `chain.items[].source`, servies par le **même**
  `RiftboundCardLocator`. Une capacité déclenchée n'est pas une carte — c'est la carte qui la
  **porte** qu'un écran doit nommer (400) ;
- **il est servi aux DEUX sièges**, comme `chain` et à l'inverse du `detail` de la 422.1.a : ce qui
  a déclenché est **public**, la Chain posant ses cartons face visible (328). Il n'y a pas de
  branche par siège à oublier parce qu'il n'y a rien à masquer ;
- **`abilityIndex` voyage avec `section`**, et jamais seul : l'artefact porte deux listes de
  capacités depuis le schéma CardAst 2.151, donc un rang seul a cessé d'être une **adresse** — c'est
  la leçon que `ChainItem::$sourceAbilitySection` (schéma 1.22) a déjà payée, à l'autre bout de la
  même chaîne.

**UN LOT D'UNE SEULE CAPACITÉ NE POSE AUCUNE QUESTION**, donc l'attente n'existe pas : la 383.3.d
fait choisir un **ordre**, et un ordre d'un élément n'en est pas un — même arbitrage que la 444
quand le pool couvre et que la 355.10.d.2 sur une cible unique. Deux sièges sont servis l'un après
l'autre, dans l'ordre de la 383.3.d.1 (celui du tour), et jamais ensemble.

**Le vocabulaire d'`unplayable` ne gagne AUCUN motif avec elle**, à la différence de la seconde
source de `choice` : l'attente s'ouvre entre le détecteur et la Chain, donc aucune carte de main
n'est offerte pendant ce temps et il n'y a rien à griser. Le refus qui la garde est
`action_not_offered` (383.3.d, `RiftboundOrderTriggersActions`), le code fermé que toute réponse
hors offre reçoit déjà.

**ET DEUX CHAMPS DE PLUS DEPUIS LA TRANCHE 8 (2026-08-24), tous deux servis pour un LECTEUR qui
existe enfin.** Aucun des deux n'ajoute une attente ni un geste ; ce sont des faits que le front ne
pouvait pas composer.

**`seats[i].plan = {slug, version}`** (⚖️ n°1) — le plan que ce siège suit **aujourd'hui**, c'est-à-
dire ce que le dépôt dérive maintenant pour son deck. La clef est **ABSENTE** pour un siège humain
(il décide lui-même), pour un `behaviour` nommé (`keep`, `unplayable_first_turn` : on lui a donné un
ordre) et pour un deck sans playbook (10 listes du corpus sur 36). Un `plan: null` se lirait « ce
siège suit un plan qui n'a pas de nom », ce qui est faux dans les trois cas — même précédent que
`champion.unplayable`.

**Son unique lecteur est le tiroir de journal**, et c'est le premier que `detail.plan` ait jamais eu
(`.agent/plan-de-deck.md`, temps 3 du cycle du plan). Il rapproche la version qu'une décision a
**consignée** de celle que le dépôt **dérive**, et signale l'écart. Deux points à ne pas défaire :
il compare **l'égalité de deux chaînes servies** — aucun `.playbook.json` n'est lu par cette route,
aucune empreinte n'est recalculée —, et « le siège ne suit plus aucun plan » compte comme une
**dérive** et non comme une absence de question : c'est arrivé à quatre decks du corpus quand le
bornage du ⚖️ n°1 de la task-14 leur a retiré leur chaîne.

**`chain.items[].suspended`** (⚖️ n°2) — `null`, ou `{remaining}` pour l'item dont la résolution
s'est **arrêtée pour demander** (419.3, 422.1.a). Quatre choses, et un test tient chacune :

- **ce n'est pas un troisième statut.** La 329 n'en connaît que deux, et l'item concerné reste
  `finalized` : c'est un fait de la **vue**, dérivé de `Boardgame::suspendedResolution()`. Une
  surimpression qui n'afficherait que le statut dirait « finalisé » d'un item qui attend quelqu'un ;
- **la clef est TOUJOURS présente**, `null` compris — ici « il n'attend rien » et « la question ne se
  pose pas » sont la même chose, à l'inverse du `detail` de la 422.1.a, qui se **tait** par siège ;
- **il est servi aux DEUX sièges**, et c'est le ⚖️ n°1 de la 7b lu dans l'autre sens : « il doit
  défausser » est public (l'item résout sur la Chain, où le carton est posé face visible, 328),
  *ce qu'il tient* ne l'est pas. `remaining` l'est au même titre — le « *Discard X* » de la 422.5
  est imprimé sur la carte que tout le monde voit ;
- **il ne porte PAS le `stepIndex`.** C'est un numéro de pas interne, il ne répond à aucune question
  d'affichage, et il vit déjà dans `awaiting.detail`, servi au seul siège qui doit répondre.

**ET UNE TROISIÈME CLEF DEPUIS LE 2026-08-25 — `chain.items[].source`** (décision Raulnet), servie
elle aussi pour un lecteur qui existait déjà et qui n'avait rien à lire. La surimpression de §12.13
donne un `.rb-chain__name` à chaque item ; un item de sorte `ability` porte `card: null` — aucune
carte ne quitte sa zone pour lui (400) — donc l'écran y écrivait la **sorte**, « Capacité », là où le
design écrit un nom. C'était la quatrième remontée de la tranche 8, et il lui manquait un champ.

`source` est ce champ : **`null` quand l'item EST une carte**, et `{instanceId, cardId, name,
location}` pour une capacité — la carte qui la porte, décrite par le serveur. Cinq choses, et un
test tient chacune :

- **c'est la forme de la 7a, pas une troisième.** Les quatre clefs sont exactement celles de
  `awaiting.detail.candidates` sous `kind: target` (`RiftboundTargetActions::candidatesOf()`), et un
  test compare les deux jeux de clefs plutôt que de le promettre en prose. **Aucun `id`**, pour la
  raison qui l'a fait tomber là-bas : le navigateur ne compose aucun geste depuis une source — il
  n'y a rien à envoyer ;
- **`location` dit où elle est**, ce que `card` n'a pas besoin de dire : un item-carte est sur la
  Chain par définition (354), une source est *quelque part*. La grammaire est `{zone}:{index}` avec
  le vocabulaire fermé de `ZoneId` — `base:0`, `legend_zone:1`, `trash:0`, `battlefield:1` (une unité
  **à** un lieu, 141.1.a.1), `battlefield_zone:1` (le carton du lieu lui-même, 107.2), et `chain`
  **sans index** puisque la 330.1 n'en fait exister qu'une ;
- **la clef est TOUJOURS présente**, `null` compris — comme `suspended`, et pour la même raison :
  ici « il n'a pas de source » et « la question ne se pose pas » sont la même chose. Deux champs
  décrivant la même carte seraient deux vérités à tenir d'accord, d'où le `null` sur un item-carte
  que `card` décrit déjà ;
- **rien ne fuit, et sans garde à écrire** : la recherche ne visite que des zones dont
  `ZoneId::isPubliclyVisible()` répond `true` — la main (108.7), les deux decks et une Facedown Zone
  sont hors d'atteinte par **construction**. Le Trash en fait partie (108.2.d) et il le fallait : un
  Deathknell part d'une carte déjà morte (808.1.d.3), donc s'arrêter au Board rendrait `null` sur le
  seul du corpus ;
- **une source introuvable est un AVEU** — `{instanceId, cardId: null, name: null, location: null}` —
  et jamais une clef manquante : trois `null` disent « je ne sais pas où elle est » là où une absence
  se lirait « pas ta question ». Il est servi aux **deux** sièges, comme `suspended`.

**ET UN CHAMP DE ZONE DEPUIS LE 2026-08-25 — `projection.battlefields`** (task-23, tranche 0,
⚖️ n°3 tranché par Raulnet). C'est la dette que `.agent/moteur.md` nommait depuis le 2026-08-16 :
la projection ne décrivait **pas les battlefields du tout**, donc le plateau lisait le snapshot
**brut** pour dessiner les unités présentes, faute d'autre source. Elle est payée, et c'était la
**dernière** lecture de `state` du navigateur.

Sa charge utile est une liste ordonnée de `{index, card, controller, contestedBy, units}`, et la
garnison est une liste de cartes **décrites** portant chacune `controller`, `exhausted`, `damage`,
`might` et — depuis la tranche 3 — `buffed`. Six choses, et un test tient chacune :

- **la carte du lieu et ses unités sont décrites par le MÊME décrivant** que `chain.items[].card` —
  nom, illustration, coût viennent du corpus, que le navigateur n'a pas. Un `index` est **servi** et
  non compté par l'écran : c'est le rang que `PlayLocation` écrit (`battlefield:2`) ;
- **`might` est la Might COURANTE** (142.4.b, 473-480), servie par le `LayersResolver` et **jamais
  recalculée par l'écran**. Elle vaut l'imprimée tant que la couche 0 est la seule écrite, et c'est
  exactement ce que la tranche 0 veut prouver ; le jour où un `[Assault 2]` s'applique, l'écran
  affiche la valeur **que le Cleanup compare aux dégâts** et pas une valeur relue du corpus ;
- **`damage` et `might` valent `null` sur la carte du LIEU** — la 142.4.b ne parle que des Units et
  la 143.1 ne marque de dégâts que sur elles. `damage: 0` sur un lieu affirmerait qu'il peut être
  blessé ; sur une unité, en revanche, `0` est un **fait** et jamais une absence de réponse ;
- **`contestedBy` est l'index du siège et pas un booléen** : la 464.2.c.1 en fait l'**Attacker**
  d'un Combat, donc c'est le nom qui compte. `controller` vaut `null` quand personne ne contrôle,
  ce que la 190.2.b appelle un état légal ;
- **il est servi IDENTIQUE aux deux sièges**, comme `chain` : 107.1.d met les Battlefields sur le
  Board, zone publique, et la 141.1.a.1 y met les unités des deux joueurs au même endroit. Il n'y a
  pas de branche par siège à oublier parce qu'il n'y a rien à masquer — l'exact contraire du
  `detail` de la 422.1.a, qui se tait devant un siège parce que ses candidates sont une main ;
- **`buffed` est servi À CÔTÉ de `might` et ne la répète pas** (426, 703, 704, task-23 tranche 3).
  Un compteur vaut déjà +1 dans la `might` — le résolveur l'y applique — donc le champ ne sert pas à
  recomposer un total : il dit qu'un **objet** est posé sur cette unité (704), ce qu'aucun nombre ne
  dit. Deux unités à Might 4 dont l'une est buffée ne sont pas dans le même état, et c'est cet état
  que la 702.2.b (dépenser), la 705 (quitter le jeu) et tout déclenchement sur `unit_buffed`
  manipulent. Un **booléen**, parce que la 702.3 borne le compte à un ; public comme le reste du
  champ, un compteur étant posé sur le Board (107.1.d) ;
- **`empowered` est servi à côté de `buffed` et ne dit PAS la même chose** (441.1.a, 441.2,
  task-41). Un compteur est un objet posé sur l'unité **et** un +1 dans la `might` ; le statut
  Empowered n'est ni l'un ni l'autre — il ne pèse sur **aucun** nombre de ce payload, et c'est
  exactement pour ça qu'il doit être servi : rien d'autre ne le dirait. Ce qu'il change est ce
  qu'une carte **fait** (828.1.b.1, « *While I have the Empowered status, this card gains …* »),
  donc deux unités identiques sur toutes les colonnes ne jouent pas pareil.

  Un **booléen**, et ici la règle écrit le type elle-même (441.1.a, « *binary state* ») là où celui
  du Buff se déduisait d'une borne. **La clef est TOUJOURS présente**, `false` compris : la 441.1.a
  ne connaît que deux états, donc « il ne l'est pas » et « la question ne se pose pas » sont la même
  chose. Public comme le reste du champ — la 441.2 borne l'état aux objets « *on the board* »
  (107.1.d).

  **Il est servi à la BASE aussi** (`seats[i].permanents`), et la 827.1.a dit pourquoi : `[Empower]`
  est « *normally present on permanents and legends* », c'est-à-dire là où ils sont posés. Le servir
  au seul Battlefield ferait un écran muet sur le cas le plus fréquent — le défaut exact que la
  Might de la Base a coûté une fois (`.agent/mesures.md#might-a-la-base`).

  **⚠️ Et `buffed`, LUI, n'est toujours pas servi à la Base** — un défaut antérieur, trouvé en
  écrivant la ligne ci-dessus, nommé dans `RiftboundBaseView` `#le-buff-manque-ici` et **non
  corrigé** : il est inatteignable (aucune carte du corpus ne compile un `buff`), et le corriger
  déplacerait un payload pour une raison sans rapport.

**ET UNE CLEF DE PLUS DEPUIS LE 2026-08-25 — `units[].attachments`** (task-30, tranche 1). C'est
la liste des cartes **attachées** à cette unité (718, 719), décrites, servie aux deux sièges comme
le reste du champ. La **même clef** est servie sur chaque carte de `seats[i].base` — une unité peut
entrer à sa Base (355.2.a.1) et y être équipée, donc la question s'y pose à l'identique.

Six choses, et un test tient chacune :

- **un attaché n'est PAS une ligne de la garnison.** La 719.3 le met « *at the same location* » que
  son porteur, donc il est réellement dans la zone du Battlefield — et la 434.1.b le décrit posé
  **sous** lui (« *nothing else from the card or cards Attached* » n'est visible). La projection le
  **retire** donc de `units` et le niche ici : trois cartes dans la zone, deux unités servies. Sans
  ce démêlage l'écran dessinerait un gear en garnison, avec un `might` et un `damage` à `null`
  qu'aucun composant ne sait rendre ;
- **la clef est TOUJOURS présente**, `[]` compris — ici « rien n'est attaché » et « la question ne
  se pose pas » sont la même chose, comme pour `chain.items[].suspended` ;
- **il porte `mightBonus` et pas seulement une `might`** (137). Un Equipment est un Gear (150.4),
  donc sa `might` à lui vaut `null` ; ce qu'il **donne** est un nombre déjà compté dans la `might`
  du porteur, servi pour dire d'où vient l'écart et jamais pour être additionné par l'écran. C'est
  le précédent de `buffed`, mot pour mot — « le compteur vaut déjà +1 dans la `might`, donc le champ
  dit qu'un objet est posé » ;
- **`controller` et `exhausted` sont les SIENS.** La 718.5.e autorise un attaché dont le contrôleur
  diffère de celui du porteur, la 718.5.f garantit qu'un changement de contrôle de l'un ne touche
  pas l'autre, et la 719.4 fait des deux états d'épuisement deux états distincts. Les déduire du
  porteur serait faux dans le seul cas où la question se pose ;
- **rien ne fuit, et sans garde à écrire** : 107.1.d met les Battlefields sur le Board et la 434.1.b
  pose l'attache face visible, donc il n'y a pas de branche par siège à oublier ;
- **une carte du corpus en produit depuis la tranche 2** : `[Equip]` (818) attache pour de bon, et
  `GameSessionEquipTest` déroule le cycle entier sur le chemin HTTP — offrir, désigner (818.1.b.1),
  payer, résoudre, et lire l'attache dans la projection avec la Might qui monte.

**ET LA MIGHT SERVIE À LA BASE A ÉTÉ CORRIGÉE AVEC** (task-30, tranche 2) : `seats[i].permanents`
portait la Might **imprimée**, lue du corpus, là où `battlefields[].units[]` sert la **courante**
depuis la task-23. Le défaut datait de cette task-là — un `+2 [M] this turn` ou un compteur de Buff
sur une unité de Base donnaient déjà un écran faux — et l'attache l'a rendu fréquent, une unité
s'équipant le plus souvent chez elle. Les deux Locations du Board servent donc désormais la même
réponse, celle que le Cleanup compare aux dégâts (142.4.b) ; `null` reste `null` pour ce qui n'est
pas une Unit.

**ET UNE CLEF SUR CHAQUE CARTE DÉCRITE DEPUIS LE 2026-08-25 — `gestures`** (task-32, ⚖️ n°2 tranché
par Raulnet, option A). C'est **ce que le siège qui regarde peut faire de CETTE carte** : une liste
d'entrées portant `kind`, `rule`, de quoi composer l'identifiant (`destination`, `abilityIndex`,
`stepIndex`) et un verdict `unavailable: null | {layer, reason, rule, detail}`.

Elle existe parce qu'un **menu** doit énumérer là où un glissé n'a rien à énumérer : lister
« Activer », « Jouer à la Base », « Déplacer vers Battlefield 2 » sans savoir lesquels le serveur
offre ferait lire un `422` à chaque entrée qu'on n'a pas su griser. Sept choses, et un test tient
chacune :

- **c'est une PROJECTION de la même offre**, celle que `POST /action` vérifie et que le journal
  consigne en `alternatives` — calculée une fois par requête, jamais une seconde énumération. Le
  test la compare à l'émetteur réel plutôt que de le promettre en prose ;
- **aucune entrée ne porte d'`id`.** Le navigateur compose `activate:{instance}:{index}` comme il
  compose déjà `play:`, `move:` et `add:` — c'est le précédent de la 7a mot pour mot, et servir
  l'identifiant tout fait ramènerait `legalActions` sous un autre nom ;
- **`unavailable` est la forme exacte d'`unplayable`**, parce que c'est le **même producteur** :
  deux vocabulaires pour un même verdict seraient deux choses à tenir d'accord, et le client
  *imprime* l'identifiant sans le traduire ;
- **un geste sans verdict est ABSENT, jamais grisé sans motif.** Il n'existe de verdicts que pour la
  main, le Chosen Champion (quatre couches) et — **depuis le 2026-08-27** — une **activation** dont
  la condition d'usage n'est pas satisfaite (377.2.b, task-41 tranche 2) ; une rune hors Main Phase
  n'en a aucun, donc son entrée n'apparaît pas plutôt que d'apparaître sous une raison fabriquée ;

  **Le verdict d'activation est le PREMIER qui ne parle pas d'une carte de main**, et il obéit à une
  borne que les autres n'avaient pas à porter : il n'est servi **que si la restriction est le SEUL
  obstacle**. Une capacité **impayable et** restreinte n'a aucune entrée du tout — la griser sous
  « déjà Empowered » nommerait le second obstacle en taisant le premier, ce qui est exactement le
  motif fabriqué que cette puce interdit. `RiftboundActivations::restrictedOn()` `#restriction`
  garantit l'invariant, et une entrée rapportée sans restriction **lève** plutôt que d'inventer.

  **Il gagne une SIXIÈME couche et un motif** : `layer: restricted` (377.2.b) et
  `reason: already_empowered` (827.1.c.1). La couche n'est **pas** `not_now`, et c'est la
  distinction qui compte pour un joueur : `not_now` promet une réponse qui change **au pas suivant**,
  or un `[Empower]` refusé parce que sa source l'est déjà ne s'ouvrira ni au pas ni au tour suivant —
  la 442 (Disempower) existe au règlement et n'a aucun handler. Les confondre enverrait attendre un
  tour qui ne changera rien, ce que `cost_not_representable` évite déjà côté coût. Le motif nomme
  l'**état** et non la règle, la stance de `card_already_exhausted` : `use_restricted` aurait été
  exact et muet ;
- **la clef est TOUJOURS présente, `[]` compris**, et c'est ce qui la distingue d'`unplayable` :
  ce dernier est un verdict que le moteur ne calcule que pour le spectateur, donc son absence dit
  « pas ta question » ; `gestures` est un **fait sur le spectateur**, et la réponse pour la carte
  d'en face est « rien », qui est un `[]` et non un silence ;
- **⚠️ elle rend `battlefields` DÉPENDANT DU SPECTATEUR**, ce que la puce « servi IDENTIQUE aux deux
  sièges » ci-dessus disait de tout le champ. La **description** reste identique — il n'y a
  toujours rien à masquer (107.1.d) — et seule cette clef diffère, parce que « que peux-**tu** faire
  de cette carte » n'a pas la même réponse des deux côtés : la 144 ne laisse bouger que ses propres
  unités. Les deux tests concernés comparent désormais la description et **nomment** `gestures`
  comme la seule clef dépendante du siège, ce qui les rend plus précis qu'avant ;
- **ET UNE CARTE PEUT DONNER DEUX ENTRÉES DEPUIS LE 2026-08-27 — `accelerate`** (task-42,
  tranche 1, ⚖️ n°1 option A). Une unité à `[Accelerate]` (805) offre la forme **nue** et la forme
  **déclarée** du même `play:`, et la seconde porte `accelerate: true` à côté de `destination` —
  servie par **présence**, jamais à `false`, la stance d'`abilityIndex` et de `stepIndex`.

  C'est la seule paire d'entrées de ce champ que `kind` et `destination` ne suffisent pas à
  distinguer : même carte, même Location, deux prix. Sans cette clef, le menu afficherait deux
  lignes identiques dont l'une coûte 1 Energy et 1 Power de plus. Elle est servie **parce que le
  navigateur compose** — `play:{instance}:{location}:accelerate`, troisième segment — et pas pour
  être affichée telle quelle.

  **La clef est celle du COÛT et non un littéral** : la lecture boucle sur le vocabulaire fermé
  (`AdditionalCost`), donc un second optionnel servira **sa** clef plutôt que de se faire passer
  pour celui-là. Et la seconde entrée n'existe **que si le pool peut payer le total** (805.1.a.1) —
  une offre doit être vraie (`.agent/moteur.md#lannulation-suit-la-ressource`), donc une forme
  impayable n'est pas grisée, elle est **absente** : ce n'est pas un verdict, c'est un coup qui
  n'existe pas ;
- **`chain.items[].source` ne la porte PAS**, et c'est la raison qui lui a déjà retiré l'`id` : on ne
  compose aucun geste depuis une source, il n'y a rien à envoyer. Sa forme reste à **quatre** clefs,
  celles de la 7a, et un test la tient désormais *jusque dans la projection* — les deux tests
  précédents interrogeaient `RiftboundChainView` directement et n'auraient pas vu la différence.

**`awaiting.detail` ne la porte pas non plus** : c'est une projection délibérément minimale de
l'offre pour UNE question, verrouillée clef par clef. Une candidate y désigne un objet que
`battlefields` décrit déjà, avec ses gestes — l'y poser en ferait une seconde copie.

**Et `choice` (422.1.a) n'y figure jamais**, ce qui n'est pas un oubli : les candidates d'une
défausse sont la **main** du choisissant (108.7), donc elles voyagent par `awaiting.detail`, masquées
par siège. Le navigateur lit cette entrée-là où le serveur la sert réellement — deux sources parce
qu'il y a deux masquages.

**ET `seats[i].legend` EST UNE CARTE DÉCRITE DEPUIS LE 2026-08-25** (task-32), là où cette section
écrivait « *`legend`, lui, reste un identifiant de corpus : une Legend ne se joue pas, et l'asymétrie
est celle de la règle* ». **La règle citée n'a pas bougé et reste vraie de *jouer*** ; ce qui a
changé est que *jouer* a cessé d'être la seule chose qu'on fasse d'une carte — la 107.4 met la Legend
Zone sur le **Board**, la 107.4.c en fait un Game Object, et la 380 y vise ses capacités activées
depuis la task-29.

**Ce que l'ancienne forme coûtait est plus grave qu'un retard** : un identifiant de corpus n'a pas
d'`instanceId`, donc aucun `data-instance-id` n'atterrissait sur ce nœud et **aucun geste ne pouvait
s'y accrocher**. Un Legend n'arrivant jamais par une main (107.4.d), ses capacités seraient restées
inatteignables **pour toujours** — le défaut exact que la task-29 avait trouvé côté offre, à l'autre
bout de la même chaîne. C'est aussi, mesuré, la seule activation qu'une partie réelle atteigne
aujourd'hui. La clef `unplayable`, elle, n'y est **pas** posée : une Legend ne se joue toujours pas.

**Ce que le champ ne fait PAS dessiner** : aucun marqueur de blessure, de Might modifiée, de
compteur de Buff ni de gear attaché. Le thème n'a pas de composant pour ça, et l'inventer dans `app.css` est ce que
`.agent/frontend.md` interdit — la donnée est servie, le rendu est une remontée au design
(`.agent/plateau.md`).

**Et depuis le 2026-08-16, la MAIN du spectateur dit pourquoi le reste n'y est pas** (demande de
Raulnet, née de sa session 20 : « je ne peux pas jouer `Overzealous Fan` et rien ne me dit
pourquoi »). Chaque carte de `seats[i].hand` porte un `unplayable` : `null` quand le moteur l'offre,
sinon `{layer, reason, rule, detail}`. C'est la contrepartie exacte de la puce ci-dessus — une
**liste** ne dit jamais pourquoi quelque chose n'y figure pas, et le navigateur ne pouvait pas le
déduire sans relire le coût, l'artefact et la phase, c'est-à-dire sans réimplémenter les règles.

Quatre choses à ne pas défaire :

- **le vocabulaire est fermé et vient du moteur** (`UnplayableLayer`, `UnplayableReason`, et
  `EffectCompilationRefusal` pour la couche `not_executable`). Le client imprime l'identifiant, il
  ne le traduit pas et n'en compose aucune phrase. `unemitted_event (gains_defender_designation)`
  est le mot exact de `riftbound:effects:coverage` : un joueur qui le lit peut le chercher ;
- **la COUCHE dit ce qu'il faudrait pour débloquer**, et c'est l'autre moitié de la réponse :
  `not_executable` ne s'ouvrira pas pendant la partie, `not_payable` s'ouvre en préparant une rune,
  `no_legal_choice` dès qu'une unité arrive, `not_now` au pas suivant, et `restricted` quand
  l'**état de la source** change — jamais de lui-même (377.2.b, task-41). Les confondre enverrait
  attendre un tour qui ne changera rien ;
- **rien ne fuit, par construction** : les raisons sont attachées aux cartes décrites, et la
  projection ne décrit que la main du spectateur (108.7, 128). La main d'en face reste `null`, donc
  elle ne porte aucune raison — le masque tient par la structure, pas par une garde ;
- **le coût est celui de la main** : les raisons sortent du **même** passage que `legalActions`
  (l'offre est construite une fois par requête), et `RiftboundCardAstReader` mémorise par carte.
  Mesuré : 3 artefacts ouverts pour 3 cartes en main, 1 pour 1 hors du tour du spectateur.

**Et `seats[i].champion` est une carte DÉCRITE depuis le 2026-08-19** (⚖️ Raulnet, sous-tranche
5.1.4 de la task-19), là où il servait un identifiant de corpus nu. Le Chosen Champion se joue
depuis sa zone (419.1.a, 108.3.d), donc l'écran a besoin de ce qu'il a pour n'importe quelle carte
jouable — l'**instance** que l'action nommera, le nom, l'illustration, le coût. Il est servi pour
les **deux** sièges (108.3.e en fait de l'information publique) et vaut `null` quand la zone est
vide.

`unplayable` y suit une règle qui n'a pas d'équivalent ailleurs, et elle vaut d'être lue : la clef
est **posée** pour le siège qui regarde et **absente** pour l'autre. Trois formes, trois sens —
absente = « pas ta question », `null` = « le moteur l'offre », objet = « refusé, et voici pourquoi ».
Servir `unplayable: null` sur le champion d'en face affirmerait qu'on peut le jouer, alors que les
verdicts ne sont calculés que pour le spectateur. `legend`, lui, reste un identifiant de corpus :
une Legend ne se joue pas, et l'asymétrie est celle de la règle.

Son seul lecteur aujourd'hui est un `console.info` de la vue de jeu, au clic sur une carte non
offerte. C'est **assumé comme un outil de mise au point** : aucun pixel, aucune classe CSS. Le thème
n'a rien pour dire « voici pourquoi celle-ci est grise », et l'inventer dans `app.css` est ce que
`.agent/frontend.md` interdit — l'affichage est nommé et remontera au design.

`POST /api/sessions/{id}/action` prend `{seq, actionId}` et **rien d'autre** : le siège se déduit
de l'utilisateur authentifié — un siège que le client nommerait serait un siège dont il pourrait
mentir — et l'action est un identifiant que `state` a listé. `seq` périmé → `409`, ce qui tue le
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

`GET /api/decks/{id}/chains` sert la section « Chaînes » de l'écran d'analyse : quelles cartes
d'une liste s'enchaînent, et laquelle de ces chaînes son plan retient. Comme la création de partie
et l'analyse de deck, **il ne nomme aucun jeu** — il résout un deck, en déduit le jeu, et demande à
`DeckChainsService` le plugin qui sait répondre (`DeckChainsInterface`, taggé `app.deck_chains`).

Trois choses qu'il fait autrement, et chacune pour une raison :

- **une route et non le rendu de la page.** `/decks/{id}/analyse` rend la dernière analyse
  **stockée** sans rien recalculer, ce qui est ce qui rend son déterminisme vérifiable ; les
  chaînes ne sont stockées nulle part et se dérivent de l'index d'interactions plus un KPI 6 par
  appariement. Les calculer pendant le rendu ferait payer à cette page le coût que tout le reste
  de l'écran évite — c'est le découpage que `DeckAnalysisController` documente déjà pour les KPI ;
- **les noms, les illustrations ET les chemins de fiche sont résolus ici.** Un appariement ne
  connaît que des identifiants de corpus ; seule la liste en base les traduit — `cards.name` comme
  `cards.img_url` — et le navigateur n'a aucun moyen de le faire. Une extrémité rend donc
  `{id, name, quantity, counted, image, page, preview}`, tous nullables sauf `id`, `quantity` et
  `counted`.

  **`counted` dit si les colonnes de copies comptent cette carte, et il répare une lecture** (défaut
  trouvé par Raulnet le 2026-08-15). Les deux nombres du payload ne portent pas sur la même
  population : `providerCopies`/`consumerCopies` comptent les exemplaires au **main deck** — la
  seule qu'une pioche interroge, `document/deck-analyse/limits.md#decisions` excluant legend,
  chosen champion et battlefields depuis le premier jour — quand `quantity` est la ligne de la
  liste, toutes sections confondues. Sur `Zed Lex 1`, la chaîne `event:card_played` écoute donc cinq
  cartes totalisant **sept** exemplaires pour un `consumerCopies` à **deux**, les cinq autres étant
  au sideboard et en Champion Zone. Les deux chiffres étaient justes et rien ne disait qu'ils
  répondaient à deux questions, ce qui n'en laissait qu'une lecture — fausse. Le booléen vient de
  la mesure elle-même (`RiftboundAnalysisWindow::group()` rend les cartes qu'il a retenues), jamais
  d'une relecture des sections : ce serait une seconde dérivation d'un même fait ;

  Les deux derniers sont ce qui rend une vignette **cliquable** : `page` est `GET /cards/{id}`,
  `preview` le fragment de la modale (`GET /cards/{id}/preview`). Ils sont ici pour la raison qui
  y met déjà le nom, en plus fort — les deux routes de la fiche sont clefées sur la **clef
  primaire**, que le payload ne portait pas, et seule cette couche tient à la fois l'identifiant
  de corpus et l'entité. Les recomposer en JavaScript ferait d'une route Symfony une constante du
  navigateur que rien ne mettrait à jour. **Aucun point d'entrée n'a été créé pour ça** : les deux
  routes existent depuis la modale de la fiche de deck.

  Les `null` sont des aveux et tombent ensemble : une carte que la liste ne porte pas n'a ni nom,
  ni fiche, ni aperçu (défaut d'index), une carte que le corpus n'illustre pas n'a pas d'image.
  Jamais un identifiant recopié en guise de nom, jamais une image cassée, jamais un lien mort ;
- **une candidate porte TROIS listes de cartes et non deux** : `providers`, `consumers`, et
  `selfPaired` — les cartes que la mesure a rangées **aux deux bouts** de la clef (second défaut
  trouvé par Raulnet le 2026-08-15). `RiftboundDeckInteractions::derive()` intersecte les deux
  extrémités, range le résultat à part — une carte qui alimente sa propre demande n'est pas un
  appariement *entre* deux cartes et gonflerait le plafond du deck sans qu'une interaction de plus
  soit possible — et la **retire du même coup des consommateurs publiés**. Un écran qui lit les deux
  premières listes montrait donc un fournisseur *pur* là où la mesure sait « fournit et consomme »,
  ce qui est exactement la lecture qui s'est trompée sur `event:card_played` de `Zed Lex 1`
  (`sfd-140-221` est le seul fournisseur **et** l'un des consommateurs). Mesuré : **19 decks sur
  34**, 35 clefs, 54 cartes.

  Trois propriétés, toutes tenues par un test :

  - **les deux premières listes ne bougent pas.** Elles restent le miroir exact de la mesure ; la
    colonne « Écoute » de l'écran est une **composition d'affichage** (`consumers` ∪ `selfPaired`,
    dédupliquée), pas un champ. Un lecteur du payload voit encore ce que l'inventaire a rangé où ;
  - **aucun compteur ne bouge.** `providerCopies`, `consumerCopies`, `bottleneckCopies`,
    l'assemblage et le plafond sont inchangés — c'était déjà juste, seule la lecture manquait ;
  - **une carte de `selfPaired` est décrite comme les autres**, par la même méthode et avec les
    mêmes clefs, sinon sa vignette serait muette dans une colonne et cliquable dans l'autre.

  **Une clef qu'un deck n'apparie qu'avec elle-même n'a aucune candidate** : `derive()` ne publie
  alors pas d'appariement du tout, donc aucune colonne n'a été mesurée et il n'y a pas de ligne où
  la poser. Une seule du corpus est dans ce cas (`Renekton Nexus` / `event:move_completed`) ; lui
  fabriquer une ligne demanderait d'inventer les chiffres qu'elle n'a pas ;
- **`link` dit à quel NIVEAU une chaîne lie ses deux bouts** (étape 14.1), et il est `null` partout
  ailleurs que sur une clef `event:`. Partager une clef d'événement ne veut pas dire se déclencher
  l'un l'autre : le serveur confronte ce que le fournisseur produit aux restrictions de l'écouteur
  (`TriggerNode.subject`) et rend `{level, pairs}` — `practical` (rien ne l'interdit), `nominal`
  (une restriction le **démontre** impossible), `indeterminate` (la carte restreint et la grammaire
  ne l'a pas enregistré). `pairs` compte les couples (fournisseur, écouteur) par niveau, parce que
  « pratique 1/6 » et « pratique 6/6 » ne décrivent pas la même chaîne et que l'étiquette seule ne
  le dirait pas.

  Trois propriétés, toutes tenues par un test :

  - **aucune ligne ne disparaît et aucun chiffre ne bouge.** Une chaîne `nominal` est servie avec
    toutes ses colonnes : du vocabulaire partagé reste un signal de construction, et 14.1 **qualifie**
    le lien au lieu de supprimer la mesure. Sur `Zed Lex 1`, `event:card_played` reste servie et
    porte `0 pratique / 4 nominaux / 1 indéterminé` ;
  - **`null` n'est pas `practical`.** Une clef de zone ou de ressource n'a aucun déclenchement dont
    on puisse confronter le sujet ; y servir un niveau affirmerait une compatibilité que rien n'a
    mesurée — le même aveu que `ceiling`, `null` sur exactement les mêmes clefs ;
  - **le navigateur ne le recalcule jamais.** Confronter deux artefacts demande les artefacts et les
    tables de règles, qu'il n'a pas. Il lit un verdict, comme il lit déjà les noms et les chemins ;

  **`link` porte aussi le niveau de CHAQUE extrémité** depuis l'étape 14.4 — `byProvider` et
  `byConsumer`, deux tables `identifiant de carte => niveau` à côté du résumé. Ce n'est pas une
  seconde mesure : `RiftboundDeckInteractions::linkFor()` confrontait déjà chaque couple et n'en
  gardait que la somme, et ces deux tables sont ce qu'il jetait, résumé par le **même**
  `strongest()` que le résumé de ligne applique (« jamais une moyenne »). Le résumé reste donc le
  plus fort des deux tables, ce qu'un test tient dans les deux sens.

  La maille est imposée par le seul lecteur qui la demande, la vue du graphe : une **arête** d'un
  graphe biparti est une extrémité dans un rôle (`fournisseur → clef`, `clef → écouteur`), jamais
  un couple — un couple est un *chemin* de deux arêtes. Le résumé de ligne ne peut donc pas colorer
  une arête sans mentir (`pratique 1/6` rendrait six arêtes pratiques), et recomposer les couples
  dans le navigateur serait la seconde dérivation que ce payload refuse partout ailleurs. **Le
  champ reste `null` en entier hors des clefs d'événement** : pas de tables vides, parce que « la
  question ne se pose pas » et « indéterminé » disent des choses opposées ;
- **un jeu sans cette capacité répond `404 UNSUPPORTED_GAME`**, jamais une liste vide : « ce jeu ne
  dérive pas de chaînes » et « ce deck n'en a aucune » sont deux réponses opposées. L'écran, lui,
  ne demande pas — il n'affiche pas la section du tout ;
- **`powerBudget` voyage dans la même réponse**, et c'est un ajout de 2026-08-16 (demande de
  Raulnet, née de sa relecture du graphe : « Fizz demande une rune Chaos et n'est pas relié au
  Seal »). C'est l'**agrégat qui remplace des arêtes que le graphe a refusées** — 485 cartes du
  corpus impriment un Power, donc les tracer ferait du nœud fournisseur une étoile illisible.

  Il tient sur cette route pour trois raisons, toutes vérifiables : c'est la **même donnée** que
  les chaînes (l'index publie déjà `resource:power` comme clef `cost_enabling`, sans domaine ni
  montant) dans une troisième forme, ce que §9.4 autorise ; il se dérive de la **liste et des
  artefacts**, jamais de l'analyse stockée — un deck jamais analysé a déjà son budget, ce qui est
  la frontière que l'écran trace entre ses onglets ; et ce ne sont **pas des KPI**, donc ils n'ont
  rien à faire dans un payload que `resources/deck-baseline/` distribue.

  Sa charge utile est `{byDomain: [{domain, demand: {printed, text}, supply: {runes, providers}}],
  ambiguous: {demand: [], supply: []}, outside: {cards, copies}}` — **quatre entiers par domaine et
  aucun cinquième**. Aucun total, pas même par côté : les quatre nombres n'ont pas la même
  récurrence (un coût imprimé se paie une fois par exemplaire, une rune recyclée quitte le jeu,
  une capacité se réactive), donc les sommer fabriquerait un nombre que rien n'a mesuré. Un test
  vérifie l'absence de `gap`, `ratio`, `score` et `severity` dans la réponse.

  `ambiguous` est une ligne d'aveu et jamais un reste : une carte bi-domaine à Power non nul
  (41 dans le corpus) n'est **pas répartie**, parce que la donnée ne distingue pas « l'un ou
  l'autre » de « un de chaque » — le même refus que `CardCost::isRepresentable()` côté moteur.
  `outside` compte ce que la population du main deck écarte, plutôt que de le taire.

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

