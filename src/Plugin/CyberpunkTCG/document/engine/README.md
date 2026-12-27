# Le moteur de Cyberpunk TCG

Le point d'entrée du moteur de ce plugin : ce qui existe, où le lire, et ce qu'il ne fait pas encore. Le chantier est
[cyberpunk E8](../../../../../docs/tasks/cyberpunk/E8-moteur/README.md) ; chaque fiche livrée y garde son récit et ses
mesures, celui-ci ne garde que l'état courant.

## Un moteur en Rust, une session en PHP

**Le moteur Rust fait foi** : il est `native/cyberpunk/` (crate `engine-cyberpunk`), **pur** — aucune base, aucun réseau, aucun
autre jeu ([ADR 0662](../../../../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md),
[ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) —, et le service `engine` le sert par
[ses routes](http.md). Un chemin comme `state/model.rs` se lit dans ce document sous `native/cyberpunk/src/`. Le plugin garde la
session : `Service/GameSetup/` interroge le service, écrit les snapshots et les lignes, et ajoute les textes ; `Deck/Played/` nomme
les fautes d'une liste refusée ; aucune règle du tour n'est en PHP. Ce qui reste d'un moteur PHP, retiré par
[E12/5.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#livree), se lit sous l'étiquette
git `cyberpunk-e12-gel-php`, et les fiches d'E8 citent ses classes.

Une partie : deux joueurs, une manche, sans side deck ([ADR 0664](../../../../../docs/adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).

<a id="l-etat"></a>
## L'état d'une partie — `state/`

| Objet | Ce qu'il porte | Règles |
|---|---|---|
| `GameState` | les deux sièges, le tour, le siège actif, la phase (`start`, `main`, `end`) et le dernier pas imposé qu'elle a pris, le premier joueur, la graine, le compteur de hasard, la demande ouverte, l'attaque en cours, l'overtime et ce qui y mène, le résultat | 7.5.2, 8.1, 8.1.1, 8.4.1, 8.6, 9.4, 1.11.1, 1.13 |
| `SeatState` | les neuf zones d'un siège, sept de cartes et deux de dés, chacune une liste ordonnée ; la carte vendue et la Legend appelée ce tour | chapitre 05, 8.11.1, 8.12.1 |
| `ZoneKind` | une zone : sa règle, publique ou cachée, de cartes ou de dés, contrôlée ou non, ready/spent ou non | 1.7.2, 5.3, 8.6.3 |
| `CardInstance` | une carte de la partie : son identité, la carte du corpus, son propriétaire, ready ou spent, sa face, le Lag, la carte qui la porte si c'est un Gear équipé | 1.7, 5.6 → 5.9, 11.3, 11.9 |
| `GigDie`, `DieIdentity` | un dé de Gig : son propriétaire, sa forme, sa valeur — toujours une, de 1 au nombre de ses faces ; le dé sans sa valeur | 6.1, 6.3, 7.2 |
| `Attack`, `AttackStep` | l'attaque en cours : l'attaquant, la cible (une Unit, ou `null` pour le Gig area), l'étape, les dés choisis pour le vol | 9.3, 9.4, 11.5.1.4 |
| `GameResult`, `GameEnd` | la fin de la partie : le vainqueur, `null` pour une égalité, et la cause | 1.10 → 1.17 |
| `PendingRequest` | la demande ouverte, une au plus : le siège qui doit répondre et ce qu'on lui demande | 7.5.2, 7.9.2, 8.6.5.1, 8.10, 9.7, 11.5.1.4 |
| `Effects` | les effets de la partie (1.5) : la file des effets en attente dans leur ordre d'arrivée, l'effet en cours de résolution et où il en est, les effets à durée, les déclencheurs créés par un effet, les premières fois du tour passées ([la forme](state.md#effects)) | 10.11, 10.2, 10.10.1, 10.23 |
| `GameStateInvariants`, `invariants/mod.rs`, `invariants/mod.rs`, `invariants/mod.rs` | le vérificateur : six dés par siège, chaque dé du Fixer à sa valeur maximale, une identité une fois, les cartes d'un deck conservées d'un état à l'autre, la demande ouverte à son moment ; le Lag, les Gears, les deux actions d'une fois par tour, l'attaque, l'overtime et le résultat ; les effets | 6.1.1, 7.2, 1.7.3, 7.4, [les autres](../../../../../native/cyberpunk/src/invariants/mod.rs), [ceux des effets](../../../../../native/cyberpunk/src/invariants/mod.rs) |

**L'état ne stocke que ce que rien ne redérive** : ni Street Cred, ni nombre d'Eddies, ni compte de cartes, ni
contrôleur, ni Power, ni compte de Gigs — ils se lisent des zones ([`GameState`](../../../../../native/cyberpunk/src/state/model.rs)). L'index 0 d'une zone a un sens par
zone : le dessus d'une pile, la Legend la plus à gauche ([`ZoneKind`](../../../../../native/cyberpunk/src/state/vocabulary.rs)).

**Un dé a toujours une valeur** : au Fixer, sa valeur maximale — 4, 6, 8, 10, 12 ou 20 selon sa forme
([ADR 0666](../../../../../docs/adr/0666-un-de-de-gig-au-fixer-montre-sa-valeur-maximale.md)) ; dans un Gig area, son
jet, qui la remplace (8.6.5.2). Au Fixer il n'est pas un Gig en jeu : personne ne le contrôle, il ne compte pas au
Street Cred (5.10.3) et aucun effet ne le lit sans nommer le Fixer (5.10.4). Le Fixer, le trash et la pile retirée d'un
siège ne tiennent que ce qui lui appartient, les deux derniers face visible
([ADR 0668](../../../../../docs/adr/0668-trois-lectures-de-l-etat-cyberpunk-confirmees-fixer-trash-pile-retiree.md)) ;
une carte face visible de l'Eddies area est celle que son siège a vendue ce tour, qui montre sa face jusqu'à la fin du
tour de son joueur
([ADR 0667](../../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md),
[ADR 0690](../../../../../docs/adr/0690-une-carte-mise-en-eddies-par-un-effet-entre-face-cachee.md)).

**La graine est nullable** : une partie déclarée n'en a pas, ses tirages sont déclarés
([ADR 0665](../../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)).

<a id="le-deck"></a>
## Le deck d'une partie et l'état d'origine — `cards/`, `deck/`, `setup/`

| Objet | Ce qu'il fait | Règles |
|---|---|---|
| `cards/mod.rs`, `cards/name.rs` | le corpus imprimé : une carte par sa clef ou par `Nom: Sous-titre` (casse ignorée), lue de l'export suivi `native/cyberpunk/data/cards.json` ; un nom porté par deux cartes est refusé | — |
| `cards/printed.rs` | ce que le moteur lit d'une carte : sa clef, son nom, son sous-titre, son type, sa RAM et sa couleur | 3.9, 3.10, 3.20.1 |
| `Characteristics` | ce qu'un tour lit d'une carte ([plus bas](#les-caracteristiques)) | 3.11, 3.12, 3.17.4, 4.1, 4.2.1 |
| `turn/power.rs` | la Power courante d'une Unit ou d'une Legend, dérivée de l'état à chaque lecture | 3.17.2, 2.10.1 |
| `deck/list.rs` | une liste → un deck (trois Legends, le main deck, un exemplaire par entrée, dans l'ordre de la liste), ou son refus | 7.1, 7.3 |
| `deck/requirements.rs` | les exigences de 7.3 sur un deck présenté | 7.3 → 7.3.4 |
| `setup/origin.rs` | l'état d'origine : deux decks lus et une graine nullable, avant la mise en place | 7.4 |

**Une instance de carte porte la clef de la CARTE** — son slug, aussi le nom de son artefact CardAst —,
jamais une impression : une ligne de liste se résout par `Nom: Sous-titre` vers la carte, comme à l'import
([ADR 0563](../../../../../docs/adr/0563-le-constructeur-de-deck-cyberpunk-l-ecran-tout-de-suite-standard-sideboard-la-carte-seule-le-constructeur-commun.md)).
**La section `sideboard` n'est lue que pour la limite d'exemplaires** : ses lignes se résolvent comme les autres et
ses exemplaires s'ajoutent à ceux du main deck sous 7.3.3, comme la checklist du constructeur les compte
([ADR 0676](../../../../../docs/adr/0676-la-limite-d-exemplaires-compte-le-deck-principal-et-le-sideboard-dans-le-moteur-comme-dans-le-constructeur.md)) ;
aucune n'entre dans la partie
([ADR 0664](../../../../../docs/adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).
Un refus porte toutes ses fautes ; une faute de la liste elle-même (ligne refusée par le parseur, titre absent, nom
inconnu du corpus) n'a pas de règle, une faute de 7.3 a la sienne.

**La liste est lue et tenue à 7.3 par le moteur** (`deck/`). Quand il la refuse, le plugin la relit par `Deck/Played/` pour dire
**toutes** les fautes avec leurs lignes : le parseur `Deck/CyberpunkDeckListParser`, `Deck/CyberpunkCopyLimit` (7.3.1, 7.3.3) et
`Deck/CyberpunkRamLimits` (3.20), ceux du constructeur ([`DeckRequirements`](../../Deck/Played/DeckRequirements.php)).

**L'état d'origine est celui que les invariants acceptent** : rien n'est mélangé, pioché, lancé ni demandé — le main
deck dans sa zone et les trois Legends dans la leur, face cachée et ready, dans l'ordre de la liste ; les six dés au
Fixer, d20 en haut, chacun à sa valeur maximale ; le tour 0, aucune demande, aucun tirage fait sur la graine. Un dé ou
une Legend « pas encore posés » ne se disent pas : l'état n'a pas de zone hors du tapis
([`setup/origin.rs`](../../../../../native/cyberpunk/src/setup/origin.rs)). Les identités sont `s{siège}-l{n}`
et `s{siège}-m{nn}`, numérotées dans l'ordre de la liste.

<a id="les-caracteristiques"></a>
**Ce qu'un tour lit d'une carte** passe par le port `cards/printed.rs`, que `cards/printed.rs`
sert de deux sources ([les deux sources](../../../../../native/cyberpunk/src/cards/printed.rs)) : les champs de la
CARTE du corpus suivi (`TrackedPrintedCorpus::printed()`, `cards/printed.rs`) — son type (4.1), son coût
(3.11 ; `null` pour le coût nul d'une Legend, 3.11.2, jamais 0), son Sell Tag (`is_eddiable`, 3.12), sa Power imprimée
(3.17.4 ; `null` pour un Program ou une Legend de coût nul) — et son CardAst ([les capacités](#les-capacites)) : s'il
imprime un texte, l'effet sauté et compté du palier B
([ADR 0692](../../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md)), un `{CALL}`
(11.22.1), un `{PLAY}` (11.24.1) et les déclencheurs d'une attaque (`Trigger`).
`Characteristics::isUnitIn()` dit qu'une Legend est aussi une Unit sur le field (4.2.1) : tout texte de carte qui dit
« Unit » le lit là — cible, compte, interdiction, persistant, remplacement et déclencheur écrit en clair, la pièce d'un
événement portant sa zone ([`EventMatch`](../../../../../native/cyberpunk/src/effect/event/matching.rs),
[ADR 0802](../../../../../docs/adr/0802-une-legend-sur-le-field-est-aussi-une-unit.md)) ; une Legend du Legends area
n'en est pas une, et une Legend du field reste une Legend (FAQ A13). Une carte inconnue, ou que le
corpus ne sait pas décrire (un cinquième type, un coût nul hors d'une Legend, une Unit ou un Gear sans Power), lève en
la nommant quand un tour la lit ; le corpus se charge quand même, une liste restant lisible.
**La Power courante n'est jamais stockée** : `CurrentPower::of($state, $id)` la dérive à chaque lecture, la Power
imprimée plus celle de chaque Gear équipé à la carte dans la même zone (3.17.2, 11.9.1.3), un total négatif lu 0
(2.10.1) ; elle lève pour un Gear, un Program ou une identité qu'aucune zone ne tient.

<a id="demandes"></a>
## Les demandes et les actions légales — `request/`

À tout état, le moteur rend **une demande au plus** — `GameState.request`, nullable —, le siège qui doit y répondre
et la **liste complète** de ses actions légales, lue de l'état et jamais stockée (`LegalActions::offer()`). Une action
d'un autre siège est refusée avec la règle de la demande ; une action hors de la liste, avec la première condition qui
la refuse et sa règle (`Offer::judge()`, `ActionVerdict` — le refus de la séquence B9 du kit).

| Demande (`RequestKind`) | Règle | Réponses (`ActionKind`) |
|---|---|---|
| `first_or_second` — « Premier ou second » | 7.5.2 | `go_first`, `go_second` (7.5.2) |
| `mulligan` — « Mulligan ou garder » | 7.9.2 | `keep_hand` (7.9.2), `use_mulligan` (7.9.3) |
| `roll_in` — « Roll in : choisissez un dé » | 8.6.5.1 | `roll_gig` (8.6.5.1, le d20 seulement s'il est seul — 8.6.5.1.1) |
| `main_phase` — « Main Phase · à vous » | 8.10 | `sell_for_turn` (8.11.1), `call_legend` (11.14.2.1), `play_unit` (4.6), `play_gear` (4.10), `play_program` (4.14), `play_legend` (4.5), `go_solo` (11.29.1, [les mots-clefs](#les-mots-clefs)), `activate` (10.18, [plus bas](#les-demandes-des-effets)), `attack` (9.3), `pass_turn` (8.9) |
| `react` — « React Step » | 9.7 | `react_call_legend` (11.14.2.2), `block` (9.9, 11.28), `react_play_program` (9.10.1), `react_activate` (9.10, 11.30.1.2, ADR 0801, ADR 0810), `end_react_step` (9.12) |
| `steal` — « Choisissez les Gigs à voler » | 11.5.1.4 | `steal_gig` (11.5.1.4.2), un dé à la fois, sauf un Gig qu'une [interdiction](#les-interdictions-a-duree) protège de l'attaquant (11.5.1.3) |
| `optional_effect` — « Appliquer l'effet ? » | 2.1.1 | `apply_effect`, `decline_effect` (2.1.1 ; 2.7 un coût, 10.26 un remplacement) |
| `choose_targets` — « Choisissez les cibles » | 10.31.2 | `choose_targets` (une sélection entière), `choose_no_target` (2.8) |
| `choose_option` — « Choisissez un effet » | 10.31 | `choose_option` (une option, ou un type de carte) |
| `choose_number` — « Choisissez un nombre » | 10.31.3 | `choose_number` (de N à 0, signé pour un ajustement) |
| `order_effects` — « Choisissez l'effet à résoudre » | 10.12 | `resolve_effect`, seulement entre deux effets en attente ou plus |

Les deux premières sont posées par les pas de la mise en place ([plus bas](#la-mise-en-place)), les quatre du tour le
seront par ceux des fiches 2.6 à 2.10 ; celles des effets seront posées par la 2.12. Une réponse nomme le geste fait, jamais
« passer » — sauf `pass_turn`, le mot de 8.9.

<a id="l-offre-du-tour"></a>
**L'offre d'une demande du tour lit les cartes** : leur type, leur coût et leur Sell Tag, par le port
`cards/printed.rs` que `LegalActions::offer` reçoit, servi par le corpus suivi
([les caractéristiques](#les-caracteristiques)). `turn/main_phase_offer.rs` croise ces caractéristiques avec les zones ; chaque famille d'actions est une
classe (`turn/roll_in_rules.rs`, `turn/sell_rules.rs`, `turn/call_rules.rs`, `turn/play_rules.rs`, `turn/attack_rules.rs`, `turn/react_rules.rs`, `turn/steal_rules.rs`) dont **la même
fonction** dit l'offre et le refus ([une seule définition](../../../../../native/cyberpunk/src/turn/mod.rs)).
Une action dont le coût ne se paie pas en entier n'est pas offerte (11.1.2) ; **le paiement n'est pas un choix du
siège** : le kit le fait automatique, Eddies d'abord puis Legends (B4, B9, `pay()`), donc l'offre compte les €$
payables sans demander qui paie ([`Payment`](../../../../../native/cyberpunk/src/pay/payment.rs)). Les mots-clefs d'effet
ouvrent quatre actions, chacune sous sa règle et lue du CardAst ([les mots-clefs](#les-mots-clefs)) : `go_solo` en
phase principale, `block`, `react_play_program` et `react_activate` en React Step ; un effet activé n'est offert que
s'il s'exécute. Un dé se désigne `s0-d6`, le Gig area d'un siège `s1-gig`
([`request/designation.rs`](../../../../../native/cyberpunk/src/request/designation.rs)).

**L'identifiant d'une action est dérivé de son contenu** — son genre, puis ce qu'elle désigne (`go_first`,
`attack:s0-m12,s1-m03`) : il ne dépend ni de la graine ni d'un ordre de construction, et l'offre se trie par lui
([`LegalAction`](../../../../../native/cyberpunk/src/request/legal_action.rs)).

<a id="les-demandes-des-effets"></a>
**L'offre d'une demande d'effet lit aussi le CardAst** de la source de l'effet en cours (`effect/offer.rs`,
`LegalActions::offer`) : elle sert ses réponses dans un ordre écrit, jamais trié, la
première étant celle que prend `baseline` (ADR 0698), et dit sur quoi elle porte (`request.effect`) ; aucune option
légale, aucune demande (10.7). `activate` (`turn/activate_rules.rs`) n'est offert que pour une ligne que le registre
exécute ([les capacités](#les-capacites)), son coût payable et son effet valide ([valide](../../../../../native/cyberpunk/src/turn/activate_rules.rs)),
« *Play … from your hand* » n'étant pas demandé (River Ward, FAQ A219, [ADR 0811](../../../../../docs/adr/0811-river-ward-s-active-sans-gear-jouable-en-main-la-faq-fait-foi.md),
[la forme](../../../../../native/cyberpunk/src/turn/activate_rules.rs)), et seulement par une offre qui lit le CardAst. Les formes, les ordres et les refus :
[cyberpunk E8/1.8](../../../../../docs/tasks/cyberpunk/E8-moteur/1.8-les-demandes-d-effet.md#livree).

<a id="faits"></a>
## Les faits — `fact/`

Une réponse acceptée laisse un **fait** : le siège, le genre de la demande, l'option choisie (le genre de l'action et
ce qu'elle désigne) et l'identifiant de l'action. La partie se rejoue de son **origine et de ses faits** (`FactLog`),
chaque fait appliqué par un `FactApplier` à l'état qu'a laissé le précédent ; le hasard revient de la graine de
l'origine. Le fait ne porte ni ses conséquences ni les alternatives du siège : elles se relisent de l'état
([`Fact`](../../../../../native/cyberpunk/src/fact/answer.rs)).

<a id="le-hasard"></a>
## Le hasard — `chance/`

Le moteur ne tire son hasard que d'un port, `Chance` : **mélanger une liste** (7.6, 7.7.1, 7.9.3.2) et **tirer un
entier dans un intervalle** (7.5.1, et le jet d'un dé de Gig le jour où le palier B l'écrit, 6.3, 8.6.5.2). Deux
sources sont derrière, et une règle ne sait pas laquelle elle lit
([ADR 0665](../../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) :

| Source | Partie | Ce qu'elle rend |
|---|---|---|
| `chance/seeded.rs` | à graine | une fonction pure de `GameState.seed`, de la source du tirage et de son rang dans cette source : un générateur neuf par tirage, tiré de `sha256("{graine}:{source}:{rang}")` |
| `chance/declared.rs` | sans graine | ce que la déclaration dit à ce rang de cette source (`DrawList`) ; lève `UndeclaredDraw` sur un rang non déclaré, `RefusedDraw` sur un ordre qui n'est pas une permutation de son entrée, un entier hors de l'intervalle ou un tirage de l'autre genre |

<a id="les-sources"></a>
**Chaque tirage a sa source, et son rang dans cette source** (`chance::Source`,
[E14/0.1](../../../../../docs/tasks/cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md#livree)). `GameState.randomDraws` compte ceux de chacune :

| Source | Son nom dans l'amorce | Ce qu'elle tire |
|---|---|---|
| qui choisit | `chooser` | les deux d20 qui désignent le joueur qui choisit de jouer premier ou second, relancés à égalité (7.5.1, 7.5.2) |
| les cartes d'un siège | `deck0`, `deck1` | son deck (7.6.1), ses Legends (7.7.1), son mulligan (7.9.3.2), ses cartes mises sous son deck dans un ordre au hasard (11.15.1.3) |
| les dés | `dice` | la Roll In (8.6.5.2) et le dé relancé par un effet (6.2), les deux sièges dans l'ordre où ils lancent |

Sous une même graine, deux parties que des comportements différents jouent ont donc les mêmes decks mélangés et le même
k-ième jet : le même tirage, donc la même face pour un dé de même forme. Un tirage de plus d'une source ne déplace rien
dans une autre (`native/cyberpunk/tests/chance_by_source.rs`). Une valeur imposée remplace ce que rend une source, son
compteur avançant pareil : l'état garde sa forme.

<a id="ce-qui-est-impose"></a>
**Une campagne impose à une partie, à son origine, la main de chaque siège et qui joue premier** (`setup::Imposed`,
[E14/2.3](../../../../../docs/tasks/cyberpunk/E14-simulations/2.3-le-mulligan-et-le-premier-joueur-imposes.md#livree)), chacun ou aucun :

- **qui joue premier** : le siège voulu est désigné, son d20 valant 20 et celui de l'autre 1 (7.5.1), puis il répond `go_first` (7.5.2) ;
- **une main** : le siège répond `keep_hand` (7.9.2) ou `use_mulligan` (7.9.3), que son comportement l'ait choisi ou non.

La réponse imposée est jugée contre l'offre et laisse son fait comme une autre. L'imposition se donne à l'appel Rust
(`whole_game::play_counted`, `whole_game::play`) avec l'état d'origine ; elle n'entre pas dans l'état, et la seule route qui en prenne est [`campaign`](http.md#campaign), par ses variantes : rejouer une
partie imposée depuis son origine demande de la redire. Sur une même graine, les huit variantes ont les mêmes decks mélangés, les mêmes
dés, et un siège qui change sa main y reçoit toujours la même (`native/cyberpunk/tests/chance_by_source.rs`).

Un tirage se compose de l'état (`GameState::next_draw`) et se compte une fois fait (`GameState::drawn`). Un état relu ou rembobiné retrouve donc les
mêmes tirages ; un tirage dont l'état rendu est jeté n'a pas eu lieu. `chance/mod.rs` choisit la source une
fois, à la composition d'une partie : une graine tire d'elle-même, une partie sans graine de sa déclaration, et les
deux ensemble ou aucune sont refusés.

**Une déclaration dit un ordre par ses positions** (`chance/declared.rs`) : pour chaque place du nouvel ordre, dessus
d'abord, l'index dans la liste mélangée de ce qui y va. `chance/declared.rs` les écrit d'avance ; un ordre nommé par
cartes, ou réduit au dessus d'un deck, se résout contre la liste mélangée en implémentant `chance/declared.rs`
([son point d'extension](../../../../../native/cyberpunk/src/chance/declared.rs)), et la permutation reste vérifiée par
`chance/declared.rs`.

<a id="le-contrat-d-etat"></a>
## Le contrat d'état — `state/`, `Schema/GameStateSchema`

Ce qu'un snapshot porte est l'état que le moteur rend, tel quel, décrit clef par clef avec sa règle dans
[`state.md`](state.md). Sa version, `state::CURRENT` (1.17), s'écrit **à côté** du payload (`game_snapshots.schema_version`) ; la
relecture `state::read_value` refuse une version ou une valeur inconnue, et relit exactement un payload d'une version
précédente ([la relecture](state.md#version)). La forme est tenue par `Resources/Schema/GameState.schema.json`, que
`Schema/GameStateSchema` applique à chaque état rendu avant qu'il soit stocké
([la raison](../../Schema/GameStateSchema.php#couche)). Les versions du contrat
sont dans [`.agent/database.md`](../../.agent/database.md#versions).

<a id="le-contrat-http"></a>
**Le moteur répond par un contrat HTTP versionné**, onze routes de jeu — [le contenu de Cyberpunk](http.md), [la forme
commune](../../../../../native/core/CONTRACT.md).

<a id="ce-qui-le-tient"></a>
## Ce qui tient le moteur

| Le garde | Ce qu'il prouve |
|---|---|
| `make cyberpunk-game-measure-check` | les 900 mises en place et les 100 parties de référence, `measure.md` à l'octet ([le garde](#le-garde-rust)) |
| `make cyberpunk-rust-test` | les tests du crate : [les vecteurs figés](../../../../../native/cyberpunk/tests/README.md) — un pas, une offre, une vue, un journal, comparés à l'octet —, et ses contrats |
| <a id="les-cas-de-scenario"></a>`make cyberpunk-rust-scenarios-check` | 483 [cas de scénario](scenario.md), chacun un état, des gestes et ce que le moteur doit rendre |
| `make cyberpunk-rust-{state,fact,offer,pay,invariant}-check` | chaque état, fait, offre, paiement des 100 parties et des fixtures relu, rejoué et vérifié, sur le corpus que le moteur exporte |
| `make cyberpunk-rust-search-check` | sur le même corpus, [ce que la recherche lit](#ce-que-la-recherche-lit) ne dépend de rien que son siège ne voit pas |
| `make cyberpunk-rust-world-check` | sur le même corpus, [les mondes que la recherche tire](#les-mondes-tires) ne diffèrent de la partie que par ce qui est caché à son siège, et se jouent jusqu'au bout |
| `make cyberpunk-rust-decision-check` | sur un choix de chaque genre par partie du même corpus, [la décision de la recherche](#la-decision) est la même à la même graine, et quoi qu'il y ait de caché ; il en publie le temps |
| `make cyberpunk-rust-coverage-check`, `make cyberpunk-engine-coverage-check` | le verdict de chaque ligne et [le registre](#le-registre) |
| `tests/Api/` | une partie de session par les routes du Core, masquée pour chaque siège |

**Une règle changée volontairement** se voit à `measure.md`, réécrit par `make cyberpunk-game-measure ARGS=--write`, son diff
commité avec elle ; un vecteur ou un cas figé qu'elle contredit se corrige à la main, en le disant.
**Ce que la comparaison des deux moteurs a établi avant le retrait** : [les 1 620 parties](seeds.md), puis
[le gel](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.2-le-gel-la-derniere-reference-du-php.md#livree).

<a id="politiques"></a>
## Ce qui répond pour un siège CPU — `policy/`

La décision est découplée de la mécanique ([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
une politique lit une **vue**, l'offre de `request/` (la demande et la liste de ses actions légales), jamais
l'état — [`random`](#random) et [`mcts`](#mcts) exceptés —, et rend l'identifiant d'une de ces actions avec le nom de ce qui a répondu (`PolicyAnswer`). Elle choisit par
le **genre** de l'action, jamais par sa place dans la liste.

| Objet | Ce qu'il fait | Règles |
|---|---|---|
| `CpuBehaviour` | la liste fermée des comportements d'un siège CPU, `baseline`, le défaut, `random` et `mcts` ; `answer()` rend ce qu'un siège répond à une offre faite dans un état ; un nom inconnu lève `UnknownCpuBehaviour` | — |
| `SeatProfile` | le profil complet qu'un comportement désigne, une politique par genre de demande ([ADR 0087](../../../../../docs/adr/0087-un-behaviour-designe-un-profil-complet.md)) ; un genre sans politique lève `NoPolicyForRequest` avec son nom | — |
| `PolicyName` | les onze aveux nommés de `baseline`, un par genre de demande | — |
| `GivesAnswer` | l'aveu qui donne toujours la réponse de son nom : `go_first`, `keep_hand`, `end_react_step`, `apply_effect` | 7.5.2, 7.9.2, 9.12, 2.1.1 |
| `FirstDie` | le premier dé dans l'ordre des dés (le moins de faces d'abord, puis le siège du propriétaire) : `roll_smallest_gig`, `steal_first_gig` | 6.1.1, 8.6.5.1, 11.5.1.4.2 |
| `SellCallPlayActivateAttackPass` | `sell_call_play_activate_attack_pass`, la Main Phase dans l'ordre écrit : vendre, sinon appeler une Legend, sinon jouer une carte payable, sinon activer un effet, sinon attaquer (le Gig area d'abord), sinon passer | 8.10, 8.11.1, 11.14.2.1, 10.18, 9.3.2, 8.9 |
| `FirstServed` | la première action dans l'ordre que le moteur sert à une demande d'effet : `first_targets`, `first_option`, `first_arrived_effect` | 10.31.2, 10.31, 10.12 |
| `HighestNumber` | `highest_number`, le plus haut nombre offert, lu de sa désignation : « up to N » à N | 10.31.3 |
| `policy/ordered.rs` | ce que partagent les politiques à ordre : l'offre de leur demande, et le dernier départage par identifiant | — |
| `RandomLegalAction` | `random_legal_action`, la réponse de `random` à toute demande : une action légale tirée par la graine et l'état ([`random`](#random)) | — |
| `policy/searched.rs` | `mcts:{budget}`, la réponse de `mcts` à toute demande : l'action que la recherche a le plus essayée ([`mcts`](#mcts)) | — |
| `CpuSeats` | les comportements des deux sièges d'une partie et la recherche de ceux qui cherchent ; un `mcts` sans budget est refusé, un budget sans `mcts` aussi | — |
| `PolicyAnswer` | l'action choisie, ce qui a répondu — le nom d'une politique, `random_legal_action`, `mcts:{budget}`, ou `only_legal_action` — et les notes d'une recherche | — |

<a id="random"></a>
**`random` tire une action légale à toute demande**, chacune de même chance
([E12/2.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.3-le-comportement-qui-joue-au-hasard-en-php-et-en-rust.md#livree)) :
il bloque, réagit, refuse un effet et prend un mulligan, ce que `baseline` ne fait jamais. Il reçoit l'état, dont
il ne lit que la graine et l'empreinte ; son tirage est
[à lui](../../../../../native/cyberpunk/src/policy/random_legal_action.rs), jamais un de ceux de la partie, et rien ne s'ajoute à l'état. Une partie
sans graine le refuse. Il est offert avec `baseline` là où le plugin liste ses comportements, écran de création compris
([ADR 0105](../../../../../docs/adr/0105-le-comportement-du-cpu-se-choisit-a-la-creation.md)).

<a id="mcts"></a>
**`mcts` cherche à toute demande** ([E15/3.1](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.1-le-comportement-mcts.md#livree)) : l'action que [la recherche](#la-decision) a le plus essayée,
dans le budget qu'on lui donne, et ses comptes pour chacune.

- **Il ne lit que la vue de son siège et les deux listes.** Celles-ci se relisent de l'état ([`deck/of_state.rs`](../../../../../native/cyberpunk/src/deck/of_state.rs)) : l'identité d'une
  carte dit sa place dans sa liste, donc l'état ne porte rien de plus.
- **Sa graine change à chaque décision et vient de celle de la partie** : `sha256("search:{graine}:{ce que le siège lit}")`
  ([`policy/searched.rs`](../../../../../native/cyberpunk/src/policy/searched.rs)). La même graine de partie rend la même partie, recherche comprise ; aucune source de la partie n'avance.
- **Il n'a pas de budget par défaut** : la requête le porte ([`search`](http.md#search)), et sans lui il est refusé
  ([ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md)). D'où il vient est dans [les réglages de la machine](native-config.md#sans-budget).
- Une partie sans graine le refuse, comme `random`.

**`baseline` commence, garde sa main, puis joue la première action légale dans un ordre écrit dans chaque politique**
([ADR 0663](../../../../../docs/adr/0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md),
[ADR 0693](../../../../../docs/adr/0693-baseline-joue-la-premiere-action-legale-dans-un-ordre-ecrit.md)) : aucun
seuil, aucun nombre, aucune lecture de la main. « Premier » ne dépend jamais de la place d'une action dans l'offre :
une carte, une Unit ou un porteur se rangent par l'ordre des octets de leur identité, un dé par son nombre de faces.
**`baseline` appelle une Legend et active un effet**
([ADR 0699](../../../../../docs/adr/0699-baseline-appelle-une-legend-et-active-un-effet.md)), **applique tout effet
facultatif et prend le premier choix servi**
([ADR 0698](../../../../../docs/adr/0698-baseline-applique-tout-effet-facultatif-et-prend-le-premier-choix.md)) ; une
demande d'effet est la seule où la place dans l'offre est l'ordre ([`FirstServed`](../../../../../native/cyberpunk/src/policy/first_served.rs)).
**`baseline` ne prend aucune action d'un mot-clef** : son ordre de la phase principale n'a pas de pas pour `go_solo`, et
il clôt toute React Step (`end_react_step`), donc il ne bloque ni ne réagit par un `{Quick}` ; `{Adrenaline}` et les
`{Quick}` joués ou activés en phase principale s'exercent seuls ([les mots-clefs](#les-mots-clefs)).
**Son tour se termine** : chaque action de la Main Phase avant `pass_turn` consomme
ce qu'elle ne rend pas — la vente du tour, l'appel du tour, une carte qui quitte la main ou le Legends area, une Unit
ready dépensée par son attaque, la carte dépensée par le `{Spend}` de chaque ligne activée exécutée
([`SellCallPlayActivateAttackPass`](../../../../../native/cyberpunk/src/policy/sell_call_play_activate_attack_pass.rs)). **Une offre d'une seule action n'est pas une décision** : la
réponse dit `only_legal_action` et la politique n'est pas consultée — après qu'elle a été trouvée, de sorte qu'un
profil incomplet se dit dès la première demande ([`SeatProfile`](../../../../../native/cyberpunk/src/policy/profile.rs)).

<a id="la-boucle"></a>
## La boucle — `referee/`

Toute règle passe par la même boucle ([`Referee`](../../../../../native/cyberpunk/src/referee/mod.rs)) :

1. **des pas imposés jusqu'au repos** — `advance()` en prend un, ceux de la mise en place puis ceux du tour
   ([le tour](#le-tour)), `settle()` les prend tous ; un état est **au repos** quand une demande est ouverte ou que la
   partie est finie ;
2. **une réponse** — un siège répond par l'identifiant d'une action ; `answer()` la juge par `Offer::judge()`.
   Refusée, l'état revient **inchangé** avec la règle et la raison (sans demande ouverte : `7.4` pendant la mise en
   place, `8.1` après). Acceptée, elle devient un `Fact`, dont la conséquence est appliquée ;
3. **des pas imposés** de nouveau, jusqu'à la demande suivante.

`Referee` est aussi le `FactApplier` du rejeu : `apply()` règle l'état, juge le fait contre l'offre (un fait qui n'y est
pas **lève**), l'applique et règle de nouveau. Jouer et rejouer traversent le même code, donc `FactLog::replay()` rend
l'état au repos après le dernier fait, à l'octet ; sur aucun fait, il rend l'origine, qui n'est pas au repos.
Le hasard est composé une fois, `Referee::for($origin, $declared, $cards)` par `chance/mod.rs` ; le lecteur
des caractéristiques sert l'offre des demandes qui lisent les cartes (`Referee::offer()`).
**Toute réponse légale se joue** ([ce qui se joue](../../../../../native/cyberpunk/src/referee/mod.rs)) : une demande
ouverte est une demande qu'un siège CPU reçoit. **La partie finie** (`GameState.result`, 1.13, 1.17), `advance()` ne
prend plus aucun pas et rien n'est demandé ; **la concession** (1.16) n'est pas une réponse mais un acte à tout moment,
[`Concession`](../../../../../native/cyberpunk/src/referee/concession.rs).

<a id="la-mise-en-place"></a>
## La mise en place — `setup/`

De l'état d'origine (les pièces déjà posées, [ADR 0669](../../../../../docs/adr/0669-le-snapshot-0-d-une-partie-cyberpunk-a-ses-pieces-deja-posees.md))
au début du premier tour du premier joueur, **avant** toute action de sa Start Phase. Deux demandes seulement, sans
coupe de l'adversaire ([ADR 0671](../../../../../docs/adr/0671-la-mise-en-place-cyberpunk-ne-propose-pas-la-coupe-de-l-adversaire.md)) :
`first_or_second` au siège tiré, puis `mulligan` au premier joueur, puis au second.

| Pas imposé (`SetupStep`) | Règles | Ce qu'il fait | Ce qu'il rend que l'état ne garde pas |
|---|---|---|---|
| `roll_for_chooser` | 7.5.1 | **un** lancer : un d20 au siège 0, un au siège 1 ; le plus haut reçoit `first_or_second`, une égalité ne demande rien et le pas suivant relance ([ADR 0670](../../../../../docs/adr/0670-le-joueur-qui-choisit-se-tire-a-deux-d20-avec-relance-sur-egalite.md)) | `rolls`, `chooser` (`null` sur égalité) |
| `shuffle_and_draw` | 7.6.1, 7.7.1, 7.9.1 | les deux decks, puis les deux jeux de Legends mélangés ; six cartes du dessus, siège 0 puis siège 1 ; `mulligan` au premier joueur | — |
| `mulligan_redraw` | 7.9.3.2, 7.9.3.3 | le deck du siège dont la main est revenue, mélangé ; six cartes ; `mulligan` au second si c'était le premier | — |
| `spend_legends` | 7.7.4 | les deux mains gardées, le premier joueur dépense ses deux Legends de gauche ([ADR 0674](../../../../../docs/adr/0674-le-premier-joueur-depense-ses-deux-legends-apres-les-mulligans.md)) | — |
| `begin_first_turn` | 8.2.1 | tour 1, le premier joueur actif, phase `start`, aucune de ses actions prise | — |

Chaque pas rend un `StepTaken` : son nom, ses règles, le siège concerné, l'état laissé, ce qu'il a montré et les rangs
des tirages qu'il a pris. **Le grain est le plus fin auquel l'état seul nomme le pas suivant**
([`SetupStep`](../../../../../native/cyberpunk/src/setup/steps.rs)) — un snapshot par pas se reprend sans rien d'autre : un mélange
ne se voit pas, il partage donc son pas avec la main de départ, qui se voit ; la dépense de 7.7.4 vient après le
dernier mulligan, dans son pas, et ses Legends disent si elle est faite. Les réponses
([`setup/answers.rs`](../../../../../native/cyberpunk/src/setup/answers.rs)) : `go_first`/`go_second` posent le premier joueur ;
`keep_hand` du premier joueur interroge le second ; `use_mulligan` remet la main entière **sur** le deck, dans son
ordre, et c'est cette main revenue qui désigne au pas `mulligan_redraw` le siège à servir. **Ni le siège tiré ni un
marqueur de mulligan ne sont dans l'état** : la suite des demandes les porte.

**Ce que 7.7.4 dit du premier tour se lit de l'état** : le tour `1` est toujours celui de `firstPlayer`, et ses deux
Legends de gauche y sont `spent` — la Start Phase du tour `1` (8.6.3) ne les redresse pas.

<a id="le-tour"></a>
## Le tour — `turn/`

Un tour se joue dans la même boucle que la mise en place : `turn/` prend le pas imposé suivant dès que la
mise en place n'en a plus, et `referee/mod.rs` applique les réponses du tour ([l'accueil](../../../../../native/cyberpunk/src/turn/mod.rs)).
**L'état seul nomme le pas suivant** : `phaseStep`, le dernier pas pris dans la phase, et la demande ouverte. Un pas
imposé est un `StepTaken` dont le nom est un `ImposedStep` — `SetupStep` ou `TurnStep` —, un pas par
chose que l'écran anime (`cp-anim-kit.html`, B2).

| Pas imposé (`TurnStep`) | Règles | Ce qu'il fait | Ce qu'il rend |
|---|---|---|---|
| `check_seven_gigs` | 1.11.1, 8.6.1, 1.10, 1.10.1 | le compte des tours commencés Fixers vides ; sept Gigs ou plus au Gig area du joueur du tour : il gagne, rien d'autre de la phase | `gigs` |
| `start_of_turn_effects` | 8.6.2 | les effets « until your next turn » finis (8.6.2.1), puis les lignes « At the start of your turn » du joueur du tour en attente (8.6.2.2) | `expired`, `pending`, `skipped` |
| `ready` | 8.6.3, 7.7.4 | les cartes spent du Legends area, du field et de l'Eddies area du joueur du tour redressées — le Legends area excepté au tour 1 | `readied` |
| `draw` | 8.6.4, 8.6.4.1, 1.14 | la carte du dessus en main ; un deck vide perd ; un Gig au Fixer, la demande `roll_in` | `drawn` |
| `open_main_phase` | 8.8 | la phase `main`, la demande `main_phase` au joueur du tour | — |

**Le « roll in » est une réponse** (`roll_gig:…`, 8.6.5.1) dont la conséquence lance le dé et le pose
(`RollIn`, 8.6.5.2, 8.6.5.3) : une action pour la règle, un geste pour l'écran (« Lancer le d10 »), et l'état n'a
jamais de dé choisi et pas encore lancé. Le jet est le seul tirage de la phase, `between(1, faces)`
([ADR 0688](../../../../../docs/adr/0688-les-jets-de-des-cyberpunk-se-tirent-de-la-graine-de-la-partie.md)) ; une
partie déclarée le déclare par siège dans `gigs` ([le jet](../../../../../native/cyberpunk/src/chance/declared.rs)). Un Fixer
vide ne lance rien. Le tour 1 est une Start Phase entière
([ADR 0691](../../../../../docs/adr/0691-le-premier-joueur-fait-sa-start-phase-entiere-au-tour-1.md)).

<a id="la-phase-principale"></a>
**La phase principale joue six réponses** ([ce qui se joue](../../../../../native/cyberpunk/src/referee/mod.rs)), la
demande `main_phase` restant ouverte après chacune, son offre relue :

| Réponse | Règles | Ce qu'elle fait | Ce que son pas rend |
|---|---|---|---|
| `sell_for_turn:carte` | 8.11, 11.12 | la carte de la main entre dans l'Eddies area **ready et face visible**, `soldThisTurn` la retient ; elle paie dès ce tour ([ADR 0667](../../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md), [ADR 0689](../../../../../docs/adr/0689-une-carte-vendue-paie-des-le-tour-de-sa-vente.md)) | `sold` |
| `call_legend:legend` | 8.12, 11.14 | 1 €$ payé, puis la Legend retournée dans l'orientation qu'elle a après le paiement — dépensée si elle a payé son propre appel ([ADR 0695](../../../../../docs/adr/0695-une-legend-appelee-peut-payer-son-propre-appel.md)) ; `calledThisTurn` la retient | `paid`, `called`, `skipped` |
| `play_unit:carte` | 4.6, 4.7, 11.7 | révélée, payée, dernière du field, ready, avec Lag | `paid`, `played`, `skipped` |
| `play_gear:gear,porteur` | 4.10, 11.9.1 | révélé, payé, dernier de la zone de son porteur, sans orientation, `equippedTo` le porteur ; sa Power est celle du porteur (11.9.5, `CurrentPower`) | `paid`, `played`, `skipped` |
| `play_program:carte` | 4.14 | révélé, payé, puis sur le dessus du trash | `paid`, `played`, `skipped` |
| `play_legend:legend` | 4.5, 5.7.5 | **face visible seulement** ([ADR 0694](../../../../../docs/adr/0694-une-legend-ne-se-joue-sur-le-field-que-face-visible.md)), payée sans elle-même, dernière du field avec Lag, dans l'orientation qu'elle avait (4.5.1, FAQ A24), ses Gears la suivant (4.12) | `paid`, `played`, `skipped` |

**Payer est un geste commun** ([`pay/spend.rs`](../../../../../native/cyberpunk/src/pay/spend.rs)) : autant de cartes que le coût, prises
dans l'ordre de [`Payment::payers()`](../../../../../native/cyberpunk/src/pay/payment.rs) — les Eddies ready dans l'ordre de leur
zone, puis les Legends ready qui paient, de gauche à droite (une Legend face visible sans Sell Tag ne paie pas,
5.7.2.2) —, tout ou rien (11.1.2) ; il paie l'appel et chaque carte jouée ([jouer une carte](../../../../../native/cyberpunk/src/turn/play.rs)).

**Un effet sauté se dit dans le pas** ([`SkippedEffect`](../../../../../native/cyberpunk/src/turn/skipped.rs)) : la
carte (identité et carte du corpus) et son genre (`SkippedGenre`, avec sa règle) : ce que le geste aurait résolu, et
rien d'autre — le `{CALL}` d'une Legend appelée (11.14.1.4), le `{PLAY}` d'une carte jouée (11.24.1) que le moteur
n'exécute pas ([les effets](#les-effets)), le texte d'un
Program (4.14), le texte du bas d'un Gear équipé (11.9.4) ([les genres](../../../../../native/cyberpunk/src/turn/skipped.rs),
[ADR 0692](../../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md)).
Rien n'en est stocké : la réponse rejouée depuis l'état d'avant le redonne.

<a id="l-attaque"></a>
**L'attaque se joue de bout en bout** (`9`, kit B6, B7, B8) : la réponse `attack:attaquant,cible` dépense l'attaquant et
pose `attack` à son étape `declare`, la demande `main_phase` fermée ; puis des pas imposés
([`AttackSteps`](../../../../../native/cyberpunk/src/turn/attack.rs)) et des réponses ([`turn/attack.rs`](../../../../../native/cyberpunk/src/turn/attack.rs))
alternent jusqu'à ce que la phase principale reprenne (`9.24`) :

| Pas ou réponse | Règles | Ce qu'il fait | Ce que son pas rend |
|---|---|---|---|
| `attack:…` (réponse) | 9.3, 9.4 | l'attaquant dépensé, `attack` posée | `attack`, `skipped` |
| `open_react_step` | 9.6, 9.7 | la demande `react` au défenseur, **à chaque attaque** | — |
| `react_call_legend:…`, `end_react_step` (réponses) | 9.8, 11.14.2.2, 9.12, 9.14 | appeler une Legend, la demande restant ouverte ; clore : l'étape `fight` ou `steal` | `paid`, `called`, `skipped` ; `next` |
| `block:unit` (réponse) | 9.9, 9.9.1, 11.28 | l'Unit dépensée devient la cible, la demande restant ouverte ; ce que `spend` et « *uses {Blocker}* » rendent en attente se résout d'abord, puis `resume_react_step` | `blocked`, `skipped`, `pending` |
| `react_play_program:…`, `react_activate:…` (réponses) | 9.10, 9.10.1, 11.30 | un `{Quick}` joué ou activé comme en phase principale, puis `resume_react_step` | ceux de `play_program`, `activate` |
| `fight` | 9.16, 11.4, 11.6, 9.24 | les Power courantes comparées ; le vaincu au trash de son propriétaire avec ses Gears, une Legend retirée du jeu (4.4.1) ; une Power 0 ne vainc pas (11.4.2.3.2) ; l'attaque finie | `revealed` : `powers`, `losers`, `defeated` ; `skipped` |
| `open_steal_step` | 9.20, 9.20.1 | ⌊P / 10⌋ + 1 dés au plus ce que le Gig area tient, la demande `steal` à l'attaquant ; sauté quand il n'y a rien à choisir | `revealed` : `power`, `steals`, `toChoose` |
| `steal_gig:…` (réponse) | 11.5.1.4.2 | un dé choisi, aucun ne bouge ; la demande reste ouverte tant qu'il en reste à choisir | `chosen` |
| `steal` | 11.5.1.6, 9.24, 1.11, 1.13 | les dés choisis déplacés ensemble, valeur et propriétaire gardés ; en overtime, sept Gigs gagnent là ; l'attaque finie | `revealed.stolen`, `skipped` |

Les effets qu'une attaque atteint sont sautés et nommés, lus sur la pièce et sur ses Gears (11.9.4) : `{ATTACK}`,
« *this Unit wins / loses a fight* », `{DEFEATED}`, « *this Unit steals* » ([les genres](../../../../../native/cyberpunk/src/turn/skipped.rs)).

<a id="la-fin-du-tour"></a>
**Passer et la fin du tour** (8.9, 8.16 → 8.18, kit B10) : la réponse `pass_turn` ferme la phase principale et ouvre la
phase `end`, puis des pas imposés ([`turn/end.rs`](../../../../../native/cyberpunk/src/turn/end.rs)), chacun
retenu par `phaseStep` :

| Pas imposé | Règles | Ce qu'il fait | Ce que son pas rend |
|---|---|---|---|
| `end_of_turn_triggers` | 8.16, 8.16.1 | pris seulement quand un déclencheur est dû : les déclencheurs créés et les lignes « At the end of your turn » du joueur du tour, en attente ensemble | `fired`, `pending`, `skipped` |
| `end_of_turn_effects` | 8.16, 8.16.2 | les effets « this turn » finis, les déclencheurs créés expirés | `expired`, `lapsed` |
| `lose_lag` | 11.3.2 | toutes les Units des **deux** fields perdent le Lag | `unlagged` |
| `reset_turn_actions` | 8.11.1, 11.12.1.1, 11.14.2 | la carte vendue ce tour retournée face cachée ([ADR 0667](../../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md)), puis `soldThisTurn` et `calledThisTurn` des **deux** sièges à `null` | `flipped` |
| `begin_overtime` | 8.17, 1.11.1, 1.11.2 | seulement quand deux tours de suite ont commencé Fixers vides et que l'overtime n'a pas commencé ; sept Gigs déjà là gagnent | `revealed.gigs` |
| `begin_turn` | 8.18 | le tour suivant, au Rival, dans sa Start Phase sans pas pris | — |

<a id="la-fin-de-partie"></a>
**La fin de partie est instantanée** (1.13, 1.17, kit B14) : sept Gigs au début du tour (`check_seven_gigs`), un deck
vide (`draw`), sept Gigs en overtime (`steal`, `begin_overtime`) ou la concession (1.16) écrivent `result` — le
vainqueur, `null` pour une égalité (1.13.1, 1.17.1), et la cause —, ferment la demande ouverte, et plus aucun pas ne se
prend ; le pas qui finit la partie sert `ended`.

<a id="l-ordre-des-tirages"></a>
**L'ordre des tirages fixe leurs rangs**, et une partie déclarée le suit
([`SetupSteps`](../../../../../native/cyberpunk/src/setup/steps.rs)) :

1. par lancer, `between(1, 20)` pour le siège 0, puis pour le siège 1 — autant de lancers que d'égalités plus un ;
2. `shuffle()` du deck du siège 0, du deck du siège 1, des Legends du siège 0, des Legends du siège 1 ;
3. pour chaque mulligan utilisé, le premier joueur d'abord, `shuffle()` du deck de ce siège, la main revenue en tête
   de la liste mélangée.

Une mise en place sans égalité ni mulligan prend six tirages ; chaque égalité en ajoute deux, chaque mulligan un.

<a id="la-partie-declaree"></a>
## La partie déclarée — `setup/declaration.rs`

Une partie **écrite pour atteindre une position** ([ADR 0665](../../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) :
une origine sans graine et une **déclaration** (`Declaration`) qui dit tout ce que le hasard et les sièges auraient
décidé. Elle se lit d'un tableau et s'y réécrit à l'octet :

```json
{
  "rolls":     [[11, 11], [4, 15]],
  "decks":     [["corpo-security", "corpo-security", "sandevistan"], []],
  "legends":   [["padre-man-of-the-cross", "s0-l2"], []],
  "mulligans": [["maxtac-av", "take-control"], []],
  "answers":   [["use_mulligan"], ["go_second", "keep_hand"]]
}
```

Chaque clef par siège est une liste de deux entrées, le siège 0 puis le siège 1 ; seule `rolls` est obligatoire.

| Clef | Ce qu'elle fixe | Règles |
|---|---|---|
| `rolls` | les **valeurs** des deux d20 de chaque lancer, `[siège 0, siège 1]`, relances comprises : tout lancer sauf le dernier est une égalité, le dernier n'en est pas une | 7.5.1, [ADR 0670](../../../../../docs/adr/0670-le-joueur-qui-choisit-se-tire-a-deux-d20-avec-relance-sur-egalite.md) |
| `decks`, `legends` | l'ordre du main deck et des Legends d'un siège après leur mélange, dessus d'abord | 7.6.1, 7.7.1 |
| `mulligans` | l'ordre du main deck d'un siège après son mulligan, la main revenue comprise | 7.9.3.2 |
| `answers` | les identifiants d'action que chaque siège donne, dans l'ordre où il est interrogé — le CPU compris, toute demande du tour aussi (`roll_in`, `main_phase`, `react`, `steal`) | 7.5.2, 7.9.2, 8.8 |
| `gigs` | la valeur que montre chaque roll in d'un siège, dans l'ordre où il lance ses dés | 8.6.5.2, [ADR 0688](../../../../../docs/adr/0688-les-jets-de-des-cyberpunk-se-tirent-de-la-graine-de-la-partie.md) |

**Un ordre nomme des cartes** : une identité de l'origine (`s0-m12`, `s1-l2`), ou la clef d'une carte (son slug), qui
prend le premier exemplaire de la liste qu'aucune entrée du même ordre n'a nommé. **Il peut ne fixer que le dessus** :
le reste suit l'ordre de la liste, et une liste vide est l'ordre de la liste. On déclare les valeurs des d20 et non le
siège qui choisit : le moteur les tire, le pas les montre, et une égalité fait partie de la position.

**Une déclaration nomme ce qu'elle fixe, jamais un rang.** `setup/declaration.rs` la traduit pour `chance/declared.rs` :
les lancers d'abord (deux rangs chacun), puis quatre mélanges et jusqu'à deux mulligans, chacun **reconnu par ses
cartes** ([`PileOrder`](../../../../../native/cyberpunk/src/setup/declaration.rs)) — l'ordre des sièges entre eux n'est lu
nulle part, et le changer ne casse aucune déclaration écrite.

**`setup/declaration.rs::of()`** juge la déclaration contre les decks
([`setup/declaration.rs`](../../../../../native/cyberpunk/src/setup/declaration.rs)) et compose le `Referee` sur ses tirages ; une
déclaration incohérente lève `DeclarationRefused` avec sa clef et sa raison (une clef inconnue, un lancer impossible,
une carte que la liste n'a pas, plus d'exemplaires que la liste n'en tient, une carte nommée deux fois, une origine à
graine). **`start()`** joue de l'origine, **`play($log, $snapshot)`** reprend d'un point : pas imposés, réponse
déclarée du siège interrogé jugée par `Referee::answer()` comme celle d'un humain, fait — jusqu'à `Reached` (une phase
principale sans réponse déclarée, ou la partie finie), `Waiting` (un siège interrogé n'a plus de réponse déclarée : la
position) ou `Refused` (la règle a refusé une réponse, l'état inchangé, sa règle et sa raison dans
`DeclaredPlay::$refused`).

<a id="jusqu-au-point"></a>
**Une partie déclarée se suit jusqu'à un point par les routes** : `advance` et `answer`, un appel par rang, jusqu'à l'état voulu
([`CyberpunkRustDeclaredGame`](../../Service/GameSetup/CyberpunkRustDeclaredGame.php#reprise-au-point)), les réponses déclarées au-delà laissées. Le
point n'entre pas dans la déclaration.

**Les deux compteurs d'une reprise** : le rang du prochain tirage de chaque source est dans `GameState.randomDraws` ; celui de la prochaine
réponse d'un siège est le nombre de ses faits dans le `FactLog` ([`DeclaredAnswers`](../../../../../native/cyberpunk/src/routes/decide.rs)).
Les réponses déclarées se branchent **à côté** du `Referee` : `policy/` n'en sait rien, et un appelant écrit
`DeclaredAnswers::DECIDED_BY` (`declared`) là où il écrirait le nom d'une politique.

<a id="creer-une-partie"></a>
## Créer une partie — `Service/GameSetup/`

`CyberpunkSessionSetup` implémente `GameSessionSetupInterface` du Core : `POST /api/sessions` sur deux decks Cyberpunk
ouvre une `GameSession` (mode `duel`, statut `setup`), ses deux sièges et le snapshot 0, sa version
`state::CURRENT` écrite dans `schema_version` et sa colonne `phase` à `setup`. Il sert `CyberpunkCpuBehaviour` comme
liste des comportements, `baseline` en défaut.

- **Le snapshot 0 est `setup/origin.rs::of()`** ([ADR 0669](../../../../../docs/adr/0669-le-snapshot-0-d-une-partie-cyberpunk-a-ses-pieces-deja-posees.md)) :
  rien n'y est tiré ni mélangé, la graine du Core seule y est recopiée. Il est confronté au schéma courant et aux
  invariants avant d'être écrit ; une violation est un défaut du moteur et lève, jamais un refus. `meta.setup.next`
  dit `7.5.1`, le premier pas que `advance` écrira.
- **Un deck en base se lit par le moteur lui-même** : `CyberpunkDeckText` le réécrit en liste (ses lignes dans l'ordre
  de leurs identifiants, le main deck sous un seul titre) et `deck/list.rs` la lit, tenue à 7.3 — une seule lecture
  d'un deck pour le moteur ([la raison](../../Service/GameSetup/CyberpunkDeckText.php#le-pont)).
- **Trois refus, en `422`** ([les refus](../../Service/GameSetup/CyberpunkSessionSetup.php#les-refus)) : un deck refusé,
  chaque faute avec sa règle, son code et ses lignes de la liste réécrite ; un comportement hors de `CyberpunkCpuBehaviour` ;
  [`mcts` sans budget](native-config.md#sans-budget).
  Qui tient quel siège n'est pas refusé : le Core permet un humain au plus, à l'une ou l'autre place.

<a id="cyberpunk-game-init"></a>
## Démarrer une partie en ligne de commande — `cyberpunk:game:init`

`Command/CyberpunkInitGameCommand` démarre une partie sur deux decks importés, nommés par `--deck1` et `--deck2`, par
le même service que `POST /api/sessions` (`GameSessionService::start()`), et imprime la session, ses sièges et le
résumé du snapshot 0 ; elle n'avance pas la partie.

- **Les sièges** ([la raison](../../Command/CyberpunkInitGameCommand.php#les-sieges)) : `--seat1`, `--seat2` valent
  `human`, `cpu` ou `cpu:COMPORTEMENT` ; un siège omis est `cpu`, et le défaut du plugin (`baseline`) est appliqué par
  la commande, comme le contrôleur le fait pour la route. Un comportement hors de la liste et un second humain sont
  refusés avec la même raison que la route, code de sortie non nul.
- **`--dry-run`** ([la raison](../../Command/CyberpunkInitGameCommand.php#le-dry-run)) joue le même service dans une
  transaction annulée : mêmes refus, même snapshot 0, aucune ligne gardée ; l'état est imprimé, ou écrit par
  `--output`.
- **Un deck inconnu** sort non nul avec les noms des decks importés ; **un deck refusé** avec ses fautes, leur règle et
  leurs lignes ([les refus](../../Service/GameSetup/CyberpunkSessionSetup.php#les-refus)).

<a id="jouer-une-partie"></a>
## Avancer et répondre — `Service/GameSetup/`

`CyberpunkSessionPlay` implémente `GameSessionPlayInterface` du Core et `CyberpunkSessionLifecycle`
`GameSessionLifecycleInterface` : la mise en place et la Start Phase se jouent par `POST /api/sessions/{id}/advance`
et `…/action`, puis le tour entier — vendre, appeler une Legend, jouer ses cartes, attaquer, passer — jusqu'à la fin de
la partie. C'est l'arbitre de l'ADR 0065 : il pose la question à la politique du siège et transmet sa
réponse au moteur pur, sans rien décider.

- **`advance()` prend UN pas par appel** ([`CyberpunkRustAdvance`](../../Service/GameSetup/CyberpunkRustAdvance.php#un-pas)) :
  un pas imposé (`Referee::advance()`) écrit un snapshot et **aucune** ligne `session_decisions` ; une demande ouverte
  à un siège CPU reçoit ce que la route `decide` rend, jugée par
  `Referee::answer()` — un fait, un snapshot, une ligne (`controller: cpu`, `decided_by` `go_first`, `keep_hand`,
  `roll_smallest_gig`, `sell_call_play_activate_attack_pass`, `end_react_step`, `steal_first_gig`, une politique des
  effets, `only_legal_action`, ou `mcts:50` avec une note par action offerte dans
  [`detail.scores`](../../Service/GameSetup/CyberpunkRustDecisionRow.php#forme)) — un siège
  CPU joue ainsi son tour, une réponse par appel, `pass_turn` en dernier ; une demande à un humain, ou la partie
  finie, ne fait rien.
- **`apply()` est la réponse d'un humain** ([`CyberpunkRustAnswer`](../../Service/GameSetup/CyberpunkRustAnswer.php#une-reponse)) :
  acceptée, un fait, un snapshot, une ligne ; refusée, une ligne `refused` au rang d'où elle a été tentée, le message
  du moteur mot pour mot et son code (`CyberpunkRefusal`), **aucun** snapshot, puis un `422` ; toute action offerte
  se joue. La partie finie, toute réponse est refusée `game_over`, la règle de sa fin citée ; l'identifiant peut
  nommer une carte par la place sous laquelle l'offre l'a servie, relue en identité avant d'être jugée.
- **Chaque requête repart du dernier snapshot** relu par `GameStateVersion::read()`
  ([reprendre](../../Service/GameSetup/CyberpunkSessionState.php#reprendre)). La colonne `phase` vaut `setup`
  jusqu'au tour 1 ; le snapshot qui commence le tour 1 franchit `begin_play`, le statut passe de `setup` à
  `in_progress` ; ensuite elle vaut la phase de l'état. Le snapshot dont l'état porte `result` franchit `conclude` :
  le statut `finished`, `winner_index` le siège vainqueur, `null` pour une égalité.
- **Ce que l'état ne garde pas se redérive, il ne se stocke pas** ([`step/mod.rs`](../../../../../native/cyberpunk/src/step/mod.rs)) :
  le `detail` d'un pas rendu par `/advance` (les deux d20, le siège qui choisit, les rangs des tirages, les tas
  mélangés dans l'ordre, les Legends dépensées, les cartes piochées, la main rendue d'un mulligan —
  [la forme](../../../../../native/cyberpunk/src/step/view.rs)) est aussi le `projection.step` de
  `GET /state?sequence=N`, recalculé en reprenant le pas du rang précédent.
- **Les faits se relisent de `session_decisions`** ([la ligne vivante](../../Service/GameSetup/CyberpunkRustDeclarations.php#la-ligne-vivante)) :
  chaque ligne acceptée porte `detail.fact` ; seules comptent celles de la lignée du dernier snapshot, un rang
  recopié par `/rollback` renvoyant au rang qu'il copie.
- **`project()` masque par siège** ([la projection](#la-projection-par-siege)) : l'état que ce siège voit, la
  demande ouverte, l'offre s'il est le siège interrogé, le pas du rang lu et le plateau dérivé (`board`).
- **Un siège humain concède à tout moment** ([`CyberpunkSessionConcede`](../../Service/GameSetup/CyberpunkSessionConcede.php#concession),
  `GameSessionConcedeInterface`, `POST /api/sessions/{id}/concede`, ADR 0425) : l'acte du moteur pur
  (`Concession`, `1.16`), un snapshot, une ligne `concede` sans fait, la session conclue, l'adversaire vainqueur.
  **La concession n'est pas un fait** : la suite des faits laisse sa ligne de côté et le pas de son rang se redérive en
  reprenant l'acte (`kind: concession`). Refusée `game_over` sur une partie finie, `game_not_started` (`8.2.1`) pendant
  la mise en place : le Core ne conclut qu'une session en cours.
- **Une session sans graine joue sa déclaration** ([le branchement](../../Service/GameSetup/CyberpunkRustDeclarations.php#le-branchement)) :
  son hasard par `setup/declaration.rs::of()`, ses sièges CPU par `DeclaredAnswers` (`decided_by` `declared`), la déclaration
  lue de sa ligne `cyberpunk_declaration` ([les parties de fixture](#les-parties-de-fixture)). Une session sans graine
  ni ligne est refusée (`undeclared`).

<a id="le-reglage-des-sessions"></a>
## Une session joue sur le service `engine`

Le service `engine` doit être levé pour jouer : `make start` le lève, et l'écran d'une partie
[dit sa panne](../../../../../public/js/session-cyberpunk/board-unreached.js) avec « Reprendre ».

- **Une partie se crée, avance et répond par le service** ([`CyberpunkRustEngine`](../../Service/GameSetup/CyberpunkRustEngine.php#valide)) :
  `origin`, `advance`, `legal-actions`, `decide`, `answer`, et `view` pour relire l'action d'un humain. L'état rendu est
  tenu à son schéma, puis stocké.
- **Elle se lit et se concède aussi par le service** ([`CyberpunkRustProjection`](../../Service/GameSetup/CyberpunkRustProjection.php#qui-ecrit-quoi)) : `view`,
  `step`, `journal`, `concede` ; PHP y ajoute les noms, les textes et les clefs de la session. Une ligne du journal et un pas imposé ne se
  demandent qu'une fois, par [fenêtre](../../Service/GameSetup/CyberpunkRustJournalWindow.php#une-fenetre), puis se gardent
  un jour dans le cache de l'application, sous
  [la version du contenu](../../Service/GameSetup/CyberpunkRustJournalWindow.php#la-version-du-contenu) que le service
  déclare.
- **Une partie sans graine aussi** : sa déclaration entière accompagne `origin`, `advance`, `answer` et
  `decide`, ce dernier avec le nombre de réponses que le siège a données, et `step` et `journal` pour rejouer un tirage ;
  `legal-actions`, `view` et `concede`, qui ne tirent rien, ne la reçoivent pas. Une déclaration qui ne donne pas le
  tirage est refusée `undeclared`, une réponse déclarée hors de l'offre `declaration_refused`.
- **Les textes sont écrits par PHP** ([ce qu'ils lisent](http.md#textes)) : la phrase lisible d'un refus
  demande une `view` de plus, sur un refus seulement.
- **Tout ce qui décide est demandé avant la première écriture** : un service arrêté, muet dix secondes ou hors contrat rend `503`
  `ENGINE_UNAVAILABLE`, une garde du moteur (`invalid_state`, `unserved_form`),
  un `500` ou un état hors schéma `502` `ENGINE_FAILED`, et la
  partie reste où elle était ([les deux pannes](../../../../Api/NativeEngineErrors.php#deux-pannes)). Une panne de la seule
  lecture d'un rang déjà écrit rend la même erreur ; le rang est gardé et `/state` le sert ensuite.

<a id="les-parties-de-fixture"></a>
## Les parties déclarées en base et les parties de fixture — `Service/GameSetup/`

Une partie déclarée en base est une session sans graine et **sa déclaration écrite à côté**, une ligne de la table du
plugin `cyberpunk_declaration` ([la ligne](../../Entity/CyberpunkDeclarationRow.php#la-ligne)) que
`CyberpunkRustDeclarations` relit dans tout environnement. Une partie de fixture est une telle partie enregistrée
dans le dépôt (`tests/js/e2e/fixtures/{slug}.json`) avec ses points nommés, par le contrat
`E2eFixtureGameInterface` du Core et ses deux commandes ([ADR 0665](../../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)).

- **`CyberpunkDeclaredGames::start()` crée une partie déclarée, en `test` seulement** ([la porte](../../Service/GameSetup/CyberpunkDeclaredGames.php#test-seul)) :
  la session de `CyberpunkSessionSetup` sans graine, la déclaration jugée contre l'origine puis écrite entière, dans la même
  transaction. `make e2e-fixtures SLUG=…` (`app:e2e:fixture:record`, sous `APP_ENV=test`) la joue par les services
  des routes et enregistre ses points.
- **`CyberpunkE2eFixtures::copy()` est la porte de copie** ([la porte](../../Service/GameSetup/CyberpunkE2eFixtures.php#porte-de-copie)),
  réservée à une base dont le nom finit par `_e2e` : `make db-e2e` (`app:e2e:fixture:load`) y recopie chaque point,
  une copie par worker, et `var/e2e-fixtures.json` les attribue.
- **Une copie reprend sa déclaration au point** ([la reprise](../../Service/GameSetup/CyberpunkPointCopy.php#reprise-au-point)) :
  le point est le rang 0 d'une session neuve, sans ligne `session_decisions` ; l'origine est reconstruite des decks des
  sièges, la déclaration suivie jusqu'au point, et les réponses déjà données retirées par le service
  ([`CyberpunkRustDeclaredGame`](../../Service/GameSetup/CyberpunkRustDeclaredGame.php#reprise-au-point)) ; la ligne garde l'origine, le snapshot 0 n'en étant pas une. **Une fixture déclare
  donc aussi les réponses du siège humain**, les mêmes que ses gestes (`acts`) : sans elles, la copie ne saurait pas
  combien de réponses le CPU a déjà données au point.
- **La fixture de la mise en place, `cyberpunk-setup`**, joue le temps B1 du design : humain (`gig control GGY`) contre
  CPU (`Hanako Control BBG`), le d20 14 contre 9, l'humain premier, six cartes distinctes en main, les deux sièges gardant
  leur main. Ses points : `first-or-second` (rang 1, la demande 7.5.2 au siège humain), `mulligan` (rang 3, la demande
  7.9.2 au siège humain), `first-turn` (rang 7, le tour 1 commencé).
- **Les fixtures du tour** ([la 4.7](../../../../../docs/tasks/cyberpunk/E8-moteur/4.7-les-parties-de-fixture-du-tour.md#livree-4-7)),
  les mêmes sièges : **`cyberpunk-turn`**, la partie de `TurnDeclarations` jusqu'à sa victoire par sept Gigs —
  `roll-in` (11), `end-of-turn` (16), `main-phase` (61, tour 5 : vente, Unit, Legend et attaque offertes ensemble),
  `steal` (65), `react` (87, posée à l'humain, tour 6), `seven-gigs` (160), `game-over` (161) ; **`cyberpunk-overtime`**,
  une partie sans vol jusqu'à l'overtime — `overtime-begins` (161), `overtime-steal` (172, six Gigs au choix, le
  septième gagne, 1.11), `overtime-won` (174). L'attaquant de l'humain est l'Augmented Negotiators joué au tour 3,
  Corpo Security ne pouvant pas attaquer ([E8/2.20](../../../../../docs/tasks/cyberpunk/E8-moteur/2.20-les-effets-persistants.md#arret-2-20)).
- **La fixture des effets, `cyberpunk-effects`** ([la 4.9](../../../../../docs/tasks/cyberpunk/E8-moteur/4.9-les-parties-de-fixture-des-effets.md#livree-4-9)),
  humain `Relic Smasher YYY` contre CPU `YYR River`, chaque point pris juste avant le geste de l'humain :
  `choose-one` (17), `block` (64), `effect-order` (66), `gig-target` (68), `gig-adjust` (70), `activate` (94), `may`
  (107), `search-reveal` (109), `go-solo` (167), `defeat-choice` (195), `removed` (210). **Une déclaration ne porte
  aucun ordre tiré au tour** : un effet qui met deux cartes ou plus sous le deck dans un ordre au hasard (11.15.1.3)
  l'arrête, et la partie est déclarée pour n'en jouer aucun.
- **La partie de test du plateau, `cyberpunk-board`** ([E9/4.1](../../../../../docs/tasks/cyberpunk/E9-plateau/4.1-la-partie-de-test-du-plateau.md#livree-cyberpunk-e9-4-1)),
  humain `gig control GGY` contre CPU `Hanako Control BBG`, un point par action de la phase principale du palier B, chacun
  pris juste avant le geste de l'humain et sans demande d'effet : `sell` (13), `play-unit` (14), `refused` (15, une
  Unit qu'il manque des €$ pour jouer, `play_unit:s0-m04` refusé `422 not_offered`), `call-legend` (38),
  `play-gear` (78), `attack-unit` (79, un Fight qui vainc), `attack-gig` (108), `pass` (114).
- **La fixture des remplacements, `cyberpunk-replacements`** ([E9/5.39](../../../../../docs/tasks/cyberpunk/E9-plateau/5.39-les-remplacements.md#livree-cyberpunk-e9-5-39),
  [ADR 0861](../../../../../docs/adr/0861-les-remplacements-recoivent-une-neuvieme-liste-et-une-sixieme-partie-enregistree.md)),
  humain `OLA RRG Jackie` contre CPU `gig control GGY`, chaque point pris juste avant le geste de l'humain :
  `replace-order` (203, deux Deadman Transmitter pour la même défaite, `order_replacements`), `replace-may` (224,
  Jackie Welles: Mama's Favorite et son « you may pay 1 €$ … instead », `optional_effect` à prix servi). Aucun effet
  suspendu : aucune carte des deux listes ne vainc une Unit de l'humain par un effet.
- **Le garde** est `tests/Plugin/CyberpunkTCG/Service/GameSetup/CyberpunkE2eFixturesTest.php` : l'empreinte de chaque
  fixture, chaque point relu sous le contrat d'état courant et atteint par sa déclaration, les deux portes refusées
  hors de leur base et de leur environnement. `tests/Api/GameSessionCyberpunkFixturePointsTest.php` ouvre chaque point
  par les routes, masqué pour chaque siège — les cartes qu'un effet lui montre exceptées —, y joue un coup, et réenregistre chaque fixture à l'octet. Une fixture qui
  rougit s'enregistre de nouveau par `make e2e-fixtures SLUG=…`.

<a id="la-projection-par-siege"></a>
## La projection par siège — `Service/GameSetup/`

`view/mod.rs` sert à un siège ce qu'il a le droit de voir ([la table, clef par clef](state.md#projection)),
et à l'appelant sans siège (`forSeat: null`) l'état entier.

- **Qui voit une carte se lit de sa zone et de sa face**
  ([`view/hidden.rs`](../../../../../native/cyberpunk/src/view/hidden.rs)) : une zone cachée ne se voit
  pas, sauf sa propre main (`5.3.2.1`, `5.4.2`, `5.5.4`) ; une zone publique se voit face visible et ne se voit de
  personne face cachée (`5.3.1.1`, `5.3.1.2`), une Legend face cachée comprise — au palier A aucune n'est connue de son
  joueur (`5.7.4.1`, `7.7.1`).
- **Une carte cachée est nommée par sa place** (`s1-hand-03`), jamais par son identité, pour qu'aucune ne se suive
  d'une zone cachée à l'autre ([le nom de place](../../../../../native/cyberpunk/src/view/hidden.rs)).
- **La graine et le compteur de tirages ne sont jamais servis à un siège**, ni les rangs des tirages d'un pas
  ([`view/mask.rs`](../../../../../native/cyberpunk/src/view/mask.rs)).
- **La nature de la demande ouverte est publique, ses choix restent cachés**
  ([ADR 0681](../../../../../docs/adr/0681-la-nature-de-la-demande-posee-a-l-autre-siege-est-publique-ses-choix-restent-caches.md)) :
  `awaiting` (genre, libellé, règle, siège interrogé) et `state.request` sont servis aux deux sièges, `legalActions` au
  seul siège interrogé — l'autre lit « en attente de l'adversaire · mulligan » sans aucune action (`7.9.2`, `7.9.3.1`).
- **L'offre nomme ce que le siège interrogé ne voit pas par sa place** ([l'offre](../../../../../native/cyberpunk/src/view/mask.rs)) :
  une Legend face cachée que désigne `call_legend` ou `react_call_legend` est `s0-legends-02`, la liste triée sur
  l'identifiant servi ; `/action` relit la place en identité.
- **`board` porte ce que l'écran peint et que l'état n'écrit pas** ([la forme](../../../../../native/cyberpunk/src/view/board/mod.rs)) :
  le compte de chaque zone, les €$ payables et les Legends qui en paient (`readyLegends`, E9/5.25), le nombre de Gigs
  et la Street Cred (`null` sans Gig), et pour chaque Unit
  ou Legend face visible sa Power courante (`CurrentPower`, Gears compris), son orientation, son Lag et ses Gears ;
  pendant une attaque, la Power de l'attaquant et de la cible. Il ne lit aucune carte cachée : le même pour les deux
  sièges, sauf la source d'un modificateur partie dans une zone que le siège ne voit pas, nommée par sa place, sans sa
  carte ([le plateau](../../../../../native/cyberpunk/src/view/mask.rs)). Un pas `played` ou `attack` porte de même ses `powers` ([les powers](../../../../../native/cyberpunk/src/step/powers.rs)).
- **Le `detail` d'un pas que rend `/advance` est masqué pour le siège humain de la partie**, celui qui appelle la
  route dès qu'il y en a un ([le détail](../../Service/GameSetup/CyberpunkRustAdvance.php#le-detail)) : il est égal à
  l'octet au `projection.step` que `/state?sequence=N` lui sert.
- **Les effets ne nomment aucune carte que le siège ne voit pas** ([le plancher](../../../../../native/cyberpunk/src/view/mask.rs)) :
  une source, une carte liée par un effet par sa place ; une première fois passée seulement pour une carte dont le
  siège voit un exemplaire.
- **Un effet en cours de résolution montre ce qu'il regarde, cherche ou révèle** ([les vues](../../../../../native/cyberpunk/src/effect/sights.rs)) :
  une carte cherchée ou regardée au contrôleur de l'effet, une carte révélée aux deux sièges, tant qu'aucune
  instruction ne la déplace et que l'effet n'a pas fini (`5.7.4.3`, `11.18.4`) ; dérivé du CardAst, jamais stocké.
- **`effects` porte ce que le panneau des effets peint et que l'état n'ordonne pas** ([la forme](../../../../../native/cyberpunk/src/view/effects.rs)) :
  la file dans l'ordre où elle sera servie ([l'ordre](../../../../../native/cyberpunk/src/effect/queue.rs), `10.13`,
  `10.14.1`), l'effet en cours et sa prochaine place, l'effet suspendu, et les cartes qu'un effet montre au siège
  (la fenêtre de B12) ; la demande ouverte est `awaiting` (son `effect`), ses options `legalActions` dans leur ordre servi.
- **Un pas ne nomme aucune carte que le siège ne voit pas** ([le plancher du pas](../../../../../native/cyberpunk/src/view/mask.rs)) :
  toute identité d'une carte cachée au siège dans l'état laissé est sa place — la source d'un effet expiré, la carte
  qu'un `finish_effect` nomme une fois rentrée en main ou au deck.
- **La projection sert ce que l'écran calculerait sinon** ([les lectures](../../../../../native/cyberpunk/src/view/readings.rs)),
  chaque lecture recalculée à chaque `/state` et jamais stockée : dans `board`, les dés de chaque siège avec
  l'identifiant que les offres désignent, leur min et leur max ([les dés](../../../../../native/cyberpunk/src/view/board/dice.rs)),
  ses Eddies prêts et leur total, la marque `cannotAttack` d'un corps du field — la règle qui l'interdit
  ([la marque](../../../../../native/cyberpunk/src/view/board/attack.rs)) — et, pendant une attaque, les
  Gigs choisis et le nombre de Gigs à voler ([l'attaque](../../../../../native/cyberpunk/src/view/board/attack.rs)) ;
  le prix `cost` de chaque offre ([le prix](../../../../../native/cyberpunk/src/view/prices.rs)) ; `costs`, le
  coût en vigueur de chaque carte de sa main ; `cards`, le nom, le texte, les mots-clefs et la RAM de chaque carte qu'il
  voit ; `result.rule`, la règle de la fin ; un libellé d'`awaiting` qui suit le siège qui lit, et la question d'une
  React Step qui nomme l'attaque ([le libellé](../../../../../native/cyberpunk/src/view/awaiting.rs)), et les dés
  dont un nombre demandé parle ([les dés choisis](../../../../../native/cyberpunk/src/view/awaiting.rs)), avec,
  pour un Gig, la valeur et le Street Cred auxquels mène chaque offre ([l'arrivée](../../../../../native/cyberpunk/src/view/arrivals.rs)). Le pas d'une
  réponse cite la règle de l'action jouée, le pas `fight` nomme l'attaque qu'il a jugée (`fought`), un Gear joué la
  Power de son porteur avant lui (`powers.holderBefore`) —
  [cyberpunk E9/4.2](../../../../../docs/tasks/cyberpunk/E9-plateau/4.2-ce-que-la-projection-sert-au-plateau.md#livree).
  S'y ajoutent le gain `gain` de chaque offre, 1 €$ pour une vente et `null` sinon
  ([le gain](../../../../../native/cyberpunk/src/view/prices.rs)), `cards[].keywordDefinitions`, chaque mot-clef
  avec son nom, sa définition lue du règlement et sa règle ([un mot-clef](../../Service/GameSetup/CyberpunkKeywordRules.php#un-mot-clef)),
  le libellé `label` du pas `roll_for_chooser`, « Égalité · on relance » sur une égalité
  ([l'égalité](../../../../../native/cyberpunk/src/step/view.rs)), et le message d'un refus `422` qui nomme les
  cartes pour le siège refusé, une carte qu'il ne voit pas par sa place
  ([un refus lisible](../../Service/GameSetup/CyberpunkRefusalText.php#un-refus-lisible)) —
  [cyberpunk E9/4.4](../../../../../docs/tasks/cyberpunk/E9-plateau/4.4-ce-que-la-projection-sert-encore.md#livree-cyberpunk-e9-4-4).
  S'y ajoutent `acts`, ce que disent les boutons de VOS GESTES — le compte et la phrase de chaque geste, un bouton par
  offre `activate` avec sa carte, « Effet {coût} · nom » et le texte de sa ligne —, servi au seul siège interrogé par la
  demande `main_phase` et lu de l'offre telle qu'il la reçoit ([les gestes](../../../../../native/cyberpunk/src/view/acts.rs)) ;
  `cannotAttackReason` à côté de `cannotAttack`, la raison en mots — « LAG », ou « ne peut pas attaquer · » et la carte
  imprimée de l'interdiction ([la raison](../../../../../native/cyberpunk/src/view/board/attack.rs)) — ; et le libellé
  `label` d'un pas qui pioche, « Pioche N », un compte et jamais une carte ([la pioche](../../../../../native/cyberpunk/src/step/view.rs)) —
  [cyberpunk E9/5.25.1](../../../../../docs/tasks/cyberpunk/E9-plateau/5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md#livree-cyberpunk-e9-5-25-1).
  S'y ajoute `legendCall`, le bouton « Call a Legend » du menu d'une Legend face cachée du siège qui lit — son libellé,
  son prix et, quand l'appel n'est pas offert, la raison en mots et sa règle, sans nommer aucune carte
  ([l'appel](../../../../../native/cyberpunk/src/view/legend_call.rs)) —
  [cyberpunk E9/5.6.1](../../../../../docs/tasks/cyberpunk/E9-plateau/5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md#livree-cyberpunk-e9-5-6-1).
  S'y ajoutent `goSolo` sur un corps du field, le badge « GO SOLO · PEUT ATTAQUER » tant que l'effet de sa ligne
  `{Go Solo}` le nomme, et `legendsAway`, ce que la place d'une Legend sortie de son Legends area dit d'où elle est
  ([{Go Solo}](../../../../../native/cyberpunk/src/view/board/legends_away.rs)) —
  [cyberpunk E9/5.38](../../../../../docs/tasks/cyberpunk/E9-plateau/5.38-une-legend-au-field-et-go-solo.md#livree-cyberpunk-e9-5-38).
- **La réponse à une demande d'effet dit ce qu'elle a répondu** ([la vue](../../../../../native/cyberpunk/src/step/view.rs)) :
  `about`, l'effet en cours à la place demandée, et `chosen`, ce que l'action désigne ; sa ligne `session_decisions`
  porte `detail.effect`, l'objet de la demande ([la ligne](../../Service/GameSetup/CyberpunkRustDecisionRow.php)) —
  [cyberpunk E8/4.8](../../../../../docs/tasks/cyberpunk/E8-moteur/4.8-les-demandes-d-effet-par-les-routes.md#livree).
- **La source d'un effet partie dans une zone que le siège ne voit pas est masquée partout** : `awaiting.effect.source`
  par sa place et `awaiting.effect.card` `null` ([la source](../../../../../native/cyberpunk/src/view/awaiting.rs)),
  et dans le pas servi la carte imprimée d'une carte que le siège ne voit ni avant ni après lui à `null` — `printed`
  d'`about`, de `finish_effect`, `card` d'un effet expiré ([la source cachée](../../../../../native/cyberpunk/src/view/mask.rs)) —,
  comme la file des effets ; le nom servi reste celui d'une carte cachée —
  [cyberpunk E9/5.43](../../../../../docs/tasks/cyberpunk/E9-plateau/5.43-la-source-d-un-effet-partie-en-zone-cachee-est-masquee-partout.md#livree-cyberpunk-e9-5-43).
- **Le journal d'une partie se lit masqué pour un siège** ([le journal par siège](../../Service/GameSetup/CyberpunkJournal.php#le-journal-par-siege)) :
  chaque ligne de `session_decisions` lue contre les deux états qui l'entourent, une carte que le siège ne voit dans
  aucun des deux nommée par sa place, l'offre servie au seul siège qu'elle interrogeait, un refus lisible par son siège
  et masqué à l'autre, chaque ligne avec sa phrase (`text`), la règle qui la rend publique (`publicBy`), `masked` et le
  tour de l'état où elle a été donnée (`turn`, [cyberpunk E9/5.24](../../../../../native/cyberpunk/src/journal/mod.rs))
  ([le masque](../../../../../native/cyberpunk/src/journal/mod.rs)) ; rien n'est réécrit en base, et
  `GET /journal` le sert par le contrat optionnel du Core `GameSessionJournalInterface` (ADR 0819) —
  [cyberpunk E9/4.3](../../../../../docs/tasks/cyberpunk/E9-plateau/4.3-le-journal-masque-par-siege.md#livree-cyberpunk-e9-4-3).
  Chaque ligne porte le nom du siège qui a agi (`name`, [le nom](../../Service/GameSetup/CyberpunkSeatNames.php#le-nom),
  ADR 0836) ; les pas imposés n'y sont pas — ce ne sont pas des décisions — et la projection les sert
  (`journalSteps`, [les pas imposés](../../../../../native/cyberpunk/src/journal/steps.rs), ADR 0835).

<a id="le-palier-a"></a>
## Le palier A : une partie démarrée et mesurée — `cyberpunk:game:measure`

Le moteur démarre une partie : de deux listes à l'état d'origine, puis la mise en place jusqu'au début du premier tour,
jouée par les routes, par `cyberpunk:game:init` puis `/advance`, ou par une partie déclarée. **La mesure s'arrête au
début du tour 1**, avant sa Start Phase, comme au palier A : son rapport ne bouge pas avec le tour. `Command/CyberpunkGameMeasureCommand`
la **mesure** sur le service `engine` seul (`Native/Measure/`), sans base ni Internet : toutes les paires ordonnées des listes de
`Resources/Decks/`, une graine fixe par paire ([la campagne](../../Native/Measure/MeasuredPairs.php#la-campagne)), les deux
sièges `baseline` puis huit plans de réponses écrits qui traversent le mulligan
([les plans](../../Native/Measure/NativeSetupPlan.php#deux-sortes)). Chaque mise en place compte ses pas, ses demandes, ses
faits, ses tirages, les états qu'une partie par les routes écrit et leurs tailles
([les mesures](../../Native/Measure/NativeSetupRun.php#les-mesures)), et **se rejoue à l'octet** de trois façons — reprise de
chaque état relu de son JSON, rejeu de ses faits, relecture de l'arrivée
([le rejeu](../../Native/Measure/NativeSetupMeasure.php#le-rejeu)) ; la commande sort non nul sinon.

Son rapport est suivi, [`measure.md`](measure.md), sans aucune durée : `make cyberpunk-game-measure-check` (et le test
de la commande) rougit quand le moteur ne l'écrit plus à l'identique, `make cyberpunk-game-measure ARGS=--write` le
réécrit. Le compte des snapshots de la mise en place d'une partie par les routes est celui de la mesure, vérifié
par `tests/Api/GameSessionCyberpunkPlayTest.php`.

<a id="le-palier-b"></a>
## Le palier B : une partie entière mesurée — `cyberpunk:game:measure`

La même commande joue ensuite, sur les mêmes paires et les mêmes graines, **une partie entière** `baseline` contre
`baseline` jusqu'à sa fin ([les parties](../../Native/Measure/MeasuredPairs.php#la-campagne)) : l'issue (vainqueur,
cause, tour), le compte des pas et des réponses par genre, les Gigs volés, **les effets sautés par genre et par
carte**, le backlog du palier C, et les effets exécutés par carte ([les effets](#les-effets)) ([les mesures](../../Native/Measure/NativeGameRun.php#les-mesures)). Chaque partie se rejoue à
l'octet de sa graine, jets compris, et de ses faits ; une partie sans fin sous la borne de tours lève en nommant sa
paire et sa graine ([le rejeu, la borne](../../Native/Measure/NativeGameMeasure.php#le-rejeu)). Sa section suit celle de la
mise en place dans [`measure.md`](measure.md#partie-entiere), sous le même garde.

**`--seed=N` ne mesure que la partie de cette graine** (0 à 99), sans la section de la mise en place. **La graine d'une paire
est le rang de ses listes triées par nom de fichier** : ajouter ou renommer une liste change les graines des 100 parties
([`reference.rs`](../../../../../native/cyberpunk/src/reference.rs)). La mise en place part
d'`origin`, la partie se joue par `play`, chacune rejouée par `advance` et `answer` ; un service arrêté fait échouer la
commande. Une action, une cause ou un genre que le rapport ne sait pas ranger lève ([le vocabulaire](../../Native/Measure/MeasureVocabulary.php)).

<a id="le-garde-rust"></a>
**`make cyberpunk-game-measure-check` est le garde du moteur** (`--check`) : les 900 mises
en place et les 100 parties jouées par le service, le rapport réécrit et comparé en entier, à l'octet, à `measure.md`, **la seule
référence suivie** ([ADR 0902](../../../../../docs/adr/0902-le-gel-du-moteur-php-cyberpunk-valide-la-transition-et-ne-laisse-aucune-reference-figee.md)). Une
partie qui diffère est nommée avec ses colonnes, une autre différence par ses lignes
([la comparaison](../../Native/Measure/NativeGameCheck.php#la-comparaison)).
- La cible reconstruit d'abord un service **démarré** sur `native/` tel qu'il est ; elle ne démarre pas un service arrêté.
- **`make test` ne la remplace pas** : elle se joue à la main, environ une minute, quand `native/` ou `Native/` bouge.

<a id="la-vitesse"></a>
**La vitesse du moteur se mesure à part**, `cyberpunk:game:measure --speed=N` : N passages sur les mêmes 100 paires et
graines, demandées à `play`, en trois durées ([ce qui est compté](../../Native/Measure/NativeGameSpeed.php#ce-qui-est-compte)) : le moteur seul et le
service seul, que le service annonce tous deux ([les durées](../../../../../native/core/CONTRACT.md#durees)), puis la partie vue de PHP, aller-retour compris.
L'empreinte de chaque partie doit être celle de `measure.md`, sinon aucun nombre. **`--no-fingerprint`** les demande sans
empreinte, comme une simulation : chacune est alors rejouée avec, hors du chronomètre, et doit rendre les mêmes faits et la
même fin ([le contrôle](../../Native/Measure/NativeGameSpeed.php#sans-empreinte)). Une durée dépend de la machine : elle n'entre jamais dans `measure.md`. **Les nombres,
avec leur machine, sont dans [`speed.md`](speed.md)** : le débit à un et à seize fils, ce qui
le limite, la mesure du plafond de fils et ce qu'il donne pour une campagne. Le plafond se règle dans
[`native_config.json`](native-config.md), propre à la machine. `speed.md` est écrit à la main, sans garde : une vitesse n'est jamais un seuil.
[`search-budget.md`](search-budget.md) fait de même pour la recherche : ce qu'une décision et une partie prennent à quatre budgets, et ce que `mcts` y gagne.

<a id="ce-que-la-recherche-lit"></a>
## Ce que la recherche lit — `search/`

La recherche d'un siège ([E15](../../../../../docs/tasks/cyberpunk/E15-siege-mcts/README.md)) ne reçoit d'une partie qu'une
`SearchInput` ([`search/input.rs`](../../../../../native/cyberpunk/src/search/input.rs)), bâtie de [la vue de ce siège](state.md#projection) et
des deux listes ([ADR 0896](../../../../../docs/adr/0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md)). L'état complet n'y
entre pas. [Les mondes](#les-mondes-tires) s'en tirent, et [la décision](#la-decision) se prend sur eux. Le comportement [`mcts`](#mcts) l'appelle.

| Champ | Ce qu'il porte |
|---|---|
| `viewer` | le siège qui cherche |
| `state` | la clef `state` de sa vue, l'état masqué, plus [ce que les deux joueurs ont vu](#la-recherche-les-faits-publics) |
| `actions` | son offre, par identifiant, une carte cachée nommée par sa place ; `[]` quand l'autre siège est demandé |
| `departed` | par effet, la zone et la Power qu'avait son voleur parti avant de voler |
| `unseen[joueur]` | `legends` et `main` : les places cachées (`places`, zone et nom) et les cartes de sa liste parmi lesquelles elles se tirent (`cards`, identité et slug), autant des unes que des autres ; `known` : les places cachées dont la carte se sait |

**Règle par règle de visibilité** :

| Ce qui est en jeu | Ce que la recherche en lit | Règle |
|---|---|---|
| le field, le trash, les cartes retirées, les Legends et les Eddies face visible | la carte | `5.3.1.1`, `5.6.3`, `5.7.4`, `5.8.3`, `5.9.3`, `5.13.1` |
| les dés, au fixer area et aux Gig areas | chaque dé et sa valeur | `5.10.2`, `5.11.2`, `5.12.2` |
| sa main | chaque carte | `5.4.2` |
| la main adverse | son nombre de cartes ; elles se tirent du main deck adverse non vu | `5.4.3`, `5.4.4` |
| les deux decks, le sien compris | leur nombre de cartes ; ni les cartes, ni leur ordre | `5.5.4`, `5.5.5` |
| une Legend face cachée, la sienne comprise | sa place, prête ou dépensée ; elle se tire des Legends non vues de ce joueur | `5.7.4.1`, `3.4.1` |
| un Eddie face caché, le sien compris | sa place, prêt ou dépensé ; il se tire du main deck non vu de ce joueur | `5.8.3.1`, `5.3.1.2` |
| une carte qu'un effet en cours regarde, cherche ou révèle | la carte, à qui elle est montrée, tant que cet effet la montre | `5.7.4.3`, `11.17.1`, `11.18.3`, `11.18.4` |
| la carte d'un Program en cours de jeu, dans aucune zone | la carte | `4.14.1`, `4.14.2` |
| la source d'un effet en attente, en cours ou à durée, partie dans une zone cachée | la carte, et sa place | [ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md) |
| la demande ouverte | son genre et son siège ; l'offre au seul siège demandé | [ADR 0681](../../../../../docs/adr/0681-la-nature-de-la-demande-posee-a-l-autre-siege-est-publique-ses-choix-restent-caches.md) |
| les deux listes | entières : c'est d'elles, moins les cartes vues, que viennent les non-vues | ADR 0896 |

Une Legend et une carte du main deck ne se confondent jamais : le dos les distingue (`3.4.1`), et une Legend qui irait en main, au
deck ou aux Eddies sort du jeu (`4.4.1`).

<a id="la-recherche-les-faits-publics"></a>
**Trois faits que les deux joueurs ont vus entrent, que la vue du plateau tait** :

- **la carte d'un effet**, tant qu'il dure : un Program « ce tour » reparti sous son deck (*Pyramid Song*, *Floor It*, *Take Control*) se lit
  à sa place, et redevient non vu quand l'effet s'éteint ;
- **la dernière Power d'un voleur parti** (`thief`, contrat `1.17`) ;
- **chaque « première fois ce tour » passée**, même quand le siège ne voit aucun exemplaire de sa carte. Elle n'en montre aucun : le moteur
  écrit cette marque pour chaque exemplaire de la partie, où qu'il soit. Celle qui parle d'une pièce que le siège ne voit plus n'entre pas :
  la marque dit une carte, et la pièce en est le plus souvent l'exemplaire.

<a id="la-recherche-sans-memoire"></a>
**La recherche n'a pas d'autre mémoire** : une carte que le siège a vue et ne voit plus — regardée par un effet fini, révélée, remise en main ou au
deck, vendue puis retournée — est non vue comme les autres. Un joueur, lui, s'en souviendrait.

**Une clef se nomme autrement que dans la vue** : `soldThisTurn` et `calledThisTurn`, que la vue sert par identité, se nomment ici par leur place
si leur carte est cachée. L'identité d'une carte suit sa liste (`s1-m12`) : avec la liste, elle dit la carte.

**La preuve** est `make cyberpunk-rust-search-check` : chaque état des 100 parties et des fixtures, lu par chaque siège, donne la même entrée à
l'octet quand les cartes qui lui sont cachées échangent leurs places et que la graine change
([le jumeau](../../../../../native/cyberpunk/src/bin/corpus/twin.rs)) ; et ses non-vues sont exactement les cartes que l'état cache, moins les
sources des effets en cours.

<a id="les-mondes-tires"></a>
### Les mondes tirés — `search/world.rs`

`Worlds::of(entrée, graine)` rend, un à un, des [mondes](../../../../../native/cyberpunk/src/search/world.rs) : l'état complet et jouable d'une
partie telle que le siège la voit, ce qui lui est caché tiré.

- **Uniforme** : par joueur, ses Legends non vues battues entre leurs places, son main deck non vu battu entre les siennes, main, deck et
  Eddies ensemble. Rien n'est déduit de ce que l'adversaire a joué, gardé ou changé au mulligan.
- **Tout le reste est recopié** de l'entrée ; la carte d'un effet en cours est remise à sa place.
- **Son hasard est le sien** : le monde de rang `n` est une fonction de l'entrée, de la graine de la recherche et de `n`. Aucun compteur de la
  partie ne bouge ([ADR 0900](../../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md)),
  et la suite d'un monde se tire de sa propre graine, jamais de celle de la partie.

<a id="la-demande-de-l-autre-siege"></a>
**Une demande faite à l'autre siège peut ne pas tenir dans un monde** : elle vise ce que lui seul voit, et le moteur refuse une demande sans
option. Qu'elle soit posée est public ; un monde où elle ne tient pas est donc retiré, mille fois au plus, puis le refus du moteur est rendu.

<a id="la-demande-du-siege-qui-cherche"></a>
**Une demande faite au siège qui cherche doit y offrir les mêmes actions qu'à lui**, sinon le monde est retiré de même. Aucun effet du corpus ne la fait dépendre de ce qui lui est
caché, puisqu'[une carte face cachée n'a que son dos](#une-carte-face-cachee) : le premier monde tiré tient.

**La preuve** est `make cyberpunk-rust-world-check` : chaque monde a les cartes des deux listes, tient [les invariants](../../../../../native/cyberpunk/src/invariants/mod.rs), ne
diffère de la partie que par ce qui est caché, à l'octet, et redonne la même entrée et la même offre
([ce qui est tenu](../../../../../native/cyberpunk/src/bin/corpus/drawn.rs)) ; et chaque carte non vue tombe à chaque place.

<a id="la-decision"></a>
### Comment la recherche décide — `search/mcts.rs`

`decide(entrée, réglages, graine)` rend, pour la demande faite au siège qui cherche, l'action à jouer et ce que ses tirages ont donné à CHAQUE action
offerte : victoires, nulles, défaites. C'est un MCTS sans plan ([ADR 0912](../../../../../docs/adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md),
[ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md)) : aucune value, aucune heuristique, toute demande par le même chemin.

| Paramètre | Ce qu'il est |
|---|---|
| `playouts` | le budget : combien de tirages, au moins un, jamais un temps ([mesuré à quatre valeurs](search-budget.md)) ; celui de l'appelant, 1 000 au plateau et 200 en campagne [par défaut](native-config.md#clefs) |
| `exploration` | la constante d'UCB1, un nombre fini d'au moins 0 ; √2 par défaut |
| la graine | celle de la recherche ; aucune source de hasard de la partie n'est lue ni avancée |

**Un tirage** : [un monde](#les-mondes-tires), une descente dans l'arbre, puis la partie jouée jusqu'à sa fin, chaque siège répondant par une action légale au hasard.
Seul le résultat remonte, compté pour le siège qui répondait à chaque nœud : une victoire vaut 1, une nulle 0,5, une défaite 0. L'adversaire imaginé
choisit donc pour SON résultat.

**Un seul arbre** sert tous les mondes. À un nœud, seules comptent les actions légales dans le monde du tirage :

1. une seule est légale : elle est suivie, et la descente continue ;
2. l'une au moins n'a jamais été essayée : une de celles-là est tirée au hasard, et le tirage sort de l'arbre — c'est aussi ce qui arrive quand aucune action connue du
   nœud n'est légale ;
3. sinon la meilleure par [UCB1](../../../../../native/cyberpunk/src/search/tree.rs), où `n` compte les passages au nœud où cette action était légale.

<a id="la-clef-d-une-action"></a>
**Une action a la même clef dans tous les mondes** ([`search/key.rs`](../../../../../native/cyberpunk/src/search/key.rs)), la demande de départ comprise : le siège, le
genre d'action, et chaque carte telle que le siège demandé la voit : sa place si elle lui est cachée, sinon son joueur, sa zone et son nom, avec son rang parmi les
exemplaires qu'il voit au field, au Legends area ou aux Eddies. D'un monde à l'autre, elle confond deux cartes de même nom et de même rang dont l'état, les Gears ou la Power
diffèrent.

<a id="les-exemplaires-reunis"></a>
**Deux exemplaires interchangeables font une seule action**, la première offerte étant jouée
([ADR 0921](../../../../../docs/adr/0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md)).
Ils le sont quand rien ne les distingue :

| Condition | Pourquoi |
|---|---|
| la même carte, dans la même main, le même trash ou le même deck, tous deux vus du siège | là, une carte n'a ni orientation, ni Lag, ni Gear, et son coût ne dépend que d'elle |
| aucun effet de l'état ne nomme l'un d'eux : source, carte liée ou modifiée, « première fois » | une marque sur une carte ne vaut pas pour l'autre. La carte qu'un effet en cours vient de piocher en est une : *Rita Wheeler* la distingue de son double |
| le même genre d'action, et les mêmes autres pièces | jouer un Gear sur l'une ou l'autre de deux Units reste deux actions |

Au field, au Legends area et aux Eddies, un exemplaire garde son rang : rien n'y est réuni. Un ensemble de cibles n'a pas d'ordre.

**La réunion vaut pour une décision.** Un exemplaire joué, l'autre reste en main et s'offre à la suivante : une suite qui joue deux fois la même carte se trouve comme une autre, dans
l'arbre comme à la table.

**L'action jouée est la plus essayée**, la première de l'offre à égalité. Une demande à une seule action se rend sans tirage.

**Un tirage qui dépasse 200 tours**, la borne où le moteur arrête une partie, compte pour une nulle ; `unfinished` dit combien. Toute autre interruption remonte en erreur.

<a id="l-adversaire-sait-trop"></a>
**L'adversaire imaginé connaît la main du siège qui cherche, dans ce sens** : cette main est la vraie dans tous les mondes, et l'arbre apprend les réponses qui la battent. De
même, un choix qu'il fait sur ses cartes cachées ouvre un nœud à lui, que la suite distingue. Le siège qui cherche, lui, ne lit rien de la vraie main adverse.

**La preuve** est `make cyberpunk-rust-decision-check` : chaque décision rejouée à la même graine, puis prise là où ce qui est caché au siège est battu autrement, a les mêmes comptes
([ce qui est tenu](../../../../../native/cyberpunk/src/bin/corpus/decided.rs)).

<a id="une-campagne"></a>
## Une campagne — `campaign/`

[`POST /cyberpunk_tcg/campaign`](http.md#campaign) joue toutes les parties d'une [configuration](campaign.md) et n'en garde que
[la synthèse](synthesis.md) ([E14/3.1](../../../../../docs/tasks/cyberpunk/E14-simulations/3.1-la-campagne-jouee-par-le-service.md)).

| Fichier | Ce qu'il fait |
|---|---|
| `campaign/configuration.rs` | la configuration relue, chaque clef exigée ; une variante dite en sièges |
| `campaign/mod.rs` | [le rang et la graine d'une partie](campaign.md#le-rang), les parties jouées, une seule rejouée |
| `campaign/synthesis.rs` | les comptes et les values additionnés par signature, les variantes d'un départ comparées, la synthèse écrite |
| `routes/campaign.rs` | la route : le corps lu, une partie interrompue nommée par son rang |

**Le nombre de fils ne change pas un octet** : un fil prend un départ entier, toutes ses variantes à la suite, et des entiers rangés par nom
s'additionnent dans n'importe quel ordre. Le partage du travail est au core (`threads::fold`). Une petite campagne jouée est suivie,
`native/cyberpunk/tests/campaign-vector.json`, ses values dans `campaign-values-vector.json` et une campagne de `mcts` contre `mcts` dans `campaign-search-vector.json` : le moteur les tient à l'octet, et la garde du
plugin les relit (`CyberpunkCampaignPlayedTest`).

**Les values ne se relèvent que demandées** : la campagne joue alors `play_valued()`, et `play_counted()` sinon.

<a id="les-comptes-d-une-partie"></a>
## Les comptes d'une partie — `count/`

Ce que [la synthèse d'une campagne](synthesis.md) compte d'UNE partie, tenu pendant qu'elle se joue
([E14/2.2](../../../../../docs/tasks/cyberpunk/E14-simulations/2.2-les-comptes-d-une-partie-en-rust.md),
[2.4](../../../../../docs/tasks/cyberpunk/E14-simulations/2.4-la-main-de-depart-dans-les-comptes.md)) : son issue, `actions`, `measures` et
`openingHand`, pour le deck d'un siège. [Une campagne](#une-campagne) les additionne. [Les values](#les-values-d-une-partie) se relèvent à part.

| Fichier | Ce qu'il fait |
|---|---|
| `count/mod.rs` | `Watch`, ce qui regarde une partie se jouer ; `Counter`, qui la compte ; `Unwatched`, qui ne fait rien |
| `count/form.rs` | `PositionCount` : une position de la synthèse où la partie vaut 1, ses lignes rangées sous leur nom |
| `count/hand.rs` | `OpeningHandCount` : la main de départ à ses trois grains, chaque ligne avec ses trois sorts |
| `count/search.rs` | `SearchCount` : ce que les tirages de chaque siège qui cherche ont donné à l'action choisie et à [la meilleure écartée](synthesis.md#recherche) |
| `count/values.rs` | `Values`, qui relève [les values des deux sièges](#les-values-d-une-partie) ; `ValueCount`, une partie de `values` où la partie vaut 1 |
| `whole_game.rs` | `play_counted()` : une partie sans empreinte, avec ses comptes et [ce qui lui est imposé](#ce-qui-est-impose) ; `play_valued()` : la même, avec ses values en plus |

- **Il ne juge aucune règle** : il lit l'offre et la réponse de chaque choix, les cartes dépensées, et ce que les pas `fight`, `steal` et
  `resolve_instruction` révèlent. Deux faits que ces pas ne servent pas lui sont laissés en mémoire, jamais écrits : les €$ payés pour une carte
  jouée par un effet, et la zone quittée par une pièce vaincue.
- **Une partie qui ne compte pas ne paie rien** : la boucle est compilée une fois par observateur, et celle d'`Unwatched` ne contient ni appel ni
  branche ([le coût nul](../../../../../native/cyberpunk/src/count/mod.rs)). Compter coûte environ 6 % du débit ([la mesure](speed.md#compter)).
- **Une réponse imposée n'est pas un choix** : la boucle signale un choix (`choosing`) et une réponse jouée (`answered`) par deux appels, et
  une réponse [imposée](#ce-qui-est-impose) ne fait que le second.
- **La recherche se compte des deux sièges**, sur les notes que sa réponse porte : une réponse sans note n'a pas été cherchée, et une partie sans
  `mcts` ne paie que cette lecture.
- **La main de départ se lit dans l'état que laissent deux pas**, `shuffle_and_draw` (7.9.1) et `mulligan_redraw` (7.9.3.3) : gardée quand le
  second n'a pas lieu pour ce siège, que le mulligan soit choisi ou imposé.

<a id="les-values-d-une-partie"></a>
### Les values d'une partie — `count/values.rs`

[`values`](synthesis.md#values), pour une partie et ses deux sièges ([E16/2.1](../../../../../docs/tasks/cyberpunk/E16-values/2.1-le-releve-des-values-d-une-partie.md)).
[Une campagne](#une-campagne) les additionne par variante et par position quand sa configuration les demande.

- **Un tour est fini quand le suivant commence** : le relevé se prend sur l'état que laisse `begin_turn` (8.18). Une partie gagnée avant ce pas,
  même à l'ouverture de l'overtime (8.17), ne laisse rien pour son dernier tour.
- **« Peut attaquer » se demande à `turn/attack_rules.rs`** (`able()`), à chaque demande `main_phase`. L'offre d'une attaque y juge
  l'attaquant, puis la cible ; `able()` rend les Units que la première moitié accepte, contre un genre de cible au moins. Une Unit compte
  donc même sans rien à attaquer ([E16/2.3](../../../../../docs/tasks/cyberpunk/E16-values/2.3-la-power-d-une-unit-sans-cible.md#livree)).
- **Sa Power** est celle avec laquelle elle attaque ou attaquerait (`turn/power.rs`, `summed()`) : la Power courante, lue comme si
  elle venait de déclarer une attaque. Elle est relue après chaque pas et chaque réponse, jusqu'à `end_of_turn_effects` (8.16.2) : elle vaut ce que l'Unit
  avait juste avant, ou la dernière vue sur le field si elle l'a quitté. Une Unit compte une fois, même si elle attaque deux fois.
- **Deux genres de bonus de Power** (ADR 0910, points 17 à 20). Un bonus **systémique** compte dès que l'Unit peut attaquer : « while
  attacking », ou celui que son propre {Attack} lui donne. Le second suit sa condition **du moment**, même après l'attaque : `effect/attack_bonus.rs`
  retire d'une copie de l'état le bonus déjà reçu, puis y résout la ligne {Attack} par le code d'une vraie attaque
  ([E16/2.4](../../../../../docs/tasks/cyberpunk/E16-values/2.4-la-power-d-un-bonus-declenche-par-l-attaque.md#livree)). La value s'écarte là de la Power du jeu, où le bonus reçu reste jusqu'à la fin du tour. Un bonus
  **non systémique**, « while fighting », ne compte pas.
- **Les €$** sont ceux payés pendant le tour, comptés comme `eddiesSpent`, plus ceux que `pay::Payment` dit encore payables.
- **Les cartes reçues** sont celles qui entrent dans la main, d'un état au suivant ; avant le premier tour, la main elle-même.
- **Relever est un second observateur** : `play_counted()` ne le paie pas. Le demander coûte environ 13 % de plus par partie comptée
  ([la mesure](../../../../../docs/tasks/cyberpunk/E16-values/2.1-le-releve-des-values-d-une-partie.md#mesures)).

<a id="les-capacites"></a>
## Les capacités d'une carte et le registre du moteur — `effect/ability.rs`, `coverage/`

**Le moteur lit les capacités d'une carte de son CardAst**, jamais de son texte, par le port
[`effect/ability.rs`](../../../../../native/cyberpunk/src/effect/ability.rs) : une carte rend ses lignes dans l'ordre imprimé
(`effect/ability.rs` — genre, règle, mots-clefs, porteur d'un Gear, capacité : déclencheurs, `{Quick}`, coût,
modifications de coût, condition, effets), chaque nœud d'effet typé par son genre, son verbe, sa modalité et son lien,
le reste du nœud gardé tel quel ([la lecture](../../../../../native/cyberpunk/src/cards/ast.rs)).
`cards/mod.rs` lit les artefacts de `Resources/Knowledge/CardAst/` (ignorés par git) et **ne recompile
jamais** : un artefact absent, d'un autre schéma que `1.6` ou d'une valeur hors vocabulaire lève en nommant la carte.
`cyberpunk:ast:generate` les écrit : `make db`, `make db-test` et `make db-e2e` le lancent ; la mesure
(`cyberpunk:game:measure`) et les tests les lisent sur disque, un worktree neuf lance `make cyberpunk-ast-generate`.
Un cas de scénario écrit ses cartes dans [un livre](scenario.md#cartes).

<a id="le-registre"></a>
**Le registre du moteur** est suivi, `resources/engine-coverage/cyberpunk_tcg.json` : chaque carte, chaque ligne
`executed`, `skipped` ou `not_ability` (ambiance, rappels), un total par Set. **Le moteur Rust l'écrit**
([`coverage/register.rs`](../../../../../native/cyberpunk/src/coverage/register.rs)), et il est **dérivé** : de ce
qu'une ligne porte (une capacité par dimension — genre, déclencheur, événement, mot-clef, nœud, condition, verbe, durée)
et de ce que ses gestionnaires **déclarent exécuter**
([`effect/handlers.rs`](../../../../../native/cyberpunk/src/effect/handlers.rs)) ; une ligne n'est `executed` que si
tout ce qu'elle porte l'est, sinon elle nomme une cause d'un vocabulaire fermé
([les causes](../../Service/MechanicsBacklog/RegisterCause.php#les-causes)). Une ligne dont toutes les capacités sont
déclarées mais qu'un gestionnaire ne lit pas dans sa forme (un champ du nœud, `difference`, `forEach`) est sautée par la
cause `form`, le champ nommé. Les options d'un choix ont l'état de la ligne qui l'offre.
`make cyberpunk-engine-coverage` le réécrit des cartes de `native/cyberpunk/data/cards.json`, et
`make cyberpunk-engine-coverage-check` rougit quand il n'est plus celui que le Rust calcule, en nommant les cartes ;
`ARGS="--set=…"` ne règle que ce qui s'affiche.

<a id="le-backlog"></a>
**Le backlog des mécaniques se lit du registre et de rien d'autre** : `Service/MechanicsBacklog/CyberpunkMechanicsBacklog`
implémente `MechanicsBacklogInterface`, une ligne par Set et par capacité non exécutée (`mechanic` la capacité,
`family` le Set, `detail` la cause), ordonnée Set par Set puis par plafond ([le grain](../../Service/MechanicsBacklog/RegisterBacklog.php#le-grain)) ;
`make mechanics-backlog GAME=cyberpunk_tcg` le sert. Un registre qui exécute toutes ses lignes rend un backlog vide,
qui est une réponse et non « ce jeu ne sait pas répondre » ; le registre suivi rend une ligne, `unparsed` du Set
« Edgerunners: Burn Bright », ses deux lignes attendant les règles de `[BREACH]` et `[CHROME X]` (ADR 0805).

<a id="les-effets"></a>
## Les effets — `effect/`

**Un déclencheur rempli rend une ligne en attente**, et seulement une ligne que le moteur exécute : ses capacités
déclarées (le registre) et chacun de ses nœuds lu par un gestionnaire ([devenir en
attente](../../../../../native/cyberpunk/src/effect/event/triggered.rs)), par [`Triggering`](../../../../../native/cyberpunk/src/turn/triggering.rs)
au moment du mot-clef : `{PLAY}` d'une Unit, d'un Gear ou d'une Legend jouée au field (`turn/play.rs`, 11.24.2 —
une Legend appelée ne le déclenche pas, FAQ A27) ; `{CALL}` à l'appel, en phase principale comme en réaction
(`turn/call.rs`, 11.22.2) ; `{ATTACK}` à la déclaration (`turn/attack.rs`, 11.25.2.2), résolu avant la React
Step ; `{DEFEATED}` d'une pièce vaincue au combat et des Gears qu'elle porte (`Fight`, 11.23.2), lu de la
carte au trash avec la Power du field (10.10.1, 11.23.3). Une ligne à deux mots-clefs se déclenche à chacun (10.17.1).
**Le texte d'un Program joué** (4.14) rend en attente chacune de ses lignes exécutées, la carte payée n'étant dans
aucune zone tant que ses effets la tiennent (4.14.2, [un Program joué](../../../../../native/cyberpunk/src/turn/program.rs)),
puis sur le dessus du trash de son propriétaire au dernier `finish_effect` ; son coût modifié par une ligne lue est ce
qu'offre et paie `play_program` ([le coût d'un Program](../../../../../native/cyberpunk/src/effect/persistent/cost.rs)).
La demande ouverte se ferme (10.11.1) et les pas des effets passent avant ceux du tour ([le moteur des
effets](../../../../../native/cyberpunk/src/effect/engine.rs)). Une ligne qu'un gestionnaire ne lit pas reste
sautée et comptée, entière (ADR 0692).

| Pas imposé (`EffectStep`) | Règles | Ce qu'il fait | Ce qu'il rend |
|---|---|---|---|
| `ask_effect_order` | 10.12, 10.13 | le siège servi a plusieurs effets en attente : `order_effects` | `effects` |
| `open_effect` | 10.11.3, 10.2, 10.16.1.1 | son seul effet en attente se résout ; sa condition de tête lue maintenant, fausse il ne fait rien | `effect`, `card`, `printed`, `line`, `condition` |
| `ask_choice` | 2.1.1, 10.31, 10.31.2, 10.31.3 | l'instruction suivante demande d'abord `optional_effect`, `choose_number` ou `choose_targets` | `effect`, `at`, `request` |
| `resolve_instruction` | 10.2, 10.2.1, 10.3.3, 10.6, 10.7 | l'instruction faite par son gestionnaire, ou passée (lien, condition, aucun choix légal) | `effect`, `at`, `verb` et `done`, ou `passed` |
| `finish_effect` | 10.11.3, 10.2.5, 4.14.2 | plus d'instruction : l'effet cesse de se résoudre, un Program qu'il tenait entre au trash | `effect`, `card`, `printed`, `program` |
| `resume_main_phase` | 10.11.1, 8.10 | plus rien en attente en phase principale : la demande `main_phase` rouverte | — |
| `resume_react_step` | 9.11, 9.7 | plus rien en attente pendant la React Step d'une attaque : la demande `react` rouverte au défenseur | — |

**La file** ([la file](../../../../../native/cyberpunk/src/effect/queue.rs)) sert le siège qui résout (`effects.resolver`)
tant qu'il a un effet en attente, nouveaux compris (10.14.1), sinon le joueur du tour, puis son Rival (10.13) ; un
effet en attente pendant une résolution attend sa fin (10.14). **L'exécuteur**
([l'exécuteur](../../../../../native/cyberpunk/src/effect/executor.rs)) prend une instruction par pas, à la place
`effects.resolving.next` ([les places](../../../../../native/cyberpunk/src/effect/paths.rs)) : une place passé la dernière
instruction dit qu'il ne reste rien. Une réponse à une demande d'effet écrit sa liaison et ferme la demande, le pas
suivant reprenant l'instruction ([les réponses](../../../../../native/cyberpunk/src/effect/answers.rs)). **Ce qui s'exécute
est ce qui est enregistré** ([les gestionnaires](../../../../../native/cyberpunk/src/effect/handlers.rs)) : un
gestionnaire par verbe ([`draw`](../../../../../native/cyberpunk/src/effect/zone_verbs.rs) et les verbes de la main et du deck, `discard`,
`trash`, `add`, `search`, `look_at`, `reveal`, `bottom_deck`, `return` ; les verbes du terrain, `give`,
`gain_power`, `lose_power`, `defeat`, `spend`, `ready` ; les verbes des Gigs, `adjust`, `increase`, `decrease`,
`set`, `swap`, `reroll`, `steal`, et `move` d'un Gear), par condition
([`compare`](../../../../../native/cyberpunk/src/effect/condition.rs)), par déclencheur
([`{PLAY}`](../../../../../native/cyberpunk/src/effect/event/triggered.rs), `{CALL}`, `{ATTACK}`, `{DEFEATED}`), et `effect/handlers.rs::declared()` en est
dérivé. **La Power courante a un seul lecteur**, [`turn/power.rs`](../../../../../native/cyberpunk/src/turn/power.rs) :
l'imprimée, les Gears et les effets à durée de `effects.lasting`, recalculée à chaque lecture (3.17.2) ; un effet
`this_turn` finit à `end_of_turn_effects` (8.16.2), `until_your_next_turn` à `start_of_turn_effects` du tour
suivant de son contrôleur (8.6.2.1), et une pièce qui quitte le field en sort ([les
durées](../../../../../native/cyberpunk/src/effect/lasting.rs)). **Une valeur de dé reste entre 1 et ses faces** (6.3.3) : l'offre
de « up to N » ne sert que les nombres qu'elles permettent, 0 compris, le dé demandé avant le nombre (10.32), un
`adjust` signé ([l'ajustement](../../../../../native/cyberpunk/src/effect/gig_values.rs)) ; **en overtime, sept Gigs
gagnent aussitôt après l'instruction qui les donne** (1.11, [`OvertimeWin`](../../../../../native/cyberpunk/src/turn/overtime.rs)),
et un vol par effet est un vol dont les déclencheurs sont sautés (11.5.1.7). **Un choix** (10.31) demande
`choose_option` à son choisisseur, chaque option offerte (FAQ A79), « both » résolvant ses options dans l'ordre
imprimé ; **un déclencheur créé** (`delayed`) entre dans `effects.delayed`, se déclenche à `end_of_turn_triggers`
(8.16.1) ou expire ([les nœuds](../../../../../native/cyberpunk/src/effect/executor.rs),
[les déclencheurs créés](../../../../../native/cyberpunk/src/effect/delayed.rs)) ; un « may … instead » se demande
avant l'instruction qu'il remplacerait ([l'exécuteur](../../../../../native/cyberpunk/src/effect/executor.rs)). **Un effet
activé** (`activate`, 8.14, 10.20) paie ses coûts dans l'ordre imprimé — `N €$`, puis `{Spend}` sa carte — et s'ouvre
aussitôt, avant ce que ses dépenses ont rendu en attente (11.19.3.1), la phase principale rouverte quand tout est
résolu ([activer un effet](../../../../../native/cyberpunk/src/turn/activate.rs)). Le pas a sa vue ([les effets](../../../../../native/cyberpunk/src/step/view.rs)) ; la mesure compte
les effets exécutés à côté des sautés ([`measure.md`](measure.md#effets-executes)). **Un déclencheur écrit en
clair** (« When … », « The first time … each turn », « At the start / end of your turn ») est entendu là où le moteur
émet son événement, un seul endroit chacun ([les événements](../../../../../native/cyberpunk/src/turn/triggering.rs),
[qui entend](../../../../../native/cyberpunk/src/effect/event/hearing.rs)), une fois par occurrence (10.16.3), une première fois
marquée dans `effects.oncePerTurn` jusqu'à `begin_turn`. **Un effet persistant** (10.22) s'applique tant que sa
source est active — face visible sur le terrain ou dans la zone des Legends, la ligne d'un Gear chez son porteur
(11.9.4) — et sa condition tenue, relu à chaque lecture et jamais stocké : sa Power par ce même lecteur, ses
permissions et interdictions d'attaque par l'offre (`can't` l'emporte, 2.6), le coût qu'il modifie par l'offre et le
paiement d'un même lecteur ([les persistants](../../../../../native/cyberpunk/src/effect/persistent/reader.rs),
[les formes](../../../../../native/cyberpunk/src/effect/persistent/forms.rs)). **Un remplacement** (« *would … instead* »,
10.24) s'applique avant l'action et à sa place, au point unique où elle se fait — la défaite d'un combat ou d'une
instruction, le vol d'un Gig —, résolu comme un effet ouvert aussitôt, le facultatif demandé au siège affecté (10.26),
l'impossible fini sans rien faire (10.27), les obligatoires d'abord (10.28), jamais deux fois sur la même action
(10.29.1) ; l'action remplacée n'a pas lieu et rien ne l'entend ([les remplacements](../../../../../native/cyberpunk/src/effect/replacement.rs)).
**Un Program joué par « Bottom-deck it after you play it »** (11.15.3) part sous le deck de son propriétaire au dernier
`finish_effect` de ses lignes, jamais au trash (FAQ A160 ; [après l'avoir
joué](../../../../../native/cyberpunk/src/effect/zone_verbs.rs)) ; **le porteur d'un Gear vaincu** est lié à
l'effet de son {Defeated} (`triggers.N`, [le porteur vaincu](../../../../../native/cyberpunk/src/effect/designated.rs)) ;
`equip` resserre le porteur que le jeu du Gear demande, `sell` vend face cachée et prête (11.12.2.1) — [ADR
0711](../../../../../docs/adr/0711-le-porteur-d-un-gear-vaincu-et-le-program-envoye-sous-le-deck-sont-deux-places-du-contrat-1-14.md),
[la fiche](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md#livree).

<a id="les-mots-clefs"></a>
**Les mots-clefs d'effet** (11.26 à 11.30) s'appliquent chacun par sa règle, lus du CardAst — imprimés, hérités d'un
Gear, donnés pour un temps (`effects.lasting`, sans montant) ou tenus par une ligne persistante
([le lecteur](../../../../../native/cyberpunk/src/effect/persistent/reader.rs)) : `{Adrenaline}` lève le Lag d'une attaque,
les autres critères tenant (11.27.2) ; `{Blocker}` laisse le défenseur dépenser une Unit ready du field pour devenir la
cible (9.9, 11.28, [`Block`](../../../../../native/cyberpunk/src/turn/react.rs)), ce qui émet `spend` puis « *uses {Blocker}* » ;
`{Go Solo}` paie le coût d'une Legend face visible du Legends area, elle-même comprise, et la pose ready au field, en
Lag et pouvant attaquer ce tour (11.29.1, [`turn/play.rs`](../../../../../native/cyberpunk/src/turn/play.rs)), une Legend envoyée en
main, au deck ou au trash étant retirée du jeu (4.4.1, [`effect/zone_verbs.rs`](../../../../../native/cyberpunk/src/effect/zone_verbs.rs)) ;
`{Quick}` joue un Program ou active un effet en React Step — une carte face visible au field, ou une Legend face
visible du Legends area ([ADR 0801](../../../../../docs/adr/0801-le-quick-d-une-legend-du-legends-area-s-offre-en-react-step-la-faq-fait-foi.md),
FAQ A107) et le Gear qui lui est équipé, son porteur dépensé ([ADR 0810](../../../../../docs/adr/0810-le-quick-d-un-gear-equipe-a-une-legend-du-legends-area-s-offre-en-react-step.md),
[`turn/react_rules.rs`](../../../../../native/cyberpunk/src/turn/react_rules.rs)) —, puis
`resume_react_step` rouvre la step (9.10, 11.30, [`turn/react_rules.rs`](../../../../../native/cyberpunk/src/turn/react_rules.rs)).

<a id="jouer-par-un-effet"></a>
**Un effet qui joue ou appelle une carte** passe par le geste du tour, jamais par une seconde écriture : `play`
(11.7.2, 11.7.3) la retire de la main, du trash ou du deck et l'entre par
[`turn/play.rs::by_effect()`](../../../../../native/cyberpunk/src/turn/play.rs) — un Program tenu hors de toute zone le
temps de son texte (4.14.2), un Gear à un porteur ami choisi à `effects.N.holder` (4.10.2), une Unit au field en Lag,
« *when you play* » entendu (FAQ A142) —, une carte invalide n'étant pas jouée (11.7.1.1) ; un `play` qui n'est pas
« *for free* » n'offre que les cartes que son siège peut payer, à leur coût modifié
([`effect/targets.rs`](../../../../../native/cyberpunk/src/effect/targets.rs), ADR 0707) ; `call` retourne une Legend
face cachée du Legends area par [`turn/call.rs::flipped()`](../../../../../native/cyberpunk/src/turn/call.rs), son orientation
gardée et son `{CALL}` déclenché (11.14.1), une fois par tour (11.14.2, FAQ A209, A274). Le coût d'une carte qu'une
instruction a désignée se compare (« *its cost* », `effect/condition.rs`).

<a id="les-formes-ecrites"></a>
**Les formes des verbes écrits** se lisent dans la classe commune qui les sert, jamais pour une carte : une pièce
comparée à une autre ou à un dé (« *less power than a friendly Unit* », « *the value of a friendly d20* »), existentielle,
par [la référence](../../../../../native/cyberpunk/src/effect/targets.rs) ; un Eddie ami ; « *for each* » multipliant la
cible choisie (une paire de valeurs, un Gig min) ; le Gig mesuré d'une « *power equal to a friendly max Gig* », demandé
à `effects.N.measured` ([le rôle mesuré](../../../../../native/cyberpunk/src/effect/asked.rs)) ; « *each player* »
répondant siège par siège, le joueur du tour d'abord (10.33, [chaque joueur](../../../../../native/cyberpunk/src/effect/asked.rs)) ;
la mémoire d'un Program, une ligne lisant ce qu'une ligne plus tôt a lié (4.14.2, [la mémoire](../../../../../native/cyberpunk/src/turn/program.rs)) ;
« *choose a card type* » ([`choose`](../../../../../native/cyberpunk/src/effect/choice_verbs.rs)) ; « *steals 1 fewer Gig* »,
compté partout où un vol se compte ([moins de Gigs](../../../../../native/cyberpunk/src/effect/gigs.rs)).
La cible d'un `ready`, ou d'un `spend` qui n'est pas celui d'une pièce rivale, n'est jamais une carte déjà ainsi tournée
(10.5) ; « *Spend a rival Unit* » offre toute Unit rivale, prête ou déjà dépensée, celle-ci n'étant pas dépensée de
nouveau et recevant la suite de l'effet ([le filtre](../../../../../native/cyberpunk/src/effect/targets.rs), [ADR
0803](../../../../../docs/adr/0803-spend-a-rival-unit-peut-choisir-une-unit-deja-depensee.md)).

<a id="une-carte-face-cachee"></a>
**Une carte face cachée du Legends area ou de l'Eddies area n'a que son dos** (3.4.1,
[ADR 0921](../../../../../docs/adr/0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md)) : une
cible, un compte ou une condition qui décrit des pièces n'y lit ni classification, ni coût, ni power, et pour seul type qu'elle est une Legend. « *Ready up to 2 MERC Legends* » n'offre
donc que les MERC face visible. Ce qui ne lit pas la carte reste ouvert : la dépenser comme 1 €$ (5.7.2), l'appeler (11.14.1.1), la compter ou la choisir comme Legend, la regarder. Une
carte qu'un effet vient de faire regarder se lit, elle, comme cet effet le dit (*Arasaka Emergency Radioport*)
([le filtre](../../../../../native/cyberpunk/src/effect/targets.rs)).

<a id="les-interdictions-a-duree"></a>
**Une interdiction, une permission ou une obligation à durée** (`cannot`, `can`, `must` : « *can't attack until your
next turn* », « *can attack rival Units this turn* », « *must attack next turn if it can* ») n'accomplit pas son verbe :
[`effect/choice_verbs.rs`](../../../../../native/cyberpunk/src/effect/choice_verbs.rs) écrit un effet à durée sans montant sur les
pièces qu'elle nomme, qui survit à sa source (10.23, FAQ A58, A294), et
[`Restrictions`](../../../../../native/cyberpunk/src/turn/restrictions.rs) le lit au ready, à l'attaque, au passage
du tour, au vol — celui d'une attaque et celui d'un effet, qui n'offrent ni l'un ni l'autre un Gig interdit (11.5.1.3, FAQ A61,
[ADR 0904](../../../../../docs/adr/0904-un-gig-interdit-de-vol-n-est-pas-offert-douze-fils-au-plafond-la-forme-d-une-main-par-types.md)) — et à la défaite d'un combat, « *can't* » l'emportant (2.6). « *The next time this Unit attacks this
turn* » finit à cette attaque ([`effect/lasting.rs::attacked()`](../../../../../native/cyberpunk/src/effect/lasting.rs)) ; « *these effects* » donnés à
une Unit sont tenus par elle ([`GivenEffects`](../../../../../native/cyberpunk/src/effect/executor.rs)) ; une condition qui
regarde le tour en arrière (« *unless you played a Program this turn* ») lit la marque que son événement écrit
([`effect/condition.rs`](../../../../../native/cyberpunk/src/effect/condition.rs)) ; « *This effect costs -1 €$
for each …* » se compte au paiement d'une activation
([`ActivationCost`](../../../../../native/cyberpunk/src/turn/activate_rules.rs)). « *The next time a friendly Unit
loses a fight this turn* » attend l'Unit choisie à la résolution
([`Awaited`](../../../../../native/cyberpunk/src/effect/event/awaited.rs)), et « *the next time a rival Unit fights this turn,
it doesn't defeat …* » est une borne écrite sur l'Unit choisie, tenue pendant ce combat
([`effect/executor.rs`](../../../../../native/cyberpunk/src/effect/executor.rs), ADR 0702).
Un persistant qui change un geste — un combat gagné, un blocage interdit, un appel gratuit, le premier Gear d'une
sorte moins cher chaque tour, « *your next Program* » — se lit là où le geste se fait
([`effect/persistent/gestures.rs`](../../../../../native/cyberpunk/src/effect/persistent/gestures.rs)), et plusieurs remplacements de même sorte sur une
action se demandent au joueur affecté
([`effect/replacement.rs`](../../../../../native/cyberpunk/src/effect/replacement.rs), ADR 0710).

<a id="le-voleur-parti"></a>
**Le voleur parti avant que son effet ne vole reste le voleur**, lu comme il était juste avant son départ (10.10.1). Deux
cartes volent par un effet : Gorilla Arms, dont le voleur est l'Unit que le déclencheur a vue voler, le Gear parti avec elle
(11.6.3), et Appetite for Destruction, dont le voleur est l'Unit qui a gagné le combat. Quand la pièce quitte le plateau,
sa zone et sa Power, Gears et bonus à durée compris, s'écrivent sur l'effet qui attend
([`thief`](state.md#thief)). Les interdictions de vol la couvrent encore, une Legend du terrain comme une Unit (4.2.1) : un
Gig protégé n'est pas offert, le nommer est refusé (11.5.1.3). « *When a friendly Unit steals…* » entend ce vol, et une
condition sur la Power du voleur, celle de Rogue Amendiares: Queen of the Afterlife, lit la dernière. Un Gear parti seul
laisse pour voleur son Unit restée sur le plateau, avec sa Power courante ; vaincu à la React Step, avant le vol, il ne se
déclenche pas : l'Unit vole une fois
([ADR 0906](../../../../../docs/adr/0906-le-vol-d-un-effet-garde-pour-voleur-l-unit-partie-gorilla-arms-s-aligne-sur-la-regle.md),
[ADR 0907](../../../../../docs/adr/0907-la-derniere-power-et-la-zone-du-voleur-parti-se-stockent-l-etat-monte-en-1-17.md),
[`steal_by_effect.rs`](../../../../../native/cyberpunk/tests/steal_by_effect.rs)).

La livraison et ses doutes :
[cyberpunk E8/2.12](../../../../../docs/tasks/cyberpunk/E8-moteur/2.12-la-file-des-effets-en-attente-et-l-executeur.md#livree),
[E8/2.13](../../../../../docs/tasks/cyberpunk/E8-moteur/2.13-les-declencheurs-a-mot-clef.md#livree),
[E8/2.14](../../../../../docs/tasks/cyberpunk/E8-moteur/2.14-les-verbes-de-la-main-et-du-deck.md#livree),
[E8/2.15](../../../../../docs/tasks/cyberpunk/E8-moteur/2.15-la-power-derivee-les-effets-a-duree-et-les-verbes-du-terrain.md#livree),
[E8/2.16](../../../../../docs/tasks/cyberpunk/E8-moteur/2.16-les-verbes-des-gigs.md#livree),
[E8/2.17](../../../../../docs/tasks/cyberpunk/E8-moteur/2.17-les-textes-de-program-et-les-choix.md#livree),
[E8/2.18](../../../../../docs/tasks/cyberpunk/E8-moteur/2.18-les-declencheurs-ecrits-en-clair.md#livree),
[E8/2.19](../../../../../docs/tasks/cyberpunk/E8-moteur/2.19-les-effets-actives-et-leurs-couts.md#livree),
[E8/2.20](../../../../../docs/tasks/cyberpunk/E8-moteur/2.20-les-effets-persistants.md#livree),
[E8/2.21](../../../../../docs/tasks/cyberpunk/E8-moteur/2.21-les-remplacements.md#livree),
[E8/2.22](../../../../../docs/tasks/cyberpunk/E8-moteur/2.22-les-mots-clefs-d-effet.md#livree),
[E8/2.23](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23-le-corpus-entier.md#livree),
[E8/2.23.1](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.1-les-formes-des-verbes-ecrits.md#livree),
[E8/2.23.2](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.2-l-attaque-par-un-effet-et-les-interdictions-a-duree.md#livree),
[E8/2.23.3](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.3-les-evenements-et-les-conditions-restants.md#livree),
[E8/2.23.4](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.4-les-persistants-et-les-remplacements-restants.md#livree).

## Ce que le moteur ne fait pas encore

Une partie entière se joue avec les seuls effets que les gestionnaires lisent ([les effets](#les-effets)) — une
ligne à mot-clef dont les verbes touchent la main, le deck, la Power, le terrain et les Gigs ; tous les autres sont sautés et comptés. Les déclencheurs d'événement, les verbes, conditions,
genres de ligne et les formes que les gestionnaires ne lisent pas encore viennent par le palier C, chacun par la
[boucle](#la-boucle) ; une concession
pendant la mise en place est refusée, le Core n'ayant aucune transition de `setup` à `finished`. Ce que l'état ne
porte pas est nommé là où il entrera — sur la carte (Legend connue : [`CardInstance`](../../../../../native/cyberpunk/src/state/model.rs)) —,
par une version du contrat d'état.
