# Le playbook de Cyberpunk TCG — le contrat d'un play et celui d'un playbook

<a id="play"></a>

Un play est **une suite de deux à quatre cartes liées qu'une campagne a fait découvrir** : *River Ward*, puis *Zetatech*. Ce peut être aussi [un counter](#categorie), d'une seule carte ou de plusieurs. Il appartient à ses cartes : tout deck qui les a peut le jouer. Ce document dit ce qu'on en
écrit, avec [un exemple](#exemple). Ce qu'il vaut n'est pas sur lui : son [poids](#poids) dépend du deck et de l'adversaire, et va dans [le playbook de chaque liste](#playbook).

Il sort de l'[ADR 0927](../../../../../docs/adr/0927-un-plan-une-chaine-ou-une-combo-qui-change-en-route-est-un-drift-interrompu-sans-chemin-valide-un-break.md) (DRIFT et BREAK), de
l'[ADR 0928](../../../../../docs/adr/0928-le-play-de-cyberpunk-est-la-suite-qui-creuse-le-plus-de-value-il-vit-dans-une-bibliotheque-et-se-pese-par-matchup.md) (ce qu'est un play, où il vit) et de
l'[ADR 0929](../../../../../docs/adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md) (l'arbre). [Une commande](#deriver) dérive la bibliothèque, son index et les playbooks des campagnes stockées, [une autre](#lire) les montre et [deux routes](#api) les servent. **Un livre d'essai est publié** : [ses tables](book.md) et [ce qu'il ne dit pas](#limites-du-livre).

- **Les schémas**, en version `1.2` pour un play et sa bibliothèque, `2.3` pour un playbook : [`Play.schema.json`](../../Resources/Schema/Play.schema.json) pour un play, [`PlayLibrary.schema.json`](../../Resources/Schema/PlayLibrary.schema.json) pour [le fichier](#bibliotheque) qui
  les porte tous, [`Playbook.schema.json`](../../Resources/Schema/Playbook.schema.json) pour [le playbook d'une liste](#playbook).
- **[L'index des plays](#index-des-plays)**, qui les range sous leurs cartes, a le sien, en `1.0`, et [son exemple](#exemple-index). [Une lecture](#lire-index) dit ce que des cartes données ouvrent.
- **[Le parcours d'un siège](#parcours)**, la suite des plays d'une partie, est une part de [la synthèse](../engine/synthesis.md#versions), avec [son exemple](#exemple-parcours). Les plans d'une liste en sortent.
- **[Un plan de jeu](#plan)**, la suite des plays qu'une liste vise dans le temps, est une part de son playbook, avec [son exemple](#exemple-plan). [La dérivation](#plans-derives) l'écrit pour une liste dont une campagne a relevé le parcours.
- **[La main de départ](#main)**, le poids de chaque carte dans une main et la réponse au mulligan qui s'en calcule, est une autre part du playbook, avec [son exemple](#exemple-main). [La dérivation](#main-derivee) l'écrit pour une liste dont une campagne a relevé la main de départ, et [`Mulligan`](#calcul-main) calcule la réponse. [Une commande](#confronter) la confronte aux parties.
- **Le fichier tenu à la main**, [les plays écartés](#ecarter), a le sien.
- **Les exemples** : [`plays-example.json`](plays-example.json), en `1.0` ; [`library-example.json`](library-example.json), en `1.2`, [avec ses liens](#exemple-chaines) ; et [un playbook](#exemple-playbook) avec sa bibliothèque, dérivés d'une vraie campagne courte.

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

**Le playbook pèse les deux catégories** : [une chaîne](#pese) par sa value, avec ce que ses cartes ont pris à côté, et [un counter d'une seule carte](#pese-counter) forme par forme.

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
| `discarded`, écarté | Raulnet l'a écarté, `reason` dit pourquoi ; il reste dans la bibliothèque et sort des playbooks | [le fichier des plays écartés](#ecarter) |

- **La liste est fermée** : un autre état est refusé, comme un écart sans motif ou un play découvert qui en porte un.
- **L'état vaut pour tous les decks.** Un écart limité à une liste n'est pas ici : il est [dans son playbook](#ecart-local).
- **Écarter un play n'écarte que lui** : ses suites restent, et ses voisins gardent sa carte dans leurs dérives. L'adversaire ou le hasard peut toujours y mener.

<a id="ecarter"></a>
#### Écarter un play

**Un seul fichier du livre s'écrit à la main**, [`Resources/Plays/discarded.json`](../../Resources/Plays/discarded.json), au schéma [`DiscardedPlays.schema.json`](../../Resources/Schema/DiscardedPlays.schema.json) en `1.0`. Il est vide aujourd'hui. Un écart, inventé ici :

```json
{
  "format": "1.0",
  "discarded": [
    {
      "cards": ["viktor-vektor-sit-down-and-relax", "mantis-blades"], "links": [{"from": 1, "to": 0, "form": "equipped"}],
      "lists": "all",
      "reason": "Trop lent : il se joue une fois la partie décidée."
    }
  ]
}
```

1. **`cards` et `links` se copient-collent** depuis la ligne du play dans la bibliothèque, que [la table](#lire) donne, où ces deux clefs sont les premières : un play est nommé par [les deux](#identite), et rien n'est à retaper. L'ordre des liens ne compte pas.
2. **`lists` dit pour qui**, et s'écrit toujours : `"all"`, tous les decks, ou des listes, `["yyr_river", "yyr"]`. L'écart va alors dans [la bibliothèque](#cycle) ou dans [le playbook de chaque liste](#ecart-local).
3. **`reason` dit pourquoi**, recopié là où va l'écart.

Puis [le livre se redérive](#deriver). **Retirer l'écart fait revenir le play**, à l'octet près, sur les mêmes campagnes.

**Une erreur arrête tout, et le message nomme chacune de celles qu'il voit** : passée sous silence, elle laisserait au livre un play que son auteur croit écarté.

| Quand | Ce qui est refusé |
|---|---|
| à la lecture, par [`DiscardedPlaysFile`](../../Playbook/DiscardedPlaysFile.php) | un fichier absent ou mal formé, une clef oubliée, inconnue ou écrite deux fois, un motif blanc, une carte que rien ne lie, une liste qui n'existe pas ou n'a pas les cartes, un play écarté deux fois pour la même liste |
| à [la dérivation](#derivee), par [`DiscardedPlays`](../../Playbook/DiscardedPlays.php) | un play que la bibliothèque n'a pas, écarté pour tous ou pour une liste ; si ses cartes y sont, liées autrement, le message donne leurs liens |
| au [playbook](#playbook-derive), par `StoredDeckPlaybooks` | une bibliothèque dérivée avec d'autres écarts pour tous |

- **Une bibliothèque tirée de moins de campagnes, ou d'un autre scénario, peut ne plus avoir un play écarté** : il faut alors retirer l'écart pour la dériver. Ajouter des campagnes n'en fait jamais sortir un.
- **Un counter d'une seule carte s'écarte avec toutes ses formes**, `"links": []`.
- **La [seconde passe](../study/playbook/README.md#passes) ne nomme plus un play écarté pour tous.** Écarté pour une liste, il lui est encore nommé.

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

Tous les plays sont dans `src/Plugin/CyberpunkTCG/Resources/Plays/library.json`, suivi par git. [La commande](#deriver) l'écrit. Le premier est [publié](#livre).

| Clef | Ce qu'elle porte |
|---|---|
| `format` | `1.2`, la version du fichier et des plays qu'il porte ; `1.1`, sans liens, et `1.0`, sans catégorie non plus, restent valides |
| `fingerprint` | l'empreinte du contenu : SHA-256 de `{format, campaigns, plays}`, dans cet ordre |
| `campaigns` | [les campagnes citées](#campagnes), dans l'ordre où elles ont été stockées |
| `plays` | les plays, dans l'ordre de `cards`, carte par carte, par octets, le plus court d'abord quand l'un commence l'autre ; à cartes égales, dans celui de `links` |

- **Un play par ligne**, comme dans l'exemple : un diff montre les plays qui entrent, sortent ou changent.
- **Une empreinte se prend sur le JSON compact**, sans espace, accents et barres obliques écrits tels quels, les clefs dans l'ordre de leur tableau dans ce document ou, pour un play, dans celui de [sa table](#porte).
- **La bibliothèque se redérive entière.** Rien n'y est saisi à la main : le motif d'un écart vient [de son fichier](#ecarter).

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
- **Toutes les autres sont lues, même celles [qu'aucun playbook ne lit](#choix-campagnes)** : un play découvert une fois ne sort pas du livre quand une liste est rejouée.
- **[Les plays écartés pour tous](#ecarter)** y restent, à l'état `discarded` ; `PlayLibrary::of()` les demande toujours, pour qu'on ne puisse pas les oublier.
- **Les mêmes campagnes, dans le même ordre, et les mêmes écarts donnent le même fichier**, à l'octet.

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

- **Un seul fichier suffit** : une dizaine de Mo demanderait environ quinze mille plays. Au-delà, l'unité à couper est l'arbre, un fichier par première carte.
- **À 200 tirages, [le livre publié](#livre)** a 3 032 plays et 1,86 Mo, soit 613 octets par play. Il a 64 arbres ; le plus gros, *Dexter*, a 220 plays. Les liens en font 13 %, `otherLinks` moins de 1 % : 192 plays en ont.
- **Le premier livre**, le 2026-12-30, dix campagnes d'une graine et 800 parties : 996 plays et 0,54 Mo, soit 541 octets par play, 60 % de plays de plus qu'à 5 tirages au même volume. Les cinq campagnes ajoutées depuis, 6 480 parties, en ont découvert 2 036 autres.
- **La dériver** de ces 32 campagnes prend une seconde, et PHP monte à 105 Mo.

<a id="index-des-plays"></a>
## L'index des plays, par leurs cartes

**Une carte mène à des pools de cartes, un pool de cartes mène à un pool de plays**, d'ordres et d'intentions différents ([ADR 0963](../../../../../docs/adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)).
Des cartes en main et sur le board, on arrive ainsi aux plays qu'elles permettent, sans relire toute la bibliothèque.

[`PlayIndex`](../../Playbook/PlayIndex.php) le tire de la bibliothèque seule, sans campagne et sans rien changer en elle : la même bibliothèque donne le même fichier, à l'octet. [La commande du livre](#deriver) l'écrit. Ce qu'il porte est décidé par l'[ADR 0964](../../../../../docs/adr/0964-les-sept-lectures-du-contrat-de-l-index-des-plays-sont-validees-ce-qu-une-chaine-rapporte-se-releve-a-part.md). Son schéma est [`PlayIndex.schema.json`](../../Resources/Schema/PlayIndex.schema.json), en `1.0`. Il vit dans un fichier à part, `Resources/Plays/index.json`, suivi par git.

| Clef | Ce qu'elle porte |
|---|---|
| `format` | `1.0` |
| `library` | l'empreinte de [la bibliothèque](#bibliotheque) dont il sort ; une autre dit qu'il est à redériver |
| `cards` | [le premier niveau](#index-carte) : chaque carte d'un play, `card`, et ses pools, `pools` |
| `pools` | [le second niveau](#index-pool) : chaque pool, `cards`, et ses plays, `plays` |

<a id="pool"></a>
### Un pool de cartes

**Un pool est l'ensemble des cartes d'un play, chacune une seule fois**, écrites dans l'ordre des octets. Cet ordre ne dit rien du jeu : l'ordre de jeu est sur chaque play.

- **Il ignore les répétitions** : `River Ward → Zetatech → River Ward` est sous le pool de *River Ward* et *Zetatech*. Une carte répétée n'est pas toujours un second exemplaire : *River Ward* activé de nouveau en est un cas. [L'accès d'une liste](../engine/combos.md#acces) ne compte pas non plus les exemplaires, donc une liste qui a les cartes d'un pool a accès à tous ses plays.
- **Un play est sous un pool et un seul**, celui de toutes ses cartes. `River Ward → Zetatech → Mandibular Upgrade` n'est pas sous le pool de *River Ward* et *Zetatech*.
- **Une carte seule est un pool quand elle suffit à un play** : un counter d'une carte, ou une chaîne qui ne joue qu'elle, plusieurs fois. *Judy Álvarez* et *Valentino Street Racer* sont aujourd'hui les deux cas du second.
- <a id="pool-adresse"></a>**Il est nommé par ses cartes, et par rien d'autre**, comme un play l'est par ses cartes et ses liens. Si une adresse en a besoin, ce sera l'empreinte de ce nom, calculée [comme celle d'un play](#adresse) sur ses cartes séparées d'une espace, et écrite dans aucun fichier.

<a id="index-carte"></a>
### D'une carte vers ses pools

Tous les pools où la carte entre, elle seule comprise quand c'en est un, chacun écrit par ses cartes : on voit aussitôt avec quoi elle se joue. Une carte qui n'est dans aucun play n'est pas dans l'index.

<a id="index-pool"></a>
### D'un pool vers ses plays

Tous les plays de la bibliothèque faits de ces cartes et d'aucune autre. Chacun porte `cards`, dans l'ordre de jeu et avec ses répétitions, `links`, et [`intention`](#intention). Les deux premières [le nomment](#identite) : le reste se lit dans la bibliothèque, ou dans le playbook d'une liste pour son poids.

- **Un play écarté pour tous n'y est pas**, comme dans les playbooks. Un pool qui n'a plus de play disparaît, et une carte qui n'a plus de pool aussi.
- **Un play écarté pour une liste seulement y reste** : l'index vaut pour tous les decks. Qui joue cette liste lit l'écart [dans son playbook](#ecart-local).
- **L'ordre** : les plays sont dans celui de la bibliothèque ; les pools, carte par carte, le plus court d'abord quand l'un commence l'autre ; les cartes, par octets.

<a id="intention"></a>
### L'intention d'un play

**« Intention » est le mot de Raulnet. L'index y écrit ce que la bibliothèque porte** : [la catégorie](#categorie) du play, et pour un counter sa forme et ses cibles, recopiées d'elle. `null` dit que la bibliothèque n'a pas de catégorie pour ce play.

- **Ce sont des faits relevés, pas un but** : `counter` dit qu'une de ses cartes a pris quelque chose à l'adversaire dans une partie au moins, jamais qu'on l'avait joué pour cela.
- **Cela sépare les counters des chaînes, et les counters entre eux.** `River Ward → Mandibular Upgrade` a deux plays : posée sur *River Ward*, une chaîne ; jouée par lui, une chaîne et un counter qui défend les Gigs.
- **Cela ne sépare pas deux chaînes.** Les dix-sept plays de *River Ward* et *Zetatech* ont tous la même intention, `chain`. Sur [le livre publié](#livre), 698 pools ont plusieurs plays : 373 ont plusieurs intentions, 325 une seule, et dans 248 de ceux-là, soit 740 plays, elle ne dit que `chain`.
- **Ce qui manque est ce qu'une chaîne rapporte à son siège** : des €$, des cartes, des Gigs ou de la Power, les quatre relevés de [sa value](../engine/combos.md#chiffrer). Cela dépend de l'adversaire, donc ce n'est pas dans l'index : [le poids d'une chaîne](#pese) le porte, dans le playbook d'une liste rejouée par la seconde passe. Le texte des cartes ne le remplace pas : les plays d'un même pool ont les mêmes cartes.

<a id="pool-approche"></a>
### Un pool complet, un pool approché

Pour des cartes données, celles d'une main et d'un board :

| Le pool est | Quand | Ce qui se dit |
|---|---|---|
| **complet** | toutes ses cartes y sont | rien ne manque |
| **approché** | une au moins y est, une au moins manque | **les cartes qui manquent, nommées**, sans seuil ni note |

Un pool dont aucune carte n'est là n'est pas approché. Cette réponse se calcule quand on la demande : elle n'est pas dans le fichier. La chance de piocher ce qui manque est [celle d'une croyance de plan](#croyance).

<a id="lire-index"></a>
[`PlayPools`](../../Playbook/PlayPools.php) la donne, sans base : construit une fois de l'index, il répond ensuite sans relire aucun fichier.

```php
$pools = new PlayPools($book->index());   // BookReader : refusé si l'index ne sort pas de la bibliothèque écrite
$pools->of(['river-ward-detective-on-the-hunt', 'zetatech-faceplate']);
// ['complete' => [['cards', 'plays'], …], 'approached' => [['cards', 'missing', 'plays'], …]]
```

- **Une seule carte se demande de même.** Une carte répétée compte une fois, et l'ordre ne compte pas.
- **Les deux listes sont dans l'ordre de l'index** : rien n'y est classé, pas même par le nombre de cartes qui manquent.
- **Une carte d'aucun play n'ouvre rien, et la réponse ne le dit pas** : un nom mal écrit se lit de même. Qui reçoit un nom d'un humain le vérifie avant.

**Un pool complet ne dit pas qu'un de ses plays peut être joué** : le play peut demander un second exemplaire, un ordre que le board ne permet plus, ou des €$. L'index mène aux plays, il ne juge pas la position.

<a id="taille-index"></a>
### Sa taille, mesurée

**Le livre publié donne 1 597 pools pour 87 cartes et 3 032 plays, et le fichier pèse 1 313 292 octets**, dont 0,37 Mo pour le premier niveau. Les autres comptes sont dans [les tables du livre](book.md#index), réécrites avec lui. C'est moins que [la bibliothèque](#taille), 1,86 Mo. Le premier livre, le 2026-12-30, donnait 667 pools pour 85 cartes et 996 plays, en 395 693 octets.

| Où il s'écrit | Taille | Ce que cela demande |
|---|---:|---|
| **un fichier à part** | 1,31 Mo, dont 0,37 pour le premier niveau | rien d'autre ne change : c'est ce qui est fait |
| une clef de plus dans la bibliothèque | 3,17 Mo au lieu de 1,86 *(calculé)* | une bibliothèque `1.3`, d'une autre empreinte : les dix playbooks, qui la citent, sont à redériver des campagnes |

Nommer les plays et les pools par une empreinte de douze caractères ramènerait le fichier à 0,2 Mo environ, mais il ne se lirait plus sans la bibliothèque à côté.

<a id="exemple-index"></a>
### L'exemple

[`index-example.json`](index-example.json) est l'index du livre publié, réduit aux plays faits de *River Ward*, *Zetatech* et *Mandibular Upgrade* et d'aucune autre carte : quatre pools, trente-quatre plays. `IndexExampleTest` le refait depuis `library.json`. **Dans l'index entier, ces cartes ont plus de pools** : 60, 373 et 307.

| Pool | Plays | Ce qui s'y lit |
|---|---:|---|
| *Mandibular Upgrade* | 1 | une carte seule : un counter qui défend |
| *Mandibular Upgrade*, *River Ward* | 3 | deux plays de mêmes cartes, même ordre, deux liens, deux intentions ; un troisième repose la carte |
| les trois | 13 | onze ordres, une seule intention |
| ***River Ward*, *Zetatech*** | **17** | douze ordres, une seule intention |

**Les dix-sept** ; le rang des liens est compté de 0 :

| Ordre | Liens |
|---|---|
| `River Ward → Zetatech` | `1>0:equipped` |
| | `0>1:played` |
| `River Ward → Zetatech → River Ward` | `1>0:equipped 2>1:triggered` |
| | `0>1:played 2>1:triggered` |
| `River Ward → Zetatech → River Ward → River Ward` | `1>0:equipped 2>1:triggered 3>1:triggered` |
| | `0>1:played 2>1:triggered 3>1:triggered` |
| `River Ward → Zetatech → River Ward → Zetatech` | `1>0:equipped 2>1:triggered 3>0:equipped` |
| | `1>0:equipped 2>1:triggered 2>3:played` |
| | `0>1:played 2>1:triggered 2>3:played` |
| `River Ward → Zetatech → Zetatech` | `1>0:equipped 2>0:equipped` |
| `River Ward → Zetatech → Zetatech → River Ward` | `1>0:equipped 2>0:equipped 3>1:triggered 3>2:triggered` |
| `Zetatech → River Ward` | `1>0:triggered` |
| `Zetatech → River Ward → River Ward` | `1>0:triggered 2>0:triggered` |
| `Zetatech → River Ward → River Ward → River Ward` | `1>0:triggered 2>0:triggered 3>0:triggered` |
| `Zetatech → River Ward → River Ward → Zetatech` | `1>0:triggered 2>0:triggered 2>3:played` |
| `Zetatech → River Ward → Zetatech` | `1>0:triggered 1>2:played` |
| `Zetatech → River Ward → Zetatech → River Ward` | `1>0:triggered 1>2:played 3>0:triggered` |

<a id="index-un-geste"></a>
**Un même geste peut faire deux de ces plays.** Quand *River Ward* s'active et joue *Zetatech* sur lui-même, le moteur relève deux liens au même pas : *Zetatech* jouée par l'activation, et posée sur *River Ward*, à la fois où il a été appelé. S'il a été appelé trois tours plus tôt au plus, cela fait `0>1:played` et `1>0:equipped`, deux chaînes.
La partie de rang 3 de [`chains-example.json`](../engine/chains-example.json) le montre, au tour 1, pas 20. Les deux plays restent différents : payée de la main et posée sur lui, *Zetatech* ne fait que le second ; jouée par lui sur une autre carte, que le premier.

<a id="parcours"></a>
## Le parcours d'un siège : ses plays dans une partie

**Un parcours est la suite des plays qu'un siège a joués dans une partie**, dans l'ordre où ils commencent ([ADR 0930](../../../../../docs/adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md), [ADR 0963](../../../../../docs/adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)). Les lignes d'une synthèse ne disent pas quels plays vont ensemble ; le parcours le dit, et c'est de lui que sortira un plan de jeu.

**Le moteur le compte** quand une campagne [demande `journeys`](../engine/combos.md#nommer-parcours) ([E18/2.1](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.1-le-releve-du-parcours.md#livree), `native/cyberpunk/src/campaign/combos/journeys.rs`) : une clef facultative de plus, `journeys`, à côté de `chains` et de `counters` sous chaque siège, dans le format [`3.6`](../engine/synthesis.md#versions) de [`CampaignSynthesis.schema.json`](../../Resources/Schema/CampaignSynthesis.schema.json). Les synthèses d'avant restent valides.

<a id="pas"></a>
### Un pas, et comment on le reconnaît

**Un pas est [un pool](#pool) et [une intention](#intention)**, et non un play précis : les dix-sept plays de *River Ward* et *Zetatech* sont le même pas. Seuls les plays [nommés à la campagne](../engine/combos.md#nommer) sont reconnus, counters compris.

1. **Depuis chaque carte jouée, le play nommé le plus long** qui commence par elle. À longueur égale : la plus grande value, puis la fenêtre la plus courte, puis les cartes jouées le plus tôt.
2. **Un play dont toutes les cartes servent déjà à un play plus long n'est pas un pas.** Le début d'un autre n'est donc jamais écrit à part, ni le counter d'une carte qui est déjà dans une chaîne.
3. **Une carte peut servir à deux pas**, s'ils n'ont que quelques cartes en commun.
4. **Les pas se rangent par la place de leur première carte** dans l'ordre de jeu. Deux pas n'ont jamais la même.
5. **Le même pool avec la même intention ne fait qu'un pas par partie**, à sa première fois.

**Un counter d'une seule carte n'est un pas que s'il a agi** : la carte a pris ou interdit quelque chose à l'adversaire. Il commence au tour où elle est jouée et va jusqu'à son dernier acte.

<a id="ligne-parcours"></a>
### Ce que porte une ligne

| Clef | Ce qu'elle dit |
|---|---|
| `steps` | son identité : ses pas, chacun avec son `pool`, son `intention` et `startTurn`, la somme des tours propres où il commence |
| `games`, `wins` | les parties dont le parcours **commence par** ces pas |
| `value` | [la value](../engine/combos.md#chiffrer), du tour où le premier pas commence au dernier tour d'un de ses pas |
| `gap` | les tours entre ces deux-là |
| `opponentLists`, `examples` | comme sur [une chaîne](../engine/combos.md#identite) |
| `followed`, `interrupted`, `gameOver` | [ce qu'il est devenu](#issues-parcours) |

**Un début de parcours a sa ligne à côté de ses suites**, même s'il n'a qu'un pas. Tout est compté par signature adverse, position et siège, comme le reste de la synthèse. Pour une moyenne, on divise par `games`.

**L'ordre des lignes** est celui de leurs pas : le pool d'abord, puis l'intention, `null` avant les autres. `steps` garde l'ordre où ils ont été joués.

À côté des lignes (`rows`) :

- **`none`** compte les parties où aucun play nommé n'a été reconnu. Avec les lignes d'un seul pas, quand aucune n'est coupée, elles font toutes les parties de la position.
- **`named`** dit combien de plays étaient nommés. À zéro, `none` a toutes les parties : le relevé ne pouvait rien voir.
- **`others`** compte ce qui n'est pas écrit, par nombre de pas.

<a id="coupe-parcours"></a>
**La coupe** : `limit` lignes au plus, celui [des chaînes](../engine/combos.md#limite). Les parcours les plus joués d'abord, puis les plus courts, puis la plus grande value totale. Un début est au moins aussi joué que ses suites et plus court qu'elles : il est donc toujours écrit avec elles, sans ligne de plus. Un parcours a autant de pas que la partie en donne.

**L'adversaire est lu avec les mêmes plays nommés**, ceux de la liste étudiée. S'il a peu de cartes en commun avec elle, presque toutes ses parties sont dans `none`.

<a id="issues-parcours"></a>
### Les issues d'un début de parcours

[La liste fermée des débuts de chaîne](../engine/combos.md#issues), appliquée au dernier pas de la ligne. Sa fenêtre est celle d'une chaîne : elle [se ferme](../engine/combos.md#fermeture) à la fin du troisième tour propre après celui de sa première carte.

| Issue | Quand |
|---|---|
| `followed` | un autre pas a commencé avant la fermeture : une ligne par pas, avec la value du début et de ce pas |
| `interrupted` | la fenêtre s'est fermée sans autre pas, la partie continuant |
| `gameOver` | la partie s'est terminée avant la fermeture |

**`games` est la somme des trois.** Un pas peut commencer après la fermeture : la partie est alors dans `interrupted`, et aussi dans la ligne plus longue. Les parties d'une suite moins celles de `followed` disent combien de fois c'est arrivé. DRIFT et BREAK n'y sont pas nommés, [comme pour un début](#debut). Ce qui suit un BREAK est [plus bas](#suite-break).

<a id="nommer-parcours"></a>
### Les plays à nommer

**Des pools entiers, les plus joués d'abord** dans le playbook de la liste, ceux qui n'y ont jamais été joués ensuite. Un pool nommé à moitié ferait lire un pas absent là où le siège a joué un autre ordre. Les parties d'un pool sont la somme de celles de ses plays, tous adversaires et les deux positions confondus.

- **Un seul jeu de noms par série** : un parcours lu avec d'autres plays nommés est un autre parcours, et leurs parties ne s'additionnent pas.
- **Tous dans une seule campagne par liste.** [Deux clefs](../engine/combos.md#nommer-parcours) les portent : `plays` force aussi la ligne de la chaîne, 200 au plus, et `journeyPlays` ne sert que le parcours, sans limite. Les premiers pools vont dans `plays` ; dès qu'un pool n'y tient plus en entier, lui et tous les suivants vont dans l'autre.
- **Un counter d'une seule carte** va dans `journeyPlays` : il n'a pas de ligne de chaîne.
- **Le moteur ne connaît pas la bibliothèque** : l'intention de chaque play lui vient avec son nom.

<a id="exemple-parcours"></a>
### L'exemple

[`journeys-example.json`](journeys-example.json) : les trois parties de [`chains-example.json`](../engine/chains-example.json), *yyr_river* contre *hanako_control_bbg*, avec les trente-cinq plays de sept pools nommés. `JourneysExampleTest` le refait depuis les faits de ces parties, et le moteur le retrouve (`campaign-journeys-vector.json`).

| Partie | Pas, avec le tour où chacun commence | Issue du dernier |
|---|---|---|
| rang 0, gagnée | *River Ward*, *Zetatech* (1) | interrompu |
| rang 1, perdue | *Mantis Blades*, *River Ward*, *Zetatech* (1) ; *Live with the Aftermath*, *Royce* (3) ; *River Ward*, *Zetatech* (4) ; *Dexter*, *Live with the Aftermath* (5) ; *Live with the Aftermath* (6) | fini avec la partie |
| rang 3, gagnée | *River Ward*, *Zetatech* (1) ; *Meredith*, *Zetatech* (2) | interrompu |

**Sept lignes** : cinq pour la partie de rang 1, une par début. Celle de `River Ward, Zetatech` compte deux parties, 0 et 3, et une value de 34 en tout.

- **Une carte sert à deux pas** au rang 1 : la *Zetatech* du premier est aussi celle du troisième.
- **Le même pas n'est écrit qu'une fois** au rang 3, où *River Ward* et *Zetatech* font deux chaînes au tour 1.
- **Un play non nommé ne se voit pas** : *Royce*, seul, a fait un counter aux rangs 0 et 3. Nommé, il y serait le dernier pas.
- **L'adversaire n'a aucune ligne** : aucun des trente-cinq plays n'est dans son jeu.

<a id="suite-break"></a>
## La suite d'un BREAK : un nouveau plan, l'ancien rejoint

**Après un BREAK, deux faits se relèvent, jusqu'à la fin de la partie** ([ADR 0963](../../../../../docs/adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)) : le nouveau plan que le siège ouvre, et l'ancien, s'il est rejoint. Aucun n'empêche l'autre, et il n'y a pas de fenêtre.

**Le moteur les compte** quand une campagne [demande `after`](../engine/combos.md#demander-suite) ([E18/2.2](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.2-le-releve-de-la-suite-d-un-break.md#livree), `native/cyberpunk/src/campaign/combos/after.rs`) : une clef facultative de plus, `after`, dans `interrupted`, au format [`3.7`](../engine/synthesis.md#versions) de [`CampaignSynthesis.schema.json`](../../Resources/Schema/CampaignSynthesis.schema.json). Les synthèses d'avant restent valides.

<a id="ancien-plan"></a>
### L'ancien plan, et le tour du BREAK

| Où `after` est écrit | L'ancien plan | Son nom |
|---|---|---|
| sur [une ligne de parcours](#ligne-parcours) | les pas de cette ligne | un pool et une intention par pas |
| sur [un début de chaîne](../engine/combos.md#ligne-issue), dans `starts` | les cartes du début | ses cartes et leurs liens |

- **Le BREAK a lieu à la fin du tour où la fenêtre se ferme** sans suite : le troisième tour propre après celui de la première carte, [du début](../engine/combos.md#fermeture) ou [du dernier pas](#issues-parcours). Tout ce qui suit commence au tour d'après.
- **Un début joué plusieurs fois a son BREAK à la première**, et seulement si [aucune n'a eu de suite](../engine/combos.md#fois-suivie).
- **`after` est écrit dès qu'une partie est interrompue**, et absent sinon.
- **Les deux ont besoin des [plays nommés](#nommer-parcours)** : le nouveau plan est un pas du parcours. `after` ne se demande donc qu'avec `journeys`.

<a id="deux-faits"></a>
### Les deux faits

**Le nouveau plan, `opened`** : le premier pas du parcours qui commence après le BREAK et n'est pas l'ancien plan. `notOpened` compte les parties sans aucun.

**L'ancien plan rejoint, `rejoined`** : son premier retour. `notRejoined` compte les parties sans aucun.

| `from` | Sur une ligne de parcours | Sur un début de chaîne |
|---|---|---|
| `start`, **rejoint depuis sa première carte** | son premier pas est rejoué, tout entier | le début est rejoué, tout entier, avec les mêmes liens |
| `left`, **rejoint là où la ligne a été quittée** | une carte [se lie pour de vrai](../engine/combos.md#lien) à une carte du dernier pas ; ou ce dernier pas est rejoué, s'il n'est pas aussi le premier | une carte se lie pour de vrai à une carte du début |

- **Rejoué, c'est avec des cartes toutes jouées après le BREAK.** Une Legend activée de nouveau est [un nouveau play](../engine/combos.md#action).
- **`left` dit quelle carte**, `card`, et c'est tout ce que la synthèse sait : elle ne connaît [aucune ligne](../engine/combos.md#drift-break). Le playbook, qui la connaît, dira si cette carte était celle de la ligne.
- **De même, un plan de jeu dira si le nouveau pas était celui qu'il attendait.** Venu trop tard, ce pas est ici un nouveau plan ; pour le plan, c'est un retour sur sa ligne.
- **La même carte peut faire les deux retours** : `start` l'emporte. Et si elle se lie à l'ancien plan tout en commençant à rejouer le dernier pas, c'est le lien qui se lit : la value s'arrête à son tour.
- **De deux fois qui partent de la même carte**, on lit celle que [le parcours](#pas) lirait : la plus longue, puis la plus grande value.

**Chaque fait, à lui seul, fait toutes les parties interrompues** : les lignes d'`opened` et `notOpened`, ou celles de `rejoined` et `notRejoined`. Les deux ne s'additionnent pas entre eux.

<a id="ligne-suite"></a>
### Ce que porte une ligne

| Clef | Ce qu'elle dit |
|---|---|
| `pool`, `intention` | dans `opened`, le nouveau plan |
| `from`, `card` | dans `rejoined`, la façon ; `card` avec `left` seulement |
| `games`, `wins` | les parties, et celles que le siège a gagnées |
| `value` | [la value](../engine/combos.md#chiffrer) du tour qui suit le BREAK au dernier tour du nouveau pas ou du retour. L'attente et le pont y sont comptés |
| `gaps` | les parties par écart : 1 quand la première carte vient au tour qui suit le BREAK. Aucun maximum |
| `bridge` | dans `rejoined`, **le pont** : les cartes que le siège a jouées entre le BREAK et la première carte du retour, chacune avec ses parties, sans ordre. `none` compte les parties où il n'a rien joué |
| `afterOpened` | dans `rejoined`, celles de ces parties où le nouveau plan avait commencé avant |

<a id="meme-tour"></a>
**Un nouveau plan et un retour au même tour** : les deux faits s'écrivent, dans l'ordre où leur première carte a été jouée. `afterOpened` porte cet ordre. Si une seule carte commence les deux, le retour est premier.

<a id="une-seule-fois"></a>
### Le retour et « un même pas une seule fois »

**Le parcours n'écrit [un même pas qu'une fois](#pas) par partie, et cela ne change pas.** Un plan rejoué n'y a donc aucune ligne : c'est `rejoined` qui le dit.

- **Le retour se lit dans toutes les fois où un play nommé a été joué**, celles que le parcours ne garde pas comprises.
- **Le nouveau plan se lit dans le parcours.** Un pas déjà joué plus tôt n'est jamais nouveau : si le siège revient alors à un autre plan qu'il avait quitté, c'est la ligne de cet autre plan qui le dit.
- **Sur une ligne de parcours, `opened` est le pas suivant du parcours**, venu après la fermeture. Ses parties sont celles de la ligne plus longue d'un pas, moins celles de `followed` : `opened` y ajoute l'écart et la value.
- **Un counter d'une seule carte n'est rejoué que s'il a encore agi**, comme il n'est [un pas](#pas) que s'il a agi.
- **Un pas rejoué avant la fermeture ne compte nulle part** : il n'y a pas encore eu de BREAK, et il ne prolonge pas la fenêtre.

<a id="exemple-suite"></a>
### L'exemple

[`after-a-break-example.json`](after-a-break-example.json) : les trois vraies parties de [l'exemple du parcours](#exemple-parcours), et **une quatrième écrite à la main**, de rang 1000. Dans les vraies parties lues, aucun pas de deux cartes ou plus n'est rejoué depuis sa première carte. Cette partie montre donc la forme et ne prouve rien du jeu : aucune règle n'y a été vérifiée. Trois pools sont nommés, vingt plays. `AfterABreakExampleTest` refait tout depuis les faits, et le moteur le retrouve (`campaign-after-vector.json`).

L'ancien plan est *River Ward*, *Zetatech*, commencé au tour 1 ; son BREAK est à la fin du tour 4.

| Partie | Le nouveau plan | L'ancien plan |
|---|---|---|
| rang 0, gagnée | aucun | pas rejoint |
| rang 1, perdue | *Dexter*, *Live with the Aftermath*, écart 1, value −32 | rejoint là où il a été quitté : *Mantis Blades* sur *River Ward*, écart 1, value −23 ; pont : *Dexter*, *Live with the Aftermath* |
| rang 1000, écrite à la main | aucun | rejoint depuis sa première carte, écart 2, value +12 ; pont : *Johnny*, *Meredith* |

- **Au rang 1, les deux faits tombent au tour 5** : *Dexter* est joué avant *Mantis Blades*, donc le retour est compté dans `afterOpened`.
- **Au rang 3, le BREAK est plus loin** : *Meredith*, *Zetatech* a suivi au tour 2, et la fenêtre s'est fermée au tour 5. Au tour 6, *Cyberpsychosis* vise *Meredith* : la ligne de deux pas est rejointe là où elle a été quittée, écart 1, après *Bombus*, *Dexter* et *River Ward*.
- **La même partie, vue d'un début de chaîne, peut dire autre chose.** Au rang 1000, *River Ward* activé fait jouer une seconde *Zetatech* : c'est le même pool, donc le pas est rejoué. Mais le début `River Ward → Zetatech`, où elle est posée sur lui, n'a pas les mêmes liens : il est rejoint là où il a été quitté.
- **Une carte seule est aussi un début.** *Meredith*, jouée au tour 2 puis au tour 6 du rang 1000, est rejointe depuis sa première carte, écart 1, sans rien entre les deux.

<a id="playbook"></a>
## Le playbook d'une liste

**Ce que pèsent les plays pour une liste**, par [signature adverse](../engine/campaign.md#signature) et par position. Un fichier par liste, `Resources/Decks/{slug}.playbook.json`, suivi par git, au schéma
[`Playbook.schema.json`](../../Resources/Schema/Playbook.schema.json) en version `2.3`. [La commande](#deriver) les écrit.

| Clef | Ce qu'elle porte |
|---|---|
| `format` | [la plus petite version qui dit ce qu'il porte](#format-playbook) : `2.0` ; [`2.1`](#deux-un) avec `plans` ou `heldDrifts`, [`2.2`](#deux-deux) avec `hands`, [`2.3`](#deux-trois) avec ce que rapporte une chaîne |
| `fingerprint` | l'empreinte du contenu : SHA-256 de toutes les autres clefs, dans l'ordre de cette table, [en JSON compact](#bibliotheque) |
| `deck` | la liste, sa propre signature et ses trois Legends |
| `library` | l'empreinte de [la bibliothèque](#bibliotheque) dont il sort |
| `points` | [l'échelle](../engine/combos.md#chiffrer) de toutes ses values |
| `matchups` | les signatures adverses qu'une campagne a jouées ; sous `first` et `second`, la position de cette liste, les campagnes, avec leurs parties et leurs victoires |
| `plays` | [les plays](#pese) auxquels la liste a [accès](../engine/combos.md#acces), et leur poids |
| `starts` | [les débuts](#debut) de ces plays, d'une à trois cartes : leur ligne et leurs issues |
| `discarded` | [les plays écartés](#ecart-local) pour cette liste seule, avec leur motif |
| `plans` | [les plans de jeu](#plan) ; depuis la `2.1`, absente quand personne ne les a dérivés |
| `hands` | [la main de départ](#main) ; depuis la `2.2`, absente quand personne ne l'a dérivée |

- **Un play et un début sont nommés comme dans la bibliothèque**, par `cards` et `links`. C'est tout ce qu'il en recopie, et des campagnes, l'`id` seul. Le reste, dérives connues, provenance, budget, se lit dans la bibliothèque que `library` désigne. Une autre empreinte dit que les deux ne vont plus ensemble.
- **Les plays, les débuts et les écarts sont dans l'ordre de la bibliothèque**, un par ligne ; les signatures, dans l'ordre des octets.
- **Ce qui s'y ajoutera** sera une version mineure de plus.

<a id="format-playbook"></a>
**Un playbook écrit la version de ce qu'il porte, pas la dernière qui existe** ([`PlaybookFormat`](../../Playbook/PlaybookFormat.php)). Un playbook sans plans, ni mains, ni gains est donc en `2.1`, pour [`heldDrifts`](#drift-tenu) ; en `2.0` s'il n'a aucun début dont la ligne continue, ou s'il date d'avant. Et [`BookReader`](../../Playbook/BookReader.php) lit les quatre versions : un playbook en `2.3` se lit à côté des autres sans les redériver, pourvu qu'ils sortent de la même bibliothèque.

- **Ajouter une clef suffit** : la dérivation écrit `heldDrifts` toujours, `plans` quand elle a un parcours, `hands` quand elle a une main de départ, et la version suit. [La garde](#garde-playbook) refuse un `format` qui n'est pas celui du contenu.
- **La version ne dit pas tout** : en `2.3`, un poids peut n'avoir aucune des huit sommes, et `plans` ou `hands` manquer. Qui lit regarde la clef, jamais le numéro.

<a id="deux-zero"></a>
**Pourquoi `2.0`, et non `1.1`** ([ADR 0911](../../../../../docs/adr/0911-une-structure-versionnee-est-compatible-ou-change-de-version-majeure.md)). En `1.0`, `cards` nommait un play à elle seule. Depuis [les liens réels](#identite), plusieurs plays ont les mêmes cartes :
qui cherche un poids par ses cartes en trouverait un au hasard. La clef est restée, son sens a changé. Deux autres suivent : [un DRIFT](#debut) n'est plus « un par carte », et la value d'une ligne tenue a ses propres parties. Aucun fichier n'a jamais été écrit en `1.0`.

<a id="deux-un"></a>
**La `2.1` ne fait qu'ajouter** deux clefs facultatives, [`plans`](#plan) et, dans les issues d'un début, [`heldDrifts`](#drift-tenu). Ce qui lisait la `2.0` y trouve ses clefs au même sens, et les playbooks publiés restent valides tels quels. La dérivation écrit `heldDrifts` pour toute liste, et `plans` pour [une liste dont une campagne a relevé le parcours](#plans-derives) ([E18/3.1](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/3.1-les-plans-d-un-deck-derives.md#livree)).

<a id="deux-deux"></a>
**La `2.2` ne fait qu'ajouter** une clef facultative, [`hands`](#main). Les clefs de la `2.1` y gardent leur sens. La dérivation l'écrit pour [une liste dont une campagne a relevé la main de départ](#main-derivee) ([E18/3.2](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/3.2-le-poids-des-cartes-en-main-derive.md#livree)).

<a id="deux-trois"></a>
**La `2.3` ne fait qu'ajouter** huit clefs facultatives au poids d'une chaîne, [ce qu'elle rapporte](#pese). Les clefs de la `2.2` y gardent leur sens, et un playbook peut être en `2.3` sans `plans` ni `hands`. La dérivation l'écrit dès qu'un poids porte les huit sommes ([E18/2.6](../../../../../docs/tasks/cyberpunk/E18-plans-de-jeu-et-mulligan/2.6-ce-qu-une-chaine-rapporte-dans-le-playbook-et-son-etiquette.md#livree)) ; dans [le livre publié](#livre), *yyr_river* et *hanako_control_bbg* sont en `2.3`, et chaque poids de leurs chaînes les porte ; les huit autres sont en `2.1`.

<a id="reponses"></a>
### Trois réponses, jamais mêlées

« Que vaut ce play, pour cette liste, dans ce matchup ? »

| Réponse | Sa forme |
|---|---|
| **la liste n'y a pas accès** | il n'est pas dans `plays` |
| **aucune campagne n'a écrit sa ligne** | `{"answer": "unwritten"}`, sans aucun nombre : le schéma en refuse un |
| **il a été pesé, tant de parties** | `{"answer": "weighed", "campaigns": […], "games": 1, "wins": 1, "value": {"total": 16, "inWins": 16}, …}` |

- **`unwritten` n'est pas un poids nul** : le play a pu être joué, puis [écarté de la synthèse](../engine/combos.md#additionner), par sa limite ou faute de value. Son poids est inconnu.
- **`"games": 0` est un vrai zéro** : une campagne à qui [on l'a nommé](../../../../../docs/tasks/cyberpunk/E17-playbook/2.4-les-plays-nommes-a-une-campagne.md) ne l'a jamais vu jouer.
- **Chaque play a une ligne par signature de `matchups`, aux deux positions.** Une position que personne n'a jouée a `"campaigns": []`, et tout y est `unwritten`. Une signature absente se lit de même, pour tous les plays.
- **« Pas dans `plays` » se lit après deux questions** : le play est-il écarté, dans la bibliothèque ou dans `discarded` ? est-il bien dans la bibliothèque ? Sinon, il manque une carte à la liste. Écrire ici chaque play inaccessible
  recopierait la bibliothèque dans chaque playbook.

<a id="pese"></a>
### Ce que pèse une chaîne

`games`, `wins` et `value` sont ceux de [sa ligne](../engine/combos.md#ligne), lus dans [l'index](../engine/combos.md#index) ; `value.total / games` est sa value moyenne.

**`campaigns` nomme celles qui ont écrit sa ligne, et ses nombres n'additionnent qu'elles.** Un play peut avoir été gardé par une campagne du matchup et pas par une autre. Pour dire dans combien de parties il se joue, on divise donc
par les parties de ces campagnes-là, lues dans `matchups`.

À côté, sans rien classer :

- **[Les Units et les vols possibles](../engine/combos.md#units)**, `unitsGained`, `rivalUnitsGained`, `stealsGained`, `rivalStealsGained`. Ces clefs manquent dès qu'une des campagnes ne les a pas relevées : leur somme dirait moins que ce qui a été joué.
- **[Ce qu'elle rapporte](../engine/combos.md#gains)**, depuis la `2.3` : `eddiesGained`, `cardsGained`, `gigsGained`, `powerGained`, et les mêmes en `rival…`, les huit ou aucune ; une campagne les relève quand elle demande `gains`. Pesées par `points`, elles redonnent `value`, ce que [la garde](#garde-playbook) tient. **Elles manquent toutes dès qu'une des campagnes du poids ne les a pas relevées**, comme les Units : un même playbook peut donc avoir des poids avec et des poids sans. Ni une [issue](#debut), ni [un counter d'une seule carte](#pese-counter) ne les porte.
- **`counters`**, ce que ses cartes ont pris à l'adversaire, une ligne [par forme et par cibles](../engine/counters.md#deux-categories), avec les parties où c'est arrivé. Absente, aucun counter n'y a été fait : toutes les campagnes d'un playbook les comptent.

<a id="etiquette"></a>
### Ce qu'une chaîne apporte, et ce qu'elle coûte : l'étiquette

**Deux listes, pour un humain**, en vue d'un rapport de décision ([ADR 0966](../../../../../docs/adr/0966-ce-qu-une-chaine-rapporte-se-releve-en-huit-sommes-et-une-etiquette-pour-l-humain-dit-ce-qu-elle-apporte-et-ce-qu-elle-coute.md)). Elles se calculent des [huit sommes](../engine/combos.md#gains) d'un poids, donc par adversaire et par position. [`ChainLabel`](../../Playbook/ChainLabel.php) la calcule à la lecture, et trois lectures la montrent : [la page du livre](#livre), [la commande](#lire) et [l'API](#api).

- **« Apporte »** : ce qui fait monter la value. Le siège gagne, ou l'adversaire perd.
- **« Coûte »** : ce qui la fait baisser. Le siège perd, ou l'adversaire gagne pendant ce temps.

| Somme | Elle est positive | Elle est négative |
|---|---|---|
| `eddiesGained` | apporte : gagne des €$ | coûte : perd des €$ |
| `rivalEddiesGained` | coûte : laisse l'adversaire gagner des €$ | apporte : retire des €$ à l'adversaire |
| `cardsGained` | apporte : gagne des cartes | coûte : perd des cartes |
| `rivalCardsGained` | coûte : laisse l'adversaire gagner des cartes | apporte : retire des cartes à l'adversaire |
| `gigsGained` | apporte : gagne des Gigs | coûte : perd des Gigs |
| `rivalGigsGained` | coûte : laisse l'adversaire gagner des Gigs | apporte : retire des Gigs à l'adversaire |
| `powerGained` | apporte : gagne de la Power | coûte : perd de la Power |
| `rivalPowerGained` | coûte : laisse l'adversaire gagner de la Power | apporte : retire de la Power à l'adversaire |

<a id="etiquette-regle"></a>
**La règle**, sur le `total` de chaque somme :

1. **une somme non nulle fait une entrée**, dans une seule des deux listes ; une somme nulle n'en fait aucune ;
2. **ses points** sont le `total` sans son signe, multiplié par sa valeur dans `points` : 5, ou 1 pour la Power ;
3. **chaque liste va du plus grand au plus petit en points** ; à égalité, l'ordre est celui de la table, de haut en bas ;
4. **aucun seuil** : une Power gagnée s'y lit comme trente ;
5. **une liste peut être vide**, les deux aussi, quand les huit sommes sont nulles ou que personne n'a joué le play.

**Les points de « apporte » moins ceux de « coûte » font la value**, puisque [les huit sommes la font](../engine/combos.md#gains-garde).

- **Sans les huit sommes, pas d'étiquette** : un play [`unwritten`](#reponses), un poids pris sur une campagne qui ne les a pas relevées, ou un counter d'une seule carte n'en ont pas. Ce n'est pas une étiquette vide.
- **Huit zéros sans partie ne disent pas « n'apporte rien »** : une campagne a nommé le play, personne ne l'a joué. L'API sert l'étiquette vide à côté de `"games": 0` ; la page et la commande n'en montrent pas.
- **Elle n'est écrite dans aucun fichier dérivé**, ni dans un playbook, ni dans la bibliothèque, ni dans [l'index](#index-des-plays), et aucun schéma ne la prend. Ses mots et sa règle changent donc sans redériver.
- **Ni le moteur ni un siège ne la lit** : ils lisent les sommes.

<a id="etiquette-reserve"></a>
**« Coûte » ne dit pas que la chaîne en est la cause.** La value est [celle des tours, pas des cartes](../engine/combos.md#moments) : un Gig que l'adversaire vole pendant la fenêtre est dans « coûte », ce qu'une autre carte a fait piocher dans « apporte ». « Retire » et « laisse » ne disent pas mieux.

- **« Gagne » et « perd » se comptent contre la règle** : gagner des cartes, c'est en avoir reçu plus d'une par tour ; perdre des Gigs, avoir pris du retard sur un par tour, même sans vol.
- **« Perd des cartes » et « retire des cartes à l'adversaire » ne sortent jamais aujourd'hui** : on compte les cartes reçues, pas la main, et chaque tour en donne au moins une (8.6.4). Faire défausser l'adversaire ne s'y lit donc pas ; c'est dans [son counter](../engine/counters.md#cibles).
- **Une somme additionne des parties** : gagner un Gig dans l'une et en perdre un dans l'autre ne se lit pas.

<a id="exemple-etiquette"></a>
**L'exemple** est dans [`gains-example.json`](../engine/gains-example.json), à côté [des sept chaînes](../engine/combos.md#exemple-gains). Deux d'entre elles ont le même pool :

| Play | Value | Apporte | Coûte |
|---|---:|---|---|
| `River Ward → Zetatech`, posée sur lui | 38 | gagne des cartes (30), gagne de la Power (20), retire des €$ à l'adversaire (15), gagne des Gigs (15), retire des Gigs à l'adversaire (5) | laisse l'adversaire gagner des cartes (35), laisse l'adversaire gagner de la Power (12) |
| `Zetatech → River Ward`, déclenchée par lui | −19 | gagne des cartes (35) | perd des Gigs (15), laisse l'adversaire gagner des cartes (10), laisse l'adversaire gagner des Gigs (10), perd de la Power (6), perd des €$ (5), laisse l'adversaire gagner des €$ (5), laisse l'adversaire gagner de la Power (3) |

**À la main**, la première : 30 + 20 + 15 + 15 + 5 = 85, moins 35 + 12 = 47, font 38. Les deux 15 sont à égalité : les €$ passent avant les Gigs. Les points sont ceux des deux parties ensemble ; la seconde chaîne n'en a qu'une.

<a id="pese-counter"></a>
### Ce que pèse un counter d'une seule carte

Il n'a pas de `games` à lui : `{"answer": "weighed", "counters": […]}`, une ligne [par forme et par cibles](../engine/counters.md#identite), chacune avec ses `campaigns`, ses parties, `taken`, `value`, `unitsRemoved` et `stealsRemoved`. **La même partie peut être dans deux lignes** : la carte y a défendu puis attaqué, et leurs parties ne
s'additionnent pas. Une forme qu'aucune campagne n'a écrite n'y est pas : inconnue, pas nulle.

**`taken` classe un counter, `stealsRemoved` reste écrit à côté** ([ADR 0958](../../../../../docs/adr/0958-les-quatorze-lectures-du-playbook-d-un-deck-derive-sont-validees-un-counter-ne-se-limite-pas-a-un-vol-de-gig.md)). Le fichier, lui, garde l'ordre de la bibliothèque.

<a id="debut"></a>
### Un début, sa ligne et ses issues

**La ligne et les issues sont sur le début, pas sur le play** : c'est à un embranchement qu'on suit la ligne ou qu'on en sort, et le premier de tous est une seule carte, qui n'est pas une chaîne. Un counter d'une seule carte n'a pas de début.

- **`line`** est, parmi les plays de ce playbook qui commencent par lui, ou qui sont lui, celui dont **la value totale est la plus grande** dans ce matchup, écrit par ses cartes et ses liens. À égalité, le plus court, puis l'ordre des cartes et des liens. Un play jamais joué
  n'y prétend pas ; si aucun ne l'a été, `line` et `outcomes` valent `null`.
- **Elle se suit d'embranchement en embranchement** : si celle d'`A` est `A → B → C`, celle d'`A → B` aussi.
- **`outcomes` vaut `null` quand le début est déjà toute sa ligne** : le play est fini, il n'y a [ni DRIFT ni BREAK](../engine/combos.md#drift-break).

| `outcomes` | Ce qui s'est passé | `value` |
|---|---|---|
| `held`, la ligne est tenue | la branche suivante de la ligne est jouée dans [la fenêtre](../engine/combos.md#fermeture), même après une autre carte liée | celle du début et de cette carte, avec [ses propres `games`](#value-tenue) |
| `drifts`, un DRIFT par branche | cette carte, liée ainsi, a suivi la première, et la ligne n'a pas été tenue dans la fenêtre | celle de cette dérive |
| `break`, le BREAK | la fenêtre s'est fermée sans aucune carte liée | — |
| `gameOver` | la partie s'est terminée avant | — |

- **Leurs parties font celles du début**, leurs victoires aussi.
- **Un DRIFT que la ligne a toujours suivi n'est pas dans `drifts`** : il est dans [`heldDrifts`](#drift-tenu).
- **Un DRIFT s'écrit même quand il vaut plus que la ligne**, en moyenne : la ligne est la plus forte au total. Rien ne dit s'il a été subi ou choisi. Sa carte peut mener à une suite qui [n'est pas au livre](#derives).
- **La carte de la ligne, liée autrement, est un DRIFT** : c'est [une autre branche](#autres-liens), donc un autre play. Deux DRIFT peuvent donc avoir la même carte, chacun avec ses `links` ; ils ne partagent aucune partie, et qui veut les réunir les additionne.
- **`rivalTurn`**, sur un DRIFT, est sa part jouée [pendant le tour adverse](../engine/combos.md#noeud-adverse) ; absente, aucune. La ligne tenue n'en a pas : la synthèse ne le dit que de la première carte qui suit.
- **Les deux values ne sont pas prises à la même fois** : celle de la ligne à [la meilleure](../engine/combos.md#depart), celle d'un DRIFT à [la première suivie](../engine/combos.md#fois-suivie). L'écart penche un peu vers la ligne.

<a id="value-tenue"></a>
**La value d'une ligne tenue porte ses propres `games`.** Une campagne peut avoir écrit le début sans la chaîne qui le continue, que [la coupe](../engine/combos.md#limite) a laissée dehors. Elle dit quand même combien de fois la ligne a été tenue, pas ce qu'elle valait. La retirer du compte ferait croire la
ligne plus souvent tenue qu'elle ne l'est.

<a id="contre-playbook"></a>
**Chaque [contre](../engine/combos.md#contre) porte ses propres `games`, et c'est par elles qu'il se divise.** Le relevé s'arrête à la première carte qui suit, sans savoir ce qui vient après :

- **`held`** : seulement les parties où la carte de la ligne a suivi la première, donc parfois moins que l'issue, et parfois zéro ;
- **un DRIFT** : toutes celles où sa carte a suivi la première, celles où la ligne a été tenue ensuite comprises, donc parfois plus que l'issue. **C'est une approche** : la synthèse ne sépare pas les deux ;
- **`break`, `gameOver`** : celles de l'issue.

Une carte du contre qui a fait [un counter](../engine/combos.md#contre-marque) dans l'intervalle en porte la marque, `counters`.

<a id="drift-tenu"></a>
#### Le DRIFT que la ligne a toujours suivi

Une autre carte a suivi la première, puis la ligne a été tenue, dans toutes les parties. La ligne est alors comptée tenue, et il ne reste aucune partie à ce DRIFT. Sans rien de plus, **son contre serait perdu avec lui**.

**Règle, depuis la `2.1` : ce DRIFT et son contre s'écrivent**, dans `heldDrifts`, à côté de `drifts`.

| Clef | Ce qu'elle dit |
|---|---|
| `card`, `links` | la branche, nommée comme dans `drifts` |
| `games`, `wins`, `value`, `rivalTurn` | ceux de la branche entière : les parties où elle a suivi la première |
| `counter` | ce que l'adversaire a joué jusqu'à cette carte, sur ces mêmes parties |

- **Ces parties sont déjà dans `held`.** Elles ne s'ajoutent pas aux issues, dont la somme ne change pas.
- **Avec elle, les `games` de tous les contres d'un début font les parties du début** : ceux de la ligne tenue, des deux listes de DRIFT, du BREAK et de la fin de partie.
- **Pourquoi pas dans `drifts`, à zéro partie** : la `2.0` y promet une partie au moins, et qui la lit divise par ce nombre.
- **`[]` dit qu'il n'y en a aucun** ; la clef absente, que personne ne l'a écrite.

**Toute liste l'écrit, qu'elle ait [des plans](#plans-derives) ou non** ([`StartWeight`](../../Playbook/StartWeight.php), [ADR 0969](../../../../../docs/adr/0969-les-douze-lectures-du-contrat-d-un-plan-de-jeu-sont-validees.md)) : ses campagnes le portent toujours, sans parcours. Un playbook dérivé avant cette règle n'a pas la clef, et [la table des contres](book.md#contres) compte ce qui y manque.

<a id="playbook-derive"></a>
<a id="manque"></a>
### Comment il se dérive

[`DeckPlaybook`](../../Playbook/DeckPlaybook.php) prend une liste, une bibliothèque `1.2`, toutes les campagnes qu'elle cite et les écarts de cette liste ; [`StoredDeckPlaybooks`](../../Playbook/StoredDeckPlaybooks.php) les lit d'un scénario, une à une. **Les mêmes donnent le même fichier**, à l'octet.

- **La liste est le deck étudié d'une campagne, ou son adversaire quand il est seul sous sa signature.** À deux, la synthèse les compte ensemble et rien ne dit laquelle a joué quoi. Contre elle-même, elle n'est lue que du siège étudié.
- **Le poids d'une chaîne vient de [l'index](../engine/combos.md#index)** ; ses Units et ses counters, qui n'y sont pas, de la synthèse, comme les issues et les counters d'une seule carte. Un index qui n'est pas à jour arrête tout.
- **Chaque issue se lit de `starts` et de `suites`**, pour un début dont la ligne continue par la branche `B` :

| `outcomes` | Dans la synthèse |
|---|---|
| `held` | `followed` pour `B`, plus ce que chaque autre branche a dans `then` pour `B` ; sa value, dans la ligne de `suites` du début et de `B` |
| le DRIFT vers `N` | la ligne de `followed` pour `N`, moins sa ligne de `then` pour `B` : `games`, `wins`, `value`, `rivalTurn` |
| `break`, `gameOver` | `interrupted`, `gameOver` |

Un DRIFT dont il ne reste aucune partie n'entre pas dans `drifts` ; il [s'écrit à part](#drift-tenu).

<a id="choix-campagnes"></a>
**Une liste choisit ses campagnes** ([ADR 0977](../../../../../docs/adr/0977-les-trois-lectures-de-la-serie-rejouee-sont-validees-les-deux-listes-rejouees-se-derivent-de-leurs-seules-campagnes.md)), par une règle et jamais par un nom ou un numéro écrit à la main ([`CampaignChoice`](../../Playbook/CampaignChoice.php)). Une campagne de [la seconde passe](../study/playbook/README.md#passes) se reconnaît à ce qu'elle a demandé [le parcours](#parcours), `journeys`.

| La liste | Son playbook sort |
|---|---|
| a au moins une campagne de la seconde passe | de celles-là seules : ni ses autres campagnes, ni celles où elle était l'adversaire |
| n'en a pas | de toutes les siennes, et de celles où elle était l'adversaire, **jamais d'une seconde passe** |

- **Toute la liste sort du même choix** : poids, débuts, matchups et campagnes citées. Chaque poids d'une liste rejouée a donc [ses huit sommes](#pese), que la seconde passe demande toujours.
- **La première passe d'une liste rejouée ne lui sert plus.** Une autre liste, qui y était l'adversaire, la lit encore si elle a été étudiée à la même graine, donc dans la même série. Exemple : *yyr_river* est jouée aux graines 31 et 32, puis rejouée ; *gig_control_ggy*, étudiée à la graine 31, garde la première et pas la seconde. Rejouer une liste ne retire ainsi aux autres aucune partie de leur série.
- **Une seule graine suffit** : une seconde passe courte remplace une première passe plus longue.
- **Plusieurs secondes passes d'une liste s'additionnent**, comme [deux campagnes quelconques](#deux-campagnes) ; ce qui doit être pareil ne se compare qu'entre les campagnes choisies.
- **Un play nommé que personne n'a joué pèse un vrai zéro**, ses huit sommes à zéro comprises. Son nom seul ne le fait pas entrer dans la bibliothèque.
- **La bibliothèque, elle, lit [toutes les campagnes](#derivee)**, et son `weighedBy` peut nommer une campagne qu'aucun playbook ne cite.
- **Sans seconde passe, rien n'est laissé.** [`--dry-run`](#deriver) dit le choix, liste par liste.

<a id="deux-campagnes"></a>
**Deux campagnes du même matchup s'additionnent** si [ce qui doit être pareil](../engine/combos.md#additionner) l'est.

- **Sinon la dérivation refuse et nomme l'écart** : « Contre `bbg`, sous `first`, les campagnes … ne s'additionnent pas : `search` vaut … ». L'échelle des values, elle, est une pour tout le fichier.
- **Les mêmes parties ne comptent qu'une fois** : la campagne qui a le plus de graines reste, la première à égalité ; l'autre ne dit rien dans ce matchup. L'index fait ce choix chaîne par chaîne, le playbook pour tout le matchup.
- **Est refusée, avec son nom**, une campagne [qui n'entre pas dans la bibliothèque](#derivee), que celle-ci ne cite pas, qui manque, ou qui n'a pas compté [le contre](../engine/combos.md#demander-contre) : il se lirait comme un adversaire qui n'a rien joué.

<a id="garde-playbook"></a>
[`PlaybookGuard`](../../Playbook/PlaybookGuard.php) tient ce que le schéma ne sait pas dire, et la dérivation s'arrête si elle trouve quelque chose : les deux empreintes, l'ordre, des plays et des campagnes que la bibliothèque porte, les débuts, une ligne qui part de son début, et des issues qui font ses parties. Depuis la `2.3`, aussi : [un `format`](#format-playbook) qui est celui du contenu, les huit sommes ou aucune, et une value qu'elles redonnent. Avec [`heldDrifts`](#drift-tenu) : des contres qui font toutes les parties du début. Avec [`plans`](#plan) : [sa propre garde](#plan-garde). Avec [`hands`](#main) : [la sienne](#main-garde).

<a id="ecart-local"></a>
### Un écart limité à une liste

`discarded` porte les plays que Raulnet a écartés **pour cette liste**, dans [le fichier des plays écartés](#ecarter) ; [l'écart qui vaut pour tous les decks](#cycle) reste dans la bibliothèque. Dans les deux cas, le play sort de `plays` et ne peut plus être une ligne. **Ses suites y restent, et la ligne
peut passer par lui** ; son début aussi, tant qu'un autre play en part, et sa carte peut y figurer dans un DRIFT, puisque l'adversaire ou le hasard peut toujours y mener.

<a id="taille-playbook"></a>
### Sa taille, mesurée

Les dix listes, par [la commande de la série](../study/playbook/README.md#jouer), **à 5 tirages par décision au lieu de 200**, limite 100 :

| Campagnes | Parties | Plays au livre | Le plus petit | Le plus gros | Les dix |
|---|---:|---:|---:|---:|---:|
| dix, une graine | 800 | 622 | 0,04 Mo | 0,45 Mo | 2,1 Mo |
| et dix, trois graines | 3 200 | 1 243 | 0,07 Mo | 1,1 Mo | 4,9 Mo |
| et quatorze de la seconde passe | 4 320 | 1 461 | 0,14 Mo | 3,3 Mo | 12,4 Mo |

- **C'est la seconde passe qui pèse** : elle nomme les plays, donc presque chacun reçoit un poids dans chaque matchup, un vrai zéro compris. La part pesée passe de 15 à 83 %.
- **Les plus gros sont *yyr* et *yyr_river***, 3,3 et 3,2 Mo. Le second porte 699 plays et 181 débuts : les plays en font les quatre cinquièmes, le contre à peine 5 %. L'estimation d'avant, 5 à 7 Mo au plus, le mettait aux trois quarts.
- **Aucune coupe n'est proposée.** Dériver une liste prend 1,3 à 2,4 s et 200 Mo au plus, dont l'essentiel à relire les 34 campagnes.
- **À 200 tirages, les dix playbooks [publiés](#livre) pèsent 17,9 Mo**, et le livre entier, bibliothèque et index compris, 21,0 Mo. Le plus petit, *bbg_meta_2026*, en fait 0,23 ; le plus gros, *yyr_river*, 9,39, avec 1 366 plays et 420 débuts ; *hanako_control_bbg*, 3,60. [Leurs plans](#taille-plan) y comptent pour 2,2 et 2,3 Mo, [leurs mains](#main-taille) pour 0,25 et 0,21. Un Mo est ici un million d'octets.
- **Une liste que personne n'a rejouée grossit aussi**, sans un poids de plus : chaque play que la bibliothèque gagne et dont elle a les cartes y ajoute ses positions `unwritten`. *yyr* est passé de 0,57 à 1,36 Mo.
- **Le premier livre**, le 2026-12-30 : 3,4 Mo pour les dix, 0,12 pour le plus petit, 0,58 pour le plus gros, et 4,3 Mo en tout.

<a id="plan"></a>
## Un plan de jeu

**Un plan de jeu est une suite de plays dans le temps** ([ADR 0930](../../../../../docs/adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md)) : ce qu'une liste vise contre un adversaire, à une position, et à quel tour. Il est découvert, jamais écrit à la main : c'est [un parcours](#parcours) que des parties ont joué.

C'est une clef facultative d'un playbook, `plans`, depuis le format [`2.1`](#deux-un). [La dérivation](#plans-derives) l'écrit pour une liste dont une campagne a relevé [le parcours](#parcours) ; une autre liste n'a pas la clef.

| Clef de `plans` | Ce qu'elle porte |
|---|---|
| `named` | combien de plays étaient [nommés](#nommer-parcours), les mêmes dans toutes les campagnes citées |
| `matchups` | une ligne par signature du playbook, sous `first` et `second` [une réponse](#plan-reponse) |
| `generalist` | [le plan généraliste](#generaliste), sous `first` et `second` |

<a id="plan-reponse"></a>
### Ce qu'une position répond

`{"answer": "unwritten"}`, sans aucun nombre : aucune campagne n'y a relevé de parcours. Sinon `weighed`, avec :

| Clef | Ce qu'elle dit |
|---|---|
| `campaigns`, `games`, `wins` | les campagnes qui ont relevé les parcours, et leurs parties |
| `none` | celles où aucun play nommé n'a été reconnu |
| `plans` | [tous les plans](#combien-de-plans) écrits |
| `others` | ce que [la coupe](#coupe-parcours) a laissé dehors, par nombre de pas : `length`, et la somme des parties, `games` |

- **Seules comptent les campagnes dont la liste est le deck étudié** : [l'adversaire est lu avec les plays d'une autre](#coupe-parcours). Un play, lui, se pèse aussi du siège adverse : les parties d'un plan peuvent donc être moins nombreuses que celles de `matchups`.
- **Un plan absent n'a jamais été joué** si `others` n'a pas de ligne de sa longueur ; sinon, on ne sait pas.

<a id="ligne-plan"></a>
### Ce que porte un plan

| Clef | Ce qu'elle dit |
|---|---|
| `steps` | son nom : ses pas, chacun [un pool et une intention](#pas), avec `startTurn`, la somme des tours où il commence |
| `signatures` | dans le généraliste seulement : les adversaires contre qui il est écrit |
| `campaigns` | **sa provenance** : les campagnes qui ont écrit sa ligne. Ses nombres n'additionnent qu'elles |
| `games`, `wins`, `value`, `gap` | ceux [du parcours](#ligne-parcours) ; pour une moyenne, on divise par `games`, `startTurn` aussi |
| `examples` | trois parties au plus, campagne et rang, [à rejouer](../engine/campaign.md#le-rang) pour voir l'ordre des cartes |
| `line` | [sa ligne](#plan-ligne), ou `null` |
| `outcomes` | [ce qu'il est devenu](#plan-issues) |

La graine, l'adversaire et le budget d'une campagne se lisent [dans la bibliothèque](#campagnes), par son `id`.

**Un plan commence par un plan** : sans son dernier pas, il est écrit aussi. Un seul pas en est déjà un.

<a id="plan-ligne"></a>
### Sa ligne, et ses DRIFT mutuels

**La ligne d'un plan est le plan écrit, plus long, qui commence par lui et dont la value totale est la plus grande** ; à égalité le plus court, puis l'ordre des pas. `null`, aucun ne va plus loin. Elle se suit de pas en pas, comme [celle d'un début](#debut).

**Celle d'un début peut être ce début lui-même, celle d'un plan va toujours plus loin.** Un plan d'un pas est joué dans plus de parties que toutes ses suites : il aurait presque toujours la plus grande value, serait sa propre ligne, et n'aurait plus ni DRIFT ni BREAK.

**Tous les pas qui ont suivi un même plan sont des DRIFT mutuels** ([ADR 0929](../../../../../docs/adr/0929-deux-plays-de-meme-premiere-carte-sont-des-drifts-mutuels-et-un-drift-peut-etre-choisi-pour-une-meilleure-value.md)). La ligne en désigne un, les autres sont dans `drifts`. Ceux d'un plan se lisent donc sur le plan qu'il prolonge.

<a id="plan-issues"></a>
### Ses issues

| `outcomes` | Quand | Dans [le parcours](#issues-parcours) |
|---|---|---|
| `held` | le pas suivant de la ligne a commencé avant la fermeture de la fenêtre ; `null` sans ligne | `followed`, pour ce pas |
| `drifts` | un autre pas l'a fait, une ligne par pas | les autres `followed` |
| `break` | la fenêtre s'est fermée sans autre pas | `interrupted` |
| `gameOver` | la partie s'est terminée avant | `gameOver` |

**Leurs parties font celles du plan**, exactement : rien n'est approché ici.

- **Un plan sans suite a aussi son BREAK** : le siège n'avait plus de plan. C'est l'inverse d'un play fini, qui n'en a pas.
- **`after`, sous `break`, est [la suite d'un BREAK](#suite-break)**, avec les mêmes clefs et les mêmes comptes : le nouveau plan ouvert ou non, l'ancien rejoint ou non. Elle est absente sans BREAK, et dès qu'une des campagnes du plan ne l'a pas relevée.
- **`onLine: true` y est la seule clef de plus**, ce que la synthèse ne pouvait pas savoir. Sur une ligne d'`opened`, ce nouveau plan est le pas suivant de la ligne, venu trop tard : pour le plan, un retour sur sa ligne. Sur un retour `left`, `card` est une carte de ce pas ; cela ne prouve pas que le pas a été joué.
- **Aucun contre** : un parcours ne relève pas ce que l'adversaire a joué. Il se lit sur les débuts des plays.

<a id="combien-de-plans"></a>
### Combien de plans, et dans quel ordre

**Tous ceux que les campagnes ont écrits, de la plus grande value totale à la plus petite** ; à égalité le plus court, puis l'ordre des pas. Aucun nombre n'est choisi ici.

**Ce sont deux questions différentes.** La campagne coupe [par parties jouées](#coupe-parcours) : un plan est ce qui revient. Le playbook range par value ce qu'elle a gardé. Un parcours rare qui rapporte beaucoup peut donc être coupé avant d'être rangé, et `others` le compte.

- **Au volume du premier livre, rien ne serait coupé** : 4 parties par liste adverse et par position font environ 45 plans contre une signature de deux listes, sous une limite de 100.
- **Un plan court passe souvent devant ses suites**, puisqu'il a leurs parties en plus. On prend un plan, puis on suit sa ligne ; l'ordre ne dit pas lequel est le plus complet.

<a id="generaliste"></a>
### Le plan généraliste

**`generalist` est écrit comme les autres, tous adversaires confondus**, à la même position. C'est le plan contre un adversaire dont la signature n'a pas les siens ; celui à suivre par défaut est le premier.

- **Il additionne les lignes des matchups**, puis sa ligne et ses issues se lisent sur la somme : le pas de la ligne contre un adversaire peut y être un DRIFT.
- **Un plan coupé contre un adversaire manque à sa somme** : `signatures` dit lesquels y sont.

<a id="generaliste-pareil"></a>
**Pour que la somme ait un sens, ceci doit être pareil dans toutes les campagnes additionnées** :

| Ce qui doit être pareil | Pourquoi |
|---|---|
| la liste, et son siège : le deck étudié | l'adversaire est lu avec les plays d'une autre liste |
| **les plays nommés, intentions comprises** | un pas que l'une voit est invisible pour l'autre, et un même nom ne dirait plus la même chose |
| qui joue, le budget de la recherche, les variantes | sinon on additionne deux façons de jouer |
| [l'échelle des values](../engine/combos.md#additionner) | une value n'a de sens que dans la sienne |

La graine et les adversaires, eux, changent : c'est le but. **La limite de lignes peut changer aussi** : une campagne qui coupe plus écrit moins de plans, et `others` le compte.

**Les adversaires n'y pèsent pas pareil** : une signature de deux listes y a deux fois les parties d'une autre. Le généraliste est le plan contre ce que la série a joué, pas contre un adversaire moyen.

<a id="plans-derives"></a>
### Comment il se dérive

[`DeckPlans`](../../Playbook/DeckPlans.php) prend ce que chaque campagne dit de la liste, signature par signature. [`PositionPlans`](../../Playbook/PositionPlans.php) additionne les parcours de même nom et les range ; [`PlanOutcomes`](../../Playbook/PlanOutcomes.php) lit leurs issues une fois la ligne connue. **Les mêmes campagnes donnent les mêmes octets.**

- **Les campagnes sont celles [que la liste a choisies](#choix-campagnes)**, jouées par `mcts` des deux côtés : la dérivation refuse déjà les autres.
- **Sans parcours, pas de `plans`**, et rien d'autre ne manque : [`heldDrifts`](#drift-tenu) n'en a pas besoin.
- **La ligne se lit sur la somme**, jamais campagne par campagne.
- **Aucun plan n'est écarté**, même joué une seule fois : ce serait un seuil choisi.
- **Une position que les campagnes n'ont pas jouée** répond `unwritten`.

<a id="plans-groupe"></a>
**Plusieurs secondes passes ne donnent pas toujours un seul jeu de plans.** Leurs poids s'additionnent toujours. Leurs parcours seulement si [ce qui doit être pareil](#generaliste-pareil) l'est. Sinon, les plans lisent **un seul groupe de campagnes pareilles** : celui qui a le plus de parties, et à égalité celui de la campagne stockée en dernier.

- **`campaigns` et `named` disent lequel**, et `make cyberpunk-playbook-derive ARGS=--dry-run` nomme les campagnes que les plans laissent de côté.
- **Exemple** : une série rejouée après un livre plus gros nomme plus de plays. Tant qu'elle a moins de parties que l'ancienne, les plans restent les anciens.

<a id="ligne-coupee"></a>
**La coupe se voit dans les plans.** Un plan peut avoir des DRIFT et `line: null` : ses suites ont été jouées, aucune n'est écrite. Une ligne peut aussi être tenue 0 fois : son pas suivant est venu dans la partie, mais après la fermeture de la fenêtre. C'est alors un BREAK, avec `onLine` dans sa suite.

<a id="plan-ecarts"></a>
### Un play écarté, et un plan

**Un play écarté ne retire aucun plan** : le plan dit ce qui a été joué, et son pas est un pool, qui a souvent d'autres plays. Un pas peut donc nommer un pool que l'index n'a plus, jusqu'à ce qu'une série soit jouée sans ce play.

<a id="plan-garde"></a>
### Ce que le schéma ne tient pas

[`PlansGuard`](../../Playbook/PlansGuard.php) et [`PlanGuard`](../../Playbook/PlanGuard.php), que [`PlaybookGuard`](../../Playbook/PlaybookGuard.php) appelle, arrêtent la dérivation si l'un de ces points manque :

- **les sommes** : les parties d'une position sont celles de ses campagnes, ses premiers pas et `none` les font, les issues d'un plan font ses parties, les deux faits d'un BREAK font les siennes, et le généraliste est la somme des signatures, plan par plan ;
- **l'ordre** des plans, de leurs DRIFT et de ce qui suit un BREAK, sans doublon ;
- **les renvois** : le plan que chacun prolonge est écrit, sa ligne est la première des plus longues qui partent de lui, les campagnes citées sont celles de la position ;
- **les clefs** : `signatures` au seul généraliste, `card` au seul `left`, `held` avec une ligne et seulement avec elle, `onLine` sur le pas de la ligne et seulement sur lui.

<a id="taille-plan"></a>
### Sa taille

**Bornée par la limite, pas par les parties** : `limit` lignes par signature et par position, donc 1 400 pour sept signatures et une limite de 100, et autant au plus dans le généraliste. Sur une campagne d'essai de 2 560 parties, jouée par `baseline` avec les plays du livre, cela a fait 1 400 plans dans les matchups et 418 ou 538 dans le généraliste : **2,4 Mo de plus par liste**, 1 180 à 1 450 octets par plan. La dérivation d'une liste y prend une à deux secondes. À volume plus grand, le fichier ne grossit presque plus. Raccourcir passe donc par la limite, réglée avant de jouer.

**L'estimation d'avant**, sur une seule graine : un plan de l'exemple pèse 668 à 2 107 octets, 1 188 en moyenne. Au volume du premier livre, 40 parties par position pour une liste, et 5,6 pas par partie au plus, cela ferait 450 plans dans les matchups et autant au plus dans le généraliste : **1,1 Mo au plus par liste**, quand un playbook en pesait 0,12 à 0,58. C'est un majorant : deux parties qui commencent pareil partagent leurs lignes. Rien n'est mesuré.

<a id="exemple-plan"></a>
### L'exemple

[`plans-example.json`](plans-example.json) : six parties de *yyr_river* en premier, avec les vingt plays nommés de [l'exemple d'un BREAK](#exemple-suite), dont les quatre parties sont reprises. **Deux autres sont écrites à la main**, contre `rrg`, aux rangs 1001 et 1002 : elles montrent la forme, aucune règle n'y a été vérifiée. `PlansExampleTest` refait tout depuis les faits, et le pose dans [le playbook d'exemple](#exemple-playbook).

La première campagne est réelle, l'`id` de la seconde, `000000000001`, est inventé. Les vraies parties sont de `baseline`, que la dérivation refuse : l'exemple ne dit rien du deck.

Le plan *River Ward*, *Zetatech*, commencé au tour 1 :

| | contre `bbg` | contre `rrg` | généraliste |
|---|---|---|---|
| parties, victoires, value | 4, 3, +57 | 2, 1, 0 | 6, 4, +57 |
| sa ligne | puis *Meredith*, *Zetatech* | puis *Dexter*, *Live with the Aftermath* | puis *Meredith*, *Zetatech* |
| ligne tenue | 1, value +19 | 1, value +2 | 1, value +19 |
| DRIFT | aucun | aucun | 1, *Dexter*, *Live with the Aftermath*, value +2 |
| BREAK | 3 | 1 | 4 |
| nouveau plan ensuite | *Dexter*, *Live with the Aftermath*, 1 fois | le même, 1 fois, **`onLine`** | le même, 2 fois |
| ancien plan rejoint | 2 fois, une de chaque façon | jamais | 2 fois |

- **La ligne change avec l'adversaire**, et le même pas est une ligne tenue contre `rrg`, un DRIFT dans le généraliste.
- **Le même pas venu trop tard est un nouveau plan contre `bbg`, un retour sur la ligne contre `rrg`.**
- **Les plans contre `bbg`, dans l'ordre** : +57, +19 (*Meredith* ensuite), −9 (*Dexter* ensuite).
- **`start`, à la fin du fichier**, est le début *River Ward*, second contre `rrg`, de [la campagne courte](#exemple-playbook) : le même que dans le playbook d'exemple, [`heldDrifts`](#drift-tenu) compris. *Adrenaline Converter* l'a suivi, sans que l'adversaire ait rien joué, puis *Satori* a tenu la ligne.

<a id="main"></a>
## La main de départ, et le mulligan

**Le livre écrit ce que pèse chaque carte dans une main, et ce que vaut une repioche ; garder ou changer se calcule** ([ADR 0930](../../../../../docs/adr/0930-un-plan-de-jeu-est-une-suite-de-plays-dans-le-temps-decouverte-par-le-parcours-des-parties-et-le-mulligan-se-calcule-des-poids-des-cartes.md)). Toute main a donc sa réponse, même jamais vue en partie, tant que ses cartes ont un poids.

**[`Mulligan`](../../Playbook/Mulligan.php) calcule [la réponse](#main-reponse)**, sans base ni campagne. Ce qu'il lit est une clef facultative de plus, `hands`, au format [`2.2`](#deux-deux) d'un playbook, que [la dérivation](#main-derivee) écrit.

| Clef de `hands` | Ce qu'elle porte |
|---|---|
| `cards` | le main deck : chaque carte, ses exemplaires (`copies`), et `sellTag`, si elle porte un Sell Tag. Rien de cela ne dépend de l'adversaire |
| `functional` | [la main fonctionnelle](#main-fonctionnelle), sous `first` et `second` |
| `matchups` | une ligne par signature du playbook, sous `first` et `second` [une position](#main-position) |
| `generalist` | la même chose, tous adversaires confondus |

<a id="main-position"></a>
### Ce qu'une position écrit

`{"answer": "unwritten"}`, sans aucun nombre : aucune campagne n'y a relevé [la main de départ](../engine/synthesis.md#main). Sinon `weighed`, avec :

| Clef | Ce qu'elle dit |
|---|---|
| `campaigns` | les campagnes d'où sortent ces nombres, où la liste est le deck étudié |
| `kept` | les mains gardées : `hands`, combien de mains différentes ; `games` et `wins`, leurs parties |
| `cards` | une ligne par carte : [son poids et ses faits](#main-poids) |
| `redraw` | [la valeur d'une repioche](#main-repioche) |
| `ultimate` | [la main ultime](#main-ultime) de chaque plan de cette position |

<a id="main-poids"></a>
### Le poids d'une carte, et ses trois faits

**Le poids est ce que la présence de la carte change au taux de victoire, en points** : le taux des parties gardées avec elle, moins celui des parties gardées sans elle, au centième.

```text
weight = 100 × (wins / games − (kept.wins − wins) / (kept.games − games))
```

- **Un second exemplaire ne compte pas** : deux *Bootleg* pèsent comme un. [Ce que cela ignore](#main-doublon).
- **`hands` est le vrai échantillon** : la même main sert contre chaque liste, donc beaucoup de parties peuvent ne montrer qu'une main ou deux.
- **Aucun plancher** : un poids tiré d'une seule main s'écrit comme un autre, avec son échantillon à côté.

<a id="main-sans-poids"></a>
**`"weight": null` n'est pas zéro.** Il dit qu'aucune main gardée n'a porté la carte, ou que toutes l'ont portée : il n'y a rien à comparer. Zéro est un vrai poids, celui d'une carte qui ne change rien.

| Fait | Où | Ce qu'il dit |
|---|---|---|
| **pièce de quel plan** | `plans` | le rang, compté de 0, des [plans](#ligne-plan) de la même position dont un pas a la carte. Vide aussi quand aucun plan n'y est écrit |
| **pièce d'un autre play** | `otherPlay` | elle est dans un play de `plays` dont le pool n'est un pas d'aucun de ces plans |
| **Sell Tag** | `sellTag`, dans `hands.cards` | elle peut se vendre pour un Eddie (règles 3.12.1 et 8.11) |

**Aucune étiquette n'en est tirée** : le livre ne dit pas « carte lente » ni « carte morte ».

<a id="main-repioche"></a>
### La valeur d'une main, et celle d'une repioche

- **Une main vaut la somme des poids de ses cartes**, chacune une fois. C'est un premier modèle : deux pièces d'un même play valent sans doute plus ensemble. [Une commande](#confronter) le confronte à la mesure, sans le corriger.
- **Une repioche vaut la moyenne de cette somme sur toutes les mains de six cartes** de la liste. Le mulligan remet la main entière dans le deck avant de repiocher six cartes (règles 7.9.3.2 et 7.9.3.3) : la nouvelle main ne dépend pas de l'ancienne, et le calcul est exact.

```text
redraw = Σ weight × (1 − C(N − copies, 6) / C(N, 6))        # N : le main deck, 40 cartes ici
```

Pour 40 cartes, une carte est dans la main 39,4 % du temps en trois exemplaires, 28,1 % en deux, 15 % en un seul. **Tous les calculs partent des poids écrits**, au centième : ils se refont à la main.

**Une seule carte de la liste sans poids, et `redraw` vaut `null`** : elle peut toujours être repiochée.

<a id="main-ultime"></a>
### La main ultime d'un plan

**Ses pièces qui pèsent le plus, six au plus.** Les pièces sont les cartes de ses pas, chacune une fois. **Une Legend n'en est jamais une** : elle commence dans sa zone et ne passe pas par la main (règles 4.3 et 4.4).

- **Un plan de moins de six pièces a une main ultime plus courte**, et les autres places sont libres. Celle d'un plan d'un pas tient souvent en une carte. La main ultime du plan entier se lit donc sur le plan au bout de sa [ligne](#plan-ligne).
- **`chance` est la chance de les piocher toutes** en six cartes.
- **Un plan de plus de six pièces dont une n'a pas de poids** a `cards` et `chance` à `null` : on ne sait pas lesquelles prendre.

<a id="main-ouvre"></a>
### Ouvrir un plan, et la main fonctionnelle

**Une main ouvre un plan quand elle tient, avec le board, toutes les cartes du pool de son premier pas** ([ADR 0963](../../../../../docs/adr/0963-les-plays-sont-indexes-par-leurs-cartes-le-parcours-releve-tous-les-plays-et-un-plan-hors-de-portee-est-une-croyance-de-plan.md)). Au mulligan, le board est celui des trois Legends de la liste. Tenir les cartes ne dit pas [qu'on peut les jouer](#pool-approche).

<a id="main-fonctionnelle"></a>
**Une main fonctionnelle ouvre [le plan généraliste](#generaliste) par défaut**, le premier de sa liste à cette position. `functional` en écrit le premier pas (`pool`) et la chance de le tenir ; `null` si aucun n'est écrit. Elle ne dépend pas de l'adversaire, donc elle n'est écrite qu'une fois.

**Ultime et fonctionnelle décrivent une main, elles ne la jugent pas** : seules les deux valeurs disent de garder ou de changer.

<a id="legend-cachee"></a>
### Ce que permet une Legend face cachée

Les trois Legends commencent face cachée, dans un ordre tiré au hasard (règles 4.3 et 7.7.1 à 7.7.3).

| Tant qu'elle est face cachée | Règle |
|---|---|
| elle **paie 1 €$** | 5.7.2 |
| elle **peut être appelée** : 1 €$ pour la retourner, une fois par tour, dans sa phase principale ou en réaction à une attaque | 11.14.1, 11.14.2 à 11.14.2.2 |
| on **ne sait pas laquelle c'est** : son siège ne peut pas la regarder, et tout ce qu'elle imprime s'ignore, sauf qu'elle est une Legend | 5.7.4.1, 3.4.1 |
| aucun **Gear** ne s'y pose | 4.10.1 |
| son effet `{Spend Icon}` ne s'active pas | 5.7.6 |

**Elle compte sur le board, parce qu'elle y est toujours** : aucune pioche ne l'apporte. **Mais un pas qui la nomme demande de l'avoir retournée**, et l'appel est un tirage : la première a une chance sur trois d'être la bonne, deux appels en ont deux, le troisième est sûr. La réponse nomme donc ces Legends dans `faceDown`, et **aucune de ses chances ne compte l'appel**.

<a id="main-reponse"></a>
### Ce que la fonction rend

On lui donne une signature, une position, une main (`hand`), un board (`board`) et ses Legends face cachée (`faceDown`), et le tour, 0 au mulligan. Elle rend :

| Clef | Ce qu'elle dit |
|---|---|
| `weights`, `plans` | d'où viennent les poids et d'où viennent les plans : la signature, ou `generalist` quand cette position y est `unwritten`. Les deux se choisissent à part |
| `decision` | `keep` quand la main vaut au moins une repioche, `mulligan` quand elle vaut moins, `unmeasured` quand l'une des deux n'a pas de valeur |
| `value`, `redraw` | les deux valeurs comparées, ou `null` |
| `unweighed` | les cartes de la liste sans poids |
| `functional` | la main est-elle fonctionnelle ? `null` si aucun plan généraliste n'est écrit |
| `opened` | les plans ouverts, dans leur ordre. Chacun a son rang (`plan`), `ultimate` si la main tient sa main ultime, `faceDown`, et `missing` : chaque pièce qui manque, le tour où son pas commence, et la chance de l'avoir piochée alors |
| `beliefs` | [les croyances de plan](#croyance) |

**Un poids qui manque ne se remplace pas** : la fonction dit `unmeasured` et nomme la carte, sans compter zéro ni prendre le poids généraliste. Les plans, les croyances et leurs chances sont rendus quand même.

<a id="croyance"></a>
### Une croyance de plan

**Un plan que la main n'ouvre pas, mais dont elle [approche](#pool-approche) le premier pas** : une carte de ce pool au moins est là, une au moins manque.

- **Une croyance par premier pas**, et non par plan : `plans` donne le rang de tous ceux qui commencent ainsi. Il leur manque les mêmes cartes.
- **`missing`** nomme ces cartes ; **`chance`** est celle de les avoir toutes piochées à `turn`.
- **`turn` est le tour où ce pas commence en moyenne**, arrondi au tour entier d'avant, lu sur le plan d'un seul pas.
- **On pioche une carte par tour, avant de jouer** (règle 8.6.4). Au tour T, un siège a donc pioché T cartes parmi les 34 que sa main laisse.

```text
une carte qui manque    chance = 1 − C(34 − copies, T) / C(34, T)
```

**Une croyance dont la chance est nulle n'est pas rendue** : il manque plus de cartes que de pioches, et le plan n'est plus rejoignable à temps. Aucun autre seuil, et aucun classement : elles sont dans l'ordre des plans.

**Après un BREAK, c'est le même calcul**, avec la main et le board du moment. Trois choses manquent alors à l'entrée, que ce contrat ne fixe pas : les cartes déjà parties du deck, le retour là où la ligne a été quittée, et l'échéance, puisque le tour moyen du pas est passé.

<a id="calcul-main"></a>
### Comment elle se calcule

```php
$mulligan = new Mulligan($playbook);          // avec ses `plans` et ses `hands`, sinon refusé
$mulligan->answer(new AskedHand('bbg', 'second', $hand, $board, $faceDown));   // `null` : adversaire inconnu
```

**La repioche ne demande d'énumérer aucune main.** La moyenne d'une somme est la somme des moyennes : chaque carte y apporte son poids, multiplié par sa chance d'être dans six cartes. Une liste de 19 cartes différentes demande donc 19 termes, et le résultat est exactement la moyenne des 3 838 380 mains. Cela tient parce qu'une main vaut une somme : un modèle par paires de pièces demanderait aussi la chance de chaque paire.

**La chance de tenir plusieurs cartes se compte de même** ([`DeckDraws`](../../Playbook/DeckDraws.php)) : carte après carte, le nombre de façons d'en prendre au moins un exemplaire, puis n'importe quoi d'autre. Une chance nulle vaut donc exactement zéro.

Ce que le tableau ci-dessus ne disait pas :

- **Les deux valeurs se comparent telles qu'elles sont écrites**, au centième.
- **Une carte qui manque à deux pas n'est nommée qu'une fois**, au premier qui la demande.
- **La main ultime d'un plan est celle écrite à côté de lui**, avec les poids de cette position-là. Si aucun poids n'y est écrit, elle se range avec ceux de la réponse.
- **Une signature que le livre n'a pas se lit comme une position `unwritten`**. Quand le généraliste l'est aussi, `weights` et `plans` disent encore `generalist` : aucun poids, aucun plan, `functional` à `null`, et la réponse est `unmeasured`.
- **Deux premiers pas de même pool et d'intentions différentes font deux croyances** : seuls `plans` et `turn` les distinguent.
- **Un plan qui n'a que des Legends n'a aucune pièce** : toute main tient sa main ultime, qui est vide.

**Est refusé, chaque faute nommée** : une main qui n'est pas six cartes du main deck, dans la limite de leurs exemplaires ; une carte du board qui n'est pas une Legend de la liste ; un autre tour que 0. Une carte déjà jouée a quitté le deck, et les chances seraient fausses : c'est [ce qui reste ouvert après un BREAK](#croyance).

**L'index des plays n'est pas lu** : un plan porte ses propres pools, et peut nommer celui d'[un play écarté](#plan-ecarts), que l'index n'a plus. Sur un pool que les deux ont, ils répondent pareil.

<a id="main-derivee"></a>
### Comment elle se dérive

[`DeckHands`](../../Playbook/DeckHands.php) lit le grain [`hands`](../engine/synthesis.md#main) de la synthèse, une ligne par main exacte ; [`PositionHands`](../../Playbook/PositionHands.php) additionne ces mains et pèse chaque carte ; [`HandWeights`](../../Playbook/HandWeights.php) en tire la repioche et les mains ultimes, comme pour [la réponse](#calcul-main). **Les mêmes campagnes donnent les mêmes octets.**

- **Seul compte le sort `kept`** : une main changée, ou reçue par le mulligan, n'y est pas.
- **Sans main de départ, pas de `hands`** : le playbook est le même qu'avant, à l'octet. Seule [la seconde passe](../study/playbook/README.md#demande-gains) la demande.
- **Une position dont aucune main n'a été gardée** répond `unwritten`.
- **Les cartes, leurs exemplaires et leur Sell Tag** viennent de la liste et du corpus suivis.

<a id="main-union"></a>
**Une main se compte une fois, ses parties à chaque fois.** La graine distribue la même main contre chaque adversaire. `hands` dans le généraliste est donc le nombre de mains différentes, pas la somme des signatures : 32 mains contre sept signatures font 32 mains, pas 224. `games` et `wins`, eux, s'additionnent.

<a id="main-groupe"></a>
**Plusieurs campagnes s'additionnent si elles sont [jouées pareil](../engine/combos.md#additionner)** : mêmes joueurs, même budget, mêmes variantes. Sinon, un seul groupe est lu, [comme pour les plans](#plans-groupe). **Mais les plays nommés n'y comptent pas** : ils ne changent aucune partie. Une série rejouée avec plus de plays nommés ajoute donc ses mains, même quand les plans ne la lisent pas.

<a id="main-doublon"></a>
**Ce que le poids ignore : le second exemplaire.** La synthèse le montre pourtant, puisque son grain `hands` écrit chaque exemplaire. C'est le contrat qui le compte pour rien, et l'échantillon ne permet guère mieux :

| Exemplaires dans 40 cartes | Mains qui en ont deux ou plus | Sur 32 mains |
|---|---:|---:|
| trois | 5,4 % | 1,7 |
| deux | 1,9 % | 0,6 |

Un poids du doublon tiendrait sur une ou deux mains. L'erreur, elle, touche beaucoup de mains : 13 des 32 de *yyr_river* à la graine 1001 et 23 des 32 de *hanako_control_bbg* ont au moins un doublon. Leur valeur compte la carte une fois, alors que le second exemplaire peut aider ou encombrer. [La confrontation](#confronter-lire) les compte à part.

<a id="main-garde"></a>
### Ce que le schéma ne tient pas

[`HandsGuard`](../../Playbook/HandsGuard.php), que [`PlaybookGuard`](../../Playbook/PlaybookGuard.php) appelle, arrête la dérivation si l'un de ces points manque :

- **les nombres calculés** : chaque poids, chaque repioche, chaque main ultime et sa chance, et `functional`, refaits des comptes écrits par le calcul même de [la réponse](#calcul-main) ;
- **les faits** : `plans` et `otherPlay`, relus des plans et des plays du fichier ;
- **les comptes possibles** : ceux d'une carte, et ceux des mains sans elle, tiennent dans les mains gardées ; celles-ci tiennent dans les parties des campagnes citées ;
- **les sommes** : le généraliste additionne les parties des signatures ; ses mains, entre la plus grande et la somme ;
- **l'ordre** : les cartes dans celui des octets, sans doublon ni Legend, les mêmes partout ; les signatures et les campagnes dans le leur.

**Elle ne relit pas la liste** : que `cards` soit bien son main deck est tenu par la dérivation, qui l'y lit.

<a id="main-volume"></a>
### Ce qu'il faut de parties, calculé

**Avec une graine par matchup, le volume de huit des dix listes du livre publié, aucune carte n'a de poids** : [la graine fixe la main](../engine/campaign.md#la-graine), donc toutes les parties gardées ont la même, et rien ne se compare. Il faut au moins une main avec la carte et une sans.

| Graines par matchup | 1 | 8 | 10 | 14 | 20 | 32 |
|---|---:|---:|---:|---:|---:|---:|
| Chance que les 19 cartes de *yyr_river* aient toutes un poids | 0 | 7 % | 19 % | 48 % | 78 % | 97 % |

Ce sont ses six cartes en un seul exemplaire qui décident. Avant cela, `redraw` vaut `null` et la réponse est `unmeasured`, dans le généraliste aussi : contre chaque adversaire, ce sont les mêmes mains. **C'est le minimum pour répondre, pas pour bien répondre** : un poids y tient encore sur une ou deux mains.

<a id="main-gorilla"></a>
**_yyr_river_ était tombé dans les 3 %.** Les 32 mains de la graine 1001 n'ont jamais *Gorilla Arms*, qu'elle a en un exemplaire : la liste n'avait ni repioche ni réponse. Une graine de plus, la 1005, a été jouée parce qu'elle distribue cette carte. Sa repioche vaut aujourd'hui 1,48 en premier et −1,39 en second, tous adversaires confondus ; **le poids de _Gorilla Arms_, +5,78 en premier, tient sur une seule main**, 20 parties. *hanako_control_bbg* a ses 15 poids depuis la première série.

<a id="main-taille"></a>
**La taille**, sur la campagne d'essai de [la taille d'un plan](#taille-plan), jouée par `baseline`, à la graine et avec les plays de la seconde passe :

| | *yyr_river* | *hanako_control_bbg* |
|---|---:|---:|
| les cartes et leurs poids | 0,06 Mo | 0,05 Mo |
| une main ultime par plan, 1 818 et 1 938 plans | 0,21 Mo | 0,23 Mo |
| `hands` | **0,26 Mo** | **0,27 Mo** |

**Bornée par les plans, jamais par les parties** : les poids ont une ligne par carte et par position, seize positions pour sept signatures, et la main ultime suit les plans, que [la limite](#taille-plan) borne à 2 800. Dans les deux fichiers publiés, elle en pèse 0,25 et 0,21. La dérivation n'y met pas une seconde.

<a id="exemple-main"></a>
### L'exemple

[`hands-example.json`](hands-example.json) : *yyr_river* en second, contre `bbg` et `rrg`. **Ses plans et ses comptes sont écrits à la main**, campagnes comprises : ils montrent la forme et ne disent rien du deck. La liste, ses Sell Tags et les pools sont vrais. Le reste, poids, repioche, chances et réponses, est calculé, et `HandsExampleTest` le refait.

Les six parties de [l'exemple d'un plan](#exemple-plan) ne pouvaient pas servir : aucun de ses plans n'a six pièces, et personne n'a relevé leurs mains. Trois de ses pools y reviennent, dans des plans plus longs :

| Rang | Plan, avec le tour moyen de chaque pas | Parties |
|---|---|---:|
| 0 | *River Ward*, *Zetatech* (1,3) | 24 |
| 1 | puis *Meredith*, *Zetatech* (2,8) | 10 |
| 2 | puis *Dexter*, *Live with the Aftermath* (5) | 6 |
| 3 | puis *6th Street Recruits*, *Satori* (7) | 4 |
| 4 | *Dexter*, *Live with the Aftermath* (3) | 8 |
| 5 | *6th Street Recruits*, *Adrenaline Converter*, *Satori* (1) | 4 |

**Contre `bbg`**, 100 mains gardées, 400 parties, 200 victoires. Le plan de rang 3 a exactement six pièces :

| Carte | Exemplaires | Parties, victoires | Poids | | Carte | Exemplaires | Parties, victoires | Poids |
|---|---:|---:|---:|---|---|---:|---:|---:|
| ***Zetatech*** | 3 | 160, 92 | +12,50 | | *Adrenaline Converter* | 3 | 160, 84 | +4,17 |
| ***Meredith*** | 2 | 112, 64 | +9,92 | | *Bombus* | 2 | 112, 58 | +2,48 |
| ***Live with the Aftermath*** | 3 | 160, 88 | +8,33 | | *Mantis Blades* | 3 | 160, 82 | +2,08 |
| ***Dexter*** | 2 | 112, 62 | +7,44 | | *Mandibular Upgrade* | 3 | 160, 80 | 0 |
| ***Satori*** | 3 | 160, 86 | +6,25 | | *Cyberpsychosis* | 2 | 112, 52 | −4,96 |
| ***6th Street Recruits*** | 2 | 112, 60 | +4,96 | | *Johnny* | 3 | 160, 72 | −8,33 |
| *Sketchy Ripper* | 1 | 60, 33 | +5,88 | | *Royce* | 1 | 60, 24 | −11,76 |
| *Arasaka Radioport* | 1 | 60, 31 | +1,96 | | *Bootleg* | 3 | 160, 68 | −12,50 |
| *Malfini* | 1 | 60, 27 | −5,88 | | *Heywood* | 1 | 60, 21 | −17,65 |
| *Gorilla Arms* | 1 | 60, 26 | −7,84 | | | | | |

*Zetatech*, par exemple : 92 / 160 − 108 / 240 = 57,5 % − 45 % = +12,50. **La repioche vaut 5,21** : les cartes en trois exemplaires y mettent 12,50 × 39,43 %, celles en deux 19,84 × 28,08 %, celles en un −35,29 × 15 %.

**Les chances** : une main fonctionnelle, qui n'a besoin que de *Zetatech*, 39,4 % ; la main ultime du plan de rang 3, 0,0056 %, soit 216 mains sur 3 838 380.

| Main | Valeur | Réponse | Plans ouverts | Croyances |
|---|---:|---|---|---|
| **ultime** : *Zetatech*, *Meredith*, *Live*, *Dexter*, *Satori*, *6th Street* | +49,40 | garder | 0 à 4, main ultime de chacun | rang 5 : *Adrenaline*, 8,8 % |
| **cinq sur six** : *Heywood* à la place de *Satori* | +25,50 | garder | 0 à 4, sans la main ultime du rang 3 : *Satori* manque, 51,1 % au tour 7 | aucune |
| **à changer** : *Zetatech*, deux *Bootleg*, *Johnny*, *Royce*, *Heywood* | −37,74 | changer | 0 à 3 | aucune |
| **deux croyances** : *Dexter*, *Adrenaline*, *Bombus*, *Mantis*, *Mandibular*, *Cyberpsychosis* | +11,21 | garder | aucun | rangs 0 à 3 : *Zetatech*, 8,8 % au tour 1 ; rang 4 : *Live*, 24,9 % au tour 3 |
| **la première, contre `rrg`** | +60,42 | non mesuré | les mêmes, lus du généraliste | la même |

- **La sixième carte coûte 23,90 points** : *Satori* valait 6,25, *Heywood* en retire 17,65. Les cinq pièces suffisent encore.
- **Ouvrir un plan ne suffit pas à garder** : la troisième main ouvre quatre plans, elle est fonctionnelle, et elle tient même la main ultime du plan de rang 0, qui n'a qu'une pièce. La quatrième n'ouvre rien et se garde.
- **Le double *Bootleg* ne compte qu'une fois**, −12,50.
- **Combien de croyances, pour la quatrième main** : six par plan, trois par premier pas, deux dont la chance n'est pas nulle. La troisième est le plan de rang 5 : il manque deux cartes, et une seule pioche vient avant le tour 1. Sans aucun tri, dans [l'index entier](#taille-index), cette main et ce board approchent 546 des 697 pools de la liste.
- ***River Ward* est dans `faceDown`** partout où il sert : 8,8 % est la chance de piocher *Zetatech*, pas celle de jouer ce pas au tour 1.
- **Contre `rrg`**, cinq mains gardées, aucune n'avait *Sketchy Ripper* : pas de poids, donc pas de repioche ni de réponse.

<a id="demander"></a>
## Demander la réponse pour une main

```bash
make cyberpunk-playbook-hand DECK=yyr_river ARGS="--position=first gorilla-arms zetatech-faceplate mandibular-upgrade offduty-malfini satori-sword-of-saburo sketchy-ripper"
```

`cyberpunk:playbook:hand` lit les fichiers du livre, ni base ni moteur, et montre [ce que la fonction rend](#main-reponse) ([`AnsweredHand`](../../Playbook/AnsweredHand.php), [`AnswerTable`](../../Playbook/AnswerTable.php)). Une carte se nomme par son slug, répétée autant de fois qu'elle est en main.

| Option | Ce qu'elle dit |
|---|---|
| `--position=` | `first` ou `second`, toujours demandée |
| `--opponent=bbg` | contre cette signature. Sans elle, la réponse vient de tous les adversaires confondus, et la commande le dit |
| `--board=a,b` | les Legends qui sont là ; sans elle, les trois ; vide, aucune |
| `--face-up=a` | celles du board qui sont déjà retournées |
| `--all` | tous les plans et toutes les croyances. Sans elle, les cinq premiers dans l'ordre du livre, les autres comptés |
| `--format=json` | la question, la réponse entière telle que le contrat l'écrit (`answer`), et son échantillon (`sample`) |

- **Chaque nombre a son échantillon** : les mains gardées d'où sortent les poids, celles qui portaient chaque carte de la main, et les cartes les moins vues de la liste, dont la repioche dépend aussi ; pour un plan, ses parties.
- **Elle ne juge pas la réponse** : elle dit que rien ne la prouve encore, et renvoie à [la confrontation](#confronter).
- **Une réponse `NON MESURÉ` est une réponse** : elle sort `0`, les cartes sans poids nommées.

**Est refusé, chaque faute sur sa ligne, avec le main deck de la liste dessous** : [une main ou un board](#calcul-main) qui n'est pas de cette liste, et un adversaire que le playbook n'a pas. Une signature mal écrite ne se lit donc jamais comme un adversaire inconnu. Une liste sans playbook, ou dont le playbook n'a pas de mains, n'a pas de réponse : huit des dix aujourd'hui.

<a id="confronter"></a>
## La réponse au mulligan, confrontée aux parties

Le calcul prédit, les parties observent : chaque main distribuée a été jouée gardée, puis changée. Une commande met les deux côte à côte, main par main. **Elle ne corrige aucun poids et n'écrit rien.**

```bash
make cyberpunk-playbook-mulligan                                       # les comptes de chaque liste qui a ses mains
make cyberpunk-playbook-mulligan DECK=yyr_river                        # les siens, puis ses mains une par une
make cyberpunk-playbook-mulligan DECK=yyr_river ARGS="--opponent=bbg"  # contre une seule signature
```

Elle lit le playbook écrit et, en base, [les campagnes qu'il cite](#main-derivee). Le livre ne porte que les mains gardées, additionnées par carte : le sort de chaque main exacte n'est que dans [la synthèse](../engine/synthesis.md#garder-changer). **Une campagne absente, ou des mains gardées qui ne sont pas celles du playbook, l'arrêtent** et sont nommées. Un désaccord n'est pas une erreur : elle sort `0`.

[`DealtHands`](../../Playbook/Trial/DealtHands.php) relit les mains, [`MulliganTrials`](../../Playbook/Trial/MulliganTrials.php) les fait répondre, [`TrialCounts`](../../Playbook/Trial/TrialCounts.php) compte.

<a id="confronter-prouve"></a>
### Ce que cela prouve, et ce que cela ne prouve pas

**Les poids viennent des mains mêmes qu'ils jugent.** La main d'un accord a servi à faire les poids qui s'accordent avec elle. Trois lectures, de la plus complaisante à la plus honnête :

| Lecture | Ce qu'elle fait | Ce qui reste faussé |
|---|---|---|
| **poids du livre** | la réponse que le livre donne vraiment | la main a servi aux poids : l'accord est gonflé |
| **sans elle** | les poids refaits en retirant les parties de cette main | plus rien de la main elle-même ; les autres restent peu nombreuses |
| **mains reçues** | les mains qu'une repioche a données, jamais gardées au départ | rien : elles n'ont servi à aucun poids. Mais elles n'ont pas d'écart garder/changer, seulement une valeur |

**« Changer » n'est mesuré que contre une seule main.** [La graine fixe la main](../engine/campaign.md#la-graine), et aussi celle qu'on reçoit en échange : toutes les parties changées d'une main ont la même remplaçante. Le calcul, lui, compare à la repioche moyenne. Une bonne réponse peut donc paraître fausse parce que la remplaçante était forte. Ajouter des parties n'y change rien, il faut d'autres graines.

<a id="confronter-hasard"></a>
**Ce que le hasard donne déjà**, calculé hors du dépôt sur la liste de *hanako_control_bbg* : 1 500 séries inventées de 32 mains, 20 parties gardées et 20 changées, où chaque carte a un effet vrai qui s'additionne exactement comme le modèle le dit.

| Effet vrai d'une carte (écart type) | Accord, poids du livre | Accord, sans elle | Écart moyen, livre | sans elle | reçues | sans les poids |
|---|---:|---:|---:|---:|---:|---:|
| **aucun**, les cartes ne changent rien | **65 %** | **50 %** | 8,0 | 11,1 | 11,0 | 9,1 |
| 5 points | 70 % | 62 % | 10,1 | 12,2 | 12,0 | 11,8 |
| 10 points | 72 % | 68 % | 14,3 | 14,9 | 14,6 | 17,5 |
| 20 points | 73 % | 70 % | 21,6 | 20,5 | 20,2 | 27,9 |

- **65 % d'accord avec les poids du livre ne disent rien** : c'est ce que donne un deck dont aucune carte ne compte. À deux parties gardées et deux changées, comme dans un matchup à une liste, c'est 70 %.
- **Même un modèle parfait plafonne vers 70 %**, à cause de la remplaçante unique.
- **Le nombre à lire est « sans elle »**, contre 50 %. Sur 32 mains, il bouge de 9 points par le seul hasard (un écart type) : 60 % n'y prouve rien.
- **Pour la valeur, les poids ne servent que si leur écart est sous celui qu'on a sans eux.**

**La preuve demande des graines neuves** : les poids d'une série, confrontés aux mains d'une autre. Rien ne le fait aujourd'hui.

<a id="confronter-lire"></a>
### L'accord, et comment il se compte

Une ligne par matchup et par position, puis tous adversaires confondus, où chaque main additionne ses parties contre toutes les listes.

| Colonne | Ce qu'elle compte |
|---|---|
| **Mains**, **Parties** | l'échantillon : les mains gardées au moins une fois, leurs parties gardées et changées |
| **Sans réponse** | le calcul n'en a pas, une carte n'ayant [pas de poids](#main-poids) |
| **Mesure muette** | autant de victoires pour cent des deux côtés, ou jamais changée : la mesure ne tranche pas |
| **Tranchées** | les autres : l'accord ne se prend que sur elles |
| **Accord** | les deux disent la même chose |
| **Toujours garder** | ce qu'aurait de juste une réponse qui garde tout : la référence |
| **Dit garder, mesure changer**, et l'inverse | les deux désaccords |

**Aucun seuil ne dit qu'un écart mesuré est assez grand** : une partie de plus suffit à trancher. L'échantillon est à côté.

« Chaque matchup, les deux positions » additionne des mains qui reviennent : 32 mains contre sept signatures y font 224 lignes, pas 224 preuves.

Un tableau de plus sépare **les mains à doublon**, où [le second exemplaire ne compte pas](#main-doublon), des autres.

**Main par main**, avec `DECK` : l'accord ou le désaccord, ce que dit le calcul et de combien, ce que disent les parties, la réponse sans elle, puis ses cartes et leurs poids. Dans l'ordre de la valeur prédite, sur [la campagne courte des tests](../../../../../tests/Plugin/CyberpunkTCG/Playbook/short-hands.json) :

```text
 2. ACCORD : dit garder +72,61, mesure garder +100,00 (gardée 2/2, changée 0/2) ; sans elle, garder +42,22 : ACCORD ; 1 pièce(s)
      bootleg-black-sapphire-show −3,64, cyberpsychosis +13,04, johnny-silverhand-never-stop-fighting +20,91, …
```

<a id="confronter-valeur"></a>
### La valeur prédite et la valeur mesurée

- **Prédite** : la somme des poids de la main, moins la repioche.
- **Mesurée** : son pourcentage de victoires, moins celui de **toutes** les parties changées de la position. C'est ce qu'une repioche y a vraiment donné, sur une trentaine de mains et non une seule. Les mains reçues sont ces mêmes parties : leur valeur mesurée tourne donc autour de zéro.
- **Biais** : la moyenne de prédite moins mesurée. Au-dessus de zéro, le calcul surestime. **Écart moyen** : la même sans signe. **Écart sans les poids** : celui qu'on aurait en disant de chaque main qu'elle vaut une repioche. Chaque main compte pour une.
- **Les pièces tenues** sont celles **d'un même plan** : le plus grand nombre de cartes différentes de la main qui sont dans les pas d'un seul [plan](#ligne-plan) de la position, ou du généraliste quand elle n'en a pas. Deux pièces de deux plans n'en font pas deux, un second exemplaire non plus, et une Legend n'est dans aucune main. Si deux pièces valaient plus ensemble que leur somme, le biais descendrait quand leur nombre monte.

<a id="deriver"></a>
<a id="fichiers"></a>
## Écrire le livre

```bash
make cyberpunk-playbook-derive ARGS=--dry-run        # de quelles campagnes sort chaque liste, et ce qui changerait
make cyberpunk-playbook-derive                       # écrit la bibliothèque, son index et tous les playbooks
make cyberpunk-playbook-derive ARGS="--deck=yyr"     # la bibliothèque, son index et ce seul playbook
make cyberpunk-playbook-derive ARGS=--index          # l'index seul, de la bibliothèque écrite, sans base
make cyberpunk-playbook-derive-check                 # n'écrit rien, sort non nul si un fichier suivi diffère
```

`cyberpunk:playbook:derive` ([`StoredBook`](../../Playbook/StoredBook.php)) lit les campagnes finies d'un [scénario](../engine/campaign.md#scenario) : `playbook-10-lists`, celui de [la série](../study/playbook/README.md), ou celui que `--scenario=` nomme. Elle ne joue rien et n'interroge pas le moteur.

- **Un playbook par liste qu'une campagne étudie.** Une liste qui n'y est qu'adversaire n'en a pas.
- **`--dry-run` dit d'où sort chaque liste** ([la règle](#choix-campagnes)) : ses campagnes, celles où elle est lue comme adversaire, et les siennes qu'elle laisse, par leur numéro en base, `*` pour une seconde passe. Une ligne nomme ensuite celles qui ne servent à aucun playbook.
- **Tout est dérivé avant d'écrire** : une erreur laisse les fichiers comme ils étaient. Rejouée sur les mêmes campagnes, elle ne change aucun fichier.
- **Un playbook qu'aucune campagne n'étudie plus est supprimé**, et le tableau le dit « en trop » : la bibliothèque qu'il cite n'existe plus.
- **`--deck=` redérive aussi la bibliothèque.** Si elle change, les autres playbooks ne vont plus avec elle : la commande les nomme, et les laisse.
- **`--index` n'écrit que [l'index](#index-des-plays)** ([`WrittenIndex`](../../Playbook/WrittenIndex.php)), et ne lit que la bibliothèque écrite et [les plays écartés](#ecarter) : ni base, ni campagne. Il s'arrête si les écarts ont changé depuis cette bibliothèque. Avec `--check`, il ne vérifie que l'index ; un test le fait aussi.
- **`--check` seul demande les campagnes en base** : il n'est pas dans `make rules-check`. **Un fichier absent est une différence.**
- **Après une dérivation, `make cyberpunk-playbook-tables`** réécrit [les tables du livre](#livre).

<a id="erreurs"></a>
### Ce qui l'arrête, et que faire

| Le message | Que faire |
|---|---|
| aucune campagne finie sous le scénario | jouer [la série](../study/playbook/README.md#jouer), ou nommer un des scénarios cités par `--scenario=` |
| une campagne n'entre pas dans la bibliothèque, ou ne pèse aucun play | dériver d'un autre scénario, ou [supprimer cette campagne](#supprimer) |
| deux campagnes ne s'additionnent pas, ou n'ont pas la même échelle | pareil : le livre est fait de l'une ou de l'autre |
| l'index d'une campagne n'est pas ce que sa synthèse donne | `make cyberpunk-combos-index` |
| des plays écartés ne sont pas dans la bibliothèque, ou leur fichier ne se lit pas | corriger [`discarded.json`](#ecarter) |
| la bibliothèque écrite ne porte pas les plays écartés (`--index`) | dériver le livre entier : l'index suit |
| `index.json` n'est pas écrit, ou ne sort pas de la bibliothèque écrite (en lisant le livre) | `make cyberpunk-playbook-derive ARGS=--index` |
| aucune campagne n'étudie la liste | jouer la sienne, `make cyberpunk-playbook-series ARGS="--seeds=1 --deck=…"` |

<a id="supprimer"></a>
**Supprimer une campagne** se fait en base, par son numéro, que `make cyberpunk-campaign-list` donne ; ses lignes d'index partent avec elle, et rien ne la rend que la rejouer :

```bash
docker compose exec php php bin/console dbal:run-sql "DELETE FROM simulation_campaigns WHERE id = 12"
```

<a id="livre"></a>
## Le livre publié

**[Ses tables](book.md)** : les plays et les débuts de chaque liste, les comptes de l'index, ce que les lignes sont devenues, les contres et les counters, et les plays que deux listes pèsent le plus différemment. Quand des poids ont [leurs huit sommes](#pese), une section de plus dit, pour chaque liste, [ce qu'apporte et coûte](#etiquette) son poids de plus grande value : deux listes en ont une ligne. Quand une liste a [ses mains](#main-derivee), une autre donne ses trois cartes de plus grand poids, sa main fonctionnelle, sa repioche et les cartes sans poids.

**Il est redérivé le 2026-12-31**, de quinze campagnes, `mcts` des deux côtés à 200 tirages par décision, par [la règle du choix](#choix-campagnes) :

| Listes | Ce que leur playbook lit | Parties étudiées, par liste |
|---|---|---:|
| *hanako_control_bbg* | sa [seconde passe](../study/playbook/README.md#passes) seule, 32 graines par matchup à la graine 1001 | 2 560 |
| *yyr_river* | la même, et une graine de plus, la 1005, jouée [pour *Gorilla Arms*](#main-gorilla) | 2 640 |
| les huit autres | la première passe, une graine par matchup, à la graine 31 ; quatre d'entre elles y sont lues aussi comme adversaires | 80 |
| aucune | la première passe des deux listes rejouées à la graine 32, huit graines par matchup | 640 |

Les deux campagnes de la graine 32 ne servent qu'à la bibliothèque : 540 plays n'ont leur ligne que là, et aucun playbook ne les pèse.

```bash
make cyberpunk-playbook-tables          # réécrit book.md depuis les fichiers du livre
make cyberpunk-playbook-tables-check    # n'écrit rien, sort non nul si la page diffère
```

`cyberpunk:playbook:tables` ([`BookPage`](../../Playbook/Tables/BookPage.php)) ne lit que la bibliothèque, son index et les playbooks : ni base, ni campagne, ni moteur. Une bibliothèque et un playbook, ou un index, qui ne sortent pas de la même dérivation l'arrêtent. Un test tient aussi la page : il est rouge tant qu'un livre redérivé n'a pas ses tables.

<a id="limites-du-livre"></a>
### Ce qu'il ne permet pas de dire

**C'est un livre d'essai** ([ADR 0956](../../../../../docs/adr/0956-les-huit-lectures-des-campagnes-d-e17-sont-validees-leurs-volumes-servent-aux-tests.md)) : il montre que la chaîne passe des campagnes aux tables. Les vraies mesures viendront de simulations à volume.

- **Quel deck est le plus fort.** Les victoires y sont écrites pour peser des plays, pas pour classer des listes, et huit listes ont trop peu de parties.
- **Quelle liste pèse le mieux un play.** Les dix n'ont pas le même échantillon : une moyenne sur vingt parties de *yyr_river* s'y compare à une moyenne sur deux de *yyr*.
- **Ce qu'une liste pioche d'habitude, pour huit listes.** Leurs campagnes ont une seule graine, la même : une campagne joue huit variantes d'une même graine contre chaque liste. Un play absent n'a peut-être jamais été pioché ([pourquoi](../study/playbook/README.md#courte)). *yyr_river* a 33 mélanges de son deck, *hanako_control_bbg* 32.
- **Ce que vaut un play contre un adversaire.** À une graine, une campagne donne 4 parties par signature et par position, 8 quand la signature a deux listes. Une liste seule sous sa signature y ajoute les campagnes des autres, 16 parties au plus. *hanako_control_bbg* en a 128, ou 256 ; *yyr_river*, 132 ou 264. Le play, lui, y est rare : la moitié au moins de leurs poids joués le sont dans une à trois parties.
- **Quelle ligne suivre.** Elle est la suite de plus grande value totale : une seule partie très forte la désigne. À 32 graines, elle est rarement tenue : 11 % des fois pour *yyr_river*, 8 % pour *hanako_control_bbg*. C'est pourquoi [Raulnet relit des lignes](../../../../../docs/tasks/cyberpunk/VALIDATION.md).
- **Ce que le play a lui-même rapporté.** Sa value est [tout ce qui a changé pendant sa fenêtre](../engine/combos.md#chiffrer), des deux côtés : les autres cartes jouées ces tours-là y sont. Un play qui se finit tard dans une bonne partie paraît fort.
- **Qu'un contre a causé un BREAK.** Il dit ce que l'adversaire a joué pendant ce temps, rien de plus.
- **Qu'un play est mauvais parce qu'il n'est pas pesé.** Sa ligne n'est pas écrite, c'est tout : 1 640 des 3 032 plays ne sont pesés pour aucune liste. Beaucoup n'ont été vus que chez l'adversaire, sous une signature à deux listes, où [rien ne dit laquelle a joué](#playbook-derive). [La seconde passe](../study/playbook/README.md#passes) des huit autres listes en pèserait une partie.
- **Quel plan jouer.** [Les plans](#plans-derives) ne sortent que pour une liste rejouée par la seconde passe, et beaucoup n'ont été joués qu'une fois. Le premier est celui de plus grande value totale, comme pour une ligne.
- **Quelle main garder.** Un poids sort de 33 mains au plus, les mêmes contre chaque liste ; celui d'une carte en un exemplaire tient sur quelques-unes, celui de *Gorilla Arms* sur une seule. [La réponse calculée se confronte aux parties](#confronter), sans pouvoir encore être prouvée.

<a id="lire"></a>
## Lire le livre d'une liste

```bash
make cyberpunk-playbook-show DECK=yyr_river
make cyberpunk-playbook-show DECK=yyr_river ARGS="--opponent=bbg --position=first"
```

Une table par signature adverse et par position, lue des fichiers, sans base ([`BookTable`](../../Playbook/BookTable.php)). Un extrait, d'une campagne d'essai :

```text
  Play                                 Liens           Parties   Victoires   Value   Par partie   Ligne   Issues                             library.json
  viktor-vektor-sit-down-and-relax                     8         7           —       —                    tenue 4, DRIFT 3, BREAK 1, fin 0
    → mantis-blades                    1>0:equipped    2         2           10      5,0                                                     l. 565
    → satori-sword-of-saburo           1>0:equipped    4         3           25      6,3          ◆                                          l. 578
```

- **Les plays sont dans [leur arbre](#arbre)** : une carte décalée suit celle du dessus. Une première carte seule est un début, pas un play : elle n'a ni value, ni ligne dans `library.json`.
- **`◆` marque la carte que [la ligne](#debut) de ce début joue ensuite** ; de `◆` en `◆`, on lit la ligne entière. `Issues` compte ce que chaque début est devenu.
- **`Liens`** sont ceux de la dernière carte avec les précédentes, par rang compté de 0 : `1>0:equipped`, la carte 1 est posée sur la carte 0. Deux lignes de même carte sont deux plays.
- **`library.json`** dit la ligne du fichier d'où copier `cards` et `links` pour [écarter ce play](#ecarter).
- **[Les counters d'une seule carte](#pese-counter)** ont leur table, une ligne par forme ; `Pris` et `Vols retirés` y sont côte à côte, dans l'ordre de la bibliothèque : rien ne les classe.
- **[Les plans](#plan), quand la liste en a** : celui par défaut, [tous adversaires confondus](#generaliste), en tête de chaque position ; puis, sous chaque table, celui contre cet adversaire. On y lit **le premier plan, puis sa ligne**, un pas par rang : l'intention, le tour moyen où le pas commence, les parties, et ce qui a suivi. Les autres plans sont comptés, et ne sont que dans le fichier ([`PlanTable`](../../Playbook/PlanTable.php)).
- **[La main de départ](#main), quand la liste l'a** : les mains gardées et leurs parties, la valeur d'une repioche, ou la carte sans poids qui l'empêche, la main ultime du premier plan, puis une ligne par carte, de la plus lourde à la plus légère, avec son échantillon et ses faits ([`HandTable`](../../Playbook/HandTable.php)). `Plans` compte ceux dont elle est une pièce ; leurs rangs ne sont que dans le fichier. La réponse à une main [se demande à part](#demander).
- **Ce qui n'est pas montré est compté** sous chaque table : les plays que personne n'a joués, et [ceux dont personne n'a écrit la ligne](#reponses). Le contre et les Units ne sont que dans le fichier.
- **[Ce que chaque play apporte et coûte](#etiquette)** suit la table, en points, quand son poids a ses huit sommes ; les plays joués qui ne les ont pas sont comptés dessous. Si aucun ne les a, rien n'est montré :

```text
 river-ward-detective-on-the-hunt → zetatech-faceplate (1>0:equipped) : value 38
   apporte : gagne des cartes (30), gagne de la Power (20), retire des €$ à l'adversaire (15), gagne des Gigs (15), retire des Gigs à l'adversaire (5)
   coûte : laisse l'adversaire gagner des cartes (35), laisse l'adversaire gagner de la Power (12)
```

<a id="api"></a>
## Lire le livre par l'API

Cinq lectures, un compte demandé. Elles lisent les fichiers, ni base ni moteur, et recopient chaque nombre sans rien additionner ni classer ; seule la réponse à une main se calcule. Les chemins sont ceux de n'importe quel jeu : le Core trouve celui qui sert un livre
([`PlaybookInterface`](../../../../Core/Contract/PlaybookInterface.php)), et [`CyberpunkPlaybook`](../../Playbook/CyberpunkPlaybook.php) répond pour celui-ci.

| `GET` | Ce qu'elle rend |
|---|---|
| `/api/cyberpunk_tcg/playbooks/yyr_river` | `deck`, `library`, `points`, `matchups` et `discarded` [du fichier](#playbook) : contre qui cette liste a été pesée |
| `/api/cyberpunk_tcg/playbooks/yyr_river?opponent=bbg&position=first` | les mêmes, et `plays` et `starts` à cette position : chaque play et [sa réponse](#reponses), chaque début avec sa ligne et ses issues |
| `/api/cyberpunk_tcg/plays/938aa89e60fe` | un play [à travers les listes](#a-travers) |
| `/api/cyberpunk_tcg/playbooks/yyr_river/plans?opponent=bbg&position=first` | [les plans d'une liste](#api-plans) |
| `/api/cyberpunk_tcg/playbooks/yyr_river/hand?position=first&hand=…` | [la réponse pour une main](#api-main) |
| `/api/cyberpunk_tcg/plays?cards=zetatech-faceplate` | [les pools et les plays](#api-index) que des cartes ouvrent |

**Une position à la fois** : un playbook pèse jusqu'à 9,4 Mo, une position en est un quatorzième quand la liste a affronté sept signatures. `opponent` et `position` vont ensemble. Une liste de la communauté garde son dossier : `playbooks/community/…`.

<a id="api-etiquette"></a>
**`label` est la seule clef calculée** des deux premières routes, celles des poids : [ce que la chaîne apporte et coûte](#etiquette), à côté des nombres d'un poids qui a ses huit sommes, et absente sinon. `brings` et `costs` sont deux listes, du plus grand au plus petit ; `gain` nomme la somme.

```json
{"brings": [{"gain": "cardsGained", "points": 30, "says": "gagne des cartes"}],
 "costs": [{"gain": "rivalPowerGained", "points": 12, "says": "laisse l'adversaire gagner de la Power"}]}
```

<a id="adresse"></a>
### Ce qui désigne un play dans une adresse

**Son `id`**, que la route d'une liste écrit sur chaque play : les douze premiers caractères du SHA-256 de ses cartes et de ses liens, écrits en un texte. Il se calcule, donc il n'est dans aucun fichier et ne change pas d'une dérivation à l'autre. Deux plays
de mêmes cartes, liées autrement, en ont deux. Pour un play lu dans `library.json` :

```bash
printf 'sketchy-ripper zetatech-faceplate | 1>0:equipped' | sha256sum | cut -c1-12   # 938aa89e60fe
```

Les cartes, une espace entre deux ; ` | ` ; les liens dans leur ordre, une espace entre deux. Un counter d'une seule carte n'a rien après ` | `, dont l'espace finale reste.

<a id="a-travers"></a>
### Un play à travers les listes

`play` est [sa ligne de la bibliothèque](#porte), avec son `id`. `lists` a une entrée par playbook écrit : `list`, `signature`, `legends`, et `answer` :

| `answer` | Ce que cela dit |
|---|---|
| `weighed` | une campagne au moins a écrit sa ligne pour cette liste ; `matchups` porte ses poids, par signature et par position, où une position peut encore être `unwritten` |
| `unwritten` | la liste a ses cartes, et aucune campagne n'a écrit sa ligne, dans aucun matchup ; `matchups` le dit partout |
| `discarded` | il est [écarté](#ecarter), `reason` dit pourquoi et `for` pour qui : `all`, tous les decks, ou `list`, cette liste seule |
| `no_access` | il manque une carte à la liste |

- **`discarded` se demande avant `no_access`**, [comme dans les fichiers](#reponses) : un play écarté pour tous l'est aussi pour une liste qui n'a pas ses cartes.
- **`withoutPlaybook`** nomme les listes suivies, hors communauté, qui n'ont pas de playbook : personne ne sait ce qu'elles diraient, ce n'est pas `no_access`.

<a id="api-plans"></a>
### Les plans d'une liste

| Paramètres | Ce que la route rend |
|---|---|
| aucun | `deck`, `library`, `named`, et pour chaque signature, puis pour le [généraliste](#generaliste), [ce que chaque position répond](#plan-reponse), ses plans seulement comptés, `total` |
| `position=first` | les plans **généralistes** à cette position ; `opponent` vaut `null` |
| `opponent=bbg&position=first` | les plans contre cette signature |

- **Vingt plans à la fois**, dans [l'ordre du livre](#combien-de-plans) : `limit` en demande d'autres, cent au plus, et `offset` dit par quel rang commencer. Cent plans contre une signature font 85 à 120 ko, et le généraliste en a jusqu'à 352. Après le dernier, `plans` est vide.
- **`rank` est ajouté à chaque plan** ; le reste est [celui du fichier](#ligne-plan). C'est le rang que donne la réponse à une main : `offset=7&limit=1` rend le plan 7, chez l'adversaire que nomme `answer.plans`, ou sans `opponent` s'il dit `generalist`.
- **Une position `unwritten`** n'a que cette réponse, sans nombre ni plans.

<a id="api-main"></a>
### La réponse pour une main

Elle rend ce que `make cyberpunk-playbook-hand` écrit avec `--format=json`, [par le même calcul](#demander), entière : `list`, `opponent`, `position`, `hand`, `board`, `faceDown`, `answer`, `sample`.

| Paramètre | Ce qu'il dit |
|---|---|
| `position` | `first` ou `second`, toujours demandée |
| `hand` | six cartes par leur slug, séparées par une virgule, répétées comme elles sont en main |
| `opponent` | contre cette signature ; sans elle, tous adversaires confondus |
| `board` | les Legends qui sont là ; sans lui, les trois ; vide, aucune |
| `faceUp` | celles du board déjà retournées |

- **Une main de six cartes qui n'a qu'une partie d'un plan a sa réponse** : `missing` nomme ce qui manque et sa chance, sur un plan ouvert comme sur [une croyance](#croyance).
- **Une main de moins de six cartes est refusée**, comme par la commande : le livre ne répond qu'au mulligan.
- **Chaque faute est une entrée de `error.violations`**, `{"message": "nope : 1 en main, 0 dans le main deck"}` ; `error.message` donne le main deck et les Legends.

<a id="api-index"></a>
### Des cartes à leurs plays

`cards` prend une carte ou plusieurs, une main et un board par exemple. La réponse est [celle de l'index](#pool-approche) :

| Clef | Ce qu'elle porte |
|---|---|
| `library`, `cards` | la bibliothèque, et les cartes demandées, chacune une fois |
| `withoutPlay` | celles qui ne sont dans aucun play du livre, ou dont le slug est mal écrit : l'index ne les distingue pas |
| `complete` | les pools complets, chacun avec ses `plays` et l'`id` de chacun, [son adresse](#adresse) |
| `approached` | les pools approchés : `cards`, `missing`, et `count`, combien de plays |

**D'une carte à ses pools, puis d'un pool à ses plays** : on demande la carte, on choisit un pool, et on demande les cartes de ce pool. *Zetatech Faceplate* approche ainsi 373 pools en 64 ko ; leurs 908 plays en feraient environ 300.

<a id="refus"></a>
### Ce qui n'est pas servi

| Ce qui se passe | Réponse |
|---|---|
| la liste n'a pas de playbook | `404 NO_PLAYBOOK` |
| aucune liste ne porte ce nom | `404 UNKNOWN_LIST` |
| la liste a un playbook, sans plans ni mains : huit des dix aujourd'hui | `404 NOT_IN_PLAYBOOK` |
| aucun livre n'est écrit, pour la route d'un play | `404 NO_BOOK` |
| aucun play n'a cet `id` | `404 UNKNOWN_PLAY` |
| une signature jamais affrontée, une position inconnue ou absente, une main refusée, aucune carte, un autre paramètre | `422 INVALID_QUESTION` ; le message dit ce qui se demande |
| un playbook ou l'index ne sort pas de la bibliothèque écrite, ou un fichier ne se lit pas | `409 INCONSISTENT_BOOK` ; [redériver](#deriver) les remet ensemble |
| le jeu ne sert pas de livre, ou n'existe pas | `404 UNSUPPORTED_GAME`, `404 UNKNOWN_GAME` |
| pas de compte | `401 UNAUTHENTICATED` |

**Un seul playbook d'une autre bibliothèque arrête la route d'un play**, et le message nomme la liste : la sauter ferait croire qu'elle n'a rien à dire. C'est ce que laisse `--deck=` quand la bibliothèque a changé.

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
### Un playbook

[`playbook-example.json`](playbook-example.json) est celui de *yyr_river*, avec [sa bibliothèque](playbook-example-library.json) : 23 plays, 12 débuts. Les deux sortent d'**une vraie campagne courte**, douze parties à la graine 12 contre *hanako_control_bbg* et *ola_rrg*, `mcts` des deux côtés à 5 tirages, six chaînes et six counters gardés par
siège. Il montre la forme : à une ou deux parties par nombre, il ne dit rien du deck. `PlaybookExampleTest` le redérive à l'octet, et `DeckPlaybookTest` tient ce qui suit.

| Ce qui s'y lit | Où |
|---|---|
| **un poids par adversaire** | `Sketchy Ripper → Zetatech`, en premier : value 16 contre `rrg`, 7 contre `bbg` |
| **aucune ligne écrite** | `Viktor Vektor → Adrenaline Converter`, second contre `rrg` |
| **la ligne, un DRIFT et deux BREAK** | *Viktor Vektor*, premier contre `bbg`, [ci-dessous](#exemple-break) |
| **une ligne tenue après une autre carte** | *River Ward*, second contre `rrg` : tenue 1 fois, un contre relevé sur 0 partie, et celui de l'autre carte dans [`heldDrifts`](#drift-tenu) |
| **un début qui est toute sa ligne** | `Adam Smasher → Mandibular Upgrade`, second contre `bbg` : `outcomes` vaut `null` |
| **pas d'accès** | aucun play de *Viktor Vektor* n'est dans le playbook de *hanako_control_bbg*, que le test dérive des mêmes parties, à l'autre position |

**N'y sont pas** : un counter d'une seule carte, un écart, une part jouée pendant le tour adverse, deux campagnes additionnées. Les tests les déclarent.

<a id="exemple-break"></a>
**Le début *Viktor Vektor*, premier contre `bbg`** : 4 parties, 1 où *Adrenaline Converter* le suit et tient la ligne, 1 DRIFT vers *Mantis Blades*, 2 BREAK.

```json
{"answer": "weighed", "campaigns": ["7948046ef001"], "games": 4, "wins": 3,
 "line": {"cards": ["viktor-vektor-sit-down-and-relax", "adrenaline-converter"], "links": [{"from": 1, "to": 0, "form": "equipped"}]},
 "outcomes": {
  "held": {"games": 1, "wins": 1, "value": {"games": 1, "total": 5, "inWins": 5}, "counter": {"games": 1, "none": 0, "cards": [{"card": "alt-cunningham-soulkiller-architect", "games": 1}, {"card": "hanako-arasaka-daughter-of-the-emperor", "games": 1}, {"card": "three-mouths-one-desire", "games": 1}, {"card": "trust-no-one", "games": 1}]}},
  "drifts": [{"card": "mantis-blades", "links": [{"from": 1, "to": 0, "form": "equipped"}], "games": 1, "wins": 1, "value": {"total": 0, "inWins": 0}, "counter": {"games": 1, "none": 1, "cards": []}}],
  "heldDrifts": [],
  "break": {"games": 2, "wins": 1, "counter": {"games": 2, "none": 0, "cards": [{"card": "alt-cunningham-soulkiller-architect", "games": 2}, {"card": "chrome-reverie", "games": 1}, {"card": "jackie-welles-pour-one-out-for-me", "games": 2}, {"card": "peace-offering", "games": 2}, {"card": "three-mouths-one-desire", "games": 1}]}},
  "gameOver": {"games": 0, "wins": 0, "counter": {"games": 0, "none": 0, "cards": []}}}}
```
