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

Trois règlements sont chargés par `make db`, et leurs chiffres disent pourquoi le modèle est
en deux tables :

| Jeu | Parties | Sections | Règles | Renvois | Langues |
|---|---|---|---|---|---|
| Riftbound | 4 | 45 | 2 332 | 201 | `en_EN` |
| Magic | 9 | 147 | 3 153 | 1 033 | `en_EN` |
| Cyberpunk TCG | 8 | 51 | 501 | 96 | `en_EN` + `fr_FR` |

Cyberpunk est le seul jeu dont les deux langues sont chargées : ses documents anglais et
français sont identiques numéro pour numéro (560 entrées de part et d'autre, zéro écart).
Le français de Riftbound, lui, porte 346 numéros que l'anglais n'a pas — même modèle, deux
issues opposées, ce que la colonne `locale` unique aurait rendu indistinguable.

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
une chaîne nommée, jamais de repli silencieux. Depuis la task-14, **26 decks sur 36 portent un
playbook dérivé** — le critère qui nomme la chaîne est mesuré (plafond de l'étape 12, départagé par
l'assemblage du KPI 6). Les 10 restants n'ont aucune chaîne, donc `deck_plan` s'y replie encore sur
une politique nommée — et **plus pour la majorité**.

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

**Les deux tables ont été CRÉÉES le 2026-08-25 (task-31, tranche 2), et pas avant.** Le tableau
ci-dessus les listait depuis le premier jour, `.agent/architecture.md` les dessinait, et
`SessionDecision` promettait que « *ces colonnes arriveront avec eux* » — mais il n'existait ni
entité, ni table, ni migration. Le dossier de la task les croyait « *écrites, sans écrivain* » ; elles
n'étaient ni l'un ni l'autre.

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

**Le producteur de `measured` EXISTE depuis le 2026-08-26**, et c'était la ligne annoncée : la
colonne disait « *aucun — l'optimiseur génétique (phase 5)* » et l'optimiseur est écrit
(`riftbound:ai:optimize`). C'est le seul écrivain du dépôt qui pose un nombre sous cette étiquette.

**Mesuré aujourd'hui sur une base fraîche : 8 poids `neutral`, 8 `design`, ZÉRO `measured`** — et le
zéro ne se lit plus comme avant. Il ne dit plus « *cette colonne n'a pas de producteur* » mais
« *aucun run n'a été gardé dans cette base* », ce qui est une propriété de l'installation et non du
dépôt : `make db` ne rejoue aucun run, parce qu'un run est une **mesure** et qu'une mesure ne se
reconstruit pas.

Ce qu'un test garde depuis est donc l'autre bord, et il vaut autant : **l'import ne peut jamais
forger un `measured`**. `{jeu}:ai:profiles:import` reconstruit cinq profils depuis un fichier de
code, et aucun de ses poids ne porte l'étiquette qui certifie un taux de victoire — un `measured` ne
s'obtient que par un run, avec sa graine, ses réglages et sa paire de decks.

**Le compte `neutral` est passé de 6 à 7** le même jour, et pour une raison sans rapport : une
septième lecture (`on_board`, 106) est entrée dans le vocabulaire fermé du plugin, et `uniform` est
exhaustif par construction. Un poids de plus dans `uniform` n'est pas une opinion de plus — c'est
toujours l'absence de choix, sur une lecture de plus.

**Et de 7 à 8 le 2026-08-30** (task-44, tranche 1, ⚖️ n°1) : une **huitième** lecture,
`might_bonus` (137), pour que deux activations d'une même source cessent d'être indiscernables
(`ActionFeature::MightBonus` `#pourquoi-une-huitieme`). Le raisonnement du paragraphe ci-dessus vaut
mot pour mot, et c'est la seconde fois qu'il sert — ce qui en fait une **propriété** de `uniform` et
non un accident : son compte suit le vocabulaire, donc il montera encore.

**Les quatre profils de CONCEPTION ne bougent pas**, et l'asymétrie est celle de leur source : ils
ne pondèrent que les deux lectures dont `.agent/ai.md` publie un nombre, donc une lecture de plus
leur est **absente** de plus. `design` reste à 8.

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
plus le chemin de tout le corpus : 26 decks sur 36 portent un playbook dérivé depuis la task-14, et
`decided_by` distingue donc réellement `keeps_for:{critère}` d'`unplayable_first_turn`.

**Un profil complet nomme cinq choses, et `decided_by` en porte une par décision** (task-07) : le
mulligan (117), la Main Phase (410.1), le paiement (444), la fenêtre de Reactions (338.1) et le
Showdown (347). Deux valeurs de cette colonne ne sont **pas** des noms de politique et ne doivent pas
être comptées comme telles par une mesure : `only_legal_action`, écrit quand la phase n'offrait
qu'une action — donc quand rien n'a été décidé —, et `null`, qui dit qu'un humain a répondu
lui-même. L'aveu `never_plays_a_card` a disparu avec la task-07, qui lui a donné une politique.

**Un aveu de PLUS depuis la task-52 (2026-08-31), et celui-là a bien sa valeur** :
`declines_optional_costs` — un siège CPU ne paie jamais un « *you may* » (383.3.a), parce que
comparer une **ressource** à un **effet** est le jugement que la 378 formule pour l'activation et
que ce moteur ne sait pas porter. C'est le neuvième nom de politique de cette colonne, et il répond
sous `kind = pay` **à côté** de `most_runes_ready` : les deux servent la même attente sans répondre
à la même question — « quelles runes taper » (444.2.c) contre « veux-tu payer celui-ci » (383.3.a).

**Il porte le nom de la politique même quand le pool ne couvre PAS**, et ce n'est pas
`only_legal_action` : `basecost:pay:` n'est alors pas offert, mais les **taps** de la 444.2.c le
sont — il restait donc un geste à faire, et ce siège ne le fait pas *parce que sa politique ne paie
jamais*. `alternatives` porte les deux, donc une mesure distingue après coup « il ne pouvait pas
payer » de « il a choisi de ne pas payer », ce que la task-12 a donné à `pass_always`.

**Un aveu de plus depuis la task-29, et il n'a PAS de valeur à lui dans cette colonne** :
`never_activates` — un siège CPU n'active jamais une capacité (377), parce que la 378 dit
« *when and whether* » et que ce jugement demande un `CardScorer`. Il ne s'écrit nulle part ici
parce que la Main Phase n'a qu'un genre d'attente (`Discretionary`) et donc qu'une politique par
profil : la ligne porte `first_play_then_first_move` comme avant, et l'aveu vit dans le docblock de
cette politique (`FirstPlayThenFirstMovePolicy` `#never-activates`). **Ce qu'il coûte reste
mesurable dans cette table** — les activations offertes sont dans `alternatives`, donc « il n'avait
rien à activer » et « il a choisi de ne pas activer » se distinguent après coup, exactement ce que la
task-12 a donné à `pass_always`.

**Et c'est vrai des DEUX FENÊTRES depuis la tranche 3 (2026-08-25) sans qu'une ligne ait été
écrite** : `pass_always` (338.1) et `pass_focus_always` (347.2) consignent leurs `alternatives`
depuis `reactionActions()` et `showdownActions()`, c'est-à-dire les mêmes énumérateurs que l'offre
sert et que `POST /action` vérifie. Une capacité activée déclinée dans une fenêtre y figure donc
comme une carte déclinée y figure déjà — le bénéfice de `#jamais-deux-listes`, constaté plutôt
qu'espéré.

**Le paiement a changé de LIGNE le 2026-08-17, pas de nom** (sous-tranche 5.1.1 de la task-19). La
politique de paiement — `most_runes_ready` pour le profil par défaut — répondait à la 444 sur un
item Pending, donc `kind = pay` ; un siège CPU **tape désormais ses runes avant de poser sa carte**
(444.2.c, 164.2), donc elle répond en Main Phase et ses lignes portent `kind = discretionary` avec
la règle du geste (429.2 pour un épuisement, 164.2.b pour un recyclage). Trois choses à ne pas lire
de travers :

- **la colonne dit toujours la même chose** — quelle politique a répondu — et `most_runes_ready`
  reste le nom de celle qui choisit *quelles runes*. Une mesure qui compte les décisions de paiement
  d'un siège doit désormais les chercher sur `decided_by` et non sur `kind` ;
- **`detail.paysFor` porte l'action de jeu que le tap paie**, ce qui est ce qui distingue une rune
  épuisée pour préparer un coup d'une rune épuisée pour rien (aucune politique ne fait la seconde,
  `FirstPlayThenFirstMovePolicy` `#sans-add`) ;
- **`kind = pay` n'a plus de producteur CPU**, et il en garde un humain : le genre
  `AwaitingKind::Pay` reste, la 444 attend toujours quelqu'un. La sous-tranche 5.1.3 (2026-08-18)
  l'a confirmé plutôt que fermé — elle a retiré les rangs `pay:{n}`, pas l'attente : les seules
  réponses sont désormais les `add:*` du contrôleur, et une ligne `kind = pay` est donc **toujours**
  un tap humain, ou une **reprise** (`unplay:`, 444.2.a) depuis la sous-tranche 5.1.5 (2026-08-19) —
  avec la règle du geste (429.2 / 164.2.b pour un tap, 444.2.a pour une reprise) et `decided_by` nul
  dans les deux cas. La reprise se lit à son `action_id` et à sa règle, jamais à son genre : c'est
  une réponse de plus à la même attente, pas une attente de plus. Son `detail` porte ce qu'aucun
  snapshot ne dirait — **d'où** la carte est revenue (`origin`, 419.1.a), **quelles runes** avec elle
  (`returned.readied` / `returned.takenBack`) et ce qui est parti avec (`undone`, 358.5) : l'état
  d'après une reprise est exactement l'état d'avant la pose, donc sans cette ligne rien ne dirait
  qu'une carte a été posée puis reprise ;
- **⚠️ ET LA PUCE CI-DESSUS A CESSÉ D'ÊTRE VRAIE LE 2026-08-29** (task-42, tranche 2) : `kind = pay`
  a **de nouveau** un producteur CPU, et pas parce qu'un siège se serait mis à activer. Le surcoût
  de `[Deflect]` (809.1.c) dépend d'une **cible** choisie à l'étape 2 du Process of Play alors que
  le paiement est l'étape 4, donc un siège qui tape avant d'annoncer ne peut **pas** le prévoir —
  et il achève son paiement par la 444.2.c, comme un humain depuis la 5.1.2.

  **Ce qui distingue une ligne CPU d'une ligne humaine reste `decided_by`**, et rien d'autre :
  `most_runes_ready` pour une machine, `null` pour un joueur. `action_id` est un `add:` des deux
  côtés, `rule` est celle du geste (429.2 / 164.2.b) des deux côtés, et le rang `pay:{n}` que la
  5.1.3 a retiré **n'est pas revenu** — la 5.1.3 n'est donc pas défaite : ce qui change est *qui*
  répond, jamais *par quoi*. `RiftboundAdvanceSession` `#il-tape-apres-aussi` ;

Une quatrième ligne s'y ajoute depuis la task-15, et elle répond à ce que les trois autres ne
peuvent pas :

| Table | Ce qu'elle dit |
|---|---|
| `session_decisions.detail.plan` | **quel** plan, et **quelle version** de ce plan (`{slug, version}`) |

`decided_by` nomme le critère, jamais le fichier ni sa version. Les deux sont nécessaires pour la
même raison que `controller` et `user_id` le sont : un critère se compare au playbook *courant*, ce
qui cesse d'être juste dès qu'une re-dérivation le déplace — et le bornage du ⚖️ n°1 en a déplacé
quatre sous des listes inchangées.

**Ce que `.agent/ai.md` décrit en plus n'a pas de producteur** : le *score* de chaque alternative
et le modificateur déterminant supposent `CardScorer` et `HeuristicWeight`, qui n'existent pas.
`alternatives` porte donc les actions offertes sans leur score, ce qui est déjà ce qui manquait
pour lire une décision (« il a gardé sa main » ne dit pas s'il pouvait faire autrement).

**⚠️ CE PARAGRAPHE A CESSÉ D'ÊTRE VRAI LE 2026-08-25 — task-31, ⚖️ n°2 (Raulnet, option A).** Les
deux champs ont un producteur, et ils vivent dans `detail` : `detail.scores` porte **une entrée par
alternative**, clefée par identifiant d'action, de la forme `{score: float, decisive: string|null}`.
Le Core continue de **stocker sans lire** — les noms de features y sont des identifiants du plugin,
comme `kind`, `rule` et `decided_by`.

Quatre choses, et un test tient chacune :

- **la clef est ABSENTE quand la politique ne note pas**, jamais `{}` : un tableau vide se lirait
  « on a évalué et tout valait zéro », ce qui est une réponse, et une réponse fausse. C'est la stance
  du `detail` de la 422.1.a et du `paidWith` de la 357.2 (`.agent/routing.md`), appliquée à une clef.
  **Le profil par défaut n'écrit donc rien du tout** — `deck_plan` garde ses politiques d'aveu (⚖️ n°1),
  et une partie jouée avant cette task se relit à l'octet près ;
- **`decisive` est nullable, et son `null` est un aveu** : aucune lecture n'a pesé — l'option n'en
  porte aucune (un `pass`, 305), ou le profil n'en pondère aucune. Un nom rendu là affirmerait une
  raison que le calcul n'a pas ;
- **le geste consigné EST celui de meilleur score**, parce que `choose()` et `explain()` sont deux
  appels de la même fonction pure sur les mêmes candidates. Un journal qui expliquerait un coup que la
  politique n'a pas joué serait faux exactement là où on regarde ;
- **les features ne sont PAS recopiées à côté des scores.** Elles vivent déjà dans `alternatives` du
  même journal, et les porter deux fois ferait deux vérités à tenir d'accord pour aucune question de
  plus — le motif qui a écarté le critère du bloc `plan` (⚖️ B de la task-15).

**Mesuré** : sur une partie CPU vs CPU à dix décisions consignées, le `scores` le plus large fait
**366 octets**, soit ~+0,4 Ko par décision notée et **zéro** pour un profil qui ne note pas. Le ⚖️
demandait le coût publié ; le voici, et il se recompte
(`GameSessionScoredSeatTest::test_the_scores_stay_a_few_hundred_bytes_per_decision`).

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
se justifie à chaque fois dans le docblock de la constante, pas ici.

La dernière est la **1.30** (task-58, 2026-09-04) : `suspended.stage` gagne une **cinquième**
valeur, `"mode"` (355.3) — un payload 1.29 se lit « *tout arrêt de ce plateau est une résolution, un
coût de base, une cible ou un coût optionnel* », ce qui est **exact** puisque rien ne pouvait alors
ouvrir un arrêt de cette sorte ; le rang retenu vit dans `ChainItem::$choices` et l'effet n'est
stocké nulle part (`docs/tasks/task-58-les-choix-de-letape-2.md`). Les dix-huit précédentes se
lisent dans l'ordre ci-dessous, et chacune dit ce qu'un payload plus ancien signifie plutôt que ce qu'il
lui manque.

La **1.12** (task-06, 2026-08-15) a donné au Battlefield les deux choses que la règle lui prête
depuis toujours :

- **`units`** — les Units présentes *à* ce Battlefield. La 141.1.a.1 en fait l'une des deux
  Locations d'une unité sur le Board (l'autre étant sa Base) ; aucune zone ne la portait, ce qui
  bloquait le Standard Move, le Combat et cinq sous-étapes du Cleanup ;
- **`contestedBy`** — l'index du siège qui a appliqué Contested, là où la 1.11 n'avait qu'un
  booléen. Deux règles en ont besoin **du nom** et pas de l'état : la 323.11 (de qui l'absence
  fait tomber le statut) et la 464.2.c.1, qui en fait l'**Attacker** d'un Combat.

Un payload 1.11 se lit « aucune unité, personne ne conteste », et c'est **ce que ce plateau disait**
plutôt qu'une valeur par défaut : rien n'appliquait Contested avant cette tranche, et aucune zone ne
pouvait tenir une unité à un Battlefield.

La **1.13** (même task, tranche 2) a ajouté l'autre moitié :

- **`showdown`** — le Showdown ou le Combat en cours, avec son Step (463) et ses désignations
  Attacker/Defender. Il ne se **redérive pas** : la 466.5.a efface Contested au Step 3 alors que la
  466.7.a ne retire les désignations qu'à la toute fin, et c'est précisément dans cet intervalle que
  la 466.3 s'en sert pour dire qui a gagné ;
- **`scoredThisTurn`** — les Battlefields déjà scorés **ce tour** (470), clefés par Battlefield et
  non par joueur, ce que la règle écrit. C'est un fait du passé qu'aucune lecture du plateau ne
  retrouve, et il se vide au passage de tour.

Sans ces deux champs, une partie reprise au milieu d'un Combat repartirait en Neutral State et
rejouerait ses trois Steps — ou marquerait un second point sur le même Battlefield. Un payload 1.12
se lit « aucun Showdown, rien de scoré », ce qui est là encore exact : rien ne pouvait en ouvrir un,
et le Scoring Step était le seul marqueur de points et ne passait qu'une fois par tour.

La **1.14** (task-19, sous-tranche 5.1.4, 2026-08-19) a donné à chaque **Chain Item** la zone d'où
sa carte est partie — `origin`, `hand` ou `champion_zone`, `null` pour une capacité dont la source
ne bouge pas. Elle est arrivée avec la seconde zone d'origine du Process of Play : le Chosen
Champion se joue depuis sa zone, donc « d'où venait cette carte » a cessé d'avoir une seule réponse,
et c'est ce champ que la reprise (444.2.a → 358.5) relira pour la rendre au bon endroit.

Un payload 1.13 se lit « venue de la main » pour un item-carte et « de nulle part » pour une
capacité, et c'est là encore la lecture **exacte** : la main était la seule origine que ce moteur
eût. **Ce qui distingue les deux est `kind` et surtout pas `sourceAbilityIndex`** — ce dernier
répond à « laquelle des capacités de la source », et son `null` aurait fait relire une capacité
comme une carte venue de la main, donc rendue par une reprise à une main où elle n'a jamais été.
C'est le genre de confusion qu'une lecture tolérante fabrique en silence, et un test de sérialisation
la tient.

La **1.15** (task-19, tranche 7b, 2026-08-24) a ajouté `suspended` — la **résolution qui s'est
arrêtée pour demander** (419.3, 422.1.a) : quel item résout, quel siège doit répondre, à quel rang
d'instruction on s'est arrêté, et combien de désignations restent dues. Elle est arrivée avec la
première instruction que ce moteur sache poser en question au milieu d'une résolution — un
`Discard`, dont la 422.1.a fait choisir les cartes à celui qui l'exécute.

**Elle est stockée parce que rien ne la dérive** : la 340.1 exécute les effets d'un item « *in their
entirety* », donc un Chain Item encore sur la Chain ne dit rien de la distance parcourue par sa
résolution — et « jusqu'où » est exactement ce qu'une partie reprise doit savoir, sans quoi les pas
d'avant la question se rejoueraient. Un payload 1.14 se lit `null`, et c'est la lecture **exacte**
et non un défaut : la seule instruction qui suspende est un Discard, et le handler n'existait pas —
une résolution commencée était donc, par construction, déjà finie.

La **1.16** (task-23, tranche 2, 2026-08-25) a ajouté `activeEffects` — **les effets de jeu qui
s'appliquent encore** (473-480), c'est-à-dire la liste que le `LayersResolver` relit à chaque fois
qu'on lui demande la Might d'un objet. Elle est arrivée avec le premier `modifier` à durée que ce
moteur sache exécuter (« *Give a unit +2 [M] this turn* », 477.3).

**Elle est stockée parce que rien ne la redérive**, et c'est la seconde moitié du principe qui
découpe cette task : *une caractéristique se dérive, un effet se stocke*. Les autres entrées du
calcul sont déjà sur le plateau — la Might imprimée, un mot-clef imprimé (807, 814), une désignation
posée par la 323.2 — mais un « +2 ce tour » joué au tour 4 n'est écrit nulle part ailleurs, et une
partie reprise le perdrait sans qu'une ligne ne plante. C'est la doctrine de `Showdown` (1.13)
appliquée une seconde fois, au même endroit du raisonnement.

**L'ORDRE de la liste est le timestamp de la 480**, et c'est ce qui distingue ce champ de tous les
autres du payload : « *Timestamps are not rote values* » (480.1.a), « *relative comparisons between
effects and when they began applying* » (480.1.b). Une liste ordonnée **est** cette comparaison,
donc aucun entier n'est écrit et une relecture qui réordonnerait la liste changerait l'ordre
d'application de la 480.3 sans perdre un seul champ. Un test de sérialisation la tient dans
l'ordre.

**Ce qu'elle ne porte PAS est une décision à chaque fois** : ni la Might résultante (elle se
recalcule, et `CardInstance` refuse de porter une statistique résolue par couches — §7.3), ni
l'attribut (le compilateur refuse par leur nom tous ceux qui ne sont pas `might`, donc tout effet
stocké en est un par construction), ni la limitation de la 477.3.b (le *snapshotting* n'a aucun
producteur, et la seule forme du corpus est refusée sous `modifier:limited`).

Un payload 1.15 se lit **aucun effet actif**, et c'est la lecture EXACTE plutôt qu'un défaut : aucun
nœud `modifier` ne compilait avant cette tranche, et les deux couches écrites avant elle — Assault
(807) et Shield (814) — se **dérivent** d'une désignation sans rien poser. Un plateau 1.15 n'avait
donc, par construction, aucun effet à appliquer.

La **1.17** (task-23, tranche 3, 2026-08-25) a ajouté `buffed` sur chaque `CardInstance` — le
**compteur de Buff** de la 426, que la 703 fait valoir +1 Might. Elle est arrivée avec le handler
`buff`, la Game Action que la 426.2 range parmi les Limited Actions.

**Un booléen et non un entier**, parce que la 702.3 borne le compte à un — « *There can only be one
Buff on a Unit at a time* » — et que la 426.1.b.1 en fait une propriété du **geste** (« *it does not
get another one* ») plutôt qu'une conséquence arithmétique. Un entier autoriserait un état que la
règle ne connaît pas. La 426.1.b.2 nomme l'exception (« *Some effects may grant a Game Object
permission to be Buffed multiple times* ») ; aucune carte exécutable ne l'accorde, et le jour où
l'une le fera, c'est ce champ qui deviendra un compteur.

**Il vit sur l'objet et non sur `activeEffects`**, et les deux emplacements ne sont pas
interchangeables. Ce que la 426 pose est un **Game Object** (704) attaché à l'unité, pas un effet à
durée : la 705 le retire quand elle quitte le jeu, et la 317.2.c — qui vide les `this turn` — ne le
regarde pas. Le confondre avec un `ActiveEffect` le ferait expirer en fin de tour, et rendrait la
702.3 intenable (une liste accepte deux entrées identiques).

**Il a le droit d'être sur `CardInstance` là où une Might ne l'a pas** : §7.3 refuse à cette classe
les *statistiques résolues par couches*, et un compteur n'en est pas une — c'est une **entrée** du
calcul de la 477.3, comme `damage` (417.1.b) et `exhausted` (414). La frontière n'est pas « ce qui
touche à la Might reste dehors » mais « ce qui se **dérive** ne se range pas ».

Un payload 1.16 se lit **aucun compteur**, et c'est la lecture EXACTE plutôt qu'un défaut : la
426.2.a réserve le Buff aux Game Effects, l'effet `buff` n'avait aucun handler, et rien d'autre au
règlement ne pose un compteur — aucun plateau 1.16 ne pouvait donc en porter un.

La **1.18** (task-23, tranche 4, 2026-08-25) a ajouté `keyword` sur chaque entrée d'`activeEffects` —
le **mot-clef accordé** de la couche Ability (477.2), c'est-à-dire ce qu'un « *give a unit
[Assault 2] this turn* » laisse sur le plateau. Elle est arrivée avec le premier effet de ce moteur
qui modifie une caractéristique **sans être un nombre**.

**Elle n'ajoute aucune liste**, et c'est la décision de forme : les deux couches partagent
`activeEffects`, parce que `layer` dit déjà laquelle des deux est en jeu et que l'**ordre** d'une
liste unique est le timestamp de la 480.3 pour tous les effets. Deux listes auraient demandé deux
ordres d'arrivée à tenir d'accord l'un avec l'autre, c'est-à-dire exactement la seconde vérité que
la 1.16 refusait déjà en n'écrivant aucun entier de timestamp.

**Une clef de plus sur un élément de liste est une montée de version comme une autre**, même quand
la lecture ancienne est exacte : c'est la version qui dit ce qu'un payload peut **porter**. Un
payload 1.17 se lit `keyword: null`, donc « tous ses effets actifs sont de l'arithmétique », et
c'est la lecture EXACTE plutôt qu'un défaut — le compilateur refusait la couche Ability entière sous
`modifier:layer:ability`, donc rien ne pouvait poser un mot-clef accordé.

**LA TASK-30 N'A PAS FAIT MONTER LA VERSION, et c'est le renseignement de sa tranche 1**
(2026-08-25). Elle fait vivre l'**attache** de la 718 — un gear posé sur une unité, son Might Bonus
qui module la Might du porteur (137.3), un Move qui l'emporte (719.3.a), un détachement quand le
porteur quitte le Board (719.5) — et le champ qui la porte, `CardInstance::$attachedToInstanceId`,
**était déjà là** : dans le constructeur, dans `jsonSerialize()`, dans `fromArray()`, et sans
**aucun écrivain** dans tout le moteur. Un payload 1.21 pouvait donc déjà porter une attache ; il
n'en portait aucune parce que rien n'appelait `attachTo()`.

Ce que ça dit de la discipline vaut d'être noté : **une version dit ce qu'un payload peut PORTER**,
et celle-ci le pouvait déjà. La monter aurait affirmé qu'un 1.21 se lit autrement qu'un 1.22, ce qui
est faux — les deux se lisent exactement pareil, et la lecture ancienne (« aucune carte n'est
attachée ») était **exacte** et non un défaut. Le champ était en avance sur son producteur, comme
`ChainItem::$awaitsController` l'est encore aujourd'hui.

**Ce que la tranche ajoute n'est pas une donnée mais deux règles de MÉNAGE**, et ni l'une ni l'autre
ne se stocke : `moveTo()` coupe le lien d'un attaché qui franchit la ligne Board / Non-Board (719.3,
à côté des dégâts et du compteur de Buff), et le Cleanup coupe ceux qui pendent au bout d'un
Top-Most absent (719.5, à côté de la 124.1). « Être Top-Most » n'est stocké nulle part non plus :
la 719.2 en fait la conséquence exacte de « quelque chose lui est attaché », donc c'est une
dérivation — la doctrine de `TurnState` (310) appliquée une fois de plus.

**La cohérence des trois champs est vérifiée à la RELECTURE** (`ActiveEffect` `#coherence`) :
couche, opération et mot-clef disent la même chose sous trois formes, et un payload où ils
divergeraient lève au lieu de se lire à moitié. Un `grant_keyword` rangé en Arithmetic serait
ignoré par les deux boucles du résolveur, sans erreur et sans trace.

La **1.23** (task-39, 2026-08-26) a ajouté `stage` sur `suspended` — **à quel moment du parcours
d'un Chain Item la question a été posée**. Elle est arrivée avec le second arrêt que ce moteur
sache produire : la 383.3.b fait du coût écrit en tête d'une capacité déclenchée son **coût de
base**, et la 383.3.b.1 exige qu'il soit payé *pour la finaliser* — donc un `discard 1` (422.1.a)
qui pose sa question alors que l'item est encore **Pending**, avant que quoi que ce soit ait résolu.

**Elle est stockée parce que rien ne la redérive**, et c'est la 1.21 relue mot pour mot : les deux
arrêts écrivent le **même objet** — même item, même siège, même compte de désignations dues, et un
`stepIndex` entier dans les deux cas —, donc *lequel des deux est ouvert* n'est lisible nulle part
ailleurs. Une partie reprise sur un coût de base l'aurait vue **reprendre une résolution qui n'a
jamais commencé** : `PlayCard::resumeResolution()` repart au rang `stepIndex + 1` de l'effet,
c'est-à-dire qu'elle aurait fait piocher `Traveling Merchant` **sans que sa capacité soit
finalisée**, en sautant la fenêtre de la 359.3.c.

**Elle n'ajoute AUCUN champ à `ChainItem`, et c'est une décision** : `awaitsController` (1.21) dit
qu'un joueur a des **étapes de jeu** à accomplir sur cet item — une activation qu'il a déclarée
(404) et qu'il peut donc reprendre par la 358.5. Personne n'a « joué » une capacité déclenchée, donc
il n'y a rien à défaire, et le lui faire porter aurait rendu **reprenable** une capacité que la
383.3 pose toute seule. Ce qui fait attendre le siège est la **suspension**, que
`RiftboundTurnEngine::awaitedSeat()` lit déjà avant la Chain.

Un payload 1.22 se lit `resolution`, et c'est la lecture **EXACTE** plutôt qu'un défaut : l'unique
producteur d'une suspension avant cette tranche était `PlayCard::executeFrom()` (419.3, task-19
tranche 7b), et le coût de base de la 383.3.b n'existait pas — toute capacité déclenchée qui en
portait un était refusée sous `unsupported_node: cost_gated`. Tout arrêt d'un plateau 1.22 est donc,
par construction, l'arrêt d'une résolution.

**La relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), la stance
d'`AbilitySection::from()` et de `GrantableKeywords::from()` : un arrêt d'une troisième sorte ne
doit pas se lire comme une résolution, sans quoi le moteur reprendrait une exécution que personne
n'a commencée.

La **1.24** (task-40, tranche 2b, 2026-08-26) a ajouté `pendingTriggers` — **les capacités
déclenchées qui sont PARTIES et que personne n'a encore placées sur la Chain** (383.3.d, voir
`PendingTriggers` `#pourquoi-le-plateau`). Elle est arrivée avec le producteur de
`AwaitingKind::OrderTriggers`, la dernière des neuf attentes à en obtenir un.

**Elle est stockée parce que rien ne la redérive, et c'est le cas le plus net des quatre états
internes de ce payload.** La 383.3.d fait choisir au contrôleur « *the order to **place them on the
Chain*** » : il existe donc un instant où une capacité est **partie** sans y être — elle n'est pas
sur la Chain (325, c'est précisément ce qu'on ordonne), et le **fait** qui l'a fait partir vit dans
la file d'événements que `RiftboundTriggerDetector::detect()` vient de **vider** et que rien ne
sérialise (`Boardgame` `#transitoire`). Une partie reprise pendant cette question perdrait ses
déclenchements **en silence** — ni une erreur, ni une trace : un tour qui continue avec une capacité
de moins.

**Une entrée porte quatre champs et pas un identifiant de Chain Item** — `instanceId`, `seatIndex`,
`abilityIndex`, `section` (plus l'`event`, pour la vue) — parce qu'il n'y a **pas encore d'item** :
c'est ce que `place()` construira. `section` voyage avec `abilityIndex` pour la raison de la 1.22,
et la relecture **LÈVE** sur une valeur inconnue (`AbilitySection::from()`), la stance de
`SuspensionStage::from()` et de `GrantableKeywords::from()`.

**L'ORDRE de la liste est la réponse elle-même**, et c'est ce qui la distingue de tous les autres
champs de ce payload : `reordered()` ne fait qu'appliquer une **permutation**, donc une relecture qui
réordonnerait la liste changerait ce que le siège a décidé sans perdre un seul champ. C'est
`activeEffects` (1.16) et son timestamp de la 480 pour la seconde fois, sur une question différente.

**Elle n'ajoute AUCUN champ à `ChainItem`, et c'est une décision** : `awaitsController` (1.21) dit
qu'un joueur a des **étapes de jeu** à accomplir sur un item, ce qu'une capacité pas encore posée
n'a pas — et il n'y a rien à reprendre par la 358.5, personne n'ayant « joué » un déclenchement.
Ce qui fait attendre le siège est la **file**, que `RiftboundTurnEngine::awaitedSeat()` lit après la
suspension et **avant** la Chain.

Un payload 1.23 se lit **VIDE**, et c'est la lecture **EXACTE** plutôt qu'un défaut : `detect()`
détectait et plaçait dans le **même geste** jusqu'à cette tranche, donc aucun plateau ne pouvait
porter une capacité partie et non placée. Le champ est absent d'un payload plus ancien et se relit
`[]`, ce qui est ce que ce plateau disait.

La **1.25** (task-40, tranche 3, 2026-08-27) n'a ajouté **aucune clef** : elle a élargi le
**vocabulaire** de `suspended.stage`. La 355.5.b fait désigner la cible d'une capacité **déclenchée**
avant qu'elle atteigne la Chain, donc ce champ peut porter `"target"` là où un payload 1.24 ne
pouvait porter que `"resolution"` (419.3) ou `"base_cost"` (383.3.b).

**Une valeur de plus dans un champ existant est une montée de version comme une autre**, et c'est
l'argument de la 1.18 et de la 1.20 pour la troisième fois : ce n'est pas la lecture ancienne qui
décide, c'est **ce qu'un payload peut porter**. Un 1.24 se lit « *tout arrêt de ce plateau est une
résolution ou un coût de base* », ce qui est la lecture **EXACTE** et non un défaut — le compilateur
refusait toute capacité déclenchée qui cible sous `targeting_effect: triggered:*`, donc rien ne
pouvait ouvrir un arrêt de cette sorte.

**Elle est stockée pour la raison de la 1.23, à un cran de plus** : les **trois** arrêts écrivent le
même objet — même item, même siège, même compte dû, un `stepIndex` entier dans les trois cas —, donc
*lequel est ouvert* n'est lisible nulle part ailleurs. Une partie reprise sur une cible attendue
aurait vu `PlayCard::resumeResolution()` repartir au rang `stepIndex + 1` d'un effet **qui n'a
jamais commencé**, sur un item encore Pending.

**Le troisième moment n'est PAS de la même nature que les deux autres, et le champ le dit par deux
prédicats** (`SuspensionStage` `#deux-axes`) : `onAPendingItem()` distingue ce qui attend **avant**
la Chain (`base_cost`, `target`) de ce qui attend **pendant** une résolution (`resolution`), et
`asksForACardInHand()` distingue ce dont les candidates sont une **main** (108.7, donc masquées —
`base_cost`, `resolution`) de ce dont elles sont des objets du **Board** (107.1.d, donc publiques —
`target`). Les deux axes sont **orthogonaux**, et c'est exactement pourquoi un booléen n'aurait pas
suffi : `RiftboundDiscardChoice` décrit une main et ne doit rien décrire ici.

**Elle n'ajoute AUCUN champ à `ChainItem`**, comme la 1.23 et la 1.24 et pour le même motif :
`awaitsController` dit qu'un joueur a des **étapes de jeu** à accomplir (404, une activation qu'il a
déclarée et qu'il peut reprendre par la 358.5) ; personne n'a « joué » un déclenchement, donc il n'y
a rien à défaire. Ce qui fait attendre le siège est la **suspension**, que
`RiftboundTurnEngine::awaitedSeat()` lit déjà en premier.

**Et la relecture LÈVE toujours sur une valeur inconnue** (`SuspensionStage::from()`), la stance
d'`AbilitySection::from()` et de `GrantableKeywords::from()` : un arrêt d'une quatrième sorte ne doit
pas se lire comme une résolution, sans quoi le moteur reprendrait une exécution que personne n'a
commencée.

La **1.26** (task-41, tranche 1, 2026-08-27) a ajouté `empowered` sur chaque `CardInstance` — le
**statut Empowered** de la 441, que la 441.1.a déclare binaire et que la 441.2 borne au Board. Elle
est arrivée avec la Game Action 441 et son handler d'effet.

**Elle est stockée parce que rien ne la redérive**, et c'est la 1.17 (`buffed`) mot pour mot : ce que
la 441.1 pose n'est pas une caractéristique qu'on recalcule mais un **état** qu'un geste écrit, de la
même nature que `damage` (417.1.b) et `exhausted` (414). Aucune lecture du plateau ne dit si un objet
est Empowered — c'est la 441.2 qui le nomme comme l'état « *that other game effects and abilities can
reference* ».

**Un booléen, et ici la RÈGLE écrit le type** : « *Empowered is a **binary state**. A Game Object is
Empowered or it isn't.* » (441.1.a), que la 441.1.b redit du côté du geste. C'est le seul champ de ce
payload dont le type soit donné par le règlement plutôt que déduit d'une borne — `buffed` l'était de
la 702.3 (« *only one Buff at a time* »), un raisonnement d'un pas de plus. La 441.1.c.1 nomme
l'exception (« *permission to be Empowered multiple times* ») et aucune carte du corpus ne l'accorde ;
le jour où l'une le fera, c'est ce champ qui deviendra un compteur.

**Il vit sur l'objet et non dans `activeEffects`**, et c'est le ⚖️ n°1 de la task-41 (option A) : un
effet de la 473-480 expire à la 317.2.c alors que rien dans la 441 ne borne l'état à un tour, et une
liste accepte deux entrées identiques là où la 441.1.a n'en connaît qu'une.

**Il tombe en franchissant la ligne Board / Non-Board**, comme `damage` et `buffed` — et **c'est la
441.2 qui l'impose, pas la 124.1** : « *a state for Game Objects **on the board*** ». La règle nomme
la **zone** là où la 705 nommait le geste, donc la condition déjà écrite dans
`CardInstance::moveTo()` la porte sans un `case` de plus, Legend Zone comprise (107.4).

**Un payload 1.25 se lit « aucun objet n'est Empowered »**, et c'est la lecture **EXACTE** plutôt
qu'un défaut : la 441.3.a réserve l'Empower aux Game Effects, l'effet `empower` n'avait aucun
handler, et rien d'autre au règlement ne pose ce statut — aucun plateau 1.25 ne pouvait donc en
porter un.

La **1.27** (task-52, tranche 1, 2026-08-31) n'a ajouté **aucune clef** : elle a élargi le
**vocabulaire** de `suspended.stage` une seconde fois. La 383.3.a fait décider au contrôleur s'il
paie le coût **optionnel** d'une capacité déclenchée, donc ce champ peut porter `"optional_cost"`
là où un payload 1.26 ne pouvait porter que `"resolution"` (419.3), `"base_cost"` (383.3.b) ou
`"target"` (355.5.b).

**Une valeur de plus dans un champ existant est une montée de version comme une autre**, et c'est
l'argument de la 1.18, de la 1.20 et de la 1.25 pour la quatrième fois : ce n'est pas la lecture
ancienne qui décide, c'est **ce qu'un payload peut porter**. Un 1.26 se lit « *tout arrêt de ce
plateau est une résolution, un coût de base ou une cible* », ce qui est la lecture **EXACTE** et
non un défaut — le compilateur refusait tout `cost_gated:optional` par son nom, donc rien ne
pouvait ouvrir un arrêt de cette sorte.

**Elle est stockée pour la raison de la 1.23, à un cran de plus** : les **quatre** arrêts écrivent
le même objet — même item, même siège, même compte dû, un `stepIndex` entier dans les quatre cas —,
donc *lequel est ouvert* n'est lisible nulle part ailleurs. Une partie reprise sur un coût optionnel
aurait vu `RiftboundPlayCardAction::pendingAbility()` **finaliser gratuitement** une capacité dont
personne n'a dit s'il la payait, ce qui est exactement le silence que ce champ existe pour éviter.

**Les deux prédicats de la 1.25 le rangent sans une ligne neuve** (`SuspensionStage` `#deux-axes`) :
il attend **avant** la Chain (`onAPendingItem()` répond `true`, comme `base_cost` et `target`) et
ses candidates ne sont **pas** une main (`asksForACardInHand()` répond `false`, comme `target`) —
ce qu'il demande est un oui/non sur des ressources, donc il n'y a rien à masquer (166.3).

**Elle n'ajoute AUCUN champ à `ChainItem`**, comme les 1.23, 1.24 et 1.25 et pour le même motif :
`awaitsController` dit qu'un joueur a des **étapes de jeu** à accomplir (404) ; personne n'a « joué »
un déclenchement, donc il n'y a rien à défaire par la 358.5. Ce qui fait attendre le siège est la
**suspension**, que `RiftboundTurnEngine::awaitedSeat()` lit déjà en premier.

**Et la relecture LÈVE toujours sur une valeur inconnue** (`SuspensionStage::from()`) : un arrêt
d'une cinquième sorte ne doit pas se lire comme une résolution, sans quoi le moteur reprendrait une
exécution que personne n'a commencée.

La **1.28** (task-55, 2026-08-31) a ajouté **deux** champs, et c'est la première montée de version
de ce dossier qui en porte plus d'un — parce qu'un token demande deux choses qu'aucun plateau ne
savait dire : **qui il est** et **combien on en a déjà fait**.

- **`CardInstance::$isToken`** — « *cet objet est un token* » (180.1). C'est un fait de
  l'**INSTANCE** et jamais une relecture du corpus, ce que `Game/` ne fait pas (§7.3) : la 186.1
  (« *a token in a Non-Board zone ceases to exist* ») se lit au point de passage unique de la 124.1
  (`Game/Action/ZoneTransfer`), donc elle demande la réponse **sur l'objet qui traverse**, au moment
  où il traverse. Le déduire d'un `cardId` obligerait ce passage à ouvrir un artefact ;
- **`Boardgame::$tokensCreated`** — le compteur qui numérote les identifiants (`t{n}:{cardId}`,
  119). Il est **du plateau** et non par carte, et c'est la collision de la task-43 tranche 2 lue à
  l'avance (`.agent/mesures.md#la-collision-didentifiants`) : un compteur par carte donnerait deux
  fois `t0:sfd-t03` à deux Golds créés par deux sources différentes, et rien ne le dirait — la
  partie planterait un tour plus tard, sur un `findCard()` qui rend le mauvais objet.

**Un payload 1.27 se lit « aucun objet n'est un token, et aucun token n'a été créé »**, ce qui est la
lecture **EXACTE** plutôt qu'un défaut : la 439.2.b réserve la création aux Game Effects, l'effet
`create_object` n'avait **aucun handler** (`unsupported_node: create_token` comptait 29 cartes), et
rien d'autre au règlement ne pose un token — aucun plateau 1.27 ne pouvait donc en porter un. Les
deux champs sont **toujours écrits**, `false` et `0` compris, la stance d'`awaitsController` (1.21) :
ici « ce n'est pas un token » et « la question ne se pose pas » sont la même réponse.

**Le compteur ne DÉCROÎT jamais**, et c'est ce qui le rend sûr : un token détruit cesse d'exister
(186.1) mais son numéro reste consommé, sans quoi le suivant reprendrait un identifiant que le
journal cite déjà. C'est la stance de `randomizerFor()` — un compteur d'occurrences qui voyage dans
le payload et ne se rejoue pas.

La **1.29** (task-57, 2026-09-03) a élargi **deux** champs et n'en a ajouté qu'un seul de
neuf — parce qu'une capacité **SYNTHÉTISÉE** par le règlement pose une question qu'aucun plateau ne
savait poser : *de quoi cette capacité est-elle faite, quand aucun artefact ne la porte ?*

```
816.1.b. Temporary is functionally short for "At the start of this permanent's controller's
         Beginning Phase, before scoring, kill this."
816.3.   Temporary is a characteristic.
```

- **`ChainItem::$sourceKeyword`** et **`PendingTrigger::$keyword`** — le `TriggeredKeyword` qui
  **ÉCRIT** la capacité, `null` quand elle se lit dans un artefact. C'est la clef neuve, et elle
  arrive avec son corollaire : **`PendingTrigger::$abilityIndex` devient NULLABLE**, parce qu'il
  n'existe **aucune liste** où compter un rang ;
- **`activeEffects[].keyword`** peut désormais porter `"temporary"` — le vocabulaire s'élargit une
  cinquième fois après `assault`/`shield` (1.18), `ganking` (1.20), `tank` et les mots-clefs de Play.

**UN TROISIÈME `AbilitySection` AURAIT ÉTÉ LE GESTE ÉVIDENT, ET IL EST FAUX.** La 1.22 a appris que
« *un rang seul a cessé d'être une adresse* » parce que l'artefact porte **deux** listes (schéma
CardAst 2.151) ; ici il n'y en a pas une troisième — la capacité n'est dans **aucune** des deux, et
lui inventer une section affirmerait qu'un artefact la contient. Le champ dit donc ce qui est vrai :
c'est le **mot-clef** qui la définit, et le compilateur la fabrique
(`RiftboundEffectCompiler::compileKeywordAbility()`).

**Elle est stockée parce que rien ne la redérive**, et c'est le motif de la 1.21 à un cran de plus :
deux items de capacité posés sur la Chain sont **indiscernables** une fois écrits — même `kind`,
même `origin: null`, même source qui ne bouge pas (377.3.a.1) —, donc *par quoi celui-ci est
défini* n'est lisible nulle part ailleurs. Une partie reprise sur un Temporary en attente irait
chercher `abilities[null]` et **lèverait**, ou pire, résoudrait la mauvaise capacité de la source.

**MESURÉ, et c'est ce qui a rendu le champ obligatoire plutôt que commode** : sur les 15 porteuses
du corpus, **7 impriment** le mot-clef (dont **deux cartes token**) et **8 l'accordent** par un
`grant_keyword` en couche Ability — donc **plus de la moitié** des Temporary d'une partie n'ont
aucune capacité à lire, par construction.

**Un payload 1.28 se lit « aucune capacité n'est écrite par un mot-clef »**, et c'est la lecture
**EXACTE** plutôt qu'un défaut : `compileKeywordAbility()` n'existait pas, `[Temporary]` était
refusé par son nom (`unsupported_keyword: temporary`, 9 cartes) et `beginning_phase_started`
n'avait aucun émetteur — aucun plateau 1.28 ne pouvait donc porter une capacité synthétisée.

**Et la relecture LÈVE sur une valeur inconnue** (`TriggeredKeyword::from()`), la stance
d'`AbilitySection::from()`, de `SuspensionStage::from()` et de `GrantableKeywords::from()` : un
mot-clef d'une sixième famille ne doit pas se lire comme un `null`, sans quoi le moteur résoudrait
une capacité que personne n'a écrite.

La **1.19** (task-25, 2026-08-25) a ajouté `lastObservedMight` sur chaque `CardInstance` — la
**Might qu'un Cleanup a CONSTATÉE** sur cet objet (709, voir `CardInstance::$lastObservedMight`).
Elle est arrivée avec le premier détecteur de **transition** de ce moteur : la 709 ne décrit pas un
seuil mais un changement (« *at the moment its Might **changes** from being less than 5* »), et un
moteur qui DÉRIVE la Might à chaque lecture n'a par construction rien à comparer s'il ne retient
rien.

**Elle est stockée pour la raison de la 1.16, appliquée à une question qui n'est même pas une
caractéristique.** Les quatre entrées du calcul sont sur le plateau et la Might courante s'en
recalcule à chaque fois ; mais *ce qu'elle valait au Cleanup précédent* n'est écrit nulle part, donc
une partie reprise crierait au prochain Cleanup pour une unité qui n'a pas bougé, ou se tairait sur
celle qui vient de franchir 5. C'est un fait du passé, exactement comme le `scoredThisTurn` de la
1.13.

**Ce n'est PAS une statistique résolue par couches**, et c'est ce qui l'autorise sur l'instance
malgré §7.3 : c'est une **mémoire**, écrite et lue par un seul appelant (`Cleanup::observeMight()`).
Le résolveur ne la lit jamais — un test balaie `Game/Layers/` et vérifie qu'aucun fichier ne la
nomme, la même forme de garde que la 321 sur `EffectExecutor` : deux sources pour la même valeur,
dont une périmée d'un Cleanup, divergeraient en silence puisqu'elles coïncident la plupart du temps.

**Elle tombe à `null` en changeant de zone** (124.1), avec les dégâts et le compteur de Buff, sous
la condition déjà écrite dans `CardInstance::moveTo()` — une carte qui franchit la ligne Board /
Non-Board est un nouvel objet, et hors du Board une Might vaut l'imprimée (711).

Un payload 1.18 se lit `null` partout, et c'est la lecture **EXACTE** plutôt qu'un défaut : aucun
Cleanup n'avait jamais rien constaté, puisque rien ne constatait. Une relecture est donc une
**première observation**, que la 709 rend silencieuse — une unité déjà à 6 n'a pas *changé*.


La **1.20** (task-28, tranche 1, 2026-08-25) n'a ajouté **aucune clef** : elle a élargi le
**vocabulaire** d'`activeEffects[].keyword`. La couche Ability (477.2) sait désormais accorder un
mot-clef de **permission de Move** — `[Ganking]`, 810 — à côté des deux de Might, donc ce champ peut
porter `"ganking"` là où un payload 1.19 ne pouvait porter que `"assault"`, `"shield"` ou `null`.

**Une valeur de plus dans un champ existant est une montée de version comme une autre**, et c'est
l'argument de la 1.18 appliqué un cran plus bas : ce n'est pas la lecture ancienne qui décide, c'est
**ce qu'un payload peut porter**. Un 1.19 se lit « *tous ses mots-clefs accordés sont de Might* », ce
qui est la lecture EXACTE et non un défaut — le compilateur refusait `grant_keyword:ganking` par son
nom, donc rien ne pouvait en poser un.

**Le type d'un mot-clef accordé est ce qui l'empêche d'être compté deux fois.** `ActiveEffect::
$keyword` porte un `GrantableKeyword`, dont chaque famille répond à une règle opposée — la 807.2
somme (« *the values are summed* »), la 810.2 non (« *are redundant* »). Le `LayersResolver` boucle
sur `MightKeyword::cases()` et compare par `===`, donc un `MoveKeyword` accordé **ne peut pas** entrer
dans une somme de Might : c'est le type qui l'interdit, pas une garde (⚖️ n°1 de la task-28,
option B). `ActiveEffect` `#coherence` en tire la conséquence arithmétique à la relecture — un
mot-clef redondant porte un `amount` de **0**, et tout autre montant lève.

**La relecture reste stricte** : `fromArray()` passe par `GrantableKeywords::from()`, qui LÈVE sur un
identifiant qu'aucune famille ne connaît. Un snapshot écrit par un moteur plus récent n'est donc pas
lu à moitié — la stance que le `MightKeyword::from()` qu'il remplace tenait déjà.

**⚠️ ÉCART AU CADRAGE, nommé** : le dossier de la task-28 annonçait « zéro schéma attendu » et ne
prévoyait qu'une montée possible, une forme de plus de `PlayLocation` dans un `ChainItem`. Celle-là
n'a pas eu lieu ; c'est le vocabulaire d'un champ **déjà présent** qui s'élargit, ce que le cadrage
n'avait pas envisagé et que la discipline de cette section impose quand même.

La **1.21** (task-29, tranche 1, 2026-08-25) a ajouté `awaitsController` sur chaque `ChainItem` —
*cet item a-t-il encore des étapes de jeu pour son contrôleur ?* (337.1, voir `ChainItem`
`#capacite-attendue`). Elle est arrivée avec le **second chemin** d'une capacité vers la Chain : la
401.1 pose un Pending Item « *representing the Ability that is either being **Activated** or
**Triggered*** », et une capacité **activée** doit être payée par celui qui l'a déclarée (404) là où
une déclenchée sans coût est finalisée par le moteur (383.3).

**Elle est stockée parce que rien ne la redérive**, et c'est la 1.14 un cran plus loin. Deux items de
capacité posés sur la Chain sont **indiscernables** une fois écrits — même `kind` (400), même
`sourceAbilityIndex`, même `origin: null`, la source ne bougeant pas (377.3.a.1) —, donc *par quel
chemin celui-ci est arrivé* n'est lisible nulle part ailleurs. Une partie reprise sur une activation
en attente de paiement aurait vu le moteur la finaliser **gratuitement** :
`RiftboundAdvanceSession::engineStepIsOutstanding()` sonde exactement
`oldestPending()?->awaitsItsController() === false` pour la 337.3.

**Le nom est généralisable, et c'est une décision** : un champ nommé « activée » aurait été exact
aujourd'hui et faux demain — la 383.3.b.1 (« *The cost must be paid in order to finalize the
Triggered Ability* ») fait attendre son contrôleur à une **déclenchée** portant un coût dans ses
instructions, et `Grand Duelist` est la carte du corpus qui la porte. Le champ dit donc ce que la
337.1 demande, et non par quelle porte l'item est entré.

Un payload 1.20 se lit **`false` partout**, et c'est la lecture EXACTE plutôt qu'un défaut : la 383.3
était le seul chemin d'une capacité vers la Chain — rien n'activait, et le seul coût qu'une
déclenchée puisse porter était refusé à la compilation sous `unsupported_node: cost_gated`. Toute
capacité d'un plateau 1.20 était donc, par construction, une capacité que le moteur finalisait seul.

**Le champ est TOUJOURS écrit, `false` compris**, à la différence de `sourceAbilityIndex` et
d'`origin` dont le `null` porte un sens : ici « le moteur la finit seul » et « la question ne se pose
pas pour une carte » sont la **même** réponse, donc une clef absente serait une seconde façon
d'écrire `false`. C'est la stance de `chain.items[].suspended` dans la projection, à l'autre bout de
la même chaîne.

La **1.22** (task-30, tranche 3, 2026-08-25) a ajouté `sourceAbilitySection` sur chaque
`ChainItem` — **de LAQUELLE des deux listes de capacités de sa source ce rang parle** (136, voir
`AbilitySection` `#un-rang-ne-suffit-plus`). Elle est arrivée avec le premier item que ce moteur
pose depuis la section 136 : l'Effect Text d'une carte **attachée** écoute pour le compte de son
porteur (718.3), et la 136.2.b le rend inactif autrement.

**Elle est stockée parce qu'un rang seul avait cessé d'être une ADRESSE.** L'artefact porte deux
listes depuis le schéma CardAst **2.151** (`abilities` et `effectTextAbilities`) et les deux se
numérotent à partir de zéro, donc `sourceAbilityIndex: 0` désigne deux capacités différentes de la
même carte. `Sacred Shears` (sfd-172-221) est le cas réel : son `abilities[0]` est son `[Equip]`,
son `effectTextAbilities[0]` est le déclenchement qui pioche — résoudre l'un pour l'autre
attacherait un gear là où il faut piocher, **sans erreur et sans trace**.

**C'est la leçon que la couche de DIAGNOSTIC avait déjà payée** : `DiagnosticNode::$section` existe
depuis la task-20 pour cette raison exacte, et `src/Plugin/Riftbound/CLAUDE.md` l'écrit — « *an
`abilityIndex` alone stopped being an address* ». Le moteur ne l'apprend qu'ici parce qu'il
n'atteignait pas la seconde liste avant la task-30. C'est le seul champ de ce payload dont la
justification vienne d'un **autre** schéma que le sien.

Un payload 1.21 se lit **`rules_text` partout**, et c'est la lecture EXACTE plutôt qu'un défaut : le
moteur ne lisait que `abilities` — `RiftboundEffectCompiler` `#ecoute` et le test qui s'appelait
alors `EffectTextIsNotCompiledTest` le tenaient l'un et l'autre —, donc tout rang écrit dans un 1.21
parle de cette liste-là.

**Le champ est TOUJOURS écrit**, comme `awaitsController` et pour la même raison : un item-carte et
un item de capacité du Rules Text disent la même chose par ce champ, donc une clef absente serait
une seconde façon d'écrire `rules_text`. Et la relecture **LÈVE** sur une valeur inconnue
(`AbilitySection::from()`), la stance de `GrantableKeywords::from()` avant elle.
