# ADR 0196 — Le palier B de E2 One Piece est ouvert : un constructeur de deck propre au jeu

**Date** : 2026-11-15
**Statut** : acceptée
**Décideur** : Raulnet (« *j'ai rajouté dans .local/design/onepiece pour la vue du deck building* » — le dépôt de `getdesign-onepiece-deckbuilder.md`, `deck-build-op.css` et `op-deck-build.html`, dont l'en-tête dit « une nouvelle vue pour la création / validation d'un deck One Piece ») — rédigé par Fable, qui tranche les hypothèses ouvertes de la spécification sur sa recommandation
**Task** : `docs/tasks/one-piece/E2-construction-de-deck/README.md` (onze fiches cadrées le même jour)

## Contexte

L'[ADR 0193](0193-e2-one-piece-s-ouvre-sur-le-palier-a-importer-un-deck-et-le-dire-legal.md) ouvrait le palier A seul
et renvoyait le palier B à une décision. `CADRAGE.md` le décrivait comme la généralisation du constructeur de
Riftbound — contrôleurs, gabarit et cinq fichiers JS rendus communs, Riftbound réécrit. Le palier A est livré ;
Raulnet dépose la spécification de design de l'écran, qui laisse sept hypothèses ouvertes (son §8).

## Décision

Le palier B est ouvert. One Piece reçoit **son propre constructeur** — un gabarit, un module JS et une API à lui —
derrière un contrat optionnel du Core qui dit quel écran construit un deck d'un jeu ; **le constructeur de Riftbound
n'est pas modifié**, il reste le chemin par défaut. Les deux écrans partagent le thème Neon Rift, pas leur code
([ADR 0064](0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

Les hypothèses de la spécification :

1. **Copies illimitées** : la limite d'un numéro vient de la liste suivie, et le contrôle des quatre exemplaires la
   lit. Seule cette levée s'applique ; les autres entrées de la liste restent signalées et non appliquées. La carte
   reste « à vérifier à la main ».
2. **Le maximum par carte** est servi par le serveur dans le catalogue et dans l'état du deck.
3. **Une vignette par numéro**, illustrée par l'impression de base ; une carte sans impression de base n'est pas
   proposée.
4. **Le tiroir « Deck status »** ne contient que la légalité tant que E3 n'existe pas.
5. **Sous 1200 px** : onglets Catalogue / Deck.
6. **Les six teintes** sont les alias de tokens de la feuille déposée.
7. **Préfixes** : `.rb-*` et `.rb-op-*`, jamais `.op-*`.

## Conséquences

- Le recensement de `CADRAGE.md` (quinze lignes de code commun qui supposent Riftbound) n'est pas traité : ces lignes
  restent, et ne servent que Riftbound.
- La fiche 3.1 change sur un point : `copiesByNumber` n'échoue plus sur une carte inscrite `allows`.
- Les cartes sans impression de base dans la liste française (⚖️ E1-10) ne se posent pas dans un deck.
- E2 se ferme quand ce palier est livré et vérifié.

## Origine

`.local/design/onepiece/getdesign-onepiece-deckbuilder.md`, déposé le 2026-11-15.
