# Valeur de l'information — fiche d'étude

| | |
|---|---|
| **Concept** | L'information réduit l'incertitude ; sa valeur est de changer l'action préférée (EVSI) |
| **Source** | Unité `06`, §4.1 p. 32-33 — [`06-chapter-4-information.md`](../../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md) |
| **Date / auteur** | 2026-10-21 — brouillon Claude, à valider par Raulnet ; **validée le 2026-10-22** |
| **Décision** | **validée (2026-10-22) : critère qualitatif « l'observation change-t-elle le choix ? »** |

## 1. L'idée

Une observation ne vaut pas parce qu'elle révèle une carte, mais parce qu'elle **écarte des futurs** et qu'après elle, le meilleur choix n'est plus le même. Les observations utiles ne sont pas que des cartes jouées : un passage, un développement manqué, une rune laissée ouverte, une conquête refusée comptent aussi. La valeur d'information attendue (EVSI) compare le meilleur choix **après** observation au meilleur choix **avant**. Le texte du livre sur la formule est dégradé à l'extraction ; le PDF fait foi.

**Schéma de référence** : de l'événement public à la décision (source Mermaid : `../schemas/information-chapitre-4.md`).

![De l'événement public à la décision](06-4-1-schema-evenement-decision.png)

## 2. La question qu'il pose pour le moteur

Quelles observations publiques le service de croyance doit-il traiter, lesquelles doit-il ignorer, et la valeur d'information se calcule-t-elle en partie ou seulement en revue ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | oui : événements publics (type, moment) |
| Portée | **plugin** (la liste des types d'événements dépend du jeu) ; l'idée est générique |
| Nature | interprétation (revue) ; aide à la décision seulement via la croyance |
| Moment | revue surtout ; en partie, seulement la mise à jour de la croyance |
| Échelle | binaire / qualitative : l'observation change le choix ou non |
| Coach | niveau 2 : « cette observation aurait dû changer ton coup » ou « elle ne changeait rien » |
| Dépendances | fiches 4.3, 4.5, 4.6 ; non-événements (§3.7) |

## 4. Décision et pourquoi

**Décision validée (2026-10-22) :**
1. Le service de croyance traite comme observations **tous les événements publics**, y compris les **absences** (passage, occasion non saisie) ; il n'utilise **aucune** information cachée.
2. La valeur d'information est utilisée en **critère qualitatif de revue** : on recalcule la décision avec et sans l'observation ; si le choix change, l'observation avait de la valeur. Le calcul chiffré de l'EVSI n'est pas fait en partie.
3. Une observation qui ne discrimine aucune ligne (voir 4.5) n'est pas ignorée mais pèse très peu.

**Pourquoi :**
- Cohérent avec 3.3 (information publique seulement) et avec la lecture « non-événement = information » (§3.7).
- Le chiffrage de l'EVSI demande deux maximisations sur les actions et une calibration que le livre n'affirme pas ; un critère de **changement de décision** se teste directement avec des scénarios scriptés (§3.9).

**Alternatives considérées :**
- *Calculer l'EVSI en partie* : refusée, lourde et non calibrée.
- *Ne compter que les cartes vues* : refusée, le livre insiste sur les absences et les motifs de jeu.

**Ce qui ferait changer la décision :** une calibration (auto-jeu, renforcement) qui rendrait un EVSI chiffré fiable, ou un besoin d'afficher « valeur de cette information » au joueur.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| événement public (type) | carte jouée, combat pris ou refusé, passage, rune laissée ouverte, développement manqué, conquête refusée, mulligan (nombre de cartes changées, public), **révélation volontaire depuis la main** (Show Off), **désignation d'un objet en jeu** (Show Off sans révéler la main), **révélation par effet** |

## 5 bis. Deux ensembles qui bougent, et les types de révélation

**Deux ensembles, pas un.** (1) Les **hypothèses sur l'adversaire** (la plage de continuations, fiche 4.3) : chaque événement public la met à jour, par ajustement de plausibilité plus que par élimination. (2) **Nos options** (`A(S)`, puis `D(S)` au-dessus du seuil) : régénérées depuis l'état après chaque événement, puis réévaluées avec la plage mise à jour. Chemin : *événement public → plage mise à jour → options réévaluées → le meilleur choix change ou non*. La pioche de l'adversaire n'est pas observée (on voit le compte) ; notre propre pioche change nos options et les probabilités de pioche, pas la plage adverse.

**Types de révélation** (2026-10-22, d'après le règlement du dépôt : règles 425 *Reveal* et 832 *Show Off*, dans `src/Plugin/Riftbound/document/sections/`) :
1. **Révélation volontaire depuis la main** (mécanique *Show Off*) : le joueur montre une carte qualifiante pour obtenir la version renforcée d'un effet. L'information est **certaine** : la carte est en main jusqu'à ce qu'elle soit jouée. C'est une contrainte dure sur la couche des cartes, et elle rend plus plausibles les lignes qui l'emploient (sans les certifier).
2. **Désignation d'un objet en jeu** : le joueur peut remplir la condition avec un objet qualifiant déjà en jeu, sans montrer sa main. Il ne révèle rien de nouveau, mais **le choix est lui-même un événement** : choisir de montrer la main alors qu'on pouvait l'éviter, ou l'inverse, informe.
3. **Révélation par effet** (une carte montrée par un effet).
4. **Show Off non utilisé alors qu'il était possible** : un non-événement. Il se lit avec la fiche 4.5 (trois hypothèses : pas de carte qualifiante, préférence pour garder la main cachée, référence fausse).

Précisions du règlement : *révéler* (425.1) est présenter une carte à **tous** les joueurs depuis une zone dont l'information n'est pas accessible ; montrer volontairement une information privée à un joueur n'est **pas** une révélation et ne déclenche rien (425.2.b). *Show Off* est défini comme « révéler un objet de la main et/ou en désigner parmi les objets alliés en jeu » (832.1.c) ; l'ensemble peut mêler cartes en main et objets en jeu (832.1.c.3) ; la décision se prend à la finalisation de l'objet de chaîne (832.1.c.2). L'information publique du jeu (taille de la main, taille du deck, défausse, bannissement, aires de jeu, chaîne) est fixée par les règles 107-109.

Pour notre IA, utiliser Show Off depuis la main est une option dont le **coût est de l'information donnée** (fiche 4.7).

## 6. Ce que ça change au modèle

- **Confirme :** 3.3 ; non-événements (§3.7) ; unité = événement public.
- **Précise :** la liste des types d'événements est une entrée du service de croyance.
- **Nouveau :** « test de changement de décision » comme critère de revue.
- **Questions touchées :** Q7 (détail à la revue).

## 7. Suites

- Dictionnaire : « EVSI » (à compléter), « Observation » (terme du projet à décider).
- Catalogue : événement public (type).
- À tester sur : scénarios scriptés (même position, deux historiques d'observation, décision différente ou non).
