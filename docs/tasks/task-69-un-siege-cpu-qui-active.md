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
