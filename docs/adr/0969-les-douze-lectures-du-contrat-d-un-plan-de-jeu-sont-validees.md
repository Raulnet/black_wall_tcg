# ADR 0969 — Les douze lectures du contrat d'un plan de jeu sont validées

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.3-le-contrat-d-un-plan-de-jeu.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/1.3-le-contrat-d-un-plan-de-jeu.md)

## Contexte

La fiche E18/1.3 écrit le contrat d'un plan de jeu dans le playbook, en `2.1`, par ajout seul : la clef `plans`, et `heldDrifts`, qui corrige les contres perdus du premier livre ([ADR 0962](0962-les-sept-lectures-du-premier-livre-publie-sont-validees.md)). Son agent a posé douze lectures. Fable a mergé la fiche sur la consigne d'enchaîner E18 et les a retenues en attendant ; Raulnet les a gardées toutes.

## Décision

Les douze lectures sont gardées :

1. Un plan est un parcours écrit, quelle que soit sa longueur, un seul pas compris.
2. La ligne d'un plan est le plan plus long, qui commence par lui, de plus grande value totale.
3. Un plan que rien ne prolonge a un BREAK quand sa fenêtre se ferme.
4. On garde tous les plans que les campagnes écrivent, rangés par value totale, la coupe restant par parties jouées.
5. La suite d'un BREAK est recopiée telle quelle sur le plan, avec une seule marque de plus, `onLine`, quand le pas venu trop tard est celui de la ligne.
6. La suite d'un BREAK reste hors du playbook pour un début de chaîne, pour le moment.
7. Le plan généraliste est écrit par position, comme les autres, et le plan par défaut est le premier de sa liste.
8. Le plan généraliste additionne les matchups, sans les peser.
9. Les plans ne viennent que des campagnes où la liste est le deck étudié.
10. Un plan cite jusqu'à trois parties à rejouer.
11. Un play écarté laisse les plans intacts.
12. Le DRIFT que la ligne a toujours suivi s'écrit à part, dans `heldDrifts`, et non dans `drifts` à zéro partie.

## Conséquences

- **Un « plan » d'un pas n'est souvent que le début d'un autre** (lecture 1).
- **Une seule partie très forte peut désigner la ligne**, qui peut avoir une value négative (lecture 2), comme chez les débuts ([ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)).
- **Un plan mené au bout et un plan cassé se comptent tous deux en BREAK** (lecture 3) : le siège d'E19 ne les distingue pas par ce seul compte.
- **Un plan rare et fort peut être coupé avant d'être rangé** (lecture 4).
- **La 2.2 compte la suite d'un BREAK sur les débuts de chaîne, et rien ne la lit encore** (lecture 6).
- **Il y a un plan par défaut en premier et un en second** (lecture 7) ; **une signature jouée par deux listes compte double** dans le plan généraliste (lecture 8).
- **Un plan peut nommer un pool qui n'est plus dans l'index**, jusqu'à la série suivante (lecture 11).
- **Qui veut tous les DRIFT d'un début lit deux listes** (lecture 12).
- **Les versions du playbook** : la 1.3 a la `2.1` ; la 1.4, puis la 1.6, prennent les suivantes.
- **À la 3.1** : écrire `heldDrifts` (`StartWeight::drift()`, la somme des contres de `PlaybookGuard`, la phrase de `BookPage` qui compte les perdus), et apprendre à `BookReader` à lire plus d'un format.
- **Non vérifié à la validation** : la suite entière, les gardes Rust. Aucun plan ne sort encore d'une vraie campagne ; deux des six parties de l'exemple sont écrites à la main.

## Corps

Raulnet, 2026-12-30 :

> « oui aux douze lectures, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Les conséquences sont une lecture de Fable ; les comptes sont ceux du rapport de l'agent, que Fable n'a pas recomptés.
