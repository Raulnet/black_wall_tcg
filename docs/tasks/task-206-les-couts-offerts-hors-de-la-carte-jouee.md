# Task 206 — Les coûts offerts hors de la carte jouée

**Cadrée le 2026-10-08**, plan 31. Le regroupement n°5 de la 201 : aujourd'hui, **l'offre de jeu est une liste de formes
de la carte jouée seule** — son coût imprimé, ses coûts alternatifs imprimés (`[Flow]`, `[Legion]`, `[Hidden]`), ses
`[Repeat]` à une instance. Quatre textes sur deux Sets demandent que l'offre vienne **d'ailleurs** : d'une autre carte
(un lieu), d'une condition du tour (Jhin), de plusieurs instances d'un même mot-clef (Curtain Call), d'une passive du
Board qui accorde un mot-clef à une carte en MAIN (Syndra). Règles du plan inchangées ; **tout ce qui change la forme du
geste de jeu a une remontée d'écran** (`plateau.md#une-seconde-forme-du-geste-de-jeu`, 193) — zéro ligne de JS ici.

## Le fait

| Carte | Set / rang | Refus | Laissé par | D'où vient l'offre |
|---|---|---|---|---|
| Dragon Roost (`ven-157-166`) | VEN 157 | `unsupported_ability: additional_cost:applies_to_other` | 201 (écart n°5) | un battlefield, pour TOUT joueur, et le paiement impose la Location |
| Jhin, Meticulous Killer ×2 (`unl-089`, `unl-089a`) | UNL 89 | `unsupported_ability: static:cost_gated` | 193 (écart n°2) | une condition du tour (« *spent [4] or more to play a spell* ») ouvre un coût alternatif |
| Curtain Call (`unl-182-219`) | UNL 182 | `unsupported_ability: additional_cost:repeat:instances` | 191 (écart n°4) | trois `[Repeat]` à coûts distincts, combinables, un mode par exécution |
| Syndra, Transcendent (`unl-146-219`) | UNL 146 | `unsupported_keyword: grant_keyword:repeat` | 191 (écart n°5) | une passive du Board accorde `[Repeat] [2][Chaos]` à vos sorts en main |

> **Dragon Roost** — *Any player may pay [A][A] as an additional cost to play a Dragon. If they do, they play it to this
> battlefield.*
>
> **Jhin, Meticulous Killer** — *[Vision] / If you've spent [4] or more to play a spell this turn, you may play me for
> [Mind].*
>
> **Curtain Call** — *[Repeat] — [1] / [A] / [1][A] (You may pay each additional cost to repeat this spell's effect.) /
> Choose one you haven't already chosen — Draw 1. / Deal 2 to a unit at a battlefield. / Deal 3 to a unit at a base. /
> Give a unit at a battlefield -4 [M] this turn.*
>
> **Syndra, Transcendent** — *While I'm in a showdown, your spells have [Repeat] [2][Chaos].*

## Les pièces

1. **L'offre cesse d'être une liste de formes de la carte seule** — `RiftboundPlayableCards` compose pour une carte en
   main : ses formes imprimées + les formes **accordées** par le Board (une passive qui porte sur « *your spells* » /
   « *a Dragon* ») + les formes **ouvertes** par un fait du tour. Une forme a une **provenance** (la carte, un objet du
   Board, le registre) ; l'identifiant `play:` la porte ; `PlayCard::begin()` la reconnaît et la vérifie à l'étape 2
   (356.2.b.1 « *or another card* » — un coût additionnel offert par une autre carte se déclare à l'étape 2). **Un
   champ de l'item, donc un schéma d'état** et son ADR.
2. **Dragon Roost** — le coût additionnel OPTIONNEL d'un lieu, pour tout joueur (190.6 : « *any player* » est écrit), et
   sa conséquence : le paiement **impose la Location** (355.2.b — la Location se choisit à l'étape 2, ici elle est
   forcée). Un `[Dragon]` est un tag (`$tags`).
3. **Jhin** — un coût alternatif depuis la MAIN pour la même instance (366.2.a), ouvert par le fait « *spent [4] or more
   to play a spell this turn* » : le registre du tour porte-t-il le **total payé** par sort (356.5) ? Relever ; sinon
   c'est un `EventFact` de plus sous le même schéma. L'offre liste deux formes pour la même instance (`play:` ×2) : la
   **remontée d'écran** de la 193 s'applique telle quelle.
4. **Curtain Call** — trois instances de `[Repeat]` (820.1.c.2, 820.3) : l'offre en **combinaisons** (chaque
   sous-ensemble payable : 7 formes), et **un mode par exécution** (355.3 : « *Choose one you haven't already chosen* »
   — chaque répétition choisit un mode non encore pris). `[Repeat]` à une instance existe (le compte de répétitions) ;
   généraliser à N instances à coûts distincts.
5. **Syndra** — un mot-clef **accordé par une passive du Board à une carte en main** (366.2.a, 308.1 « *While I'm in a
   showdown* ») : la grammaire perd « *[2][Chaos]* » (le coût du `[Repeat]` accordé — à capturer dans `grant_keyword`),
   et l'offre lit les passives du Board (la pièce 1) avant de lister les formes. Puis les combinaisons de Curtain Call
   servent (un sort qui a déjà un `[Repeat]` imprimé en gagne un second).

## Ce qui existe (fichiers)

- `RiftboundPlayableCards`, `PlayCard::begin()`, `AlternatePlayCost` (Flow 198, Legion 179, TrashPermission 202),
  `permittedCostOf()` (202 : une permission du Board ouvre une origine — la même idée, pour une FORME) ;
- `[Repeat]` à une instance (820), le compte de répétitions, les modes (355.3) ;
- `CostGatedInstruction` (198, 201 `$guard`), le registre du tour, `ability_activated` ;
- `SourceIsInShowdown` (201), `grant_keyword` (la grammaire), `PrintedOnlyKeyword` (201) ;
- `Battlefield`, la Location choisie à l'étape 2 (355.2.b), `#le-carton-dun-lieu` (201) ;
- `plateau.md#une-seconde-forme-du-geste-de-jeu` (193) ; la table des versions d'état.

## Tranches

- **T1 — la provenance d'une forme** : `RiftboundPlayableCards` compose, l'item la porte, **le schéma et son ADR**, les
  tests du mécanisme (une forme accordée apparaît, disparaît avec sa source, se vérifie à l'étape 2).
- **T2 — Dragon Roost et Jhin** : le coût additionnel d'un lieu avec la Location imposée ; le coût alternatif sous
  condition du tour (l'`EventFact` de total payé si le registre ne l'a pas) ; leurs tests.
- **T3 — Curtain Call et Syndra** : N `[Repeat]` en combinaisons et le mode par exécution ; le `[Repeat]` accordé avec
  son coût capturé ; leurs tests (Syndra en showdown : un sort à `[Repeat]` imprimé liste 3 formes).
- **T4 — la mesure** : couverture globale ET par Set ; les listes (`grep -l`, MainDeck — les listes Jhin et Syndra ;
  Dragon Roost dans les listes Dragon) ; Lux / Garen identique ; 0 gel ; **le nombre de formes offertes par geste** avant
  / après (une offre qui explose en combinaisons est une mesure à publier).
- **T5 — la documentation**, `plateau.md` (chaque nouvelle forme à l'écran), playbooks rejoués, le relevé des restantes.

## Sortie attendue

−5 (VEN −1, UNL −4). **Un schéma d'état** (la provenance d'une forme sur l'item ; l'`EventFact` de total payé s'il
manque) et son ADR. Aucun ⚖️ connu ; **un point à nommer** : l'offre en combinaisons de Curtain Call avec Syndra en
showdown (4 instances → 15 formes) — si ça pèse sur le CPU, c'est une mesure, pas un seuil.

## Livrée

Worktree `agent-a1e2c7d5dc6aa0077` (branche `worktree-agent-a1e2c7d5dc6aa0077`), **opus-moteur**, 2026-10-08, sur `main`
`e1706860` (le worktree était créé sur `258e9c64`, une base de la task-100 : remis à `e1706860` avant toute chose).
**Les cinq impressions entrent : VEN refusées 5 → 4, UNL 10 → 6** ; couverture 241 / 996 / 130 → **242 / 1000 / 125**
([`#couverture-206`](#couverture-206)). **Schéma d'état 1.92** et son
**[ADR 0132](../adr/0132-schema-1-92-la-provenance-d-une-forme-du-geste-de-jeu.md)** ; **CardAst 2.177** et son
**[ADR 0133](../adr/0133-cardast-2-177-les-instances-de-repeat-et-l-idiome-qui-les-borne.md)** (le prochain ADR est
**0134**, le prochain schéma d'état **1.93**, le prochain CardAst **2.178**). Aucun ⚖️.

- **T1 — la provenance d'une forme** (`e4588350`). `FormProvenance` (un objet du Board, ou le registre du tour ; la carte
  est l'absence), écrite en queue de l'identifiant derrière un `@` (`RiftboundTurnActions` `#la-provenance`), portée par
  l'offre (`RiftboundPlayableCard::provenancesFor()`, `isTheForm()`, `RiftboundPlayableCards::find()`) et par l'item
  (`ChainItem::$provenances`, `#la-provenance-de-la-forme`) ; `PlayCard::begin()` la vérifie à l'étape 2
  (`#la-provenance` : déclarée = offerte, objet encore sur le Board, sinon 356.2.b.1 `additional_cost_not_offered`).
  Aucune carte n'entre ; Lux / Garen identique graine par graine avant la suite.
- **T2 — Dragon Roost et Jhin** (`dba6f9ba`). Le coût optionnel qu'un LIEU offre à tout joueur se lit
  (`AdditionalCostShape::offeredOf()` `#le-cout-dun-autre`, `OfferedAdditionalCost`, `AdditionalCost::Offered`), clefé par
  la Location qu'il impose (`RiftboundPlayableCards` `#le-cout-dun-lieu`) et vérifié à l'étape 2 (`PlayCard`
  `#la-location-imposee`, 355.2.b). Le coût qu'un fait du tour ouvre se lit (`RiftboundEffectCompiler`
  `#un-cout-ouvert-par-le-tour`, `OpenedAlternateCost`, `AlternatePlayCost::OpenedThisTurn`) et fait offrir une SECONDE
  forme de la même instance (`play:{id}@turn`, `#une-forme-ouverte-par-le-tour`), relue sous son coût par `pending()`.
- **T3 — Curtain Call et Syndra** (`89f25439`). Grammaire (CardAst 2.177) : `modeRestriction: not_already_chosen`, une
  instance de `[Repeat]` à deux ressources garde les deux, le coût d'un `[Repeat]` accordé est relevé en `grantedCost`.
  Moteur : les instances en liste (`AdditionalCostShape` `#les-instances`, `[A]` compris), offertes en combinaisons
  (`RiftboundPlayableCards` `#les-combinaisons-de-repeat`, clef `repeat.{rangs}`, `ChainItem::REPEAT_INSTANCES`), une
  exécution de plus par instance payée et un mode par exécution (`RiftboundEffectCompiler` `#un-mode-par-execution`,
  `ModeQuestion::$excludedModes`), le `[Repeat]` accordé par une passive du Board à un sort en main
  (`#un-repeat-accorde-par-une-passive`, `GrantedRepeat`, provenance la source).
- **T4 — la mesure** ([`#cpu-206`](#cpu-206)) et **T5 — la documentation** (ce dossier, la ligne 1.92 de la table des
  versions, `plateau.md` `#une-seconde-forme-du-geste-de-jeu`, `moteur/02` `#la-provenance-dune-forme`, le
  [relevé des 10 restantes](#releve-206)), en un commit.

Les parties scénarisées : `FormProvenanceTest` (8 — l'identifiant, l'item, l'étape 2), `CostsOfferedElsewhereTest` (6 —
Dragon Roost offert à tout joueur et à son seul lieu, payé puis entré au lieu, la Location vérifiée ; Jhin offert deux
fois une fois [4] dépensés, joué pour [Mind]), `RepeatInstancesAndGrantedRepeatTest` (9 — trois instances en sept
combinaisons, la borne des modes jouables, la combinaison inscrite, un mode par exécution sans reprise, Rocket Barrage
libre de reprendre, Syndra en showdown, Curtain Call sous Syndra, la borne des domaines).

<a id="ecarts-206"></a>
### Écarts au cadrage, nommés

1. **Trois numéros du cadrage sont faux ou incomplets.** « *190.6 : « any player » est écrit* » — la 190.6 dit le contrôle
   des capacités d'un Battlefield ; c'est la 190.6.a qui laisse une capacité nommer son utilisateur (« *unless that
   ability indicates another player does* »), la 356.2.b.1 qui dit « *or another card* ». Pour Jhin, la 366.2.a dit où la
   passive s'applique ; le coût « *for [Mind]* » qui remplace l'imprimé est la **356.1.a**. Le « 308.1 » de Syndra
   définit le Showdown State ; le prédicat de la source est la 343.1 (`SourceIsInShowdown`). Relus aussi : 355.2.a,
   355.2.b, 355.3, 355.15, 356.1.b, 356.2.a.1, 356.2.b.1, 366.1, 366.2, 820.1, 820.1.c, 820.1.c.2, 820.1.c.3, 820.1.d,
   820.2, 820.2.a, 820.3, 820.3.a, 135.2.e.5.
2. **Aucun `EventFact` de plus pour Jhin** : le registre du tour porte l'Energy payée sur le `card_played` d'un sort
   depuis la 1.42, et la même phrase (`Prepared Neophyte`) se lit déjà par `ResourceSpentThisTurn` (la somme du tour,
   lecture de la task-131). Jhin la relit par le même lecteur — une lecture « par sort » ferait deux lectures de la même
   phrase.
3. **Un second numéro de schéma** : la grammaire de Curtain Call demandait une valeur d'enum (`not_already_chosen`), donc
   **CardAst 2.177 et l'ADR 0133** en plus de la 1.92 / ADR 0132 que le cadrage annonçait.
4. **La correction de grammaire est générique et touche quatre autres cartes** : « *[Repeat] [1][A]* » perdait son `[A]`
   parce que `KeywordAbilityResolver` ne gardait que le premier coût d'une instance ; `Piercing Light`, `Rocket Barrage`,
   `Bellows Breath` et `Danger Zone` payaient leur `[Repeat]` sans son Power. Diff CardAst corpus entier : six artefacts
   ([`#cardast-206`](#cardast-206)). Deux sont dans des listes jouées (`Danger Zone`, `Bellows Breath`) : mesurées, aucune
   graine ne bouge.
5. **« 4 instances → 15 formes »** : le cadrage comptait les 2^4 − 1 = 15 combinaisons ; l'offre en sert **14**, plus la
   nue — 15 formes en tout —, parce que la combinaison des quatre ferait cinq exécutions pour quatre modes et que « *one
   you haven't already chosen* » n'aurait plus de réponse à la cinquième (355.8) : l'offre borne les combinaisons au
   nombre de modes jouables. Sans Syndra, 8 formes (la nue et 7).
6. **Une exécution répétée choisit SON mode, pour toute carte modale** (820.2.a) : la concaténation de la task-82
   recopiait la branche retenue. Seul `Rocket Barrage` (l'exemple même de la 820.2.a) partageait la forme ; il n'est
   joué qu'au Sideboard d'une liste.
7. **Une borne de `CardCost` nommée** : `[2][Chaos]` accordé par Syndra à un sort qui paie déjà un Power d'un AUTRE
   domaine fait un Power « un de chaque » que `CardCost::isRepresentable()` refuse — la forme n'est pas offerte (moins que
   la carte). `CardCost::plus()` ne fond plus les domaines d'un côté sans Power quand l'autre en a (un sort Mind sans
   Power reçoit le `[Repeat]` Chaos) ; deux côtés sans Power fondent comme avant. Les cinq paires mesurées n'ont pas bougé.
8. **Au plus un coût déclaré par pose** (`RiftboundPlayableCard` `#au-plus-un`, inchangé) : le coût de Dragon Roost ne se
   combine pas avec un `[Accelerate]` (deux Dragons du corpus le portent, `Blazing Scorcher`, `Eclipse Dragon`), ni un
   `[Repeat]` avec un coût de carte. Un lieu qui offrirait un AUTRE montant à la même carte qu'un second lieu est écarté
   (aucun occupant). Offert aux seules unités (« *play it to this battlefield* » donne une Location) — les 21 Dragons du
   corpus sont des unités.
9. **Les formes accordées d'avant gardent leur identifiant sans provenance** (`[Accelerate]` hors de la main, task-164 ;
   `[Repeat]` d'une fenêtre, task-166) : l'écran les compose déjà, et cette task n'écrit aucune ligne de JS. Les nouvelles
   formes sont servies avec `offeredBy` et `repeatInstances` (`RiftboundSeatGestures`) ; aucun écran ne les compose
   encore (`plateau.md` `#une-seconde-forme-du-geste-de-jeu`).
10. **Aucune liste ne joue les quatre cartes** (`grep -il` sur les 37 `Resources/Decks/*.txt`, MainDeck et Sideboard ;
    aucune liste ne porte `Dragon Roost`) : la référence et les quatre listes que la correction de grammaire touche se
    mesurent ; les tests tiennent lieu de parties scénarisées.
11. **Le relevé d'entrée a été REFAIT avant la première ligne** ([`#releve-entree-206`](#releve-entree-206)) : il retrouve
    les 15 et RAD 12 · 50 · 115.
12. **Les tags se comparent sans la casse** (`OfferedAdditionalCost::admits()`) : l'artefact écrit « *Dragon* » tel
    qu'imprimé, le lecteur des caractéristiques imprimées rend `dragon`.

<a id="mesures"></a>
## Mesures

<a id="releve-entree-206"></a>
### Le relevé d'entrée — `main` `e1706860`, avant toute ligne de code

`make effects-coverage` et `var/set-coverage.php` : **241 / 996 / 130** (dont 4 déclencheurs inertes, 2 instructions
inertes) ; OGS 9 · 15 · 0, OGN 84 · 269 · 0, SFD 45 · 243 · 0, **UNL 52 · 226 · 10**, **VEN 39 · 193 · 5**, RAD 12 · 50 · 115
(Set partiel, non touché). **15 impressions refusées sur les cinq Sets publiés** — les cinq de la task sous leur nom :

| Carte | Refus d'entrée |
|---|---|
| `ven-157-166` Dragon Roost | `unsupported_ability` · `additional_cost:applies_to_other` |
| `unl-089-219`, `unl-089a-219` Jhin, Meticulous Killer | `unsupported_ability` · `static:cost_gated` |
| `unl-182-219` Curtain Call | `unsupported_ability` · `additional_cost:repeat:instances` |
| `unl-146-219` Syndra, Transcendent | `unsupported_keyword` · `grant_keyword:repeat` |

Les 10 autres sont celles du [relevé de sortie](#releve-206), inchangées.

<a id="couverture-206"></a>
### La couverture — `make effects-coverage`, et par Set (`var/set-coverage.php`)

| | avant (`e1706860`) | après T1 (`e4588350`) | après T2 (`dba6f9ba`) | après (`89f25439`) |
|---|---|---|---|---|
| global (avec effet / sans effet / refusées) | 241 / 996 / 130 | 241 / 996 / 130 | 241 / 999 / 127 | **242 / 1000 / 125** |
| dont déclencheur inerte · instruction inerte | 4 · 2 | 4 · 2 | 4 · 2 | 4 · 2 |
| UNL (288) | 52 · 226 · 10 | idem | 52 · 228 · 8 | **53 · 229 · 6** |
| VEN (237) | 39 · 193 · 5 | idem | 39 · 194 · 4 | **39 · 194 · 4** |
| OGS · OGN · SFD | 0 · 0 · 0 refusées | idem | idem | 0 · 0 · 0 refusées |
| RAD (177, non touché) | 12 · 50 · 115 | idem | idem | 12 · 50 · 115 |

`Curtain Call` entre « avec effet » (un sort) ; `Dragon Roost`, les deux `Jhin` et `Syndra` « sans effet » (un lieu, des
unités dont la capacité est une passive de coût).

<a id="cardast-206"></a>
### Le diff CardAst — corpus entier, liaisons et version canonisées

Copie des 1 367 artefacts avant toute ligne, régénération après la tranche de grammaire (T3), comparaison fichier par
fichier (`binding_N` / `cost_binding_N` et `schemaVersion` canonisés) : **six artefacts** — `unl-182-219` (la troisième
instance garde son `[A]`, `modeRestriction: not_already_chosen`), `unl-146-219` (`grantedCost` [2][Chaos]), `sfd-023-221`
(+[Fury]), `sfd-077-221` (+[Mind]), `sfd-080-221` (+[Mind]), `sfd-182-221` (+[A]). T1 et T2 ne touchent aucun artefact.
`make ast-report` : 98 `UNRESOLVED_NODE`, 26 cartes à `_unparsedContext` — identiques ; **134 → 133 cas** sur 5
catégories, `SILENT_DISCARD` 6 → 5 (`SequenceEffectParser::choiceModeRestriction` 1 → 0 : la restriction de Curtain Call
est représentée).

<a id="cpu-206"></a>
### Les paires CPU — `riftbound:game:measure --no-debug --runs=30`, `deck_plan`, graines 1..30, `-d memory_limit=2G`

Listes qui jouent les cinq impressions : **aucune** (écart n°10). Listes que la correction de grammaire touche (MainDeck) :
`Danger Zone` (`Rumble Champion Deck` ×1, `Rumble Mecha Zero Battering Ram` ×3), `Bellows Breath` (`Kai Sa Daughter Of
The Void By Prohell` ×1, `Jayce Aurora Blue 1` ×2). « Avant » rejoué dans le worktree après commit, sur `Game/`, `Service/`,
`Ast/` et `Resources/Schema/` de `e1706860`, artefacts et index régénérés ; « après » sur `89f25439`. Lux / Garen aussi
rejouée après T1 (`e4588350`) : identique.

| Paire (contre Garen Proving Grounds) | avant (V / D, pas, cartes jouées) | après | Graines déplacées |
|---|---|---|---|
| Lux Proving Grounds | 12-18, 21 614, 1 284 | **12-18, 21 614, 1 284** | aucune — série `21,25,28,18,20,25,23,29,29,33,27,21,22,22,22,19,31,33,19,29,19,20,23,29,19,23,22,33,25,23`, identique à la référence |
| Rumble Champion Deck | 25-5, 19 027, 1 032 | **25-5, 19 027, 1 032** | aucune |
| Rumble Mecha Zero Battering Ram | 27-3, 19 988, 1 062 | **27-3, 19 988, 1 062** | aucune |
| Kai Sa Daughter Of The Void By Prohell | 10-20, 17 718, 1 041 | **10-20, 17 718, 1 041** | aucune |
| Jayce Aurora Blue 1 | 23-7, 28 066, 1 326 | **23-7, 28 066, 1 326** | aucune |

**0 gel sur 330 parties** (« Terminées 30/30 », « sans gagnant : 0 » à chaque passe : Lux / Garen après T1, puis les
cinq paires avant et après).

<a id="formes-par-geste-206"></a>
### Le nombre de formes offertes par geste — une mesure, jamais un seuil

Relevé sur `session_decisions.alternatives` des parties mesurées (siège 0) : un geste est une décision dont l'offre porte
au moins un `play:`, une forme est une entrée `play:`.

| Liste (siège 0) | gestes | formes avant → après | formes par carte offerte | max par carte |
|---|---|---|---|---|
| Lux Proving Grounds | 1 400 | 5 005 → 5 005 | 1,1230 → 1,1230 | 2 → 2 |
| Rumble Champion Deck | 1 108 | 3 861 → 3 861 | 1,2058 → 1,2058 | 2 → 2 |
| Rumble Mecha Zero Battering Ram | 1 141 | 3 534 → 3 534 | 1,2258 → 1,2258 | 4 → 4 |
| Kai Sa Daughter Of The Void By Prohell | 1 123 | 3 995 → **3 991** | 1,2077 → 1,2065 | 4 → 4 |
| Jayce Aurora Blue 1 | 1 419 | 4 560 → **4 541** | 1,2503 → 1,2451 | 2 → 2 |

Les deux baisses sont `Bellows Breath` : son `[Repeat]` coûte désormais son Power Mind (écart n°4), donc la forme
répétée est offerte moins souvent ; le CPU ne la prenait jamais (les séries n'ont pas bougé). Sur les cartes de la task,
hors des listes : `Jhin` 1 → 2 formes une fois le tour ouvert, un Dragon +1 forme au lieu de `Dragon Roost`, `Curtain Call`
8 formes, 15 sous `Syndra` en showdown, un sort Chaos à `[Repeat]` imprimé 2 → 4 sous `Syndra`
(`RepeatInstancesAndGrantedRepeatTest`).

<a id="gardes-206"></a>
### Les gardes d'avant de rendre

| Garde | Résultat |
|---|---|
| `make test` | **4 341 tests, OK** (3 notices PHPUnit, les mêmes qu'à la base) — 4 318 à l'entrée, +23 (`FormProvenanceTest` 8, `CostsOfferedElsewhereTest` 6, `RepeatInstancesAndGrantedRepeatTest` 9) ; les refus nommés des cinq impressions retirés de six recensements (`RiftboundAdditionalCostShapeTest`, `RiftboundPassiveAbilityTest`, `RiftboundRepeatKeywordTest`, `UnleashedRanksHundredFortyFourToHundredSixtyThreeTest`, `UnleashedRemainderPlayAndDamageTest`, `UdyrModesNotChosenThisTurnTest`), les listes jouables du corpus comptent `Jhin` ×2 et `Curtain Call`, le recensement des refus compte deux `additional_cost_not_offered` et deux `illegal_location` de plus |
| `make stan` / `make cs-check` | verts ; `phpstan-baseline.neon` inchangé |
| `make test-suites-check` | vert (4 341) |
| `make js-check` / `make js-test` | verts (287) ; aucun JS touché |
| `make docs-check` / `make moteur-check GAME=riftbound` / `make adr-index` / `make check-anchors` | verts ; `MOTEUR_INDEX` régénéré, l'index des ADR à 134 (ADR 0132, 0133) |
| `make rules-check` | vert APRÈS le dernier commit (recensement des citations régénéré en dernier) |
| `make db-e2e` + `make js-e2e*` | **non joués** (l'e2e se joue sur `main` au merge) |
| `riftbound:playbook:derive` | 37 decks, 0 écrit, 25 inchangés, 12 sans chaîne à dériver — aucun playbook ne bouge |

Rejouer : `make effects-coverage`, `docker compose exec -T php php var/set-coverage.php`, puis
`riftbound:game:measure --no-debug --deck1="…" --deck2="Garen Proving Grounds" --runs=30` (`-d memory_limit=2G`) sur la
base de dev (`make db`, `cache:clear --no-debug`).

<a id="releve-206"></a>
## Le relevé des 10 restantes — ce sur quoi la 207 se cadre (`main` + task-206)

**10 impressions refusées sur les cinq Sets publiés (7 noms)** : OGS, OGN, SFD à zéro ; UNL 6 (4 noms) ; VEN 4 (3 noms).
Chacune garde son refus ; le plan 31 (207 → 209) les prend par regroupement.

| Carte | Nom | Refus | Détail | Task du plan 31 |
|---|---|---|---|---|
| `unl-050-219` | Iascylla | `unsupported_node` | `delayed:applied:suspends:move` | 209 |
| `unl-086-219` | Zilean, Time Mage | `unsupported_ability` | `replacement:card_played` | 209 |
| `unl-139-219` | Bone Skewer | `unsupported_field` | `reveal.from:hand:owner:chosen_opponent` | 208 |
| `unl-199-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `unl-235-star-219` | Deceiver | `unsupported_node` | `optional:discard:suspends` | 208 |
| `ven-040-166` | Decree of Focus | `targeting_effect` | `choose:unrecorded_restriction` | 208 |
| `ven-069-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | 207 |
| `ven-069a-166` | Mel, Newly Awakened | `unsupported_ability` | `static:empowered:target:each` | 207 |
| `ven-089-166` | Wild Claw | `targeting_effect` | `empower:determiner:self` | 207 |

La colonne « Task » reprend le [cadrage du plan 31](task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#bilan-cinq-sets).

<a id="journal-des-agent"></a>
## Journal des .agent

- `src/Plugin/Riftbound/.agent/database.md` — la ligne **1.92** de la table des versions (« *toute forme venait de la
  carte jouée, et un `[Repeat]` payé l'était une fois* », ADR 0132), « La dernière est la 1.92 », `FormProvenance::fromId()`
  ajouté aux relectures qui lèvent.
- `src/Plugin/Riftbound/.agent/plateau.md` — `#une-seconde-forme-du-geste-de-jeu` étendue : la forme ouverte par le tour,
  le coût d'un lieu à sa Location, les combinaisons de `[Repeat]`, le `[Repeat]` accordé (remontée, zéro JS).
- `src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md` — `#la-provenance-dune-forme`.
- `MOTEUR_INDEX.md`, `.agent/mesures.md`, `docs/adr/README.md` et `docs/rules-citations.md` régénérés.
