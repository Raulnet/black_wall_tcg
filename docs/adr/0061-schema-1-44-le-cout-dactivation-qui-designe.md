# ADR 0061 — Schéma Boardgame 1.44 — le coût d'activation qui DÉSIGNE (`suspended.stage: activation_cost`)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 5 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-09-08
**Statut** : acceptée
**Décideur** : ⚖️ n°2 de la task-102, confirmé par Raulnet le 2026-09-07 (option A)
**Task** : `docs/tasks/task-102-ce-qui-manque-aux-capacites-activees.md`

## Contexte

```
357.2. In addition, pay any non-standard Cost summed in step 3 in any order.
402.3. If legal options are not available for an Activated Ability, it is not legal to activate it.
416.3. When Recycling is listed as a Cost, the action must be able to be completed for the cost to
       be paid. Example: Vi, Destructive has the ability "Recycle 1 from your trash: Give me +1 [M]
       this turn." … If they have no cards in their trash, they can't activate the ability, because
       they can't pay its cost.
416.6. This action, when instructed, is sometimes formatted as "Recycle X from [Zone]." That means
       to take X cards of the instructed player's choice from the relevant zone and recycle them.
       Such an instruction does not target the recycled cards.
```

Cinq cartes du corpus écrivent « *Recycle N from your trash* » comme coût d'une capacité activée
(`Assembly Rig`, `Garbage Grabber`, `Last Rites`, et les deux `Vi, Destructive`), et la 416.3 en
cite une nommément. Les quatre coûts non standard que ce moteur payait jusque-là visent tous la
**source** et se paient sans rien demander ; celui-ci laisse le **choix des cartes** au joueur.

Un arrêt de résolution est le seul mécanisme de ce moteur capable de poser une question au milieu
d'un pas, et `SuspensionStage` en énumérait **huit**. Le cadrage recommandait de **réemployer**
`BaseCost` (383.3.b) avec une zone Trash.

## Décision

`SuspensionStage` gagne un **NEUVIÈME** `case`, `ActivationCost = 'activation_cost'` (416.3), plutôt
que de réemployer `BaseCost` — et `Boardgame::SCHEMA_VERSION` passe de `1.43` à **`1.44`**.

## Conséquences

- **Un payload 1.43 se lit « *tout arrêt qui attend sur un item Pending demande une carte de la
  MAIN, un objet du Board, un coût ou un mode* »**, c'est-à-dire qu'aucun coût d'activation ne
  faisait désigner dans un Trash. C'est la lecture **EXACTE** et non un défaut : le compilateur
  refusait tout coût `recycle` par son nom (`activated_cost:recycle`), donc aucun plateau antérieur
  ne pouvait en ouvrir un ;
- **la relecture LÈVE sur une valeur inconnue** (`SuspensionStage::from()`), la stance des sept
  montées précédentes de ce champ (1.23, 1.25, 1.27, 1.30, 1.31, 1.34, 1.37) : un arrêt qu'un moteur
  plus récent sait poser ne se relit jamais comme un autre arrêt ;
- **c'est le `stage` qui dit quel énumérateur répond**, et c'est ce qui interdit le réemploi que le
  cadrage recommandait. `BaseCost` répond `true` à `asksForACardInHand()` ; le réemployer aurait
  fait décrire une **main** devant une question de **Trash**, c'est-à-dire transformé un prédicat de
  l'arrêt en question à poser au plateau — exactement ce que ces prédicats existent pour éviter.
  Un troisième prédicat de zone est écrit à côté des deux autres (`asksForACardInTheTrash()`), et
  les trois sont **mutuellement exclusifs** : une question porte sur une zone et une seule ;
- **`onAPendingItem()` rend `true`**, comme `BaseCost` : l'item est Pending (329), personne n'a
  résolu, et la réponse rend la capacité payable plutôt qu'elle ne reprend une exécution ;
- **il n'a AUCUNE branche « impayable »**, à la différence de `BaseCost`. Une déclenchée dont la
  main est trop courte est **retirée** de la Chain (383.3.b.1) parce que personne ne l'avait
  offerte ; une activée a été **déclarée** par son contrôleur, et la 402.3 l'a écartée de l'offre
  avant que l'item existe. Ce qui reste est une garde doublée, pour qui contournerait la liste ;
- **rien du coût n'est stocké**, la stance des 1.31, 1.34 et 1.37 : l'arrêt porte le siège, le rang
  (0 — la 403.1.a ne décrit qu'un coût, et un second est refusé par son nom à la compilation) et
  combien de désignations restent dues. La population du Trash se **recompile** de l'artefact à
  chaque question, une compilation étant une fonction pure de (`cardId`, rang de capacité) ;
- **c'est le PREMIER arrêt à candidates de cartes dont le `detail` ne se masque pas** : le Trash est
  de l'Information Publique (108.2.d), là où une main (108.7) et le dessus d'un Main Deck (108.2.a)
  n'en sont pas. Le masquage de la projection cesse donc d'être une question de siège seul, et lit
  l'arrêt ;
- **refermer l'arrêt est un PAS DU MOTEUR et non une décision** : le contrôleur a répondu à toutes
  les questions de la 416.6, donc ce qui reste — refermer, puis finaliser si le pool couvre — ne
  demande plus rien à personne. C'est le critère de découpe de l'[ADR 0008](0008-le-critere-de-decoupe-d-une-tache.md) ;
- **les deux autres coûts de la task-102 ne font PAS monter la version** : un `disempower` (442) et
  un `[A]` dans un coût d'activation (135.2.e.5) ne posent aucune question et ne laissent aucune
  trace dans un payload. Un coût qui DEMANDE est le seul des trois qu'un snapshot doive porter.

## Origine

Écrit avec la tranche 1 de la task-102 (commit `d62796c9`), et non déménagé d'un fichier importé :
`SuspensionStage::ActivationCost` `#pourquoi-pas-basecost` porte le raisonnement au site, et
`.agent/database.md` n'en garde qu'une ligne de tableau.
