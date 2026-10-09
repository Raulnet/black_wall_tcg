# Classification d'un deck — profil, plan, forme

> État : **socle livré** ([étape 4](roadmap.md#etape-4)), deux chantiers ouverts — la
> [confrontation](roadmap.md#etape-4-reste) et les [sous-types](roadmap.md#etape-4-soustypes).
>
> Ce fichier porte les **définitions et les calculs**. L'histoire de l'étape — ce qui a été mesuré,
> dans quel ordre, et ce que ça a démenti — est dans [`roadmap.md`](roadmap.md#etape-4), qui reste
> le seul endroit du dossier disant ce qui n'existe pas encore.

**Rien ici n'est un KPI.** La classification ne calcule aucune probabilité : elle **lit** les 27 KPI
à travers la [ligne de base du corpus](corpus-baseline.md) et n'ajoute qu'une chose — une position.
Aucun KPI n'est repondéré selon le résultat, ce qui est l'interdit propre à l'étape : deux KPI qui
se contredisent le font exprès.

<a id="trois-sorties"></a>
## Trois sorties, et pourquoi dans cet ordre

| Sortie | Ce qu'elle dit | Vocabulaire | Couverture du corpus |
|---|---|---|---|
| **profil** | onze grandeurs situées dans le corpus | 11 dimensions nommées | 34/34 |
| **plan** | comment le deck gagne | `DeckArchetype` : `aggro`, `control`, `combo`, `tempo` | 4/34 |
| **forme** | quelle allure a son plateau | `DeckModifier` : `swarm`, `voltron`, `ramp`, `engine` | 20/34 |

**Le profil est le livrable ; le plan n'en est que le résumé.** La raison n'est pas qu'un vecteur
soit plus riche qu'une étiquette, c'est qu'il est **confrontable** : le projet valide en trois temps
— écrire l'analyse, la confronter à la simulation, la reconfronter aux parties réelles — et rien
dans cette boucle ne sait quoi faire de `"aggro"`. `earlyPressure` est en revanche une prédiction
sur ce qui se passe au tour 2, qu'une partie contredit ou non.

<a id="chaine"></a>
## D'où vient chaque nombre

```
Deck (liste de cartes)
  │  DeckAnalyseService::compute()      → les 27 KPI
  ▼
payload  { boardPressure: { byTurn: { 2: { reachableMight: 5 … } } } }
  │  CorpusValueWalker                  → aplatit en chemins
  ▼
"boardPressure.byTurn.2.reachableMight" = 5          ← la VALEUR
  │  CorpusDistribution (34 decks, app:deck:baseline)
  ▼
rang 31/34, médiane 4, q3 4                          ← la POSITION
```

Deux constantes alimentent presque tout, et elles ont un point unique
(`RiftboundAnalysisWindow`) :

| | Formule | Règles |
|---|---|---|
| cartes vues au tour T | `4 + T` (+ `extraDrawsByTurn` déclarés) | main d'ouverture 116, une pioche par tour 414.2.a |
| runes channelées au tour T | `2 × T` (+1 au T1 si on joue en second), plafonné à 12 | 315.3.b, 487.7, 103.4.a |

Au tour 2 : **6 cartes vues, 4 runes**.

<a id="position"></a>
## La position — un rang moyen, jamais un rang brut

Les quantiles de la ligne de base sont en **nearest-rank** (`ceil(p × n)`, aucune interpolation) :
une médiane est donc toujours une valeur qu'un deck du corpus porte réellement. C'est ce qui fait
que toutes les coupes ci-dessous sont des seuils **mesurés** et non choisis.

La position publiée dans le profil est le **rang moyen du groupe d'égalité** :

```
position = ( |{v < valeur}| + |{v ≤ valeur}| ) / 2 / n
```

**Pourquoi pas le rang brut.** `atOrBelow` compte les égalités. `Garen Proving Grounds` a **zéro**
ramp et un rang de **26/34**, parce que 26 decks du corpus sont à zéro aussi : publier 0,76 pour un
deck qui n'accélère rien serait faux, et faux *dans le sens flatteur* — le seul sens où personne ne
vérifie. Le rang moyen le remet à **0,38**.

**La valeur brute voyage toujours avec la position**, parce qu'une position seule cacherait qu'un
`resourceAcceleration` de 0,38 vaut *zéro rune* — et c'est la valeur brute qu'une partie mesurera.

<a id="profil"></a>
## Le profil stratégique — onze dimensions

**Une dimension = un champ, cité.** Aucune n'est la moyenne de plusieurs chemins : moyenner
cacherait lequel a bougé, or le propre d'une confrontation est de pouvoir le dire. Une dimension
qui aurait besoin de deux champs est deux dimensions.

**Aucune n'est inversée** : `screwRisk` et `curveTension` montent quand le deck est plus fragile ou
plus lent. Les retourner pour que « haut = bien » fabriquerait une note déguisée ; le nom porte le
sens.

| Dimension | Chemin | KPI | Ce que le champ calcule |
|---|---|---|---|
| `earlyPressure` | `boardPressure.byTurn.2.reachableMight` | [18](kpi-board.md#kpi-18) | le **maximum** de Might parmi les unités dont le coût ≤ runes du tour — pas une somme |
| `initiative` | `interactionSpeed.actionCopies` | [20](kpi-permission.md#kpi-20) | Σ exemplaires portant un mot-clé permissif de portée **carte**, hors `[Reaction]` (813.1.b range une carte qui porte les deux en Reaction) |
| `interaction` | `removalDensity.byTurn.3.affordableCopies` | [23](kpi-board.md#kpi-23) | Σ exemplaires de retrait dont le coût ≤ runes du tour 3 |
| `cardAdvantage` | `drawPotential.ceiling` | [13](kpi-supply.md#kpi-13) | Σ (pioche **inconditionnelle** par exemplaire × exemplaires) — une pioche conditionnelle est comptée à part |
| `resourceAcceleration` | `runePotential.perTurnCeiling` | [27](kpi-supply.md#kpi-27) | Σ ressources ajoutées par des sources **répétables et non restreintes** ; les one-shots sont dans un autre champ |
| `boardWidth` | `tokenPressure.bodiedTokens` | [24](kpi-board.md#kpi-24) | Σ exemplaires de jetons **dont le Might est imprimé** ; un jeton qui copie une unité n'a pas de Might connu et compte dans `scaledTokens` |
| `unitDensity` | `roleDensity.unit.copies` | [9](kpi-draw.md#kpi-9) | Σ exemplaires du rôle `unit` |
| `threatQuality` | `combatModifiers.mightyCopies` | [21](kpi-board.md#kpi-21) | Σ exemplaires dont le Might **imprimé** atteint déjà 5, le seuil *Mighty* (708) — **pas** les cartes qui modifient le Might |
| `curveWeight` | `costCurve.mean` | [14](kpi-draw.md#kpi-14) | Σ(coût **converti** × exemplaires) / exemplaires, le converti valant `max(energy, power)` |
| `curveTension` | `runeEconomy.byTurn.1.strandedShare` | [16](kpi-resources.md#kpi-16) | espérance en main des cartes dont le coût > runes du tour, divisée par les cartes vues |
| `screwRisk` | `screwRisk.1.probability` | [8](kpi-resources.md#kpi-8) | Σ sur les tirages de runes du tour 1 de `poids × P(aucune carte jouable en main)` |

<a id="plan"></a>
## Le plan — trois axes conjoints, coupe à la médiane

Un axe est **un chemin, une direction, une coupe**. Il tient quand la valeur du deck est
strictement au-delà du seuil. **Les trois axes d'une signature doivent tous tenir** : un
« au moins deux sur trois » serait un seuil choisi sur un compte, ce que le dossier interdit au
même titre qu'un seuil sur une valeur.

| Plan | Axes | Lecture |
|---|---|---|
| `aggro` | `boardPressure.byTurn.2.reachableMight` ↑ · `interactionSpeed.actionCopies` ↓ · `runeEconomy.byTurn.1.strandedShare` ↓ | pose tôt, ne garde rien pour le tour adverse, paie ce qu'il tire |
| `control` | `removalDensity.byTurn.3.affordableCopies` ↑ · `interactionSpeed.abilityOpenCopies` ↑ · `runeEconomy.byTurn.1.strandedShare` ↑ | retire le plateau d'en face, agit hors de son tour, accepte de subir le début |
| `tempo` | `interactionSpeed.actionCopies` ↑ · `boardPressure.byTurn.2.reachableMight` ↑ · `runeEconomy.byTurn.2.strandedShare` ↓ | agit et pose en même temps, sans laisser une carte dormir en main |
| `combo` | **aucun** | [non signable](#insignable) |

**La coupe est la médiane parce qu'un plan est un prior**, pas un verdict : ce que la couche
affirme est « ce deck penche de ce côté-là du corpus sur les trois axes ». La coupe au quartile a
été mesurée d'abord et n'étiquetait **1 deck sur 34** — trois conditions conjointes à q3 forment un
filtre à 1,6 %.

**Deux signatures complètes rendent `null` et ne se départagent pas** : choisir la « meilleure »
demanderait de pondérer des axes qui ne le sont pas. La contradiction est nommée dans le payload,
comme `DeckPlan` compose deux archétypes et en refuse trois.

<a id="forme"></a>
## La forme — un axe, coupe au quartile

| Forme | Axe | Lecture |
|---|---|---|
| `swarm` | `tokenPressure.bodiedTokens` ↑ | va large : beaucoup de corps, dont ceux qu'aucune pioche n'a coûté |
| `voltron` | `combatModifiers.mightyCopies` ↑ | va haut : de gros corps plutôt que beaucoup |
| `ramp` | `runePotential.perTurnCeiling` ↑ | joue au tour N ce qui appartient au tour N+2 |
| `engine` | **aucun** | [non signable](#insignable) |

**Pourquoi un seul axe et une coupe plus dure.** Un plan a besoin d'une conjonction parce que les
plans sont **confusables** — « pose un gros corps au tour 2 » décrit autant un aggro qu'un contrôle
qui a bien tiré. Une forme est une seule grandeur directement comptable, et deux formes ne se
confondent pas. Les deux restent comparables en sélectivité : trois conditions à la médiane
retiennent ≈ 12 % d'un corpus, une condition au quartile 25 %. Mesuré : à la médiane sur un seul
axe, `swarm` et `voltron` retenaient **17 decks sur 34**, la moitié du corpus.

**Deux formes coexistent là où deux plans se contredisent.** Un deck peut être large *et* rampant :
ce sont deux faits sur le plateau, pas deux réponses à une même question.

<a id="axe-coupe"></a>
### Un axe dont le seuil touche une borne n'est pas un axe

`interactionSpeed.abilityOpenCopies` a une médiane de **0**, qui est aussi son minimum : plus de la
moitié du corpus ne joue aucune capacité utilisable hors de son tour. « En dessous » n'y écarterait
personne. Une seule des deux directions est donc utilisable, et elle se lit dans la distribution
plutôt que de se supposer — `CorpusAxis` refuse le cas à l'exécution, et un test de corpus le dit
avant qu'un deck ne le déclenche.

<a id="insignable"></a>
## Ce qui n'est pas signable, et c'est mesuré

**Aucun des 710 chemins de la ligne de base ne vient du [KPI 6](kpi-combo.md#kpi-6).** La cause est
la règle qui rend la ligne de base honnête : sont exclues *« toute clef nommant une carte du deck
analysé »* et *« toute position dans une liste »*. Or `combo_probabilities` est une **liste** dont
chaque entrée nomme les cartes du deck — comparer `combos[0]` de deux decks comparerait deux combos
différentes.

`engine` bute sur le même mur : une boucle de valeur répétable se lit dans l'inventaire de
**chaînes** de l'[étape 12](roadmap.md#etape-12), lui aussi hors ligne de base et pour la même
règle.

Les deux restent déclarés **sans axe** plutôt que retirés du vocabulaire : une case nommée est un
chantier, une case absente est un oubli. Et la coïncidence n'en est pas une — **ce que la ligne de
base ne sait pas porter est précisément ce qui se dit carte par carte.**

<a id="guides"></a>
## Le second classifieur — les seuils déclarés des guides

Il lit les **quantités de la decklist** avec des seuils absolus venus de guides de jeu, là où le
premier lit une **position dans le corpus**. Il existe pour être **en désaccord** : en attendant que
la simulation existe, deux classifieurs qui répondent différemment donnent 34 points de
confrontation immédiats.

| Mesure | Formule | Bandes |
|---|---|---|
| `meanRawCost` | Σ((`energy` + `power`) × exemplaires) / exemplaires | `< 2,2` aggro · `2,3–3,1` tempo · `> 3,2` control |
| `unitShare` | Σ exemplaires portant un Might / exemplaires | `> 65 %` aggro · `< 40 %` control |
| `powerDensity` | Σ exemplaires dont `power > 0` / exemplaires | `< 30 %` aggro/tempo · `> 50 %` control/combo |

**Le verdict est l'intersection des mesures qui se prononcent**, et rien d'autre. Une mesure qui
tombe dans un trou de bande **ne vote pas** : elle n'est ni un oui ni un non, et l'exclure de
l'intersection est ce qui distingue « les guides ne savent pas » de « les guides disent non ».
Deux archétypes survivants rendent `null` — les départager demanderait une pondération que les
guides ne donnent pas.

<a id="guides-somme"></a>
### Ce classifieur somme deux monnaies, et c'est le seul endroit qui en a le droit

`energy + power` viole frontalement le troisième non-négociable du dossier. L'exception est bornée
et tient à trois choses : la formule vient de la **source** et non de ce projet ; la source la
justifie — *« on ne compte que les ressources que vous devez extraire de vos Runes »*, et les deux
monnaies sortent des mêmes 12 runes ; et **rien de cette somme n'entre dans un KPI**.

Trois définitions du coût circulent, et elles classent le même deck dans trois bandes :

| | Formule | Où |
|---|---|---|
| coût converti | `max(energy, power)` | `getConvertedCost()`, tout le projet — c'est `curveWeight` |
| coût en Energy | `energy` | une première lecture des guides |
| **coût brut** | **`energy + power`** | la définition explicite des guides — c'est `meanRawCost` |

Une carte à `energy 1, power 5` vaut **5**, **1** et **6** selon la lecture. Un seuil déclaré ne
vaut que ce que vaut sa définition.

<a id="guides-substitutions"></a>
### Deux substitutions, et une mesure absente

- **Une unité est une carte qui porte un Might** — la convention de tout le plugin, faute de
  colonne de type de carte ;
- le **ratio de sorts** des guides devient donc « ce qui n'est pas une unité » : gear et spell ne
  sont pas distinguables depuis l'entité ;
- l'**indice de réactivité** n'est pas implémenté : il demande de savoir quelles cartes sont
  jouables hors de son tour, ce qui se lit dans l'AST et non dans la decklist. Nommé plutôt
  qu'approché par un voisin.

**Les trous entre bandes sont conservés** : un deck à 2,25 n'entre dans aucune bande de coût et ne
vote pas. Combler le trou demanderait de choisir un bord. Et la bande médiane de `unitShare`
(50–60 %) est un *midrange*, qui n'est pas une valeur de `DeckArchetype` mais la **composition** de
deux plans — elle ne vote donc pour aucun archétype simple.

<a id="commandes"></a>
## Les commandes

```bash
php bin/console riftbound:deck:archetype                      # les 34 decks, les deux classifieurs
php bin/console riftbound:deck:archetype --deck="Zed Lex 1"   # le profil, chaque axe, chaque seuil

php bin/console app:deck:baseline --game=riftbound            # (re)mesurer la ligne de base
php bin/console app:deck:position --deck="Zed Lex 1"          # situer un deck, champ par champ
```

<a id="interdits"></a>
## Ce que la classification n'a pas le droit de faire

- **Repondérer un KPI selon le résultat.** Deux KPI qui se contredisent, c'est voulu — les
  [KPI 18](kpi-board.md#kpi-18) et [21](kpi-board.md#kpi-21) donnent deux Might pour le même deck.
- **Classer un deck que la table ne signe pas.** L'abstention est une réponse, et sur ce corpus
  c'est la réponse majoritaire : 11 des 34 listes sont des decks préconstruits de champion, 4 des
  decks d'initiation, 2 des drafts.
- **Départager deux signatures complètes.** Il faudrait pondérer des axes qui ne le sont pas.
- **Publier une note.** Un rang, un compte d'axes, une position — jamais un score qui additionne
  des natures différentes.
- **Arbitrer entre les deux classifieurs.** Leurs seuils ne mesurent pas la même chose ; le
  désaccord est le livrable, pas un défaut à corriger.
