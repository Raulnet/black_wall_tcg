# Efficacité de conversion, stocks et flux — fiche d'étude

| | |
|---|---|
| **Concept** | Efficacité `η_D(a\|S) = (V_D(S_a) − V_D(S)) / R(a)` : valeur créée par unité de ressource investie ; les meilleurs gaspillent le moins ; stocks contre flux |
| **Source** | Unité `05`, §3.3 p. 27-28 — [`05-chapter-3-resource-conversion.md`](../../books/mathematics-of-winning-positions/document/sections/05-chapter-3-resource-conversion.md) ; reprise en `08` §6.2 (`08-6-2`) et `11` §9.7 (`11-9-5`). **Formules dégradées : le PDF fait foi.** |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : l'efficacité reste la comparaison par dominance déjà décidée ; les flux (revenu de runes, cartes par tour, points par tour) deviennent des lectures dérivées de l'historique, en classes, et nomment la limite du look-ahead à un pas** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

Deux lignes peuvent réussir et une seule être efficace : atteindre presque le même état en dépensant moitié moins et en gardant plusieurs options ouvertes. Les meilleurs joueurs ne sont pas ceux qui produisent le plus de ressources mais ceux qui en **gaspillent le moins** en les convertissant ; des tours modestes décident des parties parce qu'ils améliorent l'efficacité de tous les tours suivants sans avantage immédiat spectaculaire. L'efficacité est la valeur d'état créée par unité de ressource investie, le coût comprenant cartes, runes, tempo, Might engagée et souplesse perdue. L'économie distingue **stocks** (ce qu'on possède) et **flux** (comment cela change dans le temps) : les joueurs ordinaires regardent les stocks (cartes, runes, unités, points), les gagnants regardent les flux : la vitesse à laquelle les ressources deviennent pression, la pression des points, les points une victoire. Compter les ressources n'est que le début de l'analyse.

## 2. La question qu'il pose pour le moteur

Mesurable sans calibration ? Seulement ordinal ? Le moteur lit-il des flux, ou seulement des stocks ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | les stocks sont des lectures publiques ; les **flux** se dérivent de l'**historique** (un état par événement dans le Snapshot de l'IA) ; la taille de main et ses variations sont publiques (108.7.e) |
| Portée | **plugin** (dimensions) ; la distinction stock / flux est générique |
| Nature | calcul |
| Moment | partie et revue |
| Échelle | efficacité : *plus efficace / comparable / moins efficace / non comparable* (`08-6-2`) ; flux : classes *accélère / stable / ralentit*, nombres au niveau 3 |
| Coach | niveau 2 : « ton revenu de runes a baissé de deux tours de suite » |
| Dépendances | `08-6-2`, `11-9-5`, `06-4-7`, `07-5-2` (pression), `07-5-3` (tempo de points), Q27 (revenu de runes), `03-1-2` (troncature) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **L'efficacité est déjà décidée, et ce chapitre en est la source.** `08-6-2` (comparer des lignes par gain d'état et vecteur de coût, par dominance, sans diviser par une somme) et `11-9-5` (rien ne contredit) tiennent. La fiche enregistre l'origine et ne rouvre rien.
2. **Les flux deviennent des lectures dérivées.** Le moteur lit des stocks (points, main, Might, présences). Le livre demande des flux : **revenu de runes par tour** (Q27), **cartes piochées par tour**, **points par tour** (le tempo de points, `07-5-3`), **Might posée par tour**. Un flux = différence d'un stock entre deux états de l'historique séparés d'une fenêtre ; aucun stockage nouveau, le Snapshot de l'IA porte déjà un état par événement. En partie : classes *accélère / stable / ralentit* ; au niveau 3 : les nombres.
3. **Les trois conversions du livre structurent la liste de Q2.** Ressources → pression → points → victoire nomme trois flux : le **revenu** (ressources entrantes), la **pression** (réduction de l'espace adverse, `07-5-2`), le **tempo de points** (`N(s)`). La liste des termes de l'évaluateur se range alors en trois natures : **stocks** (lectures), **flux** (dérivés de l'historique), **termes de système** (pression, inévitabilité, souplesse).
4. **Le tour modeste qui améliore tous les suivants se lit sur un flux, pas sur un stock.** Canaliser une rune ou poser une source de pioche n'augmente aucun stock au pas suivant ; c'est exactement ce que le docblock de `StateReading` admet ne pas voir (`03-1-2`). Le chapitre 3 nomme la correction : évaluer le **changement de flux**, pas seulement l'état d'arrivée. C'est la première continuation en classes que l'étude doit livrer, avant la plage.

**Pourquoi :**
- Les flux donnent un contenu lisible à « ce coup ne rapporte rien maintenant et tout ensuite », que ni une lecture d'état ni la dominance sur un pas ne peuvent dire.
- Les dériver de l'historique respecte « on ne stocke que ce que rien ne redérive ».
- Classer les termes en stocks, flux et système répond à la question d'organisation de Q2 sans ajouter un terme par intuition.

**Alternatives considérées :**
- *η scalaire* (formule du livre) : refusé (`08-6-2`).
- *Des compteurs de flux stockés dans l'état* : refusés (dérivables).
- *Lire le flux sur la seule différence entre deux tours consécutifs* : retenu comme première fenêtre, voir Q42.

**Ce qui ferait changer la décision :** si la fenêtre d'un tour est trop bruitée (les tours de Riftbound varient beaucoup), lire le flux sur la fenêtre des **tours clés** du Play actif.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| revenu de runes par tour | dérivée (public, historique) ; déjà candidate (Q27) | condition |
| cartes piochées par tour | dérivée (public : variations de taille de main, 108.7.e) | condition |
| points par tour | dérivée (public) ; c'est le tempo de points (`07-5-3`) | condition |
| Might posée par tour | dérivée (public) | condition |
| classe de flux (accélère / stable / ralentit) | dérivée | condition |
| fenêtre de lecture d'un flux | contexte (réglage) | paramètre |

## 6. Ce que ça change au modèle

- **Confirme :** `08-6-2`, `11-9-5`, `06-4-7`, Q27.
- **Précise :** les flux comme lectures dérivées ; trois natures de termes (stocks, flux, système) ; la correction du look-ahead à un pas.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q2 (structure de la liste), Q13, Q27. **Nouvelle Q42** : la fenêtre de lecture d'un flux (un tour, ou les tours clés du Play).

## 7. Suites

- Dictionnaire : « Efficiency » : source `05` §3.3 ajoutée ; « Stock / flux » (terme du projet).
- Variables : six lignes reportées.
- À tester sur : un tour de canalisation pure contre un tour de conquête, évalués à un pas (égalité ou défaite de la canalisation) puis avec le flux (la canalisation remonte).
- Fiches liées : `08-6-2`, `11-9-5`, `03-1-2`, `07-5-3`.

## 8. Réponse à Q42 (2026-10-31, Raulnet)

**Tranché : un tour par défaut, et le Play affine.**

1. **Fenêtre par défaut : un tour**, du début de mon dernier tour au début de celui-ci. Elle est toujours disponible, même sans Play actif, et ne demande aucun réglage : la règle découpe déjà la partie en tours.
2. **Quand un Play est actif et déclare ses tours clés**, le flux se lit **aussi** entre ces jalons : ce qui s'est passé contre ce que le plan attendait à ce point (le combo devait être atteignable au tour clé ; le revenu l'a-t-il permis ?). C'est la fenêtre qui donne un sens au mot « en retard » ou « en avance » sur le plan.
3. Les deux lectures restent des **classes** (accélère / stable / ralentit), posées côte à côte ; **jamais une moyenne** entre elles, ni une fenêtre glissante de N tours : un N choisi n'aurait aucune règle qui le fonde.

**Alternatives écartées :** *un tour seul* (bruité, et aveugle au plan) ; *tours clés seuls* (sans Play actif, aucun flux ne se lit) ; *fenêtre glissante* (seuil choisi).

**Ce qui la renverserait :** si la fenêtre d'un tour ne sépare presque jamais les classes sur les scénarios mesurés (tout est « stable » ou tout bascule), la lecture par défaut passe aux tours clés, et le cas sans Play actif devient une absence de lecture, assumée.

**Dictionnaire :** le terme « Stock / flow » est déplacé des termes du projet vers les termes du livre (§3.3 p. 27, emprunt à l'économie) ; la **fenêtre** reste notre ajout.
