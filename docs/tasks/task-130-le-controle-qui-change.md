# Task 130 — le CONTRÔLE qui change (189, 190, 455) : « *Take control of it and recall it* », « *Lose control of that unit at end of turn* » — quatre cartes, deux verbes

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 11 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, plan 20 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Les deux ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-15, « ok cadre le plan 20, on suit les recommandations en A »).** Zéro JS/CSS, **aucun
schéma** : le contrôleur d'un objet est un champ DÉJÀ stocké (`CardInstance::$controllerIndex`,
189), le Recall est une Game Action écrite (task-120, 454-458), et la fenêtre « *end of turn* »
est une capacité retardée que le plateau porte (schéma 1.38, 390).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `76300779`, 2026-09-15)

`unsupported_effect:gain_control` — **4 cartes à obstacle unique**, 7 nœuds au corpus ; `effect:lose_control`
1 nœud, 0 au premier refus (il vient derrière le premier).

| Carte | Le texte | Le nœud | Ce que la règle dit |
|---|---|---|---|
| `Possession` (ogn-203-298) | *[Action] Choose an enemy unit at a battlefield. Take control of it and recall it. (Send it to your base. This isn't a move.)* | `gain_control` sur `target_binding` (une cible désignée à la pose), puis `recall` | 189 — le contrôleur change ; 455 — le Recall va à la Base **de son contrôleur**, donc à la Base du NOUVEAU contrôleur ; 456 — ce n'est pas un Move |
| `Hostile Takeover` (sfd-202-221) | *[Hidden] Take control of an enemy unit at a battlefield. Ready it. (Start a combat if other enemies are there. Otherwise, conquer.) / Lose control of that unit and recall it at end of turn.* | `gain_control {a, unit, enemy, zone battlefield}`, `ready`, puis un `delayed_ability` dont l'effet est `lose_control` sur la liaison + `recall` | `[Hidden]` est IGNORÉ (ADR 0006) ; l'unité prise reste au Battlefield, donc Contested (190.3.a, « *otherwise becomes present there* ») et le Cleanup fait le reste ; « *at end of turn* » = 317.1.a |
| `Glowstone` (ven-133-166) | *[Empower] … / Disempower this, [Exhaust]: Choose a player. They gain control of this and recall it. (Send it to their base.) / At the end of your turn, …* | `gain_control` sur `self`, **`source {target_binding}` = le JOUEUR choisi** (97), puis `recall` | 355.9.a — un joueur est une cible ; 411.1 — « *they* » ; le gear (non attaché) change de contrôleur et va à la Base du nouveau |
| `Mystic Reversal` (ogn-080-298) | *[Reaction] Gain control of a spell. You may make new choices for it.* | `gain_control {a, spell}` — un **Chain Item** (355.9.a.2) | **refusée par son nom** : changer le contrôleur d'un item finalisé ET refaire ses choix (355.15 figés) est un chantier de Chain, pas de Board |

## Ce qui existe, `fichier:ligne`

- `Game/CardInstance.php:259-334` — `$ownerIndex`, `$controllerIndex`, `setController()` (sans
  appelant sur une carte aujourd'hui : les sept appelants sont des sièges de session et des
  Battlefields) ; 127.1 — le propriétaire ne change jamais ;
- `Game/Action/Recall.php` (454-458, task-120) — vers la Base **du contrôleur**, pas un Move, aucun
  `move_completed` ; `Game/Action/ZoneTransfer.php` ; `Game/Action/Ready.php` ;
- `Boardgame::$delayedAbilities` (schéma 1.38, `DelayedWindow::ThisTurn` = 317.2.c, 390.4) et le
  DÉCLENCHEUR retardé (schéma 1.39, task-90 — `Deadly Flourish`, « *at end of turn* » =
  `ending_step_started`, 317.1.a) ; `EffectAddress` (la recette rejouée, aucun effet stocké) ;
- `LayersResolver::boardObjectsOf()` `#chaque-ami` (740.1.a — « friendly » se relit au contrôleur
  COURANT) ; `PermissionRestrictions` (les deux Boards) ; `Battlefield::$units` / le Cleanup 323.6
  (190.4.c — un lieu sans unité du contrôleur se perd) ; `CombatProcess` (464.2.c.3 — les
  désignations se relisent au contrôleur) ;
- `TargetRequirement` forme `player` (97, `target:{rang}:player:{siège}`) ; `EffectStep::$actorStep`.

## Spécification — deux tranches, un commit chacune

### T1 — les deux verbes

1. **⚖️ n°1 — changer de contrôleur est une ÉCRITURE sur un champ déjà stocké, plus un Recall** :
   **option A** — `Game/Action/GainControl` écrit `setController(nouveau)` (189) sur un objet du
   Board, crie un fait (`GameEvent::ControlChanged` **seulement si une carte du corpus l'écoute** —
   mesurer ; sinon aucun émetteur, la stance d'`UnemittedEventTest`), et laisse tout le reste se
   RELIRE : la garnison d'un Battlefield est une liste d'instances dont le camp se lit sur
   `controllerIndex()` (740.1.a), donc « friendly », les passives amies, le Contested (190.3.a) et
   les désignations de Combat (464.2.c.3.a, « *becomes present* ») suivent sans une ligne ; le
   `recall` qui suit va à la Base du **nouveau** contrôleur (455). **Rien n'est stocké de plus,
   aucun schéma.** `lose_control` est le même verbe à l'envers — le contrôle revient au
   PROPRIÉTAIRE (127.1), la seule valeur que la règle laisse. **Option B** — un champ
   `originalController` pour rendre : le propriétaire le porte déjà.
2. **⚖️ n°2 — « *lose control … at end of turn* » est un DÉCLENCHEUR RETARDÉ** : **option A** — le
   `delayed_ability` d'Hostile Takeover est celui de la 90 (390.2, `ending_step_started`, un Chain
   Item sans source qui exécute `lose_control` + `recall` sur la liaison recopiée) ; ce que l'item
   porte est la RECETTE et le rang lié (schéma 1.39, déjà porté) — si la liaison d'une cible partie
   entre-temps ne résout rien, la 359.3.e.6 fait ignorer. **Option B** — un `ActiveEffect`
   « contrôle temporaire » qui expire à la 317.2.c : c'est une couche de la 477 pour un fait qui
   n'en est pas une, et la carte dit « *at end of turn* » (317.1.a), pas « *this turn* ».
3. **Mystic Reversal refusée par son nom** (`gain_control:on_chain`) : un item de la Chain a un
   contrôleur (329) et des choix figés (355.15) — reprendre les deux est un chantier de Chain.
4. Tests : Possession — l'unité ennemie passe sous contrôle du siège 0, va à SA Base, aucun
   `move_completed`, ses passives amies d'origine cessent de l'atteindre, le Battlefield d'origine
   perd sa dernière unité (323.6 au Cleanup suivant) ; Hostile Takeover — l'unité reste au
   Battlefield readied, le Contested s'applique, un Combat s'ouvre s'il y a d'autres ennemis ; à
   l'Ending Step le contrôle revient au propriétaire et l'unité est rappelée à SA Base ; Glowstone —
   le joueur désigné (l'adversaire en Duel, 355.10.d.2 ne pose pas de question) reçoit le gear à sa
   Base, exhausted (458 — l'état ne change pas) ; un objet pris puis tué va au Trash de son
   PROPRIÉTAIRE (127.1).

### T2 — la mesure

5. `make effects-coverage` avant/après (référence **96/517/567**), la somme close des quatre, le
   backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` : Lux/Garen
   (**14-16, 17 226 pas**) et une paire qui porte Possession, Hostile Takeover ou Glowstone. 0 gel.
   Le compte de changements de contrôle et de retours. **`make db-e2e` dans la batterie.**
6. Documentation : ce dossier ; `.agent/moteur.md` — une entrée `#le-controle-qui-change` (189 relu
   au présent : ce qui se relit, ce qui s'écrit, le retour au propriétaire) ; `make measures-index`.

## Hors périmètre — nommé

- **Mystic Reversal** (le contrôle d'un sort sur la Chain, « new choices ») ;
- **`[Hidden]` d'Hostile Takeover** — ignoré (ADR 0006), le Hide est le chantier du plan 21 ;
- **un gear ATTACHÉ qui change de contrôleur** (718.5) — si Glowstone est attaché quand on
  l'active, la 718.5.e/f dit que l'attaché a son propre contrôleur : mesurer, et refuser par son nom
  si le détachement (435, sans handler) est nécessaire ;
- **une politique CPU** — ADR 0065 : `first_legal_target` désigne, et c'est l'aveu à publier.

## Mesures

**Livrée le 2026-09-16** (worktree `agent-task-130`, base `b8bb99cb`). Les deux ⚖️ sont tranchés en
**option A**, et **aucun schéma ne monte** : le contrôleur est un champ que `CardInstance` porte
depuis le premier jour.

### Couverture des effets — `make effects-coverage`

| | jouables avec effet | exécutables sans effet | refusées |
|---|---|---|---|
| avant (`b8bb99cb`) | 98 | 524 | **558** |
| après | **99** | **525** | **556** |

### La somme close des QUATRE cartes

| Carte | Avant | Après |
|---|---|---|
| `ogn-203-298` — Possession | `unsupported_effect: gain_control` | **jouable avec effet** — `choose → gain_control → recall` |
| `ven-133-166` — Glowstone | `unsupported_effect: gain_control` | **exécutable sans effet** — ses trois capacités compilent |
| `ogn-080-298` — Mystic Reversal | `unsupported_effect: gain_control` | refusée — `unsupported_effect: gain_control:on_chain` (355.9.a.2) |
| `sfd-202-221` — Hostile Takeover | `unsupported_effect: gain_control` | refusée — `unsupported_field: delayed:applied:lose_control:binding:outer` (390.2) |

**DEUX entrantes, DEUX refus nommés.** Le cadrage en attendait trois : `Hostile Takeover` est l'écart,
et il est **nommé plutôt que forcé** — voir « Écarts au cadrage » ci-dessous.

### Le backlog — `app:mechanics:backlog --game=riftbound`

Trois lignes quittent « les effets sans handler » : `effect:gain_control` (7 nœuds, **4 cartes au
plafond**), `effect:lose_control` (1 nœud) et `effect:recall` (16 nœuds, 0 au premier refus — un pur
**enabler**, sans lequel les deux entrantes seraient restées dehors sur leur second verbe).

Deux lignes entrent, **une carte chacune** : `unsupported_effect:gain_control:on_chain` et
`unsupported_field:delayed:applied:lose_control:binding:outer`.

L'exemple d'« effet sans handler » des deux tests qui le nomment passe de `gain_control` à `detach`
(435) — la **quatrième** fois que cet exemple se périme.

### Les deux paires CPU — 30 parties, graines 1..30, `php -d memory_limit=4G`

| Paire | Avant | Après | Gels |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 14-16, 17 226 pas | **14-16, 17 226 pas** | 0 |
| `Viktor Champion Deck` / `Best Of Ivern Rqutrecht` | 8-22, 15 087 pas | **8-22, 15 087 pas** | 0 |

**Identiques au pas près**, et la raison est mesurée : **aucune des 37 listes de decks ne porte l'une
des quatre cartes** (`grep` par identifiant de corpus **et** par nom), donc ni `gain_control` ni
`recall` n'apparaît dans la table des effets résolus des deux paires.

**Le compte de changements de contrôle et de retours au propriétaire est donc ZÉRO**, et c'est un
fait plutôt qu'un manque : le cadrage demandait « une paire qui porte Possession, Hostile Takeover ou
Glowstone », et **elle n'existe pas**. La seconde paire est celle d'une remesure de non-régression.

### Le reste de la batterie

| Commande | Verdict |
|---|---|
| `make test` | **3 392** (référence 3 382, +10) — vert |
| `make stan` | No errors |
| `make cs-check` | 0 fichier |
| `make test-suites-check` | 3 392 = 2 478 + 273 + 507 + 134 |
| `make db-e2e` | **8 scénarios montés, aucun refusé** — aucune réparation nécessaire |
| `make js-e2e` | **68 passed** (9,8 min) |

**Zéro ligne de JS ni de CSS**, et aucune remontée au design ouverte : ce chantier ne sert **aucun
champ de plus** dans `projection` — le contrôleur d'une carte y était déjà servi (`controller` sur
chaque unité décrite), donc le changement est visible à l'écran sans qu'un pixel soit à écrire.

### Écarts au cadrage — nommés

1. **`recall` (454-458) entre dans `ExecutableEffect`, et le cadrage ne le nommait pas.** Il le
   fallait : les trois entrantes attendues écrivent toutes « *… and recall it* », donc écrire les
   deux verbes de contrôle seuls aurait rendu **zéro** entrante — le second verbe serait devenu le
   premier refus. Le geste existait depuis la task-120 et servait trois sites ; ce qui manquait était
   un mot du vocabulaire des EFFETS, la situation de `Recycle` avant la task-99. **Il n'ouvre aucune
   carte à lui seul** (0 au premier refus au backlog), donc l'élargissement est un enabler mesuré et
   non un périmètre de plus.
2. **`Hostile Takeover` N'ENTRE PAS, et c'est un schéma qu'il faudrait.** Sa capacité retardée
   (390.2) exécute `lose_control` + `recall` sur l'objet que le **SORT** a désigné ; or une capacité
   retardée se **recompile seule** depuis sa recette ({@see DelayedAbility} `#la-recette`), donc ses
   `bindings` partent vides et la liaison ne résout rien. Le seul emplacement stocké qui pourrait la
   porter est `DelayedAbility::$boundToInstanceId` (schéma 1.39), **déjà occupé** par un autre sens :
   il dit ce que le DÉCLENCHEUR surveille (359.3.e.14) et `RiftboundTriggerDetector::delayedFirings()`
   le lit comme tel — l'y ranger ferait lire `ending_step_started` comme « concerne cette unité »,
   c'est-à-dire une capacité qui ne partirait **jamais**. Distinguer « surveillé » de « visé »
   demande un champ de plus sur l'inscription, donc une montée de schéma que le cadrage interdit
   (« *s'il en faut un, ARRÊTE et nomme-le* »). Refusée **par son nom**,
   `delayed:applied:lose_control:binding:outer`.
3. **Le gear ATTACHÉ de la 718.5 a ZÉRO occupant**, mesuré plutôt que supposé : `Glowstone` est un
   `gear` **sans aucun tag** au corpus normalisé, donc jamais un Equipment, et aucun chemin ne
   l'attache. Le détachement (435, sans handler) n'a pas eu à être refusé.
4. **Une clause qui REDIT une liaison a dû être lue** (359.3.e.14), et le cadrage ne l'annonçait
   pas : la grammaire écrit le `lose_control` de `Hostile Takeover` avec une liaison **et** une
   recopie de sa classification, que `boundToStep()` refuse. Le lecteur est borné à `lose_control` —
   la stance de `redescribesTheRevealed()` — et refuse toute redescription qui **RESSERRE**.
5. **Le nombre de référence du cadrage était périmé** (96/517/567, relevé du 2026-09-15 avant la
   task-129) : la mesure part de **98/524/558**, l'état de `b8bb99cb`.
