# Ce que le deck se fournit à lui-même — `RiftboundSupplyKpi`

> Famille de KPI de l'analyse de deck Riftbound. Voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Les deux KPI qui mesurent ce que le deck **s'apporte lui-même**, lu dans l'AST au lieu d'être
supposé : les cartes qu'il pioche sur ses propres cartes, et les ressources qu'il ajoute à son
propre Rune Pool.

Ce sont des jumeaux, et c'est toute la frontière de cette famille. Tous les KPI par tour
tournent sur `cardsSeen()` et `runesChannelled()`, et ces deux-là reposent sur une **hypothèse
d'appelant** — `extraDrawsByTurn` et `extraRunesByTurn`. Ces deux KPI mesurent la part de ces
hypothèses qui n'en est pas une : une carte porte un effet de pioche ou non, et l'AST le dit.

| # | Méthode | Ce qu'elle répond |
|---|---|---|
| 13 | `drawPotential` | **Combien le deck peut piocher tout seul**, et à partir de quel tour |
| 27 | `runePotential` | **Combien de ressources il ajoute à son Rune Pool**, et de quelle couleur |

**Aucun des deux n'alimente son paramètre automatiquement**, pour la même raison : étaler un
potentiel sur les tours suppose que la carte est jouée dès qu'elle est payable, ce qui est une
décision de jeu — exactement l'heuristique inventée qu'interdit `PROJECT_GUIDELINES.md`. Ils
disent ce que le deck *peut* fournir ; le calendrier reste à énoncer par l'appelant.

**Pourquoi ils ont quitté `RiftboundResourceKpi`.** Cette classe était à 9 méthodes publiques,
le plafond de `.agent/conventions.md`, et [`limits.md`](limits.md#decisions) avait déjà écrit ce
que le prochain KPI de ressources devrait faire : scinder la classe plutôt que lui ajouter une
méthode. Le KPI 27 est ce prochain-là, et emmener le KPI 13 avec lui est ce qui donne un sens à
la coupure — les deux répondent à la même question sur deux monnaies.

<a id="kpi-13"></a>
## KPI 13 — le potentiel de pioche, dérivé

Tous les KPI par tour reposent sur `cardsSeen`, donc sur `extraDrawsByTurn` — **une hypothèse
d'appelant**. Ce KPI mesure la part qui n'en est pas une.

Le discriminant est le **type de capacité**, pas l'effet : un `spell_effect` sans `condition`
résout sa pioche dès que la carte est jouée, donc le « Draw 4 » de `Progress Day` est un fait
sur le deck. Derrière un déclencheur (« when I win a combat, draw 1 ») ou un coût d'activation
(« spend 3 XP, exhaust: draw 1 »), non : combien s'en résolvent au tour 3 est une hypothèse
stratégique, et en inventer une est précisément ce que `PROJECT_GUIDELINES.md` interdit.

Mesuré sur le corpus : **42 des 157 nœuds `draw` sont inconditionnels** en ce sens. Les 112
autres sont comptés dans `conditionalCards` — le refus est **visible dans la charge utile**,
pas silencieux.

### La taille d'une pioche peut être un état de plateau, et ça ne se compte pas non plus

Trois nœuds restants sont inconditionnels **et** incomptables : « draw 1 **for each battlefield
you or allies control** » (`Right of Conquest`), « draw 1 **for each of your Mighty units** »
(`Show of Strength`), « draw **any you did not play this way** » (`Void Rush`). Le plancher d'un
tel montant, en Duel, est **zéro**. Ils sont comptés dans `scaledCards`, jamais dans le plafond.

**Ce cas était traité par accident jusqu'au 2026-08-03.** La grammaire abandonnait la clause
qualifiante dans `_unparsedContext`, et le profileur écartait tout nœud à moitié parsé — la
bonne réponse pour une mauvaise raison. Le jour où le corpus est passé à **zéro contexte non
parsé** ([`docs/CARDAST.md`](../../../../../docs/CARDAST.md)), ce garde-fou est devenu inerte :
les clauses sont revenues, aucune règle de comptage n'existait pour elles, et une pioche mise à
l'échelle a été comptée pour **1** — `Right of Conquest` a doublé son potentiel annoncé (2 → 4)
sans qu'aucun test ne bouge. C'est la seule valeur du corpus que l'enrichissement de l'AST a
déplacée, et elle l'a été dans la seule direction que ce KPI ne s'autorise pas : vers le haut.

### C'est un plafond, pas un calendrier

`drawPotential` **n'alimente pas** `extraDrawsByTurn`, et c'est délibéré. Le répartir sur les
tours supposerait qu'on joue chaque sort de pioche dès qu'il est payable — une décision de
jeu. `affordableFromTurn` donne le tour où chaque sort *pourrait* être payé (déterministe :
les runes channelées par tour sont fixées par la 315.3.b) ; ce qu'on en fait reste
l'hypothèse de l'appelant, à énoncer.

La couleur n'est pas reprise ici : savoir si les domaines suivent est la réponse du
[KPI 10](kpi-resources.md#kpi-10) pour cette même carte, et la dupliquer laisserait les deux diverger.

### Ce que ça donne sur le corpus

<!-- remeasure: drawPotential | deck=0 | ceiling=1 -->
| Deck | Plafond | Cartes | % du deck |
|---|---|---|---|
| Lux Infinite 1 | **+30** | 5 | 77 % |
| Lux Infinite Combo | **+28** | 5 | 72 % |
| Yi Proving Grounds | +14 | 3 | 36 % |
| Rumble Champion Deck | +12 | 4 | 31 % |
| Jayce Aurora Blue 1 | +11 | 4 | 28 % |
| *médiane du corpus* | **+3** | 1 | 8 % |
| Zed Champion Deck | **+0** | 0 | — |

**Le KPI discrimine par un facteur 10.** Il confirme quantitativement ce que
[les boucles de ressources](limits.md#boucles-de-ressources) affirmait sans pouvoir le
prouver : sur les decks Lux, `extraDrawsByTurn` cesse d'être une hypothèse pour devenir une
propriété du deck. Contrôle de vraisemblance : l'estimation faite **à la main** pour le Lux
donnait +27, la dérivation dit **+28** — et corrige le comptage manuel.

Détail du Lux Infinite Combo, où l'on voit pourquoi le plafond n'est pas un calendrier :

| Carte | | Payable dès |
|---|---|---|
| `Stupefy` | 3 × Draw 1 = 3 | T1 |
| `Shadow's Call` | 3 × Draw 2 = 6 | T1 |
| `Sacrifice` | 3 × Draw 2 = 6 | T1 |
| `Rally the Troops` | 1 × Draw 1 = 1 | T1 |
| **`Progress Day`** | **3 × Draw 4 = 12** | **T4** |

Près de la moitié du plafond est derrière `Progress Day`, payable seulement au T4 — d'où
l'écart entre « ce deck peut piocher 28 cartes » et « ce deck a pioché 28 cartes au T3 ».

<a id="kpi-27"></a>
## KPI 27 — les ressources que le deck s'ajoute

Le miroir du KPI 13, sur la monnaie que rien ne mesurait. `runesChannelled()` vaut 2 par tour
(315.3.b) plafonné par le rune deck, et **49 cartes du corpus ajoutent des ressources
par-dessus** (42 avant l'entrée de Radiance, task-188 ; 49 depuis la galerie complète du 2026-10-14) (166.1, 168) : `Seal of Focus` s'épuise pour une rune Calm, `Honeyfruit` pour
n'importe quelle couleur, le Legend d'Ornn pour une fléchée sur le gear.

Un deck qui en tient neuf se lisait **exactement comme un deck qui n'en tient aucune**, et tout
ce que l'analyse dit de payable le sous-estimait : `playability` (10), `runeEconomy` (16),
`screwRisk` (8), et chaque `payable` des KPI 20, 23 et 26.

### Un taux et un total ne s'additionnent pas

Une ability activée qui paie par un `exhaust` se réveille à chaque Awaken Phase : elle ajoute sa
ressource **chaque tour** où le permanent tient. Un sort ajoute **une fois**. `perTurnCeiling`
et `oneShotTotal` sont donc deux nombres et jamais un seul — les sommer nommerait une quantité
que le jeu n'a pas, la même faute que le [KPI 21](kpi-board.md#kpi-21) évite autour de Tank.

C'est aussi ce que dit la règle : le Rune Pool **se vide** au début de chaque Main Phase et à la
fin du tour (167), et l'inutilisé est perdu (167.1).

### Trois séparations, chacune mesurée

| Champ | Ce qu'il isole | Pourquoi |
|---|---|---|
| `guaranteedPerTurn` | la part venue du Legend ou du Chosen Champion | jamais piochée (174.2, 103.3.a.1) — une propriété du deck, pas d'un tirage |
| `restrictedPerTurn` | la ressource **fléchée** | la rune d'Ornn ne paie que du gear ; la compter libre surestimerait toutes les courbes |
| `conditionalCards` | derrière un déclencheur | « quand je tiens, ajoute une rune » demande d'abord au plateau de coopérer |

`byDomain` détaille le **taux seul** : une rune Calm n'est pas une rune Mind, les KPI 4 et 10
raisonnent sur les couleurs, et y mêler les coups uniques reconstruirait la somme que les deux
champs existent pour éviter. Une source arc-en-ciel est clefée `any`, jamais éclatée en six.

### La même phrase, deux formes d'AST — et 6 cartes lues à l'envers

`Lux, Crownguard` dit « Use only to play spells » sur une impression et « **Spend this Energy
only** to play spells » sur une autre. La grammaire produit une `useRestriction` sur l'ability
dans le premier cas, un modificateur `restrict_permission` posé **à côté** de l'effet dans le
second. Même carte, même phrase, deux formes : 7 cartes du corpus écrivent la première, 5 la
seconde, et ne lire que l'une créditait trois decks Lux d'Energy libre qui ne paie que des
sorts.

La restriction se lit **par capacité**, pas par carte : `Platewyrm Egg` porte aussi une
`useRestriction`, mais sur son ability Empower (« use only if not Empowered »), pas sur celle
qui ajoute la rune. Une lecture par carte l'aurait déclarée fléchée sans que rien ne la flèche.

### Ce que ça donne sur le corpus

<!-- remeasure: runePotential | deck=0 | perTurnCeiling=1 | restrictedPerTurn=2 -->
| Deck | Taux/tour | Fléchées | Couleurs |
|---|---|---|---|
| **Orn Power Nexus 9 Seals** | **11** | 1 (Ornn, gear) | `any` 5, `calm` 3, `mind` 3 |
| Lux Infinite 1 | 3 | 2 (sorts) | `mind` 3 |
| Endless Jinx | 2 | 0 | `chaos` 2 |
| Lux Infinite Combo | 0 | 2 (sorts) | — |
| Lux Proving Grounds | 0 | 4 (sorts) | — |

Onze ressources par tour contre deux runes channelées : le deck Orn peut **plus que doubler**
ses ressources, et jusqu'à ce KPI l'analyse lui répondait 6 au tour 3 comme à tout le monde.

Les decks Lux sont l'autre enseignement : leur moteur est entièrement **fléché sur les sorts**,
ce qui est cohérent avec les boucles décrites dans [`limits.md`](limits.md#boucles-de-ressources)
— et ce qu'une lecture naïve aurait pris pour de la rampe générale.

### Ce que le KPI ne dit pas

Il compte ce que le deck *pourrait* ajouter si chaque source était en jeu et payée — pas un
calendrier. Savoir si un Seal est posé au tour 3 est une décision, et ce KPI n'alimente
délibérément pas `extraRunesByTurn`.

`channel` en est **volontairement absent** : `Mobilize` et `Catalyst of Aeons` prennent une rune
**dans le Rune Deck** (315.3.b, 431), donc ils avancent la même pile de 12 que l'analyse modélise
déjà, là où `add_resource` crée une ressource par-dessus. Les compter ensemble reviendrait à
compter deux fois un channel qui arrive seulement plus tôt — un effet de tempo que cette couche
statique ne lit pas.
