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

**Une ligne porte un état, `banned` ou `restricted`** (`CardLegalityStatus`) : une carte restreinte est légale en
`copies` exemplaires au plus, un nombre d'au moins un. **Deux cartes qui ne peuvent pas partager un deck** vivent dans
`card_legality_pair`, normalisée (`card_a_id < card_b_id`) pour qu'une paire non ordonnée n'ait qu'une ligne.
`CardLegalityResolver::forFormat()` rend les trois réponses, `forGame()` la seule banlist, et « la moindre ligne » du
repli compte une restreinte ou une paire ([ADR 0185](../docs/adr/0185-card-legality-porte-restreinte-et-paire-interdite.md)).

**Comme `banned`, aucun importeur n'écrit ces deux tables**, et pour la même raison : la donnée
est saisie à la main, les imports sont idempotents et rejoués. Un test balaie tous les
dossiers d'import de tous les plugins — pas un fichier nommé, pour qu'un second jeu soit
couvert sans qu'on y pense.

## Le règlement : structure et traduction sont deux tables

Comme la banlist, **tout TCG a un règlement numéroté** — `game_rules` vit donc dans
`src/Core/Rule/`, et le parsing du document d'un jeu donné reste dans son plugin
(`Core/Rule/Import/`, un parseur par **format** de document — deux formats pour trois jeux).

Deux tables et non une, parce que structure et traduction n'ont pas la même durée de vie :
le document français de Riftbound traduit une révision plus ancienne (2 045 lignes de règle
contre 2 445 à l'anglais, dont des numéros qu'il est seul à porter). Une colonne `locale` sur une table
unique dupliquerait la hiérarchie par langue et laisserait les deux copies se contredire
sur la question qu'un numéro ne doit jamais rendre ambiguë : qui est le parent de qui.

- `game_rules` — le numéro, le type (partie / section / règle), la profondeur, le parent, la
  section, la partie, et les renvois résolus dans les deux sens. **`position` porte l'ordre,
  pas le numéro** : `103.3.b` se lit entre `103.3.a.3` et `103.3.b.1`, la numérotation mêle
  chiffres et lettres au même niveau et ne trie donc pas — l'ordre du document, si. **`heading` porte le titre de
  sommaire sans numéro sous lequel une règle est imprimée**, `null` pour un document qui n'en imprime pas
  ([ADR 0531](../docs/adr/0531-game-rules-porte-le-titre-de-sommaire-d-une-regle.md)) ; **`heading_refs` porte les
  titres de sommaire qu'une règle cite**, chacun le couple section + titre, `null` quand elle n'en cite aucun
  ([ADR 0535](../docs/adr/0535-un-renvoi-vers-un-sous-titre-sans-numero-mene-au-titre-de-sommaire.md)).
- `game_rule_texts` — un texte par langue, avec les marques markdown du document intactes.

Les deux sont **entièrement dérivées** : `{jeu}:rules:import` les reconstruit depuis le
document, aucune donnée n'y est saisie à la main. C'est ce qui rend les rétroliens sûrs à
dénormaliser en JSON — rien d'autre que l'import ne les écrit.

**`game.rules_version` dit QUELLE RÉVISION la base sert** — la date que le document déclare, recopiée telle quelle,
une fois par jeu et par la seule locale de référence ; `null` est une réponse
([ADR 0085](../docs/adr/0085-la-revision-du-reglement-est-sur-game.md)).

**`game.rules_locale` dit DANS QUELLE LANGUE le règlement servi fait foi** — la locale de référence, écrite par son
seul import au même endroit que `rules_version` ; `null` est une réponse
([ADR 0180](../docs/adr/0180-la-locale-de-reference-d-un-reglement-est-sur-game.md)).

Quatre règlements sont chargés par `make db` :

| Jeu | Parties | Sections | Règles | Renvois | Langues | Révision |
|---|---|---|---|---|---|---|
| Riftbound | 4 | 45 | 2 445 | 211 (1 cassé) | `en_EN` | 2026-10-09 |
| Magic | 9 | 147 | 3 153 | 1 033 | `en_EN` | June 19, 2026 |
| One Piece Card Game | 0 | 11 | 474 | 48 | `fr_FR` | 28/08/2026 |
| Cyberpunk TCG | 0 | 11 | 680 | 47 + 23 vers un titre de sommaire | `en_EN` | NOV 17, 2026 |

**Les analyses de deck sont dérivées comme le règlement** : `make db` les rejoue après l'import des listes, une version
par deck importé ([ADR 0162](../docs/adr/0162-make-db-analyse-les-decks-qu-il-importe.md)).

**`deck_analyse.payloads` porte les KPI d'un jeu autre que Riftbound**, opaques au Core, ses colonnes nommées
restant celles de Riftbound ([ADR 0205](../docs/adr/0205-deckanalyseresult-porte-un-champ-opaque-payloads-pour-un-second-jeu.md)).

**Le règlement de Cyberpunk TCG est lu par le parseur de son plugin**, chaque règle rangée sous son titre de sommaire
([ADR 0513](../docs/adr/0513-le-reglement-cyberpunk-recoit-son-parseur-et-revient-en-base.md)).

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

**Un `behaviour` désigne un PROFIL COMPLET** — le plugin en tire une politique par genre d'attente — et pas la
politique d'une seule décision ([ADR 0087](../docs/adr/0087-un-behaviour-designe-un-profil-complet.md)).

Un siège CPU sans `behaviour` est refusé : une partie mesurée doit pouvoir nommer la stratégie
qui l'a jouée. Un siège humain a toujours `behaviour = NULL`, ce qui n'est pas un défaut manquant
mais l'absence de la question.

**Le plugin fournit le DÉFAUT, l'écran offre la LISTE, le serveur refuse le reste** : l'écran de
création propose à chaque siège CPU les comportements que le plugin offre (`seatBehaviours()`), son
défaut (`defaultSeatBehaviour()`) présélectionné ; un appelant qui ne nomme rien reçoit ce défaut, et
tout identifiant hors de la liste fermée est refusé en `422`
([ADR 0105](../docs/adr/0105-le-comportement-du-cpu-se-choisit-a-la-creation.md)).

**Le défaut d'un plugin est un `behaviour` nommé qu'il résout lui-même**, et le repli d'un défaut
se lit dans la PARTIE (`session_decisions.decided_by`) et non dans la colonne. Celui de Riftbound —
`deck_plan`, ce qu'il suit, quand il se replie et ce que le journal en garde — est dans
[`src/Plugin/Riftbound/.agent/database.md`](../src/Plugin/Riftbound/.agent/database.md).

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
| `card_one_piece`       | `card.id`       | Attributs One Piece Card Game            |
| `card_cyberpunk`       | `card.id`       | Attributs Cyberpunk TCG, une ligne par impression — son identifiant (`printing_id`), l'impression par défaut de sa carte (`default_printing`), son numéro de collection seul (`collector_number`, indexé), `card.origin_id` étant `{Set}-{numéro}` ([ADR 0510](../docs/adr/0510-l-origin-id-d-une-impression-cyberpunk-porte-son-set-et-son-numero-de-collection-le-numero-reste-sur-cardcyberpunk.md)), et les facettes du CardAst de sa carte (`ast_keywords`, `ast_genres`, `ast_verbs`), dérivées par l'import ([5.1](../docs/tasks/cyberpunk/E2-compilateur/5.1-cards-filtre-le-corpus-cyberpunk.md)) |
| `game_rules`           | `game_id`       | Règlement : une ligne par numéro          |
| `game_rule_texts`      | `game_rules.id` | Le texte d'une règle dans une langue      |
| `card_legality`        | `game_id`       | Une carte interdite ou restreinte dans un format nommé |
| `card_legality_pair`   | `game_id`       | Deux cartes qui ne partagent pas un deck dans un format nommé |
| `classification`       | `game_id`       | Les types, super-types et étiquettes d'un jeu, liés aux cartes par `card_classification` |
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
| `simulation_campaigns` | `game_id`       | Une campagne de simulations : sa configuration, sa graine, sa synthèse |
| `cyberpunk_combo_performances` | `game_id`, `campaign_id` | Ce qu'une chaîne de Cyberpunk a fait dans une campagne, dérivé de sa synthèse ([l'index](../src/Plugin/CyberpunkTCG/.agent/database.md#combos)) |

## Règle importante

**`classification` est le vocabulaire d'UN jeu**, unique sur `(game_id, category, origin_id)` : le `Unit` de Riftbound
et celui de Cyberpunk sont deux lignes, et une liste de types se lit toujours pour un jeu
([ADR 0512](../docs/adr/0512-classification-recoit-un-game-id-chaque-jeu-a-son-vocabulaire.md)).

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

**Un zéro `measured` sur une base fraîche dit « aucun run n'a été gardé ici »** : `make db` ne rejoue aucun run, et
l'import ne peut jamais forger un `measured`. Le compte `neutral` suit le vocabulaire (`uniform` est exhaustif par
construction) — [task-36](../docs/tasks/task-36-poids-mesures-optimiseur.md#journal-des-agent).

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

Deux tables **non dérivées d'un fichier de code** : un run est une MESURE, il ne se reconstruit
pas, il se **refait** avec la même graine. Elles fondent `provenance: measured` — graine, réglages, PAIRE de decks
(références `ON DELETE SET NULL`, noms recopiés) et graines de chaque génération, deux taux de générations
différentes ne se comparant pas ; `heuristic_snapshots` est une trace, pas un profil
([task-36](../docs/tasks/task-36-poids-mesures-optimiseur.md#journal-des-agent)).

## `simulation_campaigns` — une mesure qui se refait avec sa graine

Une ligne par campagne, non dérivée d'un fichier comme `optimizer_runs` : `configuration`, `settings` (les réglages que le
moteur dit avoir lus, recopiés au lancement) et `synthesis` sont des JSON du plugin que le Core ne lit pas ; il interprète `status`
(`created`, `running`, `finished`, `failed`) et trois colonnes de comptes, `games`, `progress` et `progress_at`. La raison d'un `failed` n'est pas stockée. **Rien de brut n'y est stocké** : une partie
se rejoue depuis la graine de la campagne et son rang
([ADR 0897](../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).
`scenario`, nullable, est une étiquette que le Core ne lit pas non plus : les campagnes d'un jeu qui portent la même font un scénario, une
campagne sans elle est le sien ([ce qu'il décide](../src/Plugin/CyberpunkTCG/document/values/README.md#scenario)).
Le jeu, la configuration, la graine et le scénario ne changent plus après la création. Lancée par l'API, elle est jouée par le consommateur
du transport Messenger `simulations` ; `running` sans `settings` dit qu'il ne l'a pas encore prise.
`games` est le nombre de parties de la campagne, écrit avec la synthèse ou dès sa première progression ; `progress`, celles qui sont finies, et `progress_at`,
quand ce consommateur l'a écrit, n'existent que pendant qu'il la joue, à la cadence de `SIMULATION_PROGRESS_SECONDS` (`.env`, `0` les coupe) : `null` dit que
personne ne compte, jamais zéro, et une date trop vieille que plus personne ne joue
([comment ils se lisent](../src/Plugin/CyberpunkTCG/document/engine/campaign.md#suivre)).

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

**Les valeurs de `decided_by` sont un vocabulaire du PLUGIN**, que le Core stocke sans les lire —
comme `kind`, `rule` et `action_id`. Un siège CPU n'a pas le droit de laisser la colonne vide : une
partie mesurée doit pouvoir nommer ce qui a répondu, et une valeur dit si une décision a réellement
été prise (une politique nommée) ou non (une seule action offerte, ou un humain). Celles de
Riftbound — une par genre d'attente, les aveux, la lecture du paiement et le plan suivi — sont dans
[`src/Plugin/Riftbound/.agent/database.md`](../src/Plugin/Riftbound/.agent/database.md).

**`detail.scores` porte une entrée par alternative** (`{score, decisive}`) : clef ABSENTE quand la politique ne note
pas, `decisive: null` comme aveu, geste consigné = meilleur score, et `decided_by` porte le couple politique × profil
(`best_score:uniform`) — [task-31](../docs/tasks/task-31-card-scorer.md#journal-des-agent).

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

La colonne est une **provenance** d'état (ni une décision de siège, ni un fait du jeu), un entier nullable et non une
clef étrangère ; `status` et `winner_index` suivent l'état repris par deux transitions de retour
([ADR 0088](../docs/adr/0088-rolled-back-from-est-une-provenance-d-etat.md)).

### Le contrat d'état d'un plugin est versionné, et sa version se lit dans le payload

**`game_snapshots.state` est un JSON OPAQUE que le plugin possède et versionne** : le Core stocke
`schema_version` à côté sans ouvrir le payload. Trois règles gouvernent une montée de version, pour
tout jeu : **une version dit ce qu'un payload peut PORTER**, pas ce que le moteur en fait ; **on ne
stocke que ce que rien ne redérive** ; **la relecture LÈVE sur une valeur inconnue**, et une lecture
ancienne reste une lecture exacte plutôt qu'un défaut. La table des versions de Riftbound — ce
qu'un payload de chaque version précédente signifie, avec son ADR — est dans
[`src/Plugin/Riftbound/.agent/database.md`](../src/Plugin/Riftbound/.agent/database.md).
Celle de One Piece est dans [`src/Plugin/OnePieceCardGame/.agent/database.md`](../src/Plugin/OnePieceCardGame/.agent/database.md#versions).
Celle de Cyberpunk TCG est dans [`src/Plugin/CyberpunkTCG/.agent/database.md`](../src/Plugin/CyberpunkTCG/.agent/database.md#versions).
