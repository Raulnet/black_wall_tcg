# Task 40 — les émetteurs de COMBAT (464.2.c, 466.3, 469.1) et la cible d'une capacité déclenchée (355.5.b)

**Cadrée le 2026-08-26, sur `main` à `02a4b5d`, première task du troisième plan** (ordre validé par
Raulnet : émetteurs de Combat → `use_restriction` → coûts additionnels 356.2 → `static` → les
activations dans le score). Moteur, **trois tranches**, un schéma possible à la troisième, zéro CSS,
zéro JS : ce qu'un joueur verra est une capacité qui **part** quand son unité attaque, défend,
conquiert ou gagne un combat — et, à la tranche 3, une question de cible posée **par une capacité**
et non par une carte jouée.

## Le fait

```
464.2.c.3.   The attacker and defender gain the Attacker or Defender designation now… Units at
             the Contested Battlefield controlled by the Attacker or Defender gain the … designation
             now, as appropriate.
464.2.c.3.a. If a Unit … becomes present at this Battlefield after this moment, it will gain the …
             designation during the Cleanup phase following the action that caused it…
383.4.e.     Attack Triggers … trigger when a Unit or Player gains the Attacker designation for the
             FIRST TIME during a combat.  (383.4.f : Defend Triggers, mot pour mot.)
383.4.e.2.a. These triggers will only have their condition checked once per combat, despite a Unit
             being able to gain and lose the Attacker designation multiple times in the same combat.
466.3.a.     A Player has won a combat if they received either the attacker or defender designation
             and are the only Player that has units remaining at this battlefield during this step.
466.3.c.     Units at this battlefield inherit the same combat result as their controllers.
466.3.d.     There is "No Result" if units were recalled during step 3d …, if both Players have
             units present …, or if neither player has units present.
469.1.       Conquer: A player gains Control of a Battlefield they did not yet Score this turn.
466.5.d.     Establishing Control results in a Conquer…   348.2.a.1 : le même Conquer à la
             fermeture d'un Non-Combat Showdown.
355.5.b.     This does not include making choices for Triggered Abilities … The target will be
             chosen when the ability triggers.
```

**Les quatre faits ARRIVENT**, tous, depuis la task-06 : `Cleanup::assignCombatDesignations()` est
le seul écrivain des désignations d'unités (323.2), `CombatProcess::establishControl()` lit le
résultat de la 466.3 depuis les unités restantes, et `conquer()` est le point unique des deux
chemins (466.5.d et 348.2.a.1). Aucun ne **crie**. C'est le cas 1 de `#grain-action` pour 72 cartes
d'un coup — et la table `UnemittedEvent` les range au **cas 3** (hétéro-produit : on défend parce que
l'adversaire attaque, 464.2.c.1), donc elles sont **refusées** aujourd'hui, pas jouables par vacuité.

## Mesure d'entrée (2026-08-26, `main`)

`riftbound:effects:coverage` : **19 / 89 / 1 072**, `unemitted_event` **102** dont `conquered` 32,
`gains_attacker_designation` 23, `gains_defender_designation` 9, `combat_won` 8. Les écoutantes dans
les artefacts sont bien plus nombreuses — les autres sont refusées **avant** d'atteindre l'événement :

| Événement | capacités | formes de sujet (objet/localité, rôle) | effets en tête |
|---|---|---|---|
| `conquered` | **75** | `self/any`+`self` 30 (« *When **I** conquer* »), `any/here`+`controller` 13 (« *When you conquer **here*** »), `any/any`+`controller` 12, `or` 10, `unrecorded` 7 | `cost_gated` 19, `conditional` 15, `sequence` 9, `draw` 5, `ready` 5, `create_token` 5, `buff` 3, `deal_damage` 3, `modifier` 3 |
| `gains_attacker_designation` | **56** | `self/any`+`self` 35 (« *When I attack* »), `self/any`+`or` 14, `unrecorded`/`filtered` 7 | `deal_damage` 12, `modifier` 9, `cost_gated` 9, `sequence` 7, `stun` 6, `conditional` 5, `kill` 2, `ready` 1 |
| `gains_defender_designation` | **26** | `self/any`+`or` 14, `unrecorded` 7, `any/here`+`controller` 3, `self/any` 1 | `sequence` 7, `modifier` 6, `deal_damage` 4, `cost_gated` 3 |
| `combat_won` | **11** | `any/any`+`controller` 5 (« *When you win a combat* »), `self/any`+`self` 6 (« *When I win a combat* », 466.3.c) | `draw` 4, `gain_xp` 3, `create_token` 2, `gain_point` 2 |
| `combat_ended` / `combat_opened` / `showdown_started` | 2 / 1 / 2 | — | aucun effet compilable |

**Trois choses que cette table dit et que le cadrage du plan ne disait pas :**

1. **Aucun Attack Trigger n'entre par le seul émetteur.** Les 12 `deal_damage` disent « *deal 1 to
   an enemy unit **here*** » (`Crackshot Corsair`, ogn-130-298 ; `Yasuo, Remorseful` ; `Lucian,
   Gunslinger`…), donc ils **ciblent** — et `RiftboundEffectCompiler::assertNoTarget()`
   `#cible-capacite` refuse entière toute capacité déclenchée qui cible, depuis la task-16, parce
   que la 355.5.b place ce choix « *when the ability triggers* » et que ce moment n'a **aucun
   producteur**. Les autres balaient (`each` : `Anivia, Primal` « *all enemy units here* »,
   `Warwick, Hunter` « *kill all damaged enemy units here* »), refusés sous `determiner:each`
   (355.10.d). L'émetteur seul déplacera donc ~56 cartes de `unemitted_event` vers
   `targeting_effect: triggered:*` et `determiner:each` — un refus plus juste, et zéro entrée. **La
   tranche 3 existe pour ça.**
2. **« *When **I** conquer* » (30 capacités) et « *When I win a combat* » (6) désignent une UNITÉ pour
   un fait de JOUEUR.** La 469.1 parle d'un player, la 466.3.c dit que « *Units at this battlefield
   inherit the same combat result* ». Un `EmittedEvent` ne porte qu'UN `sourceInstanceId`, que le
   détecteur compare à `self` (« me ») **et** à `here` (359.3.f.1). Pour `Seat of Power` (« *When you
   conquer **here*** ») la source est le Battlefield ; pour `Kai'Sa, Survivor` (« *When **I**
   conquer* ») elle devrait être l'unité — les deux en même temps. C'est le ⚖️ n°1.
3. **`logic: or` retient 24 cartes**, et les 14 + 14 `or` des deux désignations sont très
   probablement les mêmes cartes — « *When I attack **or** defend* ». Le compilateur refuse tout
   `logic` en bloc ; un `or` sur des **événements** (« l'un ou l'autre fait ») n'est pas une logique,
   c'est une liste, que `TriggerListener::listensTo()` sait déjà lire. L'agent le **mesure** avant de
   l'accepter (quelles cartes, quel autre `logic` existe).

`gains_defender_designation` est marqué `triggerable: false` dans `EventDictionary.json` — 26
capacités l'écoutent. Le dictionnaire se corrige avec l'émetteur, pas avant.

## Références

- `Game/Cleanup/Cleanup.php::assignCombatDesignations()` (323.2, le SEUL écrivain des désignations
  d'unités — retire puis pose, donc la **transition** se lit là : un marqueur absent avant, présent
  après), `Game/Combat/CombatProcess.php` (`open()` 464.2.c.3 pour les *joueurs*, `resolveCombat()`
  466.3 → `establishControl()` 466.5 → `conquer()` 469.1, `closeShowdown()` 348.2.a),
  `Game/Combat/Showdown.php` (`ATTACKER`/`DEFENDER`, `designate()`).
- `Game/Trigger/GameEvent.php` (neuf émetteurs, `rule()`, `looksBack()`, `#avant-le-cleanup` pour
  l'ordre dans la file), `UnemittedEvent.php` (les quatre `case` à déménager, avec leur docblock
  daté), `EventProducer.php` `#vacuite`, `EmittedEvent.php` `#a-quoi`.
- `Service/GameSetup/RiftboundTriggerDetector.php` (`matches()` : rôle, `requiresTheSource()`,
  `#ou`, `#ordre`), `RiftboundEffectCompiler.php` (`MATCHABLE_ROLES`, `assertNoTarget()`
  `#cible-capacite`, le refus de `logic`, `LOCATION_HERE`), `Game/Play/TargetRequirement.php`
  (`cardTypeIds`, `controller`, `atBattlefield` — **pas de « here »**), `RiftboundTargetView.php`.
- Les précédents : `docs/tasks/task-25-became-mighty.md` (un détecteur de **transition**, l'émetteur
  livré seul), `task-37-move-completed.md` (le format d'un émetteur et sa remesure),
  `task-39-cout-de-base-declenchee.md` (un item **Pending** qui attend son contrôleur pour une
  question de la 422.1.a — `SuspensionStage`, schéma 1.23 : le précédent exact de la tranche 3),
  `task-16` (le producteur de la 355.8 pour une CARTE : `awaiting.kind: target`,
  `first_legal_target`, `TargetView`).
- `.agent/moteur.md#grain-action`, `#became-mighty-remesure`, `#move-completed-remesure`,
  `#trois-fois-le-meme-defaut` (« un lecteur qui suppose que l'item pendant est une carte »).

## Spécification — trois tranches

### Tranche 1 — `gains_attacker_designation` et `gains_defender_designation` (464.2.c.3, 383.4.e/f)

1. **Deux `GameEvent`** émis par `Cleanup::assignCombatDesignations()` à l'instant où une unité
   **gagne** un marqueur qu'elle n'avait pas (383.4.e.2 : « *after the Unit … gains the Attacker
   designation* ») : siège = le contrôleur de l'unité, sujet = l'unité, `looksBack()` = `false`.
   **Le joueur aussi** gagne la désignation (464.2.c.3, 383.4.e « *a Unit **or Player*** ») : les
   formes `any/any`+`controller` (« *When you attack* ») doivent partir sur le fait du joueur, une
   fois par combat — l'agent mesure combien de cartes les portent et dit comment il les sert (un
   événement sans objet, `sourceInstanceId: null`, est une forme légitime — `EmittedEvent`
   `#a-quoi`).
2. **« *for the first time during a combat* » (383.4.e.2.a)** : ⚖️ n°2 ci-dessous. La 323.2 retire
   puis repose à CHAQUE Cleanup — l'émetteur ne doit crier que sur la transition réelle, jamais sur
   une repose.
3. **`logic: or` sur des événements** accepté par le compilateur quand — et seulement quand — le
   `logic` ne porte que sur `events` (pas de `filters`, pas de condition) : le listener écoute les
   deux. L'agent liste les 24 cartes de `unsupported_trigger: logic` avant/après et nomme celles
   qui ne sont pas de cette forme.
4. **Les 82 écoutantes se re-classent, nommées une par une** : attendu **zéro entrée** et un
   déplacement massif vers `targeting_effect: triggered:deal_damage`, `determiner:each`,
   `unsupported_effect: stun`, `double`… Le docblock de `UnemittedEvent` pour ces deux `case`
   déménage sur `GameEvent`, daté ; le dictionnaire corrige `triggerable` du Defender.
5. **Tests** : la transition (un Combat ouvert → une unité présente crie une fois ; le Cleanup
   suivant ne recrie pas ; une unité posée au Battlefield **pendant** le Combat, 464.2.c.3.a, crie
   au Cleanup qui la désigne) ; le joueur ; la table fermée d'`UnemittedEventTest`.
6. **Remesure** : Lux/Garen (60 Combats sur 30 parties — les cris partent, personne n'écoute :
   attendu identique graine par graine, et c'est ce qu'il faut vérifier) ; une seconde paire
   choisie pour une carte **si une entre** (sinon le dire).

### Tranche 2 — `conquered` (469.1) et `combat_won` (466.3)

1. **`conquered`** émis dans `CombatProcess::conquer()` — le point unique des deux chemins (466.5.d
   et 348.2.a.1) — **après** que le point est marqué ou refusé par la 471.1.b (un Conquer refusé au
   Final Point est-il encore un Conquer ? la 469.1 dit « *gains Control* », pas « *scores* » : l'agent
   tranche à la règle et l'écrit). Siège = le vainqueur, **localité** = le Battlefield (pour
   « *here* »), **participants** = les unités du vainqueur qui y restent (pour « *When I
   conquer* ») — la forme est le ⚖️ n°1.
2. **`combat_won`** émis dans `resolveCombat()` à l'étape 466.3, donc **après** le Combat Cleanup
   (les morts et les rappelés de 3d ne participent pas, 466.3.d) et **avant** la 466.5 : la 466.3.a
   se calcule explicitement (désignation reçue + seul à avoir des unités) — aujourd'hui
   `establishControl()` ne lit que les occupants et ne sait pas qui avait une désignation. Le
   « No Result » de la 466.3.d ne crie rien ; `combat_lost` n'a aucune écoutante et ne s'écrit pas.
3. **Ordre dans la file** (383.3.d.1) : `combat_won` avant `conquered` (466.3 avant 466.5), tous
   deux avant les `permanent_killed` du Cleanup suivant — vérifié par un test.
4. **Ce qui entre, mesuré avant d'écrire** : les candidates à effet simple sont `Kai'Sa, Survivor`
   (draw, mais `[Accelerate]` la retient ailleurs ?), `Inviolus Vox` (`modifier` sur « *a friendly
   unit* » — cible d'une déclenchée, donc tranche 3), `Warmog's Armor` (« *buff me* », section 136,
   `determiner:self`), `Glorious Executioner` et sfd-242 (« *When you win a combat, draw 1* »),
   `Corrupt Enforcer` (`draw`, mais son autre capacité filtre la localité du Move), `The Boss`
   (`ready:self`, refusé). L'agent publie la liste réelle : ce qui entre, ce qui change de motif.
5. **Remesure** : Lux/Garen (30 parties sur 30 finies par les points — les cris partent à chaque
   Conquer) ; seconde paire choisie pour la carte qui entre.

### Tranche 3 — la cible d'une capacité déclenchée (355.5.b, 383.3) et « *here* »

1. **Le producteur du moment que la 355.5.b nomme** : quand la 383.3 pose un item de capacité dont
   l'effet cible, l'item reste **Pending** et son contrôleur désigne (355.8) — `awaiting.kind:
   target`, le `detail` de la 7a (`{stepIndex, source, candidates}`), l'action `target:` composée par
   le navigateur, `first_legal_target` pour un siège CPU. Une cible unique ne pose pas de question
   (355.10.d.2), aucune cible légale → la capacité est **retirée** de la Chain (355.8, 359.3.e.6 :
   elle n'affecte rien — l'agent cite la règle qui dit ce qu'il advient de l'item). La forme est le
   ⚖️ n°3 ; le précédent est le coût de base de la task-39 (`SuspensionStage::Cost`).
2. **`assertNoTarget()` disparaît** pour les formes que le producteur sait servir ; le refus reste
   pour ce qu'il ne sait pas (une cible qui dépend du choix précédent, `up_to`, `each`).
3. **« *here* » comme restriction de cible** : `namedConditions: ["is_at_my_battlefield"]` sur
   `Crackshot Corsair` = « à la Location de la source ». `TargetRequirement` gagne une restriction de
   localité **relative à la source** (à côté d'`atBattlefield`, 355.10.b), lue par
   `RiftboundTargetView`. Fondée sur la 359.3.f.1 comme le `here` des sujets.
4. **Les Attack Triggers entrent** : `Crackshot Corsair` (deal 1), `Twilight Reveler` (« *ready
   another friendly unit* », `excludes` — probablement refusé), `Inviolus Vox` (+8 sur une amie).
   Ceux dont le montant est dérivé (`Yasuo` « *equal to my Might* », `Lucian` « *equal to my
   [Assault]* ») restent sous `stat_ref`, nommés. L'agent mesure le compte
   `targeting_effect: triggered:*` avant/après.
5. **Le cycle entier en test d'API** : une unité avec « *When I attack, deal 1 to an enemy unit
   here* » à un Battlefield contesté → le Combat s'ouvre → le Cleanup la désigne → la capacité est
   Pending → `awaiting.kind: target` pour son contrôleur → `target:` → résolution → dégât. Plus le
   chemin CPU (la politique répond seule), et l'ordre avec le Combat : la Chain est vidée **avant**
   le Combat Damage Step (336, 465.1 attend une Chain vide — l'agent le vérifie contre
   `CombatProcess::outstanding()`).
6. **Plateau pré-monté** : si une carte du corpus le permet dans un deck existant, un scénario
   task-22 `attaque-cible` et le parcours Playwright qui clique la cible (le module `target.js`
   de la 7a répond tel quel — zéro JS attendu, à vérifier).

### Tranche 2b — l'ORDRE des déclenchements d'un même siège (383.3.d) — ⚖️ n°4, Raulnet

**Cette task est la première à produire deux déclenchements d'un même siège sur un même fait**, et
Raulnet l'a nommé sur un exemple : `Kai'Sa, Survivor` (« *When I conquer, draw 1* ») et `Minefield`
(sfd-212-221, « *When you conquer here, [Burn 2]* ») partent sur le **même** Conquer, et « *le joueur
peut choisir de Burn 2 ou piocher 1 dans n'importe quel ordre* ». La 383.3.d.1 donne l'ordre entre
joueurs (dérivé, écrit) ; la 383.3.d donne l'ordre **à l'intérieur d'un siège** au joueur — et
`AwaitingKind::OrderTriggers` (382) n'a aucun producteur, le moteur ordonnant par la lecture des
zones puis le rang (`.agent/moteur.md`, entrée « 383.3.d »).

1. **Le producteur de `order_triggers`** : quand la file de fin de pas contient **plus d'une**
   capacité d'un même siège, l'attente `order_triggers` se pose pour ce siège, `detail` = les
   capacités à ordonner (source décrite dans la forme de la 7a, sans `id` — le navigateur compose
   `order:{…}` ; l'agent propose la grammaire de l'identifiant, la stance de `declared:0,2`) ; une
   seule capacité ne pose pas de question ; deux sièges se traitent l'un après l'autre dans l'ordre
   de la 383.3.d.1.
2. **La politique CPU** est un aveu nommé (`offer_order` ou équivalent : l'ordre de l'offre, celui
   que le moteur prenait seul) — `decided_by` la porte, `alternatives` les ordres offerts.
3. **Ce que ça change de la FEPR** : les items d'un même siège sont posés Pending dans l'ordre
   choisi **avant** que le premier soit finalisé — l'agent vérifie contre 383.3 et
   `RiftboundTriggerDetector` `#ordre`, et dit où l'attente s'insère (entre la détection et la pose,
   donc **avant** la question de cible de la tranche 3 : on ordonne, puis chaque item Pending
   demande sa cible à son tour).
4. **Test** : Kai'Sa + Minefield sur un Conquer en test d'API — les deux ordres, la Chain qui en
   résulte, et le siège CPU. Le tableau `AwaitingKindProducerTest` gagne une ligne.

Si `Minefield` (`burn`, sans handler) ne compile pas, l'agent prend deux écoutantes compilables du
même siège — ou monte le test au moteur avec deux capacités `draw` — et le dit.

## Décisions ⚖️ — TRANCHÉES par Raulnet le 2026-08-26

| ⚖️ | Décision | Le motif de Raulnet |
|---|---|---|
| n°1 | **A — participants** | deux écoutantes distinctes sur un seul fait (« *When I conquer* » : la carte qui déclenche ; « *When you conquer here* » : le Battlefield), qui se cumulent et résolvent dans l'ordre que le joueur choisit → ⚖️ n°4 |
| n°2 | **A — dérivé de la transition** | « *un événement qui se déclenche pour la première fois doit être résolu. S'il est oublié par les joueurs et qu'un événement le déclenche une deuxième fois, l'événement a déjà eu lieu* » — les règles de tournoi le lisent ainsi |
| n°3 | **A — `SuspensionStage::Target`** | la séquence : le Move ouvre le Showdown, l'unité devient Attacker, le cri part, et une unité adverse **non cachée** (811) reçoit 1 dégât — la cible désignée par le contrôleur à cet instant, avant toute action du Showdown |
| n°4 | **dans cette task** (tranche 2b) | l'ordre entre deux déclenchements d'un même siège est un choix du joueur (383.3.d) |

Le texte des options est gardé ci-dessous pour ce qu'il a coûté de les écarter.

**⚖️ n°1 — un fait de joueur avec une localité ET des participants (tranche 2).** « *When I
conquer* » (30 capacités) et « *When you conquer here* » (13) écoutent le même fait avec deux « à
quoi » différents, et `EmittedEvent` n'en porte qu'un.

- **A (recommandée)** — `EmittedEvent` gagne un champ optionnel `participantInstanceIds` (les
  objets qui *héritent* du fait, 466.3.c) ; `sourceInstanceId` reste la localité (le Battlefield,
  ce que `Held` fait déjà pour « *hold here* ») ; `requiresTheSource()` du détecteur accepte
  « source **ou** participant ». Un seul événement par Conquer, donc « *When you conquer* » part
  **une** fois. La file n'est jamais sérialisée : aucun schéma. Le look-back n'a pas à s'en mêler,
  les participants sont lus à l'instant du fait (une unité rappelée en 3d n'y est pas, 466.3.d) ;
- **B** — un événement par unité présente **plus** un pour le Battlefield : « *When you conquer* »
  partirait N+1 fois, faux ;
- **C** — le détecteur dérive « je suis au Battlefield nommé » depuis le plateau : zéro champ, mais
  la lecture se fait à la détection (fin de pas) et non à l'instant du fait, donc après le Cleanup —
  une unité morte entre-temps ne serait plus « là » alors qu'elle a conquis.

**⚖️ n°2 — « la première fois pendant un combat » (383.4.e.2.a, tranche 1).**

- **A (recommandée)** — **dérivé** de la transition du marqueur : la 323.2 ne pose la désignation
  que sur une unité présente, et pendant un Combat une unité ne peut pas partir puis revenir (144.1.c
  interdit le Move, un Recall ou un Kill ne revient pas) — donc « gagne le marqueur qu'elle n'avait
  pas » **est** « la première fois ». Zéro schéma. Le cas que ça ne couvre pas est nommé : un effet
  qui **retire** une désignation en plein Combat, dont aucune carte n'a de producteur ;
- **B** — une mémoire sur `Showdown` (les instances déjà déclenchées ce combat), schéma **1.24**.
  Exact par construction, mais un champ que rien ne lit tant que A tient.

**⚖️ n°3 — la forme de la cible d'une capacité déclenchée (tranche 3).**

- **A (recommandée)** — un item Pending dont la 355.8 est due par son contrôleur, porté par la
  mécanique de la task-39 : une `SuspensionStage` de plus (`target`, à côté de `cost` et
  `resolution`), donc **schéma 1.24**, `awaitedSeat()` la lit déjà en premier, le Smart Pass la
  refuse déjà (`#ni-la-419-3`). `awaitsController` reste `false` : rien n'est « joué », rien n'est
  reprenable (358.5) — le motif que la task-39 a écrit ;
- **B** — `awaitsController = true` sur l'item : réutilise le chemin d'une activation, mais rend
  **reprenable** une capacité que personne n'a jouée, ce que la 1.23 a refusé nommément ;
- **C** — choisir la cible à la **détection** (fin de pas, avant que l'item soit posé) : viole la
  383.3 (l'item est posé Pending d'abord) et priverait un humain de la question.

## Mesure de fin

`unemitted_event` **102 → ~30** (`conquered`, `gains_*`, `combat_won` à zéro ; restent
`combat_ended` 2, `combat_opened` 1, `showdown_started` 2 et les autres familles) ; les trois
colonnes de `effects:coverage` **par tranche**, avec la liste nommée de ce qui entre et de ce qui
change de motif ; `targeting_effect: triggered:*` monte à la tranche 1 et descend à la 3 ;
`unsupported_trigger: logic` 24 → N, nommé. `make test` +N par tranche, stan, cs, `test-suites-check`.
Lux/Garen à chaque tranche (60 Combats et 30 Conquers par relevé : les cris **partent**), une
seconde paire par carte entrante. `db-e2e` : les sept plateaux peuvent bouger si un siège CPU y
répond à une cible de capacité — un checkpoint qui rougit se dit. `js-e2e` en non-régression ;
`js-e2e-full` au merge.

## Hors périmètre — nommé

`Red Brambleback` (« *conquer effects … trigger an additional time* », une réplication de
déclenchement) ; `stun` ×6, `double`, `gain_xp`, `create_token`, `gain_point` (handlers absents) ;
les montants dérivés (`stat_ref` : « *equal to my Might* ») ; `combat_ended`, `combat_opened`,
`showdown_started` (5 écoutantes, aucun effet compilable — les émetteurs s'écriront avec leur
premier auditeur, la règle de `#grain-action`) ; les sujets `unrecorded` (grammaire) ; la 346.1 (le
Focus ne tourne pas sur une Chain ouverte par un déclenchement — à **vérifier** en tranche 3, pas à
écrire) ; `[Deflect]` sur une cible de capacité (356.2.a.2, task des coûts additionnels).

---

## Tranche 1 — LIVRÉE (2026-08-26)

**`gains_attacker_designation` et `gains_defender_designation` ont leur émetteur** — les dixième et
onzième de `GameEvent` —, et c'est le **quatrième** émetteur du dépôt livré sans qu'aucune carte ne
l'entende, après `became_mighty` (task-25), `buff_spent` (task-26) et `move_completed` (task-37,
jusqu'à la 39). Ce qui entre est venu d'ailleurs.

### Mesuré

| | avant | après |
|---|---|---|
| `riftbound:effects:coverage` | 19 / 89 / **1 072** | 19 / **90** / **1 071** |
| déclencheurs neutralisés | 6 | **6** |
| `unemitted_event` | 102 | **80** |
| dont `gains_attacker_designation` | **23** | **0** |
| dont `gains_defender_designation` | **9** | **0** |
| dont `conquered` | 32 | **38** |
| `unsupported_trigger` | 84 | **64** |
| dont `logic` | **24** | **0** |
| dont `role:none` | 15 | **19** |
| `targeting_effect` | 52 | **62** |
| `trigger_subject_unknown` | 44 | **51** |
| `unsupported_effect` | 104 | **111** |
| `unsupported_node` | 189 | **206** |
| liste jouable, plateau vide | 48 | **49** |
| liste jouable, une unité au Battlefield | 54 | **55** |
| écoutantes réellement compilées | **12** | **15** (sur 13 cartes) |

`make test` **2 009 → 2 021** (36 462 assertions), `test-suites-check` 2 021 = 1222+212+499+88,
`make stan` [OK] No errors (baseline inchangée), `make cs` 0 fichier sur **727**.

### ⚠️ UNE carte entre, et ce n'est pas une désignation — ÉCART AU CADRAGE

La spécification annonçait « **zéro entrée** » et elle a raison des désignations : les **65**
capacités du corpus qui les écoutent — 56 l'Attacker, 26 le Defender, dont 17 les deux — sont
**toutes** refusées, et aucune ne compile ni en `abilities` ni en section 136. L'émetteur est donc
écrit et **sans auditeur**, ce qu'un test daté affirme sur le corpus entier
(`RiftboundPlayableCardsTest` `#designations-sans-auditeur`).

Ce qui entre vient du point 3 de la tranche : **`Scrapheap`** (ogn-182-298), « *When this is played,
discarded, or killed, draw 1* ». Ses **trois** événements ont un émetteur depuis longtemps, et seul
le refus en bloc du `trigger.logic` la retenait — elle devient donc une **écoutante réelle**, la
treizième du corpus, et la seule que cette tranche ouvre.

### ⚠️ Le `logic` du corpus est UNIFORME, mesuré avant d'accepter

Les **38** nœuds `logic` des artefacts portent **tous** la valeur `"or"`, **tous** avec `filters`
vide et `condition` nulle : **aucune carte hors forme**, ce que le cadrage demandait de nommer.
Elles se répartissent en `gains_attacker|gains_defender` (17, dont 2 en section 136),
`conquered|held` (11, dont 1 en section 136), `chosen|unit_readied` (5),
`card_played|beginning_phase_started` (2), `card_played|ability_activated` (2) et
`card_played|card_discarded|permanent_killed` (1) — 38 en tout. Le compte de **24 cartes** que la
mesure d'entrée donnait est celui du motif `unsupported_trigger: logic`, c'est-à-dire la PREMIÈRE
capacité refusée de chaque carte, et jamais celui des nœuds.

**`and` est refusé par son nom** (`assertEventLogic()` `#et-est-refuse`). Le schéma l'autorise,
aucune carte ne le porte, et l'accepter en ferait un `or` sous un autre nom : `listensTo()` répond
vrai au premier des deux, donc la capacité partirait deux fois trop tôt, sans erreur et sans trace.

**Les onze `conquered|held` changent de motif et non de camp** : elles cessent d'être refusées sous
`logic` et le sont sous `unemitted_event: conquered` (32 → **38**, +6 nettes — les cinq autres
butaient déjà ailleurs), c'est-à-dire sous le travail que la tranche 2 fera. C'est `inertOrRefused()` qui les y range — « *un déclencheur qui écoute AUSSI un
événement émis n'est jamais inerte* » —, et cette branche devient atteignable pour de bon.

### ⚠️ Le fait du JOUEUR n'est pas crié, et c'est mesuré

La 383.4.e dit « *a Unit **or Player*** » et `CombatProcess::open()` désigne bien les deux joueurs.
Le cri n'est pas écrit, pour deux raisons qui s'additionnent (`GameEvent::GainsAttackerDesignation`
`#le-joueur-ne-crie-pas`) :

- **zéro carte du corpus porte la forme qui l'entendrait.** Les 65 capacités se répartissent en
  `self/any` (50), `unrecorded` (8), `filtered/unrecorded` (3), `any/here`+`controller` (3),
  `any/unrecorded`+`controller` (1) — **aucune** `any/any`+`controller`, c'est-à-dire aucun
  « *When **you** attack* » sans localité, que le cadrage supposait pourtant majoritaire ;
- **l'émettre à côté des cris d'unités ferait partir une telle capacité N+1 fois** : un sujet
  `any/any` ne compare aucun `sourceInstanceId`, donc il entend déjà chaque unité désignée.

Ce qui le débloquerait est nommé et appartient à la tranche 2 : le `participantInstanceIds` du
⚖️ n°1, qui laisse **un** événement porter sa localité *et* les objets qui héritent du fait.

### ⚠️ Les trois Battlefields qui disent « *here* » attendent la tranche 2

`Fortified Position`, `Reaver's Row` et `Ravenbloom Conservatory` disent « *When you defend
**here*** » (`any/here`, `role: controller`). Le compilateur accepte cette forme, et le détecteur
comparerait alors le `sourceInstanceId` de l'événement — l'**unité** désignée — au carton du
**Battlefield** qui écoute : la capacité ne partirait jamais.

**Aucune des trois ne compile**, mesuré carte par carte, donc ce silence n'existe pas :
`unsupported_node: choose`, `unsupported_node: optional`, `unsupported_effect: reveal` — et
`Loyal Pup` (sfd-126-221), la quatrième `role: controller`, bute plus tôt sur
`trigger_subject_unknown: any/unrecorded`. Le test les nomme une par une pour rougir si l'une
s'ouvrait **avant** que le `participantInstanceIds` ne lui donne de quoi être entendue. C'est le
seul endroit du dépôt où un lien de dépendance entre deux tranches soit vérifiable plutôt que promis.

### Deux tests d'API ont changé de MOTIF, et c'est ce qu'on leur demande

`Overzealous Fan` (sfd-128-221) — la carte de la demande de Raulnet du 2026-08-16 — passait
`unemitted_event (gains_defender_designation)` et passe **`unsupported_node (cost_gated:optional)`**,
c'est-à-dire le « *you may* » de la 383.3.a que le ⚖️ n°1 de la task-39 laisse hors périmètre. Un
refus plus profond est un refus plus juste, et deux tests l'ont vu bouger : celui de la cascade
(`RiftboundPlayableCardsTest`) et celui du payload servi au navigateur
(`GameSessionUnplayableHandTest`). Un identifiant **servi à l'écran** doit faire rougir quelque
chose quand il change, sinon un joueur lit un motif que le moteur ne rend plus.

### Remesure CPU contre CPU

`.agent/moteur.md#duree-cpu-40-1`. La paire de référence est **identique graine par graine**
(17/50/32,1/σ9,5, 20-10, 427 cartes, 13 630 pas) ; une seconde paire a été choisie **pour la carte
qui entre** — `Jinx Champion Deck Origin` porte 3 `Scrapheap` — et y gagne **41 pioches**, sept
graines de longueur différente, aucun changement de gagnant.

### Écarté nommément

Le fait du joueur (ci-dessus) ; `conquered` et `combat_won` (tranche 2) ; l'ordre 383.3.d
(tranche 2b) ; la cible d'une capacité déclenchée (tranche 3), qui est ce qui retient les 50
« *When I attack* » du corpus ; le `participantInstanceIds` du ⚖️ n°1, dont ce dossier mesure le
besoin sans l'écrire ; toute mémoire sur `Showdown` (⚖️ n°2 option B) — la transition suffit, et le
cas qu'elle ne couvrirait pas n'a aucun producteur ; aucun schéma, aucune ligne de JS, aucune de CSS.

### À vérifier au merge

`make js-e2e`, `make js-test`, `make js-e2e-full` et `make db-e2e` n'ont pas été rejoués — aucune
ligne de JS, de CSS, de projection ni de schéma ne bouge, et la remesure de la paire de référence
est identique graine par graine, donc les sept plateaux pré-montés devraient remonter aux mêmes
comptes. **C'est une prédiction, pas une mesure.**
