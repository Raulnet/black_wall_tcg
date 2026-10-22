# Schémas du chapitre 4 (information)

*2026-10-22 — **sources** des schémas de référence ; les images à jour sont dans `../fiches/` (`06-4-1-schema-evenement-decision.png`, `06-4-5-schema-ecart-hypotheses.png`) et incluses dans les fiches. Schémas Mermaid (affichables dans GitHub, GitLab et la plupart des éditeurs). Ils illustrent les fiches `06-4-*` ; en cas de désaccord, la fiche fait foi. Tout est **proposé**.*

## 1. De l'événement à la décision

```mermaid
flowchart LR
    E["Événement public<br/>carte jouée · révélation · passage<br/>combat refusé · mulligan"] --> K{"Classer par rapport<br/>à la ligne normale<br/>(fiche 4.5)"}
    E -->|"révélation depuis la main<br/>(Show Off)"| H["Contrainte dure<br/>sur les cartes<br/>(la carte est en main)"]
    K -->|conforme| W1["Évidence faible"]
    K -->|"remplace la ligne<br/>ou refuse"| W2["Évidence forte"]
    K -->|"évitée<br/>(non-événement)"| W3["Évidence selon la<br/>capacité de réaction"]
    W1 --> U["Mise à jour de la plage<br/>de lignes adverses<br/>(fiche 4.3)"]
    W2 --> U
    W3 --> U
    H --> U
    W2 --> X["Trois hypothèses<br/>concurrentes (schéma 2)"]
    U --> O["Nos options réévaluées<br/>A(S) puis D(S) ≥ θ"]
    O --> Q{"Le meilleur choix<br/>change-t-il ?"}
    Q -->|oui| V["L'observation<br/>avait de la valeur<br/>(fiche 4.1)"]
    Q -->|non| N["Rien à changer"]
```

## 2. Un écart : les explications à départager

```mermaid
flowchart TD
    X["L'adversaire ne prend pas<br/>la ligne attendue"] --> A["Branche indisponible<br/>il n'avait pas les cartes"]
    X --> B["Autre modèle<br/>il valorise autrement"]
    X --> C["Référence fausse<br/>notre ligne attendue<br/>n'était pas la bonne"]
    X --> D["Il répond à ce que<br/>nous représentons<br/>(lecture du projet : bluff)"]
    A --> A1["Test : pouvait-il la jouer,<br/>légalement et en ressources ?"]
    B --> B1["Test : quel objectif caché<br/>rendrait son coup cohérent ?"]
    C --> C1["Test : un joueur compétent,<br/>cartes en main, la préférerait-il ?"]
    D --> D1["Test : que lui montre<br/>notre état (runes, main, unités) ?"]
    A1 --> Z["Garder les hypothèses provisoires<br/>jusqu'à une action qui les départage"]
    B1 --> Z
    C1 --> Z
    D1 --> Z
```
