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
voir. Deux champs y comptent, et `docs/getdesign.md` §12.12 dit pourquoi :

- **`awaiting`** — le seul champ que l'interface consulte pour savoir quoi afficher. Vocabulaire
  fermé (`AwaitingKind`, neuf valeurs, **les neuf** avec un producteur depuis le 2026-08-26 —
  task-40, tranche 2b), chaque attente citant sa règle.
  Son `detail` porte ce que l'attente doit **dire**, jamais une façon d'y répondre — et énumérer
  des objets à **désigner** n'en est pas une, parce qu'une cible EST un objet que le joueur désigne
  (355.8) : l'énumérer ne décide rien à sa place, là où un rang de paiement serait une combinaison
  de runes composée POUR lui ;
- **`unplayable`** par carte de la main — `null` quand le moteur l'offre, sinon `{layer, reason,
  rule, detail}` : voir la section qui suit, qui n'est plus une contrepartie mais **l'autre
  moitié** de la réponse.

**Le vocabulaire est FERMÉ**, et c'est ce qui empêche d'en inventer un dixième en passant :
`AwaitingKind` (neuf valeurs, chacune citant sa règle), `UnplayableLayer`, `UnplayableReason` et
`EffectCompilationRefusal`, `RefusalCode`. **Le client IMPRIME l'identifiant, il ne le traduit
jamais et n'en compose aucune phrase** — c'est ce qui garde `riftbound:effects:coverage`, la roadmap
et l'écran d'accord sur le même mot, et un `kind` inconnu du front est une erreur bruyante, jamais un
repli sur « lecture seule ».

#### `awaiting.detail` — ce que l'attente doit DIRE, jamais une façon d'y répondre

| `kind` | Forme servie | Masqué ? | Ce qu'il ne faut pas défaire |
|---|---|---|---|
| `pay` | `{energy, power}`, plus `paidWith[]` et `anyPower` quand ils s'appliquent | non (166.3) | c'est le **reste-à-payer** du Total Cost (356) RÉSOLU — l'imprimé, plus les coûts additionnels déclarés (356.2), plus les surcoûts (356.3), moins les remises (356.4) que le plateau porte, borné à zéro (356.6). Un client qui lirait le coût de la carte taperait une rune de trop ou de moins ; le nombre servi est celui que `PlayCard::complete()` repaiera, calculé par le **même** site (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`). `paidWith` porte les coûts non standard d'une capacité (357.2) en **identifiants** et jamais en phrases — `exhaust`, `kill`, `spend_buff`, `disempower` (442, task-102), et **trois** qui portent un montant — `xp:{n}` (730.2), `recycle:{n}` (416.6, task-102) et `discard:{n}` (422.5, task-114) — parce qu'on n'épuise pas une source « deux fois » mais qu'on recycle ou défausse un nombre de cartes ; `anyPower` un Power payable dans n'importe quel domaine (809.1.c.1), qui n'entre **pas** dans `power` — les clefs de `power` sont le vocabulaire fermé des **domaines**, et « n'importe lequel » n'en est pas un. Les deux sont **ABSENTES** quand rien ne s'applique, jamais `[]` ni `0`. **Il est servi APRÈS les POCHES FLÉCHÉES applicables** (377.2.b, task-104, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#les-poches-flechees`) : une poche que ce paiement n'a pas le droit de dépenser n'est **pas** comptée, donc le nombre servi ne promet jamais une Energy que le geste ne pourra pas dépenser — et ne redemande pas ce qu'une poche couvre déjà |
| `target` | `{stepIndex, source, candidates[]}` — ou `{stepIndex, source, players[]}` quand la cible est un JOUEUR (355.9.a) ; plus **`remaining`** quand la clause désigne « *jusqu'à N* » (355.13) | non (107.1.d, 328) — **sauf** quand les candidates sont une MAIN (108.7, 419.3) | **`remaining` est ABSENTE sur une clause à cible unique** — servir `1` ferait lire « il en reste une à prendre » là où il en faut exactement une, et c'est la distinction que ce fichier tient partout entre une clef absente et une clef vide. Quand elle est là, l'offre porte **une réponse de plus**, `target:{stepIndex}:done` (355.13, « *including zero* ») — le précédent exact de `predict:{stepIndex}:keep` (436.1.a) : elle ne désigne rien, elle n'est **pas** une candidate, et elle referme le rang avec ce qui a déjà été désigné. Un sort à « *up to* » est donc **JOUABLE sans cible légale** (la 355.8 ne s'applique pas à cette clause), une candidate déjà retenue **quitte l'offre** (on ne désigne pas deux fois le même objet) et, sous une contrainte de GROUPE (355.11, « *at the same location* »), la PREMIÈRE désignée borne les suivantes. `remaining` décroît d'une question à l'autre, comme celui d'une défausse (422.5). aucune candidate ne porte d'`id` — le navigateur compose `target:{stepIndex}:{instance}` ; c'est une **projection** de l'offre, jamais une seconde énumération ; `stepIndex` vaut le rang de l'instruction qui cible, pas 0 par convention. Le `location` d'une candidate peut valoir **`chain`, sans index** depuis la task-72 : la cible d'un « *Counter a spell* » est un Chain Item finalisé (355.9.a.2, 425), donc la même clef sert une carte qui n'est à aucune Location du Board — le vocabulaire fermé de `ZoneId` le portait déjà. **`source` y vaut `{instanceId: null, cardId, name: null}` quand l'item qui cible est une capacité RETARDÉE** (392, task-90) — la même forme que `chain.items[].source` sert pour elle. La 419.3 en ouvre une **troisième zone** (355.9.a, « *a card in a zone other than the Board* ») : les candidates du **Trash** sont publiques (108.2.d) et voyagent comme les autres, celles d'une **MAIN** sont masquées — la clef `detail` est ABSENTE pour l'autre siège, la forme de la 422.1.a mot pour mot, et c'est la seule attente `target` qui se taise. **La TROISIÈME forme ne désigne AUCUNE carte** (task-97) : la 355.9.a range « *a player* » parmi les cibles légales, donc `candidates` cède la place à `players[{index}]` — un rang de siège et **rien d'autre**, aucun nom fabriqué (la stance d'`index: null` / `name: null` sur la Base d'un `location:`). Les deux clefs sont **EXCLUSIVES** : une contrainte décrit un objet ou un joueur, jamais les deux, donc l'écran lit celle qui est là. Rien n'y est masqué — la 328 fait des choix de la Chain de l'Information Publique —, et « *an opponent* » n'atteint jamais l'écran en Duel : une réponse unique se pose sans qu'on demande (355.10.d.2). **UNE MAIN RÉVÉLÉE NE SE MASQUE PAS** (424.3.a, task-99) : la 424.1 la présente « *to all players* » et la 424.1.a.3 la garde connue le temps de la résolution, donc les candidates du « *Choose a card from it* » sont servies aux DEUX sièges — c'est la seule main de ce payload qui ne soit pas de l'Information Privée, et l'exception est portée par la RÈGLE et non par le masque : le pas qui révèle a déjà eu lieu quand la question se pose |
| `choice` (416.6, le coût d'une activée) | `{stepIndex, remaining, source, candidates[]}` | **non** (108.2.d) | la SEPTIÈME source du genre, et la **seule à candidates de CARTES qui ne se masque pas** : un « *Recycle N from your trash* » désigne dans le Trash, qui est de l'Information Publique. La forme servie est celle de la 422.1.a **au caractère près** — `remaining` compris (422.5 lue pour la 416.6, « *Recycle 3* » pose trois questions). Le choix n'entre dans **aucune** table de la 355.15 : la 416.6 écrit « *does not target the recycled cards* ». **Ce qui décide du masquage n'est plus l'ARRÊT depuis la task-114** : le même arrêt sert la ligne suivante, qui se tait |
| `choice` (422 lue pour la 357.2, la DÉFAUSSE d'un coût d'activée) | `{stepIndex, remaining, source, candidates[]}` | **OUI** — la clef est ABSENTE pour l'autre siège | la **HUITIÈME** source du genre, et la seule qui partage son ARRÊT avec une autre : « *[Empower] — Discard a spell* », « *Discard a gear, [1], [Exhaust]:* » désignent dans la MAIN (108.7) là où la ligne du dessus désigne dans le Trash, et les deux ouvrent `SuspensionStage::ActivationCost` (1.44). Le masquage est donc demandé à la **composante impayée** du coût recompilé et non au `case` (`src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#deux-couts-qui-demandent`) — **aucun schéma ne monte**, l'arrêt portant déjà la somme des deux montants. La forme servie est celle de la 422.1.a au caractère près, `remaining` compris (422.5) ; comme le recyclage, la désignation n'entre dans **aucune** table de la 355.15 — la 422.1.a nomme un joueur qui « *chooses* », jamais une cible. **Une main sans carte admise n'ouvre rien** : la 402.3 a écarté l'activation de l'offre, et la 422.4 (« *as many as possible* ») ne borne pas un coût |
| `choice` (422.1.a, 383.3.b) | `{stepIndex, remaining, source, candidates[]}` | **OUI** — la clef est ABSENTE pour l'autre siège | les candidates sont une **main** (108.7), et la 422.1.a dit « *may use Private Information* ». Ce que l'adversaire garde est l'attente elle-même (`kind`, `seat`, `rule`) : « il doit défausser » est public. `remaining` est imposé par la 422.5 — « *Discard X* » pose X questions successives. Une candidate ne porte **pas** de `location` : elles sont toutes dans la même zone |
| `choice` (424 / 436, un LOT regardé) | `{stepIndex, remaining, source, candidates[]}` | **ÇA DÉPEND DU REGARD** — servi aux DEUX sièges après un `reveal` (424.1), ABSENT pour l'autre après un `predict` (108.2.a) | la **NEUVIÈME** source du genre (task-136) et la seule dont le masquage se lise sur ce que la carte a fait AVANT de demander : « *Reveal the top 2. You may play one.* » présente « *to all players* », « *Look at the top 3. Put 1 into your hand.* » ne présente rien. La forme servie est celle de la 436.1 **au caractère près**, `remaining: 1` compris — on prend une carte, une fois (355.13) —, et `predict:{stepIndex}:keep` est offert **seulement** quand la carte écrit « *you may* » : « *Put 1* » ne se décline pas, donc l'entrée est ABSENTE. Ce qu'on fait de la carte prise — la JOUER (419.3) ou la mettre en MAIN (124) — ne change ni la forme, ni l'identifiant, ni la politique CPU |
| `choice` (436.1, la prédiction) | `{stepIndex, remaining, source, candidates[]}` | **OUI** — la clef est ABSENTE pour l'autre siège | la **troisième** source du genre, et la forme servie est celle de la 422.1.a **au caractère près** : les candidates sont les `remaining` cartes du dessus du Main Deck (108.2.a, une zone privée), servies en ordre de **REGARD** — la carte du dessus d'abord, jamais l'ordre de stockage de la zone. Ce qui la distingue est **une réponse de plus dans la même offre**, `predict:{stepIndex}:keep` (436.1.a, « *any number of them* ») : elle ne porte aucune instance, elle n'est **pas** une candidate, et elle referme la question à zéro recyclée. Les cartes gardées **restent dans leur ordre** — la remise en ordre de la 436.1.a est une question sans occupant (X vaut 1 ou 2 partout au corpus), nommée hors périmètre |
| `choice` (355.3, les modes) | `{stepIndex, source, modes[{rank, steps[]}]}` | non (328) | la seule dont le `detail` change de **forme** sous un même `kind` : `remaining` et `candidates` sont **absentes** — on ne désigne pas un objet, on tranche une branche. L'identifiant est `mode:{stepIndex}:{rank}` et pas `choice:`, qui porte déjà une **instance** ; `steps` porte des identifiants d'instruction, jamais une phrase |
| `choice` (449.1, la destination) | `{stepIndex, source, locations[{id, index, name}]}` | non (107.1.d) | la **cinquième** source du genre, et la seule dont la réponse ne désigne **aucun objet** : on nomme une **case** du Board (446.1). La forme suit celle des `modes` — `remaining` et `candidates` **absentes**, parce qu'une instruction déplace un objet une fois et que la 449 n'écrit aucun « *Discard X* » (422.5). L'identifiant est `location:{stepIndex}:{id}` avec le vocabulaire fermé de `PlayLocation` (`base`, `battlefield:N`), le **même** que `play:` (355.2.a) et `move:` (144.4) emploient déjà : en inventer un second ferait deux grammaires pour la même chose. **`index` et `name` valent `null` ENSEMBLE sur la Base** — aucune carte ne la nomme (141.1), et y recopier « Base » fabriquerait une étiquette que le moteur invente. **Elle a une SECONDE source depuis la task-88** — une carte que la 419.3 fait jouer et dont la 355.2.a offre plusieurs cases : même `kind`, même forme, même identifiant, un autre énumérateur (`src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#le-play-en-resolution`) —, et une **TROISIÈME depuis la task-96** : un token que la 439.2.b.1 fait naître « *at any location … they can be played to* », servi par le **même** énumérateur que la seconde (`src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md#la-destination-dun-token`). Aucune clef ne change, et une source de plus n'est pas un genre de plus |
| `choice` (383.3.a.3, un « *you may* » en résolution) | `{stepIndex, sourceInstanceId, cost{energy, power, paidWith?}}`, **`cost` ABSENTE** pour un « you may » NU | non (166.3) | la **sixième** source du genre, et la seule dont la réponse ne désigne **rien** : on fait, ou on renonce. Une seule question sous **deux formes** (383.3.a.3 ne distingue pas un « *you may pay X* » d'un « *you may kill a gear* »), et ce qui les sépare est la clef `cost` — présente, c'est le reste-à-payer de la 444 **au caractère près**, produit par le même code ; absente, il n'y a rien à payer, et un `{energy: 0}` serait un fait fabriqué. Les deux identifiants sont `rescost:accept:{instance}` et `rescost:decline:{instance}`, la forme de `basecost:` à un autre moment — **`accept` et non `pay`**, un pas gratuit ne se payant pas (⚖️ n°1 de la task-83, décision Raulnet du 2026-09-06). `accept` n'est offert que si les **trois** colonnes de la 356.7 sont payables quand un coût est dû, **toujours** sinon ; `decline` **toujours**. Rien n'est masqué — l'Energy et le Power sont de l'Information Publique |
| `order_triggers` | `{triggers[{rank, event, abilityIndex, section, source}]}` | non (328) | l'identifiant est `order:{rangs}` — une **permutation**, pas une désignation. Des **RANGS** et non des `instanceId` : la 808.2.a décrit deux Deathknell d'un **même** permanent. `rank` est servi explicitement plutôt que déduit de la position, et `abilityIndex` voyage avec `section`, jamais seul |
| les quatre autres | pas de `detail` | — | une attente qui n'a rien à dire n'invente pas un champ |

**UNE QUESTION À RÉPONSE UNIQUE NE SE POSE PAS** — le pool qui couvre (444), une cible légale unique
(355.10.d.2), un lot d'un seul déclenchement (383.3.d). La seule exception est le coût **optionnel**
de la 383.3.a : payer sans demander déciderait *oui* à la place du contrôleur. Ses deux réponses
vivent dans la même offre que les `add:` — `basecost:pay:{instance}`, offerte **seulement si le pool
couvre** (une offre doit être vraie), et `basecost:decline:{instance}`, **toujours** offerte.
Décliner n'est **pas** un `unplay:` : la 444.2.a défait un acte de jeu (358.5), or personne n'a joué
cette capacité — la 383.3.a.2 la déclare « *to have not triggered* », et le client **imprime** le
verbe qu'on lui sert.

**UNE SOURCE DE PLUS N'EST PAS UN GENRE DE PLUS.** `pay` a trois sources, `choice` en a **neuf**
(422.1.a, 383.3.b, 355.3, 436.1, 449.1, 383.3.a.3, 416.6, 422 lue pour la 357.2, **un LOT regardé —
424/436, task-136**), `target` en a
trois (355.5, 419.3, et le JOUEUR de la 355.9.a) — et chaque fois la forme servie, l'identifiant
composé et la politique CPU sont les **mêmes**, donc le navigateur n'a **rien à distinguer**. C'est ce qui a permis à trois tranches
de moteur de ne pas écrire une ligne de JS. Le vocabulaire d'`unplayable` ne gagne un motif que
lorsqu'une carte de main est réellement offerte pendant l'attente — `awaiting_choice` en est le seul
exemple.

**`legalActions` N'EST PLUS SERVI** — la clef est **absente**, ni `null` ni `[]`
([ADR 0003](../docs/adr/0003-le-retrait-de-legalactions.md)). Le front **compose** l'identifiant
canonique du geste qu'il envoie — `declared:0,2` (117.1), `pass` (305), `add:exhaust:` /
`add:recycle:` et leurs annulations (164.2), `play:{instance}[:{location}][:{coût additionnel}]` (353,
355.2.a, 805, **820**), `unplay:{instance}` (444.2.a), `chain:pass_priority` (338.1.b),
`showdown:pass_focus` (347.2), `move:{instance}:{location}` (144.4),
`activate:{instance}:{index}` (377), `hide:{instance}:battlefield:{n}` (421, 811.1.b) — et
`play:{instance}:battlefield:{n}` pour une carte **cachée**, qui n'est pas une forme de plus mais le
`play:` ordinaire dont la 811.1.d.1 a forcé la destination —, puis `target:`, `choice:`, `mode:`, `order:`, `basecost:`,
`predict:{stepIndex}:keep` (436.1.a), `location:{stepIndex}:{id}` (449.1), `target:{stepIndex}:player:{siège}` (355.9.a),
**`target:{stepIndex}:done`** (355.13) et
`rescost:accept:{instance}` / `rescost:decline:{instance}` (383.3.a.3) —
à partir de ce qu'il dessine déjà. **`POST /action` vérifie l'appartenance à l'offre**, donc rien ne
devient « accepté parce que bien formé », et le refus reste un `422` au code fermé
(`action_not_offered`). L'offre a trois lecteurs : `unplayable`, cette validation, et les
`alternatives` du journal.

**QUATRE entrées d'offre ne portent PAS d'`instanceId`** alors que leur identifiant en contient un —
`basecost:pay:`, `basecost:decline:` et, depuis la task-81, `rescost:accept:` et `rescost:decline:` (`pay` renommé `accept` par la task-83). La clef `instanceId` dit « *ce geste se fait SUR cette
carte* », ce dont `gestures` tire le menu contextuel ; ici la carte est la **source** d'une capacité
(400) et ce qu'on décide porte sur la **capacité**, qui quitte la Chain sans que la carte bouge
(377.3.a.1). Les deux dernières sont **la même chose à un autre moment** : ce qu'on décide porte
sur l'item qui RÉSOUT, jamais sur une carte. Le navigateur les compose toutes les quatre depuis
`chain.items[]` — **cette ligne de front n'est pas écrite**, et l'écart est daté ici plutôt que
promis ; il ne concerne aucun siège CPU.

#### Ce que `projection` porte, et pourquoi chaque champ est là

| Champ | Servi à qui | Contrat |
|---|---|---|
| `awaiting` | les deux sièges, sauf son `detail` sous `choice` | le seul champ que l'interface consulte pour savoir quoi afficher |
| `advance` | les deux | « reste-t-il un pas que le moteur ferait seul ? » — le navigateur donne le RYTHME, jamais la décision |
| `seats[i].hand[].unplayable` | le spectateur seul | `null` quand le moteur l'offre, sinon `{layer, reason, rule, detail}`. Rien ne fuit **par construction** : la projection ne décrit que la main du spectateur, donc la main d'en face ne porte aucune raison — le masque tient par la structure, pas par une garde |
| `seats[i].powerPool` | les deux (166.3) | le Power que ce siège TIENT, une clef par colonne — les domaines de la 163.2.a, plus **`universal`** depuis le schéma 1.47 (163.2.b, `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#luniversel-du-pool`). Servi sous SON nom et **jamais réparti** sur un domaine : une ressource universelle rangée en « fury » affirmerait une couleur que le pool n'a pas. Ce n'est **pas** la clef `power` d'un `pay.detail`, dont le vocabulaire fermé reste celui des domaines — là on dit ce qui reste à PAYER, ici ce qu'on tient. **Aucun pixel ne la rend** (`src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`) |
| `seats[i].pockets` | les deux (166.3) | les POCHES FLÉCHÉES du Rune Pool (377.2.b, 429.1, 002 — `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#les-poches-flechees`) : `{purpose, energy, power}` par poche, la borne en **identifiants** et jamais en phrase — `{action, cardTypes}` ou `{window}`. Son `power` est clefé comme celui du pool, **`universal` compris** — cinq cartes du corpus flèchent un Power universel, et la servir sans lui ferait lire une poche vide là où le paiement en tirera quelque chose. Un Rune Pool est de l'Information Publique, donc ce qu'il porte ET ce que la carte en borne le sont aussi. Clef **TOUJOURS présente**, `[]` compris : « ce siège n'a aucune poche » est une réponse. **Aucun pixel ne les rend** (`src/Plugin/Riftbound/.agent/plateau.md#rangee-runes`) |
| `seats[i].xp` | les deux (729.2) | l'XP marqué sur le joueur (730.1), **toujours présent** : `0` est un fait, jamais une question qui ne se pose pas. C'est la stance de `points`, à côté duquel il est servi — et la 317.2.d ne fait tomber que l'Energy et le Power, donc ce compteur ne redescend qu'en étant dépensé (730.2). **Aucun pixel ne le rend** (`.agent/plateau.md`) |
| `seats[i].champion` | les deux (108.3.e) | une carte **décrite** ; son `unplayable` est **posé** pour le spectateur et **absent** pour l'autre — trois formes, trois sens : absente = « pas ta question », `null` = « le moteur l'offre », objet = « refusé, et voici pourquoi » |
| `seats[i].legend` | les deux | une carte **décrite** depuis que la 380 vise ses capacités activées ; **pas** d'`unplayable` — une Legend ne se joue pas (107.4.d), et l'asymétrie est celle de la règle |
| `seats[i].plan` | — | `{slug, version}`, **ABSENT** pour un siège humain, pour un `behaviour` nommé et pour un deck sans playbook : un `plan: null` se lirait « ce siège suit un plan qui n'a pas de nom ». Son unique lecteur est le tiroir de journal, qui compare **l'égalité de deux chaînes servies** — aucun `.playbook.json` lu, aucune empreinte recalculée |
| `chain.items[].suspended` | les deux (328) | `null` ou `{remaining}` — **pas** un troisième `ChainItemStatus` (la 329 n'en connaît que deux) mais un fait de la **vue**. La clef est TOUJOURS présente : ici « il n'attend rien » et « la question ne se pose pas » sont la même chose. Il ne porte **pas** le `stepIndex`, qui vit dans `awaiting.detail` |
| `chain.items[].origin` | les deux (419.1.a) | la zone d'où la carte est partie — `hand`, `champion_zone`, **`trash`** (829.1.b, task-65), **`banishment`** (427, task-94) ou, depuis la task-135, **`facedown_zone`** (811.1.b — une carte que son contrôleur avait cachée à un tour antérieur, `src/Plugin/Riftbound/.agent/moteur/08-cacher-et-face-cachee.md#jouer-depuis-la-face-cachee`). `null` dit « cet item est une capacité », dont la source n'a quitté aucune zone. **`alternateCost` n'est PAS servi** : ce que le navigateur dessine est la carte et son geste, et POUR QUOI elle a été jouée ne change rien à l'un ni à l'autre — c'est un fait de **sortie de Chain** (829.1.b.1) que le pas suivant montrera en la posant au Bannissement |
| `chain.items[].source` | les deux | `null` quand l'item EST une carte, sinon `{instanceId, cardId, name, location}` — la forme de l'attente `target`, pas une troisième, et **aucun `id`** : on ne compose aucun geste depuis une source. `location` est `{zone}:{index}` avec le vocabulaire fermé de `ZoneId`, `chain` sans index (330.1). Une source introuvable est un **AVEU** à trois `null`, jamais une clef manquante. **Une capacité RETARDÉE (392) en est un second, et il dit autre chose** : `instanceId`, `name` et `location` valent `null` — la règle écrit qu'elle n'est associée à aucun objet — et `cardId` porte la carte qui a créé l'attente, que la recette connaît. Le `name` manque parce que le décrivain part d'une `CardInstance` et qu'il n'y en a aucune (`RiftboundCardLocator` `#la-source-dune-retardee`) |
| `battlefields[]` | les deux (107.1.d), **sauf `gestures` et `facedown.card`** | `{index, card, controller, contestedBy, units[], facedown}` ; l'`index` est **servi** et non compté par l'écran ; `contestedBy` est l'**index** du siège et pas un booléen (464.2.c.1) ; `controller` vaut `null` quand personne ne contrôle (190.2.b) |
| `battlefields[].facedown` | `count` aux deux, `card` au **seul contrôleur du lieu** | 107.3.f — « *Facedown Zones are Public Zones, **though facedown cards located there are Private*** » : la phrase coupe elle-même en deux, et le champ suit. `{count}` voyage toujours (`0` est un fait, la 107.3.a associant une zone à **chaque** Battlefield) ; `card` — `{instanceId, cardId, hiddenAtTurn}` (811.1.b, schéma 1.50) — n'est posée que pour le siège qui contrôle le lieu (107.3.c le rend seul capable d'y cacher), et la clef est **ABSENTE** pour l'autre : « pas ta question », jamais un `null`. C'est la **seule** branche par siège de tout ce champ, et c'est la RÈGLE qui la porte et non une garde. **Aucun pixel ne la rend** (`src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone`) |
| `battlefields[].units[]` et `seats[i].base[]` | les deux | décrites par le **même** décrivant que `chain.items[].card`, avec `controller`, `exhausted`, `damage` (143.1), `might` **courante** (142.4.b, servie par le `LayersResolver` et **jamais** recalculée par l'écran), `buffed`, `empowered`, `stunned` (423.1.a) et `attachments[]`. **`stunned` ne fait PAS descendre `might`** — la 423.1.c garde la valeur « *full* » pour mourir, et ce que le statut retire est la contribution à la somme de la 465.2.a/b, que ce payload ne sert pas. `damage` et `might` valent `null` sur la carte du **LIEU** — `damage: 0` sur un lieu affirmerait qu'il peut être blessé, alors que `0` sur une unité est un **fait** |
| `…units[].attachments[]` | les deux (434.1.b) | l'attaché est **retiré** de `units` et niché ici (719.3) — sans ce démêlage l'écran dessinerait un gear en garnison. Il porte son `mightBonus` (137), déjà compté dans la `might` du porteur et servi pour dire d'où vient l'écart ; son `controller` et son `exhausted` sont **les SIENS** (718.5.e, 718.5.f, 719.4). Clef TOUJOURS présente, `[]` compris |
| `gestures` sur les cartes du **Trash** | **le spectateur** | la même clef que partout, et **aucune ligne de projection n'a été écrite pour elle** : `pose()` la met sur tout nœud à `instanceId`, donc l'offre a suffi. Un sort à `[Flow]` (829) y porte un `kind: play` ; toute autre carte du Trash porte `[]`, qui est une réponse. **Aucun `unplayable`** ne s'y pose — il n'existe de verdicts que pour la main, le Chosen Champion et une activation restreinte, et une carte du Trash n'a pas de question |
| `gestures` sur chaque carte décrite | **le spectateur** — la seule clef dépendante du siège | ce que CE siège peut faire de CETTE carte : `kind`, `rule`, de quoi composer l'identifiant (`destination`, `abilityIndex`, `stepIndex`, et une clef par **coût additionnel déclarable** — `accelerate`, `repeat`) et `unavailable` — la forme **exacte** d'`unplayable`, parce que c'est le **même producteur**. Clef TOUJOURS présente, `[]` compris : `gestures` est un fait sur le spectateur, et « rien » est une réponse |

**Trois invariants gouvernent tout ce payload**, et chacun a été payé au moins une fois :

- **une ABSENCE et un VIDE ne disent pas la même chose.** Une clef absente dit « pas ta question » ;
  `null`, `[]` ou `0` disent « on a regardé, et voici la réponse ». Choisir l'un pour l'autre écrit
  un fait que personne n'a mesuré ;
- **aucune entrée ne porte d'`id`.** Le navigateur **compose**, `POST /action` vérifie — servir
  l'identifiant tout fait ramènerait `legalActions` sous un autre nom, pour un seul genre d'attente ;
- **un champ ne se calcule jamais deux fois.** `gestures`, `unplayable`, `awaiting.detail` et les
  `alternatives` du journal sont des **projections d'une même offre**, construite une fois par
  requête ; deux énumérations seraient deux choses à tenir d'accord. Mesuré : 3 artefacts ouverts
  pour 3 cartes en main, 1 pour 1 hors du tour du spectateur.

**UN GESTE SANS VERDICT EST ABSENT, jamais grisé sous un motif fabriqué.** Il n'existe de verdicts
que pour la main, le Chosen Champion et une **activation** dont la condition d'usage n'est pas
satisfaite (377.2.b) — et ce dernier n'est servi **que si la restriction est le SEUL obstacle** :
une capacité impayable **et** restreinte n'a aucune entrée du tout, la griser nommerait le second
obstacle en taisant le premier. **La COUCHE dit ce qu'il faudrait pour débloquer**, et c'est l'autre
moitié de la réponse : `not_executable` ne s'ouvrira pas pendant la partie, `not_payable` s'ouvre en
préparant une rune, `no_legal_choice` dès qu'une unité arrive, `not_now` au pas suivant, et
`restricted` quand l'**état de la source** change — jamais de lui-même.

**UNE CASE RETIRÉE PAR UNE PASSIVE EST ABSENTE, jamais grisée** (054.1, 054.2, task-100) : « *Units
can't be played here* » retire un Battlefield de `gestures` et le « *only* » de la 054.2 retire tout
le reste, la Base comprise — ce n'est pas un verdict d'`unplayable` mais un coup qui n'existe pas,
la stance d'une seconde forme de coût additionnel impayable. Une carte qui ENTRE sur le Board et
dont il ne reste aucune case porte en revanche un verdict, `no_legal_location` (355.2) sous la
couche `no_legal_choice` : elle s'ouvrira quand le plateau changera.

**UNE CARTE PEUT DONNER DEUX ENTRÉES POUR LE MÊME `kind` ET LA MÊME `destination`** — la forme nue
et la forme **déclarée** d'un coût additionnel optionnel (805, **820**). La clef qui les sépare est
celle du **COÛT** (`AdditionalCost`, `accelerate` ou `repeat`) et non un littéral, elle est servie
par **présence**, et la seconde entrée n'existe **que si le pool peut payer le total** : une forme
impayable n'est pas grisée, elle est **absente** — ce n'est pas un verdict, c'est un coup qui
n'existe pas.

**Et la seconde entrée peut n'avoir AUCUNE `destination`** depuis la task-82 : la 805.1 réserve
`[Accelerate]` aux unités, qui ont toutes une Location (355.2), mais la 820 ne réserve rien — la
plupart des `[Repeat]` du corpus sont des **sorts**, qui n'entrent nulle part (359.3.d). Le
navigateur compose donc `play:{instance}:repeat` à deux segments, et `POST /action` le relit tel
quel. **Aucun geste servi ne change de forme** : `gestures.repeat` est un booléen à côté de
`gestures.accelerate`, posé par le même code.

**`awaiting.detail` ne porte PAS `gestures`**, et `choice` (422.1.a) ne figure jamais dans
`gestures` : le premier est une projection délibérément minimale pour UNE question — une candidate
y désigne un objet que `battlefields` décrit déjà —, et les candidates d'une défausse sont une
**main**, donc elles voyagent masquées par siège. Le navigateur lit chaque entrée là où le serveur
la sert réellement : deux sources parce qu'il y a deux masquages.

**Ce que la projection ne fait PAS dessiner** : aucun marqueur de blessure, de Might modifiée, de
compteur de Buff, de statut Empowered, de statut Stunned ni de gear attaché. La donnée est servie,
le rendu est une remontée au design (`src/Plugin/Riftbound/.agent/plateau.md#unite-blessee`).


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
