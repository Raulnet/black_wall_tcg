# La borne d'usage — `RiftboundUsageBound`

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

**`maxUses` n'est pas une probabilité**, et c'est pour ça qu'elle a sa propre classe, sa
propre colonne et ce document. Les KPI hypergéométriques demandent tous « vais-je *voir*
cette carte ». Celle-ci demande « combien de fois peut-elle être *exécutée* ». Les mélanger
produirait des nombres faux.


Neuf des dix KPI répondent à **une seule question** : « vais-je *voir* cette carte ? ».
Population finie, tirage sans remise. Le KPI 10 en pose une seconde — « et puis-je la
payer » — mais reste dans le même cadre : deux tirages indépendants qu'on multiplie.

Des mécaniques du jeu échappent à ce cadre, et elles ne s'y échappent pas de la même
façon — les confondre produirait des nombres faux.

<a id="deux-familles"></a>
## Deux familles, pas une

**Famille A — elles changent la population vue. Compatibles avec le modèle.**

| Mécanique | Règle | Effet | État |
|---|---|---|---|
| Pioche (`Draw N`) | 414.2.a et effets de cartes | `cardsSeen` augmente | **Modélisé** via `extraDrawsByTurn` ([les paramètres](README.md#parametres)) |
| **Burn N** : les N cartes du dessus du Main Deck partent au trash | 440 | Retire des cartes de la population **sans les voir** | **Modélisé** (`burnByTurn`) — et sans effet sur les autres KPI, [Burn](usage-bound.md#burn) |
| Recycle : trash → **fond** du Main Deck | 417.1.a | Remet des cartes dans la population piochable | Non modélisé — sans effet sur la *probabilité* en T1–T6, mais porteur pour un moteur ([les boucles de ressources](limits.md#boucles-de-ressources)) |
| Burn out : deck vide ⇒ le trash est recyclé et randomisé | 432.2 | Reconstitue une population piochable | Non modélisé — hors fenêtre |

Le recycle mérite d'être compris avant d'être implémenté : les cartes reviennent **en fond
de deck** (417.1). Sur la fenêtre analysée (10 cartes vues sur 39 au T6), elles ne peuvent
pas être atteintes. Ça ne devient significatif qu'en fin de partie longue, où le burn out
(432.2) rebat le trash dans le deck. Modéliser ça demanderait d'abord d'étendre la fenêtre
d'analyse bien au-delà du T6.

**Famille B — elles changent le nombre d'*usages*, pas la probabilité de voir.
Incompatibles avec le modèle actuel.**

| Mécanique | Règle | Effet réel |
|---|---|---|
| Retour trash → main (« return a spell from your trash to your hand ») | effets de cartes | Une copie déjà vue redevient jouable depuis la main, **autant de fois qu'on la ramène** |
| Jeu direct depuis le trash (« play a spell from your trash ») | effets de cartes | Idem, sans passer par la main |
| **Flow** | 829 | Un coup supplémentaire depuis le trash, qui **bannit** la copie (829.1.b) |

Ces trois-là n'augmentent pas `P(voir X)` : la copie a déjà été vue. Elles augmentent le
nombre d'exécutions qu'on tire de cette copie.

**Le retour en main est le mécanisme central, pas Flow.** Un sort exécuté part au trash
(108.2.b) ; un effet qui l'en ramène le rend jouable à nouveau depuis la main, et la
boucle peut se répéter tant que le deck fournit des retours. Le banish de la règle 829.1.b
ne ferme **que** le coup joué via Flow lui-même — il ne borne pas le cycle
main → trash → main.

Le nombre d'exécutions d'une copie est donc :

```
usages = 1 (depuis la main)
       + R (nombre de retours trash → main effectivement résolus)
       + 1 si la carte a Flow (coup terminal depuis le trash, puis banni)
```

`R` n'est pas une propriété de la carte : c'est une propriété du **deck** et de la partie.

<a id="copies-virtuelles"></a>
## Le piège à ne pas tomber dedans

La tentation évidente est d'ajouter des « copies virtuelles » : une carte avec Flow
compterait double. **C'est faux et ça contaminerait tous les autres KPI.** La loi
hypergéométrique tire dans une population finie sans remise ; un second usage de la même
copie physique n'est pas une seconde copie dans le deck. L'ajouter fausserait à la fois
`K` (copies) et `N` (taille du deck) — or `mainDeckSize` est partagé par tous les KPI, donc
l'erreur se propagerait à la consistance des runes, au flood, au screw risk et au reste.

Et il n'existe pas de constante à mettre à la place : on pourrait croire qu'une carte Flow
vaut « 2 usages » (une fois depuis la main, une fois depuis le trash), mais c'est faux dès
qu'un effet la ramène en main avant. Le plafond n'appartient pas à la carte, il appartient
au deck — voir la boucle mesurable de [la mesure sur le corpus](usage-bound.md#corpus).

<a id="max-uses"></a>
## `maxUses` — **implémenté**

Un axe séparé et explicitement non probabiliste, stocké dans sa propre colonne
`deck_analyse.max_uses`, produit par `RiftboundDeckAnalyse::calculateMaxUses()`.

```
maxUses(X) = copies(X)                                  un coup par copie piochée
           + Σ (copies(enabler) × retours par résolution) chaque retour trash → main qui matche X
           + Σ (copies(enabler) × coups par résolution)   chaque « play » depuis le trash qui matche X
           + copies(X) si X a Flow                       le coup terminal (829.1.b)

maxUses(X) = null                                       si X se rejoue elle-même depuis le
                                                        trash, ou si le deck accorde une
                                                        permission générale
```

Payload par carte ciblée :

| Champ | Sens |
|---|---|
| `copies` | copies piochables dans le main deck |
| `selfReplayable` | la carte porte Flow |
| `selfLooping` | la carte se ramène **elle-même** depuis le trash, sans banish |
| `astAvailable` | un artefact CardAst existe pour cette carte |
| `recursionUses` | usages apportés par les retours trash → main |
| `trashPlayUses` | usages apportés par les « play » depuis le trash |
| `maxUses` | la borne — **`null` = non bornée** |
| `enablers` | quelles cartes l'apportent : `card`, `name`, `copies`, `returns`, `kind`, `guaranteed` |

`enablers` existe pour l'explicabilité : une borne sans la liste des cartes qui la
produisent est un nombre qu'on ne peut ni vérifier ni contester. `kind` (`return` ou `play`)
permet de remonter au texte de la carte qui a produit le chiffre.

**`null` veut dire « pas de borne », pas « pas calculé ».** C'est la conséquence directe de
[le piège des copies virtuelles](usage-bound.md#copies-virtuelles) : il n'existe pas de constante honnête à mettre à la place. Voir [« play depuis le trash »](usage-bound.md#play-depuis-le-trash).

**La récursion est typée.** `Annie, Stubborn` ramène un **sort**, `Cemetery Attendant` une
**unité**, `Aspiring Engineer` un **gear**. Le matching lit le filtre du nœud AST
(`cardTypeIds`, `tags`, `hasKeywordIds`, déterminant `self`) et le confronte aux
classifications de la carte cible plus les mots-clés de son propre AST. Une facette vide du
filtre ne restreint pas ; un déterminant `self` ne matche que sa propre carte.

**Le Chosen Champion compte comme enabler à part**, avec 1 copie et `guaranteed: true`, en
plus de ses copies en main deck : il démarre en Champion Zone et est jouable de là (108.3.d,
420.1.a), donc c'est une activation que la main n'a pas à trouver.

**La borne est optimiste, et c'est assumé** : elle suppose chaque enabler pioché, payé,
résolu, et ciblant cette carte-là. « Return up to two » compte pour 2. Ce qui est
réellement atteint dépend de décisions de jeu — question de simulation, pas de formule
fermée.

<a id="corpus"></a>
## Ce que ça donne sur le corpus

**La boucle mutuelle prédite existe réellement.** Sur « Annie Proving Grounds » :

| Carte | Copies | Récursion | `maxUses` | Apportée par |
|---|---|---|---|---|
| Sai Scout (unité) | 3 | +3 | 6 | Morbid Return ×3 |
| Firestorm (sort) | 3 | +2 | 5 | Annie, Stubborn ×2 |
| **Morbid Return** (sort) | 3 | +2 | 5 | **Annie, Stubborn ×2** |
| **Annie, Stubborn** (unité) | 2 | +3 | 5 | **Morbid Return ×3** |

Chacune ramène l'autre : Annie, Stubborn ramène un sort — donc Morbid Return — qui ramène
une unité — donc Annie, Stubborn. Le modèle hypergéométrique seul comptait ces 5 cartes
comme un usage unique par copie.

**Et la branche Flow tourne enfin sur de vraies données** (mesuré le 2026-08-01, sur les
2 decks Vendetta importés). C'est l'autre moitié de la borne, restée théorique jusque-là :

| Deck | Carte | Copies | `selfReplayable` | `maxUses` |
|---|---|---|---|---|
| Shen | Twilight Shroud / Dragon Form / Lacerate / Shadow Dash | 1 chacune | `true` | 2 |
| Zed | Perfect Execution | 2 | `true` | 4 |
| Zed | Twilight Step | 2 | `true` | 4 |
| Zed | Death Mark | 1 | `true` | 2 |

Aucune de ces 7 cartes n'a d'enabler de récursion dans son deck : leur `maxUses` vient
**uniquement** du coup terminal depuis le trash (829.1.b), soit exactement `2 × copies`.
Les deux axes de la borne sont donc désormais observés séparément sur le corpus — la
récursion sur Annie/Jinx, Flow sur Shen/Zed — ce qui est plus lisible qu'un deck qui
cumulerait les deux.

**Le « play » depuis le trash débloque un cinquième deck** (mesuré le 2026-08-02). Rumble,
Hotheaded — « you may recycle another friendly unit to play a Mech from your trash » — filtre
sur le **tag** `Mech`, pas sur un type, et alimente tout le sous-thème du deck :

| Carte (Rumble Champion Deck) | Copies | `trashPlayUses` | `maxUses` |
|---|---|---|---|
| Dangerous Duo / Gem Jammer / Bubble Bot / Forecaster | 3 chacune | +2 | 5 |
| Ferrous Forerunner / Breakneck Mech | 2 chacune | +2 | 4 |
| Rumble, Hotheaded / Rumble, Scrapper | 1 chacune | +2 | 3 |

Ce deck ressortait auparavant avec `maxUses == copies` partout — pas parce qu'il n'a pas de
récursion, mais parce que la moitié « play » de la famille B n'était pas modélisée.

Sur les 15 decks, **6** ont une borne non triviale : Annie Proving
Grounds (15 cartes sur 15, récursion), Jinx Champion Deck Origin (11 sur 17, récursion),
Rumble Champion Deck (8 sur 19, play depuis le trash), Shen Champion Deck (4 sur 23, Flow),
Zed Champion Deck (3 sur 19, Flow). Les 8 autres ont `maxUses == copies` partout — la borne
est neutre quand le deck n'a ni enabler ni Flow, ce qui est le comportement attendu.

**Le chemin non borné est enfin observé en vrai** (mesuré le 2026-08-03, deck `Endless
Jinx`). Il est resté le dernier mode d'un KPI à n'exister qu'en fixture, exactement là où
était Flow avant les decks Vendetta — et le premier deck à le déclencher répond de la façon
la plus radicale possible :

| | Valeur |
|---|---|
| Cartes distinctes du main deck | 16 |
| Cartes à `maxUses: null` | **16 — toutes** |
| Dont `selfLooping` | 1 (`Super Mega Death Rocket!`) |

**Trois `Endless Riches` suffisent à faire sauter le plafond du deck entier** : la permission
« you may play cards from your trash » n'a ni filtre ni compte, donc elle ne borne plus une
carte mais la liste. C'est ce que la charge utile est censée dire, et c'est la première fois
qu'un vrai deck le dit.

`Super Mega Death Rocket!` est le second axe, et il vaut d'être lu à part : il se rejoue
lui-même sans que rien ne le bannisse (`selfLooping: true`, `selfReplayable: false` — ce n'est
pas Flow, dont la 829.1.b bannit justement la copie rejouée). Sa borne serait `null` même sans
`Endless Riches` — ce que la permission générale masque ici, puisque tout l'est déjà. Un deck
qui jouerait le Rocket **sans** la permission reste donc la mesure isolée qui manque.

<a id="flow"></a>
## État des données (mesuré, 2026-08-02)

**Flow : 15 cartes réelles depuis l'arrivée du set Vendetta (mesuré le 2026-08-01).**
Le mot-clé est défini en règles (829) et présent dans
`Resources/Knowledge/KeywordDictionary.json` (`id: flow`, catégorie `RESOURCE`,
`restrictions: ["Playable from trash", "Banished after resolving"]`,
`modifies: ["cost", "zone_permission"]`).

L'entrée du set `ven-*` dans `cards.normalized.json` (le filtre de
`RiftboundCardNormalizer::isCorpusCard()` excluait `ven-` en le prenant pour un préfixe
placeholder) a enfin fourni les cartes réelles que cette section attendait. Il a fallu
deux choses pour que `RiftboundCardProfile::hasFlow()` les voie :

1. Une branche `flow` dans `KeywordAbilityResolver` — sans elle, les 15 cartes
   produisaient un nœud `unresolved` et **aucun `keywordId`**, donc `hasFlow()` renvoyait
   `false` alors même que les artefacts AST existaient et que `astAvailable` valait `true`.
   Rien ne signalait la dégradation.
2. Un nœud de schéma `AlternatePlayCostAbilityNode` (schéma 2.128) qui porte le
   `keywordId: flow`, le coût Flow, `fromZone: trash` et `thenBanish: true` — la forme
   `effectId: play` + `alternateCost` existante exprime la même sémantique mais ne peut
   pas dire QUEL mot-clé l'accorde, ce que cette section a précisément besoin de savoir.

`hasFlow()` renvoie `true` sur exactement 15 cartes. **Vérifié de bout en bout depuis
l'import des decks Shen et Zed** : la branche `selfReplayable` / « +1 usage terminal depuis
le trash » de [`maxUses`](usage-bound.md#max-uses) s'exécute sur 7 cartes réelles réparties sur 2 decks (tableau [la mesure sur le corpus](usage-bound.md#corpus)).
C'est le dernier point que ce document attendait depuis l'arrivée du mot-clé.

Deux garde-fous couvrent maintenant ce chemin, à deux étages différents :
`VendettaKeywordAbilityTest` vérifie que **les 15 cartes qui impriment `[Flow]` produisent
bien un `alternate_play_cost` porteur du `keywordId`** — la régression silencieuse
possible ici est un retour à une forme sans keyword (un simple `play` depuis le trash
exprime la même sémantique de règles), qui remettrait `hasFlow()` à `false` partout sans
qu'aucun diagnostic ne bronche. `RiftboundRecursionProfilerTest` couvre l'autre axe.

À noter, deux cartes Vendetta *mentionnent* Flow sans l'avoir : `ven-113-166` (« give a
spell in your trash `[Flow]` ») et `ven-098-166` (« Spells with `[Flow]` you play from your
trash cost 2 less »). Elles ne polluent pas `hasFlow()` parce que l'AST écrit un octroi
sous `grantedKeywordId` et une exigence de filtre sous `hasKeywordIds` — jamais sous
`keywordId`, la seule clef que le profileur lit. La séparation est structurelle, pas
chanceuse, mais elle repose sur cette convention de schéma : y toucher rouvrirait un faux
positif sur `maxUses`.

**Le scan AST trouve 9 cartes de récursion, le regex n'en trouvait que 6.** Les deux
manquées justifient à elles seules le choix de la source :

| Carte | Pourquoi le regex la ratait |
|---|---|
| `ogn-252-298` Super Mega Death Rocket! | « return **this** from your trash » — déterminant `self`, effet imbriqué derrière un `discard` |
| `unl-167-219` Starhound | filtre par **tags** (`Bird, Cat, Dog, Poro`), pas par type |

Les 9 cartes et ce qu'elles ramènent :

| Carte | Ramène |
|---|---|
| `ogs-010-024` Annie, Stubborn | un sort |
| `ogn-165-298` Cemetery Attendant | une unité |
| `ogn-170-298` Morbid Return | une unité |
| `sfd-061-221` Aspiring Engineer | un gear |
| `sfd-035-221` Guardian of the Passage | une unité ou un gear |
| `ogn-264-298` Guerilla Warfare | jusqu'à **2** cartes avec le mot-clé `hidden` |
| `unl-167-219` Starhound | une carte taguée Bird / Cat / Dog / Poro |
| `ogn-252-298` Super Mega Death Rocket! | **elle-même** |
| `ven-103-166` Shadows of the Past | jusqu'à **2** unités *(Vendetta)* |

**La 9ᵉ est arrivée sans que rien ne le signale**, et c'est la leçon de méthode de ce
lot. Le test qui « fige les cartes de récursion » n'énumérait que les 8 connues et
vérifiait qu'elles étaient toujours là : un corpus qui en gagne une passe au vert, la
borne de tout deck la contenant change en silence, et ce document se met à mentir.
`RiftboundRecursionProfilerTest` compare désormais la **liste complète** produite en
balayant les 1 180 artefacts à travers le profileur lui-même — pas une réimplémentation
parallèle du prédicat, sinon les deux peuvent diverger.

`ven-103-166` n'est dans aucun des 13 decks importés : aucune borne mesurée en [la mesure sur le corpus](usage-bound.md#corpus) ne
change. C'est ce qui rend le trou instructif plutôt que coûteux — il aurait été invisible
jusqu'au premier deck qui joue la carte.

Ces 9 cartes tournent contre les **vrais** artefacts : une régénération d'AST qui cesserait
de produire ces nœuds casse le test au lieu de fausser silencieusement la borne.

**Limite connue** : une carte dont l'AST perd une partie de son texte peut cacher une
récursion que le walk ne voit pas. La borne est alors **sous-estimée**, jamais sur-estimée.
Le chiffre à surveiller n'est plus le taux de nœuds non résolus — il est à **0 % sur tout le
corpus** depuis un moment — mais celui des nœuds qui résolvent en jetant du texte dans
`_unparsedContext` : **15,2 %** des cartes, mesuré par
`php bin/console app:riftbound:cards:report-unparsed` (`docs/CLAUDE_CODE_HANDOFF.md#metrique`).
Les trois cartes ci-dessus sont exactement ce risque réalisé.

**Autres interactions avec le trash** encore non modélisées (occurrences recomptées sur
les 1 180 artefacts en schéma 2.131, le 2026-08-01) :

| Occurrences AST | Forme | Famille | État |
|---|---|---|---|
| 9 | `return` trash → main | B | **modélisé** |
| 12 | `play` depuis le trash | B | **modélisé** — voir [« play depuis le trash »](usage-bound.md#play-depuis-le-trash) |
| 15 | Flow (`alternate_play_cost`) | B | **modélisé**, et désormais mesuré ([la mesure sur le corpus](usage-bound.md#corpus)) |
| 33 | `recycle` (trash → fond du deck) | A | non modélisé — voir la nuance de [les boucles de ressources](limits.md#boucles-de-ressources) |
| 9 | `burn` (deck → trash) | A | **modélisé** via `burnByTurn` — sans effet sur les autres KPI, [Burn](usage-bound.md#burn) |

<a id="play-depuis-le-trash"></a>
## `play` depuis le trash — **implémenté**, et c'est le déterminant qui tranche

Ce point est resté ouvert avec la formulation « il faut décider si l'enabler apporte un
usage à sa cible ou à lui-même ». **La donnée avait déjà la réponse** : le déterminant du
nœud AST distingue trois cas, et c'est lui qui dit à qui va l'usage. Les 12 occurrences se
répartissent exactement ainsi :

| Déterminant | Cartes | Qui gagne l'usage | Traitement |
|---|---|---|---|
| ciblé (`a`) | 11 — Kai'Sa ×2, Soulgorger, The Harrowing, Rumble ×2, Fizz, Heedless Resurrection, **Spectral Matron, Glasc Mixologist, Undying Loyalty** | les cibles du filtre | `copies(enabler) × 1`, comme un retour |
| `self` | 3 — Immortal Phoenix, Undying Legion, Death from Below | elle-même | **borne nulle** |
| `each` | 1 — Endless Riches | tout le trash | **borne nulle**, pour tout le deck |

<a id="trois-cartes-tardives"></a>
**Les trois dernières sont arrivées par une correction de grammaire, pas par un nouveau
set** (2026-08-02), et c'est la deuxième fois que ce garde rend ce service. Elles disent
toutes « play a unit **with cost no more than [E]3 and no more than [Rainbow]** from your
trash » : tant que la clause de limite de coût n'était pas consommée, tout ce qui la suivait
restait bloqué derrière elle — y compris le `from your trash` qui fait de ces cartes des
enablers. Elles se lisaient donc comme des « play » ordinaires, et la borne d'usage de tout
deck les contenant était **sous-estimée en silence**.

C'est le premier cas où une amélioration du pipeline CardAst change une entrée de KPI plutôt
que la seule qualité de l'AST : `RiftboundRecursionProfilerTest` a échoué au passage suivant
et a nommé les trois cartes. Voir `docs/CLAUDE_CODE_HANDOFF.md#metrique` pour la mesure
avant/après.

**Une des trois est jouée, et c'est ce qui rend le cas instructif** (correction du
2026-08-03 : cette section affirmait le contraire, en contradiction avec
[la mesure sur le corpus](usage-bound.md#corpus) quelques paragraphes plus haut). `Rumble,
Hotheaded` est dans le Rumble Champion Deck, et c'est exactement la carte qui y débloque les
8 bornes non triviales mesurées : la borne de ce deck **était** sous-estimée en silence, elle
ne l'est plus. Les deux autres — `Spectral Matron` et l'impression alternative de Rumble — ne
sont dans aucune liste, donc pour elles la leçon reste celle de `ven-103-166` plus haut : le
trou était gratuit à corriger tant qu'aucun deck ne l'exerçait, et serait devenu coûteux et
invisible au premier qui l'aurait fait.

**Le cas `self` a forcé une correction sur le `return` aussi.** Une carte qui se ramène
elle-même depuis le trash n'a **pas de borne** : rien ne la bannit, donc le cycle
trash → jouée → trash se répète tant que le déclencheur se déclenche et que les ressources
suivent. La version précédente comptait `copies + 1` pour `Super Mega Death Rocket!` — un
chiffre inventé, exactement l'erreur contre laquelle [le piège des copies virtuelles](usage-bound.md#copies-virtuelles) met en garde. `maxUses` vaut
désormais `null`, et `selfLooping` dit pourquoi.

**Le contraste avec Flow est écrit dans les règles, pas choisi** : la 829.1.b **bannit** la
copie jouée pour son coût Flow. C'est ce banish qui fait de Flow un usage supplémentaire
fini plutôt qu'une boucle. Retirer cette ligne des règles rendrait Flow non borné lui aussi
— la distinction tient à un mot du règlement, pas à une convention de ce document.

`Endless Riches` (« You may play cards from your trash », sans filtre ni compte) lève le
plafond du **deck entier** : la permission est résolue une fois pour toute l'analyse, pas
par carte.

Les 12 cartes sont figées dans `RiftboundRecursionProfilerTest` avec le même balayage
corpus complet que les 9 de récursion — l'apparition d'une 13ᵉ casse le test au lieu de
changer une borne en silence.

<a id="ce-qui-reste"></a>
## Ce qui reste

1. **Recycle / burn out** seulement si la fenêtre d'analyse dépasse un jour le T6. Le burn
   rapproche cette échéance ([Burn](usage-bound.md#burn)) sans encore la franchir.
2. ~~**Croiser `maxUses` avec la probabilité de réunir la boucle.**~~ **Fait**
   ([étape 3](roadmap.md#etape-3)) : le KPI 6 émet une combo `recursion` par carte dont un
   autre carte lève la borne — 47 sur le corpus, 49 cartes sur 5 decks. Le piège annoncé ici
   est tenu par la **structure** et non par une phrase : la probabilité part dans
   `comboProbabilities` avec un champ `target`, la borne garde sa colonne et reste un entier,
   et un test vérifie que son payload ne contient ni `probability` ni `byTurn`. Une borne de 5
   atteinte 26 % du temps ne fait pas 1,3 exécution.
3. **Observer une borne nulle sur un vrai deck.** ~~Ce chemin n'est couvert que par des
   fixtures~~ — **plus depuis `Endless Jinx`**, qui porte **16 cartes à `maxUses = null`**,
   les seules du corpus. Cinq decks portent en plus une carte auto-rejouable (Shen 4, Zed 3,
   Jayce, Lux Infinite 1, Kai'Sa). Ce qui reste non observé sur une vraie liste est
   `Endless Riches` et sa permission générale.

*(Les points « vérifier Flow sur un vrai deck » et « `play` depuis le trash », ouverts
depuis la création de ce document, sont clos : voir [la mesure sur le corpus](usage-bound.md#corpus), [« État des données »](usage-bound.md#flow) et [« play depuis le trash »](usage-bound.md#play-depuis-le-trash).)*

<a id="burn"></a>
## Burn : le trash comme seconde zone d'accès — **modélisé**

Vendetta n'a pas seulement apporté Flow, il a apporté de quoi l'alimenter. `Burn N`
(règle 441) met les N cartes du dessus du Main Deck au trash — une auto-meule
**délibérée**, à ne jamais confondre avec le Burn Out de la règle 432 (l'effet de
remplacement du deck vide). 9 cartes du corpus en portent, **toutes Vendetta**, et le deck
Zed en fait un axe de construction assumé :

| Carte | Section | Copies | Effet |
|---|---|---|---|
| Blade Twirler | main | 3 | `Burn 1` sur un joueur au choix, au premier déplacement du tour |
| Shadow Order Disciple | main | 3 | `Burn 1` optionnel en se déplaçant, pour +1 Might |
| Death Mark | main | 1 | `Burn 3`, **et porte Flow** |
| Shadow Temple | battlefield | 1 | `Burn 3` en tenant le lieu |

Le couplage est le point : brûler remplit son propre trash, et Flow rend jouable ce qui
s'y trouve. Death Mark fait les deux sur la même carte.

**Ça ne change aucun KPI, et c'est démontrable.** L'ordre du deck est une
permutation uniforme ; à séquence d'actions fixée jusqu'au tour T, `D` positions du dessus
partent en main et `B` en trash. Par échangeabilité, la probabilité qu'une copie donnée
soit dans les `D` cartes piochées vaut `D / 39` — **indépendante de `B`**. Brûler ne rend
pas une carte plus ni moins probable à piocher ; ça ne fait que consommer du deck en
parallèle. Ajouter un `burnByTurn` qui rognerait `mainDeckSize` serait donc faux, et de la
même famille d'erreur que les « copies virtuelles » de [le piège des copies virtuelles](usage-bound.md#copies-virtuelles).

Ce que ça change est ailleurs, et c'est **implémenté** dans le KPI 10 :

- **Pour une carte Flow, le trash est une zone d'accès, pas un cimetière.** Sa
  disponibilité réelle au tour T est `P(piochée OU brûlée)`, soit un tirage sur `D + B`
  cartes au lieu de `D` — une hypergéométrique parfaitement ordinaire, seule la population
  « sortie du deck » change de définition. C'est le champ `accessible` du KPI 10, égal à
  `inHand` pour toute carte que le trash enterre vraiment, et strictement supérieur pour
  une carte Flow dès que `B > 0`.
- **`probability` ne bouge pas.** Le coup Flow a son **propre** coût (829.1.a), qui vit dans
  l'AST et non sur la ligne de carte : le replier dans `probability` reviendrait à comparer
  deux coûts différents sous un même nombre. Deux champs, deux questions.
- **La borne `maxUses` n'en bouge pas non plus.** Elle est déjà optimiste : elle suppose la
  cible présente dans le trash quand l'enabler se résout ([`maxUses`](usage-bound.md#max-uses)). Le burn ne relève pas la
  borne, il rend cette hypothèse plus réaliste — c'est précisément la distinction que
  [« Ce qui reste »](usage-bound.md#ce-qui-reste)-3 propose d'expliciter un jour, jamais de fondre dans le même nombre.
- **`B` est une entrée de l'appelant, pas une dérivation.** Comme `extraDrawsByTurn` ([les paramètres](README.md#parametres)) :
  la plupart des burns du corpus sont conditionnels ou optionnels (« quand je me déplace,
  vous pouvez… », « en tenant ce lieu »). Estimer combien se déclenchent au tour 3 est une
  hypothèse stratégique, et la coder en dur serait l'heuristique inventée que
  `PROJECT_GUIDELINES.md` interdit. `burnByTurn` vide ⇒ `accessible == inHand` partout : son
  absence veut dire « pas de burn », jamais « un peu de burn par défaut ».

Ordre de grandeur, sur un 3-of au T1 (5 cartes vues sur **39**, la population piochable de
[le modèle de jeu](README.md#modele) — le Chosen Champion n'est pas dans la pile, 103.3.a.1) :
`inHand` vaut 0,3452 et `accessible` monte à 0,6415 si 6 cartes ont été brûlées. Pour une
carte Flow, brûler **double presque** l'accès — ce qui explique que le deck Zed traite
l'auto-meule comme une ressource et non comme un coût.

> **Ces deux nombres étaient faux jusqu'au 2026-08-04, et l'erreur est instructive.** Ils
> annonçaient 0,3376 et 0,6302, c'est-à-dire la même formule calculée sur **40** cartes : le
> paragraphe qui les précède écrit pourtant `D / 39` trois fois. Le code, lui, n'a jamais eu
> ce défaut — `accessible` tire de `$window->mainDeckSize` comme tout le reste. C'était donc
> une valeur rédigée à la main plutôt que mesurée, exactement le cas que
> [la remesure](verification.md#remesure) existe désormais pour attraper : un chiffre publié
> sans mesure n'est pas documenté, il est promis.

Une réserve qui reste : la fenêtre T1–T6 encaisse jusqu'à 10 pioches, et un deck Zed qui
brûle agressivement y ajoute une dizaine de cartes. On reste sous les 39, donc hors burn out
(432.2) — mais c'est la première construction du corpus qui approche cette limite, et
l'hypothèse « la fenêtre d'analyse ne rencontre jamais le fond du deck » cesserait d'être
gratuite si la fenêtre s'étendait. Rien ne garde ce plafond aujourd'hui.

