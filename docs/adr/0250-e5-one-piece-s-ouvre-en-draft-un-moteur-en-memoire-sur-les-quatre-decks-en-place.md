# ADR 0250 — E5 de One Piece s'ouvre en Draft : un moteur en mémoire, sur les quatre decks en place

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *Ok, maintenant tu as asser délément pour continuer* », après lecture de `CADRAGE.md` et ses corrections sur le tampon de paiement) — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/README.md` (dix-neuf fiches cadrées le même jour)

## Contexte

Raulnet a ouvert le moteur sans attendre la fin de l'AST ([ADR 0223](0223-le-moteur-one-piece-commence-en-draft-sur-les-decks-en-place-pendant-que-l-ast-se-termine.md)) et posé avant tout snapshot la règle du paiement et du don
([ADR 0224](0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md)). Le cadrage de E5 proposait onze ⚖️ ; Raulnet en a corrigé deux — le tampon est au serveur
et visible des deux joueurs, la demande `pay` de la spec du plateau reste — puis a validé.

## Décision

E5 s'ouvre en Draft sur les recommandations E5-1 à E5-11 du cadrage, telles que corrigées : un moteur en mémoire, sous
`src/Plugin/OnePieceCardGame/Game/`, qui joue d'abord une partie entière sans aucun effet de carte, puis exécute les
effets des quatre decks en place, verbe après verbe.

## Conséquences

- Le numéro de cet ADR ouvre le bloc `0250` → `0274` réservé au moteur ; l'AST prend `0225` → `0249` (E5-11).
- Le Draft n'implémente pas les trois contrats de siège du Core, n'a ni table ni route ni écran, et n'entre pas dans
  `make db` : en sortir est un ADR.
- Le critère de sortie de la roadmap (`onepiece:game:init`, `onepiece:game:measure`, le backlog des mécaniques) est
  celui de l'étape, pas du Draft ; le Draft se mesure par sa fiche `5.1`.
- L'autre session traite d'abord les cartes des decks qui gardent un reste à l'AST ; la fiche `0.1` en donne la liste.

## Corps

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

## Origine

`docs/tasks/one-piece/E5-moteur/CADRAGE.md`, sections `#a-trancher` et `#decoupage`, commit `3d8b83b9`.
