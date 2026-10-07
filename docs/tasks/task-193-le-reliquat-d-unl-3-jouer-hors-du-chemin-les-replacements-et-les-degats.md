# Task 193 — Le reliquat d'UNL (3/3) : jouer hors du chemin standard, les Replacements et les dégâts

**Cadrée le 2026-10-08**, sur la section
[`#unl-laisse-ouvert`](task-187-unl-rangs-205-a-215-les-huit-battlefields-et-la-fin-du-set.md#unl-laisse-ouvert)
de la 187 ; troisième et dernière task de reliquat, par mécanique ; part au merge de la 192 et **ferme UNL** —
ce qu'elle laisse est la liste nommée de ce qui attend un Set ou un règlement, pas un oubli. Règles inchangées :
code générique, numéros **relus dans le texte**, relevé d'entrée refait au lancement, refus nommé avec raison et
coût, ADR 0065, zéro JS, `riftbound:playbook:derive` en T5.

Cette task prend les groupes **5** (jouer hors du chemin standard) et **6** (Replacements et dégâts) de la 187, plus
`Jhin` (groupe 1 : une seconde forme de l'action de jeu). Ce sont **les chantiers les plus chers** du Set, chacun avec
son schéma : les écrire ici, **sous un seul numéro de schéma et un seul ADR**, ou les nommer avec leur coût — jamais
une carte jouable fausse.

## Le fait — RELEVÉ (main `fff71b2e` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Dancing Grenade | 20 | `play:source:controller_of_binding` | 179 (⚖️ n°2 en A, condition non tenue) | **une task entière avec son schéma** : l'offre au contrôleur de la cible en résolution, le rejeu depuis la Chain du sort qui résout par un autre contrôleur, le compte « each time this spell has dealt damage » sur l'item |
| Bone Skewer | 139 | `reveal.from:hand:owner:chosen_opponent` | 183 | le jeu par l'ADVERSAIRE d'une carte de sa main vers un Battlefield ; « When they do, [Stun] it » lié |
| Cursed Sarcophagus | 148 | `banish.fromZone` | 184 | le Banish depuis le Trash (427.1) ; une origine de jeu `banishment` liée par `banishedBy` dans une activée |
| Jhin, Meticulous Killer ×2 | 89 | `static:cost_gated` | 182 | un coût ALTERNATIF depuis la main au choix du joueur (366.2.a) : un segment d'identifiant, `PlayCard::begin()`, **l'écran qui la compose** |
| Lotus Trap | 13 | `double:attribute:none` | 179 | **une task avec son schéma** : un attribut CardAst, un effet actif « dégâts reçus doublés » pour le tour, un lecteur au site de `DamagePrevention` |
| Zilean, Time Mage | 86 | `replacement:card_played` | 182 | une question optionnelle au site de création d'un jeton ; un compte d'usage « once each turn » (schéma) |
| Elder Dragon ×2 | 118 | `static:lethal_damage_override` | 183 | la PROVENANCE des dégâts marqués (schéma), lue aux sites 142.4.b / 323.5 / 465.2.c.5 ; « at each location » (une désignation par Location) |

Sept textes, dix impressions.

## 1. Jouer hors du chemin standard — par un autre siège, depuis une autre zone, une seconde fois (419.1.a, 419.3, 411.1, 349, 366.2.a)

Le jeu d'une carte a aujourd'hui **une** forme par instance (`play:{instance}:…`), depuis la main, la Champion Zone,
la face cachée (135) ou le Trash pour un coût écrit (179). Quatre cartes demandent une autre forme :

- **Cursed Sarcophagus** : bannir **depuis le Trash** (427.1 : le Banish d'une zone hors Board — l'écrire pour X zone)
  et jouer **depuis le Bannissement** une carte liée (`banishedBy`, 170) en payant son coût — la cinquième origine
  de jeu, dans une activée (`Wild Claw`, VEN 197, joue depuis le Bannissement aussi) ;
- **Jhin** : un **coût alternatif au choix du joueur** depuis la main (366.2.a) sous condition d'un fait du tour (4
  Energy dépensées pour un sort, `energy_spent` 131) — le même geste `play:` sous une seconde forme
  (`:alternate`), `PlayCard::begin()` qui la porte, le menu contextuel qui l'offre : **une remontée d'écran**
  (`plateau.md`), zéro JS ici ;
- **Bone Skewer** : l'adversaire joue, **sans coût**, une carte de sa main révélée vers un lieu choisi par le lanceur
  (411.1 : qui accomplit — `playedBy` 162, `ignoresCost` 135, la destination forcée), puis « When they do, [Stun]
  it » : un déclencheur lié à ce jeu (390.5) ;
- **Dancing Grenade** (⚖️ n°2 de la 179, **A** par Raulnet) : l'offre au **contrôleur de la cible** pendant la
  résolution (un oui / non à l'autre siège — `EachSeatMayInstruction` 171 le sait hors Chain ; ici en pleine
  résolution d'un item), le **rejeu** du sort qui résout, par cet autre contrôleur, pour `[A]` (le sort repasse par
  les étapes de jeu : cible, paiement — la frame parquée, ADR 0070, mais l'item est encore sur la Chain : relire
  390.3.a, 359.3 et ce que la règle dit d'un sort rejoué avant d'avoir quitté la Chain), et un **compte porté par
  l'item** (« each time this spell has dealt damage », 417.4, 713) qui nourrit son Bonus Damage. Si la relecture de
  la règle ne tranche pas où est la carte entre deux jeux, refus nommé.

## 2. Les Replacements et les dégâts (369, 370, 371, 142.4, 323.5, 465.2.c.5, 437)

- **Lotus Trap** : « *Double all damage that would be dealt to it this turn* » est un **Replacement de dégâts**
  (369.1, 370.1.b), le jumeau multiplicatif du Prevent (437, la 170 : une entrée consommée au premier dégât ; ici une
  entrée **pour le tour**, non consommée). Un attribut CardAst (la grammaire perd « damage that would be dealt »),
  un effet actif sur l'unité (schéma), un lecteur **au même site** que `DamagePrevention` — relire la 372 pour
  l'ordre Prevent / Double sur un même dégât, et 465.2.c.5 pour l'assignation de Combat.
- **Zilean** : un Replacement **optionnel** sur l'événement « jouer un jeton unité » (371.2.b cite la carte), limité
  « once each turn » (371.1 : appliqué à N événements par tour ; **refuser n'use pas** la limite) — la question
  optionnelle existe pour une mort (160) ; l'écrire **au site de création** d'un jeton joué, pour X événement, avec
  un compte d'usage par tour sur l'instance (schéma — `$perTurn` de la 184 compte des déclenchements ; ici des
  applications).
- **Elder Dragon** : « *Any amount of your damage is enough to kill enemy units* » demande de savoir **qui** a
  infligé les dégâts marqués (142.4.c) : `CardInstance::$damage` est un nombre sans provenance → marquer la
  provenance par source (schéma), et la lire aux **trois sites** du létal — 142.4.b à la lecture, 323.5 au Cleanup,
  465.2.c.5 à l'assignation (le modèle du Prevent, 170) ; puis le Play Effect « *choose up to one enemy unit at
  each location* » : une désignation **par Location** (une liste de cibles optionnelles, une par lieu — la
  grammaire l'avoue), suivie d'un Deal collectif.

## Ce qui existe (fichiers)

- `PlayCard::begin()`, les origines de jeu (135, 179), `AlternatePlayCost` (179), `ignoresCost`, `playedBy` (162) ;
- `banishedBy` (170), `Banish` (427), `EachSeatMayInstruction` (171), la frame parquée (ADR 0070) ;
- `BonusDamage` (170), `DamagePrevention` et les trois sites du létal (170), `CardInstance::$damage` ;
- le remplacement optionnel et le pas rejoué (160), `$perTurn` (184), `CreateToken` ;
- `energy_spent` (131), le menu contextuel (`plateau.md`).

## Tranches

- **T1 — les origines de jeu** : Cursed Sarcophagus, Jhin (avec sa remontée d'écran), Bone Skewer.
- **T2 — les dégâts** : Elder Dragon (la provenance), Lotus Trap.
- **T3 — les rejeux et les remplacements optionnels** : Zilean, Dancing Grenade.
- **T4 — la mesure** : couverture globale ET par Set ; Lux / Garen identique attendu (série de référence) ; les
  listes qui jouent ces cartes (relever : Elder Dragon est dans Baron Do Mf Things, Jayce Aurora Blue 1, Voilbear
  Dragon Storm ; Bone Skewer dans Baron et Teemo Turbo Tempo) ; parties scénarisées pour les autres ; 0 gel.
- **T5 — la documentation et le BILAN d'UNL** : la couverture d'entrée du plan 29 → la sortie des 191 → 193, ce
  qu'UNL laisse ouvert (nommé, avec ce qui le débloquerait), playbooks ; le relevé de VEN par rang pour la 194 —
  déjà rendu par la 187 (`#releve-ven`), à refaire.

## Sortie attendue

−7 textes UNL (10 impressions) : **UNL à zéro refusée, ou la liste nommée de ce qui reste.** Schéma attendu
(provenance des dégâts, effet « doublé », compte d'applications, compte de dégâts d'un item) — **un seul** numéro, un
seul ADR. Aucun ⚖️ nouveau : celui de Dancing Grenade est tranché (A, 2026-10-05).
