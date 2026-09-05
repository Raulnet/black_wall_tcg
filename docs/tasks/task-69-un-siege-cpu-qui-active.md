# Task 69 — un siège CPU qui ACTIVE : l'aveu de la 378 devient mesurable

**Cadrée le 2026-09-05, DEUXIÈME task du plan 7 (après la 68) — affectée à OPUS** (`opus-moteur`,
effort medium). **Les trois ⚖️ sont CONFIRMÉS par Raulnet le 2026-09-05, sur la recommandation à chaque fois** : mesurer les DEUX ordres (n°1), le préfixe `deck_plan:` (n°2), le défaut sur un chiffre seul (n°3). Zéro JS/CSS.

## Le fait

Trois tasks de suite finissent par la même phrase : « *un siège CPU n'active jamais* » — la 63
(`[Weaponmaster]`, un `[Equip]` est une capacité activée), la 64 (« *Spend 2 XP:* », 19 cartes) et
la 65 (les activations depuis le Trash). Leurs mesures CPU contre CPU sont donc **muettes sur ce
qu'elles ont livré** : l'XP est gagné mais jamais dépensé, aucun Equipment n'est attaché en partie,
et `.agent/plateau.md:414-425` bloque trois plateaux pré-montés (`order_triggers`, `[Accelerate]`,
`[Empower]`) sur ce même mur — « *ce qui le débloquerait n'est pas une carte mais un CardScorer* ».

**Ce n'est pas un trou du moteur, c'est un AVEU nommé** : `FirstPlayThenFirstMovePolicy`
`#never-activates` (`:83-107`) écrit que la 378 (« *The controlling player chooses **when and
whether** to activate* ») est un jugement qu'aucune ligne ne sait porter, et le laisse hors de
`ORDER`. Ce qu'il faut savoir avant d'écrire : **une politique qui active EXISTE déjà**. La task-44
T1 (`a4755c4`) a fait entrer `MainPhaseActionKind::Activate` dans les candidates notées de
`best_score:*` avec un vecteur complet, et a posé la garde de la 402.3 que son premier plantage a
révélée. Mais `best_score:uniform` **perd** contre l'aveu (task-31 : 20-10 → 13-17 sur Lux/Garen,
21-9 → 15-15 sur Lee Sin), donc le ⚖️ n°1 de la task-31 garde `first_play_then_first_move` par
défaut — « *un défaut change sur un chiffre* ». Résultat : le profil par défaut n'active jamais, et
le seul qui active est celui qu'on n'a pas le droit de prendre pour référence.

**Ce que cette task fait** : un second aveu, qui active, **mesuré contre le premier** — de quoi
rendre observables trois mécaniques livrées, et de quoi poser la question du défaut sur un chiffre.

## Mesure d'entrée (à rejouer sur la base de la branche)

`game:measure` Lux/Garen sous `deck_plan` : 24-6, 12 645 pas, 539 cartes jouées (task-65) — et
**zéro** `activate:` joué. Sur Fiora/Garen (la paire à `[Equip]` de la task-44), sous `deck_plan` :
zéro `activate:`. Les `alternatives` du journal portent pourtant les activations offertes : c'est
la première chose à compter (« *il n'avait rien à activer* » contre « *il a choisi de ne pas* »).

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Game/Decision/MainPhase/FirstPlayThenFirstMovePolicy.php:83-107`
  (`#never-activates`), `:109` `NAME`, `:113-120` `ORDER = [Play, Move]` — la seule politique de
  Main Phase nommée ;
- `…/MainPhase/MainPhaseActionKind.php:31-75` — `Pass`, `Add`, `Undo`, `Play`, `Move`, `Activate` ;
  `…/MainPhase/MainPhaseView.php:112-123` — `candidates()` n'exclut qu'`Undo` ; `…/Service/GameSetup/
  MainPhaseViewFactory.php:97` — `parseActivate()` range un `activate:` sous `Activate` ;
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php:96` `DEFAULT =
  'deck_plan'`, `:111` `SCORED = 'best_score:'`, `:150-175` `profile()` — les **onze** genres d'un
  profil, tous au défaut sauf le mulligan, `:240-262` `weightsIn()` — l'interception par préfixe ;
- `src/Plugin/Riftbound/Game/Decision/Mulligan/MulliganPolicyCatalog.php:39-70` — les formes de
  `behaviour` connues : `keep`, `unplayable_first_turn`, `declared:0,2` ;
- `src/Api/GameSessionController.php:267-285` — `assertBehavioursExist()` : un `behaviour` hors de
  `seatBehaviours()` est refusé en `422` à la création ;
- `docs/tasks/task-44-*.md` — `Activate` notée depuis la 29, la 402.3, les runs `fiora-v1`/`lux-v3` ;
  `docs/tasks/task-31-*.md:426-427` — la mesure qui a gardé l'aveu ;
- la 144.2 : « ***Exhausting** the Unit is the Cost for this action* » (le Move) — donc une unité
  qui a bougé ne peut plus payer un `exhaust:self`, et une unité qui a activé ne peut plus bouger.
  **L'ordre entre `Activate` et `Move` n'est pas cosmétique** : il décide lequel des deux gestes
  une unité fait dans son tour.

<a id="caitlyn"></a>
**Ce que l'ordre ne peut PAS résoudre, et qui borne cette task (Raulnet, 2026-09-05, sur des
cartes).** Deux unités veulent l'inverse l'une de l'autre : `Lee Sin, Ascetic` (« *exhaust : Buff
me* ») activerait avant de bouger, `Caitlyn, Patrolling` (« *exhaust : Deal damage equal to my Might
to a unit at a battlefield. Use this ability only while I'm at a battlefield* ») ne peut activer
**qu'après** être arrivée — et une fois épuisée, elle ne bouge plus. Trois conséquences à écrire
plutôt qu'à découvrir :

- **la restriction est déjà lue par l'OFFRE**, pas par la politique : « *only while I'm at a
  battlefield* » est une `ActivationRestriction` (377.2.b), donc en base l'activation de Caitlyn
  n'est **pas offerte** (ou l'est en `unavailable: restricted`), et l'ordre `[Play, Activate, Move]`
  passe au Move sans rien perdre — elle activera au tour suivant, prête au Battlefield. L'ordre ne
  décide donc que du cas où **les deux sont offerts** dans le même pas ;
- **le combo est ce qu'un aveu ne verra jamais** : Caitlyn épuise pour frapper, puis `Ride the
  Wind` (`ogn-173-298`, « *[Action] Move a friendly unit and ready it* ») la déplace sur un autre
  Battlefield **et la readie**, et elle frappe à nouveau (exemple de Raulnet). `Ride the Wind`
  n'est d'ailleurs pas exécutable aujourd'hui — son `move` demande une destination choisie, là où
  le handler ne sait rendre qu'en base (`EffectExecutor::moveToBase()`) : le combo attend deux
  choses, un scoreur ET ce handler. Aucune liste
  `ORDER` ne sait qu'une seconde activation devient possible *parce qu'*une carte de la main la
  rendra prête — c'est un jugement sur deux cartes, exactement la 378 telle que
  `#never-activates` la décrit, et c'est le cas d'usage d'un **scoreur** qui lit la main. Hors
  périmètre, nommé pour que la mesure du point 5 soit lue avec ça en tête : un aveu qui active
  « la première offerte » peut **perdre** contre un aveu qui n'active pas, et ce ne sera pas une
  preuve que l'activation est mauvaise ;
- **la mesure compte les deux directions** : activations jouées, mais aussi Moves *rendus
  impossibles* par une activation (une unité épuisée par sa capacité qui n'a plus bougé) et
  activations *rendues impossibles* par un Move — deux colonnes de plus dans le tableau du point 5,
  lisibles dans le journal (`alternatives` avant, offre après).

## Spécification — trois tranches, un commit chacune

### T1 — un second aveu, paramétré par son ORDRE

1. **⚖️ n°1 — l'ordre. Recommandation : ne pas choisir, MESURER les deux.** Une seule classe
   `FirstPlayThenActivatePolicy`… non : une politique **paramétrée** par sa liste `ORDER`, avec
   **deux noms fermés** — `first_play_activate_move` (`[Play, Activate, Move]`) et
   `first_play_move_activate` (`[Play, Move, Activate]`). Tout le reste est celui de
   `first_play_then_first_move` : la première offerte du genre, `#sans-add` (la 316.3), la 305 quand
   rien ne reste. Le docblock `#never-activates` est **réécrit au présent** : l'aveu a désormais un
   voisin qui active, et ce qu'il avoue est que « *la première activation offerte* » n'est pas un
   jugement non plus — c'est l'aveu suivant, nommé.
2. **`decided_by` porte le nom de la politique**, comme aujourd'hui, donc deux parties sous deux
   ordres ne se confondent pas après coup. Aucune colonne ne bouge.
3. **Ce qu'une activation coûte est déjà vérifié par l'offre** (402.3, le coût, la restriction) :
   la politique prend une entrée de l'offre, jamais une capacité. Une activation qui suspend
   (cible, coût de base) suit ensuite les politiques des autres genres du profil
   (`first_legal_target`, `declines_optional_costs`…) — rien de neuf.

### T2 — le nom qu'un siège porte, et la mesure

4. **⚖️ n°2 — comment un `behaviour` nomme ce profil. Recommandation : le préfixe `deck_plan:`.**
   `deck_plan:first_play_activate_move` = le profil `deck_plan` (mulligan du playbook, repli
   `unplayable_first_turn`) avec **cette** politique de Main Phase ; `deck_plan:first_play_then_
   first_move` est le défaut d'aujourd'hui écrit en toutes lettres. C'est la forme de
   `best_score:{profil}` — un préfixe qui dit le profil, un suffixe qui nomme ce qui varie — et
   une **liste fermée** : un nom inconnu tombe en `422` à la création (`seatBehaviours()` les
   déclare). Écarté : un mot nouveau par ordre (`deck_plan_activating`), illisible dès le
   troisième, et un `--main-phase=` séparé, qui donnerait deux colonnes pour un profil.
5. **La mesure**, `game:measure`, 30 graines, `deck_plan` contre chacun des deux nouveaux, sur
   **quatre** paires : Lux/Garen (référence — attendu : peu ou pas d'activations, dire combien),
   Fiora/Garen (`[Equip]`, task-44), la paire de la 64 qui porte « *Spend N XP* » (`Vex Champion
   Deck` contre elle-même, mais sous `deck_plan` cette fois, le playbook n'étant pas cassé —
   task-64 `#rouges-du-worktree`), et Lee Sin/Garen (la Legend `Blind Monk`, task-68). Publier par
   paire et par ordre : victoires, `activate:` joués, Equipment attachés, XP dépensé, longueur —
   et le compte des activations **offertes et déclinées** sous `deck_plan`, qui est le coût de
   l'aveu enfin chiffré.
6. Les **trois plateaux pré-montés** de `.agent/plateau.md:414-425` : `app:e2e:stage` accepte un
   siège CPU avec un `behaviour` nommé ? Si oui, tenter de produire un état `order_triggers` (un
   lot de deux déclenchements d'un même siège — la 64 en nomme deux decks) et un `[Accelerate]`
   déclaré, avec un siège `deck_plan:first_play_activate_move`. **Publier le résultat, plateau
   écrit ou non** : « 210 parties n'en ont produit aucune » était mesuré sous un CPU qui n'active
   pas. Le e2e qui les jouerait est **hors périmètre** (JS) : ici on ne fait que rendre l'état
   atteignable.

### T3 — le défaut, sur un chiffre

7. **⚖️ n°3 — `deck_plan` change-t-il de politique de Main Phase ? Recommandation : SEULEMENT si
   la mesure du point 5 le dit** — un ordre qui active fait **au moins aussi bien** sur Lux/Garen
   (la référence) **et** mieux sur au moins une paire à activations ; sinon le défaut ne bouge pas,
   et les deux nouveaux noms restent des `behaviour` de mesure, comme `keep`. C'est le ⚖️ n°1 de la
   task-31 relu à l'identique. Si le défaut bouge, `.agent/database.md` (le paragraphe `deck_plan`)
   et `.agent/moteur.md` (le tableau des `kind`, ligne `discretionary`) se réécrivent au présent,
   et l'ADR porte le chiffre.

### Mesures de fin

Coverage **inchangée** (une politique ne compile rien — le dire), `GameEvent` inchangé, **zéro
schéma**. Le tableau du point 5 en entier. `make test`/`test-suites-check`/`stan`/`cs`/
`rules-check`, `make ai-profiles-import` inchangé (aucun poids : c'est un aveu, pas un score).
Documentation : ce dossier, `.agent/moteur.md` (le tableau des `kind` : `discretionary` gagne les
deux noms, l'aveu `never_activates` est daté), `.agent/database.md` (`session_decisions` :
`never_activates` n'est plus « nulle part » — la ligne du tableau « DEUX AVEUX… » se réécrit),
`.agent/plateau.md:414-425` (les trois plateaux : ce qui a été atteint), `make measures-index`.

## Hors périmètre — nommé

Une **lecture** (feature) pour les activations dans `ActionFeature` — `uniform` perd, et ajouter
une lecture pour qu'il gagne serait choisir un poids par son effet ; le changement du défaut sur
autre chose qu'un chiffre ; les e2e des trois plateaux (JS) ; une politique de **Reaction** qui
joue autre chose que la passe (le mur suivant, task-72 le nomme pour `counter`) ; tout JS/CSS.

<a id="mesures"></a>
## Mesures — l'aveu de la 378, enfin chiffré (T2, 2026-09-05)

`riftbound:game:measure`, **30 graines (1..30)** par case, **quatre paires × trois profils de
siège 0**, le siège 1 restant `deck_plan` partout — 360 parties, toutes terminées. Le premier
profil de chaque bloc est la **référence** : `deck_plan` nu, c'est-à-dire
`first_play_then_first_move`, celui qui n'active jamais.

Les cinq dernières colonnes sont lues dans `session_decisions` et jamais dans un plateau :
« activations jouées » compte les `action_id` en `activate:`, « offertes » les pas dont les
`alternatives` en portaient au moins une, « déclinées » ceux où elle était offerte et non prise.
« attach » vient du tableau `effet résolu` de la commande, « XP » des `detail` qui mentionnent
l'XP (730.2).

| Paire | Siège 0 | Victoires | Demi-tours moy. / σ | Pas | Cartes | Résol. | Activ. jouées | Offertes | Déclinées | `attach` | XP |
|---|---|---|---|---|---|---|---|---|---|---|---|
| Lux / Garen | `deck_plan` | **24-6** | 23,7 / 4,9 | 12 645 | 539 | 351 | 0 | **0** | 0 | 0 | 0 |
| Lux / Garen | `…:first_play_activate_move` | **24-6** | 23,7 / 4,9 | 12 645 | 539 | 351 | 0 | 0 | 0 | 0 | 0 |
| Lux / Garen | `…:first_play_move_activate` | **24-6** | 23,7 / 4,9 | 12 645 | 539 | 351 | 0 | 0 | 0 | 0 | 0 |
| Fiora / Garen | `deck_plan` | **1-29** | 19,2 / 2,1 | 7 784 | 332 | 34 | 0 | **101** | 101 | **0** | 0 |
| Fiora / Garen | `…:first_play_activate_move` | **13-17** | 21,5 / 3,3 | 10 394 | 345 | 359 | **324** | 360 | 36 | **324** | 0 |
| Fiora / Garen | `…:first_play_move_activate` | **14-16** | 21,5 / 3,4 | 10 400 | 344 | 361 | **326** | 464 | 138 | **326** | 0 |
| Vex / Vex | `deck_plan` | 19-11 | 21,9 / 3,8 | 8 670 | 223 | 101 | 0 | **127** | 127 | 0 | **0** |
| Vex / Vex | `…:first_play_activate_move` | 19-11 | 21,9 / 3,8 | 8 714 | 223 | 112 | 11 | 34 | 23 | 0 | **11** |
| Vex / Vex | `…:first_play_move_activate` | 19-11 | 21,9 / 3,8 | 8 714 | 223 | 112 | 11 | 69 | 58 | 0 | **11** |
| Lee Sin / Garen | `deck_plan` | 16-14 | 21,5 / 2,5 | 9 328 | 309 | 111 | 0 | **458** | 458 | 0 | 0 |
| Lee Sin / Garen | `…:first_play_activate_move` | 17-13 | 21,5 / 2,4 | 10 459 | 308 | 310 | **199** | 263 | 64 | 0 | 0 |
| Lee Sin / Garen | `…:first_play_move_activate` | 17-13 | 21,4 / 2,4 | 10 270 | 307 | 285 | **175** | 474 | 299 | 0 | 0 |

**La ligne de référence de Lux/Garen reproduit la task-65 au chiffre près** — 24-6, 12 645 pas,
539 cartes jouées — ce qui est le contrôle qu'on attend d'une mesure rejouée sur une autre base.

### Ce que le tableau dit, et ce qu'il ne dit pas

**1. Le coût de l'aveu est chiffré pour la première fois, et il vaut 686 pas.** Sous `deck_plan`,
« il n'avait rien à activer » et « il a choisi de ne pas activer » se distinguent enfin : la
colonne « offertes » vaut **0** sur Lux/Garen (rien n'était jamais offert — l'aveu n'y coûtait
littéralement rien) et **101 / 127 / 458** sur les trois autres, toutes **déclinées**. C'est ce que
`FirstPlayThenFirstMovePolicy` `#never-activates` promettait de rendre mesurable, et personne ne
l'avait encore compté.

**2. Trois mécaniques livrées deviennent observables en partie.** `attach` passe de **0 à 324**
(l'`[Equip]` de la task-63, aucun Equipment n'avait jamais été attaché dans une partie CPU) et
l'XP se **dépense** onze fois (la task-64, « *Spend N XP* ») là où il n'était que gagné. Les
résolutions suivent : 34 → 359 sur Fiora, 111 → 310 sur Lee Sin.

**3. Les colonnes « offertes » et « déclinées » ne se comparent PAS d'une ligne à l'autre**, et
c'est la borne de lecture la plus importante du tableau. Activer change le plateau, donc les pas
suivants n'offrent plus la même chose : Vex passe de 127 offertes à 34, non parce que le moteur en
offre moins mais parce que la partie a divergé au premier pas. Seule la ligne de **référence** dit
« combien l'aveu a refusé », et c'est la seule lecture qu'on en tire.

**4. La paire de référence est INSENSIBLE aux deux ordres, et c'est un résultat.** Lux/Garen rend
trois relevés **identiques au pas près** — aucune activation n'y est jamais offerte, donc
`[Play, Activate, Move]` et `[Play, Move, Activate]` s'y réduisent tous deux à `[Play, Move]`.
La condition « au moins aussi bien sur la référence » du ⚖️ n°3 y est donc satisfaite par
**égalité stricte** et non par un écart favorable.

**5. Ce que la mesure ne prouve PAS.** Rien ici ne juge « la première activation offerte » comme
stratégie : `#caitlyn` prévenait qu'un aveu qui active peut perdre contre un aveu qui n'active pas,
et ce n'est pas ce qui arrive — mais l'inverse n'est pas davantage démontré. Fiora/Garen mesure
qu'**attacher un Equipment vaut mieux que ne rien faire de sa Main Phase**, ce qui est une
propriété de la paire autant que de la politique. `.agent/moteur.md` le répète depuis la task-07 :
*une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse jouer*.
