# Task 160 — Les quatre Legends d'OGN (Nine-Tailed Fox, Unforgiven, Swift Scout, The Boss), Unlicensed Armory et Kraken Hunter

**Cadrée le 2026-09-25 (plan 26, deuxième task)**, part au merge de la 159. Quatre Legends = douze
impressions (trois chacune) pour quatre textes ; Unlicensed Armory partage le refus de The Boss et
Kraken Hunter est le reste nommé des 151 et 156. Règles du plan 24 inchangées ; numéros relus dans
le texte, à confirmer au `grep`.

## Le fait — RELEVÉ (main `14439c8d`, OGN 32)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Nine-Tailed Fox (×3) | 255 | `trigger_subject_unknown` | `filtered/unrecorded` | aucune |
| Unforgiven (×3) | 259 | `unsupported_node` | `choice:mode:1:unsupported_effect:move:from:base` | aucune |
| Swift Scout (×3) | 263 | `targeting_effect` | `place_in_zone:filter:tags` | Teemo Turbo Tempo |
| The Boss (×3) | 269 | `unsupported_ability` | `would_instead:die:optional` | aucune |
| Unlicensed Armory | 023 | `unsupported_ability` | `would_instead:die:optional` | Endless Jinx |
| Kraken Hunter | 150 | `unsupported_ability` | `additional_cost:optional:spend_buff:cost_modifier` | aucune |

## 1. Nine-Tailed Fox — « *When an enemy unit attacks a battlefield you control* » (383.4.e.1, 464.2.c.1, 464.2.c.3, 190.1)

Un Attack Trigger dont le sujet est filtré par **le contrôle du battlefield attaqué** : ennemi du
contrôleur de la Legend, et le battlefield contesté est contrôlé par ce joueur (190.1, contrôle
établi par la présence). Le détecteur ne sait pas enregistrer ce filtre (« unrecorded ») : la
grammaire écrit le lieu, le détecteur le lit au moment où l'unité gagne la désignation Attacker
(464.2.c.3). L'effet « -1 Might this turn, to a minimum of 1 » est écrit (Siphon Power, 157).

## 2. Unforgiven — « *Move a friendly unit to or from its base* » (144.4.a, 144.4.b, 420.1, 446.1)

Deux modes en un : vers la base (144.4.b, écrit) ou **depuis** la base vers un battlefield (144.4.a).
Le refus dit que le mode « from base » n'a pas de destination : c'est un `move` dont la destination
est **choisie** parmi les battlefields (la 157 a `atLocationOfStep`, la 155 la destination dérivée
de Zenith Blade — ici elle est libre). Un seul choix de siège : l'unité ; la direction découle de sa
position (355.16 : une unité en base ne peut aller qu'à un battlefield, et réciproquement — donc pas
un mode à demander, une **branche déterminée par l'état**, comme Solari Chief en 157).

## 3. Swift Scout — un Teemo depuis la Champion Zone OU le Board, et un coût de hide alternatif (108.3.d, 133.8.a, 421.2.a, 811)

Deux capacités. L'activée : « *Put a Teemo unit you own into your hand from your Champion Zone or
the board* » — un `place_in_zone` vers la main dont la population unit **deux zones** (108.3.d : la
Champion Zone est publique et jouable ; le Board) filtrée par tag (133.8.a) et par propriétaire
(« you own », pas « you control »). La passive : « *You may pay [1] to hide a card with [Hidden]
instead of [C]* » — un **coût alternatif** du Hide (421.2.a : le mot-clef fait payer un coût ; ici
un autre coût est permis). `HideCostShape` existe : vérifier s'il porte déjà l'alternative ; sinon
c'est une `GrantedPermission` de coût, la forme de Guerilla Warfare (161). Dans Teemo Turbo Tempo.

## 4. The Boss et Unlicensed Armory — « *would die … you may pay … recall it instead* » (369.1, 370.1.b, 371.2, 371.2.a, 372, 455)

Un remplacement **optionnel** de la mort : « *you may pay [C] and exhaust me to spend its buff and
recall it exhausted instead* » (The Boss, condition : unité buffée que vous contrôlez) et « *The next
time it dies this turn, you may pay [Fury] to recall it exhausted instead* » (Armory, posé par une
activée sur une unité choisie — une retardée de remplacement, 390). `DeathReplacementShape` écrit
les remplacements **obligatoires** ; l'optionnel demande au contrôleur **au moment de l'événement**
(371.2.a), avec un coût dans l'instruction — c'est un **arrêt** de résolution (la pile de
continuations, moteur 03), et si deux remplacements s'appliquent le contrôleur de l'objet ordonne
(372). 455 : le recall n'est pas un Move. The Boss porte aussi « *When you conquer, ready me* »
(écrit). **⚖️ n°1** — l'arrêt : **A**, une nouvelle `SuspensionStage` « replacement_choice » posée
par le point unique `ZoneTransfer` de la 155 avant que la mort ne s'exécute, schéma + ADR ; B,
décider sans demander (refusé : ce serait dire oui à la place du joueur). A.

## 5. Kraken Hunter — « *spend any number of buffs as an additional cost. Reduce my cost by [Body] for each* » (356.2.b, 356.4.f, 355.13, 702.2.b)

La forme de Commander Ledros (156 : `ActivationKill::$anyNumber`, une remise multipliée au site
unique du Total Cost) avec `spend_buff` à la place de `kill` — la 151 a écrit `spend_buff` en coût de
carte. Ce qui bloque est la **grammaire** : « for each buff you spend » est lu « for each friendly »
(158, écart n°3 ; la 158 a relié « for each buff spent » d'Albus — la forme au présent reste). Une
ligne de grammaire, puis la forme existante. `[Accelerate]` et `[Assault]` écrits.

## Ce qui existe (fichiers)

- `RiftboundTriggerDetector.php`, `Ast/Grammar/TriggerVerbMap.php`, `Game/Combat/*` (désignation
  Attacker, 464.2.c) ;
- `RiftboundMoveAction.php`, `MoveZoneShape.php`, `Game/Effect/ConditionalInstruction.php`
  (`$subjectIsSource`, la branche par état de la 157) ;
- `PlacementShape.php`, `RiftboundCardLocator.php`, `HideCostShape.php`, `Game/Layers/GrantedPermission.php` ;
- `DeathReplacementShape.php`, `ReplacementBodyShape.php`, `DelayedAbilityShape.php`,
  `Game/Zone/ZoneTransfer` (155), `Game/Effect/SuspensionStage`, `CostGatedInstruction` ;
- `AdditionalCostShape.php`, `Game/Play/ActivationKill.php` (`$anyNumber`), `#le-total-cost`,
  `Ast/Grammar/*` (« for each … spend »).

## Tranches

- **T1** — Kraken Hunter (n°5), Unforgiven (n°2), Nine-Tailed Fox (n°1).
- **T2** — Swift Scout (n°3).
- **T3** — The Boss / Unlicensed Armory (n°4, ⚖️ n°1 en A : schéma + ADR, numéros lus sur `main`).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen (référence lue sur `main` au
  lancement : la 159 l'aura déplacée), `Teemo Turbo Tempo` / `Endless Jinx` (Swift Scout, Armory),
  30 parties, 0 gel, le compte de remplacements proposés / acceptés (l'aveu décline : le dire) ;
  les Legends sans liste : tests de moteur, et un plateau pré-monté pour Unforgiven (geste joueur) ;
  `make db-e2e`, `make js-e2e`, indices.

## Sortie attendue

−6 textes OGN (14 impressions) : OGN 23 → 9 ; un schéma (le remplacement optionnel).
