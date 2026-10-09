# La ligne de base du corpus — des seuils mesurés, jamais choisis

> Volet de l'analyse de deck Riftbound — [étape 2](roadmap.md#etape-2) de la feuille de route.
> Voir [`README.md`](README.md) pour le modèle de jeu, [`KPI_INDEX.md`](KPI_INDEX.md) pour les
> 27 KPI, et [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md#ligne-de-base)
> pour la couche générique, qui est l'endroit où tout ce qui suit est **implémenté** — rien
> ici n'est du code Riftbound.
>
> Mesuré le 2026-08-04 sur les **26** listes du corpus, algorithme `3.1`.

`docs/getdesign.md` §20 laissait la question ouverte depuis le début : « quels seuils métier
ajouter quand un corpus de decks existera, et sous quelle forme (fixes, ou relatifs à une
distribution du corpus) ». La réponse est **relative**, et elle l'est pour une raison qui n'est
pas une préférence : un seuil fixe est un nombre que personne ne peut dériver d'une règle, donc
un nombre inventé. Un quantile de corpus est une mesure, et il porte avec lui de quoi savoir ce
qu'il vaut.

```bash
make deck-baseline                                   # régénère resources/deck-baseline/riftbound.json
make deck-position DECK="Zed Champion Deck"          # situe un deck, champ par champ
php bin/console app:deck:position -d 12 --extremes   # seulement là où il est premier ou dernier
```

<a id="ce-qui-est-mesure"></a>
## Ce que la ligne de base mesure, et ce qu'elle refuse de mesurer

Elle ne distribue pas « les 27 KPI » : elle distribue **les champs numériques qui posent la
même question à tous les decks**. Sur le corpus, cela fait **680 chemins** — et le chiffre
n'est intéressant que comparé à celui d'avant filtrage, **26 747**. Les 26 067 écartés ne sont
pas des champs :

| Écarté | Pourquoi ce n'est pas un champ |
|---|---|
| `cards`, `parameters` | Ce ne sont pas des KPI, et `DeckAnalyseResult` le dit lui-même : l'un est la composition sur laquelle on a calculé, l'autre les hypothèses avec lesquelles. Le quartile de `consistencyThreshold` distribuerait une entrée sur vingt-deux decks à qui on l'a tous donnée. |
| `floodRisk.ogn-XXX-042`, `maxUses.…`, `byCard.…` | Une clef qui **nomme une carte**. Le deck d'à côté ne joue pas cette carte : il n'y a pas de distribution, il y a autant d'observations sans rapport. |
| `legality.checks.3.actual` | Une **position dans une liste**. C'est la quatrième ligne d'une liste dont l'ordre est un détail d'implémentation : insérer une contrainte ferait décrire une autre contrainte en silence. |
| `deckLegal`, `legendProfile.name` (quand il est une chaîne) | Ni un nombre, ni `null` : pas de quantile. |

Les clefs numériques d'une **carte** survivent, elles : `byTurn.4`, `byCost.2`, `byPower.1`
nomment un tour, un coût et une exigence de Power, et veulent dire la même chose partout.

Et les identifiants de carte ne sont pas devinés à leur forme : chaque analyse porte son propre
instantané de composition, donc le balayage demande **à ce deck-là** quelles clefs sont ses
cartes. Le même identifiant reste un champ pour un deck qui ne joue pas cette carte, et le Core
n'a jamais à savoir à quoi ressemble un identifiant de carte dans un jeu donné.

<a id="ce-que-ca-donne"></a>
## Ce que la mesure donne, en chiffres

> Le titre évite volontairement le mot que les autres documents emploient ici. Le lecteur de
> [`verification.md`](verification.md#remesure) reconnaît un tableau de valeurs de corpus à son
> titre, et compte comme non mesurée toute colonne d'un tel tableau qui ne porte pas de balise.
> Les tableaux ci-dessous comptent des **chemins**, pas des decks : les faire entrer dans cette
> couverture ferait baisser un indicateur de vérification sans que rien ne soit moins vérifié.

| | Chemins |
|---|---|
| Distribués | **680** |
| Présents sur les 26 decks | 334 |
| Partiels — le champ n'existe pas dans tous les decks | 335 (dont 16 sur un seul deck) |
| Sans aucune valeur — `null` partout | 11 |
| **Plats** — `min == max`, aucun deck n'est distingué | **205**, dont 96 sur les 26 decks |

**Un champ partiel n'est pas un zéro.** `combatModifiers.byKeyword.shield.copies` existe sur
les decks qui jouent un `Shield` et nulle part ailleurs ; compter les autres comme 0 publierait
une médiane de 0 pour un champ dont la médiane, parmi les decks qui l'ont, ne l'est pas. Chaque
distribution porte donc **son propre effectif**, et c'est celui-là — pas la taille du corpus —
qu'il faut lire à côté des quantiles.

### Les 205 champs plats sont le premier résultat

Presque un tiers des champs mesurés ne distingue **aucun** deck du corpus. C'est exactement ce que
l'étape annonçait — « un seuil qui ne discrimine pas est une information sur le seuil » — et
c'est la moitié la plus utile de la mesure : elle dit où il n'y a rien à colorer.

Le cas le plus net est le [KPI 5](kpi-draw.md#kpi-5) :

| Tour | `cardsSeen` | `requiredCopies` | `probability` |
|---|---|---|---|
| T1 → T3 | 5, 6, 7 | **`null` sur les 26 decks** | — |
| T4 | 8 | **3** partout | 0,508 → 0,541 |
| T5 | 9 | **3** partout | 0,556 → 0,590 |
| T6 | 10 | **3** partout | 0,600 → 0,636 |

Rien n'a bougé au passage de 20 à 22 listes : les deux nouvelles répondent 3 comme les vingt
autres, et `null` avant le T4.

Le seuil de consistance de 0,5 n'est atteignable **par aucun nombre de copies avant le T4**, et
à partir du T4 la réponse est le maximum légal de 3 (103.3.b) pour les vingt-deux decks. Le KPI 5 ne
sépare donc pas les decks : il décrit le jeu. C'est cohérent avec ce que
[`limits.md`](limits.md#seuil-de-consistance) avait déjà établi en descendant le seuil de 0,85
à 0,5 — sauf qu'ici c'est mesuré sur le corpus entier plutôt que raisonné sur un cas.

### Les 11 champs sans aucune valeur

| Chemin | Effectif `null` | Ce que ça dit |
|---|---|---|
| `deckExhaustion.exhaustionTurn` | 26 | **Aucun deck ne s'épuise dans la fenêtre T1–T6.** C'est le KPI 12 qui le confirme du dehors, et la raison pour laquelle l'[étape 5](roadmap.md#etape-5) est un prérequis et non un confort. |
| `redundancyThresholds.byTurn.{1,2,3}.{probability,requiredCopies}` | 26 × 6 | Le tableau ci-dessus. |
| `legality.format` | 26 | Le projet est mono-format : le champ existe et n'a jamais de valeur, ce qui est exactement l'aveu que [KPI 25](kpi-permission.md#kpi-25) voulait rendre visible. |
| `legendProfile.{name, originId, championTagMatch}` | 1 | `Yi Proving Grounds`, dont l'import ne résout pas le Legend ([roadmap étape 1](roadmap.md#etape-1)). |

<a id="diff-horodatage"></a>
### Un diff qui n'est que l'horodatage se jette, il ne se commite pas

`generatedAt` change à **chaque** régénération, y compris quand aucune distribution ne bouge. Le
fichier est suivi dans git pour une raison précise — un diff signale qu'une réponse a bougé — et
committer une ligne d'horodatage seule inverse ce signal : le journal du fichier montre alors une
modification là où rien n'a changé, et la prochaine personne qui cherche « quand une distribution
a-t-elle bougé » trouve du bruit.

**La règle : régénérer, lire le diff, et le rejeter (`git checkout`) s'il se réduit à
`generatedAt`.** La date de la dernière vérification n'est pas perdue pour autant — elle est dans
le journal de l'étape qui l'a menée. Le premier cas est l'[étape 11](roadmap.md#etape-11) : 710
chemins, 0 déplacé, un diff d'une ligne.

<a id="passage-22"></a>
### Ce que deux listes de plus ont changé (20 → 22, 2026-08-04)

La première régénération de la ligne de base, et donc le premier diff qu'elle avait à produire.
Il dit trois choses :

| | |
|---|---|
| Chemins apparus ou disparus | **0** — les deux listes n'introduisent aucune forme de payload nouvelle |
| Champs plats devenus discriminants | **7** |
| Quantiles déplacés | 114 sur 680 |
| Étendues élargies | 107 |

**Les 7 champs qui cessent d'être plats sont le gain réel**, parce que ce sont les seuls sur
lesquels le corpus ne savait rien dire et sait maintenant quelque chose :
`powerBalance.byPower.2` et `.4`, et cinq consistances de runes `fury` et `mind` — deux decks
suffisent à ouvrir un axe que vingt listes tenaient fermé.

**`Vex Spiderlings` élargit le corpus plus que n'importe quelle liste avant elle**, et c'est
l'ironie de la séance : c'est exactement la liste que la checklist déclarait illégale à tort
([roadmap étape 1](roadmap.md#golden-rule)). Ses 23 exemplaires d'une unité à 1 Might poussent
`costCurve.byCost.3` de 15 à **28**, `boardPressure.byMight.1` de 7 à **23**, et tirent vers le
bas les trois totaux de Might (`totalMight`, `attackMight`, `printedMight` : 30 → 23). Une
seule liste, et sept champs du corpus changent de forme.

Le contrôle qui compte : `deckExhaustion.mainDeckSize` reste à `min = 36`. Les deux nouvelles
listes font bien 39, et l'unique 36 est toujours `Yi Proving Grounds` et son import incomplet.

### Les extrêmes trouvés sans qu'on les cherche

- **`Orn Power Nexus 9 Seals` est premier sur six des sept champs du [KPI 17](kpi-resources.md#kpi-17)
  à la fois** — et dernier sur `zeroPowerCopies`. Il a **défait une affirmation publiée** : le
  document annonçait « le maximum est 0,423 », mesuré à **0,577**. La phrase datait d'un corpus
  de 16 listes, le tableau qui l'accompagnait n'en listait que 7, et `make deck-remeasure`
  restait vert parce qu'il vérifie ce qui est publié et non ce qui manque
  ([roadmap 0.2](roadmap.md#etape-0)). La ligne de base est ce qui manquait à ce garde-là.
- **`boardPressure.meanMight` a trois valeurs isolées et non une** : dix-neuf decks entre 2,53
  et 5,00, puis 8,400 et 9,375 en haut — et **1,000** tout en bas, `Vex Spiderlings` et ses 23
  unités à 1 Might. La distribution le montre d'un coup d'œil là où le classement d'un seul
  deck ne l'aurait pas montré du tout.
- **`tokenPressure.mightUplift` est le champ le plus étalé** de ceux dont la médiane est
  franche — 0,500 au maximum pour une médiane de 0,048, un rapport de 10,5. Deux ou trois decks
  font des tokens, les autres en font pour la forme, et c'est le
  [KPI 24](kpi-board.md#kpi-24) qui le dit déjà carte par carte. Les rapports supérieurs
  existent (`screwRisk.2.probability` monte à 41×) mais portent sur des valeurs de l'ordre de
  1e-4, où un rapport ne veut plus dire grand-chose — raison de plus pour publier `min` et
  `max` à côté et non un rapport.
- **`bestRatio` plafonne toujours à 1,50**, sur les 22 listes comme sur les 16 d'alors
  ([KPI 18](kpi-board.md#kpi-18)) : le Might reste tarifé autour d'une rune par point.
- **`deckExhaustion.mainDeckSize` a un minimum de 36** quand les 19 autres sont à 39. C'est
  `Yi Proving Grounds` et son import incomplet, et le fait que la ligne de base l'expose est le
  comportement voulu : elle décrit le corpus tel qu'il est, y compris quand il est abîmé.
- **Aucun Chosen Champion du corpus n'est payable au T1.** `screwRisk.1.championProbability`
  vaut 0 sur les vingt-deux decks, ce qui fait coïncider `probability` et `probabilityWithChampion`
  au T1. Les deux divergent au T2 et T3, puis coïncident à nouveau au T4, où le champion est
  payable partout. Rien à corriger : c'est la lecture correcte, et sans la distribution elle
  aurait ressemblé à deux champs redondants.

<a id="lire-une-position"></a>
## Lire une position — et pourquoi il n'y a pas de couleur

Une position est un **rang et son dénominateur**, jamais une note :

```
  Chemin                            Valeur   Rang    min      Q1       méd.     Q3       max
  powerBalance.attritionPressure    0,5769   20/20   0,0769   0,1282   0,1667   0,3077   0,5769
  powerBalance.zeroPowerCopies      8         1/20   8        22       26       29       33
```

Trois règles gouvernent cette sortie, et aucune n'est cosmétique :

1. **Le seuil est une donnée, pas du code.** Il se régénère par commande, il porte sa date, et
   il s'affiche à côté de toute valeur qu'il situerait — `getdesign.md` §15.3 : la coloration
   n'est permise que si le seuil est visible. Ici les cinq statistiques d'ordre sont sur la
   ligne même.
2. **Un percentile n'est pas un jugement.** « 20ᵉ sur 20 » est un fait ; « mauvais » n'en est
   pas un, et aucune règle ne fournit l'échelle qui ferait passer de l'un à l'autre — c'est le
   même refus que [KPI 16](kpi-resources.md#kpi-16) oppose au score de 0 à 1. Le payload ne
   contient ni `severity`, ni `status`, ni couleur, et [un test vérifie cette
   absence](../../../../../tests/Core/Deck/Baseline/CorpusPositionReaderTest.php).
3. **L'effectif est publié avec le seuil**, et la provenance avec l'effectif. Vingt listes
   figées livrées avec le plugin sont un échantillon de **construction** ; aucune quantité n'en
   fait un échantillon de méta. La phrase est dans le fichier, pas seulement dans ce document.

Deux quantiles sur vingt decks demandent une dernière précision : ils sont pris au **rang le
plus proche** (`rang = ceil(p × n)`), sans interpolation. Chaque `q1`, `median` et `q3` publié
est donc une valeur qu'un deck a réellement produite. La contrepartie est connue et assumée :
sur un effectif pair la médiane est la plus basse des deux valeurs centrales, la dixième sur
vingt, et non leur moyenne — laquelle serait un nombre que le corpus ne contient pas.

<a id="ce-que-ca-ne-dit-pas"></a>
## Ce que ça ne dit pas

- **Rien sur la qualité d'un deck.** Voir la règle 2 ci-dessus. Un deck dernier du corpus sur
  `curveClearedTurn` est un deck qui déverrouille sa courbe plus tard que les dix-neuf autres,
  et c'est tout ce qui est affirmé.
- **Rien sur le méta.** Le corpus est un jeu de listes fixé, versionné avec le dépôt. Il ne
  bouge que quand quelqu'un ajoute un fichier dans `Resources/Decks/`.
- **Rien qui survive à un changement d'algorithme sans le dire.** La ligne de base porte
  l'`algorithmVersion` qui l'a produite ; lire un deck analysé par une autre version lève un
  avertissement plutôt qu'un rang muet.
- **Rien pour l'[étape 4](roadmap.md#etape-4) tant que les signatures ne sont pas instruites.**
  La classification d'archétype se calibre ici, mais choisir *quels* champs signent un archétype
  est une décision qui reste à prendre, et la ligne de base ne la prend pas.

<a id="ce-qui-reste"></a>
## Ce qui reste

1. **La lecture n'est pas branchée dans l'interface.** Les positions se lisent en ligne de
   commande ; la page d'analyse (`getdesign.md` §12.7) affiche toujours les 27 KPI sans les
   situer. Ce n'est pas un oubli mais une frontière : brancher les 680 chemins sur les huit
   vues de `Query/Kpi/` demande de décider *quels* champs méritent d'être situés à l'écran, et
   c'est une question de design, pas de mesure.
2. **Compléter les tableaux de corpus des documents.** L'affaire `attritionPressure` ci-dessus
   est la deuxième du genre ; plusieurs tableaux ne listent encore qu'un sous-ensemble des 20
   listes, et `make deck-remeasure` reste vert tant que le sous-ensemble est exact.
3. **Un garde de dérive entre la ligne de base et le corpus.** Aujourd'hui rien n'échoue si le
   fichier suivi est plus ancien que le corpus — seul un lecteur attentif verra la date. Le
   même raisonnement que `--fail-on-drift` de la remesure s'applique.
