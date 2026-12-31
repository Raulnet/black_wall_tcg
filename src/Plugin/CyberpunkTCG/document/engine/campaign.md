# La configuration d'une campagne de simulations — format `1.0`

<a id="campagne"></a>

Une campagne joue un deck contre des adversaires, un grand nombre de fois, et n'en garde qu'une synthèse. Ce document dit
ce qui la décrit et [quelles parties elle joue](#le-rang) ; le service la joue par
[sa route](http.md#campaign). Né avec la fiche
[cyberpunk E14/1.1](../../../../../docs/tasks/cyberpunk/E14-simulations/1.1-le-contrat-d-une-campagne.md), sur
l'[ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)
et l'[ADR 0900](../../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md).

- **Le schéma** : [`CampaignConfiguration.schema.json`](../../Resources/Schema/CampaignConfiguration.schema.json).
- **La validation et le jeu** : [`Simulation/CyberpunkSimulationCampaign`](../../Simulation/CyberpunkSimulationCampaign.php), que le
  Core atteint par son contrat optionnel `SimulationCampaignInterface`.
- **La commande** : [`cyberpunk:campaign:launch`](#lancer), qui la joue et la stocke. **[Les routes](#api)** font de même depuis l'admin.

**La graine n'est pas dans la configuration** : elle est à côté, sur la ligne `simulation_campaigns`. La même configuration
se joue ainsi avec une autre graine sans changer d'un octet.

```json
{
  "format": "1.0",
  "deck": "yyr_river",
  "opponents": {"lists": ["hanako_control_bbg", "gig_control_ggy"]},
  "behaviours": {"deck": "baseline", "opponent": "baseline"},
  "seeds": 1000,
  "variants": [
    {"deckHand": "keep", "opponentHand": "keep", "first": "deck"},
    {"deckHand": "mulligan", "opponentHand": "keep", "first": "deck"},
    {"deckHand": "keep", "opponentHand": "mulligan", "first": "deck"},
    {"deckHand": "mulligan", "opponentHand": "mulligan", "first": "deck"},
    {"deckHand": "keep", "opponentHand": "keep", "first": "opponent"},
    {"deckHand": "mulligan", "opponentHand": "keep", "first": "opponent"},
    {"deckHand": "keep", "opponentHand": "mulligan", "first": "opponent"},
    {"deckHand": "mulligan", "opponentHand": "mulligan", "first": "opponent"}
  ],
  "synthesis": ["actions", "measures", "opening_hand", "variants", "values"],
  "threads": 12
}
```

Celle-ci joue 2 adversaires × 1 000 graines × 8 variantes, soit 16 000 parties.

<a id="lancer"></a>
## La lancer, la rejouer

```bash
make cyberpunk-campaign-launch ARGS="var/campagne.json --seed=11"   # la joue et la stocke
make cyberpunk-campaign-launch ARGS="var/campagne.json --dry-run"   # la joue, n'écrit rien
make cyberpunk-campaign-launch ARGS="var/campagne.json --scenario=dix-listes"   # la range avec les autres de ce nom
make cyberpunk-campaign-launch ARGS=--replay=3                      # rejoue la campagne 3 et compare
make cyberpunk-campaign-launch ARGS="var/campagne.json -v"          # montre où elle en est ; `ARGS="--replay=3 -v"` aussi
```

<a id="par-id"></a>
**Repartir d'une campagne stockée**, sans rien retaper :

```bash
make cyberpunk-campaign-list                                # les campagnes, dans l'ordre de leurs id
make cyberpunk-campaign-start ID=3                          # lance la campagne 3, sous `-v --timeout=86400`
make cyberpunk-campaign-start ID=3 PARAMS="-vvv -t 360"     # ce que PARAMS donne remplace son défaut, le reste le garde
make cyberpunk-campaign-start ID=3 PARAMS="--seed=12"       # une autre graine ; --scenario et --dry-run de même
```

- **La liste** (`cyberpunk:campaign:list`) dit l'état, le scénario, le deck, ses adversaires, les deux comportements, les parties, la graine et la date de
  création. Elle n'écrit rien et n'interroge pas le moteur : tant qu'une campagne n'a pas son nombre de parties, c'est
  [celui que sa configuration annonce](#le-rang), ou « — » si les listes de sa signature ne se lisent plus. Au-delà de deux adversaires elle les compte ;
  `ARGS=-v` les nomme tous, `ARGS="--format=json"` rend tout.
- **Jamais lancée (`created`), elle se joue sur sa ligne**, telle quelle : `--seed` et `--scenario` y sont refusés. Dans tout autre état, une **nouvelle**
  campagne prend sa configuration, sa graine et son scénario, et l'ancienne ne change pas : une campagne ne se lance qu'une fois. Elle recopie les réglages
  du moment, pas ceux de l'ancienne.
- **Repartir d'une `running` ne la coupe pas** : si le moteur la joue encore, la nouvelle attend son tour (`make engine-restart` la coupe).
- **Les guillemets de `PARAMS` sont obligatoires dès deux mots** : sans eux, `make` prend `-t` pour son option à lui, et rien ne se lance.

Le fichier porte la configuration seule. Son chemin se lit depuis le dépôt : le conteneur `php` ne voit rien d'autre.

| Option | Ce qu'elle fait |
|---|---|
| `--seed` | la graine de la campagne, de 0 à 2 147 483 647 ; sans elle, tirée au hasard, affichée et stockée |
| `--scenario` | [le scénario](#scenario) dont elle fait partie ; sans lui, elle est le sien |
| `--from=ID` | repart d'[une campagne stockée](#par-id) au lieu d'un fichier ; ni fichier ni `--replay` avec elle |
| `--dry-run` | joue la campagne entière, affiche ses résultats, n'écrit rien |
| `--replay=ID` | rejoue une campagne finie, avec sa configuration, sa graine et les réglages qu'elle a recopiés, [ceux de la recherche](#recherche) et [la limite des combos](#limite-des-combos), et dit si la synthèse est la même **à l'octet** ; n'écrit rien, ni ligne ni correction ; ni fichier, ni `--seed`, ni `--scenario` avec elle |
| `--timeout`, `-t` | l'attente de la synthèse, en secondes ; `3600` par défaut |
| `-v` | [montre la progression](#progression) ; sans elle, le moteur ne compte rien et ne dit rien avant la fin |

<a id="memoire"></a>
**Ce qu'elle a pris s'affiche à la fin**, sous le tableau, avec ou sans `-v`, sous `--dry-run` et pour un `--replay` ; rien n'en est stocké, ni dans la synthèse ni à côté
([ADR 0934](../../../../../docs/adr/0934-la-commande-qui-lance-une-campagne-affiche-la-memoire-qu-elle-a-prise-rien-n-en-est-stocke.md)). Une campagne lancée par l'écran ou par l'API ne la montre pas.

```
Mémoire au plus haut : moteur 59,9 Mio, PHP 48,0 Mio
Durée : 4 min, 15 s
```

- **Le moteur** : [la mémoire de tout le service](../../../../../native/core/CONTRACT.md#memoire) au plus haut pendant la campagne, dans l'unité de `docker stats` (1 Mio = 1 048 576 octets). Elle compte
  ce qu'il tenait avant elle, moins ce qu'il gardait libre et qu'il rend au système en la commençant : une petite campagne après une grosse affiche donc le sien. Deux lancers de la
  même campagne n'affichent pas le même chiffre. Avec `ENGINE_THREADS` au-dessus de 1, une autre campagne jouée en même temps y est aussi. « non mesurée » : le service est d'avant cette clef, ou sa machine ne la dit pas.
- **PHP** : ce que la commande a pris au plus haut, à lire et à stocker la synthèse. Sa limite est la sienne, pas celle du moteur.
- **La durée** : l'attente de la commande, du lancement à la synthèse stockée.

<a id="progression"></a>
**La progression se demande par `-v`** : les parties finies sur le total, le temps écoulé, et ce qui reste au rythme tenu depuis le début, « inconnu »
tant qu'aucune n'est finie.

```
  42/104 parties [▓▓▓▓▓▓▓░░░░░░░░░░░]  40% 2 min, 20 s écoulé, reste 3 min, 27 s
```

Elle va sur la sortie d'erreur, une fois par seconde ; dans un fichier, une ligne par dixième de campagne, et par minute quand un dixième dure plus.
Les études la montrent aussi, avec le rang de la campagne : `make cyberpunk-search-study-play ARGS="-v"`, `cyberpunk-study-play`,
`cyberpunk-values-study-play` et leurs `-replay`. [Ce que ça coûte](../../../../../docs/tasks/cyberpunk/E14-simulations/5.3-la-progression-d-une-campagne.md#mesures).

**Codes de sortie** : `0` ; `1` quand la campagne est refusée (une ligne par clef en cause), échoue, ou se rejoue autrement ; `2` pour des
options qui ne vont pas ensemble.

**Ce qui est stocké**, sur une ligne de `simulation_campaigns` : la configuration, la graine, le scénario, le nombre de parties, la synthèse une fois
tenue par [sa garde](synthesis.md), et les réglages que le service dit avoir lus :
`{"serviceThreads":1,"budgetMeasure":{"…":"…"},"combos":{"countersLimit":100,"limit":100},"maxThreads":12,"search":{"campaignPlayouts":200,"exploration":1.4142135623730951,"playouts":1000},"searchStudy":{"gamesPerPair":32}}`, le premier étant ses propres fils et le reste sa section de
[`native_config.json`](native-config.md).

| État | Quand |
|---|---|
| `created` | la configuration est acceptée ; refusée, rien n'est écrit |
| `running` | elle est lancée ; ses réglages sont recopiés quand un processus commence à la jouer, et `null` jusque-là |
| `finished` | la synthèse est stockée |
| `failed` | elle n'est pas venue, ou sa garde l'a refusée ; la raison s'affiche et ne se stocke pas |

- **Les listes se lisent dans leurs fichiers**, jamais dans les decks de la base, et leur texte n'est pas stocké. Une campagne se rejoue donc
  tant que ses listes, les cartes et le moteur n'ont pas changé ; après, `--replay` dit une autre synthèse, sans pouvoir dire laquelle des trois causes.
  Une synthèse stockée au format `1.0` est dans ce cas : le moteur écrit aujourd'hui [`1.1` ou `1.2`](synthesis.md#versions), donc d'autres octets, même à
  comptes égaux.
- **À un fil, le service ne répond à aucun plateau ni à aucune session avant la fin de la campagne.** C'est le défaut, et la campagne y a tous
  ses fils. `ENGINE_THREADS=2` laisse les sessions répondre, et la moitié du plafond à la campagne : `ENGINE_THREADS` ne la rend jamais plus
  rapide ([la règle](../../../../../native/core/CONTRACT.md#campagne)).
- **Rien n'arrête une campagne lancée.** Un délai dépassé ou un `Ctrl-C` libère la commande, pas le service, qui la finit pour personne ; un
  `Ctrl-C` laisse la ligne `running`. `docker compose restart engine` arrête le service.
- **Une heure par défaut**, `-v` ou non : la synthèse n'arrive qu'à la fin. C'est environ sept millions de parties au débit que douze fils
  [tiennent](speed.md#plafond), un million et demi sur un seul *(calculé)*. Les autres routes gardent leurs soixante secondes.

<a id="scenario"></a>
### La ranger dans un scénario

Un scénario est un nom, et les campagnes du jeu qui le portent : 1 à 64 caractères, sans blanc au bord (`422 INVALID_SCENARIO` sinon). Il se donne à la création, `--scenario=…` ou `"scenario"` dans
le corps de `POST …/simulation-campaigns`, et ne change plus. Il ne change rien à ce qui se joue : il dit [dans quel pool de decks](../values/README.md#scenario) les
values de la campagne se situent. Rien d'autre ne le crée : « X decks contre X decks » est X campagnes créées sous le même nom. Le formulaire n'en demande pas ;
une campagne créée à l'écran est donc son propre scénario.

**Un exemple à grande échelle** : [la première étude](../study/README.md), 41 campagnes sur neuf listes, leurs configurations suivies.

<a id="ecran"></a>
## La créer, la lire et en comparer deux à l'écran

`/games/{id}/simulations`, ouvert par « Simulations » sur la fiche du jeu : la liste, le formulaire (`/new`), une campagne et sa synthèse
(`/{campagne}`), deux côte à côte (`/comparison`), les réglages (`/settings`). La liste et la page
d'une campagne se relisent toutes les deux secondes tant qu'elle est `running` ; [sa progression](#suivre) y est « 1,200 / 7,200 », « — » quand rien ne la dit. L'écran ne fait que parler aux routes ci-dessous, donc la même
condition : **si le service `worker` est arrêté, une campagne lancée attend**, et il le dit. Il écrit chaque taux à côté de ses deux comptes et n'écarte
aucune ligne pour son petit nombre — [la fiche](../../../../../docs/tasks/cyberpunk/E14-simulations/5.1-l-ecran-des-campagnes.md#livree). Une campagne et une
comparaison y montrent aussi [les courbes de leurs values](../values/README.md#ecran).

<a id="api"></a>
## La créer, la lancer, la lire par HTTP

Sept routes sous `/api/cyberpunk_tcg/`, nées avec la fiche [E14/4.1](../../../../../docs/tasks/cyberpunk/E14-simulations/4.1-l-api-des-campagnes.md#routes),
qui en porte la table et les refus. Toutes demandent un compte. **Aucune de celles d'une campagne n'interroge le service** : une campagne en cours se
lit pendant qu'il joue.

```bash
docker compose ps worker         # le service qui joue les campagnes lancées par l'API, l'une après l'autre ; `make start` le démarre
docker compose restart worker    # pour relire tout de suite un code changé ; il le fait seul toutes les cinq minutes
```

- **`POST …/launch` rend la main tout de suite** (`202`, `running`) et laisse un message dans la base ; le service `worker` le prend et joue la campagne. **S'il
  est arrêté, elle attend** : `running`, `settings` à `null`.
- **Arrêté pendant une campagne** (`make stop`, `docker compose restart worker`), il la coupe et la laisse `running` ; il la rejoue de sa graine une fois passées
  deux heures depuis sa prise. Son arrêt de toutes les cinq minutes, lui, attend la fin de la campagne. Une ligne
  `running` laissée par la commande, elle, n'a pas de message : personne ne la reprend, et rien dans la réponse ne les distingue.
<a id="suivre"></a>
- **La progression est dans la réponse** : `progress` vaut `{"games":1200,"at":"…","silent":false}` pendant qu'elle se joue, les parties finies et l'heure où le
  `worker` l'a écrit, `games` étant alors le total ; `null` quand rien ne la dit — pas encore prise, lancée par la commande, plus en cours —, ce qui n'est pas
  zéro. `silent` devient vrai après trois écritures manquées, trente secondes au moins : le `worker` s'est arrêté, la ligne ne se lit plus comme une campagne qui avance.
  La fin et l'échec l'effacent.
- **`SIMULATION_PROGRESS_SECONDS`** règle son rythme : 5 secondes dans `.env`, une autre valeur dans `.env.local`, `0` la coupe — le moteur ne compte alors
  rien. Le `worker` la relit dans les cinq minutes, ou à `docker compose restart worker`.
- **`failed` ne dit pas pourquoi**, ni si le service était éteint. Lancée par l'API, sa cause est dans
  `docker compose exec php php bin/console messenger:failed:show`. Elle ne se relance pas : on en crée une autre.
- L'attente est d'une heure, sans réglage ; au-delà, la commande et son `--timeout`.

<a id="api-values"></a>
### Lire ses values

Deux routes de plus, sous `/api/cyberpunk/` parce qu'une value n'a de sens que pour ce jeu
([E16/4.1](../../../../../docs/tasks/cyberpunk/E16-values/4.1-l-api-des-values.md#livree)). Elles rendent [la lecture](../values/README.md#lecture) telle quelle,
**un niveau à la fois**, sans interroger le service.

| Méthode et chemin | Paramètres | Réponse |
|---|---|---|
| `GET /api/cyberpunk/simulation-campaigns/{id}/values` | `level` | `{campaign, level, scenario, reading}` : la campagne contre [le pool de son scénario](../values/README.md#scenario) |
| `GET /api/cyberpunk/simulation-campaigns/values` | `campaigns=3,5`, au moins deux et chacune une fois ; `level` | `{level, campaigns: [{campaign, reading}]}`, dans l'ordre demandé : chacune contre leur moyenne commune |

`level` vaut `all` (par défaut), `byOpponent`, `byPosition` ou `byVariant`. `campaign` est la ligne de la liste des campagnes, sans synthèse.
`scenario` porte `name` (`null` sans nom), `decks`, les decks du pool, et `withoutSynthesis`, ses autres campagnes pas encore finies ou en échec.
`reading` a la forme de [`ValuesReading.schema.json`](../../Resources/Schema/ValuesReading.schema.json), à ceci près que `levels` ne porte que le niveau demandé.

| Ce qui se passe | Réponse |
|---|---|
| **elle n'existe pas**, ou elle est d'un autre jeu | `404 UNKNOWN_CAMPAIGN` |
| **elle n'est pas finie**, ou elle a échoué : le message dit son état | `409 NO_SYNTHESIS` |
| **elle n'a pas compté ses values** | `200`, avec `reading: null` : une réponse, pas une erreur |
| le niveau est inconnu | `422 INVALID_LEVEL` |
| `campaigns` manque, est mal écrit, n'en nomme qu'une ou en répète une | `422 INVALID_CAMPAIGNS` |
| pas de compte | `401 UNAUTHENTICATED` |

<a id="api-combos"></a>
### Lire ses combos

`GET /api/cyberpunk/simulation-campaigns/{id}/combos?opponent=bbg&position=first` rend `{opponent, position, combos}`, les deux paramètres obligatoires : la part
[`combos`](combos.md) de cette position, telle que stockée. **`GET …/simulation-campaigns/{id}` ne porte pas leurs lignes**, seulement `limit` et `points` sous chaque position
(`SimulationCampaignInterface::shown()`) ; la synthèse stockée, elle, est entière.

| Ce qui se passe | Réponse |
|---|---|
| **elle n'existe pas**, ou elle est d'un autre jeu | `404 UNKNOWN_CAMPAIGN` |
| **elle n'est pas finie**, ou elle a échoué | `409 NO_SYNTHESIS` |
| **elle n'a pas compté ses combos** | `200`, avec `combos: null` |
| la signature n'a pas été jouée | `422 UNKNOWN_OPPONENT` ; le message dit celles qui l'ont été |
| la position n'est ni `first` ni `second` | `422 INVALID_POSITION` |
| pas de compte | `401 UNAUTHENTICATED` |

<a id="clefs"></a>
## Les huit clefs requises, et celles des plays nommés

| Clef | Valeur |
|---|---|
| `format` | `1.0` |
| `deck` | le deck étudié : le nom d'un fichier de `Resources/Decks/`, sans son extension ; `community/…` pour une liste de la communauté |
| `opponents` | l'un ou l'autre, jamais les deux : `lists`, des listes nommées comme `deck`, au moins une et chacune une fois ; `signature`, un code de domaines, pour toutes les listes qui le portent, celles de `community/` comprises |
| `behaviours` | le comportement du deck étudié (`deck`) et celui de l'adversaire (`opponent`) : `baseline`, `random` ou [`mcts`](#recherche) |
| `seeds` | le nombre de graines jouées contre chaque liste adverse, au moins 1 |
| `variants` | [ce que la campagne impose](#variantes), au moins une et chacune une fois |
| `synthesis` | [ce que la synthèse compte](#synthese), chacun une fois ; peut être vide |
| `threads` | le nombre de fils demandé, au moins 1. Le schéma ne dit pas de plafond : il dépend de la machine, et se règle dans [`native_config.json`](native-config.md). La synthèse ne dépend pas de ce nombre |
| `plays` | **facultative** : [les plays du deck étudié](combos.md#nommer) dont la ligne est écrite quelle que soit sa value, de 1 à 200, chacun une fois ; seulement avec `combos`. Une campagne qui n'en nomme aucun n'écrit pas la clef |
| `journeyPlays` | **facultative** : [ceux que le parcours reconnaît en plus](combos.md#nommer-parcours), sans qu'une ligne de chaîne soit écrite pour eux, au moins un, sans autre limite ; seulement avec `journeys` |

[La signature](#signature) d'un deck se calcule depuis sa liste.

<a id="recherche"></a>
## Une campagne de `mcts`

[`mcts`](README.md#mcts) se nomme pour le deck étudié, pour l'adversaire ou pour les deux, qui cherchent alors avec le même budget. **Le budget n'est pas dans la configuration** : c'est
[`search.campaignPlayouts`](native-config.md#clefs), que la campagne recopie dans ses réglages avec la constante d'exploration, et qu'elle garde. Un réglage changé depuis ne change pas une
campagne rejouée.

**Sans budget, elle se crée, puis échoue en se jouant**, refusée à `$.behaviours.deck` ou `$.behaviours.opponent` : la créer n'interroge pas le service. La commande le dit
tout de suite ; lancée par l'API, la cause est [là où sont les autres](#api).

**Sa synthèse porte en plus [les comptes de la recherche](synthesis.md#recherche)**, sans que `synthesis` les demande : ce que les tirages ont donné à l'action choisie et à la
meilleure écartée, pour chaque siège qui cherche.

`make cyberpunk-campaign-game` rejoue une partie de `mcts` comme une autre : la requête de sa campagne porte `search`.

<a id="limite-des-combos"></a>
**Une campagne qui demande [`combos`](combos.md) recopie de même leur limite**, [`combos.limit`](native-config.md#clefs) : la rejouer garde les mêmes lignes, quel que soit le réglage du moment. Une campagne stockée avant que
ce réglage existe n'en porte pas, et se rejoue à 100. **Celle qui demande [`counters`](counters.md) recopie de même `combos.countersLimit`.**

**Une campagne stockée au [format `1.3` ou `2.0`](synthesis.md#versions) ne se rejoue pas à l'octet** : le moteur écrit la `3.0`, la `3.1`, la `3.2`, la `3.3`, la `3.4`, la `3.5`, la `3.6`, la `3.7` ou la `3.8`, qui comptent [des chaînes et non des combos](combos.md#graphe). `--replay` dit les deux formats et sort non nul ; la synthèse stockée
ne change pas. Si elle demandait `outside`, sa configuration est refusée.

<a id="signature"></a>
## La signature d'un deck

C'est l'étiquette d'un deck tant que son analyse ne nomme pas un archétype (ADR 0897) : la couleur de ses trois Legends, une
lettre par Legend, écrite comme [le code de domaines](../deck/README.md#le-code-de-domaines) d'une liste — `yyr`, jamais `ryy`.
Elle ne dépend ni de l'ordre des Legends ni du main deck : deux listes de mêmes Legends ont la même, et deux listes de Legends
différentes peuvent l'avoir aussi.

| Liste | Signature |
|---|---|
| `bbg_meta_2026` | `bbg` |
| `gig_control_ggy` | `ggy` |
| `hanako_control_bbg` | `bbg` |
| `ideal_blue_mono_bbb` | `bbb` |
| `ola_rrg` | `rrg` |
| `ola_rrg_jackie` | `rrg` |
| `ola_rry` | `rry` |
| `relic_smasher_yyy` | `yyy` |
| `yyr` | `yyr` |
| `yyr_river` | `yyr` |

- **Un seul calcul** : [`Simulation/CyberpunkDeckSignature`](../../Simulation/CyberpunkDeckSignature.php) lit le texte d'une
  liste, sans base, par le service qui écrit le code dans le nom des listes.
- **Le service Rust la reçoit et ne la calcule pas** : celui qui lance une campagne l'envoie avec le nom et le texte de chaque
  liste, et le service range sous elle ce qu'il compte ([la route](http.md#campaign)).

<a id="variantes"></a>
## Une variante

| Clef | Valeurs |
|---|---|
| `deckHand`, `opponentHand` | `keep`, la main de départ est gardée ; `mulligan`, elle est changée (règle 7.9.3) ; `null`, le comportement du siège en décide |
| `first` | qui joue premier (règle 7.5) : `deck` ou `opponent` ; `null`, la graine et les comportements en décident |

**`first` nomme le résultat, pas le moyen.** Le hasard désigne le joueur qui CHOISIT de jouer premier ou second (7.5.1,
7.5.2), et sa source s'appelle `chooser` ([le hasard par source](README.md#les-sources)) : imposer ce tirage seul ne suffit
donc pas à dire qui joue premier, la réponse du joueur désigné en décide. `first` dit qui joue premier à la fin : le moteur désigne ce joueur **et** le fait répondre
qu'il joue premier ([ce qui est imposé](README.md#ce-qui-est-impose)).

<a id="le-rang"></a>
## Les parties d'une campagne, et leur rang

Une campagne joue `seeds` × listes × variantes parties. **Le rang d'une partie**, de 0 à ce nombre moins un, se compte comme trois
boucles imbriquées, la dernière tournant le plus vite :

1. les graines, de `0` à `seeds − 1` ;
2. les listes adverses, dans l'ordre des octets de leurs noms ;
3. les variantes, dans [l'ordre des lignes](synthesis.md#comparer) de la synthèse : `deckHand`, `opponentHand`, `first`, `null` d'abord.

`rang = (graine × listes + liste) × variantes + variante`. Il ne dépend pas de l'ordre dans lequel la configuration écrit ses listes et ses
variantes. Avec plus de graines, chaque rang garde sa partie et les nouvelles viennent après ; avec d'autres listes ou d'autres variantes, les
rangs bougent.

**Le deck étudié tient le siège 0** dans toutes les parties, qu'il joue premier ou second.

<a id="la-graine"></a>
**La graine d'une partie** se mélange de la graine de la campagne et du numéro de sa graine, le premier des trois compteurs :
les 53 bits de poids fort de `sha256("{graine de la campagne}:campaign:{numéro}")`. À la graine 11, la première est
`4917669541106257`. 53 bits, et non 64, pour qu'un lecteur JSON qui range ses nombres en flottants la relise juste.

- **Les variantes d'un départ la partagent** : c'est ce qui rend [leurs écarts](synthesis.md#variantes) lisibles.
- **Les adversaires aussi** : le deck étudié a contre chacun les mêmes mains et les mêmes piles, donc deux adversaires se comparent sur les
  mêmes départs, et en ajouter un ne change aucune partie des autres. En contrepartie, plusieurs listes d'une même signature ne multiplient
  pas les mains vues : `seeds` seul le fait.

<a id="rejouer"></a>
**Une partie se rejoue seule** depuis la requête de sa campagne et son rang, sans service :

```bash
make cyberpunk-campaign-game REQUEST=campagne.json RANK=12   # TRACE=1 : sa trace entière, ses liens, ses counters et le field de chaque fin de tour
```

Elle rend `{"rank","seed","opponent","variant","game"}`, `game` étant ce que [`play`](http.md#play) rend d'une partie, avec son empreinte. La route
`play`, elle, n'impose rien : elle ne rejoue que les parties dont la variante est `null` partout.

<a id="synthese"></a>
## Ce que la synthèse compte

Les parties, les victoires et les égalités se comptent toujours, par signature adverse et par position. `synthesis` demande le
reste, que [la synthèse](synthesis.md) écrit sous sa propre clef :

| Valeur | Ce qu'elle demande | Sa clef |
|---|---|---|
| `actions` | la fréquence et le taux de sélection de chaque genre d'action | [`actions`](synthesis.md#actions) |
| `measures` | la puissance posée, les ressources utilisées, la puissance adverse éliminée, les Gigs volés | [`measures`](synthesis.md#mesures) |
| `opening_hand` | la main de départ, gardée ou changée | [`openingHand`](synthesis.md#main) |
| `variants` | l'écart entre les variantes d'une même graine | [`variants`](synthesis.md#variantes) |
| `values` | ce que chacun des deux sièges possède, à la fin de chaque tour | [`values`](synthesis.md#values) |
| `combos` | les [chaînes](combos.md#chaine) de chacun des deux sièges, des cartes qui ont agi l'une sur l'autre en quatre tours, par la value qu'elles creusent | [`combos`](combos.md) |
| `journeys` | [la suite des plays nommés](../playbook/README.md#parcours) que chaque siège a joués dans une partie ; seulement avec `combos` | `journeys`, dans [`combos`](combos.md) |
| `after` | [ce qu'un siège a joué après un BREAK](../playbook/README.md#suite-break), le nouveau plan ouvert et l'ancien rejoint ; seulement avec `journeys` | `after`, sur les `interrupted` de `journeys` et de `starts` |
| `gains` | [ce que chaque chaîne rapporte](combos.md#gains), en huit sommes : les €$, les cartes, les Gigs et la Power que gagnent les deux joueurs ; seulement avec `combos` | huit clefs, sur les lignes de `suites` |
| `starts` | ce que sont devenus les [débuts de ces chaînes](combos.md#issues) : la carte qui a suivi, ou aucune ; seulement avec `combos` | `starts`, dans les `chains` de [`combos`](combos.md) |
| `counters` | [ce que les cartes de chaque siège ont pris ou interdit à l'autre](counters.md) ; seulement avec `combos` | `counters`, dans [`combos`](combos.md), et sur ses chaînes |
| `rival_plays` | [ce que l'adversaire a joué pendant chaque issue](combos.md#contre), et celles de ses cartes qui ont fait un counter ; seulement avec `combos`, `starts` et `counters` | `counter`, sur les issues de `starts` |

**`values` est un nom de plus dans la liste, pas un format de plus** : la configuration reste en `1.0`, et celles qui existent ne changent pas.
Le format de la synthèse, lui, est [le même](synthesis.md#versions) qu'elle soit demandée ou non. Relever les values prend un second observateur, qui ne
regarde que les parties d'une campagne qui les demande ([E16/3.1](../../../../../docs/tasks/cyberpunk/E16-values/3.1-la-campagne-additionne-les-values.md)). Le formulaire de
l'écran l'offre, cochée ; la page d'une campagne ne les dessine pas encore.

**`combos` pareillement**, avec deux différences : la synthèse qui la porte est au [format `3.0`](synthesis.md#versions), et le formulaire ne la coche pas d'avance, parce qu'elle a pesé
jusqu'à [0,3 Mo par signature et par position](speed.md#taille-combos), plus que tout le reste. Elle se demande sous tout comportement. **`starts`** ne se demande qu'avec elle, au [format `3.1`](synthesis.md#versions), et n'est pas cochée non plus ; **`counters`** de même, au format `3.2` ; **`rival_plays`** avec les trois, au format `3.3` ; sans ce qu'elle demande, la configuration est refusée au chemin `$.synthesis`.

**`units`** ajoute [le nombre d'Units et les vols possibles](../values/README.md#units) aux lignes que la campagne écrit déjà : elle se demande avec `values`, `combos` ou les deux, sinon la configuration est refusée. La synthèse est au [format `3.5`](synthesis.md#versions), et le formulaire ne la coche pas d'avance.

**`journeys`** ajoute [le parcours](../playbook/README.md#parcours) de chaque siège, la suite des plays nommés qu'il a joués dans une partie : elle se demande avec `combos`, sinon la configuration est refusée. La synthèse est au [format `3.6`](synthesis.md#versions). Le formulaire l'offre, non cochée, mais n'a pas de champ pour les noms : demandée de là, elle dit seulement qu'aucun play n'était nommé.

**`after`** ajoute [la suite de chaque BREAK](combos.md#demander-suite) aux parties interrompues : elle se demande avec `journeys`, sinon la configuration est refusée. La synthèse est au [format `3.7`](synthesis.md#versions). Le formulaire l'offre, non cochée, avec la même limite.

**`gains`** ajoute [ce que chaque chaîne rapporte](combos.md#demander-gains) à sa ligne : elle se demande avec `combos`, sinon la configuration est refusée, même avec `values`. La synthèse est au [format `3.8`](synthesis.md#versions). Le formulaire l'offre, non cochée.

<a id="nommer"></a>
**[Des plays se nomment](combos.md#nommer)** dans les clefs `plays` et `journeyPlays`, à côté de `synthesis` et non dedans : ce sont des données, pas une partie à compter. La configuration reste en `1.0`, la synthèse passe au format `3.4`, ou plus haut avec `units`, `journeys` ou `gains`. **Ils s'écrivent en JSON**, pour la commande ou l'API ; le formulaire de l'écran n'a pas de champ pour eux, et [la seconde passe des campagnes du playbook](../study/playbook/README.md#a-brancher) les lit de [la bibliothèque des plays](../playbook/README.md#bibliotheque).

<a id="hors-du-schema"></a>
## Ce que le schéma ne dit pas

Il tient la forme seule. Qu'une liste nommée existe, ou qu'une signature ait au moins une liste, se demande après lui, par la même
validation (`Simulation/CyberpunkCampaignLists`), au chemin de la clef. Qu'une liste soit légale, c'est le moteur qui le dit.
Qu'un play nommé soit une chaîne, écrite une seule fois, à laquelle la liste étudiée a accès, se demande de même, au chemin `$.plays[n]` ou `$.journeyPlays[n]` (`Simulation/NamedPlays`).
Que `mcts` ait un budget, c'est [au moment de jouer](#recherche) que cela se dit.
