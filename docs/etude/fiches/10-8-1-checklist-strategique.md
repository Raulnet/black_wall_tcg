# La checklist stratégique en huit questions — fiche d'étude

| | |
|---|---|
| **Concept** | Checklist stratégique (8 questions) ; synthèse « améliore ma position, restreint ses continuations, ne piège pas mon prochain tour » |
| **Source** | Unité `10`, intro et §8.1 p. 76-78 — [`10-chapter-8-using-the-framework.md`](../../books/mathematics-of-winning-positions/document/sections/10-chapter-8-using-the-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : les huit questions sont le gabarit de la trace de décision et de l'affichage niveau 1-2 ; chacune est calculée par un terme existant, aucune formule nouvelle** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

La checklist n'est pas à répondre mécaniquement à chaque tour : elle entraîne des questions qui deviennent automatiques. Huit questions : (1) **quel futur je crée** (la position rendue probable, pas le gain immédiat) ; (2) **quel problème je résous** (réduire la durée, gagner en cohérence, réduire ses choix, échanger efficacement jusqu'à un changement de rôle) ; (3) **qui profite si rien ne se passe** ; (4) **qu'est-ce que ça force l'adversaire à faire** ; (5) **quelle plage de continuations représente-t-il** ; (6) **quelle ligne propre j'attaque** ; (7) **quelle ressource je convertis vraiment** (tempo en information, occupation en action forcée, une passe en incertitude) ; (8) **est-ce que je gagne le présent en perdant le futur**. Le livre insiste : ce n'est pas une formule nouvelle, c'est la synthèse de ce qu'on a déjà : valeur, pression, coût d'opportunité.

## 2. La question qu'il pose pour le moteur

Comment l'afficher (niveau 1-2) sans noyer un débutant, et comment s'assurer que le moteur répond bien à chacune ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | public + plage inférée |
| Portée | universel (Core) pour la forme ; réponses propres au jeu (plugin) |
| Nature | interprétation (trace) ; calcul dans les termes sous-jacents |
| Moment | partie (affichage court) et revue (complet) |
| Échelle | qualitatif |
| Coach | niveau 1 : 1 à 3 questions pertinentes ; niveau 2 : les huit en revue |
| Dépendances | `07-5-2`, `08-6-1`, `06-4-3`, `07-5-4`, `09-7-5` |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Chaque question correspond à un terme du moteur** (pas de calcul nouveau) :

| Question | Terme du moteur |
|---|---|
| 1. Quel futur ? | l'état d'arrivée : valeur (bande) et lignes viables `Ω` (`09-7-5`) |
| 2. Quel problème ? | plan principal du portefeuille / archétype du deck |
| 3. Qui profite si rien ne se passe ? | inévitabilité (`08-6-1`) |
| 4. Qu'est-ce que ça force ? | pression : rétrécissement de `D(S)` adverse (`07-5-2`) |
| 5. Quelle plage ? | plage de continuations (`06-4-3`) |
| 6. Quelle ligne propre j'attaque ? | ligne normale adverse et dégât au plan (`06-4-4`) |
| 7. Quelle ressource je convertis ? | dimension de coût / de gain concernée (`06-4-7`, Q27) |
| 8. Présent gagné, futur perdu ? | test de mauvaise victoire (`10-8-2`) |

2. **La trace de décision de l'IA est écrite dans cet ordre.** Elle réutilise la forme du profil de qualité (`11`) : composantes séparées, pas de score unique.
3. **Affichage par niveaux.** Niveau 1 : seulement les 1 à 3 questions dont la réponse **change l'option préférée** (même critère que la valeur d'information, `06-4-1`) ; niveau 2 : les huit, en revue ; niveau 3 : le calcul de chaque terme.
4. **La synthèse du livre** (« améliore ma position, restreint ses bonnes continuations, ne piège pas mon prochain tour ») devient la **phrase résumé** d'une bonne ligne : c'est le test de lecture du coach, pas une formule.
5. **Le coach ne pose pas les huit questions au joueur à chaque tour.** Il les montre quand elles servent.

**Pourquoi :** cela prouve que le moteur couvre la checklist, et donne le gabarit d'affichage sans ajouter de structure.

**Alternatives considérées :** *checklist affichée à chaque tour* : refusée (le livre dit que ce n'est pas fait pour ralentir) ; *score par question* : refusé (pas de calibration, pas de score agrégé).

**Ce qui ferait changer la décision :** si une question n'a pas de terme moteur qui la calcule (alors un terme manque).

## 5. Variables isolées

*Aucune nouvelle* : la checklist ne fait que rassembler des variables déjà au catalogue. À reporter : l'association question → terme (donnée d'affichage).

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| question de checklist pertinente | dérivée (critère de changement d'option) | paramètre d'affichage |

## 6. Ce que ça change au modèle

- **Confirme :** pas de formule unique ; composantes séparées ; niveaux d'affichage.
- **Précise :** gabarit de la trace de décision.
- **Questions ouvertes touchées :** Q22 (forme de la trace), Q11.

## 7. Suites

- Dictionnaire : « Strategic checklist » à créer si absent.
- À tester sur : une position figée où seules deux questions changent l'option.
