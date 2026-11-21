# ADR 0274 — « that Character » de Krieg One Piece est le Personnage adverse qui a reçu les DON!!, et le compte est ce qu'il porte

**Date** : 2026-11-22
**Statut** : acceptée
**Décideur** : Raulnet (« *A, les DON!! que X porte,(important si l'adversaire à déjà des DON! sur ses unite ceci compte en
plus des 3 DON! qu'on peux appliquer. Important aussi on ne peu pas appliquer des DON! non exausted.* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E4-compilateur/` (famille `given_don_count`, montée du schéma)

## Contexte

`OP15-008` imprime « [On Play] Give up to 3 of your opponent's rested DON!! cards to 1 of your opponent's Characters. Then,
this Character gains [Rush] during this turn. » puis « [Activate: Main] [Once Per Turn] If this Character was played on
this turn, give all of your opponent's Characters −1000 power during this turn for every DON!! card given to that
Character. » « that Character » pouvait désigner le Personnage adverse qui a reçu les DON!! du [On Play] (lecture A) ou
Krieg lui-même (lecture B). Sous la lecture A, le compte pouvait porter sur les seules DON!! données par le [On Play], ou
sur toutes celles que ce Personnage porte.

## Décision

Lecture **A** : « that Character » est le **Personnage adverse** qui a reçu les DON!! par le [On Play].

Le compte porte sur **les DON!! que ce Personnage porte** : celles que l'adversaire lui avait déjà données comptent en plus
des 3 au plus que le [On Play] lui donne.

Le [On Play] ne donne que des DON!! adverses **épuisées** : une DON!! qui n'est pas épuisée ne se donne pas par cet effet.

## Conséquences

- Le second effet renvoie à une carte désignée par le premier : l'artefact porte un renvoi d'un effet à l'autre.
- Un Personnage adverse qui portait 2 DON!! et en reçoit 3 par le [On Play] compte pour 5 : −5000 à tous les Personnages
  adverses.
- Les DON!! données à Krieg par son contrôleur ne comptent pas.
- Lecture de Fable : le compte se lit au moment où le [Activate: Main] se résout ; si le [On Play] n'a désigné aucun
  Personnage, le compte vaut 0.
