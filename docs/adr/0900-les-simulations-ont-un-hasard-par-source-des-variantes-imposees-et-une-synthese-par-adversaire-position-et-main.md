# ADR 0900 — Les simulations ont un hasard par source, des variantes imposées et une synthèse par adversaire, position et main de départ

**Date** : 2026-12-24
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-23 et du 2026-12-24) — rédigé par Fable
**Task** : aucune — cadrage de [cyberpunk E14](../tasks/cyberpunk/E14-simulations/README.md)

## Contexte

L'[ADR 0897](0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md) a posé les campagnes, leur synthèse et leurs huit ⚖️. Deux points restaient ouverts avant de cadrer E14 en fiches — la forme de `native_config.json`, et la séparation du hasard — et Raulnet en a ajouté quatre en les tranchant.

Le moteur tire aujourd'hui tout son hasard d'un seul compteur (`sha256("{graine}:{rang}")`) : deux parties de même graine divergent dès qu'un siège joue autrement, un tirage de plus décalant tous les suivants.

## Décision

1. **`native_config.json` porte le plafond de fils et les défauts du MCTS, par jeu.** Il est généré avec ses valeurs par défaut au build, lu par le service sans recompiler, et n'est pas commité : il dépend de la machine. Une campagne recopie dans sa configuration les valeurs qu'elle a utilisées *(recommandation de Fable, acceptée)*.
2. **Les simulations ont un plafond de fils**, pour préserver la machine ; il se mesure avant de se fixer *(la mesure : proposition de Fable)*.
3. **Le hasard a un compteur par source, après le retrait du PHP** : le deck (un par siège, *lecture de Fable*), les dés, et qui commence.
4. **Une même graine se joue en huit variantes** : aucun mulligan, un siège seul, l'autre seul, les deux — chacune avec l'un puis l'autre siège qui commence. Le mulligan et le premier joueur y sont imposés par la campagne *(lecture de Fable)*.
5. **La main de départ est un axe de la synthèse** : quelle main a le plus de victoires, gardée ou changée.
6. **Qui commence est un axe de la synthèse**, croisé avec l'adversaire : chaque résultat se lit par signature adverse et par position.

## Conséquences

- Une source se remplace sans toucher aux autres : c'est ce qui rend les huit variantes comparables, et ce qui accueillera plus tard des scénarios de hasard imposé (tous les jets de Gig à 1, le deck trié), que Raulnet nomme comme une suite et que le premier cadrage laisse hors périmètre.
- Le compteur par source change les octets d'une partie : les parties de référence et les vecteurs sont réécrits une fois, sous une nouvelle version d'état, quand le Rust est seul à faire foi.
- Le plan à huit variantes vaut pour `baseline` dès E14 et pour le MCTS en E15.
- Une main exacte est rare : la synthèse la compte avec son échantillon et sans seuil, à côté de la présence de chaque carte et de la forme de la main *(proposition de Fable)*.

## Corps

Raulnet, mot pour mot.

Le 2026-12-23, sur la chaleur mesurée par la fiche 4.1 d'E13 :

> « on à vus que faire tourner les coeur sur la machine fait chauffer le processor et on pert en performance, il faudrais ajouter pour les simulation un maximum de coeur pour préserver la machine »

Le 2026-12-24, sur « est-ce que `native_config.json` porte le plafond de cœurs et les défauts du MCTS, chaque campagne recopiant dans sa configuration les valeurs qu'elle a utilisées ? » :

> « Oui le plafond et les défauts, par jeux, ensuite ce fichier doit être généré avec les valuer par default au make build. Mais pas commité car il pourrais être différent en focntion des machines »

Sur « est-ce que le hasard passe à un compteur par source (les dés, et les mélanges de chaque siège) dans une fiche au début d'E14, après le retrait du PHP ? » :

> « Oui un compteur par source, après le retrait du PHP, je pense que c'est un premier départ et les simulation pourrais évoluer avec d'autre scenario, comme tout les jet de gig donne 1, le deck ne pioche que les plus grosse carte d'ans l'ordre, etc... »

Puis, de lui-même :

> « On as oublier un archetype important. La main de départ Vs Muligan. Car c'est la main de depart qui determine le plan de jeux, Donc il faudras noter Quelle main à eu le plus de WinRate »

> « Le MCTS pourrais très bien: sur une même parie jouer 4 fois, P1 0 mulligan P2 2 mulligan, P3 et P4 1/2, ainsi on pourrais identifier quelle main est plus pertinente pour commencer, et ensuite avoir un vision de quelle main et pertiente pour commencer contre telle adversaire En jouent aussi premier ou Deuxième... donc pas 4 mais 8 parties »

> « Donc il nous pas 2 mais 3 randomiser 1 pour le Deck, 1 pour les Dés, et un pour Qui commence. Parce que un  parraètre important pour les simu "Es ce que je dois commencer contre ce deck ou être deuxième ?" »

> « Je pense que le paramètre qui commence doit être dasn la synthese 60% win first Vs BGG 5%win secund Vs Bgg »

> « Ainsi on peut identifier En commençant de quelle main j'ai besoin si je commence (X win rate first + X win rate Main_1235) »

## Origine

Rédigé le 2026-12-24 depuis la conversation, sans texte antérieur à recopier.
