# ADR 0607 — Le constructeur Cyberpunk reçoit l'aperçu de carte

**Date** : 2026-12-06
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E5-analyse-de-deck/5.7-l-apercu-de-carte-du-constructeur-cyberpunk.md`

## Contexte

Dans le constructeur Cyberpunk, un clic sur une carte du graphe d'interaction, comme sur une ligne du deck, ouvre sa fiche dans un nouvel onglet : le constructeur n'a pas d'aperçu de carte (remontée de la cyberpunk E5/5.4). Fable a demandé à Raulnet s'il voulait un aperçu au clic.

## Décision

Raulnet, le 2026-12-06 : « Garde le SVG, seuil à 6, ajoute l'aperçu de carte ». Cet ADR consigne la troisième des trois réponses : « ajoute l'aperçu de carte ».

## Conséquences

- Le constructeur Cyberpunk reçoit un aperçu de carte au clic.
- Lecture de Fable, marquée comme telle : l'aperçu s'ouvre depuis une carte du graphe d'interaction et depuis les autres cartes du constructeur (catalogue, lignes du deck, cartes liées du tiroir d'analyse), par la modale d'aperçu commune de la plateforme (`card-modal.js`) ; la fiche reste atteignable depuis l'aperçu.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*
