# Contrôle final : glossaire, fiche de revue, matrice de référence — fiche d'étude

| | |
|---|---|
| **Concept** | Le glossaire des termes (unité `14`, 40 termes), la fiche de revue stratégique (unité `15`, cinq sections) et la matrice de référence (§9.15, sept concepts) : trois listes de contrôle pour vérifier que l'étude n'a rien oublié |
| **Source** | Unités `14` et `15`, §9.15 de l'unité `11` — [`14-glossary-of-core-terms.md`](../../books/mathematics-of-winning-positions/document/sections/14-glossary-of-core-terms.md), [`15-strategic-review-worksheet.md`](../../books/mathematics-of-winning-positions/document/sections/15-strategic-review-worksheet.md), [`11-chapter-9-practical-review-framework.md`](../../books/mathematics-of-winning-positions/document/sections/11-chapter-9-practical-review-framework.md) |
| **Date / auteur** | 2026-11-01 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : aucun terme oublié (40/40) ; passe de statuts du dictionnaire appliquée (55 lignes du livre en `V`, 26 du projet, 12 `E` du projet restent) ; les cinq `E` du livre complétées ; le profil garde sept composantes là où la fiche du livre en imprime six ; la matrice reste un index de lecture** |

## 1. L'idée

Les trois dernières unités du livre ne portent aucune idée nouvelle : elles **récapitulent**. Le glossaire liste les quarante termes que le livre tient pour essentiels ; la fiche de revue est le gabarit papier qu'un joueur remplit après une partie (figer l'état, balayer le terminal, poser deux lignes et leurs trois futurs, remplir le profil, écrire le verdict) ; la matrice relie sept concepts à la question de revue qu'ils posent et à l'objet de jeu qu'on regarde pour y répondre. Pour nous, ce sont trois **listes de contrôle** : si un terme, une section ou un concept n'a pas de correspondant dans l'étude, l'étude a un trou.

## 2. La question qu'il pose pour le moteur

Chaque terme du glossaire a-t-il sa ligne dans le dictionnaire, et son statut dit-il la vérité maintenant que toutes les fiches sont validées ? Chaque section de la fiche de revue a-t-elle sa place dans la sortie du coach ? Chaque concept de la matrice a-t-il sa question dans la trace ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | — (contrôle documentaire) |
| Portée | dictionnaire et gabarits : **projet** ; les correspondants moteur sont ceux des fiches citées |
| Nature | vérification |
| Moment | fin d'étude |
| Échelle | compte de correspondances |
| Coach | la fiche de revue est la **version papier** de la sortie du coach : ce qu'un joueur sans coach écrit à la main |
| Dépendances | `10-8-1` (huit questions), `11-9-1` (gabarit en cinq lignes), `11-9-3` (sept composantes), `11-9-6` (protocole et matrice), `12-9-17` (portes), le dictionnaire |

## 4. Les trois croisements

### 4.1 Glossaire (unité 14) contre dictionnaire

**Résultat : 40 termes sur 40 présents** dans la section « Termes du livre » du dictionnaire (vérifié par script le 2026-11-01, en cherchant chaque terme anglais dans la colonne *Terme*). Quatre termes étudiés ne sont pas dans le glossaire du livre (*Efficiency*, *Resource communication*, *Baseline problem*, *Asymmetry of inference*) : le dictionnaire le dit déjà en note.

**Ce qui ne va pas : les statuts.** Le plan (`README.md` §« dictionnaire ») demande en fin d'unité de « passer en `V` celles que la fiche a tranchées ». Or, toutes les fiches étant validées depuis le 2026-11-01 :

| Section | `V` | `P` | `E` |
|---|---|---|---|
| termes du livre | 0 | 52 | 5 |
| termes du projet | 12 | 14 | 12 |

Aucune ligne de terme du livre n'est en `V`. Les cinq `E` (définition à compléter) sont *Texture*, *Branch*, *Response types*, *Resource communication*, *Leverage* : chacune a sa définition dans le glossaire, donc rien n'empêche de la compléter en nos mots.

### 4.2 Fiche de revue (unité 15) contre la sortie du coach

| Section de la fiche du livre | Ce que nous avons | Écart |
|---|---|---|
| 1. figer l'état (score, tour, priorité, zones, cartes connues, plage) | le Snapshot de l'IA (un état par événement) et la Connaissance (plage de lignes, `06-4-3`) | aucun |
| 2. balayage terminal (victoire forcée / défaite à empêcher / rien ; séquence légale, arithmétique, réponse) | les portes 1 à 4 de `12-9-17`, audit de réponse à quatre valeurs (Q38) | aucun |
| 3. objectifs et lignes candidates (A, B ; action ; futur propre / gêné / punitif) | objectif de position (`08-6-1`), triplet par ligne (`11-9-2`), deux lignes réalistes au moins (`11-9-6`) | aucun |
| 4. profil (**six** composantes : état, conversion, information, souplesse, restriction, **alignement / risque**) | **sept** composantes (`11-9-3`) : alignement et risque séparés | **un** : la fiche imprimée fusionne alignement et risque ; §9.3 les sépare |
| 5. verdict transparent (préférer, parce que, hypothèse décisive, renverser si, confiance faible / moyenne / forte, échantillon de test) | les quatre sorties et la confiance (`11-9-3`), l'échantillon = scénarios du protocole (`11-9-6`) | aucun ; la confiance en trois classes est celle du livre |

Le seul écart est la fusion alignement / risque sur la fiche papier. **On garde sept** : l'alignement dit si la ligne sert le plan (Q34, étage 2 de la comparaison), le risque dit le pire cas (`07-5-4`) ; les fusionner ferait disparaître l'étage 2 dans une composante de risque. La fiche papier a fusionné pour tenir sur une page, pas pour une raison de modèle.

### 4.3 Matrice de référence (§9.15) contre la trace de décision

Sept concepts, chacun avec sa question de revue et son objet de jeu : état stratégique, objectif, conversion, information, pression, mauvaise victoire, profil. Les sept ont leur question dans les huit de `10-8-1` (quel futur ; quel problème ; quelle ressource je convertis ; quelle plage ; qu'est-ce que ça force ; présent gagné, futur perdu) et le profil est la forme de la trace elle-même. La colonne « objet en jeu » du livre correspond, chez nous, à la colonne *Moteur* du dictionnaire : la matrice **n'ajoute aucune donnée**, elle est un index de lecture (`11-9-6` point 5), et il n'y a pas lieu d'en faire un fichier.

## 5. Décision et pourquoi

**Décision proposée :**
1. **Aucun terme oublié** : le glossaire est couvert. L'unité ne crée aucune fiche et aucune ligne nouvelle.
2. **Passe de statuts du dictionnaire** : toute ligne dont la fiche est validée passe en `V`, en une seule passe datée ; les lignes `P` du projet dont la fiche est validée aussi. Les 12 `E` du projet qui tiennent à des notes non validées (portefeuille, magasin des Plays, croyance de second ordre…) restent `E` jusqu'à la relecture de ces notes.
3. **Les cinq `E` du livre se complètent** depuis le glossaire, en nos mots, et passent en `V` dans la même passe.
4. **Sept composantes, pas six** : la fiche papier fusionne alignement et risque, le modèle les sépare ; le gabarit du coach garde sept, et la version « papier » pour un joueur sans coach peut les afficher sur une ligne sans les confondre dans le calcul.
5. **La matrice n'est pas un fichier** : la colonne *Moteur* du dictionnaire en tient lieu.

**Pourquoi :** un dictionnaire dont aucune ligne du livre n'est validée alors que toutes les fiches le sont **ment sur l'état de l'étude** ; c'est la même règle que les fichiers importés du dépôt (« l'instant T, et rien d'autre »). Les sept composantes sont une décision de modèle déjà validée (`11-9-3`), la fiche papier n'est pas une raison de la rouvrir.

**Alternatives considérées :** *passer tout en `V` d'un bloc, `E` compris* : refusé, un `E` est une définition incomplète, pas un doute ; *six composantes pour suivre la fiche papier* : refusé (ci-dessus) ; *une matrice en fichier à part* : refusée, doublon du dictionnaire.

**Ce qui ferait changer la décision :** si la relecture du document de réflexion du Project fait apparaître un terme qu'aucune fiche ne porte, il manque une fiche, pas une ligne.

## 6. Ce que ça change au modèle

- **Confirme :** la sortie du coach (`11-9-1`, `11-9-3`, `11-9-6`) couvre la fiche de revue du livre section par section ; les portes de `12-9-17` sont le balayage terminal de la fiche.
- **Précise :** le statut des lignes du dictionnaire ; alignement et risque restent deux composantes.
- **Contredit :** rien.
- **Questions ouvertes touchées :** aucune. L'étude n'a plus de question ouverte propre au livre (Q39 attend un set).

## 7. Suites

- Dictionnaire : passe de statuts `P` → `V` et complément des cinq `E` du livre — **faite le 2026-11-01** (55 lignes du livre en `V`, 26 du projet ; 12 `E` du projet tiennent aux notes de conception non relues).
- Index des fiches : cette fiche, dernière de l'étude.
- Puis : réécriture du document de réflexion du Project (`ia-coach-reflexion.md`) à partir des §8 des fiches.
