# Task 180 — UNL, rangs 31 à 51 : de Combat Experience à Ivern, Nurturer

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 25 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-10-05 (plan 29, deuxième task)**, part au merge de la 179. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS. Les textes ci-dessous sont lus **en entier** dans `Resources/Cards/cards.normalized.json`.

Cette task est **celle du `[Level]`** : six des dix textes refusent sur une Dependent Ability de
Level que le moteur ne lit que comme une passive de Might. La 179 en a écrit un cas (`Scorchclaw`,
le Replacement d'entrée) ; le relevé d'entrée dira ce qu'elle a fait entrer en avance.

## Le fait — RELEVÉ (main `25974fae`, après la 179 : 187 / 800 / 193, UNL 98 impressions / 80 noms)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Combat Experience | 31 | sort | `unsupported_ability` | `static:level:duration:this_turn` | Vex Champion Deck |
| Shadow Watcher | 37 | unité | `unsupported_ability` | `replacement:entered_board:condition:event_occurred:phase` | — |
| Skyward Strike | 38 | sort | `unsupported_ability` | `static:level:action` | Vex Champion Deck |
| Wuju Apprentice | 40 | unité | `unsupported_ability` | `static:level:triggered` | Vex Champion Deck |
| Back Off | 42 | sort | `unsupported_node` | `conditional:named:was_played_from_hand` | Vex Champion Deck, Vex Spiderlings, Azir Emperor Of The Sands, Best Of Ivern |
| Forgotten Signpost | 45 | gear | `unsupported_ability` | `activated_cost:exhaust:not_self` | — |
| Friendship | 46 | sort | `unsupported_node` | `modifier:amount:binary:right:tag_coverage_count` | Best Of Ivern |
| Honeyfruit | 49 | gear | `unsupported_ability` | `static:level:activated` | Orn Power Nexus 9 Seals |
| Iascylla | 50 | unité | `unsupported_node` | `delayed:applied:suspends:move` | Vex Champion Deck |
| Ivern, Nurturer (×2) | 51 | unité | `unsupported_node` | `conditional:event_occurred:reveal` | Best Of Ivern |

Dix textes, onze impressions — le relevé rendu par la 179
([`#releve-unl-180`](task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md#releve-unl-180)) les confirme tous refusés ; seul le
refus de `Shadow Watcher` a changé de nom (la 179 a écrit la condition de fait du tour, il reste la
phase). Les trois refus que la 179 laisse nommés (`Lotus Trap`, `Square Up`, `Dancing Grenade`) ne
sont **pas** repris ici : ils vont au reliquat du Set, à la 187.

## La règle commune aux six — `[Level N][>] [Text]` (824.1.a, 824.1.b.1, 824.1.c, 824.1.c.1, 824.1.d, 729.2, 730)

« *While you have [N] or more XP, this card gains '[Text]'* » (824.1.b.1). Le [Text] est une
**capacité entière** de n'importe quelle nature — passive, déclenchée, activée, Replacement, ou une
instruction de sort —, Active tant que le contrôleur a N XP (824.1.c), Inactive dès qu'il en a moins
(824.1.d), relue au contrôleur courant (824.1.c.1). L'XP est une valeur du **joueur**, publique
(729.2), qui n'est pas un Game Object (731). Le chemin générique : la Dependent Ability se compile
comme la capacité qu'elle est, sous un prédicat `XP ≥ N` du contrôleur — la forme de `[Legion]`
(812, la 111), dont le prédicat seul diffère. Les refus `static:level:*` nomment la nature que le
compilateur ne sait pas encore envelopper.

**⚖️ n°1 — quand un SORT lit son Level.** Un sort n'est jamais « sur le Board » : son [Text] est une
instruction. **A** : le prédicat est lu **à la résolution**, au moment où l'instruction s'exécute
(824.1.c, « as long as ») ; quand le [Text] désigne une cible (`Skyward Strike`), elle est choisie à
l'étape des choix **si** le Level est actif à ce moment, et l'instruction ne s'exécute que s'il l'est
encore à la résolution — une cible choisie puis un Level perdu ne fait rien, un Level gagné après le
jeu n'ouvre pas de cible. B : lu une seule fois, au jeu. **A — tranché par Raulnet le 2026-10-05.**

## 1. Combat Experience — « *[Reaction]. Give a unit +1 [M] this turn. [Level 6][>] Give it +3 [M] this turn instead.* » (824.1.b.1, 369.1)

Le [Text] **remplace** l'instruction précédente (« instead ») : un seul modificateur, +1 ou +3, sur
la même cible. Le `replaces_previous` existe (`Monster Harpoon`, 179) ; la condition est le prédicat
de Level, lu selon le ⚖️ n°1.

## 2. Shadow Watcher — « *If a friendly unit died during your Beginning Phase this turn, I enter ready.* » (369.3, 370.3)

Le Replacement d'entrée de la 179 (`Towering Pairofant`), avec un fait du tour **borné** : une unité
**amie**, morte pendant la **Beginning Phase** du contrôleur. Le registre du tour doit dire dans
quelle phase un fait a été crié — relever s'il le porte déjà (`Shard of Undoing`, rang 174, lit la
même borne côté déclencheur). Sinon : schéma.

## 3. Skyward Strike — « *Move an enemy unit. [Level 6][>] [Stun] an enemy unit.* » (420.1, 420.2.a, 423.1, 423.1.a.1)

Deux instructions, deux cibles **indépendantes** (la carte ne dit pas « it ») : le Stun peut viser
une autre unité que celle déplacée. La seconde n'existe que sous Level (⚖️ n°1). Le Move d'une unité
ennemie demande sa destination — la question de case existante (449.1, la 125) ; relire la 445 pour
ce qu'un Move imposé à une unité ennemie autorise comme destination.

## 4. Wuju Apprentice — « *[Hunt]. [Level 6][>] When you play me, draw 1.* » (823.1.c.2, 824.1.c, 383.4.a)

Un Play Effect sous Level. Le prédicat est lu **quand le déclencheur est évalué** : la carte est sur
le Board et son Level est actif ou non à cet instant (383.2.c.1 pour l'entrée simultanée). `[Hunt]`
sans valeur vaut 1 (823.1.c.2).

## 5. Back Off — « *[Hidden]. [Action]. [Stun] a unit. If you played this from your hand, draw 1.* » (811.1.b, 811.1.c.3, 811.3, 423.1)

Une condition sur l'**origine du jeu** : la main, par opposition à la face cachée (811.3 : la carte
peut être jouée normalement pour son coût). L'origine d'un item de Chain est connue au jeu (135,
`ignoresCost`) — la condition la relit sur l'item, sans compteur. Quatre listes la jouent : c'est la
carte de la task qui déplacera le plus de graines.

## 6. Forgotten Signpost — « *[Action][>] Exhaust a unit you control, [E]: Move a different unit you control to the location of the unit you exhausted to pay for this ability.* » (377.1, 414, 355.10.c, 420.1)

Un coût d'activation à **deux** composantes : l'`exhaust` de la source (existant) et l'Exhaust d'une
**autre** unité du contrôleur, **désignée en payant** — pas une cible (355.10.c : un objet qui ne
figure que dans un coût n'est pas ciblé). L'effet déplace une unité **différente** (une cible,
exclue de l'unité payée — `TargetExclusion`, 132) vers le lieu de l'unité payée : une destination
**dérivée d'un objet du coût**, lue à la résolution. Le coût qui désigne existe pour `kill` (117) et
pour l'optionnel composite (126) ; l'écrire pour `exhaust`.

## 7. Friendship — « *[Reaction]. Choose a unit. Give it +1 [M] this turn for each of the following tags among your units — Bird, Cat, Dog, and Poro.* »

Un montant dérivé : le **nombre de tags distincts** de la liste que portent, à eux tous, les unités
du contrôleur (0 à 4) — pas le nombre d'unités. `TagVocabulary` (113) lit le tag d'une unité ; le
compte est une couverture d'ensemble. `Daisy!` (196) et `Ivern, Friend to All` (177) lisent la même
couverture (comme remise et comme condition « all of the following ») : écrire le compte une fois,
dans `DerivedAmount`, calculé à la résolution.

## 8. Honeyfruit — « *This enters exhausted. — [Reaction][>] [E]: [Add] [A]. — [Level 6][>] [>>][Reaction][>] [E]: [Add] [1][A].* » (369.3, 429.1, 429.2, 429.3, 377.2.b, 824.1.d)

Trois textes : un Replacement d'entrée (**exhausted**, l'inverse de « enter ready » — relever si le
gear entre déjà ainsi par défaut), une activée d'`[Add]` (429.2 : résout dès qu'elle est finalisée ;
429.3 : utilisable pendant un paiement) et une **seconde** activée d'`[Add]` qui n'existe que sous
Level 6 — le rappel dit « *Use this ability only while you have 6+ XP* », la restriction d'usage de
la 377.2.b. Les deux partagent l'`exhaust` de la source : une seule par tour tant que rien ne la
redresse. `[Add] [1][A]` : une Energy et un Power universel dans le même geste.

## 9. Iascylla — « *When I hold, at the start of your next Main Phase, you may move an enemy unit to this battlefield.* » (383.4.d, 390.1, 390.2, 420.2.a)

Un Hold Effect (383.4.d) qui pose un **Delayed Trigger** (390.2) : au début de la prochaine Main
Phase du contrôleur — la même, puisque le Hold a lieu en Beginning Phase. « This battlefield » est
celui où Iascylla a tenu, noté quand l'effet est posé ; relire 390.5.c pour ce qui arrive si elle
n'y est plus. Le refus `delayed:applied:suspends:move` dit ce qui manque : un Delayed dont l'effet
**s'arrête pour demander** (le oui / non, puis la cible). Le Move optionnel à deux questions existe
hors Delayed (125).

**⚖️ n°2** — **A** : l'effet retardé passe par la Chain comme un déclencheur ordinaire, avec ses
arrêts (la cible est choisie quand il est posé sur la Chain à la Main Phase, pas au Hold) ; B : refus
nommé, les Delayed qui suspendent confiés à une task à part. **A — tranché par Raulnet le 2026-10-05.**

## 10. Ivern, Nurturer — « *When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a Bird, Cat, Dog, or Poro, do this: [Buff] a friendly unit.* » (383.4.a, 383.4.d, 424.1, 416.5, 387.1, 388.1, 426.1.b, 426.1.c)

Le lot regardé avec un choix optionnel filtré existe (136, `PoolSelection`). Deux choses neuves : la
condition porte sur **ce que cette résolution a révélé** (les tags de la carte choisie — rien révélé,
rien de plus), et « *do this:* » est un **Reflexive Trigger** (387.1) : une capacité neuve posée sur
la Chain en Pending (388.1), dont la cible (l'unité à Buffer) est choisie à ce moment — la
`ReflexiveTriggerInstruction` de la 162. Une unité déjà Buffée peut être choisie et ne reçoit rien
(426.1.c). Le reste recyclé à plusieurs va sous le deck dans un ordre aléatoire (416.5).

## Ce qui existe (fichiers)

- `static:level` en passive de Might, `[Legion]` et son prédicat (111), `[Hunt]` ;
- le Replacement d'entrée conditionnel (179), `TurnLedger` ;
- `replaces_previous` (179), `TargetExclusion` (132), la question de case d'un Move (125) ;
- `Hide.php`, l'origine d'un item de Chain (135) ;
- le coût qui désigne (117, 126), `ActivationCosts` ;
- `TagVocabulary` (113), `DerivedAmount` ;
- `AddAbilities`, `add:amount` (171), `ActivationRestriction` (170) ;
- `DelayedInstruction` (160), `PoolSelection` / `PoolCandidates` (136), `ReflexiveTriggerInstruction` (162).

## Tranches

- **T1 — le Level générique** (⚖️ n°1) : Combat Experience (n°1), Skyward Strike (n°3), Wuju
  Apprentice (n°4), Honeyfruit (n°8) ; les autres `static:level:*` du Set qui entrent par le même
  code (`Bandle Soldier` 151, `Wuju Master` 191) sont constatés et nommés.
- **T2** — Shadow Watcher (n°2), Back Off (n°5), Friendship (n°7), Forgotten Signpost (n°6).
- **T3** — Iascylla (n°9, ⚖️ n°2), Ivern, Nurturer (n°10).
- **T4 — la mesure** : couverture globale ET par Set, carte à carte ; paires CPU 30 parties,
  « avant » rejoué sur la base : Lux Proving Grounds / Garen Proving Grounds (la référence que la
  179 aura laissée), `Vex Champion Deck` / Garen (cinq cartes de la task), `Best Of Ivern Rqutrecht`
  / Garen (Friendship, Ivern, Back Off), `Azir Emperor Of The Sands Germany Rocklho` / Garen et `Vex
  Spiderlings` / Garen (Back Off) ; relever combien de parties atteignent 6 XP — un Level jamais
  actif en trente parties est une mesure, à nommer ; 0 gel ; chaque déplacement **expliqué par la
  carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; `.agent` du
  plugin par ancre ; le relevé d'UNL restant, par rang, pour la 181.

## Sortie attendue

−10 textes UNL (11 impressions), plus ce que le Level générique fait entrer en avance. Un schéma
possible (la phase d'un fait au registre du tour, n°2) — un seul numéro, un seul ADR.

## Livrée

Worktree `agent-a5e1a7c3a189517e1` (branche `worktree-agent-a5e1a7c3a189517e1`), **opus-moteur**, 2026-10-05/06, sur
`main` `e8d8aa7d`. **Sept textes entrent sur dix (sept impressions)** ; trois gardent un refus nommé (quatre
impressions). Couverture 187 / 800 / 193 → **191 / 803 / 186**, UNL refusées 98 → **91**
([`#couverture-180`](#couverture-180)). Schéma d'état **1.77** et CardAst **2.168**
([ADR 0111](../adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md)). Commits `f94a94b0` (T1), `1189ea58` (T2), puis
T4-T5 ; T3 n'a écrit aucun code (écarts n°1 et n°2).

- **T1 — le Level générique (⚖️ n°1 en A).** Sur un SORT, le `[Text]` d'un `[Level N]` rejoint l'effet
  (`LevelAbility` `#un-sort-lit-son-niveau`). `Combat Experience` : la grammaire perdait le « *instead* » (le mot
  finissait en `ModifierGrantParser::trailingClause`) — il est écrit (`ModifierEffectNode.replacesPrevious`,
  CardAst 2.168, un seul artefact change) et fusionné avec le `+1` en UN pas dont le nombre est choisi à la
  résolution (158.2, `#fusionner`). `Skyward Strike` : le Stun est un pas GARDÉ par le seuil
  (`EffectStep::$activeWhile`, `#garde-par-un-seuil`) — sa cible n'est demandée que si le seuil tient au choix
  (`CompiledEffect` `#un-pas-garde`, lu par `RiftboundTargetChoice`), et le pas est ignoré s'il ne tient plus à la
  résolution (824.1.d, 359.3.e.6). `Wuju Apprentice` : la déclenchée nichée porte le seuil sur son oreille
  (383.2.c.1, `TriggerListener` `#le-seuil-dun-niveau`), le chemin de `[Legion]`. `Honeyfruit` : l'`[Add] [1][A]` du
  niveau est servi par le geste `add:` sous le seuil (`RiftboundActivatedAdds` `#un-add-de-niveau`), une Energy et
  un Power dans le même geste (429.5, `AddAbility` `#deux-ressources`) ; son « *This enters exhausted* » et son
  `[Add] [A]` de base compilaient déjà.
- **T2 — trois des quatre.** `Shadow Watcher` : la phase de chaque fait est notée au registre du tour (315, schéma
  1.77, `TurnLedger` `#la-phase-dun-fait`), lue avec « *your* » (304, `EventOccurredThisTurn`
  `#pendant-votre-phase`). `Back Off` : « *if you played this from your hand* » relit l'origine de l'item qui résout
  (419.1.a / 811.3, `SourceWasPlayedFromHand`). `Friendship` : le compte de tags distincts
  (`DerivedAmount` `#la-couverture-des-tags`, lu par `DerivedAmountShape` `#la-couverture-des-tags`).
- **T3** — aucun code : `Iascylla` et `Ivern, Nurturer` gardent leur refus (écarts n°1 et n°2).
- **T4 — la mesure** ([`#cpu-180`](#cpu-180)).
- **T5 — la documentation et le relevé d'UNL restant** ([`#releve-unl-181`](#releve-unl-181)).

### Écarts au cadrage, nommés

1. **⚖️ n°2 — la condition du A ne tient pas dans cette task : `Iascylla` garde son refus**
   (`unsupported_node: delayed:applied:suspends:move`). Le A demande qu'une capacité RETARDÉE s'arrête en résolution
   pour son « *you may* » (383.3.a.3) ; or un arrêt de résolution est clefé par l'instance de l'item suspendu
   (`SuspendedResolution`), et une retardée n'en a aucune (392) — l'arrêt de CIBLE seul admet `null`
   (`#sans-source`). Il faudrait en plus noter « *this battlefield* » à l'inscription (le lieu où elle a tenu, 390.5.c),
   la recette d'une retardée ne portant que l'instance de l'objet du fait. Coût : une task avec son schéma (une
   identité d'item retardé, le lieu noté). Le refus reste par son nom ; la carte n'est jouable nulle part.
2. **`Ivern, Nurturer` (×2) garde son refus** (`unsupported_node: conditional:event_occurred:reveal`), et l'artefact
   est en cause : la grammaire écrit la condition « *if you revealed a Bird, Cat, Dog, or Poro* » comme un fait du TOUR
   (`event_occurred`, `scope: this_turn`) et non comme la carte que CETTE résolution a révélée (la liaison
   `pool_selection_1`), et elle n'écrit pas le « *do this:* » (387.1) — le Buff est une instruction à cible neuve dans
   la branche, que `branchSteps()` refuse (la table des cibles est clefée par le rang). Lire `this_turn` donnerait
   PLUS que la carte (une révélation antérieure du tour suffirait). Il faut un nœud de grammaire (la condition liée à
   la carte choisie, le Reflexive Trigger 387.1 / 388.1) et une seconde forme de `ReflexiveTriggerInstruction` (une
   branche gardée par les tags de la carte choisie, et non par le domaine d'une rune). Coût : une tranche de grammaire
   et une de moteur.
3. **`Forgotten Signpost` garde son refus** (`unsupported_ability: activated_cost:exhaust:not_self`). Le coût qui
   désigne un objet ami prêt existe (`ActivationExhaust`, task-156, pour les coûts additionnels) ; ce qui manque est
   le LIEN entre le coût et l'effet : la grammaire écrit « *the unit you exhausted to pay for this ability* » en un
   `choose` neuf dont la référence pointe sur sa propre liaison (`location_owner_1`, `ActionEffectParser` le nomme), et
   « *you exhausted to pay for this ability* » ne laisse aucune trace. Brancher le coût sans ce lien rendrait la carte
   jouable FAUSSE (un choix de plus, et la destination lue sur une unité quelconque). Il faut : la liaison du coût
   dans l'artefact, un pas qui lit la désignation de l'étape 4 au lieu d'une cible, et l'exclusion de la cible du Move
   dans la population du coût (« *a different unit* » — la cible est choisie à l'étape 2, le coût payé à l'étape 4).
   Coût : une tranche de grammaire et une de moteur.
4. **Numéros du cadrage** — relus au `grep -nE` : la **445** est un TITRE (« *#### 445. Movement* »), la substance
   est 446-448 (une destination de Move imposé n'y est bornée que par la 447.2.a/b, sans occupant en Duel) ; la
   **414** est un titre nu (« *414. Exhaust* »), la substance est 414.1-414.5. La **429.5** (« *"Add [1][G]." means
   "Add 1 Energy and 1 Power"* ») est la règle exacte de l'`[Add] [1][A]` de `Honeyfruit`, que le cadrage ne citait pas.
5. **`Combat Experience` a demandé un schéma CardAst** que le cadrage ne prévoyait pas (2.168) : sans lui, le
   « *instead* » ne se lit nulle part dans l'artefact et le compilateur aurait dû le DEVINER d'une ressemblance.
   Il est sous le même ADR que le schéma d'état (« *un seul numéro, un seul ADR* »).
6. **Un écart nommé de `Honeyfruit`** : ce pipeline sert UN `[Add]` par carte (`RiftboundActivatedAdds` `#thesis`),
   donc à 6 XP seul l'`[Add] [1][A]` du niveau est offert — l'`[Add] [A]` de base, même coût, une ressource de moins,
   ne l'est plus à côté. Le moteur offre moins que la règle, jamais plus. L'écran n'affiche pas l'Energy ajoutée à
   côté (`plateau.md` `#deux-ressources-dun-add`, zéro ligne de JS).
7. **`Bandle Soldier`** (151, `static:level:replacement`) et **`Wuju Master`** (191, 231, `static:level:target:each`)
   n'entrent pas en avance : un Replacement d'entrée de niveau et une population `each` sont deux autres chantiers.
   Constaté sur le relevé, rien d'autre ne bouge au corpus que les sept textes.
8. **Le relevé d'entrée** est refait sur `e8d8aa7d` (le cadrage citait `25974fae`) : mêmes chiffres, mêmes refus,
   mot pour mot ([`#releve-dentree`](#releve-dentree)).

<a id="mesures"></a>
## Mesures

<a id="releve-dentree"></a>
### Le relevé d'entrée — `main` `e8d8aa7d`, avant toute ligne de code

`make effects-coverage` : **187 / 800 / 193** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, SFD 45 / 240 / 2, **UNL 28 / 162 / 98**, VEN 21 / 114 / 93. Les dix textes du dossier sont
refusés sous les motifs du tableau du cadrage, mot pour mot : **aucune carte n'était déjà entrée**.

<a id="couverture-180"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`e8d8aa7d`) | 187 | 800 | 193 |
| après | **191** | **803** | **186** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| SFD | 45 / 240 / 2 | 45 / 240 / 2 |
| UNL | 28 / 162 / 98 | **32 / 165 / 91** |
| VEN | 21 / 114 / 93 | 21 / 114 / 93 |

Comparaison carte à carte des deux `var/set-coverage.json` — **7 cartes entrent, toutes d'UNL** : `Combat Experience`,
`Skyward Strike`, `Back Off`, `Friendship` (avec effet) ; `Wuju Apprentice`, `Honeyfruit`, `Shadow Watcher` (sans effet
— une déclenchée, un `[Add]`, un état d'entrée). **Aucun autre refus ne change de nom.** CardAst : comparaison
canonique des 1 180 artefacts (liaisons renumérotées, version écartée) — **un seul diffère**, `unl-031-219`.

<a id="cpu-180"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » rejoué sur le code de `e8d8aa7d` (`git checkout e8d8aa7d -- src`, artefacts régénérés par la grammaire de la
base — CardAst 2.167 —, `riftbound:index:build`, `cache:clear --no-debug`), « après » sur `1189ea58`. Seat 1 :
`Garen Proving Grounds` partout.

| Paire (siège 0) | avant (V / D, pas, cartes jouées) | après | Graines déplacées (demi-tours) |
|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — identique graine par graine |
| Vex Champion Deck | 1-29, 13 215, 680 | **1-29, 14 166, 810** | 13 sur 30 (2, 3, 6, 8, 10, 12, 13, 14, 17, 18, 19, 26, 28) |
| Best Of Ivern Rqutrecht | 3-27, 15 308, 887 | **5-25, 15 822, 943** | 5 (18, 21, 22, 25, 27) |
| Azir Emperor Of The Sands Germany Rocklho | 0-30, 14 170, 851 | **0-30, 14 470, 885** | 2 (4, 28) |
| Vex Spiderlings | 0-30, 10 916, 527 | **0-30, 11 238, 570** | aucune en demi-tours ; +322 pas |

**0 gel sur 300 parties** (30/30 terminées partout, avant comme après).

**Chaque graine déplacée joue au moins une carte de la task**, lu au journal (`session_decisions`, `play:` accepté
du siège 0 sur `unl-031`, `-038`, `-040`, `-042`, `-046`) — les ensembles de graines qui en jouent une contiennent
tous les déplacements :

- **Vex Champion Deck** — les 30 graines jouent au moins une des quatre : `Wuju Apprentice` 38 fois (22 parties),
  `Back Off` 37 (22), `Skyward Strike` 24 (19), `Combat Experience` 22 (19). Cartes jouées 680 → 810.
- **Best Of Ivern Rqutrecht** — `Friendship` 33 (21 parties), `Back Off` 8 (8) ; deux victoires de plus (3 → 5).
- **Azir** — `Back Off` 20 (19 parties) ; **Vex Spiderlings** — `Back Off` 39 (20 parties), sans déplacer un
  demi-tour : les +43 cartes jouées et les +322 pas sont ses Stuns et ses pioches.
- **Lux / Garen** — aucune carte entrante dans ces listes : référence **12-18 / 21 614**, identique.

<a id="six-xp-180"></a>
**Combien de parties atteignent 6 XP** (le seuil des quatre `[Level 6]`), lu au maximum de `players[0].xp` sur les
snapshots de chaque partie « après » : **4 parties sur 30 pour `Vex Champion Deck`** (XP maximal 8), **0 sur 30**
pour les quatre autres paires. Le Level de `Combat Experience`, `Skyward Strike` et `Wuju Apprentice` n'est donc
ACTIF que dans ces quatre parties ; ailleurs, ces cartes jouent leur seul texte de base — c'est une mesure, pas un
défaut. `Honeyfruit` n'est dans aucune liste mesurée (`Orn Power Nexus 9 Seals` la porte) : son `[Add]` de niveau
n'a été exercé que par les tests.

### Les gardes d'avant de rendre

`make test` **4 056 tests verts** (4 049 → 4 056 : +8 du fichier de la task, −1 par le provider d'`EntryStateShapeTest`
dont `Shadow Watcher` est sorti ; 3 notices PHPUnit, celles de la base) ; `make stan` sans erreur ; `make cs-check` propre ;
`make test-suites-check` (4 056 = somme des suites) ; `make docs-check` (1 988 ancres, 0 cassée) ;
`make moteur-check GAME=riftbound` ; `make adr-index` (112 ADR) ; `make js-check`, `make js-test` (287) ; `make db-e2e`
puis `make js-e2e-full` **99 passés** ; `make rules-check` vert après le recensement régénéré.

<a id="releve-unl-181"></a>
## Le relevé d'UNL restant — ce sur quoi la 181 se cadre (`main` + task-180)

**91 impressions UNL refusées** (73 noms), par motif : `unsupported_node` 29, `unsupported_ability` 26, `targeting_effect` 14, `trigger_subject_unknown` 7, `unsupported_effect` 6, `unsupported_trigger` 5, `unsupported_field` 3, `unsupported_keyword` 1.

Par tranche de rang : 1–50 : 5, 51–100 : 22, 101–150 : 25, 151–200 : 24, 201–250 : 15 (rangs `t…` des jetons comptés à leur numéro).

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 13 | `unl-013-219` Lotus Trap | `unsupported_effect` | `double:attribute:none` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a unit. … |
| 17 | `unl-017-219` Square Up | `unsupported_ability` | `additional_cost:repeat:discard` | [Repeat] — Discard 1 (You may pay the additional cost to repeat this spell's effect.) / Give a unit [Assault 4] this turn. (+4 :rb_might: while it's an attacker.) |
| 20 | `unl-020-219` Dancing Grenade | `unsupported_effect` | `play:source:controller_of_binding` | Deal 2 to a unit. Its controller may play this spell again for :rb_rune_rainbow:. If they do, this deals 1 additional Bonus Damage for each time this spell has dealt dama… |
| 45 | `unl-045-219` Forgotten Signpost | `unsupported_ability` | `activated_cost:exhaust:not_self` | [Action][>] Exhaust a unit you control, :rb_exhaust:: Move a different unit you control to the location of the unit you exhausted to pay for this ability. |
| 50 | `unl-050-219` Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | When I hold, at the start of your next Main Phase, you may move an enemy unit to this battlefield. |
| 51 | `unl-051-219` Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` | When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a Bi… |
| 51 | `unl-051a-219` Ivern, Nurturer | `unsupported_node` | `conditional:event_occurred:reveal` | When you play me or when I hold, look at the top 3 cards of your Main Deck. You may reveal a unit from among them and draw it. Recycle the rest. Then if you revealed a Bi… |
| 53 | `unl-053-219` Scuttle Crab | `unsupported_node` | `modifier:operation:grant_permission` | (Units with 0 :rb_might: can conquer and hold.) / When you play me, draw 1. / [Deathknell][>] Choose an opponent. They reveal their hand. You can look at their facedown c… |
| 54 | `unl-054-219` Tricksy Tentacles | `targeting_effect` | `move:filter:namedConditions:is_same_controller` | Move any number of enemy units with the same controller and a total Might of 8 or less to a single location. |
| 55 | `unl-055-219` Vex, Mocking | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | [Shield] (+1 :rb_might: while I'm a defender.) / [Tank] (I must be assigned combat damage first.) / When you [Stun] an enemy unit at a battlefield, you may move me to tha… |
| 55 | `unl-055a-219` Vex, Mocking | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | [Shield] / [Tank] / When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield. |
| 64 | `unl-064-219` Fate Weaver | `targeting_effect` | `reveal:filter:statComparisons:energy_cost` | When you play me, look at the top 4 cards of your Main Deck. You may reveal a spell with Energy cost :rb_energy_4: or more from among them and draw it. Recycle the rest. |
| 72 | `unl-072-219` Crescent Strike | `targeting_effect` | `deal_damage:reference` | [Action] (Play on your turn or in showdowns.) / Choose a battlefield and an enemy unit there. Deal 4 to that unit and 1 to each other enemy unit there. |
| 78 | `unl-078-219` Sprite Fountain | `unsupported_node` | `activate_triggers:card_played` | [Temporary] (Kill this at the start of its controller's Beginning Phase, before scoring.) / When you play this, play a ready 3 :rb_might: Sprite unit token with [Temporar… |
| 79 | `unl-079-219` Diana, Lunari | `unsupported_trigger` | `role:self` | When a showdown begins here, you may pay :rb_energy_1:. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it. (To Predict, look at t… |
| 79 | `unl-079a-219` Diana, Lunari | `unsupported_trigger` | `role:self` | When a showdown begins here, you may pay :rb_energy_1:. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it. |
| 80 | `unl-080-219` Hwei, Brooding Painter | `unsupported_node` | `type_branch` | When I move, draw 1, then discard 1. Then, do the following based on the discarded card's type: / Spell — Draw 1. / Gear — Ready up to 2 runes. / Unit — Give me +3 :rb_mi… |
| 81 | `unl-081-219` Keeper of Masks | `unsupported_node` | `create_token:undescribed_might:Reflection` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Temporary] (Kill me at the start of my controller's Beginning Phase, before scoring.) … |
| 82 | `unl-082-219` Lillia, Fae Fawn | `trigger_subject_unknown` | `self/unrecorded` | [Accelerate] (You may pay :rb_energy_1::rb_rune_mind: as an additional cost to have me enter ready.) / When I move from a location, play a 3 :rb_might: Sprite unit token … |
| 82 | `unl-082a-219` Lillia, Fae Fawn | `trigger_subject_unknown` | `self/unrecorded` | [Accelerate] / When I move from a location, play a 3 :rb_might: Sprite unit token with [Temporary] there. |
| 83 | `unl-083-219` Smoke and Mirrors | `targeting_effect` | `choose:unrecorded_restriction` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Action] (Play on your turn or in showdowns.) / Choose a unit you control and another u… |
| 86 | `unl-086-219` Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | Once each turn, if you would play a token unit while I'm at a battlefield, you may play that token and an additional copy of it instead. |
| 88 | `unl-088-219` Gutter Palace | `unsupported_node` | `conditional:existence:zone:role:none` | At the start of your Beginning Phase, if you have exactly 4 cards in hand and exactly 4 units at battlefields, you win the game. / Discard 1, :rb_exhaust:: Play a 1 :rb_m… |
| 89 | `unl-089-219` Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | [Vision] (When you play me, look at the top card of your Main Deck. You may recycle it.) / If you've spent :rb_energy_4: or more to play a spell this turn, you may play m… |
| 89 | `unl-089a-219` Jhin, Meticulous Killer | `unsupported_ability` | `static:cost_gated` | [Vision] / If you've spent :rb_energy_4: or more to play a spell this turn, you may play me for :rb_rune_mind:. |
| 90 | `unl-090-219` LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` | [Backline] (I must be assigned combat damage last.) / Your [Temporary] effects at my battlefield don't trigger. |
| 90 | `unl-090a-219` LeBlanc, Everywhere at Once | `unsupported_ability` | `static:trigger_suppressor` | [Backline] / Your [Temporary] effects at my battlefield don't trigger. |
| 101 | `unl-101-219` Call to Battle | `unsupported_effect` | `move:to:battlefield:chosen` | Move a unit you control to a battlefield you control. Then, choose an opponent. They move a unit they control to the same battlefield. |
| 103 | `unl-103-219` Disposal Order | `unsupported_node` | `choice:mode:0:targeting_effect:choose:zone:trash` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose one — / Choose up to 3 cards from opponents' trashes. Their owners recycle them. / Draw 1. |
| 104 | `unl-104-219` Gentle Gemdragon | `unsupported_trigger` | `alt:0:filter.tags` | When you play me or another Dragon, ready up to 2 runes. |
| 106 | `unl-106-219` Repulse | `targeting_effect` | `counter:filter:lacksTargetsFilter` | [Reaction] (Play any time, even before spells and abilities resolve.) / Choose a friendly unit at a battlefield. Counter an enemy spell or ability that chooses it and no … |
| 108 | `unl-108-219` Wily Newtfish | `unsupported_ability` | `static:condition:named:has_gained_xp_this_turn` | If you've gained XP this turn, I have +1 :rb_might: and [Ganking]. (I can move from battlefield to battlefield.) |
| 118 | `unl-118-219` Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` | Any amount of your damage is enough to kill enemy units. / When you play me, choose up to one enemy unit at each location. Deal 1 to them. |
| 118 | `unl-118a-219` Elder Dragon | `unsupported_ability` | `static:lethal_damage_override` | Any amount of your damage is enough to kill enemy units. / When you play me, choose up to one enemy unit at each location. Deal 1 to them. |
| 122 | `unl-122-219` Crescent Guardian | `unsupported_ability` | `static:additional_cost` | If you've played a spell this turn, you may pay :rb_rune_chaos: as an additional cost to play me. If you do, I enter ready. |
| 124 | `unl-124-219` Isolate | `unsupported_effect` | `move:from:battlefield:chosen` | Move an enemy unit from a battlefield to its base. Then, if there's an enemy unit alone at that battlefield, draw 1. |
| 134 | `unl-134-219` Existential Dread | `unsupported_node` | `conditional:replaces_previous:then:differs` | [Action] (Play on your turn or in showdowns.) / [Repeat] :rb_energy_2: (You may pay the additional cost to repeat this spell's effect.) / [Stun] an attacking enemy unit. … |
| 135 | `unl-135-219` Insightful Investigator | `targeting_effect` | `choose:zone:owner:target_binding` | When you play me, choose an opponent. They reveal their hand. You may pay 2 XP to choose a card from their hand. If you do, they discard that card and draw 1. |
| 138 | `unl-138-219` The List | `unsupported_node` | `name_tag` | As you play this, name a tag. (For example, Miss Fortune, Demacia, and Poro are tags.) / :rb_exhaust:: Give a unit with the named tag -2 :rb_might: this turn. |
| 139 | `unl-139-219` Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / Choose a battlefield. An opponent reveals their hand. You may choose a unit from it. Th… |
| 140 | `unl-140-219` Conscription | `targeting_effect` | `conditional:then:choose` | You may spend 5 XP as an additional cost to play this. / Choose an enemy unit at a battlefield with 3 :rb_might: or less. If you paid the additional cost, choose any enem… |
| 141 | `unl-141-219` Evelynn, Entrancing | `targeting_effect` | `optional:move:filter:namedConditions:is_different_location` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Backline] (I must be assigned combat damage last.) / When you play me from face down o… |
| 142 | `unl-142-219` Heedless Resurrection | `targeting_effect` | `play:filter:statComparisons:energy_cost` | [Reaction] (Play any time, even before spells and abilities resolve.) / As an additional cost to play this, kill a friendly unit. / Play a unit from your trash that costs… |
| 144 | `unl-144-219` Maduli the Gatekeeper | `unsupported_node` | `conditional:comparison:right:stat_ref` | I can't be readied. / :rb_rune_chaos:: Move me to an occupied enemy battlefield if my Might is greater than the total Might of enemy units there. |
| 145 | `unl-145-219` Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) / [Backline] (I must be assigned combat damage last.) / Once each turn, when an enemy uni… |
| 145 | `unl-145a-219` Pyke, Returned | `trigger_subject_unknown` | `filtered/unrecorded` | [Hidden] / [Backline] / Once each turn, when an enemy unit dies while I'm at a battlefield, play a Gold gear token exhausted. |
| 146 | `unl-146-219` Syndra, Transcendent | `unsupported_keyword` | `grant_keyword:repeat` | While I'm in a showdown, your spells have [Repeat] :rb_energy_2::rb_rune_chaos:. (You may pay the additional cost to repeat the spell's effect.) |
| 147 | `unl-147-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. (It has "Units can move here from anywhere.") / I ca… |
| 147 | `unl-147a-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. / I can't be chosen by enemy spells and abilities. /… |
| 148 | `unl-148-219` Cursed Sarcophagus | `unsupported_field` | `banish.fromZone` | When you play this, banish all units from your trash. / :rb_exhaust:: Play a unit banished with this. (You must pay its costs.) |
| 150 | `unl-150-219` Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` | [Deflect] (Opponents must pay :rb_rune_rainbow: to choose me with a spell or ability.) / When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't m… |
| 150 | `unl-150a-219` Vex, Apathetic | `trigger_subject_unknown` | `any/unrecorded` | [Deflect] / When an opponent plays a unit while I'm at a battlefield, [Stun] it. They can't move it this turn. |
| 151 | `unl-151-219` Bandle Soldier | `unsupported_ability` | `static:level:replacement` | [Level 3][>] I enter ready. (While you have 3+ XP, get the effect.) |
| 154 | `unl-154-219` Crimson Pigeons | `unsupported_ability` | `static:target:self` | I have +2 :rb_might: while I'm attacking with another unit. |
| 156 | `unl-156-219` Loyal Poro | `unsupported_node` | `conditional:look_back` | [Deathknell][>] If I didn't die alone, draw 1. (When I die, get the effect. I wasn't alone if there were other friendly units here.) |
| 163 | `unl-163-219` Mageseeker Investigator | `unsupported_ability` | `static:applied_cost` | Opponents must pay :rb_rune_rainbow: for each unit beyond the first to move multiple units to my battlefield at the same time. |
| 164 | `unl-164-219` Safety Inspector | `unsupported_node` | `for_each:reference:each_player` | You may spend 3 XP as an additional cost to play me. / When you play me, each player must kill one of their units. If you paid my additional cost, you don't kill a unit t… |
| 165 | `unl-165-219` Shadow's Call | `targeting_effect` | `choose:filter:lacksKeywordIds` | Choose a friendly unit without [Temporary]. Give it [Temporary]. Draw 2. (Kill it at the start of its controller's Beginning Phase, before scoring.) |
| 166 | `unl-166-219` Stalking Wolf | `unsupported_ability` | `additional_cost:mandatory:kill:action` | [Ambush] (You may play me as a [Reaction] to a battlefield where you have units.) / As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You may … |
| 167 | `unl-167-219` Starhound | `targeting_effect` | `return:filter:tags` | When you play me, return a Bird, Cat, Dog, or Poro from your trash to your hand. |
| 168 | `unl-168-219` Undying Loyalty | `unsupported_node` | `cost_modifier:condition:unrecorded` | This costs :rb_energy_2: less if you choose a Bird, Cat, Dog, or Poro. / Play a unit with cost no more than :rb_energy_2: and no more than :rb_rune_rainbow: from your tra… |
| 169 | `unl-169-219` Ashe, Focused | `targeting_effect` | `choose:filter:no_type` | When you play me, choose an opponent. They reveal their hand. Choose a card revealed this way and banish it. When they hold, return it to their hand (even if I'm no longe… |
| 170 | `unl-170-219` Atakhan | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` | You may kill a friendly unit as an additional cost to play me. If you do, I cost :rb_energy_1: less for each Energy it costs and :rb_rune_order: less for each Power it co… |
| 173 | `unl-173-219` Sacrifice | `unsupported_ability` | `additional_cost:mandatory:kill` | [Reaction] (Play any time, even before spells and abilities resolve.) / As an additional cost to play this, kill a friendly [Mighty] unit. (A unit is Mighty while it has … |
| 174 | `unl-174-219` Shard of Undoing | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` | The first time a friendly unit dies during your Beginning Phase each turn, each opponent must kill one of their units. |
| 177 | `unl-177-219` Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` | As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. / When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird, C… |
| 177 | `unl-177a-219` Ivern, Friend to All | `unsupported_node` | `choose_option:chosen_option:grant_tag` | As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. / When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird, C… |
| 181 | `unl-181-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and… |
| 182 | `unl-182-219` Curtain Call | `unsupported_ability` | `additional_cost:repeat:instances` | [Repeat] — :rb_energy_1: / :rb_rune_rainbow: / :rb_energy_1::rb_rune_rainbow: (You may pay each additional cost to repeat this spell's effect.) / Choose one you haven't a… |
| 186 | `unl-186-219` Death from Below | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | Kill a unit at a battlefield. Then, if it had 3 :rb_might: or less, you may play this from your trash for :rb_rune_rainbow:. |
| 191 | `unl-191-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. (While you have 6+ XP, get the effect.) / [Level 11][>] Your units enter ready. |
| 192 | `unl-192-219` Alpha Strike | `unsupported_field` | `deal_damage.distribution` | [Action] (Play on your turn or in showdowns.) / Choose a friendly unit. It deals damage equal to its Might split among enemy units at battlefields. Then for each unit thi… |
| 196 | `unl-196-219` Daisy! | `unsupported_ability` | `static:cost_modifier:countedBy:tag_coverage_count` | I enter ready. / Reduce my cost by :rb_energy_1: for each of the following tags among your units — Bird, Cat, Dog, and Poro. / When I attack while your units have all 4 t… |
| 198 | `unl-198-219` Moonfall | `targeting_effect` | `choose:unrecorded_restriction` | [Action] (Play on your turn or in showdowns.) / Choose a battlefield where you have units. You may move up to one enemy unit to that battlefield. Then give enemy units th… |
| 199 | `unl-199-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 200 | `unl-200-219` Mirror Image | `unsupported_node` | `create_token:undescribed_might:Reflection` | Choose a unit. Play a ready Reflection unit token to your base. It becomes a copy of that unit. Give it [Temporary]. (Kill it at the start of its controller's Beginning P… |
| 205 | `unl-205-219` Abandoned Hall | `targeting_effect` | `optional:modifier:filter:controllerRef` | When a player plays a spell, they may give a unit they control here +1 :rb_might: this turn. |
| 206 | `unl-206-219` Altar of Blood | `unsupported_ability` | `would_instead:die:optional:payer:controller_of_binding` | If a unit here would die during combat, its controller may pay :rb_rune_rainbow::rb_rune_rainbow::rb_rune_rainbow: to heal it, exhaust it, and recall it instead. |
| 208 | `unl-208-219` Black Flame Altar | `unsupported_ability` | `static:target:filter:hasKeywordIds` | Units here with [Temporary] have [Shield]. (+1 :rb_might: while they're defenders.) |
| 210 | `unl-210-219` Forbidding Waste | `unsupported_ability` | `static:condition:alone:controller:any` | While a unit here is defending alone, it has -2 :rb_might:. (It's alone if there are no other friendly units here.) |
| 211 | `unl-211-219` Forgotten Library | `unsupported_node` | `conditional:then:predict` | While you control this battlefield, when you play a spell, if you spent :rb_energy_4: or more, [Predict]. (Look at the top card of your Main Deck. You may recycle it.) |
| 213 | `unl-213-219` Gardens of Becoming | `unsupported_ability` | `static:grant_ability:activated:target:filter:namedConditions` | Units here have ":rb_exhaust:: Gain 1 XP." |
| 214 | `unl-214-219` Ripper's Bay | `trigger_subject_unknown` | `unrecorded/any` | When a unit here is returned to a player's hand, that player may pay :rb_energy_1: to channel 1 rune exhausted. |
| 215 | `unl-215-219` Star Spring | `unsupported_trigger` | `filter.lacksNamedConditions` | The first time a player plays a non-token unit here each turn, they may move another unit they control here to its base. |
| 226 | `unl-226-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and… |
| 226 | `unl-226-star-219` Virtuoso | `unsupported_node` | `conditional:existence:zone:banishment` | When you play a spell, if you spent :rb_energy_4: or more, you may banish it. Then, if there are four spells banished with me, put each in its trash, channel 4 runes, and… |
| 231 | `unl-231-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. / [Level 11][>] Your units enter ready. |
| 231 | `unl-231-star-219` Wuju Master | `unsupported_ability` | `static:level:target:each` | [Level 6][>] Your units have +1 :rb_might:. / [Level 11][>] Your units enter ready. |
| 235 | `unl-235-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 235 | `unl-235-star-219` Deceiver | `unsupported_node` | `optional:discard:suspends` | When you conquer or hold, you may discard 1 and exhaust me to play a ready Reflection unit token there. It becomes a copy of another unit there. Give it [Temporary]. |
| 238 | `unl-238-219` Baron Nashor | `unsupported_node` | `create_token:battlefield` | As you play me, add the Baron Pit battlefield token to the board if it's not there already. If you do, I enter there. / I can't be chosen by enemy spells and abilities. /… |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md` — `#un-fait-du-tour-a-lentree`
  (la phase), `#un-niveau-gagne-une-capacite` (neuve) ;
- `…/moteur/12-montants-derives.md` — `#la-couverture-des-tags` (neuve) ;
- `…/moteur/02-couts-non-standard-et-origines.md` — `#joue-depuis-la-main` (neuve) ;
- `src/Plugin/Riftbound/.agent/plateau.md` — `#deux-ressources-dun-add` (remontée, zéro JS) ;
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.77** de la table des versions
  ([ADR 0111](../adr/0111-schema-1-77-la-phase-d-un-fait-du-tour.md)), et « *La dernière est la 1.77* » (elle disait
  encore 1.62 : la correction que le Journal de la 179 annonçait n'était pas dans le fichier) ;
- `src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`, `docs/adr/README.md`, `.agent/mesures.md` et `docs/rules-citations.md`
  régénérés ; `.agent/*.md` racine (`@`-importés) : **rien**.
