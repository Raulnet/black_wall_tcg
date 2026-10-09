# ADR 0056 — Schéma Boardgame 1.41 — `banishment` est une valeur de `chain.items[].origin` (427, 419.1.a)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 9 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°3 de la task-94 (option A), tranché d'avance par Raulnet
**Task** : `docs/tasks/task-94-banish-puis-rejouer.md`

## Contexte

```
427.1.   Banishing is the action of placing a card from any other zone into Banishment.
427.2.   When a card is Banished it is placed directly into the Banishment zone from its origin.
427.4.   Banishing is a Limited Action.
427.4.a. Players may only Banish cards or permanents when Game Effects direct them to do so.
419.1.a. By default, a player can only Play cards from their hand or their Chosen Champion zone.
419.3.   Game effects may result in cards being played as part of their resolution.
419.3.a. This treats Play as a Limited Action.
356.1.b.1 If a card allows a player to play a card "ignoring its cost," its base Energy cost and
         base Power cost are set to zero.
```

Quatre cartes du corpus écrivent « *Banish X, **then** play it, ignoring its cost* » — `Portal
Rescue` (ogn-102-298), `Temporal Breach` (ven-066-166), `Thrill of the Hunt` (unl-184-219) et
`Arcane Shift` (sfd-200-221). La carte jouée n'est ni en main, ni en Champion Zone, ni au Trash :
elle est au **Bannissement**, où le pas précédent de la même résolution vient de la mettre.

`ChainItem::$origin` portait trois valeurs — `hand`, `champion_zone` (419.1.a) et `trash` depuis le
schéma 1.32 (829.1.b). Aucune ne décrit cette carte, et `PlayCard::originZone()` est un `match` qui
**LÈVE** : une quatrième origine ne pouvait pas être posée sans être déclarée.

## Décision

`chain.items[].origin` PEUT désormais porter `banishment`, et `Boardgame::SCHEMA_VERSION` passe à
**1.41**.

L'alternative écartée (option B) était de rejouer « depuis nulle part », avec `origin: null` : ce
`null` dit déjà « *cet item est une capacité* » (schéma 1.14), et une reprise (444.2.a → 358.5) ne
saurait pas où rendre la carte.

## Conséquences

- **Un payload 1.40 se lit « *aucune carte n'a été jouée depuis le Bannissement* »**, ce qui est la
  lecture EXACTE : le compilateur refusait tout `play` lié à un `banish`, donc aucun item ne pouvait
  porter cette origine ;
- **une valeur de plus dans un champ existant fait monter la version comme une clef de plus** — la
  doctrine de l'[ADR 0023](0023-schema-1-18-keyword-accorde.md), appliquée ici exactement comme la
  [1.32](0043-schema-1-32-alternate-play-cost.md) l'avait fait pour `trash` :
  `ChainItem::fromArray()` relit ce champ par `ZoneId::from()`, qui **lève** sur un identifiant
  inconnu, donc un snapshot écrit par un moteur plus récent n'est jamais lu à moitié ;
- **elle est la plus CONDITIONNELLE des quatre, et d'un cran de plus que le Trash.** La 419.1.a
  n'ouvre le Bannissement à personne et la 427.4.a réserve le Banish aux Game Effects : le Trash est
  ouvert par une **offre** (un `[Flow]`, 829.1.b) ou par une **clause** qui le nomme (419.3), là où
  celui-ci n'est ouvert que par le pas **LIÉ** d'un `banish` de la même résolution (359.3.e.14). Le
  lien est vérifié à la COMPILATION — un `target_binding` dont le pas lié n'est pas un `banish` est
  refusé par son nom (`play:binding:{effet}`) —, sans quoi une carte liée à un `kill` se rejouerait
  depuis le Trash sans que rien ne l'ait dit ;
- **`PlayCard::originZone()` gagne son quatrième bras alors qu'il n'a AUCUN occupant**, et c'est
  délibéré : seul un permanent est joué depuis le Bannissement (⚖️ n°1 de la task-88), or un
  permanent résout dès sa finalisation (337.2), donc son item n'est jamais *Pending* et aucune
  reprise ne le défait. Le bras est écrit parce que le `match` **lève** — l'omettre ferait planter
  le jour où un sort y passera, ce que la pile de continuations ouvrira ;
- **aucun snapshot ne peut la porter à un instant observable**, pour la même raison, et c'est nommé
  plutôt que caché. La version monte quand même : « *une version dit ce qu'un payload peut PORTER*,
  pas ce que le moteur en fait ».
