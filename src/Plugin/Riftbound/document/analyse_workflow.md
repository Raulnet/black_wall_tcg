# Étape 1 : Analyse des règles et des cartes

## Objectif

Construire une **base de connaissances** permettant de transformer les textes des cartes en données structurées, exploitables par :

* le moteur de jeu ;
* le moteur d'analyse ;
* le générateur de GamePlan ;
* les LLM ;
* l'IA de décision.

L'objectif **n'est pas** de jouer une partie.

L'objectif est de **comprendre ce que signifie une carte** dans le contexte d'un jeu donné.

---

# Architecture générale

```text
                     Game Plugin
                          │
                          ▼
                  Game Definition
                          │
                          ▼
                   Rule Analyzer
                          │
                          ▼
                   Rule Knowledge
                          │
                          ▼
                  Card Text Parser
                          │
                          ▼
                      Card AST
                          │
                          ▼
                 Semantic Analyzer
                          │
                          ▼
                  Card Knowledge
```

Chaque étape possède une responsabilité bien définie.

---

# 1. GameDefinition

La `GameDefinition` décrit les éléments fondamentaux du jeu.

Elle contient notamment :

* les ressources ;
* les zones de jeu ;
* les types de cartes ;
* les événements ;
* les mots-clés ;
* les phases ;
* les types de cibles ;
* les types d'effets.

Exemple :

```yaml
GameDefinition

Resources:
    ForceRune

CardTypes:
    Champion
    Spell

Events:
    OnPlay
    OnAttack
    OnDeath

Keywords:
    Assault
    Tough
    Stealth

Phases:
    Draw
    Main
    Combat
    End
```

Cette définition est propre à chaque plugin (`Magic`, `Riftbound`, etc.).

---

# 2. Rule Analyzer

Le `RuleAnalyzer` transforme les règles du jeu en connaissances exploitables.

Il ne s'intéresse pas aux cartes.

Il répond à des questions comme :

> Que signifie Assault ?

> Que signifie Flying ?

> Quand un joueur peut-il attaquer ?

Le résultat est une base de connaissances.

Exemple :

```yaml
Keyword

Name:
    Assault

Concept:
    Offensive Buff

Effect:
    Increase Might while attacking

Duration:
    Attack
```

---

# 3. Rule Knowledge

La `RuleKnowledge` représente les connaissances du jeu.

Elle peut contenir :

* les définitions des mots-clés ;
* les ressources ;
* les contraintes ;
* les événements ;
* les relations entre concepts.

Exemple :

```yaml
Assault

Category:
    Combat

Concept:
    Offensive Buff

Tags:

- Attack

- Temporary

- Combat
```

Cette étape permet au moteur comme au LLM de comprendre les termes employés par les cartes.

---

# 4. Card Parser

Le `CardParser` transforme le texte de la carte en AST.

Exemple :

Texte :

> When I attack, you may pay 1 Force Rune to gain Assault 2 this turn.

AST :

```yaml
Trigger:
    Attack

Optional:
    true

Cost:
    ForceRune(1)

Effect:
    GainKeyword

Target:
    Self

Duration:
    EndTurn
```

L'AST est spécifique au jeu.

Il ne cherche pas encore à interpréter la valeur stratégique de la carte.

---

# 5. Semantic Analyzer

Le `SemanticAnalyzer` est la partie la plus importante.

Il combine :

* l'AST de la carte ;
* les connaissances du jeu (`RuleKnowledge`) ;
* les concepts définis par le plugin.

Il produit une représentation sémantique de la carte.

---

# 6. Card Knowledge

La `CardKnowledge` est la véritable fiche d'identité de la carte.

Exemple :

```yaml
CardKnowledge

Roles:

- Aggro

- Tempo

Effects:

- Offensive Buff

Resources:

Consumes:

- ForceRune

Produces:

- None

Triggers:

- Attack

Tags:

- Combat

- Buff

- Temporary

Concepts:

- Pressure

- Tempo

Complexity:

Medium
```

Le reste du projet ne lit plus le texte de la carte.

Il travaille uniquement avec cette structure.

---

# Ce que le LLM apporte

Le LLM n'est **pas utilisé comme parser**.

Le parsing reste déterministe.

Le LLM intervient pour enrichir la connaissance.

Par exemple :

À partir de l'AST :

```yaml
Trigger:
    Attack

Effect:
    Gain Assault
```

Le LLM peut conclure :

```yaml
Roles:

- Aggro

- Tempo

Concepts:

- Pressure

Threat:

Medium

PlayStyle:

Offensive
```

Le LLM réalise une interprétation stratégique.

---

# Pourquoi cette séparation est importante

Le texte :

```text
Whenever this attacks...
```

et

```text
When I attack...
```

peuvent produire exactement le même AST.

Le moteur ne dépend plus de la formulation utilisée.

---

# Résultat final

À l'issue de cette première étape, chaque carte possède une représentation complète.

```text
Carte
    │
    ├── Statistiques
    │
    ├── AST
    │
    ├── CardKnowledge
    │
    ├── Lua Script
    │
    └── Métadonnées
```

---

# Ce que permettra cette première étape

Une fois toutes les cartes analysées, elles pourront être utilisées pour construire les étapes suivantes du projet :

1. **Analyse du deck**

    * Identifier les rôles du deck.
    * Détecter les moteurs de ressources.
    * Estimer la courbe de coût.
    * Identifier les conditions de victoire.
    * Détecter les synergies **uniquement à l'intérieur du deck**, sans analyser toutes les cartes du jeu.

2. **Génération de plusieurs GamePlans**

    * Plan principal.
    * Plans alternatifs selon les match-ups.
    * Stratégies de sideboard.

3. **IA de décision**

    * Fournir des objectifs au Behavior Tree ou au système GOAP.
    * Expliquer chaque décision à partir des connaissances des cartes et du GamePlan.

4. **Analyse de parties**

    * Utiliser les snapshots pour expliquer les décisions de l'IA ou d'un joueur.
    * Réaliser des analyses *What If* en comparant plusieurs lignes de jeu.
    * Enrichir progressivement les GamePlans grâce aux résultats des simulations et des matchs réels.

---

## Une recommandation supplémentaire

Je distinguerais explicitement **quatre niveaux de représentation**, chacun ayant une responsabilité unique :

| Niveau           | Produit                  | Rôle                                                                               |
| ---------------- | ------------------------ | ---------------------------------------------------------------------------------- |
| **Syntaxe**      | AST                      | Décrire la structure de la carte telle qu'elle est écrite.                         |
| **Sémantique**   | RuleKnowledge            | Donner le sens des mots-clés et des règles propres au jeu.                         |
| **Connaissance** | CardKnowledge            | Décrire objectivement ce que la carte apporte (rôles, ressources, concepts, tags). |
| **Stratégie**    | DeckKnowledge / GamePlan | Expliquer comment cette carte s'intègre dans un deck et dans un plan de jeu.       |

Cette séparation évite de mélanger les responsabilités et permettra à ton `tcg_engine` de rester **générique**, tandis que chaque plugin de jeu apportera ses propres règles, son vocabulaire et ses concepts stratégiques. C'est une base solide pour construire ensuite l'analyse des decks, les GamePlans, les snapshots et une IA capable non seulement de jouer, mais aussi d'expliquer et d'améliorer ses décisions.
