# ADR 0611 — Une caractéristique imprimée compte comme fournisseur dans le graphe d'interaction One Piece, le Leader aussi

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md`

## Contexte

Question 4 du relevé de la one-piece E8/0.1 : « reveal up to 1 {Elbaph} type card », « your Leader has the {Animal Kingdom Pirates} type », « a Character with a cost of 12 or more » sont nourris par le type, le Leader ou le coût d'une autre carte, pas par son texte. Fable a proposé : A, oui, et le Leader aussi ; B, non, le texte seul. Cyberpunk a retenu les caractéristiques imprimées ([ADR 0598](0598-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md)).

## Décision

Raulnet, le 2026-12-06 : « A — oui, et le Leader aussi ».

## Conséquences

- Une caractéristique imprimée d'une carte de la liste fournit : les clefs de type, de nom, de couleur, d'attribut, de catégorie, de coût ou de puissance bornés entrent dans le graphe.
- Le Leader fournit par ses caractéristiques imprimées comme une autre carte.
- Lecture de Fable, marquée comme telle : chaque liste de référence a alors des clefs de plus de six fournisseurs (mesure du relevé), donc le graphe a besoin d'un repli des groupes ; son seuil n'est pas tranché par cette phrase. Ce que deviennent les conditions de Leader déjà mesurées par le KPI `leader_conditions` est la question 6 du relevé.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
