# ADR 0933 — Une campagne garde ses cent combos les plus fortes par siège et par position, aucune sans value, et leurs résultats s'indexent par combo

**Date** : 2026-12-28
**Statut** : acceptée ; amende l'[ADR 0918](0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md) (le grain de la limite) et le point 9 de l'[ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)
**Décideur** : Raulnet (conversation du 2026-12-28) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md`](../tasks/cyberpunk/E17-playbook/2.5-la-coupe-des-combos-reprise.md), [`2.6`](../tasks/cyberpunk/E17-playbook/2.6-les-resultats-indexes-par-combo.md)

## Contexte

La fiche E17/2.3 a plafonné à 200 le nombre de combos gardées, parce que PHP approchait sa mémoire en relisant la synthèse d'une campagne contre sept signatures (289 Mo sur 512). Raulnet a demandé si la synthèse ne pouvait pas aller en base, puis par une table tampon ; Fable a proposé de la stocker par parts. Raulnet a alors relevé le paradoxe, et Fable a compté une campagne stockée — la n° 12 de la base de développement, `mcts` des deux côtés, 104 parties, une signature adverse, limite 100 :

- 2 645 lignes de combos, pour 104 parties ; 2 215 suites distinctes, 1 447 en ignorant l'ordre ;
- 1 449 lignes (55 %) sont des suites hors du graphe, qui ne peuvent pas devenir un play ;
- 295 lignes ont une value nulle ou négative, dont 203 suites liées ;
- 723 lignes (27 %) n'ont été jouées que dans une partie ;
- la limite s'applique par siège, par famille et par longueur, à chaque position : 24 cases de 100 par signature adverse.

Garder les 100 plus fortes suites liées à value positive, par siège et par position, laisse 400 lignes par signature au lieu de 2 645, environ 0,3 Mo au lieu de 2.

## Décision

Une campagne ne stocke aucune combo sans value. Elle garde les 100 plus fortes, par siège et par position, pour chaque signature adverse. Les résultats s'indexent ensuite par combo : une combo a plusieurs performances, selon le matchup.

## Conséquences

- **Le grain de la limite change** : par siège et par position pour chaque signature adverse, toutes longueurs confondues, et non plus par famille et par longueur ([ADR 0918](0918-une-combo-se-classe-par-la-value-qu-elle-creuse-et-deux-cartes-du-meme-tour-en-font-une.md)). Le réglage `combos.limit` de la fiche 2.3 reste, avec ce sens.
- **« Sans value » est une value nulle ou négative** *(lecture de Fable)* : la suite n'a creusé aucune avance.
- **Les suites hors du graphe ne sont plus comptées par défaut** *(proposition de Fable, non contredite)* : une configuration peut encore les demander.
- **Un début reste écrit à côté de ses dérives** *(lecture de Fable)* : l'arbre d'un play en a besoin, même quand le début n'est pas parmi les cent.
- **Une combo vue une seule fois peut rester parmi les cent** : le classement est sur la value totale ; sur la campagne n° 12, 47 des 100 d'une case n'ont qu'une partie. Aucun plancher de parties n'est posé ; chaque ligne porte ses parties.
- **Mélanger les longueurs peut favoriser les suites longues** *(réserve de Fable)* : la fiche 2.5 le mesure.
- **L'index par combo** *(lecture de Fable)* : pour une combo, par ses cartes ([ADR 0915](0915-une-combo-appartient-a-ses-cartes-tout-deck-qui-les-a-y-a-acces-son-identite-est-ses-cartes-liees.md)), ses performances par campagne, signature adverse, position et siège. C'est une table du plugin, dérivée des synthèses stockées et reconstruite par une commande ; la bibliothèque et les playbooks la lisent.
- **Le stockage de la synthèse par parts n'est pas retenu** : la synthèse redevient petite. Ce qui est stocké reste une synthèse, rien de brut ([ADR 0897](0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)).
- **Le plafond de 200 de la fiche 2.3 est à remesurer** : il tenait à la mémoire de PHP sous l'ancien grain.
- **Un play faible ou rare garde son poids par la campagne qui le nomme** (fiche 2.4) : la coupe ne l'écrit plus d'elle-même.

## Corps

Raulnet, 2026-12-28, à la lecture du plafond de 200 :

> « Question, ne peut on pas mettre les synthese en DB, plutôt que de les stocker pendans les simulation? »

> « Sans correctif on ne pourra pas faire de grosse simulation »

> « Autre idée, on peut stocker les resultat dasn une table "tampon/buffer" puis c'est SQL qui fait la synthese , à la fin de la simu on purge la table buffer ? »

Puis, Fable ayant dit que PHP gonflait la synthèse en la relisant :

> « Ok, donc la synthese est trop grande, c'est paradoxale car sont but était de synthetiser la campagne e simulation »

> « 4581 ligne de combos?? sans doublons ?? »

Puis, sur le compte de la campagne n° 12 :

> « Ok, on à un problème ici, pas besoin e stocker de combos/chains qui non pas de values, est pour moi on garde les 100 plus fortes »

Et, à la question du grain des cent :

> « par siège et par position pour chaque signature adverse, ensuite indexer les result par combos. Un combo as plusieur performance en fonction du matchup »

## Origine

Rédigé le 2026-12-28 depuis la conversation ; les comptes viennent de la campagne n° 12 de la base de développement, lue par Fable.
