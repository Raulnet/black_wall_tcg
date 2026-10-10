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

## Livrée

Worktree `agent-task-214` (branche `worktree-agent-task-214`), **opus-moteur**, 2026-10-10, sur `main` `705f598d`.
**Cinq textes sur dix entrent — sept impressions sur quatorze** : RAD **22 · 86 · 69 → 24 · 91 · 62**, couverture globale
255 / 1043 / 69 → **257 / 1048 / 62** ([`#couverture-214`](#couverture-214)) ; les cinq Sets publiés restent à zéro
refusée. `Lady of Clockwork` ×2, `Blade of the Exile`, `Starry-Eyed Songstress` ×2, `Last Caress` et `Neeko, Blending In`
gardent un refus NOMMÉ et rejoignent le reliquat ([écarts n°1 à n°5](#ecarts-214)). **Schéma d'état 1.97** et
**CardAst 2.183**, un **[ADR 0141](../adr/0141-schema-1-97-et-cardast-2-183-un-x-lu-sur-un-autre-mot-clef-et-le-controle-d-avant.md)**
pour les deux. Le prochain ADR est **0142**, le prochain schéma d'état **1.98**, le prochain CardAst **2.184**. Le ⚖️
tranché d'avance tient : le format des listes de deck ne bouge pas. Tous les numéros cités sont ceux de RUP5.

- **T1 — les mots-clefs à valeur et les accords** (814.1.b.2, 814.2, 355.15, 479.3.b). `Ntofo Strikes` : « *its
  [Shield]* » est la valeur SOMMÉE du mot-clef du rang lié, relue à l'exécution (`DerivedAmount`
  `#la-valeur-dune-liaison`). `Pride of Nazumah` ×2 : « *I have [Assault] equal to my [Shield]* » est un `grant_keyword`
  dont le montant est le `keyword_value` de sa propre cible (`ModifierGrantParser` `#un-mot-clef-egal-a-un-autre`), posé
  en effet actif `valueOf` (schéma 1.97) et relu à chaque calcul (`LayersResolver` `#un-x-lu-sur-un-autre`).
- **T2 — les coûts et les formes** (355.3, 304, 306, 423.1.a, 818.1.c.3). `Encore` : « *Choose two* » est UNE question
  de la 355.3 dont les réponses sont les six paires (`RiftboundEffectCompiler` `#plusieurs-modes`, CardAst 2.183
  `count`), et « *draw 1 and recycle the other* » la sélection du lot de `Called Shot`. `Agony's Embrace` ×2 : la
  défausse sous « *if it's not your turn* » est un pas GARDÉ par le tour (`#une-instruction-qui-sarrete-sous-le-tour`).
  `Blade of the Exile` : « *[C] or exhaust a friendly unit* » est lu en `cost_choice` et refusé par son nom (écart n°2).
- **T3 — le Conquer** (170.11.b, 348.2.a). `Yone, Blademaster` (rad-181-167) : « *a battlefield that was uncontrolled* »
  est le qualifier `was_uncontrolled`, lu sur le fait du même nom posé au cri `conquered` depuis le contrôleur d'avant
  (schéma 1.97). La dernière `location: unrecorded` du corpus disparaît (`TriggerSubjectTest`).

Code en un commit (`6c11d9cf`), documentation ensuite. Les parties scénarisées : `RadianceRanks145To181Test` (6).

<a id="ecarts-214"></a>
### Écarts au cadrage, nommés

1. **`Lady of Clockwork` ×2 n'entre pas** — refus inchangé `unsupported_node` · `unresolved` (« *It becomes a unit gear
   with Might equal to its Energy cost until you choose another gear with me* »). Son coût : la grammaire d'un « *becomes
   a <type>* » de la couche des traits (479.2, 479.2.b) avec une Base Might lue sur le coût imprimé (206) ; un effet actif
   qui CHANGE LE TYPE (aujourd'hui `set_trait` ne pose qu'une Might), lu par tout ce qui demande « est-ce une unité »
   (149.3, 152.2 — une unité-gear reste à un Battlefield) ; et une durée « *jusqu'à ce que la source refasse ce choix* »,
   que ni `EffectDuration` ni `DelayedWindow` ne portent. Trois morceaux, dont deux écrivent l'état. Au reliquat.
2. **`Blade of the Exile` n'entre pas** — refus nommé `activated_cost:cost_choice:not_resources` (avant :
   `activated_cost:unresolved`). La grammaire le lit (CardAst 2.183, `cost_choice` dans `[Equip]`, 818.1.c.3). Son coût :
   une offre à DEUX formes de la même activée — l'identifiant `activate:{instance}:{index}` gagne une forme, l'arrêt de
   coût qui désigne l'unité à épuiser la retient (un payload neuf, donc un schéma) et le CPU la choisit dans
   `Game/Decision/` (ADR 0065). Au reliquat.
3. **`Starry-Eyed Songstress` ×2 n'entre pas** — refus inchangé `unsupported_ability` · `unresolved` (sujet de passive
   non reconnu). Son coût : la grammaire d'un coût additionnel OPTIONNEL ouvert par une passive sur d'AUTRES cartes
   (204.2, 204.2.a), une seconde forme de l'offre d'un sort au prix remisé de [2] (356.4) dont le paiement désigne la
   source et trois unités amies à épuiser, et un aveu CPU — la même forme qu'`Orianna` (task-211, écart n°1), sans la
   limite par tour : **Orianna n'entre pas par ce mécanisme, qui n'est pas écrit**. Au reliquat.
4. **`Last Caress` n'entre pas** — refus inchangé `unsupported_node` · `unresolved` (deux phrases non reconnues). Son
   coût : une passive retardée de PLACEMENT (391.4 — « *can be played to any battlefield* », un huitième droit de
   `GrantedPermission` lu par `PlayPermissions::permissionsFor()` depuis les entrées retardées et consommé au jeu de la
   prochaine unité, face cachée comprise, 811) ; la seconde moitié (« *When you play it, [Buff] it* ») est la retardée
   de `Rally the Troops` et ne coûte que sa grammaire. Au reliquat.
5. **`Neeko, Blending In` garde son refus** — `unsupported_ability` · `static:condition:unresolved`, le ⚖️ tranché
   d'avance : trois légendes à déclarer à la CONSTRUCTION du deck (103.1), donc une ligne de plus au format des listes et
   à `riftbound:decks:import` ; puis l'ajout à la Legend Zone tant que Neeko est sur le Board (107.4.d.1, 107.4.d.2), un
   effet actif lié à la présence de la source. Au reliquat.
6. **La paire Fiora ne bouge pas, et ne le pouvait pas** : `fiora_champion_deck.txt` joue `Yone, Blademaster` sous
   l'impression **SFD-116/221** (« *When I conquer an open battlefield* », déjà jouable), pas rad-181-167 — vérifié en
   base (`deck_card`). Aucune liste de référence ne joue une impression qui entre ([`#cpu-214`](#cpu-214)).
7. **`Pride of Nazumah` entre « sans effet »** (une légende, comme toute légende du corpus) et `Ntofo Strikes` et `Encore`
   « avec effet » : RAD gagne deux sorts et cinq impressions sans effet, et non les trois sorts que la sortie attendue
   comptait — `Last Caress` est le troisième.
8. **Agony's Embrace n'a pas eu besoin de sa propre grammaire** : « *Once each turn* » est le `useRestriction` de la 209,
   et le jeu depuis la Facedown Zone la restriction `origin: facedown` (212) ; seule la défausse gardée était à écrire.
9. **La coupure de session** : l'agent a été interrompu par la limite hebdomadaire d'Opus après le commit de code
   `6c11d9cf`. À la reprise, la régénération du corpus et son diff contre la ligne de base (`var/ast-before`, intacte)
   ont été REJOUÉS — mêmes cinq artefacts —, et les passes CPU « après » relancées sur le code commité. Rien n'a été perdu ;
   une mesure a été refaite.
10. **Les témoins changent** : `RiftboundPlayableCardsTest` (+`Encore` aux deux listes), `TriggerSubjectTest` (le lieu
    `unrecorded` n'a plus d'occupant). Relus : 103.1, 107.4.d.1, 107.4.d.2, 149.3, 152.2, 170.11.b, 204.2, 204.2.a, 206,
    304, 306, 348.2.a, 355.3, 356.4, 391.2, 391.4, 414.1, 423.1.a, 425.1, 479.2, 479.2.b, 479.3.b, 814.1.b.2, 814.2,
    818.1.c.2, 818.1.c.3.
11. **Zéro ligne de JS** ; la paire de modes et le pas gardé réemploient la question de mode et l'arrêt de défausse.

<a id="mesures"></a>
## Mesures

<a id="releve-dentree-214"></a>
### Le relevé d'entrée (main `705f598d`)

Couverture 255 / 1 043 / 69 ; RAD 22 · 86 · 69 ; cinq Sets publiés à zéro refusée ; `make test` 4 407 ;
`make ast-report` 47 diagnostics / 7 `_unparsedContext` ; `report-gaps` 60 cas. Les dix textes du cadrage ont le refus
que le tableau du fait leur donne, mot pour mot.

<a id="couverture-214"></a>
### La couverture — `riftbound:effects:coverage` et `var/set-coverage.php`

| | avant | après |
|---|---|---|
| Global (avec effet / sans effet / refusées) | 255 / 1 043 / 69 | **257 / 1 048 / 62** |
| RAD | 22 · 86 · 69 | **24 · 91 · 62** |
| OGN · OGS · SFD · UNL · VEN | 0 refusée | **0 refusée** (inchangés : 84·269, 9·15, 45·243, 54·234, 41·196) |

Carte par carte, et rien d'autre ne bouge :

| Carte | avant | après |
|---|---|---|
| rad-147-167 `Pride of Nazumah` | refusée · unresolved | sans effet |
| rad-172-167 `Pride of Nazumah` | refusée · unresolved | sans effet |
| rad-148-167 `Ntofo Strikes` | refusée · keyword_value:shield:not_self | avec effet |
| rad-152-167 `Encore` | refusée · choose:filter:no_type | avec effet |
| rad-153-167 `Agony's Embrace` | refusée · conditional:then:discard | sans effet |
| rad-175-167 `Agony's Embrace` | refusée · conditional:then:discard | sans effet |
| rad-181-167 `Yone, Blademaster` | refusée · self/unrecorded | sans effet |
| rad-150-167 `Blade of the Exile` | refusée · activated_cost:unresolved | refusée · activated_cost:cost_choice:not_resources |

<a id="grammaire-214"></a>
### La grammaire — 1 367 artefacts, ligne de base copiée avant régénération, liaisons canonisées

**5 artefacts** diffèrent, exactement les impressions visées : rad-147, rad-150, rad-152, rad-172, rad-181. Rejoué à la
reprise après la coupure : identique.

| Rapport | avant | après |
|---|---|---|
| `report-unresolved` | 47 diagnostics | **44** (Pride ×2, Blade) |
| `report-unparsed` | 7 | **7** |
| `report-gaps` | 60 : SILENT_DISCARD 3 · NO_ABILITY_FROM_TEXT 1 · DIAGNOSTIC 47 · UNPARSED_CONTEXT 7 · DANGLING_REFERENCE 2 | **57** : 3 · 1 · 44 · 7 · 2 |

<a id="cpu-214"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Avant » sur `705f598d` (worktree de base détaché `var/basewt`, son `vendor/` et ses artefacts régénérés), « après » sur
l'arbre de la task (code de `6c11d9cf`), relancé à la reprise ; base de dev (`make db`), `cache:clear --no-debug` avant.

| Paire | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds / Garen Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` |
| Fiora Champion Deck / Garen Proving Grounds | 8-22, 17 674, 836 | **8-22, 17 674, 836** | aucune — `21,18,27,20,24,18,26,20,24,19,18,18,20,18,33,26,18,24,20,24,17,24,17,23,21,19,22,22,19,18` |

**L'écart est nul aux deux paires** : la liste Fiora joue `Yone, Blademaster` SFD-116/221 et non rad-181-167 (écart n°6) ;
taps, choix de cible, choix 423.1.a et résolutions identiques (Lux 5 441 / 506 / 0 / 1 037, Fiora 3 493 / 396 / 0 / 910).
**0 gel sur 120 parties** (« Terminées 30/30 », « sans gagnant : 0 » aux quatre passes).

<a id="gardes-214"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 413 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 407 à l'entrée, +6 (`RadianceRanks145To181Test`) |
| `make stan` / `make cs` | verts ; `phpstan-baseline.neon` inchangé |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make check-anchors` / `make test-suites-check` | verts (docs-check : 2 735 références d'ancre, 0 cassée ; 4 413 = somme des suites) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` | rejoué, vert ; `make js-e2e*` **non joués** (Fable au merge), aucune ligne de JS |

`riftbound:playbook:derive` : 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge.

<a id="releve-215"></a>
## Le relevé pour la 215 — les huit battlefields RAD au vocabulaire connu (9 impressions)

| Rang | Carte | Nom | Refus | Détail |
|---|---|---|---|---|
| 158 | `rad-158-167` | Black Market | `unsupported_node` | optional:unresolved |
| 159 | `rad-159-167` | Black Rose Sanctum | `unsupported_ability` | static:for_each |
| 160 | `rad-160-167` | Cosmic Vista | `unsupported_node` | conditional:unresolved |
| 162 | `rad-162-167` | Firelights' Hideout | `unsupported_node` | unresolved |
| 163 | `rad-163-167` | Hunters' Circle | `unsupported_ability` | static:for_each |
| 164 | `rad-164-167` | Packed Amphitheater | `unsupported_ability` | unresolved |
| 165 | `rad-165-167` | Rakelstake | `unsupported_ability` | static:for_each |
| 166 | `rad-166-167` | Ruined Monastery | `unsupported_node` | optional:discard:suspends |
| 184 | `rad-184-167` | Packed Amphitheater | `unsupported_ability` | unresolved |

<a id="reliquat-214"></a>
## Le reliquat à jour — 11 noms, 15 impressions

| Carte(s) | Refus | Coût (où il est écrit) |
|---|---|---|
| `Orianna, Mechanical Marvel` rad-068, rad-068a | `static:cost_modifier:optional` | une forme remisée de l'offre, l'usage au registre du tour, un aveu CPU ([211, écart n°1](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)) |
| `Zero Point Inflection` rad-069 | `unrecorded/any` | la taille de l'acte de pioche, « *other cards* », l'adversaire choisi ([211, écart n°2](task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#ecarts-211)) |
| `Mechanical Bandit` rad-111 | `reveal.target:zone:owner:target_binding` | un Reveal par joueur, la comparaison dans le lot ([213, écart n°4](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Transpositionist` rad-115 | `optional:play` | la Might notée au départ d'un rang ([213, écart n°3](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Boy Who Shattered Time` rad-139, rad-168 | `delayed:applied:unresolved` | la remise retardée lue, un accord de déclenchée hors d'un sort ([213, écart n°2](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Chronobreak` rad-140 | `unresolved` | un coût additionnel à montant libre, un `ForEach` ordonné ([213, écart n°1](task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#ecarts-213)) |
| `Lady of Clockwork` rad-145, rad-171 | `unresolved` | « *becomes a unit gear* », un type posé, une durée liée au choix suivant ([écart n°1](#ecarts-214)) |
| `Blade of the Exile` rad-150 | `activated_cost:cost_choice:not_resources` | une activée à deux formes ([écart n°2](#ecarts-214)) |
| `Starry-Eyed Songstress` rad-151, rad-174 | `unresolved` | un coût additionnel optionnel sur d'autres cartes ([écart n°3](#ecarts-214)) |
| `Last Caress` rad-154 | `unresolved` | une passive retardée de placement ([écart n°4](#ecarts-214)) |
| `Neeko, Blending In` rad-167 | `static:condition:unresolved` | trois légendes déclarées à la construction — le format de liste ([écart n°5](#ecarts-214)) |

## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/12-montants-derives.md` — `#la-valeur-dune-liaison`, `#un-x-lu-sur-un-autre`.
- `src/Plugin/Riftbound/.agent/moteur/05-destinations-modes-et-retrait.md` — `#plusieurs-modes`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#une-instruction-qui-sarrete-sous-le-tour`.
- `src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md` — `#le-controle-davant`.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.97** de la table des versions.
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
