# ADR 0536 — Cyberpunk : Search regarde le dessus du deck, Trash X révèle X cartes du deck et les pose au trash

**Date** : 2026-12-04
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md`

## Contexte

039 River Ward — Detective on the Hunt imprime « When a friendly equipped Unit is defeated, search the top 2 cards of your deck and trash 1. » ; le compilateur ne lit pas cette ligne (question q1 de la cyberpunk E2/2.1). Le règlement définit « Search » (11.17.1, 11.17.2 : regarder, puis remettre dans le même ordre si la carte ne dit pas où ranger) et « Trash X » (11.10.2.1 : révéler la carte du dessus du deck et la mettre au trash, X fois). Fable a proposé deux lectures pour cette carte : A, la carte du dessus part au trash sans choix ; B, le joueur choisit laquelle des deux cartes regardées va au trash, l'autre reste dessus.

## Décision

Raulnet, le 2026-12-04 : « Search, c'est comme vision pour riftbound, tu regarde les carte au dessus de ton deck, ensuite tu peux avoir une option 'Trash', bottom deck, sinon tu les repose au dessus dasn l'ordre ou tu les à piocher. Trash est comme Burn dans Riftbound, Trash X === reveal X carte de ton deck et pause les dans la trash ».

## Conséquences

- `search` : le joueur regarde les cartes du dessus de son deck ; la carte peut ensuite offrir une option (les mettre au trash, sous le deck…) ; sinon elles retournent sur le dessus dans le même ordre.
- `trash X` employé seul : révéler X cartes du dessus du deck et les poser au trash.
- L'application à River Ward (le « trash 1 » qui suit un « search ») reste à confirmer par Raulnet.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-04, sans texte antérieur à recopier.
