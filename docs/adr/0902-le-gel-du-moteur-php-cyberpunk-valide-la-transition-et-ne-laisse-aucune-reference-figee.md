# ADR 0902 — Le gel du moteur PHP Cyberpunk valide la transition et ne laisse aucune référence figée

**Date** : 2026-12-24
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-24) — rédigé par Fable
**Task** : [cyberpunk E12/5.2](../tasks/cyberpunk/E12-retrait-du-moteur-php/5.2-le-gel-la-derniere-reference-du-php.md), [5.3](../tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md)

## Contexte

L'[ADR 0898](0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md) fait du Rust la référence après un gel : la dernière fois que le moteur PHP témoigne. Quatre points restaient ouverts sur ce que ce gel compare et sur ce qu'il laisse derrière lui — les listes comparées, les gardes des vues et des journaux, le corpus des états, le cache du journal d'une session ([4.2](../tasks/cyberpunk/E12-retrait-du-moteur-php/4.2-la-projection-le-journal-et-la-concession-d-une-session-sur-le-rust.md), [4.5](../tasks/cyberpunk/E12-retrait-du-moteur-php/4.5-la-mesure-et-l-export-ecrits-par-le-rust.md)).

## Décision

**Le gel sert uniquement à valider la transition** : il sera obsolète quand le Rust aura pris le relais et que les règles auront évolué. Rien de ce qu'il compare ne devient une référence figée à entretenir.

1. **Les 31 listes sont jouées une fois sur les deux moteurs avant le gel** — les neuf de référence et les 22 de la communauté, par la comparaison à graines, à l'octet. `measure.md` reste sur les neuf listes.
2. **Les trois gardes des vues, des pas et des journaux partent avec le PHP** (`cyberpunk-rust-view-check`, `-step-check`, `-journal-check`) : jouées une dernière fois au gel, supprimées par la 5.3.
3. **Aucune empreinte du corpus des états n'est suivie ; les cinq gardes du corpus restent**, jouées sur le corpus que le Rust exporte.
4. **La clef du cache du journal d'une session porte la version du contenu** que le service déclare.

## Conséquences

- Le résultat de la comparaison des 31 listes s'écrit dans la fiche 5.2, avec ce qu'elle n'exerce pas ; aucune partie de plus n'est suivie.
- Après le retrait, `measure.md` est la seule référence suivie des parties : le Rust la réécrit, et un changement de règle y produit un diff.
- Après le retrait, plus rien ne compare chaque vue de chaque rang des 81 parties : un défaut de masquage ne s'attrape que par un test du Rust ; la 5.3 dit lesquels existent *(conséquence nommée par Fable)*.
- Les cinq gardes du corpus vérifient que le Rust relit ce qu'il écrit et qu'aucun invariant n'est violé ; elles ne comparent plus à rien d'autre.
- La clef du cache suit le contrat quand il passe en `1.1` après le retrait ([ADR 0894](0894-une-simulation-refuse-l-empreinte-d-une-partie-par-un-champ-de-la-requete.md)) ; elle ne protège que si la version monte quand une lecture change *(limite nommée par Fable)*.

## Corps

Raulnet, 2026-12-24, mot pour mot :

> « Donne moi les points à trancher pour le gel un par un »

> « Important ce gel, c'est uniquement pour valier la transition: il sera obsolète quand le rust prendra le relé et que les règle auront évoluer »

> « Oui les trois gardes partent avec le PHP, point suivant »

> « Oui pas d'empreintes et les cinq gardes restent, point suivant »

> « Oui la version du contenu dans la clef, écris l'ADR »

Le point 1 n'a pas reçu de « oui » en propre : Fable l'a proposé (option A, les 31 listes en comparaison à graines, rien de suivi), a dit le retenir sauf avis contraire après le cadrage ci-dessus, et Raulnet est passé aux points suivants.
