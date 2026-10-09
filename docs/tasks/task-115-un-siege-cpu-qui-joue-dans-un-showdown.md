# Task 115 — un siège CPU qui JOUE dans un Showdown (347.1, 308.1.a) : le jumeau de la task-74, sur l'autre fenêtre

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-14, plan 16 (en queue, après la 114 — « on peut le faire dans le plan 16 »,
Raulnet le jour même) — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un seul
agent, une commande à la fois). **RECADRÉE le même jour par Raulnet — « pour le moment, mécaniquement, un CPU doit POUVOIR réagir
en [Reaction] ou [Action] ; ensuite, quelle décision il prend se fera avec le plan de jeu et les
différentes simulations ».** La task se réduit donc à la T1 — le MÉCANISME — et ses deux ⚖️ en A ;
la T2 (`best_score`) et la T3 (le défaut sur une mesure) sortent de la task et vont dans la réserve,
sous le chantier du plan de jeu (`.agent/plan-de-deck.md`, « Le cycle du plan », temps 2 et 3) : la
DÉCISION d'un siège dans une fenêtre est une question de plan et de simulation, pas de politique
écrite à la main. Zéro JS/CSS, **aucun schéma** : c'est une politique de siège, et une politique ne
stocke rien.

## Le fait — posé par Raulnet le 2026-09-14

> « *La réaction n'est pas forcément contre la carte jouée par l'adversaire. À partir du moment où
> une carte est jouée, l'adversaire peut jouer une carte en réaction, qui peut être dirigée vers
> autre chose. Exemple : un joueur bouge une unité vers un BF, déclenche le Showdown ; son
> adversaire joue Ride the Wind sur son unité en base pour la déplacer vers le deuxième BF.* »

**L'offre le sait déjà, et un siège HUMAIN l'a** : `RiftboundSeatOffer::showdownActions()` (:368)
rend la liste ENTIÈRE de la 347.1 — toute carte à `[Action]` ou `[Reaction]` jouable (`showdownPlays()`
:312, `#filtre-showdown`), toute capacité activable (`showdownActivations()` :341, 806.1.c.2), et la
passe du Focus (347.2) — et `POST /action` la vérifie (`assertLegalInShowdown()`). Le Smart Pass
ne passe pour un humain que si cette liste ne porte que la passe (`#la-liste-entiere`).

**Un siège CPU, lui, ne joue JAMAIS dans un Showdown**, et ce n'est pas une règle : c'est la seule
politique écrite. `Game/Decision/Showdown/` porte `ShowdownPolicy` — `passes(): bool` (:26), une
interface **binaire, sans vue** — et une implémentation, `PassFocusAlwaysPolicy`. C'est exactement
l'état de `ReactionPolicy` AVANT la task-74 (« *Une interface sans vue ne pouvait rendre qu'une
réponse* », `ReactionPolicy.php:28`), et la 74 l'a corrigé pour la fenêtre de Priority (338.1) seule.
Dans l'exemple ci-dessus, un CPU rend le Focus sans regarder Ride the Wind. La réserve du plan 8 le
nomme depuis le 2026-08-25 : « *la politique de Showdown qui joue (le jumeau de la 74, 17 fenêtres
à alternatives sur 924)* » — un chiffre d'avant les plans 9 à 16, à REMESURER : le corpus jouable a
plus que doublé depuis (19 → 77 cartes à effet, 48/55 → 48/… listes jouables).

```
347.1.   (Showdown — le détenteur du Focus peut) Play a Card or Activated Ability that is legally
         timed…
347.2.   …or pass Focus.
308.1.a. (l'attente `showdown`, au détenteur du Focus)
806.1.c  [Action] — jouable pendant son tour ou dans un Showdown
813.1    une Reaction est une Action qui peut en plus jouer sur la Chain
```

## Mesure d'entrée (à prendre AVANT d'écrire une ligne — elle décide de la T1)

Sur les deux paires de référence (Lux/Garen, et une paire à Showdowns fréquents — à mesurer,
`session_decisions` `kind = showdown`), 30 parties chacune : le nombre de fenêtres de Showdown
ouvertes à un siège CPU, celles dont `alternatives` porte autre chose que la passe, et ce qu'elles
portent (cartes `[Action]`, capacités). Si ce compte est proche de zéro, la T1 seule suffit et la
T2 est un aveu de plus.

## Ce qui existe, `fichier:ligne`

- `Game/Decision/Showdown/ShowdownPolicy.php:23-26` — `passes(): bool` ; `PassFocusAlwaysPolicy.php` ;
- `Game/Decision/Reaction/` — **le modèle complet de la 74** : `ReactionPolicy::choose(ReactionView):
  ?string` :50, `ReactionView`, `OfferedReaction`, `ReactionActionKind`, `PassAlwaysPolicy`,
  `FirstReactionPolicy`, `BestScoreReactionPolicy`, `ReactionPolicyCatalog` ;
  `Service/GameSetup/ReactionViewFactory.php`, `RiftboundReactionAction.php` (l'exécution par le
  chemin de l'humain, `#un-siege-qui-repond`) ;
- `Service/GameSetup/RiftboundSeatOffer.php:290-380` — `reactions()`, `showdownPlays()` :312,
  `showdownActivations()` :341, `showdownActions()` :368, `assertLegalInShowdown()` ;
- `Service/GameSetup/RiftboundSeatPolicyResolver.php:105-125,358-368` — `best_score:{profil}`, la
  liste fermée des politiques par genre ; `ResolvedSeatProfile::policyFor()` ;
- `Game/Decision/Scoring/ActionFeature` — les neuf lectures, dont `answers_opponent` (338.1.b, la
  seule qui décrive la FENÊTRE) et `contested_battlefield` (190.3.a.1) ;
- `docs/tasks/task-74-un-siege-cpu-qui-reagit.md` — les quatre ⚖️ de la 74 et leur mesure (« *un
  CPU ne réagit QUE sur son propre tour* ») ; `.agent/database.md` — `decided_by` sous
  `kind = showdown` (« *le Showdown reste un aveu* ») ; `.agent/moteur.md` — la ligne `showdown`
  du tableau des genres.

## Spécification — UNE tranche, un commit : le mécanisme (la T1 de la forme de la 74)

### T1 — le CONTRAT, et un aveu qui joue

1. **⚖️ n°1 — tranché par la structure** : `ShowdownPolicy::passes(): bool` devient
   `choose(ShowdownView): ?string` — `null` = passer le Focus (347.2), sinon l'identifiant d'une
   entrée de l'offre. `ShowdownView` est la vue de la fenêtre : les cartes `[Action]` jouables avec
   leurs Locations, les capacités activables, le Battlefield du Showdown, ses garnisons, le
   détenteur du Focus — **jamais le plateau entier** (le masquage est structurel, la stance de
   `MulliganView`). `PassFocusAlwaysPolicy` garde son nom et rend `null` ; `ReactionView` et
   `ShowdownView` sont deux vues, pas une interface commune (le docblock de `ShowdownPolicy` :16
   dit pourquoi une interface commune l'aurait interdit).
2. **⚖️ n°2 — le premier aveu qui JOUE : `first_showdown_play`** — la première entrée offerte qui
   n'est pas la passe, dans l'ordre de l'offre (cartes puis capacités). L'exécution passe par le
   **même** chemin que `POST /action` d'un humain (`assertLegalInShowdown()` puis l'exécuteur du
   geste), jamais par un second exécuteur — `#jamais-deux-listes` posé sur un exécuteur, la stance
   de `RiftboundReactionAction`. `decided_by` porte le nom de la politique, `alternatives` la liste
   entière, une fenêtre qui n'offrait que la passe porte `only_legal_action`.
3. Tests : une fenêtre sans réponse → passe ; une carte `[Action]` en main et payable → jouée par
   le chemin de l'humain, avec ses choix (Location 449.1 / 355.2.a par `first_location`, cibles par
   `first_legal_target`) ; le Focus **ne passe pas** après la résolution d'une déclenchée (346.1)
   mais passe après un sort (340.2.a) — déjà écrit, à garder vert ; le Smart Pass d'un humain ne
   bouge pas.

### Ce que la T1 laisse tel quel

Le DÉFAUT du genre reste `pass_focus_always` : changer un défaut demande une mesure, et la décision
d'un siège dans une fenêtre viendra du plan de jeu et des simulations (recadrage Raulnet). Ce que
cette task livre est que `first_showdown_play` EXISTE et se nomme par `behaviour`, donc qu'une
mesure peut le faire jouer — exactement ce que la 74 a livré pour la 338.1 avec `first_reaction`.
`.agent/moteur.md` — la ligne `showdown` du tableau des genres gagne son voisin nommé ;
`.agent/database.md` — « *le Showdown reste un aveu* » reste vrai et gagne le nom du second aveu ;
`make measures-index` ; une mesure de non-régression sur Lux/Garen (**14-16, 17 270 pas**, identique
attendu : le défaut ne change pas) et UNE paire mesurée sous `first_showdown_play` pour prouver que
le chemin joue (issues publiées telles quelles, 0 gel).

## Hors périmètre — nommé

- **la DÉCISION dans la fenêtre — `best_score` dans le Showdown, et le défaut sur une mesure** : sortis
  de cette task par le recadrage de Raulnet (2026-09-14). Le texte de ces deux tranches est gardé
  ci-dessous tel qu'il avait été cadré, pour le jour où le plan de jeu et les simulations les
  reprendront ;

- **une Reaction jouée sur le tour ADVERSE hors Showdown** (813.1.c.1) : la 74 a mesuré zéro
  occupant en partie CPU, et cette task ne change rien à la fenêtre de Priority ;
- **le choix de la Location par une politique** (449.1, `first_location`) : Ride the Wind dans
  l'exemple va « vers le deuxième BF » — `first_location` prendra la première case offerte, et
  c'est l'aveu de ce genre, nommé et non corrigé ici ;
- **le mode MANUAL et la fuite d'information du Smart Pass** (ADR 0005), sans objet en solo.

## Annexe — les tranches SORTIES du périmètre, texte du cadrage initial

### T2 — `best_score` dans le Showdown

4. `BestScoreShowdownPolicy` sur les **mêmes** lectures et les mêmes poids injectés (`SeatWeights`,
   `heuristic_weights`) : la passe concourt à zéro, comme dans la 74. **⚖️ n°3 — une lecture de
   plus, ou aucune** : **option A (recommandée)** — AUCUNE nouvelle lecture : `contested_battlefield`
   (190.3.a.1) et `in_combat` (464.2.c) décrivent déjà la circonstance d'un Showdown, et
   `answers_opponent` reste à zéro (ce n'est pas la fenêtre de la 338.1.b). Une lecture inventée
   pour faire jouer serait une opinion dans le nom d'une lecture. **Option B** — une lecture
   `in_showdown` : à n'écrire que si la T3 mesure que sans elle `best_score` ne se distingue pas de
   `first_showdown_play`, et alors avec son ⚖️.
5. `detail.scores` sous `kind = showdown`, la forme de la 74 mot pour mot.

### T3 — la mesure, et le défaut

6. Deux paires × trois politiques (`pass_focus_always`, `first_showdown_play`, `best_score:uniform`),
   30 parties, graines 1..30, `php -d memory_limit=4G` : issues, pas, fenêtres jouées / passées,
   quelles cartes, 0 gel. **Le défaut ne change que sur un chiffre** (le ⚖️ n°4 de la 74, la
   règle de l'ADR 0002 sur les défauts) : si aucune politique ne bat l'aveu sur les deux paires,
   `pass_focus_always` reste, et c'est un résultat.
7. Documentation : ce dossier ; `.agent/moteur.md` — la ligne `showdown` du tableau des genres
   (les trois politiques), et `#un-siege-qui-repond` gagne une phrase ; `.agent/database.md` —
   « *le Showdown reste un aveu* » réécrit au présent ; `make measures-index`.

## Mesures

<a id="mesures"></a>

**Toutes prises dans le worktree `agent-task-115`, base `b3fdf58b`, `php -d memory_limit=4G`.**

### La mesure d'ENTRÉE — combien de fenêtres avaient une réponse, avant d'écrire une ligne

Le chiffre de la réserve du plan 8 (« *17 fenêtres à alternatives sur 924* ») est **remesuré**, et
il a baissé plutôt que monté sur la paire de référence : le corpus jouable a doublé, mais ce que
`Lux Proving Grounds` et `Garen Proving Grounds` tiennent d'`[Action]` n'a pas suivi.

| Paire | Fenêtres de Showdown | Dont `alternatives` porte autre chose que la passe | Ce qu'elles portent |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | **1 022** | **4** (0,4 %), toutes au siège 0 | `Falling Comet` (ogn-085-298) ×3, `Blast of Power` (ogs-012-024) ×2 — deux `[Action]` qui infligent des dégâts |
| `Azir Emperor Of The Sands Germany Rocklho` / `Baron Do Mf Things` | **286** | **15** (5,2 %), 11 au siège 0 et 4 au siège 1 | `Discipline` (ogn-058-298) ×13, `sfd-097-221` ×3, `ogn-173-298` ×3 |
| `Viktor Champion Deck` / `Best Of Ivern Rqutrecht` | **950** | **0** | — |

La seconde paire a été **cherchée** plutôt que supposée : les 37 listes ont été classées par nombre
d'exemplaires de cartes portant `[Action]` ou `[Reaction]` au main deck, et les trois premières
paires jouables ont été mesurées. `Azir / Baron` est la paire à Showdowns répondables du corpus, et
c'est celle qui sert de preuve ci-dessous.

**Aucune de ces 19 alternatives n'est un `activate:`** — toutes sont des `play:`. C'est ce qui rend
l'écart de la 347.1.b (`RiftboundShowdownAction` `#la-347-1-b-nest-posee-que-sur-un-play`) sans
occupant aujourd'hui.

### La mesure de FIN — le défaut ne bouge pas, et le chemin joue

| Mesure | Avant | Après |
|---|---|---|
| `Lux / Garen`, 30 parties, graines 1..30, défaut des deux côtés | **14-16, 17 270 pas** | **14-16, 17 270 pas** — identiques, et la ligne « Par graine » l'est aussi |
| `make effects-coverage` | 77 / 467 / 636 | **77 / 467 / 636** — une politique ne change aucune couverture |
| `make test` | 3 141 | **3 153** (12 de plus : 3 + 7 + 2) |

**La paire de preuve, `--behaviour1=deck_plan:first_showdown_play`** (`Azir / Baron`, 30 parties,
graines 1..30, siège 1 au défaut pour ne faire varier qu'une chose) :

| | `deck_plan` des deux côtés | `deck_plan:first_showdown_play` au siège 0 |
|---|---|---|
| Issues | 3-27 | **3-27** |
| Pas au total | 12 999 | **13 013** |
| Parties terminées | 30/30 | **30/30 — zéro gel** |
| Fenêtres de Showdown | 286 | 314 |
| Dont une réponse était offerte | 15 | 21 |
| **Cartes jouées dans un Showdown** | **0** | **14** — `Discipline` (ogn-058-298), les trois exemplaires |

`session_decisions` le dit ligne à ligne : 14 lignes `kind = showdown` portent
`decided_by = first_showdown_play` et un `action_id` en `play:p0:ogn-058-298:{0,1,2}`, contre zéro
avant. Les 7 fenêtres répondables du siège 1 portent `pass_focus_always` — il **avait** le choix et
l'a décliné —, et les 293 autres portent `only_legal_action`.

**Les issues sont publiées telles quelles** : jouer 14 `Discipline` de plus n'a déplacé aucune
victoire sur cette paire. C'est un résultat, et il ne décide de rien — le défaut ne change pas,
et ce que le siège *devrait* jouer viendra du plan de jeu et des simulations
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

### L'écart au cadrage — `decided_by` sous `kind = showdown` a changé de valeur sur une fenêtre sans choix

Le point 2 de la T1 demande « *une fenêtre qui n'offrait que la passe porte `only_legal_action`* », et
c'est un **changement de contrat** sur une ligne qui existait déjà : `passFocus()` écrivait
`pass_focus_always` **même sans alternative**, donc une mesure comptait un aveu là où personne
n'avait rien décidé. Trois assertions de `GameSessionShowdownTest` le constataient et ont été mises
à jour avec leur motif. C'est exactement la règle que `reactionWindow()` `#passe` applique à la
338.1 depuis la task-74 ; la 347 la rejoint.

**Conséquence à lire avant une comparaison historique** : un relevé de `decided_by` sous
`kind = showdown` pris avant le 2026-09-14 compte `pass_focus_always` sur toutes les fenêtres, celui
d'après ne le compte que sur celles qui offraient un choix. Sur `Azir / Baron`, l'écart est
**293 lignes**.

## Journal des .agent

- `.agent/moteur.md` — la ligne `showdown` du tableau des genres gagne son voisin nommé
  (`first_showdown_play`), la forme de la ligne `reaction` ;
- `.agent/database.md` — « *le Showdown reste un aveu* » reste **vrai** (le défaut ne change pas) et
  gagne le nom du second aveu, plus la ligne de `decided_by` que la 347 porte désormais.

## Ce que la T1 n'a PAS écrit, et pourquoi

- **`best_score` dans le Showdown et le défaut sur une mesure** : sortis du périmètre par le
  recadrage de Raulnet, texte gardé en annexe ci-dessus. `OfferedShowdownAction` n'a donc **aucun
  champ `features`** et la fabrique **aucun `$scoredOn`** : la plomberie arrivera avec son lecteur ;
- **aucune ligne de JS ni de CSS**, aucun schéma, aucun `src/Core/`.
