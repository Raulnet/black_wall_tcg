# Task 202 — Endless Riches : le passage obligé vers le Trash

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 23 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-08**, task dédiée décidée par Raulnet le 2026-10-07 (« si Endless Riches est trop complexe, on
peut la faire en task dédiée ») et jugée telle par la 194 au relevé d'entrée. Son cadrage est celui que la 194 a écrit
([`#endless-riches-194`](task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#endless-riches-194)) ; ce dossier le reprend
tel quel, en lui donnant son numéro, sa base et sa mesure. Part au merge de la 200 et **avant la 201**, qui ferme VEN.
Règles du plan inchangées : code générique, numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée
refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro
ligne de JS, `riftbound:playbook:derive` rejoué en T5.

## Le fait

| Carte | Rang | Refus | Listes |
|---|---|---|---|
| Endless Riches (`ven-022-166`) | 22 | `targeting_effect` `banish:determiner:all` (tenu par `VendettaRanksTwoToTwentyNineTest`) | Endless Jinx, Endless Riches Jinx |

> *When you play this, banish your hand and trash, then [Burn 7]. / Skip your Draw Phase. / You may play cards from
> your trash. / If a card would go to your trash from anywhere other than your Main Deck, banish it instead.*

**La grammaire écrit déjà les quatre textes** (relu sur l'artefact par la 194) : un `card_played` sur soi à trois pas,
un `replacement` sur `draw_phase_started` vers `no_effect`, une `static` `optional` `play` depuis le Trash, un
`replacement` sur `entered_trash` hors `is_coming_from_main_deck` vers `banish`. **Tout le travail est au moteur**, et
la carte n'est VRAIE qu'avec ses quatre textes : trois sur quatre n'est pas une option (le combo repose sur le
quatrième).

## Les quatre pièces (la 194, mot pour mot ; les règles à relire)

1. **Bannir une population ENTIÈRE de zone** (427.1, 427.5) — `banish:determiner:all` sur la main puis le Trash du
   contrôleur. Le Banish par zone existe pour une population typée (193, `#bannir-depuis-une-zone`) ; il manque le
   déterminant `all` sans type, sur deux zones successives. Une tranche courte.
2. **Skip your Draw Phase** (443.1, 443.2, 443.2.a, 443.4, 315.4) — aucun `draw_phase_started` n'est crié ; la Draw
   Phase est la tâche `TurnTaskId::DrawCard` (`RiftboundTurnEngine::carryOut()`, 315.4.b). Un Skip est un
   **Replacement de procédure** : la tâche est remplacée par rien, et ce qui se déclencherait dessus ne se déclenche
   pas (443.2.a). **La 195 a écrit `ProcedureReplacement`** (Sandstone Chimera sur la Channel Phase, Otterpus sur le
   Score) : le Skip s'y range, relu au moment de la tâche, jamais une tâche retirée de la file. Une tranche.
3. **Jouer depuis le Trash au coût imprimé** (419.1.a, 366.1) — l'origine Trash existe pour des coûts ALTERNATIFS
   (`AlternatePlayCost::Flow`, `::Legion`, `RiftboundPlayableCards::fromTrash()`), clefée par la valeur de coût ; il
   faut une origine à **coût imprimé** ouverte par une passive du Board pour TOUTES les cartes du Trash du contrôleur
   (unités avec leur Location, gears, sorts), une valeur d'`AlternatePlayCost` de plus (la relecture LÈVE sur une valeur
   inconnue : **un schéma**), l'offre et la reprise (`PlayCard::originZone()`, 444.2.a). Une tranche avec son schéma.
4. **Le passage obligé « vers le Trash »** (369.1, 370.1.b) — toute carte qui irait au Trash d'ailleurs que du Main
   Deck est bannie, tant que la source est sur le Board. Les sites relevés par la 194 au `grep` :
   - `ZoneTransfer::into()` — le point de passage de `Discard` (422), `Kill` (428), `Burn` (440 — depuis le deck :
     EXCLU par la carte) et `PlaceInZone` (destination Trash) ;
   - `LeaveChain::leave()` — un sort qui a résolu (359.3.d) et un sort contré (425.1.a.1) — qui pose la carte lui-même ;
   - `Cleanup` (le retrait des cartes cachées, 466.5.c) — qui pose la carte lui-même.

   Le remplacement vit en **UN point** (la stance de `RevealFromDeck`, 189, et de `ZoneTransfer`) : les deux sites qui
   contournent `ZoneTransfer` y passent d'abord, puis le Replacement est lu là, avec l'origine (« *anywhere other than
   your Main Deck* ») et le propriétaire (« *your trash* »). Les cris `entered_trash` / `left_board` restent justes (une
   carte bannie n'entre pas au Trash). **La seule pièce qui touche des sites que toutes les parties traversent** : la
   remesure CPU complète est obligatoire. Relever au lancement si d'autres sites posent une carte au Trash sans
   `ZoneTransfer` (le `grep` de la 194 date du 2026-10-08 ; les 195 → 200 ont pu en ajouter).

**Deux Endless Riches** sur le Board : la 372 (deux Replacements sur un même événement, un seul contrôleur — aucune
question d'ordre, le nommer, comme la 189 pour deux Void Hatchlings).

## Ce qui existe (fichiers)

- `Banish` (427), `TargetZone::Banishment` et `$banishedBySource` (193), `#bannir-depuis-une-zone` ;
- `ProcedureReplacement`, `ProcedureReplacements`, `ProcedureReplacementShape` (195) ; `RiftboundTurnEngine::carryOut()` ;
- `AlternatePlayCost` (`Flow` 198, `Legion` 179), `RiftboundPlayableCards::fromTrash()`, `PlayCard::originZone()`,
  `withDesignatedOrigin()` (198) ;
- `ZoneTransfer::into()`, `LeaveChain::leave()`, `Cleanup`, `RevealFromDeck` (189 : le passage obligé modèle) ;
- `Burn` (440), `RiftboundTriggerDetector`, `GameEvent` (`entered_trash`, `left_board`).

## Tranches

- **T1 — le passage obligé vers le Trash** (pièce 4) : `LeaveChain::leave()` et `Cleanup` passent par `ZoneTransfer`,
  aucun comportement ne change (Lux / Garen identique graine par graine, série de référence) ; puis le Replacement lu
  en ce point. C'est la tranche qui porte le risque : elle s'écrit et se mesure AVANT les trois autres.
- **T2 — le Skip et le Banish de zone** (pièces 2 et 1) : `ProcedureReplacement` sur `TurnTaskId::DrawCard` ;
  `banish:determiner:all`.
- **T3 — l'origine de jeu au coût imprimé** (pièce 3), schéma d'état et ADR.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » graine par graine : Lux
  Proving Grounds / Garen Proving Grounds (identique attendu, série de référence), **`Endless Jinx` / Garen et
  `Endless Riches Jinx` / Garen** (la paire qui bouge le plus — combien de parties posent Endless Riches, combien de
  cartes jouées depuis le Trash, combien bannies par le passage obligé, lu au journal), plus **trois paires qui ne
  jouent PAS la carte** (Vex Champion Deck, Shen Champion Deck, Baron Do Mf Things contre Garen) pour prouver que le
  passage obligé ne déplace rien ailleurs ; 0 gel.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent, playbooks (Endless Jinx et Endless
  Riches Jinx re-dérivés : leurs chaînes changent) ; le relevé de VEN restant pour la 201.

## Sortie attendue

−1 VEN (une impression). Schéma d'état attendu (l'origine de jeu au coût imprimé) — un numéro, un ADR. Aucun ⚖️ :
chaque pièce suit une règle lue.

## Livrée

Worktree `agent-ade6ded398c24555a` (branche `worktree-agent-ade6ded398c24555a`), **opus-moteur**, 2026-10-08, sur `main`
`27900a84` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `27900a84` avant toute chose).
**`Endless Riches` entre, VRAIE, avec ses quatre textes : VEN refusées 20 → 19** ; couverture 232 / 974 / 132 → **232 /
975 / 131** ([`#couverture-202`](#couverture-202)). **Schéma d'état 1.89 sous l'[ADR 0127](../adr/0127-schema-1-89-jouer-depuis-le-trash-au-cout-imprime.md)**
(le prochain ADR est **0128**) ; CardAst reste **2.175** (aucune grammaire ne bouge). Aucun ⚖️.

- **T1 — le passage obligé vers le Trash** (pièce 4), en deux commits.
  - `9451ae79` : `LeaveChain` (359.3.d, 425.1.a.1) et le retrait des cartes cachées du `Cleanup` (466.5.c) passent par
    `ZoneTransfer::into()`, sans aucun changement de comportement — Lux / Garen rejoué graine par graine, IDENTIQUE à la
    série de référence ([`#cpu-202`](#cpu-202)).
  - `99e30eb4` : « *If a card would go to your trash from anywhere other than your Main Deck, banish it instead* » (369.1,
    370.1.b, 370.1.c, 370.4) se lit en ce seul point (`ZoneTransfer` `#vers-le-trash`) : `TrashReplacement` (les origines
    écartées) lu par `TrashReplacementShape`, partagé par le compilateur et `PrintedCharacteristics::trashReplacements()` ;
    la source est un objet du Board que le PROPRIÉTAIRE de la carte contrôle (127.1), elle-même comprise quand elle part
    (370.4) ; la carte va au Bannissement de son propriétaire, `banish` est crié, `banishedBy` noté (427.3), `left_board`
    reste crié. **Un appelant qui passe un autre Trash que celui du propriétaire LÈVE** (la stance de `RevealFromDeck`), et
    `ZoneTransferTest` tient le `grep` : aucun `->trash->add(` ni `moveTo(ZoneId::Trash)` ailleurs dans `Game/`.
    Re-mesuré : Lux / Garen identique.
- **T2 — le Skip et le Banish de zone** (`f3aa3c2a`, pièces 2 et 1). « *Skip your Draw Phase* » est une
  `ProcedureReplacement` (`ReplacedProcedure::DrawPhase`, montant 0, `controllerOnly`) lue par `ProcedureReplacementShape`
  (une ligne par procédure sautable : `draw_phase_started` → `no_effect`) et relue à la tâche
  (`ProcedureReplacements::skipsDrawPhase()`, `RiftboundTurnEngine` `#la-pioche-sautee`, 443.2 / 443.2.a / 315.4.b) — la tâche
  reste dans la file, ni pioche ni Burn Out. « *banish your hand and trash* » : le déterminant `all` sans filtre avec une
  zone d'origine est la population entière de la zone, relue en `each` (`RiftboundEffectCompiler` `#toute-la-zone`, 427.1,
  427.5) ; la main du contrôleur devient une origine du Banish sous cette seule marque.
- **T3 — l'origine de jeu au coût imprimé** (`d6e72d8d`, pièce 3). « *You may play cards from your trash* » :
  `OptionalPlayShape::opensTrashToPlay()` (`#le-trash-ouvert`), `RiftboundEffectCompiler::opensTrashToPlay()`,
  `RiftboundPlayableCards::permittedCostOf()` — chaque carte du Trash du siège est offerte pour son coût IMPRIMÉ (la 356
  dessus) tant qu'un objet du Board qu'il contrôle porte la permission (419.1.a, 366.1) ; l'item porte
  `AlternatePlayCost::TrashPermission` (**schéma 1.89**, ADR 0127), ne bannit rien par lui-même ; la reprise est celle de
  toute origine Trash (`PlayCard::originZone()`).
- **T4 — la mesure** ([`#cpu-202`](#cpu-202)), et le gel qu'elle a trouvé (`598698a3`, écart n°6). **T5 — la
  documentation**, [le relevé de VEN restant](#releve-ven-202) pour la 201.

<a id="ecarts-202"></a>
### Écarts au cadrage, nommés

1. **Le Replacement remplace l'ARRIVÉE au Trash, pas la Game Action qui la produisait.** « *If a card would go to your
   trash … banish it instead* » : l'événement remplacé (370.1.b) est l'arrivée ; une défausse reste criée
   `card_discarded` (422.1.b), un Kill reste annoncé `permanent_killed`, et le Bannissement qui remplace est crié en plus.
   La lecture inverse (370.1.a.1 : la défausse ENTIÈRE remplacée, donc aucun « *when you discard* ») couperait le
   déclencheur de `Jinx, Rebel` dans les deux listes qui jouent la carte ; elle est nommée ici, pas tranchée en silence.
   **La 808.1.d.1 n'est pas appliquée** : un `[Deathknell]` d'une unité bannie au lieu du Trash n'est pas retiré de la
   Chain — **zéro occupant** dans les deux listes Endless (aucune capacité qui écoute sa propre mort).
2. **T1 en deux commits** (le passage, puis le Replacement), chacun suivi de Lux / Garen rejoué : la tranche qui porte le
   risque est mesurée avant la suivante, comme le cadrage le demande.
3. **Un retour arrière ne passe pas par `ZoneTransfer`** : la reprise d'un acte de jeu (444.2.a → 358.5,
   `PlayCard::withdraw()`) remet la carte à son origine, Trash compris, et ce n'est pas un événement « *would go to your
   trash* » mais un acte défait. Le `grep` de `ZoneTransferTest` ne le voit pas (`moveTo($origin)`).
4. **Le Bannissement d'un `[Flow]` en sortie de Chain (829.1.b.1) ne crie toujours pas `banish`**, alors que le
   Bannissement qui remplace l'arrivée au Trash le crie : asymétrie antérieure à la task, non touchée.
5. **Un geste par carte du Trash** : une carte qui porte son propre coût depuis le Trash (`[Flow]`, Legion) reste offerte
   pour lui, jamais aussi pour l'imprimé sous la permission.
6. **Le gel trouvé par la mesure** (`Endless Jinx`, graine 3, `Rule 358.2`) : `Rhasa the Sunderer` jouée depuis le Trash
   se comptait elle-même dans « *for each card in your trash* » à l'offre, pas au paiement (la carte est déjà sur la
   Chain, 354 → 356). `CostResolver::countedInTrash()` écarte la carte dont le coût se calcule — sans effet hors du Trash.
7. **« *your trash* » se lit sur le PROPRIÉTAIRE** (127.1, 359.3.d) : la grammaire écrit `controller: friendly` sur la
   carte de l'événement ; une carte d'un autre propriétaire qui irait au Trash de celui-ci n'existe pas dans ce moteur.
8. **Deux `Endless Riches`** (372) : la première trouvée s'applique, la seconde n'a plus d'événement (370.2) — aucune
   question d'ordre, un seul contrôleur.
9. **Les numéros relus** : 108.2.b, 127.1, 315.4, 315.4.b, 354, 356, 358.5, 359.3.d, 366.1, 369.1, 370.1.a, 370.1.a.1,
   370.1.b, 370.1.c, 370.2, 370.4, 372, 419.1.a, 422.1, 422.1.b, 425.1.a.1, 427.1, 427.2, 427.3, 427.5, 428.1, 428.2,
   440.1, 443.1, 443.1.a, 443.2, 443.2.a, 443.4, 444.2.a, 466.5.c, 808.1.d, 808.1.d.1. Aucun numéro du cadrage n'est
   faux ; 179, 189, 193, 194, 195, 198 sont des numéros de TASK. Le règlement lui-même renvoie la 443.1.a.1 et la 443.4 à
   une « *rule 367. Replacement Effects* » qui est la 369 — nommé, non corrigé (le document est la source).
10. **`riftbound:playbook:derive` ne change aucun playbook** (37 decks, 0 écrit, 25 inchangés, 12 sans chaîne) : le
    cadrage attendait que les chaînes des deux listes Endless bougent ; le dériveur lit l'index d'interactions, que
    l'exécutabilité ne touche pas.
11. **« bannies par le passage obligé » est lu sur les snapshots**, pas sur un cri (les événements ne sont pas stockés) :
    une carte qui entre au Bannissement marquée par `Endless Riches` est comptée « par l'effet de jeu » quand une carte du
    Trash y entre au même pas (le Play Effect vide la main ET le Trash), « par le passage » sinon.
12. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="mesures"></a>
## Mesures

<a id="releve-202"></a>
### Le relevé d'entrée — `main` `27900a84`, avant toute ligne de code

`make effects-coverage` : **232 / 974 / 132** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 38 / 179 / 20**. `Endless Riches`
refusée sous **`targeting_effect` `banish:determiner:all`** (le nom du cadrage).

**Le `grep` des sites qui posent une carte au Trash** (`->trash->add(`, `moveTo(ZoneId::Trash)`, `ZoneId::Trash` passé à
`ZoneTransfer`) — le même que la 194, aucun site ajouté par les 195 → 200 :

| Site | Comment | Règle |
|---|---|---|
| `Discard::fromHand()` | `ZoneTransfer::into()` | 422.1 |
| `Kill::toTrash()` | `ZoneTransfer::into()` | 428.2 |
| `Burn` | `ZoneTransfer::into()` (depuis le Main Deck : exclu par la carte) | 440.1 |
| `PlaceInZone` (destination Trash, dont le reste d'un lot de la 200) | `ZoneTransfer::into()` | 124 |
| `LeaveChain::perform()` | **à la main** (`moveTo` + `add`) | 359.3.d, 425.1.a.1 |
| `Cleanup::recallMisplaced()` (les cartes cachées) | **à la main** | 466.5.c |
| `PlayCard::withdraw()` (la reprise, vers l'origine) | à la main — un acte défait, pas une arrivée (écart n°3) | 358.5 |

<a id="couverture-202"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`27900a84`) | 232 | 974 | 132 |
| après | 232 | **975** | **131** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 38 / 179 / 20 | **38 / 180 / 19** |

Comparaison carte à carte des deux `var/set-coverage.json` : **1 ligne change**, `Endless Riches` (refusée → exécutable sans
effet de résolution : un gear, ses textes sont un déclencheur et trois passives). Après T2 seule, la même carte passait de
`banish:determiner:all` à `static:optional:from:trash`, aucune autre ligne. Aucun artefact CardAst ne change (CardAst 2.175).

<a id="cpu-202"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `598698a3`, « avant » REJOUÉ dans le worktree sur le code de `27900a84` (`git checkout 27900a84 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`, `cache:clear --no-debug`, 232 / 974 / 132
relu, puis `git checkout HEAD -- …`, 232 / 975 / 131 relu), tout commité, base de dev de la stack du worktree, la paire
contre `Garen Proving Grounds`. Les graines déplacées sont celles dont le nombre de demi-tours diffère. Les comptes du
journal (siège 0, `session_decisions.detail.origin` des gestes acceptés ; snapshots pour le Board et le Bannissement)
sont faits par `var/measure-pair.sh` (non suivi).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique, aussi après `9451ae79` et après `99e30eb4` | aucune carte de la task |
| Endless Jinx | 8-22, 20 419, 1 116 | **10-20, 20 310, 1 120** | 9 : 6, 7, 17, 18, 19, 24, 26, 28, 29 | `Endless Riches` sur le Board dans **24** parties sur 30 (toutes les graines déplacées) ; **100** cartes jouées depuis le Trash (1 avant) ; **275** cartes bannies par son Play Effect, **229** par le passage obligé |
| Endless Riches Jinx | 2-28, 19 885, 1 257 | **2-28, 18 354, 1 204** | 22 : 2, 3, 5-8, 10, 13, 15-27, 29 | `Endless Riches` sur le Board dans **28** parties (toutes les graines déplacées) ; **102** cartes jouées depuis le Trash (0 avant) ; **591** bannies par son Play Effect, **229** par le passage obligé |
| Vex Champion Deck | 2-28, 15 563, 892 | **2-28, 15 563, 892** | aucune | ne joue pas la carte |
| Shen Champion Deck | 8-22, 17 225, 988 | **8-22, 17 225, 988** | aucune (49 jeux depuis le Trash, ses `[Flow]`, inchangés) | ne joue pas la carte |
| Baron Do Mf Things | 29-1, 22 342, 974 | **29-1, 22 342, 974** | aucune | ne joue pas la carte |

**Toute graine déplacée a posé `Endless Riches`** (31 sur 31). **0 gel sur 180 parties retenues** (« Terminées 30/30 » et
« sans gagnant : 0 » partout) — après le correctif `598698a3` : la première passe « après » avait gelé `Endless Jinx` à la
graine 3 (`Rule 358.2`, écart n°6), rejouée par `--seed=3` puis entière.

<a id="gardes-202"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 276 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 263 à l'entrée, +13 (`ZoneTransferTest` 6, `EndlessRichesTest` 7 ; `RiftboundOptionalPlayGrantTest` : le refus nommé d'`Endless Riches` devient « aucun droit de Location » ; `VendettaRanksTwoToTwentyNineTest` : la carte entre) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 276) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 128 (ADR 0127) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge (écart n°10) |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-202"></a>
## Le relevé de VEN restant — ce sur quoi la 201 se cadre (`main` + task-202)

`Crumbling Sands` (39) et `Decree of Focus` (40) attendent chacune une tranche avec sa grammaire (task-195) ; `Mel` (69)
une tranche moteur (task-196) ; `Wild Claw` (89) et `Stargazer` (98) une tranche de grammaire chacune (task-197) ; `Fallen
Feline` (132) la task du NOM (task-199) ; `Shady Spectacles` (137) et `Curator of the Sands` (145) leurs tranches nommées
(task-200, écarts n°2 et 3). Restent les battlefields (157-166).

**19 impressions VEN refusées (16 noms)**, par motif : `unsupported_ability` 10, `unsupported_node` 3, `unsupported_trigger` 3,
`targeting_effect` 2, `unsupported_field` 1. Par tranche de rang : 1–50 : 2, 51–100 : 4, 101–150 : 3, 151–200 : 10.

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `empower:determiner:self` |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#sauter-la-pioche`, `#le-trash-remplace`.
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#toute-la-zone`.
- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` — `#le-trash-ouvert` ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.89** de la table des versions d'état (ADR 0127).
- `src/Plugin/Riftbound/.agent/plateau.md` — `#jouer-depuis-le-trash-a-lecran` (l'écran ne distingue pas une carte du Trash
  jouable sous la permission). `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
