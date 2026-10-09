# ADR 0071 — Schéma 1.50 — le TOUR où une carte a été cachée (421, 811.1.b)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-16
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°2 de la task-134, option A, tranché le 2026-09-16)
**Task** : `docs/tasks/task-134-cacher-une-carte.md`

## Contexte

```
421.1.   Hiding a card is the act of placing a card facedown at a Battlefield you control.
421.2.   Hiding is a Discretionary Action.
421.4.   If a facedown card would change zones or if the game ends, its owner reveals it.
107.3.b. Each Facedown Zone has a maximum occupancy of one card.
107.3.c. Cards can only be placed in or occupy the Facedown Zone if the controller of the card
         also controls the associated Battlefield.
811.1.b. It is functionally short for "While this card is in your hand or in your Champion Zone
         on your turn during an Open State, you may pay [A] to hide this facedown at a
         battlefield you control that doesn't already have a facedown card hidden there for as
         long as you control that battlefield. Beginning on the next turn, this gains [Reaction]
         and you may play this, ignoring its base cost."
811.6.   A card that is Hidden gains Reaction while facedown or played from facedown …
```

`Battlefield::$facedownZone` existe depuis la task-06 et se sérialise dans les deux sens ; le **seul
appelant** de son `add()` était sa propre relecture — la Game Action Hide n'était pas écrite, et
`src/Plugin/Riftbound/.agent/plateau.md#garnison-et-hiddingzone` le disait en toutes lettres (« servie VIDE, rien ne peut
la remplir »). La task-134 écrit la première moitié de la 811 : le geste qui peuple la zone.

La 811.1.b ouvre le jeu « ***beginning on the next turn*** ». C'est une **comparaison** entre deux
nombres : le tour courant, que `Boardgame::turnNumber()` porte, et le tour où la carte est arrivée
dans la Facedown Zone, qui n'est écrit **nulle part**. Le registre du tour (schéma 1.35) ne porte
qu'**UN** tour et se vide à chaque changement (317.2), donc « cachée à un tour antérieur » y est
illisible : une carte face cachée depuis trois tours ne laisse aucune trace de son arrivée, et un
snapshot rechargé ne saurait pas si elle est jouable.

## Décision

**⚖️ n°2 (option A) — ce qui se STOCKE est le tour où la carte a été cachée, et c'est un schéma.**
`CardInstance::$hiddenAtTurn` porte ce nombre, et `Boardgame::SCHEMA_VERSION` passe de **1.49 à
1.50**. La raison est le contrat de `.agent/database.md` — « *un snapshot est suffisamment complet
pour reconstituer une partie depuis ce point sans aucune autre donnée* » : sans ce champ, le seul
état qui dise quand la carte est arrivée là est un tour que le plateau a déjà oublié.

**L'option B — relire le registre du tour** — est refusée par sa propre définition : le registre est
la liste des faits du tour **courant** (383.1.b), appendue au seul site d'émission et vidée là où
`scoredThisTurn` l'est. Un fait de trois tours plus tôt n'y est pas, et l'y garder ferait du
registre un journal de partie — c'est-à-dire l'`events[]` que `docs/getdesign.md` §12.12 interdit.

**Un payload 1.49 signifie donc « *aucune carte n'est face cachée, et rien ne pouvait l'y mettre* »**,
ce qui est la lecture **EXACTE** et non un défaut : la zone existait, elle se sérialisait, et son
unique écrivain était sa relecture.

**« *Rien ne pouvait l'y mettre* » parle des PARTIES, jamais des payloads**, et la distinction se
mesure : un plateau **monté à la main** — un test, un scénario — peuple cette zone depuis la
task-06, puisqu'elle se relit. C'est précisément ce que le refus ci-dessous attrape, et il l'a
attrapé le jour même : `BoardgameSerializationTest` en posait un, et il a rougi.

```
InvalidArgumentException: Rule 811.1.b: a facedown card carries the turn it was hidden on (i-hidden).
```

**Ce qui NE monte PAS avec elle est le `[Reaction]` de la 811.6.** Il se **dérive** d'« être dans une
Facedown Zone » et se lira par la 135 le jour où jouer depuis la face cachée sera écrit (task-135).
Un champ de plus en ferait une seconde vérité sur un fait que la zone porte déjà — la stance de
`TurnState` (310, dérivé de la Chain) et de `Battlefield::showdownIsStaged()` (323.8).

## Conséquences

- **la relecture LÈVE quand la clef manque sous une carte d'une Facedown Zone** (`CardInstance`
  `#une-carte-cachee-muette-leve`), la stance de `ResourcePurpose::fromArray()` (1.45), de
  `GrantableKeywords::from()` (1.18) et du `declared` de la 1.48 : une carte face cachée sans tour
  d'arrivée est une carte dont la 811.1.b ne saurait **jamais** dire si elle est jouable, et le
  silence durerait jusqu'à ce que quelqu'un essaie ;
- **la clef est ABSENTE partout ailleurs**, la stance de `declared` (1.48), des `facts` (1.42) et
  des `pockets` (1.45) : un snapshot d'une partie où personne n'a caché reste byte pour byte celui
  d'un moteur 1.49. Et ce n'est pas théorique — **aucune politique CPU ne cache**
  ([ADR 0065](0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)), donc
  **aucune** partie mesurée n'écrit ce champ ;
- **elle tombe en QUITTANT la Facedown Zone** et non à la ligne Board / Non-Board des cinq états que
  la 124.1 efface (`CardInstance::moveTo()`) : ce n'est pas une modification temporaire, c'est le
  fait d'être *là*. Une Facedown Zone est **sur le Board** (107.3), donc la condition de la 124.1
  est fausse pour un retrait vers la Base et vraie pour un retrait vers le Trash — une seule des
  deux aurait effacé le champ, ce qui est exactement le genre d'écart qu'on ne voit pas ;
- **rien d'autre ne se stocke**, et surtout pas le **coût** d'un Hide : le `[A]` de la 811.1.b est
  écrit dans la règle, l'alternative de `Swift Scout` se relit de l'artefact à chaque question
  (131.4, la stance de `CostModifier` `#derive-jamais-stocke`), et un `CardCost` posé sur le plateau
  ferait payer un tarif qui n'existe plus ;
- **`GameEvent::CardHidden` (421) n'ajoute aucun champ** : le fait est crié avec la carte pour
  source et le siège qui cache, la forme d'un `card_discarded` (422.1.b), et `UnemittedEvent`
  perd son `case` du même coup — un verdict `NoProducer` est **daté du moteur qui le porte**.

## Origine

Rédigé pour la task-134 (tranche 1), d'après son ⚖️ n°2.
