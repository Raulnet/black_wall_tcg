# ADR 0108 — Schéma 1.74 — banni avec, et la capacité d'une unité

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-01
**Statut** : acceptée
**Décideur** : Raulnet pour la provenance d'un bannissement (⚖️ n°1 de la task-167, tranché en A : « *une provenance sur la carte bannie (`banishedBy: instanceId`), schéma + ADR, relue par tout effet "banished with this"* ») et pour le Prevent de `Counter Strike` (⚖️ n°1 de la task-170, tranché en A : « *écrire `prevent` comme une entrée retardée consommée au premier dégât* ») ; cadrage de la task-170 pour le reste (« *UN SEUL numéro pour la task même si plusieurs points montent le schéma* »)
**Task** : `docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md`

## Contexte

```
427.3.     Cards and effects can refer to cards that were banished by the same object.
427.3.a.   Separate instances of an object or effect banishing cards do not reference other banished cards by objects of the same name …
395.       In order for a set of Abilities to be Linked, they must be present in the printed Effect or Rules Text of the same Game Object … Example: The Zero Drive …
397.       A component Linked Ability that references a Game Object affected by another Ability in the set may only interact with Game Objects affected by the Abilities it is Linked with.
355.6.     Targeting
437.7.     Prevent is a Delayed Replacement Effect.
```

`The Zero Drive` : « *[3][M], Banish this: Play all units banished with this, ignoring their costs* », son Effect
Text « *[Deathknell] — Banish me* ». « *With this* » nomme les cartes que CE MÊME objet a bannies (427.3,
427.3.a) — le Deathknell que l'Effect Text appose au porteur en fait partie, la 395 l'écrit en toutes lettres.
Rien sur le plateau ne disait QUI avait banni une carte : une fois au Bannissement, elle est une carte parmi
d'autres.

`Prodigal Explorer` : « *Use only if you've chosen enemy units and/or gear twice this turn with spells or UNIT
abilities* ». Le registre du tour note chaque choix (`chosen`, la sorte de l'item en `cause_kind`), mais
`ability` ne dit pas de QUEL objet : la source d'une capacité peut quitter le Board avant qu'on relise le registre.

`Counter Strike` : « *The next time that unit would be dealt damage this turn, prevent it* ». La 437.7 en fait un
Replacement retardé, et l'entrée retardée existe depuis la 1.38 — sa recette se recompile depuis la carte.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.73 à 1.74**, un seul numéro :

- **`banishedBy`** sur une carte (`CardInstance` `#banni-par`) — l'instance de l'objet dont l'instruction l'a
  bannie, posée par `Banish::byInstruction()` quand l'instruction nomme son objet, effacée par le changement de
  zone suivant (124). ABSENTE quand `null`. Le Deathknell d'Effect Text bannit au nom de l'ATTACHÉ (l'item porte
  l'attaché en source) ; un coût « *Banish this* » ne pose rien (un coût n'est pas « *with this* »).
- **le fait `cause_unit`** d'un `chosen` (`EventFact` `#la-capacite-dune-unite`) — `true` quand la capacité qui a
  choisi est celle d'une unité (141), ABSENT sinon. Posé par `ChainProcess::finalize()`.
- **trois familles de clefs d'item**, opaques par contrat (355.15) et nommées ici parce qu'un payload les porte :
  `created:{rang}:{n}` (les N objets qu'un rang a créés, `Arise!`), `banished_played:{rang}:{instance}` et
  `banished_playing:{rang}` (la carte bannie qu'un rang joue, `PlayCard` `#chaque-carte-bannie`).

**Le Prevent de `Counter Strike` ne monte RIEN** : c'est une DIXIÈME charge utile de `DelayedInstruction`
(`#prevenir-le-prochain-degat`), recompilée depuis la carte ; l'entrée `first` / `this_turn` qui surveille l'unité
existe depuis la 1.38. Le ⚖️ n°1 disait « *schéma si l'entrée porte un champ neuf* » : elle n'en porte aucun.

Un payload 1.73 se lit « ***rien n'a été banni avec un objet, aucun choix par la capacité d'une unité, un objet
créé par rang*** », lecture EXACTE : le compilateur refusait `activated_cost:banish`,
`activated:use_restriction:event_occurred` et `repeat:times:for_each`. La relecture **LÈVE** sur un `banishedBy`
qui n'est pas un identifiant et sur un `cause_unit` qui n'est pas un booléen.

## Conséquences

- Toute instruction de bannissement note désormais son objet, pas seulement celles de `The Zero Drive` : la 427.3
  est générale, et le premier lecteur d'un autre Set la trouvera écrite.
- « *Play all units banished with this* » joue chaque carte au MÊME rang, une case par carte (355.2.a), dans l'ordre
  des Bannissements — la règle n'en écrit aucun ; l'écart est nommé chez `PlayCard`.
- Un choix re-posé par la 754 (`ChainProcess::announceNewTargets()`) ne porte pas `cause_unit` : ce site n'a pas
  la lecture des caractéristiques imprimées. Aucune carte du corpus ne recible par la capacité d'une unité.
