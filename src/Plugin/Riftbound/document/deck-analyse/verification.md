# Comment c'est vérifié

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.


```bash
php bin/phpunit                                    # 440 tests, tous verts
php bin/console lint:container                     # OK
php bin/console debug:container --tag=app.deck_analyse
make db && docker compose exec php php bin/console doctrine:schema:validate
docker compose exec php php bin/console app:deck:analyse --game=riftbound
make deck-remeasure                                # les chiffres de ces documents
```

<a id="remesure"></a>
## La remesure : ce que la suite de tests ne peut pas voir

Tous les tests ci-dessous portent sur des **fixtures**, et c'est délibéré — un test dont le
résultat dépend d'artefacts CardAst régénérés n'est pas un test. Mais la contrepartie est un
angle mort exact : **les chiffres publiés dans ces documents ne sont contrôlés par rien**.
`kpi-board.md` ([KPI 24](kpi-board.md#kpi-24)) et `kpi-supply.md` ([KPI 13](kpi-supply.md#kpi-13))
racontent tous deux le même accident — un correctif de grammaire qui a déplacé une valeur
publiée sans qu'un seul test bouge.

`riftbound:deck-analyse:remeasure` ferme ce trou. Il relit les tableaux de ces documents,
recalcule chaque valeur sur le corpus **courant** et signale les écarts :

```bash
docker compose exec php php bin/console riftbound:deck-analyse:remeasure
docker compose exec php php bin/console riftbound:deck-analyse:remeasure --fail-on-drift
docker compose exec php php bin/console riftbound:deck-analyse:remeasure --coverage
docker compose exec php php bin/console riftbound:deck-analyse:remeasure --format=json --output=var/remeasure.json
```

Une valeur n'est mesurable que si son tableau porte une balise, juste au-dessus de lui :

```markdown
<!-- remeasure: tokenPressure | deck=0 | tokenCopies=1 | mightUplift=3 -->
```

`tokenPressure` est une propriété de `DeckAnalyseResult`, les autres paires associent un
chemin pointé dans ce payload à un **indice de colonne**. Trois conventions, apprises en
balisant les tableaux existants :

- une colonne peut viser un **autre** payload (`costCurve:mean=1`) — certains tableaux
  comparent délibérément deux KPI côte à côte, et les scinder abîmerait le document pour
  plaire à l'outil ;
- un `%` final (`powerShare%=3`) dit que la colonne imprime un pourcentage là où le payload
  porte une fraction ;
- une ligne **en italique** ne nomme aucun deck et est sautée (`*médiane du corpus*`). Le gras
  n'a pas ce sens : les tableaux s'en servent pour pointer un deck, qui reste un deck.

**La tolérance est la précision publiée, jamais une tolérance choisie ici.** Un tableau qui
imprime `+0,500` affirme trois décimales : comparer à six signalerait un écart que son lecteur
ne peut pas voir, comparer à deux en cacherait un qu'il verrait.

Ce que la commande **ne** voit pas, et il faut le savoir avant de s'y fier : elle vérifie ce
qui est publié, pas ce qui manque. Un tableau écrit sur 16 listes et jamais complété depuis
reste vert tant que ses 16 lignes sont exactes — c'est ainsi que le tableau du
[KPI 21](kpi-board.md#kpi-21) a gardé quatre decks de retard tout en étant juste. `--coverage`
donne l'autre moitié de l'honnêteté : combien de colonnes de corpus ne sont mesurées par
personne (aujourd'hui **47 sur 61**, sur 14 tableaux, le reste étant de la prose ou une somme
de deux champs).

**Ce ratio-là n'est vérifié par rien, et il se périme à chaque fois.** Il a été publié à
« 47 sur 61 », mesuré à **67** le 2026-08-07, à **65** le lendemain, et de nouveau à **61** le
2026-08-09 : le numérateur n'a jamais bougé, le dénominateur trois fois. La cause est un piège
utile à connaître — **un titre qui contient le mot « corpus » fait entrer son tableau dans le
dénominateur**, quel que soit son contenu.

Les trois mouvements ont la même origine : **replier un journal de chantier**. Ceux des étapes 11,
10 et 6 portaient chacun des tableaux de prose dont le titre contenait le mot, et les supprimer les
a sortis du compte. Rien de mesurable n'a jamais été perdu — mais un chiffre publié a changé trois
fois sans qu'aucune commande n'ait à le dire : **`--coverage` mesure la documentation, et personne
ne mesure `--coverage`.**

C'est aussi pourquoi il vaut mieux le relire après tout repliage, et pourquoi le prochain journal
replié le déplacera encore. **Mesuré le 2026-08-26 : 47 sur 66, sur 16 tableaux** — le numérateur
toujours pas, le dénominateur une quatrième fois.

<a id="ce-que-la-remesure-ne-voit-pas"></a>
### La remesure et la ligne de base ne répondent PAS à la même question — mesuré deux fois (2026-08-26)

**Un KPI peut changer de valeur sur tout le corpus avec `deck-remeasure` à zéro écart**, et ce n'est
pas un défaut de la commande : elle relit **ce que ces documents publient**, donc un champ qu'aucun
tableau ne chiffre lui est invisible par construction. C'est la seconde moitié du « *elle vérifie ce
qui est publié, pas ce qui manque* » ci-dessus, et il a fallu deux tasks pour l'écrire.

Le cas est `combatModifiers.modifierCopies.byScope`, chiffré par **aucune** balise de remesure — la
section [`modifierCopies`](kpi-board.md#modifiercopies) est de la prose et un tableau d'exemples :

| | task-27 (2026-08-25) | task-34 (2026-08-26) |
|---|---|---|
| `deck-remeasure` | 429 valeurs, **0 écart** | 429 valeurs, **0 écart** |
| `resources/deck-baseline/riftbound.json` | **a bougé** (q3 5 → 6) | **a bougé** (2 distributions sur 708) |

**C'est la ligne de base qui a parlé les deux fois**, et c'est exactement ce pour quoi elle est
suivie dans git (`docs/DECK_ANALYSE.md#ligne-de-base`) : « *le seul garde contre un changement de
pipeline qui déplace une distribution en silence est que la régénération produise un diff* ». La
task-27 a même trouvé le défaut **par** ce diff, sans le chercher.

**Ce qu'il faut en retenir avant de conclure d'un `0 écart`** : les deux gardes se complètent et
aucun ne subsume l'autre. `deck-remeasure` couvre les valeurs **publiées** avec leur précision
publiée ; `app:deck:baseline` couvre **tout champ comparable**, sans rien publier. Un chantier de
KPI se relit donc avec les deux, et un `0 écart` seul ne dit pas qu'un KPI n'a pas bougé — il dit
qu'aucun nombre écrit dans ces documents n'a bougé.

- **180 tests dédiés** (13 + 7 + 106 + 15 + 31 + 8) : `HypergeometricTest` (dont le cas de
  référence 40 cartes / 3 copies / main de 4 ≈ 27,73 %), `DeckAnalyseServiceTest` (dispatch,
  versionnage, échec bruyant), `RiftboundDeckAnalyseTest` (un test par KPI, la borne d'usage
  et le snapshot de composition), `RiftboundRecursionProfilerTest` (lecture d'AST et
  matching), `RiftboundDrawablePopulationTest` ([la population piochable](roadmap.md#etape-0)),
  `RiftboundDocumentedValueReaderTest` (la lecture des balises de remesure). **Chaque valeur
  attendue est écrite à la main en coefficients binomiaux dans le commentaire du test** —
  asserter contre une valeur produite par le code ne prouverait que sa cohérence avec
  lui-même.
- Les KPI probabilistes sont testés sur des **fixtures AST contrôlées**
  (`tests/Plugin/Riftbound/Fixtures/CardAst/`) et non sur le corpus réel, pour que le
  résultat ne dépende pas de l'état des artefacts générés. **Ces fixtures doivent avoir la
  forme des vrais artefacts** : celle de la carte Flow modélisait le mot-clé en
  `keyword_grant`, une forme que le pipeline ne produit nulle part, et faisait donc passer
  au vert un chemin que le corpus réel n'empruntait pas — le même angle mort que celui
  décrit en [« État des données »](usage-bound.md#flow). Elle est alignée sur `alternate_play_cost`, et une fixture d'octroi
  (`grantedKeywordId`) vérifie en négatif que donner Flow à une autre carte n'est pas
  l'avoir.
- Un test fait exception et vise
  volontairement les **vrais** artefacts : celui qui fige les 9 cartes de récursion ([« État des données »](usage-bound.md#flow)).
  Il ne se contente plus de les énumérer — il **balaie tout le corpus** par le profileur et
  compare la liste complète. L'énumération seule est un garde-fou à sens unique : elle
  détecte une carte qui disparaît, jamais une qui apparaît, et c'est exactement ce qui
  s'est produit à l'arrivée de Vendetta ([« État des données »](usage-bound.md#flow)).
- `doctrine:schema:validate` : base en phase avec le mapping ⇒ la migration écrite à la
  main est correcte, `make db-diff` ne produirait rien.
- Les 22 listes ont été analysées sans erreur, et **aucune ne s'épuise aux paramètres par
  défaut** (KPI 12) : la borne de validité couvre toute la fenêtre partout, ce qui est la
  vérification que ce KPI ne se déclenche pas tout seul. Il ne bouge qu'en lui donnant le
  profil de pioche d'un deck qui creuse ([les boucles de ressources](limits.md#boucles-de-ressources)).
- **Le KPI 11 est le premier à vraiment séparer les decks du corpus.** Là où
  `requiredCopies` donne le même chiffre partout et `medianTurn` le même T4, `keepable`
  s'étale de 0,50 à 0,98 sur les 22 listes :

  <!-- remeasure: openingHandKeep | deck=0 | playableCopies=1 | keepable=2 | gain.2=3 -->
  | Deck | Copies payables au T1 | `keepable` | Gain d'un mulligan de 2 |
  |---|---|---|---|
  | Lux Infinite Combo | 24,00 | **0,9834** | +0,0151 |
  | Best Of Ivern Rqutrecht | 22,59 | 0,9737 | +0,0228 |
  | Annie Proving Grounds | 19,00 | 0,9411 | +0,0470 |
  | Shen Champion Deck | 18,86 | 0,9375 | +0,0489 |
  | Viktor Champion Deck | 17,41 | 0,9127 | +0,0633 |
  | Fiora Champion Deck | 15,77 | 0,8861 | +0,0795 |
  | Rumble Champion Deck | 14,77 | 0,8652 | +0,0906 |
  | Zed Champion Deck | 14,55 | 0,8589 | +0,0932 |
  | Orn Power Nexus 9 Seals | 12,27 | 0,7781 | +0,1167 |
  | Lux Proving Grounds | 9,00 | 0,6668 | +0,1512 |
  | Garen Proving Grounds | 6,00 | **0,5025** | **+0,1580** |

  Les deux colonnes varient **en sens inverse**, ce qui est la vérification de bon sens du
  modèle : plus la courbe basse d'un deck est faible, plus le mulligan lui rapporte. Garen
  garde sa main une fois sur deux et gagne dix fois plus à mulligan que Lux Infinite Combo.

  > **Cinq de ces lignes étaient périmées, et c'est [la remesure](#remesure) qui l'a dit
  > (2026-08-04).** Shen était publié à 15,55 copies payables et sort à 18,86 ; Zed, Fiora et
  > Viktor étaient regroupés sur un `0,7866` qu'aucun des trois ne vaut plus. Toutes les
  > corrections vont dans le même sens et ont la même cause : le correctif
  > [« ne demande aucun Power » n'est pas « incolore »](#incolore) a rendu payables des
  > cartes qu'un `$power <= 0` écartait. Le tableau n'avait jamais été remesuré après, et
  > **rien ne pouvait le signaler** — les tests du KPI 11 portent sur une fixture, pas sur le
  > corpus. C'est précisément le trou que cette commande ferme.
- **`keepableWithChampion` égale `keepable` sur les 22 decks** : aucun Chosen Champion du
  corpus n'est payable avec 2 runes. Le champ n'est pas mort pour autant — c'est le même
  écart que le KPI 8 mesure à partir du tour où le champion devient abordable — mais au T1 il
  ne sauve personne, et le dire évite de croire que la Champion Zone rattrape une main morte
  dès le premier tour.
- **Le découpage en familles ([les décisions de conception](limits.md#decisions)) est un déplacement, pas une réécriture — et c'est la suite
  de tests qui le prouve.** Sur les 86 tests, seuls 2 ont bougé, tous deux à cause du
  changement de seuil ([le seuil de consistance](limits.md#seuil-de-consistance)) et non du déplacement ; les 84 autres, qui asservissent chaque
  nombre à un calcul écrit à la main, sont passés au vert sans être touchés.
- **La loi multivariée est vérifiée contre la loi marginale qu'elle généralise** : la somme
  des répartitions où un groupe donné apporte au moins 1 doit égaler `atLeast(..., 1)` sur
  ce groupe. Si les deux divergent un jour, c'est l'énumération jointe qui est fausse, pas
  la marginale — et c'est elle que le KPI 8 utilise.

**La suite est entièrement verte.** L'échec préexistant `OpenAiSchemaCompatibilityTest`,
signalé par ce document depuis sa création, a été **supprimé** (2026-08-02) : il vérifiait
que `CardAst.schema.json` respecte les contraintes des Structured Outputs d'OpenAI (ni
`const`, ni `oneOf`, `additionalProperties: false` partout). Plus rien n'envoie ce schéma à
un LLM — `OpenAiClient` n'a aucun appelant — et le `const` qu'il refusait est délibéré :
c'est ainsi que le schéma épingle le `kind` de chaque nœud. Le test contraignait donc la
conception du schéma au nom d'un consommateur qui n'existe plus.

<a id="permissions"></a>
## Ce que la vérification des KPI 20-22 a donné

Les trois KPI de mots-clés ont été mesurés sur les 16 decks importés
(`make db` puis lecture directe des payloads). Quatre résultats méritent d'être notés,
dont deux sont des vérifications *négatives* — celles qui prouvent qu'un mécanisme ne se
déclenche pas tout seul.

- **`astCoverage` sort à 156/156 sur les unités du corpus** ([KPI 21](kpi-board.md#kpi-21)).
  C'est la garantie que la sous-estimation structurelle du profileur — une carte sans AST lit
  comme sans mot-clé — ne joue nulle part ici. Le champ reste rapporté : le jour où un set
  arrive avant ses artefacts, le chiffre le dira au lieu de laisser croire à un deck sans
  Assault.
- **`offIdentityCopies` vaut 0 et `unusedDomains` est vide sur les 19 decks complets**
  ([KPI 22](kpi-permission.md#kpi-22)). Le corpus respecte donc intégralement 103.1.b et
  103.3.a.1, ce qui est la vérification que le test d'inclusion ne produit pas de faux
  positif. Un mécanisme de conformité qui signalerait quelque chose partout ne mesurerait que
  lui-même.
- **Le seul deck incomplet, `Yi Proving Grounds`, ressort à `runesInIdentity: 0` et
  `offIdentityCopies: 36`** — parce qu'il n'a **pas de Legend** : 4 lignes de sa liste ne
  correspondent à aucune carte importée, ce que `riftbound:decks:import` signale depuis
  toujours. Le KPI retrouve la lacune par un chemin entièrement indépendant, sans lire le
  rapport d'import. C'est le même genre de convergence que les trois KPI qui tombent d'accord
  sur Jayce ([KPI 18](kpi-board.md#kpi-18)).
- **Le KPI 20 sépare le corpus là où « en main » seul ne le séparait pas.** `Lux Proving
  Grounds` tient autant d'interaction qu'`Annie` (14 copies, 0,908 d'en avoir une au T1) et
  n'en paie que 0,345, son coût moyen étant de 4,36 runes ; `Zed` tombe à **0,000** payable au
  T1. Les deux lectures ne se contentent pas de différer d'un peu — elles changent le
  classement.

Un cas particulier vaut d'être écrit parce qu'il n'était pas cherché : **Zed est le seul deck
sans aucune copie `[Reaction]` et sans réponse payable au T1, et son Legend porte pourtant une
ability `[Action]` à coût nul disponible dès le tour 1.** Les deux KPI répondent sur le même
deck et aucun ne le voit seul — c'est précisément pour ça qu'ils sont dans la même famille
([`kpi-permission.md`](kpi-permission.md)).

<a id="effets"></a>
## Ce que la vérification des KPI 23-25 a donné

Les trois KPI d'effets ont été mesurés sur les 16 decks, en relisant les lignes
`deck_analyse` écrites par `app:deck:analyse` — donc en vérifiant le chemin de persistance
en même temps que le calcul.

**Le résultat le plus important est arrivé avant le code.** L'ensemble d'effets du
[KPI 23](kpi-board.md#kpi-23) devait contenir `banish`, qui a l'air d'être le retrait le plus
fort du jeu. Un dépouillement des 13 cartes concernées a montré qu'**une seule** retire un
corps adverse : les autres se bannissent elles-mêmes, creusent leur propre deck ou vident leur
propre trash. Aucun test unitaire ne l'aurait attrapé — l'arithmétique aurait été juste sur un
modèle faux, exactement comme pour `getConvertedCost()`. C'est la lecture du corpus qui l'a
évité, et c'est la troisième fois que cette méthode paie.

Ensuite, sur les nombres :

- **Vex ne joue que du `stun`** — 11 copies sur 6 cartes, pas un `kill` ni un `deal_damage`.
  Le KPI retrouve une signature d'archétype sans qu'on la lui donne.
- **Garen a 3 copies de réponse et 0 inconditionnelle**, seul deck du corpus dans ce cas : il
  *a l'air* d'avoir des réponses, aucune ne part en jouant la carte. C'est ce que la colonne
  `unconditionalCopies` existe pour montrer.
- **Lux Infinite Combo tient 1 copie de réponse sur 39** (0,026). Le deck combo ne prétend pas
  interagir et le chiffre le dit sans détour.
- **Le [KPI 24](kpi-board.md#kpi-24) contredit un diagnostic antérieur, et c'est le premier à
  le faire.** Trois KPI convergeaient pour dire que Jayce ne dispute pas les battlefields ;
  il fabrique en réalité **+35,7 % de Might** en tokens, dont 3 entrant prêts. Le diagnostic
  reste sévère, il était surestimé.
- `astCoverage` sort à **100 % sur les 16 decks**, donc rien n'est sous-compté faute
  d'artefact.
- **Les 16 decks sont légaux** ([KPI 25](kpi-permission.md#kpi-25)) : `bannedCopies` vaut 0
  partout, ce qui est la vérification négative que le contrôle ne se déclenche pas tout seul.

Un effet de bord vaut d'être noté : les analyses de version 1 portent `algorithm_version = 1.0`
et celles de version 2 `1.1`. La colonne fait exactement ce pour quoi elle a été ajoutée —
dire qu'un écart entre deux versions vient du code et non du deck — dès le premier lot qui la
suit.

<a id="kpi-26"></a>
## Le KPI 26 et la régression qu'il a fait sortir (2026-08-03)

Le [KPI 26](kpi-board.md#kpi-26) a été écrit **après** que le pipeline CardAst soit passé à
zéro sur ses neuf catégories de `report-gaps`. La repasse des 16 decks sur les artefacts
enrichis est ce qui a produit les deux résultats ci-dessous, et l'ordre compte : le second
n'aurait été trouvé par aucun test.

**Ce que l'enrichissement de l'AST a déplacé : exactement une valeur sur 16 decks.** Un
`diff` colonne par colonne entre l'analyse d'avant (v1, 2026-08-02) et celle d'après montre
neuf charges utiles dérivées de l'AST identiques partout — `max_uses`, `combo_probabilities`,
`interaction_speed`, `combat_modifiers`, `legend_profile`, `removal_density`,
`token_pressure`, `board_pressure` — et **un seul écart** : le `draw_potential` de Vi, passé
de 2 à 4. C'était une régression, pas un gain : « draw 1 for each battlefield you or allies
control » était compté pour 1 depuis que la clause avait cessé d'être perdue
([KPI 13](kpi-supply.md#kpi-13)). Corrigé, mesuré, et figé par un test qui balaie le corpus
entier pour les trois cartes concernées.

La leçon est celle du KPI 24 une deuxième fois, dans l'autre sens : **un KPI dérivé de l'AST ne
vaut que ce que vaut l'AST, et un AST qui s'améliore peut casser une valeur juste**. Un garde-fou
écrit contre un défaut du pipeline devient inerte le jour où le défaut disparaît — sans erreur,
sans test rouge, sans trace dans le diff.

**Ce que le KPI 26 a trouvé sur le corpus**, en relisant les lignes `deck_analyse` écrites par
`app:deck:analyse` :

- **5 decks sur 16 ont une source de points, et les quatre natures possibles sont
  représentées** : une carte de main deck hors battlefield (`Renata Glasc` chez Lux Infinite
  Combo), un Chosen Champion garanti (Shen), une source symétrique (`The Arena's Greatest`
  chez Annie) et deux victoires sèches (`The Grand Plaza` chez Garen et Viktor). Un KPI
  uniformément nul sur le corpus n'aurait vérifié que lui-même ;
- **`battlefieldPoints` vaut 0 partout**, et c'est un vrai zéro : aucun deck du corpus ne joue
  de battlefield marquant pour son seul contrôleur. Le chemin pondéré au tiers est donc
  vérifié sur fixture (2 copies sur 3 fournies ⇒ 2/3 de point), pas sur le corpus ;
- **`source` a écarté une carte que le repérage comptait** : `Draven, Audacious` porte deux
  nœuds `gain_point` dont l'un fait marquer un **adversaire choisi**. Le compter aurait été une
  erreur de signe, la même que `banish` pour le KPI 23 — et c'est la quatrième fois que le
  dépouillement du corpus attrape ce genre de faux ami avant le code.

**Un troisième défaut est sorti de la relecture, et il ne venait ni de l'AST ni du KPI 26 :
le main deck peut ajouter un battlefield.** `Baron Nashor` met le token `Baron Pit` sur le
plateau (3 impressions), `Green Father` remplace le battlefield qu'on vient de scorer par un
token `Brush` (3 impressions). Deux KPI répondaient à côté :

- le [KPI 24](kpi-board.md#kpi-24) comptait le `Baron Pit` comme un **corps**, la marche des
  tokens ne lisant pas le type. Un battlefield est un endroit où se tenir, pas quelque chose
  qui s'y tient ;
- le [KPI 19](kpi-board.md#kpi-19) donnait `inPlay` depuis le paramètre `battlefieldsInPlay`,
  comme si le nombre de surfaces était fixé au setup — alors qu'une surface de plus vaut un
  point de plus par tour (469.2), et que `certain` promettait une ability connue à un deck
  capable de l'échanger en cours de partie.

Les deux correctifs ont été écrits **sans deck pour les déclencher** : les 16 decks d'alors
ne jouaient aucune des six cartes, donc aucune valeur stockée n'était fausse — et c'est
exactement pourquoi rien ne l'avait signalé. Ils sont vérifiés sur fixtures (`ogn-021-298`,
`ogn-022-298`), et le corpus est figé par un balayage qui échouera le jour où une septième
carte touchera aux battlefields.

**Un 17ᵉ deck a été importé juste après, construit autour de la carte** (`Baron Do Mf Things`,
2 `Baron Nashor`), et il transforme le préventif en mesuré :

- [KPI 19](kpi-board.md#kpi-19) : `maxInPlay: 3` contre `inPlay: 2`, `tokenBattlefields: 2`.
  Seul deck du corpus pouvant marquer sur une troisième surface ;
- [KPI 24](kpi-board.md#kpi-24) : l'ancienne marche des tokens donnait `tokenCards: 1,
  tokenCopies: 2` sur ce deck — deux corps imaginaires. Il sort à **0**, ce qui est vrai : ses
  75 de Might imprimé n'ont aucun renfort en tokens ;
- [KPI 26](kpi-board.md#kpi-26) sort à zéro sur ce deck, et c'est le partage voulu : sa route
  alternative est une **surface de plus**, pas un `gain_point`. Les deux KPI se lisent ensemble.

**Une 19ᵉ liste a trouvé le défaut suivant, et c'est le même** (`Best Of Ivern Rqutrecht`,
2026-08-03). Le KPI 19 corrigé la veille ne balayait que le **main deck** : `Green Father` est
un Champion Legend, jamais pioché, qui échange le battlefield qu'il vient de scorer — le KPI
répondait `replacementBattlefields: 0` sur un deck construit autour de lui. Corrigé en lisant
les quatre sections, comme le [KPI 26](kpi-board.md#kpi-26) le faisait déjà, et le champ
`guaranteedMaker` sépare désormais « une copie sur quarante » de « toujours sur la table ».

C'est la **troisième fois en deux jours** qu'un KPI se trompe de population, et les trois fois
c'est un deck importé qui l'a dit, jamais un test : la fixture vérifie le calcul, elle ne
vérifie pas qu'on regarde au bon endroit. Le corpus est l'instrument de cette question-là.

**La 20ᵉ liste a fermé le dernier champ nul et ouvert une quatrième correction**
(`Orn Power Nexus 9 Seals`). `battlefieldPoints` était resté à 0 sur tout le corpus faute d'un
deck jouant un battlefield qui marque pour son seul contrôleur ; il sort à **0,333** — le poids
d'un tiers de la 485.5 appliqué à un point, exactement ce que le champ promettait.

Ce deck a aussi montré ce que le KPI taisait : `Power Nexus` marque « when you hold here » dans
les **mêmes mots** qu'`Ahri, Alluring`, que ce deck joue aussi en 3 exemplaires — sauf qu'il
exige 4 Power à chaque fois. Les deux sortaient `points: 1, kind: triggered`, indiscernables.
Le nœud `cost_gated` de l'AST portait la différence depuis le début ; `paidCards` la lit
désormais, et compte 4 sources payantes sur les 24 du corpus.

**Quatre decks importés, quatre défauts trouvés**, dont trois qu'aucun test ne pouvait voir
parce qu'ils portaient sur la population lue ou sur une distinction non faite, jamais sur une
arithmétique fausse.

Les invariants du corpus tiennent à 22 listes : aucune ne s'épuise dans la fenêtre, toutes
sont légales, `astCoverage` reste à 100 %, et les 18 apportent bien 3 battlefields.

<a id="non-borne"></a>
## Le dernier mode de `maxUses`, observé en vrai (2026-08-03)

Le chemin `maxUses => null` était le seul mode d'un KPI à n'exister qu'en fixture — la même
situation que Flow avant les decks Vendetta. Une 18ᵉ liste (`Endless Jinx`) l'exerce, et de la
façon la plus franche : **16 cartes distinctes, 16 bornes nulles**. Trois `Endless Riches`
suffisent, la permission « you may play cards from your trash » n'ayant ni filtre ni compte ;
elle ne borne pas une carte, elle dé-borne la liste. `Super Mega Death Rocket!` y ajoute le
second axe (`selfLooping: true`, `selfReplayable: false` — ce n'est pas Flow, que la 829.1.b
bannit justement).

Ce que ça laisse ouvert : le Rocket **sans** la permission générale. Ici tout est déjà non
borné, donc sa boucle propre est mesurée mais masquée ; un deck qui le jouerait seul isolerait
le second axe, comme Shen/Zed avaient isolé Flow de la récursion.

<a id="kpi-27"></a>
## La monnaie que rien ne mesurait (2026-08-03)

La 20ᵉ liste (`Orn Power Nexus 9 Seals`) tient **9 Seals et 3 Honeyfruit**. Chacune s'épuise
pour une ressource, chaque tour. L'analyse lui répondait `runesInPlay: 6` au tour 3 — le même
chiffre qu'à un deck n'en tenant aucune.

**L'asymétrie était structurelle, pas un oubli local.** Le côté pioche était traité deux fois :
un paramètre d'appelant (`extraDrawsByTurn`) et une mesure dérivée (le KPI 13). Le côté runes
n'avait **ni l'un ni l'autre** — `runesPerTurn` était un taux fixe, et `add_resource`, porté par
**42 cartes du corpus**, ne figurait dans aucun des 8 identifiants d'effet que la couche lisait.
Onze des vingt listes en tiennent au moins une copie, donc onze analyses sous-estimaient
silencieusement ce que leur deck peut payer.

Les deux manques sont comblés symétriquement : `extraRunesByTurn` et le
[KPI 27](kpi-supply.md#kpi-27). Deux choses ont dû être tranchées sur les règles plutôt que par
analogie :

- **le paramètre est un taux, pas un cumul.** `extraDrawsByTurn` s'accumule parce que les cartes
  vues s'accumulent ; le Rune Pool, lui, se vide au début de chaque Main Phase et l'inutilisé
  est perdu (167, 167.1). Copier la forme de son jumeau aurait été le piège ;
- **il ne passe pas sous le plafond du rune deck.** La 315.3.b.1 plafonne le *channel* à ce que
  le Rune Deck contient encore ; une ressource **ajoutée** ne traverse jamais cette pile (166.1),
  donc elle s'empile par-dessus les 12.

**Et le KPI a trouvé un défaut d'AST en s'exécutant.** `Lux, Crownguard` écrit sa restriction
« only to play spells » de deux façons selon l'impression, et la grammaire en produit deux
formes : une `useRestriction` sur l'ability, ou un modificateur `restrict_permission` posé à
côté de l'effet. Ne lire que la première créditait les **trois decks Lux** d'Energy libre :

| Deck | avant | après |
|---|---|---|
| Lux Proving Grounds | 4 libres | **0 libre, 4 fléchées** |
| Lux Infinite 1 | 5 libres | **3 libres, 2 fléchées** |
| Lux Infinite Combo | 2 libres | **0 libre, 2 fléchées** |

Ces decks n'ont donc pas de rampe générale : leur moteur ne paie **que des sorts**, ce qui est
exactement cohérent avec les boucles décrites dans [`limits.md`](limits.md#boucles-de-ressources)
et qu'une lecture naïve aurait pris pour de l'accélération universelle.

Dernier point, et c'est ce qui a fixé la granularité : la restriction se lit **par capacité**.
`Platewyrm Egg` porte aussi une `useRestriction`, mais sur son ability Empower ; une lecture par
carte aurait déclaré sa rune fléchée alors que rien ne la flèche. Le compte passe de 13 à 12,
et les 12 sont les bons.

<a id="incolore"></a>
## « Ne demande aucun Power » n'est pas « incolore » (2026-08-03)

Signalé depuis **la vue**, pas depuis les chiffres : la barre de couleurs d'un deck affichait
un segment `colorless` massif. Le payload stocké du [KPI 15](kpi-resources.md#kpi-15) était
pourtant propre — `byDomain` ne portait que les vraies couleurs — et la faute était dans un
compteur voisin, `colourlessCopies`, dont la condition était :

```php
if ($domains === [] || $power <= 0) { $colourless += $entry['quantity']; }
```

Le `|| $power <= 0` classait comme incolore **toute carte ne coûtant que de l'Energy**. Mesuré
sur le corpus avant correction :

| Deck | « incolores » | dont réellement sans domaine |
|---|---|---|
| Lee Sin Champion Deck | 33 / 39 | **0** |
| Zed Champion Deck | 32 / 39 | **0** |
| Garen, Annie | 31 / 39 | **0** |

`Honeyfruit` est Calm, `World Atlas` est Mind, `Consult the Past` est Mind — toutes rangées
sous une teinte qu'elles n'ont pas. Après correction, `colourlessCopies` vaut **0 sur les
21 decks**, et c'est la valeur juste : une requête sur le corpus le confirme, **aucune carte de
deck n'est sans domaine**, et les 78 cartes incolores du jeu sont 66 battlefields, 10 tokens
(`Bird`, `Recruit`, `Gold`) et 2 marqueurs (`Buff`, `XP Tracker`) — dont aucun n'est jamais
pioché.

La lecture que ce compteur croyait faire existait déjà, correctement nommée, à un KPI de là :
`zeroPowerCopies` du [KPI 17](kpi-resources.md#kpi-17), qui donne exactement les 33, 32, 31 du
tableau ci-dessus. Le défaut n'était donc pas un manque mais un **doublon mal nommé**.

Deux choses valent d'être notées :

- **c'est la vue qui a trouvé le bug, pas le corpus.** Les cinq défauts précédents venaient de
  decks importés ; celui-ci n'apparaît qu'une fois les nombres *dessinés*. Une barre empilée
  rend absurde ce qu'une colonne JSON rend seulement inexact ;
- **le compteur est conservé à zéro plutôt que supprimé.** Zéro est la réponse, et un champ
  absent ne la dirait pas — la même règle que les six sections toujours clefées du KPI 25.


## Le versionnage, vérifié en base

Les tests unitaires couvrent l'ajout, le remplacement et le premier `--replace` sur un deck
sans historique. Le comportement a aussi été rejoué sur la vraie base, parce que le
numérotage `max + 1` et la contrainte d'unicité ne s'observent qu'en SQL :

| Commande | Résultat en base |
|---|---|
| `app:deck:analyse --deck="Shen Champion Deck"` | v1 |
| la même, relancée | v2 — la v1 est intacte |
| `… --replace --on-the-draw` | **toujours v2**, `parameters.onThePlay` passé à `false` |

`doctrine:schema:validate` a d'ailleurs trouvé une erreur que la migration écrite à la main
avait : passer de `OneToOne` à `ManyToOne` ne supprime pas seulement l'index unique sur
`deck_id`, il faut aussi **créer l'index simple** que Doctrine attend sur une colonne de
jointure. La migration remplaçait l'un sans créer l'autre, et seul `schema:validate` le
disait — les tests passaient, la commande tournait.

<a id="bugs-trouves"></a>
## Quatre défauts trouvés par la vérification sur données réelles

Les tests unitaires passaient dans les quatre cas — ils vérifiaient une arithmétique correcte
sur un modèle faux. Ce sont le passage sur le vrai corpus et **deux relectures des règles par
le propriétaire du projet** qui les ont révélés.

0. **Le coût d'une carte était lu `énergie + power` au lieu de `max(énergie, power)`** —
   l'erreur la plus coûteuse de cette couche, présente depuis `getConvertedCost()` et
   propagée dans **cinq KPI** (8, 10, 11, 14, 16). Recycler une rune pour du Power n'est pas
   l'épuiser : les mêmes runes paient les deux moitiés du coût
   ([le coût en runes](kpi-resources.md#cout-en-runes)). Conséquences mesurées : le sommet du
   corpus passe d'un fantôme à 16 à un réel à 12, plus aucune carte n'est structurellement
   impayable (`beyondRuneDeck` tombe de 3 cartes à 0), et `affordable` avance d'un tour sur
   toutes les cartes qui portent du Power.

   **Ce que ça dit de la méthode** : aucun test, aucune mesure de corpus et aucune relecture
   de code ne l'aurait attrapé, parce que tout était cohérent avec la définition posée au
   départ. Seule la confrontation à la règle elle-même — 164.2.b n'a pas de symbole `[E]`,
   et 414.1.b n'interdit que d'épuiser deux fois — pouvait le faire. Les KPI dérivés d'une
   règle doivent citer la règle **et** son mécanisme, pas seulement son numéro : le docblock
   fautif citait bien « 164.2 » tout en en tirant la mauvaise conclusion.

3. **Le KPI 16 était, dans sa première version, `costCurve.mean` déguisé.** Il comparait les
   runes cumulées au coût cumulé tiré ; or la demande vaut `moyenne × cardsSeen(T)` et le
   budget ne dépend pas du deck, donc le classement des 16 decks se reproduisait **à partir
   des seules moyennes, sans le corpus**. Trouvé en rejouant le classement dans un script de
   trois lignes, pas en relisant le code — un KPI redondant passe tous les tests unitaires.
   Refait sur la queue de la distribution ([`kpi-resources.md#kpi-16`](kpi-resources.md#kpi-16)),
   où Viktor (moyenne la plus basse du corpus) déverrouille deux tours après Shen.

1. **KPI 6 sous-estimait les combos d'un facteur 3 à 10** en tirant au sort le champion
   alors qu'il est en Champion Zone. Au T1, Fiora est passée de 0,3843 à 0,7937 ; Jinx de
   0,0373 à 0,3452.
2. **KPI 8 ignorait le coup garanti du champion.** Il ne mesurait que la main.

