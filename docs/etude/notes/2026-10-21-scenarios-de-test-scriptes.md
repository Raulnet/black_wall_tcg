# Scénarios de test scriptés — exigence de conception

*2026-10-21 — **proposé, en attente de validation**. Exigence pour la future guideline, pas une tâche d'implémentation. Question ouverte : Q21.*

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
