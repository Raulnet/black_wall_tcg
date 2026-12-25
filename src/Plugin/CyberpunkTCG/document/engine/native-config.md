# Les réglages du service sur une machine — `native_config.json`

<a id="fichier"></a>

`native/config/native_config.json` dit au service `engine` combien de fils il peut prendre sur cette machine, et les défauts
de la recherche. Il est propre à la machine, donc **jamais suivi par git**
([ADR 0900](../../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md)).
Né avec la fiche [cyberpunk E14/1.3](../../../../../docs/tasks/cyberpunk/E14-simulations/1.3-native-config-json-genere-au-build.md).

```json
{
  "cyberpunk_tcg": {
    "maxThreads": 12,
    "search": {
      "playouts": null
    }
  }
}
```

<a id="clefs"></a>
## Les clefs, une section par jeu

| Clef | Ce qu'elle règle | Défaut | Qui la lit |
|---|---|---|---|
| `maxThreads` | le plafond de fils, au moins 1 | `12` ([ADR 0904](../../../../../docs/adr/0904-un-gig-interdit-de-vol-n-est-pas-offert-douze-fils-au-plafond-la-forme-d-une-main-par-types.md), [la mesure](speed.md#plafond)) | le core, `native/core/src/config.rs` |
| `search.playouts` | le budget d'une décision de la recherche, en parties tirées, au moins 1 ; jamais un temps ([ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)) | `null` : aucune valeur retenue, faute de mesure | ce jeu, `native/cyberpunk/src/settings.rs` |

**`search.playouts` est lu et contrôlé, mais rien ne l'applique encore** : la recherche est d'E15.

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
{"written": {"maxThreads": 5, "search": {"playouts": null}},
 "applied": {"serviceThreads": 1, "maxThreads": 12, "search": {"playouts": null}},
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
