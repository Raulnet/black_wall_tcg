# Task 06 — Standard Move, Combat, Showdown

**Dépend de : 02, 03, 04, 05 — la dernière grande structure. Débloque : Conquer (469.1),
la seconde source de points, et l'indicateur de tour complet (§12.9).**

## Objectif

Une Unit se déplace, deux camps se rencontrent sur un Battlefield, le Combat se joue avec
ses trois Steps et son Showdown, le vainqueur Conquer — la partie gagne enfin sa seconde
source de points après le Burn Out, et les fins de partie cessent d'être des parties
d'épuisement.

## Références

- Guideline §57 (Standard Move), §58 (Combat), §59 (Showdown), §60 (choix entre plusieurs
  Staged), RFT-GAME-017/018 (les Reactions humaines et IA dans le combat).
- Règles : **459-462** (Combat), **463-466** (les trois Steps : Combat Showdown, Combat
  Damage, Resolution), **341** (Showdowns), 467+ (Scoring), 469.1 (Conquer), 470 (une
  fois par battlefield par tour), 308.1.a (Showdown Open State).
- `.agent/roadmap.md` : « 469.1 (Conquer) et la comptabilité de la 470 » — l'ensemble des
  battlefields déjà scorés ce tour va **sur `Boardgame`**, et rien d'autre ne tombera en
  panne pour le signaler ; l'indicateur de tour (§12.9) : bande d'état 310,
  `[data-playable]`, à activer ensemble seulement.

## Existant

| Quoi | Verdict |
|---|---|
| `Battlefield`, `ScoreHolds` (le Hold du Scoring Step, 469.2) | **Conserver / mettre à jour** : le Hold reste ; Conquer s'ajoute au même endroit du Scoring, et la garde 470 devient un ensemble sur `Boardgame` au lieu d'être structurelle. |
| `AwaitingKind::Showdown` (308.1.a, sans producteur) | **Mettre à jour** : gagne son producteur ici. |
| Suivi des dégâts sur `CardInstance` (posé en task-04) | **Consommer** : le Combat Damage Step écrit dedans, le Cleanup (task-05) en tire les morts. |
| `turnState()` dérivé (task-02) | **Mettre à jour** : le Showdown State entre dans la dérivation (Open d'un genre particulier), pas à côté. |
| **Les neuf sous-étapes vides de `Cleanup`** (323.2, 323.6, 323.8 → 323.14) | **Remplir** — voir ci-dessous. Elles existent, nommées, dans l'ordre du règlement : cette task n'a pas à décider *où* le staging se constate, seulement *quoi*. |
| `CleanupTrigger` (7 `case` sur 8) | **Mettre à jour** : la 319.8 (« after a Move is completed ») gagne son `case` avec le Standard Move. `CleanupTimingTest` recense les deux sens et rougira tant qu'il n'a pas de site. |

### Ce que la task-05 laisse prêt, et ce qu'il ne faut pas refaire

Le Cleanup est **écrit** (318-324) : la routine, l'ordre, le point fixe de la 322, les
Special Cleanups de la 324, et les deux exclusions mutuelles (320/321) encodées dans la
structure. Neuf sous-étapes attendent cette task, chacune une méthode nommée et vide de
`Cleanup`, chacune avec son blocage dans son propre docblock :

| 323 | Ce qu'elle fera | Ce qui manque aujourd'hui |
|---|---|---|
| 323.2 | désignations Attacker / Defender (323.2.a-c) | le Combat |
| 323.6 | perdre le contrôle d'un battlefield inoccupé | **les unités À un battlefield** — aucune zone ne les porte |
| 323.8 / 323.9 / 323.10 | Showdown et Combat **Staged**, et leur retrait | idem, plus l'état Staged |
| 323.11 | retirer Contested (323.11.a compris) | `isContested()` existe, **qui** l'a appliqué n'est nulle part |
| 323.12 / 323.13 | le Turn Player **choisit** où ça commence | un producteur pour `AwaitingKind::Showdown` |
| 323.14 | un Showdown devient un Combat Showdown | l'état `Showdown Open` (313.5) |

Trois choses à ne pas défaire en les remplissant :

- **un Cleanup ne décide rien.** 323.12 et 323.13 sont les premières sous-étapes qui
  demanderont quelque chose : elles posent l'Outstanding Task et rendent la main (task-07),
  elles n'appellent personne ;
- **la 320 tient parce que `Cleanup` ne connaît pas `ChainProcess`**, et n'atteint la Chain
  que par un **événement** (`GameEvent`). Un `pushChainItem()` écrit ici casserait la règle
  sans qu'un test le dise ;
- **la 321 tient parce que `EffectExecutor` ne connaît pas `Cleanup`** — et un test le
  vérifie sur le fichier lui-même. Le Combat Damage Step doit donc rendre le Cleanup
  Outstanding **après** avoir assigné, jamais pendant.

## Spécification

### 1. Standard Move (§57)

Une Game Action discrétionnaire de plus dans `legalActions` : Units capables de bouger
(prêtes, et ce que leurs règles ajoutent), destinations valides, coût (exhaust), puis
Move → Cleanup → détection de staging. Le point nommé vide laissé par la task-05 dans le
Cleanup se remplit ici : présence de camps opposés au même Battlefield → Combat Staged.

### 2. Le Combat et ses trois Steps (463-466)

Structure explicite dans le Game State (le snapshot la porte — champ `combat` de la
réponse §79, qui n'existait pas faute de producteur) :

```
Combat
├── battlefieldId
├── attackers / defenders   (par l'état du Board, pas par déclaration séparée en Duel)
└── step                    (combat_showdown | combat_damage | resolution)
```

- **Step 1 — Combat Showdown** (464) : la fenêtre structurée de la 341. Les cartes et
  abilities à permission **Action** ou **Reaction** y sont jouables — c'est la première
  fois que ces keywords du corpus deviennent des conditions de légalité. Priority y
  circule via la mécanique de la task-02, rien de nouveau à inventer.
- **Step 2 — Combat Damage** (465) : simultané, écrit les dégâts ; le Cleanup qui suit
  tue et résout les Deathknell (task-05, rien de nouveau).
- **Step 3 — Resolution** (466) : qui tient le Battlefield ; vainqueur → Conquer (469.1)
  si la 470 l'autorise (ensemble des battlefields scorés ce tour, remis à zéro par le
  passage de tour) ; le Victory Check du Cleanup fait le reste.

La structure du Combat ne dépend pas de sa source (§58) : qu'il vienne d'un Move ou d'un
effet, le même objet se déroule.

### 3. Showdown non-Combat et choix du Staged (§59-60)

La distinction Combat / Non-Combat Showdown est un champ, pas deux classes. Plusieurs
Staged constatés par un même Cleanup en Neutral Open → Decision Request au Turn Player
(`choose_staged`) — humain : `advance` s'arrête ; CPU : une politique nommée (task-07),
première politique : l'ordre de staging.

### 4. Ce que ça débloque côté écran (à faire dans la même tâche, pas « plus tard »)

La bande d'état de la 310 cesse de se taire (`closed` et `showdown` ont enfin des
producteurs) et `[data-playable]` peut s'activer — la roadmap exige que les deux aillent
ensemble : activer `data-state` sans poser `[data-playable]` griserait tout le plateau.
La projection (task-09) sert les deux.

## Décisions ouvertes ⚖️

- **Attackers/defenders en Duel** : la lecture 459-466 dira si une déclaration d'attaque
  distincte du Move existe ou si la co-présence suffit — lire les règles avant de modéliser,
  le tableau ci-dessus est une hypothèse à vérifier.
- **Le découpage en pas** du Combat : trois Steps = trois pas minimum (états légaux), le
  Showdown en vaut plus (chaque fenêtre de Priority) — valider le rythme avec Raulnet sur
  une partie réelle avant de figer.

## Critères d'acceptation

- Scénario fonctionnel : Move vers un Battlefield adverse occupé → Combat Staged → les
  trois Steps → dégâts, morts, Conquer, point marqué — en CPU vs CPU par `advance` en
  boucle, chaque pas son snapshot.
- La 470 : deux Combats sur le même Battlefield le même tour ne scorent qu'une fois.
- Un siège humain en Combat Showdown reçoit `awaiting: showdown` avec ses `legalActions`
  (cartes à permission Action/Reaction jouables, Pass) et l'exécution s'arrête
  (RFT-GAME-017).
- Une partie CPU vs CPU se conclut désormais aussi par les points de Conquer — mesurer la
  nouvelle durée moyenne (contre le ~tour 35 du chemin Burn Out) et l'écrire dans la
  roadmap.
- `make test`, `make stan` muets.

## Hors périmètre

Les modes multi-joueurs (FFA, 2v2 — l'architecture ne doit pas les interdire, `GameMode`
les porte déjà) ; les effets qui créent des Combats sans Move (quand le corpus en
présentera un couvert par task-04) ; `.rb-bd__waiting` (« l'IA calcule » — attend
`SearchEngine`, reste écarté nommément).
