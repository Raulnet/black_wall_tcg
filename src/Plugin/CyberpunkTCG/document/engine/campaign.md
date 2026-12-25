# La configuration d'une campagne de simulations — format `1.0`

<a id="campagne"></a>

Une campagne joue un deck contre des adversaires, un grand nombre de fois, et n'en garde qu'une synthèse. Ce document dit
ce qui la décrit et [quelles parties elle joue](#le-rang) ; le service la joue par
[sa route](http.md#campaign). Né avec la fiche
[cyberpunk E14/1.1](../../../../../docs/tasks/cyberpunk/E14-simulations/1.1-le-contrat-d-une-campagne.md), sur
l'[ADR 0897](../../../../../docs/adr/0897-les-simulations-se-cadrent-en-deux-etapes-apres-le-retrait-du-php-synthese-par-campagne-rien-de-brut.md)
et l'[ADR 0900](../../../../../docs/adr/0900-les-simulations-ont-un-hasard-par-source-des-variantes-imposees-et-une-synthese-par-adversaire-position-et-main.md).

- **Le schéma** : [`CampaignConfiguration.schema.json`](../../Resources/Schema/CampaignConfiguration.schema.json).
- **La validation** : [`Simulation/CyberpunkSimulationCampaign`](../../Simulation/CyberpunkSimulationCampaign.php), que le
  Core atteint par son contrat optionnel `SimulationCampaignInterface`.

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
  "synthesis": ["actions", "measures", "opening_hand", "variants"],
  "threads": 12
}
```

Celle-ci joue 2 adversaires × 1 000 graines × 8 variantes, soit 16 000 parties.

<a id="clefs"></a>
## Les huit clefs, toutes requises

| Clef | Valeur |
|---|---|
| `format` | `1.0` |
| `deck` | le deck étudié : le nom d'un fichier de `Resources/Decks/`, sans son extension ; `community/…` pour une liste de la communauté |
| `opponents` | l'un ou l'autre, jamais les deux : `lists`, des listes nommées comme `deck`, au moins une et chacune une fois ; `signature`, un code de domaines, pour toutes les listes qui le portent |
| `behaviours` | le comportement du deck étudié (`deck`) et celui de l'adversaire (`opponent`) : `baseline` ou `random` |
| `seeds` | le nombre de graines jouées contre chaque liste adverse, au moins 1 |
| `variants` | [ce que la campagne impose](#variantes), au moins une et chacune une fois |
| `synthesis` | [ce que la synthèse compte](#synthese), chacun une fois ; peut être vide |
| `threads` | le nombre de fils demandé, au moins 1. Le schéma ne dit pas de plafond : il dépend de la machine, et se règle dans [`native_config.json`](native-config.md). La synthèse ne dépend pas de ce nombre |

[La signature](#signature) d'un deck se calcule depuis sa liste.

<a id="signature"></a>
## La signature d'un deck

C'est l'étiquette d'un deck tant que son analyse ne nomme pas un archétype (ADR 0897) : la couleur de ses trois Legends, une
lettre par Legend, écrite comme [le code de domaines](../deck/README.md#le-code-de-domaines) d'une liste — `yyr`, jamais `ryy`.
Elle ne dépend ni de l'ordre des Legends ni du main deck : deux listes de mêmes Legends ont la même, et deux listes de Legends
différentes peuvent l'avoir aussi.

| Liste | Signature |
|---|---|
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
make cyberpunk-campaign-game REQUEST=campagne.json RANK=12   # TRACE=1 : sa trace entière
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

<a id="hors-du-schema"></a>
## Ce que le schéma ne dit pas

Il tient la forme seule. Qu'une liste nommée existe, ou qu'une signature ait au moins une liste, se demande au lancement.
E15 y ajoutera le comportement de recherche et son budget, par une version du format.
