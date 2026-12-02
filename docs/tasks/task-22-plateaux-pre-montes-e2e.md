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

   > **AMENDÉ le 2026-08-21 (Raulnet, sur un coût constaté — le contrat même des ⚖️ de ce
   > dépôt).** Le premier passage complet post-livraison a mesuré **13,7 min, dont 8,5 pour la
   > seule partie complète**, et la décision est tombée en le lisant : « on ne devrait pas avoir à
   > lancer une partie complète à chaque modif ». Le parcours long ne bouge pas d'une ligne, il
   > change de **cible** : `make js-e2e` (le geste de boucle) l'exclut par le tag `@long`,
   > `make js-e2e-full` (le signal d'avant-merge) reste le seul à le jouer — le découpage de
   > `make test SUITE=` contre `make test`, appliqué à l'e2e. Ce que ça coûte est dit : « js-e2e
   > vert » ne prouve plus qu'une partie se termine dans un navigateur ; le `full` fait foi à
   > chaque recette de tranche.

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

**One Piece n'a plus de plateau pré-monté depuis la task-242** : ses deux scénarios sont devenus des parties de
fixture enregistrées dans le dépôt, que `make db-e2e` recopie une fois par worker sans les rejouer
([task-242](task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md#tranche-1-livree)) ; ce
dossier et `app:e2e:stage` ne portent plus que Riftbound, inchangé.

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

---

## Livrée — 2026-08-20

Le mécanisme, le scénario témoin, les deux helpers, les deux amendements et le parcours témoin. Les
trois ⚖️ sont tenus à la lettre : le parcours long n'a pas été touché, la reprise passe par
`POST /rollback` et jamais par un rejeu, et le manifeste mappe des **noms d'état** vers
`(session, séquence, siège)`.

### Ce qui est écrit

| Fichier | Ce qu'il porte |
|---|---|
| `src/Command/StageE2eScenariosCommand.php` | `app:e2e:stage` — Core, aucun jeu nommé, préfixe `app:` comme `app:deck:baseline` |
| `src/Core/Session/Stage/StagedScenario.php` | la déclaration lue d'un fichier, son empreinte de contenu, son `matchId` et son étiquette de siège |
| `src/Core/Session/Stage/ScenarioStager.php` | le montage et le déroulé, par `GameSessionService` et `GameSessionPlayService` **et rien d'autre** |
| `src/Core/Session/Stage/StageManifest.php` | `var/e2e-stage.json` — deux blocs, `scenarios` pour la production, `states` pour les parcours |
| `src/Core/Session/Stage/StagedRun.php`, `StagingRefusedException.php` | ce qu'une production rend, et les quatre refus |
| `src/Repository/GameSessionRepository.php` | `findOneBySeatDisplayName()` — voir « [l'identité d'une partie](#identite) » |
| `tests/js/e2e/scenarios/main-phase-runes.json` | le scénario témoin, suivi dans git |
| `tests/js/e2e/_game.js` | `stagedState()`, `resumeStaged()`, et l'en-tête amendé (troisième porte) |
| `tests/js/e2e/session-staged.spec.js` | le parcours témoin — lire un état, reprendre un état, taper une rune |
| `tests/Core/Session/StageE2eScenariosCommandTest.php` | les quatre issues de la commande, sur la base de test |
| `Makefile` | huitième ligne de `db-e2e`, cible `e2e-stage`, commentaire `js-e2e` amendé |
| `tests/js/playwright.config.js` | la phrase sur `workers: 1` dont dépend la sûreté du partage d'états |

### Les mesures

| Quoi | Valeur |
|---|---|
| production du témoin (base jetable, `docker compose exec` compris) | **0,565 s** |
| pas joués pour l'atteindre | **20** |
| ce que la partie laisse en base | 21 snapshots, 6 décisions, 1 session, 2 sièges |
| ce qu'un parcours de runes paie aujourd'hui pour le même endroit | 28 à 36 s (CLAUDE.md) |
| `make test` | 1 536 → **1 540** tests, 34 110 → **34 134** assertions, vert |
| suites | engine 756 → **760**, cardast 195, deck 497, core 88 — somme = total = 1 540 |
| `phpstan` | muet, baseline **inchangée** (aucune ligne ajoutée) |
| `cs-check` | 0 fichier sur 599 |
| syntaxe JS des trois fichiers touchés | OK (`--input-type=module`, la technique de `js-check`) |
| `public/js/` | **aucune ligne** — `js-check` et `js-test` sont indemnes par construction |

### Trois choses trouvées en écrivant

<a id="identite"></a>
**1. Le Core ne peut pas demander « existe-t-il une partie de ce `matchId` ? ».** Le cadrage
suppose cette question résolue ; elle ne l'est pas, et la découverte a décidé de la forme de
l'idempotence. `matchId` ne vit **que** dans le payload d'état — `Boardgame::$matchId`, un champ
que seul le plugin sait lire —, et il n'existe aucune colonne `match_id` sur `game_sessions`. Le
seul repère que le Core possède est `game_session_seats.display_name`, où l'étiquetage est déjà la
discipline de l'e2e (`_game.js` `#etiquetage`).

Un siège d'un plateau pré-monté s'appelle donc `e2e:stage:{slug} {position}` : **la forme
lisible-du-Core du `matchId`**, et les deux portent la même chaîne pour qu'une lecture de l'un
vérifie l'autre. L'alternative — une colonne `match_id` — serait une migration, un champ dupliqué
avec le payload, et deux vérités à tenir d'accord pour aucune question de plus. Elle reste **nommée**
pour le jour où une autre lecture la demanderait.

Conséquence sur l'idempotence : le manifeste n'est **jamais** l'autorité seul (il survit à
`db-e2e`, qui détruit la base), et la base ne dit pas quelle empreinte a produit la partie. Les
deux sont donc confrontés, ce qui donne quatre cas et non trois — le quatrième étant « une partie
étiquetée que le manifeste ne connaît pas », traité comme un refus pour la raison qui refuse déjà
un rejeu : produire à côté d'elle laisserait **deux** parties portant la même étiquette, dont le
manifeste ne nommerait qu'une.

<a id="sequence-non-rendue"></a>
**2. La vue de partie n'a aucun lecteur de `?sequence=`, et `stagedState()` a dû le dire.** Le
cadrage écrit « ouvre `/sessions/{id}` en lecture, `?sequence=N` si besoin » ; la route le sert
bel et bien (`GET /api/sessions/{id}/state?sequence=N`), mais `public/js/session/main.js` appelle
`GET /state` **sans rang** et rend toujours le dernier état. Un `page.goto('/sessions/1?sequence=20')`
aurait donc affiché autre chose que ce que son nom promet — silencieusement, ce qui est le pire
des deux.

Le helper rend donc **deux étages** et le dit : `projection` est l'état nommé (lu par l'API à son
rang, exact à tout moment), l'écran est l'état courant (qui coïncide au premier passage et après
tout `resumeStaged()`). **Ce qui le débloquerait est nommé** : un lecteur de `?sequence=` dans la
vue, qui rendrait un état antérieur en lecture seule — la route est prête, c'est le front qui ne
demande pas. C'est une remontée pour `.agent/plateau.md` le jour où la tranche 8 (le retour arrière
et le journal) reprendra cet écran.

**3. Un checkpoint a servi avant même d'être en production.** Les tests PHP montent leurs propres
listes minimales (`make db-test` n'importe pas de decks), et le premier passage a échoué en
disant : `awaiting.kind vaut "showdown", attendu "discretionary"`. Sur ces listes-là, le tour du
siège humain s'ouvre sur un **Showdown** et non sur une Main Phase nue. Rien d'autre du dispositif
ne l'aurait dit, et c'est exactement le service que le ⚖️ attend d'un `expect` : un état qui n'est
pas celui qu'on croit se déclare **au moment où on le produit**. Les tests affirment donc désormais
le **siège attendu** (`awaiting.seat`), vrai des deux issues, là où le scénario témoin — qui joue
des listes réelles — garde son `awaiting.kind: discretionary`.

### Ce qui n'a pas eu à être écrit

- **aucune route, aucune migration, aucun champ de payload.** Le rollback, `?sequence=N`, les
  snapshots par pas et le déterminisme par opération nommée existaient tous ; la task-22 ne fait
  que les appeler dans cet ordre. C'est ce que le ⚖️ n°2 pariait, et le pari tient ;
- **aucune seconde façon de jouer un pas.** `ScenarioStager` traverse les mêmes deux services que
  les contrôleurs. Le refus du « second runner à corpus » (`.agent/moteur.md`, task-07) n'est pas
  entamé : la famille de scénarios rejouables court **sans base de données** et appelle les actions
  directement, quand celui-ci traverse la persistance de bout en bout ;
- **aucun `RefusalCode`**, aucun vocabulaire de jeu : les refus de cette famille sont des refus de
  **production** et pas des refus de règle, d'où une exception à eux ;
- **aucune ligne de `public/js/`.** Les deux helpers vivent dans `tests/js/e2e/`, et le parcours
  témoin n'exerce que des gestes déjà livrés.

### Un mot de vocabulaire, parce qu'il a été inventé ici

`{"advance": N}` — **N est une borne et non un compte.** La boucle s'arrête dès qu'un pas revient
nul, exactement comme le navigateur (`AdvancedStep` `#un-pas`), et N ne sert qu'à faire échouer au
lieu de tourner. C'est ce qui rend un scénario indépendant de la graine : le premier joueur est
tiré au sort (115), donc « combien de pas avant ma Main Phase » n'a pas de réponse fixe, là où
« jusqu'à ce que le moteur n'ait plus rien à faire seul » en a une.

### Une dépendance nouvelle de `db-e2e`, nommée

`app:e2e:stage` a besoin des **artefacts CardAst et de `InteractionIndex.json`** sur le disque,
tous deux générés et non versionnés : un siège CPU joue le profil `deck_plan`, qui lit le playbook
du deck **puis** vérifie que la liste porte réellement la chaîne nommée — et cette vérification
traverse l'index d'interactions. Sur un clone frais, `make ast-generate` (puis
`riftbound:index:build`) précède donc `make db-e2e`.

Ce n'est pas une exigence de cette task mais celle de **tout siège CPU** ; elle devient simplement
visible à la reconstruction plutôt qu'au premier tour d'une partie, ce qui est un progrès. Le
commentaire de `db-e2e` le dit.

### Ce qui reste à vérifier au merge

- **`make js-e2e` sur `session-staged.spec.js`** : le parcours témoin n'est pas jouable depuis un
  worktree (le serveur de l'e2e sert `/app`, c'est-à-dire l'arbre principal). Sa syntaxe est
  vérifiée par la technique de `js-check`, sa logique est écrite contre des contrats relus ligne à
  ligne — le `409 ALREADY_AT_TARGET` du premier passage est **certain** par construction (la
  production laisse la partie exactement au rang nommé, et le contrôleur refuse `target >= seq`) —
  mais il n'a pas tourné dans un navigateur ;
- **`make db-e2e` réel**, qui produira le témoin dans `black_wall_tcg_e2e` : la production a été
  éprouvée sur une base **jetable** montée par les mêmes étapes (`black_wall_tcg_stage_tmp`), jamais
  sur celle de l'e2e ni sur celle de dev ;
- **le second passage de `js-e2e` sans reconstruction**, qui est la preuve de la reprise et le point
  de la task (recette n°2).

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La vue n'a aucun lecteur de `?sequence=` — déménagé de `.agent/plateau.md`

### La vue n'a aucun lecteur de `?sequence=` — constaté par la task-22 (2026-08-20)

- [ ] **`GET /state?sequence=N` est servi et rien à l'écran ne le demande.** `session/main.js`
      appelle `GET /state` sans rang et rend le dernier état, toujours. La task-22 l'a constaté en
      écrivant `stagedState()` (`tests/js/e2e/_game.js` `#lecture-a-deux-etages`), qui rend donc
      deux étages en le disant : la **projection** au rang nommé, l'**écran** à l'état courant —
      les deux coïncident après une reprise et divergent dès qu'un parcours a joué. Ce qui le
      débloque : un mode **lecture seule** de la vue de partie qui rende un état antérieur — la
      route existe depuis la task-09, seul le front ne la demande pas.

      **RELU AVEC LA TRANCHE 8, ET LAISSÉ DEHORS — ⚖️ n°3 tranché par Raulnet le 2026-08-24.** La
      formule « reprendre plus tôt commence par pouvoir *voir* plus tôt » était jolie et fausse : le
      retour arrière n'a besoin de rien de tout ça, ses cibles sont des **tours** (des rangs et des
      numéros, jamais une carte), la modale confirme, et l'état repris s'affiche à la reprise —
      livré, et sans un lecteur de `?sequence=`. Ce qu'un mode lecture seule coûte réellement est un
      chantier de **rendu entier** : tout l'écran doit accepter un état non courant, gestes éteints,
      attente d'époque — exactement ce que le précédent « elle fait trop de choses » découpe. Il
      viendra seul, ou avec le replay (phase 4).

      **Ce qui a changé de nature au passage** : cette entrée était la moitié « regarder » d'une
      tranche qui livrait la moitié « revenir » ; elle est maintenant une entrée à part entière,
      dont plus aucune tranche n'attend rien.
