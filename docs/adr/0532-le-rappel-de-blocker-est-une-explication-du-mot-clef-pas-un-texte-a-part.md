# ADR 0532 — Cyberpunk : le rappel de `{Blocker}` est une explication du mot-clef, pas un texte à part

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/1.1-le-dictionnaire-ferme-des-mots-clefs.md`

## Contexte

Neuf cartes impriment après `{Blocker}` le rappel « (You may spend this Unit to redirect a rival Unit's attack to it instead.) », qui n'est pas mot pour mot le texte de la règle 11.28.1 (« When a rival Unit attacks, you may spend this Unit to redirect the attack to it instead. ») ; quatre cartes impriment `{Blocker}` seul (question 1 de la cyberpunk E2/1.1). Fable a proposé deux lectures : A, le même mot-clef, le rappel entre parenthèses est une explication abrégée et la définition est celle du règlement ; B, un texte à part que le compilateur confronte à la règle.

## Décision

Raulnet, le 2026-12-04 : « A ».

## Conséquences

- Le compilateur lit `{Blocker}` et ne compile pas son rappel ; la définition du mot-clef est celle du règlement.
- Même règle que pour le rappel de `{Go Solo}` ([ADR 0524](0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md)).

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
