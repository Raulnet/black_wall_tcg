# ADR 0163 — La décision du CPU est une chaîne à quatre étages, pas un arbre de comportement

**Date** : 2026-11-01
**Statut** : acceptée
**Décideur** : Raulnet (Q6, Q13, Q34 et Q38 tranchées dans l'étude, validées le 2026-11-01 ; ⚖️ n°2, n°3 et n°4 de la task-239 confirmés le 2026-11-01 sur leur recommandation)
**Task** : `docs/tasks/phase-3/E0-prealables/task-239-les-trois-adr-de-la-guideline-et-la-doctrine-reecrite-au-present.md` (T1)

## Contexte

`.agent/ai.md` décrivait la décision du CPU comme un arbre de comportement à cinq priorités, une phase lue au numéro de
tour et un scorer en produit de modificateurs, corrigés par des paragraphes `ÉTAT —` superposés ; la guideline
`docs/guideline-ia-coach.md` §11.2 nomme ce passage comme le premier des trois que l'étude a écartés. Le passage, **tel
qu'il était** (`.agent/ai.md`, commit `2d9a2182`, lignes 20-91, 101-115 et 117-127), mot pour mot, `[…]` marquant ce qui est omis parce qu'inchangé :

````markdown
L'IA est composée de trois couches qui communiquent :

### 1. BehaviorTree (`Core/AI/BehaviorTree/`)

Arbre hiérarchique de nœuds qui structure la prise de décision :

- `SelectorNode` — essaie ses enfants jusqu'au premier succès
- `SequenceNode` — tous les enfants doivent réussir (logique ET)
- `ConditionNode` — évalue une condition sur le `GameState`
- `ActionNode` — exécute une action et retourne succès/échec

Priorité de l'arbre (de haut en bas) :
1. Coup létal disponible → attaque létale
2. Danger de mort → action défensive
3. Combo activable → séquence de combo
4. Action selon archétype de deck
5. Coup par défaut (meilleur score disponible)

### 2. CardScorer (`Core/AI/Scoring/`)

Calcule la valeur contextuelle d'une carte selon la formule :
```text
score = base_score × phase_modifier (early / mid / late) × board_modifier (board vide, board adverse menaçant...) × combo_modifier (combo partielle en main) × ai_profile_modifier (agressif, défensif, combo...)
```
Les modificateurs sont stockés dans `heuristic_weights` en base.
Ils sont lus au démarrage de chaque partie et cachés en mémoire pour la durée de la session.

**ÉTAT — la couche existe sous le nom `Core/Contract/FeatureScorerInterface`** : ce moteur note une ACTION, pas une
carte, par une SOMME pondérée et non un produit — sous des poids uniformes, un produit rendrait la même valeur à
toutes les actions — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Une FEATURE est une LECTURE, un POIDS est une OPINION** — c'est la frontière qui décide de ce qui
a le droit d'entrer dans ce vocabulaire. Le test d'entrée est « *le moteur fait-il déjà cette
lecture pour une raison de règle ?* » ; « cette carte est-elle bonne » n'y répond pas. Les **neuf**
lectures vivent dans le plugin (`Game/Decision/Scoring/ActionFeature`), chacune citant sa règle :
`might` (142.4.b), `enemy_controlled` (355.9.b), `contested_battlefield` (190.3.a.1), `exhausted`
(415.1), `in_combat` (466.2.c), `energy_cost` (163.1), `on_board` (106), `might_bonus` (137) et
`answers_opponent` (338.1.b).

Le vocabulaire sert à EXPRIMER des postures qu'aucune politique ne pouvait dire (`on_board` : poser avant bouger ;
`answers_opponent` : la fenêtre plutôt que l'objet), et **la polarité d'une lecture n'est jamais choisie pour son
effet** — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Les poids sont INJECTÉS et jamais écrits dans une politique**, et le Core ne connaît aucune notion
de jeu. **Le profil `uniform` est le seul comparable** : tous ses poids valent 1, ce qui n'est pas un
défaut mais une **absence de choix**.

### 3. DecisionLogger (`Core/AI/Decision/`)

**ÉTAT — c'est `session_decisions`** (`src/Core/Session/`) : chaque décision, CPU comme humaine, avec les
alternatives offertes, la stratégie qui a répondu et le score de chaque alternative — contrat dans
`.agent/database.md`.

## Profils de comportement (AiProfile)

Chaque profil modifie le comportement global de l'arbre :

| Profil    | attack_threshold | risk_tolerance | preferred_phase |
|-----------|-----------------|----------------|-----------------|
| Agressif  | 0.3             | 0.8            | early           |
| Défensif  | 0.7             | 0.2            | late            |
| Midrange  | 0.5             | 0.5            | mid             |
| Combo     | 0.6             | 0.4            | mid/late        |

**ÉTAT — ces quatre profils sont en base, étiquetés `design`, et ne pondèrent que DEUX lectures** :
`attack_threshold` sur `in_combat`, `risk_tolerance` sur `contested_battlefield`, `preferred_phase` sur rien
(« early » n'est pas un nombre). Les autres lectures leur sont ABSENTES, donc seul `uniform` est comparable ; les
trois colonnes n'existent pas en base, faute de `BehaviorTree` pour les lire
(`src/Core/AI/Entity/AiProfile.php` `#ce-qu-elle-ne-porte-pas`) — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

**Un profil de plus regarde un pas plus loin** : `plays_everything` joue chaque réponse offerte sur une copie de la
partie et la note par des lectures d'état, poids `uniform` — [ADR 0103](../docs/adr/0103-un-profil-regarde-un-pas-plus-loin-sur-une-copie.md).

[…]

## Valeur dynamique des cartes

La valeur d'une carte n'est JAMAIS statique. Elle dépend de :
- La phase de jeu (early/mid/late, déterminée par le numéro de tour)
- L'état du plateau (board vide, créatures menaçantes en face...)
- Les cartes en main (combos partielles)
- Le profil IA actif

Ne jamais coder de score en dur dans le code PHP — toujours passer par `HeuristicWeight`.

> **Tenu depuis le 2026-08-25, et vérifiable au grep** : les trois politiques `best_score` ne
> contiennent aucun littéral numérique, leurs poids sont **injectés** (`SeatWeights`), et la source
> de ces poids est `heuristic_weights`. Ce que la table ajoute à la règle est la colonne
> `provenance` : un poids qui n'a pas été réglé contre un taux de victoire le **dit**, plutôt que de
> se faire passer pour un qui l'aurait été (`.agent/database.md`).

[…]

## Optimiseur génétique (`Core/Optimizer/`)

Processus offline, déclenché via Symfony Messenger.

**ÉTAT — il EXISTE et il est SYNCHRONE** : `riftbound:ai:optimize` écrit un `OptimizerRun`, sa courbe et un
`AiProfile` `measured`, à trois écarts près (pas de Messenger, chaque individu contre le défaut du plugin, taux de
victoire seul) et par un simulateur SANS BASE ; `--mutation` décide de ce que la recherche peut atteindre
([ADR 0091](../docs/adr/0091-l-optimiseur-est-synchrone-et-joue-contre-le-defaut.md)).

**Le défaut ne change pas** même quand un vecteur mesuré bat l'aveu : un défaut ne peut pas nommer un profil
`measured` ([ADR 0090](../docs/adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md)).
````

## Décision

La décision d'un siège CPU est la chaîne à quatre étages de la guideline §7 (portes, espace de décision, comparaison des
lignes en cinq étages puis tirage à graine, profil de qualité qui explique) ; la phase se dérive de la position et de
l'horloge du mode (§6.3), jamais du numéro de tour ; le scorer linéaire existant est l'étage 4 de la comparaison (§7.3)
et rien d'autre.

## Conséquences

- `Core/AI/BehaviorTree/` et `AiEngine` ne sont pas construits : une « priorité d'arbre » n'a pas d'endroit où vivre, et
  la chaîne est une politique de phase principale de plus, résolue par `RiftboundSeatPolicyResolver` (guideline §7.5).
- `preferred_phase` n'a plus rien à régler : la phase n'est pas un réglage de profil mais une lecture de la position et
  de l'horloge ; la colonne de la table des profils le dit (« ne règle rien »).
- Les deux nombres `design` de la table des profils (`attack_threshold` sur `in_combat`, `risk_tolerance` sur
  `contested_battlefield`) **restent des poids** : la table reste dans `.agent/ai.md`, réintroduite comme la source de la
  provenance `design` que `.agent/database.md` cite ; seule la phrase « modifie le comportement global de l'arbre » tombe.
- `.agent/ai.md` est réécrit au présent : la section « 1. BehaviorTree » devient « 1. La décision — une chaîne à quatre
  étages », la formule en produit disparaît, et ce que disaient les paragraphes `ÉTAT —` devient la phrase principale ;
  aucun `ÉTAT —` n'y subsiste.
- Les fichiers de doctrine qui nommaient l'arbre (`.agent/architecture.md`, sous-arbre `AI/` et étape 5 du flux d'une
  partie ; `.agent/plugin.md`) disent la chaîne en une ligne et renvoient ici ; le sous-arbre `AI/` suit la guideline §7.5
  « Où cela vit » (⚖️ n°3).

## Corps

`docs/guideline-ia-coach.md` (commit `fb461062`), §11.2, la ligne 1 de la table, mot pour mot :

| Doctrine écrite | Ce que l'étude décide | Fiche |
|---|---|---|
| `.agent/ai.md` : un `BehaviorTree` à cinq priorités, une phase par numéro de tour, un `CardScorer` en produit de modificateurs | la chaîne à quatre étages (§7) ; la phase par la position et l'horloge (§6.3) ; le scorer linéaire existant **reste l'étage 4** et rien d'autre | `12-9-17`, `04-2-2`, `08-6-2` |

`docs/etude/fiches/12-9-17-priorite-a-l-etat-terminal.md` (commit `f34bcdba`), § « 4. Décision et pourquoi », mot pour
mot :


**Décision proposée :**
1. **Les cinq portes du livre sont la liste des portes de Q13**, dans cet ordre : *victoire forcée* → *défaite à empêcher* → *légalité et arithmétique* → *audit de réponse* → *comparaison de futurs*. Aucune comparaison de futurs n'est faite tant qu'une porte 1 ou 2 est ouverte.
2. **Déclenchement par la distance au score.** Le balayage de la porte 1 s'active quand le joueur peut **terminer ce tour-ci** : `N(s)≤1` pour lui, en partant du nombre de points possibles ce tour (battlefields, `07-5-3`) ; celui de la porte 2 quand l'adversaire peut terminer à son prochain tour (`N(adv)≤1`). Hors de ces cas il est inactif (coût nul). Le critère exact est une donnée de plugin.
3. **Porte 1 = recherche bornée de séquences à l'intérieur d'un tour.** Elle énumère des **séquences d'actions du tour** (pas des tours) à état de l'adversaire **inchangé tant qu'il n'a pas de réponse** ; elle utilise les actions de `A(S)` mais élague par un but unique (atteindre le score de victoire). Elle ne s'exécute que sur **notre information complète** (notre main, plateau public). Le coût d'énumération est borné par un plafond de profondeur et de noeuds (Q38).
4. **Porte 3 inclut la règle du dernier point** : conquérir le dernier point exige d'avoir marqué **chaque champ de bataille ce tour-là**, sinon on pioche à la place (règle 473.1.b ; variante équipe : 491.8.g). Le balayage doit donc évaluer **les deux** conquêtes dans le même tour (c'est ce que fait la ligne gagnante du cas). À vérifier : cette règle est-elle appliquée par le moteur dans la simulation de séquences ?
5. **Porte 4 = audit de réponse sur les ressources publiques.** L'incertitude sur la main adverse **s'effondre** quand l'adversaire n'a **aucune rune prête** : il ne reste que les effets gratuits de sa zone de jeu et les cartes à coût nul de sa plage (lisibles dans l'index général, `Q31`). Le moteur classe : *aucune réponse possible* / *réponse possible mais limitée* / *réponse ouverte*. Seul le premier cas rend la ligne terminale **forcée** ; dans les autres, la ligne devient un candidat de comparaison de futurs avec sa branche punitive.
6. **Erreur de hiérarchie = classe d'erreur de revue.** Elle s'ajoute aux six classes de `10-8-4` comme septième : *hiérarchie* (le joueur a résolu un problème de futur avant de vérifier qu'il en restait un). Elle est détectée quand la porte 1 était ouverte au tour de la décision.
7. **Contre-avertissement implémenté.** Le moteur ne pénalise jamais une ligne terminale pour manque de souplesse : la souplesse n'est pas évaluée si la porte 1 est ouverte.
8. **Désaccord tactique.** Si la porte 1 ou la porte 3 est contestée, le coach affiche **la séquence exacte** (niveau 3) avant toute note stratégique, comme le demande le livre.

**Pourquoi :** c'est le seul cas où le livre dit explicitement que son propre cadre a un mode de défaillance (valoriser le futur quand le présent est terminal) ; le placer en première porte le corrige.

**Alternatives considérées :** *traiter la victoire comme une forte valeur d'état* : refusée (aucune valeur ne bat un état terminal) ; *balayage à chaque tour* : refusé (coût inutile loin du seuil).

**Ce qui ferait changer la décision :** des positions où l'audit de réponse est incertain même sans rune prête (cartes gratuites, effets déclenchés par notre séquence) ; il faudra alors une troisième classe « incertain » dans la porte 4.

`docs/etude/fiches/04-2-2-decisions-locales-plans-globaux.md` (commit `f34bcdba`), § « 4. Décision et pourquoi », mot
pour mot :


**Décision proposée :**
1. **Le budget est un vecteur de réservations, pas un nombre.** Pour chaque dimension du coût (`06-4-7` : runes, cartes, tempo, souplesse, Might en base, information), `B(S)` est ce que les **étapes à venir du jeu actif** et les **plans viables du portefeuille** ont besoin de voir préservé : runes à laisser ouvertes, cartes à garder, Might à garder en base. Le vecteur de coût d'une option se compare **dimension par dimension** au vecteur de réservations ; aucune somme, aucune normalisation. Une option est **inabordable** si elle consomme une ressource réservée par une précondition de l'étape suivante, **sauf** si le portefeuille change de plan (promotion, temporisation : note du 2026-10-21 §4). Ceci précise Q16 : une étape déclare ce qu'elle **réserve**, pas seulement ce qu'elle exige.
2. **La valeur d'un tour est celle de sa séquence** : confirmé (`08-6-2`, la ligne est l'unité ; les Plays ont des étapes). L'exemple « équiper et recycler » se lit avec le modèle de runes de Q27 : recycler une rune est un coût sur la dimension **revenu futur**, pas seulement une dépense immédiate.
3. **Le livre n'a pas de découpage Early / Mid / Late** (piège nommé dans le plan d'étude). Il parle de « la forme de la partie plusieurs tours en avant » et du problème à résoudre. Réponse proposée à **Q6** : la **phase se définit par la position**, jamais par le numéro de tour : classe de `N(s)` (distance à la victoire, `07-5-3`), revenu de runes atteint par rapport aux **tours clés** des Plays, état du portefeuille (jeu actif, étape). « Early / Mid / Late » peuvent rester des **étiquettes du coach** posées sur ces conditions. Cela rejoint `08-6-1` §5 (« commencer par la fin de partie ») et Q36 (la phase en Bo1).
4. **« Quel problème suis-je en train de résoudre ? » est le premier pas après les portes terminales.** Dans la séquence de Q13 : portes 1 à 4 (`12-9-17`), puis **objectif de position et jeu actif** (`08-6-1`, portefeuille), puis seulement l'espace de décision `D(S)` et le départage par le profil. L'alignement d'une option se mesure contre ce problème choisi.
5. **Les coups « conservateurs » s'expliquent.** Le coach formule au niveau 2 : « ce coup garde X pour l'étape suivante », ce qui dit pourquoi une option de moindre gain immédiat est préférée.

**Pourquoi :**
- Un budget scalaire normalisé contredirait la décision du vecteur (`06-4-7`) et exigerait une calibration que rien ne fournit.
- Les réservations donnent un contenu précis et lisible à « sans abîmer les tours suivants » : c'est ce que l'étape suivante a besoin de trouver.
- Définir la phase par la position évite de coder des numéros de tour qui varient d'un deck et d'un mode à l'autre.

**Alternatives considérées :**
- *Budget scalaire normalisé* (formule du livre) : refusé (calibration).
- *Phases par numéro de tour* : refusées.
- *Seuils de réserve fixes par archétype* (« toujours garder deux runes ») : refusés, ce sont des seuils choisis ; une réservation vient d'une étape nommée.

**Ce qui ferait changer la décision :** si les réservations rendent l'IA passive dans les parties mesurées (elle ne dépense jamais), les réservations deviennent **souples** (classe « coûteux » plutôt que « inabordable »), le changement de plan restant la voie normale.

Et son § « 8. Réponse à Q6 (2026-10-31, Raulnet) », que la guideline §6.3 cite pour la phase et l'horloge, mot pour mot :


**Tranché : la phase se dérive de la position ET de l'horloge du mode ; l'overtime est une phase à part entière.**

1. **Trois conditions de position**, telles que proposées au point 3 : classe de `N(s)`, revenu de runes atteint par rapport aux tours clés des Plays, état du portefeuille. Early / Mid / Late restent des étiquettes du coach posées dessus.
2. **Une quatrième condition, l'horloge du mode**, que la position ne voit jamais. Remarque de Raulnet : si le temps imparti est atteint sans que les points soient marqués, il faut un plan de jeu sur **deux tours au plus**. Dérivée de la position seule, la phase dirait « Mid » à un joueur qui n'a plus que deux tours, et le plan continuerait à viser le Victory Score alors que seul l'**écart de 2 points** compte encore (`07-5-3` §8).
3. **L'overtime l'emporte sur les trois conditions de position** : horizon forcé à deux tours ; objectif de position = l'écart de 2 points et non le Victory Score ; seuls les Plays **atteignables en deux tours** restent viables dans le portefeuille. C'est une phase de la grammaire du coach, pas une simple troncature d'horizon : un débutant doit l'entendre nommée.
4. **L'application porte une horloge de mode.** Le mode déclare un temps imparti et le nombre de tours d'overtime ; l'état porte le temps restant ou le drapeau overtime, lu par l'IA et le coach comme toute condition publique. Cela répond à la question laissée ouverte en `07-5-3` §8 (l'IA doit connaître le temps restant, et la décision change quand il est court).

**Conséquence pour le Playbook :** chaque Play déclare l'**horizon** dont il a besoin (nombre de tours entre sa condition d'entrée et son gain) : c'est ce qui permet de filtrer le portefeuille à l'overtime sans rien recalculer. À ajouter au schéma d'un Play (Q16), à côté des réservations d'étapes.

**Alternatives écartées :** *une contrainte d'horizon sans phase nommée* (même effet mécanique, mais le coach ne pourrait pas la dire) ; *reporter faute de règle écrite* (la règle de fin de temps est dans le règlement de **tournoi** du plugin (408.2, trouvé le 2026-11-01, `07-5-3` §9) : trois tours supplémentaires après le tour en cours, victoire à 2 points d'écart, sinon nulle ; ces valeurs restent des **paramètres du mode**, lues et jamais codées).

**Ce qui la renverserait :** si le mode joué par l'application n'est jamais chronométré, l'horloge reste déclarée mais inerte, et l'overtime n'existe qu'en revue de parties réelles.

`docs/etude/fiches/08-6-2-efficacite-de-sequence.md` (commit `f34bcdba`), § « 4. Décision et pourquoi », mot pour mot :


**Décision proposée :**
1. **L'unité de comparaison est la ligne** (suite d'étapes d'un ou plusieurs Plays, Q30), pas l'action seule : cela rejoint l'option de Q26.
2. **Le gain** d'une ligne est la variation de valeur d'état sur l'échelle de pertinence ancrée (`V(S_fin) − V(S_début)` en bandes), jamais un pourcentage.
3. **Le coût reste un vecteur** (`06-4-7`) : on **ne divise pas** par une somme. On compare deux lignes **dimension par dimension** : la ligne L1 **domine** L2 si son gain est au moins égal et son coût n'est supérieur sur aucune dimension. Sinon elles sont **non comparables** et le coach le dit au lieu de forcer un classement. Efficacité : *plus efficace / comparable / moins efficace / non comparable*.
4. **Le matchup est une suite de lignes alternées**, pas une valeur : l'historique de jeu en forme extensive est déjà porté par le Snapshot de l'IA (un état par événement) et par la plage de lignes adverses (`06-4-3`). Aucune structure nouvelle.
5. **Une carte de sideboard ou de deck se juge par la suite qu'elle change** : l'index par deck liste les **usages** d'une carte (Charm), et un usage se juge par la ligne qu'il ouvre. En Bo1 (Q10), cela vaut pour l'analyse de deck avant la partie.
6. **Pas de double comptage des points.** Le livre le précise : les points comptent **par la valeur d'état**, pas en plus. Le gain d'une ligne n'ajoute pas les points marqués à la valeur de l'état d'arrivée.

**Pourquoi :** la dominance respecte la décision du vecteur et reste lisible pour un débutant (« moins cher et au moins aussi bon ») ; elle évite une fausse précision qu'aucune calibration ne soutient. Elle dit aussi honnêtement quand deux séquences ne se comparent pas.

**Alternatives considérées :** *ratio gain / coût normalisé* (formule du livre) : refusé tant que les dimensions ne sont pas ramenées à une échelle mesurée ; *coût en tours seulement* : repoussé (le tour est une dimension parmi d'autres).

**Ce qui ferait changer la décision :** si la dominance laisse presque toujours « non comparable » dans les scénarios ; il faudra alors une règle de pondération par deck (poids du Playbook).

Et son § « 8. Réponse à Q34 (2026-11-01, Raulnet) — quand la dominance ne tranche pas », que la guideline §7.3 cite pour
les cinq étages, mot pour mot :


**Tranché : cinq étages, puis un tirage à graine.** Chaque étage ne parle que si le précédent est muet :

| Étage | Qui tranche | Ce qu'il compare |
|---|---|---|
| 1 | **dominance** (point 3) | gain au moins égal, coût supérieur sur aucune dimension |
| 2 | **alignement** (§3.8, étape 3 de Q13) | la ligne qui sert l'étape suivante du Play actif ou un plan viable du portefeuille ; une ligne qui sert aussi un second plan viable vaut davantage (*Flexibilité*) |
| 3 | **priorité des dimensions de coût du deck**, en **filet** | un rang des dimensions du vecteur (runes, cartes, tempo, flexibilité, engagement, développement perdu), donné par l'archétype (agro protège son tempo, contrôle protège ses cartes) ; jamais des poids ; ne s'active que si les scénarios montrent qu'il est nécessaire |
| 4 | **profil de l'IA** | départage entre options que le deck juge équivalentes (Q41, Q28) |
| 5 | **mémoire du deck** | parmi des options à égalité, celle qui a le mieux marché dans des situations semblables |
| recours | **tirage à graine** | calculé depuis (graine de la partie, numéro de décision / index du Snapshot), jamais pris dans un flux aléatoire partagé ; « première option » d'un ordre d'énumération stable **seulement** si aucune graine n'est disponible |

**Pourquoi cet ordre :** les étages 1 à 3 sont le **deck** (sa règle de valeur), le 4 le **profil**, c'est la composition tranchée en Q41 ; l'alignement passe avant toute opinion de coût parce que deux lignes égales se départagent d'abord par ce qu'elles servent (Raulnet, 2026-10-23). Le tirage à graine est préféré à la première option parce qu'il **diversifie** ce qu'une mémoire apprise par simulation explorerait (la première option ferait explorer toujours le même choix à 10 000 parties) tout en restant **rejouable** ; la graine est enregistrée avec la partie et le Snapshot.

**La mémoire du deck, cadrée en bloc :**
- (a) une **donnée de l'index par deck** (Q31), produite hors partie par un simulateur, **figée et versionnée** avec la version du deck et celle de la classification des cartes ;
- (b) indexée par une **signature de situation** (objectif de position, étape du Play, famille d'option), jamais par l'état complet, sinon aucun cas ne se répète ;
- (c) **départage seul** : une taille d'échantillon minimale est exigée, sous laquelle elle reste muette ; elle n'entre jamais dans une évaluation ;
- (d) le **coach le dit** : « à égalité, ce deck a mieux réussi avec… », un historique et non un raisonnement ;
- (e) **v1 : mémoire vide**, la chaîne s'arrête au tirage à graine ; la mémoire demande un simulateur et l'index par deck, elle vient après ;
- l'**étiquette du jeu d'adversaires** utilisé pour la simulation est enregistrée avec la mémoire, parce qu'une mémoire apprise contre des adversaires qui ne ressemblent pas aux vrais apprend un biais.

**Alternatives écartées :** *retirer l'étage 3* (gardé en filet précisément parce qu'il est une opinion : il ne s'active que si mesuré nécessaire) ; *profil avant alignement* (contredit Q41) ; *première option en dernier recours* (biais d'énumération) ; *mémoire par état complet haché* (muette) ; *pas de mémoire du tout* (c'est un départage et non un seuil : elle ne change aucune évaluation, seulement le choix entre égaux).

**Ce qui la renverserait :** si l'étage 3 s'active souvent dans les scénarios, c'est que l'alignement ne départage pas assez, et la définition d'un plan viable est à revoir avant d'ajouter des rangs.

Les ⚖️ n°2, n°3 et n°4 de la task-239 tels qu'ils étaient posés, confirmés par Raulnet le 2026-11-01 sur leur recommandation,
mot pour mot :

2. **La table des quatre profils de `.agent/ai.md`** (`attack_threshold`, `risk_tolerance`, `preferred_phase`) : garder
   ou retirer. **Recommandation : garder**, réintroduite pour ce qu'elle est : `.agent/database.md` dit que l'import des
   profils `design` reprend ses nombres de ce fichier — la retirer rendrait orpheline la provenance `design`. Seule la
   phrase « modifie le comportement global de l'arbre » tombe, et la colonne `preferred_phase` reçoit une note : « ne
   règle rien ».
3. **Le sous-arbre `AI/` de `.agent/architecture.md`** : le réécrire d'après la guideline §7.5 « Où cela vit », ou le
   réduire à `Decision/` sans détail. **Recommandation : d'après §7.5**, en six lignes au plus — l'arborescence cible est
   le seul endroit où un nouveau venu voit la forme avant le code, et la guideline a déjà tranché où chaque étage vit.
4. **Trois ADR ou un seul** : la guideline dit « chacun demande un ADR » et c'est **tranché par elle**, pas par cette
   task — trois.

## Origine

`docs/guideline-ia-coach.md` §11.2 (commit `fb461062`) ; `docs/etude/fiches/` (commit `f34bcdba`) ; `.agent/ai.md` avant
réécriture (commit `2d9a2182`) ; la task-239 (T1), consignée le 2026-11-01.
