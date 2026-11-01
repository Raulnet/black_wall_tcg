# Riftbound AI — Guide de construction du projet

> Document vivant. Il synthétise les décisions d'architecture prises et sert de référence
> pour que chaque nouvelle brique reste cohérente avec les principes posés ici.
> À mettre à jour à chaque décision structurante — pas seulement à la fin.

## 1. Contexte du projet

- **Nature** : R&D personnelle, local, non-commercial. Aucune contrainte de scalabilité,
  sécurité multi-tenant ou charge production — la priorité est la qualité architecturale
  et l'explicabilité, pas la performance à grande échelle.
- **Produit visé** : plateforme en ligne pour apprendre et jouer à des TCG. Premier jeu
  cible : **Riftbound**.
- **Stack technique** : PHP 8 / Symfony 8.
- **Besoin central** : un mode solo contre une **IA déterministe** — explicitement pas un
  LLM. L'objectif n'est pas seulement de jouer, mais de pouvoir dire *pourquoi* l'IA a
  choisi telle carte ou telle séquence, et de faire progresser l'IA (et le joueur humain)
  via des snapshots de partie rejouables.

## 2. Principes directeurs (non négociables)

Ces principes ont émergé au fil des décisions et doivent contraindre tout ajout futur :

1. **Déterminisme avant tout.** Aucune décision de l'IA ne doit dépendre d'un modèle
   opaque. Toute valeur produite (score, poids, decision) doit être une fonction pure et
   traçable de features explicites.
2. **Vocabulaire fermé, jamais de texte libre à deviner plus tard.** Chaque concept de
   jeu (effet, event, mot-clé, zone, symbole) doit référencer un identifiant d'un des
   dictionnaires validés — jamais une chaîne libre accompagnée d'une liste de
   "candidats" à désambiguïser en aval. C'est la leçon de l'échec du premier essai de
   `CardAst.schema.json` (généré par LLM) : un arbre de *syntaxe* anglaise générique
   (verbe/objet/complément, anaphores, candidats) n'est pas un arbre *sémantique* de
   jeu, et déplace l'ambiguïté au lieu de la résoudre.
3. **Chaque hypothèse de design est adossée à un numéro de règle exact.** Si une
   hypothèse ne peut pas être vérifiée dans le texte des règles, elle doit être marquée
   explicitement comme hypothèse ouverte (voir §11), jamais implémentée comme si elle
   était confirmée.
4. **Versionner systématiquement.** Chaque artefact dérivé (dictionnaire, `CardAst`,
   `CardKnowledge`, profils de poids) porte un `schemaVersion` et, quand il dérive d'un
   autre artefact, un `computedFromXVersion`. Objectif : détecter la péremption sans y
   penser manuellement.
5. **Séparer strictement l'offline (analyse) du runtime (calcul en partie).**
   `CardKnowledge` (métriques de carte, graphe de synergie) est calculé une fois, hors
   contexte de partie. Le `Layers resolver` (stats effectives), l'`EffectExecutor` et la
   fonction d'évaluation runtime tournent en direct pendant une partie. Ne jamais
   confondre les deux : l'un décrit le potentiel d'une carte, l'autre l'état réel du jeu.
6. **Indexer, ne jamais comparer exhaustivement.** Toute analyse à l'échelle du pool de
   cartes (potentiellement des milliers de cartes) doit passer par un index inversé
   (clé `provides`/`requires` → cartes), jamais par une boucle imbriquée carte × carte.
   La comparaison exhaustive n'est acceptable qu'à l'échelle d'un deck (40+8 cartes).
7. **Geler les versions de l'IA, ne jamais tuner en continu.** L'auto-amélioration par
   self-play doit produire des versions figées et versionnées, évaluées contre toute une
   population de versions passées — jamais seulement contre la dernière — pour éviter le
   cycle non-transitif (pierre-papier-ciseaux) inhérent à un métagame de TCG.
8. **La simulation prime sur l'heuristique à la main.** Chaque fois que c'est possible,
   une valeur (synergie entre cartes, valeur d'une boucle) doit être obtenue en rejouant
   l'`EffectExecutor` sur des états contrefactuels plutôt qu'assignée arbitrairement.

## 3. Vue d'ensemble des couches

| # | Couche | Statut | Rôle |
|---|---|---|---|
| 0 | Connaissance (dictionnaires + `CardAst`) | Dictionnaires audités et corrigés ; schéma `CardAst` à refaire (le premier essai est rejeté) | Vocabulaire fermé et structure exécutable des cartes |
| 1 | Analyse de carte (`CardKnowledge`) | Conçue, pas codée | Métriques standalone + graphe d'interaction/synergie/cycles |
| 2 | Deck & game plan | Conçue, pas codée | Détection d'archétype, profil de poids associé |
| 3 | Moteur de décision runtime | Conçue, pas codée | Features → évaluation → recherche → décision + trace |
| 4 | Matchup & meta | Conçue, pas codée | Adaptation à l'adversaire, sideboard, self-play/population |
| 5 | Snapshot / Replay | Conçue, pas codée | Reproductibilité, renforcement IA, comparaison humain/IA |

Ce document détaille chaque couche dans les sections suivantes.

## 4. Couche 0 — Connaissance

### 4.1 Dictionnaires (`Resources/Knowledge/`)

État actuel, tous corrigés et audités contre le texte des règles :

- `Lexicon.json` — tokens canoniques + alias, purgé des termes étrangers au jeu
  (`cast`, `block`, `search`, `bounce` supprimés/renommés).
- `SymbolDictionary.json` — mapping token → rendu visuel.
- `EffectDictionary.json` — vocabulaire fermé des effets de carte (**40 entrées**). Croisé
  avec les actions de jeu 409-445 : concordance complète à deux exceptions documentées,
  `445. Pay` sans `effectId` et `return`/`place_in_zone` sans action nommée.
- `EventDictionary.json` — vocabulaire fermé des triggers (**48 entrées**, incluant
  `conquered`/`held`, absents du premier jet malgré leur rôle central dans le scoring).
  **L'autorité est l'enum `$defs.EventId` de `CardAst.schema.json`** ; ce fichier la décrit
  en prose et lui est identique, dans le même ordre. Il a été écrasé une fois par le contenu
  de l'`EffectDictionary` sans que rien ne le signale — voir `CLAUDE_CODE_HANDOFF.md` §8 (annexe ; point d'entrée : `CARDAST.md`).
- `KeywordDictionary.json` — **26 entrées pour 25 mots-clés** de la section 800 (`mighty` s'y
  ajoute légitimement : la règle 707 en fait une *description*, pas un mot-clé du glossaire).
  Le croisement dictionnaire ↔ règlement est ce qui a révélé l'absence de `Quick-Draw` de
  l'index des règles — à garder comme référence de rigueur.
- `GrammarDefinition.json` — patrons de composition texte → AST (29 règles, incluant les
  coûts composés, absents du premier jet malgré leur prévalence dans les cartes réelles).
- `GameStructure.json` — structure de partie, zones, phases, scoring.

**Règle de maintenance** : toute nouvelle carte qui introduit un effet, un trigger ou un
mot-clé non couvert par ces dictionnaires doit d'abord faire grandir le dictionnaire
concerné — jamais être absorbée comme cas particulier dans le parseur ou dans l'AST.

### 4.2 `CardAst` — à concevoir (le premier essai est invalidé)

Erreurs identifiées dans le premier schéma (généré par LLM) à ne pas reproduire :

- Un mot-clé, un verbe d'action, une zone ne doivent **jamais** être stockés comme texte
  libre + liste de candidats (`lexicalSymbol { text, candidates }`). Ils référencent
  directement l'id du dictionnaire concerné (enum fermé).
- Les auto-références ("this", "it", "me") ne nécessitent pas de résolution d'anaphore
  générique (NLP) — l'ensemble des référents possibles dans un TCG est fermé et minuscule
  (soi-même, cible choisie n°1/2, contrôleur, adversaire). Un enum de rôles suffit.
- Un arbre de syntaxe anglaise (sujet/verbe/complément) peut rester un artefact
  intermédiaire jetable du pipeline de parsing, mais **jamais** le `CardAst` canonique
  stocké et consommé en aval.
- Les nœuds de coût composés (plusieurs coûts séparés par des virgules dans une seule
  clause) doivent être représentables nativement — c'est le format dominant des vraies
  cartes (`Assembly Rig`, `Garbage Grabber`, `Vi Destructive`).
- Les nœuds "modificateur" (Might Bonus, buff arithmétique) doivent porter une référence
  explicite à la **layer** dans laquelle ils s'appliquent (voir §7.3) et à leur nature
  (augmentation/diminution, continue/ponctuelle) — pas juste `amount`/`property` neutres.

## 5. Couche 1 — Analyse de carte (`CardKnowledge`)

Calcul **offline**, indépendant de toute partie en cours. Une commande console idempotente
(`riftbound:knowledge:compute-cards`) parcourt les `CardAst` et écrit le résultat.

### 5.1 Métriques standalone

| Dimension | Dérivée de |
|---|---|
| Tempo | trigger OnPlay/statique vs Deathknell/Level/gated |
| Efficacité de coût | ratio effet produit / coût payé (table de conversion coûts non-ressource → équivalent Energy, à valider empiriquement via self-play) |
| Card advantage | effets DRAW nets moins coûts Discard/Recycle |
| Contrôle de board | Deal/Kill/Banish/Stun pondérés par la menace neutralisée |
| Génération de ressources | effets RESOURCE (Add, Channel) |
| Exposition à la variance | flag `isDeterministic()` remonté des nœuds RNG |
| Flexibilité | présence de nœuds Choice |

### 5.2 Graphe d'interaction — détection typée, pas de tag-matching plat

Une interaction entre deux cartes doit être classée par le **slot AST** qui matche, pas
par une simple intersection de tags :

| Type | Slots AST comparés |
|---|---|
| Trigger-enabling | `effect` de A produit un event que `trigger` de B écoute |
| Condition-enabling | `effect` de A crée un état que `condition` de B vérifie |
| Target-enabling | `effect` de A crée un objet qui entre dans `targetType` de B |
| Cost-enabling | `effect` de A remplit une ressource/zone que `cost` de B consomme |
| Keyword-composition | `effect` de A accorde un keyword qui change la fenêtre de jeu de B |
| Replay | `effect` (ou `cost`) de A fait revenir B dans une zone jouable, donc l'effet de B se refait : rejouée, B est un nouvel objet (124) ; un sort rejoué s'exécute une seconde fois (359.3.d) — [ADR 0156](adr/0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md) |

### 5.3 Indexation (obligatoire au-delà de quelques dizaines de cartes)

1. Construire une fois, sur tout le pool, un index inversé clé `provides`/`requires` →
   liste de cartes (O(n), une passe par carte).
2. Pour un deck donné, ne construire le graphe qu'à partir des cartes de ce deck, via des
   lookups dans l'index — jamais de comparaison exhaustive à l'échelle du pool.

### 5.4 Valeur de synergie — simulation contrefactuelle, pas heuristique à la main

```
synergie(A, B) = Eval(baseline + A + B) − Eval(baseline + A) − Eval(baseline + B) + Eval(baseline)
```

Calculée en rejouant l'`EffectExecutor` en mode simulation (sans effet de bord réel) sur
les états contrefactuels, puis en lisant la fonction d'évaluation runtime (§7.2). La
correspondance typée (§5.2) sert uniquement de filtre pour savoir quelles paires méritent
d'être simulées — jamais de source de valeur en soi.

### 5.5 Combos à N cartes et détection de boucles

- Le même principe s'étend à des chaînes de 2-3 cartes via une simulation à horizon
  limité, réservée aux clusters déjà repérés par le filtre structurel.
- Un **cycle** dans le graphe d'interaction (A→B→C→A) se détecte par un algorithme de
  graphe standard (DFS/back-edges ou Tarjan SCC) — jamais en essayant de dérouler la
  boucle.
- Chaque cycle détecté est ensuite testé par un **bilan de flux de ressource net sur une
  itération** : si le bilan est positif/nul sur toutes les ressources qui limiteraient la
  répétition, la boucle est considérée non bornée. Sinon, elle se chiffre comme une
  chaîne finie classique (§5.4).
- **Une boucle non bornée n'est pas automatiquement un état terminal.** Si le défenseur
  dispose d'une réponse `Reaction` légale dans les fenêtres de priorité rouvertes à
  chaque itération de la boucle (rule 312.2.d, 813), le nœud de recherche doit modéliser
  un petit sous-jeu à 2-3 branches (interrompre maintenant / laisser converger puis
  évaluer / ne jamais interrompre) plutôt qu'un court-circuit direct. Ce n'est un vrai
  court-circuit terminal que si aucune réponse n'est disponible.
- Aucune règle officielle ne couvre la gestion des boucles infinies dans le texte de
  règles actuel (vérifié, absent) — le moteur doit s'en prémunir indépendamment du
  règlement.

## 6. Couche 2 — Deck & game plan

- Signaux d'archétype dérivés du deck (agrégation des `CardKnowledge`) : centre de
  gravité de la courbe d'Energy, densité Hunt/Assault (aggro/Conquer) vs
  Vision/Predict/Draw (control/Hold), concentration de paires à haute synergie avec
  courbe basse (combo).
- Le **Legend** (la 41ᵉ carte) sert de **prior précoce** sur l'archétype adverse, avant
  toute carte jouée — à dériver offline (table Legend → distribution d'archétypes
  typiques dans le méta courant), affiné en direct ensuite.
- Le deck **filtre** par ses classes d'importance, le profil de l'IA **départage**
  ([guideline §7.3](guideline-ia-coach.md#73-etage-3--la-comparaison-des-lignes)) ; ce qui sort de
  cette analyse est un ensemble d'**hypothèses de plans** avec leur plausibilité
  ([guideline §4](guideline-ia-coach.md#4-la-chaine-de-construction-offline),
  [§5](guideline-ia-coach.md#5-play-playbook-magasin-des-plays)) — [ADR 0164](adr/0164-le-plan-d-un-deck-est-une-hypothese-avec-plausibilite.md).
- `GameStructure.json` déclare `Legend Zone.visibility` en `"Public Information"` : c'est ce
  qui donne à l'inférence par Legend son fondement légal dans le modèle de zones.

## 7. Couche 3 — Moteur de décision runtime

### 7.1 Pipeline

`Inputs (AST + état de jeu)` → `portes` → `espace de décision D(S)` → `comparaison des lignes en cinq
étages, puis tirage à graine` → `profil de qualité (action + trace)` — la chaîne de la
[guideline §7](guideline-ia-coach.md#7-la-decision--une-chaine-a-quatre-etages), [ADR 0165](adr/0165-profondeur-1-par-defaut.md).

### 7.2 Ce que la décision parcourt

- Fonction d'évaluation = somme pondérée de features lisibles, jamais une boîte noire.
- La décision regarde à **profondeur 1** par défaut : elle compare les lignes du tour, et seul le
  **balayage terminal** des portes descend dans un arbre, quand le score est à portée — borné par
  le but et par le budget du tour, jamais par un nombre de nœuds
  ([guideline §7.1](guideline-ia-coach.md#71-etage-1--les-portes)). Entre options égales, le recours est un tirage
  à graine (graine de la partie, numéro de décision). La profondeur 2 n'entre qu'après la
  confrontation et par une fiche ([guideline §15](guideline-ia-coach.md#15-ce-qui-reste-a-trancher)) —
  [ADR 0165](adr/0165-profondeur-1-par-defaut.md).
- Le jeu a des composantes RNG explicites, **toutes liées au mélange/ordre, jamais à un
  choix de résultat** (vérifié contre le texte des ~950 cartes du corpus : aucune carte
  n'introduit de hasard dans son propre effet) :
    1. **Ordre des joueurs** (rule 116) — méthode aléatoire équitable pour déterminer qui
       commence.
    2. **Sélection du Battlefield en setup** (rule 480.5) — chaque joueur choisit
       aléatoirement 1 de ses 3 Battlefields apportés en deck-building.
    3. **Mélange initial des decks** (rule 115) — Main Deck et Rune Deck, séparément.
    4. **Recycle multiple** (rule 417.5) — quand 2+ cartes sont Recycled simultanément,
       elles vont au fond du Main Deck dans un ordre aléatoire *entre elles* (pas un
       mélange complet du deck).

  Les nœuds concernés sont identifiés via le flag `isDeterministic()` posé sur les nœuds
  AST dès la conception initiale : c'est ce que le replay (§9) lit pour savoir où le hasard
  a tranché.

  **`rngSeed`** : la graine de départ d'un générateur pseudo-aléatoire (PRNG) — un nombre
  qui détermine entièrement la suite de tirages qu'il produira. Même seed → même séquence,
  à chaque exécution. C'est ce qui rend les 4 sources de hasard ci-dessus **reproductibles**
  plutôt qu'aléatoires au sens propre : sans seed fixée et stockée, un replay depuis un
  snapshot (§9) ré-échantillonnerait un déroulement différent à chaque fois, cassant à la
  fois le debug (rejouer une partie exacte pour comprendre une décision de l'IA) et le
  self-play comparatif (§8 — deux versions de l'IA ne sont comparables que si elles
  affrontent les mêmes conditions de hasard). `Boardgame` stocke `rngSeed` (fixée à la
  création de la partie) et `rngDrawCount` (nombre de tirages déjà effectués) plutôt que
  l'état interne du moteur PRNG lui-même (non trivialement sérialisable en PHP) — un
  nouveau tirage reconstruit un générateur à partir de la seed et le fait avancer de
  `rngDrawCount` tirages à vide avant de servir la valeur suivante, ce qui reste
  déterministe mais devient coûteux si `rngDrawCount` grandit beaucoup (à surveiller si le
  volume de self-play devient important).

### 7.3 `Layers resolver` — composant runtime distinct

Les stats d'un objet en jeu (Might, etc.) ne sont **jamais** lues depuis les données
imprimées directement — toujours via un résolveur qui rejoue les 3 layers ordonnées
(rule 470-477) :

1. Trait-Altering Effects (traits inhérents, assignation directe du Might)
2. Ability-Altering Effects (mots-clés accordés, texte des cartes Attached ajouté)
3. Arithmetic (augmentations puis diminutions ; Might Bonus des cartes Attached)

avec résolution de dépendance (rule 475-476) et ordre de timestamp (rule 477) en cas
d'ambiguïté au sein d'une même layer. Ce recalcul est **order-independent** pour l'état
final (jouer l'unité puis équiper, ou l'inverse, donne le même résultat) — la seule vraie
contrainte d'ordre vient de la **légalité de ciblage** (ex: Equip a besoin d'une unité
existante à cibler), pas du calcul arithmétique lui-même.

La `Features extraction` (§7.1) doit systématiquement interroger ce résolveur plutôt que
les données brutes, sous peine de sous-évaluer toute unité modifiée.

## 8. Couche 4 — Matchup & meta

- L'archétype adverse est un **modèle adverse à hypothèses pondérées** : une plage de lignes
  avec leur plausibilité en classes, a priori par la Legend puis affinée par les cartes
  révélées ([guideline §3.2](guideline-ia-coach.md#32-le-snapshot-de-lia)) — [ADR 0164](adr/0164-le-plan-d-un-deck-est-une-hypothese-avec-plausibilite.md).
- Il ne choisit **aucun jeu de poids** : le profil de l'IA départage entre les options que le
  deck juge équivalentes, quel que soit l'adversaire.
- **Sideboard (40+8)** : entre les parties d'un même match, décision d'optimisation
  combinatoire à faible échelle (8 cartes max) — exhaustif ou glouton, toujours
  déterministe. Réutilise les cartes étiquetées "contre" tel archétype dans le graphe de
  synergie (§5.2).
- **Boucle self-play** : évaluer tout candidat contre **toute une population de versions
  gelées**, jamais seulement contre la dernière — pour éviter le cycle non-transitif
  inhérent à un métagame TCG (aucun deck n'est universellement dominant). Garder la
  matrice complète de win-rate entre versions plutôt qu'un rating scalaire (Elo/Glicko)
  tant que la transitivité du méta n'est pas empiriquement établie.
- Résultats de self-play à lire en **différentiel** (variation d'un seul paramètre à la
  fois), jamais en absolu — la fonction d'évaluation elle-même peut être mal calibrée.

## 9. Snapshot / Replay

- Le snapshot doit capturer **l'état complet, y compris l'information cachée** (ordre
  exact des decks, seed RNG **et nombre de tirages déjà effectués** — voir §7.2, la seed
  seule ne suffit pas à reprendre une partie en cours au bon point de la séquence) — sans
  ça, un replay ré-échantillonne une configuration différente à chaque fois et perd toute
  reproductibilité.
- Deux usages distincts :
    - **Renforcement IA** : rejouer depuis un point, modifier des poids, comparer.
    - **Comparaison humain/IA** : présenter comme un *diff de raisonnement* ("l'IA a
      favorisé X pour raison Y, le joueur a choisi Z"), jamais comme une notation — le choix
      de l'IA n'est pas une vérité terrain, surtout tant que sa calibration n'est pas
      éprouvée.

## 10. Correspondance avec l'arborescence Symfony

```
src/Plugin/Riftbound/Resources/Knowledge/
├─ CardAst/              → Couche 0, sortie du parseur sémantique (à refaire)
├─ CardKnowledge/         → Couche 1, sortie de riftbound:knowledge:compute-cards
├─ EffectDictionary.json  → Couche 0, vocabulaire fermé des effets
├─ EventDictionary.json   → Couche 0, vocabulaire fermé des triggers
├─ GameStructure.json     → Couche 0, structure de partie (zones, phases, scoring)
├─ GrammarDefinition.json → Couche 0, patrons texte → AST
├─ KeywordDictionary.json → Couche 0, mots-clés
├─ Lexicon.json           → Couche 0, tokens canoniques + alias
└─ SymbolDictionary.json  → Couche 0, rendu des symboles
```

Composants runtime, hors de `Knowledge/` (logique/état, pas données) :

```
src/Plugin/Riftbound/Game/          → Couche 3, état de partie (construit)
├─ Boardgame.php         → racine d'agrégat : joueurs, battlefields, chaîne, tour/phase,
│                           seed RNG, condition de victoire (rule 469)
├─ Player.php            → zones par joueur, Energy/Power/Points/XP
├─ Zone.php              → conteneur générique réutilisé pour toutes les zones
├─ CardInstance.php      → un exemplaire physique en jeu (délibérément mince : pas de
│                           stats calculées, c'est le rôle du LayersResolver, rule
│                           470-477)
├─ Battlefield.php       → composition autour de CardInstance + Contrôle (rule 187) +
│                           Facedown Zone
└─ ZoneId / GameMode / Phase / Step (enums fermés)
```

Portée volontairement limitée au MVP : 2 joueurs, seul le mode 1v1 Duel (rule 482) est
implémenté — le mode Match (rule 483, Bo3) et tout mode Équipe sont explicitement absents
plutôt qu'à moitié modélisés (principe §2.3 : hypothèse non confirmée ≠ implémentée comme
réglée).

Composants runtime restant à créer :
`FeatureExtractor`, `EvaluationFunction`, `SearchEngine` (Maxn/Expectiminimax + PIMC),
`SnapshotStore`, `ReplayEngine`.

**Deux de cette liste sont ÉCRITS depuis, et ils y étaient jusqu'au 2026-08-25** :
`EffectExecutor` (task-04, rule 340.1 — il résout les instructions d'un Chain Item et sait
s'arrêter pour poser une question depuis la task-19) et `LayersResolver` (task-23, rules
475-482 — la Might courante, recalculée à chaque lecture). Ce que le second ne fait **pas**
est nommé à côté du code plutôt qu'ici (`LayersResolver` `#snapshotting`) : le snapshotting
de la 479.4.b, la dépendance des 480-481 et la couche Trait de la 479.2 n'ont aucun
producteur et aucune branche.

## 11. Questions ouvertes / hypothèses non confirmées

- Table de conversion coût non-ressource → équivalent Energy (§5.1) : hypothèse de
  départ grossière, à corriger empiriquement via self-play, pas à deviner précisément
  maintenant.
- Table Legend → distribution d'archétypes typiques (§6) : à dériver une fois qu'un
  corpus de decks/méta existe, pas déductible des seules règles.
- Légalité et contraintes exactes du sideboard 40+8 en tournoi : mentionné par
  l'utilisateur, pas encore présent dans `GameStructure.json` — à documenter dès que la
  règle exacte est connue.
- Transitivité réelle du méta Riftbound : inconnue tant qu'aucune partie n'a été simulée
  — condition le choix entre rating scalaire et matrice complète de win-rate (§8).
- Absence de règle officielle sur les boucles infinies (§5.5) : confirmé absent du texte
  de règles actuel ; à vérifier si un règlement de tournoi séparé la couvre.

## 12. Ordre d'implémentation suggéré

1. Refaire `CardAst` (schéma ancré sur les dictionnaires, §4.2) — bloquant pour tout le
   reste.
2. `EffectExecutor` minimal (exécution réelle + mode simulation) sur un sous-ensemble de
   cartes.
3. `LayersResolver` (§7.3) — nécessaire dès qu'une carte modifie une autre.
4. `CardKnowledge` — métriques standalone (§5.1) d'abord, graphe d'interaction (§5.2-5.4)
   ensuite.
5. `FeatureExtractor` + `EvaluationFunction` runtime (§7.1-7.2) sur un plateau simplifié.
6. `SearchEngine` (Maxn + Expectiminimax, sans PIMC dans un premier temps — ajouter
   l'information cachée une fois le reste stable).
7. `SnapshotStore` / `ReplayEngine` (§9) — dès que des parties réelles peuvent tourner.
8. Détection d'archétype de deck (§6) et boucle self-play (§8) — nécessitent un corpus de
   parties, donc arrivent après que 1-7 tournent.
