# ADR 0549 — Cyberpunk : le filtre « mot-clef » rend les cartes qui le portent ; un effet sur un mot-clef se filtre dans « ce que fait la carte »

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/5.3-les-reponses-de-raulnet-sur-les-filtres.md`

## Contexte

Le filtre « mot-clef » du catalogue Cyberpunk (cyberpunk E2/5.1) rend toute carte dont le texte imprime le terme entre accolades ([ADR 0503](0503-les-mots-clefs-d-une-carte-cyberpunk-se-lisent-dans-son-texte-anglais-le-champ-keywords-de-la-source-est-vide.md)). Neuf cartes citent un mot-clef sans le porter en tête de ligne : 021 Valentino Guerrera (« can attack ready Units with {Blocker} »), 094 Riot Shield (« to use {Go Solo} »), 071 Goro Takemura (« Give a friendly Unit … {Blocker} this turn »)… (question 2 de la 5.1). Fable a proposé deux lectures — A, tout terme imprimé compte ; B, seules les cartes qui portent le mot-clef — et une troisième voie, deux critères.

## Décision

Raulnet, le 2026-12-04 : « Oui le filtre blocker est pour les Cartes contenant le KeyWords blocker. Mais si une une carte à un effect sur le keyword blocker, on devrait avoir un 2eme filtre dasn What the card does ».

## Conséquences

- Le filtre « mot-clef » ne rend que les cartes qui portent le mot-clef.
- Une carte qui a un effet sur un mot-clef (elle le donne, le vise, en change le coût, réagit à son usage) se trouve par le filtre « ce que fait la carte », qui gagne les valeurs correspondantes.
- Lecture de Fable, à confirmer : une valeur par mot-clef concerné (« effet sur Blocker », « effet sur Go Solo », « effet sur Adrenaline »), dérivée du CardAst.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
