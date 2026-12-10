# ADR 0697 — Le palier C Cyberpunk exécute tout le corpus, Set par Set

**Date** : 2026-12-10
**Statut** : acceptée
**Décideur** : Raulnet (cadrage du palier C de cyberpunk E8, 2026-12-10, question « *quel périmètre de cartes vise-t-il ?* », réponse « *Tout le corpus, Set par Set* ») — rédigé par Fable
**Task** : `docs/tasks/cyberpunk/E8-moteur/README.md` (cadrage du palier C)

## Contexte

Le texte anglais des 154 cartes est compilé en entier (230 lignes, aucune non lue). Les huit listes importées n'en jouent qu'une partie. Le Set « Welcome to Night City — Retail » porte 140 des 154 cartes (ADR 0534).

## Décision

Le palier C exécute les effets de tout le corpus, par noyau de règle et non par carte, en commençant par le Set « Welcome to Night City — Retail », puis les quatorze autres cartes, sans en écarter une.

## Conséquences

- **La couverture du moteur se publie par Set à chaque livraison**, carte par carte, dans un registre suivi.
- **Le palier se ferme** quand le backlog des mécaniques est vide ou ne porte que des refus nommés.
- **Un effet que le moteur n'exécute pas encore reste sauté et compté** (ADR 0692) : la carte se joue toujours.

## Corps

Voir le README de l'étape E8, « ⚖️ à trancher au cadrage de l'étape », palier C.

## Origine

Réponse de Raulnet du 2026-12-10, sans texte antérieur à recopier.
