# Les ressources sont un potentiel : la valeur marginale — fiche d'étude

| | |
|---|---|
| **Concept** | Ressources = potentiel, pas possession ; valeur marginale `MV_D(r\|S) = V_D(S + r) − V_D(S)` ; « finir la partie avec dix cartes en main » |
| **Source** | Unité `05`, §3.1 p. 24-25 — [`05-chapter-3-resource-conversion.md`](../../books/mathematics-of-winning-positions/document/sections/05-chapter-3-resource-conversion.md) ; rappel en `11` §9.7 (`11-9-5`). **Formules dégradées : le PDF fait foi.** |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : les dimensions de ressources sont celles du vecteur de coût, déclarées par le plugin ; en partie, la valeur marginale d'une carte est une classe (active / latente / morte) dérivée des Plays viables et de l'horloge ; en revue, un contrefactuel** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Avoir plus de cartes, de runes ou d'unités n'a jamais suffi à gagner : on voit des joueurs dominer avec moins, parce qu'ils **transforment** mieux. Les ressources sont faciles à compter, mais la stratégie se décide par des transformations, pas par des quantités. Une carte en main n'a aucune valeur en soi ; sa valeur est l'ensemble des états qu'elle permet de créer ; même un point tire sa valeur du moment et de la manière dont il est pris. La **valeur marginale** d'une ressource est la valeur de la position avec elle moins sa valeur sans elle : une carte qui ne peut pas être jouée à temps, ou qui ne touche pas la séquence qui compte, vaut presque zéro bien qu'elle reste une carte. Finir une partie perdue avec dix cartes en main n'était pas un avantage de ressources.

## 2. La question qu'il pose pour le moteur

Quelles ressources sont universelles, lesquelles propres à Riftbound ? La valeur marginale est-elle calculable en partie ou seulement en revue ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | la **main du joueur** (connue de lui) pour ses cartes ; public pour runes, unités, points ; la main adverse n'est lue que par la croyance |
| Portée | **Core** : une liste de dimensions nommées avec échelle native (enveloppe de `02-9`) ; **plugin** : les noms (runes, canal, recyclage, Might, champs) |
| Nature | calcul (classe de carte en partie) et interprétation (contrefactuel en revue) |
| Moment | les deux, sous deux formes différentes |
| Échelle | classes en partie ; différence de bandes en revue |
| Coach | niveau 1 : « deux de tes cartes ne servaient plus » ; niveau 3 : la valeur avec et sans |
| Dépendances | `06-4-7` (vecteur de coût), `04-2-1` (qualité de main), `07-5-3` (`N(s)`), Q27, Q29 (horloge), Q31 (usages d'une carte dans l'index), `10-8-4` (classe « conversion ») |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Les dimensions de ressources sont les dimensions du vecteur de coût** (`06-4-7`, étendu en `09-7-2`) : cartes en main, runes (Energy, Power, canalisées, recyclées), unités et Might (en base, engagées), points, tempo en tours, souplesse, information. Le Core ne connaît que « des dimensions nommées avec leur échelle » ; les noms et le découpage sont **déclarés par le plugin**. Pour Riftbound, runes, canal, recyclage et Might sont du plugin ; cartes, points, tempo et souplesse survivraient à un autre jeu.
2. **En partie, la valeur marginale d'une carte en main est une classe**, dérivée sans simulation : *active* (elle sert une étape d'un Play viable du portefeuille atteignable dans l'horizon), *latente* (elle sert une étape plus lointaine, ou attend une précondition), *morte* (aucun Play viable ne l'emploie, ou elle ne peut plus être jouée avant que l'horloge `N(s)` ne tombe). Les **usages** d'une carte viennent de l'index par deck (`08-6-2` §5, Q31). C'est le contenu de la **qualité de main** de `04-2-1`.
3. **En revue, la valeur marginale est un contrefactuel** : la même évaluation, le même contexte, avec et sans la carte ; la différence se lit en bandes (niveau 3 du coach). C'est la formule du livre prise au mot, là où l'on a le temps.
4. **« Finir avec des cartes en main » est un signal de revue, pas une erreur en soi.** Le nombre de cartes *mortes* ou *latentes* à la fin de la partie alimente la classe d'erreur **conversion** de `10-8-4` (aucune classe nouvelle), avec une lecture relative à l'objectif : un deck de contrôle qui garde des réponses n'a rien mal fait si l'horloge ne lui laissait rien à convertir (`05-3-4`).
5. **La couche KPI mesure déjà un potentiel, mais au niveau du deck.** Les familles `kpi-draw` et `kpi-resources` (consistance des runes, risque de *screw*, jouabilité, main d'ouverture gardable) donnent un potentiel **avant la partie**, hypergéométrique ; la valeur marginale du livre est **au niveau de l'état**. Les deux ne se fondent pas : le KPI est le **prior**, la classe de carte est la lecture en partie.

**Pourquoi :**
- Réutiliser les dimensions du coût évite un second vocabulaire des ressources, et c'est ce que fait le livre (le coût `R(a)` du §3.3 énumère les mêmes).
- Trois classes suffisent au coach et au filtre d'abordabilité (`04-2-2`) ; une valeur chiffrée demanderait une simulation par carte et une calibration.
- Séparer le prior du deck et la lecture de l'état évite de faire dire à un KPI ce qu'il ne mesure pas.

**Alternatives considérées :**
- *Valeur marginale chiffrée en partie* : refusée (coût, calibration).
- *Compter les ressources (stocks)* : refusé, c'est l'erreur du chapitre.
- *Classer les cartes par une note de qualité intrinsèque* : refusée (heuristique déguisée en donnée).

**Ce qui ferait changer la décision :** si, sur des snapshots, les trois classes ne prédisent pas le contrefactuel de revue (une carte « morte » qui changeait la valeur), ajouter une classe ou remplacer la classe par un contrefactuel bon marché.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| dimensions de ressources (liste nommée, échelle native) | plugin (déclaration) | structure du vecteur |
| classe de valeur marginale d'une carte (active / latente / morte) | dérivée (main du joueur × Plays viables × horloge) | condition |
| nombre de cartes mortes / latentes en main | dérivée | condition ; signal de revue |
| valeur marginale contrefactuelle | dérivée (revue seulement) | — |

## 6. Ce que ça change au modèle

- **Confirme :** `06-4-7`, `09-7-2` (dimensions), `02-9` (échelle native), Q31 (usages d'une carte).
- **Précise :** la qualité de main (`04-2-1`) par les classes de carte ; le rapport entre KPI de deck et lecture d'état.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q2 (terme nommé : classe de valeur marginale), Q27, Q29 (l'horloge est un consommateur de cette classe), Q31.

## 7. Suites

- Dictionnaire : « Resource potential » : colonne *Moteur* complétée ; « Carte active / latente / morte » (terme du projet).
- Variables : quatre lignes reportées.
- À tester sur : une main de fin de partie du corpus (snapshot) : classes en partie contre contrefactuel en revue.
- Fiches liées : `04-2-1`, `05-3-4`, `06-4-7`.
