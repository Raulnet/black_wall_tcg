# ADR 0943 — Les dix-neuf lectures du relevé des liens réels sont validées

**Date** : 2026-12-29
**Statut** : acceptée ; précise l'[ADR 0936](0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md), après les [ADR 0939](0939-une-carte-jouee-pendant-le-tour-adverse-est-un-play-et-peut-commencer-une-chaine.md) et [0941](0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md)
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md`](../tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md)

## Contexte

La fiche E17/2.8 a écrit en Rust le relevé des liens réels et le compte des chaînes. Son agent a posé treize lectures. Raulnet en a refusé une moitié (une carte jouée pendant le tour adverse ne liait rien, ADR 0939) et a fait d'une autre une nouvelle catégorie de play (le blocage est un counter, ADR 0941). La fiche a été reprise avant son merge, et la reprise a ajouté six lectures.

## Décision

Les dix-neuf lectures sont gardées, dans leur dernier texte :

1. Une instruction qui échoue ne lie rien.
2. Un Gear déjà en jeu qu'un effet déplace ne fait pas de lien `equipped`.
3. Une Unit qu'un effet autorise à agir est `targeted`.
4. Un vol, un jet ou un combat causé par un effet, et un effet qui en remplace un autre, ne font pas de lien `triggered`.
5. Un effet différé agit au nom de la carte qui l'a créé, sans être un déclenchement.
6. Une carte rejouée est un nouveau play.
7. Un lien fait pendant le tour adverse, et une carte qui y est jouée, comptent pour le tour suivant du siège ; le lien est à l'heure si l'une de ses deux cartes y est jouée.
8. Le même fait répété entre les deux mêmes plays ne fait qu'un lien ; à cartes égales, les lignes se rangent lien par lien.
9. `TRACE=1` montre les liens même sans `combos`, les trop tardifs marqués `late`.
10. Les combos déjà dans l'index y restent, marquées `combo`, et ne s'additionnent jamais aux chaînes.
11. Une campagne stockée qui demandait `outside` se lit mais ne se rejoue plus.
12. Une étude de la recherche reprise après la fiche écrit « non comptée » devant ses anciennes campagnes.
13. Le contenu HTTP monte en version majeure.
14. Une chaîne commencée pendant le tour adverse part du relevé de fin du propre tour d'avant.
15. Les quatre mesures restent celles des propres tours.
16. Une carte jouée pendant le tour adverse où la partie finit n'est d'aucune chaîne.
17. Une Legend jouée avec les Gears qu'elle porte est liée à chacun.
18. Un blocage n'est pas un maillon de chaîne : c'est un counter, que cette fiche ne relève pas.
19. Le même Gear posé sur une Unit déjà en jeu fait seulement le début de la chaîne où il est posé sur une Legend qui part ensuite en Go Solo.

## Conséquences

- **Le rangement d'un play du tour adverse au propre tour suivant**, que l'ADR 0939 donnait comme une lecture de Fable, est confirmé (lecture 7).
- **La fiche 2.1 reprend les issues d'un début sur ces chaînes** : elle ne lit que `definition = chain` (lecture 10), cherche ses débuts lien par lien (lecture 8), recopie du relevé qu'un play a été fait pendant le tour adverse pour situer un DRIFT à ce moment (ADR 0939), et lit le premier cas de la lecture 19 comme un début interrompu tant que le counter n'est pas relevé.
- **Le counter reste à cadrer avant la fiche 2.2** (lecture 18, ADR 0941).
- **Les campagnes stockées avant la fiche** restent lisibles et ne se comparent pas à une campagne au format `3.0` (lectures 10 à 12).
- **Un PHP et un moteur de deux versions se refusent** (lecture 13) : le moteur, la migration et le worker se mettent à jour ensemble.

## Corps

Raulnet, 2026-12-29, aux dix-neuf lectures présentées après la reprise :

> « oui commit, oui aux dix-neuf lectures, merge la 2.8 »

## Origine

Rédigé le 2026-12-29 depuis la conversation ; les lectures sont celles de la section « Livrée » de la fiche, où chacune porte ce qu'elle fait perdre.
