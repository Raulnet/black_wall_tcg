# ADR 0903 — Avant le gel les listes portent leurs domaines ; après E12, trois fiches précèdent E14

**Date** : 2026-12-24
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-24) — rédigé par Fable
**Task** : [cyberpunk E12/5.0](../tasks/cyberpunk/E12-retrait-du-moteur-php/5.0-les-listes-de-decks-portent-leurs-domaines.md), [5.2](../tasks/cyberpunk/E12-retrait-du-moteur-php/5.2-le-gel-la-derniere-reference-du-php.md), [5.3](../tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md)

## Contexte

Neuf points restaient ouverts à la fin de la vague 4 d'E12, trouvés par ses fiches ou laissés sans réponse en route. Raulnet les a tranchés un par un, sur une table d'options et une recommandation de Fable. Les quatre points du gel sont dans l'[ADR 0902](0902-le-gel-du-moteur-php-cyberpunk-valide-la-transition-et-ne-laisse-aucune-reference-figee.md).

## Décision

1. **L'écriture d'un snapshot qui relit tous ceux de la partie se corrige dans une fiche du Core, à part, après E12.** L'idée d'un état initial suivi des seuls coups est une piste à cadrer plus tard, pas cette fiche.
2. **`random` reste offert à l'écran de création**, `baseline` par défaut.
3. **La liste de référence qui porte le pseudonyme de son auteur est renommée `yyr_river`, avant le gel.**
4. **Le nom d'un deck porte le code de ses domaines, partout** — les listes de référence comme celles de la communauté ; un deck identique à une liste présente est refusé à la récolte.
5. **Les défauts de masquage que le Rust reproduit se corrigent dans une fiche après E12, avant E14.**
6. **Le vol d'un Gig par un effet se corrige avant E14**, avec la fiche du masquage.
7. **Les tests d'API de session gardent leur forme actuelle jusqu'au retrait** : deux parties comparées par les routes, deux par le service.
8. **La 5.3 s'enchaîne si le gel ne montre aucun écart** ; Fable ne s'arrête que sur un écart.
9. **Toutes les listes présentes sont jouées une fois sur les deux moteurs au gel** — le point 1 de l'ADR 0902, confirmé.

## Conséquences

- Une fiche 5.0 entre dans E12, avant la 5.2 : elle renomme, régénère `measure.md` et les vecteurs sous les deux moteurs et prouve que seuls des noms ont bougé. E12 compte vingt-huit fiches.
- Le code de domaines se CALCULE depuis les trois Légendes de la liste et ne se saisit pas : une lettre par Légende, la couleur en double d'abord puis l'autre (`yyr`, `bbg`), trois couleurs différentes par ordre alphabétique, une seule couleur en trois fois sa lettre (`bbb`, `yyy`) *(convention proposée par Fable, la forme d'une seule couleur corrigée par Raulnet)*. Le code compte s'il est un mot entier du nom, où qu'il soit : il ne s'ajoute que s'il manque *(choix de Fable)*.
- **Renommer change l'ordre de tri des listes, donc la graine de 45 des 81 parties de référence** (la graine d'une paire est le rang de ses listes triées par nom de fichier) : elles sont régénérées sous les deux moteurs et comparées à l'octet, accepté par Raulnet.
- Le pseudonyme reste dans l'historique git : il n'est pas réécrit *(limite nommée par Fable)*. La règle de l'[ADR 0901](0901-les-decks-de-la-communaute-cyberpunk-se-recoltent-sans-auteur-par-leur-uuid.md) s'applique désormais aussi aux listes d'avant elle.
- Le préfixe `ola` de trois listes de référence est gardé : ce n'est pas un pseudonyme *(confirmé par Raulnet)*.
- Entre E12 et E14 passent trois fiches : le masquage et le vol d'un Gig, corrigés dans le Rust seul avec un test chacun et un diff lisible dans `measure.md` ; l'écriture d'un snapshot, dans le Core. Ce sont les premières où une règle évolue sans le PHP.
- La 5.3 mesure la durée finale des tests d'API de session et dit pourquoi si elle ne revient pas près des huit minutes d'avant la vague 4.
- Le rapport du gel nomme ce que les comparaisons n'exercent pas, même sans écart.

## Corps

Raulnet, 2026-12-24, mot pour mot, dans l'ordre des points :

> « Question pour les snapshot. ceci stock presque tout les coup et donc à chaque fois l'etat complet en entier. çà ne couterais pas moin cher d'avoir un etat initial, stocker les mouvement uniquement. ? »

> « Oui une fiche à part après E12, point suivant »

> « Oui on laisse random à l'écran, point suivant »

> « Oui on renomme avant le gel en yyr_river, point suivant et aussi rajouter dans le nom d'un deck les domain rry, bbg, etc... »

> « Oui le code de domaines partout, point suivant »

> « Oui une fiche après E12 avant E14, point suivant »

> « Oui avant E14 avec la fiche du masquage, point suivant »

> « Oui on garde l'état actuel jusqu'au retrait, point suivant »

> « b » — au point 8, dont l'option B était : « J'enchaîne si tout est vert. La 5.3 part dès que le gel ne montre aucun écart ; je ne m'arrête que sur un écart ». Fable recommandait de s'arrêter après le gel.

> « a » — au point 9, dont l'option A était : « Confirmer ».

> « Oui on garde yyr_river et on régénère les 45 parties, et plutot que monob bbb ou yyy marche aussi » — après le rapport de la 5.0, arrêtée sur ces 45 parties.

> « ola n'est pas un pseudonyme, on le garde »
