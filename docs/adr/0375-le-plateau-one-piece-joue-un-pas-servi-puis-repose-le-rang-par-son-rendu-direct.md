# ADR 0375 — Le plateau One Piece joue un pas servi, puis repose le rang par son rendu direct

**Date** : 2026-11-24
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le cadre des ADR 0365 et 0184 — à confirmer par Raulnet
**Task** : `docs/tasks/one-piece/E6-plateau/4.3-la-mise-en-place-et-le-mulligan-a-l-ecran.md`

## Contexte

Le serveur sert, à côté de chaque rang, le pas qui l'a écrit (`projection.step`, ADR 0365) et le journal léger
(`projection.journal`, ADR 0371). Le plateau One Piece savait dessiner un état (E6/4.2) ; il devait maintenant animer
ce qui a bougé entre deux rangs avec les primitives du kit d'Ink Panel (`OpAnim`, `op-anim.js`, qui ne s'édite pas),
sans que l'animation devienne une seconde façon de dessiner l'état. Chaque task d'action qui suit ajoute ses genres de
mouvement : la forme du lecteur doit leur rester ouverte.

## Décision

- Un pas se joue en deux moitiés. La moitié **pure** (`board-step.js`) traduit les mouvements servis, dans l'ordre
  servi, en appels de primitives groupés en temps : les mouvements qui se suivent sur le même trajet (ou les mélanges
  qui se suivent) se jouent ensemble, chacun décalé de son rang dans son siège. La moitié **DOM** (`board-anim.js`)
  trouve dans le plateau du rang d'avant ce que chaque primitive anime.
- Le trajet décide de la primitive : d'une pile (deck, Défausse) vers une zone posée, `enter` ; d'une zone posée vers
  une pile, `leave`, précédé de `flip` quand une carte vue se retourne ; d'une zone posée à une autre, `move` ;
  `shuffle`, `banner` (tirage, ordre, début de tour) et `phase` pour les autres genres.
- **Le dernier appel d'un pas est toujours `pose`** : le rang reçu, dessiné par le rendu direct de la 4.2. Ce que
  l'animation a laissé dans le DOM est provisoire et ne survit jamais au pas ; un genre de mouvement inconnu est une
  erreur en console et le pas se pose sans animation.
- Un pas `partial` (la différence de deux états, sans ordre garanti) ne fait voyager aucune carte : ses bannières et
  sa phase se jouent, ses cartes se posent.
- Le plateau ne joue que pour le joueur qui tient un siège humain, au dernier rang ; relire un rang (`?sequence=N`)
  ne rejoue rien et n'envoie rien.

## Conséquences

- Une task d'action ajoute un genre au vocabulaire de l'écran (`MOVE_KINDS`) et sa traduction en primitive, sans
  toucher au rendu : le test « l'état posé après animation égale le rendu direct » reste vrai par construction.
- Une carte cachée qui quitte une zone posée est nommée par sa place d'arrivée (E5/4.6) : l'élément qui voyage est la
  première carte encore libre de sa zone de départ, un sprite de dos sans position de règle.
- Le nombre de rangs `partial` (269 sur 276 dans une partie mesurée, fiche E5/4.6) est aussi ce que l'écran ne sait
  pas encore animer.

## Corps

Le plateau One Piece traduit chaque pas servi en primitives du kit, dans l'ordre servi, puis repose toujours le rang
reçu par son rendu direct ; un pas partiel ne fait voyager aucune carte.

## Origine

Implémentation de la fiche E6/4.3, le 2026-11-24.
