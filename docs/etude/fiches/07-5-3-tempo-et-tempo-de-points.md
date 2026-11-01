# Tempo, tempo de points et levier — fiche d'étude

| | |
|---|---|
| **Concept** | Tempo `T(a)` ; tempo de points `PT` ; levier (*leverage*) |
| **Source** | Unité `07`, §5.3 p. 52-54 — [`07-chapter-5-pressure.md`](../../books/mathematics-of-winning-positions/document/sections/07-chapter-5-pressure.md) ; levier aussi en `04` §2.2 p. 23 ; règlement : Victory Score 194.3, 485.3, 487.3 ; Battlefield Count 485.4, 487.4 ; Scoring 470-473 |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : tempo mesuré en tours ; tempo de points paramétré par le mode ; levier = exposition d'une option à la réponse attendue** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

**Tempo.** Avoir le tempo, c'est créer un avantage maintenant qui oblige l'adversaire à **dépenser ses tours futurs pour rattraper**. L'avantage peut être des points, une structure de plateau, du matériel renvoyé en main, un développement retardé. Le livre le formule comme un **coût d'opportunité** : `T(a) = coût de rattrapage imposé à l'adversaire − coût présent payé`. Une réponse bon marché à une unité chère peut donner du tempo même si l'échange de cartes est égal : *la structure des tours n'est pas égale*.

**Tempo de points.** Cas propre à Riftbound. Si l'on mène à la course aux points, l'adversaire peut devoir dépenser un tour à rétablir la parité avant de menacer la même horloge. Le livre le compte en **paliers ordinaires de deux points** : `N(s)` = nombre de paliers qu'il faut encore à un joueur au score `s`, et `PT = N(adversaire) − N(toi)`. Il précise que c'est une **relation de comptage, pas un calcul** : tous les points n'ont pas la même valeur stratégique.

**Levier.** Faire compter ses cartes tout en empêchant celles de l'adversaire de compter à leur meilleur moment. Exemple du livre : si le jeu adverse suggère fortement un contresort, la meilleure utilisation d'un sort proactif fort peut être de **ne pas le jouer** (le défausser par un effet de pioche, se développer autrement) pour ne pas offrir de cible à une main faible.

## 2. La question qu'il pose pour le moteur

Dans quelle unité mesure-t-on le tempo, puisque les coûts du livre sont hétérogènes (runes, cartes, puissance, engagement, développement perdu) et que nous avons décidé en `06-4-7` que le coût est un **vecteur, jamais une somme** ? Que devient le palier de deux points, qui semble une constante ? Comment évaluer une option « ne pas jouer » ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | scores, nombre de champs de bataille, Victory Score : oui ; tempo et levier : dérivés |
| Portée | plugin (le tempo de points est propre à Riftbound) ; idée de tempo générique |
| Nature | décision (valeur d'une option) et interprétation (revue) |
| Moment | partie (classes) et revue |
| Échelle | tempo en **tours** (classes : gagne un tour / neutre / perd un tour) ; `N(s)` entier ; levier qualitatif |
| Coach | niveau 2 : « ce coup t'a acheté un tour » / « à 4 contre 3 tu as un palier d'avance » ; niveau 3 : détail du coût de rattrapage |
| Dépendances | `06-4-7` (coût de séquence en vecteur), `06-4-3` (plage), `06-4-7` (coût d'information), Q18 (oscillation), chapitre 6 (rôles, inévitabilité) |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Le tempo se mesure en tours.** C'est l'unité que le livre emploie lui-même (« ce que chaque joueur ne peut plus faire à son prochain tour », « le tour que cela achète »). Le tempo est donc la **dimension « tempo » du vecteur de coût** de `06-4-7`, et `T(a)` = tours que l'adversaire devra consacrer au rattrapage − tours que nous consacrons à l'action. En partie : trois classes (gagne un tour / neutre / perd un tour). On ne somme jamais des runes avec des cartes.
2. **Le tempo de points suit la relation du livre, paramétrée par le mode.** Règlement : le Victory Score est **8 par défaut** (194.3) mais dépend du mode (485.3, effets possibles 194.3.a) ; le Duel a **2 champs de bataille** (487.4) et on marque **au plus un point par champ de bataille et par tour** (470-473). Le « palier de deux points » du livre est donc le **nombre de champs de bataille du mode**, pas une constante. On écrit `N(s) = ⌈(Victory Score − s) / k⌉` avec `k` = nombre de champs de bataille.
3. **Le livre est stylisé, le règlement est plus strict.** La règle du **dernier point** (473.1.b) exige, pour gagner le dernier point en conquérant, d'avoir marqué **tous** les champs de bataille ce tour-là, sinon on pioche une carte. La relation du livre est donc optimiste en fin de partie. On garde la relation du livre pour l'**affichage et l'explication** (c'est ce que dit le coach) et on note, comme **variable candidate distincte**, une **horloge de score exacte** (nombre minimal de tours pour gagner sans contestation, règle du dernier point comprise), à décider plus tard.
4. **Levier = exposition d'une option à la réponse attendue.** « Ne pas jouer X » est une option valide, évaluée contre les lignes de la plage adverse qui contiennent la réponse craint. La croyance vient de l'historique **public** (le schéma de jeu de l'adversaire), jamais de sa main : même historique, mains différentes → même décision (décision 3.3). C'est le cas d'école d'un scénario d'invariance.
5. **Tempo et oscillation (Q18).** Le livre ne parle pas d'oscillation entre plans. Il donne en revanche une unité (le tour) pour **chiffrer le coût d'un changement de plan** : les tours nécessaires pour rétablir les préconditions du nouveau jeu. La règle contre l'oscillation (durée minimale d'un rôle, condition de stabilité) reste ouverte.

**Table d'illustration de `N(s)` (Duel : Victoire 8, `k` = 2). Ce n'est pas une spécification.**

| s | 0 | 1 | 2 | 3 | 4 | 5 | 6 | 7 | 8 |
|---|---|---|---|---|---|---|---|---|---|
| N(s) | 4 | 4 | 3 | 3 | 2 | 2 | 1 | 1 | 0 |

À 4 contre 3, l'écart visible est d'un point et `PT = 3 − 2 = +1`. À 5 contre 4, l'écart visible est aussi d'un point mais `PT = 2 − 2 = 0`. Un point d'avance ne vaut donc pas toujours un palier, ce que le livre exprime par « tous les points n'ont pas la même valeur ».

**Pourquoi :**
- Mesurer en tours évite la contradiction entre `T(a) = C_adv − C_toi` (un scalaire) et la décision « vecteur par dimension » du chapitre 4.
- Paramétrer par le mode évite de coder 8 et 2 en dur : Cyberpunk TCG, ou un mode à 3 joueurs (489.4 : 3 champs de bataille), changent ces valeurs.
- Distinguer la relation du livre de l'horloge exacte garde l'explication simple sans cacher que le règlement est plus fin.

**Alternatives considérées :**
- *Somme pondérée des coûts* : refusée (décision `06-4-7`).
- *Coder `k = 2`* : refusée.
- *Remplacer la relation du livre par l'horloge exacte* : repoussée, car le livre sert d'explication ; à rediscuter si l'horloge exacte explique mieux.

**Ce qui ferait changer la décision :** des positions de fin de partie où la relation du livre et l'horloge exacte donnent des verdicts opposés et où le coach doit trancher ; ou une impossibilité d'estimer le « coût de rattrapage » en tours (Q27).

## 5. Variables isolées

| Variable | Notes |
|---|---|
| Victory Score du mode | observée (règles) ; 8 par défaut |
| nombre de champs de bataille du mode (`k`) | observée (règles) ; 2 en Duel |
| score des deux joueurs | observée (public) |
| paliers restants `N(s)` | dérivée |
| tempo de points `PT` | dérivée |
| tempo d'une option (en tours) | classe dérivée |
| horloge de score exacte *(candidate)* | dérivée ; règle du dernier point comprise |
| exposition d'une option à la réponse attendue | dérivée ; dépend de la plage adverse |

## 6. Ce que ça change au modèle

- **Confirme :** coût de séquence en vecteur (`06-4-7`), règle de non-fuite d'information (3.3), Snapshot de l'IA.
- **Précise :** l'unité du tempo ; le paramétrage par le mode ; le levier comme propriété d'option.
- **Corrige :** notre note « points par paliers de 2 » : le palier est le nombre de champs de bataille.
- **Touche :** Q18 (unité proposée, règle ouverte), Q27 (nouvelle).

## 7. Suites

- Dictionnaire : « Tempo », « Point tempo », « Leverage » (colonne moteur).
- Variables : `Victory Score`, `Battlefield Count` (observées) ; horloge exacte (candidate).
- À tester sur : un scénario scripté de fin de partie à 7 points (règle du dernier point) ; paire « sort proactif lancé / gardé » avec et sans indice de contresort dans l'historique public.
- Code : le moteur expose-t-il le Victory Score et le Battlefield Count du mode ? La règle du dernier point est-elle implémentée comme dans le règlement ?

## 8. Révision du 2026-10-22 — victoire au temps : l'écart de 2 points (information de Raulnet)

Raulnet précise que **2 points forment un palier** parce que, si la partie atteint le **temps imparti**, la victoire revient à celui qui a **2 points d'écart**. Cette règle **n'est pas dans le règlement du repo** (recherche faite dans les sections de victoire, de modes de jeu, de tour et de nettoyage) ; elle est donc enregistrée comme **information de Raulnet**, source à citer plus tard (règles de tournoi ?).

Ce que cela change :
- Il existe **deux raisons distinctes** d'avoir un palier de 2 : le **marquage** par tour (au plus un point par champ de bataille, soit 2 en Duel, qui fonde `N(s)`) et la **condition de fin de temps** (écart de 2). Elles ne se confondent pas ; la seconde ne dépend pas du nombre de champs de bataille.
- Avec une limite de temps, **l'écart de points compte en lui-même**, pas seulement la distance au Victory Score. Le tempo de points prend alors une valeur de **gestion du temps** : mener de 2 points « verrouille » la partie si le temps tombe.
- Variable candidate : **règle de fin de temps du mode** (présente ou non ; seuil d'écart ; temps restant). Elle concerne le jeu en présentiel ou chronométré ; **à décider** si l'application a une horloge de partie (sinon la variable reste inutilisée, y compris pour l'IA).
- Question ouverte : l'IA doit-elle connaître le temps restant, et la décision change-t-elle quand il est court (jouer pour l'écart plutôt que pour la victoire) ?
  **Tranché le 2026-10-31 (Q6, `04-2-2` §8)** : oui, l'application porte une horloge de mode ; l'overtime est une phase à part entière (horizon deux tours, objectif = écart).

## 9. Réponse à Q29 (2026-11-01, Raulnet) — l'horloge est globale, et la règle d'overtime est dans le dépôt

**Trouvée dans le règlement de tournoi du plugin** (`document/RiftboundTournamentRules_en_EN.md`, 408.2), que la révision du 2026-10-22 n'avait pas cherché : seul le règlement de jeu avait été fouillé.

- **408.2** : si le temps de la ronde est atteint sans vainqueur, le joueur dont c'est le tour **finit son tour**.
- **408.2.a** : puis **trois tours supplémentaires** sont joués, et la partie s'arrête : deux tours par joueur, le tour en cours compris (J1 atteint le temps → J2 → J1 → J2).
- **408.2.b** : si la partie n'est pas finie, le joueur qui a **au moins 2 points d'avance** gagne ; sinon la partie est **nulle**.
- **408.2.c** : les tours supplémentaires ne sont pas chronométrés.
- **408.4** : variante pour l'élimination directe (le plus de points gagne, égalité tranchée par le prochain point marqué, cinq tours si une nouvelle partie commence) : un **second jeu de paramètres** du mode, pas une autre mécanique.

**Tranché :**
1. **L'horloge du mode est globale à la partie** : un seul temps imparti pour la ronde, l'overtime se déclenche pour les deux joueurs au même moment. Une seule variable d'état (temps restant, puis tours d'overtime restants). *Écartées :* par joueur (une pendule d'échecs ferait du temps une ressource consommée en réfléchissant, ce que la règle ne dit pas) ; une limite par décision (hors règle).
2. **La phase overtime (Q6) a maintenant ses paramètres** : horizon = le tour en cours plus trois tours ; objectif = écart de 2 points ; issue sans écart = **nulle**. Un joueur mené d'un point en overtime joue donc pour **l'égalité** autant que pour la remontée, et un joueur qui mène de 2 joue pour **tenir l'écart** : c'est ce que le tempo de points doit lire.
3. Les paramètres (tours accordés, seuil d'écart, issue, variante 408.4) sont des **données du mode**, lues et jamais codées : le mode « tournoi standard » et le mode « élimination directe » diffèrent par ces valeurs.

**Corrige** `04-2-2` §8 et la ligne « Overtime » du dictionnaire, qui disaient la règle absente du dépôt.
