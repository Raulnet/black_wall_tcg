# ADR 0494 — Les scénarios e2e reviennent par retour arrière à un point d'une partie de fixture partagée : un minimum de snapshots

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/task-242-les-scenarios-e2e-partent-d-un-snapshot-enregistre-en-fixture.md`

## Contexte

L'ADR 0492 fait partir chaque scénario e2e d'un snapshot enregistré en fixture. Restait à dire comment un scénario y arrive. Le retour arrière existe côté serveur pour tous les jeux (`POST /api/sessions/{id}/rollback`, dans le Core : il ajoute un état qui recopie le rang visé, sans rien effacer), et One Piece le prend en charge (le journal, le tampon de paiement, la suite des tirages du CPU) ; il lui manque seulement l'outil à l'écran (E6/4.27).

La question posée à Raulnet : A — charger le snapshot dans une partie neuve par scénario, rien n'étant partagé ; B — charger une partie une fois et y revenir par retour arrière avant chaque scénario, comme Riftbound, plus économe mais deux scénarios qui reviennent à la même partie en parallèle se gênent.

## Décision

Raulnet, le 2026-12-02 : « la deuxième semble mieux, çà donneria sun minimum de snapshot pour couvrir tout les  usecase ».

## Conséquences

- Une fixture est une **partie** enregistrée avec ses points nommés, pas un snapshot par scénario. Plusieurs scénarios partagent la même partie et reviennent chacun au point qui les concerne par retour arrière. Le nombre de fixtures est le minimum qui couvre les cas à jouer.
- La task 242 est recadrée sur cette forme : elle ne donne plus « une partie à lui » à chaque scénario.
- La suite One Piece se joue à quatre workers (task 241, décision de Raulnet du 2026-11-29). Lecture de Fable pour tenir les deux décisions ensemble, confirmée par Raulnet le même jour (« Ok pour la copie par worker ») : les parties de fixture sont chargées **une fois par worker** ; à l'intérieur d'un worker les scénarios se suivent, chacun revenant à son point avant d'agir, et deux workers ne touchent jamais la même partie. Le dépôt ne porte qu'un jeu de fixtures ; c'est la base de test qui en reçoit une copie par worker.
- Le garde « un plateau pré-monté ne sert qu'à un scénario » (E6/4.38.1) n'a plus d'objet sous cette forme et est remplacé par celui de la task 242.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
