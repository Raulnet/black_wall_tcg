# ADR 0130 — Schéma 1.90 — nommer en résolution, mémorisé sur l'instance

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 1 cité ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-08
**Statut** : acceptée
**Décideur** : la task-204 (plan 31, regroupement n°1 de la 201), sans ⚖️ — l'énumérateur des noms de sorts lit le corpus entier parce que la 762 le dit ; un seul numéro de schéma d'état pour la task.
**Task** : `docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md`

## Contexte

```
762.   When instructed to name a card, a player must name a card that is legal in the Format being played.
762.2. A player cannot choose the name of a token when instructed to name a card.
763.   When instructed to name a tag, a player cannot choose to name a tag that does not exist on cards or
       tokens in Riftbound.
763.1. The following tags exist in Riftbound: …
477.1.b. Copy effects are applied in this layer.
718.1. A card remains in this state until Detached.
```

Trois cartes sur deux Sets posent la même question — une valeur choisie pendant une résolution, hors de toute
cible, qu'une capacité de la même carte relit plus tard : un nom de sort (`Fallen Feline`, « *When you play me, name a
spell* »), un tag (`The List`, « *As you play this, name a tag* »), une autre unité amie (`Shady Spectacles`, « *As
this is attached to a unit, choose another friendly unit. The equipped unit becomes a copy of that unit for as long as
this is attached to it* »). Le moteur savait suspendre une résolution pour une carte, une case, un coût, une
répartition ; il ne savait pas suspendre pour NOMMER, et aucun champ ne gardait ce qui avait été nommé — la réponse
n'est écrite nulle part ailleurs une fois la résolution finie.

## Décision

**Schéma d'état 1.90**, trois choses qu'un payload peut désormais PORTER :

1. **l'arrêt `suspended.stage: naming`** (`SuspensionStage::Naming`, 762) — une RÉSOLUTION arrêtée pendant que son
   contrôleur nomme une valeur dans un vocabulaire FERMÉ (`NamingVocabulary` : `spell_name`, `tag`,
   `other_friendly_unit`), énuméré par le moteur et jamais saisi libre. La réponse est un rang dans l'énumération
   (`name:{étape}:{k}`), la reprise repart au rang suivant ;
2. **la clef d'instance `named`** (`CardInstance` `#ce-qui-a-ete-nomme`) — ce que l'objet a nommé, clefé par la
   capacité qui a nommé (`rules_text:0`) : `{vocabulary, value}`. ABSENTE quand vide ; un objet qui franchit la ligne
   Board / hors Board l'oublie (124.1) ;
3. **la clef de copie `copyOf.whileAttachedBy`** (`CopyOf` `#tant-que-attache`) — l'attaché qui TIENT une copie
   (477.1.b, 718.1). Le Cleanup rend l'objet à ce qu'il était dès que cet attaché ne l'est plus à lui.

Un payload 1.89 se lit « ***rien n'a été nommé, toute copie est permanente*** », lecture EXACTE : le compilateur
refusait `name_tag` et `static:choose`. La relecture **LÈVE** sur un arrêt inconnu (`SuspensionStage::from()`), un
vocabulaire inconnu (`NamingVocabulary::from()`), une clef qui n'est pas une adresse de capacité, et un
`whileAttachedBy` qui n'est pas un identifiant.

**Trois énumérateurs, un seul lecteur chacun** (`RiftboundNamingChoice`) : les noms DISTINCTS de toutes les cartes de
sort du corpus, sans jeton (762, 762.2 — « *legal in the Format* » est tout le corpus, pas la main ni le deck) ; tout
le vocabulaire de `TagVocabulary` (763.1) ; les autres unités amies du Board par `EffectExecutor::otherFriendlyUnits()`,
que l'arrêt et la garde lisent aussi.

**Une politique CPU nommée** (`MostReadNamingPolicy`, ADR 0065) lit une vue publique — les sorts que l'adversaire
montre dans ses zones publiques, les tags que portent ses unités du Board, la Might des unités amies — et AVOUE
(`first_offered_name`) quand aucune lecture ne tranche. La bonne politique viendra des simulations.

## Conséquences

- La SEPTIÈME source du genre d'attente `choice` : `awaiting.detail` y porte `vocabulary` et `options`
  (`{rank, value, label}`), servi aux deux sièges (Information Publique, 107.1.d). Un vocabulaire de ~260 noms est une
  remontée d'écran consignée dans `plateau.md`, pas une décision de moteur.
- Le moment du choix est celui de l'item qui résout : la déclenchée de pose (« *When you play me* », et « *As you play
  this* » que la grammaire écrit comme une déclenchée de pose, l'écart de `OptionChoiceShape` `#le-moment`) ou
  l'`[Equip]` qui attache (« *As this is attached* »). Le mécanisme ne dépend d'aucune des trois cartes : pour X
  vocabulaire, pour X moment.
- `Deceiver` (la source de copie « *another unit there* ») pourra réemployer la mémoire ; ce n'est pas écrit ici.
