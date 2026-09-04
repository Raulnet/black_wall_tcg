# Task 68 — le rouge e2e de la Legend : `capacite-offerte` n'offre plus rien, et le moteur a raison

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
  `satisfiableAbility()`, la garde d'offre de la 402.3 (`.agent/moteur.md#la-402-3-avait-un-trou`) ;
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
