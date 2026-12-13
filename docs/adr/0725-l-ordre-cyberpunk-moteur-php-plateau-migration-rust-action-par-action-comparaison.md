# ADR 0725 — L'ordre Cyberpunk : moteur PHP, plateau, migration Rust action par action, comparaison

**Date** : 2026-12-13
**Statut** : acceptée
**Décideur** : Raulnet (conversation du 2026-12-13) — rédigé par Fable
**Task** : aucune — ordonne les étapes E8, E9 et la migration de l'ADR 0709

## Contexte

L'ADR 0709 pose la migration du moteur en Rust, jeu par jeu. Restaient l'ordre des chantiers de Cyberpunk et le grain de leur découpage.

## Décision

Seul Cyberpunk est travaillé pour le moment. L'ordre est : finir le moteur PHP ; puis le plateau, découpé en une task par action, chacune avec son contexte et son snapshot de test ; puis la migration du moteur de PHP vers Rust, découpée action par action pour le suivi et les tests ; puis la comparaison du moteur PHP et du moteur Rust, qui valide ou non le Rust.

## Conséquences

- **One Piece et Riftbound sont en pause** jusqu'à nouvel ordre ; leur migration vient après celle de Cyberpunk (ADR 0709).
- **Une fiche du plateau porte une action** et nomme le point de fixture d'où son test part ; une fiche qui en groupe plusieurs se redécoupe.
- **Une fiche de la migration porte une action du moteur**, avec le test de parité de cette action contre le PHP : l'avancement se lit action par action.
- **La comparaison finale est une étape à part entière**, dont l'issue peut être un refus : le Rust n'est pas validé d'avance, et le PHP n'est supprimé qu'après (ADR 0700, 0709).
- **Le plateau a commencé pendant la fin du moteur**, à la demande de Raulnet le même jour, sur ce que le moteur a déjà livré : l'ordre est une priorité, il n'interdit pas ce recouvrement.
- **L'IA (E10) n'est pas dans cette suite** ; sa place se décide à part.

## Corps

Raulnet, 2026-12-13 :

> « Pour le moment que cyberpunk, Donc en premier finir le moteur PHP, ensuite le boardGame avec le bon decoupage une task par action avec sont context/snapshot de test, ensuite migration du moteur de PHP > Rust avec un decoupage action par action pour le suivis et les test, ensuite on compare PHP engine Vs Rust engine et on valide ou non le rust »

## Origine

Conversation du 2026-12-13, sans texte antérieur à recopier.
