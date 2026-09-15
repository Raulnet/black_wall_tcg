# Task 130 — le CONTRÔLE qui change (189, 190, 455) : « *Take control of it and recall it* », « *Lose control of that unit at end of turn* » — quatre cartes, deux verbes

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
