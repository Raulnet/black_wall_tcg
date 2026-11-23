# ADR 0371 — Le journal léger One Piece s'écrit en phrases à gabarit, façon Cucumber

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« le langage du journal light doit ressembler à du Cucumber :
`{subject} play {cardname} on base` ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/README.md`

## Contexte

Le design du plateau One Piece fournit une vue de journal légère (`.op-log` : les derniers coups, le plus récent en bas).
Raulnet demande que les premières lignes s'y lisent dès la mise en place (« Joueur X commence », « Joueur Y fait un
mulligan ») et fixe la langue de ces lignes.

## Décision

Une ligne du journal léger est une **phrase à gabarit**, comme une étape Cucumber : un gabarit fixe par genre d'action,
dont les trous sont nommés et remplis par les données du fait — `{subject} play {cardname} on base`.

## Conséquences

- Chaque genre d'action a **un** gabarit, déclaré dans une liste fermée du plugin ; l'écran remplit les trous, il ne
  compose aucune phrase.
- Chaque fiche d'action de E6 donne son gabarit et ses trous, à valider par Raulnet.
- Lecture de Fable, à confirmer à la première fiche d'action : les gabarits sont en anglais, comme l'exemple et comme le
  texte de référence des cartes (ADR 0206) ; « on base » est l'exemple donné, le dernier mot nommant la zone d'arrivée
  dans le vocabulaire de One Piece ; le sujet est le joueur tel que la partie le nomme.

## Corps

Une ligne du journal léger One Piece est une phrase à gabarit façon Cucumber : un gabarit par genre d'action, des trous
nommés remplis par le fait.

## Origine

Demande de Raulnet du 2026-11-23, en conversation.
