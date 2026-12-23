# ADR 0897 — Les simulations se cadrent en deux étapes après le retrait du PHP : une synthèse par campagne, rien de brut

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-23, huit points tranchés un par un sur la recommandation de Fable) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E14-simulations-brouillon.md` (E14 et E15, non cadrées en fiches)

## Contexte

E13 a donné au moteur Rust de Cyberpunk le débit qu'une campagne de simulations demande. Raulnet a décrit ce qu'il attend de ces campagnes, et Fable en a tiré un brouillon de cadrage dont huit points restaient à trancher.

## Décision

Après E13 viennent E12 (le retrait du PHP), puis E14 (les campagnes et leurs synthèses, jouées par `baseline`), puis E15 (le siège MCTS et les combos). Une campagne se décrit par une configuration JSON, se joue par une route du service qui rend une synthèse et rien de brut, et se rejoue depuis sa graine.

## Conséquences

- **L'ordre** : E12, E14, E15. Les synthèses se valident sur un comportement connu avant que la recherche s'y branche.
- **Une campagne a une graine** ; la graine d'une partie se dérive de celle de la campagne et de son rang, par une fonction de mélange. Deux campagnes de même graine et de mêmes decks donnent aux parties de même rang le même départ.
- **Rien de brut n'est stocké** : le service compte au fil des parties et rend la synthèse ; une partie se rejoue seule depuis la campagne, son rang et sa paire de decks.
- **Une route du service joue une campagne entière**, et un contrat optionnel du Core la lance ; le Core transporte la configuration et la synthèse sans les lire. Elle s'écrit dans le contrat HTTP `1.1` (ADR 0894).
- **Un pool de simulations par jeu** : ce qu'une synthèse compte appartient au plugin.
- **L'étiquette d'un deck est la signature de ses domaines** tant que l'analyse de deck ne sait pas identifier un archétype ; pour Cyberpunk, les couleurs de ses trois Legends.
- **Le budget du MCTS est un nombre de tirages**, jamais un temps, mesuré à plusieurs valeurs avant d'en retenir une. Un fichier `native_config.json`, lu par le service sans recompiler, porte ce genre de réglage ; une campagne garde le sien dans sa configuration *(lecture de Fable)*.
- **Une combo est une suite d'actions sur quatre tours au plus**, comptée à chaque longueur ; les suites longues qui partagent un même début sont les « drifts » de ce début, liées à lui. Aucun seuil ne fait une combo : la synthèse publie ses comptes.
- **Une suite porte la puissance posée, les ressources utilisées, la puissance adverse éliminée et les Gigs volés** ; pour Cyberpunk, la Power mise en jeu, les Eddies dépensés et la Power des Units adverses vaincues *(lecture de Fable)*, et les Gigs volés, proposés par Fable et confirmés.
- **Le résultat d'une combo est enregistré par adversaire** : la clef est la suite et la signature adverse, jamais la moyenne seule. Chaque ligne garde son échantillon, le nombre de listes adverses et quelques parties en exemple.
- **Les suites à compter sont proposées par le graphe d'interaction du deck** *(recommandation de Fable, non contredite)*.
- **Les neuf listes suffisent pour commencer** ; chaque synthèse dit contre combien de listes elle a été mesurée.
- « Drift » nomme ici la variante d'une combo ; dans l'ADR 0706 il nomme l'écart entre deux scénarios d'une même partie.

## Corps

Ce que Raulnet a dit avant le brouillon, mot pour mot :

> « Ce qui serait interessant c'est un fichier de config pour les simulation, en json on pourrais l'intégrer à l'admin dans un UI pour le modifier avec les data de la db »

> « a ton moyen d'enregistrer les actions d'un mcts pour ensuite faire une moyenne de quel action sont le plus souvent selectionner, jouer une carte, modifier un gig + ou -, etc... »

> « je pense qu'on peut faire un synthese en fin de simulation: example lancer 10000 partie sur le deck, puis faire une synthese effacer les resultat et ensuite refaire une synthese et ensuite comparer les différente synthese en fonction du scenario de camptagne. »

> « Avec cette methodo on pourras decouvrir des Plan de jeux en fonction del'adversaire: Campagne1 deck Vs 10000 deck aggro, Campagne2 deck Vs 10000 deck control, Campagne2 deck Vs 10000 Deck tribal, etc... »

> « Autre point on va aussi avoir besoin de sauvegarder les combos et aussi les combo/chaine sur 2, 3 ou 4 tours, etc... »

> « l'etiquette d'un deck devrais être trouver à sont analyse: pour le moment on pas les KPI pour l'identifier. donc on devras pour le moment utiliser les domain d'un deck. Example cyberpunk: YYR (yellow, yellow, red) Vs BBG (blue, blue, green) »

> « Important à Garder, on va avoir un pull de simulation, par jeux/plugins. Evidement que l'analyse de Riftbound ne seras pas la même que OnePiece et Cyberpunk »

Ses réponses aux points du brouillon, dans l'ordre :

| Point | Question | Réponse |
|---|---|---|
| E14-1 | Les campagnes et leurs synthèses avant le MCTS | « Oui les synthèses d'abord, point suivant » |
| E14-2 | Retirer le PHP avant E14 | « Oui E12 avant E14, point suivant » |
| E14-3 | Le budget du MCTS | « Oui un budget en nombre de tirages, point suivant ET c'est là ou le fichier de native_config.json peut intervenir » |
| E14-4 | La fenêtre et le seuil d'une combo | « Oui quatre tours et aucun seuil, point suivant, pour chaque suite il faut aussi le nombre de "puissance" pausé, resource utilisé, puissance adverse éliminé » |
| E14-5 | Une ou deux étapes | « Oui deux étapes, point suivantn autre chose je penque que pour les combo, on peut aussi avoir 2 et 3 tours. Example: On peut avoir plusieur combo 3 et 4 tours mais qui commence par les 2 même tours. On decouvre un combo et ses "DRIFT" » |
| E14-6 | Rien de brut | « Oui rien de brut, on rejoue depuis la graine. Ok mais comment les graine sont stockers ? si on fait 10k games on stock comment 10k graines et comment relis t'on les graine au combo ? » puis « Oui une graine par campagne, point suivant, important aussi les résultat d'un combo sont enregister avec sont Vs CAD un combo peut être à 70% Vs BBG et 15% Vs YYR » |
| E14-7 | La route de campagne et le contrat du Core | « Oui la route de campagne et son contrat, point suivant » |
| E14-8 | Peu de listes | « Oui on commence avec les neuf listes, J'importerais d'autre liste plus tard » |

Puis, à la question « veux-tu les Gigs volés comme quatrième mesure d'une suite de combo ? » :

> « Oui ajoute les Gigs volés comme quatrième mesure »

## Origine

Rédigé le 2026-12-23 depuis la conversation, sans texte antérieur à recopier.
