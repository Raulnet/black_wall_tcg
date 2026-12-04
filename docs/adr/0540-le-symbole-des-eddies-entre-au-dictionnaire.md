# ADR 0540 — Cyberpunk : le symbole `€$` entre au dictionnaire, il correspond au mot Eddies

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/1.2-le-symbole-street-cred-entre-au-dictionnaire.md`

## Contexte

20 cartes impriment `€$`, toujours collé à un nombre (« 1 €$ », « pay 2 €$ ») ; le règlement le range avec les raccourcis d'activation (11.20, « X €$ »). Le relevé de la cyberpunk E2/1.2 l'a laissé « en question » dans le dictionnaire. Fable a proposé deux lectures : A, `€$` entre au dictionnaire comme ☆ ([ADR 0533](0533-le-symbole-street-cred-entre-au-dictionnaire.md)), avec sa règle ; B, il reste l'unité d'un nombre que le compilateur lit avec son coût.

## Décision

Raulnet, le 2026-12-04 : « Oui, ca correspond au mots eddies ».

## Conséquences

- Le dictionnaire déclare `€$` avec sa règle (11.20) et son nom, Eddies ; il sort de la liste « en question ».
- Le compilateur continue de le lire avec son nombre, comme un coût en Eddies.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
