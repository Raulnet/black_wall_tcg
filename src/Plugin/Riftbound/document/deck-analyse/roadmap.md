# Feuille de route de l'analyse de deck

> Volet de l'analyse de deck Riftbound. Voir [`README.md`](README.md) pour le modèle de jeu,
> [`KPI_INDEX.md`](KPI_INDEX.md) pour les 27 KPI,
> [`../../../../../docs/DECK_ANALYSE.md`](../../../../../docs/DECK_ANALYSE.md) pour la couche générique.

Sept étapes, dont une seule est livrée. **L'état de chaque étape est tenu à jour ici** — c'est
le seul endroit du dossier qui dit ce qui n'existe pas encore, tous les autres décrivant ce
qui existe.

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
| [1](#etape-1) | Légalité structurelle en checklist, table `card_legality` | à faire |
| [2](#etape-2) | Seuils **mesurés** sur le corpus (`corpusBaseline`) | à faire |
| [3](#etape-3) | Synergies dérivées de l'AST plutôt que déclarées | à faire |
| [4](#etape-4) | Archétype comme prior déclaré, jamais comme verdict | bloquée par l'étape 2 |
| [5](#etape-5) | Fenêtre d'analyse paramétrable au-delà de T1–T6 | à faire |
| [6](#etape-6) | Simulation : mains, mulligan, puis parties | à faire |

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
passé de 16 à 20 listes, et **plusieurs tableaux ne listent encore qu'un sous-ensemble** ;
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
## Étape 1 — légalité structurelle, en checklist ancrée sur les règles — à faire

Une **liste de contraintes**, chacune portant son numéro de règle, sur le modèle de
`docs/getdesign.md` §12.3 : `{ ruleId, status, actual, expected, subject }` avec
`status ∈ {pass, fail, open}`.

- `open` n'est **pas** une sévérité : c'est une contrainte qu'aucun numéro de règle ne fixe
  (le sideboard 8/10 de §20). Une contrainte sans règle s'affiche `open`, jamais `fail`, et
  inventer un numéro plausible est interdit.
- Pas de champ `severity`. Une règle est respectée, violée, ou non établie.
- `deckLegal` peut être **dérivé** (`aucun fail`) mais ne bloque rien : les 27 KPI tournent
  sur un deck illégal comme sur un autre.

À réutiliser plutôt qu'à recalculer : l'identité de domaine ([KPI 22](kpi-permission.md#kpi-22)),
les cartes interdites ([KPI 25](kpi-permission.md#kpi-25)), les battlefields apportés
([KPI 19](kpi-board.md#kpi-19)). Restent à écrire : les copies par nom (103.2.b) et l'exception
du Chosen Champion (103.2.b.1), les tailles (101.2, 101.4), la contrainte `Unique` (825).

Et la sortie du booléen : introduire `card_legality` clefée `(carte, format)`, faire lire le
KPI 25 dessus, garder `Card::$banned` en repli tant que la table est vide. Le champ est saisi
à la main et doit survivre aux imports — propriété facile à casser, donc à documenter.

<a id="etape-2"></a>
## Étape 2 — des seuils mesurés, jamais choisis — à faire

Une **ligne de base de corpus** (`corpusBaseline`) versionnée : par KPI, la distribution
observée (min, quartiles, max, effectif), avec sa date et son `schemaVersion`. Puis une
lecture d'un deck **relative** à cette distribution, jamais absolue.

Le corpus produit déjà des constantes que personne n'a soufflées : `bestRatio` plafonne à
1,50 ([KPI 18](kpi-board.md#kpi-18)), aucune `attritionPressure` ne dépasse 1 (max 0,423,
[KPI 17](kpi-resources.md#kpi-17)), `medianTurn` vaut T4 partout où il existe
([KPI 2](kpi-draw.md#kpi-2)) — un seuil qui ne discrimine pas est une information sur le seuil.

Trois règles non négociables : le seuil est une **donnée** régénérable et datée, pas du code ;
un percentile est un **fait**, pas un jugement ; l'**effectif** est publié avec le seuil — un
quartile sur 20 listes préconstruites n'est pas un quartile sur le méta, et cette limite doit
vivre dans la charge utile, pas seulement dans un document.

<a id="etape-3"></a>
## Étape 3 — dériver les groupes de synergie — à faire

Le [KPI 6](kpi-combo.md#kpi-6) sait déjà répondre ; ce qui manque, c'est **l'entrée**. Les
groupes sont déclarés à la main via le paramètre `combos`, et la combo par défaut
(champion × gear) est muette sur 5 decks sur 15.

À construire : dériver des groupes candidats depuis l'AST (le profileur sait déjà lire un
filtre de nœud — c'est ce qui fait marcher le typage de la récursion dans `maxUses`), compter
les activateurs et les bénéficiaires, repérer les synergies orphelines, et croiser `maxUses`
avec le KPI 6 en **deux champs distincts** — [`usage-bound.md`](usage-bound.md#ce-qui-reste)
prévient du piège : un seul nombre rendrait la borne probabiliste par accident.

Interdits propres à l'étape : pas de « score de synergie » (pondérer une arête serait un poids
inventé), pas de copies virtuelles ([le piège](usage-bound.md#copies-virtuelles)), et l'ordre
de `disjointGroups()` doit devenir **déterministe et documenté** — sinon la même liste donnera
deux probabilités selon l'ordre de balayage.

<a id="etape-4"></a>
## Étape 4 — archétype : un prior, pas un verdict — bloquée par l'étape 2

`getdesign.md` §12.3 traite déjà le Champion Legend comme le prior d'archétype et marque sa
distribution comme **non calibrée**. Ce qui reste à faire est une classification qui **cite
les KPI qui la produisent** et reste `null` quand aucune signature ne se dégage.

Elle se calibre sur la ligne de base de l'étape 2 : **sans elle, elle n'a pas de socle et ne
doit pas être écrite.**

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
