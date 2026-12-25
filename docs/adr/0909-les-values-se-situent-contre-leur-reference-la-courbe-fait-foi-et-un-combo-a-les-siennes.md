# ADR 0909 — Les values se situent contre leur référence, la courbe fait foi, et un combo a les siennes

**Date** : 2026-12-26
**Statut** : acceptée — complète l'[ADR 0908](0908-la-value-se-decompose-en-ressources-un-document-du-core-et-un-dossier-par-jeu.md) et corrige deux de ses réserves
**Décideur** : Raulnet (conversation du 2026-12-26) — rédigé par Fable
**Task** : [cyberpunk E16](../tasks/cyberpunk/E16-values/README.md)

## Contexte

L'ADR 0908 laissait cinq questions ouvertes au cadrage d'E16. Raulnet a apporté une relecture de cet ADR (`.local/cyberpunkTCG/retour-adr-0908-values.md`, non suivie), qui n'y trouve aucune erreur bloquante et pose quatre vigilances ; Fable en a fait quatre questions de plus. Raulnet a tranché les neuf, une par une.

## Décision

1. **Une value sans ligne de base des règles se situe contre le deck adverse et contre la moyenne de toutes les campagnes**, celle du deck qu'on situe comprise : chacun reçoit sa note, puis se place face à la moyenne de la classe.
2. **Une référence à zéro s'affiche 0 %.**
3. **Les Gigs portent deux courbes distinctes** : leur répartition entre les deux joueurs, et le nombre de Gigs avant la victoire. Il y a toujours un Gig en jeu, un tour commençant par un Gig ; un joueur qui n'en a aucun les a chez l'adversaire, 0 % contre 100 %.
4. **Les conversions d'une carte vivent dans un artefact dérivé à côté du CardAst.**
5. **Les values sont une moyenne de tous les matchs joués, et une moyenne par domaine adverse** ; ce sont des éléments nouveaux de la synthèse d'une campagne.
6. **L'étude de Raulnet reste dans `.local`** ; `docs/VALUES.md` en reprend la thèse sans la citer.
7. **La courbe de values fait foi, parce qu'elle vient des campagnes ; l'analyse de la liste doit la confirmer.** Un désaccord est une erreur à corriger : la campagne est trop courte ou manque d'échantillon, ou l'analyse de la liste est fausse.
8. **Chaque point de courbe porte son nombre de parties et sa dispersion** ; une étiquette Aggro, Late ou Contrôle ne se donne que si la forme sort de la dispersion, et le deck est sinon Midrange.
9. **Chaque value se calcule contre sa propre référence** ; le deck adverse est une seconde courbe, calculée contre la même référence et posée à côté.
10. **Une value pour un coup seul n'a pas de sens** : ce qu'il apporte se voit dans la moyenne. Les values d'un combo, elles, sont intéressantes.
11. **La position est une découpe utile des values, et un combo porte aussi le tour moyen où il se déclenche.**

## Conséquences

- **Deux réserves de l'ADR 0908 étaient fausses** *(correction de Fable sur ses propres écrits, après relecture du règlement du plugin)* : « aucun Gig au premier tour », et « les Gigs n'ont pas de ligne de base des règles ». Le début de tour place un Gig du fixer dans la zone du joueur tant que le fixer en a : les Gigs ont une ligne de base des règles. Les numéros sont dans le dossier du plugin.
- **Une piste de victoire porte sa propre échelle, donnée par la règle** *(lecture de Fable sur le point 3)* : elle n'attend pas la moyenne des campagnes pour devenir un pourcentage. La répartition a pour référence le total des Gigs en jeu.
- **La value d'un joueur ne se divise jamais par celle de son adversaire** *(mise en forme de Fable sur le point 9, acceptée)*, pour que les chiffres restent comparables d'un matchup à l'autre.
- **La ligne de base du premier joueur n'est pas celle du second** *(raison donnée par Fable pour le point 11)*.
- **La moyenne des campagnes demande une campagne de référence jouée** avant qu'une value sans ligne des règles ait un pourcentage *(lecture de Fable)*.
- **Écart avec la relecture sur le point 7** : elle recommandait la liste comme clef provisoire et un écart publié ; Raulnet retient la courbe et un écart corrigé. Le désaccord se publie le temps de trouver laquelle des deux causes joue *(lecture de Fable)*.
- **Midrange couvre deux cas** *(réserve de Fable sur le point 8)* : le deck réellement au milieu et la campagne trop courte ; le nombre de parties et la dispersion publiés les séparent. La règle du « sort de la dispersion » se décide sur la dispersion publiée des listes, pas d'avance *(proposition de Fable)*.
- **Le point 10 ferme ce que l'ADR 0908 n'écartait que par une lecture** : aucune note de value par coup dans l'état d'une partie ni dans une synthèse. Le bilan d'un coup, ressource par ressource, reste un relevé (ADR 0908, point 6).
- **Les combos se comptent par le siège en recherche d'E15** : leurs values demandent cette étape, ou une définition du combo qui ne l'attende pas *(remarque de Fable, à trancher au cadrage)*.

## Corps

Raulnet, 2026-12-26, mot pour mot, dans l'ordre des questions :

> « la référence seras le deck adverse, et la moyenne de toute les autre campagne. Comme pour des éléve en classe, chacun fait son control, reçois une note et ensuite ce positionne face à la moyenne »

> « oui, lui comprit, ensuite si O% »

> « oui quand la référence vaut 0 on affiche 0%, pour les gig si il n'a aucun gig çà value est 0% Vs Adversaire (100%) & 0% vers la victoire Vs Adversaire X% vers la victoire »

> « Oui la A, Important il y auras toujours un gig, un tours commence tjours avec un GIG, et si un joueur n'as pas de GIG, c'est qu'ils sont chez l'adversaire donc 0% Vs 100% »

> « Alors, justement ces "values" seront une moyenne de tout les match jouer, et on auras aussi une moyenne par domain Vs GGB, Vs RRG, etc... »

> « Oui, ce sont de nouvelle élément de la synthése »

> « A »

> « La courbe de values est la référence, cars elle vient de campange, la liste doit la confirmer sinon il y à une erreur et il faut corriger, sois la campagne est trop courte ou manque d'echantillon, sois l'analyse de la liste est érroné et il faut la corriger »

> « la C mais pas "non déterminé" > "midrange" »

> « Attention: pour les Gig il y a 2 courbes différentes, La première comment les gig sont réparties ett combien de gig avant la victoire. 2 cour différente »

> « oui tout est obn »

> « Un value pour un coup n'as pas de sens et ce veras dans la moyenne, par contre les values des combos est intéressante »

> « Oui la position est utile, mais aussi le tour moyen ou un combo est déclencher »
