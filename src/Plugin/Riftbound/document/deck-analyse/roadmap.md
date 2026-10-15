# Feuille de route de l'analyse de deck

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`KPI_INDEX.md`](KPI_INDEX.md) pour les 27 KPI,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Douze étapes. **L'état de chaque étape est tenu à jour ici** — c'est le seul endroit du dossier
qui dit ce qui n'existe pas encore, tous les autres décrivant ce qui existe.

Les étapes 0 à 6 viennent du prompt d'origine. **Les étapes 7 à 10 n'en viennent pas** : elles
sont nées d'une mesure, comme le sera toute étape ajoutée ensuite, et chacune porte la trace de
ce qui l'a révélée. Les 8 et 9 viennent de la même passe carte par carte sur les 33 decks, celle
qui cherchait ce qui avait échappé à l'analyse comme les mots-clés octroyés y avaient échappé ;
la 10 vient de la simulation de l'étape 6, qui a montré qu'un seul point de ressource déplace
franchement un mulligan — et que rien dans le critère ne connaît le plan du deck ; la 11 vient
d'une seule carte d'une seule liste, `Rhasa the Sunderer` à coût imprimé 10 dans un deck dont 56 %
des cartes sont payables au tour 1.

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
| [4](#etape-4) | Archétype comme prior déclaré, jamais comme verdict | **socle livré** (2026-08-09) — restent la [confrontation](#etape-4-reste) et les [sous-types](#etape-4-soustypes) |
| [5](#etape-5) | Fenêtre d'analyse paramétrable au-delà de T1–T6 | **livrée** (2026-08-09) |
| [6](#etape-6) | Simulation, périmètre 1 : **mains et mulligan** (pas un tour de jeu) | **livrée** (2026-08-09) |
| [7](#etape-7) | Les **piles** que chaque KPI lit — et le garde qui rend l'oubli visible | **livrée** (2026-08-09) |
| [8](#etape-8) | Le Might qu'aucune carte n'imprime — 32 decks sur 33 | **livrée** (2026-08-05) |
| [9](#etape-9) | La fidélité des modificateurs de Might — **l'étape s'est démentie** | **livrée** (2026-08-05) |
| [10](#etape-10) | Le mulligan **selon le plan du deck** — un critère par playbook | **livrée** (2026-08-09) |
| [11](#etape-11) | Le coût **imprimé** n'est pas le coût payé — 27 cartes, aucun lecteur | **livrée** (2026-08-07) |
| [12](#etape-12) | L'**index inversé** `provides`/`requires` — relier les cartes sans les comparer | **livrée** (2026-08-09) |
| [13](#etape-13) | Le playbook **dérivé** de l'étude, et confronté — le cycle du plan exercé | **livrée** (2026-08-15) |

<a id="etape-0"></a>
## Étape 0 — dette de cohérence — **livrée**

Trois contrôles, aucune fonctionnalité. Tous protègent des chiffres déjà publiés.

### 0.1 La population piochable a un point unique, et il vaut 39

**Vérifié, et le défaut soupçonné n'était pas dans le code.** Le point unique existe :
`RiftboundDeckComposition::$mainDeckSize`, alimenté par le compteur de la seule section
`maindeck` du builder, puis porté par `RiftboundAnalysisWindow`. L'exclusion du Chosen
Champion (103.3.a.1) y est **structurelle** — la carte est dans sa propre section de la deck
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
| 1 Champion Legend | 103.2 | `legend` |
| Main deck ≥ 40, **Chosen Champion compris** | 103.3 | `mainDeck` |
| Rune deck = 12 | 103.4.a | `runeDeck` |
| 3 Battlefields (mode Duel) | 487.4.a | `battlefields` |
| Identité de domaine | 103.2.b | `domainIdentity` |
| ≤ 3 exemplaires par **nom**, Chosen Champion inclus, **sauf dispense de la carte** | 103.3.b, 103.3.b.1, **002** | `copyLimit` |
| ≤ 3 cartes Signature **au total** | 103.3.d | `signatureCards` |
| `Unique` : un seul exemplaire | 825 | `uniqueNames` |
| Battlefields de noms distincts | 103.5.c | `battlefieldNames` |
| Cartes interdites dans le format | 103.3.e | `bannedCards` |
| Taille du sideboard | *aucune* | `sideboard` → **`open`** |

**Trois numéros du prompt d'origine étaient faux et ont été corrigés contre le règlement** :
les tailles ne sont pas en 101.2 / 101.4 — ces numéros n'existent pas — mais en **103.3** et
**103.4.a**. Et 103.3.b.1 n'est pas une *exception* pour le Chosen Champion : il dit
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
`CardLegalityResolver`. 103.3.e est la règle qui la fonde : un deck est « subject to card
legality of the **Format** being played ».

Le repli sur `Card::$banned` porte sur **l'existence du format**, jamais sur un ensemble vide,
et c'est la seule décision difficile de la classe : « rien n'est interdit dans ce format » et
« ce format n'a jamais été saisi » rendent le même ensemble vide et disent le contraire l'un
de l'autre. Clefer sur le vide ferait qu'une base fraîche certifierait tout.

Seul l'état **banni** est modélisé. Une liste « restreinte » — une carte légale en moins
d'exemplaires que 103.3.b n'autorise — demanderait une règle qui fixe le nombre, et le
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
joue **23 `Spiderling`** et sortait en violation de 103.3.b.

La carte porte sa propre dispense : « Your deck can have any number of cards named
Spiderling. » La règle qui l'autorise est la **002, la Golden Rule** — « Card text supersedes
rules text. Whenever a card fundamentally contradicts the rules, the card's indication is what
is true. » 103.3.b n'est donc **pas décidable depuis une liste seule** : il faut la carte.

Les noms dispensés sont **retirés du compte**, pas comptés puis pardonnés — la limite ne
s'applique pas à ce nom-là, elle n'est pas violée avec excuse. Et le libellé les nomme, parce
qu'une ligne verte à côté de 23 exemplaires est incompréhensible sans son motif :

```
✓ copyLimit  103.3.b  At most 3 copies per name — except Spiderling, unlimited by its own text (002)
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

- `default` — la paire champion × gear de 103.3.a : **14** entrées ;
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
## Étape 4 — archétype : un prior, pas un verdict — **socle livré** (2026-08-09)

> **Le journal de chantier a été replié ici et supprimé** (2026-08-09). L'étape n'est pas close
> pour autant, et cette section reste donc le seul endroit qui dit ce qui n'existe pas encore :
> **deux chantiers restent ouverts**, la [confrontation](#etape-4-reste) et les
> [sous-types](#etape-4-soustypes).
>
> **Les définitions et les calculs sont dans [`classification.md`](classification.md)** ; cette
> section-ci porte l'histoire — ce qui a été mesuré, dans quel ordre, et ce que ça a démenti.

`getdesign.md` §12.3 traite déjà le Champion Legend comme le prior d'archétype et marque sa
distribution comme **non calibrée**. Ce qui restait à faire est une classification qui **cite
les KPI qui la produisent** et reste `null` quand aucune signature ne se dégage.

Elle se calibre sur la [ligne de base](corpus-baseline.md) de l'étape 2 : le socle était là. Ce
qui restait à décider est **quels champs signent un archétype**, et la ligne de base ne le décide
pas — elle fournit la distribution, pas le choix des axes.

<a id="etape-4-cadre"></a>
### Le cadre, et ce que la stratégie du projet y a changé

Deux décisions d'ouverture, prises le 2026-08-09 :

| Question | Réponse retenue |
|---|---|
| ce qui a le droit de signer | les **KPI seuls**, par leur position dans la ligne de base — un seuil mesuré, jamais choisi |
| ce qui peut le démentir | les guides de deck, réécrits dans le dépôt sous la responsabilité de qui les a lus |

Et une troisième, qui a déplacé le livrable : **le projet valide en trois temps** — écrire
l'analyse, la confronter à la **simulation**, puis la reconfronter aux **parties réelles** par les
snapshots. Ce qui compte aujourd'hui n'est donc pas qu'un chiffre soit juste — personne ne peut le
savoir — mais qu'il soit **confrontable plus tard**. Une étiquette `"aggro"` ne l'est par rien ;
une dimension mesurée l'est dimension par dimension.

<a id="etape-4-livre"></a>
### Ce que l'étape a produit

| Livrable | Ce qu'il porte |
|---|---|
| `StrategicProfile` | **le livrable** : onze dimensions, chacune un champ de KPI cité, position dans le corpus |
| `ArchetypeSignature` | trois signatures de trois axes conjoints, coupe à la **médiane** — plus `combo` sans axe |
| `ModifierSignature` + `DeckModifier` | second axe fermé (`swarm`, `voltron`, `ramp`, `engine`), un axe, coupe au **quartile** |
| `GuideArchetypeClassifier` | les seuils absolus des guides, prior externe, pour être **en désaccord** |
| `CorpusAxis` | l'axe partagé par les deux vocabulaires : chemin, direction, coupe, KPI cité |
| `riftbound:deck:archetype` | les deux classifieurs côte à côte, le profil, et le taux d'abstention |

```bash
php bin/console riftbound:deck:archetype
php bin/console riftbound:deck:archetype --deck="Zed Lex 1"
```

<a id="etape-4-vecteur"></a>
### Le vecteur est le livrable, l'étiquette n'en est que le résumé

Onze dimensions, **une par champ**, jamais une moyenne de plusieurs : moyenner cacherait lequel a
bougé, or le propre d'une confrontation est de pouvoir le dire. Sur `Zed Lex 1`, le vecteur décrit
quelque chose là où la signature d'archétype rendait `null` avec trois 1/3 — un deck qui rampe fort
(`resourceAcceleration` 0,87), paie tôt (`curveTension` 0,22), ne se bloque presque jamais
(`screwRisk` 0,16) et **n'interagit pas** (`interaction` 0,18).

**Le rang moyen, et le piège qu'il corrige.** `atOrBelow` compte les égalités : `Garen Proving
Grounds` a **zéro** ramp et un rang de 26/34, parce que 26 decks sont à zéro aussi. Publier 0,76
pour un deck qui n'accélère rien serait faux **dans le sens flatteur** — le seul sens où personne
ne vérifie. La position est donc le rang moyen du groupe d'égalité, et le deck sort à 0,38.

**Aucune dimension n'est inversée** : `screwRisk` et `curveTension` montent avec la fragilité et la
lenteur. Les retourner pour que « haut = bien » fabriquerait une note déguisée ; le nom porte le
sens.

<a id="etape-4-coupes"></a>
### Deux coupes, et pourquoi elles diffèrent

| | Ce que l'affirmation prétend | Axes | Coupe | Étiquette |
|---|---|---|---|---|
| archétype | une **manière de gagner** | 3, conjoints | médiane | 4 decks sur 34 |
| modificateur | une **forme de plateau** | 1 | quartile | 20 decks sur 34 |

Un plan a besoin d'une conjonction parce que **les plans sont confusables** : « pose un gros corps
au tour 2 » décrit autant un aggro qu'un contrôle qui a bien tiré. Une forme est une seule grandeur
comptable, et deux formes ne se confondent pas. Les deux restent comparables en sélectivité — trois
conditions à la médiane ≈ 12 %, une condition au quartile = 25 %.

**Les deux coupes ont été mesurées avant d'être choisies, et l'ordre est écrit parce qu'il
compte** : la table d'archétypes a d'abord été évaluée au quartile et étiquetait **1 deck sur 34**
— trois conditions conjointes à q3 forment un filtre à 1,6 %, c'est-à-dire un *verdict* quand
l'étape demande un *prior*. Symétriquement, un modificateur à la médiane retenait **17 decks sur
34**, la moitié du corpus. Changer une coupe après avoir vu son compte est un réglage sur un score :
la seule protection est de publier les deux et de dire dans quel ordre ils ont été obtenus.

**Deux formes coexistent là où deux plans se contredisent.** Un deck peut être large *et* rampant :
ce sont deux faits sur le plateau, pas deux réponses à une même question. Deux archétypes complets
rendent `null`, parce que les départager demanderait un score.

<a id="etape-4-combo"></a>
### Le résultat négatif : `combo` et `engine` ne sont pas signables, pour la **même** raison

**Aucun des 710 chemins de la ligne de base ne vient du [KPI 6](kpi-combo.md#kpi-6).** La cause est
la règle qui rend la ligne de base honnête, écrite dans le fichier lui-même : sont exclues *« toute
clef nommant une carte du deck analysé »* et *« toute position dans une liste »*. Or
`combo_probabilities` est une liste dont chaque entrée nomme les cartes du deck — comparer
`combos[0]` de deux decks comparerait **deux combos différentes**.

`engine` bute sur exactement le même mur : une boucle de valeur répétable se lit dans l'inventaire
de **chaînes** de l'[étape 12](#etape-12), lui aussi hors ligne de base et pour la même règle. Deux
entrées de deux vocabulaires différents insignables pour une seule raison, et c'est un résultat
plutôt qu'une coïncidence : **ce que la ligne de base ne sait pas porter est précisément ce qui se
dit carte par carte.**

Les deux restent déclarés **sans axe** plutôt que retirés du vocabulaire — une case nommée est un
chantier, une case absente est un oubli.

<a id="etape-4-abstention"></a>
### L'abstention est le résultat, pas un garde-fou

Le cadrage demandait « reste `null` quand aucune signature ne se dégage » comme une précaution. La
composition du corpus en fait le **résultat principal** : sur 34 listes, **11 sont des decks
préconstruits de champion, 4 des decks d'initiation, 2 des drafts**. Un classifieur qui
étiquetterait trente listes aurait tort avant qu'on regarde lesquelles.

Mesuré : **4 plans, 20 formes**. Aucun des quatre decks étiquetés n'annonce son plan dans son nom,
et aucun deck qui l'annonce n'est étiqueté — `Leblanc Tempo Primer` tient **0 axe sur 3** de la
signature `tempo` et 2 sur 3 de `control`. Trois lectures possibles, et l'étape n'en tranche
aucune : les axes sont mauvais, le nom annonce une intention que la liste ne porte pas, ou
« tempo » ne veut pas dire ce que la signature en dit. C'est ce que la
[confrontation](#etape-4-reste) devra dire.

<a id="etape-4-desaccord"></a>
### Deux classifieurs, et le désaccord comme livrable

Le second lit les **quantités de la decklist** avec les seuils absolus des guides de jeu, là où le
premier lit une **position dans le corpus**. Il existe pour être en désaccord : en attendant la
simulation, deux classifieurs qui répondent différemment donnent 34 points de confrontation
immédiats.

**19 désaccords sur 34**, et leur composition compte plus que le nombre : 12 accords par
abstention, 16 cas où l'un se prononce et l'autre s'abstient, **trois accords positifs**, et
**aucune contradiction franche**.

Et une trouvaille qui relativise l'ensemble : **les trois mesures des guides se prononcent rarement
ensemble** — pour un tiers du corpus, leur verdict repose sur le seul coût moyen. Ils étiquettent
beaucoup plus que le classifieur de corpus parce qu'ils **exigent moins**, pas parce qu'ils en
savent plus. Aucun des deux n'arbitre l'autre, et la commande le répète à chaque exécution.

<a id="etape-4-cme"></a>
#### La définition du coût a changé en cours d'étape, et elle a tout déplacé

Trois définitions sont en circulation, et elles classent le même deck dans trois bandes :

| | Formule | Où |
|---|---|---|
| coût converti | `max(energy, power)` | `getConvertedCost()`, tout le projet |
| coût en Energy | `energy` | première lecture des guides |
| **coût brut (CME)** | **`energy + power`** | la définition explicite des guides |

Le classifieur a d'abord été écrit sur la deuxième, puis corrigé sur la troisième. L'effet est net :

| | Energy seule | `energy + power` |
|---|---|---|
| désaccords | 22 | **19** |
| accords positifs | 1 | **3** |
| contradictions franches | **1** (`Vex Champion Deck`) | **0** |

**Les deux classifieurs ne se contredisent plus nulle part sur le corpus**, et les trois decks que
le classifieur de corpus étiquette reçoivent la même étiquette des guides ; le quatrième reçoit une
abstention, pas un démenti.

Ce n'est **pas une preuve** — deux classifieurs peuvent s'accorder et se tromper ensemble. Mais le
changement a été fait pour une raison **définitionnelle** et non pour améliorer l'accord, et un
accord qui apparaît sans avoir été cherché est le genre de signal que la boucle de validation
attend. Il reste à confirmer au temps 2.

<a id="etape-4-somme"></a>
#### Ce classifieur somme deux monnaies, et c'est le seul endroit qui en a le droit

`energy + power` viole frontalement le troisième non-négociable du dossier. L'exception est bornée
et tient à trois choses : la formule vient de la **source** et non de ce projet ; la source la
justifie — *« on ne compte que les ressources que vous devez extraire de vos Runes »*, et les deux
monnaies sortent des mêmes 12 runes ; et **rien de cette somme n'entre dans un KPI**. Le
classifieur de corpus, lui, ne somme rien.

**Deux autres substitutions sont nommées** : une unité est une carte qui porte un Might, faute de
colonne de type de carte ; le ratio de sorts devient donc « ce qui n'est pas une unité ». Une
quatrième mesure des guides, l'indice de réactivité, **n'est pas implémentée** — elle demande l'AST
et non la decklist.

**Les trous entre bandes des guides sont conservés** : `< 2,2`, `2,3 – 3,1`, `> 3,2` laissent un
deck à 2,25 sans réponse, et combler le trou demanderait de choisir un bord. Deux guides donnent
d'ailleurs deux bornes différentes pour la même question (`< 2,2` et `≤ 2,0`), ce qui est un rappel
utile de ce que vaut un seuil déclaré.

<a id="etape-4-gardes"></a>
### Les gardes

`DeclaredCorpusPathsTest` **balaie le répertoire** et retient toute classe exposant un
`declared(): array` statique — les trois tables actuelles, et la quatrième le jour où son fichier
arrive. Quatre invariants, chacun attrapant une panne qui ne lèverait aucune erreur : le chemin
**existe**, **sépare**, **couvre les 34 decks**, et son seuil **ne touche pas une borne**. Plus deux
gardes sur ce qui rend une déclaration contestable — tout axe et toute dimension **citent leur KPI
et leur raison**, et **deux dimensions ne partagent jamais un chemin**.

**13 chemins pour 20 déclarations, et le partage est voulu** : `boardPressure.byTurn.2.reachableMight`
porte l'axe `aggro`, l'axe `tempo` et la dimension `earlyPressure`. Une grandeur, trois lectures —
d'où l'asymétrie du garde, qui interdit deux *dimensions* sur un champ (redondance du vecteur) mais
autorise une dimension et un axe (deux questions posées à la même grandeur).

Quatorze mutations au total sur l'étape, toutes rouges. `make deck-remeasure` : 384 valeurs, 0
écart ; `make deck-baseline` : diff limité à `generatedAt`, jeté. Attendu, puisque l'étape **lit**
les KPI sans en toucher aucun — mais vérifié.

**Ce que la remesure ne couvre pas** : les comptes publiés ici (4 plans, 20 formes, 22 désaccords)
ne sont dans aucun tableau balisé de fichier de KPI. Ils sont tenus par les tests pour ce qui est
des *règles*, pas des *valeurs* — acceptable parce que ce sont des mesures d'un corpus, pas des
affirmations sur le jeu.

<a id="etape-4-soustypes"></a>
### En pause : les sous-types, à redéfinir

L'idée d'un `supertype` (le plan) et d'un `subtype` (ce sur quoi le deck est bâti), sur le modèle
de `classification.cardTypes` / `superTypes` / `tags`. **Rien n'a été codé** ; ce qui suit est ce
qui a été mesuré, pour que la reprise ne le redérive pas.

**Un sous-type ne sort pas d'un seul vocabulaire**, et le qualificatif doit nommer celui dont la
valeur sort — c'est lui qui dit contre quoi on peut la démentir :

| Qualificatif | Source | Nature |
|---|---|---|
| `tribe` | `tags`, sous-ensemble « types de créature » | **ouvert**, 117 entrées, non catégorisé |
| `cardType` | `classification.cardTypes` | **fermé**, 3 valeurs |
| `category` | `tags`, sous-ensemble « catégories » | ouvert |

**Les tags ne sont pas catégorisés, et c'est délibéré** — le `TagDictionary` le dit lui-même :
*« a closed KeywordId-style enum would be wrong here »*. Rien dans la donnée ne distingue une tribu
d'une région, d'où la liste déclarée qui reste due.

Ce que la mesure a établi :

- **une tribu peut être minuscule dans le pool et massive dans un deck** : `Spider` compte 5 cartes
  sur 1 180 et **23 exemplaires sur 39** dans `vex_spiderlings`. Le critère porte donc sur la part
  du deck, jamais sur la taille de la tribu ;
- **le tag dominant est le plus souvent une région**, et région et tribu sont portées par **les
  mêmes cartes** — `vex_spiderlings` est à 59 % `Shadow Isles` *et* 59 % `Spider`. Un « tag
  majoritaire » naïf nommerait l'identité de domaine, que `domainBalance` mesure déjà ;
- **`gear` est l'axe le plus net des trois types de carte** : médiane 8 %, 11 decks à zéro, deux
  decks à 54 % et 49 %. `unit` discrimine mal — 54 % de médiane, « deck d'unités » décrit la norme ;
- **un deck peut relever de deux sous-types** : `ornn_poro_attack_force` sort `cardType:gear` 49 %
  et `tribe:poro` 23 %.

Restent dus à la reprise : **quels tags sont des tribus** et lesquels des catégories, **la liste des
régions** à écarter (celle utilisée pour mesurer a été posée par le classifieur et n'est pas
validée), le **recouvrement `Equipment` / `gear`** non mesuré, et si un deck peut porter deux
sous-types.

<a id="etape-4-reste"></a>
### Ce qui reste : la confrontation

Le classifieur n'a encore été démenti par rien. Six listes du corpus ont une transcription de guide
hors dépôt, et la règle de l'[étape 10](#etape-10-matiere) s'applique : **ce qui est retenu d'un
guide doit être réécrit dans le dépôt sous la responsabilité de qui l'a lu**. Il manque donc six
archétypes déclarés, et le rapport qui les confronte au dérivé.

Ce que ce rapport dira est déjà partiellement visible : **aucun des six n'est étiqueté par le
classifieur de corpus**, et `Leblanc Tempo Primer` tient 0 axe sur 3 de la signature dont il porte
le nom. La confrontation a donc de la matière — un classifieur qui l'aurait étiqueté `tempo`
n'aurait rien prouvé.

Au-delà, la vraie confrontation est celle du **temps 2** : la simulation ne va aujourd'hui pas plus
loin que le mulligan, et un `earlyPressure` ne se réfute qu'en jouant jusqu'au tour 2.

### Ce que l'étape n'autorise pas

- **Repondérer un KPI selon l'archétype.** Deux KPI qui se contredisent, c'est voulu — les
  [KPI 18](kpi-board.md#kpi-18) et [21](kpi-board.md#kpi-21) donnent deux Might pour le même deck,
  et les réconcilier de force ferait répondre faux à l'une des deux questions.
- **Classer un deck que la table ne signe pas.** L'abstention est une réponse, et sur ce corpus
  c'est la réponse majoritaire.
- **Départager deux signatures complètes.** Il faudrait pondérer des axes qui ne le sont pas.
- **Publier une note.** Un rang, un compte d'axes, une position — jamais un score qui additionne
  des natures différentes.

<a id="etape-5"></a>
## Étape 5 — élargir la fenêtre — **livrée** (2026-08-09)

Le cadrage disait : « rendre la fenêtre paramétrable est probablement une petite modification,
ce qui coûte c'est ce qu'elle réveille ». Les deux moitiés se sont vérifiées, et la seconde plus
que prévu.

<a id="etape-5-deja"></a>
### La fenêtre était déjà paramétrable — aucun point d'entrée ne l'exposait

`[1,2,3,4,5,6]` n'était qu'un **défaut** de `RiftboundDeckAnalyse`. Le paramètre traversait déjà
`DeckAnalyseService::compute($deck, ?$parameters)` et `RiftboundAnalysisWindow::$turns` ; il
manquait seulement une option de commande. `app:deck:analyse --turns=1-12` la donne, sur le modèle
exact de `--on-the-draw` — **vide par défaut**, parce que l'analyseur possède ses défauts ancrés
dans les règles et qu'en écrire un second dans la commande ferait deux endroits à tenir d'accord.

Découvert en essayant de mesurer : l'élargissement était impossible depuis l'extérieur.

<a id="etape-5-horizons"></a>
### Ce qu'elle a réveillé : il y a **deux** horizons, et le KPI 12 n'en surveillait qu'un

| Horizon | Atteint au tour | Ce qui se passe au-delà |
|---|---|---|
| main deck épuisé (39 cartes, `4 + T` vues) | **T35** | les réponses sont **fausses** — 432.2 recycle le trash |
| **rune deck épuisé** (12 runes, `2 × T`) | **T6** | les réponses sont **vraies mais figées** |

Mesuré : `exhaustionTurn` est **`null` sur les 34 decks** et `validThroughTurn` valait **6
partout** — c'est-à-dire qu'il ne faisait que répéter le dernier tour de la fenêtre. Il ne disait
rien. Pendant ce temps le Rune Deck était vidé au tour 6 sur tous les decks et **rien ne le
signalait** : le dernier tour analysé était exactement le premier tour saturé, et les deux
coïncidant, personne ne l'a vu.

**Le KPI 4 était déjà muet à l'intérieur de la fenêtre** : au tour 5, 96 % de ses chemins ne
distinguent aucun deck ; au tour 6, **100 %**. Une fois les 12 runes channelées, « quelle est la
probabilité d'avoir k runes de couleur X » n'a plus d'aléa — c'est « le deck en contient-il k ».

`validThroughTurn` prend désormais le **minimum des deux**, et `runeHorizonTurn` dit lequel a
borné. Détail et bornes : [KPI 12](kpi-draw.md#kpi-12-horizons).

<a id="etape-5-garde"></a>
### Le garde, comme le cadrage l'exigeait

Sur une fenêtre T1–T12, **62 champs indexés par tour gèlent** et 52 continuent de bouger. Le garde
balaie les 62 et exige pour chacun l'une de **deux** raisons déclarées : le champ est fonction du
nombre de runes, ou il est saturé à 0/1. Une troisième raison fait échouer le test, avec le chemin.

La liste des feuilles bornées par les runes est **déclarée, pas devinée sur le nom** :
`affordableCopies`, `bestRatio`, `reachableCost`, `playableCopies` ne portent pas le mot « rune »
et répondent pourtant tous à « ce que je peux payer », tandis qu'`expectedMightInHand` — qui dépend
des cartes vues — bouge bien au-delà. Un second garde vérifie que la liste n'est pas **trop
large** : toute feuille déclarée doit réellement geler, sans quoi elle protégerait un gel qui
n'existe plus.

Trois mutations, trois rouges : un champ qui gèle sans être déclaré, une liste trop large, un KPI
qui se met à geler pour une raison nouvelle. Une quatrième mutation était passée au vert au premier
essai — le harnais filtrait sur un nom que le second test ne portait pas, donc il n'était pas
exécuté. Le garde n'était pas faible ; la façon de le mettre à l'épreuve l'était.

<a id="etape-5-baseline"></a>
### La remesure, et un diff qui n'est pas un horodatage

384 valeurs remesurées, 0 écart. La ligne de base gagne **un chemin** — `deckExhaustion.runeHorizonTurn`
— et **aucune distribution existante ne bouge** : 1 ajout, 0 retrait, 0 déplacement. Ce diff-là se
commite, contrairement à [ceux qui se réduisent à `generatedAt`](corpus-baseline.md#diff-horodatage).

Le nouveau chemin est **plat à 6 sur les 34 listes**, et cette platitude est correcte : l'horizon
des runes est une propriété du jeu — 12 runes, 2 par tour — pas d'un deck. Il rejoint les chemins
plats pour la même raison que le KPI 5.

<a id="etape-5-reste"></a>
### Ce qui reste ouvert

Le cadrage citait trois choses qui butent sur la fenêtre. Une seule est traitée :

- le **`recycle`** (417.1.a, 33 occurrences dans l'AST) remet des cartes en fond de deck, hors de
  portée sur 10 cartes vues. Élargir la fenêtre ne le résout pas — les cartes recyclées sont
  atteignables *en principe*, mais aucune probabilité ne les compte ;
- le **burn out** (432.2) reste jamais atteint sur le corpus ;
- le deck Zed reste la construction qui en approche le plus ([`usage-bound.md`](usage-bound.md#burn)).

<a id="etape-6"></a>
## Étape 6 — simulation, périmètre 1 : **mains et mulligan** — **livrée** (2026-08-09)

> **Le journal de chantier a été replié ici et supprimé** (2026-08-09), selon son propre contrat.
> Il portait le chemin — neuf tâches et ce que chacune a trouvé — et cette section porte désormais
> le cadrage d'origine **et** ce que la réalisation en a fait.
>
> **Une chose en a été extraite plutôt que repliée** : la contrainte *iso* et la règle
> d'information qu'elle impose vivent dans [`limits.md`](limits.md#iso), parce qu'elles ne
> décrivent pas cette étape — elles décrivent comment toute simulation de ce projet devra être
> montée.

Elle n'est pas une option, c'est la **seule réponse** à une liste de limites que les documents
nomment une par une : le plateau réel est un sous-ensemble choisi sous contrainte de budget
([KPI 18](kpi-board.md#kpi-18)) ; `extraDrawsByTurn`, `extraRunesByTurn` et `burnByTurn` sont
des hypothèses d'appelant que les KPI refusent délibérément d'alimenter ; `maxUses` est
optimiste et l'assume ; `payable` est une borne haute ([KPI 20](kpi-permission.md#kpi-20)) ; le
mulligan repose sur une hypothèse — celle que **m est imposé de l'extérieur**, et non celle
qu'on croyait ([KPI 11](kpi-resources.md#kpi-11)) ; le build post-sideboard (488) n'est pas
modélisé.

**La simulation ne remplace aucun KPI** : elle prend les décisions que la couche statique
refuse de prendre, donc elle répond à d'autres questions et vit sur un autre axe — le
traitement que `maxUses` a déjà reçu. Toute valeur simulée porte son étiquette et sa politique
de décision : une simulation dont on ne peut pas nommer la stratégie n'est pas reproductible.

### Le périmètre, et pourquoi celui-là

**Mains et mulligan. Rien d'autre. Pas un tour de jeu.**

C'est le plus petit périmètre qui referme une limite **entière**. Mais **la raison n'est pas
celle que cette section donnait d'abord**, et la relecture qui l'a corrigée est le premier
résultat de l'étape — le détail est [plus bas](#etape-6-relecture).

Le cadrage initial annonçait que `openingHandKeep.afterMulligan` et `mulliganGain` reposaient
« non pas sur de l'arithmétique mais sur une hypothèse de modélisation » qu'il s'agissait de
mettre à l'épreuve. **Mesuré, c'est faux** : la forme close est algébriquement identique à
« voir m cartes de plus ».

```
after[m]  ==  atLeastOne(39, copies, 4 + m)     écart max 5,55e-17 sur 9 combinaisons
```

Le `0,3452` d'un 3-of après un mulligan à 1 est **exactement** le `inHand` que
[`usage-bound.md`](usage-bound.md#burn) publie déjà pour le T1. Le « gain du mulligan » est la
pioche du tour 1, réécrite — et l'échantillonner tomberait sous le [premier
interdit](#etape-6-interdits) de cette étape même.

**Ce que la forme close ne peut pas produire, en revanche, c'est le choix.** Elle donne
`after[0]`, `after[1]`, `after[2]` : trois réponses à mulligan **imposé**. Un joueur, lui,
décide m *en regardant sa main* — m est donc **endogène**, et « que tient un joueur qui suit la
politique P » est **un** nombre, pas trois. Aucune loi hypergéométrique ne le donne, parce que
m y est un paramètre là où c'est une fonction de la main tirée.

S'y ajoute une incohérence que seule une main partagée peut lever : le [KPI 3](kpi-draw.md#kpi-3)
est **par carte**, chaque ligne supposant que l'écart n'a pas touché *cette* carte-là. Deux
lignes du même tableau supposent donc deux mulligans contradictoires, quand une décision réelle
est unique et doit servir tous les critères à la fois.

### Ce que les règles imposent, et qui n'est pas ce qu'on croit

| Règle | Ce qu'elle dit | Conséquence pour le modèle |
|---|---|---|
| 116 | chaque joueur pioche 4 | la main de départ, déjà dans `game:init` |
| 117 | le mulligan se fait **dans l'ordre du tour** | ce n'est pas simultané — mais l'ordre n'est observable que sous condition, voir plus bas |
| 117.1 | jusqu'à **deux** cartes mises de côté | « jusqu'à » — 0, 1 ou 2, et ce choix **est** la décision |
| 117.2 | on pioche autant qu'on a écarté | la main revient à 4, toujours. **Et on pioche avant de recycler** : 117.3 dit « Finally » |
| 117.3 → 417.1 | les cartes écartées sont **Recycled** | **au fond du Main Deck**, pas mélangées, pas retirées |
| 417.5 | deux cartes ou plus recyclées **ensemble** | y vont **dans un ordre aléatoire** — donc un flux nommé de plus |

**417.1 n'est pas « le piège du périmètre », contrairement à ce qui était écrit ici.** Le fait
reste vrai — un mulligan n'est pas un reshuffle, la population reste à 39 — et la simulation
doit le respecter puisqu'elle manipule un vrai deck, donc [l'interdit](#etape-6-interdits) reste.
Mais la forme close **ne sollicite jamais le fond du deck** : elle traite le mulligan comme des
pioches gratuites. Ce garde protège donc la simulation, pas la comparaison. Il change de rôle,
pas de contenu.

**L'ordre du tour, lui, était surestimé.** En duel chacun pioche dans son propre deck : l'ordre
de la 117 n'est **observable que si une politique lit le compte de mulligan de l'adversaire**.
C'est une condition à remplir pour que l'ordre compte, pas une propriété du modèle.

**417.5 manquait**, et c'est le genre d'oubli que cette étape ne peut pas se permettre : un
hasard non nommé ne se rejoue pas, donc un mulligan à deux cartes rendrait le snapshot
irreproductible sans son propre flux (`recycle:mulligan:{siège}`). Inobservable dans une fenêtre
de 4 cartes, ce qui est exactement pourquoi il serait passé inaperçu.

### La décision, qui est tout le sujet

`riftbound:game:init` s'arrête à la 116 avec ce message, et c'est la borne à déplacer :

> *Stopped before rule 117 (Mulligan): a player decision, with no decision layer to make it.*

Deux configurations à livrer, et elles ne demandent pas le même travail :

- **IA vs IA** — les deux mulligans sortent d'une politique nommée. La plus simple qui vaille
  la peine est celle que le KPI 11 suppose (« écarter ce qui n'est pas jouable au tour 1 »),
  précisément pour que l'écart mesuré porte sur *elle* et pas sur autre chose.
- **IA vs Humain** — la décision humaine entre par une **entrée déclarée**, pas par une
  invite interactive : une simulation doit rejouer à l'identique. Une politique « humaine »
  est une liste d'indices écartés, fournie par l'appelant, au même titre qu'`extraDrawsByTurn`.

Dans les deux cas la politique est **stockée avec le résultat**. Sans son nom, une valeur
simulée n'est pas comparable à une autre.

### Ce que ça donne comme livrable

Une session menée de la 110 à la 117 incluse, en `SessionStatus::Setup` toujours — la 118
(« begin play ») reste hors périmètre. Le déterminisme existe déjà :
`Boardgame::randomizerFor('shuffle:…')` dérive un flux par opération nommée, donc un mulligan
tire sans consommer le hasard d'un shuffle.

**Et il est monté comme une vraie manche, pas comme un échantillonnage.** La simulation emprunte
les services du jeu et n'en réimplémente aucun : plateau vide, deux joueurs, un deck chacun ; on
place le Legend et le Champion, on constitue Main Deck et Rune Deck, on mélange, on pioche —
c'est-à-dire `RiftboundGameSetup` de la 110 à la 117, dans l'ordre où le règlement les déploie.
N manches sont N appels à ce service avec N graines. Cette contrainte, ses conséquences et le
raccourci qu'elle ferme sont dans [`limits.md`](limits.md#iso) ; elle a une portée qui dépasse
cette étape, puisque **le mulligan qu'on mesure est celui que le moteur jouera**.

<a id="etape-6-relecture"></a>
### La relecture qui a démenti le cadrage — premier résultat de l'étape

Demandée avant d'écrire une ligne, et elle a bien fait. Le périmètre restait bon, **sa
justification était fausse** : le cadrage annonçait que `afterMulligan` et `mulliganGain`
reposaient « non pas sur de l'arithmétique mais sur une hypothèse de modélisation ». Mesuré, la
forme close est **algébriquement identique** à « voir m cartes de plus » — écart maximal
**5,55e-17** sur neuf combinaisons. L'échantillonner serait tombé sous le premier interdit de
l'étape, qu'il a donc fallu invoquer **contre le cadrage lui-même**.

Deux points de règle manquaient aussi, et l'un des deux comptait :

- **417.5** — deux cartes recyclées ensemble y vont dans un **ordre aléatoire**, donc un flux nommé
  de plus (`recycle:mulligan:{siège}`). Un hasard non nommé ne se rejoue pas : sans lui, un
  mulligan à deux cartes rendait le snapshot irreproductible. Inobservable dans une fenêtre de
  quatre cartes, ce qui est exactement pourquoi il serait passé inaperçu ;
- **l'ordre du tour était surestimé** : en duel chacun pioche dans son propre deck, donc l'ordre de
  la 117 n'est observable **que si** une politique lit le compte de mulligan de l'adversaire. La
  boucle part quand même du First Player parce que la règle le dit, et l'écrire vaut mieux que de
  laisser croire l'inverse.

<a id="etape-6-borne"></a>
### La borne déplacée, et pourquoi rien n'est défauté

`setUp()` reçoit des politiques clefées par siège : avec elles il va jusqu'à la 117, sans elles il
s'arrête à 116 comme avant. **Ce n'est pas de la compatibilité ascendante**, c'est l'argument que
l'ancien docblock donnait pour s'arrêter :

> *Running it with an invented "I keep my hand" would produce a state indistinguishable from one
> where both players were consulted and declined.*

Il tient toujours. Un appelant qui veut que les deux gardent le dit en nommant `KeepHandPolicy`, et
le résultat enregistre alors qu'une politique nommée `keep` en a décidé. **Aucune politique** reste
ce que c'était : personne n'a été consulté, et `wentThroughMulligan()` est la question qui
distingue les deux.

Une politique pour un **seul** siège est refusée : la 117 fait perform *aux joueurs*, au pluriel —
un appelant qui n'en nomme qu'un a oublié l'autre, il n'a pas demandé une partie à moitié.

<a id="etape-6-ordre-recycle"></a>
### Le test qui a montré que douze autres ne voyaient rien

Avec 35 cartes en pile, **piocher-puis-recycler et recycler-puis-piocher donnent le même état** :
les écartées vont au fond, les pioches viennent du dessus, les deux ne se croisent jamais. Le
premier test écrit prétendait vérifier l'ordre de la 117.2 → 117.3 et serait passé dans les deux
cas.

L'ordre n'est observable que sur une pile **trop courte pour la repioche**. Le test utilise donc un
main deck de 4 cartes que la main d'ouverture vide entièrement — illégal au sens de la 103.3, sans
importance ici puisque le setup *rapporte* au lieu d'imposer. Vérifié en inversant les deux
appels : ce test échoue, et c'est le **seul** des treize.

Et le hasard n'est demandé **qu'à partir de deux cartes** : `randomizerFor()` incrémente un
compteur que le snapshot stocke, donc tirer un flux pour une carte seule — qui n'a aucun ordre à
randomiser — y inscrirait un recyclage aléatoire qui n'a pas eu lieu.

<a id="etape-6-cote"></a>
### Le côté **clefe** une mesure, il n'y est pas moyenné

Première mesure, avec `keep` — qui n'écarte rien, donc le mulligan n'explique aucune part de
l'écart : les deux sièges affichaient +0,1223 et +0,0549 contre la forme close, stables à 20 000
manches. **C'était la 487.7**, la rune du siège qui joue second, qu'un `onThePlay: true` ne peut
pas accorder aux deux.

La première version rendait un bloc par siège, mélangeant ses manches sur le play et sur le draw.
C'était faux, et pas seulement au sens du résultat : `UnplayableFirstTurnPolicy` lit
`runesAtTurnOne` pour juger ce qui est injouable, donc **la position change la décision
elle-même**. La mesure rend donc **quatre blocs**, deux sièges × deux positions, chacun comparé à
la forme close calculée avec le même `onThePlay`. Les quatre écarts en `keep` tombent alors à
−0,0018, +0,0026, −0,0018 et +0,0009.

| Deck | `keepable` play → draw | m moyen play → draw |
|---|---|---|
| Lux Proving Grounds | 0,6650 → 0,9137 (**+0,25**) | 1,967 → 1,762 |
| Zed Champion Deck | 0,8571 → 0,9751 | 1,833 → **1,444** |

Une seule rune vaut vingt-cinq points de jouabilité au tour 1 sur une des deux listes, et la même
liste mulligane franchement moins quand elle l'a. Corollaire mesurable : **la forme close est
d'autant meilleure que la décision est contrainte** — `Lux` sur le play est à la limite de la 117.1
dans 96,9 % des manches, donc son résultat endogène (0,8209) rejoint presque l'`after[2]` imposé
(0,8180), quand `Zed` sur le draw répartit m sur 10,8 / 33,9 / 55,2 % et qu'aucune des trois
réponses du KPI n'y décrit ce qui se passe. Détail :
[`limits.md`](limits.md#on-the-play-deux-decks).

<a id="etape-6-gardes"></a>
### Deux gardes réécrits en balayage, et ce qu'ils ont trouvé

Six gardes existaient déjà, écrits en même temps que ce qu'ils protègent. Les deux derniers
manquaient, et tous deux gardent une propriété dont la violation rendrait la mesure **flatteuse**
plutôt que fausse — donc invisible :

- **une politique ne peut pas lire un ordre** — le balayage et la règle qu'il tient sont dans
  [`limits.md`](limits.md#iso-information) ;
- **aucun champ de KPI ne reçoit de valeur simulée** — `SimulatedValueStaysOffTheKpiAxisTest` garde
  une **direction de dépendance** plutôt qu'une valeur : rien sous `Kpi/`, `Service/DeckAnalyse/`,
  `Query/Kpi/` ni `Core/Deck/` ne peut nommer `Service\Simulation`. Un contrôle de valeur
  n'attraperait que la fuite à laquelle on a pensé ; celui-ci ferme le chemin. Vérifié par
  mutation : ajouter un `use` de la simulation dans `RiftboundDrawKpi` le fait rougir, et c'est le
  seul test qui bouge.

**Ce que le garde a trouvé du premier coup** : `DeclaredMulliganPolicy` s'appelait `declared`, un
nom que le catalogue ne savait pas relire — donc une mesure stockée sous ce nom n'était comparable
à rien. Pire, deux instructions différentes, `0,2` et `1,3`, portaient le **même** nom alors que ce
sont deux stratégies distinctes. La cause était une généralité inutile : la politique était clefée
par siège alors que tous ses appelants la construisent pour un seul. Sans le siège, le nom peut
porter ce qui fait la stratégie — `declared:0,2`.

<a id="etape-6-oracle"></a>
### Le contrefactuel, et le coût de ne pas savoir

> Idée entrée hors découpage : *« si je ne mulligan pas, est-ce que les cartes suivantes donnent un
> avantage ? »* **La réponse est mesurée, et elle est non — pas contre ce critère-là.**

Le cadrage disait « m = 0, 1 ou 2 ». C'est faux : écarter une carte c'est choisir **laquelle**, en
écarter deux **lesquelles** — sur une main de quatre, 1 + 4 + 6 = **onze** décisions distinctes,
et l'oracle est la meilleure des onze jugée après coup.

**L'oracle n'est pas une politique.** Choisir en regardant ce qui vient ensuite ne produit pas une
stratégie mais un tricheur : son chiffre est un **plafond**, que personne ne peut jouer, et la
commande l'écrit en avertissement à chaque exécution. Il n'a de sens que parce que la règle
d'information est **structurellement** tenue — sinon l'écart vaudrait zéro par construction.

Coût de ne pas savoir au tour 1, sur 600 manches :

| Politique | Lux, play | Lux, draw | Zed, play | Zed, draw |
|---|---|---|---|---|
| `keep` | **+0,1404** | +0,0390 | +0,0487 | +0,0103 |
| `unplayable_first_turn` | **0,0000** | 0,0000 | 0,0000 | 0,0000 |

La première ligne prouve que la mesure mesure. La seconde est le résultat de l'étape : **la
politique du KPI 11 est optimale a posteriori sur 100 % des mains**, alors qu'elle choisit sans
voir le futur. Ce n'est pas une tautologie — elle juge sur le *plafond de fourniture* de son deck,
le critère sur les runes *réellement* au-dessus — mais les deux tombent d'accord parce que le
critère est monotone dans « écarter l'injouable et voir plus de cartes ».

<a id="etape-6-sature"></a>
**Et ce que le zéro dit vraiment : le critère est saturé.** Dès le tour 2 les quatre blocs sont à
1,0000 ou presque. Un critère qu'une main sur cent manque ne peut pas départager deux stratégies —
le coût des cartes envoyées au fond, celui que la forme close ne facture jamais, vaut donc
**environ un point au tour 2 et zéro ensuite**. Réel, et petit.

**La marge n'est pas dans la politique, elle est dans le critère.** C'est l'argument le plus fort
qu'on ait eu pour l'[étape 10](#etape-10), et elle l'a suivi.

Un garde protège le zéro lui-même : une machine qui répond toujours zéro et une machine qui répond
correctement zéro se ressemblent vues de l'extérieur, donc un cas est **construit pour que l'écart
soit réel** — six cartes jouables sur trente-neuf, politique `keep` — et deux autres vérifient les
deux zéros légitimes. Il a aussi attrapé un vrai défaut de typage : en PHP `20/20` rend un **int**,
donc un tableau promis en `float` recevait des entiers.

<a id="etape-6-interdits"></a>
### Ce que l'étape n'autorise pas

- **Simuler ce qui se calcule.** Aucune valeur de KPI hypergéométrique ne doit être « validée »
  par échantillonnage : l'exact ne se vérifie pas par le bruité. C'est l'interdit que la
  relecture a dû invoquer **contre le cadrage lui-même** — il ne protège pas d'une erreur
  hypothétique.
- **Une boucle d'échantillonnage parallèle au moteur.** Tirer des mains directement dans les
  tableaux d'une `RiftboundDeckComposition` serait plus rapide et produirait un **second**
  mulligan à côté de celui que le moteur jouera : l'écart mesuré deviendrait un écart entre deux
  codes. Si mesurer demande un raccourci que le jeu ne prend pas, c'est la mesure qui change.
- **Jouer un tour.** La 118 est la limite. Un tour demande la pile, les priorités et le combat,
  c'est-à-dire tout le reste du moteur.
  **Précision, et non assouplissement** (2026-08-06) : *peler* les T cartes du dessus d'un deck
  déjà mélangé n'est pas jouer un tour — ni phase, ni priorité, ni channel, ni décision. C'est ce
  que `cardsSeen` désigne déjà dans la couche statique, et le
  [contrefactuel](#etape-6-oracle) s'en sert pour voir le seul coût du mulligan que la forme close
  ne facture jamais : les deux cartes envoyées au fond. Cette projection est bornée à
  la fenêtre d'analyse (T1–T6), se nomme « projection » et jamais « partie ». Franchir cette
  ligne — channeler, résoudre, décider quoi que ce soit après la 117 — reste interdit.
- **Retirer les cartes écartées du deck.** 417.1 les met au fond ; les retirer changerait la
  population et fabriquerait un écart qui n'existe pas.
- **Une politique anonyme.** Une valeur simulée sans le nom de la stratégie qui l'a produite
  n'est pas reproductible, et n'a donc pas sa place à côté d'un KPI.
- **Écrire un résultat simulé dans un champ de KPI.** Il vit sur son propre axe, comme
  `maxUses` — jamais mélangé à une probabilité.


<a id="etape-7"></a>
## Étape 7 — les piles que chaque KPI lit — **livrée** (2026-08-09)

> **L'état de cette section était périmé** : elle s'annonçait « garde à écrire » alors que son
> corps décrit le garde comme écrit, et que `RiftboundNeverDrawnPilesTest` existe, passe et
> couvre 50 cas depuis le commit `a34a1a8`. Vérifié et corrigé le 2026-08-09, avec
> [deux affirmations](#etape-7-verif) que la vérification a démenties.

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
| `rune` | oui, séparément | les ressources (103.4) |
| `champion` | **non** — en Champion Zone (103.3.a.1), jouable de là (108.3.d) | un corps, un effet, une capacité |
| `legend` | **non** — en zone Legend toute la partie (174.2) | une capacité **permanente** |
| `battlefield` | non — 3 fournis, 1 tiré au sort (487.5) | des points, des surfaces |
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

Les sources sont **fusionnées par identifiant** : 103.3.a.1 autorise expressément un deck à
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

`ceiling`, lui, ne bouge sur **aucun**, et ce n'est pas un défaut : **aucune des 412 cartes
legend/champion du corpus ne porte de pioche inconditionnelle**. Cette branche reste donc gardée
par la fixture seule, et **demander un deck pour la prouver serait demander l'impossible** — ce qui
a été fait avant d'être vérifié.

<a id="etape-7-verif"></a>
### Ce que la vérification du 2026-08-09 a démenti

**Deux affirmations de cette section étaient fausses**, et la seconde l'était dans le sens qui
compte — elle annonçait un risque qui n'existe pas.

| Affirmé | Mesuré |
|---|---|
| « 421 cartes legend/champion » | **412** (117 legend + 295 champions unités) |
| « pour un Chosen Champion c'est un fait de pool, qu'une extension peut démentir » | **structurel aussi**, pour une autre raison que le Legend |

`unconditionalDraw` ne compte que les capacités `spell_effect` **sans condition**
(`RiftboundRecursionProfiler::collectUnconditionalDraw`). Or `spell_effect` n'apparaît que sur les
cartes de type `spell` : **233 sur 233, et zéro sur les 1 178 autres artefacts** — ni unité, ni
legend, ni gear, ni battlefield, ni rune.

Un Chosen Champion est toujours une **unité** (103.3.a ; les 9 cartes à supertype `champion` qui ne
sont pas des unités sont des Champion **Legends**, et vont dans l'autre pile). Une unité ne résout
pas en effet : ce qu'elle fait en arrivant est un **déclenchement**, que ce KPI exclut délibérément.
Aucune extension ne peut donc démentir cette branche sans changer le type d'un Chosen Champion, ce
que les règles interdisent.

La distinction vaut d'être gardée parce que c'est celle que tout ce dossier traque : « aucun deck
ne le montre » et « le modèle ne peut pas le montrer » ne se gardent pas de la même façon.

**Et un reste de code mort, trouvé au passage** : le garde construisait `RiftboundSupplyKpi` avec
deux arguments là où le constructeur n'en prend qu'un — PHP ignore l'excédent en silence, donc rien
n'échouait et la ligne donnait à croire que ce KPI avait besoin d'un `Hypergeometric`. Supprimé.

Ce n'était pas invisible pour autant : l'erreur était **gelée dans `phpstan-baseline.neon`**, et
c'est le baseline qui a signalé le correctif — l'ignore ne matchant plus, PHPStan a échoué sur
l'ignore inutile. La dette frozen passe de **641 à 640**, ce qui est le sens dans lequel elle a le
droit de bouger (`CLAUDE.md` : un baseline qui grossit est un défaut introduit, un qui rétrécit est
une dette remboursée).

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
## Étape 9 — la fidélité des modificateurs de Might — **livrée, en se démentant**

**Cette étape a été cadrée sur une mesure fausse, et son premier travail était de la refaire.**
Le cadrage annonçait « `condition` est `null` sur les 204 nœuds de modification de Might du
corpus », et exigeait de remplacer l'approximation par un compte exact avant toute correction.
Le compte exact a démenti le cadrage. C'est le résultat de l'étape, et il vaut mieux que celui
qui était prévu.

### Ce que la mesure au bon niveau donne

La condition d'une capacité **statique** vit sur l'ability, pas sur le nœud modifier qu'elle
gouverne. `Legion Marauder`, cité en preuve dans le cadrage, porte en réalité
`{"kind":"static","condition":{"conditionId":"is_empowered"},"modifier":{…+1 Might}}` — la
condition est écrite. Mesuré au bon niveau : 68 déclenchées, 41 statiques **avec** condition,
38 résolutions de sort, 19 activées, et 33 statiques nues. Sur ces 33, la quasi-totalité est
juste — « Other friendly units have +2 » est un **filtre de cible**, pas une condition perdue.

La famille « pour chaque » est elle aussi déjà écrite : `binary`, `count` ou `stat_ref` selon
la carte, **`Kayle, Justified` comprise** — dont [`limits.md#empower`](limits.md#empower)
décrivait encore le défaut comme actuel, alors qu'il est réparé.

**Reste trois cartes**, détaillées dans [`limits.md#might-infidele`](limits.md#might-infidele) :
`Crimson Pigeons` et `Rage Amplifier` perdent une condition, `Friendship` perd une échelle.

### Ce qui a été livré, et pourquoi pas une correction de grammaire

`docs/CARDAST.md` tarife : « un site à trois cartes peut rester ; un site à quatre-vingts est
une décision en attente ». Trois branches de parseur pour trois cartes, c'est exactement le
cas particulier que `PROJECT_GUIDELINES.md` interdit — un concept nouveau étend un
dictionnaire, il n'est pas absorbé en cas particulier.

Ce qu'un site à trois cartes ne peut pas être, en revanche, c'est **silencieux** : aucune des
trois ne laisse de `_unparsedContext`, de diagnostic ni d'entrée au journal.
`RiftboundMightModifierFidelityTest` compare donc les deux listes complètes au corpus — une
quatrième carte apparue avec une extension rougit sans que personne y pense, une correction de
grammaire aussi.

<a id="etape-9-interdits"></a>
### Ce que l'étape n'autorise pas

- **Citer un ordre de grandeur comme une mesure.** C'est l'erreur qui a produit ce cadrage :
  une expression régulière sur le texte entier des cartes a donné « 35 », le compte exact en
  donne 3, et entre les deux le chiffre avait été recopié dans quatre docblocks de code.
- **Mesurer une propriété au niveau où elle n'habite pas.** `condition: null` sur un nœud
  modifier est un fait sans signification tant qu'on n'a pas regardé l'ability qui le porte.
- **Réparer trois cartes par trois branches.** Le tarif est écrit ; ce qui manquait n'était pas
  la correction mais la visibilité.

<a id="etape-10"></a>
## Étape 10 — le mulligan selon le **plan du deck** — **livrée** (2026-08-09)

> **Le journal de chantier a été replié ici et supprimé** (2026-08-09), selon son propre contrat :
> il portait le chemin — sept tâches, la pause du 2026-08-08 et ce que chacune a trouvé — et il
> disparaît quand l'étape est livrée. Cette section porte donc le cadrage d'origine **et** ce que
> la réalisation en a fait, dans cet ordre. Ce qui a été écarté du repliage est le découpage
> lui-même ; ce qu'il a produit est ci-dessous.

> **Hors prompt d'origine**, et née d'une mesure comme les étapes 7 à 9. Celle de
> l'[étape 6](#etape-6) : le critère qu'elle applique est **universel** — « la main tient au moins
> une carte jouable au tour 1 » — alors que les decks ne le sont pas. Un deck combo veut ses
> pièces, un aggro veut une menace à un coût, un contrôle veut une réponse ; aucun des trois ne
> juge une main d'ouverture sur la même question.

### Ce qui l'a révélée, chiffré

L'étape 6 a montré qu'**une seule rune** déplace le mulligan moyen d'une même liste de 1,833 à
1,444 ([`limits.md`](limits.md#on-the-play-decision)). Si un détail de ressource pèse autant, le
**plan** du deck pèsera davantage — et il n'entre nulle part dans la décision aujourd'hui.

<a id="etape-10-sature"></a>
**Et le critère sature — mesuré sur les 34 decks le 2026-08-08.** `openingHandKeep.keepable` va de
0,502 à 0,986, mais **20 decks sur 34 sont à 0,90 ou plus** : pour les deux tiers du corpus, le
critère répond « garde » neuf fois sur dix et ne discrimine donc presque rien. C'est ce qui
explique le +0,1404 que `keep` coûtait à l'étape 6 face à l'oracle.

Le classement dit plus que la distribution : **les quatre decks les mieux notés sont des decks
combo** — `Lux Infinite Combo` 0,983, `Endless Riches Jinx` 0,982, `Best Of Ivern Rqutrecht` 0,974,
`Lux Infinite 1` 0,967. Le critère est donc universel *et* le plus flatteur précisément pour les
decks dont le plan n'est pas le sien : dire qu'une main combo est gardable à 98,3 % dit que le deck
est bon marché, pas que la main sait exécuter la combo.

**Le sens de l'erreur en découle** : un critère par plan ne peut que faire *baisser* ces chiffres,
puisqu'il ajoute une exigence à une main qui satisfaisait déjà la seule qu'on lui posait. Une
hausse serait un défaut.

Le même chiffre dit une seconde chose, qui structure l'étape : un playbook **n'est pas unique par
deck**, il est [indexé](#etape-10-indexe).

### Les deux prises existent déjà, ce qui rend l'étape petite

- **`criterion` est déjà un champ nommé qui ne prend qu'une valeur.** `openingHandKeep` rend
  `'criterion' => 'at_least_one_playable_card'` : la douille est posée, aucune seconde ampoule n'a
  jamais été vissée.
- **« Les cartes qui comptent » est déjà une entrée déclarée.** `targetCards`, `combos` et `roles`
  sont des paramètres d'appelant ; `targetCards` vide signifie « tout le main deck », et le
  [KPI 3](kpi-draw.md#kpi-3) s'en sert déjà pour dire ce qu'un mulligan rapporte *vers une carte
  donnée*.

Ce qui manque n'est donc ni le vocabulaire ni le point d'entrée : c'est qu'une **politique** et un
**critère** puissent nommer le plan qu'ils servent.

<a id="etape-10-croise"></a>
### Le piège, et c'est tout le sujet

**Une politique qui garde pour le plan P, mesurée contre le plan P, a raison par construction.**
Ce n'est pas une mesure, c'est une tautologie — et l'étape 6 en frôle déjà une : sa politique
optimise « jouable au tour 1 » et sa mesure note « tient une carte jouable au tour 1 ». Ce qui la
sauve est que la valeur vient d'ailleurs — de la distribution de m et de l'écart à la forme close,
pas du taux lui-même.

Avec des critères par deck, ce n'est plus rattrapable par accident. **Politique et critère doivent
donc être séparables**, et le livrable est la table croisée plutôt que la diagonale :

| | critère « jouable T1 » | critère « pièces de combo » |
|---|---|---|
| politique générique | la ligne de base | *ce qu'un joueur générique coûte à un deck combo* |
| politique du plan | *ce que le plan coûte quand il se trompe* | la diagonale, sans intérêt seule |

Les deux cases utiles sont hors diagonale. Elles répondent à « quelle stratégie de départ ce deck
demande-t-il, et que perd-on à ne pas la suivre » — la question posée, et une que la couche
statique ne peut pas poser puisqu'elle ne décide rien.

**Mesurées le 2026-08-09** sur `Zed Lex 1` et sa chaîne `event:move_completed` : un joueur
générique coûte 0,031 en premier et **0,075 en second**, tandis que se tromper de point de la
courbe en coûte 0,124 — quatre fois plus que de ne pas jouer le plan du tout. Le tableau complet et
sa règle de lecture sont [plus bas](#etape-10-tableau).

<a id="etape-10-indexe"></a>
### Un playbook n'est pas unique — il est **indexé**

Un deck aggro ne s'ouvre pas de la même façon en premier qu'en second, ni contre un contrôle que
contre un autre aggro. « Le playbook du deck X » n'existe donc pas ; ce qui existe est une entrée
dans une table.

**Le premier axe est déjà mesuré, pas supposé.** L'[étape 6](#etape-6) a montré que la position
dans l'ordre du tour déplace le mulligan moyen d'une même liste de 1,833 à 1,444
([`limits.md`](limits.md#on-the-play-decision)), et sa mesure rend **déjà** quatre blocs — deux
sièges × deux positions. La structure d'indexation existe donc avant l'étape.

| Axe | État | Comment il entre |
|---|---|---|
| **position** (115, 487.7) | mesuré, et la mesure est déjà découpée dessus | le moteur la connaît |
| **archétype adverse** | hors de portée aujourd'hui | **entrée déclarée** de l'appelant, comme `extraDrawsByTurn` |

Le matchup est la couche 4 « Matchup & meta » de `PROJECT_GUIDELINES.md`, qui n'existe pas. Cette
étape s'arrête donc à *(deck, position)*, et accepte un archétype adverse **nommé par l'appelant**
sans jamais le déduire. Le déduire serait un verdict, et c'est l'interdit ci-dessous.

<a id="etape-10-pause"></a>
### La pause du 2026-08-08, et ce qu'elle a changé

**L'étape a été mise en pause à mi-parcours, et cette pause est le fait le plus utile qu'elle
produise.** Trois tâches étaient faites — le critère séparé et nommé, un second critère, le format
de playbook — quand son hypothèse d'entrée s'est révélée fausse : **un plan de deck ne s'écrit pas
à la main, il se dérive.** Pas l'archétype, qui reste un verdict déclaré, mais les **chaînes**, qui
sont des faits sur l'interaction de deux cartes et que l'AST portait déjà sans que rien les lise.
L'étape demandait donc son entrée à un humain faute d'un inventaire.

L'[étape 12](#etape-12) a été ouverte pour produire cet inventaire, et celle-ci a repris le
2026-08-09 quand il a existé. Les deux choses annoncées ont changé, et rien de ce qui avait été
livré n'a été jeté :

| Ce qui devait changer | Ce que c'est devenu |
|---|---|
| la **source** du contenu d'un playbook | il **nomme** une chaîne dérivée (`event:move_completed`) au lieu d'en écrire les cartes |
| son **critère** | une **distance** à une chaîne, publiée en courbe, au lieu d'une combo réunie |

---

<a id="etape-10-livre"></a>
### Ce que l'étape a produit

| Livrable | Ce qu'il porte |
|---|---|
| `MulliganCriterion` + `criterionName` | le critère est **séparable et nommé** — sans ça, la table croisée ne peut pas exister |
| `AtLeastOnePlayableCardCriterion` | le critère de l'[étape 6](#etape-6), enveloppé sans être réécrit |
| `HoldsComboPiecesCriterion` | la question du [KPI 6](kpi-combo.md#kpi-6) posée sur une main réalisée |
| `ChainDistanceCriterion` | la **distance** à une chaîne de l'[étape 12](#etape-12), publiée en courbe |
| `KeepsForPlanPolicy` | la politique **du plan** — la ligne qui manquait à la table croisée |
| `DeckPlaybook` + `{slug}.playbook.json` | le plan **déclaré**, indexé par position et par plan adverse |
| `riftbound:mulligan:cross` | le livrable : politiques × critères, la diagonale marquée comme telle |

```bash
php bin/console riftbound:mulligan:measure --deck1=… --deck2=… --mulligan1=keep --mulligan2=keep \
    --chain1="event:move_completed"          # la courbe d'une chaîne, un point par distance
php bin/console riftbound:mulligan:cross --deck="Zed Lex 1" --against="Zed Lex 1" \
    --chain="event:move_completed" --runs=20000
```

<a id="etape-10-criteres"></a>
### Trois critères, et ce que chacun a mesuré

**Le second critère n'a pas été choisi, le corpus l'a désigné** : les quatre decks que le critère
universel note le plus haut sont des decks combo. Sur `Lux Infinite Combo`, 6 000 parties :

| Critère | Valeur |
|---|---|
| `at_least_one_playable_card` (publié) | **0,983** |
| `all_combo_groups_in_hand:champion_gear` — en premier | **0,4225** |
| — en second | **0,4399** |

Validé contre la forme close — une main de 4 sur 39, 5 exemplaires, `1 − C(34,4)/C(39,4)` =
**0,4362** — et l'écart avec le KPI 6 est *nommé* plutôt que subi : celui-ci publie 0,5167, qui est
la même formule sur **5** cartes vues (la main plus la pioche du tour). Deux populations, pas un
désaccord.

**Le troisième mesure une distance, et la distance se publie en courbe.** Une chaîne n'est pas une
combo : en tenir la moitié n'est pas en tenir zéro, et demander « réunie ? » jette la seule
distinction qui compte. Comme une distance se couperait quelque part — un seuil choisi, interdit
ici — elle sort sur **tous** ses points, un critère nommé par valeur de `d`, comme les
`after[0..2]` des KPI 3 et 11. Sur `Zed Lex 1` et sa chaîne `event:move_completed`, 40 000
parties :

| Critère | en premier | en second | forme close |
|---|---|---|---|
| `chain_distance:…:d0` — les deux bouts | 0,1395 | 0,1301 | **0,1354** |
| `chain_distance:…:d1` — au moins un bout | 0,7081 | 0,7103 | **0,7112** |
| `at_least_one_playable_card` | 0,9531 | 0,9969 | 0,9539 / 0,9963 |

Trois retenues font que ces nombres veulent dire quelque chose :

- **le dernier point de la courbe n'existe pas** — une distance égale au nombre de rôles est
  satisfaite par toute main, main vide comprise, et publierait une colonne de 1,0 qui se lit comme
  un résultat. Refusée à la construction, comme une combo sans groupe ;
- **la distance se compte en rôles, jamais en cartes** — une main tenant les deux fournisseurs et
  aucun consommateur est à 1, pas à 0. Compter les cartes ferait paraître un deck jouant quatre
  exemplaires d'une extrémité plus proche de son plan qu'un deck jouant les deux ;
- **la forme close ne répond qu'à une question**, celle du KPI 11. La commande affichait un
  « écart » en regard de *tout* critère ; elle dit maintenant *« no closed form answers this
  criterion »* plutôt que d'emprunter celle du voisin.

Un piège a été évité au passage, et il avait déjà coûté un facteur 3 à 10 : **un groupe
`guaranteed` est le Chosen Champion**, qui part de la Champion Zone (108.3.d, 420.1.a) et n'est
donc jamais pioché. Le chercher en main ferait répondre « combo non réunie » sur une main qui la
réunit ([`verification.md`](verification.md#bugs-trouves)).

<a id="etape-10-playbook"></a>
### Le playbook déclaré : quatre décisions

- **Un fichier par deck, à côté de sa liste** (`Resources/Decks/{slug}.playbook.json`). « Quels
  decks ont un playbook » est un `ls`, un diff ne touche qu'un deck. La ligne de base vit dans un
  fichier unique par jeu pour la raison inverse : elle est *générée*, d'un coup.
- **Un vocabulaire fermé de quatre plans** — `aggro`, `control`, `combo`, `tempo` — et
  **`midrange` en est délibérément absent**. C'est un mot pour dire qu'un deck se situe *entre*
  plusieurs plans : il n'a pas de sens seul. Un deck qui en déclare deux **est** un midrange de
  ces deux-là, et `midrange aggro/combo` ne garde pas les mêmes mains que `midrange
  combo/control`. `DeckPlan` compose donc, et refuse trois archétypes : un deck qui fait tout est
  un deck dont le plan ne peut pas être réfuté. **Un archétype n'est pas une paire de domaines** —
  ceux-ci décident de la *forme* (courbe, couleurs, ce qu'on peut payer), pas de ce qu'on fait pour
  gagner.
- **La résolution est par spécificité, jamais par ordre de lecture.** Une entrée nommant les deux
  axes bat celle qui n'en nomme qu'un, qui bat le fourre-tout ; deux entrées sur le même couple
  sont refusées. Une case que personne n'a écrite répond `null` et **jamais** le fourre-tout :
  « ce deck n'a pas de plan écrit pour être en second contre un combo » est une réponse.
- **Le sideboard n'est pas modélisé, et c'est écrit pour que l'omission soit une décision** : la
  couche traite déjà une substitution comme produisant une composition *différente*, donc un
  playbook d'après-sideboard est un second playbook, pas un champ sur celui-ci.

<a id="etape-10-information"></a>
### La règle qui a le plus de conséquences : le plan adverse n'est pas connaissable

En match sanctionné l'adversaire enregistre une liste, mais **son main deck reste privé**. Son plan
n'est donc pas lisible, et `against` ne peut pas être une recherche : c'est une **croyance** —
« quand je pense affronter ceci » — fournie par qui pose la question.

C'est la règle que `MulliganView` tient une couche plus bas, et elle est tenue par le même moyen :
**l'API n'offre pas le coup interdit**, plutôt que de compter sur la discipline. Aucune classe de
`Game/Decision/Playbook/` n'accepte un `Deck`, et un test balaie le répertoire par réflexion pour
le dire. Le premier jet de ce garde **ne faisait aucune assertion** — sa boucle ne trouvait rien et
PHPUnit l'a signalé comme *risky* ; il compte désormais ce qu'il a inspecté, parce qu'un garde qui
passe sur le vide passe pour la mauvaise raison.

<a id="etape-10-tableau"></a>
### La table croisée — le livrable

Il manquait la moitié du croisement : `keep` et `unplayable_first_turn` servent le **même** plan
implicite, donc la table n'avait qu'une colonne de politiques. `KeepsForPlanPolicy` garde si le
plan tient et creuse sinon **en jetant ce qui ne sert pas le plan** — y compris une carte
parfaitement jouable, ce qui est exactement la différence mesurée. Trois décisions la tiennent :
elle **pose la question du critère** au lieu de la réécrire (un prédicat maison ferait porter
l'écart sur deux *définitions*), ce qu'elle jette est **déclaré** et vient de la même dérivation
que le critère, et **son nom cite le critère** — d'où une diagonale lisible à l'œil.

`Zed Lex 1`, chaîne `event:move_completed`, 20 000 parties par case, **en premier** :

| politique \ critère | `at_least_one_playable_card` | chaîne `d0` | chaîne `d1` |
|---|---|---|---|
| `keep` | 0,9549 | 0,1385 | 0,7111 |
| `unplayable_first_turn` | 0,9910 | 0,2426 | 0,8441 |
| `keeps_for:…:d0` | 0,9907 | **0,2733** = | 0,8573 |
| `keeps_for:…:d1` | 0,9886 | 0,1491 | **0,8573** = |

<a id="etape-10-colonne"></a>
**On lit une colonne, jamais une ligne**, et c'est la seule règle de lecture de cette table. Deux
politiques sous un même critère répondent à la **même** question : leur écart est une mesure. Deux
critères sous une même politique répondent à **deux** questions : leur écart n'est pas une
quantité, c'est un changement de sujet. La commande ne calcule donc aucune valeur par ligne, et il
n'existe nulle part de « meilleure politique toutes colonnes confondues » — ce serait le score de
synergie que le dossier interdit, déguisé en tableau.

Ce que les cases hors diagonale disent, colonne `d0` :

| Question | En premier | En second |
|---|---|---|
| ce qu'un **joueur générique** coûte à ce plan | 0,0307 | **0,0751** |
| ce que le plan coûte **quand il se trompe** de point | 0,1242 | 0,1259 |
| ce que le plan coûte sur le critère générique | 0,0003 | 0,0003 |

1. **Jouer pour la chaîne est quasi gratuit** — 0,0003 de jouabilité perdue pour 3 à 8 points
   d'assemblage gagnés. La politique du plan domine sur ce deck, ce qui n'était pas acquis
   puisqu'elle jette des cartes jouables.
2. **Se tromper de point de la courbe coûte quatre fois plus cher qu'un joueur générique.**
   `keeps_for:d1` cesse de creuser dès qu'elle tient *une* extrémité : mesurée sur `d0`, elle fait
   **pire que quelqu'un qui ne joue pas le plan du tout**.
3. **Le coût du joueur générique dépend du côté**, et il est 2,4 fois plus élevé en second : avec
   trois runes presque tout est jouable, donc `unplayable_first_turn` creuse moins, donc creuse
   moins vers la chaîne. C'est précisément pourquoi l'[étape 6](#etape-6) interdit de moyenner les
   deux côtés.

Une égalité parfaite figure dans ce tableau et **c'est une propriété, pas un bug** : les deux
politiques de plan rendent le même chiffre en colonne `d1`, parce qu'une politique du plan ne met
jamais de côté une carte du plan — une extrémité tenue ne peut plus se perdre.

<a id="etape-10-gardes"></a>
### Les gardes, et le seul qu'aucune mutation ne casse

**Les critères n'avaient aucun balayage.** Les politiques en avaient un depuis l'étape 6 ; les
critères n'avaient qu'un test nominatif sur le premier, c'est-à-dire une liste d'un. Le pendant
existe désormais et tient cinq propriétés : trois arguments à `isSatisfied` et pas un quatrième, une
source qui ne nomme ni `Boardgame` ni `Zone` ni une entité (**un critère qui lit l'ordre du paquet
est un oracle**, et le nombre serait faux dans le sens flatteur), la pureté, l'unicité des noms, et
le fait qu'un critère bâti sur un plan **porte ce plan** dans son nom.

Deux détails le distinguent d'une liste déguisée : la famille « bâti sur un plan » se reconnaît
**par la signature**, et **un garde qui ne sait pas construire quelque chose échoue au lieu de
sauter** — sinon il ne garde que ce qu'il connaissait déjà.

**Ce dont la table croisée dépend entièrement a été vérifié plutôt que supposé** : chacune de ses
douze cases fixe la politique de l'adversaire, donc si ce choix perturbait notre siège, la table
comparerait des parties différentes en croyant comparer des politiques. Un test change la politique
adverse et exige que notre mesure soit identique, objet pour objet, sur un deck mixte exprès.

**Ce garde-là n'est cassable par aucune mutation d'une ligne, et c'est une information.** La
propriété ne tient pas qu'au nom des flux d'aléa : `RiftboundGameSetup` tire les **deux** mains
d'ouverture avant que le moindre mulligan soit décidé, donc notre main est déjà une fonction pure
de (graine, siège) quand l'adversaire choisit. Seul un **réordonnancement** du setup le casserait,
et c'est ce que le garde verrouille pour la suite.

Les autres ont été vérifiés par mutation, dix en tout sur les trois séances. Les plus parlantes :

| Mutation | Ce qu'elle simule |
|---|---|
| la distance compte des **cartes** au lieu de rôles | un deck à quatre exemplaires d'une extrémité paraît proche de son plan |
| la distance triviale (`d` = nombre de rôles) est autorisée | une colonne de 1,0 qui se lit comme un résultat |
| la politique du plan jette aussi les cartes du plan | creuser vers un plan en s'en éloignant |
| elle réécrit la question au lieu de la poser au critère | l'écart porte sur deux définitions |
| son nom ne cite plus le plan | la diagonale devient invisible |
| un critère va chercher une `Zone` | l'oracle déguisé |
| un paramètre de constructeur inconnu du balayage | un critère sort du garde en silence |

<a id="etape-10-trouve"></a>
### Ce que l'étape a trouvé sans le chercher

- **Aucune combo du corpus n'est déclarée.** 124 combos, toutes dérivées — 80 `recursion`, 23
  `default`, 21 `tribal`. Celle mesurée sur `Lux Infinite Combo` est sa seule combo, et sa source
  est `default` : la paire champion × gear que la règle 103.3.a décrit, le repli faute de mieux.
  Le 0,43 ci-dessus **valide donc le critère et ne décrit pas encore le plan du deck**.
- **Un chiffre publié s'était périmé, et rien ne pouvait le dire.** `make deck-remeasure` annonce
  sa couverture ; `verification.md` publiait « 47 sur 61 », périmé de six colonnes. La ligne de
  couverture n'est pas un tableau balisé, donc la remesure ne la mesure pas : **`--coverage` mesure
  la documentation, et personne ne mesure `--coverage`.** Corrigé, et la limite est écrite là-bas.
  Piège à connaître au passage : un titre contenant le mot « corpus » fait entrer son tableau dans
  le dénominateur, quel qu'en soit le contenu.
- **Le critère de chaîne est aveugle au côté**, par construction : il ignore les ressources, donc
  il rend le même nombre des deux côtés là où le critère de jouabilité les sépare franchement
  (0,9531 contre 0,9969). Ça ne dit pas que le côté n'a pas d'importance — l'étape 6 a mesuré le
  contraire — ça dit que *ce critère-là ne peut pas le voir*, ce qu'une politique, elle, peut.
- **Il y a maintenant deux familles de politiques**, et le balayage l'a découvert en rougissant :
  une politique bâtie sur un plan ne se résout pas depuis son seul nom, puisque ce plan vient d'une
  dérivation sur un deck. L'exigence n'a pas été levée mais **remplacée** — ce qui ne peut pas se
  relire doit citer son plan dans son nom.
- **L'étape 4 ne bloquait pas celle-ci**, contrairement à ce que le hors-périmètre de l'étape 11
  affirmait. Ce que l'étape 10 lui emprunte est son *principe* — un archétype est un prior déclaré,
  jamais un verdict — et non son livrable, qui est un classifieur. Un playbook **déclaré** n'a pas
  besoin d'être classé : il est écrit par quelqu'un. Les deux étapes se rejoignent sur la règle,
  pas sur l'ordre.

<a id="etape-10-reste"></a>
### Ce qui reste ouvert

**Aucun playbook du corpus n'est écrit**, et c'est volontaire : un plan de deck est une
connaissance de jeu, et l'inventer serait exactement ce que cette section interdit. Le format, le
vocabulaire, le lecteur et les gardes sont là ; `ls` répond « aucun deck ne déclare de plan », ce
qui est la vérité d'aujourd'hui. Les deux seuls fichiers existants sont des fixtures de test, et le
répertoire est fait pour rester clairsemé longtemps.

Conséquence directe : la table croisée se lance aujourd'hui avec une chaîne **nommée en ligne de
commande**. Le jour où un playbook déclare la sienne, c'est lui qui la fournira — le chemin est
câblé, il attend son contenu.

<a id="etape-10-refuter"></a>
### Réfuter un playbook est permis ; l'ajuster sur un score ne l'est pas

La distinction est fine et elle décide de tout, donc elle s'écrit :

| | Qui réécrit le playbook | |
|---|---|---|
| **Ajuster** les priorités pour maximiser un taux mesuré | un optimiseur, depuis un score | **interdit** — le playbook finit par décrire le simulateur |
| **Réfuter** un playbook déclaré qui ne fait pas ce qu'il annonce | un humain, depuis un rapport | **permis, et attendu** |

Le second est la doctrine de ce dossier : l'[étape 9](#etape-9) s'est démentie, et le cadrage de
l'[étape 6](#etape-6) a été démenti par sa propre mesure. Un playbook qu'une simulation contredit
est un playbook à réécrire, pas une simulation à faire taire.

La séparation est déjà **architecturale** et n'est pas à inventer : `Core/Optimizer/` ajuste des
`HeuristicWeight`, jamais un prior déclaré (`.agent/ai.md`). Les deux vivent sur des axes
différents pour cette raison exacte.

<a id="etape-10-matiere"></a>
### La matière première existe déjà, et elle n'est pas une spécification

Six descriptions de deck sont conservées **hors dépôt**, dans `.local/DeckGuide/` (gitignoré par
`*.local`), une par liste du corpus : `ambessa_fox_and_wolf`, `leblanc_tempo_primer`,
`teemo_turbo_tempo`, `voilbear_dragon_storm`, `zed_lex_1`, `zed_look_at_the_moves`. Ce sont des
**transcriptions de guides vidéo**, de 11 à 88 lignes.

Elles contiennent déjà, en prose, à peu près ce qu'un playbook demande :

| Ce qu'on y trouve | Exemple (`zed_lex_1`) |
|---|---|
| une règle de garde nommée | *« la carte impérative… le Seal — que tu en aies un, deux ou trois, tu les gardes tous »* |
| une priorité de fin de partie | *« si jamais tu la vois, tu es quasiment obligé d'au moins en récupérer une »* |
| des priorités par phase | mettre des cartes au trash tôt, poser Rhasa et Battering Ram ensuite |
| un axe de position | *« lorsque tu joues en second, tes cartes prennent une autre dimension »* |
| des matchups | facile contre ce qui s'installe lentement, difficile contre qui monte et défend un battlefield |

**Trois précautions, et elles décident de l'usage qu'on peut en faire.**

1. **Ce ne sont pas des sources, et le dépôt ne peut pas les citer.** `.local/` est gitignoré : un
   playbook qui s'y référerait pointerait vers un fichier qu'un clone n'a pas. Ce qui est retenu
   d'un guide doit être **réécrit dans le dépôt**, sous la responsabilité de qui l'a lu.
2. **Elles se trompent.** `zed_lex_1` annonce Rhasa *« jouée pour zéro »*, ce que la règle dément —
   son texte ne réduit que l'`energy`, et le Power de 1 est irréductible
   ([étape 11](#etape-11-monnaies)). Une transcription situe un axe ; elle ne fixe jamais un
   nombre.
3. **Elles décrivent parfois autre chose que la liste.** Le guide de `zed_lex_1` parle de « Zed
   Miracle » en général et recommande un battlefield que la liste ne joue pas. Le recouvrement se
   vérifie, il ne se suppose pas.

Ce que ces six fichiers prouvent en revanche, et qui vaut d'être noté : **un playbook déclaré n'est
pas un objet à inventer**, quelqu'un l'écrit déjà en français pour chaque deck qu'il joue. L'étape
consiste à lui donner un vocabulaire fermé et une place dans le dépôt, pas à créer le besoin.

### Ce que l'étape n'autorise pas

- **Dériver le plan du deck.** Un playbook est un **prior déclaré, jamais un verdict** — c'est
  l'[étape 4](#etape-4) mot pour mot, et les deux étapes se rejoignent ici. Deviner l'archétype
  pour en déduire un mulligan cumulerait deux inventions. *Réfuter* un plan déclaré reste permis,
  et c'est [la distinction ci-dessus](#etape-10-refuter).
- **Un critère anonyme.** Comme une politique : sans son nom, deux valeurs mesurées sous deux
  plans différents seraient comparées comme si elles répondaient à la même question. `criterion`
  existe précisément pour porter ce nom.
- **Sommer deux critères.** « Tenir une pièce de combo » et « tenir une carte jouable » ne sont pas
  deux mesures d'une même chose, et une moyenne des deux ne décrirait aucun deck — le troisième
  interdit du dossier, appliqué ici.
- **Oublier le côté.** L'étape 6 a montré que la position dans l'ordre du tour clefe une mesure
  ([le côté clefe une mesure](#etape-6-cote)). Un critère par plan doit se mesurer sur les deux côtés,
  sans quoi il refera l'erreur qu'elle a corrigée.

<a id="etape-11"></a>
## Étape 11 — le coût **imprimé** n'est pas le coût payé — **livrée** (2026-08-07)

> **Le journal de chantier a été replié ici et supprimé** (2026-08-07), selon son propre contrat :
> il portait le chemin — six tâches, la décision à trancher en ouverture, ce que chacune a trouvé —
> et il disparaît quand l'étape est livrée. Cette section porte donc le cadrage d'origine **et** ce
> que la réalisation en a fait, dans cet ordre. Ce qui a été écarté du repliage est le découpage
> lui-même : l'ordre des tâches était un sujet de l'étape, son résultat est ci-dessous.

> **Hors prompt d'origine**, née d'une carte : `Rhasa the Sunderer`, coût imprimé **10**, dans une
> liste dont 56 % des cartes sont payables au tour 1. Son texte dit *« I cost 1 less for each card
> in your trash »*, et `getConvertedCost()` ne lit que la colonne.

### La mesure

`cost_modifier` dans les artefacts CardAst, par cible :

| `appliesTo` | nœuds | cartes distinctes |
|---|---|---|
| `own_play_cost` | 35 | **27** |
| `matching_play_cost` | 14 | 11 |
| `ability_activation_cost` | 9 | 7 |
| `optional_additional_costs_paid` | 3 | 1 |
| `matching_keyword_additional_cost` | 1 | 1 |

Des 35 nœuds sur le coût propre : **26 plats, 9 échelonnés**. Et la liste est triée comme la haute
courbe — 12, 10, 10, 10, 10, 9, 8, 7, 7, 6, 6, 6 — c'est-à-dire **exactement les cartes
qu'`isPayable` écarte en premier**.

<a id="etape-11-lecteur"></a>
### Ce qui manque est un lecteur, pas une donnée

L'AST modélise déjà tout, `Rhasa` sans un seul diagnostic :

```json
{ "kind": "cost_modifier", "appliesTo": "own_play_cost", "direction": "decrease",
  "reductionPerMatch": { "kind": "resource", "resource": "energy", "amount": 1 },
  "countedBy": { "kind": "count", "of": { "zone": { "zoneId": "trash" } } },
  "minimumCost": null }
```

**C'est la leçon des [étapes 8](#etape-8) et [9](#etape-9) une troisième fois** : la donnée est
écrite, rien ne la lit. `getConvertedCost()` lit `max(energy, power)` sur la ligne de carte, et
`isPayable` s'en sert pour les [KPI 8](kpi-resources.md#kpi-8), [10](kpi-resources.md#kpi-10) et
[11](kpi-resources.md#kpi-11) — et `TurnOnePlayability` pour la politique de mulligan de
l'[étape 6](#etape-6). **`unplayable_first_turn` écarte donc des cartes qui ne sont pas
injouables.**

<a id="etape-11-monnaies"></a>
### La règle d'implémentation, et les deux façons de la rater

Une réduction vise **une monnaie nommée**, jamais le coût converti. Mesuré sur les 35 nœuds :

| monnaie visée | nœuds |
|---|---|
| `energy` | 32 |
| `power` **avec domaine** | 17 |
| `power` sans domaine | 2 |

`Atakhan` figure dans deux lignes : une carte peut réduire les deux.

**Il faut donc réduire composante par composante, puis recalculer `max(E′, P′)`.** Les deux
raccourcis tentants tombent sous le troisième interdit du dossier — *ne jamais sommer deux
monnaies* :

- **soustraire du converti** : Rhasa donnerait 10 − 10 = **0**, alors que la vraie réponse est
  `max(0, 1)` = **1 rune, et du bon domaine**. Son texte ne réduit que l'`energy` ; le Power de 1
  est irréductible, et se paie en recyclant une rune de son domaine (164.2.b). Elle n'est
  **jamais** gratuite ;
- **ignorer le domaine** : réduire « 1 Power de Chaos » n'est pas réduire « 1 rune ». 17 nœuds
  sur 35 sont domaine-spécifiques.

<a id="etape-11-perdu"></a>
### Ce qui est réellement perdu — ~~deux cartes~~ **onze**, toutes dans le même sens

> **Cette section a été écrite avant d'instrumenter, et elle sous-estimait d'un facteur cinq.**
> Elle est gardée telle quelle jusqu'au trait, parce que ce qu'elle affirmait *sur ces deux
> cartes-là* est exact et que c'est le raisonnement qui a fait câbler le journal. Le compte réel
> est [après le trait](#etape-11-onze).

Sur les **14 réductions échelonnées** du corpus, **12 portent leur ensemble compté** —
`Rhasa` dit bien `zone: trash, owner: controller`. Deux ne le portent pas, et zéro diagnostic
sur l'une comme sur l'autre :

| Carte | Texte | Ce que l'AST garde | Sens de l'erreur |
|---|---|---|---|
| `Battering Ram` | « for each card **you've played this turn** », *to a minimum of 1* | `count` de ⟨rien⟩, `minimumCost: null` | un compte d'**événement** rendu comme un compte de zone |
| `Shadowblade Lurker` | « for each card **with my name in your trash** » | `count` de ⟨rien⟩ | zone **et** filtre de nom perdus → **surcompte** la trash entière |

`Needlessly Large Yordle` fait pourtant correctement `event_count` sur une formulation voisine :
**la grammaire a la bonne forme et en choisit une mauvaise sur deux cas**, ce qui rend le défaut
petit et localisé plutôt que structurel.

**Et les trois rapports de santé sont à zéro, journal frais compris.** Vérifié le 2026-08-06 après
une régénération complète — strictement no-op, 0 fichier différent sur 1 180, 100 % des cartes
résolues :

```
report-unresolved  0        report-unparsed  0        report-gaps  0 cas sur 9 catégories
                                                      dont SILENT_DISCARD 0, journal du jour
```

Ce n'était donc pas un journal périmé : **la branche qui laisse tomber ces champs n'est pas câblée
à `AstDiscardJournal`**. Le `CLAUDE.md` racine énonce déjà la règle — « si vous ajoutez une branche
qui consomme et ne stocke rien, enregistrez-la là, ou la perte redevient invisible ». Le correctif
est donc connu et nommé avant d'être écrit, et il précède la correction de la grammaire : instrumenter
d'abord, pour que le compte soit su.

Les deux se trompent par des chemins **différents**, et c'est ce qui interdit de les traiter d'un
seul correctif : `Battering Ram` perd un plancher pendant que `Shadowblade Lurker` élargit
l'ensemble compté. Le `minimumCost`, lui, est **invisible aux trois rapports par construction** —
aucun ne cherche un champ de schéma resté `null` alors qu'il devrait être rempli.

---

<a id="etape-11-onze"></a>
### Le compte, une fois la branche instrumentée — 2026-08-07

Trois sites d'enregistrement sur `DynamicCostReductionParser`, régénération strictement no-op
(0 fichier différent sur 1 180), `report-unresolved` et `report-unparsed` toujours à zéro :

```
::trailingClause   9 cartes / 11 occ.      ::countedSet   2 cartes / 2 occ.
::minimumCost      1 carte  /  1 occ.      report-gaps    3 cas, tous SILENT_DISCARD
```

Les deux sites que cette section prévoyait rendent **exactement** les deux cartes annoncées. Le
troisième — la queue de phrase que la méthode dépassait sans la regarder, un site que le cadrage
n'avait pas demandé — en rend **neuf de plus** : quatre perdent une condition finale entière, deux
perdent leur restriction de zone (par une branche écrite pour ça et **jamais atteinte**), trois
perdent le mot `instead` et voient donc leurs paliers se cumuler au lieu de se remplacer. Le détail
carte par carte est [plus bas](#etape-11-douze), la vérification par mutation
[aussi](#etape-11-mutation).

**Le sens de l'erreur est uniforme** : les onze font lire la carte moins chère qu'elle n'est.
Ce que la section précédente appelait « en sens opposés » était une lecture de deux cartes ; sur
onze, il n'y a qu'un sens, et c'est celui qui confirme que les valeurs publiées sont des planchers.

La leçon n'est pas que le cadrage s'était trompé de compte — c'est qu'**un cadrage ne peut pas
compter**. Les deux cartes avaient été trouvées à la lecture ; les neuf autres n'ont été trouvées
par personne, ni par les trois rapports, ni par l'inspection qui a produit cette section. Seul un
site d'enregistrement posé là où la méthode abandonne des mots a pu les dire.

**Corrigées le même jour, 12 artefacts sur 1 180** — les 11, plus `Spiderling` que le correctif du
nom emporte. Les trois compteurs tombent à 0, 0 et 1 ; `report-unresolved` et `report-unparsed`
restent à zéro. La carte qui reste est `Undying Loyalty`, dont la condition porte sur un choix fait
plus tard dans le même sort : la représenter demanderait un nœud que rien ne sait construire, et
l'envelopper quand même aurait échangé une perte silencieuse contre une régression de
`report-unresolved`. Elle reste donc **chiffrée au journal**, ce qui est le seul état honnête.

Deux choses en sont sorties qui n'étaient pas dans le périmètre. Le filtre de nom n'a demandé
**aucun changement de schéma** — `sharesNameWithSource` existait, câblé en un seul point écrit à la
main — et le corriger dans le parseur partagé répare deux cartes qui n'ont pas de coût du tout. Et
un **nouveau site** est apparu, `InEffectConditionParser::existenceQualifier`, 6 cartes : poser une
condition partielle sans l'instrumenter aurait fait taire le journal sur `Keeper of Law` et publié
une réponse incomplète comme complète — l'échec exact que cette étape existe pour fermer.
Détail : [les douze artefacts](#etape-11-douze), [le nom](#etape-11-nom), [le correctif
partiel](#etape-11-partiel).

<a id="etape-11-douze"></a>
### Les douze artefacts corrigés, et les quatre défauts distincts

Onze cartes fausses, plus `Spiderling` que le correctif du nom emporte : **12 artefacts sur 1 180**,
et pas un de plus. Les trois compteurs du journal de run passent de 2/1/9 à 0/0/1.

| Défaut | Ce qui est écrit maintenant |
|---|---|
| un compte d'**événement** rendu comme un compte de zone | `Battering Ram` : `event_count` sur `card_played`, acteur `controller`, portée `this_turn` — et son plancher `minimumCost` enfin lu, parce qu'il était derrière les quatre mots qu'on ne consommait pas |
| zone **et** filtre de nom perdus | `sharesNameWithSource: true` + `zone: trash/controller` sur les trois cartes qui écrivent « with my name » |
| une **condition finale** entière perdue | six `conditional` : deux pour la zone, trois pour une condition, [une branche morte réveillée](#etape-11-morte) |
| `instead` perdu | paliers bornés — `[3,6)`, `[6,11)`, `[11,∞)` sur `Master Yi` ; le palier 16, qui est une permission et ne dit pas `instead`, n'est pas touché |

<a id="etape-11-morte"></a>
### Une branche morte, écrite pour un cas qu'elle n'atteignait pas

`Void Drone` et `Drag Under` avaient un correctif écrit, commenté et argumenté : la clause
*« to play from anywhere other than your hand »* devait produire un `conditional` niant
`was_played_from_hand`. **Elle ne s'exécutait jamais.** Le pas qui consomme `to play` passe quarante
lignes plus haut, donc la queue commence à `from` et ne pouvait pas égaler le motif de huit tokens
attendu. Zéro diagnostic, un correctif présent, et l'artefact disant l'inverse de ce qu'il annonce.

C'est la même erreur que le [piège des `costs` au pluriel](#etape-11-interdits) plus bas : une
affirmation vérifiée contre une **intention** plutôt que contre une **sortie**. Elle a été trouvée
par le site d'enregistrement que le cadrage n'avait pas demandé, pas par une relecture.

<a id="etape-11-nom"></a>
### Le nom d'une carte n'est pas son identifiant — 179 noms, 424 cartes

`SelectorFilterNode.sharesNameWithSource` **existait déjà**, ajouté pour `Consuming Curse`
(« for each card with **this** name in your trash ») et joignable depuis un seul point écrit à la
main. Les trois cartes qui disent « **my** name » ne l'atteignaient pas et comptaient donc la trash
entière. Le correctif est dans `TargetPhraseParser`, donc partagé : `Shadow Assassin` (qui perdait
**aussi** sa zone) et `Spiderling` sont réparés au passage, alors qu'aucune des deux n'a de coût.

**Ce champ ne peut pas se résoudre par un identifiant, et le corpus dit pourquoi** : 179 noms sont
portés par plus d'un id, soit **424 cartes** — arts alternatifs et réimpressions. `Kai'Sa, Survivor`
est `ogn-039-298`, `ogn-039a-298` et `ven-sp1-006` : mêmes règles, même nom, trois ids. Un lecteur
qui clefferait par id en manquerait les deux tiers. C'est l'identité de la règle 103.3.b — « up to
3 copies of the same **named** card » — et elle a deux conséquences hors grammaire :

- `RiftboundDeckLegality::copyLimit` **comptait déjà par nom**, avec son raisonnement écrit
  (« compter par id laisserait passer un deck illégal contenant six exemplaires du même sort en
  deux éditions »), Chosen Champion inclus (103.3.b.1) et `Spiderling` exempté par la règle 002.
  Rien à corriger ;
- `RiftboundDeckCompositionBuilder` clefait la composition **par `originId`**. Un deck portant deux
  impressions d'un même nom aurait donc été tiré comme deux populations hypergéométriques —
  `P(2 exemplaires)` et `P(1)` là où le joueur en a trois. Aucun deck du corpus ne le déclenche
  (mesuré en base : 0), et un test ne pouvait pas s'en assurer puisque `make db-test` n'importe pas
  les listes. Constater la coïncidence aurait été plus faible que la supprimer : le regroupement se
  fait désormais par nom, no-op aujourd'hui et juste le jour où ça ne l'est plus.

La formulation se teste à **deux positions**, parce que le corpus l'écrit aux deux : avant la zone
(`a card with my name IN YOUR TRASH`) et après le qualificatif de lieu (`each other unit you
control HERE with my name`). Une seule position essayée d'abord a coûté son filtre à `Spiderling`,
et c'est le **diff de corpus** qui l'a vu — aucun test, aucun rapport.

<a id="etape-11-partiel"></a>
### Un correctif partiel doit rester visible — le site `::existenceQualifier`

`Keeper of Law` dit « if you control a battlefield **with exactly two units there** ».
`InEffectConditionParser` lit la condition et **ignore le `consumed` de son parseur de cible**,
exactement comme le faisait la réduction de coût : il en sort « if you control a battlefield », vrai
bien plus souvent que la carte ne l'autorise.

Poser le `conditional` sans rien d'autre aurait fait taire le journal sur cette carte et publié une
réponse partielle comme une réponse complète — **le mode d'échec même de cette étape**. La branche a
donc été instrumentée là où la perte a lieu, avant d'être utilisée : **6 cartes** sur tout le
corpus, un chiffre que personne n'avait. Corriger cette condition-là n'est pas dans cette étape ;
la mesurer, si.

<a id="etape-11-reste"></a>
### Ce qui reste ouvert : une carte, et c'est délibéré

`Undying Loyalty` : « This costs [E]2 less **if you choose a Bird, Cat, Dog, or Poro** » — une
condition portant sur un choix fait plus tard dans le même sort. `InEffectConditionParser` ne la
reconnaît pas et rend un nœud `unresolved`.

L'envelopper aurait échangé une perte silencieuse contre une régression de `report-unresolved`, qui
est à zéro sur tout le corpus. Le branchement ne pose donc le `conditional` **que si la condition se
résout**, et la carte reste une entrée chiffrée et nommée du journal de run. C'est aussi pourquoi le
lecteur l'étiquette `no_gate_in_artifact` et **jamais « inconditionnelle »** : sa condition est
imprimée sur la carte et absente de l'artefact, et écrire « inconditionnelle » transformerait un
manque mesuré en affirmation fausse.

<a id="etape-11-mutation"></a>
### La discipline qui a tenu toute l'étape : la mutation

Un site d'enregistrement vert ne prouve pas qu'il enregistre, un test vert ne prouve pas qu'il
attrape. Chaque affirmation de cette étape a donc été vérifiée en **réintroduisant** le défaut :

- neutraliser la branche `and enter ready` fait apparaître `Monch` dans `::trailingClause` — le
  site réagit à une perte **nouvelle**, il ne récite pas une liste ;
- vider la liste des queues reconnues allonge l'échantillon de `Battering Ram` **sans faire réagir
  aucune autre carte** — la troncature sert donc à quelque chose ;
- six défauts réintroduits dans le lecteur et la composition font rougir **six gardes distincts**,
  et quatre mutations posées ensemble donnent exactement quatre échecs : aucun garde n'attrape le
  défaut d'un autre, aucun ne dort.

Une contre-vérification vaut mieux qu'une mutation quand elle est possible : le site `::minimumCost`
a été confronté au corpus entier — **6 cartes énoncent un plancher de coût**, 5 le portent, seule
`Battering Ram` ne l'avait pas. Le site était donc complet, ce qu'aucune mutation n'aurait dit.

<a id="etape-11-gardes"></a>
### Les gardes : des fixtures pour les formes, le corpus pour la réalité

Douze tests, dans `RiftboundCostFloorReaderTest` et `RiftboundPrintingsShareOneNameTest`.

La coupure n'est pas cosmétique : **les artefacts sont gitignorés**. Un garde qui ne vivrait que
dans le balayage de corpus cesserait de garder sur un clone frais, en silence. Huit fixtures neuves
portent donc les formes — une réduction échelonnée sur l'Energy, un plancher énoncé, un compte avec
filtre de nom, une réduction de Power nommant un domaine étranger puis un domaine propre, trois
paliers exclusifs, un compte borné par ses tags, une augmentation — et tournent partout.

Le balayage, lui, affirme des **invariants** et non des valeurs : plancher jamais négatif, jamais
au-dessus du coût imprimé, jamais publié sans que sa barrière soit nommée. Des valeurs dans un
balayage devraient être réécrites à chaque extension ; elles vivent dans les fixtures.

<a id="etape-11-lecteur-ecrit"></a>
### Le lecteur : un plancher et son fait générateur

La question d'ouverture — modifier `isPayable` ou vivre sur un axe séparé — a été retirée par une
mesure plutôt que tranchée par un arbitrage :

| Ce qui conditionne la réduction | nœuds | cartes |
|---|---|---|
| une **condition** | 17 | 12 |
| une **quantité comptée** | 9 | 9 |
| un **coût additionnel optionnel** — donc un choix du joueur | 5 | 4 |
| une **statistique de plateau** | 1 | 1 |
| un **événement déclencheur** | 2 | 2 |
| **rien** | 1 | 1 |

La dernière ligne est `Undying Loyalty`, c'est-à-dire précisément la carte dont la condition est
imprimée et [non représentable](#etape-11-reste). **35 sur 35** : aucune réduction de ce corpus ne
baisse un coût imprimé toute seule, et modifier `isPayable` aurait demandé d'inventer, pour chaque
carte, l'hypothèse que ce projet interdit d'inventer.

Aucune réduction ne baisse donc un coût imprimé toute seule, et modifier `isPayable` aurait demandé
d'inventer 35 hypothèses. `RiftboundCostFloorReader` publie une **borne**, sur son propre axe,
exactement comme `payable` au [KPI 20](kpi-permission.md#kpi-20) et `maxUses` à la borne d'usage :
le coût si la réduction est pleinement active, **et ce qu'il faut pour l'atteindre**. Un plancher
seul serait creux — « Rhasa coûte 1 » est faux sans « avec dix cartes au trash ».

```
Rhasa the Sunderer   E10/P1 =10  ->  E0/P1 =1   count x10 (zone=trash)
Battering Ram         E5/P0 = 5  ->  E1/P0 =1   event x4  (card_played/this_turn)
```

**Aucune valeur publiée ne bouge** : rien n'en dérive de probabilité, et c'est le point. Les trois
erreurs que le passage sur les 29 cartes a corrigées — des paliers cumulés, un compte borné traité
comme infini, un `needed` aveugle au Power — sont [juste après](#etape-11-lecteur-faux).

<a id="etape-11-lecteur-faux"></a>
### Écrire le lecteur ne suffisait pas ; le passer sur les 29 cartes, si

Trois erreurs de sa première version, aucune trouvée par relecture, **toutes dans le même sens** —
un plancher trop bas, c'est-à-dire une carte trop bon marché.

| Ce qui n'allait pas | Ce que ça donnait | Corrigé en |
|---|---|---|
| les paliers `[Level N]` étaient **cumulés** | `Master Yi` à **0** au lieu de 6, `Concentrate` à 0 au lieu de 1 | ne retenant que le **meilleur** palier : les avoir rendus disjoints dans la grammaire ne sert à rien si le lecteur les resomme |
| tout compte était traité comme **non borné** | `Daisy!` à 0 alors que la carte compte **4 tags nommés** et ne peut pas descendre sous 5 | lisant le plafond que `tag_coverage_count` énonce |
| `needed` ne suivait que l'**Energy** | rien pour `Commander Ledros`, qui réduit du **Power** | suivant la monnaie qui bouge réellement |

La première est la plus instructive : c'est le défaut `instead` de la grammaire, rejoué une couche
plus haut par le code même qui devait en profiter.

<a id="etape-11-remesure"></a>
### Ce que l'étape a déplacé dans les valeurs publiées : **rien**, et c'est le résultat

`make deck-remeasure` : 384 valeurs, 384 conformes, **0 écart**. `make deck-baseline` : 710 chemins
distribués sur 34 decks, **0 déplacé** — le diff se réduisait à `generatedAt` et a été rejeté, ce
qui a donné [sa règle](corpus-baseline.md#diff-horodatage) à ce cas.

Un zéro peut vouloir dire « rien n'était en jeu ». Ce n'est pas le cas ici : **6 des 12 cartes
corrigées sont jouées** dans le corpus, dont `Spiderling` à **23 exemplaires**, et son compte de
Might a changé de sens. Aucune valeur ne bouge parce qu'**aucun KPI ne lit la profondeur qui a
changé** — `mightModifiers` enregistre le sens d'un modificateur, jamais son ensemble compté
([étape 8](#etape-8)), et rien ne lit un `cost_modifier`, ce qui était le constat d'ouverture.

C'est donc la mesure de ce que l'étape affirmait : la connaissance est écrite, la couche qui publie
ne la lit pas. Ces correctifs cessent d'être sans effet le jour où un lecteur les consomme — le
playbook de l'[étape 10](#etape-10).

<a id="etape-11-trash"></a>
### La trash n'est pas un compteur, c'est une ressource disputée

`Zed Lex 1` en fait **trois** usages simultanés, et ils ne cohabitent pas librement :

| Usage | Carte | Effet |
|---|---|---|
| **compteur** | `Rhasa the Sunderer` | 1 energy de moins par carte au trash |
| **zone d'accès** | `Death Mark` (Flow) | jouable depuis le trash, puis bannie (829.1.b) |
| **carburant dépensable** | `Vi, Destructive` | *Recycle 1 from your trash : +1 Might ce tour* |

Le troisième est l'exemple que le règlement lui-même donne pour la 417.3, et son coût **est**
modélisé — comme les 242 capacités activées du corpus, toutes pourvues de leurs `costs`
(`resource` 211, `exhaust` 128, `recycle` 5, …).

**Mais les usages 1 et 3 se disputent la même pile.** Chaque Recycle payé pour du Might renvoie une
carte sous le main deck (417.1) et **renchérit Rhasa d'autant**. Aucun KPI n'exprime cela : le
[KPI 6](kpi-combo.md) raisonne sur la **co-présence** de cartes, jamais sur la **concurrence** pour
une ressource partagée. Une étape qui lirait les réductions de coût sans voir ce conflit
publierait un coût de Rhasa que le deck ne paie jamais vraiment.

C'est noté ici comme une **limite du périmètre**, pas comme un livrable : lire le coût est
faisable, arbitrer la dépense d'une ressource entre deux consommateurs est une décision, donc de
la simulation.

<a id="etape-11-interdits"></a>
### Ce que l'étape n'autorise pas

- **Soustraire du coût converti.** Voir ci-dessus : c'est l'erreur qui rend une carte gratuite.
- **Perdre le domaine** d'une réduction de Power.
- **Inventer la quantité dynamique.** Un `countedBy` compte une zone ou un événement, et sa valeur
  au tour T est un état de partie. La réduction a trois parties : le **montant** et la **monnaie**
  sont dans l'AST et se dérivent ; **si elle s'applique** ne s'y trouve pas. Cette troisième partie
  est une hypothèse d'appelant, comme `burnByTurn` — voir [les hypothèses inertes](limits.md#hypotheses-inertes).
- **Mesurer une propriété là où elle n'habite pas.** Le cadrage de cette étape a d'abord annoncé
  « 242 capacités activées sans coût » : le champ s'appelle `costs` au pluriel, la mesure
  interrogeait `cost`, et les 242 sont en réalité toutes pourvues. C'est mot pour mot l'erreur de
  l'[étape 9](#etape-9), commise en la citant. Toute affirmation de cette étape se vérifie contre la
  **forme du schéma**, jamais contre une clef supposée.
- **Oublier le sens de l'erreur.** Lire le coût imprimé **sous-estime toujours** la jouabilité,
  jamais l'inverse : les valeurs publiées aujourd'hui sont des **planchers**, pas des valeurs
  fausses dans les deux sens. Une correction ne peut donc que les faire monter, ce qui est le bon
  ordre pour une remesure.

<a id="etape-12"></a>
## Étape 12 — l'**index inversé** `provides` / `requires` — **livrée** (2026-08-09)

> **Le journal de chantier a été replié ici et supprimé** (2026-08-09), selon son propre contrat :
> il portait le chemin — six tâches et ce que chacune a trouvé — et il disparaît quand l'étape est
> livrée. Cette section porte donc le cadrage d'origine **et** ce que la réalisation en a fait,
> dans cet ordre. Ce qui a été écarté du repliage est le découpage lui-même ; ce qu'il a produit
> est ci-dessous.

> **Née d'une séance sur l'[étape 10](#etape-10)**, et d'un désaccord utile : cette étape-là
> supposait qu'un plan de deck s'**écrit** à la main. Il se **dérive** — pas l'archétype, qui reste
> un verdict, mais les **chaînes**, qui sont des faits sur l'interaction de deux cartes.

### L'ordre du chantier, et pourquoi cette étape s'insère ici

Le plan d'ensemble, énoncé le 2026-08-08 : **analyser le deck** (équilibrage, KPI — étapes 0 à 9 et
11, faites), puis **déterminer ce qu'il sait faire** — combos, pioche, unités, sorts, runes — puis
seulement en tirer un **playbook**, lui-même en trois temps : *le mieux pour commencer*, *la
consolidation*, *la méta*.

L'étape 10 attaquait le troisième étage sans le deuxième : elle demandait un playbook écrit à la
main faute d'inventaire à lire. Elle a donc été [mise en pause](#etape-10-pause) et son entrée
existe depuis que cette étape est livrée — ce qu'elle avait produit (deux critères nommés, le vocabulaire
d'archétypes, la règle d'information) reste valable, c'est la **source** du contenu qui change.

**L'index est servi au deck builder** : sa section `mechanics` (index 1.2) filtre le catalogue par mécanique —
[ADR 0157](../../../../../docs/adr/0157-le-filtre-par-mecanique-une-facette-de-l-index.md).

<a id="etape-12-specifie"></a>
### Ce n'est pas une idée neuve : le dossier la spécifie depuis le début

`PROJECT_GUIDELINES.md` §5.3 la décrit en deux lignes — *« construire une fois, sur tout le pool, un
index inversé clé `provides`/`requires` → liste de cartes (O(n), une passe par carte) ; pour un deck
donné, ne construire le graphe qu'à partir des cartes de ce deck, via des lookups »* — et le
principe 6 en fait un non-négociable : **indexer, ne jamais comparer exhaustivement.**

Le cadrage de cette étape a d'abord retenu **une seule** des cinq natures d'interaction que §5.2
énumère, et a conclu à tort qu'une synergie de ressource était invisible à un appariement de
cartes. Elle ne l'est pas : elle a sa ligne, et le coût de `Vi, Destructive` est modélisé — les 242
capacités activées portent toutes leurs `costs` ([étape 11](#etape-11)). Ce qui reste hors de
portée est le remplissage **passif** par les règles, pas le producteur délibéré.

| Nature (§5.2) | Ce que l'AST porte déjà | Exemple du corpus |
|---|---|---|
| **Trigger-enabling** | `TriggerNode.events` d'un côté, `effectId` de l'autre — **il manque le lien** | `Ride the Wind` `move` → `Traveling Merchant` sur `move_completed` |
| **Cost-enabling** | `costs` (`resource`, `exhaust`, `recycle`) et les zones — [trois producteurs, et un piège](#etape-12-proprietaire) | `discard` / `burn` → `Vi, Destructive`, coût `recycle 1 from your trash` |
| **Target-enabling** | `create_token` (tags, Might) contre les filtres de cible | un token qui entre dans un filtre ami |
| **Condition-enabling** | `named` / `existence` / `comparison` | un état qu'une condition vérifie |
| **Keyword-composition** | `grantedKeywordId` — lu depuis l'[étape 8](#etape-8) | accorder `[Reaction]` change la fenêtre de jeu |

<a id="etape-12-proprietaire"></a>
### Une zone se remplit de trois façons, et un index doit dire **de qui**

Mesuré sur le corpus le 2026-08-08, sur la seule zone que trois cartes de `Zed Lex 1` se disputent :

| Producteur | Chemin | Cartes | Ce que ça coûte |
|---|---|---|---|
| `kill` | plateau → trash | **41** | une présence sur le plateau |
| `discard` | main → trash | **39** | une carte jouable maintenant |
| `burn` | deck → trash | **9** | une pioche future |
| *lecteurs de la zone* | | **57** | — |

L'axe est donc bien plus dense que l'exemple de Vi ne le laissait croire, et **les trois producteurs
ne sont pas interchangeables** : ils remplissent la même pile en payant trois choses différentes.
Un index qui les confondrait dirait qu'un deck « alimente sa trash » alors qu'il paie sa main pour
le faire.

**Et le piège : `kill` sur une unité adverse remplit la trash de l'adversaire.** La règle 056.2 fait
aller une carte dans la zone de son **propriétaire**, donc une entrée `provides: trash` qui ne dit
pas *de qui* relierait des producteurs à des consommateurs **à travers les sièges** — 41 cartes
concernées, soit le plus gros des trois. Le même raisonnement vaut pour `discard`, que certaines
cartes imposent à l'adversaire.

L'index doit donc porter le **propriétaire de la zone**, pas seulement la zone. C'est la même
distinction que `ZoneRefNode.owner` porte déjà dans l'AST, et la reperdre à l'indexation serait
l'erreur que l'[étape 11](#etape-11-nom) a payée sur le filtre de nom : un qualificatif dont la
perte élargit silencieusement un ensemble.

<a id="etape-12-mecanisme"></a>
### Le mécanisme, et il est déjà tout entier dans les artefacts

L'exemple qui a cadré l'étape, vérifié artefact en main :

| Carte | Ce que l'AST porte |
|---|---|
| `Traveling Merchant` (ogn-185-298) | `triggered`, `events: ["move_completed"]`, effet `cost_gated` : coût `discard 1` → `draw 1` |
| `Ride the Wind` (ogn-173-298) | étape 1 `effectId: "move"` sur `binding_208` ; étape 2 `effectId: "ready"` sur **`targetBindingId: binding_208`** |

Le lien ne s'interprète pas : `Ride the Wind` **ready la carte qu'il vient de bouger**, et le
binding le dit. C'est ce qui autorise un troisième mouvement, donc **2 cartes pour 3 déclenchements
— 3 pioches et 3 défausses**.

La forme générale : *une capacité déclenchée sur un événement E* + *un effet qui **produit** E* +
éventuellement *un `ready` sur le même binding*, qui transforme un coup unique en multiplicateur.

<a id="etape-12-piece"></a>
### Ce qui manquait : les tables de correspondance, pas la donnée

Chaque nature demande de dire **ce qui répond à quoi**. La plus manifestement absente :
**aucune table ne reliait un effet à l'événement qu'il produit.** Le dictionnaire d'événements avait
tout le reste et avait même remarqué le couple sans le câbler — la description de `unit_readied` dit
mot pour mot *« Distinct from the existing 'ready' EffectDictionary entry »*.

C'est **la méthode de l'[étape 3](#etape-3) sur un autre axe** : elle apparie déjà « carte qui
revient du trash » avec « cartes qui l'y ramènent » et en dérive 50 combos `recursion`. Ici
l'appariement se fait sur l'**événement** au lieu de la zone.

---

<a id="etape-12-livre"></a>
### Ce que l'étape a produit

Deux tables de règles **versionnées**, deux dérivations **générées**, et deux commandes :

| Livrable | Ce qu'il porte |
|---|---|
| `Resources/Knowledge/EffectEventMap.json` | 41 liens effet → événement — 24 `produces`, 2 `suppresses`, 15 `none` — sur **75 numéros de règle distincts**, chacun vérifié à la lecture |
| `Resources/Knowledge/EffectZoneMap.json` | 41 entrées : quelle zone un effet remplit, laquelle il vide, et **de qui** |
| `Ast/Index/InteractionIndexBuilder` | une passe O(n) sur les 1 180 artefacts → **53 clefs `provides`, 43 `requires`** |
| `Ast/Index/ChainCeiling` | combien de fois une carte peut faire survenir un événement — un **plafond**, le mot est dans le nom |
| `Ast/Index/ChainYield` | ce que ces occurrences **rendent**, en unités comptables, gains et coûts sur deux colonnes |
| `Service/DeckAnalyse/RiftboundDeckInteractions` | les appariements d'un deck, par **lookup** — le coût suit le nombre de clefs, jamais le carré du nombre de cartes |

```bash
# L'index n'est pas versionné et dérive des artefacts : le reconstruire APRÈS tout
# `riftbound:ast:generate`, sinon les appariements décrivent un corpus qui n'existe plus.
php bin/console riftbound:index:build
php bin/console riftbound:deck:interactions
php bin/console riftbound:deck:interactions --deck="Zed Lex 1" --detail
```

Le cas de référence du cadrage se résout par lookup, sans qu'une carte ait été comparée à une
autre, et rend le chiffre annoncé avant qu'une ligne de code existe :

```
event:move_completed  ≤5  ogn-173-298, ogn-199-298  →  ogn-185-298, sfd-130-221, ven-095-166
                          ↳ gagne create_object 5 draw 5 · paie burn 5 discard 5
                            · non chiffré modifier:increase
```

<a id="etape-12-citations"></a>
### Six citations fausses, et le garde qui ne les aurait pas vues

Écrire une table dont chaque ligne porte son numéro de règle a obligé à **lire** ces règles. Six
numéros déjà publiés étaient faux, dont quatre dans les dictionnaires :

| Entrée | Citait | Dit en réalité |
|---|---|---|
| `move_completed`, description | 450 | **455** — « When a Move action is complete, perform a Cleanup » |
| `move_completed`, condition | 442.2 | **448.2** — 442 est *Empower* |
| `returned`, description | 451-455 | **456-460** — 451-455 sont les règles du **Move** |
| `recall` (`EffectDictionary`) | 451–455 | **456–460**, dans l'entrée dont tout l'intérêt est qu'un Recall n'est *pas* un Move |
| `recalled`, description | « to its owner's **hand** » | **457** : vers sa **Base**. La main, c'est `returned` |
| `control_changed`, description | 187 | **188** / **189**. 187 décrit les caractéristiques d'un token |

**Le réflexe — un balayage vérifiant que chaque numéro cité existe — n'en aurait attrapé aucune.**
450, 442.2, 451-455 et 187 existent tous ; ils parlent d'autre chose. Pire, `469` et `188` sont des
**titres de section** et non des règles, donc un balayage naïf les aurait signalés à tort.

Ce qui est automatisable est donc **l'identifiant** (`effectId` inconnu de l'`EffectDictionary`,
`eventId` inconnu de l'`EventDictionary`), et rien d'autre. La citation se vérifie à la lecture.
Le dire ici évite qu'un garde vert soit pris pour une table vérifiée — les trois rapports CardAst
ont déjà appris cette leçon, un artefact structurellement valide pouvant être sémantiquement faux.

<a id="etape-12-invente"></a>
### La fuite que les trois rapports ne pouvaient pas voir : `lose_control`

Énumérer le vocabulaire a rendu **38 `effectId` employés par le corpus pour 40 déclarés — dont un
employé qui n'était déclaré nulle part**. `EffectVerbMap` produit `lose_control` sur `Hostile
Takeover`, avec un canonical de Lexicon distinct de `lose` (qui vaut « dépenser un buff », 702.2.b)
précisément pour éviter la collision, et le commentaire du parseur cite même la règle 189. **Seule
l'entrée de dictionnaire manquait.**

La raison mérite d'être retenue : **les trois rapports lisent ce que la grammaire a *perdu*, jamais
ce qu'elle a *inventé*.** Un identifiant hors vocabulaire ne produit ni `UNRESOLVED_NODE`, ni
`_unparsedContext`, ni `SILENT_DISCARD` — il produit un artefact impeccable qui nomme une mécanique
qu'aucun dictionnaire ne définit, donc qu'aucune table ne pourra jamais apparier. Corrigé en
**étendant le dictionnaire** (`EffectDictionary` 1.9 → 1.10), et le balayage manquant est
désormais écrit : il lit les 1 180 artefacts et se saute explicitement s'ils sont absents plutôt
que de passer au vert sur zéro fichier.

<a id="etape-12-cout-verbe"></a>
### Un coût est un verbe de jeu, et l'oublier coûtait deux tiers d'un producteur

Première version de l'index : `discard` remplissait la trash pour **14** cartes, contre 39
annoncées. L'index ne lisait que les nœuds d'action, alors qu'un coût porte son verbe dans `kind`
et non dans `effectId`.

| Producteur | comme effet | comme coût | total indexé |
|---|---|---|---|
| `discard` | 14 | 12 | **39** |
| `burn` | 8 | 1 | **9** |
| `kill` | 41 | 8 | **65 clefs** (39 `either`, 16 `self`, 10 `opponent`) |

Les deux premiers retombent exactement sur les chiffres annoncés plus haut. **Le troisième non**,
et c'est un enseignement sur la mesure : `kill` 41 était le compte des seuls effets, tandis que les
39 `discard` étaient un compte effets **+** coûts. Les trois producteurs avaient été mesurés de deux
façons différentes — dans la section qui explique justement qu'ils ne sont pas interchangeables.

**`either` est une réponse, et c'est le cas majoritaire** : le côté ne se dérive que du filtre de
contrôleur, qui n'existe que sur 11 des 42 nœuds `kill`. Les faire basculer vers `self` par défaut
aurait produit un « moteur de trash personnelle » sur 39 cartes dont la majorité peut viser l'un ou
l'autre siège — une affirmation fausse, et invisible puisque la clef existe et se remplit.

<a id="etape-12-zone-cout"></a>
### La zone d'origine d'un coût était perdue, et la réparer a failli emporter 20 cartes

`Vi, Destructive` — l'exemple que ce cadrage donne de l'axe Cost-enabling — porte le coût
« Recycle 1 from your trash » avec `target.zone: null`, et **le mot `trash` n'apparaissait nulle
part dans son artefact**. Zéro diagnostic. Mesuré : **0 des 76 nœuds de coût du corpus ne portait sa
zone d'origine.** L'axe n'était donc pas dérivable côté demande.

`TargetPhraseParser` connaissait `in your/the ZONE`, `from opponents' ZONE` et `from their ZONE` —
et **pas** `from your ZONE`, le propriétaire le plus courant des trois. La correction évidente
(ajouter `from` à la branche `your/the`) a été essayée et **démentie par le diff de corpus** : 25
artefacts changeaient au lieu de 5. Sur 20 cartes d'effet, la phrase de cible se mettait à avaler
« from your trash » et la zone quittait `ActionEffectNode.fromZone` — où elle était correctement
rangée — pour atterrir sur `target.zone`. Rien n'était perdu et tout avait bougé : un lecteur
interrogeant `fromZone` aurait lu `null` sur 20 cartes d'un coup.

**Les trois rapports étaient à zéro dans les deux versions.** Seule la comparaison artefact par
artefact contre une copie prise avant la modification l'a montré — la discipline que
`docs/CARDAST.md` impose parce que les artefacts ne sont pas versionnés. La réparation retenue est
donc étroite : `matchOwnZoneTrailer()` n'accepte `from` que si l'appelant l'ouvre, et seul
`CostClauseParser` le fait — un `CostNode` n'a pas de `fromZone` où ranger la zone, ce qui est la
raison même de la perte. Diff final : **les 5 cartes visées, aucune autre**. `zone:self:trash`
compte désormais 5 demandeurs face à 102 fournisseurs.

> **Ces 5 demandeurs sont devenus 47 le 2026-08-16**, et c'est la suite directe de ce passage : la
> réparation ci-dessus a sauvé la zone d'origine d'un **coût** en la laissant dans `fromZone`, mais
> `InteractionIndexBuilder` ne lisait toujours que `target.zone` — donc les cartes dont la zone
> d'origine avait été *correctement* rangée restaient invisibles. Le champ est lu depuis, et la
> mesure complète (65 cartes déplacées, aucun playbook touché) est dans
> [`limits.md#derivation-contre-guide-fromzone-corrige`](limits.md#derivation-contre-guide-fromzone-corrige).
> La leçon de ce passage tient donc aux deux bouts : ranger la zone au bon endroit ne sert à rien
> tant que personne ne l'y lit.

<a id="etape-12-mesure"></a>
### La mesure, et ce qu'elle tempère

> **Chiffres déplacés par la [14.2](#etape-14-2) le 2026-08-16** : `cost` passe de **67 à 73** et
> le total de **122 à 128**, les six nouveaux appariements étant tous sur `zone:self:battlefield` —
> un token créé est un objet créé, ce que l'index ne voyait pas. `trigger` (55) et les
> auto-appariements (35) sont **inchangés**, et aucune valeur de KPI n'a bougé (`make
> deck-remeasure` : 384 valeurs, 0 écart). Les chiffres ci-dessous sont à jour ; le passage garde la
> trace du déplacement plutôt que de le lisser.

> **Déplacés une seconde fois le 2026-08-16, par la lecture de `fromZone`** — et sur 35 decks, la
> 35e liste étant entrée entre-temps. Mesuré aux mêmes bornes : `cost` **77 → 91**, `trigger`
> **58 → 58**, target/condition/keyword toujours 0. La même propriété qu'en 14.2 tient donc, et
> c'est celle qui compte : **l'axe des déclenchements ne bouge pas d'un appariement**, donc aucune
> candidate de plan n'est touchée et aucun `.playbook.json` ne bouge (re-dérivation : 0 écrit,
> 26 inchangés). Aucune valeur de KPI n'a bougé non plus (384 valeurs, 0 écart).
> [Le détail](limits.md#derivation-contre-guide-fromzone-corrige).

**128 appariements sur 34 decks** — trigger 55, cost 73, target 0, condition 0, keyword 0 — plus 35
auto-appariements comptés à part. Mais **plus de la moitié du compte tient à deux clefs quasi
universelles** : `zone:self:main_deck` (36 — quelqu'un recycle, quelqu'un pioche) et
`zone:self:hand` (31 — quelqu'un remplit la main, quelqu'un la vide). Vraies, et presque vides de
sens.

**Hors ces deux-là, 30 decks sur 34 portent au moins un appariement spécifique, pour 85 au total.**
C'est ce chiffre-là qui décrit le corpus, et il est plus honnête que les 128. Aucune correction
n'est apportée au compte : écarter une clef parce qu'elle est fréquente serait un seuil choisi, ce
que le dossier interdit. La distribution est publiée à la place — le même démenti que
l'[étape 3](#etape-3) avait connu sur l'axe tribal.

Deux decks n'apparient rien (`Garen Proving Grounds`, `Yi Proving Grounds`) : ce sont des decks
d'initiation, et c'est un résultat. **Trois colonnes restent vides pour deux raisons différentes** :
`target_enabling` et `condition_enabling` n'ont aucune clef — rien ne les indexe ;
`keyword_composition` en a côté offre (`grantedKeywordId`) mais **aucune carte ne déclare exiger un
mot-clé**, donc elle ne peut pas s'apparier. Les trois restent affichées : une colonne vide est un
chantier nommé, une colonne absente un oubli invisible.

> **Corrigé en lecture le 2026-08-17, pas en code** : « en a côté offre » était **faux** — aucune
> clef `keyword:*` n'a jamais figuré dans `provides`. La lecture de `grantedKeywordId` dans
> `InteractionIndexBuilder::indexCard()` est placée après le `continue` qui écarte tout nœud sans
> effet connu de la table des zones, et un `modifier` `grant_keyword` n'en a pas — 112 nœuds sur 92
> cartes sortent donc de l'index sans rien offrir. Trouvé par la
> [seconde confrontation dérivation contre guide](limits.md#derivation-contre-guide-azir-keyword),
> dont la Legend donne `[Weaponmaster]` à ses tokens ; à corriger avec le point 1 de cette
> instruction, pas avant.

> **Corrigé en CODE le 2026-08-17 au soir (task-20, tranche 2), et la phrase d'origine redevient
> vraie.** La lecture de `grantedKeywordId` est passée **avant** le `continue`, pour la raison qui
> met déjà `trigger` et `fromZone` au-dessus de lui : un octroi porte son verbe dans son champ et
> n'a pas besoin que la table des zones connaisse l'effet du nœud. Mesuré : `provides` passe de
> **55 à 67 clefs**, douze `keyword:*` apparaissent —
> `ganking` 29, `assault` 25, `deflect` 20, `shield` 11, `temporary` 8, `tank` 7, `repeat` 3,
> `flow` 2, `accelerate` 2, `quick_draw` 2, `vision` 2, `weaponmaster` 2.
>
> **Trois de ces clefs et un des comptes viennent de l'Effect Text** (136), livré dans le même
> chantier : `ganking` est à 29 et non 28 parce que `Boots of Swiftness` et `Shurelya's Requiem`
> l'accordent depuis leur section 136. Les deux correctifs sont donc mesurés ensemble, ce que le
> commit dit.
>
> **La colonne `keyword` de `riftbound:deck:interactions` reste à ZÉRO sur les 36 decks**, et ce
> n'est pas un échec : le paragraphe ci-dessus l'annonçait déjà de l'autre côté — aucune carte du
> corpus ne déclare **exiger** un mot-clef, et un axe n'apparie que si ses deux côtés existent.
> Ce qui a changé est qu'une seule des deux moitiés manque désormais, et qu'un test le tient dans
> les deux sens (`InteractionIndexTest`).

<a id="etape-12-plafond"></a>
### Le multiplicateur : trois termes, et celui qu'il ne faut pas accorder à tout le monde

| Terme | D'où il vient | Règle |
|---|---|---|
| `direct` | les nœuds de la carte qui produisent l'événement | `EffectEventMap` |
| `inherent` | l'unité bougée avait déjà son Standard Move | 421.3, 144 |
| `refunded` | un `ready` sur le binding bougé **rend** ce coût | 416.1 + 421.3.a |

`Ride the Wind` : 1 + 1 + 1 = **3**. Première version : `inherent` valait 1 dès qu'un mouvement
existait — or le Standard Move d'une unité existe qu'une carte intervienne ou non, et l'attribuer à
tout déplacement gonflait le plafond de chaque carte du corpus qui bouge quoi que ce soit.
**`inherent` ne compte donc que s'il y a remboursement** : c'est le `ready` qui rattache le Standard
Move préexistant à la chaîne, « transformant un coup unique en multiplicateur ».

Le motif se rapproche au niveau de la **capacité** et non de la séquence : mesuré par séquence, il
n'existait qu'une fois dans tout le corpus, parce que `Rogue Assassin` place son `ready` sous une
condition. Rapproché correctement, il est sur **3 cartes**, toutes à 3. Un plafond compte une
branche conditionnelle : elle est atteignable, et c'est tout ce qu'un plafond affirme.

<a id="etape-12-rendement"></a>
### Ce que la chaîne rend, et ce qu'elle refuse de chiffrer

Sur les 34 listes : **55 appariements d'événement, et tous les 55 rendent au moins une unité.**

| Colonne | Total | Ce qui la remplit |
|---|---|---|
| gagné | 383 | `draw` 83, `create_object` 56, `deal_damage` 40, `move` 30, `ready` 26, `channel` 25 |
| payé | 88 | `discard` 21, `recycle` 15, `banish` 14, `burn` 14, `resource:power` 11, `resource:energy` 9 |
| non chiffré | 31 | `modifier:*` 26 (Might, mots-clés), `determiner:each` 3, `factor:for_each` 1 |

**Deux colonnes, jamais une soustraction.** Une défausse est ici un coût (`cost_gated`), et écrire
« rendement net 0 » serait faux deux fois : une carte défaussée n'est pas une carte piochée en
moins, et elle atterrit dans une zone que 57 cartes du corpus lisent. Le payload n'a **aucun champ
scalaire** où un score pourrait se loger, et un test l'affirme structurellement.

**Ce qui n'est pas chiffrable ne vaut surtout pas 1.** Un facteur inconnu — `for_each`, un `repeat`
borné par une condition et non par un compte, un montant `stat_ref` — rend **tout son sous-arbre**
non chiffré, et la raison est comptée. `Dazzling Aurora` révèle des cartes « until you reveal a
unit » : `reveal` n'apparaît nulle part et `factor:repeat` est nommé. Lui donner 1 publierait un
nombre qui ne serait ni un plancher ni un plafond, mais qui se lirait. Même contrat que les deux
sites `SILENT_DISCARD` de `report-gaps` : le compte des raisons doit **baisser**, et une raison ne
se supprime jamais pour faire propre.

**Un coût écarté se compte en écarts, jamais en points** : les points seraient le coût imprimé
d'une autre carte, ce que l'[étape 11](#etape-11) a démonté. Un `cost_modifier` n'est pas chiffré
non plus, et pour une raison supplémentaire — sa `direction` peut valoir `increase`, donc le
chiffrer en gain compterait une taxe imposée à l'adversaire comme un cadeau fait à soi-même.

<a id="etape-12-branche"></a>
### Une perte silencieuse trouvée par une carte, et un `default` qui a servi avant d'être un garde

`Hwei, Brooding Painter` rendait **2 unités au lieu de 4**. Les branches d'un `type_branch` sont des
enveloppes `{cardTypeId, effect}` et non des effets : passées telles quelles à la descente, elles
disparaissaient sans un seul diagnostic. Trouvé en lisant le résultat d'une carte réelle.

La descente ne traite depuis que les formes que le corpus montre ; tout autre `kind` sort en
`node:{kind}`, nommé. Écrit comme un filet, il a immédiatement trouvé deux formes que le
recensement préalable avait manquées — `domain_branch` et `action_exemption` — et il est devenu un
**test de corpus** : le relevé `node:` doit rester vide sur les 1 180 artefacts, donc un genre de
nœud apporté par une extension échoue au lieu de disparaître d'un compte. Un second balayage tient
les **unités** contre leurs vocabulaires fermés — l'`EffectDictionary` d'un côté, les `kind` de
`CostNode` **lus dans le schéma** de l'autre.

<a id="etape-12-divergence"></a>
### Deux dérivations du même artefact divergent en silence — l'étape l'a payé deux fois

C'est la leçon centrale, et elle a coûté deux fois le même prix :

| | Ce qui divergeait | Comment ça s'est vu |
|---|---|---|
| plafond | l'index comptait les verbes payés en **coût**, le plafond ne lisait que les effets joués | deux appariements affichés « **≤0** », c'est-à-dire déclarés impossibles par la mesure elle-même |
| rendement | l'index balaie **tout** l'artefact, le rendement ne lisait que le premier niveau | deux appariements avec un plafond de 2 ou 5 et un rendement **vide** — des `[Deathknell]` sous `[Empowered]` |

Les deux fois, la correction est la même : **partager la règle**, et la verrouiller par un balayage
de corpus qui compare les deux dérivations **par leur résultat** plutôt qu'en refaisant le
repérage. D'où `ChainYield.watchers`, publié pour que le garde existe : un test qui redérive la
règle qu'il vérifie ne vérifie que lui-même.

**Aucun rapport ne voit ce défaut-là.** Les trois de `ast-report` lisent ce que la grammaire a
perdu, pas ce que deux lecteurs en tirent différemment.

<a id="etape-12-gardes"></a>
### Les gardes, et la remesure

- **Le couple de référence en valeur, de bout en bout** : deux identifiants de cartes en entrée, et
  seulement le résultat final en sortie — plafond 3, `draw 3`, `discard 3`, chacun vérifié
  séparément. Chaque maillon avait déjà son test ; aucun ne vérifiait que les quatre s'accordent,
  et c'est exactement là que l'étape s'est trompée. L'index y est reconstruit **en mémoire** :
  `InteractionIndex.json` est un artefact généré, et un garde vert sur un index d'hier ne garde
  rien.
- **Deux balayages sur les 617 couples (carte, événement)** que l'index déclare côté demande :
  tout consommateur est vu par le rendement (617/617), et tout consommateur rend une unité ou nomme
  une raison (615/617).
- **L'ensemble muet est écrit en valeur**, pas sauté par une règle : `The List` et `Fallen Feline`
  ne rendent rien et ne nomment rien, parce que leur capacité déclenchée *nomme* un tag ou un sort
  — ce qui n'est pas une unité comptable. Un troisième muet fera rougir le garde, et quelqu'un
  décidera. Même contrat que `report-gaps`, qui vaut 2 et non 0.
- **Six mutations, six rouges** : une unité renommée, `domain_branch` retiré du dispatch, un
  facteur inconnu remplacé par 1, le repérage ramené au premier niveau, le rendement cessant de
  suivre le plafond, nommer un tag devenant une unité. La quatrième rejoue exactement le défaut
  trouvé à la main.
- `make deck-remeasure` : **384 valeurs, 0 écart**. `make deck-baseline` : diff limité à
  `generatedAt`, donc jeté ([la règle](corpus-baseline.md#diff-horodatage)). Attendu — l'étape ne
  touche aucun champ de KPI — mais vérifié plutôt que supposé.

<a id="etape-12-reste"></a>
### Ce qui reste ouvert

- **L'ordre d'exécution d'une chaîne.** Savoir que A doit précéder B demande d'évaluer un plateau.
  L'étape rend l'ensemble et le plafond, pas la séquence.
- **Le remplissage passif d'une zone**, détaillé [ci-dessous](#etape-12-deux-natures) : ses
  producteurs sont des règles, pas des cartes.
- **Le playbook**, qui est l'[étape 10](#etape-10) et reprend maintenant, avec cet inventaire pour
  entrée.

<a id="etape-12-deux-natures"></a>
### Deux natures de synergie, et la seconde n'est pas une chaîne

La séance en a distingué deux, et les confondre serait l'erreur de cadrage de cette étape :

| | Ce que c'est | Ce que la couche sait en dire |
|---|---|---|
| **chaîne ordonnée** | A puis B puis C, un multiplicateur | dérivable — c'est le sujet de l'étape |
| **synergie de ressource** | un payoff sur une pile qui s'accumule (`Vi, Destructive` convertit la trash en Might) | **la moitié** — voir ci-dessous |

La seconde se scinde, et la distinction décide de ce que l'étape peut promettre :

- **les producteurs délibérés sont indexables** — une carte qui `discard` ou qui `burn` remplit la
  trash, et c'est du *Cost-enabling* au sens de §5.2 ;
- **le remplissage passif ne l'est pas** : la trash se remplit surtout par les règles — un sort qui
  se résout y va (426.1.a.1), une unité qui meurt y va (429.1). Le producteur principal est *jouer
  la partie*, donc aucun index de cartes ne le verra. Il reste une hypothèse d'appelant, comme
  `burnByTurn` — que [les hypothèses inertes](limits.md#hypotheses-inertes) mesurent à `[]` sur
  `Zed Lex 1`, la seule liste du corpus qui fasse du burn un axe de construction.

Ce que l'index rend visible est donc *quelles cartes de ce deck alimentent Vi*, jamais *combien de
cartes seront au trash au tour 5*. Le premier est un fait de composition, le second un état de
partie — la ligne que [la trash comme ressource disputée](#etape-11-trash) traçait déjà.

Ce que la séance a ajouté : **les deux plans n'ont pas la même robustesse.** La chaîne est rapide et
fragile, la ressource est lente et sûre — elle marche « même si la suite ne sort pas ». C'est
pourquoi un critère unique ne peut pas juger une main, et pourquoi l'étape 10 devra mesurer une
**distance** à une chaîne plutôt qu'une complétion.

### Ce que l'étape n'autorise pas

- **Rendre une valeur de plateau.** Un multiplicateur est un **plafond** : trois mouvements
  supposent qu'il y ait où aller. Même ligne que `payable` au [KPI 20](kpi-permission.md#kpi-20),
  `maxUses` et le [plancher de coût](#etape-11-lecteur-ecrit) — une borne assumée, sur son propre axe.
- **Rendre du Might.** L'[étape 8](#etape-8) a établi que le Might produit par un modificateur
  dépend d'un plateau et d'un choix : la couche compte des **copies**, jamais des points. Une
  chaîne rend des unités comptables — pioches, défausses, coût réduit, récursion — et pas celle-là.
- **Dériver l'archétype.** L'interdit de l'[étape 10](#etape-10) tient sans changement : une chaîne
  est un **fait** sur deux cartes, un archétype est un **verdict** sur un deck. Cette étape produit
  les premières et ne touche pas au second.
- **Ajuster une chaîne sur un score.** La doctrine du dossier — *réfuter est permis, ajuster ne
  l'est pas* ([étape 10](#etape-10-refuter)) — s'applique telle quelle : une chaîne dérivée que la
  simulation contredit est une dérivation à corriger, pas un score à poursuivre.
- **Sommer deux natures.** Une chaîne ordonnée et une synergie de ressource ne se moyennent pas —
  le troisième interdit du dossier, appliqué à ce que cette étape découvre. Les cinq natures de
  §5.2 sont **cinq colonnes**, jamais un score de synergie.
- **Comparer exhaustivement.** C'est le principe 6 lui-même : l'index se construit **une fois sur
  tout le pool**, et un deck ne fait ensuite que des lookups. Une passe qui croiserait les cartes
  d'un deck deux à deux marcherait sur 40 cartes et serait le mauvais code au mauvais endroit.

---

<a id="etape-13"></a>
## Étape 13 — le playbook **dérivé**, et confronté — **livrée** (2026-08-15)

> **Née de la task-14** (`docs/tasks/task-14-deriveur-de-playbook-v1.md`), et elle exerce pour la
> première fois « Le cycle du plan » de `.agent/roadmap.md` en entier : un plan est **dérivé** de
> l'étude du deck, puis **confronté** en simulation, et tout écart corrige l'étude.

L'[étape 10](#etape-10) avait produit le mécanisme et demandait ses données à un humain ;
l'[étape 12](#etape-12) a produit l'inventaire. Cette étape ferme la boucle :
`riftbound:playbook:derive` écrit `Resources/Decks/{slug}.playbook.json` pour **25 decks sur 34**,
chaque valeur citant la mesure qui la fonde (`derivedFrom`).

<a id="etape-13-selection"></a>
### Le critère qui nomme LA chaîne — tranché sur données, pas sur une intuition

Le dériveur a d'abord **refusé** 26 decks et publié la comparaison de leurs candidates
(`riftbound:playbook:derive --candidates`). Les trois critères envisagés ne désignaient la même
chaîne que sur **7 des 26 decks (27 %)**, ce qui rendait le choix non trivial. Tranché par Raulnet
le 2026-08-15, en deux temps :

1. **Les candidates sont bornées à la nature `trigger_enabling`.** Une chaîne est ce que les
   étapes 10 et 12 décrivent — une carte produit un événement, une autre s'y déclenche. Les clefs
   `zone:` et `resource:` sont `cost_enabling` : un fait réel, pas un plan. Sans ce bornage,
   `zone:self:hand` gagnait sur plusieurs decks parce que ses deux bouts sont **nombreux**, le
   critère le plus large l'emportant sur le plus caractéristique.
2. **La retenue est celle au plus haut plafond**, départagée par la probabilité d'assemblage.

> **Amendé le 2026-08-16, sur la colonne que l'[étape 14.1](#etape-14-1) a rendue visible** : un
> **second bornage** s'ajoute au premier — une chaîne dont tous les couples sont `nominal` est
> écartée (motif `practically_inert`), les `indeterminate` restant éligibles. Un seul deck du
> corpus change de plan ; le détail et sa confrontation sont à
> [l'amendement du ⚖️ n°1](#etape-14-amendement).

**Le contrôle qui valide le critère** : sur `Zed Lex 1`, il désigne `event:move_completed` — la
chaîne que l'[étape 10](#etape-10-tableau) avait étudiée à la main. La dérivation retrouve donc le
plan qu'un humain avait nommé, sans qu'on le lui ait dit.

| Décompte du corpus | Decks |
|---|---|
| aucune chaîne — pas de playbook, et c'est un aveu | **9** |
| une seule chaîne — pas d'arbitrage à rendre | **11** |
| plusieurs — la sélection tranche | **14** |

**L'oracle est écarté nommément** comme critère de sélection : c'est un **plafond de
rejouabilité**, jamais une stratégie, donc il chiffrerait l'écart d'une chaîne à son propre plafond
et non sa supériorité sur une autre.

<a id="etape-13-confrontation"></a>
### La confrontation (temps 2) — le plan dérivé **domine**, et il coûte 0,0003

Table croisée, 20 000 parties par case, sur les deux decks de référence. Règle de lecture
inchangée : [on lit une colonne, jamais une ligne](#etape-10-colonne).

**`Zed Lex 1`, chaîne `event:move_completed`** — les chiffres reproduisent exactement ceux que
l'étape 10 publiait, ce qui est attendu : c'est la même chaîne, désormais **dérivée** au lieu
d'être déclarée.

| politique \ critère | jouable T1 (play / draw) | chaîne `d0` (play / draw) | chaîne `d1` (play / draw) |
|---|---|---|---|
| `keep` | 0,9549 / 0,9966 | 0,1385 / 0,1308 | 0,7111 / 0,7106 |
| `unplayable_first_turn` | 0,9910 / 0,9995 | 0,2426 / 0,1923 | 0,8441 / 0,8029 |
| **`keeps_for:…:d0`** (le plan dérivé) | 0,9907 / 0,9992 | **0,2733** / **0,2674** | 0,8573 / 0,8546 |
| `keeps_for:…:d1` | 0,9886 / 0,9993 | 0,1491 / 0,1415 | 0,8573 / 0,8546 |

**`Lux Infinite Combo`, chaîne `event:permanent_killed`** — chaîne jamais étudiée avant, et l'écart
y est **trois fois plus grand**.

| politique \ critère | jouable T1 (play / draw) | chaîne `d0` (play / draw) | chaîne `d1` (play / draw) |
|---|---|---|---|
| `keep` | 0,9846 / 0,9962 | 0,3428 / 0,3363 | 0,8939 / 0,8953 |
| `unplayable_first_turn` | 0,9986 / 0,9998 | 0,4083 / 0,3702 | 0,9220 / 0,9095 |
| **`keeps_for:…:d0`** (le plan dérivé) | 0,9962 / 0,9982 | **0,5691** / **0,5685** | 0,9669 / 0,9699 |
| `keeps_for:…:d1` | 0,9883 / 0,9968 | 0,3528 / 0,3472 | 0,9669 / 0,9699 |

Ce que les cases hors diagonale disent, colonne `d0` :

| Question | `Zed Lex 1` (play / draw) | `Lux Infinite Combo` (play / draw) |
|---|---|---|
| ce qu'un **joueur générique** coûte à ce plan | 0,0307 / **0,0751** | 0,1608 / **0,1983** |
| ce que le plan coûte **quand il se trompe** de point | 0,1242 / 0,1259 | 0,2163 / 0,2213 |
| ce que le plan coûte sur le critère générique | 0,0003 / 0,0003 | 0,0024 / 0,0016 |

**Le plan dérivé n'a fait pire qu'`unplayable_first_turn` sur aucune colonne des deux decks.** Il
domine franchement sur la sienne et lui cède 0,0003 à 0,0024 de jouabilité T1 — une dominance qui
n'était pas acquise, puisque cette politique jette des cartes parfaitement jouables. Trois lectures
que le dossier retient :

- **jouer pour la chaîne est quasi gratuit**, sur les deux decks et des deux côtés ;
- **se tromper de point de la courbe reste le plus cher** : `keeps_for:d1` fait pire, sous le
  critère `d0`, que quelqu'un qui ne joue pas le plan du tout. C'est ce qui fonde le choix de `d0`
  dans le dériveur ;
- **le coût du joueur générique dépend du côté** et il est plus élevé en second sur les deux decks
  — avec trois runes presque tout est jouable, donc `unplayable_first_turn` creuse moins, donc
  creuse moins vers la chaîne. L'[étape 6](#etape-6) interdit de moyenner les deux côtés, et c'est
  là que ça se paie.

<a id="etape-13-oracle"></a>
### Ce que l'oracle **ne peut pas** dire — une limite, publiée plutôt que contournée

`riftbound:mulligan:oracle` n'accepte que `keep`, `unplayable_first_turn` ou des positions, et son
plafond porte sur **un seul critère** : « la main a un coup jouable au tour T ». Il ne sait donc pas
mesurer l'écart au plafond d'un plan de chaîne, et sur les deux decks de référence le critère qu'il
mesure **sature** :

| Deck | Politique | par tour 1 (play / draw) | plafond | écart |
|---|---|---|---|---|
| `Zed Lex 1` | `unplayable_first_turn` | 0,9903 / 1,0000 | 0,9903 / 1,0000 | **+0,0000** — optimale sur 100 % des mains |
| `Lux Infinite Combo` | `keep` | 0,9966 / 1,0000 | 1,0000 / 1,0000 | +0,0034 / +0,0000 |

C'est cohérent avec ce que l'[étape 10 avait relevé](#etape-10-sature) — le critère universel
sature — et ça dit la conséquence pour le cycle du plan : **le temps 2 n'est aujourd'hui outillé
qu'à moitié.** La table croisée compare les politiques entre elles ; l'oracle ne sait pas leur
donner un plafond sur le critère du plan. Ce qui le débloquerait : un `--criterion` sur l'oracle,
qui rejouerait les onze branches en notant la distance à la chaîne au lieu de la jouabilité. Non
écrit ici parce que c'est un outil de mesure de plus, pas une correction de celui-ci.

<a id="etape-13-trouve"></a>
### Ce que l'étape a trouvé sans le chercher

- **Le KPI 6 et `ChainDistanceCriterion` ne posent pas la même question**, et rien ne le disait. Le
  premier tient pour toujours disponible ce qui n'est jamais tiré (Chosen Champion 108.3.d,
  Champion Legend) ; le second ne regarde que la **main**. Trois conséquences, dont deux bornent ce
  qu'une chaîne peut être :
  - **une chaîne peut être hors de portée de toute main** — une extrémité sans exemplaire tirable
    laisserait le critère à distance ≥ 1 pour toujours, donc `KeepsForPlanPolicy` mulliganerait
    **toutes** les mains jusqu'à la limite. Motif `out_of_hand` ;
  - **une « chaîne » peut n'avoir qu'un bout** — une extrémité entièrement contenue dans l'autre.
    Le KPI le diagnostique en **refusant de chiffrer** ; le critère, lui, y mesurerait la présence
    d'UNE carte, ce que son propre docblock renvoie au [KPI 3](kpi-draw.md#kpi-3). Motif
    `degenerate` ;
  - **44 chaînes portent un rôle garanti** : leur chiffre d'assemblage est juste mais répond à la
    question du KPI. Sur `Zed Lex 1`, `zone:self:hand` a le Legend d'un bout et le Chosen Champion
    de l'autre — le KPI publie **1,0000**.
- **Un fichier généré qui survit à sa dérivation est pire qu'un fichier absent.** Le bornage à
  `trigger_enabling` a fait perdre leur chaîne à quatre decks qui en avaient une avant ; leurs
  playbooks seraient restés sur le disque et `DeckPlaybookLoader` les aurait lus sans rien
  remarquer — un plan périmé se lisant exactement comme un plan dérivé. Le dériveur **retire** ce
  qu'il ne dérive plus, pendant de l'idempotence.
- **La probabilité d'assemblage n'est pas une formule neuve** : c'est le
  [KPI 6](kpi-combo.md#kpi-6) posé sur les deux extrémités, en main d'ouverture. Recoupée contre un
  chiffre déjà publié — `Zed Lex 1` / `event:move_completed` rend **0,1354**, exactement la forme
  close de l'[étape 10](#etape-10-criteres) pour `chain_distance:…:d0`.

<a id="etape-13-interdits"></a>
### Ce que l'étape n'a pas le droit de faire

- **Choisir sans mesurer.** Une égalité sur les **deux** mesures de sélection reste un refus
  bruyant : départager par l'ordre des clefs nommerait un plan que rien ne fonde. Aucun deck du
  corpus n'y tombe aujourd'hui — la garde protège le jour où un set en produira une.
- **Prétendre un archétype.** Le dériveur écrit l'aveu `underived`, que le loader traduit en
  absence de plan. L'axe archétype reste [déclaré](#etape-4) et rien de mesuré ne le fonde encore.
- **Retoucher un résultat pour qu'il colle.** Le plan dérivé domine ici ; s'il avait fait pire
  qu'`unplayable_first_turn`, le résultat se publiait tel quel et **rouvrait l'étude**.

## Étape 14 — raffiner l'inventaire de chaînes — **14.1, 14.2 et l'amendement du ⚖️ n°1 livrés** (2026-08-16)

Deux raffinements mis en file par Raulnet le 2026-08-15, tous deux nés d'une relecture de
`event:card_played` sur Zed Lex 1 dans le panneau « Chaînes ». Aucun chiffre actuel n'est faux —
les deux sont des **mailles trop lâches**, et la seconde est une **incohérence de crédit**.

<a id="etape-14-1"></a>
### 14.1 — Apparier sur les restrictions, pas seulement sur l'événement — **livrée**

L'appariement de l'[étape 12](#etape-12) lie fournisseurs et écouteurs par la seule clef
d'événement. Or les artefacts portent le **sujet** des déclenchements depuis la task-04
(`TriggerNode.subject`, schéma 2.150) : qui joue, quoi, où. Le cas motivant :
`event:card_played` sur Zed Lex 1 est un **lien nominal au lien pratique vide** — Fizz rejoue un
*sort* depuis la corbeille, et aucun des cinq écouteurs du deck ne réagit à un sort (ils
écoutent leur propre entrée, ou les unités/gears *adverses*). La ligne dit « ces cartes
partagent un événement », l'écran laisse croire « ces cartes se déclenchent entre elles ».
Le raffinement : confronter les restrictions de l'écouteur à ce que le fournisseur produit, et
distinguer les deux niveaux de lien — sans supprimer le niveau nominal, qui reste une
information (du vocabulaire partagé est un signal de construction).

**Livré** : `Ast/Index/ChainLink` confronte chaque couple (fournisseur, écouteur) d'une clef
d'événement — ce que les nœuds du fournisseur produisent (type d'objet, contrôleur) contre
`TriggerNode.subject` de l'écouteur — et rend trois niveaux. Le repérage des nœuds du fournisseur
n'est pas refait : `ChainCeiling::producingNodes()` le rend, pour qu'il n'y ait qu'**une** réponse
à « qu'est-ce qui produit cet événement ? ».

<a id="etape-14-1-mesure"></a>
| Niveau | Ce qu'il affirme | Chaînes | Couples |
|---|---|---|---|
| `practical` | rien dans les deux artefacts n'interdit le déclenchement | **44** | **250** |
| `nominal` | une restriction écrite **démontre** qu'il n'a pas lieu | **5** | **33** |
| `indeterminate` | l'artefact dit qu'une restriction existe sans la représenter (`unrecorded`) | **6** | **44** |

Sur les 55 chaînes du corpus, **cinq passent donc de « affichée comme chaîne » à « nominale
seulement »**, et six de plus ne peuvent pas être tranchées. Le cas motivant est du second groupe et
c'est exactement ce qu'il fallait : `Zed Lex 1` / `event:card_played` rend **0 pratique, 4 nominaux,
1 indéterminé** — quatre écouteurs sont démontrés inertes (trois « quand tu joues **moi** » sur des
unités quand Fizz rejoue un sort, un qui attend un **gear**), et le cinquième est `Vex, Apathetic`,
dont la localité imprimée (« *while I'm at a battlefield* ») est `unrecorded`. La chaîne que le plan
de ce deck retient, `event:move_completed`, est **pratique 6/6** : la mesure sépare bien les deux.

**L'asymétrie est doctrinale et vaut d'être relue** : cette couche rend des **plafonds**, donc
l'absence d'obstacle vaut « atteignable » et jamais « certain ». Seul `nominal` est une
démonstration, et il ne se prononce que sur des restrictions écrites **des deux côtés**.
`unrecorded` reste `unrecorded` — le compter comme `any` referait, une couche plus haut, l'erreur
que 14.1 corrige.

**L'écran distingue les niveaux sans écarter personne** : une colonne « Lien » porte le niveau et le
compte des couples qui le fondent (`pratique 1/6` et `pratique 6/6` ne décrivent pas la même
chaîne), la légende définit les trois, et une chaîne nominale garde toutes ses colonnes. Le bloc du
plan affiche le niveau de **sa** chaîne, et le signale quand il est nominal.

<a id="etape-14-2"></a>

### 14.2 — Créditer les effets nichés dans les capacités déclenchées, et leurs produits — **livrée**

`Treasure Hunter` (« *When I move, play a Gold gear token exhausted* », relevé par Raulnet) :
son effet **joue** une carte — le motif exact qui fait de `Fizz, Trickster` un fournisseur de
`event:card_played` (420.4) — et il n'est pourtant crédité qu'écouteur de `move_completed`.
Hypothèse à vérifier en ouvrant le chantier : l'extraction ne lit pas les effets nichés dans
une capacité déclenchée. Et le produit du produit n'est pas modélisé non plus : le Gold token
est une ressource différée — la chaîne à deux bonds `move → token → ressource → jouer plus`
est exactement la matière du graphe de causalité (`CardKnowledge`, cycles de `card_combos`),
mais le **crédit direct** (fournisseur de `card_played`) est une incohérence d'étape 12, à
corriger ici.

<a id="etape-14-2-hypothese"></a>
**L'hypothèse est RÉFUTÉE, et il fallait la vérifier avant d'y toucher.** L'extraction lit
parfaitement les effets nichés : `InteractionIndexBuilder::walk()` descend l'artefact entier, et
**56 cartes du corpus portent un nœud `play`, dont 24 à l'intérieur d'une capacité déclenchée — les
56 sont créditées, zéro manquante**. `Fizz, Trickster` en est la preuve la plus nette : son `play`
est à **trois niveaux** sous un `triggered` (`sequence` → `optional` → `action`), et il est crédité.
La carte qui motivait la tranche réfute donc l'explication qu'on lui prêtait.

<a id="etape-14-2-vraie-cause"></a>
**La vraie cause est ailleurs, et c'est la divergence que l'étape 12 a payée deux fois.** La
grammaire produit un genre de nœud dédié, `create_token`, là où le vocabulaire fermé de
l'`EffectDictionary` dit `create_object` — et le corpus porte **les deux formes pour un même geste**
(3 cartes écrivent `effectId: create_object`, 96 portent `kind: create_token`). `ChainYield` faisait
la traduction ; `InteractionIndexBuilder` et `ChainCeiling` non. Le rendement comptait donc un token
créé pendant que l'index n'en voyait aucun. Corrigé par `Ast/Index/NodeEffect`, la **traduction
unique** que les trois lecteurs partagent désormais.

| Mesure | Avant | Après |
|---|---|---|
| cartes créditées fournisseur de `event:entered_board` | **0** | **96** |
| cartes créant un token et ne fournissant **rien** | **63** | **0** |
| clefs `provides` de l'index | 53 | **55** |
| appariements du corpus (`cost`) | 67 | **73** (+6, tous `zone:self:battlefield`) |

**Le crédit correct est `entered_board`, PAS `card_played`, et c'est le seul point où cette tranche
contredit son propre cadrage.** La règle **185 s'intitule « *Tokens are not cards* »**, et la 185.2.a
précise qu'un token « *can be played … following all the applicable steps for playing a card* » sans
jamais en devenir une ; l'`EventDictionary` exige d'ailleurs un paramètre `card` pour `card_played`.
Créditer `Treasure Hunter` de `card_played` ferait se déclencher « quand tu joues une carte » sur un
geste qui n'en joue aucune — l'inverse exact de ce que 14.1 corrige au même moment. Le token entre
sur le plateau (440.1, 351.1), donc il produit `entered_board`, ce que la table dit déjà de
`create_object`.

**Zéro nouvel appariement de chaîne en découle, et c'est un résultat, pas un échec** : aucune carte
du corpus n'écoute `entered_board` (0 consommateur). Les six appariements gagnés sont tous sur
`zone:self:battlefield`, côté *cost-enabling*. La correction vaut pour elle-même — deux dérivations
d'un même fait ne divergent plus, et le graphe de la [14.3](#etape-14-3) lira des arêtes justes.

**Le produit du produit reste hors périmètre**, comme le cadrage le prévoyait : le Gold gear token
porte son propre texte (187.5, « *Kill this, [E]: [Add] [A]* »), donc la chaîne à deux bonds
`move → token → ressource` demande que le graphe sache suivre un objet créé — c'est 14.3, avec
`CardKnowledge`.

### Ce que l'écran a déjà réglé, et qui n'est pas cette étape

Le panneau « Chaînes » a cessé le 2026-08-15 de dessiner une flèche « fournisseurs → écouteurs »
(elle affirmait un déclenchement là où le lien est nominal — le grief même de 14.1) et il montre
désormais les cartes que l'inventaire range **aux deux bouts** d'une clef, que rien n'affichait.
Les deux sont de l'**affichage** : aucun appariement n'a été recalculé, aucun chiffre n'a bougé.
14.1 et 14.2 restent entières — elles changeront ce que la mesure *dit*, pas ce qu'elle *montre*.

### Les gardes, hérités des étapes précédentes

Tout changement d'un chiffre publié par l'étape 12 entraîne dans le même geste : la remesure
(`make deck-remeasure`), la baseline (`resources/deck-baseline/`), et la re-dérivation des
playbooks avec **diff rapporté** — ils sont suivis dans git précisément pour rendre ce
déplacement visible, et si le critère de l'[étape 13](#etape-13) désigne une autre chaîne
quelque part, c'est une information qui remonte à Raulnet, jamais une correction silencieuse.

**Passés le 2026-08-16 pour 14.1 + 14.2**, la 14.2 ayant déplacé un chiffre publié (cost 67 → 73) :

| Garde | Résultat |
|---|---|
| `riftbound:deck-analyse:remeasure --fail-on-drift` | **384 valeurs, 0 écart** — aucun KPI ne bouge |
| `app:deck:baseline --game=riftbound` | diff limité à `generatedAt`, donc [jeté](corpus-baseline.md#diff-horodatage) — aucune distribution ne bouge |
| `riftbound:playbook:derive` | **0 écrit, 25 inchangés, 9 sans chaîne** — aucun plan ne bouge |

Le troisième était le vrai risque et il est passé par construction : le ⚖️ n°1 borne les candidates
à `trigger_enabling`, or les six appariements gagnés sont tous `cost_enabling`, et `trigger` reste à
55. Le niveau de lien de 14.1, lui, **n'entrait dans aucun critère** — c'était une colonne servie,
pas un filtre.

> **Cette dernière phrase a cessé d'être vraie le jour même**, et c'est le sujet de
> [l'amendement](#etape-14-amendement) : le niveau de lien est devenu un filtre de sélection, et le
> troisième garde a donc été repassé avec son propre diff (25 fichiers, **un seul** changement de
> plan). Les deux premiers gardes ne sont pas concernés — l'amendement ne touche aucun KPI ni
> aucune distribution, seulement le choix d'une candidate parmi celles déjà mesurées.

<a id="etape-14-arret"></a>
### Le point d'arrêt : le critère de l'étape 13 retenait une chaîne que la mesure dit inerte

> **TRANCHÉ (Raulnet, 2026-08-16) : l'option 2.** Les chaînes `nominal` sont écartées de la
> sélection de plan sous un **quatrième motif mesuré**, `practically_inert` ; les `indeterminate`
> restent éligibles. La section garde l'état du désaccord tel qu'il se présentait, parce que c'est
> lui qui fonde la décision — la mise en œuvre et sa confrontation sont [juste en
> dessous](#etape-14-amendement).

**Rien n'a bougé tout seul, et c'est justement ce qui posait la question.** Les corrections ne
changent aucune sélection ; mais la colonne de 14.1 rend visible un désaccord qui existait déjà, et
**trancher appartenait à Raulnet** — c'est une décision de critère, pas une correction.

`Kai Sa Daughter Of The Void By Prohell` porte exactement deux candidates `trigger_enabling` :

| Chaîne | Plafond | Assemblage T0 | Lien (14.1) |
|---|---|---|---|
| `event:permanent_killed` | **≤2** | 0,0423 | **nominal 4/4** |
| `event:card_played` | ≤1 | **0,0821** | **pratique 4/4** |

Le critère de l'[étape 13](#etape-13) retient le **plafond le plus haut**, donc
`event:permanent_killed` — et c'est la chaîne dont la mesure démontre qu'aucun de ses quatre couples
ne se déclenche : ses deux fournisseurs (`Brittle Steel`, `Thermo Beam`) tuent du **gear**, ses deux
écouteurs (`Watchful Sentry`, `Ferrous Forerunner`) sont des **unités** dont le Deathknell part
quand *elles* meurent. Tuer du gear ne fait jamais mourir une unité. L'autre candidate est à la fois
**pratique** et **plus probable à assembler**.

Un second deck est concerné plus doucement : `Vex Champion Deck` suit `event:unit_stunned`, dont le
lien est **indéterminé 7/7** (restrictions `unrecorded`) — ni démontré vivant, ni démontré mort.

La question à trancher : **la sélection de plan doit-elle exiger le lien pratique ?** Trois options,
sans recommandation, parce que le critère appartient au dossier :

1. **ne rien changer** — le plafond reste le critère, et le niveau de lien reste une colonne
   d'étude. `Kai'Sa` continue de suivre une chaîne inerte, ce que l'écran signale désormais ;
2. **écarter les chaînes `nominal`** des candidates, comme les trois motifs existants
   (`not_a_trigger_chain`, `out_of_hand`, `degenerate`) — un quatrième motif, mesuré comme eux.
   `Kai'Sa` basculerait sur `event:card_played` ; les quatre autres decks à chaîne nominale ne
   changeraient pas de plan, leur chaîne nominale n'étant pas celle qu'ils retiennent ;
3. **classer par niveau avant le plafond** — le plus intrusif, et le seul qui toucherait aussi les
   chaînes `indeterminate`, dont le niveau tient à un trou de grammaire et non à un fait de jeu.

L'option 2 se défend d'être **mesurée** comme les autres motifs ; l'option 3 ferait dépendre un plan
de ce que la grammaire n'a pas encore enregistré, ce que le dossier évite ailleurs. La confrontation
de l'étape 13 (temps 2) reste l'arbitre : un plan changé doit être remesuré avant d'être cru.

<a id="etape-14-amendement"></a>
### L'amendement du ⚖️ n°1 — un quatrième motif, mesuré comme les trois autres (2026-08-16)

**Ce que la décision change, en une phrase** : une chaîne dont **tous** les couples sont `nominal`
cesse d'être une candidate de plan. Le motif s'appelle `practically_inert` et rejoint
`not_a_trigger_chain`, `out_of_hand` et `degenerate` sur
[`ChainCandidate::unplannableReason()`](../../Service/Playbook/ChainCandidate.php) — même forme,
même contrat : il **lit** un verdict de mesure, il n'en fabrique aucun.

L'ordre des quatre motifs est une lecture et il est tenu : la **nature** borne l'ensemble des
candidates, le **lien** demande ensuite si cette chaîne fonctionne du tout, et les deux derniers
demandent si une **main** peut l'atteindre. Une chaîne inerte n'a pas à être interrogée sur sa
population — elle ne se joue par aucune main, tirable ou non.

**Ce que l'amendement n'écarte PAS, et c'est la moitié qui l'empêche de déborder** : les chaînes
`indeterminate`. `nominal` est une **démonstration** (une restriction écrite des deux côtés prouve
que le déclenchement n'a pas lieu), `indeterminate` est un `unrecorded` — une restriction que la
grammaire n'a pas enregistrée, tarifée dans `report-gaps`. Un trou de grammaire ne décide pas d'un
plan, ce qui est l'option 3 refusée pour la raison qui la rendait déjà la plus intrusive. Deux
tests tiennent cette frontière dans les deux sens.

**Une ligne `nominal` sans aucun couple confronté n'est pas une démonstration non plus**, et c'est
une garde et non une précaution décorative : le résumé d'un appariement part de `nominal` et ne
monte que si un couple le fait monter, donc une clef dont aucun artefact n'a pu être lu rendrait
`nominal` avec **zéro** couple. Écarter là-dessus retirerait un plan sur une absence de mesure.

<a id="etape-14-amendement-diff"></a>
#### Le diff du corpus : un seul deck bascule

`riftbound:playbook:derive` sur les 34 decks — **25 écrits, 9 sans chaîne, 0 refusé**, la même
distribution qu'avant : **aucun deck ne perd son playbook**. Un seul change de plan, et c'est celui
que le point d'arrêt nommait.

| `Kai Sa Daughter Of The Void By Prohell` | Plafond | Assemblage T0 | Lien | Goulot |
|---|---|---|---|---|
| avant — `event:permanent_killed` | ≤2 | 0,0423 | **nominal 4/4** | 1 |
| après — `event:card_played` | ≤1 | **0,0821** | **pratique 4/4** | 2 |

`Vex Champion Deck` **garde** `event:unit_stunned` (indéterminé 7/7), ce qui est la décision
appliquée plutôt que subie : c'est le second deck que le point d'arrêt signalait, et il est
exactement le cas que l'option 3 aurait emporté.

**Les 25 fichiers bougent quand même**, et c'est correct : le critère de sélection a changé pour
**tout le monde**, donc la provenance de chaque playbook — qui cite le critère mot pour mot —
serait fausse si elle ne bougeait pas. `contentFingerprint` suit, ce qui est précisément ce que la
task-15 lui demande : un plan dérivé bouge quand l'étude bouge, et la version doit le dire.
`derivedFrom` gagne au passage le **niveau de lien de la chaîne retenue**, sans quoi un lecteur ne
pourrait pas distinguer un plan pratique d'un plan seulement indéterminé.

Mesuré sur les 25 plans retenus : **24 pratiques**, **1 indéterminé** (`Vex Champion Deck`),
**0 nominal** — ce qui est la propriété que le motif existe pour tenir.

<a id="etape-14-amendement-confrontation"></a>
#### La confrontation (temps 2) — le plan changé domine sa colonne, et il coûte plus cher que les autres

Un plan changé doit être remesuré avant d'être cru : `riftbound:mulligan:cross` sur le deck qui
bascule, **20 000 parties par case**, les quatre blocs. Règle de lecture inchangée : [on lit une
colonne, jamais une ligne](#etape-10-colonne).

**`Kai Sa …`, nouveau plan `event:card_played`** (en premier / en second) :

| politique \ critère | jouable T1 | chaîne `d0` | chaîne `d1` |
|---|---|---|---|
| `keep` | 0,9145 / 0,9769 | 0,0825 / 0,0822 | 0,6151 / 0,6144 |
| `unplayable_first_turn` | 0,9765 / 0,9961 | 0,0617 / 0,0939 | 0,5132 / 0,6029 |
| **`keeps_for:…:d0`** (le plan dérivé) | 0,9352 / 0,9916 | **0,1695** / **0,1726** | 0,7682 / 0,7708 |
| `keeps_for:…:d1` | 0,9267 / 0,9849 | 0,0896 / 0,0895 | 0,7682 / 0,7708 |

**Le plan dérivé double la colonne qui le décrit** : 0,1695 contre 0,0825 pour un joueur générique
et 0,0617 pour `unplayable_first_turn` — l'écart le plus net des trois decks confrontés à ce jour.
Et il reproduit le résultat de l'[étape 13](#etape-13-confrontation) sur le point de courbe : se
tromper de point (`d1` sous le critère `d0`, 0,0896) coûte plus cher que de ne pas jouer le plan du
tout (0,0825).

**Ce qu'il coûte est publié tel quel, et il est plus élevé qu'ailleurs.** Sur la colonne générique,
le plan cède **0,0413 en premier** et 0,0045 en second à `unplayable_first_turn`, là où les deux
decks de l'étape 13 ne cédaient que 0,0003 à 0,0024. Ce deck creuse donc réellement, et l'asymétrie
entre les deux côtés est cohérente avec ce que l'[étape 6](#etape-6) interdit de moyenner : avec
trois runes presque tout est jouable, donc le plan ne sacrifie presque rien en second.

**Ce que la table du plan ABANDONNÉ dit, et ce qu'elle ne dit pas.** La même table sur
`event:permanent_killed` rend `keeps_for:…:d0` = 0,0853 / 0,0904 sur sa propre colonne, en cédant
0,0112 / 0,0041 sur la colonne générique. **Ces deux colonnes de chaîne ne se comparent pas** — ce
serait lire une ligne, c'est-à-dire changer de sujet. Ce qu'on peut en dire est plus simple et
suffit : le nombre est réel et répond à « la main tient-elle les deux bouts », alors que 14.1
démontre que ces deux bouts ne se déclenchent jamais l'un l'autre. **Une politique peut donc être
parfaitement efficace à poursuivre une chaîne inerte**, et c'est exactement pourquoi le lien devait
entrer dans la sélection plutôt que rester une colonne d'étude : aucune mesure de mulligan ne
pouvait le voir.

**Ce que la confrontation ne tranche pas**, et il faut le dire : elle chiffre le plan sur *sa*
colonne, jamais son effet sur une partie gagnée. Le temps 3 (les snapshots) reste le seul arbitre
de ça, et l'oracle reste [outillé à moitié](#etape-13-oracle) — il ne sait pas donner de plafond à
un critère de chaîne.

### 14.3 — Le cap : un graphe par deck, interrogé par contexte (vision Raulnet, 2026-08-16)

Ce vers quoi les deux raffinements tendent, énoncé pour ne pas le perdre : l'étape 14 nettoie
les **arêtes** (14.1 le lien pratique, 14.2 le crédit des effets nichés) pour qu'au-dessus
d'elles se construise **un graphe de causalité par deck dont chaque arête porte ses
prérequis** — runes disponibles, Energy/Power par domaine, permanents en jeu (un Seal posé),
état du trash. Le **contexte est une requête sur ce graphe**, jamais une énumération : « avec
N runes, tel Seal, tel trash, quelles arêtes sont payables et quels cycles atteignables ? »
donne à l'IA son playbook contextuel sans produire un artefact par combinaison (le principe
d'indexation du projet interdit l'espace énuméré — 0..12 runes × Seals × trash exploserait).

Les **cycles qui réamorcent leurs propres ressources** (untap/ready, re-jeu — bilan ≥ 0 sur le
cycle) se marquent **`infinite`** en bout de graphe : un fait dérivé du bilan, jamais un score.
C'est la jonction avec l'entrée `card_combos` de `.agent/roadmap.md` (cycles orientés sous
condition de bilan) et avec la 420.3 côté moteur (`Death from Below`, le rejeu en boucle) —
le graphe LES NOMME, le moteur saura un jour les JOUER, et les deux doivent se citer.

Couches : 14.1/14.2 ici (arêtes justes), le graphe et ses coûts dans `CardKnowledge`
(phase 3), l'interrogation contextuelle dans `GamePlan` — le playbook v2 dérivera ses
sections de ces requêtes, comme la v1 a dérivé son mulligan de l'étape 12.

<a id="etape-14-4"></a>
### 14.4 — La vue du graphe — **V1 livrée** (demande Raulnet, 2026-08-16)

Le graphe de 14.3 aura son écran dans la vue d'analyse de deck — un graphe sans vue est un
JSON que personne ne lit. Techno pressentie après tour d'horizon sous les contraintes du
dépôt (aucune chaîne de build, CDN avec `integrity` uniquement, couleurs par tokens `--rb-*`,
registre sobre) : **Cytoscape.js** — dédiée aux graphes nœuds-arêtes, un fichier CDN, layouts
automatiques, événements au clic (à brancher sur la modale de fiche carte EXISTANTE), style
par arête (le surlignage « payable dans ce contexte » de 14.3, la marque `infinite` d'un
cycle). Écartés : D3 (tout à écrire), Mermaid (interactivité nulle), vis-network (physique
permanente hors registre), SVG maison (le layout est le vrai problème). L'échelle nous sert :
~40 nœuds par deck.

Une **V1 est affichable avant la phase 3** : les appariements de l'étape 12 forment déjà un
graphe biparti (fournisseurs → clefs → écouteurs) — la vue naît sur ces données et s'enrichit
des coûts d'arêtes, des requêtes de contexte et des cycles quand `CardKnowledge` les dérive.

<a id="etape-14-4-livree"></a>
#### Ce que la V1 montre (livrée le 2026-08-16)

**La décision CDN est confirmée** (Raulnet) : `cytoscape@3.34.1` par jsDelivr, avec `integrity`
et `crossorigin` comme Bootstrap — mais **chargée par la seule page d'analyse** et jamais par
`base.html.twig` : 425 Kio n'ont rien à faire sur la fiche d'une carte. Le hash est calculé depuis
le fichier du CDN (`openssl dgst -sha384`), jamais recopié d'ailleurs, et un test vérifie que la
version est épinglée et que les deux attributs sont là — `crossorigin` compris, sans lequel le
navigateur ignorerait silencieusement le contrôle d'intégrité.

Un **troisième onglet « Graphe »**, adressable (`#graphe`) et à chargement paresseux comme
« Chaînes », sur la **même route** (`GET /api/decks/{id}/chains`) : deux vues d'un objet ne sont
pas deux objets, et un second point d'entrée aurait fini par répondre autre chose.

| Ce qu'on voit | D'où ça vient |
|---|---|
| nœuds-cartes (illustration + nom + quantité) | `providers` / `consumers` / `selfPaired` du payload |
| nœuds-clefs (`event:move_completed`, hexagone) | `key`, avec `nature` et le niveau de lien en toutes lettres |
| arêtes `carte → clef` et `clef → carte` | les deux extrémités, orientées par leur rôle |
| trait plein / pointillés / tirets / tiret-point | `practical` / `indeterminate` / `nominal` / non confronté |
| cadre d'accent + le mot « plan » | la chaîne que le playbook retient |

**Le quatrième trait était un fantôme, et c'était un défaut** (retour d'écran de Raulnet,
2026-08-16) : `unmeasured` partageait la forme de `practical` et ne s'en distinguait que par une
opacité de 0,28, si basse que les arêtes `zone:`/`resource:` étaient introuvables — les liens
`Fizz → zone:self:trash` que l'étape 14 venait justement de rendre visibles dans le payload. **« La
question du lien ne se pose pas » se lisait comme « négligeable »**, ce qui est le contraire : une
clef de coût est une mesure de plein droit, c'est son *lien* qui n'a aucun sujet à confronter. Le
tiret-point lui donne une forme d'une autre **nature** plutôt qu'un trait plus pâle, ce qui ferme le
vocabulaire par la forme : les quatre se distinguent sans qu'on ait à comparer deux opacités.

**Ce que cette vue ajoute et que la table ne peut pas montrer** : une carte qui tient plusieurs
chaînes est **un** nœud d'où partent plusieurs arêtes. C'est la seule raison d'avoir un graphe, et
c'est déjà utile avant 14.3.

<a id="etape-14-4-arete"></a>
**Le seul champ ajouté au payload, et pourquoi il ne pouvait pas être une maille plus grosse.**
Une arête d'un graphe biparti est **une extrémité dans un rôle**, jamais un couple — un couple
(fournisseur, écouteur) est un *chemin* de deux arêtes à travers le nœud-clef. Le résumé de ligne
de 14.1 (`nominal 4/4`) ne peut donc pas colorer une arête sans mentir : sur une chaîne
`pratique 1/6`, les six arêtes se seraient affichées pratiques, ce qui est exactement le grief que
14.1 corrige. `link` porte donc `byProvider` et `byConsumer` — **la même confrontation, résumée par
le `strongest()` que le résumé de ligne applique déjà**, et non une seconde mesure :
`RiftboundDeckInteractions::linkFor()` calculait chaque couple et n'en gardait que la somme. Un
test tient la propriété qui empêche les deux lectures de diverger — *le résumé de ligne est le plus
fort des extrémités*.

Mesuré sur la chaîne qui a ouvert l'étape 14 : `event:card_played` rend `byConsumer` =
`{ogn-199-298: nominal}` — l'écouteur est nommé inerte **à lui seul**, ce que `nominal 1/1` ne
disait que de la chaîne.

**Ce qu'une arête ne dit pas, et la légende le répète** : `pratique` de part et d'autre d'une clef
ne prouve pas que *ce* couple-là fonctionne — un graphe invite à suivre les chemins du doigt. Seul
`nominal` reste une démonstration.

**Les gardes sont passés, et le seul risque réel était le troisième** :

| Garde | Résultat |
|---|---|
| `riftbound:deck-analyse:remeasure --fail-on-drift` | **384 valeurs, 0 écart** |
| `riftbound:playbook:derive` | **0 écrit, 25 inchangés, 9 sans chaîne** — aucun fichier suivi ne bouge |

Le second demandait une décision : `derivedFrom` recopiait `link` **entier**, donc les deux
nouvelles cartes seraient entrées dans `contentFingerprint` et auraient déplacé la version des 25
plans — périmant le `detail.plan.version` de toutes les parties déjà jouées (task-15) pour une
donnée d'affichage qu'**aucun critère ne lit**. Le dériveur n'écrit donc que le **résumé** : une
provenance dit pourquoi ce plan a été retenu, elle n'est pas un miroir du payload.

**Écarté nommément dans cette V1** :

- **aucun score, aucun classement, aucune épaisseur d'importance** — toutes les arêtes ont la même
  épaisseur et aucun nœud n'est dimensionné par son degré. Les niveaux se distinguent par le
  pointillé (un vocabulaire fermé) et non par une teinte de note : du vert contre du rouge se
  lirait comme une appréciation, ce que le dossier interdit ;
- **aucune couleur littérale dans le JS** — Cytoscape peint sur un `<canvas>` et ne lit aucune
  feuille, donc les teintes sont **lues** dans les tokens `--rb-*` par `getComputedStyle`. Un token
  manquant arrête la vue avec un message plutôt que de peindre avec un repli en dur, qui serait la
  seule couleur littérale du fichier et survivrait à toutes les mises à jour du thème ;
- **aucune animation, sans condition** — `animate: false` sur le layout, donc `prefers-reduced-motion`
  est tenu par construction plutôt que par une branche qui pourrait un jour être oubliée. Layout
  `concentric` (deux anneaux pour les deux familles) et non une simulation de forces : une physique
  redonnerait un dessin différent à chaque ouverture, donc une vue qu'on ne peut ni comparer ni
  décrire ;
- **le glyphe `⇄` n'est pas repris** : une carte aux deux bouts porte deux arêtes vers la même
  clef, une dans chaque sens — le graphe **montre** ce que la table devait écrire. Le mot reste
  dans le survol ;
- **l'accessibilité n'est pas perdue mais elle n'est pas ici** : un canvas ne se navigue pas au
  clavier, et le panneau « Chaînes » porte la même donnée en table, avec de vrais liens. C'est ce
  qui autorise à dessiner plutôt qu'à décrire — à ne pas oublier si la table venait à disparaître ;
- **ouvrir les deux onglets appelle la route deux fois.** Coût déclaré : les deux vues sont
  paresseuses et indépendantes, et mutualiser demanderait un cache partagé entre deux modules qui
  n'ont sinon rien à se dire.

**Ce que la V1 prépare sans le faire** (14.3 et 14.5) : le style **par arête** est déjà la façon
dont ce module s'exprime, donc le surlignage « payable dans ce contexte » et la marque `infinite`
s'y poseront comme un niveau de plus — un `data` sur l'arête et une entrée dans la table de rendu,
pas une reprise. Ce qui manquera ce jour-là est côté serveur : un prérequis par arête, et le bilan
de 14.5 à la maille du nœud.

**Une remontée au design** : le thème n'a **aucun composant « aire de graphe »**. `.rb-graph` et son
infobulle vivent dans `public/css/deck-graph.css`, chargé par la seule page d'analyse — même
traitement que `rb-bd-tools.css` pour la colonne d'outils du plateau, et pour la même raison.

### 14.5 — Les performances sur le graphe (demande Raulnet, 2026-08-16)

Pour que la prise de décision puisse comparer des chemins, les nœuds et les arêtes du graphe
de 14.3 portent leur **bilan en termes de jeu** : `+X Might`, `+N pioche`, `+/-N trash`,
`+Energy/Power`, kills, tokens… — les FAITS que le texte de la carte affirme, extraits via le
vocabulaire fermé des effets, jamais des valeurs d'appréciation. La frontière est celle de
`.agent/ai.md` : le graphe dit *ce que le chemin produit*, la couche IA (`HeuristicWeight`,
réglée contre un taux de victoire mesuré) dira *ce que ça vaut* — aucun poids ne s'écrit dans
le graphe.

Trois points d'appui existants : le champ `yield` (`gains`/`costs`/`unpriced`) que `ChainYield`
calcule déjà au niveau des appariements de l'étape 12 — la graine de ce bilan, à porter à la
maille du nœud/arête ; la catégorie **`unpriced`**, qui reste la forme honnête quand le CardAst
ne type pas un montant (on nomme le trou, on n'invente pas un chiffre) ; et le bilan ≥ 0 des
cycles `infinite` de 14.3, qui EST une somme de ces mêmes deltas — 14.5 est donc un prérequis
de la marque `infinite`, pas un supplément.

<a id="etape-14-6"></a>
### 14.6 — Le budget de Power par domaine — **livré** (demande Raulnet, 2026-08-16)

Né de la relecture du graphe de 14.4 : « *Fizz demande une rune Chaos et n'est pas relié au
Seal* ». Le rattachement est **réel** — la 164.2.b fait d'une rune de base une source de 1 Power
de son domaine, et `Seal of Discord` en ajoute un de Chaos — et il n'apparaissait nulle part.

**L'arbitrage : un agrégat, jamais une arête.** **487 des 967 cartes** du corpus impriment un
Power. Relier chaque demandeur à chaque fournisseur ferait du nœud fournisseur une étoile de
plusieurs centaines d'arêtes — un dessin qui ne dit rien. La question se répond par des
**totaux**, et le panneau est cet agrégat.

#### Ce qu'il rend, par domaine

Quatre entiers, **et aucun cinquième** :

| Colonne | Source | Corpus |
|---|---|---|
| `demand.printed` | `costs.power` × copies, cartes **mono-domaine** | 444 cartes concernées |
| `demand.text` | les nœuds de coût `kind: resource` de l'artefact × copies | 157 cartes, 201 nœuds |
| `supply.runes` | la section Runes de la liste (164.2.b) | 12 par deck (103.4.a) |
| `supply.providers` | les nœuds `add_resource` à `domain` écrit × copies | 12 nœuds, les **6 Seals** ×2 tirages |

<a id="etape-14-6-recurrence"></a>
**Aucun total, et la raison a été trouvée en écrivant l'écran.** Une première version sommait
`imprimé + texte` et `runes + [Add]`. C'est faux des deux côtés : les quatre nombres n'ont pas la
même **récurrence** — un coût imprimé se paie une fois par exemplaire, une rune recyclée quitte le
jeu (417.1.b), une capacité se réactive à volonté. Sommer une capacité réutilisable et une
ressource à usage unique fabriquerait le nombre que ce panneau existe pour ne pas produire.

**Une même carte est souvent des deux côtés**, et c'est le montage du test qui l'a appris :
`Seal of Discord` coûte 1 Power Chaos *et* en ajoute 1. Un fournisseur qu'il faut d'abord payer
n'est pas un fournisseur gratuit — précisément la lecture qu'un écart aurait effacée.

<a id="etape-14-6-ambigu"></a>
#### Les ambiguës sont comptées, jamais réparties

Trois motifs, chacun un aveu nommé plutôt qu'un reste :

| Motif | Ce que la donnée ne dit pas | Corpus |
|---|---|---|
| `multi_domain` | `power: 1` sous deux domaines ne distingue pas « l'un ou l'autre » de « un de chaque » | **41 cartes** |
| `undeclared_domain` | `domain: null` — le Power Universal (163.2.b) et un domaine non écrit sont indistinguables | 15 nœuds `add_resource`, 69 nœuds de coût |
| `uncountable_amount` | un montant non constant (`chosen_amount`) : aucun nombre à sommer | 1 `add_resource` (`Ancient Henge`), 2 coûts |

C'est le **même refus** que `CardCost::isRepresentable()` côté moteur, et la même ambiguïté que
`.agent/roadmap.md` relève sur l'`alternateCost` de `Death from Below`.

<a id="etape-14-6-frontiere"></a>
#### La frontière avec les KPI de ressources — instruite avant d'écrire

Trois questions voisines, trois réponses différentes, **aucune ne recalcule l'autre** :

| | Ce qu'il répond | Unité |
|---|---|---|
| [KPI 15](kpi-resources.md#kpi-15) `domainBalance` | quelle **part** du Power va à quelle couleur, contre la part de runes | des parts, et un écart |
| [KPI 17](kpi-resources.md#kpi-17) `powerBalance` | à quelle vitesse le deck consume son plateau | un total, **sans domaine** |
| ce panneau | **combien** chaque domaine demande et offre | des totaux, par domaine |

Deux différences sont structurelles :

- **le KPI 15 répartit les bi-domaines, ce panneau non.** Le KPI compte le Power d'une carte
  bi-domaine sous **chacun** de ses domaines — une lecture que
  [son propre dossier](kpi-resources.md#bi-domaines) documente comme optimiste. Les deux chiffres
  **divergent donc** sur tout deck portant une telle carte, et c'est voulu : additionner sous deux
  domaines un Power qu'on ne paiera qu'une fois est exactement ce qu'un total ne doit pas faire ;
- **le KPI 17 est l'invariant qui les rattache**, et il est vérifié : la somme de toutes les
  lignes `demand.printed` **plus** la ligne `multi_domain` égale `powerDemanded`. **Mesuré sur les
  35 decks du corpus : 0 écart.** C'est ce qui prouve qu'aucune carte n'est perdue ni comptée deux
  fois, sans que le panneau ait à relire le KPI.

#### Ce qui a été écarté nommément

- **l'index d'interactions n'a PAS été étendu**, alors que la demande l'envisageait. Il est
  `clef => liste de cartes` et ne porte **aucun montant** : même avec des clefs
  `resource:power:chaos`, il faudrait relire les artefacts pour les nombres. L'étendre aurait donc
  produit une **seconde dérivation d'un même fait** — ce que ce dossier refuse — et fait bouger des
  appariements, avec l'historique qu'on sait (le correctif `fromZone` a déplacé
  `zone:self:trash` de 5 à 47 demandeurs). Le `domain` était déjà dans les artefacts, sur les deux
  nœuds ; c'est de là qu'il est lu ;
- **la population est le main deck**, comme tous les KPI de cette couche. Ce qu'elle écarte est
  **compté** (`outside`) plutôt que tu : le Legend de `Kai'Sa Daughter Of The Void` ajoute du Power
  sans jamais être tiré, et le taire ferait lire une offre absente là où elle est permanente ;
- **l'Energy n'a pas de ligne** : elle n'a pas de domaine (164.2.a), donc la question ne se pose
  pas pour elle.

#### L'annotation du nœud fournisseur dans le graphe — nommée, pas écrite

Le nœud `Seal of Discord` du graphe de 14.4 pourrait porter « *fournit Power Chaos · la liste en
demande N* ». Ce n'est pas fait : le graphe est construit sur les **appariements** de l'étape 12 et
n'a aujourd'hui aucun canal pour une donnée qui n'est pas une arête. Ce qui le débloque est une
maille de nœud dans `deck-graph.js` qui accepte une annotation hors appariement — le panneau, lui,
répond déjà à la question posée.

<a id="etape-14-confrontation-guide"></a>
### La confrontation « dérivation contre guide » — exercée (2026-08-15), et elle a tarifé trois pertes

Le contrat de la task-14 — *« si la dérivation ne retrouve pas le plan que le guide décrit, l'écart
s'instruit, il ne s'écrase pas »* — a été exercé pour la première fois, sur le 35e deck du corpus
(`kennen_miracle_yt`), arrivé **avec** la transcription du guide vidéo de son auteur.

**Le résultat principal est un accord** : la dérivation retient `event:move_completed` (plafond 6,
lien `practical` 6/6, assemblage 0,1611) et ses deux extrémités sont exactement les cartes dont le
guide fait son ouverture idéale — `Ride the Wind` / `Tideturner` / `Flash` d'un bout,
`Traveling Merchant` / `Treasure Hunter` de l'autre. Le mulligan que l'auteur décrit à voix haute
**est** le critère `d0`, appliqué sans le nommer. C'est le second contrôle du genre après
[`Zed Lex 1`](#etape-13-selection) et le premier contre une source qui **ignore ce projet**, ce qui
écarte le biais du lecteur que le premier ne pouvait pas écarter.

**Trois pertes ont été nommées et mesurées au passage**, chacune d'une cause différente — l'index qui
ne lisait jamais `fromZone` (68 cartes, dont 41 sur `zone:self:trash` contre 5 demandeurs),
**corrigé le 2026-08-16** ([`zone:self:trash` passe de 5 à 47 demandeurs, 65 cartes changent d'entrée,
et aucun playbook ne bouge](limits.md#derivation-contre-guide-fromzone-corrige)) ; le
lien `predict → card_seen_while_looking` **délibérément** absent faute d'une règle qui nomme le
moment ; et l'absence d'un rôle « s'échelonne sur » pour un coût réduit par la taille d'une zone. Le
détail, les chiffres et ce qui débloque chacune :
[`limits.md#derivation-contre-guide`](limits.md#derivation-contre-guide). La moitié mesurable (table
croisée, 20 000 parties par case) y est publiée aussi — le plan dérivé domine sa colonne sur les deux
côtés, et il ne fait pire qu'`unplayable_first_turn` sur aucune, comme sur les deux decks de
l'[étape 13](#etape-13-confrontation).

<a id="etape-14-confrontation-guide-2"></a>
### La confrontation « dérivation contre guide », seconde fois — un REFUS (2026-08-17)

Le même contrat, exercé sur le 36e deck (`azir_emperor_of_the_sands_germany_rocklho`, le vainqueur
du premier tournoi européen, déposé **avec** la transcription de son débrief vidéo), et l'issue est
l'inverse de la première : **la dérivation refuse** — aucune chaîne `trigger_enabling`, une seule clef
de coût (`zone:self:battlefield` : les tokens nourrissent `Deathgrip`), pas de playbook — là où le
guide décrit trois moteurs et un mulligan en toutes lettres.

**La première cause est en amont de l'index et de la grammaire** : `cards.normalized.json` perd
l'Effect Text (136) et le Might Bonus (137) de **tous** les Equipment du corpus — 40 cartes, 15 decks
sur 36, et sur celui-ci 16 exemplaires sur 39, dont `Eye of the Herald`, l'écouteur de la seule
chaîne `event:move_completed` que ce deck aurait. Les trois autres sont dans l'index : une condition
`event_occurred` n'entre jamais en `requires` (14 cartes — la colonne `condition_enabling`), `keyword:`
n'est écrit par personne (112 nœuds sur 92 cartes, contrairement à ce que
[l'étape 12](#etape-12) affirme deux sections plus bas), et le « pour chaque » d'`Arise!` est le
troisième rôle de [Rhasa](limits.md#derivation-contre-guide-cout-echelonne). Le détail, les chiffres,
le ⚖️ du point 1 et ce que le mulligan du guide dit du motif `out_of_hand` :
[`limits.md#derivation-contre-guide-azir`](limits.md#derivation-contre-guide-azir).

<a id="etape-14-confrontation-guide-2-task20"></a>
### Ce que la task-20 y a répondu — la chaîne existe, le refus tient (2026-08-17, le soir)

**Le point 1 et le point 3 sont fermés le jour même.** L'Effect Text (136) et le Might Bonus (137)
entrent dans le corpus — carte normalisée, deux colonnes d'entité, fiche de carte, et une **section
à part** de l'artefact (`effectTextAbilities`, schéma 2.151) analysée par la même grammaire, parce
que la 136.2.c en fait les capacités de la carte **porteuse** et non de l'Equipment. Et `keyword:`
est enfin écrit : la lecture de `grantedKeywordId` était placée après un `continue` qui l'écartait,
donc `provides` gagne douze clefs (55 → 67 au total). Les points 2 et 4 restent ouverts,
délibérément — les mesurer dans le même geste aurait rendu le diff illisible.

**La chaîne que le guide décrit apparaît, et c'est le seul mouvement du corpus** :
`riftbound:deck:interactions` ne déplace **qu'Azir** sur les 36 decks (trigger 0 → 1, corpus
58 → 59), et `--detail` publie `event:move_completed`, `ogn-043-298, sfd-177-221 → sfd-153-221`.
Trois playbooks sur 26 bougent au passage, tous par la même carte (`Last Rites`, dont l'Effect Text
joue une unité depuis la trash et qui devient donc fournisseur d'`event:card_played`), **aucun ne
change de plan** : deux gagnent un point de plafond, le troisième une candidate à départager.

**La dérivation refuse toujours ce deck, et c'est un refus PLUS PRÉCIS** : le lien de
l'[étape 14.1](#etape-14-1) mesure `nominal(2/2)`, donc `practically_inert` — le motif de
[l'amendement du ⚖️ n°1](#etape-14-amendement). Le corpus reste à **26 playbooks sur 36**.

Deux choses à instruire, publiées et non tranchées, avec les règles qui les fondent :
[`limits.md#derivation-contre-guide-azir-task20`](limits.md#derivation-contre-guide-azir-task20).
La première est que ce `nominal` est **douteux** — `ChainLink` confronte les types de la carte, or
dans une section d'Effect Text « *I* » désigne le **porteur** (136.2.d, 718.3, 719.1) et non le
gear ; la seconde est que la chaîne a **0 exemplaire fournisseur au main deck**, ce qui est mot
pour mot le cas à bout garanti que
[l'instruction du matin](limits.md#derivation-contre-guide-azir-garanti) annonçait comme la chose à
ne pas reperdre le jour où cette chaîne existerait.

<a id="etape-14-confrontation-guide-3"></a>
### La confrontation « dérivation contre guide », troisième fois — un PLAN, et il est faux (2026-09-07)

Le même contrat, exercé sur le 37e deck (`ornn_fire_below_the_mountain`, la liste de The Manland
vainqueur du tournoi majeur de Barcelone, déposée **avec** la transcription de la vidéo qui la
commente), et l'issue est une **troisième** : ni l'accord de `kennen_miracle_yt`, ni le refus
d'`azir` — la dérivation **répond**, elle écrit le **27e playbook**, et ce playbook ne tient pas.

La candidate unique est `event:permanent_killed` (plafond ≤3, lien `practical` 4/0/2, assemblage T0
0,1195), et **la moitié `practical` de son lien est une lecture erronée que les artefacts suffisent
à réfuter** : ses deux écouteurs (`Scuttle Crab`, `Sprite Fountain`) écoutent leur **propre** mort
(383.4.a), et son seul fournisseur ayant des exemplaires au main deck, `Poro Snax`, porte un `kill`
dont la cible est `{determiner: self, reference: {role: self}}` — il ne tue que lui-même.
`ChainLink::onItself()` ne démontre l'impossibilité que par le **type** et le **côté** de la cible
du nœud producteur, tous deux vides ici ; le **déterminant** est dans l'artefact et n'est pas lu.
Lu correctement, ce deck rejoindrait les « sans chaîne » en `out_of_hand`, ses deux fournisseurs
légitimes (`Disarming Rake`, `Pickpocket`) étant au **sideboard**.

**Aucun des moteurs du guide n'est vu par l'inventaire**, et les quatre causes sont distinctes :
`event:card_played` n'a **aucun fournisseur dans ce deck** pour huit écouteurs — dont `Pit Crew`,
le moteur central (le point 2 d'`azir` retrouvé sur un autre mécanisme) ; `event:conquered` a **zéro
fournisseur au corpus entier**, ce qui met `Seat of Power` et `Veiled Temple` en cul-de-sac ; un
`cost_modifier` n'a **aucun rôle** dans les cinq colonnes de [§5.2](#etape-12), donc `Ornn's Forge`
ne fournit rien ; et une `useRestriction` ne **type pas** la clef de ressource, donc la Legend est
appariée à `Clockwork Keeper`, une unité qu'elle ne peut pas payer.

**Et pour la première fois la moitié mesurable porte sur le PLAN** : il existe enfin une clef à
passer à `--chain1`, ce dont la confrontation `azir` se plaignait nommément. Le critère générique
sature (`keep` optimal sur 99,66 % des mains au tour 1 sur le play, coût de ne pas savoir +0,0034),
la chaîne mesurée retrouve sa forme close (0,1277 simulé contre 0,1195 au KPI 6), et
`--mulligan1` **ne sait pas chasser** le critère qu'on lui donne à noter — les quantiles de m sont
identiques au caractère près avec et sans `--chain1`. C'est le `--criterion` manquant du temps 2,
dit par une mesure et non par une absence. Le détail, les artefacts cités et les 30 parties CPU
contre CPU (22-8, 0 sans gagnant, 352 `attach` et 128 `ready` résolus — le moteur JOUE la boucle que
l'index ne voit pas) : [`limits.md#derivation-contre-guide-ornn`](limits.md#derivation-contre-guide-ornn).

<a id="etape-15"></a>
## Étape 15 — le REJEU d'une carte, la sixième nature — **livrée** (2026-10-15)

L'[étape 12](#etape-12) apparie deux cartes sur une clef commune ; une chaîne de rejeu n'en avait pas, parce que son lien
passe par un geste — rejouer la carte. Le concept, précisé par Raulnet au lancement de la task-233 : « *ici on a toujours
la même carte, qui change de zone* » — une **trajectoire d'entité**, une carte quitte une zone jouable et y revient, donc
son effet se refait (124, 359.3.d). Ce qui varie est **qui la déplace** : une autre carte (le dériveur assemble, une clef
`replay:`), ou elle-même (un fait de la carte, `selfReplays`, aucune chaîne tentée). Les trois routes — main, trash, deck —
sont trois zones de passage de la trajectoire, pas trois concepts.

Ce qui est livré : la nature `replay` (§5.2, éligible comme plan), l'index **1.1** (`replay:hand:{self|either}`,
`replay:trash:spell`, `replay:trash:{unit|gear}:{discard|kill|burn}`, `replay:deck`, `selfReplays`), son plafond, son lien
et son rendement (`Ast/Index/ReplayChain`), et deux pertes annexes réparées d'abord — `left_board` fourni (383.2.c.3),
les `alternatives` d'un déclencheur indexées. Deux clefs se publient sans jamais fonder un plan : `either` (⚖️ n°2 A) et
la route deck (⚖️ n°4 A, 417.5). Le détail, les mesures sur les 38 decks et la quatrième confrontation :
[ADR 0156](../../../../../docs/adr/0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md),
[`limits.md#derivation-contre-guide-ziggs`](limits.md#derivation-contre-guide-ziggs),
[`limits.md#derivation-contre-guide-lux-combo`](limits.md#derivation-contre-guide-lux-combo), et le dossier de la
[task-233](../../../../../docs/tasks/task-233-le-rejeu-d-une-carte-ce-que-le-deriveur-ne-voit-pas.md#mesures).
