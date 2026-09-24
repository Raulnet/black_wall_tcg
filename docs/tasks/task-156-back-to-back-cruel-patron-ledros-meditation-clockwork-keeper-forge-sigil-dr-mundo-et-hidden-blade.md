# Task 156 — Back to Back, Cruel Patron / Commander Ledros / Meditation / Clockwork Keeper, Forge of the Future / Sigil of the Storm / Dr. Mundo, Hidden Blade

**Cadrée le 2026-09-24 (plan 25, troisième task)** : les rangs `ogn-206` à `ogn-213`, avec les
**restes nommés** de coûts additionnels (`ogn-044`, `ogn-048`, `ogn-231`) et de recyclage (`ogn-109`,
`ogn-287`) tirés à leur mécanique — la 143 les avait nommés sans les écrire. Part au merge de la 155.

## Le fait — RELEVÉ (main `91f97800`, OGN 91)

| Carte | Rang | Refus | Détail |
|---|---|---|---|
| Back to Back | 206 | `targeting_effect` | `modifier:determiner:exactly` |
| Cruel Patron | 208 | `unsupported_ability` | `additional_cost:mandatory:kill` |
| Commander Ledros | 231 | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` |
| Meditation | 048 | `unsupported_ability` | `additional_cost:optional:exhaust` |
| Clockwork Keeper | 044 | `unsupported_ability` | `additional_cost:optional:resource:action` |
| Forge of the Future / Sigil of the Storm | 212 / 287 | `unsupported_field` | `recycle.target` |
| Dr. Mundo, Expert | 109 | `unsupported_field` | `recycle.fromZone` |
| Hidden Blade | 213 | `unsupported_field` | `draw.source` |

## 1. Back to Back — « *two friendly units each* » : exactement N cibles (355.14, 355.11.b)

`TargetRequirement` sait « up to N » (`$maximum`, 132) ; il lui faut « exactly N » — deux cibles
distinctes obligatoires, et si une seule unité amie existe le sort n'est pas jouable (355.16, une
offre vraie). `[Reaction]` (813) est écrit.

## 2. Cruel Patron — un coût additionnel OBLIGATOIRE de carte : tuer une unité amie (204.2.a, 428, 356.2)

`CardAdditionalCost` (143) porte des coûts optionnels ; celui-ci est **obligatoire** : sans unité amie
à tuer, la carte n'est pas jouable (204.2.a, 416.3 par analogie — un coût qui ne peut pas être payé ne
l'est pas). La composante désignante (`spend_buff` en coût de la 151 : le joueur nomme l'objet) se
réutilise avec un `kill`.

## 3. Commander Ledros — « *any number* » tuées, et une REMISE par unité tuée (356.2.b, 356.4.f, 204.2)

Un coût additionnel optionnel à **cardinalité libre** (0..N unités amies, `$maximum` sans borne) dont
chaque paiement réduit le coût en Power d'un `[Order]` (356.4.f : une remise peut réduire un coût
additionnel, et ici elle réduit la Power de base). Le total se calcule **avant** le paiement
(357.2 : les coûts non standard se paient dans l'ordre du joueur, mais 356.1.b.3 les totalise au
step 3) — `#le-total-cost` (moteur 15) est le seul site. `[Deflect]` (809) et `[Ganking]` (810) écrits.

## 4. Meditation — « *you may exhaust a friendly unit. If you do, draw 2. Otherwise, draw 1* » (204.2, 414, 413)

Un coût additionnel optionnel dont la **résolution lit s'il a été payé** : deux branches. La 143 a
écrit « if you do » pour `[Accelerate]` (805.1.a, même grammaire) ; ce qui manque est la composante
`exhaust` d'une unité amie désignée, et le `otherwise`. `PendingOptionalCost` porte déjà la réponse.

## 5. Clockwork Keeper — « *you may pay [Calm] as an additional cost. If you do, draw 1* » (204.2, 444)

La forme la plus simple de la famille : une Power d'un domaine nommé en coût optionnel, lue à la
résolution. `RiftboundOptionalBaseCost` / `PendingOptionalCost` la portent presque : le refus
`resource:action` dit que le compilateur n'accepte pas une ressource **avec** une action conséquente.

## 6. Forge of the Future, Sigil of the Storm, Dr. Mundo — recycler DEPUIS et VERS (416, 161.2.b, 108.2)

Trois `recycle` dont la source n'est pas la main : *Forge* « *up to 4 cards from trashes* » (les trashes
de **tous** les joueurs, 108.2.d publiques — une population multi-propriétaire, chaque carte retournant
au deck de son propriétaire), *Sigil* « *one of your runes* » (une rune sur le Board → Rune Deck,
161.2.b), *Dr. Mundo* « *recycle 3 from your trash* » (choix de 3 dans sa trash, ou moins si moins,
359.3.e.11). `recycle.target` / `recycle.fromZone` sont deux champs du même handler. *Forge* porte
aussi un token Recruit à l'entrée (187.1, écrit) et un coût `Kill this` (écrit). *Dr. Mundo* : « *My
Might is increased by the number of cards in your trash* » — un montant dérivé de zone, à vérifier
comme déjà porté par `DerivedAmountShape` (150) sinon nommé.

## 7. Hidden Blade — « *Its controller draws 2* » (413, 411.1, 188)

Le `draw` a pour **source** le contrôleur de la cible tuée, lu **avant** le kill (359.3.f.3 : dernières
informations connues, puisque l'unité a quitté le Board). `draw.source` = « le contrôleur de l'objet de
l'instruction précédente » — un lien entre instructions (359.3.e.14). `[Hidden]` (811) et `[Action]`
(806) écrits.

## Ce qui existe (fichiers)

- `Service/GameSetup/AdditionalCostShape.php`, `Game/Play/CardAdditionalCost.php` (143),
  `PendingOptionalCost.php`, `RiftboundOptionalBaseCost.php`, `RiftboundPaymentSources.php`,
  `#le-total-cost` (moteur 15), `Game/Play/PlayCard.php` ;
- `TargetRequirement::$maximum` (132), `RiftboundTargetChoice` ;
- `EffectExecutor` (`recycle`, `draw`), `Game/Action/Recycle` (à vérifier), `DerivedAmountShape.php` ;
- `Game/Effect/EffectStep` (liens entre instructions, `$onEventObject`).

## Tranches

- **T1** — Clockwork Keeper (n°5), Meditation (n°4), Cruel Patron (n°2) : la famille des coûts
  additionnels, du plus simple au plus contraint.
- **T2** — Commander Ledros (n°3), Back to Back (n°1).
- **T3** — Forge / Sigil / Dr. Mundo (n°6), Hidden Blade (n°7).
- **T4 — la mesure** : couverture globale ET par Set, Lux/Garen (Back to Back y est), `Viktor Champion
  Deck` / `Best Of Ivern Rqutrecht` (Cruel Patron, Hidden Blade, Cull the Weak), `Lux Infinite 1` /
  `Orn Power Nexus 9 Seals` (Forge, Sigil), `Ornn Fire Below The Mountain` / `Yi Proving Grounds`
  (Clockwork Keeper, Meditation — Yi n'était pas montable avant la 33 : le dire s'il ne l'est toujours
  pas), 30 parties chacune, 0 gel, le compte de coûts additionnels payés et déclinés ; `make db-e2e`,
  `make js-e2e`, indices régénérés.

## Sortie attendue

−9 textes OGN (9 impressions), aucun schéma ; la famille `additional_cost` d'OGN fermée
(`mechanics-backlog` le dit).
