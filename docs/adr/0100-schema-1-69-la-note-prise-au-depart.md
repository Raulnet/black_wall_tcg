# ADR 0100 — Schéma 1.69 — la note prise au départ, et les capacités utilisées une fois par tour

**Date** : 2026-09-29
**Statut** : acceptée
**Décideur** : Raulnet, ⚖️ n°1 de la task-165 tranché d'avance en **A** (« *sur l'événement émis (`EmittedEvent`,
qui porte déjà `participantInstanceIds` et `chosen_at`), sans schéma si l'événement ne survit pas à la résolution ;
B, sur l'item de Chain (schéma). A si la déclenchée se résout avant tout snapshot intermédiaire ; sinon B avec ADR —
à mesurer, pas à supposer* »)
**Task** : `docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md`

## Contexte

```
808.1.d.2. The trigger will be added to the chain as a Pending Item before the card with an ability that
           triggers on its own death is moved to the trash …
808.1.d.3. Before the card is moved to the Trash, note its location, its attributes, and any other details
           related to the effect of its triggered ability to process the trigger after it has been Finalized.
740.2.a.   A unit is alone when there are no other friendly units at the same location.
707.       Mighty is a description that applies to some units.
710.       Units on the board are evaluated according to their current Might.
377.2.b.   If an Activated Ability has a condition on "using" or "playing" it, that condition must be true in
           order to activate the ability in question.
```

`Lonely Poro` (« *[Deathknell] — If I died alone, draw 1* ») et `Unsung Hero` (« *If I was [Mighty], draw 2* »)
posent leur question quand leur source est au Trash : hors du Board sa Might vaut l'imprimée (711) et sa Location
n'existe plus. `Rumble, Hotheaded` (« *Reduce its Energy cost by the Might of the unit you recycled* ») demande la
Might d'une unité partie sous le Main Deck pour payer. `Azir, Ascendant` borne son activée à « *once per turn* ».

**La mesure que le ⚖️ demandait** : la déclenchée d'un Deathknell ne se résout PAS avant tout snapshot — elle est
posée Pending (808.1.d.2), finalisée, et les deux sièges reçoivent la Priority (338.1) avant sa résolution. La
condition de l'option A (« sans schéma ») n'est donc pas remplie : un fait crié ne survit pas au pas qui l'a crié
(`EmittedEvent` `#interne`).

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.68 à 1.69**. La note VIT sur le fait (A) et voyage par le véhicule que
la charge utile d'un fait a déjà vers l'item de la Chain (`ChainItem::$facts`, schéma 1.42) — ce qui monte le
schéma est la clef nouvelle, pas un champ d'item :

- la charge utile d'un `permanent_killed` gagne **`might`** (710, un entier, posé sur toute UNITÉ qui meurt) et
  **`alone`** (740.2.a, `true` quand elle l'était, ABSENTE sinon), posées par `Kill::announce()` AVANT le
  déplacement ;
- les `choices` d'un item gagnent **`noted_might:{rang}`** → un entier : la Might de l'unité qu'un coût payé EN
  RÉSOLUTION a fait partir, écrite par l'exécuteur avant le départ et relue par le jeu en résolution que ce même
  item a parqué (`LimitedPlayCost::$reductionNotedAt`) ;
- le registre du tour gagne **`usedAbilities`** (377.2.b : « `{instance source}#{rang}` » d'une activée bornée à
  une fois par tour), ABSENTE quand aucune n'a servi, vidée avec le registre.

**Une note, écrite une fois** : `DepartureNote` est le SEUL rédacteur de ce qu'on note d'une unité qui part — sa
Might courante (710) et sa solitude (740.2.a) —, appelé par le Kill et par le recyclage payé en résolution. Le
support diffère parce que le lecteur diffère : un Deathknell lit le fait qui l'a fait partir, un jeu en résolution
lit l'item qui l'a parqué.

**Alternatives écartées** :

- *B du ⚖️ — un champ `departureNote` sur l'item* : la charge utile d'un fait voyage déjà jusqu'à l'item depuis
  la 1.42 ; un second champ dirait la même chose par deux chemins ;
- *relire la Might imprimée (711)* : un autre nombre dès qu'elle a été modifiée — une unité buffée qui meurt
  serait « pas Mighty » ;
- *évaluer la condition à la détection et stocker un booléen* : la 808.1.c fait de l'« *if* » une partie de
  l'EFFET, lu à la résolution ; ce qui est figé à la mort est la note, pas la réponse ;
- *compter les activations au registre des faits* : une activation n'est pas un fait que le corpus écoute, et
  l'y crier réveillerait des « *When you activate* » inexistants.

## Ce qu'un payload 1.68 signifie

**« *Rien n'a été noté au départ d'une unité ; aucune capacité bornée n'a servi ce tour.* »** Les deux lectures
sont **EXACTES** : le compilateur refusait `conditional:look_back`, `play:cost_reduction:stat_ref` et
`activated:use_restriction:once_per_turn`. La relecture **LÈVE** sur un `might` qui n'est pas un entier, un
`alone` qui n'est pas un booléen (`EventFact::accepts()`), un `noted_might:{rang}` qui n'est pas un entier
(`ChainItem::fromArray()`) et un `usedAbilities` qui n'est pas une liste de chaînes (`TurnLedger::fromArray()`).

## Conséquences

- `Lonely Poro` ×2 et `Unsung Hero` entrent ; toute autre condition de Deathknell garde `conditional:look_back` ;
- `Rumble, Hotheaded` ne descend que d'une couche : la note est écrite et relue, mais le Mech à jouer est une
  SECONDE désignation dans le `then` d'une porte qui désigne déjà (`cost_gated:resolution:then:play`, écart de la
  task-165) ; `Jayce, Man of Progress` ×2 partage ce refus ;
- `Azir, Ascendant` ×2 entre ; le refus neuf `ability_already_used_this_turn` (`RefusalCode`) et le motif
  `already_used_this_turn` (`UnplayableReason`, couche `restricted`) n'ont pas de phrase à l'écran
  (`plateau.md#une-fois-par-tour-au-navigateur`).
