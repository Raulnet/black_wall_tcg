# ADR 0255 — Jouer un Événement One Piece engage le coût de l'effet joué, `[Main]` ou `[Counter]`

**Date** : 2026-11-17
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui, je confirme, Mais cette carte pezu ce jouer de 2 manière en elle peu aussi être jouer en contre* ») — rédigé par Fable
**Task** : à cadrer dans `docs/tasks/one-piece/E5-moteur/`

## Contexte

`OP15-078` est un Événement à deux effets : « [Main] DON!! −2: Draw 1 card. Then, rest up to 1 of your opponent's
Characters with 5000 power or less. » et « [Counter] Up to 1 of your Leader or Character cards gains +1000 power during
this battle. Then, if you have 6 or less DON!! cards on your field, draw 1 card. ». Son coût imprimé vaut zéro
([ADR 0253](0253-une-puissance-ou-un-cout-one-piece-imprime-tiret-vaut-zero.md)). L'[ADR 0251](0251-l-effet-automatique-one-piece-a-cout-don-x-est-facultatif-son-cout-ne-l-est-pas.md)
ne couvre qu'un effet automatique : ici le coût `DON!! −2` précède un effet que le joueur active en jouant la carte.

## Décision

Jouer l'Événement **est** l'action : le joueur qui le joue pour son `[Main]` doit régler le coût de ce `[Main]` en
entier. Il n'y a pas de seconde demande « régler ou non ».

L'Événement se joue de **deux manières** : pour son `[Main]`, pendant sa phase Principale, ou pour son `[Counter]`,
pendant l'étape de Contre. Chaque manière engage le coût de l'effet joué, et lui seul : le `DON!! −2` du `[Main]` n'est
pas dû quand la carte est jouée en Contre.

## Conséquences

- Le moteur n'offre l'Événement pour son `[Main]` que si le coût de ce `[Main]` peut être réglé en entier (`8.3.1.3`).
- Il l'offre en Contre sans ce coût.
- La règle vaut pour tout Événement dont un effet porte un coût devant ses deux points, pas pour cette seule carte.
