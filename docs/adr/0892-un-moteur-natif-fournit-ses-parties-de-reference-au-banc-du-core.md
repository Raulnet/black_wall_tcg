# ADR 0892 — Un moteur natif fournit ses parties de référence au banc du core

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : la fiche cyberpunk E13/1.1 (cadrée par Fable le 2026-12-23) pour le banc dans `native/core` et l'apport par le trait ; sa forme par l'agent qui l'a livrée, soumise à la review
**Task** : `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.1-le-banc-de-vitesse-du-core.md`

## Contexte

L'ADR 0891 fait de la migration Rust de Cyberpunk la référence des autres jeux et veut le banc de vitesse dans `native/core`, sans nom de jeu. Le trait `GameEngine` ne connaissait que des requêtes HTTP : le core n'avait aucun moyen de faire jouer une partie entière à un moteur sans son enveloppe, son JSON et son empreinte.

## Décision

Le trait `GameEngine` reçoit une méthode optionnelle, `reference_games()`, par laquelle un moteur rend ses parties de référence, prêtes à jouer et connaissant leur attendu ; le core tient le chronomètre, la boucle, le contrôle et le rapport.

## Conséquences

- **Un moteur existant n'a rien à écrire** : l'implémentation par défaut rend `None`, « ce moteur n'a pas de partie de référence », distinct de `Some(Err(…))`, « il en a qui ne se lisent pas ». Aucune route n'appelle la méthode ; le contrat HTTP ne change pas de version.
- **Ce qu'un second moteur fournit** : une liste de `ReferenceGame`, chacune avec un nom et `play()`. Il est alors mesuré par `make engine-bench GAME={slug}`, sans une ligne de plus au core ni au `Makefile`.
- **`play()` est le temps publié** : la partie entière, de son origine à son résultat, sans rien écrire ni hacher. Lire les listes et bâtir l'origine se font avant, dans `reference_games()`.
- **`play()` rend un verdict, pas un état** : une fonction que le core appelle hors du chronomètre, et qui dit si la partie a fini comme attendu. Le core ne connaît pas le type de l'état d'un jeu, et la comparaison ne coûte rien à la mesure.
- **Un temps ne se publie que des bonnes parties** : une seule qui finit autrement arrête le banc, sans rapport.
- **Le moteur reçoit le dossier `src/Plugin`** et y lit ses parties là où son jeu les range : la cible `make` monte ce dossier en lecture et ne nomme aucun jeu.
- **L'enregistrement des moteurs passe de `native/service/src/main.rs` à `native/service/src/lib.rs`** : le service `engine` et l'exécutable `bench` partagent le même registre.

## Corps

Trois autres formes ont été écartées.

- **Passer par `handle()` et la route `play`** : aucun apport à écrire pour le moteur, mais le temps rendu compterait la requête décodée, l'empreinte et la réponse écrite. C'est la mesure que le service annonce déjà (`Server-Timing`), pas celle du moteur seul.
- **Un second trait, `BenchedEngine`** : le registre ne connaît que des `GameEngine` ; il en faudrait un second, ou une conversion que chaque moteur écrirait.
- **Un état d'arrivée rendu au core, qui le comparerait** : le core devrait en fixer la forme. Un texte coûterait une sérialisation dans le temps mesuré ; un type générique rendrait le trait inutilisable par le registre, qui ne garde que des objets.

## Origine

Rédigé pour la fiche E13/1.1, sans texte antérieur à recopier.
