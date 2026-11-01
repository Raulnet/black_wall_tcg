# Scénarios de test scriptés — exigence de conception

*2026-10-21 — **validée le 2026-11-01 par Raulnet** (relecture ci-dessous). Exigence pour la future guideline, pas une tâche d'implémentation. Question ouverte : Q21.*

## Idée

Pour les tests unitaires et fonctionnels, créer des parties **sans graine**, avec des decks et des **pioches définies** : « T1 je pioche ça, T2 ça… ». Le déterminisme est obtenu **par construction** (pioches écrites dans le scénario), pas par graine : une graine ne reproduit une partie que tant que l'algorithme de mélange ne change pas, et elle est illisible.

## Ce que ça permet

- **Test d'invariance de la décision 3.3** : même historique public, deux scénarios dont seule la main cachée de l'adversaire diffère → la décision de l'IA est identique.
- **Non-événements** : même coup de l'IA, avec un adversaire qui a la réponse en main puis sans ; l'état de l'IA doit réagir différemment à la non-réaction.
- **Scénarios de référence** : Utrecht et les futures positions d'ancrage (Q17), soit rejoués depuis le début, soit chargés depuis une position.
- **Validation du coach** sur des cas où la vérité est connue.

## Points d'attention

1. **Voie réservée aux tests** : la source des pioches doit être un contrat remplaçable (aléatoire en production, scripté en test), sans chemin pour qu'un joueur ou l'IA y accède en partie. *À vérifier : le moteur a-t-il déjà une telle abstraction ?*
2. **Adversaire scriptable** : décider qu'il réagit ou passe à un moment donné. *À vérifier : les politiques existantes y servent-elles ?*
3. **Le scénario est une donnée** (même esprit que le Playbook) : decks, ordre de pioche de chaque joueur, actions scriptées, résultat attendu. Deux formes : **depuis le début** (decks et pioches) ou **depuis une position** (chargement d'un snapshot).
4. **Deux sources d'aléa distinctes** : les pioches scriptées suppriment l'aléa du jeu ; les stratégies mixtes de l'IA gardent leur graine (décision 3.4). En test, la fixer ou utiliser des stratégies pures.
5. **Pas de fuite** : l'IA sous test ne voit que `PlayGame` ; les pioches scriptées sont connues du banc de test, jamais de l'IA.
6. **Le texte du livre est protégé** : un scénario tiré d'Utrecht est écrit comme une position de jeu avec un verdict attendu formulé dans nos mots, pas recopié.

## Relecture du 2026-11-01 (Raulnet)

**Vérifications dans le code (les deux « à vérifier » des points 1 et 2) :**
- *Source de pioche* : le moteur est déterministe **par graine** (`RiftboundGameSetup` : une graine par partie, dérivée par opération via `Boardgame::deriveSeed` : mélange du deck principal, du deck de runes, ordre du tour, fond aléatoire du mulligan 417.5). **Aucun contrat remplaçable** de source de pioche n'existe. Ce qui s'en approche : les **entrées déclarées** par l'appelant (`extraDrawsByTurn` de la mesure de mulligan), que la couche basse refuse d'inventer.
- *Adversaire scriptable* : existe pour le mulligan (`DeclaredMulliganPolicy` : une liste de positions de main fournie par l'appelant, dont le **nom porte les positions** pour rester comparable) ; pour les actions de phase principale, seules des politiques nommées (`deck_plan`, `best_score:…`) existent.

**Tranché :**
1. **Le déterminisme par construction est réservé aux tests unitaires et fonctionnels**, et dans ce cas **la graine est `null`** : un scénario scripté n'a pas de graine, ses pioches sont écrites, et rien d'aléatoire ne reste à reproduire. En production et en simulation, la graine reste la seule source d'aléa (mélanges, stratégies mixtes, tirage de dernier recours de Q34). Conséquence sur Q34 : dans un scénario scripté, le dernier recours est la **première option** d'un ordre d'énumération stable, puisqu'« aucune graine n'est disponible » (`08-6-2` §8), ce qui est exactement ce qu'un test veut : un choix lisible et fixe.
2. **Une politique déclarée d'actions**, sur le modèle du mulligan déclaré : le banc de test fournit la liste des actions par décision (réagir, passer, jouer telle carte), le nom de la politique porte son contenu, le journal l'enregistre comme `decided_by`. Elle sert les non-événements (même coup, adversaire qui a la réponse puis qui ne l'a pas) et les scénarios de référence.
3. **Q21 fermée** : le format d'un scénario est celui de `11-9-6` (position figée ou depuis le début, deux lignes réalistes au moins, triplet propre / gênée / punitive par ligne, profil attendu, verdict, historique des révisions) ; les six points d'attention de cette note en sont les **contraintes d'exécution** ; les trois scénarios de `10-8-3` et Utrecht-A / B (en attente du set, Q39) en sont les premiers cas.

**Pour la guideline :** deux contrats à écrire côté moteur, la source de pioche (ordre de deck déclaré, graine `null`) et la politique déclarée d'actions ; ni l'un ni l'autre n'a de chemin d'accès en partie.
