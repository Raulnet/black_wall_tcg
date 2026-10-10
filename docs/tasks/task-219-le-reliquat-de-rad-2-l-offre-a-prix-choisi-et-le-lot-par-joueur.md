# Task 219 — Le reliquat de RAD (2/3) : l'offre à prix choisi, et le lot par joueur

**Cadrée le 2026-10-10**, sur le reliquat que la 218 a rendu
([`#reliquat-218`](task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#reliquat-218), `main` `a02248d2` :
258 / 1061 / 48, **RAD 25 · 104 · 48**, les cinq Sets publiés à 0 refusée). Deuxième des trois tasks de reliquat de
Radiance ([le découpage](task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md)), **groupes 1 et 4** du
cadrage d'entrée de la 215
([`#entree-reliquat`](task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#entree-reliquat)),
plus `Chronobreak` que la 218 lui a passé (son X est une forme de l'offre). Part au merge de la 218. Numérotation
**RUP5** partout (relue au `grep -nE "^NNN\."`). Règles inchangées : code générique (écrit pour X), relevé d'entrée
refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu (la
mécanique dans `Game/`, l'aveu CPU dans `Game/Decision/`), zéro ligne de JS — **tout ce qui change la forme du geste de
jeu a une remontée d'écran** (`plateau.md#une-seconde-forme-du-geste-de-jeu`, 193 / 206), à consigner et non à coder —,
`riftbound:playbook:derive` rejoué en T5.

**Une correction au cadrage d'entrée de la 215** : `Dragon Roost` (VEN 157) y figurait comme ouverte ; elle est entrée
avec la [206](task-206-les-couts-offerts-hors-de-la-carte-jouee.md#livree) (`AdditionalCost::Offered`, le coût qu'un
lieu offre à tout joueur), et VEN est à zéro depuis. Elle n'est pas ici — mais **son site est le point de départ** de
cette task : l'offre sait déjà porter une forme venue d'ailleurs (`FormProvenance`, schéma 1.92) et un coût additionnel
qu'une AUTRE carte offre.

## Le fait — RELEVÉ (main `a02248d2` ; à refaire au lancement)

| Carte | Rang | Refus | Laissée par | Coût nommé |
|---|---|---|---|---|
| Orianna, Mechanical Marvel ×2 | 68, 68★ | `unsupported_ability` · `static:cost_modifier:optional` | [211, écart n°1](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211) | une seconde forme de l'offre au prix remisé (le geste d'`AlternatePlayCost::OpenedThisTurn`), l'usage noté au registre du tour, un aveu CPU |
| Starry-Eyed Songstress ×2 | 151, 174 | `unsupported_ability` · `unresolved` | [214, écart n°3](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214) | la grammaire d'un coût additionnel OPTIONNEL ouvert par une passive sur d'AUTRES cartes ; une seconde forme remisée dont le paiement désigne la source et trois unités à épuiser ; un aveu CPU |
| Blade of the Exile | 150 | `unsupported_ability` · `activated_cost:cost_choice:not_resources` | [214, écart n°2](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214) | une offre à DEUX formes de la même activée ; l'arrêt de coût qui désigne l'unité à épuiser retient la forme (schéma) ; le CPU la choisit |
| Mechanical Bandit | 111 | `unsupported_field` · `reveal.target:zone:owner:target_binding` | [213, écart n°4](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213) | un Reveal par CHAQUE joueur de son deck, une comparaison DANS le lot, un Draw du contrôleur, le Recycle chez chaque propriétaire |
| Chronobreak | 140 | `unsupported_node` · `unresolved` | [218, écart n°1](task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#ecarts-218) | un coût additionnel à montant LIBRE porté par l'item (schéma), un Banish de X, un `ForEach` ordonné, un jeu par le propriétaire vers deux destinations |

Cinq textes, sept impressions. Aucune liste de référence n'en joue une (la 218 : `grep` vide sur `Resources/Decks/*.txt`
et `tests/js/e2e/scenarios/`) — à confirmer au lancement ; les paires CPU sont attendues identiques.

> **Orianna, Mechanical Marvel** — *Once each turn, while I'm at a battlefield, you may pay [1][A] less to play a gear.*
>
> **Starry-Eyed Songstress** — *As an additional cost to play a spell, you may exhaust me and three friendly units to
> reduce the cost of that spell by [2].*
>
> **Blade of the Exile** — *[Equip] — [A] or exhaust a friendly unit. (Pay the cost: Attach this to a unit you control.)
> / [Ganking]*
>
> **Mechanical Bandit** — *At the start of your Beginning Phase, each player reveals the top card of their Main Deck. If
> you revealed a card with the lowest Energy cost, draw it. Recycle the rest.*
>
> **Chronobreak** — *As an additional cost to play this, pay any amount of Power. / Banish that many units you control,
> then for each, its owner plays that unit back to the same location or to their base, ignoring its cost. (You choose
> the order.)*

## 1. Une seconde forme de l'offre, au prix que le joueur choisit (groupe 1) — 356.2, 356.4, 356.4.a, 204.2, 383.3.e, 377.2.b, 818.1.c.3

**Un manque, trois cartes.** L'offre sait porter une forme venue d'ailleurs (206 : `FormProvenance`, la provenance en
queue d'identifiant `@`, vérifiée à l'étape 2 — `PlayCard` `#la-provenance`) et un coût qu'une autre carte offre
(`AdditionalCostShape::offeredOf()` `#le-cout-dun-autre`, `OfferedAdditionalCost`, `AdditionalCost::Offered` — Dragon
Roost) ; elle sait ouvrir une seconde forme de la même instance sous une condition du tour (`OpenedAlternateCost`,
`play:{id}@turn`, `RiftboundPlayableCards` `#une-forme-ouverte-par-le-tour` — Jhin). Ce qu'elle ne sait pas : **une
forme REMISÉE qui est un choix du joueur** — payer moins, à un prix qui n'est pas de l'Energy (un usage par tour, des
unités à épuiser) — et, pour une activée, **deux formes du même coût**. Écrire une fois : une forme de l'offre portée par
une passive (Orianna, Songstress) ou par un coût à alternatives (Blade), que le joueur **déclare** à l'étape 2
(`#au-plus-un` : au plus un coût déclaré par pose — relire si une remise déclarée compte comme un coût), que l'étape 4
paie dans sa forme (356.2 pour un coût additionnel, 356.4.a pour une remise « *by any other card* »), et que le CPU
choisit par un aveu nommé dans `Game/Decision/` (ADR 0065 : jamais une stratégie, une politique par genre d'attente).

- **Orianna** (356.4.a, 383.3.e, 377.2.b) : la grammaire la lit entière (CardAst 2.180 : `useRestriction: once_per_turn`,
  `optional: true`, « *while I'm at a battlefield* »). Le refus `#une-remise-offerte` dit qu'une remise ordinaire
  l'appliquerait à chaque gear sans choix — plus que la carte. La forme : `play:{gear}@{orianna}` au prix remisé, offerte
  tant qu'Orianna est à un Battlefield et que le registre du tour ne note pas d'usage (`TurnLedger`
  `#les-capacites-utilisees`, clefé par la source — la 383.3.e lue sur une passive, comme la 211 l'a écrit) ; l'usage
  noté à la **finalisation** (420.4.b), pas à la déclaration. Deux impressions.
- **Starry-Eyed Songstress** (204.2, 204.2.a, 356.2, 356.4) : d'abord la grammaire — « *As an additional cost to play a
  spell, you may exhaust me and three friendly units to reduce the cost of that spell by [2]* » est un coût additionnel
  optionnel qu'une passive de la Legend Zone offre à d'AUTRES cartes (le sujet « *a spell* », le `you may`, la conséquence
  `reduce`) : un nœud que le CardAst doit porter (2.186 probable). Puis la forme `play:{spell}@{songstress}` : le coût
  déclaré désigne la source et **trois unités amies** à épuiser (l'arrêt de coût de `ActivationExhaust`, qui exclut la
  source de la population — la stance de Riven, 213 ; ici la source S'épuise AUSSI, « *exhaust me and* » : relire), et
  la remise de [2] s'applique à l'étape 3 parce que le coût est déclaré. Sans limite par tour. Deux impressions.
- **Blade of the Exile** (818.1.c, 818.1.c.3) : la grammaire la lit (CardAst 2.183, `cost_choice` dans `[Equip]`). Une
  activée à **deux formes** : `activate:{instance}:{index}` gagne une forme (`@rune` / `@exhaust`), et l'arrêt de coût
  qui désigne l'unité à épuiser retient la forme choisie — un payload sur l'arrêt (schéma **1.99** si rien ne le porte
  déjà : relire `ActivationCosts::componentDueAt()` et la composante dérivée du `remaining`, 213 écart n°9, avant
  d'écrire une clef). L'unité épuisée n'est pas l'unité équipée (deux désignations : 818.1.c.3 pour le coût, 435 pour
  l'attache).

**L'aveu CPU** — une politique par genre, dans `Game/Decision/` : « la forme remisée si elle est offerte » est un aveu
nommé et suffisant (le `deck_plan` ne lit pas la remise). Le journal le dit (`decided_by`).

## 2. Un coût à montant libre, et ce qu'il commande (Chronobreak) — 204.2, 355.16, 428, 412.1, 420

Quatre morceaux, relus par la 218 : (a) « *pay any amount of Power* » comme **coût additionnel** — la porte « *pay any
amount* » n'existe qu'en RÉSOLUTION (`RiftboundEffectCompiler` `#pay-any-amount`, `CostGatedInstruction::$chosenAmount`,
Bullet Time), et la payer là ferait d'un sort contré un sort gratuit : X se décide à l'étape 2 et se paie à l'étape 4,
**porté par l'item** (schéma **1.99**), borné par la 355.16 (pas plus d'unités que de bannissables) et par le Rune Pool ;
(b) « *Banish that many units you control* » : une désignation dont le compte EST X (428) ; (c) un `ForEachInstruction`
**ordonné par le contrôleur** (« *You choose the order* » — relever ce que `ForEachInstruction` sait de l'ordre) ;
(d) chaque tour : le **propriétaire** joue l'unité depuis le Bannissement (412.1, 420 — `LimitedPlay::$byOwner`,
`CardInstance::$playableFromBanishmentBy`, 212) vers **deux destinations au choix** (`LimitedPlayDestination::BoundOrigin`
pour « *the same location* », ou sa Base), « *ignoring its cost* ». Le CPU : X dans `Game/Decision/` — un aveu nommé
(`X = 0`, ou le plus grand payable), jamais une stratégie.

## 3. Un lot par joueur (groupe 4 : Mechanical Bandit) — 425.1, 425.2, 206, 414.1, 417.1.c

« *each player reveals the top card of their Main Deck* » : un Reveal par CHAQUE joueur de SON deck — le lot de
`Drakehound` (`PoolCandidates` `#le-lot`, le dessus du Main Deck dans l'ordre du regard) ouvert à chaque siège, et non
au seul contrôleur ; puis une **comparaison DANS le lot** (« *the lowest Energy cost* », 206 : le coût imprimé — une
égalité compte, « *a card with the lowest* » est vrai des deux) ; « *draw it* » : le Draw de la carte du contrôleur
(414.1) ; « *Recycle the rest* » : chez chaque propriétaire (417.1.c, écrite pour ça). Le refus
`reveal.target:zone:owner:target_binding` dit que le Reveal ne sait pas le propriétaire d'un lot autre que le
contrôleur — écrire pour X : un lot par siège, comparé entre sièges. État inchangé (le lot se recompose).

## Ce qui existe (fichiers)

- la 206 : `FormProvenance` (`#trois-provenances`, `#verifiee-a-letape-2`), `AdditionalCostShape::offeredOf()`,
  `OfferedAdditionalCost`, `AdditionalCost::Offered`, `OpenedAlternateCost`, `AlternatePlayCost::OpenedThisTurn`,
  `RiftboundPlayableCards` (`#une-forme-ouverte-par-le-tour`, `#le-cout-dun-lieu`, `#les-combinaisons-de-repeat`),
  `RiftboundPlayableCard` (`#au-plus-un`), `ChainItem::$provenances`, `PlayCard` (`#la-provenance`) ;
- `CostModifierShape` (`#une-remise-offerte`, le refus d'Orianna), `CostModifier`, `CostResolver`, `TurnLedger`
  (`#les-capacites-utilisees`) ;
- `ActivationCosts` (`componentDueAt()`), `ActivationExhaust` (la source exclue), `ActivationRestriction`,
  `RiftboundActivations` ;
- `CostGatedInstruction` (`$chosenAmount`, `#pay-any-amount`), `ForEachInstruction`, `LimitedPlay` (`$byOwner`),
  `LimitedPlayDestination` (`BoundOrigin`), `CardInstance::$playableFromBanishmentBy`, `Banish` ;
- `PoolCandidates` (`#le-lot`), `Reveal`, `Draw`, `Recycle` ;
- `Game/Decision/` : les politiques par genre d'attente (ADR 0065, 0087) et leurs aveux.

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen « avant » graine par graine ; les listes et scénarios qui portent l'une des
  sept impressions ; **le nombre de formes offertes par geste** avant (la mesure de la 206).
- **T1** — la forme remisée déclarée par le joueur : Orianna, puis Songstress (grammaire d'abord) — n°1.
- **T2** — Blade of the Exile : deux formes d'une activée — n°1.
- **T3** — Chronobreak — n°2 ; Mechanical Bandit — n°3.
- **T4** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**) ; 0 gel ; le nombre de formes
  offertes après ; `make db-e2e` ; pas de `js-e2e`.
- **T5** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; la
  remontée d'écran de chaque nouvelle forme dans `plateau.md` ; le reliquat à jour pour la 220 ; ligne 1.99 de
  `database.md` si le schéma monte.

## Sortie attendue

−5 textes RAD (7 impressions) : **RAD 25 · 104 · 48 → ~27 · 109 · 41** si tout entre (Mechanical Bandit et Chronobreak
« avec effet » ; Orianna ×2, Songstress ×2 et Blade « sans effet »). Schéma d'état **1.99** probable (le X d'un coût libre
sur l'item ; la forme retenue par un arrêt de coût, si rien ne la porte) — un ADR (**0144**) ; CardAst **2.186** si la
grammaire gagne une forme (courant 2.185 ; Songstress le demande). Aucun ⚖️ : chaque carte suit une règle lue. Une carte
dont un morceau coûte plus que la task reste au reliquat avec son refus nommé et son coût relu pour la 220.
