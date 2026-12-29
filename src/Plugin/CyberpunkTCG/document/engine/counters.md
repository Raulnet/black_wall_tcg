# Les counters d'une campagne — le contrat

<a id="counters"></a>

**Un counter est ce qu'une carte du siège prend ou interdit à l'adversaire** : une Unit vaincue, un Gig qu'il n'a pas pu voler, une attaque qu'il n'a pas pu faire. Une [chaîne](combos.md#chaine) monte la value du siège ; un counter stoppe ou réduit un KPI
de l'adversaire ([ADR 0941](../../../../../docs/adr/0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md), [0945](../../../../../docs/adr/0945-un-counter-stoppe-ou-reduit-un-kpi-de-l-adversaire-il-defend-attaque-ou-controle-et-un-play-relatif-reste-hors-du-livre.md)). Un play peut être les deux.

**Une campagne les compte quand sa configuration demande `counters`**, avec `combos` ([comment](#demander)), depuis [E17/2.9](../../../../../docs/tasks/cyberpunk/E17-playbook/2.9-le-releve-des-counters.md#livree). Raulnet a validé [ses seize lectures](../../../../../docs/tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md#lectures) le 2026-12-29 ([ADR 0946](../../../../../docs/adr/0946-les-seize-lectures-du-contrat-d-un-counter-sont-validees.md)).

- **Le schéma** : [`CampaignSynthesis.schema.json`](../../Resources/Schema/CampaignSynthesis.schema.json) au format `3.2`, définitions `SeatCounters`, `CounterLine` et `CounterMark`.
- **Le relevé** : `count/counters.rs`, chaque acte au pas où il a lieu ; **le compte** : `campaign/combos/counters.rs` ; **la garde** : [`Simulation/SynthesisCounters`](../../Simulation/SynthesisCounters.php).
- **L'exemple** : [`counters-example.json`](counters-example.json), [les actes de trois vraies parties](#exemple) et, inventés, [les trois exemples de Raulnet](#raulnet).

<a id="mots"></a>
**Un mot par chose** :

| Mot | Ce qu'il dit |
|---|---|
| **counter** | ce qu'une carte du siège prend ou interdit à l'adversaire |
| **acte** | le fait de la partie qui le fonde ; un counter en a un ou plusieurs |
| **cible** | [ce qui est réduit](#cibles) : chaîne, Power, Gigs, €$, cartes, tempo |
| **forme** | [comment](#formes) : défendre, attaquer, contrôler |
| **tempo** | [ce que l'adversaire aurait pu faire ce tour-là et n'a pas pu](#tempo) ; ici, la Power empêchée d'attaquer |
| **pris** | [ce que les actes ont réduit](#pris), en points : `taken` |
| **play relatif** | [un bon geste du moment](#relatif), hors du livre |
| **contre** | [toutes les cartes que l'adversaire a jouées](combos.md#contre) après un début, counter ou non |

**« Counter » et « contre » restent deux mots** : le contre liste ce que l'adversaire a joué, sans dire si cela a agi ; un counter a agi. Parmi les cartes d'un contre, celles qui ont fait un counter [sont marquées](combos.md#contre-marque) ([E17/2.2](../../../../../docs/tasks/cyberpunk/E17-playbook/2.2-le-releve-du-contre.md#livree)).

<a id="acte"></a>
## L'acte

**Un acte est un fait de la partie, à un pas de sa trace, où une carte d'un siège réduit d'au moins 1 quelque chose de l'autre.** Pas une intention, ni une déduction.

- **Il est à une carte du siège** : la source de l'effet, l'Unit qui bloque, ou le Gear qui lui donne {Blocker} quand elle ne l'imprime pas.
- **Ce que l'adversaire se fait à lui-même n'en est pas un**, sauf si une carte du siège l'y oblige : *Live with the Aftermath* lui fait vaincre une de ses Units.
- **La carte adverse touchée n'est pas nommée**, comme l'ADR 0945 le propose : elle change à chaque partie. On y perd « bon contre telle carte ». La partie la montre, rejouée par son rang.
- **Ce qui expire avant le tour adverse n'a rien pris**. « −4 Power this turn » donné pendant son propre tour ne coûte rien à l'attaque adverse. Une Unit inclinée pendant ce même tour se redresse au début du sien (8.6.3) ; inclinée pendant le tour adverse, par *Padre* appelé en réaction, elle ne peut plus attaquer, et c'est du [tempo](#tempo).
- **Un effet qui vainc une Unit de Power 0 ne prend rien**, sauf s'il casse [une chaîne](#chaine).

<a id="cibles"></a>
## Ce qu'un counter réduit

| Cible | `target` | Le montant | Une carte | Ce que le moteur en voit |
|---|---|---|---|---|
| **la Power** | `power` | la Power imprimée de l'Unit partie du field, et celle de ses Gears ; ou la Power retirée pendant le tour adverse | *Royce* vainc une Unit | `Defeated`, `Moved`, `Fight` et `Given` dans `referee/step_taken.rs`, l'Unit lue dans l'état d'avant |
| **les Gigs** | `gigs` | les Gigs non volés, ou volés par un effet | *Secondhand Bombus* bloque ; *Take Control* ; *Gorilla Arms* | l'action `block`, l'attaque en cours et ce qu'elle volerait, relue après chaque pas ; `Steal.prevented` et `Gigs`, `referee/step_taken.rs` ; « steals 1 fewer », `effect/persistent/steals.rs` |
| **les €$** | `eddies` | les €$ payés en plus | *Riot Shield* : 2 de plus pour {Go Solo} | les coûts en plus que l'effet déclare, au {Go Solo} payé |
| **les cartes** | `cards` | les cartes défaussées de sa main | *Augmented Negotiators*, quand elle bloque | `Moved`, de la main au trash |
| **le tempo** | `tempo` | [la Power empêchée d'attaquer](#tempo) | *MaxTac Suppression Team* | `turn/attack_rules.rs`, à la demande de la Main Phase adverse, et `Kept` |
| **la chaîne** | `chain` | [1 par carte qui en a cassé une](#chaine) | toute carte qui retire un maillon | `count/links.rs` et `campaign/combos/issues.rs`, à la fin de la partie |

Les chemins sont ceux de `native/cyberpunk/src/`. `count/links.rs` écarte les cartes adverses touchées, un lien étant entre cartes d'un même siège ; il dit au relevé quel play a fait quoi.

- **Aucune carte du corpus ne prend un €$ à l'adversaire** : *Riot Shield* est la seule à lui en faire payer un de plus. Les cinq autres cibles en ont plusieurs.
- **Un Gig bloqué est un compte de la règle, pas un Gig vu** : ce que l'attaque prenait avec sa Power au moment du blocage, 1 plus 1 par tranche de 10 (9.20.1.2), sans dépasser ce que la Gig area contenait. Une attaque arrêtée avant le Steal Step (9.6) compte de même.
- **Bloquer une attaque dirigée contre une Unit ne prend pas de Gig** : seul le combat qui suit peut retirer de la Power.
- **Laissé dehors** : échanger ou modifier un Gig (*Hanako*, *Padre*), qui change le Street Cred et pas le nombre de Gigs ; obliger à attaquer (*Mox Inciters*, *Evelyn Parker*) ; ce que l'adversaire garde en main par crainte.

<a id="tempo"></a>
### Le tempo

**Le tempo relevé est la Power que l'adversaire avait prête et qu'une interdiction a empêchée d'attaquer**, tour par tour. Une Unit compte quand l'interdiction est **la seule** chose qui la retient : prête, sans Lag ou avec {Adrenaline} ou {Go Solo}. C'est la question que
[`attackPower`](synthesis.md#values) pose déjà à chaque tour ; une Unit restée inclinée par « can't ready » se lit au Ready Step (8.6.3), dont le pas nomme les cartes gardées.

**La value le voit donc en partie**, contrairement à ce que dit l'ADR 0945 : une Unit interdite sort de la Power d'attaque de l'adversaire. Au rang 0, *Chrome Reverie* interdit *6th Street Recruits* ; la Power de *yyr_river* au tour 3 est 0 et non 6, et 6 est le tempo pris. **La value de la fenêtre, elle, ne le voit plus toujours** : elle relève l'adversaire [un tour plus loin](#fenetre), au tour 4, où l'Unit peut de nouveau attaquer. Il y reste si l'interdiction tient encore, ou si la partie s'arrête là.

**Ce que le moteur ne voit pas sans rejouer la partie**, et que rien n'approche ici :

- l'Unit que l'adversaire **n'a pas jouée** parce que l'interdiction était là, le {Go Solo} qu'il n'a pas payé ;
- si l'Unit retenue **aurait vraiment attaqué**, et pris quoi ;
- l'attaque qu'il n'a **pas tentée** devant un blocker prêt.

<a id="chaine"></a>
### La chaîne adverse

**Une chaîne est cassée quand un acte fait quitter le jeu à un de ses maillons et que plus rien ne la prolonge** :

1. la carte touchée quitte le field ou le Legends area ;
2. elle est un maillon d'une chaîne de deux ou trois cartes déjà liées, dont [la fenêtre](combos.md#fermeture) est ouverte. Une carte seule n'en est pas une, et une de quatre est finie ;
3. aucune carte liée ne vient ensuite : son [issue](combos.md#issues) est *interrompu*. Finie avec la partie, on ne sait pas, donc on ne compte pas.

C'est un constat, pas une cause : la suite n'aurait peut-être jamais été jouée. Le montant est 1, quel que soit le nombre de branches coupées. Il ne vaut aucun point : ce que la chaîne aurait rapporté n'est pas connu.

<a id="attaque"></a>
### L'attaque ordinaire

**Une attaque ordinaire n'est un counter que si elle casse une chaîne**. Le combat qu'elle gagne et les Gigs qu'elle vole sont ce que fait toute Unit. C'est la première réponse de Raulnet, mot pour mot, et sa seconde reste vraie : « j'attaque avec **une carte** pour réduire ta capacité d'attaque » est un effet, comme *Overwatch*.

Fable propose autre chose dans l'ADR 0945 : tout relever, et laisser la coupe choisir. **Sur les trois parties de l'exemple** :

| | Ne compte que si elle casse une chaîne | Compte toujours |
|---|---:|---:|
| attaques qui volent un Gig, 27 pour 28 Gigs | 0 | 27 |
| attaques qui vainquent une Unit | 0 : aucune n'a eu lieu | 0 |
| effets | 11 | 11 |
| **counters relevés** | **11** | **38** |
| lignes écrites, sur les deux parties comptées | 5 | 11 |

**La coupe n'y changerait rien.** Les dix listes suivies ont de 18 à 31 noms : cent places ne coupent presque jamais une liste de cartes seules. Chaque Unit qui attaque y serait. En contrepartie, on perd ce qu'un Program ajoute à une attaque : *Cyberpsychosis*, au rang 3, fait voler deux Gigs à *Meredith* au lieu d'un.

<a id="formes"></a>
## Sa forme

Chaque acte en a une seule, la première qui convient :

| Forme | `form` | Quand | Un cas du corpus |
|---|---|---|---|
| **défendre** | `defend` | pendant une attaque adverse (9.7), en réponse à elle | {Blocker} : *Secondhand Bombus* s'incline et l'attaque sur les Gigs le vise à leur place (9.9.1) |
| **contrôler** | `control` | une interdiction a retenu l'adversaire | *MaxTac Suppression Team*, « Rival Units can't attack the turn they're played » |
| **attaquer** | `attack` | tout le reste | *Overwatch* vainc une Unit inclinée |

- **La même carte peut changer de forme** : *Overwatch*, {Quick}, attaque pendant son propre tour et défend pendant une attaque adverse.
- **Le combat qui suit un blocage est du blocage** : un blocker qui bat l'attaquant défend, et réduit ses Gigs et sa Power.
- **La famille du contrôle** : « can't attack » (*MaxTac Suppression Team*, *Chrome Reverie*, *Nocturne Op55 N1*), « can't ready » (*Memory Relapse*, *Pacifica Netrunner*), « can't steal » (*Chrome Fang*, *Westbrook Netrunner*), dont la cible est les Gigs, et le surcoût de *Riot Shield*.

<a id="controle"></a>
### Un contrôle compte quand il retient

**À chaque tour adverse où il retient au moins une Unit, ni avant ni autrement**. Une interdiction en place que rien ne rencontre n'est pas un counter. *MaxTac Suppression Team* ne se lira donc que face à une Unit jouée avec {Adrenaline} (11.27.2) ou {Go Solo} (11.29.1) : les autres ont Lag et n'attaquaient pas (11.3.1.1).

On y perd son effet le plus fort, faire renoncer. Compter chaque tour en place dirait surtout combien de temps la carte est restée ; compter la carte jouée, qu'on l'a jouée.

<a id="blocker"></a>
### Un blocker compte quand il bloque

**Posé et jamais incliné, il n'est pas un counter** : rien ne distingue l'attaque qu'il a découragée de celle que l'adversaire n'aurait pas faite. Ce que valent les blockers qui font peur se lira autrement, en croyance, à [E19](../../../../../docs/tasks/cyberpunk/ROADMAP.md#e19).

<a id="identite"></a>
## Son identité

**Un counter est nommé par la carte du siège, sa forme et ses cibles.** Plusieurs cibles font une seule ligne : vaincre une Unit de Power 6 qui portait une chaîne s'écrit `power` 6 et `chain` 1. La même carte qui, dans une autre partie, ne prend que de la Power y a une autre ligne ; elles ne s'additionnent pas.

<a id="deux-categories"></a>
### Une chaîne qui est aussi un counter

**La chaîne garde sa ligne et son identité, et reçoit `counters`** : ce que ses cartes ont fait à l'adversaire entre son premier tour et son dernier. Un acte du tour adverse qui suit ce dernier tour est [au tour d'après](#fenetre), donc pas à elle, sauf si [la partie finit là](#tour-absent). Un acte va à **la carte**, pas à la fois où elle a été jouée : *Overwatch* posée sur une Legend, puis activée le même tour, est une seule ligne à deux catégories.
Activée un tour après la fin de la chaîne, elle ne marque pas cette chaîne, dont [la value](combos.md#moments) ne couvre pas ce tour.

**Un counter de plusieurs cartes est donc toujours une chaîne.** Deux cartes que rien ne lie font deux counters.

<a id="seule"></a>
### Un counter d'une seule carte

Il ne peut pas être une chaîne : il a **sa liste**, `counters`, à côté de `chains`, et **sa limite**, `countersLimit`. Il y est même quand sa carte est aussi dans une chaîne : une ligne dit ce que fait la carte, l'autre ce que fait la suite.

<a id="fenetre"></a>
## Sa fenêtre

**De la carte jouée à son dernier acte, quatre tours au plus**, comme [une chaîne](combos.md#ecart). Un blocker joué au tour 2 qui bloque avant l'ouverture du tour 5 y tient. Plus tard, le blocage n'est pas compté : c'est le prix d'une value qui se lit sur la même durée partout.

- **Ce qui se passe pendant le tour adverse se range au propre tour suivant du siège**, une carte jouée en réaction comprise : c'est [la règle des chaînes](combos.md#tour). Tranché par Raulnet le 2026-12-29 ([lecture 12](../../../../../docs/tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md#lectures)). Un blocker joué au tour 6 et qui bloque juste après a donc un écart de 1.
- **La value se lit alors un tour plus loin** : l'adversaire est relevé après le tour d'après, où il a pu reprendre ce qui lui a été pris. Et si la carte est elle-même jouée en réaction, ce qu'elle retire ce tour-là n'est pas dans la value ([pourquoi](combos.md#depart-adverse)). `taken` compte les deux.
- <a id="tour-absent"></a>**Si la partie finit avant que ce tour suivant ait une Main Phase, l'acte se range au dernier propre tour du siège** ([lecture 16](../../../../../docs/tasks/cyberpunk/E17-playbook/1.5-le-contrat-d-un-counter.md#lectures)). Appliquée telle quelle, la règle des chaînes l'effacerait : une carte jouée pendant ce tour adverse n'est d'aucune chaîne. Or le blocage qui garde sept Gigs gagne **à l'ouverture** du tour suivant (1.10.1), avant sa Main Phase :
  **un blocker qui gagne la partie ainsi ne serait jamais compté**, et *Memory Relapse*, au rang 1 de l'exemple, non plus.
  - **La fenêtre se juge comme si ce tour avait lieu** : un acte qui serait tombé hors des quatre tours n'est pas compté parce que la partie finit.
  - **Ce que cela coûte** : une règle de plus que les chaînes ; le même blocage a un écart de 0 s'il finit la partie, de 1 sinon ; et une carte jouée en réaction à ce moment reçoit la value du dernier tour, joué avant elle. Une chaîne qui finit à ce dernier tour est marquée de cet acte, alors qu'elle ne l'est pas si la partie continue. Une carte jouée là reste hors de toute chaîne.
- **Une fois** est un play de la carte et tous ses actes de même forme dans la fenêtre. Une partie en retient une : celle qui a le plus pris ; à égalité, la première.

<a id="value"></a>
## Ce qu'il vaut

**Deux nombres, qui ne disent pas la même chose** :

<a id="pris"></a>
- **`taken`, ce qu'il a pris**, est la somme de ce que ses actes ont réduit, à [l'échelle de la value](combos.md#chiffrer) : 5 par Gig, par €$ et par carte, 1 par Power, 1 par Power empêchée d'attaquer. Jamais négatif, il ne contient que cette carte. **C'est lui qui classe.**
- **`value`** est [celle de la fenêtre](combos.md#moments), comme pour une chaîne : ce que le siège a gagné moins ce que l'adversaire a gagné. Tout le reste du tour y est.

**Pourquoi ne pas classer par value** : le blocker de Raulnet vaut −5, parce que l'adversaire a volé deux Gigs malgré lui, et il gagne la partie. Dans l'exemple, trois counters sur cinq ont une value négative : ils ne seraient jamais écrits.

**Ce que `value` ne voit pas** : une défausse, puisqu'elle compte les cartes reçues et non la main ; `taken` la compte.

<a id="limite"></a>
**Sont écrits** les `countersLimit` qui ont le plus pris au total ; aucun qui n'a rien pris, donc jamais un counter qui ne fait que casser une chaîne ; `others` publie le reste. La limite est un réglage, [`combos.countersLimit`](native-config.md#clefs), à part de `combos.limit` : 100 par défaut, 200 au plus.

<a id="chaine-coupee"></a>
**Une chaîne reste coupée par sa seule value** : être un counter ne lui donne aucune place. Les onze chaînes de l'exemple qui sont aussi des counters ont toutes une value nulle ou négative : **aucune ne serait écrite**. La carte, elle, garde sa ligne.

<a id="ligne"></a>
## Ce qu'une ligne porte

```json
{"card": "secondhand-bombus", "form": "defend", "reduced": [{"target": "gigs", "total": 1, "inWins": 1}],
 "games": 1, "wins": 1, "taken": {"total": 5, "inWins": 5}, "value": {"total": -5, "inWins": -5},
 "startTurn": {"total": 7, "inWins": 7}, "gap": {"total": 0, "inWins": 0}, "opponentLists": 1, "examples": [0]}
```

| Clef | Ce qu'elle dit | Se divise par |
|---|---|---|
| `card`, `form`, et les `target` de `reduced` | [son identité](#identite) | — |
| `reduced[]` | le montant pris à chaque cible, dans l'ordre chaîne, Power, Gigs, €$, cartes, tempo | `games` |
| `taken`, `value` | [ce qu'il a pris, et la value de sa fenêtre](#value) | `games` |
| `startTurn`, `gap` | le tour où la carte est jouée, les tours jusqu'à [celui où se range](#fenetre) son dernier acte | `games` |
| `unitsRemoved`, `stealsRemoved` | [les Units retirées ou retenues, et leurs vols possibles](#units) ; absentes sans `units` | `games` |
| `games`, `wins`, `opponentLists`, `examples` | comme [pour une chaîne](combos.md#ligne) | — |

Une chaîne porte dans `counters[]` : `form`, `reduced`, `games`, `wins`, `taken`, et ces deux-là, pour celles de ses parties où elle a agi.

**Le format `3.2` ajoute trois clefs, toutes facultatives** : `countersLimit`, `counters` à côté de `chains`, `counters` sur une chaîne. Une synthèse d'avant reste valide, et ne dit rien des counters : absent n'est pas zéro. **`counter`, au singulier, existe déjà** dans le format `2.1` et dans [un playbook](../playbook/README.md#contre-playbook) : c'est le contre.

<a id="units"></a>
### Les Units et les vols possibles retirés

Demandés par `units`, à côté de la Power prise : combien d'Units adverses la carte a retirées ou retenues, et combien de Gigs elles pouvaient [voler](../values/README.md#units).

| Ce que fait la carte | `unitsRemoved` | `stealsRemoved` |
|---|---|---|
| elle vainc une Unit, la reprend en main, la met sous le deck | 1 | les vols de sa Power, Gears compris |
| elle [retient](#controle) une Unit | 1 | les vols de la Power retenue |
| elle baisse la Power d'une Unit, qui reste | 0 | les vols perdus : de 11 à 9, un ; de 9 à 6, aucun ; de 2 à 0, un |
| elle [bloque](#blocker), sans gagner le combat | 0 | 0 : le Gig gardé est dans la cible Gigs |

- **Ce n'est pas une cible.** `taken`, l'identité, [les lignes gardées](#limite) et leur ordre n'en dépendent pas.
- **Une Unit vaincue compte même si elle ne pouvait pas attaquer**, comme sa Power ; `attackUnits`, lui, ne compte que celles qui le peuvent.
- **Retirer une Unit de Power 0 ne fait pas un counter** : elle n'a pris aucune Power. Si l'acte en est un par ailleurs, parce qu'il casse une chaîne, il porte 1 Unit et aucun vol. Une Unit de Power 0 retenue n'est pas relevée.

<a id="demander"></a>
## Les demander

**`counters` dans la `synthesis` d'une [configuration](campaign.md#synthese), avec `combos`** ; sans `combos`, elle est refusée. La synthèse est alors au [format `3.2`](synthesis.md#versions), avec ou sans `starts`. Une campagne qui ne les demande pas ne relève aucun acte et rend la même synthèse, à l'octet.
Elle recopie [`combos.countersLimit`](native-config.md#clefs) avec ses réglages, et se rejoue avec. Aucun écran ni aucune table ne les montre : l'API les sert avec [les chaînes d'une position](campaign.md#api-combos).

<a id="trace"></a>
**Rejouer une partie les montre**, que la campagne les demande ou non : [`make cyberpunk-campaign-game`](campaign.md#le-rang) avec `TRACE=1` écrit `counters` à côté du pas qui les fonde :

| Clef | Ce qu'elle dit |
|---|---|
| `seat`, `form`, `by` | le siège, la forme, et la carte : son `play`, le tour où elle est jouée |
| `turn` | le propre tour où l'acte se range, comme si la partie continuait |
| `reduced` | ce qui est pris, sans la chaîne |
| `removed` | les cartes adverses qui viennent de quitter le jeu |
| `lost` | [`units` et `steals`](#units), les Units retirées ou retenues et leurs vols ; absente quand les deux sont nuls |
| `ordinary` | présente et vraie pour un combat qu'aucun blocage n'a ouvert |
| `late` | vrai hors de [la fenêtre](#fenetre) : pas compté |

**Une chaîne cassée ne se sait qu'à la fin de la partie**, donc la trace ne la dit pas. Elle note tout acte qui a retiré une carte : `reduced` vide ou `ordinary` disent qu'il ne comptera que si une chaîne est cassée. Au rang 1 de l'exemple, *Pyramid Song* y est ainsi au pas 345, sans être un counter : elle retire *Sketchy Ripper*, Power 0, soit `lost` d'une Unit et d'aucun vol.

<a id="gardes"></a>
## Ce que la garde refuse

La synthèse d'une campagne n'est stockée que si, dans chaque liste :

- `taken` est ce que `reduced` vaut à l'échelle de la campagne, victoires comprises, et chaque cible est prise au moins une fois par partie ;
- une ligne a pris quelque chose, n'a pas plus de parties que la position, et son écart ne dépasse pas trois tours ;
- les lignes suivent l'ordre de la carte, de la forme, puis des noms de cibles ; les cibles d'une ligne suivent [le leur](#ligne) ;
- il n'y a pas plus de `countersLimit` lignes, et `others` n'a rien pris tant qu'il reste des places ;
- une chaîne n'est pas marquée dans plus de parties qu'elle n'en a ;
- les clefs sont écrites si `counters` est demandée, et seulement alors ; [celles des Units](combos.md#gardes-units), si `units` l'est.

<a id="memoire"></a>
## La mémoire

Demandés, ils ajoutent à [ce qu'une partie garde](combos.md#memoire) 24 octets, plus 2 par play et 30 par acte : **0,1 à 0,2 Ko par partie** dans l'exemple, qui a deux à cinq actes par partie. Rien sinon. Le compte grandit avec les lignes différentes, quelques dizaines par siège.
Dans la synthèse, une ligne pèse 0,3 à 0,4 Ko, donc cent lignes 40 Ko au plus par siège et par position ; les dix listes ont de 18 à 31 noms. [À mesurer](../../../../../docs/tasks/cyberpunk/E17-playbook/2.9-le-releve-des-counters.md#mesurer).

<a id="exemple"></a>
## L'exemple

Les actes des trois parties de [`chains-example.json`](chains-example.json), relevés à la main dans leur trace. `CountersExampleTest` en refait les lignes, et le moteur retrouve les onze actes et les cinq lignes.

| Partie | Pas | Carte | Forme | Pris |
|---|---:|---|---|---|
| rang 0, deck | 107 | *Royce* vainc *Jacked-In Voodoo Boy* | attaquer | Power 2 |
| rang 0, adversaire | 99 | *Chrome Reverie*, jouée au pas 75, retient *6th Street Recruits* | contrôler | tempo 6 |
| | 214 | *Maman Brigitte* met *6th Street Recruits* sous le deck | attaquer | Power 6 |
| | 291 | *Maman Brigitte* met *Royce* sous le deck | attaquer | Power 4 |
| rang 1, deck | 286 | *Live with the Aftermath* : l'adversaire vainc *Pepe Najarro* | attaquer | Power 6 |
| | 404 | la même, un tour plus tard : un autre *Pepe* | attaquer | Power 6 |
| | 413 | encore : *Maman Brigitte* | attaquer | Power 3 |
| rang 1, adversaire | 217 | *Maman Brigitte* met *6th Street Recruits* sous le deck | attaquer | Power 6 |
| | 393 | *Memory Relapse*, jouée au pas 352, garde *Dexter DeShawn* incliné | contrôler | tempo 4 |
| rang 3, deck | 222 | *Royce* vainc *Jacked-In Voodoo Boy* | attaquer | Power 2 |
| rang 3, adversaire | 192 | *Maman Brigitte* met *6th Street Recruits* sous le deck | attaquer | Power 6 |

**Chacun des onze a pris une Unit et un vol possible** (`units`, `steals` dans le fichier) : aucune de ces Units n'atteint 10 de Power.

**Les cinq lignes des deux parties comptées** :

| Counter | Parties, gagnées | Pris | Value |
|---|---|---:|---:|
| `Live with the Aftermath`, attaquer | 1, 0 | 6 | −23 |
| `Royce`, attaquer | 1, 1 | 2 | −18 |
| `Maman Brigitte`, attaquer | 2, 1 | 12 | −12 |
| `Chrome Reverie`, contrôler | 1, 0 | 6 | +5 |
| `Memory Relapse`, contrôler | 1, 1 | 4 | +31 |

**Deux actes ont lieu pendant le tour adverse**, `rivalTurn` dans le fichier. Celui de *Chrome Reverie*, jouée au tour 2, se range au tour 3 : écart 1. Celui de *Memory Relapse*, jouée au tour 5, irait au tour 6, que la partie n'a pas : il reste au tour 5, écart 0, par [la lecture 16](#tour-absent). Sans elle, il y aurait dix actes et quatre lignes.

<a id="exemple-dehors"></a>
**Ce que le siège a fait à l'adversaire et qui n'en est pas un** : les 27 attaques qui volent un Gig, et une qui n'en vole aucun ; les sept échanges de Gigs d'*Hanako* ; au rang 1, le « −4 Power this turn » de *Pyramid Song* (pas 342), *Sketchy Ripper*, de Power 0, mis sous le deck (345), et *Dexter* incliné avant d'être interdit (352).

**Une chaîne adverse cassée, il n'y en a aucune.** Une seule carte liée est retirée par l'autre siège dans sa fenêtre : *Maman Brigitte*, au pas 413 du rang 1, maillon de `Jackie Welles → Maman Brigitte`. La partie finit avant que la fenêtre se ferme.

**Onze fois, une chaîne est aussi un counter** : `Royce → Live with the Aftermath`, `Dexter → Live with the Aftermath`, et neuf de l'arbre de *Jackie Welles* où *Maman Brigitte* agit. Le fichier les nomme par les rangs de leurs cartes.

**Ce que ces parties n'ont pas** : aucune réaction, donc aucun blocage et aucun « défendre » ; aucun combat ; rien de pris aux Gigs, aux €$, aux cartes ou à la chaîne par un counter. **Quatre cibles sur six et une forme sur trois ne sont donc montrées par aucune partie de l'exemple** ; des parties déclarées les jouent dans `count/counters/tests.rs`.

<a id="raulnet"></a>
### Les trois exemples de Raulnet

**Leurs nombres sont inventés** : aucune des trois cartes n'est jouée dans l'exemple. Leurs lignes sont sous `cases`, leurs plays sous `plays`.

| Exemple | Ce qui se passe | Ce qui s'écrit |
|---|---|---|
| **le blocker qui garde sept Gigs** | il a neuf Gigs et joue *Secondhand Bombus*. Trois Units attaquent, une est bloquée : il en reste sept, il gagne au début de son tour (1.10), qui n'a pas de Main Phase : [la lecture 16](#tour-absent) le garde | un counter d'une carte : défendre, Gigs 1, pris 5, value −5. Les deux attaques passées ne sont à personne |
| ***Overwatch* posée puis activée** | posée sur *River Ward*, activée en {Quick} le même tour, elle vainc une des trois Units, de Power 6 | **une seule ligne** : la chaîne `River Ward → Overwatch`, posée sur lui, qui porte un counter, attaquer, Power 6. Et la ligne d'*Overwatch* seule dans la liste à part |
| ***MaxTac Suppression Team*** | l'adversaire joue *Riding Nomad*, {Adrenaline}, Power 4 : il ne peut pas attaquer ce tour | un counter d'une carte : contrôler, tempo 4, pris 4, écart 1. Rien s'il n'a joué que des Units sans {Adrenaline} ni {Go Solo} |

*Overwatch* ne vainc qu'une Unit **inclinée** : il faut que celle-là ait attaqué au tour d'avant. Le Gig que la troisième ne prendra pas au tour suivant n'est pas dans `taken`, qui ne prédit rien ; la value, relevée après la réponse adverse, le montre.

<a id="relatif"></a>
## Le play relatif

**Le meilleur geste standard du moment, qui n'est pas au livre** (ADR 0945) : attaquer une Unit inclinée parce que c'est le bon moment, par exemple. Il dépend du contexte, pas des cartes. Une campagne le joue sans pouvoir le nommer : elle ne garde que ce qui se reconnaît d'une partie à l'autre, des cartes et ce qu'elles font.
Ce que le siège joue hors de son livre se cadre avec [E19](../../../../../docs/tasks/cyberpunk/ROADMAP.md#e19).
