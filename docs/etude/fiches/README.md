# Fiches d'étude

Une fiche par **concept** (ou par chapitre pour le bilan), écrite avec le modèle `../_modele-fiche.md`. Chaque fiche porte une **décision** (`validé`, `refusé`, `à tester`, `hors périmètre`, `reporté`) et **son pourquoi**.

**Nommage.** `NN-S-slug.md` où `NN` = unité du livre (voir `../../books/mathematics-of-winning-positions/document/BOOK_INDEX.md`), `S` = section (`4-3`), `slug` = concept en minuscules : `06-4-3-continuation-range.md`. Bilan d'unité : `NN-bilan.md`.

**Règles.**
1. Une décision **refusée** reste dans le dossier avec ses raisons : c'est ce qui évite de la reproposer sans le savoir.
2. Une décision se **révise** en ajoutant une section datée en bas de la fiche, jamais en effaçant l'ancienne.
3. Toute fiche touche le dictionnaire (`../dictionnaire-termes.md`).
4. Les fiches ne contiennent pas de texte du livre, seulement nos mots et des liens.

## Index

| Fiche | Unité | Décision | Date |
|---|---|---|---|
| [`02-9-valeur-comparative`](02-9-valeur-comparative.md) | 02 | **validé** : niveau absolu par option, ancré par bandes (0-10 provisoire) | 2026-10-21 |
| [`02-9-notation-v-d`](02-9-notation-v-d.md) | 02 | **validé** (signature complète ; `A(S)` à confirmer au ch. 5) | 2026-10-21 |
| [`16-109-limites`](16-109-limites.md) | 16 | **validé** (engagements du coach) | 2026-10-21 |
| [`02-16-bilan-cadrage`](02-16-bilan-cadrage.md) | 02 + 16 | bilan, **validé** | 2026-10-21 |
| [`03-1-1-plateau-et-partie`](03-1-1-plateau-et-partie.md) | 03 | proposée : deux lectures d'état (base, champ de bataille) à la place de `on_board` ; conquérir et tenir = deux options — en attente | 2026-10-31 |
| [`03-1-2-etat-strategique`](03-1-2-etat-strategique.md) | 03 | proposée : état stratégique = composite jamais stocké (vue + Connaissance + termes dérivés) ; `best_after` = formule tronquée au premier pas — en attente | 2026-10-31 |
| [`03-1-3-etats-plutot-que-coups`](03-1-3-etats-plutot-que-coups.md) | 03 | proposée : unité évaluée = état d'arrivée puis distribution de futurs en classes ; porte 5 de l'arbitrage ; lecture double de `D(S)` — en attente | 2026-10-31 |
| [`03-bilan`](03-bilan.md) | 03 | bilan du chapitre 1 (Q40) | 2026-10-31 |
| [`04-2-1-fonction-objectif-du-deck`](04-2-1-fonction-objectif-du-deck.md) | 04 | proposée : fonction objectif dérivée puis confrontée ; lectures et termes dérivés séparés ; qualité de main définie — en attente | 2026-10-31 |
| [`04-2-2-decisions-locales-plans-globaux`](04-2-2-decisions-locales-plans-globaux.md) | 04 | proposée : budget = vecteur de réservations des étapes ; phase par la position (Q6) — en attente | 2026-10-31 |
| [`04-bilan`](04-bilan.md) | 04 | bilan du chapitre 2 (Q41) | 2026-10-31 |
| [`05-3-1-ressources-comme-potentiel`](05-3-1-ressources-comme-potentiel.md) | 05 | proposée : dimensions de ressources = celles du coût ; carte active / latente / morte en partie, contrefactuel en revue — en attente | 2026-10-31 |
| [`05-3-2-moteur-de-conversion`](05-3-2-moteur-de-conversion.md) | 05 | proposée : la conversion n'est pas un terme (déjà dérivée : index, chaînes, playbook) ; développement = progression de plan — en attente | 2026-10-31 |
| [`05-3-3-efficacite-stocks-et-flux`](05-3-3-efficacite-stocks-et-flux.md) | 05 | proposée : dominance confirmée ; flux = lectures dérivées de l'historique ; limite du look-ahead à un pas nommée — en attente | 2026-10-31 |
| [`05-3-4-avantages-realises-et-non-realises`](05-3-4-avantages-realises-et-non-realises.md) | 05 | proposée : classe de réalisation + convertibilité (sûre / probable / fragile / hors horloge), deux colonnes, jamais une somme — en attente | 2026-10-31 |
| [`05-bilan`](05-bilan.md) | 05 | bilan du chapitre 3 (Q42) | 2026-10-31 |
| [`06-4-1-valeur-information`](06-4-1-valeur-information.md) | 06 | validée : critère « l'observation change-t-elle le choix ? » | 2026-10-22 |
| [`06-4-3-plage-de-continuations`](06-4-3-plage-de-continuations.md) | 06 | validée : plage = lignes (Plays adverses) avec plausibilité relative | 2026-10-22 |
| [`06-4-4-ligne-normale-et-degat`](06-4-4-ligne-normale-et-degat.md) | 06 | validée : ligne normale = donnée d'un Play ; dégât qualitatif en partie | 2026-10-22 |
| [`06-4-5-reference-et-conflit-de-modele`](06-4-5-reference-et-conflit-de-modele.md) | 06 | validée : classes d'écart et trois hypothèses concurrentes | 2026-10-22 |
| [`06-4-6-asymetrie-inference`](06-4-6-asymetrie-inference.md) | 06 | validée : mise à jour par classes signées | 2026-10-22 |
| [`06-4-7-sequences-et-couts`](06-4-7-sequences-et-couts.md) | 06 | validée : coût de séquence en vecteur ; plage représentée | 2026-10-22 |
| [`06-bilan`](06-bilan.md) | 06 | bilan ; Q23, Q24, Q25 tranchées | 2026-11-01 |
| [`07-5-1-espace-de-decision`](07-5-1-espace-de-decision.md) | 07 | proposée : `A(S)` possibles, `D(S)` options au-dessus d'un seuil absolu, `θ` constant — en attente | 2026-10-22 |
| [`07-5-2-pression-et-initiative`](07-5-2-pression-et-initiative.md) | 07 | proposée : indicateurs qualitatifs sur la plage adverse — en attente | 2026-10-22 |
| [`07-5-3-tempo-et-tempo-de-points`](07-5-3-tempo-et-tempo-de-points.md) | 07 | proposée : tempo en tours ; tempo de points paramétré par le mode — en attente | 2026-10-22 |
| [`07-5-4-qualite-de-menace-et-premier-entrant`](07-5-4-qualite-de-menace-et-premier-entrant.md) | 07 | proposée : pire cas + test contre le coût ; premier entrant lié à l'information — en attente | 2026-10-22 |
| [`07-bilan`](07-bilan.md) | 07 | bilan du chapitre 5 ; Q14, Q15, Q18, Q26, Q27, Q28, Q29, Q30 tranchées | 2026-11-01 |
| [`08-6-1-postures-et-inevitabilite`](08-6-1-postures-et-inevitabilite.md) | 08 | proposée : objectif = résultat d'une évaluation d'état ; inévitabilité en classes — en attente | 2026-10-22 |
| [`08-6-2-efficacite-de-sequence`](08-6-2-efficacite-de-sequence.md) | 08 | proposée : comparer des lignes par dominance, sans somme normalisée — en attente | 2026-10-22 |
| [`08-6-3-moteurs-de-conquete-et-puissance-remplacable`](08-6-3-moteurs-de-conquete-et-puissance-remplacable.md) | 08 | proposée : conquête jugée sur la continuation — en attente | 2026-10-22 |
| [`08-6-4-sequences-recurrentes-et-reponses`](08-6-4-sequences-recurrentes-et-reponses.md) | 08 | proposée : trois familles = graines du catalogue de Plays — en attente | 2026-10-22 |
| [`08-bilan`](08-bilan.md) | 08 | bilan du chapitre 6 (Q32-Q34) | 2026-10-22 |
| [`09-7-1-experience-et-motifs`](09-7-1-experience-et-motifs.md) | 09 | proposée : le coach explique en problèmes récurrents et guide l'attention en revue — en attente | 2026-10-23 |
| [`09-7-2-communication-des-ressources`](09-7-2-communication-des-ressources.md) | 09 | proposée : vecteur de coût étendu (induites, préservées, retour) ; revue en deux colonnes — en attente | 2026-10-23 |
| [`09-7-3-grammaire-et-traduction`](09-7-3-grammaire-et-traduction.md) | 09 | proposée : grammaire = Playbook par phase ; écart ≠ erreur ; lentilles qui préservent l'ordre — en attente | 2026-10-23 |
| [`09-7-4-modele-adverse-et-ecart-delibere`](09-7-4-modele-adverse-et-ecart-delibere.md) | 09 | proposée : hypothèses adverses avec engagements ; déviation délibérée hors v1 — en attente | 2026-10-23 |
| [`09-7-5-profondeur-epistemique-et-levier`](09-7-5-profondeur-epistemique-et-levier.md) | 09 | proposée : profondeur 1 par défaut, règle d'arrêt, levier en dernier — en attente | 2026-10-23 |
| [`09-bilan`](09-bilan.md) | 09 | bilan du chapitre 7 (Q35-Q36) | 2026-10-23 |
| [`10-8-1-checklist-strategique`](10-8-1-checklist-strategique.md) | 10 | proposée : les huit questions = gabarit de la trace, chacune calculée par un terme existant — en attente | 2026-10-23 |
| [`10-8-2-mauvaise-victoire-et-seuils-de-score`](10-8-2-mauvaise-victoire-et-seuils-de-score.md) | 10 | proposée : test par classes ; valeur d'un point par N(s) — en attente | 2026-10-23 |
| [`10-8-3-decisions-et-matchups-travailles`](10-8-3-decisions-et-matchups-travailles.md) | 10 | proposée : trois scénarios scriptés ; l'objet évalué est le futur créé — en attente | 2026-10-23 |
| [`10-8-4-revue-et-classes-d-erreur`](10-8-4-revue-et-classes-d-erreur.md) | 10 | proposée : tour de rétrécissement en premier ; six classes d'erreur ; décision jugée, pas résultat — en attente | 2026-10-23 |
| [`10-8-5-refuser-l-echange-prepare`](10-8-5-refuser-l-echange-prepare.md) | 10 | proposée : « ne pas offrir le déclencheur » est une option ; sort des ressources préservées — en attente | 2026-10-23 |
| [`10-bilan`](10-bilan.md) | 10 | bilan du chapitre 8 (Q37) | 2026-10-23 |
| [`11-9-1-boucle-de-revue-en-deux-passes`](11-9-1-boucle-de-revue-en-deux-passes.md) | 11 | proposée : cinq lignes par défaut, détail technique sur demande — en attente | 2026-10-23 |
| [`11-9-2-distributions-de-futurs`](11-9-2-distributions-de-futurs.md) | 11 | proposée : sortie = triplet propre / gênée / punitive + valeur attendue et pire cas — en attente | 2026-10-23 |
| [`11-9-3-profil-de-qualite-strategique`](11-9-3-profil-de-qualite-strategique.md) | 11 | proposée : sept composantes en classes, quatre sorties, aucune somme ; le profil explique, la chaîne décide — en attente | 2026-10-23 |
| [`11-9-4-fonction-objectif-et-roles-dynamiques`](11-9-4-fonction-objectif-et-roles-dynamiques.md) | 11 | proposée : poids = classes d'importance par (archétype, objectif) — en attente | 2026-10-23 |
| [`11-9-5-rappels-formels`](11-9-5-rappels-formels.md) | 11 | proposée : rien ne contredit les chapitres 2-6 ; test « une non-action ne supprime pas une branche » — en attente | 2026-10-23 |
| [`11-9-6-protocole-de-test-et-matrice`](11-9-6-protocole-de-test-et-matrice.md) | 11 | proposée : protocole = format de scénario, test verdict + explication, prédictions révisées conservées — en attente | 2026-10-23 |
| [`11-bilan`](11-bilan.md) | 11 | bilan du chapitre 9 | 2026-10-23 |
| [`12-9-17-priorite-a-l-etat-terminal`](12-9-17-priorite-a-l-etat-terminal.md) | 12 | proposée : cinq portes ordonnées, balayage terminal par `N(s)`, audit de réponse sur ressources prêtes — en attente | 2026-10-23 |
| [`12-9-17-cas-utrecht-jeu-de-test`](12-9-17-cas-utrecht-jeu-de-test.md) | 12-13 | proposée : deux scénarios de référence (placement, ligne terminale) — en attente | 2026-10-23 |
| [`12-bilan`](12-bilan.md) | 12-13 | bilan du cas d'Utrecht (Q38-Q39) | 2026-10-23 |

**Schémas de référence.** Les schémas qui illustrent une fiche sont rangés ici, à côté d'elle (`NN-S-schema-slug.png`) et inclus dans la fiche. Leur source Mermaid est dans `../schemas/`. En cas de désaccord, la fiche fait foi.

| Schéma | Fiche |
|---|---|
| `06-4-1-schema-evenement-decision.png` | `06-4-1-valeur-information` |
| `06-4-5-schema-ecart-hypotheses.png` | `06-4-5-reference-et-conflit-de-modele` |

*Ordre d'étude prévu : voir `../README.md` §3.*
