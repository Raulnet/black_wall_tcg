# ADR 0230 — « Les DON!! de votre terrain » One Piece comprennent les DON!! données

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui A, les DON!! données comptent aussi* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.5-la-montee-1-8.md`

## Contexte

`OP08-074` imprime « … Then, at the end of this turn, return DON!! cards from your field to your DON!! deck until you
have the same number of DON!! cards on your field as your opponent. ». Les DON!! d'un joueur sont dans sa zone de Coût
ou données à ses cartes. Pour le coût `DON!! −X`, le règlement dit expressément que les DON!! données comptent
(`8.3.1.6`) ; pour « DON!! cards from your field » dans une instruction, il ne le dit pas.

## Décision

« Votre terrain », pour des DON!!, couvre **toutes** les DON!! du joueur en jeu : celles de sa zone de Coût et celles
données à son Leader ou à ses Personnages.

## Conséquences

- Un compte de « DON!! cards on your field » compte les DON!! données ; un retour « from your field » peut les prendre,
  au choix du joueur.
- La lecture est la même que celle du coût `DON!! −X` (`8.3.1.6`).
