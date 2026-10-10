# Task 214 — RAD, rangs 145 à 181 : de Lady of Clockwork à Yone, Blademaster

**Cadrée le 2026-10-10, cinquième du plan 32** ([le plan et sa population en
attente](task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#plan-32)), écrite sur le relevé que la 213 a
rendu ([`#releve-214`](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#releve-214)) : 18 noms /
23 impressions RAD au vocabulaire connu, dont les **huit battlefields de la 215** ; ici **les dix autres noms, quatorze
impressions**, y compris `Ntofo Strikes` que la réparation d'Elnuk Herd (213) a rendue à son refus. Numérotation
**RUP5** partout (relue au `grep -nE "^NNN\."` dans le document installé). Règles inchangées : ordre de collection, code
générique (écrit pour X), relevé d'entrée refait au lancement, une carte qui n'entre pas garde un refus nommé avec sa
raison et son coût et rejoint le reliquat (6 noms / 8 impressions après la 213), ADR 0065, zéro ligne de JS,
`riftbound:playbook:derive` rejoué en T5. Les 30 noms à mot-clef neuf attendent la 217.

## Le fait — RELEVÉ (main après la 213 ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Diagnostic CardAst | Listes |
|---|---|---|---|---|---|---|
| Lady of Clockwork | 145 (et 171) | légende | `unsupported_node` | `unresolved` | « *It becomes a unit gear with Might equal to its Energy cost until you choose another gear with me* » : feuille non reconnue | — |
| Pride of Nazumah | 147 (et 172) | légende | `unsupported_node` | `unresolved` | « *"I have [Assault] equal to my [Shield]"* » : accord non reconnu | — |
| Ntofo Strikes | 148 | sort | `unsupported_node` | `keyword_value:shield:not_self` | — (rendu à son refus par la 213) | — |
| Blade of the Exile | 150 | gear | `unsupported_ability` | `activated_cost:unresolved` | « *[Equip] — [C] or exhaust a friendly unit* » : un mot dans une suite de symboles | — |
| Starry-Eyed Songstress | 151 (et 174) | légende | `unsupported_ability` | `unresolved` | sujet de passive non reconnu (« *As an additional cost to play a spell, you may …* ») | — |
| Encore | 152 | sort | `targeting_effect` | `choose:filter:no_type` | — | — |
| Agony's Embrace | 153 (et 175) | légende | `unsupported_node` | `conditional:then:discard` | — (changé par la 212) | — |
| Last Caress | 154 | sort | `unsupported_node` | `unresolved` | deux feuilles non reconnues (« *can be played to any battlefield* », « *When you play it, [Buff] it* ») | — |
| Neeko, Blending In | 167 | unité | `unsupported_ability` | `static:condition:unresolved` | « *If Neeko is in your deck, choose 3 different legends …* » | — |
| Yone, Blademaster | 181 | unité | `trigger_subject_unknown` | `self/unrecorded` | — | Fiora Champion Deck |

Dix textes, quatorze impressions ; une liste de référence joue Yone (`fiora_champion_deck.txt`, à confirmer au `grep -l`).

## 1. Lady of Clockwork — « *At the start of your Main Phase, you may pay [1] to choose a friendly gear. It becomes a unit gear with Might equal to its Energy cost until you choose another gear with me.* » (149.3, 152.2, 479.2, 479.2.b, 206, 445, 383.3.a.3)

Un déclencheur au début de la Main Phase, un coût optionnel en résolution (445, la question de la 208), le choix d'un
gear ami, puis un **changement de type** (479.2 : la couche des traits — Type, Base Might ; 479.2.b : « *becomes* ») :
le gear devient **unité-gear** (149.3 / 152.2 : un Unit Gear est à la fois unité et gear, il reste à un Battlefield) avec
une Might égale à son coût d'Energy imprimé (206), **jusqu'au prochain choix par la même source** (une durée
« *until* » liée à un événement de la source — `DelayedWindow` connaît `until_consumed` ; ici l'effet actif porte la
source et tombe quand elle choisit de nouveau). Écrire pour X : « *becomes a <type>* » dans la couche des traits, et une
durée « jusqu'à ce que <la source> refasse <action> ». Deux impressions. Le texte le plus cher de la task : s'il ne tient
pas, refus nommé au reliquat.

## 2. Pride of Nazumah — « *[1], [exhaust]: Give a friendly unit "I have [Assault] equal to my [Shield]" this turn.* » (807.1.b, 814.1.b.2, 814.2, 433 — task-211)

Un **accord de texte** à une unité (la forme que la 213 a laissée pour Boy Who Shattered Time : `grant_ability` hors de
l'effet d'une carte — ici c'est l'effet d'une ACTIVÉE qui accorde une passive à une cible, pour le tour) dont le contenu
est un mot-clef **à valeur dérivée d'un autre mot-clef** (807.1.b : Assault X ; 814.1.b.2 : la Shield Value, sommée
814.2 — la 211 a écrit le Double d'un mot-clef à valeur ; ici c'est une valeur **lue** sur un autre mot-clef de l'objet,
à chaque lecture puisque le Shield peut bouger). Deux impressions.

## 3. Ntofo Strikes — « *[Action]. Give a friendly unit [Shield 2] this turn, then deal damage equal to its [Shield] to an enemy unit.* » (814.1.b, 814.2, 418, 206)

Un accord de mot-clef à valeur (814, `grant_keyword` avec `amount`, 211) puis des dégâts **égaux à la Shield Value d'une
liaison** (814.2 : la somme de toutes les instances — relire si « *its [Shield]* » lit 2 ou 2 + le Shield imprimé) : le
refus `keyword_value:shield:not_self` dit que le lecteur de valeur de mot-clef ne sait lire que la source. Écrire pour X :
la valeur d'un mot-clef lue sur une liaison (`DerivedAmount` sur un `keyword_value`).

## 4. Blade of the Exile — « *[Equip] — [C] or exhaust a friendly unit.* » (818.1, 818.1.b, 818.1.c, 415, 204)

Un `[Equip]` (818 ; l'attache existe, 204/435) dont le coût est **une alternative** : un Power **ou** épuiser une unité
amie (415 — le coût désigné, 146/213). La grammaire refuse « *a non-symbol token interrupting a symbol cost run* » : le
« *or* » entre un coût symbolique et un coût désigné. Écrire pour X : un coût d'activation à **formes alternatives**,
offert comme deux formes de la même activée (le geste des formes de l'offre, `AlternatePlayCost`, 206 — ici sur une
capacité).

## 5. Starry-Eyed Songstress — « *As an additional cost to play a spell, you may exhaust me and three friendly units to reduce the cost of that spell by [2].* » (204.2, 204.2.a, 356.4, 415)

Une passive de la **Legend Zone** qui ouvre un **coût additionnel OPTIONNEL sur d'autres cartes** (204.2 : « *as an
additional cost* » ; 356.4 : la remise qu'il achète) — épuiser la source **et trois unités amies** (un coût désigné à
quantité), pour −2 Energy sur le sort joué. L'offre doit présenter la forme remisée à côté de la forme pleine (la 211 a
nommé ce coût pour Orianna : « une seconde forme de l'offre au prix remisé » — ici sans limite par tour, donc **deux
des trois morceaux** seulement : la forme et l'aveu CPU qui la choisit, `Game/Decision/`). Deux impressions. Si Orianna
entre par le même mécanisme, le dire — mais ne pas l'écrire ici (reliquat).

## 6. Encore — « *Choose two — Deal 2 to a unit. / Play two 1 [M] Recruit unit tokens. / Give up to two units each +1 [M] this turn. / Look at the top 2 cards of your Main Deck, draw 1 and recycle the other.* » (355.3, 187.1, 418, 414, 417, 437)

Un **modal à deux modes parmi quatre** (355.3 : « *Choose two* » — les modes existent à un ; l'ordre d'exécution est
celui de l'impression) dont chaque mode est connu (Deal, jetons Recruit 187.1, +1 [M] à « *up to two units each* », un
regard sur deux avec draw 1 + recycle 1). Le refus `choose:filter:no_type` est celui de la 210 (Rally for War) sur un
`choose` sans type — ici c'est le choix des **modes**. Écrire pour X : « *Choose N* » modes.

## 7. Agony's Embrace — « *Once each turn, when you play a card from face down, draw 1. Then, if it's not your turn, discard 1.* » (383.3.e, 383.3.e.1, 811, 414, 423)

Un déclencheur « once each turn » (383.3.e.1, le registre du tour — 209) sur le jeu **depuis facedown** (811 ;
`was_played_from_facedown` de la 212, ici sur l'objet du fait et non sur la source), puis une conditionnelle « *if it's
not your turn* » (212) dont la branche est un Discard (423) — le refus `conditional:then:discard` dit que la branche
Discard sous conditionnelle n'est pas compilée. Deux impressions.

## 8. Last Caress — « *[Reaction]. The next unit you play this turn (even from face down) can be played to any battlefield. When you play it, [Buff] it.* » (391.2, 420, 359.2.c, 427, 811)

Deux retardées sur « la prochaine unité jouée ce tour » (391.2 ; `DelayedAbility`, 211) : une **permission de pose**
(420 / 359.2.c : une unité se pose à un lieu choisi — « *any battlefield* » lève la contrainte de lieu, y compris pour une
carte jouée depuis facedown, 811), et un déclencheur retardé « *When you play it, [Buff] it* » (427). La grammaire ne lit
ni l'une ni l'autre. Écrire pour X : une permission de pose retardée, et une retardée dont l'objet est l'unité jouée.

## 9. Neeko, Blending In — « *If Neeko is in your deck, choose 3 different legends in addition to your starting legend. / When you play me, choose one of those legends and add it to your Legend Zone while I'm on the board.* » (103.1, 107.4.d.1, 107.4.d.2)

**RUP5 l'écrit** : la 103.1 (« *Cards in a player's deck … may indicate additional choices to be made while building the
deck* ») fonde le choix de trois légendes **à la construction du deck**, et la 107.4.d.1-2 l'ajout d'une légende
non-Champion à la Legend Zone, retirable. Deux choses : (a) **où ces trois légendes se déclarent** — une liste
`Resources/Decks/*.txt` ne porte qu'un Champion Legend ; il faudrait une ligne de plus dans le format de liste et dans
`riftbound:decks:import`, ce qui est une décision de format ; (b) l'ajout à la Legend Zone **tant que Neeko est sur le
Board** (un effet actif lié à la présence de la source, retiré à son départ). **⚖️ tranché d'avance : le format de liste
ne change pas dans cette task** — Neeko garde un refus nommé (« trois légendes à déclarer à la construction ») et rejoint
le reliquat, où la question de format se posera avec Orianna et les autres ; la (b) s'écrit seulement si la (a) existe.

## 10. Yone, Blademaster — « *[Weaponmaster]. When I conquer a battlefield that was uncontrolled, deal damage equal to my Might to an enemy unit in a base.* » (821, 348.2.a.1, 190.2.a, 170.11.b, 418, 711)

Weaponmaster existe (821, 204). Un déclencheur **sur le Conquer de la source** (348.2.a.1 : le Conquer ; le refus
`self/unrecorded` dit que le fait de Conquer ne porte pas l'unité qui conquiert — relever ce que le Scoring crie, 469,
et y mettre le sujet), conditionné par l'état **antérieur** du Battlefield (190.2.a / 170.11.b : « *was uncontrolled* » —
un fait noté au moment du Conquer, avant le changement de contrôle), puis un Deal égal à la Might de la source (711) sur
une unité ennemie **dans une Base** (le filtre « *in bases* » de la 212, au singulier ennemi). Une liste (Fiora) : la paire
CPU qui bougera.

## Ce qui existe (fichiers)

- `LayersResolver` (la couche des traits 479.2, `set_trait` — 149, 211), `ActiveEffect`, `DelayedWindow` ;
- `grant_keyword` avec montant, le Double d'un mot-clef à valeur (211), `DerivedAmount` ;
- `Equip` / `Attach` (204, 435), `ActivationCosts`, le coût désigné (146, 213 : `ActivationBanish`), `AlternatePlayCost` ;
- `AdditionalCost` / `AdditionalCostShape`, `CostReduction`, `CostModifierShape` (211) ;
- `ModeQuestion` / `NamedChoice` (les modes), `CreateToken` (187.1), `PoolSelection` ;
- `TurnLedger` (209, 213 : « once each turn »), `was_played_from_facedown` (212), `Discard` (423) ;
- `DelayedAbility` (`remaining`, 211 ; la remise retardée de Raging Firebrand), `PlayCard` / `CardPlacement` ;
- `ScoreHolds`, `CombatProcess` (le Conquer, 348 / 469), `EventFact::At`, `LocationFilter` (« in bases », 212) ;
- `riftbound:decks:import`, `RiftboundDeckListParser` (le format de liste — ne pas toucher ici).

## Tranches

- **T0** — le relevé d'entrée ; Lux / Garen et **Fiora Champion Deck / Garen** « avant » graine par graine (worktree de base
  détaché).
- **T1** — les mots-clefs à valeur et les accords : Ntofo Strikes (n°3), Pride of Nazumah (n°2), Last Caress (n°8).
- **T2** — les coûts et les formes : Blade of the Exile (n°4), Starry-Eyed Songstress (n°5), Encore (n°6), Agony's
  Embrace (n°7).
- **T3** — les traits et le Conquer : Yone (n°10), Lady of Clockwork (n°1) ; Neeko (n°9) : le refus nommé, son coût écrit.
- **T4** — la mesure : couverture globale ET par Set ; Lux / Garen (**identique attendu**), Fiora / Garen (Yone — chaque
  déplacement expliqué par la carte) ; 0 gel ; `make db-e2e` ; pas de `js-e2e`.
- **T5** — la documentation : Livrée (écarts nommés), Mesures, Journal des .agent, `riftbound:playbook:derive` ; le relevé
  des **huit battlefields** pour la 215, et le **reliquat à jour** (noms, refus, coûts) pour la task de reliquat.

## Sortie attendue

−9 textes RAD refusés (13 impressions) si tout entre sauf Neeko : **RAD 22 · 86 · 69 → ~25 · 96 · 56** (trois sorts).
Schéma d'état possible (un effet actif lié à un choix de la source ; un coût d'activation à formes ; le sujet d'un
Conquer) — un numéro (**1.97**), un ADR (**0141**) ; CardAst **2.183** si la grammaire gagne une forme (courant 2.182).
**Un ⚖️, tranché d'avance** : le format des listes de deck ne change pas ici (Neeko au reliquat).
