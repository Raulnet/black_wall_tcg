# Guideline — L'IA stratégique et le coach

*Rédigée le 2026-11-01, à la sortie de l'étude du livre (`docs/etude/`). Elle **décide** ; le pourquoi de chaque décision, les alternatives écartées et ce qui la renverserait sont dans la fiche citée (`docs/etude/fiches/`). Elle est écrite dans le dépôt, et non dans le Project, parce qu'un fichier hors dépôt ne survit à rien (`docs/tasks/README.md`). Elle précède la roadmap (`.agent/roadmap.md`, phase 3) et les tasks (`docs/tasks/`), qui recopient ce qui engage et ne rouvrent pas ce qu'elle tranche.*

**Portée.** La couche de décision du siège CPU de Riftbound et le coach qui relit une partie : ce qu'un siège lit, ce qu'il croit, comment il choisit, ce qu'il enregistre, et comment la même machine explique une décision après coup. Le moteur de règles (`Game/` hors `Decision/`), le plateau et le front sont hors périmètre : ils sont des frontières, et cette guideline n'y change rien.

**Prérequis.** Le moteur de tour, les sièges, les snapshots par tâche, le journal des décisions (`session_decisions`), les politiques par genre d'attente (`Game/Decision/`), le scorer linéaire et ses poids à provenance (`heuristic_weights`), le dériveur de playbook v1 et l'index d'interactions existent. Cette guideline **les étend** ; elle ne les remplace pas.

**Sources.** Le livre *The Mathematics of Winning Positions* (M. Ferreira, 2026), étudié en 45 fiches validées ; le règlement de jeu et le règlement de tournoi de Riftbound (`src/Plugin/Riftbound/document/`, révision 2026-10-09) ; le code du dépôt au 2026-11-01 ; les décisions de Raulnet consignées dans les fiches et les quatre notes de conception (`docs/etude/notes/`). Le texte du livre est protégé : rien n'en est recopié ici.

**Vocabulaire.** Celui du dictionnaire de l'étude (`docs/etude/dictionnaire-termes.md`, 95 termes validés) ; le schéma des données reprend le catalogue des variables (`docs/etude/variables.md`). Un terme qui n'y est pas n'entre dans le code que par une fiche.

---

## 0. Ce que ce document décide

1. **Le coach est le produit.** Le même code calcule en partie et explique en revue ; il n'existe pas de seconde implémentation. Ce qui ne peut pas être expliqué ne peut pas être joué.
2. **L'objet évalué est l'état stratégique**, un composite jamais stocké : la vue du siège, la Connaissance et les termes dérivés. L'unité de valeur est l'**état d'arrivée** d'une option, puis la distribution de ses futurs en classes, jamais le coup.
3. **La décision est une chaîne à quatre étages** : les portes terminales, l'espace de décision `D(S)`, la comparaison des lignes en cinq étages puis un tirage à graine, et le profil de qualité qui explique sans décider.
4. **Le deck filtre, le profil départage.** Aucun nombre ne traverse la frontière entre la fonction objectif du deck et les poids du profil d'IA.
5. **Tout seuil est une donnée** du deck ou du mode, versionnée ; une constante dans le code qui influence une décision est un défaut.
6. **L'IA ne voit jamais la main adverse ni l'ordre des decks.** Un champ caché est absent, jamais vide. Le niveau « état complet » n'existe qu'en analyse.
7. **Le Playbook est une donnée interprétée par un service**, dérivée de l'étude du deck puis confrontée, et compilée en un index du deck que la décision lit.
8. **Le Snapshot de l'IA** porte ce que l'historique public ne permet pas de retrouver : la projection (portefeuille, Plays en cours, couches de bluff). Il est une entrée de la décision, jamais des règles.
9. **Les scénarios scriptés** sont le jeu de test : déterminisme par construction, graine `null`, réservés aux tests. Le cas d'Utrecht est la première position de référence.
10. **Chaque décision et chaque Snapshot de l'IA enregistrent leurs versions** : évaluateur, service de croyance, Playbook, Plays, classification des cartes, cases d'information, graine.

---

## 1. Vocabulaire fermé

Les termes ci-dessous sont ceux du dictionnaire ; ils se lisent exactement ainsi dans le code, les schémas et les traces.

| Terme | Ce que c'est | Ce que ce n'est pas |
|---|---|---|
| **Plan de jeu** | l'intention, le *pourquoi* ; à branches conditionnelles | une séquence scriptée |
| **Play** (jeu) | une séquence d'étapes réutilisable, avec préconditions, réservations, horizon, liens | une carte ou une action |
| **Playbook** | la composition, par deck, des Plays qui mènent ses plans ; le *comment* | du code |
| **Index du deck** | le Playbook compilé : par carte, ses usages | une seconde source |
| **Séquence** | une suite d'engagements d'un joueur | la **Chain**, qui est la pile du règlement |
| **Archétype** | ce que le deck est, dérivé puis confronté | une étiquette écrite à la main |
| **Objectif** (de position) | pousser ou tenir, propriété de l'état | une propriété du deck |
| **Rôle** | la place d'un plan dans le portefeuille : principal, variante, défense, repli | un trait de l'IA |
| **Profil** | la personnalité de l'IA : attitude, orientation | une règle de valeur |
| **Fonction objectif** | la règle de valeur du deck, toujours écrite en entier | un score |
| **Phase** | dérivée de la position et de l'horloge du mode ; **Early / Mid / Late** sont des étiquettes du coach | le numéro de tour |
| **Lecture** | un fait d'état fondé sur une règle, sans opinion | un terme dérivé |
| **Terme de système** | un fait dérivé par l'évaluateur, en classes | une feature |
| **Connaissance** | ce que l'IA infère de l'historique public | l'état de jeu |
| **Projection** | ce que l'IA a décidé de poursuivre | une croyance |
| **Bluff** | une couche attachée à un jeu, ou un plan du portefeuille fondé sur l'asymétrie d'information (Hidden, règle 811) | une étiquette posée après coup |
| **Scénario scripté** | une partie à pioches écrites, graine `null`, verdict attendu | une partie simulée |

---

## 2. Deux contextes d'évaluation et les cases d'information

### 2.1 `PlayGame` et `AnalyseGame`

| Contexte | Ce qu'il lit | Qui l'appelle |
|---|---|---|
| **`PlayGame`** | la vue du siège, sa decklist, la decklist adverse si la case est cochée, la Connaissance, la Projection | le siège CPU en partie ; le coach en revue au niveau du joueur |
| **`AnalyseGame`** | l'état complet ; il fournit une vue de siège **par composition**, jamais par héritage | la revue de niveau 3, l'analyse de renforcement, la découverte par simulation |

Le calcul de niveau 3 a son propre contrat, **inaccessible depuis le chemin de décision**. Un test tient la frontière : aucune classe de `Game/Decision/` ne dépend d'une classe du contexte d'analyse. C'est l'extension de l'[ADR 0065](adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md) : la décision lit une vue, et la vue d'un siège ne contient pas ce que la règle lui cache.

**Vérifié dans le code (2026-11-01)** : les politiques lisent des vues par décision (`MulliganView`, `ReactionView`, `ChoiceView`, `AfterStateView`…), et la fabrique de la vue du mulligan dit que l'ordre des decks, la main adverse et la graine lui sont inaccessibles. La guideline du contrôleur de tour (Project, §8) disait l'inverse ; elle est corrigée le 2026-11-01.

### 2.2 Les cases

L'information est paramétrée **par cases**, en deux familles avec dépendances : *information* et *calcul*. Les « niveaux » sont des préréglages :

| Niveau | Cases cochées | Usage |
|---|---|---|
| 1 | sa decklist, sa main, l'information publique | un débutant ; la référence « mémoire limitée » (N dernières cartes du trash) en est une variante |
| 2 | niveau 1, plus la decklist adverse, le comptage des cartes vues, les probabilités de pioche | l'IA normale ; la référence équitable pour juger un humain |
| 3 | l'état complet | analyse seulement ; **jamais cochable en partie** |

**Publics, vérifiés au règlement** : taille de la main et du deck, trash, bannissement, bases et champs de bataille, runes, contenu de la Chain, zone du champion, zone des légendes, l'existence d'une carte cachée (811) et d'un équipement déployé (830), le nombre de cartes changées au mulligan. **Privés** : la main, l'ordre du deck principal et du deck de runes. La decklist adverse n'est **jamais** une information publique : c'est une case du niveau 2.

**Une decklist** est celle de la règle 103 : une légende championne, un deck principal d'au moins 40 cartes dont le champion choisi, douze runes, les champs de bataille du mode. Le mode est le **Bo1** ; le Bo3 est repoussé.

### 2.3 Le test d'invariance

Même historique public, même Projection, mains cachées différentes → **même décision**. C'est le test qui prouve 2.1 : il se joue en scénario scripté (§9) et il est le premier test de toute politique nouvelle.

---

## 3. Le service de croyance et le Snapshot de l'IA

### 3.1 Le service de croyance

Un service dédié, côté plugin, produit la **Connaissance** à partir de trois entrées et de rien d'autre : l'historique public, les decklists connues selon les cases, les cases cochées. Deux modes d'appel, une logique : **incrémental** en partie, **recalcul** depuis l'historique en analyse. Il est une fonction pure de ses entrées ; le snapshot de jeu ne stocke ni Connaissance ni Projection.

### 3.2 Le Snapshot de l'IA

Un enregistrement **dérivé**, lié à l'historique du jeu, en deux sections :

| Section | Contenu | Durée de vie |
|---|---|---|
| **Connaissance** | cartes possibles de la main adverse ; **plage de continuations** : lignes adverses compatibles (Plays adverses), chacune avec sa plausibilité en classes, mises à jour indépendamment, sans somme ni dominante (`06-4-3`) ; hypothèses sur les plans adverses viables ; croyance de second ordre (la plage représentée) | régénérable pour une partie ; persistante entre parties pour le modèle d'un adversaire (**Q12 ouverte** : durée et données personnelles) |
| **Projection** | portefeuille de plans ; Plays en cours et ligne prévue à court terme avec les réactions plausibles ; couches de bluff ; marqueur de contexte non anticipé | **conservée** : elle dépend des choix passés de l'IA et ne se déduit pas de l'historique |

**Unité : un état par événement public**, sans journal propre ; on compare l'état N-1 et l'état N, et l'événement N se lit dans l'historique du jeu. **Vérifié** : le passage de priorité est une action (`chain:pass_priority`) et toute décision laisse une ligne du journal, donc le non-événement est rejouable.

**Sans catalogue pour la légende adverse**, la plage contient **trois familles génériques** (pression sur les champs de bataille, qualité de ressources à long terme, combo différé), qui sont des Plays du magasin ; la croyance n'est jamais vide (`06-4-3` §8). Le seuil de plausibilité `ε` est **absolu**, frontière de bande, donnée du deck (§10).

**Mise à jour** : chaque événement adverse est classé *conforme / remplace / refuse / évitée* contre la ligne normale de chaque hypothèse ; l'évidence est **signée et en classes** : une action conforme pèse peu, remplacer la ligne ou refuser une ligne profitable pèse beaucoup (`06-4-5`, `06-4-6`). Ne pas réagir est un indice faible, pesé par la capacité de réaction prêtée à l'adversaire, calculée à la mise à jour et jamais stockée.

### 3.3 Le portefeuille de plans

Trois niveaux : le **catalogue** statique (les Plays du Playbook) ; le **portefeuille** dynamique, où chaque plan a un **rôle** parmi quatre valeurs fermées (*principal / variante / défense / repli*, sans plafond par rôle) et une **viabilité** en quatre classes (*viable / menacé / endommagé / caduc*) ; les **Plays en cours** avec un statut (*actif / suspendu / abandonné / terminé*). Les rôles sont attribués par le Playbook selon le matchup à la mise en place, puis réattribués en partie ; les préconditions sont revalidées à chaque événement et à la reprise d'un Play suspendu. Le prior du Playbook est l'état initial du portefeuille ; le mulligan le compose.

**Plusieurs Plays dans un tour** (`07-bilan`, Q30) : ce qu'un Play consomme se lit dans ses **réservations** ; ce qui n'est pas une ressource (même champ visé, l'un ouvre l'autre) est un **lien nommé** entre Plays, d'exclusion ou d'habilitation. Le tour se compose dans l'ordre des plans viables, en ajoutant chaque Play disponible qui tient dans le budget restant et n'est pas exclu.

**Frein à l'oscillation** (note snapshot §9 bis, Q18) : une bascule de **plan** exige une **cause-événement nommée** ET que la pression ait franchi la **classe haute** ; le retour n'est permis que si elle est redescendue à la **classe basse** et que la condition de reprise est revalidée. La **rigidité du plan** (*rigide / souple / flexible*, donnée du deck) règle l'écart entre les deux classes. Changer de Play à l'intérieur d'un plan est libre ; suspendre, réduire la pression puis revenir est un **détour**, pas une oscillation.

### 3.4 Le bluff

Deux formes, toutes deux portées par la Projection :

- une **couche attachée** à un jeu ou à un événement, avec un statut (*en cours / probablement efficace / démasqué*) et une confiance calculée ; jamais « réussi » ;
- un **plan du portefeuille**, quand l'archétype est construit sur l'asymétrie d'information ; les cartes **Hidden** (811) en sont la forme directe : l'adversaire connaît l'existence de la carte, pas sa valeur.

**En v1, une ligne de bluff n'est choisie que si elle est déjà la meilleure à profondeur 1** (`09-7-5` §8) : le bluff est un gain gratuit, jamais la raison du choix. La **profondeur épistémique** est 1 par défaut, 2 seulement sous la règle d'arrêt de la fiche ; la **pression par représentation** partage cette mécanique (`07-5-2`).

---

## 4. La chaîne de construction offline

Un seul sens de dépendance, chaque maillon figé par version (note `2026-10-22-chaine-de-construction-ast-index-deck`) :

```
règles d'une carte ──► AST (fidèle au texte) ──► index général des cartes ──► analyse du deck ──► Playbook ──► index du deck
                        ast:generate              index:build (à élargir)      automatique v1     derive       (à écrire)
```

| Maillon | Contenu | État |
|---|---|---|
| **AST** | la carte telle qu'elle est écrite | existe (`riftbound:ast:generate`) |
| **Index général** | dérivé de l'AST sans le modifier : coût, sources de ressources avec déclencheur, forme, durabilité, condition et restriction d'usage, famille d'effet, vitesse ; **une légende se cherche par son tag de champion**, jamais par son nom | `InteractionIndex.json` en est une partie (chaînes, facette de mécanique) ; **à élargir** |
| **Analyse du deck** | KPI, chaînes, familles ; **automatique dès la v1**, la confrontation valide | existe pour le mulligan (`playbook:derive`) ; à étendre aux Plays |
| **Playbook** | la donnée lue par un humain (§5) | `formatVersion: 1` existe, borné au mulligan ; v2 à écrire |
| **Index du deck** | le Playbook **compilé** : `Resources/Decks/{slug}.index.json`, dérivé, suivi dans git, dont le **diff est le garde** | à écrire |

La décision lit des champs précalculés ; **elle ne retraduit jamais l'AST en partie**. Un changement de l'AST qui déplace un index se voit au diff des fichiers suivis, comme la ligne de base de l'analyse de deck (`resources/deck-baseline/`).

---

## 5. Play, Playbook, magasin des Plays

### 5.1 Le Play

Une unité réutilisable, en données, côté plugin. Forme indicative, le schéma JSON est livré par la task qui l'écrit :

```jsonc
{
  "id": "pressure-two-battlefields",      // identifiant stable
  "version": 3,                            // épinglée par les Playbooks qui le référencent
  "scope": "common",                       // common (préconditions génériques) | dedicated (un deck)
  "status": "validated",                   // discovered | candidate | validated | integrated | discarded
  "horizon": 2,                            // tours ; un Play dont l'horizon ne tient pas dans l'horloge est caduc
  "steps": [
    {
      "id": "deploy",
      "preconditions": [...],              // vocabulaire du catalogue des variables, validé à la compilation
      "reservation": {"energy": 3, "power": 1, "cards": 1, "might": 0}   // vecteur sur les dimensions du coût
    }
  ],
  "normalLine": {"keyTurns": [2, 3]},       // la ligne attendue et ses tours clés (06-4-4)
  "responses": {"clean": [...], "hindered": [...], "punitive": [...]},    // 08-6-4
  "links": [{"to": "hold-base", "kind": "excludes"}, {"to": "...", "kind": "enables"}],
  "abandonWhen": [...]
}
```

Une **réservation** est un vecteur, jamais un nombre (`04-2-2`). La **ligne normale** et ses **tours clés** servent à la fois à notre Projection et, pour les Plays adverses, à la plage de continuations.

### 5.2 Le Playbook (v2)

Référence des Plays par identifiant **et version épinglée** ; porte la liaison au deck, le rôle de chaque Play dans les plans, et les données du deck que la décision lit :

| Donnée | Rôle dans la décision | Fiche |
|---|---|---|
| **classes d'importance** du deck (par archétype et objectif de position, jamais chiffrées) | le filtre par dominance (§7.3, étage 1) | `04-2-1` §8 |
| **priorité des dimensions de coût**, en filet | étage 3 de la comparaison | `08-6-2` §8 |
| **rigidité du plan** | écart des classes du frein | note snapshot §9 bis |
| **`θ`**, frontière de bande de pertinence, **constante en v1** | `D(S)` | `07-5-1` §8 |
| **`ε`**, frontière de bande de plausibilité, absolue | la plage | `06-4-3` §10 |
| **attitude face au risque**, classe de l'archétype | lecture de la menace et du premier entrant | `07-5-4` §8 |
| prior de plan | état initial du portefeuille | §3.3 |

**Origine : dérivée puis confrontée** ([ADR 0037](adr/0037-le-cycle-du-plan.md)). L'archétype et les plans sortent de l'étude du deck ; une étiquette écrite à la main est une hypothèse. Chaque valeur du Playbook se trace à une mesure (`derivedFrom.values`, comme aujourd'hui) ; **aucun seuil choisi**. Le `formatVersion: 1` courant (entrées `{criterion, chains, combos, against}`) reste lisible : la v2 l'**englobe** et la relecture d'une v1 reste exacte.

### 5.3 L'index du deck

Par carte, ses **usages** : un usage = la référence à un Play et à l'étape qu'il sert, plus ses préconditions résolues et **validées à la compilation contre les cases d'information** (un usage qui lirait une information cachée est refusé à la compilation). *Charm* a deux usages parce qu'il sert deux Plays. Le Playbook reste ce qu'un humain lit ; l'index est ce que la décision lit.

### 5.4 Le magasin des Plays et la découverte

Le **magasin** est un dossier de données côté plugin ; seuls les Plays `validated` ou `integrated` **et référencés par un Playbook** servent en partie. Cycle de vie : *découvert → candidat → validé → intégré*, ou *écarté* avec motif. **L'IA propose, le concepteur valide.** Un candidat porte sa séquence et son snapshot (la preuve), son contexte (deck, matchup, cases, versions), ses conditions, son origine. Un Play dédié devient commun après test sous chaque deck concerné.

Trois chemins de découverte : en partie, un **marqueur de contexte non anticipé** posé sans calcul ; en parties humaines, un coup réussi non proposé (cause « plan absent ») ; hors partie, une simulation depuis un snapshot dont les informations cachées viennent **de la croyance, jamais de la vérité**. L'abstraction séquence → Play est humaine au début (note `2026-10-21-decouverte-de-jeux-et-bibliotheque-de-plays`).

Les **trois familles de séquences récurrentes** (`08-6-4`) sont les premières graines du catalogue et les lignes génériques de repli de la plage adverse.

---

## 6. L'évaluateur : termes nommés

### 6.1 Trois natures

La liste nommée est celle du catalogue des variables ; un terme nouveau passe par une fiche. Trois natures, et une frontière : **une feature est une lecture, un poids est une opinion** (`.agent/ai.md`) ; aucun terme dérivé n'entre dans les lectures.

| Nature | Définition | Termes | Forme |
|---|---|---|---|
| **Stocks** | lectures d'état fondées sur une règle, en différence « moi moins lui » | points ; cartes en main ; Might ; **présence en base** ; **par champ de bataille** : unités, Might engagée, carte cachée (811), équipement déployé (830) | exacte |
| **Flux** | variation d'un stock entre deux états de l'historique sur une fenêtre | revenu de runes, cartes piochées, points, Might posée par tour ; revenu attendu au prochain tour (2 + ramp **visible**) | classes *accélère / stable / ralentit* |
| **Termes de système** | dérivés par l'évaluateur depuis les lectures, la plage et le Playbook | souplesse `\|D(S)\|` ; pression ; inévitabilité ; qualité de main ; carte active / latente / morte ; classe de réalisation et convertibilité ; retard de reconstruction ; tempo de points `N(s)` ; phase ; alignement ; largeur de plage ; dégât au plan | classes |

**La fenêtre d'un flux** est **un tour** par défaut et les **tours clés du Play actif** quand il y en a un : deux classes côte à côte, jamais une moyenne (`05-3-3` §8).

**La présence par champ de bataille** se lit **par lieu** (deux en Duel), en **quatre lectures séparées** jamais pondérées entre elles (`03-1-1` §8). L'agrégat `on_board` courant de `StateReading` est à scinder en présence en base et présence par lieu ; conquérir et tenir sont deux options à coûts différents, jamais deux valeurs d'une lecture.

### 6.2 Les termes de système, en une ligne chacun

- **`A(S)`** : toutes les actions légales, générées par le plugin. **`D(S)`** : celles dont la valeur atteint `θ`. **Souplesse** : `|D(S)|`, après regroupement des actions en options (§7.2).
- **Pression** : le rétrécissement de `D(S)` adverse, lu sur la plage de lignes adverses (`07-5-2`).
- **Inévitabilité** : classes *le temps me favorise / neutre / le favorise*, par comparaison à l'**état neutre** où chacun continue sans forcer (`08-6-1` §8).
- **Qualité de main** : part des cartes en main qui servent une étape d'un Play viable dans l'horizon, en classes (`04-2-1`).
- **Carte active / latente / morte** : selon les Plays viables (`05-3-1`).
- **Classe de réalisation** et **convertibilité** (*sûre / probable / fragile / hors horloge*) d'un avantage : deux colonnes, jamais une somme (`05-3-4`).
- **Retard de reconstruction** adverse : le plus petit nombre de tours tel que les runes adverses disponibles couvrent le coût payé pour la puissance retirée ; classes *0 / 1 / 2 et plus* ; un **maximum connu**, tout étant public (`07-bilan`, Q27).
- **Tempo de points** `N(s)` : distance à la victoire, paramétrée par le mode (`07-5-3`).
- **Alignement** : la ligne sert l'étape suivante du Play actif ou un plan viable ; composante séparée, jamais un coefficient.
- **Largeur de plage** et **dégât au plan** : dérivés de la Connaissance (`06-4-4`, `06-4-6`).

### 6.3 Phase et horloge du mode

La **phase** se dérive de la position et de l'horloge, jamais du numéro de tour (`04-2-2` §8) : classe de `N(s)`, revenu de runes atteint par rapport aux tours clés des Plays, état du portefeuille, et **horloge du mode**. L'**horloge** est **globale à la partie**, une seule variable d'état. L'**overtime** est une phase à part entière qui l'emporte sur les trois autres conditions : la règle est celle du règlement de tournoi (408.2 ; variante 408.4 en élimination directe), le joueur dont c'est le tour finit son tour puis trois tours supplémentaires ; victoire à deux points d'écart, sinon nulle. En overtime, l'horizon est forcé à deux tours, l'objectif de position est l'écart de deux points, seuls les Plays dont l'horizon tient restent viables. Ces valeurs sont des **paramètres du mode**, lues et jamais codées.

### 6.4 L'échelle

La valeur d'une option est un **niveau absolu et indépendant**, ancré par **bandes**, jamais une part d'un total, jamais une probabilité, jamais normalisé (`02-9`). Chaque indicateur déclare son **échelle native** ; la pertinence des options a une échelle commune grossière, **0-10 à titre provisoire**, ramenée à 0-5 si un test d'accord entre relecteurs la trouve trop fine. Un **coefficient de lecture** est de l'affichage seul. **Q17 ouverte** : les positions de référence qui ancrent les bandes restent à constituer au-delà d'Utrecht (§9.4).

---

## 7. La décision : une chaîne à quatre étages

Combinaison des trois pistes du livre, chacune à son étage, Q13 fermée (`12-9-17`, `07-5-1`, `08-6-2`, `11-9-3`).

### 7.1 Étage 1 — les portes

Quatre portes ordonnées, chacune muette avant la précédente : **victoire forcée** → **défaite à empêcher** → **légalité et arithmétique** (dont la règle du dernier point, 473.1.b) → **audit de réponse**.

Le **balayage terminal** s'active quand `N(s) ≤ 1` pour soi (porte 1) ou pour l'adversaire à son prochain tour (porte 2). Il est **borné par le but** (seules les actions qui rapprochent d'un point entrent dans l'arbre) et **par le budget du tour** (une branche s'arrête quand les réservations sont épuisées), **jamais par un nombre de nœuds**, et répond *trouvé* ou *non trouvé*, jamais « interrompu ».

L'**audit de réponse** classe sur les ressources publiques adverses : *aucune réponse possible / limitée / ouverte*, plus **« incertain »** quand aucune rune n'est prête mais que la plage contient des cartes à coût nul ou que notre séquence déclenche un effet adverse. Incertain **ne bloque pas** et se dit (`12-9-17` §8).

### 7.2 Étage 2 — l'espace de décision

`D(S)` = les options dont la valeur atteint `θ`. Compter `|D|` demande de regrouper les actions en **options**, en trois niveaux (`07-bilan`, Q26) : (1) les équivalences mécaniques, éliminées par le plugin ; (2) le regroupement par **étape de Play** ; (3) hors Play, le regroupement par la classification de l'**index général**, un groupe « non classé » n'étant jamais écarté.

### 7.3 Étage 3 — la comparaison des lignes

Cinq étages, chacun muet avant le précédent, puis un recours (`08-6-2` §8) :

| Étage | Critère | Source |
|---|---|---|
| 1 | **dominance** : gain au moins égal, coût supérieur sur aucune dimension du vecteur ; puis les **classes d'importance** du deck | la fonction objectif du deck |
| 2 | **alignement** : la ligne qui sert l'étape suivante du Play actif ou un plan viable ; une ligne qui sert aussi un second plan vaut davantage | le portefeuille |
| 3 | **priorité des dimensions de coût**, en filet | le Playbook |
| 4 | **profil de l'IA** : attitude et orientation, poids `heuristic_weights` | le profil |
| 5 | **mémoire du deck** : ce qui a le mieux marché en simulation dans des situations semblables, indexée par signature de situation, avec échantillon minimal et étiquette du jeu d'adversaires ; **vide en v1** | les simulations |
| recours | **tirage à graine** depuis (graine de la partie, numéro de décision), jamais un flux partagé ; « première option » d'un ordre stable **seulement sans graine**, donc dans les scénarios scriptés | — |

**Le deck filtre, le profil départage** (`04-2-1` §8) : les étages 1 à 3 sont le deck, l'étage 4 est le profil, et aucun nombre ne traverse la frontière. L'optimiseur règle l'étage 4 sans toucher aux trois premiers. La **menace** se lit au pire cas et le **premier entrant** à l'espérance ; l'attitude face au risque qui déplace ces lectures est une classe de l'**archétype** (`07-5-4` §8). Le **levier d'interprétation** est le dernier critère et ne contourne jamais les portes (`09-7-5`).

**Lecture du portefeuille** : option alignée sur le principal au-dessus de `θ` → dérouler ; aucune sur le principal, une sur la variante → promouvoir ; un autre plan au-dessus de `θ`, principal préservé → temporisation ; aucune option au-dessus de `θ` → situation critique, le repli prend la main, et le coach le dit.

### 7.4 Étage 4 — le profil de qualité explique

Sept composantes en classes (*état, conversion, information, souplesse, restriction, alignement, risque*), jamais une somme, et quatre sorties : la ligne préférée, les composantes qui portent le verdict, l'hypothèse décisive, la condition de renversement (`11-9-3`, `14-15-controle`). **Il explique, il ne décide pas** : si l'explication contredit la chaîne, c'est la chaîne qui a un défaut à nommer, jamais le profil qui l'emporte.

### 7.5 Où cela vit

La chaîne est une **politique de phase principale** de plus dans le catalogue existant (`MainPhasePolicy`, `ReactionPolicy`, `ShowdownPolicy`…), nommée, résolue par `RiftboundSeatPolicyResolver` depuis le `behaviour` du siège ([ADR 0087](adr/0087-un-behaviour-designe-un-profil-complet.md) : un `behaviour` est un profil complet, une politique par genre d'attente). Elle lit des vues et le Snapshot de l'IA, jamais le plateau. Le repli, quand un deck n'a pas de Playbook v2, est une politique **nommée** et se lit dans `decided_by`, comme `deck_plan` le fait aujourd'hui. Les noms de services (`PlaybookHandler`, service de croyance, évaluateur, arbitre) sont des noms de travail : la task les fixe.

---

## 8. Le coach

### 8.1 Trois niveaux, à la demande

(1) les options ; (2) le pourquoi, en **bandes** (coup serré / coup clair) ; (3) le comment, en nombres et en décomposition par termes nommés. Un niveau développeur (trace brute) reste hors parcours. Les valeurs ne sont jamais des probabilités de victoire.

### 8.2 Le gabarit de sortie

Cinq lignes (`11-9-1`) : l'état, l'objectif, les futurs de chaque ligne (*propre / gênée / punitive*), la composante qui porte le verdict, l'hypothèse qui l'inverserait. La dernière phrase est toujours en langage de jeu, sous la forme du **verdict conditionnel** : « préférer A parce que… ; confiance (faible / moyenne / forte) parce que… ; renverser si… ». Les huit questions de la checklist (`10-8-1`) donnent l'ordre de la trace, chacune adossée à un terme du moteur ; au niveau 1 n'apparaissent que celles dont la réponse change l'option.

### 8.3 La revue

- Le coach juge **la décision avec l'information que le joueur avait**, jamais le résultat (`10-8-2`). La **mauvaise victoire** se teste par classes : plausibilité de la punition contre coût et gain.
- Il propose en premier le **tour de rétrécissement** (`10-8-4` §8) : la première décision du joueur à partir de laquelle son `|D(S)|` est de classe « plus étroit » que celui de l'adversaire sur **deux décisions consécutives**. La distance entre ce tour et la défaite est une **mesure** publiée en revue.
- Puis il classe l'erreur parmi **sept classes** : état, objectif, conversion, information, pression, rôle, **hiérarchie** (résoudre un futur alors que la position contenait un résultat terminal).
- Un écart au Playbook n'est jamais une erreur par défaut ; il explique en **problèmes récurrents** plutôt qu'en cartes, et nomme le problème avant la carte (`09-7-1`, `09-7-3`).
- **Le coach propose, le joueur compare** : il présente les plans viables du portefeuille et les options qui les servent ; aucune déclaration de plan n'est demandée. « Mon plan n'était pas proposé » alimente la découverte (§5.4).
- Un désaccord où le joueur réussit est un **cas d'étude** : le moteur rejoue en testant hasard, information cachée et erreur adverse ; le concepteur tranche *terme manquant* ou *plan absent* ; chaque cas entre dans le jeu de non-régression. Le détail se construit **à la revue, si le joueur le demande**, jamais par passe automatique.
- La **communication des ressources** se lit en deux colonnes : résultat visible, message de ressources (induites, préservées, force du retour) (`09-7-2`).

### 8.4 Ce que le Snapshot de l'IA rend visible

Ce que l'IA croyait à côté de ce qui était vrai (niveau 3) ; l'état du portefeuille (« ton plan A est menacé, B reste viable ») ; ce que valait une non-réaction ; si une observation aurait changé le choix ; si un deck est difficile à lire (largeur de plage) ; la distinction entre « il bluffe » et « son deck joue caché ».

### 8.5 L'apprenant

Pas de modèle d'apprenant en v1 : la liste des **termes déjà vus**, chaque terme expliqué à sa première apparition, et les trois niveaux. Ce profil est une donnée personnelle (Q12). L'**émulation de comportement** est la lecture des deux axes du profil sur un joueur réel : un départage, jamais une évaluation.

---

## 9. Scénarios scriptés et jeu de test

### 9.1 Deux contrats à écrire côté moteur

Le **déterminisme par construction** est réservé aux tests unitaires et fonctionnels, et la **graine y est `null`** ; en production et en simulation, la graine reste la seule source d'aléa (`Boardgame`, un flux par opération nommée). **Vérifié** : aucun contrat remplaçable de source de pioche n'existe, mais le modèle des **entrées déclarées** existe (`DeclaredMulliganPolicy`, `extraDrawsByTurn`). Il en faut deux, **inaccessibles en partie** :

| Contrat | Ce qu'il déclare | Où il se lit |
|---|---|---|
| **source de pioche** | l'ordre du deck principal et du deck de runes, écrit dans le scénario | la mise en place et les pioches |
| **politique déclarée d'actions** | la liste des actions par décision, nommée par son contenu | `decided_by`, comme les politiques nommées |

### 9.2 Le format d'un scénario

Celui du protocole (`11-9-6`) : une position figée (depuis le début ou depuis un snapshot) ; deux lignes réalistes au moins ; le triplet *propre / gênée / punitive* par ligne ; le profil attendu ; le **verdict** ; l'historique des révisions. Le test porte à deux niveaux, **verdict** et **explication** : une bonne réponse pour une mauvaise raison est signalée. L'IA sous test ne voit que `PlayGame`.

Usages : le test d'invariance (§2.3), les non-événements, les positions de référence, la validation du coach, la preuve des Plays candidats.

### 9.3 Les premiers cas

Les trois scénarios de `10-8-3` ; *Charm* sous deux decks ; **Utrecht-A** (placement) et **Utrecht-B** (ligne terminale), dont les deux légendes sont dans le corpus sous leur titre seul (*Emperor of the Sands*, tag Azir ; *Herald of the Arcane*, tag Viktor).

### 9.4 Les listes d'Utrecht et les positions de référence

Les **huit listes du top 8 d'Utrecht** sont déposées hors dépôt (`.local/deck_utchect/`, format riftbound.gg). Vérifié le 2026-11-01 : chacune est complète dans le corpus (40 cartes de deck principal, 12 runes, 3 champs de bataille, une légende), aucune carte manquante. Elles **ne sont pas au format du dépôt** : pas de sections, un code `SET-NNN` à la place du nom, un en-tête `Side Board:`, et `Champion - Titre` là où le corpus écrit `Champion, Titre` et nomme une légende par son titre seul.

Il faut donc **un service de conversion et d'import** du format riftbound.gg vers le format de `RiftboundDeckListParser` (décision Raulnet, 2026-11-01) : résolution par `publicCode`, section déduite du type de la carte (légende, champ de bataille, rune, deck principal, sideboard), **champion choisi** = l'unité du deck principal qui porte le tag de champion de la légende. Deux ⚖️ pour la task : le cas de deux unités candidates au champion, et l'entrée ou non des huit listes dans `Resources/Decks/` (la ligne de base passerait de 38 à 46 decks, et `playbook:derive` les lirait).

Ces listes sont la matière des **positions de référence** (Q17) : des parties jouées par Raulnet, leurs snapshots, et une relecture par une seconde personne pour le test d'accord sur les bandes.

---

## 10. Enregistrement et versions

Chaque décision et chaque Snapshot de l'IA portent : la version de l'**évaluateur**, du **service de croyance**, du **Playbook** et des **Plays** épinglés, de la **classification des cartes** (l'index général), la **graine**, les **cases d'information**. `session_decisions.detail` les porte comme il porte aujourd'hui `plan = {slug, version}` et `scores` ; `decided_by` porte le couple politique × profil. Le Core stocke sans lire.

Toute donnée qui influence une décision est **versionnée et tracée à une mesure** (`derivedFrom.values`) ou à une **provenance** (`heuristic_weights.provenance`). Un seuil (`θ`, `ε`), une classe (rigidité, attitude), une priorité (dimensions de coût) sont des données du deck ; les paramètres de l'horloge sont des données du mode.

---

## 11. Ce que le dépôt a déjà arbitré, et ce que cette guideline remplace

### 11.1 Arbitrages tenus

| Arbitrage | Où |
|---|---|
| mécanique et décision découplées : `Game/` applique des valeurs, `Game/Decision/` lit des vues, `Service/GameSetup/` arbitre | [ADR 0065](adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md) |
| un `behaviour` désigne un profil complet, une politique par genre d'attente | [ADR 0087](adr/0087-un-behaviour-designe-un-profil-complet.md) |
| les poids sont injectés, jamais écrits dans une politique ; `uniform` est le seul comparable ; la provenance compte | `.agent/ai.md`, `.agent/database.md` |
| le défaut ne nomme pas un profil `measured` | [ADR 0090](adr/0090-le-defaut-ne-nomme-pas-un-profil-measured.md) |
| le plan d'un deck se dérive puis se confronte ; aucun seuil choisi | [ADR 0037](adr/0037-le-cycle-du-plan.md), [ADR 0038](adr/0038-le-critere-qui-nomme-la-chaine.md) |
| `POST /advance` fait un pas ; le client donne le rythme | `.agent/routing.md` |
| un snapshot par tâche ; pas de structure `events[]` ; le journal des décisions dit le pourquoi | `.agent/database.md` |
| le CPU refuse par défaut une réponse optionnelle au résultat négatif | [ADR 0158](adr/0158-le-cpu-refuse-par-defaut-une-reponse-optionnelle-au-resultat-negatif.md) |

### 11.2 Ce que cette guideline remplace dans la doctrine écrite

Trois passages de la doctrine courante décrivent une IA que l'étude a écartée. Ils ne sont pas réécrits ici : chacun demande un ADR et une réécriture au présent de son fichier (`.agent/conventions.md` § « Où va l'historique »), c'est un ⚖️ de la roadmap (§13).

| Doctrine écrite | Ce que l'étude décide | Fiche |
|---|---|---|
| `.agent/ai.md` : un `BehaviorTree` à cinq priorités, une phase par numéro de tour, un `CardScorer` en produit de modificateurs | la chaîne à quatre étages (§7) ; la phase par la position et l'horloge (§6.3) ; le scorer linéaire existant **reste l'étage 4** et rien d'autre | `12-9-17`, `04-2-2`, `08-6-2` |
| `docs/PROJECT_GUIDELINES.md` §6 : « le game plan est un profil de poids » ; §8 : une matrice de poids par couple d'archétypes, interpolée par une distribution | le deck filtre par classes d'importance, le profil départage ; la Connaissance porte des **hypothèses de plans** avec plausibilité, jamais une interpolation de poids | `04-2-1` §8, `06-4-3` |
| `docs/PROJECT_GUIDELINES.md` §7 : un moteur de recherche Maxn / Expectiminimax / PIMC | **profondeur 1 par défaut**, le balayage terminal borné par le but et le budget ; une recherche plus profonde n'entre qu'après la confrontation et par une fiche | `09-7-5`, `12-9-17` §8 |

Le `Legend` comme prior précoce (§6 du même document) et la lecture en **différentiel** des résultats de self-play (§8) restent vrais et sont repris ici (§2.2, §3.2, §7.3 étage 5).

---

## 12. Invariants

Chaque invariant est tenu par un test nommé dans la task qui le livre.

| Id | Invariant |
|---|---|
| RFT-IA-001 | Aucune classe de `Game/Decision/` ne lit l'état complet ; `AnalyseGame` est inaccessible depuis le chemin de décision. |
| RFT-IA-002 | Même historique public, même Projection, mains cachées différentes → même décision (test d'invariance). |
| RFT-IA-003 | Un champ caché est absent de la vue, jamais vide ni nul. |
| RFT-IA-004 | Aucun terme dérivé n'entre dans les lectures ; aucune lecture ne porte d'opinion. |
| RFT-IA-005 | Aucun nombre ne traverse la frontière deck / profil : les étages 1 à 3 de la comparaison ne lisent pas `heuristic_weights`, l'étage 4 ne lit pas les classes d'importance. |
| RFT-IA-006 | Aucun littéral numérique qui influence une décision n'est dans le code ; `θ`, `ε`, les classes et les priorités viennent du Playbook, les paramètres de l'horloge du mode. |
| RFT-IA-007 | Le balayage terminal n'a pas de borne en nœuds ; il répond trouvé ou non trouvé. |
| RFT-IA-008 | Le Snapshot de l'IA n'est lu par aucune classe de `Game/` hors `Decision/` ; le snapshot de jeu ne le contient pas. |
| RFT-IA-009 | Un Play non `validated` ou non référencé par un Playbook ne sert jamais en partie. |
| RFT-IA-010 | Un usage de l'index du deck qui lirait une information non cochée est refusé à la compilation. |
| RFT-IA-011 | La source de pioche déclarée et la politique déclarée d'actions sont refusées hors d'un contexte de test (graine non nulle). |
| RFT-IA-012 | Toute décision du CPU porte `decided_by` et les versions (§10) ; un repli est une politique nommée. |
| RFT-IA-013 | La relecture d'un Playbook v1 par le lecteur v2 rend exactement ce que v1 disait. |
| RFT-IA-014 | Une bascule de plan sans cause-événement nommée est refusée ; un retour sous la classe haute est refusé. |
| RFT-IA-015 | Le profil de qualité ne modifie jamais la ligne choisie ; il la décrit. |

---

## 13. L'existant : conserver, mettre à jour, refaire

| Existant | Verdict | Pourquoi |
|---|---|---|
| vues par décision (`MulliganView`, `ReactionView`, `MainPhaseView`, `AfterStateView`…) | **conserver** | elles tiennent 2.1 par construction |
| `ActionFeature` (neuf lectures d'action) et `LinearFeatureScorer` | **conserver**, comme étage 4 | une feature est une lecture ; le profil départage |
| `StateReading` (`points`, `hand`, `might`, `on_board`) | **mettre à jour** | `on_board` se scinde en présence en base et présence par lieu, quatre lectures |
| `BestAfterStatePolicy` (un pas plus loin sur une copie, ADR 0103) | **conserver** | c'est la formule tronquée au premier pas ; l'état d'arrivée est bien l'unité évaluée |
| `DeckPlaybook` `formatVersion: 1`, `DeckPlaybookLoader`, `KeepsForPlanPolicy` | **mettre à jour** | la v2 englobe la v1 ; le mulligan reste un critère du Playbook |
| `RiftboundSeatPolicyResolver`, `deck_plan`, le repli nommé | **conserver** | la chaîne est une politique de plus, résolue de la même façon |
| `against: null` dans le playbook | **remplacer** | le plan affronté est une hypothèse de la Connaissance, pas un champ du Playbook |
| `InteractionIndex.json`, facette de mécanique | **conserver et élargir** | une partie de l'index général |
| `riftbound:game:measure`, `mulligan:measure`, `mulligan:oracle` | **conserver** | la confrontation ; chaque task les rejoue |
| `session_decisions.detail` (`scores`, `plan`) | **étendre** | les versions de §10 |
| `riftbound:ai:optimize` | **conserver** | il règle l'étage 4 et rien d'autre |

---

## 14. Ordre de construction

Chaque étape est testable seule, et chaque task rejoue `riftbound:game:measure` et publie l'écart, même nul. L'ordre est celui des dépendances, pas une préférence.

0. **Préalables** : le convertisseur riftbound.gg → format du dépôt et l'import des huit listes d'Utrecht (§9.4) ; les trois ADR de §11.2 et la réécriture au présent de `.agent/ai.md` et de `PROJECT_GUIDELINES.md` §6-8.
1. **Étage information** : `PlayGame` / `AnalyseGame` comme contrats, les cases, le service de croyance avec les trois familles génériques, la source de pioche et la politique déclarée d'actions, le test d'invariance, Utrecht-A et Utrecht-B en scénarios.
2. **Chaîne offline** : l'index général élargi, le schéma du Play et du Playbook v2, l'index du deck, les versions de classification.
3. **Évaluateur** : les lectures par lieu, les flux, les termes de système, l'horloge du mode dans l'état et les paramètres du mode, la phase ; les portes et `D(S)` ; la comparaison en cinq étages et le tirage à graine. La lisibilité prime sur la force.
4. **Plans** : le portefeuille, les réservations, les liens et l'horizon, le frein, la composition du tour.
5. **Snapshot de l'IA et coach** : la Projection conservée, le modèle adverse, le bluff en deux formes, le gabarit de sortie et le profil de qualité, la revue (tour de rétrécissement, sept classes), les cas d'étude ; le magasin des Plays et la découverte par simulation ; la mémoire du deck en dernier.

---

## 15. Ce qui reste à trancher ⚖️

À poser à Raulnet au cadrage de la task concernée, jamais tous d'avance :

1. **Q12** — durée de conservation du modèle d'un adversaire humain et protection de ses données (étape 5).
2. **Q17** — les positions de référence au-delà d'Utrecht : quelles parties, qui relit (étape 3, avant le test d'accord sur les bandes).
3. **Les huit listes d'Utrecht dans `Resources/Decks/`** ou dans un dossier de test à part : la ligne de base et le dériveur les liraient (étape 0).
4. **Le champion choisi** quand deux unités du deck principal portent le tag de la légende (étape 0).
5. **Les trois ADR de §11.2** et la forme de la réécriture de `.agent/ai.md` (étape 0).
6. **La forme de l'enveloppe de résultat Core** (nom du terme, valeur, échelle, statut, raison en clé) et le nom des contrats `PlayGame` / `AnalyseGame` (étape 1).
7. **Le nom et le découpage des services** du plugin : service de croyance, interpréteur du Playbook, évaluateur, arbitre (étapes 1 à 3).
8. **L'échelle 0-10 ou 0-5** après le test d'accord (étape 3).
9. **Le passage à la profondeur 2** et la règle d'arrêt, après la confrontation seulement (après l'étape 5).

---

*Les fiches citées en forme courte (`04-2-1`, `12-9-17`…) sont dans `docs/etude/fiches/`, index `docs/etude/fiches/README.md` ; les questions `Q n` sont celles du document de réflexion du Project (`ia-coach-reflexion.md`, réécrit le 2026-11-01), qui renvoie à la même fiche.*
