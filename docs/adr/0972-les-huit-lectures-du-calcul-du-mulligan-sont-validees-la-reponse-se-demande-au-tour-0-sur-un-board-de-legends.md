# ADR 0972 — Les huit lectures du calcul du mulligan sont validées, la réponse se demande au tour 0, sur un board de Legends

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.3-le-calcul-du-mulligan.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.3-le-calcul-du-mulligan.md)

## Contexte

La fiche E18/2.3 livre `Playbook/Mulligan` : pour une main et un board, la valeur de la main, celle d'une repioche, les plans ouverts et les croyances de plan, selon le contrat de la 1.4 ([ADR 0970](0970-les-quatorze-lectures-du-contrat-de-la-main-sont-validees-une-legend-face-cachee-compte-sur-le-board-et-la-main-ultime-peut-etre-plus-courte-que-six.md)). Son agent a posé huit lectures. Deux s'écartent d'un texte écrit : la 1, de la fiche, qui faisait lire l'index des plays ; la 2, qui restreint « sinon il faut aussi prendre en compte le board » ([ADR 0963](0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md), point 4). Fable a mergé la fiche dans la nuit du 30 au 31 sur l'accord de Raulnet pour cette nuit, les lectures « retenues en attendant » ; Raulnet les a gardées le matin, fiche par fiche.

## Décision

Les huit lectures sont gardées :

1. La fonction se passe de l'index des plays et lit les pools sur les plans eux-mêmes.
2. Un board qui porte autre chose que des Legends de la liste est refusé, et tout autre tour que 0 aussi.
3. La main ultime d'un plan se lit avec les poids écrits à côté de ce plan, et, s'il n'y en a pas, avec ceux de la réponse.
4. Un plan de Legends seules a une main ultime vide, que toute main tient, et le schéma l'admet.
5. Deux premiers pas de même pool et d'intentions différentes restent deux croyances, sans clef de plus.
6. Un adversaire inconnu prend les nombres de tous les adversaires, et la réponse dit encore `generalist` quand il n'y en a pas non plus.
7. La fonction recalcule la repioche, les mains ultimes et la main fonctionnelle, au lieu de lire celles du livre.
8. Les deux valeurs se comparent arrondies au centième, comme elles sont écrites.

## Conséquences

- **Aucune question en cours de partie** (lecture 2) : le board de la 4.1 ne sert qu'à retirer ou retourner une Legend. « Quelle est ma meilleure suite » avec des cartes déjà jouées revient à E19, avec le siège à plan. C'est une restriction du point 4 de l'[ADR 0963](0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md).
- **Le schéma change à la 3.2** (lecture 4) : `Playbook.schema.json` refuse aujourd'hui une main ultime vide (`minItems: 1`), et huit des dix listes ont au moins un play de Legends seules.
- **Un plan dont le pool est celui d'un play écarté reste lu** (lecture 1) ; les pools que la main approche sans qu'un plan les vise se lisent par `PlayPools`.
- **La 4.1 vérifie la signature adverse** (lecture 6) : mal écrite, elle se lit comme un adversaire inconnu.
- **Un livre retouché à la main ne se voit pas dans la réponse** (lecture 7), seulement à la garde de la 3.2.
- **Non vérifié à la validation** : aucun poids ni aucun plan ne sort encore d'une vraie campagne ; que la somme des poids prédise une main est à la 3.3.

## Corps

Raulnet, 2026-12-31 :

> « oui aux huit lectures, présente la 2.1 »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes venus du rapport de l'agent n'ont pas été recomptés par Fable, sauf ceux dits lus sur les campagnes 33 et 34.
