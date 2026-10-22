# Notation V_D(S) : ce que la formule contient — fiche d'étude

| | |
|---|---|
| **Concept** | Notation complète de la valeur d'état `V_D(S)` et ce que la notation courte « supprime » |
| **Source** | Unité `02`, p. 9 — [`02-model-assumptions-and-scope.md`](../../books/mathematics-of-winning-positions/document/sections/02-model-assumptions-and-scope.md). **La formule fait foi au PDF p. 9** (retranscrite à la main dans la copie). |
| **Date / auteur** | 2026-10-21 — brouillon Claude ; **validée le 2026-10-21** |
| **Décision** | **validée (2026-10-21)** comme contrainte de conception du contrat ; implémentation progressive ; lecture de `A(S)` révisée le 2026-10-21 (**à confirmer au chapitre 5**, Q15) |

## 1. L'idée

La valeur d'un état n'est pas fonction de l'état seul. La formule complète prend, pour le deck D : la **meilleure action** parmi les actions significatives, puis une **espérance sur la réponse adverse et sur l'information cachée ou aléatoire**, de la somme du **gain immédiat** de l'échange et de la **valeur de l'état d'arrivée** (pondérée par un poids γ sur la continuation). La notation courte du reste du livre abrège tout cela mais **ne retire pas l'adversaire du modèle**.

## 2. La question qu'il pose pour le moteur

Quelles de ces dimensions le contrat Core doit-il rendre **explicites** : actions candidates, réponse adverse, information cachée, gain immédiat, transition, poids de continuation ?

## 3. Classement (par dimension de la formule)

| Dimension du livre | Ce que c'est chez nous | Portée |
|---|---|---|
| `D` (deck) | l'objectif du deck (poids) | plugin (connaissance du deck) |
| `a ∈ A(S)` : actions **significatives** | générateur d'actions candidates ; pas toutes les actions légales | plugin (règles du jeu) ; filtre à étudier (voir point ouvert) |
| `b` : réponse adverse réaliste | **modèle de l'adversaire** (decklist, plan, trait) | Core pour le contrat, plugin pour le contenu |
| `h` : information cachée ou aléatoire | en partie : **croyance** de l'IA (decklist, comptage) ; en analyse niveau 3 : la vérité | Core (cases d'information) |
| `r_D(S,a,b)` : gain immédiat | terme de l'évaluateur | plugin |
| `T(S,a,b,h)` : état d'arrivée | simulation par le moteur de règles | plugin (règles) |
| `γ` : poids de la continuation | paramètre d'horizon / profondeur | Core (réglage) |

- **Observable :** `h` est précisément ce que la décision 3.3 interdit de voir en partie ; l'espérance sur `h` se calcule sur une **croyance**, jamais sur la vraie main.
- **Nature / moment :** calcul en partie ; relu en revue.
- **Échelle :** ordinale (voir fiche `02-9-valeur-comparative.md`).

## 4. Décision et pourquoi

**Décision proposée :** la signature de l'évaluation prend **(vue de l'état, objectif du deck, modèle de l'adversaire, configuration d'information, horizon)** et non l'état seul. Au début, le modèle de l'adversaire peut être minimal, mais **son emplacement existe dans le contrat**.

**Pourquoi :**
- Le livre dit que toute conclusion dépend du matchup, de la plage de continuations, des interactions de cartes, des incitations adverses et de l'objectif du deck. Une fonction de l'état seul ne peut pas porter ça.
- Ajouter ensuite un modèle adverse à un contrat qui n'en a pas obligerait à tout changer ; réserver la place ne coûte rien.
- Distinguer croyance (partie) et vérité (analyse) correspond exactement au `h` de la formule : *meilleur coup sachant ce que le joueur savait* contre *meilleur coup sachant la vérité*.

**Alternatives considérées :**
- *Évaluation de l'état seul* (v0 simple) : **refusée comme contrat**, acceptable comme implémentation provisoire derrière le contrat complet.
- *Tout rendre explicite d'emblée dans le Core* : refusée ; `r_D` et `T` sont propres au jeu et restent côté plugin.

**Ce qui ferait changer la décision :**
- si simuler la réponse adverse s'avère trop coûteux pour la décision en partie : réduire l'horizon, **garder** le modèle adverse dans le contrat ;
- si l'étude du chapitre 4 montre que le modèle adverse se réduit à la seule plage de continuations : simplifier la forme, pas l'emplacement.

## 5. Ce que ça change au modèle

- **Confirme :** 3.3 (information en croyance), 3.4 (calcul = contrat Core + services plugin), 3.2 (trait adverse comme information).
- **Contredit :** rien.
- **Point ouvert (Q15), précisé le 2026-10-21 :** le livre n'est pas cohérent avec lui-même. P. 9, `A(S)` est « les actions **significatives** disponibles » ; en §5.1 (p. 49), `A(S)` est « **toutes** les actions disponibles » et l'espace de décision `D(S)` est le sous-ensemble dont la valeur atteint le minimum `θ(S)`. Lecture proposée : **`A(S)` = les actions possibles, générées par le plugin ; `D(S)` = celles qui franchissent le seuil après évaluation**. Le filtrage par la valeur n'est alors plus circulaire. À confirmer au chapitre 5 ; la formule p. 9 serait à lire avec « significatives » comme abus de notation.
- **Alignement et jeu actif (2026-10-21) :** la composante *alignement* du profil (§9.3 : la ligne fait-elle avancer l'objectif du deck dans cette phase du matchup ?) suppose de connaître le **jeu actif** et son **étape courante** (voir `../variables.md`). Elle reste une **composante séparée**, pas un coefficient multiplié dans la valeur.
- **Questions ouvertes touchées :** Q2, Q5, Q9, et la nouvelle Q15.

## 6. Suites

- Dictionnaire : renseigner « Strategic State » (colonne *Moteur* : signature de l'évaluation) et ajouter « Contexte d'évaluation ».
- À tester sur : chapitre 4 (modèle adverse, plage de continuations), chapitre 5 (`A(S)` vs `D(S)`).
- Fiches liées : `02-9-valeur-comparative.md`.
