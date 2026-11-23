# La protection et la défense par effet

Un KPI, `effect_defense`, calculé par `Kpi/OnePieceEffectDefenseKpi`, **à côté** de la famille Défense
([`kpi-defense.md`](kpi-defense.md)), qu'il ne modifie pas : `counter_density` compte le (Symbole) Contre imprimé,
`blocker_density` le `[Bloqueur]` imprimé ; celui-ci compte ce que **l'effet** compilé donne en défense. Il lit les
artefacts comme les KPI du premier lot ([lecture](kpi-effect.md#lecture), [groupes](kpi-effect.md#groupes)). Chaque
règle est citée par son numéro dans `../OnePiece_Regles_completes_fr_FR.md`.

<a id="genres"></a>
## Trois genres de ligne

| Genre (`family`) | Ce qui est lu | Règle |
|---|---|---|
| `protection` | une ligne de la famille `protection` de l'index : un K.O. ou un départ du terrain interdit (« cannot be K.O.'d », « cannot be removed from the field ») ou remplacé (« would be … instead ») ; sa forme (`form` : `cannot:ko`, `would:leave`, suivi de `:opponents` quand la cause est un effet adverse) | 4.11, 8.1.3.4 |
| `power_gain` | une ligne de la famille `power_gain` (« gains +X power ») | 2.6.3 |
| `grants_blocker` | une instruction qui **accorde** `[Bloqueur]` (`grants`), lue sur tous les effets — aucune famille ne la range ; le `[Bloqueur]` imprimé n'en est pas une | 10.1.4.1 |

Une ligne dont le bénéficiaire est adverse (`owner:opponents`) n'est pas comptée.

<a id="moment"></a>
## Le moment et la durée

Chaque ligne reçoit un **moment** (`timing`), lu dans son artefact, dans cet ordre :

| `timing` | Lu sur | Règle |
|---|---|---|
| `trigger` | un `[Déclenchement]`, qui s'active sur un dégât subi | 10.1.5.1 |
| `counter` | la fenêtre `[Contre]` : l'étape de Contre de l'adversaire | 7.1.3.1, 10.2.4.1 |
| `opponents_attack` | `[On Your Opponent's Attack]`, ou « when your opponent attacks » (l'événement de la fenêtre) | 7.1 |
| `block` | `[On Block]` | 7.1.2.2 |
| `opponents_turn` | `[Opponent's Turn]`, ou une condition « if it is your opponent's turn » | 8.3.2 |
| `permanent` | un effet permanent ou de remplacement, sans fenêtre et sans `[Your Turn]` | 8.1.3.3, 8.1.3.4 |
| `until_opponents_turn` | un effet de votre tour dont la durée court dans le tour adverse (« until the end of your opponent's next End Phase ») | 8.1.4.2 |

Une ligne de votre seul tour (`own_turn`) et une fenêtre « when … » qui n'est pas une attaque adverse (`when_unread`)
ne défendent pas : elles vont dans `excluded`, avec leur raison. La **durée** (`duration`) est celle du nœud ou de
l'effet — `this_battle`, `this_turn`, `until_end_of_opponents_next_end_phase`… —, `continuous` quand aucune n'est
imprimée.

<a id="effect-defense"></a>
## `effect_defense` — la forme du payload

**Mesure** : les exemplaires des cartes à ligne comptée **hors `permanent`** dans les trois groupes (`copies`, le
total, [ADR 0334](../../../../../docs/adr/0334-les-effets-permanents-one-piece-sortent-du-total-de-la-defense-par-effet.md)) ;
le détail de **toutes** les lignes comptées, permanents compris : par genre (`by_kind`), par moment (`by_timing`) et par
durée (`by_duration`) ; chaque carte et ses lignes (`cards`, chaque entrée avec `timing`,
`duration`, `form`) ; les lignes du Leader à part (`leader`) ; les lignes écartées (`excluded`, `[{number, effect,
node, family, reason}]`) ; P(au moins une carte `possible`, une `unconditional` du total vue) par siège et par tour 1
à 10 (`seen_by_turn`, hors `permanent` comme `copies`). **Formule** : des sommes d'exemplaires ; `P = 1 − C(N − k, n) / C(N, n)`. **Règle** : 4.11, 8.1.3.4,
2.6.3, 10.1.4.1, 7.1.3.1, 10.2.4.1, 8.3.2, 8.1.4.2, 6.3.1. **Ne mesure pas** : la puissance gagnée (le montant n'est pas
additionné) ; un `[Bloqueur]` accordé qu'il faut encore payer ou poser ; ce qu'une protection empêche chez un deck
adverse ; une condition de gain que la partie seule décide (`conditional`, jamais tranchée).

Le **total** ne compte que ce qui se joue, s'active ou se résout en défense ou pour elle : une fenêtre (`counter`,
`opponents_attack`, `block`), le tour adverse (`opponents_turn`), un `[Déclenchement]` (`trigger`) et
`until_opponents_turn`. Le `permanent` en sort : il réunit des effets qui tiennent tant que la carte est sur le terrain
(8.1.3.3), d'attaque comme de défense — 19 des 25 exemplaires du deck Koala — et reste dans `by_timing`.
`until_opponents_turn` y reste : c'est un effet **résolu** (« [On Play] … +2000 power until the end of your
opponent's next End Phase », `OP16-009`), joué pendant votre tour, dont la durée court dans le tour adverse (8.1.4.2) ;
ce n'est pas un effet permanent, et aucun des six decks n'en porte un qui soit autre chose.
