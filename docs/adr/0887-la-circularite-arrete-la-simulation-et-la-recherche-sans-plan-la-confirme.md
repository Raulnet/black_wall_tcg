# ADR 0887 — La circularité arrête la simulation, et la recherche sans plan la confirme

**Date** : 2026-12-20
**Statut** : acceptée ; amendée par l'[ADR 0896](0896-le-mcts-peut-jouer-contre-un-humain-a-la-place-de-baseline.md) — le MCTS peut aussi jouer contre un humain, à la place de `baseline`
**Décideur** : Raulnet (conversation du 2026-12-20) — rédigé par Fable
**Task** : aucune — précise quand la recherche des ADR 0701, 0705 et 0706 se lance et quand la simulation s'arrête

## Contexte

Les ADR 0701, 0705 et 0706 disent à quoi sert la recherche par arbre et sous quels scénarios elle compare ; aucun ne dit quand la lancer ni quand s'arrêter. Fable avait nommé une circularité — les archétypes s'apprennent des parties, qui se jouent avec des plans, qui dépendent des archétypes — comme une difficulté d'amorçage.

## Décision

La circularité (« SHIFUMI ») annonce la fin de la simulation. La recherche, qui n'a aucun plan de jeu et joue de façon brute, la confirme : soit elle valide, soit on découvre de nouveaux patterns, plans de jeu ou playbooks, et les simulations recommencent. Elle ne sert que l'analyse et la découverte, CPU contre CPU.

## Conséquences

- **« MCP » se lit « MCTS »** *(lecture de Fable, non démentie)* : le siège en recherche des ADR 0701 à 0706.
- **La recherche en partie locale de l'étude est réécrite** : un siège en recherche contre un siège à plan, dans une partie simulée seulement — les scénarios 2 et 3 de l'ADR 0706. Le siège d'une partie jouée contre un humain reste la chaîne à quatre étages (ADR 0163), et le délai à l'écran n'est plus un déclencheur du moteur natif.
- **Le « shifumi » est le résultat attendu d'un jeu sain, pas une erreur** : X bat Y, Y bat Z, Z bat X. Une ligne dominante dans la matrice est l'anomalie *(lecture de Fable)* — un déséquilibre du corpus, ou plus probablement une IA qui joue un archétype mieux que les autres ; les listes de tournoi servent de point de comparaison.
- **L'arrêt se teste à l'octet** *(lecture de Fable)* : la dérivation est déterministe et un playbook porte son empreinte de contenu, donc « plus rien ne bouge » est l'identité des playbooks d'une itération à la suivante. Une empreinte déjà vue dit que les plans alternent sans se fixer, et arrête aussi.
- **« Optimisation max du deck » se lit par cellule** *(lecture de Fable)* : ce plan est le meilleur que cette liste joue contre cet archétype ; un shifumi n'a pas de meilleur deck, et la validation ne porte pas sur le choix des cartes.
- **La recherche est un plafond à un budget donné** *(lecture de Fable)* : « rien de mieux » cite son nombre de simulations, comme l'oracle du mulligan.
- **Le hasard se mesure, le bluff presque pas** *(lecture de Fable)* : une cellule est une probabilité publiée avec son échantillon ; une partie CPU contre CPU mesure le jeu à peu près sans bluff, et le dit. Un scénario au moins fait jouer la recherche en vue de siège, sans la main adverse.
- **La boucle n'a pas de garantie de converger** *(lecture de Fable)* : elle porte un nombre maximal d'itérations, publié avec son résultat.
- **C'est le plus gros consommateur de débit** : une matrice entière par itération, puis trois parties par graine en recherche (ADR 0706), pour le débit visé par l'ADR 0700.

## Corps

Raulnet, 2026-12-20, sur la recherche en partie locale de l'étude :

> « Ok, donc C3 n'est pas une contracdiction, mais une evolution, Globalement, je prevois pour la decouverte de patterne/archetype/etc... d'utiliser un CPU-MCTS Vs CPU-IA (Plan de jeux/ Playbook, etc..) uniquement pour les analyse/decouverte »

Puis, sur la circularité que Fable nommait :

> « Oui, la circularité est à prévoir "SHIFUMI", là circularité devrais annoncer la fin de la simulation. çà là qu'arrive le MCP qui doit confirmer la simulation car lui n'as aucun plan de jeux, il joe de façon brut. Donc sois il valide la circularité 'optimisation max du deck" sois on decouvre de nouveau pattern/plan de jeux/playbooket on recomence les simualtion »

Puis :

> « Un point fondamental du Gamedesign des Jeux de "Versus", c'est qu'il ne doit jamais y avoir de "META" X bas Y bas Z qui bas à sont tour X, "SHIFUMI" si une jeux n'as qu'une seul meta tout le monde joue la même choses et le jeux perde çà profondeur. Si le jeux n'as pas de "META" il es impossible de prédire le gagnant sinon le joueur qui exploite au mieux toute les mecanique du jeux. De plus un jeux de carte conteint plusieur mecanique comme le "hasard" et le "bluff", deux mecanique qui brise une "META" »

## Origine

Conversation du 2026-12-20, sans texte antérieur à recopier.
