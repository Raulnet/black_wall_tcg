# Chaîne de construction : AST, index des cartes, decks, index du deck

*Note de conception du 2026-10-22, issue d'une proposition de Raulnet (23:24). Phase de réflexion : rien ici n'est à implémenter tel quel. Tout est **proposé, en attente de validation**.*

## 1. Le flux proposé

```mermaid
flowchart LR
    R[Texte des règles des cartes] --> A[Build de l'AST]
    A --> I[Index général des cartes]
    D[Decklist] --> B[Build du deck]
    B --> N[Analyse du deck]
    I --> N
    N --> P[Playbook : usages et rôles validés]
    P --> X[Index du deck]
    I --> X
```

1. **Build de l'AST** : le texte des règles de chaque carte devient un AST fidèle au texte (`computedFromRulesTextHash`, `schemaVersion`). Existe déjà.
2. **Index général des cartes** : construit à la même étape, **à partir de l'AST sans le modifier** ; précalculé, **figé par version** (décision Q31). Il porte des propriétés de la carte seule : coût, sources de ressources (déclencheur, forme, durabilité, condition, restriction d'usage), famille d'effet, vitesse.
3. **Build du deck** : une decklist existante (décision Q10) devient un deck construit et validé.
4. **Analyse du deck** : à partir du deck et de l'index général, elle fait ressortir les **usages candidats** de chaque carte dans ce deck (exemple *Charm* : forcer un combat ou dégager un champ de bataille), les plans possibles, les Plays candidats.
5. **Playbook** : les usages et rôles retenus (validés par le concepteur au début, §3.10 du document de réflexion) sont écrits dans le Playbook du deck.
6. **Index du deck** : construit à partir de l'index général **et** du Playbook ; il liste, par carte, les **usages candidats avec leurs préconditions** et le poids du rôle dans ce deck. Il pourrait être le **Playbook compilé**.

## 2. Ce que le flux apporte

- **Un seul sens de dépendance** : règles → AST → index général → index du deck. Aucun étage ne remonte vers le précédent.
- **Tout ce qui est dérivé est régénérable** : on peut vider et réécrire un index sans perte, comme `card_capability`.
- **La décision lit des champs précalculés** et ne retraduit jamais l'AST en partie.
- **Les rôles par deck vivent à un seul endroit** (index du deck / Playbook), pas dans la carte.

## 3. Versions et invalidation

- Index général : **version de classification**. Index du deck : **version du Playbook + version de l'index général**.
- **Cascade** : un changement du texte des règles invalide l'AST, donc l'index général, donc tous les index de deck. Un changement du Playbook d'un deck invalide seulement l'index de ce deck.
- Une décision et un Snapshot de l'IA enregistrent ces versions (déjà prévu pour l'évaluateur, la croyance, le Playbook et les Plays ; s'ajoute la **version de la classification des cartes**).

## 4. Points non décidés

- **L'analyse du deck est-elle automatique ou assistée ?** Je propose : elle **propose** (usages et Plays candidats) et le concepteur **valide**, comme pour le magasin des Plays (§3.10). Pas de rôle écrit sans validation au début.
- **Où vit l'index du deck** (donnée du plugin, comme le Playbook ?) et **quand il se construit** (à chaque modification du deck ou du Playbook ?).
- **Le Playbook est-il compilé** en index du deck ou lu directement ? Question non numérotée déjà ouverte.
- **Quel vocabulaire pour un « usage candidat »** et comment il exprime ses préconditions (lien avec Q16, Q22, Q30).
- **Quels tests** de chaque étage : scénarios scriptés (§3.9) sur l'index du deck (même carte, deux decks, deux rôles).

## 5. Lien avec les schémas de référence

Comme les schémas du chapitre 4, ce flux peut devenir un **schéma de référence** servant à structurer le code (un service par étape, entrées et sorties de chaque flèche). Un rendu en image reste à produire si Raulnet le souhaite.
