# ADR 0825 — La barre latérale du plateau Cyberpunk porte le journal, ce qui est en jeu et les gestes

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (dit en conversation le 2026-12-14, après une partie regardée à l'écran) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.25-la-barre-laterale-en-trois-zones-et-sa-barre-d-outils.md`

## Contexte

Raulnet a regardé une partie Cyberpunk à l'écran : la barre latérale ne porte que la demande en cours, sans les boutons de la barre d'outils, sans journal, sans la liste des gestes.

## Décision

La barre latérale de droite porte, de haut en bas : le journal ; au milieu la carte jouée ou les options offertes ; en bas les boutons d'action et de réaction (passer le tour, attaquer, `{Quick}`…). Quand plusieurs effets se déclenchent ensemble, le joueur choisit par lequel commencer, l'applique, puis se voit proposer les autres, et ainsi de suite. Le détail est celui du design ; le fonctionnement est proche de celui des barres latérales de One Piece.

## Conséquences

- Le design qui fait foi : `cp-board-kit.html` (`<aside class="cp-side">` : VUE, JOURNAL, VOS GESTES / EN JEU / APERÇU, la Demande) et `cp-anim-kit.html` pour chaque séquence.
- « Proche de One Piece » est une ressemblance de fonctionnement : aucun module n'est partagé entre les deux plateaux (ADR 0064).
- Le choix de l'ordre des effets déclenchés ensemble (`order_effects`) est une demande d'effet : palier C.

## Corps

> « Je viens de voir une partie en live, effectivement, il manque tout les bouton de la tool barre et l'event barre est vide. Normalement, l'eventBarre à droite doit contenir le journal en haut, en bas les bouton d'action/reaction (passer le tour, attaquer, quick, etc...) et la zone su milieux doit contenir la carte jouer ou les différente option que l'on a. Par exemple si plusieur event trigger en même temps on doit pouvoir choisir par lequel commncer aplliquer puis proposer les auter et ainsi de suite »

> « Tu as les details dans le desing et le fonctionnement est proche de OnePiece pour les side barre »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
