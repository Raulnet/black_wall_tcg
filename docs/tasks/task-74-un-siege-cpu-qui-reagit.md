# Task 74 — un siège CPU qui RÉAGIT (338.1) : la fenêtre de Reactions cesse d'être un aveu

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, DEUXIÈME task du plan 8 (après la 73) — affectée à OPUS** (`opus-moteur`,
effort medium, en worktree, un seul agent, une commande à la fois). **Trois ⚖️ avec
recommandation, un quatrième tranché par la structure.** Zéro JS/CSS : la fenêtre existe déjà pour
un humain, cette task ne change que qui y répond.

**⚖️ CONFIRMÉS par Raulnet le 2026-09-05 (les recommandations, option A partout où une option est nommée).** Ordre du plan 8 validé : 73 → 74 → 75 → 76, chacune lancée au merge de la précédente, un seul agent à la fois.

## Le fait

`pass_always` est la politique de Reaction de **tous** les profils
(`RiftboundSeatPolicyResolver.php:214`), et son docblock le date : « *Le jour où un `counter`
(351.2) sera exécutable, passer deviendra un vrai choix, et cette politique deviendra un vrai défaut
discutable.* » Ce jour est la task-72. Le mur est nommé par la 72 elle-même : « *Personne côté CPU
ne contre (`pass_always`), donc l'occupant est le chemin HTTP* ».

**Mesuré en base de développement (60 parties, `session_decisions`)** : **988 lignes `kind =
reaction`, TOUTES sous `pass_always`, et ZÉRO dont `alternatives` porte plus que la passe.** À
lire avec soin, parce que ça peut vouloir dire deux choses : les decks mesurés n'avaient rien à
répondre, **ou** l'offre ne montre jamais une Reaction à un siège CPU (voir la mesure d'entrée).
`showdown` : 924 lignes, **17** avec plus d'une alternative — la fenêtre voisine, elle, offre.

**Ce que le corpus permet** (artefacts 2.156, coverage `50252c0f`) : **66 cartes `[Reaction]`, 8
compilent** — `En Garde` (+1 Might, 1 Energy), `Discipline` (+2 Might puis Draw 1, 2 Energy),
`Consult the Past` (Draw 2, 4 Energy, `[Hidden]` ignoré), `Premonition` (Draw 3, 2 Energy + 3
Power), `Eclipse` (−4 Might + Predict, 3 Energy), `Moonlight Affliction` (−10 Might, 7 Energy),
`Clairvoyance` (Predict 5, 7 Energy), `Mesmerize` (un `choose one`, 1 Energy + 1 Power) — plus
`Wind Wall` (« *Counter a spell* », 3 Energy + 2 Power Calm) que la 72 rend jouable. **Dans les 36
listes du corpus** : `Discipline` dans **4 decks** (dont `Lee Sin Champion Deck`, une paire de
mesure de la 69), `Consult the Past` dans 4 (`Orn Power Nexus 9 Seals`, `Rumble`, `Teemo`,
`Viktor`), `Premonition` dans 2, `En Garde` dans 2, `Eclipse` dans 2 — et **`Wind Wall` dans
AUCUNE**. Un CPU du corpus ne contrera donc jamais ; il pourra renforcer, affaiblir et piocher.

```
338.1.   Execute. The player with Priority may perform one of the following:
338.1.a. Play a Card or Activated Ability that is legally timed.
338.1.b. Pass Priority.
359.3.c. [un sort finalisé lingers — la fenêtre s'ouvre]
813.1.c.1. [Reaction] … may be played … during another player's turn
```

## Mesure d'entrée (à prendre AVANT d'écrire une ligne — elle décide de la tranche 1)

1. **L'offre montre-t-elle une Reaction à un siège dont le POOL est vide mais dont les RUNES sont
   prêtes ?** C'est le cas d'un siège CPU sur le tour adverse (317.2.d vide le pool). La 42 T2 dit
   que l'offre juge sur « *le budget des SOURCES, pas du pool* » pour Deflect ; le vérifier pour
   `RiftboundPlayableCard::forReactionWindow()` (`:210`) — monter un plateau : siège 1 avec
   `Discipline` en main, 2 runes prêtes, pool vide, sort adverse finalisé ; lire
   `reactionActions()`. **Si la réponse est non, la tranche 1 est là** et rien d'autre n'a de sens :
   un siège CPU qui « réagit » sans jamais rien voir mesurerait l'offre, pas la politique.
2. **Le paiement dans la fenêtre** : `forReactionWindow()` (`RiftboundTurnActions.php:653`) offre
   la passe, les `play:` et les `activate:` — **aucun `add:`**. Un siège CPU qui joue une Reaction
   impayable au pool doit donc passer par l'attente `pay` (« *un item Pending que le pool ne couvre
   pas* », `most_runes_ready`) — vérifier que ce chemin s'ouvre bien depuis une fenêtre 338.1 et non
   seulement depuis la Main Phase.
3. Coverage 42/225/913 ; les 988/0 ci-dessus **rejoués sur `Lee Sin / Garen`** (30 parties,
   `deck_plan`) : combien de fenêtres où `alternatives` porte un `play:` — c'est le dénominateur
   de toute la task.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Decision/Reaction/ReactionPolicy.php` — `passes(): bool`, **sans
  vue** : le contrat ne peut pas répondre autre chose que oui ; `PassAlwaysPolicy.php:33` `#aveu` ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundAdvanceSession.php:214` — la branche
  `!chainIsEmpty() => passReaction()` ; `:652` `passReaction()` — consigne la décision avec
  `alternatives = reactionActions(offer)` (`:658`), `decidedBy: $profile->reaction->name()` ;
  `:472` la différence entre `engineStep()` et `passReaction()` (une décision, pas un pas) ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatOffer.php:290` `reactions()`, `:394`
  `reactionActions()`, `:404` `assertLegalReaction()` — l'offre et sa garde existent pour l'humain ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundTurnActions.php:653` `forReactionWindow()` ;
- `src/Plugin/Riftbound/Game/Decision/MainPhase/BestScoreMainPhasePolicy.php` `#passer` — « *passer
  est un score de zéro* », le modèle exact d'une politique où la passe concourt ; `MainPhaseView`,
  `OfferedAction` ; `Target/TargetView.php`, `Choice/ChoiceView.php` — deux vues de candidates ;
- `src/Plugin/Riftbound/Game/Decision/Scoring/ActionFeature.php:62-200` — **huit** lectures ;
  `ActionScoring`, `SeatWeights`, `SeatWeightsCatalog` ; `.agent/ai.md` — « *une FEATURE est une
  LECTURE, un POIDS est une OPINION* », le test d'entrée d'une lecture ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php:198-221` `profile()` —
  le défaut ; `:333-343` le profil `best_score:{nom}` et **les quatre genres qu'il ne note pas**,
  chacun avec sa raison (`:346-365`) — la Reaction n'y figure pas parce qu'elle n'avait pas de vue ;
- `.agent/moteur.md` § « Le SMART PASS » — un siège **humain** dont l'offre ne porte que la passe est
  passé par le moteur, **sans ligne de journal** ; un siège CPU « *garde son chemin et sa ligne de
  journal* ». Cette task ne touche pas au Smart Pass ;
- `.agent/database.md` § `session_decisions` — `decided_by` porte le couple politique × profil
  (`best_score:uniform`), et `detail.scores` une entrée par alternative **quand la politique note**.

## Spécification — trois tranches, un commit chacune

### T1 — le CONTRAT, et un aveu qui joue

1. **⚖️ n°1 — tranché par la structure** : `ReactionPolicy::passes()` devient
   `choose(ReactionView $view): ?string` — `null` = passer (338.1.b), sinon l'identifiant d'une
   alternative offerte ; la vue porte les candidates de `reactionActions()` (les `play:`, les
   `activate:`, la passe) avec, pour chacune, ce que `OfferedAction` porte en Main Phase. La forme
   de `MainPhasePolicy::choose()` `#null`, mot pour mot. `pass_always` reste, réécrit sur le
   nouveau contrat, et **reste le défaut**.
2. **⚖️ n°2 — le premier aveu qui JOUE : `first_reaction`** — la première Reaction offerte, dans
   l'ordre de l'offre (une carte avant une capacité, l'ordre de `forReactionWindow()`), sans juger.
   Ce n'est pas une stratégie et son nom le dit ; c'est ce qui donne un **dénominateur** à la
   tranche 3 (« que coûte réagir toujours ? »). **Option A (recommandée)** : l'écrire ; **option
   B** : passer directement au `best_score` — refusée d'avance, parce qu'un score sans aveu à côté
   ne se compare à rien (la leçon de la 31 : `first_*` est ce qui rend `best_score` mesurable).
3. `passReaction()` devient le **répondeur** : quand la politique rend un identifiant, le siège
   **joue** par le même chemin que l'humain (`assertLegalReaction()` + `RiftboundPlayCardAction`),
   une ligne de journal avec `decided_by`, `alternatives`, et — si la carte cible (`Discipline`,
   `Eclipse`) — l'attente `target` qui suit est celle de la 355.5, répondue par la politique de
   cible du profil ; si le pool ne couvre pas, l'attente `pay` et `most_runes_ready`. **Aucun
   nouveau pas** : jouer une Reaction est le `play:` de la 338.1.a.4, « *following the steps of
   playing a card* ».
4. Test de scénario rejouable (ADR 0010) : un plateau où le siège 1 (CPU `first_reaction`) tient
   `Discipline`, deux runes prêtes ; le siège 0 joue un sort qui lingers ; le pas suivant voit le
   CPU **jouer**, le journal porte `play:…` sous `kind = reaction`, la Chain a deux items, la Might
   de l'unité désignée monte de 2 ce tour, et le sort du siège 0 résout **après** (340.1).

### T2 — `best_score` dans la fenêtre

5. `BestScoreReactionPolicy` sur le **même** `ActionScoring` et les **mêmes** huit lectures, la
   passe à zéro (`#passer`) ; `decided_by = best_score:{profil}`, `detail.scores` une entrée par
   alternative (`.agent/database.md`). Le profil `best_score:*` du résolveur (`:333`) la reçoit ;
   la liste des « quatre genres non notés » (`:346-365`) **ne change pas**.
6. **⚖️ n°3 — UNE lecture de plus, ou aucune.** Sous des poids uniformes, huit lectures d'action
   ne disent rien de la **fenêtre** : `Discipline` note pareil en Main Phase et en réponse à un
   sort adverse. La seule lecture candidate qui passe le test d'entrée (« *le moteur fait-il déjà
   cette lecture pour une raison de règle ?* ») est **qui contrôle l'item de la Chain auquel on
   répond** — la 337.4 / 338.1.b la lisent pour donner Priority, `ChainProcess` la porte.
   **Option A (recommandée)** : `answers_opponent` (`ActionFeature`, règle 338.1.b — 1 si l'item
   du dessus de la Chain est à l'adversaire, 0 sinon), **uniquement** si l'agent montre le site où le
   moteur la lit déjà ; **option B** : aucune lecture nouvelle, la mesure dira ce que huit lectures
   valent dans une fenêtre. Aucune lecture « *ce sort est-il dangereux* » — c'est une opinion.
7. Le profil `uniform` gagne la neuvième ligne si A (`neutral`, « *le compte `neutral` suit le
   vocabulaire* ») ; les quatre profils de conception **ne bougent pas**.

### T3 — la mesure, et le défaut

8. **⚖️ n°4 — le défaut ne change que sur un chiffre** (la règle du ⚖️ n°3 de la 36 et de l'ADR
   0044) : `pass_always` contre `first_reaction` contre `best_score:uniform` sur **deux paires** —
   `Lee Sin / Garen` (`Discipline` ×3) et `Orn Power Nexus 9 Seals / Garen` (`Premonition`,
   `Consult the Past`), 30 parties, `deck_plan` pour tout le reste. Publier par paire : victoires,
   Reactions jouées, **sur quel tour** (la sienne ou celle d'en face — 813.1.c.1), runes tapées
   dans une fenêtre, longueur. **Recommandation : garder `pass_always`** tant qu'une politique qui
   joue ne bat pas l'aveu sur les deux paires — et écrire le résultat même s'il est « réagir fait
   perdre », qui serait une mesure et non un échec.
9. `game:measure` Lux/Garen graine par graine sous le défaut inchangé : **identique** attendu (le
   défaut est `pass_always`), et c'est la preuve de non-régression ; si ça bouge, un pas s'est
   inséré et c'est un défaut.
10. Documentation : ce dossier ; `.agent/moteur.md` (le tableau des `kind` — la ligne `reaction`
    porte ses politiques ; `PassAlwaysPolicy` `#aveu` réécrit au présent) ; `.agent/ai.md` (neuf
    lectures si A) ; `.agent/database.md` (`decided_by` sous `kind = reaction` : trois valeurs) ;
    `.agent/plateau.md` — **rien** ; `docs/rules-citations.md` ; `make measures-index`.

### Mesures de fin

Les deux paires × trois politiques, publiées telles quelles ; `ActionFeature` 8 ou 9 ;
`session_decisions.decided_by` gagne `first_reaction` et `best_score:*` sous `kind = reaction` ;
`make test` / `test-suites-check` / `stan` / `cs` / `rules-check` ; `make db-e2e` (les plateaux
pré-montés ont des sièges CPU sous le défaut : identiques attendus).

## Hors périmètre — nommé

- **contrer** en partie CPU : `Wind Wall` n'est dans aucune liste — l'occupant reste le chemin HTTP
  de la 72 ; le jour où une liste en porte, rien n'est à écrire ;
- **le Showdown** (347.1) : la même offre (une carte ou une capacité), la même passe déguisée
  (`pass_focus_always`) — 17 fenêtres à alternatives sur 924. La politique de Showdown est le
  **jumeau** de celle-ci et devrait suivre dans la même forme ; à cadrer sur ce chiffre, pas à
  glisser ici ;
- une lecture « *le sort adverse est-il dangereux* » — une opinion, pas une lecture ;
- `[Hidden]` (811) et sa Reaction gagnée (811.6) ;
- le Smart Pass (humain) ; tout JS/CSS.

---

## Livrée le 2026-09-06 — trois tranches, trois commits

| Tranche | Ce qui est livré |
|---|---|
| **T1** | `ReactionPolicy::choose(ReactionView): ?string`, `ReactionView` / `OfferedReaction` / `ReactionActionKind`, `FirstReactionPolicy`, `ReactionPolicyCatalog`, `ReactionViewFactory`, `RiftboundReactionAction` (extrait de `RiftboundApplySessionAction`), `passReaction()` → `reactionWindow()`, `deck_plan:{politique de Reaction}`, `GameSessionCpuReactionTest` |
| **T2** | `BestScoreReactionPolicy`, `ActionFeature::AnswersOpponent` (338.1.b), `RiftboundActionFeatures::forReactionWindow()`, le profil `best_score:*` qui remplace **quatre** genres |
| **T3** | les six mesures ci-dessous, la non-régression Lux/Garen, et la documentation |

<a id="mesure-dentree"></a>
## Mesure d'entrée — les trois réponses, prises avant d'écrire une ligne

**1. L'offre montre-t-elle une Reaction à un siège au POOL VIDE mais aux RUNES PRÊTES ? → OUI.**
Plateau monté comme le cadrage le demande (siège 1, `Discipline` en main, sort adverse finalisé, une
unité à un Battlefield), `reactionActions()` lu directement :

| Runes prêtes | Domaine | Pool | Reactions offertes | Offre |
|---|---|---|---|---|
| 2 | Mind | `energy=0 power=[]` | 1 | `chain:pass_priority`, `play:p1:ogn-058-298:0` |
| 12 | Mind | `energy=0 power=[]` | 1 | idem |
| 2 | Chaos | `energy=0 power=[]` | 1 | idem |
| 12 | Chaos | `energy=0 power=[]` | 1 | idem |

`RiftboundPlayableCards::among()` juge sur le **budget des sources** (`sourcesOn($base)` plus le
pool), pas sur le pool seul — la lecture que la 42 T2 avait posée pour Deflect vaut ici telle quelle.
**La tranche 1 n'était donc pas dans l'offre**, et le cadrage l'avait prévu comme la branche à ne
pas prendre.

**2. Le chemin `pay` s'ouvre-t-il depuis une fenêtre 338.1 ? → OUI, structurellement.**
`advance()` lit `$board->chain()->oldestPending() !== null => payPending()` **avant**
`!$board->chainIsEmpty() => reactionWindow()`, et `payPending()` ne regarde aucune phase — il lit
l'offre, les options de paiement et tape. Une Reaction posée en item Pending route donc vers `pay` au
pas suivant, quelle que soit la fenêtre qui l'a produite. Le scénario de T1 le vérifie de bout en
bout : `play:` → `target:` → deux `add:exhaust:`.

**3. Le dénominateur de la task** — `Lee Sin Champion Deck` / `Garen Proving Grounds`, 30 parties,
`deck_plan` : **632 fenêtres `kind = reaction`, dont 3 portent un `play:` dans `alternatives`**
(les trois sont `Discipline`, ogn-058-298, siège 0). Les 629 autres n'offraient que la passe et
portent `only_legal_action`. Le `showdown` voisin : 450 fenêtres, 2 à plus d'une alternative.

**Coverage à l'entrée** : 46 jouables avec effet / 228 exécutables sans effet / 906 refusées — le
cadrage citait 42/225/913, déplacé par les tasks 73 et 78 entre le cadrage et la livraison.

<a id="mesures"></a>
## Mesures — deux paires × trois politiques, publiées telles quelles

Toutes à 30 parties, graines 1..30, `--behaviour1` seul modifié ; le siège 2 reste `deck_plan`.

| Paire | Politique du siège 0 | Victoires | Pas | Demi-tours (moy.) | Fenêtres | dont une réponse offerte | Reactions jouées |
|---|---|---|---|---|---|---|---|
| Lee Sin / Garen | `pass_always` (défaut) | **15 / 15** | 10 328 | 20,8 | 632 | 3 | 0 |
| Lee Sin / Garen | `first_reaction` | **15 / 15** | 10 328 | 20,8 | 635 | 3 | **3** |
| Lee Sin / Garen | `best_score:uniform` | **0 / 30** | 9 275 | 19,6 | 296 | 0 | 0 |
| Orn 9 Seals / Garen | `pass_always` (défaut) | **4 / 26** | 9 344 | 19,1 | 416 | 4 | 0 |
| Orn 9 Seals / Garen | `first_reaction` | **4 / 26** | 9 279 | 19,1 | 508 | 4 | **4** |
| Orn 9 Seals / Garen | `best_score:uniform` | **0 / 30** | 7 633 | 18,5 | 0 | 0 | 0 |

**⚖️ n°4 — LE DÉFAUT NE CHANGE PAS, et le résultat est « réagir ne change rien ».** `first_reaction`
joue **7 Reactions sur 7 fenêtres qui en offraient une**, sur **1 143 fenêtres** au total, et
n'obtient **pas une victoire de plus** sur l'une ou l'autre paire. Ce n'est pas un échec de la
politique : c'est la mesure de ce que le corpus laisse jouer, la phrase que `.agent/moteur.md`
répète depuis la task-07.

**Sur Lee Sin/Garen les deux relevés sont IDENTIQUES jusqu'au nombre de pas**, ce qui a d'abord
ressemblé à un défaut et n'en est pas un : les trois Reactions sont bien jouées (`action_id LIKE
'play:%'`, sessions 35/39/44), et le journal des mêmes graines montre la compensation —
`discretionary 105 → 102`, `pay 10 → 12`, `reaction 26 → 27` sur la graine 5. Les snapshots par
partie (418 / 452 / 433) et le gagnant sont inchangés graine par graine.

**`best_score:uniform` est publié tel quel et ne mesure PAS la fenêtre** : il remplace **quatre**
genres à la fois (410.1, 355.8, 422.1.a, 338.1), donc son 0/30 dit ce que des poids uniformes valent
en Main Phase — le résultat connu depuis la task-31 — et rien de la Reaction. Sur Orn il ne produit
même **aucune fenêtre** : sans carte jouée, aucune Chain ne s'ouvre.

<a id="la-813-1-c-1-na-aucun-occupant"></a>
### Ce que la mesure a trouvé sans le chercher : un CPU ne réagit QUE sur son propre tour

Les **7** Reactions jouées le sont toutes sur le tour du siège lui-même (`turnPlayerIndex` = le
siège), et la Chain n'y porte qu'un item, **contrôlé par ce même siège**. Deux conséquences :

- **la 813.1.c.1 (« *may be played … during another player's turn* ») n'a aucun occupant en partie
  CPU** sur ces deux paires. Le motif est la 337.4 : le contrôleur d'un item finalisé reçoit Priority
  le premier, donc la première fenêtre d'une Chain est toujours celle du joueur qui vient de jouer —
  et l'autre siège, sous `pass_always`, n'ouvre jamais de Chain à laquelle répondre ;
- **`answers_opponent` a lu `0.0` sept fois sur sept.** La lecture est écrite, testée dans les deux
  sens et correcte ; elle n'a simplement **aucun occupant mesuré**. C'est un aveu daté du moteur qui
  le porte, pas un défaut de la lecture — le jour où les deux sièges répondront, elle vaudra `1.0`.

### Non-régression

`riftbound:game:measure --deck1="Lux Proving Grounds" --deck2="Garen Proving Grounds" --runs=30`
sous le défaut inchangé : **24 / 6, 12 645 pas, 539 cartes jouées, 23,7 demi-tours** — la valeur que
`src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#419-4-a` publie depuis la task-72, **identique**. `deck_plan:pass_always` rend par
ailleurs le relevé de `deck_plan` au caractère près (15/15, 10 328 pas), ce qui vérifie que le
préfixe nommé et le défaut nu sont bien le même profil.

## Hors périmètre — tenu

- **contrer en partie CPU** : `Wind Wall` n'est dans aucune liste, rien n'est écrit pour elle ;
- **le Showdown (347.1)** : `pass_focus_always` n'a pas bougé, et reste le seul aveu des cinq genres
  sous un profil qui note. Son jumelage avec cette task est nommé dans le cadrage, pas glissé ici ;
- **`[Hidden]` (811)**, le Smart Pass, et **zéro ligne de JS ou de CSS**.
