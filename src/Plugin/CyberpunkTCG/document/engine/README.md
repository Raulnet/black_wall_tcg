# Le moteur de Cyberpunk TCG

Le point d'entrée du moteur de ce plugin : ce qui existe, où le lire, et ce qu'il ne fait pas encore. Le chantier est
[cyberpunk E8](../../../../../docs/tasks/cyberpunk/E8-moteur/README.md) ; chaque fiche livrée y garde son récit et ses
mesures, celui-ci ne garde que l'état courant.

## Deux couches, un seul sens d'import

`Game/` est le moteur **pur** : des objets immuables, testables sans base, qui n'importent ni Doctrine, ni Symfony, ni
le Core, ni un autre plugin ([ADR 0662](../../../../../docs/adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md),
[ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)). Le branchement sur les
sessions du Core vit sous `Service/GameSetup/` et importe `Game/`, jamais l'inverse. Le garde est un test,
`tests/Plugin/CyberpunkTCG/Game/GameLayerGuardTest.php`, qui lit les jetons de chaque fichier de `Game/`.

Une partie : deux joueurs, une manche, sans side deck ([ADR 0664](../../../../../docs/adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).

<a id="l-etat"></a>
## L'état d'une partie — `Game/State/`

| Objet | Ce qu'il porte | Règles |
|---|---|---|
| `GameState` | les deux sièges, le tour, le siège actif, la phase (`start`, `main`, `end`) et le dernier pas imposé qu'elle a pris, le premier joueur, la graine, le compteur de hasard, la demande ouverte, l'attaque en cours, l'overtime et ce qui y mène, le résultat | 7.5.2, 8.1, 8.1.1, 8.4.1, 8.6, 9.4, 1.11.1, 1.13 |
| `SeatState` | les neuf zones d'un siège, sept de cartes et deux de dés, chacune une liste ordonnée ; la carte vendue et la Legend appelée ce tour | chapitre 05, 8.11.1, 8.12.1 |
| `ZoneKind` | une zone : sa règle, publique ou cachée, de cartes ou de dés, contrôlée ou non, ready/spent ou non | 1.7.2, 5.3, 8.6.3 |
| `CardInstance` | une carte de la partie : son identité, la carte du corpus, son propriétaire, ready ou spent, sa face, le Lag, la carte qui la porte si c'est un Gear équipé | 1.7, 5.6 → 5.9, 11.3, 11.9 |
| `GigDie`, `DieIdentity` | un dé de Gig : son propriétaire, sa forme, sa valeur — toujours une, de 1 au nombre de ses faces ; le dé sans sa valeur | 6.1, 6.3, 7.2 |
| `Attack`, `AttackStep` | l'attaque en cours : l'attaquant, la cible (une Unit, ou `null` pour le Gig area), l'étape, les dés choisis pour le vol | 9.3, 9.4, 11.5.1.4 |
| `GameResult`, `GameEnd` | la fin de la partie : le vainqueur, `null` pour une égalité, et la cause | 1.10 → 1.17 |
| `Request\PendingRequest` | la demande ouverte, une au plus : le siège qui doit répondre et ce qu'on lui demande | 7.5.2, 7.9.2, 8.6.5.1, 8.10, 9.7, 11.5.1.4 |
| `Effect\Effects` | les effets de la partie (1.5) : la file des effets en attente dans leur ordre d'arrivée, l'effet en cours de résolution et où il en est, les effets à durée, les déclencheurs créés par un effet, les premières fois du tour passées ([la forme](state.md#effects)) | 10.11, 10.2, 10.10.1, 10.23 |
| `GameStateInvariants`, `TurnInvariants`, `RequestInvariants`, `EffectInvariants` | le vérificateur : six dés par siège, chaque dé du Fixer à sa valeur maximale, une identité une fois, les cartes d'un deck conservées d'un état à l'autre, la demande ouverte à son moment ; le Lag, les Gears, les deux actions d'une fois par tour, l'attaque, l'overtime et le résultat ; les effets | 6.1.1, 7.2, 1.7.3, 7.4, [les autres](../../Game/State/TurnInvariants.php), [ceux des effets](../../Game/State/EffectInvariants.php) |

**L'état ne stocke que ce que rien ne redérive** : ni Street Cred, ni nombre d'Eddies, ni compte de cartes, ni
contrôleur, ni Power, ni compte de Gigs — ils se lisent des zones ([`GameState`](../../Game/State/GameState.php)). L'index 0 d'une zone a un sens par
zone : le dessus d'une pile, la Legend la plus à gauche ([`ZoneKind`](../../Game/State/ZoneKind.php)).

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
## Le deck d'une partie et l'état d'origine — `Game/Card/`, `Game/Deck/`, `Game/Setup/`

| Objet | Ce qu'il fait | Règles |
|---|---|---|
| `Card\PrintedCorpus` | le port du corpus imprimé : une carte par sa clef (`card()`) ou par `Nom: Sous-titre` (`named()`, casse ignorée) | — |
| `Card\TrackedPrintedCorpus` | ce port, et celui des caractéristiques, servis par le corpus suivi `Cards/cards.json`, sans base ; un nom porté par deux cartes est refusé | — |
| `Card\PrintedCard` | ce que le moteur lit d'une carte : sa clef, son nom, son sous-titre, son type, sa RAM et sa couleur | 3.9, 3.10, 3.20.1 |
| `Card\Characteristics` | ce qu'un tour lit d'une carte ([plus bas](#les-caracteristiques)) | 3.11, 3.12, 3.17.4, 4.1, 4.2.1 |
| `Card\CurrentPower` | la Power courante d'une Unit ou d'une Legend, dérivée de l'état à chaque lecture | 3.17.2, 2.10.1 |
| `Deck\GameDeckReader` | une liste → un `GameDeck` (trois Legends, le main deck, un exemplaire par entrée, dans l'ordre de la liste), ou `DeckRefused` | 7.1, 7.3 |
| `Deck\DeckRequirements` | les exigences de 7.3 sur un deck présenté, chaque `DeckFault` avec sa règle et ses lignes | 7.3 → 7.3.4 |
| `Setup\GameOrigin` | l'état d'origine : deux decks lus et une graine nullable, avant la mise en place | 7.4 |

**Une instance de carte porte la clef de la CARTE** — `PrintedCard::$slug`, aussi le nom de son artefact CardAst —,
jamais une impression : une ligne de liste se résout par `Nom: Sous-titre` vers la carte, comme à l'import
([ADR 0563](../../../../../docs/adr/0563-le-constructeur-de-deck-cyberpunk-l-ecran-tout-de-suite-standard-sideboard-la-carte-seule-le-constructeur-commun.md)).
**La section `sideboard` n'est lue que pour la limite d'exemplaires** : ses lignes se résolvent comme les autres et
ses exemplaires s'ajoutent à ceux du main deck sous 7.3.3, comme la checklist du constructeur les compte
([ADR 0676](../../../../../docs/adr/0676-la-limite-d-exemplaires-compte-le-deck-principal-et-le-sideboard-dans-le-moteur-comme-dans-le-constructeur.md)) ;
aucune n'entre dans la partie
([ADR 0664](../../../../../docs/adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).
Un refus porte toutes ses fautes ; une faute de la liste elle-même (ligne refusée par le parseur, titre absent, nom
inconnu du corpus) n'a pas de règle, une faute de 7.3 a la sienne.

**`Game/` reprend les services purs du plugin, pas la légalité du constructeur** : le parseur
`Deck/CyberpunkDeckListParser`, `Deck/CyberpunkCopyLimit` (7.3.1, 7.3.3) et `Deck/CyberpunkRamLimits` (3.20) sont
appelés tels quels ; `Deck/Legality/` lit des entités Doctrine et rend des lignes du Core, donc ses comptes sont
réécrits sur le port ([`DeckRequirements`](../../Game/Deck/DeckRequirements.php#ce-qu-il-reprend)).

**L'état d'origine est celui que les invariants acceptent** : rien n'est mélangé, pioché, lancé ni demandé — le main
deck dans sa zone et les trois Legends dans la leur, face cachée et ready, dans l'ordre de la liste ; les six dés au
Fixer, d20 en haut, chacun à sa valeur maximale ; le tour 0, aucune demande, aucun tirage fait sur la graine. Un dé ou
une Legend « pas encore posés » ne se disent pas : l'état n'a pas de zone hors du tapis
([`GameOrigin`](../../Game/Setup/GameOrigin.php#ce-que-l-etat-ne-sait-pas-dire)). Les identités sont `s{siège}-l{n}`
et `s{siège}-m{nn}`, numérotées dans l'ordre de la liste.

<a id="les-caracteristiques"></a>
**Ce qu'un tour lit d'une carte** passe par le port `Card\CharacteristicsReader`, que `Card\AbilityCharacteristics`
sert de deux sources ([les deux sources](../../Game/Card/AbilityCharacteristics.php#deux-sources)) : les champs de la
CARTE du corpus suivi (`TrackedPrintedCorpus::printed()`, `Card\CorpusCharacteristics`) — son type (4.1), son coût
(3.11 ; `null` pour le coût nul d'une Legend, 3.11.2, jamais 0), son Sell Tag (`is_eddiable`, 3.12), sa Power imprimée
(3.17.4 ; `null` pour un Program ou une Legend de coût nul) — et son CardAst ([les capacités](#les-capacites)) : s'il
imprime un texte, l'effet sauté et compté du palier B
([ADR 0692](../../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md)), un `{CALL}`
(11.22.1), un `{PLAY}` (11.24.1) et les déclencheurs d'une attaque (`Card\Trigger`).
`Characteristics::isUnitIn()` dit qu'une Legend est aussi une Unit sur le field (4.2.1) : tout texte de carte qui dit
« Unit » le lit là — cible, compte, interdiction, persistant, remplacement et déclencheur écrit en clair, la pièce d'un
événement portant sa zone ([`EventMatch`](../../Game/Effect/Event/EventMatch.php#une-legend-du-field),
[ADR 0802](../../../../../docs/adr/0802-une-legend-sur-le-field-est-aussi-une-unit.md)) ; une Legend du Legends area
n'en est pas une, et une Legend du field reste une Legend (FAQ A13). Une carte inconnue, ou que le
corpus ne sait pas décrire (un cinquième type, un coût nul hors d'une Legend, une Unit ou un Gear sans Power), lève en
la nommant quand un tour la lit ; le corpus se charge quand même, une liste restant lisible.
**La Power courante n'est jamais stockée** : `CurrentPower::of($state, $id)` la dérive à chaque lecture, la Power
imprimée plus celle de chaque Gear équipé à la carte dans la même zone (3.17.2, 11.9.1.3), un total négatif lu 0
(2.10.1) ; elle lève pour un Gear, un Program ou une identité qu'aucune zone ne tient.

<a id="demandes"></a>
## Les demandes et les actions légales — `Game/Request/`

À tout état, le moteur rend **une demande au plus** — `GameState::$request`, nullable —, le siège qui doit y répondre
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
| `steal` — « Choisissez les Gigs à voler » | 11.5.1.4 | `steal_gig` (11.5.1.4.2), un dé à la fois |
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
`Card\CharacteristicsReader` que `LegalActions::offer($state, $cards)` reçoit, servi par le corpus suivi
([les caractéristiques](#les-caracteristiques)). `Request\Turn\TurnOffer` croise ces caractéristiques avec les zones ; chaque famille d'actions est une
classe (`RollInRules`, `SellRules`, `CallRules`, `PlayRules`, `AttackRules`, `GestureRules`, `StealRules`) dont **la même
fonction** dit l'offre et le refus ([une seule définition](../../Game/Request/Turn/ActionRules.php#une-seule-definition)).
Une action dont le coût ne se paie pas en entier n'est pas offerte (11.1.2) ; **le paiement n'est pas un choix du
siège** : le kit le fait automatique, Eddies d'abord puis Legends (B4, B9, `pay()`), donc l'offre compte les €$
payables sans demander qui paie ([`Payment`](../../Game/Request/Turn/Payment.php#payable)). Les mots-clefs d'effet
ouvrent quatre actions, chacune sous sa règle et lue du CardAst ([les mots-clefs](#les-mots-clefs)) : `go_solo` en
phase principale, `block`, `react_play_program` et `react_activate` en React Step ; un effet activé n'est offert que
s'il s'exécute. Un dé se désigne `s0-d6`, le Gig area d'un siège `s1-gig`
([`Designation`](../../Game/Request/Designation.php)).

**L'identifiant d'une action est dérivé de son contenu** — son genre, puis ce qu'elle désigne (`go_first`,
`attack:s0-m12,s1-m03`) : il ne dépend ni de la graine ni d'un ordre de construction, et l'offre se trie par lui
([`LegalAction`](../../Game/Request/LegalAction.php)).

<a id="les-demandes-des-effets"></a>
**L'offre d'une demande d'effet lit aussi le CardAst** de la source de l'effet en cours (`Effect\EffectOffer`,
`LegalActions::offer($state, $cards, $abilities)`) : elle sert ses réponses dans un ordre écrit, jamais trié, la
première étant celle que prend `baseline` (ADR 0698), et dit sur quoi elle porte (`request.effect`) ; aucune option
légale, aucune demande (10.7). `activate` (`Turn\ActivateRules`) n'est offert que pour une ligne que le registre
exécute ([les capacités](#les-capacites)), son coût payable et son effet valide ([valide](../../Game/Request/Turn/ActivateRules.php#valide)),
« *Play … from your hand* » n'étant pas demandé (River Ward, FAQ A219, [ADR 0811](../../../../../docs/adr/0811-river-ward-s-active-sans-gear-jouable-en-main-la-faq-fait-foi.md),
[la forme](../../Game/Request/Turn/ActivateRules.php#jouer-depuis-la-main)), et seulement par une offre qui lit le CardAst. Les formes, les ordres et les refus :
[cyberpunk E8/1.8](../../../../../docs/tasks/cyberpunk/E8-moteur/1.8-les-demandes-d-effet.md#livree).

<a id="faits"></a>
## Les faits — `Game/Fact/`

Une réponse acceptée laisse un **fait** : le siège, le genre de la demande, l'option choisie (le genre de l'action et
ce qu'elle désigne) et l'identifiant de l'action. La partie se rejoue de son **origine et de ses faits** (`FactLog`),
chaque fait appliqué par un `FactApplier` à l'état qu'a laissé le précédent ; le hasard revient de la graine de
l'origine. Le fait ne porte ni ses conséquences ni les alternatives du siège : elles se relisent de l'état
([`Fact`](../../Game/Fact/Fact.php)).

<a id="le-hasard"></a>
## Le hasard — `Game/Chance/`

Le moteur ne tire son hasard que d'un port, `Chance` : **mélanger une liste** (7.6, 7.7.1, 7.9.3.2) et **tirer un
entier dans un intervalle** (7.5.1, et le jet d'un dé de Gig le jour où le palier B l'écrit, 6.3, 8.6.5.2). Deux
sources sont derrière, et une règle ne sait pas laquelle elle lit
([ADR 0665](../../../../../docs/adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) :

| Source | Partie | Ce qu'elle rend |
|---|---|---|
| `SeededChance` | à graine | une fonction pure de `GameState::$seed` et du rang du tirage : un générateur neuf par tirage, tiré de `sha256("{graine}:{rang}")` |
| `DeclaredChance` | sans graine | ce que la déclaration dit à ce rang (`DeclaredDraws`) ; lève `UndeclaredDraw` sur un rang non déclaré, `RefusedDraw` sur un ordre qui n'est pas une permutation de son entrée, un entier hors de l'intervalle ou un tirage de l'autre genre |

**Le rang d'un tirage est `GameState::$randomDraws`.** Chaque tirage rend un `Drawn` : `$state`, l'état avec un
tirage de plus, que l'appelant poursuit, et `$value`, ce qui a été tiré. Un état relu ou rembobiné retrouve donc les
mêmes tirages ; un tirage dont l'état rendu est jeté n'a pas eu lieu. `ChanceSource::for()` choisit la source une
fois, à la composition d'une partie : une graine tire d'elle-même, une partie sans graine de sa déclaration, et les
deux ensemble ou aucune sont refusés.

**Une déclaration dit un ordre par ses positions** (`DeclaredOrder`) : pour chaque place du nouvel ordre, dessus
d'abord, l'index dans la liste mélangée de ce qui y va. `PositionOrder` les écrit d'avance ; un ordre nommé par
cartes, ou réduit au dessus d'un deck, se résout contre la liste mélangée en implémentant `DeclaredOrder`
([son point d'extension](../../Game/Chance/DeclaredOrder.php)), et la permutation reste vérifiée par
`DeclaredChance`.

<a id="le-contrat-d-etat"></a>
## Le contrat d'état — `GameStateVersion`, `Schema/GameStateSchema`

Ce qu'un snapshot porte est `GameState::toArray()` tel quel, décrit clef par clef avec sa règle dans
[`state.md`](state.md). Sa version, `GameStateVersion::CURRENT`, s'écrit **à côté** du payload
(`game_snapshots.schema_version`), et la relecture `GameStateVersion::read()` lève `UnreadableState` sur une version ou
une valeur inconnue ; elle est pure, sous `Game/State/`. **La version courante est la 1.6**, qui porte le tour, ses
demandes et celles des effets, le pas pris dans la Start Phase ou le contrôle de fin de tour (`phaseStep`) et les effets (`effects`) ; un
payload d'une version précédente se relit exactement, chaque clef qu'il ne porte pas à sa valeur « rien encore »
([la relecture](state.md#version)). La forme est tenue par
`Resources/Schema/GameState.schema.json`, appliqué **hors de `Game/`** par `Schema/GameStateSchema` à travers le contrat
`JsonSchemaValidatorInterface` du Core ([la raison](../../Schema/GameStateSchema.php#couche)). Les versions du contrat
sont dans [`.agent/database.md`](../../.agent/database.md#versions).
<a id="le-contrat-http"></a>
**Le moteur Rust répond par un contrat HTTP versionné** : quatre routes de jeu, chacune rendant ce que `Referee` ou
`GameMeasure` rend ici, et six qu'E12 ajoute, toutes servies ; tout est écrit comme `json_encode()` l'écrit — [le contenu de Cyberpunk](http.md), [la forme
commune](../../../../../native/core/CONTRACT.md).

<a id="les-cas-de-scenario"></a>
**Un scénario d'un test du moteur s'écrit en un cas JSON rejouable sans PHP** : un état de départ, son livre de cartes, des
gestes et ce que le moteur en a rendu — [le format, et ce qu'il ne sait pas dire](scenario.md).

<a id="le-harnais-de-parite"></a>
**Le moteur Rust se mesure contre celui-ci par un harnais de parité** : `cyberpunk:rust:parity` rejoue les parties
mesurées, les parties de fixture et les parties déclarées du harnais
([ce qu'aucune autre ne joue](../../Native/Parity/ParityDeclarations.php#les-parties-declarees)), envoie au service chaque pas imposé, chaque offre, chaque réponse, chaque partie
entière, chaque origine, chaque décision et, à chaque état au repos, la concession de chaque siège, compare à l'octet, et réécrit le registre suivi `resources/engine-parity/cyberpunk_tcg.json`, une ligne par
pas, demande, action et verbe — [le code](../../Native/Parity/ParityHarness.php#le-harnais),
[la fiche](../../../../../docs/tasks/cyberpunk/E11-moteur-rust/1.6-le-harnais-de-parite-et-son-registre.md#livree).

**Et sur 1 620 parties de plus, jouées en entier** : `cyberpunk:rust:seeds` compare l'origine, les faits, la fin et l'empreinte de dix
graines par paire de listes avec `baseline`, dix avec `random` — [le résultat, et ce qu'il n'exerce pas](seeds.md),
[la fiche](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/3.1-les-graines-en-plus-comparees-a-l-octet.md#livree).

<a id="politiques"></a>
## Ce qui répond pour un siège CPU — `Game/Policy/`

La décision est découplée de la mécanique ([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
une politique lit une **vue**, l'offre de `Game/Request/` (la demande et la liste de ses actions légales), jamais
l'état — [`random`](#random) excepté —, et rend l'identifiant d'une de ces actions avec le nom de ce qui a répondu (`PolicyAnswer`). Elle choisit par
le **genre** de l'action, jamais par sa place dans la liste. Un test tient la frontière :
`tests/Plugin/CyberpunkTCG/Game/Policy/PolicyReadsAViewTest.php`.

| Objet | Ce qu'il fait | Règles |
|---|---|---|
| `CpuBehaviour` | la liste fermée des comportements d'un siège CPU, `baseline`, le défaut, et `random` ; `answer()` rend ce qu'un siège répond à une offre faite dans un état ; un nom inconnu lève `UnknownCpuBehaviour` | — |
| `SeatProfile` | le profil complet qu'un comportement désigne, une politique par genre de demande ([ADR 0087](../../../../../docs/adr/0087-un-behaviour-designe-un-profil-complet.md)) ; un genre sans politique lève `NoPolicyForRequest` avec son nom | — |
| `PolicyName` | les onze aveux nommés de `baseline`, un par genre de demande | — |
| `GivesAnswer` | l'aveu qui donne toujours la réponse de son nom : `go_first`, `keep_hand`, `end_react_step`, `apply_effect` | 7.5.2, 7.9.2, 9.12, 2.1.1 |
| `FirstDie` | le premier dé dans l'ordre des dés (le moins de faces d'abord, puis le siège du propriétaire) : `roll_smallest_gig`, `steal_first_gig` | 6.1.1, 8.6.5.1, 11.5.1.4.2 |
| `SellCallPlayActivateAttackPass` | `sell_call_play_activate_attack_pass`, la Main Phase dans l'ordre écrit : vendre, sinon appeler une Legend, sinon jouer une carte payable, sinon activer un effet, sinon attaquer (le Gig area d'abord), sinon passer | 8.10, 8.11.1, 11.14.2.1, 10.18, 9.3.2, 8.9 |
| `FirstServed` | la première action dans l'ordre que le moteur sert à une demande d'effet : `first_targets`, `first_option`, `first_arrived_effect` | 10.31.2, 10.31, 10.12 |
| `HighestNumber` | `highest_number`, le plus haut nombre offert, lu de sa désignation : « up to N » à N | 10.31.3 |
| `OrderedPolicy` | ce que partagent les politiques à ordre : l'offre de leur demande, et le dernier départage par identifiant | — |
| `RandomLegalAction` | `random_legal_action`, la réponse de `random` à toute demande : une action légale tirée par la graine et l'état ([`random`](#random)) | — |
| `PolicyAnswer` | l'action choisie et ce qui a répondu — le nom d'une politique, `random_legal_action`, ou `only_legal_action` | — |

<a id="random"></a>
**`random` tire une action légale à toute demande**, chacune de même chance
([E12/2.3](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.3-le-comportement-qui-joue-au-hasard-en-php-et-en-rust.md#livree)) :
il bloque, réagit, refuse un effet et prend un mulligan, ce que `baseline` ne fait jamais. Il est le seul à recevoir l'état, dont
il ne lit que la graine et l'empreinte ; son tirage est
[à lui](../../Game/Policy/RandomLegalAction.php#la-source), jamais un de ceux de la partie, et rien ne s'ajoute à l'état. Une partie
sans graine le refuse. Il est offert avec `baseline` là où le plugin liste ses comportements, écran de création compris
([ADR 0105](../../../../../docs/adr/0105-le-comportement-du-cpu-se-choisit-a-la-creation.md)).

**`baseline` commence, garde sa main, puis joue la première action légale dans un ordre écrit dans chaque politique**
([ADR 0663](../../../../../docs/adr/0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md),
[ADR 0693](../../../../../docs/adr/0693-baseline-joue-la-premiere-action-legale-dans-un-ordre-ecrit.md)) : aucun
seuil, aucun nombre, aucune lecture de la main. « Premier » ne dépend jamais de la place d'une action dans l'offre :
une carte, une Unit ou un porteur se rangent par l'ordre des octets de leur identité, un dé par son nombre de faces.
**`baseline` appelle une Legend et active un effet**
([ADR 0699](../../../../../docs/adr/0699-baseline-appelle-une-legend-et-active-un-effet.md)), **applique tout effet
facultatif et prend le premier choix servi**
([ADR 0698](../../../../../docs/adr/0698-baseline-applique-tout-effet-facultatif-et-prend-le-premier-choix.md)) ; une
demande d'effet est la seule où la place dans l'offre est l'ordre ([`FirstServed`](../../Game/Policy/FirstServed.php#l-ordre-servi)).
**`baseline` ne prend aucune action d'un mot-clef** : son ordre de la phase principale n'a pas de pas pour `go_solo`, et
il clôt toute React Step (`end_react_step`), donc il ne bloque ni ne réagit par un `{Quick}` ; `{Adrenaline}` et les
`{Quick}` joués ou activés en phase principale s'exercent seuls ([les mots-clefs](#les-mots-clefs)).
**Son tour se termine** : chaque action de la Main Phase avant `pass_turn` consomme
ce qu'elle ne rend pas — la vente du tour, l'appel du tour, une carte qui quitte la main ou le Legends area, une Unit
ready dépensée par son attaque, la carte dépensée par le `{Spend}` de chaque ligne activée exécutée
([`SellCallPlayActivateAttackPass`](../../Game/Policy/SellCallPlayActivateAttackPass.php#terminaison)). **Une offre d'une seule action n'est pas une décision** : la
réponse dit `only_legal_action` et la politique n'est pas consultée — après qu'elle a été trouvée, de sorte qu'un
profil incomplet se dit dès la première demande ([`SeatProfile`](../../Game/Policy/SeatProfile.php#repondre)).

<a id="la-boucle"></a>
## La boucle — `Game/Engine/Referee`

Toute règle passe par la même boucle ([`Referee`](../../Game/Engine/Referee.php#la-boucle)) :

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
Le hasard est composé une fois, `Referee::for($origin, $declared, $cards)` par `ChanceSource::for()` ; le lecteur
des caractéristiques sert l'offre des demandes qui lisent les cartes (`Referee::offer()`).
**Toute réponse légale se joue** ([ce qui se joue](../../Game/Turn/TurnAnswers.php#ce-qui-se-joue)) : une demande
ouverte est une demande qu'un siège CPU reçoit. **La partie finie** (`GameState::$result`, 1.13, 1.17), `advance()` ne
prend plus aucun pas et rien n'est demandé ; **la concession** (1.16) n'est pas une réponse mais un acte à tout moment,
[`Engine\Concession`](../../Game/Engine/Concession.php#conceder).

<a id="la-mise-en-place"></a>
## La mise en place — `Game/Setup/`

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
([`SetupStep`](../../Game/Setup/SetupStep.php#le-grain)) — un snapshot par pas se reprend sans rien d'autre : un mélange
ne se voit pas, il partage donc son pas avec la main de départ, qui se voit ; la dépense de 7.7.4 vient après le
dernier mulligan, dans son pas, et ses Legends disent si elle est faite. Les réponses
([`SetupAnswers`](../../Game/Setup/SetupAnswers.php)) : `go_first`/`go_second` posent le premier joueur ;
`keep_hand` du premier joueur interroge le second ; `use_mulligan` remet la main entière **sur** le deck, dans son
ordre, et c'est cette main revenue qui désigne au pas `mulligan_redraw` le siège à servir. **Ni le siège tiré ni un
marqueur de mulligan ne sont dans l'état** : la suite des demandes les porte.

**Ce que 7.7.4 dit du premier tour se lit de l'état** : le tour `1` est toujours celui de `firstPlayer`, et ses deux
Legends de gauche y sont `spent` — la Start Phase du tour `1` (8.6.3) ne les redresse pas.

<a id="le-tour"></a>
## Le tour — `Game/Turn/`

Un tour se joue dans la même boucle que la mise en place : `Turn\TurnSteps` prend le pas imposé suivant dès que la
mise en place n'en a plus, et `Turn\TurnAnswers` applique les réponses du tour ([l'accueil](../../Game/Turn/TurnSteps.php#l-accueil)).
**L'état seul nomme le pas suivant** : `phaseStep`, le dernier pas pris dans la phase, et la demande ouverte. Un pas
imposé est un `Engine\StepTaken` dont le nom est un `Engine\ImposedStep` — `SetupStep` ou `TurnStep` —, un pas par
chose que l'écran anime (`cp-anim-kit.html`, B2).

| Pas imposé (`TurnStep`) | Règles | Ce qu'il fait | Ce qu'il rend |
|---|---|---|---|
| `check_seven_gigs` | 1.11.1, 8.6.1, 1.10, 1.10.1 | le compte des tours commencés Fixers vides ; sept Gigs ou plus au Gig area du joueur du tour : il gagne, rien d'autre de la phase | `gigs` |
| `start_of_turn_effects` | 8.6.2 | les effets « until your next turn » finis (8.6.2.1), puis les lignes « At the start of your turn » du joueur du tour en attente (8.6.2.2) | `expired`, `pending`, `skipped` |
| `ready` | 8.6.3, 7.7.4 | les cartes spent du Legends area, du field et de l'Eddies area du joueur du tour redressées — le Legends area excepté au tour 1 | `readied` |
| `draw` | 8.6.4, 8.6.4.1, 1.14 | la carte du dessus en main ; un deck vide perd ; un Gig au Fixer, la demande `roll_in` | `drawn` |
| `open_main_phase` | 8.8 | la phase `main`, la demande `main_phase` au joueur du tour | — |

**Le « roll in » est une réponse** (`roll_gig:…`, 8.6.5.1) dont la conséquence lance le dé et le pose
(`Turn\RollIn`, 8.6.5.2, 8.6.5.3) : une action pour la règle, un geste pour l'écran (« Lancer le d10 »), et l'état n'a
jamais de dé choisi et pas encore lancé. Le jet est le seul tirage de la phase, `between(1, faces)`
([ADR 0688](../../../../../docs/adr/0688-les-jets-de-des-cyberpunk-se-tirent-de-la-graine-de-la-partie.md)) ; une
partie déclarée le déclare par siège dans `gigs` ([le jet](../../Game/Declared/DeclaredGigRolls.php#le-jet)). Un Fixer
vide ne lance rien. Le tour 1 est une Start Phase entière
([ADR 0691](../../../../../docs/adr/0691-le-premier-joueur-fait-sa-start-phase-entiere-au-tour-1.md)).

<a id="la-phase-principale"></a>
**La phase principale joue six réponses** ([ce qui se joue](../../Game/Turn/TurnAnswers.php#ce-qui-se-joue)), la
demande `main_phase` restant ouverte après chacune, son offre relue :

| Réponse | Règles | Ce qu'elle fait | Ce que son pas rend |
|---|---|---|---|
| `sell_for_turn:carte` | 8.11, 11.12 | la carte de la main entre dans l'Eddies area **ready et face visible**, `soldThisTurn` la retient ; elle paie dès ce tour ([ADR 0667](../../../../../docs/adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md), [ADR 0689](../../../../../docs/adr/0689-une-carte-vendue-paie-des-le-tour-de-sa-vente.md)) | `sold` |
| `call_legend:legend` | 8.12, 11.14 | 1 €$ payé, puis la Legend retournée dans l'orientation qu'elle a après le paiement — dépensée si elle a payé son propre appel ([ADR 0695](../../../../../docs/adr/0695-une-legend-appelee-peut-payer-son-propre-appel.md)) ; `calledThisTurn` la retient | `paid`, `called`, `skipped` |
| `play_unit:carte` | 4.6, 4.7, 11.7 | révélée, payée, dernière du field, ready, avec Lag | `paid`, `played`, `skipped` |
| `play_gear:gear,porteur` | 4.10, 11.9.1 | révélé, payé, dernier de la zone de son porteur, sans orientation, `equippedTo` le porteur ; sa Power est celle du porteur (11.9.5, `CurrentPower`) | `paid`, `played`, `skipped` |
| `play_program:carte` | 4.14 | révélé, payé, puis sur le dessus du trash | `paid`, `played`, `skipped` |
| `play_legend:legend` | 4.5, 5.7.5 | **face visible seulement** ([ADR 0694](../../../../../docs/adr/0694-une-legend-ne-se-joue-sur-le-field-que-face-visible.md)), payée sans elle-même, dernière du field avec Lag, dans l'orientation qu'elle avait (4.5.1, FAQ A24), ses Gears la suivant (4.12) | `paid`, `played`, `skipped` |

**Payer est un geste commun** ([`Turn\Pay`](../../Game/Turn/Pay.php#payer)) : autant de cartes que le coût, prises
dans l'ordre de [`Payment::payers()`](../../Game/Request/Turn/Payment.php#ordre) — les Eddies ready dans l'ordre de leur
zone, puis les Legends ready qui paient, de gauche à droite (une Legend face visible sans Sell Tag ne paie pas,
5.7.2.2) —, tout ou rien (11.1.2) ; il paie l'appel et chaque carte jouée ([jouer une carte](../../Game/Turn/PlayACard.php#jouer-une-carte)).

**Un effet sauté se dit dans le pas** ([`Turn\SkippedEffect`](../../Game/Turn/SkippedEffect.php#effet-saute)) : la
carte (identité et carte du corpus) et son genre (`SkippedGenre`, avec sa règle) : ce que le geste aurait résolu, et
rien d'autre — le `{CALL}` d'une Legend appelée (11.14.1.4), le `{PLAY}` d'une carte jouée (11.24.1) que le moteur
n'exécute pas ([les effets](#les-effets)), le texte d'un
Program (4.14), le texte du bas d'un Gear équipé (11.9.4) ([les genres](../../Game/Turn/SkippedGenre.php#les-genres),
[ADR 0692](../../../../../docs/adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md)).
Rien n'en est stocké : la réponse rejouée depuis l'état d'avant le redonne.

<a id="l-attaque"></a>
**L'attaque se joue de bout en bout** (`9`, kit B6, B7, B8) : la réponse `attack:attaquant,cible` dépense l'attaquant et
pose `attack` à son étape `declare`, la demande `main_phase` fermée ; puis des pas imposés
([`AttackSteps`](../../Game/Turn/AttackSteps.php)) et des réponses ([`AttackAnswers`](../../Game/Turn/AttackAnswers.php#les-reponses))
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
« *this Unit wins / loses a fight* », `{DEFEATED}`, « *this Unit steals* » ([les genres](../../Game/Turn/SkippedGenre.php#les-genres)).

<a id="la-fin-du-tour"></a>
**Passer et la fin du tour** (8.9, 8.16 → 8.18, kit B10) : la réponse `pass_turn` ferme la phase principale et ouvre la
phase `end`, puis des pas imposés ([`EndOfTurnSteps`](../../Game/Turn/EndOfTurnSteps.php#la-fin-du-tour)), chacun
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
([`SetupSteps`](../../Game/Setup/SetupSteps.php#l-ordre-des-tirages)) :

1. par lancer, `between(1, 20)` pour le siège 0, puis pour le siège 1 — autant de lancers que d'égalités plus un ;
2. `shuffle()` du deck du siège 0, du deck du siège 1, des Legends du siège 0, des Legends du siège 1 ;
3. pour chaque mulligan utilisé, le premier joueur d'abord, `shuffle()` du deck de ce siège, la main revenue en tête
   de la liste mélangée.

Une mise en place sans égalité ni mulligan prend six tirages ; chaque égalité en ajoute deux, chaque mulligan un.

<a id="la-partie-declaree"></a>
## La partie déclarée — `Game/Declared/`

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

**Une déclaration nomme ce qu'elle fixe, jamais un rang.** `DeclaredSetupDraws` la traduit pour `DeclaredChance` :
les lancers d'abord (deux rangs chacun), puis quatre mélanges et jusqu'à deux mulligans, chacun **reconnu par ses
cartes** ([`PileOrder`](../../Game/Declared/PileOrder.php#par-le-contenu)) — l'ordre des sièges entre eux n'est lu
nulle part, et le changer ne casse aucune déclaration écrite.

**`DeclaredGame::of($origin, $declaration)`** juge la déclaration contre les decks
([`DeclaredTops`](../../Game/Declared/DeclaredTops.php#resolution)) et compose le `Referee` sur ses tirages ; une
déclaration incohérente lève `DeclarationRefused` avec sa clef et sa raison (une clef inconnue, un lancer impossible,
une carte que la liste n'a pas, plus d'exemplaires que la liste n'en tient, une carte nommée deux fois, une origine à
graine). **`start()`** joue de l'origine, **`play($log, $snapshot)`** reprend d'un point : pas imposés, réponse
déclarée du siège interrogé jugée par `Referee::answer()` comme celle d'un humain, fait — jusqu'à `Reached` (une phase
principale sans réponse déclarée, ou la partie finie), `Waiting` (un siège interrogé n'a plus de réponse déclarée : la
position) ou `Refused` (la règle a refusé une réponse, l'état inchangé, sa règle et sa raison dans
`DeclaredPlay::$refused`).

<a id="jusqu-au-point"></a>
**`to(DeclaredPoint $point)`** joue jusqu'à un **point nommé**, le premier état qui l'est, et y laisse les réponses
déclarées au-delà ([`DeclaredPoint`](../../Game/Declared/DeclaredPoint.php#les-points)) : `phase(tour, phase)`,
`step(tour, pas)`, `attack(tour, étape)`, `request(demande, siège, tour)`, `end()`. Le point n'entre pas dans la
déclaration, dont la forme stockée ne bouge pas. Une partie qui s'arrête avant lève `DeclarationRefused` au rang qui
l'arrête, avec sa règle : `answers.{siège}.{rang}` (rien de déclaré, ou une réponse que la règle refuse),
`gigs.{siège}.{rang}` (un roll in sans valeur), `point` (personne n'est interrogé, ou la partie est finie). La partie
de [`TurnDeclarations`](../../../../../tests/Plugin/CyberpunkTCG/Game/Declared/TurnDeclarations.php) va jusqu'à une
fin de partie en treize tours ; les tests du tour la coupent où ils regardent
([la 2.11](../../../../../docs/tasks/cyberpunk/E8-moteur/2.11-la-partie-declaree-joue-un-tour.md#livree-2-11)).

**Les deux compteurs d'une reprise** : le rang du prochain tirage est `GameState::$randomDraws` ; celui de la prochaine
réponse d'un siège est le nombre de ses faits dans le `FactLog` ([`DeclaredAnswers`](../../Game/Declared/DeclaredAnswers.php#le-rang)).
Les réponses déclarées se branchent **à côté** du `Referee` : `Game/Policy/` n'en sait rien, et un appelant écrit
`DeclaredAnswers::DECIDED_BY` (`declared`) là où il écrirait le nom d'une politique.

<a id="creer-une-partie"></a>
## Créer une partie — `Service/GameSetup/`

`CyberpunkSessionSetup` implémente `GameSessionSetupInterface` du Core : `POST /api/sessions` sur deux decks Cyberpunk
ouvre une `GameSession` (mode `duel`, statut `setup`), ses deux sièges et le snapshot 0, sa version
`GameStateVersion::CURRENT` écrite dans `schema_version` et sa colonne `phase` à `setup`. Il sert `CpuBehaviour` comme
liste des comportements, `baseline` en défaut, et n'importe `Game/` que dans ce sens (ADR 0662).

- **Le snapshot 0 est `GameOrigin::of()`** ([ADR 0669](../../../../../docs/adr/0669-le-snapshot-0-d-une-partie-cyberpunk-a-ses-pieces-deja-posees.md)) :
  rien n'y est tiré ni mélangé, la graine du Core seule y est recopiée. Il est confronté au schéma courant et aux
  invariants avant d'être écrit ; une violation est un défaut du moteur et lève, jamais un refus. `meta.setup.next`
  dit `7.5.1`, le premier pas que `advance` écrira.
- **Un deck en base se lit par le moteur lui-même** : `CyberpunkDeckText` le réécrit en liste (ses lignes dans l'ordre
  de leurs identifiants, le main deck sous un seul titre) et `GameDeckReader` la lit, tenue à 7.3 — une seule lecture
  d'un deck pour le moteur ([la raison](../../Service/GameSetup/CyberpunkDeckText.php#le-pont)).
- **Deux refus, en `422`** ([les refus](../../Service/GameSetup/CyberpunkSessionSetup.php#les-refus)) : un deck refusé,
  chaque faute avec sa règle, son code et ses lignes de la liste réécrite ; un comportement hors de `CpuBehaviour`.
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

- **`advance()` prend UN pas par appel** ([`CyberpunkSessionAdvance`](../../Service/GameSetup/CyberpunkSessionAdvance.php#un-pas)) :
  un pas imposé (`Referee::advance()`) écrit un snapshot et **aucune** ligne `session_decisions` ; une demande ouverte
  à un siège CPU reçoit `CpuBehaviour::fromName($behaviour)->profile()->answer($offer)`, jugée par
  `Referee::answer()` — un fait, un snapshot, une ligne (`controller: cpu`, `decided_by` `go_first`, `keep_hand`,
  `roll_smallest_gig`, `sell_call_play_activate_attack_pass`, `end_react_step`, `steal_first_gig`, une politique des
  effets ou `only_legal_action`) — un siège
  CPU joue ainsi son tour, une réponse par appel, `pass_turn` en dernier ; une demande à un humain, ou la partie
  finie, ne fait rien.
- **`apply()` est la réponse d'un humain** ([`CyberpunkSessionAnswer`](../../Service/GameSetup/CyberpunkSessionAnswer.php#une-reponse)) :
  acceptée, un fait, un snapshot, une ligne ; refusée, une ligne `refused` au rang d'où elle a été tentée, le message
  du moteur mot pour mot et son code (`CyberpunkRefusal`), **aucun** snapshot, puis un `422` ; toute action offerte
  se joue. La partie finie, toute réponse est refusée `game_over`, la règle de sa fin citée ; l'identifiant peut
  nommer une carte par la place sous laquelle l'offre l'a servie, relue en identité avant d'être jugée.
- **Chaque requête repart du dernier snapshot** relu par `GameStateVersion::read()`
  ([reprendre](../../Service/GameSetup/CyberpunkSessionState.php#reprendre)). La colonne `phase` vaut `setup`
  jusqu'au tour 1 ; le snapshot qui commence le tour 1 franchit `begin_play`, le statut passe de `setup` à
  `in_progress` ; ensuite elle vaut la phase de l'état. Le snapshot dont l'état porte `result` franchit `conclude` :
  le statut `finished`, `winner_index` le siège vainqueur, `null` pour une égalité.
- **Ce que l'état ne garde pas se redérive, il ne se stocke pas** ([`CyberpunkStepReplay`](../../Service/GameSetup/CyberpunkStepReplay.php#rederive)) :
  le `detail` d'un pas rendu par `/advance` (les deux d20, le siège qui choisit, les rangs des tirages, les tas
  mélangés dans l'ordre, les Legends dépensées, les cartes piochées, la main rendue d'un mulligan —
  [la forme](../../Service/GameSetup/CyberpunkStepView.php#forme)) est aussi le `projection.step` de
  `GET /state?sequence=N`, recalculé en reprenant le pas du rang précédent.
- **Les faits se relisent de `session_decisions`** ([`CyberpunkFacts`](../../Service/GameSetup/CyberpunkFacts.php#le-journal-des-faits)) :
  chaque ligne acceptée porte `detail.fact` ; seules comptent celles de la lignée du dernier snapshot, un rang
  recopié par `/rollback` renvoyant au rang qu'il copie.
- **`project()` masque par siège** ([la projection](#la-projection-par-siege)) : l'état que ce siège voit, la
  demande ouverte, l'offre s'il est le siège interrogé, le pas du rang lu et le plateau dérivé (`board`).
- **Un siège humain concède à tout moment** ([`CyberpunkSessionConcede`](../../Service/GameSetup/CyberpunkSessionConcede.php#concession),
  `GameSessionConcedeInterface`, `POST /api/sessions/{id}/concede`, ADR 0425) : l'acte du moteur pur
  (`Engine\Concession`, `1.16`), un snapshot, une ligne `concede` sans fait, la session conclue, l'adversaire vainqueur.
  **La concession n'est pas un fait** : `CyberpunkFacts` laisse sa ligne de côté et le pas de son rang se redérive en
  reprenant l'acte (`kind: concession`). Refusée `game_over` sur une partie finie, `game_not_started` (`8.2.1`) pendant
  la mise en place : le Core ne conclut qu'une session en cours.
- **Une session sans graine joue sa déclaration** ([le branchement](../../Service/GameSetup/CyberpunkSessionDeclarations.php#le-branchement)) :
  son hasard par `DeclaredGame::of()`, ses sièges CPU par `DeclaredAnswers` (`decided_by` `declared`), la déclaration
  lue de sa ligne `cyberpunk_declaration` ([les parties de fixture](#les-parties-de-fixture)). Une session sans graine
  ni ligne est refusée (`undeclared`).

<a id="le-reglage-des-sessions"></a>
## Quel moteur joue les sessions — `CYBERPUNK_SESSION_ENGINE`

**Une variable d'environnement, `rust` ou `php`, `rust` par défaut** (`.env`, `config/services.yaml`), lue à chaque
requête et stockée nulle part ; toute autre valeur est refusée ([la raison](../../Service/GameSetup/CyberpunkSessionMotor.php#le-reglage)).
Pour une commande : `docker compose exec -e CYBERPUNK_SESSION_ENGINE=php php php bin/console …` ; pour une page : la
ligne `CYBERPUNK_SESSION_ENGINE=php` dans `.env.local`, que l'environnement `test` ne lit pas. `make e2e-fixtures`
s'y exécute : il prend le défaut de `.env`, donc `rust` ; pour l'enregistrer sous `php`, la variable se pose sur le
conteneur `php`. Le service `engine` doit être levé pour jouer : `make start` le lève, et l'écran d'une partie
[dit sa panne](../../../../../public/js/session-cyberpunk/board-unreached.js) avec « Reprendre ».

- **Sous `rust`, une partie se crée, avance et répond par le service `engine`** ([`CyberpunkRustEngine`](../../Service/GameSetup/CyberpunkRustEngine.php#valide)) :
  `origin`, `advance`, `legal-actions`, `decide`, `answer`, et `view` pour relire l'action d'un humain. L'état rendu est
  tenu à son schéma sans bâtir de `GameState`, puis stocké ; les snapshots et les lignes sont ceux du PHP à l'octet.
- **Elle se lit et se concède aussi par le service**, sans bâtir de `GameState`
  ([`CyberpunkRustProjection`](../../Service/GameSetup/CyberpunkRustProjection.php#qui-ecrit-quoi)) : `view`, `step`, `journal`,
  `concede` ; PHP y ajoute les noms, les textes et les clefs de la session. Une ligne du journal et un pas imposé ne se
  demandent qu'une fois, par [fenêtre](../../Service/GameSetup/CyberpunkRustJournalWindow.php#une-fenetre), puis se gardent
  un jour dans le cache de l'application, sous
  [la version du contenu](../../Service/GameSetup/CyberpunkRustJournalWindow.php#la-version-du-contenu) que le service
  déclare.
- **Une partie sans graine aussi** (E12/4.4) : sa déclaration entière accompagne `origin`, `advance`, `answer` et
  `decide`, ce dernier avec le nombre de réponses que le siège a données, et `step` et `journal` pour rejouer un tirage ;
  `legal-actions`, `view` et `concede`, qui ne tirent rien, ne la reçoivent pas. Une déclaration qui ne donne pas le
  tirage est refusée `undeclared`, une réponse déclarée hors de l'offre `declaration_refused`, comme sous `php`.
- **Les textes sont écrits par PHP sans le moteur PHP** ([ce qu'ils lisent](http.md#textes)) : la phrase lisible d'un refus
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
`CyberpunkStoredDeclarations` relit dans tout environnement. Une partie de fixture est une telle partie enregistrée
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
  sièges, la déclaration suivie jusqu'au point, et les réponses déjà données retirées, par le moteur du réglage
  ([`CyberpunkDeclaredEngine`](../../Service/GameSetup/CyberpunkDeclaredEngine.php#reprise-au-point)) ; la ligne garde l'origine, le snapshot 0 n'en étant pas une. **Une fixture déclare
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

`CyberpunkProjection` sert à un siège ce qu'il a le droit de voir ([la table, clef par clef](state.md#projection)),
et à l'appelant sans siège (`forSeat: null`) l'état entier.

- **Qui voit une carte se lit de sa zone et de sa face**
  ([`CyberpunkHiddenCards`](../../Service/GameSetup/CyberpunkHiddenCards.php#qui-voit)) : une zone cachée ne se voit
  pas, sauf sa propre main (`5.3.2.1`, `5.4.2`, `5.5.4`) ; une zone publique se voit face visible et ne se voit de
  personne face cachée (`5.3.1.1`, `5.3.1.2`), une Legend face cachée comprise — au palier A aucune n'est connue de son
  joueur (`5.7.4.1`, `7.7.1`).
- **Une carte cachée est nommée par sa place** (`s1-hand-03`), jamais par son identité, pour qu'aucune ne se suive
  d'une zone cachée à l'autre ([le nom de place](../../Service/GameSetup/CyberpunkHiddenCards.php#nom-de-place)).
- **La graine et le compteur de tirages ne sont jamais servis à un siège**, ni les rangs des tirages d'un pas
  ([`CyberpunkSeatMask`](../../Service/GameSetup/CyberpunkSeatMask.php#pas)).
- **La nature de la demande ouverte est publique, ses choix restent cachés**
  ([ADR 0681](../../../../../docs/adr/0681-la-nature-de-la-demande-posee-a-l-autre-siege-est-publique-ses-choix-restent-caches.md)) :
  `awaiting` (genre, libellé, règle, siège interrogé) et `state.request` sont servis aux deux sièges, `legalActions` au
  seul siège interrogé — l'autre lit « en attente de l'adversaire · mulligan » sans aucune action (`7.9.2`, `7.9.3.1`).
- **L'offre nomme ce que le siège interrogé ne voit pas par sa place** ([l'offre](../../Service/GameSetup/CyberpunkSeatMask.php#offre)) :
  une Legend face cachée que désigne `call_legend` ou `react_call_legend` est `s0-legends-02`, la liste triée sur
  l'identifiant servi ; `/action` relit la place en identité.
- **`board` porte ce que l'écran peint et que l'état n'écrit pas** ([la forme](../../Service/GameSetup/CyberpunkBoard.php#forme)) :
  le compte de chaque zone, les €$ payables et les Legends qui en paient (`readyLegends`, E9/5.25), le nombre de Gigs
  et la Street Cred (`null` sans Gig), et pour chaque Unit
  ou Legend face visible sa Power courante (`CurrentPower`, Gears compris), son orientation, son Lag et ses Gears ;
  pendant une attaque, la Power de l'attaquant et de la cible. Il ne lit aucune carte cachée : le même pour les deux
  sièges, sauf la source d'un modificateur partie dans une zone que le siège ne voit pas, nommée par sa place, sans sa
  carte ([le plateau](../../Service/GameSetup/CyberpunkSeatMask.php#plateau)). Un pas `played` ou `attack` porte de même ses `powers` ([les powers](../../Service/GameSetup/CyberpunkStepPowers.php#les-powers)).
- **Le `detail` d'un pas que rend `/advance` est masqué pour le siège humain de la partie**, celui qui appelle la
  route dès qu'il y en a un ([le masque](../../Service/GameSetup/CyberpunkSessionAdvance.php#masque)) : il est égal à
  l'octet au `projection.step` que `/state?sequence=N` lui sert.
- **Les effets ne nomment aucune carte que le siège ne voit pas** ([le plancher](../../Service/GameSetup/CyberpunkEffectsMask.php#effets)) :
  une source, une carte liée par un effet par sa place ; une première fois passée seulement pour une carte dont le
  siège voit un exemplaire.
- **Un effet en cours de résolution montre ce qu'il regarde, cherche ou révèle** ([les vues](../../Game/Effect/Sights.php#qui-voit)) :
  une carte cherchée ou regardée au contrôleur de l'effet, une carte révélée aux deux sièges, tant qu'aucune
  instruction ne la déplace et que l'effet n'a pas fini (`5.7.4.3`, `11.18.4`) ; dérivé du CardAst, jamais stocké.
- **`effects` porte ce que le panneau des effets peint et que l'état n'ordonne pas** ([la forme](../../Service/GameSetup/CyberpunkEffectsView.php#forme)) :
  la file dans l'ordre où elle sera servie ([l'ordre](../../Game/Effect/EffectQueue.php#l-ordre-de-la-file), `10.13`,
  `10.14.1`), l'effet en cours et sa prochaine place, l'effet suspendu, et les cartes qu'un effet montre au siège
  (la fenêtre de B12) ; la demande ouverte est `awaiting` (son `effect`), ses options `legalActions` dans leur ordre servi.
- **Un pas ne nomme aucune carte que le siège ne voit pas** ([le plancher du pas](../../Service/GameSetup/CyberpunkSeatMask.php#plancher-du-pas)) :
  toute identité d'une carte cachée au siège dans l'état laissé est sa place — la source d'un effet expiré, la carte
  qu'un `finish_effect` nomme une fois rentrée en main ou au deck.
- **La projection sert ce que l'écran calculerait sinon** ([les lectures](../../Service/GameSetup/CyberpunkSeatReadings.php#lectures)),
  chaque lecture recalculée à chaque `/state` et jamais stockée : dans `board`, les dés de chaque siège avec
  l'identifiant que les offres désignent, leur min et leur max ([les dés](../../Service/GameSetup/CyberpunkBoardDice.php#les-des)),
  ses Eddies prêts et leur total, la marque `cannotAttack` d'un corps du field — la règle qui l'interdit
  ([la marque](../../Service/GameSetup/CyberpunkBoardAttack.php#ne-peut-pas-attaquer)) — et, pendant une attaque, les
  Gigs choisis et le nombre de Gigs à voler ([l'attaque](../../Service/GameSetup/CyberpunkBoardAttack.php#l-attaque)) ;
  le prix `cost` de chaque offre ([le prix](../../Service/GameSetup/CyberpunkOfferPrices.php#le-prix)) ; `costs`, le
  coût en vigueur de chaque carte de sa main ; `cards`, le nom, le texte, les mots-clefs et la RAM de chaque carte qu'il
  voit ; `result.rule`, la règle de la fin ; un libellé d'`awaiting` qui suit le siège qui lit, et la question d'une
  React Step qui nomme l'attaque ([le libellé](../../Service/GameSetup/CyberpunkAwaiting.php#le-libelle)), et les dés
  dont un nombre demandé parle ([les dés choisis](../../Service/GameSetup/CyberpunkAwaiting.php#les-des-choisis)), avec,
  pour un Gig, la valeur et le Street Cred auxquels mène chaque offre ([l'arrivée](../../Service/GameSetup/CyberpunkGigArrivals.php#l-arrivee)). Le pas d'une
  réponse cite la règle de l'action jouée, le pas `fight` nomme l'attaque qu'il a jugée (`fought`), un Gear joué la
  Power de son porteur avant lui (`powers.holderBefore`) —
  [cyberpunk E9/4.2](../../../../../docs/tasks/cyberpunk/E9-plateau/4.2-ce-que-la-projection-sert-au-plateau.md#livree).
  S'y ajoutent le gain `gain` de chaque offre, 1 €$ pour une vente et `null` sinon
  ([le gain](../../Service/GameSetup/CyberpunkOfferPrices.php#le-gain)), `cards[].keywordDefinitions`, chaque mot-clef
  avec son nom, sa définition lue du règlement et sa règle ([un mot-clef](../../Service/GameSetup/CyberpunkKeywordRules.php#un-mot-clef)),
  le libellé `label` du pas `roll_for_chooser`, « Égalité · on relance » sur une égalité
  ([l'égalité](../../Service/GameSetup/CyberpunkStepView.php#l-egalite)), et le message d'un refus `422` qui nomme les
  cartes pour le siège refusé, une carte qu'il ne voit pas par sa place
  ([un refus lisible](../../Service/GameSetup/CyberpunkRefusalText.php#un-refus-lisible)) —
  [cyberpunk E9/4.4](../../../../../docs/tasks/cyberpunk/E9-plateau/4.4-ce-que-la-projection-sert-encore.md#livree-cyberpunk-e9-4-4).
  S'y ajoutent `acts`, ce que disent les boutons de VOS GESTES — le compte et la phrase de chaque geste, un bouton par
  offre `activate` avec sa carte, « Effet {coût} · nom » et le texte de sa ligne —, servi au seul siège interrogé par la
  demande `main_phase` et lu de l'offre telle qu'il la reçoit ([les gestes](../../Service/GameSetup/CyberpunkActs.php#les-gestes)) ;
  `cannotAttackReason` à côté de `cannotAttack`, la raison en mots — « LAG », ou « ne peut pas attaquer · » et la carte
  imprimée de l'interdiction ([la raison](../../Service/GameSetup/CyberpunkBoardAttack.php#la-raison)) — ; et le libellé
  `label` d'un pas qui pioche, « Pioche N », un compte et jamais une carte ([la pioche](../../Service/GameSetup/CyberpunkStepView.php#la-pioche)) —
  [cyberpunk E9/5.25.1](../../../../../docs/tasks/cyberpunk/E9-plateau/5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md#livree-cyberpunk-e9-5-25-1).
  S'y ajoute `legendCall`, le bouton « Call a Legend » du menu d'une Legend face cachée du siège qui lit — son libellé,
  son prix et, quand l'appel n'est pas offert, la raison en mots et sa règle, sans nommer aucune carte
  ([l'appel](../../Service/GameSetup/CyberpunkLegendCall.php#l-appel)) —
  [cyberpunk E9/5.6.1](../../../../../docs/tasks/cyberpunk/E9-plateau/5.6.1-call-a-legend-au-clic-droit-avec-son-bouton-et-son-prix.md#livree-cyberpunk-e9-5-6-1).
  S'y ajoutent `goSolo` sur un corps du field, le badge « GO SOLO · PEUT ATTAQUER » tant que l'effet de sa ligne
  `{Go Solo}` le nomme, et `legendsAway`, ce que la place d'une Legend sortie de son Legends area dit d'où elle est
  ([{Go Solo}](../../Service/GameSetup/CyberpunkLegendsAway.php#go-solo)) —
  [cyberpunk E9/5.38](../../../../../docs/tasks/cyberpunk/E9-plateau/5.38-une-legend-au-field-et-go-solo.md#livree-cyberpunk-e9-5-38).
- **La réponse à une demande d'effet dit ce qu'elle a répondu** ([la vue](../../Service/GameSetup/CyberpunkStepView.php#une-reponse-d-effet)) :
  `about`, l'effet en cours à la place demandée, et `chosen`, ce que l'action désigne ; sa ligne `session_decisions`
  porte `detail.effect`, l'objet de la demande ([la ligne](../../Service/GameSetup/CyberpunkDecisionRow.php#forme)) —
  [cyberpunk E8/4.8](../../../../../docs/tasks/cyberpunk/E8-moteur/4.8-les-demandes-d-effet-par-les-routes.md#livree).
- **La source d'un effet partie dans une zone que le siège ne voit pas est masquée partout** : `awaiting.effect.source`
  par sa place et `awaiting.effect.card` `null` ([la source](../../Service/GameSetup/CyberpunkAwaiting.php#la-source)),
  et dans le pas servi la carte imprimée d'une carte que le siège ne voit ni avant ni après lui à `null` — `printed`
  d'`about`, de `finish_effect`, `card` d'un effet expiré ([la source cachée](../../Service/GameSetup/CyberpunkSeatMask.php#source-cachee)) —,
  comme la file des effets ; le nom servi reste celui d'une carte cachée —
  [cyberpunk E9/5.43](../../../../../docs/tasks/cyberpunk/E9-plateau/5.43-la-source-d-un-effet-partie-en-zone-cachee-est-masquee-partout.md#livree-cyberpunk-e9-5-43).
- **Le journal d'une partie se lit masqué pour un siège** ([le journal par siège](../../Service/GameSetup/CyberpunkJournal.php#le-journal-par-siege)) :
  chaque ligne de `session_decisions` lue contre les deux états qui l'entourent, une carte que le siège ne voit dans
  aucun des deux nommée par sa place, l'offre servie au seul siège qu'elle interrogeait, un refus lisible par son siège
  et masqué à l'autre, chaque ligne avec sa phrase (`text`), la règle qui la rend publique (`publicBy`), `masked` et le
  tour de l'état où elle a été donnée (`turn`, [cyberpunk E9/5.24](../../Service/GameSetup/CyberpunkJournalLine.php#le-tour))
  ([le masque](../../Service/GameSetup/CyberpunkJournalLine.php#masque)) ; rien n'est réécrit en base, et
  `GET /journal` le sert par le contrat optionnel du Core `GameSessionJournalInterface` (ADR 0819) —
  [cyberpunk E9/4.3](../../../../../docs/tasks/cyberpunk/E9-plateau/4.3-le-journal-masque-par-siege.md#livree-cyberpunk-e9-4-3).
  Chaque ligne porte le nom du siège qui a agi (`name`, [le nom](../../Service/GameSetup/CyberpunkSeatNames.php#le-nom),
  ADR 0836) ; les pas imposés n'y sont pas — ce ne sont pas des décisions — et la projection les sert
  (`journalSteps`, [les pas imposés](../../Service/GameSetup/CyberpunkJournalSteps.php#les-pas-imposes), ADR 0835).

<a id="le-palier-a"></a>
## Le palier A : une partie démarrée et mesurée — `cyberpunk:game:measure`

Le moteur démarre une partie : de deux listes à l'état d'origine, puis la mise en place jusqu'au début du premier tour,
jouée par les routes, par `cyberpunk:game:init` puis `/advance`, ou par une partie déclarée. **La mesure s'arrête au
début du tour 1**, avant sa Start Phase, comme au palier A : son rapport ne bouge pas avec le tour. `Command/CyberpunkGameMeasureCommand`
la **mesure** par le moteur pur seul (`Game/Measure/`), sans base ni réseau : toutes les paires ordonnées des listes de
`Resources/Decks/`, une graine fixe par paire ([la campagne](../../Game/Measure/SetupCampaign.php#la-campagne)), les deux
sièges `baseline` puis huit plans de réponses écrits qui traversent le mulligan
([les plans](../../Game/Measure/SetupPlan.php#deux-sortes)). Chaque mise en place compte ses pas, ses demandes, ses
faits, ses tirages, les états qu'une partie par les routes écrit et leurs tailles
([les mesures](../../Game/Measure/SetupRun.php#les-mesures)), et **se rejoue à l'octet** de trois façons — reprise de
chaque état relu de son JSON, rejeu de ses faits, relecture de l'arrivée
([le rejeu](../../Game/Measure/SetupMeasure.php#le-rejeu)) ; la commande sort non nul sinon.

Son rapport est suivi, [`measure.md`](measure.md), sans aucune durée : `make cyberpunk-game-measure-check` (et le test
de la commande) rougit quand le moteur ne l'écrit plus à l'identique, `make cyberpunk-game-measure ARGS=--write` le
réécrit. Le compte des snapshots de la mise en place d'une partie par les routes est celui de la mesure, vérifié
par `tests/Api/GameSessionCyberpunkPlayTest.php`.

<a id="le-palier-b"></a>
## Le palier B : une partie entière mesurée — `cyberpunk:game:measure`

La même commande joue ensuite, sur les mêmes paires et les mêmes graines, **une partie entière** `baseline` contre
`baseline` jusqu'à sa fin ([les parties](../../Game/Measure/SetupCampaign.php#les-parties)) : l'issue (vainqueur,
cause, tour), le compte des pas et des réponses par genre, les Gigs volés, **les effets sautés par genre et par
carte**, le backlog du palier C, et les effets exécutés par carte ([les effets](#les-effets)) ([les mesures](../../Game/Measure/GameRun.php#les-mesures)). Chaque partie se rejoue à
l'octet de sa graine, jets compris, et de ses faits ; une partie sans fin sous la borne de tours lève en nommant sa
paire et sa graine ([le rejeu, la borne](../../Game/Measure/GameMeasure.php#le-rejeu)). Sa section suit celle de la
mise en place dans [`measure.md`](measure.md#partie-entiere), sous le même garde.

**`--seed=N` ne mesure que la partie de cette graine** (0 à 80), sans la section de la mise en place. **`--engine=rust`
mesure tout sur le service Rust** et étiquette sa sortie, sans que le moteur PHP joue rien : la mise en place depuis
`origin` ([ses contrôles](../../Native/Measure/NativeSetupMeasure.php#le-rejeu)), la partie par `play`, chacune rejouée par
`advance` et `answer` ([le rejeu](../../Native/Measure/NativeGameMeasure.php#le-rejeu)) ; un service arrêté fait échouer la
commande. **`--engine=rust --write` écrit `measure.md` en entier, aux octets du PHP.** Une action, une cause ou un genre que
le rapport ne sait pas ranger lève ([le vocabulaire](../../Native/Measure/MeasureVocabulary.php)).

<a id="le-garde-rust"></a>
**`make cyberpunk-game-measure-check ENGINE=rust` est le garde du moteur Rust** (`--check --engine=rust`) : les 729 mises
en place et les 81 parties jouées par le service, le rapport réécrit et comparé en entier, à l'octet, à `measure.md`. Une
partie qui diffère est nommée avec ses colonnes, une autre différence par ses lignes
([la comparaison](../../Native/Measure/NativeGameCheck.php#la-comparaison)) ; un service arrêté est un échec, jamais un
repli.
- La cible reconstruit d'abord un service **démarré** sur `native/` tel qu'il est ; elle ne démarre pas un service arrêté.
- **Il n'est dans aucun geste d'avant-merge** : ni `make test` ni `make cyberpunk-game-measure-check` seul ne demandent
  le service. À jouer à la main, environ deux minutes, quand `native/`, `Native/` ou `Game/` bouge.

<a id="la-vitesse"></a>
**La vitesse du moteur se mesure à part**, `cyberpunk:game:measure --speed=N` : N passages sur les mêmes 81 paires et
graines, chacun chronométrant séparément la mise en place seule, la partie entière jouée une fois sans trace ni JSON, et
le rejeu de ses faits ([ce qui est compté](../../Game/Measure/EngineSpeed.php#ce-qui-est-compte)), puis la dispersion,
la version de PHP et la machine. Une durée dépend de la machine : elle n'entre jamais dans `measure.md`.

**`--speed=N --engine=rust` chronomètre le moteur Rust sur les mêmes parties**, demandées à `play`, en trois durées
([ce qui est compté](../../Native/Measure/NativeGameSpeed.php#ce-qui-est-compte)) : le moteur seul, la seule comparable à
la partie entière du PHP, et le service seul, que le service annonce tous deux
([les durées](../../../../../native/core/CONTRACT.md#durees)), puis la partie vue de PHP, aller-retour compris.
L'empreinte de chaque partie doit être celle de `measure.md`, sinon aucun nombre. **`--no-fingerprint`** les demande sans
empreinte, comme une simulation : chacune est alors rejouée avec, hors du chronomètre, et doit rendre les mêmes faits et la
même fin ([le contrôle](../../Native/Measure/NativeGameSpeed.php#sans-empreinte)). **Les nombres,
avec leur machine, sont dans [`speed.md`](speed.md)** : le débit d'aujourd'hui, à un et à seize fils, contre le PHP, ce qui
le limite et ce qu'il donne pour une campagne. Écrit à la main, sans garde : une vitesse n'est jamais un seuil.

<a id="les-capacites"></a>
## Les capacités d'une carte et le registre du moteur — `Game/Ability/`, `Game/Coverage/`

**Le moteur lit les capacités d'une carte de son CardAst**, jamais de son texte, par le port
[`Ability\Abilities`](../../Game/Ability/Abilities.php#le-lecteur) : une carte rend ses lignes dans l'ordre imprimé
(`Ability\AbilityLine` — genre, règle, mots-clefs, porteur d'un Gear, capacité : déclencheurs, `{Quick}`, coût,
modifications de coût, condition, effets), chaque nœud d'effet typé par son genre, son verbe, sa modalité et son lien,
le reste du nœud gardé tel quel ([la lecture](../../Game/Ability/ArtifactReader.php#la-lecture)).
`Ability\KnowledgeAbilities` lit les artefacts de `Resources/Knowledge/CardAst/` (ignorés par git) et **ne recompile
jamais** : un artefact absent, d'un autre schéma que `1.6` ou d'une valeur hors vocabulaire lève en nommant la carte.
`cyberpunk:ast:generate` les écrit : `make db`, `make db-test` et `make db-e2e` le lancent ; la mesure
(`cyberpunk:game:measure`) et les tests les lisent sur disque, un worktree neuf lance `make cyberpunk-ast-generate`.
Un test écrit ses cartes à la main (`tests/…/Game/Ability/HandAbilities`).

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
`ARGS="--set=…"` ne règle que ce qui s'affiche. Le moteur PHP calcule le même registre
([`Coverage\EngineCoverage`](../../Game/Coverage/EngineCoverage.php#le-registre)), témoin que son test compare à l'octet.

<a id="le-backlog"></a>
**Le backlog des mécaniques se lit du registre et de rien d'autre** : `Service/MechanicsBacklog/CyberpunkMechanicsBacklog`
implémente `MechanicsBacklogInterface`, une ligne par Set et par capacité non exécutée (`mechanic` la capacité,
`family` le Set, `detail` la cause), ordonnée Set par Set puis par plafond ([le grain](../../Service/MechanicsBacklog/RegisterBacklog.php#le-grain)) ;
`make mechanics-backlog GAME=cyberpunk_tcg` le sert. Un registre qui exécute toutes ses lignes rend un backlog vide,
qui est une réponse et non « ce jeu ne sait pas répondre » ; le registre suivi rend une ligne, `unparsed` du Set
« Edgerunners: Burn Bright », ses deux lignes attendant les règles de `[BREACH]` et `[CHROME X]` (ADR 0805).

<a id="les-effets"></a>
## Les effets — `Game/Effect/`

**Un déclencheur rempli rend une ligne en attente**, et seulement une ligne que le moteur exécute : ses capacités
déclarées (le registre) et chacun de ses nœuds lu par un gestionnaire ([devenir en
attente](../../Game/Effect/Triggered.php#devenir-en-attente)), par [`Turn\Triggering`](../../Game/Turn/Triggering.php)
au moment du mot-clef : `{PLAY}` d'une Unit, d'un Gear ou d'une Legend jouée au field (`Turn\PlayACard`, 11.24.2 —
une Legend appelée ne le déclenche pas, FAQ A27) ; `{CALL}` à l'appel, en phase principale comme en réaction
(`Turn\CallALegend`, 11.22.2) ; `{ATTACK}` à la déclaration (`Turn\AttackAnswers`, 11.25.2.2), résolu avant la React
Step ; `{DEFEATED}` d'une pièce vaincue au combat et des Gears qu'elle porte (`Turn\Fight`, 11.23.2), lu de la
carte au trash avec la Power du field (10.10.1, 11.23.3). Une ligne à deux mots-clefs se déclenche à chacun (10.17.1).
**Le texte d'un Program joué** (4.14) rend en attente chacune de ses lignes exécutées, la carte payée n'étant dans
aucune zone tant que ses effets la tiennent (4.14.2, [un Program joué](../../Game/Effect/Held.php#un-program-joue)),
puis sur le dessus du trash de son propriétaire au dernier `finish_effect` ; son coût modifié par une ligne lue est ce
qu'offre et paie `play_program` ([le coût d'un Program](../../Game/Effect/ProgramCost.php#le-cout-d-un-program)).
La demande ouverte se ferme (10.11.1) et les pas des effets passent avant ceux du tour ([le moteur des
effets](../../Game/Effect/EffectEngine.php#le-moteur-des-effets)). Une ligne qu'un gestionnaire ne lit pas reste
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

**La file** ([la file](../../Game/Effect/EffectQueue.php#la-file)) sert le siège qui résout (`effects.resolver`)
tant qu'il a un effet en attente, nouveaux compris (10.14.1), sinon le joueur du tour, puis son Rival (10.13) ; un
effet en attente pendant une résolution attend sa fin (10.14). **L'exécuteur**
([l'exécuteur](../../Game/Effect/Executor.php#l-executeur)) prend une instruction par pas, à la place
`effects.resolving.next` ([les places](../../Game/Effect/Paths.php#les-places)) : une place passé la dernière
instruction dit qu'il ne reste rien. Une réponse à une demande d'effet écrit sa liaison et ferme la demande, le pas
suivant reprenant l'instruction ([les réponses](../../Game/Effect/EffectAnswers.php#les-reponses)). **Ce qui s'exécute
est ce qui est enregistré** ([les gestionnaires](../../Game/Effect/Handlers.php#le-registre-des-gestionnaires)) : un
gestionnaire par verbe ([`draw`](../../Game/Effect/Handler/DrawHandler.php#draw) et les verbes de la main et du deck, `discard`,
`trash`, `add`, `search`, `look_at`, `reveal`, `bottom_deck`, `return` ; les verbes du terrain, `give`,
`gain_power`, `lose_power`, `defeat`, `spend`, `ready` ; les verbes des Gigs, `adjust`, `increase`, `decrease`,
`set`, `swap`, `reroll`, `steal`, et `move` d'un Gear), par condition
([`compare`](../../Game/Effect/Handler/CompareCondition.php#compare)), par déclencheur
([`{PLAY}`](../../Game/Effect/Handler/PlayTrigger.php#play), `{CALL}`, `{ATTACK}`, `{DEFEATED}`), et `Coverage\EngineCapabilities::declared()` en est
dérivé. **La Power courante a un seul lecteur**, [`Card\CurrentPower`](../../Game/Card/CurrentPower.php#le-lecteur) :
l'imprimée, les Gears et les effets à durée de `effects.lasting`, recalculée à chaque lecture (3.17.2) ; un effet
`this_turn` finit à `end_of_turn_effects` (8.16.2), `until_your_next_turn` à `start_of_turn_effects` du tour
suivant de son contrôleur (8.6.2.1), et une pièce qui quitte le field en sort ([les
durées](../../Game/Effect/Lasting.php#les-durees)). **Une valeur de dé reste entre 1 et ses faces** (6.3.3) : l'offre
de « up to N » ne sert que les nombres qu'elles permettent, 0 compris, le dé demandé avant le nombre (10.32), un
`adjust` signé ([l'ajustement](../../Game/Request/Effect/Adjustment.php#l-ajustement)) ; **en overtime, sept Gigs
gagnent aussitôt après l'instruction qui les donne** (1.11, [`Turn\OvertimeWin`](../../Game/Turn/OvertimeWin.php)),
et un vol par effet est un vol dont les déclencheurs sont sautés (11.5.1.7). **Un choix** (10.31) demande
`choose_option` à son choisisseur, chaque option offerte (FAQ A79), « both » résolvant ses options dans l'ordre
imprimé ; **un déclencheur créé** (`delayed`) entre dans `effects.delayed`, se déclenche à `end_of_turn_triggers`
(8.16.1) ou expire ([les nœuds](../../Game/Effect/EffectNodes.php#les-noeuds),
[les déclencheurs créés](../../Game/Effect/Delayed.php#les-declencheurs-crees)) ; un « may … instead » se demande
avant l'instruction qu'il remplacerait ([l'exécuteur](../../Game/Effect/Executor.php#un-may-instead)). **Un effet
activé** (`activate`, 8.14, 10.20) paie ses coûts dans l'ordre imprimé — `N €$`, puis `{Spend}` sa carte — et s'ouvre
aussitôt, avant ce que ses dépenses ont rendu en attente (11.19.3.1), la phase principale rouverte quand tout est
résolu ([activer un effet](../../Game/Turn/ActivateAnEffect.php#activer-un-effet)). Le pas a sa vue ([les effets](../../Service/GameSetup/CyberpunkStepView.php#les-effets)) ; la mesure compte
les effets exécutés à côté des sautés ([`measure.md`](measure.md#effets-executes)). **Un déclencheur écrit en
clair** (« When … », « The first time … each turn », « At the start / end of your turn ») est entendu là où le moteur
émet son événement, un seul endroit chacun ([les événements](../../Game/Turn/Triggering.php#les-evenements),
[qui entend](../../Game/Effect/Event/Hearing.php#qui-entend)), une fois par occurrence (10.16.3), une première fois
marquée dans `effects.oncePerTurn` jusqu'à `begin_turn`. **Un effet persistant** (10.22) s'applique tant que sa
source est active — face visible sur le terrain ou dans la zone des Legends, la ligne d'un Gear chez son porteur
(11.9.4) — et sa condition tenue, relu à chaque lecture et jamais stocké : sa Power par `Card\CurrentPower`, ses
permissions et interdictions d'attaque par l'offre (`can't` l'emporte, 2.6), le coût qu'il modifie par l'offre et le
paiement d'un même lecteur ([les persistants](../../Game/Effect/Persistent/Persistents.php#le-lecteur),
[les formes](../../Game/Effect/Persistent/PersistentForms.php#les-formes)). **Un remplacement** (« *would … instead* »,
10.24) s'applique avant l'action et à sa place, au point unique où elle se fait — la défaite d'un combat ou d'une
instruction, le vol d'un Gig —, résolu comme un effet ouvert aussitôt, le facultatif demandé au siège affecté (10.26),
l'impossible fini sans rien faire (10.27), les obligatoires d'abord (10.28), jamais deux fois sur la même action
(10.29.1) ; l'action remplacée n'a pas lieu et rien ne l'entend ([les remplacements](../../Game/Effect/Replacement/Replacements.php#les-remplacements)).
**Un Program joué par « Bottom-deck it after you play it »** (11.15.3) part sous le deck de son propriétaire au dernier
`finish_effect` de ses lignes, jamais au trash (FAQ A160 ; [après l'avoir
joué](../../Game/Effect/Handler/BottomDeckHandler.php#apres-l-avoir-joue)) ; **le porteur d'un Gear vaincu** est lié à
l'effet de son {Defeated} (`triggers.N`, [le porteur vaincu](../../Game/Effect/Handler/Designated.php#le-porteur-vaincu)) ;
`equip` resserre le porteur que le jeu du Gear demande, `sell` vend face cachée et prête (11.12.2.1) — [ADR
0711](../../../../../docs/adr/0711-le-porteur-d-un-gear-vaincu-et-le-program-envoye-sous-le-deck-sont-deux-places-du-contrat-1-14.md),
[la fiche](../../../../../docs/tasks/cyberpunk/E8-moteur/2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md#livree).

<a id="les-mots-clefs"></a>
**Les mots-clefs d'effet** (11.26 à 11.30) s'appliquent chacun par sa règle, lus du CardAst — imprimés, hérités d'un
Gear, donnés pour un temps (`effects.lasting`, sans montant) ou tenus par une ligne persistante
([le lecteur](../../Game/Effect/Persistent/Persistents.php#les-mots-clefs)) : `{Adrenaline}` lève le Lag d'une attaque,
les autres critères tenant (11.27.2) ; `{Blocker}` laisse le défenseur dépenser une Unit ready du field pour devenir la
cible (9.9, 11.28, [`Block`](../../Game/Turn/Block.php#bloquer)), ce qui émet `spend` puis « *uses {Blocker}* » ;
`{Go Solo}` paie le coût d'une Legend face visible du Legends area, elle-même comprise, et la pose ready au field, en
Lag et pouvant attaquer ce tour (11.29.1, [`PlayACard`](../../Game/Turn/PlayACard.php#go-solo)), une Legend envoyée en
main, au deck ou au trash étant retirée du jeu (4.4.1, [`Moves`](../../Game/Effect/Handler/Moves.php#le-retrait-du-jeu)) ;
`{Quick}` joue un Program ou active un effet en React Step — une carte face visible au field, ou une Legend face
visible du Legends area ([ADR 0801](../../../../../docs/adr/0801-le-quick-d-une-legend-du-legends-area-s-offre-en-react-step-la-faq-fait-foi.md),
FAQ A107) et le Gear qui lui est équipé, son porteur dépensé ([ADR 0810](../../../../../docs/adr/0810-le-quick-d-un-gear-equipe-a-une-legend-du-legends-area-s-offre-en-react-step.md),
[`QuickRules`](../../Game/Request/Turn/QuickRules.php#le-legends-area)) —, puis
`resume_react_step` rouvre la step (9.10, 11.30, [`QuickRules`](../../Game/Request/Turn/QuickRules.php#quick)).

<a id="jouer-par-un-effet"></a>
**Un effet qui joue ou appelle une carte** passe par le geste du tour, jamais par une seconde écriture : `play`
(11.7.2, 11.7.3) la retire de la main, du trash ou du deck et l'entre par
[`PlayACard::byEffect()`](../../Game/Turn/PlayACard.php#jouer-par-un-effet) — un Program tenu hors de toute zone le
temps de son texte (4.14.2), un Gear à un porteur ami choisi à `effects.N.holder` (4.10.2), une Unit au field en Lag,
« *when you play* » entendu (FAQ A142) —, une carte invalide n'étant pas jouée (11.7.1.1) ; un `play` qui n'est pas
« *for free* » n'offre que les cartes que son siège peut payer, à leur coût modifié
([`PayableTargets`](../../Game/Request/Effect/PayableTargets.php#les-cartes-payables), ADR 0707) ; `call` retourne une Legend
face cachée du Legends area par [`CallALegend::flipped()`](../../Game/Turn/CallALegend.php#appeler), son orientation
gardée et son `{CALL}` déclenché (11.14.1), une fois par tour (11.14.2, FAQ A209, A274). Le coût d'une carte qu'une
instruction a désignée se compare (« *its cost* », `CompareCondition`).

<a id="les-formes-ecrites"></a>
**Les formes des verbes écrits** se lisent dans la classe commune qui les sert, jamais pour une carte : une pièce
comparée à une autre ou à un dé (« *less power than a friendly Unit* », « *the value of a friendly d20* »), existentielle,
par [la référence](../../Game/Request/Effect/Reference.php#la-reference) ; un Eddie ami ; « *for each* » multipliant la
cible choisie (une paire de valeurs, un Gig min) ; le Gig mesuré d'une « *power equal to a friendly max Gig* », demandé
à `effects.N.measured` ([le rôle mesuré](../../Game/Request/Effect/Asked.php#le-role-mesure)) ; « *each player* »
répondant siège par siège, le joueur du tour d'abord (10.33, [chaque joueur](../../Game/Request/Effect/Asked.php#chaque-joueur)) ;
la mémoire d'un Program, une ligne lisant ce qu'une ligne plus tôt a lié (4.14.2, [la mémoire](../../Game/Effect/Held.php#la-memoire-d-un-program)) ;
« *choose a card type* » ([`choose`](../../Game/Effect/Handler/ChooseHandler.php#choose)) ; « *steals 1 fewer Gig* »,
compté partout où un vol se compte ([moins de Gigs](../../Game/Effect/Persistent/StealsFewer.php#moins-de-gigs)).
La cible d'un `ready`, ou d'un `spend` qui n'est pas celui d'une pièce rivale, n'est jamais une carte déjà ainsi tournée
(10.5) ; « *Spend a rival Unit* » offre toute Unit rivale, prête ou déjà dépensée, celle-ci n'étant pas dépensée de
nouveau et recevant la suite de l'effet ([le filtre](../../Game/Request/Effect/PieceFilter.php#tournable), [ADR
0803](../../../../../docs/adr/0803-spend-a-rival-unit-peut-choisir-une-unit-deja-depensee.md)).

<a id="les-interdictions-a-duree"></a>
**Une interdiction, une permission ou une obligation à durée** (`cannot`, `can`, `must` : « *can't attack until your
next turn* », « *can attack rival Units this turn* », « *must attack next turn if it can* ») n'accomplit pas son verbe :
[`RestrictionHandler`](../../Game/Effect/Handler/RestrictionHandler.php) écrit un effet à durée sans montant sur les
pièces qu'elle nomme, qui survit à sa source (10.23, FAQ A58, A294), et
[`Restrictions`](../../Game/Effect/Restriction/Restrictions.php#le-lecteur) le lit au ready, à l'attaque, au passage
du tour, au vol et à la défaite d'un combat, « *can't* » l'emportant (2.6). « *The next time this Unit attacks this
turn* » finit à cette attaque ([`Lasting::attacked()`](../../Game/Effect/Lasting.php)) ; « *these effects* » donnés à
une Unit sont tenus par elle ([`GivenEffects`](../../Game/Effect/GivenEffects.php#ces-effets)) ; une condition qui
regarde le tour en arrière (« *unless you played a Program this turn* ») lit la marque que son événement écrit
([`EventCondition`](../../Game/Effect/Handler/EventCondition.php#un-evenement-de-ce-tour)) ; « *This effect costs -1 €$
for each …* » se compte au paiement d'une activation
([`ActivationCost`](../../Game/Effect/ActivationCost.php#le-cout-d-une-activation)). « *The next time a friendly Unit
loses a fight this turn* » attend l'Unit choisie à la résolution
([`Awaited`](../../Game/Effect/Event/Awaited.php#la-prochaine-fois)), et « *the next time a rival Unit fights this turn,
it doesn't defeat …* » est une borne écrite sur l'Unit choisie, tenue pendant ce combat
([`EffectNodes`](../../Game/Effect/EffectNodes.php#une-borne), ADR 0702).
Un persistant qui change un geste — un combat gagné, un blocage interdit, un appel gratuit, le premier Gear d'une
sorte moins cher chaque tour, « *your next Program* » — se lit là où le geste se fait
([`Gestures`](../../Game/Effect/Persistent/Gestures.php#les-gestes)), et plusieurs remplacements de même sorte sur une
action se demandent au joueur affecté
([`ReplacementOrder`](../../Game/Effect/Replacement/ReplacementOrder.php#l-ordre), ADR 0710).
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
porte pas est nommé là où il entrera — sur la carte (Legend connue : [`CardInstance`](../../Game/State/CardInstance.php)) —,
par une version du contrat d'état.
