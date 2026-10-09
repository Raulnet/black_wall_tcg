# Task 87 — les ÉMETTEURS `chosen` (355.8), `recycle` (416) et `draw` (413) : trois faits qui ont lieu et que personne ne crie

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 20 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-06, plan 11 (la première) — affectée à OPUS** (`opus-moteur`, effort medium,
en worktree, un seul agent, une commande à la fois). **Trois ⚖️ avec recommandation, tous sur le
GRAIN d'un cri.** Zéro JS/CSS, **aucun schéma** : un événement se crie et ne se stocke pas — le
registre du tour (1.35) le reçoit comme il reçoit les 25 autres.

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `9273c87d`)

Les trois premières lignes de la section « événements sans émetteur » portent le verdict
**`engine_fact`** (`EventProducer::EngineFact`, cas 3 de `#grain-action`) : le fait se produit, rien
ne peut l'empêcher, **la carte reste refusée**. C'est la seule ligne du backlog où le moteur FAIT
déjà le geste et n'en dit rien — à la différence des `no_producer` (`banish`, `card_hidden`), où
même le geste manque.

| événement | règle | cartes | seul obstacle | ce que la carte écrit |
|---|---|---|---|---|
| `chosen` | 355.8 | **10** | 10 | « *When you choose a friendly unit, …* » (Blade Dancer ×2 `sfd-246-221`/`sfd-195-221`, Spirit Wheel `sfd-144-221`), « *When you choose or ready me, give me +1 [M] this turn* » (Irelia, Fervent ×5 — `sfd-225-221`, `sfd-225-star-221`, `sfd-057-221`, `sfd-057a-221`, `ven-174-166`), « *When you choose me with a spell, draw 1* » (Jae Medarda `sfd-142-221`), « *When a player chooses a friendly unit here with a spell for the first time each turn, they draw 1* » (The Dreaming Tree `ogn-292-298`) |
| `recycle` | 416 | **5** | 5 | « *When you recycle a rune, you may exhaust me to play a Gold gear token exhausted* » (Battle Mistress ×2 `sfd-203-221`/`sfd-250-221`), « *When you recycle one or more cards, buff a friendly unit* » (Karma, Channeler ×3 `ogn-235-298`, `sfd-237-221`, `sfd-237-star-221`) |
| `draw` | 413 | **1** | 1 | « *When you draw your second card each turn, give a friendly unit +2 [M] this turn* » (Frigid Jewel `unl-074-219`) |

**Le sujet est un OBJET, jamais le joueur** (task-80) : sur les 10 `chosen`, six écoutent
**elles-mêmes** (`subject.object: self` — « *when I am chosen* », Irelia et Jae) et quatre écoutent
**l'objet choisi** (`subject.object: filtered`, unité amie) ; `reference.role` dit qui a choisi
(`controller` neuf fois, `any_player` pour The Dreaming Tree). Les 5 `recycle` écoutent **la carte
recyclée** (filtre `rune`, ou aucun type = « *one or more cards* »). Frigid Jewel porte un
`ordinal n:2, scope: turn` — le registre du tour de la 75 le sait lire.

```
355.8.   In order to put a spell or ability on the chain, valid choices must be made for all targets.
809.1.c. [Deflect] … "… cost an amount of Power equal to [Deflect Value] more to play as an
         additional cost for each time they choose [me/this]."
416.1.   Recycling cards is the action in which a player takes one or more cards from a specific
         zone and then puts it on the bottom of the corresponding deck.
416.5.   If 2 or more cards are Recycled to the Main Deck simultaneously, they are placed on the
         bottom of that deck in a random order.
416.6.   … "Recycle X from [Zone]." … Such an instruction does not target the recycled cards.
413.1.   Drawing a card takes a single card from a zone and adds it to the player's Hand.
413.4.   If a player attempts to draw more cards than are available in their Main Deck … 413.4.a
         Draw as many as possible. 413.4.b Perform a Burn Out. 413.4.c Draw the remaining cards.
431.2.b. [Burn Out] Recycles their trash into their Main Deck.
```

**Le règlement ne DATE pas « chosen »** comme il date « Conquer » (469.1) ou « becomes Empowered »
(441.2.a) : c'est le participe de la 355.7-355.10 et le « *each time they choose* » de la 809.1.c.
C'est le moteur qui le date, et c'est le ⚖️ n°1.

## Mesure d'entrée (à rejouer)

Coverage **54 / 308 / 818** ; `make mechanics-backlog` : les trois lignes `event:*` ci-dessus et
leurs jumelles `unemitted_event:*` (mêmes cartes, deux lectures d'un même corpus) ; pour chaque
carte le **second** obstacle (la sonde jetable de la 52 : rendre l'événement émis sans handler,
relire la couverture, retirer la sonde) — Jae Medarda et The Dreaming Tree portent un
`event_qualifier: with_spell` (`unsupported_trigger_restriction:event_qualifier`, 8 cartes), The
Dreaming Tree un `reference.role: any_player`, Irelia un `logic: or` sur `chosen | unit_readied` :
lesquelles entrent réellement est **une mesure**, pas une promesse. `game:measure` Lux/Garen
(référence 21-9, 14 919 pas — **doit rester identique graine par graine**, voir T3).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Trigger/UnemittedEvent.php:192` `Chosen`, `:195` `Draw`, `:231`
  `Recycle`, le `match` `producer()` `:259-273` (les trois en `EngineFact`), les règles citées
  `:276-289` ; `EventProducer.php:88-95` le verdict ; `RiftboundEffectCompiler::inertOrRefused()`
  `:2542-2564` — le refus qui ferme les 16 cartes ;
- `src/Plugin/Riftbound/Game/Trigger/GameEvent.php` — **25 cas**, aucun des trois ; le patron d'un
  cri **par acte, N participants** : `Burn` `:799` crié par `EffectExecutor::burn()` `:628-642`
  (« *after burning has occurred* », 440.1.a — l'action bas niveau ne crie pas, l'appelant tient le
  moment) ; le patron d'un **point de passage unique** à deux producteurs : `Ready` `:953-961`,
  adopté par `Kill`, `Discard`, `Return` et `Recycle` à la task-55 (`Game/Action/ZoneTransfer.php`) ;
- `EmittedEvent.php:91-97` — `{event, seatIndex, sourceInstanceId, participantInstanceIds}`,
  `concerns()` `:110-118` lit source OU participants ; `#registre` `:71-77` ;
- **`chosen` — UN point de passage** : `RiftboundTargetChoice::record()` `:275-278` (« *le choix est
  posé sur l'item, et il ne changera plus* »), atteint par la réponse du joueur
  (`RiftboundPlayCardAction::chooseTarget()` `:736-774`) et par la candidate unique de la 355.10.d.2
  (`resolveObviousChoices()` `:240-267`, quatre appelants). Aucun `GameEvent::` dans ce fichier ;
- **`recycle` — QUATRE sites** : la rune par sa capacité de base (`AddAbilities::recycle()`
  `:213-238`, 164.2.b, 416.1.b — `toRuneDeck()` n'existe pas, `Recycle.php:24-29`), la prédiction
  (`PlayCard::recyclePredicted()` `:1485-1501`, 436.1), le Mulligan (`PerformMulligan::apply()`
  `:39-64`, 117.3) et le Burn Out (`BurnOut::forPlayer()` `:47-81`, 431.2.b) — les trois derniers
  passent par `Recycle::toMainDeck()` `:66-83` ;
- **`draw` — TROIS sites** : la pioche de tour (`RiftboundTurnEngine.php:398` →
  `TurnDraw::forTurnPlayer()`), « *Draw N* » (`EffectExecutor.php:492` → `TurnDraw::forSeat()`), la
  repioche du Mulligan (`PerformMulligan.php:53` → `Draw::fromMainDeck()` **directement**, « *a
  Mulligan must not burn out mid-Setup* », `TurnDraw.php:22-24`). `TurnDraw` séquence la 413.4 et le
  Burn Out autour de `Draw::fromMainDeck()` `:32-50` ;
- `tests/Plugin/Riftbound/Game/Trigger/UnemittedEventTest.php` — vocabulaires disjoints `:58-64`,
  pas d'événement sans verdict `:73-84`, pas de verdict sans écoutante `:93-103`, et le précédent
  exact d'un DÉPLACEMENT : `test_the_move_is_emitted_and_no_longer_awaits_a_producer()` `:115-120`,
  `…empower…` `:132-137` ;
- `docs/tasks/task-79-burn.md` (un émetteur né avec son action) et `task-72-*.md` (`reveal`,
  `counter`, `gain_point` — « *un fait qui a lieu s'émet* », `:86` ; `chosen` y est nommé HORS
  périmètre `:148`, « un événement voisin et pas un handler »).

## Spécification — trois tranches, un commit chacune

### T1 — `chosen` (355.8)

1. **⚖️ n°1 — QUAND un objet est « chosen »** : **option A (recommandée)** — à la
   **FINALISATION** de l'item, une fois par cible retenue (`sourceInstanceId` = l'objet choisi,
   `seatIndex` = le contrôleur de l'item, `participants` = `[]`), au site où la 358.1 vérifie « *all
   chosen targets are legal* » et où le surcoût de la 809.1.c est payé — « *each time they choose* »
   est payé à la 356.2, donc c'est là que le choix est un FAIT ; **option B** — à
   `RiftboundTargetChoice::record()` : un item Pending repris (`unplay:`, 444.2.a, 358.5) aurait
   crié pour un choix défait, et rien ne saurait le décrier. **Un site, deux appelants** : la réponse
   du joueur et la 355.10.d.2 passent tous deux par `record()` puis par la même finalisation.
2. **Tranché par la règle — le sujet** : « *when I am chosen* » (`self`) et « *when you choose a
   friendly unit* » (`filtered`) lisent la MÊME `sourceInstanceId` ; `reference.role: controller`
   compare le siège de l'item. **`any_player`** (The Dreaming Tree) garde son refus par son nom —
   la task-80 l'a laissé dehors, et une écoutante de plus ne le fait pas entrer.
3. **`with_spell`** (Jae Medarda, The Dreaming Tree) : `event_qualifier` est un genre de restriction
   non écrit (`.agent/moteur.md`, « *une charge utile d'événement plus riche que le siège, l'objet
   et les participants* ») — **hors périmètre**, le refus reste `unsupported_trigger_restriction:
   event_qualifier`. La charge utile qui le débloquerait est la SORTE de l'item qui choisit
   (spell / ability), et c'est la famille F de la 71 : ne pas la fabriquer ici.
4. **Irelia** : `chosen | unit_readied` en `logic: or` — `unit_readied` a-t-il un émetteur
   (`Ready`, `GameEvent.php:953`) et `or` un lecteur ? À MESURER avant d'écrire une ligne : si `or`
   n'est pas lu, Irelia retombe sur un refus nommé et c'est le résultat.
5. `UnemittedEvent::Chosen` **quitte** la table, `GameEvent::Chosen` naît avec sa règle (355.8) ; le
   test de déplacement (le précédent `:115-120`) ; `#registre` reçoit le fait (Dreaming Tree lit un
   `ordinal`, hors périmètre par ailleurs).

### T2 — `recycle` (416) et `draw` (413)

6. **⚖️ n°2 — le GRAIN de `recycle`** : **option A (recommandée)** — **un cri par ACTE**, source
   `null`, les cartes recyclées en `participants`, la forme de `Burn` (440.2 : « *une* action qui
   déplace X cartes ») — « *one or more cards* » (Karma) et « *a rune* » (Battle Mistress, filtre
   `rune` lu sur les participants) lisent la même chose ; **option B** — un cri par carte : « *one
   or more* » partirait trois fois pour un « *Recycle 3* », plus que la carte. **Les quatre sites
   crient** : la rune (`AddAbilities::recycle()` — le seul qui ne passe pas par `toMainDeck()`), la
   prédiction, le Mulligan, le Burn Out. Le Mulligan crie **pendant le Setup**, où aucun détecteur
   ne tourne — un fait sans écoutante n'est pas une raison de ne pas le crier, et c'est mesuré
   plutôt que supposé (aucun listener sur un Board vide). Le Burn Out de la 431.2.b crie UNE fois
   pour le Trash entier.
7. **⚖️ n°3 — le GRAIN de `draw`** : **option A (recommandée)** — **un cri par CARTE**, à
   `Draw::fromMainDeck()`, `participants = [la carte]` : la 413.1 écrit « *a single card* », et
   Frigid Jewel compte « *your second card* » — un cri par acte ne saurait pas dire laquelle est la
   seconde ; **option B** — par acte avec N participants : le registre porterait un fait pour deux
   cartes, et l'`ordinal` de la 75 compte des FAITS. La carte piochée est une information privée
   (108.7) : l'événement est interne, jamais servi — dire dans le docblock que `participants` ne
   voyage dans aucune projection. Les trois sites crient, le Mulligan compris (Setup, sans
   écoutante) ; un Burn Out au milieu d'un « *Draw 3* » (413.4) crie carte par carte autour de lui.
8. `UnemittedEvent::Recycle` et `::Draw` quittent la table, `GameEvent::Recycle` (416) et `::Draw`
   (413) naissent ; les deux tests de déplacement.

### T3 — la mesure

9. **Aucune liste du corpus ne porte une des seize cartes** (grep sur les 36 listes : zéro). La
   remesure Lux/Garen doit donc rendre **21-9, 14 919 pas, identique graine par graine** — trois
   cris de plus par tour ne changent aucune décision tant que personne n'écoute — et c'est
   l'assertion : un écart serait un défaut. Une paire ne peut pas bouger, et le dossier le dit
   plutôt que d'en fabriquer une ; ce que la tranche PROUVE est unitaire, sur un plateau monté à
   la main : Blade Dancer part quand une unité amie est choisie, Battle Mistress quand une rune est
   recyclée, Frigid Jewel à la seconde pioche du tour et pas à la première.
10. Documentation : ce dossier (somme close des 16 : entrantes / refus suivant, nommé) ;
    `.agent/moteur.md` § `#grain-action` (le compte des `EngineFact` : trois de moins, ce qu'il
    reste) ; `docs/rules-citations.md` (`make rules-index`) ; `make measures-index`.

### Mesures de fin

Coverage avant/après et somme close (10 + 5 + 1), `GameEvent` 25 → **28**, `UnemittedEvent` −3,
`make test` / `test-suites-check` / `stan` / `cs-check` / `rules-check` / `deck-remeasure` /
`db-e2e`, backlog (les six lignes `event:*` / `unemitted_event:*` disparaissent, les cartes
refusées réapparaissent sous le nom de leur obstacle suivant).

## Hors périmètre — nommé

- **`event_qualifier: with_spell`** (Jae Medarda, The Dreaming Tree, et 6 autres cartes) — la sorte
  de l'item qui choisit n'est pas dans `EmittedEvent` (famille F de la 71) ;
- **`reference.role: any_player`** (The Dreaming Tree) — la task-80 l'a nommé dehors ;
- **`toRuneDeck()` et l'ordre choisi de la 416.5.a** — une rune à la fois aujourd'hui, rien ne
  change ;
- **`event:ability_activated`** (3), **`event:left_board`** (1) — les deux `EngineFact` restants,
  chacun un cadrage à part (399 : QUEL item ; 351.1 : un fait de zone que `permanent_killed` recouvre
  en partie) ;
- tout JS/CSS.

---

## Mesures

<a id="mesures"></a>

Livrée le 2026-09-06 en trois tranches, **trois ⚖️ tous tranchés en option A**.

### Couverture des effets — `make effects-coverage`

| Passage | jouables avec effet | exécutables sans effet | refusées | déclencheurs neutralisés |
|---|---|---|---|---|
| avant (main `7cf56492`) | 54 | 308 | **818** | 1 |
| après T1 (`chosen`) | 54 | 313 | **813** | 1 |
| après T2 (`recycle`, `draw`) | 54 | **318** | **808** | 1 |

`GameEvent` passe de **25 à 28** cas, `UnemittedEvent` de **13 à 10**. Le compte des déclencheurs
neutralisés **ne bouge pas d'un cran** (`card_seen_while_looking`, 1), et c'était la prévision : un
`EngineFact` ne rend jamais une capacité inerte, donc aucune de ces cartes n'était jouable-par-vacuité
avant.

### Somme close des SEIZE écoutantes — 10 entrent, 6 tombent sur leur obstacle suivant

| événement | carte | issue |
|---|---|---|
| `chosen` | `Irelia, Fervent` ×5 (`sfd-225-221`, `sfd-225-star-221`, `sfd-057-221`, `sfd-057a-221`, `ven-174-166`) | **entrent** |
| `chosen` | `Blade Dancer` ×2 (`sfd-246-221`, `sfd-195-221`) | `targeting_effect: optional:exhaust` |
| `chosen` | `Spirit Wheel` (`sfd-144-221`) | `unsupported_node: cost_gated:optional:composite` |
| `chosen` | `Jae Medarda` (`sfd-142-221`) | `unsupported_trigger_restriction: event_qualifier` |
| `chosen` | `The Dreaming Tree` (`ogn-292-298`) | `unsupported_trigger: role:any_player` |
| `recycle` | `Battle Mistress` ×2 (`sfd-203-221`, `sfd-250-221`), `Karma, Channeler` ×3 (`ogn-235-298`, `sfd-237-221`, `sfd-237-star-221`) | **entrent** |
| `draw` | `Frigid Jewel` (`unl-074-219`) | `unsupported_trigger: determiner:each` |

Les quatre obstacles suivants étaient **prévus par le cadrage** (`event_qualifier`, `any_player`) ou
mesurés à la sonde ; aucun n'est un refus nouveau. Les lignes de refus qui bougent, et elles seules :

```
targeting_effect:optional:exhaust           0 -> 2
unemitted_event:chosen                     10 -> 0
unemitted_event:draw                        1 -> 0
unemitted_event:recycle                     5 -> 0
unsupported_node:cost_gated:optional:composite  3 -> 4
unsupported_trigger:determiner:each         3 -> 4
unsupported_trigger:role:any_player         3 -> 4
unsupported_trigger_restriction:event_qualifier 8 -> 9
```

<a id="or-a-un-lecteur"></a>
### Le point 4 du cadrage — `logic: or` a un lecteur, et c'est ce qui fait entrer les cinq Irelia

Le cadrage demandait de **mesurer avant d'écrire une ligne**. `Irelia, Fervent` écrit
`events: ["chosen", "unit_readied"]`, `logic: "or"` : `unit_readied` a son émetteur (415,
`GameEvent::UnitReadied`) et `or` son lecteur (383.2.a, `RiftboundEffectCompiler`
`#or-nest-pas-une-logique`, le **seul** `trigger.logic` que le moteur lise). Il ne manquait donc que
le cri de la 355.8, et les cinq jumelles sont **les cinq seules entrantes** de la tranche 1.

<a id="cpu-87"></a>
### Remesure CPU contre CPU — `Lux Proving Grounds / Garen Proving Grounds`, 30 parties, graines 1..30

| | avant (`7cf56492`) | après (T1 + T2) |
|---|---|---|
| victoires | **21 – 9** | **21 – 9** |
| pas au total | **14 919** | **14 919** |
| demi-tours (min / max / moy / σ) | 17 / 29 / 23.0 / 3.6 | 17 / 29 / 23.0 / 3.6 |
| cartes jouées | 767 | 767 |
| résolutions | 438 | 438 |
| par graine | `22,27,28,28,20,21,26,25,20,17,21,19,25,25,27,19,21,29,19,24,23,19,28,28,26,19,24,23,19,19` | **identique** |

**C'était l'assertion et non l'espoir** : aucune liste du corpus ne porte l'une des seize cartes,
donc trois cris de plus par tour ne changent aucune décision tant que personne n'écoute — un écart
aurait été un défaut. La paire ne peut pas bouger, et ce dossier le dit plutôt que d'en fabriquer
une.

### Ce que la tranche PROUVE, elle le prouve en unitaire

Aucune partie réelle ne fait écouter ces cris, donc les plateaux sont montés à la main :

- `ChainProcessTest` — finaliser crie **un** `chosen` par cible retenue (809.1.c), l'objet en
  source, le contrôleur de l'item en siège ; un item sans cible ne crie rien ;
- `RiftboundTriggerDetectorTest` — `Blade Dancer` part quand une unité **amie** est choisie et pas
  quand c'est une ennemie (740.1.a) ; `Irelia` part quand c'est **elle** qui est choisie et pas une
  autre (383.4.a) ;
- `RecycleAndDrawShoutTest` — trois cartes recyclées font **un** fait à trois participants, trois
  cartes piochées font **trois** faits ; le Mulligan crie la repioche **puis** le recyclage (117.2,
  117.3) ; un Burn Out crie **un** recyclage pour tout le Trash (431.2.b) ;
- `UnemittedEventTest` — les trois déplacements, dans le sens du voyage.

### Trois tests portaient un exemple PÉRIMÉ, et c'est le prix récurrent de ce genre de tranche

- `RiftboundEffectCompilerTest` ×2 : `draw` illustrait « un événement que ce moteur n'émet pas » et
  le `or` dont une moitié est muette. Il a son cri, donc `left_board` (351.1) le remplace — le
  **troisième** remplacement de cette famille après `kill` (task-16) et `conquered` (task-40) ;
- `RiftboundPlayableCardsTest` : les deux listes jouables gagnent les cinq `Irelia` **chacune**,
  donc leur **écart reste 7** (`#deux-listes`) — une carte qui entre par un *déclenchement* entre
  des deux côtés, comme une carte qui entrait par un coût ou une permission. La somme close du
  « you may » nu passe de 44 à **46**, les deux `Blade Dancer` descendant d'une couche.

### Ce qui reste hors périmètre, inchangé

`event_qualifier: with_spell` (la sorte de l'item qui choisit, famille F de la task-71),
`reference.role: any_player`, `Recycle::toRuneDeck()` et l'ordre choisi de la 416.5.a, et les deux
`EngineFact` restants — `event:ability_activated` (399) et `event:left_board` (351.1).
