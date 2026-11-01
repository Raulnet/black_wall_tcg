# Étude du livre *The Mathematics of Winning Positions* — plan

*Établi le 2026-10-20, **clos le 2026-11-01** : les douze unités, les 45 fiches et les quatre notes sont validées, 40 des 42 questions sont tranchées (restent Q12 et Q17). Phase de **réflexion** : pas de code, pas de tâches. Ce dossier a préparé la suite **Guideline → Roadmap → Tasks** ; la guideline est écrite dans le dépôt, [`../guideline-ia-coach.md`](../guideline-ia-coach.md), et c'est elle que la roadmap et les tasks lisent. Il complète le document de réflexion `ia-coach-reflexion.md` (décisions et questions ouvertes, dans le Project « TCG-engine ») et contient le dictionnaire (`dictionnaire-termes.md`), construit au fil de l'étude.*

**Contenu du dossier**

| Fichier | Rôle |
|---|---|
| `README.md` | ce plan : règles, ordre, concepts à étudier, critères de sortie |
| `dictionnaire-termes.md` | vocabulaire (livre + projet), construit au fil de l'étude |
| `_modele-fiche.md` | modèle d'une fiche d'étude (décision, pourquoi, ce qui la renverserait) |
| `variables.md` | catalogue des variables isolées par l'étude ; point de départ du schéma du Playbook |
| `notes/` | Notes de conception hors fiches du livre (décisions issues de discussions) ; les quatre notes d'octobre sont **validées le 2026-11-01**, chacune avec sa section de relecture |
| `fiches/` | une fiche par concept, avec son index (`fiches/README.md`) |

Livre étudié : *The Mathematics of Winning Positions* (M. Ferreira, 2026). Copie de travail découpée : [`../books/mathematics-of-winning-positions/`](../books/mathematics-of-winning-positions/README.md) (le texte intégral y est ignoré par git ; l'index, le README et les scripts sont versionnés). Les numéros « unité » ci-dessous sont ceux de [`BOOK_INDEX.md`](../books/mathematics-of-winning-positions/document/BOOK_INDEX.md).

---

## 1. Règles de l'étude

1. **Une unité à la fois** (un chapitre, ou le cas d'Utrecht), dans son fichier d'unité. Une session = une unité.
2. **Une fiche par concept** (`_modele-fiche.md`), écrite **avec nos mots** (pas de recopie : le livre est protégé).
3. **On étudie pour décider, pas pour résumer.** Chaque fiche se termine par une **décision** — *validé*, *refusé*, *à tester*, *hors périmètre*, *reporté* — avec **son pourquoi**, les alternatives écartées et **ce qui la renverserait**.
4. **Le livre ne tranche rien pour nous.** Ses formules sont stylisées et non calibrées ; il dit lui-même que le profil de qualité est une **structure de revue après coup**, pas un calcul à faire pendant la partie (9.3). Tout concept est d'abord classé : *utile en partie*, *utile en revue*, ou *les deux*.
5. **Pour toute formule, le PDF fait foi** (extraction texte dégradée sur 21 pages, signalées dans l'index du livre).
6. **Une décision refusée reste écrite** avec ses raisons ; une décision se révise par une section datée, jamais en effaçant.
7. **Fin de chaque unité** : un bilan de 5 lignes — *ce que ça change au modèle, ce que ça confirme, ce que ça contredit* — et la mise à jour des questions ouvertes du document de réflexion.
8. **Le dictionnaire se construit au fil de l'étude** : chaque fiche crée ou met à jour la ligne de son terme, qu'il vienne du livre ou de nous (ex. *Bluff*).

## 2. Contenu d'une fiche

Voir `_modele-fiche.md`. En résumé : concept et source · idée en nos mots · question posée au moteur · classement (observable, Core/plugin, calcul/interprétation, partie/revue, ordinal/calibré, coach, dépendances) · **décision et pourquoi** · alternatives considérées · **condition de renversement** · ce que ça change au modèle · suites (dictionnaire, tests).

## 3. Ordre d'étude

Ordre du livre (les chapitres sont cumulatifs), avec une **priorité moteur** :

| Ordre | Unité | Priorité moteur | Pourquoi |
|---|---|---|---|
| 0 | `02` hypothèses et portée + `16` limites | cadrage | ce que le livre prétend et ne prétend pas, avant d'en tirer quoi que ce soit |
| 1 | `03` Ch. 1 États stratégiques | haute | définit l'objet que le moteur évalue (état ≠ plateau) |
| 2 | `04` Ch. 2 Optimisation | haute | « un deck = une fonction objectif » : touche le Playbook et le plan de jeu |
| 3 | `05` Ch. 3 Conversion de ressources | moyenne | valeur marginale, efficacité : candidats pour les termes de l'évaluateur |
| 4 | `06` Ch. 4 Information | **très haute** | conditionne l'étage information (PlayGame / AnalyseGame, cases) |
| 5 | `07` Ch. 5 Pression | **très haute** | espace de décision, tempo, menace : cœur de l'arbitrage (Q13) |
| 6 | `08` Ch. 6 Matchups | haute | rôles, matchup comme système : branches du Playbook |
| 7 | `09` Ch. 7 Modèles (dont 7.3) | haute | 7.3 est la partie formelle (grammaire, profondeur épistémique) ; point d'appui possible pour le **bluff** |
| 8 | `10` Ch. 8 Utilisation | moyenne | mauvaise victoire, checklist, revue |
| 9 | `11` Ch. 9 Revue pratique | **très haute** | gabarit de revue = forme possible de la sortie coach |
| 10 | `12` + `13` Cas d'Utrecht et decks | banc d'essai | position réelle pour confronter ce qu'on a retenu |
| 11 | `14` Glossaire, `15` Fiche de revue, 9.15 matrice | contrôle | vérifier qu'aucun terme n'a été oublié |

*Variante possible :* avancer le chapitre 4 juste après le cadrage, car il décide de l'étage information, qui est indépendant du reste.

## 4. Concepts à étudier, section par section

Les concepts viennent des titres et du texte des sections ; la colonne « Question pour le moteur » est ce que l'étude doit trancher, pas une réponse. *Q n* renvoie aux questions ouvertes du document de réflexion.

### Cadrage — `02`, `16`
| Concept | Question pour le moteur |
|---|---|
| Valeur comparative, non calibrée ; dépendance au modèle du joueur | Notre évaluateur est-il **ordinal** ? (Q4) |
| Notation `V_D(S)` : action, réponse adverse, information cachée, transition | Quelles de ces dimensions le contrat Core doit-il rendre explicites ? |
| Limites : pas de calibration, contrefactuels dépendants du modèle, composantes qui se recouvrent | Qu'est-ce qu'on s'interdit de promettre au joueur ? |

### Ch. 1 — États stratégiques (`03`)
| § | Concept | Question pour le moteur |
|---|---|---|
| 1.1 | Le plateau n'est pas la partie | Que contient l'état évalué au-delà de l'état de jeu visible ? |
| 1.2 | État stratégique (visible **et** caché) | Où vit-il : état de jeu, vue, ou état de croyance de l'IA ? |
| 1.3 | Un coup n'a pas de valeur hors de l'état qu'il crée | L'unité évaluée est-elle le coup ou l'état d'arrivée ? |

### Ch. 2 — Optimisation (`04`)
| § | Concept | Question pour le moteur |
|---|---|---|
| 2.1 | Chaque deck résout un problème différent (objectif propre à l'archétype) | Où loger l'objectif d'un deck : Deck Knowledge, Playbook, plugin ? (Q3, Q5) |
| 2.2 | Décisions locales, plans globaux (valeur d'un tour = séquence) | Lien avec « plan de jeu » et « Early / Mid / Late » (Q6) |

### Ch. 3 — Conversion de ressources (`05`)
| § | Concept | Question pour le moteur |
|---|---|---|
| 3.1 | Ressources = potentiel | Quelles ressources sont universelles, lesquelles propres à Riftbound (runes) ? |
| 3.2 | Conversion (le deck comme moteur de conversion) | Candidat de terme nommé de l'évaluateur ? (Q2) |
| 3.3 | Efficacité de conversion | Mesurable sans calibration ? Seulement ordinal ? |
| 3.4 | Avantage réalisé / non réalisé | Utile au coach pour expliquer un « bon coup sans gain visible » ? |

### Ch. 4 — Information (`06`) — priorité
| § | Concept | Question pour le moteur |
|---|---|---|
| 4.1 | L'information réduit l'incertitude | Quelles observations publiques comptent, et lesquelles sont à exclure ? |
| 4.2 | Lire des plans, pas des cartes | Cohérent avec « l'IA ne voit pas la main » : inférer sans contenu |
| 4.3 | Plage de continuations | Représentation : liste de lignes ? distribution ? (Q5, Q12) |
| 4.4 | Inférence ancrée au plan, déviation forcée | Besoin d'une « ligne normale » par deck : donnée compilée ? (Q3) |
| 4.5 | Problème de la référence (qu'aurait-il fait de toute façon ?) | Comment encoder la ligne de base sans la coder en dur ? |
| 4.6 | Asymétrie de l'inférence (ne pas agir = faible indice ; agir à la place du développement = fort) | Règle de mise à jour de la croyance ; test d'invariance ; **ce qu'un bluff peut exploiter** |
| 4.7 | Chaînes de combat, coûts d'engagement | Propre à Riftbound ? Profondeur de simulation nécessaire |
| (formules) | Bayes, valeur de l'information, entropie, rapport de vraisemblance | Calcul en partie ou seulement en revue ? Cases « calcul » |

### Ch. 5 — Pression (`07`) — priorité
| § | Concept | Question pour le moteur |
|---|---|---|
| 5.1 | Espace de décision, seuil de pertinence, pression = choix retirés | Candidat (b) de la Q13 ; comment définir le seuil sans calibration ? (Q4) |
| 5.2 | Initiative (qui pose les questions) | Terme universel (Core) ou notion dérivée ? |
| 5.3 | Tempo, tempo de points, leverage | Tempo de points = **plugin Riftbound** (points par paliers de 2) ; tempo général = Core ? |
| 5.4 | Qualité de menace (relative à l'objectif du deck), pièges du premier entrant | Évaluation « pire cas sur les branches adverses » : coût de calcul ? |

### Ch. 6 — Matchups (`08`)
| § | Concept | Question pour le moteur |
|---|---|---|
| 6.1 | Rôles créés, pas assignés (propriété de la position) | Rôle dynamique vs « trait de comportement » de l'IA |
| 6.2 | Matchup comme systèmes concurrents | Matchup = légende + liste : que faut-il précalculer ? |
| 6.3 | Moteurs de conquête, force remplaçable | Archétype propre à Riftbound : exemple, pas contrat |
| 6.4 | Familles de séquences récurrentes | Matière première du **Playbook** ? (Q3) |

### Ch. 7 — Construire de meilleurs modèles (`09`)
| § | Concept | Question pour le moteur |
|---|---|---|
| 7.1–7.2 | L'expérience ne suffit pas ; reconnaître des motifs | Modèle de l'apprenant, introduction progressive des termes (Q11) |
| 7.3 | Le jeu comme conversation : grammaire stratégique, modèle `M=(O,R,Γ)`, grammaire de matchup partagée, retard d'interprétation, profondeur épistémique et règle d'arrêt | Cadre pour **bluff** et **émulation de comportement** ; jusqu'où l'IA doit-elle raisonner sur ce que l'adversaire croit ? |

### Ch. 8 — Utilisation (`10`)
| § | Concept | Question pour le moteur |
|---|---|---|
| 8.1 | Checklist stratégique | Forme possible de l'affichage niveau 1-2 ? |
| 8.2 | Mauvaise victoire, seuils de score | Test de continuation ; le coach juge-t-il le résultat ou la décision ? |
| 8.3–8.4 | Décision travaillée, matchup travaillé | Cas de démonstration pour les tests |
| 8.5 | Revue : premier tour où l'avenir se rétrécit | Choix du moment à proposer dans le snapshot |

### Ch. 9 — Revue pratique (`11`) — priorité
| § | Concept | Question pour le moteur |
|---|---|---|
| 9.1–9.2 | Boucle de revue ; **distribution** de futurs, pas meilleur futur | Forme de la sortie du calcul : valeur seule ou distribution ? |
| 9.3–9.5 | Profil de qualité stratégique : composantes, pas de score agrégé, forme du profil | Candidat (c) de la Q13 ; gabarit de sortie coach |
| 9.6–9.8 | Objectif par deck, conversion, information (rappels formels) | Cohérence avec ch. 2-4 ; rien de nouveau à trancher ? |
| 9.9–9.11 | Pression, dégât au plan, mauvaise victoire, communication des ressources | Termes nommés décomposables de l'évaluateur (Q2) ; la communication des ressources est un point de contact avec le **bluff** |
| 9.12 | Rôles dynamiques, poids sensibles à l'archétype | Les poids bougent avec le contexte : lien avec le Playbook |
| 9.13–9.16 | Synthèse, **protocole de test**, matrice de référence, compression | Protocole de test = base de notre jeu de non-régression |

### Cas d'Utrecht et decks (`12`, `13`) — banc d'essai
| Élément | Question pour le moteur |
|---|---|
| Priorité à l'état terminal (portes avant comparaison des futurs) | Candidat (a) de la Q13 : arbitrage étagé |
| Profil de qualité et verdicts conditionnels sur une vraie position | La sortie coach attendue est-elle de cette forme ? |
| Les deux listes et la position | Premier **jeu de test** : position figée → verdict attendu → condition de renversement |

## 5. Critères de sortie vers la Guideline

On passe à la guideline quand, pour chaque point, une décision est écrite (même « hors périmètre ») :

1. **Information** : cases, préréglages, test d'invariance — à valider contre le chapitre 4.
2. **Termes de l'évaluateur** : liste des termes retenus, chacun classé Core / plugin, calcul / interprétation, partie / revue (Q2).
3. **Échelle** : ordinale ou calibrée (Q4).
4. **Arbitrage** : mécanisme retenu parmi (a) portes étagées, (b) choix dans l'espace des coups significatifs, (c) verdict qualitatif — ou combinaison (Q13).
5. **Plan / Playbook / phase** : définition de la phase (Q6), nature du Playbook (Q3).
6. **Sortie coach** : gabarit de revue retenu, niveaux d'affichage 1-2-3.
7. **Jeu de test** : au moins une position (Utrecht) avec verdict attendu.
8. **Dictionnaire** : chaque terme retenu a une entrée validée (définition, source, évaluation, portée Core / plugin) ; c'est le vocabulaire de la guideline.

## 6. Pièges

- **Prendre un exemple chiffré pour une spécification** (les nôtres comme ceux du livre).
- **Confondre revue et calcul en partie** : le livre place le profil dans la revue ; ne pas l'importer tel quel dans la boucle de décision de l'IA.
- **Faire dire au livre ce qu'il ne dit pas** (ex. un découpage Early / Mid / Late qu'il n'a pas ; un « bluff » défini comme tel).
- **Doubler les concepts** : plusieurs composantes du livre se recouvrent ; ne pas les additionner sans réflexion.
- **Oublier la lecture débutant** : un terme n'entre dans le parcours coach que s'il a une formulation simple et un exemple.

## 7. Le dictionnaire : construit au fil de l'étude

Fichier : [`dictionnaire-termes.md`](dictionnaire-termes.md).

- **Il n'est pas écrit d'avance.** Le squelette liste les termes du glossaire du livre avec leur source et une définition **provisoire** ; aucune ligne n'est validée tant que sa fiche n'est pas faite.
- **Une fiche concept = une ligne du dictionnaire** : définition en nos mots, source (unité, section, page), évaluation selon le livre, évaluation dans notre moteur, statut.
- **Nos propres termes y entrent au même titre** que ceux du livre, avec leur origine. Exemples déjà identifiés : *Bluff*, *Émulation de comportement*, *Échelle de calcul*, *Plan de jeu*, *Playbook*, *Trait adverse*. Un terme que le livre ne définit pas reste sans « source livre » : c'est une information utile, pas un manque.
- **Un terme que le livre n'a pas** (ex. *bluff*) est confronté aux concepts voisins du livre pour décider s'il s'y rattache ou s'il est hors livre.
- **Fin d'unité** : relire les lignes touchées, passer en `V` celles que la fiche a tranchées, créer celles que l'unité a fait apparaître.
