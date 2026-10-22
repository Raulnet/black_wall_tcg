# Catalogue des variables — ce dont le Playbook a besoin

*Établi le 2026-10-21. Phase de **réflexion**. Ce catalogue se remplit **au fil des fiches** : chaque fiche y reporte les grandeurs qu'elle isole (section 5 du modèle). Il est le **point de départ du schéma du Playbook** (JSON interprété par un service dédié, `PlaybookHandler`) : on ne définit pas le schéma avant de savoir de quelles variables il a besoin.*

## Différence avec le dictionnaire

| | Dictionnaire (`dictionnaire-termes.md`) | Variables (ce fichier) |
|---|---|---|
| Contient | des **concepts** et leur définition (pression, tempo, inévitabilité…) | des **grandeurs** utilisables dans une condition ou un calcul (score, nombre de cartes en main adverse, tempo de points…) |
| Question | « que veut dire ce terme, et comment l'évalue-t-on ? » | « que faut-il connaître, d'où ça vient, et où ça sert ? » |
| Lien | un terme peut s'appuyer sur plusieurs variables ; une variable peut servir plusieurs termes | |

## Règles

1. **Une variable = une grandeur nommée**, avec son type et son origine. Un concept purement qualitatif n'en produit pas : le dire dans la fiche.
2. **L'origine décide de l'accès.** Une variable dont l'origine est « état complet » n'existe que pour l'analyse, **jamais** dans une condition de Playbook utilisée en partie (décision 3.3 : l'IA ne voit pas la main adverse).
3. Chaque variable déclare la **case d'information** qui la rend lisible. Idée à confirmer : le Playbook est alors **validé à la compilation** — un Playbook qui utilise une variable au-dessus du niveau d'information autorisé est refusé avec un motif nommé.
4. **Dérivée ou observée** : une variable observée vient de l'état de jeu ; une variable dérivée est calculée par un service (évaluateur, croyance). Les dérivées dépendent de l'échelle ordinale (fiche `02-9-valeur-comparative`) : leur valeur n'a de sens qu'avec son contexte d'évaluation.
5. Une variable propre à Riftbound est marquée *plugin* ; une variable qui survit à un changement de jeu est candidate au *Core*.
6. Les variables du livre sont **citées par leur source**, pas recopiées ; les variables du projet n'ont pas de source livre (c'est une information).

## Colonnes

| Colonne | Contenu |
|---|---|
| Variable | nom stable (identifiant du schéma plus tard) |
| Définition | une phrase, en nos mots |
| Type | booléen · entier · ordinal · catégoriel · ensemble |
| Origine | public · main du joueur · inféré (croyance) · état complet (analyse seulement) · deck (connaissance) · contexte (phase, matchup, trait) |
| Case d'information | celle qui la rend lisible (decklist adverse, comptage, N dernières cartes du trash…) |
| Observée / dérivée | si dérivée : par quel service |
| Rôle dans le Playbook | **condition** (quand) · **paramètre d'action** (quoi) · **poids** (combien) · aucun |
| Échelle native | plage de l'indicateur et ce que veulent dire ses bornes (ex. score 0-8, tempo de points 0-4, jugement 0-5) |
| Ancrage | ce que signifient les repères de l'échelle (bandes sémantiques, positions de référence) |
| Portée | Core · plugin (candidat Core) · à décider |
| Source | unité / section du livre, ou « projet » |
| Fiche | lien vers la fiche qui l'a isolée |

## Variables

*Aucune variable **validée** pour l'instant. Les lignes ci-dessous sont des **candidates** issues de la discussion du 2026-10-21 (alignement avec le jeu en cours) ; elles seront confirmées ou écartées par les fiches des chapitres 4, 5 et 9.*

| Variable | Définition | Type | Origine | Case | Obs./dér. | Échelle native | Rôle Playbook | Portée | Source | Fiche |
|---|---|---|---|---|---|---|---|---|---|---|
| *(candidate)* portefeuille de plans | les plans retenus pour la partie avec leur rôle (A, B, C, repli) | catégoriel | contexte (état de l'IA) | — | dérivée | — | condition | plugin (candidat Core) | projet | à créer |
| *(candidate)* rôle et viabilité d'un plan | place du plan dans le portefeuille ; viable / menacé / endommagé / caduc | catégoriel | contexte (état de l'IA) | — | dérivée | — | condition | plugin | note 2026-10-21 | à créer |
| *(candidate)* statut d'un jeu | actif / suspendu / abandonné / terminé, avec condition de reprise ou motif | catégoriel | contexte (état de l'IA) | — | dérivée | — | condition | plugin | note 2026-10-21 | à créer |
| *(candidate)* jeu actif | le « play » du Playbook en cours de déroulement | catégoriel | contexte (état de l'IA) | — | dérivée | — | condition | plugin | projet | à créer |
| *(candidate)* étape courante | où on en est dans la séquence du jeu actif | ordinal | contexte (état de l'IA) | — | dérivée | 0..n étapes | condition | plugin | projet | à créer |
| *(candidate)* préconditions satisfaites | quelles préconditions de l'étape suivante sont remplies | ensemble | état de jeu + contexte | selon la précondition | dérivée | — | condition | plugin | projet | à créer |
| *(candidate)* alignement d'une option | l'option fait-elle avancer ou rend-elle possible l'étape courante ? composante **séparée**, pas un coefficient | ordinal | dérivée de l'évaluation | — | dérivée (évaluateur) | à ancrer (0-5 ?) | condition | plugin (candidat Core) | unité `11` §9.3 p. 89 (composante *alignement*) | à créer |
| *(candidate)* pertinence d'une option | valeur absolue d'une option, comparée au seuil | ordinal | dérivée de l'évaluation | — | dérivée (évaluateur) | à ancrer (bandes) | poids / seuil | plugin (candidat Core) | unité `07` §5.1 p. 49 | `02-9-valeur-comparative` |
| *(candidate)* ligne prévue à court terme | séquence que l'IA compte jouer et réactions adverses jugées plausibles ; permet de distinguer surprise et réaction attendue | liste | contexte (état de l'IA) | — | dérivée | — | condition | plugin | note 2026-10-21 | à créer |
| *(candidate)* couche de bluff (statut, confiance) | ce que la séquence doit faire croire ; statut : en cours / probablement efficace / démasqué ; confiance mise à jour par les non-réactions | catégoriel + ordinal | contexte (état de l'IA) | — | dérivée | à ancrer | condition | plugin | note 2026-10-21, chapitre 4 | à créer |
| *(candidate)* croyance de second ordre | ce que l'IA croit que l'adversaire croit (profondeur épistémique) | distribution / plage | inféré (croyance) | selon la case | dérivée | — | condition | plugin | unité `09` §7.3 | à créer |
| *(candidate)* capacité de réaction adverse | l'adversaire avait-il, selon la croyance, les moyens de réagir ? **Calcul à la mise à jour**, non stocké | booléen / ordinal | inféré (croyance) | decklist adverse, comptage | dérivée | — | condition | plugin | note 2026-10-21 | à créer |
| *(candidate)* indice d'événement | lien d'un état de l'IA vers l'historique du jeu | entier | état de jeu | — | observée | — | — | Core (candidat) | note 2026-10-21 | à créer |
| *(candidate)* marqueur de contexte non anticipé | indicateur posé sur l'état de l'IA : aucune option alignée au-dessus du seuil, réaction hors plage, aucun Play applicable ; sans calcul | booléen + motif | contexte (état de l'IA) | — | dérivée | — | — | plugin | note 2026-10-21 (découverte) | à créer |
| *(candidate)* légende (propre / adverse) | légende du deck ; l'adverse est publique (à confirmer au règlement) et donne un a priori sur ses plans | catégoriel | public | aucune | observée | — | condition | plugin | note 2026-10-21 | à créer |
| *(candidate)* portée d'un Play | commun / dédié (légende ou deck) | catégoriel | deck (connaissance) | — | observée | — | condition | plugin | note 2026-10-21 | à créer |
| *(candidate)* référence de Play (identifiant, version) | lien d'un Playbook ou d'un portefeuille vers un Play épinglé par version | identifiant | deck (connaissance) | — | observée | — | — | plugin | note 2026-10-21 | à créer |
| *(ch. 4)* événement public (type) | carte jouée, combat pris ou refusé, passage, rune laissée ouverte, développement manqué, conquête refusée, mulligan (nombre de cartes changées, public), révélation volontaire depuis la main (Show Off), désignation d'un objet en jeu, révélation par effet | catégoriel | public | aucune | observée | — | condition | plugin | unité `06` §4.1 | `06-4-1-valeur-information` |
| *(ch. 4)* plage de continuations | ensemble de lignes (Plays adverses) avec plausibilité relative | ensemble pondéré | inféré (croyance) | decklist adverse (niveau 2) | dérivée | classes de plausibilité | condition | plugin (candidat Core) | unité `06` §4.3 p. 35-36 | `06-4-3-plage-de-continuations` |
| *(ch. 4)* seuil d'inclusion ε | plausibilité minimale pour qu'une ligne reste dans la plage ; distinct de θ | ordinal | deck / connaissance | — | observée (paramètre) | échelle de plausibilité | seuil | plugin | unité `06` §4.3 | `06-4-3-plage-de-continuations` |
| *(ch. 4)* ligne normale | séquence propre d'un plan ou d'un Play, avec ses tours clés | séquence | deck (connaissance) | — | observée (donnée) | — | condition | plugin | unité `06` §4.4 p. 37 | `06-4-4-ligne-normale-et-degat` |
| *(ch. 4)* dégât au plan | perte de cohérence imposée à une ligne normale (nul / léger / fort en partie ; écart de valeur en analyse) | ordinal | dérivée de l'évaluation | — | dérivée | classes ; écart de valeur en analyse | condition | plugin | unité `06` §4.4 p. 38 | `06-4-4-ligne-normale-et-degat` |
| *(ch. 4)* classe d'écart à la référence | conforme / remplace la ligne / refuse une ligne profitable / évitée | catégoriel | dérivée de l'événement et de la ligne normale | — | dérivée | — | condition | plugin | unité `06` §4.5 p. 39 | `06-4-5-reference-et-conflit-de-modele` |
| *(ch. 4)* hypothèses concurrentes d'un écart | indisponible / autre modèle / référence fausse, provisoires | ensemble pondéré | inféré (croyance) | — | dérivée | classes | condition | plugin | unité `06` §4.5 p. 40 | `06-4-5-reference-et-conflit-de-modele` |
| *(ch. 4)* force d'évidence d'un événement | renforce ou affaiblit une ligne, faible ou forte | ordinal signé | dérivée | — | dérivée | classes signées | condition | plugin | unité `06` §4.6 p. 42-43 | `06-4-6-asymetrie-inference` |
| *(ch. 4)* largeur de la plage | étroite / large (analogue de l'entropie) | ordinal | dérivée | — | dérivée | classes | condition | plugin | unité `06` §4.6 p. 44 | `06-4-6-asymetrie-inference` |
| *(ch. 4)* Chain du règlement en cours | la Chain existe ou non (état fermé ou ouvert, règle 331) ; zone publique | booléen | public | aucune | observée | — | condition | plugin | règles 328-340 | `06-4-7-sequences-et-couts` |
| *(ch. 4)* engagement en cours et coût de sortie | suite d'engagements d'un joueur dans un combat (séquence de combat, « chaîne de combat » dans le livre) et coût d'en sortir ; distinct de la Chain du règlement | état + vecteur | état de jeu + dérivée | — | observée / dérivée | vecteur par dimension | condition | plugin | unité `06` §4.7 p. 45 | `06-4-7-sequences-et-couts` |
| *(ch. 4)* coût de séquence | vecteur par dimension (runes, cartes, tempo, flexibilité, engagement, développement perdu) | vecteur | dérivée | — | dérivée | échelles natives par dimension | condition | plugin | unité `06` §4.7 p. 45-46 | `06-4-7-sequences-et-couts` |
| *(ch. 4)* coût d'information d'une option | ce que l'option apprend à l'adversaire (par exemple révéler une carte de la main) ; dimension du coût | ordinal | dérivée | — | dérivée | classes | condition | plugin | fiche `06-4-7`, règle *Show Off* (Radiance) | `06-4-7-sequences-et-couts` |
| *(ch. 4)* plage représentée | ce que l'adversaire peut croire que nous représentons ; second ordre | ensemble pondéré | inféré (croyance) | — | dérivée | classes | condition | plugin | unité `06` §4.7 p. 47 | `06-4-7-sequences-et-couts` |

## De ce catalogue au schéma

1. Lister les variables au fil de l'étude (ce fichier).
2. À la sortie de l'étude : les regrouper par **rôle** (conditions, paramètres, poids) et par **origine** (accès).
3. Dériver du regroupement : le vocabulaire fermé du Playbook, les types de condition, la forme d'une entrée (plan, branche de matchup, condition) — questions encore ouvertes en §3.6 du document de réflexion.
4. Seulement alors : écrire le schéma JSON et la liste des refus nommés du `PlaybookHandler`.
| *(ch. 5)* Victory Score du mode | points à atteindre pour gagner (8 par défaut en Duel) ; dépend du mode ou d'effets | entier | public (règles) | aucune | observée | — | paramètre | plugin | règles 194.3, 485.3, 487.3 | `07-5-3-tempo-et-tempo-de-points` |
| *(ch. 5)* nombre de champs de bataille du mode | 2 en Duel, 3 à trois joueurs ; fixe le palier de score | entier | public (règles) | aucune | observée | — | paramètre | plugin | règles 485.4, 487.4, 489.4 | `07-5-3-tempo-et-tempo-de-points` |
| *(ch. 5)* ensemble des actions possibles A(S) | actions légales générées par le plugin depuis le règlement | ensemble | dérivée des règles | — | dérivée | — | condition | plugin | unité `07` §5.1 p. 49 | `07-5-1-espace-de-decision` |
| *(ch. 5)* seuil de pertinence θ | frontière de bande sur l'échelle de pertinence ; donnée du deck, constante en première version | ordinal | deck (Playbook) | — | observée (paramètre) | bande de pertinence | seuil | plugin | unité `07` §5.1 p. 49 | `07-5-1-espace-de-decision` |
| *(ch. 5)* espace de décision D(S) et sa taille | options au-dessus de θ ; taille = indicateur ; vide = situation critique, 1 = tour forcé | ensemble / entier | dérivée de l'évaluation | — | dérivée | nombre d'options | condition | plugin | unité `07` §5.1 p. 49-50 | `07-5-1-espace-de-decision` |
| *(ch. 5)* pression exercée ou subie | restriction de l'espace adverse par une option ; classe nulle / légère / forte / contraignante | ordinal | dérivée | — | dérivée | classes | condition | plugin | unité `07` §5.2 p. 51 | `07-5-2-pression-et-initiative` |
| *(ch. 5)* avantage d'espace de décision et initiative | moi / égal / adversaire ; l'initiative en est dérivée | catégoriel | dérivée | — | dérivée | classes | condition | plugin | unité `07` §5.2 p. 50-51 | `07-5-2-pression-et-initiative` |
| *(ch. 5)* rétrécissement daté | série de \|D\| sur les états du Snapshot de l'IA ; revue seulement | série | dérivée (revue) | — | dérivée | nombre d'options | — | plugin | unité `07` §5.1 p. 50 (tour forcé) | `07-5-2-pression-et-initiative` |
| *(ch. 5)* paliers restants N(s) et tempo de points PT | `N(s) = ⌈(Victory − s) / k⌉` ; `PT = N(adv) − N(toi)` | entier | dérivée | — | dérivée | paliers | condition | plugin | unité `07` §5.3 p. 54 | `07-5-3-tempo-et-tempo-de-points` |
| *(ch. 5)* tempo d'une option | tours imposés à l'adversaire moins tours payés ; classe gagne / neutre / perd un tour | ordinal | dérivée | — | dérivée | tours | condition | plugin | unité `07` §5.3 p. 53 | `07-5-3-tempo-et-tempo-de-points` |
| *(candidate, ch. 5)* horloge de score exacte | tours minimaux pour gagner sans contestation, règle du dernier point comprise | entier | dérivée | — | dérivée | tours | condition | plugin | règle 473.1.b | `07-5-3-tempo-et-tempo-de-points` |
| *(ch. 5)* exposition d'une option à la réponse attendue | l'option offre ou non une cible à la réponse craint (levier) | ordinal | dérivée | — | dérivée | classes | condition | plugin | unité `07` §5.3 p. 54 | `07-5-3-tempo-et-tempo-de-points` |
| *(ch. 5)* qualité d'une menace | pire cas sur la plage adverse comparé au coût ; réelle / douteuse / illusoire | ordinal | dérivée | — | dérivée | classes | condition | plugin | unité `07` §5.4 p. 55 | `07-5-4-qualite-de-menace-et-premier-entrant` |
| *(ch. 5)* risque du premier entrant | classe sur une option : sûr / risqué / piège | ordinal | dérivée | — | dérivée | classes | condition | plugin | unité `07` §5.4 p. 56 | `07-5-4-qualite-de-menace-et-premier-entrant` |
| *(candidate, ch. 5)* règle de fin de temps du mode | victoire à l'écart de 2 points si le temps imparti est atteint ; présence, seuil d'écart et temps restant | catégoriel + entier | public (règles de tournoi, information de Raulnet) | aucune | observée | points / durée | condition | plugin | information de Raulnet 2026-10-22 | `07-5-3-tempo-et-tempo-de-points` |
| *(candidate, ch. 5)* rigidité du plan | facilité de bascule entre plans propre au deck : un deck simple garde sa ligne, un deck flexible peut osciller ; frein à l'oscillation (Q18) | ordinal | deck (Playbook) | — | observée (paramètre) | classes (à définir) | poids / condition | plugin | proposition de Raulnet 2026-10-22 | `07-bilan` (Q18) |
| *(ch. 5)* famille d'effet, cadence et côté d'une action | classement mécanique issu de l'AST (`card_capability`) : removal, draw, ramp, protect…, one_shot / repeatable / recurring / static, mes permanents ou les siens ; sert à regrouper les actions hors Play | catégoriel | dérivée (AST) | aucune | dérivée | — | condition | plugin | document du Project `recherche-de-cartes-par-fonctionnement` | `07-bilan` (Q26) |
| *(candidate, ch. 5)* revenu de runes attendu au prochain tour | 2 runes canalisées + sources de ramp dont la condition est remplie sur le plateau public (déclencheur, forme, durabilité, condition) ; sert au retard de reconstruction | entier | dérivée (public) | aucune | dérivée | runes par tour | condition | plugin | exemples de Raulnet 2026-10-22 (OGN-137, RADS-086, UNL-049, OGN-081) | `07-bilan` (Q27) |
| *(ch. 6)* posture | pousser / tenir / indécis, résultat d'une évaluation d'état (le « rôle dynamique » du livre) | catégoriel | dérivée | — | dérivée | classes | condition | plugin | unité `08` §6.1 p. 59 | `08-6-1-postures-et-inevitabilite` |
| *(ch. 6)* inévitabilité | le temps me favorise / neutre / le favorise ; contrefactuel en revue | ordinal | dérivée | — | dérivée | classes | condition | plugin | unité `08` §6.1 p. 60 | `08-6-1-postures-et-inevitabilite` |
| *(ch. 6)* indice d'état → posture | table de conditions du Playbook (devant et reprises propres : tenir ; derrière et leur moteur progresse : pousser…) | table | deck (Playbook) | — | observée (donnée) | — | condition | plugin | unité `08` p. 66 | `08-6-1-postures-et-inevitabilite` |
| *(ch. 6)* relation d'efficacité entre deux lignes | plus efficace / comparable / moins efficace / non comparable, par dominance sur le vecteur de coût | catégoriel | dérivée | — | dérivée | classes | condition | plugin | unité `08` §6.2 p. 61 | `08-6-2-efficacite-de-sequence` |
| *(ch. 6)* puissance remplaçable (carte) | propriété de l'index général : création répétable de puissance peu chère | booléen / classe | dérivée de l'AST | — | dérivée (build) | — | condition | plugin | unité `08` §6.3 p. 62 | `08-6-3-moteurs-de-conquete-et-puissance-remplacable` |
| *(ch. 6)* surengagement | puissance engagée sur un champ de bataille contre puissance conservée en base ; légère / nette | ordinal | dérivée (public) | — | dérivée | classes | condition | plugin | unité `08` §6.3 p. 63 | `08-6-3-moteurs-de-conquete-et-puissance-remplacable` |
| *(ch. 6)* coût d'interaction d'un champ de bataille | ce que l'adversaire paie pour le prendre, conséquences déclenchées comprises | vecteur | dérivée | — | dérivée | vecteur | condition | plugin | unité `08` §6.3 p. 63 | `08-6-3-moteurs-de-conquete-et-puissance-remplacable` |
| *(ch. 6)* famille de séquence et classe de réponse | pression précoce / premier entrant / avance et reprise ; réponse propre / gênée / punitive | catégoriel | deck (connaissance) | — | observée (donnée) | — | condition | plugin | unité `08` §6.4 p. 65 | `08-6-4-sequences-recurrentes-et-reponses` |
