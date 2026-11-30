# ADR 0491 — Trois réponses de Raulnet sur les remplacements à l'écran : le demi-trajet animé par le plateau, le verdict « Protégé », le dégât remplacé (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.21` de `docs/tasks/one-piece/E6-plateau/`

## Contexte

La E6/4.21 joue à l'écran un fait remplacé (la carte part, s'arrête à mi-chemin et revient, puis le remplacement se joue) et une protection qui joue. Sa livraison a enregistré trois questions, le code portant l'option A de chacune.

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Le demi-trajet.** A — `Element.animate` dans `board-replace-anim.js`, la durée du kit ; B — une primitive « interrompue » demandée au designer dans l'épreuve, puis reprise. Réponse : « A ».
2. **Le verdict du choc d'une cible protégée.** A — « Protected » / « Protégé » (`clash.protected`) ; B — « Hit » inchangé, le bouclier seul disant la protection. Réponse : « A ».
3. **Le premier trajet d'un dégât remplacé.** A — le dessus de la Vie du Leader ciblé part vers la main et revient ; B — aucun premier trajet pour un dégât. Réponse : « A ».

## Conséquences

- Le code livré par la E6/4.21 tient sur les trois points ; aucune task n'en découle.
- Le demi-trajet est la seule animation du plateau qui ne vienne pas de l'épreuve ; il se remplace le jour où l'épreuve fournit une primitive « interrompue ».

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
