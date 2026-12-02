# Le moteur de One Piece Card Game — point d'entrée

Ce fichier dit ce qu'est le moteur, où vit son code, comment son état est fait et quelles règles le tiennent. Il ne
porte **aucun compte** : les mesures vivent dans les fiches qui les ont produites (voir [Les mesures](#mesures)).

## Le Draft

<a id="draft"></a>

Le moteur est **en Draft** ([ADR 0223](../../../../../docs/adr/0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md),
[ADR 0250](../../../../../docs/adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)) :
un moteur en mémoire, sur les decks en place, qui sert à apprendre et peut être réécrit ou jeté. « Draft » veut dire
**aucun contrat stable** — pas de table, pas de migration, pas d'écran, rien dans `make db` ; seul l'état a son
contrat, figé en 1.0 ([`state.md`](state.md),
[ADR 0365](../../../../../docs/adr/0365-un-snapshot-one-piece-porte-l-etat-tel-quel-les-mouvements-sont-servis-a-cote.md)). Il garde les gardes du dépôt (tests, `stan`,
conventions de taille) et n'importe aucune classe d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : le moteur de Riftbound
se lit pour la méthode, jamais pour le code. **En sortir est un ADR.**

<a id="la-porte"></a>

**Il en sort par les trois contrats de siège du Core**
([ADR 0364](../../../../../docs/adr/0364-le-moteur-one-piece-sort-du-draft-par-les-contrats-du-core-un-snapshot-par-fait-e6-s-ouvre.md)),
un par fiche. `Service/GameSetup/OnePieceSessionSetup` (`GameSessionSetupInterface`) crée une partie par
`POST /api/sessions` et écrit son snapshot 0, l'état d'avant la mise en place
([fiche E5/4.3](../../../../../docs/tasks/one-piece/E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md)).
`Service/GameSetup/OnePieceSessionPlay` (`GameSessionPlayInterface`) la joue par `/advance`, `/action` et `/state`, et
`OnePieceSessionLifecycle` (`GameSessionLifecycleInterface`) dit quand elle commence et quand elle est finie
([fiche E5/4.4](../../../../../docs/tasks/one-piece/E5-moteur/4.4-jouer-une-action-et-avancer.md)) : un snapshot par
fait et par pas imposé — trois pour la mise en place, un par procédure, puis un par suite de pas jusqu'à la demande
suivante —, une ligne `session_decisions` par fait, l'état relu du dernier snapshot à chaque requête, le moteur joué
**pas à pas** (`Referee::stepwise()`, `Advance::step()`). La projection sert à un siège ce qu'il voit (`masked: true`,
[`state.md`](state.md#projection), [fiche E5/4.5](../../../../../docs/tasks/one-piece/E5-moteur/4.5-la-projection-par-siege.md)) ; tout coût
qu'un siège humain paie — d'une carte jouée, d'un Événement `[Contre]`, d'une activation, d'un « You may … : » — passe
par le tampon, gardé dans sa ligne en base et servi sous `payment` ([`state.md`](state.md#payment)).

## Où vit le code

<a id="code"></a>

Tout le moteur est sous [`Game/`](../../Game/), et **chaque classe y porte l'attribut `#[Draft]`**
([`Game/Draft.php`](../../Game/Draft.php)), qui vit lui-même dans `Game/` et se porte : il disparaîtra avec le Draft.
Le garde `tests/Plugin/OnePieceCardGame/Game/DraftGuardTest.php` tient les deux moitiés de la règle — toute classe de
`Game/` porte l'attribut ; rien hors de `Game/` (ni `Ast/`, ni `Command/`, ni le Core, ni un autre plugin) ne nomme
une classe qui le porte, **sauf les portes que le garde liste fichier par fichier** — les classes de
`Service/GameSetup/` qui implémentent un contrat de siège ou qu'un contrat de siège atteint, aucune ne portant
l'attribut ([La porte](#la-porte)).

| où | quoi |
|---|---|
| `Game/State/` | l'état d'une partie et ses vocabulaires fermés : zones, phases, étapes du combat, états d'une DON!!, causes de fin — chaque valeur cite sa règle, vérifiée par le parseur du règlement |
| `Game/State/GameStateInvariants.php` | le vérificateur que les tests de chaque fiche appellent |
| `Game/State/GameStateVersion.php`, `Resources/Schema/GameState.schema.json` | la version du contrat d'état, sa relecture stricte et son schéma ([`state.md`](state.md)) |
| `Game/Fact/` | le fait enregistré, son paiement, la suite des faits et le contrat `(état, fait) → état` |
| `Game/LiveGame.php`, `Game/PaymentBuffer.php` | la partie en cours : l'état enregistré, ses faits, et **à côté**, le tampon de paiement |
| `Game/Request/` | ce que le moteur demande et ce qu'un siège peut répondre : les genres de demande, les actions légales, le contrat de leurs sources ([Les demandes](#demandes)), et l'action choisie devenue un fait (`ActionFact`) |
| `Game/Referee.php`, `Game/Ruling.php`, `Game/DraftRules.php` | la boucle par laquelle une partie avance, et la liste des règles qu'elle compose ([La boucle](#boucle)) |
| `Game/Procedure/` | les pas que le règlement impose sans choix, et « avancer » ([La boucle](#avancer)) |
| `Game/Chance.php`, `Game/Draws.php`, `Game/SeededDraws.php`, `Game/Declared/` | la seule source de hasard, à la graine, et les tirages déclarés d'une partie sans graine ([Le hasard](#hasard)) |
| `Game/Card/` | les deux ports vers ce qu'une carte est : ce qu'elle imprime (le corpus) et ce que le compilateur a lu de son texte (les artefacts), par numéro, sans base ([Le corpus](#corpus)) |
| `Game/Move/` | les déplacements que plusieurs règles partagent (piocher, déplacer une carte d'une zone à une autre, les DON!! qui suivent la carte, donner des DON!! à une carte) |
| `Game/GiveDon/` | donner des DON!!, `6.5.5` ([Donner des DON!!](#donner-des-don)) |
| `Game/Setup/` | la mise en place, `5.2.1` ([La mise en place](#mise-en-place)) |
| `Game/Turn/` | le tour, `6.2` → `6.6`, et ce que « premier tour » veut dire ([Le tour](#tour)) |
| `Game/Play/` | jouer une carte en la payant, `6.5.3` et `2.7`, et placer une carte jouée, que l'action et l'effet `play` partagent ([Jouer une carte](#jouer)) |
| `Game/Policy/` | le contrat d'une politique de siège CPU, `random_legal` et `not_for_nothing:kind` ([Jouer une partie](#jouer-une-partie)) |
| `Game/Run/`, `Game/Console/` | une partie jouée en mémoire, sa trace, et les commandes `onepiece:game:draft`, `onepiece:game:skipped` et `onepiece:engine:coverage` ([Jouer une partie](#jouer-une-partie), [Ce que le moteur n'exécute pas](#ce-que-le-moteur-n-execute-pas)) |
| `Game/Run/DraftBench.php`, `Game/Run/OfferSizes.php`, `Game/Run/ProtocolPairs.php` | la mesure du Draft sur les paires du protocole et la commande `onepiece:draft:measure` ([La mesure et le bilan du Draft](#bilan-du-draft)) |
| `Game/Coverage/` | le registre statique du moteur, carte par carte, et le rapport de ce que des parties n'ont pas exécuté ([Ce que le moteur n'exécute pas](#ce-que-le-moteur-n-execute-pas)) |
| `Game/Battle/` | le combat en cinq étapes, `7.1`, la lecture de la puissance, le blocage, le `[Déclenchement]` et l'étape de Contre ([Le combat](#combat), [Les mots-clefs](#mots-clefs), [L'étape de Contre](#contre)) |
| `Game/Effect/` | la valeur dérivée, la lecture des mots-clefs d'effet, les effets permanents lus et les `Count` comptés, et la composition de ces lecteurs (`Readers`) ([Les effets en cours](#effets-en-cours), [Les mots-clefs](#mots-clefs)) |
| `Game/Resolve/` | l'exécuteur d'effets : la vérification, l'ordre de résolution, les conditions, les verbes, ce qu'un effet désigne sur le terrain, les réponses à un effet qui demande, le K.O. et les fenêtres qu'il ouvre, ce qui protège d'un K.O., les interdictions et les invalidations ([L'exécuteur](#executeur), [Le terrain](#terrain), [Le K.O.](#en-cas-de-ko), [Remplacer, interdire, invalider](#remplacer-interdire-invalider)) |
| `Game/Cost/` | les coûts d'effet et l'activation, `8.3` et `6.5.4` : lire un coût, le payer, `[Activation : Principale]`, `[Une fois par tour]` ([Les coûts d'effet](#couts-d-effet)) |
| `Game/End/` | le traitement des règles et ses deux défaites, `9.1`, `9.2.1`, l'abandon, `1.2.3`, et le nul de six tours passés, une règle de la plateforme ([La fin de partie](#fin-de-partie)) |

## Comment l'état est fait

<a id="etat"></a>

- **Immuable** : des objets `readonly` dont chaque `with…` rend un nouvel état ; aucune méthode ne vérifie une règle,
  aucune ne porte une préférence.
- **Sérialisable** en un tableau JSON stable (`toArray()` / `fromArray()`), relu à l'octet ; une relecture **lève**
  sur une clef manquante, un type faux ou une valeur inconnue. **Ce tableau est le contrat d'état 1.0** qu'un snapshot
  porte, clef par clef dans [`state.md`](state.md) ; `GameStateVersion::read()` lève aussi sur une version ou une clef
  inconnue.
- **Les neuf zones** de `3.1.1`, par leur règle (`3.2` → `3.10`). Sept tiennent des cartes, en **liste ordonnée dont
  l'indice 0 est le dessus** (le dessus du deck, de la Vie, de la Défausse) ; le deck DON!! et la zone de Coût sont
  **dérivés** des DON!! dont l'état le dit.
- **Une identité par carte et par DON!!**, attribuée par position dans la liste de deck (`s0-c00` le Leader, `s0-c01`
  → `s0-c50` le deck dans l'ordre de la liste, `s0-d01` → `s0-d10` les DON!!) : la même liste rend les mêmes
  identités, un mélange réordonne sans renommer. L'identité n'est **pas** secrète : la projection par siège (E6)
  renomme les cartes cachées.
- **Une DON!! a un état sur quatre** (au deck DON!!, redressée ou épuisée en zone de Coût, donnée) et, donnée, elle
  **pointe vers la carte qui la porte** ; la carte ne liste pas ses DON!!. Une seule source de vérité : une carte qui
  quitte le terrain laisse un porteur introuvable, que le vérificateur signale.
- **Complet** (E5-7) : l'identité et l'ordre des cartes cachées sont gardés, pour qu'une projection par siège soit une
  fonction de plus. Aucune projection ici.
- **Deux événements sont gardés pour une règle qui les lit plus tard** : un dégât infligé à un Leader sans Vie
  (`SeatState::$leaderDamagedWithoutLife`, écrit seulement vrai), que le traitement des règles lit (`9.2.1.1`)
  ([Le combat](#le-degat-sans-vie), [La fin de partie](#traitement-des-regles)) ; les cartes qui ont combattu un
  Personnage adverse pendant le tour (`SeatState::$battled`, écrit seulement non vide), que lit la condition « ce
  Leader a combattu un Personnage adverse pendant ce tour » ([A combattu](#a-combattu)).
- **Les effets en cours** ont leur forme ([Les effets en cours](#effets-en-cours)) ; ce sont les fiches qui résolvent
  un effet qui en écrivent. La demande en attente a sa forme ([Les demandes](#demandes)) ; ce sont les fiches de règle
  qui l'écrivent. **Les effets entre leur fenêtre et leur fin** — la file, la résolution en cours, les issues du dernier
  fait — sont `GameState::$resolution` ([L'exécuteur](#executeur)), écrit `null` quand rien n'est en vol. **Une carte
  dans aucune zone** — celle dont le `[Déclenchement]` est en cours d'activation (`10.1.5.3`) — y est tenue aussi
  (`outside`), et le vérificateur la compte avec les cinquante et une cartes de son siège ([Les mots-clefs](#trigger)).

## Rien que ce que rien ne redérive

<a id="rien-de-derive"></a>

**Aucune puissance, aucun coût courant n'est stocké** (E5-5) : ils se recalculent à chaque lecture depuis la carte
imprimée, les DON!! données pendant le tour de leur propriétaire (`6.5.5.2`) et les effets en cours. Un test parcourt
l'état sérialisé et refuse toute clef qui en porterait un.

## Rien par carte

<a id="rien-par-carte"></a>

Le moteur **exécute ce que l'artefact `CardAst` dit** ([`document/ast/`](../ast/README.md)). Aucun numéro de carte,
aucun nom de carte n'est écrit sous `Game/` ; une carte qu'il ne sait pas exécuter est un manque nommé — de l'AST ou du
moteur —, jamais un cas particulier dans le code. `NothingPerCardTest` balaie le répertoire.

## La mécanique applique, la décision choisit

<a id="mecanique-et-decision"></a>

L'état et ses transitions ne contiennent aucune préférence ; une politique de siège ne contient aucune règle
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

## Le fait et le tampon

<a id="fait-et-tampon"></a>

**Un mouvement de DON!! qui paie n'est pas un fait**
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
le paiement en cours vit dans un **tampon** tenu par le serveur, visible des deux joueurs, jamais dans un état
sérialisé, un snapshot ou la suite des faits. Le paiement effectué, le tampon est vidé et **un** fait s'écrit — le jeu
avec son paiement. **Donner une DON!! est une action**, enregistrée comme un fait. Le code est sous
[`Game/Fact/`](../../Game/Fact/), avec [`Game/PaymentBuffer.php`](../../Game/PaymentBuffer.php) et
[`Game/LiveGame.php`](../../Game/LiveGame.php).

<a id="le-fait"></a>

- **Un fait** (`Fact`) est une action d'un siège avec ce qu'elle a coûté : le siège, un genre du vocabulaire fermé
  `FactKind` (chaque genre cite sa règle), ce qu'il désigne **par identité**, une option quand la règle en ferme une
  (premier ou second, repiocher ou garder, activer ou refuser un `[Déclenchement]`), le nombre de DON!! d'un don, son
  **paiement** sur les genres qui paient, et `answers`, l'identifiant de l'action légale qu'il enregistre
  (`LegalAction::$id`, [plus bas](#boucle)). Un refus se nomme par ce qu'il refuse : ne pas bloquer est un fait
  `block` qui ne désigne aucune carte.
- **Un paiement** (`Payment`) a trois parts : un **nombre** de DON!! redressées de la zone de Coût épuisées
  (`8.3.1.5`, interchangeables par `3.9.2`) ; pour `DON!! −X`, l'**origine** de chaque DON!! rendue — zone de Coût
  redressée ou épuisée, ou la carte qui la portait (`8.3.1.6`, `10.2.10.1`) ; les **identités** des cartes que les
  autres parts du coût désignent, dans l'ordre du coût (`8.3.1.1`).
- **La suite des faits** (`FactLog`) est la partie : son origine — les deux listes et la graine, avant tout pas de la
  mise en place — et ses faits dans l'ordre. `replay()` les applique et rend l'état, octet pour octet.

<a id="le-contrat"></a>

**Le contrat qu'une fiche de règle remplit** est `FactApplier` : une fonction **pure** `(état, fait) → état`, qui
applique sans choisir — quand la règle laisse un choix que le fait ne porte pas (quelle DON!! redressée s'épuise), elle
prend la première dans l'ordre des identités —, refuse ce que l'état ne permet pas, et dit quels genres elle écrit.
`ComposedFactApplier` route chaque fait vers la seule règle qui écrit son genre, refuse deux règles pour un genre et
nomme le genre qu'aucune n'écrit encore.

<a id="le-tampon"></a>

**Le tampon** (`PaymentBuffer`) tient le fait qu'il réglera, le montant dû dans chaque mode (`PaymentMode` : épuiser,
`8.3.1.5`, ou rendre, `8.3.1.6`) et les DON!! engagées **par identité**, que l'écran montre. Ses gestes se vérifient
contre l'état enregistré, qu'ils ne changent jamais — une DON!! engagée reste redressée dans l'état — et un refus
porte sa raison et sa règle (`PaymentRefused`) : jamais deux fois la même, jamais plus que le dû. Effectuer le
paiement vérifie à nouveau chaque DON!!, exige le dû exact (`8.3.1.3`) et rend le fait ; l'abandonner vide le tampon
sans fait.

<a id="la-partie-en-cours"></a>

**`LiveGame`** porte l'état, la suite des faits et, à côté, le tampon. L'état ne change que par un fait :
`record()` (tout fait, un don ou un jeu décidé avec son paiement) ou `pay()` (le tampon réglé en son fait).
`served()` rend aux deux sièges l'état et, à côté, le tampon — deux formes, la seconde jamais dans la première.
`rewind()` revient à l'état après les premiers faits et rend un tampon vide.

## Les demandes et les actions légales

<a id="demandes"></a>

**L'écran rend et envoie, il ne décide rien.** À tout état au repos, le moteur dit **une** demande, le siège qui doit y
répondre et la liste **complète** de ses actions légales ; l'écran (E6) et la politique d'un siège CPU ne font que
choisir dans cette liste, et une action hors de la liste est refusée avec la règle qui la refuse. Un état sans demande
est une partie finie ; un état sans demande ni fin est un état que le moteur n'a pas fini d'avancer.

### Les genres de demande

<a id="genres"></a>

`Game/Request/RequestKind` est le vocabulaire fermé de `awaiting.kind`, et il fait foi sur la spec du plateau (E5-10).
Chaque valeur cite la règle qui donne le choix au siège, et celles qui le complètent ; `RuleCitationTest` lit les deux
par le parseur du règlement.

| `kind` | règle | ce qu'elle attend | règles qui la complètent |
|---|---|---|---|
| `mulligan` | `5.2.1.6` | garder sa main de départ ou la repiocher entière, le premier joueur d'abord | `5.2.1.6.1` |
| `first_or_second` | `5.2.1.5` | le joueur désigné annonce s'il joue en premier ou en second | `5.2.1.4` |
| `main` | `6.5.2` | une action de phase Principale, ou la fin de la phase | `6.5.2.1`, `6.5.3.1`, `6.5.4.1`, `6.5.5.1`, `7.1.1.1` |
| `attack_target` | `7.1.1.2` | la cible de l'attaque déclarée : le Leader ou un Personnage épuisé adverse | — |
| `block` | `7.1.2.1` | le joueur attaqué active un `[Bloqueur]` au plus, ou non | `10.1.4.1` |
| `counter` | `7.1.3.1` | le joueur attaqué contre, autant de fois qu'il le veut, jusqu'à ce qu'il s'arrête | `7.1.3.1.1`, `7.1.3.1.2` |
| `trigger` | `10.1.5.1` | une carte de Vie à `[Déclenchement]` est prise : la révéler et l'activer, ou l'ajouter à la main | `10.1.5.2`, `7.1.4.1.1.2`, `7.1.4.1.1.3`, `4.6.3`, `8.6.2.1` |
| `discard_character` | `3.7.6.1` | un sixième Personnage est joué : lequel des cinq part, par les règles | `3.7.6.1.1` |
| `pay` | `2.7.2` | les DON!! qui règlent un coût, pendant que le tampon les montre ([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) | `2.7.3`, `2.7.4`, `8.3.1.5`, `8.3.1.6`, `10.2.10.1`, `8.4.1.3` |
| `target` | `8.4.4` | ce qu'un effet qui se résout choisit : cartes, joueurs, autres éléments — l'ordre de cartes placées ensemble compris | `8.4.4.1`, `4.8.1`, `3.1.7` |
| `order` | `8.6.1.1` | plusieurs effets d'un même joueur ouverts par un même événement attendent : lequel se résout d'abord ([L'ordre](#l-ordre-de-resolution)) | `8.6.1` |
| `choice` | `8.1.2` | un effet ou un coût facultatif (« peut », « pouvez »), l'action facultative d'un effet automatique à coût `DON!! −X` ou d'une fenêtre déclarée « This effect can be activated when … » ([plus bas](#action-facultative)), l'une de plusieurs options, un nombre (« Choose a cost », de 0 à 10, [plus bas](#un-nombre)), ou un remplacement à appliquer ou non ([plus bas](#remplacer-un-ko)) | `8.3.1.4`, `8.1.3.4.1`, `4.5.4.1` |

**Ce que la demande porte** (`State/PendingRequest`) : son genre, le siège qui répond, `about` — les **identités**
(`s1-c17`, `s0-d03`, jamais un numéro de carte) de ce sur quoi elle porte et que l'état ne dit pas déjà : la carte de
Vie prise, la carte qu'on paie, la source de l'effet qui attend — et `amount`, le nombre qu'elle porte quand elle en a
un (le coût, le X de « jusqu'à X »). Une demande de combat porte sur `GameState::$battle`, sans le recopier. La fiche
qui produit une demande arrête ce qu'elle y met. La relecture lève sur un genre inconnu, une clef manquante ou une
identité mal formée.

### `none` n'est pas une demande

<a id="none"></a>

**L'état ne tient qu'une demande, celle du siège qui répond ; le siège qui regarde n'en a pas.** `none` n'est donc pas
une valeur de `RequestKind` : c'est ce qu'une projection par siège (E6) servira au siège qui n'est pas interrogé. Une
valeur `none` dans l'état ferait deux demandes là où le règlement n'en pose qu'une ; et `none` ne demande rien, aucune
règle ne le fonde, il ne pourrait pas citer la sienne comme chaque valeur du vocabulaire. `none` est aussi la seule
chose qu'un siège reçoit pendant que l'autre décide, quoi qu'il décide — ce que la demande `trigger` exige
([plus bas](#trigger-cache)).

### L'action légale

<a id="action-legale"></a>

`Game/Request/LegalAction` : un genre (`ActionKind`, rattaché à la seule demande à laquelle il répond, avec sa règle et
son libellé), ce qu'elle désigne (des identités, dans l'ordre qui compte pour l'action) et une valeur entière
facultative. **Son identifiant est dérivé de son contenu** — `{genre}`, puis `:` et les identités séparées par `,`,
puis `=` et la valeur —, jamais numéroté : le même état rend les mêmes identifiants, et l'écran peut composer celui du
geste qu'il envoie. **L'ordre de la liste est l'ordre des octets de l'identifiant**, jamais une préférence
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) ; un refus
n'est pas rangé en queue.

**Un refus porte le nom de ce qu'on refuse** — « Ne pas bloquer », « Ne pas contrer », « Ajouter à ma main », « Garder
cette main » —, jamais « passer », jamais « ok » : `ActionVocabularyTest` le tient sur chaque valeur et chaque libellé.
Le libellé est en français, langue de référence du règlement. Le grain des réponses est celui des fiches de règle, qui
peuvent scinder ou ajouter un genre, jamais le renommer d'un mot neutre.

Une action légale **n'est pas dans l'état** : l'offre se recalcule à chaque lecture. **Choisie, elle devient un fait**
(fiche 1.2), qui la nomme par son identifiant.

<a id="reponse-verifiee"></a>

**Une réponse dont l'ordre fait partie du choix est vérifiée, jamais énumérée** (`Game/Request/Arrangement`,
[ADR 0301](../../../../../docs/adr/0301-l-ordre-de-plusieurs-cartes-one-piece-se-donne-dans-un-seul-panneau-valide-une-fois.md), [ADR 0310](../../../../../docs/adr/0310-une-reponse-one-piece-qui-range-des-cartes-est-decrite-par-l-offre-et-verifiee-par-le-moteur.md)) :
placer des cartes dans un ordre choisi (`place_in_order`, `3.1.7`), défausser plusieurs cartes dans l'ordre de leur
sélection ([plus bas](#defausse-ensemble)), placer chaque carte au-dessus ou au-dessous du deck
([La recherche](#la-recherche)). L'offre la **décrit** une fois, sous `arrangements` à côté des actions énumérées :
son genre, ses cartes candidates, ses tailles permises (au moins une carte ; « Ne rien choisir » reste une action
énumérée), `sides`, chaque carte au-dessus ou au-dessous, et `required`, les candidates que toute sélection nomme
(« place this card and 1 card from your hand … in any order », la carte elle-même, [ADR 0355](../../../../../docs/adr/0355-une-reponse-verifiee-one-piece-peut-exiger-des-cartes.md)). Le siège **compose** l'identifiant dans la grammaire de
toute action — les cartes dans l'ordre choisi et, avec `sides`, `={k}` : les k premières au-dessus, la première étant la
carte du dessus, les autres au-dessous, la dernière étant la carte du dessous. `judge()` **vérifie** : le genre, des
cartes candidates chacune une fois, les requises parmi elles, une taille permise, `k` de 0 à la taille exactement avec `sides` ; acceptée, c'est
une action légale comme une autre, son fait `respond_to_effect` porte les cartes dans l'ordre final (et l'option
`top{k}`), et le rejeu la rejuge contre l'état où elle a été donnée. `Resolve/Pick::allows()` vérifie la même
désignation sans l'énumérer, si bien que l'offre et l'applicateur ne divergent pas. Un genre n'est jamais offert à la
fois énuméré et vérifié. Une politique qui tire au hasard la compose depuis sa chance propre, sans énumérer
([Jouer une partie](#jouer-une-partie)).

```json
{"awaiting": {"kind": "target", "seat": 0, "about": ["s0-c12"], "amount": null},
 "legalActions": [],
 "arrangements": [{"kind": "place_in_order", "label": "Placer dans cet ordre",
   "candidates": ["s0-c31", "s0-c32"], "sizes": [2], "sides": true, "required": []}]}
```

La forme servie au siège qui répond (`Offer::toArray()`) :

```json
{"awaiting": {"kind": "block", "seat": 1, "about": [], "amount": null},
 "legalActions": [
   {"id": "block:s1-c04", "kind": "block", "label": "Bloquer avec cette carte", "designates": ["s1-c04"], "value": null},
   {"id": "no_block", "kind": "no_block", "label": "Ne pas bloquer", "designates": [], "value": null}]}
```

### Le contrat des sources

<a id="contrat"></a>

- **La transition d'une règle écrit la demande** dans l'état (`GameState::withPending()`) quand l'étape qu'elle
  implémente arrive à un choix.
- **Une source (`LegalActionSource`) répond à un genre** et rend les actions que SA règle permet au siège interrogé, en
  lisant la partie en cours (`LiveGame` : la demande `pay` dépend du tampon). Plusieurs sources répondent au même genre
  sans se connaître : la déclaration d'attaque (`7.1.1.1`) et la fin de la phase Principale (`6.5.2.1`) sont deux
  sources de `main`.
- **`LegalActionSources` compose sans connaître aucune règle** : il réunit les sources du genre en attente et rend
  l'`Offer`, qui trie et refuse une offre vide, un identifiant en double ou une action d'un autre genre. Un genre
  qu'aucune source ne sert encore lève : c'est un producteur manquant, pas une demande sans réponse.
- **Une seule définition de « légal »** : `judge()` n'accepte une action que si le siège est celui qu'on interroge et si
  l'identifiant est dans l'offre recalculée ; sinon il refuse avec la règle de la demande en attente et la raison. Une
  partie finie refuse par la règle de sa fin.

Une fiche de règle se branche donc en écrivant une transition qui pose la demande et une source qui en rend les
actions ; elle ne touche ni `Offer` ni `LegalActionSources`. Elle ajoute ses trois morceaux à `DraftRules` et la
traduction de ses réponses à `ActionFact` ([La boucle](#boucle)).

### Ce que la demande `trigger` ne doit pas trahir

<a id="trigger-cache"></a>

Le siège adverse ne doit pas distinguer « pas de `[Déclenchement]` » de « `[Déclenchement]` refusé » (`10.1.5.2` : la
carte rejoint la main sans être révélée). Une projection ne cache que ce que l'état lui donne à cacher, ce qui impose à
la forme de la demande :

- **`about` ne porte que l'identité de la carte de Vie**, jamais un drapeau « a un `[Déclenchement]` » ni le numéro de
  la carte : la projection renomme une identité cachée, elle ne sait pas effacer un drapeau dont la présence suffit.
- **Le refus (`add_to_hand`) a la même conséquence publique que la prise d'une carte sans `[Déclenchement]`** : une
  carte de Vie va à la main, face cachée ; le fait qu'il produit doit pouvoir se projeter à l'identique de la prise
  simple.
- **La demande ne s'ouvre que s'il y a un vrai choix** : pour une carte de Vie prise qui porte un `[Déclenchement]`
  que son propriétaire peut activer, jamais pour une carte sans — sa seule réponse serait `add_to_hand`, et une demande
  à réponse unique ne se pose pas ([Le combat](#reponse-unique)). Son existence se voit donc : l'adversaire qui reçoit
  `none` au lieu de la suite du combat apprend qu'une carte à `[Déclenchement]` a été prise. La projection par siège ne
  lui sert ni la demande ni `battle.checked` ([`state.md`](state.md#projection)) ; l'état au repos qu'elle lui montre
  pendant la demande reste, lui, celui d'un combat arrêté avant la prise (question 1 de la
  [fiche E5/4.5](../../../../../docs/tasks/one-piece/E5-moteur/4.5-la-projection-par-siege.md#questions-raulnet)).

### Ce que le contrat ne dit pas encore

<a id="demandes-limites"></a>

- **Le refus cite la règle de la demande**, pas celle qui a écarté un geste précis : une offre sait ce qu'elle offre,
  pas pourquoi elle a laissé un geste dehors (un combat au premier tour, `6.5.6.1`, se refuse par `6.5.2`).
- **L'abandon (`1.2.3`) n'est l'action d'aucune demande** : il a son entrée propre dans la boucle, hors de l'offre
  ([L'abandon](#abandon)).

## La boucle

<a id="boucle"></a>

**Une partie avance par un seul point d'entrée, `Game/Referee`**, que chaque fiche de règle emprunte :

1. `start(origine)` — l'origine est l'état de `NewGameState` (les deux listes, leurs identités, la graine) ; le moteur
   l'**avance** jusqu'à la première demande. La suite des faits garde l'origine telle quelle, avant tout pas.
2. `offer(partie)` — la demande en attente et la liste complète de ses actions légales.
3. `answer(partie, siège, identifiant)` — `LegalActionSources::judge()` tranche. **Refusée**, l'action rend la même
   partie, avec la règle de la demande et la raison (`Ruling`). **Acceptée**, elle devient son fait
   (`Request/ActionFact` : le siège, le genre et l'option fermée que la réponse signifie, ce qu'elle désigne, et
   `answers` = l'identifiant de l'action) ; le fait est enregistré, appliqué par la règle qui écrit son genre, et le
   moteur avance de nouveau.
4. `replay(suite)` — l'origine avancée, puis chaque fait **rejugé** contre l'offre de l'état sur lequel il a été
   enregistré, appliqué et avancé : le même état, octet pour octet. `rewind(partie, k)` rejoue les k premiers faits ;
   après zéro fait, c'est la première demande, jamais l'origine nue.
5. `concede(partie, siège)` — l'abandon, le seul fait qui ne vient d'aucune offre ([L'abandon](#abandon)).

Une réponse qu'aucune ligne d'`ActionFact` ne traduit encore lève en nommant sa règle : c'est la fiche qui l'offre qui
l'écrit. Un geste du tampon n'y a jamais de ligne ([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)).

<a id="avancer"></a>

**« Avancer » vit dans `Game/Procedure/`, jamais dans un fait.** Mélanger, piocher une main, poser la Vie, commencer
un tour : aucun siège ne le décide, ce ne sont donc pas des faits. Une `Procedure` est le second contrat d'une fiche de
règle, à côté de `FactApplier` : une fonction pure de l'état, qui dit si l'état est celui d'où sa règle part (sinon
elle rend `null`), le fait avancer, peut écrire la demande qu'elle atteint, et cite sa règle. `Advance` applique les
procédures jusqu'à une demande, une fin, ou un état d'où aucune ne part ; au repos, il ne change rien. Il n'est que
son pas répété (`Advance::step()`, le traitement des règles puis la première procédure qui part), que les contrats de
siège prennent un par un. `AdvancingRules` fait des règles un seul `FactApplier` qui avance avant et après chaque fait
(`Referee::stepwise()` lui retire l'« après », les pas suivants restant à l'appelant) — c'est ce qui fait que
la suite des faits, qui ne porte que des décisions, rejoue aussi tous les pas imposés. Une transition écrit la demande
suivante elle-même quand elle y mène sans pas imposé entre les deux (la repioche du premier joueur ouvre celle du
second).

`DraftRules` compose ce que le Draft sait : les applicateurs, les procédures et les sources, par simple construction
(pas de conteneur de services) ; une fiche y ajoute les siens.

## Le hasard

<a id="hasard"></a>

**Une graine par partie fixe tous les mélanges et tous les tirages** (E5-6), par `Game/Chance` et rien d'autre — ni
horloge, ni `random_int`. Sa forme : une fonction pure de `(graine, n)`, où `n` est un **compteur que l'état porte**
(`GameState::$draws`, sérialisé `draws`) — le nombre d'opérations de hasard déjà faites. Chaque opération (un
mélange, `3.2.4` ; un tirage entre N) construit son propre générateur depuis `sha256(graine:n)` — le `Xoshiro256StarStar`
de PHP derrière un `Random\Randomizer` — et rend l'état avec `n + 1`. Un rejeu fait les mêmes opérations dans le même
ordre, donc les mêmes tirages ; un état relu de son JSON, ou atteint par un retour arrière, continue sur les mêmes
tirages que la partie dont il vient. La repioche et l'instruction « … then shuffle your deck » d'un effet (`Resolve/Shuffles#melanger`) passent par
`Chance::shuffle()` ([ADR 0342](../../../../../docs/adr/0342-un-melange-one-piece-d-effet-tire-sur-le-generateur-de-la-partie.md)) ;
aucun fait n'enregistre un mélange, le rejeu le refait au même rang du compteur.
Une politique de siège qui tire au hasard décide : elle ne tire pas d'ici, sans quoi elle déplacerait les tirages de la
partie.

<a id="tirages-declares"></a>

**Une partie sans graine (`seed: null`) ne tire rien : ses tirages sont déclarés** (one-piece E5/5.4,
[ADR 0495](../../../../../docs/adr/0495-la-graine-nulle-one-piece-est-null-contrat-d-etat-1-2-et-rng-seed-nullable-dans-le-core.md)).
Les trois porteurs du hasard (`Setup/ShuffleAndDesignate`, `Setup/SetupApplier`, `Resolve/Shuffles`) tirent sur un
`Draws` que `DraftRules::referee()` compose : `SeededDraws` (`Chance`) pour toute partie à graine,
`Declared/DeclaredDraws` pour une partie déclarée — un ordre de numéros par mélange, un entier par tirage, au rang
`draws` ; un rang hors de la déclaration lève `Declared/Undeclared`, une valeur qui ne va pas `DeclarationRefused`. Les
réponses d'un siège CPU d'une telle partie viennent de `Policy/DeclaredAnswers`, au rang `policyPicks[siège]`, jugées
par l'offre comme celles d'un humain. Seule `Service/GameSetup/OnePieceDeclaredGames` les construit ; elle ne crée une
partie déclarée qu'en `test`, écrit sa déclaration dans [`one_piece_declaration`](../../.agent/database.md#declaration)
et la relit pour tout processus qui joue la session, dans tout environnement (one-piece E5/5.6,
[ADR 0498](../../../../../docs/adr/0498-une-partie-de-fixture-one-piece-porte-sa-declaration-le-serveur-de-l-e2e-la-relit.md)).

## Le corpus

<a id="corpus"></a>

**Une caractéristique imprimée se lit par `Game/Card/PrintedCards`**, un port étroit du moteur vers le corpus : par
numéro de carte, la catégorie, les couleurs, la Vie, le coût, la puissance et le Contre (`PrintedCard`), jamais le
texte. Son implémentation, `TrackedCorpus`, lit le corpus suivi (`Cards/cards.normalized.json`) une fois, sans base ;
un numéro inconnu lève. Un état ne stocke jamais ces valeurs : il nomme la carte par son numéro, et la règle la lit.

**Ce que le compilateur a lu du texte se lit par `Game/Card/CompiledTexts`**, le port vers les artefacts `CardAst`
(`Resources/Knowledge/CardAst/{numéro}.json`, que `make onepiece-ast-generate` écrit et que rien ne suit dans git) :
les fenêtres des effets du texte (`windows()`), et les effets eux-mêmes (`effects()`, le texte puis le
`[Déclenchement]`), chacun lu par un seul type de nœud (`Card/Node`) plutôt que par une classe par nœud du schéma. Son
implémentation, `ArtefactFiles`, lit chaque fichier une fois ; un artefact absent lève en nommant la commande qui
l'écrit, un artefact d'une version de schéma que le moteur ne lit pas lève en la nommant. Le moteur ne touche à rien
sous `Ast/` : il lit ce que le compilateur a écrit.

## La mise en place

<a id="mise-en-place"></a>

`5.2.1`, de la liste de deck au premier tour, sous `Game/Setup/` :

| règle | où | ce qui se passe |
|---|---|---|
| `5.2.1.1` | `DeckCheck`, par `DraftRules::origin()` | la liste est lue par le parseur du plugin (`Service/DeckImport/OnePieceDeckListParser`, sans Doctrine) puis vérifiée contre `5.1.2` sur le corpus : un Leader, cinquante cartes de catégorie Personnage, Événement ou Lieu (`5.1.2.1`), chacune partageant une couleur du Leader (`5.1.2.2`), quatre exemplaires au plus par numéro sauf la levée que `Deck/Legality/OnePieceCopyLimit` sait déjà dire (`5.1.2.3`). Un deck qui ne suit pas est **refusé** (`DeckRefused`) avec chaque raison et sa règle |
| `5.2.1.2` → `5.2.1.4` | `ShuffleAndDesignate` (procédure) | le deck du siège 0 puis celui du siège 1 sont mélangés ; le Leader est déjà face visible dans sa zone, ouverte ; un tirage entre les deux sièges désigne qui choisit, à qui la demande `first_or_second` est posée |
| `5.2.1.5` | `SetupApplier`, `FirstOrSecondSource` | « Jouer en premier » ou « Jouer en second » : le fait `choose_turn_order` fixe le premier joueur |
| `5.2.1.6` | `OpeningHands` (procédure) | chaque siège pioche cinq cartes (`Move/Draw`, `4.5.3`), puis la demande `mulligan` va au premier joueur |
| `5.2.1.6.1` | `SetupApplier`, `MulliganSource` | « Garder cette main » ou « Tout repiocher » : la main entière revient au deck, qui est remélangé, et cinq cartes sont repiochées ; la réponse du premier joueur ouvre la demande du second |
| `5.2.1.7` | `LifeAndFirstTurn` (procédure) | autant de cartes du dessus du deck que la Vie du Leader passent face cachée en Vie, **dans l'ordre inverse** : la carte du dessus du deck (`deck[0]`) devient la carte du dessous de la Vie (`life[N-1]`), la N-ième celle du dessus (`life[0]`) |
| `5.2.1.8` | `LifeAndFirstTurn` | tour 1, le premier joueur actif, phase de Recharge, d'où [le tour](#tour) prend la suite |

**Le moteur ne lit pas la légalité de deck du constructeur** (`Deck/OnePieceDeckLegality`, le
`DeckLegalityInterface` du Core) : elle lit des entités Doctrine. Il en réécrit les comptes sur `PrintedCards` avec les
mêmes lectures, et comme elle il n'applique pas les autres effets de construction (`5.1.2.4`) : le deck DON!! fait
dix. Le sens des imports est celui que le garde du Draft permet : `Game/` lit le plugin, jamais l'inverse.

## Le tour

<a id="tour"></a>

`6.2` → `6.6`, sous `Game/Turn/`. Une partie sortie de la mise en place arrive seule à la demande `main` du premier
joueur ; finir la phase Principale mène, par les pas imposés, à la demande `main` de l'adversaire au tour suivant.

| règle | où | ce qui se passe |
|---|---|---|
| `6.2` | `RefreshPhase` (procédure) | dans l'ordre imprimé : `6.2.1` et `6.2.2` (deux places nommées), puis `6.2.3` — les DON!! données au Leader ou aux Personnages du joueur actif reviennent **épuisées** en zone de Coût —, puis `6.2.4` — tout ce qui est épuisé dans ses zones du Leader, de Personnage, de Lieu et de Coût se redresse, ces DON!! comprises |
| `6.3.1` | `DrawPhase` (procédure) | le joueur actif pioche une carte, sauf le premier joueur à son premier tour ; elle ne rencontre jamais un deck vide ([plus bas](#deck-vide)) |
| `6.4` | `DonPhase` (procédure) | deux DON!! du deck DON!! passent redressées en zone de Coût (`3.9.3`), une au premier tour du premier joueur, ce qui reste quand le deck DON!! s'épuise (`6.4.2`, `6.4.3`) ; les premières dans l'ordre des identités. L'entrée en phase Principale appelle `6.5.1` |
| `6.5.2` | `MainRequest` (procédure) | toute phase Principale sans demande ni combat pose la demande `main` au joueur actif — à l'entrée de la phase, et après chaque action résolue |
| `ADR 0469` | `End/IdleTurnsResetSource`, `End/IdleTurnsReset` | « Remettre à zéro les tours passés » (`reset_idle_turns`, identifiant nu), offerte quand le compte des tours passés a commencé ([La fin de la partie](#remettre-a-zero)) : le fait `reset_idle_turns` ne change que `lastGestureTurn` |
| `6.5.2.1` | `EndMainPhaseSource`, `TurnApplier` | « Fin de la phase Principale », toujours offerte, à côté des autres actions de phase Principale ([Jouer une carte](#jouer)) : le fait `end_main_phase` fait passer en phase de Fin |
| `6.6` | `EndPhase` (procédure) | `6.6.1.1` — les effets `[Fin de votre tour]` ([plus bas](#fin-de-votre-tour)) —, puis `6.6.1.2` pour le joueur actif et `6.6.1.3` pour l'autre (places nommées), puis `6.6.1.4` : le tour suivant, l'adversaire actif, phase de Recharge |

<a id="places-du-tour"></a>

**Les places nommées** sont les méthodes de `TurnEffects`, appelées dans l'ordre du règlement. Celles où des effets en
cours prennent fin sont écrites (`6.2.1`, `6.6.1.2`, `6.6.1.3`, [Les durées](#durees)) ; celles où des effets
automatiques s'activent sont vides (`6.2.2`, `6.5.1`) sauf `6.6.1.1`, où s'ouvrent les `[Fin de votre tour]` puis les
instructions différées « à la fin de ce tour » ([plus bas](#fin-de-votre-tour)) ; la phase de Fin attend qu'ils soient
résolus. `6.5.1` est appelée par le pas qui
entre en phase Principale : l'état ne distingue pas « la phase vient de commencer » de « une action vient d'être
résolue ».

<a id="fin-de-votre-tour"></a>

**`[Fin de votre tour]`** (`Turn/EndOfYourTurn`, `6.6.1.1`, `10.2.7.1`, [ADR 0319](../../../../../docs/adr/0319-fin-de-votre-tour-one-piece-une-fois-par-effet-les-instructions-differees-apres.md)) : à la place `6.6.1.1`, les effets de fenêtre
`end_of_your_turn` des cartes du **joueur actif** dans ses zones du Leader, de Personnage et de Lieu entrent dans la file
— plusieurs forment un groupe que ce joueur ordonne ([L'ordre](#l-ordre-de-resolution)) —, avant que les effets « pour
tout le tour » tombent (`6.6.1.2`, ce que la FAQ officielle confirme : `qa_op10`, Sugar). **Une seule fois**
(`6.6.1.1.1`) : chaque effet ouvert est retenu pour le tour (`EffectResolution::$activated`, clef
`end_of_your_turn:{effet}`), et la phase de Fin, revenue à `6.6.1.1` une fois la file vide (`6.6.1.4`), n'ouvre que ce
qui ne l'a pas été — une carte arrivée pendant la phase de Fin, ou revenue sur le terrain (une nouvelle carte, `3.1.6`).
**Les instructions différées viennent après** : une fois qu'aucun `[Fin de votre tour]` ne reste à ouvrir, celles des
deux joueurs entrent dans la file, le joueur actif d'abord ([L'instruction différée](#instruction-differee)) — la FAQ
officielle le dit (`qa_st-23-28`, X.Drake : « after all of your [End of Your Turn] effects have activated and
resolved »).

<a id="premier-tour"></a>

**« Premier tour » a deux lectures**, écrites une fois dans `Turn/FirstTurn` : `ofTheFirstPlayer()` — le premier tour
du joueur jouant en premier, que lisent `6.3.1` et `6.4.1` — et `isFirstTurnOf()` — le premier tour d'un siège donné,
que lit `6.5.6.1` ([Le combat](#combat)). Rien n'est stocké pour elles : les tours alternent (`6.6.1.4`), donc le
tour 1 est celui du premier joueur et le tour 2 celui du second, et le numéro du tour avec `firstPlayer` suffit tant
qu'aucune règle ne donne un tour de plus.

<a id="deck-vide"></a>

**La phase de Pioche ne rencontre jamais un deck vide** : le deck vide est une défaite (`9.2.1.2`) que le traitement
des règles lit avant chaque pas, si bien que la partie finit dès que la dernière carte est piochée
([La fin de partie](#deux-defaites)). `DrawPhase` n'a donc pas de branche « ne rien piocher » : `Move/Draw` lève
toujours sur un deck trop court, et une pioche sur un deck vide serait le traitement des règles sauté, un défaut dit.

## Donner des DON!!

<a id="donner-des-don"></a>

`6.5.5`, sous `Game/GiveDon/` et `Game/Move/`. **Donner est une action, donc un fait**
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
il ne passe jamais par le tampon de paiement.

| règle | où | ce qui se passe |
|---|---|---|
| `6.5.5.1`, `6.5.5.3` | `GiveDonSource` (source de `main`) | une action par destinataire — le Leader, chaque Personnage du siège interrogé — et par nombre *n*, de 1 au nombre de ses DON!! redressées en zone de Coût : `give_don:s0-c00=3`, le destinataire désigné, *n* en valeur (E5-4). Rien hors de sa phase Principale ; rien pendant une demande `pay`, qui n'interroge pas les sources de `main` |
| `6.5.5.1`, `4.4.2` | `GiveDonApplier`, la ligne `give_don` d'`ActionFact`, `Move/GiveDons` | le fait `give_don` (`cards` = le destinataire, `count` = *n*) donne les *n* premières DON!! redressées dans l'ordre des identités (`3.9.2`) : chacune passe à l'état « donnée », ni redressée ni épuisée, avec son porteur. Il refuse, avec la règle, un siège qui n'est pas interrogé ou hors de sa phase Principale (`6.5.2`), un destinataire qui n'est pas son Leader ou un de ses Personnages (`6.5.5.1`), plus de DON!! que de redressées (`6.5.5.3`) |
| `6.5.5.4` | `Move/DonFollowsCard::leaving(siège, carte)` | les DON!! données à une carte qui quitte sa zone vont en zone de Coût, épuisées |
| `6.2.3`, `6.2.4` | `Turn/RefreshPhase` | à la Recharge de leur propriétaire, elles reviennent épuisées, puis se redressent ([Le tour](#tour)) |

<a id="donner-par-un-effet"></a>

**Donner par un effet n'est pas l'action de `6.5.5`** : « Give up to 1 rested DON!! card to your Leader or 1 of your
Characters » est une instruction `give_don`, qui s'applique pendant que son effet se résout, sans fait à elle
(`Resolve/GiveDonByEffect`). Elle donne les DON!! de la zone de Coût dans l'état que son sélecteur nomme — épuisées ici —
à la carte que son `recipient` désigne, son Leader ou un de ses Personnages. **Le déplacement est le même** :
`Move/GiveDons`, « donner *n* DON!! d'un état donné à telle carte », la seule écriture que l'action et l'effet partagent.
Deux désignations, dans l'ordre imprimé, chacune une demande `target` au joueur de l'effet quand il y a un choix :
combien de DON!! (« jusqu'à »), puis, une au moins prise, le destinataire ; un destinataire qui n'est plus sur le terrain
ne reçoit rien (`1.3.2`). Données, elles comptent pour la puissance pendant le tour de leur propriétaire (`6.5.5.2`),
suivent la carte qui quitte le terrain (`6.5.5.4`) et reviennent à la Recharge (`6.2.3`) comme les autres. Le
destinataire peut être cette carte, ou nommé seul (« to 1 of your [Nami] cards ») ; « each » imprimé sur un seul
destinataire ne change rien ; sur plusieurs (« give up to 3 of your Characters up to 1 rested DON!! card each »), les
destinataires se désignent d'abord, puis une DON!! chacun, les premières, sans choix (`GiveDonByEffect#chacun`) — plus
d'une DON!! chacun reste un manque ; les DON!! épuisées de l'adversaire se donnent à l'un de ses
Personnages, au choix du joueur de l'effet (`8.4.4.3`), comme une DON!! adverse s'épuise (« Rest up to 1 of your
opponent's DON!! cards »). Un destinataire qui n'imprime pas de propriétaire est une carte du joueur de l'effet
(`GiveDonByEffect#sans-proprietaire`, [ADR 0359](../../../../../docs/adr/0359-le-personnage-sans-proprietaire-d-op13-044-one-piece-est-un-des-votres.md)) ;
« to its owner's Leader or 1 of their Characters » donne une DON!! épuisée de l'une ou l'autre zone de Coût à une carte de
**son** propriétaire (FAQ `qa_op15`, `GiveDonByEffect#son-proprietaire`).

<a id="les-don-suivent-la-carte"></a>

**Toute règle qui fait quitter sa zone à une carte du Leader ou de Personnage appelle `DonFollowsCard::leaving()`**
sur le siège qui la possède — le K.O., la défausse au sixième Personnage, un effet qui déplace une carte. Un
déplacement qui l'oublie laisse un porteur hors du terrain, que `GameStateInvariants` signale. La puissance que les DON!!
données apportent pendant le tour de leur propriétaire (`6.5.5.2`) se lit et ne se stocke pas ([plus haut](#rien-de-derive)).

## Jouer une carte

<a id="jouer"></a>

`6.5.3` et `2.7`, sous `Game/Play/`. **Le premier paiement réel du tampon**
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
jouer une carte en N gestes écrit **un** fait.

| règle | où | ce qui se passe |
|---|---|---|
| `6.5.3.1` | `PlayableCards`, `PlayCardSource` | une source de `main` : « Jouer cette carte » (`play_card:{carte}`) pour chaque Personnage, Lieu ou Événement à fenêtre `main` (`[Principale]`, lu dans l'artefact) de la main du siège interrogé, **seulement s'il peut le payer** — autant de DON!! redressées en zone de Coût que son coût courant, et pour un Événement dont le `[Principale]` imprime un coût sans « You may », ce coût aussi (`EventMainCost`, [plus bas](#principale-evenement)) |
| `2.7.1`, `2.7.6` | `CurrentCost` | **la seule lecture du coût**, dérivée à chaque lecture ([Le coût](#le-cout)) ; un coût imprimé « - » vaut 0 ([Le tiret](#le-tiret)) |
| `2.7.2` → `2.7.4` | `PaymentGestures`, `PaySource` | choisie, l'action n'est **pas** un fait : elle ouvre le tampon pour le fait `play_card`, son coût dû ; un coût de zéro n'a rien à payer et s'enregistre aussitôt |
| `6.5.3`, `3.7`, `3.8`, `2.7.3` | `PlayApplier` | le fait `play_card` épuise `payment.rest` DON!! redressées, les premières dans l'ordre des identités, puis : un Personnage arrive **redressé** en zone de Personnage avec son tour d'arrivée ; un Lieu remplace celui en place, qui part en Défausse ; un Événement va sur le dessus de la Défausse |
| `3.7.6.1` | `Placement`, `PlayApplier`, `DiscardCharacterSource` | au sixième Personnage, la carte payée reste révélée en main et la demande `discard_character` est posée, `about` = cette carte ; « Défausser ce Personnage » pour chacun des cinq ; le Personnage défaussé va en Défausse, ses DON!! données reviennent **épuisées** en zone de Coût (`6.5.5.4`, `Move/MoveCard`, qui appelle `DonFollowsCard::leaving()`), puis la carte est placée |
| `10.2.6.1`, `10.2.3.1` | `PlayEffects` | deux places nommées : `played()` met les effets `[Jouée]` de la carte posée dans la file de l'exécuteur ([L'exécuteur](#executeur)) ; `eventActivated()` y met l'effet `[Principale]` de l'Événement, résolu depuis la Défausse ([Les coûts d'effet](#couts-d-effet)) |

<a id="placer"></a>

**Placer une carte jouée** (`Play/Placement`, `3.7.3`, `3.8.3`) est la seule écriture que l'action de jouer et
l'instruction `play` d'un effet partagent ([Jouer par un effet](#play-par-effet)) : la carte arrive d'une zone de son
siège ou d'aucune zone, redressée ou épuisée, avec son tour d'arrivée (`3.7.4`) ; à cinq Personnages, la demande
`discard_character` passe avant (`3.7.6.1`) ; un Lieu remplace celui en place (`3.8.5.1`) ; puis ses `[Jouée]` s'ouvrent,
et avec eux les fenêtres `when` des cartes en jeu qui attendent qu'un Personnage soit joué ([Le K.O. et les fenêtres
qu'il ouvre](#quand-un-personnage-est-joue)). La **cause** suit le placement sans rien écrire dans l'état : le numéro de
la carte dont l'effet joue la carte (`Resolve/PlayByEffect` connaît l'effet qui se résout), aucune pour l'action de
`6.5.3`.

<a id="la-demande-pay"></a>

**La demande `pay` vit avec le tampon, jamais dans l'état** : `PaymentBuffer::request()` la rend tant que le tampon est
ouvert — le siège qui paie, `about` = la carte payée, `amount` = le coût — et `LegalActionSources` la sert à la place de
la demande de l'état, qui reste `main`. Revenir à un état enregistré perd donc les deux ensemble, et la demande `main`
revient.

<a id="les-gestes"></a>

**Les gestes du tampon**, les réponses de `pay` (`PaySource`) — aucun n'est un fait, aucun n'entre dans la suite des
faits, aucun ne change l'état ; ils changent ce que `LiveGame::served()` rend aux deux sièges :

| action | libellé | ce qu'elle fait |
|---|---|---|
| `engage_don:{DON!!}` | Épuiser cette DON!! | engage une DON!! redressée de la zone de Coût, tant que le dû n'est pas atteint |
| `disengage_don:{DON!!}` | Reprendre cette DON!! | défait un engagement (`3.9.2`) |
| `pay_cost` | Payer ce coût | complète l'engagement par les premières DON!! redressées dans l'ordre des identités, puis paie : le tampon se vide et **un** fait `play_card` s'écrit, `payment.rest` = le coût. Sans geste avant lui, c'est le paiement entier en une réponse — le chemin d'un siège qui ne fait pas les gestes un à un |
| `decline_play:{carte}` | Ne pas jouer cette carte | vide le tampon sans fait ; la demande `main` revient |
| `return_don:{DON!!}` | Renvoyer cette DON!! | engage pour un `DON!! −X` une DON!! du terrain — zone de Coût, redressée ou épuisée, ou donnée —, tant que le dû n'est pas atteint |
| `pay_cost:{DON!!…}` | Payer ce coût | tant que des DON!! restent à renvoyer : une réponse par **répartition** de ce reste sur les origines, chacune désignant la première DON!! de chaque origine ([Les coûts d'effet](#payer-en-une-reponse)) |
| `decline_cost` | Ne pas payer ce coût | vide le tampon du coût d'un effet sans fait ; la demande de l'état revient |

Le fait est le même, et l'état après lui le même à l'octet, quels que soient les gestes : le rejeu depuis la graine
et les faits rend la partie jouée avec ses gestes. Une carte qu'on ne peut pas payer n'est pas offerte ; forcée, la
réponse est refusée par la règle de la demande (`6.5.2`), et un fait enregistré directement avec un paiement faux par
la règle de sa catégorie (`2.7.2`, `2.7.3`, `2.7.4`).

## Le combat

<a id="combat"></a>

`7.1`, sous `Game/Battle/`, **sans aucun effet de carte**. Un combat est l'état `GameState::$battle` (son étape,
l'attaquant, la cible) : il commence par un fait, avance par cinq procédures — une par étape de `BattleStep` — et
disparaît à sa fin ; pendant qu'il existe, `Turn/MainRequest` ne pose pas `main`.

| règle | où | ce qui se passe |
|---|---|---|
| `7.1`, `7.1.1.1`, `6.5.6.1`, `3.7.4` | `AttackRights::attackers()`, `DeclareAttackSource` | une source de `main` : « Attaquer avec cette carte » (`declare_attack:{carte}`) pour le Leader **redressé** et chaque Personnage **redressé** du joueur actif ; rien pendant le premier tour de ce joueur (`FirstTurn::isFirstTurnOf()`), aucun Personnage arrivé ce tour, aucune carte qu'un effet en cours interdit d'attaquer ([Interdire](#interdire)) ; offerte seulement s'il existe une cible (`1.3.2`) |
| `7.1.1.1` | `BattleApplier` | le fait `declare_attack` épuise l'attaquant, ouvre le combat à l'étape d'Attaque sans cible et pose la demande `attack_target` au même siège |
| `7.1.1.2` | `AttackRights::targets()`, `AttackTargetSource`, `BattleApplier` | « Attaquer cette carte » (`attack_target:{carte}`) pour le Leader adverse et chaque Personnage adverse **épuisé** — un Personnage redressé n'est jamais une cible ; le fait `choose_attack_target` fixe la cible et ne laisse aucune demande |
| `7.1.1.3`, `7.1.1.4` | `AttackStep` (procédure), `BattleEffects::whenAttacking()` | les effets `[En attaquant]` de l'attaquant puis `[Attaque adverse]` du joueur attaqué entrent dans la file de l'exécuteur ([Les effets d'une attaque](#effets-d-attaque)), puis l'étape de Blocage, qui lit la garde `7.1.1.4` une fois ces effets résolus |
| `7.1.2` | `BlockStep` (procédure), `BlockSource`, `BlockApplier` | la demande `block` au joueur attaqué **seulement si une carte peut bloquer** (`DefenderChoices::blockers()`, [Le blocage](#blocage)) ; le fait `block` épuise le bloqueur, qui devient la cible, ou ne désigne rien ; puis l'étape de Contre |
| `7.1.3` | `CounterStep` (procédure), `CounterSource`, `CounterApplier` | la demande `counter` au joueur attaqué **seulement s'il a de quoi contrer** (`DefenderChoices::counters()`), reposée après chaque Contre ; sinon l'étape de Dégâts ([L'étape de Contre](#contre)) |
| `7.1.4` | `DamageStep` (procédure), `CurrentPower` | les puissances comparées une fois ; attaquant ≥ attaquée : sur un Leader, un dégât — deux avec `[Double attaque]` —, un par passage (`LeaderDamage`, `Battle::$damages`), après la demande d'un remplacement de ce dégât s'il en existe un ([Remplacer un dégât](#remplacer-un-degat)) ; sur un Personnage, le K.O. (`10.2.1.2`) par `Resolve/KnockOut` vers le dessus de la Défausse, ses DON!! revenant épuisées (`6.5.5.4`), ses fenêtres résolues avant la Fin du combat ([Le K.O.](#en-cas-de-ko)) ; attaquant < attaquée : rien (`7.1.4.2`) |
| `7.1.5` | `EndOfBattle` (procédure) | les effets « à la fin d'un combat où … » s'activent (`7.1.5.2`, [plus bas](#schema-1-10)) — s'il en est, le combat reste dans l'état (`battle.ending`) jusqu'à leur résolution —, puis la fin des effets « pour tout le combat » du joueur actif (`7.1.5.3`) et du non actif (`7.1.5.4`) ; le combat est retiré de l'état et `main` revient (`7.1.5.5`) |

<a id="deux-faits"></a>

**Une attaque est deux faits** : `declare_attack` (l'attaquant) puis `choose_attack_target` (la cible). Le règlement
écrit deux actes — « D'abord […] déclare son attaque en épuisant », « Puis, le joueur choisit la cible » — et le premier
change le plateau avant que la cible existe : l'attaquant épuisé sans cible est un état de la partie, qu'un retour
arrière retrouve, et l'état ne change que par un fait ([Le fait](#le-fait)) ; le garder hors de l'état demanderait un
second tampon, que l'[ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)
n'accorde qu'au paiement.

<a id="reponse-unique"></a>

**Une demande à réponse unique ne se pose pas.** Sans `[Bloqueur]`, `block` n'offrirait que « Ne pas bloquer » ; sans
Contre, `counter` que « Ne pas contrer » ; une carte de Vie sans `[Déclenchement]`, `trigger` que « Ajouter à ma main ».
`DefenderChoices` dit s'il y a un choix — un bloqueur possible (`blockers()`), une carte de Vie à `[Déclenchement]`
(`hasTrigger()`), de quoi contrer (`counters()`) — et l'étape pose sa demande quand il y en a un. Une demande posée laisse
l'étape où elle est : la réponse qui la clôt passe à l'étape suivante par `BattleSteps::after()`, et un Contre laisse
l'étape au Contre pour que la demande se repose (« autant de fois qu'il le souhaite »).

<a id="changement-de-zone"></a>

**Une carte qui a changé de zone envoie à la Fin du combat** (`7.1.1.4`, `7.1.2.3`, `7.1.3.1.3`), lu une fois par
`BattleSteps::after()` à la fin des étapes de Blocage et de Contre, et par `BlockStep` pour l'étape d'Attaque, une fois
ses effets résolus : l'attaquant ou la cible n'est plus dans la zone du Leader ou de Personnage de son siège.

<a id="effets-d-attaque"></a>

**Les effets d'une attaque** (`7.1.1.3`, `BattleEffects::whenAttacking()`) : la cible choisie, les effets `[En attaquant]`
de l'attaquant (fenêtre `when_attacking` de son texte, `10.2.5.1`, et la fenêtre `when` dont l'événement est son
attaque, [Le K.O.](#en-cas-de-ko)) puis les effets `[Attaque adverse]` des cartes en jeu
du joueur attaqué (fenêtre `on_opponents_attack`, `10.2.16.1`, et la fenêtre `when` dont l'événement est « votre
adversaire attaque », la « quand vous vous faites attaquer » de `7.1.1.3`) entrent dans la file de l'exécuteur, ceux du
joueur actif d'abord (`8.6.1`) ; plusieurs effets d'un même joueur ouverts ensemble attendent en groupe que ce joueur les
ordonne ([L'ordre](#l-ordre-de-resolution)). Ils se résolvent avant l'étape de Blocage (`8.6.3`).

<a id="la-puissance"></a>

**La puissance se lit par `Battle/CurrentPower`**, comme le coût par `Play/CurrentCost`, dérivée à chaque lecture
([La puissance dérivée](#puissance-derivee)) ; rien n'est stocké.

<a id="le-degat-sans-vie"></a>

**Un dégât à un Leader** (`Battle/LeaderDamage`, `4.6.2.1`, `7.1.4.1.1`) prend la carte du **dessus** de sa Vie et
l'ajoute à sa main, face cachée — sauf si l'attaquant a `[Exil]` (elle va à la Défausse) ou si elle porte un
`[Déclenchement]` : la demande `trigger` est alors posée à son propriétaire, `about` = cette carte, qui reste sur la Vie
jusqu'à la réponse ([Les mots-clefs](#trigger)). **Sans Vie** au moment où le
dégât est déterminé (`7.1.4.1.1.1`), rien ne bouge et le siège garde l'événement, `SeatState::$leaderDamagedWithoutLife`,
que le traitement des règles lit comme la condition de défaite de `9.2.1.1` ([La fin de partie](#deux-defaites)). Le
combat ne déclare aucune fin.

## Les mots-clefs d'effet

<a id="mots-clefs"></a>

Les mots-clefs d'effet du chapitre `10.1` que les decks portent ou accordent, chacun par sa règle
(`Effect/EffectKeyword`, dont chaque valeur est l'identifiant du dictionnaire du compilateur et cite son numéro).

<a id="porte-ou-accorde"></a>

**Une seule lecture : `Effect/CurrentKeywords::has()`** — « cette carte a-t-elle ce mot-clef maintenant ? », que le
combat interroge comme il interroge `CurrentPower` pour la puissance ; rien n'est stocké. Une carte a un mot-clef de deux
façons, lues de la même manière :

- **porté** : un effet de son texte que le compilateur a écrit comme le mot-clef seul (`effectKeywords`, forme longue
  comprise, [ADR 0221](../../../../../docs/adr/0221-une-forme-longue-qui-dit-la-meme-chose-qu-un-mot-clef-one-piece-se-compile-en-ce-mot-clef.md)) — un effet permanent lu en entier, sans condition ni
  instruction —, valide tant que la carte est dans sa zone du Leader ou de Personnage (`8.1.3.3`) et que chacune de ses
  restrictions tient : `[Votre tour]` (`10.2.11.1`), `[Tour adverse]` (`10.2.12.1`), `[DON!! xX]` — X DON!! données à
  la carte ou plus (`10.2.9.1`) ; une restriction que la lecture ne sait pas lire laisse le mot-clef éteint, jamais
  allumé ;
- **accordé** : un effet en cours dont la modification est le mot-clef (`ModifiedValue::Keyword`), avec sa durée — le
  mot-clef qu'un effet résolu **produit** (« gains [Rush] during this turn », [Le terrain](#terrain)) ; ou un effet
  permanent qui le **donne** tant que sa condition tient (« If …, this Character gains [Blocker] »), lu par le port des
  permanents comme la puissance et le coût ([Les permanents](#permanents)).

| mot-clef | règle | ce que le moteur fait | où |
|---|---|---|---|
| `[Bloqueur]` | `10.1.4.1`, `7.1.2.1` | à l'étape de Blocage, une carte **redressée** du joueur attaqué (son Leader compris), autre que la carte attaquée, est épuisée et devient la cible ; une seule par combat | `DefenderChoices::blockers()`, `BlockSource`, `BlockApplier` |
| `[Imblocable]` | `10.1.7.1` | l'attaquant qui l'a ne laisse aucun bloqueur : la demande `block` n'est pas posée | `DefenderChoices::blockers()` |
| `[Initiative]` | `10.1.1.1` | lève `3.7.4` : le Personnage attaque le tour où il arrive, sur toute cible ; ne lève pas `6.5.6.1` | `AttackRights` |
| `[Initiative : Personnage]` | `10.1.6.1` | lève `3.7.4` pour attaquer un Personnage adverse seulement, jamais le Leader : les cibles dépendent de l'attaquant | `AttackRights::targets()` |
| `[Déclenchement]` | `10.1.5.1` → `10.1.5.3`, `7.1.4.1.1.2`, `8.6.2.1` | la demande `trigger` pour une carte de Vie prise qui en porte un ; activé, sa carte n'est dans aucune zone pendant que son effet se résout, puis va à la Défausse | `LeaderDamage`, `TriggerSource`, `TriggerApplier`, `Resolve/TriggerAftermath` |
| `[Exil]` | `10.1.3.1` | la carte de Vie prise va sur le dessus de la Défausse, sans demande `trigger` | `LeaderDamage` |
| `[Double attaque]` | `10.1.2.1`, `7.1.4.1.1.3` | un dégât de 2 au Leader, appliqué une carte de Vie par passage de l'étape de Dégâts : deux demandes `trigger` successives, jamais une demande double ; le second sans Vie est la défaite de `9.2.1.1` ; un remplacement le remplace en entier ([Remplacer un dégât](#remplacer-un-degat)) | `DamageStep`, `Battle::$damages` |

<a id="blocage"></a>

**Le blocage.** `BlockStep` pose `block` au joueur attaqué seulement s'il existe un bloqueur ; l'offre est « Bloquer avec
cette carte » par bloqueur et « Ne pas bloquer ». Le fait `block` désigne le bloqueur ou rien ; `BlockApplier` épuise le
bloqueur, en fait la cible, appelle la place `7.1.2.2` (`BattleEffects::whenBlocking()`) et passe à l'étape de
Contre par `BattleSteps::after()` (`7.1.2.3`) : la demande ne se pose jamais deux fois dans un combat. **`[En bloquant]`**
(`10.2.15.1`) : les effets de fenêtre `on_block` de la carte qui bloque entrent dans la file à la place `7.1.2.2` ; quand
il y en a, l'étape reste au Blocage, le combat marqué `blocked` (`State/Battle`, sérialisé seulement vrai), et `BlockStep`
passe à l'étape de Contre une fois la file vide, la garde de `7.1.2.3` lue après eux. Une fenêtre `when` dont l'événement
est un blocage n'est pas lue. Une carte à la
puissance imprimée « - » bloque comme une autre, à 0 ([Le tiret](#le-tiret)).

<a id="trigger"></a>

**Le `[Déclenchement]`.** Le dégât qui prend une carte de Vie à `[Déclenchement]` (une section `trigger` dans son
artefact) pose la demande `trigger` à son propriétaire, `about` = cette carte, et suspend les dégâts (`8.6.2.1`). Les deux
réponses désignent la carte : « Révéler et activer » (`reveal_trigger`) et « Ajouter à ma main » (`add_to_hand`), le
fait `respond_to_trigger` d'option `activate` ou `decline`. Refusée, la carte va à la main face cachée, comme une carte
sans `[Déclenchement]` (ce qui la rend indiscernable est la projection, [plus haut](#trigger-cache)). Activée, elle quitte
la Vie et n'est dans **aucune zone** : `State/NoZone` la tient dans `EffectResolution::$outside`, à côté de l'effet dont
elle est la source, et chaque effet de sa section `trigger` entre dans la file de l'exécuteur, fenêtre `trigger`. Il est
exécuté ou **sauté** avec sa cause comme tout effet ; le choix reste celui du joueur, et la carte suit `10.1.5.3` dans
les deux cas : dès qu'aucun de ses effets n'attend ni ne se résout — l'effet qu'il active compris
([Activer un effet](#activer-un-effet)) —, `Resolve/TriggerAftermath` la pose sur le dessus de la Défausse de son
propriétaire. « Play this card » est l'indication contraire de `10.1.5.3` : la carte quitte aucune zone pour la zone de
Personnage de son propriétaire ([Jouer par un effet](#play-par-effet)). L'étape de Dégâts reprend ensuite au
dégât suivant (`Battle::$damages`), ou finit le combat.

## L'étape de Contre

<a id="contre"></a>

`7.1.3`, sous `Game/Battle/`. Après le Blocage, le joueur attaqué contre **autant de fois qu'il le veut et dans l'ordre
qu'il veut**, jusqu'à ce qu'il refuse ou qu'il n'ait plus rien pour contrer.

| règle | où | ce qui se passe |
|---|---|---|
| `7.1.3.1` | `CounterStep` (procédure), `DefenderChoices::counters()` | la demande `counter` au joueur attaqué, `about` vide, **seulement s'il a de quoi contrer** — un Personnage à symbole Contre en main, un Événement `[Contre]` offrable ; elle attend la fin d'une résolution en cours (`8.6.3`) et se repose après chaque Contre, l'étape restant à Contre |
| `2.10`, `7.1.3.1.1` | `CounterValues`, `CounterSource`, `CounterApplier` | « Contrer avec ce Personnage » (`counter_character:{carte},{bénéficiaire}`) pour chaque Personnage de la main qui imprime une valeur de Contre et chaque carte qui peut la recevoir — le Leader et chacun des Personnages du joueur attaqué, la carte attaquée ou non ; le fait `counter` désigne les deux : la carte va sur le dessus de la Défausse, et un effet en cours `power` de sa valeur, du siège qui contre, sur le bénéficiaire, dure `this_battle` — il expire à la Fin du combat (`7.1.5.4`) |
| `7.1.3.1.2`, `2.7.3`, `10.2.4.1` | `CounterEvents`, `CounterSource`, `Cost/CostGestures`, `CounterApplier` | « Contrer avec cet Événement » (`counter_event:{carte}`) pour chaque Événement de la main qui imprime **un** effet `[Contre]` que le moteur sait exécuter en entier, dont les conditions tiennent et dont le coût entier se paie — un « si » de tête faux ne le retire pas de l'offre, il le dit `idle` ([Le « si » de tête](#si-de-tete)) ; choisie, l'action ouvre le tampon ([Les coûts d'effet](#payer-un-cout)) : le coût de la carte en DON!! redressées, puis le coût de l'effet `[Contre]`, réglés par le joueur attaqué avec **ses** DON!! ; payé, **un** fait `counter` s'écrit avec son paiement, l'Événement va sur le dessus de la Défausse et son effet entre dans la file, fenêtre `counter`, résolu depuis la Défausse — exécuté en entier ou sauté avec sa cause |
| `7.1.3.1` | `CounterSource`, `CounterApplier` | « Ne pas contrer » (`no_counter`) : le fait `counter` ne désigne rien, et `BattleSteps::after()` passe aux Dégâts ou, une carte ayant changé de zone, à la Fin du combat (`7.1.3.1.3`) |

**Le bénéficiaire est dans la réponse** : le règlement dit « son Leader ou 1 de ses cartes Personnage », sans autre
restriction, et ce choix change la partie — une action qui le laisserait au moteur choisirait à la place du joueur
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

**La valeur lue est celle que le corpus imprime** (`PrintedCard::$counter`, sur un Personnage seulement, `2.10.2`), **ou
celle qu'un permanent donne** (`2.10.3`, `CounterValues::value()`) — « All Character cards in your hand without a Counter
have a +1000 Counter », le permanent d'une carte en jeu du même siège, lu par `Effect/PermanentReading::counters()` ;
« The counter of … with 8000 power in your hand **becomes** +2000 » **remplace** la valeur imprimée des cartes dont la
puissance imprimée tient le filtre ; plusieurs valeurs, la plus élevée, jamais leur somme (`2.10.4`).

**Le coût d'un Événement `[Contre]` se paie en l'activant** (`CostReading::paidByActivation()`, comme un
`[Activation : Principale]`) : il est planifié et réglé sur l'état où l'Événement est déjà dans la Défausse, si bien
qu'une défausse de la main dans ce coût ne le prend jamais. Un Événement dont le moteur sauterait l'effet **n'est pas
offert** — la lecture de l'`[Activation : Principale]`, par la même vérification (`Cost/ActivatedEffects::gap()`) — et
il est nommé (`Cost/UnofferedActivations::inHand()`, recopié dans la trace). Un Événement au coût « - » s'active sans
épuiser de DON!! ; le coût de son effet `[Contre]` reste dû ([Le tiret](#le-tiret)). Un `[Déclenchement]` n'a pas lieu à cette étape, et un Contre ne touche
pas `Battle::$damages`, fixé à l'étape de Dégâts. Un siège CPU qui paie un Événement `[Contre]` reçoit `pay_cost` ou le
refus ([Un CPU pendant un paiement](#un-cpu-pendant-un-paiement)).

## La fin de partie

<a id="fin-de-partie"></a>

`9` et `1.2`, sous `Game/End/`.

<a id="traitement-des-regles"></a>

**Le traitement des règles** (`End/RuleProcessing`, `9.1`) est une `Procedure` que `Advance` reçoit à part et applique
**en tête de chaque pas, avant de regarder la demande en attente** : « résolu immédiatement […] même si d'autres actions
sont en train d'être effectuées » (`9.1.2`). Un fait qui laisse une demande **et** une condition de défaite clôt donc la
partie sans que la demande soit servie, et aucun pas imposé n'est fait sur une partie perdue. Comme `AdvancingRules`
avance après chaque fait, le traitement passe aussi après chaque fait appliqué.

<a id="deux-defaites"></a>

**Les deux défaites** (`9.2.1`), lues sur chaque siège à chaque traitement, dans l'ordre du règlement :

| règle | ce qui se lit | qui gagne |
|---|---|---|
| `9.2.1.1`, `1.2.2.1`, `7.1.4.1.1.1` | `SeatState::$leaderDamagedWithoutLife` à vrai : son Leader a subi un dégât sans carte de Vie | l'adversaire — l'attaquant, sans effet de carte |
| `9.2.1.2`, `1.2.2.2` | son deck vide : « n'a plus de cartes dans son deck », **dès** qu'il l'est, jamais à une pioche manquée | l'adversaire |

Un siège qui remplit les deux perd une fois, par la première. **Les deux sièges en défaite au même traitement**
(« ces joueurs perdent la partie ») est une **double défaite**
([ADR 0295](../../../../../docs/adr/0295-deux-joueurs-one-piece-qui-perdent-ensemble-perdent-tous-les-deux-ce-n-est-pas-un-match-nul.md)) :
les deux perdent, personne ne gagne, et ce n'est **pas** un match nul — le règlement ne nomme « match nul » que pour une
boucle sans fin (`11.1.1.1`). Chaque siège porte sa cause, la même ou non (l'un par son deck, l'autre par son Leader).

<a id="partie-finie"></a>

**Une partie finie** porte `GameState::$outcome` (`State/GameOutcome`) : son résultat (`State/GameResult`, chaque
valeur citant sa règle) — une **victoire** (`1.2.1`), une **double défaite** (`9.2.1`) ou un **match nul**, par la
boucle de `11.1.1.1` (`loop`, qu'aucune règle du Draft ne produit) ou par six tours passés de suite (`idle_turns`,
[plus bas](#tours-passes)) —, le vainqueur ou `null`, et la cause que porte chaque siège (`EndCause`), le gagnant d'une
victoire n'en portant aucune. Sérialisé `{"result": "victory", "winner": 1, "causes": ["no_life", null]}` ; une
relecture lève sur un résultat, un vainqueur et des causes qui se contredisent. La trace nomme la fin par la cause du
perdant (`no_life`), ou par `double_defeat:no_life,deck_out`, `draw:loop,loop` et `draw:idle_turns,idle_turns`. Son tour est `GameState::$turn`,
qu'aucun pas ne bouge plus. Elle n'a **plus de demande** (la fin la
remplace), n'offre **aucune action**, `Advance` n'y fait plus aucun pas ; `judge()` refuse toute réponse par la règle de
sa fin, et `AdvancingRules` refuse tout fait de la même règle — un abandon compris. `GameStateInvariants` refuse une
partie finie qui demande encore.

<a id="tours-passes"></a>

**Six tours passés de suite, trois par joueur, font un match nul** — une règle de la **plateforme**, pas du règlement
([ADR 0462](../../../../../docs/adr/0462-une-partie-one-piece-est-nulle-quand-les-deux-joueurs-passent-leur-tour-trois-fois-de-suite.md)) :
aucun numéro ne la fonde, la cause `idle_turns` cite la décision (`EndCause::PLATFORM_RULE`, `ADR 0462`). Un tour est
passé quand le joueur au tour actif n'y joue aucune carte, ne déclare aucune attaque, n'active aucun effet, ne répond à
aucune demande d'effet (`respond_to_effect` accepté ou refusé, `order_effects`) et ne remet pas le compte à zéro ; donner
des DON!!, le début du tour, un effet qui s'ouvre seul, la défausse d'un sixième Personnage, et dans le tour adverse
bloquer, contrer, un `[Déclenchement]` ou toute réponse ne comptent pas, et le compte est commun : le premier geste qui
compte le remet à zéro ([ADR 0463](../../../../../docs/adr/0463-trois-reponses-de-raulnet-sur-la-partie-nulle-one-piece-une-don-donnee-ne-compte-pas-un-compte-commun-le-compte-montre.md),
[ADR 0469](../../../../../docs/adr/0469-quatre-reponses-de-raulnet-sur-la-partie-nulle-one-piece-et-une-action-qui-remet-le-compte-des-tours-passes-a-zero.md)).
`End/CountedGestures` écrit le tour du dernier geste qui compte (`GameState::$lastGestureTurn`), `End/IdleTurns` dit le
compte et quand il finit la partie : à la phase de Fin, une fois les effets « Fin de votre tour » résolus, le tour non
avancé (`Turn/EndPhase`). Une défaite passe avant, le traitement des règles tournant en tête de chaque pas
([fiche E5/4.36](../../../../../docs/tasks/one-piece/E5-moteur/4.36-la-partie-nulle-apres-trois-tours-passes-par-chaque-joueur.md)).

<a id="remettre-a-zero"></a>

**Une action remet le compte à zéro**, « Remettre à zéro les tours passés » (`reset_idle_turns`, un identifiant nu
sans valeur : le compte se lit dans l'état, `idleTurns` —
[ADR 0481](../../../../../docs/adr/0481-trois-reponses-de-raulnet-sur-la-remise-a-zero-du-compte-des-tours-passes-one-piece.md),
point 3) : offerte au joueur au tour actif, en phase Principale, **seulement quand le compte a commencé** — au moins
un tour passé de suite, aucun geste qui compte encore fait dans ce tour (`End/IdleTurnsResetSource`). Choisie, elle
écrit le fait `reset_idle_turns`, qui ne change rien d'autre que `lastGestureTurn` (`End/IdleTurnsReset`) : la demande
`main` reste posée, et le compte servi revient à zéro. Elle cite sa décision, `ADR 0469` (`IdleTurns::RESET_RULE`),
comme la cause `idle_turns` cite la sienne. **Un siège CPU la prend d'office quand il est à la limite face à un CPU,
jamais autrement** ([plus bas](#cpu-a-la-limite)) : un humain qui veut la nulle l'obtient en passant ses tours, et deux
joueurs présents peuvent faire durer une partie — la règle ne finit que celles où personne ne se manifeste
([fiche E5/4.36.1](../../../../../docs/tasks/one-piece/E5-moteur/4.36.1-une-action-qui-remet-le-compte-des-tours-passes-a-zero-une-reponse-a-un-effet-compte.md),
[fiche E5/4.36.2](../../../../../docs/tasks/one-piece/E5-moteur/4.36.2-le-cpu-n-empeche-la-nulle-que-face-a-un-cpu-l-identifiant-reset-idle-turns-sans-le-compte.md)).

<a id="abandon"></a>

**L'abandon** (`1.2.3`, `1.2.4`) : « à tout moment », par l'un ou l'autre siège, interrogé ou non. Il n'est la réponse
d'aucune demande, donc il n'est pas dans l'offre : `Referee::concede(partie, siège)` enregistre le fait `concede` (sans
`answers`, ne désignant rien), que `End/ConcessionApplier` applique — le siège perd, l'adversaire gagne, la demande
disparaît. Un tampon de paiement ouvert est perdu, sans fait
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)).
**Le rejeu n'ouvre que cette porte** : `replay()` rejuge contre l'offre tout fait qui porte `answers`, et refuse un fait
sans `answers` qui n'est pas un `concede` ; un `concede` qui porterait `answers` est refusé par sa règle, comme un
abandon d'une partie finie. Aucune carte ne le lit : aucun effet ne le force ni ne le remplace.
**Un siège humain l'envoie par `POST /api/sessions/{id}/concede`** (`Service/GameSetup/OnePieceSessionConcede`, le
contrat optionnel `GameSessionConcedeInterface`) : un rang, sa ligne de journal, la ligne du tampon supprimée ; refusé
sur une partie finie (`game_over`) ou pas encore commencée (`game_not_started`, 5.2.1)
([fiche E5/4.35](../../../../../docs/tasks/one-piece/E5-moteur/4.35-la-concession-la-route-du-core-et-son-contrat.md)).

## Les effets en cours, la puissance et le coût

<a id="effets-en-cours"></a>

**Un effet en cours** (`State/ActiveEffect`, `8.1.4.2`) est ce qu'un effet continu résolu laisse dans l'état tant qu'il
dure : le siège dont il est l'effet, ce qu'il modifie (`State/ModifiedValue` : `power` et `cost` par un montant signé,
`2.6.3` et `2.7.6` ; `base_power` et `base_cost` fixés, `4.9.2.1` et `4.9.2.2`), de combien — un nombre fixé à la
résolution, ou l'identifiant d'un nœud `Count` de l'artefact de sa carte source, compté à chaque lecture —, sa carte et
son effet source (une identité, un identifiant de l'artefact), les cartes sur lesquelles il porte — des identités fixées
à la résolution (`8.4.4`) — et sa durée. `GameState::$effects` (`State/ActiveEffects`) les tient dans l'ordre où ils
ont été appliqués ; `State/StateEffects` remplace cette liste dans un état. Rien de dérivé n'y est stocké.

```json
{"seat": 0, "source": {"card": "s0-c00", "effect": "t0.i0"}, "modifies": "power", "amount": 2000,
 "cards": ["s0-c00", "s0-c12"], "until": "this_battle"}
{"seat": 1, "source": {"card": "s1-c00", "effect": "t0.i0"}, "modifies": "power", "count": "t1.i0.count",
 "cards": ["s1-c00"], "until": "this_turn"}
```

**Un mot-clef accordé** (`grants`, « gains [Rush] during this turn ») est un effet en cours de cette forme : il
modifie `keyword`, porte le mot-clef à la place d'un montant, et suit les mêmes durées et la même règle `3.1.6`
([Les mots-clefs](#porte-ou-accorde)). **Une interdiction et une invalidation produites** sont de cette forme aussi
([Remplacer, interdire, invalider](#remplacer-interdire-invalider)) : `cannot` porte le verbe interdit sur les cartes
désignées, `negate` la fenêtre invalidée et, à la place des cartes, le **joueur** dont les effets sont invalidés
(`ActiveEffect::$player`), qu'aucune carte qui quitte le terrain ne fait tomber. **N'est pas un effet en cours de cette
forme** : une valeur de Contre modifiée (`2.10.3` — la puissance qu'un
Contre ajoute pour un combat, elle, est un effet `power` qui dure `this_battle`, [L'étape de Contre](#contre)). **Une
valeur fixée par un effet résolu** (« … base power becomes 7000 during this turn », `Instruction.value` du schéma 1.7,
`4.9.2.1`) est un effet en cours `base_power` ou `base_cost` d'un montant fixé : la base remplace l'imprimée, puis les
hausses s'y ajoutent ([La puissance dérivée](#puissance-derivee)). « Passez la puissance à 0 » (`4.12.1`) se résout en
une baisse fixée à l'activation, que l'exécuteur calcule ; une puissance ou un coût fixé autrement que par la base reste
un manque nommé.

<a id="instruction-differee"></a>**Une instruction différée** (`Instruction.window`, schéma 1.8, `6.6.1.1`, `10.2.7.1` —
« Then, at the end of this turn, return … », `Resolve/DeferredInstructions`) : quand sa clause arrive, elle ne s'applique
pas, elle est **retenue** — un effet en cours `deferred` du joueur de l'effet (`ActiveEffect::$player`, aucune carte),
sa fenêtre pour nom, l'instruction pour source, `this_turn`. Il ne tombe pas quand sa carte quitte le terrain : l'effet
résolu a créé l'obligation ([ADR 0292](../../../../../docs/adr/0292-une-instruction-differee-one-piece-s-applique-meme-si-la-carte-a-quitte-le-terrain.md)). À la place `6.6.1.1`, chaque
instruction retenue entre dans la file, fenêtre `at_end_of_turn`, une fois (`6.6.1.1.1`) et **après** les effets
`[Fin de votre tour]` ([plus haut](#fin-de-votre-tour)), et se résout depuis elle, sans relire les conditions de l'effet
ni une invalidation (`8.2.3`) ; la phase de Fin attend sa résolution. Plusieurs d'un même joueur ensemble attendent en
groupe ([L'ordre](#l-ordre-de-resolution)).

<a id="durees"></a>

**Les durées** (`State/EffectDuration`) sont celles que le règlement fait expirer, chacune à sa place :

| durée | règle | où elle expire |
|---|---|---|
| `this_turn` | `6.6.1.2`, `6.6.1.3` | `Turn/TurnEffects::thisTurnEffectsEnd()`, en phase de Fin : celles du joueur actif, puis celles de l'autre |
| `this_battle` | `7.1.5.3`, `7.1.5.4` | `Battle/BattleEffects::thisBattleEffectsEnd()`, à la Fin du combat : celles du joueur actif, puis celles de l'autre |
| `until_start_of_your_next_turn` | `6.2.1` | `Turn/TurnEffects::untilYourNextTurnEnds()`, à la phase de Recharge du siège dont c'est l'effet |
| `until_end_of_opponents_next_turn`, `until_end_of_opponents_next_end_phase` | aucune — la place `6.6.1.3` ([ADR 0300](../../../../../docs/adr/0300-une-duree-one-piece-jusqu-a-la-fin-du-prochain-tour-adverse-tombe-a-la-premiere-phase-de-fin-adverse-qui-vient.md)) | `Turn/TurnEffects::thisTurnEffectsEnd()` pour le joueur non actif, à la première phase de Fin adverse qui vient |

<a id="durees-litterales"></a>

**Deux durées n'ont pas de règle qui les fasse expirer** : « until the end of your opponent's next turn » et « … of your
opponent's next End Phase » prennent fin à **la première phase de Fin d'un tour adverse qui vient**
([ADR 0300](../../../../../docs/adr/0300-une-duree-one-piece-jusqu-a-la-fin-du-prochain-tour-adverse-tombe-a-la-premiere-phase-de-fin-adverse-qui-vient.md),
pour les deux formules). Produites pendant le tour du siège dont c'est l'effet, elles durent tout le tour adverse
suivant ; produites pendant le tour adverse, elles prennent fin dans la phase de Fin de ce tour-là. Dans les deux cas à
`6.6.1.3`, la place où finissent les effets du joueur non actif « jusqu'à la fin du tour », après les effets « Fin de
votre tour » (`6.6.1.1`) — la fin de ce tour et la fin de sa phase de Fin sont le même instant. Aucun numéro de tour
n'est gardé : la première place `6.6.1.3` où son siège n'est pas actif est celle-là, quel que soit le tour qui l'a
produite. `until_end_of_your_next_turn` n'est pas écrite ; un test tient l'égalité avec le dictionnaire.

<a id="nouvelle-carte"></a>

**Une carte qui quitte la zone de Personnage ou de Lieu est une nouvelle carte** (`3.1.6`) : les effets appliqués à elle
ne la suivent pas. L'identité est gardée, donc la règle s'écrit au déplacement — `Move/MoveCard::inGame()`, par lequel
passe toute règle qui fait quitter l'une de ces deux zones — et non dans l'identifiant.

<a id="puissance-derivee"></a>

**La puissance dérivée** (`Battle/CurrentPower`, la seule lecture) : la puissance imprimée (`Battle/PrintedPower`) — ou
la puissance de base qu'un effet fixe, la plus élevée de plusieurs (`4.9.2.1`) —, plus chaque hausse et baisse des
effets en cours sur la carte et des effets permanents valides, plus 1000 par DON!! donnée pendant le tour de son
propriétaire (`6.5.5.2`). L'ordre suit `4.9.2` (« de base » est le nombre imprimé) et `2.6.3` (un effet modifie la
valeur inscrite) : la base d'abord, puis la somme. Elle peut être négative (`1.3.6.1`). `Effect/DerivedValue` porte ce
calcul, commun au coût.

<a id="le-cout"></a>

**Le coût dérivé** (`Play/CurrentCost`, la seule lecture, celle de l'offre, du tampon et de l'applicateur) : le même
calcul sur le coût (`2.7.6`, `4.9.2.2`), négatif pendant le calcul et lu zéro en dehors (`1.3.6.2`).

<a id="permanents"></a>

**Les effets permanents** (`8.1.3.3`) ne se résolvent pas et ne laissent rien dans l'état : ils se lisent à chaque
lecture d'une puissance, d'un coût ou d'un mot-clef par le port `Effect/PermanentEffects`, qu'`Effect/FieldPermanents`
remplit — valides tant que leur carte est dans sa zone du Leader, de Personnage ou de Lieu, que leurs restrictions
tiennent (`Cost/Restrictions`) et que leur condition tient (`8.1.3.3.2`, `8.1.3.3.4`, `Resolve/Conditions`).
**Ce qui est lu et ce qui reste éteint** est écrit une fois, dans `Effect/PermanentReading` : un permanent dont toutes
les instructions sont le prédicat `gains` — ou le verbe `give_modifier`, « Give all of your opponent's Characters −1
cost » — sur `this`, sur `your` `leader` ou sur un **groupe du terrain**, un modificateur `power_*` / `cost_*` d'une
valeur fixe ou d'un `Count` compté, des mots-clefs accordés (leur forme longue comprise) ; le prédicat `cannot` du verbe
`attack` sur `this` ou sur un groupe du terrain, des deux côtés quand il n'en nomme aucun (« all Characters with a cost
of 3 or 4 cannot attack »), « This Leader cannot attack », « … cannot attack unless … » ([plus bas](#ne-peut-pas-attaquer)) ;
ou le prédicat `becomes` d'une base (`base_power`, `base_cost`)
sur « all of your Characters with … », ses filtres jugés sur ce que la carte **imprime** (`4.9.2` : « de base » est le
nombre tel qu'il apparaît sur la carte ; un `[Déclenchement]` imprimé), si bien que le permanent ne relit jamais la base
qu'il fixe — ou sur `this`, `your` `leader`, un groupe du terrain sans filtre sur un nombre dérivé, votre Leader décrit
par des filtres (« All of your [Shura] cards' base power and this Character's base power become 6000 »,
`PermanentReading#base-fixee-ailleurs`) ; tout autre permanent est éteint, jamais à moitié allumé. Un coût modifié sous
un compte filtré sur une **base** seulement (« If you have 2 or more Characters with a base cost of 5 or more, this
Character gains +1 cost ») est lu : une hausse du coût ne change pas une base (`2.7.6`, `PermanentReading#sur-une-base`).
<a id="groupe-du-terrain"></a>**Un groupe du terrain se relit à chaque instant** (`Effect/PermanentGroups`,
[ADR 0297](../../../../../docs/adr/0297-all-of-your-characters-gain-one-piece-se-fixe-a-la-resolution.md) : c'est l'effet à durée
résolu une fois qui fixe ses cartes) — « All of your {Navy} type Characters gain +1000 power », « your [Blugori] gains
[Blocker] » : un côté (`your`, `opponents`) relatif à la carte, `all` ou un nom seul (ADR 0256), les zones du Leader, de
Personnage ou de Lieu que ses catégories nomment, et des filtres jugés à chaque lecture par la seule lecture des filtres
(`Resolve/CardFilters`, `other_than` sans valeur contre la carte qui l'imprime). Un Personnage joué après en fait partie
dès qu'il répond à la description. **Sans boucle** : un filtre sur un nombre dérivé (`cost`, `base_cost`, `base_power`)
est jugé par les lecteurs d'une couche du dessous qui portent tous les permanents sauf ces groupes-là (`Effect/Readers`),
et un tel groupe ne modifie jamais un coût ; un filtre `power` n'est pas lu.
<a id="ne-peut-pas-attaquer"></a>**Un permanent qui interdit d'attaquer** — « This Character cannot attack unless there is
a Character with 12000 base power or more » — tient tant que son `unless` ne tient pas ; `Battle/AttackRights` le lit à
la déclaration (`7.1.1.1`) par `Effect/CurrentKeywords::forbids()`, là où les permanents sont lus. « This Character
cannot attack a Leader on the turn in which it is played » limite la carte, le tour de son arrivée, aux Personnages
(`Effect/PermanentReading#pas-le-leader-le-tour-joue`).
<a id="peut-aussi-attaquer"></a>**Un permanent qui permet d'attaquer** — « [DON!! x1] This Character can also attack
active Characters » — ajoute les Personnages adverses actifs aux cibles de cet attaquant (`7.1.1.2`, « sauf indication
contraire ») tant qu'il est valide : une modification `can`, relue à chaque instant par `CurrentKeywords::allows()`,
jamais stockée ([ADR 0341](../../../../../docs/adr/0341-un-permis-one-piece-de-permanent-est-une-modification-can-jamais-stockee.md)).
Les mêmes mots **résolus** pour une durée — « Up to 1 of your {Dressrosa} type Characters can also attack active
Characters during this turn » — sont un effet en cours `can` sur l'acteur désigné, que `allows()` lit aussi
(`Resolve/Prohibitions#peut-aussi-attaquer`).
<a id="permanent-qui-protege"></a>**Un permanent qui protège et accorde** — « This Character cannot be K.O.'d by your
opponent's effects and gains [Blocker] » — se lit en deux parts : la protection par `Resolve/KoGuards`, là où un K.O. ou
un départ se tente, le reste par `Effect/PermanentReading`, comme s'il était seul.
<a id="clause-d-un-permanent"></a>**Une clause d'un permanent porte sa condition** — « This Character gains +12 cost, and
if it is your opponent's turn, this Character gains +3000 power » : l'instruction qui porte le « si » et celles qui lui
sont liées par `and` forment une clause ([ADR 0259](../../../../../docs/adr/0259-deux-actions-liees-par-and-sous-un-si-one-piece-forment-une-seule-clause.md)),
que sa condition gouverne seule ; la première moitié n'en dépend pas (`4.10.1`). Chaque modification lue porte la
condition de sa clause, lue avec celle du permanent ; un autre lien (`then`) éteint le permanent. **Une condition de
tour** (`ConditionLeaf.turn`, schéma 1.8) se lit comme `[Votre tour]` et `[Tour adverse]`, par `Cost/Restrictions::turn()` :
« it is your opponent's turn » tient pendant le tour de l'adversaire du contrôleur de la carte (`10.2.12.1`). Le coût
qu'un permanent de « This Character » donne vaut sur le terrain (`8.1.3.3`) : en main, la carte a son coût imprimé.
**Un compte d'une catégorie** (« +1000 power for every 2 Events in your trash ») compte les cartes de cette catégorie
imprimée (`2.2`) dans la zone nommée. **Un compte de noms** (« +1000 power for each of your Characters with a different card name », `Count.distinct:
card_name`, `2.1`) compte les **noms** différents parmi les Personnages du joueur, la carte de l'effet comprise
([ADR 0258](../../../../../docs/adr/0258-un-compte-de-noms-differents-one-piece-compte-les-noms-la-carte-comprise.md),
`Effect/FieldCounts`) : le nom imprimé de la face anglaise ; un nom donné par un texte (`2.1.3`, `treat_name_as`) n'est
pas lu — aucune carte des listes n'en porte, et un Personnage compté qui en porte un lève plutôt que d'être compté en
silence.
**Hors du terrain, là où son texte le dit** : une carte dont le texte nomme sa propre zone — « give this card in your
hand −2 cost » — porte l'exception que `8.1.3.3` laisse au texte (comme `8.1.3.3.3` « selon les règles ») ; ce permanent
se lit sur la carte dans la main de son propriétaire, une modification de coût seulement, à la lecture du coût
courant. La valeur de Contre qu'un permanent donne aux cartes de la main se lit à l'étape de Contre ([L'étape de
Contre](#contre)).
**Deux couches de lecteurs** (`Effect/Readers`) : les conditions de la première ne lisent aucune existence, et le coût
qu'une condition d'existence lit passe par elle ; un permanent dont la condition lit un coût ne modifie jamais un coût,
si bien qu'aucune lecture ne boucle et que `8.1.3.3.5` n'a rien à ordonner. Un `Count` se compte par le port
`Effect/CountedValues`, qu'`Effect/FieldCounts` remplit (`1.3.6` : des groupes entiers) ; un `Count` qu'il ne lit pas
éteint le permanent qui le porte.

<a id="le-tiret"></a><a id="puissance-non-imprimee"></a>

**Une puissance ou un coût imprimé « - » vaut zéro** ([ADR 0253](../../../../../docs/adr/0253-une-puissance-ou-un-cout-one-piece-imprime-tiret-vaut-zero.md)) :
`Battle/PrintedPower` et `Play/PrintedCost` sont les deux seules lectures de ce que la carte imprime, et c'est leur
lecture qui vaut 0 — le corpus garde la valeur absente. Un Personnage « - » attaque, est attaqué, bloque et reçoit un
Contre à 0, plus ses DON!! et ses effets ; un Événement « - » se joue ou s'active sans épuiser de DON!!, et le coût que
son **effet** imprime reste dû. Une carte d'une catégorie qui n'a pas la caractéristique — la puissance d'un Événement
ou d'un Lieu (`2.6.2`), le coût d'un Leader (`2.7.5`) — n'en a aucune : null, qu'aucun filtre ne retient.

## L'exécuteur d'effets

<a id="executeur"></a>

Le moteur **lit un effet dans l'artefact de sa carte et l'exécute**, sous `Game/Resolve/` ; rien n'y est écrit par
carte ([Rien par carte](#rien-par-carte)).

<a id="en-entier-ou-pas-du-tout"></a>

**Un effet est exécuté en entier ou pas du tout** (E5-8). Avant de toucher l'état, `EffectCheck` vérifie que tout ce
que l'effet nomme est connu du moteur — l'artefact lu à chaque nœud (`resolved: true`, aucun `_unparsed`), la fenêtre,
la catégorie, les restrictions, aucun coût ni durée qu'il n'exécute pas, chaque instruction : son lien, son verbe et la
forme de ce verbe, son sélecteur, sa condition —, puis `Interference` vérifie qu'aucun effet en jeu ne pourrait
l'altérer sans que le moteur sache l'évaluer ([ce qui reste sauté](#ce-qui-reste-saute)). Le premier manque trouvé
fait **sauter** l'effet : aucune de ses instructions n'est appliquée, et le saut est écrit (`State/EffectOutcome`). Un
effet qu'une invalidation en jeu concerne n'est pas sauté : il n'est pas activé, par la règle ([Invalider](#invalider)). Une action impossible n'est pas un saut (`1.3.2`) :
l'effet s'exécute, l'action impossible n'est pas réalisée, le reste s'applique autant que possible.

<a id="les-causes"></a>

**Un saut a une cause et un manque.** La cause est `ast` — l'artefact n'est pas lu, ou il lui manque ce qu'un
exécuteur doit savoir (la source d'un `reveal` après un `look_at`, le `from` d'un `add`) —
ou `moteur` — un verbe, une fenêtre, un coût, une durée, un prédicat ou une forme que le moteur n'exécute pas encore, ou
une question de règle ouverte. Le manque se dit au grain de la capacité (« verbe `ko` », « coût : `return` », « condition
d'existence »), jamais « non supporté », avec le nœud de l'artefact où il est apparu. L'ordre : ce que l'artefact n'a
pas lu d'abord, puis ce qu'il écrit sans que l'exécuteur puisse s'en servir, puis ce que le moteur n'exécute pas.

<a id="l-ordre-de-resolution"></a>

**L'ordre de résolution, sans pile** (`8.6`). Une fenêtre qui s'ouvre met l'effet dans une file
(`State/EffectResolution`, dans l'état : un retour arrière la retrouve) ; un seul effet se résout à la fois, et une
fenêtre ouverte pendant une résolution attend sa fin (`8.6.3`) ; parmi les effets en attente, ceux du joueur au tour
actif d'abord (`8.6.1`). **Les effets d'un même joueur ouverts par un même événement** — un `[Jouée]` et un « quand
vous jouez » d'une même carte jouée, un `[En cas de KO]` et un « quand un de vos Personnages est mis KO » d'un même K.O.
— attendent **en groupe** (`QueuedEffect::$together`, `Resolve/EffectOrder`, [ADR 0296](../../../../../docs/adr/0296-le-joueur-one-piece-resout-ses-effets-ouverts-ensemble-dans-l-ordre-qu-il-veut.md),
[ADR 0311](../../../../../docs/adr/0311-les-effets-one-piece-ouverts-ensemble-sont-ceux-d-un-meme-evenement-le-groupe-se-range-a-sa-place-dans-la-file.md)) :
quand le premier du groupe démarrerait, la demande `order` est posée à ce joueur, sur les cartes du groupe ; « Résoudre
cet effet d'abord » (`resolve_first:{carte}=n`, n le rang de l'effet dans l'artefact de sa carte) en offre une par effet,
sans refus ; le fait `order_effects` met l'effet choisi en tête de la file, hors du groupe, et le reste du groupe attend
la question suivante, le dernier seul. Un effet ouvert plus tard n'entre pas dans un groupe qui attend : il se résout
après lui (`8.6.1.1`). `Resolve/ResolveEffects` est une `Procedure` qui applique
**une instruction par pas** : le traitement des règles, que `Advance` lance avant chaque pas, passe entre deux
instructions (`9.1.2`), et un deck vidé par une pioche finit la partie avant la clause suivante. La phase Principale ne
repose sa demande qu'une fois la file vide.

<a id="une-instruction"></a>

**Une instruction après l'autre**, dans l'ordre imprimé : son « si » se lit sur l'état au moment où sa clause arrive
(`4.10.1`). **Une clause se lit sur les liens de l'artefact** : l'instruction qui porte le « si » et celles qui lui sont
liées par `and` forment **une** clause ([ADR 0259](../../../../../docs/adr/0259-deux-actions-liees-par-and-sous-un-si-one-piece-forment-une-seule-clause.md) :
« si …, fais A et B ; sinon rien »), tout autre lien (`then`, une nouvelle phrase) ouvre la suivante. Échoué, le « si »
bloque sa clause et la suivante, « puis » comprise (`4.10.2`, seconde phrase) ; au-delà, la portée n'est lue que quand
chaque instruction suivante ne désigne, par anaphore — de sa cible, ou de l'acteur d'une interdiction —, que ce qu'une
clause bloquée aurait désigné — les deux lectures rendent alors le même état, [plus bas](#questions-de-regle-ouvertes)) ; « vous pouvez » est une demande
`choice` au joueur de l'effet (« Appliquer cet effet », « Ne pas activer cet effet », `8.1.2`) ; ce que l'instruction
désigne est une demande `target` quand il y a un choix (`8.4.4`, « jusqu'à » de 0 à n, `4.8.1`), pris sans demande quand
un seul résultat est possible ; puis le verbe s'applique. La réponse est le fait `respond_to_effect`, qui écrit le
choix dans la résolution en cours ; ce que chaque sélecteur a désigné y reste jusqu'à la fin de l'effet, pour les
anaphores. L'exécuteur ne choisit jamais à la place d'un joueur
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

<a id="defausse-ensemble"></a>**Des cartes défaussées ensemble de la main** — par l'instruction `trash` (`10.2.14.1`) ou
par un coût — s'empilent sur la Défausse **dans l'ordre de leur sélection**, la dernière sélectionnée au-dessus, sans
seconde question (`3.1.7`, [ADR 0302](../../../../../docs/adr/0302-les-cartes-one-piece-defaussees-ensemble-s-empilent-dans-l-ordre-de-leur-selection.md),
`Resolve/Pick::inSelectionOrder()`) : la sélection et son ordre sont une seule [réponse vérifiée](#reponse-verifiee)
`choose_target`, si bien que « défausser 2 » d'une main de deux cartes demande encore l'ordre.

<a id="terrain"></a>

### Le terrain : ce qu'un effet désigne, et les verbes qui y agissent

**Désigner une carte du terrain** (`Resolve/FieldTargets`, `8.4.4`, `4.8.1`) : un sélecteur se lit sur les zones du
Leader, de Personnage et de Lieu des deux sièges, et sur les DON!! de la zone de Coût. Le côté (`owner`) : `your` — le
siège de l'effet ; `opponents` — l'autre ; absent — **les deux terrains** ; `this` — la carte d'où vient l'effet
(`8.4.4.3`). La catégorie : `leader`, `character` (et `character_card`, « your … Character cards » du terrain, qui en
sont les Personnages), `leader_or_character` (ou la paire), `stage`, `card` (les trois
zones : ce qu'un effet en cours modifie ne suit pas une carte hors du terrain, `3.1.6`) — **un nom seul** (« Up to 1 of
your [Buggy] gains … », aucune catégorie) se lit `card`, les cartes de ce nom sur le terrain
([ADR 0256](../../../../../docs/adr/0256-une-carte-one-piece-designee-par-son-seul-nom-se-lit-sur-le-terrain.md)) —, et `don_card` pour
`rest` et `set_active` (les DON!! du siège dans la zone de Coût, interchangeables, `3.9.2` ; une DON!! donnée n'est ni
redressée ni épuisée, `4.4.2`, et n'est pas désignée). Combien : `exactly_n` — autant que possible (`8.4.4.1`),
`up_to_n` — de 0 à n, `all` — toutes, sans choix ; <a id="somme"></a>`chosen` sous une **somme** (`Selector.total`,
schéma 1.8, [ADR 0229](../../../../../docs/adr/0229-un-cout-total-sans-quantite-imprimee-one-piece-le-joueur-choisit-les-cartes.md)
— « K.O. your opponent's Characters with a total cost of 4 or less ») — le joueur de l'effet désigne une carte à la
fois, chaque demande n'offrant que les cartes dont la valeur **courante** tient dans ce qui reste du total, et « Ne rien
choisir » qui termine la désignation n'est offert qu'une carte désignée (lecture B de `8.4.4.1`, [ADR 0291](../../../../../docs/adr/0291-une-somme-sans-up-to-one-piece-demande-au-moins-une-carte.md),
[plus bas](#questions-tranchees)) ; les cartes déjà désignées attendent dans la résolution (`{sélecteur}.chosen`) ; une anaphore (`pronoun`, ou un démonstratif « that Character »,
`refersTo`) reprend ce qu'une instruction précédente du même effet a désigné, et une anaphore vers autre chose est un
manque — « the selected Character » (`owner: definite`) en est une, après un `choose`. Aucune carte légale n'est pas un saut
(`1.3.2`) ; une désignation à un seul résultat ne pose pas de demande. **Qui choisit** : le joueur de l'effet, ou
l'adversaire quand l'instruction le nomme pour la faire ([L'acteur](#acteur)) ; tout autre `actor` reste un manque
nommé par sa catégorie (« acteur `character` d'une instruction »), sauf l'acteur d'une interdiction d'attaquer
([Interdire](#interdire)).

<a id="acteur"></a>

**L'acteur adverse** (`Resolve/Actor`, `8.4.4.3` a contrario, [ADR 0326](../../../../../docs/adr/0326-une-instruction-one-piece-que-l-adversaire-fait-est-la-sienne-il-choisit-et-decide-de-son-may.md)) — « Your opponent trashes 1 card from their hand », « your
opponent returns 1 of their active Characters to the owner's hand », « Your opponent may trash 3 cards from their hand » :
l'instruction est celle de l'adversaire du joueur de l'effet. Elle est lue et appliquée comme la même instruction faite
par lui (`Actor::transposed()`) : chaque propriétaire de son sélecteur et de ses zones lu de son côté (« their » est le
sien, « your » celui du joueur de l'effet), son « may » (`actorOptional`) le sien. **C'est lui qui répond** à la demande
`target` de ce qu'elle désigne — les cartes de sa main, l'ordre de cartes qu'il range (`3.1.7`), lequel de ses
Personnages — et à la demande `choice` de son « may » (FAQ officielle `qa_op17` : « The opponent of the player who
activated this [Trigger] chooses whether to trash 3 cards from their own hand or do nothing »). Son « si » se lit pour
le joueur de l'effet (`4.10.1`), et ce qu'elle désigne reste dans la résolution pour l'anaphore qui suit. « Your
opponent adds 1 card from the top of their Life cards to their hand » reste la forme sans choix de
[plus bas](#ajouter-depuis-la-defausse). Le vérificateur d'état n'exige plus que la question d'un effet aille au joueur
de l'effet : l'état seul ne dit pas qui fait l'instruction.

<a id="filtres"></a>

**Les filtres** (`Resolve/CardFilters`) : **une seule lecture**, celle du terrain, de la main, de la Défausse ; un
filtre se juge sur une carte, et la zone ne dit que ce qui s'y lit. `cost` et `power` sur la valeur **courante**
(`Play/CurrentCost`, `Battle/CurrentPower`, permanents compris), qui vaut l'imprimée hors du terrain (aucune DON!!
donnée, aucun effet en cours ne suit une carte qui quitte le terrain, `3.1.6`) ; `base_cost` et `base_power` sur le
nombre imprimé ou la base qu'un effet en cours ou un permanent fixe (`4.9.2`, `CurrentPower::base()`,
`CurrentCost::base()`) ; `state` (redressée, épuisée, `4.4.1`), sur le terrain
seulement ; `name` — un nom, ou l'un d'une liste (« [King], [Queen], or [Jack] ») —, `other_than` d'un nom, `other_than` sans valeur — « other than this Character », la carte de
l'effet, que seule la désignation sur le terrain connaît (`8.4.4.3`, la convention de `selector.md`) —, `type`, `type_including` (un type qui **contient** le texte, `2.4.3.1`) — un type, ou l'un d'une liste
(« {Fish-Man} or {Merfolk} type ») — sur la face anglaise (`2.1.2`, `2.4`), le nom qu'un texte donne à sa carte compris
(« Also treat this card's name as [X] according to the rules », `2.1.3`, hors de la construction d'un deck) ; `attribute` (`2.5`), `color` (`2.3`), `multicolored` —
sans valeur, deux couleurs imprimées ou plus (`2.3.6`, `2.3.5`) ; une alternative (`FilterAny`, « with the <Special>
or <Wisdom> attribute »), tenue quand l'un de ses filtres l'est ; `has_keyword` `[Déclenchement]`, lu sur le texte
**imprimé** (la carte a une section `trigger`, `10.1.5.1`) et non sur un mot-clef porté maintenant — sur le terrain, un
Personnage dont les effets sont invalidés ne l'a plus (FAQ `qa_op17`, `8.2.1.1`) ; un nombre comparé `or_less`, `or_more`, entre deux bornes (« a cost of 3 to 5 ») ou exactement, et
**un nombre compté** (« a cost equal to or less than the total of your and your opponent's Life cards ») au moment où
le filtre se juge, pour le joueur de la carte de l'effet, que seule la désignation sur le terrain connaît ; chacun peut
être nié. **Une condition sur les DON!!** compte celles du terrain, ou celles d'un état (« If you have 2 or more active
DON!! cards », « any DON!! cards given ») ; « any » est un ou plus. La **catégorie
imprimée** d'une carte hors du terrain : `card`, `character_card`, `event`, `stage_card` (`2.2`). **Un sélecteur de
plusieurs descriptions** (`Selector.any`, `8.4.4` — « Up to 1 of your Characters or [Silvers Rayleigh] », « rest up to 1 of
your opponent's DON!! cards or Characters with a cost of 4 or less », « reveal up to 1 [Sanji] or Event card ») porte une
seule quantité sur les cartes que l'une d'elles désigne, chacune comptée une fois (`Resolve/FieldTargets#plusieurs-descriptions`,
`Resolve/CardFilters#plusieurs-descriptions`) ; « reveal up to a total of 2 X or Y cards » est cette quantité
(`Resolve/SearchForms#au-total`). **Une puissance
imprimée « - »** se lit 0 ([Le tiret](#le-tiret)) ; l'absence de puissance (un Événement) ou de coût (un Leader) ne
satisfait aucun filtre sur cette caractéristique.
Tout autre filtre, tout autre mot-clef, fait sauter l'effet, cause `moteur`, « filtre `…` ».

<a id="verbes-du-terrain"></a>

**Les verbes** (`Resolve/FieldVerbForms` pour la forme, `Resolve/FieldVerbs` pour l'application) :

| instruction | règle | ce que le moteur fait |
|---|---|---|
| `ko` | `10.2.1.2` | le Personnage désigné va sur le dessus de la Défausse de **son propriétaire** par `Resolve/KnockOut`, le seul endroit où un K.O. arrive : ses DON!! reviennent épuisées (`6.5.5.4`), ses effets en cours tombent (`3.1.6`), ses `[Une fois par tour]` sont oubliés (`10.2.13.4`), et les fenêtres qu'un K.O. satisfait s'ouvrent ([Le K.O.](#en-cas-de-ko)), la cause étant l'effet de ce siège. Un Lieu désigné est placé dans la Défausse de son propriétaire, le mouvement d'une défausse du terrain, sans rien de ce que lit un K.O. (`Resolve/FieldVerbForms#ko-d-un-lieu`, [ADR 0346](../../../../../docs/adr/0346-le-ko-one-piece-d-un-lieu-est-un-placement-a-la-defausse.md)) |
| `rest`, `set_active` | `4.4.1` | la carte ou la DON!! désignée est épuisée ou redressée ; déjà dans cet état, elle ne change pas (`1.3.2.1`) |
| `give_modifier`, prédicat `gains` | `8.1.4.2`, `2.6.3`, `2.7.6`, `10.1` | un effet en cours par modification — la puissance ou le coût d'un montant signé, chaque mot-clef accordé —, sur les cartes désignées (identités fixées, `8.4.4`), pour sa durée ; une durée sans règle ou absente, une valeur calculée font sauter l'effet |
| `set_value`, prédicat `becomes` | `4.9.2.1`, `4.9.2.2` | un effet en cours `base_power` ou `base_cost` du nombre de `Instruction.value`, sur les cartes désignées, pour sa durée ; « becomes the same as your opponent's Leader / the selected Character's power » copie la puissance **actuelle**, lue une fois à la résolution (ADR 0305, `Resolve/CopiedPower`) ; une autre caractéristique fixée fait sauter l'effet |
| `place` d'une carte du terrain | `3.1.6`, `3.1.7` | « Place up to 1 Character … at the bottom of the owner's deck » : le `return` vers le dessous du deck (ci-dessous), même déplacement, même protection de `leave` ; plusieurs cartes du joueur, imprimé « in any order » ou non, dans l'ordre de leur sélection, une réponse vérifiée (ADR 0302, 0310) ; plusieurs qui peuvent être à l'adversaire : le joueur de l'effet les désigne, puis chaque propriétaire range les siennes, le joueur du tour d'abord (`3.1.7`, FAQ `qa_op05`, `qa_op06`, `Resolve/OwnersOrder#rangees-par-leur-proprietaire`) ; d'une anaphore, un manque nommé (`Resolve/FieldVerbForms#placer`) |
| `change_attack_target` | `7.1.1.2` | « Change the attack target to the selected Character » : son propre Leader ou Personnage désigné devient la cible de l'attaque en cours ; sans attaque, ou la carte partie, rien ne change (`1.3.2`, `Resolve/FieldVerbForms#changer-la-cible`) |
| `choose` de cartes du terrain | `8.4.4` | « Select up to 1 of your opponent's Characters … » : la demande `target`, rien n'arrive à la carte ; ce qui est désigné reste pour l'anaphore (« The selected Character cannot attack … », `Resolve/FieldVerbForms#choisir`) |
| `return` | `3.1.6`, `6.5.5.4` | un Personnage ou un Lieu désigné quitte le terrain pour la **main de son propriétaire**, ou le **dessous du deck** de son propriétaire (le dernier renvoyé en est la carte du dessous), par `Move/MoveCard::inGame()` : ses DON!! vont épuisées en zone de Coût, c'est une nouvelle carte — ses effets en cours tombent, ses `[Une fois par tour]` et ses combats sont oubliés. Ce n'est pas un K.O. : aucune fenêtre de K.O. ne s'ouvre. Un Leader ne se renvoie pas ; toute autre destination est un manque nommé. Le renvoi d'un Personnage passe par `Resolve/KnockOut::leaving()`, qui lit ses protections de `leave` comme au K.O. ([Remplacer un K.O.](#remplacer-un-ko), [ADR 0331](../../../../../docs/adr/0331-une-protection-de-leave-one-piece-s-applique-au-renvoi-comme-au-ko.md)) |
| `add` d'un Personnage du terrain à la Vie | `3.10.2`, `3.10.2.1`, `3.1.6` | « Add up to 1 of your opponent's Characters … to the top or bottom of your opponent's Life cards face-up » : un `character` sans `from` est du terrain, la convention de `return`, `place` et `trash` ; le joueur de l'effet le désigne, choisit le dessus ou le dessous (une réponse vérifiée, ADR 0277) ; il quitte le terrain pour la Vie de son **propriétaire**, face visible ou cachée comme imprimé, par `KnockOut::leaving()` — ses protections de `leave` lues (ADR 0331), aucune fenêtre de K.O. (`Resolve/LifeVerbForms#ajouter-a-la-vie`) |
| `return` de N DON!! | `1.3.2`, `4.4.1`, ADR 0230 | « return 1 DON!! card from your field to your DON!! deck » : autant que possible, choisies comme ci-dessous parmi toutes ses DON!! du terrain, ou parmi ses DON!! redressées de la zone de Coût pour « 1 of your active DON!! cards » (`Resolve/DonReturns#un-nombre`) |
| `return` de DON!! « until … » | `1.3.2`, ADR 0230 | « return DON!! cards from your field to your DON!! deck until you have the same number … as your opponent » (`Instruction.until`, `Resolve/DonReturns`) : le moins de DON!! après lequel la condition `until` tient — « les miennes − les siennes », rien quand elle tient déjà ou qu'aucun nombre ne la fait tenir ; le joueur choisit parmi **toutes** ses DON!! du terrain, données comprises, une réponse par répartition sur les origines (`Cost/ReturnChoices`, l'offre de `DON!! −X`) |

<a id="ajouter-depuis-la-defausse"></a>

**Ajouter depuis la Défausse** (`Resolve/VerbForms`, `Resolve/Verbs`, `3.5.2`) : `add` de la Défausse du joueur à sa
main ; la Défausse est une zone ouverte, le joueur choisit (une demande `target`) parmi les cartes que le sélecteur y
désigne — sa catégorie imprimée et ses filtres, par [la même lecture](#filtres) —, chacune à sa main dans l'ordre choisi.
**Les autres `add`** : du dessus du deck au dessus de la Vie ou à la main ; du dessus de la Vie **adverse** à la main de
son propriétaire (`3.10.2`, la carte du dessus ; aucun dégât, donc aucun `[Déclenchement]`, `10.1.5.1`) — écrit aussi
« Your opponent adds 1 card from the top of their Life cards to their hand », l'`actor` étant l'adversaire : il n'a rien
à choisir (la carte du dessus), aucune demande ne lui est posée ; une DON!! du
deck DON!! à la zone de Coût, redressée sans état imprimé ou « as active », épuisée « rested » (`3.9.3`).

<a id="defausser-du-deck"></a>**Défausser du deck** (`Resolve/VerbForms#defausser-du-deck`, `3.2.3`) — « trash 3 cards from the top of your
deck » : les N cartes du dessus, par leur seul nombre, une à une sur le dessus de la Défausse, la N-ième au-dessus ;
moins si le deck en a moins (`1.3.2`), un deck vidé étant la défaite que le traitement des règles lit ensuite (`9.2.1.2`).

<a id="choisir-dans-une-main"></a>**Choisir dans une main** (`Resolve/VerbForms#choisir-dans-une-main`, `8.4.4`) — « Your opponent chooses 1 card
from your hand », « Choose 2 cards from your opponent's hand » : `choose` de cartes d'une main, la sienne ou celle de
l'autre joueur, une désignation gardée pour l'anaphore qui suit — « trash that card » (sur la Défausse de son
propriétaire), « your opponent reveals those cards » (rien ne bouge, `11.2.2`) — (`Resolve/SearchForms#le-choisi`).
Dans la main de l'autre joueur le choix se fait faces cachées (`8.4.4.2`, FAQ `qa_op01` : « Your opponent is to choose
a card without seeing the faces of the cards in your hand ») : les identités offertes ne sont pas secrètes ici ; la
projection par siège ne sert pas les faces de la main adverse, mais l'offre du siège qui choisit nomme ces identités
(question 3 de la [fiche E5/4.5](../../../../../docs/tasks/one-piece/E5-moteur/4.5-la-projection-par-siege.md#questions-raulnet)).

<a id="un-nombre"></a>**Annoncer un nombre** (`Resolve/ChosenValues`, `8.4.4`, [ADR 0327](../../../../../docs/adr/0327-choose-a-cost-one-piece-le-joueur-annonce-un-cout-de-0-a-10.md)) —
« Choose a cost and reveal 1 card from the top of your opponent's deck. If the revealed card has the chosen cost, … » :
le `choose` d'une valeur (`chosen: cost`), aucune carte. Le joueur de l'effet annonce un coût de 0 à 10 : une demande
`choice` de onze réponses énumérées, « Choisir ce nombre » (`choose_value=n`), jugée contre l'offre comme toute autre ;
le fait `respond_to_effect` porte le nombre (`v{n}`), la résolution le garde (`ResolvingEffect::$chosen`, écrit
seulement quand il y en a un) et la condition « has the chosen cost » le lit comme la valeur de son filtre
([La carte désignée](#la-carte-designee)). Le rejeu rejuge le fait contre l'offre de l'état où il a été donné ; une
politique y répond depuis sa chance propre (la même graine rend le même nombre). Une autre valeur nommée reste un manque.

<a id="activer-un-effet"></a>

**Activer un effet** (`Resolve/EffectActivation`, `8.4.1`, `10.2.3.1.1`) : « Activate this card's [On Play] effect »,
le verbe `activate`, désigne un effet par sa fenêtre (`CardEffect` : `of` la carte, `window`). Il est lu d'un
`[Déclenchement]` seulement, en dernière instruction (`10.2.3.1.1` : « [Principale] peut également être activé par
d'autres effets, tels que [Déclenchement] ») ; l'effet désigné est l'unique effet du texte de **cette** carte qui
s'ouvre sur cette fenêtre. **Sa fenêtre n'a pas à être ouverte** : l'instruction le met dans la file, ouvert par le
`[Déclenchement]` (fenêtre `trigger`), et il se résout une fois le `[Déclenchement]` résolu (`8.6.3`), sa carte toujours
dans aucune zone (`10.1.5.3`). Il s'ouvre alors comme tout effet : ses **conditions** (`8.4.1.1`, `8.3.2`) et son **coût
d'activation** (`8.4.1.3`, `1.3.9.2`) sont lus par les mêmes lectures, mais **le coût de la carte n'est pas payé** — un
coût se paie pour jouer une carte (`1.3.9.1`), et activer un effet n'est pas activer une carte (`8.5.1`). **En entier
ou pas du tout, à travers l'`activate`** : `EffectCheck` vérifie l'effet désigné en vérifiant l'`activate`, et un effet
désigné que le moteur sauterait fait sauter l'`activate` avant qu'il s'applique, avec la cause de l'effet désigné et un
manque qui nomme les deux (« … — dans l'effet activé `t0` »).

<a id="la-recherche"></a>

**Chercher dans le deck** (`Resolve/SearchForms` pour la forme, `Resolve/Search` pour l'application) — « Look at 4 cards
from the top of your deck; reveal up to 1 … and add it to your hand. Then, place the rest at the bottom of your deck in
any order. » :

| instruction | règle | ce que le moteur fait |
|---|---|---|
| `look_at` | `11.3.1`, `11.3.2`, `1.3.2` | les N cartes du dessus du deck du joueur de l'effet, moins si le deck en a moins : elles **restent** dans le deck, l'état ne change pas, et la résolution garde leurs identités (`ResolvingEffect::$designated`) pour les instructions suivantes ; seul le joueur de l'effet regarde, rien n'est révélé |
| `reveal` | `11.2.1`, `11.2.2`, `8.4.4.4` | parmi les cartes regardées encore dans le deck, celles que le sélecteur désigne ([la lecture des filtres](#filtres), sur le deck) : le joueur choisit, une demande `target` (« up to n » de 0 à n) ; l'état ne change pas, la carte repasse « non révélée » après la résolution — le fait `respond_to_effect` la nomme, c'est ce que les deux joueurs ont vu |
| `add` de la carte révélée | `3.2.3`, `11.2.1` | l'anaphore vers le `reveal` : la carte passe du deck à la main |
| `add` des cartes regardées | `11.2.1`, `8.4.4` | « … and add up to 1 card to your hand » : choisie comme un `reveal` parmi les cartes regardées encore dans le deck, puis à la main ; déplacée d'une zone secrète à une autre, elle est révélée — le fait la nomme |
| `place` le reste | `3.1.7`, `3.1.8`, `3.2.3` | « le reste » = les cartes regardées **moins** celles déplacées ; placées au **dessous** du deck dans l'ordre que leur propriétaire choisit — une demande `target` dont la réponse est **vérifiée** (« Placer dans cet ordre », [plus haut](#reponse-verifiee)), aucune pour une seule carte ; la dernière désignée devient la carte du dessous |
| `place` au-dessus ou au-dessous, carte par carte | ADR 0277, 0280, 0308 | « place them / the rest at the top or bottom of the deck in any order » (les cartes regardées encore dans le deck) — ou « return them … », le même geste —, ou « place N cards from your hand … » (N cartes de la main) : une réponse vérifiée avec `sides` donne les cartes dans un ordre et combien vont au-dessus — la première est la carte du dessus, les autres vont au-dessous, la dernière est la carte du dessous ; une seule carte demande encore où |
| `trash` le reste | `3.1.7`, `3.5.2` | le même reste, sur le dessus de la Défausse une à une dans l'ordre choisi, la dernière désignée au-dessus |
| `place` d'une carte de la main au-dessus du deck | `3.1.5` | « place 1 card from your hand at the top of your deck » : la carte choisie, sur le dessus (`Resolve/SearchForms#une-carte-de-la-main`) ; une carte « at the top or bottom » sans ordre imprimé demande où |
| `place` de la main ou de la Défausse au-dessous du deck | `3.1.7` | « place 2 cards from your hand at the bottom of your deck in any order », « place 3 Events from your trash … » : les cartes choisies — de la Défausse par leur catégorie imprimée et leurs filtres — et leur ordre, une réponse vérifiée, l'ordre de la sélection étant celui du placement, la dernière la carte du dessous (`Resolve/SearchForms#au-dessous`) |

**Un `reveal` par un seul nom** (« reveal up to 1 [Monkey.D.Luffy] ») désigne parmi les cartes regardées celles de ce
nom, de toute catégorie (`2.1.2`) : sa zone est celle de l'anaphore, pas le terrain d'un nom seul ailleurs. **La source d'un `reveal` se lit, elle ne se devine jamais** : seule l'anaphore (`refersTo` vers la cible d'un `look_at`
du même effet) dit que la carte révélée est l'une des cartes regardées ; un `reveal` après un `look_at` qui n'a ni
`refersTo` ni `from` est un manque `ast`, un `reveal` qui n'a qu'un `from` un manque `moteur`. `place` vers le dessus ou
`top_or_bottom` sans « carte par carte » (`perCard`), et un `look_at` d'une autre zone que le dessus du deck du joueur,
sont des manques.

<a id="reveler-du-dessus"></a>**Révéler le dessus d'un deck** (`Resolve/SearchForms#reveler-du-dessus`, `11.2.1`, `11.2.2`) — « Reveal 1 card
from the top of your deck », « … of your opponent's deck » : les N cartes du dessus, par leur nombre, sans choix ; elles
**restent** où elles sont et la résolution les garde comme des cartes regardées, pour ce qui suit — le « si » qui la lit
([La carte désignée](#la-carte-designee)), « play up to 1 Character card with … » (la carte jouée **depuis le deck**,
parmi les cartes révélées encore là, `Resolve/PlayForms#la-carte-revelee`), « add up to 1 {FILM} type card to your
hand », « place the rest / the revealed card / it at the bottom (or the top or bottom) of your deck » (une seule carte
révélée n'a pas d'ordre à donner). Une carte non déplacée reste sur le dessus (FAQ `qa_st-22` : « you will return the
revealed card to the top of your deck face-down ») ; un « si » échoué bloque aussi la clause qui la place (FAQ `qa_eb01`).
**Les deux joueurs l'ont vue** : la résolution la note révélée depuis le dernier fait (`EffectResolution::$revealed`,
[ADR 0337](../../../../../docs/adr/0337-une-carte-one-piece-revelee-sans-demande-est-nommee-par-l-etat-qui-suit-le-fait.md)), si bien que l'état qui suit le fait la nomme ; le fait suivant la
vide (`11.2.2` : « non révélée » après la résolution). Une carte du deck adverse est seulement révélée, rien ne la
déplace. « Reveal up to 1 [X] from your deck » cherche dans le deck **entier** du joueur, par le sélecteur
(`Resolve/SearchForms#tout-le-deck`) ; tout autre `reveal` avec un `from` reste un manque.

<a id="recherche-et-projection"></a>

**Ce que la recherche impose à la projection par siège** : l'état complet porte, pendant la résolution, les identités
des cartes regardées (`resolution.current.designated`) et, ensuite, l'ordre du dessous du deck ; la projection les
cache à l'adversaire (`11.3.1`, `3.1.8`) et ne lui montre que la carte révélée ([`state.md`](state.md#projection)).

<a id="conditions-is"></a>

**Quatre conditions `is`, et `includes`** (`Resolve/IsConditions`) : l'**existence** — « If there is a Character with a cost of 12 or
more » : « s'il y a » désigne le terrain (`3.1.2.1`), des deux sièges sans propriétaire, le coût lu courant —, le
**nom du Leader** — « If your Leader is [X] » —, **un filtre sur le Leader** — « If your Leader is multicolored »,
l'objet étant le filtre lui-même, jugé par [la seule lecture des filtres](#filtres), ou une liste de filtres (« If your
Leader is [Boa Hancock] or multicolored ») —, **un filtre sur la carte de l'effet** — « If this Character is rested »,
jugé sur la carte de l'effet, sur le terrain (`4.4.1`) ; « **If your Leader's type includes
"…"** », « If your Leader's colors include blue » (`includes`) en est la même forme, le filtre `type_including`
(`2.4.3.1`) ou `color` (`2.3`) — et « **this Character was played on this turn** » : un Personnage est
« joué » quand il est placé dans la zone de Personnage (`3.7.3`), la carte de l'effet y est et y est arrivée ce tour
(`CardInstance::$arrivedOnTurn`, que lit `3.7.4`) ; le lecteur reçoit la carte de l'effet. « If the only Characters on your field are {X} type Characters » tient quand le joueur a **au moins un** Personnage et
que **tous** tiennent le filtre (`2.2.4.1`, le type `2.4`) ; sans aucun Personnage, rien ne la remplit : elle est
fausse ([ADR 0262](../../../../../docs/adr/0262-les-seuls-personnages-one-piece-sur-un-terrain-sans-personnage-la-condition-est-fausse.md)).

<a id="la-carte-designee"></a>**Ce que l'effet a fait** (`Resolve/DesignatedConditions`, `4.10.1`) — deux « si » qui lisent la résolution, pas le
terrain : **la carte désignée** — « If the revealed card has a cost of 4 or more », « If that card is a {X} type
Character card with a cost of 4 or less », « If that card's type includes "Whitebeard Pirates" », « If the trashed card
has a cost of 6 or more » : le sujet une anaphore vers la cible d'une instruction précédente du même effet, trois
prédicats (`has` un filtre, `is` une catégorie imprimée et des filtres, `includes` un type), jugés par
[la seule lecture des filtres](#filtres) hors du terrain, où que soit la carte et quel qu'en soit le propriétaire ;
elle tient quand chaque carte désignée la tient et qu'une l'a été. <a id="si-vous-le-faites"></a>**« If you do, … »**,
« If they do not, … » (prédicat `did`) : l'instruction juste avant, un « you may » (ou « Your opponent may », ou « up to
N »), a été faite — « Appliquer » répondu et, quand elle désigne, autant de cartes qu'elle en nomme : un adversaire qui
défausse les 2 cartes de sa main pour « may trash 3 cards » ne l'a pas fait (FAQ `qa_op17`), « play up to 1 » qui ne joue
rien non plus (FAQ `qa_op09`). Lue seulement comme la condition de son instruction, jamais dans un `and` / `or`.
**Le lien `if`** est celui d'une instruction qui ouvre sa clause par son « si » : une nouvelle clause, lue comme les
autres ([Une instruction](#une-instruction)).

<a id="a-combattu"></a>

**Un combat déjà arrivé** (`Resolve/BattledCondition`, [ADR 0306](../../../../../docs/adr/0306-if-this-leader-battles-during-this-turn-one-piece-est-un-fait-deja-arrive.md)) — « If this Leader battles your
opponent's Character during this turn » : la feuille `battles`, `past`, `this_turn` (lue pour elle seule dans le
schéma 1.9), le sujet la carte de l'effet (`this`, Leader ou Personnage), l'objet les Personnages adverses sans filtre ;
elle tient quand la carte de l'effet a combattu un Personnage adverse pendant ce tour, ce que l'état garde
(`SeatState::$battled`, `Battle/Battled`). **Ce qui compte**, par la FAQ officielle (`qa_op12`) : un combat qui atteint
l'étape des dégâts (`7.1.4`) avec un **Personnage** pour cible — celui que l'attaque visait ou celui devenu la cible par
`[Bloqueur]` (`10.1.4.1`) ; un Leader devenu la cible par `[Bloqueur]` ne compte pas ; un Personnage retiré du terrain
pendant l'étape d'attaque, de blocage ou de contre ne compte pas, le combat allant à sa fin sans étape des dégâts
(`7.1.1.4`, `7.1.2.3`, `7.1.3.1.3`). Les deux cartes d'un tel combat sont gardées, chacune pour son siège, l'issue du
combat n'y fait rien ; tout est oublié à la fin du tour, et pour une carte quand elle quitte le terrain (`3.1.6`). Toute
autre forme de la feuille reste un manque qui la nomme.

<a id="compte-filtre"></a>

**Un compte filtré** (`Resolve/Conditions`) — « if you have 2 or more Characters with a cost of 8 or more » : sont
comptées les cartes de la zone comptée du joueur que **chaque** filtre tient, par [la seule lecture des filtres](#filtres)
(le coût lu courant) ; un « Personnage » est une carte de la zone de Personnage (`2.2.4.1`), et la main et la Défausse
sont les autres zones où un filtre se lit. « You have no **other** [King] Characters » (`other_than` sans valeur,
`8.4.4.3`) se compte avec la carte de l'effet, que chaque lecteur d'une condition reçoit : elle ne se compte pas. Le seuil se lit comme le compte sans filtre (`or_more`, `or_less`, exactement) ;
l'article sans nombre — « If your opponent has **a** Character with 10000 power or more » (`indefinite`) — veut une
carte au moins. Le compte peut nommer le côté du joueur (« the number of **your** Characters »). <a id="cartes-epuisees"></a>**Les
cartes épuisées** — « If you have 8 or more rested cards » — sont les cartes du terrain du joueur dans cette orientation,
son Leader, ses Personnages, son Lieu et les DON!! de sa zone de Coût (`4.4.1`, `3.1.2` ; FAQ `qa_op06`), jamais une
DON!! donnée.
<a id="deux-comptes"></a>**Deux comptes comparés** (`Count.offset`, schéma 1.8, `1.3.6`) — « the number of DON!! cards
on your field is at least 6 less than the number on your opponent's field » : le nombre comparé est calculé d'un second
compte, `intdiv(compte, divisor) × multiplier + offset` (« les miennes ≤ les siennes − 6 »), sans le ramener à zéro :
c'est un nombre comparé, pas un nombre d'une carte qu'un effet modifie ; le second compte peut nommer son côté sur le
sélecteur, sans zone (« If you have less Life cards than your opponent »). **Les DON!! du terrain** d'un joueur, pour tout
compte, sont toutes ses DON!! hors du deck DON!! — sa zone de Coût et les DON!! données à ses cartes
([ADR 0230](../../../../../docs/adr/0230-les-don-du-terrain-one-piece-comprennent-les-don-donnees.md)).
**Une carte désignée par son seul nom** — « If you have [X] », « Up to 1 of your [X] gains … » — se lit **sur le
terrain** ([ADR 0256](../../../../../docs/adr/0256-une-carte-one-piece-designee-par-son-seul-nom-se-lit-sur-le-terrain.md)) :
`2.1.2` dit quelles cartes, de toute catégorie ; « avoir [X] », c'est au moins une carte de ce nom dans les zones du
Leader, de Personnage ou de Lieu du joueur (`3.1.2`, la zone de Coût ne tenant que des DON!!) — une carte en main, au
deck ou en Défausse ne la satisfait pas. En cible, la même lecture ([Le terrain](#terrain)).

<a id="alternative"></a>

**Une alternative** (`choices`, « reveal up to 1 [X] or up to 1 card with … », `8.4.4` « effectuez l'un des choix » ;
« choose one: • … • … », le verbe `choose`, `8.4.4` « choisissez » : l'un d'effets entiers imprimés en puces,
`Resolve/Alternative`) : `EffectCheck` lit **chaque** branche avant de toucher l'état — le joueur de l'effet choisit la
branche pendant la résolution, et n'offrir que celles que le moteur exécute choisirait à sa place ; la première branche
qui manque donne le manque, les causes `ast` d'abord ; une branche de plusieurs instructions est un manque. Quand la
résolution l'atteint, une demande `choice` au joueur de l'effet : « Choisir cette option » (`choose_option=n`) par
branche, dans l'ordre imprimé ; la branche choisie s'applique à la place de l'alternative (un `reveal` parmi les cartes
regardées comme tout `reveal` sourcé), et ce qu'elle désigne est aussi celui de l'alternative, pour l'anaphore qui la
suit (« … and add **it** to your hand »). « **Your opponent** chooses one: » pose la demande à l'adversaire du joueur
de l'effet (`Alternative#qui-choisit`) ; la branche choisie reste exécutée par le joueur de l'effet.

<a id="schema-1-10"></a>

**Les champs du schéma 1.10** ([ADR 0358](../../../../../docs/adr/0358-le-moteur-one-piece-lit-les-champs-1-10-par-les-formes-existantes.md)) :

| champ | ce que le moteur fait | où |
|---|---|---|
| `ZoneRef.any` d'une origine | « from your hand or trash » : **une** sélection sur les cartes de toutes les branches, la quantité imprimée une fois (FAQ `qa_st-13`) ; chaque carte part de la zone où elle est ; chaque branche est lue comme la même instruction d'une seule zone | `Resolve/ZoneAlternatives#zone-alternative` |
| `ZoneRef.any` d'une destination | « to the owner's hand or the bottom of their deck » : la carte désignée, une demande `choice` au joueur de l'effet, `choose_option=n` par branche (FAQ `qa_op04`) ; `their` après une branche du propriétaire est ce propriétaire | `Resolve/Destinations#destination-alternative` |
| `Selector.oneOf` | « to your {X} type Leader or 1 of your Characters » : une carte parmi les branches quand chacune en désigne une, la lecture de [plusieurs descriptions](#filtres) ; une branche de plusieurs cartes est un manque | `Resolve/OneOf#une-des-branches` |
| `Selector.battle` | `attacking_card` l'attaquant du combat en cours, `battled_card` l'autre carte du combat de la carte de l'effet ; le reste du sélecteur tient sur elle | `Resolve/BattleCards#carte-du-combat` |
| fenêtre `at_end_of_battle` | « At the end of a battle in which this Character battles your opponent's Character … » : ouverte en `7.1.5.2` pour les deux cartes du combat, la carte de l'effet encore sur le terrain (FAQ `qa_st-08`), l'autre un Personnage adverse qui tient les filtres là où il est ; le joueur actif d'abord | `Resolve/EndOfBattleEvents#a-la-fin-du-combat` |
| `Instruction.eachActor` | « you and your opponent trash … until you each have 5 cards » : deux passages, le joueur du tour d'abord (FAQ `qa_op05`), chacun sur ses cartes ; le second par la forme de [l'acteur adverse](#acteur), sans transposer « your » | `Resolve/EachActor#chacun` |
| `until` d'un `trash` de la main | « … until you have 5 cards in your hand » : les cartes au-delà du nombre, choisies, aucune en dessous | `Resolve/HandUntil#jusqu-a` |
| `Selector.givenTo` | « any DON!! cards given to your Leader » : les DON!! données dont le porteur est désigné sur le terrain du côté compté | `Resolve/GivenDons#donnees-a-une-carte` |

<a id="ce-qui-altere-un-ko"></a>

**Un K.O. quitte le terrain** (`4.11.2`) : ce qui interdit ou remplace `leave` vaut pour lui comme ce qui interdit ou
remplace `ko`, et se lit au K.O. lui-même ([Remplacer, interdire, invalider](#remplacer-interdire-invalider)).

<a id="en-cas-de-ko"></a>

### Le K.O. et les fenêtres qu'il ouvre

**Un seul endroit met K.O.** (`Resolve/KnockOut`, `10.2.1.2`) : le combat perdu (`7.1.4.1.2`, `Battle/DamageStep`) et
l'instruction `ko` d'un effet y passent tous deux, si bien que les fenêtres qu'un K.O. satisfait s'ouvrent d'où qu'il
vienne.

**`[En cas de KO]`** (`10.2.17.1`, `10.2.17.2`), dans l'ordre que la règle imprime : quand la carte est mise K.O. **sur
le terrain**, ses conditions se lisent là (`Cost/Restrictions`, la seule lecture, sur l'état d'avant le déplacement :
`[DON!! xX]` compte les DON!! que le Personnage porte encore, `8.3.2.3`) ; remplies, l'effet est activé ; **puis** la
carte va à la Défausse (`Move/MoveCard::inGame()`) ; **puis** l'effet entre dans la file, fenêtre `on_ko`, et se résout
**depuis la Défausse** — l'exception que `10.2.17.2` fait à `8.1.3.1.3` : l'exécuteur le localise dans la Défausse de son
propriétaire, comme un Événement, et ne relit pas ses conditions là où la carte ne porte plus aucune DON!!. Une condition
qui ne tient pas sur le terrain : l'effet n'est pas activé, avec sa règle.

**Quand il se résout** : comme tout effet, après l'action qui l'a ouvert (`8.6.3`) — dans un combat, après les dégâts
(`8.6.2`) et **avant la Fin du combat** (`7.1.5`), l'exécuteur passant avant les étapes ; dans un effet, une fois cet
effet résolu.

**« When … is K.O.'d »** (`8.1.3.1.1`, `Resolve/WindowEvents`) : le même K.O. ouvre les fenêtres `when` des cartes **en
jeu** — Leader, Personnages et Lieu des deux sièges, la carte mise K.O. à part — dont l'événement est ce K.O. : le sujet
se lit sur le Personnage **tel qu'il était sur le terrain** (son côté, ses filtres, un mot-clef qu'il porte —
`[Bloqueur]` —, `Effect/CurrentKeywords`), la cause quand l'artefact en écrit une (`battle`, `card_effect` et le siège
de l'effet, `10.2.1.3`). Elles se résolvent depuis le terrain. Une fenêtre `when` que le moteur ne lit pas juste — un
auteur de la cause — s'ouvre et est sautée, nommée. **« When this Character is K.O.'d »** (sujet `this`) se lit sur le
K.O. de la carte elle-même, sa cause comprise, et se résout **depuis la Défausse** comme un `[En cas de KO]` (FAQ
`qa_op09`, `Resolve/KnockOut#quand-cette-carte`).

**« When this Leader attacks … »** : la fenêtre `when` dont l'événement est l'attaque de sa carte s'ouvre avec les
`[En attaquant]` (`7.1.1.3`, `Battle/BattleEffects::whenAttacking()`), sa cible choisie lue contre l'objet de l'événement.
**« … when your opponent attacks »** s'ouvre sur le terrain du joueur attaqué, avec ses `[Attaque adverse]`, à toute
attaque de l'adversaire. **« When your Leader with a type including "…" attacks or is attacked »** s'ouvre, pour
toute carte du terrain de ce joueur, avec les `[En attaquant]` quand ce Leader attaque et avec les `[Attaque adverse]`
quand il est la cible (FAQ `qa_op17`, `Resolve/LeaderAttackEvents`). Elle s'ouvre avant l'étape de Blocage (`7.1.1.3`, puis `7.1.2`) : un `[Bloqueur]` qu'elle
donne « during this turn » sert au blocage de cette attaque-là. « This effect **can** be activated when … » est une action
facultative de son joueur, demandée à chaque événement ([Qui décide de payer](#action-facultative)).

<a id="don-renvoyee"></a>**« When a DON!! card on your field is returned to your DON!! deck »** (`Resolve/DonReturnedEvents`, `8.1.3.1.1`) :
s'ouvre chaque fois que des DON!! du terrain d'un siège reviennent à son deck DON!! **ensemble** — un coût `DON!! −2` est
un événement, deux coûts `DON!! −1` en sont deux (FAQ `qa_eb02`, `qa_op09`, `qa_op02`) — par un coût `DON!! −X`
(`Cost/CostApplier`) ou par une instruction qui renvoie des DON!! (`Resolve/DonReturns`, comparée avant et après dans
`ResolveEffects`, qui que soit son auteur). Se lisent : le côté (`your`, ou aucun : les DON!! de l'un ou l'autre siège,
FAQ `qa_op02`), le nombre (« 2 or more »), la cause (aucune, ou l'effet de `your` / `opponents` : un coût est celui de
l'effet qu'il active, FAQ `qa_op04`). Les effets ouverts attendent la fin de la résolution en cours (`8.6.3`).

<a id="evenements-depuis"></a>**Une carte qui quitte une zone** (`Resolve/ZoneEvents`, `Resolve/ZoneEventForms`, `8.1.3.1.1`) — « a
Character is removed from the field [by your effect] », « a card is trashed from your hand by an effect », « a card is
removed from your or your opponent's Life cards » : l'état d'avant et d'après chaque pas qui déplace une carte se
comparent — une instruction (`ResolveEffects`, par le siège de l'effet), un coût (`Cost/CostApplier`, par l'effet qu'il
active), la réponse à un remplacement, l'étape des dégâts (un K.O. en combat, une carte de Vie prise, sans effet), la
réponse à un `[Déclenchement]` ; chaque carte partie est un événement, son sujet lu tel qu'il était dans sa zone.
« Removed from the field » est un K.O., un renvoi, une défausse (FAQ `qa_op02`) ; le Personnage défaussé pour un sixième
n'en est pas un (`3.7.6.1.1`, FAQ `qa_op16`) ; une carte jouée n'est pas défaussée (`4.7.1`). « … played from your
trash », « you play a Character … from your hand » : la zone que la carte quitte voyage avec son placement
(`Play/PlayedEvents#depuis`).

<a id="devient-epuise"></a>**« When this Character becomes rested »** (`Resolve/RestedEvents`, `8.1.3.1.1`,
[ADR 0344](../../../../../docs/adr/0344-la-fenetre-one-piece-devient-epuise-s-ouvre-ou-la-carte-passe-de-redressee-a-epuisee.md)) :
s'ouvre quand la carte de l'effet passe de redressée à épuisée sur le terrain — une carte qui arrive épuisée ne le
devient pas ([ADR 0350](../../../../../docs/adr/0350-une-carte-one-piece-qui-arrive-epuisee-ne-devient-pas-epuisee.md)). Quatre endroits : la déclaration d'attaque (`7.1.1.1`), avec l'`[En attaquant]` de l'attaquant et dans le
même groupe, que son joueur ordonne (`8.6.1.1`, ADR 0296, 0310) ; un `[Bloqueur]` activé (`10.1.4.1`), avec son
`[En bloquant]` ; un coût et une instruction qui épuisent, par la comparaison d'avant et d'après de `ZoneEvents`. La
cause se lit : aucune, ou l'effet d'un Personnage d'un côté (« by your opponent's Character's effect », la catégorie
imprimée de la carte de l'effet, `2.2`).

<a id="active-un-evenement"></a>**« When you activate an Event »** (`Resolve/EventActivations`, `8.1.3.1.1`) : s'ouvre quand
le joueur de la carte qui attend active un Événement de sa main — en phase Principale (`6.5.3.1`, `2.7.3`) ou en
`[Contre]` (`7.1.3.1.2`) — et ses effets rejoignent la file **après** l'effet de l'Événement, dans un groupe à eux : la
FAQ veut l'effet de l'Événement résolu d'abord (`qa_op11`), et les deux étant du même joueur, la file les résout dans
l'ordre d'ouverture. Un Événement joué par un effet est activé et l'ouvre de même, après son effet
(`Resolve/EventActivations#joue-par-un-effet`, [ADR 0349](../../../../../docs/adr/0349-un-evenement-one-piece-joue-par-un-effet-est-active.md)) ; un `[Déclenchement]` d'Événement n'est pas une
activation (FAQ `qa_op04`, `qa_op10`). « When your opponent activates an
Event » reste un manque nommé : les deux cartes l'impriment sous `[Your Turn]`, si bien que l'effet qui attend est celui
du joueur actif, que `8.6.1` résout d'abord — l'inverse de la FAQ. **« When your opponent activates [Blocker] »**
s'ouvre au blocage, avec l'`[En bloquant]` (`Battle/BattleEffects::whenBlocking()`).

<a id="degats-infliges"></a>**« When this Character's attack deals damage to your opponent's Life »**, « When you deal
damage to your opponent's Life » (`Resolve/DamageEvents`, `8.1.3.1.1`) : s'ouvre au dernier dégât d'un combat gagné qui
prend une carte de Vie (`7.1.4.1.1.2`), une fois même avec `[Double attaque]`, jamais pour une Vie qu'un effet déplace ;
ses effets se résolvent **avant** le `[Déclenchement]` de la carte de Vie prise, la demande `trigger` attendant sur le
combat (`State/Battle#verifiee`, FAQ `qa_op03`).

<a id="quand-un-personnage-est-joue"></a>

**« … when your opponent plays a Character … »** (`3.7.3`, `8.1.3.1.1`, `Play/PlayedEvents`) : une carte Personnage est
« jouée » quand elle est placée dans la zone de Personnage, si bien que l'événement se produit au seul endroit où une
carte est placée (`Play/Placement`), que l'action de jouer et le `play` d'un effet partagent ; il ouvre les fenêtres
`when` des cartes **en jeu** — Leader, Personnages et Lieu des deux sièges, la carte jouée à part — dont l'événement est
ce jeu. Se lisent : le sujet, le joueur adverse de la carte qui attend (« your opponent plays ») ou son propre joueur
(« you play » : la carte jouée n'ouvre jamais sa propre fenêtre, et les trois cartes qui l'impriment sont des Leaders),
ou la carte elle-même au passif avec la zone qu'elle quitte (« a Character is played from your trash ») ; l'objet, un Personnage, ses filtres jugés sur la carte
posée par [la seule lecture des filtres](#filtres) — « with a base cost of 8 or more » sur le coût **de base**
(`CurrentCost::base()`, `4.9.2`), jamais le coût courant ni le coût payé, et une carte jouée par un effet ne paie rien ;
la **cause** (`Cause.of`, « using a Character's effect ») : l'effet d'une carte dont la **catégorie imprimée** est celle
nommée (`2.2.2` ; `8.1.1` : un effet est un ordre induit par le texte d'une carte) — un Personnage sur le terrain, le
`[Déclenchement]` d'une carte Personnage tenue dans aucune zone (`10.1.5.3`), l'`[En cas de KO]` d'un Personnage dans la
Défausse (`10.2.17.2`) ; ni un Événement, ni un Leader, ni l'action de jouer depuis la main, qui n'a pas de cause. Un
effet qui joue une carte la place du côté de son joueur (`Resolve/PlayByEffect`) : la carte dont l'effet joue est celle
du joueur qui joue. **Deux événements liés par `or`** (`WindowEvents::operands()`) ouvrent la fenêtre l'un ou l'autre ;
tenus tous deux pour la même carte, elle s'ouvre **une fois** (`8.1.3.1` : un événement, une activation). Ces effets
rejoignent la file siège par siège, ceux du joueur actif résolus d'abord (`8.6.1`) — le `[Jouée]` de la carte jouée par
son joueur au tour actif avant la fenêtre adverse.

**Ce qui n'est pas un K.O.** (`10.2.1.3`) : un Personnage défaussé au sixième (`3.7.6.1`), renvoyé en main ou au deck,
défaussé par un coût ou par toute autre instruction ne passe pas par `KnockOut` et n'ouvre aucune de ces fenêtres.

**Un K.O. que quelque chose en jeu protège** se lit avant toute fenêtre, au même endroit pour le combat et pour l'effet :
interdit, il n'a pas lieu ; remplaçable, il attend la réponse du joueur du remplacement ; protégé par une forme que le
moteur ne lit pas, il a lieu, la protection est écrite sautée, et les fenêtres qu'il ouvre sont sautées avec elle
([Remplacer un K.O.](#remplacer-un-ko)).

<a id="play-par-effet"></a>

**Jouer une carte par un effet** (`Resolve/PlayForms` pour la forme, `Resolve/PlayByEffect` pour l'application) : la
carte désignée est placée **sans payer son coût**
([ADR 0252](../../../../../docs/adr/0252-une-carte-one-piece-jouee-par-un-effet-ne-paie-pas-son-cout.md)) — aucune DON!!
épuisée ni rendue, le tampon de paiement intact, aucun fait à elle : elle s'écrit avec l'activation de l'effet, et ce
n'est pas l'action de `6.5.3`. « With a cost of 2 or less » est un filtre, jamais un prix.

| forme | ce qui est désigné | règle |
|---|---|---|
| « Play this card » d'un `[Déclenchement]` | sa carte, tenue dans aucune zone | `10.1.5.3` |
| « Play this Character card from your trash » | la carte de l'effet, dans cette zone de son propriétaire | `10.2.17.1` |
| « … and add this card to your hand » d'un `[Déclenchement]`, « [On K.O.] You may add this Character card to your hand » | la carte de l'effet, là où elle est — aucune zone, la Défausse —, vers la main : elle ne va pas à la Défausse après son `[Déclenchement]` (`Resolve/ThisCardToHand#cette-carte`) | `10.1.5.3`, `10.2.17.1` |
| « Play up to 1 Character card with … from your hand / trash » | une carte de cette zone, par sa catégorie imprimée (`character_card`, `stage_card`, `event`) et [ses filtres](#filtres) ; une demande `target` au joueur de l'effet, « up to 1 » de 0 à 1 | `3.7.3`, `3.8.3`, `8.4.4` |
| « Play up to 1 card with … from your hand » | une carte de cette zone, **de toute catégorie** que ses filtres retiennent ; un Événement est activé ([plus bas](#evenement-joue-par-un-effet)) | ADR 0254, `2.7.3` |
| « Play up to 1 [King], [Queen], or [Jack] from your hand » | une carte de cette zone qui porte **l'un** des noms, de toute catégorie ; la zone est celle du `from` | `2.1.2` |
| « Play up to 1 [Smiley] from your deck, then shuffle your deck » | une carte du deck **entier** du joueur, par le sélecteur ; le mélange est l'instruction suivante (`Resolve/Shuffles#melanger`) | `3.2.4`, `8.4.4` |
| « Play up to 2 Character cards with … from your hand » | plusieurs cartes, posées **dans l'ordre de leur sélection** ; la limite de cinq se juge pour chacune à son tour (`PlayForms#plusieurs`, [ADR 0343](../../../../../docs/adr/0343-un-play-one-piece-de-plusieurs-cartes-pose-la-limite-de-cinq-au-milieu-de-l-instruction.md)) | `3.7.6.1`, ADR 0301 |
| « Play up to 1 red Character … with a cost of 1 from your hand » | « Character » d'une zone de cartes est une carte Personnage ; une valeur comptée (« a cost equal to or less than the number of DON!! cards on your field ») se juge avec la carte de l'effet (`PlayForms#hors-du-terrain`) | `2.2`, `1.3.6` |

La carte est **jouée** (`3.7.3`, `3.8.3`) par [la même écriture que l'action](#placer) : redressée, épuisée quand
l'instruction le dit (« … rested », `3.7.5`), avec son tour d'arrivée (`3.7.4`) ; ses `[Jouée]` s'ouvrent (`10.2.6.1`
dit « quand la carte est jouée », sans distinguer comment) et se résolvent après l'effet qui l'a jouée (`8.6.3`). À
cinq Personnages, le joueur qui a choisi de la jouer en défausse un d'abord (`3.7.6.1`, la demande `discard_character`) :
ce départ n'est pas un K.O. et aucun effet ne s'y applique (`3.7.6.1.1`) ; l'instruction reprend une fois la défausse
faite, sans relire son « si », avec les cartes qu'elle n'a pas encore posées. Une carte de la main va dans une zone ouverte, où les deux joueurs la voient (`11.2.1` ne
vise que d'une zone secrète à une autre) ; le fait `respond_to_effect` la nomme quand elle a été choisie. Une carte au
coût ou à la puissance « - » se lit 0 dans un filtre ([Le tiret](#le-tiret)).

<a id="evenement-joue-par-un-effet"></a>

**Un `play` de « card » désigne une carte de toute catégorie**
([ADR 0254](../../../../../docs/adr/0254-play-1-card-one-piece-designe-une-carte-de-toute-categorie.md)) : un sélecteur
`card` retient tout ce que son filtre retient, Événement compris ; un sélecteur qui nomme une catégorie
(`character_card`, `event`) ne retient qu'elle. **Un Événement ainsi joué est activé, pas placé** (`2.7.3`, `4.7.1`) :
il va de sa zone au-dessus de la Défausse sans payer son coût, aucun `[Jouée]` ne s'ouvre et la limite de cinq ne le
concerne pas ; `Play/PlayEffects::playedByEffect()` ouvre son effet dont la fenêtre est satisfaite alors, fenêtre
`played_by_effect` :

| effet de l'Événement | ce qui se passe | règle |
|---|---|---|
| `[Principale]` | résolu depuis la Défausse, hors de la phase Principale aussi — exécuté en entier ou sauté avec sa cause | `10.2.3.1.1` |
| `[Principale]` à coût sans « You may » | sauté, manque `moteur` nommé : rien ne dit qui le paie quand un effet joue la carte | `2.7.3`, `8.3.1` |
| `[Contre]`, hors d'une étape de Contre | non activé : sa fenêtre n'est pas satisfaite | `10.2.4.1` |
| `[Contre]`, pendant l'étape de Contre de son joueur | non activé : un effet qui joue une carte n'est pas un effet indiquant « activez [Contre] » | `10.2.4.1.2` |

Le `EffectCheck` de l'effet qui joue ne dépend pas de l'effet de la carte choisie, inconnue avant la désignation : il
est lu quand il se résout. Un Événement qu'aucune fenêtre ne satisfait va à la Défausse pour rien : c'est le choix de
son joueur.

**Ce qui reste un manque** : une autre zone que la main, la Défausse ou le deck du joueur ; une carte filtrée sans zone
(cause `ast`).

<a id="ou-vivent-les-sauts"></a>

**Où vivent les issues.** L'état ne porte que celles du dernier fait (`resolution.outcomes`, vidées avant chaque fait
par `AdvancingRules`) ; la partie jouée les recueille fait après fait (`Run/Tally`) dans sa trace, `skippedEffects` et
`counts.effects`. Un rejeu des mêmes faits réécrit les mêmes issues.

<a id="la-vie-par-un-effet"></a>

**La Vie par un effet** (`Resolve/LifeVerbForms`, `Resolve/LifeLooks`) : « trash up to 1 card from the top of your
opponent's Life cards » prend les cartes du dessus de cette Vie (`3.10.2`), par nombre, sur le dessus de la Défausse de
leur propriétaire, sans dégât ni `[Déclenchement]` (`10.1.5.1` ; une Vie vide ne donne rien, FAQ `qa_st-01-st-04`) ;
« add up to 1 card from your hand [or your trash] to the top [or bottom] of your Life cards [face-up] » pose la carte
choisie et filtrée au-dessus de sa Vie (ADR 0298), ou au-dessous si le joueur le dit, face cachée ou face visible
(`3.10.2.1`) — plus d'une carte reste un manque, leur ordre n'est pas imprimé ; « look at up to 1 card from the top of
your or your opponent's Life cards and place it at the top or bottom of the Life cards » laisse choisir la carte du
dessus de l'une des deux Vies, puis la remet au-dessus ou au-dessous de la même Vie, sa face inchangée (`3.10.3`) ;
« look at all of your Life cards and place them back in your Life area in any order » laisse le joueur ranger toute sa
Vie, une réponse vérifiée, chaque carte gardant sa face (`Resolve/LifeLooks#toute-la-vie`).

<a id="defausser"></a>

**Défausser** : « trash up to 1 of your opponent's Characters … » sans zone fait quitter le terrain à un Personnage ou
un Lieu pour la Défausse de son propriétaire — le mouvement d'un renvoi (ADR 0331), une protection de `leave` lue, et
**pas** un K.O. (`10.2.1.3`) ; « K.O. up to 1 of your opponent's Stages » est ce même mouvement ([ADR 0346](../../../../../docs/adr/0346-le-ko-one-piece-d-un-lieu-est-un-placement-a-la-defausse.md)) ; « trash 1 card from your opponent's hand » laisse le joueur de l'effet choisir face cachée
(FAQ `qa_op03`, `qa_op17`) ; une défausse de sa main se filtre (`CardFilters`).

## Remplacer, interdire, invalider

<a id="remplacer-interdire-invalider"></a>

Ce qu'un effet en jeu fait à un **autre** : il le remplace (`8.1.3.4`), il interdit ce qu'il ferait (`1.3.3`), il
l'invalide (`8.2`). Chacun se lit sur sa cible et sa cause ; une forme que le moteur ne lit pas reste un manque
d'`Interference`, jamais une supposition.

<a id="remplacer-un-ko"></a>

**Ce qui protège d'un K.O.** (`Resolve/KoGuards`, `Resolve/KnockOut`) — une interdiction (« cannot be K.O.'d », « cannot
be removed from the field », le prédicat `cannot` sur `ko` ou `leave` d'un permanent) ou un remplacement (« If … would be
K.O.'d / removed from the field, … instead », `replaces` sur `ko` ou `leave`) d'une carte du terrain des deux sièges. Se
lisent, sur le Personnage encore sur le terrain : la **cible** (`this`, `your`, `opponents` relatifs à la carte qui
l'imprime, ou aucun propriétaire ; ses **filtres**, jugés sur le Personnage par `Resolve/CardFilters`, `other_than` sans
valeur contre la carte qui l'imprime) ; la **cause** (aucune — tout K.O., d'un combat ou d'un effet, `10.2.1.3` — ;
`battle`, et son **auteur** quand elle en nomme un, « K.O.'d in battle by <Slash> attribute cards / by Leaders » :
l'attaquant du combat, `7.1.4.1.2` ; `card_effect` d'un siège — « by your opponent's effects » ne vaut jamais en
combat ; `player`, « by your opponent » : ses effets **et** le combat,
[ADR 0273](../../../../../docs/adr/0273-removed-from-the-field-by-your-opponent-one-piece-couvre-les-effets-et-le-combat.md)) ; les
**restrictions** de l'effet (`Cost/Restrictions`) et sa **condition** (`Resolve/Conditions`) ; la **limite** « Once per
turn, this Character cannot be K.O.'d … », appliquée d'office et consommée par le premier K.O. qu'elle interdit
([ADR 0272](../../../../../docs/adr/0272-la-protection-une-fois-par-tour-one-piece-s-applique-d-office.md), `Cost/OncePerTurn`). Un
remplacement appliqué retient son `[Une fois par tour]`. Puis, dans cet ordre :

| ce qui protège | règle | ce que le moteur fait |
|---|---|---|
| une interdiction | `1.3.3`, `1.3.2` | le K.O. n'a pas lieu : la carte reste où elle est, dans son état, aucune fenêtre ne s'ouvre ; l'interdiction est écrite exécutée (fenêtre `permanent`). La carte protégée **se désigne** comme une autre : rien n'interdit de la choisir, c'est le K.O. qui ne se réalise pas, et l'effet qui la désigne s'exécute |
| un remplacement réalisable | `8.1.3.4`, `8.1.3.4.1`, `8.1.3.4.2`, `8.1.3.4.5` | une demande `choice` au joueur du remplacement — ceux du joueur actif d'abord, puis l'autre —, le K.O. en attente dans l'état (`State/PendingKnockOut`, `EffectResolution::$knockOut`) ; « Appliquer ce remplacement » (`apply_replacement:{carte},{DON!!…}=n`) une fois par manière de l'appliquer, « Ne pas appliquer ce remplacement » quand il dit « you may » |
| appliqué | `8.1.3.4`, `8.1.3.4.3`, `8.1.3.4.7` | son action est faite (`Resolve/KoReplacements`), le K.O. n'a pas lieu : ni `[En cas de KO]`, ni « when … is K.O.'d », la carte reste dans son état ; le remplacement est écrit exécuté (fenêtre `replacement`) |
| refusé | `8.1.3.4.1` | écrit non activé ; l'autre siège est demandé s'il a le sien, sinon le K.O. a lieu |
| une forme non lue, ou une action de remplacement que le moteur n'applique pas | — | le K.O. a lieu (un combat ne se saute pas ; l'effet qui met K.O. a été sauté avant, par `Interference`), la protection est écrite **sautée** avec son manque, et les fenêtres que ce K.O. ouvre sont sautées avec elle |

**L'action « place N cards from your trash at the bottom of your deck in any order »** se fait en demandes
successives, le K.O. en attente pendant tout ce temps (`PendingKnockOut::$applying`, `$chosen`) : appliquer le
remplacement est **une** réponse (`apply_replacement:{carte}=n`) ; puis chaque carte, une demande `target` par carte,
« Choisir cette cible » pour chaque carte de sa Défausse pas encore choisie (`8.4.4`, `exactly_n` ; aucune demande
quand la Défausse ne laisse pas de choix) ; puis leur ordre, une [réponse vérifiée](#reponse-verifiee) (`3.1.7`, `Pick::inOrder()`) ;
les cartes vont au dessous du deck, la dernière désignée la carte du dessous, et le remplacement est écrit exécuté
(`Resolve/KoReplacements`, `Resolve/ReplacementAnswer`, `Resolve/ReplacementTargetSource`). Moins de N cartes dans la
Défausse : il ne peut pas être réalisé en entier et n'est pas offert (`8.1.3.4.5`).

**Les actions de remplacement appliquées** (`Resolve/KoReplacements`, `Resolve/ReplacementActions`) : « trash this
Character / this Stage » (une défausse, pas un K.O.) ; « rest this Character » (redressé, rien ne l'interdisant) ; « trash
N card(s) [Event, Character card with …] from your hand » (une catégorie imprimée et ses filtres, une réponse par jeu de N
cartes) ; « add 1 card from the top of your Life cards to your hand », « trash 1 card from the top (or bottom) of your
Life cards » (`3.10.2`, sans dégât) ; « give this Character / your Leader −2000 power during this turn » (un effet en
cours `this_turn`) ; « rest N of your cards / Characters / DON!! cards » (ses cartes **redressées** — Leader, Personnage,
Lieu et DON!! pour « cards », FAQ `qa_op14_eb04`, la carte menacée comprise, FAQ `qa_op16` — une réponse par jeu de N) ; « rest up to 1 of your
Characters … » (une réponse par jeu de N ou moins, aucun compris : offert même sans carte à désigner, appliqué sans rien
désigner il remplace le K.O. et consomme son `[Une fois par tour]`, `Resolve/ReplacementActions#jusqu-a`, [ADR 0347](../../../../../docs/adr/0347-un-remplacement-one-piece-dont-l-action-est-up-to-1-peut-n-en-designer-aucun.md)) ;
« rest 1 of your opponent's Characters » (un Personnage adverse redressé, FAQ `qa_op07`) ; « trash 1 Event or Stage card
from your hand » (l'une de ses catégories) ; « return this Character to the owner's hand » (la carte qui l'imprime, un
renvoi, pas un K.O.) ; « turn 1 card from the top of
your Life cards face-up » (la carte du dessus, face cachée, FAQ `qa_op13`) ; « place 1 of your Characters [other than X] at
the bottom of the owner's deck » (la carte menacée comprise) ; « return N DON!! card(s) from your field to your DON!! deck » — le joueur
choisit **par origine** (zone de Coût redressée ou épuisée, ou la carte qui la porte), la même offre qu'un `DON!! −X`
(`Cost/ReturnChoices`) — et « K.O. this Character », un K.O. par l'effet de son propre joueur (`8.1.3.4.7`), qui passe par
`KnockOut` et ouvre son `[En cas de KO]`. Impossible (pas assez de DON!! sur le terrain, la carte n'est plus dans sa zone
ou ne peut pas être mise K.O.), le remplacement n'est pas offert (`8.1.3.4.5`). Les Personnages qu'une même instruction
met K.O. ensuite (« up to 2 ») attendent avec le premier (`PendingKnockOut::$then`). <a id="une-fois-pour-tous"></a>**Ils
quittent le terrain en même temps** : un remplacement appliqué une fois garde chacun d'eux qu'il pouvait remplacer, sans
autre demande (`Resolve/ReplacementAnswer#une-fois-pour-tous`, [ADR 0338](../../../../../docs/adr/0338-un-remplacement-one-piece-applique-une-fois-garde-tous-les-personnages-qui-quittent-ensemble.md), FAQ `qa_op17` : « rest 1 of your cards, and neither
Character leaves the field » ; `faq_op15-eb04`), ce qu'il pouvait remplacer lu avant que son action soit faite. Refusé
pour le premier, il est encore demandé pour le suivant ([ADR 0345](../../../../../docs/adr/0345-un-remplacement-one-piece-refuse-pour-un-personnage-est-encore-demande-pour-le-suivant.md)). La carte qui imprime le remplacement peut être l'une de celles
que son action désigne (« rest 2 of your cards », elle comprise) : la réponse la nomme une fois
(`KoReplacements::named()`). Un siège CPU reçoit la demande comme
toute autre et choisit dans l'offre : la mécanique n'applique jamais un remplacement facultatif à sa place.

**À quels gestes c'est branché** : à `KnockOut`, seul endroit où un Personnage quitte le terrain par un combat ou par un
effet adverse — un K.O., ou un **renvoi** (`return`, `place` au deck, `KnockOut::leaving()`,
[ADR 0331](../../../../../docs/adr/0331-une-protection-de-leave-one-piece-s-applique-au-renvoi-comme-au-ko.md)), que seules les
protections de `leave` concernent : interdit, il n'a pas lieu ; remplaçable, la demande est posée, le renvoi en attente
(`PendingKnockOut::$to`, sa destination) ; sinon la carte va à sa destination, sans fenêtre de K.O. Les autres départs du terrain du Draft n'y passent pas : un coût (`Cost/CostApplier`, un effet de son
propre joueur), la défausse au sixième Personnage (`3.7.6.1.1` : aucun effet ne s'applique à ce traitement des règles),
le Lieu remplacé par un Lieu joué ; une interdiction ou un remplacement de `leave` sans cause les concernerait, et se
lirait là.

<a id="remplacer-un-degat"></a>

**Remplacer un dégât** (`Battle/DamageReplacements`, `8.1.3.4`, `4.6`) — « If you would take damage, you may trash this
Character instead » (`replacedPredicate: takes_damage`, schéma 1.7). Lu : l'événement `would` `takes_damage` dont le
sujet est `self_player` seul — le joueur de la carte, donc seul le dégât à **son** Leader —, sans condition ni coût,
l'action « trash this Character », la carte en zone de Personnage et ses restrictions tenant (`Cost/Restrictions`). Dans
l'étape de Dégâts, avant le premier dégât du combat, une demande `choice` au joueur qui le subirait, le combat marqué
`Battle::$replacement` `asked` ; « Appliquer ce remplacement » (`apply_replacement:{carte}=n`) par carte, « Ne pas
appliquer ce remplacement » quand chacune dit « you may ». **Appliqué** : écrit exécuté (fenêtre `replacement`), le
Personnage va à la Défausse de son propriétaire — une défausse, pas un K.O. (`10.2.1.3`) —, ses DON!! reviennent
épuisées (`6.5.5.4`), et le dégât n'a pas lieu : aucune carte de Vie prise, aucun `[Déclenchement]`, aucune défaite sans
Vie (`9.2.1.1` lit un dégât subi). **Refusé** : écrit non activé (`8.1.3.4.1`), le dégât a lieu. Le combat est alors
`settled` : le dégât ne se redemande pas. **Un dégât de 2** (`[Double attaque]`) est **un** dégât de valeur 2
([ADR 0260](../../../../../docs/adr/0260-un-degat-de-double-attack-one-piece-est-un-seul-degat-de-deux-remplace-en-entier.md)) :
le remplacement est demandé une fois, avant lui, et le remplace en entier — appliqué, aucune carte de Vie n'est prise ;
refusé, les deux s'appliquent une carte de Vie après l'autre (`4.6.2.2`), chacune avec son `[Déclenchement]`, et un
Leader resté sans Vie entre les deux subit le second sans Vie (`9.2.1.1`). Une forme non lue est écrite sautée, le
dégât a lieu. Aucun dégât par effet n'est exécuté : `Interference` saute un effet qui en
infligerait en présence d'un tel remplacement.

<a id="interdire"></a>

**Interdire** (`Resolve/Prohibitions`, `1.3.3`) — « up to 1 of your opponent's active Characters cannot attack during
this turn » : une instruction `attack` n'est jamais une attaque, c'est une **condition posée sur l'attaque de la règle**
(`7.1`). Son `actor` se désigne comme une cible du terrain (`Resolve/FieldTargets`, par le joueur de l'effet) ;
l'instruction produit un effet en cours `cannot` sur ces cartes, que `Battle/AttackRights::attackers()` lit à la
déclaration (`7.1.1.1`) : une attaque déjà déclarée continue. Formes lues : prédicat `cannot`, verbe `attack`, un acteur,
aucune `circumstance`, aucun `unless`, aucun `also`, une durée écrite. Une permission (`can`, `also`) n'est pas écrite.
<a id="interdire-une-cible"></a>**Restreinte à une cible** — « this Leader cannot attack your opponent's Characters with a
base cost of 7 or less during this turn » : la `target` de l'instruction dit ce qui ne peut pas être attaqué (un côté,
`opponents` ou aucun ; une catégorie, `leader`, `character` ou les deux ; des filtres que lit `Resolve/CardFilters`, sans
quantité). L'effet en cours se nomme alors `attack_target` : la carte peut encore déclarer une attaque, et au choix de la
cible (`7.1.1.2`) `Battle/AttackBans` relit la `target` dans l'artefact de la carte qui l'a imprimée et retire ce qu'elle
désigne des cibles de cet attaquant (`Battle/AttackRights::targets()`) ; sans cible restante, il ne déclare rien
(`1.3.2`). Un acteur qui est un joueur (« you cannot attack a Leader ») reste un manque.
**« … cannot be rested until … »** (prédicat `cannot`, `state: rested`, les cartes que sa **cible** désigne) immobilise la
carte ([ADR 0261](../../../../../docs/adr/0261-une-carte-one-piece-qui-ne-peut-pas-etre-epuisee-ne-peut-ni-attaquer-ni-bloquer.md),
`1.3.3`) : un effet en cours `cannot` de verbe `rest`, que lisent la déclaration d'attaque (`Battle/AttackRights`,
`7.1.1.1`), le choix d'un bloqueur (`Battle/DefenderChoices`, `10.1.4.1`), le règlement d'un coût « rest this Character »
(`Cost/CostPlan` : impayable, `8.3.1.3`) et le verbe `rest` d'un effet (l'épuisement n'a pas lieu, le reste de l'effet
s'applique). L'effet ne l'épuise pas : elle garde son état, et sa phase de Recharge la redresse comme toute autre
(`6.2.4`) — c'est devenir épuisée qui est interdit.
<a id="ne-peut-pas-etre-mise-ko"></a>**« … cannot be K.O.'d [in battle | by your opponent's effects] until … »**, posé par un effet résolu
(`Resolve/KoProhibitions`, `1.3.3`, `10.2.1.3`) : un effet en cours `cannot` nommé `ko` et sa cause, sur les cartes que sa
cible désigne **à la résolution** (FAQ `qa_op04`, `qa_op08`, `qa_op10`) ; `Resolve/KnockOut` le lit avant toute
protection en jeu, et un renvoi n'est pas un K.O.
<a id="ne-se-redresse-pas"></a>**« … will not become active in your opponent's next Refresh Phase »** (prédicat `will_not`,
`state: active`, les cartes que sa cible désigne, [ADR 0330](../../../../../docs/adr/0330-will-not-become-active-one-piece-tombe-a-la-premiere-phase-de-recharge-du-proprietaire.md)) :
un effet en cours `cannot` de verbe `set_active`, d'une durée `next_refresh_phase` qui n'est pas une durée du
dictionnaire ; la première phase de Recharge du propriétaire de ces cartes qui vient ne les redresse pas
(`Turn/RefreshPhase`, `6.2.4`) et l'effet prend fin sur elles là. Une DON!! désignée, une phase des deux côtés ou
`up_to_total_n` restent des manques nommés.
<a id="ne-peut-pas-bloquer"></a>**« Your opponent cannot activate [Blocker] during this battle »** (`Resolve/BlockProhibitions`, `1.3.3`,
`10.1.4.1` — prédicat `cannot`, verbe `activate`, le mot-clef `[Bloqueur]`) : sur le **joueur** quand rien d'autre n'est
nommé (un effet en cours `cannot` de verbe `block` sur ce joueur, `ActiveEffect::$player` : aucune de ses cartes, un
Personnage joué ensuite compris) ; sur les Personnages adverses que la cible (« a [Blocker] Character that has 2000 or
less power », « up to 1 … », « the [Blocker] of any Character with a cost of 5 or less ») ou l'acteur (« All of your
opponent's Characters with 2000 power or less cannot activate [Blocker] ») désigne sur le terrain — tous, ou ceux que le
joueur de l'effet choisit —, fixés à la résolution (ADR 0297). `Battle/DefenderChoices::blockers()` ne les offre pas. Une
condition sur une attaque à venir (« if that Leader attacks during this turn ») reste un manque.

<a id="interdiction-au-joueur"></a>**« Then, you cannot play Character cards during this turn »**, **« you cannot add
Life cards to your hand using your own effects during this turn »** (`Resolve/PlayerProhibitions`, `1.3.3` — prédicat
`cannot`, l'acteur `self_player`) : une interdiction ne déplace rien et n'a pas d'origine à lire ; un effet en cours
`cannot` sur le **joueur** de l'effet (`play_character`, `add_life`), pour sa durée. Aucun Personnage de sa main n'est
offert ni accepté, aucun n'est joué par un effet (FAQ `qa_op14_eb04`) ; aucun de ses effets n'ajoute une carte de sa Vie
à sa main — une instruction, un coût, qui ne peut donc pas être payé (FAQ `qa_op02`), l'action d'un remplacement ; le
dégât n'est pas un effet. Une interdiction filtrée (« Character cards with a base cost of 7 or more ») reste un manque
nommé, de cause moteur.

**Un remplacement qui s'invalide lui-même** — « If there is a [Monkey.D.Luffy] Character, this effect is negated » en
dernière instruction (`Resolve/SelfNegations#cet-effet-est-invalide`) : tant que la condition tient, le remplacement
est invalide et n'est pas offert (`8.2.1.1`) ; son action est l'instruction d'avant.

<a id="invalider"></a>

**Invalider** (`Resolve/Negations`, `8.2.1.1`) — « Your [On Play] effects are negated » (un permanent en jeu), « Your
opponent's [On Play] effects are negated until … » (produit par un effet résolu : un effet en cours `negate` sur un
joueur). Forme lue : le verbe `negate`, le prédicat `is`, la catégorie `effect`, `your` ou `opponents`, une seule fenêtre
(`has_keyword`). **L'effet d'une carte désignée** — « negate the effect of up to 1 of your opponent's Characters …
during this turn » (`target.of`, un sélecteur du terrain choisi par le joueur de l'effet, une durée écrite) — est un
effet en cours `negate` sur les cartes choisies, de nom `all` (toutes ses fenêtres, `8.2.1.1` « totalement »), qui tombe
avec la carte quand elle quitte le terrain (`3.1.6`). Il se lit en un seul endroit, `Cost/Restrictions::failed()`, la
lecture que demandent tous les lecteurs d'un effet d'une carte en jeu : ses effets automatiques ne sont pas activés, son
`[Activation : Principale]` n'est pas offerte, ses permanents et ses mots-clefs portés (`[Bloqueur]`) sont éteints, ses
protections d'un K.O. ne valent pas et son `[En cas de KO]`, lu sur le terrain avant le départ, n'est pas activé. Ce que
d'autres cartes lui donnent reste (`8.2.4`). Une durée imprimée une seule fois après « … and … », que l'artefact ne
porte que sur la dernière instruction, laisse l'invalidation sans durée : un manque `ast`. **Un effet invalidé n'est pas activé, par la règle** : `Interference::negated()` le dit, l'exécuteur
écrit l'issue « non activé » avec `8.2.1.1` (jamais un saut), et une `[Activation : Principale]` invalidée n'est pas
offerte (son coût ne peut pas être réglé). Un effet déjà activé et résolu reste ce qu'il est (`8.2.3`).

<a id="ce-qui-reste-saute"></a>

**Ce qu'`Interference` saute encore par prudence** : un effet en jeu dont l'AST n'a pas lu la catégorie, un permanent ou
un remplacement non lus (cause `ast` : supposer qu'un effet non lu ne change rien serait une approximation silencieuse) ;
une invalidation, une interdiction d'un autre verbe que `ko` / `leave`, ou un remplacement d'un autre événement, dans une
forme que le moteur ne lit pas ; un remplacement d'un dégât, en présence d'un effet qui inflige un dégât ; une protection
d'un K.O. ou d'un départ du terrain illisible ou dont l'action n'est pas appliquée, quand sa cause peut concerner le
siège de l'effet qui met K.O. ou qui renvoie (cause `moteur`).

## Les coûts d'effet et l'activation

<a id="couts-d-effet"></a>

`8.3` et `6.5.4`, sous `Game/Cost/`. **Le fait enregistré est l'activation avec son coût**
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
un coût se paie en entier avant l'effet, et ce qui précède son paiement n'écrit rien.

<a id="lire-un-cout"></a>

**Lire un coût** (`CostReading`, `CostPart`) : les actions de `Effect.cost`, dans l'ordre imprimé (`8.3.1.1`), dans dix
formes — épuiser des DON!! (le symbole ① ou « rest N of your DON!! cards », `8.3.1.5`), `DON!! −X` (`8.3.1.6`,
`10.2.10.1`), épuiser cette carte, défausser cette carte, défausser N cartes de sa main (`10.2.14.1`), révéler N cartes
de sa main (`11.2.2`), renvoyer N de ses Personnages dans la main de leur propriétaire ou sur le dessus ou le dessous de
son deck (`3.1.6`), défausser N cartes du dessus de son deck, ajouter à sa main la carte du dessus de sa Vie — ou celle du
dessus ou du dessous, au choix, pour « from the top or bottom of your Life cards » —, sans dégât donc sans
`[Déclenchement]` (`3.10.2`, `Cost/CostPart#la-vie`), retourner face visible ou face cachée les N cartes du dessus de sa
Vie (ou celle du dessus ou du dessous, ou l'une de ses cartes de Vie face visible) : une carte déjà sur la face que le
coût lui donne ne se retourne pas, le coût n'est pas payable (`8.3.1.3`, FAQ `qa_eb01`, `qa_op08`, `qa_eb05`,
`qa_st-36`), et une carte face visible reste à sa place, dans une zone ouverte par exception (`3.10.2.1`,
`Cost/CostPart#la-vie-retournee`), défausser les N cartes du dessus de sa Vie (ou celle du dessus ou du dessous), sans
dégât (`3.10.2`, `Cost/CostPart#la-vie-defaussee`).

<a id="ses-cartes-comme-cout"></a>

**Ses propres cartes du terrain ou de la Défausse comme coût** (`Cost/FieldCosts`) : épuiser N de ses cartes —
« 1 of your cards » nomme son Leader, ses Personnages, son Lieu et ses DON!! **actifs** (FAQ `qa_op14_eb04`), « your
Leader », « 1 of your {Dressrosa} type Leader or Stage cards » ses cartes de ces catégories et de ces filtres (`4.4.1`) ;
défausser N de ses Personnages ; placer N de ses Personnages ou son Lieu au-dessous de son deck, ou N cartes de sa
Défausse filtrées (« place 3 cards from your trash at the bottom of your deck in any order », dans l'ordre de la
sélection, `3.1.7`, ADR 0302) ; renvoyer cette carte dans la main de son propriétaire ou la placer au-dessous du deck
(`3.1.6`) ; donner l'une de ses DON!! actives à son Leader ou à l'un de ses Personnages que le destinataire désigne
(`6.5.5.1`) ; donner à son Leader actif le modificateur imprimé pour la durée imprimée. Un Personnage choisi sans
propriétaire imprimé est le sien quand il part pour **son** deck ; « place 1 Stage with a cost of 1 at the bottom of the
owner's deck » prend un Lieu de l'un ou l'autre joueur (FAQ `qa_op06`, `Cost/FieldCosts#l-un-ou-l-autre`). « K.O. 1 of
your Stages » est un placement à la Défausse (ADR 0346, `Cost/FieldCosts#ko-d-un-lieu`) ; « K.O. 1 of your {…} type
Characters » est un K.O. (`10.2.1.2`) payé par `Resolve/KnockOut`, dont l'`[En cas de KO]` attend **après** l'effet que
le coût active (FAQ `qa_op14_eb04`, `Cost/CostApplier#apres`), une protection du K.O. en jeu faisant sauter l'effet,
nommé (`Cost/FieldCosts#mettre-ko`). « Return N of your active DON!! cards to your DON!! deck » renvoie N DON!!
redressées de la zone de Coût, interchangeables (`Cost/CostPart#don-redressees`) ; « 1 or more » est un manque nommé.
« Other than this Character » se juge contre la carte de l'effet que le coût active (`8.4.4.3`). <a id="placer-de-la-main"></a>**Placer des cartes de sa main** au-dessous (ou
une au-dessus) de son deck — « You may place 1 card from your hand at the bottom of your deck » — se paie des cartes
choisies, dans l'ordre de leur sélection (`Cost/CostReading#placer-de-la-main`) ; « place this card and 1 card from
your hand at the bottom of your deck in any order » est une seule réponse vérifiée qui nomme la carte elle-même, requise,
et la carte de la main, dans l'ordre que le joueur donne, la dernière la carte du dessous
(`Cost/CostReading#avec-cette-carte`, [ADR 0348](../../../../../docs/adr/0348-in-any-order-dans-un-cout-one-piece-laisse-le-joueur-ordonner-toutes-les-cartes-placees.md)). Les cartes de la main et les Personnages se choisissent
par la catégorie imprimée et les filtres du sélecteur, par [la lecture des filtres](#filtres) ; un coût en choisit au
plus une fois. Toute autre forme, tout filtre que cette lecture ne juge pas, est un manque `moteur` « coût : … » au
grain de la forme (« renvoyer au deck » sans position est un manque de l'AST), et l'effet est sauté **avant** qu'un coût
soit réglé : on ne paie jamais un coût pour un effet que le moteur ne saurait pas appliquer.

<a id="reveler"></a>

**Révéler par un coût** ne change pas l'état : la carte reste dans la main et repasse « non révélée » une fois le coût
réglé (`11.2.2`). L'adversaire l'a vue : le paiement la nomme (`payment.cards`), et c'est ce que la projection par siège
(E6) montrera ; rien d'autre n'en est gardé. **Renvoyer un Personnage** passe par `Move/MoveCard::inGame()` : ses DON!!
reviennent épuisées (`6.5.5.4`), ses effets en cours tombent (`3.1.6`) ; la carte de l'effet peut se renvoyer elle-même,
et l'effet se résout quand même.

<a id="qui-decide"></a>

**Qui décide de payer.** Le coût d'un `[Activation : Principale]` se paie en activant (`6.5.4.1` : le joueur « peut »
activer) — l'activation est la décision. Tout autre coût se règle quand l'effet se résout, sous deux formes, par la même
demande : avant la première instruction, une demande `choice` au joueur de l'effet, « Appliquer cet effet » (payer) ou
« Ne pas activer cet effet » (refuser : l'effet n'est pas activé, `8.3.1.4`) —

- un coût marqué `optional` (« You may », `8.3.1.4`), ou dont **une action** l'est (« ① You may rest this Character: »,
  « DON!! −1, You may rest this Character: ») : `8.3.1.4` rend le coût entier facultatif (`Cost/CostReading::optional()`),
  et l'activation d'un `[Activation : Principale]` le paie ;
- <a id="action-facultative"></a>le coût d'un **effet automatique** fait des seuls symboles de DON!! — `DON!! −X`
  ([ADR 0251](../../../../../docs/adr/0251-l-effet-automatique-one-piece-a-cout-don-x-est-facultatif-son-cout-ne-l-est-pas.md))
  et le symbole ① ([ADR 0294](../../../../../docs/adr/0294-le-symbole-de-don-one-piece-devant-un-effet-automatique-est-un-cout-facultatif.md)),
  quel que soit le nombre qu'il imprime : c'est l'**action** qui est facultative, pas le coût
  (`Cost/CostReading::optionalAction()`) ; faite, elle règle le coût en entier — les DON!! épuisées, ou renvoyées par
  l'offre par origine ([plus bas](#payer-en-une-reponse)) —, puis l'effet se résout. Un effet à deux fenêtres
  (`[En attaquant]` et `[Lors d'une attaque adverse]`) est demandé à chacune, à son tour comme au tour adverse ;
- l'effet d'une **fenêtre déclarée** « This effect can be activated when … »
  ([ADR 0257](../../../../../docs/adr/0257-un-effet-one-piece-qui-peut-etre-active-quand-est-une-action-facultative.md),
  `Resolve/WindowEvents::declared()`, qui lit la marque `declared` de la fenêtre, schéma 1.8) : une action facultative qui ne coûte rien, par la même demande ; refusée, l'effet n'est pas activé
  (`8.1.2`) et son `[Une fois par tour]` n'est pas retenu, la demande revient à l'événement suivant du tour.

Un coût qu'on ne peut pas payer en entier n'est pas demandé, l'effet n'est pas activé (`8.3.1.3`). **L'exécuteur vérifie
l'effet entier avant la demande** ([En entier ou pas du tout](#en-entier-ou-pas-du-tout)) : un effet sauté pour une autre cause l'est
avec cette cause, et ne demande rien. **Un coût sans « You may » hors d'une activation, sous une autre forme** (« rest N
of your DON!! cards » écrit en toutes lettres, une carte à défausser…), **est un manque** `moteur`, « coût obligatoire
hors d'une activation » : aucune carte des listes n'en imprime.

<a id="payer-un-cout"></a>

**Payer** (`CostGestures`, `CostTargetSource`, `CostApplier`) passe par la boucle du tampon, sans la doubler : la
décision de payer construit le fait qu'elle signifie (`activate_effect`, ou `respond_to_effect` « apply ») avec les
identités que le coût fixe (« cette carte ») ; un coût qui ne choisit rien et ne paie aucune DON!! s'enregistre aussitôt.
Sinon le tampon s'ouvre pour ce fait : d'abord les cartes à choisir — une demande `target` servie par le tampon
(« Choisir cette cible » par choix possible, « Ne rien choisir » qui renonce), sauf si un seul choix est possible —,
puis les DON!! à épuiser et à renvoyer — la demande `pay`. Le paiement effectué, **un** fait s'écrit, `payment.cards`
portant les cartes dans l'ordre du coût, `payment.rest` le nombre de DON!! épuisées, `payment.return` l'origine de
chaque DON!! renvoyée. `CostApplier` applique chaque action dans l'ordre imprimé ; une DON!! donnée renvoyée retire sa
puissance à la carte qui la portait, à la lecture suivante (`Battle/CurrentPower`).

<a id="payer-en-une-reponse"></a>

**Un CPU paie en une réponse.** Pour un `DON!! −X`, le choix des DON!! renvoyées change la partie et revient au joueur
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
`pay_cost` est offert une fois par **répartition** des DON!! encore dues sur leurs origines (`ReturnChoices`) — deux
DON!! d'une même origine sont interchangeables, deux d'origines différentes ne le sont pas —, une répartition qui
laisserait moins de DON!! redressées que l'épuisement encore dû n'est pas offerte. Une politique CPU choisit parmi elles
comme elle choisit toute chose, sans jamais recevoir `return_don`.

<a id="activer"></a>

**`[Activation : Principale]`** (`ActivatedEffects`, `ActivateEffectSource`, `ActivationApplier`, `6.5.4.1`,
`8.1.3.2`) : une source de `main`, « Activer cet effet » (`activate_effect:{carte}=n`, `n` le numéro de l'effet dans le
texte) pour chaque effet d'une carte du joueur actif en jeu — Leader, Personnage, Lieu — que le moteur sait exécuter en
entier, dont les conditions tiennent et dont le coût peut être payé en entier ; un « si » de tête faux ne le retire pas
de l'offre ([plus bas](#si-de-tete)). Un effet que le moteur sauterait n'est pas
offert : il ne serait qu'un fait qui ne change rien, offert de nouveau aussitôt ; **il n'est pas invisible pour autant** :
`UnofferedActivations` le nomme, pour un siège, avec la cause et ce qui manque, et la trace le recopie
(`counts.unofferedActivations`). Une condition qui ne tient pas ou un coût impayable n'y figurent pas : c'est la règle
qui refuse, pas le moteur. Le fait `activate_effect` paie le coût,
retient l'effet s'il est `[Une fois par tour]`, et met l'effet dans la file, fenêtre `activate_main` ; il se résout même
si son coût a défaussé sa carte.

<a id="principale-evenement"></a>

**Le `[Principale]` d'un Événement** (`2.7.3`) : révélé, payé, posé sur la Défausse « pour l'activer », son effet entre
dans la file, fenêtre `main`, résolu depuis la Défausse. Un Événement dont le « si » de tête de ce `[Principale]` est
faux est offert, dit `idle` ([Le « si » de tête](#si-de-tete)). **Un coût que ce `[Principale]` imprime sans « You may »**
(`DON!! −2:`, `8.3.1.6`) **est dû avec la carte** ([ADR 0255](../../../../../docs/adr/0255-jouer-un-evenement-one-piece-engage-le-cout-de-l-effet-joue-main-ou-counter.md),
`Play/EventMainCost`) : jouer l'Événement est l'action, sans seconde demande ; il n'est offert que si le coût de la
carte puis celui de l'effet se paient en entier (`8.3.1.3`), sur l'état où l'Événement est déjà dans la Défausse
(`2.7.3`, puis `8.3.1`), et le paiement — DON!! épuisées, DON!! renvoyées par l'offre par origine, cartes choisies —
est celui du fait `play_card`, un seul ([Payer](#payer-un-cout)). Joué en Contre, il ne doit que le coût de son
`[Contre]` ([L'étape de Contre](#contre)). Un `[Principale]` que le moteur sauterait ne doit rien : l'Événement reste
offert pour son seul coût, joué pour rien, et la mesure le compte par carte. Un coût « You may » de ce `[Principale]` se
règle à la résolution comme celui d'un `[Jouée]`. **Un `[Déclenchement]` à coût** de même : révélé et activé, sa carte dans aucune zone, la demande du
coût vient avant sa première instruction ; refusé, l'effet n'est pas activé, et la carte va quand même à la Défausse
(`10.1.5.3`, `Resolve/TriggerAftermath`).

<a id="conditions-de-l-effet"></a>

<a id="si-de-tete"></a>

**Un effet dont le « si » de tête est faux peut être activé : son coût se paie, rien ne se passe**
([ADR 0309](../../../../../docs/adr/0309-un-effet-one-piece-dont-le-si-est-faux-peut-etre-active-son-cout-se-paie-pour-rien.md),
qui suit la FAQ officielle). Un effet que le joueur active — une `[Activation : Principale]`, un Événement joué pour son
`[Principale]` ou en Contre pour son `[Contre]`, un `[Déclenchement]` — est offert ; activé, son coût est payé, son
`[Une fois par tour]` retenu (`10.2.13.1`), et son « si », lu quand sa clause arrive (`4.10.1`), n'applique rien. Un
effet automatique est activé (`8.1.3.1`), son coût facultatif demandé : le joueur peut le payer pour rien. **De tête** :
la condition que l'artefact porte sur la **première** instruction (`instructions[0].condition`), après le coût quand il
y en a un (« You may rest this Character: If … ») ; un « si » qui ouvre une clause plus loin (« Draw 1 card. Then,
if … », « …, and if … », `link` `then` ou `and`) reste la condition de sa clause (`4.10.1`,
[Une instruction](#une-instruction)).

<a id="idle"></a>**Ce que l'offre en dit** (`Resolve/HeadCondition`, `Request/LegalAction::$idle`) : une action qui
active un effet dont le « si » de tête est faux, ou qui paie le coût facultatif d'un tel effet, est dite **`idle`** —
`activate_effect`, `play_card` d'un Événement, `counter_event`, `reveal_trigger`, `apply_effect` d'un coût demandé. Le «
si » se lit sur l'état de l'offre, avant tout coût, par `Resolve/Conditions` (l'Événement sur l'état où il est déjà dans
la Défausse) ; ce n'est pas une règle — l'action est légale et offerte —, c'est une **vue** pour une politique
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)), que
`not_for_nothing:kind` écarte ([Jouer une partie](#not-for-nothing)). Elle n'entre ni dans l'identifiant de l'action ni
dans sa forme servie, et ne déplace aucun fait. **Faux n'est pas illisible** : une condition que `Conditions` ne lit pas
n'est jamais fausse ici, l'effet reste ce qu'`EffectCheck` en fait (sauté, donc non offert, avec son manque).

<a id="cout-avant-le-si"></a>

**Le « si » d'un effet qui imprime un coût devant ses deux points se lit après ce coût**
([ADR 0264](../../../../../docs/adr/0264-le-cout-d-un-effet-one-piece-se-propose-avant-son-si-qui-se-lit-apres-le-cout.md))
— une `[Activation : Principale]` (« You may rest this Character: If … », « DON!! −1: If … »), un `[Principale]` ou un
`[Contre]` d'Événement dont l'effet a son propre coût, un effet automatique (son coût « You may » ou son action
facultative, [ADR 0251](../../../../../docs/adr/0251-l-effet-automatique-one-piece-a-cout-don-x-est-facultatif-son-cout-ne-l-est-pas.md)) :
ses conditions (`8.3.2`) et son paiement entier (`8.3.1.3`) valent toujours ; le « si » se lit quand sa clause arrive,
sur l'état que le coût a produit — défausser la dixième carte rend vraie « 10 or more cards in your trash ». Payé et
faux, le coût reste payé, rien ne s'applique, l'issue s'écrit « exécuté » et `[Une fois par tour]` est retenu
(`10.2.13.1` : activé et résolu). Refusé, l'effet n'est pas activé, même si la condition tient déjà (`8.3.1.4`). La vue
`idle` est lue avant le coût : elle ne voit pas le coût qui rendrait le « si » vrai.

**Les conditions de l'effet** (`Restrictions`, `8.3.2`) : `[Votre tour]`, `[Tour adverse]`, `[DON!! xX]` (la carte
porte au moins X DON!! données), `[Une fois par tour]`. **C'est la seule lecture des conditions d'un effet** : l'activation
les lit à l'offre, l'exécuteur à l'ouverture d'un autre effet (une condition qui ne tient pas : non activé, avec sa
règle), et `Effect/CurrentKeywords` pour un mot-clef porté sous condition ; une condition qu'elle ne lit pas ne tient pas.

<a id="une-fois-par-tour"></a>

**`[Une fois par tour]`** (`OncePerTurn`, `10.2.13`) : l'état retient, dans `resolution.activated`, un `{card, effect}`
par effet restreint activé ce tour — par effet et par carte (`10.2.13.2`) —, écrit à l'activation, **avant** son coût (`10.2.13.5`) — un coût qui fait quitter le terrain à sa propre carte
(« You may trash this Character: ») en fait une nouvelle carte qui l'oublie (`10.2.13.4`) — ;
vidé à la fin du tour (`Turn/EndPhase`) et, pour une carte, quand elle quitte le terrain (`Move/MoveCard::inGame()`,
`10.2.13.4`). Seuls les effets restreints y sont : le reste n'a besoin d'aucune mémoire. Un coût ou une action refusés
n'activent pas l'effet (`8.3.1.4`) : ni activé ni résolu, il n'est pas retenu (`10.2.13.1`, `10.2.13.3`), et sa
fenêtre suivante dans le même tour demande de nouveau.

## Jouer une partie

<a id="jouer-une-partie"></a>

**`onepiece:game:draft`** (`make onepiece-game-draft`) joue en mémoire une partie CPU contre CPU : deux listes de
`Resources/Decks/` (nom sans extension), une graine, une politique par siège, une limite de tours et une limite de
réponses ; `--runs` joue autant de parties sur des graines consécutives, `--dry-run` n'écrit rien, `--output` nomme la
trace d'une partie seule. La mécanique applique, la politique choisit, `Run/DraftGame` arbitre : aucune règle dans la
politique, aucune préférence dans le moteur
([ADR 0065](../../../../../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).

<a id="ou-vit-la-commande"></a>

**La commande vit sous `Game/Console/`** et porte `#[Draft]` : le garde du Draft interdit à un fichier hors de `Game/`
de nommer le moteur, et une commande le nomme. Symfony l'enregistre par `#[AsCommand]` et la ressource `App\` de
`config/services.yaml`, sans entrée propre.

<a id="la-boucle-d-une-partie"></a>

**La boucle** : `Referee::start()`, puis, tant que l'état n'a pas de fin et qu'aucune limite n'est atteinte, l'offre vue
par un CPU, la réponse de la politique du siège interrogé, `Referee::answer()`. Elle ne lit que l'offre et
`GameState::$outcome` : une règle qui ajoute une demande ou une fin joue ici sans qu'une ligne change. Une partie
s'arrête de quatre façons, qui ne se déguisent jamais l'une en l'autre (`Run/EndKind`) : une **fin de partie** avec son
vainqueur, sa cause et sa règle ; la **limite de tours** ou la **limite de réponses**, dites comme telles ; un **défaut**
du moteur — une action de sa propre offre refusée (avec la règle et la raison du refus), une demande sans réponse
qu'un CPU puisse donner, un état sans demande ni fin, une exception — qui arrête la partie sans jamais réessayer. La
commande sort en erreur quand une partie s'arrête sur un défaut.

<a id="politiques"></a>

**Le contrat d'une politique** (`Policy/SeatPolicy`) : elle reçoit l'offre et rend l'identifiant d'une de ses actions,
avec son hasard ; elle ne lit ni l'état ni les règles, et un test refuse qu'une classe de règle ou d'état soit nommée
sous `Policy/`. Les noms forment un vocabulaire fermé (`Policy/PolicyName`), que E7 étend.

- **`random_legal`** (E5-9) est un aveu nommé : une action de l'offre tirée à la graine, sans aucune préférence, en
  deux tirages — uniforme sur les **actions** (`random_legal:action`), ou uniforme sur les **genres** d'action puis
  dans le genre (`random_legal:kind`). `random_legal` seul désigne `random_legal:kind`, pour la raison que la
  [fiche 4.1](../../../../../docs/tasks/one-piece/E5-moteur/4.1-onepiece-game-draft.md#mesures) mesure.
- <a id="not-for-nothing"></a>**`not_for_nothing:kind`**, le **défaut** du Draft (`PolicyName::default()`, celui que
  jouent `onepiece:game:draft`, `onepiece:game:skipped` et `onepiece:draft:measure`), est `random_legal:kind` moins ce
  qui serait activé ou payé **pour rien** (`Policy/NotForNothing`,
  [ADR 0309](../../../../../docs/adr/0309-un-effet-one-piece-dont-le-si-est-faux-peut-etre-active-son-cout-se-paie-pour-rien.md)) :
  il ne choisit jamais une action que l'offre dit `idle` — activer un effet dont le « si » de tête est faux, ou payer le
  coût facultatif d'un effet automatique dans ce cas ([Le « si » de tête](#si-de-tete)). C'est une **décision**, pas une
  règle : le moteur offre ces actions, la politique les écarte, puis tire parmi le reste comme `random_legal:kind` ; une
  offre qui ne tiendrait que des actions `idle` se tire entière. La lecture se fait avant le coût : un coût qui rendrait
  le « si » vrai est écarté aussi, une imprécision de la politique. Son nom est écrit dans chaque trace (`policies`).
- **Une réponse vérifiée** ([Les demandes](#reponse-verifiee)) se compose sans énumérer (`Policy/ArrangedAnswer`) :
  une taille tirée parmi les tailles permises, puis les cartes une à une parmi celles qui restent — l'ordre des tirages
  est l'ordre de la réponse —, puis, avec `sides`, combien vont au-dessus ; `random_legal:kind` la tire comme un genre,
  `random_legal:action` comme une entrée de l'offre. Une demande `order` se répond comme toute autre.
- Aucune de ces politiques ne joue bien, et aucune ne dit la force d'un deck.
- **Son hasard est le sien** (`Policy/PolicyChance`) : une fonction pure de `(graine, siège, n)`, `n` étant le nombre
  de tirages déjà faits par cette politique ; chaque tirage construit son générateur depuis
  `sha256("policy:{graine}:{siège}:{n}")`. Il ne passe jamais par `Game/Chance`, dont le compteur est dans l'état :
  les mélanges de la partie ne bougent pas quelle que soit la politique. Même graine, mêmes décisions ; le rejeu de la
  suite des faits n'a besoin d'aucune politique.

<a id="un-cpu-pendant-un-paiement"></a>

**Un siège CPU ne fait jamais un geste du tampon**
([ADR 0224](../../../../../docs/adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)) :
c'est une règle du CONTRAT des politiques CPU, pas une préférence de l'une d'elles. L'offre qu'une politique reçoit
est celle du moteur **sans** les gestes (`engage_don`, `disengage_don`, `return_don`, `Policy/CpuAnswers`) : pendant
une demande `pay`, un CPU répond `pay_cost`, qui complète seul l'engagement — pour un `DON!! −X`, l'une des réponses
par répartition ([Les coûts d'effet](#payer-en-une-reponse)) —, ou renonce. L'offre du moteur, elle, ne
change pas, et un siège humain fera les gestes un à un ; le fait est le même. Une offre qui n'aurait plus que des
gestes est un défaut, dit comme tel.

<a id="cpu-a-la-limite"></a>

**Un siège CPU remet le compte des tours passés à zéro à la limite face à un CPU, et seulement là**
([ADR 0469](../../../../../docs/adr/0469-quatre-reponses-de-raulnet-sur-la-partie-nulle-one-piece-et-une-action-qui-remet-le-compte-des-tours-passes-a-zero.md), point 3 ;
[ADR 0481](../../../../../docs/adr/0481-trois-reponses-de-raulnet-sur-la-remise-a-zero-du-compte-des-tours-passes-one-piece.md), points 1 et 2 ;
`Policy/CpuAnswers#remettre-a-zero`) : l'offre qu'une politique reçoit ne porte jamais `reset_idle_turns` — un tirage par
genre la prendrait au hasard dès le premier tour passé et déplacerait chaque partie où un tour passe —, et quand l'offre
la porte avec un compte de 5 lu dans l'état (`End/IdleTurns::passed()`), le dernier tour avant la nulle (sa part
`2 / 3`, celle de l'autre `3 / 3`), l'appelant la prend sans tirage, la chance de la politique inchangée
(`Run/DraftGame`, `Service/GameSetup/OnePieceCpuAnswer`). **Face à un siège humain, jamais** : qui tient le siège
adverse ne vit pas dans `Game/`, l'appelant le dit — le Draft n'a que des CPU, la session lit ses sièges
(`OnePieceSessionAdvance`). Une décision, pas une règle : le moteur l'offre dès le premier tour passé, à tout siège.

<a id="la-trace"></a>

**La trace** s'écrit dans `var/onepiece/games/` (ignoré par git), sous un nom dérivé des seules entrées (les deux
listes, la graine, les deux politiques, les deux limites). Ses clefs (`Run/DraftTrace`) : `seed`, `decks`,
`policies` (le nom complet de chacune), `limits`, `end` (comment la partie a fini, et la phrase qui le dit),
`counts`, `skippedEffects` (chaque effet que l'exécuteur n'a pas exécuté, dans l'ordre de la partie, avec sa cause et
ce qui manque), `log` (l'origine et les faits)
et `final` (l'état et, à côté, le tampon). `counts` porte les tours joués, les réponses par genre d'action, les
**réponses sans fait** — ouvrir un paiement, y renoncer, chaque geste : ce que l'ADR 0224 garde hors de la suite des
faits —, les faits par genre et par tour, les DON!! données, les
`[Activation : Principale]` et les `[Contre]` d'Événement que le moteur n'offre pas (`unofferedActivations`,
`Cost/UnofferedActivations`) et ce
que sont devenus les effets ouverts (`counts.effects`, `Run/EffectCounts` : par fenêtre, les sauts par cause et par
manque — bruts, et par effet distinct, carte, effet et manque, `skippedDistinct` et `skippedByMissingDistinct`, qu'un même
effet sauté à chaque attaque ne noie pas le classement —, les cartes dont un effet s'est exécuté). **Aucune horloge, aucun chemin absolu, aucune durée** : deux lancements aux mêmes entrées
écrivent les mêmes octets ; les durées s'affichent, elles ne s'écrivent pas.

## Ce que le moteur n'exécute pas

<a id="ce-que-le-moteur-n-execute-pas"></a>

Deux vues, l'une sans partie, l'autre sur des parties jouées, qui ne confondent jamais les deux causes d'un saut
([Les causes](#les-causes)) : `ast` — ce que le compilateur n'a pas lu ou n'écrit pas — et `moteur` — ce que le moteur
n'exécute pas encore, ou une question de règle ouverte. Aucun seuil, aucun verdict sur un deck.

<a id="registre-du-moteur"></a>

**Le registre du moteur, carte par carte, sans jouer** (`onepiece:engine:coverage`, `make onepiece-engine-coverage`) —
le pendant du [registre du compilateur](../ast/README.md#registre). Pour chaque carte des listes de `Resources/Decks/`
(`--corpus` : tout le corpus, jamais écrit), ce que le moteur ferait de chacun de ses effets, lu par
`Coverage/EffectReading` avec **les lecteurs de l'exécuteur** : `Resolve/EffectCheck` pour un effet automatique ou
activé, `Effect/PermanentReading` pour un permanent, `Effect/CurrentKeywords::carried()` pour un mot-clef porté seul, `Resolve/KoGuards` pour ce qui protège d'un K.O.,
`Resolve/Negations` pour une invalidation ; tout autre remplacement n'est pas exécutable. S'y ajoute seulement ce qu'une partie décide par l'endroit où un effet s'ouvre :
la **fenêtre** — celles que le moteur ouvre, pour les catégories de carte qu'il ouvre (`EffectReading::OPENED`), et une
fenêtre `when` dont `Resolve/WindowEvents` lit l'événement ; toute autre est un manque `moteur`. Un état par carte, vocabulaire
fermé (`Coverage/CardState`) : `sans_effet`, `jouable_en_entier`, `partielle`, `non_executee`, et ses restes un par un
(effet, fenêtres, cause, manque, nœud, et pour un reste `ast` le texte du nœud).

Le fichier suivi est `resources/engine-coverage/one_piece.json`, clefé par le slug du jeu : par carte son état, ses
restes et ses exemplaires par deck ; le compte par état — cartes distinctes et exemplaires — au total, par groupe (listes
réelles, démonstrations) et par deck ; sans horloge ni chemin, deux écritures aux mêmes octets. `--check` n'écrit rien
et nomme chaque carte qui a bougé (sortie non nulle). Il n'est câblé dans aucun garde. `--view` pose une question sans
écrire : `missing` (ce qui manque au grain de la capacité, avec les effets, les cartes et les exemplaires), `singletons`
(un manque porté par une seule carte : les mécaniques uniques), `ast` (les cartes dont un reste est de cause `ast`, par
exemplaires joués, le texte non lu et la ligne du registre du compilateur, `make onepiece-ast-ledger ARGS="--card=…"`),
`cards` ; `--card` en lit une.

**Hors du registre statique**, parce qu'une partie les décide : `Resolve/Interference` (ce qu'une **autre** carte en
jeu fait à l'effet), deux effets de cartes **différentes** ouverts ensemble, les conditions et le coût que la règle lit
à l'ouverture — une règle qui refuse n'est pas un manque.

<a id="rapport-des-parties"></a>

**Le rapport de ce que des parties n'ont pas exécuté** (`onepiece:game:skipped`, `make onepiece-game-skipped`) **joue
ses parties lui-même** aux graines données, sans rien écrire — par défaut les sept paires du protocole de mesure (chaque
paire des listes réelles et les deux démonstrations), graines 1 à 10, 200 tours, la politique par défaut : les mêmes
parties que `onepiece:game:draft`. Il ne lit pas les traces : une trace garde les sauts, pas ce que chaque carte a
exécuté ni la règle qui a tenu un effet, et les y ajouter déplacerait les octets de chaque trace. Ce qu'il rend, en
texte, markdown ou json (`Coverage/SkipReport`) :

- **les questions de règle ouvertes, en tête** (`Coverage/RuleQuestions`) : un manque dont le libellé commence par
  « question de règle », ceux que les documents du moteur nomment comme tels sans ce préfixe — lus, jamais renommés — ; chacune avec ses sauts bruts, ses effets distincts, ses cartes et ses parties ;
- **par cause, puis par manque au grain de la capacité** : les sauts bruts, les effets distincts (carte et effet), les
  activations non offertes, les cartes, les fenêtres, les parties touchées et, pour un saut d'`Interference`, la carte
  **en jeu** qui l'a causé (`causedBy`, lu dans le nœud « numéro identifiant » du saut) ;
- **les singletons** : les manques d'une seule carte ;
- **par carte** : ses effets exécutés, sautés (cause et manque), non activés (la règle), ses activations non offertes —
  seulement les cartes qui ont un saut ou une activation non offerte ; celles dont tout effet rencontré s'est exécuté
  sont nommées à part ;
- **ce qu'il ne voit pas**, écrit dans sa sortie : un effet exécuté et faux (seule la relecture « texte → moteur » des
  fiches le voit), un effet jamais rencontré (le registre statique le voit), une carte jamais piochée.

Il sort en erreur seulement si une partie s'arrête sur un défaut du moteur.

## La mesure et le bilan du Draft

<a id="bilan-du-draft"></a>

**`onepiece:draft:measure`** (`make onepiece-draft-measure`) rejoue en mémoire les parties du protocole — les paires de
`Run/ProtocolPairs`, les graines données, la politique par défaut — et n'écrit rien ; `Run/DraftBench` mesure ce que
les traces et le rapport des sauts n'agrègent pas : les fins, tours, faits et réponses, par paire ; le **rejeu** de
chaque partie par `Referee::replay()`, comparé à l'octet ; la suite des faits réappliquée fait par fait,
**`GameStateInvariants` lu après chaque fait** ; les tailles en JSON compact ; ce que le **tampon de paiement** garde
hors de la suite des faits — les faits qui paient en DON!! et les DON!! qu'ils déplacent, les réponses sans fait, les
faits `give_don` et les DON!! qu'ils donnent — ; la taille des **offres** (`Run/OfferSizes`, un champ de `Run/Tally`
jamais écrit dans une trace : par genre de demande, la plus grande offre du moteur et celle d'un CPU ; par genre
d'action, le plus grand nombre dans une offre, combien en furent offertes `idle` ([Le « si » de tête](#idle)) et combien
d'offres en ont décrit une réponse vérifiée, qui compte pour une entrée de son offre) ; les
fenêtres. Son json n'a aucune durée ; aucun taux de victoire.
Elle sort en erreur sur un défaut, un rejeu différent ou une violation d'invariant.

<a id="questions-de-regle-ouvertes"></a>

**Les questions de règle ouvertes, et la lecture que le moteur écrit en attendant** — chacune avec ses cartes, ses
sauts et ce que chaque réponse changerait dans la [fiche 5.1](../../../../../docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md#questions-raulnet) :

| question | règle | lecture écrite |
|---|---|---|
| une deuxième clause après la clause suivante d'un « si » échoué (une seconde « puis ») | `4.10.2` | l'effet est sauté, sauf quand chaque instruction au-delà ne désigne, par anaphore, que ce qu'une clause bloquée aurait désigné ([Une instruction](#une-instruction), [fiche 3.6.12](../../../../../docs/tasks/one-piece/E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md#ce-que-fixe-4-10-2)) |
| l'état d'une DON!! ajoutée sans état imprimé | `3.9.3` | redressée |

<a id="questions-tranchees"></a>

**Les questions de règle tranchées**, chacune par son ADR, et ce que le moteur écrit :

| question | règle | ce que le moteur écrit | ADR |
|---|---|---|---|
| ① sans « You may » devant un effet automatique | `2.8.4.1`, `8.3.1.5` | un coût facultatif, demandé puis payé ([Qui décide de payer](#action-facultative)) | [0294](../../../../../docs/adr/0294-le-symbole-de-don-one-piece-devant-un-effet-automatique-est-un-cout-facultatif.md) |
| une carte du deck posée en Vie est-elle révélée ? | `11.2.1` | non révélée | [0293](../../../../../docs/adr/0293-une-carte-one-piece-posee-du-deck-en-vie-n-est-pas-revelee.md) |
| deux joueurs qui perdent au même traitement | `9.2.1` | une double défaite, chaque siège avec sa cause ([Les deux défaites](#deux-defaites)) | [0295](../../../../../docs/adr/0295-deux-joueurs-one-piece-qui-perdent-ensemble-perdent-tous-les-deux-ce-n-est-pas-un-match-nul.md) |
| l'ordre de ses effets ouverts ensemble | `8.6.1.1` | le joueur actif ordonne les siens, puis l'autre les siens : la demande `order` sur le groupe d'un même événement ([L'ordre](#l-ordre-de-resolution), [ADR 0311](../../../../../docs/adr/0311-les-effets-one-piece-ouverts-ensemble-sont-ceux-d-un-meme-evenement-le-groupe-se-range-a-sa-place-dans-la-file.md)) | [0296](../../../../../docs/adr/0296-le-joueur-one-piece-resout-ses-effets-ouverts-ensemble-dans-l-ordre-qu-il-veut.md) |
| « all your Characters gain » et un Personnage joué ensuite | `8.4.4` | les identités fixées à la résolution | [0297](../../../../../docs/adr/0297-all-of-your-characters-gain-one-piece-se-fixe-a-la-resolution.md) |
| l'ordre des cartes de Vie | `5.2.1.7` | dernier arrivé, premier sorti ([La mise en place](#mise-en-place)) | [0298](../../../../../docs/adr/0298-les-cartes-de-vie-one-piece-s-empilent-dernier-arrive-premier-sorti.md) |
| refuser le coût d'un `[Déclenchement]` activé | `8.3.1.4`, `10.1.5.3` | la carte va à la Défausse | [0299](../../../../../docs/adr/0299-un-declenchement-one-piece-revele-dont-le-cout-est-refuse-va-a-la-defausse.md) |
| les durées « jusqu'à la fin du prochain tour adverse / de sa prochaine phase de Fin » | — | la première phase de Fin adverse qui vient ([Les durées](#durees-litterales)) | [0300](../../../../../docs/adr/0300-une-duree-one-piece-jusqu-a-la-fin-du-prochain-tour-adverse-tombe-a-la-premiere-phase-de-fin-adverse-qui-vient.md) |
| `[Fin de votre tour]` revenu à `6.6.1.1`, et l'instruction différée du même joueur | `6.6.1.1.1`, `6.6.1.4` | une fois par effet et par carte ; les instructions différées après tous les `[Fin de votre tour]` (FAQ `qa_st-23-28`), avant `6.6.1.2` ([Fin de votre tour](#fin-de-votre-tour)) | [0319](../../../../../docs/adr/0319-fin-de-votre-tour-one-piece-une-fois-par-effet-les-instructions-differees-apres.md) |
| la forme de la demande d'ordre | `3.1.7` | une seule demande dont la réponse porte la sélection et l'ordre complet, vérifiée par le moteur ([La réponse vérifiée](#reponse-verifiee), [ADR 0310](../../../../../docs/adr/0310-une-reponse-one-piece-qui-range-des-cartes-est-decrite-par-l-offre-et-verifiee-par-le-moteur.md)) | [0301](../../../../../docs/adr/0301-l-ordre-de-plusieurs-cartes-one-piece-se-donne-dans-un-seul-panneau-valide-une-fois.md) |
| l'ordre des cartes défaussées ensemble | `3.1.7` | l'ordre de leur sélection, sans seconde question, une réponse vérifiée (`Resolve/Pick::inSelectionOrder()`) | [0302](../../../../../docs/adr/0302-les-cartes-one-piece-defaussees-ensemble-s-empilent-dans-l-ordre-de-leur-selection.md) |
| « passez la puissance à 0 » | `4.12.1` | une baisse fixée à l'activation | [0303](../../../../../docs/adr/0303-set-the-power-to-0-one-piece-est-une-baisse-fixe-calculee-a-la-resolution.md) |
| un effet dont le « si » de tête est faux — activé ou non ? | `8.1.3.1`, `8.3.1`, `10.2.13.1` | activé (proposé, ou demandé), son coût payé, rien appliqué ([Le « si » de tête](#si-de-tete)) | [0309](../../../../../docs/adr/0309-un-effet-one-piece-dont-le-si-est-faux-peut-etre-active-son-cout-se-paie-pour-rien.md) |
| un Événement dont le coût « You may » du `[Principale]` ne peut pas être réglé — offert ou non ? | `8.3.1.3`, `2.7.3` | offert pour son seul coût, son effet non activé (`8.3.1.3`) | [0290](../../../../../docs/adr/0290-un-evenement-one-piece-au-cout-d-effet-impayable-reste-offert.md) |
| une somme sans « up to » : le joueur peut-il ne désigner aucune carte ? | `8.4.4`, `8.4.4.1` | non tant qu'une carte est désignable ([La somme](#somme)) | [0291](../../../../../docs/adr/0291-une-somme-sans-up-to-one-piece-demande-au-moins-une-carte.md) |
| une instruction que l'adversaire fait : qui choisit ce qu'elle désigne, qui décide de son « may » ? | `8.4.4.3` | l'adversaire, ses demandes posées à son siège, son « si » lu pour le joueur de l'effet (FAQ `qa_op17`, [L'acteur](#acteur)) | [0326](../../../../../docs/adr/0326-une-instruction-one-piece-que-l-adversaire-fait-est-la-sienne-il-choisit-et-decide-de-son-may.md) |
| une instruction différée dont la carte a quitté le terrain | — | elle s'applique : l'effet résolu a créé l'obligation ([L'instruction différée](#instruction-differee)) | [0292](../../../../../docs/adr/0292-une-instruction-differee-one-piece-s-applique-meme-si-la-carte-a-quitte-le-terrain.md) |
| « will not become active in your opponent's next Refresh Phase » : jusqu'à quand ? | `6.2.4` | la première phase de Recharge du propriétaire des cartes qui vient ([Interdire](#ne-se-redresse-pas)) | [0330](../../../../../docs/adr/0330-will-not-become-active-one-piece-tombe-a-la-premiere-phase-de-recharge-du-proprietaire.md) |
| « Choose a cost » : quels nombres le joueur peut-il choisir ? | `8.4.4` | un coût de 0 à 10, une demande `choice` de onze réponses ([Annoncer un nombre](#un-nombre)) | [0327](../../../../../docs/adr/0327-choose-a-cost-one-piece-le-joueur-annonce-un-cout-de-0-a-10.md) |
| une carte révélée du dessus d'un deck, sans demande : quel fait la nomme ? | `11.2.1`, `11.2.2` | l'état qui suit le fait (`resolution.revealed`), vidé au fait suivant ([Révéler le dessus d'un deck](#reveler-du-dessus)) | [0337](../../../../../docs/adr/0337-une-carte-one-piece-revelee-sans-demande-est-nommee-par-l-etat-qui-suit-le-fait.md) |
| plusieurs Personnages qu'une instruction fait quitter le terrain ensemble, un remplacement | `8.1.3.4`, `8.1.3.4.3` | appliqué une fois, il garde chacun de ceux qu'il pouvait remplacer (FAQ `qa_op17`, `faq_op15-eb04`, [Remplacer un K.O.](#une-fois-pour-tous)) | [0338](../../../../../docs/adr/0338-un-remplacement-one-piece-applique-une-fois-garde-tous-les-personnages-qui-quittent-ensemble.md) |
| une protection de `leave` devant un renvoi | `1.3.3`, `8.1.3.4`, `4.11.2` | appliquée comme au K.O. : interdit, le renvoi n'a pas lieu ; remplaçable, la demande est posée ([Remplacer un K.O.](#remplacer-un-ko)) | [0331](../../../../../docs/adr/0331-une-protection-de-leave-one-piece-s-applique-au-renvoi-comme-au-ko.md) |
| un remplacement refusé pour un Personnage, devant le suivant de la même instruction | `8.1.3.4.1` | encore demandé pour le suivant ([Remplacer un K.O.](#une-fois-pour-tous)) | [0345](../../../../../docs/adr/0345-un-remplacement-one-piece-refuse-pour-un-personnage-est-encore-demande-pour-le-suivant.md) |
| le « K.O. » d'un Lieu | `10.2.1.2` | un placement dans la Défausse de son propriétaire, rien de ce que lit un K.O. | [0346](../../../../../docs/adr/0346-le-ko-one-piece-d-un-lieu-est-un-placement-a-la-defausse.md) |
| « rest up to 1 … instead » sans carte à épuiser | `8.1.3.4.5` | offert, appliqué sans rien désigner | [0347](../../../../../docs/adr/0347-un-remplacement-one-piece-dont-l-action-est-up-to-1-peut-n-en-designer-aucun.md) |
| « this card and 1 card from your hand … in any order » dans un coût | `3.1.7` | le joueur ordonne les deux cartes, une réponse vérifiée | [0348](../../../../../docs/adr/0348-in-any-order-dans-un-cout-one-piece-laisse-le-joueur-ordonner-toutes-les-cartes-placees.md) |
| un Événement joué par un effet, devant « When you activate an Event » | `2.7.3`, `4.7.1` | activé, la fenêtre s'ouvre après son effet | [0349](../../../../../docs/adr/0349-un-evenement-one-piece-joue-par-un-effet-est-active.md) |
| une carte qui arrive épuisée, devant « becomes rested » | `8.1.3.1.1` | elle ne le devient pas, la fenêtre ne s'ouvre pas | [0350](../../../../../docs/adr/0350-une-carte-one-piece-qui-arrive-epuisee-ne-devient-pas-epuisee.md) |

<a id="restrictions-provisoires"></a>

**Les restrictions provisoires**, qui ne sont pas des règles du jeu, et ce qui lève chacune : une activation que le moteur sauterait n'est pas offerte (`Cost/UnofferedActivations`), par chaque manque levé ;
`Resolve/Interference` saute un effet qu'un effet en jeu non lu pourrait altérer, par la lecture de cet effet.

<a id="pour-l-ecran"></a>

**Ce que l'écran (E6) reçoit du moteur** : la projection de son siège ([`state.md`](state.md#projection)) — elle cache la
main, le deck, la Vie et leurs ordres, les cartes regardées (`resolution.current.designated`) et l'ordre du dessous du
deck, et renomme les identités cachées ([La recherche et la projection](#recherche-et-projection),
[`trigger`](#trigger-cache)) ; le tampon de paiement à côté de l'état, servi aux deux sièges (`LiveGame::served()`) ;
une demande, la liste complète de ses actions légales et ses réponses vérifiées ([Les demandes](#demandes),
[La réponse vérifiée](#reponse-verifiee)) ; les faits qui nomment une carte
révélée — `respond_to_effect` pour une recherche, `payment.cards` pour un coût —, les cartes révélées du dessus d'un deck
nommées par l'état qui suit le fait (`resolution.revealed`), les cartes de Vie face visible (`faceUp`), et la carte de
`[Déclenchement]` activée, publique par sa place (`outside`).

**Sortir du Draft est un ADR** ([plus haut](#draft)) ; les décisions qu'il demande — la persistance, le tampon, les
routes, les contrats du Core, la version d'état, le défaut du plugin, l'attribut `#[Draft]` — sont posées comme des
questions dans la [fiche 5.1](../../../../../docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md#sortir-du-draft).

## Les mesures

<a id="mesures"></a>

- ce que les decks en place demandent au moteur : [`decks.md`](decks.md) (fiche 0.1) ;
- la forme et la taille d'un état : la fiche [E5/1.1](../../../../../docs/tasks/one-piece/E5-moteur/1.1-le-vocabulaire-et-l-etat.md#mesures) ;
- les demandes et les actions légales : la fiche [E5/1.3](../../../../../docs/tasks/one-piece/E5-moteur/1.3-les-demandes-et-les-actions-legales.md#mesures) ;
- la mise en place, sa suite de demandes et de faits : la fiche [E5/2.1](../../../../../docs/tasks/one-piece/E5-moteur/2.1-la-mise-en-place.md#mesures) ;
- le tour, ses faits et la taille de l'état : la fiche [E5/2.2](../../../../../docs/tasks/one-piece/E5-moteur/2.2-le-tour.md#mesures) ;
- donner des DON!!, la taille de l'offre et les faits par tour : la fiche [E5/2.4](../../../../../docs/tasks/one-piece/E5-moteur/2.4-donner-des-don.md#mesures) ;
- jouer une carte, ses faits et ses gestes de tampon par tour : la fiche [E5/2.3](../../../../../docs/tasks/one-piece/E5-moteur/2.3-jouer-une-carte-en-la-payant.md#mesures) ;
- une partie jouée par `random_legal`, ses deux tirages, la trace et le débit : la fiche [E5/4.1](../../../../../docs/tasks/one-piece/E5-moteur/4.1-onepiece-game-draft.md#mesures) ;
- le combat, ses faits et les tours avant qu'une Vie tombe à zéro : la fiche [E5/2.5](../../../../../docs/tasks/one-piece/E5-moteur/2.5-le-combat-en-cinq-etapes.md#mesures) ;
- des parties jouées de la mise en place à la défaite, leurs causes et leurs tours : la fiche [E5/2.6](../../../../../docs/tasks/one-piece/E5-moteur/2.6-le-traitement-des-regles-et-les-deux-defaites.md#mesures) ;
- le jalon rejoué avec la restriction provisoire, la taille d'un effet en cours : la fiche [E5/3.1](../../../../../docs/tasks/one-piece/E5-moteur/3.1-la-puissance-derivee-et-les-effets-en-cours.md#mesures) ;
- le tiret lu zéro, les attaques, Contres et jeux des cartes « - », ce qu'ils ont démasqué : la fiche [E5/3.1.1](../../../../../docs/tasks/one-piece/E5-moteur/3.1.1-le-tiret-vaut-zero.md#mesures) ;
- les effets `[Jouée]` ouverts, exécutés et sautés, par cause et par manque : la fiche [E5/3.2](../../../../../docs/tasks/one-piece/E5-moteur/3.2-l-executeur-d-effets.md#mesures) ;
- les blocages, les `[Déclenchement]` et les tours par partie avec les mots-clefs : la fiche [E5/3.3](../../../../../docs/tasks/one-piece/E5-moteur/3.3-les-mots-clefs-d-effet-des-decks.md#mesures) ; ;
- les coûts d'effet, l'activation et l'offre d'un `DON!! −X` : la fiche [E5/3.4](../../../../../docs/tasks/one-piece/E5-moteur/3.4-les-couts-d-effet-et-l-activation.md#mesures) ;
- l'action facultative à coût `DON!! −X`, ses demandes, ses réponses et les DON!! rendues : la fiche [E5/3.4.1](../../../../../docs/tasks/one-piece/E5-moteur/3.4.1-l-action-facultative-a-cout-don-x.md#mesures) ;
- les verbes du terrain, les permanents lus et les cartes exécutées : la fiche [E5/3.6](../../../../../docs/tasks/one-piece/E5-moteur/3.6-les-verbes-restants-des-decks.md#mesures) ;
- les coûts filtrés, révélés et renvoyés, l'ajout depuis la Défausse : la fiche [E5/3.6.2](../../../../../docs/tasks/one-piece/E5-moteur/3.6.2-les-couts-d-effet-restants.md#mesures) ;
- activer un effet, la recherche dans le deck et la taille d'une offre d'ordre : la fiche [E5/3.6.3](../../../../../docs/tasks/one-piece/E5-moteur/3.6.3-activer-un-effet-et-chercher-dans-le-deck.md#mesures) ;
- `[En cas de KO]`, « when … is K.O.'d » et le don par effet : la fiche [E5/3.6.4](../../../../../docs/tasks/one-piece/E5-moteur/3.6.4-en-cas-de-ko-et-le-don-par-effet.md#mesures) ;
- le nom seul sur le terrain, « choose one: », l'invalidation d'une carte et ce que la seconde tranche de l'AST a démasqué : la fiche [E5/3.6.9](../../../../../docs/tasks/one-piece/E5-moteur/3.6.9-le-nom-seul-sur-le-terrain-et-ce-que-la-seconde-tranche-de-l-ast-a-demasque.md#mesures) ;
- la fenêtre déclarée demandée, les permanents hors du terrain et le remplacement en plusieurs demandes : la fiche [E5/3.6.10](../../../../../docs/tasks/one-piece/E5-moteur/3.6.10-l-effet-qui-peut-etre-active-et-les-permanents-hors-du-terrain.md#mesures) ;
- ce que les parties activaient pour rien avant que le « si » de tête soit lu : la fiche [E5/3.6.13](../../../../../docs/tasks/one-piece/E5-moteur/3.6.13-un-effet-dont-le-si-est-faux-n-est-pas-propose.md#mesures) ;
- le ① facultatif, le « si » faux proposé et la politique qui ne paie pas pour rien, les durées du tour adverse, la
  défausse dans l'ordre de la sélection et la double défaite : la fiche [E5/3.6.16](../../../../../docs/tasks/one-piece/E5-moteur/3.6.16-les-reponses-du-22-novembre-couts-durees-fins.md#mesures) ;
- la demande `order`, la réponse vérifiée et la plus grande offre par genre de demande avant et après elle : la fiche [E5/3.6.17](../../../../../docs/tasks/one-piece/E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md#mesures) ;
- le corpus entier, avant et après `return`, `[Fin de votre tour]`, `[En bloquant]` et l'interdiction d'attaquer une cible, par capacité : la fiche [E5/3.6.18](../../../../../docs/tasks/one-piece/E5-moteur/3.6.18-le-corpus-entier-premier-lot-return-fin-de-tour-blocage.md#mesures) ;
- le corpus entier, avant et après l'acteur adverse, `place`, la Vie comme coût, `includes`, la défausse du deck et
  `choose`, par capacité : la fiche [E5/3.6.19](../../../../../docs/tasks/one-piece/E5-moteur/3.6.19-le-corpus-entier-deuxieme-lot.md#mesures) ;
- le corpus entier, avant et après les permanents relus à chaque instant, les protections et leurs actions de
  remplacement, le renvoi protégé et `will_not`, par groupe : la fiche [E5/3.6.20](../../../../../docs/tasks/one-piece/E5-moteur/3.6.20-le-corpus-entier-troisieme-lot-permanents-et-protections.md#mesures) ;
- le corpus entier, avant et après la Vie retournée, révéler du deck, « cannot activate [Blocker] », la DON!! renvoyée,
  le « You may » d'une action du coût, l'ajout depuis sa Vie, « If you do », « Choose a cost » et le remplacement une
  fois pour tous, par point : la fiche [E5/3.6.21](../../../../../docs/tasks/one-piece/E5-moteur/3.6.21-le-corpus-entier-quatrieme-lot.md#mesures) ;
- le corpus entier, avant et après la Vie par un effet, `trash`, les coûts de ses propres cartes, les DON!! comptées et
  données, les filtres de types et de valeurs comptées, les permanents qui protègent, le nom du texte et « can also
  attack active Characters », par point : la fiche [E5/3.6.22](../../../../../docs/tasks/one-piece/E5-moteur/3.6.22-le-corpus-entier-cinquieme-lot.md#mesures) ;
- le corpus entier, avant et après les cartes qui quittent une zone, « without base effect », l'« additional », « cannot
  be K.O.'d » résolu, trois actions de remplacement, « When this Character is K.O.'d » et la condition « has » d'une
  valeur, par point : la fiche [E5/3.6.23](../../../../../docs/tasks/one-piece/E5-moteur/3.6.23-le-corpus-entier-sixieme-lot.md#mesures) ;
- le corpus entier, avant et après les conditions lues en commun, les permanents, la puissance de base copiée, le
  sélecteur de plusieurs descriptions, les acteurs et les coûts, jouer et placer, deux actions de remplacement, par
  point : la fiche [E5/3.6.24](../../../../../docs/tasks/one-piece/E5-moteur/3.6.24-le-corpus-entier-septieme-lot.md#mesures) ;
- le corpus entier, avant et après le mélange, `play` de plusieurs cartes, les fenêtres « devient épuisé » et « quand
  tu actives un Événement », les DON!! à plusieurs et les restes de forme, par point : la fiche
  [E5/3.6.25](../../../../../docs/tasks/one-piece/E5-moteur/3.6.25-le-corpus-entier-huitieme-lot.md#mesures) ;
- le corpus entier, avant et après le « K.O. » d'un Lieu, « up to 1 » d'un remplacement, « in any order » d'un coût et
  l'Événement joué par un effet : la fiche
  [E5/3.6.26](../../../../../docs/tasks/one-piece/E5-moteur/3.6.26-les-reponses-du-23-novembre.md#mesures) ;
- le corpus entier, avant et après l'origine que l'artefact dit déjà (`add` du terrain à la Vie, « this card »,
  l'interdiction faite au joueur) et les trois cartes démasquées, carte par carte : la fiche
  [E5/3.6.27](../../../../../docs/tasks/one-piece/E5-moteur/3.6.27-l-origine-que-l-artefact-dit-deja.md#mesures) ;
- le corpus entier, avant et après les champs du schéma 1.10, carte par carte : la fiche
  [E5/3.6.28](../../../../../docs/tasks/one-piece/E5-moteur/3.6.28-le-moteur-lit-le-schema-1-10.md#mesures) ;
- le corpus entier, avant et après le neuvième lot — destinataires de `give_don`, cartes rangées au deck adverse, coûts
  qui mettent K.O., DON!! redressées rendues, dégât infligé, `change_attack_target`, la Vie rangée —, par point : la
  fiche [E5/3.6.29](../../../../../docs/tasks/one-piece/E5-moteur/3.6.29-le-corpus-entier-neuvieme-lot.md#mesures) ;
- le coût proposé avant le « si », les coûts payés pour une condition restée fausse et celles que le coût a rendues vraies : la fiche [E5/3.6.14](../../../../../docs/tasks/one-piece/E5-moteur/3.6.14-le-cout-avant-le-si.md#mesures) ;
- le compte de noms, la clause en deux parties, le dégât de 2 remplacé en entier, la carte immobilisée et « les seuls Personnages » : la fiche [E5/3.6.12](../../../../../docs/tasks/one-piece/E5-moteur/3.6.12-le-compte-de-noms-et-la-clause-en-deux-parties.md#mesures) ;
- la condition de tour d'un permanent, la somme désignée, deux comptes comparés, l'instruction différée et les coûts
  qui font quitter le terrain : la fiche [E5/3.6.15](../../../../../docs/tasks/one-piece/E5-moteur/3.6.15-le-moteur-lit-le-schema-1-8.md#mesures) ;
- le remplacement d'un dégât, les valeurs fixées, `multicolored` et ce que la fin du saut d'`Interference` a libéré : la fiche [E5/3.6.11](../../../../../docs/tasks/one-piece/E5-moteur/3.6.11-le-moteur-lit-le-schema-1-7.md#mesures) ;
- les remplacements, les interdictions et les invalidations : la fiche [E5/3.6.5](../../../../../docs/tasks/one-piece/E5-moteur/3.6.5-annuler-interdire-remplacer.md#mesures) ;
- jouer une carte par un effet, ses sources et ses effets exécutés : la fiche [E5/3.6.1](../../../../../docs/tasks/one-piece/E5-moteur/3.6.1-jouer-une-carte-par-un-effet.md#mesures) ;
- l'Événement joué par un effet, le coût du `[Principale]` et les Événements joués pour rien : la fiche [E5/3.6.6](../../../../../docs/tasks/one-piece/E5-moteur/3.6.6-l-evenement-joue-par-un-effet-et-le-cout-de-son-main.md#mesures) ;
- les demandes `counter`, les Contres, les combats qu'un Contre a retournés et les tours par partie : la fiche [E5/3.5](../../../../../docs/tasks/one-piece/E5-moteur/3.5-l-etape-de-contre.md#mesures) ;
- le registre statique du moteur et ce que les sept paires n'ont pas exécuté : la fiche [E5/4.2](../../../../../docs/tasks/one-piece/E5-moteur/4.2-ce-qu-une-partie-n-a-pas-execute.md#mesures) ;
- la mesure du Draft — fins, rejeu, invariants, tailles, ce que le tampon évite d'écrire, offres, débit — et son
  bilan : la fiche [E5/5.1](../../../../../docs/tasks/one-piece/E5-moteur/5.1-la-mesure-du-draft.md#mesures) ;
- l'avancement du moteur : le [README de l'étape](../../../../../docs/tasks/one-piece/E5-moteur/README.md), jamais ici.
