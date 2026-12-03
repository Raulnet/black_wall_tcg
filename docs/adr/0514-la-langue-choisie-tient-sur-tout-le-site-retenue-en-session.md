# ADR 0514 — La langue choisie tient sur tout le site, retenue en session

**Date** : 2026-12-03
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.26-le-selecteur-de-langue-du-plateau.md`

## Contexte

La one-piece E6/4.26 s'est arrêtée avant le code : le site n'a aucun mécanisme qui fasse tenir une langue d'une page à l'autre (`framework.default_locale: en`, aucune route à `{_locale}`, aucun écouteur qui lise la session). Le seul choix que le site garde est le jeu courant (`CurrentGame` : `?game=` dans l'url, retenu en session).

## Décision

Raulnet, le 2026-12-03, entre « Tout le site, en session » (`?locale=fr` dans l'url est retenu en session, comme le jeu courant ; un écouteur du Core pose la langue de chaque requête, anglais ou français ; les pages non traduites, Riftbound compris, reçoivent aussi cette langue) et « Le plateau seul, par navigateur » : « Tout le site, en session ».

## Conséquences

- Le Core reçoit un mécanisme générique de langue, sur le modèle de `CurrentGame`, borné aux langues activées ; il ne nomme aucun jeu.
- La règle de la fiche 4.26 « rien sous `src/` hors les deux fichiers du pool » est levée pour ce mécanisme.
- Le journal et les routes d'API suivent la langue de la session sans paramètre de plus.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-03, sans texte antérieur à recopier.
