# Le graphe d'interaction d'un deck Cyberpunk TCG

Une interaction se lit entre une carte qui **demande** une chose — un déclencheur, une condition, une cible, un
compte — et ce qui la **fournit** : le texte d'une carte, une caractéristique imprimée, ou le règlement. Le graphe ne
relie jamais deux cartes directement : il passe par une **clef**, fournisseur → clef → demandeur. Les formes viennent
du [relevé de l'arbre d'interaction](../../../../../docs/tasks/cyberpunk/E5-analyse-de-deck/0.2-ce-que-l-arbre-d-interaction-demande.md#formes),
découpées par les décisions de Raulnet (ADR 0597 à 0601) ; rien n'est repris d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)).

<a id="vocabulaire"></a>
## Le vocabulaire fermé

Les clefs sont celles de [`Resources/Dictionary/interactions.json`](../../Resources/Dictionary/interactions.json),
validé par [`Interactions.schema.json`](../../Resources/Schema/Interactions.schema.json). Chaque entrée porte son
identifiant, sa famille, son libellé d'écran en anglais, ce qui la demande et ce qui la fournit dans le CardAst, la
règle qui la définit et une carte témoin par côté. Un test tient que chaque règle citée existe dans le règlement,
chaque verbe dans `verbs.json`, chaque mot-clef parmi les mots-clefs d'effet de `keywords.json`, chaque carte témoin
dans le corpus suivi et chaque décision dans `docs/adr/`.

Trois entrées sont **paramétrées** par un vocabulaire fermé qu'elles ne recopient pas : `keyword` par les mots-clefs
d'effet de `keywords.json` (`keyword:blocker`), `tag` par les classifications imprimées du corpus, écrites en
capitales comme le texte les imprime (3.13.1.2, `tag:ARASAKA`), `color` par les couleurs de `targets.json`
(`color:blue`).

<a id="familles"></a>
## Les familles et leurs clefs

| Famille | Clefs | Ce qui demande | Ce qui fournit |
|---|---|---|---|
| `keyword` | `keyword:{mot-clef}` | un mot-clef d'effet lu : l'événement `use`, la condition `has`, l'instruction `use`, un filtre de cible | la ligne qui l'imprime en tête, une instruction `give` / `have` ; la règle 11.28.2 pour « When this Unit uses {Blocker} » |
| `characteristic` | `tag:{TAG}`, `color:{couleur}`, `type:gear_equipped`, `type:program_played`, `type:unit_played`, `type:gear_played` | un nœud qui porte `tags`, `colors`, l'état `equipped`, un événement `play` d'un type | la classification, la couleur ou le type imprimés d'une autre carte ([ADR 0598](../../../../../docs/adr/0598-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md)) |
| `gig` | `gig:street_cred`, `gig:value_pair`, `gig:min_max`, `gig:parity`, `gig:threshold`, `gig:different_values`, `gig:card_characteristic`, `gig:die_event` | une lecture de `CyberpunkGigReader` (2.8), rangée par façon de lire | chaque genre de changement de Gig (`CyberpunkGigChanges`) nourrit chaque sous-clef ; la règle 8.6.5 ([ADR 0599](../../../../../docs/adr/0599-la-valeur-d-un-gig-est-une-sous-clef-par-facon-de-lire-dans-le-graphe-d-interaction.md)) |
| `steal` | `event:steal` | un événement `steal` | une instruction `steal` d'un ami ; la règle 9.20.1.2 |
| `call` | `call:legend` | un déclencheur `{Call}`, une Legend amie face visible | une instruction `call` ; la règle 11.14 |
| `defeat` | `event:defeated` | un déclencheur `{Defeated}`, un événement `defeat` subi par une carte amie | une instruction `defeat` qui peut viser une carte amie ; la règle 11.4.2.3 |
| `trash` | `zone:trash` | une instruction qui prend dans le trash, un compte du trash | une instruction `discard`, `defeat` ou `trash` ; les règles 4.14 et 11.4.2.3 |
| `discard` | `event:discard` | la carte défaussée lue | une instruction `discard` d'un ami |
| `rival` | `rival:keyword:{mot-clef}`, `rival:tag:{TAG}`, `rival:event:steal`, `rival:gig:value`, `rival:gig:change` | une demande que le CardAst dit porter sur l'adversaire | rien ([ADR 0601](../../../../../docs/adr/0601-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction.md)) |

<a id="regles"></a>
## Les règles qui fournissent

Le règlement nourrit six clefs sans aucune carte, et chaque nœud « règle » porte son numéro
([ADR 0597](../../../../../docs/adr/0597-la-regle-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md)) :

| Règle | Ce qu'elle fait | Clefs | Nourrit |
|---|---|---|---|
| 11.14 | l'appel d'une Legend, une fois par tour | `call:legend` | toute demande |
| 9.20.1.2 | une Unit de puissance 1+ qui attaque vole | `event:steal` | toute demande |
| 8.6.5 | un Gig entre à chaque Start Phase | les huit `gig:*` | toute demande |
| 4.14 | un Program joué part au trash | `zone:trash` | toute demande |
| 11.4.2.3 | le perdant d'un combat est vaincu | `event:defeated`, `zone:trash` | toute demande |
| 11.28.2 | un {Blocker} s'active en réaction | `keyword:blocker` | une demande sur soi seule |

**Une demande sur soi que la règle nourrit est une arête vers le nœud règle** — « When this Unit steals a Gig »,
« When this Unit uses {Blocker} » ([ADR 0600](../../../../../docs/adr/0600-une-carte-qui-se-nourrit-elle-meme-est-dans-le-graphe-nourrie-par-la-regle.md)).
**La défausse lue par la capacité qui défausse n'en est pas une** (*Caliber*, *Overwatch*, *Shattered Memories*) :
aucune règle ne nourrit `event:discard`, et la demande reste hors du graphe, nommée.

<a id="lecture"></a>
## Comment l'index lit une carte

`Deck/Interaction/CyberpunkInteractionIndex` rend, pour une carte, ce qu'elle demande, ce qu'elle fournit et ce que
son CardAst ne lui permet pas de lire. C'est une fonction pure du CardAst que la population compile en mémoire et
des caractéristiques imprimées de la carte ; ses lecteurs vivent sous `Deck/Interaction/Reading/`, un par famille de
formes, et le côté d'une demande est décidé en un seul endroit (`CyberpunkDemandCollector`).

**Le côté se lit sur le nœud, jamais ailleurs** (`CyberpunkNodeSide`) :

| Le nœud porte | Côté | La demande |
|---|---|---|
| `allegiance: rival`, `owner: rival`, un `players` qui nomme le rival, l'`allegianceByRule` de la cible d'une attaque ou d'un combat (9.3.2.1, 9.16) | rival | une clef `rival:…` de la famille « contre l'adversaire » |
| un pronom (« that Unit », « it », « its ») et son `antecedent` | celui de l'antécédent | celle de l'antécédent ([ADR 0603](../../../../../docs/adr/0603-le-cardast-cyberpunk-1-6-resout-les-pronoms-et-le-cote-d-une-cible-d-attaque.md)) |
| `ref: this` | soi | une demande sur soi (ADR 0600) |
| `ref: this` avec `designates: equipped_card`, `ref: you`, `allegiance: friendly`, `owner: you` | propre | une demande du deck |
| aucun côté (« a Unit », « an ARASAKA Unit ») | quelconque | une demande du deck : ses propres cartes la nourrissent |
| un pronom sans `antecedent` | non dit | `unread`, `unresolved_reference` |
| aucun côté et aucun `allegianceByRule`, sur la cible d'une attaque ou d'un combat | non dit | `unread`, `opposing_side_unstated` |

L'objet d'une condition `is` (« If that Unit is an AI ») se lit sur le côté de son **sujet**. Un fournisseur par le
texte qui agit sur le rival (« A Rival discards 1 », « Defeat a rival Unit ») est compté à part et ne nourrit jamais
le deck ; un renvoi dans une instruction (« defeat it », « trash them ») est la carte de celui qui la joue.

**Ce que l'index ne lit pas est nommé** (`CyberpunkInteractionUnread`), avec la clef qu'il serait et ce qu'il faudrait
au compilateur : un pronom sans antécédent, une cible de combat sans côté, un Gig désigné par un pronom sans antécédent
(`referenced_gig` de `CyberpunkGigReader`), une clef hors du vocabulaire, un nœud `unparsed`. Le corpus n'en porte
aucun depuis le schéma 1.6 du CardAst. Rien n'est lu dans le texte anglais, et
aucune carte n'est réglée par une liste.

`cyberpunk:interactions:report` publie les comptes par clef sur le corpus suivi et les huit listes, sans base ni
réseau (`--format=table|markdown|json`).

<a id="graphe"></a>
## Le graphe d'un deck

`Deck/Interaction/CyberpunkDeckInteractions::of(CyberpunkDeckPopulation)` rend un `CyberpunkInteractionGraph` :
des nœuds **clef**, **carte** et **règle**, et des arêtes fournisseur → clef et clef → demandeur, jamais carte →
carte. Le deck se croise clef par clef, chaque carte lue une fois par l'index.

- **Une clef entre au graphe quand une carte du deck la demande.** Elle est nourrie par la liste (un texte, une
  caractéristique imprimée), par une règle, par rien — une demande sans fournisseur, marquée `unfed` —, ou elle est
  de la famille « contre l'adversaire », marquée `rival`, sans aucun fournisseur. Une clef que la liste fournit sans
  que rien ne la demande n'y entre pas.
- **Une caractéristique ne nourrit que les types que la demande nomme** : « a BRAINDANCE Program » est nourri par un
  Program BRAINDANCE, pas par une Unit BRAINDANCE. Une demande qui ne nomme aucun type est nourrie par toute carte.
- **Une règle entre avec la clef qu'elle nourrit** : `every` dès qu'un demandeur est là, `self` seulement pour une
  demande sur soi (11.28.2). Un nœud règle par numéro, quelles que soient les clefs qu'il nourrit.
- **Chaque nœud clef porte ses comptes** : cartes et exemplaires fournisseurs, cartes et exemplaires demandeurs, ses
  règles. L'écran replie une clef très peuplée sans rien recompter
  ([ADR 0598](../../../../../docs/adr/0598-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-cyberpunk.md),
  [ADR 0599](../../../../../docs/adr/0599-la-valeur-d-un-gig-est-une-sous-clef-par-facon-de-lire-dans-le-graphe-d-interaction.md)) ;
  le graphe ne plie rien lui-même.
- **Deux listes restent hors du dessin, nommées** : `selfContained`, une demande sur soi qu'aucune règle ne nourrit
  (la défausse lue par la carte qui défausse, ADR 0600), et `unread`, ce que le CardAst ne laisse pas lire.
- **L'ordre est déterministe** : les clefs dans l'ordre des familles du vocabulaire puis par clef, les cartes Legends
  d'abord puis par nom, les règles par numéro, les arêtes par leurs deux bouts. Deux constructions du même deck sont
  égales, quel que soit l'ordre de ses cartes.

`cyberpunk:interactions:report --graphs` mesure le graphe des huit listes (nœuds, arêtes, temps de construction) ;
`--deck={liste}` le détaille clef par clef.

<a id="perimetre"></a>
## Ce que le graphe compte

Les 3 Legends et le main deck ; le sideboard n'entre pas
([ADR 0592](../../../../../docs/adr/0592-le-sideboard-est-hors-de-l-analyse-cyberpunk.md)). Le CardAst lu est celui
que la population compile en mémoire
([ADR 0584](../../../../../docs/adr/0584-l-analyse-cyberpunk-lit-le-cardast-complet-recompile-en-memoire.md)) : aucun
artefact, aucune commande de génération.
