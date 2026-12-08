# ADR 0667 — Une carte vendue reste face visible jusqu'à la fin du tour de son joueur

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (« *1 un des au fixer affiche sa valeur max 4,6,8,10,12,20, Oui le fixer ne tient que les dès de sont joueur, Oui pour la trash et la pile, 4: lorsque la carte est vendu elle affiche çà face pour que le joueur se souvienne qu'il à vendu une carte ce tour si et à la fin de sont tour la carte se retourne, Oui la trash et la pile sont face visible* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/1.1-le-vocabulaire-et-l-etat.md` (ses cinq doutes de règle)

## Contexte

La task E8/1.1 a laissé la face d'une carte de l'Eddies area sans contrainte, deux règles ne disant pas la même
chose : toute carte de la zone est un Eddie (`5.8.1.1`), mais c'est chaque carte **face cachée** qui en vaut un
(`5.8.1.2`). Le règlement fait entrer une carte vendue face cachée (`11.12.1.1`) après l'avoir révélée (`5.8.2.2`).

## Décision

Quand une carte est vendue, elle montre sa face dans l'Eddies area, pour que le joueur se souvienne qu'il a vendu une
carte ce tour ; à la fin de son tour, elle se retourne.

## Conséquences

- **L'état garde la face d'une carte de l'Eddies area libre**, comme la 1.1 l'a écrit : face visible le tour de sa
  vente, face cachée ensuite. Rien ne change au palier A, qui ne vend aucune carte.
- **Le palier B écrit le geste** : la vente pose la carte face visible, et la fin du tour de son joueur la retourne.
- **L'écart au règlement est nommé** : `11.12.1.1` dit « *face-down* ». La décision de Raulnet fait foi pour ce
  moteur ; la FAQ du dépôt n'en dit rien.
- **Deux questions restent à lui poser au cadrage du palier B**, sans réponse ici : une carte vendue ce tour, encore
  face visible, se dépense-t-elle comme un Eddie le tour même (`5.8.1.1` contre `5.8.1.2`) ; et une carte mise en
  Eddies **par un effet** (`11.12.2.1`) suit-elle le même geste ou entre-t-elle face cachée.

## Corps

Voir la fiche de la task, doute n°4.

## Origine

Réponse de Raulnet du 2026-12-08, en conversation, sans texte antérieur à recopier.
