# La recherche contre `baseline`, sur les dix listes

<a id="etude"></a>

> **L'étude n'est pas jouée.** Les tables d'aujourd'hui portent **trois parties**, une par scénario, jouées le 2026-12-27 pour vérifier que tout s'enchaîne. Elles ne mesurent rien, et cette page n'en tire aucun chiffre. Elles datent d'avant la dixième liste, `bbg_meta_2026` : leur total « sur 243 » en compte neuf, et sa page naîtra avec le premier `-tables`.

Les mêmes parties sous trois scénarios, qui ne diffèrent que par qui joue ([ADR 0912](../../../../../../docs/adr/0912-le-siege-mcts-imagine-un-adversaire-qui-cherche-note-un-tirage-par-la-fin-de-partie-et-se-publie-contre-baseline.md)). Née avec la fiche
[cyberpunk E15/5.1](../../../../../../docs/tasks/cyberpunk/E15-siege-mcts/5.1-les-trois-scenarios.md).

| Le deck étudié est joué par | L'adversaire par | Son [scénario](../../values/README.md#scenario) |
|---|---|---|
| `mcts` | `mcts` | `ten-lists-mcts-mcts` |
| `baseline` | `mcts` | `ten-lists-baseline-mcts` |
| `mcts` | `baseline` | `ten-lists-mcts-baseline` |

| Où | Ce qu'on y trouve |
|---|---|
| **[`tables.md`](tables.md)** | par liste, adversaire et position, les trois taux de victoire côte à côte, chacun avec ses parties ; l'empreinte de chaque campagne |
| une page par liste, `bbg_meta_2026.md` à `yyr_river.md` | ce que la recherche choisit à côté de ce que `baseline` choisit, ses effets optionnels, ses chaînes |
| ce fichier | ce que l'étude joue, comment la jouer, comment la lire |

Les tables sont générées. **Ce fichier n'en recopie aucun chiffre.**

<a id="joue"></a>
## Ce qu'elle joue

**30 campagnes** : chacune des dix listes contre les dix, la sienne comprise, sous chaque scénario, à la graine de campagne 11. Au volume par défaut, 320 parties chacune, **9 600 en tout**.

- **Le volume est un réglage** : `searchStudy.gamesPerPair` de [`native_config.json`](../../engine/native-config.md#volume-de-l-etude), **32 parties par paire de listes et par scénario** par défaut
  ([ADR 0922](../../../../../../docs/adr/0922-l-etude-du-siege-mcts-a-32-parties-par-paire-par-defaut-reglables-et-se-livre-sur-trois-parties.md)). C'est quatre graines × [les huit variantes](../../engine/campaign.md#variantes), qui
  comprennent déjà les deux positions : 16 parties à chacune.
- **Le budget est celui d'une campagne**, `search.campaignPlayouts`, 200 tirages par décision par défaut.
- **Les configurations ne sont pas des fichiers** : la commande les écrit depuis ces deux réglages ([`StudyPlan`](../../../Simulation/SearchStudy/StudyPlan.php)). Chaque campagne stockée garde la sienne.
- **Les trois scénarios ont les mêmes graines**, donc les mêmes mains de départ et les mêmes piles ([pourquoi](../../engine/campaign.md#la-graine)).

<a id="jouer"></a>
## La jouer, la reprendre, la rejouer

```bash
make cyberpunk-search-study-play ARGS=--dry-run    # ce qui reste à jouer, sans rien jouer
make cyberpunk-search-study-play                   # le joue ; Ctrl-C l'arrête, la relancer la reprend
make cyberpunk-search-study-play ARGS="--limit=3"  # une liste, ses trois scénarios
make cyberpunk-search-study-tables                 # réécrit les tables ; ARGS=--check compare sans écrire
make cyberpunk-search-study-replay                 # rejoue une campagne et la compare à l'octet, aussi longtemps qu'à l'aller
```

`--deck=` et `--opponent=` restreignent `-play` et `-replay` à une liste, ou à une paire ; `--limit=` borne le nombre de campagnes, `--pause=` change la minute de repos. Il faut la pile démarrée et le jeu en base.

- **Elle se reprend à la campagne interrompue**, dont les parties sont perdues : une demi-heure au plus, ou à peine davantage. Une campagne finie est reconnue à sa configuration, sa graine, son scénario et son budget.
- **Après un `Ctrl-C`, le service finit la campagne pour personne** ; `docker compose restart engine` l'arrête. À un fil, il ne répond à rien d'autre pendant une campagne, le plateau compris
  ([la règle](../../engine/campaign.md#lancer)).
- **Un autre volume ou un autre budget est une autre étude** : les campagnes de l'ancien restent en base et ne sont ni reprises ni lues. Les tables lisent celles des réglages du moment.
- **Un moteur, une carte ou une liste changés en route ne sont pas vus** par la reprise, qui mêlerait deux mesures ; `-replay` les voit.
- **Une étude incomplète a ses tables** : `—` là où rien n'est joué, et leur première ligne dit combien de parties y sont.

<a id="temps"></a>
### Le temps du volume par défaut

**De 8 h 10 à 9 h 50**, une longue nuit. Rien n'est mesuré sur l'étude elle-même ; tout vient de [la mesure du budget](../../engine/search-budget.md#temps), à 200 tirages *(calculé)* :

| | Parties | Sur un fil | À huit à la fois |
|---|---:|---:|---:|
| Un seul siège cherche | 6 400 | 6,7 s chacune, 11 h 55 | 17,3 s chacune, 3 h 50 |
| Les deux cherchent, compté double | 3 200 | 13,4 s, 11 h 55 | 34,6 s, 3 h 50 |
| Repos, 29 fois une minute | — | — | 0 h 29 |
| **Total** | **9 600** | **23 h 50 de calcul** | **8 h 10** |

- **Huit parties à la fois ne vont que trois fois plus vite qu'une** : chacune y dure 2,6 fois plus longtemps ([la mesure](../../engine/search-budget.md#conditions)). Les 3 h 40 de l'ADR 0922 supposaient cinq, et neuf listes.
- **La borne haute** vient de la seule campagne où deux sièges cherchaient, 50 parties en 308 s sur une machine partagée ([E15/3.3](../../../../../../docs/tasks/cyberpunk/E15-siege-mcts/3.3-les-combos-comptees.md#mesures)) : 6,2 s par partie, soit
  5 h 30 pour ce scénario.
- Une campagne dure donc onze à douze minutes, vingt-trois à trente-trois quand les deux sièges cherchent.

<a id="taille"></a>
### La mémoire et la taille

Chaque campagne demande tout ce qu'une synthèse sait compter, [`combos`](../../engine/combos.md) compris : compter les chaînes ne coûte presque rien à côté de la recherche, les redemander coûterait une nuit.

- **Dans le moteur, rien** : 3 Ko par partie, donc moins de 1 Mo pour 320. C'est le total d'une campagne qui compte, pas celui de l'étude.
- **La synthèse** : la limite des chaînes la borne par signature et par position. Mesuré avant que [la coupe](../../engine/combos.md#limite) soit resserrée, 10,7 Mo pour 288 parties `baseline` contre neuf listes, soit au plus
  450 Mo en base pour les 30 *(calculé)* ; il en faudra environ trois fois moins, les combos d'une campagne pesant 0,3 Mo par position et non plus 1, et les chaînes, moins nombreuses, au plus autant.
- **Dans PHP** : 313 Mo au plus haut pour cette synthèse de 10,7 Mo, et pas davantage après quatre campagnes, chacune étant oubliée avant la suivante. Les trois cibles en donnent 1 Go, plus qu'il n'en faut.

**Une campagne par liste étudiée reste la bonne unité**, comme dans [les](../README.md#campagnes) [deux autres études](../values/README.md#rejouer). Une par paire se reprendrait plus finement, mais ferait 300 lignes en base, pas moins de
mégaoctets, et des scénarios où aucune campagne ne porte un deck contre tous. Une seule pour les dix listes n'existe pas : une campagne étudie un deck.

<a id="lire"></a>
## Avant de lire un chiffre

- **Deux colonnes se comparent si une seule chose y change.** `mcts` contre `mcts` et `baseline` contre `mcts` : le même adversaire, un autre joueur pour le deck étudié. `mcts` contre `mcts` et `mcts` contre
  `baseline` : le même joueur, un autre adversaire.
- **L'échantillon est la main, pas la partie** : au volume par défaut, chaque liste ne voit que **quatre départs**, les mêmes contre les dix adversaires. Dans la première étude, un taux par adversaire bouge de
  [2,0 points d'écart-type à 300 mains](../README.md#volume) ; à quatre, ce serait environ **17** *(calculé, sous `baseline`)*. Ce volume montre de grands écarts, pas de petits.
- **Un adversaire est une signature** : `bbg`, `rrg` et `yyr` additionnent deux listes.
- **C'est la recherche à ce budget**, sans plan ni mémoire ([ce qu'elle fait](../../engine/README.md#mcts)). Un autre budget donnerait d'autres taux.

<a id="choix"></a>
### Ce que la recherche choisit

- **« Pris / offert »** : sur les choix où ce genre d'action était offert, combien l'ont pris ([les comptes](../../engine/synthesis.md#actions)).
- **Les trois colonnes décrivent des parties différentes** : dès le premier choix qui diffère, l'état n'est plus le même. Un écart dit que `mcts` et `baseline` ne prennent pas aussi souvent ce genre d'action, **pas qu'ils
  répondraient autrement à la même question** : aucun compte de la synthèse ne pose cette question.
- **« Estimations »** : « action choisie / meilleure écartée (décisions) », en moyenne ; deux nombres entre parenthèses quand toutes les décisions n'avaient pas d'écartée. C'est [ce que la recherche croyait](../../engine/synthesis.md#estimation),
  jamais un taux de victoire. Une réponse seule offerte n'est pas cherchée.
- **Un effet optionnel** se lit appliqué, puis refusé. `baseline` n'en refuse aucun.
- **Seul le deck étudié est montré.** Ce que cherche son adversaire est dans la synthèse, et dans la page de sa propre liste.

<a id="combos"></a>
### Les chaînes

Pour chaque adversaire et chaque position, les trois [chaînes](../../engine/combos.md) de plus grande value totale de chaque scénario où la liste cherche, avec ce que les deux autres en ont fait : « parties où elle est jouée / parties
· value moyenne en points ». Ce n'est pas un classement de decks, et **rien ne s'additionne d'une ligne à l'autre**.

| Case | Ce qu'elle dit |
|---|---|
| `—` | aucune partie à cette position |
| `0 / 16` | jouée zéro fois |
| `non écrite` | jouée ou non : des chaînes de cette longueur ont été jouées et ne sont pas écrites, au-delà de [la limite](../../engine/combos.md#limite) ou sans value |
| `non comptée` | cette campagne, jouée avant les chaînes, a compté [des combos](../../engine/combos.md#graphe), qui ne s'y comparent pas : la supprimer et relancer l'étude la rejoue |

<a id="ne-dit-pas"></a>
## Ce que l'étude ne dira pas

- **Ce que valent les decks**, ni quel style a l'un d'eux.
- **La recherche contre un plan de jeu** : il n'y en a pas avant E18, ni de siège pour le jouer avant E19.
- **Ce qu'une autre graine de campagne ferait bouger** : elle n'en joue qu'une.
