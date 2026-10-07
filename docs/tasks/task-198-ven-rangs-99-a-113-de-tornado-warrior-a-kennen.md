# Task 198 — VEN, rangs 99 à 113 : de Tornado Warrior à Kennen, Storm of Shuriken

**Cadrée le 2026-10-07 (plan 30, cinquième task)**, part au merge de la 197. Règles du plan
inchangées : ordre de collection, code générique (écrit pour X, jamais pour la carte imprimée),
numéros **relus dans le texte** au `grep -nE "^NNN\."`, relevé d'entrée refait au lancement, une
carte qui n'entre pas garde un refus nommé avec sa raison et son coût, ADR 0065 tenu, zéro ligne de
JS, `riftbound:playbook:derive` rejoué en T5.

Cette task est **celle du Trash comme réserve** : quatre textes y prennent une carte (la bannir, la
jouer, la rendre en main, lui donner `[Flow]`), et le jeton Shadow Clone (187.11) y puise aussi.

## Le fait — RELEVÉ (main `44cbdbe1` ; à refaire au lancement)

| Carte | Rang | Type | Refus | Détail | Listes |
|---|---|---|---|---|---|
| Tornado Warrior | 99 | unité | `targeting_effect` | `optional:empower:filter:no_type` | — |
| Gust Monk | 101 | unité | `unsupported_node` | `cost_gated:banish` | Kennen Draft, Zed Look At The Moves, Zed Champion Deck, Zed Lex 1 |
| Shadows of the Past | 103 | sort | `unsupported_effect` | `return:from:trash:owner:none` | Kennen Miracle Yt |
| Tail-Cloaked Matriarch | 104 | unité | `unsupported_effect` | `play:binding:unrecorded` | Kennen Miracle Yt, Kennen Draft |
| Wind and Ghosts | 106 | sort | `unsupported_node` | `conditional:comparison:stat:might:target_binding` | Zed Champion Deck |
| Decree of Discord | 107 | sort | `targeting_effect` | `return:filter:domainIds` | Endless Jinx |
| Forgotten Relic | 108 | gear | `unsupported_node` | `delayed:nested:subject` | — |
| Minah Swiftfoot | 111 | unité | `unsupported_node` | `choice:mode:0:unsupported_field:discard.source:each_player:choose` | — |
| Zed, Without a Sound (×2) | 112 | unité Champion | `unsupported_effect` | `move:to:battlefield:ref:location_of_binding` | Zed Look At The Moves, Zed Champion Deck |
| Kennen, Storm of Shuriken (×2) | 113 | unité Champion | `unsupported_keyword` | `grant_keyword:flow` | Endless Jinx, Kennen Draft, Kennen Miracle Yt |

Dix textes, douze impressions ; huit listes de référence en jouent — la task la plus jouée du Set.

## 1. Tornado Warrior — « *[Hidden]. When you play me from face down, you may empower something here. Disempower it at end of turn.* » (811.1.c.3, 441.1, 390.2)

Le déclencheur sur l'origine « from face down » (Evelynn, 183), un Empower optionnel sur **un objet
quelconque** au lieu (`filter:no_type` : unité ou gear — « something here »), et le Disempower
retardé à la fin du tour (Sanction, 195 : la même instruction retardée).

## 2. Gust Monk — « *You may pay [1] as an additional cost to play me. When you play me, if you paid the additional cost, banish a card from any trash to give a unit [Assault 2] this turn.* » (356.2.b, 356.4.f.1, 427, 355.10.a, 807)

Un coût optionnel (126), un Play Effect sous « if you paid » (169) dont l'instruction est un **coût
en résolution qui désigne** (`cost_gated:banish` : bannir une carte de **n'importe quel** Trash —
Public, donc une cible, 355.10.a — pour accorder `[Assault 2]`). Le coût qui désigne (117) étendu à
`banish` depuis une zone. Quatre listes : la carte de la task qui déplace le plus de graines.

## 3. Shadows of the Past — « *Return up to 2 units from trashes to their owners' hands.* » (355.10.a, 355.13, 133.8.a)

Un Return en main (129, `PlaceInZone`) de cibles prises dans **tous les Trashes** (`owner:none` :
le sien et celui de l'adversaire ; chacune rentre chez son propriétaire, 133.8.a), « up to 2 »
(355.13). Le Trash adverse comme population existe (182, Disposal Order) — l'union des deux manque.

## 4. Tail-Cloaked Matriarch — « *[Empower] [2][Chaos]. When I become [Empowered], you may choose a unit in your trash with Energy cost no more than [3] and Power cost no more than [A]. Play it to your base, ignoring its cost.* » (441, 383.1, 206, 419.3, 128.6)

Un déclencheur sur « *when I become Empowered* » (l'événement Empower crié ? à relever), une cible
optionnelle **au Trash** filtrée par coût imprimé en Energy ET Power (206 — Undying Loyalty, 185,
ouvre le filtre double), puis un jeu sans coût **à la base** (`play:binding:unrecorded` : la liaison
entre la carte choisie et le jeu). Deux listes.

## 5. Wind and Ghosts — « *[Action]. Choose a unit at a battlefield. If it has 3 [M] or less, banish it. Otherwise, return it to its owner's hand.* » (355.9.b, 758.1, 427, 129)

Une branche sur la Might **courante** de la cible, relue à la résolution (758.1 — le `mightBound`
de la 101 est une borne de ciblage ; ici une comparaison à la résolution qui choisit l'instruction :
`InsteadOnTheTargetStateShape` (183) écrit pour un état ; l'écrire pour une comparaison de stat).
Une liste.

## 6. Decree of Discord — « *Return any number of enemy Order units with total Might 5 or less to their owners' hands.* » (355.13, 355.9.b, 164.1, 129)

« Any number » avec borne sur le total de Might (161, Tricksy Tentacles 181) et le **filtre de
domaine** (194) sur un Return (129). Une liste.

## 7. Forgotten Relic — « *When you play this or at the start of your Beginning Phase, [Burn 1]. When you burn a unit this way, do this: Give a friendly unit +[M] equal to the burned card's Might this turn.* » (440.1, 440.1.a, 387.1, 388.1, 121)

Deux déclencheurs alternatifs (le jeu, ou le début de la Beginning Phase — 315.2, l'événement de
Temporary 816), un Burn, puis un **Reflexive Trigger conditionné par ce que le Burn a brûlé** (« when
you burn a unit this way » : la carte brûlée **par cette résolution**, 440.1.a — la même liaison que
Ivern Nurturer, 180, nommée au reliquat d'UNL : la condition sur une carte de cette résolution, et
le « do this: »), avec un montant dérivé de la Might imprimée de la carte brûlée (au Trash : la
Might **imprimée**, 206-like). `delayed:nested:subject` : le sujet du déclencheur imbriqué.

## 8. Minah Swiftfoot — « *When I move to a battlefield, choose one — Each player discards 1. / Each player draws 1.* » (420.1, 355.3, 411.1, 303.2.a)

Un déclencheur sur son Move **vers un battlefield** (le lieu d'arrivée au registre, 181), deux modes
(148) dont chacun est accompli **par chaque joueur** (411.1, dans l'ordre du tour 303.2.a — Safety
Inspector, 185 : l'action obligatoire par siège ; ici une défausse **choisie** par chaque siège,
`discard.source:each_player:choose`, et une pioche).

## 9. Zed, Without a Sound — « *When I conquer, play a 0 [M] Shadow Clone unit token to your base. [Action][>] [1][Chaos]: Move me and a Shadow Clone you control to each other's locations.* » (187.11, 383.4.c, 433, 420.1)

Le Shadow Clone (187.11, un jeton **défini par le règlement** avec sa propre déclenchée — bannir
une unité de son Trash pour `[Assault 4]`) et une activée qui **échange les lieux** de la source et
d'un Clone choisi (433 : l'échange de la 168, `swapsTheTwo` — ici deux unités, pas deux
caractéristiques ; `move:to:battlefield:ref:location_of_binding`). Deux listes.

## 10. Kennen, Storm of Shuriken — « *When you play me, [Burn 2]. When I conquer, give a spell in your trash [Flow] equal to its cost this turn.* » (440, 829.1.b, 829.1.c, 477.2.a, 355.10.a)

Un Burn, puis un **octroi de `[Flow]`** (829 : jouable depuis le Trash pour son coût de Flow, puis
banni) à un sort du Trash, pour le tour, avec une valeur **dérivée** (« equal to its cost » : le coût
imprimé du sort, 206). L'octroi d'un mot-clef à coût à une carte hors du Board : Syndra (184,
`[Repeat]` accordé à une carte en main, refusée et nommée au reliquat) — le même chemin, sur une
carte au Trash ; Stargazer (197) lit Flow. Trois listes.

## Ce qui existe (fichiers)

- l'origine « from face down » (183), Empower / Disempower et le retardé (195) ;
- le coût optionnel (126), `foldPaidCostCondition` (169), le coût qui désigne (117), `Banish` (427) ;
- `PlaceInZone` (129), le Trash adverse comme population (182), `ANY_NUMBER` (161), le domaine (194) ;
- le filtre par coût imprimé double (185), `ignoresCost` (135), le jeu en résolution (ADR 0070) ;
- `InsteadOnTheTargetStateShape` (183), `mightBound` (101) ;
- `Burn` (440), `ReflexiveTriggerInstruction` (162), la liaison « this way » (180, reliquat) ;
- les modes (148), l'action par siège (185), le lieu d'arrivée d'un Move (181) ;
- `CreateToken` (187), l'échange 433 (168), `KeywordsResolver`, `[Flow]` (829).

## Tranches

- **T1 — le Trash comme réserve** : Shadows of the Past (n°3), Gust Monk (n°2), Tail-Cloaked
  Matriarch (n°4), Kennen (n°10).
- **T2 — les branches et les bornes** : Wind and Ghosts (n°5), Decree of Discord (n°6), Tornado
  Warrior (n°1), Minah (n°8).
- **T3** — Zed (n°9), Forgotten Relic (n°7).
- **T4 — la mesure** : couverture globale ET par Set ; paires CPU 30 parties, « avant » rejoué
  graine par graine : Lux Proving Grounds / Garen Proving Grounds (identique attendu), `Zed Champion
  Deck` / Garen (Gust Monk, Wind and Ghosts, Zed), `Kennen Draft` / Garen et `Kennen Miracle Yt` /
  Garen (Kennen, Matriarch, Shadows of the Past, Gust Monk), `Endless Jinx` / Garen (Decree of
  Discord, Kennen), `Zed Look At The Moves` / Garen ; 0 gel ; chaque déplacement **expliqué par la
  carte** ; `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : Livrée (écarts nommés), Mesures, Journal des .agent,
  `riftbound:playbook:derive` ; le relevé de VEN restant, par rang, pour la 199.

## Sortie attendue

−10 textes VEN (12 impressions). Schéma possible (un `[Flow]` accordé pour le tour sur une carte au
Trash) — un numéro, un ADR. Aucun ⚖️ : chaque carte suit une règle lue.
