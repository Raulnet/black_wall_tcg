# ADR 0645 — Les composants d'écran communs à deux jeux vivent dans une feuille du socle

**Date** : 2026-12-07
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : —

## Contexte

Le brief de refonte de l'analyse de deck (`.local/design/deck-analysis/deck-analysis-brief.md`, hors dépôt) pose : « une bibliothèque ou un composant du socle est utilisable par tous les plugins ; la logique métier et les règles d'un jeu ne le sont pas », et en tire que les deux couches de style du designer (`rb-cp-*` pour Cyberpunk, `rb-op-*` pour One Piece) fusionnent en une couche commune. L'[ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md) dit qu'un plugin ne partage aucun outil avec un autre. Fable a proposé : A, oui, comme le brief ; B, non, chaque jeu garde sa couche.

## Décision

Raulnet, le 2026-12-07 : « Si les 2 feuillde de style sont les même oui elle peuvent fusion dans une feuille de type core_*.css seul les specificité doivent être dans des feuille dédier ».

## Conséquences

- Ce que les deux feuilles ont de même fusionne dans une feuille du socle, nommée `core_*.css` ; ce qui est propre à un jeu reste dans la feuille dédiée de ce jeu.
- La fusion porte sur ce qui est le même, constaté règle par règle ; un composant qui diffère d'un jeu à l'autre ne se force pas dans le socle.
- L'ADR 0064 continue de valoir pour le code : aucune classe PHP, aucun service, aucune logique d'un plugin ne se reprend dans un autre.
- Lecture de Fable, marquée comme telle : la feuille Cyberpunk livrée (`deck-analysis-cp.css`) se scinde le jour où One Piece demande les mêmes composants ; ses classes communes prennent alors un préfixe neutre, et les gabarits qui les emploient suivent. La question des gabarits Twig et des modules JS communs n'est pas tranchée par cette décision.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
