# ADR 0311 — Les effets One Piece ouverts ensemble sont ceux d'un même événement ; leur groupe se range à sa place dans la file

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Fable, sur délégation de Raulnet ([ADR 0296](0296-le-joueur-one-piece-resout-ses-effets-ouverts-ensemble-dans-l-ordre-qu-il-veut.md)) ; forme rédigée par l'agent de la task
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md`

## Contexte

L'ADR 0296 a tranché qu'un joueur résout ses effets ouverts ensemble dans l'ordre qu'il veut, le joueur actif d'abord.
Il restait au moteur à dire **quels** effets sont « ouverts ensemble » : ceux qu'un même événement ouvre (un `[Jouée]` et
un « quand vous jouez » d'une même carte jouée, un `[En cas de KO]` et un « quand un de vos Personnages est mis KO » d'un
même K.O.), ou tous ceux d'un joueur qui attendent dans la file au même moment.

## Décision

Sont ouverts ensemble les effets d'**un même joueur** dont **un même événement** a satisfait les fenêtres : ils forment
un groupe, que ce joueur ordonne par la demande `order` quand le groupe arrive en tête. Un effet ouvert plus tard — pendant
une résolution (`8.6.3`) ou par un autre événement — n'entre pas dans un groupe qui attend déjà : il attend après lui.

## Conséquences

- `8.6.1.1` est l'ordre de la file : A et B ouverts ensemble, A résolu d'abord ouvre C, C se résout après B.
- Le groupe se forme à l'ouverture (`Resolve/EffectOrder::queued()`, appelé par chaque lieu qui ouvre des fenêtres) ; la
  question se pose quand l'exécuteur démarrerait le premier effet du groupe, jamais avant (`8.6.3`).
- La réponse nomme l'effet par sa carte et son rang parmi les effets de l'artefact de la carte : deux effets d'une même
  carte sont deux réponses. Il n'y a pas de refus : tous les effets du groupe se résolvent, seul l'ordre est choisi.
- Le dernier effet d'un groupe attend seul : aucune demande à une seule réponse n'est posée.

## Corps

Les effets d'un même joueur dont un même événement a satisfait les fenêtres sont ouverts ensemble : ils attendent en
groupe dans la file, et quand le premier d'entre eux arriverait en résolution, le joueur choisit lequel se résout d'abord
(demande `order`). L'effet choisi passe en tête, hors du groupe ; le reste du groupe attend la question suivante. Un effet
ouvert plus tard n'entre pas dans le groupe : il se résout après lui, à sa place dans la file.

## Origine

Rédigé pour la fiche 3.6.17 (`docs/tasks/one-piece/E5-moteur/3.6.17-les-demandes-d-ordre-et-le-combat-de-zoro.md`),
sans texte antérieur à recopier ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#l-ordre-de-resolution`).
