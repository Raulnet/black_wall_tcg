# Task 06 — Standard Move, Combat, Showdown

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 45 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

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

### 4. Ce que ça débloque côté écran — **§ périmé, corrigé le 2026-08-15**

**Ce paragraphe date d'avant la task-11 et d'avant la pause front, et les deux l'ont vidé de son
objet.** Il demandait d'activer `data-state` et `[data-playable]` ensemble ; c'est **fait depuis la
task-11**, qui les a livrés dans le même module (`session-highlight.js`) avec `data-state` portant
déjà les **quatre** valeurs de la 310, `showdown` comprise.

Vérifié en **relisant** les modules, jamais en les modifiant (le plateau est en pause) :

- **la bande d'état s'allumera seule.** `reflectTurnState()` — dans `session-highlight.js` et non
  dans `session-turn.js` — dérive `data-state` de `projection.state` par
  `state?.showdown === true ? 'showdown' : 'neutral'`. Le jour où `turnState()` rendra un Showdown
  State, `data-state` deviendra `showdown open` / `showdown closed` et les deux sélecteurs du thème
  (`[data-state^="showdown"]`, `[data-state$="closed"]`) mordront **sans une ligne de JS**. C'est le
  bénéfice exact d'avoir servi les quatre valeurs avant d'avoir le producteur ;
- **`[data-playable]` marque déjà les unités déplaçables.** `playableInstances()` lit
  `legalActions[].instanceId` et **rien d'autre** ; une action `move:{id}:{location}` porte le sien,
  donc l'unité se marque sans cas particulier — la preuve, encore une fois, que « ne comparer que
  des identifiants » était la bonne discipline.

**Ce qui demanderait un rendu NOUVEAU — nommé, non écrit, à remonter au design :**

1. **Une action portée par une carte n'a plus de réponse unique.** `session-turn.js` répartit
   `legalActions` sur le critère `instanceId` : sans instance → un bouton dans la zone d'action
   principale (`mainPhasePanel()`), avec instance → « ça se joue **sur** la carte ». Or
   `selectionPanel()` lit `view.selection.action` au **singulier**, une carte n'ayant jusqu'ici
   qu'une action. Une unité à deux destinations produit **deux** entrées de même `instanceId`, et
   l'écran n'en montrerait qu'une — silencieusement. C'est le premier geste du jeu à **deux temps**
   (quelle unité, puis vers où), et le thème n'a aucun composant pour le second.
2. **Les unités à un Battlefield ne sont dessinées nulle part.** Le cadre `.rb-bd` ne rend que les
   Bases ; la 1.12 crée une zone réellement peuplée que rien ne montre.
3. **Les désignations Attacker/Defender** (464.2.c.3) et l'état « Combat en cours », qui arrivent
   avec la tranche 2.

## Décisions ouvertes ⚖️

### ⚖️ n°1 — Attackers/defenders en Duel : **TRANCHÉ par la lecture, la co-présence suffit**

**Il n'existe aucune déclaration d'attaque distincte du Move.** Les règles sont explicites et
concordent depuis trois endroits :

```
461.       Combat is considered Staged if there are units controlled by two opposing players at
           a Battlefield but the Steps of Combat have not been initiated.
464.2.c.1. The Attacker is the player whose unit(s) applied the Contested status to the
           Battlefield.
464.2.c.2. The Defender is the player who did not apply the Contested status.
450.       The Destination becomes Contested if it is an Uncontested Battlefield not controlled
           by the controller of the Unit or Units that moved.
```

La chaîne complète est donc **Move → Contested → Attacker**, sans qu'un joueur déclare quoi que
ce soit : bouger vers un battlefield qu'on ne contrôle pas *est* l'attaque. La donnée qui manquait
n'était pas une déclaration mais un **nom** — `Battlefield` portait un booléen `contested` là où
la 464.2.c.1 demande *qui*. C'est exactement le manque que la roadmap avait nommé pour la 323.11
(« `isContested()` existe, **qui** l'a appliqué n'est nulle part »), et il se paie une fois pour
les deux règles.

Le tableau du §2 ci-dessus était donc juste : « par l'état du Board, pas par déclaration séparée ».

**La 464.2.c.3.a est la subtilité à ne pas perdre** : une unité qui arrive *après* l'ouverture du
Combat gagne sa désignation au **Cleanup suivant** (323.2), pas à l'instant de son arrivée.

### ⚖️ n°2 — Le découpage en pas : le critère task-02 s'applique sans exception

Rappel du critère : *un pas se termine là où une fenêtre d'opportunité s'ouvre, jamais au milieu
d'une tâche imposée.*

**Le Standard Move est UN pas, et la règle le dit elle-même** — 446.3 : « *Moving is
instantaneous* », 446.3.a : « *There is no state for Permanents between locations* », 446.3.c :
« *Moving does not use the Chain, nor is it able to be Reacted to.* » Le Cleanup de la 453 est
**dans** ce pas et non après lui, parce qu'il ne demande rien à personne.

Le rythme d'un Combat type, à figer après une partie réelle avec Raulnet :

| Pas | Règle | Qui décide |
|---|---|---|
| 1 — le Move | 144, 453 | le joueur du tour |
| 2 — l'ouverture du Combat (désignations, Focus) | 323.13, 464.2 | personne (tâche) |
| 3..n — la fenêtre du Combat Showdown | 347, 348 | chaque siège à son tour, un pas par passe |
| n+1 — les dégâts | 465.2 | personne (tâche) |
| n+2 — la Resolution | 466 | personne (tâche) |

Soit **cinq pas au minimum** pour un Combat sans réponse (deux passes de Focus), là où la spec en
prévoyait trois. L'écart vient de la fenêtre : la 347/348 fait passer le Focus siège par siège,
et chaque passe est une décision — même mécanique que la fenêtre de Reactions de la task-04.

## Tranche 1 — LIVRÉE (2026-08-15)

**Périmètre** : les unités **à** un Battlefield, le Standard Move, et les cinq sous-étapes du
Cleanup que ces deux-là débloquent. Le Combat et le Showdown sont la tranche 2.

| Livré | Où |
|---|---|
| `Battlefield::$units` — la Location qui manquait (141.1.a.1) | snapshot **1.12**, lecture tolérante d'un 1.11 |
| `Battlefield::$contestedBy` — **qui** conteste (190.3.a.1, 464.2.c.1) | remplace le booléen |
| `showdownIsStaged()` / `combatIsStaged()` — 323.8/323.9 **dérivés** | doctrine `TurnState` |
| `StandardMove` — 144, 446-453, avec ses trois refus | `Game/Action/` |
| `CleanupTrigger::MoveCompleted` — la 319.8, **huitième sur huit** | l'enum est complet |
| 323.6 (perte de contrôle) et 323.11 + 323.11.a (Contested, et son rebond) | `Cleanup` |
| `move:{id}:{location}` dans `legalActions` | `RiftboundMoveView`, `RiftboundTurnActions` |
| un scénario rejouable de plus | « a unit walks onto a battlefield and contests it » |

**Trois choses trouvées en écrivant, qui ne se devinaient pas :**

1. **Le staging ne se marque pas, il se dérive.** La 323.8 dit « marquer » et la 323.8.a donne
   aussitôt la condition sous laquelle la marque survit — donc la marque n'est *que le nom* de
   cette condition. Un champ stocké pourrait contredire les unités présentes ; la dérivation rend
   la 461.2 (« *stop being Staged … not resolved* ») et la 323.10 vraies sans une ligne.
2. **Trois tests s'appuyaient sur un état que la 323.6 interdit.** `GameSessionTriggerTest`
   montait deux battlefields contrôlés par le siège 0 **sans aucune unité** — légitime tant que la
   323.6 était vide, impossible depuis (190.4.c). Le montage était faux et rien ne pouvait le dire.
3. **`StandardMove` ne peut pas vérifier qu'une carte est une Unit**, la 140 étant une
   classification du corpus que `Game/` ne lit jamais. Le garde vit dans `RiftboundMoveView` — et
   le chemin sans base de données, lui, n'en a aucun : le premier jet du scénario rejouable a fait
   **marcher une rune** sur un battlefield, sans erreur ni refus. L'intent nomme désormais son unité.

## Tranche 2 — LIVRÉE (2026-08-15)

**Périmètre** : le Showdown, le Combat et ses trois Steps, le Conquer sous la garde de la 470, et
les quatre sous-étapes de Cleanup que la tranche 1 avait laissées.

| Livré | Où |
|---|---|
| `Showdown` — un objet, un champ `step` (`CombatStep`), les désignations, le compteur de passes | snapshot **1.13** |
| `Boardgame::$scoredThisTurn` — l'ardoise de la **470**, vidée au passage de tour | la forme que la roadmap nommait |
| `CombatProcess` — 464, 465, 466, 347/348, 469.1 | `Game/Combat/` |
| `CombatTaskId` — le vocabulaire des pas de Combat, **hors `TurnTaskId`** | un Combat n'est pas une position du tour |
| `TurnState` — les **quatre** valeurs de la 310 ont un producteur | l'axe Showdown entre DANS la dérivation |
| `AwaitingKind::Showdown` — son producteur, avec `showdown:pass_focus` | six valeurs sur neuf |
| `PassFocusAlwaysPolicy` — le répondeur CPU nommé, **même commit** | contrat des deux moitiés |
| 323.2, 323.14 écrites ; 323.12/323.13 délibérément vides | voir ci-dessous |
| `SpecialCleanup::Combat` — la 466.1.a et ses deux insertions | le second `case` que la 324.1 citait |
| `projection.state.showdown` — un booléen là où il valait `null` | task-11 refermée |

**Quatre choses trouvées en écrivant, dont deux étaient des bugs :**

1. **La 3d (Recall des attaquants repoussés) était écrite AVANT le Cleanup, et cassait tout
   Conquer.** Elle vivait dans `CombatProcess`, appelée avant `invokeSpecial()` : elle voyait donc
   des défenseurs *à dégâts létaux mais pas encore morts* et rappelait l'attaquant — si bien que
   **tout assaut victorieux était traité comme repoussé**. La règle l'insère en **3d**, après 3b
   (323.5, le Kill), et cette place *est* le comportement. Même famille d'erreur que le 3c de fin de
   tour, qui doit soigner après avoir tué.
2. **Un Cleanup ne pouvait pas ouvrir le Showdown sans créer un cycle.** `CombatProcess` a besoin du
   `Cleanup` (466.1) ; si le `Cleanup` l'appelait en retour pour la 323.12/323.13, les deux se
   tiendraient. La sortie est celle que la task-05 avait déjà prescrite sans le savoir — *un Cleanup
   ne décide rien* : la condition est **entièrement dérivable** du plateau, donc
   `RiftboundTurnEngine`/`CombatProcess::outstanding()` la lisent et les deux sous-étapes restent
   vides. Même mécanique que `TurnTaskId::MainRunePool`.
3. **Un Combat entre deux unités isolées tue toujours les deux camps.** La 465.2.c.4 (« *unless no
   further units remain* ») verse tout le reliquat sur la dernière cible, donc un « assaut repoussé »
   ne se produit qu'avec des Might nuls des deux côtés tant que `shield`/prevent ne sont pas
   compilés. Le test le dit plutôt que de le contourner.
4. **`PriorityAndFocusTest` affirmait que le Focus n'a pas de producteur** — vrai par vacuité,
   faux depuis. L'assertion a été **retournée** plutôt que supprimée : elle vérifie maintenant que
   les deux familles d'état coexistent, ce qui est ce qui rend la loi 4 de la 313.5 testable au lieu
   de vide.

**Ce que la tranche 2 laisse ouvert, nommément :** 464.2.b et 466.7.b (les effets de début et de fin
de Combat, aucun émetteur) ; 464.2.e/f (la Combat Chain, rien ne se déclenche sur une désignation) ;
465.2.c.2→c.10 (l'**ordre** d'assignation des dégâts, qui suppose `Tank`/`Backline`/les replacement
effects, aucun compilé) ; la pioche de remplacement de la 471.1.b.1, qui demande `TurnDraw` — le
point est correctement refusé, seule sa compensation manque ; et le **choix** de la 323.12/323.13
entre plusieurs Battlefields Staged, qui n'a pas de producteur parce qu'un seul Battlefield peut
être Staged à la fois sur ce plateau (une seule unité bouge par tour).

**Mesure de durée (critère d'acceptation) : inchangée, et structurellement.** 30 parties CPU vs CPU
(`Lux Proving Grounds` / `Zed Champion Deck`, graines 1-30) donnent **71 demi-tours, variance nulle**,
avant comme après la tranche. Aucun Combat ne s'y produit et **aucun ne le peut** : une politique CPU
ne joue aucune carte (`never_plays_a_card`), donc aucune unité n'atteint jamais une Base, donc aucune
n'a de Move à faire. Ce qu'il faudrait est une **politique de Move** — la task-07 —, et elle n'est
pas inventée ici : la fabriquer en passant produirait une stratégie que rien ne mesure. La variance
nulle est cohérente avec le mécanisme : personne ne jouant rien, la partie est une course à
l'épuisement dont la longueur ne dépend que de la taille des decks, jamais du mélange.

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

## Journal des .agent

Blocs déménagés depuis les fichiers `@`-importés par `CLAUDE.md` le 2026-09-04 (task-62, tranche 2), **mot pour mot** — seul le préfixe d'indentation commun est retiré.

### Le Showdown, le Conquer et ce que le Cleanup a débloqué — déménagé de `.agent/moteur.md`

      **`showdown:pass_focus` est une TROISIÈME passe, et les confondre serait une faute de règle** :
      `pass` finit une phase (305), `chain:pass_priority` rend la parole sur la Chain (339), et
      celle-ci fait tourner le Focus — c'est elle seule que la 347.2.a compte pour fermer la fenêtre.
      Une passe de Priority pendant un Showdown ne le ferme pas.

      Les deux moitiés du contrat task-07 sont là, dans le même commit : le chemin humain
      (`showdown:pass_focus` dans l'offre, et `advance()` qui rend `null`) et la politique CPU
      **`pass_focus_always`**, dont le nom est un aveu et non une stratégie (`PassFocusAlwaysPolicy`
      `#aveu`). `GameSessionShowdownTest` exerce les deux sur le **même** montage.

      **Ce que la fenêtre n'offrait pas, et c'était mesuré** : aucune carte exécutable du corpus ne
      portait `[Action]` **seul**. Sur une main sans permission, l'offre du Showdown n'y contenait
      donc que le Pass — y compris pour un humain ; la 813.1 y fait en revanche entrer les deux
      `[Reaction]` du corpus, sous la 347.1, ce que la sous-tranche 5.5 a mis au clair en descendant
      l'assertion (`RiftboundSeatOfferTest` `#showdown-descendu` — la formulation d'API d'avant
      lisait la main de SON plateau et se laissait lire comme une propriété du Showdown). Le
      lecteur existe (`RiftboundEffectCompiler::isAction()`, le pendant exact d'`isReaction()`), il
      n'avait simplement pas d'`[Action]` pure à trouver.

      **IL EN A UNE DEPUIS LE 2026-08-25 — `Cleave` (ogn-004-298)**, ouverte par la couche Ability de
      la tranche 4 de la task-23 (`#grant-keyword-remesure`, `#une-action-enfin`). La branche
      « vraie » d'`isAction()` est donc exercée par le corpus pour la première fois, et un Showdown
      peut enfin offrir autre chose que la passe.
- [x] **469.1 (Conquer) et la comptabilité de la 470 — ÉCRITES (task-06, 2026-08-15).** Le Conquer
      arrive par les deux chemins que le règlement lui donne : la Resolution d'un Combat (466.5.d) et
      la fermeture d'un Non-Combat Showdown (348.2.a.1). **La partie a enfin une seconde source de
      points**, et un scénario rejouable en produit un.

      **La garde 470 a exactement la forme que cette entrée avait nommée** — « un ensemble des
      battlefields déjà scorés ce tour **sur `Boardgame`** » —, clefée par **Battlefield et non par
      joueur**, ce que la règle écrit (« *once per Battlefield per turn* ») et qui est observable :
      un Conquer sur un battlefield que l'adversaire a Held plus tôt dans le tour est barré lui
      aussi. Elle se vide dans `advanceToNextTurn()`, seul endroit du moteur qui sache qu'un tour
      finit.

      **La 471.1.b est écrite avec elle**, parce que l'ignorer ferait gagner des parties qui ne
      devraient pas l'être : un Conquer qui amènerait au Victory Score exige d'avoir scoré **tous**
      les battlefields ce tour. Ce qui manque de cette règle est la *compensation* (« that player
      draws a card instead »), qui demande `TurnDraw` et son Burn Out — le point est correctement
      refusé, la pioche non, et c'est écrit dans `CombatProcess::conquer()`.

      **Le Hold a cessé d'être gratuit**, et c'est la conséquence la plus visible de la tranche 1 :
      la 323.6 étant écrite, un battlefield contrôlé sans unité le perd au Cleanup suivant (190.4.c).
      Tenir un battlefield demande désormais d'y **laisser une garnison**, et trois tests dont le
      montage supposait le contraire ont dû poser des unités.
**Ce que la tranche 1 de la task-06 a débloqué, et comment** (2026-08-15) : `Battlefield::$units`,
la Location que la 141.1.a.1 décrit depuis toujours et qu'aucune zone ne portait (snapshot **1.12**),
plus `Battlefield::$contestedBy` — le manque nommé ci-dessus, « *qui* l'a appliqué n'est nulle
part ». Ce second champ sert **deux** règles pour le prix d'une : la 323.11 en a besoin pour savoir
de quel siège l'absence compte, et la **464.2.c.1** en fait l'**Attacker** du Combat.

**Le staging ne se marque pas, il se dérive**, et c'est un arbitrage plutôt qu'un raccourci : la
323.8 dit « marquer », la 323.8.a donne aussitôt la condition sous laquelle la marque survit — donc
la marque n'est que le nom de cette condition. Même doctrine que `TurnState` : un champ stocké
pourrait contredire les unités présentes. Bénéfice mesurable : la 323.10 et la 461.2 (« *stop being
Staged … not resolved* ») deviennent vraies **sans une ligne**, là où une marque stockée aurait été
un effacement à ne pas oublier.

**Un piège que la 323.6 a révélé, et qu'il faut ne pas reperdre** : jusqu'à cette tranche, un
battlefield **contrôlé sans aucune unité** était un état que rien ne contredisait, et trois tests
d'API le montaient sans le savoir pour faire scorer un Hold. La 190.4.c l'interdit ; le montage
était faux et aucun test ne pouvait le dire, parce que la donnée qui l'aurait démenti n'existait
pas. Toute fixture qui fait tenir un battlefield doit désormais y **poser une garnison**.

**Deux d'entre elles sont vides pour des raisons opposées, et la nuance décide de ce qu'on peut
écrire** : la 323.7 (rappel) est écrite pour ce qu'elle peut constater parce que sa condition est
**fausse** faute de producteur — rien ne change de contrôleur (189), rien ne peuple une
`FacedownZone` — tandis que la 323.6 serait **vraie partout** faute de donnée, et retirerait le
contrôle de tous les battlefields à chaque Cleanup. La première se laisse écrire, la seconde non.

### Le Showdown, et ce que la task-06 hérite du Cleanup — déménagé de `.agent/moteur.md`

- [x] `showdown` (308.1.a) — **producteur écrit par la task-06, tranche 2.** Un Showdown ouvert
      (341-348) attend le siège qui détient le **Focus**, et lui offre les deux gestes de la 347 :
      jouer une carte à permission `[Action]` ou `[Reaction]` (308.1.a), ou **passer le Focus**.

### Ce que la task-06 hérite du Cleanup — nommé, dans l'ordre du règlement

Neuf des quatorze sous-étapes de la 323 sont **écrites et vides**, chacune une méthode nommée de
`Cleanup`. Elles ne sont pas des trous : la 320 ferme la Chain pendant un Cleanup et la 322 le
répète, donc l'ordre est déjà juste — ce qui manque est ce qu'elles constateraient.

| 323 | Ce qu'elle ferait | Ce qui la débloque |
|---|---|---|
| ~~323.2~~ | **écrite (tranche 2)** — et elle est le **seul écrivain** des désignations d'unités, ce que la 464.2.c.3.a impose | — |
| ~~323.6~~ | **écrite (tranche 1)** — perdre le contrôle d'un battlefield qu'aucune Unit n'occupe (190.4.c) | — |
| ~~323.8 / 323.9 / 323.10~~ | **dérivées (tranche 1)** — `Battlefield::showdownIsStaged()` / `combatIsStaged()` | — |
| ~~323.11~~ | **écrite (tranche 1)**, avec le rebond de la 323.11.a | — |
| 323.12 / 323.13 | **vides, et elles doivent le rester (tranche 2)** — voir ci-dessous | — |
| ~~323.14~~ | **écrite (tranche 2)** — un Showdown devient un Combat Showdown. Inatteignable aujourd'hui (144.1.c interdit le Move pendant un Showdown, et rien d'autre ne déplace) et écrite quand même : trois lignes, contre un Combat qui refuserait de commencer le jour où un effet déplacera une unité | — |

**Les 323.12 et 323.13 restent vides, et c'est le contrat de la task-05 tenu à la lettre.** Elles
étaient annoncées comme « les premières sous-étapes qui DEMANDERONT quelque chose » ; elles ne
demandent rien, parce qu'elles n'ont pas à le faire — la condition entière (Neutral Open, aucun
Showdown en cours, un Battlefield Staged) est **dérivable du plateau**, donc
`CombatProcess::outstanding()` la lit et le Cleanup n'appelle personne. C'est la même mécanique que
`TurnTaskId::MainRunePool`, dont l'Outstandingness est un fait du plateau et non une position.

**Et c'est ce qui a évité un cycle**, ce qui n'était pas prévu : `CombatProcess` a besoin du
`Cleanup` (466.1 invoque un Combat Special Cleanup) ; un `Cleanup` qui l'aurait appelé en retour
aurait fait se tenir les deux. Le contrat « un Cleanup ne décide rien » a donc une seconde
justification, structurelle celle-là.

**Le choix de la 323.12/323.13 n'a pas de producteur, et pour une raison de plateau** : plusieurs
Battlefields Staged simultanément demanderaient deux Moves dans le même tour, or un siège n'en fait
qu'un (144.3, le Move simultané, est écarté). Un seul candidat ne laisse aucune alternative, donc le
moteur ouvre sans insérer de pas — même arbitrage que la 444 à solution unique.

**Les 323.12 et 323.13 sont les premières sous-étapes qui DEMANDERONT quelque chose**, et le contrat
tient : un Cleanup ne décide rien, il pose l'Outstanding Task et rend la main (task-07).

Un écart assumé, écrit plutôt que subi : la 431.3.c exempte les points gagnés **après le premier**
Burn Out d'une séquence, et `BurnOut` demande à **chaque** fois. La différence est un moment, jamais
une issue — un premier Burn Out qui franchirait le seuil serait constaté par le Cleanup suivant — et
la resserrer demanderait un compteur « combien de Burn Out d'affilée » sur le plateau que rien
d'autre ne lirait.
