# ADR 0669 — Le snapshot 0 d'une partie Cyberpunk a ses pièces déjà posées

**Date** : 2026-12-08
**Statut** : acceptée
**Décideur** : Raulnet (question de cadrage du 2026-12-08, réponse « *Pièces déjà posées* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md` (fiches 2.3 et 4.1) ; l'écart est nommé par la fiche `2.2` de la même étape

## Contexte

Le cadrage de E8 voulait un état de départ « dés hors du Fixer, Legends non posées », pour que l'écran montre chaque
pas de la mise en place. L'état livré n'a aucune zone hors du tapis : ses invariants tiennent six dés par siège dans
les deux zones de dés, et la task 2.2 a écrit l'état d'origine que ces invariants acceptent.

## Décision

Le snapshot 0 est l'état d'origine tel que la 2.2 le construit : les six dés au Fixer, les trois Legends dans leur
zone, face cachée, le deck en place, **rien de mélangé**, aucune main.

## Conséquences

- **Poser les dés (`7.8`) et poser les Legends (`7.7.3`) ne sont pas des pas du moteur** : le plateau peut les animer
  à l'ouverture d'une partie, sans état qui les sépare.
- **Les pas imposés de la mise en place sont** le tirage du joueur qui choisit, les mélanges, l'engagement des deux
  Legends du premier joueur, la pioche de la main de départ, et le mélange d'un mulligan.
- **Le contrat d'état reste 1.0** : aucune zone ni valeur n'est ajoutée.

## Corps

Voir la fiche E8/2.2, écart n°3.

## Origine

Réponse de Raulnet du 2026-12-08, sans texte antérieur à recopier.
