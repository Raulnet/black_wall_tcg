# Roadmap de développement

## Jeu de démarrage

Seul **Riftbound** est implémenté dans un premier temps.
L'architecture multi-jeux est en place dès le départ, mais les autres plugins (Magic, Flesh & Blood, Cyberpunk TCG...)
sont des placeholders vides jusqu'à leur développement effectif.

---

## Phase 1 — Fondations (Core + Riftbound)

### 1.1 Initialisation du projet
- [ ] Installation Symfony 8, Doctrine, Messenger, Twig
- [ ] Configuration base de données MySQL 8
- [ ] Structure des répertoires `src/Core/`, `src/Plugin/`, `resources/lua/`
- [ ] Fichiers `.agent/` et `CLAUDE.md` en place

### 1.2 Domaine Game et Card
- [ ] Entité `Game` + migration
- [ ] Entité `CardSet` + migration
- [ ] Entité abstraite `Card` (CTI Doctrine, discriminateur `game_type`)
- [ ] Entité `CardRiftbound extends Card` avec ses attributs spécifiques
- [ ] Entité `CardEffect`
- [ ] Entité `CardCombo`
- [ ] Fixtures : une ligne `games` pour Riftbound, un premier set, quelques cartes

### 1.3 Domaine Deck
- [ ] Entité `Deck`, `DeckCard`, `DeckProfile`
- [ ] Interface `DeckAnalyzerInterface`
- [ ] Implémentation `RiftboundDeckAnalyzer` (archétype, vitesse, courbe de mana, combos détectées)
- [ ] Déclenchement automatique du `DeckAnalyzer` à la création/modification du deck (event Symfony)
- [ ] Controller Twig + shell deck builder
- [ ] API `GET /api/deck/{id}/profile`

### 1.5 Browser de cartes
- [ ] `CardController` (Twig) — shell du browser
- [ ] API `GET /api/cards/{gameSlug}` — liste paginée et filtrée
- [ ] API `GET /api/cards/{gameSlug}/filters` — filtres disponibles par jeu (générés par le plugin)
- [ ] Ajout d'une méthode `getFilterableAttributes(): array` dans `GameRulesInterface` (ou une interface dédiée `CardBrowserInterface`)
- [ ] Implémentation `RiftboundCardBrowser` — retourne les filtres Riftbound
- [ ] JS : construction dynamique des filtres, appels async, pagination

### 1.4 Domaine User
- [ ] Entité `User`, authentification Symfony Security
- [ ] Pages login/register

---

## Phase 2 — Moteur de jeu Riftbound

### 2.1 Contrats et plugin
- [ ] Interfaces `GameRulesInterface`, `AiStrategyInterface`, `CardScorerInterface`, `StateSerializerInterface`
- [ ] Implémentation `RiftboundRules` (règles de base, actions valides, fin de partie)
- [ ] `RiftboundPlugin` comme point d'entrée

### 2.2 Session et snapshots
- [ ] Entité `GameSession`, `GameSnapshot`, `AiDecisionLog`
- [ ] Service `StateSerializer` — sérialisation/désérialisation complète de l'état
- [ ] Prise de snapshot à chaque tour
- [ ] Controller Twig + shell de partie
- [ ] API `POST /api/session`, `GET /api/session/{id}/state`

### 2.3 Actions joueur
- [ ] API `POST /api/session/{id}/action`
- [ ] Validation des actions via `RiftboundRules`
- [ ] Résolution des effets PHP de base (dégâts, soin, pioche...)
- [ ] JS : chargement async de l'état, soumission des actions

---

## Phase 3 — IA Riftbound

### 3.1 Heuristiques et profils
- [ ] Entité `AiProfile`, `HeuristicWeight`
- [ ] Fixtures : profils agressif, défensif, midrange, combo
- [ ] Fixtures : poids heuristiques initiaux pour les cartes Riftbound

### 3.2 BehaviorTree
- [ ] `NodeInterface`, `SelectorNode`, `SequenceNode`, `ConditionNode`, `ActionNode`
- [ ] `BehaviorTreeRunner`
- [ ] Arbre de comportement Riftbound (coup létal → défense critique → combo → archétype → défaut)

### 3.3 Scoring et décision
- [ ] `CardScorer` — calcul de valeur contextuelle (phase × board × combo × profil)
- [ ] `ActionEvaluator` — évaluation de toutes les actions possibles
- [ ] `RiftboundCardScorer` — implémentation spécifique
- [ ] `DecisionLogger` — production des `AiDecisionLog`
- [ ] `AiEngine` — point d'entrée, orchestre BehaviorTree + Scorer + Logger

### 3.4 Scripting Lua
- [ ] `LuaSanitizer` — validation liste noire
- [ ] `LuaScriptLoader` — chargement et cache des scripts
- [ ] `GameContext` — fonctions exposées aux scripts Lua
- [ ] Premiers scripts Lua pour les cartes Riftbound à effets custom

---

## Phase 4 — Replay et analyse

- [ ] `ReplayEngine` — rechargement d'un snapshot
- [ ] API `GET /api/replay/{snapshotId}`, `POST /api/replay/{snapshotId}/what-if`
- [ ] Controller Twig + shell d'analyse de partie
- [ ] API `GET /api/session/{id}/decisions` — logs décisionnels IA
- [ ] Interface joueur : visualisation tour par tour, comparaison décisions IA vs joueur

---

## Phase 5 — Optimiseur génétique

- [ ] Entité `OptimizerRun`, `HeuristicSnapshot`
- [ ] `GameSimulator` — simulation de N parties entre deux instances IA (effets PHP, sans Lua)
- [ ] `GeneticOptimizer` — algorithme évolutionnaire sur les `HeuristicWeight`
- [ ] `WeightUpdater` — application des nouveaux poids en base
- [ ] `RunOptimizerMessage` + `RunOptimizerHandler` (Symfony Messenger)
- [ ] Commande Symfony pour lancer manuellement un run d'optimisation

---

## Phase 6 — Ajout des jeux suivants

> À commencer uniquement quand Riftbound est stable et testé.

- [ ] Plugin Magic (entité `CardMagic`, règles pile/priorité, IA dédiée)
- [ ] Plugin Flesh & Blood (entité `CardFleshAndBlood`, système de pitch, chaîne d'actions)
- [ ] Plugin Cyberpunk TCG
- [ ] Autres jeux selon priorité

---

## Mis de côté — nommé, pas oublié

Ce que la conception a décrit et que le code **n'implémente délibérément pas**, parce que rien ne
le produirait encore. Écarter est permis, écarter en silence ne l'est pas : c'est la règle que
`document/deck-analyse/limits.md#mecaniques-ecartees` applique aux mécaniques et que cette section
applique au moteur de partie. Chaque ligne porte **ce qui la débloquerait**, pour qu'on sache la
reprendre plutôt qu'avoir à la redécouvrir.

### Cycle de vie de partie (`SessionStatus` + workflow, `docs/getdesign.md` §12.12)

| Écarté | Pourquoi | Ce qui le débloque |
|---|---|---|
| Place `draft` | Rien ne crée de session avant son montage : `RiftboundStartGameSession` écrit la session **et** le snapshot 0 dans le même geste, et `POST /api/sessions` la crée complète. | Un écran de création en plusieurs étapes qui persiste avant que les sièges soient arrêtés. |
| Place `abandoned` | Aucune route, aucun bouton n'abandonne une partie. Une place que rien n'atteint est un état inatteignable de plus dans le `match` de chaque appelant. | Un `POST /api/sessions/{id}/abandon`, ou une purge des parties humaines jamais reprises. |

> **`winnerIndex` et `conclude` ne sont plus écartés.** Le moteur de tour les a débloqués, et par
> un chemin qu'on n'attendait pas : sans combat, aucun battlefield ne change de mains, donc la 469.2
> (Hold) n'accordait jamais rien et les points avaient **une seule source**, la 431.2.c —
> l'adversaire gagne un point à chaque Burn Out. Un deck s'épuisait vers le tour 35, les burn out
> s'enchaînaient, et la 472 était atteinte pour de bon.
>
> **Ce paragraphe décrit un moteur qui n'existe plus, et il est gardé pour ça.** Le Combat (task-06)
> puis la politique de Main Phase (task-07) ont inversé la mesure : sur 30 parties CPU vs CPU,
> **0 % finissent par Burn Out** et 100 % par les points — un Conquer suivi de six ou sept Hold. La
> mesure à jour est plus bas, sous « Structure du tour ». Ce qui n'a pas bougé est la conclusion :
> c'est une fin de partie réelle, pas une fin plausible.

> Le renommage `in_progress` → `playing` que la maquette propose est **refusé**, pas écarté : il
> casserait les lignes existantes et l'index `(game_id, status)` pour un synonyme.

> **La machine a QUATRE transitions et non deux depuis le 2026-08-15**, et l'ajout n'a pas ouvert de
> place : `rewind_to_setup` et `rewind_to_play` ramènent une partie sur le statut qu'un **état
> repris** implique (`POST /api/sessions/{id}/rollback`). Elles ne vont que vers l'arrière —
> `begin_play` et `conclude` gardent le monopole des règles 118 et 472, sans quoi il existerait une
> seconde façon de gagner — et elles sont gardées par les **mêmes** questions que ces deux-là, lues à
> l'envers : « ce qui bloque la 118 » *est* la définition d'un état de montage. Le retour arrière
> n'ajoute donc **aucune** méthode à `GameSessionLifecycleInterface`, et un second jeu l'aura sans
> écrire une ligne — ce qui est le premier geste de partie dont on puisse le dire.

### Contrat d'état pour le front (`awaiting.kind`, §12.12)

Le vocabulaire est **fermé et complet côté design** — c'est ce qui empêche d'inventer un dixième
`kind` en passant. Côté moteur, quatre valeurs ont un producteur :

- [x] `mulligan` (117) et `none` — la tranche verticale de la règle 117
- [x] `discretionary` (410.1) — la Main Phase attend le joueur actif, et sa liste **s'est allongée
      par le bas** comme annoncé : la 305 (ne rien faire, finir la phase), plus les deux capacités
      de la 164.2 que porte toute rune de base — l'épuiser pour 1 Energy (164.2.a), la recycler au
      fond du Rune Deck pour 1 Power de son domaine (164.2.b, 416.1.b) — et depuis la task-03
      **jouer une carte** (353) : le coût (444) et la Chain (325) sont écrits, et une unité sans
      capacité va jusqu'au bout sans exécuteur d'effets, sa résolution étant « elle entre sur le
      Board » (359.2.c).

      **Pourquoi les runes ont pu passer les premières, et ce que ça ne prouve pas.** Une capacité
      `[Add]` se résout dès qu'elle est finalisée et **ne laisse passer ni Priority ni Focus**
      (429.2, 429.2.a, 400.2, 337.2) — le corpus le rappelle sur les cartes elles-mêmes
      (`Seal of Discord` : « Abilities that add resources can't be reacted to »). C'est donc la
      seule famille qu'un moteur sans chaîne joue **exactement** comme le règlement l'écrit, et
      pas un aperçu de ce que les autres coûteront. 429.2.b marque la frontière : un **sort** qui
      ajoute des ressources, lui, reste sur la chaîne.
- [x] `pay` (444) — **producteur écrit par la task-03.** Quand le Rune Pool ne couvre pas le Total
      Cost, la carte reste un **Pending Chain Item**, l'état est Closed (354.1) et son contrôleur
      doit le payer. C'est une Decision Request et **pas** une fenêtre : personne d'autre ne peut
      agir, et le siège attendu l'est par un DEVOIR (337.1) et non par Priority, que personne ne
      détient pendant une finalisation (312.1.b). Quand le pool couvre, le moteur paie **sans
      insérer de pas** — il n'y a rien à demander.

      **Le critère était « une seule façon de payer » jusqu'au 2026-08-18**, et c'en était un
      mauvais : une carte à 1 Energy devant une seule rune prête était jouée **en épuisant cette
      rune**, sans que le joueur l'ait cliquée. C'est un choix pré-fait par le serveur, exactement
      ce que le ⚖️ de 5.1 refuse — la sous-tranche 5.1.3 l'a aligné sur celui du tap, « le pool
      couvre » (`RiftboundPlayCardAction` `#pool-et-pas-le-nombre`). Ce que ça coûte est **un pas de
      plus pour un joueur qui pose sans avoir tapé**, et rien pour une machine, qui tape avant de
      poser depuis 5.1.1.

      > **Le chemin HUMAIN répond désormais par les runes, et pas seulement par un rang
      > (2026-08-17, sous-tranche 5.1.2 de la task-19).** La 444.2.c le dit mot pour mot — « *Players
      > may activate abilities that Add resources with the Reaction keyword at any time that they are
      > instructed to Pay resources* » — et les deux capacités de la 164.2 portent `[Reaction]`, donc
      > la règle les vise nommément (357.1.a le redit du côté de l'étape 4). Un joueur qui a posé
      > trop tôt **tape ses runes**, comme un siège CPU depuis 5.1.1 ; l'attente `pay` offre donc les
      > `add:*` du contrôleur de l'item — **et à lui seul**, la 312.1.b n'accordant Priority à
      > personne pendant une finalisation.
      >
      > **Le play s'achève dans le pas du tap** dès que le Rune Pool couvre le coût : le joueur a
      > déclaré en posant, payer est l'achèvement, et le refus de payer a sa propre porte (444.2.a
      > → 358). Le critère est « le pool couvre » et jamais « il ne reste qu'une
      > façon » — dépenser une rune que le joueur n'a pas cliquée serait le contraire de la séquence
      > décidée.
      >
      > **`pay:{n}` A DISPARU (2026-08-18, sous-tranche 5.1.3)**, et l'attente sert à la place **ce
      > qui reste à payer** : `awaiting.detail` porte `{energy, power}` — le Total Cost moins le
      > pool, borné à 0, les domaines à 0 absents — et **jamais** une façon de le payer. Un rang
      > était une combinaison de runes que le serveur composait pour que le navigateur en rejoue
      > une ; il n'y a donc plus qu'une porte, ce qui est ce que le contrôle des deux issues sur un
      > **sort** avait vérifié avant de disparaître avec l'une d'elles.
      >
      > **La forme du `detail` est fermée aujourd'hui et ouverte demain** : elle ne nomme ni rune ni
      > option, donc la 357.2 (« *any non-standard Cost … in any order* ») posera un `discard` ou un
      > `kill` de coût additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi. Un
      > test verrouille les deux clefs exactement, et `Brazen Buccaneer` (ogn-002-298) borne la
      > forme par un test **daté** : elle reste refusée sous `additional_cost`, et le refus dit ce
      > que sa jouabilité demandera — décider le coût additionnel (356.2) **avant** de servir le
      > reste-à-payer, la 356 étant l'étape 3 et la 357 l'étape 4.
      >
      > **ET L'ATTENTE A DÉSORMAIS DEUX SORTIES (2026-08-19, sous-tranche 5.1.5)** : payer, ou
      > **reprendre**. La 444.2 dit « *may* », donc y renoncer est un droit, et la 444.2.a en fait
      > une reprise de l'acte de jouer — « *will cause the act of playing the card … to be undone* »,
      > que la 358.5 achève : « *the actions taken in this process are undone* ». La Command
      > `unplay:{instance}` la porte, offerte au seul contrôleur de l'item Pending (337.1, 312.1.b),
      > avec sa règle propre — la 444.2.a autorise à renoncer, la 444.2.c à taper, et les confondre
      > ferait de renoncer une façon de payer.
      >
      > **La carte revient à `origin`** (la main ou la Champion Zone — c'est ce pour quoi 5.1.4 avait
      > écrit le champ), les `choices` partent avec l'item, et **ce qui a été posé au-dessus part
      > avec elle** : un déclenchement né de cette pose (419.1) ne peut pas rester, sans quoi
      > reposer et reprendre en boucle piocherait à l'infini. Aucun événement n'est émis — la carte
      > *a été* jouée puis l'acte défait, et c'est le journal qui le raconte. **Le GESTE qui
      > l'emprunte existe depuis la sous-tranche 5.3** (2026-08-19) : la carte Pending est rendue
      > dans l'hôte Chain, et deux clics droits — armer, puis confirmer — envoient la Command.
      >
      > **⚖️ tranché (Raulnet) — reviennent les runes dont le produit est ENCORE dans le pool**,
      > jamais « celles tapées depuis la pose » : rien n'est daté sur l'item, le schéma reste 1.14, et
      > la garde est la ressource (`AddAbilities` `#undo`). Ce que ça coûte est dit et accepté — une
      > rune tapée avant la pose pour rien revient aussi, une rune dont l'Energy a servi ne revient
      > pas. L'option B (dater les taps) reste **nommée** pour le jour où une mesure montrerait que A
      > trompe un joueur.
      >
      > **Une machine ne l'emprunte jamais** : elle tape avant de poser depuis 5.1.1, donc rien ne
      > l'amène devant une carte qu'elle ne veut plus. **Écarté nommément** : la reprise sous
      > l'attente `target` (355.5) — aucune règle ne l'offre, la 444.2.a parle de payer.
- [x] `reaction` (309.1.a) — **producteur écrit par la task-04, tranche 1.** Un **sort** finalisé
      *lingers* sur la Chain (359.3) et la 359.3.c ouvre la fenêtre : chaque siège passe Priority à
      son tour (338.1.b, 339.2), chaque passe est un pas et une décision consignée, et quand tous
      ont passé la Chain résout (339.1, 340) — un pas de moteur, sans journal, puisque personne n'a
      choisi. Les deux moitiés du contrat task-07 sont là : le chemin humain (`chain:pass_priority`
      dans `legalActions`) et la politique CPU **`pass_always`**, dont le nom est un aveu et non une
      stratégie (`PassAlwaysPolicy` `#aveu`).

      **L'écart nommé de cette valeur est FERMÉ (task-12, tranche 1, 2026-08-14) : la 338.1 offre
      enfin ses DEUX gestes.** Jouer une carte `[Reaction]` dans la fenêtre (338.1.a, 813.1.c.1) est
      écrit, et `Premonition` comme `Consult the Past` sont jouables depuis l'étape Execute.

      **Ce qui manquait n'était ni une règle ni une vue à écrire, mais une ligne à tracer ailleurs**,
      et c'est la découverte de la tranche : `RiftboundMainPhaseView::of()` **n'avait jamais consulté
      la phase**. Elle lit une Base et une main — ce qu'un siège tient, pas un moment du tour — et
      seule sa traduction en actions dépendait de la Main Phase. La « vue de paiement indépendante de
      la phase » que cette entrée réclamait existait donc déjà à moitié sous un nom faux. La classe
      s'appelle `RiftboundSeatOffer` depuis, avec deux couples de méthodes au lieu d'un
      (`legalActions`/`assertLegal` pour la 410.1, `reactionActions`/`assertLegalReaction` pour la
      338.1) et **un seul énumérateur** : la fenêtre *filtre* l'offre par `[Reaction]` au lieu d'en
      construire une seconde, ce qui rend structurellement impossible qu'une carte soit payable en
      Main Phase et pas dans la fenêtre pour une autre raison que le mot-clef.

      Trois conséquences écrites plutôt que subies :

      - **`play:` est le même identifiant dans les deux listes**, parce que c'est le même Process
        of Play : la 338.1.a.4 dit « *following the steps of playing a card* ». Seule la **règle
        citée** change (`338.1.a` au lieu de `353`), ce que la puce `.rb-ruleref` de l'écran affiche.
        La 444 s'applique telle quelle — une Reaction payable de plusieurs façons pose la même
        Decision Request qu'en Main Phase, sans une ligne de plus. **Et la 355.2 aussi, depuis
        qu'elle a un producteur** : les trois fenêtres passent par un seul émetteur, donc une unité
        `[Reaction]` déplie ses Locations comme n'importe quelle autre — ce que la 813.3.a exige
        (« *Playing **Units** with Reaction still has the inherent restrictions* ») ;
      - **`[Reaction]` est le premier mot-clef que le compilateur lise DEUX fois** :
        `RiftboundEffectCompiler` l'**ignore** en compilant (813.3 : « *It is only Permission* ») et
        le **demande** par `isReaction()`. Les deux lectures cohabitent précisément parce qu'une
        permission ne se compile pas ; un test les tient ensemble pour qu'elles ne divergent pas ;
      - **le refus `ActionNotOffered` de la fenêtre a changé de fichier** : il vit maintenant dans
        `RiftboundTurnActions`, avec l'énumération qui le fonde, comme celui de la Main Phase. Un
        site déplacé et non un site de plus — `RefusalCodeTest` le recense.

      **Ce que la fenêtre n'offre toujours pas, nommé** : les **capacités activées** de la 338.1.a,
      faute d'une carte du corpus dont l'artefact en porte une d'exécutable (`unsupported_ability:
      activated`, 162 cartes) ; les exceptions de la 338.1.a.3, qu'aucun effet ne crée ; et la
      seconde moitié de la 338.1.a.2 — « *one that **will have** Reaction when played under
      appropriate circumstances* », c'est-à-dire la 811.6, une carte cachée qui gagne le mot-clef en
      étant jouée depuis sa face cachée. Rien ne peuple la `FacedownZone`, donc ce cas ne peut pas se
      produire ; le jour où il le pourra, il s'ajoutera dans `isReaction()` et non dans un second
      lecteur.
- [x] **Le Smart Pass** (UX §45-46, arbitrage Raulnet du 2026-08-14) — **écrit par la task-12, et il
      ne pouvait pas l'être avant.** Quand la fenêtre s'ouvre sur un siège **humain** dont aucune
      carte `[Reaction]` n'est payable, le moteur passe pour lui : des alternatives vides ne sont pas
      une décision, donc **aucune ligne de `session_decisions`** — un pas avec son snapshot, comme
      une tâche imposée (`.agent/database.md`). Dès qu'UNE réponse existe, l'arrêt est total.

      **La condition de l'arbitrage était l'ordre des deux moitiés, et elle a été tenue** : sans
      l'offre de Reaction ci-dessus, un siège humain n'aurait JAMAIS eu d'autre réponse que PASS et
      le Smart Pass aurait fait disparaître la fenêtre entière — celle que la session 20 a exercée.
      Les deux sont dans le même commit, et deux tests exercent les deux branches sur le même plateau
      à une carte près.

      Trois bornes, écrites parce que chacune est une façon de se tromper :

      - **il ne lit pas « l'état est Closed » mais « la fenêtre est ouverte »** : un item **Pending**
        ferme aussi l'état (354.1) et n'est pas une fenêtre — c'est un DEVOIR (337.1) que son
        contrôleur doit à la 444, et personne n'y détient Priority (312.1.b). Passer là aurait passé
        un droit que personne ne tenait ;
      - **il ne juge aucune réponse.** « La carte est mauvaise donc on passe » serait une stratégie,
        et une stratégie que rien ne mesure est ce que ce chantier refuse d'écrire en passant ;
      - **il ne regarde pas le contrôleur du siège** — ça se lit dans `game_session_seats`, pas sur
        un plateau. Un siège CPU garde son chemin (`PassAlwaysPolicy`) **et sa ligne de journal**,
        dont `alternatives` porte désormais les Reactions qu'il a **déclinées** : le journal peut
        enfin distinguer « il n'avait pas le choix » de « il a choisi de ne rien faire », ce qu'une
        liste à un élément confondait.

      **Écarté nommément** : le mode MANUAL du §46 (V2 — un joueur qui veut voir chaque fenêtre même
      vide), et la fuite d'information du §47 (« continuation instantanée = il n'a rien en main »),
      **sans objet en solo contre un CPU** et à rouvrir le jour d'un PvP, pas avant.
- [x] `showdown` (308.1.a) — **producteur écrit par la task-06, tranche 2.** Un Showdown ouvert
      (341-348) attend le siège qui détient le **Focus**, et lui offre les deux gestes de la 347 :
      jouer une carte à permission `[Action]` ou `[Reaction]` (308.1.a), ou **passer le Focus**.

      **`showdown:pass_focus` est une TROISIÈME passe, et les confondre serait une faute de règle** :
      `pass` finit une phase (305), `chain:pass_priority` rend la parole sur la Chain (339), et
      celle-ci fait tourner le Focus — c'est elle seule que la 347.2.a compte pour fermer la fenêtre.
      Une passe de Priority pendant un Showdown ne le ferme pas.

      Les deux moitiés du contrat task-07 sont là, dans le même commit : le chemin humain
      (`showdown:pass_focus` dans `legalActions`, et `advance()` qui rend `null`) et la politique CPU
      **`pass_focus_always`**, dont le nom est un aveu et non une stratégie (`PassFocusAlwaysPolicy`
      `#aveu`). `GameSessionShowdownTest` exerce les deux sur le **même** montage.

      **Ce que la fenêtre n'offre pas, et c'est mesuré** : aucune carte exécutable du corpus ne porte
      `[Action]`, donc `legalActions` n'y contient que le Pass — y compris pour un humain. Le
      lecteur existe (`RiftboundEffectCompiler::isAction()`, le pendant exact d'`isReaction()`), il
      n'a simplement rien à trouver. Le jour où une `[Action]` deviendra exécutable, c'est aussi ce
      jour-là qu'il faudra étendre le **Smart Pass** (task-12) à cette fenêtre, pour la raison qui
      l'a fait naître dans l'autre.

      **Et `pass_focus_always` est exercée depuis la task-07**, ce que sa propre note attendait : elle
      était écrite « avant que la première politique de Move existe », et cette politique existe.
      Mesuré : 60 Combats sur 30 parties CPU vs CPU, chacun refermé par deux passes de Focus.
- [x] `target` (355.8) — **producteur écrit par la task-16**, et sa place dans le Process of Play
      est la découverte de la tranche : la 355 est l'étape **2**, le Total Cost l'étape 3 et le
      paiement l'étape 4. Choisir une cible vient donc AVANT de payer, et l'attente `target` se lit
      avant `pay` chez les trois lecteurs (projection, chemin humain, chemin CPU).

      **Ce n'est pas un détail d'ordonnancement.** La 356.2.a.2 fait du surcoût de `[Deflect]` un
      **Mandatory Additional Cost**, c'est-à-dire un coût qui dépend de la cible qu'on vient de
      choisir : payer d'abord l'aurait rendu inexprimable pour toujours. L'étape est donc à sa place
      alors même que ce moteur ne sait pas encore l'appliquer, ce qui fera de son arrivée un ajout
      et non une reprise.

      Les deux moitiés dans le même commit : le chemin humain (`target:{rang}:{instance}` dans
      `legalActions`, rejoué par `POST /action`) et la politique CPU **`first_legal_target`**, dont
      le nom est un aveu et non une stratégie (`FirstLegalTargetPolicy` `#aveu`) — elle prend la
      tête d'une liste dont l'ordre est celui du plateau, et **elle vise volontiers une unité
      amie**. C'est la première décision du chantier qui change l'**issue** d'une partie et pas
      seulement sa longueur, donc le nom compte plus qu'ailleurs.

      **Une seule cible légale n'est pas une décision** (355.10.d.2, qui prend soin de préciser que
      la cible en reste une) : le moteur la pose sans insérer de pas, même arbitrage que la 444 à
      solution unique. **Aucune cible légale rend la carte injouable** (355.8) et le refus est pris
      en amont — `RiftboundPlayableCards` ne l'offre pas, code `no_legal_target` pour qui
      contournerait la liste.

      **Ce que la tranche a changé sans qu'on l'ait cherché, et qui vaut d'être lu** : la liste
      jouable a **cessé d'être une fonction du seul corpus**. Un sort ciblé est injouable sur un
      plateau vide et jouable dès qu'une unité s'y trouve, donc « quelles cartes le moteur sait
      jouer » se mesure désormais en deux listes dont la **différence** est la réponse
      (`RiftboundPlayableCardsTest` `#deux-listes`). Et la 355.10.b en fait une dépendante de la
      task-06 : « at a battlefield » est une restriction, donc une unité à la Base ne satisfait pas
      six des sept sorts ouverts — sans `Battlefield::$units`, cette tranche n'aurait presque rien
      débloqué.
- [ ] `order_triggers` (382), `choice` (355.3)

**Pourquoi `reaction` est arrivée avec les sorts et pas avant — à lire une fois pour ne pas le
réimplémenter de travers.** La 337.2 fait résoudre un **Unit** ou un **Gear** *dès sa finalisation* :
les étapes 2 (Execute) et 3 (Pass) de la FEPR sont sautées, personne ne reçoit Priority, et jouer
une unité **est un seul pas**. La 359.2 le dit depuis l'autre bout — « *A Permanent leaves the Chain
and becomes a Game Object* ». La fenêtre appartient aux **sorts**, et c'est pour ça qu'elle n'a pas
pu naître une tranche plus tôt.

**Un défaut que ce producteur a révélé, et qu'il faut ne pas reperdre** :
`RiftboundTurnEngine::outstanding()` lisait « un item est **Pending** » là où la 336 et la 310.2
disent « une **Chain existe** ». Les deux réponses coïncidaient tant qu'un permanent résolvait dans
son propre pas ; avec un sort qui reste Finalized pendant la fenêtre, elles divergent, et un
`[Reaction]` joué sur le tour adverse (813.1.c.1) aurait laissé ce tour piocher sa carte en plein
état Closed — sans que rien ne plante.

Les deux restantes supposent l'ordre des déclenchements d'un même siège (383.3.d) et les modes à
puces (355.3), dont **aucune carte exécutable du corpus ne porte** — ce n'est donc plus
`LayersResolver` qui manque mais une carte qui pose la question. Une valeur sans producteur
**lève** plutôt que de figurer dans un `match` qui ne s'exécute jamais. `AwaitingKindProducerTest`
vérifie les deux sens depuis la task-04 — le test que `producers()` annonçait sans qu'il existe, et
dont l'absence avait laissé `pay` dériver hors de la liste pendant toute une tranche.

- [ ] `legalActions` au-delà de la 117, de la 305, de la 164.2 et de la **353**. Ce que la 353 offre
      est borné par ce que le moteur sait **exécuter** (340.1, `RiftboundEffectCompiler`) et non plus
      par « la carte n'a aucune capacité » : **douze cartes compilent un effet** sur 1 180, dont neuf
      sorts depuis la task-16 — sept qui **ciblent** (`Falling Comet`, `Falling Star`, `Final Spark`,
      `Hextech Ray`, `Icathian Rain`, `Incinerate`, `Void Seeker`), deux qui **tuent** (`Vengeance`,
      `Blast of Power`), plus les trois qui piochent (`Progress Day`, `Premonition`,
      `Consult the Past`). À côté, **61 cartes sont exécutables sans rien exécuter** — 35 avant le
      2026-08-16, et **26 de plus** depuis que le grain d'un refus est l'action (`#grain-action`) :
      les unités jouables (`Shipyard Skulker`, `Vanguard Sergeant`, `Playful Phantom`, `Mega-Mech`,
      `Mountain Drake`, `Pakaa Cub`, `Cloud Drake`, `Yordle Explorer`, `Watchful Sentry`,
      `Traveling Merchant` et les onze autres) et le reste du plateau.

      <a id="liste-jouable-plateau"></a>
      **ATTENTION — depuis la task-16, « la liste jouable » n'est plus une fonction du seul
      corpus.** La 355.8 exige qu'une cible légale existe pour poser la carte sur la Chain, donc un
      sort ciblé est **injouable sur un plateau vide** et jouable dès qu'une unité s'y trouve. La
      question « combien de cartes le moteur sait-il jouer ? » a maintenant deux réponses, et c'est
      leur **écart** qui est la mesure :

      | Plateau | Cartes offertes depuis la main |
      |---|---|
      | vide | **24** — les vingt-et-une unités et les trois sorts qui piochent |
      | une unité à un Battlefield | **27** — plus `Falling Comet`, `Incinerate`, `Final Spark` |

      Les quatre sorts ciblés qui manquent à la seconde ligne relèvent du **paiement** et non du
      ciblage : le balayage n'a que des runes Mind, et ils demandent un Power d'un autre domaine.
      `RiftboundPlayableCardsTest` verrouille les deux listes ; `riftbound:effects:coverage` compte
      les douze compilations, qui ne dépendent d'aucun plateau.

      **Les deux lignes ont gagné douze cartes le 2026-08-16** (elles valaient 12 et 15), et pas par
      un producteur de plus : par la décision qui pose un refus sur l'action et non sur la carte
      (`#grain-action`). **C'est le seul gain de cette liste qui puisse être REPRIS** — les douze
      premières le sont parce que le moteur sait faire quelque chose, ces douze-là parce qu'il ne
      sait *rien* faire du fait qu'elles écoutent. La task-18 les refermera en partie.

      **Et la 355.10.b fait de cette tranche une dépendante de la task-06** : « at a battlefield »
      est une **restriction** sur la cible (355.10.b l'écrit mot pour mot), donc une unité qui n'est
      qu'à la Base ne satisfait pas les sorts qui la portent. Sans `Battlefield::$units`, le
      producteur de la 355.8 n'aurait presque rien ouvert.

      **Écouter n'est pas être jouable, et deux cartes le montrent** : `Grove of the God-Willow` (un
      battlefield) et `Lady of Luminosity - Starter` (une Legend) font partir leur capacité sans
      jamais passer par une main — le montage les a posées. Le garde qui les tient n'est donc pas
      `RiftboundPlayableCards` mais `RiftboundEffectCompiler::listeners()`, qui compte **cinq**
      cartes — inchangé par la task-16, qui a au contraire **resserré** l'écoute : une capacité
      déclenchée qui **cible** refuse désormais la carte entière (355.5.b,
      `RiftboundEffectCompiler` `#cible-capacite`), faute d'un producteur pour le choix qu'elle
      demanderait. Deux unités seraient sinon devenues jouables avec une capacité qui ne partirait
      jamais.

      **Et `Watchful Sentry` est la première à être les deux à la fois, dans deux sens du mot
      « jouer »** : elle se joue depuis la main (353) et sa capacité part quand elle **meurt**
      (808) — donc, à la différence des huit autres unités, ce qu'elle exécute n'arrive jamais
      pendant le pas qui la joue.

      **Le chiffre est mesuré deux fois et jamais déclaré** : `riftbound:effects:coverage`
      (`make effects-coverage`) le recalcule sur tout le corpus, et
      `RiftboundPlayableCardsTest::test_the_corpus_yields_exactly_this_playable_list` le verrouille.
      Ce second test est neuf, et son absence était un défaut : la task-03 affirmait mesurer « cinq
      unités » avec un test qui tenait une main de cinq cartes choisies — il prouvait qu'elles
      étaient offertes, jamais qu'aucune sixième n'existait, et il est resté vert quand une sixième
      est entrée.

      Écarté nommément, avec ce que la couverture en compte :
      - **`[Hidden]` n'est plus un motif d'exclusion, et c'est une décision (Raulnet, 2026-08-13).**
        La 811.3 est explicite : « *Instead of being hidden, a card with Hidden may be played for
        its cost as normal, at its normal timing with no restrictions on targeting.* » Le mot-clef
        est donc **ignoré** et la carte reste jouable normalement — ce qui a fait entrer `Pakaa Cub`.
        **Ce qui reste à écrire est la mécanique elle-même** : l'action discrétionnaire **Hide**
        (811.1.c, payer pour cacher une carte face cachée à un battlefield contrôlé), le fait qu'une
        carte cachée gagne `[Reaction]` (811.6), et les restrictions de la 811.1.d quand elle est
        jouée *depuis* la face cachée — un permanent caché doit entrer à CE battlefield (811.1.d.1),
        et les cibles d'un sort caché s'y limitent (811.1.d.2). **La seconde moitié de ce qui le
        débloquait est tombée** : le producteur de la 355.8 existe depuis la task-16, donc la
        811.1.d.2 est désormais une restriction *écrivable* — elle se poserait sur la
        `TargetRequirement` que `RiftboundEffectCompiler` construit, à côté d'`atBattlefield` et pour
        la même raison de règle. Ne reste que la `FacedownZone` comme zone réellement peuplée. Ne
        pas l'oublier est le point de cette entrée — aujourd'hui le moteur offre *moins* que la
        règle, ce qui est sûr ; l'oublier ferait offrir une carte cachée sans ses restrictions, ce
        qui serait faux, et **le risque a grandi** puisqu'un sort qui cible est maintenant jouable ;
      - **trente-six unités qui ne portent que des mots-clefs** (une de moins qu'avant, `Pakaa Cub`
        étant partie). Les leurs agissent bel et bien à l'entrée — `accelerate` est un coût
        additionnel optionnel (355.1.a), `shield`, `temporary` et `ambush` changent ce qui arrive
        sur le plateau. Le critère est écrit et vérifié : un mot-clef **purement permissif**
        (n'ajoute que des façons ou des moments de jouer, rien à la résolution) est ignoré, les
        autres refusent la carte. `quick_draw` est le contre-exemple qui fixe le critère — la 819.1
        en fait un mot-clef Permissive **et** un Triggered Ability keyword ;
      - **230 sorts sur 233** (351.2), chacun sous un motif compté : `unsupported_ability` 740
        cartes (dont `triggered` 361, `activated` 159, `static` 131), `unsupported_keyword` 224,
        `unsupported_node` 97 (`choose` 32, `modifier` 24), `unsupported_effect` 62 (`kill` 13,
        `move` 11, `return` 10), **`targeting_effect` 24**. Cette dernière ligne **était** celle au
        meilleur rapport travail/gain, et la task-16 l'a encaissée : les quatre handlers concernés
        (`deal_damage`, `ready`, `exhaust`, `heal`) étaient déjà écrits et testés, et le producteur
        de la 355.8 les a rendus atteignables d'un coup — voir la mesure à jour plus bas ;
      - ~~**le Chosen Champion depuis la Champion Zone**~~ — **écrit (sous-tranche 5.1.4 de la
        task-19, 2026-08-19)**, et l'entrée disait vrai : c'était bien « même processus, autre zone
        d'origine », et rien d'autre ne manquait. `PlayCard::begin()` cherche la carte dans la main
        **puis** dans la Champion Zone (419.1.a, deux zones nommées et jamais une boucle sur toutes),
        l'offre balaie les deux dans le même ordre, et `ChainItem::$origin` porte la zone de départ
        (schéma **1.14**) — le champ que la reprise **relit** depuis la sous-tranche 5.1.5 pour
        rendre la carte d'où elle vient (358.5).

        **`RefusalCode::NotInHand` garde son nom et sa valeur** — vocabulaire fermé, miroité par le
        front — et cite désormais la 419.1.a. **Aucune des deux listes de corpus ne bouge** (24 et
        27) : elles mettent le corpus en main et la Champion Zone y est vide, ce qui est ce qui rend
        la mesure comparable. Mesuré : **295 unités Champion** au corpus, **8 cartes / 4 noms**
        exécutables (`Aphelios, Exalted` ×3, `Fiora, Worthy` ×2, `Hwei, Brooding Painter`,
        `Jinx, Rebel` ×2),
        et **2 decks sur 36** dont le Chosen Champion en fait partie — ni `Lux Proving Grounds` ni
        `Garen Proving Grounds`, d'où une remesure CPU vs CPU attendue à l'identique.

        **L'ORDRE est un aveu de plus et non une stratégie** : la main d'abord, donc
        `FirstPlayThenFirstMovePolicy` vide sa main avant de jouer son champion. Le nom en portait
        déjà trois, il en porte quatre.

        Restent dehors, et pour la raison du « *By default* » de la règle : le Trash d'`Immortal
        Phoenix` et la Facedown Zone d'une carte `[Hidden]` (811.1.d), qui ne s'ouvrent que par un
        texte de carte et avec leurs restrictions propres — `fromOrigin()` doit rester une liste de
        **deux** zones ;
      - **les Deathknell ne sont plus écartés — la task-05 leur a donné leur émetteur.** Le
        `Cleanup` émet `permanent_killed` à sa sous-étape 323.4, **avant** le Kill de la 323.5, ce
        que la 808.1.d.2 exige mot pour mot, et le détecteur retrouve la carte morte par le
        *look-back* de la 808.1.d.3 (`GameEvent::looksBack()`). Les 26 cartes sont sorties d'
        `unemitted_event` (161 → 135), une seule est devenue exécutable — `Watchful Sentry`
        (ogn-096-298, « [Deathknell] — Draw 1 »), qui fait passer la liste jouable de **11 à 12** —
        et les vingt-cinq autres se sont fait refuser **plus profond**, sous des motifs plus
        précis : `unsupported_node` 154 → 171, `targeting_effect` 29 → 31, `trigger_subject_unknown`
        26 → 30. Le nombre total de refus descend de 1143 à 1142.

        **Ce que ça a coûté en plus, et qui appartenait à la task-04** : `reference.role: self`
        était refusé en bloc (`role:self ×10` avant la tranche, ×26 après l'émetteur), et c'est la
        grammaire même d'un Deathknell — la 808.1.c dit « *functionally short for "**When I** die,
        [Effect]"* ». Il est désormais accepté **uniquement accolé à `subject.object: self`**, la
        seule combinaison où « c'est arrivé à moi » et « c'est arrivé à mon contrôleur » disent la
        même chose, donc la seule que le détecteur puisse comparer sans une seconde façon de
        comparer. Les deux autres formes du corpus restent refusées et comptées : `self` avec
        `any/here` (3 capacités) demanderait de comparer une **localité** à un rôle, `self` avec un
        sujet `unrecorded` (4) est un trou de grammaire avant d'être une limite de moteur ;
      - ~~**le handler d'effet `kill`**~~ — **écrit par la task-16 (tranche 2)**, exactement quand
        son unique obstacle est tombé. La task-05 l'avait écarté en disant « ce qui le débloque :
        le producteur de la 355.8, et rien d'autre », et c'était juste : les cartes qui ordonnent un
        Kill **ciblent**.

        **Il n'est pas écrit deux fois**, ce qui était l'autre condition posée : `Game/Action/Kill`
        porte l'unique implémentation des deux causes de la 428.1.a — le Passif (428.1.a.2, une
        unité à Lethal Damage que le ménage emporte) et l'Actif (428.1.a.1, une Kill Instruction) —
        et le Cleanup y passe désormais au lieu de garder la sienne. Ce que le partage protège est
        la moitié qu'on perd sans s'en apercevoir : l'annonce de la 428.1.a.1.b, sans laquelle un
        Deathknell tué par un sort ne partirait **jamais**, en silence.

        **Une correction de fait au passage** : la task-05 affirmait que « les quinze cartes disent
        toutes *Kill a unit at a battlefield* ». C'est faux — le corpus porte 41 nœuds `kill`, dont
        des « *kill a gear* », des « *kill an enemy unit* » sans zone, des `each` et des `all`. La
        liste réellement ouverte est de **deux** cartes (`Vengeance`, `Blast of Power`) ;
      - **les 41 cartes bi-domaine à Power non nul** : le corpus normalisé ne dit pas si `power: 1`
        avec deux domaines veut dire « l'un ou l'autre » ou « un de chaque ». `CardCost::
        isRepresentable()` répond `false` et la carte n'est pas offerte plutôt que jouée sur une
        supposition. Ce qui le débloque est une lecture du coût imprimé, pas un choix dans le code ;
      - **le Power Universal** (163.2.b), qui paie n'importe quelle couleur : `PaymentSolver` l'écarte
        de ses sources plutôt que de le mal filtrer. Aucune carte du corpus n'en produit aujourd'hui ;
      - **les modificateurs de coût** (356.1 à 356.5 : remises, coûts additionnels) et les **coûts
        non standard** (357.2). Tous viennent du texte d'une carte, donc du CardAst : le compilateur
        les refuse nommément (`additional_cost` 50 cartes, `alternate_play_cost` 15) ;
      - **359.2.a/359.2.b** — « les passives deviennent actives, le texte s'exécute de haut en bas ».
        Toujours vraies par vacuité côté **permanents** : les six unités jouables n'ont aucun texte
        à exécuter. La 359.3.d, son équivalent pour les sorts, est écrite.
- [x] **Un siège CPU joue enfin des cartes — FERMÉ (task-07, 2026-08-15).** L'entrée disait « un
      siège CPU ne joue aucune carte » et son motif était l'absence de politique, pas une limite du
      moteur : la 353 était ouverte depuis la task-03, la 144 depuis la task-06, et la machine
      passait quand même. Le ⚖️ de la task-07 (Raulnet) a tranché — le profil par défaut `deck_plan`
      devient **actif** en Main Phase, avec une politique délibérément simple et **nommée pour ce
      qu'elle fait**.

      `FirstPlayThenFirstMovePolicy` (`first_play_then_first_move`) : la première carte offerte, puis
      la première unité offerte, puis on finit la phase. Les trois choix que le nom avoue sont
      arbitraires et déterministes, jamais des jugements — choisir *mieux* demanderait `CardScorer`
      et `HeuristicWeight`, et fabriquer ce jugement ici produirait la stratégie que rien ne mesure
      dont l'ancienne entrée se protégeait. **Ce qui a changé est le gardien, pas la règle** :
      l'aveu est passé de l'absence de politique au **nom** de la politique.

      L'ordre des genres est déclaré en donnée (`self::ORDER`) et il a un motif de règle : un Move
      suppose une unité sur une Location, et rien d'autre que la 353 ne l'y met (141.1.a.1, 359.2.c) ;
      et un Move peut **couper** la phase (450 → 323.9 → 335 gèle le tour, 144.1.c interdit la suite)
      là où jouer une carte ne le peut jamais. Les actions `[Add]` ne sont jamais prises : hors d'un
      paiement, elles remplissent un Rune Pool que la 316.3 videra.

      **Deux conséquences que la tranche a rendues vraies plutôt que promises :**

      - **`most_runes_ready` a enfin un producteur.** Écrite une tranche trop tôt par le contrat des
        deux moitiés et jamais atteinte, elle répond dès qu'une machine joue une carte payable de
        plusieurs façons (444). Le contrat se justifie tout seul : la moitié écrite d'avance n'a rien
        coûté et a évité qu'une partie se bloque le jour où l'autre est arrivée ;

        > **Elle a changé de PRODUCTEUR le 2026-08-17** (sous-tranche 5.1.1 de la task-19), et ce
        > qu'elle décide avec : une machine **tape ses runes puis pose sa carte**, comme un humain
        > le fera. La politique garde son nom et son classement — c'est son application qui bouge,
        > d'un rang de paiement (`pay:{n}`) vers les Commands de la 164.2 (`add:exhaust:`,
        > `add:recycle:`), une par pas et re-décidée à chaque pas.
        > Trois conséquences : `decided_by = most_runes_ready` s'écrit désormais avec
        > `kind = discretionary` (410.1) et non plus `pay`, chaque tap porte dans son `detail` la
        > carte qu'il paie (`paysFor`), et **l'attente `pay` comme `pay:{n}` sont devenues
        > inatteignables pour un siège CPU** — mesuré : **553 lignes `kind: pay` → 0** sur 30 parties.
        > Rien n'était supprimé pour autant : le chemin humain de la 444 est arrivé en 5.1.2, et
        > la 5.1.3 a retiré `RiftboundPaymentActions` **des deux côtés à la fois** (2026-08-18) —
        > y compris la branche CPU de la 444, qui n'est plus qu'un garde bruyant
        > (`RiftboundAdvanceSession` `#inatteignable`) ;
      - **`never_plays_a_card` a disparu, et il n'a aucun site restant.** Le critère est celui d'un
        aveu : on le retire quand ce qu'il avoue cesse d'être vrai. `only_legal_action` **reste**,
        borné au cas où il est exact — une seule action ouverte —, et il est devenu rare : toute rune
        sur une Base ouvre sa 164.2, donc il ne s'écrit plus qu'au premier tour d'un siège dont la
        Base est vide.

      **Écarté nommément, et c'est le seul écart de cette entrée** : le scénario rejouable ne peut
      pas être conduit par les politiques. La famille court **sans base de données** par construction
      (`GameScenarioRunner` `#cout-declare`) et une politique de Main Phase lit `RiftboundPlayableCards`,
      donc le corpus. Les deux moitiés sont couvertes autrement — la politique par
      `FirstPlayThenFirstMovePolicyTest`, le chemin complet par `GameSessionCpuPlaysTest` (une vraie
      partie, avancée par `POST /advance` et rien d'autre). Ce qui le débloquerait est un second
      runner à corpus, c'est-à-dire exactement la seconde façon de jouer un pas que cette famille
      existe pour éviter.

      **`pass_always`, elle, était atteinte avant** (task-04), et la différence mérite d'être
      lue : une machine ne jouait pas de carte, mais elle **répondait** à celles qu'on lui jouait. Un
      humain qui lance un sort contre un siège CPU ouvre la fenêtre de la 359.3.c, et la machine y
      passe Priority — un vrai pas, une vraie ligne de `session_decisions`. C'est la première
      politique du chantier à avoir été exercée par une partie réelle plutôt qu'écrite d'avance.
      Elle **reste** un aveu après la task-07, et c'est le critère appliqué : une machine ne sait
      toujours pas *choisir* une Reaction.

      **Et depuis la task-12, cette ligne dit enfin quelque chose.** Tant que la fenêtre n'offrait
      que le Pass, `alternatives` portait un seul élément et le journal ne pouvait pas distinguer
      « il n'avait pas le choix » de « il a choisi de ne rien faire » — une limite du moteur se
      lisait comme une absence d'option. La liste porte maintenant les cartes `[Reaction]` payables
      que la machine a **déclinées**, ce qui rend l'aveu mesurable : c'est le premier endroit du
      chantier où un comportement CPU est comparable à autre chose que lui-même. La décision
      elle-même n'a pas bougé — choisir *laquelle* jouer reste un profil d'IA, sans `CardScorer`.
- [x] `events[]` dans la réponse d'action — **résolu en n'existant pas.** `POST /advance` fait un
      pas et un seul, et chaque pas écrit son propre snapshot : la suite des états d'une partie
      *est* le flux que l'écran anime et que le replay rejouera. Il n'y a donc pas de seconde
      structure à écrire, ce qui était exactement la crainte. Le client redemande un pas tant qu'il
      en revient un — il donne le rythme, jamais la décision.

<a id="grain-action"></a>
### Le grain d'un refus est l'ACTION, jamais la carte — décision Raulnet du 2026-08-16

**La doctrine ne change pas, son grain change.** « Jamais silencieusement faux » reste le principe :
une carte ne doit pas être jouable en promettant un texte qui ne s'exécutera jamais, sans erreur et
sans trace. Ce qui était faux est d'en avoir tiré « donc la carte entière est refusée ». Le refus se
pose désormais sur **la plus petite action qui mentirait**.

Elle est née d'une partie : Raulnet a trouvé `Traveling Merchant` (ogn-185-298) injouable en partie
95. Or **jouer** cette unité ne ment sur rien — elle entre sur le Board (359.2.c), ce que ce moteur
fait depuis la task-03. Ce qui mentirait est de la laisser **bouger**, parce que le Move produirait
le fait de la 453 dont personne ne crie l'événement.

La classification est calculée, jamais devinée : `UnemittedEvent` est la table fermée des 31
événements que le corpus écoute et que `GameEvent` n'émet pas, chacun avec son producteur
(`EventProducer`) et sa règle. `UnemittedEventTest` la tient fermée **sur les artefacts** — pas
d'événement sans verdict, pas de verdict sans carte qui l'écoute.

| Cas | Ce que la table constate | Issue | Corpus |
|---|---|---|---|
| **1 — vacuité** | aucune action ni handler ne produit le fait (`discard` 422.2.a, `stun` 423.2.a, `buff` 426.2.a… toutes des Limited Actions sans handler) | la capacité est inerte, la carte redevient **jouable** | 18 capacités |
| **2 — auto-produit** | seul le Standard Move de l'unité **elle-même** produirait le fait, et le sujet du déclenchement est `self` | la carte est jouable et **son Move est refusé** | 8 capacités |
| **3 — hétéro-produit** | le fait se produit et personne ne peut décliner ce qui le produit (Conquer 469.1, désignations 464.2.c, pioche 413.2.a…) | la carte **reste refusée** | 103 cartes |

**Le cas 2 est le seul où une carte est jouable PARCE QU'une action lui est retirée.** Il a son code
de refus nommé — `RefusalCode::ListenerEventUnemitted` —, posé à deux endroits qui lisent le même
verdict : `RiftboundMoveView` n'offre pas le Move, `RiftboundMoveAction::assertMovable()` le refuse
en nommant la carte et l'événement à qui contournerait la liste. Un siège CPU n'a rien à savoir : sa
politique choisit dans la liste que l'offre construit.

**Mesuré (2026-08-16)** : les refus passent de **1 133 à 1 107**, `unemitted_event` de **136 à
103**, la liste jouable de **12 à 24** sur un plateau vide (15 → 27 avec une unité). Sept cartes ne
changent pas de camp mais de **motif** : leur déclencheur devient inerte et une *autre* capacité les
refuse (`unsupported_ability` 382 → 388, `trigger_subject_unknown` 30 → 31), ce qui est le
comportement voulu — un refus plus profond est un refus plus juste. Le cas 3 est inchangé, tête pour
tête.

**Ce compte n'a pas à descendre, il a à être RELU.** `riftbound:effects:coverage` compte désormais
les déclencheurs neutralisés dans une section à eux, et un `no_producer` est **daté du moteur qui le
porte** : le jour où un émetteur ou un handler naît, ces cartes redeviennent refusées et la liste
jouable raccourcit. C'est la seule ligne de ce document dont un chiffre qui **remonte** soit une
bonne nouvelle. La task-18 doit re-mesurer en livrant ses émetteurs.

**Écarté nommément** :

- **un événement ambigu est rangé au cas 3**, et l'hésitation est écrite : `ability_activated` — les
  seules capacités activées de ce moteur sont les deux de la 164.2, que la 429.2 fait résoudre hors
  de la Chain, donc la lettre du dictionnaire (« *put on the Chain and processed* ») dirait
  « vacuité » là où le fait « un joueur a activé une capacité » se produit à chaque Main Phase ;
- **un déclencheur qui écoute AUSSI un événement émis n'est jamais inerte**, même si son autre moitié
  l'est : il peut partir. Le contrôle est écrit avant d'avoir un cas dans le corpus ;
- **un sujet qui n'est pas `self` reste refusé au cas 2** : retenir un Move ne retient que celui de
  cette unité, donc `any`, `filtered`, `here` et `unrecorded` tombent du côté sûr. Onze cartes à
  `move_completed` restent refusées pour cette raison ;
- **la famille de scénarios rejouables ne porte pas ce geste**, et c'est une conséquence de sa
  propre contrainte : elle court sans base de données et appelle `StandardMove` directement, donc
  elle ne traverse ni l'offre ni le refus. La preuve est faite là où le geste se produit — une
  session réelle, `GET /state` puis `POST /action` (`GameSessionWithheldMoveTest`).

### Les déclenchements ont été bloqués par la grammaire, pas par le moteur (task-04 tranche 2)

> **Refermé le 2026-08-13** : la grammaire a livré `TriggerNode.subject`, puis le moteur a repris.
> Cette section garde le diagnostic parce qu'il est la meilleure illustration du piège que
> `docs/CARDAST.md` décrit — structurellement valide, sémantiquement faux, invisible aux trois
> rapports — et parce que les 26 cartes qui restent refusées le sont encore pour cette raison.

**Le CardAst ne disait pas de QUOI un déclenchement parle**, et c'est ce qui a arrêté la tranche 2.
`Cloud Drake` (« *when you play **me*** ») et `Yordle Explorer` (« *when you play a card **with
Power cost 🌈🌈 or more*** ») produisent des nœuds `triggered` **identiques au byte près**, avec zéro
diagnostic et `_unparsedContext` vide. Les croire ferait piocher le premier à chaque carte jouée au
lieu d'une fois en entrant.

Mesuré : **380 déclenchements sur les 520** dont `filters` est vide portent une restriction que le
nœud ne représente pas — 171 « *When I …* », 147 « *When you play me* » (les Play Effects de la
383.4.a), 44 « *here* », 13 « *When you play this* », 5 filtres de coût.

- [x] **Le diagnostic est livré** (décision Raulnet, 2026-08-13) : `GameEvent` (les deux événements
      dont le fait se produit déjà — 353 et 469.2), le contrôle de représentabilité dans
      `RiftboundEffectCompiler`, et trois motifs que `riftbound:effects:coverage` compte —
      `trigger_subject_unknown` **133**, `unemitted_event` **160**, `unsupported_trigger` **68**.
      Les 361 refus opaques `unsupported_ability: triggered` sont devenus des refus nommés.
- [x] **La machinerie a été retirée**, et c'est la même décision : détecteur, émission d'événements,
      file sur `Boardgame`, `ChainItem::sourceAbilityIndex`, branches de finalisation et de
      résolution d'une capacité. Écrites, correctes, et sans aucune entrée — donc du code mort.
      `docs/tasks/task-04` garde le plan pour les réécrire.
- [x] **Ce qui débloque — FAIT (2026-08-13, agent Opus supervisé, commit `8ae9a24`)** :
      `TriggerNode.subject`, **requis**, schéma 2.150 — `object: self|filtered|any|unrecorded` +
      `location: any|here|unrecorded`, le vocabulaire fondé sur la taxonomie de la 383.4 elle-même
      (383.4.a.4 : « Abilities that trigger when ANOTHER object is played are not considered Play
      Effects » — cette phrase EST l'axe `self`/reste). **530 des 623 déclenchements** du corpus
      portent désormais leur restriction ou son absence explicite ; les 93 restants sont tarifés
      dans `report-gaps` (site `TriggerClauseParser::subjectRestriction`, le plus cher jamais
      instrumenté). Diff corpus purement additif, unresolved/unparsed à zéro, 1 139 tests verts.

      **Découverte payée au passage, à ne pas reperdre** : le parseur posait bien le reste de la
      clause dans `_unparsedContext`, mais `AstAssembler` ne recopiait jamais ce champ dans
      l'artefact — `report-unparsed` lisait donc un champ structurellement vide et annonçait zéro
      sur un corpus qui jetait ~300 restrictions. **D'autres nœuds peuvent avoir le même trou**
      (un champ produit par un parseur que l'assembleur ne recopie pas), et rien ne le détecte
      aujourd'hui.
- [x] **La tranche 2 est reprise et livrée (2026-08-13).** Le compilateur lit `subject` au lieu de
      refuser en bloc, et la machinerie retirée a été réécrite depuis le plan : `EmittedEvent`, la
      file transitoire de `Boardgame` (jamais sérialisée, un test l'affirme), les deux émetteurs
      (`PlayCard::begin()` pour la 353/419.1, `ScoreHolds` pour la 469.2), `RiftboundTriggerDetector`,
      `ChainItem::$sourceAbilityIndex` (schéma **1.10**), et la FEPR d'une capacité —
      finalisation par le moteur, fenêtre de Reactions, résolution sans qu'aucune carte ne bouge.

      **Mesuré** : `trigger_subject_unknown` passe de **133 cartes à 26**, la liste jouable de
      **9 à 11** (`Cloud Drake` et `Yordle Explorer` entrent), et **4 cartes écoutent** — les deux
      précédentes plus `Grove of the God-Willow` (un battlefield) et `Lady of Luminosity - Starter`
      (une Legend), qui ne sont pas jouables et n'ont pas à l'être.

      **Un défaut trouvé au passage, et il valait la tranche** : la 337.2 dit « *that item* resolves
      immediately », et `PlayCard::complete()` résolvait le plus récent. Les deux réponses
      coïncidaient tant que rien ne posait d'item pendant qu'une carte attendait son paiement (444) ;
      depuis les déclenchements, une unité payée en deux temps faisait quitter la Chain à la
      **capacité** posée au-dessus d'elle, en silence. `ChainProcess::resolveImmediate()` corrige.
- [ ] **383.3.d — l'ordre à l'intérieur d'un même siège**, le seul écart assumé de la tranche. La
      383.3.d.1 donne l'ordre **entre joueurs** (celui du tour, une dérivation) et il est écrit ; la
      383.3.d donne l'autre moitié au joueur — « *the player that controls the Abilities selects the
      order* » —, ce qui demande un producteur pour `AwaitingKind::OrderTriggers`. Ce moteur ordonne
      en attendant par la lecture des zones puis par le rang de la capacité, ce qui est déterministe
      et arbitraire. Il ne devient observable qu'à partir de deux capacités d'un **même** siège
      faisant des choses différentes, et les **cinq** écoutantes du corpus n'en offrent aucune paire
      — la 808.2.a en nomme pourtant le cas le plus proche (« *The controller will choose the order
      to add these Triggers to the chain* » pour plusieurs Deathknell sur un même permanent), et
      aucune carte du corpus n'en porte deux.
- [ ] **Les zones qui écoutent** : la Base, la Legend Zone et les battlefields. La Champion Zone et
      le Trash sont dehors, et pas par oubli — la 383.2.c.1 fait dépendre l'écoute de la zone où la
      capacité est **active**, et l'artefact ne dit pas laquelle. `Immortal Phoenix` (« *play me from
      your trash* », citée par la règle elle-même) est ce qui le débloquera, en même temps qu'une
      seconde zone d'origine dans `PlayCard::begin()`.

      **Le *look-back* de la task-05 n'est PAS une entorse à ça**, et la confusion serait facile à
      faire : `GameEvent::looksBack()` rattrape l'objet qu'un événement **nomme** quand il vient de
      quitter sa zone d'écoute (808.1.d.3, une carte morte déjà au Trash) — il ne fait pas du Trash
      une zone qui écoute. La différence est celle entre « sa capacité était active sur le Board à
      l'instant du fait » et « sa capacité est active depuis le Trash », qui est l'autre chantier.
      La porte est étroite exprès : l'ouvrir à tous les événements ferait écouter un **sort** à son
      propre `card_played` depuis la Chain, où la 383.4.a ne le met pas.

### Le plan d'un deck (`deck_plan`, comportement CPU par défaut)

Le mécanisme est écrit et **a ses données sur la majorité du corpus** : depuis la task-14
(2026-08-15), `riftbound:playbook:derive` produit les `.playbook.json` et **26 decks sur 36** en
portent un. Les 10 restants n'ont aucune chaîne `trigger_enabling` et n'obtiennent donc pas de plan
— un aveu nommé, pas un plan par défaut. Le repli sur `unplayable_first_turn` n'est plus le chemin
majoritaire, et `decidedBy` distingue réellement un plan suivi d'un plan absent.

**Le cycle du plan — guideline corrigée le 2026-08-14 (décision Raulnet, énoncée plusieurs fois
avant d'être enfin écrite ici).** La formule qui vivait dans cette section — « un plan est
déclaré, jamais dérivé » — contredisait la stratégie de validation du projet, et c'est la
guideline qui cède, pas la stratégie. Le plan d'un deck est **dérivé de son étude** (KPI,
inventaire de chaînes, synergies), puis **confronté** dans l'ordre des trois temps : à la
simulation d'abord (`riftbound:mulligan:measure`, `riftbound:mulligan:oracle`), aux parties
réelles ensuite (les snapshots) — et **tout écart corrige l'étude**, jamais les résultats. Une
analyse doit être confrontable avant d'être juste ; un plan aussi.

Ce que l'ancienne formule protégeait ne disparaît pas, il change de gardien :

- **un plan dérivé est une hypothèse, pas un verdict.** Choisir « la meilleure chaîne » *sans
  boucle de confrontation* reste interdit ; la choisir et la confronter est le projet lui-même.
  La différence est vérifiable : une hypothèse cite les mesures qui la fondent et celles qui
  l'ont validée, un verdict n'en cite aucune ;
- **aucun seuil choisi**, inchangé : chaque valeur d'un playbook dérivé se trace à une mesure
  (un KPI, une distribution de la baseline), jamais à un poids au goût — c'est ce qui rend un
  écart *imputable* quand la confrontation le montre ;
- **la provenance devient plus importante, pas moins** : un plan dérivé bouge quand l'étude
  bouge, donc le snapshot doit dire quel plan — et quelle version de l'étude — a réellement
  joué. Le contrat « le repli se lit dans la partie » (`.agent/database.md`) s'étend à la
  version du plan ;
- **`ChainCriteriaFactory` garde son contrat** : résoudre une chaîne nommée, jamais de repli
  silencieux. Ce qui change est *qui nomme* — la dérivation en amont, plus une main humaine.
  Son docblock cite l'ancienne doctrine et sera repris avec le dériveur.

- [x] Écrire le **dériveur de playbook** — **tranche 1 livrée (2026-08-14)**, `riftbound:playbook:
      derive`. Produit `Resources/Decks/{slug}.playbook.json` depuis l'étude du deck : l'inventaire
      de l'étape 12 nomme la chaîne, le critère est le point `d0` de sa courbe, et le bloc
      `derivedFrom` cite la mesure de **chaque** valeur — un test le vérifie sur la structure du
      fichier, pas sur un exemple. Format inchangé (celui que `DeckPlaybookLoader` lisait déjà),
      fichiers suivis dans git, deux passages sans diff.

      **Trois choses trouvées en l'écrivant, et deux d'entre elles bornent ce qu'une chaîne peut
      être** — toutes trois nées du même endroit : le KPI 6 et `ChainDistanceCriterion` ne posent
      pas la même question, et rien ne le disait.

      - **une chaîne peut être hors de portée de toute main.** Le critère cherche ses rôles EN
        MAIN ; quand une extrémité n'a aucun exemplaire tirable (elle n'est qu'en Champion Zone ou
        en Legend Zone), il reste à distance ≥ 1 pour toujours et `KeepsForPlanPolicy`
        mulliganerait **toutes** les mains jusqu'à la limite, après une carte qu'aucune pioche ne
        peut donner. Écartée sous le motif `out_of_hand` ;
      - **une « chaîne » peut n'avoir qu'un bout** : quand une extrémité est entièrement contenue
        dans l'autre, les deux rôles sont la même carte. Le KPI 6 le diagnostique en **refusant de
        chiffrer** (ses groupes deviennent vides une fois rendus disjoints) là où le critère aurait
        mesuré la présence d'UNE carte — ce que son propre docblock renvoie au KPI 3. Motif
        `degenerate`. **27 chaînes du corpus** tombent sous l'un des deux motifs ;
      - **44 chaînes portent un rôle garanti**, et pour celles-là le chiffre d'assemblage répond à
        la question du KPI (« ce deck peut-il assembler ? ») et non à celle du mulligan (« cette
        main s'en approche-t-elle ? »). Sur `Zed Lex 1`, `zone:self:hand` a le Legend d'un bout et
        le Chosen Champion de l'autre : le KPI publie **1,0000**, ce qui est vrai de SA question.
        Le nombre reste juste, il n'est pas la réponse — la commande le marque d'un astérisque
        plutôt que de le taire ou de le corriger.

      La probabilité d'assemblage n'est pas une formule neuve : c'est le **KPI 6 posé sur les deux
      extrémités**, en main d'ouverture (tour 0 — `cardsSeen()` ajoute une pioche par tour, donc le
      tour 1 en verrait cinq et répondrait à autre chose). Recoupée contre un chiffre déjà publié :
      `Zed Lex 1` / `event:move_completed` rend **0,1354**, exactement la forme close que
      l'[étape 10](../src/Plugin/Riftbound/document/deck-analyse/roadmap.md#etape-10-criteres)
      publie pour `chain_distance:…:d0`.

- [x] **Le ⚖️ n°1 — le critère qui nomme LA chaîne — tranché (Raulnet, 2026-08-15)**, sur la
      comparaison chiffrée que le dériveur a produite **en refusant**. Deux temps :

      1. **les candidates sont bornées à la nature `trigger_enabling`** — ce que les étapes 10 et 12
         appellent une chaîne ; `zone:` et `resource:` sont `cost_enabling` et sortent ;
      2. **la retenue est celle au plus haut plafond** (étape 12), départagée par la **probabilité
         d'assemblage** du KPI 6.

      Le premier temps fait disparaître le reproche qu'on faisait au second : hors des clefs
      `event:` le plafond n'existait pas, donc il ne triait pas — borné, il est toujours défini. Et
      il écarte `zone:self:hand`, qui gagnait la colonne assemblage sur plusieurs decks **par sa
      largeur** et non par ce qu'il décrit.

      **Le contrôle qui valide la décision** : sur `Zed Lex 1` le critère désigne
      `event:move_completed` — la chaîne que l'étape 10 avait étudiée à la main. La dérivation
      retrouve le plan qu'un humain avait nommé, sans qu'on le lui ait dit.

      **Corpus** : 9 decks sans chaîne (aveu, pas de playbook), 11 à chaîne unique, 14 tranchés par
      le critère → **25 playbooks sur 34**. L'oracle est écarté nommément comme critère de
      sélection (un plafond n'est jamais une stratégie). Une égalité sur les **deux** mesures reste
      un refus bruyant ; aucun deck n'y tombe aujourd'hui.

      > **Ce décompte date du jour de la décision et n'est pas retouché** — le corpus est passé à
      > **35 listes / 26 playbooks** avec l'arrivée de `kennen_miracle_yt`, tranché par le critère
      > comme les 14 autres (deux candidates, `event:move_completed` gagne au plafond). Un chiffre
      > remplacé en silence ne dirait pas ce qui l'a déplacé.

      **Un défaut trouvé en appliquant la décision, et il valait la tranche** : le bornage a fait
      perdre leur chaîne à **quatre** decks qui en avaient une avant, et leurs `.playbook.json`
      seraient restés sur le disque — `DeckPlaybookLoader` les aurait lus sans rien remarquer, et
      `deck_plan` aurait suivi un plan que la dérivation courante **refuse**. Un fichier généré qui
      survit à sa dérivation se lit exactement comme un fichier courant. Le dériveur **retire**
      désormais ce qu'il ne dérive plus, pendant de l'idempotence.

      **AMENDÉ le 2026-08-16 (Raulnet) — un TROISIÈME temps, et c'est la mesure de lien de
      l'étape 14.1 qui l'a rendu nécessaire** : les candidates dont **tous** les couples sont
      `nominal` sortent, sous un quatrième motif mesuré, `practically_inert`. Le critère ci-dessus
      retenait sur un deck une chaîne que la mesure démontre **inerte** — `Kai'Sa` suivait
      `event:permanent_killed`, dont les fournisseurs tuent du **gear** et les écouteurs sont des
      **unités** qui écoutent leur propre mort. Un plafond plus haut sur une chaîne qui ne se
      déclenche jamais n'est pas un plan.

      **Les chaînes `indeterminate` restent éligibles**, et c'est la borne du motif : `nominal` est
      une **démonstration**, `indeterminate` un trou de grammaire (`unrecorded`, tarifé dans
      `report-gaps`). Un plan ne se décide pas sur ce que le corpus n'a pas su lire — `Vex Champion
      Deck` garde donc son `event:unit_stunned` indéterminé 7/7.

      **Mesuré** : **25 playbooks** avant comme après, **un seul** change de plan (`Kai'Sa` →
      `event:card_played`, plafond ≤1, assemblage 0,0821, lien pratique 4/4). Les 25 fichiers
      bougent quand même, et c'est correct : le critère a changé pour tout le monde, donc une
      provenance qui ne bougerait pas serait fausse — `contentFingerprint` suit, ce que la task-15
      lui demande. Confronté dans le même geste (20 000 parties par case) : le nouveau plan **double
      sa colonne** (0,1695 / 0,1726 contre 0,0825 / 0,0822 pour `keep`) et coûte 0,0413 / 0,0045 de
      jouabilité T1, plus cher que les deux decks de l'étape 13 — publié tel quel.
      `document/deck-analyse/roadmap.md#etape-14-amendement`.

- [x] **La confrontation du plan dérivé (temps 2) — livrée (2026-08-15)**, et publiée dans le
      dossier deck-analyse (`document/deck-analyse/roadmap.md#etape-13`). 20 000 parties par case,
      les quatre blocs, sur les deux decks de référence — désormais couverts par la dérivation.

      **Le plan dérivé domine, et il n'a fait pire qu'`unplayable_first_turn` sur aucune colonne
      des deux decks** — ce qui n'était pas acquis, puisqu'il jette des cartes parfaitement
      jouables. Colonne du critère de chaîne `d0`, en premier / en second :

      | Deck | plan dérivé | `unplayable_first_turn` | coût sur le critère générique |
      |---|---|---|---|
      | `Zed Lex 1` (`event:move_completed`) | **0,2733 / 0,2674** | 0,2426 / 0,1923 | 0,0003 / 0,0003 |
      | `Lux Infinite Combo` (`event:permanent_killed`) | **0,5691 / 0,5685** | 0,4083 / 0,3702 | 0,0024 / 0,0016 |

      **Une limite est publiée plutôt que contournée** : `riftbound:mulligan:oracle` n'accepte que
      `keep`, `unplayable_first_turn` ou des positions, et son plafond porte sur le seul critère
      « la main a un coup jouable au tour T » — qui **sature** sur les deux decks (+0,0000 pour
      `Zed Lex 1`). Il ne sait donc pas donner de plafond à un plan de chaîne : le temps 2 n'est
      outillé qu'**à moitié**. Ce qui le débloquerait est un `--criterion` sur l'oracle, qui
      rejouerait les onze branches en notant la distance à la chaîne — un outil de mesure de plus,
      pas une correction de celui-ci.

      **Le mulligan est la première section à prévoir**, et elle se sépare en deux moitiés qui
      n'appartiennent pas à la même couche :

      | Qui décide | Quoi | Où |
      |---|---|---|
      | Le **playbook** | les valeurs visées — quelles statistiques la main d'ouverture doit atteindre pour que le plan tienne | `{slug}.playbook.json` |
      | Le **profil d'IA** | jusqu'où creuser pour s'en approcher, donc la prise de risque | `ai_profiles.risk_tolerance` (`.agent/ai.md`) |

      Le playbook dit *ce qu'on cherche*, jamais *quand mulliganer*. Deux profils lisant le même
      plan doivent pouvoir décider différemment sur la même main — un profil prudent garde une
      main qui n'atteint pas la cible, un profil agressif la creuse — sans quoi le seuil serait
      écrit dans le plan et le profil ne servirait à rien. C'est aussi ce qui rend la mesure
      lisible : `riftbound:mulligan:oracle` chiffre déjà l'écart d'une politique à son plafond, et
      cet écart devient l'axe sur lequel une prise de risque se compare.

      **Aucun seuil n'est choisi**, ici comme partout : un seuil de ce projet est mesuré ou
      n'existe pas (`resources/deck-baseline/`). La valeur visée d'un plan est donc une cible
      lue dans les KPI du deck, et la tolérance du profil se règle contre l'oracle, pas au goût.
- [x] **La confrontation « dérivation contre guide » — exercée (2026-08-15).** Le contrat que le
      dériveur portait depuis son cadrage (« *un guide de deck lu reste un intrant de contrôle : si
      la dérivation ne retrouve pas le plan que le guide décrit, c'est un écart à instruire, pas à
      écraser* ») a enfin eu son intrant : `kennen_miracle_yt`, 35e liste du corpus, déposée **avec**
      la transcription du guide vidéo de son auteur.

      **La dérivation retrouve le plan.** Elle retient `event:move_completed`, dont les deux
      extrémités sont exactement les cartes dont le guide fait son ouverture idéale, et le mulligan
      que l'auteur décrit à voix haute **est** le critère `d0` sans le nommer. C'est le second
      contrôle du genre après `Zed Lex 1`, et le premier contre une source qui **ignore ce projet** —
      ce qui écarte le biais du lecteur que le premier ne pouvait pas écarter.

      **Trois pertes ont été tarifées plutôt qu'écrasées**, chacune d'une cause différente : l'index
      d'interactions ne lisait jamais `fromZone` (**68 cartes**, dont **41** sur `zone:self:trash`
      contre 5 demandeurs) — **corrigé le 2026-08-16**, voir ci-dessous ; le lien
      `predict → card_seen_while_looking` est
      **délibérément** absent faute d'une règle qui nomme le moment, et son refus cesse d'être
      gratuit maintenant qu'un deck réel en fait un moteur ; et un coût réduit par la **taille**
      d'une zone n'a aucun rôle dans un index qui n'en connaît que deux, produire et consommer.
      Aucun KPI n'a bougé, aucun dictionnaire n'a été complété, `predict` n'a pas été câblé.
      L'instruction complète, avec ce qui débloque chacune :
      `document/deck-analyse/limits.md#derivation-contre-guide`.

      **La première des trois est fermée (2026-08-16), et la prédiction qui l'accompagnait est
      VÉRIFIÉE.** `InteractionIndexBuilder` lit `fromZone` à côté de `target.zone` :
      `zone:self:trash` passe de **5 demandeurs à 47**, **65 cartes** changent d'entrée, et les
      appariements de coût du corpus montent de 77 à 91. La perte annonçait qu'un index qui gagne
      des cartes « déplace des plafonds, donc des plans, donc les `.playbook.json` suivis » et
      pariait dans le même souffle que non, parce que `zone:` est une clef `cost_enabling` hors des
      candidates par le ⚖️ n°1. **C'est le second qui est vrai, et il est mesuré** : les
      appariements `trigger` du corpus sont **inchangés** (58 → 58), la re-dérivation rend
      *0 écrit, 26 inchangés, 9 sans chaîne*, et aucun playbook ne bouge. Aucun KPI ne bouge non
      plus (384 valeurs, 0 écart) — les KPI lisent les artefacts et le profileur, jamais cet index.

      **Deux décisions ont été prises en écrivant**, toutes deux instruites sur des cartes réelles
      et vérifiées par un test qui rougit sans le correctif : la zone écrite **remplace** celle que
      la table donne au verbe et ne s'y ajoute pas (`play` vide la *main* d'après `EffectZoneMap`,
      ce qui est faux d'un sort joué depuis la défausse — `Fizz, Trickster` passe de
      `zone:self:hand` à `zone:self:trash` au lieu de demander les deux) ; et un `fromZone` **sans
      propriétaire** retombe sur le côté du verbe plutôt que sur `either`, sans quoi `Here to Help`
      (« *play a unit from hand* », 353) aurait perdu une précision que l'index tenait déjà.
- [ ] **La confrontation « dérivation contre guide », SECONDE fois — et c'est un REFUS (2026-08-17).**
      `azir_emperor_of_the_sands_germany_rocklho`, 36e liste, déposée par Raulnet **avec** la
      transcription du débrief vidéo qui la commente — le deck vainqueur du premier tournoi
      européen. La dérivation ne lui trouve **aucune** chaîne `trigger_enabling` (une seule clef,
      `zone:self:battlefield`, de coût : les tokens nourrissent `Deathgrip`), donc pas de playbook,
      là où le guide décrit trois moteurs et un mulligan en toutes lettres. C'est le premier deck à
      plan décrit ailleurs qui tombe dans les « sans chaîne » (9 → 10), et exactement le cas que le
      contrat existe pour attraper.

      **La première cause n'est PAS la dérivation, c'est le corpus normalisé** :
      `RiftboundCardNormalizer` ne lit ni `effect` ni `mightBonus`, les deux champs de la source qui
      portent l'**Effect Text** (règle 136) et le **Might Bonus** (137) des Equipment (150.2). Mesuré :
      **40 cartes** — la totalité des Equipment du corpus —, 32 Effect Texts absents du texte
      normalisé sur 32, 15 decks sur 36 concernés, et sur ce deck **16 exemplaires sur 39**
      (+19 de Might Bonus, 9 par les trois B.F. Sword ; `Brutalizer`, `Doran's Shield [Tank]`, et surtout
      `Eye of the Herald` — « *When I move, play a Recruit token* » — l'**écouteur** de la seule
      chaîne `event:move_completed` que ce deck aurait, `Azir, Sovereign` la fournissant déjà).
      Trois autres causes, plus bas dans la pile : une condition `event_occurred` (« *use only if
      you've played an Equipment this turn* », la Legend) n'entre jamais en `requires` — 14 cartes,
      18 occurrences, la colonne `condition_enabling` toujours vide ; `keyword:` n'est **écrit par
      personne** (112 nœuds `grant_keyword` sur 92 cartes, la lecture est placée après un
      `continue` qui l'écarte — et l'étape 12 affirmait le contraire) ; et « *pour chaque Equipment
      que vous contrôlez* » (`Arise!`) est le troisième rôle déjà tarifé sur Rhasa.

      **Le point 1 est un chantier à cadrer, avec un ⚖️ avant une ligne de code** : où vont l'Effect
      Text et le Might Bonus dans l'artefact. Pas dans `rules.text` — la 136.2.c en fait les
      capacités de la carte **porteuse**, inactives autrement (136.2.b), et « *this* » y désigne
      l'attachement (136.2.d) : concaténé, « *When I move* » se lirait comme le Move du gear, et la
      grammaire produirait 40 artefacts structurellement valides et sémantiquement faux. La forme
      rule-grounded est une **section à part** de la carte normalisée et de l'artefact, analysée par
      la même grammaire, plus un champ numérique nullable pour le bonus, fondé sur la 137. Ensuite
      seulement l'index a sa question : ces capacités produisent et écoutent **sous condition
      d'attachement**, donc derrière un `event:attach` — l'`[Equip]` de la carte, ou le
      `[Weaponmaster]` que la Legend de ce deck donne à ses tokens (821.1.b).

      Rien n'a été écrasé : `remeasure` 384 valeurs / 0 écart, aucun dictionnaire complété, le
      normaliseur intact, aucun playbook écrit à la main. La moitié mesurable est publiée avec — le
      critère générique **sature** sur cette liste (0,9923 de mains jouables T1 sans mulligan, 15
      cartes à 1 sur 39) et `unplayable_first_turn` y mulligane trois mains sur quatre en écartant
      précisément les 3+ que le guide nomme (`Arise!`, `B.F. Sword`). L'instruction complète :
      `document/deck-analyse/limits.md#derivation-contre-guide-azir`.

      **RÉPONDU LE MÊME JOUR PAR LA TASK-20, ET LE REFUS TIENT — sous un motif plus précis.**
      Les points **1 et 3** sont fermés : l'Effect Text (136) et le Might Bonus (137) entrent dans
      le corpus, avec la forme que le ⚖️ avait tranchée — carte normalisée, deux colonnes
      d'entité, fiche de carte, et une **section à part** de l'artefact (`effectTextAbilities`,
      schéma **2.151**) analysée par la même grammaire ; et `keyword:` est enfin écrit (la lecture
      de `grantedKeywordId` était placée après un `continue` qui la rendait inatteignable,
      `provides` 55 → **67 clefs**). Les points **2 et 4** restent ouverts, délibérément.

      **La chaîne du guide apparaît, et c'est le seul mouvement du corpus** :
      `riftbound:deck:interactions` ne déplace **qu'Azir** sur les 36 decks (trigger 0 → 1), et
      `--detail` publie `event:move_completed`, `sfd-177-221 → sfd-153-221`. Trois playbooks sur 26
      bougent, tous par une seule carte (`Last Rites`), **aucun ne change de plan**. Le corpus reste
      à **26 playbooks sur 36**.

      **Et la dérivation refuse encore, sous `practically_inert`** : le lien de l'étape 14.1 mesure
      `nominal(2/2)`. Deux choses sont **instruites et non tranchées**, avec leurs règles, dans
      `document/deck-analyse/limits.md#derivation-contre-guide-azir-task20` — ce sont deux ⚖️ pour
      Raulnet :

      - **ce `nominal` est douteux.** `ChainLink` confronte les types de la **carte** ; or dans une
        section d'Effect Text « *I* » désigne le **porteur** (136.2.d, et 718.3/719.1 depuis
        l'autre bout), donc l'unité sur laquelle le gear est équipé — jamais le gear, qui « *cannot
        be moved separately from the Top-Most Card* » (718.5.c). Corrigé, le lien serait
        `practical`. Le faire en passant aurait déplacé la mesure de lien de tout le corpus dans le
        commit qui fait entrer la donnée ;
      - **la chaîne a 0 exemplaire fournisseur au main deck** (`Azir, Sovereign` est la Legend),
        donc elle retomberait de toute façon sur le cas à **bout garanti** que l'instruction du
        matin nommait comme la chose à ne pas reperdre le jour où cette chaîne existerait
        (`#derivation-contre-guide-azir-garanti`). Ce jour est arrivé.

      Aucune confrontation en simulation n'a été faite, et c'est une conséquence : `mulligan:measure`
      en croisé demande un `keeps_for:…`, donc un playbook. Ce qui a changé est qu'il existe
      désormais une clef à passer à `--chain1`, ce que l'instruction du matin donnait comme
      impossible.
- [ ] **La boucle de confrontation du plan**, temps 2 et 3 du cycle. En simulation, l'outillage
      existe déjà pour le mulligan (`measure` chiffre la politique du plan, `oracle` son écart au
      plafond) ; il manque son équivalent pour le reste du plan à mesure que le moteur sait jouer
      plus de cartes. **Le troisième temps a désormais sa donnée** : « Persister le
      `MulliganOutcome` » (ci-dessous) est livré, et une partie jouée dit maintenant quel plan —
      et quelle **version** de ce plan — l'a fait décider, à côté des cartes qu'elle a écartées.
      L'écart entre le plan dérivé et ce qui a été joué est donc observable ; ce qui manque est
      **le lecteur**, c'est-à-dire la requête ou l'écran qui rapproche `detail.plan` du playbook
      courant et chiffre la dérive. Un écart documenté **rouvre l'étude** ; on ne retouche jamais
      un résultat pour qu'il colle.

      **L'écran qui manque est nommé et non rendu** (le front est en pause) : le tiroir de journal
      de la vue de partie sert déjà `detail`, donc une ligne de mulligan pourrait lire « a écarté
      2, sous le plan *X* version *V* » — et signaler en rouge une version qui n'est plus celle du
      fichier. La route et le champ existent ; seul l'affichage manque.
- [ ] Construire les critères **autres que la chaîne** dans `RiftboundSeatPolicyResolver`. Un plan
      qui nomme un critère de combo se replie en silence aujourd'hui ; seul le critère de chaîne
      est câblé, parce que `DerivedChain` est le seul endroit qui produise le critère *et* la
      politique depuis une dérivation unique.
- [x] **Persister le `MulliganOutcome` — livré (task-15, 2026-08-15), et l'item était faux aux
      trois quarts.** Il affirmait que « les deux chemins HTTP jettent ce retour » ; la
      vérification en base sur une partie réelle dit le contraire, et depuis longtemps :
      `session_decisions.detail` porte `setAside` et `drawn` (chemin humain depuis `2dfd3d3`,
      chemin CPU depuis `6190ce5`) et `decided_by` porte la politique qui a **réellement** répondu.
      L'item s'était fermé tout seul par la task-14, exactement là où son propre énoncé le
      conditionnait — « tant que `deck_plan` se replie sur tout le corpus ».

      **Trois textes cherchaient l'information dans le SNAPSHOT et concluaient de son absence là
      qu'elle n'existait nulle part** : cet item, le docblock `#repli` de
      `RiftboundSeatPolicyResolver` (qui citait en prime une méthode `::decideFor()` inexistante)
      et `.agent/database.md`. Les trois sont corrigés. La leçon se garde : l'état est dans le
      snapshot, le **choix** est dans le journal, et chercher l'un à la place de l'autre fait
      conclure à un trou qui n'est pas là.

      **Ce que la task a réellement ajouté est la VERSION du plan**, la seule chose qu'aucun champ
      ne pouvait dire et que « Le cycle du plan » exige mot pour mot. `decided_by` nomme le critère
      (`keeps_for:chain_distance:…`), jamais le fichier qui l'a produit — or un critère se compare
      au playbook *courant*, ce qui cesse d'être juste dès la première re-dérivation, et le bornage
      du ⚖️ n°1 a déplacé **quatre** plans sous des listes inchangées.

      | Décidé (Raulnet, 2026-08-15) | Ce qui a été écrit |
      |---|---|
      | ⚖️ A — ce qui identifie une version | `derivedFrom.contentFingerprint`, une empreinte du **contenu dérivé**. `list.fingerprint` identifie ce qui a été *analysé* et ne suffisait pas ; `derivedAt` ne date qu'au jour |
      | ⚖️ B — la forme dans `detail` | `plan: {slug, version}` et **pas** le critère, que `decided_by` porte déjà — deux vérités à tenir d'accord pour aucune question de plus |
      | Périmètre | écrire la version **maintenant** : chaque partie jouée sans elle est perdue pour le temps 3 |

      **La subtilité qu'il a fallu résoudre, et elle est structurelle** : une empreinte ne peut pas
      porter sur un contenu qui la contient. Elle porte donc sur le payload dont les **deux** champs
      remplis par l'écrivain (`derivedAt`, `contentFingerprint`) sont neutralisés — exactement
      l'objet que `dateFor()` comparait déjà, d'où une normalisation **commune** plutôt que deux qui
      divergeraient. Sans quoi la date se justifierait par l'empreinte et l'empreinte par la date.

      **Mesuré** : re-dérivation du corpus = **25 fichiers, 25 insertions, 0 suppression** — une
      ligne chacun, `derivedAt` inchangé, ce qui est la preuve d'idempotence rétroactive ; second
      passage = `0 écrit, 25 inchangé`. Le dry-run est intact — **236 → 236** lignes de
      `session_decisions` sur 20 000 parties, à 6 527/s.

      **Écarté nommément** : le `Boardgame` 1.12, refusé sur doctrine et non sur coût — l'effet de
      la 117 est déjà dans l'état, *quelles* cartes ont été écartées n'est nécessaire à aucune
      reprise, donc c'est de l'historique et pas de l'état ; et le journal parallèle, refusé par
      §12.12 sans qu'il faille l'instruire. L'instruction complète est dans
      `docs/tasks/task-15-persister-le-mulligan-outcome.md`.
- [ ] `against` — le plan qu'on **croit** affronter. Il reste `null` : la couche d'inférence en
      partie n'existe pas, et lire le playbook d'en face serait regarder la liste de l'adversaire.
- [ ] Un `slug` en colonne sur `Deck`. Il se redérive du nom aujourd'hui
      (`RiftboundDeckListParser::deckSlugFromName()`), ce qui est exact sur les 36 listes actuelles
      — toutes en `_` — et cesserait de l'être au premier fichier nommé avec un tiret, en rendant
      « pas de playbook » : une réponse plausible et fausse.

### Ce qu'une étude externe du playbook a ajouté

Une étude commandée hors du dépôt (`.local/Playbook/playbook_etude.md`, non suivi) a été relue
contre le projet le 2026-08-14 — et la première relecture s'est trompée sur le point principal,
corrigée le jour même par Raulnet. **Son approche est la bonne : dériver le playbook depuis
l'étude du deck, puis le confronter** — c'est « Le cycle du plan » ci-dessus, et la relecture
avait tort de le refuser au nom d'une guideline elle-même fausse. Ce qui reste refusé est le
*comment*, pas le principe : des poids d'évaluation choisis et figés dans le JSON du playbook
(`.agent/ai.md` : jamais de score en dur — les poids vivent dans `HeuristicWeight` et se règlent
contre un taux de victoire mesuré, c'est-à-dire par la même boucle de confrontation), les deux
moitiés du mulligan fusionnées là où le tableau ci-dessus les sépare, des formules qui recouvrent
des KPI existants sans fondement de règle, un modèle du jeu qui n'est pas Riftbound (mana unique,
déplacement, éléments inexistants), un AST qui n'est pas le CardAst réel, et une « implémentation
intégrale » dont les morceaux décisifs sont des stubs. **Deux idées sont du gain net**, reportées
ici parce qu'un fichier hors dépôt ne survit à rien — toutes deux dans la couche `CardKnowledge`
(phase 3, `docs/PROJECT_GUIDELINES.md`), qui est précisément l'étude dont le playbook se dérive :

- [ ] **Le graphe de synergies par appariement événement → écouteur.** « Quelle carte émet ce
      que celle-ci écoute » est devenu un **fait dérivable des artefacts** depuis la task-04
      tranche 2 : `GameEvent` nomme ce qu'un geste émet, `TriggerNode.subject` (schéma 2.150) dit
      ce qu'un déclenchement attend et où. C'est la version rule-grounded du
      `Match(outputs, inputs)` de l'étude : une arête est une correspondance constatée, jamais un
      score choisi — l'étude pondérait les siennes à `0.5`/`0.2`, précisément ce qu'un seuil non
      mesuré n'a pas le droit d'être ici. Ce qui le débloque : rien côté données (les deux champs
      existent) ; c'est le premier morceau de `CardKnowledge` qui soit devenu écrivable, et il ne
      doit pas s'écrire avant que la couche existe.
- [ ] **La détection de combos comme cycle orienté dans un graphe de causalité**, sous condition
      de bilan de ressources ≥ 0 sur le cycle. C'est une formalisation correcte pour donner un
      **producteur à `card_combos`**, table écrite et sans écrivain. Elle suppose le graphe
      ci-dessus *et* un bilan entrées/sorties par carte que le CardAst ne type pas aujourd'hui —
      c'est cette seconde moitié qui manque, pas l'algorithme de cycles. L'« implémentation »
      de l'étude sur ce point est un stub qui retourne un exemple codé en dur : l'idée est
      retenue, pas son code.

      **Où le stocker — tranché d'avance (Raulnet, 2026-08-15, en regardant la task-14 tourner)** :
      un combo est une propriété des **cartes**, pas d'un deck — la même série de cartes se
      retrouve dans plusieurs decks, et le stocker par deck la dupliquerait 34 fois. Il se calcule
      donc une fois au niveau du jeu et s'écrit dans `card_combos` ; l'étude d'un deck n'en stocke
      que l'**intersection** (lesquels ses listes contiennent, en combien d'exemplaires, avec
      quelle probabilité d'assemblage — l'hypergéométrique sur *ses* comptes). L'argument n'est
      pas la performance (tout se recalcule en secondes, et ce dépôt se méfie des optimisations
      non mesurées) mais l'**identité** : un combo en base a un nom stable qu'un playbook, un
      snapshot ou une mesure peuvent citer — indispensable au temps 3 du cycle du plan. La
      discipline sera celle de `game_rules` : table entièrement dérivée, reconstruite idempotente
      par une commande, jamais saisie à la main. Producteur visé : le dériveur de playbook v2,
      quand la couche `CardKnowledge` existera.

### Ce que les études deck-catégories ont ajouté (2026-08-15)

Deux études commandées hors dépôt (`.local/DeckGuide/`, non suivi — d'où ce report : un fichier
hors dépôt ne survit à rien), relues le jour même. La **documentaire**
(`etude-riftbound-taxonomie-decks-RESULTATS.md`, 64 decks sourcés, fenêtre OGN→VEN, chaque terme
avec son décompte de sources) fait foi ; la **théorique** (`deck_type_categorie_etude.md`) garde
deux idées et ses scores sont refusés. Le refus est le même que pour l'étude playbook : un
`GO_WIDE: 0.94` est un seuil choisi — la forme licite est la **position dans une distribution du
corpus** (`deck-baseline` : un rang et son dénominateur, jamais une note).

- [ ] **La taxonomie cible de l'`archetype` dérivé a 5 axes, pas un champ** — le successeur de
      l'aveu `underived` de la task-14. Résultat central de l'étude : la communauté classe par
      **identité** d'abord (Legend / paire de domaines), le comportement est un axe indépendant —
      la même Legend porte des constructions opposées (Kai'Sa « control » ET « aggro », sources
      croisées). Les axes : Identity / Archetype (1 valeur : aggro, tempo, midrange, control-hold,
      combo) / Strategy (0..n : ramp, go-wide, protect-the-carry, engine, mill-burn) / Play Style
      (proactive, reactive, hybrid) / Win Plan. **L'axe Identity est dérivable dès aujourd'hui** :
      Legend, Champions et paire de domaines sont des faits de la liste — et le Primer officiel
      fait de la paire de domaines un **encodage de posture** (Fury→conquer, Calm→hold), donc un
      signal rule-grounded gratuit. Les autres axes attendent leurs fondateurs (CardKnowledge,
      simulation).
- [ ] **Les Win Plans de l'étude s'ancrent sur des faits du moteur**, et c'est ce qui les rendra
      confrontables : Battlefield Hold = la 469.2 (écrite), Deck-out = le chemin Burn Out (le seul
      qui finisse une partie aujourd'hui), Showdown Value et Fast Points Race = task-06, Explosive
      Turn = les cycles de `card_combos` ci-dessus. L'axe natif **Conquer/Hold** (officiel, la
      dichotomie structurante du jeu) est la projection à retenir — « aggro » et « control »
      importés s'y traduisent (conquête rapide / tenue), et le moteur mesure déjà la moitié Hold.
- [ ] **La correspondance stratégie ↔ données existantes**, première étape dérivable : Engine ≈ un
      plan de chaîne `trigger_enabling` (les 25 playbooks d'hier — l'étude confirme le critère :
      avantage **incrémental**, là où Combo est un événement **discret**, c'est-à-dire un cycle de
      `card_combos`) ; Recursion ≈ les clefs `zone:self:trash` de l'étape 12 ; Mill/Burn ≈ le
      keyword officiel Burn (VEN) qui alimente la trash — **faux ami à ne jamais reperdre : dans
      Riftbound, Burn n'est PAS des dégâts directs** (pas de total de vie), le dictionnaire
      d'effets du corpus est déjà du bon côté (rule 440).
- [ ] **Le jeu d'étalonnage étiqueté** — l'idée retenue de l'étude théorique : 20-30 listes
      réelles dont l'auteur nomme l'archétype (Piltover Archive, URLs dans l'étude), comme
      **intrants de contrôle** de la future dérivation — le contrat de la task-14 étendu aux
      archétypes : si la dérivation ne retrouve pas l'étiquette de l'auteur, l'écart s'instruit,
      il ne s'écrase pas. Les étiquettes viennent avec leur statut de preuve
      (OFFICIAL/COMMUNITY/INFERRED/CROSS-TCG, décompte de sources) — un vocabulaire fermé se
      construit sur les attestés, et les 0-source de l'étude (Go Tall, Attrition, Toolbox, Burn
      au sens dégâts) n'y entrent pas.
- [ ] **La ban list 1v1 au 24/07/2026 est dans l'étude, sourcée et recoupée** (10 cartes, dont 7
      d'Origins bannies 5-9 mois après sortie). `card_legality` est saisie à la main **par
      design** — c'est exactement la donnée qu'elle attend, avec le format nommé. À saisir en
      rapprochant les noms du corpus ; l'étude rappelle aussi pourquoi la légalité ne se déduit
      jamais du pool (règle déjà écrite dans `.agent/database.md`).

### ⚠️ 2026-08-16 — le JS de la vue de partie a été SUPPRIMÉ en entier

Décision de Raulnet, le soir : **on supprime tout le JS du boardgame et on reprend étape par
étape**. Le motif est que ces modules portaient trop de logique métier — surlignage des cartes
jouables calculé à l'écran, modale de paiement qui pré-choisissait les runes, consommation directe
de `legalActions`. Ils se réécrivent **interaction par interaction**, sur un principe unique : **le
JS rend et envoie un geste, il ne décide rien** — pas de légalité calculée dans le navigateur, pas
de choix pré-fait.

**Le HTML et le CSS sont conservés**, intégralement : le gabarit, ses crochets `data-*`, ses hôtes
vides, la modale de retour arrière, le thème et les `rb-bd-*.css`. C'est le shell contre lequel les
modules reviendront.

**Les paragraphes ci-dessous décrivent des modules qui n'existent plus** (`session-play.js`,
`session-highlight.js`, `session-drag.js` et les huit autres). Ils sont gardés **comme historique de
ce qui avait été appris**, pas comme description de l'écran courant — et les **remontées au design**
qu'ils portent restent valables : ce que le thème n'a pas, il ne l'a toujours pas.

**La tranche 1 est livrée le même jour** (`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`) :
le squelette — charger l'état, rendre le plateau, avancer d'un tour à la fois derrière un bouton —
sept modules sous `public/js/session/` et **aucun geste de jeu**. Les sept tranches suivantes y sont
ordonnées, avec le ⚖️ de la cinquième (le PLAY, qui retire `legalActions` et `pay:N`) à poser avant
de l'écrire.

**La tranche 2 suit dans la foulée** — le Mulligan (117), donc le premier geste que ce front envoie
et le premier `422` qu'un joueur y lit : la modale n'applique **aucun** plafond (117.1 est une règle,
elle est au moteur), elle **compose** l'identifiant canonique `declared:…` au lieu de le chercher
dans `legalActions`, et le refus s'affiche dans la modale avec son code fermé et sa règle.

**La tranche 3 ajoute le premier geste du TOUR** — finir le sien (305), et c'est **un seul** bouton
parce que « passer » et « finir le tour » sont le même mot : la Main Phase est la seule position qui
attende un joueur (410.1), donc la passer termine ce qui restait à décider. Il est toujours présent,
actif quand `awaiting` nomme ce siège, et **éteint avec la ligne d'attente pour `title`** — ce qui
n'est pas une légalité calculée à l'écran mais `awaiting` rendu une seconde fois, sous forme
d'affordance. Il n'envoie **que** la 305 : `chain:pass_priority` (339) et `showdown:pass_focus`
(347.2) sont deux autres passes et deux autres tranches, et un test unitaire tient les deux cas.

> **Amendement du 2026-08-20 (sous-tranche 5.4)** : ce bouton porte désormais **deux** verbes — sous
> une attente `reaction` il dit « Passer » et envoie `chain:pass_priority` (338.1.b, 339), et le
> bandeau `.rb-bd-turn__alert` de la task-12 (« Vous pouvez réagir », 309.1.a) a enfin son
> producteur. Ce n'est pas un second bouton : UX §41 veut l'action qui permet de continuer toujours
> au même endroit, donc c'est le **verbe** qui suit `awaiting` et non le nombre de contrôles. Le
> reste du paragraphe tient mot pour mot, `showdown:pass_focus` compris — les trois passes restent
> trois identifiants, et le test unitaire en tient maintenant trois.

**La tranche 4 rend le premier geste qui touche une RESSOURCE** — les deux capacités de la 164.2
(épuiser une rune pour 1 Energy, la recycler pour 1 Power de son domaine) et leurs deux annulations,
au clic gauche, au clic droit, et au clavier. Elle porte aussi un **correctif transversal décidé par
Raulnet** : la modale de détail d'une carte ne s'ouvre plus au **clic** sur cet écran — un clic sur
le plateau est un geste de jeu, et elle s'ouvrait par-dessus — mais à la touche `I`, sur la carte
survolée ou focalisée. Trois remontées au design en sortent : une rune **flottante** (recyclée et
encore reprenable) n'a aucune marque dans le thème alors que les compteurs la comptent, le curseur
du plateau promettait un clic sur toute carte des deux sièges, et la modale partagée **ne finit
jamais son ouverture** sous ce thème — donc ni `Échap` ni `hide()` ne la referment, ce qui vaut
probablement aussi pour les écrans de deck.

### Indicateur de tour (§12.9, section 29 du thème)

Trois des cinq repères que la spec décrit sont rendus ; deux n'ont pas de producteur, et
**afficher un repère que rien ne pilote serait pire que l'absence** — il dirait toujours la même
chose et se lirait comme un état.

- [x] Le tour (315+), la main (312, servie par `awaiting.seat`), la séquence de phases

      **À remonter au design** : les quatre phases d'avant la Main s'affichent par leur initiale
      (A, B, C, D) et seules Main et Ending gardent leur nom — décision d'affichage de Raulnet du
      2026-08-16, que la section 29 du thème appelait déjà (« sept phases toutes lisibles, c'est
      sept fois rien de lisible ») sans la rendre. Elle vit dans `session-play.js` en attendant,
      et le nom complet reste porté par `title`/`aria-label` sur chaque segment.
- [x] **La bande d'état de 310 — allumée par la task-11.** `closed` est dérivable et **vaut enfin
      `true` par moments** : un sort finalisé tient la Chain pendant toute la fenêtre de Reactions
      (task-04), là où la task-03 ne la fermait que le temps d'un paiement. C'est le premier état
      Closed qu'un joueur peut réellement observer. Le plateau porte désormais `data-state` avec
      les quatre valeurs de la règle (`neutral open` … `showdown closed`), ce qui est le
      vocabulaire que les deux sélecteurs du thème lisent chacun par un bout.

      **`showdown` a cessé de valoir `null` avec la task-06 (tranche 2), et le pari de la task-11 a
      payé sans qu'une ligne de JS ne bouge.** `reflectTurnState()` dérive `data-state` de
      `projection.state` (`showdown === true ? 'showdown' : 'neutral'`), donc le plateau porte
      désormais `showdown open` et `showdown closed` **par le seul fait que le serveur les sert**.
      C'est le bénéfice, constaté plutôt qu'espéré, d'avoir servi les quatre valeurs de la 310 avant
      d'en avoir le producteur.

      **Et le `null` du payload était le bon aveu**, ce qui se vérifie après coup : il disait « je ne
      modélise pas la question » là où `false` aurait affirmé « il n'y a pas de Showdown ». Le champ
      a changé de type en gagnant son producteur et **un test l'a vu** ; un `false` posé d'avance
      serait passé de faux à vrai sans que personne ne remarque qu'il avait menti entre-temps.

      **Vérifiée et non réécrite par la task-12** (tranche 2), ce qui était la bonne issue : les deux
      lecteurs de `projection.state` — la bande du bandeau et le `data-state` du plateau — étaient
      déjà justes. Ce qui manquait était la preuve aux DEUX bouts, et deux tests neufs la posent :
      Neutral Open après un `[Add]` seul (la bande se tait, 310.1) et Closed pendant un paiement
      (354.1). Le troisième bout, la fenêtre de Reactions, était déjà tenu par
      `GameSessionPlaySpellTest`.
- [ ] **`.rb-bd__waiting` — « l'IA calcule ».** Aucun moment de calcul asynchrone n'existe :
      `advance()` fait décider les sièges CPU **dans la requête**. Une barre indéterminée
      permanente affirmerait un calcul qui n'a pas lieu. Elle arrive avec une IA qui réfléchit
      assez longtemps pour qu'on l'attende — donc avec `SearchEngine`.
- [x] **`[data-playable]` et l'atténuation des cartes injouables — livrés ENSEMBLE (task-11)**,
      comme cette entrée l'exigeait. `session-highlight.js` est le seul endroit qui pose les deux,
      ce qui rend la contrainte structurelle plutôt que verbale : la marque vient de
      `legalActions[].instanceId` et de rien d'autre, et elle couvre le plateau **et les deux
      mains**.

      **Deux choses trouvées en la posant, qui ne se devinaient pas.** D'abord, le thème ne
      connaît `[data-playable]` que sous sa forme **négative** : il atténue ce qui ne le porte
      pas, et rien ne marque ce qui le porte. Or l'atténuation ne se déclenche qu'en Closed ou
      en Showdown — donc en Neutral Open, c'est-à-dire presque toute la partie, le joueur n'avait
      **aucun** signe de ce qui est jouable, ce que UX §17 et RFT-UX-003 exigent en REQUIS. La
      marque positive est en CSS custom (`rb-bd-play.css`) et **doit remonter au design**.
      Ensuite, l'atténuation du thème est ancrée sur `.rb-bd` : la main est un overlay hors du
      cadre, donc hors de portée — et c'est justement la zone où « laquelle puis-je jouer ? » se
      pose (UX §15).

      **Deux autres remontées au design, trouvées par la task-12 et rangées ici parce que c'est où
      elles se relisent ensemble.** D'abord, **`/design/board-kit.html` n'existait pas** : §12.13 le
      désigne comme l'épreuve de référence des HUIT composants du plateau interactif, et la
      resynchronisation du 2026-08-14 n'a livré que la **section 30 du CSS**. La structure HTML de la
      chaîne a donc dû être dérivée des sélecteurs eux-mêmes — ce qui marche, mais ne vérifie rien :
      les tasks 12 et 13 consomment un vocabulaire dont personne n'a monté l'épreuve. **Livrée le
      2026-08-19** (resynchro design du même jour, avec `toast.html` / `toast-variants.html` et la
      section 31 du thème) : la structure dérivée reste à confronter à l'épreuve, ce qui est un
      travail de relecture nommé et non fait. Ensuite, et
      c'est ce que cette dérivation a trouvé, **la section 30.1 positionne `.rb-chain` et
      `.rb-chain-veil` en absolu sans qu'aucune règle ne déclare de bloc conteneur** : sans ancre,
      les deux se résolvent contre le viewport et le voile couvre l'écran entier, c'est-à-dire
      exactement la modale que §12.13 refuse d'en faire. Celle-là seule n'a **pas** à être corrigée à
      la source — §12.13 écrit que les positions sont légitimement du CSS de page, et l'ancre vit
      dans `app.css`.

      **Le Standard Move s'y est marqué tout seul (task-06, tranche 1)** : une action
      `move:{id}:{location}` porte son `instanceId` comme les autres, donc l'unité déplaçable
      s'allume sans un cas particulier. Ce qui **manque** est l'autre moitié du geste — `[data-playable]`
      dit *quelle carte*, jamais *vers où*, et la 144.4 offre plusieurs destinations. Deux rendus
      nouveaux sont donc **nommés et non écrits** (front en pause) : une affordance de destination,
      qui n'a aucun composant dans le thème, et le fait que `session-turn.js` lise
      `view.selection.action` au **singulier** — une unité à deux destinations produit deux entrées
      de même `instanceId` et l'écran n'en montrerait qu'une, silencieusement. À remonter au design
      avec la marque positive ci-dessus.

      <a id="poser-une-carte"></a>
      **Un rendu est LIVRÉ, et il a demandé une tranche moteur d'abord — « poser une carte »
      (355.2, demande de Raulnet du 2026-08-16).** Une unité choisit désormais où elle entre — sa
      Base ou un Battlefield qu'elle contrôle, la 355.2.a mot pour mot — et le geste est un
      glisser-déposer : on prend la carte, on la pose, l'annonce et le choix se font ensemble, ce
      que la règle décrit (la 355.2 est l'étape 2 du Process of Play, faite à l'annonce).

      **Ce qui manquait n'était pas le front mais la QUESTION** : `PlayLocation` portait les deux
      formes depuis la task-03 et `PlayCard` refusait déjà la mauvaise, mais
      `RiftboundPlayableCard::location()` rendait `base()` en dur — le cas légal levait même une
      `LogicException`. La task-06 avait fait tomber le dernier obstacle (`Battlefield::$units`,
      puis un contrôleur) sans que personne ne rouvre la question.

      L'action porte la destination — `play:{instance}:{location}` — et **pas une attente de plus** :
      un choix fait à l'annonce se porte par l'action qui annonce, exactement comme
      `move:{instance}:{location}` le fait pour la 144.4. Un **sort** garde `play:{instance}` tout
      court : la 355.2 dit « *For Units* », et lui donner une destination nommerait un choix que la
      règle ne lui offre pas.

      **Trois choses trouvées en le posant, dont deux qui ne se devinaient pas.**

      - **Les bandes de Battlefield étaient rendues VIDES**, et c'est un défaut plus vieux que la
        tranche : depuis le Standard Move de la task-06, une unité qui marchait sur un battlefield
        **disparaissait de l'écran** alors que le moteur la rangeait bel et bien. Le drop l'aurait
        rendu spectaculaire — la carte se serait évaporée au bout du geste qu'on venait de faire.
        `buildBattlefields()` les peuple, en lisant `controllerIndex` et jamais une convention de
        position : la 141.1.a.1 met les unités des deux joueurs au même endroit ;
      - **le thème avait posé `.is-dragging` D'AVANCE**, dans `rb-bd-hand.css`, sous un commentaire
        qui disait « pour que le glisser-déposer n'ait pas à réécrire la géométrie quand il
        arrivera ». Il est arrivé, et il l'emploie tel quel — la seule marque des trois qui n'ait
        rien coûté ;
      - **le chemin sans souris a dû S'ÉTENDRE et pas seulement survivre.** Le panneau de sélection
        rendait UN bouton `Play` (un `find()` sur `legalActions`) ; avec deux Locations il en aurait
        joué une en silence. Il en rend un par destination — c'est le défaut que cette section avait
        prévu pour `move:`, arrivé ici en premier.

      **À remonter au design** : le thème allume un emplacement valide sur `.rb-bd__slot`
      (`.fx-drop`, RFT-UX-004), mais une case de Battlefield est un `.rb-bd__bf` et n'en est pas
      un ; et il n'a aucun **état de survol** pour dire *laquelle* de ces cases recevra la carte.
      Les deux vivent dans `rb-bd-drop.css` en attendant.

      <a id="cibler-au-clic"></a>
      **Un rendu de plus est NOMMÉ et non écrit — « cliquer une cible » (355.8, task-16).** Le
      producteur existe côté serveur et le contrat est complet : `awaiting.kind` vaut `target`,
      `legalActions` porte des `target:{rang}:{instance}` avec leur `instanceId`, leur `cardId`,
      leur `name` et leur `location`. `session-highlight.js` allumera donc les cibles **sans un cas
      particulier**, puisqu'il ne compare que des `instanceId` — c'est la troisième fois que cette
      discipline paie. Ce qui manque est ce que le thème n'a pas :

      - **une affordance de CIBLE, distincte de `[data-playable]`.** Marquer « on peut jouer ceci »
        et « on peut viser ceci » du même trait ferait lire une désignation comme un coup ;
      - **de quoi montrer POUR QUELLE instruction on vise**, quand une carte en demande plusieurs.
        `Icathian Rain` (ogn-248-298) pose **six** choix d'affilée, et le `stepIndex` est servi à
        côté de chaque action précisément pour ça — un écran qui l'ignorerait afficherait six fois
        la même question ;
      - **de quoi dire ce que la cible va subir.** L'action ne le porte pas, et délibérément
        (`RiftboundTargetActions` `#pas-la-carte`) : c'est la Chain que `projection.chain` sert déjà
        qui le dit, donc c'est la surimpression de §12.13 qu'il faut relier au surlignage.

      À remonter au design avec la marque positive ci-dessus, et **avant** que le plateau ne
      reprenne : un joueur à qui l'on demande de viser sans lui montrer quoi est bloqué, là où les
      manques précédents ne coûtaient que de la lisibilité.

      <a id="pourquoi-pas-jouable"></a>
      **Et le manque symétrique de la marque positive : POURQUOI une carte est grise (2026-08-16,
      demande de Raulnet née de sa session 20 — « je ne peux pas jouer `Overzealous Fan` et rien ne
      me dit pourquoi »).** `[data-playable]` marque ce qui EST jouable ; l'absence d'une marque
      n'est pas une raison, et le front ne pouvait pas en fabriquer une — il ne connaît que
      `legalActions`, et une liste ne dit jamais pourquoi quelque chose n'y figure pas.

      **La DONNÉE est livrée, le rendu est nommé et non rendu.** Chaque carte de la main du
      spectateur porte un `unplayable` (`null` quand elle est offerte, sinon
      `{layer, reason, rule, detail}`, vocabulaire fermé du moteur — `.agent/routing.md`), et
      `session-play.js` l'imprime dans un `console.info` au clic. C'est assumé comme un **outil de
      mise au point** : aucun pixel, aucune classe, aucun composant, parce que le thème n'a rien
      pour dire « voici pourquoi celle-ci est grise » et que l'inventer dans `app.css` est ce que
      `.agent/frontend.md` interdit.

      Ce que la spécification doit prévoir, et que la donnée rend enfin possible :

      - **une affordance de raison sur la carte atténuée** — la couche décide de ce qu'un joueur
        fait ensuite (attendre son tour, préparer une rune, ou renoncer à la carte pour toute la
        partie), donc les cinq ne se dessinent pas pareil ;
      - **une place pour le motif**, qui est un identifiant du moteur et non une phrase : le
        traduire à l'écran est une décision de design, pas une décision de moteur — le serveur ne
        sert que l'identifiant, et c'est ce qui garde `riftbound:effects:coverage`, la roadmap et
        l'écran d'accord sur le même mot.

      **Ce que ça a montré du moteur, et qui ne se devinait pas** : `PaymentSolver::options()` rend
      la liste vide dans **deux** cas que rien ne distinguait — un coût illisible (163.2, les 41
      bi-domaines à Power non nul) et un coût simplement impayé. Le premier ne s'ouvrira jamais de
      la partie, le second au tour suivant. Il a fallu servir la raison pour que le besoin de les
      séparer apparaisse ; ils sont deux motifs depuis (`UnplayableReason`).

      <a id="colonne-outils"></a>
      **Un COMPOSANT entier est neuf et à remonter — la colonne d'outils du plateau (2026-08-15).**
      **Sa position est une décision de Raulnet, vérifiée à l'écran (2026-08-16) : tout à gauche
      du cadre, la piste de score à sa droite** — l'ordre des pistes est donc `outils | rail |
      aire de jeu`, porté par l'ordre du document (pas un `order` CSS, qui séparerait le visuel
      de la tabulation) et verrouillé par un test de page. La remontée au design doit porter le
      côté et l'ordre, pas seulement le composant.
      Le thème ne connaît qu'une colonne de chrome dans le cadre 16/9, la piste de score
      (`.rb-bd__rail`, section 27), et n'a **rien** pour les commandes qui agissent sur la *partie*
      plutôt que sur le *jeu* — reprendre plus tôt aujourd'hui, ce qui s'y ajoutera demain.
      `public/css/rb-bd-tools.css` la porte en attendant, et n'est chargé que par la vue de partie :
      la seule règle qui touche au thème est le gabarit de grille de `.rb-bd`, et la poser dans
      `app.css` donnerait une troisième piste à tout plateau rendu ailleurs.

      **La géométrie demandée est tenue, et son coût est nommé** : hauteur de la piste de score
      (une piste de grille s'étire sur tout le cadre), largeur `calc(var(--bd-rail) / 2)` — dérivée
      du rail plutôt que recopiée. Ce qui ne se devine pas : `--bd-w` dérive de `--bd-h`, donc le
      cadre garde ses dimensions et la place vient de l'**aire de jeu**, qui perd ~3 % de largeur
      (28 px à `--bd-h: 900`). L'alternative — poser la colonne hors du cadre — aurait décentré le
      plateau et cassé le seul invariant du composant.

      <a id="rangee-runes"></a>
      **La STRUCTURE de la rangée des runes est une décision de Raulnet (2026-08-16), et elle est à
      remonter avec le reste.** Les trois compteurs — épuisées, recyclées, tri par domaine —
      vivaient DANS la case des runes ; ils en sont sortis pour devenir une case à eux, au même
      rang structurel que la Legend une rangée plus loin. La rangée de niveau 1 est donc
      `deck de runes | compteurs | runes * | trash` en bas, et son miroir en haut.
      Le thème ne prévoit rien de tout ça : sa `.rb-bp__row--lv1` a **trois** colonnes et son seul
      compteur pour cette case est `.rb-bd__pool`, une pastille absolue au bord extérieur. Le
      gabarit à quatre colonnes vit donc dans `rb-bd-runes.css`, pour la raison qui met celui de la
      colonne d'outils dans `rb-bd-tools.css` — une quatrième piste posée dans `app.css` se lirait
      comme un trou sur toute rangée à trois enfants rendue ailleurs.

      Trois choses trouvées en le faisant, dont deux qui ne se devinaient pas :

      - **le gabarit obtenu est celui du niveau 2, mot pour mot**, donc la colonne des compteurs
        tombe exactement sur la case Legend. Elle visait déjà cette largeur (`--bd-card-w` écrit à
        la main « donc celle de la case Legend au-dessus ») ; la grille la lui donne, ce qui rend
        l'alignement structurel au lieu d'approché ;
      - **la moitié haute était asymétrique et personne ne l'avait vu** : l'ancienne colonne était
        collée à gauche des deux côtés, alors que tout le reste de la rangée s'inverse. Le thème
        disait pourtant où elle allait — `.rb-bd__pool` est à droite en haut et à gauche en bas,
        exactement le côté que la case occupe désormais. Les runes se lisent donc de droite à
        gauche dans la moitié haute (`justify-content` inversé), ce qui est la rotation de 180° et
        non un changement de sens de lecture ;
      - **la teinte du tour a dû être étendue à la main** (`app.css`) : elle s'accroche à
        `.rb-bd__slot`, et les compteurs n'en sont pas un — ils ne contiennent aucune carte. Sans
        cette ligne, la rangée se serait teintée aux trois quarts, et c'est un invariant que le
        déplacement aurait perdu en silence.

      **Aucune ligne de CODE de `session-play.js` n'a bougé** (son commentaire, si), et c'est la
      troisième fois que la même discipline paie : tout y est atteint par `data-*` depuis
      `#board`, et les gestes de plateau y sont délégués — donc l'icône de domaine reste
      cliquable où qu'on la range.

      **Le plateau entier atténué n'est pas le défaut que cette entrée craignait**, et la task-12 a
      rendu le cas plus rare encore. La fenêtre de Reactions offre désormais les **deux** gestes de
      la 338.1, donc une carte `[Reaction]` payable arrive avec son `instanceId` et se marque **sans
      un cas particulier** dans `session-highlight.js` — la preuve que « ne comparer que des
      identifiants » était la bonne discipline. Et quand la main n'en porte aucune, le Smart Pass
      fait que la fenêtre ne s'affiche pas du tout. « Tout gris » ne subsiste donc que pour le siège
      qui regarde sans détenir Priority, à qui c'est l'information exacte de la 309.1.a.
- [x] **`Cleanup` (318) n'est pas un `case` de `Phase` — tranché (2026-08-12, sur relecture de la
      règle ; `docs/tasks/task-05`).** La 318-324 relue le confirme : un Cleanup est une Task
      rendue Outstanding après chaque Move, résolution ou transition (319), répétée au point fixe
      (322) — elle court à l'intérieur des phases, pas entre elles. L'enum reste à six ; le
      septième emplacement de l'épreuve est une erreur de la spec de design, à remonter à
      `docs/getdesign.md` comme `.agent/frontend.md` le prescrit, pas à absorber dans le moteur.

### Structure du tour

Le moteur existe (`Game/Turn/`), et c'est bien une **fonction pure** d'un `Boardgame` — pas un
workflow, §12.12 dit pourquoi. Huit positions par tour, dérivées de `Phase::cases()` et
`Phase::steps()` plutôt que recopiées, dont sept portent une tâche imposée et une (la Main Phase)
attend un joueur.

**Ce qu'il fait vraiment, et ce qu'il traverse sans rien faire.** Deux tâches sont nommées et
vides, parce qu'il n'y a pas de moteur d'effets pour les accueillir ; elles restent des `case` et
consomment un snapshot chacune, parce qu'un tour qui sauterait d'Awaken à Scoring aurait l'air
complet et que personne ne saurait plus où les déclenchements doivent aller.

<a id="duree-cpu"></a>
#### Combien dure une partie CPU vs CPU — mesuré le 2026-08-15 (task-07)

> **Cette section est datée d'avant le producteur de la 355.8**, et elle est gardée telle quelle :
> la remesure de la task-16 est juste en dessous (`#duree-cpu-16`), et l'écart entre les deux est
> lui-même le résultat. Un chiffre remplacé en silence ne dirait pas ce qui l'a déplacé.

30 parties par paire, graines 1-30, montées et déroulées par le **vrai** chemin
(`RiftboundStartGameSession` puis `POST /advance` en boucle, un snapshot par pas), sur une base
jetable. **Toutes se terminent.**

| Paire | demi-tours (min / max / moy. / σ) | fins par points | fins par Burn Out | cartes jouées | Moves | Combats |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Zed Champion Deck` | 19 / 64 / **28,9** / 10,1 | **30/30** | 0 | 114 | 54 | 60 |
| `Lux Proving Grounds` / `Garen Proving Grounds` | 19 / 63 / **27,0** / 10,2 | **30/30** | 0 | 168 | 85 | 156 |

**Le chiffre de la task-06 est remplacé** : 71 demi-tours à variance nulle, 100 % Burn Out, un
chiffre daté d'avant les politiques actives. Ce qui l'a déplacé n'est pas la longueur mais la
**source des points** : un Conquer (469.1) donne le contrôle d'un Battlefield, et son détenteur
score ensuite un point par tour au Scoring Step (469.2) — le premier Conquer réussi vaut donc les
huit points en sept tours. La variance nulle a disparu avec lui : elle venait de ce que personne ne
jouait rien, donc la longueur ne dépendait que de la taille des decks.

**Une découverte qui n'est pas une conséquence de la tranche, et qu'il faut lire comme telle** : sur
la première paire, `Lux Proving Grounds` gagne **30/30 dans les deux sens de siège**, et le journal
dit pourquoi — `Zed Champion Deck` ne joue **aucune** carte, ni ne bouge, de toute la partie. Ce
n'est ni un défaut de la politique ni un avantage de position : le corpus n'a que **douze cartes
exécutables** (`riftbound:effects:coverage`), et cette liste n'en contient aucune. La seconde paire
est là pour ça — les deux decks en portent, les deux sièges agissent, et les victoires se répartissent
21/9. **Toute mesure CPU vs CPU est donc d'abord une mesure de ce que le corpus laisse jouer**, et une
paire dont un seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté.

<a id="duree-cpu-16"></a>
#### Ce que la 355.8 y a changé — remesuré le 2026-08-15 (task-16)

**Mêmes graines, même chemin, même script** : la ligne « avant » a été reproduite à l'identique sur
le commit d'avant la tranche (27,0 / σ 10,2 / 21-9), ce qui est ce qui rend la comparaison
lisible — deux mesures d'un même outil et non deux outils.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours (min / max / moy. / σ) | fins par points | cartes jouées | choix de cible | résolutions avec kill | victoires |
|---|---|---|---|---|---|---|
| avant (task-07) | 19 / 63 / **27,0** / 10,2 | 30/30 | 168 | 0 | 0 | 21 / 9 |
| après (task-16) | 19 / 78 / **62,4** / 17,3 | 30/30 | **1 210** | 21 | 107 | **29 / 1** |

**Trois chiffres bougent ensemble, et le troisième explique les deux autres.** Les parties durent
2,3 fois plus longtemps, sept fois plus de cartes sont jouées, et le déséquilibre passe de 21-9 à
29-1. La cause est le **retrait** : `Lux Proving Grounds` porte des sorts qui blessent et qui tuent,
`Garen Proving Grounds` non — donc les unités qui prennent un Battlefield en sont désormais
délogées, la 190.4.c en retire le contrôle au ménage suivant (323.6), et le Hold cesse de rapporter.
Un Conquer n'est plus définitif, ce qui rallonge la partie ; et le camp qui peut défaire un Conquer
adverse gagne presque toujours.

**Ce que ça confirme, plutôt que ce que ça découvre** : la task-07 écrivait qu'« une paire dont un
seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté ». La seconde paire avait été
ajoutée pour que les deux camps agissent — elle mesure maintenant qu'un seul camp peut *retirer*, et
la phrase vaut à l'identique un cran plus loin. **Une mesure CPU vs CPU reste d'abord une mesure de
ce que le corpus laisse jouer**, et il faudra une paire dont les deux camps portent du retrait pour
mesurer autre chose.

**Ce que ça ne dit PAS, et qu'il ne faut pas y lire** : rien de ces chiffres ne juge
`first_legal_target`. Elle vise la première unité de la liste, y compris une amie
(`FirstLegalTargetPolicy` `#aveu`), donc les 107 kills et les 21 choix ne mesurent pas une
stratégie — ils mesurent qu'il s'en produit. Comparer deux politiques de cible demandera une
seconde politique, donc un `CardScorer`.

**Ces chiffres ont été REPRODUITS À L'IDENTIQUE le 2026-08-17** (sous-tranche 5.1.1 de la task-19,
qui fait taper ses runes à une machine avant qu'elle ne pose sa carte), et c'est le résultat : mêmes
graines, même paire, **62,4 / σ 17,3, 30/30, 657 cartes jouées, 21 choix de cible, 107 kills,
29-1**. Aucune colonne d'issue ne bouge — la décision est la même, seule sa forme a changé. Ce qui
monte est ce que la forme ajoute : **3 697 taps**, snapshots 21 319 → **24 463** et
`session_decisions` 5 057 → **8 201** (+3 144 chacun), dont **`kind: pay` 553 → 0**. L'arithmétique
se referme — 3 697 taps moins 553 pas de paiement disparus font exactement les 3 144 pas gagnés.

**Une colonne de la table ci-dessus se lit autrement depuis** : « cartes jouées 1 210 » comptait des
**pas** `play:`, et une carte payable de plusieurs façons en produisait deux (l'annonce puis le
paiement). Le compte de cartes est **657** dans les deux mesures ; le tableau complet est dans
`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, section 5.1.1.

- [ ] **315.2.a.1 et 317.1.a** — « game effects take place ». Les deux tâches restent nommées et
      vides, et la raison a changé : les capacités déclenchées existent (task-04 tranche 2), mais
      aucune du corpus n'écoute un événement de **ces deux moments-là**. Les cinq écoutantes
      écoutent `card_played`, `held` et `permanent_killed` ; `beginning_phase_started` et sa famille
      attendent leurs émetteurs, et un effet **continu** attend un `LayersResolver`. Les deux
      positions consomment
      quand même un snapshot chacune, pour la raison qui n'a pas bougé : un tour qui sauterait
      d'Awaken à Scoring aurait l'air complet et personne ne saurait plus où les déclenchements
      doivent aller — c'est désormais une place réellement occupée ailleurs (le Scoring Step émet).
- [x] **316.3** — le Rune Pool de chaque joueur se vide à l'entrée en Main Phase. **Écrite par la
      task-03** (`TurnTaskId::MainRunePool`), et elle a coûté une subtilité qu'il vaut mieux avoir
      lue : 316.2 rend la tâche Outstanding **dans** la Main Phase, donc cette position du tour est
      la seule à porter une tâche *et* à attendre un joueur ensuite. `TurnTaskId::at()` ne peut pas
      les distinguer — c'est le même endroit et deux moments —, d'où `Boardgame::mainPhaseIsOpen()`
      (un fait, pas une dérivation : la 164.2 peut remplir un pool une seconde plus tard) et
      `TurnTaskId::advancesPosition()`, `false` pour elle seule. Son effet reste invisible tant que
      rien ne peut ajouter de ressources entre la 317.2.d et elle ; elle deviendra observable avec
      la première capacité activable **hors** de la Main Phase.
- [ ] **316.4** — « at the start of Main Phase game effects take place », la seconde tâche que la
      316.2 rend Outstanding. Écartée pour la raison des deux autres tâches vides du tour : il n'y a
      pas d'`EffectExecutor` pour les accueillir. Elle rejoindra 315.2.a.1 et 317.1.a en même temps
      qu'elles, et pas avant — l'ajouter seule coûterait un snapshot par tour pour rien.
- [x] **317.2.b — le Heal de fin de tour, écrit par la task-05**, et il a changé de siège en même
      temps que de statut : ce n'est pas une ligne d'`ExpireTurn` mais la **sous-étape 3c** que la
      317.2.b insère dans l'Ending Special Cleanup (324), à sa place exacte — après 3b (le Kill) et
      avant 4. La numérotation du règlement décide ici d'un comportement et pas d'une organisation :
      soigner avant de tuer aurait sauvé précisément les unités que la 323.5 vient de condamner.

      **Elle a cessé d'être invisible avec la task-16**, et c'est exactement ce que sa propre note
      annonçait. Elle disait « rien n'inflige de dégâts tant que la 355.8 n'a pas de producteur, et
      elle est écrite quand même parce qu'elle est la moitié qui **borne** les dégâts dans le
      temps » : la 355.8 en a un, sept sorts du corpus blessent, et la remesure CPU vs CPU
      (`#duree-cpu-16`) montre 107 résolutions qui tuent sur 30 parties. Sans ce Heal, la première
      unité blessée les aurait accumulés de tour en tour et serait morte sans raison lisible —
      c'est le défaut qui aurait été trouvé cette semaine plutôt qu'écrit d'avance. Le scénario
      rejouable `a sub-lethal wound is healed at the end of the turn` la tient toujours de bout en
      bout.
- [ ] **317.2.c et 317.2.f** — expirer les effets « ce tour », reboucler sur FEPR. Les deux quarts
      restants de l'Expiration Step, nommés dans `Cleanup::expireThisTurnEffects()` et dans le
      docblock d'`ExpireTurn`.

      **La 317.2.c attend un producteur** : un effet à durée suppose un `LayersResolver` (473-480)
      qui sache porter « jusqu'à la fin du tour », et le compilateur refuse aujourd'hui le nœud
      `this_turn` en le comptant (`unsupported_node`).

      **La 317.2.f n'est PAS le point fixe de la 322**, et les confondre serait l'erreur à ne pas
      faire : la 322 répète le **Cleanup** tant qu'il constate quelque chose (écrit), la 317.2.f
      répète l'**Expiration Step entière** si un Chain Item a traversé la FEPR. Elle suppose donc
      qu'un item puisse être posé pendant cette étape — un Deathknell de fin de tour, une capacité
      qui écoute la fin du tour — ce qu'aucune carte exécutable du corpus ne fait : les cinq
      écoutantes écoutent `card_played`, `held` et `permanent_killed`. Ce qui la débloque est le
      premier déclenchement réellement posé là.
- [x] **469.1 (Conquer) et la comptabilité de la 470 — ÉCRITES (task-06, 2026-08-15).** Le Conquer
      arrive par les deux chemins que le règlement lui donne : la Resolution d'un Combat (466.5.d) et
      la fermeture d'un Non-Combat Showdown (348.2.a.1). **La partie a enfin une seconde source de
      points**, et un scénario rejouable en produit un.

      **La garde 470 a exactement la forme que cette entrée avait nommée** — « un ensemble des
      battlefields déjà scorés ce tour **sur `Boardgame`** » —, clefée par **Battlefield et non par
      joueur**, ce que la règle écrit (« *once per Battlefield per turn* ») et qui est observable :
      un Conquer sur un battlefield que l'adversaire a Held plus tôt dans le tour est barré lui
      aussi. Elle se vide dans `advanceToNextTurn()`, seul endroit du moteur qui sache qu'un tour
      finit.

      **La 471.1.b est écrite avec elle**, parce que l'ignorer ferait gagner des parties qui ne
      devraient pas l'être : un Conquer qui amènerait au Victory Score exige d'avoir scoré **tous**
      les battlefields ce tour. Ce qui manque de cette règle est la *compensation* (« that player
      draws a card instead »), qui demande `TurnDraw` et son Burn Out — le point est correctement
      refusé, la pioche non, et c'est écrit dans `CombatProcess::conquer()`.

      **Le Hold a cessé d'être gratuit**, et c'est la conséquence la plus visible de la tranche 1 :
      la 323.6 étant écrite, un battlefield contrôlé sans unité le perd au Cleanup suivant (190.4.c).
      Tenir un battlefield demande désormais d'y **laisser une garnison**, et trois tests dont le
      montage supposait le contraire ont dû poser des unités.
- [x] Priorité et chaîne (309-313, 325-331) — **le modèle d'état, et `awaitedSeat()` avec lui**.
      Le changement annoncé ici est fait et il a bien été un changement de *lecture* :
      `Chain → Priority → tâche du tour`, dans cet ordre, au lieu de « rend le joueur actif parce
      que 316.5.b et 312.2.a se confondent en Neutral Open ». La Chain est une liste ordonnée de
      `ChainItem` (statut Pending/Finalized, 329) sur `Boardgame`, unique par construction (330.1) ;
      Open/Closed s'en **dérive** (`TurnState`, 310) et n'est jamais stocké ; Priority et Focus sont
      deux droits distincts dont les quatre lois de la 311 vivent dans les mutateurs de
      `PriorityAndFocus` (313.2 à 313.5), et le cycle FEPR (337-340) tourne sur `ChainProcess`.

      **La Chain a désormais un producteur** : le Process of Play (353, task-03) y pose la carte
      qu'un siège joue. Elle reste vide la plupart du temps et ne porte un item que le temps d'un
      pas — ou le temps d'un paiement (444), ou toute la fenêtre de Reactions depuis la task-04.
      `projection.chain` la sert depuis cette tranche (l'arbitrage de la task-02 renvoyait ce champ
      à son producteur) : items, statut, contrôleur, choix, et la carte décrite — publique, parce
      que la 328 pose le carton face visible.

      **Et depuis la task-12 (tranche 2), un joueur la VOIT** : `public/js/session-chain.js` rend la
      surimpression de §12.13 à partir de ce champ **et de rien d'autre**. *(Ce module a été
      supprimé le 2026-08-16 avec tout le JS du plateau ; ce que la vue rend aujourd'hui est la
      seule carte **Pending**, dans le même hôte et depuis le même champ — sous-tranche 5.3 de la
      task-19, `public/js/session/chain.js` —, la surimpression complète revenant à la tranche 8.)* Deux conséquences que la
      forme garantit plutôt que la parole. Le statut Pending/Finalized est **servi**, jamais déduit —
      UX §38 l'exige et le module n'a aucune autre source. Et un `[Add]` ne peut pas ouvrir la
      surimpression (429.2) : il ne pose aucun item, donc le champ reste vide — c'est structurel, et
      c'est pourquoi la garde est un **test côté serveur** et pas un `if` dans le navigateur, qui
      aurait fait croire que le front sait ce qu'est un `[Add]`.

      L'ordre est lu et jamais recalculé : `items` va du plus ancien au plus récent, la 340.1 résout
      du plus récent, donc la pile s'affiche à l'envers et `.rb-chain__head` écrit « résout du
      haut » — §12.13 refuse la flèche seule, qui se lit aussi bien « A puis B » que « B nourrit A ».
- [ ] Ce que la Chain attend de ses producteurs, nommé pendant l'écriture pour ne pas le
      redécouvrir :
      - **337.2** — **écrite (task-03)** : un Unit ou un Gear résout dès sa finalisation, donc
        `ChainProcess::finalize()` n'accorde Priority à personne dans ce cas et l'appelant enchaîne
        sur `resolve()`. C'est ce qui prive une unité de fenêtre de Reaction. La troisième moitié de
        la règle, la capacité qui `[Add]`, n'atteint toujours jamais la Chain — la 429.2 la fait
        résoudre à côté (`AddAbilities` docblock `#chain`).
      - **338.1.a** — jouer une carte ou une capacité légalement timée depuis l'étape Execute. Il
        n'y a donc toujours pas de méthode `execute()` sur `ChainProcess` : elle ne saurait faire
        que la moitié de sa règle, l'autre moitié étant le Process of Play lui-même. Le code de
        refus `not_a_reaction` (338.1.a.2), lui, **a désormais son site** : `PlayCard::begin()`
        refuse une seconde carte tant que l'état est Closed.
      - **340.1** — **écrite (task-04)** : `EffectExecutor` exécute les effets de l'item qui
        résout, « *in their entirety* », sans jamais rendre la main au moteur de pas — c'est
        l'atomicité de §52/RFT-GAME-012, garantie par la structure de la boucle plutôt que par une
        vérification. Deux « résolutions » qui ne sont pas des effets l'encadrent : la catégorie de
        Play d'un permanent (359.2, task-03) et le passage au Trash d'un sort (359.3.d).
      - **419.3 — la résolution suspendable, et `Death from Below` (unl-186-219) est le cas
        canonique** (trouvé par Raulnet, 2026-08-14). La Signature de Pyke lit « *Kill a unit at a
        battlefield. Then, if it had 3 [M] or less, you may play this from your trash for
        [rainbow].* » — un choix optionnel **et** un paiement au milieu d'une résolution, ce que
        l'atomicité de la 340.1 ci-dessus ne sait pas faire : les producteurs `pay`/`choice` prévus
        sont tous pré-résolution, et `EffectExecutor` ne rend jamais la main. Le mécanisme de règle
        est la 419.3 (« *Game effects may result in cards being played as part of their
        resolution. This treats Play as a Limited Action. Treat all steps of Play as normal* ») :
        le rejeu est un **nouveau** Chain item, donc une **seconde** fenêtre de Reactions
        (359.3.c) — et pas borné à deux temps, la seconde résolution portant le même texte, la
        boucle continue tant qu'un kill ≤ 3 might et un Power à payer existent. **Deux des trois
        dépendances sont tombées avec la task-16** — le handler `kill` (428.1.a.1) et le ciblage
        (355.8) sont écrits — et la troisième reste : une zone d'origine Trash dans
        `PlayCard::begin()`, distincte du trigger actif au Trash d'Immortal Phoenix (383.2.c.1) et
        de la passive `[Flow]` (829). **L'avertissement en devient plus urgent, pas moins** : la
        carte est plus près d'être jouable, et `EffectExecutor` ne sait toujours pas suspendre.
        `Death from Below` reste d'ailleurs refusée par son `conditional` et son `optional`
        (`unsupported_node`), donc rien ne la joue à moitié aujourd'hui. Deux subtilités à ne pas
        reperdre : le
        « it **had** » n'est lisible que par le *look-back* de la 359.3.e.13 (l'unité est déjà au
        Trash, son might vaudrait `null` par la 359.3.e.12 — c'est aussi ce qui fait qu'une
        Reaction qui invalide la cible éteint le rejeu), et l'artefact CardAst — par ailleurs
        complet, `sequence` → `conditional` → `optional` `play` `fromZone: trash` — encode le
        :rb_rune_rainbow: en `alternateCost {power: 1, domain: null}`, où `null` ne distingue pas
        « n'importe quel domaine » (Universal, 163.2.b) d'un domaine non dit. **À connaître avant
        d'étendre `EffectExecutor`**, pas après : une résolution devra pouvoir suspendre.
      - **340.2.a** — le Focus passe au joueur suivant si la résolution a lieu pendant un Showdown.
        **Le Focus a désormais son producteur** (task-06 : 345/464.2.d, `Boardgame::grantFocus()`
        n'est plus refusé par la 313.5), donc l'obstacle a changé de nature : ce qui manque est un
        item de Chain qui résolve **pendant** un Showdown, ce qui suppose qu'on y joue une carte —
        et aucune carte exécutable du corpus ne porte `[Action]`. La 346.1 est la subtilité à ne pas
        perdre le jour où ce sera possible : le Focus **ne passe pas** si la Chain s'est ouverte sur
        un déclenchement ou une capacité `[Add]`, et elle nomme la Combat Chain comme exemple.
      - **`PASS_PRIORITY` dans `session_decisions`** — **atteint depuis la task-04**, exactement
        comme annoncé : le premier sort jouable ouvre l'étape Execute (359.3.c), et chaque passe
        s'y consigne — `decided_by` vaut `pass_always` pour un siège CPU, et rien pour un humain,
        qui a choisi lui-même.
      - **318-324, le Cleanup — écrit (task-05).** Le point d'accroche vide de la task-03 est
        devenu la routine : les **quatorze** sous-étapes de la 323 dans l'ordre du règlement (dont
        les vides, nommées), le point fixe de la 322 avec un plafond qui **lève**, les Special
        Cleanups de la 324, et les deux exclusions mutuelles encodées dans la **structure** — la
        320 parce que `Cleanup` ne connaît pas `ChainProcess` et n'atteint la Chain que par un
        **événement**, la 321 parce que `EffectExecutor` ne connaît pas `Cleanup` (un test le
        vérifie sur le fichier lui-même). La 323.1 est bien passée par là plutôt que d'être
        réécrite : `Boardgame::checkVictoryCondition()` reste l'implémentation, `ScoreHolds` ne
        l'appelle plus.

        **Ce que la table de ce docblock disait de la 323 était FAUX**, et ça méritait le grep :
        elle numérotait 323.4 = perte de contrôle d'un battlefield et 323.5 = rappel, là où le
        règlement met 323.4 = les déclenchements de mort et 323.5 = le Kill — et compte quatorze
        sous-étapes, pas dix.

### Le ⚖️ de la task-05 a une réponse, et ce n'est pas celle qu'il supposait

La question posée était : « la 321 interdit un Cleanup pendant une Resolution, donc la 472 ne se
constate qu'au Cleanup suivant — vérifier qu'aucune autre règle ne crée d'exception ». **Il y en a
deux, et elles sont réelles** (lues, pas supposées) :

| Règle | Ce qu'elle dit | Où c'est écrit |
|---|---|---|
| 194.2 / 472 | on gagne « *in a cleanup* » | `Cleanup::victoryCheck()`, sous-étape 323.1 |
| **431.3.c.1** | « *The player wins immediately, without needing to wait for a cleanup to occur.* » | `BurnOut::forPlayer()`, qui cite la règle |
| 195 | un effet l'ordonne, ou il ne reste qu'un joueur | `Boardgame::concede()` — déjà écrit, aucun effet `win_game` n'a de handler |

La 431.3.c.1 n'était pas un cas de bord au moment de la task-05 : sans Combat, aucun battlefield ne
changeait de mains, donc les points avaient une source unique (431.2.c) et **toute** fin de partie
était une suite de Burn Out. L'exception était le chemin de 100 % des parties terminées.

**Le rapport s'est inversé, et c'est mesuré (task-07, 2026-08-15) : 0 Burn Out sur 30 parties CPU vs
CPU**, toutes finies par les points de la 469.1/469.2. La 431.3.c.1 est redevenue ce que son
libellé annonce — une exception —, et c'est un renseignement à ne pas perdre : le chemin qu'un test
déroule n'est plus le chemin qu'une partie prend. `GameConcludesThroughCleanupTest` le déroule
toujours en entier, sur des decks minuscules faits pour ça, et il **garde** donc une règle que plus
aucune partie réelle n'exerce — ce qui est exactement pourquoi il existe.

### Ce que la task-06 hérite du Cleanup — nommé, dans l'ordre du règlement

Neuf des quatorze sous-étapes de la 323 sont **écrites et vides**, chacune une méthode nommée de
`Cleanup`. Elles ne sont pas des trous : la 320 ferme la Chain pendant un Cleanup et la 322 le
répète, donc l'ordre est déjà juste — ce qui manque est ce qu'elles constateraient.

| 323 | Ce qu'elle ferait | Ce qui la débloque |
|---|---|---|
| ~~323.2~~ | **écrite (tranche 2)** — et elle est le **seul écrivain** des désignations d'unités, ce que la 464.2.c.3.a impose | — |
| ~~323.6~~ | **écrite (tranche 1)** — perdre le contrôle d'un battlefield qu'aucune Unit n'occupe (190.4.c) | — |
| ~~323.8 / 323.9 / 323.10~~ | **dérivées (tranche 1)** — `Battlefield::showdownIsStaged()` / `combatIsStaged()` | — |
| ~~323.11~~ | **écrite (tranche 1)**, avec le rebond de la 323.11.a | — |
| 323.12 / 323.13 | **vides, et elles doivent le rester (tranche 2)** — voir ci-dessous | — |
| ~~323.14~~ | **écrite (tranche 2)** — un Showdown devient un Combat Showdown. Inatteignable aujourd'hui (144.1.c interdit le Move pendant un Showdown, et rien d'autre ne déplace) et écrite quand même : trois lignes, contre un Combat qui refuserait de commencer le jour où un effet déplacera une unité | — |

**Les 323.12 et 323.13 restent vides, et c'est le contrat de la task-05 tenu à la lettre.** Elles
étaient annoncées comme « les premières sous-étapes qui DEMANDERONT quelque chose » ; elles ne
demandent rien, parce qu'elles n'ont pas à le faire — la condition entière (Neutral Open, aucun
Showdown en cours, un Battlefield Staged) est **dérivable du plateau**, donc
`CombatProcess::outstanding()` la lit et le Cleanup n'appelle personne. C'est la même mécanique que
`TurnTaskId::MainRunePool`, dont l'Outstandingness est un fait du plateau et non une position.

**Et c'est ce qui a évité un cycle**, ce qui n'était pas prévu : `CombatProcess` a besoin du
`Cleanup` (466.1 invoque un Combat Special Cleanup) ; un `Cleanup` qui l'aurait appelé en retour
aurait fait se tenir les deux. Le contrat « un Cleanup ne décide rien » a donc une seconde
justification, structurelle celle-là.

**Le choix de la 323.12/323.13 n'a pas de producteur, et pour une raison de plateau** : plusieurs
Battlefields Staged simultanément demanderaient deux Moves dans le même tour, or un siège n'en fait
qu'un (144.3, le Move simultané, est écarté). Un seul candidat ne laisse aucune alternative, donc le
moteur ouvre sans insérer de pas — même arbitrage que la 444 à solution unique.

**Ce que la tranche 1 de la task-06 a débloqué, et comment** (2026-08-15) : `Battlefield::$units`,
la Location que la 141.1.a.1 décrit depuis toujours et qu'aucune zone ne portait (snapshot **1.12**),
plus `Battlefield::$contestedBy` — le manque nommé ci-dessus, « *qui* l'a appliqué n'est nulle
part ». Ce second champ sert **deux** règles pour le prix d'une : la 323.11 en a besoin pour savoir
de quel siège l'absence compte, et la **464.2.c.1** en fait l'**Attacker** du Combat.

**Le staging ne se marque pas, il se dérive**, et c'est un arbitrage plutôt qu'un raccourci : la
323.8 dit « marquer », la 323.8.a donne aussitôt la condition sous laquelle la marque survit — donc
la marque n'est que le nom de cette condition. Même doctrine que `TurnState` : un champ stocké
pourrait contredire les unités présentes. Bénéfice mesurable : la 323.10 et la 461.2 (« *stop being
Staged … not resolved* ») deviennent vraies **sans une ligne**, là où une marque stockée aurait été
un effacement à ne pas oublier.

**Un piège que la 323.6 a révélé, et qu'il faut ne pas reperdre** : jusqu'à cette tranche, un
battlefield **contrôlé sans aucune unité** était un état que rien ne contredisait, et trois tests
d'API le montaient sans le savoir pour faire scorer un Hold. La 190.4.c l'interdit ; le montage
était faux et aucun test ne pouvait le dire, parce que la donnée qui l'aurait démenti n'existait
pas. Toute fixture qui fait tenir un battlefield doit désormais y **poser une garnison**.

**Deux d'entre elles sont vides pour des raisons opposées, et la nuance décide de ce qu'on peut
écrire** : la 323.7 (rappel) est écrite pour ce qu'elle peut constater parce que sa condition est
**fausse** faute de producteur — rien ne change de contrôleur (189), rien ne peuple une
`FacedownZone` — tandis que la 323.6 serait **vraie partout** faute de donnée, et retirerait le
contrôle de tous les battlefields à chaque Cleanup. La première se laisse écrire, la seconde non.

**Les 323.12 et 323.13 sont les premières sous-étapes qui DEMANDERONT quelque chose**, et le contrat
tient : un Cleanup ne décide rien, il pose l'Outstanding Task et rend la main (task-07).

Un écart assumé, écrit plutôt que subi : la 431.3.c exempte les points gagnés **après le premier**
Burn Out d'une séquence, et `BurnOut` demande à **chaque** fois. La différence est un moment, jamais
une issue — un premier Burn Out qui franchirait le seuil serait constaté par le Cleanup suivant — et
la resserrer demanderait un compteur « combien de Burn Out d'affilée » sur le plateau que rien
d'autre ne lirait.

### Ce qu'une relecture externe du tour a ajouté

Une guideline « tour et contrôleur » rédigée hors du dépôt (`.local/`, non suivi) a été relue
contre le moteur le 2026-08-11. L'essentiel confirme ce qui est déjà écrit — un aller-retour = un
pas, pas de mode « phase automatique », les exceptions de premier tour en drapeaux d'état — ou le
redit sous d'autres noms, dont un vocabulaire d'événements que §12.12 interdit et un `TurnEngine`
à collaborateurs de persistance qui casserait la fonction pure. **Quatre points sont du gain net**,
et ils sont reportés ici parce qu'un fichier hors dépôt ne survit à rien.

- [x] **Le critère de découpe d'une tâche — tranché (2026-08-12, `docs/tasks/task-02`), et pas
      avec le critère proposé.** La relecture proposait « l'état intermédiaire est-il un état
      légal ? », qui aurait coupé `ChannelRunes` en deux. Le critère retenu : **un pas se termine
      là où une fenêtre d'opportunité s'ouvre**, jamais au milieu d'une tâche imposée — channeler
      les deux runes de la 315.3.b reste UNE tâche, et jouer un sort se coupe entre payer/finaliser
      et résoudre, précisément parce qu'une Reaction peut s'y insérer (`Get Excited!`, ogn-008, est
      l'exemple canonique). L'animation, elle, peut toujours décomposer visuellement. Conséquence
      assumée : un trigger « quand une rune est channelée » entrera en file après la tâche
      complète, jamais entre les deux runes — à relire le jour où le corpus en présente un.
- [x] **Un code de refus en vocabulaire fermé, à côté du numéro de règle** — `RefusalCode`
      (`docs/tasks/task-01`). Quinze valeurs, **dérivées** des dix-neuf sites de `throw` qui
      existaient, aucune inventée d'avance : `RefusalCodeTest` recense les sites et refuse les
      deux sens, pas de site sans code et pas de code sans site. Les tranches 02→06 ajoutent les
      leurs au moment où elles créent le refus, dans le même commit.

      **Le code ne remplace pas le numéro de règle, il répond à l'autre question.** Le `rule` dit
      *qui* a refusé, le code dit *ce qui* n'allait pas — d'où deux codes que la 415.1 fonde tous
      les deux (« déjà épuisée », « déjà prête ») et deux règles derrière un même code
      (`not_your_seat`, pour la 117 et la 316.5.b). C'est aussi pourquoi les tests s'accrochent
      désormais au code et jamais à la phrase, qui cite l'action et bouge avec elle.

      Trois conséquences : le `422` de `/action` et de `/advance` rend le code fermé dans
      `error.code` **à la place** des `ILLEGAL_ACTION` / `CANNOT_ADVANCE` génériques (les codes en
      majuscules restent ceux du transport — authentification, payload, `409` de concurrence — qui
      sont décidés par le contrôleur et non par une règle) ; `session_decisions.refused_code`
      consigne le code à côté de `refused_reason`, la phrase pour la lire et le code pour la
      compter ; et le **lexique** du chantier (Command / Game Action / Action / Reaction) est
      écrit une fois, sur `RefusalCode`, sans qu'aucune route ni aucun champ existant ne soit
      renommé.
- [x] **Le test de scénario rejouable — écrit (`docs/tasks/task-08`, tranche 1)** : graine + decks
      + liste ordonnée d'intents → suite des identifiants de pas et état final, sur le chemin
      dry-run du simulateur (`tests/Plugin/Riftbound/Scenario/`). C'est le test qui attrape une
      position sautée, ce qu'aucun test unitaire position par position ne voit — vérifié en
      supprimant la Draw Phase de `TurnPosition::sequence()` : quatre scénarios sur cinq tombent.
      `Boardgame::randomizerFor()` est ce qui l'a rendu écrivable : le déterminisme est par
      opération nommée, donc un scénario ne dépend pas de combien de hasard une étape a consommé.
      **C'est une famille, et elle se nourrit** : chaque tranche de 02→06 ajoute son scénario dans
      le commit qui ajoute ses pas — une méthode statique et une ligne du provider, rien d'autre.
- [x] **La rétention des snapshots — tranchée (2026-08-12, `docs/tasks/task-08`) : ne rien
      élaguer.** Le statu quo est la décision, pas une attente — R&D local, et les grosses
      volumétries (`mulligan:measure`) passent par le dry-run qui n'écrit rien en base. La
      question ne se rouvrira que sur un coût **mesuré**, jamais sur un seuil choisi, et jamais
      avant que le test de scénario rejouable ne prouve le déterminisme — le compromis à instruire
      en premier ce jour-là reste : garder le journal, élaguer les intermédiaires d'une partie
      terminée, reconstruire à la demande.

**Une correction de règle à ne pas reperdre**, parce que la relecture s'est trompée dessus et que
la question reviendra : en Duel, le seul ajustement de premier tour est la rune supplémentaire du
joueur qui joue **second** (485.7). Le premier joueur **pioche** normalement — c'est 487.7, 488.7
et 489.7, les autres Modes, qui suppriment cette pioche. Généraliser l'exception au 1v1 fausserait
toutes les parties sans jamais rien faire planter, et `GameMode::extraRuneOnTheDraw()` existe
précisément pour que l'ajustement reste une propriété du Mode.

### Le masquage s'arrête à `projection`, et `state` est servi à côté

`GET /api/sessions/{id}/state` rend **deux** choses : `projection`, masquée par siège, et `state`,
qui est le snapshot brut. Or un snapshot est complet par contrat (`.agent/database.md`) — il porte
la main de l'adversaire et **l'ordre des deux decks**. Un joueur qui ouvre les outils de
développement lit donc la partie entière, et le masque de `RiftboundSessionProjection` n'y change
rien.

Ce n'est pas un oubli d'implémentation : la route sert le snapshot brut **exprès**, parce que
`?sequence=N` et le replay en ont besoin. Les deux usages sont légitimes et demandent des droits
différents.

> **2026-08-16 — la route n'est plus atteignable sans compte, et `state` n'a PAS bougé pour
> autant.** Tout le bloc « session » est passé derrière l'authentification, lectures comprises
> (décision Raulnet, `.agent/routing.md`). Ce n'est pas la parade `ROLE_ADMIN` nommée plus bas et
> il ne faut pas la lire comme telle : un compte connecté **sans siège** lit toujours le snapshot
> brut en entier, donc tout ce paragraphe reste exact — un joueur qui ouvre les outils de
> développement lit encore la partie entière. Ce que le revirement a fermé est une porte, pas un
> masque, et la parade reste à trois lignes le jour où un second joueur réel arrivera.

- [x] **Tranché (2026-08-12, `docs/tasks/task-09`)** : `state` reste servi tel quel. R&D
      mono-joueur — aucun adversaire humain à qui cacher quoi que ce soit, et le projet publie ses
      mesures. Les trois pistes envisagées (partie terminée / compte sans siège / route replay
      dédiée) sont écartées ; si un second joueur réel arrive un jour, la parade nommée est de
      réserver la lecture de `state` à `ROLE_ADMIN` — une garde de sécurité, pas une
      restructuration de route.
- [ ] La discipline d'écriture, elle, reste entière : ne pas construire d'écran qui lise `state`
      pour ce que `projection` sait dire — c'est ce qui garde la parade `ROLE_ADMIN` à trois
      lignes le jour où on la pose. **La Base a fait le chemin inverse le 2026-08-11** et montre à
      quoi il ressemble : la séparation runes / permanents demandait de savoir ce qu'est une rune
      (une classification du corpus), donc elle ne pouvait pas se faire dans le navigateur.

      **La MAIN a suivi le 2026-08-14 (task-11), et pour la seconde raison — le masquage.** Le
      snapshot porte les deux mains en clair et l'écran s'en tirait par une convention de
      position : la main du bas était rendue face visible, celle du haut en dos. C'était juste
      tant que le siège humain était le 0, et **faux dès qu'il est le 1** — le joueur aurait vu sa
      propre main en dos et celle d'en face en clair. La projection ne décrit que la main de celui
      qui regarde (108.7, 128) et sert un compte pour l'autre ; c'est donc la donnée qui décide de
      ce qu'on voit, plus la position. `victoryScore` a suivi dans le même geste, pour la première
      raison — mesuré : les lectures du snapshot brut passent de 14 à 11 dans `session-play.js`
      (`state.victoryScore` 2 → 0, `state.players` 8 → 7).

      **Ce qui reste à reprendre, nommé** : `state.players` (les piles et les points, que
      `seats[]` sert déjà en partie), `state.battlefields`, `state.turnPlayerIndex` et
      `state.firstPlayerIndex` — tous servis ou servables par `projection.turn`. Chaque lecture de
      plus rendra la correction plus coûteuse.

      **Et il vient d'y en avoir une de plus, écrite plutôt que subie (2026-08-16)** :
      `state.battlefields[i].units` est désormais lu pour dessiner les unités présentes à un
      Battlefield, qui n'étaient rendues nulle part (`#poser-une-carte`). Rien d'autre ne pouvait
      les servir — `projection` **ne décrit pas les battlefields du tout** —, et le choix était donc
      entre une lecture de plus et une carte qui disparaît de l'écran. Ce n'est pas une fuite
      d'information (la 107.1.d fait des Battlefields une zone publique) mais c'est une dépendance
      de plus, et le vrai correctif est nommé : **`projection.battlefields`**, qui servirait le
      champ, sa garnison et son contrôleur. Il n'existe pas, et le jour où on le fera, c'est cette
      lecture-ci qu'il faudra reprendre en premier.

**Ce que ça ne remet pas en cause** : l'IA, elle, ne triche pas. Une politique lit une
`MulliganView`, pas le plateau, et ce masquage-là est structurel (`MulliganView`).

---

## Conventions de suivi

- Une phase n'est démarrée que quand la précédente est testée
- Chaque entité a sa migration Doctrine avant tout développement de service
- Chaque service a ses tests unitaires avant d'être intégré dans un controller
