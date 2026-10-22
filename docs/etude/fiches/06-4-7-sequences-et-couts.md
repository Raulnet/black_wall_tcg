# Séquences de combat et coûts d'engagement — fiche d'étude

| | |
|---|---|
| **Concept** | Séquences de combat (« séquences de combat » dans le livre) ; coût d'engagement `C(L)` ; test contrefactuel ; plage représentée (scénario Rengar) |
| **Source** | Unité `06`, §4.7 p. 45-47 — [`06-chapter-4-information.md`](../../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md) |
| **Date / auteur** | 2026-10-21 — brouillon Claude, à valider par Raulnet ; **validée le 2026-10-22** |
| **Décision** | **validée (2026-10-22) : coût de séquence en vecteur par dimension ; plage représentée gardée en second ordre** |

**Vocabulaire du projet (2026-10-22).** Le livre dit « chaîne de combat » ; nous disons **séquence** (de combat, d'engagement) pour ne pas la confondre avec la **Chain** du règlement (la pile d'objets en cours de jeu).

## 1. L'idée

La déviation forcée est la plus forte quand l'adversaire est **engagé dans une séquence** : engager une unité, la protéger, répondre à la réponse, dépenser des runes, préserver de quoi ne pas perdre le champ suivant. Une fois la séquence commencée, **en sortir peut coûter plus que continuer**. Le coût d'une ligne est la somme des coûts de ses actions (runes, cartes, tempo, flexibilité, engagement de plateau, développement perdu). Le test contrefactuel reste : que ferait-il sans mon coup ? Le scénario du livre (l'adversaire ne joue pas son unité face à des runes ouvertes) montre qu'**une absence d'action n'est pas l'absence d'une carte** : elle peut signifier que la carte est présente mais non défendable face à **l'état que l'on représente**.

## 2. La question qu'il pose pour le moteur

Cette notion est-elle propre à Riftbound ? Quelle profondeur de simulation faut-il pour évaluer une séquence ? Comment représenter ce que l'on « représente » ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | la **Chain du règlement** est observable (zone publique, états ouvert / fermé, règles 328-340) ; la **séquence de combat** (« séquence de combat » dans le livre : suite d'engagements) est une notion stratégique **dérivée** ; son coût : dérivé |
| Portée | **plugin** (la notion de séquence dépend du jeu) |
| Nature | décision |
| Moment | partie (profondeur limitée) et revue |
| Échelle | vecteur par dimension, avec échelles natives |
| Coach | niveau 3 : coût par dimension ; niveau 2 : « sortir de cette séquence te coûtait plus que continuer » |
| Dépendances | 4.4, 4.5 ; fenêtres de réaction du règlement ; chapitre 5 ; bluff |

## 4. Décision et pourquoi

**Décision validée (2026-10-22) :**
1. **Coût de séquence = vecteur par dimension**, comparé dimension par dimension. On additionne seulement dans une même unité. Le livre écrit une somme simple de coûts hétérogènes, avec la prudence qu'il a ailleurs ; notre lecture suit la logique du profil sans score agrégé (§3.8). *Lecture du projet, à relire au chapitre 9.*
2. L'état porte une **séquence en cours** et un **coût de sortie** : les options d'un joueur déjà engagé ne sont pas celles d'un joueur libre.
3. **Profondeur de simulation** : l'évaluation d'une séquence demande de regarder plusieurs actions des deux côtés ; paramètre de profondeur, plus léger en partie qu'en revue.
4. **Coût d'information d'une option** *(2026-10-22)* : certaines options donnent de l'information à l'adversaire, par exemple révéler une carte de la main pour *Show Off* (Radiance). C'est une dimension de plus du coût, qui change notre **plage représentée** ; désigner un objet en jeu évite ce coût quand c'est possible. L'évaluateur doit le compter.
5. **Plage représentée** : l'IA garde, en second ordre, **ce que l'adversaire peut croire qu'elle représente** (runes ouvertes, taille de main, unités). Elle conditionne la ligne normale de l'adversaire et explique son inaction. C'est le **mécanisme du bluff** (laisser des runes ouvertes pour représenter une punition), et il alimente la lecture d'un non-événement.

**Pourquoi :**
- Évite de présenter comme une somme exacte des coûts de natures différentes.
- Donne un contenu précis à la « croyance de second ordre » de §3.7.

**Alternatives considérées :**
- *Somme unique du coût* : refusée.
- *Ignorer la séquence* : refusée, c'est le moteur de la déviation forcée.

**Ce qui ferait changer la décision :** si l'ensemble des dimensions utiles se réduit à une ou deux en pratique.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| Chain du règlement en cours | état de jeu : la Chain existe ou non (règle 331, état fermé ou ouvert) |
| engagement en cours (séquence de combat) | dérivé : suite d'engagements d'un joueur dans un combat ; à ne pas confondre avec la Chain du règlement |
| coût de séquence | vecteur par dimension ; dérivé |
| coût de sortie | dérivé |
| plage représentée | second ordre ; inféré |
| ressources ouvertes | observable public (runes, taille de main) |

## 6. Ce que ça change au modèle

- **Confirme :** croyance de second ordre ; fenêtres de réaction à vérifier.
- **Précise :** l'inaction d'un adversaire a une explication qui vient de l'état que nous représentons.
- **Touche Q20 :** mécanisme du bluff ; Q18 : le coût de sortie d'une séquence pèse sur la bascule entre plans.

## 7. Suites

- Dictionnaire : « Séquence de combat », « Coût d'engagement », « Plage représentée ».
- À tester sur : scénarios scriptés (adversaire qui sort d'une séquence ou la poursuit) ; cas du scénario Rengar.
