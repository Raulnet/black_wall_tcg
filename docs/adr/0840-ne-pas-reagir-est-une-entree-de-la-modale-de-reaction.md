# ADR 0840 — « Ne pas réagir » est une entrée de la modale de réaction

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/3.4-le-kit-d-animation-recoit-la-modale-de-reaction-b15.md`

## Contexte

L'ADR 0828 fait passer les déclenchements par une modale et ne laisse à la boîte du bas que « Terminer le tour ». Elle ne disait pas où se choisit « ne pas réagir » ; la fiche E9/3.4 l'a posé dans la modale du kit (séquence B15), à confirmer.

## Décision

« Ne pas réagir » est la dernière entrée de la modale de réaction, sur la touche Entrée ; la boîte du bas n'a pas de bouton pendant une réaction.

## Conséquences

- Les fiches du palier C (5.26 et suivantes) branchent le plateau sur cette forme.

## Corps

La question posée par Fable :

> « La modale de réaction est dans ton kit d'animation (séquence B15, à ouvrir dans `.local/design/cyberpunk/cp-anim-kit.html`). Sur une attaque adverse elle montre l'attaquant et sa cible, puis une entrée par réponse : « {Blocker} · La Llorona », « Floor It {Quick} · 1 €$ », « Effet {Quick} », « Call a Legend · 1 €$ », et en dernier « Ne pas réagir · clore le React Step » sur la touche Entrée. La boîte du bas dit seulement « React Step · à vous — Répondez dans la fenêtre ». Où veux-tu « Ne pas réagir » ? »

Les réponses proposées : « Dans la modale (en place) », « Dans la boîte du bas », « Je regarde le kit d'abord ».

La réponse de Raulnet :

> « Dans la modale (en place) »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
