# ADR 0337 — Une carte One Piece révélée sans demande est nommée par l'état qui suit le fait

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : l'agent de la task, dans le bloc d'ADR que Fable lui a réservé (0337 → 0339), sur le livrable de la fiche
**Task** : `docs/tasks/one-piece/E5-moteur/3.6.21-le-corpus-entier-quatrieme-lot.md`

## Contexte

Vingt-quatre cartes impriment « Reveal 1 card from the top of your deck » (et cinq « … of your opponent's deck », après
« Choose a cost »). La carte révélée ne se choisit pas : aucune demande n'est posée, donc aucun fait ne la nomme, alors
qu'une carte révélée par une recherche est nommée par le fait `respond_to_effect` qui l'a choisie et une carte révélée par
un coût par `payment.cards`. Le cadrage demande que la révélation rende la carte visible des deux joueurs, que le fait
enregistré la nomme et que l'état reste rejouable à l'octet. Sans rien de plus, la carte ne serait nommée que par
`resolution.current.designated`, le temps d'une résolution qui ne s'arrête souvent sur aucune demande : aucun état au
repos ne la montrerait.

## Décision

Une carte révélée d'une zone secrète sans demande qui la nomme est notée dans la résolution, **révélée depuis le dernier
fait** (`EffectResolution::$revealed`) : l'état qui suit le fait — celui que la projection par siège servira — la nomme,
et le fait suivant la vide avec les issues (`11.2.2` : la carte repasse « non révélée » après la résolution de l'effet).
La clef n'est écrite que quand elle porte une carte.

## Conséquences

- Les conséquences du fait enregistré nomment la carte, au même endroit que les issues des effets qu'il a ouverts ; un
  rejeu des mêmes faits la renomme aux mêmes places.
- Les états des parties qui ne révèlent rien ne changent pas d'un octet.
- La carte reste où elle était : rien de la révélation ne la déplace, et elle reste désignée dans la résolution pour les
  instructions qui la lisent.

## Corps

Une carte révélée sans demande qui la nomme est nommée par l'état qui suit le fait, jusqu'au fait suivant.

## Origine

Rédigé pour la fiche 3.6.21 ; la doctrine courante est dans `src/Plugin/OnePieceCardGame/document/engine/README.md`
(`#reveler-du-dessus`).
