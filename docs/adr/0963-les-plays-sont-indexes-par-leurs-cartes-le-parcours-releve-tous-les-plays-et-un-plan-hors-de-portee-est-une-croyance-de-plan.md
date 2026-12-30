# ADR 0963 — Les plays sont indexés par leurs cartes, le parcours relève tous les plays, et un plan hors de portée est une croyance de plan

**Date** : 2026-12-30
**Statut** : acceptée ; précise l'[ADR 0930](0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md) et en remplace les points 12 et 16
**Décideur** : Raulnet (conversation du 2026-12-30, une question à la fois) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/README.md`](../tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/README.md)

## Contexte

E18 a été cadrée le 2026-12-28, avant qu'E17 livre son premier livre. Depuis, un counter est devenu une catégorie de play ([ADR 0941](0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md)), le tempo a été placé dans E20 ([ADR 0954](0954-une-unit-de-power-0-posee-en-leurre-est-un-counter-qui-prend-du-tempo-le-tempo-est-un-kpi-mesure-contre-le-plan-de-jeu-par-le-moteur-de-decouverte.md)), et le premier livre a été publié ([ADR 0962](0962-les-sept-lectures-du-premier-livre-publie-sont-validees.md)). Sa bibliothèque porte 996 plays, tous de nom unique (cartes dans l'ordre, et liens), mais qui se recouvrent : 968 suites de cartes, 667 ensembles de cartes, 78 premières cartes ; 351 suites sont le début d'une autre. Deux points de l'ADR 0930 restaient ouverts : ce qui fait qu'une main ouvre un plan, et la fenêtre d'un retour après un BREAK.

## Décision

1. **Le parcours relève tous les plays, counters compris**, chacun avec sa catégorie.
2. **Les plays sont indexés par leurs cartes.** Une carte mène à des pools de cartes, ou à elle seule ; un pool de cartes mène à un pool de plays, d'ordres différents et d'intentions différentes.
3. **L'index sert le moteur** : des cartes en main et sur le board, il trouve plus facilement la meilleure action ; avec le livre de croyance, il pourrait chercher une intention.
4. **Une main ouvre un plan quand elle tient toutes les cartes du pool de son premier pas**, si le board est vide ; sinon le board compte aussi.
5. **Une main insuffisante pour un plan ouvre une croyance de plan, ou plusieurs** : selon le tirage, le plan se poursuit. **Un plan démarré puis BREAK devient lui aussi une croyance**, qu'on pourrait rejoindre, et il faut trouver un nouveau plan lié au nouveau contexte.
6. **Les croyances sont calculées par la fonction** ; la campagne ne relève que ce qui est joué.
7. **Les données de simulation incomplètes ne sont pas un souci pour le moment** : E18 vérifie le fonctionnement de base. Les mesures et les ajustements viendront plus tard.

## Conséquences

- **Deux plays de mêmes cartes ne sont pas des doublons** : ce sont deux entrées du même pool. Le contenu du livre ne change pas ; il gagne un index, dérivé de ses fichiers, sans campagne.
- **Un pool ignore les répétitions d'une même carte** *(lecture de Fable, annoncée et non contredite)* : c'est la clef que des cartes en main et sur le board retrouvent. 667 pools sur le premier livre.
- **Le parcours se lit au niveau du pool, avec l'intention à côté** *(lecture de Fable, non contredite)*. Dans une partie, il écrit le play le plus long reconnu depuis une racine, une seule fois.
- **« Intention » est le mot de Raulnet.** Ce qui s'en rapproche dans le livre est la catégorie d'un play et la forme d'un counter ; le contrat de l'index dit ce qu'il écrit sous ce mot, et Raulnet le relit.
- **Les plays nommés à une campagne se choisissent par pool** *(proposition de Fable, sans réponse)* : la limite reste de 200 noms.
- **Le point 12 de l'ADR 0930 est remplacé.** Après un BREAK, le relevé écrit deux faits : le nouveau plan ouvert, et si l'ancien a été rejoint, avec l'écart en tours. Il n'y a plus de liste fermée de quatre suites, ni de fenêtre : une croyance dure tant que le plan reste rejoignable, donc le relevé suit jusqu'à la fin de la partie.
- **Le point 16 de l'ADR 0930 est tranché** par les points 4 et 5.
- **La main partielle et la suite d'un BREAK sont le même calcul** : la chance de rejoindre un plan en croyance. La fonction reçoit une main et un board ; au mulligan, le board est celui des Legends de la liste.
- **La croyance de plan porte sur les plans du siège lui-même** ; le livre de croyance de l'[ADR 0942](0942-le-siege-lit-le-contexte-et-tient-un-livre-de-croyance-sur-son-adversaire.md) porte sur l'adversaire. Le siège qui se sert de l'index pour décider, et la recherche d'une intention, sont à E19.
- **On ne sait pas, dans les parties jouées, quelles croyances un siège a abandonnées** (point 6) : seules celles qu'il a rejointes se voient.
- **Des trois constats du premier livre**, deux attendent la première série à volume (la ligne désignée par la value totale ; la value qui compte toute la fenêtre) ; le troisième, les contres perdus avec les DRIFT non écrits, se corrige dans E18.
- **À vérifier dans E18** : neuf paires de plays ne diffèrent que par un lien « équipée sur » ou « joué par » ; Fable soupçonne le même geste relevé deux fois, sans l'avoir vérifié sur une trace.

## Corps

Raulnet, 2026-12-30 :

| Question | Réponse de Raulnet |
|---|---|
| Un counter entre-t-il dans le parcours d'un plan ? | « oui, le parcours relève tous les plays, counters compris » |
| Quels plays nomme-t-on à la campagne ? | « Question est ce que tout les play sont unique ? » puis « n'as ton pas 2 fois le même play pour des usage différent ? » |
| *(sur les plays de mêmes cartes)* | « De mon point de vue, les play sont relier au cartes. Donc une carte peut être relier à un pull de carte ou mono cartes, qui eu sont relier a un pull de play, avec des ordres différent et des intension différentes. Ainsi les play sont indéxé » |
| *(à la suite)* | « Ainsi en fonction des cartes en main et sur le board, le moteur doit trouver plsu facilement la meilleur action, indirectement, avec le livre de croyance, le moteur pourrais chercher une intention » |
| Une main ouvre-t-elle un plan quand elle tient toutes les cartes du pool de son premier pas ? | « oui, elle tient toutes les cartes du pool du premier pas, si le board est vide sinon il faut aussi prendre en compte le board » |
| Relève-t-on un retour jusqu'à la fin de la partie ? | « Si on pars de la question précedente une main inssuisante pour un plan, ouvre une "croyance de plan(s)", et enfonction du tirzage, je pourrais poursuivre mon plan, Le break est similaire mais à l'inverse, le plan à démarer, mais est "BREAK" il devient donc une croyance qu'on pourrais rejoindre et on dopit trouver un nouveaui plan lier au nouveau context. » |
| Les croyances sont-elles calculées par la fonction, la campagne ne relevant que ce qui est joué ? | « oui, les croyances sont calculées par la fonction » |
| Laisse-t-on deux des constats du premier livre pour avant la série à volume, en corrigeant le troisième dans E18 ? | « Oui, pas de soucis sur des data de simulation incomplète, ela viendras en temps voulus. Pour le moment on verifie le fonctionnement de base. Les mesures et ajustement viendrons plmus tard » |

## Origine

Rédigé le 2026-12-30 depuis la conversation, sans texte antérieur à recopier. « Pool » est écrit ainsi par Fable, là où Raulnet écrit « pull » ; il a repris « pool du premier pas » dans sa réponse. Les comptes du contexte ont été faits par Fable sur `Resources/Plays/library.json`. Les conséquences sont une lecture de Fable ; celles que Raulnet n'a pas confirmées le disent.
