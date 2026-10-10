# Moteur Riftbound — Un siège CPU dans une fenêtre, et ce que l'offre porte

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 690 à 769 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="un-siege-qui-joue-dans-un-showdown"></a>
**ET IL JOUE DANS UN SHOWDOWN, PAR LE MÊME CHEMIN** (347, task-115). `ShowdownPolicy` portait
`passes(): bool` **sans vue** dix plans de plus que sa jumelle, donc `pass_focus_always` n'y était
pas un choix mais la seule valeur exprimable ; elle porte `choose(ShowdownView): ?string`, et
l'exécution traverse le **même** `RiftboundShowdownAction` que `POST /action`
(`#jamais-deux-listes` posé sur un exécuteur). **`ReactionView` et `ShowdownView` restent deux
vues** : la 338.1 rend Priority, la 347.2 rend le **Focus**, et un Showdown se tient **à un
Battlefield** là où l'étape Execute ne se tient nulle part — c'est ce que la seconde porte en plus
(le lieu et ses deux garnisons). Jouer là n'ajoute **aucun genre de pas** : la 347.1.a met la carte
sur la Chain « *as normal* », donc la 355.2, la 355.8 et la 445 s'ouvrent après, lues avant cette
branche par `advance()`.

**Le défaut reste l'aveu, et pour une raison qui n'est plus seulement un chiffre** : ce qu'un siège
DÉCIDE dans une fenêtre est un produit du plan de jeu et des simulations, pas une politique écrite à
la main ([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
Ce que la task livre est que `first_showdown_play` **existe** et se nomme par `behaviour` — le
troisième genre derrière le préfixe `deck_plan:`, trois vocabulaires disjoints.

**⚠️ `decided_by` a changé de valeur sur une fenêtre SANS choix** : `only_legal_action` quand l'offre
n'avait que la passe, le nom de la politique sinon — la règle de `reactionWindow()` `#passe`,
appliquée à la 347. Mesuré : 4 fenêtres répondables sur 1 022 pour la paire de référence, 15 sur 286
pour une paire à Showdowns fréquents, et 14 `Discipline` jouées là où zéro l'était. Récit et
mesures : [task-115](../../../../../docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md#mesures).

<a id="un-siege-qui-repond"></a>
**UN SIÈGE CPU RÉPOND DANS LA FENÊTRE, ET IL JOUE PAR LE CHEMIN DE L'HUMAIN.** `ReactionPolicy`
porte `choose(ReactionView): ?string` — une interface **sans vue** ne pouvait rendre qu'une réponse,
donc `pass_always` n'était pas un choix mais la seule valeur exprimable — et l'exécution traverse le
**même** `RiftboundReactionAction` que `POST /action` (`#jamais-deux-listes` posé sur un exécuteur).
Jouer une Reaction n'ajoute **aucun genre de pas** : la 338.1.a.4 renvoie au Process of Play, donc la
355.8 et la 445 s'ouvrent après, lues avant cette branche par `advance()`.

**Le défaut reste l'aveu**, et sur un chiffre : `first_reaction` change **7 fenêtres sur 1 143** et
**aucune issue** sur les deux paires de mesure. Les 7 sont jouées sur le tour du siège lui-même,
donc la 813.1.c.1 (« *during another player's turn* ») n'a **aucun occupant** en partie CPU — et
`answers_opponent` y lit `0.0` sept fois sur sept. Récit et mesures :
[task-74](../../../../../docs/tasks/task-74-un-siege-cpu-qui-reagit.md#mesures).

**Un défaut que ce producteur a révélé, et qu'il faut ne pas reperdre** :
`RiftboundTurnEngine::outstanding()` lisait « un item est **Pending** » là où la 336 et la 310.2
disent « une **Chain existe** ». Les deux réponses coïncidaient tant qu'un permanent résolvait dans
son propre pas ; avec un sort qui reste Finalized pendant la fenêtre, elles divergent, et un
`[Reaction]` joué sur le tour adverse (813.1.c.1) aurait laissé ce tour piocher sa carte en plein
état Closed — sans que rien ne plante.

**Ce que la 426 ajoute au genre `target`** : la cible d'un « *Counter a spell* » n'est pas un objet
du Board mais un **Chain Item finalisé** (355.9.a.2, « *"Spell" and "ability" refer to objects on
the Chain* »). `TargetRequirement::$onChain` est le seul de ses six champs qui change la **zone
balayée** au lieu de filtrer une candidate, et la 355.9.c — dont le règlement donne l'exemple mot
pour mot, « *A spell that says "Counter a spell" cannot target itself* » — est portée par cette même
collecte plutôt que par un `excludes`. Le `location` servi est `chain`, sans index (330.1).

**Une valeur d'`AwaitingKind` sans producteur LÈVE** plutôt que de figurer dans un `match` qui ne
s'exécute jamais ; `AwaitingKindProducerTest` vérifie les deux sens. L'attente `choice` porte
**trois** questions et cite la règle de celle qui est ouverte.

### Ce que l'OFFRE porte, et ce qu'elle refuse

Ce que la 353 offre est borné par ce que le moteur sait **exécuter** (340.1,
`RiftboundEffectCompiler`). Les trois colonnes courantes — cartes qui compilent un effet,
exécutables sans rien exécuter, refusées par motif — sont **mesurées et jamais déclarées** :
`make effects-coverage` les recalcule sur tout le corpus, et le tableau du `CLAUDE.md` racine publie
le relevé du jour. Les mouvements historiques de ces chiffres vivent dans le dossier de chaque task,
sous `## Mesures`, indexés par `.agent/mesures.md`.

<a id="liste-jouable-plateau"></a>
**« La liste jouable » N'EST PAS une fonction du seul corpus.** La 355.8 exige qu'une cible légale
existe pour poser la carte sur la Chain, donc un sort ciblé est **injouable sur un plateau vide** et
jouable dès qu'une unité s'y trouve. La question « combien de cartes le moteur sait-il jouer ? » a
**deux** réponses, et c'est leur **écart** qui est la mesure — `RiftboundPlayableCardsTest`
`#deux-listes` verrouille les deux (plateau vide / une unité à un Battlefield). Une entrante qui
**cible** grandit la seconde sans grandir la première ; une permission, un coût ou une passive
grandissent les deux. Le motif le plus fréquent d'absence est le **paiement** — le balayage n'a que
des runes Mind, donc toute carte à Power d'un autre domaine reste dehors (164.2.b) —, puis les
cartes qu'aucune main ne tient : un Battlefield, une Legend (107.4.d), un **token** (179).

**Écouter n'est pas être jouable.** Un battlefield et une Legend font partir leur capacité sans
jamais passer par une main — le montage les a posés —, donc le garde n'est pas
`RiftboundPlayableCards` mais `RiftboundEffectCompiler::listeners()`.

<a id="le-remplacement-optionnel-cpu"></a>
**UN SIÈGE CPU RÉPOND À UN REPLACEMENT OPTIONNEL PAR SA POLITIQUE DU COÛT OPTIONNEL** (371.2.a, 383.3.a,
task-160). La question est « veux-tu payer celui-ci ? » : `OptionalCostPolicy::pays()` reçoit le vrai coût, et
n'est consultée que si `replace:accept` est offert. `declines_optional_costs` décline, et
`session_decisions.decided_by` le nomme (ADR 0065). Mesure : [task-160](../../../../../docs/tasks/task-160-les-quatre-legends-unlicensed-armory-et-kraken-hunter.md#mesures).

<a id="la-capacite-accordee"></a>
**UNE CAPACITÉ ACTIVÉE ACCORDÉE PAR UNE PASSIVE EST EMPRUNTÉE PAR L'OBJET QUI LA REÇOIT** (479.3.a, 174.8, 190.6.a,
task-171 — `Forge of the Fluft`). `RiftboundActivations` `#accordees` demande à chaque objet du Board et à chaque carton de
Battlefield si sa passive atteint l'objet (`GrantedActivationShape` : des types, le camp ami de SON contrôleur — ou
les deux camps quand la population ne nomme qu'un lieu, « *Units here have "…"* », `Gardens of Becoming`,
`GrantedActivationPopulation` `#les-deux-camps`, task-187 —, sa condition relue) ; la capacité est offerte en `activate:{objet}:{n}:borrowed:{carte}:{rang}`, payée par l'objet, et
`compileAbility()` déballe le rang de la passive en la capacité qu'elle accorde. Rien n'est stocké. Mesure :
[task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="chaque-siege-defausse"></a>
**« *EACH PLAYER DISCARDS 1* » EST DÉSIGNÉ PAR CHAQUE SIÈGE DANS SA MAIN** (423.1.a, 412.1, 303.2.a, task-198 — `Minah
Swiftfoot`). L'arrêt de « *Each player kills one of their units* » posé sur la main (`EachSeatDesignation`
`#une-main-gardee`), question masquée à l'autre siège ; les cartes désignées sont défaussées ensemble. Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="toi-et-ce-joueur"></a>
**« *CHOOSE AN OPPONENT. YOU AND THAT PLAYER EACH DRAW 1* » EST DEUX PAS, LE SECOND ACCOMPLI PAR LE JOUEUR CHOISI** (412.1,
414, 355.9.a, task-212 — `Suave Negotiator`) : la grammaire écrit deux `draw`, l'acteur du second lié au `choose` de
joueur de la séquence (CardAst 2.181) ; `source: {role: controller}` est lu pour tout effet qu'un siège accomplit.
Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="une-activee-de-chaque-joueur"></a>
**« *EACH PLAYER MAY USE THIS ABILITY ONCE ON THEIR TURN* » EST OFFERTE AU JOUEUR DU TOUR, QUEL QUE SOIT LE CONTRÔLEUR DU
LIEU** (190.6.c, 377.2.b, task-215 — `Black Market`) : le carton d'un Battlefield est une source d'activation
(`RiftboundActivations` `#chaque-joueur-a-son-tour`), sa capacité à son contrôleur ou, sous
`ActivationRestriction::OncePerOwnTurn`, au joueur du tour, une fois. Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).
