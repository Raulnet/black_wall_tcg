# ADR 0975 — Les six lectures du relevé de ce qu'une chaîne rapporte sont validées, seule la seconde passe demande les sommes

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.5-le-releve-de-ce-qu-une-chaine-rapporte.md)

## Contexte

La fiche E18/2.5 livre la clef `gains` : les huit sommes sur chaque ligne de chaîne, et elles seules (synthèse `3.8`, [ADR 0971](0971-les-dix-lectures-du-contrat-de-ce-qu-une-chaine-rapporte-sont-validees-un-gain-se-compte-au-dessus-de-ce-que-la-regle-donne.md)). Son agent a posé six lectures. La 1 restreint le livrable de la fiche, qui disait « la série demande la clef » sans distinguer les passes. La 2 ouvre une décision que la 4.3 a reprise. Fable a mergé la fiche dans la nuit du 30 au 31 sur l'accord de Raulnet pour cette nuit, les lectures « retenues en attendant » ; Raulnet les a gardées le matin, fiche par fiche.

## Décision

Les lectures 1, 3, 4, 5 et 6 sont gardées ; la 2 a été reportée à la 4.3, où elle est tranchée (ADR 0977) :

1. Seule la seconde passe de la série, `weighing`, demande `gains`.
2. *Reportée, puis tranchée par l'ADR 0977* : les deux listes rejouées se dérivent de leurs seules campagnes de la 4.3, les huit autres gardent celles d'E17.
3. Les huit sommes sont écrites pour les deux sièges.
4. Un play nommé que personne n'a joué porte huit zéros.
5. La garde refuse une chaîne sans partie qui a gagné quelque chose, en plus des deux gardes de l'ADR 0971.
6. La case du formulaire est offerte non cochée.

## Conséquences

- **Les campagnes des graines 31 et 32 n'ont pas de sommes** (lecture 1) : leur configuration ne change pas, la série les reconnaît toujours — vérifié par Fable sur la base, à blanc.
- **Des centaines de lignes de zéros** (lecture 4) : une liste qui nomme 383 plays les écrit dans chaque case ; sur les 32 parties mesurées par l'agent, les trois quarts de ce que `gains` ajoute. C'est le prix de « les huit ou aucune » sans exception.
- **Huit zéros sans partie ne disent pas « n'apporte rien »** : la 2.6 le tient à la lecture (ADR 0976, lecture 4).
- **Non vérifié à la validation** : le poids de `gains` sur les campagnes 33 et 34.

## Corps

Raulnet, 2026-12-31 :

> « oui aux cinq lectures, la 2 reportée, présente la 2.6 »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes venus du rapport de l'agent n'ont pas été recomptés par Fable, sauf ceux dits lus sur les campagnes 33 et 34.
