# Étape 10 — journal de chantier

> **L'état officiel de l'étape est dans [`roadmap.md`](roadmap.md#etape-10)**, qui reste le seul
> endroit du dossier disant ce qui n'existe pas encore. Ce fichier porte le **chemin** — le
> découpage en tâches, ce que chacune vérifie et ce qu'elle a trouvé — et disparaît quand l'étape
> est livrée. Même contrat que [le journal de l'étape 6](etape-6-journal.md), et que celui de
> l'étape 11, replié dans la roadmap le 2026-08-07.
>
> Les quatre interdits de l'étape sont dans [`roadmap.md`](roadmap.md#etape-10) et ne sont pas
> recopiés ici.

**Objet : qu'une politique et un critère puissent nommer le plan qu'ils servent.** Le livrable est
la [table croisée](roadmap.md#etape-10-croise), pas la diagonale — une politique mesurée contre son
propre plan a raison par construction.

> **Mise en pause le 2026-08-08 après la tâche 3, reprise le 2026-08-09.** Ce que l'étape
> supposait est faux : un plan de deck ne s'écrit pas à la main, il se **dérive** — pas
> l'archétype, qui reste un verdict déclaré, mais les **chaînes**, qui sont des faits sur
> l'interaction de deux cartes et que l'AST porte déjà. L'[étape 12](roadmap.md#etape-12) a produit
> cet inventaire et est livrée ; les deux choses annoncées ont changé, et c'est la
> [tâche 3b](#t3b) : la **source** du contenu d'un playbook, et son critère, qui mesure désormais
> une **distance** à une chaîne au lieu d'une combo réunie. Rien de ce qui avait été livré n'est
> jeté.

<a id="reprise"></a>
## Reprise — mesurer, pas se souvenir

```bash
make start && make test && make stan
make ast-report LIMIT=5     # unresolved 0, unparsed 0, gaps : 2 sites SILENT_DISCARD connus
git log --oneline -8
```

| # | Tâche | État |
|---|---|---|
| [0](#t0) | Ce que le critère universel ne dit pas — mesuré | **fait** (2026-08-08) |
| [1](#t1) | Rendre le critère **séparable et nommé** — sans rien déplacer | **fait** (2026-08-08) — [no-op vérifié](#t1-noop) |
| [2](#t2) | Un **second critère**, celui que le corpus réclame | **fait** (2026-08-08) — [0,983 contre 0,43](#t2-mesure) |
| [3](#t3) | Le playbook **déclaré** | **fait** (2026-08-08) — [le format, pas les playbooks](#t3-ecrits) |
| [3b](#t3b) | La **distance à une chaîne** — le critère que l'étape 12 rend possible | **fait** (2026-08-09) — [la courbe](#t3b-mesure) |
| [4](#t4) | La table croisée | **fait** (2026-08-09) — [le tableau](#t4-tableau) |
| [5](#t5) | Les gardes, et la remesure | **fait** (2026-08-09) — [le balayage](#t5-balayage) |

---

<a id="t0"></a>
## 0. Ce que le critère universel ne dit pas — **fait** (2026-08-08)

Le cadrage affirmait que le critère de l'étape 6 est universel alors que les decks ne le sont pas.
C'est une affirmation, et elle se mesure. `openingHandKeep.keepable` est distribué sur les 34 decks
du corpus, et il porte le critère `at_least_one_playable_card` — le seul qui existe.

```
min 0,502   q1 0,859   médiane 0,911   q3 0,941   max 0,986      (34 decks)
```

<a id="t0-sature"></a>
### Le critère **sature**, et il sature là où il faudrait qu'il parle

**20 decks sur 34 sont à 0,90 ou plus.** Pour les deux tiers du corpus, le critère répond « garde »
neuf fois sur dix ou davantage : il ne discrimine presque rien, donc l'optimiser ne peut presque
rien rapporter. C'est exactement ce que l'étape 6 avait mesuré sans l'expliquer — `keep` ne coûte
que **+0,1404** de jouabilité au tour 1 face à l'oracle, et le critère **sature dès le tour 2**.

Le classement dit mieux que la distribution. Voici les deux extrémités :

| Les plus bas | | Les plus hauts | |
|---|---|---|---|
| `Garen Proving Grounds` | 0,502 | `Rumble Mecha Zero Battering Ram` | 0,986 |
| `Lux Proving Grounds` | 0,667 | `Lux Infinite Combo` | **0,983** |
| `Vex Spiderlings` | 0,702 | `Endless Riches Jinx` | **0,982** |
| `Voilbear Dragon Storm` | 0,768 | `Best Of Ivern Rqutrecht` | **0,974** |
| `Orn Power Nexus 9 Seals` | 0,778 | `Lux Infinite 1` | **0,967** |

**Les quatre decks les mieux notés sont des decks combo.** C'est le résultat de la tâche, et il est
plus fort que « le critère est universel » : il est universel *et* il est le plus flatteur
précisément pour les decks dont le plan n'est pas le sien. Dire que `Lux Infinite Combo` garde sa
main 98,3 % du temps ne renseigne sur rien — cela dit que le deck est bon marché, pas que la main
sait exécuter la combo.

**Le sens de l'erreur est donc connu d'avance** : un critère par plan ne peut que faire *baisser*
ces chiffres-là, puisqu'il ajoute une exigence à une main qui satisfaisait déjà la seule qu'on lui
posait. Une valeur qui monterait serait un défaut, pas un raffinement — la même règle de direction
que l'[étape 11](roadmap.md#etape-11) s'était donnée, à l'envers.

<a id="t0-acquis"></a>
### Ce qui est acquis et n'a pas à être re-dérivé

| Fait | Où il est |
|---|---|
| `criterion` est un champ nommé qui ne prend qu'une valeur | `openingHandKeep`, 34 decks, tous `at_least_one_playable_card` |
| une politique est déjà nommée et résolue depuis son nom | `MulliganPolicy::name()`, `MulliganPolicyCatalog` |
| « les cartes qui comptent » est déjà une entrée déclarée | `targetCards`, `combos`, `roles` |
| la mesure est déjà découpée par **position** | 4 blocs : 2 sièges × 2 côtés ([étape 6](roadmap.md#etape-6)) |
| le prédicat de jouabilité est déjà partagé par trois appelants | `TurnOnePlayability`, une règle et trois approvisionnements |

<a id="t0-etape4"></a>
### L'étape 4 ne bloque pas celle-ci, et c'est une lecture à assumer

Le hors-périmètre de l'étape 11 disait que l'étape 10 « demande de trancher l'[étape 4](roadmap.md#etape-4)
d'abord ». À la relecture, ce que l'étape 10 emprunte à l'étape 4 est son **principe** — un
archétype est un prior déclaré, jamais un verdict — et non son livrable, qui est un classifieur
citant les KPI qui le produisent.

Or un playbook **déclaré** n'a pas besoin d'être classé : il est écrit par quelqu'un. L'étape 4
resterait bloquante si l'étape 10 voulait *deviner* le plan d'un deck, et c'est exactement son
premier interdit. Les deux étapes se rejoignent sur la règle, pas sur l'ordre.

---

<a id="t1"></a>
## 1. Rendre le critère séparable et nommé — **fait** (2026-08-08)

**Cette tâche ne doit déplacer aucune valeur, et c'est ce qui la rend vérifiable.**

Le critère était câblé en dur : `MulliganMeasurementRunner::handHoldsAPlay()` appelait
`TurnOnePlayability` directement. Tant qu'il n'a ni nom ni interface, la table croisée de la
tâche 4 ne peut pas exister — on ne mesure pas une politique contre un critère qu'on ne sait pas
nommer à part.

- [x] `MulliganCriterion` : un `name()` et une question sur une main — le **miroir exact** de
      `MulliganPolicy`, qui a déjà ce contrat.
- [x] `AtLeastOnePlayableCardCriterion` **enveloppe** `TurnOnePlayability` sans le réécrire : la
      règle de jouabilité est lue par trois appelants sous trois approvisionnements, et leurs
      réponses ne sont comparables que tant qu'elle a un seul domicile.
- [x] Le nom voyage avec la valeur : `MulliganMeasurement` porte désormais `criterionName` à côté
      de `policyName`. C'est la paire qui identifie une mesure, puisque sa diagonale est une
      tautologie.

<a id="t1-noop"></a>
### Le no-op, vérifié à la graine près

```
riftbound:mulligan:measure --seed=1234 --runs=4000   avant == après, au chiffre près
make deck-remeasure                                  384 valeurs, 0 écart
make test                                            746 -> 750
```

Les quatre blocs de la mesure (2 sièges × 2 côtés) rendent exactement les mêmes `mean m`,
distributions de m et `holds a play (T1)`. C'était la condition pour croire ce que la tâche 2 dira.

<a id="t1-vocabulaire"></a>
### Deux couches, un vocabulaire, et pas de dépendance entre elles

`openingHandKeep.criterion` est écrit par `RiftboundResourceKpi`, dans la couche hypergéométrique
hors ligne ; `MulliganCriterion::name()` l'est par la couche de simulation. **Ni l'un ni l'autre
répertoire n'importe l'autre**, vérifié dans les deux sens, et cette indépendance vaut d'être
gardée : un KPI calculé en forme close n'a rien à faire de dépendre du moteur de jeu.

Le prix est un littéral dupliqué, et le garde contre un littéral dupliqué est un test qui lit les
deux — l'idiome de `RiftboundUnlimitedCopiesTest`. Ce que la dérive coûterait si elle passait :
`keepable` et `keepableSimulated` sont deux nombres de même forme, comparables seulement tant
qu'ils répondent à la même question, et c'est le nom qui le dit.

**Vérifié par mutation** : faire dériver le nom d'un mot, et réécrire le critère au lieu de
déléguer à `TurnOnePlayability`, font rougir **trois** des quatre tests. Le quatrième lit la source
du KPI et ne bouge qu'avec elle.

<a id="t1-couverture"></a>
### Un chiffre publié qui s'était périmé, trouvé par accident

`make deck-remeasure` annonce sa couverture, et elle est passée de **47/67 sur 16 tableaux** à
**47/65 sur 15** entre hier et aujourd'hui. Le numérateur n'a pas bougé : c'est le dénominateur.

La cause est un piège qui mérite d'être connu — **un titre contenant le mot « corpus » fait entrer
son tableau dans le dénominateur**, quel qu'en soit le contenu. Replier le journal de l'étape 11 a
renommé un titre et sorti du compte un tableau de prose qui n'avait jamais rien à y faire. Rien de
mesurable n'a été perdu.

Mais `verification.md` publiait **« 47 sur 61 »**, périmé de six colonnes bien avant cette séance,
et rien ne pouvait le dire : la ligne de couverture n'est pas un tableau balisé, donc
`deck-remeasure` ne la mesure pas. **`--coverage` mesure la documentation, et personne ne mesure
`--coverage`.** Corrigé, et la limite est maintenant écrite là-bas.

---

<a id="t2"></a>
## 2. Un second critère, celui que le corpus réclame — **fait** (2026-08-08)

La [tâche 0](#t0-sature) l'a désigné sans qu'on ait à choisir : les quatre decks que le critère
actuel note le plus haut sont des decks combo. `HoldsComboPiecesCriterion` pose donc **la question
du KPI 6, mot pour mot** — au moins une carte de *chaque* groupe — sur une main réalisée au lieu
d'une forme close. L'emprunter plutôt que la redéfinir est ce qui garde les deux nombres
comparables ; une seconde définition de « la combo est réunie » aurait fait diverger la simulation
du KPI pour une raison que personne n'aurait su nommer.

- [x] Nommé, et **jamais sommé** avec le premier (interdit 3) : `resources` et `supply` sont
      ignorés exprès, sans quoi le critère deviendrait la conjonction de deux plans.
- [x] Mesuré sur les **deux côtés** de l'ordre du tour (interdit 4).
- [x] Attendu : il fait *baisser* le chiffre sur un deck combo. **Confirmé, d'un facteur deux.**

<a id="t2-guaranteed"></a>
### Le piège qui a déjà coûté un facteur 3 à 10

Un groupe `guaranteed` est le Chosen Champion : il part de la Champion Zone et se joue de là
(108.3.d, 419.1.a), donc il n'est **jamais pioché**. Le chercher en main ferait répondre « combo
non réunie » sur une main qui la réunit. Ce n'est pas une hypothèse — la même règle mal lue avait
rendu la première mesure du KPI 6 trois à dix fois trop basse
([`verification.md`](verification.md#bugs-trouves)). Les groupes garantis sont donc retirés à la
construction, et un test le verrouille.

<a id="t2-nom"></a>
### Le nom porte la combo, parce qu'un deck en a plusieurs

`all_combo_groups_in_hand` seul nommerait une **famille**, pas un plan : le corpus porte 80 combos
de récursion et 21 tribales, et deux mesures de deux plans tomberaient dans un même champ en ayant
l'air comparables — l'interdit 2. Le nom est donc suffixé par la combo, exactement la leçon que
`MulliganPolicyCatalog` avait payée quand `declared` s'était révélé nommer une famille.

<a id="t2-alias"></a>
### Deux implémentations : l'autowiring ne devine plus, et c'est la bonne nouvelle

Symfony résolvait `MulliganCriterion` tout seul tant qu'il n'y en avait qu'une. Le second l'a cassé
— proprement, au démarrage, en listant les deux candidats. Un **alias explicite** le règle, et il
garde le défaut de l'étape 6 : une mesure lancée sans rien préciser répond toujours à la même
question qu'avant. Vérifié à la graine près, la mesure de référence est identique au chiffre près.
Choisir l'autre critère doit rester une décision, jamais un effet de bord de câblage.

<a id="t2-mesure"></a>
### La mesure : 0,983 sous un plan, 0,43 sous l'autre

Sur `Lux Infinite Combo`, 6 000 parties, politique `keep` des deux côtés :

| Critère | Valeur |
|---|---|
| `at_least_one_playable_card` (publié) | **0,983** |
| `all_combo_groups_in_hand:champion_gear` — en premier | **0,4225** |
| — en second | **0,4399** |

Le deck garde sa main presque toujours sous le plan qu'il ne joue pas, et réunit ce pour quoi il
est construit **moins d'une fois sur deux**. La direction est celle que la tâche 0 annonçait, et
l'écart est d'un facteur supérieur à deux.

**Validé contre la forme close, et l'écart avec le KPI 6 est nommé.** Une main de 4 cartes, 5
exemplaires sur 39, donne `1 − C(34,4)/C(39,4)` = **0,4362** : les deux côtés l'encadrent, à un
bruit d'échantillonnage près (σ ≈ 0,009 sur 3 000 parties). Le KPI 6, lui, publie **0,5167** au
tour 1, qui est la même formule sur **5** cartes vues — la main d'ouverture plus la pioche du tour.
Ce n'est donc pas un désaccord mais **deux populations**, et c'est le genre d'écart qu'il faut
nommer avant qu'il ne se lise comme une erreur.

<a id="t2-declared"></a>
### Ce que la mesure a trouvé et qui n'était pas la question : **aucune combo n'est déclarée**

Le corpus porte 124 combos, et **pas une seule n'est `declared`** :

| Source | Combos | Decks |
|---|---|---|
| `recursion` | 80 | 10 |
| `default` | 23 | 23 |
| `tribal` | 21 | 9 |

Toutes sont **dérivées**. Celle mesurée ci-dessus pour `Lux Infinite Combo` est sa seule combo, et
sa source est `default` : la paire champion × gear que la règle 103.2.a décrit, le repli faute de
mieux. Le docblock du KPI 6 le dit déjà — *« a `default` pair describes rule 103.2.a and not the
deck »*.

Donc le 0,43 ci-dessus **valide le critère et ne décrit pas encore le plan du deck**. C'est la
nécessité de la [tâche 3](#t3) rendue mesurable plutôt qu'affirmée : tant que personne ne déclare
la combo d'un deck combo, le second critère mesure une règle de construction, pas une intention.

---

<a id="t3"></a>
## 3. Le playbook déclaré — **fait** (2026-08-08)

<a id="t3-decision"></a>
### Ce qui a été tranché, et par qui

**Un fichier par deck, à côté de sa liste** : `Resources/Decks/{slug}.playbook.json`. « Quels decks
ont un playbook » est un `ls`, un diff ne touche qu'un deck, et c'est la granularité de la chose
décrite. La ligne de base vit dans un fichier unique par jeu pour la raison inverse : elle est
*générée*, d'un coup, et son diff n'a de sens qu'en entier.

Deux corrections sont venues de la séance et ont changé la structure :

- **un playbook porte plusieurs combos** — ce sont des conditions de victoire alternatives, donc
  une seule réunie suffit à tenir le plan ;
- **un deck a plusieurs playbooks, selon l'adversaire** — le playbook est *indexé*, ce que le
  cadrage annonçait déjà pour la position et qui vaut aussi pour l'en face.

<a id="t3-archetype"></a>
### Le vocabulaire : quatre plans, et « midrange » qui n'en est pas un

Aucun vocabulaire d'archétypes n'existait dans le code — `PROJECT_GUIDELINES.md` le range en
couche 2, « conçue, pas codée ». `DeckArchetype` en pose donc un, fermé : `aggro`, `control`,
`combo`, `tempo`.

**`midrange` en est délibérément absent**, et cette absence est le cœur du modèle. C'est un mot
générique pour dire qu'un deck se situe *entre* plusieurs plans : il n'a pas de sens seul. Un deck
qui en déclare deux **est** un midrange de ces deux-là, et `midrange aggro/combo` n'est pas
`midrange combo/control` — les deux ne gardent pas les mêmes mains, ce qui est toute la raison
d'écrire un playbook. `DeckPlan` compose donc, et refuse trois archétypes : un deck qui fait tout
est un deck dont le plan ne peut pas être réfuté, et c'est la seule chose que l'étape lui demande.

**Un archétype n'est pas une paire de domaines.** Un deck Riftbound est bâti sur deux domaines, ce
qui décide de sa *forme* — sa courbe, ses couleurs, ce qu'il peut payer — sans décider de ce qu'il
fait pour gagner. Deux decks d'un même plan peuvent avoir des domaines différents. Les domaines
sont déjà mesurés (`runeSplit`, `domainIds`) ; dériver l'un de l'autre confondrait deux questions.

<a id="t3-information"></a>
### La règle qui a le plus de conséquences : **le plan adverse n'est pas connaissable**

En match sanctionné l'adversaire enregistre une liste, mais **son main deck reste privé**. Son plan
n'est donc pas lisible, et `against` ne peut pas être une recherche : c'est une **croyance** —
« quand je pense affronter ceci » — fournie par qui pose la question.

C'est la même règle que `MulliganView` tient une couche plus bas, et elle est tenue par le même
moyen : **l'API n'offre pas le coup interdit**, plutôt que de compter sur la discipline. Aucune
classe de `Game/Decision/Playbook/` n'accepte un `Deck`, et un test balaie le répertoire par
réflexion pour le dire. Vérifié par mutation : ajouter un `planOf(Deck $deck)` fait rougir le garde
en le nommant.

Le premier jet de ce garde **ne faisait aucune assertion** — sa boucle ne trouvait rien et PHPUnit
l'a signalé comme *risky*. Il compte désormais ce qu'il a inspecté, parce qu'un garde qui passe
sur le vide passe pour la mauvaise raison : c'est le défaut que l'étape 11 a traqué six fois.

<a id="t3-resolution"></a>
### La résolution est par **spécificité**, pas par ordre de lecture

Une entrée qui nomme les deux axes bat une entrée qui n'en nomme qu'un, qui bat le fourre-tout.
Sinon le sens d'un playbook dépendrait de l'ordre où il a été tapé. Deux entrées sur le même couple
d'axes sont **refusées** : elles se contredisent, et la gagnante dépendrait encore de la frappe.

Une case que personne n'a écrite répond `null`, jamais le fourre-tout : « ce deck n'a pas de plan
écrit pour être en second contre un combo » est une réponse, et la confondre avec un plan choisi la
rendrait invisible.

<a id="t3-sideboard"></a>
### Connu et non modélisé : le sideboard change le plan

Une liste se transforme entre deux parties, et son plan déclaré avec elle. La machinerie n'est pas
ici, parce que la couche d'analyse traite déjà une substitution de sideboard comme produisant une
**composition différente** (`RiftboundSideboardSubstitution`) — un playbook d'après-sideboard est
donc un second playbook, pas un champ sur celui-ci. Écrit pour que l'omission soit une décision.

<a id="t3-ecrits"></a>
### Ce que cette tâche ne livre pas : les playbooks eux-mêmes

Le format, le vocabulaire, le lecteur et les gardes sont là. **Aucun playbook du corpus n'est
écrit**, et c'est volontaire : un plan de deck est une connaissance de jeu, et l'inventer serait
exactement ce que la roadmap interdit — *« ce qui est retenu d'un guide doit être réécrit dans le
dépôt, sous la responsabilité de qui l'a lu »*. Les deux seuls fichiers existants sont des fixtures
de test.

Le répertoire est donc vide de playbooks réels, et il est fait pour le rester longtemps : `ls`
répond « aucun deck ne déclare de plan », ce qui est la vérité d'aujourd'hui.

---

<a id="t3b"></a>
## 3b. La distance à une chaîne — **fait** (2026-08-09)

**Livré** : `ChainDistanceCriterion`, `ChainCriteriaFactory`, `PlaybookEntry.chains`, et deux
options `--chain1/--chain2` sur `riftbound:mulligan:measure`.

```bash
php bin/console riftbound:mulligan:measure --deck1="Zed Lex 1" --deck2="Zed Lex 1" \
    --mulligan1=keep --mulligan2=keep --chain1="event:move_completed" --runs=40000
```

Deux décisions ont été prises en ouverture, et elles décident du reste.

<a id="t3b-courbe"></a>
### La distance se publie en courbe, parce qu'un seuil se choisirait

Une chaîne n'est pas une combo. `HoldsComboPiecesCriterion` pose la question du KPI 6 — tous les
groupes présents, oui ou non — et c'est bien le plan d'un deck combo. Mais une chaîne est une
**interaction entre deux cartes**, et en tenir la moitié n'est pas en tenir zéro : la moitié plus
un moteur de pioche est une garde légitime, ce que la mise en pause disait mot pour mot. Demander
« réunie ? » à une chaîne jette la seule distinction qui compte.

La réponse est donc une distance — et une distance se coupe quelque part, ce qui serait un seuil
choisi, interdit ici. **Elle est donc publiée sur toute sa courbe** : un critère par valeur de `d`,
chacun nommé, exactement la forme des `after[0..2]` des KPI 3 et 11 et celle de la distribution de
m de l'[étape 6](roadmap.md#etape-6). Aucune ligne de code ne décide où couper.

**Le dernier point de la courbe n'existe pas**, et c'est le garde qui rend la courbe honnête : une
distance égale au nombre de rôles est satisfaite par toute main, main vide comprise. La publier
produirait une colonne de 1,0 qui se lit comme un résultat. Refusée à la construction, pour la
raison exacte qui fait refuser une combo sans groupe.

**La distance se compte en rôles, jamais en cartes.** Une main tenant les *deux* fournisseurs et
aucun consommateur tient deux cartes de la chaîne et ne peut pas la faire tourner : elle est à 1.
Compter les cartes ferait paraître un deck qui joue quatre exemplaires d'une extrémité plus proche
de son plan qu'un deck qui joue les deux — l'inverse du vrai.

<a id="t3b-source"></a>
### Le playbook nomme une chaîne **dérivée**, et c'est la ligne exacte de l'étape

| Ce qui est | Qui le produit |
|---|---|
| *quelles* chaînes ce deck contient | l'index de l'étape 12 — ce sont des **faits** sur deux cartes |
| *laquelle* il joue | le playbook, écrit par qui a lu le deck — c'est un **plan** |

`PlaybookEntry.chains` porte donc des **clefs** (`event:move_completed`) et pas des listes de
cartes. `ChainCriteriaFactory` résout la clef contre les appariements du deck, et **ne choisit
jamais** : « la chaîne au plus haut plafond » serait commode et serait un verdict, le premier
interdit de l'étape. Une clef que le deck ne porte pas est une erreur bruyante qui liste ce qu'il
porte vraiment — se rabattre en silence mesurerait un plan que personne n'a déclaré, et le nom du
critère l'aurait dit sans que personne le lise.

Le loader, lui, lit les clefs sans les valider : il n'importe pas l'index, et une clef déclarée
qu'un deck ne porte pas est une erreur de **plan**, pas de format. Elle se dit là où l'index
existe, c'est-à-dire au moment de mesurer.

<a id="t3b-mesure"></a>
### La mesure sur `Zed Lex 1`, et sa validation en forme close

Chaîne `event:move_completed` : `Ride the Wind` ×2 et `Tideturner` ×1 fournissent (3 cartes),
`Traveling Merchant` ×3, `Shadow Order Disciple` ×3 et `Treasure Hunter` ×1 consomment (7 cartes).
Politique `keep` des deux côtés, 40 000 parties, graine 7 :

| Critère | en premier | en second | forme close |
|---|---|---|---|
| `chain_distance:…:d0` — les deux bouts | 0,1395 | 0,1301 | **0,1354** |
| `chain_distance:…:d1` — au moins un bout | 0,7081 | 0,7103 | **0,7112** |
| `at_least_one_playable_card` (publié) | 0,9531 | 0,9969 | 0,9539 / 0,9963 |

La forme close est calculée à la main sur une main de 4 cartes tirée de 39, `a` = 3 et `b` = 7 :
`1 − C(36,4)/C(39,4) − C(32,4)/C(39,4) + C(29,4)/C(39,4)` = 0,1354 pour `d0`, et
`1 − C(29,4)/C(39,4)` = 0,7112 pour `d1`. Les deux côtés l'encadrent à moins de 2 σ.

**La direction est celle que la [tâche 0](#t0-sature) annonçait** : un critère par plan ne peut que
faire baisser un chiffre, puisqu'il ajoute une exigence à une main qui satisfaisait déjà la seule
qu'on lui posait. Ici il le divise par sept. `Zed Lex 1` garde sa main 95 % du temps sous le
critère universel et tient les deux bouts de sa chaîne **une fois sur sept**.

<a id="t3b-cote"></a>
### Ce que la mesure a trouvé et qui n'était pas la question : ce critère est **aveugle au côté**

`d0` rend 0,1395 et 0,1301, `d1` rend 0,7081 et 0,7103 : les deux côtés de l'ordre du tour donnent
le même nombre, au bruit près. C'est **par construction** — le critère ignore `resources` et
`supply`, comme celui de la combo, parce qu'être près d'une chaîne est une question sur les cartes
tenues et non sur le fait de les payer ce tour-ci.

Là où `at_least_one_playable_card` sépare franchement les deux côtés (0,9531 contre 0,9969, la rune
de 485.7), celui-ci ne le peut pas. **Ça ne dit pas que le côté n'a pas d'importance pour ce
deck** — l'[étape 6](roadmap.md#etape-6) a mesuré qu'une rune déplace le mulligan moyen de 1,833 à
1,444 — ça dit que *ce critère-là ne peut pas le voir*, ce qu'une politique, elle, pourrait. À
noter avant la [table croisée](#t4), qui croisera précisément les deux.

<a id="t3b-close"></a>
### La forme close ne répond qu'à **une** question, et le rapport le dit maintenant

`riftbound:mulligan:measure` affichait `keepableClosedForm` et un `gap` en regard de **tout**
critère. Sous un critère de chaîne — ou de combo — c'est mettre en vis-à-vis deux mesures qui ne
mesurent pas la même chose, et l'appeler « écart ». Corrigé : la colonne dit *« no closed form
answers this criterion »*, et la ligne `gap` disparaît au lieu d'emprunter celle du voisin.

L'en-tête de bloc porte désormais **la paire politique × critère**. Deux passes qui n'afficheraient
que la politique seraient indiscernables alors qu'elles répondent à deux questions — et c'est
exactement ce que la table croisée va produire en série.

<a id="t3b-passe"></a>
### Une passe par point, sur la même graine

Le runner accepte un critère **par siège** (`run(..., array $criteria = [])`), et non un pour la
partie : une chaîne appartient à un deck, donc imposer celle du siège 0 au siège 1 mesurerait un
deck contre le plan de l'autre. C'est aussi la forme dont la [table croisée](#t4) a besoin.

La courbe se mesure en autant de passes que de points, **sur la même graine** : ce sont donc
exactement les mêmes parties, notées sous deux questions, ce qui est la seule façon d'attribuer
l'écart à la question plutôt qu'au tirage. Le siège qui n'a pas nommé de chaîne garde son critère
injecté et rend le même nombre à chaque passe — vérifié à l'écran, et c'est la preuve que les
passes sont bien les mêmes parties.

<a id="t3b-mutation"></a>
### Vérification par mutation

| Mutation | Attendu | Obtenu |
|---|---|---|
| la distance compte des **cartes** au lieu de rôles | deux fournisseurs ≠ distance 0 | 1 échec |
| la distance triviale (`d` = nombre de rôles) est autorisée | le point qui vaut 1,0 partout | 1 échec |
| la fabrique se rabat sur la première chaîne venue | la clef absente doit être bruyante | 1 échec |

---

<a id="t4"></a>
## 4. La table croisée — **fait** (2026-08-09)

**Livré** : `riftbound:mulligan:cross`, et la **politique du plan** (`KeepsForPlanPolicy`) sans
laquelle il n'y avait rien à croiser.

```bash
php bin/console riftbound:mulligan:cross --deck="Zed Lex 1" --against="Zed Lex 1" \
    --chain="event:move_completed" --runs=20000
```

<a id="t4-ligne"></a>
### La ligne qui manquait : une politique **du plan**

Le cadrage demandait deux lignes — politique générique, politique du plan — et il n'en existait
qu'une. `keep` ne creuse jamais et `unplayable_first_turn` creuse vers « une carte jouable au tour
1 » : les deux servent le **même** plan implicite. Sans une politique qui garde pour autre chose,
la table n'a qu'une colonne de politiques, donc pas de croisement.

`KeepsForPlanPolicy` garde si le plan tient, et creuse sinon **en jetant ce qui ne sert pas le
plan** — y compris une carte parfaitement jouable, ce qui est exactement la différence que la
table mesure. Trois décisions la tiennent :

- **elle pose la question du critère, elle ne la réécrit pas.** Un prédicat maison ferait porter
  l'écart sur deux *définitions* au lieu de porter sur la différence entre une prévision et un
  résultat — le défaut que l'[étape 12](roadmap.md#etape-12-divergence) a payé deux fois ;
- **ce qu'elle jette est déclaré, pas déduit** : un critère dit *si* le plan tient, jamais
  *quelles cartes* le servent. La liste arrive donc à côté, depuis la même dérivation
  (`DerivedChain`), pour que les deux ne puissent pas décrire deux plans différents ;
- **son nom cite le critère** — `keeps_for:{critère}` — ce qui rend la diagonale lisible à l'œil :
  `keeps_for:X` mesurée sous `X` a raison par construction. Une politique anonyme aurait rendu la
  tautologie invisible.

<a id="t4-tableau"></a>
### Le tableau, sur `Zed Lex 1` — 20 000 parties, graine 1

Chaque case est une passe complète **sur la même graine** : les mêmes parties, jouées ou notées
autrement, ce qui est la seule façon d'attribuer un écart à la case plutôt qu'au tirage.

**En premier** (2 runes au T1) :

| politique \ critère | `at_least_one_playable_card` | chaîne `d0` | chaîne `d1` |
|---|---|---|---|
| `keep` | 0,9549 | 0,1385 | 0,7111 |
| `unplayable_first_turn` | 0,9910 | 0,2426 | 0,8441 |
| `keeps_for:…:d0` | 0,9907 | **0,2733** = | 0,8573 |
| `keeps_for:…:d1` | 0,9886 | 0,1491 | **0,8573** = |

**En second** (3 runes au T1) :

| politique \ critère | `at_least_one_playable_card` | chaîne `d0` | chaîne `d1` |
|---|---|---|---|
| `keep` | 0,9966 | 0,1308 | 0,7107 |
| `unplayable_first_turn` | 0,9995 | 0,1923 | 0,8030 |
| `keeps_for:…:d0` | 0,9992 | **0,2674** = | 0,8547 |
| `keeps_for:…:d1` | 0,9993 | 0,1415 | **0,8547** = |

<a id="t4-lecture"></a>
### On lit une colonne, jamais une ligne

C'est la seule règle de lecture de cette table, et la commande la répète à chaque exécution. Deux
politiques sous un même critère répondent à la **même** question : leur écart est une mesure. Deux
critères sous une même politique répondent à **deux** questions : leur écart n'est pas une
quantité, c'est un changement de sujet. La commande ne calcule donc aucune valeur par ligne, et il
n'existe nulle part de « meilleure politique toutes colonnes confondues » — ce serait le score de
synergie que le dossier interdit, déguisé en tableau.

Ce que les deux cases hors diagonale disent, colonne `d0` :

| Question | En premier | En second |
|---|---|---|
| ce qu'un **joueur générique** coûte à ce plan | 0,0307 | **0,0751** |
| ce que le plan coûte **quand il se trompe** de point | 0,1242 | 0,1259 |
| ce que le plan coûte sur le critère générique | 0,0003 | 0,0003 |

**Trois résultats, et aucun n'était prévisible avant de mesurer.**

1. **Jouer pour la chaîne est quasi gratuit** : 0,0003 de jouabilité perdue, pour 3 à 8 points
   d'assemblage gagnés. Sur ce deck, la politique du plan domine — ce qui n'était pas acquis,
   puisqu'elle jette des cartes jouables.
2. **Se tromper de point de la courbe coûte quatre fois plus cher qu'un joueur générique**
   (0,1242 contre 0,0307). `keeps_for:d1` s'arrête de creuser dès qu'elle tient *une* extrémité :
   mesurée sur `d0`, elle fait **pire que quelqu'un qui ne joue pas le plan du tout**. C'est la
   case « ce que le plan coûte quand il se trompe » dans sa forme la plus nette.
3. **Le coût du joueur générique dépend du côté**, et il est 2,4 fois plus élevé en second. Avec
   trois runes presque tout est jouable, donc `unplayable_first_turn` creuse moins — et creuse
   donc moins vers la chaîne. C'est précisément pour ça que l'[étape 6](roadmap.md#etape-6) a
   imposé de ne jamais moyenner les deux côtés.

<a id="t4-identiques"></a>
### Deux cases identiques, et c'est une propriété et non une coïncidence

`keeps_for:d0` et `keeps_for:d1` rendent **exactement** le même chiffre dans la colonne `d1`
(0,8573 et 0,8547). Ce n'est pas du bruit : une politique du plan ne met **jamais** de côté une
carte du plan, donc creuser davantage ne peut pas faire perdre une extrémité déjà tenue. `d1`, une
fois satisfaite, le reste. Les deux politiques sont donc indiscernables sur cette colonne par
construction — le noter évite qu'on lise un jour une égalité parfaite comme un bug.

<a id="t4-siege"></a>
### Ce dont la table entière dépend, et qui a été vérifié plutôt que supposé

Chacune des douze cases **fixe la politique de l'adversaire**. Si ce choix perturbait notre siège,
la table comparerait des parties différentes en croyant comparer des politiques.

Le mécanisme est censé l'interdire — chaque opération nommée tire dans son propre flux
(`Boardgame::randomizerFor`). Un test change la politique adverse et exige que la mesure de notre
siège soit **identique, objet pour objet**, sur un deck mixte exprès (sur un deck homogène la
valeur vaut 0 ou 1 quoi qu'il arrive, et le garde passerait sur le vide).

**Ce garde n'est cassable par aucune mutation d'une ligne, et c'est une information.** La propriété
ne tient pas qu'au nom des flux : `RiftboundGameSetup` tire les **deux** mains d'ouverture avant
que le moindre mulligan soit décidé, donc notre main est déjà une fonction pure de (graine, siège)
quand l'adversaire choisit. Renommer un flux ou partager celui du recyclage ne change rien ; seul
un **réordonnancement** du setup le ferait, et c'est ce que le garde verrouille pour la suite.

<a id="t4-familles"></a>
### Le balayage des politiques a trouvé qu'il y en a maintenant **deux familles**

`MulliganInformationRuleTest` découvre les politiques par réflexion et exige que le catalogue
relise chaque nom. `KeepsForPlanPolicy` a fait rougir ce garde, et à raison : son plan vient d'une
**dérivation sur un deck**, donc aucun catalogue ne peut la reconstruire depuis une chaîne de
caractères — exactement comme `HoldsComboPiecesCriterion` n'a pas de forme « service » puisqu'il se
construit avec une combo nommée.

L'exigence n'a pas été levée, elle a été **remplacée** : ce qui ne peut pas se relire doit au moins
**citer son plan dans son nom**, sans quoi deux mesures de deux plans porteraient la même
étiquette. Et la famille se reconnaît **par la signature** — une politique qui réclame un
`MulliganCriterion` est bâtie sur un plan — jamais par une liste, pour qu'une politique de plus
demain soit rangée sans que personne y pense.

<a id="t4-mutation"></a>
### Vérification par mutation

| Mutation | Attendu | Obtenu |
|---|---|---|
| la politique du plan jette aussi les cartes du plan | creuser en s'éloignant du plan | 1 échec |
| elle réécrit la question au lieu de la poser au critère | deux définitions au lieu d'une | 1 échec |
| son nom ne cite plus le plan | la diagonale devient invisible | 3 échecs |
| les deux sièges partagent un flux d'aléa | *rien* — [et c'est le résultat](#t4-siege) | 0, expliqué |

---

<a id="t5"></a>
## 5. Les gardes, et la remesure — **fait** (2026-08-09)

- [x] Un balayage, pas une liste : `MulliganCriterionRuleTest`, [ci-dessous](#t5-balayage).
- [x] Vérification **par mutation**, [quatre](#t5-mutation).
- [x] `make deck-remeasure` : **384 valeurs, 0 écart**. `make deck-baseline` : le diff n'était que
      `generatedAt`, donc jeté ([la règle](corpus-baseline.md#diff-horodatage)). Attendu — l'étape
      ne touche aucun champ de KPI — mais vérifié plutôt que supposé.

<a id="t5-balayage"></a>
### Le garde qui manquait : les critères n'en avaient aucun

Les **politiques** étaient balayées depuis l'étape 6 (`MulliganInformationRuleTest` : découverte
par réflexion, vue masquée, rien qui révèle un ordre). Les **critères**, eux, n'avaient qu'un test
nominatif sur `AtLeastOnePlayableCardCriterion` — c'est-à-dire une liste d'un, et le mode d'échec
que ce dossier traque partout ailleurs. Trois critères existent maintenant, dont deux qui portent
un plan.

`MulliganCriterionRuleTest` est donc le pendant exact du garde des politiques, sur cinq propriétés :

| Ce qui est tenu | Ce que sa violation coûterait |
|---|---|
| trois arguments à `isSatisfied`, et le premier est la main | un quatrième serait une seconde source de vérité |
| la source ne nomme ni `Boardgame`, ni `Zone`, ni une entité | un critère qui lit l'ordre du paquet est un **oracle**, et le nombre serait faux dans le sens flatteur |
| un critère est **pur** | un taux qui bouge sans qu'un tirage ait changé, attribué à une case du tableau croisé |
| deux critères ne partagent jamais un nom | deux questions indiscernables dans le champ qui a l'air de les distinguer |
| un critère bâti sur un plan **porte ce plan** dans son nom | `all_combo_groups_in_hand` seul nomme une *famille* : le corpus a 80 combos de récursion et 21 tribales |

Deux choses le rendent différent d'une liste déguisée. La famille « bâti sur un plan » se reconnaît
**par la signature** — un paramètre `string` obligatoire est l'identifiant du plan — et non par une
énumération ; et le versant symétrique est vérifié aussi : un critère *sans* plan doit rendre le
même nom quoi qu'on lui passe.

<a id="t5-construire"></a>
### Un garde qui ne sait pas construire quelque chose doit **échouer**, pas sauter

Le balayage instancie chaque critère depuis sa signature, avec un échantillon par nom de paramètre
(`groups` dans la forme du KPI 6, `roles` en extrémités, `maxDistance`, et tout collaborateur sans
argument construit tel quel). Un paramètre qu'il ne sait pas fournir **fait rougir le test** au
lieu de sauter le critère.

C'est la différence entre un balayage et une illusion de balayage : un garde qui se tait sur ce
qu'il ne sait pas construire ne garde que ce qu'il connaissait déjà. Vérifié — renommer un
paramètre du constructeur fait tomber trois cas, avec le nom du paramètre dans le message.

<a id="t5-mutation"></a>
### Vérification par mutation

| Mutation | Attendu | Obtenu |
|---|---|---|
| un critère va chercher une `Zone` (l'ordre du paquet) | l'oracle déguisé | 1 échec |
| son nom ne porte plus la chaîne | une famille au lieu d'un plan | 1 échec |
| `isSatisfied` prend un quatrième argument | une seconde source de vérité | 1 échec |
| un paramètre de constructeur inconnu du balayage | le critère sortirait du garde | 3 échecs |
