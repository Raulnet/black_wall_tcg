# Le playbook de Cyberpunk TCG — le contrat d'un play et celui d'un playbook

<a id="play"></a>

Un play est **une suite de deux à quatre cartes liées qu'une campagne a fait découvrir** : *River Ward*, puis *Zetatech*. Ce peut être aussi [un counter](#categorie), d'une seule carte ou de plusieurs. Il appartient à ses cartes : tout deck qui les a peut le jouer. Ce document dit ce qu'on en
écrit, avec [un exemple](#exemple). Ce qu'il vaut n'est pas sur lui : son [poids](#poids) dépend du deck et de l'adversaire, et va dans [le playbook de chaque liste](#playbook).

Il sort de l'[ADR 0927](../../../../../docs/adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) (DRIFT et BREAK), de
l'[ADR 0928](../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) (ce qu'est un play, où il vit) et de
l'[ADR 0929](../../../../../docs/adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) (l'arbre). [Un service le dérive](#derivee) des campagnes stockées ; **le fichier n'est pas encore écrit**.

- **Les schémas**, en version `1.2` pour un play et sa bibliothèque, `1.0` pour un playbook : [`Play.schema.json`](../../Resources/Schema/Play.schema.json) pour un play, [`PlayLibrary.schema.json`](../../Resources/Schema/PlayLibrary.schema.json) pour [le fichier](#bibliotheque) qui
  les porte tous, [`Playbook.schema.json`](../../Resources/Schema/Playbook.schema.json) pour [le playbook d'une liste](#playbook).
- **Les exemples** : [`plays-example.json`](plays-example.json), en `1.0`, et [deux playbooks](#exemple-playbook) qui en sortent ; [`library-example.json`](library-example.json), en `1.2`, [avec ses liens](#exemple-chaines).

<a id="porte"></a>
## Ce qu'un play porte

| Clef | Ce qu'elle dit |
|---|---|
| `cards` | [son identité](#identite) : ses cartes, dans l'ordre de jeu |
| `links` | l'autre moitié de son identité : tous les liens réels entre elles ; depuis la `1.2`, où tout play l'écrit |
| `start` | [son début](#arbre) : les mêmes sans la dernière |
| `drifts` | [ses dérives](#derives) : les autres cartes qui ont suivi ce début |
| `otherLinks` | [les autres liens](#autres-liens) par lesquels sa dernière carte a suivi ce début ; depuis la `1.2`, absente quand il n'y en a aucun |
| `categories`, `counters` | [sa catégorie](#categorie), et ce que ses cartes prennent à l'adversaire ; depuis la `1.1`, facultatives |
| `lifecycle` | [où il en est](#cycle) : découvert, ou écarté avec son motif |
| `provenance` | [les campagnes](#provenance) dont il sort |
| `conditions`, `abandonWhen`, `afterBreak` | [trois points d'extension](#extensions), vides |

Les autres sont requises, et aucune de plus n'est admise.

<a id="identite"></a>
### Son identité : ses cartes et leurs liens

**Un play est nommé par ses cartes, dans l'ordre où elles se jouent, et par tous leurs liens, et par rien d'autre** : ni numéro, ni titre, ni deck. C'est [l'identité d'une chaîne](../engine/combos.md#identite), et `links` a la forme d'une ligne de
synthèse : une campagne [le nomme](../engine/combos.md#nommer) sans rien traduire. `River Ward → Mantis Blades` et `Mantis Blades → River Ward` sont deux plays. `River Ward → Zetatech` où *Zetatech* s'équipe, et le même où elle est jouée grâce à
*River Ward*, aussi.

**Avant la `1.2`**, un play venait d'une combo, liée sur le papier, et ses cartes suffisaient. Il ne dit aucun lien et ne peut pas être nommé à une campagne.

**Quels decks y ont accès** se demande aux listes, [comme pour une combo](../engine/combos.md#acces) : un exemplaire de chaque carte suffit, et rien n'est stocké.

<a id="categorie"></a>
### Sa catégorie : chaîne, counter, ou les deux

**Une chaîne creuse la value du siège, [un counter](../engine/counters.md) réduit un KPI de l'adversaire** ([ADR 0941](../../../../../docs/adr/0941-un-counter-est-une-categorie-de-play-un-play-en-porte-une-ou-deux.md)). `categories` porte `chain`, `counter`, ou les deux dans cet ordre. `counters` dit
[la forme](../engine/counters.md#formes) et [les cibles](../engine/counters.md#cibles), jamais de combien : c'est un [poids](#poids). Les [trois exemples de Raulnet](../engine/counters.md#raulnet) :

| Play | `categories` | `counters` |
|---|---|---|
| `Secondhand Bombus` | `["counter"]` | `[{"form": "defend", "targets": ["gigs"]}]` |
| `River Ward → Overwatch` | `["chain", "counter"]` | `[{"form": "attack", "targets": ["power"]}]` |
| `MaxTac Suppression Team` | `["counter"]` | `[{"form": "control", "targets": ["tempo"]}]` |

- **Un play d'une seule carte est un counter, et rien d'autre** : ses `categories` sont `["counter"]`, son `start` et ses `drifts` sont vides, il n'est dans aucun arbre.
- **`counters` va avec sa catégorie** : l'une sans l'autre est une erreur. Le schéma ne sait tenir aucune de ces deux règles : [la garde](#garde) les tient.
- **Un play sans `categories` est une chaîne**, écrite avant la `1.1`, ou qu'aucune campagne n'a jouée en comptant [les counters](../engine/counters.md#demander). Il ne dit pas s'il est aussi un counter.
- **Un counter d'une seule carte est un seul play**, quoi qu'elle ait fait : `counters` porte chaque forme et ses cibles, dans l'ordre d'une synthèse.
- **[Un play relatif](../engine/counters.md#relatif) n'est pas ici** : ce qu'un siège joue de mieux sur le moment, hors de son livre, est à E19.

**Le playbook reste en `1.0`** : il n'admet pas encore de play d'une seule carte, ni le poids d'un counter. C'est à [E17/3.2](../../../../../docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md) de l'ajouter.

<a id="arbre"></a>
### Son début, et l'arbre

**Le début d'un play est ce play sans sa dernière carte. Le premier de tous est sa première carte, seule**, qui n'est pas elle-même un play. Les plays d'une même première carte forment donc un arbre. Celui de *River Ward* dans
l'exemple, avec la value totale de chaque suite sur les deux parties, lue dans [`combos-example.json`](../engine/combos-example.json) :

```text
River Ward
├─ Mantis Blades          23
│  ├─ Mantis Blades       23   (écarté, pour montrer la forme)
│  └─ Zetatech            23
│     ├─ Mantis Blades    23
│     └─ Zetatech         23
├─ Meredith Stout         15
│  └─ Zetatech            15
└─ Zetatech               38   ← la ligne de River Ward, ici
   ├─ Mantis Blades       23
   └─ Zetatech            23
      └─ Mantis Blades    23
```

- **Tout début de deux ou trois cartes est lui-même un play de la bibliothèque** : la synthèse [l'écrit toujours](../engine/combos.md#limite). On remonte ainsi de début en début jusqu'à la première carte.
- **La ligne n'est pas dans le fichier.** C'est la branche qui creuse le plus de value, par adversaire et par position : elle change d'un matchup à l'autre, donc elle s'écrit [avec les poids](#poids).

<a id="derives"></a>
### Ses dérives

**À un embranchement, chaque branche est le DRIFT des autres.** *Mantis Blades*, *Meredith* et *Zetatech* suivent toutes trois *River Ward* : chacun des trois plays nomme les deux autres cartes dans `drifts`. La ligne n'est qu'une
branche désignée, pas une branche d'une autre nature.

- **Une dérive s'écrit par la carte qui change** : avec `start`, elle dit la suite entière. Dans `River Ward → Zetatech`, `mantis-blades` désigne `River Ward → Mantis Blades`.
- **Un play n'écrit que son dernier embranchement.** Les précédents se lisent sur le play que `start` nomme. Tout recopier multiplierait [la taille](#taille).
- **Elles se lisent aux deux endroits d'une synthèse** : les suites écrites de même début, et les cartes de [`followed`](../engine/combos.md#ligne-issue). Aucun des deux ne suffit. *Zetatech* n'est jamais **la première** à suivre
  *River Ward*, donc `followed` ne la nomme pas ; *Trust No One* suit *Alt Cunningham*, mais cette suite n'est pas écrite.
- **Une dérive n'est donc pas toujours un play** : `Alt Cunningham → Trust No One` a été vu et n'est pas au livre. Le play qu'elle nomme se cherche, il peut manquer.
- **`[]` dit qu'aucune autre carte n'est connue**, pas qu'il n'y en a aucune.
- <a id="autres-liens"></a>**La même carte, liée autrement, est aussi une autre branche** ([ADR 0936](../../../../../docs/adr/0936-une-chaine-est-une-suite-de-cartes-qui-ont-reellement-agi-l-une-sur-l-autre-sa-premiere-carte-est-la-racine-d-un-arbre-dont-elle-suit-une-branche.md)). `drifts`, qui nomme des cartes, ne peut pas la dire : `otherLinks` porte, pour
  chacune, les liens que cette carte y avait. Avec `start` et la carte, ils disent la suite entière.
- **Un DRIFT n'est pas un échec** : il peut être subi, sur un contre, ou choisi, pour une meilleure value. Le play ne dit pas lequel, et rien ici ne le sait.

Un BREAK n'a pas de clef : c'est une partie où plus rien n'a suivi le début. Il se compte, donc il va [avec les poids](#poids).

<a id="cycle"></a>
### Son cycle de vie

| `lifecycle.state` | Ce que cela dit | Ce qui l'écrit |
|---|---|---|
| `discovered`, découvert | il est au livre : la découverte suffit, personne n'a à le valider | la dérivation |
| `discarded`, écarté | Raulnet l'a écarté, `reason` dit pourquoi ; il reste dans la bibliothèque et sort des playbooks | le fichier des plays écartés ([E17/3.3](../../../../../docs/tasks/cyberpunk/E17-playbook/3.3-un-play-ecarte.md)) |

- **La liste est fermée** : un autre état est refusé, comme un écart sans motif ou un play découvert qui en porte un.
- **L'état vaut pour tous les decks.** Un écart limité à une liste n'est pas ici : il est [dans son playbook](#ecart-local).
- **Écarter un play n'écarte que lui** : ses suites restent, et ses voisins gardent sa carte dans leurs dérives. L'adversaire ou le hasard peut toujours y mener.

<a id="provenance"></a>
### Sa provenance

- **`enteredBy`** : la campagne qui l'a fait entrer, la première, dans l'ordre de `campaigns`, à l'avoir gardé parmi ses chaînes ou ses counters d'une seule carte. Une chaîne écrite [parce qu'on l'avait nommée](../engine/combos.md#nommer) n'est pas gardée pour autant.
- **`weighedBy`** : celles qui ont écrit sa ligne, à l'un ou l'autre des deux sièges, celle qui l'a fait entrer comprise. Une campagne à qui on l'a nommé en est, même sans l'avoir vu jouer.

**Un play est découvert, jamais écrit à la main** ([ADR 0951](../../../../../docs/adr/0951-un-play-se-decouvre-par-le-moteur-de-decouverte-par-un-play-relatif-en-jeu-ou-par-une-partie-d-un-humain.md)). La seule source est aujourd'hui une campagne, et `enteredBy` la dit déjà. Une autre source ajoutera sa clef, en mineure.

Un play cite une campagne par son `id`. **Sa graine, ses comportements et son budget sont écrits une fois**, [sur elle](#campagnes) : les recopier sur chaque play pèserait plus que les plays.

<a id="extensions"></a>
### Les trois points d'extension

| Clef | Ce qu'elle dira | Qui la remplira |
|---|---|---|
| `conditions` | ce qui doit être vrai pour le jouer | E18 |
| `abandonWhen` | ce qui le fait abandonner en partie | E19 |
| `afterBreak` | le retour après un BREAK | E18 |

**Elles valent `null`, et le schéma n'admet rien d'autre.** `null` dit que personne ne l'a encore écrit, jamais qu'un play n'a pas de condition. Leur forme n'est pas décidée ici. Celui qui en remplira une montera la version, en mineure :
`null` y gardera son sens ([ADR 0911](../../../../../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)).

<a id="poids"></a>
## Ce qu'il ne porte pas : un poids

Un play peut être fort contre un adversaire et faible contre un autre : aucun nombre de parties, de victoires ou de value n'est donc sur lui, et le schéma en refuse. Vont dans [le playbook d'une liste](#playbook), par signature adverse et par
position : la ligne, les parties, les victoires, la value, et les issues, tenue, DRIFT ou BREAK, avec leur contre.

<a id="bibliotheque"></a>
## La bibliothèque : un seul fichier

Tous les plays sont dans `src/Plugin/CyberpunkTCG/Resources/Plays/library.json`, suivi par git. **Il n'existe pas encore** : [le service](#derivee) rend son contenu, la commande d'[E17/4.1](../../../../../docs/tasks/cyberpunk/E17-playbook/4.1-la-commande-qui-derive-le-livre.md) l'écrira.

| Clef | Ce qu'elle porte |
|---|---|
| `format` | `1.2`, la version du fichier et des plays qu'il porte ; `1.1`, sans liens, et `1.0`, sans catégorie non plus, restent valides |
| `fingerprint` | l'empreinte du contenu : SHA-256 de `{format, campaigns, plays}`, dans cet ordre |
| `campaigns` | [les campagnes citées](#campagnes), dans l'ordre où elles ont été stockées |
| `plays` | les plays, dans l'ordre de `cards`, carte par carte, par octets, le plus court d'abord quand l'un commence l'autre ; à cartes égales, dans celui de `links` |

- **Un play par ligne**, comme dans l'exemple : un diff montre les plays qui entrent, sortent ou changent.
- **Une empreinte se prend sur le JSON compact**, sans espace, accents et barres obliques écrits tels quels, les clefs dans l'ordre de leur tableau dans ce document ou, pour un play, dans celui de [sa table](#porte).
- **La bibliothèque se redérive entière.** Rien n'y est saisi à la main, le motif d'un écart compris.

<a id="campagnes"></a>
### Une campagne citée

| Clef | Ce qu'elle dit |
|---|---|
| `id` | les douze premiers caractères du SHA-256 des clefs qui suivent `scenario`, dans l'ordre de cette table |
| `scenario` | [son scénario](../engine/campaign.md#scenario), ou `null` |
| `seed` | sa graine |
| `deck`, `opponents` | le deck étudié, et les listes adverses, par nom ; une signature demandée est remplacée par ses listes |
| `behaviours` | [le comportement](../engine/campaign.md#clefs) des deux sièges |
| `seeds`, `variants` | combien de graines par liste, et [ce qu'elle impose](../engine/campaign.md#variantes), dans [l'ordre des rangs](../engine/campaign.md#le-rang) |
| `search` | [le budget](../engine/campaign.md#recherche), `playouts` et `exploration`, recopié de ses réglages ; `null` si aucun siège ne cherche |

**`id` n'est pas le numéro de la base** : `make db` la recrée, et le fichier suivi citerait des numéros qui ne désignent plus rien. Il se calcule de ce qui décide des parties, donc :

- la campagne se relance depuis la bibliothèque seule ;
- **deux campagnes de même `id` ont joué les mêmes parties**, même si l'une demande plus de comptes : elles sont une seule entrée et [ne s'additionnent pas](../engine/combos.md#additionner) ;
- **il ne voit ni les cartes ni le moteur** : rejouée après leur changement, une campagne garde le sien.

**Le schéma admet les trois comportements** ; c'est la dérivation qui refuse une campagne que `mcts` n'a pas jouée. L'exemple vient de deux parties de `baseline` : il montre la forme, pas un vrai livre.

<a id="derivee"></a>
### Comment elle se dérive

[`PlayLibrary`](../../Playbook/PlayLibrary.php) prend des campagnes dans l'ordre où elles ont été stockées, [celles d'un scénario](../../Playbook/StoredLibraryCampaigns.php) une à une, et rend la bibliothèque. Elle ne lit que leurs synthèses : elle
n'additionne et ne classe rien, donc [l'index](../engine/combos.md#index) ne lui sert pas.

- **Entrent** les chaînes que chaque campagne garde, à l'un ou l'autre siège, et ses counters d'une seule carte. Aucune value minimale n'est choisie.
- **Est refusée, avec son nom**, et arrête tout, une campagne que `mcts` n'a pas jouée des deux côtés, qui compte des combos et non des chaînes, ou qui n'a pas demandé `combos` et `starts` : sans `starts`, des dérives manqueraient sans que rien le
  dise. Sans `counters`, elle entre, et ses chaînes n'ont pas de catégorie.
- **Une campagne qui n'est pas finie** est passée sous silence.
- **Les mêmes campagnes, dans le même ordre, donnent le même fichier**, à l'octet.

<a id="garde"></a>
### Sa garde

[`LibraryGuard`](../../Playbook/LibraryGuard.php) tient ce que les schémas ne savent pas dire, et la dérivation s'arrête si elle trouve quelque chose : l'empreinte, l'`id` de chaque campagne, l'ordre, la présence de chaque début, ce que vaut un play d'une
seule carte, les liens, qui doivent être ceux d'une chaîne, et des provenances toutes citées. Elle lit aussi une bibliothèque `1.0` ou `1.1`.

<a id="taille"></a>
### Sa taille, mesurée

Les dix listes contre les dix, par [la commande de la série](../study/playbook/README.md#jouer), **à 5 tirages par décision au lieu de 200**, limite 100 :

| Campagnes | Parties | Plays | Taille | Par play |
|---|---:|---:|---:|---:|
| dix, une graine | 800 | 622 | 0,34 Mo | 554 octets |
| et douze de la seconde passe, une graine | 1 760 | 1 018 | 0,62 Mo | 612 octets |
| et dix autres, deux graines | 3 360 | 1 291 | 0,82 Mo | 634 octets |

- **Un seul fichier suffit** : une dizaine de Mo demanderait environ quinze mille plays. Au-delà, l'unité à couper est l'arbre, un fichier par première carte. Il y a 44 arbres, et le plus gros, *River Ward*, a 249 plays.
- **Les liens en font 13 %**, `otherLinks` 1 % ; 105 plays sur 1 291 en ont.
- **À 200 tirages, rien n'est mesuré** : les chaînes peuvent être plus nombreuses.
- **La dériver** de ces 32 campagnes prend une seconde, et PHP monte à 105 Mo.

<a id="playbook"></a>
## Le playbook d'une liste

**Ce que pèsent les plays pour une liste**, par [signature adverse](../engine/campaign.md#signature) et par position. Un fichier par liste, `Resources/Decks/{slug}.playbook.json`, suivi par git, au schéma
[`Playbook.schema.json`](../../Resources/Schema/Playbook.schema.json) en version `1.0`. **Aucun n'existe encore** : la dérivation est [E17/3.2](../../../../../docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md).

| Clef | Ce qu'elle porte |
|---|---|
| `format` | `1.0` |
| `fingerprint` | l'empreinte du contenu : SHA-256 de toutes les autres clefs, dans l'ordre de cette table, [en JSON compact](#bibliotheque) |
| `deck` | la liste, sa propre signature et ses trois Legends |
| `library` | l'empreinte de [la bibliothèque](#bibliotheque) dont il sort |
| `points` | [l'échelle](../engine/combos.md#chiffrer) de toutes ses values |
| `matchups` | les signatures adverses qu'une campagne a jouées ; sous `first` et `second`, la position de cette liste, les campagnes, avec leurs parties et leurs victoires |
| `plays` | [les plays](#pese) auxquels la liste a [accès](../engine/combos.md#acces), et leur poids |
| `starts` | [les débuts](#debut) de ces plays, d'une à trois cartes : leur ligne et leurs issues |
| `discarded` | [les plays écartés](#ecart-local) pour cette liste seule, avec leur motif |

- **Des plays, il ne recopie que les cartes**, et des campagnes que l'`id`. Le reste, dérives connues, provenance, budget, se lit dans la bibliothèque que `library` désigne. Une autre empreinte dit que les deux ne vont plus ensemble.
- **Les plays, les débuts et les écarts sont dans l'ordre de la bibliothèque**, un par ligne ; les signatures, dans l'ordre des octets.
- **Ce qui s'y ajoutera**, les plans de jeu et la main de départ (E18), sera une clef de plus, dans une version mineure.

<a id="reponses"></a>
### Trois réponses, jamais mêlées

« Que vaut ce play, pour cette liste, dans ce matchup ? »

| Réponse | Sa forme |
|---|---|
| **la liste n'y a pas accès** | il n'est pas dans `plays` |
| **aucune campagne n'a écrit sa ligne** | `{"answer": "unwritten"}`, sans aucun nombre : le schéma en refuse un |
| **il a été pesé, tant de parties** | `{"answer": "weighed", "campaigns": […], "games": 2, "wins": 1, "value": {"total": 38, "inWins": 15}}` |

- **`unwritten` n'est pas un poids nul** : le play a pu être joué, puis [écarté de la synthèse](../engine/combos.md#additionner), par sa limite ou faute de value. Son poids est inconnu.
- **`"games": 0` est un vrai zéro** : une campagne à qui [on l'a nommé](../../../../../docs/tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md) ne l'a jamais vu jouer.
- **Chaque play a une ligne par signature de `matchups`, aux deux positions.** Une position que personne n'a jouée a `"campaigns": []`, et tout y est `unwritten`. Une signature absente se lit de même, pour tous les plays.
- **« Pas dans `plays` » se lit après deux questions** : le play est-il écarté, dans la bibliothèque ou dans `discarded` ? est-il bien dans la bibliothèque ? Sinon, il manque une carte à la liste. Écrire ici chaque play inaccessible
  recopierait la bibliothèque dans chaque playbook.

<a id="pese"></a>
### Ce que pèse un play

`games`, `wins` et `value` sont ceux de [la ligne d'une combo](../engine/combos.md#ligne) ; `value.total / games` est sa value moyenne.

**`campaigns` nomme celles qui ont écrit sa ligne, et ses nombres n'additionnent qu'elles.** Un play peut avoir été gardé par une campagne du matchup et pas par une autre. Pour dire dans combien de parties il se joue, on divise donc
par les parties de ces campagnes-là, lues dans `matchups`.

<a id="debut"></a>
### Un début, sa ligne et ses issues

**La ligne et les issues sont sur le début, pas sur le play** : c'est à un embranchement qu'on suit la ligne ou qu'on en sort, et le premier de tous est une seule carte, qui n'est pas un play.

- **`line`** est, parmi les plays de ce playbook qui commencent par lui, ou qui sont lui, celui dont **la value totale est la plus grande** dans ce matchup. À égalité, le plus court, puis l'ordre des cartes. Un play jamais joué
  n'y prétend pas ; si aucun ne l'a été, `line` et `outcomes` valent `null`.
- **Elle se suit d'embranchement en embranchement** : si celle d'`A` est `A → B → C`, celle d'`A → B` aussi.
- **`outcomes` vaut `null` quand le début est déjà toute sa ligne** : le play est fini, il n'y a [ni DRIFT ni BREAK](../engine/combos.md#drift-break).

| `outcomes` | Ce qui s'est passé | `value` |
|---|---|---|
| `held`, la ligne est tenue | sa carte suivante est jouée dans [la fenêtre](../engine/combos.md#fermeture), même après une autre carte liée | celle du début et de cette carte |
| `drifts`, un DRIFT par carte | cette carte a suivi la première, et celle de la ligne n'a pas été jouée dans la fenêtre | celle de cette dérive |
| `break`, le BREAK | la fenêtre s'est fermée sans aucune carte liée | — |
| `gameOver` | la partie s'est terminée avant | — |

- **Leurs parties font celles du début**, leurs victoires aussi.
- **Un DRIFT s'écrit même quand il vaut plus que la ligne**, en moyenne : la ligne est la plus forte au total. Rien ne dit s'il a été subi ou choisi. Sa carte peut mener à une suite qui [n'est pas au livre](#derives).
- **Les deux values ne sont pas prises à la même fois** : celle de la ligne à [la meilleure](../engine/combos.md#depart), celle d'un DRIFT à [la première suivie](../engine/combos.md#fois-suivie). L'écart penche un peu vers la ligne.

<a id="contre-playbook"></a>
**Chaque [contre](../engine/combos.md#contre) porte ses propres `games`, et c'est par elles qu'il se divise.** Le relevé s'arrête à la première carte qui suit, sans savoir ce qui vient après :

- **`held`** : seulement les parties où la carte de la ligne a suivi la première, donc parfois moins que l'issue, et parfois zéro ;
- **un DRIFT** : toutes celles où sa carte a suivi la première, celles où la ligne a été tenue ensuite comprises, donc parfois plus que l'issue ;
- **`break`, `gameOver`** : celles de l'issue.

<a id="manque"></a>
**Ce que la synthèse donne pour l'écrire.** Depuis [E17/2.1](../../../../../docs/tasks/cyberpunk/E17-playbook/2.1-le-releve-des-issues-d-un-debut.md#livree), elle compte pour chaque début [ce qui est venu ensuite](../engine/combos.md#ensuite). **Chaque issue de cette table s'en lit**, pour un début dont la ligne continue par la carte `B` :

| `outcomes` | Dans `starts` et `suites` |
|---|---|
| `held` | la ligne de `suites` du début et de `B` |
| le DRIFT vers `N` | la ligne de `followed` pour `N`, moins sa ligne de `then` pour `B` : `games`, `wins`, `value`, et la part jouée [pendant le tour adverse](../engine/combos.md#noeud-adverse) |
| `break`, `gameOver` | `interrupted`, `gameOver` |

Un DRIFT dont il ne reste aucune partie ne s'écrit pas. **Le contre** est [le `counter`](../engine/combos.md#contre) de la même ligne, quand la campagne demande `rival_plays`. **Le croiser avec ce qui est venu ensuite** coûterait dix fois plus que `then` : c'est pourquoi il garde ses propres `games`. Une branche étant nommée [par sa carte et ses liens](../engine/combos.md#ligne-issue),
deux DRIFT peuvent avoir la même carte ; les réunir ou non est à la dérivation ([E17/3.2](../../../../../docs/tasks/cyberpunk/E17-playbook/3.2-le-playbook-d-un-deck-derive.md)).

<a id="ecart-local"></a>
### Un écart limité à une liste

`discarded` porte les plays que Raulnet a écartés **pour cette liste** ; [l'écart qui vaut pour tous les decks](#cycle) reste dans la bibliothèque. Dans les deux cas, le play sort de `plays` et ne peut plus être une ligne. **Ses suites y restent, et la ligne
peut passer par lui** ; son début aussi, et sa carte peut y figurer dans un DRIFT, puisque l'adversaire ou le hasard peut toujours y mener.

<a id="taille-playbook"></a>
### Sa taille, estimée

**Rien n'est mesuré.** Pour une liste, sept signatures et deux positions, depuis les 239 combos différentes d'une campagne d'avant les chaînes et le poids des lignes de l'exemple : environ 0,6 Mo si les plays sont les mêmes contre toutes les
signatures et sans aucun contre ; de 5 à 7 Mo au plus, si aucun ne revient et si chaque contre est plein. **Le contre fait les trois quarts de ce plafond**, qu'une campagne courte n'approche pas. N'y sont pas les plays que d'autres
listes ont découverts et auxquels celle-ci a accès. E17/3.2 le mesurera.

<a id="riftbound"></a>
## Pour qui connaît le Play de Riftbound

La logique est reprise, jamais le code : aucune classe, aucun schéma, aucun fichier n'est partagé
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

| Play de Riftbound | Ici | |
|---|---|---|
| une unité réutilisable, en données, suivie par git | la même idée | repris |
| `normalLine`, la ligne normale et ses tours clés | la ligne est la branche qui creuse le plus de value, par matchup, dans le playbook | repris, déplacé |
| `links` vers d'autres Plays (`excludes`, `enables`) | `start` et `drifts` : l'arbre dit les voisins | repris, autrement |
| `status`, cinq étapes, dont une validation | deux états : la découverte suffit | réduit |
| `discovery`, le contexte de découverte ; `discardReason` | `provenance`, des campagnes qui se rejouent ; `lifecycle.reason` | repris |
| `abandonWhen` | le même nom, vide | attendu, E19 |
| `steps` et leurs préconditions | `cards` ; `conditions`, vide | attendu, E18 |
| le filtre de cartes d'une étape | des cartes nommées | non repris |
| `id`, le nom du fichier | les cartes nomment le play | non repris |
| `scope` et `deck`, un Play commun ou dédié | un play est à ses cartes, l'accès se lit des listes | non repris |
| `responses`, propre, gêné, punitif | les issues mesurées et leur contre, dans le playbook | non repris |
| `reservation`, `horizon` | rien ; une combo tient en quatre tours | non repris |
| `version` et `revisions`, tenues à la main | le fichier se redérive ; git porte son histoire | non repris |

<a id="exemple"></a>
## L'exemple

[`plays-example.json`](plays-example.json) est ce que donneraient [les deux parties](../engine/combos.md#exemple) du contrat des combos, pour deux arbres entiers :

- **celui de *River Ward***, joué par *yyr_river* : [onze plays](#arbre) ;
- **celui d'*Alt Cunningham***, joué par l'adversaire : dix plays. Le premier, `Alt → Hanako`, nomme une dérive qui n'est pas au livre, *Trust No One*.

**Le motif de l'écart y est inventé** : personne n'a écarté `River Ward → Mantis Blades → Mantis Blades`. Tout le reste se relit dans `combos-example.json` et [`starts-example.json`](../engine/starts-example.json), ce que
`PlaysExampleTest` fait.

**Il reste en `1.0`** : ces deux arbres sont faits de combos, liées sur le papier, qu'une campagne ne compte plus et que [la dérivation](#derivee) refuse. `LibraryPlaysTest` les retrouve quand même, en lui donnant ces exemples comme des chaînes sans lien.

<a id="exemple-chaines"></a>
### La même campagne, en chaînes

[`library-example.json`](library-example.json) est la bibliothèque `1.2` des mêmes deux parties, lue dans [`chains-example.json`](../engine/chains-example.json), [`chain-starts-example.json`](../engine/chain-starts-example.json) et
[`counters-example.json`](../engine/counters-example.json) : neuf chaînes, toutes de l'arbre de *River Ward*, et cinq counters d'une seule carte. L'arbre d'*Alt Cunningham* n'y est pas : l'adversaire n'a aucune chaîne écrite. `PlayLibraryTest` la retrouve à l'octet.

<a id="exemple-playbook"></a>
### Deux playbooks

Les deux mêmes parties, lues de chaque côté, avec cette bibliothèque : [`playbook-example-river.json`](playbook-example-river.json) pour *yyr_river*, premier joueur contre `bbg`, et
[`playbook-example-hanako.json`](playbook-example-hanako.json) pour *hanako_control_bbg*, second contre `yyr`. `PlaybookExampleTest` les recalcule.

| Ce qui s'y lit | Où |
|---|---|
| **pas d'accès** | aucun play de *River Ward* n'est chez *hanako_control_bbg* |
| **aucune ligne écrite** | tous les plays, à la position que personne n'a jouée |
| **pesé** | `River Ward → Zetatech` : 2 parties, 1 victoire, value 38 |
| **une ligne tenue après une autre carte** | *River Ward* : *Mantis Blades* ou *Meredith* suit d'abord, *Zetatech* vient dans la fenêtre. Tenue 2 fois, aucun DRIFT, et un contre relevé sur 0 partie |
| **un DRIFT vers une carte qui n'est pas au livre** | `Alt → Hanako` : ligne `Alt → Hanako → Hanako`, +38, tenue 1 fois ; DRIFT vers *Chrome Reverie*, −3. `Alt → Hanako → Memory Relapse` vaut 38 aussi, l'ordre des cartes départage |
| **un début qui est toute sa ligne** | `River Ward → Zetatech`, 38 : `outcomes` vaut `null` |
| **un écart limité à la liste** | `River Ward → Mantis Blades → Zetatech → Zetatech`, au motif inventé |

<a id="exemple-break"></a>
**Un BREAK n'y est pas**, aucun des deux arbres n'en ayant. Les mêmes parties en portent un ailleurs, chez *hanako_control_bbg* : `Hanako → Hanako`, dont la ligne est de jouer *Alt Cunningham*, value 38. Ce début s'écrirait :

```json
{"answer": "weighed", "campaigns": ["7b719fc7d0c8"], "games": 2, "wins": 1,
 "line": ["hanako-arasaka-daughter-of-the-emperor", "hanako-arasaka-daughter-of-the-emperor",
          "alt-cunningham-soulkiller-architect"],
 "outcomes": {"held": {"games": 1, "wins": 1, "value": {"total": 38, "inWins": 38},
                       "counter": {"games": 1, "none": 0, "cards": [{"card": "mantis-blades", "games": 1},
                                   {"card": "sketchy-ripper", "games": 1}, {"card": "zetatech-faceplate", "games": 1}]}},
              "drifts": [],
              "break": {"games": 1, "wins": 0, "counter": {"games": 1, "none": 1, "cards": []}},
              "gameOver": {"games": 0, "wins": 0, "counter": {"games": 0, "none": 0, "cards": []}}}}
```
