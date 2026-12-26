# ADR 0910 — Les values de Cyberpunk se relèvent à la fin du tour, quatre entrent dans la courbe agrégée

**Date** : 2026-12-26
**Statut** : acceptée — complète l'[ADR 0909](0909-les-values-se-situent-contre-leur-reference-la-courbe-fait-foi-et-un-combo-a-les-siennes.md)
**Décideur** : Raulnet (conversation du 2026-12-26) — rédigé par Fable
**Task** : [cyberpunk E16/0.1](../tasks/cyberpunk/E16-values/0.1-les-documents-des-values.md)

## Contexte

La fiche E16/0.1 a écrit `docs/VALUES.md` et la première déclaration des values de Cyberpunk, et laissé douze points « à trancher » : trois pour tout jeu (V1 à V3), neuf pour Cyberpunk (Q1 à Q9). Le plus lourd : la distance à la victoire monte seule, un Gig entrant à chaque tour, et tirait toute courbe agrégée vers la forme « Late ». Raulnet les a tranchés un par un, sur une table d'options et une recommandation de Fable à chaque fois.

## Décision

1. **Les Gigs entrent dans la courbe agrégée par une seule value**, les Gigs du joueur contre ce que la règle donne à ce tour ; la répartition et la distance à la victoire restent deux courbes du détail, hors de la moyenne (V3, Q6).
2. **Une value se calcule à la fin du tour, pas au début** : on pose son Gig au début, et on voit à la fin ce qu'on a volé ou perdu (Q2).
3. **Un 0 % dû à une référence nulle entre dans la moyenne** (V1).
4. **La ligne de base des €$ compte la vente du tour** : 3 + le numéro du tour ; au tour 1 du premier joueur, trois Legends et une carte vendue, dont deux épuisées (Q3).
5. **`value_card` compte les cartes reçues** ; la taille de la main est une courbe du détail (Q4).
6. **`value_power` prend la Power courante de toutes les Units au field, prêtes ou non, bonus du tour compris** : un bonus qui ne dure qu'un tour fait un pic sur la courbe (Q5).
7. **Ni la Street Cred, ni le trash, ni les Legends ne sont des ressources avec leur value** ; le modèle évoluera au besoin (Q1).
8. **Le deck n'a pas de value** : le vrai indicateur est `value_card` (Q8).
9. **Les €$ redressés en fin de tour comptent** : ils font un pic sur la courbe, et leur effet se lit ensuite sur la Power, la sienne ou celle de l'adversaire (Q9).
10. **Dans le bilan d'un combo, une ressource qui se renouvelle reste sur sa ligne « par tour », sans total** (Q7).
11. **Chaque point de courbe publie son nombre de parties, l'écart entre les parties et la marge d'erreur sur la moyenne** (V2).
12. **Le moteur relève les values des deux joueurs à la fin de chaque tour de la partie** ; la courbe agrégée se trace sur les points pris à la fin de son propre tour.

## Conséquences

- **Quatre values entrent dans la courbe agrégée de Cyberpunk** : les €$, les cartes reçues, la Power au field, les Gigs contre le rythme de la règle. Trois courbes restent au détail : la répartition des Gigs, la distance à la victoire, la taille de la main *(mise en forme de Fable)*.
- **Pour tout jeu** *(lecture de Fable sur le point 1, écrite dans `docs/VALUES.md`)* : une piste de victoire entre dans la moyenne contre le rythme que la règle lui donne, pas contre son échelle de victoire, qui monte pour tous les decks.
- **Le relevé de la Power se fait entre les deux pas de la fin du tour** *(lecture de Fable sur le point 6, confirmée)* : après les effets de fin de tour, avant que les effets « ce tour-ci » soient retirés. Le numéro est dans le dossier du plugin.
- **La ligne de base des €$ au tour 1 du premier joueur vaut 2**, ce qui peut payer ; le document écrit aussi les quatre sources *(lecture de Fable sur le point 4, confirmée)*.
- **Le total d'un Eddie jusqu'à la fin moyenne des parties se calcule à côté du bilan**, quand une campagne existe ; il dépend du matchup *(proposition de Fable, acceptée avec le point 10)*.
- **La marge d'erreur est celle qui dit si une forme sort du bruit** ; l'écart entre les parties dit si le deck est régulier *(lecture de Fable sur le point 11)*.
- **Une value en explique une autre au tour suivant** *(lecture de Fable sur le point 9)* : les courbes nommées se lisent ensemble.
- **Sous `baseline`, qui ne réagit pas, les €$ redressés en fin de tour montent la value sans servir** *(réserve de Fable)* : la value dit ce qu'on peut payer, pas ce qu'on a payé.
- **Restent ouverts** (ADR 0909) : la règle qui dit quand une forme sort du bruit, à décider sur la dispersion publiée ; les values d'un combo, qui demandent une définition du combo ; la campagne de référence à jouer avant que `value_power` ait un pourcentage.

## Corps

Raulnet, 2026-12-26, mot pour mot, dans l'ordre des questions :

> « A »

> « Attention, la values est calculer à la fin du tours, pas au debus, Donc au debut du tour on joue un Gig, mais on peu s'enfaire voler un ou surtout en voler un à un autre. Donc oui le 0% rentre dans la moyenne »

> « oui la A, tour 1 du premier joueur à 3 eddies +1 vendus (dont 2 epuiser) »

> « la A »

> « la A et 1, par contre il faut compter les bonus, on ne les veras pas au tours suivant çà feras un pique sur la courbe »

> « on a garde aucune, au besoin on feara évoluer le model »

> « A, le vrai indicateur c'est value_card le deck est inutiles »

> « Oui, il compte, çà donnera un pique sur la courbe comme si un tour on gagner +€$, et inderectement la courbe power montera ou decendras pour l'adversaire car on joue plus de carte »

> « A »

> « a »

> « Ok, on prend tes reco »
