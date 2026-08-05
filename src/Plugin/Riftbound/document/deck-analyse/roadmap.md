# Feuille de route de l'analyse de deck

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`KPI_INDEX.md`](KPI_INDEX.md) pour les 27 KPI,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Dix étapes. **L'état de chaque étape est tenu à jour ici** — c'est le seul endroit du dossier
qui dit ce qui n'existe pas encore, tous les autres décrivant ce qui existe.

Les étapes 0 à 6 viennent du prompt d'origine. **Les étapes 7 à 9 n'en viennent pas** : elles
sont nées d'une mesure, comme le sera toute étape ajoutée ensuite, et chacune porte la trace de
ce qui l'a révélée. Les deux dernières viennent de la même passe carte par carte sur les 33
decks, celle qui cherchait ce qui avait échappé à l'analyse comme les mots-clés octroyés y
avaient échappé.

Trois interdits gouvernent toutes les étapes, et viennent de `docs/PROJECT_GUIDELINES.md` :

1. **Dériver, jamais inventer** — aucune constante, aucune échelle qui ne soit adossée à un
   numéro de règle ou à une mesure sur le corpus ;
2. **Rapporter, jamais appliquer** — un deck illégal s'analyse comme un autre
   ([KPI 22](kpi-permission.md#kpi-22), [25](kpi-permission.md#kpi-25)) ;
3. **Ne jamais sommer deux monnaies** — Energy et Power, taux par tour et total unique, Might
   et réordonnancement de dégâts, points et victoire par condition de plateau.

| Étape | Objet | État |
|---|---|---|
| [0](#etape-0) | Dette de cohérence : population piochable, remesure, garde paramétré | **livrée** (2026-08-04) |
| [1](#etape-1) | Légalité structurelle en checklist, table `card_legality` | **livrée** (2026-08-04) |
| [2](#etape-2) | Seuils **mesurés** sur le corpus (`corpusBaseline`) | **livrée** (2026-08-04) |
| [3](#etape-3) | Synergies dérivées de l'AST plutôt que déclarées | **livrée** (2026-08-04) |
| [4](#etape-4) | Archétype comme prior déclaré, jamais comme verdict | débloquée par l'étape 2 |
| [5](#etape-5) | Fenêtre d'analyse paramétrable au-delà de T1–T6 | à faire |
| [6](#etape-6) | Simulation : mains, mulligan, puis parties | à faire |
| [7](#etape-7) | Les **piles** que chaque KPI lit — et le garde qui rend l'oubli visible | **KPI corrigés**, garde à écrire |
| [8](#etape-8) | Le Might qu'aucune carte n'imprime — 32 decks sur 33 | **livrée** (2026-08-05) |
| [9](#etape-9) | La `condition` absente des 204 nœuds de modification de Might | à faire — chantier de **grammaire** |

<a id="etape-0"></a>
## Étape 0 — dette de cohérence — **livrée**

Trois contrôles, aucune fonctionnalité. Tous protègent des chiffres déjà publiés.

### 0.1 La population piochable a un point unique, et il vaut 39

**Vérifié, et le défaut soupçonné n'était pas dans le code.** Le point unique existe :
`RiftboundDeckComposition::$mainDeckSize`, alimenté par le compteur de la seule section
`maindeck` du builder, puis porté par `RiftboundAnalysisWindow`. L'exclusion du Chosen
Champion (103.2.a.1) y est **structurelle** — la carte est dans sa propre section de la deck
list — et non soustraite quelque part, donc il n'y a pas de « moins un » à oublier. Les 20
listes du corpus donnent bien 39.

L'indice signalé était en revanche réel, et c'était la **documentation** :
[`usage-bound.md`](usage-bound.md#burn) annonçait `inHand` 0,3376 et `accessible` 0,6302 pour
un 3-of au T1, c'est-à-dire la bonne formule calculée sur 40, dans un paragraphe qui écrit
`D / 39` trois fois. Les valeurs mesurées sont **0,3452** et **0,6415**. Le code n'a jamais eu
ce défaut : `accessible` tire de `$window->mainDeckSize` comme tout le reste.

### 0.2 Une commande remesure ce que les documents publient

`riftbound:deck-analyse:remeasure` (`make deck-remeasure`) relit les tableaux de ce dossier,
recalcule chaque valeur sur le corpus courant et signale les écarts. Le format des balises,
les trois conventions de lecture et la tolérance sont décrits dans
[`verification.md`](verification.md#remesure).

**Ce que la première exécution a trouvé**, et qu'aucun test ne pouvait voir :

| Écart | Où | Cause |
|---|---|---|
| `Lux Proving Grounds` publié à `attackUplift` 0,000, mesuré à 0,038 | [KPI 21](kpi-board.md#kpi-21) | ligne « tout à zéro » jamais revérifiée |
| 5 lignes du tableau `keepable` périmées (Shen 15,55 → 18,86 ; Zed, Fiora et Viktor regroupés à tort) | [`verification.md`](verification.md#remesure) | le correctif [« ne demande aucun Power »](verification.md#incolore) a rendu des cartes payables |
| « une seule liste sur 16 a les deux uplifts non nuls » | [KPI 21](kpi-board.md#kpi-21) | affirmation de corpus défaite par 4 listes importées depuis |
| « 5 Legends sur 16 portent une ability activée » | [KPI 20](kpi-permission.md#kpi-20) | idem : 7 sur 20 |
| `Zed` publié à 3,26 de coût moyen | [KPI 14](kpi-draw.md#kpi-14) | trois decks compressés sur une cellule `3,26 / 3,28` |

Tous corrigés. Le corpus est à **375 valeurs mesurées, 0 écart**, pour **47 colonnes de
corpus sur 61** — les 14 restantes sont de la prose (« `stun` seul, sur 6 cartes ») ou des
sommes de deux champs, et ne sont pas mesurables en l'état.

**Limite connue, et elle est structurelle** : la commande vérifie ce qui est publié, pas ce
qui manque. Un tableau écrit sur 16 listes et jamais complété reste vert tant que ses 16
lignes sont exactes — c'est exactement ce qui s'était produit pour le KPI 21. Le corpus est
passé de 16 à 22 listes, et **plusieurs tableaux ne listent encore qu'un sous-ensemble** ;
compléter chacun n'était pas dans le périmètre de cette étape.

### 0.3 Un garde paramétré, pas un test par KPI

`RiftboundDrawablePopulationTest` découvre les familles en **balayant `src/Plugin/Riftbound/Kpi/`**,
découvre leurs méthodes publiques par réflexion, et observe la population que chaque appel
hypergéométrique échantillonne à travers un `Hypergeometric` enregistreur. Toute population
doit appartenir à `{39, 39 − 4, 12}` : le main deck, ce qu'il en reste après la main de
départ (le mulligan de 118.1.a), et le rune deck.

Un 28ᵉ KPI est couvert **dès que son fichier existe**, sans que personne ait à l'ajouter à une
liste — le mode d'échec qu'une énumération figée ne couvre pas, et le même raisonnement que
`RiftboundRecursionProfilerTest`. Vérifié par mutation : rendre `mainDeckSize` égal à 40 fait
échouer 15 des 31 cas.

Deux choses que ce garde ne fait pas, écrites ici pour qu'on ne s'y fie pas trop : il ne voit
pas un KPI qui calculerait une probabilité **sans** passer par `Hypergeometric`, et il ne
teste pas la valeur des probabilités — c'est le travail de `RiftboundDeckAnalyseTest`, dont
chaque attendu est écrit à la main en coefficients binomiaux.

<a id="etape-1"></a>
## Étape 1 — légalité structurelle, en checklist ancrée sur les règles — **livrée**

Onze contraintes, chacune portant son numéro de règle, sur le modèle de `docs/getdesign.md`
§12.3 : `{ subject, status, rule, actual, expected, label, cardIds }` avec
`status ∈ {pass, fail, open}`.

| Contrainte | Règle | `subject` |
|---|---|---|
| 1 Champion Legend | 103.1 | `legend` |
| Main deck ≥ 40, **Chosen Champion compris** | 103.2 | `mainDeck` |
| Rune deck = 12 | 103.3.a | `runeDeck` |
| 3 Battlefields (mode Duel) | 485.4.a | `battlefields` |
| Identité de domaine | 103.1.b | `domainIdentity` |
| ≤ 3 exemplaires par **nom**, Chosen Champion inclus, **sauf dispense de la carte** | 103.2.b, 103.2.b.1, **002** | `copyLimit` |
| ≤ 3 cartes Signature **au total** | 103.2.d | `signatureCards` |
| `Unique` : un seul exemplaire | 825 | `uniqueNames` |
| Battlefields de noms distincts | 103.4.c | `battlefieldNames` |
| Cartes interdites dans le format | 103.2.e | `bannedCards` |
| Taille du sideboard | *aucune* | `sideboard` → **`open`** |

**Trois numéros du prompt d'origine étaient faux et ont été corrigés contre le règlement** :
les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en **103.2** et
**103.3.a**. Et 103.2.b.1 n'est pas une *exception* pour le Chosen Champion : il dit
l'inverse, que la copie mise de côté **compte** dans les trois (« a deck could include
Volibear as its Chosen Champion and still include 2 more copies »).

- `open` n'est **pas** une sévérité : c'est une contrainte qu'aucun numéro ne fixe. Le
  sideboard est le seul cas, et pour une raison vérifiée deux fois — le mot n'apparaît
  **nulle part** dans les 2 484 lignes du règlement de base. Son `expected` est `null`, ce qui
  est la forme même du statut : il n'y a rien à comparer.
- Pas de champ `severity`, nulle part.
- `deckLegal` est **dérivé** (`aucun fail`) et ne bloque rien : les 27 KPI sont déjà calculés
  quand il devient connu, dans cet ordre délibérément.

### Ce qui a changé, et pourquoi

Le service `RiftboundDeckLegality` existait déjà pour le deck builder. Ce que l'étape ajoute
n'est pas une checklist de plus — c'est **la suppression des secondes réponses** :

- **La checklist entre dans l'analyse.** `DeckAnalyseResult::$legality` portait les seules
  copies interdites du KPI 25 ; elle porte maintenant les onze lignes, calculées sur la
  composition **post-sideboard** que les autres KPI mesurent. Le service a deux entrées et une
  seule implémentation — deux réponses à « ce deck est-il légal » auraient fini par se
  contredire.
- **L'identité de domaine n'a plus qu'une implémentation.** Le KPI 22 recalculait ce que
  `RiftboundDomainIdentity` savait déjà, et les deux avaient **déjà divergé** : la première
  exempte le domaine `colorless` (163.1.a), la copie du KPI ne le faisait pas. Aucun deck du
  corpus ne joue l'une des 78 cartes concernées, donc l'écart ne valait rien aujourd'hui et
  aurait été une fausse réponse au premier deck qui en jouerait une.
- **La banlist est résolue une fois** et passée au KPI 25 plutôt que cherchée par lui : le KPI
  reste fonction pure de ce qu'on lui donne, et un seul endroit décide quel format répond.

### `card_legality`, et la sortie du booléen

Table Core `(game, card, format, banned, reason)`, migration écrite à la main, lue par
`CardLegalityResolver`. 103.2.e est la règle qui la fonde : un deck est « subject to card
legality of the **Format** being played ».

Le repli sur `Card::$banned` porte sur **l'existence du format**, jamais sur un ensemble vide,
et c'est la seule décision difficile de la classe : « rien n'est interdit dans ce format » et
« ce format n'a jamais été saisi » rendent le même ensemble vide et disent le contraire l'un
de l'autre. Clefer sur le vide ferait qu'une base fraîche certifierait tout.

Seul l'état **banni** est modélisé. Une liste « restreinte » — une carte légale en moins
d'exemplaires que 103.2.b n'autorise — demanderait une règle qui fixe le nombre, et le
règlement n'en définit aucune.

La table est **saisie à la main et aucun importeur ne l'écrit**, comme `Card::$banned`. Un
test balaie tous les dossiers d'import de tous les plugins plutôt qu'un fichier nommé : un
second jeu apportera le sien.

### Ce que ça donne sur le corpus

21 listes sur 22 sortent **légales**. La seule qui échoue est `Yi Proving Grounds`, et son échec est
le contrôle de faux positif : il tient à ce que **4 lignes de sa liste ne correspondent à
aucune carte importée** (`Master Yi, Wuju Bladesman`, `Master Yi, Honed` ×2, `Master Yi,
Meditative`), ce que `riftbound:decks:import` signale depuis toujours. Le deck importé a donc
0 Legend et 36 cartes de main deck : `legend` et `mainDeck` échouent, et c'est exact.

**La liste est bonne, l'import est incomplet, et ce sont deux affirmations différentes.**
`RiftboundCorpusLegalityTest` balaie les 20 fichiers `.txt` et les trouve toutes conformes —
il ne dépend d'aucune base, parce que `make db-test` n'importe volontairement pas les decks.
Ce qu'une liste porte seule s'y vérifie ; ce qui demande la carte (identité, `Unique`,
banlist) est vérifié ailleurs, sur fixtures.

6 listes portent un sideboard : toutes sortent en `open`, aucune en `pass`.

<a id="golden-rule"></a>
### Le faux positif que la règle 002 a corrigé (2026-08-04)

**La checklist a déclaré illégale une liste légale en tournoi**, et c'est le mode d'échec le
plus coûteux qu'elle puisse avoir : elle fait corriger ce qui était juste. `vex_spiderlings`
joue **23 `Spiderling`** et sortait en violation de 103.2.b.

La carte porte sa propre dispense : « Your deck can have any number of cards named
Spiderling. » La règle qui l'autorise est la **002, la Golden Rule** — « Card text supersedes
rules text. Whenever a card fundamentally contradicts the rules, the card's indication is what
is true. » 103.2.b n'est donc **pas décidable depuis une liste seule** : il faut la carte.

Les noms dispensés sont **retirés du compte**, pas comptés puis pardonnés — la limite ne
s'applique pas à ce nom-là, elle n'est pas violée avec excuse. Et le libellé les nomme, parce
qu'une ligne verte à côté de 23 exemplaires est incompréhensible sans son motif :

```
✓ copyLimit  103.2.b  At most 3 copies per name — except Spiderling, unlimited by its own text (002)
```

**Deux lectures de la même chose coexistent, et c'est assumé sous condition.** Le CardAst
range déjà la clause dans son vocabulaire fermé (`permissionId: any_number_of_copies_in_deck`)
et reste l'index faisant autorité ; le service lit le **texte imprimé**, parce que les
artefacts sont gitignorés et qu'une checklist dont la justesse dépend d'un dossier généré
ferait revenir le faux positif en silence sur un clone frais.
`RiftboundUnlimitedCopiesTest` compare les **deux listes complètes** et rend la divergence
rouge. Une seule carte sur 1 180 est concernée aujourd'hui ; les 17 autres occurrences de
« any number of » du corpus parlent d'effets en jeu, aucune de construction.

<a id="etape-2"></a>
## Étape 2 — des seuils mesurés, jamais choisis — **livrée**

Une **ligne de base de corpus** versionnée et datée : par champ de KPI, les valeurs observées,
leurs cinq statistiques d'ordre, l'effectif, et la provenance de l'échantillon. Puis une lecture
d'un deck **relative** à cette distribution, jamais absolue. Tout est dans le Core — rien de ce
qui suit ne connaît une rune — et détaillé dans
[`docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md#ligne-de-base) pour la mécanique,
[`corpus-baseline.md`](corpus-baseline.md) pour ce que le corpus Riftbound a dit.

```bash
make deck-baseline                            # resources/deck-baseline/riftbound.json
make deck-position DECK="Zed Champion Deck"
```

### Ce qui est distribué, et pourquoi ce n'est pas « les 27 KPI »

**680 chemins** sur les 26 747 champs numériques bruts d'une analyse. Les 26 067 écartés ne
sont pas des champs : `cards` et `parameters` ne sont pas des KPI, une clef qui **nomme une
carte** ne pose pas la même question à deux decks, une **position dans une liste** décrit une
autre contrainte dès qu'on en insère une, et ce qui n'est ni nombre ni `null` n'a pas de
quantile. C'est un filtre et non un registre écrit à la main, pour la raison qui a déjà décidé
du lecteur de valeurs documentées : un registre serait une seconde copie, et une seconde copie
dérive.

### Trois règles, et ce qu'elles ont coûté

1. **Le seuil est une donnée, pas du code.** Un fichier JSON suivi dans git, régénéré par
   commande, portant sa date, son `schemaVersion`, son `algorithmVersion` et la liste nommée
   des decks mesurés. Il est suivi et non jeté dans `var/` **parce que le diff est le garde** :
   une distribution qui bouge sans qu'un deck soit ajouté signale un KPI qui a changé de
   réponse — le silence que l'[étape 0.2](#etape-0) attrape un étage plus haut.
2. **Un percentile est un fait, pas un jugement.** La sortie est un rang et son dénominateur.
   Aucun champ `severity`, `status`, couleur ou note nulle part, et
   `CorpusPositionReaderTest` vérifie cette **absence** — c'est le test qui protège la doctrine,
   parce que le premier `severity` qu'on ajoutera paraîtra utile.
3. **L'effectif est publié avec le seuil**, par chemin et non par corpus : un champ absent de
   six decks a un effectif de 14, et compter les six manquants comme 0 publierait une médiane
   fausse. La provenance de l'échantillon est dans le **fichier**, pas seulement ici.

Les quantiles sont pris au **rang le plus proche** — chaque `q1`, `median`, `q3` publié est une
valeur qu'un deck a produite. Les valeurs brutes sont stockées à côté du résumé, sans quoi
« 18ᵉ sur 20 » ne serait pas dérivable de cinq nombres.

### Une position ne se stocke pas

Elle se calcule à la **lecture**, d'une analyse et du fichier. La stocker aurait recopié la
ligne de base dans chaque ligne de `deck_analyse` et figé des rangs contre un corpus disparu à
la régénération suivante. C'est un écart assumé au prompt d'origine, qui demandait un
branchement dans les paramètres d'analyse : le prompt prévient lui-même qu'une consigne
contredisant les trois interdits est la consigne qui a tort. Conséquence à assumer : **aucun
rang n'est interrogeable en SQL**.

### Ce que la ligne de base a trouvé

- **205 champs sur 669 sont plats** (`min == max`) : presque un tiers de ce qu'on mesure ne
  distingue aucun deck. C'est la moitié utile de la mesure — elle dit où il n'y a rien à colorer.
- Le [KPI 5](kpi-draw.md#kpi-5) est **entièrement plat** : `requiredCopies` vaut 3 (le maximum
  légal) sur les vingt-deux decks du T4 au T6, et `null` avant — le seuil de consistance de 0,5
  n'est atteignable par aucun nombre de copies avant le T4.
- **Une affirmation publiée est tombée** : `attritionPressure` était annoncée à un maximum de
  0,423, mesurée à **0,577** (`Orn Power Nexus 9 Seals`, premier du corpus sur six des sept
  champs du [KPI 17](kpi-resources.md#kpi-17)). Le tableau qui portait la phrase ne listait que
  7 des 20 listes, donc `make deck-remeasure` restait vert : il vérifie ce qui est publié, pas
  ce qui manque. C'est le trou que cette étape ferme.
- **`bestRatio` plafonne toujours à 1,50** sur 22 listes comme sur 16
  ([KPI 18](kpi-board.md#kpi-18)) — la constante tient.
- **Le premier diff de régénération a servi** : au passage de 20 à 22 listes, 7 champs plats
  sont devenus discriminants et 107 étendues se sont élargies, sans qu'un seul chemin
  apparaisse ou disparaisse — voir [`corpus-baseline.md`](corpus-baseline.md#passage-22).

### Ce qui n'est pas livré

La lecture n'est **pas branchée dans l'interface** : la page d'analyse affiche les 27 KPI sans
les situer. Brancher 680 chemins sur les huit vues de `Query/Kpi/` demande de décider *quels*
champs méritent d'être situés à l'écran, ce qui est une question de design et non de mesure —
[`corpus-baseline.md`](corpus-baseline.md#ce-qui-reste) porte les trois points restants.

<a id="etape-3"></a>
## Étape 3 — dériver les groupes de synergie — **livrée**

Le [KPI 6](kpi-combo.md#kpi-6) savait déjà répondre ; ce qui manquait était **l'entrée**. Elle
vient maintenant de l'AST, par deux chemins, et chaque entrée porte un `source` — détail dans
[`kpi-combo.md`](kpi-combo.md#sources).

- `default` — la paire champion × gear de 103.2.a : **14** entrées ;
- `recursion` — une carte contre celles qui la ramènent du trash : **50** ;
- `tribal` — un payoff contre le sous-ensemble qu'il réclame : **19**, dont 18 par tag et 2 par mot-clé.

**Decks muets : 8 → 5 sur 26**, et 7 decks portent une combo tribale.

*(Écrit en liste et non en tableau à dessein : le lecteur de
[`verification.md`](verification.md#remesure) rattache tout tableau au dernier titre « corpus »
rencontré, et celui-ci compte des combos, pas des decks — il ferait baisser un indicateur de
couverture sans que rien ne soit moins vérifié.)*

### Ce que la mesure a démenti dans l'énoncé

L'étape supposait que dériver les groupes comblerait le silence du KPI 6. **Ce n'est pas ce
que le corpus dit** : seules **62 cartes sur 1 180** portent un filtre ami restreint par tag ou
mot-clé, et elles ne touchent que 4 decks. L'axe tribal est étroit dans ce jeu, et le mesurer
était la seule façon de l'apprendre. Le croisement avec `maxUses` porte plus loin — 49 cartes
sur 5 decks — mais pas partout non plus : 14 cartes voient leur borne monter par `Flow`, par
un retour `self` ou par une permission générale, sans seconde pièce à réunir.

### Les deux natures, et le piège tenu par la structure

`maxUses` dit **combien de fois** ; la combo `recursion` dit **quand les pièces sont
réunies**. Une borne de 5 atteinte 26 % du temps ne fait pas 1,3 exécution — ce nombre ne
répondrait à aucune question. La probabilité vit donc dans `comboProbabilities` avec un champ
`target`, la borne garde sa colonne et reste un entier, et un test vérifie que le payload de
la borne ne contient ni `probability` ni `byTurn`.

### Un payoff sans bénéficiaire est publié — mais deux cas, pas un

`disjointGroups()` ferait tomber une combo à groupe vide en silence ; elle sort donc avec
`orphan`, `selfSupplied` et **aucun `byTurn`** — inventer une probabilité ferait passer un
fait de construction pour une mesure.

**La distinction a coûté un faux positif, et le même que la Golden Rule.** `Zed, Without a
Sound` réclame des `Shadow Clone` et le corpus n'en contient aucun ; il a d'abord été rapporté
comme une synergie orpheline. Ce sont des **jetons qu'il fabrique lui-même** en conquérant, et
la règle **180** dit que les jetons sont des objets de jeu créés en cours de partie, jamais des
cartes de deck. Le CardAst porte le tag du jeton dans `create_token`, donc `selfSupplied` est
dérivé et non deviné. Sur le corpus : **1 payoff auto-fourni, 0 orpheline réelle** — la
mécanique reste couverte par la fixture.

### Les trois interdits de l'étape, tenus

Pas de score de synergie — des comptes et des groupes, jamais un poids d'arête. Pas de copies
virtuelles ([le piège](usage-bound.md#copies-virtuelles)). Et l'ordre de `disjointGroups()`
est **déterministe et documenté** : les combos dérivées suivent l'ordre d'insertion du main
deck, et dans chaque combo la **cible vient en premier**, pour qu'un payoff portant le tag
qu'il réclame reste dans son propre groupe.

### La fixture tribale, et pourquoi elle n'est pas dans le corpus

Quatre decks seulement portent un payoff tribal, et aucun ne porte le cas mot-clé. Le chemin
est donc couvert par une fixture (`deckWithTribalPayoff()`), **délibérément hors de
`Resources/Decks/`** : la [ligne de base](corpus-baseline.md) publie que ses 22 listes sont un
échantillon de *construction* fait de listes importées, et un deck assemblé pour exercer un
appariement n'en est pas une. Le corpus reste ce qu'il dit être.

**Ce qui aiderait vraiment** : une vraie liste tribale — `Equipment`, `Mech`, `Poro` ou
`hidden` sont les quatre axes que le corpus n'exerce presque pas.

<a id="etape-4"></a>
## Étape 4 — archétype : un prior, pas un verdict — débloquée

`getdesign.md` §12.3 traite déjà le Champion Legend comme le prior d'archétype et marque sa
distribution comme **non calibrée**. Ce qui reste à faire est une classification qui **cite
les KPI qui la produisent** et reste `null` quand aucune signature ne se dégage.

Elle se calibre sur la [ligne de base](corpus-baseline.md) de l'étape 2, qui existe désormais :
le socle est là. Ce qui reste à décider est **quels champs signent un archétype**, et la ligne
de base ne le décide pas — elle fournit la distribution, pas le choix des axes. Les 220 champs
plats sont un point de départ par la négative : aucun d'eux ne peut signer quoi que ce soit.

Ce que l'étape n'autorise pas : repondérer un KPI selon l'archétype. Deux KPI qui se
contredisent, c'est voulu — les [KPI 18](kpi-board.md#kpi-18) et [21](kpi-board.md#kpi-21)
donnent deux Might pour le même deck, et les réconcilier de force ferait répondre faux à
l'une des deux questions.

<a id="etape-5"></a>
## Étape 5 — élargir la fenêtre — à faire

Toute l'analyse tient sur T1–T6, et trois choses butent dessus : le `recycle` (416.1.a, 33
occurrences dans l'AST) qui remet des cartes en fond de deck, hors de portée sur 10 cartes
vues ; le burn out (431.2), jamais atteint sur le corpus, où `Hypergeometric::clampDrawn()`
sature **silencieusement** à 1,0 ; et le deck Zed, première construction du corpus à approcher
la limite ([`usage-bound.md`](usage-bound.md#burn)).

Rendre la fenêtre paramétrable est probablement une petite modification. **Ce qui coûte, c'est
ce qu'elle réveille** : traiter d'abord le garde — un test qui échoue quand une configuration
franchit `validThroughTurn` sans que le [KPI 12](kpi-draw.md#kpi-12) le dise.

<a id="etape-6"></a>
## Étape 6 — simulation — à faire

Elle n'est pas une option, c'est la **seule réponse** à une liste de limites que les documents
nomment une par une : le plateau réel est un sous-ensemble choisi sous contrainte de budget
([KPI 18](kpi-board.md#kpi-18)) ; `extraDrawsByTurn`, `extraRunesByTurn` et `burnByTurn` sont
des hypothèses d'appelant que les KPI refusent délibérément d'alimenter ; `maxUses` est
optimiste et l'assume ; `payable` est une borne haute ([KPI 20](kpi-permission.md#kpi-20)) ; le
mulligan repose sur une hypothèse ([KPI 11](kpi-resources.md#kpi-11)) ; le build post-sideboard
(486) n'est pas modélisé.

**La simulation ne remplace aucun KPI** : elle prend les décisions que la couche statique
refuse de prendre, donc elle répond à d'autres questions et vit sur un autre axe — le
traitement que `maxUses` a déjà reçu. Toute valeur simulée porte son étiquette et sa politique
de décision : une simulation dont on ne peut pas nommer la stratégie n'est pas reproductible.

Commencer par le plus petit périmètre qui referme une limite entière : la **génération de
mains et le mulligan**, qui valide `openingHandKeep` contre une mesure empirique. Les parties
complètes viennent après, et seulement si la première boucle tient.

<a id="etape-7"></a>
## Étape 7 — les piles que chaque KPI lit — **KPI corrigés, garde à écrire**

> **Hors prompt d'origine.** Cette étape est née d'un deck : `Leblanc Tempo Primer`, dont le
> Champion Legend `Deceiver` fabrique un jeton Reflection à chaque conquête — le plan entier de
> la liste — pendant que le [KPI 24](kpi-board.md#kpi-24) répondait `tokenCards: 2`, c'est-à-dire
> les deux faiseurs de jetons du main deck et rien d'autre.

<a id="etape-7-principe"></a>
### Le principe : population ≠ capacité

Un deck a six piles, et elles ne répondent pas à la même question :

| Pile | Tirée ? | Ce qu'elle peut apporter à un KPI |
|---|---|---|
| `main` | oui | tout |
| `rune` | oui, séparément | les ressources (103.3) |
| `champion` | **non** — en Champion Zone (103.2.a.1), jouable de là (108.3.d) | un corps, un effet, une capacité |
| `legend` | **non** — en zone Legend toute la partie (174.2) | une capacité **permanente** |
| `battlefield` | non — 3 fournis, 1 tiré au sort (485.5) | des points, des surfaces |
| `sideboard` | non, sauf substitution déclarée | rien avant substitution |

**Une carte jamais tirée ne doit jamais entrer dans une population hypergéométrique** — c'est
la règle des 39, et `RiftboundDrawablePopulationTest` la garde depuis l'[étape 0](#etape-0).
Mais elle doit entrer dans tout KPI qui demande **ce que le deck peut faire**, et dans un champ
**séparé**, parce qu'elle est disponible sans avoir été trouvée.

**Cette forme existe déjà**, et c'est ce qui rend l'étape petite : le
[KPI 18](kpi-board.md#kpi-18) publie `guaranteedMight` et le [KPI 26](kpi-board.md#kpi-26)
`guaranteedPoints`, tous deux à part et pour cette raison exacte. Il n'y a rien à inventer —
seulement à appliquer là où ça manque.

<a id="etape-7-mesure"></a>
### Ce qui manque réellement, vérifié payload par payload

Un premier comptage annonçait « 31 emplacements Legend/Champion que leur KPI pourrait rater ».
**C'était une mesure de présence, pas de manque** : elle constatait que la carte porte la
capacité sans vérifier si le KPI la lit. Confrontation faite, quatre KPI la lisent déjà —
13 (`drawPotential`), 27 (`runePotential`), 18 et 26 via leurs champs `guaranteed*`.

Il reste **deux** KPI, et un défaut qui n'est pas une histoire de pile :

| # | KPI | Ce qui manquait | Cas | État |
|---|---|---|---|---|
| 24 | `tokenPressure` | Les moteurs à jetons du Legend et du Champion | **5** — Viktor (les deux), Zed ×2, LeBlanc | **corrigé** |
| 23 | `removalDensity` | Le removal du Champion | **2** — Teemo, Vex | **corrigé** |
| 24 | `scaledTokens` — un jeton qui **copie** n'a pas de Might connu | 3 sur LeBlanc | **ajouté** |

Deux champs nouveaux, jamais sommés avec les autres :

- **`scaledTokens`** — les jetons dont seul le plateau connaît le Might. Le Reflection de
  LeBlanc *copie* une unité ; il comptait pour 0, ce qui le rendait indistinguable de l'absence
  de jeton. Champ jumeau du `scaledCards` du [KPI 13](kpi-supply.md#kpi-13).
- **`alwaysAvailableTokenCards`** — les faiseurs qu'aucune main n'a à trouver. Un moteur qu'on
  doit piocher et un qui est là d'office ne répondent pas à la même question.

**Toujours disponible et garanti sont orthogonaux**, et le fixture le prouve : le jeton du
Legend est derrière une capacité activée à exhaust, donc *conditionnel*, alors que le Legend
lui-même ne se pioche jamais. Confondre les deux axes aurait fait passer un moteur permanent
pour une certitude.

Les sources sont **fusionnées par identifiant** : 103.2.a.1 autorise expressément un deck à
tenir des copies supplémentaires de son Chosen Champion, et sa copie de Champion Zone est alors
un exemplaire de plus, pas une carte de plus.

`make deck-remeasure` a rapporté **6 écarts** au moment du correctif — Vex, Viktor et Zed, dont
les tableaux publiaient les valeurs d'avant. Tous corrigés ; c'est précisément le garde de
l'[étape 0.2](#etape-0) faisant son travail sur un changement de KPI.

<a id="etape-7-garde"></a>
### Le garde, qui est le vrai livrable

Étendre deux KPI est l'affaire d'une heure. **Ce qui compte est que le trou ne puisse pas se
rouvrir**, et il s'est rouvert trois fois dans le seul KPI 6 au cours d'une seule séance : le
Legend oublié, puis le Chosen Champion oublié parce que la première correction avait l'air
complète, puis le cas `selfSupplied` masqué par une liste qui portait la carte aux deux
endroits.

`RiftboundNeverDrawnPilesTest` procède par **mutation**, sans aucune table déclarant qui lit
quoi : la carte porteuse est remplacée par une carte **muette de forme identique** — même coût,
même Might, même domaine, même artefact — et au moins une valeur **numérique** doit bouger.
Observé, jamais déclaré : la mécanique de `RecordingHypergeometric` appliquée aux piles au lieu
des populations.

**Il a fallu trois resserrements pour qu'il morde**, chacun trouvé en essayant de le faire
échouer :

| Il passait à tort parce que… | Correction |
|---|---|
| Retirer le Legend change toujours l'identité que le KPI 22 rapporte | Remplacer, pas retirer |
| La carte muette n'avait pas le même domaine | Même domaine |
| La carte muette n'avait **pas d'artefact**, donc `astCoverage.withAst` bougeait seul | Artefact vide |

Deux artefacts à **capacité unique** (`guard-token-000`, `guard-removal-000`) le rendent
précis : sans eux, une carte portant trois capacités dont deux sont lues passait au vert.

### Ce que le garde a trouvé le jour où il a été écrit

Cinq alertes, dont **deux vrais trous que le cadrage n'avait pas vus** :

| Cas | Verdict |
|---|---|
| `drawPotential` ne lisait pas les piles jamais tirées | **vrai trou**, corrigé |
| `maxUses` ne cherchait la permission générale (`Endless Riches`) que dans le main deck | **vrai trou**, corrigé |
| 3 enablers ciblés (sorts, gear) sans cible dans le deck de test | faux positifs, **fixture** corrigée |

Le premier est instructif : `RiftboundSupplyKpi` contient une méthode servant les trois piles
**que personne n'appelle**. `runePotential` lit bien les trois ; `drawPotential`, écrit dans la
même classe sur le même modèle, marchait sur le main deck seul. Le cadrage avait « vérifié »
que ce KPI lisait le Champion — en constatant la présence de la pile dans le fichier. C'était
confirmer l'existence d'une méthode, pas son usage, et c'est la troisième fois de la séance
qu'une mesure de **présence** a été prise pour une mesure d'**effet**. C'est exactement ce que
la mutation empêche.

### Ce que le corpus peut prouver, et ce qu'il ne pourra jamais

`conditionalCards` bouge sur **12 decks sur 28** au passage 3.1 → 3.2 : le correctif est
mesurable, là où la structure le prédisait.

`ceiling`, lui, ne bouge sur **aucun**, et ce n'est pas un défaut : **aucune des 421 cartes
legend/champion du corpus ne porte de pioche inconditionnelle**. Pour un Legend c'est
structurel — il ne résout jamais (174.2), donc ses capacités sont activées ou déclenchées par
construction. Pour un Chosen Champion c'est un fait de pool, qu'une extension peut démentir.
Cette branche reste donc gardée par la fixture seule, et **demander un deck pour la prouver
serait demander l'impossible** — ce qui a été fait avant d'être vérifié.

### Ce que le garde ne dit pas

Il ne dit pas **quel** KPI aurait dû bouger, ni de combien : cela demanderait la table que ce
test refuse d'écrire. Il ne dit pas non plus que la valeur est juste — c'est le travail de
`RiftboundDeckAnalyseTest`, dont chaque attendu est calculé à la main.

Et il reste **sensible à la composition de sa fixture** : un enabler ciblé est inerte si sa
cible est absente du deck de test, et trois des cinq alertes du premier jour étaient de cette
nature. Le message d'échec nomme la capacité, ce qui rend le diagnostic rapide, mais ce n'est
pas une garantie.

<a id="etape-7-interdits"></a>
### Ce que l'étape n'autorise pas

- **Sommer une carte garantie avec des copies tirées.** `guaranteedMight` est à part parce que
  la copie de Champion Zone n'est pas tirée au sort ; la replier dans `totalMight` ferait de la
  moyenne un nombre qui décrit un deck qui n'existe pas.
- **Compter un Legend comme un corps.** Il ne quitte jamais sa zone (174.2) : il *fabrique* des
  corps, il n'en est pas un. Le [KPI 24](kpi-board.md#kpi-24) doit lire son moteur, le
  [KPI 18](kpi-board.md#kpi-18) doit continuer de l'ignorer.
- **Donner un Might à un jeton qui copie.** `scaledTokens` compte, il n'estime pas.

<a id="etape-8"></a>
## Étape 8 — le Might qu'aucune carte n'imprime — **livrée**

**Née d'une mesure, comme l'étape 7**, et de la même façon : une passe carte par carte sur les
33 decks, cherchant ce qui avait échappé à l'analyse comme les mots-clés octroyés y avaient
échappé. Résultat : **32 decks sur 33** portent une modification de Might qu'aucun KPI ne lit.
Le seul épargné est `Annie Proving Grounds`.

Le [KPI 18](kpi-board.md#kpi-18) somme `card_riftbound.might`, le
[KPI 21](kpi-board.md#kpi-21) corrige avec les mots-clés **imprimés**. Ni l'un ni l'autre ne
lit l'opération `increase` / `decrease` de l'AST sur l'attribut `might` — et **198 cartes du
corpus sur 1 180** passent par elle.

### Le cas qui rend la lecture fausse plutôt qu'incomplète

`Vex Spiderlings` sort à `meanMight` 1,0, `totalMight` 23, `attackUplift` 0,000 — le plus
petit plateau du corpus. Le deck joue 23 `Spiderling` (« I have +1 Might for each other unit
you control here with my name ») sur un `Trifarian War Camp` (« Units here have +1 Might »).
Quatre Spiderlings en jeu sont des 4/4. La mesure décrit exactement leurs caractéristiques
imprimées, et l'inverse du deck.

### Trois formes, et elles ne se traitent pas ensemble

| Forme | Cible / durée | Nœuds | Exemple |
|---|---|---|---|
| **Tour de combat** | une cible / ce tour | 123 | `Punch First` — « Give a unit +5 Might this turn » |
| **Auto-échelle** | soi / permanent | 48 | `Spiderling` — « +1 for each other unit with my name » |
| **Anthem** | plateau / permanent | 33 | `Trifarian War Camp` — « Units here have +1 Might » |

### La forme que ça doit prendre, et pourquoi elle est déjà connue

**Le jumeau exact de `grantingCopies`** ([KPI 21](kpi-board.md#grantingcopies)) : un décompte
de **copies**, jamais un Might sommé. Le Might qui *résulte* d'un modificateur dépend d'un
plateau et d'un choix — état de jeu, la ligne que le KPI 18 trace déjà. Mais *combien de copies
d'un modificateur un deck contient* est une propriété de composition, aussi compositionnelle
que combien impriment leur Might.

**C'est ce qui rend cette étape indépendante de l'[étape 9](#etape-9)**, et l'ordre importe
assez pour être écrit : compter des copies reste vrai même quand le nœud ment sur sa condition.
« Cette carte modifie le Might » est un fait que l'artefact porte correctement dans les 204
nœuds. C'est seulement **sommer le montant** qui exige la condition, et cette étape ne somme
rien.

<a id="etape-8-interdits"></a>
### Ce que l'étape n'autorise pas

- **Replier quoi que ce soit dans `totalMight`, `attackMight` ou `defenceMight`.** Même
  interdit qu'à l'étape 7, même raison.
- **Lire le montant de la famille soi/permanent.** 35 de ses 48 nœuds portent une condition
  dans le texte de la carte que l'AST n'écrit pas : leur *nombre* est sûr, leur *valeur* ne
  l'est pas tant que l'[étape 9](#etape-9) n'est pas faite.
- **Supposer qu'un anthem touche toutes les unités du deck.** `Trifarian War Camp` dit « units
  **here** » : la portée est un battlefield, et le filtre de la cible la porte. La lire comme
  un buff global inventerait un plateau.
- **Compter le sideboard.** Il n'entre dans aucune population (`README.md#sideboard`).

<a id="etape-9"></a>
## Étape 9 — la condition que la grammaire ne porte pas — à faire

**Chantier de grammaire, pas de KPI**, et il faut le dire dans ce dossier parce que c'est
l'étape 8 qui l'a réveillé : `condition` est **`null` sur les 204 nœuds** de modification de
Might du corpus. Pas un seul n'en porte.

Ce n'est pas vrai des cartes. Trois relues à la main suffisent à le montrer :

| Carte | Texte imprimé | Ce que l'AST écrit |
|---|---|---|
| `Legion Marauder` | « [Empowered][>] I have +1 Might » | `+1` permanent, `condition: null` |
| `Kennen, Keeper of Balance` | « While there's a stunned enemy unit here, I have +2 Might » | `+2` permanent, `condition: null` |
| `Wizened Elder` | « While I'm buffed, I have an additional +1 Might » | `+1` permanent, `condition: null` |

Un repérage par texte porte le compte à **35 cartes** de la famille soi/permanent — mais c'est
une **approximation par expression régulière sur le texte entier de la carte**, donc avec des
faux positifs quand un « if » sans rapport traîne ailleurs. Le premier travail de l'étape est
de remplacer ce chiffre par un compte exact ; il est cité ici comme ordre de grandeur, jamais
comme mesure.

### Ce que ça change au diagnostic déjà écrit

[`limits.md#empower`](limits.md#empower) a déjà instruit un défaut de cette famille — `Kayle,
Justified` écrit « +2 for each time I'm [Empowered] » et l'AST en fait un `+2` permanent
inconditionnel — et l'a chiffré à **2 impressions**, ce qui le rangeait loin derrière onze
autres chantiers. Ce chiffre reste juste : il porte sur le **montant à échelle**, et la
grammaire sait l'exprimer ailleurs (`Spiderling` a bien son `multiply × count`, vérifié).

Le défaut trouvé ici est **un autre** : le champ `condition`, absent partout. Les deux vivent
dans la même famille et se corrigent probablement ensemble, mais leur taille n'a rien à voir —
2 cartes d'un côté, l'ordre de 35 de l'autre. La priorité qu'`Empower` s'était vu attribuer
n'engage donc pas celle-ci.

### Où ça se traite

Dans le pipeline CardAst, pas ici : voir [`docs/CARDAST.md`](../../../../../docs/CARDAST.md)
pour la discipline, et `report-gaps` comme garde — un nœud qui consomme une clause
conditionnelle sans la représenter est exactement ce que le journal d'abandon existe pour
rendre visible. Construire un champ de KPI sur un nœud qui affirme le faux propagerait
l'erreur au lieu de la corriger, ce que `limits.md` disait déjà.

<a id="etape-9-interdits"></a>
### Ce que l'étape n'autorise pas

- **Deviner la condition depuis le texte.** Le repérage par expression régulière ci-dessus
  sert à cadrer, pas à produire : la condition doit sortir de la grammaire, du vocabulaire
  fermé, comme tout le reste.
- **Corriger un nœud sans mesurer le corpus entier avant/après.** `docs/CARDAST.md` en fait une
  règle, et elle a été payée plus d'une fois.
- **Attendre cette étape pour livrer l'[étape 8](#etape-8).** Un décompte de copies ne dépend
  pas de la condition — et l'étape 8 a été livrée sans elle, ce qui le vérifie plutôt que de
  l'affirmer.
