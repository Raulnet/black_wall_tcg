# ADR 0889 — Le moteur natif annonce ses durées à côté de sa réponse

**Date** : 2026-12-23
**Statut** : acceptée
**Décideur** : la fiche cyberpunk E11/4.4 (cadrée par Fable le 2026-12-14) pour les deux nombres demandés ; leur transport par l'agent qui l'a livrée, soumis à la review
**Task** : `docs/tasks/cyberpunk/E11-moteur-rust/4.4-la-vitesse-mesuree.md`

## Contexte

La vitesse du moteur Rust se publie en deux temps distincts, celui du service seul et celui vu de PHP. Le PHP ne peut mesurer que le second ; le contrat HTTP ne rendait aucune durée, et ses corps se comparent à l'octet.

## Décision

Chaque réponse du service porte l'en-tête HTTP standard `Server-Timing` : `service`, tout le travail du service, et `engine`, ce que le moteur du jeu a chronométré de son propre travail quand il se mesure. Le corps ne change pas.

## Conséquences

- **Aucun octet d'un corps ne bouge** : le registre de parité et les vecteurs restent ceux d'avant, et deux requêtes identiques gardent deux corps identiques.
- **Les versions `contract` et `content` restent `1.0`** : elles disent ce qu'une requête peut demander et ce qu'un corps porte. Un appelant qui a besoin d'une durée constate son absence et le dit ; il ne la remplace par rien.
- **Un moteur se mesure s'il le veut** : `Outcome::Measured` porte sa durée, `Outcome::Answered` n'en porte pas. Ce que la durée compte est écrit dans le document du jeu.
- **Le Core PHP transporte ces durées sans les lire** : `NativeGameAnswer::$timings`, par nom, vide quand le moteur n'en annonce aucune.
- Une mesure de vitesse ne demande ni route, ni option de requête de plus.

## Corps

Trois autres transports ont été écartés.

- **Un champ dans `result`** : le `result` de `play` cesserait d'être déterministe, et le harnais comparerait un nombre qui change à chaque appel.
- **Un champ dans l'enveloppe** : la dernière clef dit laquelle des quatre formes est rendue, et le préfixe d'un `200` est retiré à l'octet par le harnais ; les deux bougeraient.
- **Une cinquième route, ou une option de `play` qui saute l'empreinte** : la partie chronométrée ne serait plus celle dont l'empreinte est vérifiée. Ici, la même requête rend la durée et la preuve que la bonne partie a été jouée.

La durée du moteur est distincte de celle du service parce que `play` écrit chaque état en JSON et le hache pour son empreinte, ce que la mesure de vitesse du PHP (`EngineSpeed`) ne fait pas : comparer le service au moteur PHP compterait ce travail d'un seul côté.

## Origine

Rédigé pour la fiche E11/4.4, sans texte antérieur à recopier.
