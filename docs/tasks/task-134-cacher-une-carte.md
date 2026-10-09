# Task 134 — CACHER une carte (421, 811.1.b/c, 107.3) : la Discretionary Action Hide, la Facedown Zone peuplée, et le fait crié

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-16, plan 21 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la ligne). **Les trois ⚖️ sont CONFIRMÉS d'avance par Raulnet
(2026-09-16, « ok cadre le plan 21, on suit les recommandations en A »).** Zéro JS/CSS : la case
Hidden du plateau reste un hôte vide côté navigateur (décision Raulnet 2026-09-15, les remontées se
consignent et se traitent après le moteur). **Un schéma de partie monte, AVEC son ADR écrit dans la
task** : le tour où une carte a été cachée ne se redérive pas.

## Le fait — RELEVÉ sur `main` `a67d6880` (2026-09-16)

**53 cartes impriment `[Hidden]`**, et depuis l'[ADR 0006](../adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md)
le mot-clef est IGNORÉ (811.3 : la carte se joue normalement) — le moteur offre **moins** que la
règle, ce qui est sûr. La règle a deux moitiés qu'elle sépare elle-même, et cette task écrit la
première :

```
421.1.   Hiding a card is the act of placing a card facedown at a Battlefield you control.
421.2.   Hiding is a Discretionary Action.
421.2.a. The Hidden keyword allows a player to pay a cost to Hide a card any time they have a
         Hidden card in their hand or Champion Zone and meet the prerequisites.
811.1.b. It is functionally short for "While this card is in your hand or in your Champion Zone
         on your turn during an Open State, you may pay [A] to hide this facedown at a
         battlefield you control that doesn't already have a facedown card hidden there for as
         long as you control that battlefield. Beginning on the next turn, this gains [Reaction]
         and you may play this, ignoring its base cost."
811.1.c.1. Hide is not a subset of Play.
811.1.c.2. Hiding a card does not open a chain.
107.3.b. Each Facedown Zone has a maximum occupancy of one card.
107.3.c. Cards can only be placed in or occupy the Facedown Zone if the controller of the card
         also controls the associated Battlefield.
107.3.f. Facedown Zones are Public Zones, though facedown cards located there are Private.
421.4.   If a facedown card would change zones or if the game ends, its owner reveals it.
```

**Ce qui existe déjà** — la seconde moitié d'un mécanisme dont la première manque :

| Ce qui est écrit | Où | Ce qu'il lui manque |
|---|---|---|
| `Battlefield::$facedownZone` (`ZoneId::FacedownZone`, non ordonnée), sérialisée dans les deux sens | `Game/Battlefield.php:56,72,202,221` | **un écrivain** : le seul appelant d'`add()` est sa propre relecture (`src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone`) |
| le retrait au Cleanup quand on perd le lieu (107.3.d) | `Game/Cleanup/Cleanup.php:1142-1147` | la révélation de la 421.4 au retrait |
| `UnemittedEvent::CardHidden` (421), sans producteur | `Game/Trigger/UnemittedEvent.php:206,286` | l'émetteur — `Katarina, Reckless` (unl-023-219) écoute « *When you hide a card, ready me* » |
| `[Hidden]` ignoré à la compilation (`IGNORED_KEYWORDS`, 811.3) | `RiftboundEffectCompiler.php:112,204` | rien à changer : la 811.3 reste vraie, cacher est une SECONDE façon de jouer |
| « *You may pay [1] to hide a card with [Hidden] instead of [A]* » | `Swift Scout` (ogn-263-298, -307, -307-star), 3 nœuds `effect:hide` | c'est une REMISE sur le coût du Hide (356.4 lue pour la 421.2.a), pas un handler |
| le dos officiel pour une HZ occupée | `public/js/session/board.js:598-632` `#la-hz-na-aucun-producteur` | **le champ servi** — nommé « *le jour où il existe* » |

## Ce qui existe, `fichier:ligne`

- `Game/Battlefield.php` (`$facedownZone`, `controllerIndex()`), `Game/Zone.php`,
  `Game/Action/ZoneTransfer.php` (le point de passage d'un changement de zone, 124.1 — un token
  cesse d'exister hors du Board, 186.1) ; `Boardgame::turnNumber()` (`:1577`) ;
- `Service/GameSetup/RiftboundTurnActions.php` (l'offre de la Main Phase : `move:{id}:{location}`
  144, `activate:{id}:{index}` 377, `play:` 353 — une Discretionary Action de plus s'y range,
  `#une-action-par-forme`) ; `TurnState` (310, Open/Closed dérivé) ; `RiftboundSeatOffer` ;
- le paiement : `CostResolver::totalFor()` (356, le site unique — `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`),
  `CardCost::$anyPower` (135.2.e.5, « *[A]* » = un Power de n'importe quel domaine, lu depuis la
  102), `PaymentSolver` (l'universel en dernier, 112), les poches fléchées (104 — une poche « *use
  only to play spells* » ne paie PAS un Hide, 811.1.c.1) ; `RiftboundPaymentAction` ;
- `CostModifierShape` (59, 106 — une remise lue au site unique ; `Swift Scout` remise le Hide) ;
- `Game/Trigger/GameEvent.php` (33 émetteurs), `EmittedEvent` (1.42 `facts`), `Boardgame::emit()`
  (le seul site d'émission, 1.35) ; `RiftboundTriggerDetector` ;
- la projection : `RiftboundBattlefieldView.php:180-187` (`{index, card, controller, contestedBy,
  units}`) ; `.agent/routing.md` (« une ABSENCE et un VIDE ne disent pas la même chose ») ;
- `.agent/database.md` (le tableau des versions, la dernière ligne), `docs/adr/0000-format-des-adr.md`,
  `docs/adr/README.md` (généré, le prochain numéro libre au lancement) ;
- ADR 0065 (`MechanicsAndDecisionAreDecoupledTest`) ; la politique de Main Phase
  (`first_play_activate_move` et ses voisins).

## Spécification — deux tranches, un commit chacune

### T1 — le Hide

1. **⚖️ n°1 — le Hide est une Discretionary Action de l'offre, payée au site unique** : **option
   A** — `Game/Action/Hide` (421.1) déplace une carte de la main ou de la Champion Zone (421.2.a)
   vers `Battlefield::$facedownZone` par `ZoneTransfer` ; l'offre de la Main Phase gagne
   `hide:{instance}:battlefield:{n}` pour chaque carte `[Hidden]` du siège, **seulement** si les
   prérequis de la 811.1.b tiennent — le tour du siège, l'état Open (310), un Battlefield qu'il
   contrôle (107.3.c) dont la zone est vide (107.3.b), et le coût `[A]` payable (un Power de
   n'importe quel domaine, 135.2.e.5 — le chemin `anyPower` de la 444, les poches fléchées
   « *play* » exclues par la 811.1.c.1) ; le paiement traverse `CostResolver` (356), donc la remise
   de `Swift Scout` (« *pay [1] instead of [A]* ») y entre comme un `CostModifier` sur une
   ACTION (`applies_to: hide`), lue depuis les deux Boards comme les autres. **Aucune Chain ne
   s'ouvre** (811.1.c.2) : c'est UN pas, comme un `[Add]`. Ce qui n'est pas payable n'est pas
   offert (une offre doit être vraie), jamais grisé. **Option B** — un `AwaitingKind` de plus pour
   choisir le lieu : une question à réponse unique ne se pose pas, et le lieu est dans
   l'identifiant, comme `move:`.
2. **⚖️ n°2 — ce qui se STOCKE est le tour où la carte a été cachée, et c'est un schéma** :
   **option A** — la 811.1.b ouvre le jeu « *beginning on the next turn* », et un snapshot rechargé
   ne saurait pas quel tour c'était : `CardInstance` gagne `hiddenAtTurn: ?int` (ABSENTE partout
   ailleurs, la stance de `declared` 1.48 ; la relecture LÈVE si une carte d'une `FacedownZone`
   n'en porte pas). **La version monte** (`Boardgame::SCHEMA_VERSION`, la suivante de celle de
   `main` au lancement) **avec son ADR** (`docs/adr/NNNN-schema-1-5x-le-tour-ou-une-carte-a-ete-cachee.md`,
   corps mot pour mot, `make adr-index`, la ligne du tableau de `.agent/database.md` — « ce qu'un
   payload de la version précédente signifie : aucune carte n'est face cachée, rien ne pouvait l'y
   mettre »). Le `[Reaction]` gagné face cachée (811.6) NE se stocke PAS : il se dérive d'« être
   dans une FacedownZone », lu par la 135. **Option B** — relire le registre du tour : il ne porte
   qu'UN tour (1.35), donc « caché à un tour antérieur » y est illisible.
3. **⚖️ n°3 — la projection SERT la zone, et aucun pixel ne la rend** : **option A** —
   `battlefields[].facedown` = `{count}` aux deux sièges (107.3.f, une zone publique — `0` est un
   fait), plus `card` **décrite** au seul contrôleur du lieu (la carte est privée) et la clef `card`
   **ABSENTE** pour l'autre siège (« pas ta question »). Zéro JS : `board.js`
   `#la-hz-na-aucun-producteur` reste tel quel, et `src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone` est
   réécrit au présent — « servie, non rendue » remplace « servie VIDE, rien ne peut la remplir ».
   **Option B** — rendre la case : c'est une task de plateau, après le moteur.
4. Le fait : `GameEvent::CardHidden` (421) crié au Hide, source = la carte cachée, siège = celui
   qui cache ; `UnemittedEvent::CardHidden` quitte la table ; `Katarina, Reckless` écoute (« *When
   you hide a card, ready me* »). La 421.4 : le retrait du Cleanup (107.3.d) et tout changement de
   zone d'une carte cachée passent par une RÉVÉLATION (la carte est décrite aux deux sièges au pas
   qui la retire — le `Reveal` de la 424 sans Chain, ou une ligne au journal ; mesurer laquelle
   est la plus petite qui ne mente pas).
5. **La politique CPU ne cache JAMAIS** (ADR 0065) : `first_play_activate_move` et ses voisins
   ignorent `hide:`, et c'est l'aveu à publier — une mesure CPU contre CPU ne montrera aucune carte
   cachée. `MechanicsAndDecisionAreDecoupledTest` reste vert.
6. Tests : un `[Hidden]` en main est offert `hide:` sur son tour, en Open, vers chaque lieu contrôlé
   à zone vide, jamais vers un lieu non contrôlé ni déjà occupé, jamais hors de son tour ni en
   Showdown ; payer `[A]` épuise un Power de n'importe quel domaine ; `Swift Scout` fait payer une
   Energy à la place ; aucune Chain, un pas, un snapshot ; `hiddenAtTurn` porte le tour ; un
   payload de la version précédente se relit (aucune carte cachée) ; perdre le lieu retire et
   révèle la carte au Cleanup suivant ; Katarina se ready ; la projection sert `{count: 1}` aux deux
   sièges et la carte au seul contrôleur ; un CPU n'y touche pas.

### T2 — la mesure

7. `make effects-coverage` avant/après (référence **99/525/556** au lancement — relire l'état réel
   de `main`) ; le compte n'a AUCUNE raison de bouger (cacher n'est pas jouer) et c'est le résultat
   attendu ; le backlog ; **deux paires CPU**, 30 parties, graines 1..30, `php -d memory_limit=4G` :
   Lux/Garen (**14-16, 17 226 pas**, identique attendu) et une paire qui porte des `[Hidden]`
   (Teemo, Disciple of Shen, Hostile Takeover…) — `hide:` OFFERT compté, jamais joué, aveu publié.
   0 gel. **`make db-e2e` dans la batterie** — une offre de plus ne déplace aucun pas, et si un
   plateau pré-monté bouge, un geste de plus (85, 86, 128, 133).
8. Documentation : ce dossier ; l'ADR ; `.agent/database.md` ; `.agent/moteur.md` — une entrée
   `#cacher-une-carte` (421, ce qui est stocké, ce qui ne l'est pas, l'aveu CPU) et le tableau des
   politiques ; `src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone` au présent ; `make measures-index`,
   `make adr-index`, `make rules-index GAME=riftbound`.

## Hors périmètre — nommé

- **jouer depuis la face cachée** (811.1.b seconde phrase, 811.1.d, 811.6, `origin: facedown`) —
  la task-135 ;
- **la 107.3.b.1** (une occupation maximale qui monte ou descend) — zéro occupant, refusée par son
  nom si un nœud l'écrit ;
- **cacher depuis la Champion Zone** : si le Chosen Champion `[Hidden]` demande une lecture de plus
  (108.3.e), mesurer et nommer ;
- **une politique CPU qui cache** — ADR 0065 ; **le rendu de la case** — remontée consignée.

<a id="mesures"></a>
## Mesures

**Livrée le 2026-09-16**, deux tranches, deux commits. Les trois ⚖️ sont en **option A**, comme
confirmés d'avance.

### La couverture ne bouge pas, et c'est le RÉSULTAT attendu

`make effects-coverage`, avant et après, sur les 1 180 artefacts :

| | jouables | sans effet | refusées | inertes |
|---|---|---|---|---|
| avant (`eb716e2b`) | 106 | 541 | 533 | 4 |
| **après** | **106** | **541** | **533** | **4** |

**Zéro mouvement, et c'est la 811.1.c.1 qui le dit** : « *Hide is not a subset of Play* ». Cette
task n'écrit aucun effet exécutable et n'en débloque aucun — elle écrit un **geste**, donc la
question « combien de cartes le moteur sait-il JOUER ? » n'a aucune raison de changer de réponse.
Une entrante aurait été un défaut, pas un progrès.

**Le compte des déclencheurs neutralisés ne bouge pas non plus — il vaut 4 avant comme après** —
alors que `UnemittedEvent::CardHidden` quitte la table. C'est la **quatrième** fois qu'un
`NoProducer` est levé sans qu'un chiffre de couverture bouge (après `banish`, `reveal` et `burn`) :
`Katarina, Reckless` (unl-023-219), **seule** écoutante du corpus, ne figurait pas dans la colonne
des inertes — sa seconde capacité écoute un `card_played` restreint par `origin: facedown`, donc
elle était **refusée** avant et l'est toujours. Le détail des quatre restants :
`might_changed ×3`, `card_seen_while_looking ×1`.

### Deux paires CPU contre CPU, 30 parties, graines 1..30

`php -d memory_limit=4G bin/console riftbound:game:measure --runs=30`, sur une base jetable montée
comme `db-test` **plus** `decks:import`, détruite après la mesure.

| Paire | Victoires | Pas | Demi-tours (min/max/moy/σ) | Terminées | Gels |
|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` (référence) | **11 / 19** | **18 369** | 17 / 33 / 21.8 / σ 4.0 | 30/30 | **0** |
| `Teemo Turbo Tempo` / `Shen Champion Deck` | 2 / 28 | 15 742 | 17 / 27 / 21.2 / σ 3.1 | 30/30 | **0** |

**La paire de référence est IDENTIQUE au chiffre près** — 11-19 et 18 369 pas, ce que le cadrage
annonçait —, et c'est ce qu'il fallait mesurer : un geste de plus dans l'offre ne doit déplacer
aucune partie tant que personne ne le joue. La seconde paire est **nouvelle** et n'a donc pas
d'avant : elle est là pour porter des `[Hidden]`.

<a id="laveu"></a>
### L'aveu, chiffré : 461 offerts, ZÉRO joué

`Teemo Turbo Tempo` porte **quinze** cartes `[Hidden]`, `Shen Champion Deck` quatre. Sur les
30 parties, en interrogeant `session_decisions.alternatives` :

| | |
|---|---|
| `hide:` **offerts** | **461** |
| parties qui en offrent | **28 / 30** |
| cartes distinctes offertes | **13** |
| `hide:` **joués** (`action_id`) | **0** |

et, sur la paire de **référence**, **0 offert** — aucune de ses deux listes ne porte de `[Hidden]`,
donc l'absence y est un fait du corpus et non de la politique.

Les treize cartes, par nombre d'offres : `ven-117-166` (201), `ven-034-166` (81), `ogn-121-298`
(61), `ogn-094-298` (23), `ven-066-166` (19), `sfd-138-221` (16), `sfd-145-221` (15), `ven-135-166`
(14), `ogn-083-298` (10), `ogn-197-298` (8), `unl-145-219` (7), `ogn-199-298` (5), `unl-139-219`
(1).

**C'est exactement ce que le point 5 du cadrage demandait de publier** : la task livre le
**MÉCANISME** — le geste existe, s'énumère, se joue par le chemin de l'humain —, et ce qu'un siège
**décide** est un produit du plan de jeu et des simulations
([ADR 0065](../adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)). Deux
gardes le tiennent, et elles ne disent pas la même chose : les trois ordres de Main Phase
n'énumèrent que `Play`, `Activate` et `Move` ; `MainPhaseView::candidates()` retire le genre `Hide`
de ce qu'un scoreur classe, parce qu'aucune `ActionFeature` n'en lit quoi que ce soit — le noter le
classerait sur un vecteur **nul**, donc par l'ordre de l'offre, c'est-à-dire `first_*` déguisé.

**L'offre, elle, n'a rien perdu**, et c'est ce qui rend l'aveu mesurable : les 461 lignes ci-dessus
sont lues dans `alternatives`, donc « il n'avait rien à cacher » se distingue après coup de « il a
choisi de ne pas ».

### `make db-e2e` — vert, aucun geste de plus

Les **huit** scénarios pré-montés se rejouent à graine inchangée, sans qu'une ligne ait été ajoutée
à `StagedScenario` :

| Scénario | Pas | Scénario | Pas |
|---|---|---|---|
| `attaque-cible` | 361 | `equipement-offert` | 126 |
| `capacite-offerte` | 186 | `main-phase-runes` | 17 |
| `cible-attendue` | 146 | `marchand-bouge` | 58 |
| `defausse-attendue` | 19 | `move-et-showdown` | 140 |

C'est le résultat attendu et il tient à une seule ligne : **aucune politique CPU ne cache**, donc
un `hide:` de plus dans l'offre ne déplace aucun pas d'un plateau que des sièges CPU déroulent. Les
tasks 85, 86, 128 et 133 avaient chacune payé un geste de plus ; celle-ci n'en paie aucun.

### Ce qui a rougi, et ce que ça a appris

**Le refus de la 1.50 a attrapé le seul producteur qui restait, le jour même** :
`BoardgameSerializationTest` posait une carte dans une Facedown Zone depuis la task-06, et la
relecture a levé — `Rule 811.1.b: a facedown card carries the turn it was hidden on (i-hidden)`.
L'ADR a été corrigé en conséquence : « *rien ne pouvait l'y mettre* » parle des **parties**, jamais
des payloads — un plateau **monté à la main** le peut, et c'est exactement le cas que le refus vise.

**Trois helpers de test ont dû recevoir `RunePoolPayment`** (`GameScenarioRunner`, `PlayCardTest`,
`CleanupTimingTest`) : `PlayCard` gagne un seizième collaborateur, et c'est le prix d'un
constructeur qui monte à la main ce que le conteneur autowire.

**Et l'exemple d'inertie a été remplacé pour la CINQUIÈME fois** — `card_hidden` a rejoint
`card_discarded`, `unit_stunned`, `reveal` et `banish` du côté des faits qui se produisent, donc
`RiftboundEffectCompilerTest` prend `card_seen_while_looking`. **Il n'en reste que DEUX à prendre**
(`card_seen_while_looking`, `might_changed`), et le jour où le second partira il faudra écrire ce
test autrement plutôt que de choisir un exemple.

### La batterie

| Geste | Résultat |
|---|---|
| `make db-test` puis `make test` | **3 451** tests (3 418 avant, **+33**), 60 390 assertions, OK |
| `make stan` | No errors |
| `make cs-check` | 0 fichier |
| `make test-suites-check` | chaque test dans exactement une suite |
| `make db-e2e` | 8 scénarios montés, aucun geste de plus |
| `make rules-index GAME=riftbound` + `make rules-check` | OK (227 entrées, 45 sections, 35 060 citations) |
| `make check-anchors` | 1 367 références, 0 cassée |
| `make effects-coverage` | 106 / 541 / 533, inertes 4 — **identique** |

### Ce qui reste hors périmètre, nommé

- **jouer depuis la face cachée** — la seconde phrase de la 811.1.b, la 811.1.d et le `[Reaction]`
  de la 811.6 (`origin: facedown`). C'est la **task-135**, et c'est ce qui fait qu'aujourd'hui le
  moteur offre **moins** que la règle : une carte cachée y reste ;
- **la 107.3.b.1** (une occupation maximale qui monte ou descend) — zéro occupant, refusée par son
  nom si un nœud l'écrit ;
- **une politique CPU qui cache** — ADR 0065, et l'aveu est chiffré ci-dessus ;
- **le rendu de la case** — remontée consignée, `src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone`, avec
  la question que la 107.3.f ajoute : ce que l'adversaire voit d'un `count: 1` sans droit à la
  carte ;
- **cacher depuis la Champion Zone** est **écrit** et non écarté (421.2.a) : il n'a demandé aucune
  lecture de plus — la liste des deux zones est celle que la règle nomme, et `Player::$championZone`
  était déjà là.
