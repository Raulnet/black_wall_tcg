# ADR 0830 — Le serveur sert la raison pour laquelle une Unit ne peut pas attaquer

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md`

## Contexte

L'ADR 0736 veut que la carte dise au survol pourquoi elle ne peut pas attaquer. La fiche E9/5.23 n'a pu écrire que la règle (« ne peut pas attaquer · 2.6 ») : la projection ne sert pas la raison.

## Décision

Le serveur sert la raison (le Lag, ou l'interdiction et la carte qui la pose) ; le survol l'écrit en mots.

## Conséquences

- La projection reçoit cette lecture (fiche E9/5.25.1), à côté de `bodies[].cannotAttack`.

## Corps

La question posée par Fable :

> « Lectures du plateau (5.23), question 1 sur 4 — la raison au survol. Quand une Unit ne peut pas attaquer, le survol affiche aujourd'hui une infobulle du navigateur « ne peut pas attaquer · 2.6 » : le serveur sert la règle, pas le mot. Tu avais demandé que la carte dise sa raison au survol (« LAG » ou une autre). La marque LAG reste par ailleurs visible sur la carte. Que fait-on ? »

La réponse de Raulnet, parmi « Le serveur sert la raison » et « La règle suffit (en place) » :

> « Le serveur sert la raison »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
