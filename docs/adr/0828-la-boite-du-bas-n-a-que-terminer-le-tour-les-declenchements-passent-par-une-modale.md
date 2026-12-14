# ADR 0828 — La boîte du bas n'a que « Terminer le tour », les déclenchements passent par une modale

**Date** : 2026-12-14
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E9-plateau/5.25.1-les-gestes-servis-et-la-demande-reduite-a-terminer-le-tour.md`

## Contexte

Fable demandait si la Demande de la phase principale devait porter « Attaquer » et « Passer le tour » comme le kit. Raulnet a répondu en texte libre, au-delà de la question.

## Décision

La boîte du bas ne porte que le bouton « Terminer le tour » et sa touche Espace. Les déclenchements (Blocker, Quick, événements…) passent par une modale : quand plusieurs s'activent ensemble, le joueur choisit le premier, l'applique, puis la modale revient et propose la suite.

## Conséquences

- Écart assumé au kit, qui peint ces réponses dans la boîte du bas : la décision de Raulnet prime.
- Précise l'ADR 0825 : l'ordre des effets déclenchés ensemble se choisit dans la modale.
- Le palier C (5.26 à 5.41) rend ses demandes dans cette modale ; ses fiches le disent.

## Corps

La question posée par Fable :

> « Barre latérale (5.25), question 3 sur 3 — la Demande en phase principale. Dans le kit, la boîte du bas porte deux boutons : « Attaquer A » et « Passer le tour P », sans en-tête. Aujourd'hui elle porte seulement « Passer le tour », sous un en-tête « DEMANDE · lecture seule » que le kit n'a pas ; « Attaquer » est déjà un bouton de VOS GESTES juste au-dessus. Que fait-on ? »

Les réponses proposées : « Comme le kit », « Retirer l'en-tête seulement », « Laisser tel quel ».

La réponse de Raulnet :

> « Cette boite n'as que le bouton "terminer le tour [space]", pour les trigger (blocker, quick, event, etc..) le plus simple serais une modal surtout si plusieur trigger s'active en même temps, je selectionne le premier trigger, je l'appique est ensuite la modal revients et me propose la suite. »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
