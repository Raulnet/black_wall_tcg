# Task 22 — Plateaux pré-montés pour l'e2e : une partie jouée d'avance, des états nommés

Cadrée le 2026-08-20. Les trois ⚖️ sont posés et tranchés (Raulnet, même jour) — ils sont en
tête parce que tout le reste en découle.

## Le fait qui la décide

Les tranches restantes de la task-19 — la 6 (Move / Combat / Showdown), la 7 (cibler et
choisir), la 8 (journal, Trash, retour arrière, Chain) — ont toutes la même condition d'entrée :
un **milieu de partie**. Des unités posées à des battlefields, un Showdown ouvrable, un sort à
cible payable, une Chain qui porte un item. Aujourd'hui, un parcours e2e qui veut cet état doit
le **jouer** — monter une partie, franchir le Mulligan, dérouler des tours à ~0,7 s le pas — et
c'est ce que coûtent déjà les parcours existants : 28 à 36 s pour atteindre une Main Phase avec
des runes, ~8 min pour une partie entière. Chaque tranche à venir aurait ajouté des minutes de
« pour en arriver là » avant son premier assert.

Or le moteur possède déjà tout ce qu'il faut pour ne payer ce chemin qu'**une fois** : chaque pas
écrit son snapshot, un snapshot est complet par contrat (`.agent/database.md`), `?sequence=N` lit
n'importe quel état antérieur, et `POST /rollback` reprend depuis n'importe lequel — en
**ajoutant** un état copié, avec un hasard qui reprend à l'identique
(`randomizerFor(graine, opération, occurrence)`). C'est l'argument du ⚖️ n°2, dans les mots de
Raulnet : « le principe du snapshot pour les parties nous permet justement de revenir à un état
précis ».

## Les trois ⚖️ — tranchés (Raulnet, 2026-08-20)

1. **Le parcours long reste tel quel dans la suite par défaut.** La partie CPU vs CPU déroulée
   jusqu'à la victoire (~45 relances, 7-8 min) est le seul parcours qui éprouve la boucle de bout
   en bout et le seul qui constate qu'une partie se **termine** dans un navigateur — CLAUDE.md
   documente pourquoi ces minutes se paient. Les plateaux pré-montés ne le remplacent pas : ils
   servent à ce que les tranches 6-8 n'en ajoutent pas d'autres.

2. **La reprise passe par le snapshot, jamais par un rejeu.** Les états sont produits une fois, à
   `make db-e2e`, et chaque parcours reprend le sien par le mécanisme déjà livré (`?sequence=N`
   pour lire, `POST /rollback` pour agir). L'alternative — un global-setup Playwright qui
   rejouerait les scénarios par HTTP à chaque passage — est **écartée** : elle ferait payer la
   production à chaque `make js-e2e`, ce qui est le contraire de l'objectif.

3. **Une partie pré-jouée porte PLUSIEURS états nommés, et un test nomme celui qu'il veut.** Un
   scénario n'est pas « une partie = un état » : c'est **un** déroulé qui traverse plusieurs
   moments utiles (Mulligan franchi → Main Phase avec runes → unité à un battlefield → …) et pose
   un **checkpoint nommé** à chacun. Le manifeste mappe des noms d'état vers `(session, séquence)`,
   pas des scénarios vers des sessions.

## Le principe — pourquoi ce n'est PAS le « état fabriqué » que la doctrine refuse

L'en-tête de `tests/js/e2e/_game.js` dit : « Aucun raccourci de base de données, aucun état
fabriqué — un test qui monterait un plateau à la main éprouverait un plateau que personne ne
joue. » Cette doctrine **tient entière**, et c'est le critère de tout ce qui suit :

- la production ne fabrique **aucun** état. Elle monte par `GameSessionService` (le même service
  que `POST /api/sessions` et `riftbound:game:init` — le point de la stratégie du projet) et
  déroule par `GameSessionPlayService::advance()` / `apply()` — les **mêmes** méthodes que les
  contrôleurs `/advance` et `/action` appellent. Chaque état d'un plateau pré-monté est un
  snapshot que le **moteur** a écrit en jouant un pas réel, graine fixée. Ce qui change est
  **quand** la partie se joue (à `db-e2e`), jamais **comment** ;
- ce qui reste interdit, mot pour mot : écrire un snapshot à la main, un `INSERT` SQL, un
  scénario qui « poserait » des cartes sans les jouer. Le jour où un état voulu n'est pas
  atteignable en jouant, c'est un manque du **moteur** à instruire, pas une fixture à écrire ;
- pas de seconde façon de jouer un pas. Le refus du « second runner à corpus »
  (`.agent/moteur.md`, task-07) n'est pas entamé : la commande de production n'est pas un runner,
  c'est un **appelant de plus** du service unique — exactement ce que `riftbound:game:init` est
  déjà pour le montage.

## Le mécanisme

### Les scénarios — des fichiers suivis, un déroulé déclaré, des checkpoints affirmés

`tests/js/e2e/scenarios/{slug}.json`, suivis dans git, à côté de leurs lecteurs. Un scénario
déclare :

- le montage : les decks **par nom** (comme `_game.js`), les sièges (`human` porte le compte des
  fixtures qui le tiendra — voir plus bas), la graine, et le `matchId` implicite
  `e2e:stage:{slug}` (le préfixe `e2e:` de la task-17, avec un segment qui dit le producteur) ;
- le déroulé : une liste ordonnée de pas — `{"advance": N}` (N pas de moteur, ce que le bouton
  « Tour suivant » demande en boucle) et `{"act": {"seat": i, "action": "play:…"}}` (un geste,
  par l'identifiant canonique que le front compose) ;
- les checkpoints : `{"checkpoint": {"name": "…", "expect": {…}}}` insérés dans le déroulé. Le
  bloc `expect` (le `kind` d'`awaiting`, le tour, le siège attendu…) est **affirmé à la
  production** : un changement de moteur qui déplace la partie fait échouer `db-e2e` bruyamment,
  au lieu de laisser un parcours rougir plus tard sur un état qui n'est plus celui que son nom
  promet. C'est la discipline « confrontable avant d'être juste » appliquée aux scénarios.

**Un scénario est court par construction** : il vise un milieu de partie, jamais une fin — la fin
appartient au parcours long, qui reste. La production s'ajoute au 7,6 s de `db-e2e` et **se
mesure** ; un scénario dont la production coûte des minutes est un scénario mal découpé.

### La commande — générique, idempotente, et elle affirme ce qu'elle produit

`app:e2e:stage` (Core, comme `app:deck:baseline` : aucun jeu nommé — les decks se résolvent par
la table, les actions sont des identifiants opaques appliqués par le service, le plugin valide
comme il valide déjà). Elle :

- lit les scénarios, **saute** ceux dont le `matchId` existe déjà avec la même empreinte de
  contenu (idempotence, même contrat que `decks:import`), et **refuse** un `matchId` existant
  dont l'empreinte diffère — le message dit `make db-e2e`, parce qu'une partie déjà jouée ne se
  rejoue pas par-dessus ;
- monte, déroule, affirme chaque checkpoint, et écrit le **manifeste**
  `var/e2e-stage.json` : `{nom d'état: {sessionId, sequence, seatIndex}}` — des identifiants et
  des rangs, rien d'autre. Même contrat que `var/cardast-run.json` : le lecteur lit une
  production, il ne recalcule rien ;
- n'est câblée que dans `db-e2e` (huitième ligne, sous `E2E_DATABASE_URL`) et dans une cible
  `make e2e-stage` pour itérer sur un scénario sans reconstruire — le garde anti-base-de-dev de
  `db-e2e` couvre le chemin `make`, et la commande ne détruit rien où qu'elle tourne.

### Le siège humain d'un scénario porte le compte des fixtures — décision, avec sa raison

`routing.md` écrit « le joueur ne s'envoie pas », et cette règle ne bouge pas : elle garde le
chemin **HTTP**, où un client pourrait mentir. Une commande locale exécutant un fichier suivi est
l'opérateur, pas un client — c'est la confiance que `--seat2=cpu:keep` a déjà. Or le `POST
/rollback` d'un parcours exige un compte **et un siège** (sauf partie sans siège humain), et
`auth.setup.js` connecte `player@blackwall.local` : un scénario à siège humain doit donc pouvoir
nommer ce compte, sinon son plateau serait regardable et jamais jouable. Le scénario porte
`"user": "player"`, résolu contre `fixtures/user.yaml` à la production — et un compte inconnu
échoue pendant qu'on lit encore la ligne de commande, comme les `behaviour` de `game:init`.

Les scénarios **sans** siège humain (états d'observation CPU vs CPU) restent manipulables par
tout compte connecté — l'exception de `/advance` et du rollback, mot pour mot, et c'est la partie
de mesure qu'on ne pourrait pas dérouler autrement.

### Le helper — deux portes, parce que lire et agir ne demandent pas la même chose

Dans `_game.js`, avec les autres repères partagés :

- **lire un état** : `stagedState(name)` lit le manifeste et ouvre `/sessions/{id}` sur
  `?sequence=N` — aucune écriture, aucun rollback, la porte des parcours qui n'affirment qu'un
  rendu ;
- **agir depuis un état** : `resumeStaged(name)` commence par `POST /rollback` vers la séquence
  nommée. Le `409 ALREADY_AT_TARGET` du premier passage après `db-e2e` (la partie est encore
  exactement là) se traite comme « déjà en place », pas comme un échec — c'est le seul cas où ce
  `409` est une bonne nouvelle, et le helper est le seul endroit qui ait le droit de le dire.

Le hasard reprend à l'identique après un rollback (le compteur d'occurrences voyage dans le
payload), donc deux passages qui reprennent le même état et jouent les mêmes gestes voient la
même partie — c'est ce qui rend un parcours sur plateau pré-monté aussi déterministe qu'un
parcours qui monte le sien.

### La contrainte de concurrence — vraie aujourd'hui par construction, à surveiller

`playwright.config.js` impose `workers: 1, fullyParallel: false` : la suite est sérielle, donc
plusieurs fichiers peuvent reprendre des états de la **même** session sans se marcher dessus —
chaque test rollback vers son point avant d'agir. **Cette sûreté est une propriété de la
configuration, pas du mécanisme** : le jour où `workers` monte, un état partagé entre deux
fichiers devient une course, et il faudra soit épingler chaque état à un fichier, soit dupliquer
les sessions par scénario. Une phrase le dit dans le commentaire de `workers:` le jour de la
livraison, pour que ce jour-là ne l'apprenne pas en rougissant par intermittence.

## Ce que la task AMENDE, nommément — deux textes, dans le même commit

- **le commentaire de `js-e2e` dans le Makefile** : « un parcours qui lit une partie qu'il n'a
  pas créée lirait déjà celle d'un autre parcours » devient « …la partie d'un autre
  **parcours** » avec l'exception nommée : les parties `e2e:stage:` sont produites par `db-e2e`
  et faites pour être lues — le pendant exact des listes de decks que `db-e2e` importe déjà pour
  que les parcours les résolvent par leur nom ;
- **l'en-tête de `_game.js`** : « `POST /api/sessions` pour monter, `/sessions/{id}` pour
  regarder, et rien d'autre » gagne sa troisième porte — « ou un état nommé du manifeste, produit
  par le même moteur à `db-e2e` » — avec le renvoi vers ce document pour la défense doctrinale.

Amender en silence serait le défaut que ces deux textes existent pour empêcher.

## Périmètre — le mécanisme, UN scénario témoin, et rien d'avance

La task livre la commande, le manifeste, les deux helpers, les deux amendements, et **un seul
scénario** : `main-phase-runes` — Mulligan franchi, Main Phase du siège humain (`player`), runes
en Base — c'est-à-dire l'état que `resumeUntilOwnMainPhase()` atteint aujourd'hui en le jouant.
Il est témoin parce qu'il a déjà des consommateurs potentiels (les parcours de runes, 28 et
36 s) et que son `expect` est trivial à affirmer (`awaiting: discretionary`, le bon siège).

**Les scénarios des tranches 6, 7 et 8 arrivent AVEC leur tranche**, jamais avant — écrire
d'avance un scénario « Showdown ouvrable » pour une tranche qui n'existe pas produirait le code
mort que la reprise du plateau a précisément retiré (`_game.js` le dit de `graspableCard()`).

**La migration des parcours existants n'est pas dans la task.** Rebrancher les parcours de runes
sur le témoin est une décision **par parcours, sur une mesure** (le coût se mesure parcours par
parcours, jamais au total du fichier — CLAUDE.md) ; le témoin rend la comparaison possible, la
task ne l'impose pas.

## La recette

1. `make db-e2e` produit le témoin, affirme son checkpoint, écrit le manifeste, et son coût
   **est mesuré et écrit ici** (attendu : quelques secondes de plus sur les 7,6 s) ;
2. un parcours témoin neuf consomme `main-phase-runes` par `resumeStaged()`, tape une rune, lit
   le compteur — puis **repasse au vert à un second `make js-e2e` sans reconstruction** : c'est
   la preuve de la reprise, et elle est le point de la task ;
3. relancer `app:e2e:stage` sans reconstruction rend « 1 sauté » ; modifier le scénario sans
   reconstruire rend le refus qui dit `make db-e2e` ;
4. `make test`, `make js` inchangés ; le parcours long inchangé, mêmes relances jusqu'au même
   tour à graine égale ;
5. aucun `DELETE` nulle part — la production ajoute des parties et des états, comme tout le
   reste.

## Écarté nommément

- **l'élagage** : rien ne change de la task-08, un plateau pré-monté qui a servi cent passages
  garde ses cent reprises rollback en base — c'est de l'historique dans une base dédiée, et le
  jour où ça coûte, la question se rouvre sur un coût mesuré, comme la task-08 l'écrit ;
- **un endpoint de clonage de session** : le rollback fait le travail sans route neuve ;
- **le rejeu à chaque passage** (global-setup HTTP) : écarté par le ⚖️ n°2, coût par passage ;
- **les scénarios des tranches 7-8 d'avance**, et tout état de fin de partie : le parcours long
  possède la fin ;
- **`workers > 1`** : hors périmètre, la contrainte est écrite là où elle se relira ;
- **raccourcir le parcours long** : le ⚖️ n°1 le garde entier, et un plateau pré-monté qui le
  « raccourcirait » lui retirerait précisément ce qu'il prouve.
