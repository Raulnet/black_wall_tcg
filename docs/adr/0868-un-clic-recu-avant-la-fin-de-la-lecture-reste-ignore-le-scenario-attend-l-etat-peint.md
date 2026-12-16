# ADR 0868 — Un clic reçu avant la fin de la lecture reste ignoré, le scénario attend l'état peint

**Date** : 2026-12-16
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-16, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.17.2-les-trois-scenarios-qui-rougissent-encore-sous-charge.md`

## Contexte

Le scénario du Program joué en réaction rougit par intermittence. Diagnostic de la fiche E9/5.17.2, sur trois traces :
après une première réponse, la fenêtre de la demande suivante s'ouvre et son entrée est visible et cliquable un court
instant avant que le plateau ait fini de lire l'état (`sending` encore vrai dans `send()` de `board.js`). Un clic qui
tombe dans cet instant est ignoré : aucune requête, aucun message. Le scénario clique dans cet instant.

## Décision

Le scénario seul est corrigé : il attend que le plateau ait fini de peindre avant de cliquer. L'écran ne change pas.

## Conséquences

- Un clic très rapide d'un joueur, dans cet instant, reste ignoré en silence ; il doit recliquer.
- Aucun fichier du plateau n'est modifié par la fiche 5.17.2.

## Corps

Question posée à Raulnet le 2026-12-16 :

> « Fiche 5.17.2, le rouge du Program joué en réaction. Diagnostic de l'agent sur trois traces (je ne l'ai pas rejoué,
> mais il confirme ce que je lisais dans le code) : la réponse du joueur n'est jamais envoyée. Après une première
> réponse, la fenêtre de la demande suivante s'ouvre et son entrée est visible et cliquable un court instant avant que
> le plateau ait fini de lire l'état. Un clic qui tombe dans cet instant est ignoré par le plateau, sans requête, sans
> message, sans rien à l'écran. Le scénario clique dans cet instant ; un joueur qui clique très vite perdrait son clic
> de la même façon et devrait recliquer. Que fait-on ? »

Réponses proposées, sans recommandation : corriger le scénario seul ; entrées inertes jusqu'à la fin ; la fenêtre
s'ouvre à la fin ; le clic est gardé.

Réponse de Raulnet, mot pour mot :

> Corriger le scénario seul

## Origine

Cas d'arrêt de la fiche 5.17.2, rapporté par son agent sans correction.
