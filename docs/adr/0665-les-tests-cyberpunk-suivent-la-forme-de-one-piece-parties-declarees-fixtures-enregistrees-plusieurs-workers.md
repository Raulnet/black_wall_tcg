# ADR 0665 — Les tests de Cyberpunk suivent la forme de One Piece : parties déclarées, fixtures enregistrées, plusieurs workers

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (« *Pour les test il faut faire comme onePiece CAD avec Plusieur worker et des snapshot dédier au test, pour ne pas passer 1H entre chauqe test/features* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md` (fiches 2.1, 2.4 et 4.5)

## Contexte

La suite e2e du plateau One Piece a d'abord joué chaque scénario sur une partie neuve, à un seul worker : 52,5 minutes
pour 81 scénarios (task-241). Elle n'est devenue courte qu'après coup, par quatre décisions prises quand le moteur et
le plateau existaient déjà : quatre workers (task-241), un scénario qui part d'un snapshot enregistré
([ADR 0492](0492-un-scenario-e2e-part-d-un-snapshot-enregistre-en-fixture-cree-par-une-partie-reelle-il-ne-rejoue-pas-la-partie.md)), une partie créée sous une graine nulle avec ses pioches déclarées
([ADR 0493](0493-une-partie-one-piece-se-cree-sous-une-graine-nulle-avec-des-pioches-declarees-pour-les-fixtures-des-tests.md)), des parties de fixture partagées, copiées une fois par worker
([ADR 0494](0494-les-scenarios-e2e-reviennent-par-retour-arriere-a-un-point-d-une-partie-de-fixture-partagee-un-minimum-de-snapshots.md), [ADR 0505](0505-une-suite-declaree-par-partie-de-fixture-la-copie-d-une-fixture-passe-par-une-porte-reservee-a-l-e2e.md)), et une seule partie jouée en entier
([ADR 0499](0499-l-e2e-one-piece-ne-joue-qu-une-partie-en-entier-tout-le-reste-part-d-un-snapshot.md)). Le moteur de Cyberpunk n'est pas encore écrit.

## Décision

Cyberpunk prend cette forme **dès le départ** : son moteur sait jouer une partie déclarée, ses parties de fixture
s'enregistrent dans le dépôt, et sa suite e2e se joue à plusieurs workers, chaque scénario partant d'un point
enregistré.

## Conséquences

- **Le hasard du moteur a deux sources dès sa première ligne** : la graine, ou une déclaration quand la graine est
  nulle — l'ordre des decks, donc les mains et les pioches, et tout autre tirage (fiche E8/2.1).
- **Une partie déclarée fixe aussi les réponses des sièges**, celui du CPU compris, et n'est atteignable par aucune
  route hors des tests et de l'outil qui enregistre les fixtures (fiche E8/2.4).
- **Le plugin implémente `E2eFixtureGameInterface` dès le palier A** : une fixture est une partie enregistrée avec
  ses points nommés, recopiée une fois par worker par une porte réservée à la base de l'e2e (fiche E8/4.5).
- **Chaque palier du moteur enregistre les fixtures de ses positions** au moment où il les rend atteignables, sans
  attendre le plateau.
- **Le plateau (E9) s'ouvre sur sa cible e2e à plusieurs workers** : une seule partie y est jouée en entier, tout
  autre scénario revient à son point par retour arrière.
- **Un test PHP qui a besoin d'une position ne rejoue pas une partie pour l'atteindre** : il part d'une partie
  déclarée ; les tests du moteur pur ne touchent pas la base.
- **Rien n'est emprunté à l'outillage de One Piece** ([ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)) : ce qui se partage est le contrat
  du Core et ses deux commandes, `app:e2e:fixture:record` et `app:e2e:fixture:load`.

## Corps

Voir `docs/tasks/cyberpunk/E8-moteur/README.md`, section « Les tests ».

## Origine

Décision dite en conversation le 2026-12-08, sans texte antérieur à recopier.
