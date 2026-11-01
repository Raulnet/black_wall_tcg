# Passer face à des runes ouvertes : refuser l'échange préparé — fiche d'étude

| | |
|---|---|
| **Concept** | Scénario « la passe à cinq runes » ; pression qui n'est pas sur le champ de bataille ; faire expirer une ressource préservée |
| **Source** | Unité `10`, scénario p. 84 — [`10-chapter-8-using-the-framework.md`](../../books/mathematics-of-winning-positions/document/sections/10-chapter-8-using-the-framework.md) |
| **Date / auteur** | 2026-10-23 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : « ne pas lui offrir le déclencheur » est une option valide du moteur ; la valeur d'une ressource préservée dépend de l'échange qu'on lui offre** — relecture par Raulnet, aucune question propre restée ouverte |

## 1. L'idée

L'adversaire passe avec cinq runes ouvertes. Un joueur réactif voit du danger partout et force un déclencheur ou un face-à-face. Un meilleur joueur se demande : *que se passe-t-il si je prends un tour de développement qui ne lui donne aucune utilisation efficace de ces runes ?* S'il avait gardé ses runes pour interagir et qu'on ne lui donne pas de déclencheur propre, ses ressources préservées ne se convertissent pas : on ne l'a pas battu en passant à travers son interaction, on l'a battu en la faisant **expirer comme structure de tour**. La pression n'est donc pas toujours sur le champ de bataille : refuser l'échange qu'il a préparé peut gaspiller ses ressources. Il peut représenter beaucoup de réponses ; on rend ces réponses **peu rentables ce tour-ci**.

## 2. La question qu'il pose pour le moteur

Comment valoriser « ne rien lui offrir » et « refuser l'échange », qui n'ont aucun gain visible ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | public : runes ouvertes, passe ; inféré : cartes d'interaction possibles |
| Portée | idée universelle ; ressources (runes) propres à Riftbound |
| Nature | calcul (comparaison de lignes) et interprétation |
| Moment | partie et revue |
| Échelle | classes : ressource convertie / non convertie / expirée |
| Coach | niveau 2 : « il a gardé cinq runes ; tu lui as laissé ce tour sans échange utile » |
| Dépendances | `07-5-2` (pression sans champ de bataille), `07-5-3` (leviers : « ne pas jouer » est une option), `09-7-2`, Q27, `06-4-3` |

## 4. Décision et pourquoi

**Décision proposée :**
1. **« Développer sans offrir de déclencheur » est une option de `A(S)`**, comme « ne pas lancer » (`07-5-3`). Elle est comparée aux lignes qui forcent un déclencheur.
2. **Conversion d'une ressource préservée.** Pour chaque ressource que la plage de l'adversaire garde (runes ouvertes, cartes représentées), on classe son sort sous notre ligne : **convertie** (nous lui offrons un échange où elle rapporte), **non convertie** (aucun échange utile, mais elle reste), **expirée** (elle ne peut plus servir telle quelle au tour suivant). C'est la dimension « ressources adverses préservées » de `09-7-2`.
3. **Ce que « expirer » veut dire (règlement vérifié, 2026-10-23).** Le *Rune Pool* (Énergie et Puissance disponibles) se vide au début de la phase principale de chaque joueur et à la fin de chaque tour (règles 167 et 316.3.1) : l'Énergie et la Puissance **non dépensées sont perdues**. Les runes elles-mêmes (prêtes ou épuisées) restent en jeu. Une ressource « préservée » ne s'accumule donc pas d'un tour sur l'autre : tenir cinq runes ouvertes sans les dépenser coûte du **tempo** (ce revenu-là n'est pas converti), pas des runes. « Expirer » = le revenu du tour n'a pas été converti. Cela rejoint Q27 (revenu de runes) et simplifie le cas : le sort « expirée » est le cas normal d'une ressource ouverte non utilisée.
4. **Table de réponse du livre** (plan adverse → punition) à ajouter aux données du Playbook : *tenir l'interaction ouverte → développer sans offrir le déclencheur* ; *forcer un combat inefficace → refuser, améliorer les branches futures* ; *représenter beaucoup de réponses → les rendre peu rentables ce tour-ci*. Format : proposition adverse → engagements → exploitation (`09-7-4`).
5. **Lien avec le bluff (Q35).** Représenter des réponses avec des runes ouvertes est le geste d'information le plus courant ; le moteur en tient compte à la profondeur 1 (qu'est-ce qu'il peut avoir ?) et sait que refuser l'échange est parfois la meilleure réponse.

**Pourquoi :** sans cette option, le moteur forcerait systématiquement un échange pour « agir », ce que le livre décrit comme l'erreur du joueur réactif.

**Alternatives considérées :** *toujours forcer pour tester l'interaction* : refusé ; *ignorer les runes ouvertes* : refusé (elles sont une information publique, `06-4-1`).

**Ce qui ferait changer la décision :** si le cas se réduit entièrement à la pression de tempo (alors la classe « expirée » n'apporte rien de plus que la dimension de tempo).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| runes ouvertes de l'adversaire à la passe | public | condition |
| sort d'une ressource préservée (convertie / non convertie / expirée) | dérivée | dimension de coût |
| « ne pas offrir de déclencheur » | option de `A(S)` | élément de ligne |

## 6. Ce que ça change au modèle

- **Confirme :** « ne pas jouer » est une option (`07-5-3`) ; pression sans champ de bataille.
- **Précise :** classe de sort des ressources préservées.
- **Questions ouvertes touchées :** Q27, Q35.

## 7. Suites

- Dictionnaire : pas de nouveau terme (rattacher à « Leverage » et « Pressure »).
- Règle vérifiée : le Rune Pool se vide (règles 167, 316.3.1).
- À tester sur : le scénario de la passe à cinq runes avec les trois plans adverses.
