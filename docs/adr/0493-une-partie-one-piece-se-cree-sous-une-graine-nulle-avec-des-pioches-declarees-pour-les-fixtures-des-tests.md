# ADR 0493 — Une partie One Piece se crée sous une graine nulle, avec des pioches déclarées, pour les fixtures des tests

**Date** : 2026-12-02
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/5.4-une-partie-sous-une-graine-nulle-les-tirages-et-les-reponses-declares.md`

## Contexte

L'ADR 0492 fait partir chaque scénario e2e d'un snapshot enregistré en fixture, créé par une partie réelle. Pour atteindre une position voulue, les scénarios d'aujourd'hui cherchent une graine dont la partie y passe, sous une politique de CPU qui tire au hasard : la position tient à la graine et à la politique, et se perd quand l'une ou l'autre change. Riftbound a déjà l'outil qui évite cette recherche : sous une graine `null`, la source de pioche et le profil d'un siège sont entièrement déclarés (`DeclaredInputs`, ADR 0166, réservé à l'environnement `test`). One Piece ne l'a pas : son moteur ne prend qu'une graine entière (`DraftRules::origin()`, `OnePieceSessionSetup::start()`).

## Décision

Raulnet, le 2026-12-02, après le cadrage de la task 242 : « Normalement tu devrais pouvoir créer une partie avec une graine null ou 0 pour pouvoir créer des partie avec des pioches sur mesure pour tes test ».

## Conséquences

- Une partie One Piece peut se créer sous une graine nulle : ses tirages ne viennent plus du hasard d'une graine mais d'une déclaration — l'ordre des decks, donc les mains et les pioches, et tout autre tirage que le moteur fait.
- C'est le moyen de créer les fixtures de l'ADR 0492 : la partie qui produit un snapshot est écrite pour atteindre la position voulue, pas cherchée parmi des graines.
- Une task du moteur One Piece l'écrit, par ses propres classes : rien n'est emprunté à l'outillage de Riftbound (ADR 0064), seul le principe est le même.
- Lecture de Fable, à confirmer : comme pour Riftbound, une partie déclarée n'est pas atteignable en jeu réel — aucune route de session ne la crée hors des tests et de l'outil qui enregistre les fixtures ; et les réponses des deux sièges, celui du CPU compris, se déclarent aussi, sans quoi la position dépendrait encore de la politique du CPU.
- La task 242 dépend de cette task.

## Corps

*(décision dite en conversation : la citation de la section « Décision » est le corps.)*

## Origine

Rédigé directement le 2026-12-02, sans texte antérieur à recopier.
