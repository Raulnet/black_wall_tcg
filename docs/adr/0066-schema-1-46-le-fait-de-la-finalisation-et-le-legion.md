# ADR 0066 — Schéma 1.46 — le FAIT de la finalisation, et l'item né d'un `[Legion]` (329.3, 812)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 3 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-14
**Statut** : acceptée
**Décideur** : Raulnet (⚖️ n°1 et n°2 de la task-111, options A, tranchés le 2026-09-14)
**Task** : `docs/tasks/task-111-legion.md`

## Contexte

```
329.3.     A Finalized Chain Item is one that has completed step 1 of the FEPR loop.
419.4.a.   Any such triggered abilities trigger when the act of playing the card has been completed
           by the resolution of the card.
419.4.a.1. If a game effect prevents the resolution of the card—for example, because the card was
           countered—abilities that trigger on playing cards will not trigger.
812.1.     Legion is a Dependent Keyword.
812.1.b.1. Legion is functionally short for "If you have played another card this turn, this card
           gains [Text]."
812.1.c.   As long as a card different than the one with the Legion ability has been Finalized by
           you on the same turn then the Dependent Ability is Active on the card with Legion.
812.2.     All instances of Legion on cards a player controls are satisfied by that player playing a
           single card.
812.3.     Legion, and whether or not a card has Legion, is a characteristic of the card and may be
           checked or referenced by other Game Effects.
```

Huit cartes du corpus portent un `[Legion]` dont le `[Text]` est une capacité DÉCLENCHÉE
(« *When you play me, …* »), et les quatre effets qu'elles demandent étaient tous écrits. Ce qui
manquait était la lecture du mot-clef, et **le fait que la 812.1.c compte**.

**La 812.1.c compte une carte *Finalized*, pas une carte résolue**, et les deux divergent sur
exactement un cas : un sort **contré** (425) est finalisé, quitte la Chain sans résoudre, et ne crie
**jamais** `card_played` — que la task-72 a déplacé à la résolution par la 419.4.a. Lire le registre
du tour (schéma 1.35) sur `card_played` aurait donc éteint une Legion que la règle déclare Active,
sans erreur et sans trace. Aucun fait existant ne convenait : `GameEvent::Chosen` part bien du site
de la finalisation, mais **par cible retenue** — une carte sans cible n'en crie aucun, une carte à
trois cibles en crierait trois.

## Décision

Deux valeurs de plus dans deux vocabulaires fermés que le payload sérialise, et le schéma passe de
**1.45 à 1.46** :

- `GameEvent` gagne **`card_finalized`** (329.3), crié par le **seul** site du moteur où la 329.3 a
  lieu (`ChainProcess::finalize()`), un cri par **CARTE** — un item `Ability` n'en crie aucun, la
  812.1.c disant « *a card* » ;
- `TriggeredKeyword` gagne **`legion`** (812.3), donc `ChainItem::$sourceKeyword` et son jumeau
  `PendingTrigger::$keyword` peuvent le porter : l'item dit d'où il vient, ce que `hunt` et `vision`
  disent déjà des leurs.

**La condition, elle, n'est stockée nulle part** (⚖️ n°1, option A) : elle se relit au registre du
tour à l'instant où la capacité pourrait partir (`RiftboundTriggerDetector::matches()`), le régime
d'`[Empowered]` (828) et de `[Level N]` (824) mot pour mot.

**Un payload 1.45 signifie donc « *aucune carte de ce tour n'a été notée Finalized, et aucune
déclenchée n'est née d'un `[Legion]`* »**, ce qui est la lecture EXACTE : le compilateur refusait les
huit par la sorte de leur nœud (`unsupported_ability: static:triggered`), donc aucun plateau
antérieur ne pouvait en porter un — et le fait n'existait nulle part.

## Conséquences

- **une valeur de plus dans un champ existant monte la version comme une clef de plus**
  ([ADR 0023](0023-schema-1-18-keyword-accorde.md)), et la raison est celle des huit montées de
  `suspended.stage` : `GameEvent::from()` et `TriggeredKeyword::from()` **LÈVENT** tous deux sur un
  identifiant inconnu, donc un registre ou un item qu'un moteur plus récent sait écrire ne se relit
  jamais à moitié ;
- **une seule montée pour les deux valeurs** : une version dit ce qu'un payload peut PORTER, et
  celles-ci arrivent par le même commit pour la même règle — les séparer aurait daté deux états
  qu'aucun snapshot ne distingue ;
- **`legion` est le SEUL `TriggeredKeyword` dont la capacité ne soit pas au règlement**, et c'est ce
  que `synthesizesItsAbility()` sépare. Les cinq autres écrivent une capacité **constante** que
  `compileKeywordAbility()` fabrique ; le `[Text]` d'un `[Legion]` est celui de SA carte, donc son
  item porte **aussi** un `sourceAbilityIndex` et c'est le rang qui le compile. Les trois lecteurs de
  `sourceKeyword` (le ciblage, les modes, la résolution) demandent donc le prédicat là où ils
  demandaient « ce champ est-il posé ? » — les deux réponses coïncidaient tant que la famille ne
  portait que des capacités de règlement ;
- **un `[Legion]` ACCORDÉ garde le refus qu'il avait**, sous un nom (`grant_keyword:legion:dependent`) :
  avant cette montée, `GrantableKeywords::tryFrom('legion')` rendait `null` et refusait la passive.
  Accorder un mot-clef dont la capacité est *sur la carte* ne rendrait rien Actif sur un objet dont
  le texte n'écrit aucun `[Text]` — **zéro occupant mesuré**, aucun nœud du corpus n'accordant un
  `[Legion]` ;
- **la 812.2 est vraie sans une ligne** : trois Legion d'un même siège lisent le même registre et
  répondent la même chose ;
- **aucune carte du corpus n'écoute `card_finalized`**, mesuré sur les 1 180 artefacts : il n'entre
  dans aucun déclencheur, ne porte **aucune** charge utile (1.42) et n'a qu'un lecteur, le registre
  du tour ;
- **la 812.3 en tant que CRITÈRE d'une autre carte reste nommée non écrite** : « *has Legion* » n'a
  aucun occupant lisible au corpus.

## Origine

Rédigé pour la task-111 (tranche 1), d'après ses ⚖️ n°1 et n°2.
