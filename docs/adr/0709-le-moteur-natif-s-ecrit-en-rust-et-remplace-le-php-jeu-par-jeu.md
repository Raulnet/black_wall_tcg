# ADR 0709 — Le moteur natif s'écrit en Rust et remplace le PHP, jeu par jeu

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-13, sur la comparaison des langages rendue par Fable) — rédigé par Fable
**Task** : aucune — amende l'ADR 0700

## Contexte

L'ADR 0700 retient le C++ pour la vitesse des simulations et garde le moteur PHP comme référence tant que le C++ n'a pas tout confirmé. Fable a recommandé Rust : le code sera écrit par des agents, et son compilateur refuse les erreurs de mémoire et les comportements indéfinis qui menacent une parité à l'octet. Restait à dire combien de temps les deux moteurs cohabitent.

## Décision

Le moteur natif s'écrit en Rust et non en C++. Le moteur PHP ne reste que le temps de valider la migration ; une fois tout validé, il est supprimé pour Cyberpunk, puis la migration se fait pour One Piece, puis pour Riftbound.

## Conséquences

- **L'ADR 0700 est amendé sur le langage** ; son ordre tient : E8 se ferme d'abord, le PHP fait foi pendant la validation.
- **Deux moteurs ne cohabitent pas durablement** : la parité est un outil de migration, pas un régime permanent.
- **Supprimer le moteur PHP d'un jeu suppose que tout ce qui le lit passe au Rust** : les simulations, mais aussi les parties jouées à l'écran, dont le service de session importe aujourd'hui le moteur PHP.
- **Chaque jeu garde son moteur à lui** (ADR 0064) : trois migrations, dans l'ordre Cyberpunk, One Piece, Riftbound, sans moteur commun.
- **Le squelette C++ `native/` n'est pas la base du portage** ; son retrait se décide au cadrage.
- **« Tout validé » doit recevoir des critères mesurables** au cadrage de l'étape, avant toute suppression.
- **Raulnet ne connaît pas Rust** : le cadrage porte une explication de sa mise en œuvre (projet, compilation, tests, intégration au conteneur).

## Corps

Raulnet, 2026-12-13 :

> « Important, je ne veux garder le C++/Rust en même temps que le PHP, On garde le PHP au début pour valider la migration  PHP > C++, une fois que tout est valider on pourras supprimer le PHP pour Cyberpunk, puis migration pour Onepiece, puis migration pour Riftbound, Ok pour le RUST mais je ne connais pas ce langage, j'aurais besoin d'explication sur sont implementation > compilation, etc... »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
