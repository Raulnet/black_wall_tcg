# Task 68 — le rouge e2e de la Legend : `capacite-offerte` n'offre plus rien, et le moteur a raison

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, PREMIÈRE task du plan 7 — affectée à OPUS** (`opus-moteur`, effort medium).
Une task de **diagnostic borné** : on répare ce qui est cassé, on ne réécrit rien. **Zéro
`src/Plugin/Riftbound/Game/`, zéro `.agent/`, zéro JS.** Son seul ⚖️ est tranché par Fable, parce
que c'est la règle qui le tranche.

## Le fait

`make js-e2e` est rouge sur `main` depuis le 2026-08-30, et personne n'en est propriétaire. Deux
tests de `tests/js/e2e/session-activate.spec.js` échouent :

- `:58` — « *377 — le clic droit ouvre le menu d'un Legend, et « Activer » y est offert* » :
  `legend.gestures` rend `[]` là où la 377 est attendue ;
- `:92` — « *377 → 444 → 309.1.a — le cycle entier* », qui en dépend, arrêté par un `locator.click`
  en délai d'attente de cinq minutes.

**Ils étaient verts à la task-32** (2026-08-25, qui les a écrits avec le scénario), **rouges à la
task-60** (`05de50a`, rejoué par la task-61 § « 2 rouges sur 68 », avec `src/` remis à ce commit :
même tableau vide), et les tasks 64 et 65 les ont reproduits dans leur worktree sans les
instruire. Aucune task entre la 32 et la 60 n'a rejoué le e2e en le disant.

**La cause est datée, et ce n'est pas un défaut du moteur.** Le commit `a4755c4` (task-44 T1,
2026-08-30) a donné un producteur à la **402.3** :

```
402.3. If legal options are not available for an Activated Ability, it is not legal to activate it.
```

`RiftboundTargetChoice::satisfiableAbility()` (`:495-513`) refuse désormais d'**offrir** une
activation dont une exigence de cible n'a aucune candidate. Or la Legend du scénario est
`Lee Sin, Blind Monk` (`ogn-257-298`), dont la capacité est « *[1], exhaust: **Buff a friendly
unit*** » — une cible `unit` `friendly`. Le scénario `capacite-offerte` (`tests/js/e2e/scenarios/
capacite-offerte.json` : graine 32001, `Lee Sin Champion Deck` / `Garen Proving Grounds`, 40 pas,
`declared:none`, 400 pas → tour 2, Main Phase) laisse le siège 0 **sans aucune unité sur le Board**.
Avant la 44, l'activation était offerte et aurait planté au ciblage ; depuis, elle n'est pas
offerte, ce qui est **exactement la règle**. Le test, lui, affirme encore l'état d'avant.

## Ce qui existe, `fichier:ligne`

- `tests/js/e2e/session-activate.spec.js:52-56` — `STATE = 'capacite-offerte'`, `LEGEND =
  'p0:ogn-257-298:0'` ; `:66-71` l'assertion `toContainEqual({kind: 'activate', rule: '377',
  unavailable: null, abilityIndex: 0})` ; cinq tests au total, les trois autres passent ;
- `tests/js/e2e/scenarios/capacite-offerte.json` — le script à trois pas et son `checkpoint`
  (`lifecycle`, `awaiting.kind`, `awaiting.seat`) ;
- `tests/js/e2e/scenarios/equipement-offert.json` — le **modèle** : même ouverture, puis trois
  tours passés (`pass` + 400 pas), quatre `add:exhaust:` et un `play:p0:sfd-156-221:0:base`, pour
  qu'une unité amie soit sur le Board avant le `checkpoint`. C'est la forme exacte qu'il faut ici ;
- `src/Core/Session/Stage/ScenarioStager.php:94-106` — les trois clefs de script (`advance`, `act`,
  `checkpoint`) ; `:237-253` un `act` est `{seat, action}` et passe par le **même** `apply()` que
  `POST /action` — donc un scénario ne peut rien faire qu'un joueur ne pourrait pas ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTargetChoice.php:495-513` —
  `satisfiableAbility()`, la garde d'offre de la 402.3 (`src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#la-402-3-avait-un-trou`) ;
- `docs/tasks/task-32-plateau-activer-equiper.md:64-66` — ce que le scénario devait produire :
  « *une carte dont une capacité à coût `exhaust:self` est offerte* » ; `:240` il comptait 20 pas ;
- `docs/tasks/task-61-hunt-quick-draw-vision.md:396-410` — le rejeu contradictoire à `05de50a`, et
  la vérification que les seize cartes basculées par la 61 n'étaient dans aucune des deux listes.
- `src/Plugin/Riftbound/Resources/Decks/lee_sin_champion_deck.txt` — la liste : `Stalwart Poro`,
  `Wielder of Water`, `Pit Rookie`, `First Mate`… sont des unités.

## Spécification — deux tranches, un commit chacune

### T1 — le scénario produit l'état que le test décrit

1. **⚖️ n°1 — ce qui change. Tranché par Fable : le SCÉNARIO, ni l'assertion ni la garde.** Le
   moteur applique la 402.3, donc affirmer qu'une activation sans cible est offerte serait faux ;
   et remplacer l'assertion par « `gestures` est vide » ne testerait plus rien de l'activation. Le
   test dit « *une capacité est offerte* » : c'est l'état qui doit le rendre vrai.
2. **Mesurer d'abord** : `make db-e2e` puis `app:e2e:stage` sur ce seul scénario ; lire l'état au
   `checkpoint` — la main du siège 0, ses runes, son Board, l'offre servie (`gestures` de la
   Legend, et le `unplayable` de chaque carte de main). Publier ce que le siège peut jouer à ce
   moment. **Ne pas deviner la main** : la graine décide, on la lit.
3. **Étendre le script** sur le modèle d'`equipement-offert.json` : taper les runes qu'il faut
   (`add:exhaust:`), jouer **une unité** de la main en base (`play:{instance}:base`), laisser
   `advance` finir le pas, et poser le `checkpoint` sur une Main Phase où la Legend est prête et
   une unité amie est sur le Board. **Garder la graine 32001 si la main le permet** ; si aucune
   unité n'est jouable au tour 2, passer un tour comme le modèle le fait (`pass` + 400 pas) plutôt
   que changer de graine — changer la graine change tout ce que le scénario a déjà mesuré.
4. Le `checkpoint.expect` gagne ce qu'il sait exprimer de la précondition (le vocabulaire des
   `expect` est celui de `ScenarioStager::checkpoint()` `#checkpoint` — ne pas l'étendre pour ça).

### T2 — le test dit sa précondition, et le rouge ne peut plus revenir muet

5. **Le spec affirme sa précondition avant l'assertion** : « *le siège 0 contrôle au moins une
   unité sur le Board* », lue dans la projection (`seats[0].base` ou `battlefields[].units`). Un
   scénario qui redeviendrait périmé rougira sur **cette** ligne, avec un message qui nomme la
   cause, au lieu de rendre un tableau vide que trois tasks relaient sans comprendre.
6. Rejouer les **cinq** tests du spec, puis `make js-e2e` entier (le geste de boucle, `@long`
   exclu) : attendu **68 verts, 0 rouge**. Rejouer `make js-e2e-full` une fois — c'est le signal
   d'avant-merge, et personne ne l'a rejoué depuis la 60.

### Mesures de fin

`make db-e2e` (le nombre de pas du plateau, 20 → N), `make js-e2e` (66/2 → 68/0), `make js`
inchangé (234), `make test` inchangé (2 432 — aucun PHP ne bouge, sauf si le point 4 demande une
clef d'`expect` : alors le dire). Ce dossier : l'état lu au point 2, la main à la graine, ce que le
script fait de plus, et la **date** : rouge du 2026-08-30 au jour du merge. Une ligne dans
`docs/tasks/task-44-activations-dans-le-score.md` (ou son nom réel) sous « Mesures » : « la 402.3 a
rendu `capacite-offerte` périmé, réparé par la task-68 » — le dossier qui a causé un rouge doit
pouvoir le dire.

## Hors périmètre — nommé

Toute ligne de `src/Plugin/Riftbound/Game/` et de `src/Plugin/Riftbound/Service/` (la garde est
juste) ; les autres scénarios (les sept sont verts) ; `public/js/` ; la question « pourquoi le
e2e n'est pas rejoué à chaque task » — c'est une ligne du `CLAUDE.md` racine (`make js-e2e` est le
geste de boucle) et le prompt de l'agent la porte désormais.

---

## Livrée — 2026-09-05

Deux tranches, un commit chacune, **zéro ligne de `src/`, de `.agent/` et de `public/js/`** : le
seul PHP touché de tout le dossier est… aucun. Le périmètre a tenu.

<a id="letat-lu-au-checkpoint"></a>
### T1 point 2 — ce que la graine 32001 donnait RÉELLEMENT au checkpoint

Mesuré avant d'écrire une ligne, sur la projection servie (`GET /state`) au checkpoint d'hier —
tour 2, Main Phase, siège 0, `awaiting: {kind: discretionary, seat: 0, rule: 410.1}` :

| Ce qui a été lu | Valeur |
|---|---|
| `seats.0.legend.gestures` | **`[]`** — la 402.3 refuse, et c'est le rouge |
| `seats.0.permanents` | **`[]`** — aucun permanent en Base |
| `battlefields[].units` | `[[], []]` — **aucune unité, des deux côtés** |
| `seats.0.runes` | 3, **toutes prêtes** (`Body`, `Calm`, `Body`) |
| `seats.0.energy` | `0` |

**La main — cinq cartes, toutes des unités, et AUCUNE jouable** (« *ne pas deviner la main : la
graine décide, on la lit* ») :

| Instance | Carte | Coût | `unplayable.reason` / `detail` |
|---|---|---|---|
| `p0:ogn-147-298:0` | `Wildclaw Shaman` | 4 | `unsupported_node` / `cost_gated` |
| `p0:ogn-147-298:1` | `Wildclaw Shaman` | 4 | `unsupported_node` / `cost_gated` |
| `p0:ogn-137-298:0` | `Stormclaw Ursine` | 7 | `unsupported_field` / `channel.target` |
| `p0:ogn-137-298:1` | `Stormclaw Ursine` | 7 | `unsupported_field` / `channel.target` |
| `p0:ogn-065-298:1` | `Wizened Elder` | 4 | `unsupported_ability` / `static:condition:named:is_buffed` |

**Les cinq sont `layer: not_executable` (340.1)**, et c'est le renseignement qui décide de la
tranche : cette couche **ne s'ouvre pas pendant la partie** (`src/Plugin/Riftbound/.agent/plateau.md#pourquoi-pas-jouable`
— « *`not_executable` ne s'ouvrira pas pendant la partie* »). Il n'y avait donc pas de « taper deux
runes et poser une unité » possible au tour 2 : il fallait **piocher**, exactement comme
`equipement-offert.json` le fait avec ses trois tours passés.

### T1 point 3 — ce que le script fait de plus, et pourquoi le tour 12

Cinq `pass` + `advance` de plus, puis deux `add:exhaust:` et un `play:…:base`. Le tour retenu est
**mesuré**, pas choisi — la première unité jouable apparaît par la pioche :

| tour | runes prêtes | première unité jouable |
|---|---|---|
| 2 | 3 | aucune |
| 4 | 5 | aucune |
| 6 | 7 | aucune (`Mountain Drake` piochée, `cost_not_payable`) |
| 8 | 9 | `Mountain Drake` — **9 Energy** |
| 10 | 11 | idem |
| **12** | **12** | **`Stalwart Poro` — 2 Energy** |

**Le tour 8 est écarté sur un chiffre** : `Mountain Drake` coûte les neuf runes disponibles, et il
n'en resterait **aucune** pour le `[1]` de la capacité — l'attente `pay` du parcours du cycle
(`:92`) n'aurait plus rien à taper, et la 402.3 n'est pas le seul mur. `Stalwart Poro` en laisse
**dix**, et le pool retombe à **0** après paiement, ce qui garde la question ouverte (« *une
question à réponse unique ne se pose pas* » — un pool qui couvre déjà supprimerait l'attente `pay`).

**La graine 32001 est GARDÉE**, comme le cadrage l'exigeait.

L'état produit, vérifié par le `checkpoint.expect` lui-même (aucune clef d'`expect` ajoutée au
vocabulaire de `ScenarioStager::checkpoint()`) :

```
awaiting {kind: discretionary, seat: 0}   state.closed false   chain.items []
seats.0.permanents.0  p0:ogn-052-298:2  Stalwart Poro
seats.0.energy        0                 runes prêtes 10
seats.0.legend.gestures.0  {kind: activate, rule: 377, abilityIndex: 0, unavailable: null}
```

<a id="la-main-recouvrait-la-rune"></a>
### ⚠️ Ce que la tranche a trouvé en passant : neuf cartes en main cachent la rangée de runes

Le plateau du tour 12 tient **neuf** cartes là où celui du tour 2 en tenait cinq, et Chromium a
nommé l'intercepteur lui-même pendant cinq minutes — « *`<img alt="ogn-065-298">` from `<div
data-hand="p1">` subtree intercepts pointer events* ». **Ce n'est pas un défaut** : `.rb-bd-hand`
est à `pointer-events: none` au repos et ce sont les **cartes** qui le remettent à `auto`, donc une
main pleine masque réellement ce qu'elle recouvre.

**F9 est la réponse écrite** (`src/Plugin/Riftbound/.agent/plateau.md#touches` : « *F9 sert à ATTEINDRE un geste, pas
seulement à dégager la vue* … *sans elle un joueur dont la main est pleine ne peut pas recycler la
rune que son propre coût lui demande* »), et `session-equip.spec.js`
`#f9-sert-enfin-a-quelque-chose` l'employait **déjà** pour ce motif exact. Les deux parcours qui
cliquent une rune reprennent son geste, son scoping `[data-runes="p1"]` et sa remise en place. La
prédiction de `.agent/plateau.md` s'est donc vérifiée une **seconde** fois, sur un autre parcours.

### T2 — la précondition affirmée

`friendlyUnits()` lit les **deux** zones — la Base (107.2) et les Battlefields occupés (107.1.d) :
le scénario pose son unité en Base, mais la règle dit « *friendly unit* » et pas « *unit in your
base* », donc l'assertion ne doit pas dépendre du **où**. Elle est lue **avant** les deux assertions
qui en dépendent (`:58` et `:92`), avec un message qui nomme la 402.3 et demande si le scénario est
encore celui que le parcours réclame.

<a id="mesures-de-fin"></a>
## Mesures de fin

| Mesure | Avant (main `33a4888`) | Après | Écart |
|---|---|---|---|
| `capacite-offerte`, pas du plateau | **20** | **166** | +146 |
| `make js-e2e` (boucle, `@long` exclu) | **66 verts / 2 rouges** | **68 verts / 0 rouge** | +2 |
| `make js-e2e-full` (signal d'avant-merge) | non rejoué depuis la task-60 | **69 verts / 0 rouge** | — |
| `session-activate.spec.js` seul | 3 verts, 2 timeouts de 5 min (**10,4 min**) | **5 verts en 14 s** | −10 min |
| `make test` | 2 432 | **2 432** | **0** — aucun PHP touché |
| `make js` | 234 | **234** | **0** |
| Les 7 autres scénarios | verts | verts | **0** |

**Durée du rouge : du 2026-08-30 (`a4755c4`, task-44 T1) au 2026-09-05** — six jours, trois tasks
(60, 64, 65) qui l'ont reproduit sans l'instruire.

**Aucune clef d'`expect` n'a été ajoutée** au vocabulaire de `ScenarioStager::checkpoint()` (point 4
du cadrage), donc `make test` ne pouvait pas bouger et n'a pas bougé.

`riftbound:effects:coverage` a été relevé de part et d'autre et **ne bouge pas d'une carte** — ce
qui est la conclusion attendue quand aucune ligne de `src/` ne change, et le relevé est publié quand
même parce qu'un écart nul est un résultat :

> 1180 cartes du corpus : **39 jouables avec effet, 215 exécutables sans effet, 926 refusées** —
> dont 7 exécutables parce qu'un déclencheur est inerte.

<a id="un-rouge-denvironnement-a-ne-pas-confondre"></a>
**⚠️ UN ROUGE D'ENVIRONNEMENT, nommé pour qu'on ne le relise pas comme le nôtre.** Le premier
`make test` de ce worktree a rendu `Tests: 2432, Errors: 1` sur
`HomeConsoleTest::test_the_engine_line_lands_on_the_table_that_breaks_it_down` (« *The current node
list is empty* »). Ce n'est **pas** un effet de cette task — elle ne touche aucun PHP : la console
d'accueil **lit une mesure et n'en recalcule jamais une**, donc la ligne de santé du moteur est
absente tant que `var/effects-coverage-run.json` n'existe pas, et un worktree neuf ne l'a pas.
`make effects-coverage` écrit le journal, et les cinq tests du fichier repassent au vert (`OK (5
tests, 41 assertions)`), le passage complet ensuite à **2 432, OK**. À rejouer dans cet ordre dans
tout worktree neuf.

### Commandes à rejouer

```bash
# Dans un worktree neuf, l'ordre qui rend une base juste :
php bin/console riftbound:ast:generate
php bin/console riftbound:index:build          # sans lui, 15 DeckChainsControllerTest rougissent
make effects-coverage                          # sans lui, HomeConsoleTest rougit (voir ci-dessus)
make db-test

make db-e2e                                    # capacite-offerte : 166 pas, checkpoint vert
make js-e2e ARGS=e2e/session-activate.spec.js  # 5 verts en ~14 s
make js-e2e                                    # 68 verts, 0 rouge
make js-e2e-full                               # 69 verts, 0 rouge
make test                                      # 2 432, inchangé
make js                                        # 234, inchangé
```

## Hors périmètre — tenu

`src/Plugin/Riftbound/Game/` et `src/Plugin/Riftbound/Service/` (la garde de la 402.3 est juste et
n'a pas été touchée), les sept autres scénarios, `public/js/`, `.agent/`. **La question « pourquoi
le e2e n'est pas rejoué à chaque task » reste hors périmètre** — la ligne du `CLAUDE.md` racine et
le prompt de l'agent la portent désormais.
