# Task 198 — VEN, rangs 99 à 113 : de Tornado Warrior à Kennen, Storm of Shuriken

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 20 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

## Livrée

Worktree `agent-af178fe11f1df7f87` (branche `worktree-agent-af178fe11f1df7f87`), **opus-moteur**, 2026-10-08, sur `main`
`07c6cf77` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `07c6cf77` avant toute chose).
**Les neuf textes qui restaient au relevé d'entrée entrent (onze impressions), plus `Lacerate` (rang 127) par la même
lecture : VEN refusées 53 → 41** ; couverture 226 / 947 / 165 → **229 / 956 / 153** ([`#couverture-198`](#couverture-198)).
**Schéma d'état 1.87 et CardAst 2.173, sous l'[ADR 0124](../adr/0124-schema-1-87-un-flow-accorde-au-trash.md)** (le prochain
est **0125**). `Decree of Discord` était déjà entrée ([`#ecarts-198`](#ecarts-198), écart n°1).

- **T1-T3 — le code** (`c1124582`, un commit, écart n°2).
  - **`Shadows of the Past`** : « *from trashes* » — une origine `trash` sans propriétaire est le Trash de CHAQUE joueur
    (108.2.a), la population `everyOwner` de la task-156 ; chaque carte rentre chez son propriétaire (127.1, `PlaceInZone`
    `#le-proprietaire-et-jamais-le-controleur` ; `PlacementShape` `#tous-les-trashes`).
  - **`Gust Monk`** : « *banish a card from any trash to give a unit [Assault 2]* » — la grammaire perdait « *from any
    trash* » sans trace (`CostClauseParser::parseBanish()`, désormais la zone de la 427.1) ; `banish` est la SIXIÈME
    famille du coût qui désigne, une carte d'une zone publique, donc une cible (355.10.a) ; le coût de tête est
    OBLIGATOIRE (383.3.b) et se paie sans question (`CostGatedInstruction::$mandatory`, `RiftboundEffectCompiler`
    `#le-cout-impose-qui-designe`) ; la cible du `then` (un MODIFICATEUR) est hissée avant la porte.
  - **`Tail-Cloaked Matriarch`** : « *choose a unit in your trash … Play it to your base* » — le `play` lié à une
    désignation dans une zone du choisisseur en prend la zone (`withDesignatedOrigin()`, 419.3) ; le filtre double
    Energy / Power (206) et « *when I become [Empowered]* » se lisaient déjà.
  - **`Kennen, Storm of Shuriken`** ×2 : « *give a spell in your trash [Flow] equal to its cost this turn* » — la
    grammaire écrit `grantedCost` pour `flow` (829.1.c, CardAst 2.173) ; `AlternateCostKeyword::Flow`, septième famille
    des mots-clefs accordés, vit sur une carte du TRASH (le Cleanup la garde tant qu'elle y est) ; l'offre du Trash joue la
    carte pour son coût IMPRIMÉ, en `AlternatePlayCost::Flow`, donc bannie en sortie de Chain (829.1.b ; schéma 1.87).
  - **`Wind and Ghosts`** : « *If it has 3 [M] or less, banish it. Otherwise, return it* » — `SubjectMightIs`, la Might
    COURANTE (710) de l'objet DÉSIGNÉ au rang lié, relue à la résolution (le pendant numérique de `#letat-dune-cible`).
  - **`Tornado Warrior`** : « *you may empower something here* » — une clause sans type bornée par « *here* » désigne un
    permanent de ce Battlefield, unité ou gear (355.9.a, `#quelque-chose-ici`) ; le Disempower « *at end of turn* » de la
    195 et l'origine « *from face down* » de la 183 se lisaient.
  - **`Minah Swiftfoot`** : « *Each player discards 1* » — l'arrêt de « *Each player kills one of their units* » posé sur
    la MAIN de chaque siège (422.1.a, 411.1, 303.2.a), question masquée à l'autre siège, cartes défaussées ensemble
    (`#chaque-siege-ne-peut-pas-choisir`).
  - **`Zed, Without a Sound`** ×2 : « *Move me and a Shadow Clone you control to each other's locations* » — l'échange de
    `Tideturner` (420.1), en deux nœuds dont le second porte la désignation (`#echanger-avec-le-designe`) ; le jeton Shadow
    Clone (187.11) existait (194).
  - **`Forgotten Relic`** : « *[Burn 1]. When you burn a unit this way, do this: Give a friendly unit +[M] equal to the
    burned card's Might this turn* » — un Reflexive Trigger (387.1, 388.1) posé par une DÉCLENCHÉE, donc adressable :
    le Burn note ses cartes sur l'item (`burned:{rang}`, schéma 1.87), la branche est choisie par leur TYPE et lit la
    Might IMPRIMÉE (711) sur la charge utile de l'item Pending (`#do-this-sur-le-brule`).
- **T4 — la mesure** ([`#cpu-198`](#cpu-198)). **T5 — la documentation** (`618f3d71` pour les sections moteur), [le relevé
  de VEN restant](#releve-ven-198) pour la 199.

<a id="ecarts-198"></a>
### Écarts au cadrage, nommés

1. **`Decree of Discord` (rang 107) était déjà entrée** au relevé d'entrée (exécutable, avec effet) — le filtre de
   domaine de la 194 et « *any number* » borné par le total de Might (161) suffisaient ; aucun code ici. Il restait
   **neuf** textes (onze impressions).
2. **T1, T2 et T3 en UN commit de code** (`c1124582`) : `RiftboundEffectCompiler`, `EffectExecutor` et les recensements de
   tests sont touchés par les trois tranches à la fois.
3. **`Lacerate` (rang 127, task-199) entre par la même lecture** que `Wind and Ghosts` (« *Then kill it if it has 3 [M]
   or less* », une désignation au rang lié). **`Death from Below` (UNL) garde son refus** : « *if it HAD 3 [M] or less*
   » après un Kill est un look-back, et la Might courante d'un objet parti ne répond rien — le compilateur n'accepte la
   comparaison que sur un rang qui DÉSIGNE seulement (`ComparisonConditionShape` `#le-look-back-na-pas-de-memoire`).
4. **`Gust Monk` paie à la RÉSOLUTION et non à la finalisation** : la 383.3.b.1 fait du coût de tête le coût de base de
   la déclenchée ; ici la carte est désignée à l'étape 2 (cible, 355.10.a) et bannie au rang de la porte, et le `then` ne
   suit que si elle est encore au Trash (359.3.e.6). La différence n'est observable que si la carte quitte le Trash entre
   les deux (rien n'est alors accordé — la même issue qu'une capacité non finalisée).
5. **Un `[Flow]` accordé suit l'instance** : une carte qui quitterait le Trash et y reviendrait dans le même tour ne le
   garde que si aucun Cleanup n'est passé entre-temps (`Cleanup` `#effets-tombes`) ; aucune carte du corpus ne le produit
   (ADR 0124, Conséquences).
6. **« *something here* » est lu « une unité ou un gear »** : la 355.9.a range les objets d'un Battlefield parmi les
   permanents ; une carte face cachée n'y est pas offerte.
7. **Deux artefacts RAD changent** (`Iron Revenant` ×2, `rad-143-167` / `rad-170-167`) : la réparation de
   `parseBanish()` leur rend la zone « *from your trash* » qu'ils perdaient ; leur refus ne bouge pas
   (`activated_cost:banish:not_self`) — le Set reste non touché au sens du plan.
8. **Les paires CPU du cadrage, relevées sur les listes** : `Shadows of the Past` est en **Sideboard** de `Kennen Miracle
   Yt`, `Kennen` en Sideboard de `Kennen Draft` mais **Champion** de `Kennen Miracle Yt`, `Zed` Champion de `Zed Look At
   The Moves` ; aucune liste ne joue `Tornado Warrior`, `Forgotten Relic` ni `Minah Swiftfoot` (leur partie scénarisée est
   `VendettaRanksNinetyNineToOneHundredThirteenTest`). `Zed Lex 1` (Gust Monk) et `Shen Champion Deck` (Lacerate)
   s'ajoutent aux paires annoncées.
9. **Les numéros relus, et ceux du cadrage corrigés.** Relus : 108.2.a, 127.1, 355.13, 427.1, 427.3, 355.10.a, 355.12,
   383.3.a, 383.3.b, 383.3.b.1, 807.1.c, 807.2, 441.1, 441.2, 442.1, 442.1.a.1, 206, 419.3, 829.1.b, 829.1.c, 829.1.c.1,
   124.1, 477.2.a, 710, 711, 758.1, 359.3.e.6, 359.3.e.12, 359.3.e.14, 355.9.a, 355.9.b, 811.1.c.3, 390.2, 422.1.a, 411.1,
   303.2.a, 420.1, 433, 187.11, 383.4.c, 440.1, 387.1, 388.1, 315.2. **Corrigés** : **133.8.a** (« *Tags have no innate
   rules meaning* ») n'est pas la règle de « *their owners' hands* » — c'est la **127.1** ; **128.6** (une règle de
   confidentialité) n'est pas celle d'un jeu sans coût au Trash — la 419.3 et la 206 la portent ; **129** (« *Back Side*
   ») et **121** (le Game Object) sont, dans les listes de règles de Wind and Ghosts, Decree of Discord et Forgotten
   Relic, des numéros de TASK ; 101, 117, 126, 148, 161, 162, 168, 169, 180, 181, 182, 183, 185, 187, 194, 195 sont des
   numéros de TASK.
10. **`make db-e2e` / `make js-e2e*` non joués** (consigne de la session : l'e2e se joue sur `main` au merge).

<a id="mesures"></a>
## Mesures

<a id="releve-198"></a>
### Le relevé d'entrée — `main` `07c6cf77`, avant toute ligne de code

`make effects-coverage` : **226 / 947 / 165** (4 exécutables par déclencheur inerte). `var/set-coverage.php` : OGN 84 /
269 / 0, OGS 9 / 15 / 0, RAD 7 / 43 / 98, SFD 45 / 243 / 0, UNL 49 / 225 / 14, **VEN 32 / 152 / 53**. Des dix textes du
cadrage, **`Decree of Discord` (rang 107) est exécutable** ; les neuf autres (onze impressions) sont refusés sous les
noms du cadrage, à l'identique (`Minah Swiftfoot` porte `choice:mode:0:unsupported_field:discard.source:each_player:
chooses`).

<a id="couverture-198"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avec effet | sans effet | refusées |
|---|---|---|---|
| avant (`07c6cf77`) | 226 | 947 | 165 |
| après | **229** | **956** | **153** |

| Set | avant | après |
|---|---|---|
| OGN | 84 / 269 / 0 | 84 / 269 / 0 |
| OGS | 9 / 15 / 0 | 9 / 15 / 0 |
| RAD | 7 / 43 / 98 | 7 / 43 / 98 (non touché) |
| SFD | 45 / 243 / 0 | 45 / 243 / 0 |
| UNL | 49 / 225 / 14 | 49 / 225 / 14 |
| VEN | 32 / 152 / 53 | **35 / 161 / 41** |

Comparaison carte à carte des deux `var/set-coverage.json` : **12 lignes changent, toutes VEN, toutes entrantes** — avec
effet `Shadows of the Past`, `Wind and Ghosts`, `Lacerate` ; sans effet `Tornado Warrior`, `Gust Monk`, `Tail-Cloaked
Matriarch`, `Forgotten Relic`, `Minah Swiftfoot`, `Zed, Without a Sound` ×2, `Kennen, Storm of Shuriken` ×2. Artefacts
CardAst : **5 diffèrent** au-delà du numéro de schéma — `ven-101-166` (la zone du coût), `ven-113-166` / `ven-113a-166`
(`grantedCost`), `rad-143-167` / `rad-170-167` (la zone du coût, écart n°7).

<a id="cpu-198"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

« Après » sur le code de `c1124582`, « avant » REJOUÉ dans le worktree sur le code de `07c6cf77` (`git checkout 07c6cf77 --
src/Plugin/Riftbound/Game src/Plugin/Riftbound/Service src/Plugin/Riftbound/Ast src/Plugin/Riftbound/Resources/Schema`,
artefacts régénérés, `cache:clear`, 226 / 947 / 165 relu, puis `git checkout HEAD -- …`, artefacts régénérés, 229 / 956 /
153 relu), tout commité, base de dev de la stack du worktree. Les gestes relus dans `session_decisions` des parties
« après » (siège 0, `accepted`, `play:` / `activate:`).

**Le relevé des listes** (`Resources/Decks/*.txt`, MainDeck contre Sideboard) : `Gust Monk` en MainDeck de `Kennen Draft`
(×2), `Zed Look At The Moves` (×2), `Zed Champion Deck` (×2), `Zed Lex 1` (×1) ; `Tail-Cloaked Matriarch` ×2 de `Kennen
Draft` et `Kennen Miracle Yt` ; `Wind and Ghosts` ×1 de `Zed Champion Deck` ; `Zed, Without a Sound` ×2 de `Zed Champion
Deck`, Champion de `Zed Look At The Moves` ; `Kennen, Storm of Shuriken` ×3 d'`Endless Jinx`, Champion de `Kennen Miracle
Yt` (Sideboard de `Kennen Draft`) ; `Shadows of the Past` en **Sideboard** de `Kennen Miracle Yt` ; `Lacerate` ×1 de `Shen
Champion Deck`.

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées | Ce qui l'explique |
|---|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 (la référence) | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23` identique | aucune carte de la task |
| Kennen Draft | 5-25, 17 842, 1 027 | **4-26, 19 019, 1 103** | 4, 5, 10, 14, 16, 17, 18, 19, 22, 23, 25, 28, 29, 30 (quatorze) | `Gust Monk` ou `Tail-Cloaked Matriarch` jouée aux quatorze ; Gust Monk jouée sur 26 graines (40 fois), Matriarch sur 24 (36 fois, son `[Empower]` activé 16 fois) |
| Zed Look At The Moves | 6-24, 16 999, 992 | **6-24, 16 978, 1 012** | 1, 4, 10, 21, 23, 25 (six) | `Gust Monk` (1, 4, 10, 21, 23) ou `Zed` (4, 23, 25) jouée aux six ; Gust Monk sur 21 graines, Zed sur 25 |
| Zed Champion Deck | 2-28, 17 107, 947 | **7-23, 17 009, 980** | 3, 6, 7, 9, 10, 11, 13, 14, 15, 18, 20, 25, 28, 30 (quatorze) | `Zed`, `Gust Monk` ou `Wind and Ghosts` jouée aux quatorze ; Zed sur 20 graines, Gust Monk sur 16, Wind and Ghosts sur 6 |
| Zed Lex 1 | 8-22, 20 126, 1 090 | **7-23, 19 800, 1 085** | 2, 3, 4, 8, 9, 12, 14, 20, 23 (neuf) | `Gust Monk` jouée aux neuf ; jouée sur 17 graines (18 fois) |
| Kennen Miracle Yt | 1-29, 15 759, 922 | **9-21, 19 363, 1 029** | 2, 4, 5, 7, 8, 9, 10, 12, 14, 18, 26, 28, 29, 30 (quatorze) | `Kennen` (Champion) jouée aux quatorze ; sur 29 graines (31 fois), son `[Flow]` accordé résolu 7 fois ; Matriarch sur 22 graines |
| Endless Jinx | 10-20, 20 798, 1 096 | **8-22, 20 419, 1 116** | 3, 4, 5, 6, 10, 13, 15, 17, 19, 20, 23, 24, 25, 28 (quatorze) | `Kennen` jouée aux quatorze ; sur 25 graines (50 fois), son `[Flow]` accordé résolu 12 fois |
| Shen Champion Deck | 6-24, 16 895, 923 | **7-23, 16 953, 940** | 4, 17, 28, 30 (quatre) | `Lacerate` jouée aux quatre ; jouée sur 8 graines (16 fois) |

**Toute graine déplacée a joué une carte de la task** (aucune exception sur 75). Le coût additionnel optionnel de `Gust
Monk` est rarement payé par la politique d'aveu du profil, donc son Banish est rare : ce qui déplace les graines est
d'abord l'unité jouée (2 Energy) et ses Moves. La mesure ne juge pas les paires : elle dit qu'une carte refusée est
désormais jouée. Séries « avant » / « après » : dans `var/measure-before/` et `var/measure-after/` du worktree (non suivis).
**0 gel sur 480 parties retenues** (« Terminées 30/30 » et « sans gagnant : 0 » partout).

<a id="gardes-198"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 246 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 236 à l'entrée, +10 (`VendettaRanksNinetyNineToOneHundredThirteenTest` +10, `RiftboundEffectCompilerTest` : `flow` quitte les mots-clefs sans lecteur, +1, −1 ligne du provider) ; recensements tenus (`RiftboundPlayableCardsTest` : +6 dans les deux listes, 14 → 13 lignes « *you may* » ; `RiftboundUseRestrictionTest` : `Matriarch` offrable ; `RiftboundActivationWindowsTest` : `Zed` ×2 ; `CardChangesZoneTest` : `Shadows of the Past` entre ; `DiscardWithoutATargetTest` : `Minah` entre ; `GameSessionUnplayableHandTest` → `Ocean Drake`) |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 246) |
| `make js-check` / `make js-test` | verts (287 / 287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 125 (ADR 0124) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis pour chaque paire
`riftbound:game:measure --no-debug --deck1=… --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-ven-198"></a>
## Le relevé de VEN restant — ce sur quoi la 199 se cadre (`main` + task-198)

Le rang 22 (`Endless Riches`) a sa task dédiée (task-194 `#endless-riches-194`) ; `Crumbling Sands` (39) et `Decree of
Focus` (40) attendent chacune une tranche avec sa grammaire (task-195) ; `Mel` (69) une tranche moteur (task-196) ; `Wild
Claw` (89) et `Stargazer` (98) une tranche de grammaire chacune (task-197) ; `Lacerate` (127) est entrée ici ; la 199 part
du rang 114.

**41 impressions VEN refusées (31 noms)**, par motif : `unsupported_ability` 19, `unsupported_node` 8, `targeting_effect` 7, `unsupported_trigger` 6, `unsupported_field` 1.

Par tranche de rang : 1–50 : 3, 51–100 : 4, 101–150 : 15, 151–200 : 19.

| Rang | Carte | Refus | Détail | Texte |
|---|---|---|---|---|
| 22 | `ven-022-166` Endless Riches | `targeting_effect` | `banish:determiner:all` | When you play this, banish your hand and trash, then [Burn 7]. Skip your Draw Phase. You may play cards from your trash. If a card would go to your trash from a… |
| 39 | `ven-039-166` Crumbling Sands | `unsupported_node` | `conditional:event_occurred:card_played` | [Reaction] (Play any time, even before spells and abilities resolve.) Counter a spell if an opponent has played another spell this turn. |
| 40 | `ven-040-166` Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a friendly unit that's in combat with an enemy Fury (:rb_rune_fury:) unit or that's… |
| 69 | `ven-069-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: (:rb_energy_3:: Empower me. Use only if not Empowered.) [Empowered][>] Your spells and abilities can't be coun… |
| 69 | `ven-069a-166` Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | When you play me, draw 1. [Empower] :rb_energy_3: [Empowered][>] Your spells and abilities can't be countered. If a spell or ability you control would give -:rb… |
| 89 | `ven-089-166` Wild Claw | `targeting_effect` | `optional:empower:determiner:self` | Look at the top 5 cards of your Main Deck. You may banish a unit or gear from among them and play it, reducing its Energy cost by :rb_energy_5:. Recycle the res… |
| 98 | `ven-098-166` Stargazer | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | Spells with [Flow] you play from your trash cost :rb_energy_2: less, to a minimum of :rb_energy_1:. |
| 114 | `ven-114-166` Kharox | `targeting_effect` | `optional:sequence` | [Empower] :rb_energy_6::rb_rune_chaos::rb_rune_chaos: (:rb_energy_6::rb_rune_chaos::rb_rune_chaos:: Empower me. Use only if not Empowered.) When I become [Empow… |
| 115 | `ven-115-166` Ocean Drake | `targeting_effect` | `optional:return:filter:lacksTags` | You may play me to an open battlefield. When you play me, you may return a non-Dragon unit to its owner's hand. |
| 117 | `ven-117-166` Disciple of Shen | `unsupported_ability` | `static:target:self` | [Hidden] (Hide now for :rb_rune_rainbow: to react with later for :rb_energy_0:.) I have [Shield 3] while I'm at a battlefield with exactly one other unit you co… |
| 119 | `ven-119-166` Keeper of Law | `unsupported_ability` | `static:cost_modifier:condition:existence:battlefield:controller:friendly` | I cost :rb_energy_2::rb_rune_order: less if you control a battlefield with exactly two units there. |
| 125 | `ven-125-166` Hungry Wolf | `unsupported_node` | `modifier:permission:activate_this_ability` | :rb_rune_order:: Ready me and give me +1 :rb_might: this turn. Use only if you've chosen an enemy unit this turn and only once each turn. |
| 129 | `ven-129-166` Sacred Protector | `unsupported_ability` | `static:condition:unresolved` | I don't deal combat damage unless I'm at a battlefield with exactly one other unit you control. |
| 130 | `ven-130-166` Aurok General | `unsupported_ability` | `static:empowered:target:each` | [Empower] :rb_energy_3::rb_rune_order: (:rb_energy_3::rb_rune_order:: Empower me. Use only if not Empowered.) [Empowered][>] Your units that are [Empowered] hav… |
| 132 | `ven-132-166` Fallen Feline | `unsupported_node` | `name_tag` | When you play me, name a spell. While I'm at a battlefield, opponents can't play spells with that name. |
| 134 | `ven-134-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) I can be [Empowered] up to three times. I have +2 :rb_might: for each time I'm [Empowered]. While I'm [Empo… |
| 137 | `ven-137-166` Shady Spectacles | `unsupported_ability` | `static:choose` | [Equip] :rb_energy_1::rb_rune_order: (:rb_energy_1::rb_rune_order:: Attach this to a unit you control.) As this is attached to a unit, choose another friendly u… |
| 139 | `ven-139-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: (:rb_energy_3::rb_rune_rainbow:: Empower this. Use only if not Empowered.) [Action][>] :rb_exhaust:: If it's your turn,… |
| 142 | `ven-142-166` Dominus | `unsupported_node` | `grant_ability:activated` | [Action] (Play on your turn or in showdowns.) This turn, double a unit's Might and give it ":rb_rune_rainbow::rb_rune_rainbow:: Ready me." |
| 143 | `ven-143-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. (I become Empowered if I'm not already.) [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 145 | `ven-145-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 149 | `ven-149-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: (:rb_energy_2::rb_rune_rainbow::rb_rune_rainbow:: Empower me. Use only if not Empowered.) :rb_energy_1… |
| 152 | `ven-152-166` Rebuttal | `targeting_effect` | `choose:unrecorded_restriction` | [Reaction] (Play any time, even before spells and abilities resolve.) Choose a spell with Energy cost no more than :rb_energy_4:.  You may pay :rb_rune_rainbow:… |
| 156 | `ven-156-166` Lightning Rush | `targeting_effect` | `optional:choose:filter:no_type` | Look at the top 3 cards of your Main Deck. You may choose a card from among them and draw it. Put the rest into your trash. [Flow] :rb_energy_2::rb_rune_rainbow… |
| 157 | `ven-157-166` Dragon Roost | `unsupported_ability` | `additional_cost:applies_to_other` | Any player may pay :rb_rune_rainbow::rb_rune_rainbow: as an additional cost to play a Dragon. If they do, they play it to this battlefield. |
| 158 | `ven-158-166` Heisho, Shell of the World | `unsupported_ability` | `static:operation:ignore_keyword` | Players ignore [Deflect] while paying for spells and abilities choosing something here. |
| 160 | `ven-160-166` Mystic Vortex | `unsupported_ability` | `static:cost_modifier:filter:hasKeywordIds` | During showdowns here, cards with [Reaction] cost :rb_rune_rainbow: more to play. (Hidden cards have [Reaction].) |
| 161 | `ven-161-166` Piltovan Forge | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | While you control this battlefield, the first friendly gear activated ability played each turn costs :rb_energy_1: less. |
| 162 | `ven-162-166` Protective Sands | `unsupported_node` | `conditional:branch:cost_gated:suspends` | When you conquer here, if you control 4 or fewer runes, you may pay :rb_energy_1: to draw 1. |
| 163 | `ven-163-166` Risen Altar | `unsupported_ability` | `static:cost_modifier:appliesTo:ability_activation_cost` | [Empower] costs of your units here cost :rb_energy_1: or :rb_rune_rainbow: less. |
| 164 | `ven-164-166` Sandswept Tomb | `unsupported_ability` | `static:cost_modifier:filter:targetsFilter` | Each spell that chooses one or more units here that are friendly to it costs :rb_rune_rainbow: less. |
| 166 | `ven-166-166` Threshold of the Gray | `unsupported_field` | `add_resource.source` | When combat starts here, the attacker and defender each [Add] :rb_energy_1:. |
| 185 | `ven-185-166` Kayle, Justified | `unsupported_ability` | `static:granted_permission:be_empowered_again` | [Empower] :rb_energy_3: (:rb_energy_3:: Empower me.) I can be [Empowered] up to three times. I have +2 :rb_might: for each time I’m [Empowered]. While I'm [Empo… |
| 189 | `ven-189-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready i… |
| 189 | `ven-189-star-166` Rogue Assassin | `unsupported_node` | `conditional:named:is_your_turn` | [Empower] :rb_energy_3::rb_rune_rainbow: [Action][>] :rb_exhaust:: If it's your turn, move a friendly unit in a showdown to base and if I'm [Empowered], ready i… |
| 191 | `ven-191-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 191 | `ven-191-star-166` Master of Shadows | `unsupported_trigger` | `filter.ownedBy` | When you banish a card you own, empower me. [Action][>] Disempower me, :rb_exhaust:: Discard 1, then draw 1. |
| 192 | `ven-192-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 192 | `ven-192-star-166` Curator of the Sands | `unsupported_trigger` | `filter:none` | When you play a unit, gear, or activated ability with Energy cost :rb_energy_7: or more, you may exhaust me to ready up to 2 runes. |
| 194 | `ven-194-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: :rb_energy_1:, :rb_exhaust:: Ready a gear. [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gear. |
| 194 | `ven-194-star-166` Defender of Tomorrow | `unsupported_ability` | `static:empowered:activated` | [Empower] :rb_energy_2::rb_rune_rainbow::rb_rune_rainbow: :rb_energy_1:, :rb_exhaust:: Ready a gear. [Empowered][>] :rb_energy_1:, :rb_exhaust:: Ready 2 gear. |

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/moteur/04-cout-en-resolution.md` — `#le-cout-impose-qui-designe`.
- `src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md` — `#chaque-siege-defausse`.
- `src/Plugin/Riftbound/.agent/moteur/09-banish-burn-zones-controle.md` — `#tous-les-trashes`, `#les-cartes-brulees`.
- `src/Plugin/Riftbound/.agent/moteur/10-ciblage.md` — `#quelque-chose-ici`, `#echanger-avec-le-designe`.
- `src/Plugin/Riftbound/.agent/moteur/11-conditions-de-plateau.md` — `#la-might-dun-designe`.
- `src/Plugin/Riftbound/.agent/moteur/13-permissions.md` — `#un-flow-accorde`.
- `src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md` — `#la-zone-du-designe` ; `MOTEUR_INDEX.md` régénéré.
- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.87** de la table des versions d'état (ADR 0124).
- Aucune remontée d'écran (`plateau.md` inchangé) : la défausse de chaque siège passe par l'attente `EachSeatChoice`
  existante (masquée à l'autre siège), le `[Flow]` accordé par l'offre du Trash existante. `.agent/mesures.md`,
  `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
