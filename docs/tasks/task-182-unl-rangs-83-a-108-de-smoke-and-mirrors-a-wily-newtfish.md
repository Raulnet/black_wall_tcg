# Task 182 — UNL, rangs 83 à 108 : de Smoke and Mirrors à Wily Newtfish

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 15 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, quatrième task)**, part au merge de la 181. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Smoke and Mirrors | 83 | sort | `targeting_effect` | `choose:unrecorded_restriction` | — |
| Zilean, Time Mage | 86 | unité Champion | `unsupported_ability` | `replacement:card_played` | — |
| Gutter Palace | 88 | gear | `unsupported_node` | `conditional:existence:zone:role:none` | — |
| Jhin, Meticulous Killer (×2) | 89 | unité Champion | `unsupported_ability` | `static:cost_gated` | — |
| LeBlanc, Everywhere at Once (×2) | 90 | unité Champion | `unsupported_ability` | `static:trigger_suppressor` | — |
| Call to Battle | 101 | sort | `unsupported_effect` | `move:to:battlefield:chosen` | — |
| Disposal Order | 103 | sort | `unsupported_node` | `choice:mode:0:targeting_effect:choose:zone:trash` | Ambessa Fox And Wolf |
| Gentle Gemdragon | 104 | unité | `unsupported_trigger` | `alt:0:filter.tags` | Voilbear Dragon Storm |
| Repulse | 106 | sort | `targeting_effect` | `counter:filter:lacksTargetsFilter` | Baron Do Mf Things, Jayce Aurora Blue 1, Voilbear Dragon Storm, Renekton Draft, Renekton Nexus |
| Wily Newtfish | 108 | unité | `unsupported_ability` | `static:condition:named:has_gained_xp_this_turn` | — |

Dix textes, douze impressions. `Repulse` est jouée par **cinq** listes de référence.

## 1. Smoke and Mirrors — « *[Hidden]. [Action]. Choose a unit you control and another unit you control at a different location. If at least one of them has [Temporary], move each to the other's location. Draw 1.* » (355.5, 811.1.d.2.a, 816, 420.1)

Deux cibles amies dont la seconde est contrainte **par rapport à la première** (« at a different
location ») — c'est l'aveu `unrecordedRestriction` (355.5) que l'engin refuse par son nom. Écrire la
contrainte relationnelle entre deux cibles (`TargetExclusion` sait exclure une instance ; il faut
exclure un **lieu**). L'échange de lieux est la 433 déjà écrite (168, `swapsTheTwo`) sous condition
d'un mot-clef sur l'une des deux. La 811.1.d.2.a cite cette carte : jouée depuis la face cachée, la
première cible est prise au lieu de la carte cachée, la seconde ailleurs par construction.

## 2. Zilean, Time Mage — « *Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead.* » (371, 371.1, 371.2, 371.2.b, 369.1, 370.1.b)

La 371.2.b cite cette carte : un Replacement **optionnel**, « once each turn », sur l'événement
« jouer un jeton unité ». Le remplacement optionnel existe (160, le pas rejoué) ; ce qui manque est
l'événement « *play a token* » comme événement remplaçable, et la limite « once each turn »
(371.1 : appliqué à N événements par tour, **refuser n'use pas** la limite, 371.2.b). La « copie
additionnelle » est un **second jeton de la même définition**, pas une copie au sens 477.1.b.

## 3. Gutter Palace — « *At the start of your Beginning Phase, if you have exactly 4 cards in hand and exactly 4 units at battlefields, you win the game. — Discard 1, [E]: Play a 1 [M] Bird unit token with [Deflect].* » (195, 196, 390.2, 187.7, 809)

**Une victoire par effet** (195 : « *A player also wins the game if an effect instructs them to do
so* », 196 : la partie s'arrête). Relever comment le moteur termine une partie aujourd'hui (le
Cleanup de la 472) et écrire la fin **immédiate** par instruction — `winner_index` posé hors Cleanup.
La condition compte deux populations exactes (main, unités aux battlefields). L'activée crée le jeton Bird
de la 187.7 (1 Might, tag Bird, `[Deflect]`), payé par une défausse et l'exhaust. Aucune liste de référence ne la joue ; un scénario de
test gagne par elle.

## 4. Jhin, Meticulous Killer — « *[Vision]. If you've spent [4] or more to play a spell this turn, you may play me for [Mind].* » (366.2, 366.2.a, 817)

Un **coût alternatif** sous condition d'un fait du tour (l'Energy dépensée pour UN sort, au registre
— `energy_spent` existe, 131 ; ici bornée à un seul sort de 4 ou plus). Le coût alternatif écrit
existe depuis la 179 (`AlternatePlayCost::Legion`) : l'étendre à une condition générique plutôt
qu'à un mot-clef (366.2.a : s'applique depuis toute zone d'où la carte se joue).

## 5. LeBlanc, Everywhere at Once — « *[Backline]. Your [Temporary] effects at my battlefield don't trigger.* » (826, 816.1.c, 383.2)

Un **suppresseur de déclencheur** : ce qui ne déclenche pas est l'effet de `[Temporary]` lui-même
(816.1.c, le kill au début de la Beginning Phase) pour les permanents du contrôleur au lieu de
LeBlanc — ses Sprites et Reflections y survivent tant qu'elle y est. C'est une passive qui retire
une capacité déclenchée à une population (477.2.a, « *removing rules text* »), bornée au lieu.
Relever si `LayersResolver` sait **retirer** un mot-clef (la couche 2 l'écrit) ; sinon l'écrire pour
X (un mot-clef quelconque), jamais pour Temporary seul.

## 6. Call to Battle — « *Move a unit you control to a battlefield you control. Then, choose an opponent. They move a unit they control to the same battlefield.* » (420.2.a, 449.1, 411)

Un Move à destination **choisie parmi les battlefields contrôlés**, puis un second Move accompli
**par l'adversaire** (411 : qui accomplit l'action), vers la même destination — l'arrêt du choix de
l'autre siège existe (`EachSeatMayInstruction`, 171 ; le Move optionnel à deux questions, 125) ; ici
l'adversaire **doit** choisir s'il a une unité, et ne choisit rien s'il n'en a aucune. La destination
du second est dérivée du premier (« the same battlefield »).

## 7. Disposal Order — « *[Reaction]. Choose one — Choose up to 3 cards from opponents' trashes. Their owners recycle them. / Draw 1.* » (355.3, 355.10.a, 355.13, 416, 416.5)

Un mode dont les cibles sont **dans le Trash adverse** (355.10.a : un Trash est Public, donc ce sont
des cibles) ; « up to 3 » (355.13), recyclées par leur propriétaire (416.5, ordre aléatoire en bas
du deck). Les modes existent (148) ; ce qui manque est la zone Trash comme population de cibles
pour un sort. Une liste la joue.

## 8. Gentle Gemdragon — « *When you play me or another Dragon, ready up to 2 runes.* » (383.4.a, 383.1)

Un déclencheur à **deux sujets alternatifs** (« me or another Dragon ») : « another Dragon » est un
filtre par tag sur l'unité jouée par le contrôleur (`alt:0:filter.tags` : la première branche de
l'alternative ne porte pas de filtre de tag). `TagVocabulary` (113). Une liste la joue (Voilbear
Dragon Storm, sept Dragons).

## 9. Repulse — « *[Reaction]. Choose a friendly unit at a battlefield. Counter an enemy spell or ability that chooses it and no other friendly unit.* » (355.9.a, 359.3.e.9.a, 421)

Un `counter` dont la cible (l'item de Chain) est **filtrée par ses propres cibles** : il cible
l'unité choisie et **aucune autre unité amie** (`lacksTargetsFilter`). Le `counter` étendu existe
(165, Not So Fast) ; lire les cibles d'un item finalisé (359.3.e.9.a : les cibles d'un item sont
lisibles, mistargets compris). Cinq listes — la carte qui déplace le plus de graines.

## 10. Wily Newtfish — « *If you've gained XP this turn, I have +1 [M] and [Ganking].* » (364.3, 364.3.a, 730.1, 810)

Une passive conditionnelle sur un **fait du tour** (XP gagnée par le contrôleur ce tour, au
registre) donnant **deux** choses — un modificateur de Might et un mot-clef. Le prédicat « has
gained XP this turn » manque au registre ; les deux grants existent.

## Ce qui existe (fichiers)

- `TargetExclusion` (132), l'échange 433 (168), `Hide.php` ;
- le remplacement optionnel et le pas rejoué (160), `TurnLedger` (`ordinal`, 75) ;
- `winner_index`, le Cleanup (472), `CreateToken` ;
- `AlternatePlayCost` (179), `energy_spent` au registre (131) ;
- `LayersResolver` (couche 2, 477.2), `KeywordsResolver` ;
- `EachSeatMayInstruction` (171), le Move optionnel (125), les modes (148) ;
- le `counter` étendu (165), `TagVocabulary` (113).

## Tranches

- **T1 — le registre du tour** : Wily Newtfish (n°10), Jhin (n°4), Zilean (n°2).
- **T2 — les cibles** : Smoke and Mirrors (n°1), Disposal Order (n°7), Repulse (n°9), Gentle
  Gemdragon (n°8), Call to Battle (n°6).
- **T3** — LeBlanc (n°5), Gutter Palace (n°3).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Voilbear Dragon Storm` / Garen
  (Gemdragon, Repulse), `Baron Do Mf Things` / Garen et `Jayce Aurora Blue 1` / Garen (Repulse),
  `Ambessa Fox And Wolf` / Garen (Disposal Order) ; 0 gel ; chaque déplacement **expliqué par la
  carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 183.

## Sortie attendue

−10 textes UNL (12 impressions). Schéma possible (la limite « once each turn » d'un remplacement,
une fin de partie par instruction) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.

## Livrée

Worktree `agent-a1ff066b2242c4b7c` (branche `worktree-agent-a1ff066b2242c4b7c`), **opus-moteur**, 2026-10-06, sur
`main` `147e7973`. **Six textes entrent sur dix, sept impressions : UNL refusées 78 → 71** ; couverture 199 / 864 / 274
→ **201 / 869 / 267** ([`#couverture-182`](#couverture-182)). Schéma d'état **1.79 → 1.80**
([ADR 0115](../adr/0115-schema-1-80-l-xp-gagnee-ce-tour.md)) ; CardAst inchangé (2.168), aucun artefact réécrit. Commits
`878f9ed1` (T1), `c21eca26` (T2), `89898e5d` (T3), puis T4-T5. **Quatre textes gardent leur refus nommé** —
`Smoke and Mirrors`, `Zilean, Time Mage`, `Jhin, Meticulous Killer` (×2), `Call to Battle` — et chacun dit ce qu'il
coûte (écart 1).

- **T1 — le registre du tour.** `Wily Newtfish` : « *If you've gained XP this turn* » est l'XP GAGNÉE depuis le début du
  tour (730.1), posée par `Player::addXp()` et vidée avec le registre du tour (`Player` `#lxp-gagnee`, schéma 1.80) ;
  `XpGainedThisTurn` est le troisième prédicat de `TurnHistoryConditionShape`. La passive accorde +1 Might et `[Ganking]`
  par le chemin des passives conditionnelles, sans une ligne de plus.
- **T2 — les cibles.** `Gentle Gemdragon` : « *another Dragon* » est un tag EXIGÉ du sujet (`TriggerListener`
  `#avec-ce-tag`, le jumeau de `#sans-ce-tag`). `Repulse` : « *that chooses it and no other friendly unit* » borne ce que
  l'item visé a désigné (359.3.e.9.a, `TargetRequirement` `#lui-et-aucun-autre`), et la 355.16 se pose sur le rang cité.
  `Disposal Order` : le Trash d'en face est une population de cibles (355.10.a, `chooseZone()`), et « *their owners
  recycle them* » redit les cartes du rang lié, toutes ensemble (416.5).
- **T3.** `LeBlanc, Everywhere at Once` : la passive qui retire le `[Temporary]` des permanents du même siège à sa
  Location (816.1.c, 359.3.f.1, `TriggerSuppressorShape`), lue par `RiftboundTriggerDetector` à chaque Beginning Phase.
  `Gutter Palace` : « *exactly 4 units at battlefields* » est la population de tous les Battlefields
  (`ExistenceConditionShape` `#a-tous-les-battlefields`) ; la fin de partie par instruction existait (`Boardgame::winGame()`,
  195, task-159) et l'activée du Bird (187.7) aussi.
- **T4 — la mesure** ([`#cpu-182`](#cpu-182)).
- **T5 — la documentation** ci-dessous et le [relevé d'UNL restant](#unl-restant-182) pour la 183.

### Écarts au cadrage, nommés

1. **Quatre textes n'entrent pas**, refus inchangés, et ce qui les débloquerait :
   - `Smoke and Mirrors` (`choose:unrecorded_restriction`) — la grammaire AVOUE « *at a different location* » au lieu de
     l'écrire : il faut un champ CardAst (la Location d'un rang antérieur, exclue — le jumeau d'`atDestinationOf`, 2.163),
     une borne `TargetRequirement` qui le lise avec sa 355.16, et un **échange simultané** de Locations : les deux Moves de
     l'artefact se citent l'un l'autre, et les exécuter dans l'ordre laisserait le second sur place ;
   - `Zilean, Time Mage` (`replacement:card_played`) — un Replacement OPTIONNEL sur le jeu d'un token, « *once each turn* »
     (371.1, 371.2.b) : la question optionnelle n'existe que pour une mort (`ReplacementQuestion` porte l'objet qui allait
     mourir, le token n'existe pas encore) ; il faut une question au site de création et un compte d'usage par tour (un
     schéma) ;
   - `Jhin, Meticulous Killer` ×2 (`static:cost_gated`) — un coût ALTERNATIF depuis la main, au choix du joueur (366.2.a) :
     l'offre est clefée par instance (`play:{instance}`), donc il faut une seconde forme du même geste (un segment
     d'identifiant, `PlayCard::begin()` qui la porte, et l'écran qui la compose) ;
   - `Call to Battle` (`move:to:battlefield:chosen`) — « *They move a unit they control to the same battlefield* » : une
     unité choisie par l'ADVERSAIRE à la résolution (355.10.e, ce n'est pas une cible) et la destination du premier Move
     notée pour le second ; compilé aujourd'hui, le troisième pas serait une cible choisie par le contrôleur au jeu.
2. **Le schéma n'est pas celui que le cadrage prévoyait** : la fin de partie par instruction existait (`winGame()`, 195,
   task-159) et la limite « *once each turn* » d'un remplacement n'est pas écrite (Zilean) ; la 1.80 porte l'XP gagnée ce
   tour, qu'aucun fait du registre ne redérive (`gain_xp` n'a pas d'événement, `EffectEventMap.json`).
3. **`LeBlanc` ne passe pas par `LayersResolver`** : le cadrage demandait de relever si la couche 2 sait retirer un
   mot-clef. Ce que la carte retire n'est pas le mot-clef — `[Temporary]` reste une caractéristique (816.3) — mais son
   déclenchement à un lieu ; le détecteur le saute là où il le synthétise. Écrit pour tout mot-clef déclenché par sa
   Trigger Condition (`TriggerSuppressorShape::READ`), un seul occupant : `[Temporary]`.
4. **`Disposal Order` n'ouvrait pas la zone Trash** : elle existait pour une cible (task-156, `Forge of the Future` ; la
   Mech de `#la-seconde-designation`) ; le neuf est le Trash du seul camp ennemi et le recyclage d'un rang lié à plusieurs
   cartes, dont le `source: owner_of_binding` ne dit rien de plus que la 416.1.c.
5. **`Repulse` pose la 355.16** (`TargetRequirement::boundRank()`), que le cadrage ne nommait pas : sans elle, le premier
   rang désignerait une unité qu'aucun item ennemi ne vise seule, et le contre resterait sans réponse.
6. **Les numéros relus** : 390.2 (cité pour `Gutter Palace`) nomme les Delayed Triggers, alors que sa capacité est une
   déclenchée ordinaire du début de Beginning Phase ; **421** (cité pour `Repulse`) est **Hide** — le `counter` est la
   **425**. Tous les autres existent ; 131, 160, 179, 168, 132, 171, 125, 148, 165, 113 et 75 du cadrage sont des
   numéros de TASK.
7. **`PlaysEverythingTest` (graine 14, `Teemo Turbo Tempo` / `Voilbear Dragon Storm`) monte à 1 Go** : `Gentle Gemdragon`
   et `Repulse` jouent désormais, la partie passe de **677 à 849 pas**, et le noyau de TEST (debug) garde la trace de
   chaque requête de carte (`profiling_collect_backtrace`) : **155 Mo** de pointe à la base, **590 Mo** après, **50 Mo**
   sans debug. 45 605 des 45 716 requêtes de la partie sont la lecture d'une carte, dont 19 587 par
   `RiftboundTargetView::describe()` — une limite d'environnement levée pour cette partie seule, pas un gel.
8. **Les commits par tranche** : T1 porte `Wily Newtfish` seule ; les listes jouables de `RiftboundPlayableCardsTest`
   (+6, dont `Wily Newtfish`) sont dans le commit de T3, parce qu'elles portent aussi les cartes de T3.
9. **`Repulse`, la carte du cadrage qui « *déplace le plus de graines* », n'en déplace aucune** : jouée par cinq listes
   de référence, elle n'a été jouée dans aucune des 120 parties des trois paires qui la portent
   ([`#cpu-182`](#cpu-182)).

<a id="mesures"></a>
## Mesures

<a id="releve-182"></a>
### Le relevé d'entrée — `main` `147e7973`, avant toute ligne de code

`make effects-coverage` : **199 / 864 / 274** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 99, SFD 45 / 243 / 0, **UNL 34 / 176 / 78**, VEN 21 / 119 / 97. Les dix textes du
cadrage (12 impressions) portent exactement les refus du tableau du relevé de la 171 : aucune n'était entrée, aucune
n'avait changé de refus.

<a id="couverture-182"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`147e7973`) | 199 | 864 | 274 |
| après | **201** | **869** | **267** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 99 | 6 / 42 / 99 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 34 / 176 / 78 | **36 / 181 / 71** |
| VEN | 21 / 119 / 97 | 21 / 119 / 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **7 lignes changent**, les 7 impressions entrées
(`Repulse` et `Disposal Order` avec effet, les cinq autres sans effet) ; aucun autre refus ne change de nom. CardAst : 0
artefact réécrit.

<a id="cpu-182"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `147e7973` (`git checkout 147e7973 -- src` sur un arbre propre, `cache:clear`), « après »
sur `89898e5d`, base de mesure jetable de la stack du worktree (`var/measure-setup.sh`, `var/measure-run.sh`, non suivis).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — identique graine par graine |
| Voilbear Dragon Storm / Garen Proving Grounds | 21-9, 18 701, 1 111 | **24-6, 22 463, 1 240** | 11 (4, 5, 8, 12, 18, 21, 25, 26, 27, 28, 29) |
| Baron Do Mf Things / Garen Proving Grounds | 25-5, 23 205, 970 | **25-5, 23 205, 970** | aucune — identique graine par graine |
| Jayce Aurora Blue 1 / Garen Proving Grounds | 10-20, 21 887, 1 119 | **10-20, 21 887, 1 119** | aucune — identique graine par graine |
| Ambessa Fox And Wolf / Garen Proving Grounds | 14-16, 17 879, 824 | **14-16, 17 977, 836** | aucune — identique graine par graine |

**0 gel sur 300 parties** (30/30 terminées partout, avant comme après). Lux / Garen, Baron / Garen et Jayce / Garen sont
**identiques graine par graine** : `Repulse`, la seule carte de la task que ces deux listes jouent, **n'a été jouée dans
aucune partie** (sonde du journal `session_decisions`, gestes `play:` acceptés) — un contre qui exige un item ennemi visant
une seule unité amie à un Battlefield n'a pas trouvé sa fenêtre. **Chaque graine déplacée de Voilbear est une partie où
`Gentle Gemdragon` a été jouée** (jouée dans 29 parties sur 30) : la liste a sept Dragons, chacun relance deux runes, et
la paire passe de 21-9 à 24-6. **Ambessa / Garen garde la longueur de chaque graine mais pas son contenu** (17 879 → 17 977
pas, 824 → 836 cartes) : `Disposal Order` est jouée dans 12 parties — la graine compte les demi-tours, et une partie où la
carte entre sans changer de longueur n'est pas comptée parmi les « déplacées » (la stance de l'écart 13 de la 181).

**Les gardes** : `make test` **4 141** verts (3 notices PHPUnit, les mêmes qu'à la base ; 4 134 à la base, +7 dans
`UnleashedRanksEightyThreeToHundredEightTest`), `make test-suites-check` 4 141, `make stan`, `make cs-check`,
`make moteur-check`, `make docs-check`, `make adr-index`, `make js-check`, `make js-test` (287), `make db-e2e` et
`make js-e2e-full` : **99 passés** (23,4 min), aucun rouge.

<a id="unl-restant-182"></a>
### Le relevé d'UNL restant, par rang — pour la 183 (après `89898e5d`, 71 impressions refusées)

| Rang | Carte | Refus | Détail |
|---|---|---|---|
| 13 | Lotus Trap | `unsupported_effect` | `double:attribute:none` |
| 17 | Square Up | `unsupported_ability` | `additional_cost:repeat:discard` |
| 20 | Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` |
| 45 | Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` |
| 50 | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` |
| 51 (×2) | Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` |
| 83 | Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` |
| 86 | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` |
| 89 (×2) | Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` |
| 101 | Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` |
| 118 (×2) | Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` |
| 122 | Crescent Guardian | `unsupported_ability` | `static:additional_cost` |
| 124 | Isolate | `unsupported_effect` | `move:from:battlefield:chosen` |
| 134 | Existential Dread | `unsupported_node` | `conditional:replaces_previous:then:differs` |
| 135 | Insightful Investigator | `targeting_effect` | `choose:zone:owner:target_binding` |
| 138 | The List | `unsupported_node` | `name_tag` |
| 139 | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| 140 | Conscription | `targeting_effect` | `conditional:then:choose` |
| 141 | Evelynn, Entrancing | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` |
| 142 | Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost` |
| 144 | Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` |
| 145 (×2) | Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` |
| 146 | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| 147 (×2), 238 | Baron Nashor | `unsupported_node` | `create_token:battlefield` |
| 148 | Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` |
| 150 (×2) | Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` |
| 151 | Bandle Soldier | `unsupported_ability` | `static:level:replacement` |
| 154 | Crimson Pigeons | `unsupported_ability` | `static:target:self` |
| 156 | Loyal Poro | `unsupported_node` | `conditional:look_back` |
| 163 | Mageseeker Investigator | `unsupported_ability` | `static:applied_cost` |
| 164 | Safety Inspector | `unsupported_node` | `for_each:reference:each_player` |
| 165 | Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` |
| 166 | Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` |
| 167 | Starhound | `targeting_effect` | `return:filter:tags` |
| 168 | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| 169 | Ashe, Focused | `targeting_effect` | `choose:filter:no_type` |
| 170 | Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` |
| 173 | Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` |
| 174 | Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` |
| 177 (×2) | Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` |
| 181, 226 (×2) | Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` |
| 182 | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| 186 | Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` |
| 191, 231 (×2) | Wuju Master | `unsupported_ability` | `static:level:target:each` |
| 192 | Alpha Strike | `unsupported_field` | `deal_damage.distribution` |
| 196 | Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` |
| 198 | Moonfall | `targeting_effect` | `choose:unrecorded_restriction` |
| 199, 235 (×2) | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| 200 | Mirror Image | `unsupported_node` | `become_copy_of:source` |
| 205 | Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` |
| 206 | Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` |
| 208 | Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` |
| 210 | Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` |
| 211 | Forgotten Library | `unsupported_node` | `conditional:then:predict` |
| 213 | Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` |
| 214 | Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` |
| 215 | Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` |

Les rangs 13 à 51 sont les refus nommés des tasks précédentes du plan, 83 à 101 ceux de cette task (écart 1) ; la 183
commence au rang 109.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — six ancres au présent : `10` `#lui-et-aucun-autre` et `#le-trash-den-face`,
  `11` `#lxp-gagnee-ce-tour` et `#a-tous-les-battlefields`, `16` `#un-declenchement-retire`, `17` `#un-tag-exige` ;
  `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.80** de la table des versions ;
- `src/Plugin/Riftbound/.agent/plateau.md` — **rien** : les cibles de `Repulse` (la Chain) et de `Disposal Order` (un
  Trash) passent par des écrans qui existent ; zéro ligne de JS ;
- [ADR 0115](../adr/0115-schema-1-80-l-xp-gagnee-ce-tour.md) — le schéma 1.80 ;
- `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
