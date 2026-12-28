# Le playbook de Cyberpunk TCG — le contrat d'un play

<a id="play"></a>

Un play est **une suite de deux à quatre cartes liées qu'une campagne a fait découvrir** : *River Ward*, puis *Zetatech*. Il appartient à ses cartes : tout deck qui les a peut le jouer. Ce document dit ce qu'on en
écrit, avec [un exemple](#exemple). Ce qu'il vaut n'y est pas : son [poids](#poids) dépend du deck et de l'adversaire, et va dans le playbook de chaque liste, dont le contrat vient avec
[E17/1.3](../../../../../docs/tasks/cyberpunk/E17-playbook/1.3-le-contrat-d-un-playbook.md).

Il sort de l'[ADR 0927](../../../../../docs/adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) (DRIFT et BREAK), de
l'[ADR 0928](../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) (ce qu'est un play, où il vit) et de
l'[ADR 0929](../../../../../docs/adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) (l'arbre). **Rien ne l'écrit encore** : la dérivation est
[E17/3.1](../../../../../docs/tasks/cyberpunk/E17-playbook/3.1-la-bibliotheque-des-plays-derivee.md).

- **Les schémas**, en version `1.0` : [`Play.schema.json`](../../Resources/Schema/Play.schema.json) pour un play, [`PlayLibrary.schema.json`](../../Resources/Schema/PlayLibrary.schema.json) pour [le fichier](#bibliotheque) qui
  les porte tous.
- **L'exemple** : [`plays-example.json`](plays-example.json).

<a id="porte"></a>
## Ce qu'un play porte

| Clef | Ce qu'elle dit |
|---|---|
| `cards` | [son identité](#identite) : ses cartes, dans l'ordre de jeu |
| `start` | [son début](#arbre) : les mêmes sans la dernière |
| `drifts` | [ses dérives](#derives) : les autres cartes qui ont suivi ce début |
| `lifecycle` | [où il en est](#cycle) : découvert, ou écarté avec son motif |
| `provenance` | [les campagnes](#provenance) dont il sort |
| `conditions`, `abandonWhen`, `afterBreak` | [trois points d'extension](#extensions), vides |

Toutes sont requises, et aucune autre n'est admise.

<a id="identite"></a>
### Son identité : ses cartes

**Un play est nommé par ses cartes, dans l'ordre où elles se jouent, et par rien d'autre** : ni numéro, ni titre, ni deck. C'est [l'identité d'une combo](../engine/combos.md#suite), et un play en est toujours une ; une suite
[hors du graphe](../engine/combos.md#hors-graphe) n'en est pas un. `River Ward → Mantis Blades` et `Mantis Blades → River Ward` sont deux plays.

**Quels decks y ont accès** se demande aux listes, [comme pour une combo](../engine/combos.md#acces) : un exemplaire de chaque carte suffit, et rien n'est stocké.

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
  *River Ward*, donc `followed` ne la nomme pas ; *Pepe Najarro* suit *Jackie Welles*, mais la limite a écarté cette suite.
- **Une dérive n'est donc pas toujours un play** : `Jackie Welles → Pepe Najarro` a été vu et n'est pas au livre. Le play qu'elle nomme se cherche, il peut manquer.
- **`[]` dit qu'aucune autre branche n'est connue**, pas qu'il n'y en a aucune.
- **Un DRIFT n'est pas un échec** : il peut être subi, sur un contre, ou choisi, pour une meilleure value. Le play ne dit pas lequel, et rien ici ne le sait.

Un BREAK n'a pas de clef : c'est une partie où plus rien n'a suivi le début. Il se compte, donc il va [avec les poids](#poids).

<a id="cycle"></a>
### Son cycle de vie

| `lifecycle.state` | Ce que cela dit | Ce qui l'écrit |
|---|---|---|
| `discovered`, découvert | il est au livre : la découverte suffit, personne n'a à le valider | la dérivation |
| `discarded`, écarté | Raulnet l'a écarté, `reason` dit pourquoi ; il reste dans la bibliothèque et sort des playbooks | le fichier des plays écartés ([E17/3.3](../../../../../docs/tasks/cyberpunk/E17-playbook/3.3-un-play-ecarte.md)) |

- **La liste est fermée** : un autre état est refusé, comme un écart sans motif ou un play découvert qui en porte un.
- **L'état vaut pour tous les decks.** Un écart limité à une liste n'est pas ici : c'est une affaire de son playbook.
- **Écarter un play n'écarte que lui** : ses suites restent, et ses voisins gardent sa carte dans leurs dérives. L'adversaire ou le hasard peut toujours y mener.

<a id="provenance"></a>
### Sa provenance

- **`enteredBy`** : la campagne qui l'a fait entrer, la première, dans l'ordre de `campaigns`, à l'avoir gardé parmi ses combos.
- **`weighedBy`** : celles qui ont écrit sa ligne, à l'un ou l'autre des deux sièges, celle qui l'a fait entrer comprise.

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

Un play peut être fort contre un adversaire et faible contre un autre : aucun nombre de parties, de victoires ou de value n'est donc sur lui, et le schéma en refuse. Vont dans le playbook d'une liste, par signature adverse et par
position : la ligne, les parties, les victoires, la value, et les issues, tenue, DRIFT ou BREAK, avec leur contre.

<a id="bibliotheque"></a>
## La bibliothèque : un seul fichier

Tous les plays sont dans `src/Plugin/CyberpunkTCG/Resources/Plays/library.json`, suivi par git. **Il n'existe pas encore** : la commande d'[E17/4.1](../../../../../docs/tasks/cyberpunk/E17-playbook/4.1-la-commande-qui-derive-le-livre.md) l'écrira.

| Clef | Ce qu'elle porte |
|---|---|
| `format` | `1.0`, la version du fichier et des plays qu'il porte |
| `fingerprint` | l'empreinte du contenu : SHA-256 de `{format, campaigns, plays}`, dans cet ordre |
| `campaigns` | [les campagnes citées](#campagnes), dans l'ordre où elles ont été stockées |
| `plays` | les plays, dans l'ordre de `cards`, carte par carte, par octets, le plus court d'abord quand l'un commence l'autre |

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

<a id="taille"></a>
### Sa taille, estimée

**Rien n'est mesuré : aucune bibliothèque n'existe.** Le nombre de plays vient de la campagne n° 12 de la base de développement (*yyr_river* contre *hanako_control_bbg*, `mcts` des deux côtés, 104 parties, limite 100), leur poids des mêmes
combos écrites dans cette forme.

| Mesuré sur cette campagne | *yyr_river* | *hanako_control_bbg* |
|---|---:|---:|
| Combos écrites, première position puis seconde | 270, 279 | 331, 316 |
| Différentes, sur les deux positions | 452 | 513 |
| Octets par play, une campagne citée | 474 | 474 |
| Octets par play, vingt campagnes citées | 778 | 778 |

| Pour dix listes, sept signatures, deux positions | Plays | Taille |
|---|---:|---:|
| au moins : chaque liste garde les mêmes combos contre toutes les signatures | 5 000 | 2 à 4 Mo |
| au plus : aucune combo ne revient d'un matchup, d'une position ou d'une liste à l'autre | 46 000 | 22 à 36 Mo |

- **L'écart est large parce qu'une seule campagne existe.** D'une position à l'autre, 35 à 42 % des combos se retrouvent. Une limite à 200 doublerait au plus.
- **Les dérives sont un peu sous-comptées** : 3,7 par play, lues des seules suites écrites, puisque cette campagne n'a pas d'issues.
- **Un seul fichier reste recommandé** : un par play en ferait des milliers, et un arbre s'y lirait en plusieurs ouvertures. Si la dérivation mesure plus d'une dizaine de Mo, l'unité à couper est l'arbre : un fichier par première carte.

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
- **celui de *Jackie Welles***, joué par l'adversaire : trois plays, dont chacun nomme deux dérives, *Jacked-In Voodoo Boy* et *Pepe Najarro*, qui ne sont pas au livre.

**Le motif de l'écart y est inventé** : personne n'a écarté `River Ward → Mantis Blades → Mantis Blades`. Tout le reste se relit dans `combos-example.json` et [`starts-example.json`](../engine/starts-example.json), ce que
`PlaysExampleTest` fait.
