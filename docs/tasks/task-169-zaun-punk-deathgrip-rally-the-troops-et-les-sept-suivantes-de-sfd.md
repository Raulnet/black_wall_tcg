# Task 169 — SFD, rangs 160 à 190 : de Zaun Punk à Forgefire Cape

**Cadrée le 2026-09-29 (plan 27, sixième task)**, part au merge de la 168. Règles du plan 27
inchangées (ordre de collection, code générique, numéros relus dans le texte, relevé d'entrée à
refaire au lancement). Attendus **déjà écrits** : la condition « if you paid the additional cost »
(164), la note prise à la mort (165, Lonely Poro), la sélection « any number » (165), le filtre par
tag sans type (166), le handler `attach` (164), le remplacement optionnel de la mort (160).

## Le fait — RELEVÉ (main `b7257b75`, SFD 98 impressions / 77 textes)

| Carte | Rang | Refus | Détail | Listes |
|---|---|---|---|---|
| Zaun Punk | 160 | `targeting_effect` | `conditional:then:kill` | — |
| Deathgrip | 163 | `unsupported_node` | `modifier:amount:stat_ref` | Azir Emperor, Leblanc Tempo Primer |
| Rally the Troops | 166 | `targeting_effect` | `delayed:applied:buff:determiner:self` | Lux Infinite 1, Lux Infinite Combo |
| Unsung Hero | 167 | `unsupported_node` | `conditional:look_back` | Fiora Champion |
| Soraka, Wanderer (×3) | 173 | `unsupported_ability` | `would_instead:die:condition` | — |
| Xin Zhao, Vigilant | 176 | `unsupported_ability` | `replacement:entered_board:condition:zone:base` | — |
| Azir, Sovereign (×2) | 177 | `targeting_effect` | `optional:move:determiner:any` | Azir Emperor, Best Of Ivern |
| Danger Zone | 182 | `targeting_effect` | `modifier:filter:no_type` | Rumble Champion, Rumble Mecha Zero |
| Relentless Pursuit | 184 | `unsupported_field` | `optional:attach` | — |
| Forgefire Cape | 190 | `unsupported_keyword` | `unique` | Ornn Poro Attack Force |

Dix textes, treize impressions.

## 1. Zaun Punk — « *You may kill a friendly gear as an additional cost to play me. When you play me, if you paid the additional cost, kill a gear* » (356.2.b.1, 356.7, 357.2.a, 383.2.a.1, 428)

La forme de la 164 avec un coût additionnel **non standard** (tuer un gear ami, 356.7) et un
`kill` ciblé. 357.2.a : le coût est payé même si la mort est remplacée. Attendue entrée par la 164
ou la 166 : **constater d'abord**.

## 2. Deathgrip — « *Kill a friendly unit to give +[M] equal to its Might to another friendly unit this turn. Draw 1* » (204.3.b, 740.4.a.1, 355.10.c.1, 355.16, 808.1.d.3, 477.3.b)

Un coût **dans l'instruction** d'un sort (740.4.a.1 : payé à la résolution). L'unité tuée n'est
**pas une cible** (355.10.c.1) ; l'autre l'est, et elle ne peut pas être celle qu'on tuera (355.16).
Le montant est la Might de l'unité tuée, **notée avant** sa mort (`stat_ref`, le refus — la note de
la 165). Si le kill est impossible, pas d'effet (203.3) — mais « Draw 1 » est une instruction à
part, qui s'exécute. `[Reaction]` écrit.

## 3. Rally the Troops — « *When a friendly unit is played this turn, buff it. Draw 1* » (390.2, 391, 392, 419.4.a, 426.1.b)

Un **Delayed Trigger** (390.2) créé par le sort, actif jusqu'à la fin du tour, indépendant de toute
source sur le Board (392). « it » est l'unité dont le jeu a déclenché — la liaison de l'événement,
pas la source (`determiner:self`, mauvaise lecture). 419.4.a : déclenché quand le jeu est
**complété**. `[Action]` écrit. La carte est dans les deux listes Lux Infinite.

## 4. Unsung Hero — « *[Deathknell] — If I was [Mighty], draw 2* » (808.1.d.3, 708, 710)

La note de mort de Lonely Poro (165), lue sur la **Might courante** au moment de la mort (710, pas
711 : la carte était sur le Board). Attendue entrée par la 165 : constater.

## 5. Soraka, Wanderer — « *I must be assigned combat damage last. — If another unit you control here would die, if it has less Might than me, instead heal it, exhaust it, and recall it* » (465.2.c.6, 465.2.c.7, 826, 370.4, 373.2, 374, 455)

Deux capacités. La première est une contrainte d'assignation (465.2.c.6) : c'est le texte de
`[Backline]` (826) écrit en toutes lettres — `AssignmentKeyword` existe, vérifier que la grammaire
les fait converger. La seconde est un remplacement de mort **obligatoire** et **conditionnel** :
même lieu, autre unité du contrôleur, Might strictement inférieure. **370.4 cite cette carte** :
elle s'applique aux morts simultanées à la sienne. **373.2 aussi** : un remplacement ne s'applique
qu'en **une séquence** sur un ensemble d'événements simultanés. `DeathReplacementShape` lit les
remplacements sans condition ; la condition est le refus. La comparaison de Might se fait au moment
de l'événement.

## 6. Xin Zhao, Vigilant — « *I enter ready if you have two or more other units in your base* » (369.3, 364.3.a, 805.6)

Un remplacement d'entrée conditionnel (369.3, l'exemple de Master Yi) : la condition compte les
**autres** unités du contrôleur à sa **Base**, lue au moment où l'unité entre. `EntryStateShape`
existe ; la condition d'existence bornée à une zone est le refus. `[Tank]` écrit.

## 7. Azir, Sovereign — « *When I attack, you may move any number of your token units to this battlefield* » (383.4.e, 383.3.a, 355.13, 185.1, 449.1, 450)

La sélection « any number » de la 165, filtrée par la nature **jeton** (185.1) et le contrôle,
vers le battlefield de la source. Les unités qui arrivent pendant un Combat : relire 464 au
lancement pour savoir si elles reçoivent une désignation — ne pas le supposer. `[Accelerate]`
écrit. La carte est dans deux listes.

## 8. Danger Zone — « *Give your Mechs +1 [M] this turn* » (355.10.d, 477.3.b, 820.1.d)

Un `modifier` collectif filtré par tag seul (la 166, Bubble Bot) : aucun choix, aucune cible
(355.10.d). L'ensemble est matérialisé à l'application (`AffectedObjects`, la 56) : un Mech joué
après n'en profite pas. `[Reaction]`, `[Repeat] [1][A]` écrits.

## 9. Relentless Pursuit — « *Move a friendly unit. You may attach an Equipment with the same controller to it. This turn, that unit has "When I conquer, you may move me to my base"* » (420.1, 434, 383.3.a.3, 390.4, 477.2.a)

Trois instructions : un Move ciblé (destination au choix, 449.1), une attache **optionnelle**
décidée à la résolution (383.3.a.3 par analogie : un « may » en cours d'effet) avec la relation
« same controller » d'Angle Shot (164), et l'octroi d'une **capacité déclenchée** pour le tour
(477.2.a, couche 2). `BorrowedAbilitiesShape` / `ContinuousGrant` portent des mots-clefs ; une
capacité écrite entre guillemets est un texte à compiler à part et à attacher à l'unité pour la
durée. `[Action]` écrit.

## 10. Forgefire Cape — « *[Unique]. [Equip] [A]* » ; Effect Text « *When I attack or defend, deal 2 to all enemy units here* » (825.1, 825.3, 825.4, 818, 718.3)

Le refus est `unsupported_keyword:unique`. **825.4 : « Cards with Unique have no additional effects
during gameplay »** — c'est une contrainte de construction de deck (825.3.a). Le mot-clef entre donc
dans `PrintedOnlyKeyword` (ou l'équivalent : connu, sans effet de moteur) ; la contrainte de deck
est une affaire de validation de liste, hors de cette task et nommée. Cela ferme **trois** cartes
d'un coup — celle-ci, Rabadon's Deathcrown et Shurelya's Requiem (170) — à condition que leur
Effect Text compile : celui-ci est un déclencheur « attack or defend » à dégâts collectifs.

## Ce qui existe (fichiers)

- `AdditionalCostShape.php`, `CardAdditionalCost.php`, `ConditionalInstruction.php` (164) ;
- `CostGatedInstruction.php`, `RiftboundResolutionCost.php`, `DerivedStat.php`, la note de mort (165) ;
- `DelayedAbilityShape.php`, `RiftboundDelayedAbilityReader.php`, `Game/Delayed/*` ;
- `DeathReplacementShape.php`, `Game/Replacement/*`, `Game/Layers/AssignmentKeyword.php` ;
- `EntryStateShape.php`, `ExistenceConditionShape.php`, `EntryStateResolver.php` ;
- `MoveZoneShape.php`, `RiftboundTokenIdentity.php`, `Game/Combat/*` ;
- `AffectedObjects.php`, `TargetTag.php` ;
- `BorrowedAbilitiesShape.php`, `ContinuousGrantShape.php`, `ActiveEffect.php` ;
- `Game/Layers/PrintedOnlyKeyword.php`, `KeywordsResolver.php`.

## Tranches

- **T1** — les constats et les petites formes : Zaun Punk (n°1), Unsung Hero (n°4), Danger Zone
  (n°8), Forgefire Cape (n°10, `[Unique]`), Xin Zhao (n°6).
- **T2** — Deathgrip (n°2), Rally the Troops (n°3), Azir (n°7).
- **T3** — Soraka (n°5), Relentless Pursuit (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; `Azir Emperor Of The Sands` contre `Garen`
  (Deathgrip, Azir — première référence si elle n'en a pas), une paire `Lux Infinite` (Rally the
  Troops), `Rumble Champion Deck` / `Garen` (Danger Zone) ; Lux/Garen identique attendu ; 30
  parties, 0 gel ; `make db-e2e`, `make js-e2e`, indices.
- **T5 — la documentation**.

## Sortie attendue

−10 textes SFD (13 impressions), et deux de plus si `[Unique]` fait entrer les cartes de la 170 en
avance. Un schéma possible (la capacité accordée pour le tour de Relentless Pursuit, si
`ActiveEffect` ne sait porter qu'un mot-clef).
