# Task 185 — UNL, rangs 164 à 177 : de Safety Inspector à Ivern, Friend to All

**Cadrée le 2026-10-06 (plan 29, septième task)**, part au merge de la 184. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS.

Cette task est **celle des Bird, Cat, Dog et Poro** : cinq textes nomment cette famille de tags, et
deux en lisent la **couverture** (le compte de tags distincts parmi ses unités, dérivé une fois par
Friendship à la 180).

## Le fait — RELEVÉ (main `5b66b223`, relevé de la 171 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Safety Inspector | 164 | unité | `unsupported_node` | `for_each:reference:each_player` | Kennen Draft |
| Shadow's Call | 165 | sort | `targeting_effect` | `choose:filter:lacksKeywordIds` | Lux Infinite 1, Lux Infinite Combo |
| Stalking Wolf | 166 | unité | `unsupported_ability` | `additional_cost:mandatory:kill:action` | — |
| Starhound | 167 | unité | `targeting_effect` | `return:filter:tags` | — |
| Undying Loyalty | 168 | sort | `unsupported_node` | `cost_modifier:condition:unrecorded` | — |
| Ashe, Focused | 169 | unité Champion | `targeting_effect` | `choose:filter:no_type` | Azir Emperor Of The Sands, Kennen Draft, Lux Infinite Combo, Lux Infinite 1 |
| Atakhan | 170 | unité | `unsupported_ability` | `additional_cost:optional:kill:cost_modifier` | Ambessa Fox And Wolf |
| Sacrifice | 173 | sort | `unsupported_ability` | `additional_cost:mandatory:kill` | Leblanc Tempo Primer, Lux Infinite Combo, Lux Infinite 1 |
| Shard of Undoing | 174 | gear | `unsupported_trigger` | `filters:ordinal_occurrence:phase:beginning` | — |
| Ivern, Friend to All (×2) | 177 | unité Champion | `unsupported_node` | `choose_option:chosen_option:grant_tag` | — |

Dix textes, onze impressions ; six sont jouées par une liste de référence.

## 1. Safety Inspector — « *You may spend 3 XP as an additional cost to play me. When you play me, each player must kill one of their units. If you paid my additional cost, you don't kill a unit this way.* » (356.2.b, 730.2, 411.1, 303.2.a, 356.4.f.1)

Un coût optionnel en XP (183, Conscription) et un Play Effect accompli **par chaque joueur** sur ses
propres unités (411.1, dans l'ordre du tour 303.2.a — la forme de `EachSeatMayInstruction`, 171,
mais **obligatoire** : chaque siège choisit, aucun ne peut décliner s'il a une unité), avec une
exemption du contrôleur sous « if you paid » (`foldPaidCostCondition`, 169). Une liste.

## 2. Shadow's Call — « *Choose a friendly unit without [Temporary]. Give it [Temporary]. Draw 2.* » (816, 816.1.b, 477.2.a)

Un filtre de cible **par absence de mot-clef** (`lacksKeywordIds` : le filtre par présence existe,
l'absence manque) et l'octroi de `[Temporary]` — un mot-clef **déclenché** (816.1.b) accordé par un
effet : relever si `KeywordsResolver` sait rendre un Temporary accordé visible au déclencheur du
début de Beginning Phase. Deux listes (les Lux Infinite).

## 3. Stalking Wolf — « *[Ambush]. As an additional cost to play me, kill a Bird, Cat, Dog, or Poro you control. You may play me to its battlefield (even if you don't have other units there).* » (822.1.b, 822.1.c, 822.3, 356.2.a.1, 355.10.c)

Un coût obligatoire qui désigne (117) avec un filtre de **tags** ; puis une **destination
additionnelle** dérivée de l'objet du coût (le lieu de l'unité tuée — Forgotten Signpost, 180),
offerte même sans unité (ce que la 822.1.b n'autoriserait pas : « *where you control Units* ») — la
permission de la carte s'ajoute à celle d'Ambush (822.3.a). La destination se choisit aux choix, le
coût se paie après : relire 355 et 357 pour l'ordre (l'unité est encore là au moment du choix).

## 4. Starhound — « *When you play me, return a Bird, Cat, Dog, or Poro from your trash to your hand.* » (355.10.a, 129)

Le Return depuis le Trash existe (129, `PlaceInZone`) ; le filtre par **liste de tags** (« l'un de
ces quatre ») manque — `return:filter:tags`. Écrire le filtre pour X tags (`TagVocabulary`, 113).

## 5. Undying Loyalty — « *This costs [2] less if you choose a Bird, Cat, Dog, or Poro. Play a unit with cost no more than [2] and no more than [A] from your trash, ignoring its cost.* » (356.4, 356.4.b, 355, 206, 128.6)

Une remise **conditionnée par le choix de cible** (la cible est choisie à l'étape des choix, 355,
avant le paiement, 357 — la remise lit donc le tag de la cible choisie), et un jeu depuis le Trash
sans coût, filtré par le coût imprimé (206) en Energy **et** en Power (`Heedless Resurrection`,
183, ouvre le filtre par coût). Le Trash est Public, donc la carte est une cible (355.10.a).

## 6. Ashe, Focused — « *When you play me, choose an opponent. They reveal their hand. Choose a card revealed this way and banish it. When they hold, return it to their hand (even if I'm no longer on the board).* » (424.3.a, 427, 390.5, 383.4.d.2.b, 355.10.a)

Révéler la main (97), choisir **une carte de n'importe quel type** dans la main révélée
(`choose:filter:no_type` : le choix sans filtre de type manque), la bannir (427), et poser un
**déclencheur retardé lié** (390.5) sur le prochain Hold de cet adversaire (383.4.d.2.b : le Hold
d'un joueur) qui rend la carte — **même si Ashe a quitté le Board** : le lien survit à sa source
(`banishedBy` de la 170 marque la carte ; le retour est une instruction retardée, 160). Quatre
listes — la carte qui déplace le plus de graines.

## 7. Atakhan — « *You may kill a friendly unit as an additional cost to play me. If you do, I cost [1] less for each Energy it costs and [Order] less for each Power it costs. [Ganking]. When I attack, the defender must kill one of their units here.* » (356.2.b, 356.4.b, 206, 810, 411.1)

Un coût optionnel qui désigne (126) dont la **remise est dérivée de l'objet du coût** (le coût
imprimé de l'unité tuée, 206, par composante — Energy et Power, 356.4.c). Puis un déclencheur
d'attaque dont l'action est accomplie **par le défenseur** sur ses unités au lieu (411.1, la forme
de Safety Inspector n°1). Une liste.

## 8. Sacrifice — « *[Reaction]. As an additional cost to play this, kill a friendly [Mighty] unit. Draw 2 and channel 1 rune exhausted.* » (356.2.a.1, 707, 412)

Un coût obligatoire qui désigne (117) avec un filtre **Mighty** (707 : une description, « 5+
Might », déjà au dictionnaire — relever si le filtre de coût sait lire une description). Channel
existe (412). Trois listes.

## 9. Shard of Undoing — « *The first time a friendly unit dies during your Beginning Phase each turn, each opponent must kill one of their units.* » (383.1, 383.1.b, 315, 411.1)

Un déclencheur ordinal (« the first time », 383.1 — `ordinal` au registre, 75) **borné à une
phase** (la Beginning Phase du contrôleur, 315 : la phase d'un fait au registre, écrite par la 180
pour Shadow Watcher) ; 383.1.b : plusieurs morts simultanées, le contrôleur en choisit une comme
déclencheur. L'action par chaque adversaire : n°1.

## 10. Ivern, Friend to All — « *As you play me, choose Bird, Cat, Dog, or Poro. I gain that tag. When I conquer or hold, score 1 point if your units have all of the following tags among them — Bird, Cat, Dog, and Poro.* » (148, 477.1.a, 471.2, 194.1.c)

Un **choix d'option au jeu** (148) dont l'effet est un **tag accordé à la source** (477.1.a, couche
Trait — la 149 sait poser un trait ; le tag choisi est mémorisé : schéma, le modèle de The List,
183), puis un Score conditionnel sur la **couverture complète** des quatre tags (le compte de
Friendship, 180, comparé à 4). Le Score par effet existe (Renata, 167 : un Gain 194.1.c).

## Ce qui existe (fichiers)

- le coût qui désigne (117, 126), `foldPaidCostCondition` (169), `EachSeatMayInstruction` (171) ;
- `TagVocabulary` (113), la couverture de tags (180), la couche Trait (149) ;
- `PlaceInZone` (129), `revealHand` (97), `banishedBy` (170), `DelayedInstruction` (160) ;
- `[Ambush]` (42 / 110), `AlternatePlayCost` (179), `ignoresCost` (135) ;
- `TurnLedger` (`ordinal`, 75 ; la phase, 180), `KeywordsResolver` ;
- `OptionChoiceShape` (148), le Score par effet (167).

## Tranches

- **T1 — les coûts qui désignent** : Sacrifice (n°8), Stalking Wolf (n°3), Atakhan (n°7), Safety
  Inspector (n°1).
- **T2 — les tags** : Starhound (n°4), Undying Loyalty (n°5), Shadow's Call (n°2), Ivern (n°10).
- **T3** — Ashe (n°6), Shard of Undoing (n°9).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué :
  Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Lux Infinite Combo` / Garen et
  `Lux Infinite 1` / Garen (Shadow's Call, Ashe, Sacrifice — `-d memory_limit=2G`), `Kennen Draft` /
  Garen (Safety Inspector, Ashe), `Ambessa Fox And Wolf` / Garen (Atakhan), `Leblanc Tempo Primer` /
  Garen (Sacrifice) ; 0 gel ; chaque déplacement **expliqué par la carte** ; `make db-e2e`,
  `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent ; le relevé d'UNL
  restant, par rang, pour la 186.

## Sortie attendue

−10 textes UNL (11 impressions). Schéma probable (le tag choisi d'Ivern) — un numéro, un ADR. Aucun
⚖️ : chaque carte suit une règle lue.
