# Task 128 — trois plateaux pré-montés PÉRIMÉS : `make db-e2e` est rouge sur `main` depuis la task-92, et les parcours navigateur ne tournent plus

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
- `.agent/plateau.md#la-pile-a-perdu-son-plateau` — les piles à deux items d'`attaque-cible`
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
   le compte `js-e2e-full`) ; `.agent/plateau.md#la-pile-a-perdu-son-plateau` réécrit au présent si
   les séquences 209-213 / 229-233 bougent ; `make measures-index`.

## Hors périmètre — nommé

- **toute ligne de `src/`** : une régression de moteur trouvée ici s'arrête au commit nommé
  (⚖️ n°2) ;
- **un scénario qui empile un sort ET une déclenchée** (`#la-pile-a-perdu-son-plateau`) — nommé
  depuis la 86, toujours pas joué ;
- **la mesure CPU** (Lux/Garen 14-16, 17 226) n'a rien à mesurer ici : aucun coup ne bouge.
