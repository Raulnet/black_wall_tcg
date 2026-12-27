# ADR 0929 — Deux plays de même première carte sont des DRIFT mutuels, et un DRIFT peut être choisi pour une meilleure value

**Date** : 2026-12-28
**Statut** : acceptée ; précise l'[ADR 0927](0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) et tranche le point 15 de l'[ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)
**Décideur** : Raulnet (conversation du 2026-12-28, à la relecture du cadrage d'E17) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/1.1-le-contrat-des-issues-d-un-debut.md`](../tasks/cyberpunk/E17-playbook/1.1-le-contrat-des-issues-d-un-debut.md)

## Contexte

Le contrat des combos n'écrit pas de début d'une seule carte : `A-B` et `A-N` n'y ont aucun début commun, et un play qui change dès sa deuxième carte ne s'y lisait pas comme un DRIFT. L'ADR 0928 laissait ce point ouvert, et Fable recommandait de le dire comme une limite. Les fiches d'E17 ne décrivaient par ailleurs un DRIFT que comme l'effet d'un contre adverse.

## Décision

`A-B` et `A-N` ont bien un début commun : `B` et `N` sont des DRIFT mutuels. Un play peut aussi dériver quand une opportunité de meilleure value arrive : un play n'est décidé qu'en fonction du contexte, et si le contexte ouvre une voie vers un DRIFT meilleur, l'IA peut choisir d'elle-même de dériver.

## Conséquences

- **Un début peut être une seule carte** : les issues d'un début (E17/1.1) se relèvent dès la première carte d'un play. Le contrat des combos ne change pas : une carte seule n'est toujours pas une combo.
- **Les plays d'une même première carte forment un arbre** *(lecture de Fable)* : sa racine est cette carte, ses branches les suites où elle mène, et la ligne le chemin qui creuse le plus de value.
- **« Mutuel »** *(lecture de Fable)* : à un même embranchement, chaque branche est le DRIFT de l'autre ; la ligne n'est qu'une branche désignée, pas une branche d'une autre nature.
- **Un DRIFT a deux causes** : subi, quand un contre ferme la ligne ; choisi, quand le contexte ouvre mieux. L'ADR 0927 ne nommait que le contre.
- **Un DRIFT n'est donc pas un échec** *(lecture de Fable)* : le livre écrit la value de chaque branche à côté de celle de la ligne, et un DRIFT peut valoir plus.
- **La ligne est un défaut, pas une obligation** *(lecture de Fable)* : elle est la branche la plus forte par adversaire et par position (ADR 0928), et le contexte d'une partie peut en désigner une autre.
- **Choisir de dériver est une décision du siège** *(lecture de Fable)* : E17 écrit ce que vaut chaque branche et ce que l'adversaire a joué avant ; le siège qui compare et choisit en partie est E19.
- **E17 ne dit pas si un DRIFT relevé a été subi ou choisi** *(lecture de Fable)* : le contre dit ce que l'adversaire a joué, pas ce qui a causé. La value de la branche et le contre sont publiés ensemble, la cause reste une lecture.

## Corps

Raulnet, 2026-12-28, à la lecture du cadrage d'E17, qui laissait ouvert « un play qui dérive dès sa deuxième carte » :

> « Alors après réflexion A-B et A-N ont bien un début commun, donc B et N sont des "DRIFT" mutuel, autre point un "play" peux aussi dériver si une oportunité de meilleur values arrive. Un play n'est déscider qu'en fonction du context, mais si le context ouvre une voie vers un "DRIFT" meilleur, l'ai peut choisir d'elle même de "DRIFT3 »

## Origine

Rédigé le 2026-12-28 depuis la conversation, sans texte antérieur à recopier.
