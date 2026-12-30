# ADR 0961 — Les neuf lectures de l'API du livre sont validées ; le livre d'un jeu est un contrat optionnel du Core

**Date** : 2026-12-30
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-30) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/4.2-l-api-du-livre.md`](../tasks/cyberpunk/E17-playbook/4.2-l-api-du-livre.md)

## Contexte

La fiche E17/4.2 a écrit deux routes de lecture du livre : le playbook d'une liste, et un play à travers les listes. Pour les servir, son agent a ajouté un contrat au Core, `PlaybookInterface`, que la fiche ne nommait pas, et posé neuf lectures. Fable a mergé la fiche pendant l'absence de Raulnet, sans que rien soit tranché. Raulnet a gardé les neuf lectures et le contrat à son retour.

## Décision

**Le livre d'un jeu se lit par un contrat optionnel du Core**, `PlaybookInterface`, de la forme des autres contrats optionnels : `PlaybookService` résout le fournisseur par `supports(Game)`, `src/Api/PlaybookController.php` sert les routes. « Ce jeu ne sert pas de livre » (`null`) n'est pas « cette liste n'a pas de playbook » (`PlaybookRefused`). Le Core transporte le contenu sans le lire.

Les neuf lectures sont gardées :

1. Un play se désigne par une empreinte de douze caractères, calculée de ses cartes et de ses liens.
2. Les deux routes demandent un compte.
3. La route d'une liste sert une position à la fois, et l'en-tête seul sans paramètre.
4. Un seul playbook d'une autre bibliothèque arrête la route d'un play pour toutes les listes.
5. Un play écarté pour tous est « écarté » même pour une liste qui n'a pas ses cartes.
6. Une liste est « pesée » dès qu'une seule position l'est.
7. Les listes sans playbook sont nommées à part, sans recevoir de réponse.
8. Une signature que la liste n'a pas affrontée est refusée.
9. Le DRIFT vers la carte de la ligne, liée autrement, est servi tel quel, sans être réuni à la ligne.

## Conséquences

- **L'adresse d'un play ne se lit pas** (lecture 1) : on la trouve dans le playbook d'une liste, ou on la calcule. E18 et tout écran du livre s'y tiennent.
- **Le livre n'est pas public** (lecture 2), à la différence de l'analyse d'un deck et du règlement ; l'ouvrir plus tard ne casse rien.
- **Après un `--deck=` qui change la bibliothèque, la route d'un play refuse jusqu'à la dérivation entière** (lecture 4).
- **Non vérifié à la validation** : les deux routes n'ont jamais été appelées sur la pile de développement, aucun livre n'étant publié ; Fable n'a pas relu le contrôleur du Core et s'appuie sur le rapport de l'agent, qui dit que rien de Cyberpunk n'y est.

## Corps

Raulnet, 2026-12-30 :

> « oui aux neuf lectures et au contrat, écris l'ADR et commit »

## Origine

Rédigé le 2026-12-30 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre. Le contrat a été présenté à part par Fable, hors des neuf lectures. Les conséquences sont une lecture de Fable.
