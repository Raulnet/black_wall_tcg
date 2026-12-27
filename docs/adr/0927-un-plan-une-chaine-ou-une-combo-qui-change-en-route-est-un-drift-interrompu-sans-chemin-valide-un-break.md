# ADR 0927 — Un plan, une chaîne ou une combo qui change en route est un DRIFT ; interrompu sans chemin valide, un BREAK

**Date** : 2026-12-27
**Statut** : acceptée ; précisée par l'[ADR 0929](0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) — un DRIFT peut aussi être choisi, pour une meilleure value
**Décideur** : Raulnet (trois messages du 2026-12-27, au cadrage d'E17) — rédigé par Fable
**Task** : aucune — vocabulaire du chantier, employé d'abord par [E17](../tasks/cyberpunk/E17-playbook/README.md)

## Contexte

Le mot « drift » avait deux emplois dans le dépôt : l'écart entre deux scénarios d'une même partie ([ADR 0706](0706-une-analyse-par-recherche-compare-plusieurs-scenarios-d-une-meme-partie.md)), et la « dérive » d'une combo, sa suite avec une carte de plus (le contrat des combos de Cyberpunk). Fable y voyait un troisième sens dans la bouche de Raulnet, et employait « cassé » pour un play qu'un adversaire contre.

## Décision

Un plan, une chaîne ou une combo qui change en cours de route est un DRIFT : c'est la dérive d'une combo, deux combos de même départ et de fins différentes, A-B-C et A-B-N, où un contre en B fait choisir N au lieu de C. Si au contraire plus aucun chemin n'est valide, le plan est interrompu : c'est un BREAK, et il faut retrouver un plan, qui peut être « retourner au plan initial ».

## Conséquences

- **Le DRIFT de Raulnet est la « dérive » du contrat des combos** : un début, et les suites où il part. Ce n'est pas un troisième sens.
- **Les deux mots valent à tous les niveaux** : la combo, la chaîne, le plan.
- **Un contre adverse peut causer l'un ou l'autre** *(lecture de Fable)* : un DRIFT s'il reste un chemin, un BREAK s'il n'en reste aucun.
- **« Cassé » ne se dit pas d'un DRIFT.**
- **Un DRIFT et un BREAK se lisent contre un play décidé** : il faut savoir où l'on allait pour dire qu'on en est sorti ([ADR 0928](0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md)).
- **Après un BREAK, revenir au plan initial est permis** : le retour est un plan comme un autre. Il se cadre avec les plans (E18).
- **L'écart entre deux scénarios de l'ADR 0706 garde son sens** *(lecture de Fable)* : les fiches l'appellent « l'écart entre scénarios » quand les deux pourraient se confondre.

## Corps

Raulnet, 2026-12-27, à la première question du cadrage d'E17 — ce qu'est un play :

> « La première question estt intéresente oui un play c'est un combo de plusieur, même sur plusieur tours. Mais si un combo/paly est anticipé par l'adversaire il peu cassé celui-ci et on ce retrouve devant un "DRIFT", peut être que les form de play de riftbound sont intéressante ? »

Puis, Fable ayant séparé ce « DRIFT » de la dérive d'une combo :

> « Alors la dérive d'un combo et justement le cas ou un combo n'est pas aller à la fin est à du changer/dériver, plsuieur combo peuvent avoir le même depart mais plusieur fin et example 2 combos A-B-C et A-B-N si au cours de mon combo un contre intervient en B peut être que le nouveau choix ser N au lieux de C mon combo a quitté sa ligne il a dériver "DRIFT" »

Puis :

> « Précision de vocabulaire un plan/chain/combo/etc... qui change en cours de route est un "DRIFT", si au contraire plus aucun chemin n'est valide dans ce cas le plan est intérompus "BREAK" et il faut retrouver un plan et ce plan peut être "retourner au plan/chain/etc... initial" »

## Origine

Rédigé le 2026-12-27 depuis la conversation, sans texte antérieur à recopier.
