# ADR 0072 — Schéma 1.51 — la FACE CACHÉE comme origine d'un acte de jeu (811.1.b, 419.1.a)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-16
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°2 de la task-135, option A, confirmé d'avance le 2026-09-16)
**Task** : `docs/tasks/task-135-jouer-depuis-la-face-cachee.md`

## Contexte

```
419.1.a.   By default, a player can only Play cards from their hand or their Chosen Champion zone.
811.1.b.   … Beginning on the next turn, this gains [Reaction] and you may play this, ignoring its
           base cost.
811.1.c.3. Playing a card from facedown (or "from Hidden") does open a chain.
811.1.d.   Some choices made while playing a card from Hidden are restricted to the battlefield
           where it was hidden.
811.6.     A card that is Hidden gains Reaction while facedown or played from facedown, and may be
           played any time a card with Reaction may be played as a result.
811.6.a.   The property is granted to the card in its facedown state, and is not publicly known.
```

La task-134 a écrit la **première** moitié de la 811 : le Hide peuple `Battlefield::$facedownZone`
et `CardInstance::$hiddenAtTurn` dit quand (schéma 1.50,
[ADR 0071](0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md)). La seconde moitié est la phrase
ci-dessus — « *you may play this* » —, et elle fait de la Facedown Zone une **origine** d'acte de
jeu que la 419.1.a n'ouvre à personne « *by default* ».

`ChainItem::$origin` (419.1.a) porte déjà quatre valeurs : la main, la Champion Zone (1.14), le
Trash (1.32, un `[Flow]` de la 829) et le Bannissement (1.41, le pas LIÉ d'un `banish` de la 427).
`ZoneId::FacedownZone` **existe** dans le vocabulaire fermé depuis toujours — c'est une zone du
Board (107.3) — et n'avait simplement aucun écrivain de ce côté-là.

## Décision

**⚖️ n°2 (option A) — l'ORIGINE est une VALEUR DE PLUS de `chain.items[].origin`, et c'est un
schéma.** `ChainItem::$origin` peut désormais valoir `ZoneId::FacedownZone`, et
`Boardgame::SCHEMA_VERSION` passe de **1.50 à 1.51**.

**L'option B — un booléen `fromFacedown` posé à côté** — est refusée parce qu'elle ferait **deux
champs pour une question**. L'origine d'un acte de jeu est déjà un vocabulaire fermé que quatre
familles partagent, et trois lecteurs l'interrogent : la **reprise** (`PlayCard::originZone()`,
444.2.a / 358.5, qui doit rendre la carte à sa Facedown Zone), le **prix** (le site unique du Total
Cost, à qui la 811.1.b fait ignorer le coût de base — 356.1.b) et la **circonstance** d'un
déclenchement (`origin: facedown` / `hidden` / `not_hand`, sept écoutantes du corpus). Un booléen
aurait obligé chacun des trois à lire deux champs et à décider lequel gagne.

**Une valeur de plus dans un champ existant monte la version comme une clef de plus** — la doctrine
de `.agent/database.md`, posée par l'[ADR 0023](0023-schema-1-18-keyword-accorde.md) et appliquée
depuis par les 0027, 0029, 0033 et 0060 —, et la relecture **LÈVE** sur un identifiant inconnu
(`ZoneId::from()`), donc un item écrit par un moteur plus récent ne se relit jamais à moitié.

## Ce qu'un payload 1.50 signifie

**« *Aucune carte n'a été jouée depuis la face cachée.* »** C'est la lecture **EXACTE** et non un
défaut, et c'est mesurable dans le code de la 134 : `PlayCard::fromOrigin()` n'ouvrait la Facedown
Zone à aucun appelant — la liste est celle de la 419.1.a plus deux zones **conditionnelles** que
l'offre ou un pas lié ouvrent —, et `RiftboundPlayableCards::verdicts()` balayait la main, la
Champion Zone et le Trash, jamais une Facedown Zone.

**Un plateau MONTÉ À LA MAIN ne pouvait pas le porter non plus**, à la différence de ce que la 1.50
a rencontré : `ChainItem::fromArray()` relit `origin` par `ZoneId::from()`, qui acceptait déjà
`facedown_zone` — mais aucun test du dépôt n'en écrivait un, parce qu'aucun chemin ne l'aurait
finalisé. La version monte pour ce qu'un payload peut **PORTER**, l'ADR 0024 lu à l'endroit.

## Ce qui NE monte PAS avec elle

**Le `[Reaction]` de la 811.6 ne se stocke pas.** La règle dit « *gains Reaction **while facedown**
or played from facedown* » : la permission est une propriété de l'ÉTAT — être dans une Facedown
Zone —, donc elle se dérive à chaque question (`RiftboundEffectCompiler::wouldHaveReaction()`, la
surcharge que l'[ADR du ⚖️ n°2 de la task-28](0033-schema-1-20-ganking-accorde.md) avait posée pour
`[Ambush]` et dont le docblock annonçait ce cas depuis la task-29). La 811.6.a la rend **privée**,
ce qui est une propriété de plus à ne pas sérialiser : un champ posé sur l'objet serait lisible dans
`state`, servi brut ([ADR 0012](0012-state-reste-servi-tel-quel.md)).

**Les bornes de la 811.1.d ne se stockent pas** — ni la destination FORCÉE (811.1.d.1), ni les
cibles bornées au Battlefield (811.1.d.2). Elles se **relisent** de l'item : son `origin`
(`facedown_zone`) plus sa Location, que la 355.15 y fige déjà. Rien d'autre n'est nécessaire, et un
champ de plus serait une seconde vérité sur un fait que deux champs disent ensemble.

**L'origine que le FAIT transporte ne se sérialise pas non plus.** Sept cartes du corpus écoutent
« *when you play a card from face down* » (et ses deux autres impressions), donc le cri de
`card_played` (419.4.a) doit dire d'où. `EmittedEvent::$playedFrom` le porte — et il est le seul de
ses six champs absent de `jsonSerialize()` et de `fromArray()`, parce que son unique lecteur
(`RiftboundTriggerDetector`) vit dans le **même pas** que son unique écrivain (`PlayCard`) et que
`drainEvents()` lit ET vide. C'est la stance de `CardInstance` `#la-case-davant`, et c'est ce qui
garde **une** montée de version pour cette task au lieu de deux.

## Conséquences

- `PlayCard::fromOrigin()` gagne une **cinquième** zone, aussi conditionnelle que les deux
  précédentes : elle n'est ouverte que pour une carte que l'offre y a nommée (une carte cachée à un
  tour antérieur, 811.1.b), jamais parce qu'elle s'y trouve ;
- `PlayCard::originZone()` gagne la branche que son `match` qui LÈVE réclamait : une reprise
  (444.2.a) rend la carte à la Facedown Zone du Battlefield que sa Location nomme ;
- le site unique du Total Cost lit l'origine et applique `BaseCostWaiver::All` (356.1.b) — donc
  l'offre, la reprise d'un item Pending et le paiement chiffrent **le même** zéro, sans qu'un
  argument traverse trois couches ;
- trois valeurs de `TriggerOrigin` deviennent lisibles (`facedown`, `hidden`, `not_hand`), et la
  dernière n'est **pas** l'union des deux premières : le Trash, la Champion Zone et le Bannissement
  la satisfont aussi.
