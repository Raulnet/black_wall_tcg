# Le cas d'Utrecht : premier jeu de test — fiche d'étude

| | |
|---|---|
| **Concept** | Cas reproductible (finale d'un qualifier régional, partie 1) comme banc d'essai : listes ouvertes, position figée, verdicts conditionnels des deux joueurs, conditions de renversement |
| **Source** | Unités `12` et `13`, p. 98-105 — [`12-section-9-17-terminal-state-priority-utrecht-case-study.md`](../../books/mathematics-of-winning-positions/document/sections/12-section-9-17-terminal-state-priority-utrecht-case-study.md) et [`13-case-study-decklists.md`](../../books/mathematics-of-winning-positions/document/sections/13-case-study-decklists.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : le cas devient le scénario de référence n° 1, en deux décisions (le placement d'Azir, la ligne de Viktor) avec verdicts attendus et conditions de renversement ; vérifier la présence des cartes dans notre base** — validée comme scénario ; les deux légendes sont dans le corpus sous leur titre seul, le cas **se joue** (Q39, §9) |

## 1. L'idée

Un cas reproductible : un joueur de légende Azir (score 5) contre un joueur de légende Viktor (score 6), listes publiques, victoire à 8. Deux décisions. (A) Le joueur d'Azir doit choisir comment répartir ses petits soldats de sable après une grande carte de génération : garder de la puissance défensive, ou engager tout pour avoir le tour suivant (double conquête). Il termine le tour sans rune disponible. Le livre juge son choix « probablement correct » : conditionnel à l'absence d'un placement qui bloque la ligne terminale adverse *et* préserve un vrai tir de partie. (B) Le joueur de Viktor, avec huit runes, des jetons, trois unités et trois cartes connues de sa main, a une séquence légale qui marque deux points d'un coup (retirer l'équipement qui gonfle l'occupation adverse, attaquer avec les jetons, étourdir une unité, conquérir un lieu, puis passer au second lieu avec une unité de Viktor et finir par un effet de champ de bataille) : il ne la joue pas et prépare un maintien. Verdict : **clairement incorrect**, conditionnel à la reconstruction. Après cela, Azir se réactive, redistribue ses équipements et gagne.

Les profils des deux joueurs sont donnés composante par composante, avec leurs conditions de renversement (rune manquante, attaquant indisponible, total de puissance faux, étape de timing illégale, réponse d'Azir oubliée).

## 2. La question qu'il pose pour le moteur

Le plan le décrit comme le **premier jeu de test** : position figée → verdict attendu → condition de renversement. Que faut-il avoir dans le moteur pour le jouer ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | position reconstruite (état complet) ; listes ouvertes (information de deck connue) |
| Portée | scénario propre à Riftbound (plugin) |
| Nature | test |
| Moment | développement ; démonstration pour le coach |
| Échelle | verdicts conditionnels |
| Coach | niveau 3 pour la ligne terminale ; niveau 2 pour le placement |
| Dépendances | `12-9-17-priorite-a-l-etat-terminal`, `11-9-6`, `11-9-3`, Q21, Q38 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **Deux scénarios de référence distincts** : *Utrecht-A* (placement : décision sous incertitude, comparaison de futurs, verdict « probablement correct » et sa condition de renversement) ; *Utrecht-B* (balayage terminal : la porte 1 est ouverte, verdict « clairement incorrect de ne pas la jouer »). Les deux suivent la norme du cas reproductible (`11-9-6`).
2. **Test d'explication (`11-9-6`)** : pour B, le moteur doit non seulement préférer la ligne terminale mais **la trouver** (séquence exacte), classer la porte 4 comme « aucune réponse possible » (aucune rune prête chez l'adversaire) et signaler l'erreur de hiérarchie à la ligne jouée. Pour A, les composantes porteuses attendues sont *alignement* et *conversion* en faveur, *souplesse* et *risque* contre ; hypothèse décisive : « la ligne terminale adverse existe ou non ».
3. **Conditions de renversement testées comme variantes** : on dégrade la position (une rune de moins, un attaquant retiré, un total de puissance modifié, une réponse ajoutée) et on vérifie que la porte 1 se ferme et que le verdict bascule vers la comparaison de futurs. C'est exactement la liste du livre.
4. **Listes ouvertes = information de deck connue** : la plage adverse part des listes (cartes d'interaction, finisseurs) ; c'est le cas « inféré (decklist, comptage) » de la grille d'information. Le test vérifie que la plage contient bien les finisseurs connus.
5. **Vérification des cartes dans notre base (faite, 2026-10-23).** Sur le fichier de cartes normalisé : toutes les cartes des deux listes principales et les champs de bataille sont présents **sauf deux cartes de légende** (`Azir, Emperor of the Sands` et `Viktor, Herald of the Arcane`), absentes sous ces noms (le fichier contient d'autres versions des deux personnages). **À vérifier** : où sont stockées les légendes (autre fichier, autre nom) et si leurs AST sont présentes ; sans elles le scénario ne se joue pas. Aucune hypothèse sur le reste.
6. **Quantité de travail.** La position complète (unités, équipements, puissances, effets de champ de bataille) doit être reconstruite à la main depuis le livre et la VOD citée ; le texte du livre est protégé, donc la fiche de scénario ne recopie pas le texte : elle donne des références (p. 99-101) et nos mots.

**Pourquoi :** c'est le seul cas du livre qui contient un état terminal, une décision sous incertitude et une erreur de hiérarchie dans la même partie, donc le meilleur premier test du moteur et du coach.

**Alternatives considérées :** *scénarios inventés d'abord* : repoussé (le cas réel est reproductible et corrige une erreur humaine connue) ; *un seul scénario* : refusé (deux décisions de nature différente).

**Ce qui ferait changer la décision :** si la reconstruction de la position n'est pas assez précise pour rejouer la séquence (alors on prend le placement seulement, sans la ligne terminale).

## 5. Variables isolées

*Aucune nouvelle.* Le cas réutilise les variables du catalogue ; il ajoute deux scénarios de référence.

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| scénario Utrecht-A (placement) | donnée de test | jeu de non-régression |
| scénario Utrecht-B (balayage terminal) | donnée de test | jeu de non-régression |

## 6. Ce que ça change au modèle

- **Confirme :** terminal en première porte ; test de verdict + explication ; information de deck connue.
- **Questions ouvertes touchées :** Q13, Q21, Q38 ; nouvelle Q39 (présence des légendes dans la base et dans l'AST).

## 7. Suites

- Dictionnaire : pas de nouveau terme.
- **À vérifier** : légendes absentes du fichier de cartes ; règle du dernier point dans la simulation.
- À tester sur : Utrecht-A et Utrecht-B, puis leurs variantes de renversement.

## 8. Q39 — vérification du 2026-11-01 et décision de Raulnet

**Vérifié dans le corpus** (`Resources/Cards/cards.normalized.json`, 1 409 impressions) : aucune carte **Légende** Azir ni Viktor. Les seuls Azir et Viktor présents sont des **unités champion** (une Might), toutes avec leur AST :

| Impression | Nom | Set | Might |
|---|---|---|---|
| `sfd-050-221` | Azir, Ascendant | Spiritforged | 6 |
| `sfd-177-221` | Azir, Sovereign | Spiritforged | 4 |
| `ogn-117-298`, `ven-176-166` | Viktor, Innovator | Origins, Vendetta | 3 |
| `ogn-246-298` | Viktor, Leader | Origins | 4 |

Les légendes du livre (« Emperor of the Sands », « Herald of the Arcane ») viennent donc soit d'un set non importé, soit de la stylisation du livre.

**Décision (Raulnet) : attendre le set qui les porte.** Le cas d'Utrecht reste **en attente** tant que les deux légendes ne sont pas dans le corpus ; on vérifie la galerie officielle au prochain import de set (la galerie complète de Radiance a été importée le 2026-10-14, ces noms n'y sont pas). *Écartées pour l'instant :* des légendes de remplacement (le cas teste les portes et le placement, mais une légende est un revenu public dès le début de partie, `07-bilan` Q27, et la remplacer change le cas) ; jouer sans légende (règle de tournoi 602.4.a.5.b, une pioche de compensation ; fidèle mais retire le revenu que le cas suppose). Si un import futur ne les apporte pas, la question se rouvre entre ces deux options.

## 9. Correction de Q39 (2026-11-01, plus tard dans la journée)

**Les deux légendes sont dans le corpus.** La vérification du §8 cherchait « Azir » et « Viktor » dans la colonne *nom* ; or une carte **Légende** porte son **titre seul**, le champion n'étant que dans `classification.tags`. Trouvées en cherchant le titre :

| Impression | Nom | Classification | Domaines | AST |
|---|---|---|---|---|
| `sfd-197-221`, `sfd-247-221` | Emperor of the Sands | Legend, tag Azir | Calm, Order | présent |
| `ogn-265-298`, `ogn-308-298`, `ogn-308-star-298` | Herald of the Arcane | Legend, tag Viktor | Mind, Order | présent |

Le livre nomme les légendes « Azir, Emperor of the Sands » et « Viktor, Herald of the Arcane » en accolant le champion au titre, ce que le corpus ne fait pas. Les deux listes du cas sont donc **complètes** dans le corpus, AST compris.

**Conséquence :** la décision du §8 (« attendre le set ») tombe, son motif ayant disparu ; **le cas d'Utrecht se joue** : Utrecht-A et Utrecht-B entrent dans le jeu de test sans remplacement ni règle 602.4. Leçon pour la chaîne de construction : chercher une **légende par son tag de champion**, jamais par son nom ; c'est une propriété que l'index général (Q31) doit exposer.
