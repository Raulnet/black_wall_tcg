# Bilan du cas d'Utrecht (unités 12 et 13) — priorité à l'état terminal

*Établi le 2026-10-23. Deux fiches. Décisions **proposées, en attente de validation**.*

## Ce que le cas apporte

Le cas montre le **mode de défaillance du cadre lui-même** : à force de raisonner sur les futurs, on peut ne pas voir que la position contient déjà la victoire. La règle qui en sort (cinq portes avant toute comparaison de futurs) est le candidat (a) de Q13 ; le cas fournit aussi le **premier jeu de test** : une décision sous incertitude (le placement) et une ligne terminale à trouver.

## Fiches

| Fiche | Décision proposée |
|---|---|
| `12-9-17-priorite-a-l-etat-terminal` | cinq portes ordonnées ; balayage terminal déclenché par `N(s)≤1` ; recherche bornée dans le tour ; audit de réponse sur les ressources prêtes de l'adversaire ; septième classe d'erreur (hiérarchie) |
| `12-9-17-cas-utrecht-jeu-de-test` | deux scénarios de référence (Utrecht-A placement, Utrecht-B ligne terminale) avec variantes de renversement |

## Vérifications faites

- Règle du dernier point (473.1.b) : pour conquérir le dernier point, il faut avoir marqué chaque champ de bataille ce tour-là, sinon on pioche. La ligne gagnante du cas marque les deux lieux dans le même tour, donc compatible avec la règle.
- Cartes des deux listes dans le fichier de cartes normalisé : toutes présentes sauf deux cartes de légende (`Azir, Emperor of the Sands`, `Viktor, Herald of the Arcane`), absentes sous ces noms.

## Nouvelles questions

- **Q38 — tranchée (2026-11-01, Raulnet)** : balayage borné par le **but** (seules les actions qui rapprochent d'un point) et le **budget du tour** (réservations épuisées), jamais par un nombre de nœuds ; l'audit de réponse gagne la classe **« incertain »** à côté de ses trois degrés (aucune / limitée / ouverte) : un aveu, pas un degré ; incertain ne bloque pas et se dit. Voir `12-9-17-priorite-a-l-etat-terminal` §8.
- **Q39 — vérifiée le 2026-11-01, en attente (Raulnet)** : aucune Légende Azir ni Viktor dans le corpus (seules des unités champion, avec AST) ; décision : **attendre le set qui les porte**, le cas d'Utrecht reste en attente ; remplacement ou jeu sans légende (602.4) ne se rouvrent que si un import futur ne les apporte pas. Voir `12-9-17-cas-utrecht-jeu-de-test` §8.

## Vérifications à faire dans le code

- La simulation de séquences applique-t-elle la règle du dernier point ?
- L'index général expose-t-il les cartes jouables sans rune (coût nul) pour l'audit de réponse ?

## Suite

Étude terminée sur le papier. Étape suivante : relecture par Raulnet des fiches des chapitres 5 à 9 (toutes « proposée — en attente »), puis réécriture unique du document de réflexion du Project (`ia-coach-reflexion.md`).
