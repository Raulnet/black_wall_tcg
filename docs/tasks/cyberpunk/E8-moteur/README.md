# Cyberpunk — E8 : Moteur

**Chantier :** cyberpunk · **Étape :** E8 · **Source :** [`ROADMAP.md`](../ROADMAP.md#etapes) § E8, [ADR 0661](../../../adr/0661-cyberpunk-et-one-piece-recoivent-une-ia-cyberpunk-commence-par-son-moteur-et-le-demarrage-d-une-partie.md), [ADR 0662](../../../adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md), [ADR 0663](../../../adr/0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md), [ADR 0664](../../../adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)

Gabarit : [`.claude/DECOUPAGE.md`](../../../../.claude/DECOUPAGE.md#gabarit-readme-etape). Ce README est tenu par Fable ; l'index [`docs/tasks/INDEX.md`](../../INDEX.md) se génère depuis lui et les en-têtes des tasks.

## Objectif

> une partie de Cyberpunk TCG à deux joueurs se démarre sur deux listes de decks importées, puis se joue CPU contre CPU de la mise en place à la victoire, avec un état sérialisé et versionné.

*Recopié mot pour mot de la feuille de route du chantier.*

## Critère de sortie

> `cyberpunk:game:init` et `cyberpunk:game:measure` existent ; la mesure CPU contre CPU est reproductible par graine, jets de dés compris ; `MechanicsBacklogInterface` publie ce que le moteur ne sait pas faire, par Set ; le comportement par défaut du plugin est un aveu nommé (une politique simple), jamais un seuil choisi.

*Recopié mot pour mot de la feuille de route du chantier.* **Ce critère est celui de l'étape, pas du palier A** : le
palier A se ferme sur sa fiche `5.1` — une partie démarrée, enregistrée, arrivée au début du premier tour.

**Étape fermée le 2026-12-13** : 58 tasks livrées sur 58, registre du moteur à 201 lignes exécutées sur 201, backlog vide, 64 parties rejouées à l'octet ([5.3](5.3-la-mesure-de-cloture.md)). Rejoué sur `main` : `make js-e2e-full` à `abf2a7792`, 322 verts, 1 rouge en 1,5 h — `session-drag.spec.js:272` (Riftbound, « taper puis poser sur sa Base joue la carte »), le rouge connu, rejoué seul et rouge encore ; `make test SUITE=core` 5 462 tests, 1 erreur connue (`HomeConsoleTest::test_the_engine_line_lands_on_the_table_that_breaks_it_down`, `var/effects-coverage-run.json` absent), mémoire 511 Mo sur 512 ; `make test SUITE=engine` 5 012 OK, 184 308 assertions, 51 min — ces deux suites jouées pendant les merges de E9/5.10 et 5.11, qui ne touchent aucun PHP. Restent ouverts, hors moteur : les 53 doutes de règle de la 5.3, à trancher par Raulnet un par un.

## Tasks

Quinze tasks cadrées par Fable le 2026-12-08 (douze, puis la 2.4 et la 4.5, puis la 1.1.1 sur les réponses de Raulnet aux doutes de la 1.1 — [ADR 0666](../../../adr/0666-un-de-de-gig-au-fixer-montre-sa-valeur-maximale.md), [ADR 0665](../../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) : le **palier A, démarrer une partie** — le chapitre `07` du règlement,
de deux decks importés au début du premier tour. **Le palier B, jouer sans effet de carte** — les chapitres `01`,
`08` et `09` —, est cadré le 2026-12-09 en treize tasks ajoutées à ces vagues sans rien renuméroter (ADR 0688 à 0693).
**Le palier C, exécuter les effets de carte** — le chapitre `10` et les mots-clefs du `11` —, est cadré le 2026-12-10
en vingt tasks, sur tout le corpus, Set par Set (ADR 0697 à 0699).

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-vocabulaire-et-l-etat.md) | Le vocabulaire et l'état | V1 |
| [1.1.1](1.1.1-un-de-au-fixer-montre-sa-valeur-maximale.md) | Un dé au Fixer montre sa valeur maximale | V1 |
| [1.2](1.2-les-demandes-et-les-actions-legales.md) | Les demandes et les actions légales | V1 |
| [1.3](1.3-le-contrat-d-etat-1-0.md) | Le contrat d'état 1.0 | V1 |
| [1.4](1.4-le-tour-dans-l-etat-et-le-contrat-1-1.md) | Le tour dans l'état, et le contrat 1.1 | V1 |
| [1.5](1.5-les-demandes-et-les-actions-du-tour.md) | Les demandes et les actions du tour | V1 |
| [1.6](1.6-le-cardast-en-partie-et-le-registre-du-moteur.md) | Le CardAst en partie et le registre du moteur | V1 |
| [1.7](1.7-les-effets-dans-l-etat-et-le-contrat-1-5.md) | Les effets dans l'état, et le contrat 1.5 | V1 |
| [1.8](1.8-les-demandes-d-effet.md) | Les demandes d'effet | V1 |
| [2.1](2.1-le-hasard-tire-de-la-graine.md) | Le hasard tiré de la graine | V2 |
| [2.2](2.2-le-deck-d-une-partie.md) | Le deck d'une partie | V2 |
| [2.2.1](2.2.1-la-limite-d-exemplaires-compte-le-sideboard.md) | La limite d'exemplaires compte le sideboard | V2 |
| [2.3](2.3-la-mise-en-place.md) | La mise en place | V2 |
| [2.3.1](2.3.1-les-legends-se-depensent-apres-les-mulligans.md) | Les Legends se dépensent après les mulligans | V2 |
| [2.4](2.4-la-partie-declaree.md) | La partie déclarée | V2 |
| [2.5](2.5-les-caracteristiques-d-une-carte-en-partie.md) | Les caractéristiques d'une carte en partie | V2 |
| [2.6](2.6-la-start-phase.md) | La Start Phase | V2 |
| [2.7](2.7-payer-vendre-et-appeler-une-legend.md) | Payer, vendre et appeler une Legend | V2 |
| [2.8](2.8-jouer-une-carte.md) | Jouer une carte | V2 |
| [2.9](2.9-l-attaque.md) | L'attaque | V2 |
| [2.10](2.10-la-fin-du-tour-l-overtime-et-la-fin-de-partie.md) | La fin du tour, l'overtime et la fin de partie | V2 |
| [2.11](2.11-la-partie-declaree-joue-un-tour.md) | La partie déclarée joue un tour | V2 |
| [2.12](2.12-la-file-des-effets-en-attente-et-l-executeur.md) | La file des effets en attente et l'exécuteur | V2 |
| [2.13](2.13-les-declencheurs-a-mot-clef.md) | Les déclencheurs à mot-clef | V2 |
| [2.14](2.14-les-verbes-de-la-main-et-du-deck.md) | Les verbes de la main et du deck | V2 |
| [2.15](2.15-la-power-derivee-les-effets-a-duree-et-les-verbes-du-terrain.md) | La Power dérivée, les effets à durée et les verbes du terrain | V2 |
| [2.16](2.16-les-verbes-des-gigs.md) | Les verbes des Gigs | V2 |
| [2.17](2.17-les-textes-de-program-et-les-choix.md) | Les textes de Program et les choix | V2 |
| [2.18](2.18-les-declencheurs-ecrits-en-clair.md) | Les déclencheurs écrits en clair | V2 |
| [2.19](2.19-les-effets-actives-et-leurs-couts.md) | Les effets activés et leurs coûts | V2 |
| [2.20](2.20-les-effets-persistants.md) | Les effets persistants | V2 |
| [2.21](2.21-les-remplacements.md) | Les remplacements | V2 |
| [2.22](2.22-les-mots-clefs-d-effet.md) | Les mots-clefs d'effet | V2 |
| [2.23](2.23-le-corpus-entier.md) | Le corpus entier | V2 |
| [2.23.1](2.23.1-les-formes-des-verbes-ecrits.md) | Les formes des verbes écrits | V2 |
| [2.23.2](2.23.2-l-attaque-par-un-effet-et-les-interdictions-a-duree.md) | L'attaque par un effet et les interdictions à durée | V2 |
| [2.23.3](2.23.3-les-evenements-et-les-conditions-restants.md) | Les événements et les conditions restants | V2 |
| [2.23.4](2.23.4-les-persistants-et-les-remplacements-restants.md) | Les persistants et les remplacements restants | V2 |
| [2.23.5](2.23.5-la-destination-d-un-program-et-la-memoire-d-un-gear.md) | La destination d'un Program et la mémoire d'un Gear | V2 |
| [2.23.6](2.23.6-un-effet-n-offre-que-les-cartes-payables.md) | Un effet qui fait jouer en payant n'offre que les cartes payables | V2 |
| [2.23.7](2.23.7-le-defeated-d-un-gear-se-lit-sur-son-porteur-vaincu.md) | Le {Defeated} d'un Gear se lit sur son porteur vaincu | V2 |
| [2.23.8](2.23.8-spend-a-rival-unit-offre-toute-unit-rivale.md) | « Spend a rival Unit » offre toute Unit rivale | V2 |
| [2.23.9](2.23.9-une-legend-sur-le-field-est-aussi-une-unit.md) | Une Legend sur le field est aussi une Unit | V2 |
| [2.23.10](2.23.10-le-quick-d-une-legend-du-legends-area-s-offre-en-react-step.md) | Le {Quick} d'une Legend du Legends area s'offre en React Step | V2 |
| [2.23.11](2.23.11-le-quick-d-un-gear-equipe-a-une-legend-du-legends-area-s-offre-en-react-step.md) | Le {Quick} d'un Gear équipé à une Legend du Legends area s'offre en React Step | V2 |
| [2.23.12](2.23.12-river-ward-s-active-sans-gear-jouable-en-main.md) | River Ward s'active sans Gear jouable en main | V2 |
| [2.23.13](2.23.13-un-remplacement-dont-la-carte-a-quitte-le-jeu-ne-s-offre-plus.md) | Un remplacement dont la carte a quitté le jeu ne s'offre plus | V2 |
| [3.1](3.1-la-politique-d-aveu-de-la-mise-en-place.md) | La politique d'aveu de la mise en place | V3 |
| [3.2](3.2-la-politique-d-aveu-du-tour.md) | La politique d'aveu du tour | V3 |
| [3.3](3.3-baseline-devant-les-effets.md) | `baseline` devant les effets | V3 |
| [4.1](4.1-creer-une-partie.md) | Créer une partie | V4 |
| [4.1.1](4.1.1-new-game-est-masque-pour-cyberpunk.md) | « New game » est masqué pour Cyberpunk | V4 |
| [4.2](4.2-avancer-et-repondre.md) | Avancer et répondre | V4 |
| [4.3](4.3-la-projection-par-siege.md) | La projection par siège | V4 |
| [4.3.1](4.3.1-la-nature-de-la-demande-de-l-autre-siege-est-publique.md) | La nature de la demande de l'autre siège est publique | V4 |
| [4.4](4.4-cyberpunk-game-init.md) | `cyberpunk:game:init` | V4 |
| [4.5](4.5-les-parties-de-fixture.md) | Les parties de fixture | V4 |
| [4.6](4.6-avancer-repondre-et-projeter-un-tour.md) | Avancer, répondre et projeter un tour | V4 |
| [4.7](4.7-les-parties-de-fixture-du-tour.md) | Les parties de fixture du tour | V4 |
| [4.8](4.8-les-demandes-d-effet-par-les-routes.md) | Les demandes d'effet par les routes | V4 |
| [4.9](4.9-les-parties-de-fixture-des-effets.md) | Les parties de fixture des effets | V4 |
| [4.10](4.10-le-backlog-des-mecaniques-par-set.md) | Le backlog des mécaniques, par Set | V4 |
| [5.1](5.1-la-mesure-du-palier-a.md) | La mesure du palier A | V5 |
| [5.2](5.2-la-mesure-d-une-partie-entiere.md) | La mesure d'une partie entière | V5 |
| [5.3](5.3-la-mesure-de-cloture.md) | La mesure de clôture | V5 |

**Ordre de lancement** : 1.1 ; puis 1.2 ; puis 1.1.1 ; puis 1.3 ‖ 2.1 ‖ 2.2 ‖ 3.1 (deux agents de front au plus) ; puis 2.3 ; puis
2.4 ‖ 4.1 ; puis 4.2 ; puis 4.3 ‖ 4.4 ‖ 4.5 (deux de front au plus) ; puis 5.1. Puis, sur les réponses de Raulnet du 2026-12-09 aux doutes de la 5.1
(ADR 0672 à 0687) : 2.2.1 ‖ 2.3.1 ; puis 4.1.1 ‖ 4.3.1. **Palier B** : 1.4 ; puis 1.5 ; puis 2.5 ‖ 3.2 ; puis 2.6 ; 2.7 ; 2.8 ;
2.9 ; 2.10, une à la fois (chacune écrit dans le même moteur) ; puis 2.11 ‖ 5.2 ; puis 4.6 ; puis 4.7. **Palier C** : 1.6 ; 1.7 ;
1.8 ; 3.3 ; puis 2.12 à 2.23, une à la fois (chacune écrit dans le même exécuteur) ; puis les cinq lots que la 2.23 a nommés, 2.23.1 à 2.23.5, une à la fois ; puis 4.8 ‖ 4.10 ; puis 2.23.6 ; puis 4.9 ; puis 5.3. **Après la clôture**, sur deux réponses de Raulnet du 2026-12-13 (ADR 0798, ADR 0803, ADR 0802, ADR 0801) : 2.23.7 ; puis 2.23.8 ; puis 2.23.9 ; puis 2.23.10 ; puis 2.23.11 ; puis 2.23.12 (ADR 0810, ADR 0811) ; puis 2.23.13, le défaut trouvé par la fiche E11/4.2.

<a id="tests"></a>
**Les tests** ([ADR 0665](../../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) — Cyberpunk prend dès le départ la forme que One Piece n'a trouvée qu'après coup :

- **le moteur pur se teste sans base** : c'est là que vit l'essentiel des tests, et c'est ce qui les garde courts ;
- **une position s'atteint par une partie déclarée** (2.4), jamais en rejouant une partie à graine jusqu'à elle ;
- **un seul test joue la mise en place entière par les routes** ; les autres tests fonctionnels partent d'un point ;
- **une position utile à l'écran est une partie de fixture enregistrée** (4.5), recopiée une fois par worker ; chaque
  palier enregistre les siennes au moment où il les rend atteignables ;
- **la suite e2e de Cyberpunk se joue à plusieurs workers** dès son premier scénario (E9).

**Deux couches** ([ADR 0662](../../../adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md)) : `src/Plugin/CyberpunkTCG/Game/` est le moteur pur (vagues 1 à 3) ;
`Service/GameSetup/` le branche sur le Core (vague 4). **Le design du plateau** déposé dans `.local/design/cyberpunk/`
([feuille de route, § Le design](../ROADMAP.md#design)) se lit pour ce qu'il demande à l'état et aux demandes ; rien
n'en entre dans le dépôt avant E9.

## Vagues

- **V0** questions ouvertes et décisions — aucune task : les ⚖️ du palier A sont tranchés au cadrage (ADR 0662 à 0664)
- **V1** contrats — 1.1, 1.1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 1.8
- **V2** logique — 2.1, 2.2, 2.2.1, 2.3, 2.3.1, 2.4, 2.5, 2.6, 2.7, 2.8, 2.9, 2.10, 2.11, 2.12, 2.13, 2.14, 2.15, 2.16, 2.17, 2.18, 2.19, 2.20, 2.21, 2.22, 2.23, 2.23.1, 2.23.2, 2.23.3, 2.23.4, 2.23.5, 2.23.6, 2.23.7, 2.23.8, 2.23.9, 2.23.10, 2.23.11, 2.23.12, 2.23.13
- **V3** métier — 3.1, 3.2, 3.3
- **V4** exposants — 4.1, 4.1.1, 4.2, 4.3, 4.3.1, 4.4, 4.5, 4.6, 4.7, 4.8, 4.9, 4.10
- **V5** consommateurs — 5.1, 5.2, 5.3

## ⚖️ à trancher au cadrage de l'étape

Tranchés par Raulnet le 2026-12-08, pour le palier A :

- **CP-1** — le moteur est pur et sa partie est en base dès le palier A ([ADR 0662](../../../adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md)).
- **CP-3, CP-4** — qui commence et le mulligan sont deux décisions de siège ; le CPU par défaut commence et garde sa
  main ([ADR 0663](../../../adr/0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md)).
- **CP-5** — une manche à deux joueurs, sans side deck ([ADR 0664](../../../adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).

- **La forme des tests** — parties déclarées, fixtures enregistrées, plusieurs workers ([ADR 0665](../../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)).

- **La mise en place** — le snapshot 0 a ses pièces déjà posées ([ADR 0669](../../../adr/0669-le-snapshot-0-d-une-partie-cyberpunk-a-ses-pieces-deja-posees.md)) ; le joueur qui choisit se tire à deux d20 ([ADR 0670](../../../adr/0670-le-joueur-qui-choisit-se-tire-a-deux-d20-avec-relance-sur-egalite.md)) ; pas de coupe de l'adversaire ([ADR 0671](../../../adr/0671-la-mise-en-place-cyberpunk-ne-propose-pas-la-coupe-de-l-adversaire.md)).

Tranchés par Raulnet le 2026-12-09, pour le palier B :

- **CP-2** — chaque jet de dé se tire de la graine de la partie ([ADR 0688](../../../adr/0688-les-jets-de-des-cyberpunk-se-tirent-de-la-graine-de-la-partie.md)).
- **La carte vendue** — face visible jusqu'à la fin du tour ([ADR 0667](../../../adr/0667-une-carte-vendue-reste-face-visible-jusqu-a-la-fin-du-tour-de-son-joueur.md)), elle paie dès le tour de sa vente ([ADR 0689](../../../adr/0689-une-carte-vendue-paie-des-le-tour-de-sa-vente.md)) ; une carte mise en Eddies par un effet entre face cachée ([ADR 0690](../../../adr/0690-une-carte-mise-en-eddies-par-un-effet-entre-face-cachee.md)).
- **Le tour 1** — le premier joueur fait sa Start Phase entière ([ADR 0691](../../../adr/0691-le-premier-joueur-fait-sa-start-phase-entiere-au-tour-1.md)) ; un Gig se lance à la Start Phase ([ADR 0687](../../../adr/0687-un-gig-se-lance-a-la-start-phase.md)).
- **Sans effet de carte** — toute carte se joue, son effet sauté et compté ([ADR 0692](../../../adr/0692-le-palier-b-joue-chaque-carte-son-effet-saute-et-compte.md)).
- **Le CPU par défaut** — `baseline` joue la première action légale dans un ordre écrit ([ADR 0693](../../../adr/0693-baseline-joue-la-premiere-action-legale-dans-un-ordre-ecrit.md)).

Lus sans question : une Legend jouée sur le field garde son orientation (FAQ A24) ; le paiement est automatique,
Eddies d'abord puis Legends, et la React Step s'ouvre à chaque attaque (`cp-anim-kit.html`, B6, B7, B9).

Tranchés par Raulnet le 2026-12-10, pour le palier C :

- **Le périmètre** — tout le corpus, Set par Set, « Welcome to Night City — Retail » d'abord ([ADR 0697](../../../adr/0697-le-palier-c-cyberpunk-execute-tout-le-corpus-set-par-set.md)).
- **Le CPU par défaut devant un effet** — `baseline` applique tout effet facultatif et prend le premier choix ([ADR 0698](../../../adr/0698-baseline-applique-tout-effet-facultatif-et-prend-le-premier-choix.md)) ; il appelle une Legend et active un effet ([ADR 0699](../../../adr/0699-baseline-appelle-une-legend-et-active-un-effet.md)).
- **La concession** — refusée pendant la mise en place ([ADR 0696](../../../adr/0696-la-concession-cyberpunk-est-refusee-pendant-la-mise-en-place.md)).

Les doutes de règle du palier B restent ouverts dans la [5.2](5.2-la-mesure-d-une-partie-entiere.md#doutes-ouverts) : chacun se lit dans la fiche du
palier C dont il relève, et se pose à Raulnet à son retour.

## Hors périmètre

- L'écran de partie, ses animations et tout JS (E9) ; l'IA (E10).
- Toute modification de `src/Core/`, de Riftbound ou de One Piece.
