# ADR 0114 — Schéma 1.79 — le lieu d'un fait, la carte défaussée et la copie

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 6 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-10-06
**Statut** : acceptée
**Décideur** : cadrage de la task-181 — « *Schéma probable (la marque de copie, le lieu dans les faits d'un Stun ou
d'un Move s'il n'y est pas) — un numéro, un ADR* » ; ⚖️ n°1 tranché en A par Raulnet le 2026-10-06 (la copie est une
caractéristique DÉRIVÉE de l'instance, relue par tout lecteur des caractéristiques imprimées, sans dupliquer le texte)
**Task** : `docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md`

## Contexte

```
383.4.a.     Play Effects are Triggered Abilities whose Condition includes the Permanent … being played.
387.1.b.     "Do the following" … The effect will specify which of the related Reflexive Triggers will go on
             the chain when the condition is met.
422.1.a.     The player who is performing the discard chooses which card(s) … to discard.
423.1.       Stunning is the act of applying the Stunned status to a Unit.
477.1.b.1.   When one Game Object becomes a copy of another, all copyable traits replace or are added to those of
             the original Game Object as specified by the Game Effect directing the Copy.
477.1.b.1.a. Copyable traits are: Name Super Type Type Tags Cost Domain Rules Text
```

Trois textes d'UNL demandaient chacun un fait qu'aucun champ du plateau ne portait :

- `Vex, Mocking` — « *When you [Stun] an enemy unit at a battlefield, you may move me to THAT battlefield* » : le lieu
  où le Stun est arrivé. L'unité étourdie peut mourir ou bouger avant la résolution, et le plateau ne dit plus où le
  fait a eu lieu ;
- `Hwei, Brooding Painter` — « *based on the discarded card's type* » : la carte que la défausse a envoyée au Trash.
  La défausse en résolution (422.1.a) ne laissait aucune trace de LAQUELLE, et le registre du tour dirait une carte
  défaussée plus tôt quand la main était vide ;
- `Keeper of Masks` — « *They become copies of me* » : un objet devenu la copie d'un autre.

## Décision

`Boardgame::SCHEMA_VERSION` passe de **1.78 à 1.79**, un seul numéro pour la task :

- **le fait `at`** (`EventFact::At`, `EventFacts::at()`) — la Location de l'objet du fait au moment du fait,
  `base:{siège}` ou `battlefield:{rang}`, posée par le site unique du Stun (`Stun::perform()`) ; relue par la
  destination « *with it / that battlefield* » (`EffectExecutor` `#avec-lobjet-du-fait`) avant le plateau ;
- **les clefs d'item `discarded:{rang}:{instance}`** (`ChainItem` `#la-carte-defaussee`) — la carte que la réponse à
  la question de la 422.1.a a défaussée à ce rang, relue par le Reflexive Trigger qui choisit sa branche par le type
  (`ReflexiveTriggerInstruction` `#le-type-du-defausse`) ;
- **la marque `copyOf`** d'une `CardInstance` (`{ownCardId, ownMight}`, `CopyOf`
  `#la-copie-est-une-caracteristique-derivee`) — l'objet est devenu une copie : son `cardId` est celui de ce qu'il
  copie, la marque garde ce que la 477.1.b.1.a ne copie pas (sa Might) et ce qu'il était.

Chacune n'est écrite que là où son fait a eu lieu : une partie sans Stun, sans défausse en résolution et sans copie a
des payloads identiques à ceux d'un 1.78.

Un payload 1.78 se lit « ***aucun Stun n'a noté son lieu, aucune carte défaussée n'a choisi de branche, aucun objet
n'est la copie d'un autre*** », lecture EXACTE : le compilateur refusait
`optional:move:to:battlefield:ref:location_of_event_param`, `type_branch` et
`create_token:undescribed_might:Reflection`, donc aucun lecteur ne demandait ces faits. La relecture **LÈVE** sur un
`at` qui n'est pas une Location, une clef `discarded:` dont la valeur n'est pas une chaîne et une marque `copyOf`
malformée.

**La copie n'ajoute aucun lecteur** (⚖️ n°1 en A) : les traits copiables sont exactement ceux qu'un `cardId` porte au
corpus, donc l'objet devenu copie porte le `cardId` de ce qu'il copie (`CardInstance::becomingACopyOf()`, la même
instance réécrite par sa propre sérialisation) et chacun des lecteurs de `TextCopies` lit le texte copié par le
chemin qu'il lisait déjà. Seule la Might, que la 477.1.b.1.a ne copie pas, se lit sur la marque
(`ReadsDeclaredCharacteristics::mightOf()`).

## Conséquences

- Une `Reflection` copie de `Keeper of Masks` a son nom, ses types, ses tags, son coût, son domaine et son Rules Text
  — `[Hidden]`, `[Temporary]` et sa Play Effect, qui ne repart pas : la copie n'est pas JOUÉE — et 0 Might (187.6).
- Une copie de copie copie les traits REÇUS (477.1.b.1.b) : le `cardId` déjà réécrit ; la marque garde l'origine.
- `Mirror Image` et `Deceiver` ne sont pas portés par ce code : copier un AUTRE objet que la source demanderait une
  désignation de plus, et l'artefact de `Mirror Image` pose la copie sur l'unité choisie au lieu du token
  (`become_copy_of:source`). `Deceiver` bute avant, sur sa défausse optionnelle (`optional:discard:suspends`).
- L'écran montre une copie comme la carte qu'elle copie, sans dire qu'elle est une Reflection — consigné dans
  `src/Plugin/Riftbound/.agent/plateau.md` `#une-copie-a-lecran`.
