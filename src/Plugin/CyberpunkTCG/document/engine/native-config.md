# Les réglages du service sur une machine — `native_config.json`

<a id="fichier"></a>

`native/config/native_config.json` dit au service `engine` combien de fils il peut prendre sur cette machine, les défauts
de la recherche, combien de [chaînes](combos.md#limite) une campagne garde, le volume de [la mesure de son budget](search-budget.md) et celui de [l'étude de la recherche](../study/search/README.md). Il est propre à la machine, donc **jamais suivi par git**
([ADR 0900](../../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md)).
Né avec la fiche [cyberpunk E14/1.3](../../../../../docs/tasks/cyberpunk/E14-simulations/1.3-native-config-json-genere-au-build.md).

```json
{
  "cyberpunk_tcg": {
    "budgetMeasure": {
      "againstBaseline": {"playouts50": 360, "playouts200": 360, "playouts1000": 90, "playouts5000": 36},
      "againstBudgetBelow": {"playouts200": 180, "playouts1000": 90, "playouts5000": 36}
    },
    "combos": {"countersLimit": 100, "limit": 100},
    "maxThreads": 12,
    "search": {
      "campaignPlayouts": 200,
      "exploration": 1.4142135623730951,
      "playouts": 1000
    },
    "searchStudy": {"gamesPerPair": 32}
  }
}
```

<a id="clefs"></a>
## Les clefs, une section par jeu

| Clef | Ce qu'elle règle | Défaut | Qui la lit |
|---|---|---|---|
| `maxThreads` | le plafond de fils, au moins 1 | `12` ([ADR 0904](../../../../../docs/adr/0904-un-gig-interdit-de-vol-n-est-pas-offert-douze-fils-au-plafond-la-forme-d-une-main-par-types.md), [la mesure](speed.md#plafond)) | le core, `native/core/src/config.rs` |
| `search.playouts` | le budget d'une décision de [`mcts`](README.md#mcts) au plateau, en parties tirées, au moins 1 ; jamais un temps ([ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)) | `1000` ([ADR 0921](../../../../../docs/adr/0921-mcts-cherche-a-1-000-tirages-au-plateau-et-200-en-campagne-reunit-les-exemplaires-en-main-et-une-legend-face-cachee-n-a-pas-de-classification.md), [la mesure](search-budget.md)) ; `null` : aucun, `mcts` est refusé | ce jeu, `native/cyberpunk/src/settings.rs` |
| `search.campaignPlayouts` | le même, pour une décision d'une campagne | `200` (le même ADR) ; `null` de même | ce jeu |
| `search.exploration` | la constante d'exploration de la recherche, au plateau comme en campagne, un nombre d'au moins 0 | √2 | ce jeu |
| `combos.countersLimit` | combien de [counters d'une seule carte](counters.md#limite) une campagne qui les demande garde de même, de 1 à 200 | `100` ([ADR 0946](../../../../../docs/adr/0946-les-seize-lectures-du-contrat-d-un-counter-sont-validees.md)) | ce jeu |
| `combos.limit` | combien de [chaînes](combos.md#limite) une campagne garde, par siège, par position et par signature adverse, toutes longueurs confondues, de 1 à [200](combos.md#plafond) | `100` ([ADR 0928](../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md), point 9) | ce jeu |
| `budgetMeasure.againstBaseline.playouts…` | combien de parties [la mesure du budget](search-budget.md) joue contre `baseline` à 50, 200, 1 000 et 5 000 tirages ; `0`, la série n'est pas jouée | 360, 360, 90, 36 ([ADR 0920](../../../../../docs/adr/0920-le-volume-de-la-mesure-du-budget-est-un-reglage-de-native-config-moyen-par-defaut.md)) | `make cyberpunk-budget-play` |
| `budgetMeasure.againstBudgetBelow.playouts…` | de même, à 200, 1 000 et 5 000 tirages, contre `mcts` au budget mesuré juste en dessous | 180, 90, 36 | `make cyberpunk-budget-play` |
| `searchStudy.gamesPerPair` | combien de parties [l'étude de la recherche](../study/search/README.md) joue par paire de listes, dans chacun de ses trois scénarios : [un multiple de 8, ou de 1 à 7](#volume-de-l-etude) | `32` ([ADR 0922](../../../../../docs/adr/0922-l-etude-du-siege-mcts-a-32-parties-par-paire-par-defaut-reglables-et-se-livre-sur-trois-parties.md)) | `make cyberpunk-search-study-play` |

<a id="volume"></a>
**Le service ne fait rien des volumes de la mesure** : il les vérifie et les rend comme le reste, et la commande lit le fichier elle-même, donc un volume changé
vaut dès le lancement suivant, sans redémarrage. Un multiple de 18 joue chaque liste autant de fois de chaque côté
([la répartition](search-budget.md#repartition)). Les quatre budgets ne se règlent pas : ils sont décidés
([ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md)).

<a id="volume-de-l-etude"></a>
**Le volume de l'étude est un nombre de graines déguisé** : une graine joue les huit variantes, donc 32 parties sont quatre graines. Un nombre plus petit que 8 joue les premières variantes d'une seule graine, pour un essai ; tout autre nombre est
refusé. Contrairement aux volumes de la mesure, **la commande le demande au service** : le changer demande `docker compose restart engine`.

<a id="sans-budget"></a>
**`null` écrit dans le fichier dit « aucun budget »** : une clef absente, elle, prend son défaut. `mcts` est alors refusé, jamais joué avec un nombre inventé ([ADR 0913](../../../../../docs/adr/0913-la-recherche-de-cyberpunk-est-sans-memoire-tire-au-hasard-descend-par-ucb1-dans-un-arbre-partage-et-une-combo-est-une-suite-de-cartes-jouees.md)) : une partie n'est pas créée (`422`, règle
`ADR 0913`) ; une campagne se crée, puis échoue quand elle se joue, parce qu'aucune route de campagne n'interroge le service
([pourquoi](campaign.md#api)). `baseline` et `random` ne lisent aucune clef de `search`.

**Le service lit les trois clefs de `search` et ne les applique pas de lui-même** : PHP les reprend de `GET /health` et les envoie avec chaque question
([`search`](http.md#search)). L'écran de création dit celle du plateau, lue au même endroit, ou son absence. Le plateau prend celles du moment ; une campagne garde [celles qu'elle a recopiées](campaign.md#recherche). `combos.limit` et `combos.countersLimit` suivent le même chemin, pour une campagne seulement.

<a id="budget-e2e"></a>
**Les serveurs Playwright seuls remplacent `search.playouts`** : `make e2e-server` et `make js-e2e-cyberpunk` donnent au processus PHP qu'ils démarrent
`CYBERPUNK_E2E_PLAYOUTS` (12 tirages, `E2E_SEARCH_PLAYOUTS`), que [`CyberpunkSearchSettings`](../../Native/CyberpunkSearchSettings.php#budget-e2e) lit à la place. Le fichier, le service et tout autre
processus PHP gardent leur budget ; vide, la variable ne dit rien.

<a id="plafond"></a>
## Le plafond borne, il ne lance rien

`ENGINE_THREADS` demande un nombre de fils au démarrage du service ; sans lui, le service en a **un**, quel que soit le plafond
([ADR 0895](../../../../../docs/adr/0895-le-service-natif-sert-plusieurs-requetes-a-la-fois.md)). Une demande au-dessus du plafond y est ramenée, sans
erreur, et le journal le dit.

| `ENGINE_THREADS` | `maxThreads` | Fils du service |
|---|---:|---:|
| absent | 12 | 1 |
| 8 | 12 | 8 |
| 16 | 12 | 12 |
| 16 | 16 | 16 |

**Ce que le service a lu se demande à lui** : `GET /health` rend ses fils et ses réglages, défauts compris
([le contrat](../../../../../native/core/CONTRACT.md#sante)). [Une campagne](campaign.md#lancer) les recopie de là à son lancement, jamais du
fichier. PHP ne lit celui-ci que pour [l'éditer](#ecrire).

Les fils du service servent tous les jeux : avec plusieurs sections, c'est le plus petit plafond qui vaut. Le banc de vitesse
(`make engine-bench THREADS=…`) ne lit pas ce fichier : il sert à mesurer au-delà du plafond.

**Une campagne lance ses propres fils**, même quand le service n'en a qu'un : ceux que demande sa configuration, au plus le plafond
([la règle](../../../../../native/core/CONTRACT.md#campagne)). `ENGINE_THREADS` ne lui sert à rien ; plus de fils au service lui en laissent moins.

<a id="changer"></a>
## Le créer, le changer

- **`make start` et `make cyberpunk-rust-build` le créent** s'il n'existe pas, avec les valeurs que l'exécutable donne lui-même
  (`engine --default-config`). Un fichier présent n'est jamais réécrit. `make native-config` fait cela seul.
- **Le changer** : l'éditer, puis `docker compose restart engine`. Il est lu au démarrage ; rien ne se recompile.
- **Revenir aux défauts** : le supprimer, puis `make native-config` et `docker compose restart engine`.

<a id="ecrire"></a>
## L'éditer par l'API

`GET` et `PUT /api/cyberpunk_tcg/simulation-settings` lisent et remplacent la section de ce jeu ; celles des autres ne changent pas
([la route](../../../../../docs/tasks/cyberpunk/E14-simulations/4.1-l-api-des-campagnes.md#routes)).

**Écrit n'est pas appliqué** : le service ne relit le fichier qu'à son démarrage, et PHP ne peut pas le redémarrer. La réponse rend les deux côte à
côte et la commande à lancer :

```json
{"written": {"maxThreads": 5, "budgetMeasure": {"…": "…"}, "combos": {"countersLimit": 100, "limit": 100}, "search": {"campaignPlayouts": 200, "exploration": 1.4142135623730951, "playouts": 500}, "searchStudy": {"gamesPerPair": 32}},
 "applied": {"serviceThreads": 1, "maxThreads": 12, "budgetMeasure": {"…": "…"}, "combos": {"countersLimit": 100, "limit": 100}, "search": {"campaignPlayouts": 200, "exploration": 1.4142135623730951, "playouts": 1000}, "searchStudy": {"gamesPerPair": 32}},
 "appliedError": null,
 "applyWith": "docker compose restart engine"}
```

- `written` est la section telle que le fichier la porte, `null` s'il n'en a pas ; `applied` est ce que `GET /health` rend.
- `applied` vaut `null`, avec sa raison dans `appliedError`, quand le service ne répond pas en deux secondes : éteint, ou occupé par une campagne.
- **Redémarrer pendant une campagne la fait échouer.**

**Un seul juge, le service ; un schéma qui en refuse un peu plus** : [`MachineSettings.schema.json`](../../Resources/Schema/MachineSettings.schema.json) exige
chaque clef, là où le service donne un défaut à celle qui manque. Les deux rejouent les mêmes cas,
[`settings-cases.json`](../../../../../native/cyberpunk/tests/settings-cases.json), l'un par `CyberpunkMachineSettingsTest`, l'autre par
`native/cyberpunk/tests/settings_test.rs` : ce que l'API accepte, le service le lit. **Une clef ajoutée au service s'ajoute aux deux.**

<a id="refus"></a>
## Ce que le service fait d'un fichier

| Le fichier | Le service |
|---|---|
| absent | démarre avec les défauts, et le dit dans son journal |
| sans la section d'un jeu, ou sans une clef | démarre ; ce qui manque prend son défaut |
| illisible, ou qui n'est pas du JSON | ne démarre pas |
| une section sans moteur, une clef inconnue, une valeur fausse (`"maxThreads": 0`) | ne démarre pas |

Un refus s'écrit dans `docker compose logs engine`, avec le fichier et la section ou la clef en cause :

```
engine: /etc/engine/native_config.json est refusé : section « cyberpunk_tcg » : maxThreads vaut 0, il faut un nombre de fils d'au moins 1
```

Ce qui manque ne peut pas être une faute : le fichier n'étant jamais réécrit, il ne porte pas les clefs ajoutées après lui.
