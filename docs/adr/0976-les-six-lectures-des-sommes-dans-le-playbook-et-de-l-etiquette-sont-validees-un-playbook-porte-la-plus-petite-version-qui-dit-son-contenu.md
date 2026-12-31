# ADR 0976 — Les six lectures des sommes dans le playbook et de l'étiquette sont validées, un playbook porte la plus petite version qui dit son contenu

**Date** : 2026-12-31
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-31) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.6-ce-qu-une-chaine-rapporte-dans-le-playbook-et-son-etiquette.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.6-ce-qu-une-chaine-rapporte-dans-le-playbook-et-son-etiquette.md)

## Contexte

La fiche E18/2.6 écrit les huit sommes dans chaque poids du playbook et calcule l'étiquette à la lecture (`ChainLabel`), montrée par la page du livre, `make cyberpunk-playbook-show` et l'API. Son agent a posé six lectures ; aucune ne contredit ni ne restreint une décision écrite, la 4 précise la lecture 10 de l'[ADR 0971](0971-les-dix-lectures-du-contrat-de-ce-qu-une-chaine-rapporte-sont-validees-un-gain-se-compte-au-dessus-de-ce-que-la-regle-donne.md). Fable a mergé la fiche dans la nuit du 30 au 31 sur l'accord de Raulnet pour cette nuit, les lectures « retenues en attendant » ; Raulnet les a gardées le matin, fiche par fiche.

## Décision

Les six lectures sont gardées :

1. Un playbook porte la plus petite version qui dit son contenu, et non la dernière qui existe.
2. La lecture du livre accepte dès maintenant les quatre versions, `2.1` et `2.2` comprises, que rien n'écrit encore.
3. La page du livre montre un seul poids par liste, celui de plus grande value totale.
4. Un play que personne n'a joué a une étiquette vide dans l'API, et rien du tout sur la page et dans la commande.
5. Dans l'API, l'étiquette s'appelle `label`, avec `brings`, `costs`, et pour chaque entrée `gain`, `points` et `says`.
6. La garde refuse un `format` qui n'est pas celui du contenu.

## Conséquences

- **Un même livre peut mêler des `2.0` et des `2.3`** (lecture 1) : le livre publié reste identique à l'octet, et la 3.1 et la 3.2 n'ont que leur clef à écrire, la version suit.
- **Des campagnes mêlées** : un poids n'a ses huit sommes que si toutes les campagnes qui ont écrit sa ligne les ont. Ce n'est pas une lecture numérotée de la fiche ; Raulnet ne l'a pas tranchée à part, et le choix de l'ADR 0977 la laisse telle quelle.
- **Le plus grand poids tient souvent à une seule très bonne partie** (lecture 3) : la 5.1 reprend la page avec le livre redérivé.
- **`says` est une phrase en français servie telle quelle** (lecture 5).
- **Non vérifié à la validation** : aucun livre réel ne porte encore de somme ; la première étiquette vraie sortira de la redérivation avec les campagnes 33 et 34.

## Corps

Raulnet, 2026-12-31 :

> « oui aux six lectures, présente la 4.3 »

## Origine

Rédigé le 2026-12-31 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes venus du rapport de l'agent n'ont pas été recomptés par Fable, sauf ceux dits lus sur les campagnes 33 et 34.
