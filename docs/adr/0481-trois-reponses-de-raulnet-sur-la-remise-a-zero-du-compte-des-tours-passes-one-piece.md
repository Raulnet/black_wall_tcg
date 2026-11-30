# ADR 0481 — Trois réponses de Raulnet sur la remise à zéro du compte des tours passés (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.36.1-une-action-qui-remet-le-compte-des-tours-passes-a-zero-une-reponse-a-un-effet-compte.md`

## Contexte

La partie devient nulle quand les sièges passent trop de tours sans rien faire ; une action, `reset_idle_turns`, remet ce compte à zéro (ADR 0469). La E5/4.36.1 l'a livrée et a enregistré trois questions, le code portant l'option A de chacune.

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Le seuil du CPU.** A — le CPU remet le compte à zéro quand l'offre porte le dernier tour avant la nulle (compte 5) ; B — un tour plus tôt, dès que sa part atteint la limite moins un. Réponse : « A ».
2. **Un humain face à un CPU.** A — le CPU remet toujours le compte à zéro à la limite, quel que soit l'adversaire ; B — le CPU ne le fait que face à un CPU, et un humain qui veut la nulle l'obtient en passant ses tours. Réponse : « B ».
3. **Le compte dans l'identifiant de l'action.** A — `reset_idle_turns=N`, `N` le compte ; B — l'identifiant nu `reset_idle_turns`, le compte lu dans `idleTurns` de l'état par l'écran et par l'appelant de la politique. Réponse : « B ».

## Conséquences

- Le seuil du CPU ne bouge pas : la remise à zéro au dernier tour avant la nulle.
- Face à un siège humain, le CPU ne remet plus le compte à zéro : la nulle reste accessible à un humain qui passe ses tours. Entre deux CPU, rien ne change.
- L'identifiant de l'action devient `reset_idle_turns`, sans le compte ; ce qui lisait le compte dans l'identifiant le lit dans l'état.
- Une task E5 applique les points 2 et 3 ; les parties CPU contre CPU du protocole doivent rester identiques à l'octet, à l'identifiant près.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
