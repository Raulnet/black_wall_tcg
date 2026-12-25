# ADR 0905 — Un worker joue les campagnes ; les €$ d'un « may pay » comptent ; le contrat reste en 1.3 ; une graine pour tous les adversaires

**Date** : 2026-12-25
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-25) — rédigé par Fable
**Task** : [cyberpunk E14/4.2](../tasks/cyberpunk/E14-simulations/4.2-le-worker-des-campagnes-et-deux-restes.md), [2.2](../tasks/cyberpunk/E14-simulations/2.2-les-comptes-d-une-partie-en-rust.md), [3.1](../tasks/cyberpunk/E14-simulations/3.1-la-campagne-jouee-par-le-service.md), [0.4](../tasks/cyberpunk/E14-simulations/0.4-le-vol-d-un-gig-par-un-effet-lit-les-interdictions.md)

## Contexte

Dix fiches d'E14 ont été mergées à la suite de l'[ADR 0904](0904-un-gig-interdit-de-vol-n-est-pas-offert-douze-fils-au-plafond-la-forme-d-une-main-par-types.md). Leurs agents ont remonté cinq points que ni une fiche ni un ADR ne tranchait : trois choix qu'ils avaient pris en attendant, une question de comptage et une question de règle. Raulnet les a tranchés un par un, sur une table d'options et une recommandation de Fable.

## Décision

1. **Un service `worker` entre dans `compose.yaml`** : il consomme la file des campagnes, et une campagne lancée par l'API ou l'écran se joue dès `make start`.
2. **Les €$ d'un « you may pay » payés pendant la résolution d'un effet comptent dans `eddiesSpent`.** Savoir s'il faut payer dans un contexte donné est ce qu'une simulation doit déterminer : c'est le siège MCTS d'E15 qui compare les deux réponses.
3. **Quand l'Unit qui vole par un effet a quitté le plateau avant la résolution, le comportement actuel est gardé** : le vol revient au joueur et aucune interdiction de pièce ne le couvre. C'est une limite notée, tenue par un test.
4. **Le contrat HTTP du service reste en `1.3`.** La règle de `native/core/CONTRACT.md` — un ajout monte le mineur — prime sur la lettre de la fiche 3.1, qui disait « contrat `1.1` ».
5. **Une même graine sert à tous les adversaires d'une campagne**, comme à toutes ses variantes.

## Conséquences

- Une fiche 4.2 entre dans E14, avant la 5.2 : le service `worker`, les €$ comptés et le test de la limite. E14 compte dix-huit fiches.
- La synthèse sait déjà ranger les deux réponses d'un effet optionnel : `actions` a une ligne `apply_effect` et une ligne `decline_effect` par carte, chacune avec ses parties et ses victoires. `baseline` ne refuse jamais un « may » : une campagne qu'il joue n'a que le cas payé *(constat de la fiche 2.2)*. « Payer ou non dans ce contexte » est un besoin écrit d'E15.
- Compter ces €$ change les comptes des parties qui jouent ces cartes : 5 paiements dans 4 des 81 parties de référence. Aucune campagne d'étude n'est encore stockée ; la 5.2 se joue après la 4.2.
- Le règlement dit qu'un vol a toujours un acteur et ne dit pas lequel quand la pièce n'est plus là : la limite est suivie jusqu'à une précision officielle *(raison donnée par Fable)*. Les numéros de règle sont dans la fiche 0.4 et le code du plugin.
- Le contrat est monté deux fois dans E14 : `1.2` pour la route de campagne (3.1), `1.3` pour les réglages rendus par `GET /health` (3.3). Une requête écrite pour une version antérieure reste acceptée.
- Sur une même graine, le deck étudié reçoit la même main contre chaque adversaire : un écart entre deux adversaires vient de l'adversaire. Plusieurs listes d'une même signature ne montrent pas plus de mains ; seul `seeds` en apporte *(constat de la fiche 3.1)*.
- L'[ADR 0895](0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md) écrivait que `GET /health` ne rend pas le nombre de fils : il le rend depuis la 3.3. Une campagne prend ses propres fils, dans la limite du plafond divisé par les fils du service.

## Corps

Raulnet, 2026-12-25, mot pour mot, dans l'ordre des points :

> « Oui on ajoute le service worker, point suivant »

> « Justement c'est ne action optionel, Donc on peut avoir 2 cas de figure Qaund c'est payer et Qaund ce n'est pas payer, c'est justement ce genre d'action que la simulation doit determiner si dans ce context il faut payer ou pas »

> « Oui on compte ces €$ et le MCTS d'E15 compare, point suivant »

> « Oui on garde le comportement actuel noté comme limite, point suivant »

> « Oui on garde le contrat en 1.3, point suivant »

> « Oui on garde une même graine pour tous les adversaires, écris l'ADR »

> « Pour la dernière question: Oui, un deck tester avec la même graine auras le même tirage face au utres deck, mais il est prévus de faire plusieurs test avec des graines différentes » — précision donnée après l'ADR, au point 5 : c'est le rôle de `seeds`, le nombre de graines d'une campagne, et de la graine de la campagne elle-même.
