# ADR 0901 — Les decks de la communauté Cyberpunk se récoltent sans auteur, par leur UUID

**Date** : 2026-12-24
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-24) — rédigé par Fable
**Task** : aucune — une commande demandée hors étape (`cyberpunk:decks:fetch`)

## Contexte

Le site du jeu publie les decks de sa communauté par une API tierce. Raulnet a demandé une commande qui les écrit en listes dans le plugin, pour nourrir plus tard les simulations ([ADR 0897](0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md) : « J'importerais d'autre liste plus tard »).

## Décision

1. **Le nom de l'auteur d'un deck ne s'écrit nulle part dans ce qui est suivi**, même public à la source.
2. **L'UUID d'un deck est son identité** : il le retrouve quand il a évolué.
3. **La commande fait une pause entre deux requêtes**, pour ne pas saturer le site.
4. **La liste se lit triée par « likes »**.

## Conséquences

- L'en-tête d'une liste porte le nom du deck, son UUID et sa date de mise à jour ; un deck dont le nom contient celui de son auteur est refusé *(règle ajoutée à l'exécution)*. Seul le cache gitignoré garde la réponse brute.
- Un deck modifié à la source est réécrit en place, renommé si son slug a changé ; un deck devenu invalide ou supprimé garde son fichier et se rapporte *(choix de Fable)*.
- Les listes vont dans `Resources/Decks/community/`, un sous-dossier que les lecteurs des neuf listes de référence ne voient pas, et ne s'importent en base que par une option explicite, jamais par `make db` *(choix de Fable)*.
- Vingt-quatre decks par défaut ; `--all` se demande *(choix de Fable)*.
- La règle 1 vaut pour toute donnée tierce importée dans le dépôt.

## Corps

Raulnet, 2026-12-24, mot pour mot :

> « un job très simple: le site de cyberpunkTcg fournis une lsit de deck créer par la commu. les endpoint et json sont dans .local/cyberpunkTCG, il faudrais créer une command pour importer les deck dans src/Plugin/CyberpunkTCG/Resources/Decks »

> « non, pas l'auteur malgré le coté public le nom reste privé, »

> « l'uuid d'un deck permet de le retrouver si celui-ci à évoluer »

> « Et je suis d'accord la command, fait des pause entre chaque call pour ne pas saturé le site »

> « Oui, pour les deck, j'ai mis à jour le endpoint avec le filtre sort=liked »

## Origine

Rédigé le 2026-12-24 depuis la conversation, sans texte antérieur à recopier.
