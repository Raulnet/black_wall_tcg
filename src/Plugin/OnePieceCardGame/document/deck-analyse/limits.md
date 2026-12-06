# Les limites de l'analyse de deck One Piece

Quatorze KPI comptent ce que le règlement impose à toute partie ([`game-model.md`](game-model.md#ce-qui-n-est-pas-compte)) ;
dix lisent l'effet compilé, tel que l'index des effets et les artefacts le portent ([`kpi-effect.md`](kpi-effect.md#lecture)).
Chaque ligne ci-dessous dit ce qui n'est pas mesuré et ce qui le débloquerait. Les numéros sont ceux de
`../OnePiece_Regles_completes_fr_FR.md`, à points.

**Un KPI de l'effet n'en sait pas plus que le compilateur** : une carte qu'il ne lit pas en entier est listée à part
(`unread`), une lecture `resolved: true` fausse est comptée comme juste, et une famille que l'index ne range pas n'est
lue nulle part. Ce qui débloque ces lignes est un Set du compilateur
([README de E4](../../../../../docs/tasks/one-piece/E4-compilateur/README.md)) ; une description qu'un KPI ne lit
pas avec certitude est nommée, jamais devinée.

<a id="effets"></a>
## Ce qu'un effet change

| Ce qui n'est pas mesuré | Règle | Ce qui le débloquerait |
|---|---|---|
| <a id="pioche-par-effet"></a>ce que la pioche et la recherche par effet ajoutent aux cartes vues : `effect_draw_search` dit qui pioche ou cherche et combien, mais `seen_by_turn` et les autres tirages restent ceux de la phase de Pioche ; ce que la recherche rapporte n'est pas lu | 6.3.1, 11.3.1 | un modèle de pioche qui rejoue les effets (une simulation) ; ce que la recherche vise est lu par `effect_search_targets` |
| <a id="retrait-cible"></a>si un retrait trouve sa cible : `effect_removal` lit la borne imprimée, jamais le deck adverse ; un retrait de Leader ou de Lieu, un malus de puissance ne sont pas comptés | 4.11, 2.6 | une analyse « contre » un deck adverse, hors de l'étape |
| <a id="don-par-effet"></a>les DON!! d'un effet au-delà d'une résolution : `effect_don_acceleration.at_best` est un plafond — une résolution d'un seul effet, au premier tour payable, quelle que soit sa fenêtre — ; deux gains cumulés, les DON!! données et `[DON!! −X]` ne sont pas modélisés | 6.4.1, 6.5.5, 10.2.10 | une simulation de partie ; `[DON!! −X]` est un coût, lisible dans l'entrée de l'index |
| <a id="reduction-de-cout"></a>la réduction de coût : une carte est jouable sur son coût imprimé | 2.7.6 | une famille de l'index pour les effets qui modifient un coût, et leur condition |
| <a id="leader"></a>la capacité du Leader au-delà de ses lignes d'effet : ses gains de DON!! entrent au plafond, ses pioches sont listées à part (`leader`), le reste ne pèse pas | 2.9 | ses enchaînements sont relevés (`effect_chains`), pas pesés : une simulation |
| <a id="condition-non-lue"></a>une condition de Leader de forme non lue — la puissance ou l'état du Leader, une référence à alternatives — : comptée `unread` et nommée dans `unread_forms`, jamais supposée remplie ni fausse ; un Leader qui change de type ou de nom en partie | 8.3.3 | une forme de plus dans `OnePieceLeaderConditions`, quand une carte du corpus la demande |
| <a id="portee-du-si"></a>la portée d'un « si » : une ligne hérite de la condition de chaque instruction qui la précède dans l'effet (8.3.3, FAQ EB05-033) ; une carte dont le « si » ne porterait que sur sa phrase serait comptée conditionnelle à tort | 8.3.3 | la portée écrite par le compilateur dans l'artefact ([ADR 0324](../../../../../docs/adr/0324-la-condition-d-un-si-one-piece-porte-sur-les-instructions-qui-la-suivent.md)) |
| <a id="synergies-de-type"></a>les synergies de type entre cartes : `leader_conditions` dit quel type le Leader doit porter, pas quel type une carte cherche ou renforce chez une autre | 2.4 | `effect_chains` relève qui cherche, joue ou demande quel type ; un renforcement de type (« your {X} Characters gain ») reste à lire |
| <a id="cible-de-recherche"></a>la cible d'une recherche au tour où l'on cherche : `effect_search_targets` tire les cartes regardées dans le deck moins la carte qui cherche, sans retirer la main, la Vie ni les cartes déjà piochées ; une description à filtre non lu (`rested`, `no_base_effect`) n'est pas comptée | 11.3.1, 3.2.2 | un modèle de partie (une simulation) ; une forme de filtre de plus dans `OnePieceCardDescription`, quand une carte du corpus la demande |
| <a id="enchainement-valeur-modifiee"></a>une carte qui répondrait par une valeur qu'elle ne se donne pas elle-même sans condition : `effect_chains` et `effect_search_targets` lisent le coût et la puissance que le permanent de la carte lui donne sur le terrain ([valeur modifiée](kpi-search.md#valeur-modifiee)), jamais un bonus d'une autre carte, d'un effet résolu, sous une condition de partie, une restriction ou une valeur comptée (`modified_values.unread`) ; hors du terrain, la valeur reste imprimée, comme la FAQ le dit | 2.7.6, 2.6.3, 2.2.4.1, 8.1.3.3 | une simulation de partie, qui sait quels Personnages sont sur le terrain et ce qu'ils reçoivent |
| <a id="declenchement-deux-sources"></a>le `[Déclenchement]` d'une carte non lue : `life_triggers` et `effect_triggers.trigger_copies` lisent la face anglaise de chaque carte, `effect_triggers.copies` l'artefact anglais des seules cartes lues en entier ; une carte `partial` les fait diverger | 10.1.5.1 | un Set de plus au compilateur |
| <a id="defausse-en-partie"></a>quand une condition de Défausse ou de Vie tient : `effect_trash_life` lit le seuil et ce qui alimente la zone, jamais le nombre de cartes qu'elle porte à un tour donné | 3.1.4, 8.3.3 | une simulation de partie |
| <a id="valeurs-modifiees"></a>la Vie, le coût ou le Contre modifiés par un effet : chacun est lu tel qu'imprimé par les quatorze KPI qui ne lisent aucun effet ; seule une description d'un Personnage sur le terrain lit le coût et la puissance que la carte se donne ([valeur modifiée](kpi-search.md#valeur-modifiee)) | 2.9.4, 2.7.6, 2.10.3 | une famille de l'index pour les effets qui modifient ces valeurs |
| <a id="face-francaise"></a>une caractéristique de l'impression française que la face anglaise contredit : les quatorze KPI lisent la catégorie, le coût, la puissance, le Contre, les couleurs, les attributs et les mots-clefs de l'impression jouée, et seul le `[Déclenchement]` se lit sur la face anglaise ([ADR 0328](../../../../../docs/adr/0328-le-kpi-vie-one-piece-lit-le-declenchement-sur-la-face-anglaise.md)) ; sur le corpus, une seule carte reste contredite : `OP11-020`, `[Contre]` sur sa face anglaise et `[Principale]` sur son impression française (`counter_density`) | 2.10, 10.2.4 | une décision sur la face que lisent les quatorze KPI, carte par carte |

<a id="partie"></a>
## Ce qui dépend de la partie

- <a id="vie-en-main"></a>**La Vie perdue qui rejoint la main** (7.1.4.1.1.2) n'agrandit pas les cartes vues : elle
  dépend de ce que l'adversaire inflige, pas du deck. *Débloquerait* : un modèle de la partie adverse (une simulation),
  qu'aucune task de l'analyse ne porte.
- <a id="vue-pas-en-main"></a>**« Vue » ne dit pas « encore en main »** : une carte vue au tour T peut avoir été jouée,
  défaussée pour un Contre (7.1.3.1.1) ou posée. `playability`, `counter_density` et `blocker_density` sont des
  probabilités d'avoir **vu**, jamais de **tenir**. *Débloquerait* : une simulation de partie, hors analyse.
- <a id="mulligan"></a>**Aucune politique de mulligan** : `mulligan_gain` dit ce que la repioche offre au mieux
  (5.2.1.6, 5.2.1.6.1), jamais quand repiocher. *Débloquerait* : une politique nommée, mesurée sur des parties — ce qui
  demande un moteur.

<a id="corpus"></a>
## Ce qui vient du corpus et de la ligne de base

- <a id="type-deux-langues"></a>**Un type s'écrit dans la langue de l'impression jouée** : le corpus fusionne les deux
  listes ([ADR 0203](../../../../../docs/adr/0203-le-corpus-one-piece-fusionne-les-deux-listes-le-francais-gagne.md)),
  donc un même type peut donner deux groupes `type:…` et deux chemins de ligne de base qui ne se comparent pas
  ([le constat](corpus-baseline.md#ce-qui-est-distribue)). *Débloquerait* : la face anglaise de chaque carte
  ([E4/1.1](../../../../../docs/tasks/one-piece/E4-compilateur/1.1-le-corpus-porte-la-face-anglaise-de-chaque-carte.md)),
  qui donne un nom de type par carte quelle que soit l'impression.
- <a id="chemins-partiels"></a>**Des chemins de ligne de base partiels ou constants** : un chemin `type:…` n'existe que
  sur les decks qui jouent ce type, et une part des chemins ne distingue aucun deck par construction — tous deux
  nommés dans [`corpus-baseline.md`](corpus-baseline.md#bruit), leurs comptes dans sa task. *Débloquerait* : plus de
  listes dans `Resources/Decks/` pour les partiels ; rien pour les constants, qui sont la forme des payloads.

<a id="contrat"></a>
## Ce que le contrat refuse ou emprunte

- <a id="artefacts-absents"></a>**Les KPI de l'effet dépendent de fichiers ignorés par git** : sans artefacts ni index,
  neuf disent « non mesuré » ([ADR 0323](../../../../../docs/adr/0323-un-kpi-one-piece-qui-lit-l-effet-compile-dit-non-mesure-sans-artefacts.md)).
  `make db` les génère ; un `app:deck:analyse` lancé seul sur un poste neuf ne le fait pas. Des artefacts plus anciens
  que le compilateur sont lus tels quels. *Débloquerait* : rien côté analyse — c'est la stance de tout rapport du
  compilateur ([`../ast/README.md`](../ast/README.md#discipline)).
- <a id="moteur-hors-listes"></a>**La couverture par le moteur ne couvre que les listes de `Resources/Decks/`** : elle
  recopie le registre suivi du moteur, qui n'est écrit que pour elles ; une carte d'un deck construit ailleurs va dans
  `not_in_ledger`. *Débloquerait* : un registre du moteur sur le corpus entier, suivi — une décision du chantier moteur,
  qui est en Draft ([ADR 0325](../../../../../docs/adr/0325-la-couverture-d-un-deck-one-piece-par-le-moteur-se-lit-dans-son-registre-suivi.md)).

- <a id="checklist"></a>**L'analyse dépend d'une classe de l'écran du constructeur** : `legality` nomme une carte
  accusée par son numéro au moyen de `OnePieceDeckChecklist::numbers()` (`Deck/Build/State/`), qui sert d'abord
  l'écran. *Débloquerait* : déplacer cette conversion hors de `Build/State/`, vers la légalité elle-même — un
  déplacement de code, sans changement de sortie.
- <a id="parametre-inconnu"></a>**Un paramètre inconnu est refusé**, jamais recopié : `parameters` ne porte que
  `onThePlay` ([utilisation](README.md#utilisation)). Les tours mesurés (1 à 10) et les deux sièges sont fixes (⚖️ E3-5,
  [ADR 0204](../../../../../docs/adr/0204-e3-one-piece-s-ouvre-avant-e4-l-analyse-de-deck-sans-compilateur.md)).
  *Débloquerait* : un paramètre ancré dans une règle, ajouté avec sa task.
- <a id="ecran"></a>**Aucun écran d'analyse** (palier B) : les payloads se lisent en base ou par la commande.
  *Débloquerait* : le palier B du [cadrage de l'étape](../../../../../docs/tasks/one-piece/E3-analyse-de-deck/CADRAGE.md).

<a id="graphe"></a>
## Ce que le graphe d'interaction ne lit pas

Le [graphe d'un deck](interactions.md#graphe) passe chaque carte par l'[index](interactions.md#index) : il n'en sait
pas plus que lui, ni que le CardAst qu'il lit
([relevé de la 0.1](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/0.1-ce-que-le-graphe-d-interaction-d-un-deck-one-piece-demande.md#ne-se-lit-pas-op)).
Ce qui ne fait pas arête est **listé à part avec sa raison** (`Deck/Interaction/Graph/OnePieceGraphAside`), jamais
écarté en silence ; les raisons de l'index sont celles de `Deck/Interaction/OnePieceInteractionUnread`. Le compte de
chaque raison, sur le corpus et par liste, est dans [`interactions-counts.md`](interactions-counts.md#corpus-non-lus).

<a id="graphe-non-lu"></a>
### Ce que l'index nomme sans en faire une clef

- <a id="graphe-description-non-lue"></a>**Une description que `OnePieceCardDescription` ne lit pas**
  (`description_unread`) : un filtre ou une catégorie hors de ses formes (`leader_or_character`, `leader`,
  `multicolored`…) — aucune carte ne peut être dite y répondre, comme au KPI. Dans les listes de référence : OP17-017
  (Ace), EB05-057 et OP09-106 (Robin). *Débloquerait* : une forme de plus dans `OnePieceCardDescription`, quand une
  carte du corpus la demande.
- <a id="graphe-hors-vocabulaire"></a>**Une forme que le dictionnaire ne déclare pas sur ce côté**
  (`outside_vocabulary`) : un état autre que « reposé », une Vie adverse haute, les DON!! données aux Personnages du
  joueur (`given_don`). Un côté n'est déclaré que s'il a une carte témoin lue
  ([fiche 1.1](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/1.1-le-vocabulaire-des-clefs-d-interaction-one-piece.md)).
  *Débloquerait* : une clef ou un côté de plus dans `Resources/Dictionary/interactions.json`, avec son témoin.
- <a id="graphe-caracteristique-adverse"></a>**Une caractéristique imprimée d'une carte adverse**
  (`opponent_characteristic`, entrée `withoutKey` du dictionnaire) : « your opponent's {Animal} or {SMILE} type
  Characters » — aucune carte de la liste ni aucune règle ne la remplit ; le graphe ne voit pas le deck adverse.
  *Débloquerait* : une analyse « contre » un deck adverse, hors de l'étape.
- <a id="graphe-absence"></a>**Une condition d'absence** (`absence`, « if you have no other [King] ») : elle demande
  qu'une carte ne soit **pas** là, ce qu'aucune arête fournisseur → clef ne dit
  (`Deck/Interaction/Reading/OnePieceConditionDemands`). Dans les listes de référence : deux chez Kaido.
  *Débloquerait* : une arête d'un autre genre, qu'aucune décision ne pose.
- <a id="graphe-condition-de-leader-non-lue"></a>**Une condition de Leader de forme non lue**
  (`leader_condition_unread`) : la puissance ou l'état du Leader, une feuille niée ou à alternatives — le KPI
  `leader_conditions` ne la lit pas ([limite](#condition-non-lue)), et le graphe rend le même verdict que lui. La part
  lue d'une même condition garde sa clef (*Wire*, OP09-017,
  [ADR 0621](../../../../../docs/adr/0621-une-condition-de-leader-a-moitie-lue-entre-au-graphe-par-sa-part-lue.md)).
  *Débloquerait* : une forme de plus dans `OnePieceLeaderConditions`.
- <a id="graphe-caracteristique-recue"></a>**Un type ou un attribut reçu par le texte** (« treated as a card with all
  card names, types, and attributes ») : seul `treat_name_as` fait fournir un nom par le texte, et une ligne de
  mot-clef ou `grants` un mot-clef (`Deck/Interaction/Reading/OnePieceTextProvisions`) ; aucune carte ne fournit un
  type ni un attribut par son texte ([comptes](interactions-counts.md#corpus-formes)). *Débloquerait* : une fourniture
  de type et d'attribut par le texte, lue dans le CardAst.
- <a id="graphe-combien-et-quand"></a>**Combien et quand** : une clef nourrie dit qu'un fournisseur existe dans la
  liste ou dans le règlement, jamais qu'il suffit en nombre ni à quel tour il est là — « 2 or more DON!! cards … at the
  same time » n'est pas deux `DON!! −1` ; une valeur qu'une carte reçoit d'une autre n'est pas lue
  ([limite](#enchainement-valeur-modifiee)). *Débloquerait* : une simulation de partie.

<a id="graphe-hors"></a>
### Ce qui est hors du graphe

- <a id="graphe-hors-index"></a>**Une carte `partial` ou `unread`** du registre du compilateur
  (`resources/ast-coverage/one_piece.cards.json`), ou sans artefact, est hors index et hors graphe, dite avec son état,
  jamais comptée comme une carte qui ne demande rien ([comptes](interactions.md#comptes)) : 39 `partial` et 37
  `unread` sur le corpus, aucune dans les six listes de `Resources/Decks/`
  ([comptes](interactions-counts.md#listes)). *Débloquerait* : un Set du compilateur.
- <a id="graphe-defausse-de-la-main"></a>**La défausse de la main** (`trash` depuis `hand_zone`, 10.2.14 ; entrée
  `withoutKey` `hand_discard`) : fournie et jamais demandée, aucune carte ne lit « la carte défaussée » ; la carte qui
  arrive dans la Défausse nourrit la clef `trash` ([sans clef](interactions.md#sans-clef)). *Débloquerait* : une carte
  du corpus qui la demande.
- <a id="graphe-deck-don"></a>**Le deck DON!!** : le graphe lit le Leader et le deck principal, tels que l'analyse les
  lit ; le deck DON!! n'en fait pas partie (`Deck/Interaction/OnePieceDeckInteractions`). Ce qu'il apporte passe par
  les règles 6.4.1 et 6.5.5.1 et par le texte qui ajoute une DON!! depuis le deck DON!!
  ([familles](interactions.md#familles)). *Débloquerait* : rien côté graphe — une carte DON!! n'a pas de texte.

<a id="graphe-a-part"></a>
### Ce qu'un deck ne nourrit pas

- <a id="graphe-sans-fournisseur"></a>**Une demande que rien ne nourrit** (`no_provider`) : aucune carte de la liste,
  ni le Leader, ni une règle. Dans les listes de référence : OP16-118 `[Monkey.D.Luffy]` chez Ace ; cinq chez Luffy
  (*Antlerkov*, *Prisoner of Impel Down* ×3, un `opponent_bound` d'OP16-039 qu'aucune carte ne baisse)
  ([fiche 2.3](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/2.3-onepiecedeckinteractions.md)). Une
  demande adverse sans fournisseur dit que le deck n'agit pas sur l'adversaire de cette façon, jamais que l'adversaire
  ne la remplira pas. *Débloquerait* : rien — c'est une lecture du deck, pas un manque du graphe.
- <a id="graphe-seule-carte"></a>**Une demande que seule sa propre carte nourrit** (`only_itself`) : une clef demande
  une **autre** carte ou une règle (`Deck/Interaction/Graph/OnePieceGraphKeys`), et les exemplaires d'un numéro sont
  une seule carte — OP18-014 demande un `{Alabasta}` qu'il est seul à porter dans la liste d'Ace, et reste à part même
  si ses autres exemplaires sont dans le deck. C'est une lecture à confirmer à l'écran. *Débloquerait* : une décision
  sur ce que « une autre carte » veut dire pour les exemplaires d'un même numéro.

<a id="graphe-lectures"></a>
### Les lectures du graphe à connaître

- <a id="graphe-sans-cote"></a>**Une description sans côté : question ouverte** (*Teach*, ST27-005, « K.O. up to 1
  Character with a cost of 3 or less »). Une description qu'aucun propriétaire, zone, référence ni instruction ne situe
  prend le côté de la constante `OWNERLESS` de `Deck/Interaction/Reading/OnePieceNodeSide`, seul endroit où ce doute
  se tranche ; il **n'est pas tranché**, et la constante vaut `Unsided`.
  - *Lecture A* (la valeur de la constante) : une demande sans côté, nourrie par les cartes de la liste qui
    remplissent la description, marquée « Your opponent can also fill it »
    ([ADR 0616](../../../../../docs/adr/0616-une-description-sans-cote-porte-une-marque-l-adversaire-peut-aussi-la-remplir-dans-le-graphe-one-piece.md)).
  - *Lecture B* : un retrait que l'usage dirige vers l'adversaire, `Opponent` — sa borne devient un `opponent_bound`,
    son K.O. un `opponent_ko`, et ce que la même cible fournit (K.O., Défausse) passe du côté adverse.
  - *Ce que B change*, mesuré dans les fiches
    [2.1](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/2.1-onepieceinteractionindex.md#mesures-one-piece-e8-2-1)
    et [2.3](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/2.3-onepiecedeckinteractions.md) : sur le
    corpus, `bound` sans côté 128 → 31 cartes, `opponent_bound` 475 → 569, demandes adverses 538 → 633 cartes,
    « your or your opponent's Life cards » sort du vocabulaire ; au grain d'un deck, Teach 34 nœuds · 117 arêtes →
    33 · 110 (la clef sans côté « cost of 3 or less » rejoint `opponent_bound`), Luffy 27 · 73 → 26 · 60
    (« {Impel Down} type Character » devient `opponent_characteristic`), Kaido 52 → 50 arêtes ; Ace, Koala et Robin
    ne bougent pas. La constante décide de toute description sans côté du corpus, pas de la seule carte de Teach.
- <a id="graphe-leader-recherche"></a>**Le Leader fournisseur d'une recherche dans le deck** : une caractéristique
  imprimée fournit, Leader compris
  ([ADR 0611](../../../../../docs/adr/0611-une-caracteristique-imprimee-compte-comme-fournisseur-dans-le-graphe-d-interaction-one-piece-le-leader-aussi.md)),
  y compris pour « look at 5 cards from the top of your deck … {X} type card », où le Leader n'est jamais
  (`Deck/Interaction/Graph/OnePieceKeyProviders`). L'arête dit que le Leader remplit la description, pas qu'une
  recherche peut le trouver. *Débloquerait* : une décision qui écarte le Leader d'une description lue dans le deck,
  si l'écran en est brouillé.
- <a id="graphe-ecart-effect-chains"></a>**L'écart épinglé avec `effect_chains`** : *Moby Dick* (OP16-021, liste
  d'Ace), « look at 3 cards … and add up to 1 card to your hand » — le KPI apparie la recherche à chacune des 14 autres
  cartes de la liste (sa relation est une sélection, quoi qu'elle sélectionne) ; l'index n'en fait aucune clef, une
  description « any card » ne portant aucune forme du dictionnaire. Les 14 paires sont épinglées dans le test d'accord
  ([vérification](verification.md#graphe-accord-effect-chains)). *Débloquerait* : rien — les deux lectures sont
  voulues, et le test échoue si l'écart bouge.
- <a id="graphe-give-don"></a>**`give_don` se lit comme une demande de `don_field`** : donner une DON!! prend une
  DON!! du terrain (`Deck/Interaction/Reading/OnePieceInstructionDemands`) ; c'est une demande, pas une fourniture —
  les fournisseurs de `don_field` restent la règle 6.4.1 et le texte qui ajoute ou redresse une DON!!. Dans les listes
  de référence, trois demandeurs en dépendent : OP16-021 (Ace, seul demandeur de sa clef), OP16-052 (Luffy), EB05-057
  (Robin) ([fiche 2.3](../../../../../docs/tasks/one-piece/E8-graphe-d-interaction/2.3-onepiecedeckinteractions.md)).
  `set_active` et `return` d'une DON!! ne sont pas lus comme demandes.
- <a id="graphe-grants"></a>**`grants` vers une autre carte** : un mot-clef donné par le texte fait remplir la
  description à la carte telle que son texte la fait (`Deck/Interaction/Reading/OnePieceTextProvisions`,
  `Deck/Interaction/Graph/OnePieceKeyProviders`), et un `grants` vers une **autre** carte du joueur est lu comme s'il
  touchait la carte elle-même ; seul un `grants` vers l'adversaire est écarté. Aucune arête des six listes n'en
  dépend. *Débloquerait* : une fourniture qui porte sa cible, quand une liste en dépend.
