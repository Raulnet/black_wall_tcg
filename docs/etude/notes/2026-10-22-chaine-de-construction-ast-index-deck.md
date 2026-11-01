# Chaîne de construction : AST, index des cartes, decks, index du deck

*Note de conception du 2026-10-22, issue d'une proposition de Raulnet (23:24). Phase de réflexion : rien ici n'est à implémenter tel quel. **Validée le 2026-11-01 par Raulnet** (relecture §6).*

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

## 6. Relecture du 2026-11-01 (Raulnet)

**Ce qui existe déjà dans le dépôt :** `riftbound:ast:generate` (étape 1), `riftbound:index:build` qui écrit `Resources/Knowledge/InteractionIndex.json` (une partie de l'étape 2 : les interactions, pas encore les sources de ressources ni la restriction d'usage de Q31), et `riftbound:playbook:derive` qui écrit `Resources/Decks/{slug}.playbook.json`, suivi dans git (étape 5). L'index général élargi et l'index du deck n'existent pas.

**Les cinq points du §4, tranchés :**
1. **L'analyse du deck est automatique dès la v1.** Le dériveur écrit le Playbook seul, comme `playbook:derive` le fait aujourd'hui ; la validation est la **confrontation** (simulation, snapshots, guides), règle du dépôt depuis le 2026-08-14. Ce n'est pas la règle du magasin des Plays (note du 2026-10-21 §3, « l'IA propose, le concepteur valide ») et les deux ne se contredisent pas : la **dérivation** part de l'étude du deck, un calcul reproductible que la confrontation corrige ; la **découverte** part d'une partie, une hypothèse née d'un contexte, qu'un humain abstrait en Play avant qu'elle n'entre au catalogue.
2. **L'index du deck est le Playbook compilé**, fichier dérivé **suivi dans git à côté du playbook** (`Resources/Decks/{slug}.index.json`), construit par commande à partir de l'index général et du Playbook, régénérable ; le diff est le garde, comme pour le playbook et la baseline de corpus. Le Playbook reste la source qu'un humain lit et édite ; l'index est ce que la décision lit en partie, jamais le Playbook ni l'AST. *Écartés :* lire directement (retraduction par carte à chaque état) ; compiler en `var/` sans suivi (une classification qui bouge en silence).
3. **Le Playbook est donc compilé** : la question non numérotée est fermée par le point 2.
4. **Un usage candidat** = la référence à un **Play** et à l'**étape** qu'il sert, plus ses **préconditions** écrites dans le vocabulaire du catalogue des variables (`variables.md`), validées à la compilation contre les cases d'information (règle 3 du catalogue). *Charm* a deux usages parce qu'il sert deux Plays, pas parce qu'on lui a écrit deux rôles. Cohérent avec Q22 fermée (schéma du Play) et Q26 (regroupement par étape de Play).
5. **Tests : les deux.** Scénarios scriptés sur l'index du deck (premier cas : *Charm* sous un deck d'attaque et un deck de contrôle, deux usages attendus) ; et la régénération des index au build, dont le **diff** est le test de non-régression de la classification.

**Pour la guideline :** le flux du §1 devient le schéma de référence de la chaîne offline (un service par étape, entrées et sorties de chaque flèche) ; la version de la classification des cartes s'ajoute aux versions enregistrées avec chaque décision et chaque Snapshot de l'IA (§3).
