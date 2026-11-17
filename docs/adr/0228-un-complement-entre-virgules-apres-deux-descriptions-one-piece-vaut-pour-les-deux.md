# ADR 0228 — Un complément entre virgules après deux descriptions One Piece vaut pour les deux

**Date** : 2026-11-21
**Statut** : acceptée
**Décideur** : Raulnet (« *Oui A, les 8000 valent pour les deux* ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E4-compilateur/5.1.5-la-montee-1-8.md`

## Contexte

`OP16-001` imprime « [Activate: Main] [Once Per Turn] Up to 1 of your [Monkey.D.Luffy] Characters or up to 1 of your
Characters with a type including "Whitebeard Pirates", with 8000 power or more, gains [Rush] during this turn. ». Le
compilateur lit les deux descriptions comme une seule cible à deux filtres
([fiche 5.1.4](../tasks/one-piece/E4-compilateur/5.1.4-les-quatre-dernieres-cartes-des-decks.md)) et s'arrêtait à la
virgule : la portée de « , with 8000 power or more, » n'était pas dite.

## Décision

Le complément entre virgules vaut pour **les deux** descriptions : un [Monkey.D.Luffy] comme un Personnage
« Whitebeard Pirates » doit avoir 8000 de puissance ou plus.

## Conséquences

- Un complément placé entre virgules après une alternative de descriptions se porte sur chaque branche.
- Un complément accolé sans virgule à une description (« with a type including … ») ne vaut que pour elle.
