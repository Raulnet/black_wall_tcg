# Le graphe d'interaction d'un deck One Piece Card Game

Une interaction se lit entre une carte qui **demande** une chose — une cible, l'objet ou le sujet d'une condition, un
déclencheur, un coût — et ce qui la **fournit** : le texte d'une autre carte, une caractéristique imprimée, le Leader,
ou le règlement. Le graphe ne relie jamais deux cartes directement : il passe par une **clef**, fournisseur → clef →
demandeur. Les formes viennent du
[relevé de la one-piece E8/0.1](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md#formes-op),
découpées par les décisions de Raulnet (ADR 0610 à 0616, ADR 0619) ; rien n'est repris d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)). Le texte anglais fait foi,
une carte en double ne compte qu'une fois, par numéro
([ADR 0206](../../../../../docs/adr/0206-le-compilateur-one-piece-lit-le-texte-anglais-le-francais-est-un-plus.md)).

L'index d'une carte le lit ([ci-dessous](#index)), le rapport le compte sur le corpus et les listes
([comptes](#comptes)) ; le graphe d'un deck est une task suivante de
l'[étape E8](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/README.md).

<a id="vocabulaire"></a>
## Le vocabulaire fermé

Les clefs sont celles de [`Resources/Dictionary/interactions.json`](../../Resources/Dictionary/interactions.json),
validé par [`Interactions.schema.json`](../../Resources/Schema/Interactions.schema.json). Chaque entrée porte son
identifiant, sa famille, son libellé d'écran en anglais, ce qui la demande et ce qui la fournit dans le CardAst — par des
identifiants des dictionnaires du plugin, jamais par une forme imprimée —, la règle qui la définit, ses règles voisines
et une carte témoin par côté demandé et par fournisseur. Le test `InteractionsDictionaryTest` tient que chaque verbe
existe dans `instructions.json`, chaque mot-clef dans `keywords.json`, chaque filtre, catégorie, propriétaire et
comparateur dans `selector.json`, chaque zone, état, prédicat et modificateur dans son dictionnaire, chaque règle dans le
règlement, chaque témoin dans le corpus suivi et lu par le registre, chaque décision dans `docs/adr/`.

**Le fichier déclare la FORME d'une clef, pas la clef d'un deck** ([ADR 0612](../../../../../docs/adr/0612-une-clef-du-graphe-d-interaction-one-piece-porte-la-description-complete.md)) :
la clef se compose à la lecture, avec la description complète de ce qui est demandé. « {Straw Hat Crew} type Character
card with a cost of 2 or less » et « {Elbaph} type card » font deux clefs de la forme `type`, et les fournisseurs d'une
clef sont les cartes qui remplissent **toute** sa description.

<a id="composition"></a>
## La composition d'une description

Une description (la cible d'une instruction, l'objet ou le sujet d'une condition) fait **une** clef de caractéristique.
Son identifiant est la première forme de `composition.precedence` qu'elle porte, non niée — `name`, `type`, `attribute`,
`color`, `category`, `keyword`, `bound` — et tous ses filtres de `composition.refinements` et ses catégories la
complètent. L'ordre est celui du relevé (nom, type, attribut, couleur, catégorie, borne), le mot-clef lu placé avant la
borne : « Character card with 6000 power or less and a [Trigger] » est la clef `keyword` complétée par la borne.

Les filtres de `composition.separate` — l'état (`state`, « rested ») et les DON!! données (`given_don`) — ne se
remplissent pas par une carte imprimée : ils font chacun leur propre clef (`rested`, `opponent_don_given`) **en plus** de
la clef de caractéristique. `other_than` complète une description sans jamais la demander.

<a id="cotes"></a>
## Les côtés d'une demande

| Côté | Ce qui le range | Marque à l'écran |
|---|---|---|
| `own` | le propriétaire `your` du sélecteur ou de sa zone, un sujet `self_player` (« If you have ») | — |
| `unsided` | aucun côté nommé (`indefinite`) : « If there is a Character with a cost of 12 or more », « When a Character is K.O.'d » | *Your opponent can also fill it* ([ADR 0616](../../../../../docs/adr/0616-une-description-sans-cote-porte-une-marque-l-adversaire-peut-aussi-la-remplir-dans-le-graphe-one-piece.md)) |
| `self` | `owner: this`, une restriction `[DON!! xN]`, une fenêtre `[On K.O.]` : la carte se nourrit elle-même | — |
| `opponent` | le propriétaire `opponents` / `their`, un sujet `opponent_player` | la famille « Against the opponent » |

Une demande **sans côté** reste nourrie par les cartes de la liste qui remplissent sa description ; la marque dit
seulement que l'adversaire peut aussi la remplir, sans nœud de plus. Une demande **sur soi** n'a aucune clef de
caractéristique : elle est reliée au nœud règle qui la nourrit
([ADR 0614](../../../../../docs/adr/0614-une-carte-one-piece-qui-se-nourrit-elle-meme-entre-au-graphe-nourrie-par-la-regle.md)).

<a id="familles"></a>
## Les familles et leurs clefs

| Famille | Clefs | Ce qui demande | Ce qui fournit |
|---|---|---|---|
| `characteristic` | `name`, `type`, `attribute`, `color`, `category`, `bound` | un filtre de nom, de type, d'attribut, de couleur, une catégorie Événement ou Lieu, une borne de coût ou de puissance d'une description ; l'activation d'un Événement (8.5.4) | la caractéristique imprimée d'une carte de la liste, Leader compris ; pour la borne, le permanent inconditionnel d'une carte sur elle-même ; pour le nom, `treat_name_as` ([ADR 0611](../../../../../docs/adr/0611-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-one-piece-le-leader-aussi.md)) |
| `keyword` | `keyword` | un filtre `has_keyword` | un mot-clef imprimé ; un mot-clef donné (`grants`) |
| `leader` | `leader_condition` | une condition « your Leader … », par les sept formes du KPI [`leader_conditions`](kpi-leader-conditions.md#formes) | le Leader du deck ([ADR 0613](../../../../../docs/adr/0613-les-conditions-de-leader-entrent-au-graphe-d-interaction-one-piece-le-leader-en-est-le-fournisseur.md)) |
| `don` | `don_field`, `don_given`, `don_returned` | `DON!! −N`, une DON!! reposée en coût, un compte ; `[DON!! xN]` sur soi ; « When a DON!! card on your field is returned » | `add` depuis le deck DON!!, `set_active` ; `give_don` ; `DON!! −N`, `return` vers le deck DON!! ; les règles 6.4.1 et 6.5.5.1 |
| `life` | `life_taken`, `life_low`, `life_high` | prendre dans sa Vie ; « N or less Life cards » ; tout autre seuil de Vie | ajouter à sa Vie ; **retirer sa propre Vie** pour la Vie basse ([ADR 0619](../../../../../docs/adr/0619-retirer-sa-propre-vie-fournit-la-clef-vie-basse-dans-le-graphe-one-piece.md)) ; les règles 2.9.2 et 4.6.2.1 |
| `trash` | `trash` | jouer, prendre ou compter dans sa Défausse | défausser, mettre K.O. sa carte ; la règle 3.5.1 |
| `rested` | `rested` | « your rested Characters », « If this Character is rested » | reposer sa carte ; la règle 7.1.1.1 |
| `ko` | `ko` | `[On K.O.]` sur soi, « When a Character is K.O.'d » | mettre K.O. sa propre carte ; la règle 7.1.4.1.2 |
| `opponent` | `opponent_rested`, `opponent_bound`, `opponent_life_low`, `opponent_ko`, `opponent_trash`, `opponent_don_field`, `opponent_don_given` | une demande qui porte sur l'adversaire | les cartes du deck qui agissent sur lui : reposer, baisser coût ou puissance, retirer une Vie, mettre K.O., donner ses DON!! ; les règles 7.1.1.1, 4.6.2.1, 7.1.4.1.2, 3.5.1, 6.4.1, 6.5.5.1 ([ADR 0615](../../../../../docs/adr/0615-les-demandes-sur-l-adversaire-forment-une-famille-a-part-dans-le-graphe-d-interaction-one-piece.md)) |

Vingt-quatre formes en neuf familles : six de caractéristique, une de mot-clef, une de Leader, trois de DON!!, trois de
Vie, une de Défausse, une de carte reposée, une de K.O., sept contre l'adversaire.

<a id="regles"></a>
## La règle fournit

Sept numéros du règlement sont des fournisseurs, un nœud « règle » chacun
([ADR 0610](../../../../../docs/adr/0610-la-regle-du-jeu-compte-comme-fournisseur-dans-le-graphe-d-interaction-one-piece.md)) ;
un même numéro garde un seul libellé partout où il nourrit.

| Règle | Libellé | Clefs nourries |
|---|---|---|
| 6.4.1 | DON!! Phase | `don_field`, `opponent_don_field` |
| 6.5.5.1 | Giving DON!! in the Main Phase | `don_given`, `opponent_don_given` |
| 3.5.1 (avec 10.2.1.2) | K.O.'d Characters and activated Events | `trash`, `opponent_trash` |
| 2.9.2 (avec 5.2.1.7) | Starting Life | `life_taken`, `life_high` |
| 4.6.2.1 (avec 7.1.4.1.1.2) | Damage | `life_low`, `opponent_life_low` |
| 7.1.4.1.2 (avec 10.2.1.3) | The loser of a battle is K.O.'d | `ko`, `opponent_ko` |
| 7.1.1.1 (avec 10.1.4.1) | The attacker rests | `rested`, `opponent_rested` |

La règle 2.9.2 nourrit deux clefs du joueur, `life_taken` et `life_high` : les sept numéros nourrissent huit clefs de son
côté.

<a id="sans-clef"></a>
## Ce qui ne fait pas de clef

Nommé dans `withoutKey`, pour ne pas être écarté en silence :

- **la défausse de la main** (`trash` depuis `hand_zone`, 10.2.14) : fournie et jamais demandée — aucune carte ne lit
  « la carte défaussée » ; la carte qui arrive dans la Défausse nourrit la clef `trash` ;
- **une caractéristique imprimée d'une carte adverse** (« your opponent's {Animal} or {SMILE} type Characters ») :
  aucune carte de la liste ni aucune règle ne la remplit ; la demande se nomme dans les limites du graphe ;
- **une condition de Leader sur sa puissance ou son état** : le KPI `leader_conditions` ne la lit pas, et le graphe rend
  le même verdict que lui ; la part lue d'une même condition (le type, chez *Wire*, OP09-017) entre au graphe comme
  condition de Leader, la part non lue restant nommée à côté (ADR 0621).

Une condition de Leader que le Leader du deck ne remplit pas n'est pas une clef : elle se liste à part.

<a id="index"></a>
## L'index d'une carte

`Deck/Interaction/OnePieceInteractionIndex` lit une carte — son artefact CardAst et ses caractéristiques imprimées, face
anglaise — et rend ce qu'elle **demande** (une clef composée, son côté, le nœud qui la porte), ce qu'elle **fournit**
(par son texte, par ses caractéristiques, comme Leader) et ce qu'il ne lit pas, nommé avec sa raison. Il est pur : ni
base, ni fichier hors du dictionnaire. Une carte que le registre du compilateur ne dit ni `treated` ni `no_text` est
hors index, dite telle. Les règles qui fournissent n'appartiennent à aucune carte : le vocabulaire les rend par clef.
Les lecteurs par famille sont sous `Deck/Interaction/Reading/` ; ce qu'ils lisent et ce qu'ils nomment est dans leurs
docblocks.

Une description qui ne nomme aucun côté par son propriétaire, sa zone, sa référence ni son instruction prend le côté
de la constante `OnePieceNodeSide::OWNERLESS` : c'est le seul endroit où se tranche le doute de *Teach* (ST27-005).

Un test tient l'index d'accord avec le KPI [`effect_chains`](kpi-chains.md#effect-chains) sur les listes de
`Resources/Decks/` : chaque paire du KPI est une demande de la première carte que la seconde remplit
([ADR 0618](../../../../../docs/adr/0618-l-index-d-interactions-one-piece-s-ecrit-par-clef-a-cote-du-kpi-effect-chains.md)).

<a id="comptes"></a>
## Les comptes

`onepiece:interactions:report` (`make onepiece-interactions-report`) passe chaque numéro du corpus suivi, puis chaque
liste de `Resources/Decks/`, par l'[index](#index) et compte ce qu'il rend : il ne relit aucun CardAst par lui-même.
Sans base ni réseau ; sans un run complet d'artefacts (`make onepiece-ast-generate`) ou sans le registre du compilateur,
il dit pourquoi et sort en erreur, jamais sur une table de zéros. `--format=table|json|markdown`, `--deck=…` pour une
seule liste, `--output=…` pour écrire le rapport. Sa sortie markdown est suivie dans
[`interactions-counts.md`](interactions-counts.md) : relire son diff, un compte qui bouge est le résultat. Aucun seuil.

- **Une unité, le numéro** : un compte est le nombre de cartes (une carte en double ne compte qu'une fois, ADR 0206) qui
  portent au moins une demande de la forme sur ce [côté](#cotes), une fourniture par cette origine — leur texte, une
  caractéristique imprimée, le Leader —, ou une entrée non lue de cette raison. Une carte qui demande sur deux côtés
  compte dans les deux colonnes ; la colonne d'une liste (« demandent / fournissent ») la compte une fois.
- **Hors index** : une carte que le registre ne dit ni `treated` ni `no_text`, ou sans artefact, est comptée par son
  état, jamais comme une carte qui ne demande rien.
- **La règle n'appartient à aucune carte** : la colonne « Règles » nomme les numéros qui fournissent la forme
  ([ci-dessus](#regles)), sans compte.
- **Ce que le rapport ne voit pas** : la borne qu'un texte modifie selon le Leader du deck (« +12 cost ») n'est pas une
  fourniture de carte, elle se lit au graphe d'un deck ; une caractéristique imprimée par une carte adverse n'est jamais
  fournie (`opponent_characteristic`, [sans clef](#sans-clef)).
