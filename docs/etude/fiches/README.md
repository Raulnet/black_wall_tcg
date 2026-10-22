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
| [`06-4-1-valeur-information`](06-4-1-valeur-information.md) | 06 | validée : critère « l'observation change-t-elle le choix ? » | 2026-10-22 |
| [`06-4-3-plage-de-continuations`](06-4-3-plage-de-continuations.md) | 06 | validée : plage = lignes (Plays adverses) avec plausibilité relative | 2026-10-22 |
| [`06-4-4-ligne-normale-et-degat`](06-4-4-ligne-normale-et-degat.md) | 06 | validée : ligne normale = donnée d'un Play ; dégât qualitatif en partie | 2026-10-22 |
| [`06-4-5-reference-et-conflit-de-modele`](06-4-5-reference-et-conflit-de-modele.md) | 06 | validée : classes d'écart et trois hypothèses concurrentes | 2026-10-22 |
| [`06-4-6-asymetrie-inference`](06-4-6-asymetrie-inference.md) | 06 | validée : mise à jour par classes signées | 2026-10-22 |
| [`06-4-7-sequences-et-couts`](06-4-7-sequences-et-couts.md) | 06 | validée : coût de séquence en vecteur ; plage représentée | 2026-10-22 |
| [`06-bilan`](06-bilan.md) | 06 | bilan | 2026-10-21 |
| [`07-5-1-espace-de-decision`](07-5-1-espace-de-decision.md) | 07 | proposée : `A(S)` possibles, `D(S)` options au-dessus d'un seuil absolu, `θ` constant — en attente | 2026-10-22 |
| [`07-5-2-pression-et-initiative`](07-5-2-pression-et-initiative.md) | 07 | proposée : indicateurs qualitatifs sur la plage adverse — en attente | 2026-10-22 |
| [`07-5-3-tempo-et-tempo-de-points`](07-5-3-tempo-et-tempo-de-points.md) | 07 | proposée : tempo en tours ; tempo de points paramétré par le mode — en attente | 2026-10-22 |
| [`07-5-4-qualite-de-menace-et-premier-entrant`](07-5-4-qualite-de-menace-et-premier-entrant.md) | 07 | proposée : pire cas + test contre le coût ; premier entrant lié à l'information — en attente | 2026-10-22 |
| [`07-bilan`](07-bilan.md) | 07 | bilan du chapitre 5 (Q26-Q28) | 2026-10-22 |
| [`08-6-1-postures-et-inevitabilite`](08-6-1-postures-et-inevitabilite.md) | 08 | proposée : posture = résultat d'une évaluation d'état ; inévitabilité en classes — en attente | 2026-10-22 |
| [`08-6-2-efficacite-de-sequence`](08-6-2-efficacite-de-sequence.md) | 08 | proposée : comparer des lignes par dominance, sans somme normalisée — en attente | 2026-10-22 |
| [`08-6-3-moteurs-de-conquete-et-puissance-remplacable`](08-6-3-moteurs-de-conquete-et-puissance-remplacable.md) | 08 | proposée : conquête jugée sur la continuation — en attente | 2026-10-22 |
| [`08-6-4-sequences-recurrentes-et-reponses`](08-6-4-sequences-recurrentes-et-reponses.md) | 08 | proposée : trois familles = graines du catalogue de Plays — en attente | 2026-10-22 |
| [`08-bilan`](08-bilan.md) | 08 | bilan du chapitre 6 (Q32-Q34) | 2026-10-22 |

**Schémas de référence.** Les schémas qui illustrent une fiche sont rangés ici, à côté d'elle (`NN-S-schema-slug.png`) et inclus dans la fiche. Leur source Mermaid est dans `../schemas/`. En cas de désaccord, la fiche fait foi.

| Schéma | Fiche |
|---|---|
| `06-4-1-schema-evenement-decision.png` | `06-4-1-valeur-information` |
| `06-4-5-schema-ecart-hypotheses.png` | `06-4-5-reference-et-conflit-de-modele` |

*Ordre d'étude prévu : voir `../README.md` §3.*
