# ADR 0814 — Le moteur Rust est validé par quatre critères cumulés

**Date** : 2026-12-14
**Statut** : acceptée ; précisée par l'[ADR 0898](0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md) — 81 parties, le nombre de graines et ce qui remplace la référence
**Décideur** : Raulnet (question posée le 2026-12-14, une par une) — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/ROADMAP.md`

## Contexte

Les ADR 0709 et 0725 fixent le langage (Rust), l'ordre (après le plateau) et le découpage (action par action) du moteur natif de Cyberpunk, et renvoient plusieurs points au cadrage. Raulnet a demandé les questions ouvertes ; six lui ont été posées, celle-ci est la troisième.

## Décision

« Tout validé » (ADR 0709) veut dire les quatre à la fois : les 64 parties de référence à l'octet ; des parties en plus sur d'autres graines, à l'octet ; les scénarios des tests du moteur rejoués contre le Rust ; le plateau joué sur le Rust.

## Conséquences

- Le moteur PHP n'est supprimé qu'une fois les quatre tenus.
- Le nombre de graines en plus est fixé au cadrage de l'étape de comparaison.

## Corps

La question posée par Fable :

> « Rust, question 3 sur 6 — que veut dire « tout validé », le critère qui autorise à supprimer le moteur PHP ? Le moteur PHP écrit pour chaque partie une trace (chaque fait, chaque état), et 64 parties sont suivies comme référence, rejouées à l'octet. Plusieurs critères peuvent se cumuler. »

Les réponses proposées : « Les 64 parties à l'octet », « Des graines en plus, à l'octet », « Les tests du moteur rejoués », « Le plateau joué sur le Rust » (plusieurs possibles).

La réponse de Raulnet :

> « Les tests du moteur rejoués, Les 64 parties à l'octet, "Des graines en plus, à l'octet", Le plateau joué sur le Rust »

## Origine

Conversation du 2026-12-14, sans texte antérieur à recopier.
