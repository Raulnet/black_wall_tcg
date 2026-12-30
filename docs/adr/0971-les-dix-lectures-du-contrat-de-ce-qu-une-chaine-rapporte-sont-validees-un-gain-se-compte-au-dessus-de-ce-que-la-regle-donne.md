# ADR 0971 — Les dix lectures du contrat de ce qu'une chaîne rapporte sont validées, un gain se compte au-dessus de ce que la règle donne

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.6-le-contrat-de-ce-qu-une-chaine-rapporte.md)

## Contexte

La fiche E18/1.6 écrit le contrat des huit sommes et de l'étiquette décidées par l'[ADR 0966](0966-ce-qu-une-chaine-rapporte-se-releve-en-huit-sommes-et-une-etiquette-pour-l-humain-dit-ce-qu-elle-apporte-et-ce-qu-elle-coute.md) : synthèse en `3.8`, playbook en `2.3`. Son agent a posé dix lectures. Deux précisent ou restreignent cet ADR : la 1, qui dit de quoi un gain est fait, et la 4, qui laisse les issues d'un début et les counters d'une carte sans sommes. Fable a mergé la fiche sur la consigne d'enchaîner E18 ; Raulnet a gardé les dix.

## Décision

Les dix lectures sont gardées :

1. Un gain se compte au-dessus de ce que la règle donne, et non en brut.
2. La demande s'appelle `gains`, et ses clefs `eddiesGained`, `cardsGained`, `gigsGained`, `powerGained` et les mêmes en `rival…`.
3. `gains` est refusée sans `combos`, même avec `values`, et la synthèse est en `3.8` dès qu'elle est demandée.
4. Les huit sommes ne sont que sur les chaînes, ni sur les issues d'un début, ni sur un counter d'une seule carte.
5. Un poids dont une campagne n'a pas relevé les sommes les laisse toutes absentes, comme pour les Units.
6. À égalité, l'ordre est les €$, les cartes, les Gigs, la Power, le siège avant l'adversaire à chaque fois.
7. Les mots sont « gagne », « perd », « retire … à l'adversaire » et « laisse l'adversaire gagner … ».
8. « Perd des cartes » et « retire des cartes à l'adversaire » restent dans les seize, alors qu'ils ne sortent jamais.
9. L'étiquette se lit sur toutes les parties du poids, victoires et défaites ensemble, avec les points de chaque entrée à côté de ses mots.
10. Un poids sans les sommes n'a pas d'étiquette du tout, et un poids dont les huit sont nulles en a une vide.

## Conséquences

- **La garde est exacte** (lecture 1), pour `total` et pour `inWins` : `value = 5×(eddiesGained − rivalEddiesGained) + 5×(cardsGained − rivalCardsGained) + 5×(gigsGained − rivalGigsGained) + (powerGained − rivalPowerGained)`. Un gain de 0 veut dire « a eu sa part », pas « n'a rien eu ».
- **Un DRIFT et un counter d'une carte n'ont pas d'étiquette** (lecture 4) : le rapport de décision ne dira ce qu'un DRIFT apporte que si sa chaîne est au livre. Les y ajouter plus tard est un ajout compatible, d'environ 0,7 Mo sur les dix playbooks (calculé, non mesuré).
- **Faire défausser l'adversaire n'est pas dans l'étiquette** (lecture 8) : la value compte les cartes reçues.
- **« Retire » et « laisse » sonnent comme une cause** que la value ne dit pas (lecture 7) ; la réserve est écrite à côté.
- **Deux parties contraires s'annulent dans l'étiquette** (lecture 9) ; `inWins` garde ce qui sépare une victoire d'une défaite.
- **À la 2.5** : `gains` dans le schéma de la configuration, deux gardes PHP que le schéma ne sait pas dire (« les huit ou aucune », l'égalité avec la value), et les formats `3.6` à `3.8` dans la garde d'une synthèse.
- **Non vérifié à la validation** : la suite entière, les tests Rust. Dans l'exemple, l'écart à la règle de chaque tour est recopié à la main de la table des avances.

## Corps

Raulnet, 2026-12-31 :

> « oui aux dix lectures, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
