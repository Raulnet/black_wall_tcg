# ADR 0895 — Le service natif sert plusieurs requêtes à la fois, sur une copie corrigée de `tiny_http`

**Date** : 2026-12-23
**Statut** : acceptée ; la copie corrigée de `tiny_http` confirmée par Raulnet le 2026-12-23 — « Oui on garde la copie corrigée » ([le choix](#copie))
**Décideur** : Raulnet pour le jeu en parallèle dans `native/core` (⚖️ E13-2, confirmé le 2026-12-23) et pour le défaut à un fil (2026-12-23) ; sa forme et la copie de `tiny_http` par l'agent qui a livré la fiche, soumis à la review
**Task** : `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md`

## Contexte

Le service jouait une requête à la fois, sur un cœur. Les simulations ont des milliers de parties indépendantes à jouer, et E13-2 place leur parallélisme dans `native/core`, pour qu'un second moteur le reçoive sans rien écrire.

## Décision

Le service traite ses requêtes sur `ENGINE_THREADS` fils, un seul par défaut, plusieurs pour les simulations seulement, chacun menant la sienne du début à la fin ; `tiny_http`, son serveur HTTP, est copié dans `native/patched/` et corrigé en deux endroits.

## Conséquences

- **Un moteur n'a rien à écrire** : le trait `GameEngine` exigeait déjà `Send + Sync`. Il doit seulement ne lire que sa requête et des données qui ne changent plus.
- **Aucun octet d'un corps ne change**, quel que soit le nombre de fils ; le contrat HTTP reste en `1.0`. `/health` ne dit pas le nombre de fils : ce serait un octet de plus.
- **Une valeur illisible arrête le service** au lieu de retomber sur le défaut.
- **Une panique ne coûte pas de fil** : celle d'un moteur répond `500` comme avant ; une panique hors du moteur, qui arrêtait le service, ne perd plus que sa requête.
- **La pile locale, les sessions et les gardes tournent à un fil** sans rien régler. Une simulation lance le service avec `ENGINE_THREADS=16 docker compose up -d engine`, puis le remet à un fil par `docker compose up -d engine`.
- **Le dépôt porte 3 700 lignes d'un tiers**, à retirer quand une version publiée les corrige (`native/patched/README.md`).
- **Aucun runtime asynchrone, aucune dépendance de plus.**

## Corps

### Le défaut : un fil

Raulnet, le 2026-12-23 : « Important le multi coeur ne doit tourner que pour les simulations », puis « Pas besoin de faire une exception ou une condition, je n'ais aucune raison de lancer plusieur partie en même temps, donc le multicoeur n'est utile que pour les simus. Maintenant si je suis en local pour jouer/tester le jeux, il n'y auras qu'un coeur de lancer ».

La règle tient par le défaut seul : aucun contrôle, aucun service dédié. Un fil par cœur, envisagé d'abord, est écarté.

[Les mesures](../tasks/cyberpunk/E13-vitesse-du-moteur-rust/3.1-les-parties-jouees-en-parallele.md#mesures) sont dans la fiche.

<a id="copie"></a>
### Pourquoi copier `tiny_http`

Deux défauts du paquet publié ne se voyaient pas avec un client à la fois :

1. **Une connexion parmi plusieurs ouvertes d'un coup peut rester sans réponse** tant qu'aucune autre ne se ferme : de 11 à 43 essais sur 100, dès cinq connexions. Un client PHP garde les siennes ouvertes ; il attendrait jusqu'à son délai de 60 secondes. Connu en amont, non corrigé ([issue 295](https://github.com/tiny-http/tiny-http/issues/295)) ; la dernière version date de 2022.
2. **Certaines réponses attendent 40 ms** : 1,5 % avec un client, 14 % avec seize.

| Issue | Ce que cela donne |
|---|---|
| **copier et corriger** (livrée) | les deux défauts disparaissent, le reste est inchangé ; 3 700 lignes de plus dans le dépôt, dont dix sont les nôtres |
| `Connection: close` côté client | évite le premier défaut, pas le second ; une connexion par partie épuiserait les ports d'une longue campagne, et chaque client de chaque jeu devrait le savoir |
| un autre serveur HTTP, ou le nôtre | une dépendance de plus, souvent asynchrone, ou une couche HTTP à écrire et à tenir |
| laisser | le service bloque un client sur plusieurs |

## Origine

Rédigé pour la fiche E13/3.1. Le parallélisme dans `native/core` vient du README de l'étape E13, « E13-2 — Où vit le jeu en parallèle ».
