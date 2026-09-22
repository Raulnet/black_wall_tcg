# Base de données et entités Doctrine

## Stratégie d'héritage : Class Table Inheritance (CTI)

La table `cards` contient les champs communs.
Chaque plugin ajoute une table dédiée (`cards_magic`, `cards_riftbound`...).
Doctrine gère le JOIN automatiquement via le discriminateur `game_type`.

Champs communs dans `cards` :
- `id`, `card_set_id`, `game_id`, `name`, `type`, `image_url`, `text`, `game_type`
- `banned` (booléen, défaut `false`) — la carte est interdite en jeu sanctionné, jouable en
  privé. Sa place est ici parce que **tout TCG a une banlist**, pas parce qu'un jeu donné en
  a une.

**`banned` est le seul champ de `cards` qu'aucun importeur n'écrit.** Il est saisi à la
main — la donnée source des cartes ne porte aucune information de légalité — alors que les
imports sont idempotents et rejoués régulièrement. Un importeur qui se mettrait à écrire cette
colonne réinitialiserait silencieusement toutes les interdictions au prochain passage ; un
test le verrouille.

À savoir avant de s'en servir : la légalité est définie **par format** et non par carte. Un
booléen dit donc « interdite dans le format qui nous intéresse », rien de plus.

## `card_legality` — la légalité par format, et le repli sur le drapeau

La table que la section précédente annonçait existe : `card_legality`, clefée
`(carte, format)` et rattachée à un `game_id` comme toute entité de jeu. C'est le modèle que
tout TCG demande — Riftbound l'écrit dans ses règles, un deck étant « subject to card legality
of the **Format** being played » — donc elle vit dans le Core, à côté du drapeau qu'elle
généralise.

**Le drapeau reste, et le repli porte sur l'existence du format, pas sur un résultat vide.**
C'est la seule subtilité de `CardLegalityResolver` et elle mérite d'être lue avant d'y
toucher : « rien n'est interdit dans ce format » et « ce format n'a jamais été saisi » rendent
tous deux un ensemble vide et disent le contraire l'un de l'autre. Le résolveur demande donc
d'abord si le format a la moindre ligne ; sinon il répond par `Card::$banned`, et annonce un
format `null` — un aveu, pas un oubli. Clefer sur le vide ferait qu'une base fraîche
certifierait légal tout ce qu'on lui présente.

**Seul l'état « banni » est modélisé.** Une liste « restreinte » — une carte légale en moins
d'exemplaires que la limite de copies n'autorise — demanderait une règle qui fixe ce nombre,
et aucun règlement chargé ici n'en définit. La colonne gagnera un état le jour où un document
le définit, pas avant.

**Comme `banned`, aucun importeur n'écrit cette table**, et pour la même raison : la donnée
est saisie à la main, les imports sont idempotents et rejoués. Un test balaie tous les
dossiers d'import de tous les plugins — pas un fichier nommé, pour qu'un second jeu soit
couvert sans qu'on y pense.

## Le règlement : structure et traduction sont deux tables

Comme la banlist, **tout TCG a un règlement numéroté** — `game_rules` vit donc dans
`src/Core/Rule/`, et le parsing du document d'un jeu donné reste dans son plugin
(`Core/Rule/Import/`, un parseur par **format** de document — deux formats pour trois jeux).

Deux tables et non une, parce que structure et traduction n'ont pas la même durée de vie :
le document français de Riftbound traduit une révision plus ancienne (2 045 lignes de règle
contre 2 332, 346 numéros qu'il est seul à porter). Une colonne `locale` sur une table
unique dupliquerait la hiérarchie par langue et laisserait les deux copies se contredire
sur la question qu'un numéro ne doit jamais rendre ambiguë : qui est le parent de qui.

- `game_rules` — le numéro, le type (partie / section / règle), la profondeur, le parent, la
  section, la partie, et les renvois résolus dans les deux sens. **`position` porte l'ordre,
  pas le numéro** : `103.2.b` se lit entre `103.2.a.3` et `103.2.b.1`, la numérotation mêle
  chiffres et lettres au même niveau et ne trie donc pas — l'ordre du document, si.
- `game_rule_texts` — un texte par langue, avec les marques markdown du document intactes.

Les deux sont **entièrement dérivées** : `{jeu}:rules:import` les reconstruit depuis le
document, aucune donnée n'y est saisie à la main. C'est ce qui rend les rétroliens sûrs à
dénormaliser en JSON — rien d'autre que l'import ne les écrit.

**Et depuis la task-46 (2026-08-26), `game.rules_version` dit QUELLE RÉVISION la base sert** — la
date que le document déclare (`Last Updated`), recopiée telle quelle et jamais convertie en date,
les trois règlements chargés l'écrivant dans trois formats. Elle est sur `game` et non sur
`game_rules` (⚖️ n°1, option A) parce que c'est **une** information par jeu : la poser par règle
la recopierait 2 332 fois et laisserait un import interrompu porter deux révisions à la fois.
Écrite par la locale de **référence** et par elle seule — une traduction rapporte sa révision sans
l'établir, sans quoi le français de Riftbound (`30/03/2026`) répondrait pour une hiérarchie de
numéros anglaise. `null` est une réponse : ce jeu n'a pas importé son règlement, ou son document
n'en déclare aucune (le règlement de tournoi est ce cas).

Deux règlements sont chargés par `make db` :

| Jeu | Parties | Sections | Règles | Renvois | Langues |
|---|---|---|---|---|---|
| Riftbound | 4 | 45 | 2 332 | 201 | `en_EN` |
| Magic | 9 | 147 | 3 153 | 1 033 | `en_EN` |

**Cyberpunk TCG n'est plus importé** (décision Raulnet, 2026-09-04) : son document est les
Comprehensive Rules officielles, dont la numérotation n'est pas celle que le parseur lit, et le
plugin est « Règlement seul » — de la documentation, aucune règle implémentée. La raison d'être
des deux tables reste mesurable sur ce qui est chargé : le français de Riftbound porte 346
numéros que l'anglais n'a pas, ce que la colonne `locale` unique aurait rendu indistinguable
(l'ancien Cyberpunk, dont les deux langues étaient identiques numéro pour numéro, était l'issue
opposée du même modèle).

## Un siège dit qui décide, et le Core ne sait pas comment

`game_session_seats` a remplacé les colonnes `deck_one_id` / `deck_two_id` de `game_sessions`,
et le remplacement dit quelque chose que les deux colonnes ne pouvaient pas dire : **qui joue
ce siège**. `SeatController` n'a que deux valeurs — `human`, `cpu` — parce que c'est la seule
distinction dont le moteur puisse tirer une conséquence : soit une décision se calcule sans
attendre personne, soit la partie s'arrête et demande.

Ce que le Core ne porte pas, et qu'il faut résister à ajouter ici : **comment** un siège CPU
décide. La colonne `behaviour` est une chaîne opaque, même contrat que `GameSession::$mode` et
`DeckCard::$section` — le plugin possède la liste fermée des valeurs, et un enum côté Core devrait
énumérer les comportements de tous les jeux.

**Un `behaviour` désigne un PROFIL COMPLET, et pas la politique d'une seule décision** (⚖️ task-07,
Raulnet 2026-08-15). Le contrat en base ne bouge pas d'un caractère : c'est toujours une chaîne, et
le Core ne la lit toujours pas. Ce qui est tranché est ce qu'elle *désigne* côté plugin — un profil
dont le résolveur tire **une politique par genre d'attente** (`ResolvedSeatProfile::policyFor()`),
au lieu de la seule `MulliganPolicy` qu'elle nommait jusque-là. L'alternative — une colonne par
genre, ou une chaîne composite — ferait porter au Core la liste des genres d'un jeu, et rendrait deux
parties incomparables dès qu'un genre gagnerait un producteur. Un siège mesuré se nomme d'un mot.

Conséquence à ne pas lire de travers : les `behaviour` de mesure (`keep`, `unplayable_first_turn`)
n'ont pas changé de sens. Ce sont des profils dont seul le **mulligan** est nommé, les quatre autres
genres prenant le défaut — ce qui est exactement ce qu'une mesure demande, faire varier une chose à
la fois.

Un siège CPU sans `behaviour` est refusé : une partie mesurée doit pouvoir nommer la stratégie
qui l'a jouée. Un siège humain a toujours `behaviour = NULL`, ce qui n'est pas un défaut manquant
mais l'absence de la question.

**Ce que le client n'a plus à fournir, le plugin le fournit** (`defaultSeatBehaviour()`). L'écran
de création ne demande plus de choisir une politique : c'est une décision de moteur, pas une
préférence de joueur, et la faire arbitrer avant d'avoir vu une carte n'apprenait rien à personne.
Le refus n'a pas disparu pour autant, il a changé de responsable — la colonne porte toujours un
identifiant nommé, jamais `NULL`, et un identifiant hors de la liste fermée reste refusé en `422`.

Pour Riftbound ce défaut est `deck_plan` : **suivre le plan que l'étude du deck dérive** et que
la confrontation valide (`.agent/plan-de-deck.md`, « Le cycle du plan » — guideline corrigée le
2026-08-14, elle disait l'inverse). Une chaîne est un fait dérivé ; *laquelle un deck joue* est
une hypothèse dérivée de l'étude, confrontée à la simulation puis aux parties réelles, et l'écart
corrige l'étude. Choisir « la meilleure » **sans cette boucle** serait un verdict — c'est la
confrontation qui rend le choix mesurable, et `ChainCriteriaFactory` garde son contrat : résoudre
une chaîne nommée, jamais de repli silencieux. Depuis la task-14, **25 decks sur 37 portent un
playbook dérivé** — le critère qui nomme la chaîne est mesuré (plafond de l'étape 12, départagé par
l'assemblage du KPI 6). Les 12 restants n'ont aucune chaîne retenue, donc `deck_plan` s'y replie
encore sur une politique nommée — et **plus pour la majorité**.

**Le repli se lit dans la partie et non dans la colonne**, et c'est maintenant vérifiable dans les
deux sens : `session_decisions.decided_by` porte `keeps_for:{critère}` quand un plan a réellement
décidé, `unplayable_first_turn` quand il n'y en avait pas — là où `behaviour` dit `deck_plan` dans
les deux cas. Une partie ne peut donc pas prétendre avoir suivi un plan qu'elle n'avait pas.

**Et *quelles cartes* se lisent aussi, dans le journal et non dans le snapshot** — la distinction
vaut d'être tenue, parce qu'une relecture s'est trompée dessus. Le snapshot ne porte que
`mulliganedSeats` (*qu'*un siège a accompli sa 117) ; `session_decisions.detail` porte le
`MulliganOutcome` complet : les cartes écartées, les repiochées, et depuis la task-15 le **plan
suivi** — `{slug, version}`, l'identité du `.playbook.json` et l'empreinte de la dérivation qui l'a
produit. C'est ce que « Le cycle du plan » exige pour son temps 3 : un plan dérivé bouge quand
l'étude bouge, donc citer le critère ne suffit pas à dire *quelle version* a joué.

Le bloc `plan` est **absent** quand aucun plan n'a décidé — un repli, ou un siège humain qui a
choisi lui-même. L'absence est l'information, comme partout ici : un `plan` vide se lirait comme un
plan sans nom.

**`user_id` dit *lequel* d'humain**, là où `controller` ne dit que « un humain décide ». Les deux
sont nécessaires, et la preuve est ailleurs dans le modèle : `game_sessions.winner_index` est un
index et non un `User` précisément parce qu'un siège CPU n'a aucune ligne dans `user`. « Quelles
sont mes parties ? » ne se répond donc que depuis les sièges — c'est le critère `?user=` de
`/sessions`.

La colonne est **nullable même pour un siège humain**, et trois cas légitimes la laissent vide :
un siège CPU (la question ne se pose pas), une partie montée par `{jeu}:game:init` (une ligne de
commande n'authentifie personne), un joueur supprimé après coup — d'où le `ON DELETE SET NULL`,
même contrat que `deck_id` sur cette table. La contrainte « un siège humain a un utilisateur »
existe bel et bien, mais elle vit sur le chemin HTTP, seul à disposer d'une identité : l'écrire
`NOT NULL` interdirait la commande, donc toute la simulation.

**La référence de deck ne reconstruit pas la partie**, et cet avertissement a suivi les colonnes
qu'il accompagnait : `{jeu}:decks:import` réécrit chaque deck importé à chaque `make db`, donc
une partie qui se relirait depuis son deck jouerait une autre manche après une remise à zéro. Le
snapshot est autonome (il stocke des identifiants de cartes) et répond à « qu'est-ce qui a été
joué » ; la colonne ne répond qu'à « de quelle liste ça vient », d'où son `ON DELETE SET NULL`.

## Champs JSON

Les champs JSON sont utilisés uniquement quand le format est trop variable pour des colonnes fixes.
Dans les entités enfant, le coût est généralement en JSON car le format diffère par jeu.

Chaque entité enfant expose `getConvertedCost(): int` pour normaliser.

## Tables principales

| Table                  | Rattachée à     | Description                              |
|------------------------|-----------------|------------------------------------------|
| `games`                | —               | Jeux supportés                           |
| `card_sets`            | `game_id`       | Extensions/sets                          |
| `cards`                | `game_id`       | Table parente CTI                        |
| `cards_magic`          | `card.id`       | Attributs Magic                          |
| `cards_riftbound`      | `card.id`       | Attributs Riftbound                      |
| `game_rules`           | `game_id`       | Règlement : une ligne par numéro          |
| `game_rule_texts`      | `game_rules.id` | Le texte d'une règle dans une langue      |
| `card_legality`        | `game_id`       | Une carte interdite dans un format nommé  |
| `card_effects`         | `card_id`       | Effets déclarés (complète les scripts Lua)|
| `card_combos`          | `game_id`       | Combos définies                          |
| `decks`                | `game_id`       | Decks joueurs et IA                      |
| `deck_cards`           | `deck_id`       | Composition d'un deck                   |
| `deck_profiles`        | `deck_id`       | Empreinte calculée par DeckAnalyzer      |
| `ai_profiles`          | `game_id`       | Personnalités IA (agressif, défensif...) |
| `heuristic_weights`    | `game_id`       | Un poids par LECTURE (`feature`), avec sa provenance |
| `game_sessions`        | `game_id`       | Parties                                  |
| `game_session_seats`   | `session_id`    | Un siège : position, contrôleur, deck, joueur |
| `game_snapshots`       | `session_id`    | État complet à chaque tour               |
| `session_decisions`    | `session_id`    | Une décision prise : qui, quoi, parmi quoi |
| `optimizer_runs`       | `game_id`       | Un réglage de poids : sa graine, ses paramètres, sa paire |
| `heuristic_snapshots`  | `optimizer_run` | La courbe d'un run — le meilleur vecteur par génération |

## Règle importante

Toute entité rattachée à un jeu porte un `game_id`.
Les requêtes cross-game sont interdites — toujours filtrer par `game_id` en premier.

Les entités et repositories respectent aussi les limites de `.agent/conventions.md`
(méthodes < 50 lignes, lignes < 120 caractères, < 10 méthodes par classe, ≤ 10
dépendances par constructeur). Un repository qui accumule trop de requêtes spécialisées
doit être scindé plutôt qu'étendu indéfiniment.

## `ai_profiles` et `heuristic_weights` — un poids, et d'où il vient

**Entièrement DÉRIVÉES, la discipline de `game_rules` et pas celle de `card_legality`.**
`{jeu}:ai:profiles:import` les reconstruit depuis un fichier de code, rien n'y est saisi à la main,
et l'import **retire** ce que sa source ne déclare plus — un poids qui survivrait à sa déclaration se
lirait comme un poids courant. Elle est câblée dans `make db`, `make db-test` et `make db-e2e`
**après** `game:create`, pour la raison qui y met déjà le règlement et les listes de decks : une
ligne porte un `game_id`.

**`heuristic_weights.provenance` est la colonne qui compte**, et elle n'a d'équivalent nulle part
ailleurs dans ce schéma. Ce dépôt interdit le seuil choisi (`docs/PROJECT_GUIDELINES.md`,
`resources/deck-baseline/`) ; il doit donc pouvoir **compter** ceux qu'il porte quand même. Trois
valeurs, et une seule autorise un verdict :

| Provenance | Ce qu'elle dit | Producteur |
|---|---|---|
| `neutral` | **aucun choix n'a été fait** — le profil `uniform`, toutes les lectures à 1 | l'import |
| `design` | une valeur de **conception**, reprise de `.agent/ai.md`, jamais confrontée à un taux de victoire | l'import |
| `measured` | réglée contre un taux de victoire | `WeightUpdater`, depuis la task-36 (2026-08-26) |

**UN ZÉRO `measured` SUR UNE BASE FRAÎCHE DIT « aucun run n'a été gardé ici », et jamais « cette
colonne n'a pas de producteur »** : `make db` ne rejoue aucun run, parce qu'un run est une **mesure**
et qu'une mesure ne se reconstruit pas. Ce qu'un test garde est l'autre bord, et il vaut autant —
**l'import ne peut jamais forger un `measured`** : cette étiquette ne s'obtient que par un run, avec
sa graine, ses réglages et sa paire de decks.

**Le compte `neutral` SUIT LE VOCABULAIRE et montera encore**, ce qui est une propriété de `uniform`
et non un accident : ce profil est exhaustif par **construction**, donc une lecture de plus n'y est
pas une opinion de plus — c'est toujours l'absence de choix, sur une lecture de plus. Les quatre
profils de **conception**, eux, ne bougent pas : ils ne pondèrent que les deux lectures dont
`.agent/ai.md` publie un nombre, donc une lecture de plus leur est **absente** de plus.

**Une ligne par lecture, jamais un JSON de poids** : un blob se relirait aussi bien et ne saurait pas
répondre à la question ci-dessus. La provenance est par **poids** et non par profil, parce qu'un
optimiseur qui réglerait deux lectures sur cinq laisserait un profil à moitié mesuré.

**`feature` est un identifiant du PLUGIN**, opaque côté Core comme `session_decisions.kind`, `rule`
et `decided_by` : la liste fermée vit dans le plugin (**sept** lectures citant chacune sa règle), et
un enum ici devrait énumérer les lectures de tous les jeux.

**Un profil qui ne pondère pas une lecture n'a PAS de ligne pour elle**, et le Core n'invente aucun
poids par défaut. « Ce profil n'a rien à dire de cette lecture » est une réponse ; un `1.0` posé à sa
place en ferait une opinion que personne n'a écrite. Les quatre profils de `.agent/ai.md` ne
pondèrent ainsi que **deux** des sept, parce que ce document ne publie que deux nombres par profil.

**Trois colonnes que `.agent/ai.md` décrit ne sont pas créées** — `attack_threshold`,
`risk_tolerance`, `preferred_phase` : elles règlent le `BehaviorTree`, qui n'existe pas, donc
personne ne les lirait. Leurs deux **nombres** entrent quand même, en `heuristic_weights`, posés sur
les lectures dont ils nomment la posture.

## `optimizer_runs` et `heuristic_snapshots` — ce qui FONDE un poids mesuré

Écrites par la task-36 (2026-08-26), et ce sont les deux seules tables de ce schéma qui **ne sont
pas dérivées d'un fichier de code**. La distinction décide de leur cycle de vie : `game_rules`,
`ai_profiles` et `heuristic_weights` se reconstruisent à chaque `make db` depuis leur source ; un run
est une **mesure**, donc il ne se reconstruit pas — il se **refait**, en rejouant
`{jeu}:ai:optimize` avec la même graine.

**Elles existent pour que `provenance: measured` ne soit pas une affirmation en l'air.** La colonne
promet « réglée contre un taux de victoire » ; sans ces deux tables, la promesse serait
invérifiable — un nombre étiqueté, et rien pour dire par quoi, sur combien de parties ni contre qui.
C'est l'exigence que `.playbook.json` `derivedFrom` tient déjà pour un plan de deck.

**La PAIRE de decks est un champ du run, et c'est le plus important après le taux.**
`.agent/moteur.md` répète depuis la task-07 qu'« *une mesure CPU vs CPU est d'abord une mesure de ce
que le corpus laisse jouer* », et treize remesures l'ont vérifié : un vecteur réglé contre une liste
n'est **pas** un verdict sur le jeu. Les deux références sont `ON DELETE SET NULL` — la stance de
`game_session_seats.deck_id`, un `{jeu}:decks:import` réécrivant les listes à chaque `make db` — et
les deux **noms** sont recopiés à côté, ce qui survit à la remise à zéro.

**`heuristic_snapshots` porte un JSON de poids là où `heuristic_weights` porte une ligne par
lecture**, et ce n'est pas une incohérence. La seconde doit répondre à « combien de poids de ce dépôt
sont réellement mesurés », donc porter une provenance par poids ; une génération intermédiaire n'a
aucune provenance à porter — elle n'a jamais été retenue, aucun siège ne l'a jouée. C'est une
**trace**, pas un profil.

**Les graines de chaque génération y sont recopiées**, et il le fallait : deux générations ne jouent
pas les mêmes parties, donc deux taux de ce tableau **ne se comparent pas** directement. Un taux qui
baisse d'une ligne à la suivante peut être le même vecteur sur des parties plus dures.

## `session_decisions` — qui a décidé quoi, et parmi quoi

C'est le `ai_decision_logs` de `.agent/ai.md`, **renommé pour ce qu'il contient** : la moitié de
ses lignes sont des décisions humaines, le tiroir de la vue de jeu servant à suivre le
comportement de l'IA *et* du joueur. Une table nommée `ai_decision_logs` dont un rang sur deux
vient d'un humain serait un nom faux, et ce dépôt en refuse ailleurs.

Elle répond à une question qu'aucune autre table ne sait poser :

| Table | Ce qu'elle dit |
|---|---|
| `game_session_seats.behaviour` | ce qu'on a **demandé** au siège (`deck_plan`) |
| `game_snapshots.state.mulliganedSeats` | **qu'**un siège a accompli sa 117 |
| `session_decisions.decided_by` | ce qui a **répondu** (`unplayable_first_turn`) |
| `session_decisions.outcome` | si la règle l'a **acceptée** ou refusée |

Le troisième est le seul endroit où le repli de `deck_plan` devient visible après coup. Ce n'est
plus le chemin de tout le corpus : 25 decks sur 37 portent un playbook dérivé depuis la task-14, et
`decided_by` distingue donc réellement `keeps_for:{critère}` d'`unplayable_first_turn`.

**Un profil complet nomme cinq choses, et `decided_by` en porte une par décision** : le mulligan
(117), la Main Phase (410.1), le paiement (444), la fenêtre de Reactions (338.1) et le Showdown
(347). **Quatre de ces genres ont une politique qui NOTE** — la Main Phase, la cible, la défausse et,
depuis la task-74, la fenêtre ; **le Showdown reste un aveu**, et il en a deux depuis la task-115
(`pass_focus_always`, `first_showdown_play`) : la task y a livré le MÉCANISME — un siège CPU *peut*
jouer dans un Showdown, par le chemin de l'humain — et jamais la décision.

**Un aveu se retire quand ce qu'il avoue cesse d'être vrai** — c'est le critère, et c'est ce
qui distingue les cinq valeurs ci-dessous.

**QUATRE LIGNES PORTENT UN NOM DE POLITIQUE, et deux valeurs n’en sont PAS une** — la distinction
décide de ce qu'une mesure peut compter :

| Ce qui répond | Où ça se lit | Pourquoi |
|---|---|---|
| `declines_optional_costs` (383.3.a) | une valeur de `decided_by`, sous `kind = pay` | il répond à côté de `most_runes_ready` sans répondre à la même question — « quelles runes taper » (444.2.c) contre « veux-tu payer celui-ci ». Il porte son nom **même quand le pool ne couvre pas** : les taps restaient offerts, donc ce siège ne fait pas un geste *parce que sa politique ne paie jamais* |
| la politique de Main Phase (377, 378, 410.1) | une valeur de `decided_by`, sous `kind = discretionary` | la Main Phase n'a qu'un genre d'attente, donc qu'une politique par profil : la ligne porte le **nom de l'ordre** qui a répondu — `first_play_activate_move` (le défaut), `first_play_move_activate`, ou `first_play_then_first_move`, l'aveu qui n'active jamais. Deux parties sous deux ordres ne se confondent donc pas après coup, et « il n'avait rien à activer » se distingue de « il a choisi de ne pas » par les `alternatives` de la même ligne |
| la politique de fenêtre (338.1) | une valeur de `decided_by`, sous `kind = reaction` | **trois** valeurs depuis la task-74 : `pass_always` (le défaut, un aveu qui rend la parole sans regarder), `first_reaction` (l'aveu qui joue la première réponse offerte) et `best_score:{profil}`, qui note — et dont la ligne porte alors `detail.scores`, la passe comprise, puisqu'elle concourt. Une fenêtre qui n'offrait que la passe porte `only_legal_action` : rien n'a été décidé |
| la politique de Showdown (347) | une valeur de `decided_by`, sous `kind = showdown` | **deux** valeurs depuis la task-115 : `pass_focus_always` (le défaut, un aveu qui rend le Focus sans regarder) et `first_showdown_play` (l'aveu qui joue la première réponse offerte). **Aucune ne note** — la DÉCISION dans une fenêtre viendra du plan de jeu et des simulations ([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) —, donc la ligne ne porte jamais `detail.scores`. Une fenêtre qui n'offrait que la passe porte `only_legal_action` : rien n'a été décidé, et c'est un CHANGEMENT de la task-115 — elle portait `pass_focus_always` même sans alternative, ce qui comptait un aveu pour une décision |
| `only_legal_action` | une valeur de `decided_by` | la phase n'offrait qu'une action — donc **rien n'a été décidé**, et une mesure ne doit pas la compter comme une politique |
| `null` | une valeur de `decided_by` | un humain a répondu lui-même |

**Ce qu'un aveu coûte reste MESURABLE dans cette table**, et c'est ce qui le distingue d'un silence :
les options offertes sont dans `alternatives`, donc « il n'avait rien à faire » et « il a choisi de
ne rien faire » se distinguent après coup — sur les deux fenêtres (338.1, 347.2) comme sur les
activations.

**Le PAIEMENT se lit sur `decided_by` et jamais sur `kind`.** Un siège CPU tape ses runes en Main
Phase (444.2.c, 164.2), donc `most_runes_ready` s'écrit avec `kind = discretionary` et la règle du
**geste** (429.2 pour un épuisement, 164.2.b pour un recyclage) ; il **achève** en revanche son
paiement sous `kind = pay` quand un surcoût naît de la cible (809.1.c), qu'il ne pouvait pas
prévoir. Trois choses à ne pas lire de travers :

- **`detail.paysFor` porte l'action de jeu que le tap paie**, ce qui distingue une rune épuisée pour
  préparer un coup d'une rune épuisée pour rien (aucune politique ne fait la seconde) ;
- **ce qui distingue une ligne CPU d'une ligne humaine est `decided_by`, et rien d'autre** :
  `action_id` est un `add:` des deux côtés, `rule` est celle du geste des deux côtés ;
- **le rang `pay:{n}` n'a AUCUN producteur** et n'est pas revenu : les seules réponses sont les
  `add:*` du contrôleur, plus la **reprise** (`unplay:`, 444.2.a). Celle-ci se lit à son `action_id`
  et à sa règle, jamais à son genre — c'est une réponse de plus à la même attente, pas une attente
  de plus. Son `detail` porte ce qu'aucun snapshot ne dirait : **d'où** la carte est revenue
  (`origin`), **quelles runes** avec elle, et ce qui est parti avec (`undone`, 358.5).

Une quatrième ligne s'y ajoute depuis la task-15, et elle répond à ce que les trois autres ne
peuvent pas :

| Table | Ce qu'elle dit |
|---|---|
| `session_decisions.detail.plan` | **quel** plan, et **quelle version** de ce plan (`{slug, version}`) |

`decided_by` nomme le critère, jamais le fichier ni sa version. Les deux sont nécessaires pour la
même raison que `controller` et `user_id` le sont : un critère se compare au playbook *courant*, ce
qui cesse d'être juste dès qu'une re-dérivation le déplace — et le bornage du ⚖️ n°1 en a déplacé
quatre sous des listes inchangées.

**`detail.scores` porte UNE ENTRÉE PAR ALTERNATIVE**, clefée par identifiant d'action, de la forme
`{score: float, decisive: string|null}`. Le Core continue de **stocker sans lire** — les noms de
features y sont des identifiants du plugin, comme `kind`, `rule` et `decided_by`. Quatre choses, et
un test tient chacune :

- **la clef est ABSENTE quand la politique ne note pas**, jamais `{}` : un tableau vide se lirait
  « on a évalué et tout valait zéro », ce qui est une réponse, et une réponse fausse. C'est la stance
  du `detail` de la 422.1.a et du `paidWith` de la 357.2 (`.agent/routing.md`) ;
- **`decisive` est nullable, et son `null` est un aveu** : aucune lecture n'a pesé — l'option n'en
  porte aucune (un `pass`, 305), ou le profil n'en pondère aucune. Un nom rendu là affirmerait une
  raison que le calcul n'a pas ;
- **le geste consigné EST celui de meilleur score**, parce que `choose()` et `explain()` sont deux
  appels de la même fonction pure sur les mêmes candidates. Un journal qui expliquerait un coup que
  la politique n'a pas joué serait faux exactement là où on regarde ;
- **les features ne sont PAS recopiées à côté des scores.** Elles vivent déjà dans `alternatives` du
  même journal, et les porter deux fois ferait deux vérités à tenir d'accord pour aucune question de
  plus.

**Et `decided_by` porte le couple politique × profil** — `best_score:uniform` et jamais `uniform`
seul : deux parties jouées sous deux jeux de poids ne doivent pas se confondre après coup, ce qui est
la raison même pour laquelle un siège CPU n'a pas le droit d'avoir cette colonne vide.

**Un refus est une ligne comme une autre**, distingué par `outcome` (`accepted` / `refused`) et
accompagné de `refused_reason`, le message de la règle mot pour mot. Une action illégale ne
laissait rien derrière elle tant qu'un `422` la portait seul, si bien que le journal ne racontait
que ce qui avait réussi — un siège qui butte trois fois sur la même règle est un défaut
d'interface, et rien ne le disait. Une ligne refusée n'a pas de snapshot (aucun état n'a été
écrit) et se classe sur le rang **depuis lequel** elle a été tentée.

**Une tâche imposée par les règles n'y figure pas.** Channeler deux runes n'est pas une décision :
personne n'a choisi, `alternatives` serait vide et `controller` mentirait. Ces pas-là s'écrivent en
snapshots — un par tâche — et la suite des snapshots est déjà l'historique complet de la partie.

**Une décision n'est pas un événement**, et ne doit pas le devenir. §12.12 réserve `events[]` au
flux fin que le front anime et que le replay rejoue ; une décision est ce qu'un siège a *choisi*,
l'événement est ce qui en *découle*. Transformer cette table en journal d'événements le jour où le
moteur d'effets arrivera produirait exactement les deux structures que le contrat d'état interdit.

Comme partout ailleurs, le Core **stocke sans lire** : `kind`, `rule`, `action_id` et `decided_by`
sont des identifiants du plugin. Seul `controller` est interprété, parce que c'est la distinction
dont le moteur tire une conséquence.

## Snapshots de partie

`game_snapshots.state` est un champ JSON qui contient l'état complet et sérialisable de la partie.
Il doit être suffisamment complet pour reconstituer une partie depuis ce point sans aucune autre donnée.

Format minimal du state :
```json
{
    "turn": 5, 
    "phase": "mid", 
    "player": { 
        "hp": 20, 
        "mana": 5, 
        "hand": [], 
        "board": [], 
        "graveyard": []
    }, 
    "ai": {
        "hp": 14, 
        "mana": 5, 
        "hand": [], 
        "board": [], 
        "graveyard": []
    }
}
```
Les champs additionnels sont définis par chaque plugin (pile Magic, chaîne F&B...).

### Un retour arrière AJOUTE un état — `rolled_back_from`

La vue de partie sait reprendre une partie plus tôt (`POST /api/sessions/{id}/rollback`), et
l'immuabilité d'un snapshot n'y a pas cédé d'un pouce : « revenir au début du tour 4 » écrit un
**28e état** dont le contenu est la copie du quatrième, et `game_snapshots.rolled_back_from` porte le
rang recopié. Rien n'est supprimé — c'est la décision task-08 (« ne rien élaguer ») appliquée au geste
qui la mettait le plus en tension.

**La colonne est ici et pas dans `session_decisions`**, et ce n'est pas un choix de rangement. Un
retour arrière n'est la décision d'aucun **siège** : `alternatives` serait vide, `seat_index`
désignerait quelqu'un qui n'a rien choisi, et `controller` mentirait dans une partie CPU contre CPU —
exactement les trois raisons pour lesquelles cette table refuse déjà les tâches imposées. Ce n'est
pas non plus un fait du **jeu** : aucune règle ne le produit, donc il n'a rien à faire dans `state`,
que le Core ne doit ni lire ni écrire. Reste ce qu'il est réellement — la **provenance** d'un état, de
la même nature que `sequence`, `turn_number` et `schema_version` : une colonne que le Core possède
sans ouvrir le payload.

Et ça garde vraie la phrase dont tout le reste dépend, « la suite des snapshots EST le flux » : le
retour est un état de plus dans la même suite, et la colonne en est l'étiquette plutôt qu'une seconde
structure posée à côté.

**Un entier et non une clef étrangère**, comme `session_decisions.sequence` : c'est le **rang** que
`?sequence=N` manipule, et un retour doit rester lisible même si l'état qu'il cite disparaissait un
jour. Nullable et rétroactivement nulle — aucun état écrit avant n'en recopie un autre, rien ne
pouvait le faire.

**Ce qui vit hors du snapshot doit suivre**, et c'est la seule vraie difficulté du geste : le
`status` de la session et son `winner_index` ne sont pas dans le payload. Deux transitions de retour
(`rewind_to_setup`, `rewind_to_play`) les réalignent sur l'état repris, gardées par les mêmes
questions que `begin_play` et `conclude` lues à l'envers ; `winner_index` s'efface avec le statut.
Sans ça, une partie ramenée avant son Mulligan resterait `finished` sur un plateau qui attend la
117 — et `canBeginPlay()` répondrait non pour toujours.

### Le contrat de Riftbound est versionné, et sa version se lit dans le payload

`Boardgame::SCHEMA_VERSION` accompagne chaque snapshot, et **une lecture ancienne reste une lecture
exacte plutôt qu'un défaut** : c'est la discipline que chaque montée de version doit tenir, et elle
se justifie à chaque fois dans le docblock de la constante, pas ici. Trois règles la gouvernent :

- **une version dit ce qu'un payload peut PORTER**, pas ce que le moteur en fait. Un champ posé
  avant son écrivain ne la fait donc PAS monter (ADR 0024), et une **valeur de plus** dans un champ
  existant la fait monter comme une clef de plus (ADR 0023, 0027, 0029, 0033) ;
- **on ne stocke que ce que rien ne redérive.** Une caractéristique se dérive, un état se stocke,
  et « être Top-Most » ou l'état Open/Closed d'un tour ne sont écrits nulle part ;
- **la relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`, `AbilitySection::from()`,
  `GrantableKeywords::from()`, `TriggeredKeyword::from()`, `GameEvent::from()`, `AlternatePlayCost::from()`,
  `RestrictedPermission::from()`, `ZoneId::from()`, `ResourcePurpose::fromArray()`,
  `PurposeWindow::from()`, `ContinuationKind::from()`) : un snapshot écrit par un moteur plus
  récent n'est jamais lu à moitié.

**La dernière est la 1.53.** Chaque ligne dit ce qu'un payload de la version PRÉCÉDENTE signifie —
jamais ce qui lui manque —, et son ADR porte le raisonnement mot pour mot.

| Version | Date | Task | Ce qu'un payload de la version précédente signifie | ADR |
|---|---|---|---|---|
| **1.12** | 2026-08-15 | task-06 | aucune unité à un Battlefield, personne ne conteste | [0017](../docs/adr/0017-schema-1-12-units-et-contestedby.md) |
| **1.13** | 2026-08-15 | task-06 | aucun Showdown en cours, rien de scoré ce tour | [0018](../docs/adr/0018-schema-1-13-showdown-et-scoredthisturn.md) |
| **1.14** | 2026-08-19 | task-19 | tout item-carte vient de la main, toute capacité de nulle part | [0019](../docs/adr/0019-schema-1-14-origin-du-chain-item.md) |
| **1.15** | 2026-08-24 | task-19 | une résolution commencée est déjà finie | [0020](../docs/adr/0020-schema-1-15-suspended.md) |
| **1.16** | 2026-08-25 | task-23 | aucun effet actif — rien ne pouvait en poser | [0021](../docs/adr/0021-schema-1-16-activeeffects.md) |
| **1.17** | 2026-08-25 | task-23 | aucun compteur de Buff | [0022](../docs/adr/0022-schema-1-17-buffed.md) |
| **1.18** | 2026-08-25 | task-23 | tous les effets actifs sont de l'arithmétique | [0023](../docs/adr/0023-schema-1-18-keyword-accorde.md) |
| *(aucune)* | 2026-08-25 | task-30 | **la version NE monte PAS** : le champ d'attache était déjà là, sans écrivain | [0024](../docs/adr/0024-la-task-30-ne-fait-pas-monter-la-version.md) |
| **1.19** | 2026-08-25 | task-25 | aucun Cleanup n'avait jamais constaté de Might | [0032](../docs/adr/0032-schema-1-19-lastobservedmight.md) |
| **1.20** | 2026-08-25 | task-28 | tous les mots-clefs accordés sont de Might | [0033](../docs/adr/0033-schema-1-20-ganking-accorde.md) |
| **1.21** | 2026-08-25 | task-29 | toute capacité est une capacité que le moteur finalise seul | [0034](../docs/adr/0034-schema-1-21-awaitscontroller.md) |
| **1.22** | 2026-08-25 | task-30 | tout rang de capacité parle du Rules Text | [0035](../docs/adr/0035-schema-1-22-sourceabilitysection.md) |
| **1.23** | 2026-08-26 | task-39 | tout arrêt est l'arrêt d'une résolution | [0025](../docs/adr/0025-schema-1-23-stage-de-la-suspension.md) |
| **1.24** | 2026-08-26 | task-40 | aucune capacité n'est partie sans être placée | [0026](../docs/adr/0026-schema-1-24-pendingtriggers.md) |
| **1.25** | 2026-08-27 | task-40 | tout arrêt est une résolution ou un coût de base | [0027](../docs/adr/0027-schema-1-25-stage-target.md) |
| **1.26** | 2026-08-27 | task-41 | aucun objet n'est Empowered | [0028](../docs/adr/0028-schema-1-26-empowered.md) |
| **1.27** | 2026-08-31 | task-52 | tout arrêt est une résolution, un coût de base ou une cible | [0029](../docs/adr/0029-schema-1-27-stage-optional-cost.md) |
| **1.28** | 2026-08-31 | task-55 | aucun objet n'est un token, et aucun token n'a été créé | [0030](../docs/adr/0030-schema-1-28-istoken-et-tokenscreated.md) |
| **1.29** | 2026-09-03 | task-57 | aucune capacité n'est écrite par un mot-clef | [0031](../docs/adr/0031-schema-1-29-sourcekeyword.md) |
| **1.30** | 2026-09-04 | task-58 | tout arrêt est une résolution, un coût de base, une cible ou un coût optionnel — `suspended.stage` gagne `"mode"` (355.3), le rang retenu vit dans `ChainItem::$choices` et l'effet n'est stocké nulle part | [task-58](../docs/tasks/task-58-les-choix-de-letape-2.md) |
| **1.31** | 2026-09-04 | task-61 | tout arrêt est une résolution, un coût de base, une cible, un coût optionnel ou un mode — `suspended.stage` gagne `"predict"` (436.1), et c'est lui qui décide **quel énumérateur** répond (une main, 422.1.a, ou le dessus du Main Deck) ; les cartes regardées ne sont stockées nulle part | [task-61](../docs/tasks/task-61-hunt-quick-draw-vision.md) |
| **1.32** | 2026-09-04 | task-65 | aucune carte n'a été jouée pour un coût ALTERNATIF — `ChainItem` gagne `alternateCost` (829.1.c.1), et `origin` gagne la valeur `trash` sans faire monter la version à elle seule : trois familles jouent depuis le Trash et **une seule bannit** (829.1.b.1) | [0043](../docs/adr/0043-schema-1-32-alternate-play-cost.md) |
| **1.33** | 2026-09-05 | task-70 | aucune unité n'est **Stunned** — `CardInstance` gagne `stunned` (423.1.a, un « *binary state* » que rien ne redérive). Ce n'est PAS une couche de la 477 : la 423.1.c garde la Might « *full* » pour mourir, donc le statut retire une contribution à la **somme** de la 465.2.a/b et jamais la valeur | [0045](../docs/adr/0045-schema-1-33-stunned.md) |
| **1.34** | 2026-09-05 | task-73 | tout arrêt est une résolution, un coût de base, une cible, un coût optionnel, un mode ou une prédiction — `suspended.stage` gagne `"location"` (449.1), le SEPTIÈME arrêt et le troisième qui suspend une résolution. C'est lui qui décide **quel énumérateur** répond ; rien de la destination n'est stocké, les cases légales se relisant du Board (446.1) à chaque question | [0046](../docs/adr/0046-schema-1-34-location-en-resolution.md) |
| **1.35** | 2026-09-06 | task-75 | **aucun événement ne s'est produit ce tour** — `Boardgame` gagne `turnLedger`, la liste ordonnée des faits du tour courant (383.1.b, « *the [Nth] time … each turn* »), appendue au seul site d'émission et vidée là où `scoredThisTurn` l'est. Il se **stocke** parce que rien ne le redérive, et ce n'est **pas** l'`events[]` que §12.12 interdit : il ne porte qu'un tour, il n'est servi à aucun navigateur, et c'est un compteur de règle. Un compte y est une **question** et jamais un champ, donc un lecteur de plus ne fait pas monter la version | [0048](../docs/adr/0048-schema-1-35-le-registre-du-tour.md) |
| **1.36** | 2026-09-06 | task-76 | **aucune unité n'est interdite de Move** — `activeEffects[]` gagne `permission`, le droit qu'un effet RETIRE (144). C'est une **troisième sorte** d'effet actif à côté de l'arithmétique (477.3) et du mot-clef accordé (477.2), et la seule qui n'entre dans aucune somme : son unique lecteur est la liste du Standard Move. Elle expire à la **317.2.c** et jamais au 3d de la 423.1.a.2, alors que la même carte pose aussi un Stun — deux durées qui coïncident, deux règles distinctes | [0049](../docs/adr/0049-schema-1-36-la-permission-retiree.md) |
| **1.37** | 2026-09-06 | task-81 | **tout arrêt est une résolution, un coût de base, une cible, un coût optionnel, un mode, une prédiction ou une destination** — `suspended.stage` gagne `"resolution_cost"` (383.3.a.3), le HUITIÈME arrêt et le quatrième qui suspend une résolution. Il partage sa QUESTION avec le coût optionnel de la 383.3.a et pas sa façon de se refermer : décliner un coût de base **retire** la capacité (383.3.a.2), décliner celui-ci **saute un pas** (359.3.e.6) et la carte finit de résoudre. Rien du coût n'est stocké — il se recompile | [0050](../docs/adr/0050-schema-1-37-le-cout-en-resolution.md) |
| **1.38** | 2026-09-06 | task-86 | **aucune capacité RETARDÉE n'est en attente** — `Boardgame` gagne `delayedAbilities` (390), le QUATRIÈME état porté parce que rien ne le redérive : une capacité retardée n'a **aucune source sur le Board**, le sort qui l'a créée ayant fini de résoudre. Ce n'est **pas** une quatrième sorte d'`ActiveEffect` (une couche est posée sur un objet, celle-ci sur rien), et rien de l'effet n'est stocké — l'entrée porte la **recette** (l'adresse du nœud plus le rang du pas) et l'effet se recompile | [0051](../docs/adr/0051-schema-1-38-les-capacites-retardees.md) |
| **1.39** | 2026-09-07 | task-90 | **tout item de la Chain a une source sur le plateau** — `ChainItem` et `PendingTrigger` gagnent la RECETTE d'une capacité retardée (`delayedCardId`, `delayedSection`, `delayedAbilityIndex`, `delayedChoices`, `delayedStepIndex`) et leur `instanceId` devient **nullable**, pour ce seul cas : la 392 écrit qu'une capacité retardée s'exécute « *regardless of whether the source … is still on the board* ». La recette est **recopiée** et jamais citée — une entrée `first` quitte le plateau dès qu'elle a servi, donc un renvoi pointerait un disparu —, et la relecture LÈVE sur un item muet. `DelayedWindow` gagne `until_next_main_phase` au même commit | [0054](../docs/adr/0054-schema-1-39-un-chain-item-sans-source.md) |
| **1.40** | 2026-09-07 | task-91 | **aucun effet actif n'accorde `[Deflect]`** — `activeEffects[].keyword` gagne la valeur `deflect` (809.3), sixième famille de `GrantableKeywords` et **seconde à porter un X** : la 809.2 somme les Deflect Values dans les mots de la 807.2, là où les quatre familles redondantes portent `0`. Aucune carte du corpus n'en pose « *this turn* » — la version monte parce qu'un payload PEUT désormais le porter et que `GrantableKeywords::from()` **lève** sur un identifiant inconnu | [0055](../docs/adr/0055-schema-1-40-le-deflect-accorde.md) |
| **1.42** | 2026-09-07 | task-98 | **aucun fait ne porte de CHARGE UTILE** — `EmittedEvent` gagne `facts`, une table clefée par un vocabulaire fermé de six clefs citant chacune sa règle (355.9.a.2, 444.1, 465.2.c.4, 464.2.c, 170.11.c, 708). **Une clef ABSENTE dit « non mesuré »**, jamais `0` ni `false`. Trois champs de plus la portent jusqu'à son lecteur, tous parce que rien ne les redérive : `PendingTrigger::$facts` et `ChainItem::$facts` (une condition d'effet se lit à la RÉSOLUTION, 359.3.e), `ChainItem::$energyPaid` (la 358.2 fait bouger le prix) et `Showdown::$excessAssigned` (deux pas de moteur séparent l'assignation du cri, et le Cleanup a retiré les dégâts entre les deux) | [0059](../docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md) |
| **1.43** | 2026-09-07 | task-100 | **tout droit retiré par un effet est un Move** — `activeEffects[].permission` gagne `chosen_by_enemy_spells` (757, `Twilight Shroud`, « *this turn* ») et `be_countered` (425.1, `Decree of Rage`). Une valeur de plus dans un champ existant monte la version comme une clef de plus, et c'est la première fois que ce champ-là le fait. Les deux n'ont demandé **aucune machinerie** : leur lecteur existait pour la passive qui dit la même chose, et `PermissionRestrictions::forbid()` pose UNE question pour les deux sources | [0060](../docs/adr/0060-schema-1-43-deux-droits-retires-par-un-effet.md) |
| **1.44** | 2026-09-08 | task-102 | **tout arrêt qui attend sur un item Pending demande une carte de la MAIN, un objet du Board, un coût ou un mode** — `suspended.stage` gagne `activation_cost` (416.3), le NEUVIÈME arrêt et le second qui attend sans rien reprendre. C'est le PREMIER dont les candidates soient des cartes d'une zone **publique** (108.2.d), donc le premier `choice` à candidates de cartes servi aux DEUX sièges. Rien du coût n'est stocké — la population du Trash se recompile | [0061](../docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md) |
| **1.41** | 2026-09-07 | task-94 | **aucune carte n'a été jouée depuis le BANNISSEMENT** — `chain.items[].origin` gagne la valeur `banishment` (427), quatrième origine après la main, la Champion Zone (419.1.a) et le Trash (1.32). C'est la plus **conditionnelle** des quatre : la 419.1.a ne l'ouvre à personne et la 427.4.a réserve le Banish aux Game Effects, donc seul le pas LIÉ d'un `banish` de la même résolution y mène (359.3.e.14) — le lien est vérifié à la COMPILATION. Aucun snapshot ne peut la porter à un instant observable, un permanent résolvant dès sa finalisation (337.2) | [0056](../docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md) |
| **1.49** | 2026-09-15 | task-124 | **tout arrêt du moteur tient sur UN rang** — la clef `suspended`, un enregistrement PLAT, devient `continuations` : une **PILE** de frames dont la TÊTE est la question ouverte. C'est la seule ligne de cette table où une clef change de FORME plutôt que d'exister. Un payload 1.48 se relit comme une pile d'**UNE** frame — lecture EXACTE : `suspendResolution()` refusait alors la seconde (340.1, 321) et le seul chemin qui en demanderait deux, un SORT joué en résolution (419.3, qui *lingers* 359.3), était refusé à la compilation. Une frame porte sa **sorte** (`ContinuationKind`, relecture qui LÈVE) et, parquée, la clef `awaitsChainItem` — l'item dont elle attend la sortie de Chain, ABSENTE partout ailleurs. La clef est **TOUJOURS présente**, `[]` compris | [0070](../docs/adr/0070-schema-1-49-la-pile-de-continuations.md) |
| **1.45** | 2026-09-12 | task-104 | **tout ce que le Rune Pool porte est LIBREMENT DÉPENSABLE** — chaque joueur gagne `pockets[]`, les parts du pool dont l'usage est borné par un texte de carte (377.2.b, 429.1, 002). C'est la lecture **EXACTE** d'un payload 1.44 et non un défaut : le compilateur refusait les deux grammaires de la borne par leur nom, donc aucun plateau antérieur ne pouvait porter une ressource fléchée. La clef est **ABSENTE** quand il n'y a aucune poche, et la relecture d'une borne inconnue **LÈVE**. Ce n'est **pas** une seconde zone : la 316.3 vide les poches avec le reste | [0063](../docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md) |
| **1.46** | 2026-09-14 | task-111 | **aucune carte de ce tour n'a été notée Finalized, et aucune déclenchée n'est née d'un `[Legion]`** — `turnLedger[].event` gagne `card_finalized` (329.3, le fait que la 812.1.c compte : un sort **contré** est finalisé sans résoudre, donc `card_played` ne le dit pas — 419.4.a.1) et `chain.items[].sourceKeyword` gagne `legion` (812.3). C'est la lecture **EXACTE** d'un payload 1.45 : le compilateur refusait les huit `[Legion]` déclenchés sous `static:triggered`. Les deux relectures **LÈVENT** sur un identifiant inconnu, et rien de la CONDITION n'est stocké — elle se relit au registre à chaque détection | [0066](../docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md) |
| **1.47** | 2026-09-14 | task-112 | **aucun Power UNIVERSEL n'a jamais été ajouté au Rune Pool** — `powerPool` gagne la colonne `universal` (163.2.b, « *Universal Power … may be spent as Power of any Domain* ») et la poche de la 1.45 trouve le producteur de son `anyPower`. C'est la lecture **EXACTE** d'un payload 1.46 : le compilateur refusait le nœud sous `add_resource:power_without_domain` parce qu'aucun paiement ne savait dépenser cette colonne. Ce n'est **PAS un domaine** (163.2.a en donne la liste fermée), donc `Player::fromArray()` ne **lève sur aucune clef** — la version monte pour ce qu'un payload peut PORTER, l'ADR 0024 lu à l'endroit. La 316.3 la vide avec le reste, et ce qui la distingue est la **DÉPENSE** : elle paie en DERNIER, après le domaine demandé et après les poches applicables | [0067](../docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md) |
| **1.48** | 2026-09-15 | task-123 | **aucun token SANS carte de corpus n'a jamais été créé** — une `CardInstance` gagne `declared`, les caractéristiques que la 439.2 fait porter à un objet CRÉÉ (« *Created objects have the characteristics specified by the Game Effect that created them* »). Le corpus illustre **quatorze** cartes token (187) et cinq familles n'en ont aucune — Mech, Sand Soldier, Shadow Clone, Tentacle, Reflection —, donc leur `cardId` est **SYNTHÉTIQUE** (`token:mech:unit:3`) et aucune ligne de base ne saurait dire leur Might ni leurs tags. C'est la lecture **EXACTE** d'un payload 1.47 : le compilateur refusait ces cinq familles sous `create_token:no_corpus_card:{nom}`. La clef est **ABSENTE** partout ailleurs, et la relecture **LÈVE** quand elle manque sous un `cardId` synthétique — un objet sans Might serait une unité que la 323.5 ne tuerait jamais. **Trois champs et pas quatre** : la 185.2.b fait d'un token un objet *domainless* | [0069](../docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md) |
| **1.52** | 2026-09-16 | task-138 | **aucun item ne porte l'IDENTITÉ de son fait** — `PendingTrigger` et `ChainItem` gagnent `eventSeat` (411.1, le siège qui a accompli l'action) et `eventInstanceId` (383.4.a, l'objet auquel elle est arrivée), `DelayedAbility` gagne `targetInstanceId` (359.3.e.14, l'objet que son effet VISE — distinct de `boundToInstanceId`, qui dit ce que son DÉCLENCHEUR surveille). C'est la lecture **EXACTE** d'un payload 1.51 : aucune capacité ne la lisait — `any_player` n'était pas comparable, `EffectStep` n'avait ni antécédent de fait ni responsable de fait, et une retardée ne pouvait pas viser ce que son sort avait désigné. Les trois clefs sont **ABSENTES** quand rien ne les pose, la stance de `facts` (1.42), et la relecture **LÈVE** sur un `eventInstanceId` qui n'est pas un identifiant — la FORME et jamais l'appartenance au Board, un objet nommé par un fait pouvant légitimement l'avoir quitté (359.3.e.14.a). `EventFacts` ne gagne **aucune** clef : son vocabulaire fermé porte des NOMBRES mesurés, et « qui » et « quoi » sont les coordonnées du fait lui-même | [0073](../docs/adr/0073-schema-1-52-lidentite-du-fait.md) |
| **1.53** | 2026-09-22 | task-143 | **aucun fait ne dit si un coût additionnel a été payé** — `EventFacts` gagne `additional_cost_paid` (356.4.f.1, « *An optional additional cost was "paid" if the player made the DECISION to pay it* »), posé par `PlayCard::begin()` sur l'item **et** sur le cri `card_played`. C'est un **BOOLÉEN** et jamais un montant, la règle écrivant « *It doesn't matter how much the player actually paid* ». C'est la lecture **EXACTE** d'un payload 1.52 : le compilateur refusait les 36 nœuds de la 356.2 sans mot-clef par leur nom, donc aucune carte ne pouvait en déclarer un — et les onze `conditional:named:paid_additional_cost` du corpus étaient refusés par le leur. La clef est **ABSENTE** quand la carte n'écrit aucun coût optionnel, `false` quand il a été décliné, et la relecture **LÈVE** sur un entier (`EventFact::accepts()`). La DÉCLARATION, elle, ne monte rien : elle vit dans `ChainItem::$choices`, opaque depuis la task-82 | [0075](../docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md) |
| **1.51** | 2026-09-16 | task-135 | **aucune carte n'a été jouée depuis la FACE CACHÉE** — `chain.items[].origin` gagne la valeur `facedown_zone` (811.1.b, « *you may play this, ignoring its base cost* »), CINQUIÈME origine après la main, la Champion Zone (419.1.a), le Trash (1.32) et le Bannissement (1.41). C'est la lecture **EXACTE** d'un payload 1.50 : la 134 avait écrit le Hide, et **rien** ne jouait depuis la zone — `PlayCard::fromOrigin()` ne l'ouvrait à aucun appelant. Une valeur de plus dans un champ existant monte la version comme une clef de plus, et `ZoneId::from()` **LÈVE** sur un identifiant inconnu. La **CHAIN** devient la seule autre zone où `hiddenAtTurn` (1.50) puisse voyager, parce qu'une reprise (444.2.a, 358.5) doit rendre la carte face cachée. Rien d'autre ne se stocke : le `[Reaction]` de la 811.6 se dérive de la zone, les bornes de la 811.1.d se relisent de l'item, et l'origine que le FAIT `card_played` porte jusqu'au détecteur n'est **pas sérialisée** | [0072](../docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md) |
| **1.50** | 2026-09-16 | task-134 | **aucune carte n'est FACE CACHÉE, et rien ne pouvait l'y mettre** — une `CardInstance` gagne `hiddenAtTurn`, le numéro de tour où la 421.1 l'a posée à un Battlefield. La 811.1.b ouvre le jeu « *beginning on the next turn* », donc une comparaison avec le tour courant — et ce second nombre n'est écrit nulle part : le registre du tour (1.35) ne porte qu'UN tour. C'est la lecture **EXACTE** d'un payload 1.49 : `Battlefield::$facedownZone` se sérialisait depuis la task-06 et le seul appelant de son `add()` était sa **propre relecture**, la Game Action Hide n'étant pas écrite. La clef est **ABSENTE** partout ailleurs, et la relecture **LÈVE** quand elle manque sous une carte d'une Facedown Zone — une carte cachée sans tour d'arrivée est une carte dont la 811.1.b ne saurait **jamais** dire si elle est jouable. Le `[Reaction]` de la 811.6 ne monte **pas** avec elle : il se dérive d'« être dans une Facedown Zone » | [0071](../docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md) |
