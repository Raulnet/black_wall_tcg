# Task 181 — UNL, rangs 53 à 82 : de Scuttle Crab à Lillia, Fae Fawn

**Cadrée le 2026-10-06 (plan 29, troisième task)**, part au merge de la 190 (les 189 et 190 — SFD à
zéro — s'intercalent après la 180, décision Raulnet du 2026-10-06). Règles du plan inchangées :
ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée), numéros **relus
dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement (le corpus aura 1 320
cartes : la couverture d'entrée se publie telle quelle), une carte qui n'entre pas garde un refus
nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de JS.

Cette task est **celle des jetons** : trois textes créent un Sprite ou une Reflection (187.2,
187.6), et deux font d'une Reflection une **copie** (477.1.b).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Scuttle Crab | 53 | unité | `unsupported_node` | `modifier:operation:grant_permission` | Ornn Fire Below The Mountain |
| Tricksy Tentacles | 54 | sort | `targeting_effect` | `move:filter:namedConditions:is_same_controller` | — |
| Vex, Mocking (×2) | 55 | unité Champion | `unsupported_effect` | `optional:move:to:battlefield:ref:location_of_event_param` | Vex Champion Deck |
| Fate Weaver | 64 | unité | `targeting_effect` | `reveal:filter:statComparisons:energy_cost` | — |
| Crescent Strike | 72 | sort | `targeting_effect` | `deal_damage:reference` | — |
| Sprite Fountain | 78 | gear | `unsupported_node` | `activate_triggers:card_played` | Teemo Turbo Tempo, Ornn Fire Below, Orn Power Nexus 9 Seals |
| Diana, Lunari (×2) | 79 | unité Champion | `unsupported_trigger` | `role:self` | — |
| Hwei, Brooding Painter | 80 | unité Champion | `unsupported_node` | `type_branch` | — |
| Keeper of Masks | 81 | unité | `unsupported_node` | `create_token:undescribed_might:Reflection` | — |
| Lillia, Fae Fawn (×2) | 82 | unité Champion | `trigger_subject_unknown` | `self/unrecorded` | — |

Dix textes, treize impressions.

## 1. Scuttle Crab — « *(Units with 0 [M] can conquer and hold.) When you play me, draw 1. [Deathknell][>] Choose an opponent. They reveal their hand. You can look at their facedown cards this turn. Gain 1 XP.* » (808.1.c, 424.3.a, 129.4, 128.4, 730.1)

Le refus porte sur la **parenthèse** : « *Units with 0 Might can conquer and hold* » est un rappel
de règle, pas une capacité — relire ce que le règlement dit d'une unité à 0 Might qui conquiert
(467-471) et, si c'est la règle, la parenthèse se **lit comme un rappel** (la stance du `[Unique]`,
169), jamais comme une permission à accorder. Le Deathknell : révéler la main d'un adversaire existe
(97, `revealHand`) ; « *look at their facedown cards this turn* » est une **permission de lecture**
bornée au tour (128.4, 129.4) sur une information Private — ce que le masquage `projection`/`state`
sert au siège doit la connaître. Le Gain XP existe.

## 2. Tricksy Tentacles — « *Move any number of enemy units with the same controller and a total Might of 8 or less to a single location.* » (355.13, 355.9.b, 420.2.a, 449.1)

« Any number » avec borne sur le **total de Might** existe (161, `TargetRequirement::ANY_NUMBER`) ;
ce qui manque est la contrainte « **same controller** » entre les cibles — en Duel, « ennemies »
suffit à la satisfaire (un seul adversaire, 483.2.a) : la nommer comme satisfaite par construction
et l'écrire quand même pour X (le filtre existe pour le jour du Team mode). Une seule destination
pour toutes (449.1).

## 3. Vex, Mocking — « *[Shield]. [Tank]. When you [Stun] an enemy unit at a battlefield, you may move me to that battlefield.* » (814, 815, 423.1, 383.1, 420.2.a)

Un déclencheur sur « *you Stun* » (le contrôleur est l'acteur, 411) dont l'effet déplace la source
vers **le lieu de l'événement** (`location_of_event_param`) : les faits d'un Stun au registre du tour
doivent porter le lieu de l'unité étourdie. Le Move optionnel existe (125). Le Stun d'une unité en
base ne déclenche pas (« at a battlefield »).

## 4. Fate Weaver — « *When you play me, look at the top 4 cards of your Main Deck. You may reveal a spell with Energy cost [4] or more from among them and draw it. Recycle the rest.* » (424.1, 416.5, 206)

Le lot regardé avec choix filtré existe (136, `PoolSelection`) ; le filtre par **coût en Energy**
est neuf — lu sur le coût imprimé (206). « *4 or more* » : écrire la comparaison pour X.

## 5. Crescent Strike — « *Choose a battlefield and an enemy unit there. Deal 4 to that unit and 1 to each other enemy unit there.* » (355.9.a, 417)

Deux cibles **dépendantes** (le lieu, puis une unité à ce lieu) et un second Deal collectif qui
**réfère** à la première (« each other enemy unit there ») : le `deal_damage:reference` dit que la
population du second Deal se dérive d'une cible. Deux Deals, deux montants, un seul lieu.

## 6. Sprite Fountain — « *[Temporary]. When you play this, play a ready 3 [M] Sprite unit token with [Temporary] to your base. [Deathknell][>] Repeat this gear's play effect.* » (816.1.b, 187.2, 184.1, 808.1.c)

Un Deathknell qui **rejoue le Play Effect** de la carte : le refus `activate_triggers:card_played`
dit que le compilateur ne sait pas désigner « le play effect de ce gear » comme instruction. Écrire
le renvoi vers l'autre capacité de la même carte (par son rang), pas un second jeton en dur. Trois
listes de référence la jouent — la carte de la task qui déplace le plus de graines ; `[Temporary]`
tue le gear au début de la Beginning Phase suivante (816.1.b), et c'est ce qui déclenche le
Deathknell : vérifier que l'ordre (kill → Deathknell → jeton) est celui du moteur.

## 7. Diana, Lunari — « *When a showdown begins here, you may pay [1]. If you do, [Predict], then reveal the top card of your Main Deck. If it's a spell, draw it.* » (316.8, 341, 383.1, 436.1, 424.1)

Un déclencheur sur le **début d'un Showdown à un lieu** (`role:self` : « here » est le lieu de la
source, et le sujet est l'événement lui-même, pas une unité). Relever si `GameEvent` crie le début
d'un Showdown (341) ; sinon, c'est l'émetteur qui manque — schéma possible. Le coût optionnel en
résolution existe (117, `ResolutionCost`), le Predict et le reveal aussi ; « *If it's a spell* » lit
le type de la carte révélée.

## 8. Hwei, Brooding Painter — « *When I move, draw 1, then discard 1. Then, do the following based on the discarded card's type: Spell — Draw 1. Gear — Ready up to 2 runes. Unit — Give me +3 [M] this turn.* » (387.1.b, 388.1)

Un **branchement par type** sur la carte défaussée : la 387.1.b (« *Do the following* ») en fait un
Reflexive Trigger dont la branche est choisie par le type — `ReflexiveTriggerInstruction` (162) avec
une branche par type, la carte défaussée liée. Une carte à deux types (`Patched Porobot`, unité et
gear) prend **les deux** branches : le nommer. « Ready up to 2 runes » existe.

## 9. Keeper of Masks — « *[Hidden]. [Temporary]. When you play me, play two Reflection unit tokens here. They become copies of me.* » (187.6, 477.1.b, 811.1.d.3, 816)

Le jeton Reflection (187.6, 0 Might) existe comme définition ; ce qui manque est **la copie**
(477.1.b, couche 1) : une Reflection qui devient une copie prend le nom, les types, les tags, le
coût, le domaine, la Might imprimée **et le texte** de la copiée — y compris `[Temporary]` et
`[Hidden]`, et ce Play Effect lui-même (qui ne se redéclenche pas : la copie n'est pas *jouée*).
Jouée depuis la face cachée, « here » est ce lieu (811.1.d.3).

**⚖️ n°1 — la copie.** A : écrire la copie comme une **caractéristique dérivée** de l'instance
(`copyOf: {cardId}`, relu par tout lecteur des caractéristiques imprimées — `RiftboundPrintedCharacteristics`),
sans dupliquer le texte ; schéma pour la marque. B : refus nommé, la copie confiée à une task à part
avec `Mirror Image` (200) et `Deceiver` (199). **A — tranché par Raulnet le 2026-10-06** ; les trois cartes sont la même règle, et la 190 a fait de
« quel texte un objet porte » une source unique (`TextCopies`).

## 10. Lillia, Fae Fawn — « *[Accelerate]. When I move from a location, play a 3 [M] Sprite unit token with [Temporary] there.* » (805, 187.2, 420.1)

Un déclencheur sur **son propre Move** dont l'effet vise le lieu **de départ** (« there » = la
location quittée) : `trigger_subject_unknown` `self/unrecorded` dit que la grammaire ne lit pas le
sujet « I » avec « from a location ». Le fait de Move au registre doit porter l'origine. Même chemin
que Vex (n°3) : le lieu d'un événement, lu depuis ses faits.

## Ce qui existe (fichiers)

- `CreateToken`, les définitions de jetons (187), `[Temporary]` (816) ;
- `revealHand` (97), `PoolSelection` (136), `TargetRequirement::ANY_NUMBER` (161) ;
- le Move optionnel (125), `ResolutionCost` (117), `ReflexiveTriggerInstruction` (162) ;
- `TurnLedger` et les faits d'événement (`EventFacts`), `GameEvent` ;
- `RiftboundPrintedCharacteristics`, `LayersResolver` (couche Trait, 149) ;
- le masquage `projection` / `state` (moteur, par ancre).

## Tranches

- **T1 — les lieux d'un événement** : Vex (n°3), Lillia (n°10), Diana (n°7) ; Scuttle Crab (n°1).
- **T2 — les cibles et les lots** : Tricksy Tentacles (n°2), Fate Weaver (n°4), Crescent Strike
  (n°5), Hwei (n°8), Sprite Fountain (n°6).
- **T3 — la copie** : Keeper of Masks (n°9, ⚖️ n°1) ; `Mirror Image` et `Deceiver` entrent en avance
  si le même code les porte, sinon leur refus nomme ce qui manque.
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Teemo Turbo Tempo` / `Voilbear
  Dragon Storm` et `Ornn Fire Below The Mountain` / Garen (Sprite Fountain, Scuttle Crab), `Vex
  Champion Deck` / Garen (Vex) ; 0 gel ; chaque déplacement **expliqué par la carte** ;
  `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 182.

## Sortie attendue

−10 textes UNL (13 impressions), plus ce que la copie fait entrer en avance. Schéma probable (la
marque de copie, le lieu dans les faits d'un Stun ou d'un Move s'il n'y est pas) — un numéro, un ADR.
