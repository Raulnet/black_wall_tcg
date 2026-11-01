# Chaque deck résout un problème différent : la fonction objectif — fiche d'étude

| | |
|---|---|
| **Concept** | Chaque archétype définit le succès autrement ; fonction objectif `U_D(S) = w_D · φ(S)` (approximation linéaire de caractéristiques pondérées) ; cas « Lux ne ressemble pas à Riftbound » ; scénario Lux contre pression précoce |
| **Source** | Unité `04`, §2.1 p. 19-20 et scénario p. 23 — [`04-chapter-2-optimization.md`](../../books/mathematics-of-winning-positions/document/sections/04-chapter-2-optimization.md) ; reprise en `11` §9.6 (`11-9-4`). **Formules dégradées : le PDF fait foi.** |
| **Date / auteur** | 2026-10-31 — brouillon Claude, à valider par Raulnet |
| **Décision** | **validée (2026-11-01, Raulnet) : la fonction objectif d'un deck est une donnée de Playbook dérivée de l'étude du deck puis confrontée, jamais une étiquette déclarée que le moteur croit ; ses caractéristiques sont de deux natures (lectures d'état, termes dérivés) et le deck les pèse par classes d'importance** — questions ouvertes tranchées en §8 et suivants |

## 1. L'idée

Beaucoup de parties se perdent parce que le joueur **résolvait le mauvais problème**, pas parce qu'il exécutait mal. Les archétypes ne diffèrent pas seulement par la façon de gagner : chacun **définit le succès** autrement. Un deck agressif sacrifie la souplesse future pour marquer maintenant ; un deck de ressources accepte une inefficacité temporaire pour des tours plus forts ; un deck de combo passe ses premiers tours à améliorer sa main et filtrer son deck, et la pression sur les champs n'est pas la ressource qu'il maximise. Mécaniquement sans rapport, ces stratégies ne diffèrent **que par leur fonction objectif** : la grandeur que le joueur maximise. Le livre la stylise en somme pondérée de caractéristiques de la position (score, qualité de main, présence de plateau, occupation des champs, souplesse, inévitabilité, pression), le deck étant un vecteur de poids ; il précise que la linéarité est une approximation. Jugé avec les critères d'un deck agressif, Lux paraît faible ; jugé par son objectif, chaque décision devient cohérente : il convertit des ressources en **consistance**. Le scénario compare l'usage des runes, la valeur des points immédiats, le rôle des Scouts et le risque d'un score différé pour les deux decks.

## 2. La question qu'il pose pour le moteur

Où loger l'objectif d'un deck : connaissance du deck, Playbook, plugin (Q3, Q5) ? Est-il **déclaré** ou **dérivé** ? Et que sont les « caractéristiques » chez nous, alors que le dépôt interdit toute lecture qui serait une opinion déguisée ?

## 3. Classement

| Critère | Réponse |
|---|---|
| Observable | les caractéristiques publiques et sa propre main ; les termes dérivés viennent de l'évaluateur |
| Portée | **plugin** : les caractéristiques sont propres au jeu ; l'idée « le deck est une règle de valeur » est générique (contrat : l'évaluation reçoit un objectif de deck, `02-9-notation-v-d`) |
| Nature | calcul (la fonction objectif décide) ; interprétation (classe d'erreur « objectif », `10-8-4`) |
| Moment | partie et revue |
| Échelle | classes d'importance (`11-9-4`), jamais des coefficients chiffrés |
| Coach | niveau 2 : « pour ce deck, ce point vaut peu » ; niveau 3 : les classes d'importance du deck |
| Dépendances | `11-9-4` (classes d'importance), `08-6-1` (objectif de position), `03-1-2` (composantes), dériveur de playbook (`riftbound:playbook:derive`), Q3, Q5, Q16, Q28, Q31 |

## 4. Décision et pourquoi

**Décision proposée :**
1. **L'origine de la fonction objectif : dérivée, puis confrontée.** Le format est déjà posé en `11-9-4` (classes d'importance par (archétype, objectif de position)). Le chapitre 2 fixe l'**origine** : l'archétype d'un deck et son plan sont **dérivés de l'étude du deck** (le dériveur de playbook, les chaînes de l'index d'interactions, les familles de KPI), les classes d'importance viennent du **gabarit de l'archétype** (donnée de Playbook), et la **confrontation** (simulation, snapshots, guides) valide ou corrige. C'est la règle du dépôt depuis le 2026-08-14 : le plan se dérive puis se confronte. Une étiquette écrite à la main (« ce deck est agro ») est une **hypothèse** à confronter, jamais une donnée que le moteur croit.
2. **Les caractéristiques sont de deux natures, et on ne les mélange pas.** Le livre met dans `φ(S)` des grandeurs lues (score, occupation) et des notions dérivées (souplesse, inévitabilité, pression). Chez nous : les **lectures d'état** (`StateReading` : points, main, Might, présences, `03-1-1`) sont des lectures fondées sur une règle, sans opinion ; les **termes dérivés** (souplesse = `|D(S)|`, classe d'inévitabilité, pression, qualité de main) sont calculés par l'évaluateur depuis les lectures, la plage et le Playbook. Le garde de `ActionFeature` (« une feature est une lecture, un poids est une opinion ») tient : **aucun terme dérivé n'entre dans les lectures**. Ce sont les classes d'importance du deck qui donnent un poids aux deux natures.
3. **La qualité de main reçoit une définition.** Le livre l'emploie sans la définir ; l'exemple Lux la précise : la part des cartes en main qui **servent une étape d'un Play viable du portefeuille dans l'horizon** (c'est la valeur marginale du chapitre 3, `05-3-1`), en classes. Jamais une note de « bonne carte ».
4. **Le cas Lux est notre premier test d'archétype.** Le corpus porte Lux Infinite Combo (boucle de `limits.md#boucles-de-ressources`, plan dérivé et confronté au guide) ; le scénario du livre devient un scénario scripté (Q21) : même plateau, un Scout qui peut conquérir, évalué sous l'objectif de Lux et sous un objectif agressif ; les verdicts doivent différer (garder le Scout contre conquérir). C'est le test déjà prévu par `11-9-4`, avec un deck nommé.
5. **Vocabulaire, reconfirmé (Q32).** *Fonction objectif* : la règle de valeur du deck, stable sur la partie. *Objectif de position* : pousser ou tenir, propriété de l'état (`08-6-1`). *Plan* : élément du portefeuille. La question du livre « quel est ton objectif ce tour-ci ? » porte sur l'objectif de position, pas sur la fonction objectif.
6. **Deux couches de poids, à ne pas confondre.** Le dépôt porte déjà des poids **mesurés** par l'optimiseur (`heuristic_weights`, provenance `measured`, sur les lectures du profil d'IA). Ce sont les poids du **profil qui départage**, pas la fonction objectif du deck. Le livre, lui, fait peser les caractéristiques **par le deck**. Les deux couches coexistent ; **comment elles se composent sans produire une somme calibrée** est la question Q41.

**Pourquoi :**
- Dériver puis confronter est la seule origine compatible avec la stratégie de validation du projet (analyse, simulation, parties réelles) ; une étiquette déclarée ne serait confrontable à rien.
- Séparer lectures et termes dérivés garde la frontière que le code tient déjà et que `docs/PROJECT_GUIDELINES.md` impose.
- Donner une définition à la qualité de main évite de laisser entrer une heuristique de « valeur de carte » par la porte du vocabulaire.

**Alternatives considérées :**
- *Un objectif codé par archétype dans le plugin* : refusé (logique en données, code générique ; c'est la règle « avancer par Set, code générique »).
- *Une fonction objectif unique pour tous les decks* : refusée (le livre, et le cas Lux).
- *Des poids numériques appris par l'optimiseur comme fonction objectif du deck* : non refusé mais **séparé** : l'optimiseur règle le profil, pas le deck (Q41).

**Ce qui ferait changer la décision :** si la dérivation classe mal l'archétype de nombreux decks face aux guides (confrontation), les gabarits se révisent ; si les classes d'importance ne séparent pas deux decks jugés très différents, cinq classes (`11-9-4`).

## 5. Variables isolées

| Variable | Origine | Rôle possible dans le Playbook |
|---|---|---|
| archétype du deck | deck (connaissance), **dérivé** puis confronté | clef de la table des classes |
| fonction objectif (table (archétype, objectif) → classes) | Playbook | paramètre (déjà cataloguée, `11-9-4`) |
| qualité de main | dérivée (main du joueur × Plays viables × horizon), classes | condition |
| nature d'une caractéristique (lecture / terme dérivé) | plugin (déclaration) | — (structure du vocabulaire) |

## 6. Ce que ça change au modèle

- **Confirme :** `11-9-4`, `08-6-1`, décision du 23:34 (le deck définit le plan, le profil départage), « le plan se dérive puis se confronte ».
- **Précise :** l'origine de la fonction objectif ; la double nature des caractéristiques ; la qualité de main.
- **Contredit :** rien ; met en évidence une **tension** entre les poids mesurés du profil et les classes du deck (Q41), qui n'était pas nommée.
- **Questions ouvertes touchées :** Q3 (réponse proposée : Playbook, dérivé), Q5 (le prior de plan reste l'état initial du portefeuille), Q16, Q28, Q31, Q32. **Nouvelle Q41** : composition des classes d'importance du deck et des poids du profil d'IA.

## 7. Suites

- Dictionnaire : « Objective function » : colonne *Moteur* complétée (origine dérivée) ; « Qualité de main » (terme du projet).
- Variables : quatre lignes reportées.
- À tester sur : Lux Infinite Combo contre un deck agressif du corpus, même plateau, deux objectifs ; scénario scripté.
- Fiches liées : `11-9-4`, `08-6-1`, `05-3-1`, `04-2-2`.

## 8. Réponse à Q41 (2026-10-31, Raulnet)

**Tranché : le deck filtre, le profil départage.** Les deux couches ne se multiplient jamais :

1. **Les classes d'importance du deck** (Playbook, par archétype, `11-9-4`) agissent en **porte** : elles trient les options par **dominance** sur les caractéristiques que cet archétype déclare importantes. Une option dominée sur ce qui compte pour le deck est écartée ; ce qui passe est l'ensemble des options que le deck juge équivalentes.
2. **Les poids du profil d'IA** (`heuristic_weights`, provenance `neutral` / `design` / `measured`) ne s'appliquent **qu'entre les options restantes**. Ils départagent, ils ne reclassent pas ce que le deck a écarté.

**Pourquoi :** c'est la décision du 23:34 (le deck définit le plan, le profil départage) rendue opérationnelle, et c'est la seule composition où **aucun nombre ne traverse la frontière** : les classes restent ordinales, les poids restent sur des lectures, et l'optimiseur continue de régler le profil sans jamais toucher à la règle de valeur du deck. Un produit des deux fabriquerait la somme calibrée que `docs/PROJECT_GUIDELINES.md` interdit.

**Alternatives écartées :** *le profil filtre, le deck départage* (le deck cesserait d'être la règle de valeur première) ; *le deck choisit les lectures, le profil les pondère* (une seule note, le deck ne serait plus qu'un vocabulaire). *Reporter après `11-9-4`* : non retenu, la composition se tranche indépendamment de la forme exacte des classes.

**Ce qui la renverserait :** si, sur les scénarios scriptés, la porte du deck laisse presque toujours une seule option (le profil ne départage jamais) ou presque toutes (le deck ne filtre rien), la granularité des classes (`11-9-4`, trois ou cinq) est à revoir avant la composition.
