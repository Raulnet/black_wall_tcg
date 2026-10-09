# ADR 0059 — Schéma Boardgame 1.42 — un fait porte une CHARGE UTILE (`EmittedEvent.facts`)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 7 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-07
**Statut** : acceptée
**Décideur** : ⚖️ n°1 de la task-98, confirmé par Raulnet le 2026-09-07 (option A)
**Task** : `docs/tasks/task-98-la-charge-utile-dun-fait.md`

## Contexte

```
355.9.a.2 "Spell" and "ability" refer to objects on the Chain unless specified otherwise.
444.1.    Paying a resource is the act of removing that resource from your Rune Pool.
465.2.c.4 Units cannot have more damage assigned to them than the minimum required to constitute
          lethal damage unless no further units remain to have damage assigned to them.
170.11.c  Battlefields can be "open." This means they are unoccupied and uncontrolled.
708.      A Unit "is Mighty" as long as its Might is 5 or greater.
```

`EmittedEvent` portait **quatre** champs — l'événement, le siège, la source, les participants — et
dix-huit cartes du corpus en demandaient un cinquième, sous quatre natures : la **sorte** de la
cause (« *When you kill a unit **with a spell*** »), un **nombre** du fait (« *if you spent [4] or
more* », « *if you assigned 3 or more excess damage* ») et trois **circonstances** de Combat
(« *after an attack* », « *an open battlefield* », « *with one or more [Mighty] units* »). Quatre
tasks (71, 80, 84, 87) l'avaient nommé comme « ce qui débloquerait », sous le nom de **famille F**.

## Décision

`EmittedEvent` gagne **`facts`**, une table clefée par le vocabulaire **FERMÉ** d'`EventFact` — six
clefs, chacune citant sa règle et son type (`cause_kind` : un `ChainItemKind` ; `energy_spent`,
`excess_damage`, `mighty_participants` : des entiers ; `after_attack`, `open_battlefield` : des
booléens). Le schéma `Boardgame` passe de **1.41 à 1.42**.

**Une clef ABSENTE dit « non mesuré », jamais `0` ni `false`** — la stance du `paidWith` de la 357.2
et du `detail` de la 422.1.a. La différence est observable et ce n'est pas une élégance : un Conquer
**sans Combat** (469.1, une unité qui entre sur un lieu vide) n'assigne aucun dégât, donc la clef est
absente et « *if you assigned 3 or more* » ne part pas ; un Combat dont l'assignation a été exacte
porte `excess_damage: 0`, ce qui est un **fait mesuré**.

L'**option B** — six champs nullables sur le constructeur — est écartée : elle aurait posé cinq
`null` sur chaque entrée du registre du tour (1.35) et rouvert le constructeur au septième.

## Ce qui monte avec elle, et pourquoi c'est UN saut et pas quatre

Le cadrage demandait de **mesurer d'abord** comment l'événement déclencheur voyage jusqu'à la
résolution. Mesuré : `PendingTrigger` ne portait que l'**identifiant** du fait (`event`, une chaîne,
« *aucune règle ne le relit* »), `ChainItem` n'en portait **rien**, et le `reference.role:
event_param` de la task-80 se lit chez le **détecteur**, sur l'objet du fait, sans jamais quitter
l'instant de la détection. Rien n'était donc porté, et une condition d'EFFET se lit à la
**RÉSOLUTION** (359.3.e) : les `facts` voyagent à côté, sous la même version.

| Champ | Règle | Pourquoi rien ne le redérive |
|---|---|---|
| `PendingTrigger::$facts` | 383.3 | la capacité est partie ; le fait ne se relit plus |
| `ChainItem::$facts` | 359.3.e | le registre du tour se vide (1.35), et le plateau ne garde aucun excédent |
| `ChainItem::$energyPaid` | 356.7 / 444.1 | la 358.2 fait bouger le prix : le recalculer à la résolution répondrait autre chose |
| `Showdown::$excessAssigned` | 465.2.c.4 | **deux pas de moteur** séparent l'assignation (465) du cri (466), et le Combat Cleanup a retiré les dégâts des morts entre les deux (323.5) |

Un payload 1.41 se lit donc « ***aucun fait ne porte de charge utile*** », ce qui est la lecture
**EXACTE** : le compilateur refusait `event_qualifier`, `comparison: resource_spent` et
`comparison: excess_damage_assigned` par leur nom, donc rien n'en posait ni n'en lisait.

## Conséquences

- **la relecture LÈVE sur une clef inconnue** (`EventFacts`), la stance de `SuspensionStage::from()`
  et de `GameEvent::from()` : une septième clef écrite par un moteur plus récent ferait répondre
  `false` à une condition que la carte remplit, sans erreur et sans trace ;
- **le type est vérifié à l'écriture comme à la relecture** : un `bool` n'est pas accepté là où un
  entier est attendu, PHP les convertissant en silence — `excess_damage: true` se relirait `1` ;
- **`facts` n'est sérialisée que NON VIDE** sur `EmittedEvent` et sur `ChainItem` : la très grande
  majorité des cris et des items n'en porte aucune, et un `{}` partout gonflerait chaque entrée du
  registre pour dire ce que l'absence dit déjà ;
- **aucun cumul sur le tour n'est écrit** : `energy_spent` est celui de CE play, l'excédent celui du
  Conquer qui déclenche. Un cumul (`scope: this_turn`) demanderait le registre et n'a **aucun
  occupant exécutable** — il garde son refus par son nom.
