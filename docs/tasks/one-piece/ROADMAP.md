# One Piece Card Game — side-roadmap

**Chantier :** `one-piece` · **Statut :** validée le 2026-11-14, E0 → E3 fermées, E4 ouverte le 2026-11-16 (ADR 0207), E5 ouverte en Draft le 2026-11-17 (ADR 0250)
([ADR 0178](../../adr/0178-le-chantier-one-piece-est-ouvert-en-parallele-de-la-phase-3-borne-a-e0-e2.md)) ·
**Source :** demande Raulnet du 2026-11-14 (« nouvelle roadmap (side-roadmap), intégration du jeu de cartes One Piece
Card Game »), [`.agent/roadmap.md`](../../../.agent/roadmap.md#phase-6--ajout-des-jeux-suivants) phase 6,
[`.agent/plugin.md`](../../../.agent/plugin.md)

Ce fichier est la **roadmap de One Piece Card Game**, distincte de `.agent/roadmap.md` qui reste celle de Riftbound et
de son IA et n'est pas modifiée : la phase 3 de Riftbound reste le fil principal. Il suit [`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md) — huit étapes dans l'ordre des
dépendances, chacune cadrée en tasks avec Raulnet **au moment de la démarrer**, jamais avant.

**Le périmètre ouvert, dans les mots de Raulnet** (2026-11-14) : « *Pour le moment on va se contenter d'intégrer les
cartes (import) avec les KeyWords et les Règles et si possible la construction d'un deck* » — soit E0 (les règles),
E1 (les cartes et leurs mots-clefs) et E2 (la construction d'un deck, « si possible »). **E3 → E7 sont décrites et non
ouvertes** : chacune se décide à la fermeture de la précédente, par un ADR.

<a id="principe"></a>
## Le principe : une échelle, et chaque barreau est un état livrable

Un jeu entre dans ce dépôt par le règlement (`.agent/plugin.md` : « Règlement seul est un statut réel »), puis monte.
Chaque étape laisse le plugin dans un état **nommé et utile seul** ; s'arrêter à un barreau est une réponse, pas un
chantier abandonné.

| Étape | Nom | Ce que le plugin sait faire à la sortie | Ouverte |
|---|---|---|---|
| **E0** | [Règlement](E0-reglement/README.md) | citer une règle par numéro, en base et par `/rules` | **fermée le 2026-11-15** |
| **E1** | [Corpus et mots-clefs](E1-corpus-et-mots-clefs/README.md) — **l'import des cartes** | lister, filtrer et afficher ses cartes ; nommer chaque mot-clef imprimé ; dire ce qui est interdit | **fermée le 2026-11-15** |
| **E2** | [Construction de deck](E2-construction-de-deck/README.md) | construire ou importer un deck et le dire légal | **fermée le 2026-11-15** (21 fiches ; palier A, ADR 0193 ; palier B, ADR 0196) |
| **E3** | [Analyse de deck](E3-analyse-de-deck/README.md) | mesurer un deck (KPI hypergéométriques, ligne de base de corpus) | **fermée le 2026-11-16** (treize fiches, palier A sans écran ni compilateur, ADR 0204 ; palier B à décider) |
| **E4** | [Compilateur](E4-compilateur/README.md) | compiler le texte de chaque carte en connaissance structurée, avec ses trois rapports de santé | **ouverte le 2026-11-16** (dix-neuf fiches, palier A : le texte anglais — ADR 0206, 0207) |
| **E5** | [Moteur](E5-moteur/README.md) | jouer une partie CPU contre CPU jusqu'au bout, snapshots versionnés, backlog des mécaniques publié | **ouverte en Draft le 2026-11-17** (dix-neuf fiches, en parallèle de E4 — ADR 0223, 0224, 0250) |
| **E6** | Plateau | jouer une partie humain contre CPU dans le navigateur | non |
| **E7** | IA | décider par la chaîne générique, avec les lectures, portes et plans du jeu | non |

**E0 → E2 ne demandent aucun moteur ni aucun compilateur** : c'est le périmètre ouvert.

<a id="etapes"></a>
## Les huit étapes

### E0 — Règlement

- **Objectif** : le règlement officiel de One Piece Card Game est dans `src/Plugin/OnePieceCardGame/document/`, chargé en base par `onepiece:rules:import` (câblé dans `make db`), indexé par numéro et découpé par chapitre, avec le `CLAUDE.md` du plugin qui dit comment le chercher.
- **Critère de sortie** : `make rules-index GAME=onepiece` régénère l'index, `make rules-check` est vert sans `GAME`, `/rules` et `GET /api/rules/one_piece/{numéro}` servent le jeu dans sa langue de référence, la révision déclarée par le document est sur `game.rules_version`, et la table de `CLAUDE.md` racine a sa quatrième ligne.
- **Précédents à relire** : [task-46](../task-46-ingestion-d-un-nouveau-reglement.md),
  [task-45](../task-45-index-par-numero-de-regle.md),
  [task-108](../task-108-index-et-guide-du-reglement-cyberpunk.md) ; la leçon de Cyberpunk
  ([ADR 0086](../../adr/0086-cyberpunk-tcg-n-est-plus-importe.md)) est que **le parseur se mesure sur le document
  officiel avant toute autre chose** — `--dry-run` qui crée 0 règle est le cas d'arrêt.
- **Hors périmètre** : le règlement de tournoi, les FAQ et clarifications par carte, toute seconde langue.

### E1 — Corpus et mots-clefs

- **Objectif** : chaque carte de One Piece Card Game est une ligne `cards` + `cards_one_piece` (CTI), rattachée à son Set, importée de façon idempotente, navigable par `/cards`, et chaque mot-clef qu'elle imprime est déclaré dans un dictionnaire fermé du plugin.
- **Critère de sortie** : `make db` importe le corpus ; `/cards?game=one_piece` filtre par les caractéristiques du jeu et par mot-clef ; `getConvertedCost()` répond pour chaque carte ; `onepiece:keywords:discover` ne trouve plus aucun mot-clef imprimé qu'aucun dictionnaire ne déclare ; la légalité se lit par format.
- **Ce que l'étape contient** : la décision de source (⚖️ OP-5) ; l'entité `CardOnePiece` et sa migration ; la
  normalisation et l'import ; les Sets ; les dictionnaires fermés du jeu (symboles, mots-clefs, chacun adossé à la
  règle qui le définit — c'est ce que E0 rend possible) ; la légalité, et ce jeu a deux notions que `card_legality`
  ne porte pas (⚖️ OP-6) ; le recensement de ce que le Core suppose de Riftbound (⚖️ OP-7).
- **Hors périmètre** : toute lecture du texte d'une carte au-delà du lexique (un mot-clef est **nommé**, son effet
  n'est pas compilé — E4) ; les illustrations alternatives comme cartes distinctes ; les prix.

### E2 — Construction de deck

- **Objectif** : un deck de One Piece Card Game se construit à l'écran ou s'importe d'une liste, et le plugin dit s'il est légal selon les règles de construction du jeu et la légalité du format.
- **Critère de sortie** : `DeckLegalityInterface` est implémentée par le plugin et chaque refus cite la règle qui le fonde ; un deck se compose depuis le navigateur de cartes avec les sections du jeu ; une liste s'importe par commande, de façon idempotente.
- **Ce que l'étape contient** : les sections d'un deck du jeu et ses contraintes (`DeckCard::$section` est opaque
  côté Core) ; la légalité de deck ; l'écran de construction existant (`DeckBuildController`) rendu utilisable pour
  un second jeu — c'est là que les fuites relevées en E1 se paient ; le format de liste et sa source (⚖️ au cadrage).
- **Hors périmètre** : toute mesure du deck (E3) ; les chaînes d'un deck (`DeckChainsInterface`, après E4).

### E3 — Analyse de deck

- **Objectif** : un deck se mesure par des KPI hypergéométriques propres au plugin, situés dans une ligne de base de
  corpus suivie (`resources/deck-baseline/one_piece.json`).
- **Critère de sortie** : `DeckAnalyseInterface` implémentée ; `make db` analyse les decks qu'il importe (ADR 0162) ;
  chaque KPI cite la règle qui le fonde, dans `src/Plugin/OnePieceCardGame/document/deck-analyse/`.
- **Hors périmètre** : tout KPI qui lit un effet compilé (il attend E4).

### E4 — Compilateur

- **Objectif** : le texte de règle de chaque carte est compilé hors ligne, de façon déterministe, en connaissance
  structurée validée par un schéma versionné — le pendant du `CardAst` de Riftbound, écrit pour ce jeu.
- **Critère de sortie** : `onepiece:ast:generate` couvre le corpus ; les trois rapports (non résolu, non parsé,
  écarts) existent et leur compte est publié **par Set** ; aucun LLM, aucun texte interprété à l'exécution.
- **Hors périmètre** : l'exécution des effets (E5). **Aucune classe de `Plugin/Riftbound/Ast/` n'est réutilisée**
  (⚖️ OP-8).

### E5 — Moteur (non ouverte)

- **Objectif** : une partie de One Piece Card Game à deux joueurs se joue CPU contre CPU du Setup à la victoire, par
  les trois contrats de siège du Core, avec un état sérialisé et versionné.
- **Critère de sortie** : `onepiece:game:init` et `onepiece:game:measure` existent ; la mesure CPU contre CPU est
  reproductible par graine ; `MechanicsBacklogInterface` publie ce que le moteur ne sait pas faire, par Set ; le
  comportement par défaut du plugin est un aveu nommé (une politique simple), jamais un seuil choisi.
- **Ordre interne attendu** (comme les tasks 01 → 09 de Riftbound) : vocabulaire et contrats d'état, Setup, structure
  du tour, ressource, combat, effets et déclenchements, traitement des règles, décisions, projection et masquage.
- **Hors périmètre** : le match en plusieurs manches, tout format à plus de deux joueurs.

### E6 — Plateau (non ouverte)

- **Objectif** : un humain joue une partie contre un siège CPU dans le navigateur, sur les routes de session
  existantes.
- **Critère de sortie** : `docs/tasks/one-piece/VALIDATION.md` cochée par Raulnet ; `make js-e2e-full` vert.
- **Contrainte héritée** : le JS rend et envoie, il ne décide rien ; l'état vient du contrat `awaiting` /
  `legalActions`. **Le design existe** : la couche Ink Panel, §9 (le plateau) et §10 (le combat et les demandes) de
  sa spec — voir [§ Le design](#design).

### E7 — IA (non ouverte)

- **Objectif** : un siège CPU de One Piece décide par la chaîne à quatre étages (ADR 0163), le plugin ne fournissant
  que ses lectures, ses portes et ses plans.
- **Critère de sortie** : `PlayGameInterface` et `AnalyseGameInterface` implémentées ; un profil d'IA importé avec sa
  provenance ; la chaîne bat ou égale la politique d'aveu sur une paire de decks, écart publié.
- **Dépend de** : la fermeture de la phase 3 de Riftbound. C'est le **vrai test** de ce que la phase 3 appelle
  générique.

<a id="design"></a>
## Le design : la couche *Ink Panel*, pour le plateau en partie seul

Raulnet a fait préparer un design (2026-11-14, déposé dans `.local/design/onepiece/`, hors dépôt comme Neon Rift) :
une **planche de manga noir et blanc**, portée par un conteneur `.op-ink`. **Il n'habille que le plateau de One Piece
pendant une partie** ([ADR 0184](../../adr/0184-ink-panel-n-habille-que-le-plateau-one-piece-en-partie.md) —
Raulnet, 2026-11-15 : « *c'est un design uniquement pour OnePiece, il ne doit pas interférer avec le design de la
plateforme* », « *le design n'est utilisé que pour le board en partie* »).

- **Tout le reste est Neon Rift, pour One Piece comme pour tout jeu** : le navigateur de cartes, la fiche de carte, la
  modale d'aperçu, les decks, les règles, l'accueil, les sessions. E0, E1 et E2 ne chargent donc aucune feuille
  Ink Panel et ne copient rien de `.local/design/onepiece/`.
- **Il entre dans le dépôt avec le plateau, à l'étape E6** (non ouverte) : la feuille, les polices, les épreuves et
  la spec (`docs/getdesign-onepiece.md`, numéros de règle réécrits à points — ADR 0183). Ses §8 (la carte sur le
  plateau), §9 (le plateau) et §10 (le combat et les demandes) sont le cadrage de design de E6.
- **Trois règles de non-interférence**, à tenir par un test dès que la couche entre : la feuille n'est chargée que
  par le gabarit de partie du plugin One Piece, jamais par `base.html.twig` ni un gabarit commun ; aucune classe
  `.op-*` hors d'un conteneur `.op-ink` ; `theme-neon-rift.css`, `app.css` et les feuilles `rb-*` ne sont pas
  modifiées pour elle.
- **L'écart avec la spec, dit** : sa §6.4 habillait aussi la grille de cartes, la fiche et la modale, et sa §13
  commençait par eux ; ce n'est plus le plan. La source hors dépôt n'est pas réécrite ici.

Ce que la spec demande aux étapes d'avant le plateau, à reprendre à leur cadrage :

- **E5 (moteur)** — le vocabulaire `awaiting.kind` de la spec (douze valeurs, §10.3) est une cible de design sans
  producteur : les noms se tranchent dans le plugin. L'indiscernabilité entre « rien » et « refusé » d'un
  `[Déclenchement]` (§10.4) est une exigence que **seul le serveur** peut tenir. La puissance effective n'apparaît
  que si la projection la sert ; le front ne recalcule rien.
- **E6 (plateau)** — la géométrie est un choix du projet (double page, deux rangées par joueur), la feuille de jeu
  officielle n'ayant été lue qu'en texte ; la densité sous 1 280 px n'est pas étudiée ; `op-board-images.html` est à
  mesurer avant d'entrer dans le dépôt.

<a id="ce-que-le-jeu-demande"></a>
## Ce que ce jeu demande que le dépôt n'a jamais eu à porter

Chaque point cite la règle qui le fonde, dans les Règles complètes 1.2.1 (`document/OnePiece_Regles_completes_fr_FR.md`,
numéros à points — ADR 0183) ; la comparaison avec Riftbound est une lecture du projet, pas une règle.

- **Un Leader hors du deck, qui fixe les couleurs autorisées** : un joueur joue exactement 1 carte Leader, un deck de
  50 cartes et un deck DON!! de 10 (`5.1.2`) ; seules les couleurs figurant sur le Leader entrent au deck (`5.1.2.2`) ;
  le Leader ne quitte jamais sa zone (`3.6.3`). Une contrainte de construction que le deck ne porte pas lui-même.
- **Deux decks par joueur, dont un de ressources** : le deck DON!! (`3.3`) verse deux cartes par tour dans la zone de
  Coût (`6.4.1`, une seule au premier tour du premier joueur), et une DON!! redressée se **donne** à un Leader ou un
  Personnage (`6.5.5.1`) pour +1000 de puissance **pendant le tour de son propriétaire seulement** (`6.5.5.2`), jusqu'à
  sa phase de Recharge suivante, qui la renvoie épuisée en zone de Coût (`6.2.3`) — une ressource qui est aussi un
  modificateur.
- **La Vie est une zone secrète de cartes face cachée** (`3.10.2`), autant que la valeur de Vie du Leader (`2.9.2`,
  `5.2.1.7`) ; chaque dégât au Leader fait passer la carte du dessus en main (`7.1.4.1.1.2`). Si elle a
  [Déclenchement], son propriétaire peut la révéler et activer l'effet au lieu de la prendre (`10.1.5.1`) ; sinon elle
  entre en main **sans être révélée** (`10.1.5.2`) : l'information cachée ne devient publique que si le joueur le
  choisit.
- **Le combat est une suite de cinq étapes** — Attaque, Blocage, Contre, Dégâts, Fin du combat (`7.1.1` → `7.1.5`) —
  avec un seul [Bloqueur] par combat (`7.1.2.1`) et **une fenêtre de riposte depuis la main** : à l'étape de Contre, le
  joueur attaqué défausse des Personnages à [(Symbole) Contre] ou joue des Événements [Contre] (`7.1.3.1`). Aucune
  pile de réponses : un effet dont la fenêtre s'ouvre pendant une activation se résout après elle (`8.6.3`), le joueur
  au tour actif d'abord (`8.6.1`). Le modèle de fenêtre de Riftbound (Chain, Showdown) ne se transpose pas.
- **Deux façons de perdre** : un dégât au Leader sans carte de Vie, ou un deck vide (`1.2.1.1.1`, `1.2.1.1.2`), lues au
  traitement des règles suivant (`1.2.2`, chapitre `9`).
- **La légalité de construction** que le règlement porte est une limite de 4 exemplaires par **numéro de carte**
  (`5.1.2.3`), qu'un effet de carte peut remplacer (`5.1.2.4`). **Les trois états** — interdite, restreinte en nombre
  d'exemplaires, paire interdite — ne viennent **pas** des Règles complètes mais de la liste officielle
  ([page officielle](https://en.onepiece-cardgame.com/rules/restriction)).

<a id="arbitrages"></a>
## ⚖️ du chantier — tranchés sur leur recommandation le 2026-11-14 (ADR 0178)

**OP-1 — Les noms.** Chantier `one-piece`, slug de jeu `one_piece`, répertoire **`src/Plugin/OnePieceCardGame/`**
(le nom du jeu en entier, comme `CyberpunkTCG` — [ADR 0179](../../adr/0179-le-plugin-one-piece-vit-dans-src-plugin-onepiececardgame.md),
qui amende l'ADR 0178 sur ce seul point), préfixe de commande et valeur de `GAME=` `onepiece`, outillage
`tools/rules/onepiece/`, classes préfixées `OnePiece`, entité `CardOnePiece`, table `card_one_piece`.

**OP-2 — L'ordonnancement avec la phase 3.** La roadmap dit « phase 6 : à commencer uniquement quand Riftbound est
stable et testé », et la règle est un seul agent à la fois. **Une exception écrite en ADR, bornée à E0 → E2** ; une
task `one-piece` ne part que lorsque le fil `phase-3` attend Raulnet ou entre deux étapes ; jamais deux agents. Le
moteur (E5) et la suite attendent la fermeture de la phase 3.

**OP-3 — Jusqu'où valider.** **E0, E1, E2 ouvertes** ; E3 → E7 restent décrites ici et chacune se décide à la
fermeture de la précédente, par un ADR. Raison : le coût du compilateur et du moteur de Riftbound (plus de deux cents
tasks) ne s'estime pour un second jeu qu'après avoir lu son règlement et compté son corpus.

**OP-4 — Le document du règlement, et sa langue.** Raulnet a déposé le document le 2026-11-14 :
`.local/one_piece_rule_comprehensive.pdf`, « ONE PIECE CARD GAME - Règles complètes », **version 1.2.1, dernière mise
à jour 28/08/2026**, 30 pages, **en français**. Mesuré sur son extraction texte : onze chapitres, une numérotation à
tirets dans le PDF (`1-2-1-1-1.`, réécrite à points dans notre markdown — ADR 0183) jusqu'à six niveaux, 480 entrées numérotées, aucune « partie » au-dessus des chapitres — donc
un troisième format de parseur, et un document court (Riftbound en compte 2 445).
**`fr_FR` est la langue de référence de ce jeu**, puisque c'est le document que Raulnet lit et dépose, à condition
que le corpus de E1 soit pris en français lui aussi (un mot-clef s'écrit `[Bloqueur]` ici, `[Blocker]` en anglais) ;
la version anglaise de la même révision peut entrer plus tard comme seconde locale de `game_rule_texts`, sans rien
restructurer. Si le corpus français se révèle incomplet à la mesure de OP-5, la référence bascule sur l'anglais
**avant** E1, pas après.

**OP-5 — La source des cartes.** Aucune API officielle connue ; il y a la liste de cartes du site officiel et des
jeux de données communautaires. Non tranchée ici — la première task de E1 (V0) **mesure** deux sources sur un Set
(complétude, stabilité des identifiants, texte exact, disponibilité en français) et l'ADR suit la mesure. Les images
restent hors dépôt, comme celles de Riftbound.

**OP-6 — La légalité à trois états.** `.agent/database.md` dit que `card_legality` gagnera un état « le jour où un
document le définit » : ce jour arrive avec ce jeu. Une task V1 de E1 fait évoluer le **Core** (état restreint avec
son nombre, paire interdite) par version + ADR, et Riftbound n'en voit rien.

**OP-7 — Ce que le Core suppose de Riftbound.** Un second jeu réel est la première occasion de le mesurer. Une task
V0 en tête de E1, sans code — recenser dans `src/Core/`, `src/Api/`, `src/Controller/` et `templates/` ce qui suppose
Riftbound (une zone, une ressource, un mode), et publier la liste ; chaque fuite devient une task de l'étape qui la
rencontre, jamais une correction en passant. **Deux sont déjà connues et tombent dans E0** : la locale `en_EN` que
`/rules` sert en dur, et la grammaire des renvois (`rule N.N`) que le Core porte à la place des plugins.

**OP-8 — Le compilateur ne partage rien.** ADR 0064 interdit de rendre un outil de Riftbound « compatible ». Le
compilateur (E4) s'écrit dans le plugin, et **les duplications se relèvent** ; ce qui se révèle identique dans les
deux jeux ne monte au Core, par contrat, qu'après E4, sur la liste relevée — pas par anticipation.

**OP-9 — Le périmètre de jeu.** Le format standard à deux joueurs, une manche, comme le moteur de Riftbound (Duel 1v1
seul). La rotation par blocs, si le règlement de tournoi en définit une, est une question de format, donc de
`card_legality`, et se lit en E1.

<a id="validation"></a>
## Ce que la validation a déclenché

Raulnet, 2026-11-14 : « *ok pour les recommandations, tu peux cadrer E0* ». Écrits le même jour : l'ADR 0178, les
README de E0, E1 et E2 et les onze fiches de E0. E1 et E2 se cadrent en fiches au moment de les démarrer.

**`.agent/roadmap.md` n'est pas touchée** (Raulnet, 2026-11-14 : « *Gardons la roadmap actuelle pour l'IA du jeu
Riftbound et créons une nouvelle roadmap pour OnePiece* ») : elle reste celle de Riftbound, et ce fichier est celle
de One Piece. Les tables de doctrine (`CLAUDE.md` racine, `.agent/plugin.md`, `.agent/database.md`) ne reçoivent
leur ligne qu'à la livraison qui la rend vraie — la 5.2 de E0.

## Hors périmètre du chantier, nommé

- Tout autre jeu de la phase 6 (Magic, Flesh and Blood, Cyberpunk TCG) : ce chantier n'est pas « la phase 6 ».
- Le scripting Lua (`.agent/lua.md`) : la couche n'existe pour aucun jeu.
- Le jeu en ligne, le classement, les collections et les prix.
- Toute modification de Riftbound : un besoin qui y mène est une fuite du Core (⚖️ OP-7) et se traite comme telle.
