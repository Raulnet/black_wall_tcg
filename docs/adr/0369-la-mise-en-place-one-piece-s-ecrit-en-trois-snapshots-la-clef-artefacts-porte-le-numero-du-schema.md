# ADR 0369 — La mise en place One Piece s'écrit en trois snapshots ; la clef `artefacts` porte le numéro du schéma ; la route accepte CPU contre CPU

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, sur les trois questions enregistrées par la fiche E5/4.3 — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.3-creer-une-partie-le-contrat-de-mise-en-place.md`,
`docs/tasks/one-piece/E5-moteur/4.4-jouer-une-action-et-avancer.md`

## Contexte

La fiche E5/4.3 a livré la création d'une partie et posé trois questions : le grain des snapshots de la mise en place
(le moteur la fait en trois procédures — les deux mélanges et le tirage de qui choisit ; les deux mains de départ ; la
Vie et le premier tour), ce que porte la clef `artefacts` de l'état (ADR 0366 ; écrite comme une empreinte `sha256` des
fichiers), et ce que la route fait devant deux sièges CPU.

## Décision

1. **La mise en place s'écrit en trois snapshots**, un par procédure du moteur, telles qu'elles sont. Le moteur n'est pas
   redécoupé.
2. **La clef `artefacts` porte le numéro du schéma `CardAst`** (`1.10` aujourd'hui), pas une empreinte des fichiers.
3. **`POST /api/sessions` accepte CPU contre CPU** pour One Piece ; l'écran de création n'offre que humain contre CPU, et
   un humain au siège 1 reste refusé.

## Conséquences

- La clef `artefacts` est réécrite avant le premier snapshot stocké d'une partie jouée : le contrat reste 1.0 (ADR 0366).
  Un correctif du compilateur qui renumérote un effet sans monter le schéma n'est pas repéré par cette clef — limite
  connue et acceptée.
- L'écran anime chaque pas de la mise en place d'après la liste des mouvements servie (ADR 0365), pas d'après un
  snapshot par geste.

## Corps

La mise en place One Piece s'écrit en trois snapshots, un par procédure ; `artefacts` porte le numéro du schéma
`CardAst` ; la route de création accepte CPU contre CPU.

## Origine

Réponses de Raulnet du 2026-11-23 aux trois questions de la fiche E5/4.3.
