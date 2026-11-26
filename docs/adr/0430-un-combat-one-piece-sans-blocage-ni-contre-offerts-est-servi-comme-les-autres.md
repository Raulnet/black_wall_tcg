# ADR 0430 — Un combat One Piece sans blocage ni contre offerts est servi comme les autres

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.16-le-degat-et-la-fin-du-combat-leurs-mouvements-et-leurs-lignes.md`

## Contexte

Quand le défenseur n'a ni blocage ni contre possible, le moteur passe de l'attaque au dégât dans un seul rang parti de
l'étape d'Attaque. Les E5/4.16 et 4.28 le laissent `partial` : la comparaison n'est pas servie, l'écran pose le
résultat sans l'animer — y compris un coup final (graine 7, rang 275).

## Décision

Raulnet retient de **servir ce combat comme les autres**.

## Conséquences

- Une fiche moteur sert `clash`, le dégât ou le K.O., la fin du combat et, s'il y a lieu, `game_over` dans le rang parti
  de l'étape d'Attaque, en lisant les puissances sur l'état de l'attaque quand rien n'a bougé depuis.
- L'écran n'a rien à changer : il joue ces mouvements depuis les E6/4.9 et 4.20.
- Répond à la question 3 de la E5/4.16 et à la question 5 de la E5/4.28.
