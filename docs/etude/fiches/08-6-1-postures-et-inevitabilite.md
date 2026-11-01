# Rôles dynamiques (postures) et inévitabilité — fiche d'étude

| | |
|---|---|
| **Concept** | Rôle dynamique (pousser ou tenir) ; inévitabilité `I_D(S)` ; « si aucun de nous n'agit, qui est content ? » |
| **Source** | Unité `08`, §6.1 p. 59-60 et scénario des miroirs midrange p. 66 — [`08-chapter-6-matchups.md`](../../books/mathematics-of-winning-positions/document/sections/08-chapter-6-matchups.md) ; reprise en `11` §9.5 p. 91 et §9.12 p. 95 |
| **Date / auteur** | 2026-10-22 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : « posture » (pousser / tenir) = résultat d'une évaluation d'état ; inévitabilité = classe qualitative en partie, contrefactuel en revue** — questions ouvertes tranchées en §8 |

## 1. L'idée

Le livre démonte l'idée qu'un matchup a un attaquant et un défenseur fixes. **Les rôles ne sont pas des propriétés des decks, mais des propriétés des positions.** Un deck agressif peut devenir défenseur quand continuer la course est défavorable ; un deck lent peut devenir attaquant quand une fenêtre de pression rapporte plus qu'attendre. Le joueur ne se demande pas « quel deck je joue ? » mais « dans cet état, quel rôle donne le meilleur résultat ? ». Le rôle peut changer plusieurs fois dans une partie.

Le test pratique est : **si aucun de nous n'agit, qui est content ?** La réponse dit qui doit créer de la pression et qui doit lui résister. Le livre le précise par l'**inévitabilité** : `I_D(S) = E[V_D(S_calme)] − V_D(S)`, c'est-à-dire la valeur attendue de l'état si personne ne force d'échange majeur, moins la valeur actuelle. Positif : le temps améliore ma position. Négatif : attendre fait perdre. Un tour tranquille n'est pas neutre. Le scénario des miroirs midrange donne un tableau d'**indices d'état → rôle probable** (devant et les reprises sont propres : tenir ; derrière et leur moteur progresse : pousser avant l'inévitabilité ; main de tours plutôt que de développement : forcer seulement si l'état final s'améliore ; leur base grande mais lente : presser avant qu'elle ne convertisse).

## 2. La question qu'il pose pour le moteur

Comment calculer l'état « calme » sans simuler toute la partie ? Où vit le tableau d'indices d'état ? Comment nommer ce « rôle », qui n'est pas le rôle d'un plan dans le portefeuille ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | non : dérivée de l'évaluation |
| Portée | plugin (indices d'état propres au jeu) ; idée générique |
| Nature | décision (choix de la posture) et interprétation (revue) |
| Moment | partie (classes) et revue (contrefactuel) |
| Échelle | trois classes : le temps me favorise / neutre / le temps le favorise ; posture : pousser / tenir / indécis |
| Coach | niveau 2 : « ici, attendre te coûtait » / « ton deck gagne à laisser passer des tours » |
| Dépendances | `07-5-2` (initiative), `07-5-3` (tempo, revenu de runes), `06-4-6`, Q6 (phase), Q18 (frein), Q28 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Vocabulaire.** Le « rôle » du livre (pousser ou tenir, propre à un état) est nommé **posture**. Le mot **rôle** reste réservé au rôle d'un **plan dans le portefeuille** (principal, variante, repli ; §3.7). Les deux concepts sont distincts (Q32).
2. **La posture est le résultat d'une évaluation d'état**, jamais une étiquette de deck. Elle se calcule en comparant les options qui poussent et celles qui tiennent (`Rôle(S) = signe(E[V(pousser)] − E[V(tenir)])` dans le dictionnaire). Le **deck définit les plans** (agro, tempo, combo…), la **posture** dit lequel pousser à cet instant. Cela s'accorde avec la décision du 23:34 : le profil de l'IA ne fait que départager.
3. **Inévitabilité = classe qualitative en partie** (le temps me favorise / neutre / le favorise). Indices **publics** retenus pour la construire : **revenu de runes** attendu des deux côtés (`07-bilan`, Q27), sources de ressources durables en jeu, **tours clés** de nos Plays et de ceux de la plage adverse (un plafond à un tour, un maintien incassable), qualité de notre main (connue) contre la croyance sur la sienne. En **revue**, le contrefactuel : deux simulations de l'état calme (les deux joueurs passent ou se développent minimalement), évaluées avec le même modèle de valeur.
4. **Le tableau d'indices d'état → posture** est une **donnée du Playbook** (conditions écrites avec le vocabulaire fermé), pas du code. Les cinq lignes du livre sont un exemple de contenu.
5. **« Commencer par la fin de partie »** (le livre) : pour choisir la posture, l'IA se demande d'abord comment la partie se termine (distance à la victoire, règle du dernier point, horloge de partie, Q29). Cela rejoint les **portes terminales** de la séquence d'arbitrage (Q13) et nourrit Q6 (la phase définie par la position).
6. **Le frein à l'oscillation (Q18)** s'applique à la **posture** comme au changement de plan : une bascule de posture a une cause-événement, et la rigidité du plan peut régler le retour.

**Pourquoi :** la posture évite d'enfermer un deck dans un rôle ; la classe d'inévitabilité s'appuie sur des indices déjà définis (revenu, tours clés) ; la donnée du Playbook garde le moteur sans logique de deck.

**Alternatives considérées :** *étiquette de rôle par archétype* : refusée (le livre) ; *`I(S)` chiffré en partie* : refusé (simulation coûteuse, pas de calibration) ; *garder le mot « rôle » pour les deux* : refusé (confusion avec le portefeuille).

**Ce qui ferait changer la décision :** des positions où les indices publics classent mal le sens du temps par rapport au contrefactuel de revue.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| posture (pousser / tenir / indécis) | dérivée de l'évaluation ; change avec l'état |
| inévitabilité | classe dérivée ; contrefactuel en revue |
| état calme | état hypothétique pour le contrefactuel (Q33) |
| indice d'état → posture | donnée du Playbook (conditions) |

## 6. Ce que ça change au modèle

- **Confirme :** décision du 23:34 (le deck définit le plan, le profil départage) ; rôles du portefeuille dynamiques.
- **Précise :** deux notions distinctes : posture (état) et rôle de plan (portefeuille).
- **Touche :** Q6, Q13, Q18. **Nouvelles :** Q32 (vocabulaire), Q33 (état calme).

## 7. Suites

- Dictionnaire : « Role (dynamic) » → posture, « Inevitability » (colonne moteur).
- À tester sur : un scénario scripté « quand rien ne se passe, qui est content ? » (deux decks, la même position calme, deux sens du temps).

## 8. Réponse à Q33 (2026-10-23 « neutre », lecture confirmée le 2026-11-01, Raulnet)

**Tranché : l'état calme est l'état neutre, où chacun continue sans forcer.** Les deux joueurs canalisent leurs runes, piochent, posent en base ce qu'ils ont ; **aucune action de pression ni d'échange** (pas de conquête, pas de combat, pas de retrait). Seule la **différence de trajectoire** des deux decks (revenu, pioche, Might accumulée en base, Plays qui deviennent disponibles) fait le contrefactuel : c'est exactement ce que l'inévitabilité veut lire, « si personne n'agit, qui est content ? ».

**Alternatives écartées :** *les deux passent* (l'état reste figé, un deck de ramp et un deck agro ont la même trajectoire, l'inévitabilité ne voit rien) ; *chacun joue sa ligne normale* (plus riche, mais une ligne normale peut contenir une conquête, ce n'est plus un état calme ; c'est le contrefactuel de `06-4-4`, pas celui-ci).

**Pour le calcul :** en partie, la classe (le temps me favorise / neutre / le favorise) se lit sur les indices publics du point 3, sans simuler ; en revue, le contrefactuel se simule sur N tours de « continuer sans forcer », et ses paramètres (N, ce qui compte comme « poser sans forcer ») sont des données du plugin, pas du Core.
