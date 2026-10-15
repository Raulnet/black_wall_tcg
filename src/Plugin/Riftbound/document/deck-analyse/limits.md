# Ce que l'analyse ne sait pas faire

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les limites *de réglage* sont ici. Les limites *structurelles* liées au trash sont dans
[`usage-bound.md`](usage-bound.md) — ce ne sont pas des paramètres mais des mécaniques que la
loi hypergéométrique n'exprime pas telle quelle.

<a id="decisions"></a>
## Décisions de conception

**Cartes ciblées = toutes les cartes distinctes de la section `main`.** Les cartes hors
main deck (legend, chosen champion, battlefields) sont exclues : elles démarrent hors de la
pile piochable, une probabilité de pioche sur elles n'aurait pas de sens.

**Le plugin ne persiste rien.** Il retourne un `DeckAnalyseResult`, le Core écrit. C'est ce
qui permet de tester les 27 KPI sans base de données.

**Colonnes `json` plutôt qu'une table normalisée.** La forme d'un payload appartient au
plugin qui l'a produit (`.agent/database.md`) ; le Core la stocke et la rend telle quelle.

**Le calcul est découpé par famille, pas par KPI.** `RiftboundDeckAnalyse` a longtemps porté
les 10 KPI d'alors dans une seule classe, avec un dépassement assumé du seuil de 10 méthodes
publiques de `.agent/conventions.md`. À 1 381 lignes et 12 méthodes publiques la marge était
consommée, et le découpage annoncé a été fait (2026-08-02) :

| Classe | Lignes | Méthodes publiques (constructeur inclus) |
|---|---|---|
| `RiftboundDeckAnalyse` | 155 | 3 |
| `RiftboundAnalysisWindow` | 211 | 10 |
| `RiftboundResourceKpi` | 910 | 9 |
| `RiftboundDrawKpi` | 543 | 9 |
| `RiftboundPermissionKpi` | 561 | 3 |
| `RiftboundBoardKpi` | 515 | 4 |
| `RiftboundUsageBound` | 258 | 2 |
| `RiftboundComboKpi` | 230 | 2 |

`RiftboundResourceKpi` et `RiftboundDrawKpi` étaient **au plafond**, et c'est ce qui a décidé du
rangement des KPI suivants : le [KPI 21](kpi-board.md#kpi-21) est parti chez `BoardKpi` (même
population), les [KPI 20 et 22](kpi-permission.md) ont ouvert `PermissionKpi`. Le prochain KPI
de ressources demandera de scinder `RiftboundResourceKpi`, pas d'y ajouter une méthode.

**C'est arrivé (2026-08-03), et la coupure n'est pas celle qu'on aurait devinée.** Le
[KPI 27](kpi-supply.md#kpi-27) est ce prochain KPI de ressources ; plutôt que de le poser
ailleurs au hasard, il a emmené le [KPI 13](kpi-supply.md#kpi-13) avec lui dans
`RiftboundSupplyKpi`. Les deux répondent à la **même** question sur deux monnaies — ce que le
deck se fournit tout seul, et donc la part d'`extraDrawsByTurn` et d'`extraRunesByTurn` qui
n'est pas une hypothèse. Les séparer aurait été la coupure arbitraire ; `RiftboundResourceKpi`
redescend à 7 KPI.

**Une classe par KPI a été écartée** : 11 fichiers dont plusieurs de 40 lignes, et tous les
helpers partagés auraient dû transiter par un collaborateur commun de toute façon — plus de
fichiers que de sens. Le découpage par population donne des frontières qui veulent dire
quelque chose, et c'est celle qui manquait quand le bug de [les limites de ressources](kpi-resources.md#couleur-et-reductions) est passé.

`RiftboundAnalysisWindow` existe pour qu'il n'y ait **qu'une** définition de « combien de
cartes vues au tour T ». C'était implicite tant que tout vivait dans une classe ; quatre
copies qui divergent est exactement le risque qu'un découpage introduit, et cet objet est ce
qui l'empêche.

**Commande console : `app:deck:analyse`.** Elle est générique et vit dans `src/Command/`,
pas dans ce plugin — le dispatch par `Game::getSlug()` vit déjà dans le Core, donc elle ne
nomme aucun jeu. Toujours **pas de contrôleur ni d'API** : voir [les pistes](#pistes).

<a id="seuil-de-consistance"></a>
## Le seuil de consistance par défaut — **tranché : 0,85 → 0,5** (2026-08-02)

Le défaut est passé à **0,5**, le point où une carte est plus probable qu'improbable.

**L'argument n'est pas « le KPI était muet ».** Régler un seuil pour qu'il cesse de répondre
`null` serait de l'ajustement de courbe, et un `null` vrai est une information — la première
version de cette section le disait, et c'était la bonne objection.

L'argument est que 0,85 est **hors d'atteinte d'une partie de Riftbound, pas seulement de la
fenêtre d'analyse**. Avec 3 copies (maximum légal de la 103.3.b) dans 39 cartes, il faut voir
**18 cartes** pour le franchir, soit le tour 14. Or le Victory Score est de **8 points**
(règle 194.3), gagnés 1 par Conquer ou par Hold et par tour : une partie se joue en une
poignée de tours, largement avant le 14ᵉ. Un seuil qu'aucune partie réelle ne peut atteindre
ne décrit pas une exigence stricte — il affirme qu'une notion de consistance importée des
formats à main de 7 cartes **n'existe pas dans ce jeu**, et la faire porter par le défaut
rendait deux KPI constants sur 100 % du corpus.

Élargir la fenêtre ne le sauve pas : même à T10, on est à 14 cartes vues sur les 18
nécessaires.

Mesuré après le changement :

| | avant (0,85) | après (0,5) |
|---|---|---|
| `requiredCopies` | `null` sur T1–T6 | `null` T1–T3, **3 copies** T4–T6 |
| `thresholdTurn` renseigné | 0 / 237 cartes | **85 / 237** |

`requiredCopies` ne dépend que de la taille du deck, donc il vaut la même chose sur les 13
decks — c'est `missingCopies`, dérivé par carte, qui discrimine : au T4 un 1-of est à deux
copies du seuil, un 2-of à une, un 3-of y est. C'est cette colonne-là qui était morte.

**Ce qui n'a pas changé** : 0,5 n'est pas plus « vrai » que 0,85, c'est une hypothèse
d'appelant comme les autres, réécrite dans `DeckAnalyse::$parameters` à chaque analyse. Un
appelant qui veut la lecture stricte passe `['consistencyThreshold' => 0.85]` et retrouve les
`null` — un test le fige explicitement, pour qu'un seuil qu'aucun deck légal ne peut
atteindre continue de répondre `null` plutôt que le dernier tour analysé.

Effet de bord voulu : au défaut, `thresholdTurn` **coïncide avec `medianTurn`**, puisque 0,5
est la définition d'une médiane. Les deux restent distincts parce que l'un suit le paramètre
et l'autre non ; un test asserte leur égalité au défaut, ce qui les épingle sur le même
parcours.

<a id="champion-permanent"></a>
## Le champion garanti est modélisé comme disponible en permanence

Il ne peut pas revenir en Champion Zone (108.3.c) : le coup n'est garanti qu'**au plus une
fois**. Savoir s'il a déjà été joué au T4 demande de simuler des décisions, ce que cette
analyse statique ne fait pas. Hypothèse documentée en tête de `calculateScrewRisk`. Une
couche de simulation (`GameSimulator`) pourrait un jour la remplacer par une vraie mesure.

<a id="iso"></a>
## La simulation est **iso** avec une vraie partie — décision du 2026-08-06

> Prise avant toute ligne de code de l'[étape 6](roadmap.md#etape-6), et sa portée dépasse cette
> étape : **le mulligan qu'on mesure est celui que le moteur jouera.**

**La simulation emprunte les services du jeu. Elle n'en réimplémente aucun.** Une manche simulée
est montée exactement comme une manche jouée : plateau vide, deux joueurs, un deck chacun ; on
place le Legend et le Champion, on constitue Main Deck et Rune Deck, on mélange, on pioche — dans
l'ordre que le règlement déploie, pas dans un ordre commode. C'est-à-dire `RiftboundGameSetup` de
la 110 à la 117, et `Boardgame` / `Player` / `Zone` / `CardInstance` pour l'état. **N manches sont
N appels à ce service avec N graines**, jamais une boucle d'échantillonnage écrite à côté.

<a id="iso-raccourci"></a>
### Le raccourci que ça ferme

Tirer les mains directement dans les tableaux d'une `RiftboundDeckComposition` aurait été plus
rapide. Il aurait aussi produit **un second mulligan** — celui qu'on mesure — à côté de celui que
le moteur jouera. Les deux auraient divergé, et l'écart mesuré serait devenu **un écart entre deux
codes** au lieu d'un écart entre un modèle et le jeu.

D'où l'interdit : *aucune boucle d'échantillonnage parallèle au moteur*. Si mesurer demande un
raccourci que le jeu ne prend pas, **c'est la mesure qui change, pas le chemin**.

<a id="iso-consequences"></a>
### Ce que la contrainte impose

| Conséquence | Détail |
|---|---|
| la politique est du **niveau jeu** | mais ne voit ni `Player` ni `CardInstance` : une vue masquée de scalaires |
| `CardInstance` ne porte **qu'un `cardId`** | ni coût, ni domaine, ni texte |
| la donnée carte se **résout** | depuis `RiftboundDeckComposition::$mainCards`, clefé par `originId` — la deck list du joueur |
| N manches = **N mises en place complètes** | build de composition, deux mélanges, tirage de battlefield, à chaque fois |
| le coût se **mesure** avant de choisir N | et non s'estime : `riftbound:mulligan:measure` affiche son débit à chaque passage |
| le deck vient de la **base** | `setUp()` prend des entités `Deck`, comme en partie |

<a id="iso-information"></a>
### La règle d'information, que la contrainte iso rend nécessaire plutôt que théorique

> **Est consultable ce qu'un joueur peut voir.** Sa main au moment du mulligan, et la
> **composition** de ses propres piles — puisque chacun connaît sa deck list. **Jamais l'ordre.**

Sous le montage réel, une politique qui recevrait un `Player` pourrait appeler `Zone::cards()`,
qui rend la liste **ordonnée** du main deck comme du rune deck : elle connaîtrait la partie
entière. Rien dans le code ne l'en empêcherait, et rien ne signalerait qu'elle l'a fait.

| Lecture | Autorisée ? | Pourquoi |
|---|---|---|
| composition du rune deck (12 runes, tel split) | **oui** | c'est sa deck list |
| composition du main deck (39 cartes, telles copies) | **oui** | idem |
| **ordre** de l'une ou l'autre | **non** | c'est le mélange, personne ne le connaît |
| main de l'adversaire | **non** | privée |

> **La simulation est l'arbitre — elle voit tout. La politique est un joueur — elle voit le
> masqué.**

**Ce n'est pas un second modèle de données**, c'est le masquage que la couche HTTP devra faire de
toute façon : l'objet de partie reste complet, et c'est au moment de répondre au navigateur que le
privé est masqué. Deux définitions de « ce que le joueur X peut voir » dériveraient, et **la dérive
serait invisible** — le jour où le masquage HTTP se resserre sans que la politique suive, l'IA
tricherait sans que rien ne le signale.

**Cette couche n'existe pas encore.** `Boardgame::jsonSerialize()` sérialise tout, sans notion de
destinataire — les deux joueurs, toutes les zones dans l'ordre, et jusqu'à `rngSeed` : `deriveSeed()`
étant `public static`, un joueur qui la recevrait **rejoue tous les mélanges à venir**. L'étape 6
est le premier client de ce masquage, pas son propriétaire.

C'est aussi ce qui sauve le contrefactuel : si oracle et politique lisaient la même chose, le
« coût de ne pas savoir » vaudrait **zéro par construction** et on croirait la politique parfaite.

Le garde est un **balayage** — `MulliganInformationRuleTest` découvre les politiques en balayant
`Game/Decision/Mulligan/`, donc une quatrième est couverte dès que son fichier existe — et il lit
le **code** de la politique, pas seulement sa signature : un `Boardgame` gardé en constructeur
passerait la signature.

<a id="hypotheses-inertes"></a>
## Les hypothèses d'appelant **inertes** — le mécanisme existe, personne ne le renseigne (2026-08-06)

Plusieurs KPI dépendent d'un paramètre que l'appelant doit déclarer : `extraDrawsByTurn`,
`extraRunesByTurn`, `burnByTurn`, `sideboard`. Tous valent `[]` par défaut, **et c'est la bonne
décision** — les remplir demanderait de supposer un rythme de jeu, c'est-à-dire d'inventer la
décision que `docs/PROJECT_GUIDELINES.md` interdit d'inventer.

La conséquence n'avait pas été écrite, et deux mesures du même jour la rendent difficile à ignorer :
**le deck construit autour d'un axe est précisément celui qu'on analyse comme si cet axe n'existait
pas.**

| Deck | Ce qu'il fait | Paramètre | Ce que l'analyse voit |
|---|---|---|---|
| `endless_jinx`, `endless_riches_jinx`, `jinx_champion_deck_origin` | Legend `Loose Cannon` : pioche quand la main est vide ; le nom des listes annonce le plan | `extraDrawsByTurn` | 1 pioche par tour, comme tout le monde |
| `Zed Lex 1` | 3× `Death Mark` (`Burn 3`) + 3× `Shadow Order Disciple` (`Burn 1`) | `burnByTurn` | `burned: 0`, donc `accessible == inHand` |
| `Zed Lex 1` | Legend `Master of Shadows` : *« Disempower me, Exhaust: Discard 1, then draw 1 »* | `extraDrawsByTurn` | 1 pioche par tour |

Le second cas est le plus net, parce que la machinerie visée est **juste et complète**. Le
[champ `accessible`](usage-bound.md#burn) traite le trash comme une seconde zone d'accès pour une
carte Flow : sa disponibilité vaut `P(piochée OU brûlée)`, un tirage sur `D + B` au lieu de `D`.
Mesuré sur `Death Mark` au tour 3 de `Zed Lex 1` :

```json
{ "burned": 0, "inHand": 0.457271, "accessible": 0.457271 }
```

Le canal est correct, et **inerte**. `B = 0` ⇒ `accessible == inHand`, exactement comme la
documentation le promet — mais sur la seule liste du corpus qui fasse du burn un axe de
construction.

<a id="hypotheses-inertes-externe"></a>
### Confirmé par une source extérieure, ce qui écarte le biais du lecteur

Le risque d'une section pareille est de trouver des axes manquants parce qu'on les cherche. Les
trois cas ci-dessus ont donc été confrontés à une description du deck **écrite sans connaître ce
projet** — une transcription de guide vidéo, conservée hors dépôt. Elle nomme spontanément les
trois : le deck *« jouera énormément de cartes »*, il *« profitera au maximum du burn, de
l'empowerment et du flow »*, et la légende sert *« même si tu n'as pas de carte en main, afin de
simplement piocher »*.

Trois axes que le guide traite comme l'identité du deck, et que l'analyse mesure à leur valeur par
défaut faute qu'on les lui ait déclarés.

**La même source confirme aussi la coupure par position** que la simulation de
l'[étape 6](roadmap.md#etape-6) a imposée — *« lorsque tu joues en second, tes cartes prennent une
autre dimension »* — ce que la mesure chiffre à m moyen 1,499 sur le play contre 0,897 sur le draw.

**Et elle se trompe là où le modèle a raison**, ce qui vaut d'être noté avant de traiter ce genre
de document comme une référence : elle annonce Rhasa *« jouée pour zéro lorsque la trash est
remplie »*, alors que son texte ne réduit que l'`energy`. Le Power de 1 est irréductible (163.2,
164.2.b) : `max(0, 1)` = 1 rune de son domaine, jamais zéro. Une description qualitative situe un
axe ; elle ne fixe pas un nombre.

**Rien n'est à corriger dans les KPI.** Un défaut serait qu'ils devinent ; ils ne devinent pas. Ce
qui manque est un endroit où **déclarer** qu'un deck brûle, vide sa main ou joue depuis sa trash, et
à quel rythme — ce qui est exactement le playbook de l'[étape 10](roadmap.md#etape-10), et sa
troisième partie ([étape 11](roadmap.md#etape-11-monnaies)) pour les réductions de coût
conditionnelles.

**À lire avec un chiffre par défaut, donc** : une valeur calculée sans hypothèse déclarée n'est pas
neutre, elle décrit un deck qui ne ferait rien de particulier. `accessible == inHand` partout ne
veut pas dire « ce deck n'a pas de Flow » mais « personne n'a dit combien il brûle ».

<a id="on-the-play-deux-decks"></a>
## `onThePlay` ne peut pas être vrai pour les deux sièges — mesuré (2026-08-06)

`onThePlay` vaut `true` par défaut, et c'est une hypothèse **légitime pour un deck analysé seul**.
Elle devient impossible dès qu'on analyse les deux decks d'un même match : la règle 115 tire l'ordre
du tour, exactement un des deux commence, et la **487.7 donne à celui qui joue second une rune
supplémentaire** à sa première Channel Phase. Le siège qui subit cette hypothèse peut donc payer
plus au tour 1 que ce que le KPI lui accorde.

Trouvé par la simulation de l'[étape 6](roadmap.md#etape-6), et chiffré plutôt que soupçonné.
`riftbound:mulligan:measure` avec la politique `keep` — qui n'écarte **rien**, donc le mulligan
n'explique aucune part de l'écart — sur 20 000 mises en place :

| Deck | mesuré | forme close | écart |
|---|---|---|---|
| Lux Proving Grounds | 0,7892 | 0,6668 | **+0,1223** |
| Zed Champion Deck | 0,9137 | 0,8589 | **+0,0549** |

En forçant les deux sièges à 2 runes, comme la forme close le suppose, l'écart tombe à **−0,0009**
et **−0,0032** — du bruit de Monte-Carlo à cette taille d'échantillon. **La totalité de la
différence était la 487.7.**

Deux conséquences, et la première est rassurante :

- **le critère simulé et celui du KPI 11 sont bien le même** à entrées égales, ce qui valide la
  mesure et non le KPI (l'exact ne se vérifie pas par le bruité — voir
  [l'interdit](roadmap.md#etape-6-interdits)) ;
- **comparer les deux decks d'un match par leur KPI 11 sous-estime systématiquement celui qui joue
  second.** L'ordre de grandeur n'est pas cosmétique : +0,12 sur un deck du corpus.

Rien n'est corrigé dans le KPI, et c'est délibéré : `onThePlay` est une **hypothèse d'appelant**,
et lui faire deviner le siège reviendrait à modéliser un match là où il analyse une liste. Ce qui
manquait était de dire que l'hypothèse a un coût, et lequel.

**La mesure, elle, a été découpée par côté**, ce qui referme l'écart et publie le chiffre utile.
`riftbound:mulligan:measure` rend désormais **quatre** blocs — deux sièges × deux positions —
chacun comparé à la forme close calculée avec le **même** `onThePlay`. Sur 40 000 manches en
politique `keep`, les quatre écarts tombent à −0,0018, +0,0026, −0,0018 et +0,0009, c'est-à-dire du
bruit : à entrées égales, le critère simulé et celui du KPI 11 sont bien le même.

Ce que la moyenne cachait, et qui est le vrai enseignement :

| Deck | `keepable` sur le play | sur le draw | écart |
|---|---|---|---|
| Lux Proving Grounds | 0,6650 | 0,9137 | **+0,25** |
| Zed Champion Deck | 0,8571 | 0,9751 | +0,12 |

**Une seule rune vaut vingt-cinq points de jouabilité au tour 1** sur une des deux listes. Analyser
un deck sans dire de quel côté il est n'est donc pas une approximation fine.

<a id="on-the-play-decision"></a>
### Et la position change la **décision**, pas seulement le résultat

`UnplayableFirstTurnPolicy` lit le nombre de runes du tour 1 pour juger ce qui est injouable, donc
la 487.7 déplace le choix lui-même. Sur les mêmes 40 000 manches :

| Deck | m moyen sur le play | sur le draw |
|---|---|---|
| Lux Proving Grounds | 1,967 | 1,762 |
| Zed Champion Deck | 1,833 | **1,444** |

Avec une rune de plus, la même liste mulligane franchement moins. Un `m` moyenné sur les deux
positions ne décrirait aucune des deux — c'est pourquoi le côté **clef** une mesure au lieu d'être
moyenné dedans.

**Corollaire sur la qualité de la forme close** : `Lux` sur le play est à la limite de la 117.1
dans 96,9 % des manches, donc son résultat endogène (0,8209) rejoint presque l'`after[2]` imposé
(0,8180) — le KPI y est une bonne approximation *parce que la politique n'a pas le choix*. `Zed`
sur le draw répartit m sur 10,8 / 33,9 / 55,2 %, et là aucune des trois réponses du KPI ne décrit
ce qui se passe. **La forme close est d'autant meilleure que la décision est contrainte**, ce qui
se mesure désormais au lieu de se supposer.

<a id="pioche-de-phase"></a>
## La pioche sur début de phase — bien exclue, mais pas pour le motif écrit (2026-08-06)

Le [KPI 13](kpi-supply.md#kpi-13) ne compte que les pioches d'un `spell_effect` sans condition,
et justifie l'exclusion des autres ainsi : une pioche derrière un déclencheur ou un coût
n'arrive que « si quelque chose se produit ou si le joueur paie et choisit de le faire ». Ce
motif porte sur le fait que **la carte soit jouée**. Il ne couvre pas tout ce que le test exclut,
et une carte le démontre.

**`Loose Cannon`**, le Legend de Jinx (`ogn-251-298`, trois listes du corpus) :

> At start of your Beginning Phase, draw 1 if you have one or fewer cards in your hand.

Un Champion Legend est en zone Legend dès la mise en place et n'en sort jamais (174.2) : rien
chez lui n'est une décision de jeu. Sur les **9 Legends du corpus** portant une pioche hors
`spell_effect`, il est le **seul** dont le déclencheur soit un début de phase plutôt qu'une
contingence (`combat_won`, `held`, `card_played`, `conquered`) ou un paiement — les huit autres
sont correctement exclues par le motif écrit. Lui se déclenche tout seul, chaque tour.

**Il reste correctement exclu, pour une raison qu'il fallait écrire** : sa condition lit
`hand_size`, et cette couche ne modélise pas la taille de la main. Elle modélise `cardsSeen` — et
l'`expectedInHandByTurn` du [KPI 14](kpi-draw.md#kpi-14) somme exactement à ce nombre, c'est-à-dire
que la « main » statique est l'ensemble de tout ce qui a été vu, dont rien ne sort jamais. La
taille réelle vaut vues − jouées − défaussées, et le rythme de jeu est précisément la décision
que cette couche refuse d'inventer.

**Le trou est réel, pas hypothétique.** Un Legend qui piocherait sur un début de phase **sans**
condition serait exclu par le même test `spell_effect`, et là l'exclusion serait fausse : rien ne
serait supposé, il piocherait tous les tours. Le corpus n'en contient aucun aujourd'hui —
`Dusk Rose Lab` et `Mushroom Pouch` sont les deux seules autres pioches sur déclencheur de phase,
toutes deux verrouillées par une condition ou un coût. C'est donc un garde à écrire avant qu'un
set ne le rende nécessaire, pas une correction en attente.

Conséquence de terrain, à ne pas confondre avec un défaut : `extraDrawsByTurn` vaut `[]` par
défaut, donc les trois listes Jinx s'analysent à une pioche par tour alors que leur nom même
(`endless_jinx`, `endless_riches_jinx`) annonce un plan de vidage de main. Le KPI ne se trompe
pas ; c'est l'hypothèse d'appelant qui est vide là où ce deck en aurait le plus besoin.

<a id="main-vide"></a>
## Le risque de **main vide** — aucun KPI ne le mesure, et aucun ne le peut

Question posée par `Loose Cannon`, qui est un garde contre la main vide : que vaut le risque
contre lequel il garde ? **Rien ne le dit**, et les 27 KPI passent tous à côté pour des raisons
différentes :

| KPI | Ce qu'il répond | Pourquoi ce n'est pas ça |
|---|---|---|
| [7](kpi-draw.md#kpi-7) `floodRisk` | trop de copies d'une carte en main | l'excès, soit l'exact opposé |
| [8](kpi-resources.md#kpi-8) `screwRisk` | P(aucun coup jouable) | une main pleine et sans runes le déclenche aussi |
| [12](kpi-draw.md#kpi-12) `deckExhaustion` | la **pile** épuisée | le deck, pas la main |
| [14](kpi-draw.md#kpi-14) `costCurve` | la composition attendue de la main | somme à `cardsSeen` : cette main-là ne se vide jamais |

L'obstacle est **structurel et non un oubli**. Une main vide est un solde — vues − jouées −
défaussées — et cette couche ne connaît que le premier terme. Ajouter un 28ᵉ KPI hypergéométrique
n'y changerait rien : il faudrait supposer un rythme de jeu, c'est-à-dire inventer la décision que
`docs/PROJECT_GUIDELINES.md` interdit d'inventer.

C'est donc une question pour la simulation, et un **candidat naturel au périmètre 2** de
l'[étape 6](roadmap.md#etape-6) : une politique de jeu nommée produit un rythme, et un rythme
produit une taille de main mesurable tour par tour. Le périmètre 1 (mains et mulligan) s'arrête
avant la 118 et ne peut donc pas y répondre — au moment du mulligan la main est à 4, et la
condition de `Loose Cannon` ne peut pas être vraie.

<a id="mecaniques-ecartees"></a>
## L'index des mécaniques écartées — écarter est permis, écarter en silence ne l'est pas

```bash
php bin/console riftbound:kpi:coverage      # make kpi-coverage
```

**La couture que cette commande surveille n'avait aucun garde, et c'est la plus large du
projet.** `report-gaps` surveille ce que la grammaire perd *en entrant* dans les artefacts ;
`deck-analyse:remeasure` surveille ce que les documents publient. Entre les deux, personne ne
regardait : un artefact peut représenter une mécanique parfaitement et **aucun KPI ne jamais la
lire**. `Empower` y a passé une édition entière — 51 cartes, une capacité écrite dans chaque
artefact, et `attackUplift` répondant 0,000 sur un deck bâti dessus.

**Observé, jamais déclaré.** La couverture n'est pas une liste qu'on tient à jour : le corpus
est analysé, les payloads sérialisés, et une mécanique compte comme lue quand son identifiant
**apparaît réellement** dedans. C'est le tour que `RecordingHypergeometric` joue déjà aux
populations de tirage. **Le tableau ci-dessous ne fait donc pas autorité — la commande le
fait.** Ce document porte les *raisons* ; les chiffres se régénèrent.

<a id="trois-vocabulaires"></a>
### Trois vocabulaires, et l'erreur qu'a commise ce garde lui-même

Sa première version ne lisait que `KeywordDictionary` et présentait ces 26 entrées comme « le
vocabulaire fermé ». **C'était 23 % de la vérité.** Le trou a été trouvé par un lecteur
cherchant `[Burn]` dans le dictionnaire des mots-clés — où il n'a rien à faire : `Burn` est une
**action de jeu** (règle 441), comme `Stun` (424), `Buff` (427), `Add` (430) et `Predict` (437),
et les actions vivent dans `EffectDictionary`.

Un garde contre l'oubli qui oublie les trois quarts du vocabulaire est pire qu'aucun garde : il
rassure.

| Vocabulaire | Entrées | Lues | **Écartées** | Hors artefacts |
|---|---|---|---|---|
| `KeywordDictionary` | 26 | 11 | 12 | 3 |
| `EffectDictionary` | 41 | 5 | **33** | 3 |
| `EventDictionary` | 48 | 1 | **41** | 6 |
| **Total** | **115** | **17** | **86** | 12 |

Une ligne de ce tableau a bougé pour une raison qui mérite d'être dite, parce que c'est
exactement le cas d'usage du garde. `equip` était « hors artefacts » — le corpus imprime le
mot-clé sur **40 cartes** et pas un artefact ne le nommait, l'expansion de la règle 818.1.c.2
produisant une capacité activée anonyme. Il est passé « écarté » le jour où
`ActivatedAbilityNode.fromKeywordId` a été ajouté (schéma 2.149) : la mécanique existe
maintenant dans les artefacts, et aucun KPI ne la lit. **Le garde n'a pas trouvé ce trou** — il
l'a seulement rendu lisible une fois qu'on le cherchait ; c'est une question posée à la main sur
les gears qui l'a trouvé. Voir [Equip et sa destination](#equip-destination).

`TagDictionary` n'y est pas, délibérément : ses 117 entrées sont des **catégories de carte**
(`Poro`, `Mech`, `Equipment`), pas des mécaniques, et elles sont déjà lues là où elles ont un
sens — la dérivation des synergies de l'[étape 3](roadmap.md#etape-3). Les compter ici ferait
passer 117 noms de créatures pour des mécaniques écartées.

<a id="decouverte-mots-cles"></a>
### La garde d'entrée : ce que le corpus écrit et qu'aucun dictionnaire ne connaît

```bash
php bin/console riftbound:keywords:discover           # rapporte, n'écrit rien
php bin/console riftbound:keywords:discover --write   # ajoute les inconnus, sans toucher aux anciens
```

L'index ci-dessus répond « qui lit quoi », en supposant que le vocabulaire est complet. Cette
commande-ci garde l'entrée : **une extension apporte des mots-clés, et rien ne les annonce.**
`Empower` et `Empowered` sont arrivés avec Vendetta et ont été ajoutés à la main ; la seule
raison qu'on ait de croire que rien n'a été oublié est que quelqu'un a regardé.

Elle lit le texte imprimé de chaque carte, en extrait chaque `[Terme]`, et confronte le tout aux
**trois** dictionnaires. Un terme déclaré n'importe où compte comme connu, et le rapport dit
lequel — sans ça, `[Burn 1]` serait signalé comme mot-clé manquant alors que c'est une action de
jeu (règle 441) déjà déclarée dans `EffectDictionary`, et quelqu'un irait créer un doublon sous
la mauvaise catégorie.

**État actuel : 32 termes entre crochets, tous déclarés.** La commande n'a rien à dire
aujourd'hui, et c'est le but — elle existe pour la prochaine extension.

**Elle capture aussi le rappel de règle**, qui est la définition que la carte donne
d'elle-même : `[Assault 2] this turn. (+2 :rb_might: while it's an attacker.)` porte, entre
parenthèses, ce que le mot-clé *fait*. C'est la seule définition disponible pour un terme
qu'aucun dictionnaire ne connaît, et elle vaut mieux que « trouvé sur 9 cartes » — elle donne à
celui qui classera de quoi classer. Le paramètre est généralisé quand le terme en porte un :
`+2` devient `+N`.

L'association est **stricte**, parce qu'une association large serait fausse : 141 cartes du
corpus portent plusieurs termes **et** plusieurs parenthèses, et y attribuer la première venue
donnerait à chaque mot-clé la définition de son voisin. La règle est donc « la parenthèse qui
suit le terme **avant tout autre crochet** », et rien plutôt qu'un rappel douteux.

Vérifiée sur les mots-clés connus, où la réponse est contrôlable : `Hidden` donne **une seule**
formulation sur 42 cartes, `Backline` une aussi, `Deathknell` deux, `Assault` douze — et
l'écart y est instructif, les `+1` étant les cartes qui écrivent `[Assault]` sans nombre, un X
omis valant 1 (807.1.b.3). Le **nombre de formulations** voyage donc avec la description :
`Empower` en a 24, chaque carte y écrivant son propre coût, et en choisir une sans le dire
ferait passer une formulation pour la définition.

**Et elle inscrit les numéros de règle**, pour qu'on n'ait pas à faire l'aller-retour avec un
règlement de 2 484 lignes. Deux ancrages, dérivés de la structure du document et d'elle seule :
la règle dont le **titre en gras** *est* le terme (`807. **Assault**`), et celles qui portent un
renvoi `rule 807.` vers elle. On suit les renvois numérotés plutôt que le mot dans la prose —
« assault » apparaît dans des phrases qui ne parlent pas du mot-clé, un renvoi ne se trompe
jamais.

Deux résultats méritent d'être lus :

- **`Empower` est défini deux fois** — `442. **Empower**` l'action de jeu et
  `827. **Empower**` le mot-clé. `defines` est donc une **liste** : n'en garder qu'un ferait
  pointer le dictionnaire des mots-clés vers l'action, et c'est exactement la dualité qui a
  fait confondre les deux plus haut dans ce document ;
- **`Mighty` n'a aucune règle définissante**, et c'est exact : Might ≥ 5 est un prédicat dérivé
  (règle 706), pas un mot-clé que le règlement définit sous ce nom. Sa présence dans
  `KeywordDictionary` est une décision humaine que la commande n'a pas à trancher — elle
  rapporte `defines: []` et se tait.

Trois règles la rendent sûre à rejouer :

1. **Deux natures, deux traitements.** `category`, `defined`, `description`, `restrictions`,
   `modifies`, `aliases` sont **jugés par un humain** : une passe générée n'y touche jamais,
   même règle que `Card::$banned` et `card_legality`. `printedReminder`, `reminderVariants` et
   `rules` se **relisent du corpus et du règlement** : les figer serait pire que les
   rafraîchir, puisqu'une carte réimprimée ou un règlement renuméroté laisserait le
   dictionnaire affirmer un texte que plus personne ne publie. Un terme découvert est de plus
   *appendé* avec `defined: false` et `category: UNRESOLVED`, portant la preuve qui l'a trouvé.
2. **`defined: false` est un aveu, pas un défaut.** Il dit que personne n'a encore lu ce terme
   contre le règlement, donc que rien ne doit s'appuyer dessus. Un terme découvert est visible
   *et* inerte.
3. **Le paramètre numérique est retiré** : `[Shield 2]` et `[Shield 4]` sont un mot-clé et non
   deux (807.1.b, 814.1.b), et le fait d'être paramétré est enregistré à la place.

Deux formes sont exclues par leur nom, parce qu'elles relèvent de la mise en page et non du
vocabulaire : `[>]` et `[>>]`, le marqueur de capacité dépendante (828.1.a écrit une Empowered
Ability `[Empowered][>] [Text]`), sur 94 cartes ; et `[NO TEXT]`, le remplissage des 6 runes de
Vendetta. Une règle de forme assez large pour les attraper finirait par attraper un vrai
mot-clé.

Le chemin d'écriture n'étant exercé par **aucune** carte du corpus actuel, il est couvert sur
fixtures (`RiftboundDiscoverKeywordsCommandTest`), dont le test central vérifie une
non-action : qu'aucun champ **curé** ne bouge. La garantie s'est resserrée en même temps que la
commande a gagné le droit de rafraîchir — comparer l'entrée entière rendrait le test rouge à
chaque rafraîchissement légitime, et le relâcher pour cette raison-là ferait perdre la garantie
qui compte.

<a id="familles-ecartees"></a>
### Les 86 écartées, par famille et par raison

Les énumérer une à une ferait une liste qui dérive à chaque régénération. Elles se rangent en
quatre familles, et **la famille est la raison** :

| Famille | Nb | Pourquoi elle est écartée | Exemples (cartes) |
|---|---|---|---|
| **Le jeu en cours de partie** | ~55 | La couche statique ne modélise **aucun tour joué**. `exhaust`, `ready`, `move`, `attach` décrivent ce qui arrive à un objet sur le plateau ; il n'y a pas de plateau ici. C'est le périmètre de l'[étape 6](roadmap.md#etape-6), pas une lacune de KPI | `exhaust` (172), `ready` (112), `move` (72), `attach` (55), `channel` (34) |
| **Les déclencheurs** | ~30 | Un événement dit *quand* quelque chose se produit pendant une partie. Un KPI statique ne compte pas des occurrences, il compte des cartes — la conversion « ce deck a N cartes qui se déclenchent sur X » est possible mais n'a jamais été demandée par une question | `card_played` (220), `conquered` (74), `held` (55), `permanent_killed` (55) |
| **Des mécaniques de deck, non modélisées** | 10 | Celles-ci **relèvent** d'un KPI et n'y sont pas. Ce sont les vraies candidates | voir ci-dessous |
| **Doubles lectures** | — | Un identifiant peut vivre dans deux dictionnaires (`draw`, `recycle`, `banish`, `reveal` sont action **et** événement) : les deux entrées décrivent la même mécanique vue de deux côtés, et les fusionner effacerait lequel le pipeline représente | — |

**Les dix qui méritent un KPI**, avec la raison de ne pas les avoir écrites :

| Mécanique | Cartes | Pourquoi pas encore |
|---|---|---|
| [`empower`](#empower) | 68 | Un changement d'état **payé** — le nombre de charges est une décision, pas une propriété. Section dédiée ci-dessous |
| `ganking` | 53 | Modifie qui peut être choisi comme cible en combat : une décision de combat |
| `recycle` | 51 | Remet des cartes en **fond** de deck — hors de portée sur 10 cartes vues, donc sans effet avant l'[étape 5](roadmap.md#etape-5) |
| `repeat` | 42 | Répète une capacité : multiplie un effet dont aucun KPI ne compte les résolutions |
| `accelerate` | 39 | Coût additionnel optionnel — une décision payée, comme `Empower` |
| `temporary` | 28 | Une unité qui s'en va : le [KPI 18](kpi-board.md#kpi-18) compte des corps, pas leur durée de vie |
| `predict` | 26 | Regarde et recycle : change l'ordre de la pile, pas sa composition |
| `gain_xp` | 24 | Alimente `[Level]`, qu'aucun KPI ne lit non plus |
| `burn` | 9 | Brûler alimente `burnByTurn`, une **hypothèse d'appelant** que rien ne dérive — voir [`usage-bound.md`](usage-bound.md#burn) |
| `win_game` | 2 | **Faux écarté** : le [KPI 26](kpi-board.md#kpi-26) le compte, sous le nom `winConditionCards` |

Ce dernier illustre la limite du procédé, et elle est assumée : **la commande sur-signale**,
parce qu'elle cherche l'identifiant tel quel. `unique` y paraissait écarté alors qu'il est lu
par la [checklist de légalité](roadmap.md#etape-1) sous le nom `uniqueNames`. C'est un
**filtre**, pas un verdict — raison de plus pour que chaque cas atterrisse ici, où il est soit
résolu, soit daté d'une raison.

**La règle qui gouverne ce tableau** : une mécanique peut rester écartée aussi longtemps qu'on
veut, mais elle ne peut pas disparaître. Si la commande en signale une famille que ce document
ne nomme pas, c'est le document qui est en retard, pas la commande.

<a id="equip-destination"></a>
### `equip` — 40 cartes, et deux pertes que trois rapports verts n'ont pas vues (2026-08-09)

`equip` (règle 818) et `quick_draw` (819) sont écartés au sens de ce tableau : aucun KPI ne les
lit. Ce n'est pas ce qui les rend intéressants. Ce qui les rend intéressants, c'est **par où le
défaut est arrivé et pourquoi rien ne l'a signalé**.

Une question posée à la main — « les gears qui s'équipent sur les unités, est-ce bien
implémenté ? » — a montré deux choses sur les 40 cartes qui impriment le mot-clé :

| Ce qui manquait | Ce que dit la règle |
|---|---|
| la **destination** de l'attache | 818.1.b attache « to a chosen **Unit** » ; 818.1.b.1 en fait une *Target*, 818.1.b.2 la Top-Most Card de l'action. Le champ `attachTo` existait dans le schéma et `ActionEffectParser` le remplissait déjà pour les cartes écrivant l'attache en prose — l'expansion du mot-clé le laissait nul |
| le **mot-clé lui-même** | 818.1.c.2 fait d'Equip l'abrégé de « [Cost] : Attach this gear to a unit you control », et l'expansion produisait une capacité activée **anonyme**. 818.5 en fait pourtant une caractéristique consultable, et 18 cartes la consultent via `[Weaponmaster]` |

**Les trois rapports étaient — et sont restés — silencieux dessus.** `report-unresolved` 0,
`report-unparsed` 0, `report-gaps` 2 sites sans rapport. C'est le troisième exemple daté du même
motif après la grammaire de réduction de coût et les trois modificateurs de Might infidèles : un
artefact structurellement valide et sémantiquement amputé. Le garde qui manque n'est pas un
rapport de plus, c'est une **assertion de forme** — `EquipKeywordAbilityTest` en porte une par
carte citée plus une à l'échelle du corpus, et les trois mutations qui remettraient la perte
échouent.

Ce que ça a coûté au vocabulaire : `equip` est passé de « hors artefacts » à « écarté », donc le
total des écartées est monté de 85 à 86 sans qu'aucune mécanique nouvelle n'apparaisse. Une
entrée « hors artefacts » n'est pas rassurante — elle peut vouloir dire « le corpus ne l'emploie
pas » comme « le pipeline ne la représente pas », et **rien dans le rapport ne distingue les
deux**. C'est la piste d'amélioration que ce cas laisse ouverte.

#### Et un troisième, trouvé en vérifiant la correction des deux premiers

En comptant ce qui restait d'attaches sans hôte après la correction, il en restait deux : les
deux `Riven, Shattered` (ven-041-166, ven-171-166), « Deal 2 to it **for each Equipment attached
to me** ». Le qualificatif n'était lu nulle part, et il a coûté deux fois :

- le compte ne gardait que `tags: [Equipment]`, donc les dégâts montaient avec **chaque**
  Equipment du plateau au lieu de ceux posés sur Riven ;
- les trois mots non lus **ne tombaient pas dans `_unparsedContext`** — la grammaire de séquence
  les relisait comme une phrase et fabriquait une action `attach`, si bien que Riven s'attachait
  à elle-même après avoir infligé ses dégâts.

**Une action inventée est pire qu'une clause perdue** : une clause perdue rend l'artefact
incomplet, une action inventée le rend faux, et aucun des trois rapports ne distingue les deux —
ils voient un artefact valide qui résout sans diagnostic. C'est le seul cas daté ici où le
pipeline ajoutait du jeu plutôt que d'en perdre.

`is_attached_to_me` existait déjà dans le vocabulaire (schéma 2.73) pour le « Each Equipment
attached to me » de `Gearhead`, lu là-bas par une branche littérale de `StaticAbilityParser`
plutôt que par le parseur de cibles. La correction rend la même phrase lisible depuis n'importe
quelle position de cible : **aucun changement de schéma**, deux artefacts modifiés, et une
assertion de corpus — « aucune action `attach` ne peut ignorer son hôte » (règle 435.1.a :
attacher concerne **deux** cartes) — qui aurait attrapé les trois défauts d'un seul coup.

<a id="empower"></a>
<a id="empower"></a>
## `Empower` — 51 cartes, et ce que la mesure a corrigé de ma première lecture

**Trouvé par un guide de joueur** (`ambessa_fox_and_wolf`), pas par le code. Son auteur désigne
`Kayle, Justified` comme « MVP of the Deck » et explique que tout tient à son moteur d'Empower ;
l'analyse ne voit que le Might imprimé.

La première version de cette section généralisait à partir de cette carte et écrivait
« `Empower` est un moteur de Might ». **La mesure a démenti** : sur les 51 cartes du corpus
portant une capacité `Empower`, une seule accorde du Might par charge, et c'est Kayle.

### Ce que la règle dit, et qui simplifie tout

**827.1.c.1** : « **Empower** is functionally short for “[Cost]: Empower this. **Play only if
not Empowered**.” » Une carte ne peut donc être Empowered qu'**une seule fois** — `Empowered`
est un **statut** (828.1), pas un compteur qui s'empile. Le « I can be [Empowered] up to three
times » de Kayle est une permission explicite, et l'AST l'écrit comme telle
(`permissionId: be_empowered_again`, amount 3). Sur 51 cartes, **2 seulement** la portent.

`Empower` n'est donc pas un moteur de Might : c'est un **changement d'état payé**, et ce qu'il
débloque varie carte par carte — la plupart s'en servent comme d'une condition que d'autres
capacités lisent (`is_empowered`).

| | Cartes |
|---|---|
| Capacité `Empower` dans le corpus | **51** |
| dont un plafond déclaré (`be_empowered_again`) | 2 |
| dont du Might par charge | **2** (les deux impressions de Kayle) |
| dont le coût est en ressources | de 1 à 12 énergie, 6 sans coût de ressource |

### Le défaut de grammaire que ça a mis au jour

`Kayle, Justified` dit « I have +2 Might **for each time I'm [Empowered]** ». L'AST l'écrit :

```json
{ "operation": "increase", "attribute": "might",
  "amount": { "kind": "constant", "amount": 2 },
  "duration": { "kind": "permanent" }, "condition": null }
```

**Un +2 permanent et inconditionnel**, alors que la carte a 0 tant qu'elle n'est pas Empowered.
La grammaire sait pourtant exprimer l'échelle — `Spiderling` a bien un `multiply × count` pour
son « +1 pour chaque autre unité de mon nom ». C'est donc une **branche manquante**, pas une
limite du modèle, et elle porte sur **2 impressions d'une carte**.

> **Réparé depuis, et ce paragraphe est conservé pour la trace (constaté le 2026-08-05).**
> `Kayle, Justified` porte aujourd'hui un `amount.kind: binary` — l'échelle est écrite. La
> famille entière l'est : `Ornn`, `Sett`, `Petal Pixie`, `Illaoi`, `Against the Odds` en
> `binary`, `Dr. Mundo` en `count`, `Draven, Showboat` en `stat_ref`. Une seule carte du corpus
> y perd encore son échelle, et ce n'est pas Kayle — voir
> [les trois modificateurs infidèles](#might-infidele).

C'est un chantier de **grammaire** (`docs/CARDAST.md`), pas de KPI : construire un champ de KPI
sur un nœud qui affirme le faux propagerait l'erreur au lieu de la corriger.

### Pourquoi aucun KPI ne le lit encore

Même une fois la grammaire corrigée, le nombre de charges reste une **décision payée en
ressources**. Replier « +6 Might » dans `totalMight` supposerait qu'on empower toujours au
maximum, et ferait l'erreur que le [KPI 20](kpi-permission.md#kpi-20) refuse avec `payable`
(une borne haute n'est pas une prévision) et que le [KPI 13](kpi-supply.md#kpi-13) refuse avec
`scaledCards`. La forme juste reste un **champ séparé**, jamais sommé avec le Might imprimé —
mais il n'a que 2 cartes à décrire, ce qui le range loin derrière les onze autres mécaniques de
l'[index](#mecaniques-ecartees).

Ce que le guide décrivait comme « nos unités sont gigantesques » reste vrai à sa table et faux
dans la mesure : `meanMight = 3,35` contre une médiane de corpus à 3,43. L'écart entre sa
perception et le chiffre est exactement la taille de ce trou.

**Cette priorité n'engage pas la famille entière — mesure du 2026-08-05.** Les « 2 cartes »
ci-dessus portent sur le **montant à échelle**, et le chiffre reste juste. Mais une passe carte
par carte sur les 33 decks a trouvé, dans la même famille, un défaut d'une autre taille : le
**198 cartes modifient le Might sans l'imprimer**, que 32 decks sur 33 embarquent sans qu'aucun
KPI le lise. (Un second défaut avait été annoncé avec — « `condition` absente des 204 nœuds » —
et la mesure l'a démenti : voir [ci-dessous](#might-infidele).)
Les deux chantiers ont été cadrés en [étape 8](roadmap.md#etape-8) — le décompte — et
[étape 9](roadmap.md#etape-9) — la condition, qui est de la grammaire. **La 8 est livrée**
(`combatModifiers.modifierCopies`, [KPI 21](kpi-board.md#modifiercopies)) et l'a été **sans**
la 9, ce qui vérifie plutôt qu'il n'affirme leur indépendance : un décompte de copies survit à
une condition mal écrite, une somme n'y survivrait pas. La 9 reste ouverte, et c'est elle qui
tient tout ce qui voudrait additionner ces montants.

<a id="mots-cles-octroyes"></a>
## Les mots-clés **octroyés** — mesuré à 89 cartes, et corrigé (2026-08-05)

**Trouvé en lisant un deck, pas en lisant le code** — comme `Empower`, et c'est la deuxième
fois. Le `Kennen Draft` du corpus sortait à `assaultCopies: 0`, `mightyCopies: 0`,
`byKeyword: []`, et la lecture qu'on en tirait était « un deck de 21 petits corps sans un seul
moyen de gagner un échange ». Le deck distribue `[Assault 2]` par son Legend à chaque tour et
par ses 2 Gust Monk. Les trois chiffres décrivaient exactement ses caractéristiques imprimées,
et l'inverse de son plan.

### Ce que ça coûtait, en cartes

La raison pour laquelle le trou est resté ouvert est qu'il n'avait jamais été chiffré. Mesuré
sur les 1 180 cartes du corpus : **89 portent un nœud `grant_keyword`**, 109 nœuds en tout.

| Mot-clé | Imprimé sur | Accordé par | dont à une autre cible |
|---|---|---|---|
| `assault` | 29 | **25** | 13 |
| `ganking` | 26 | **28** | 8 |
| `deflect` | 43 | 18 | 4 |
| `shield` | 23 | 11 | 6 |
| `tank` | 23 | **6** | **6** |

C'est l'écart avec `Empower` qui a fait trancher dans l'autre sens : 51 cartes portaient une
capacité `Empower` mais **2 seulement** accordaient du Might, ce qui rangeait le chantier
derrière onze autres. Ici la mécanique est entière — pour l'Assault, presque autant de cartes
l'accordent qu'il n'y en a à le porter.

### Ce qui a été construit, et ce qui ne l'a pas été

**Construit** : `RiftboundCardProfile::$grantedKeywords` (lu du `grantedKeywordId` que
l'artefact portait depuis toujours et que personne ne lisait), `grantingCopies` dans le
[KPI 21](kpi-board.md#grantingcopies), `grantedKeywordIds` dans le
[KPI 22](kpi-permission.md#kpi-22) pour le Legend, dont l'octroi est la seule instance de la
mécanique sans variance de pioche.

**Pas construit, et c'est la même frontière qu'avant** : rien d'octroyé n'entre dans
`attackMight`, `defenceMight` ni `byKeyword`. Le Might qui résulte d'un octroi dépend d'un
plateau et d'un choix — état de jeu, pas composition. Ce qui a changé n'est pas cette ligne
mais la constatation qu'elle ne couvrait pas ce qu'on lui faisait dire : *combien de copies
d'un octroyeur un deck contient* est aussi compositionnel que combien en impriment le mot-clé.
L'argument excluait l'effet, jamais le comptage.

**Toujours ouvert** : la fréquence. Une ability de Legend qui exhauste est limitée à une fois
par tour, mais combien de tours elle est réellement activée reste une hypothèse stratégique, au
même titre qu'`extraDrawsByTurn`. Et `Flow`, `Accelerate`, `Repeat`, `Vision`, `Quick-Draw`,
`Weaponmaster` sont eux aussi accordés par des cartes du corpus (13 cartes) : ce sont des
permissions de jeu, elles n'ont rien à faire dans une lecture du combat et aucun KPI ne les lit
encore.

### La leçon, qui n'est pas sur cette mécanique

Un KPI qui rapporte sur une mécanique en n'en lisant qu'une moitié n'est pas *faux*, il est
**incomplet en silence** — et il se lit comme complet. `assaultCopies: 0` n'a jamais prétendu
dire autre chose que « aucune unité n'imprime Assault » ; c'est le lecteur qui y lit « ce deck
ne modifie pas le combat », et il a raison de le faire tant que rien ne dit le contraire à côté.
La règle de l'[index](#mecaniques-ecartees) — écarter est permis, écarter en silence ne l'est
pas — vaut donc aussi pour la **moitié** d'une mécanique, pas seulement pour une mécanique
entière.

<a id="might-infidele"></a>
## Les trois modificateurs de Might infidèles — et l'étape qui s'est démentie (2026-08-05)

**L'[étape 9](roadmap.md#etape-9) a été cadrée sur une mesure prise au mauvais niveau**, et son
propre premier travail — remplacer l'approximation par un compte exact — l'a démentie. C'est le
résultat le plus utile de l'étape, donc il est écrit ici en entier.

Le cadrage disait : « `condition` est `null` sur les 204 nœuds de modification de Might du
corpus ». C'était vrai et ne voulait rien dire. La condition d'une capacité **statique** vit
sur l'ability, pas sur le nœud modifier qu'elle gouverne — `Legion Marauder` porte bien
`{"kind":"static","condition":{"conditionId":"is_empowered"},"modifier":{…+1 Might}}`. Au bon
niveau :

| Où vit le modificateur | Abilities | Garde |
|---|---|---|
| `triggered` | 68 | son déclencheur |
| `static` **avec** condition | 41 | sa condition, écrite |
| `spell_effect` | 38 | sa résolution |
| `static` **sans** condition | 33 | *à vérifier une par une* |
| `activated` | 19 | son coût |

Sur les 33 statiques nues, l'immense majorité est **juste** : « Other friendly units have +2 »,
« Units here with [Tank] have +1 », « Stunned enemy units here have -8, to a minimum of 1 » —
ce sont des **filtres de cible** et un `range` avec son plancher, tous correctement écrits. Ce
que j'avais pris pour des conditions perdues sont des filtres présents.

**Il reste UNE carte**, et `docs/CARDAST.md` dit qu'un site à trois cartes peut rester :

| Carte | Texte imprimé | Ce que l'artefact écrit | Nature |
|---|---|---|---|
| `Rage Amplifier` | « +1 [M]. **If I'm [Empowered]**, +2 **instead** » | deux statiques nues, donc +3 | condition perdue |

**`Crimson Pigeons` (unl-154-219) en est sortie avec la task-184** : le « *while* » placé APRÈS
l'accord est lu par la grammaire (364.3.a), [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#journal-des-agent).

**⚠️ `Friendship` (unl-046-219) EST SORTIE DE CETTE TABLE — task-58, T1.** Elle y portait la seule
**échelle** perdue du corpus (« *+1 [M] this turn **for each of the following tags among your
units — Bird, Cat, Dog, and Poro*** » écrit `constant: 1`), et le correctif n'a demandé **aucun
champ de schéma** : `tag_coverage_count` est au schéma depuis la **2.124**, écrit pour `Daisy!`
(unl-196-219) dont le texte porte cette clause **mot pour mot** sur une réduction de coût. Deux
sites, un idiome, une sorte de nœud — ce que `docs/CARDAST.md` §3 demande de vérifier avant de
tarifer un site (« *relire la règle citée* ») rendu à la lettre : le schéma savait le dire.

Elle était aussi la seule carte que **deux** canaux tarifaient à la fois — cette table et le site
`ModifierGrantParser::trailingClause` du journal, qui descend de **8 à 7 cartes** avec elle. La
liste `LOST_SCALE` de `RiftboundMightModifierFidelityTest` est donc **vide**, et le test reste :
une liste vide est le garde, son absence n'en serait plus un.

Ce qu'un site à deux cartes ne peut pas faire, c'est rester **silencieux** : ni l'une ni l'autre
ne laisse de `_unparsedContext`, de diagnostic ni d'entrée au journal, si bien que l'artefact
affirme tranquillement quelque chose de faux. `Rage Amplifier` promet +3 là où la carte donne +1.
`RiftboundMightModifierFidelityTest` compare donc les **deux listes complètes** au corpus :
une troisième carte apparue avec une extension fait rougir le test sans que personne y pense, et
une correction de grammaire aussi — c'est le signal recherché, pas une gêne, et c'est exactement
ce que la task-58 a récolté en réparant `Friendship`.

**Ce que ça ne coûte pas aujourd'hui.** L'[étape 8](roadmap.md#etape-8) compte des copies et ne
somme aucun montant, précisément parce que ces défauts existent. Aucun KPI ne propage donc ces
deux affirmations fausses ; elles attendent un lecteur qui voudrait additionner, et il n'y en a
pas.

<a id="determiner-self"></a>
## « Ciblé » et « désigné par l'événement » sont comptés ensemble — une carte (2026-08-26)

La task-34 a corrigé la portée des modificateurs de Might : elle se lit sur `reference.role` et non
sur `target.determiner`, que `TargetNodeFactory::forReference()` fixe à `self` sur **toute**
référence ([`kpi-board.md#determiner-self`](kpi-board.md#determiner-self) porte la mesure et le
diff de ligne de base). Le ⚖️ n°1 de cette task avait deux options, et **l'option A a été retenue
(Raulnet, 2026-08-25)** : un `event_param` compte en `target`.

**Ce qu'un lecteur y perd, nommé** : `byScope.target` mélange désormais deux choses qui ne se jouent
pas pareil — un corps que le **joueur** désigne (355.8, « *choose a unit. Give it +1* ») et l'objet
que l'**événement** désigne (« *when you ready a friendly unit, give **it** +1* »). Le premier est
un choix, le second une conséquence : un deck qui porte le second n'a aucune décision à prendre, et
le KPI le range avec ceux qui en ont une.

**Ce que ça coûte est mesuré, et c'est une carte** : `Pirate's Haven` (ogn-143-298), seul nœud
`event_param` des 116 modificateurs à `determiner: 'self'` du corpus, et **aucun deck des 36 ne la
porte au main deck** — donc la distribution publiée aujourd'hui ne s'en trouve pas déplacée d'un
exemplaire. L'option B — une quatrième portée `event` — aurait ajouté un champ à un payload que
`resources/deck-baseline/` distribue, donc une montée de version du KPI, pour cette carte-là.

**Ce qui la débloquerait** : un second producteur. Une extension qui ferait entrer plusieurs
`event_param` dans des listes réelles rendrait le mélange visible dans une distribution, et c'est ce
jour-là qu'une quatrième portée se paierait — la re-mesure se fait en une ligne (les nœuds à
`determiner: 'self'` dont le `reference.role` vaut `event_param`).

<a id="profileur-aveugle-effect-text"></a>
## Le profileur de KPI ne lit QUE `abilities` — quatre modificateurs de Might hors de vue (2026-08-26)

Trouvé en mesurant la task-34, et **hors de son périmètre** : `RiftboundRecursionProfiler::profile()`
passe `abilities` à ses collecteurs et ne regarde jamais `effectTextAbilities`, la seconde liste que
le schéma CardAst **2.151** a créée pour l'Effect Text (règle 136). C'est exactement ce que
`src/Plugin/Riftbound/CLAUDE.md` avertit depuis ce jour-là — « *a reader that names `abilities` sees
only half the card* » — et le profileur est dans le cas.

**Mesuré** : sur les 120 modificateurs de Might du corpus, **116 vivent dans `abilities` et 4 dans
`effectTextAbilities`** — `Brutalizer` (sfd-042-221), `Soul Sword` (unl-039-219), `Pendulum Blade`
(ven-011-166), `Hand Hammer` (ven-027-166), quatre Equipment. C'est pourquoi le compte des vrais
`role: self` est **97** vu du profileur et **101** vu de l'artefact : les deux chiffres sont justes
et ne répondent pas à la même question.

**Ce n'est PAS une lecture fausse, c'est une cécité**, et la nuance décide de ce qu'il faudrait
écrire. Les quatre nœuds portent `role: self` ; les compter tels quels serait pourtant faux, parce
que la 136.2.d fait de « *I* » le **porteur** dans une section d'Effect Text (718.3 depuis l'autre
bout) — donc un Might Bonus d'Equipment grandit l'unité équipée, jamais le gear. Les faire entrer
demande donc de résoudre « *me* » contre le filtre `attachTo` de l'`[Equip]`, ce que `ChainLink`
sait faire depuis la task-30 tranche 3 et que ce profileur ne sait pas.

**Ce que ça coûte aujourd'hui** : quatre cartes dont le modificateur n'est compté dans **aucune**
portée, donc quatre cartes absentes de `modifierCopies` — un KPI qui sous-compte plutôt qu'un KPI
qui ment. Le corriger déplacerait la ligne de base une seconde fois, et sur la même distribution :
c'est un chantier à part, à mesurer avant d'écrire.

<a id="pistes"></a>
## Pistes d'extension

- **Dériver le profil de pioche depuis les `CardAst`.** Les AST générés contiennent déjà les
  effets de pioche typés avec leur déclencheur : un futur `CardKnowledge` pourrait produire
  une estimation *dérivée et explicable* d'`extraDrawsByTurn` plutôt qu'un nombre saisi à
  la main. C'est du ressort de la couche au-dessus, et c'est la première étape de [« État des données »](usage-bound.md#flow).
- **Historiser les analyses — fait.** L'entité est passée en `OneToMany` : chaque calcul
  écrit une version de plus, avec le numéro de version de l'algorithme et un snapshot de la
  composition analysée ([`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md#versionnage)).
  La manche 1 et la manche 2 d'un même deck coexistent donc, et le snapshot est le seul
  endroit où la composition post-substitution est écrite.
  **Ce qui reste ouvert** : rien ne *nomme* une version. On sait que la v2 porte sur un deck
  différent de la v1 parce que les snapshots diffèrent, pas qu'elle est « post-side contre
  l'archétype X ». Une clé de configuration libre sur la version serait la suite.
  Ça touche aussi les hypothèses par défaut : `onThePlay` est fixé alors qu'en Bo3 le
  perdant choisit généralement de commencer la manche suivante, et les Battlefields tournent
  d'une manche à l'autre (488.5) — sans effet ici, l'analyse ne les modélise pas.
  **Ce qu'aucune donnée ne dira jamais : quelles cartes entrer.** C'est une lecture du
  matchup, donc de la couche 4 « Matchup & meta » de `PROJECT_GUIDELINES.md`, qui nomme
  explicitement le sideboard. La substitution reste une entrée de l'appelant, au même titre
  qu'`extraDrawsByTurn`.
- **Extraire les KPI en classes dédiées** (`App\Plugin\Riftbound\Kpi\*`) si l'un d'eux
  grossit — les signatures ont été pensées pour que ce soit un déplacement, pas une
  réécriture.
- **Exposer les KPI au-delà de la console.** `app:deck:analyse` calcule et persiste, mais
  rien ne *lit* l'entité : l'API `GET /api/deck/{id}/analyse` et la vue Twig restent à faire,
  et c'est là que le choix d'une version (`?version=2`, ou la dernière par défaut) devra être
  tranché côté lecture.
- **Les points hors battlefield — fait (2026-08-03), et le corpus avait doublé entre-temps.**
  C'est le [KPI 26](kpi-board.md#kpi-26). Le repérage notait « 11 cartes portent un effet
  `gain_point` » ; après la troisième série de corrections de grammaire elles sont **22**, et
  deux `win_game` s'y ajoutent. Ce qui restait à trancher n'était pas le comptage mais deux
  distinctions que le repérage ne voyait pas : `source` dit **qui** marque (une carte laisse un
  adversaire choisi marquer, une autre fait marquer tout le monde), et un point derrière un
  conquer n'est pas une route alternative mais un bonus sur la route normale.
  **Ce qui reste ouvert** : le point *refusé*. `ven-053-166` remplace les premiers scores de
  chaque joueur par une pioche, ce que l'AST modélise comme un remplacement d'événement et non
  comme un `gain_point` — l'horloge de l'adversaire est un axe qu'aucun KPI ne lit.
- **Modes de jeu autres que le Duel** : les paramètres existent déjà (`drawsPerTurn`,
  `onThePlay`), mais la suppression de la première pioche des modes FFA n'est pas modélisée.

<a id="boucles-de-ressources"></a>
## Les boucles de **ressources** — hors de portée, et c'est structurel

Les decks `Lux Infinite 1` et `Lux Infinite Combo` (importés le 2026-08-02 ; le second est la liste de tournoi, 19ᵉ sur 640 à Tanzhin) bouclent réellement. **Toutes les mesures de
cette couche l'ignorent** : `maxUses` renvoie `∞ = 0`, sa seule entrée non triviale est le
Flow de `Dredge Up`, et les 11 KPI n'y voient qu'un deck rapide et bon marché — le meilleur
`keepable` du corpus (0,9665) et 21,55 copies payables au T1, ce qui décrit un deck qui
s'assemble tôt sans rien dire de ce qu'il assemble. Ce n'est pas un défaut de détection,
c'est la mauvaise couche.

Le moteur est `Ekko, Recurrent` — « [Deathknell] — **Recycle me to ready your runes** ». Ce
que la boucle produit, ce sont des **ressources** : des runes redressées, donc du budget pour
rejouer — et elle rend UNE carte exécutable plus souvent : Ekko lui-même, recyclé puis repioché, un rejeu de soi
que l'index publie comme un fait de la carte ([`#derivation-contre-guide-lux-combo`](#derivation-contre-guide-lux-combo)).

**Le bilan d'une itération**, d'après la description du pilote de la liste (19ᵉ sur 640 à
Tanzhin ; transcription dans `.local/transcript_youtube.txt`) :

1. On a 12 runes prêtes. On joue `Ekko` + `Shadow's Call` + `Sacrifice` : **10 Energy et
   1 Power** dépensés — il reste **2 Energy flottantes**.
2. `Sacrifice` tue `Ekko` (coût additionnel : une unité amie `Mighty` — Ekko a Might 5).
3. Le [Deathknell] d'Ekko **redresse les 12 runes**. On repart donc à 12 + les 2 flottantes
   = **14**.

| Ressource | Delta par itération |
|---|---|
| Energy | **+2** — l'énergie non dépensée est *flottée*, puis les runes sont redressées |
| Power | **+2** — 1 de `Sacrifice` (channel 1 rune exhausted), 1 de `Retreat` (exhaust 1 rune de plus) |
| Cartes en main | **+4** — `Shadow's Call` 2 + `Sacrifice` 2 (+1 avec `Lecturing Yordle`) |

**Le flottement est ce qui rend le bilan positif, et il tient à la règle 167** : le Rune Pool
se vide au *début* de la Main Phase et en *fin de tour*, jamais entre deux sorts. Ce qui n'a
pas été dépensé survit donc au redressement d'Ekko et s'y ajoute. Retirer cette ligne du
règlement et la boucle devient neutre.

Le bilan est positif sur chaque axe qui pourrait borner la répétition — exactement le test que
`PROJECT_GUIDELINES.md` §5.5 prescrit pour déclarer une boucle non bornée.

Le reste de la liste convertit ces ressources infinies en victoire, en un seul tour :
`The Ruination` ou `Sprite Burst` vident le battlefield, puis `Fiora, Worthy` redresse
`Renata Glasc, Mastermind` (buffée par `Rally the Troops`), Renata **marque 1 point**, et
`Retreat`/`Sacrifice` la renvoie au trash pour recommencer. Points infinis dans le tour.

**Le vrai goulot est de retrouver Ekko**, recyclé en *fond* de deck : la ressource décisive
est la disponibilité des runes, pas celle d'une carte. C'est précisément pour ça que
`maxUses` ne voit rien — aucune carte n'est ici exécutée plus souvent *via le trash* ; Ekko
est recyclé vers le **deck**, pas rendu à la main.

#### La mise en place, elle, est hypergéométrique — et elle casse une hypothèse du modèle

Amorcer la boucle demande d'**arriver au fond de son deck le plus vite possible**, vers le
tour 4 ou 5. Le mot du pilote : « what is really important is that you are getting to the
bottom of your deck as quickly as you can ».

**Et le mécanisme n'est pas le Burn Out — c'est le contraire.** Un premier jet de cette
section prêtait à la règle 432.2 le rôle d'outil (deck vide ⇒ le trash revient en deck) :
c'est faux. Le vrai levier est `Forge of the Future` — « **Recycle up to 4 cards from
trashes** » — joué sur un deck presque vide :

| Condition | Conséquence |
|---|---|
| Le deck est réduit à ~0 carte | Le « fond du deck » **est** le dessus |
| `Forge` y recycle **4 cartes choisies** (`Shadow's Call`, `Forge`, `Sacrifice`, `Retreat`) | Le deck **est** exactement ces 4 cartes |
| On les repioche | La boucle se referme, **sans aléa** |

C'est le « up to 4 » et le « **choisies** » qui font tout : sur un deck plein, recycler en
fond de deck est hors de portée ; sur un deck vide, c'est de la **mise en place
déterministe**. Le pilote insiste là-dessus — « you can now play this without any RNG ».

Le Burn Out reste dans le tableau, mais comme **écueil à éviter** : piocher sur un deck vide
le déclenche, et la 432.2.c **donne un point à l'adversaire**. La séquence doit donc replacer
les cartes avec `Forge` *avant* de piocher à sec. D'où « trash minimal » — on veut contrôler
exactement ce que `Forge` peut ramener — et non « faire exprès de brûler ».

**Ça falsifie quand même ce que ce document affirmait deux fois.** [les deux familles](usage-bound.md#deux-familles) classait le Burn Out
« hors fenêtre » et [Burn](usage-bound.md#burn) disait qu'aucune construction du corpus n'approchait le fond du
deck : ce deck s'y colle **volontairement au T4–T5**, en plein dans la fenêtre T1–T6. Que le
Burn Out soit l'écueil et non l'outil ne change rien au fait que la limite est atteinte.

La conséquence est sérieuse pour le modèle : `mainDeckSize` est une **constante** dans les
11 KPI, et la population piochable est supposée ne jamais s'épuiser. Ici elle tend vers zéro
puis est **reconstituée à 4 cartes choisies**. Passé ce point, les KPI ne sous-décrivent pas
ce deck — ils décrivent un autre deck, sur une population qui n'existe plus. Et aucun ne le
signale.

Le morceau mesurable est déjà outillé : **le tour où `cardsSeen` atteint `mainDeckSize`**,
que `extraDrawsByTurn` permet d'exprimer. C'est à la fois le seuil du Burn Out et le tour où
la mise en place déterministe devient possible — donc le tour où les autres KPI cessent de
dire vrai. Le premier deck du corpus où `extraDrawsByTurn` n'est plus une hypothèse
d'appelant mais une **propriété du deck** : entre `Progress Day` (Draw 4, et « essentially
drawing five at a time » avec Lux), `Shadow's Call`, `Sacrifice` et `Lecturing Yordle`, le
pilote annonce « presque 50 % du deck » sur trois `Progress Day`.

**C'est ce seuil qui a été construit** (KPI 12, [les KPI](README.md#les-documents)), plutôt qu'une modélisation du Burn Out
lui-même : savoir à quel tour l'analyse cesse d'être valide est plus utile, et plus honnête,
que de prolonger des probabilités sur une population périmée.

Mesuré sur `Lux Infinite Combo` avec son propre profil de pioche — `Progress Day` ×3
(« essentially drawing five at a time » avec Lux), `Shadow's Call` ×3, `Sacrifice` ×3,
`Lecturing Yordle` ×3 :

| Hypothèse `extraDrawsByTurn` | Pile vide à | Analyse valide jusqu'à |
|---|---|---|
| `[4 => 12, 5 => 20, 6 => 30]` | **T6** | T5 |
| `[4 => 20, 5 => 30, 6 => 30]` | **T5** | T4 |

Soit exactement le « tour 4 ou 5 » que décrit le pilote, encadré par les deux lectures de son
moteur de pioche. Aux paramètres par défaut, aucune des 22 listes ne s'épuise — le KPI reste
muet tant qu'on ne lui donne pas le profil de pioche réel, ce qui est le comportement voulu.

#### Et pourquoi « tour 4 ou 5 » : l'horloge est celle de l'adversaire

Le délai n'est pas un confort, c'est une contrainte de course. Pendant que le Lux creuse, **le
joueur d'en face occupe les battlefields et marque à chaque tour** : la 471.2 (Hold) donne un
point par battlefield contrôlé pendant sa Beginning Phase, la 472 en limite un par battlefield
et par tour, et en Duel il y a **2 battlefields en jeu** (487.4.a). Soit 1 à 2 points par tour
face à un Victory Score de 8 (194.3) — et le Burn Out en **offre un de plus** (432.2.c).

La combo doit donc partir avant que l'accumulation adverse n'arrive à 8, ce qui place la
fenêtre utile au T4–T5 et pas au T8.

**Rien de tout ça n'est mesurable ici, et c'est le point.** Les 11 KPI sont **solitaires** :
pas d'adversaire, pas de score, pas d'horloge. Ils répondent « qu'est-ce que mon deck
produit », jamais « est-ce assez rapide ». Pour un deck combo, la seule question qui décide
est justement la seconde. C'est la couche 3 (moteur de décision) et la couche 4 (matchup) de
`PROJECT_GUIDELINES.md`.

Effet de bord utile : cette horloge **justifie la fenêtre T1–T6** que ce document traitait
comme un choix. À 1–2 points par tour pour un Victory Score de 8, une partie se décide dans
cet intervalle — ce qui est aussi, exactement, l'argument de [le seuil de consistance](limits.md#seuil-de-consistance) contre un seuil de
consistance qui demanderait le tour 14.

Or `maxUses` mesure exactement ça : l'accès au trash (retour en main, jeu depuis le trash,
Flow). Une boucle qui n'y touche pas lui est invisible **par construction**, et lui faire
détecter celle-ci reviendrait à lui faire mesurer une deuxième chose sous le même nom — la
confusion que [le piège des copies virtuelles](usage-bound.md#copies-virtuelles) et [`maxUses`](usage-bound.md#max-uses) s'emploient à éviter.

`docs/PROJECT_GUIDELINES.md` §5.5 dit déjà à qui ça appartient, et comment : détecter un
**cycle** dans le graphe d'interaction (DFS/Tarjan), puis en faire le **bilan de flux de
ressource net sur une itération** — bilan positif ou nul sur toutes les ressources qui
borneraient la répétition ⇒ boucle non bornée. C'est `CardKnowledge` (couche 1), qui n'existe
pas encore. Le deck Lux en est le **premier cas concret du corpus**, ce qui en fait un bon
banc d'essai le jour où cette couche sera construite.

Deux conséquences à ne pas confondre :

- **`maxUses = null` ([« play depuis le trash »](usage-bound.md#play-depuis-le-trash))** — la carte elle-même est réexécutable sans borne, faute de
  banish. Question d'accès au trash.
- **Boucle de ressources (ici)** — le deck génère de quoi rejouer sans borne. Question de
  flux, à une couche au-dessus.

Un deck peut avoir l'une sans l'autre, et le Lux a la seconde sans la première.

**Une nuance à rapporter en [les deux familles](usage-bound.md#deux-familles) au passage.** Le `recycle` (417.1) y est classé « sans effet
sur T1–T6 », ce qui reste vrai de la *probabilité de pioche* : les cartes reviennent en fond
de deck, hors d'atteinte des 10 cartes vues. Mais cette boucle montre qu'il peut être
**porteur** : c'est lui qui empêche le moteur de se décker (burn out, 432.2) et qui remet
Ekko dans le deck. « Sans effet » vaut pour la question que les KPI posent, pas pour
l'importance de la mécanique — la distinction méritait d'être écrite avant qu'on la lise à
l'envers.

<a id="derivation-contre-guide"></a>
## La dérivation confrontée au guide d'un deck — `kennen_miracle_yt` (2026-08-15)

C'est le contrat de la [task-14](../../../../../docs/tasks/task-14-deriveur-de-playbook-v1.md)
exercé pour la première fois, et il est écrit mot pour mot dans `.agent/roadmap.md` : « *un guide
de deck lu reste un intrant de contrôle : si la dérivation ne retrouve pas le plan que le guide
décrit, c'est un écart à instruire, pas à écraser* ». Le 35e deck du corpus est arrivé **avec** la
transcription du guide vidéo de son auteur — la première liste dont le plan soit décrit ailleurs
que dans ce dépôt.

**La transcription vit hors dépôt** (`.local/DeckGuide/`, non suivi) et un fichier hors dépôt ne
survit à rien : ce qui engage est recopié ici. C'est la même discipline que
[la confrontation de `Zed Lex 1`](#hypotheses-inertes-externe), dont cette section est la suite —
mais elle ne pose pas la même question. Là-bas on confrontait des **hypothèses d'appelant** que
personne ne renseigne ; ici on confronte une **dérivation de plan**, et la réponse est meilleure
sur le fond et pire sur les bords.

<a id="derivation-contre-guide-accord"></a>
### Ce sur quoi les deux tombent d'accord — et personne ne l'a soufflé

Le guide décrit une ouverture idéale, en toutes lettres : « *le premier tour parfait, c'est de
pouvoir jouer une unité à deux comme Traveling Merchant, Tideturner ou Treasure Hunter. Le 2ème
tour, vous prenez un champ de bataille, Ride the Wind sur l'autre champ de bataille, vous retournez
à la base et vous avez pris deux points en sauvant votre unité* » — puis, du gain : « *si c'était
un Treasure Hunter, vous avez au passage fait trois gold, et si c'était un Merchant, vous avez
défaussé trois cartes* ».

La dérivation retient `event:move_completed`, et ses deux bouts sont **exactement ces cartes-là** :

| Rôle | Cartes | Texte imprimé |
|---|---|---|
| fournisseurs | `Ride the Wind`, `Tideturner`, `Flash` | « *Move a friendly unit and ready it* », « *Move me to its location…* », « *Move up to 2 friendly units to base* » |
| écouteurs | `Traveling Merchant`, `Treasure Hunter` | « *When I move, discard 1, then draw 1* », « *When I move, play a Gold gear token exhausted* » |

Plafond 6, lien [`practical` 6/6](roadmap.md#etape-14-1), assemblage à l'ouverture **0,1611**,
goulot 5 exemplaires, critère `chain_distance:event:move_completed:d0`. Deux candidates étaient en
lice — `event:card_played` (plafond ≤3) a perdu sur le plafond, sans départage par l'assemblage.

**Et le mulligan du guide est le critère `d0`, décrit sans le nom.** Dans la démonstration, l'auteur
mulligane une main en disant : « *la priorité, c'est vraiment de trouver une unité qu'on peut jouer
au début […] Ride the Wind, c'est un excellent sort. Peut-être que deux Ride the Wind, c'est un peu
trop. Donc on mulligane comme ça* » — il garde **un bout de chaque extrémité** et jette le
fournisseur en double. C'est la définition de `d0`, appliquée à la main par quelqu'un qui n'a jamais
vu ce dépôt.

C'est le second contrôle du genre après [`Zed Lex 1`](roadmap.md#etape-13-selection), et le premier
contre une source **extérieure** : là-bas la dérivation retrouvait la chaîne qu'une étape antérieure
de ce dossier avait étudiée à la main, ce qui n'écarte pas le biais du lecteur. Ici, la source
ignore le projet.

<a id="derivation-contre-guide-ecarts"></a>
### Ce que le guide nomme et que l'inventaire ne voit pas — trois causes distinctes

Le guide n'annonce pas un plan mais **trois**, et la dérivation n'en retrouve qu'un. Les deux autres
manquent pour trois raisons différentes, et aucune n'est le vocabulaire : `flow` (829), `empower`
(442/827), `empowered` (828), `ganking` (810) et `hidden` (811) sont tous **définis** au dictionnaire
avec leur règle. Ce qui manque est ailleurs, et à chaque fois plus bas.

<a id="derivation-contre-guide-fromzone"></a>
#### 1. L'index ne lisait jamais `fromZone` — 68 cartes, dont 41 sur `zone:self:trash` — CORRIGÉ le 2026-08-16

Le guide fait du rejeu depuis la défausse l'un des deux moteurs : Fizz *« quand vous le jouez, vous
pouvez jouer un sort depuis votre défausse qui coûte trois ou moins »*, le Flow de Kennen, et Last
Rites *« pour jouer une unité depuis votre défausse »*.

> **Le diagnostic ci-dessous décrit l'état d'AVANT le correctif**, et il est gardé tel quel : ce
> qu'il montre est le piège que `docs/CARDAST.md` décrit — des artefacts parfaits et une lecture qui
> en perd la moitié, sans qu'aucun rapport ne bronche. Ce qui est entré est
> [juste en dessous](#derivation-contre-guide-fromzone-corrige).

**Les artefacts sont justes** — vérifié carte par carte. `Fizz, Trickster` porte bien
`fromZone: {zoneId: "trash", owner: controller}` sur son nœud `play`, sans diagnostic. C'était
`InteractionIndexBuilder::declaredZone()` qui ne le lisait pas : il ne consultait que
`target.zone`, jamais `fromZone`. Fizz sortait donc de l'index avec
`requires: ['event:card_played', 'zone:self:hand']` — sa défausse avait disparu.

Mesuré sur tout le corpus :

| | Cartes |
|---|---|
| portent un `fromZone` quelque part | 71 |
| dont ce `fromZone` **n'est pas** repris en `requires` | **68** |
| sur la seule clef `zone:self:trash` | **41** |
| `zone:self:trash` — demandeurs dans l'index avant correctif | 5 |

Répartition des 68 par (clef, effet) : `zone:self:trash` `play` 15, coût 15, `return` 9, `banish` 2,
`recycle` 1 ; `zone:either:hand` `reveal` 7, `play` 3, `discard` 1 ; `zone:either:battlefield`
`move` 7 ; `zone:self:champion_zone` `place_in_zone` 3 ; `zone:either:base` `move` 3 ; le reste à
l'unité.

**L'axe de récursion par le trash de tout le corpus était donc mesuré à environ un dixième de sa
taille réelle** — 5 demandeurs contre 64 fournisseurs sur `zone:self:trash`, là où 41 cartes de plus
y puisaient sans que rien ne le compte. Sur ce deck précis, la clef `zone:self:trash` **existait**
(4 fournisseurs → 1 écouteur, `Last Rites`) : les deux autres sorties que le guide nomme, Fizz et le
Flow de Kennen, n'y étaient pas.

<a id="derivation-contre-guide-fromzone-corrige"></a>
##### Ce qui est entré — corrigé le 2026-08-16, dans un chantier qui publie son diff

`InteractionIndexBuilder` lit `fromZone` à côté de `target.zone`, et la mesure est **exactement**
celle que cette section annonçait sur son axe principal : `zone:self:trash` passe de **5 demandeurs
à 47**, contre 64 fournisseurs. L'axe de récursion par la défausse n'est plus mesuré à un dixième de
sa taille.

| Clef `requires` | Avant | Après |
|---|---|---|
| `zone:self:trash` | 5 | **47** |
| `zone:either:battlefield` | 98 | 105 |
| `zone:either:hand` | 1 | 9 |
| `zone:either:base` | 5 | 8 |
| `zone:self:champion_zone` | 0 | 3 |
| `zone:either:trash` | 0 | 1 |
| `zone:self:hand` | 98 | **84** |

**65 cartes changent d'entrée**, et non 68 — l'écart est instruit plutôt qu'arrondi. Les 71 cartes à
`fromZone` se répartissent en 65 qui bougent et **6 qui déclarent `hand`**, c'est-à-dire la zone que
la table donnait déjà au verbe `play` : leur `fromZone` était donc *déjà* repris, et rien n'avait à
bouger. Le 68 de la mesure initiale dérivait le côté du seul `owner.role`, donc comptait comme
perdues les 3 cartes qui écrivent `hand` **sans propriétaire** (`Here to Help`, `Jayce` ×2) ;
65 + 3 = 68.

Deux décisions ont été prises en écrivant, toutes deux vérifiées sur des cartes réelles :

- **la zone écrite REMPLACE celle du verbe, elle ne s'y ajoute pas.** `EffectZoneMap` fait vider la
  **main** à un `play`, ce qui est vrai du geste ordinaire et faux de celui-ci : `Fizz, Trickster`
  passe de `zone:self:hand` à `zone:self:trash` au lieu de demander les deux, et `Immortal Phoenix`
  de même. C'est pourquoi `zone:self:hand` **descend** de 98 à 84 — 15 cartes en sortent (14 qui
  jouent depuis la défausse, plus `Invert Timelines` qui défausse de la main de *chaque* joueur et
  devient donc `zone:either:hand`). Sans ce remplacement, le correctif aurait ajouté une demande
  fausse au lieu d'en corriger une ;
- **un `fromZone` sans propriétaire retombe sur le côté du verbe, jamais sur `either`.**
  `Here to Help` écrit « *play a unit from hand* » avec `owner: null`, et la 353 ne laisse jouer que
  depuis la sienne — ce que la table dit déjà (`play`, `side: actor`). L'ordre est donc
  **propriétaire du nœud, puis côté du verbe, puis `either`**. La règle naïve aurait fait perdre à
  ces 3 cartes une précision que l'index tenait avant le correctif.

Deux faits de corpus, mesurés et non supposés, qui portent la forme du correctif :

- **les deux champs sont DISJOINTS** — 73 nœuds portent un `fromZone`, aucun ne porte aussi un
  `target.zone`. La précédence écrite n'est donc pas exercée aujourd'hui ; elle existe pour que le
  premier nœud qui porterait les deux ne tranche pas au hasard ;
- **`fromZone` n'apparaît que sur des nœuds qui SORTENT un objet** (des `action` à `effectId`, et les
  15 `alternate_play_cost` du mot-clef `[Flow]`), jamais sur les `existence`, `choose` et `modifier`
  qui portent un `target.zone` en se contentant de **lire** la zone. C'est ce qui autorise à lire
  `fromZone` sans la permission de la table des effets, là où `target.zone` en a besoin — et ça
  ferme du même coup l'entrée `[Flow]`, dont les 15 nœuds étaient écartés faute d'être un verbe du
  vocabulaire. Les nœuds qui ne font que lire une zone restent dehors, ce qui est le [§3](#derivation-contre-guide-cout-echelonne)
  et non celui-ci.

**Un point de cohérence gagné au passage** : `RiftboundRecursionProfiler::isTrashPlay()` lisait déjà
`fromZone` comme « *playing a card takes it out of the trash by definition* », seul dans son coin
pour la borne d'usage. L'index le rejoint au lieu d'inventer une seconde lecture.

> **Ce que ça n'a PAS changé, et la prédiction est vérifiée** : `zone:` reste une clef
> `cost_enabling`, donc hors des candidates de plan par le [⚖️ n°1](roadmap.md#etape-13-selection).
> Re-dérivation du corpus après correctif : **0 écrit, 26 inchangés, 9 sans chaîne** — aucun
> `.playbook.json` ne bouge. Le mécanisme est visible sur les deux decks de contrôle : les
> appariements `trigger` sont **inchangés** (`Kennen Miracle Yt` 3, `Zed Lex 1` 4) et seuls les
> `cost` montent (4 → 6 et 4 → 5). La récursion est devenue **visible** et **mesurable**, pas
> éligible comme plan — les deux questions restent distinctes.
>
> Aucun KPI ne bouge non plus (`riftbound:deck-analyse:remeasure` : 384 valeurs, 0 écart), et la
> ligne de base de corpus est inchangée à l'horodatage près : les KPI lisent les artefacts et le
> profileur, jamais cet index.

**Sur le deck du guide, les deux sorties manquantes sont entrées** : `zone:self:trash` y compte
désormais `Fizz, Trickster` parmi ses demandeurs, à côté de `Last Rites` — et le `[Flow]` est compté
partout où il est imprimé. La troisième perte du guide reste ouverte, et c'est le [§2](#derivation-contre-guide-predict).

<a id="derivation-contre-guide-predict"></a>
#### 2. `predict` ne produit aucun événement — un écart **délibéré** dont le coût se voit enfin

Le second moteur du guide : « *ce sont donc six cartes qu'on va avoir dans le deck qui permettent de
regarder Nocturne et de le jouer pour seulement un de recyclage* » — 3 `Stacked Deck` et
3 `Lightning Rush`, qui regardent les trois cartes du dessus.

Les deux bouts sont écrits et corrects. `Nocturne, Horrifying` dit « *When you look at cards from
the top of your deck (and don't draw them) and see me, you may play me for :rb_rune_rainbow:* », et
son artefact porte `trigger.events: ["card_seen_while_looking"]`. `Stacked Deck` porte l'effet
`predict`. **Le lien entre les deux n'existe pas, et son absence est écrite** — `EffectEventMap.json`
donne à `predict` un `eventId: null`, `relation: none`, avec sa justification :

> « *Regarder la carte du dessus et choisir de la recycler ou non (437.1) : les deux issues sont déjà
> nommées ailleurs […] `card_seen_while_looking` existe dans le vocabulaire mais sa propre entrée dit
> qu'AUCUNE règle ne nomme ce moment : le lier ici inventerait la règle qui manque.* »

Mesuré : `event:card_seen_while_looking` a **0 fournisseur** dans tout le corpus et **1** demandeur,
`ogn-194-298`. C'est le seul membre de sa famille dont le fournisseur serait une **carte** — les 21
autres clefs sans fournisseur sont des événements que la **partie** émet (`event:conquered` 72,
`event:held` 53, `zone:either:battlefield` 98…), légitimement absents de l'index des cartes.

**L'écart reste justifié tel qu'il est écrit, et c'est le point.** Le dictionnaire refuse d'inventer
une règle, ce qui est la doctrine du dépôt. Ce que la confrontation ajoute est son **prix** : un deck
réel construit l'un de ses deux moteurs sur ce moment, six cartes sur trente-neuf, et l'inventaire ne
peut pas en tenir compte. Le refus était gratuit tant que personne ne demandait ; il ne l'est plus.

**Ce qui le débloque** : une règle qui nomme le moment. Elle n'existe pas dans le règlement chargé —
et tant qu'elle n'existe pas, la bonne issue est de garder l'écart et de savoir ce qu'il coûte, pas
de câbler `predict → card_seen_while_looking` pour rendre une ligne verte. Ce serait un seuil choisi,
sous une autre forme.

<a id="derivation-contre-guide-cout-echelonne"></a>
#### 3. Un coût échelonné par la **taille** d'une zone n'a aucun rôle dans l'index

Le guide donne à ce deck sa raison de remplir la défausse vite : Rhasa « *coûte de base 10 et un
recyclage […] mais son coût est réduit de 1 pour chaque carte que vous avez dans votre défausse.
C'est donc pour ça qu'on va vouloir dans ce deck remplir rapidement la défausse […] plus cette
défausse grossit rapidement et plus Rhasa va être gratuit* ».

L'artefact d'`ogn-195-298` est **exact et complet** : `cost_modifier`, `appliesTo: own_play_cost`,
`direction: decrease`, `reductionPerMatch: 1 energy`, `countedBy.of.zone: {zoneId: "trash", owner:
controller}`, zéro diagnostic. L'index, lui, en sort `provides: []` / `requires:
['resource:energy']` — la défausse a disparu une seconde fois, mais **pas** pour la raison du §1.

La cause est plus profonde qu'un champ oublié : l'index n'a que **deux rôles**, produire et
consommer, et une carte qui *lit la taille* d'une zone ne fait ni l'un ni l'autre. Elle ne vide pas
le trash, elle ne le remplit pas — elle **s'échelonne dessus**. Aucune clef ne peut la tenir.

Mesuré : 11 cartes du corpus ont un coût échelonné par un comptage, dont **2** par la taille d'une
zone (`ogn-195-298`, `ven-096-166`, toutes deux `zone:self:trash`), **0** appariée sur cette clef.
Les 9 autres comptent hors zone.

**Ce qui le débloque** : un troisième rôle — *lit* / *s'échelonne sur* — à côté de `provides` et
`requires`, clefé sur `cost_modifier.countedBy.of.zone`. C'est un changement de **forme** de l'index
et pas un correctif, donc il appartient à
[`CardKnowledge`](../../../../../docs/PROJECT_GUIDELINES.md) et au dériveur v2, pas à un
raccommodage. Deux cartes ne le justifient pas seules ; ce qui le justifie est que la question
« qu'est-ce qui *bénéficie* de cette pile ? » n'a aujourd'hui aucune façon d'être posée, alors qu'un
guide de deck la pose en première phrase.

> **Une précision que ce dossier a déjà payée**, et qui vaut ici aussi : le guide annonce Rhasa
> « quasi gratuit », et le [même avertissement qu'en 2026-08-06](#hypotheses-inertes-externe)
> s'applique — la réduction ne porte que sur l'`energy`. Le Power de 1 est irréductible (163.2,
> 164.2.b). « Gratuit » veut dire « un recyclage », ce que le guide finit d'ailleurs par écrire
> lui-même (« *pour un seul recyclage vers le tour 4 ou 5* »). Une description qualitative situe un
> axe, elle ne fixe pas un nombre.

<a id="derivation-contre-guide-mesure"></a>
### La moitié mesurable — le plan dérivé domine sa colonne

Protocole de l'[étape 13](roadmap.md#etape-13-confrontation), inchangé : table croisée, 20 000
parties par case, adversaire `Zed Champion Deck`. Règle de lecture inchangée :
[on lit une colonne, jamais une ligne](roadmap.md#etape-10-colonne).

| politique \ critère | jouable T1 (play / draw) | chaîne `d0` (play / draw) | chaîne `d1` (play / draw) |
|---|---|---|---|
| `keep` | 0,9552 / 0,9964 | 0,1659 / 0,1574 | 0,7076 / 0,7133 |
| `unplayable_first_turn` | 0,9896 / 0,9992 | 0,2893 / 0,2276 | 0,8401 / 0,7965 |
| **`keeps_for:…:d0`** (le plan dérivé) | 0,9883 / 0,9996 | **0,3258** / **0,3243** | 0,8533 / 0,8530 |
| `keeps_for:…:d1` | 0,9865 / 0,9991 | 0,1773 / 0,1699 | 0,8533 / 0,8530 |

Les cases hors diagonale, colonne `d0` :

| Question | play / draw |
|---|---|
| ce qu'un **joueur générique** coûte à ce plan | 0,0365 / **0,0967** |
| ce que le plan coûte **quand il se trompe** de point | 0,1485 / 0,1544 |
| ce que le plan coûte sur le critère générique | 0,0013 / **0,0000** |

**Le plan dérivé n'a fait pire qu'`unplayable_first_turn` sur aucune colonne**, comme sur les deux
decks de l'étape 13, et les trois lectures de cette étape se reproduisent : jouer pour la chaîne est
quasi gratuit, se tromper de point de la courbe reste le plus cher, et le coût du joueur générique
est plus élevé **en second** — ici 0,0967 contre 0,0365, l'écart le plus marqué des trois decks
mesurés à ce jour.

Le 0,0000 de la dernière ligne est un arrondi honnête et non un gain : la différence brute est de
+0,0004 en faveur du plan, pour une erreur type d'environ 0,0002 à ce tirage — **indiscernable de
zéro**, et il ne faut pas la lire comme une victoire sur le critère générique.

<a id="derivation-contre-guide-nedit-pas"></a>
### Ce que cette confrontation ne dit pas

- **Elle ne valide pas le deck**, elle valide la *dérivation*. Que le guide et le dériveur nomment la
  même chaîne dit que la mesure retrouve ce qu'un joueur voit ; ni l'un ni l'autre ne dit que
  `event:move_completed` est le meilleur plan de cette liste ;
- **elle ne mesure que le mulligan**, seule section qu'un playbook v1 porte. Les deux moteurs du §2
  et du §3 se jouent au tour 4 ou 5 — le mulligan ne les atteint pas, et
  [l'oracle ne sait pas leur donner de plafond](roadmap.md#etape-13-oracle) ;
- **un guide n'est pas une vérité de terrain.** C'est un intrant de contrôle : il a déjà eu tort une
  fois dans ce dossier sur un chiffre, et il a de nouveau tort ici sur « gratuit ». Il situe des
  axes, il ne les chiffre pas ;
- **aucun des trois écarts n'a été écrasé**, et c'est le contrat de la task-14 tenu. Aucun KPI n'a
  bougé, aucun dictionnaire n'a été complété, `predict` n'a pas été câblé. Trois pertes sont nommées
  et tarifées ; c'est ce qui les rend reprenables.


<a id="derivation-contre-guide-azir"></a>
## La dérivation confrontée au guide d'un deck, seconde fois — `azir_emperor_of_the_sands_germany_rocklho` (2026-08-17)

C'est le même contrat que [la première confrontation](#derivation-contre-guide) — « *si la
dérivation ne retrouve pas le plan que le guide décrit, c'est un écart à instruire, pas à
écraser* » — exercé sur le 36e deck du corpus, et **l'issue est l'inverse** : là où
`kennen_miracle_yt` avait produit un accord et trois pertes sur les bords, ce deck-ci produit un
**refus** de la dérivation (aucune chaîne `trigger_enabling`, donc pas de playbook) face à un guide
qui décrit un plan en toutes lettres. C'est la première fois qu'un deck dont le plan est décrit
ailleurs tombe dans les « sans chaîne », et c'est exactement le cas que le contrat existe pour
attraper.

La liste est celle qui a **gagné** le premier tournoi européen (~600 joueurs, débrief vidéo de
Rocklho, 36e du même tournoi) : « *Azir s'est très bien débrouillé sur un field envahi de Kennen* ».
La transcription vit hors dépôt (`.local/DeckGuide/`, non suivi) ; ce qui engage est recopié ici.

<a id="derivation-contre-guide-azir-plan"></a>
### Le plan que le guide décrit — trois moteurs, un mulligan

Le guide est explicite sur chacun, et il faut les lire avant les chiffres parce que **rien de ce
qui suit n'en retrouve un seul** :

| Moteur | Ce que le guide dit | Les cartes | La règle |
|---|---|---|---|
| **Equipment → Legend → Sand Soldier** | « *pour un mana, on va pouvoir jouer un Sand Soldier qui va avoir deux de Might directement dans notre base. On peut uniquement faire cet effet si on a joué un gear ce tour. Donc l'idée c'est qu'on va jouer énormément de gear, des gears qui coûtent peu cher* » | `Emperor of the Sands` (sfd-197) : « *:rb_energy_1:, :rb_exhaust:: Play a 2 Might Sand Soldier unit token to your base. Use only if you've played an Equipment this turn* » ; les neuf gears à 1 (`Doran's Shield`, `Eye of the Herald`, `Soul Sword`, ×3) | 376 (capacité activée), 150 (Equipment) |
| **Weaponmaster** | « *quand vous en invoquez un, vous pouvez équiper directement un gear sur le terrain gratuitement* » | la Legend : « *Your Sand Soldiers have [Weaponmaster]* » | 821.1.c — un Play Effect qui paie l'`[Equip]` d'un Equipment contrôlé avec :rb_rune_rainbow: de moins |
| **`Arise!`** (le finisseur) | « *un spell à 6 qui va jouer un Soldier à 2 directement sur le terrain pour chaque gear qu'on contrôle. Si on a quatre gears, on va invoquer quatre Soldiers* » | `Arise!` (sfd-198, Signature) | — |
| `Hall of Legends` | « *lorsqu'on va réussir à conquérir un Battlefield, on va payer un pour ready notre légende […] ça peut nous permettre d'en faire deux sur le même tour* » | sfd-210 : « *When you conquer here, you may pay :rb_energy_1: to ready your legend* » | — |
| `Azir, Sovereign` + `Eye of the Herald` | « *lorsqu'elle va attaquer, va pouvoir move tous les tokens sur le Battlefield où elle avance* » ; « *Eye of the Herald nous permet d'avoir un token quand on move* » | sfd-177 : « *When I attack, you may move any number of your token units to this battlefield* » ; sfd-153, Effect Text : « *When I move, play a 1 Might Recruit unit token here* » | — |
| `Brutalizer`, `B.F. Sword` | « *le tour où il est équipé, il donne de la Might supplémentaire* » ; « *coûte 4 et donne trois de Might* » — « *les deux équipements que vous allez avoir tendance à cibler* » | sfd-042 : Might Bonus **+1**, Effect Text « *If this was attached to me this turn, I have an additional +2* » ; sfd-161 : Might Bonus **+3** | 137, 136 |

**Et le mulligan, comme pour Kennen, est décrit sans le nommer** : « *Les cartes les plus
importantes à piocher dans notre deck, ce sont les gears à 1. C'est pour ça qu'on en a neuf. Si
vous en piochez un sur le play, vous pouvez jouer votre gear à 1, taper votre légende et avoir
directement un Sand Soldier.* » C'est un critère de **présence d'un rôle** — un gear à 1 en main —
dont l'autre bout est la Legend, garantie en Legend Zone.

<a id="derivation-contre-guide-azir-refus"></a>
### Ce que la dérivation voit — une clef, et aucune candidate

`riftbound:playbook:derive --candidates` sur ce deck :

| Chaîne | Nature | Assemblage T0 | Copies P/C | Goulot | Plafond |
|---|---|---|---|---|---|
| `zone:self:battlefield` | `cost_enabling` | 0,2838 * | 5/3 | 3 | — |

Une seule clef, de coût : les tokens de la Legend, de `Guards!` et d'`Arise!` (fournisseurs)
nourrissent `Deathgrip` (« *Kill a friendly unit to give +Might equal to its Might to another
friendly unit* »). C'est **juste** — le guide décrit bien Deathgrip comme « *tuer une de nos unités
pour donner la Might de l'unité tuée à une de nos autres unités* » — mais c'est un appariement de
coût, hors des candidates par le [⚖️ n°1](roadmap.md#etape-13-selection), et l'astérisque dit
qu'une extrémité est garantie (la Legend). Aucune clef `event:` : **0 appariement `trigger`**,
lien fournisseur → écouteur `0 / 0 / 0`. Le deck rejoint les « sans chaîne », qui passent de 9 à 10.

Ce que les KPI en voient, situé dans la ligne de base (`app:deck:position`, 36 decks) :

| Chemin | Valeur | Rang | Ce que ça dit |
|---|---|---|---|
| `boardPressure.unitCopies` | **1** | 1/36 | une seule unité imprimée au main deck (`Vi, Peacekeeper`) |
| `boardPressure.totalMight` | **5** | 1/36 | tout le Might imprimé du deck |
| `costCurve.byCost.1` | **15** | 32/32 | le plus de cartes à 1 du corpus |
| `interactionSpeed.byTurn.1.payable` | 0,9262 | 36/36 | presque tout est payable au tour 1 |
| `tokenPressure.mightUplift` | **2,4** | 36/36 | les tokens valent 2,4 fois le Might imprimé — de très loin le plus fort du corpus (Q3 = 0,1875) |
| `tokenPressure.guaranteedTokens` / `conditionalTokens` | 5 / 1 | 33/36, 14/36 | `Guards!` ×2 + `Arise!` ×3, et la Legend |
| `tokenPressure.alwaysAvailableTokenCards` | 1 | 35/36 | la Legend, toujours disponible |

Les KPI **disent la vérité de la liste imprimée** — un deck sans unités, tout en cartes à 1, dont
le corps vient de tokens — et le [KPI 24](kpi-board.md#kpi-24) est le seul à voir où est le
plan (`mightUplift` 2,4). Mais il compte des **copies** (« compté, jamais estimé ») : la Legend est
**un** token conditionnel alors que sa capacité se réactive à chaque tour, et `Arise!` est **un**
token par exemplaire alors qu'il en joue « *un pour chaque gear qu'on contrôle* ». C'est la
doctrine du KPI et non un défaut ; c'est simplement ce qui fait que ce deck est le premier du
corpus dont la pression au plateau se lit **entièrement hors** de la famille pioche.

<a id="derivation-contre-guide-azir-ecarts"></a>
### Pourquoi la dérivation ne voit rien — quatre causes, et la première n'est pas la dérivation

<a id="derivation-contre-guide-azir-equipment"></a>
#### 1. Le corpus normalisé perd l'Effect Text (136) et le Might Bonus (137) de TOUS les Equipment — 40 cartes

C'est la découverte de cette confrontation, et elle est **en amont de tout le reste** : ni la
grammaire, ni l'index, ni les KPI ne peuvent lire ce qui n'est pas dans `cards.normalized.json`.

Le règlement définit deux caractéristiques propres aux Equipment. La **136** : « *Some cards have a
separate section of text below the Rules Text. This is referred to as the Effect Text* », qui
« *can contain additional Abilities* » (136.2), « *inactive unless the card with the Effect Text is
Attached* » (136.2.b), et dont « *the abilities […] are appended to the Rules Text of the card to
which the card with the Effect Text is Attached* » (136.2.c) — l'exemple de la 136.2.d est
**Brutalizer**. La **137** : « *Some cards have a Might Bonus in their lower right corner, expressed
as an operator plus an integer* », qui « *modulates the Might of the card to which the card that has
the Might Bonus is Attached* » (137.3). La 150.2 les rattache : « *Equipment have effect text and a
Might bonus.* »

**La donnée source les porte, sous deux champs de premier niveau que le normaliseur ne lit pas** :
`effect.richText.body` et `mightBonus.value`. `RiftboundCardNormalizer` ne consulte que
`text.richText.body` pour `rules.text`, et `might` pour le Might — `effect` et `mightBonus`
n'apparaissent nulle part dans le fichier. Mesuré sur `cards.json` :

| | Cartes |
|---|---|
| portent `mightBonus` (= gears taggés `Equipment`) | **40** — la totalité (SFD 31, UNL 5, VEN 4) |
| portent `effect` | 32 (31 Equipment + `Shadows of the Past`, dont l'`effect` vaut « 1 » — un défaut de source, pas un texte) |
| dont l'Effect Text est **absent** du `rules.text` normalisé | **32 / 32** |
| Might Bonus | +0 ×6, +1 ×12, +2 ×14, +3 ×6, +4 ×2 |
| decks du corpus qui jouent au moins un Equipment au main deck | **15 / 36** |

Ce que ce deck-ci perd, carte par carte — **16 exemplaires sur 39** :

| Carte | Might Bonus perdu | Effect Text perdu |
|---|---|---|
| `B.F. Sword` ×3 | **+3** | — |
| `Brutalizer` ×3 | +1 | « *If this was attached to me this turn, I have an additional +2 :rb_might:* » |
| `Doran's Shield` ×3 | +1 | « *[Tank]* » |
| `Eye of the Herald` ×3 | +0 | « *When I move, play a 1 :rb_might: Recruit unit token here* » — un **écouteur de `move_completed`** |
| `Soul Sword` ×3 | +1 | « *[Level 3] I have an additional +1 :rb_might:* » |
| `Hand Hammer` ×1 | +1 | « *I have +2 :rb_might: while I'm at a battlefield with exactly one other unit you control* » |

**Ce que ça coûte à la dérivation, précisément** : `Eye of the Herald` écoute `move_completed`, et
`Azir, Sovereign` le fournit (« *move any number of your token units* », `provides:
event:move_completed` dans l'index d'aujourd'hui). La chaîne `event:move_completed` — celle-là même
que Kennen et Zed Lex 1 jouent — **existe dans ce deck et le guide la décrit** (« *Eye of the Herald
nous permet d'avoir un token quand on move* »), et elle n'a aucun écouteur dans l'index parce que
l'écouteur est un Effect Text. C'est la seule candidate `trigger_enabling` que ce deck aurait
aujourd'hui, et elle manque pour une raison qui n'a rien à voir avec les chaînes.

**Ce que ça coûte aux KPI** : le [KPI 18](kpi-board.md#kpi-18) somme un Might imprimé de **5** là
où le deck porte 16 exemplaires d'Equipment totalisant **+19** de Might Bonus (9 par les trois `B.F. Sword` seuls) —
« *la B.F. Sword, c'est juste un rapport qualité-prix qui est exceptionnel* ». Le
[KPI 21](kpi-board.md#kpi-21) compte 9 modificateurs de Might (`En Garde`, `Discipline`,
`Deathgrip`) et aucun des 16 permanents. Le [KPI 24](kpi-board.md#kpi-24), lui, ne perd rien : les
tokens sont dans le Rules Text.

**Et ça touche la confrontation précédente** : `Last Rites` (sfd-150) y était lu comme l'écouteur de
`zone:self:trash` — « *pour jouer une unité depuis votre défausse* ». Ce que l'index voit de
`Last Rites` est son **coût** d'`[Equip]` (« *Recycle 2 cards from your trash* », dans le Rules
Text) ; l'effet cité — « *When I conquer or hold, you may play a unit from your trash* » — est un
Effect Text, donc **hors artefact**. La clef existait, mais pas pour la raison écrite : le lecteur
avait raison sur la carte et l'index avait raison sur une autre moitié de la même carte.

**Ce qui le débloque, et pourquoi ce n'est pas une ligne** : lire les deux champs dans
`RiftboundCardNormalizer` est trivial ; ce qui ne l'est pas est **où ils vont** dans l'artefact,
et c'est un ⚖️ avant d'être un correctif :

- l'Effect Text n'est **pas** le Rules Text de la carte : ses capacités sont celles de la carte
  **à laquelle elle est attachée** (136.2.c), inactives autrement (136.2.b), et « *this* » y
  désigne l'attachement quand « *I* » désigne le porteur (136.2.d). Le concaténer à `rules.text`
  ferait lire « *When I move* » comme le Move du gear — faux —, et le grammaire produirait des
  artefacts structurellement valides et sémantiquement faux, le piège de `docs/CARDAST.md`. La
  forme rule-grounded est une **section à part** de la carte normalisée et de l'artefact
  (schéma 2.x, fondé sur la 136), analysée par la même grammaire ;
- le Might Bonus est une **caractéristique imprimée** comme `might` (137.1) et n'a rien à faire
  dans un texte : un champ numérique nullable, fondé sur la 137, à côté de `might` ;
- l'index a ensuite une question à poser : les capacités d'un Effect Text **produisent et
  écoutent** comme les autres, mais **sous condition d'attachement** — donc derrière un
  `event:attach` que la carte fournit elle-même par `[Equip]`, ou qu'un `[Weaponmaster]` fournit
  pour elle. C'est le second niveau du plan de ce deck.

Rien de tout ça n'est fait ici : **la confrontation tarife, elle n'écrase pas**, et un normaliseur
qui bougerait sans que le schéma dise où va la donnée déplacerait 40 artefacts sans qu'aucun
rapport ne le voie.

<a id="derivation-contre-guide-azir-condition"></a>
#### 2. Une condition « si un événement a eu lieu » n'est pas un `requires` — 14 cartes, dont la Legend

La capacité activée de la Legend est le premier moteur du deck, et son artefact est **exact** :
`useRestriction.condition = {kind: event_occurred, eventId: card_played, filter: {tags:
[Equipment], controller: friendly}, scope: this_turn}` — « *Use only if you've played an Equipment
this turn* », mot pour mot. Mais `InteractionIndexBuilder` ne lit en `requires` d'événement que
les **déclencheurs** (`trigger.events`) ; une condition `event_occurred` n'entre nulle part.

Mesuré sur le corpus : **18 occurrences sur 14 cartes**, toutes de portée `this_turn` —
`card_played` 10 (6 cartes), `chosen` 3, `permanent_killed` 3, `reveal` 2 — dont 12 en
`condition` d'une capacité, 4 en `useRestriction`, 2 en filtre d'événement surveillé. **Aucune**
de ces 14 cartes n'est aujourd'hui en `requires` sur l'événement qu'elle conditionne. C'est la
colonne `condition_enabling` de §5.2, déclarée vide dans `InteractionIndex::NATURES` (« *rien ne
les indexe encore* ») — la confrontation lui donne son premier cas motivant et son prix.

**Et lire la condition ne suffirait pas**, ce qu'il faut savoir avant de la lire : `provides:
event:card_played` désigne aujourd'hui les 56 cartes qui *font jouer* quelque chose (Fizz, un
`play` depuis la défausse…), jamais la carte **jouée** — sinon toute carte fournirait cette clef.
Le plan de ce deck est « une carte *avec le tag Equipment* est jouée », et l'index n'a pas de
clef typée par le filtre du consommateur. C'est la même limite que le lien de l'étape 14.1 avait
contournée pour les déclencheurs (confronter le sujet du `TriggerNode` aux fournisseurs), à
transposer aux conditions : **une décision de forme, pas un champ oublié**.

<a id="derivation-contre-guide-azir-keyword"></a>
#### 3. `keyword:` n'est écrit par personne — 112 nœuds sur 92 cartes, et un texte qui l'affirmait

« *Your Sand Soldiers have [Weaponmaster]* » est un `modifier` `grant_keyword` dans l'artefact de
la Legend, et l'[étape 12](roadmap.md#etape-12) écrit que `keyword_composition` « *en a côté offre
(`grantedKeywordId`)* ». **C'est faux depuis toujours, et l'index le montre** : aucune clef
`keyword:*` n'existe dans `provides` — la lecture de `grantedKeywordId` dans `indexCard()` est
placée **après** le `continue` qui écarte tout nœud sans `effectId` connu de la table des zones,
donc un `modifier` ne l'atteint jamais. 112 nœuds sur 92 cartes (`ganking` 28, `assault` 25,
`deflect` 20, `shield` 11…) sortent de l'index sans rien offrir, et la colonne `keyword` de
`riftbound:deck:interactions` vaut 0 sur les 36 decks. Rien ne le déclarait exiger non plus, ce qui
est l'autre moitié écrite à l'étape 12 — mais une offre affirmée et jamais écrite est un défaut
de texte, pas une colonne vide.

Ce que ça vaut pour ce deck est petit (aucune carte n'**exige** Weaponmaster) ; ce que ça vaut pour
le dossier est que la roadmap de l'étape 12 affirmait un côté qui n'existe pas. À corriger dans le
même geste que le point 1, puisque `Weaponmaster` est précisément ce qui relie les tokens aux
Equipment (821.1.b).

<a id="derivation-contre-guide-azir-count"></a>
#### 4. « Pour chaque Equipment que vous contrôlez » — le troisième rôle, encore

`Arise!` est exact dans son artefact (`repeat` × `count` de `Equipment` `friendly` → `create_token`)
et n'apparie rien : « s'échelonne sur » n'est pas un rôle de l'index. C'est
[la troisième perte de la première confrontation](#derivation-contre-guide-cout-echelonne)
(`Rhasa`, un coût réduit par la taille d'une zone), retrouvée sur un **effet** cette fois — la
même conclusion vaut : un troisième rôle, donc `CardKnowledge`, pas un raccommodage. Le KPI 24 le
compte pour **un** token par exemplaire, ce que sa doctrine assume (« compté, jamais estimé »).

<a id="derivation-contre-guide-azir-garanti"></a>
### Ce que le mulligan du guide dit du motif `out_of_hand`

Le guide mulligane pour **un gear à 1**, parce que l'autre bout — la Legend — est garanti. Or le
dériveur écarte sous le motif `out_of_hand` toute chaîne dont une extrémité n'a **aucun exemplaire
tirable** (Legend Zone, Champion Zone) : « *le critère mulliganerait à l'infini après elle* ». La
raison est juste pour le critère `d0` tel qu'il est écrit — il cherche **les deux** bouts en main.
Mais ce guide montre qu'une chaîne à bout garanti **est un plan**, et que son critère est `d0`
restreint au **bout tirable**. Ce n'est pas un écart aujourd'hui, puisque la chaîne
Equipment → Legend n'existe pas encore dans l'index (point 2) ; c'est ce qu'il faudra ne pas
reperdre le jour où elle existera : la refuser en `out_of_hand` refuserait le plan du deck qui a
gagné le tournoi. La [tranche 1 du dériveur](roadmap.md#etape-13-trouve) l'avait d'ailleurs vu de l'autre
côté — « *44 chaînes portent un rôle garanti* », marquées d'un astérisque plutôt que corrigées.

En forme close, l'intrant de contrôle pour ce jour-là — **ce n'est pas un critère dérivé, c'est
ce que le guide nomme, chiffré pour être comparable** : neuf gears à 1 dans un main deck de 39,
main d'ouverture de quatre cartes (117 juge cette main-là) :

| Question | Valeur |
|---|---|
| au moins un gear à 1 dans la main d'ouverture (4 cartes) | **0,6668** |
| au moins un gear à 1 parmi les 5 premières cartes vues (main + pioche du tour 1) | 0,7525 |
| au moins un gear à 1 après un mulligan qui écarte deux non-gears d'une main sans gear (117.1, repioche parmi 35) | 0,8180 |

<a id="derivation-contre-guide-azir-mesure"></a>
### La moitié mesurable — le critère générique est saturé sur ce deck

Il n'y a pas de plan dérivé à mesurer. Ce qui se mesure est ce que le **joueur générique** fait de
cette liste, et c'est instructif en soi (`riftbound:mulligan:measure`, 20 000 mises en place,
adversaire `Zed Champion Deck` en `keep`) :

| politique, siège 0 | jouable T1 (play / draw) | mulligans (m=0 / 1 / 2, play) | m moyen (play / draw) |
|---|---|---|---|
| `keep` | 0,9918 / 0,9991 | 100 % / — / — | 0 / 0 |
| `unplayable_first_turn` | 0,9993 / 1,0000 | 24,8 % / 43,8 % / 31,5 % | **1,067** / 0,702 |

Forme close, sans mulligan : 0,9923 en premier, 0,9992 en second. **Le critère générique ne
distingue plus rien** : 15 cartes à 1 sur 39 rendent presque toute main « jouable au tour 1 »
— une main `Defy` + `En Garde` l'est autant qu'une main `Doran's Shield`, et seule la seconde est
le plan. `unplayable_first_turn` mulligane pourtant **trois mains sur quatre** en premier, parce
qu'elle écarte chaque carte injouable au tour 1 (les 3+ : `Guards!`, `Hidden Blade`, `B.F. Sword`,
`Arise!`, `Vi`) — c'est-à-dire, sur ce deck, ce que le guide nomme comme finisseur et comme cible
prioritaire de l'adversaire. Ce que ça coûte au plan n'est **pas mesurable aujourd'hui** : il n'y a
pas de clef à passer à `--chain1`, faute de chaîne (points 1 et 2). C'est le prix des quatre
causes, dit d'une autre façon.

<a id="derivation-contre-guide-azir-nedit-pas"></a>
### Ce que cette confrontation ne dit pas

- **Elle ne dit pas que la dérivation a tort** — elle dit que **la donnée** qu'elle lit est
  incomplète (point 1) et que l'index n'a pas encore deux formes que ce deck demande (points 2 et
  4). Une dérivation qui aurait retenu une chaîne sur ce que le corpus normalisé porte
  aujourd'hui aurait *inventé* le plan ; refuser était la réponse juste à la donnée fausse ;
- **elle ne valide pas le deck.** Qu'il ait gagné un tournoi est ce qui rend l'écart coûteux, pas
  ce qui rend le guide vrai — un guide reste un intrant de contrôle, comme la première fois ;
- **aucun des quatre écarts n'a été écrasé.** Aucun KPI n'a bougé (`remeasure` : 384 valeurs, 0
  écart), aucun dictionnaire n'a été complété, le normaliseur n'a pas été touché, aucun playbook
  n'a été écrit à la main. Le point 1 est un **chantier à cadrer** — la forme que prennent l'Effect
  Text et le Might Bonus dans le schéma est un ⚖️ —, et il précède les trois autres : sans lui, la
  seule chaîne `trigger_enabling` de ce deck (`event:move_completed`, `Azir, Sovereign` →
  `Eye of the Herald`) n'a pas d'écouteur, et rien de ce que l'index apprendrait ensuite ne le
  rendrait visible.

<a id="derivation-contre-guide-azir-task20"></a>
### Ce que la task-20 a changé — la chaîne EXISTE, la dérivation refuse toujours (2026-08-17, le soir)

> **Cette sous-section se pose SOUS l'instruction et n'en réécrit pas une ligne.** Les quatre
> causes ci-dessus restent le constat du matin, avec leurs chiffres ; ce qui suit dit ce que le
> chantier en a fermé, ce qu'il a laissé, et ce qu'il a trouvé en chemin. Un chiffre remplacé en
> silence ne dirait pas ce qui l'a déplacé.

**Le point 1 est fermé.** `RiftboundCardNormalizer` lit `effect.richText.body` et
`mightBonus.value`, la carte normalisée porte `rules.effectText` et `mightBonus`, `card_riftbound`
porte deux colonnes, la fiche de carte les montre, et l'artefact CardAst porte
`effectTextAbilities` — **une section à part** (schéma 2.151), analysée par la même grammaire, pour
la raison de règle que l'instruction avait déjà écrite (136.2.b, 136.2.c, 136.2.d ; 718.3 et 719.1
le redisent depuis l'autre bout). Mesuré : **40 Might Bonus, 31 Effect Texts** (32 moins celui de
`ven-103-166`, écarté et journalisé), **31 artefacts** réellement modifiés sur 1 180, zéro
régression sur le Rules Text.

**Le point 3 est fermé aussi**, et il l'a été dans le même geste parce que le motif était le
même — une donnée que personne ne lisait. `provides` passe de 55 à **67 clefs**, douze `keyword:*`
apparaissent. La colonne `keyword` de `riftbound:deck:interactions` **reste à zéro sur les 36
decks**, ce que l'instruction annonçait déjà : aucune carte n'**exige** un mot-clef, et un axe
n'apparie que si ses deux côtés existent.

**Les points 2 et 4 sont intacts**, hors périmètre par décision de cadrage.

#### La chaîne du guide existe enfin, et elle est mesurée `nominal`

`riftbound:deck:interactions --deck="Azir Emperor Of The Sands Germany Rocklho" --detail` :

```
event:move_completed   ≤2   nominal(2/2)   ogn-043-298, sfd-177-221  →  sfd-153-221
```

C'est exactement ce que le guide décrit — `Azir, Sovereign` bouge ses tokens, `Eye of the Herald`
en fait un de plus — et c'est la seule ligne du corpus qui bouge : sur les 36 decks,
`riftbound:deck:interactions` ne déplace **qu'Azir** (trigger 0 → 1, corpus 58 → 59). Un correctif
d'index qui ne déplace qu'un deck dit que la perte était **localisée aux Equipment** et pas diffuse.

**Et la dérivation le refuse encore**, sous un motif neuf : le lien de l'[étape
14.1](roadmap.md#etape-14-1) mesure `nominal(2/2)`, donc `practically_inert` — le quatrième motif,
ajouté par l'amendement du ⚖️ n°1 (2026-08-16). Le refus est passé de « ce deck n'a aucune chaîne »
à « ce deck a une chaîne, et la mesure la démontre inerte ». C'est un refus **plus précis**, pas un
refus identique.

<a id="derivation-contre-guide-azir-porteur"></a>
#### Pourquoi ce `nominal` est douteux — « I » dans un Effect Text ne désigne pas la carte

Ce qui suit est **instruit et non tranché** : c'est un ⚖️ pour Raulnet, et la task-20 a publié la
mesure telle quelle plutôt que de la corriger en passant.

`ChainLink::onItself()` conclut `nominal` par la voie du **type** : le fournisseur bouge des
`unit` (`Azir, Sovereign` : `cardTypeIds: [unit]`, `controller: friendly`,
`namedConditions: [is_token]`), l'écouteur est un `gear`, les deux ensembles sont disjoints, donc
« quand **je** bouge » ne peut pas être déclenché par ce fournisseur. Le raisonnement est correct
**pour un Rules Text**.

Il ne l'est pas pour un Effect Text, et le règlement le dit trois fois :

| Règle | Ce qu'elle écrit |
|---|---|
| 136.2.c | les capacités de l'Effect Text sont « *appended to the Rules Text of the card to which the card with the Effect Text is Attached* » |
| 136.2.d | « *this* » y désigne l'attachement, « *I* » le porteur |
| 718.3 / 719.1 | l'attaché « *appends the abilities in its Effect Text to the Rules Text of the Top-Most card* » |

Donc `subject.object: self` dans une section 136 désigne le **Top-Most Card**, c'est-à-dire l'unité
sur laquelle le gear est équipé (716, 818) — jamais le gear, qui « *cannot be moved separately from
the Top-Most Card* » (718.5.c). Confronté aux types du **porteur** et non à ceux de la carte,
`Eye of the Herald` sur un token d'Azir donnerait `practical`.

**Ce que ça demanderait, nommé** : `ChainLink` devrait savoir de quelle section vient l'écouteur,
et à quels types un Equipment peut s'attacher — deux faits que l'artefact porte déjà séparément
(la section depuis la 2.151, la cible de l'`[Equip]` dans `abilities[0].effect.attachTo.filter`),
mais dont le rapprochement est une **décision de forme** sur l'étape 14.1 et pas un correctif. Le
faire en passant aurait déplacé la mesure de lien de tout le corpus dans le même commit que
l'entrée de la donnée, et le diff n'aurait plus dit lequel des deux avait bougé quoi.

<a id="derivation-contre-guide-azir-task30"></a>
#### ✅ TRANCHÉ ET MESURÉ — task-30, tranche 3 (2026-08-25) : le `nominal` était bien douteux

Les deux ⚖️ que la task-20 avait laissés ouverts sont fermés, **et par des réponses opposées** — ce
qui est le résultat le plus intéressant de l'instruction : la première hypothèse était juste, la
seconde aussi, et leur conjonction laisse le refus en place sous un **troisième** motif.

**⚖️ n°1 — le `nominal` était faux, et il devient `practical`.** `ChainLink` sait désormais de
quelle section vient un sujet, et confronte un sujet de la section 136 aux types du **porteur** et
non à ceux de la carte. Les deux faits sont exactement ceux que l'instruction nommait : la section
(schéma 2.151) et le filtre `attachTo` de l'`[Equip]` (818.1.b.2 — « *The chosen Unit will become
the Top-Most Card for the Attach action* »), lu sur la carte plutôt que supposé.

```
event:move_completed   ≤2   practical(1/2)   ogn-043-298, sfd-177-221  →  sfd-153-221
```

Mesuré sur les 36 decks : **un seul couple bouge** — couples `nominal` 42 → **41**, `practical`
280 → **281**, `indeterminate` inchangé à 50. Le second couple d'Azir (`ogn-043-298`) reste
`nominal`, ce qui est juste : il ne bouge pas d'unité amie.

**⚖️ n°2 — le bout garanti était réel, et c'est lui qui refuse maintenant.** L'instruction
l'avait prédit mot pour mot (« *elle retomberait de toute façon sur le cas à bout garanti* »), et
c'est ce qui arrive : `riftbound:playbook:derive --deck="Azir…" --candidates` publie
**`0/3` copies fournisseur** et le motif **`out_of_hand`** — `Azir, Sovereign` est la **Legend**,
donc aucune main ne peut la tirer et le critère de mulligan chercherait à l'infini une carte
qu'aucune pioche ne donne.

**Le refus a donc changé de nature une seconde fois**, et la progression vaut d'être lue :

| Date | Motif | Ce qu'il dit |
|---|---|---|
| 2026-08-17 (matin) | *aucune chaîne* | l'index ne voyait pas l'Effect Text |
| 2026-08-17 (soir, task-20) | `practically_inert` | la chaîne existe, la mesure la démontre inerte |
| **2026-08-25 (task-30)** | **`out_of_hand`** | **la chaîne est vivante, et son fournisseur n'est pas tirable** |

C'est un refus **plus précis** à chaque fois, et le troisième n'est plus une limite du dépôt : il
décrit le deck. Un plan de mulligan ne peut pas viser une Legend que le montage pose (107.4.d) —
ce n'est pas la dérivation qui manque quelque chose, c'est cette chaîne-là qui n'est pas un plan de
main d'ouverture. **Ce que le guide décrit reste vrai** ; ce que le playbook sait exprimer ne le
couvre pas, et la ligne à instruire ensuite est celle-là : un critère qui ne cherche que le **bout
tirable** d'une chaîne dont l'autre est garanti.

**Aucun playbook ne bouge** : `riftbound:playbook:derive` rend *0 écrit, 26 inchangé, 10 sans
chaîne*, et `remeasure` 429 valeurs / 0 écart. Le corpus reste à **26 playbooks sur 36**, Azir
compris dans les dix.

<a id="derivation-contre-guide-azir-deux-refus"></a>
#### Une seconde raison, indépendante, et déjà instruite

Même si le lien devenait `practical`, ce deck retomberait sur le motif que
[la section précédente](#derivation-contre-guide-azir-garanti) discute : `--candidates` publie
**`0/3` de copies fournisseur** pour cette chaîne — `Azir, Sovereign` est la **Legend**, donc zéro
exemplaire au main deck, et l'assemblage `0,2838` sort étoilé (une extrémité garantie). C'est mot
pour mot le cas « une chaîne à bout garanti **est** un plan, et son critère est `d0` restreint au
bout tirable », que l'instruction du matin annonçait comme la chose à ne pas reperdre le jour où
cette chaîne existerait. **Ce jour est arrivé.**

Les deux raisons convergent et aucune n'a été écrasée. Le tableau que la dérivation publie :

| Chaîne | Nature | Assemblage T0 | Copies P/C | Plafond | Motif d'écart |
|---|---|---|---|---|---|
| `event:move_completed` | `trigger_enabling` | 0,2838 * | 0/3 | ≤2 | **lien inerte** |
| `zone:self:battlefield` | `cost_enabling` | 0,2838 * | 8/3 | — | nature (⚖️ n°1) |

<a id="derivation-contre-guide-azir-pas-mesure"></a>
#### Pas de confrontation en simulation, et c'est une conséquence et non un oubli

`riftbound:mulligan:measure` en croisé demandait un `keeps_for:…` à comparer, donc un playbook.
Azir n'en a pas : le corpus reste à **26 playbooks sur 36 et 10 listes sans chaîne**, inchangé.
La moitié mesurable publiée [plus haut](#derivation-contre-guide-azir-mesure) — le critère
générique saturé à 0,9923 sans mulligan, `unplayable_first_turn` qui mulligane trois mains sur
quatre — reste donc la seule mesure de simulation qu'on ait sur cette liste, et elle est
inchangée : rien de ce chantier ne touche à ce que le mulligan générique fait d'une main.

Ce qui a changé est qu'il existe désormais une clef à passer à `--chain1`
(`event:move_completed`), ce que l'instruction du matin donnait comme impossible. La mesure
deviendra donc faisable **le jour où un des deux refus tombe**, et pas avant.

<a id="derivation-contre-guide-azir-kpi"></a>
#### Ce que les KPI voient maintenant, et ce qu'ils refusent toujours de faire

Le [KPI 21](kpi-board.md#kpi-21-equipment) porte une facette imprimée : sur cette liste,
**16 exemplaires d'Equipment, 6 cartes, +19 de Might Bonus** — le rang 36/36 du corpus en
exemplaires. L'instruction du matin annonçait « +19, dont 9 par les trois `B.F. Sword` », et la
mesure le confirme exemplaire par exemplaire ; le « 21 » du message de commit `c442f8c` était une
erreur d'addition.

**Le KPI 18 n'a pas bougé d'un point** (`remeasure` : 384 valeurs, 0 écart), et c'est délibéré : la
435.1.d module le Top-Most Card, donc un bonus se porte et ne se pose pas. Ce deck reste à
`printedMight` **5** pour `unitCopies` **1** — la lecture qui a ouvert cette confrontation est
toujours exacte, elle a simplement cessé d'être la seule.


<a id="derivation-contre-guide-ornn"></a>
## La dérivation confrontée au guide d'un deck, troisième fois — `ornn_fire_below_the_mountain` (2026-09-07)

C'est le même contrat que [la première confrontation](#derivation-contre-guide) et
[la seconde](#derivation-contre-guide-azir) — « *si la dérivation ne retrouve pas le plan que le
guide décrit, c'est un écart à instruire, pas à écraser* » — exercé sur le 37e deck du corpus, et
**l'issue est une troisième**, distincte des deux précédentes :

| | l'issue | ce que la confrontation a trouvé |
|---|---|---|
| `kennen_miracle_yt` (35e) | un **accord** | la chaîne dérivée est celle du guide, trois pertes sur les bords |
| `azir_emperor_of_the_sands_germany_rocklho` (36e) | un **refus** | aucune candidate `trigger_enabling`, quatre causes tarifées |
| `ornn_fire_below_the_mountain` (37e) | **un plan, et il est FAUX** | une candidate unique est retenue, et la moitié de son lien `practical` repose sur une lecture erronée que les artefacts suffisent à réfuter |

C'est le cas que les deux premières confrontations n'avaient pas produit et que le contrat existe
tout autant pour attraper : **la dérivation ne se tait pas, elle répond — et sa réponse ne tient
pas.** Un refus s'instruit ; un plan faux se lit comme un plan.

La liste est celle de **The Manland**, vainqueur du tournoi majeur de Barcelone — un aggro
équipement dont le guide (Léo et Bryan, 820 lignes de transcription) dit lui-même qu'il est
« *straight forward* » : « *tu poses des unités, tu équipes des gears, tu cascades tes gears* ».
La transcription vit hors dépôt (`.local/DeckGuide/`, non suivi) ; ce qui engage est recopié ici.

<a id="derivation-contre-guide-ornn-plan"></a>
### Le plan que le guide décrit — un moteur, deux robinets, une cascade

Le guide est explicite sur chacun, et il faut les lire avant les chiffres parce que **la dérivation
n'en retrouve aucun** :

| Pièce | Ce que le guide dit | La carte | La règle |
|---|---|---|---|
| **Pit Crew** — le moteur | « *trois Pit Crew qui se préparent quand vous jouez un gear. Ça vous permet de conquérir avec le Pit Crew et de le remettre en base pour le protéger, ou même d'aller conquérir deux champs de bataille avec le même Pit Crew en un tour* » | `Pit Crew` (ogn-091-298) : `triggered` sur `card_played`, sujet `filtered` `cardTypeIds: [gear]`, effet `ready self` | 416 (Ready), 383.4.a |
| **La Legend** — le robinet de runes | « *en réaction, vous pouvez rajouter un [recyclage] uniquement pour jouer des gears ou pour utiliser des capacités de gear* » — « *le Sprite Fountain coûte de et un recyclage, mais ce recyclage peut être payé par votre légende* » | `Fire Below the Mountain` (sfd-189-221) : `activated`, `[Reaction]`, coût `exhaust`, effet `add_resource power 1`, `useRestriction.purposes: [{play, gear}, {activate_ability, gear}]` | 813 (Reaction), 430.2 (Add), 377 |
| **Ornn's Forge** — la remise | « *tant que vous contrôlez ce champ de bataille, le premier gear non-token chaque tour que vous allez jouer coûte un de moins. Le Poro Snax serait gratuit avec la légende* » | `Ornn's Forge` (sfd-213-221) : `static` / `cost_modifier`, filtre `gear` `friendly` `lacksNamedConditions: [is_token]`, `appliesToOrdinal: {ordinal: 1, scope: this_turn, eventId: card_played}` | 356.4 (les remises), 383.1 (le rang) |
| **Veiled Temple** — le second Ready | « *quand vous avez conquis ici, vous pouvez préparer un gear, et si vous ciblez un équipement vous pouvez le détacher. En sachant que le Patched Porobot est aussi considéré comme un gear, vous pouvez donc le préparer* » | `Veiled Temple` (sfd-221-221) : `triggered` sur `conquered`, `location: here`, `ready` un gear ami puis `detach` conditionnel | 416, 719 (l'attaché) |
| **Seat of Power** — le robinet de cartes | « *vous piochez une carte pour chaque autre champ de bataille où vous avez d'autres unités* » | `Seat of Power` (sfd-217-221) : `triggered` sur `conquered` | 414 |
| **Ornn, Blacksmith** — le chercheur de gear | « *quand vous le jouez ou quand il conquiert un champ de bataille, vous regardez les quatre cartes du dessus, vous pouvez y révéler un gear, le piocher, et vous recyclez le reste. Dans un deck qui a 19 gears, il y a de fortes chances que vous en touchiez un* » | `Ornn, Blacksmith` (sfd-058-221) | 425.4.a — le « *look at the top N* » que la [task-99](../../../../../docs/tasks/task-99-reveler-une-main-un-regard.md) a écrit |
| **La cascade** — le vrai plan de victoire | « *envoyer une unité suréquipée sur le champ de bataille, la faire mourir pour au passage faire mourir une unité adverse ; on récupère ses équipements, on rééquipe à une autre unité qui va faire la même, ainsi de suite* » | `Brutalizer` (sfd-042-221, Effect Text « *+2 si équipé ce tour* »), `Sterak's Gage`, `Cloth Armor`, `Guardian Angel`, plus `Aspiring Engineer` (sfd-061-221) qui rend un gear du Trash à la main | 149.3 (le gear orphelin), 435 (Attach), 108.2.d |

**Et le mulligan n'est PAS décrit**, à la différence des deux guides précédents : la seule phrase
qui s'en approche est « *ça keepe instantanément ça, la main elle est trop bien* ». C'est un fait de
plus et non un manque — voir [la moitié mesurable](#derivation-contre-guide-ornn-mesure), où le
critère générique explique pourquoi il n'y avait rien à dire.

<a id="derivation-contre-guide-ornn-derivation"></a>
### Ce que la dérivation retient — une chaîne, et ce n'est aucune de celles-là

`riftbound:playbook:derive --deck="Ornn Fire Below The Mountain" --candidates` :

| Chaîne | Nature | Assemblage T0 | Copies P/C | Goulot | Plafond |
|---|---|---|---|---|---|
| **`event:permanent_killed`** | **`trigger_enabling`** | **0,1195** | **3/6** | **3** | **≤3** |
| `resource:power` | `cost_enabling` | 0,8708 * | 3/15 | 3 | — |
| `zone:either:hand` | `cost_enabling` | 0,0447 | 2/3 | 2 | — |
| `zone:self:main_deck` | `cost_enabling` | 0,8182 * | 0/13 | 0 | — |

Une seule candidate de nature `trigger_enabling`, donc retenue sans départage, et le **27e
playbook du corpus** est écrit : `chain_distance:event:permanent_killed:d0`, lien `practical`
(4 couples pratiques / 0 indéterminé / 2 nominaux). Les trois autres clefs sont des appariements de
**coût**, écartées par le ⚖️ n°1 de la task-14.

**Ce que la chaîne retenue apparie**, en toutes lettres :

| Rôle | Cartes | Ce qu'elles font | Exemplaires au main deck |
|---|---|---|---|
| fournisseurs | `Poro Snax` (sfd-046-221) | coût d'activation `kill` dont la cible est `{determiner: self, reference: {role: self}}` — « *sacrifiez-le pour repiocher une carte* » | **3** |
| | `Disarming Rake` (sfd-032-221), `Pickpocket` (sfd-074-221) | `kill` d'`a gear` | **0** — les deux sont au **sideboard** |
| écouteurs | `Scuttle Crab` (unl-053-219) | `triggered` sur `permanent_killed`, `subject.object: self`, `reference.role: self` — un Deathknell qui révèle la main adverse | 3 |
| | `Sprite Fountain` (unl-078-219) | idem, `subject.object: self` — son Deathknell rejoue son propre `card_played` | 3 |

<a id="derivation-contre-guide-ornn-faux"></a>
### Pourquoi ce plan est FAUX — un `kill` dont la cible est `self` n'atteint personne d'autre

**Les deux écouteurs écoutent leur PROPRE mort** (`subject.object: self`, 383.4.a : « quand *je* … »
exige que l'événement survienne sur l'écouteur lui-même). Le seul fournisseur qui ait des
exemplaires au main deck, `Poro Snax`, **se tue lui-même** : son coût `kill` porte
`determiner: "self"` et `reference: {"role": "self"}`, ce qui est écrit dans l'artefact et n'a rien
d'ambigu. Un `Poro Snax` sacrifié ne fera donc **jamais** partir le Deathknell d'un `Scuttle Crab`
ni d'un `Sprite Fountain`.

**Ce qui laisse passer ce couple est nommé et localisé**, sans qu'une ligne de `src/` soit touchée
ici : `ChainLink::confront()` aiguille un sujet `self` vers `onItself()`, qui ne sait démontrer
l'impossibilité que par **deux** lectures du nœud producteur — le **type** de sa cible
(`target.filter.cardTypeIds`) et son **côté** (`target.filter.controller`). Le `kill` de
`Poro Snax` porte un filtre **vide** sur les deux, donc rien n'est réfutable et la réponse est
`practical`. La troisième lecture — le **déterminant** de la cible — est dans l'artefact et n'est
pas consultée : un nœud qui ne tue que lui-même ne peut faire survenir l'événement sur aucune autre
carte, et c'est une démonstration du même ordre que les deux autres.

**Ce que ça coûte est exactement le playbook.** Les deux couples réellement `practical` de cette
chaîne sont `Disarming Rake → Sprite Fountain` et `Pickpocket → Sprite Fountain` (un gear tué, et
`Sprite Fountain` est un gear) ; les deux `nominal` sont les mêmes fournisseurs vers
`Scuttle Crab`, qui est une **unité**. Or les deux fournisseurs légitimes sont au **sideboard**,
donc à **0 exemplaire tirable**. Lu correctement, ce deck rejoindrait les « sans chaîne » — comme
`azir` — au titre d'`out_of_hand`, et non par `practically_inert` : la chaîne existe, aucune main ne
peut l'assembler.

**Le `bottleneckCopies: 3` et le plafond `≤3` du playbook sont donc les 3 `Poro Snax`**, c'est-à-dire
le compte de la carte qui ne déclenche rien. Le nombre est juste comme compte ; il ne répond pas à
la question du plan.

> **Ce n'est pas corrigé ici, et c'est le contrat.** Le geste est une lecture de plus dans
> `ChainLink::onItself()` (`src/Plugin/Riftbound/Ast/Index/ChainLink.php`), donc du code de
> grammaire/index : il se cadre, il se mesure sur les 37 decks, et il déplacera des playbooks
> suivis. L'écrire dans le même geste que l'intégration du 37e deck rendrait le diff de la ligne de
> base illisible — la raison même pour laquelle la task-20 avait laissé ses points 2 et 4 ouverts.

**Ce plan est RETIRÉ depuis la task-110**, par le cinquième motif — `inert_in_hand` : la lecture du
déterminant (task-105) a fait passer les deux couples de `Poro Snax` en `nominal`, et le croisement
qui manquait est écrit depuis — toutes les cartes **comptées** de l'extrémité fournisseur sont
nominales, ses seuls couples vivants étant au sideboard. `session_decisions.decided_by` porte donc
`unplayable_first_turn` sur ce siège, un aveu juste à la place d'un plan faux
([task-110](../../../../../docs/tasks/task-110-un-lien-vivant-que-la-main-ne-tire-pas.md#mesures)).

<a id="derivation-contre-guide-ornn-causes"></a>
### Ce que le guide nomme et que l'inventaire ne voit pas — quatre causes, dont une déjà tarifée

<a id="derivation-contre-guide-ornn-card-played"></a>
#### 1. `event:card_played` n'a AUCUN fournisseur dans ce deck — 8 écouteurs sur 22 cartes

C'est le **point 2 de la confrontation Azir** ([`#derivation-contre-guide-azir-condition`](#derivation-contre-guide-azir))
retrouvé sur un tout autre mécanisme, et cette liste-ci le rend beaucoup plus visible :
`event:card_played` a **57 fournisseurs au corpus** — les cartes qui *font* jouer une carte — et
**aucun n'est dans ce deck**, alors que **huit** de ses cartes l'écoutent :

| Carte | Ce qu'elle écoute | Sujet |
|---|---|---|
| **`Pit Crew`** | qu'un **gear** soit joué | `filtered`, `cardTypeIds: [gear]` — le moteur du guide |
| `Ornn, Blacksmith`, `Aspiring Engineer`, `Lecturing Yordle`, `Poro Snax`, `Scuttle Crab`, `Sprite Fountain` | qu'elles-mêmes soient jouées | `self` |
| `Patched Porobot` | qu'elle-même soit jouée, **si ≥ 3 autres gears amis** | `self` + une condition d'existence |

Les sept `self` sont des auto-appariements, que la dérivation écarte à juste titre (motif
`degenerate`). **`Pit Crew` est le seul vrai écouteur, et il n'a rien en face** : son fournisseur
serait « *n'importe lequel des 19 gears de la liste, en étant joué* », et l'index n'a aucune façon
de dire qu'une carte, **par le seul fait d'être jouable**, fournit `card_played` (420.4.a). Le
moteur central du deck vainqueur de Barcelone est donc structurellement invisible à l'inventaire.

**Et `Patched Porobot` est l'occupant qui rend la seconde moitié mesurable** : sa condition
« *≥ 3 autres gears amis* » est exactement la condition d'existence qui n'entre jamais en
`requires`, et elle porte sur les 19 gears de la même liste. C'est la seule carte du corpus qui soit
`unit` **et** `gear` ([`src/Plugin/Riftbound/.agent/moteur/14-couts-additionnels.md#la-seule-unite-gear`](../../../../../.agent/moteur.md)), ce
que son propre `excludes: {role: self}` prend soin de retirer du compte.

<a id="derivation-contre-guide-ornn-conquered"></a>
#### 2. `event:conquered` a ZÉRO fournisseur au corpus entier — deux battlefields en cul-de-sac

`Seat of Power` et `Veiled Temple` écoutent tous deux `conquered`, et la clef `event:conquered`
figure dans `requires` **sans figurer dans `provides`** : 0 fournisseur sur les 1 180 cartes. Les
deux robinets que le guide nomme (« *piocher une carte pour chaque autre champ de bataille* », « *préparer
un gear* ») sont donc des extrémités seules.

**Ce n'est pas un défaut de lecture mais une frontière de l'index**, et elle est de la même famille
que la précédente : conquérir est un fait de **partie** (471.1) que produisent des unités et un tour,
jamais une carte nommée. Une clef que rien ne peut fournir mériterait d'être **comptée comme telle**
plutôt que de rester une ligne muette de `requires` — c'est le pendant, côté index, de ce que
`UnemittedEvent` fait côté moteur : « personne ne peut produire ce fait » et « personne ne l'écoute »
sont deux réponses opposées.

<a id="derivation-contre-guide-ornn-cost-modifier"></a>
#### 3. Un `cost_modifier` n'a aucun rôle dans l'index — `Ornn's Forge` ne fournit RIEN

`Ornn's Forge` a un artefact **exact** — c'est même le premier occupant réel de
`cost_modifier.appliesToOrdinal` que
[`src/Plugin/Riftbound/.agent/moteur/17-sujet-des-declenchements.md#la-nieme-fois`](../../../../../.agent/moteur.md) annonçait « nommé et non écrit,
faute d'occupant ». Et l'index en tire : `provides` **rien**, `requires` `resource:energy`. La
remise que le guide appelle « *extrêmement fort dans le deck* » — le premier gear non-token de
chaque tour à −1 (356.4, 383.1) — n'a pas de rôle dans les cinq colonnes de §5.2.

**C'est une décision de forme et non un correctif**, et c'est ce qui la range ici plutôt que dans un
chantier : une remise n'*apparie* pas deux cartes, elle **rend une population moins chère**. La
ranger en `cost_enabling` sous une clef `resource:energy` la confondrait avec une source de runes ;
lui donner une clef à elle (`discount:gear`, par exemple) demanderait de décider ce qu'un
*consommateur* de remise est, alors qu'aucune carte n'écoute une remise. Publier la question vaut
mieux que trancher en passant.

<a id="derivation-contre-guide-ornn-userestriction"></a>
#### 4. Une `useRestriction` ne type pas la clef de ressource — la Legend paie une unité qu'elle ne peut pas payer

La Legend fournit `resource:power`, **nu** : ni domaine, ni objet. Or son artefact porte
`useRestriction.purposes: [{action: play, cardTypeIds: [gear]}, {action: activate_ability,
cardTypeIds: [gear]}]` — « *uniquement pour jouer des gears ou utiliser des capacités de gear* »,
mot pour mot ce que dit le guide. La clef ne la porte pas, donc l'appariement `resource:power` de ce
deck met la Legend en face de **sept** consommateurs, dont `Clockwork Keeper` (ogn-044-298) — une
**unité**, dont le Power est un coût additionnel optionnel (805) payé en **la jouant**. La Legend ne
peut pas le payer, et les deux artefacts suffisent à le démontrer.

**Le couple est faux, et il ne se voit pas** : `resource:` n'est pas une clef d'événement, donc
`linkFor()` rend `null` et aucune colonne ne qualifie ce lien. C'est la contrepartie exacte de ce que
l'[étape 14.1](roadmap.md#etape-14-1) a apporté aux clefs `event:` — la qualification s'arrête aux
déclenchements, et un appariement de coût reste un plafond non confronté.

<a id="derivation-contre-guide-ornn-task20"></a>
### Ce que la task-20 a changé, et qui se voit ici : l'Effect Text est LU

**La première cause de la confrontation Azir est FERMÉE, et ce deck le vérifie** : les 19 gears de
la liste sont des Equipment (150.2), et leur Effect Text (136) est dans les artefacts —
`Brutalizer` porte bien son `effectTextAbilities: [{static, condition: is_equipped, +2 might}]`,
`Cloth Armor` son `[Shield 2]`. La cascade que le guide décrit est donc **lisible** là où elle était
perdue il y a trois semaines.

**Et elle ne produit aucun appariement pour autant**, ce qui est le résultat : ces Effect Texts sont
des modificateurs **statiques** sans événement, donc ils n'ont rien à fournir ni à écouter. Réparer
la lecture d'une donnée ne crée pas une chaîne — ça permet seulement de constater qu'il n'y en avait
pas. Une exception à noter, parce qu'elle est visible au rapport : l'Effect Text de
`Guardian Angel` (sfd-051-221) reste **`unresolved`** (« *would … instead* », un Replacement de la
370 que la grammaire n'écrit pas), et c'est une des lignes `section: effect_text` du backlog nommé
de `report-unresolved`.

<a id="derivation-contre-guide-ornn-mesure"></a>
### La moitié mesurable — le critère générique SATURE, et la chaîne se mesure enfin

**C'est la première des trois confrontations où il existe une clef à passer à `--chain1`** — la
confrontation Azir s'en plaignait nommément — donc la première où le plan dérivé puisse être chiffré
à côté du critère générique. `riftbound:mulligan:measure --deck1="Ornn Fire Below The Mountain"
--deck2="Zed Champion Deck" --runs=4000`, siège 0 :

| Critère | Politique | Sur le play (2 runes) | Sur le draw (3 runes) |
|---|---|---|---|
| `at_least_one_playable_card` — forme close, sans mulligan | — | **0,9885** | **0,9996** |
| `at_least_one_playable_card` | `unplayable_first_turn` | 0,9975 (m moyen **0,956**) | 0,9995 (m moyen **0,096**) |
| `chain_distance:event:permanent_killed:d0` | `keep` | **0,1277** | — |
| `chain_distance:event:permanent_killed:d0` | `unplayable_first_turn` | **0,1843** | — |

Trois lectures, et la troisième est la plus utile :

- **le critère générique est saturé**, plus encore que sur `azir` (0,9885 contre 0,9923) : avec 22
  cartes à coût 1 sur 39, une main d'ouverture qui ne peut rien jouer au tour 1 est presque
  introuvable. `riftbound:mulligan:oracle --runs=600 --turns=1,2,3` le confirme par l'autre bout —
  `keep` est **optimal sur 99,66 % des mains** au tour 1 sur le play et sur **100 %** sur le draw,
  pour un coût de ne pas savoir de **+0,0034**. Le guide qui « *keepe instantanément* » a donc
  raison, et c'est mesuré ;
- **la chaîne mesurée retrouve sa forme close** : 0,1277 simulé contre 0,1195 au KPI 6, deux
  questions voisines sur la même population (la main d'ouverture à 4 cartes). Rien n'y déraille ;
- **et `--mulligan1` ne sait pas CHASSER le critère qu'on lui donne à noter.** Les trois quantiles de
  m sont identiques au caractère près entre la ligne 2 et la ligne 4 (30,25 % / 43,87 % / 25,89 %,
  m moyen 0,956) : `unplayable_first_turn` décide sur **sa** définition de jouabilité, et `--chain1`
  ne change que ce qui est **noté**. Les 0,1843 sont donc un **effet de bord** du mulligan
  générique, jamais le plafond d'un mulligan qui chercherait la chaîne.

**C'est exactement le `--criterion` que [`.agent/plan-de-deck.md`](../../../../../.agent/plan-de-deck.md)
nomme comme la moitié manquante du temps 2**, et cette confrontation est la première à pouvoir le
dire par une mesure plutôt que par une absence : la clef existe, le critère existe, la politique qui
le poursuivrait n'existe pas. Ce qui le débloquerait est un `--criterion` sur l'oracle **et** une
politique de mulligan résolue depuis le playbook dans `mulligan:measure` — deux gestes, pas un.

<a id="derivation-contre-guide-ornn-cpu"></a>
### Et le moteur, lui, JOUE la boucle du guide — 30 parties CPU contre CPU

C'est la lecture qui referme la confrontation, et elle sépare deux choses qu'on pourrait
confondre : **ce que l'inventaire ne voit pas, le moteur de partie le fait**.
`riftbound:game:measure --deck1="Ornn Fire Below The Mountain" --deck2="Zed Champion Deck"
--runs=30` (graines 1..30, base jetable, `APP_DEBUG=0`) rend **22-8**, **30/30 terminées**,
**0 sans gagnant** — aucun gel — pour 15 116 pas et 591 cartes jouées. Les effets résolus disent
lesquelles des pièces du guide tournent réellement :

| Effet résolu | Fois | Ce que c'est, chez ce deck |
|---|---|---|
| `attach` | **352** | la cascade d'équipements du guide, 435 — l'effet le plus résolu des deux sièges |
| `ready` | **128** | `Pit Crew` (416) et le Ready de `Veiled Temple` |
| `draw` | 137 | les « petites unités qui piochent » |
| `reveal` / `recycle` / `choose` | 71 / 71 / 109 | le « *look at the top 4, reveal a gear, draw it, recycle the rest* » d'`Ornn, Blacksmith` (425.4.a), écrit par la task-99 |
| `conditional:count:at_least:3` | **39** | la condition « *≥ 3 autres gears amis* » de `Patched Porobot`, la seule carte `unit` **et** `gear` du corpus |

**Le moteur exécute donc la moitié du plan que l'index ne voit pas** — 352 attaches et 128 readies
là où l'inventaire d'appariements ne compte qu'une chaîne, fausse. Les deux couches ne mesurent pas
la même chose, et l'écart entre elles est le résultat.

**Ce que la couverture refuse dans cette liste** reste nommé carte par carte, et rien n'y a bougé
(`riftbound:effects:coverage` : corpus 1 180, jouables 76, sans effet 412, refusées 692, inertes 4 —
identique avant et après, aucun `src/` n'ayant été touché) :

| Carte | Motif |
|---|---|
| `Ornn's Forge`, la Legend, `Clockwork Keeper`, `Helm of Suppression` | `unsupported_ability` |
| `Seat of Power`, `Veiled Temple`, `Scuttle Crab`, `Sprite Fountain` | `unsupported_node` |
| `Aspiring Engineer` | `unsupported_effect` |
| `Mask of Foresight` | `unsupported_trigger_restriction` |
| `Defy` | `targeting_effect` |
| `Charm` | — jouable |

`Ornn's Forge` est le cas à retenir : c'est le **premier occupant réel** de
`cost_modifier.appliesToOrdinal`, et il est refusé en `unsupported_ability` — la remise que le guide
appelle « extrêmement forte » n'est ni dans l'index ni dans le moteur.

<a id="derivation-contre-guide-ornn-ne-dit-pas"></a>
### Ce que cette confrontation ne dit pas

- **elle ne dit pas que le deck est mauvais.** Il a gagné Barcelone. Elle dit que l'inventaire
  d'appariements ne voit pas ce qui le fait gagner, ce qui est une propriété de l'inventaire ;
- **elle ne dit pas que la chaîne `event:permanent_killed` n'existe pas.** Elle existe : deux couples
  y sont réellement `practical`. Elle dit que ses fournisseurs sont au **sideboard**, et qu'aucune
  main d'ouverture ne peut donc l'assembler — le motif `out_of_hand` appliqué à l'autre extrémité que
  celle pour laquelle il a été écrit ;
- **elle ne dit pas que la lecture manquante de `onItself()` est la seule.** Elle dit que c'est celle
  dont on peut **mesurer** le prix aujourd'hui : un playbook suivi, sur 27 ;
- **et aucun écart n'a été écrasé.** `riftbound:deck-analyse:remeasure --fail-on-drift` rend 429
  valeurs et 0 écart, aucun dictionnaire n'a été complété, aucun playbook n'a été écrit à la main,
  `ChainLink` n'a pas bougé d'une ligne. Quatre causes plus une lecture manquante sont nommées et
  tarifées ; c'est ce qui les rend reprenables.

<a id="derivation-contre-guide-ziggs"></a>
## La dérivation confrontée au guide d'un deck, quatrième fois — `ziggs_full_control` (2026-10-15)

Le même contrat que [les trois précédentes](#derivation-contre-guide-ornn) — « *si la dérivation ne retrouve pas le
plan que le guide décrit, c'est un écart à instruire, pas à écraser* » —, exercé sur le 38e deck (guide de Léo et
Bryan, 710 lignes, `.local/DeckGuide/ziggs_full_controll.txt`, non suivi ; ce qui engage est recopié ici). Avant la
task-233 l'issue était un **silence** : aucune chaîne dérivée, alors que le plan est écrit en toutes lettres. Le lien
de ce plan passe par un **geste** — rejouer une carte — qu'aucune clef ne représentait ; c'est le
[rejeu](../../Ast/Index/ReplayRoute.php) (ADR 0156) qui le rend visible.

<a id="derivation-contre-guide-ziggs-plan"></a>
### Le plan que le guide décrit

| Pièce | Ce que le guide dit | Ce que la dérivation en voit |
|---|---|---|
| **Pack of Wonders** — « *la carte principale de cette decklist* » | « *on va pouvoir retourner dans nos mains pour pouvoir ensuite les rejouer et refaire leur effet d'arrivée* » ; Bewitching Spirit : « *avec le pack, on va pouvoir le rejouer en boucle* » | `replay:hand:self` — **le plan retenu** : Pack of Wonders et Star-Crossed fournissent (4 exemplaires), 17 écouteurs de leur propre entrée, plafond ≤ 2, lien `practical` 17/20, assemblage T0 0,3634 |
| **Runeblade Anvil** + Pack | « *vous voyez la top carte, vous le remontez avec le pack, il quitte le plateau de jeu, donc vous* [rebannissez] » | `event:left_board` (T1, 383.2.c.3) **et** `replay:hand:self` (Anvil écoute sa propre entrée) — la première est écartée `degenerate` : Anvil et Treasure Trove se tuent eux-mêmes, donc FOURNISSENT aussi la clef, et le KPI 6 vide le groupe consommateur. **Écart nommé**, hors du ⚖️ n°5 |
| **Fizz** → un sort | « *quand vous le jouez, vous pouvez rejouer un sort depuis votre défausse qui coûte trois ou moins … comme Star-Crossed* » | `replay:trash:spell` — 14 sorts / Fizz ×2, plafond ≤ 1, `practical` 9/10 (un sort au-delà de 3 Energy est `nominal`) ; le rendement est l'effet des sorts, Fizz remettant l'Energy (Power seul repayé) |
| **Pack → Fizz → un autre sort** | « *on peut remonter son Fiz pour pouvoir le rejouer et rejouer un autre sort. Par exemple, ride the wind* » | deux chaînes publiées, **jamais fusionnées** : Fizz est écouteur de `replay:hand:self` ET demandeur de `replay:trash:spell` — la composition se lit dans le tiroir, un score de synergie est interdit |
| **Veiled Temple** | « *repréparer le pack pour pouvoir reprendre une unité … la rejouer qui refait un effet* » | non vu : un `ready` d'un gear ne rembourse pas le plafond d'un `return` (`ChainCeiling` ne rembourse que `move_completed`) — écart nommé |
| **Les bombes** (Ziggs, Acceptable Losses, Hexplosive Minefield) | le plan de victoire : « *on va mettre donc beaucoup de bombes sur les champs de bataille* » | non vu comme chaîne : des tokens créés et tués, une mécanique de plateau que la couche statique ne lit pas |

<a id="derivation-contre-guide-ziggs-issue"></a>
### L'issue — un ACCORD sur la pièce centrale

La quatrième issue du contrat, après l'accord de `kennen_miracle_yt`, le refus d'`azir` et le plan faux d'`ornn` : la
dérivation retient **la carte que le guide appelle « principale »** et le geste qu'il décrit, sans qu'on le lui
souffle. Ce qu'elle ne retient pas — les bombes, le Ready du Temple, la boucle d'Anvil — est nommé ci-dessus, cause par
cause. Le plan dérivé est `chain_distance:replay:hand:self:d0` : tenir en main un déplaceur (Pack ou Star-Crossed) ET
une carte d'entrée.

<a id="derivation-contre-guide-ziggs-cpu"></a>
### Et le moteur — 30 parties CPU contre CPU, le plan suivi, l'issue inchangée

`riftbound:game:measure --deck1="Ziggs Full Control" --deck2="Zed Champion Deck"`, graines 1..30 une par une (base
jetable, `APP_DEBUG=0`, `php -d memory_limit=4G`), avant (main `47340691`) et après la task-233 :

| | Avant | Après |
|---|---|---|
| `decided_by` du mulligan, siège Ziggs | `unplayable_first_turn` ×30 (aucun playbook) | `keeps_for:chain_distance:replay:hand:self:d0` ×30 |
| Issue | **0-30**, 0 sans gagnant | **0-30**, 0 sans gagnant |
| Pas / cartes jouées | 22 886 / 1 286 | 23 081 / 1 286 |
| `return` résolus / `play` (depuis un effet) | 239 / 18 | 274 / 28 |

Le plan dérivé est SUIVI — le mulligan garde des mains qui tiennent un déplaceur et une carte d'entrée, et les `return`
et rejeux montent (+35, +10) — et **l'issue ne bouge pas** : le moteur ne JOUE pas la boucle du guide comme le guide la
joue (Pack of Wonders épuisé pour rendre une carte d'entrée, puis la rejouer). C'est un écart de **politique**
(`Game/Decision/`, ADR 0065), consigné ici et hors du périmètre de la task-233 — une task à part.

<a id="derivation-contre-guide-lux-combo"></a>
## La dérivation confrontée au guide d'un deck, cinquième fois — `lux_infinite_combo` (2026-10-15)

La boucle de [`#boucles-de-ressources`](#boucles-de-ressources) (transcription du pilote, `.local/transcript_youtube.txt`,
non suivie : « *you are going to kill Ekko, which says that on the deathknell you can recycle this unit to ready all of
your runes* » ; « *Forge of the Future to recycle the cards that you need to basically stack your deck for the last
three or four cards* ») contre ce que la dérivation en voit :

| Pièce de la boucle | La dérivation |
|---|---|
| Sacrifice / Cull the Weak tuent Ekko, ses Deathknells répondent | `event:permanent_killed` — **le plan retenu, inchangé** (≤ 4, `practical` 9/12, T0 0,3373) |
| Ekko se recycle (« *Recycle me* ») | **un rejeu de soi** (`selfReplays` : `deck`, `recycle`, en coût) — un fait de la carte, publié par `riftbound:deck:interactions` (colonne `soi`), jamais une chaîne (⚖️ n°5 C) |
| Forge of the Future empile le fond du deck | `replay:deck` — Forge → 36 cartes dont Ekko, plafond ≤ 4 (« *up to 4* »), **`plafond sans assemblage`** (⚖️ n°4 A, 417.5) |
| on repioche, on rejoue Ekko | `zone:self:main_deck` 7/22 (`cost_enabling`), inchangé — la pioche reste une clef de coût |
| Retreat rend une unité | `replay:hand:self` (Retreat → Lecturing Yordle, Ashe ; ≤ 1) — éligible, battu au plafond par `permanent_killed` |

**L'issue : la boucle est vue ENTIÈRE, et le plan ne change pas.** La mort (la chaîne retenue) et le retour par le deck
(le fait d'Ekko, la route deck de Forge) sont publiés ensemble ; aucun n'est fusionné en un score, et la route deck ne
fonde pas de plan. Ce que la confrontation décide pour `#boucles-de-ressources` : la boucle rend bien une carte
exécutable plus souvent — Ekko — par la route deck, et c'est un fait de la carte.

**Le moteur, Lux Infinite Combo / Garen Proving Grounds, 30 parties** : **identique graine par graine** avant et après —
0-30, 22 976 pas, 1 671 cartes jouées, `decided_by` `keeps_for:chain_distance:event:permanent_killed:d0` ×30 (le plan n'a
changé que de `contestedBy`, donc de version). La référence de la task-171 (22 127 pas) n'est plus celle de main : entre
elle et `47340691`, d'autres tasks ont déplacé le compte de pas — l'écart est antérieur à la 233, nommé, non instruit ici.
