# Task 186 — UNL, rangs 181 à 200 : de Virtuoso à Mirror Image

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 10 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-06 (plan 29, huitième task)**, part au merge de la 185. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS. `Green Father` (195 / 233), relevé ici par la 171, est entré par la 179.

Cette task est **celle des cartes Signature et des Legends** : six Signatures et trois Legends,
dont deux font d'une Reflection une copie (la 181 l'aura écrite — ⚖️ n°1 de la 181 en A — et elles
peuvent déjà être entrées : le relevé d'entrée le dira).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Virtuoso (×3, dont 226 et 226★) | 181 | Legend | `unsupported_node` | `conditional:existence:zone:banishment` | — |
| Curtain Call | 182 | sort Signature | `unsupported_ability` | `additional_cost:repeat:instances` | — |
| Death from Below | 186 | sort Signature | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | — |
| Wuju Master (×3, dont 231 et 231★) | 191 | Legend | `unsupported_ability` | `static:level:target:each` | — |
| Alpha Strike | 192 | sort Signature | `unsupported_field` | `deal_damage.distribution` | — |
| Daisy! | 196 | unité Signature | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` | Best Of Ivern Rqutrecht |
| Moonfall | 198 | sort Signature | `targeting_effect` | `choose:unrecorded_restriction` | — |
| Deceiver (×3, dont 235 et 235★) | 199 | Legend | `unsupported_node` | `optional:discard:suspends` | Leblanc Tempo Primer |
| Mirror Image | 200 | sort Signature | `unsupported_node` | `create_token:undescribed_might:Reflection` | Leblanc Tempo Primer |

Neuf textes, quinze impressions.

## 1. Virtuoso — « *When you play a spell, if you spent [4] or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and draw 1.* » (174.7, 419.4.a, 427, 412)

Un déclencheur de Legend sur le jeu d'un sort avec condition sur l'Energy dépensée **pour ce sort**
(Jhin, 182), un Banish optionnel du sort **en résolution** (419.4.a : la déclenchée part quand le jeu
est accompli par la résolution — le sort est encore sur la Chain ou déjà au Trash ? à relire contre
la 390.3.a « then banish it »), et une condition sur **le compte des cartes bannies par cette
source** (`banishedBy`, 170 : le compte existe dans l'état). Le retour « each in its trash » : un
`PlaceInZone` (129) sur une population du Bannissement. Jamais joué par une liste.

## 2. Curtain Call — « *[Repeat] — [1] / [A] / [1][A]. Choose one you haven't already chosen — Draw 1. / Deal 2 to a unit at a battlefield. / Deal 3 to a unit at a base. / Give a unit at a battlefield -4 [M] this turn.* » (820.1.c.2, 820.3, 820.2.a, 355.3)

**Trois instances de `[Repeat]`** à coûts distincts, chacune payable séparément (820.1.c.2, 820.3 :
une exécution de plus par instance payée), et des modes dont le choix est **contraint par les choix
précédents** du même sort (« you haven't already chosen » — l'aveu `modeRestriction: unrecorded`,
355.3, l'idiom « par répétition » que `docs/CARDAST.md` nomme). Le `[Repeat]` existe pour une
instance (42) ; les modes existent (148). Écrire N instances et la restriction par exécution.

## 3. Death from Below — « *Kill a unit at a battlefield. Then, if it had 3 [M] or less, you may play this from your trash for [A].* » (355.9.b, 359.3.f.4, 366.1, 349)

Un Kill, puis une condition sur la **Might que la cible avait** (relue avant le Kill — le modèle du
`mightBound` relu à la résolution, 101, mais sur une unité désormais au Trash : la Might se note
avant), et un **jeu depuis le Trash pour un coût alternatif** (`AlternatePlayCost`, 179) **offert en
résolution** du sort lui-même — la frame parquée (ADR 0070, 161) joue une carte depuis le Trash, la
carte étant ce sort même, déjà au Trash au moment où l'offre se fait (390.3.a). Jamais joué par une
liste.

## 4. Wuju Master — « *[Level 6][>] Your units have +1 [M]. [Level 11][>] Your units enter ready.* » (174.6, 824, 369.3)

Deux Dependent Abilities de Level sur une Legend : une passive de Might **collective**
(`FriendlyGrant` sous prédicat d'XP — la 180 l'écrit pour « I have » ; « your units have » est la
population amie) et un Replacement d'entrée **collectif** (369.3, sur toute unité amie qui entre,
sous Level — la 179 l'écrit pour la source seule). Jamais joué par une liste ; le relevé d'entrée
dira ce que la 180 a fait entrer.

## 5. Alpha Strike — « *Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields. Then for each unit this kills, do this: Gain 1 XP.* » (355.14, 355.14.a-h, 417, 387.1.a, 715.3)

**Le Split** (355.14) : chaque unité choisie est une cible (a), choisies à la finalisation (b), au
plus autant que de dégâts (c), la répartition décidée **à la résolution** (e), au moins 1 par cible
(f, g), et si la Might a baissé entre-temps le contrôleur retire des cibles (h, h.1 — la règle cite
cette carte). Puis un Reflexive Trigger **N fois** (387.1.a : « do this » par unité tuée). La
`DamageSource` d'une unité existe (121) ; le Split est neuf : une question de répartition à la
résolution (un arrêt), et une question de cibles à la finalisation. Jamais joué par une liste.

**⚖️ n°1 — la répartition.** A : une question en résolution (« combien à chacune ») avec une
politique CPU qui tue le plus d'unités possible dans l'ordre des cibles (ADR 0065 : le mécanisme ici,
la politique nommée), schéma pour l'arrêt ; B : refus nommé `deal_damage.distribution`, le Split
confié à une task à part avec les autres Splits du corpus (relever lesquels — VEN en a). **A — tranché par
Raulnet le 2026-10-07.** Le relevé compte trois autres Splits : `Volibear, Furious` ×2 (OGN, **déjà
exécutable** — relever d'abord comment le moteur le fait aujourd'hui, et le faire passer par le même
code) et `Scorched Earth` (RAD, partiel, à ne pas toucher).

## 6. Daisy! — « *I enter ready. Reduce my cost by [1] for each of the following tags among your units — Bird, Cat, Dog, and Poro. When I attack while your units have all 4 tags, [Stun] an enemy unit here.* » (369.3, 356.4.b, 383.4.b)

Une remise **dérivée de la couverture de tags** (le compte de Friendship, 180, comme montant de
`CostModifier`) et un déclencheur d'attaque conditionné par la couverture complète (Ivern, 185). Une
liste.

## 7. Moonfall — « *Choose a battlefield where you have units. You may move up to one enemy unit to that battlefield. Then give enemy units there -2 [M] this turn.* » (355.5, 355.13, 420.2.a)

Une cible de lieu **restreinte** (« where you have units », l'aveu 355.5 — la contrainte de lieu de
Smoke and Mirrors, 182), un Move optionnel d'au plus une unité vers ce lieu (355.13 : zéro possible),
puis un modificateur collectif sur le lieu. Jamais joué par une liste.

## 8. Deceiver — « *When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary].* » (174.7, 383.4.c, 383.4.d, 187.6, 477.1.b, 184.1)

Un coût optionnel composite en résolution (**discard + exhaust** de la Legend — `ResolutionCost`,
117, sait le oui / non ; la défausse en coût de résolution, qui **suspend** pour choisir la carte,
manque : `optional:discard:suspends`), puis une Reflection copie **d'une autre unité du lieu**
(choisie — une cible en résolution) avec `[Temporary]` accordé. La copie : 181. Une liste.

## 9. Mirror Image — « *Choose a unit. Play a ready Reflection unit token to your base. It becomes a copy of that unit. Give it [Temporary].* » (187.6, 477.1.b, 184.1, 816)

La copie de la 181, sur une cible quelconque (amie ou ennemie), en base. Une liste. Si la 181 l'a
fait entrer, le constater.

## Ce qui existe (fichiers)

- la copie (`copyOf`, 181), `CreateToken`, `[Temporary]` ;
- `[Repeat]` (42, 171), les modes (148), `modeRestriction` (CardAst 2.153) ;
- `AlternatePlayCost` (179), la frame parquée (ADR 0070), `banishedBy` (170), `PlaceInZone` (129) ;
- le Level générique (180), `FriendlyGrant`, le Replacement d'entrée (179) ;
- `DamageSource` (121), `ResolutionCost` (117), la couverture de tags (180) ;
- `energy_spent` au registre (131), la contrainte de lieu d'une cible (182).

## Tranches

- **T1 — les Legends** : Wuju Master (n°4), Virtuoso (n°1), Deceiver (n°8).
- **T2 — les Signatures** : Mirror Image (n°9), Daisy! (n°6), Moonfall (n°7), Death from Below
  (n°3), Curtain Call (n°2).
- **T3 — le Split** : Alpha Strike (n°5, ⚖️ n°1).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Leblanc Tempo Primer` / Garen
  (Deceiver, Mirror Image), `Best Of Ivern Rqutrecht` / Garen (Daisy!) ; les sept autres textes ne
  sont dans aucune liste : une partie scénarisée par carte ; 0 gel ; chaque déplacement **expliqué
  par la carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 187 — il doit ne plus contenir que des battlefields et le reliquat.

## Sortie attendue

−9 textes UNL (15 impressions). Schéma possible (l'arrêt du Split) — un numéro, un ADR.

## Livrée

Worktree `agent-a91518469e7129204` (branche `worktree-agent-a91518469e7129204`), **opus-moteur**, 2026-10-07, sur
`main` `0da33317` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `0da33317` avant toute chose).
**Cinq textes entrent sur neuf, neuf impressions : UNL refusées 44 → 35** ; couverture 206 / 891 / 240 → **208 / 898 /
231** ([`#couverture-186`](#couverture-186)). **Aucun schéma d'état ne monte** (1.82) ; CardAst inchangé (2.168), cinq
artefacts réécrits par la grammaire (écart 7). Le ⚖️ n°1 tranché en A est écrit en
[ADR 0118](../adr/0118-le-split-se-repartit-en-resolution-et-tue-dans-l-ordre.md). Commits `45869273` (T1), `8ba46d14`
(T2), `1c24bcd6` (T3), puis T4-T5. **Quatre textes gardent leur refus nommé** — `Deceiver` ×3, `Moonfall`, `Death from
Below`, `Curtain Call` (écarts 1 à 4).

- **T1 — les Legends.** `Wuju Master` ×3 : « *[Level 6][>] Your units have +1 [M]* » est une passive AMIE lue par
  `PassiveAbility`, la condition d'XP remise sur chaque accord (`LevelAbility` `#une-population-sous-un-niveau`,
  `FriendlyGrant` `#sous-un-niveau`) ; « *[Level 11][>] Your units enter ready* » est une passive d'entrée amie sous le
  même seuil (`FriendlyEntryState` `#sous-un-niveau`, relue à chaque entrée). `Virtuoso` ×3 : le déclencheur part quand le
  sort a RÉSOLU (419.4.a), donc « *you may banish it* » bannit depuis le Trash ; « *four spells banished with me* » compte
  au Bannissement ce que la source a banni (`BanishedWithTheSource`, 427.3) et « *put each in its trash* » les range
  (`CardPlacement` `#bannies-avec-moi`). L'identité du fait ne suivait pas un `conditional` (`EffectExecutor::branch()`
  ne la transmettait pas — zéro occupant jusqu'ici) : corrigé. `Mirror Image` entre en avance (« *It becomes a copy of
  THAT unit* » : la grammaire pose la copie et le `[Temporary]` sur le TOKEN, `CopyInstruction` `#une-autre-source` lit
  le rang désigné).
- **T2 — les Signatures.** `Daisy!` : la remise « *for each of the following tags among your units* » compte la
  couverture (`CostModifier` `#la-couverture-des-tags`, relue par `CostResolver`), et « *When I attack while your units
  have all 4 tags* » est un `and` de quatre existences lu par `TriggerConditionShape` (`#un-et`).
- **T3 — le Split (⚖️ n°1 en A).** `Alpha Strike` passe par le code de `Volibear, Furious` : la clause est « *any number*
  » et son maximum se chiffre à la question sur la Might courante de celui qui frappe (`TargetRequirement`
  `#au-plus-sa-might`, 355.14.c) ; le montant se relit en résolution (`EffectExecutor::splitTotal()`) ; plus de cibles
  que de dégâts fait offrir des parts de 1, et les cibles restées sans part cessent d'être des cibles (`PlayCard`
  `#moins-de-degats-que-de-cibles`, 355.14.h / h.1) ; « *for each unit this kills* » compte les désignées létales du rang
  (`DerivedAmount` `#les-tues-dun-rang`). La politique CPU par défaut est `lethal_in_order` (ADR 0065, ADR 0118).
- **T4 — la mesure** ([`#cpu-186`](#cpu-186)).
- **T5 — la documentation** ci-dessous et le [relevé d'UNL restant](#unl-restant-186) pour la 187.

### Écarts au cadrage, nommés

1. **`Deceiver` ×3 n'entre pas** (`optional:discard:suspends`, inchangé). « *you may discard 1 and exhaust me to play
   …* » est UN coût optionnel composé en résolution (383.3.a.3), que la grammaire écrit en deux pas (un `optional` de
   défausse, puis une porte d'épuisement OBLIGATOIRE) ; la défausse en coût de résolution demande une désignation en main
   que `ResolutionCost` ne sait pas poser (`mergeOptionalCosts()` ne somme que les ressources, l'XP et le non standard) ;
   « *there* » est écrit `self` au lieu de la Location du fait ; et « *a copy of another unit there* » demande une
   désignation de plus (`become_copy_of:source`). Trois chantiers : la grammaire du coût composé, une défausse dans un
   coût de résolution (un arrêt), la désignation de la source de copie. Sa grammaire gagne la liaison du token et le
   `[Temporary]` posé sur lui (écart 7).
2. **`Moonfall` n'entre pas** (`choose:unrecorded_restriction`, inchangé) : « *a battlefield where you have units* »
   n'a aucun `namedCondition` au vocabulaire (un ajout CardAst), et « *move up to one enemy unit to that battlefield* »
   bute ensuite sur `move:to:battlefield:chosen`, le refus de `Call to Battle` (101). Deux chantiers, le second partagé.
3. **`Death from Below` n'entre pas** (`conditional:comparison:stat:might:target_binding`, inchangé) : la Might de la
   cible TUÉE (une information de dernière connaissance, à noter avant le Kill), puis « *you may play this from your
   trash for [A]* » — le sort est encore sur la Chain quand sa résolution l'offrirait. Deux chantiers.
4. **`Curtain Call` n'entre pas** (`additional_cost:repeat:instances`, inchangé) : trois instances de `[Repeat]` à coûts
   distincts demandent une offre en combinaisons (820.1.c.2, 820.3) et un mode par exécution que la restriction « *you
   haven't already chosen* » contraint (`modeRestriction: unrecorded`).
5. **Le Split n'a pas monté de schéma**, contrairement à ce que le ⚖️ prévoyait (« *schéma pour l'arrêt* ») : l'arrêt
   `SuspensionStage::Split` existe depuis la 1.55, le maximum se dérive à la question, et la 355.14.h est la même
   question avec des parts de 1. L'ADR 0118 porte la décision, aucun numéro de schéma.
6. **`Volibear` corrigé** : la 355.14.h y était tranchée sans question (les premières cibles désignées gardées) ; c'est
   désormais la question de répartition, et sa politique CPU devient `lethal_in_order`. Aucune paire de référence ne le
   joue (seule `voilbear_dragon_storm` le porte).
7. **Artefacts réécrits par la grammaire (5)** : `Mirror Image` et `Deceiver` ×3 (le token créé porte une liaison fixe,
   `created_token_1`, et « *It becomes a copy …* » / « *Give it [Temporary]* » le visent), `Alpha Strike` (« *for each
   unit this kills* » vise la liaison du Deal, `killing_deal_1`, et son corps est « *If this kills it* »). Aucun autre ;
   aucune liaison du compteur partagé consommée.
8. **« *For each unit this kills, do this* » n'est pas posé en Reflexive Triggers** (387.1) : le gain s'exécute au rang,
   N fois en un pas. Une réponse entre deux gains d'XP n'a pas de fenêtre — moins que la règle, zéro occupant ailleurs.
9. **Les numéros relus** : la **133.8.a** (les tags) et non la 150.2 (« *Equipment* ») ; la **430** (Channel) et la
   **413** (Draw) et non la 412 (« *Types of Actions* ») pour `Virtuoso` ; la **419.4.a** dit que le déclencheur de
   `Virtuoso` part à la RÉSOLUTION du sort, donc la 390.3.a (« *then banish it* ») n'est pas la règle qui décide ; la
   **387.1 / 387.1.a** pour « *do this* ». 182, 42, 171, 148, 101, 179, 161, 170, 129, 180, 121, 117, 131, 183, 185, 181
   et 190 sont des numéros de TASK.
10. **Le relevé d'entrée** était celui du cadrage, à un détail près : `Mirror Image` était refusée sous
    `become_copy_of:source` (la 181 avait changé le motif) et non `create_token:undescribed_might:Reflection`.

<a id="mesures"></a>
## Mesures

<a id="releve-186"></a>
### Le relevé d'entrée — `main` `0da33317`, avant toute ligne de code

`make effects-coverage` : **206 / 891 / 240** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 6 / 42 / 99, SFD 45 / 243 / 0, **UNL 41 / 203 / 44**, VEN 21 / 119 / 97. Les quinze
impressions du cadrage portent les refus du tableau du relevé, `Mirror Image` excepté (écart 10).

<a id="couverture-186"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`0da33317`) | 206 | 891 | 240 |
| après | **208** | **898** | **231** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 6 / 42 / 99 | 6 / 42 / 99 |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 41 / 203 / 44 | **43 / 210 / 35** |
| VEN | 21 / 119 / 97 | 21 / 119 / 97 |

Comparaison carte à carte des deux `var/set-coverage.json` : **9 lignes changent**, les neuf impressions entrées
(`Mirror Image` et `Alpha Strike` avec effet de sort, les sept autres sans). Aucune autre.

<a id="cpu-186"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur `1c24bcd6`, « avant » REJOUÉ dans le worktree sur le code de `0da33317` (`git checkout 0da33317 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast`, `cache:clear`, artefacts et index
régénérés — 0 artefact différent de la base —, puis `git checkout HEAD -- …` et régénération, 0 artefact différent de
l'« après »), base de la stack du worktree. Les graines déplacées sont lues dans `game_sessions` (vainqueur, nombre de
snapshots) et les cartes jouées au journal `session_decisions` (gestes `play:` acceptés).

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune (tours par graine identiques à la référence) | aucune carte de la task |
| Leblanc Tempo Primer / Garen Proving Grounds | 6-24, 18 701, 1 192 | **5-25, 18 878, 1 199** | 25 (longueurs), dont la 28 (victoire → défaite) | `Mirror Image` jouée dans 26 parties — les 25 déplacées et la 13, de même longueur ; `Deceiver` reste refusée |
| Best Of Ivern Rqutrecht / Garen Proving Grounds | 5-25, 15 822, 943 | **7-23, 16 487, 973** | 1, 4, 17, 27, 30 — dont la 4 et la 27 (défaite → victoire) | `Daisy!` jouée exactement dans ces cinq parties |

**0 gel sur 90 parties** (30/30 terminées partout). `Wuju Master`, `Virtuoso` et `Alpha Strike` ne sont dans aucune liste
de référence : chacune a sa partie scénarisée dans `UnleashedRanksHundredEightyOneToTwoHundredTest` (Wuju sous ses deux
seuils, Virtuoso de la première bannie à la quatrième et au retour, Alpha Strike de la question bornée à la Might au gain
d'XP, et la 355.14.h). `Volibear, Furious`, dont la politique de répartition change, n'est porté que par
`voilbear_dragon_storm`, qu'aucune paire ne mesure.

**Les gardes** : `make test` **4 178** verts (3 notices PHPUnit, les mêmes qu'à la base ; +6 : six dans
`UnleashedRanksHundredEightyOneToTwoHundredTest`), `make test-suites-check`, `make stan`, `make cs-check`,
`make moteur-check`, `make docs-check`, `make adr-index`, `make js-check`, `make js-test` (287), `make db-e2e` et
`make js-e2e-full` : **99 passés** (24,2 min), aucun rouge.

<a id="unl-restant-186"></a>
### Le relevé d'UNL restant, par rang — pour la 187 (après la T3, 35 impressions refusées)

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
| 138 | The List | `unsupported_node` | `name_tag` |
| 139 | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` |
| 142 | Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost:than_the_designated` |
| 144 | Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` |
| 146 | Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` |
| 148 | Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` |
| 168 | Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` |
| 182 | Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` |
| 186 | Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` |
| 198 | Moonfall | `targeting_effect` | `choose:unrecorded_restriction` |
| 199, 235 (×3) | Deceiver | `unsupported_node` | `optional:discard:suspends` |
| 205 | Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` |
| 206 | Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` |
| 208 | Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` |
| 210 | Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` |
| 211 | Forgotten Library | `unsupported_node` | `conditional:then:predict` |
| 213 | Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` |
| 214 | Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` |
| 215 | Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` |

Les rangs 13 à 168 sont les refus nommés des tasks précédentes du plan, 182 à 199 / 235 ceux de cette task (écarts 1 à 4) ;
la 187 commence aux huit battlefields (205-215). **Le relevé n'est pas encore réduit aux battlefields** comme le cadrage
le voulait : quatre textes de cette task y restent, chacun avec son refus nommé.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/` — sept ancres au présent : `10` `#au-plus-sa-might` et
  `#moins-de-degats-que-de-cibles` (et la politique `lethal_in_order` dans `#le-split`), `12` la couverture sur un coût
  (`#la-couverture-des-tags`), `09` `#bannies-avec-moi`, `07` `#sous-un-niveau`, `16` la copie d'un rang désigné
  (`#une-copie`) ; `MOTEUR_INDEX.md` régénéré ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#les-cibles-qui-cessent` (une cible d'un Split qui cesse d'en être une n'a
  pas de marque) ; zéro ligne de JS ;
- `src/Plugin/Riftbound/.agent/database.md` — **rien** : aucun schéma ne monte ;
- ADR 0118 ; `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés ; `.agent/*.md` racine
  (`@`-importés) : **rien**.
