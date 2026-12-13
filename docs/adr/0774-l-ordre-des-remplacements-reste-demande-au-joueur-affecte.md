# ADR 0774 — L'ordre des remplacements reste demandé au joueur affecté

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (question posée le 2026-12-13, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/5.3-la-mesure-de-cloture.md`

## Contexte

Raulnet a demandé que les questions ouvertes du chantier Cyberpunk lui soient posées une par une ; celle-ci en est une.

## Décision

L'ADR 0710 reste : le joueur affecté choisit entre plusieurs remplacements de même sorte.

## Conséquences

- Rien ne change dans `Game/`.
- La première réponse (« pas de demande ») a été donnée sur une description fausse de Fable, qui avait lu une fiche antérieure à la 2.23.4 ; elle est annulée par la seconde.

## Corps

La question posée par Fable :

> « Doute de règle 34 sur 53 — plusieurs remplacements sur la même défaite. Deadman Transmitter (Gear) : « If this Unit would be defeated, defeat its "DEADMAN TRANSMITTER" instead. » Jackie Welles (Mama's Favorite, Legend) : « If a friendly Unit would be defeated, you may pay 1 €$ to defeat this Legend instead. » Règle 10.28.1 : « If multiple mandatory replacement effects could apply to the same action or process, the affected player (or the controller of the affected card) chooses which one to apply. » Le moteur ne demande rien : il applique le premier dans l'ordre des zones, l'obligatoire (Deadman) avant l'optionnel (Jackie). Que veut-on ? »

La réponse de Raulnet :

> « A : pas de demande, l'ordre des zones »

puis, sur la correction :

La question posée par Fable :

> « Correction d'une question que je t'ai mal posée (doute 34, plusieurs remplacements sur la même défaite). Je t'ai écrit « le moteur ne demande rien » : c'était faux, j'ai lu une fiche ancienne. Depuis la fiche E8/2.23.4 (ADR 0710, du 2026-12-12), le moteur DEMANDE déjà au joueur affecté quel remplacement appliquer quand deux de même sorte portent sur la même action (deux Deadman Transmitters sur une Unit), comme l'écrit la règle 10.28.1 ; le CPU prend le premier. Tu as répondu « pas de demande, l'ordre des zones » sur ma description fausse. Que veux-tu ? »

La réponse de Raulnet :

> « Garder le moteur actuel (il demande) »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
