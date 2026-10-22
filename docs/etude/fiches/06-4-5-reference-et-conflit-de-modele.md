# Problème de la référence et conflit de modèle — fiche d'étude

| | |
|---|---|
| **Concept** | Problème de la référence ; action peu informative / déviation très informative ; conflit de modèle ; mesure de l'information `I(a)` |
| **Source** | Unité `06`, §4.5 p. 39-41 — [`06-chapter-4-information.md`](../../books/mathematics-of-winning-positions/document/sections/06-chapter-4-information.md) |
| **Date / auteur** | 2026-10-21 — brouillon Claude, à valider par Raulnet ; **validée le 2026-10-22** |
| **Décision** | **validée (2026-10-22) : classes d'écart à la référence et trois hypothèses concurrentes conservées** |

## 1. L'idée

Toutes les actions n'informent pas autant : ce que le deck devait faire de toute façon dit peu. Une **action peu informative** apparaît dans beaucoup de mains ; une **déviation très informative** remplace le développement naturel, refuse un combat profitable, protège une unité sacrifiable, etc. Il faut donc une **référence** : que ferait ce deck normalement ? Quand l'adversaire ne prend pas la ligne attendue, trois explications restent : la **branche n'était pas disponible**, il utilise un **autre modèle**, ou **notre référence était fausse**. Le livre propose quatre questions de diagnostic et recommande de garder l'inférence **provisoire** jusqu'à ce que des actions ultérieures départagent les explications. L'information d'une action se mesure par la distance entre la croyance avant et après (distance en variation totale). Le texte des formules est dégradé ; le PDF fait foi.

**Schéma de référence** : les explications à départager quand l'adversaire sort de la ligne attendue (source Mermaid : `../schemas/information-chapitre-4.md`).

![Un écart : les explications à départager](06-4-5-schema-ecart-hypotheses.png)

## 2. La question qu'il pose pour le moteur

Comment encoder la référence sans la coder en dur ? Comment la croyance se met-elle à jour sans table de vraisemblances calibrée ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | l'événement : oui ; son écart à la référence : dérivé |
| Portée | plugin |
| Nature | décision (mise à jour de croyance) et interprétation |
| Moment | partie (incrémental) et revue |
| Échelle | classes qualitatives |
| Coach | niveau 2 : « cette action était normale pour lui » / « elle sortait de sa ligne » |
| Dépendances | 4.3, 4.4, 4.6 ; non-événements (§3.7) |

## 4. Décision et pourquoi

**Décision validée (2026-10-22) :**
1. Tout événement public est classé **par rapport à la ligne normale** de son auteur : *conforme* / *remplace la ligne* / *refuse une ligne profitable* (et, pour un passage, *évitée*).
2. Cette classe pilote le **poids de l'évidence** (conforme : faible ; remplace ou refuse : fort). Pas de table de vraisemblances chiffrée en première version.
3. Une déviation ouvre **trois hypothèses concurrentes conservées** dans la Connaissance (provisoires) : *branche indisponible* ; *autre modèle de l'adversaire* ; *référence fausse*. Elles se révisent aux événements suivants.
4. **Lien avec les non-événements (§3.7)** : « capacité de réaction » = hypothèse « branche indisponible ». Les deux autres s'ajoutent. Le bluff ajoute une quatrième lecture propre : l'adversaire a pris en compte **ce que nous représentons** (voir 4.7).
5. La **mesure d'information** `I(a)` est une **classe** (peu / assez / beaucoup de changement de croyance), utilisée par le coach et par les tests.

**Pourquoi :**
- Évite de sur-mettre-à-jour sur un choix étrange et de rejeter une information utile en le traitant comme une erreur.
- Une classe se teste sans calibration, avec deux scénarios scriptés.

**Alternatives considérées :**
- *Table `P(O|L)` chiffrée* : refusée en première version ; envisageable si des parties réelles permettent de l'estimer.
- *Écrire la référence en dur* : refusée, elle est de la donnée (4.4).

**Ce qui ferait changer la décision :** des journaux de parties assez nombreux pour estimer les vraisemblances.

## 5. Variables isolées

| Variable | Notes |
|---|---|
| classe d'écart à la référence | conforme / remplace / refuse / évitée ; dérivée |
| hypothèses concurrentes d'un écart | indisponible / autre modèle / référence fausse ; inféré, provisoire |
| mesure de changement de croyance | classe ; dérivée |

## 5 bis. Exemple : *Show Off* (règle 832 du règlement du dépôt, 2026-10-22)

La mécanique est optionnelle ; la version renforcée de l'effet est la ligne que choisirait un joueur qui le peut. **Ne pas l'utiliser alors qu'une carte qualifiante pourrait exister** est donc une déviation (classe *refuse*) à lire avec les trois hypothèses : pas de carte qualifiante en main (branche indisponible), préférence pour garder la main cachée (autre modèle), ou référence fausse. Utiliser Show Off depuis la main est au contraire une information **certaine** sur une carte, mais le **choix** de la montrer plutôt que de désigner un objet en jeu garde aussi un sens (voir fiche 4.1).

## 6. Ce que ça change au modèle

- **Précise la note 2.2 du Snapshot de l'IA :** la lecture d'un non-événement n'est pas binaire (« a cru » / « ne pouvait pas »), elle passe par trois hypothèses.
- **Nouveau :** les hypothèses concurrentes font partie de la Connaissance.
- **Touche Q8** (cause d'un désaccord) : les trois hypothèses recoupent « information cachée / autre modèle / référence fausse ».

## 7. Suites

- Dictionnaire : « Action peu informative », « Déviation très informative », « Conflit de modèle », « Hypothèse concurrente ».
- À tester sur : scénarios scriptés (même action, tour conforme puis tour où elle remplace la ligne).
