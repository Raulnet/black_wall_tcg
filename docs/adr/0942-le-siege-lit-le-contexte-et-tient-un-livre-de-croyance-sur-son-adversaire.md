# ADR 0942 — Le siège lit le contexte et tient un livre de croyance sur son adversaire

**Date** : 2026-12-29
**Statut** : acceptée ; consigne pour le cadrage d'E18 et d'E19
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/ROADMAP.md`](../tasks/cyberpunk/ROADMAP.md#e19)

## Contexte

Le playbook d'E17 dit ce que valent les plays d'un deck, par adversaire et par position. Les [ADR 0940](0940-le-siege-choisit-entre-un-play-fort-mais-sensible-au-contre-et-un-play-moins-fort-qui-garde-plusieurs-drift.md) et [0941](0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md) disent ce qu'un siège pèse au moment de choisir : un play fort mais exposé ou un play plus souple, une chaîne ou un counter. Aucun ne dit sur quoi ce choix s'appuie pendant la partie.

Raulnet le nomme : le siège doit lire le contexte et tenir ce qu'il croit de son adversaire.

## Décision

- **Le siège lit le contexte de la partie avant de choisir un play.**
- **Il tient un livre de croyance** sur son adversaire, qui répond à deux questions : que fait-il, et qu'a-t-il en main.
- **Ce livre nourrit le choix de la posture** : attaquer, consolider, ou défendre par un counter.
- **Trois choses, trois rôles** : le playbook est le catalogue des manœuvres ; le contexte, l'état du jeu, permet de créer le livre de croyance ; le livre de croyance et l'état du jeu donnent ensemble les KPI du choix.
- **Le play choisi est le plus fort, par sa value, et le plus résilient.**
- **La prise de décision a deux voies, non tranchées** : faire évoluer le moteur de décision, ou garder la recherche `mcts` en la fondant sur le playbook, qui n'aurait alors besoin que de 30 à 50 tirages.
- **Une campagne choisit entre deux sièges de recherche** : `mcts` seul, comme aujourd'hui, ou `mcts` fondé sur le playbook, y compris à gros budget. Les comparer cadre la découverte.
- **La découverte s'améliore par la lecture du contexte, pas par la puissance de calcul** : mieux le contexte est compris, plus le livre de croyance est précis.

## Conséquences

- **E19 se cadre avec ce livre** : ce qu'il contient, d'où chaque croyance vient, comment elle se met à jour à chaque fait de la partie, et comment elle pèse sur le choix d'un play.
- **Une croyance ne lit que ce que le siège voit** : les cartes en jeu, ce que l'adversaire a joué, la taille de sa main, sa signature de domaines. La main adverse elle-même reste cachée, comme pour la recherche.
- **Le playbook est une source de croyance** : les plays connus des cartes que l'adversaire montre disent ce qu'il peut faire ensuite, donc son play public (ADR 0941).
- **Le livre de croyance n'est pas le playbook** : le playbook se dérive des campagnes et ne bouge pas pendant une partie ; le livre de croyance naît avec la partie et change à chaque fait.
- **Le choix entre les deux voies se fait au cadrage d'E19**, par une mesure : un siège `mcts` fondé sur le playbook à 30 à 50 tirages se compare au siège `mcts` d'aujourd'hui à ses deux budgets, 1 000 tirages au plateau et 200 en campagne, en victoires et en temps par décision.
- **La résilience d'un play est un KPI à définir** à ce cadrage, depuis ce que le playbook porte déjà : ses DRIFT et ce qu'il devient quand il est contré (ADR 0940).
- **La boucle de découverte d'E20 en reçoit son critère** : entre deux tours de boucle, ce qui doit progresser est la lecture du contexte, à budget égal ; un gain obtenu seulement en montant le budget n'en est pas un.
- **E17 n'en reçoit rien de plus** : ses relevés fournissent déjà les plays, leurs issues et le contre.

## Corps

Raulnet, 2026-12-29 :

> « Le point qui va être important pour le play, c'est que le moteur lise le context et ai un "livre de croyance", (que fait mon adversaire, cas t'il en main, es ce que j'attack, je consolide ou je defend/counter) »

Puis :

> « le playbook est le catalogue de manoeuvre, Le context (boardgame) donne l'état du jeux qui permet de créer le livre de croyance. Le livre plus le boargame, donne Les KPI pour choisir le play et donc un PLay doit être le FORT (values), mais aussi le plus résiliens.
> Pour définir la prise de solution, sois on update le moteur sois on utilise le MCTS, mais basé sur le playbook, ainsi le MCST n'aurais besoin que d'un budget de 30-50 passe »

Puis, sur le budget de comparaison, « 200, c'est pour les simulation, en partie de memoire c'est plus », et :

> « Je pense qu'on pourras aussi rajouter une option. CAD des simulation uniquement sur MCTS et des simu PLAY MCTS avec de gros budget, çà permet de cadrer la decouverte. Et on ameliore la decouverte non pas en augmentant la puissance de calcul, mais en ameliorant la lecture du context. CAr mieux est comprit l context plus précis sera le livre de croyance »

## Origine

Rédigé le 2026-12-29 depuis la conversation. La mesure qui départage les deux voies, le critère donné à E20, les sources d'une croyance, la borne à ce que le siège voit et la distinction d'avec le playbook sont des lectures de Fable, à confirmer au cadrage d'E19.
