# Les déclenchements utiles

Un KPI, `effect_triggers`, calculé par `Kpi/OnePieceTriggerEffectKpi`, **à côté** de `life_triggers`
([`kpi-life.md`](kpi-life.md)), qu'il ne modifie pas : `life_triggers` compte les cartes qui **impriment** un
`[Déclenchement]` sur leur face anglaise ; celui-ci lit **ce que fait** chacun dans l'artefact. Il lit les artefacts comme les
KPI du premier lot ([lecture](kpi-effect.md#lecture)). Chaque règle est citée par son numéro dans
`../OnePiece_Regles_completes_fr_FR.md`.

<a id="genre"></a>
## Le genre d'un `[Déclenchement]`

Chaque effet de la section `trigger` d'une carte lue en entier est un déclenchement. Son **genre** est celui de sa
première instruction utile, dans une liste fermée lue sur l'index et l'artefact :

| Genre | Une instruction… |
|---|---|
| `play` | de verbe `play` (« play this card », « play up to 1 … from your hand ») |
| `draw` | de la famille `card_draw` |
| `search` | de la famille `deck_search` |
| `removal` | des familles `removal` ou `resting`, sur un Personnage adverse comme `effect_removal` le compte ([retrait](kpi-effect.md#effect-removal)) |
| `don_gain` | de la famille `don_gain` |
| `life` | qui ajoute une carte à **votre** Vie |
| `power` | de la famille `power_gain` |
| `protection` | de la famille `protection` |
| `other` | aucune instruction n'a de genre |

« Activate this card's [X] effect » prend le genre de l'effet de texte que la fenêtre `[X]` désigne sur la même carte
(`via: activate`), et ses conditions. Chaque entrée porte aussi tous les genres de ses instructions (`genres`).

<a id="effect-triggers"></a>
## `effect_triggers` — la forme du payload

**Mesure** : chaque déclenchement (`triggers`, `[{number, copies, effect, genre, node, via, genres, conditional,
never}]`) ; les exemplaires par carte distincte dans trois groupes (`copies`) : `all`, `possible` (aucune condition
impossible avec ce Leader), `unconditional` ; par genre (`by_genre.{genre}.copies`) avec deux tirages, pour `possible` et
pour `unconditional` : la probabilité qu'**un** dégât révèle ce genre (`per_damage`) et que la Vie en porte au moins un
(`in_life`) ; la Vie lue (`life`) et, recopié pour comparaison, le compte des cartes qui impriment un `[Déclenchement]`
sur leur face anglaise (`trigger_copies`, la valeur de `life_triggers`).

**Règle** : quand le Leader subit un dégât, la carte du dessus de la Vie rejoint la main, et un `[Déclenchement]` peut
être activé à la place (7.1.4.1.1.2, 4.6.3, 10.1.5.1, 10.1.5.2) ; la Vie est un tirage du deck (5.2.1.7, 2.9.2).
**Formule** : avec `t` les exemplaires d'un genre, `N` le deck et `V = min(Vie, N)`, `per_damage = t / N`,
`in_life = 1 − C(N − t, V) / C(N, V)`. **Ne mesure pas** : un `[Déclenchement]` auquel on renonce (10.1.5.2), la Vie
modifiée par un effet (2.9.4), l'ordre des dégâts.

`trigger_copies` et `copies.all` lisent la même face anglaise ([ADR 0328](../../../../../docs/adr/0328-le-kpi-vie-one-piece-lit-le-declenchement-sur-la-face-anglaise.md)) :
ils ne diffèrent que par une carte que le compilateur ne lit pas en entier, absente de `copies`
([limite](limits.md#declenchement-deux-sources)).
