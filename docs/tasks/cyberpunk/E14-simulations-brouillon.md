# Cyberpunk — E14 : Simulations — brouillon de cadrage

**Ce document est un BROUILLON, écrit par Fable le 2026-12-23 à la demande de Raulnet.** Rien n'y est cadré : aucune fiche n'existe, aucun agent n'est lancé. Il rassemble ce que Raulnet a déjà décidé, ce que Fable propose, et ce qu'il reste à trancher. Le jour où l'étape se cadre, il devient `E14-simulations/README.md` à la forme de [`.claude/DECOUPAGE.md`](../../../.claude/DECOUPAGE.md#gabarit-readme-etape), ses décisions passent en ADR, et ce fichier disparaît.

## Objectif proposé

> une campagne de simulations de Cyberpunk TCG se décrit par une configuration, se joue sur le moteur Rust, et rend une synthèse que l'on compare à celle d'une autre campagne, pour découvrir comment un deck doit se jouer selon son adversaire.

## Critère de sortie proposé

> une campagne décrite en JSON se lance par une commande et depuis l'admin ; sa synthèse est en base avec sa configuration et sa graine, et se rejoue à l'identique ; deux synthèses se comparent à l'écran ; un siège peut y jouer par `baseline` ou par le MCTS ; les combos qu'une campagne met en évidence sont enregistrées avec leur échantillon ; rien de ce qui est propre à Cyberpunk n'est dans le Core ni dans `native/core`.

<a id="decide"></a>
## Ce qui est déjà décidé

| Sujet | Décision | Source |
|---|---|---|
| À quoi sert la recherche | la découverte, le « What if », l'analyse brute d'un deck | ADR 0701, 0705 |
| Le protocole | la même partie sous plusieurs scénarios, on compare les écarts | ADR 0706 |
| L'arrêt | la circularité entre decks annonce la fin, la recherche sans plan la confirme | ADR 0887 |
| Le MCTS | il peut jouer à la place de `baseline`, y compris contre un humain | ADR 0896 |
| Ce qu'il lit | les données publiques, le board, le trash, sa main ; il connaît les deux listes | ADR 0896 |
| Où vit la décision | dans le plugin, écrite en Rust, Cyberpunk d'abord | ADR 0890 |
| Le multi-cœur | pour les simulations seulement, un fil par défaut | ADR 0895 |
| La partie sans empreinte | un champ de la requête | ADR 0894 |
| La référence | ce que Cyberpunk écrit sert de modèle aux autres jeux | ADR 0891 |

<a id="dit"></a>
## Ce que Raulnet a dit le 2026-12-23, pas encore dans un ADR

Mot pour mot, dans l'ordre :

> « Ce qui serait interessant c'est un fichier de config pour les simulation, en json on pourrais l'intégrer à l'admin dans un UI pour le modifier avec les data de la db »

> « a ton moyen d'enregistrer les actions d'un mcts pour ensuite faire une moyenne de quel action sont le plus souvent selectionner, jouer une carte, modifier un gig + ou -, etc... »

> « je pense qu'on peut faire un synthese en fin de simulation: example lancer 10000 partie sur le deck, puis faire une synthese effacer les resultat et ensuite refaire une synthese et ensuite comparer les différente synthese en fonction du scenario de camptagne. »

> « Avec cette methodo on pourras decouvrir des Plan de jeux en fonction del'adversaire: Campagne1 deck Vs 10000 deck aggro, Campagne2 deck Vs 10000 deck control, Campagne2 deck Vs 10000 Deck tribal, etc... »

> « Autre point on va aussi avoir besoin de sauvegarder les combos et aussi les combo/chaine sur 2, 3 ou 4 tours, etc... »

> « l'etiquette d'un deck devrais être trouver à sont analyse: pour le moment on pas les KPI pour l'identifier. donc on devras pour le moment utiliser les domain d'un deck. Example cyberpunk: YYR (yellow, yellow, red) Vs BBG (blue, blue, green) »

> « Important à Garder, on va avoir un pull de simulation, par jeux/plugins. Evidement que l'analyse de Riftbound ne seras pas la même que OnePiece et Cyberpunk »

<a id="forme"></a>
## La forme proposée

**Une campagne** est une ligne en base : le jeu, la configuration (un JSON que le Core stocke sans le lire), la graine, le nombre de parties, son état, et sa synthèse (un second JSON opaque). Le modèle est `optimizer_runs` : une mesure qui ne se reconstruit pas d'un fichier, mais qui se refait avec la même graine.

**La configuration** dit : le deck étudié, les adversaires (des listes nommées ou une signature de domaines), le scénario (qui joue par quoi à chaque siège), le nombre de parties et les graines, le budget de la recherche, ce que la synthèse doit compter, le nombre de fils. Elle est validée par un schéma JSON du plugin.

**Le brut n'est jamais stocké.** Le service Rust joue les parties, compte au fil de l'eau et rend la synthèse seule. Une campagne se rejoue à l'octet depuis sa configuration et sa graine : c'est elle, l'archive.

**La synthèse** porte des comptes et jamais des pourcentages seuls : victoires par siège, fréquence de chaque genre d'action, taux de sélection (choisie quand offerte), par carte, par tour, et les suites d'actions retenues comme combos. Chaque chiffre a son échantillon, et le nombre de listes adverses qu'il recouvre.

**L'étiquette provisoire d'un deck** est la signature de ses domaines, dérivée de la liste : pour Cyberpunk, les couleurs de ses trois Legends (`YYR`, `BBG`). Elle sera remplacée par l'archétype que l'analyse de deck saura identifier.

**Une combo** est une suite d'actions du même siège, dans un tour ou sur une fenêtre de plusieurs tours, qui revient souvent quand elle est possible et dont les parties se gagnent nettement plus que les autres. Le graphe d'interaction du deck propose les suites à compter, la campagne les confirme ou non.

**Le partage Core / plugin.** Le Core et `native/core` portent l'enveloppe : la campagne, son stockage, son lancement, le jeu en parallèle, l'écran qui liste et compare. Le plugin porte tout le contenu : le schéma de sa configuration, ce qu'il compte, ce qu'est une combo, son domaine, l'affichage de sa synthèse — par un contrat optionnel de plus, comme ceux de `.agent/plugin.md`.

<a id="fiches"></a>
## Les fiches proposées

Deux étapes plutôt qu'une ([E14-5](#e14-5)) : E14 livre les campagnes et leurs synthèses avec `baseline`, E15 y branche le siège MCTS et les combos.

**E14 — Simulations**

| Vague | Fiche | Ce qu'elle livre |
|---|---|---|
| V0 | Les décisions de l'étape | les ADR de ce brouillon, les ⚖️ tranchés |
| V1 | Le contrat d'une campagne | l'entité du Core, le contrat optionnel du plugin, le schéma JSON de la configuration Cyberpunk |
| V1 | La synthèse et ses comptes | le schéma de la synthèse Cyberpunk, ce que chaque compte veut dire |
| V2 | La signature de domaines | dérivée d'une liste, sans base |
| V2 | Les comptes d'une partie, en Rust | le compteur qu'une partie nourrit, sans changer un octet du jeu |
| V3 | La campagne jouée par le service | une route qui joue N parties sur les fils et rend la synthèse seule |
| V3 | Le lanceur PHP | la commande, le stockage, la reprise par la graine |
| V4 | L'API de l'admin | créer, lancer, lire, comparer |
| V5 | L'écran d'admin | le formulaire nourri par la base, la synthèse, la comparaison de deux campagnes |
| V5 | La première étude | un deck contre chaque signature, publiée |

**E15 — Le siège MCTS**

| Vague | Fiche | Ce qu'elle livre |
|---|---|---|
| V0 | Les décisions | le budget, la vue de siège, ce qu'on publie |
| V1 | La vue de siège en Rust | ce que la recherche a le droit de lire, prouvé |
| V2 | Le tirage de ce qui est caché | les mains et les decks tirés parmi les cartes des listes non visibles |
| V2 | La recherche | le MCTS, déterministe par la graine |
| V3 | Le comportement `mcts` | choisi dans une configuration et à la création d'une partie |
| V3 | Les comptes de la recherche | les tirages et l'estimation par action, dans la synthèse |
| V3 | Les combos | les suites comptées sur une fenêtre de tours, enregistrées |
| V4 | Le plateau | un humain contre le MCTS, son délai mesuré |
| V5 | Les trois scénarios | recherche contre recherche, plan contre recherche et l'inverse (ADR 0706) |

## ⚖️ tranchés par Raulnet le 2026-12-23

Les huit points, tranchés un par un sur la recommandation de Fable — [ADR 0897](../../adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md), qui porte ses réponses mot pour mot.

<a id="e14-1"></a>
- **E14-1 — L'ordre** : les campagnes et leurs synthèses d'abord, avec `baseline`, puis le MCTS.
<a id="e14-2"></a>
- **E14-2 — E12 avant E14** : le moteur PHP est retiré avant les simulations.
<a id="e14-3"></a>
- **E14-3 — Le budget du MCTS** : un nombre de tirages, jamais un temps, mesuré avant d'en retenir un ; `native_config.json` porte ce réglage pour le service, une campagne garde le sien.
<a id="e14-4"></a>
- **E14-4 — Les combos** : quatre tours au plus, comptées à chaque longueur, aucun seuil ; une suite longue est le « drift » de son début ; chaque suite porte la puissance posée, les ressources utilisées, la puissance adverse éliminée et les Gigs volés.
<a id="e14-5"></a>
- **E14-5 — Deux étapes** : E14 puis E15.
<a id="e14-6"></a>
- **E14-6 — Rien de brut** : une graine par campagne, celle d'une partie dérivée de son rang ; le résultat d'une combo est enregistré par adversaire, avec quelques parties en exemple.
<a id="e14-7"></a>
- **E14-7 — La route de campagne et son contrat** : le service joue une campagne entière, un contrat optionnel du Core la lance.
<a id="e14-8"></a>
- **E14-8 — Les neuf listes** : on commence avec elles, Raulnet en importera d'autres.

Tranchés avant le brouillon : l'étiquette d'un deck est la signature de ses domaines ; le pool de simulations est par jeu.

## Ajouté après les ⚖️

Raulnet, 2026-12-23, sur la chaleur relevée par la [4.1 d'E13](E13-vitesse-du-moteur-rust/4.1-le-debit-des-simulations-publie.md#mesures) :

> « on à vus que faire tourner les coeur sur la machine fait chauffer le processor et on pert en performance, il faudrais ajouter pour les simulation un maximum de coeur pour préserver la machine »

- **Un plafond de fils pour les simulations**, propre à la machine : proposé dans `native_config.json`, qu'une campagne ne dépasse pas.
- **Une fiche le mesure avant de le fixer** : le débit tenu plusieurs minutes à 4, 8, 12 et 16 fils, avec la température.

## Ce qu'il reste avant de cadrer en fiches

- Cadrer E12 d'abord, avec Raulnet.
- La forme exacte de `native_config.json` et ce qu'il porte au-delà du budget.
- Si le hasard d'un deck et celui des dés se séparent, pour que deux scénarios de même graine restent comparables au-delà du départ.

## Hors périmètre proposé

- La chaîne à quatre étages et les profils d'IA de Cyberpunk : c'est E10, qui se nourrit de ce que ces campagnes découvrent.
- Les simulations de Riftbound et de One Piece : chacun aura les siennes, après la migration de son moteur.
- Les KPI qui identifient un archétype : c'est l'analyse de deck.
- Une base d'analyse à part (ClickHouse, DuckDB) : PostgreSQL suffit tant que seules les synthèses sont gardées.
