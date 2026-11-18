# ADR 0266 — « Infliger » ou « subir un dégât » One Piece, sans précision, couvre tout dégât

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui la lecture 1* », la première des deux lectures présentées : tout dégât) — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/`

## Contexte

`OP03-043` imprime « When you deal damage to your opponent's Life, you may trash 3 cards from the top of your deck. If you
do, trash this Character. », et `OP13-002` « When you take damage … ». Le texte ne dit pas comment le dégât est infligé.
D'autres cartes le disent (« When this Character's attack deals damage to your opponent's Life », `OP03-041`, `OP03-047`,
`OP03-051`). La forme restait nommée `damage_event` au registre du compilateur (fiche E4/5.1.6).

## Décision

Sans précision imprimée, « you deal damage » et « you take damage » couvrent **tout dégât** : celui d'une attaque de
n'importe quelle carte du joueur, et celui qu'un effet inflige.

## Conséquences

- L'événement se lit sans cause. Une carte qui restreint à une attaque le fait par son texte, et l'artefact porte alors
  le sujet de l'attaque.
- `OP13-002`, dont l'artefact portait déjà « subir un dégât » sans cause, était lue juste.
