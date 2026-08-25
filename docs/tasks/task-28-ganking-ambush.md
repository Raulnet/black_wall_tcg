# Task 28 — les permissions de Move et de pose : Ganking (810) et Ambush (822)

**Cadrée d'avance le 2026-08-25, sur `main` à `54ffb97`.** Moteur, **deux tranches**, zéro schéma
attendu (un mot-clef accordé voyage déjà dans `activeEffects.keyword`, 1.18), zéro CSS, zéro JS —
le glissé de la 5.2 et de la tranche 6 gagne des cases parce que le serveur en offre, et pour
aucune autre raison. Cinquième des huit suites ; elle précède la task-29 parce que la 822.1.b fait
gagner `[Reaction]` à une unité posée en Ambush, et que les fenêtres de la 338.1.a doivent savoir
lire une permission **conditionnelle** avant d'offrir une capacité.

## Le fait

```
810.1.c.1. A Unit with Ganking may perform a Standard Move from one Battlefield to another.
810.2.     Ganking is redundant — multiple instances do nothing more than one.
822.1.b.   Ambush allows a Unit to be played to a Battlefield where its controller controls
           Units, and the Unit has Reaction while being played this way.
822.1.c.   Ambush only adds options; it never restricts.
822.2.     Ambush is redundant.
822.3.     If the Units leave before finalization, the chosen Location is no longer legal.
144.4.c.1. (Ganking et le Standard Move Battlefield → Battlefield)
355.2.a.   (les Locations de la pose : Base, ou un Battlefield que l'on contrôle)
```
*(À citer mot pour mot depuis le règlement au démarrage ; les numéros sont ceux de la lecture du
plan et doivent être re-vérifiés.)*

Deux mots-clefs **passifs** qui n'ajoutent que des options. Ils sont refusés aujourd'hui sous
`unsupported_keyword` (`ambush` ×21 imprimé) et sous leur nom **accordé** (`grant_keyword:ganking`
— `Vault Breaker` unl-010-219, `Gem Jammer` sfd-007-221, depuis la tranche 4 de la task-23).
`Hunt` (823) n'en fait **pas** partie : c'est un mot-clef de Triggered Ability.

## Références

- Règlement : 810 (Ganking), 822 (Ambush), 144 (Standard Move, 144.4 les Locations), 355.2 (la
  Location de pose), 338.1.a.2 (« *will have Reaction when played under appropriate
  circumstances* »), 811.6 (le précédent nommé : une carte cachée gagne `[Reaction]`), 813.
- `Game/Move/RiftboundMoveView.php`, `RiftboundMoveAction.php` — la liste des Locations du Move.
- `Game/Play/PlayLocation.php`, `RiftboundPlayableCard::location()` — les deux formes de la 355.2.a.
- `RiftboundEffectCompiler::isReaction()` / `isAction()` — les lecteurs de permission ;
  `MightKeyword` — Assault/Shield, avec `#tank` qui refuse un faux frère par son nom.
- `Game/Layers/ActiveEffect.php` `#coherence` — le mot-clef accordé.
- `RiftboundSeatOffer::smartPasses()`, `reactionActions()`, `showdownPlays()` — les fenêtres.
- `.agent/moteur.md`, entrée `reaction` (la 811.6 annoncée « dans `isReaction()` et non dans un
  second lecteur »), `#grain-action` cas 2 (le Move retenu).

## Existant

- Le Move (144) et ses Locations, le Play et ses Locations, la couche Ability qui **stocke** un
  mot-clef accordé — mais seul `MightKeyword` le **lit**, et `grant_keyword:ganking` est refusé
  par son nom au compilateur.
- `isReaction()` lit le **corpus** (mot-clef imprimé) et rien du plateau.

## Spécification

### Tranche 1 — Ganking

1. Un lecteur « *cette unité a Ganking* » qui somme l'imprimé et l'accordé en **booléen** (810.2 :
   redondant — la différence avec 807.2, qui s'additionne).
2. `RiftboundMoveView` ajoute les Locations de la 144.4.c.1 (Battlefield → autre Battlefield) pour
   une unité qui l'a ; `RiftboundMoveAction::assertMovable()` refuse la même chose à qui contourne.
3. Le compilateur cesse de refuser `grant_keyword:ganking` ; `Vault Breaker`, `Gem Jammer` et les
   porteurs imprimés changent de camp ou de motif — **nommés un par un**.
4. Scénario task-08 : une unité à Ganking au Battlefield 0 va au Battlefield 1 ; la même sans
   Ganking est refusée (`RefusalCode` existant du Move).

### Tranche 2 — Ambush

1. Une **troisième forme** de `PlayLocation` : un Battlefield où l'on **contrôle des unités**
   (822.1.b) — distincte de « que l'on contrôle » (355.2.a). L'offre l'ajoute pour une unité à
   Ambush.
2. `isReaction()` devient une question au **plateau et à la Location choisie** : une unité Ambush
   posée à une telle Location « aura `[Reaction]` » (338.1.a.2). Même lecteur, pas un second.
3. La 822.3 : si les unités partent avant la finalisation, la Location n'est plus légale — à écrire
   là où la 444 finalise, avec le refus nommé (et la reprise 444.2.a comme sortie).
4. Le compilateur cesse de refuser `ambush` ; les 21 porteuses changent de camp ou de motif.
5. Le Smart Pass (task-12, task-24) **ne change pas d'une ligne** : il lit `reactionActions()` /
   `showdownPlays()`, qui gagnent des cartes.

## Décisions ⚖️

### ⚖️ n°1 — où vit un mot-clef accordé qui n'est pas de Might ?

**Option A** : `MightKeyword` devient `Keyword` et porte tout ce qu'un `grant_keyword` sait
accorder, avec `isRedundant()` (810.2 / 822.2) contre `isCumulative()` (807.2 / 814.2).
**Option B** : un enum par famille (`MightKeyword`, `MoveKeyword`, `PlayKeyword`), le résolveur ne
lisant que le premier, `ActiveEffect` `#coherence` vérifiant qu'une couche Ability porte un mot-clef
d'**une** des familles. **Recommandation : B** — `LayersResolver` n'a rien à savoir d'un Move, et un
`match` exhaustif par famille est ce qui a fait parler l'analyse statique à la tranche 4.

**Tranché (Raulnet, 2026-08-25) : B.**

### ⚖️ n°2 — `[Reaction]` conditionnel : dans `isReaction()` ou dans un second lecteur ?

La 338.1.a.2 et la 811.6 disent la même chose ; `.agent/moteur.md` a écrit d'avance que la 811.6
irait « dans `isReaction()` et non dans un second lecteur ». Ambush arrive avant Hidden et pose
la même question. **Option A** : `isReaction(card, board, location)` — un seul lecteur, qui gagne
deux paramètres. **Option B** : un `wouldHaveReaction()` à côté. **Recommandation : A**, avec le
test qui tient les deux lectures (imprimé et conditionnel) sur la même unité.

**Tranché (Raulnet, 2026-08-25) : A.**

## Prescrit sans arbitrage

- Aucun schéma ; si `PlayLocation` doit sérialiser une forme de plus dans un `ChainItem`, c'est un
  écart nommé et une montée de version.
- `riftbound:game:measure` : Lux/Garen à remesurer ; si l'un des decks porte un Ambush ou un
  Ganking, l'issue **bouge** et c'est le résultat. Une paire choisie **pour** la carte en plus.
- Les plateaux pré-montés de la task-22 peuvent changer (une unité Ambush ouvre une case) :
  `make db-e2e` doit rougir bruyamment plutôt que dériver en silence.

## Mesure de fin

`unsupported_keyword` 200 → ~179 (ambush ×21 sort), `grant_keyword:ganking` sort, cartes
entrantes nommées, deux scénarios task-08, `js-e2e` vert sans une ligne de JS.

## Hors périmètre — nommé

`accelerate` (×39, un coût additionnel optionnel — task-29), `deflect` (×37, un surcoût de cible
356.2.a.2 — task-29), `tank` (×20, une assignation 465.2.c — chantier Combat), `temporary` (816,
un Kill de fin de tour — Cleanup), `hunt` (823), `[Hidden]` et la `FacedownZone` (811).
