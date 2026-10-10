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

## Livrée

Worktree `agent-task-219` (branche `worktree-agent-task-219`), **opus-moteur**, 2026-10-10, sur `main` `6d6757ff`.
**Six des sept impressions entrent** (quatre textes sur cinq) : RAD **25 · 104 · 48 → 25 · 110 · 42**, global 258 / 1061 / 48 →
**258 / 1067 / 42** ([`#couverture-219`](#couverture-219)). `Chronobreak` garde son refus, avec son coût relu pour la 220
([écart n°1](#ecarts-219)). **Aucun schéma ne monte** — ni l'état (1.98), ni le CardAst (2.185) : aucun ADR (le prochain
reste **0144**, le prochain schéma d'état **1.99**, le prochain CardAst **2.186**). Aucun ⚖️.

- **T1 — la forme remisée déclarée** (`a62ab6b8`, `0f817aa3`). `Orianna, Mechanical Marvel` ×2 : la remise « *you may pay
  [1][A] less* » se lit OFFERTE (`CostModifier::$offered`, `CostModifierShape` `#une-remise-offerte`), ouvre la forme
  `play:{id}:…:discount@{source}` (`AdditionalCost::Discount`, `RiftboundPlayableCards` `#une-remise-offerte`), s'applique avec
  les autres remises à la seule carte qui l'a déclarée (`CostResolver` `#la-remise-declaree`) et note son usage au registre du
  tour à la finalisation (`TurnLedger` `#les-capacites-utilisees`, 383.3.e, 420.4.b). `Starry-Eyed Songstress` ×2 : la
  grammaire lit le coût additionnel optionnel offert à un sort (`PlayCostAbilityParser::parseOfferedReducingCost()`, nœuds
  existants), le moteur la même forme remisée qui se PAIE (`AdditionalCostShape` `#une-remise-qui-se-paie`) — la source
  s'épuise à la finalisation, trois unités amies prêtes se désignent à l'arrêt de coût (`ActivationExhaust::$amount`). L'aveu
  CPU : `TakesOfferedDiscount` (`Game/Decision/MainPhase/`, `#aveu`), `decided_by` suffixé `+takes_offered_discount`.
- **T2 — deux formes d'une activée** (`a62ab6b8`). `Blade of the Exile` : « *[A] or exhaust a friendly unit* » se compile en
  une `ActivationCosts` par forme (`RiftboundEffectCompiler` `#deux-formes`), offertes une par une
  (`activate:{id}:{rang}@{forme}`, `RiftboundTurnActions` `#la-forme-dun-cout`), la forme gardée sur l'item
  (`ChainItem::COST_FORM`, `#la-forme-du-cout`) et relue par `RiftboundActivation::forItem()` aux quatre lecteurs d'un item.
- **T3 — un lot par joueur** (`a62ab6b8`). `Mechanical Bandit` : la grammaire lit « *If you revealed a card with the lowest
  Energy cost* » comme une comparaison de deux agrégats dans le lot révélé (`InEffectConditionParser::tryParseRevealedLowestCost()`,
  nœuds existants) ; trois nœuds font un pas, `EachPlayerRevealsInstruction` (`#un-lot-par-joueur`) : chaque joueur révèle le
  dessus de SON deck dans l'ordre du tour, le contrôleur pioche la sienne si elle porte le coût imprimé le plus bas (206, une
  égalité compte), le reste est recyclé par chaque propriétaire (417.1.c).
- **T4 — la mesure** ([`#mesures`](#mesures)) et **T5 — la documentation** (ce dossier, `plateau.md`
  `#une-seconde-forme-du-geste-de-jeu`, trois ancres moteur, le [reliquat à jour](#reliquat-219)).

Les parties scénarisées : `RadianceRemainderOfferedFormsTest` (9 — Orianna offerte à un gear tant qu'elle est à un Battlefield,
payée remisée et notée une fois par tour, la forme nue qui ne dépense rien ; Blade et ses deux formes, l'identifiant, l'Equip
non offert ; Songstress offerte payable seulement, payée par trois désignations et sa source épuisée),
`RadianceRemainderEachPlayerLotTest` (4 — un pas, le plus bas pioché, l'égalité, rien pioché et tout recyclé),
`TakesOfferedDiscountTest` (2).

<a id="ecarts-219"></a>
### Écarts au cadrage, nommés

1. **`Chronobreak` n'entre pas** — refus inchangé `unsupported_node` · `unresolved`. Son coût, relu sur la grammaire et le moteur
   de cette task : (a) la grammaire ne lit ni « *As an additional cost to play this, pay any amount of Power* » (le
   `CostClauseParser` ne sait « *any amount of* » que suivi d'un SYMBOLE, et le marqueur de tête n'admet pas « *pay* » sans
   « *you may* ») ni la seconde phrase — « *Banish that many units you control* » (un compte qui est le X du coût), « *then for
   each, its owner plays that unit back to the same location or to their base, ignoring its cost* » (un `for_each` dont le
   joueur est le PROPRIÉTAIRE, deux destinations), « *(You choose the order.)* » — : trois formes neuves, donc CardAst 2.186 ;
   (b) le moteur : X décidé à l'étape 2 et payé à l'étape 4 (une clef de `choices`, sans schéma si la stance de
   `AdditionalCost` `#declare-jamais-derive` tient), borné par la 355.16 et le Rune Pool ; un Banish de X désigné à la
   résolution ; un `ForEachInstruction` ordonné par le contrôleur ; un `LimitedPlay` par le propriétaire vers
   `LimitedPlayDestination::BoundOrigin` ou sa Base ; un aveu CPU pour X. Au reliquat, pour la 220.
2. **`Blade of the Exile` entre « sans effet » et son `[Equip]` n'est toujours pas offert** : son Effect Text (`[Ganking]`
   accordé au porteur, 136.2.c / 718.3) n'est appliqué par aucun lecteur, et l'offre écarte l'Equip d'une carte dont l'Effect
   Text n'est pas honoré (`RiftboundEffectCompiler` `#effect-text-honore`) — la stance de `sfd-133-221` et des six autres
   Equipment à mot-clef d'Effect Text. Les deux formes sont compilées, servies et relues (testées sur la capacité compilée) ; elles
   seront offertes le jour où un Effect Text à mot-clef sera honoré. **Le schéma ne monte pas** pour la forme retenue : c'est une
   clef de `choices` (`ChainItem::COST_FORM`), opaque par contrat — la stance des `target:{n}`.
3. **Aucun schéma, aucun ADR** (le cadrage annonçait 1.99 et l'ADR 0144 « probables ») : la forme d'un coût d'activation et la
   remise déclarée sont des clefs de `choices` (355.15), l'usage d'une remise « une fois par tour » réemploie
   `TurnLedger::$usedAbilities` (1.69), et la grammaire n'a gagné aucun champ (Songstress : `additional_cost` avec `appliesTo`
   et une conséquence `cost_modifier` ; Bandit : `comparison` de deux `stat_ref` agrégés `fromAmong` le lot).
4. **`Mechanical Bandit` entre « sans effet », pas « avec effet »** : la mesure ne compte « avec effet » qu'un effet de sort ou
   de mode ; une déclenchée exécutable compte « sans effet », comme `Zero Point Inflection` à la 218.
5. **« Au plus un coût déclaré par pose » vaut pour la remise** (`RiftboundPlayableCard` `#au-plus-un`) : une remise déclarée ne
   se combine ni avec un `[Accelerate]` ni avec un coût de carte, et une seule source est retenue par forme quand deux en
   offriraient une (la première du balayage) — moins que la carte, aucun occupant mesuré.
6. **L'aveu CPU vit dans la vue de la Main Phase, pas dans une politique** : la Main Phase n'a qu'un genre d'attente
   (`FirstPlayThenFirstMovePolicy` `#never-activates`), donc « la forme remisée du même geste » est appliquée par
   `RiftboundAdvanceSession` après la politique, sur ce que la vue sert (`OfferedAction::$destination`, `$discounted`), et le
   journal le dit par `decided_by` = `{politique}+takes_offered_discount`. Pour `Songstress`, l'aveu épuise trois unités pour
   [2] — un aveu, jamais une stratégie.
7. **Trois numéros du cadrage se relisent** : 377.2.b dit la condition d'usage d'une ACTIVÉE (« *Use this ability only while* »)
   — la remise d'Orianna est une passive, lue par la 383.3.e (« *once each turn* ») et la 131.4 (sa condition) ; la 204.2.a
   n'existe pas comme règle distincte de la 204.2 dans le sens cité (elle dit « *must be paid to finalize* ») ; la 818.1.c.3 dit
   que les coûts d'Equip peuvent MÊLER ressources et non-ressources, pas « *or* » — l'alternative est la lecture de la carte.
   Relus aussi : 206, 356.2.b.1, 356.4.a, 356.4.f, 357.2, 383.3.e.1, 414.1.a, 415.4, 417.1.c, 420.4.b, 425.1, 425.1.a.2.
8. **Les témoins changent** : `RiftboundPlayableCardsTest` (deux listes : +`rad-068-167`, +`rad-068a-167`),
   `RadianceRanks111To144Test` (Bandit passe de REFUSED à ENTERED), `RadianceGrantsAndPricesTest` (le refus d'Orianna devient
   son entrée), `HeimerdingerBorrowedAbilitiesTest` (`parseActivate()` rend la clef `form`).
9. **Le nombre de formes offertes par geste n'est pas remesuré sur des parties** : aucune liste ne porte l'une des sept
   impressions (`grep -il` vide sur `Resources/Decks/*.txt` et `tests/js/e2e/scenarios/`), et la paire mesurée est identique
   graine par graine — le compte des listes ne peut pas bouger. Sur les cartes de la task : un gear +1 forme sous `Orianna` à un
   Battlefield (jusqu'à son usage du tour), un sort +1 forme sous `Songstress` payable, `Blade` 2 formes d'activation.
10. **Zéro ligne de JS** ; les nouvelles formes du geste sont consignées dans `plateau.md` `#une-seconde-forme-du-geste-de-jeu`.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-219"></a>
### Le relevé d'entrée (main `6d6757ff`)

Couverture 258 / 1 061 / 48 ; RAD 25 · 104 · 48 ; cinq Sets à zéro refusée ; `make ast-report` 32 diagnostics / 5
`_unparsedContext` ; `report-gaps` 42 cas. Les sept impressions avaient le refus que le tableau du fait leur donne, mot pour
mot. Aucune liste de `Resources/Decks/*.txt` ni aucun scénario e2e ne les porte.

<a id="couverture-219"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 258 / 1 061 / 48 | **258 / 1 067 / 42** |
| RAD | 25 · 104 · 48 | **25 · 110 · 42** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

| Carte | avant | après |
|---|---|---|
| `Orianna, Mechanical Marvel` rad-068-167, rad-068a-167 | refusées — `unsupported_ability` · `static:cost_modifier:optional` | sans effet |
| `Mechanical Bandit` rad-111-167 | refusée — `unsupported_field` · `reveal.target:zone:owner:target_binding` | sans effet |
| `Blade of the Exile` rad-150-167 | refusée — `unsupported_ability` · `activated_cost:cost_choice:not_resources` | sans effet (Equip non offert, [écart n°2](#ecarts-219)) |
| `Starry-Eyed Songstress` rad-151-167, rad-174-167 | refusées — `unsupported_ability` · `unresolved` | sans effet |
| `Chronobreak` rad-140-167 | refusée — `unsupported_node` · `unresolved` | inchangée |

Rien d'autre ne bouge.

<a id="ast-219"></a>
### La grammaire — `make ast-report` et le diff de corpus

`report-unresolved` **32 → 29** diagnostics, `report-unparsed` **5 → 5** nœuds, `report-gaps` **42 → 39** cas. Le diff de
corpus (identifiants de liaison canonisés) est **trois artefacts**, exactement les visés (rad-111, rad-151, rad-174) ; la
liaison `additional_cost_card_N` n'est pas tirée pour Songstress (rien n'y renvoie), donc `Dragon Roost` garde la sienne.

<a id="cpu-219"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |

**L'écart est nul** : taps, choix de cible, choix 423.1.a et résolutions identiques (5 441 / 506 / 0 / 1 037), table des
effets résolus identique. **0 gel sur 60 parties** (« Terminées 30/30 », « sans gagnant : 0 »). Durée 378,9 s → 406,4 s : le
« après » tournait en même temps que `make test` (même conteneur) — une mesure de durée, pas de comportement.
`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne, 0 refusé.

<a id="gardes-219"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 444 tests, OK** après la correction des deux témoins (`CleanupTimingTest`, `RadianceRanks145To181Test`) ; 3 notices PHPUnit, les mêmes qu'à la base — +15 |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 444 = somme des suites) |
| `make db-e2e` | vert (`js-e2e` laissé au merge) |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` | verts |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |

<a id="reliquat-219"></a>
## Le reliquat à jour — 3 noms, 4 impressions

| Carte(s) | Refus | Coût (où il est écrit) | Task |
|---|---|---|---|
| `Chronobreak` rad-140-167 | `unresolved` | la grammaire du coût « *pay any amount of Power* » et du `for_each` par propriétaire ; X à l'étape 2, un Banish de X, un `ForEach` ordonné, deux destinations, un aveu CPU ([écart n°1](#ecarts-219)) | 220 |
| `Lady of Clockwork` rad-145, rad-171 | `unresolved` | « *becomes a unit gear* », un type posé, une durée liée au choix suivant ([214, écart n°1](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | 220 |
| `Neeko, Blending In` rad-167 | `static:condition:unresolved` | trois légendes déclarées à la construction — le format de liste ([214, écart n°5](task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#ecarts-214)) | **221**, task dédiée, non planifiée — décision Raulnet du 2026-10-10 (« *On peut refuser Neeko pour le moment, on crée une task dédiée* ») |

Les 38 autres refus de RAD sont les 30 noms à mot-clef neuf de la 217.

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md` — `#une-remise-declaree`.
- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` — `#un-cout-a-deux-formes`.
- `src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md` — `#un-lot-par-joueur`.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#une-seconde-forme-du-geste-de-jeu` (la forme remisée, les formes d'activation).
- `MOTEUR_INDEX.md`, `.agent/mesures.md` et `docs/rules-citations.md` régénérés ; aucun ADR, aucune ligne de la table des
  versions (le schéma ne monte pas).
