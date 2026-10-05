# Task 183 — UNL, rangs 118 à 142 : d'Elder Dragon à Heedless Resurrection

**Cadrée le 2026-10-06 (plan 29, cinquième task)**, part au merge de la 182. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

Cette task est **celle des coûts additionnels** : quatre textes en portent un (XP, rune, kill, et
un `[Repeat]`), et deux font jouer une carte **sans son coût** — l'une par l'adversaire.

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Elder Dragon (×2) | 118 | unité | `unsupported_ability` | `static:lethal_damage_override` | Baron Do Mf Things, Jayce Aurora Blue 1, Voilbear Dragon Storm |
| Crescent Guardian | 122 | unité | `unsupported_ability` | `static:additional_cost` | — |
| Isolate | 124 | sort | `unsupported_effect` | `move:from:battlefield:chosen` | — |
| Existential Dread | 134 | sort | `unsupported_node` | `conditional:replaces_previous:then:differs` | Vex Champion Deck, Vex Spiderlings |
| Insightful Investigator | 135 | unité | `targeting_effect` | `choose:zone:owner:target_binding` | — |
| The List | 138 | gear | `unsupported_node` | `name_tag` | — |
| Bone Skewer | 139 | sort | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | Baron Do Mf Things, Teemo Turbo Tempo |
| Conscription | 140 | sort | `targeting_effect` | `conditional:then:choose` | — |
| Evelynn, Entrancing | 141 | unité Champion | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` | Vex Champion Deck |
| Heedless Resurrection | 142 | sort | `targeting_effect` | `play:filter:statComparisons:energy_cost` | Endless Jinx, Baron Do Mf Things |

Dix textes, onze impressions ; six sont jouées par une liste de référence.

## 1. Elder Dragon — « *Any amount of your damage is enough to kill enemy units. When you play me, choose up to one enemy unit at each location. Deal 1 to them.* » (142.4, 323.5, 465.2.c.5, 417)

Une passive qui **redéfinit le létal** : pour les dégâts dont le contrôleur est la source, toute
quantité est létale sur une unité ennemie. Relever où le moteur décide qu'un dégât est létal
(142.4 à la lecture, 323.5 au Cleanup, 465.2.c.5 à l'assignation de Combat — trois sites, comme le
Prevent de la 170) : c'est une **règle de létal par source**, à poser à un seul endroit que les
trois lisent. Le Play Effect : « up to one … at each location » est un choix par lieu (355.13),
puis un Deal collectif — qui, avec la passive, tue tout ce qu'il touche. Trois listes la jouent.

## 2. Crescent Guardian — « *If you've played a spell this turn, you may pay [Chaos] as an additional cost to play me. If you do, I enter ready.* » (356.2.b, 356.2.b.1, 356.4.f.1, 805.2.b, 369.3)

Un coût additionnel optionnel **sous condition d'un fait du tour** (un sort joué par le contrôleur,
au registre) — l'Accelerate (805) à condition. Le coût optionnel existe (126) ; la condition d'offre
manque. « *If you do* » : payé = décidé (356.4.f.1), l'entrée prête est le Replacement retardé de
la 805.2.b.

## 3. Isolate — « *Move an enemy unit from a battlefield to its base. Then, if there's an enemy unit alone at that battlefield, draw 1.* » (420.1, 740.2.a)

Un Move **vers la base** d'une unité ennemie prise à un battlefield (origine contrainte, destination
dérivée : sa base), puis une condition sur **le lieu d'origine** après le Move (« alone », 740.2.a :
aucune autre unité amie au même lieu — « amie » du point de vue de l'unité restée). Le lieu
d'origine d'un Move au registre, comme Lillia (181).

## 4. Existential Dread — « *[Action]. [Repeat] [2]. [Stun] an attacking enemy unit. If it's already stunned, return it to its owner's hand instead.* » (820, 423.1.a.1, 369.1)

Un « instead » sur l'**état** de la cible (déjà Stunned, 423.1.a.1 : un Stun sur une unité étourdie
ne fait rien) : la cible est une unité **attaquante** (filtre d'état de Combat), et c'est le `[Repeat]`
qui donne son sens à la carte — la seconde exécution trouve la cible étourdie par la première et la
renvoie en main (820.2 : les choix se refont, 820.2.a). Le `replaces_previous` existe (179) ; la
condition d'état `stunned` sur la cible liée manque. Deux listes.

## 5. Insightful Investigator — « *When you play me, choose an opponent. They reveal their hand. You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1.* » (424.3.a, 730.2, 355.10.a)

Révéler la main existe (97) ; le coût optionnel en résolution existe (117, `ResolutionCost`) — en
**XP** ici (730.2), relever si `ResolutionCost` sait dépenser de l'XP. La cible est **dans la main
adverse révélée** (355.10.a : révélée, elle est choisissable) ; la défausse est accomplie par
l'adversaire (411), puis sa pioche.

## 6. The List — « *As you play this, name a tag. [E]: Give a unit with the named tag -2 [M] this turn.* » (763, 148)

**Nommer un tag** au jeu (763 : un tag qui existe sur une carte ou un jeton) — un choix dont les
options sont **tout le vocabulaire des tags** (`TagVocabulary`, 113), mémorisé sur l'instance
(schéma : le tag nommé). L'activée filtre sur ce tag mémorisé. `Ivern, Friend to All` (177 : « choose
Bird, Cat, Dog, or Poro ») est le même choix restreint à quatre options — écrire le nommage pour X.

## 7. Bone Skewer — « *[Hidden]. Choose a battlefield. An opponent reveals their hand. You may choose a unit from it. They play that unit to that battlefield, ignoring any and all costs. When they do, [Stun] it.* » (424.3.a, 411, 349, 423.1)

Une carte jouée **par l'adversaire**, depuis sa main révélée, **sans coût**, à un lieu choisi par le
lanceur : le jeu par un autre siège d'une carte désignée existe (le sort joué en résolution par la
frame parquée, ADR 0070, 161 ; `ignoresCost`, 135) — ici le contrôleur de l'item n'est pas celui
qui joue (`playedBy`, 162). « When they do » : un déclencheur lié à ce jeu (390.5), qui étourdit
l'unité entrée. Deux listes.

## 8. Conscription — « *You may spend 5 XP as an additional cost to play this. Choose an enemy unit at a battlefield with 3 [M] or less. If you paid the additional cost, choose any enemy unit at a battlefield instead. Take control of it, exhaust it, and recall it.* » (356.2.b, 730.2, 355.9.b, 455, 456)

Un coût additionnel optionnel **en XP** (730.2), et une cible dont le **filtre dépend du coût payé**
(« instead » : la borne de Might tombe) — `foldPaidCostCondition` (169) sait lire « if you paid » ;
ici il porte sur le `TargetRequirement`, résolu au moment des choix (355). Prendre le contrôle
(130, `GainControl`), exhaust, recall (455-456 : pas un Move).

## 9. Evelynn, Entrancing — « *[Hidden]. [Backline]. When you play me from face down on your turn, you may move an enemy unit at a different location to my battlefield.* » (811.1.c.3, 826, 420.2.a)

Un déclencheur sur **l'origine du jeu** (depuis la face cachée, 811.1.c.3 — l'origine d'un item
existe, 135) et **le tour** (« on your turn »), avec un Move optionnel dont la cible est contrainte
par rapport à la source (« at a different location » — la contrainte de lieu relationnelle de Smoke
and Mirrors, 182). Une liste.

## 10. Heedless Resurrection — « *[Reaction]. As an additional cost to play this, kill a friendly unit. Play a unit from your trash that costs no more Energy and no more Power than the killed unit, ignoring its cost.* » (356.2.a.1, 357.2.a, 349, 206)

Un coût additionnel **obligatoire** qui désigne (117 : le `kill` en coût), puis un jeu depuis le
Trash **sans coût**, filtré par le coût **imprimé** (206) de l'unité tuée — un filtre de cible
**dérivé d'un objet du coût** (le modèle de Forgotten Signpost, 180). Deux listes.

## Ce qui existe (fichiers)

- le Prevent à trois sites (170), `DamagePrevention`, le Combat (465) ;
- le coût optionnel composite (126), `Accelerate` (42), `TurnLedger` ;
- le lieu d'origine d'un Move (181), le Move optionnel (125) ;
- `[Repeat]` (42, 171), `replaces_previous` (179) ;
- `revealHand` (97), `ResolutionCost` (117), `GainControl` (130), `Recall` (120) ;
- `TagVocabulary` (113), `OptionChoiceShape` (148) ;
- la frame parquée (ADR 0070), `playedBy` (162), `ignoresCost` (135), `foldPaidCostCondition` (169).

## Tranches

- **T1 — les coûts additionnels** : Crescent Guardian (n°2), Conscription (n°8), Heedless
  Resurrection (n°10), Insightful Investigator (n°5).
- **T2 — les Moves et les états** : Isolate (n°3), Evelynn (n°9), Existential Dread (n°4), The
  List (n°6).
- **T3** — Elder Dragon (n°1), Bone Skewer (n°7).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Baron Do Mf Things` / Garen
  (Elder Dragon, Bone Skewer, Heedless Resurrection), `Voilbear Dragon Storm` / Garen (Elder
  Dragon), `Vex Champion Deck` / Garen (Existential Dread, Evelynn), `Endless Jinx` / Garen ;
  0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 184.

## Sortie attendue

−10 textes UNL (11 impressions). Schéma probable (le tag nommé de The List) — un numéro, un ADR.
Aucun ⚖️ : chaque carte suit une règle lue.
