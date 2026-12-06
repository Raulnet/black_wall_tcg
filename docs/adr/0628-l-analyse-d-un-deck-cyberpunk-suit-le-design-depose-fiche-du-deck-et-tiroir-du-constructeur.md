# ADR 0628 — L'analyse d'un deck Cyberpunk suit le design déposé : fiche du deck et tiroir du constructeur

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E6-design-de-l-analyse/README.md`

## Contexte

L'analyse d'un deck Cyberpunk se lit dans le tiroir de son constructeur (cyberpunk E5) ; Raulnet a demandé qu'elle se trouve aussi dans la vue du deck ([ADR 0622](0622-l-analyse-d-un-deck-se-trouve-aussi-dans-la-vue-du-deck.md)). Il a fait préparer un design, déposé hors dépôt dans `.local/design/cyberpunk/deck/` : `cp-deck-analysis-kit.html` (le gabarit des deux écrans), `deck-analysis-cp.css` (la couche, qui fait foi), `build-cp-deck-kit.py` (le script qui génère le gabarit).

## Décision

Raulnet, le 2026-12-06 : « Dans le repertoire .local/design/cyberpunk/deck, j'ai demander au designer de refaire les panl d'analyse ainsi que son integrationd as la vue deck pour le jeux CyberpunkTCG, j'ai besoin d'un update pour çà ».

## Conséquences

- Les panneaux d'analyse d'un deck Cyberpunk et leur intégration dans la vue du deck sont refaits d'après ce design.
- Lecture de Fable, marquée comme telle : le design montre l'analyse **dans la page** de la fiche (sept familles en blocs, une navigation collante, une colonne de synthèse avec quatre chiffres et des signaux), là où l'[ADR 0624](0624-sur-la-fiche-d-un-deck-l-analyse-s-ouvre-dans-le-meme-panneau-que-dans-le-constructeur.md) disait « le même panneau, ouvert par un bouton » et l'[ADR 0625](0625-la-colonne-de-la-fiche-d-un-deck-dit-seulement-que-l-analyse-existe-et-ou-la-lire.md) « aucun chiffre dans la colonne » ; pour Cyberpunk, le design prime sur ces deux réponses, à confirmer par Raulnet ; ce qu'il en est de One Piece n'est pas dit par cette phrase.
- Le travail s'ouvre en une étape, cyberpunk E6, qui commence par un relevé (0.1) de l'écart entre le design et ce qui est livré.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
