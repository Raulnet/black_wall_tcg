# Bilan du chapitre 4 (unité 06, information)

*2026-10-21 — brouillon Claude, à valider par Raulnet. Fiches : `06-4-1-valeur-information`, `06-4-3-plage-de-continuations`, `06-4-4-ligne-normale-et-degat`, `06-4-5-reference-et-conflit-de-modele`, `06-4-6-asymetrie-inference`, `06-4-7-sequences-et-couts`.*

## Ce que le chapitre établit

L'information n'est pas la découverte de cartes : c'est l'**élimination de futurs**. On lit des **plans** (plages de continuations), ancrés à la **ligne normale** de l'adversaire. Le poids d'une observation dépend de son **écart à cette référence**, et l'**asymétrie** fait peser davantage une action qui remplace la ligne qu'une absence d'action. La pression qui compte est celle qui force la **mauvaise réponse pour le plan adverse**.

## Ce que ça confirme

- 3.3 : seule l'information publique entre dans la croyance ; l'IA n'a pas besoin du contenu de la main.
- Non-événements et croyance de second ordre (§3.7).
- Portefeuille de plans : la viabilité « endommagé » correspond à un dégât au plan subi.
- Prudence de calibration : classes plutôt que probabilités calculées.

## Ce que ça change

1. La Connaissance du Snapshot de l'IA contient une **plage de lignes** (Plays adverses) avec plausibilité relative, et non une distribution de mains.
2. Les **lignes adverses sont des Plays** : le magasin des Plays sert deux fois (jouer, modéliser l'adversaire).
3. Un Play porte une **ligne normale** et des **tours clés** (précise Q16).
4. La lecture d'un non-événement passe par **trois hypothèses concurrentes** (indisponible / autre modèle / référence fausse), plus la lecture propre au bluff (ce que nous représentons).
5. Le coût d'une séquence d'engagement (« chaîne de combat » dans le livre) est un **vecteur**, pas une somme.
6. **`ε` est distinct de `θ`** : il vit sur l'échelle de plausibilité, pas sur l'échelle des valeurs d'options (répond en partie à Q14).

## Ce que ça contredit

Rien dans les décisions posées.

## Nouvelles questions ouvertes

- **Q23 — tranchée (2026-11-01, Raulnet)** : trois familles génériques en repli (pression sur les champs de bataille, qualité de ressources à long terme, combo différé), Plays génériques du magasin, remplacées par le catalogue de la légende dès qu'il existe ; la croyance n'est jamais vide. Voir `06-4-3` §8.
- **Q24 — tranchée (2026-11-01, Raulnet)** : lignes **compatibles**, chacune avec sa plausibilité mise à jour indépendamment, pas de somme à un ni de dominante désignée par la croyance ; la ligne normale se lit par ligne. Voir `06-4-3` §9.
- **Q25 — tranchée (2026-11-01, Raulnet)** : `ε` est un seuil **absolu**, frontière de bande sur l'échelle de plausibilité, donnée du deck comme `θ`. Voir `06-4-3` §10.

## Vérifications

**Faites le 2026-10-22 dans le règlement du dépôt** (`src/Plugin/Riftbound/document/`, règle 832 *Show Off* présente : l'extension Radiance est couverte) :
- **Information publique** : la taille de la main (108.7.e) et du deck (108.4.d), la défausse (108.2.d), le bannissement (108.6.e), les aires de jeu et les runes en base (107.1.d, 109), le contenu de la Chain (108.1.b) et la zone du champion choisi (108.3.e) sont publics ; la main est privée (108.7.c) ; l'ordre du deck et des runes est secret (108.4.e, 108.5.d). Confirme la décision 3.3.
- **Légende** : c'est un objet de jeu dans la zone des légendes (174, 107.4) ; les objets des aires de jeu sont publics (109). *Reste à confirmer que la zone des légendes fait partie des aires de jeu* ; la zone du champion choisi est explicitement publique.
- **Révélation** : règle 425 (présentation à tous les joueurs depuis une zone non accessible) ; montrer volontairement une information privée à un joueur n'en est pas une (425.2.b) ; *Show Off* est défini comme une révélation (832.1.c).
- **Chain** : zone non plateau, une seule à la fois (328-330) ; état fermé tant qu'elle existe (331) ; **passer la priorité** est une action du règlement (338.1.b, 339) ; les cartes ou capacités à *Reaction* se jouent pendant les fenêtres de priorité (338.1.a). Les passages de priorité et les fenêtres de réaction **existent donc dans le règlement**.
- **Séquence de combat** (« chaîne de combat » dans le livre) ≠ **Chain du règlement** : la première est une notion stratégique (suite d'engagements), la seconde est la pile d'objets en cours de jeu.
- **Mulligan** (117) : jusqu'à deux cartes mises de côté, remplacées, puis recyclées. **Le nombre de cartes changées est public** (précisé par Raulnet le 2026-10-22 ; le règlement ne le dit pas explicitement) : c'est une observation légitime pour la croyance.

**Reste à faire dans le code** (pas dans le règlement) :
- L'historique du jeu enregistre-t-il les passages de priorité, la fermeture des fenêtres de réaction et les révélations (dont Show Off) ?
- Granularité des snapshots de jeu ; source de pioches remplaçable ; adversaire scriptable.

## Décisions validées (2026-10-22)

| Fiche | Décision validée |
|---|---|
| `06-4-1-valeur-information` | critère qualitatif « l'observation change-t-elle le choix ? » ; toutes les observations publiques, absences comprises |
| `06-4-3-plage-de-continuations` | plage = ensemble de lignes (Plays adverses) avec plausibilité relative qualitative ; `ε` distinct de `θ` |
| `06-4-4-ligne-normale-et-degat` | ligne normale = donnée d'un Play ; dégât au plan qualitatif en partie, contrefactuel en analyse |
| `06-4-5-reference-et-conflit-de-modele` | classes d'écart à la référence ; trois hypothèses concurrentes conservées |
| `06-4-6-asymetrie-inference` | mise à jour par classes signées ; largeur de plage comme indicateur |
| `06-4-7-sequences-et-couts` | coût de séquence en vecteur ; plage représentée en second ordre |

## Suite

Chapitre 5 (pression) : `θ(S)`, espace de décision, tempo, tempo de points, qualité de menace, premier entrant, frein à l'oscillation (Q18), `A(S)` (Q15).
