# ADR 0564 — Le constructeur de deck a une base commune au Core, et des vues, assets, contrôleurs et services dédiés par jeu

**Date** : 2026-12-05
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E4-construction-de-deck/5.2-l-ecran-du-constructeur-cyberpunk.md`

## Contexte

L'[ADR 0563](0563-le-constructeur-de-deck-cyberpunk-l-ecran-tout-de-suite-standard-sideboard-la-carte-seule-le-constructeur-commun.md) retenait « le constructeur commun ». Le relevé de la task cyberpunk E4/0.1 a montré que ce constructeur est celui de Riftbound, le jeu écrit en dur, et a mesuré trois chemins : A, un contrat d'API du constructeur au Core dont Riftbound devient le premier fournisseur ; B, un gabarit, une API et un module propres à Cyberpunk derrière `DeckBuilderInterface` ; C, un serveur propre à Cyberpunk, la coque et le JavaScript du constructeur de Riftbound rendus neutres. La question posée à Raulnet était le chemin de l'écran.

## Décision

Raulnet, le 2026-12-05 : « pour les DeckBuilder, On doit avoir une base commune, mais chaque Jeux est différent, Exemple Cyberpunk à 3 legends, One Pieace un Leader, Riftbound Leader + choosen, Il faut une basse commune, mais on auras besoin de vue/asset et controller service Dédier. Core/interface etc... »

## Conséquences

- Le constructeur de deck d'un jeu a ses vues, ses assets, ses contrôleurs et ses services à lui.
- Ce qui est commun aux jeux vit au Core, sous forme d'interfaces.
- Lecture de Fable, marquée comme telle : pour Cyberpunk, c'est le chemin B du relevé — `CyberpunkDeckBuilder implements DeckBuilderInterface`, son gabarit, son API, son module JavaScript — la base commune étant les contrats du Core qui existent (`DeckBuilderInterface`, `DeckLegalityInterface`, `CardCatalogInterface`) et les modules de navigateur qui ne nomment aucun jeu. Le constructeur de Riftbound n'est pas touché par l'étape.
- Lecture de Fable : la décision ne dit pas si Riftbound doit passer derrière le contrat, ni si un contrat d'API du constructeur doit entrer au Core dès maintenant ; l'étape ne fait ni l'un ni l'autre.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-05, sans texte antérieur à recopier.
