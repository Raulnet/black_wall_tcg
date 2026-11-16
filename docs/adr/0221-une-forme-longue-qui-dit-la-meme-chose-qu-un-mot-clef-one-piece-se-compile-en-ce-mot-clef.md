# ADR 0221 — Une forme longue qui dit la même chose qu'un mot-clef One Piece se compile en ce mot-clef

**Date** : 2026-11-16
**Statut** : acceptée
**Décideur** : Raulnet (en relisant avec Fable les instructions `attack` restées non résolues après la montée du schéma)
**Task** : `docs/tasks/one-piece/E4-compilateur/2.4.3-les-conditions-de-l-attaque-et-les-formes-longues-d-un-mot-clef.md`

## Contexte

Onze instructions `attack` restaient non résolues : neuf finissent par « on the turn in which it is played », deux par
« unless … ». Fable proposait une durée ; Raulnet a corrigé : ce sont des **conditions de l'attaque** — une carte ne
peut pas attaquer le tour où elle est jouée, sauf avec `[Rush]` —, puis a rappelé ce que Riftbound a déjà montré : un
concept de règle naît écrit en toutes lettres sur un premier Set, puis un mot-clef le formalise.

## Décision

Quand un texte imprimé et un mot-clef veulent dire la même chose, le texte se compile en ce mot-clef.

## Conséquences

- « this Character can attack Characters on the turn in which it is played » est `[Rush: Character]` écrit en toutes
  lettres : il se compile en ce mot-clef, et un moteur n'a qu'une chose à connaître.
- **Lecture de Fable, pour que la règle ne devienne pas une approximation** : l'équivalence se **déclare**, forme par
  forme, dans le dictionnaire des mots-clefs, avec une carte qui l'imprime et la règle qui fonde le mot-clef ; elle ne
  se devine jamais. Une forme qui dit *presque* la même chose — une cible de plus ou de moins, une condition en plus —
  n'est pas le mot-clef : elle se lit pour ce qu'elle dit, ou elle reste un reste nommé.
- L'artefact garde la trace de ce qui est imprimé : le nœud du mot-clef porte sa source (le texte en toutes lettres) et
  dit qu'il vient d'une forme longue.
- Le texte de rappel entre parenthèses d'un mot-clef reste ce qu'il est : un rappel, écarté et compté, jamais une
  seconde lecture.
- Un garde, sur le modèle de celui de Riftbound et sans rien en partager (ADR 0064), liste les cartes qui impriment
  une forme longue déclarée — et celles qui impriment une forme voisine qui ne l'est pas.
- Ce que le mot-clef ne dit pas reste à écrire : « cannot attack a Leader on the turn in which it is played »
  (`OP03-004`) et « cannot attack unless … » sont des conditions de l'attaque, pas des mots-clefs.

## Corps

Raulnet, 2026-11-16, dans l'ordre :

> attack, c'est laction d'actacker une unit adverse ou le leader, et donc ces cartes donne une condition à la
> réalisation de l'attack

> Encore une fois ce sont des condition d'attack, pou le premier un carte ne peut attaquer durant le tour ou elle est
> jouer sauf avecv Rush, etc...

> Point important comme pour riftbound, il y a des concept de rêgle qui on été créer sur un premier set puis ensuite
> formaliser avec un mot clé, donc oui si les 2 veulent dirent la même choses on peu remplacer le text par le mots clé

## Origine

Dit en conversation ; consigné en ADR seul.
