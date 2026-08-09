# Les 27 KPI, en une page

> Index de l'analyse de deck Riftbound. Une ligne par KPI : ce qu'il répond, où il est
> documenté, où il s'affiche. Le détail vit dans le fichier de sa famille — voir
> [`README.md`](README.md) pour le modèle de jeu et les paramètres.

**Le découpage suit la population tirée, pas le thème**, exactement comme le code : c'est cette
frontière-là qui rend visible une couture entre deux KPI qui échantillonnent la même chose.

**Aucun KPI ne porte de seuil ni de couleur**, et c'est toujours vrai après l'étape 2 : le seul
seuil du projet est la [ligne de base du corpus](corpus-baseline.md), qui situe une valeur dans
la distribution des 22 listes sans jamais la qualifier. Un rang, jamais une note.

| Famille | Classe | Population |
|---|---|---|
| [Pioche](kpi-draw.md) | `RiftboundDrawKpi` | main deck seul |
| [Ressources](kpi-resources.md) | `RiftboundResourceKpi` | main deck × rune deck |
| [Auto-fourniture](kpi-supply.md) | `RiftboundSupplyKpi` | ce que le deck s'apporte |
| [Combo](kpi-combo.md) | `RiftboundComboKpi` | main deck, par groupes |
| [Plateau](kpi-board.md) | `RiftboundBoardKpi` | unités et battlefields |
| [Permissions](kpi-permission.md) | `RiftboundPermissionKpi` | aucune pile tirée |
| [Borne d'usage](usage-bound.md) | `RiftboundUsageBound` | ni l'une ni l'autre — pas une probabilité |

<a id="pioche"></a>
## Pioche — main deck seul

| # | Méthode | Ce qu'il répond |
|---|---|---|
| 1 | `openingHand` | P(≥1 copie dans la main d'ouverture de 4 cartes, règle 116) |
| 2 | `cumulativeDraw` | La même cumulée T1→T6, plus P(≥k copies) et le tour où la carte franchit le seuil |
| 3 | `mulliganGain` | Ce que rapporte un mulligan de 0, 1 ou 2 cartes **vers une carte donnée** (117) |
| 5 | `redundancyThresholds` | Le calcul inverse : combien de copies pour franchir le seuil de consistance |
| 7 | `floodRisk` | P(tenir plus de copies que la carte n'en peut utiliser) — les cartes mortes en main |
| 9 | `roleDensity` | P(≥1 carte de chaque rôle fonctionnel) par tour |
| 12 | `deckExhaustion` | Ce qu'il reste de la pile, et **le tour où tous les autres cessent de dire vrai** |
| 14 | `costCurve` | La courbe de coûts, et la composition attendue de la main |

<a id="ressources"></a>
## Ressources — main deck × rune deck

| # | Méthode | Ce qu'il répond |
|---|---|---|
| 4 | `runeConsistency` | P(assez de runes d'une couleur channelées) par tour |
| 8 | `screwRisk` | P(aucun coup jouable) par tour |
| 10 | `playability` | P(l'avoir en main **et** pouvoir la payer) par tour |
| 11 | `openingHandKeep` | P(la main d'ouverture soit gardable), et ce que le mulligan y gagne |
| 15 | `domainBalance` | Les couleurs dominantes : la **demande** du main deck contre l'**offre** du rune deck |
| 16 | `runeEconomy` | La vitesse : jusqu'où la courbe de coûts est payable, tour par tour |
| 17 | `powerBalance` | Energy contre Power — à quelle vitesse le deck consume son propre plateau |

<a id="auto-fourniture"></a>
## Auto-fourniture — ce que le deck s'apporte

| # | Méthode | Ce qu'il répond |
|---|---|---|
| 13 | `drawPotential` | Combien le deck peut piocher **tout seul**, et à partir de quel tour |
| 27 | `runePotential` | Combien de ressources il **ajoute** à son Rune Pool, et de quelle couleur |

Ces deux-là mesurent la part d'`extraDrawsByTurn` et d'`extraRunesByTurn` qui **n'est pas** une
hypothèse d'appelant. Aucun des deux n'alimente son paramètre : étaler un potentiel sur les
tours supposerait qu'on joue la carte dès qu'elle est payable, ce qui est une décision.

<a id="combo"></a>
## Combo

| # | Méthode | Ce qu'il répond |
|---|---|---|
| 6 | `comboProbabilities` | P(réunir ≥1 carte de **chaque** groupe d'une combo), par tour — groupes **dérivés de l'AST** depuis l'[étape 3](roadmap.md#etape-3) |

<a id="plateau"></a>
## Plateau — unités et battlefields

| # | Méthode | Ce qu'il répond |
|---|---|---|
| 18 | `boardPressure` | Quel corps le deck peut poser, et ce qu'il coûte en runes |
| 19 | `battlefieldSelection` | Avec quel battlefield on jouera (loterie à un tiers, 485.5), et combien de surfaces le deck peut mettre en jeu |
| 21 | `combatModifiers` | Le Might imprimé n'est pas celui qui se bat — de combien le 18 se trompe |
| 23 | `removalDensity` | Ce que le deck retire du plateau d'en face |
| 24 | `tokenPressure` | Les corps qui ne sont **jamais pioché**s — ce que le 18 ne voit pas |
| 26 | `pointScoring` | Les points marqués **sans** conquérir ni tenir — l'autre route vers la victoire |

<a id="permissions"></a>
## Permissions — aucune pile tirée

| # | Méthode | Ce qu'il répond |
|---|---|---|
| 20 | `interactionSpeed` | Quand le deck peut agir, et notamment **pendant le tour adverse** |
| 22 | `legendProfile` | Ce que le deck a le **droit** de contenir, et ce qu'il a **toujours** sous la main |
| 25 | `legality` | Ce que le deck **n'a pas le droit** de jouer |

<a id="borne"></a>
## Hors numérotation — la borne d'usage

`maxUses` — combien de fois une carte peut être **exécutée**, et non pioché : une carte ramenée
du trash est rejouée sans être tirée à nouveau. **C'est une borne, pas une probabilité**, et
elle vit sur son propre axe pour qu'on ne la moyenne jamais avec les autres. `null` signifie
non bornée, jamais « non calculée ».

<a id="au-dessus"></a>
## Ce qui se lit **au-dessus** des KPI

La [classification d'un deck](classification.md) — profil stratégique, plan, forme — n'est **pas un
28ᵉ KPI**. Elle ne calcule aucune probabilité : elle lit les champs ci-dessus à travers la
[ligne de base du corpus](corpus-baseline.md) et n'ajoute qu'une position. Les formules de chaque
dimension, et le champ exact qu'elle lit, sont dans [`classification.md`](classification.md#profil).

<a id="lecture"></a>
## Trois choses à savoir en les lisant

**Le KPI 12 est le méta-KPI.** Il dit jusqu'à quel tour les 26 autres disent vrai : au-delà de
`validThroughTurn`, la pile est épuisée et toute probabilité de pioche devient une fiction.

**Deux KPI se contredisent parfois, et c'est voulu.** Le 15 lit les couleurs *imprimées* et la
*demande* en Power séparément parce que les deux classent différemment ; le 18 et le 21 donnent
deux Might pour le même deck. Réconcilier de force ferait répondre faux à l'une des questions.

**Aucun KPI ne porte de seuil ni de couleur.** Ce qui fait qu'une probabilité est « bonne » ou
« risquée » relève du métier et n'est pas décidable avant qu'un corpus de decks existe
(`getdesign.md` §20) — colorer sans seuil reviendrait à inventer le seuil. Le seul paramètre de
ce genre, `consistencyThreshold`, est une hypothèse d'appelant réécrite dans chaque analyse.
