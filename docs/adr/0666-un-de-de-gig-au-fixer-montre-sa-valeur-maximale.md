# ADR 0666 — Un dé de Gig au Fixer montre sa valeur maximale

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (« *1 un des au fixer affiche sa valeur max 4,6,8,10,12,20, Oui le fixer ne tient que les dès de sont joueur, Oui pour la trash et la pile, 4: lorsque la carte est vendu elle affiche çà face pour que le joueur se souvienne qu'il à vendu une carte ce tour si et à la fin de sont tour la carte se retourne, Oui la trash et la pile sont face visible* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/1.1-le-vocabulaire-et-l-etat.md` (ses cinq doutes de règle) ; appliquée par la fiche `1.1.1` de la même étape

## Contexte

La task E8/1.1 a écrit qu'un dé du fixer area n'a pas de valeur (`null`) : il n'a pas été lancé (`5.10.1`, `8.6.5`) et
aucun effet ne le lit (`5.10.4`). L'autre lecture était qu'un dé montre toujours une face (`6.3`).

## Décision

Un dé au Fixer montre sa valeur maximale : 4, 6, 8, 10, 12 ou 20 selon sa forme.

## Conséquences

- **L'état porte cette valeur** : un dé n'a plus jamais de valeur nulle, et un dé au Fixer dont la valeur n'est pas
  son maximum est une violation d'invariant.
- **Il ne devient pas un Gig pour autant** : il n'est pas contrôlé, ne compte pas au Street Cred (`5.10.3`) et aucun
  effet ne le lit sans nommer le Fixer (`5.10.4`). Sa valeur de Fixer est remplacée par son jet quand il entre en jeu
  (`8.6.5.2`).
- **Le contrat d'état 1.0 (fiche 1.3) s'écrit avec cette forme** ; la fiche `1.1.1` corrige l'état avant elle.

## Corps

Voir la fiche de la task, doute n°1.

## Origine

Réponse de Raulnet du 2026-12-08, en conversation, sans texte antérieur à recopier.
