# Modèle stratégique `M=(O,R,Γ)`, engagements et déviation délibérée — fiche d'étude

| | |
|---|---|
| **Concept** | Modèle stratégique `M_i=(O_i,R_i,Γ_i)` ; engagement stratégique ; reconstruction de modèle ; grammaire de matchup partagée `G*_φ` ; déviation délibérée ; retard d'interprétation ; dépendance au chemin |
| **Source** | Unité `09`, §7.3.3-7.3.4 p. 72-74 — [`09-chapter-7-building-better-models.md`](../../books/mathematics-of-winning-positions/document/sections/09-chapter-7-building-better-models.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le modèle d'un joueur = objectif + relations + plan du portefeuille ; le modèle adverse = quelques hypothèses, chacune avec ses engagements prédits ; la déviation délibérée est notée mais hors v1 en jeu** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

Un **modèle stratégique** est l'ensemble organisé d'hypothèses par lequel un joueur décide ce qui compte, quels coûts sont acceptables et quelles continuations sont désirables : `M=(O,R,Γ)` avec `O` l'objectif priorisé, `R` les relations crues (par exemple « qui profite du temps »), `Γ` les continuations jugées cohérentes. Une action ne dit pas son modèle, mais **payer un coût réel engage provisoirement** à une raison de le payer : une conquête propose que le point vaille plus que la souplesse cédée ; une passe, que préserver la structure de réponse compte plus que d'agir le premier. La reconstruction suit une chaîne : action → motif → proposition → engagements → prédiction → révision. Une étiquette (« agressif ») n'est pas un modèle, parce qu'elle prédit trop peu.

La **grammaire de matchup partagée** (tests, articles, parties enregistrées) est un point de référence de consensus, pas un verdict. Si l'adversaire s'en écarte de façon répétée, la bonne conclusion n'est pas « il est agressif » mais une proposition comme « il croit qu'il doit raccourcir la partie », qui entraîne des engagements (engagement précoce, contestations marginales, préservation du tempo, refus de stabiliser). On exploite **le modèle, pas la personnalité**. Réciproquement, on peut jouer une **déviation délibérée** : anormale selon la grammaire publique mais cohérente avec son propre modèle préparé. Sa valeur vient du **retard d'interprétation** (le temps que l'adversaire reconnaisse que l'ancienne grammaire n'explique plus la séquence, devine un nouveau modèle et construise une réponse) et de la **dépendance au chemin** (mulligan, réserve, premiers choix faits sous l'ancienne grammaire).

## 2. La question qu'il pose pour le moteur

Comment représenter un modèle sans lire dans les pensées, et jusqu'où l'IA doit-elle reconstruire celui de l'adversaire ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | actions publiques ; le modèle lui-même est inféré |
| Portée | idée universelle (Core) ; contenu des propositions propre au jeu (plugin) |
| Nature | calcul (prédiction par engagements) et interprétation (revue) |
| Moment | partie (hypothèses actives) et revue |
| Échelle | petit nombre d'hypothèses, classes de plausibilité (`06-4-5`) |
| Coach | niveau 2 : « il semble croire que… ; si c'est vrai, attends-toi à… » |
| Dépendances | `06-4-5` (trois hypothèses), `06-4-6` (évidence signée), `08-6-1` (objectif, inévitabilité), Q18, Q28 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Notre modèle `M` n'est pas un nouvel objet** : `O` = objectif de position (pousser / tenir) et plan principal ; `R` = relations estimées (inévitabilité, qui a l'initiative) ; `Γ` = lignes du portefeuille de plans jugées cohérentes. C'est ce que le Snapshot de l'IA contient déjà.
2. **Le modèle adverse est un petit ensemble d'hypothèses** (les « trois hypothèses concurrentes » de `06-4-5`), chacune formulée comme une **proposition** (« il doit raccourcir la partie ») et associée à ses **engagements** : la liste des lignes et choix qu'on s'attend à voir ensuite. **Règle du livre retenue : on n'infère que jusqu'à ce que l'hypothèse produise des engagements.** Une hypothèse qui ne change rien à ce qu'on attend est supprimée.
3. **Les engagements sont des observations attendues** et alimentent la valeur d'information (`06-4-1`) : si l'adversaire les respecte, la proposition se renforce ; s'il les nie, elle s'affaiblit (évidence signée, `06-4-6`).
4. **Catalogue de propositions dans le Playbook** : *proposition → engagements → lignes d'exploitation* (« s'il exige un engagement précoce, garder la punition pour le surengagement ; s'il convertit le développement en tempo, offrir des échanges inefficaces ; s'il refuse la stabilisation, refuser les contestations qui récompensent son rythme »). C'est une donnée de plugin, écrite à la main au début (Q16).
5. **La grammaire de matchup partagée `G*_φ`** est le catalogue de Plays *par défaut* du matchup, nourri par les sources publiques ; elle sert de référence pour dire « écart ». Ce n'est pas un verdict.
6. **Déviation délibérée : notée, hors v1 pour l'IA en jeu.** L'IA ne choisit pas de s'écarter de la grammaire pour exploiter un retard d'interprétation (cela demande de modéliser comment l'adversaire nous modélise, voir `09-7-5`). **En revue**, le coach peut en revanche signaler quand le *joueur* a dévié et mesurer le **retard** observé (nombre de tours avant que l'adversaire change de ligne). La **dépendance au chemin** est consignée comme contrainte : les choix d'ouverture sont gelés dans le Snapshot.
7. **Une étiquette n'est pas un modèle.** Le **profil de l'IA** (prudent, équilibré, optimiste ; offensif, défensif) reste ce qu'il est : un départage de décisions indécises (Q28). Il ne se confond pas avec le modèle adverse.

**Pourquoi :** cela transforme « lire l'adversaire » en trois composantes déjà décidées (hypothèses, évidence, valeur d'information) et fournit un format précis (proposition → engagements → exploitation) pour le contenu du Playbook.

**Alternatives considérées :** *classer l'adversaire par type (agressif, passif…)* : refusé (le livre : trop peu prédictif) ; *modèle adverse chiffré* : refusé (pas de calibration) ; *déviation délibérée dès la v1* : repoussée (profondeur 2 nécessaire).

**Ce qui ferait changer la décision :** des parties où les hypothèses ne produisent pas d'engagements distincts (alors elles ne servent à rien) ; ou une demande de jeu plus « surprenant » côté IA.

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| modèle stratégique `(O,R,Γ)` de l'IA | dérivée du Snapshot de l'IA | donnée de revue |
| hypothèse adverse (proposition) | inféré | élément de plage |
| engagements d'une hypothèse | donnée du Playbook | condition (observations attendues) |
| lignes d'exploitation d'une proposition | donnée du Playbook | action recommandée |
| grammaire de matchup partagée `G*_φ` | donnée de plugin | référence d'écart |
| retard d'interprétation | revue (nombre de tours) | mesure de revue |
| dépendance au chemin | historique d'ouverture | contrainte |

## 6. Ce que ça change au modèle

- **Confirme :** trois hypothèses concurrentes ; évidence signée ; profil de l'IA = départage (Q28).
- **Précise :** format *proposition → engagements → exploitation* ; le modèle propre = Snapshot + objectif + portefeuille.
- **Questions ouvertes touchées :** Q16, Q18, Q28 ; nouvelle Q35 (bluff, profondeur).

## 7. Suites

- Dictionnaire : « Strategic model », « Strategic commitment », « Shared matchup grammar », « Model error » (colonne moteur) ; nouveaux : « Interpretive lag », « Path dependence » si absents.
- Variables reportées dans `../variables.md` : oui.
- À tester sur : un scénario scripté où l'adversaire s'écarte trois fois de la ligne normale et où les engagements de « il doit raccourcir la partie » sont vérifiés tour par tour.
