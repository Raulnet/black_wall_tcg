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

## Tasks

Quinze tasks cadrées par Fable le 2026-12-08 (douze, puis la 2.4 et la 4.5, puis la 1.1.1 sur les réponses de Raulnet aux doutes de la 1.1 — [ADR 0666](../../../adr/0666-un-de-de-gig-au-fixer-montre-sa-valeur-maximale.md), [ADR 0665](../../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)) : le **palier A, démarrer une partie** — le chapitre `07` du règlement,
de deux decks importés au début du premier tour. Les paliers B (jouer sans effet de carte) et C (les effets) ne sont
pas cadrés ; leurs tasks s'ajouteront à ces vagues sans rien renuméroter.

| Task | Titre | Vague |
|---|---|---|
| [1.1](1.1-le-vocabulaire-et-l-etat.md) | Le vocabulaire et l'état | V1 |
| [1.1.1](1.1.1-un-de-au-fixer-montre-sa-valeur-maximale.md) | Un dé au Fixer montre sa valeur maximale | V1 |
| [1.2](1.2-les-demandes-et-les-actions-legales.md) | Les demandes et les actions légales | V1 |
| [1.3](1.3-le-contrat-d-etat-1-0.md) | Le contrat d'état 1.0 | V1 |
| [2.1](2.1-le-hasard-tire-de-la-graine.md) | Le hasard tiré de la graine | V2 |
| [2.2](2.2-le-deck-d-une-partie.md) | Le deck d'une partie | V2 |
| [2.2.1](2.2.1-la-limite-d-exemplaires-compte-le-sideboard.md) | La limite d'exemplaires compte le sideboard | V2 |
| [2.3](2.3-la-mise-en-place.md) | La mise en place | V2 |
| [2.3.1](2.3.1-les-legends-se-depensent-apres-les-mulligans.md) | Les Legends se dépensent après les mulligans | V2 |
| [2.4](2.4-la-partie-declaree.md) | La partie déclarée | V2 |
| [3.1](3.1-la-politique-d-aveu-de-la-mise-en-place.md) | La politique d'aveu de la mise en place | V3 |
| [4.1](4.1-creer-une-partie.md) | Créer une partie | V4 |
| [4.1.1](4.1.1-new-game-est-masque-pour-cyberpunk.md) | « New game » est masqué pour Cyberpunk | V4 |
| [4.2](4.2-avancer-et-repondre.md) | Avancer et répondre | V4 |
| [4.3](4.3-la-projection-par-siege.md) | La projection par siège | V4 |
| [4.3.1](4.3.1-la-nature-de-la-demande-de-l-autre-siege-est-publique.md) | La nature de la demande de l'autre siège est publique | V4 |
| [4.4](4.4-cyberpunk-game-init.md) | `cyberpunk:game:init` | V4 |
| [4.5](4.5-les-parties-de-fixture.md) | Les parties de fixture | V4 |
| [5.1](5.1-la-mesure-du-palier-a.md) | La mesure du palier A | V5 |

**Ordre de lancement** : 1.1 ; puis 1.2 ; puis 1.1.1 ; puis 1.3 ‖ 2.1 ‖ 2.2 ‖ 3.1 (deux agents de front au plus) ; puis 2.3 ; puis
2.4 ‖ 4.1 ; puis 4.2 ; puis 4.3 ‖ 4.4 ‖ 4.5 (deux de front au plus) ; puis 5.1. Puis, sur les réponses de Raulnet du 2026-12-09 aux doutes de la 5.1
(ADR 0672 à 0687) : 2.2.1 ‖ 2.3.1 ; puis 4.1.1 ‖ 4.3.1.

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
- **V1** contrats — 1.1, 1.1.1, 1.2, 1.3
- **V2** logique — 2.1, 2.2, 2.2.1, 2.3, 2.3.1, 2.4
- **V3** métier — 3.1
- **V4** exposants — 4.1, 4.1.1, 4.2, 4.3, 4.3.1, 4.4, 4.5
- **V5** consommateurs — 5.1

## ⚖️ à trancher au cadrage de l'étape

Tranchés par Raulnet le 2026-12-08, pour le palier A :

- **CP-1** — le moteur est pur et sa partie est en base dès le palier A ([ADR 0662](../../../adr/0662-le-moteur-cyberpunk-est-pur-et-sa-partie-est-en-base-des-le-palier-a.md)).
- **CP-3, CP-4** — qui commence et le mulligan sont deux décisions de siège ; le CPU par défaut commence et garde sa
  main ([ADR 0663](../../../adr/0663-qui-commence-et-le-mulligan-cyberpunk-sont-deux-decisions-de-siege.md)).
- **CP-5** — une manche à deux joueurs, sans side deck ([ADR 0664](../../../adr/0664-le-moteur-cyberpunk-joue-une-manche-a-deux-joueurs-sans-side-deck.md)).

- **La forme des tests** — parties déclarées, fixtures enregistrées, plusieurs workers ([ADR 0665](../../../adr/0665-les-tests-cyberpunk-suivent-la-forme-de-one-piece-parties-declarees-fixtures-enregistrees-plusieurs-workers.md)).

- **La mise en place** — le snapshot 0 a ses pièces déjà posées ([ADR 0669](../../../adr/0669-le-snapshot-0-d-une-partie-cyberpunk-a-ses-pieces-deja-posees.md)) ; le joueur qui choisit se tire à deux d20 ([ADR 0670](../../../adr/0670-le-joueur-qui-choisit-se-tire-a-deux-d20-avec-relance-sur-egalite.md)) ; pas de coupe de l'adversaire ([ADR 0671](../../../adr/0671-la-mise-en-place-cyberpunk-ne-propose-pas-la-coupe-de-l-adversaire.md)).

Reste ouvert, pour le palier B : **CP-2**, le hasard d'un jet de dé — *recommandation de Fable* : il se tire de la
graine de la partie, par le service de la 2.1.

## Hors périmètre

- Le tour, l'attaque, la victoire et la défaite (palier B) ; les effets de cartes (palier C).
- L'écran de partie, ses animations et tout JS (E9) ; l'IA (E10).
- Toute modification de `src/Core/`, de Riftbound ou de One Piece.
