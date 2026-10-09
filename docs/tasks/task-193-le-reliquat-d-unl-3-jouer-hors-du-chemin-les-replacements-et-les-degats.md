# Task 193 — Le reliquat d'UNL (3/3) : jouer hors du chemin standard, les Replacements et les dégâts

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 24 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-a02f1df4b73273586` (branche `worktree-agent-a02f1df4b73273586`), **opus-moteur**, 2026-10-08, sur `main`
`488b6eb6` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `488b6eb6` avant toute chose).
**Trois textes d'UNL entrent sur les sept du cadrage (quatre impressions sur dix) : UNL refusées 18 → 14** ; couverture
216 / 914 / 208 → **217 / 917 / 204** ([`#couverture-193`](#couverture-193)). Schéma d'état **1.85**
([ADR 0121](../adr/0121-schema-1-85-la-provenance-des-degats-et-les-replacements.md)) ; CardAst **2.171**, trois artefacts
réécrits (`Lotus Trap`, `Elder Dragon` ×2). Commits `1912c091` (T1), `6f5ae5f5` (T2), `d2b6504e` (T3), puis T4-T5. **Quatre
textes du périmètre gardent un refus nommé** — `Jhin` ×2, `Bone Skewer`, `Zilean`, `Dancing Grenade`
([`#ecarts-193`](#ecarts-193)) ; **UNL ne ferme donc pas à zéro** : [ce qu'UNL laisse ouvert](#unl-laisse-ouvert-193) est la
liste nommée de quatorze impressions.

- **T1 — les origines de jeu.** **`Cursed Sarcophagus`** : « *banish all units from your trash* » est un Banish qui désigne
  dans une zone hors Board (427.1, `RiftboundEffectCompiler` `#bannir-depuis-une-zone`) — le Trash du contrôleur ; la Game
  Action cherchait déjà dans toutes les zones et marque `banishedBy` (427.3). « *[E]: Play a unit banished with this. (You
  must pay its costs.)* » désigne au Bannissement (`TargetZone::Banishment`, 108.6) la seule carte que CETTE source a
  bannie (`TargetRequirement` `#bannie-par-la-source`, `PlayEffectShape` `#bannie-avec-la-source`), jouée depuis là sans
  remise. `Jhin` et `Bone Skewer` n'entrent pas (écarts n°2 et n°3).
- **T2 — les dégâts.** **`Elder Dragon` ×2** : chaque dégât marqué note le siège qui l'inflige (`CardInstance`
  `#marque-par`, schéma 1.85) ; la passive est relue à chaque question (`LethalDamageOverrideShape`, `PrintedCharacteristics`
  `#tout-degat-de-son-controleur`, `UnitMight` `#tout-degat-suffit`) aux trois sites du létal — `LethalDamage` (142.4.b au
  Cleanup 323.5 et à « *if this kills it* »), l'assignation de Combat (465.2.c.5, `CombatProcess` `#le-letal-assigne`).
  « *choose up to one enemy unit at each location* » est écrit (CardAst 2.171 `perLocation`, `TargetRequirement`
  `#un-par-lieu`, 355.13 / 141.1.a.1). **`Lotus Trap`** : « *Double all damage that would be dealt to it this turn* » écrit
  ce qu'il double (CardAst 2.171 `attribute: incoming_damage`) et devient un `ActiveEffect` `double_damage` pour le tour
  (`ModifierOperation` `#double-damage`, schéma 1.85), lu au site du Prevent (`DamagePrevention` `#doubler`) et à
  l'assignation de Combat (465.2.c.4.a).
- **T3 — les rejeux et les remplacements optionnels** : aucun code ; `Zilean` et `Dancing Grenade` gardent leur refus
  (écarts n°4 et n°5), tenus avec les autres refus d'UNL par `UnleashedRemainderPlayAndDamageTest`.
- **T4 — la mesure** ([`#cpu-193`](#cpu-193)).
- **T5 — la documentation**, [le bilan d'UNL](#bilan-unl-193), [ce qu'UNL laisse ouvert](#unl-laisse-ouvert-193) et
  [le relevé de VEN](#releve-ven-193) pour la 194.

<a id="ecarts-193"></a>
### Écarts au cadrage, nommés

1. **Un commit par tranche, et T3 sans code** : `1912c091` (T1), `6f5ae5f5` (T2), `d2b6504e` (T3, un test des refus) ; T4-T5
   en deux commits (la liste jouable remesurée et les `.agent`, puis le dossier).
2. **`Jhin, Meticulous Killer` ×2 n'entre pas** (`unsupported_ability: static:cost_gated`, inchangé). Relu : la 366.2.a fait
   s'appliquer le coût alternatif « *in any zone from which the card can be played* » — la main ici, la MÊME instance que le
   jeu à prix imprimé. L'offre (`RiftboundPlayableCards`) est clefée par instance et `find()` rend la première ; le coût
   alternatif existant (`AlternatePlayCost`, Flow et Legion) ne vit que parce que son ORIGINE (le Trash) le distingue. Il
   faut un segment de l'identifiant `play:` (relu par `parsePlay()`), une seconde entrée de l'offre pour la même instance,
   `PlayCard::begin()` qui la porte, une valeur d'`AlternatePlayCost` (la relecture d'un item LÈVE sur une valeur inconnue :
   un schéma), le fait « *spent [4] or more to play A spell* » par sort et non par tour (`energy_spent`, 131), et l'écran
   (consigné, `plateau.md` `#une-seconde-forme-du-geste-de-jeu`). Choisir le prix à la place du joueur serait la décision
   que l'ADR 0065 interdit à `Game/`. Coût : une task avec son schéma.
3. **`Bone Skewer` n'entre pas** (`unsupported_field: reveal.from:hand:owner:chosen_opponent`, inchangé). Relu : la 411.1
   fait accomplir le jeu par l'adversaire, la 419.3 le fait jouer « *as part of their resolution* » ; en Duel « *an
   opponent* » n'a qu'une réponse (485). Trois pièces manquent : la main révélée du siège d'en face lue par un rôle et non
   une liaison (`revealsAHand()` exige un joueur désigné), le jeu par l'ADVERSAIRE d'une carte de sa main vers un
   Battlefield DÉSIGNÉ par le lanceur sans coût (`LimitedPlay::byOwner` ne connaît qu'une case qu'il choisit, 355.2.a), et
   « *When they do, [Stun] it* » — un déclencheur lié à ce jeu (390.5), que la grammaire écrit en pas ordinaire. Coût : une
   tranche de grammaire et une de moteur.
4. **`Zilean, Time Mage` n'entre pas** (`unsupported_ability: replacement:card_played`, inchangé). Relu : la 371.2.b cite la
   carte — un Replacement OPTIONNEL, « *once each turn* » (371.1), dont le refus n'use pas la limite. La question de
   Replacement (`ReplacementChoices`, `RiftboundReplacementChoice`, le geste rejoué de la 160) est entièrement celle d'une
   MORT : clefée par l'instance qui meurt, ses candidates et son coût lus dans `DeathReplacements`. Un token qui va être joué
   n'existe pas encore ; il faut une seconde sorte de question (la clef de l'instance à naître est déterministe,
   `CreateToken::instanceIdFor()`), son offre, sa politique CPU, et le compte d'applications par tour sur la source (un
   schéma). Coût : une task avec son schéma. Le compte d'applications que le cadrage mettait sous le 1.85 n'y est pas.
5. **`Dancing Grenade` n'entre pas** (`unsupported_effect: play:source:controller_of_binding`, inchangé) — **la condition du
   A (⚖️ n°2 de la 179) ne tient pas.** Relu : la 359.3.d exécute le texte d'un sort « *and then place the card in the
   Trash* », donc « *Its controller may play this spell again* » s'exécute alors que la carte est encore l'item qui résout ;
   la 419.1.a n'ouvre que la main et la Champion Zone, la 419.3 laisse un effet faire jouer une carte sans dire d'où quand
   c'est l'item lui-même, et la 390.3.a ne parle que des « *then recycle / banish it* » retardés. Aucune règle ne dit où est
   la carte entre les deux jeux — c'est la même question que `Death from Below` ([`#la-question-de-death-from-below`](#la-question-de-death-from-below)).
   Le compte « *each time this spell has dealt damage this turn* » (417.4, 713) que le cadrage mettait sous le 1.85 n'y
   est pas.
6. **Les numéros relus** : 427.1, 427.2, 427.3, 427.3.a, 108.6, 108.2.b ; 142.4.a, 142.4.b, 142.4.c, 323.5, 465.2.c.3,
   465.2.c.4, 465.2.c.4.a, 465.2.c.5 ; 369.1, 370.1.b, 370.2, 371.1, 371.2, 371.2.a, 371.2.b, 372, 437.2, 437.5.a ; 355.13,
   141.1.a.1 ; 366.2, 366.2.a ; 411.1, 419.1.a, 419.3, 419.3.b ; 351.2, 359.3.d, 390.3.a ; 417.4, 713, 715.4.a. **Deux
   numéros du cadrage sont corrigés** : le « *rejoué avant d'avoir quitté la Chain* » ne se lit pas en 359.3 mais en
   **359.3.d** (« *execute … and then place the card in the Trash* ») ; « *at each location* » n'est pas la 355.13 seule — la
   Location est la 141.1.a.1 (Base ou Battlefield). La 437 est le Prevent, pas un Replacement générique : le doublement est
   la 370.1.b. 170, 179, 162, 135, 131, 171, 160, 184, 161, 183, 182 et 187 sont des numéros de TASK.
7. **L'ordre Prevent puis Double est fixé, la question de la 372 n'est pas posée** : le contrôleur de l'unité choisit
   l'ordre ; la 465.2.c.5 en donne les deux issues (2 ou 4 dégâts). Prévenir d'abord rend toujours le moins de dégâts
   (2·(a − P) ≤ 2a − P) ; une unité qui voudrait mourir n'est pas servie. Aucune liste ne joue `Lotus Trap`.
8. **`Elder Dragon` : un soin partiel garde la provenance** (`CardInstance` `#marque-par`) — la règle ne dit pas quels dégâts
   un soin retire ; seul un retour à zéro la vide. Et l'excédent d'assignation (465.2.c.4) se compte contre le létal
   ramené à 1 : une unité ennemie face au contrôleur du Dragon fait « déborder » plus tôt.
9. **`Cursed Sarcophagus` : seule la forme du corpus est lue** — le Trash du CONTRÔLEUR ; un autre Trash, une autre zone ou
   une Location gardent `banish.fromZone`. Aucune liste ne joue la carte.
10. **Le relevé des listes** : `Elder Dragon` est dans `Baron Do Mf Things` (3), `Jayce Aurora Blue 1` (3), `Voilbear Dragon
    Storm` (2) ; `Bone Skewer` dans `Baron Do Mf Things` (2) et `Teemo Turbo Tempo` (1) — refusée, la paire Teemo ne bouge
    pas. Aucune liste ne joue `Cursed Sarcophagus`, `Lotus Trap`, `Jhin`, `Zilean` ni `Dancing Grenade` : les trois cartes
    entrées ont leur partie scénarisée (`UnleashedRemainderPlayAndDamageTest`).

<a id="mesures"></a>
## Mesures

<a id="releve-193"></a>
### Le relevé d'entrée — `main` `488b6eb6`, avant toute ligne de code

`make effects-coverage` : **216 / 914 / 208** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, **UNL 48 / 222 / 18**, VEN 23 / 122 / 92. Les dix impressions
du cadrage sont refusées sous les noms du cadrage, à l'identique.

<a id="couverture-193"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`488b6eb6`) | 216 | 914 | 208 |
| après | **217** | **917** | **204** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 48 / 222 / 18 | **49 / 225 / 14** |
| VEN | 23 / 122 / 92 | 23 / 122 / 92 |

Comparaison carte à carte des deux `var/set-coverage.json` : **4 lignes changent** — `Lotus Trap` (avec effet),
`Cursed Sarcophagus`, `Elder Dragon` ×2 (sans effet : une déclenchée, une activée, une passive). Aucune autre. Artefacts
CardAst : **3** diffèrent de la base (`unl-013-219`, `unl-118-219`, `unl-118a-219`, liaisons canonisées), aucun autre ;
`report-unresolved` : 84 diagnostics avant et après (tous RAD).

<a id="cpu-193"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `d2b6504e`, « avant » REJOUÉ dans le worktree sur le code de `488b6eb6` (`git checkout 488b6eb6 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast src/Plugin/Riftbound/Resources/Schema`,
artefacts et index régénérés, `cache:clear --no-debug`, puis `git checkout HEAD -- …` et régénération — artefacts identiques
à ceux d'avant le retour), base de dev de la stack du worktree. Graine par graine : la série des demi-tours ; les gestes
d'`Elder Dragon` relus dans `session_decisions` (les parties « après »).

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique à la référence | aucune carte de la task |
| Baron Do Mf Things | 26-4, 21 772, 962 | **29-1, 22 342, 974** | 1, 6, 14, 17, 19, 24 (six) | `Elder Dragon` sur le Board aux six (joué par le geste `play:` aux graines 2, 6, 17, 24, 27, 30 ; entré et déplacé aux graines 1, 14, 19) — la passive et sa désignation par Location |
| Jayce Aurora Blue 1 | 10-20, 22 131, 1 116 | **22-8, 27 036, 1 304** | 1, 5, 7, 9, 11, 14, 15, 16, 19, 20, 23, 24, 26, 27, 28 (quinze) | `Elder Dragon` joué sur 22 graines, dont les quinze |
| Voilbear Dragon Storm | 24-6, 22 463, 1 240 | **26-4, 22 185, 1 207** | 8, 13, 20, 21, 29, 30 (six) | `Elder Dragon` joué sur 20 graines, dont les six |
| Teemo Turbo Tempo | 1-29, 19 129, 1 143 | **1-29, 19 129, 1 143** | aucune | `Bone Skewer` reste refusée (écart n°3) |

Séries « avant » / « après » : Baron `24,27,18,26,23,22,22,27,23,19,25,32,23,27,25,24,20,20,19,22,24,17,22,18,24,18,21,19,24,25`
/ `20,27,18,26,23,25,22,27,23,19,25,32,23,25,25,24,27,20,26,22,24,17,22,20,24,18,21,19,24,25` ; Jayce
`19,27,22,20,18,20,30,20,31,25,31,19,29,20,18,19,31,23,19,21,19,18,17,19,19,17,18,20,19,18` /
`28,27,22,20,29,20,28,20,27,25,27,19,29,31,31,30,31,23,32,30,19,18,32,32,19,30,31,27,19,18` ; Voilbear
`28,19,20,20,29,21,21,21,25,21,17,28,25,21,21,20,25,21,19,24,28,19,20,20,28,24,23,25,24,20` /
`28,19,20,20,29,21,21,23,25,21,17,28,21,21,21,20,25,21,19,22,30,19,20,20,28,24,23,25,26,23`. Le bilan de Jayce passe de 10
à 22 victoires : la mesure ne juge pas la paire, elle dit qu'une carte à 12 Energy jamais jouée l'est désormais, et que sa
passive tue ce que 1 dégât touche.

**0 gel sur 300 parties** (« Terminées 30/30 » et « sans gagnant : 0 » partout : 150 avant, 150 après). `Cursed
Sarcophagus` et `Lotus Trap` ne sont dans aucune liste : leurs parties sont scénarisées (`UnleashedRemainderPlayAndDamageTest`).

<a id="gardes-193"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 199 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 195 à l'entrée, +4 (`UnleashedRemainderPlayAndDamageTest` : trois parties scénarisées, les quatorze refus tenus) ; recensements tenus à jour (`RiftboundPlayableCardsTest` : +`Lotus Trap` dans les deux listes ; `UnleashedRanksHundredEighteenToHundredFortyTwoTest` et `UnleashedRanksHundredFortyFourToHundredSixtyThreeTest` : `Elder Dragon` et `Cursed Sarcophagus` quittent les refus) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 199 = somme des suites) |
| `make js-check` / `make js-test` | verts ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 122 (ADR 0121) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="bilan-unl-193"></a>
## Le bilan d'UNL — plan 29 (179 → 187) puis le reliquat (191 → 193)

| | entrée du plan 29 (`5b66b223`) | sortie de la 187 | sortie de la 191 | sortie de la 192 | **sortie de la 193** |
|---|---|---|---|---|---|
| couverture (avec effet / sans effet / refusées) | 185 / 792 / 203 | 208 / 909 / 221 | 210 / 913 / 215 | 216 / 914 / 208 | **217 / 917 / 204** |
| UNL (avec effet · sans effet · refusées) | 26 · 154 · 108 | 43 · 218 · 27 | 45 · 221 · 22 | 48 · 222 · 18 | **49 · 225 · 14** |
| OGN · OGS · SFD refusées | 0 · 0 · 2 | 0 · 0 · 0 | 0 · 0 · 0 | 0 · 0 · 0 | 0 · 0 · 0 |
| VEN (avec effet · sans effet · refusées) | 21 · 114 · 93 | 21 · 122 · 94 | 21 · 122 · 94 | 23 · 122 · 92 | 23 · 122 · 92 |
| RAD | — | 6 · 42 · 100 | 6 · 43 · 99 | 7 · 43 · 98 | 7 · 43 · 98 (non touché) |

**UNL ferme à 14 impressions refusées sur 288** (11 noms) : 108 à l'entrée du plan 29, 27 à la sortie de la 187, puis
−5, −4, −4 par les trois tasks de reliquat. Aucune carte d'UNL n'a été écartée en silence : chacune des quatorze garde son
refus, sa raison et ce qui la débloquerait ([`#unl-laisse-ouvert-193`](#unl-laisse-ouvert-193)). Les comptes de VEN et de RAD
bougent par le code générique (192 : `Shadow Dash`, `Resonating Strike`, `Cataclysm` ; 191 : `Invigorating Bloom`), jamais
par une carte écrite pour elle-même.

<a id="unl-laisse-ouvert-193"></a>
## Ce qu'UNL laisse ouvert — onze noms, quatorze impressions

Chaque ligne reprend la raison relue par la task qui l'a laissée et ce qui la débloquerait. Aucune n'est « oubliée » : un
test tient chaque refus par son nom (`UnleashedRemainderPlayAndDamageTest::test_what_unleashed_leaves_open_keeps_its_named_refusal`).

| Carte | Refus | Laissée par | Raison | Ce qui la débloquerait |
|---|---|---|---|---|
| `Death from Below` (186) | `unsupported_node: conditional:comparison:stat:might:target_binding` | 191 (écart n°2) | « *you may play this from your trash* » s'exécute pendant la résolution, la carte encore sur la Chain (359.3.d, 351.2, 108.2.b) | **une décision de lecture** ([`#la-question-de-death-from-below`](#la-question-de-death-from-below)), puis la Might notée (`StepBinding::notedMight()`, déjà lue) |
| `Dancing Grenade` (20) | `unsupported_effect: play:source:controller_of_binding` | 193 (écart n°5) | le même rejeu depuis la Chain, par l'AUTRE contrôleur, et le compte de dégâts de l'item | la même décision de lecture, puis une task avec son schéma : l'offre au siège de la cible en résolution, le rejeu par l'autre contrôleur, le compte « *each time this spell has dealt damage this turn* » (417.4, 713) sur l'item |
| `Jhin, Meticulous Killer` ×2 (89) | `unsupported_ability: static:cost_gated` | 193 (écart n°2) | un coût alternatif depuis la MAIN pour la même instance (366.2.a) ; l'offre est clefée par instance | une task avec son schéma : une seconde forme de l'identifiant `play:`, l'offre, `PlayCard::begin()`, une valeur d'`AlternatePlayCost`, le fait « *4 or more to play a spell* » par sort, l'écran (`plateau.md` `#une-seconde-forme-du-geste-de-jeu`) |
| `Bone Skewer` (139) | `unsupported_field: reveal.from:hand:owner:chosen_opponent` | 193 (écart n°3) | l'ADVERSAIRE joue une carte de sa main révélée vers le Battlefield désigné par le lanceur, sans coût (411.1, 419.3) | une tranche de grammaire (le rôle, « *When they do* » en déclencheur lié, 390.5) et une de moteur (le jeu par l'autre siège vers une case désignée) |
| `Zilean, Time Mage` (86) | `unsupported_ability: replacement:card_played` | 193 (écart n°4) | un Replacement OPTIONNEL sur le jeu d'un token, « *once each turn* » (371.1, 371.2.b) ; la question de Replacement ne connaît que la mort | une task avec son schéma : une seconde sorte de question au site de création (`CreateToken`), son offre et sa politique CPU, le compte d'applications par tour sur la source |
| `Undying Loyalty` (168) | `unsupported_node: cost_modifier:condition:unrecorded` | 191 (écart n°3) | la condition porte sur la cible d'un pas POSTÉRIEUR (356.4.b) | une tranche de grammaire (un nœud lié en avant) et une de moteur (la remise lue avec l'item à l'étape 3) |
| `Curtain Call` (182) | `unsupported_ability: additional_cost:repeat:instances` | 191 (écart n°4) | trois `[Repeat]` à coûts distincts (820.1.c.2, 820.3) et un mode par exécution (355.3) | l'offre en combinaisons et le mode par exécution |
| `Syndra, Transcendent` (146) | `unsupported_keyword: grant_keyword:repeat` | 191 (écart n°5) | la grammaire perd « *[2][Chaos]* » ; un mot-clef accordé par une passive du Board à une carte en MAIN (366.2.a, 308.1) | le coût capturé, une passive lue par l'offre, l'offre en combinaisons de `Curtain Call` |
| `The List` (138) | `unsupported_node: name_tag` | 192 (écart n°3) | « *name a tag* » est un choix de l'étape 2 sur le vocabulaire de la 763.1 (355.1) | une tranche de grammaire et une task de moteur avec son schéma (la valeur sur l'item puis sur l'instance, un filtre de cible, une politique CPU qui nomme) |
| `Deceiver` ×3 (199, 235) | `unsupported_node: optional:discard:suspends` | 192 (écart n°4) | un coût optionnel COMPOSÉ en résolution (383.3.a.3), une défausse en coût de résolution, « *there* » écrit `self`, la source de copie | trois chantiers : la grammaire du coût composé, la défausse dans `ResolutionCost`, la désignation de la source de copie |
| `Iascylla` (50) | `unsupported_node: delayed:applied:suspends:move` | 192 (écart n°5) | une capacité retardée (390.2, 392) n'a pas l'identité d'item qu'un arrêt de résolution demande ; « *this battlefield* » à noter à la génération (359.3.f.3.b) | une task avec son schéma : une identité d'item retardé, le lieu noté |

Somme : 11 noms, 14 impressions (`Deceiver` ×3, `Jhin` ×2). Les moins chers : `Bone Skewer` et `Undying Loyalty` (une
tranche de chaque côté) ; les plus chers, chacun « une task avec son schéma » : `Jhin`, `Zilean`, `Dancing Grenade`, `The
List`, `Iascylla`.

<a id="la-question-de-death-from-below"></a>
### La question de règle pour Raulnet — un sort rejoué depuis le Trash alors qu'il est encore sur la Chain

`Death from Below` : « *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this from your trash for
[A].* » La 359.3.d exécute le texte d'un sort « *from top to bottom … and THEN place the card in the Trash* », et la 351.2 /
108.2.b disent la même chose : quand l'instruction « *play this from your trash* » s'exécute, la carte est l'item qui résout,
sur la Chain, pas au Trash. Deux lectures, et le règlement n'en écrit aucune :

- **Lecture A — littérale** : l'instruction est vérifiée à son exécution (359.3.f.2) ; la carte n'est pas au Trash, il n'y
  a rien à jouer « *from your trash* », et l'instruction est ignorée (359.3.e.6, 419.3.c). La carte se joue comme un Kill
  seul, sa seconde phrase ne fait jamais rien.
- **Lecture B — l'intention imprimée** : l'offre est une permission rattachée à ce que devient la carte À LA FIN de sa
  résolution — une fois au Trash, le contrôleur peut la rejouer aussitôt pour [A] (un rejeu différé, à la façon des
  « *then recycle it / banish it* » de la 390.3.a, dont le texte ne parle pourtant que de sortie de Chain).

`Dancing Grenade` (« *Its controller may play this spell again* ») pose la même question sans dire de quelle zone : en A,
le sort ne se rejoue pas (il n'est dans aucune zone d'où l'on joue, 419.1.a) ; en B, il se rejoue une fois au Trash. **À
trancher avant toute ligne** ; la réponse vaut pour les deux cartes.

<a id="releve-ven-193"></a>
## Le relevé de VEN — ce sur quoi la 194 se cadre (`main` + task-193)

**92 impressions VEN refusées** (75 noms), par motif : `unsupported_ability` 33, `unsupported_node` 25, `targeting_effect` 16, `unsupported_trigger` 9, `unsupported_effect` 6, `unsupported_keyword` 2, `unsupported_field` 1.

Par tranche de rang : 1–50 : 17, 51–100 : 24, 101–150 : 28, 151–200 : 23.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 2 | `ven-sp2-006` Sona, Harmonious | `targeting_effect` | `conditional:then:ready` | At the end of your turn, if I'm at a battlefield, ready up to 4 friendly runes. |
| 4 | `ven-004-166` Dune Surfer | `unsupported_ability` | `static:operation:ignore_keyword` | You ignore [Tank] while assigning combat damage here. |
| 10 | `ven-010-166` Consuming Curse | `unsupported_node` | `modifier:attribute:bonus_damage` | [Action] (Play on your turn or in showdowns.) / Deal 2 to a unit at a battlefield. This deals 1 Bonus Damage for each card with this name in your trash. |
| 13 | `ven-013-166` Shadow Assassin | `unsupported_ability` | `replacement:entered_board:condition:zone:trash` | I enter ready if you have a card with my name in your trash. |
| 15 | `ven-015-166` Decree of Rage | `targeting_effect` | `deal_damage:filter:domainIds` | [Action] (Play on your turn or in showdowns.) / This can't be countered. / Deal 4 to an enemy Calm (:rb_rune_calm:) unit. |
| 17 | `ven-017-166` Morgana, Vindictive | `unsupported_node` | `marked_damage` | [Ambush] (You may play me as a [Reaction] to a battlefield where you have units.) / When you play me, deal damage to a unit equal to the damage marked on it. |
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. / Skip your Draw Phase. / You may play cards from your trash. / If a card would go to your trash … |
| 24 | `ven-024-166` Affectionate Poro | `unsupported_node` | `conditional:named:has_been_dealt_damage_this_turn` | When a combat that I was in ends, if I haven't been dealt damage this turn, draw 1. |
| 25 | `ven-025-166` Esteemed Hierophant | `unsupported_ability` | `static:action` | While you control 7 or more runes, prevent all damage that enemy spells and abilities would deal to me. |
| 29 | `ven-029-166` Ol' Poro | `unsupported_ability` | `static:permission:duration:until_turn` | I can't be played on your first, second, or third turns. |
| 35 | `ven-035-166` Sanction | `unsupported_node` | `choice:mode:0:unsupported_effect:delayed:applied:disempower` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose one — / Empower a unit. Disempower it at end of turn. / Disempower a unit that's … |
| 36 | `ven-036-166` Sandstone Chimera | `unsupported_ability` | `static:replacement` | While I'm at a battlefield, players only channel 1 rune at the start of their Channel Phase. |
| 37 | `ven-037-166` Tomb-Raider Barbara | `targeting_effect` | `conditional:then:choose` | When you play me, if you control 7 or more runes, choose an enemy gear. If it's [Empowered], disempower it. Otherwise, kill it. |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) / Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that… |
| 44 | `ven-044-166` Astral Heron | `unsupported_node` | `delayed:scope:none` | When you play your first card each turn, if I'm at a battlefield, your next card costs :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: less. |
| 45 | `ven-045-166` Helm of Suppression | `unsupported_ability` | `static:cost_modifier:condition:instead` | [Empower] :rb_energy_4::rb_rune_calm: (:rb_energy_4::rb_rune_calm:: Empower this. Use only if not Empowered.) / Opponents' spells cost :rb_energy_1: more. If th… |
| 53 | `ven-053-166` Otterpus | `unsupported_ability` | `replacement:conquered` | If a player would score 1 point from conquering or holding during their first or second turn, they draw 1 instead. |
| 55 | `ven-055-166` Applied Researchers | `unsupported_ability` | `static:empowered:cost_modifier` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) / [Empowered][>] Your spells cost :rb_energy_1::rb_rune_rainbow: less, to a mini… |
| 59 | `ven-059-166` Shock Blast | `unsupported_node` | `cost_modifier:condition:existence:filter:no_type` | [Action] (Play on your turn or in showdowns.) / This costs :rb_energy_2: less if you control something that's [Empowered]. / Deal 4 to a unit at a battlefield. |
| 61 | `ven-061-166` Decree of Insight | `unsupported_node` | `modifier:operation:ignore_keyword` | [Reaction] (Play any time, even before spells and abilities resolve.) / Ignore [Deflect] while paying this spell's cost. / Give an enemy Body (:rb_rune_body:) u… |
| 63 | `ven-063-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 63 | `ven-063a-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 65 | `ven-065-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) / When I conquer, if you've played a non-token unit, a non-token gear, … |
| 67 | `ven-067-166` Bottled Constellation | `unsupported_node` | `cost_gated:optional:kill:several` | At the start of your Main Phase, you may kill 3 other friendly units and/or gear to score 1 point. |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. / [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) / [Empowered][>] Your spells and abilities can't be … |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. / [Empower] :rb_energy_3: / [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give … |
| 74 | `ven-074-166` Legion Marauder | `unsupported_ability` | `activated_cost:cost_choice` | [Empower] — :rb_energy_1: or :rb_rune_body: (Pay either cost: Empower me. Use only if not Empowered.) / [Empowered][>] I have +1 :rb_might:. |
| 75 | `ven-075-166` Platewyrm Egg | `unsupported_effect` | `add_resource:conditional` | This enters exhausted. / [Empower] — :rb_energy_1:, :rb_exhaust: (Pay the cost: Empower this. Use only if not Empowered.) / [Reaction][>] :rb_exhaust:: [Add] :r… |
| 80 | `ven-080-166` Noxian Demolitionist | `targeting_effect` | `optional:kill:filter:statComparisons:energy_cost` | When I conquer, you may kill a gear with Energy cost no more than my Might. |
| 82 | `ven-082-166` Profiteer | `unsupported_node` | `cost_gated:optional:disempower:other` | When you play me, you may disempower something you control to empower a legend, unit, or gear. |
| 83 | `ven-083-166` Rampage | `targeting_effect` | `modifier:determiner:the` | As you play this, you may pay :rb_rune_body: as an additional cost. / Choose a friendly unit and an enemy unit. If you paid the additional cost, give the friend… |
| 85 | `ven-085-166` Decree of Strength | `targeting_effect` | `choose:filter:domainIds` | Choose an opponent. They reveal their hand and you choose a Mind (:rb_rune_mind:) card from it. They recycle that card. |
| 86 | `ven-086-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: (:rb_rune_body::rb_rune_body:: Empower me. Use only if not Empowered.) / [Empowered][>] If a spell or ability that choose… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `optional:empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 91 | `ven-091-166` Corrupted Dragon | `unsupported_ability` | `replacement:entered_board:condition:logical` | If your score is not within 3 points of the Victory Score, I enter ready. / When I attack, you may move any number of enemy units here each with 5 :rb_might: or… |
| 95 | `ven-095-166` Shadow Order Disciple | `unsupported_node` | `cost_gated:optional:burn` | When I move, you may [Burn 1] to give me +1 :rb_might: this turn. (To Burn 1, put the top card of your Main Deck into your trash.) |
| 96 | `ven-096-166` Shadowblade Lurker | `unsupported_ability` | `static:cost_modifier:countedBy:count:zone:filter:sharesNameWithSource` | I cost :rb_energy_2: less for each card with my name in your trash. |
| 97 | `ven-097-166` Spiderling | `unsupported_ability` | `static:amount:count:filter:excludes` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / I have +1 :rb_might: for each other unit you control here with my name. / You… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
| 99 | `ven-099-166` Tornado Warrior | `targeting_effect` | `optional:empower:filter:no_type` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / When you play me from face down, you may empower something here. Disempower i… |
| 101 | `ven-101-166` Gust Monk | `unsupported_node` | `cost_gated:banish` | You may pay :rb_energy_1: as an additional cost to play me. / When you play me, if you paid the additional cost, banish a card from any trash to give a unit [As… |
| 103 | `ven-103-166` Shadows of the Past | `unsupported_effect` | `return:from:trash:owner:none` | Return up to 2 units from trashes to their owners' hands. |
| 104 | `ven-104-166` Tail-Cloaked Matriarch | `unsupported_effect` | `play:binding:unrecorded` | [Empower] :rb_energy_2::rb_rune_chaos: (:rb_energy_2::rb_rune_chaos:: Empower me. Use only if not Empowered.) / When I become [Empowered], you may choose a unit… |
| 106 | `ven-106-166` Wind and Ghosts | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | [Action] (Play on your turn or in showdowns.) / Choose a unit at a battlefield. If it has 3 :rb_might: or less, banish it. Otherwise, return it to its owner's h… |
| 107 | `ven-107-166` Decree of Discord | `targeting_effect` | `return:filter:domainIds` | Return any number of enemy Order (:rb_rune_order:) units with total Might 5 or less to their owners' hands. |
| 108 | `ven-108-166` Forgotten Relic | `unsupported_node` | `delayed:nested:subject` | When you play this or at the start of your Beginning Phase, [Burn 1]. When you burn a unit this way, do this: Give a friendly unit +:rb_might: equal to the burn… |
| 111 | `ven-111-166` Minah Swiftfoot | `unsupported_node` | `choice:mode:0:unsupported_field:discard.source:each_player:chooses` | When I move to a battlefield, choose one — / Each player discards 1. / Each player draws 1. |
| 112 | `ven-112-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. (It has "When I attack, you may banish a unit from your trash. If you do, give me [Ass… |
| 112 | `ven-112a-166` Zed, Without a Sound | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | When I conquer, play a 0 :rb_might: Shadow Clone unit token to your base. / [Action][>] :rb_energy_1::rb_rune_chaos:: Move me and a Shadow Clone you control to … |
| 113 | `ven-113-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. (Put the top 2 cards of your Main Deck into your trash.) / When I conquer, give a spell in your trash [Flow] equal to its cost this … |
| 113 | `ven-113a-166` Kennen, Storm of Shuriken | `unsupported_keyword` | `grant_keyword:flow` | When you play me, [Burn 2]. / When I conquer, give a spell in your trash [Flow] equal to its cost this turn. |
| 114 | `ven-114-166` Kharox | `targeting_effect` | `optional:sequence` | [Empower] :rb_energy_6::rb_rune_chaos::rb_rune_chaos: (:rb_energy_6::rb_rune_chaos::rb_rune_chaos:: Empower me. Use only if not Empowered.) / When I become [Emp… |
| 115 | `ven-115-166` Ocean Drake | `targeting_effect` | `optional:return:filter:lacksTags` | You may play me to an open battlefield. / When you play me, you may return a non-Dragon unit to its owner's hand. |
| 117 | `ven-117-166` Disciple of Shen | `unsupported_ability` | `static:target:self` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / I have [Shield 3] while I'm at a battlefield with exactly one other unit you … |
| 119 | `ven-119-166` Keeper of Law | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:controller:friendly` | I cost :rb_energy_2::rb_rune_order: less if you control a battlefield with exactly two units there. |
| 125 | `ven-125-166` Hungry Wolf | `unsupported_node` | `modifier:permission:activate_this_ability` | :rb_rune_order:: Ready me and give me +1 :rb_might: this turn. Use only if you've chosen an enemy unit this turn and only once each turn. |
| 127 | `ven-127-166` Lacerate | `unsupported_effect` | `disempower` | Choose a unit. If it's [Empowered], disempower it. Then kill it if it has 3 :rb_might: or less. / [Flow] :rb_energy_4::rb_rune_order::rb_rune_order: (You may pl… |
| 129 | `ven-129-166` Sacred Protector | `unsupported_ability` | `static:condition:unresolved` | I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control. |
| 130 | `ven-130-166` Aurok General | `unsupported_ability` | `static:empowered:target:each` | [Empower] :rb_energy_3::rb_rune_order: (:rb_energy_3::rb_rune_order:: Empower me. Use only if not Empowered.) / [Empowered][>] Your units that are [Empowered] h… |
| 131 | `ven-131-166` Decree of Unity | `targeting_effect` | `kill:filter:domainIds` | Kill an enemy Chaos (:rb_rune_chaos:) unit or gear. |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` | When you play me, name a spell. / While I'm at a battlefield, opponents can't play spells with that name. |
| 134 | `ven-134-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) / I can be [Empowered] up to three times. / I have +2 :rb_might: for each time I'm [Empowered]. / While I'm… |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` | [Equip] :rb_energy_1::rb_rune_order: (:rb_energy_1::rb_rune_order:: Attach this to a unit you control.) / As this is attached to a unit, choose another friendly… |
| 139 | `ven-139-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: (:rb_energy_3::rb_rune_rainbow:: Empower this. Use only if not Empowered.) / [Action][>] :rb_exhaust:: If it's your tur… |
| 142 | `ven-142-166` Dominus | `unsupported_node` | `grant_ability:activated` | [Action] (Play on your turn or in showdowns.) / This turn, double a unit's Might and give it ":rb_rune_rainbow::rb_rune_rainbow:: Ready me." |
| 143 | `ven-143-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. (I become Empowered if I'm not already.) / [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 149 | `ven-149-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: (:rb_energy_2::rb_rune_rainbow::rb_rune_rainbow:: Empower me. Use only if not Empowered.) / :rb_energy… |
| 152 | `ven-152-166` Rebuttal | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a spell with Energy cost no more than :rb_energy_4:.  You may pay :rb_rune_rainbo… |
| 156 | `ven-156-166` Lightning Rush | `targeting_effect` | `optional:choose:filter:no_type` | Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. / [Flow] :rb_energy_2::rb_rune_rainb… |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
| 173 | `ven-173-166` Swain, Visionary | `unsupported_node` | `conditional:event_occurred:card_played` | [Vision] / When I conquer, if you've played a non-token unit, a non-token gear, and a spell this turn, you score 1 point. |
| 178 | `ven-178-166` Nasus, Guardian of Knowledge | `unsupported_trigger` | `filter.namedConditions:is_at_my_battlefield` | Once each turn, when an enemy unit here dies, channel 1 rune exhausted. |
| 181 | `ven-181-166` Gangplank, Naval | `unsupported_ability` | `static:empowered:replacement` | [Empower] :rb_rune_body::rb_rune_body: / [Empowered][>] If a spell or ability that chooses me would stun me, give me -:rb_might:, or return me to hand, give me … |
| 185 | `ven-185-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) / I can be [Empowered] up to three times. / I have +2 :rb_might: for each time I’m [Empowered]. / While I'm… |
| 186 | `ven-186-166` Morgana, Vindictive | `unsupported_node` | `marked_damage` | [Ambush] / When you play me, deal damage to a unit equal to the damage marked on it. |
| 189 | `ven-189-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: / [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready… |
| 189 | `ven-189-star-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: / [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready… |
| 191 | `ven-191-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. / [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 191 | `ven-191-star-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. / [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 194 | `ven-194-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: / :rb_energy_1:, :rb_exhaust:: Ready a gear. / [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gea… |
| 194 | `ven-194-star-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: / :rb_energy_1:, :rb_exhaust:: Ready a gear. / [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gea… |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#doubler-les-degats` (le Replacement de
  dégâts pour le tour, Prevent puis Double) et `#tout-degat-de-son-controleur` (la provenance des dégâts, lue aux trois
  sites du létal).
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#bannir-depuis-une-zone` (le Banish depuis le
  Trash, le jeu de ce que la source a banni en payant).
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#un-par-lieu` (une désignation par Location) ; `MOTEUR_INDEX.md`
  régénéré.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#une-seconde-forme-du-geste-de-jeu` (le coût alternatif de `Jhin` au menu
  contextuel, le jour où le moteur l’offre) ; zéro ligne de JS.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.85** de la table des versions ; ADR 0121 ; `docs/adr/README.md`,
  `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine (`@`-importés) : **rien**.
