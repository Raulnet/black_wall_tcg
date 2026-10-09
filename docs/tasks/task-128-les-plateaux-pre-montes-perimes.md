# Task 128 — trois plateaux pré-montés PÉRIMÉS : `make db-e2e` est rouge sur `main` depuis la task-92, et les parcours navigateur ne tournent plus

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-15, micro-task hors plan — affectée à OPUS** (`opus-moteur`, effort medium, en
worktree, un seul agent, une commande à la fois). **S'insère au merge de la 125, AVANT la 126** :
c'est un rouge sur `main`, et chaque merge qui déplace un coup CPU élargit la dérive. **Les trois ⚖️
sont tranchés d'avance en A par Fable, sur la doctrine des tasks 85 et 86** (un plateau pré-monté qui
bouge se répare par un geste de plus, jamais par une re-dérivation). Zéro JS de plateau, zéro CSS,
aucun schéma, **aucune ligne de moteur** : un scénario e2e est un déroulé de gestes contre un moteur
qui décide, et ce que cette task corrige est le déroulé.

## Le fait — MESURÉ sur `main` `702ce1ea` (2026-09-15)

`make db-e2e` reconstruit la base e2e puis monte les huit scénarios de `tests/js/e2e/scenarios/` par
`app:e2e:stage` (`Makefile:433`). Il s'arrête au premier refus, donc un seul rouge cachait les
autres. **Montés un par un** (`app:e2e:stage --scenario …`) :

| Scénario | Verdict | Le refus, mot pour mot | Dernière fois joué vert |
|---|---|---|---|
| `attaque-cible` (graine 4, Garen / Lux) | **ROUGE** | pas **33** : « pass » refusé pour le siège 0 — *"pass" is not a legal action during a Showdown* | task-85 T3, `dc3b2685` (2026-09-06) |
| `cible-attendue` (graine 26001, Lux / Garen) | **ROUGE** | pas **5** : « pass » refusé pour le siège 0 — *"pass" is not a legal action while a Chain is resolving* | task-86 T3, `a5651e58` (2026-09-06) |
| `move-et-showdown` (graine 26001, Lux / Garen) | **ROUGE** | pas **5** : le même refus, *while a Chain is resolving* | task-24, `ad39c080` (2026-08-25) |
| `capacite-offerte`, `defausse-attendue`, `equipement-offert`, `main-phase-runes`, `marchand-bouge` | verts | — | — |

**Aucune task depuis la 86 n'a rejoué `make db-e2e`** : la batterie d'avant-merge tenue par Fable ne
le comprenait pas, et les dossiers 87 → 124 n'en publient aucun résultat. Les parcours navigateur
(`make js-e2e`, 68 fichiers au dernier vert de la 86) n'ont donc pas tourné depuis le 2026-09-06.

### `attaque-cible` — BISSECTÉ, le premier commit rouge est la task-92 T1

`git bisect` entre `dc3b2685` (vert, vérifié) et `702ce1ea` (rouge), un worktree jetable avec sa
propre stack, **artefacts ET index régénérés à chaque pas** (sans `riftbound:index:build` un siège
CPU sous `deck_plan` lève sur `main-phase-runes`, ce qui a rendu une première bissection fausse), et
trois verdicts — vert, le rouge du pas 33, non testable :

```
# first bad commit: 0923e36d — Task-92 T1 — le SNAPSHOTTING de la 477.3.b :
#   « -X [M] this turn, to a minimum de 1 » se borne à l'application
```

C'est le commit que le cadrage du plan 12 annonçait déjà (« *Lux/Garen bougera : Stupefy* ») : dix
cartes sont entrées, le siège CPU de `Lux Proving Grounds` joue autrement, et au pas 33 le script
envoie un `pass` de Main Phase (305) là où le plateau est en Showdown — un `showdown:pass_focus`
(347.2) ou une réponse est attendue. **Ce n'est PAS le rouge de la 85** (pas 63, une cible demandée)
ni celui de la 86 (`cible-attendue`, quatre candidates) : c'est la troisième dérive du même scénario,
le seul qui « *dépend de ce que l'adversaire garnit* » (task-85 `#plateaux-85`).

### `cible-attendue` et `move-et-showdown` — NON bissectés, même refus au même pas

Les deux partagent graine, decks et les cinq premiers gestes (`advance`, `declared:…`, `advance`,
`pass`, `advance`, **`pass`**). Le second `pass` est refusé « *while a Chain is resolving* » — une
résolution est **ouverte** sur le plateau quand le script croit la Main Phase libre. Trois lectures
possibles, et **c'est la première chose que la task doit mesurer** :

- une question du moteur attend le siège 0 (une `choice`, une `location`, un `rescost:`) et le
  script ne la connaît pas — la dérive de la 85 et de la 86, à réparer par un geste de plus ;
- une question attend le siège **1** (CPU) et `advance` ne l'a pas répondue — un défaut de l'arbitre
  (`Service/GameSetup/`), pas du scénario ;
- une frame de `continuations` (schéma 1.49, task-124) reste **ouverte** alors que rien n'attend —
  une régression de moteur, que 60 parties CPU contre CPU n'auraient pas vue si le chemin humain seul
  la prend.

Le dernier vert de `move-et-showdown` remonte au 2026-08-25 (task-24) : sa dérive peut venir de
n'importe laquelle des cent tasks depuis, et un pas 5 est **avant** tout Showdown.

## Ce qui existe, `fichier:ligne`

- `src/Core/Session/Stage/StagedScenario.php` `#rien-nest-fabrique`, `#checkpoint` — un scénario
  est un déroulé (`advance`, `act`, `checkpoint`), jamais un état ; `src/Command/StageE2eScenariosCommand.php`
  (`--scenario`, le manifeste `var/e2e-stage.json`, un scénario déjà en base est **sauté**) ;
- `tests/js/e2e/scenarios/*.json` — huit déroulés ; leurs consommateurs :
  `session-attack-target.spec.js`, `session-read.spec.js` (`attaque-cible`), `session-target.spec.js`,
  `session-battlefields.spec.js` (`cible-attendue`), `session-move.spec.js`, `session-merchant.spec.js`
  (`move-et-showdown`) ;
- `docs/tasks/task-85-l-etat-d-entree.md#plateaux-85` et
  `docs/tasks/task-86-les-capacites-retardees.md#plateaux-86` — les deux réparations précédentes, la
  recette : **graine inchangée, le script gagne la réponse que le moteur réclame, le checkpoint suit
  la mesure, les deux réponses légales essayées rendent le même état** ;
- `src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau` — les piles à deux items d'`attaque-cible`
  (séquences 209-213 et 229-233) que `session-read.spec.js` éprouve : si la réparation les déplace,
  la doctrine se réécrit au présent ;
- `Makefile:423-448` (`db-e2e`, `e2e-stage`), `tests/js/` (`make js-install`, `make js-e2e-full`).
  **Un worktree d'agent n'a pas `tests/js/node_modules`** (task-85 l'a noté) : `make js-install`
  avant tout parcours.

## Spécification — deux tranches, un commit chacune

### T1 — le diagnostic, puis la réparation de ce qui est une dérive

1. **Mesurer avant de toucher** : pour chacun des trois scénarios, rejouer le déroulé jusqu'au pas
   refusé et publier ce que le plateau attend à cet instant — `projection.awaiting` (`kind`, `seat`,
   `rule`, `detail`), la Chain (`items[].status`, `suspended`), la tête de `continuations`. Trois
   lignes de dossier, une par scénario, AVANT toute modification.
2. **⚖️ n°1 — une dérive se répare par un GESTE DE PLUS, jamais par une re-dérivation** : **option
   A** — la graine et les decks ne bougent pas, le script gagne la réponse que le moteur réclame
   (la recette de la 85 : les réponses légales sont **toutes** essayées et doivent rendre le même
   état final, sans quoi le choix inséré décide de quelque chose et le dossier le dit), les
   checkpoints suivent la mesure (un compte de candidates, un rang de séquence), et les parcours qui
   les consomment suivent les checkpoints. **Option B** — changer de graine pour retrouver un plateau
   « comme avant » : un scénario ne doit rien à sa graine (`#rien-nest-fabrique`), et le plateau
   d'avant est celui d'un moteur qui n'existe plus.
3. **⚖️ n°2 — un refus qui n'est PAS une dérive ARRÊTE la task sur ce scénario** : **option A** — si
   au pas refusé rien n'attend le siège 0 (une question attend le CPU, ou une frame reste ouverte
   sans question), la task **ne corrige pas le moteur** : elle bissecte le scénario entre son dernier
   vert et `main` (la recette ci-dessous), nomme le commit, publie l'état du plateau, et laisse ce
   scénario rouge avec son motif — Fable cadre la correction à part. **Option B** — corriger le
   moteur ici : une régression de moteur a son propre cadrage, ses tests et sa mesure CPU, et une
   task de scénarios n'a aucun des trois.
4. Recette de bissection, éprouvée sur `attaque-cible` (un worktree jetable, sa stack, jamais l'arbre
   principal — un fichier modifié de Raulnet y bloque tout checkout) :

   ```sh
   # 0 = le scénario se monte ; 1 = il refuse un pas ; 125 = autre rouge, non testable
   set -a; . ./.agentenv; set +a
   docker compose exec -T php php bin/console riftbound:ast:generate >/dev/null 2>&1 || exit 125
   docker compose exec -T php php bin/console riftbound:index:build   >/dev/null 2>&1 || exit 125
   OUT=$(make db-e2e 2>&1); RC=$?
   [ $RC -eq 0 ] && exit 0
   printf '%s' "$OUT" | grep -q 'Scénario « NOM »' && exit 1
   exit 125
   ```

   `git bisect start <rouge> <vert> && git bisect run ./bisect.sh` ; ~10 min par pas.
5. Tests : les huit scénarios se montent (`make db-e2e` vert) ; chaque checkpoint modifié est cité
   avec son avant/après dans le dossier ; les deux réponses légales d'un geste inséré rendent le
   même état (la 85).

### T2 — les parcours, et la batterie qui ne les oubliera plus

6. `make js-install` puis **`make js-e2e-full`** (la suite entière, `@long` compris — le signal
   d'avant-merge que le `CLAUDE.md` racine nomme) : le compte publié (68/68 au dernier vert). Un
   parcours qui rougit sur un checkpoint suivi se corrige avec le checkpoint ; un parcours qui rougit
   sur autre chose est **nommé**, pas corrigé (zéro JS de plateau).
7. **⚖️ n°3 — `make db-e2e` entre dans la batterie d'avant-merge** : **option A** — chaque task du
   moteur le rejoue dans sa tranche de mesure et publie son verdict à côté de `make test`, et Fable
   le rejoue sur `main` à chaque merge ; une dérive se répare **dans la task qui la produit**, comme
   la 85 et la 86 l'ont fait, et non cent tasks plus tard. **Option B** — laisser `db-e2e` aux
   tasks de plateau : c'est ce qui a coûté trois scénarios et neuf jours sans parcours.
8. Documentation : ce dossier (les trois diagnostics, les gestes insérés, les checkpoints déplacés,
   le compte `js-e2e-full`) ; `src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau` réécrit au présent si
   les séquences 209-213 / 229-233 bougent ; `make measures-index`.

## Hors périmètre — nommé

- **toute ligne de `src/`** : une régression de moteur trouvée ici s'arrête au commit nommé
  (⚖️ n°2) ;
- **un scénario qui empile un sort ET une déclenchée** (`#la-pile-a-perdu-son-plateau`) — nommé
  depuis la 86, toujours pas joué ;
- **la mesure CPU** (Lux/Garen 14-16, 17 226) n'a rien à mesurer ici : aucun coup ne bouge.

---

## Livrée — T1 : les trois diagnostics, et les huit gestes qui réparent

<a id="diagnostics-128"></a>
### Ce que le plateau attendait au pas refusé — MESURÉ AVANT toute modification

Chaque scénario a été rejoué **tronqué au pas qui refuse**, sur la base `e2e` reconstruite depuis
`main` `da9ca713` (artefacts et index régénérés), et la projection publiée telle quelle :

| Scénario | Pas refusé | `projection.awaiting` | La Chain | Tête de `continuations` | Verdict |
|---|---|---|---|---|---|
| `attaque-cible` | **33** (`pass`) | `kind: showdown`, `seat: 0`, `rule: 308.1.a`, pas de `detail` | **vide** (`items: []`, `passes: 0`) ; `state = {closed: false, showdown: true}` ; tour **8**, joueur 0 | `[]` | **DÉRIVE** |
| `cible-attendue` | **5** (`pass`) | `kind: reaction`, `seat: 0`, `rule: 309.1.a`, pas de `detail` | **un** item `ability` **Finalized**, source `Faithful Manufactor` (`p1:ogn-211-298:1`, `base:1`), `passes: 1` ; `state = {closed: true, showdown: false}` ; tour **2**, joueur 1 | `[]` | **DÉRIVE** |
| `move-et-showdown` | **5** (`pass`) | **identique à la ligne du dessus, champ pour champ** — même graine, mêmes listes, mêmes cinq premiers gestes | identique | `[]` | **DÉRIVE** |

**Les trois attendent le SIÈGE 0**, aucune frame de continuation n'est ouverte, et aucune question
n'attend le CPU : c'est le premier cas du ⚖️ n°2, donc la réparation est un **geste de plus**
(⚖️ n°1, option A) et **zéro ligne de `src/`** a été écrite. La seconde bissection que le cadrage
autorisait n'a pas eu lieu : il n'y avait rien à bissecter.

<a id="la-cause-128"></a>
### La cause est UNE, et c'est le Smart Pass qui ne peut plus tirer

Le Smart Pass (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#le-smart-pass`) referme une fenêtre pour un siège **humain**
seulement quand l'offre ne porte **que la passe**. Les trois plateaux tenaient sur cette propriété :
le script n'avait jamais vu ces fenêtres, parce qu'elles se refermaient pendant un `advance`.

Ce que la mesure publie, c'est ce que la main du siège 0 porte **maintenant** dans la fenêtre :

| Scénario | Ce qui est jouable dans la fenêtre | Règle du geste offert |
|---|---|---|
| `attaque-cible` (siège 0 = `Garen Proving Grounds`) | **deux** `Recruit the Vanguard`, `unavailable: null` | 347.1 |
| `cible-attendue` / `move-et-showdown` (siège 0 = `Lux Proving Grounds`) | `Stupefy`, `unavailable: null` — puis **deux**, puis **trois** exemplaires selon la fenêtre | 338.1.a puis 347.1 |

Une carte devenue exécutable retire donc le Smart Pass de la fenêtre où elle est jouable, et le
script doit **répondre** ce que le moteur réclame. C'est exactement ce que le cadrage annonçait pour
`attaque-cible` (la bissection nomme `0923e36d`, task-92 T1) ; les deux autres partagent le motif
sans partager la carte.

<a id="gestes-128"></a>
### Les gestes insérés — huit déclinaisons, un geste retiré

Chaque insertion est `{"act": {"seat": 0, "action": …}}` suivie d'un `{"advance": 400}`, aux rangs
que la mesure a nommés. **La graine et les listes ne bougent pas.**

| Scénario | Inséré | Retiré | Pas montés |
|---|---|---|---|
| `attaque-cible` (graine 4) | **6 × `showdown:pass_focus`** (347.2), rangs 33, 61, 67, 72, 96, 100 | **1** — `target:0:p1:ogn-084-298:1`, le geste que la task-85 avait inséré : la question ne se pose plus (le plateau est en Main Phase à ce rang) | 385 → **431** |
| `cible-attendue` (graine 26001) | **3 × `chain:pass_priority`** (338.1.b) + **1 × `showdown:pass_focus`** | — | 100 → **146** |
| `move-et-showdown` (graine 26001) | **3 × `chain:pass_priority`** + **1 × `showdown:pass_focus`** | — | 100 → **140** |

**AUCUN des huit gestes n'est un CHOIX, et c'est ce qui remplace ici l'épreuve des « deux réponses
légales » de la task-85.** Un `chain:pass_priority` et un `showdown:pass_focus` sont des
**déclinaisons** : elles rendent la parole sans rien désigner, et il n'existe qu'une façon de les
écrire. L'autre réponse que l'offre porte n'est pas une variante de la même question — c'est **jouer
une carte**, c'est-à-dire un autre scénario. Le geste inséré ne décide donc de rien : il dit ce que
le `pass` du script disait déjà, « ce siège ne fait rien », dans la fenêtre où il est demandé.

Le geste **retiré** est le seul qui portait un choix, et il est retiré parce que la question a
disparu : au rang où la task-85 l'avait posé, `projection.awaiting.kind` vaut `discretionary`.

<a id="checkpoints-128"></a>
### Les checkpoints qui suivent la mesure

| Checkpoint | Ce qui bouge | Avant | Après |
|---|---|---|---|
| `attaque-cible` | les candidates de `Crackshot Corsair` (355.8) | **2** — `p1:ogn-088-298:1`, `p1:ogn-219-298:2` | **5** — les deux précédentes, plus `p1:ogn-087-298:0` (`Lecturing Yordle`), `p1:ogn-210-298:1` (`Daring Poro`), `p1:ogs-016-024:0` (`Vanguard Attendant`), toutes `battlefield:0` |
| `cible-attendue` | les candidates de `Falling Comet` (355.8) | **4** — Garen Commander, Daring Poro, Vanguard Sergeant, Mega-Mech | **3** — `p1:ogs-013-024:1` (Garen, Commander), `p1:ogn-211-298:1` (**Faithful Manufactor**, entrante), `p0:ogn-088-298:0` (Mega-Mech) |
| `showdown-smart-pass`, `move-offert`, `showdown-focus` | **rien dans l'`expect`** — les trois passent tels quels | — | — |

Tout le reste des trois `expect` est **inchangé**, `state.closed`, `state.showdown`, la source et la
règle comprises : seule la population des candidates a bougé.

---

## Livrée — T2 : les parcours, et les deux rouges qui ne sont pas de cette task

<a id="mesures"></a>
## Mesures

<a id="js-e2e-128"></a>
### `make js-e2e-full` — 62 → **65 passés**, 5 → **2 échecs**

La suite entière, `@long` compris, deux passages sur la base reconstruite (`make js-install` d'abord,
`tests/js/node_modules` étant absent d'un worktree d'agent) :

| Passage | Passés | Échecs | Non lancés | Durée |
|---|---|---|---|---|
| **avant** les corrections de parcours (scénarios T1 seuls) | 62 | **5** | 2 | 22,0 min |
| **après** | **65** | **2** | 2 | 21,6 min |

**Les TROIS qui se corrigent le font avec le checkpoint qu'ils consomment**, et rien d'autre n'a été
touché — zéro ligne de JS de plateau, zéro CSS :

| Parcours | Ce qu'il lisait | Ce qu'il lit |
|---|---|---|
| `session-target.spec.js:57` et `:93` | `CANDIDATES = 4` | **3** — la constante suit le checkpoint `cible-attendue`, et le libellé `« Falling Comet » vise — instruction 1, 3 cibles` avec elle |
| `session-move.spec.js:189` | une passe consignée, celle du CPU sous `pass_focus_always` | **DEUX** passes — celle du CPU (`only_legal_action`, la valeur que la task-115 a posée sur une fenêtre sans alternative) et celle du siège tenu (`decidedBy` **nul**, un humain a répondu lui-même) |

<a id="le-smart-pass-a-perdu-son-plateau-128"></a>
### Le plateau `showdown-smart-pass` a perdu ce qu'il prouvait — renommé `showdown-referme`

C'est le seul endroit où cette task a dû faire plus que suivre un compte, et c'est une **mesure** :
l'état prouvait une **absence** — une fenêtre de la 347 que le siège tenu n'avait jamais vue, donc
UNE seule passe consignée. Le Smart Pass ne tire que si l'offre de ce siège **ne porte que la passe**
(`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#le-smart-pass`), or `Lux Proving Grounds` y tient deux `Stupefy` jouables en
Showdown (347.1) : le siège **est** interrogé, le scénario répond, et le journal porte deux passes.

Le nom est donc changé pour ce que l'état montre — un Showdown **refermé** — plutôt que laissé à
mentir, le parcours affirme ce qui est vrai, et **ce qu'aucun plateau pré-monté ne montre plus** est
nommé à côté de la pile mixte de la task-86 (`src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau`). Le
Smart Pass lui-même n'a pas bougé d'une ligne et reste tenu au moteur
(`RiftboundSeatOfferTest` `#showdown-smart-pass`).

<a id="rouges-restants-128"></a>
### Les DEUX rouges restants — nommés, NON corrigés

Aucun des deux ne porte sur un checkpoint que cette task a déplacé, donc aucun n'est corrigé ici
(T2 point 6). Les deux « non lancés » sont les deux tests qui suivent le second dans son
`describe.serial`.

| Parcours | Plateau | Ce qui échoue, mesuré |
|---|---|---|
| `session-equip.spec.js:142` — *818.1.b — équiper attache le gear et fait MONTER la Might servie* | `equipement-offert`, **inchangé** par cette task et monté vert (126 pas) | après l'activation d'`[Equip]`, `chain.items.length` reste à **1** au lieu de tomber à 0 : le snapshot 137 de la session porte l'item `p0:sfd-205-221:0` (`kind: ability`, `status: pending`), donc le paiement du parcours ne referme plus l'item. Ce que le parcours écrit (`recycleAnOrderRune`, un Power `order`) ne couvre plus le coût, ou une question s'ouvre entre les deux |
| `session-reaction.spec.js:126` — *elle s'annonce : le bandeau, le bouton « Passer », et le sort FINALISÉ* | **aucun** — ce parcours joue une partie neuve (`startGame`, graine 2, `Orn Power Nexus 9 Seals` / `Kayle Champion Deck`) | il échoue dans son `beforeAll`, sur `openWindow()` : après un clic sur « Fin de tour », `[data-resume]` n'apparaît jamais. Le bouton unique porte un autre verbe parce qu'une fenêtre attend le siège — le même motif que les trois scénarios, sur une partie qu'aucun scénario ne décrit |

**Ce que les deux ont en commun avec les trois scénarios réparés** est le motif, jamais le remède :
une carte devenue exécutable ouvre une question là où le parcours attendait un pas de moteur. Les
corriger demande de relire ce que chacun joue, ce qui est un cadrage à part — cette task répare des
**déroulés**, elle n'écrit aucune ligne de parcours au-delà d'un checkpoint qu'elle a déplacé.

<a id="verts-128"></a>
### Les verts

| Contrôle | Résultat |
|---|---|
| `make db-e2e` | **vert** — les huit scénarios montés : 431 / 186 / 146 / 19 / 126 / 17 / 58 / 140 pas |
| `make js` | `js-check` propre, `js-test` **234 tests, 0 échec** |
| `make js-e2e-full` | **65 passés, 2 échecs, 2 non lancés** (21,6 min) — les deux échecs nommés ci-dessus |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/plateau.md#la-pile-a-perdu-son-plateau` — réécrit au présent : la pile à deux
  d'`attaque-cible` est aux séquences **186-190** (une fenêtre et non plus deux, mesuré sur les
  snapshots), et le Smart Pass y rejoint la pile mixte comme propriété qu'aucun plateau pré-monté ne
  montre plus ;
- `.agent/moteur.md` — **une ancre et rien d'autre** : `<a id="le-smart-pass">`, pour que les trois
  textes qui citent ce paragraphe résolvent (`make check-anchors`). Pas un mot de doctrine n'a bougé.

## Hors périmètre — tenu

- **zéro ligne de `src/`** : la mesure a montré trois dérives et aucune régression de moteur, donc le
  ⚖️ n°2 n'a eu aucun occupant et aucune seconde bissection n'a eu lieu ;
- **zéro JS de plateau, zéro CSS** : les quatre fichiers de `tests/js/e2e/` touchés le sont pour
  suivre une mesure de plateau (un compte de candidates, un compte de passes, un nom d'état, deux
  docblocks qui citaient un compte de pas et des rangs de séquence) ;
- **aucune mesure CPU** : aucun coup ne bouge, les scénarios ne changent ni graine ni listes.

## Écart au cadrage — nommé

**Le ⚖️ n°1 demandait que « les réponses légales soient TOUTES essayées et rendent le même état
final ».** Cette épreuve n'a **aucun objet ici** et le dossier le dit plutôt que de la simuler : les
huit gestes insérés sont des **déclinaisons** (`chain:pass_priority`, `showdown:pass_focus`), qui
n'ont qu'une écriture — l'autre réponse de l'offre est de **jouer une carte**, c'est-à-dire un autre
scénario, pas une variante de la même question. Le seul geste de la 85 qui portait un choix a été
**retiré**, la question ayant disparu.

**Le ⚖️ n°3 (point 7) n'est pas une ligne de code et n'a rien à livrer ici** : « `make db-e2e` entre
dans la batterie d'avant-merge » est une consigne de conduite pour les tasks à venir et pour Fable au
merge. Cette task le rejoue, publie son verdict, et c'est tout ce qu'elle peut en faire.
