# Task 240 — Les deux contextes d'évaluation (`PlayGame` / `AnalyseGame`), l'enveloppe `Term` et les cases d'information

**Étape :** phase-3/E1 · **Statut :** cadrée · **Dépend de :** — · **Vague :** V1

**Cadrée le 2026-11-06** (Raulnet : « *Oui, cadre la task A* », après les sept validations de
[`CADRAGE.md`](CADRAGE.md) — [ADR 0166](../../../adr/0166-le-decoupage-de-e1-est-valide-utrecht-en-pause.md)).
**Première task de l'étape E1**, la task **A** du découpage. Affectée à `opus-moteur` **en worktree** (elle touche
`src/Core/` et `src/Plugin/Riftbound/`). Zéro politique modifiée, zéro schéma d'état, zéro écran : une task de
**contrats** — deux interfaces Core, un objet valeur Core, un vocabulaire fermé côté plugin, deux objets de contexte, et
le test qui tient la frontière entre eux. Elle est **V1** au sens de `DECOUPAGE.md` : « *les points d'extension se posent
en V1 : chaque contrat dit ce que les étapes suivantes y ajouteront* » (règle 6), et plusieurs de ses types sont livrés
**vides à dessein**, avec le nom de la task qui les remplira.

Le fait qui la fonde est la guideline §2.1 : deux contextes d'évaluation, `PlayGame` (ce qu'un siège voit) et
`AnalyseGame` (l'état complet, qui fournit une vue de siège **par composition, jamais par héritage**), et « *un test tient
la frontière : aucune classe de `Game/Decision/` ne dépend d'une classe du contexte d'analyse* » — l'invariant
**RFT-IA-001** (§12). Aujourd'hui la frontière existe pour les **politiques** (`PolicyViewIsolationTest`, RFT-GAME-023 :
aucune signature publique de `Game/Decision/` n'accepte `Boardgame`, `Player` ni `Zone`), mais le contexte d'analyse
n'existe pas, donc rien ne peut encore en dépendre et rien ne le vérifie. Tout ce que E1 construit ensuite (le coureur de
scénario de C ne montre à l'IA que `PlayGame` ; la Connaissance de D est une entrée de `PlayGame`) a besoin que ces deux
noms existent et que la frontière soit un test avant d'être une consigne.

<a id="entree-240"></a>
## Mesure d'entrée — à faire en T1, avant d'écrire un contrat

Ce que les vues d'aujourd'hui **cochent de fait**, lu dans les fabriques et non supposé. Pour chacune des fabriques de
vue (`Service/GameSetup/MulliganViewFactory.php`, `MainPhaseViewFactory.php`, `ReactionViewFactory.php`, et la vue de
choix construite dans `RiftboundPlayCardAction.php` — quatre fichiers construisent une vue ; l'agent complète la liste par
`grep -rln "new .*View(" src/Plugin/Riftbound/Service`), une ligne : **quelles cases du vocabulaire de T3 la vue remplit**
(sa main : oui ; la composition de son propre deck : `MulliganView::$runeSupply` oui ; la decklist adverse : ? ; un
comptage des cartes vues : ? ; une probabilité de pioche : ?). Le résultat attendu, à **confirmer et non à écrire
d'avance** : tout siège CPU joue aujourd'hui au **niveau 1** (sa decklist, sa main, l'information publique), et aucune
politique ne lit la decklist adverse — `RiftboundSeatPolicyResolver` le dit en toutes lettres (« *`$opponentPlan` reste
`null` ici — la couche qui croit quelque chose de l'adversaire n'existe pas* »). Si une vue coche déjà une case de niveau
2, la fiche le publie et **ne la retire pas** : ce serait un changement de politique, hors de cette task.

Et les comptes de départ, rejoués en T6 : `make test` par suite (`engine`, `cardast`, `deck`, `core`),
`make test-suites-check`, `riftbound:game:measure` Lux/Garen 30 graines
([ligne de référence de la 236](../E0-prealables/task-236-le-convertisseur-riftbound-gg-et-les-huit-listes-d-utrecht.md#game-measure-236) :
12-18, 21 614 pas, 1 284 cartes jouées) et Azir/Viktor 30 graines (0-30).

<a id="fichiers-240"></a>
## Ce qui existe, `fichier:ligne`

- `src/Core/Contract/DeckChainsInterface.php`, `MechanicsBacklogInterface.php` — **la forme des contrats optionnels** :
  `#[AutoconfigureTag('app.…')]` sur l'interface, `supports(Game)` comparé sur le slug, un payload que « *le Core
  transporte, il ne lit pas* ». `src/Core/Mechanics/MechanicsBacklogService.php` — le résolveur générique (`AutowireIterator`
  sur le tag, `supports()` ≠ réponse vide, `null` ≠ `[]`), **31 lignes utiles à recopier**, et `Core/Mechanics/` est le
  précédent d'un domaine Core **sans entité ni table** (`.agent/architecture.md` § « Les domaines du Core »).
- `tests/Core/Mechanics/MechanicsBacklogServiceTest.php` — le test d'un résolveur avec des fournisseurs factices : le
  modèle de T2.
- `src/Core/Deck/Analysis/DeckAnalyseResult.php` — un objet valeur Core `final readonly` dont les payloads restent des
  tableaux opaques : la stance de `Term`.
- `tests/Plugin/Riftbound/Game/Decision/PolicyViewIsolationTest.php` — balaie `Game/Decision/` par réflexion, lit le FQCN
  **dans la source** (`classIn()`), refuse `Boardgame`/`Player`/`Zone` dans toute signature publique d'une `NamedPolicy`,
  et exige qu'une politique se nomme. **Il ne regarde que les politiques** (`policyClasses()` filtre sur `NamedPolicy`) :
  les vues, critères et objets de plan n'y répondent pas — ce que T5 étend.
- `src/Plugin/Riftbound/Game/Decision/Mulligan/MulliganView.php` — le docblock qui pose la règle d'information (« *a policy
  sees what a player can see* »), ce qui est **absent** (ordre des decks, main adverse, `rngSeed`), et la phrase qui
  compte pour cette task : le masquage « *must eventually become that one definition rather than a second one beside
  it* ». `Game/Decision/CLAUDE.md` importe `.agent/ai.md` quand on y travaille.
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSessionProjection.php:87` — **le masque par siège qui existe déjà** :
  `project(GameSession, GameSnapshot, ?int $forSeat)` (contrat `GameSessionPlayInterface.php:60`), « *un masque avant
  d'être un format* », graine jamais servie. C'est la définition unique du « public » que le docblock de `MulliganView`
  appelle ; la task ne la duplique pas et ne la modifie pas.
- `src/Plugin/Riftbound/Service/GameSetup/RiftboundSeatPolicyResolver.php:97` — le profil complet d'un siège
  (`ResolvedSeatProfile`, une politique par genre d'attente) ; `RiftboundSessionSetup.php:62-67`
  (`defaultSeatBehaviour()`, `seatBehaviours()`) et `Core/Session/Service/GameSessionService.php:56-66` — la chaîne « le
  plugin fournit le défaut, l'écran offre la liste, le serveur refuse le reste » (ADR 0105). **Aucun siège ne nomme
  aujourd'hui un niveau d'information** ; voir [⚖️ n°4](#arbitrages-240).
- `src/Plugin/Riftbound/Game/Boardgame.php:3783-3836` — `randomizerFor($operation)`, `deriveSeed()` : ce qu'un contexte
  d'analyse **tient** et qu'un contexte de jeu ne doit jamais tenir.
- `src/Plugin/Riftbound/Service/DeckAnalyse/RiftboundDeckCompositionBuilder.php` — la composition d'un deck par section,
  **post-substitution** : la forme d'une « decklist » au sens de la règle 103 (légende championne, deck principal avec le
  champion choisi, douze runes, champs de bataille), à réutiliser plutôt qu'à réécrire.
- `src/Core/Math/Hypergeometric.php` — stateless ; **non appelé ici** (la case « probabilités de pioche » est nommée en
  T3, calculée en D).
- `phpunit.dist.xml:40-125` — chaque répertoire de test dans **exactement une** suite (`make test-suites-check`) : un
  nouveau répertoire s'y ajoute ou la suite est rouge.
- `.agent/ai.md` (importé à la racine), `.agent/architecture.md` § « Les domaines du Core » — la doctrine que T6 met au
  présent en une phrase chacune, jamais plus (`.agent/conventions.md` § « Où va l'historique »).
- `docs/guideline-ia-coach.md` §1 (vocabulaire : Connaissance, Projection), §2.1-2.3, §6.4 (l'échelle **native** par
  indicateur, 0-10 provisoire pour la pertinence), §12 (RFT-IA-001, 003), §15 n°6 — les cibles des docblocks.

<a id="tranches-240"></a>
## Tranches

**T1 — la mesure d'entrée** (V1, lecture seule).
Livre : la section [`## Mesures`](#mesures-240) de ce dossier remplie avec la table « vue × cases cochées de fait » et
les comptes de départ. Aucun fichier de `src/` ne bouge. C'est la tranche qui dit si le « niveau 1 partout » est un fait
ou une croyance **avant** que T3 en fasse un préréglage.

**T2 — l'enveloppe `Term`** (V1, Core, pur).
Livre : `src/Core/Evaluation/Term.php` — `final readonly`, les cinq champs du ⚖️ n°6 de la guideline :
`name` (string, l'identifiant du plugin), `value` (`int|float|string|bool|null`), `scale` (string, **l'échelle native
déclarée par le plugin**, opaque pour le Core : `0-10`, `count`, `might`… — §6.4 : « *chaque indicateur déclare son
échelle native* »), `status` (`TermStatus` : `measured`, `unavailable`, `refused`) et `reason` (`?string`, clef opaque du
plugin, comme `session_decisions.kind`). Trois constructeurs nommés et **rien d'autre** : `measured(name, value, scale)`
(valeur non nulle, échelle non vide, raison `null`), `unavailable(name, reason)` et `refused(name, reason)` (valeur et
échelle absentes, raison non vide). `toArray()` pour le journal et l'API, dans la forme des payloads que le Core stocke
sans lire. **Le Core n'interprète ni `name`, ni `scale`, ni `reason`** : le docblock le dit avec le renvoi à
`DeckChainsInterface#core-ne-lit-pas`. Pas de normalisation, pas de part d'un total (§6.4) : un `Term` porte un niveau,
jamais un pourcentage — et le docblock le dit. Tests `tests/Core/Evaluation/TermTest.php` : les trois constructeurs, les
quatre refus (mesuré sans échelle, mesuré à valeur nulle, indisponible sans raison, refusé sans raison), l'aller-retour
`toArray()`. `tests/Core/Evaluation/` entre dans la suite `core`.

**T3 — les deux contrats Core et leurs résolveurs** (V1, Core).
Livre : `src/Core/Contract/PlayGameInterface.php` (`#[AutoconfigureTag('app.play_game')]`) et
`AnalyseGameInterface.php` (`app.analyse_game`), chacun `supports(Game): bool` plus **une** méthode :
`playGame(GameSession $session, GameSnapshot $snapshot, int $seat, array $boxes): array<string, Term>` et
`analyseGame(GameSession $session, GameSnapshot $snapshot): array<string, Term>` — les cases en `list<string>`
d'identifiants du plugin (le Core ne connaît pas l'enum de T4, même contrat que `behaviour`), les termes clefés par
`name`. **Le docblock de chaque interface recopie la ligne de la table §2.1** (ce qu'il lit, qui l'appelle) et nomme ses
points d'extension : `PlayGame` recevra la Connaissance (D) et la Projection (E5) **par le plugin**, jamais par un
paramètre Core ; `AnalyseGame` est « *inaccessible depuis le chemin de décision* » et le dit. Deux résolveurs,
`src/Core/Evaluation/PlayGameService.php` et `AnalyseGameService.php`, **copie conforme** de `MechanicsBacklogService`
(`supports()` ≠ réponse vide, `null` quand aucun plugin ne répond). Tests `tests/Core/Evaluation/` avec des fournisseurs
factices : un jeu supporté, un jeu sans fournisseur rend `null` et `supports()` faux, deux fournisseurs → le premier qui
supporte.

**T4 — le vocabulaire fermé des cases** (V1, plugin, pur).
Livre : `src/Plugin/Riftbound/Game/Decision/Information/InformationBox.php` — un **enum string** en deux familles, et
chaque cas porte sa famille et ce qu'il **requiert** :

| Case | Famille | Requiert | Niveau |
|---|---|---|---|
| `own_decklist` | information | — | 1 |
| `own_hand` | information | — | 1 |
| `public_information` | information | — | 1 |
| `opponent_decklist` | information | — | 2 |
| `seen_cards_count` | calcul | `public_information` | 2 |
| `draw_probabilities` | calcul | `own_decklist`, `seen_cards_count` | 2 |
| `full_state` | information | — | 3 |

`InformationLevel.php` — les trois niveaux comme **préréglages** (`boxes(): list<InformationBox>`), recopiés de la table
§2.2. `InformationBoxes.php` — l'ensemble coché, **validé à la construction** : une case dont une dépendance manque est un
refus nommé (`InformationBoxesException`, la case et la dépendance), `forPlay(...)` refuse `full_state` (« *jamais
cochable en partie* »), `forAnalysis(...)` l'accepte ; `has(InformationBox)`, `ids(): list<string>` (ce que le contrat
Core transporte). La variante « mémoire limitée » du niveau 1 (N dernières cartes du trash, §2.2) est **nommée dans le
docblock comme point d'extension** et non livrée : une case à paramètre n'entre pas dans un enum, et rien ne la lit
avant D. **Le docblock d'`InformationBox` liste les informations publiques et privées avec leur règle**, chaque numéro
**vérifié dans `document/RULES_INDEX.md`** par l'agent (jamais recopié de la guideline sans l'ouvrir) : la decklist au
sens de la 103, la zone du deck de runes (108.5), le mulligan et le nombre de cartes changées (117), l'existence d'une
carte cachée (811), d'un équipement déployé (830) ; la main et l'ordre des deux decks sont **privés** ; « la decklist
adverse n'est jamais une information publique : c'est une case du niveau 2 ». Tests
`tests/Plugin/Riftbound/Game/Decision/Information/` : les trois préréglages contiennent exactement les cases de la
table, chaque niveau inclut le précédent, `draw_probabilities` seul est refusé avec le nom de la dépendance, `full_state`
refusé en jeu et accepté en analyse, et **sept cas** — un test qui compte, pour que l'enum ne grandisse pas en silence.

**T5 — les deux contextes du plugin** (V3, lit un snapshot).
Livre, côté décision : `Game/Decision/Context/PlayGameContext.php` — `final readonly`, ce que §2.1 nomme et **rien
d'autre** : `seatIndex`, `boxes` (`InformationBoxes`, construit par `forPlay()`), `ownDecklist` (la composition de
`RiftboundDeckCompositionBuilder`), `opponentDecklist()` — **accessible seulement si `opponent_decklist` est coché**,
sinon un refus nommé (`InformationNotChecked`, [⚖️ n°3](#arbitrages-240)) : RFT-IA-003, « *un champ caché est absent
de la vue, jamais vide ni nul* » —, `knowledge` (`Game/Decision/Belief/Knowledge::empty()`, le type vide que D remplit,
dossier fixé par le ⚖️ n°7 de l'ADR 0166) et `projection` (`Game/Decision/Projection/Projection::none()`, le type vide
que E5 remplit). **La vue du siège n'y est pas** : elle reste la vue par genre d'attente que la politique reçoit déjà
(`MulliganView`, `MainPhaseView`…), le contexte s'y ajoute et ne la remplace pas — l'évaluateur de E3 décidera de ce qu'il
lit. **Aucun `Boardgame`, `Player`, `Zone`, aucune graine** : c'est ce que T6 vérifie. Sa fabrique,
`Service/GameSetup/PlayGameContextFactory.php`, lit le snapshot et les decks des sièges (`game_session_seats.deck_id`,
`ON DELETE SET NULL` : un deck absent est un refus nommé, pas une decklist vide).
Côté analyse : `Service/Analysis/AnalyseGameContext.php` — tient le `Boardgame` **restauré depuis le snapshot** (l'état
complet) et rend une vue de siège **par composition** : `forSeat(int $seat, InformationBoxes $boxes): PlayGameContext`
appelle la fabrique ci-dessus, n'hérite de rien. `Service/Analysis/RiftboundAnalyseGame.php` implémente
`AnalyseGameInterface` ; `Service/GameSetup/RiftboundPlayGame.php` implémente `PlayGameInterface` (il vit avec les
fabriques de vue, pas avec l'analyse) ; `supports()` sur le slug. **Ce qu'ils rendent en E1** : un seul terme,
`Term::unavailable('evaluation', 'no_evaluator')` ([⚖️ n°2](#arbitrages-240)) — un aveu nommé, celui que le niveau
« explication » du coureur de C relaiera, jamais un tableau vide qui se lirait « rien à dire ». Tests sur un snapshot de
fixture (la forme de `tests/Plugin/Riftbound/Service/GameSetup/`) : `PlayGameContext` au niveau 1 refuse
`opponentDecklist()` avec le nom de la case, au niveau 2 la rend et elle est **celle du siège d'en face**, `full_state`
est refusé par `playGame()` et accepté par `analyseGame()`, le terme rendu est `unavailable` / `no_evaluator`,
`forSeat()` rend un contexte égal à celui que `playGame` construit pour le même siège et les mêmes cases.
`tests/Plugin/Riftbound/Service/Analysis/` entre dans la suite `engine`.

**T6 — le test de frontière, et la doctrine au présent** (V1).
Livre : `tests/Plugin/Riftbound/Game/Decision/DecisionAnalysisBoundaryTest.php` — **RFT-IA-001**, nommé dans le docblock.
Deux assertions structurelles sur **tout** `Game/Decision/` (pas seulement les politiques) : (a) aucun fichier ne
mentionne `App\Plugin\Riftbound\Service\Analysis\`, `AnalyseGameInterface` ni `AnalyseGameService` — lu dans la source,
`use` comme FQCN inline ; (b) aucune classe de `Game/Decision/Context/`, `Belief/`, `Projection/` et `Information/`
n'accepte `Boardgame`, `Player` ni `Zone` dans un constructeur ou une méthode publique — l'extension de
`PolicyViewIsolationTest` aux objets que les politiques **reçoivent**, que celui-ci exclut explicitement (« *ce sont eux,
précisément, que les politiques reçoivent* »). Le test existant ne bouge pas ; le nouveau réutilise sa lecture du FQCN
dans la source. Puis la doctrine : `.agent/ai.md` gagne **une phrase** (les deux contextes existent, `AnalyseGame` est
hors du chemin de décision, lien vers ce dossier), `.agent/architecture.md` § « Les domaines du Core » gagne
`Core/Evaluation/` à côté de `Core/Mechanics/` (second domaine sans entité ni table), et `.agent/plugin.md` ajoute les deux
contrats à la table « contrats optionnels » (**résolu par** `PlayGameService` / `AnalyseGameService`). Rien d'autre :
pas de ligne dans le README d'étape, pas de SUIVI, pas d'INDEX (règle 5 de la procédure).

**T7 — la mesure de sortie** (V4).
Livre : [`## Mesures`](#mesures-240) complété — `make test` par suite avant/après, `make test-suites-check` vert avec
les deux répertoires ajoutés, `make stan` sans ligne neuve, `make cs-check`, `make docs-check` ; `riftbound:game:measure`
Lux/Garen 30 graines **identique graine par graine** et Azir/Viktor 30 graines : aucun fichier de cette task n'est sur le
chemin d'une partie, donc **tout écart est un défaut**, pas une mesure. `make effects-coverage` identique.

**Ordre** : T1 → T2 → T3 → T4 → T5 → T6 → T7. T2-T3 (Core) et T4 (plugin) sont indépendants ; T5 a besoin des trois.

<a id="arbitrages-240"></a>
## ⚖️ — posés avec recommandation, confirmés par Raulnet le 2026-11-06

**Les quatre sont confirmés, chacun sur sa recommandation** (2026-11-06, le jour du cadrage) : l'agent ne les rouvre pas.

Les ⚖️ n°6 (noms, enveloppe) et n°10 (hors de cette task) sont tranchés par l'ADR 0166 et ne se rouvrent pas. Restent
ceux que ce cadrage fait apparaître :

1. **Le domaine Core qui accueille `Term` et les deux résolveurs.** `Core/Contract/` ne porte que des interfaces ;
   `Core/AI/` porte les poids et le scorer de l'étage 4, que RFT-IA-005 sépare des étages 1-3. **Recommandation :
   `src/Core/Evaluation/`**, nouveau domaine **sans entité ni table** comme `Core/Mechanics/` — un `Term` est une mesure
   d'un instant, rien ne le stocke. Le nom dit la chose que les deux contextes rendent, et il reste libre pour E3.
2. **Ce que `playGame()` et `analyseGame()` rendent tant qu'aucun évaluateur n'existe.** **Recommandation : un seul
   terme, `unavailable` / `no_evaluator`**, plutôt qu'un tableau vide : le coureur de C a besoin d'un refus **nommé** au
   niveau explication (CADRAGE, task C), et un `[]` se lirait « rien à évaluer ». E3 remplace ce terme par les siens et
   le test de T5 par les siens.
3. **La decklist adverse non cochée : accesseur qui refuse, ou propriété nullable.** **Recommandation : l'accesseur
   refuse** (`InformationNotChecked`, nomme la case). RFT-IA-003 dit « *absent, jamais vide ni nul* » : un `null` lu par
   une politique se confond avec « l'adversaire n'a pas de deck », et rien ne le signalerait ; un refus ne se lit pas par
   erreur. `has(InformationBox)` existe pour demander avant de lire.
4. **Le niveau d'information d'un siège en partie : câblé maintenant ou point d'extension.** Aucun `behaviour` ne nomme
   un niveau, et T1 doit confirmer que tout siège joue de fait au niveau 1. **Recommandation : point d'extension, câblé
   par D** — tant qu'aucune Connaissance ne distingue le niveau 1 du niveau 2, un siège « niveau 2 » jouerait exactement
   comme un siège « niveau 1 » et le journal le dirait sans que rien ne le fonde. `InformationBoxes::forPlay()` est le
   refus de `full_state` ; le résolveur de siège le portera quand un profil nommera ses cases (le « refusé par le
   résolveur de siège » du CADRAGE est donc **D**, et cette fiche le dit pour que D ne l'oublie pas).

<a id="criteres-240"></a>
## Critères d'acceptation

- `Term` n'a que trois façons de naître et chacune refuse ce qui la contredit ; le Core ne lit ni `name`, ni `scale`, ni
  `reason` (aucun `match`/`switch` dessus hors du plugin).
- Les deux contrats sont tagués, résolus par `supports(Game)`, et un jeu sans fournisseur rend `null` — jamais `[]`.
- Le vocabulaire des cases compte **sept** cas, deux familles, des dépendances fermées ; les trois niveaux sont des
  préréglages recopiés de §2.2 ; `full_state` est refusé en jeu par construction.
- `PlayGameContext` ne tient ni `Boardgame`, ni `Player`, ni `Zone`, ni graine ; la decklist adverse ne se lit que cochée ;
  `AnalyseGameContext::forSeat()` **compose**, et un test le prouve par égalité avec le chemin `playGame`.
- `DecisionAnalysisBoundaryTest` rend RFT-IA-001 structurel et échoue si un `use` de `Service\Analysis\` entre dans
  `Game/Decision/` (l'agent le prouve une fois en l'ajoutant puis en le retirant, et le dit dans le journal).
- `make test` vert, chaque nouveau répertoire dans exactement une suite ; `game:measure` identique graine par graine sur
  les deux paires ; `make stan`, `make cs-check`, `make docs-check` verts.
- Rien de cette task ne change une décision prise : `session_decisions` d'une partie rejouée est identique.

<a id="hors-240"></a>
## Hors périmètre

- La source de pioche déclarée et la politique déclarée d'actions, la graine `null` (task **B**) ; le format de
  scénario, son coureur et le test d'invariance (task **C**, qui **consommera** `PlayGameInterface`) ; le contenu de
  `Knowledge`, les niveaux 1 et 2 calculés, les trois familles génériques, `Hypergeometric` (task **D**) ; la
  `Projection` remplie (E5) ; tout évaluateur, toute lecture, tout terme mesuré (E3).
- Le câblage d'un niveau d'information sur un siège ou un `behaviour` (⚖️ n°4 → D) ; la variante « mémoire limitée ».
- Toute modification d'une vue ou d'une politique existante, même si T1 trouve une case de niveau 2 cochée de fait :
  publiée, pas corrigée.
- Le masquage HTTP (`RiftboundSessionProjection`) : réutilisé par référence, ni dupliqué ni modifié.
- Utrecht-A et Utrecht-B (en pause, ADR 0166).

<a id="mesures-240"></a>
## Mesures

*À remplir par l'agent en T1 (entrée) et T7 (sortie).*

<a id="journal-240"></a>
## Journal des .agent

*À remplir à la livraison : les phrases ajoutées à `.agent/ai.md`, `.agent/architecture.md`, `.agent/plugin.md`, mot pour
mot, et rien d'autre.*
