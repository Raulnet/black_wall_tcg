# Task 37 — l'émetteur `move_completed` (453, 319.8) : `Traveling Merchant` bouge enfin

**Cadrée le 2026-08-25, sur `main` à `503f14c`, à la demande de Raulnet** (« *Traveling Merchant,
qui lorsqu'il bouge doit trash puis draw* »). Moteur, **une tranche**, zéro schéma, zéro CSS, zéro
JS — mais c'est la première task du second plan qu'un joueur **voit** : le Move d'une unité qui
écoute son propre déplacement cesse d'être retenu, la question de la 422.1.a s'ouvre (glissé main →
Trash **ou** menu contextuel, task-32), et une carte est piochée. Insérée **après la 32** et avant
la 33.

## Le fait

```
144.   Standard Move (144.2 : le coût, épuiser l'unité).
319.8. A Cleanup is made Outstanding after a Move is completed.
453.   When a Move action is complete, perform a Cleanup.
383.3. When a Condition is met, a Triggered Ability is placed on the Chain (383.3.c : in Closed or
       Open States, on any player's turn).
```

`Traveling Merchant` (ogn-185-298) : « *When I move, discard 1, then draw 1.* » — un déclenchement
sur `move_completed`, sujet `self`, effet `sequence[discard 1, draw 1]` que le compilateur sait
exécuter **entièrement** depuis la 7b (le `discard` suspend et pose la question 422.1.a) et la
tranche 2 de la task-23 (la `sequence`).

**Ce qui la retient n'est pas un handler mais un cri** : `UnemittedEvent::MoveCompleted`
(`#le-cas-2`) — « *le seul événement du corpus dont l'unique producteur soit une action
discrétionnaire de l'objet lui-même* ». C'est le cas 2 de `#grain-action` : la carte est jouable, son
Move est **refusé** (`RefusalCode::ListenerEventUnemitted`, `RiftboundMoveView` / `assertMovable()`),
et Raulnet l'a rencontré en partie 95 — c'est cette carte qui a fait naître la doctrine du grain.

**Mesuré sur `main`** : 47 artefacts écoutent `move_completed` ; **8 cartes** sont retenues au cas 2
(`own_standard_move` : `Traveling Merchant`, `unl-080-219`, `unl-105-219`, `ven-033-166`,
`ven-095-166`, `sfd-041-221`, `sfd-048-221`, `sfd-130-221`) ; les autres sont au cas 3 (sujet non
`self`, ou refusées ailleurs). `Traveling Merchant` est dans **9 decks** du corpus, dont
`Zed Champion Deck`, `Zed Look At The Moves`, `Jinx Champion Deck Origin` — donc dans un plateau
pré-monté existant (`defausse-attendue` est monté sur `Jinx Champion Deck Origin`).

## Références

- `Game/Move/StandardMove.php` (le seul producteur ; `#ecarte` pour la 144.3), `Game/Action/`
  (les émetteurs existants : `Kill`, `Buff`, `Discard`, `PlayCard::begin()`, `ScoreHolds`,
  `Cleanup::observeMight()`), `Game/Trigger/GameEvent.php` / `UnemittedEvent.php` `#le-cas-2` /
  `EventProducer.php` `#vacuite`, `InertTrigger`, `RiftboundTriggerDetector` (drainage en fin de pas,
  `#ordre`, `#look-back`), `RiftboundMoveView`, `RiftboundMoveAction::assertMovable()`,
  `RefusalCode::ListenerEventUnemitted`, `EffectCompilationRefusal`.
- `.agent/moteur.md#grain-action` (le tableau des trois cas, « le cas 2 est le seul où une carte est
  jouable PARCE QU'une action lui est retirée »), `#7b-atteint` (le cycle discard → question →
  réponse → reprise de la résolution), `docs/tasks/task-25-…` et `task-26-…` (deux émetteurs
  livrés cette semaine : le format).

## Spécification — une tranche

1. **`GameEvent::MoveCompleted`** émis par `StandardMove` **après** que le Move est accompli (453 :
   « *when a Move action is complete* », donc après le changement de Location et avant le Cleanup
   de la 319.8 — l'agent vérifie l'ordre et le nomme) : siège = le contrôleur, sujet = l'unité.
   `looksBack()` = `false` (l'unité est sur le Board). `UnemittedEvent::MoveCompleted` sort, son
   docblock `#le-cas-2` **déménagé** avec la date.
2. **Le cas 2 disparaît pour cet événement** : `EventProducer::OwnStandardMove` n'a plus de
   producteur ; s'il ne sert plus à rien, il sort **avec** son test (`UnemittedEventTest` tient la
   table fermée) — s'il reste pour un autre événement, dis lequel. `RefusalCode::ListenerEventUnemitted`
   : garde-le si un site le pose encore, sinon retire-le avec `RefusalCodeTest`. Le refus du Move
   dans `RiftboundMoveView`/`assertMovable()` cesse pour ces huit cartes.
3. **Les 47 écoutantes se re-classent** : les huit du cas 2 deviennent **jouables ET mobiles** (leur
   capacité part) ou refusées plus profond par leur effet ; les autres (cas 3) changent de motif ou
   entrent — **nommées une par une**, avec le compte `unemitted_event: move_completed` avant/après.
4. **Le cycle entier de `Traveling Merchant` en test** : un test d'API — l'unité bouge (`move:`),
   le Cleanup 453 court, la capacité se pose sur la Chain (383.3), résout, le `discard` **suspend**
   (`awaiting.kind: choice`, `detail` servi au seul siège attendu), la réponse par `choice:` (le
   glissé et le menu de la 32 composent le même identifiant), puis `draw 1` reprend la résolution.
   Un scénario rejouable si le runner sans corpus le permet (il ne compile pas de carte — dis-le,
   comme la task-07).
5. **L'ordre avec un Showdown** (323.12/323.13) : si le Move ouvre un Showdown au Cleanup de la 453,
   la capacité se pose quand même sur la Chain (383.3.c) et l'état est Closed — l'agent vérifie
   contre `CombatProcess` que le Showdown attend la Chain (336), et que le Focus ne tourne pas sur
   cette résolution (346.1 : la Chain s'est ouverte sur un déclenchement). Un test.
6. **Politique CPU** : rien à écrire — `first_card_in_hand` répond déjà au `choice`, et
   `first_play_then_first_move` bougera enfin ces unités. Mesure : Lux/Garen (ni l'un ni l'autre ne
   porte la carte — attendu identique), et **`Zed Champion Deck` / `Garen`** avant/après (3 ×
   `Traveling Merchant`) — la task-07 notait que Zed « ne joue aucune carte » ; ce n'est plus vrai
   depuis longtemps, et cette mesure dira ce que le marchand y change.

## Décisions ⚖️

Aucun : la règle est écrite, le handler existe, le cri manque. Deux choses à **vérifier** plutôt
qu'à trancher, nommées au point 1 et au point 5.

## Mesure de fin

`unemitted_event: move_completed` → 0 au cas 2, les cas 3 re-comptés ; `effects:coverage` : la
seconde colonne bouge (les huit sortent du tableau des déclencheurs neutralisés `own_standard_move`
— **17 → 9 inertes**), la troisième selon ce qui entre ; `make test` +N ; stan, cs ; `db-e2e` :
`defausse-attendue` (Jinx) et `cible-attendue`/`move-et-showdown` peuvent **changer** si un CPU y
déplace un marchand — un checkpoint qui rougit se dit ; `js-e2e` en non-régression ; et **une partie
réelle de Raulnet** où le marchand bouge, défausse par glissé ou menu, et pioche.

## Hors périmètre — nommé

Le handler d'effet `move` (`unsupported_effect: move`, un sort qui déplace — un second producteur
du même cri, à brancher sur le même émetteur le jour venu), le Move simultané (144.3), `[Ganking]`
et `[Ambush]` (task-28, déjà livrés — un Move Ganking émet aussi).
