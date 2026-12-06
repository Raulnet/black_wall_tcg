# ADR 0602 — Le compilateur Cyberpunk apprend les formes non lues : aucune carte ne reste incomplète

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E2-compilateur/2.8-le-compilateur-apprend-les-renvois.md`

## Contexte

Le [relevé de l'arbre d'interaction](../tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md) a dû forcer à la main l'allégeance de trois cartes (*Take Control*, *Johnny Silverhand: Never Stop Fighting*, *Valentino Guerrera*) et la portée d'*Adam Smasher*, que le CardAst ne dit pas ; la task E5/2.8 nomme un Gig désigné par renvoi que le CardAst ne résout pas. Fable a interdit aux agents de régler ces cartes en dur et a annoncé qu'il les rapporterait à Raulnet « pour décider si le compilateur doit les apprendre ».

## Décision

Raulnet, le 2026-12-06 : « Le compilateur doit les apprendre aucune carte ne doit rester imcomplete ».

## Conséquences

- Le compilateur du texte de Cyberpunk apprend les formes que l'analyse et le graphe d'interaction listent comme non lues ; aucune ne se règle par une liste de cartes en dur.
- Aucune carte ne reste avec un CardAst incomplet.
- Lecture de Fable, marquée comme telle : « incomplète » couvre le statut du CardAst et les nœuds lus à moitié (un renvoi non résolu, une allégeance absente, un quantificateur tronqué) ; les trois cartes sans texte imprimé (statut `empty`) ne sont pas incomplètes, elles n'ont rien à compiler.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
