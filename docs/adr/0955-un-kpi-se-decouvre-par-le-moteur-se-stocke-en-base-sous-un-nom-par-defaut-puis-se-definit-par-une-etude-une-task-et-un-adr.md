# ADR 0955 — Un KPI se découvre par le moteur, se stocke en base sous un nom par défaut, puis se définit par une étude, une task et un ADR

**Date** : 2026-12-30
**Statut** : acceptée ; complète l'[ADR 0951](0951-un-play-se-decouvre-par-le-moteur-de-decouverte-par-un-play-relatif-en-jeu-ou-par-une-partie-d-un-humain.md)
**Décideur** : Raulnet (conversation du 2026-12-29 et du 2026-12-30) — rédigé par Fable
**Task** : aucune — [`docs/tasks/cyberpunk/ROADMAP.md`](../tasks/cyberpunk/ROADMAP.md#e21) reçoit l'étape E21 ; elle se cadre en tasks avec Raulnet

## Contexte

Le nombre d'Units (ADR 0948) et le tempo (ADR 0954) sont deux KPI que Raulnet a trouvés lui-même. Il a demandé comment le système pourrait trouver les siens, a fait rédiger une étude, que Fable a analysée puis réécrite ([la 2e édition](../etude/notes/2026-12-30-la-decouverte-des-kpi.md)), et a dit en cours de route ce qu'il veut découvrir et ce que devient un KPI découvert.

## Décision

- **Le système doit trouver de lui-même des KPI**, par le moteur de découverte ou par un autre moyen.
- **Ce qu'il faut mettre en évidence, ce sont des KPI que Raulnet n'a pas définis et que rien ne mesure.** Celui des Units, qu'il a trouvé lui-même, n'est pas l'objet.
- **Un KPI découvert donne de nouvelles mesures pour les PLAY**, donc une meilleure lecture du WORLD, donc une meilleure décision.
- **Un KPI découvert est stocké en base, avec son analyse et son index remontés par le moteur, sous un nom par défaut** du genre `new_kpi_game_1`.
- **Il se définit ensuite à la main** : une étude, puis une définition et une intégration, par une task et un ADR.
- **Une vue liste les KPI découverts**, sous `/games` ou sous les simulations.
- **Un KPI intégré ne remonte plus comme nouveau.**
- **La découverte des KPI reçoit une étape**, dont les tasks restent à rédiger, et l'étude est gardée dans le dépôt.

## Conséquences

- **L'étape est E21 — Découverte des KPI, décrite et non cadrée** *(numéro et description de Fable)* : une ligne et une section de la feuille de route de Cyberpunk, sans dossier ni README tant qu'elle n'est pas cadrée (ADR 0926).
- **L'étude est dans `docs/etude/notes/`** *(emplacement choisi par Fable)*, avec les notes de conception. Sa 1re édition, rédigée par Vibe, n'est pas dans le dépôt.
- **La méthode n'est pas décidée.** L'étude propose d'écouter les préférences du siège `mcts` sur des capteurs tirés du schéma de l'état, et de ne chercher que dans les décisions que les mesures connues n'expliquent pas. C'est une proposition de Fable, que Raulnet a lue sans la valider ; elle se tranche au cadrage d'E21, avec les [questions ouvertes](../etude/notes/2026-12-30-la-decouverte-des-kpi.md#questions) de l'étude.
- **« Intégré » veut dire lu par le moteur** *(lecture de Fable)* : un KPI ne cesse de remonter que si le moteur le compte parmi les mesures connues quand il cherche. Défini dans un document seulement, il remonterait à chaque campagne.
- **L'identité d'un KPI n'est pas son nom par défaut** *(lecture de Fable)* : entre sa découverte et son intégration, chaque campagne le retrouve, et il doit retomber sur la même ligne. La clef reste à cadrer.
- **Le KPI des Units sert d'étalon** *(lecture de Fable)* : une écoute qui ne le retrouve pas seule ne trouvera rien d'autre.
- **Le tempo reste à E20** (ADR 0954). Le partage entre E20 et E21 se tranche à leur cadrage.
- **Une table de plus, propre à Cyberpunk ou au Core, reste à cadrer** : rien n'est créé par cet ADR.
- **Rien de livré ne change par cet ADR**, ni dans E17.

## Corps

Raulnet, 2026-12-29, en demandant l'analyse de l'étude :

> « j'ai eu une reflexion autour du moteur de decouverte, sur la dernière iteration, j'ai trouver un nouveau KPI, le cout d'unit. Mon problème c'est que c'est moi un humain qui est trouver le KPI, et si on veux ce rapproché d'une IA contructiviste, il faut trouver un moyen/workflow pour que l'IA trouve d'elle même ces KPI, via le moteur decouverte ou autre. »

Puis :

> « Alors le boardgame contient beaucoup de Valeur, la question: Comment peu faire l'ia pour écouter des valuer qui lui apprendrais quelque choses, voir même un agrega de valeurs. Qui lui donnerais un nouveau KPI a mesurer dans le moteur de decouverte pour le Playbook »

Raulnet, 2026-12-30, après la lecture des campagnes stockées :

> « Important, ce n'est pas forcement mon KPI sur les pulti unit que je veux mettre en evidence (car celle-ci je l'ai trouver moi même), mais ce sont des KPI, que je n'auras pas definis et que rien de mesure, mais c'est KPI une fois decouvert nous donnerais de nouvelle mesure pour les "PLAY" est ainsi une meilleur lecture du "WORLD" et donc meilleur pour la prise descision »

Puis, sur ce que devient un KPI découvert :

> « Comme les nouveau KPI devront être definis à la main une fois decouvert, je pense qu'il faudras rajouter une vue dans /games ou /simulations pour lister les KPI decouvert »

Fable recommandait un fichier suivi dans le plugin et une vue en lecture seule ; Raulnet a répondu :

> « Pour moi le KPI sera stocker en DB avec sont analyse/index remonté par le moteur (avec un nom par defaut "new_kpi_game_1") et ensuite on travailleras une études puis une definitions est integrations avec Task et ADR »

Fable écrivait qu'un KPI défini devait citer sa clef pour ne pas être relancé comme une découverte ; Raulnet a répondu :

> « J'ai un doute, si le KPI est definis, ou nouvelle campagne ne devrasi plus pouvoir le remonté comme nouveau puisqu'il est intégrer ? »

Puis :

> « rédige l'ADR de la découverte des KPI, et prevois une Etape pour rédiger les task. Et mais cette étude dasn docs, pour qu'on puisse gardé cette études »

## Origine

Rédigé le 2026-12-30 depuis la conversation. La décision est celle des phrases de Raulnet. Le numéro de l'étape, l'emplacement de l'étude et les lectures marquées dans les conséquences sont de Fable ; la méthode de l'étude est une proposition qu'il n'a pas validée.
