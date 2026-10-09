# Task 40 — les émetteurs de COMBAT (464.2.c, 466.3, 469.1) et la cible d'une capacité déclenchée (355.5.b)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 25 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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
- `src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action`, `#became-mighty-remesure`, `#move-completed-remesure`,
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

`.agent/mesures.md#duree-cpu-40-1`. La paire de référence est **identique graine par graine**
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

---

## Tranche 2 — LIVRÉE (2026-08-26)

**`conquered` (469.1) et `combat_won` (466.3) ont leur émetteur** — les douzième et treizième de
`GameEvent` — et, à la différence des deux de la tranche 1, **ils ont des auditeurs**. `conquered`
était le plus écouté des événements muets de tout `UnemittedEvent` : 86 capacités dans les
artefacts, 38 cartes au motif de refus, et un fait qui se produisait depuis la task-06 (30 parties
sur 30 finies par les points). Il aura attendu son cri quatorze tasks.

### Mesuré

| | tranche 1 | tranche 2 |
|---|---|---|
| `riftbound:effects:coverage` | 19 / 90 / **1 071** | 19 / **94** / **1 067** |
| déclencheurs neutralisés | 6 | **6** |
| `unemitted_event` | 80 | **34** |
| dont `conquered` | **38** | **0** |
| dont `combat_won` | **8** | **0** |
| `unsupported_node` | 206 | **239** |
| `unsupported_effect` | 111 | **117** |
| `trigger_subject_unknown` | 51 | **53** |
| `targeting_effect` | 62 | **63** |

`make test` **2 021 → 2 036** (36 621 assertions), `test-suites-check` 2 036 = 1237+212+499+88,
`make stan` [OK] No errors (baseline inchangée), `make cs` 0 fichier sur **735**.

**Quarante-deux cartes changent de motif** vers un refus plus profond — 33 vers `unsupported_node`
(`cost_gated:optional` 13 → 22, `optional` 20 → 27, `create_token` 19 → 25,
`conditional:comparison` 2 → 7), 6 vers `unsupported_effect`, 2 vers `trigger_subject_unknown`, 1
vers `targeting_effect`. C'est le comportement voulu : un refus plus profond est un refus plus juste.

### Les QUATRE cartes qui entrent, nommées

| Carte | Ce qu'elle imprime | Ce qui la rend audible |
|---|---|---|
| `Zaun Warrens` (ogn-298-298) | « *When you conquer **here**, discard 1, then draw 1* » | la **source** est le Battlefield (`any/here`) |
| `Nidalee, Cat Form` (unl-114-219) | « *When **I** win a combat, draw 1* » | les **participants** (`self/any`) |
| `Glorious Executioner` (sfd-185-221, sfd-242-221) | « *When **you** win a combat, draw 1* » | le siège seul (`any/any`) |

<a id="les-trois-formes-etaient-reelles"></a>
**LES TROIS FORMES DU ⚖️ n°1 SONT TOUTES REPRÉSENTÉES, et c'est ce qui le valide par la mesure
plutôt que par le raisonnement.** Le ⚖️ opposait « *When I conquer* » et « *When you conquer here* »
en pariant qu'un seul `sourceInstanceId` ne pouvait pas servir les deux ; les quatre entrantes
couvrent **les trois** lectures possibles d'un fait de joueur, et une seule d'entre elles serait
servie par l'option B — celle qui n'a besoin de rien. Les deux autres seraient soit muettes (`self`
comparé à un Battlefield), soit doublées (`any/any` entendant deux cris).

### ⚠️ Le Final Point CONQUIERT quand même — tranché à la règle

Le cadrage demandait de trancher « *un Conquer refusé au Final Point (471.1.b) est-il encore un
Conquer ?* ». **Oui**, et les deux règles le disent chacune de leur côté :

| Refus | Le mot de la règle | Le Conquer a-t-il eu lieu ? |
|---|---|---|
| 470 / 469.1 — déjà scoré ce tour | « *a Battlefield they did not yet **Score** this turn* », dans la **définition** du Conquer | **non** — rien n'est crié |
| 471.1.b — le Final Point | « *tries to **Gain a Point** through a Conquer* » | **oui** — le cri part |

C'est la seule lecture qui ne fasse pas dépendre un déclenchement du **score** de son contrôleur :
« *When I conquer, draw 1* » piocherait autrement selon qu'on est à un point de la victoire ou non,
ce que rien n'écrit. Et le contrôle est **déjà établi** quand `conquer()` est appelée —
`establishControl()` a posé le contrôleur —, donc le fait de la 469.1 est accompli dans les deux
branches (`CombatProcess::conquer()` `#deux-refus-et-un-seul-fait`).

### ⚠️ « No Result » a TROIS causes et non deux, et la première est celle qu'on oublie

La 466.3.d : « *There is "No Result" if **units were recalled during step 3d of the Combat
Cleanup**, if both Players have units present …, or if neither player has units present* ». Un
assaut repoussé laisse **un seul camp** debout, donc les deux causes symétriques le déclareraient
vainqueur — `announceCombatResult()` teste le Recall **en premier** pour ça.

**Et la 466.3.a se lit sur le `Showdown` et jamais sur les unités** : le camp perdant n'en a plus
(c'est la définition de sa défaite), donc il ne reste aucun marqueur de son côté. C'est le
`Showdown` stocké au schéma 1.13 qui porte les désignations de **joueurs**, et l'intervalle où il
les porte (464.2.c.1 → 466.7) est exactement celui où la 466.3 les demande.

### ⚠️ `combat_lost` (466.3.b) n'est PAS écrit, et c'est une décision

Aucune capacité du corpus ne l'écoute — `EventDictionary.json` le dit lui-même dans sa propre
description (« *no card in the 952-card corpus currently uses "lose a combat" as trigger text —
flagged as lower-confidence* »). L'écrire produirait un cri que rien n'entend et un `case` de plus
dans deux vocabulaires fermés. La 466.3.b est le complément exact de la condition qu'on calcule ;
elle n'est simplement pas publiée.

### ⚠️ Le fait du JOUEUR pour les DÉSIGNATIONS reste non crié — et le champ existe pourtant

C'est la question que la tranche 1 avait laissée ouverte, et la réponse a changé de nature :
**`participantInstanceIds` existe, donc la forme qui servirait ce fait est connue** — un événement
par siège et par passage de Cleanup, le Battlefield en source, les unités qui viennent d'être
désignées en participants. Les trois formes de sujet y répondraient chacune par son bout, comme
pour un Conquer.

**Elle n'est pas écrite, et trois raisons s'additionnent** (`GameEvent::GainsAttackerDesignation`
`#le-joueur-est-servable-et-non-servi`) :

- **zéro auditeur, re-mesuré** : toujours aucun `any/any`+`controller` au corpus, et les trois
  `any/here`+`controller` — `Fortified Position`, `Reaver's Row`, `Ravenbloom Conservatory` — **ne
  compilent toujours pas** (`unsupported_node: choose`, `: optional`, `unsupported_effect: reveal`,
  au chiffre près). Le silence que ce cri lèverait n'existe donc pas : il n'y a personne pour ne
  pas l'entendre ;
- **la forme par lot ROUVRIRAIT la 383.4.e.2.a**, que la tranche 1 avait fermée par la dérivation :
  un renfort qui arrive après l'ouverture (464.2.c.3.a) est un **second** lot pour le même siège,
  donc un `any/any` partirait deux fois dans un Combat là où la règle dit « *for the FIRST TIME* ».
  Le refermer demanderait la mémoire sur `Showdown` que le ⚖️ n°2 a écartée (option B) ;
- **le cri par unité reste EXACT** : une unité ne gagne son marqueur qu'une fois par Combat, donc
  rien de ce qui est écrit aujourd'hui ne ment.

**Ce qui le débloquera est donc une CARTE et non plus un champ**, et le test daté de
`RiftboundPlayableCardsTest` `#designations-sans-auditeur` rougira ce jour-là.

<a id="un-combat-ne-drainait-rien"></a>
### ⚠️ ET UN DÉFAUT PLUS VIEUX QUE LA TASK EST TOMBÉ AVEC — un Combat ne DÉTECTAIT rien

**`RiftboundAdvanceSession::combatStep()` ne drainait pas la file d'événements**, et ce depuis la
task-06. Les cinq autres pas de cette classe le font ; celui-là non. Or un Combat émet : le Combat
Cleanup de la 466.1 crie un `permanent_killed` par unité qui meurt (323.4), et la file n'est
**jamais sérialisée** — donc ces cris étaient perdus au snapshot suivant, en silence.

**Ce que ça coûtait** : un `[Deathknell]` sur une unité tuée **en Combat** ne partait jamais, alors
que le même Deathknell part quand la même unité meurt au Cleanup d'un autre pas. `Watchful Sentry`
(ogn-096-298) est la carte qui le montre, et **aucun test ne la faisait mourir pendant un Combat**.

**Il n'était pas trouvable avant cette tranche**, et c'est ce qui le rend intéressant : ce pas
n'avait rien à drainer tant que le Combat n'émettait rien de son cru. `combat_won` et `conquered`
lui en donnent, donc le silence a cessé d'être inoffensif — et il s'est vu **en écrivant le test de
la 2b**, dont le lot de déclenchements restait obstinément vide.

### Remesure CPU contre CPU

`.agent/mesures.md#duree-cpu-40-2`. La paire de référence est **identique graine par graine**
(17/50/32,1/σ9,5, 20-10, 427 cartes, 13 630 pas) ; une seconde paire est choisie pour la carte qui
entre — `Zed Champion Deck` porte `Zaun Warrens` — et y gagne **22 pioches** et 22 questions de la
422.1.a, pour deux graines de longueur différente et aucun changement de gagnant.

### Écarté nommément

`combat_lost` (ci-dessus) ; le fait du joueur pour les désignations (ci-dessus) ; la cible d'une
capacité déclenchée (tranche 3), qui est ce qui retient les 50 « *When I attack* » ; toute mémoire
sur `Showdown` (⚖️ n°2, option B) ; aucun schéma pour cette tranche-là — `participantInstanceIds`
vit dans une file **jamais sérialisée** (`Boardgame` `#transitoire`), ce que le ⚖️ n°1 annonçait
mot pour mot ; aucune ligne de JS, aucune de CSS.

---

## Tranche 2b — LIVRÉE (2026-08-26)

**`AwaitingKind::OrderTriggers` a son producteur** (383.3.d), et c'était **la dernière des neuf
valeurs du contrat de `docs/getdesign.md` §12.12 à n'en avoir aucun**. Les neuf attentes ont
désormais un producteur *et* un répondeur, ce qui n'était jamais arrivé depuis la task-02 —
`SeatDecisionContractTest` `#plus-aucune-orpheline` l'affirme au lieu de le laisser deviner.

### Ce qu'il a fallu n'est pas un tri, c'est un INSTANT

`RiftboundTriggerDetector::detect()` **détectait et plaçait dans le même geste**, donc il n'existait
aucun moment où une capacité soit partie sans être sur la Chain — et c'est précisément ce moment que
la 383.3.d décrit (« *the player … selects the order to **place them on the Chain*** »). Les deux
gestes sont séparés :

| Méthode | Ce qu'elle fait |
|---|---|
| `collect()` | ce qui est **parti**, dans l'ordre de la 383.3.d.1 — la Chain n'a rien reçu |
| `place()` | pose ce qui n'a rien à choisir, et **s'arrête** devant un lot de plusieurs |
| `resume()` | réordonne le lot, le place **en entier**, et continue |

**L'ordre d'avant n'a pas disparu, il est devenu un DÉFAUT nommé** : c'est celui que `collect()`
produit, celui que l'offre présente en premier, et celui que `OfferOrderPolicy` reprend.

### Le schéma monte à 1.24, et c'est le cas le plus net des quatre états internes

`Boardgame::$pendingTriggers` — les capacités parties et pas encore placées. **Rien ne peut la
redériver** : elles ne sont pas sur la Chain (325, c'est ce qu'on ordonne), et le **fait** qui les a
fait partir vit dans une file que `detect()` vient de vider et que rien ne sérialise. Une partie
reprise sans ce champ perdrait les déclenchements **en silence**.

**Un payload 1.23 se lit VIDE**, et c'est la lecture EXACTE : détecter et placer étant un seul
geste, aucun plateau ne pouvait porter une capacité partie et non placée.

### La forme de l'attente et de son identifiant

| | Ce qui est servi |
|---|---|
| `awaiting.kind` | `order_triggers`, règle **382** — la section des Triggered Abilities, dont la 383.3.d est la sous-règle (`AwaitingKind` `#382-ou-383-3-d`) |
| `awaiting.detail` | `{triggers: [{rank, event, abilityIndex, section, source: {instanceId, cardId, name, location}}, …]}` |
| l'identifiant | **`order:{rangs}`** — `order:1,0`, la grammaire de `declared:0,2` (117.1) |
| aux deux sièges ? | **oui** — ce qui a déclenché est public (328), à l'inverse du `detail` de la 422.1.a |

**Des RANGS et non des `instanceId`**, et c'est une règle plutôt qu'une commodité : la 808.2.a
décrit deux Deathknell d'un **même permanent**, donc un identifiant d'instance ne distinguerait pas
les deux entrées à ordonner. Et la réponse est une **permutation** et non une désignation, ce
qu'un identifiant par candidate ne saurait pas exprimer — d'où la grammaire de `declared:`.

**`source` est la forme de la 7a et pas une cinquième** : les quatre clefs de
`awaiting.detail.candidates` et de `chain.items[].source`, servies par le **même**
`RiftboundCardLocator`.

### La politique CPU est un aveu qui ne déplace RIEN, et c'est vérifiable

`offer_order` prend le premier ordre offert, c'est-à-dire **exactement** ce que le moteur faisait
seul. C'est ce qui distingue cet aveu des sept autres : `first_card_in_hand` jette une carte qu'une
autre politique garderait, celui-ci reproduit le comportement d'avant — et la remesure le
**mesure** plutôt que de le promettre.

**Elle reste l'aveu même sous un profil qui NOTE** (`best_score:…`), et pour une raison de forme :
les sept lectures d'`ActionFeature` portent sur un **objet** qu'une action désigne, et un ordre n'en
désigne aucun. Un `BestScoreOrderPolicy` devrait noter autre chose que ce que ce dépôt sait lire,
c'est-à-dire inventer une opinion — ce que le ⚖️ n°3 de la task-31 refuse.

### ⚠️ Le test d'API n'emploie PAS la paire du cadrage, mesuré

Le dossier désignait `Kai'Sa, Survivor` + `Minefield`. **Aucune des deux ne compile**, et pour des
motifs qu'il n'annonçait ni l'un ni l'autre :

| Carte | Ce qui la refuse | Ce que le cadrage prévoyait |
|---|---|---|
| `Kai'Sa, Survivor` (ogn-039-298) | `unsupported_keyword` — son `[Accelerate]` | « *mais `[Accelerate]` la retient ailleurs ?* » — la question était bonne |
| `Minefield` (sfd-212-221) | `unsupported_effect: **place_in_zone**` | « *`burn`, sans handler* » — ce n'est même pas cet effet-là |

La paire retenue est **deux exemplaires de `Glorious Executioner`**, et elle est meilleure : les
deux portent le même sujet `any/any`+`controller`, donc elles partent sur le même fait **sans
qu'aucune localité ni aucun `instanceId` n'entre en jeu**. Le test mesure l'ORDRE et rien d'autre.

**Et son plateau a dû être corrigé DEUX fois par le moteur lui-même**, ce qui vaut d'être noté :
un contre un, la 465.2 fait se tuer mutuellement les deux unités et la 466.3.d rend « No Result »
(deux attaquants sont nécessaires) ; et avec `Watchful Sentry` en garnison, le lot comptait
**trois** capacités — son `[Deathknell]`, que le correctif de la tranche 2 vient de débloquer. Le
montage final emploie `Recruit (DE)` (ogn-271-298), une unité **sans aucune capacité**.

### Ce qui a changé de comportement, et qui n'était pas prévu

**`RiftboundTriggerDetectorTest::test_a_here_trigger_fires_once_for_its_own_battlefield` a changé
de résultat**, et c'est toute la tranche : deux `Grove of the God-Willow` d'un même siège arrivaient
sur la Chain dans la foulée, elles **attendent** désormais leur ordre. Ce test était déjà écrit,
décrivait déjà un siège qui tient deux battlefields, et attendait simplement que quelqu'un lise la
383.3.d. Il est scindé en deux — le lot de deux qui demande, et le lot d'un qui ne demande pas.

### Remesure CPU contre CPU

Les deux paires ci-dessus valent pour les deux tranches : elles ont été prises **après** la 2b.
La paire de référence est identique graine par graine, donc **l'attente est ouverte pour un humain
sans qu'une machine change d'avis** — ce qu'un producteur doit faire quand la règle qu'il applique
était jusque-là tranchée arbitrairement.

### Écarté nommément

Le chemin **HUMAIN côté navigateur** — aucune ligne de JS n'est écrite, et ce que le front devra
composer est nommé ci-dessus (`order:{rangs}` depuis les `rank` servis, sur le modèle exact de la
modale de Mulligan qui compose `declared:0,2`) ; un ordre **incrémental** (« celle-ci d'abord,
puis… »), qui est la forme à écrire le jour où un lot dépasserait `MAX_ORDERED = 3` — au-delà,
l'énumération lève plutôt que de rendre 24 entrées à un menu ; un `BestScoreOrderPolicy` (ci-dessus) ;
et toute réécriture des parties passées, dont les déclenchements ont été ordonnés par le moteur —
c'est la stance du ⚖️ n°1 de la task-33.

### À vérifier au merge

`make js-e2e`, `make js-test` et `make js-e2e-full` n'ont pas été rejoués — aucune ligne de JS ni
de CSS ne bouge. **⚠️ Mais le SCHÉMA monte (1.24) et la projection gagne un champ**, donc
`make db-e2e` doit être rejoué : les sept plateaux pré-montés sont rejoués par le vrai moteur, qui
détecte désormais après un Combat. La paire de référence étant identique graine par graine, ils
*devraient* remonter aux mêmes comptes — **c'est une prédiction, pas une mesure**, et c'est la
première tranche de ce dossier où elle est moins sûre qu'ailleurs.

---

## Tranche 3 — LIVRÉE (2026-08-27)

**La 355.5.b a son producteur** : quand la 383.3 pose un item de capacité dont l'effet **cible**,
l'item reste **Pending** et son contrôleur désigne (355.8). C'est la **seconde source** de l'attente
`target`, et le client n'a **rien à distinguer** — même `kind`, même `rule`, même forme de `detail`,
même identifiant composé. C'est le mouvement que la task-39 avait fait pour `choice` (422.1.a), à
l'identique et sur l'autre attente.

**Zéro ligne de JS, zéro ligne de CSS**, ce que le cadrage demandait de vérifier plutôt que de
promettre : `target.js` répond tel quel, et le parcours Playwright de cette tranche le **constate
dans un navigateur**.

### Mesuré

| | tranche 2b | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 94 | **103** |
| refusées | 1 067 | **1 058** |
| déclencheurs neutralisés | 6 | **6** |
| `targeting_effect` | 63 | **47** |
| `unsupported_node` | 239 | **245** |
| `unsupported_ability` | 324 | **325** |
| listes de corpus | 49 / 56 | **54 / 61** |

`make test` **2 057 → 2 067** (39 221 assertions), `test-suites-check` 2 067 = 1255+212+499+101,
`make stan` [OK] No errors (baseline inchangée), `make cs` 0 fichier sur 738.

### Les NEUF cartes qui entrent, nommées — et une seule est un Attack Trigger

Aucune ne sort. Ce que la tranche retire est le refus `targeting_effect: triggered:*`, qui comptait
**huit** capacités sous cinq lignes et en compte **zéro** :

| Carte | Ce qu'elle écoute | Ce qu'elle cible |
|---|---|---|
| **`Crackshot Corsair`** (ogn-130-298) | `gains_attacker_designation` | `deal_damage` sur une ennemie **`here`** |
| `Navori Fighting Pit` (ogn-283-298) | `held` | `buff` sur une unité **`here`** |
| `Riptide Rex` (ogn-092-298) | `card_played` | `deal_damage` sur une ennemie |
| `Harnessed Dragon` (ogn-234-298) | `card_played` | `kill` sur une ennemie |
| `Whiteflame Protector` (ogn-082-298), `Gem Jammer` (sfd-007-221), `Field Musicians` (ven-026-166) | `card_played` | un `modifier` sur une cible |
| `Inviolus Vox` (unl-027-219) | `conquered` (tranche 2) | un `modifier` sur une amie |
| `Ruined Rex` (unl-067-219) | `permanent_killed` | `deal_damage` sur une ennemie |

**⚠️ ÉCART AU CADRAGE — UN SEUL Attack Trigger entre, et le point 4 en annonçait trois.** Il
nommait `Crackshot Corsair`, `Twilight Reveler` et `Inviolus Vox` ; le premier entre, le deuxième
reste refusé (son `excludes` — « *another friendly unit* » — n'est pas une forme servie), et le
troisième entre **par un autre événement** que celui que le cadrage lui prêtait : il écoute
`conquered`, l'émetteur de la **tranche 2**, et non une désignation. Le compte réel des Attack
Triggers ouverts par cette tranche est donc **un**.

**Et SEPT des neuf n'ont rien à voir avec « *here* »** : elles entrent parce que `assertNoTarget()`
disparaît, c'est-à-dire parce que la 355.5.b a un producteur. Deux seulement portent
`is_at_my_battlefield` — le Corsair et la Fosse.

### `assertNoTarget()` disparaît en ENTIER, et c'est le point 2 poussé plus loin

Le cadrage disait « *disparaît pour les formes que le producteur sait servir ; le refus reste pour
ce qu'il ne sait pas* ». Elle disparaît **totalement**, et le refus reste quand même — parce qu'il
était **déjà posé plus tôt** : `requirement()` refuse `each`, `up_to`, une `reference` et chaque
`filter` qu'il ne sait pas lire, sous un détail plus précis que ne l'était `triggered:{effet}`. Les
trois sites qui l'appelaient (`compileAbility()`, `listeners()`, `fromAbilities()`) n'avaient donc
rien à garder que le refus d'après ne garde mieux — ce que la table ci-dessus mesure : les cinq
lignes `triggered:*` tombent à zéro et **aucune** carte ne devient jouable sans l'être.

L'anchor `#cible-capacite` reste, en commentaire du site où le moment est désormais servi : il
racontait pourquoi une capacité qui cible refusait sa carte entière, et c'est le raisonnement qui
décide de la prochaine forme qu'on ouvrira.

### « *here* » lit une LOCATION, et la règle gagne contre le nom de l'artefact

`TargetRequirement` gagne un quatrième champ, `atSourceLocation` (359.3.f.1, 141.1.a.1), lu par
`RiftboundTargetView::legalFor()` — qui a dû gagner un paramètre, et c'est le seul endroit du
dossier où une signature bouge : les trois premiers champs se lisent sur la **candidate**, celui-ci
compare sa Location à celle d'un **second objet**, la source de la capacité.

**Mesuré : 92 nœuds `target` du corpus le portent, sur 90 cartes** — le prédicat de cible le plus
fréquent de loin, les dix-sept autres totalisant 44 occurrences. Toute autre `namedConditions` est
refusée **par son nom** (`…:filter:namedConditions:{prédicat}`), donc `Arena Bar` passe de
`buff:filter:namedConditions` à `…:is_exhausted` : la ligne dit enfin quel travail la rouvrirait.

**La grammaire l'appelle `is_at_my_battlefield` et la 141.1.a.1 dit LOCATION** — « *a Battlefield
**or their Base*** ». Pris à la lettre, le nom rendrait `false` sur deux unités qui se font face à
une Base, donc appliquerait **moins** que la carte : c'est l'arbitrage que la task-35 a tranché pour
le « *there* » d'`En Garde`, et il est repris tel quel.

**Aucune garde de compilation n'a été nécessaire**, et c'est mesuré plutôt que supposé : les **106**
`is_at_my_battlefield` du corpus vivent **tous** dans une capacité (`triggered` 73, `static` 29,
`activated` 2, plus 3 en section 136), et `compile()` n'accumule les pas d'aucune des trois. Une
carte de main n'a donc pas de source à comparer, ce qu'un test daté sur le corpus entier garde.

### ⚠️ AUCUNE CIBLE LÉGALE — la capacité est RETIRÉE, et le cadrage citait la mauvaise règle

Le point 1 nommait la 359.3.e.6 (« *instructions with illegal targets are ignored* »). **Elle est
fausse ici**, et l'appliquer aurait laissé l'item résoudre en exécutant ses **autres** instructions.
La règle qui décide est la 355.8 lue à l'endroit :

```
355.8.    Valid choices must be made for all targets in order to put a spell or ability on the chain.
383.3.a.2 … the Triggered Ability is removed from the chain and is considered to have not triggered.
358.5.    … the actions taken in this process are undone.
```

Une capacité dont aucune cible n'est légale **n'atteint jamais la Chain** : `PlayCard::
withdrawPendingAbility()` la retire, marque le Cleanup Outstanding, et la partie continue comme si
elle n'avait pas déclenché. C'est la 383.3.b.1 de la task-39 (une finalisation qui échoue) appliquée
à l'autre moitié du Process of Play — et c'est aussi ce qui rend le `#tout-ou-rien` vrai : jouer la
capacité à moitié serait exactement le silence que ce dépôt refuse.

### ⚠️ LA 346 A DÛ ÊTRE ÉCRITE, et 10 PARTIES SUR 30 GELAIENT

Le hors-périmètre disait « *la 346.1 … à **vérifier** en tranche 3, pas à écrire* ». **Il a fallu
l'écrire**, et c'est la découverte de la tranche.

`.agent/moteur.md` nommait la 340.2.a comme non écrite depuis la task-06 avec sa condition de
levée : « *ce qui manque est un item de Chain qui résolve **pendant** un Showdown* ». La cible d'une
capacité déclenchée en produit un à **chaque** Attack Trigger. Le trou a donc cessé d'être théorique :
la 340.2 retire Priority à tout le monde, le Showdown reste ouvert, son détenteur du Focus n'a plus
Priority, et `awaitedSeat()` rend `null` sur un plateau que **personne ne peut plus faire avancer**.

**Mesuré avant correctif : `Terminées 20/30`**, sans qu'une seule ligne ne plante — le pire des
comportements, et le même que `#long-etait-vert-sur-un-gel` avait payé une fois. Reproduit plus vite
par `riftbound:game:simulate --runs=12` (7 gels sur 12), puis diagnostiqué en instrumentant le
simulateur : Combat Showdown ouvert, `focus: 1`, `priority: null`, `passes: 0`, Chain vide, aucune
suspension.

`ChainProcess::returnToAnOpenState()` `#346` l'écrit, appelée par les **deux** sorties d'item
(`resolve()` et `resolveImmediate()`). Deux choses valent d'être retenues :

- **le « *chain opened as a result of* » de la 346.1 se DÉRIVE**, sans champ de plus : la Chain est
  une pile, donc le dernier item retiré est le premier posé, c'est-à-dire l'opener. Le stocker
  aurait été une seconde vérité à tenir d'accord avec l'ordre de la pile ;
- **ce qu'il faut lire est « déclenchée » et non « capacité »** : la 346.1 exempte une **déclenchée**
  et jamais une **activée** (377), que son contrôleur a décidé de jouer. `awaitsItsController()`
  distingue exactement les deux, et c'est le champ que la task-29 a écrit pour ça (schéma 1.21).

**La seconde moitié de la 346.1 est vide et le restera** : une capacité qui `[Add]` n'atteint jamais
la Chain (429.2), donc il n'y a rien à en exempter.

**Isolée sur `main`, la 346 seule ne déplace RIEN** : `17 / 50 / 32,1 / σ9,5`, `20-10`, 13 630 pas,
suite identique graine par graine. Le gel n'était atteignable qu'avec les cartes de cette tranche,
ce qui est la preuve qu'elle est bien la sienne et pas un correctif emprunté.

### Le cycle entier en test d'API, et les deux moitiés de la 355.10.d.2

`tests/Api/GameSessionTriggeredTargetTest.php` (6 tests) déroule le cycle sur le chemin HTTP : une
unité « *When I attack, deal 1 to an enemy unit here* » à un Battlefield contesté → le Combat s'ouvre
→ le Cleanup désigne (464.2.c.3) → la capacité est **Pending** → `awaiting.kind: target` pour son
contrôleur → `target:` → finalisation → fenêtre → résolution → dégât.

Trois choses que le test a apprises et qu'une lecture n'aurait pas données :

- **une seule cible légale ne pose AUCUNE question** (355.10.d.2), donc le test à un seul ennemi
  affirme trois choses à la fois : `awaiting.kind` n'est **jamais** `target`, `state.suspended` reste
  `null`, **et** la capacité a bel et bien atteint la Chain — sans cette troisième, « aucune
  question » serait aussi satisfaite par « rien ne s'est produit » ;
- **un dégât TUE un Recruit** (Might 1, 143.2 → 323.5), donc l'assertion ne peut pas lire un
  `damage` sur la désignée : elle lit qu'elle a **quitté** le Battlefield et que l'épargnée y est
  encore à 0. Le montage à deux ennemis a dû être écrit pour ça ;
- **la Chain est vidée AVANT le Combat Damage Step**, ce que le point 5 demandait de vérifier :
  `CombatProcess::outstanding()` se tait tant qu'un item est sur la Chain (336, 465.1), donc l'ordre
  est tenu par la **structure** et n'a demandé aucune ligne.

### Plateau pré-monté et parcours Playwright — LIVRÉS

`tests/js/e2e/scenarios/attaque-cible.json` (graine 14, `Garen Proving Grounds` / `Lux Proving
Grounds`, **462 pas** — de loin le plus gros des huit) et `tests/js/e2e/session-attack-target.spec.js`
(3 parcours). **Le geste a été vu dans un navigateur.**

**Le scénario n'a pas été écrit à la main, il a été DÉRIVÉ d'une mesure** : une partie CPU vs CPU sur
30 graines a été jouée, `session_decisions` interrogée pour trouver le seul choix de cible d'une
capacité du siège 0 (graine 14, deux `Daring Poro` au même Battlefield), et les **47** décisions de
ce siège recopiées comme gestes humains. C'est ce qui rend un plateau de vingt tours écrivable sans
inventer un état que personne ne joue — la doctrine de `StagedScenario` `#rien-nest-fabrique`.

**⚠️ ET LA DÉRIVATION A TROUVÉ UN DÉFAUT DE JOURNAL, nommé et non corrigé** : le chemin CPU consigne
`declared:1,0` là où `RiftboundMulliganActions::forHandSize()` n'énumère **que** des paires
croissantes (`$second = $first + 1`). Un `action_id` de mulligan consigné pour une machine peut donc
être une chaîne que `POST /action` **refuserait** — `idFor()` ne trie pas ses positions. C'est le
défaut de la task-33 vu à l'envers (le journal disait « déclinée » une annulation que rien
n'autorisait) ; ici il dit « faite » une action que l'offre ne contient pas. Le corriger déplace un
identifiant consigné dans toutes les parties passées, donc c'est une tranche à soi, avec sa mesure.

**Les checkpoints ont tenu du premier coup**, source et candidates comprises : `p0:ogn-130-298:2`
(le Corsair), deux `ogn-210-298` à `battlefield:0`, `state.closed` et `state.showdown` à `true` —
c'est la première attente `target` de ce dossier posée **pendant un Combat**.

### `make db-e2e` — les sept plateaux rejoués, et DEUX bougent

| Plateau | avant (contrôle sur `main`) | après |
|---|---|---|
| `capacite-offerte` | 20 | 20 |
| **`cible-attendue`** | 117 | **123** |
| `defausse-attendue` | 15 | 15 |
| `equipement-offert` | 118 | 118 |
| `main-phase-runes` | 17 | 17 |
| `marchand-bouge` | 46 | 46 |
| **`move-et-showdown`** | 111 | **117** |
| `attaque-cible` | — | **462** |

Les deux qui bougent sont les deux de la graine **26001**, `Lux Proving Grounds` / `Garen Proving
Grounds` — et `Garen` porte trois `Crackshot Corsair`. Le +6 est donc l'Attack Trigger qui part pour
de bon, et **tous les checkpoints tiennent quand même** : ce que ces plateaux affirment est un état,
pas un compte de pas. Le contrôle « avant » a été pris en remisant `src/` et en reconstruisant la
base, ce qui rend les deux colonnes comparables.

### Remesure CPU contre CPU

`#duree-cpu-40-3`. La paire de référence **bouge** — c'est la première fois de cette task —, et la
seconde paire est un **résultat** : `Leblanc Tempo Primer` passe de `0-30` à `4-26`.

### Le side-fix — l'ordre des poids vient du VOCABULAIRE, et le tri est au plugin

`RiftboundSeatWeightsTest::test_the_uniform_profile_weighs_every_reading_at_one` compare
`ActionFeature::uniform()` par `assertSame()`, donc les clefs **et leur ordre** ; l'ordre venait de
Postgres, qui n'a aucune raison de le tenir — `heuristic_weights` porte une ligne par lecture et
**aucune colonne de rang** (`.agent/database.md`), donc une requête sans `ORDER BY` rend celui que
le moteur a sous la main, et il change avec un `VACUUM` ou un simple passage de suite.

**Corrigé à la source, et l'endroit est décidé par une règle et non par commodité** : le tri **ne
peut pas** vivre dans le repository du Core, où `feature` est un identifiant **opaque du plugin** —
un `ORDER BY feature` n'y produirait qu'un ordre **alphabétique**, stable mais étranger au jeu et
différent de celui qu'`ActionFeature::uniform()` publie. Seul le plugin connaît son vocabulaire :
`RiftboundSeatWeights::inVocabularyOrder()` `#l-ordre-vient-du-vocabulaire` range dans l'ordre
d'`ActionFeature::cases()`, à l'endroit unique où la base devient un `SeatWeights`. Une lecture que
le vocabulaire ne nomme pas n'est **pas jetée** : elle passe après, triée par son identifiant — un
poids resté en base après un renommage doit rester **comptable** (`provenance`).

Changer l'assertion aurait masqué la vraie fragilité au lieu de la retirer, et le test qu'elle
gardait était juste : la liste offerte et la liste résolue sont la même.

### Écarté nommément

Les montants dérivés (`stat_ref`, « *equal to my Might* ») — `unsupported_node: stat_ref` **1 → 5**,
ce qui est le comportement voulu : cinq cartes tombent sur un refus plus profond depuis que leur
cible compile ; `keyword_value` 0 → **2**, même mouvement ; une cible **liée** au choix précédent
(`reference`), un `up_to` (355.13) et un `each` (355.10.d), tous refusés par `requirement()` avec
leur nom ; les seize autres `namedConditions` du corpus, refusées **par leur prédicat** ; le chemin
**humain** de `order_triggers` en JS (tranche 2b, toujours ouvert) ; et le tri des positions de
`RiftboundMulliganActions::idFor()` (ci-dessus).

### À vérifier au merge

**Rien de ce dossier n'est une prédiction cette fois** : `make db-e2e` a été rejoué et les huit
plateaux sont mesurés, `make js-e2e` a été rejoué **en entier** (67 verts en 8,0 min, contre 64
avant — les trois de plus sont ceux de cette tranche) contre un serveur servant ce worktree, et la
base de mesure a été supprimée. **`make js-e2e-full` (`@long`) n'a PAS été rejoué** : il déroule
`Lux Proving Grounds` contre `Garen Proving Grounds`, dont la remesure **bouge** ici — c'est donc le
seul endroit de cette tranche où une vérification manque, et elle porte sur un parcours dont le
plafond de quarante minutes protège précisément d'un moteur qui tournerait en rond.

**⚠️ ET UN PASSAGE DE `make test` A RENDU UN ÉCHEC QUI NE S'EST PAS REPRODUIT** :
`RiftboundGameSimulatorTest::test_a_simulated_match_writes_nothing_at_all` a compté **un
`GameSnapshot` de plus** entre son `before` et son `after`, une fois, dans un passage complet. Le
même test est vert seul, sa classe est verte, la suite `engine` est verte, et deux passages complets
suivants rendent **2 067 verts**. C'est une pollution inter-fichiers d'un test qui appelle `flush()`
après avoir compté, de la même famille que le `zend_mm_heap corrupted` de la task-36 — un `make test`
rouge se raconte plutôt qu'il ne se tait.

---

## Mini-tranche plateau — LIVRÉE (2026-08-27)

**Le geste HUMAIN d'`order_triggers` (382, 383.3.d)**, que la tranche 2b avait nommé et laissé
ouvert dans son « écarté nommément » : « *aucune ligne de JS n'est écrite, et ce que le front devra
composer est nommé ci-dessus — `order:{rangs}` depuis les `rank` servis, sur le modèle exact de la
modale de Mulligan qui compose `declared:0,2`* ». C'est ce qui est écrit, et rien d'autre.

**FRONT SEULEMENT : zéro ligne de `src/`, zéro ligne de CSS.** Ce qui bouge est un module
(`public/js/session/order-triggers.js`), un hôte de plus au gabarit, son garde de page, et son test
unitaire. Le contrat servi par la tranche 2b n'a eu besoin d'aucune retouche — ce que cette tranche
vérifie plutôt qu'elle ne le promet.

**C'est la NEUVIÈME et dernière valeur d'`AwaitingKind` à recevoir sa porte côté navigateur.** La
tranche 2b avait fermé le contrat côté moteur (« *les neuf attentes ont désormais un producteur et
un répondeur* ») ; les neuf ont maintenant, en plus, un **geste humain**.

### Le geste : une liste réordonnable, aux BOUTONS

Le composant existait déjà et attendait son producteur, comme `.fx-source` et `.fx-drop` avant la
tranche 6 : `.rb-order`, `.rb-order__n`, `.rb-order__btns`, `.rb-order__btn` (section 30.7 du thème,
§12.12 les nomme pour ce `kind` précis). Il est employé **tel quel**.

**La poignée de glissement (`.rb-order__grip`) n'est PAS rendue**, et c'est le commentaire du thème
lui-même qui le décide : « *RFT-UX-006 : toute action au glisser doit avoir une alternative. Ici les
BOUTONS sont le chemin principal et le glisser l'option — l'inverse rendrait l'ordre des
déclenchements inaccessible au clavier* ». Une poignée dessinée sans gestionnaire serait un
`cursor: grab` qui promet un geste que personne n'écoute, ce que `target.js claim()` refuse mot pour
mot pour `role="button"`. Le glisser reste écrivable ; l'option d'un chemin déjà complet n'est pas
une dette.

**Aucune touche nouvelle**, donc **aucune ligne de `#help-modal`** : `.rb-order__btn` sont des
`<button>`, `Entrée` et `Espace` les activent nativement, et c'est le point 3 de
`src/Plugin/Riftbound/.agent/plateau.md#touches`. Écrire un `keydown` par-dessus ferait partir le geste **deux fois**, la
stance de la modale de Mulligan. **Pas d'`Échap` non plus** — la 383.3.d ne rend pas l'ordre
facultatif, donc il n'y a rien à renoncer.

### ⚠️ La seule conversion du module : la liste montre la RÉSOLUTION, l'identifiant porte le PLACEMENT

C'est ce qui ne se devine pas, et deux règles tirent en sens contraire :

| Règle | Ce qu'elle dit |
|---|---|
| **383.3.d** | le joueur choisit « *the order to **place them on the Chain*** » — et c'est ce que `order:{rangs}` porte (`RiftboundOrderTriggersActions` `#forme`) |
| **340.1** | la Chain résout du plus **récent** au plus ancien — donc le premier posé résout en **dernier** |

Deux lectures étaient possibles, une seule est tenable :

- **afficher l'ordre de POSE** aurait été littéral (la liste *serait* l'identifiant) et aurait
  produit deux écrans qui se contredisent à une seconde d'intervalle : la surimpression de la Chain
  affiche déjà la pile **à l'envers** et écrit « résout du haut » (§12.13, `chain.js`
  `#la-surimpression-entiere`), donc le premier item du panneau passerait en bas au pas suivant ;
- **afficher l'ordre de RÉSOLUTION** est ce que le thème a déjà tranché : le commentaire de
  `.rb-order__n` dit « *le numéro est l'ordre de RÉSOLUTION, pas un rang de liste : il se relit dans
  la chaîne* ».

L'inversion est donc **retenue, nommée, isolée dans une fonction pure et éprouvée dans les deux
sens** (`orderActionId()`, plus un test qui vérifie qu'elle est une **involution** — recomposer
depuis son résultat rend l'identifiant de départ). Et le panneau l'écrit **en toutes lettres** — « en
haut, celle qui résout en premier … donc elle sera posée en dernier » —, ce que §12.13 exige d'une
flèche pour exactement ce motif : « *elle se lit aussi bien « A puis B » que « B nourrit A »* ».

**Ce n'est pas une règle calculée dans le navigateur** : c'est la même convention d'affichage que
`chain.js` applique déjà à la même 340.1, écrite là où le joueur la lit au lieu d'être supposée
comprise.

### Ce que le module ne fait pas

- **il n'énumère pas les ordres.** Le moteur en offre N! bornés à `MAX_ORDERED = 3` ; le front
  compose **un** identifiant depuis la liste rangée, et `POST /action` en vérifie l'appartenance.
  Lire l'offre pour griser des permutations serait `legalActions` sous un autre nom ;
- **il n'applique aucun plafond.** Un lot de quatre lève **côté moteur**, avant que le panneau ne
  s'ouvre : recopier `MAX_ORDERED` ici serait une règle de plus dans le navigateur, et une règle qui
  se tairait. C'est la stance du plafond de la 117.1 dans la modale de Mulligan ;
- **il ne trie pas et ne déduplique pas**, à l'inverse de `declaredId()` : la 117 n'énumère que des
  positions croissantes, donc `declared:3,1` désignerait la même main sans figurer dans la liste ;
  ici l'ORDRE **est** la réponse, et `order:1,0` et `order:0,1` sont deux réponses opposées. Un rang
  répété (`order:0,0`) part tel quel et se fait refuser par le moteur avec son code fermé — ce qui
  vaut mieux qu'une permutation fabriquée par l'écran ;
- **il ne dit pas ce qu'une capacité fera** : l'attente sert le **fait** qui l'a fait partir, pas
  l'effet, la stance de `RiftboundTargetActions` `#pas-la-carte` ;
- **il ne rend aucune illustration.** `image()` produit une `.rb-bd__img` en `width/height: 100%`,
  dimensionnée par la face qui la porte ; dans la colonne `1fr` d'un `.rb-order__item`, qui n'a
  aucune hauteur, elle s'étirerait. La redimensionner demanderait une règle dans `app.css`,
  c'est-à-dire d'inventer une variante que le thème n'a pas — le nom et la location suffisent à
  désigner la carte, et le design tranchera s'il veut une vignette.

### Deux choses que le rang SERVI protège, et le cas n'est pas théorique

`#detail-d-ordre` demandait mot pour mot que le rang ne soit pas compté par l'écran, et c'est ce qui
rend une liste réordonnable sûre : la position d'un item dans le DOM est une position
d'**affichage**, `rank` est une position de **règle**. Le module range des **rangs** et jamais des
positions, et `data-rank` les porte sur chaque `<li>`.

Ce que ça protège se lit dans le lot le plus courant : **deux entrées peuvent porter la même carte,
et même la même instance** — la 808.2.a décrit deux Deathknell d'un **même permanent**. Un module
qui aurait clefé par `instanceId` (le réflexe de `target.js` et de `discard.js`) aurait confondu les
deux entrées sans qu'une ligne ne plante.

### L'hôte est distinct de celui du Mulligan, et c'est une décision

`[data-order-triggers]` est le **second** hôte de décision de cet écran, et le premier ajouté depuis
la reprise du plateau du 2026-08-16. Ce sont deux décisions et non deux moments d'une seule : la 117
se pose une fois par siège à la mise en place, celle-ci au milieu d'un tour et autant de fois qu'un
lot part d'un même siège. Un hôte partagé ferait qu'un module devrait deviner à quelle question
l'autre répondait.

Il est servi **vide et masqué**, avec sa `data-action-url` — les deux moitiés que
`SessionPlayPageTest` verrouille pour le Mulligan depuis la tranche 2, reprises pour lui : le
remplir côté serveur obligerait le moteur à décider deux fois quelles capacités sont parties, une
pour le HTML et une pour la projection.

### Ce que le thème n'avait pas

**Un CONTENANT pour un panneau de décision EN COURS DE PARTIE**, et ce n'est pas un oubli isolé : la
section 30.7 donne la **liste** sans sa boîte, et la section 30.6 fait exactement pareil pour la
modale de paiement (`.rb-pay__*` existe, son contenant non) — alors que §12.12 promet « *un
composant chacun* » pour les neuf attentes.

Le seul overlay du thème est celui de la **mise en place** (`.rb-setup` / `.rb-setup__panel`,
section 28), et ce module l'emprunte : la règle que sa propre documentation énonce — « *UNE MODALE
PAR DÉCISION, jamais par étape* » — vaut mot pour mot ici, la 383.3.d **est** une décision et elle
gèle le tour tant qu'elle n'a pas de réponse (rien n'est sur la Chain, personne d'autre ne peut
agir). Les deux règles empruntées sont génériques — un fond fixe, une boîte bordée — et aucune ne
porte de mise en place, d'où **zéro ligne de `app.css`**. Mais **le nom ment**, et c'est le nom
qu'une spécification doit corriger. La remontée est écrite dans `.agent/plateau.md`
`#ordonner-des-declenchements`, avec les trois questions qu'elle laisse ouvertes.

**La seule autre classe empruntée hors thème est `.list-unstyled`, de Bootstrap** : le thème n'a
aucun reset de liste, donc une `<ol>` porterait DEUX numéros — celui du navigateur et le
`.rb-order__n`. Une utilitaire plutôt qu'une règle dans `app.css`, l'ordre que `.agent/frontend.md`
prescrit. Et une `<ol>` plutôt qu'une suite de `<div>` parce que c'est un **ordre** : un lecteur
d'écran annonce « 2 sur 3 » sans qu'on le lui écrive.

### ⚠️ AUCUN PARCOURS PLAYWRIGHT, ET C'EST MESURÉ — 210 parties, ZÉRO `order_triggers`

Le cadrage demandait un plateau pré-monté `ordre-declenchements` **si un deck du corpus permet
d'atteindre deux déclenchements compilables d'un même siège sur un même fait**, dérivé d'une mesure
comme `attaque-cible` l'a été. **Aucun ne le permet**, et le dire est la mesure.

`app:e2e:stage` monte par `GameSessionService` et déroule par `GameSessionPlayService`
(`ScenarioStager` `#appelant-de-plus`) : elle ne **fabrique** aucun état, donc un plateau ne peut
naître que d'une suite de gestes qu'une partie réelle produit. La question est donc « une partie
réelle pose-t-elle cette attente ? », et elle se répond en interrogeant `session_decisions`.

**Six appariements, 210 parties, `kind = 'order_triggers'` à ZÉRO** :

| Paire (siège 0 / siège 1) | Parties | Pourquoi elle était candidate | `order_triggers` |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 30 | la paire de référence — `Garen` porte **3 `Crackshot Corsair`** (« *When I attack* ») | **0** |
| `Leblanc Tempo Primer` / `Lux Proving Grounds` | 30 | **3 `Ruined Rex` + 3 `Watchful Sentry`** — six Deathknells | **0** |
| `Leblanc Tempo Primer` / `Garen Proving Grounds` | 30 | les mêmes six, contre un deck qui attaque | **0** |
| `Lux Infinite Combo` / `Garen Proving Grounds` | 30 | 3 `Watchful Sentry` | **0** |
| `Jinx Champion Deck Origin` / `Garen Proving Grounds` | 30 | **12 écoutantes**, dont 2 `Undercover Agent` et 3 `Scrapheap` (183 choix de la 422.1.a) | **0** |
| `Garen Proving Grounds` / `Garen Proving Grounds` | **60** | le miroir — **six** Corsairs sur la table | **0** |

La mesure de référence est reproduite **au chiffre près** au passage (31,4 / σ8,7, 18-12, 464
cartes, 2 165 taps, 27 cibles, 289 résolutions, 13 856 pas), ce qui vérifie que cette tranche ne
touche à rien du moteur.

**Un `order_triggers` d'un siège CPU AURAIT laissé une ligne** — `GameSessionOrderTriggersTest`
`test_the_other_order_is_recorded_as_an_alternative` l'affirme —, donc le zéro est une **absence
d'occurrence** et non une absence de trace.

#### Pourquoi le corpus ne l'atteint pas — 43 écoutantes, et trois familles seulement pourraient batcher

Les **43** cartes exécutables du corpus qui écoutent ont été énumérées (les 19 jouables plus les 103
exécutables de `riftbound:effects:coverage`, croisées au texte normalisé). La grande majorité écoute
« *When you play me* » — un fait qui ne concerne **qu'une carte à la fois**, donc deux exemplaires
ne partent jamais ensemble, quel que soit leur nombre en jeu. Restent trois familles, et chacune est
hors de portée pour une raison différente :

| Famille | Ce qu'il faudrait | Pourquoi le CPU n'y arrive pas |
|---|---|---|
| **2+ Deathknell qui meurent ensemble** (`Watchful Sentry`, `Ruined Rex`, `Undercover Agent`) | deux unités d'un même siège tuées dans le **même** Cleanup (465.2) | `first_play_then_first_move` déplace **une** unité par tour, donc deux unités d'un même siège se trouvent rarement au même Battlefield, et plus rarement encore y meurent ensemble |
| **2+ `Crackshot Corsair` qui attaquent ensemble** | deux Corsairs au même Battlefield **au moment** où le Combat s'ouvre | un Move ouvre le Showdown **immédiatement** (450 → 323.9 → 335 gèle le tour), donc le second n'arrive jamais avant la résolution du premier Combat |
| **`Zaun Warrens` + un Equipment qui écoute `conquered`** (`Doran's Ring`, `Warmog's Armor`, `Cull`) | l'Equipment **attaché** au conquérant | un `[Equip]` est une capacité **activée** (818.1) et **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`) |

**La troisième est la plus intéressante**, parce que c'est la seule qui ne dépende ni du hasard ni du
nombre de parties : `endless_riches_jinx` porte 2 `Doran's Ring` **et** `Zaun Warrens`,
`fiora_champion_deck` porte 3 `Warmog's Armor`. Le lot de deux y est **structurellement présent** et
reste inatteignable tant qu'aucune politique n'active. Ce qui le débloquerait n'est donc pas une
carte mais un `CardScorer` — la même limite que `#duree-cpu-29-2` a nommée pour les coûts non
standard, retrouvée par un autre chemin.

#### Ce que ça laisse, et le précédent

**Le mur est celui de `marchand-bouge` (task-39) et d'`equipement-offert` (task-32), pour la
troisième fois** : le geste est écrit, éprouvé en unitaire, son attente l'est de bout en bout sur le
chemin HTTP (`GameSessionOrderTriggersTest`, six tests depuis la tranche 2b) — et **personne ne l'a
encore vu dans un navigateur**. Les deux précédents ont été débloqués par une tranche ultérieure, et
celui-ci le sera par ce qui débloque la troisième ligne du tableau.

**Le montage à la main a été écarté plutôt que choisi** : il aurait éprouvé un plateau que personne
ne joue, ce que la famille des scénarios pré-montés existe précisément pour éviter
(`StagedScenario` `#rien-nest-fabrique`). **Aucun parcours neuf**, donc aucun compte de `js-e2e` ne
bouge.

### ⚠️ Ce qui N'A PAS pu être rejoué, et pourquoi — un worktree frais n'est pas un arbre de travail

Cette tranche a été écrite dans un **worktree git isolé**, et trois vérifications s'y heurtent à la
même cause : un worktree ne contient que les fichiers **suivis**, donc il lui manque tout ce que le
dépôt génère et ignore — `var/e2e-stage.json` (le manifeste des plateaux pré-montés),
`var/cardast-run.json` et ses voisins, et les **611 Mo** de `public/images/game/*/cards/`. Ce n'est
pas une propriété de la tranche mais de l'endroit où elle a été écrite, et c'est nommé plutôt que
tu :

| Vérification | Ce qui a été fait | Résultat |
|---|---|---|
| `make js-check` | rejoué | **vert** |
| `make js-test` | rejoué | **225 verts** (215 + 10) |
| `SessionPlayPageTest` | rejoué contre le worktree | **17/17**, l'hôte neuf compris |
| `make test` complet | rejoué **deux fois**, avec et sans les modifications remisées | **2 073 / 111 échecs** contre **2 072 / 111 échecs** — soit **+1 test et ZÉRO échec neuf** |
| `make js-e2e` complet | tenté, **abandonné** | l'arbre manque les images et les artefacts ; les échecs sont ceux de l'environnement |
| `session-skeleton.spec.js` | rejoué, avec et sans les modifications remisées | **5 verts / 1 rouge** contre **5 verts / 1 rouge** (le même, `:178`) |

**Les deux contrôles « avec et sans » sont ce qui remplace la vérification manquante**, et ils
disent la même chose des deux côtés : le tronc du dépôt rendu par les mêmes commandes, sur la même
base, échoue **exactement autant** sans cette tranche qu'avec. Le compte de `make test` monte de
**un** — le garde du nouvel hôte — et rien d'autre ne bouge. Un contrôle sur l'arbre de `main`, sur
la même base, rend **2 072 verts** : c'est ce qui prouve que les 111 sont l'arbre et non le code.

**Ce qui reste à faire au merge**, donc, et c'est court : `make js-e2e` (et `js-e2e-full`) depuis un
arbre de travail complet. Aucun parcours n'est ajouté ni modifié, et le seul JS qui entre dans le
chemin commun est **une ligne d'import et un appel de rendu** dans `main.js` — les cinq parcours de
`session-skeleton.spec.js` qui ont tourné les couvrent déjà, plateau chargé et boucle de pas
comprise.

### Écarté nommément

- **le glisser** (`.rb-order__grip`, ci-dessus) — l'option d'un chemin principal complet ;
- **un plafond côté écran** — `MAX_ORDERED` est au moteur et lève là-bas ;
- **la traduction d'un `event`** — `combat_won` est le mot de `GameEvent`, celui que
  `riftbound:effects:coverage` compte et qu'un joueur peut chercher : la doctrine de `translate.js`,
  appliquée sans exception ;
- **`abilityIndex` écrit seul** — l'artefact porte deux listes depuis le schéma CardAst 2.151, donc
  un rang seul a cessé d'être une adresse (`ChainItem::$sourceAbilitySection`, schéma 1.22) ; la
  section (`rules_text` / `effect_text`, 136) est imprimée avec ;
- **toute lecture de `legalActions`** — le champ n'est pas servi, et pas une ligne de ce dossier ne
  le nomme ;
- **une entrée dans `#help-modal`** — aucune touche nouvelle, et lister une touche que le navigateur
  porte est ce que `#touches` refuse (le garde de `SessionPlayPageTest` la confronterait à un
  littéral qui n'existe pas).

## Mesures

Blocs déménagés depuis `.agent/mesures.md` le 2026-09-04 (task-62), mot pour
mot, ancres conservées.

<a id="designations-remesure"></a>
**ET 19 ET 90 DEPUIS LE 2026-08-26 — task-40, tranche 1, les DEUX émetteurs de désignation
(464.2.c.3, 383.4.e/f).** `Cleanup::assignCombatDesignations()` crie quand une unité gagne un
marqueur qu'elle n'avait pas, donc `gains_attacker_designation` et
`gains_defender_designation` quittent `UnemittedEvent` pour `GameEvent` (9 émetteurs → **11**,
25 verdicts → **23**).

| | task-35 | task-40 tranche 1 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 89 | **90** |
| refusées | 1 072 | **1 071** |
| déclencheurs neutralisés | 6 | **6** |
| `unemitted_event` | 102 | **80** (`gains_attacker` 23 → **0**, `gains_defender` 9 → **0**, `conquered` 32 → **38**) |
| `unsupported_trigger` | 84 | **64** (`logic` 24 → **0**, `role:none` 15 → **19**) |
| `targeting_effect` | 52 | **62** |
| `trigger_subject_unknown` | 44 | **51** |
| `unsupported_effect` | 104 | **111** |
| `unsupported_node` | 189 | **206** |
| liste jouable, plateau vide | 48 | **49** |
| liste jouable, une unité au Battlefield | 54 | **55** |

<a id="designations-sans-auditeur"></a>
**⚠️ AUCUNE DES 65 ÉCOUTANTES NE COMPILE, et c'est le QUATRIÈME émetteur du dépôt livré sans
auditeur** — après `became_mighty` (task-25), `buff_spent` (task-26) et `move_completed`
(task-37, jusqu'à ce que la 39 lui en donne). Mesuré : **56** capacités écoutent l'Attacker,
**26** le Defender, dont **17** les deux par un `logic: or`, et pas une seule ne passe le
compilateur. Un test daté l'affirme sur le corpus entier
(`RiftboundPlayableCardsTest` `#designations-sans-auditeur`).

Ce qui les retient, par forme de sujet : **50** en `self/any` (« *When I attack* ») butent sur
leur **cible** — « *deal 1 to an enemy unit **here*** », d'où `targeting_effect:
deal_damage:filter:namedConditions` 0 → **7** — ou sur leur effet ; **8** sur un sujet
`unrecorded` (trou de grammaire) ; **4** sur un `role: controller` (ci-dessous). C'est
exactement le déplacement que le cadrage annonçait : un refus plus juste, et zéro entrée.

<a id="le-here-attend-les-participants"></a>
**⚠️ ET LES TROIS BATTLEFIELDS QUI DISENT « *here* » ATTENDENT LA TRANCHE 2.**
`Fortified Position`, `Reaver's Row` et `Ravenbloom Conservatory` disent « *When you defend
**here*** » (`any/here`, `role: controller`), et le compilateur accepte cette forme. Le
détecteur comparerait alors le `sourceInstanceId` de l'événement — l'**unité** désignée — au
carton du **Battlefield** qui écoute (`TriggerListener::requiresTheSource()`) : la capacité ne
partirait jamais.

**Aucune des trois ne compile**, mesuré carte par carte, donc ce silence n'existe pas —
`unsupported_node: choose`, `unsupported_node: optional`, `unsupported_effect: reveal`, et
`Loyal Pup` (la quatrième `role: controller`) bute plus tôt sur
`trigger_subject_unknown: any/unrecorded`. Ce qui les rendra audibles est le
`participantInstanceIds` du ⚖️ n°1 de la task-40 (tranche 2), qui laisse **un** événement
porter sa localité *et* les objets qui héritent du fait.

<a id="le-logic-or-fait-entrer-une-carte"></a>
**⚠️ ET LA CARTE QUI ENTRE N'EST PAS UNE DÉSIGNATION — c'est le `logic: or`.** La même tranche
accepte un `trigger.logic` **quand il ne porte que sur des événements** (383.2.a,
`RiftboundEffectCompiler::assertEventLogic()` `#or-nest-pas-une-logique`) : ce n'est pas une
logique mais une **liste**, et `TriggerListener::listensTo()` la lisait déjà. Mesuré avant
d'accepter : les **38** nœuds `logic` du corpus portent **tous** `"or"`, tous avec `filters`
vide et `condition` nulle — aucune carte hors forme, ce que le cadrage demandait de nommer.
`and` reste refusé **par son nom** : il dirait « les deux faits se sont produits », ce qu'une
liste ne sait pas exprimer, donc l'accepter serait un `or` joué sous un autre nom.

L'entrante est **`Scrapheap`** (ogn-182-298), « *When this is played, discarded, or killed,
draw 1* », dont les **trois** événements ont un émetteur depuis longtemps : elle devient la
**treizième** écoutante réelle du corpus (12 → 13 cartes, 12 → 15 déclenchements compilés).
Les **onze** `conquered|held`, elles, changent de motif sans changer de camp — de `logic` vers
`unemitted_event: conquered`, c'est-à-dire vers le travail de la tranche 2.

<a id="conquered-remesure"></a>
**ET 19 ET 94 DEPUIS LE 2026-08-26 — task-40, tranche 2, `conquered` (469.1) et `combat_won`
(466.3).** Ce sont les douzième et treizième émetteurs de `GameEvent`, et à la différence des
deux de la tranche 1 **ils ont des auditeurs** : `conquered` était le plus écouté de tous les
événements muets — 86 capacités dans les artefacts, 38 cartes au motif de refus, et un fait
qui se produisait depuis la task-06 (30 parties sur 30 finies par les points).

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 90 | **94** |
| refusées | 1 071 | **1 067** |
| déclencheurs neutralisés | 6 | **6** |
| `unemitted_event` | 80 | **34** (`conquered` 38 → **0**, `combat_won` 8 → **0**) |
| `unsupported_node` | 206 | **239** |
| `unsupported_effect` | 111 | **117** |
| `trigger_subject_unknown` | 51 | **53** |
| `targeting_effect` | 62 | **63** |

**QUATRE cartes entrent, et elles couvrent les TROIS formes de sujet** — ce qui valide le
⚖️ n°1 par la mesure plutôt que par le raisonnement :

| Carte | Ce qu'elle imprime | Ce qui la rend audible |
|---|---|---|
| `Zaun Warrens` (ogn-298-298) | « *When you conquer **here**, discard 1, then draw 1* » | la **source** est le Battlefield (`any/here`) |
| `Nidalee, Cat Form` (unl-114-219) | « *When **I** win a combat, draw 1* » | les **participants** (`self/any`) |
| `Glorious Executioner` (sfd-185-221, sfd-242-221) | « *When **you** win a combat, draw 1* » | le siège seul (`any/any`) |

Une seule de ces trois lectures serait servie par un `sourceInstanceId` nu ; les deux autres
seraient soit **muettes** (`self` comparé au carton d'un Battlefield), soit **doublées**
(`any/any` entendant un cri par unité). C'est exactement ce que `EmittedEvent`
`#participants` porte : la source reste la **localité** (466.3.c dit que ce sont les objets
qui *héritent* du fait), et les participants sont ceux à qui il arrive.

**QUARANTE-DEUX cartes changent de motif** vers un refus **plus profond**, ce qui est le
comportement voulu : 33 vers `unsupported_node` (`cost_gated:optional` 13 → 22, `optional`
20 → 27, `create_token` 19 → 25, `conditional:comparison` 2 → 7), 6 vers
`unsupported_effect`, 2 vers `trigger_subject_unknown`, 1 vers `targeting_effect`.

<a id="le-final-point-conquiert-quand-meme"></a>
**⚠️ UN CONQUER REFUSÉ AU FINAL POINT CRIE QUAND MÊME, et c'est tranché à la RÈGLE** — les
deux refus de `conquer()` n'ont pas la même nature :

| Refus | Le mot de la règle | Le cri part-il ? |
|---|---|---|
| 470 / 469.1 — déjà scoré ce tour | « *a Battlefield they did not yet **Score** this turn* », dans la **définition** du Conquer | **non** |
| 471.1.b — le Final Point | « *tries to **Gain a Point** through a Conquer* » | **oui** |

C'est la seule lecture qui ne fasse pas dépendre un déclenchement du **score** de son
contrôleur : « *When I conquer, draw 1* » piocherait autrement selon qu'on est à un point de
la victoire ou non, ce que rien n'écrit. Et le contrôle est **déjà établi** quand `conquer()`
est appelée, donc le fait de la 469.1 est accompli dans les deux branches
(`CombatProcess::conquer()` `#deux-refus-et-un-seul-fait`).

<a id="trois-fois-no-result"></a>
**⚠️ ET « NO RESULT » A TROIS CAUSES ET NON DEUX** (466.3.d) : « *if **units were recalled
during step 3d of the Combat Cleanup**, if both Players have units present …, or if neither
player has units present* ». Un assaut **repoussé** laisse un seul camp debout, donc les deux
causes symétriques le déclareraient vainqueur — `announceCombatResult()` teste le **Recall en
premier** pour ça. Et la 466.3.a se lit sur le `Showdown` (schéma 1.13) et jamais sur les
unités : le camp perdant n'en a plus, c'est la définition de sa défaite.

**`combat_lost` (466.3.b) n'est PAS écrit**, et c'est une décision : aucune capacité du corpus
ne l'écoute — `EventDictionary.json` le dit dans sa propre description. L'écrire produirait un
cri que rien n'entend et un `case` de plus dans deux vocabulaires fermés.

<a id="le-joueur-est-servable-et-non-servi"></a>
**⚠️ ET LE FAIT DU JOUEUR POUR LES DÉSIGNATIONS RESTE NON CRIÉ — mais la question a changé de
nature.** `participantInstanceIds` existe, donc la **forme** qui le servirait est connue : un
événement par siège et par passage de Cleanup, le Battlefield en source, les unités
fraîchement désignées en participants. Trois raisons s'additionnent pour ne pas l'écrire :

- **zéro auditeur, re-mesuré** : toujours aucun `any/any`+`controller` au corpus, et les trois
  `any/here`+`controller` (`Fortified Position`, `Reaver's Row`, `Ravenbloom Conservatory`) **ne
  compilent toujours pas** — `unsupported_node: choose`, `: optional`,
  `unsupported_effect: reveal`, au chiffre près. Le silence que ce cri lèverait n'existe pas ;
- **la forme par lot ROUVRIRAIT la 383.4.e.2.a**, que la tranche 1 avait fermée par la
  dérivation : un renfort qui arrive après l'ouverture (464.2.c.3.a) est un **second** lot pour
  le même siège, donc un `any/any` partirait deux fois là où la règle dit « *for the FIRST
  TIME* ». Le refermer demanderait la mémoire sur `Showdown` que le ⚖️ n°2 a écartée ;
- **le cri par unité reste EXACT** : une unité ne gagne son marqueur qu'une fois par Combat.

**Ce qui le débloquera est donc une CARTE et non plus un champ**, et le test daté de
`RiftboundPlayableCardsTest` `#designations-sans-auditeur` rougira ce jour-là.

<a id="cible-declenchee-remesure"></a>
**ET 19 ET 103 DEPUIS LE 2026-08-27 — task-40, tranche 3, la CIBLE d'une capacité déclenchée
(355.5.b) et le « *here* » de la 359.3.f.1.** C'est le plus gros mouvement de la seconde
colonne depuis l'attache (task-30), et il ne vient d'**aucun** émetteur : ce qui bouge est un
**moment** que le Process of Play ne savait pas offrir.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 94 | **103** |
| refusées | 1 067 | **1 058** |
| déclencheurs neutralisés | 6 | **6** |
| `targeting_effect` | 63 | **47** (les cinq lignes `triggered:*` disparaissent, et `deal_damage:filter:namedConditions` ×7 avec) |
| `unsupported_node` | 239 | **245** (`stat_ref` 1 → **5**, `keyword_value` 0 → **2**) |
| `unsupported_ability` | 324 | **325** (`static` 146 → 147) |
| liste jouable, plateau vide | 49 | **54** |
| liste jouable, une unité au Battlefield | 56 | **61** |

**NEUF cartes entrent, aucune ne sort**, et une seule est un Attack Trigger :

| Carte | Ce qu'elle écoute | Ce qu'elle cible |
|---|---|---|
| **`Crackshot Corsair`** (ogn-130-298) | `gains_attacker_designation` (tranche 1) | `deal_damage` sur une ennemie **`here`** |
| `Navori Fighting Pit` (ogn-283-298) | `held` | `buff` sur une unité **`here`** |
| `Riptide Rex` (ogn-092-298) | `card_played` | `deal_damage` sur une ennemie |
| `Harnessed Dragon` (ogn-234-298) | `card_played` | `kill` sur une ennemie |
| `Whiteflame Protector` (ogn-082-298), `Gem Jammer` (sfd-007-221), `Field Musicians` (ven-026-166) | `card_played` | un `modifier` sur une cible |
| `Inviolus Vox` (unl-027-219) | `conquered` (tranche 2) | un `modifier` sur une amie |
| `Ruined Rex` (unl-067-219) | `permanent_killed` | `deal_damage` sur une ennemie |

**⚠️ ÉCART AU CADRAGE, mesuré : UN SEUL Attack Trigger entre là où trois étaient annoncés.**
Le dossier nommait `Crackshot Corsair`, `Twilight Reveler` et `Inviolus Vox` ; le premier
entre, le deuxième reste refusé (son `excludes` — « *another friendly unit* » — n'est pas une
forme servie), et le troisième entre **par un autre événement** que celui qu'on lui prêtait :
il écoute `conquered`, l'émetteur de la tranche 2.

**Et SEPT des neuf n'ont rien à voir avec « *here* »** : elles entrent parce que la 355.5.b a
un producteur, point. Deux seulement portent `is_at_my_battlefield`.

<a id="ici-lit-une-location"></a>
**« *here* » LIT UNE LOCATION, et la règle gagne contre le nom de l'artefact.**
`TargetRequirement` gagne un quatrième champ, `atSourceLocation` — le seul qui ne se lise pas
sur la **candidate** : il compare sa Location à celle de la **source** de la capacité, donc il
demande un second objet que `RiftboundTargetView::legalFor()` ne recevait pas. C'est l'unique
signature déplacée par la tranche.

**Mesuré : 92 nœuds `target` du corpus le portent, sur 90 cartes** — le prédicat de cible le
plus fréquent de loin, les dix-sept autres totalisant 44 occurrences. Toute autre
`namedConditions` est refusée **par son nom** (`…:filter:namedConditions:{prédicat}`), donc
`Arena Bar` passe de `buff:filter:namedConditions` à `…:is_exhausted` : la ligne dit enfin quel
travail la rouvrirait.

La grammaire l'appelle `is_at_my_battlefield` et la **141.1.a.1** dit Location — « *a
Battlefield **or their Base*** ». Pris à la lettre, le nom rendrait `false` sur deux unités qui
se font face à une Base, donc appliquerait **moins** que la carte : c'est l'arbitrage que la
task-35 a tranché pour le « *there* » d'`En Garde`, repris tel quel.

**Aucune garde de compilation n'a été nécessaire**, et c'est mesuré plutôt que supposé : les
**106** `is_at_my_battlefield` du corpus vivent **tous** dans une capacité (`triggered` 73,
`static` 29, `activated` 2, plus 3 en section 136), et `compile()` n'accumule les pas d'aucune
des trois. Une carte de main n'a donc pas de source à comparer, ce qu'un test daté sur le
corpus entier garde.

<a id="duree-cpu-40-1"></a>
#### Ce que les deux émetteurs de désignation y ont changé — remesuré le 2026-08-26 (task-40, tranche 1)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
les deux cris partent bel et bien — 60 Combats sur 30 parties depuis la task-24 — et **personne ne
les entend**, aucune des 65 écoutantes du corpus ne compilant (`#designations-sans-auditeur`).

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-38 / task-33 / task-35 / task-36 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-40 tranche 1 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**La SECONDE paire est CHOISIE POUR LA CARTE QUI ENTRE**, et c'est la septième fois que ce dossier
le fait — sauf que la carte n'est pas celle que la tranche visait. `Jinx Champion Deck Origin` est
le **seul** deck du corpus (sur 36) à porter `Scrapheap` (ogn-182-298), trois exemplaires, et
l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose. Le « avant » est pris
sur le même commit, `src/` remisé.

| `Jinx Champion Deck Origin` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | **draw** | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 42 / **21,6** / σ6,6 | 9 / 21 | 221 | 787 | 8 777 | **91** | 134 |
| après | 17 / 33 / **20,6** / σ3,5 | **9 / 21** | **263** | **874** | 8 755 | **132** | **176** |

**QUARANTE ET UNE PIOCHES DE PLUS, et aucun changement de gagnant** : `Scrapheap` écoute « *when
this is played, discarded, or killed* » et ses trois événements ont un émetteur, donc elle pioche
pour de bon — c'est la première fois qu'une carte du corpus entre par un `trigger.logic` accepté.
**Sept graines sur trente** changent de longueur, vingt-trois sont identiques, et le 9-21 tient des
deux côtés (un déséquilibre antérieur à la tranche, ce qui rend justement la comparaison lisible).

**Et l'écart-type S'EFFONDRE — σ 6,6 → 3,5 — alors que la moyenne bouge à peine** (21,6 → 20,6),
ce qui est la lecture la plus intéressante des deux : les trois parties longues d'avant (42, 41, 38
demi-tours) tombent à 20, 26 et 33. Une pioche de plus par carte jouée fait sortir les decks plus
vite, donc les parties qui s'éternisaient cessent de le faire — un effet que la moyenne seule aurait
caché.

**Ce que ça ne dit PAS**, et c'est la phrase des quatorze remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est une **écoutante de plus**, jamais une stratégie
— et rien ici ne peut voir ce que la tranche ouvre vraiment, puisque les deux cris qu'elle écrit
n'ont **aucun auditeur** au corpus.

<a id="duree-cpu-40-2"></a>
#### Ce que `conquered` et `combat_won` y ont changé — remesuré le 2026-08-26 (task-40, tranches 2 et 2b)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
30 Conquers sur 30 parties, donc le cri de la 469.1 **part** trente fois — et ni `Lux Proving
Grounds` ni `Garen Proving Grounds` ne porte l'une des quatre cartes qui l'écoutent.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-40 tranche 1 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| tranches 2 **et** 2b | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**Le relevé est pris APRÈS la 2b**, donc il dit aussi ce qu'aucune autre remesure de ce dossier n'a
eu à dire : **l'attente `order_triggers` est ouverte pour un humain sans qu'une machine change
d'avis**. `offer_order` prend le premier ordre offert, c'est-à-dire exactement ce que le moteur
faisait seul, et l'identité graine par graine le **mesure** au lieu de le promettre — ce qu'un
producteur doit faire quand la règle qu'il applique était jusque-là tranchée arbitrairement.

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est la huitième fois que ce dossier le fait :
`Zed Champion Deck` est l'un des decks du corpus à porter **`Zaun Warrens`** (ogn-298-298) dans sa
section Battlefields, donc la carte est sur le plateau dès le montage. L'adversaire reste `Garen
Proving Grounds`, et le « avant » est pris sur le même commit, `src/` remisé.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | **choix 422.1.a** | **draw** |
|---|---|---|---|---|---|---|---|
| avant | 17 / 39 / **22,3** / σ6,8 | 0 / 30 | 128 | 483 | 7 661 | **40** | **40** |
| après | 17 / 39 / **22,2** / σ6,7 | **0 / 30** | **136** | **514** | **7 805** | **62** | **62** |

**VINGT-DEUX pioches de plus, et vingt-deux questions de la 422.1.a avec elles** : `Zaun Warrens`
lit « *When you conquer **here**, discard 1, then draw 1* », donc chaque Conquer sur ce lieu paie
un **coût de base** (383.3.b, task-39) puis pioche. **Deux graines sur trente** changent de longueur
(la 14 : 34 → 32, la 21 : 21 → 19), les vingt-huit autres sont identiques, et le 0-30 tient des deux
côtés — un déséquilibre antérieur à la tranche, ce qui rend justement la comparaison lisible.

**L'écart porte DEUX causes indissociables, et c'est nommé plutôt que masqué** : le cri de la 469.1
(tranche 2) et le drainage du pas de Combat (`#un-combat-ne-drainait-rien`). Un Conquer est émis
depuis `CombatProcess`, donc il traverse `combatStep()` — sans le correctif, le cri serait parti et
personne ne l'aurait entendu. Les séparer demanderait un commit qui livre l'un sans l'autre, ce que
la règle « *un verdict et ce qui le paie ne se retirent pas séparément* » interdit.

**AUCUNE paire ne peut mesurer `combat_won`**, et c'est un fait du corpus : ses deux entrantes sont
`Glorious Executioner` (une **Legend**) et `Nidalee, Cat Form`, et **aucun des 36 decks ne porte
l'une ni l'autre** — grep sur `Resources/Decks/*.txt`, zéro résultat. C'est le cas de `Fae Dragon`
avec `buff_spent` (`#duree-cpu-26`), reproduit à l'identique : il n'y a pas de paire à choisir, et
le dire **est** la mesure.

**Ce que ça ne dit PAS**, et c'est la phrase des quinze remesures précédentes : rien ici ne juge
`first_play_then_first_move` ni `first_card_in_hand`. Ce qui est mesuré est **une écoutante de plus
sur un fait qui se produisait déjà**, jamais une stratégie.

<a id="duree-cpu-40-3"></a>
#### Ce que la CIBLE d'une capacité déclenchée y a changé — remesuré le 2026-08-27 (task-40, tranche 3)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la première fois de cette task.** `Garen Proving Grounds`
porte **trois `Crackshot Corsair`**, la carte que la tranche ouvre : ses Attack Triggers partent
enfin, et ils *font* quelque chose.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas | Burn Out |
|---|---|---|---|---|---|---|---|---|
| task-40 tranches 1 / 2 / 2b | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 | 0 |
| tranche 3 | 17 / 50 / **31,4** / σ8,7 | **18 / 12** | **464** | **2 165** | **27** | **289** | **13 856** | 0 |

`draw` 138 → **139**, `deal_damage` 84 → **96**, `kill` 54 → 54.
`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,30,39,17,23,34,44,32,36,41,24,22`
→ `22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,28,35,17,23,34,25,32,36,38,24,22`

**Douze `deal_damage` de plus, et deux victoires qui changent de camp** : le siège qui subissait
depuis la task-28 blesse désormais l'unité qu'il attaque, à chaque Combat où un Corsair est
désigné. **Toutes les parties se terminent** (30/30), ce qui est la moitié de la mesure que la
section suivante explique.

<a id="dix-parties-gelaient"></a>
**⚠️ ET LE PREMIER RELEVÉ DISAIT `Terminées 20/30`.** Dix parties **gelaient**, sans qu'une seule
ligne ne plante : la 340.2 retire Priority à tout le monde quand la Chain se vide, le Showdown reste
ouvert, et personne ne peut plus faire avancer le plateau. La cause n'était pas la tranche mais une
règle **jamais écrite** que la tranche a rendue atteignable — la **346**, dont `.agent/moteur.md`
nommait la condition de levée depuis la task-06 (« *un item de Chain qui résolve pendant un
Showdown* »). La table ci-dessus est prise **après** son écriture ; le détail est sous 340.2.a.

**La 346 SEULE, isolée sur `main`, ne déplace RIEN** — 17/50/32,1/σ9,5, 20-10, 13 630 pas, suite
identique graine par graine. L'attribution est donc propre : tout l'écart du tableau vient des
Corsairs, et le correctif n'était atteignable qu'avec eux.

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est la neuvième fois que ce dossier le fait —
mais l'opposant change, pour une raison neuve : `Garen Proving Grounds` porte lui-même une entrante,
donc le garder aurait mélangé deux causes dans un seul nombre. `Leblanc Tempo Primer` porte trois
`Ruined Rex` (« *[Deathknell] — Deal 4 to an enemy unit* »), et l'opposant est `Lux Proving Grounds`,
qui n'en porte aucune. Le « avant » est pris sur le même commit, `src/` remisé.

| `Leblanc Tempo Primer` / `Lux Proving Grounds` | demi-tours | **victoires** | cartes | taps | cibles | résolutions | `deal_damage` | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant | 17 / 64 / **30,3** / σ12,2 | **0 / 30** | 325 | 1 455 | 18 | 297 | 79 | 1 |
| après | 17 / 66 / **31,6** / σ12,8 | **4 / 26** | **394** | **1 896** | **31** | **340** | **106** | 2 |

**C'est le plus gros déplacement d'issue depuis Ambush** (`#duree-cpu-28-2b`) : un deck qui perdait
ses trente parties en gagne **quatre**. Et la cause est lisible dans une seule colonne — 18 choix de
cible deviennent 31 : le `Ruined Rex` est un Deathknell qui **retire**, c'est-à-dire exactement le
genre de carte dont `#duree-cpu-16` a mesuré qu'il décide des parties.

**Ce que ça ne dit PAS**, et c'est la phrase des seize remesures précédentes : rien ici ne juge
`first_legal_target`, qui prend la tête d'une liste et **vise volontiers une unité amie**. Les 31
choix disent qu'il s'en produit, jamais qu'ils soient bons — et ce qui est mesuré reste le **nombre
de cartes jouables**, pas une stratégie.

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### La cible d'une capacité déclenchée, l'ordre des déclenchements, les désignations — déménagé de `.agent/moteur.md`

      <a id="target-a-deux-sources"></a>
      **ET ELLE A UNE SECONDE SOURCE DEPUIS LE 2026-08-27, sans qu'un seul champ change**
      (task-40, tranche 3) : la cible d'une capacité **déclenchée** (355.5.b). Quand la 383.3 pose
      un item dont l'effet cible, l'item reste **Pending** et son contrôleur désigne — la forme
      servie est la **même** (`{stepIndex, source, candidates}`), l'identifiant composé est le même
      (`target:{rang}:{instance}`), la règle citée est la même (355.8) et la politique CPU est la
      même (`first_legal_target`). C'est le mouvement que la task-39 a fait pour `choice` (422.1.a),
      à l'identique et sur l'autre attente ; **le navigateur n'a rien à distinguer**, et c'est ce
      qui a permis à cette tranche de ne pas écrire une ligne de JS.

      Ce qui diffère est invisible du client et le reste : l'item est **Pending** au lieu de
      `finalized`, sa source ne bouge pas (377.3.a.1), et personne ne l'a joué — donc
      `awaitsController` reste `false` et il n'y a rien à reprendre par la 358.5. Ce qui fait
      attendre le siège est la **suspension**, dont le plateau porte le moment
      (`SuspensionStage::Target`, schéma **1.25**).

      **AUCUNE CIBLE LÉGALE RETIRE LA CAPACITÉ, et ce n'est pas le même refus qu'une carte.** Pour
      une carte, la 355.8 la rend injouable et `RiftboundPlayableCards` ne l'offre pas ; une
      capacité, personne ne l'a offerte — elle est **partie**. Les trois règles qui décident :

      ```
      355.8.    Valid choices must be made for all targets in order to put a spell or ability on the chain.
      383.3.a.2 … the Triggered Ability is removed from the chain and is considered to have not triggered.
      358.5.    … the actions taken in this process are undone.
      ```

      Elle quitte donc la Chain sans avoir résolu (`PlayCard::withdrawPendingAbility()` `#retiree`),
      et **ce n'est PAS la 359.3.e.6** (« *instructions with illegal targets are ignored* »), que le
      cadrage citait : appliquée ici, elle aurait laissé l'item résoudre en exécutant ses **autres**
      instructions — le silence exact que `#tout-ou-rien` refuse.

      **UNE SEULE CIBLE LÉGALE NE POSE AUCUNE QUESTION** (355.10.d.2), comme pour un sort, et c'est
      ce qui rend un test à un seul ennemi trompeur : « aucune question » y est aussi satisfaite par
      « rien ne s'est produit ». `GameSessionTriggeredTargetTest` affirme donc les deux ensemble —
      pas d'attente, et la capacité **a bien atteint la Chain**.

      **Ce qu'il a fallu n'est pas un TRI mais un INSTANT.** `RiftboundTriggerDetector::detect()`
      détectait et plaçait dans le même geste, donc il n'existait aucun moment où une capacité soit
      **partie** sans être **sur la Chain** — et c'est exactement ce moment que la 383.3.d décrit
      (« *the player that controls the Abilities selects the order to **place them on the
      Chain*** »). Les deux gestes sont séparés : `collect()` rend ce qui est parti dans l'ordre de
      la 383.3.d.1, `place()` pose ce qui n'a rien à choisir et **s'arrête** devant un lot de
      plusieurs, `resume()` réordonne et place en entier.

      **L'ordre d'avant n'a pas disparu, il est devenu un DÉFAUT nommé** : celui que `collect()`
      produit, celui que l'offre présente en premier, et celui que la politique CPU reprend.

      Les deux moitiés dans le même commit : le chemin humain (`order:{rangs}`, la grammaire de
      `declared:0,2` de la 117.1 — une **permutation** et non une désignation) et la politique CPU
      **`offer_order`**, dont le nom est un aveu et non une stratégie (`OfferOrderPolicy` `#aveu`).

      **C'est l'aveu le plus vérifiable des huit**, et c'est ce qui le distingue : il prend le
      premier ordre offert, c'est-à-dire **exactement** ce que le moteur faisait seul — donc la
      remesure CPU vs CPU **mesure** qu'il ne déplace rien, au lieu de le promettre
      (`#duree-cpu-40-2`).

      **UN LOT D'UNE SEULE CAPACITÉ NE POSE AUCUNE QUESTION** (`PendingTriggers`
      `#pas-de-question-a-un`) : la 383.3.d fait choisir un **ordre**, et un ordre d'un élément n'en
      est pas un — même arbitrage que la 444 quand le pool couvre et que la 355.10.d.2 sur une cible
      unique. Deux sièges sont servis l'un après l'autre, dans l'ordre de la 383.3.d.1.

      **Le plateau porte la file — schéma 1.24**, et rien ne la redérive : ces capacités ne sont pas
      sur la Chain (325, c'est ce qu'on ordonne), et le **fait** qui les a fait partir vit dans une
      file que `detect()` vient de vider et que rien ne sérialise. Une partie reprise sans ce champ
      perdrait les déclenchements **en silence**.

      **La forme servie**, et le contrat complet est dans `.agent/routing.md` :
      `awaiting.detail` = `{triggers: [{rank, event, abilityIndex, section, source}]}`, `source`
      dans la forme de la 7a, **aucune clef `id`** — le navigateur compose. Servi aux **deux**
      sièges : ce qui a déclenché est public (328), à l'inverse du `detail` de la 422.1.a.

      **Des RANGS et non des `instanceId`**, et c'est une règle plutôt qu'une commodité : la 808.2.a
      décrit **deux Deathknell d'un même permanent**, donc un identifiant d'instance ne
      distinguerait pas les deux entrées à ordonner.

      **Le chemin HUMAIN côté navigateur n'est PAS écrit**, et c'est nommé : aucune ligne de JS dans
      cette tranche. Ce que le front devra composer est `order:{rangs}` depuis les `rank` servis, sur
      le modèle exact de la modale de Mulligan.
      <a id="cible-capacite-datee"></a>
      **⚠️ CE RESSERREMENT A ÉTÉ LEVÉ LE 2026-08-27 — task-40, tranche 3.** La 355.5.b a son
      producteur, donc une capacité déclenchée qui **cible** ne refuse plus sa carte :
      `assertNoTarget()` a disparu de ses **trois** sites (`compileAbility()`, `listeners()`,
      `fromAbilities()`), et le refus reste quand même — parce qu'il était **déjà posé plus tôt**.
      `requirement()` refuse `each`, `up_to`, une `reference` et chaque `filter` qu'il ne sait pas
      lire, sous un détail plus précis que ne l'était `triggered:{effet}`.

      **Mesuré** : les cinq lignes `targeting_effect: triggered:*` (8 capacités) tombent à **zéro**,
      `targeting_effect` 63 → **47**, et **aucune** carte ne devient jouable sans l'être. L'anchor
      `#cible-capacite` reste en commentaire du site où le moment est désormais servi : il racontait
      pourquoi une capacité qui cible refusait sa carte entière, et c'est ce raisonnement qui
      décidera de la prochaine forme qu'on ouvrira. Détail : `#cible-declenchee-remesure`.
      **Et `Watchful Sentry` est la première à être les deux à la fois, dans deux sens du mot
      « jouer »** : elle se joue depuis la main (353) et sa capacité part quand elle **meurt**
      (808) — donc, à la différence des huit autres unités, ce qu'elle exécute n'arrive jamais
      pendant le pas qui la joue.
**⚠️ L'EXEMPLE DE LA TROISIÈME LIGNE A CESSÉ D'EN ÊTRE UN LE 2026-08-26** (task-40, tranche 1) : les
**désignations 464.2.c** ont leur émetteur, donc elles ne sont plus un cas 3 mais un `GameEvent`
comme un autre. Le chiffre reste daté du 2026-08-16 et l'exemple est gardé parce qu'il était le plus
lisible des trois — « *on défend parce que l'adversaire attaque* » (464.2.c.1) reste la meilleure
phrase pour dire ce qu'un cas 3 constate, et elle n'a jamais été un motif de **silence** : ce qui
refusait la carte était l'absence de cri, pas la règle. Le compte à jour se lit sous
`#designations-remesure` — `unemitted_event` **102 → 80**.

- [x] **383.3.d — l'ordre à l'intérieur d'un même siège — ÉCRIT (task-40, tranche 2b,
      2026-08-26).** L'entrée disait « *ce moteur ordonne en attendant par la lecture des zones puis
      par le rang de la capacité, ce qui est déterministe et arbitraire* » : cet ordre existe
      toujours, il a simplement cessé d'être **imposé** — il est devenu le **défaut offert**, que
      `offer_order` reprend et qu'un humain peut refuser.

      **Ce qu'il a fallu n'était pas un tri**, et l'entrée le laissait croire : c'était un
      **instant** — un moment où une capacité est partie sans être sur la Chain. `detect()` faisait
      les deux en un geste ; `collect()` / `place()` / `resume()` les séparent, et
      `Boardgame::$pendingTriggers` (schéma **1.24**) porte l'entre-deux, que rien ne redérive.

      **⚠️ ET LA CONDITION D'OBSERVABILITÉ ÉTAIT PÉRIMÉE**, ce qui vaut d'être noté : l'entrée
      écrivait « *les **cinq** écoutantes du corpus n'en offrent aucune paire* ». Le corpus en a
      gagné depuis, et **`Glorious Executioner` en offre une** dès la tranche 2 — deux tirages de la
      même carte (sfd-185-221, sfd-242-221), même sujet `any/any`, qui partent sur le **même** fait
      et n'ont donc **aucune localité ni aucun `instanceId`** pour les départager. Le test d'API de
      la 2b joue exactement cette paire. Une affirmation de vacuité se **re-mesure**, ce que
      `EventProducer` `#vacuite` demande déjà pour les événements.

      Le contrat complet — forme de l'attente, identifiant, politique — est sous `order_triggers`
      dans le contrat d'état ci-dessus.

### Une capacité vise, et le dernier geste humain du contrat d'état — déménagé de `.agent/plateau.md`

<a id="une-capacite-vise"></a>
**La task-40 (tranche 3, 2026-08-27) rend le geste que le module de la 7a savait déjà faire —
désigner la cible d'une CAPACITÉ.** `session-attack-target.spec.js`, trois parcours, et le plateau
pré-monté `attaque-cible` (462 pas, le plus gros des huit). **Zéro ligne de JS, zéro ligne de CSS.**

C'est la seconde fois de ce dossier qu'une tranche moteur ouvre un geste sans écrire une ligne de
front, après le coût de base de la task-39 — et pour la même raison : la question est la **même**
(355.8), servie dans la **même** forme, répondue par le **même** identifiant composé. `target.js` y
répond tel quel, et ce parcours existe pour le **constater** plutôt que pour le promettre : un test
de moteur ne dit rien de ce qu'un écran a eu à réécrire.

Trois choses valent d'être retenues, et deux n'ont pas été trouvées par lecture :

- **c'est la première attente `target` de ce dossier posée PENDANT un Combat.** Celle de la 7a naît
  d'une carte jouée en Main Phase ; celle-ci naît d'une désignation d'Attacker (464.2.c.3), donc
  `data-state` vaut `showdown closed` et non `neutral closed`. Rien à l'écran ne le dit autrement
  que par cet attribut — ce qui est correct, et ce qui montre que le plateau n'a **pas** de branche
  pour la sorte de l'item qui demande ;
- **le scénario n'a pas été écrit à la main, il a été DÉRIVÉ d'une mesure.** L'état demandé — un
  `Crackshot Corsair` mené à un Battlefield où l'adversaire tient **deux** unités — coûte vingt
  tours, et aucune suite de gestes ne s'invente à cette longueur. Une partie CPU vs CPU a été jouée
  sur 30 graines, `session_decisions` interrogée pour trouver le seul choix de cible d'une capacité
  du siège 0, et les **47** décisions de ce siège recopiées comme gestes humains. C'est ce qui rend
  un plateau de vingt tours écrivable sans fabriquer un état que personne ne joue
  (`StagedScenario` `#rien-nest-fabrique`) ;
- **DEUX plateaux pré-montés ont bougé de six pas** (`cible-attendue` 117 → 123,
  `move-et-showdown` 111 → 117), et **tous leurs checkpoints tiennent** : les deux sont la graine
  26001 sur `Lux` / `Garen`, et `Garen` porte trois Corsairs. Ce qu'un checkpoint affirme est un
  **état**, pas un compte de pas — c'est la première fois que la distinction se paie.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les quatre états d'une unité
(`#unite-blessee`) sont inchangés — un `deal_damage` de capacité pose un `damage` que rien ne
dessine, exactement comme celui d'un sort depuis la task-16.
<a id="ordonner-des-declenchements"></a>
**La MINI-TRANCHE DE PLATEAU de la task-40 (2026-08-27) rend le DERNIER geste humain que le contrat
d'état attendait — ordonner des déclenchements simultanés (382, et la 383.3.d qui en est la
sous-règle).** `public/js/session/order-triggers.js`, un hôte de plus au gabarit, **zéro ligne de
CSS**, **zéro ligne de `src/`**.

C'est la neuvième et dernière valeur d'`AwaitingKind` à recevoir sa porte côté navigateur : la
tranche 2b lui avait donné son producteur en écrivant, en toutes lettres, ce que le front devrait
composer (« *`order:{rangs}` depuis les `rank` servis, sur le modèle exact de la modale de
Mulligan* »). C'est ce qui a été écrit, et rien d'autre.

Cinq choses valent d'être retenues, et deux ne se devinaient pas :

- **⚠️ LA LISTE EST EN ORDRE DE RÉSOLUTION, L'IDENTIFIANT EN ORDRE DE PLACEMENT**, et c'est le seul
  endroit de ce dossier où le front **convertit** ce qu'il envoie. Deux règles tirent en sens
  contraire : la 383.3.d fait choisir « *the order to **place them on the Chain*** » — ce que
  `order:{rangs}` porte — et la 340.1 résout du plus **récent**, donc le premier posé résout en
  dernier. Le thème avait tranché avant nous (le commentaire de `.rb-order__n`, section 30.7 : « *le
  numéro est l'ordre de RÉSOLUTION, pas un rang de liste : il se relit dans la chaîne* »), et la
  surimpression de la Chain affiche déjà la pile **à l'envers** en écrivant « résout du haut »
  (§12.13). Afficher l'ordre de POSE aurait été littéral et aurait produit deux écrans qui se
  contredisent à une seconde d'intervalle. L'inversion est donc **nommée, isolée dans une fonction
  pure, éprouvée dans les deux sens** (`orderActionId()`, et un test qui vérifie que la relire rend
  l'ordre de départ), et le panneau l'écrit **en toutes lettres** — ce que §12.13 exige d'une flèche
  pour exactement ce motif ;
- **LES BOUTONS, ET PAS DE POIGNÉE DE GLISSEMENT.** Le thème porte `.rb-order__grip`
  (`cursor: grab`) à côté de `.rb-order__btn`, et son propre commentaire dit lequel est le chemin
  principal : « *RFT-UX-006 : toute action au glisser doit avoir une alternative. Ici les BOUTONS
  sont le chemin principal et le glisser l'option — l'inverse rendrait l'ordre des déclenchements
  inaccessible au clavier* ». La poignée n'est donc **pas rendue** : un `cursor: grab` dessiné sans
  gestionnaire promet un glissement que personne n'écoute, ce que `target.js claim()` refuse mot pour
  mot pour `role="button"` (« la promesse et le gestionnaire arrivent ensemble ou pas du tout ») ;
- **AUCUNE TOUCHE NOUVELLE, donc aucune ligne de `#help-modal`** — et c'est `#touches` appliqué sans
  rien y ajouter : `.rb-order__btn` sont des `<button>`, donc `Entrée` et `Espace` les activent
  déjà, et écrire un `keydown` par-dessus ferait partir le geste **deux fois**, la stance de la
  modale de Mulligan. **Pas d'`Échap` non plus** : la 383.3.d ne rend pas l'ordre facultatif, donc
  il n'y a rien à renoncer — une porte de sortie ferait croire qu'on peut ne pas répondre, alors que
  le tour est gelé tant que le lot n'a pas gagné la Chain ;
- **le rang est SERVI et jamais compté par l'écran**, ce que `#detail-d-ordre` demandait mot pour
  mot. C'est ce qui rend une liste réordonnable sûre : la position d'un item dans le DOM est une
  position d'**affichage**, `rank` est une position de **règle**, et les confondre enverrait un
  ordre que personne n'a donné dès le premier glissement. Le cas n'est pas théorique — deux entrées
  peuvent porter la **même carte**, et même la même instance (808.2.a, deux Deathknell d'un même
  permanent), donc rien d'autre qu'un rang servi ne les distingue ;
- **le focus SUIT l'entrée déplacée.** Sans ça, la troisième pression tomberait sur une autre
  capacité que celle qu'on déplace — le défaut que la modale de Mulligan avait payé une fois en
  redessinant son panneau entier à chaque clic. La liste seule est redessinée, et le bouton
  homologue de la nouvelle position reprend le focus (l'autre bouton de la même entrée quand celui-ci
  s'éteint à une extrémité).


**⚠️ ET PERSONNE NE L'A ENCORE VU DANS UN NAVIGATEUR — mesuré, 210 parties.** Aucun plateau
pré-monté n'est livré avec ce geste, et ce n'est pas faute d'avoir cherché : `app:e2e:stage` ne
**fabrique** aucun état (`StagedScenario` `#rien-nest-fabrique`), donc un plateau ne peut naître que
d'une suite de gestes qu'une partie réelle produit. Six appariements ont été joués sur la paire de
référence et sur les cinq decks du corpus les mieux dotés en écoutantes — dont le miroir
`Garen` / `Garen`, six `Crackshot Corsair` sur la table — et `session_decisions` ne porte **aucune**
ligne `kind = 'order_triggers'`. Un siège CPU en aurait laissé une, ce qu'un test d'API affirme :
le zéro est une absence d'**occurrence** et non de trace.

Les 43 écoutantes exécutables ont été énumérées pour comprendre : la grande majorité écoute « *when
you play me* », un fait qui ne concerne **qu'une carte à la fois**. Les trois familles qui pourraient
batcher sont hors de portée de la politique par défaut, et la troisième est la plus instructive —
`Zaun Warrens` plus un Equipment qui écoute `conquered` forme un lot de deux **structurellement
présent** dans deux decks, inatteignable parce qu'un `[Equip]` est une capacité **activée** et qu'un
siège CPU n'active jamais (`FirstPlayThenFirstMovePolicy` `#never-activates`). Ce qui débloquerait ce
parcours n'est donc pas une carte mais un `CardScorer`. Le détail est dans le dossier de la task.

**C'est le mur de `marchand-bouge` (task-39) et d'`equipement-offert` (task-32), pour la troisième
fois** : le geste est écrit, éprouvé en unitaire, son attente l'est de bout en bout sur le chemin
HTTP — et le navigateur ne l'a pas encore vu. Les deux précédents ont été débloqués par une tranche
ultérieure.

**Ce que la tranche RENVOIE au design sans le rendre** : rien de neuf. Les quatre états d'une unité
(`#unite-blessee`) sont inchangés, et `[data-playable]` n'a toujours pas de producteur.

### La seconde source de `target` et l'attente `order_triggers` — déménagé de `.agent/routing.md`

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

### `order_triggers`, et la structure du tour au moment de la 346 — déménagé de `.agent/moteur.md`

- [x] `order_triggers` (**382**, et la 383.3.d qui en est la sous-règle) — **producteur écrit par
      la tranche 2b de la task-40** (2026-08-26), et c'était **la dernière des neuf valeurs de ce
      vocabulaire à n'en avoir aucun**. Les neuf attentes ont désormais un producteur *et* un
      répondeur, ce que `SeatDecisionContractTest` `#plus-aucune-orpheline` affirme au lieu de le
      laisser deviner.
**Ce qu'il fait vraiment, et ce qu'il traverse sans rien faire.** Deux tâches sont nommées et
vides, parce qu'il n'y a pas de moteur d'effets pour les accueillir ; elles restent des `case` et
consomment un snapshot chacune, parce qu'un tour qui sauterait d'Awaken à Scoring aurait l'air
complet et que personne ne saurait plus où les déclenchements doivent aller.

> Remesure : [.agent/mesures.md#duree-cpu](../.agent/mesures.md#duree-cpu) — et les trente-deux
> relevés CPU contre CPU qui la suivent, jusqu'à `#duree-cpu-44` (déménagés le 2026-09-02).

<a id="la-402-3-avait-un-trou"></a>
### La 402.3 n'avait aucun producteur, et c'est un PLANTAGE qui l'a dit (task-44, tranche 1)

```
402.3.     If legal options are not available for an Activated Ability, it is not legal to
           activate it.
818.1.b.1. [Equip] attaches the gear to a UNIT you control.

### Le CONTENANT des panneaux de décision, tel que la mini-tranche l'a remonté — déménagé de `.agent/plateau.md`

**À REMONTER AU DESIGN — un CONTENANT pour les panneaux de décision EN COURS DE PARTIE.** La section
30.7 donne la **liste** (`.rb-order`, `__n`, `__btns`, `__btn`, `__grip`), employée telle quelle et
sans une propriété de surcharge ; ce qu'elle ne donne pas est la boîte qui la porte. La section 30.6
est dans le même cas — les composants de la modale de paiement (`.rb-pay__*`) existent, son
contenant non — donc ce n'est pas un oubli isolé mais **une case vide du thème**, et §12.12 promet
pourtant « *un composant chacun* » pour les neuf attentes.

Le seul overlay du thème est celui de la **mise en place** (`.rb-setup` / `.rb-setup__panel`,
section 28), et ce module l'emprunte : la règle que sa propre documentation énonce — « *UNE MODALE
PAR DÉCISION, jamais par étape* » — vaut mot pour mot ici, la 383.3.d **est** une décision et elle
gèle le tour tant qu'elle n'a pas de réponse. Les deux règles empruntées sont génériques (un fond
fixe, une boîte bordée) et aucune ne porte de mise en place, d'où **zéro ligne de `app.css`** ; mais
le nom ment, et c'est le nom qu'une spécification doit corriger. Trois questions à trancher avec :
le contenant se partage-t-il avec la modale de paiement, porte-t-il un rail d'étapes (`.rb-steps`
est propre à la 117), et que devient `.rb-order__grip` si le glisser n'est jamais écrit.
