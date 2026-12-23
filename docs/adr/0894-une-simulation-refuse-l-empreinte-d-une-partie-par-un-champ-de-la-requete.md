# ADR 0894 — Une simulation refuse l'empreinte d'une partie par un champ de la requête

**Date** : 2026-12-23
**Statut** : acceptée ; le numéro de version tranché par Raulnet le 2026-12-23 ([le conflit](#version))
**Décideur** : Raulnet (⚖️ E13-3, confirmé le 2026-12-23) ; la forme du champ et de la réponse par l'agent qui a livré la fiche, soumise à la review
**Task** : `docs/tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md`

## Contexte

Pour prouver qu'une partie est celle du PHP, `play` écrit chaque état en JSON et le hache : 9,2 des 11,2 ms que prend une partie dans le service. Une simulation n'a pas besoin de cette preuve, et aucun champ ne permettait de la refuser.

## Décision

`play` lit une clef optionnelle, `fingerprint`. Absente ou `true`, la réponse est celle d'avant, à l'octet. À `false`, le moteur n'écrit ni ne hache aucun état en route, et la réponse garde les mêmes clefs, `fingerprint` et `trace` valant `null`.

## Conséquences

- **Une partie passe de 11,2 à 2,0 ms dans le service**, de 12,1 à 2,9 ms vue de PHP ([les mesures](../tasks/cyberpunk/E13-vitesse-du-moteur-rust/1.2-la-partie-jouee-sans-empreinte.md#mesures)).
- **Ce qui n'est pas calculé vaut `null`**, jamais une chaîne vide ni un hachage d'autre chose. `trace` disait déjà ainsi « pas demandée ».
- **`trace: true` avec `fingerprint: false` est refusé** (`400 bad_request`) : la trace est faite des états que le refus évite d'écrire.
- **Une partie sans empreinte ne se prouve pas elle-même** : ce qui la mesure la rejoue avec, hors du chronomètre, et compare les faits et la fin.
- **L'empreinte reste le défaut** : le harnais de parité et les 81 parties de référence la demandent toujours.
- **Le Core PHP ne bouge pas** : la requête y est un tableau opaque ([ADR 0888](0888-le-moteur-natif-d-un-jeu-est-un-contrat-optionnel-du-core.md)).
- **Aucun numéro de version n'est monté** à ce jour : le contrat reste `1.0`.

## Corps

Le champ porte le nom de la clef qu'il retire de la réponse : qui lit l'une comprend l'autre. Un mode nommé (`"mode": "simulation"`) aurait demandé un vocabulaire de plus, à définir par jeu.

L'ADR 0889 écartait une option de `play` qui saute l'empreinte, parce que la partie chronométrée ne serait plus celle dont l'empreinte est vérifiée. L'objection reste vraie ; la mesure y répond en rejouant chaque partie avec son empreinte, hors du chronomètre.

<a id="version"></a>
### Le conflit : « le contrat passe en 1.1 » et « aucun octet ne change »

E13-3 demande les deux. Ils se contredisent dans le service d'aujourd'hui : **chaque réponse commence par `{"contract":"1.0","content":"1.0"`**, le numéro que le service sert. Le monter change donc un octet de toutes les réponses, erreurs comprises, et de `GET /health`.

Un second point : selon `native/core/CONTRACT.md#versions`, `contract` numérote la forme commune (enveloppe, statuts, erreurs) et `content` les clefs propres à un jeu. `fingerprint` est une clef du contenu de `play` : le numéro à monter serait `content`, pas `contract`.

| Issue | Ce qui change | Ce que cela coûte |
|---|---|---|
| **A. Chaque réponse recopie la version demandée ; `/health` annonce la plus haute** | seul `/health` change d'octet ; un client en `1.0` reçoit ses corps d'aujourd'hui | quelques lignes dans `native/core/src/http.rs`, une dans le harnais PHP, qui bâtit son préfixe depuis `/health` ; une erreur survenue avant la lecture de l'enveloppe garde `1.0` |
| **B. Un champ optionnel, sans montée de version** (livrée) | rien | le numéro ne dit pas que le champ existe ; un service plus ancien le refuse par `400 bad_request` en nommant la clef, donc jamais en silence |
| **C. Monter le numéro et régénérer** | chaque réponse | les corps attendus des tests et les exemples suivis à réécrire, contre la règle de la fiche |

**Livrée : B**, la seule qui ne change aucun octet. **Recommandée : A**, sur `content` : elle tient les deux moitiés de E13-3, et le prochain ajout rencontrerait le même conflit.

### Tranché par Raulnet le 2026-12-23

> Pour moi la B et on changeras le contract en 1.1 après avoir retirer le php

L'issue B est retenue telle que livrée : le champ est optionnel et la version reste `1.0`. Le contrat passe en `1.1` après le retrait du moteur PHP (E12), quand les corps écrits par le PHP ne se comparent plus à l'octet.

## Origine

Rédigé pour la fiche E13/1.2. La décision vient du README de l'étape E13, « E13-3 — L'empreinte d'une partie ».
