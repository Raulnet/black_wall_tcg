# Le deck comme moteur de conversion : ce qu'est le développement — fiche d'étude

| | |
|---|---|
| **Concept** | Tout deck est un moteur de conversion (ressources → états → victoire) ; le combo convertit le présent en inévitabilité ; « le développement ne ressemble pas toujours au développement » |
| **Source** | Unité `05`, §3.2 p. 26 — [`05-chapter-3-resource-conversion.md`](../../books/mathematics-of-winning-positions/document/sections/05-chapter-3-resource-conversion.md) |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le moteur de conversion d'un deck est une donnée déjà dérivée (index d'interactions, chaînes, playbook dérivé), pas un terme de l'évaluateur ; le développement se lit comme progression d'un plan, dont le développement de plateau n'est qu'un cas** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Un deck part d'un jeu de ressources et tente de les transformer en victoire par une suite d'états ; la nature de la transformation change d'un deck à l'autre. Certains convertissent une présence précoce directement en points en acceptant des tours futurs plus faibles ; d'autres sacrifient le tempo contre une meilleure qualité de ressources. Le combo va plus loin : ses premiers tours paraissent indifférents à la pression, et ses cartes de filtrage consomment des runes qui auraient pu contester un objectif ; vu localement c'est inefficace, vu globalement c'est exactement le programme du deck : convertir le présent en **inévitabilité**. Le champ de bataille n'a jamais été son objectif, la consistance l'était. Au quatrième tour, qui s'est le plus **développé** : celui qui a mis des unités sur un champ, ou celui qui a filtré ses cartes faibles, amélioré sa main et gardé des interactions souples ? Cela dépend de ce qu'on appelle développement.

## 2. La question qu'il pose pour le moteur

La conversion est-elle un **terme nommé** de l'évaluateur (Q2) ? Où le moteur de conversion d'un deck est-il décrit ? Que lit-on comme « développement » ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | le moteur d'un deck est une **connaissance de deck** (hors partie) ; la progression se lit sur l'état du portefeuille (Projection) et sur le public |
| Portée | **plugin** (chaînes et cartes de Riftbound) ; la structure « gain contre coût » est générique |
| Nature | connaissance (hors partie) et calcul (progression) ; interprétation en revue |
| Moment | avant la partie (dérivation), en partie (progression), en revue |
| Échelle | progression en étapes ; gain contre vecteur de coût (`08-6-2`) |
| Coach | niveau 2 : « il n'a rien posé mais il a avancé son plan de deux étapes » |
| Dépendances | dériveur de playbook, index d'interactions, chaînes de deck, `08-6-2`, `11-9-4`, `12-9-17`, Q2, Q3, Q16, Q21 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Le moteur de conversion d'un deck est déjà une donnée dérivée du dépôt.** L'index d'interactions (ce qu'une carte fournit, ce qu'elle requiert), les chaînes d'un deck et le playbook dérivé (`riftbound:playbook:derive`) décrivent **ce qui se convertit en quoi**. La conversion n'est donc **pas un terme nouveau de l'évaluateur** (Q2) : c'est la **structure** gain d'état contre vecteur de coût (`08-6-2`) appliquée aux Plays que le dériveur a trouvés. Le terme nommé est l'**efficacité** (`05-3-3`), calculée sur des lignes.
2. **Le développement est la progression d'un plan.** Ce que le livre appelle développement est « améliorer la capacité à produire des états plus forts » ; chez nous c'est l'**avancement des étapes** d'un Play viable (étape atteinte, préconditions satisfaites : variables déjà candidates) et la classe de la main (`05-3-1`). Le développement de plateau en est un **cas particulier**, celui du deck agressif. Le coach le dit ainsi : « il n'a rien posé, mais il a avancé son plan ».
3. **L'« indifférence » du combo est une classe d'importance, pas une règle, et elle a une borne.** Le gabarit de l'archétype combo place *points immédiats* en marginal et *consistance, qualité de main* en essentiel (`11-9-4`) ; rien à ajouter. Mais le livre dit que le combo **paraît** indifférent, pas qu'il l'est : les **portes terminales** (`12-9-17`) passent avant toute fonction objectif. Si l'adversaire peut finir au tour suivant, la porte 2 l'emporte sur l'objectif du deck. Écrire cette borne évite le piège « faire dire au livre ce qu'il ne dit pas ».
4. **« Qui s'est le plus développé au quatrième tour ? » devient un scénario de référence** (Q21) : deux plateaux, deux moteurs, le coach doit expliquer le développement de chacun dans ses termes.

**Pourquoi :**
- Le projet a déjà payé la dérivation des chaînes ; un terme « conversion » dans l'évaluateur dupliquerait cette connaissance sous une autre forme.
- Lire le développement comme progression d'un plan rend comparable ce qui ne l'est pas sur le plateau, et c'est la question du cas du livre.
- La borne terminale protège contre un combo qui ignorerait une défaite imminente au nom de son objectif.

**Alternatives considérées :**
- *Un « taux de conversion » par deck* : refusé (calibration ; le livre donne une image, pas une mesure).
- *La conversion comme champ stocké de la connaissance de deck* : refusée (dérivable, et déjà dérivée).
- *Un terme « développement » indépendant du plan* : refusé, il reviendrait à compter des unités.

**Ce qui ferait changer la décision :** si, sur des snapshots, gain et coût des lignes n'expliquent pas « il a pris de l'avance sans rien marquer », on ajouterait un terme explicite de **progression de plan**, proche de l'alignement.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| progression d'un plan (étapes atteintes sur étapes du Play) | contexte (Projection) | condition (déjà cataloguée : étape courante, préconditions satisfaites) |

Aucune variable nouvelle : la fiche nomme un usage des variables du portefeuille.

## 6. Ce que ça change au modèle

- **Confirme :** `08-6-2` (gain contre coût), `11-9-4` (classes d'importance), `12-9-17` (portes avant l'objectif), la dérivation des chaînes.
- **Précise :** la conversion n'est pas un terme ; le développement est une progression de plan.
- **Contredit :** rien.
- **Questions ouvertes touchées :** Q2 (pas de terme « conversion »), Q3 (le Playbook porte le moteur), Q16, Q21.

## 7. Suites

- Dictionnaire : « Resource conversion » : colonne *Moteur* complétée (structure, pas terme) ; « Développement » (terme du projet : progression d'un plan).
- Variables : sans objet (usage de variables existantes).
- À tester sur : le scénario du quatrième tour (deux plateaux, deux moteurs).
- Fiches liées : `05-3-1`, `05-3-3`, `08-6-2`, `11-9-4`.
