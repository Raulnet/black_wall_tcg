# Task 106 — la REMISE IMPRIMÉE sur une activation (356.4, 403, 402.2) : « *This ability costs [1] less for each rune you control* »

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 4 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-08, plan 15 — affectée à OPUS** (`opus-moteur`, effort medium, en worktree, un
seul agent, une commande à la fois). **Deux ⚖️, recommandations = options A, À CONFIRMER par Raulnet
avant le lancement.** Zéro JS/CSS, **aucun schéma** : une remise n'a aucune durée et n'expire à
aucune 317.2.c, donc ce n'est pas un `ActiveEffect` — c'est la stance de la task-59
(`CostModifier` `#derive-jamais-stocke`), et le site unique du Total Cost existe déjà pour une
capacité (`CostResolver::totalForAbility()`, task-63).

## Le fait — RELEVÉ dans `var/mechanics-backlog-riftbound.md` (main `ffad6b13`, 2026-09-08)

C'est la réserve **(c)** de la task-102, « *une remise imprimée sur une activation (7)* ». Une ligne,
**7 cartes**, trois formes de montant — et les trois lecteurs de montant existent depuis la task-101 :

| forme | cartes | ce que la carte écrit | ce qui lit le montant |
|---|---|---|---|
| **un COMPTE × constante** | Bashful Bloom `unl-189-219`/`unl-230-219`/`230★`, Frostcoat Mother `ven-032-166`, Grumpy Rockbear `ven-050-166` | « *This ability costs [1] less for each friendly unit with [Temporary]* », « *[1] less for each rune you control* » | `DerivedAmount` `count × constante` (101 T2), `BoardPopulation` — les runes se comptent par `cardTypeIds: ['rune']` (84, « *une rune channelée vit à la Base* ») |
| **une constante sous CONDITION** | Baccai Sandspinner `ven-001-166` | « *costs [3] less if you control 4 or fewer runes* » | `CountMatches` (84), la comparaison `≤ 4` |
| **une stat de la CIBLE** | Hextech Gauntlets `unl-188-219` | « *[Equip] [3][A]. This ability's Energy cost is reduced by the Might of the unit you choose* » | `DerivedStat::might` sur un binding (101 T2) — mais la cible est choisie à l'étape 2 (402.2) et le coût déterminé à l'étape 3 (403) : **le montant dépend d'un choix** |

Refus : `unsupported_ability:activated:cost_modifier` — 7 cartes, 7 « seul obstacle ». Six des sept
sont des `[Empower]` ou `[Equip]` à coût de base ÉLEVÉ (`[12]`, `[5]`, `[4]`) dont la remise est le
mode d'emploi : sans elle, la capacité est offerte à un prix que la carte ne demande jamais.

```
356.4.a. Discounts may be applied by the card being played or by any other card or effect.
356.4.b. Discounts may say that cards "cost [amount] less" or that one or more of their costs are
         "reduced by [amount]."
356.4.c. Discounts that only apply to a component of the cost will be applied when that
         component is added to the cost … and before any other discounts.
356.6.   Energy and Power costs can't be reduced below 0.
399.     Playing or activating Abilities follows the same steps of playing cards.
402.     2. Make relevant choices        403. 3. Determine Total Cost        404. 4. Pay Costs
```

## Mesure d'entrée (à rejouer)

Coverage sur le `main` du lancement (76/422/682) ; `make mechanics-backlog` ; Lux/Garen (12-18,
17 121 pas) ; **une paire qui JOUE une entrante** : chercher Bashful Bloom, Grumpy Rockbear et
Hextech Gauntlets dans les 37 listes (`grep -l`), et publier la paire retenue avant/après — si
aucune liste n'en porte, le dire et mesurer Lux/Garen seule.

## Ce qui existe, `fichier:ligne`

- `Game/Play/CostResolver.php` — `totalFor()` (356.2 → 356.3 → 356.4 → 356.6) et
  **`totalForAbility()`** (task-63 : la même chaîne sur un `ActivationCosts`, ne voit que la remise
  de `[A]` — « *aucun `cost_modifier` lisible du corpus ne vise un coût d'Equip* », ce qui cesse
  d'être vrai ici) ; `Game/Play/CostModifier.php` `#derive-jamais-stocke` ;
- `Service/GameSetup/CostModifierShape.php` `#un-seul-namer` — le lecteur des modificateurs
  STATIQUES (task-59), et ses refus nommés ; `#ordinal-sans-occupant` ;
- `Service/GameSetup/RiftboundEffectCompiler.php` — le refus `activated:cost_modifier` (grep) ;
  `Service/GameSetup/RiftboundActivations.php` — l'offre d'une activation (coût, moment, 402.3 par
  `satisfiableAbility()`) ; `Service/GameSetup/RiftboundActivateAction.php` ; `WeaponmasterEquip.php`
  (821.1.c.6, paie un Equip sans l'activer — **doit voir la même remise**) ;
- `Game/Effect/DerivedAmount.php`, `DerivedStat.php`, `Service/GameSetup/DerivedAmountShape.php`
  (101) ; `Game/Effect/Condition/CountMatches.php`, `BoardPopulation.php` (84) ;
- le surcoût lu sur la CIBLE : `[Deflect]` 809.1.c, task-52 — `SuspensionStage::Target` puis le
  `pay` qui **achève** le paiement quand le surcoût naît de la cible (`.agent/moteur.md`, « le siège
  CPU tape d'abord et achève son paiement ») : **le patron de Hextech Gauntlets, à l'envers**.

## Spécification — deux tranches, un commit chacune

### T1 — la remise à montant DÉRIVÉ du plateau (six cartes)

1. `CostModifierShape` (ou un jumeau `ActivationDiscountShape`, si le namer unique ne peut pas
   porter une capacité sans casser son contrat) lit le `cost_modifier` d'une capacité activée dont
   le montant est un `count × constante` ou une constante conditionnelle, avec les lecteurs de la
   101 et de la 84 — **rien de nouveau n'est lu, seule la PLACE du nœud change** (une remise sur la
   capacité qui la porte, 356.4.a « *by the card being played* ») ;
2. **⚖️ n°1 — où la remise se calcule** : **option A (recommandée)** — dans `totalForAbility()`, à
   l'étape 3 (403), relue à CHAQUE question par le même site : l'offre (`RiftboundActivations`), le
   paiement (`RiftboundActivateAction`), l'Equip d'un Weaponmaster (821.1.c.6) et l'attente `pay`
   qui publie le reste dû — « *trois lecteurs veulent le même nombre* » (`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost`), et une source qui meurt entre l'offre et le paiement fait **remonter** le prix ; plancher
   de la 356.6 ; **option B** — la calculer dans l'offre seulement : le paiement refuserait ce que
   l'offre a promis.
3. Tests : Grumpy Rockbear coûte `[12] − runes` (à 8 runes, `[4]` ; à 12, `[0]` — 356.6) ; Bashful
   Bloom baisse d'un par `[Temporary]` ami ET remonte quand l'un meurt entre l'offre et le paiement ;
   Baccai Sandspinner vaut `[2]` à 4 runes et `[5]` à 5 ; un Weaponmaster paie le même nombre.

### T2 — la remise lue sur la CIBLE (Hextech Gauntlets)

4. **⚖️ n°2 — un montant qui dépend du choix de l'étape 2** : **option A (recommandée)** — le patron
   du surcoût de `[Deflect]` (809.1.c, task-52) **à l'envers** : l'offre teste qu'AU MOINS une cible
   légale rend le coût payable (402.3, une offre doit être vraie — le plafond est la Might la plus
   haute parmi les unités contrôlées), la cible est désignée à l'étape 2 (`SuspensionStage::Target`),
   et le Total Cost de l'étape 3 lit `DerivedStat::might` sur la cible **retenue** ; le siège CPU
   achève son paiement comme pour un Deflect ; `pay.detail` sert le reste-à-payer après la remise ;
   **option B** — hors périmètre pour cette carte : une seule, mais c'est la seule remise du corpus
   dont la 402.2 précède le 403, et l'écrire est ce qui prouve l'ordre des étapes.
5. Tests : Gauntlets sur une unité à 3 Might coûte `[0][A]`, sur une unité à 1 coûte `[2][A]`, n'est
   pas offerte sans unité, et une unité qui perd de la Might entre l'offre et le paiement fait
   remonter le prix (758.1 pour la cible, 358.2 pour le prix).

### Documentation et mesure

6. Coverage avant/après, somme close des 7 (chaque second obstacle nommé — Baccai Sandspinner et
   Grumpy Rockbear ont un `[Empowered]` `[Deflect]`, entré par la 91), la paire CPU retenue avant/
   après, Lux/Garen identique ; ce dossier ; `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost` (« *il a DEUX
   appelants* » gagne les remises d'activation : une phrase au présent) ; `task-63` : rien (le
   récit reste) ; `make rules-index` ; `make measures-index`.

## Hors périmètre — nommé

- **une remise d'activation posée par une AUTRE carte** (356.4.a, « *any other card or effect* ») :
  aucun occupant au corpus sous ce refus — `static:cost_modifier:*` vise des cartes JOUÉES et est
  déjà lu par la 59 ;
- **`static:cost_modifier:appliesTo:optional_additional_costs_paid`** (3), **`:condition:
  existence`** (3), **`:countedBy:event_count`** (2), **`additional_cost:optional:kill:
  cost_modifier`** (2) : des remises de cartes JOUÉES à condition ou compte, chantier de la 59,
  pas de celui-ci ;
- **le coût optionnel COMPOSITE** (réserve (e) de la 102, 5 cartes) ;
- tout JS/CSS.

---

## Livrée — 2026-09-13, deux tranches, deux commits

**Les deux ⚖️ ont été confirmés par Raulnet (options A) avant le lancement, et le second a été
REFUSÉ PAR LA MESURE** (voir `## Mesures`, « Le plafond rendait l'offre fausse »).

| Tranche | Ce qui est écrit |
|---|---|
| **T1** | `ActivationDiscountShape` lit le `cost_modifier` d'une `activated` et refuse par son nom ; `CostResolver::totalForAbility()` gagne `$printedDiscount`, qui traverse `reaches()` — donc la condition (131.4) et le compte (« *for each …* ») sont relus **à chaque question**. `RiftboundActivation` porte la remise (fait de la CARTE) et `withCost()` pose le coût résolu (fait du PLATEAU), la stance de `#deux-temps` une troisième fois |
| **T2** | `ActivationDiscount` porte les **deux** formes ; `RiftboundActivationDiscount` chiffre la seconde avant qu'elle n'entre dans le Total Cost, le patron de `RiftboundDeflectCost` à l'envers. `equipDiscountOf()` la rend à la 821, qui la lit sur l'unité que la règle **nomme** (821.1.c.2) |

**Aucun schéma ne monte**, ni côté partie ni côté CardAst : une remise n'a aucune durée et n'expire
à aucune 317.2.c (`CostModifier` `#derive-jamais-stocke`), et une compilation reste une fonction
pure de (`cardId`, rang, choix figés).

### Quatre lecteurs, un seul calcul

`RiftboundActivations::onBoard()` (l'offre), `::pendingOn()` (le reste dû d'un item Pending),
`RiftboundPlayableCards::pendingCost()` (le `detail` de l'attente `pay`) et `WeaponmasterEquip`
demandent le même nombre au **même** site. Une remise vue par l'un et pas par l'autre offrirait un
geste que le paiement refuserait — `#jamais-deux-listes` posé sur un nombre.

## Mesures

<a id="mesures"></a>

### Couverture — `make effects-coverage`

| Moment | jouables avec effet | exécutables sans effet | refusées | inertes |
|---|---|---|---|---|
| avant (main `e03ef094`) | 76 | 429 | 675 | 4 |
| après T1 | 76 | 435 | 669 | 4 |
| après T2 | **76** | **436** | **668** | **4** |

`make test` : **3 029 tests / 56 588 assertions** avant, **3 049 / 56 631** après (19 tests neufs,
un test de refus scindé en deux). `make stan`, `make cs`, `make test-suites-check` propres.

### La somme close des SEPT cartes

`unsupported_ability:activated:cost_modifier` comptait **7 cartes, 7 « seul obstacle »**. La ligne a
disparu du backlog ; voici où chacune est allée.

| Carte | Forme du montant | Issue |
|---|---|---|
| `ven-001-166` — Baccai Sandspinner (`Rhaast, Darkin Scythe`) | `[3]` si ≤ 4 runes | **entre** (T1) |
| `unl-189-219` — Bashful Bloom | `[1]` × unités amies à `[Temporary]` | **entre** (T1) |
| `unl-230-219` — Bashful Bloom | idem | **entre** (T1) |
| `unl-230-star-219` — Bashful Bloom | idem | **entre** (T1) |
| `ven-032-166` — Frostcoat Mother | `[1]` × runes contrôlées | **entre** (T1) |
| `ven-050-166` — Grumpy Rockbear | `[1]` × runes contrôlées | **entre** (T1) |
| `unl-188-219` — Hextech Gauntlets | la Might de l'unité choisie | **entre** (T2) |

**Sept sur sept.** Aucune n'a de second obstacle, ce que la disparition de la ligne du backlog
mesure : la famille ne compte plus aucune carte au plafond.

**Ce qui reste refusé porte son nom, et n'a AUCUN occupant au corpus** :
`activated:cost_modifier:several` (deux remises sur une même capacité),
`:appliesTo:{portée}`, `:appliesTo:filter`, `:appliesTo:keyword`, `:ordinal`,
`:linked_cost_binding`, `:duration`, `:reduction:choice`, `:direction:{x}`, `:amount:{forme}`,
`:amount:resource:{x}`, `:minimum:{x}`, `:countedBy:{forme}`, `:condition:{forme}`.

### Trois cartes entrent SANS être jouables, et trois autres avec

`RiftboundPlayableCardsTest` `#deux-listes` : `ven-001-166`, `ven-032-166` et `ven-050-166` entrent
dans les **deux** listes (elles ne ciblent rien), `unl-188-219` aussi — un `[Equip]` désigne une
unité amie, et le balayage à plateau vide en a une. Les **trois `Bashful Bloom`** n'entrent dans
aucune : leur coût demande un Power d'un domaine que le balayage n'a pas (164.2.b,
`#liste-jouable-plateau`), ce qui est le motif d'absence le plus fréquent de cette liste.

### Deux comptes datés remesurés

| Garde | avant | après | ce qui a bougé |
|---|---|---|---|
| `RiftboundUseRestrictionTest` — `[Empower]` offrables | 41 / 50 | **44 / 50** | les trois unités entrent par leur COÛT, avant d'atteindre leur `[Empowered]` |
| `WeaponmasterEquipTest` — coûts d'`[Equip]` lisibles | 37 / 40 | **38 / 40** | `Hextech Gauntlets` cesse d'être illisible ; les deux autres refus (un coût non standard, un coût en XP) ne bougent pas |

**Et `RiftboundPlayableCardsTest::test_the_empower_handler_is_written_and_unreachable_from_the_corpus`
a été renommé** : `Rhaast, Darkin Scythe` était sa dernière refusée, et elle l'était sur ce
`costModifier`. Le handler `empower` est **atteignable** et le test le dit désormais au présent.

<a id="le-plafond-rendait-loffre-fausse"></a>
### Le plafond rendait l'offre FAUSSE — écart au ⚖️ n°2, trouvé par la paire CPU

Le ⚖️ n°2 (confirmé option A) écrivait « *le plafond est la Might la plus haute parmi les unités
contrôlées* ». Implémenté tel quel, il a fait **lever 30 parties sur 30** :

```
Rule 444: seat 0 is a CPU seat and left a Pending Chain Item nothing can pay.
```

Le motif est celui que `RiftboundAdvanceSession` `#et-il-leve-encore` écrit depuis le ⚖️ n°2 de la
task-42 : *une liste de paiement vide dit qu'aucune source ne peut plus payer, ce que l'offre de
cibles refuse d'énumérer*. Le plafond répond à la 402.3 (« un jeu de choix légal existe ») et **pas**
à « une offre doit être vraie » : la politique désigne ensuite la **première** candidate légale
(`first_legal_target`), pas la plus forte.

**Ce qui est écrit à la place** : l'offre chiffre la remise que **toute** candidate garantit — la
Might la plus BASSE. Pour un SURCOÛT, le `[Deflect]` tient l'invariant en retirant la cible trop
chère (`DeflectBudget` `#pourquoi`) ; pour une REMISE, la lecture la plus basse le tient **sans
retirer aucune candidate**, une remise ne faisant que baisser un prix. Le moteur offre moins que la
règle, le côté sûr (la stance de l'[ADR 0006](../adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md)).
Une fois l'item posé, c'est la cible **retenue** qui est lue : le prix payé est toujours le bon.

<a id="cpu-106"></a>
### Les deux paires CPU contre CPU, 30 parties, graines 1..30

| Paire | avant | après | gels |
|---|---|---|---|
| `Lux Proving Grounds` / `Garen Proving Grounds` (référence) | 14-16, **17 040 pas**, 30/30 | 14-16, **17 040 pas**, 30/30 | 0 |
| `Vi Champion Deck` / `Zed Champion Deck` | 22-8, **12 259 pas**, 30/30 | **23-7**, **12 640 pas**, 30/30 | 0 |

**La référence est identique au pas près**, ce qui était attendu : aucune des deux listes ne porte
une des sept cartes.

**La seconde paire JOUE l'entrante**, et c'est ce que la règle du plan 15 demandait : `Vi Champion
Deck` porte `Hextech Gauntlets`, activée **96 fois** sur les 30 parties (`session_decisions`,
`action_id LIKE 'activate:%'`), pour **96 `attach` résolus**. L'effet `attach` n'apparaissait pas du
tout dans la mesure d'avant. Les autres écarts suivent : +381 pas, +34 choix de cible, +79
résolutions, et une victoire qui bascule.

**Aucune des six autres cartes n'est dans une des 37 listes** (`grep -l` sur
`Resources/Decks/*.txt`), donc elles ne sont mesurables qu'au banc — ce que fait
`RiftboundActivationDiscountTest`, sur les cartes réelles du corpus et des plateaux montés à la main.

## Journal des .agent

`src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost` gagne `#la-remise-imprimee-sur-une-activation` : ce que
`totalForAbility()` lit désormais, la seconde forme lue sur la cible, et le nom des refus restants.
Rien d'autre ne bouge — aucun schéma, aucune route, aucun genre d'attente.

## Hors périmètre — tenu

Les quatre familles de `static:cost_modifier:*` (chantier de la task-59), le coût optionnel
composite, et tout JS/CSS.
