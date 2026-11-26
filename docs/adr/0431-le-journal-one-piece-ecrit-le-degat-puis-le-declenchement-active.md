# ADR 0431 — Le journal One Piece écrit le dégât, puis le [Déclenchement] activé

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.26-le-declenchement-double-attaque-et-exil-leurs-mouvements-et-leurs-lignes.md`

## Contexte

La E5/4.26 écrit la ligne d'un dégât à `[Déclenchement]` au rang de la réponse : refusé, `battle.damage` ; activé,
`battle.trigger` seule — un `[Déclenchement]` activé n'a donc pas de ligne de dégât.

## Décision

Raulnet retient **le dégât, puis le `[Déclenchement]`** : deux lignes quand il est activé.

## Conséquences

- Tout dégât au Leader écrit `battle.damage`, que sa carte de Vie soit prise en main ou activée ; l'activation ajoute
  `battle.trigger` après elle.
- Le secret du refus tient toujours : refusé, la seule ligne est `battle.damage`, comme un dégât simple.
- Une fiche moteur reprend les lignes ; elle dit à quel rang `battle.damage` s'écrit sans rien révéler à l'adversaire
  avant la réponse. Répond à la question 2 de la E5/4.26.
