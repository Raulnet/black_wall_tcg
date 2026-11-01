# Snapshot de l'IA et portefeuille de plans — note de conception

*2026-10-21 — **validée le 2026-11-01 par Raulnet** (relecture §10). Note issue de la discussion avec Raulnet ; elle n'est pas une fiche d'étude du livre. Elle révise §3.7 de `claude/ia-coach-reflexion.md` (Project) et touche les questions 5, 12, 16, 18, 19 et 20. Le nom « Snapshot de l'IA » est un **nom de travail**.*

## 1. D'où vient l'idée

L'IA doit sauvegarder son **playbook sur plusieurs tours**, et il peut changer **à chaque carte jouée** : l'adversaire peut réagir et modifier le jeu en cours. Le « snapshot de croyance » ne contenait que des déductions de l'historique public (régénérables). Un playbook suivi dans la durée contient des **engagements** qui dépendent des choix passés de l'IA : on ne peut pas les retrouver sans rejouer la partie avec les mêmes versions et la même graine.

## 2. Décision proposée : le Snapshot de l'IA

Un enregistrement dérivé, lié à l'historique du jeu, qui décrit **ce que l'IA sait du contexte** et **ce qu'elle projette face à cette connaissance**. Deux sections reliées :

| Section | Contenu | Nature | Durée de vie |
|---|---|---|---|
| **Connaissance** | cartes encore possibles dans la main adverse, plage de continuations, hypothèses sur les plans adverses encore viables, **croyance de second ordre** (ce que l'IA croit que l'adversaire croit) | déduite de l'historique public + decklists + cases d'information | **régénérable** pour une partie ; persistante entre parties pour le modèle de l'adversaire (Q12) |
| **Projection** | portefeuille de plans (rôles, viabilité, progression), jeu en cours et sa **ligne prévue à court terme** avec les réactions jugées plausibles, couches de bluff attachées | dépend des décisions passées de l'IA | **suite d'états à conserver** : rien ne la reconstruit sans rejouer la partie avec les mêmes versions et la même graine |

### 2.1 Unité : un état conservé entre chaque événement public

L'unité n'est ni le tour ni le point de décision : c'est l'**événement public** (carte jouée, réaction, passage de priorité). Chaque événement peut faire bouger la connaissance et invalider une précondition du jeu en cours. Après chaque événement, on conserve l'**état résultant**.

- **Pas de journal d'événements propre au snapshot de l'IA.** L'historique du jeu contient déjà les événements publics. Pour expliquer un changement, on compare l'état N-1 et l'état N et on lit l'événement N dans l'historique du jeu. Une promotion de plan ou un abandon de jeu se voit au changement de rôle ou de statut entre deux états.
- Le snapshot de l'IA porte donc un **indice d'événement** (lien vers l'historique du jeu), la version de la connaissance qui a motivé chaque changement, la version du Playbook et les identifiants d'étape.
- **Un état par événement** est le modèle logique. Le stockage physique (états complets, ou écarts avec points de reprise) est un détail d'implémentation, laissé à « forme compacte ».

### 2.2 Une non-information est une information

Un passage sans réaction est un événement. Il n'est pas consigné à part : son effet est dans l'état suivant.
- Face à un bluff, ne pas réagir augmente la confiance que l'adversaire a cru à la menace.
- C'est ambigu : l'adversaire a pu croire, ne pas pouvoir réagir, garder sa réponse, ou ne pas voir l'enjeu. Le livre traite « ne pas interagir » comme un indice faible (chapitre 4, asymétrie de l'inférence). Le bluff est donc noté **« probablement efficace » avec un niveau de confiance**, jamais « réussi ».
- La confiance dépend de la **capacité de réaction** prêtée à l'adversaire d'après la croyance : indice fort s'il avait les moyens de répondre, nul s'il n'en avait pas. Cette capacité est un **calcul à la mise à jour**, pas un champ stocké.
- Côté coach, en analyse niveau 3 : « il n'avait aucune réponse en main, ton bluff n'a rien testé » ou « il avait la réponse et ne l'a pas jouée, il t'a cru ».

### 2.3 Bluff : une couche attachée

Le bluff n'est pas un plan du portefeuille mais une **couche attachée** à un jeu ou à un événement (« cette séquence doit faire croire X »), avec sa condition de réussite (pas de réaction) et son statut (en cours, probablement efficace, démasqué). Cohérent avec la décision 3.2 (séparation Strategy / Behavior / Deception). *Proposé ; voir Q20.*

## 3. Le portefeuille de plans

Un bon stratège a **plusieurs plans** : A plan de jeu, B variante, C défense, plan de repli, etc. Trois niveaux à ne pas mélanger :

1. **Catalogue** (statique, Playbook JSON) : plans possibles du deck, leurs jeux et étapes.
2. **Portefeuille** (dynamique, dans le snapshot) : plans retenus pour cette partie, chacun avec un **rôle**, une **viabilité** (viable / menacé / endommagé / caduc) et une progression.
3. **Jeu en cours** : l'entrée du Playbook déroulée dans un plan (étapes, préconditions).

Statuts d'un jeu : **actif · suspendu** (temporisation, avec condition de reprise) **· abandonné** (avec motif) **· terminé**.

Les **rôles ne sont pas figés** : le Playbook donne les plans candidats et un ordre par défaut selon le matchup (prior de Q5) ; le mulligan compose le portefeuille de départ ; en partie, les rôles se réattribuent (B promu si A est endommagé ; repli quand la situation devient critique). À la **reprise** d'un jeu suspendu, les préconditions sont **revalidées**.

## 4. Lecture des options (précise le tableau de §3.8)

| Situation | Lecture |
|---|---|
| option alignée sur A et au-dessus du seuil | dérouler A |
| aucune sur A, une sur B au-dessus du seuil | **promouvoir B** |
| un autre plan au-dessus du seuil, A préservé | **temporisation** |
| aucune option au-dessus du seuil | situation critique : le **plan de repli** prend la main |

L'alignement se mesure par rapport à **plusieurs plans** (proche de la composante *Flexibilité* du livre, à vérifier au chapitre 9). Il reste une **composante séparée**, pas un coefficient multiplié dans la valeur.

À chaque événement, le jeu en cours est **revalidé** : si l'IA déroule une séquence et que l'adversaire réagit après la première carte, les préconditions de l'étape suivante sont revérifiées. La réaction est comparée à la plage prévue : dans la plage, rien à changer ; hors plage, mise à jour de la connaissance et signal de dégât au plan (déviation forcée du livre).

## 5. Conséquences

- **Règle 4 de §3.7 corrigée** : la connaissance est régénérable ; la projection est une suite d'états à conserver. Elle sert aussi le cas « et si » : bifurquer depuis un événement passé exige l'état du portefeuille à ce moment.
- **Le Snapshot de l'IA est une entrée de la décision de l'IA** (jamais des règles du jeu). Test d'invariance reformulé : même historique public et même projection, mains cachées différentes → même décision.
- **Le `PlaybookHandler` reste une fonction pure** : projection en entrée, décision et nouvelle projection en sortie.
- **Calcul** : la revalidation à chaque événement doit rester légère (préconditions peu coûteuses, mise à jour incrémentale de la connaissance) ; l'évaluation lourde est réservée aux vrais points de décision. Cela pèse sur Q16 et touche Q18.
- **Q5** : le prior de plan devient l'état initial du portefeuille. **Q12** : le modèle de l'adversaire inter-parties reste de la connaissance (par exemple « cet adversaire ne punit pas les bluffs »). **Q16** : le schéma d'un jeu doit inclure ce qui est sauvegardé.
- **Coach** : « ton plan A est menacé, B reste viable » ; « à la carte 2 l'adversaire a répondu par X, ce qui a cassé l'étape 3 ».
- **Bluff** : l'IA suppose un portefeuille chez l'adversaire (`R(S|O)` = hypothèse sur ses plans viables).

## 6. Questions ouvertes issues de cette note

- **Q18 — Frein à l'oscillation.** Qu'est-ce qui empêche de promouvoir B puis A en alternance ? À regarder avec le chapitre 5 (tempo).
- **Q19 — Vocabulaire et taille du portefeuille.** Rôles fermés ou lettres ? Nombre maximal de plans ? Rôles attribués par le Playbook, calculés, ou les deux ?
- **Q20 — Le bluff est-il une couche attachée ou un plan du portefeuille ?** Recommandation : couche attachée.
- **Nom** : « Snapshot de l'IA » à confirmer. **Stockage** : états complets ou écarts (détail d'implémentation).

## 7. Vérifications à faire (pas des questions)

- Granularité des snapshots de jeu aujourd'hui (le snapshot de l'IA se rattache à un indice d'événement).
- L'historique du jeu enregistre-t-il les **passages de priorité** et la fermeture des fenêtres de réaction ? Sinon la rejouabilité de la mise à jour par non-événement a un trou.
- Comment le règlement décrit-il les fenêtres de réaction dans une Chain ?

## 8. Compléments (2026-10-21, soirée)

- **Le coach propose, le joueur compare** : voir `2026-10-21-decouverte-de-jeux-et-bibliotheque-de-plays.md` §5. La projection d'un joueur humain n'est stockée nulle part et n'a pas à l'être.
- **Marqueur de contexte non anticipé** : indicateur posé sur l'état courant (aucune option alignée au-dessus du seuil, réaction hors plage, aucun Play applicable). Sans calcul. Sert de point d'entrée à la découverte de jeux.
- **Références de Plays** : le portefeuille référence des Plays par identifiant et **version** (en plus de la version du Playbook), pour que les états restent lisibles quand un Play commun évolue.

**Mise à jour du 2026-10-22 (règlement du dépôt)** : les passages de priorité (338.1.b, 339) et les fenêtres de réaction (338.1.a) existent bien dans le règlement ; la Chain est une zone publique (108.1.b). Il reste à vérifier **dans le code** que l'historique du jeu les enregistre. Voir `fiches/06-bilan.md`.

## 9. Complément du 2026-10-22 — plusieurs Plays pour un plan, plusieurs Plays actifs dans un même tour (Raulnet)

**Constat de Raulnet.** Appliquer un plan peut demander **plusieurs Plays**, et avec des pioches aléatoires, **plusieurs Plays peuvent devenir jouables au même tour**. Le modèle écrit jusqu'ici (un « jeu en cours » dans un plan) est donc **trop étroit**. *Proposition, en attente de validation.*

**Ce qui change.**
1. **Plan ↔ Play : relation plusieurs-à-plusieurs.** Un plan est servi par plusieurs Plays ; un Play commun peut servir plusieurs plans. Le Playbook porte ce lien.
2. **Plusieurs Plays actifs.** Le « jeu en cours » devient un **ensemble de jeux actifs**, chacun avec son statut (actif / suspendu / abandonné / terminé) et son étape. La projection garde cet ensemble à chaque état.
3. **La main décide quels Plays sont disponibles ce tour.** Les préconditions de chaque Play sont vérifiées contre la main et le plateau : plusieurs peuvent être satisfaites en même temps.
4. **Compatibilité entre Plays.** Deux Plays disponibles peuvent se **gêner** (mêmes runes, même unité, même champ de bataille) ou se **renforcer** (l'un habilite l'autre). Le Play porte donc ses **ressources de tour** et ses **exclusions / habilitations** envers d'autres Plays. Cela prolonge Q16 et Q22.
5. **L'option du tour est une composition.** Une option (ligne de jeu) peut enchaîner des étapes de **plusieurs Plays**, dans la limite des ressources du tour. La question de regroupement des actions en options (Q26) en est touchée.
6. **Alignement.** Une option est alignée si elle fait avancer **au moins un Play actif** d'un plan viable ; le coach peut dire quels Plays elle sert.
7. **Deux niveaux de bascule, un seul frein.** Changer de **Play à l'intérieur d'un plan** ne compte pas comme changer de plan : il est libre (c'est l'adaptation à la pioche). Le frein à l'oscillation (rigidité du deck, Q18) porte sur le **changement de plan**, pas sur le choix du Play.
8. **Pioche hasardeuse et croyance.** L'IA ne connaît pas sa pioche future : les Plays disponibles au prochain tour sont une **distribution**, pas un fait (calcul de probabilités de pioche, case du niveau 2). Un plan « robuste » est celui qui garde des Plays disponibles quelles que soient les pioches probables (lien avec la composante *Flexibilité*).

**Nouvelle question — Q30 (hors livre).** Comment un Play déclare-t-il ses **ressources de tour**, ses **exclusions** et ses **habilitations** envers d'autres Plays, et comment le moteur compose-t-il, parmi les Plays disponibles, l'ensemble qui rentre dans le tour ? À traiter avec Q16 et Q22.

**Q30 tranchée (2026-11-01, Raulnet) : réservations + liens nommés, composition par plan.**
1. **Ce qu'un Play consomme** se lit dans le **vecteur de réservations** de ses étapes (`04-2-2` : runes, cartes, tempo, souplesse, Might en base, information). Deux Plays qui réservent la même ressource se **gênent par construction** : rien à déclarer.
2. **Ce qui n'est pas une ressource** se déclare comme **lien nommé** entre Plays, dans le Playbook : une **exclusion** (deux Plays qui visent le même champ de bataille, ou dont l'un défait ce que l'autre construit) ; une **habilitation** (un Play dont l'achèvement rend un autre disponible). Les liens sont des données du Play, versionnées avec lui (Q16).
3. **Le moteur compose le tour dans l'ordre des plans viables** : il parcourt les plans par priorité (classes d'importance du deck, Q41), et ajoute chaque Play disponible qui **tient dans le budget restant** et n'est **exclu** par aucun Play déjà retenu ; une habilitation satisfaite rend disponible le Play habilité dans le même parcours. L'option du tour est l'ensemble retenu ; le coach dit quels Plays elle sert (point 6).
*Écartées :* réservations seules (un champ de bataille visé par deux Plays devrait être modélisé comme une ressource, ce qu'il n'est pas) ; un seul Play actif par tour (le détour de Q18 et l'adaptation à la pioche deviendraient impossibles dans le tour) ; reporter à Q16 (le schéma du Play reçoit ici deux champs de plus, réservations et liens, il n'a pas besoin d'être complet pour les accueillir).

### 9 bis. Détour et oscillation (Raulnet, 2026-10-22)

Le scénario normal : le joueur déroule son plan avec le Play A ; l'adversaire joue un contre qui crée de la pression ; le joueur passe à un Play B pour la réduire ; puis il **revient** à A pour reprendre le plan. C'est un **détour** (temporisation : A suspendu avec condition de reprise, revalidée au retour), pas une oscillation. L'oscillation, c'est alterner **sans cause** ou revenir **avant** que la condition soit remplie. Piste : une **hystérésis sur la pression** (seuil de départ plus haut que le seuil de retour), dont l'écart est réglé par la rigidité du deck (Q18). Non décidé.

**Q18 tranchée (2026-11-01, Raulnet) : cause-événement ET hystérésis, cumulées.** Une bascule de **plan** exige (1) un **événement nommé comme cause** (adverse, ou propre comme une pioche qui casse la séquence) ; sans cause, pas de bascule ; et (2) que la **pression** ait franchi la **classe haute** ; le **retour** au plan quitté n'est permis que si la pression est redescendue à la **classe basse** et que la condition de reprise du Play suspendu est revalidée. La **rigidité du plan**, donnée du deck en trois classes (*rigide / souple / flexible*), règle l'**écart** entre les deux classes : un deck rigide ne quitte qu'à pression forte et revient dès qu'elle est légère ; un deck flexible quitte plus tôt et revient plus tôt. Le frein ne porte jamais sur le choix du Play à l'intérieur d'un plan (point 7). *Écartées :* la cause seule (un deck flexible alternerait à chaque événement adverse) ; un nombre de tours minimum (seuil chiffré sans règle). *Le coach* lit une bascule de deck flexible comme un fait, pas une erreur ; il nomme l'oscillation quand une bascule n'a pas de cause ou qu'un retour précède la condition.


## 10. Relecture du 2026-11-01 (Raulnet)

**Vérifications dans le code (§7) :** le passage de priorité est une **action** du moteur (`ChainProcess::PASS_PRIORITY`, `chain:pass_priority`), et toute décision d'un siège, passer compris, laisse une ligne du journal des décisions avec ses alternatives (`.agent/database.md`, `session_decisions`) ; les snapshots de jeu sont écrits **à la tâche**. L'historique porte donc le non-événement, et la rejouabilité de la mise à jour par non-événement n'a pas de trou. Le règlement avait été vérifié le 2026-10-22 (§8).

**Validé :**
1. **Le Snapshot de l'IA** (§2) tel qu'écrit : Connaissance régénérable, Projection conservée, un état par événement public, pas de journal propre, versions enregistrées (évaluateur, croyance, Playbook, Plays, classification des cartes). **Le nom est gardé** : il dit le lien à un snapshot de jeu et l'appartenance à l'IA. Le stockage (états complets ou écarts) reste un détail d'implémentation.
2. **Le portefeuille** (§3, §4) : trois niveaux, viabilité en quatre classes, statuts d'un jeu, rôles réattribués en partie, revalidation à chaque événement, table de lecture des options ; avec le §9 déjà tranché (Q30) et le frein de Q18 (§9 bis).

**Q19 tranchée : quatre rôles fermés, pas de maximum.** *principal / variante / défense / repli*, attribués par le Playbook selon le matchup (prior de Q5) puis réattribués en partie ; le nombre de plans d'un portefeuille est celui que le Playbook du deck déclare, aucun plafond choisi. Le coach parle en rôles, jamais en lettres (« ton plan de repli »). *Écartées :* des lettres sans rôle (le coach ne pourrait rien nommer) ; un plafond (un seuil sans règle).

**Q20 tranchée : le bluff a deux formes, et les deux existent.**
- **Une couche attachée** à un jeu ou à un événement (§2.3) : « cette séquence doit faire croire X », avec sa condition de réussite, son statut (en cours / probablement efficace / démasqué) et une confiance **calculée à la mise à jour** depuis la capacité de réaction prêtée à l'adversaire, jamais stockée. C'est la forme que Q35 encadre (gain gratuit sur une ligne déjà retenue).
- **Un plan du portefeuille**, quand l'archétype du deck est **construit sur l'asymétrie d'information** : les cartes **Hidden** (règle 811) en sont la forme directe, une carte posée face cachée à un champ que l'on contrôle, dont l'adversaire connaît l'**existence** mais pas la **valeur**. Exemple de Raulnet : les decks Evelynn jouent leur jeu sur des cartes cachées (vérifié dans le corpus : *Evelynn, Entrancing* se cache et déplace une unité ennemie quand elle est jouée face cachée ; *Evelynn, Consuming* se prépare et gagne de la Might quand une carte est jouée face cachée ; *Evelynn, In Control* marque un point en tenant avec une carte face cachée ; 62 impressions du corpus mentionnent Hidden). Là, cacher n'est pas une couche posée sur un autre plan : c'est **l'étape du Play**, dont la valeur se lit à profondeur 1 (Reaction gagnée, coût ignoré, point marqué) **et** dans l'incertitude imposée à l'adversaire. Lien avec Q40 : la carte cachée est l'une des quatre lectures par champ de bataille ; avec `06-4-7` : c'est la plage représentée rendue matérielle par la règle.
- **Ce que ça change :** la couche attachée reste hors du portefeuille ; le plan « jeu caché » entre au catalogue comme tout plan, avec ses Plays ; Q35 n'est pas contredite (l'étape « cacher » est choisie pour sa valeur à profondeur 1, l'effet de croyance est un gain en plus). Le coach distingue « il bluffe » (couche) de « son deck joue caché » (plan).
