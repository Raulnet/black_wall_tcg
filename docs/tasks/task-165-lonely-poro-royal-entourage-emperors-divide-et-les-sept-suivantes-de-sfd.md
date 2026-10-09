# Task 165 — SFD, rangs 36 à 59 : de Lonely Poro à Svellsongur

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 18 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-29 (plan 27, deuxième task)**, part au merge de la 164. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Le handler `attach` / `detach` est livré par la 164 (Angle Shot) : cette task
le **réutilise**.

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Lonely Poro | 036 | `unsupported_node` | `conditional:look_back` | Ornn Poro Attack Force |
| Royal Entourage | 039 | `unsupported_node` | `choice:mode:0:targeting_effect:ready:no_target` | — |
| Emperor's Divide | 043 | `targeting_effect` | `move:determiner:any` | Best Of Ivern, Vex Spiderlings |
| Legion Quartermaster | 044 | `unsupported_ability` | `static:action` | Ornn Poro Attack Force |
| Not So Fast | 045 | `targeting_effect` | `counter:filter:includesAbilities` | Orn Power Nexus, Ornn Fire Below, Vex Spiderlings |
| Aphelios, Exalted (×3) | 049 | `unsupported_trigger_restriction` | `participant` | — |
| Azir, Ascendant (×2) | 050 | `unsupported_ability` | `activated:use_restriction:once_per_turn` | — |
| Jax, Unmatched (×2) | 054 | `unsupported_ability` | `static:target:zone` | — |
| Needlessly Large Yordle | 055 | `unsupported_ability` | `static:cost_modifier:countedBy:event_count` | — |
| Svellsongur | 059 | `unsupported_ability` | `static:condition:named:is_attached` | Orn Power Nexus |

Dix textes, quatorze impressions.

## 1. Lonely Poro — « *[Deathknell] — If I died alone, draw 1* » (808.1.c, 808.1.d.2, 808.1.d.3, 740.2.a)

Une condition sur l'état de la source **au moment de sa mort** (`look_back`). 808.1.d.3 : avant
d'envoyer la carte à la trash, on **note** son lieu, ses attributs et tout ce dont l'effet a besoin.
« alone » (740.2.a) : aucune autre unité amie au même lieu — la condition `alone` existe (task-27),
il faut la lire sur la **note** prise à la mort et non sur le plateau d'après. Unsung Hero (169, « If
I was [Mighty] ») est la même forme sur un autre fait : l'écrire ici pour les deux, la note portant
le lieu, la Might courante (710) et la solitude. **⚖️ n°1** — où vit la note : **A**, sur l'événement
émis (`EmittedEvent`, qui porte déjà `participantInstanceIds` et `chosen_at`), sans schéma si
l'événement ne survit pas à la résolution ; B, sur l'item de Chain (schéma). **A** si la déclenchée
se résout avant tout snapshot intermédiaire ; sinon B avec ADR — à mesurer, pas à supposer.

## 2. Royal Entourage — « *When you play me, ready or exhaust a legend* » (355.9.a.4, 355.10.a, 174.5, 414.1.b, 415.1)

Un mode à deux branches sur **une** cible : un Legend dans la Legend Zone (355.9.a.4), zone publique
donc ciblée (355.10.a, 174.5). N'importe quel Legend, le sien ou celui de l'adversaire. Le refus dit
que `ready` ne sait pas viser un Legend (`no_target`) : `TargetZone` doit gagner la Legend Zone, et
`ready` / `exhaust` s'y appliquer (414.1 : un Game Object non-sort sur le Board). 414.1.c / 415.1.c :
déjà dans l'état demandé, rien ne se passe — la branche reste choisissable.

## 3. Emperor's Divide — « *Move any number of friendly units at a battlefield to their base* » (355.13, 355.10.b, 420.1, 446.1, 449.1)

« any number », zéro compris (355.13), à **un** battlefield (`colocated`, la 157). C'est un Move
(446.1), pas un Recall : les « When I move » partent. Le `determiner: any` est celui de Fox-Fire
(161) sans borne de total — si la 161 a écrit la sélection multiple bornée, celle-ci est son cas
sans borne. Bard (166) et Azir, Sovereign (169) partagent le refus. `[Hidden]`, `[Action]` écrits.

## 4. Legion Quartermaster — « *As an additional cost to play me, return a friendly gear to its owner's hand* » (356.2.a.1, 356.7, 357.2, 203.3, 355.10.c)

Un coût additionnel **obligatoire** non standard (356.2.a.1 : « as an additional cost » sans
« may »). 203.3 : sans gear ami à renvoyer, la carte est **injouable**. 355.10.c : le gear n'est pas
une cible. Le renvoi va à la main du **propriétaire**. `CardAdditionalCost` porte les coûts
optionnels de la 143 ; l'obligatoire est la même liste sans la question, et l'offre doit vérifier
qu'il est payable.

## 5. Not So Fast — « *Counter an enemy spell or ability that chooses a friendly unit or gear* » (425, 425.1.a, 355.9.a.2, 355.6, 383.4.b.3)

Un `counter` dont la cible est un **sort ou une capacité** sur la Chain (355.9.a.2), filtré par ce
que cet item **cible** : « chooses » veut dire cible (383.4.b.3, par la 355.6). Le filtre lit donc
les cibles de l'item visé et demande si l'une est une unité ou un gear ami du lanceur. Le `counter`
de la 72 ne vise que des sorts (`includesAbilities`, le refus) : l'étendre aux capacités, qui n'ont
pas de carte (425.1.a : rien ne va à la trash).

## 6. Aphelios, Exalted — « *When you attach an Equipment to me, choose one that hasn't been chosen this turn — Ready 2 runes. Channel 1 rune exhausted. Buff a friendly unit* » (818.2, 818.2.a, 434.3, 430, 426.1.b.1)

Deux choses. L'**événement** : « attach an Equipment to me » — émis quand une action Attach se
termine avec la source pour Top-Most (434 ; 818.2.a nomme l'événement quand il vient d'Equip, mais
le texte dit « attach », donc toute attache : Weaponmaster, Quick-Draw, un sort). Le refus
`participant` est sur la restriction « to me ». Puis un **mode à mémoire de tour** : trois branches,
chacune choisissable une fois par tour — `TurnLedger` par source. Jax, Unrelenting (167) écoute le
même événement : l'émetteur s'écrit ici.

## 7. Azir, Ascendant — « *[C]: [Action] — Choose a unit you control. Move me to its location and it to my original location. If it's equipped, you may attach one of its Equipment to me. Use only once per turn* » (377.2.b, 420.1, 446.3, 434.1.f, 818.3)

Un échange de lieux (deux Moves simultanés, 446.3 — la forme de Tideturner, à vérifier écrite),
puis une attache optionnelle conditionnée à l'état Equipped (818.3). « Use only once per turn » :
une restriction d'usage (377.2.b) comptée par source sur le registre du tour. Le refus
`once_per_turn` est scindé depuis la 41 et n'a jamais eu de producteur : l'écrire génériquement.

## 8. Jax, Unmatched — « *Each Equipment in your hand has [Quick-Draw]* » (819.1.b, 819.1.c, 819.1.d, 366.2.a, 801.3.a)

Un octroi à des cartes **en main** (`static:target:zone`). Quick-Draw donne `[Reaction]` (819.1.b)
et « When you play this, attach it to a unit you control » (819.1.d). Comme l'Accelerate accordé de
Rek'Sai (164), l'octroi se lit au moment de **l'offre** et du jeu, pas sur le Board : même site
(`PermissionGrants` interrogé par l'origine), second mot-clef.

## 9. Needlessly Large Yordle — « *I cost [2][C] less for each point you scored from holding this turn* » (356.4.a, 356.6, 469.2, 366.2.a)

La forme de Battering Ram (164) avec un autre événement compté : les points marqués par **Hold**
(469.2) ce tour. La remise porte sur l'Énergie **et** la Power (356.6 : ni l'une ni l'autre sous
zéro). `[Shield 5]`, `[Tank]` écrits.

## 10. Svellsongur — « *As this is attached to a unit, copy that unit's text to this Equipment's effect text for as long as this is attached to it* » (369.1, 370.1.b.1, 136.2.c, 718.3, 477.1.b, 477.2.c)

Le cas lourd de la tranche. Un remplacement en « as » (370.1.b.1) qui **copie le texte** du
Top-Most dans l'Effect Text de l'Equipment — lequel est ensuite appendu au Top-Most (718.3,
477.2.c) : l'unité a donc ses capacités **deux fois**. **⚖️ n°2** — **A**, l'écrire par
`BorrowedAbilitiesShape` (les capacités empruntées existent) en doublant les capacités de l'unité
tant que l'attache dure, sans schéma si tout est dérivé de l'attache ; B, refus nommé
(`copy_text:effect_text`) et dossier à part. **A** si le doublement se dérive ; **B** dès qu'il
demande de stocker un texte. Dans les deux cas l'écart est écrit.

## Ce qui existe (fichiers)

- `Game/Trigger/*` (`EmittedEvent`, `EventFact`), `TriggerConditionShape.php`, `TurnHistoryConditionShape.php` ;
- `Game/Play/TargetZone.php`, `TargetRequirement.php`, `OptionChoiceShape.php`, `RiftboundModeChoice.php` ;
- `MoveZoneShape.php`, `ToOrFromBaseShape.php`, `RiftboundMoveAction.php` ;
- `AdditionalCostShape.php`, `CardAdditionalCost.php`, `RiftboundPlayableCards.php` ;
- le handler `counter` (72), `Game/Chain/*` ;
- `Game/Play/ActivationRestriction.php`, `EventOccurredConditionShape.php`, `TurnLedger` ;
- `PermissionGrants.php`, `GrantableKeywords.php`, `WeaponmasterEquip.php` ;
- `CostModifierShape.php` ; `BorrowedAbilitiesShape.php`, `LayersResolver.php`.

## Tranches

- **T1** — Lonely Poro (n°1, ⚖️ n°1), Legion Quartermaster (n°4), Needlessly Large Yordle (n°9).
- **T2** — Royal Entourage (n°2), Emperor's Divide (n°3), Not So Fast (n°5).
- **T3** — l'équipement : Aphelios (n°6, l'émetteur), Azir (n°7), Jax (n°8), Svellsongur (n°10, ⚖️ n°2).
- **T4 — la mesure** : couverture globale ET par Set ; Lux/Garen identique attendu ; `Ornn Poro
  Attack Force` et `Vex Spiderlings` contre `Garen Proving Grounds` (premières références si elles
  n'en ont pas), 30 parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (14 impressions). Un schéma possible (la note de mort, ⚖️ n°1 en B).

## Livrée

Worktree `agent-task-165`, commits `Task-165 T1` → `T5`, **opus-moteur**, 2026-09-29. **Huit textes sur dix entrent
(douze impressions sur quatorze) — dont deux déjà entrés au lancement —, et trois impressions de plus en avance** :
SFD refusées 79 → **65**, UNL 119 → **118**, couverture 172 / 712 / 296 → **173 / 726 / 281**
([`#couverture-165`](#couverture-165)).

- **Au lancement** (`main` `c44be8d7`), `Emperor's Divide` était entrée par la task-161 (« *any number* ») et
  `Needlessly Large Yordle` par la task-164 (la remise comptée en `held`) : constaté, rien d'écrit.
- **T1 — la note de départ et le renvoi en coût.** `Lonely Poro` ×2 et `Unsung Hero` (169, en avance) :
  `DepartureNote` est le SEUL rédacteur de la note de la 808.1.d.3 — la Might courante (710) et la solitude
  (740.2.a) —, posée par `Kill::announce()` AVANT le déplacement sur la charge utile du `permanent_killed`
  (`EventFact` `#la-note-de-depart`) ; `DepartureNoteConditionShape` lit les deux conditions en `NotedAtDeparture`.
  `Legion Quartermaster` : CardAst **2.166** `ReturnCostNode`, lu par `ActivationReturn` (la sixième composante qui
  désigne) et payé par `PlayCard::returnForCost()` au geste unique du *bounce* ; sans gear ami, la carte n'est pas
  offerte (203.3). `Rumble, Hotheaded` : la même note est écrite pour le recyclage payé en résolution (`ChainItem`
  `#la-might-notee`, `LimitedPlayCost` `#une-remise-notee`) — écart n°3. `Royal Entourage` : la grammaire partage
  l'objet de « *ready or exhaust a legend* ». Schéma d'état **1.69** ([ADR 0100](../adr/0100-schema-1-69-la-note-prise-au-depart.md)).
- **T2 — les cibles.** `Royal Entourage` : la Legend Zone des deux sièges était balayée depuis la task-154, les deux
  modes visent n'importe quelle légende. `Not So Fast` : `TargetRequirement` `#un-sort-ou-une-capacite` (une
  capacité de la Chain désignée par sa source, sans type ni `[Deflect]` lus sur elle) et `#ce-que-litem-a-choisi`
  (l'item visé a désigné un objet que la seconde contrainte admet) ; `Counter::perform()` retire la capacité.
- **T3 — l'équipement.** `Aphelios, Exalted` ×3 : le fait `attach` porte le Top-Most en participant, et « *an
  Equipment* » se lit sur l'attaché (`TriggerListener` `#lattache-a-moi`) — l'émetteur de la 167, `Jax,
  Unrelenting` ×2 entre en avance. `Azir, Ascendant` ×2 : `ActivationRestriction::OncePerTurn` (le registre du
  tour garde `usedAbilities`), l'échange de `Tideturner` lu à la racine d'une séquence, « *If it's equipped, you may
  attach one of its Equipment to me* » compilé en UNE attache (`TargetRequirement` `#attache-au-designe`). `Jax,
  Unmatched` ×2 : `QuickDrawGrantShape` / `GrantedPermission::QuickDrawInHand`, lu par
  `PermissionGrants::grantsQuickDraw()` à l'offre (`[Reaction]`) et au détecteur (l'attache de la 819.1.d).
  `Svellsongur` : ⚖️ n°2 en B (écart n°6).
- **T4 — la mesure** ([`#couverture-165`](#couverture-165), [`#cpu-165`](#cpu-165), [`#gardes-165`](#gardes-165)).
- **T5 — la documentation.**

### Écarts au cadrage, nommés

1. **Numéros** : tous relus au `grep -nE "^NNN\."`. Une nuance : la 446.3 dit « *Moving is instantaneous* », pas
   « *deux Moves simultanés* » — l'échange se fonde sur la 420.1 et l'exemple de la 383.3.a, comme à la task-155.
   Aucun numéro faux dans les messages de commit.
2. **⚖️ n°1 — la condition de l'option A n'est PAS remplie, et la note vit quand même sur le fait** : un Deathknell
   est posé Pending (808.1.d.2) et les deux sièges reçoivent la Priority avant qu'il résolve, donc un snapshot
   s'intercale toujours. La note est posée sur l'événement émis (A) et voyage par la charge utile que l'item porte
   déjà depuis la 1.42 ; ce qui monte le schéma est la clef nouvelle, pas un champ d'item (B écarté comme doublon).
   Schéma 1.69, ADR 0100.
3. **`Rumble, Hotheaded` n'entre pas** : la note de la Might est écrite (au paiement, sur l'item qui résout) et relue
   par le jeu en résolution, mais le Mech à jouer est une SECONDE désignation dans le `then` d'une porte qui désigne
   déjà l'unité recyclée — un pas de branche ne porte pas de cible (`branchSteps()`). Refus nommé
   `cost_gated:resolution:then:play` (au lieu de `play:cost_reduction:stat_ref`), partagé avec `Jayce, Man of
   Progress` ×2. La liaison du coût est désormais posée au rang de la porte, ce qui rend la remise compilable.
4. **`Azir` — la désignation de l'Equipment se fait à l'étape 2**, pas au moment où le « *you may* » se lit : la
   condition « *if it's equipped* » est exactement la population « *one of its Equipment* », et « *you may* » le
   « *up to one* » de la grammaire (355.13).
5. **`Not So Fast` — deux capacités d'une même source sur la Chain** se désignent par le même identifiant : la plus
   haute est contrée (zéro occupant mesuré). `Repulse` (UNL) descend sur `counter:filter:lacksTargetsFilter`.
6. **⚖️ n°2 — `Svellsongur` en B, refus nommé `copy_text:effect_text`** : le doublement ne se dérive de l'attache que
   pour les déclenchées — ce moteur n'honore un Effect Text que s'il n'écoute (`#effect-text-honore`), aucune couche
   n'applique un mot-clef ni une passive d'Effect Text, les activées d'un Effect Text ne sont pas offertes — et une
   déclenchée copiée devrait porter jusqu'à sa résolution la carte dont le TEXTE part (un stockage). Dossier à part.
7. **`Jax, Unmatched` — l'accord est relu à la détection** : une source partie entre le jeu de l'Equipment et la
   détection de fin de pas ne l'accorde plus (zéro occurrence mesurée).
8. **Témoins changés** : `Azir, Ascendant` compile, donc le Chosen Champion refusé des tests d'offre devient
   `Zilean, Time Mage` (`replacement:card_played`) ; `participant` hors de « *attach … to me* » est refusé sous
   `participant:shape`.
9. **Trois impressions en avance** : `Unsung Hero` (169, par la note), `Jax, Unrelenting` ×2 (167, par l'émetteur).
10. **Les listes du cadrage ne jouent pas toutes les cartes** : `Legion Quartermaster` est dans le SIDEBOARD
    d'`Ornn Poro Attack Force` (jamais en jeu) ; `Not So Fast` n'est jamais offerte dans `Vex Spiderlings` et l'est une fois dans `Orn Power
    Nexus 9 Seals`, jamais prise — un siège CPU passe sa Reaction (politique, ADR 0065, hors
    périmètre) ; `Svellsongur` reste refusée.
11. **Écrans** : le refus `ability_already_used_this_turn`, le motif `already_used_this_turn`, la cible d'une
    capacité désignée par sa source et l'Equipment offert en `[Reaction]` ne sont pas montrés
    (`plateau.md#une-fois-par-tour-au-navigateur`, zéro ligne de JS).

## Mesures

<a id="releve-165"></a>
### Le relevé d'entrée — `main` `c44be8d7`, avant toute ligne de code

Couverture 172 / 712 / 296 ; refusées OGN 0 / OGS 0 / SFD 79 / UNL 119 / VEN 98. `Emperor's Divide` et `Needlessly
Large Yordle` exécutables ; les huit autres textes sous le refus que le lancement nommait ; `Rumble, Hotheaded` ×2
sous `play:cost_reduction:stat_ref`.

<a id="couverture-165"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`main` `c44be8d7`) | après |
|---|---|---|
| jouables avec effet / exécutables sans effet / refusées | 172 / 712 / 296 | **173 / 726 / 281** |
| OGN (avec effet · sans effet · refusées) | 84 · 269 · 0 | 84 · 269 · 0 |
| OGS | 9 · 15 · 0 | 9 · 15 · 0 |
| SFD | 33 · 175 · 79 | **34 · 188 · 65** |
| UNL | 25 · 144 · 119 | **25 · 145 · 118** |
| VEN | 21 · 109 · 98 | 21 · 109 · 98 |

Comparaison carte à carte des deux `var/set-coverage.json` — **19 cartes changent**, toutes nommées :

| Verdict | Cartes |
|---|---|
| entrent — la task (13 impressions) | `Lonely Poro` ×2 (SFD, UNL), `Royal Entourage`, `Legion Quartermaster`, `Not So Fast`, `Aphelios, Exalted` ×3, `Azir, Ascendant` ×2, `Jax, Unmatched` ×2 |
| entrent — en avance (3 impressions) | `Unsung Hero` (169), `Jax, Unrelenting` ×2 (167) |
| descendent d'une couche (3) | `Rumble, Hotheaded` ×2 (`play:cost_reduction:stat_ref` → `cost_gated:resolution:then:play`), `Repulse` (UNL, `counter:filter:includesAbilities` → `counter:filter:lacksTargetsFilter`) |
| change de nom | `Svellsongur` (`static:condition:named:is_attached` → `copy_text:effect_text`, ⚖️ n°2 B) |

**CardAst** : 2 artefacts sur 1 180 changent (`sfd-039-221`, `sfd-044-221`), 5 autres ne diffèrent que par la
renumérotation des `cost_binding_N` que le coût neuf consomme ; `make ast-report` identique (0 non résolu, 0 texte
perdu).

<a id="cpu-165"></a>
### Les paires CPU — `riftbound:game:measure`, 30 parties, graines 1..30, `php -d memory_limit=4G`

Le « avant » est **rejoué** sur le code de `main` dans ce worktree, avant la première ligne de code. Les jeux se
comptent dans `session_decisions` (`play:` acceptés).

| Paire | avant (score / pas / gels) | après (score / pas / gels) | cartes de la task jouées après (fois / parties) | graines qui changent de longueur |
|---|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` | 12-18 / 21 614 / 0 | **12-18 / 21 614 / 0** — identique, graine par graine | aucune | 0 |
| `Ornn Poro Attack Force` / `Garen Proving Grounds` (première référence) | 17-13 / 18 664 / 0 | **17-13 / 19 113 / 0** | `Lonely Poro` 45 / 26 (Deathknell résolu 37 fois) | 19 |
| `Vex Spiderlings` / `Garen Proving Grounds` (première référence) | 0-30 / 10 916 / 0 | **0-30 / 10 916 / 0** — identique | `Not So Fast` 0 (jamais offerte) ; `Emperor's Divide` 39 / 26 avant comme après | 0 |
| `Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` | 15-15 / 24 970 / 0 | **15-15 / 24 970 / 0** — identique | `Not So Fast` offerte 1 fois, jamais prise ; `Svellsongur` refusée | 0 |

**Chaque déplacement a sa carte.** Lux/Garen, Vex/Garen et Voilbear/Orn ne jouent aucune carte que la task ouvre :
identiques à l'unité près. Dans `Ornn Poro Attack Force`, `Lonely Poro` — jamais offerte avant — est jouée 45 fois
dans 26 parties, et son Deathknell résout 37 fois (`conditional:noted:alone`) : 19 graines changent de longueur,
+449 pas, le score ne bouge pas. `Legion Quartermaster` est au sideboard de cette liste (écart n°10). **0 gel sur
240 parties** (120 avant, 120 après ; 30/30 terminées partout, aucune sans gagnant).

**La référence Lux/Garen du plan reste 12-18 / 21 614.**

<a id="gardes-165"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **3 891 tests, OK** (3 notices PHPUnit préexistantes) — 3 881 à l'entrée, +10 : `SpiritforgedRanksThirtySixToFiftyNineTest` (11), `RiftboundUseRestrictionTest` (−1, `once_per_turn` sort du fournisseur des refusées). Assertions 61 111 → 61 109 |
| `make test-suites-check` | vert (3 891 = somme des suites) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make ast-report` | 0 non résolu, 0 texte perdu, aucune catégorie de `report-gaps` ne bouge |
| `make db-e2e` + `make js-e2e` | **68 passed** (10,5 min) — aucune spec ne touche aux cartes de la task |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make rules-check` | verts ; 1 814 ancres, 0 cassée |

Rejouer la mesure : `sh measure.sh after` (script non suivi : les quatre paires sur la base de dev, puis les
`play:` acceptés depuis `session_decisions`) ; `docker compose exec -T php php var/set-coverage.php` (la couverture
par Set, carte à carte).

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#la-note-de-depart`, `#equipe` (neuves) ;
- `…/moteur/10-ciblage.md` — `#un-sort-ou-une-capacite`, `#une-legende`, `#attache-au-designe` (neuves) ;
- `…/moteur/13-permissions.md` — `#quick-draw-en-main` (neuve) ;
- `…/moteur/14-couts-additionnels.md` — `#rendre-un-gear-en-cout` (neuve) ; `#recycler-une-unite-en-cout` réécrite
  au présent (la note écrite, le refus de `Rumble` renommé) ;
- `…/moteur/16-grain-du-refus-et-declenchements.md` — `#une-fois-par-tour` (neuve) ; le paragraphe de la septième
  circonstance `participant` réécrit au présent ;
- `…/moteur/05-destinations-modes-et-retrait.md` — `#echanger-deux-places` (l'échange à la racine) ;
- `…/moteur/18-charge-utile-et-structure-du-tour.md` — la ligne `might`, `alone` de la table des clefs ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.69** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#une-fois-par-tour-au-navigateur` (neuve, consignée, zéro JS) ;
- `docs/adr/0100-schema-1-69-la-note-prise-au-depart.md` (neuf) et `docs/adr/README.md` régénéré ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md` et `docs/rules-citations.md` régénérés ;
- `.agent/*.md` racine (`@`-importés) : **rien**.
