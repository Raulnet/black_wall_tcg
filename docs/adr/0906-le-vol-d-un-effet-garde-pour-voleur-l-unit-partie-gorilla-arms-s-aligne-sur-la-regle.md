# ADR 0906 — Le vol d'un effet garde pour voleur l'Unit partie : Gorilla Arms s'aligne sur la règle

**Date** : 2026-12-25
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-25) — rédigé par Fable
**Task** : [cyberpunk E14/4.3](../tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md), [4.2](../tasks/cyberpunk/E14-simulations/4.2-le-worker-des-campagnes-et-deux-restes.md)

## Contexte

Le point 3 de l'[ADR 0905](0905-un-worker-joue-les-campagnes-les-eddies-d-un-may-pay-comptent-le-contrat-reste-en-1-3-une-graine-pour-tous-les-adversaires.md) gardait comme limite le comportement du moteur quand l'Unit qui vole par un effet a quitté le plateau avant la résolution : le vol revenait au joueur, sans interdiction de pièce. En figeant cette limite, la fiche 4.2 a trouvé qu'elle ne vaut que pour Gorilla Arms : pour Appetite for Destruction, l'Unit partie reste le voleur et les interdictions la couvrent encore. Elle a aussi trouvé une règle que ni la fiche 0.4 ni l'ADR 0905 ne citaient, sur l'information d'une pièce qui n'est plus valide pendant la résolution d'un effet en attente. Fable a présenté trois issues : aligner Gorilla Arms sur cette règle, garder les deux comportements notés, attendre une réponse officielle.

## Décision

**Gorilla Arms s'aligne sur la règle** : quand son Unit a quitté le plateau avant la résolution, elle reste le voleur, lue comme elle était quand elle était encore valide. Les deux cartes se comportent alors pareil. La correction a sa fiche, après la 5.2.

Cette décision remplace le point 3 de l'ADR 0905 ; ses quatre autres points tiennent.

## Conséquences

- Une fiche 4.3 entre dans E14, lancée après la 5.2. E14 compte dix-neuf fiches.
- Le test qui figeait la limite (`native/cyberpunk/tests/steal_by_effect.rs`) est réécrit : l'interdiction couvre encore l'Unit partie, et un « *When a friendly Unit steals…* » entend son vol.
- Le paragraphe « Limite » de la doc du moteur (`document/engine/README.md#le-voleur-parti`) est réécrit au présent.
- Aucune carte du corpus ne produit cette situation aujourd'hui *(constat de la fiche 4.2)* : les 81 parties de référence et l'étude de la 5.2 ne sont pas attendues changées. La fiche le vérifie.
- Le numéro de la règle est dans la fiche 4.2 et dans le code du plugin.

## Corps

Raulnet, 2026-12-25, mot pour mot :

> « Oui on aligne Gorilla Arms sur la 10.10.1, fiche après la 5.2 »
