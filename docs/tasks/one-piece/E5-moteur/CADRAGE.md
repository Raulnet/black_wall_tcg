# One Piece — E5 : cadrage proposé du moteur, en Draft

**Chantier :** one-piece · **Étape :** E5 · **Statut :** validé par Raulnet le 2026-11-17 ([ADR 0250](../../../adr/0250-e5-one-piece-s-ouvre-en-draft-un-moteur-en-memoire-sur-les-quatre-decks-en-place.md)) · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E5, [ADR 0223](../../../adr/0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md), [ADR 0224](../../../adr/0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)

Les recommandations ci-dessous sont prises ; les fiches sont dans ce dossier. Les numéros de règle sont ceux des
Règles complètes 1.2.1 du dépôt, à points.

## Pourquoi maintenant, et pourquoi en Draft

<a id="pourquoi"></a>

Le compilateur lit le texte de 2 045 cartes sur 2 648, et rien ne lit ses artefacts hormis des rapports. Un moteur est
le premier lecteur qui **exécute** : c'est lui qui dira si l'AST porte ce qu'il faut. Raulnet l'ouvre donc sans
attendre que chaque Set soit couvert (ADR 0223), sur les decks déjà en place, pendant qu'une autre session termine
l'AST. « Draft » dit que ce premier moteur sert à apprendre : il peut être réécrit ou jeté.

## Ce que les decks en place demandent

<a id="perimetre"></a>

Mesuré le 2026-11-17 sur les quatre listes réelles de `Resources/Decks/` et les artefacts de `main` : **64 numéros
distincts**, 51 traités au registre, 13 avec un reste (nommés un par un par `make onepiece-ast-ledger`). Les deux listes
de démonstration ne nomment aucun numéro lisible par ce comptage.

| ce que les 64 cartes impriment | compte |
|---|---|
| effets par catégorie | 56 automatiques, 27 permanents, 26 d'activation, 4 de remplacement, 1 sans catégorie |
| fenêtres | `on_play` 32, `activate_main` 17, `counter` 5, `on_ko` 5, `main` 4, `on_opponents_attack` 2, `when` 2, `when_attacking` 1 |
| mots-clefs d'effet | `trigger` 15, `blocker` 6, `rush` 1, `banish` 1 |
| coûts d'effet | défausser 17, épuiser 11, `DON!! −X` 8 |
| verbes | `add` 27, `draw` 20, `play` 14, `ko` 10, `trash` 10, `rest` 9, `look_at` 7, `reveal` 7, `give_modifier` 6, `place` 5, `set_active` 4, `activate` 4, `negate` 5, `attack` sous `cannot` 2, `return` 2, `choose` 1, `give_don` 1, `ko` / `leave` sous `cannot` 2 |
| prédicat seul | `gains` 22 |

C'est le plafond du premier moteur : huit fenêtres, une vingtaine de verbes. Ces decks touchent quatorze Sets, surtout
récents (`OP-17`, `EB-05`, `OP15-EB04`) ; **l'autre session traite d'abord les treize cartes à reste de ces decks**,
avant de reprendre les Sets dans l'ordre du sélecteur.

## Le jeu, tel que le règlement le pose

<a id="jeu"></a>

- **Ce qu'un joueur apporte** : un Leader, un deck de 50 cartes, un deck DON!! de 10 (`5.1.2`). Le Leader ne quitte
  jamais sa zone.
- **Neuf zones par joueur** (`3.2` → `3.10`) : deck, deck DON!!, main, Défausse, zone du Leader, de Personnage (cinq
  cartes au plus), de Lieu (une), de Coût, de Vie. Deck, main et Vie sont cachés ; la Vie est une pile ordonnée.
- **La mise en place** (`5.2.1`) : mélanger, poser le Leader, désigner qui choisit de jouer premier ou second, piocher
  cinq cartes, **une** repioche possible de toute la main, le premier joueur d'abord, puis poser face cachée autant de
  cartes de Vie que la valeur du Leader.
- **Cinq phases par tour** (`6.1.1`) : Recharge (les DON!! données reviennent épuisées, puis tout se redresse),
  Pioche (pas au premier tour du premier joueur), DON!! (deux cartes, une au premier tour du premier joueur),
  Principale, Fin.
- **Quatre actions de phase Principale**, dans l'ordre et le nombre qu'on veut (`6.5.2`) : jouer une carte, activer un
  effet, donner des DON!!, combattre. Pas de combat au premier tour de chaque joueur (`6.5.6.1`) ; une carte jouée
  n'attaque pas le tour où elle arrive (`3.7.4`), sauf `[Rush]`.
- **Le combat est une suite de cinq étapes** (`7.1.1` → `7.1.5`) : Attaque, Blocage (un seul `[Blocker]`), Contre
  (le joueur attaqué défausse des Personnages à Contre ou joue des Événements `[Counter]`, autant qu'il veut), Dégâts,
  Fin. À chaque étape, une carte qui a changé de zone envoie à la Fin du combat.
- **Aucune pile de réponses** : un effet dont la fenêtre s'ouvre pendant une résolution attend la fin de celle-ci
  (`8.6.3`), le joueur au tour actif résout d'abord (`8.6.1`).
- **Deux défaites** (`9.2.1`) : un dégât au Leader sans carte de Vie, ou un deck vide ; lues au traitement des règles,
  qui s'applique aussitôt, même au milieu d'une action (`9.1.2`).

## Ce que Riftbound a appris, posé ici avant le premier fichier

<a id="lecons"></a>

1. **Un geste de ressource n'est pas un fait** (ADR 0224, d'après l'ADR 0175 de Riftbound). Le paiement en cours vit
   dans un tampon du serveur, visible des deux joueurs et jamais sauvegardé ; quand le paiement est effectué, le tampon
   est vidé et le paiement s'écrit avec le jeu de la carte ; **donner une DON!! est une action**, elle est consignée.
2. **La mécanique applique, la décision choisit, un service arbitre** (ADR 0065) : le moteur ne contient aucune
   préférence, une politique ne contient aucune règle.
3. **Un périmètre suit la règle, jamais un nœud de l'AST** : une task de moteur se nomme par l'étape du règlement
   qu'elle écrit (`7.1.3`, l'étape de Contre), pas par le verbe qu'elle exécute.
4. **Le moteur n'écrit rien par carte** : il exécute ce que l'artefact dit. Une carte qu'il ne sait pas exécuter est un
   manque nommé — de l'AST ou du moteur —, jamais un cas particulier dans le code.
5. **Ce que le moteur ne sait pas faire se compte au grain de la capacité**, dès la première partie, pas après coup.
6. **L'écran rend et envoie, il ne décide rien** : `awaiting` et `legalActions` sortent du moteur dès le Draft, pour
   que le plateau de E6 se branche sans que le moteur change de forme.

## ⚖️ à trancher

<a id="a-trancher"></a>

- **E5-1 — Ce que « Draft » veut dire.** Recommandation : aucun contrat stable. Pas de table, pas de route, pas
  d'écran, rien dans `make db`, aucune version d'état promise ; le moteur tourne **en mémoire**, lancé par une
  commande, et écrit sa trace dans `var/`. Il garde les gardes du dépôt (tests, `stan`, conventions de taille, aucune
  classe d'un autre plugin). Il sort du Draft par un ADR, le jour où il implémente les trois contrats de siège du Core.
- **E5-2 — Le répertoire et l'annotation.** Recommandation : `src/Plugin/OnePieceCardGame/Game/`, chaque classe
  portant un attribut `#[Draft]` du plugin, et un garde testé : rien hors de ce répertoire n'importe une classe
  `#[Draft]`. L'annotation est ainsi lisible par un outil, pas seulement par un lecteur.
- **E5-3 — Le fait enregistré et le tampon.** Tranché par l'ADR 0224 : le tampon est **au serveur**, il tient le
  paiement en cours, il est rendu aux **deux** sièges à chaque appel pour que l'écran l'affiche, et il n'entre ni dans
  un snapshot ni dans le journal ; le paiement effectué, il est vidé et le fait s'écrit. Recommandation pour le reste :
  un fait est **une action d'un siège avec ce qu'elle a coûté** — jouer telle carte en épuisant *n* DON!!, activer tel
  effet avec son coût, donner des DON!!, attaquer telle cible, bloquer, contrer, répondre à une demande, finir la
  phase. Les DON!! étant interchangeables, le paiement enregistré est un **nombre**. Le tampon est un état transitoire
  de la partie, hors des snapshots : un champ de la partie en cours dans le Draft, un emplacement volatil sans
  historique à la sortie du Draft. Un geste du tampon se vérifie comme une action et se défait tant que le paiement
  n'est pas effectué.
- **E5-4 — Le grain du don.** Le règlement place une DON!! à la fois et en permet autant qu'on veut (`6.5.5.1`,
  `6.5.5.3`). Recommandation : un fait par appel, « donner *n* DON!! à telle carte ».
- **E5-5 — Ce que l'état stocke.** Recommandation : seulement ce que rien ne redérive — les zones dans leur ordre,
  l'état redressé / épuisé de chaque carte, les DON!! données et à qui, le tour, la phase, l'étape du combat, les effets
  en cours avec leur durée, la demande en attente, la graine. **La puissance ne se stocke pas** : elle se recalcule à
  chaque lecture (puissance imprimée, DON!! données pendant le tour de leur propriétaire `6.5.5.2`, effets en cours).
- **E5-6 — Le hasard.** Recommandation : une graine par partie, qui fixe les mélanges et le tirage du premier joueur ;
  même graine, même partie, octet pour octet. Aucune autre source de hasard.
- **E5-7 — L'information cachée.** Le Draft joue CPU contre CPU sur l'état complet. Recommandation : l'état garde dès
  maintenant l'identité et l'ordre des cartes cachées, pour qu'une projection par siège soit une **fonction de plus**
  et non une réécriture ; la projection elle-même, et l'indiscernabilité d'un `[Trigger]` refusé (`10.1.5.2`), se
  livrent avec le plateau (E6).
- **E5-8 — Une carte dont un effet n'est pas exécutable.** Deux causes distinctes : l'AST ne l'a pas lu (reste du
  registre), ou le moteur ne sait pas encore l'exécuter. Recommandation : la carte **se joue**, l'effet ne s'exécute
  pas, et chaque effet sauté est écrit dans la trace avec sa cause — une partie dit toujours ce qu'elle n'a pas fait.
  Écarté : refuser le deck (plus rien ne tournerait) ; ignorer en silence.
- **E5-9 — La première politique de siège.** Recommandation : un aveu nommé, `random_legal` — une action légale tirée
  à la graine, sans aucune préférence. Elle suffit à faire tourner des parties et ne prétend rien. Toute heuristique
  attend E7.
- **E5-10 — Le vocabulaire des demandes.** La spec du plateau (`.local/design/onepiece/`, §10.3) propose douze
  `awaiting.kind`. Recommandation : les reprendre tous comme cible, **`pay` compris** — régler un coût est une demande
  du serveur, et le tampon est ce que l'écran affiche pendant qu'elle est ouverte (ADR 0224). L'enum du plugin fait
  foi.
- **E5-11 — Deux sessions dans le même dépôt.** Recommandation : aucun fichier de code partagé (`Game/` d'un côté,
  `Ast/` de l'autre) ; chaque session merge en rebasant et régénère les index ; les numéros d'ADR se prennent par
  blocs — `0225` → `0249` pour l'AST, `0250` → `0274` pour le moteur — ; `.claude/SUIVI.md` reçoit une ligne par
  session. Quand le moteur trouve un manque de l'AST, il l'écrit dans son rapport ; l'autre session le lit, elle ne
  reçoit pas de fichier modifié.

## Découpage proposé

<a id="decoupage"></a>

Par vagues ([ADR 0167](../../../adr/0167-une-task-est-un-service-numerote-dans-sa-vague.md)), une task par étape du
règlement. Le moteur joue une partie entière **sans aucun effet de carte** avant d'en exécuter un seul : c'est le
premier jalon, et il se mesure.

| fiche | ce qu'elle livre | règle |
|---|---|---|
| `0.1` | ce que les quatre decks demandent, carte par carte : fenêtres, verbes, coûts, mots-clefs, restes de l'AST — la liste de travail des deux sessions | — |
| `1.1` | le vocabulaire et l'état : zones, instance de carte, les quatre états d'une DON!!, l'attribut `#[Draft]` et son garde | `3.1` → `3.10` |
| `1.2` | le fait enregistré et le tampon de paiement : leurs formes, ce que les deux sièges voient du tampon, quand il se vide | `2.7`, `6.5.5` |
| `1.3` | les demandes et les actions légales : l'enum des `awaiting.kind`, la forme d'une action | — |
| `2.1` | la mise en place, repioche comprise | `5.2.1` |
| `2.2` | le tour : Recharge, Pioche, DON!!, Fin, et le changement de joueur | `6.2`, `6.3`, `6.4`, `6.6` |
| `2.3` | jouer une carte en la payant : Personnage, Lieu, la limite de cinq Personnages | `6.5.3`, `2.7`, `3.7`, `3.8` |
| `2.4` | donner des DON!! | `6.5.5`, `6.2.3` |
| `2.5` | le combat en cinq étapes, sans effet : attaque, cible, dégâts, K.O., carte de Vie prise | `7.1` |
| `2.6` | le traitement des règles et les deux défaites | `9`, `1.2` |
| `3.1` | la puissance dérivée et les effets en cours avec leur durée | `6.5.5.2`, `6.6.1` |
| `3.2` | l'exécuteur : lire un effet de l'artefact, l'ordre de résolution, la fenêtre `on_play` et les verbes de pioche, d'ajout, de défausse | `8.6` |
| `3.3` | les mots-clefs d'effet des decks : `[Blocker]`, `[Rush]`, `[Trigger]`, `[Banish]` | `10.1` |
| `3.4` | les coûts d'effet et `[Activate: Main]` | `8.3` |
| `3.5` | l'étape de Contre : le symbole Contre et les Événements `[Counter]` | `7.1.3` |
| `3.6` | les verbes restants des decks, un par un dans l'ordre de leur poids, et les cibles à choisir | — |
| `4.1` | `onepiece:game:draft` : une partie à la graine, la politique `random_legal`, la trace dans `var/` | — |
| `4.2` | le rapport de ce qu'une partie n'a pas exécuté, par cause — AST ou moteur — et par carte | — |
| `5.1` | la mesure : N parties sur les quatre decks — combien se terminent, par quelle défaite, combien de faits par partie, la taille d'un état, la part d'effets sautés | — |

Lancement : `0.1` ; `1.1` ; `1.2` ‖ `1.3` ; `2.1` → `2.6` dans l'ordre ; **jalon : une partie sans effets se termine** ;
puis la vague 3, `4.1`, `4.2`, `5.1`.

## Ordre de grandeur, dit franchement

<a id="ordre-de-grandeur"></a>

Dix-neuf fiches pour un moteur qui joue quatre decks, avec une partie de leurs effets. Le moteur de Riftbound a
demandé plus de deux cents tasks ; celui-ci part d'un règlement cinq fois plus court et sans pile de réponses, mais
l'exécution des effets grossira comme là-bas, verbe après verbe. Les fiches de la vague 3 sont celles dont le nombre
n'est pas promis.

## Hors périmètre proposé

<a id="hors-perimetre"></a>

La base, les routes, le plateau (E6) ; toute décision au-delà de `random_legal` (E7) ; la projection par siège ; le
match en plusieurs manches ; les cartes hors des quatre decks ; les trois contrats de siège du Core, qui sont la sortie
du Draft ; toute classe de `src/Plugin/Riftbound/`.
