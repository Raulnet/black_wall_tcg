# Task 180 — UNL, rangs 31 à 51 : de Combat Experience à Ivern, Nurturer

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
