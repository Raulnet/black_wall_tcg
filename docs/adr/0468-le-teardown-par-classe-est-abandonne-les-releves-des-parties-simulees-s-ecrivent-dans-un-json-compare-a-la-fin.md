# ADR 0468 — Le `tearDown` par classe est abandonné ; les relevés des parties simulées s'écrivent dans un JSON, comparé à la fin

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-240-la-memoire-que-les-tests-retiennent.md`

## Contexte

La T1 de la task 240 a mesuré ce que les tests retiennent. Une instance de test part avec son test : le `tearDown` écrit dans chaque classe (ADR 0466, 169 classes, 273 propriétés) rendrait 0 Mo du retenu. Ce qui reste au processus, ce sont les `static`, et d'abord les cinq `$census` des classes qui rejouent les soixante-dix parties du protocole (`DraftRanks::all()`) : 142,3 + 135,6 + 41,3 + 14,1 + 7,3 Mo tenus. L'ADR 0467 retire les `static` de donnée et laissait le sort de ces classes à décider ; les reconstruire à chaque test ferait passer `core` de 4 min 25 s à 13 min environ.

## Décision

Raulnet, le 2026-11-30 : « Après vérification le tearDown par classe ne sert à rien, mais les static consomment trop de mémoire. Les parties simulées stockent les relevés. On avait dit avant la coupure de stocker les relevés dans un json pour ensuite être comparés à la fin. »

Puis, sur deux questions posées :

1. **Qui écrit le fichier** : « Chaque partie pendant la suite » — les parties se jouent dans PHPUnit, une par test ; chaque test ajoute son relevé au JSON et ne garde rien en mémoire ; un dernier test relit le fichier entier et fait les comparaisons.
2. **La T2** : « Abandonnée, ADR 0466 remplacé ».

## Conséquences

- L'ADR 0466 est remplacé par celui-ci : aucun `tearDown` n'est écrit classe par classe, et le garde qui refusait une propriété d'instance non libérée n'est pas écrit. La T2 sort de la task 240 ; l'ADR 0459 n'a plus de tranche qui l'applique.
- Les classes qui rejouent les soixante-dix parties ne tiennent plus leur relevé dans un `static` : une partie par test, son relevé ajouté à un JSON, les comparaisons dans un dernier test qui relit le fichier. C'est la réponse à la question que l'ADR 0467 laissait ouverte.
- L'ADR 0467 tient pour le reste : aucun `static` ne porte de donnée dans un test.
- Ce que le relevé d'une partie contient, où le fichier s'écrit, et ce que devient un test rejoué seul sont cadrés dans la fiche de la task 240.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
