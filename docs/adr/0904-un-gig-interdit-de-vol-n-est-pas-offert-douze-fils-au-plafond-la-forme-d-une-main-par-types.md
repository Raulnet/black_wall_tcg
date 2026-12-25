# ADR 0904 — Un Gig interdit de vol n'est pas offert ; douze fils au plafond ; la forme d'une main par types

**Date** : 2026-12-25
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-25) — rédigé par Fable
**Task** : [cyberpunk E14/0.4](../tasks/cyberpunk/E14-simulations/0.4-le-vol-d-un-gig-par-un-effet-lit-les-interdictions.md), [1.3](../tasks/cyberpunk/E14-simulations/1.3-native-config-json-genere-au-build.md), [2.4](../tasks/cyberpunk/E14-simulations/2.4-la-main-de-depart-dans-les-comptes.md)

## Contexte

Cinq fiches d'E14 étaient mergées et toutes les suivantes attendaient une de trois décisions. La 0.4 s'était arrêtée avant toute ligne de code, comme sa fiche le demandait, sur une question de règle : la FAQ officielle dit qu'une interdiction de vol s'applique au vol par un effet, sans dire si le Gig interdit se choisit. La [0.2](../tasks/cyberpunk/E14-simulations/0.2-le-plafond-de-fils-mesure.md) proposait un plafond de fils, la [1.2](../tasks/cyberpunk/E14-simulations/1.2-la-synthese-et-ses-comptes.md) avait pris une forme de main à confirmer. Raulnet les a tranchées une par une, sur une table d'options et une recommandation de Fable.

## Décision

1. **Un Gig qu'une interdiction protège d'un voleur n'est pas offert au vol par un effet.** Il ne se choisit pas pour n'être ensuite pas volé.
2. **Le vol d'une attaque est corrigé dans la même fiche 0.4** : il retirait les Gigs interdits du nombre à voler et les laissait dans l'offre. Les deux vols lisent les interdictions par le même code.
3. **Le plafond de fils du service est de douze**, écrit dans `native_config.json`.
4. **La forme d'une main reste le nombre d'Units, de Gears et de Programs**, sans le coût.

## Conséquences

- La 0.4 sort du périmètre de sa fiche d'origine : elle réécrit un cas gelé du vol d'une attaque (`restriction-choice`, `native/cyberpunk/tests/turn/steal-vector.json`), nommé octet par octet dans la fiche, et le contenu servi passe en `1.2` une seule fois pour les deux corrections.
- Les règles et la FAQ qui fondent chaque interdiction lue sont citées par leur numéro dans la fiche 0.4 et dans le code du plugin, pas ici.
- **Limite notée, non corrigée** : un vol par un effet qui se résout après la fin de l'attaque ne compte plus un bonus « while attacking » de son voleur. C'est une autre question de règle, à poser à part *(proposé par Fable, accepté avec le point 2)*.
- Le plafond ne règle pas la chaleur : les quatre paliers mesurés par la 0.2 (4, 8, 12, 16 fils) atteignent 100 °C en moins de vingt secondes. Douze fils rendent 94 % du débit de seize. Le plafond se change dans le fichier sans recompiler *(mesures de la 0.2)*.
- Une forme de main par coût demande un seuil que rien ne fonde encore. Les mains exactes sont toutes gardées par la synthèse, sans seuil : une autre forme se dérive d'elles à la lecture, ou s'ajoute par une version du format *(raison donnée par Fable)*.

## Corps

Raulnet, 2026-12-25, mot pour mot, dans l'ordre des points :

> « Oui le Gig interdit n'est pas offert, point suivant »

> « A » — au point 2, dont l'option A était : « Dans la 0.4 — les deux vols lisent les interdictions de la même façon, par le même code, avant toute simulation ».

> « Oui 12 fils dans native_config.json, point suivant »

> « Oui les types seuls, écris l'ADR et relance la 0.4 »
