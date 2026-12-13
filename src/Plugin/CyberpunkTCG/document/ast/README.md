# Le compilateur du texte Cyberpunk TCG — ce qu'un CardAst porte, et comment lui demander son état

Ce document est le **point d'entrée** de tout travail sur le compilateur du texte anglais des cartes Cyberpunk TCG
(`src/Plugin/CyberpunkTCG/Ast/`). Il ne porte **aucun compte** : une couverture est une mesure, elle se demande à
`cyberpunk:ast:coverage` et se publie dans la fiche de la task qui l'a produite
([2.1](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md),
[2.2](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.2-les-trois-lignes-en-question-se-compilent.md),
[2.3](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.3-les-ecarts-de-la-relecture-sont-corriges.md),
[2.4](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.4-gunpoint-diplomacy-et-cyberpsychosis-se-compilent.md),
[2.5](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.5-le-texte-herite-d-un-gear.md),
[2.6](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.6-le-compilateur-suit-la-faq-officielle.md),
[2.7](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.7-riot-shield-reboot-optics-et-synapse-burnout.md),
[2.8](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.8-le-compilateur-apprend-les-renvois.md),
section `## Mesures`).

Le compilateur lit le texte **anglais** de chaque **carte** (`official_rules_text_en` du corpus suivi
`Cards/cards.json`), une fois par carte et jamais par impression ; il est hors ligne, déterministe (même corpus, mêmes
octets), sans base ni réseau, sans aucun modèle de langue, et n'importe aucune classe d'un autre plugin
([ADR 0064](../../../../../docs/adr/0064-un-plugin-ne-partage-aucun-outil-avec-un-autre.md)). Le Set prioritaire est
« Welcome to Night City — Retail » ([ADR 0534](../../../../../docs/adr/0534-le-cardast-cyberpunk-se-lance-le-set-welcome-to-night-city-retail-d-abord.md)) ;
le code est générique, et l'appartenance d'une carte à un Set se lit de ses impressions (`printings[].set.code`).

## Ce qu'un artefact porte

<a id="artefact"></a>

Un fichier JSON par carte, validé par [`Resources/Schema/CardAst.schema.json`](../../Resources/Schema/CardAst.schema.json)
(version `1.6`) :

| champ | ce qu'il dit |
|---|---|
| `card` | le slug, le numéro de l'impression par défaut, le nom, le type, et les Sets de ses impressions |
| `text` | le texte anglais tel quel, ou `null` |
| `computedFrom` | le corpus, la révision du règlement, la version des dictionnaires |
| `status` | `complete`, `partial`, `unparsed`, `empty` — lu des lignes |
| `lines` | les lignes dans l'ordre imprimé : une ligne est un paragraphe, donc un effet (10.1.2, 10.1.3) |

Une **ligne** dit son `genre` tel que le règlement le range, et la `rule` qui le définit :

| genre | règle | ce que c'est |
|---|---|---|
| `triggered` | 10.16 | un mot-clef déclencheur en tête (`{Play}`, `{Attack}`, `{Call}`, `{Defeated}`), ou un déclencheur écrit en clair (« When… », « At the end of your turn, », « The first time… each turn, », « The next time… this turn, ») |
| `activated` | 10.18 | un coût d'activation en tête : `{Spend}` (11.19), `N €$` (11.20), dans l'ordre imprimé (10.19.3) |
| `persistent` | 10.22 | ce qui s'applique tant que sa source est là : une permission, une interdiction, un bonus, un coût modifié |
| `replacement` | 10.24 | « would … instead », et la protection contre le vol ([ADR 0528](../../../../../docs/adr/0528-une-protection-contre-le-vol-annule-le-deplacement-du-de-au-moment-ou-il-bougerait.md)) |
| `program_effect` | 4.14 | le texte d'un Program, résolu quand il est joué |
| `keyword` | 11.26 | un mot-clef d'effet seul (`{Blocker}`, `{Go Solo}`, `{Adrenaline}`) ; son rappel n'est pas compilé |
| `choice_options` | 10.31 | les options `//` d'un « Choose one effect » posé par la ligne précédente (`ofLine`) |
| `equip_reminder` | 4.10 | « (Equip to a friendly Unit or face-up Legend.) » |
| `rules_reminder` | — | une ligne entière entre parenthèses qui rappelle une règle (« (Units with power 0 don't steal Gigs.) ») |
| `flavour` | — | une ligne d'ambiance (`[Flavour] …`, une citation entre guillemets) : pas une capacité, et la ligne le dit |

Sur un **Gear**, une ligne de capacité dit aussi qui la porte, son `bearer` ([ci-dessous](#gear)). Un pronom porte ce
qu'il désigne, son `antecedent`, et la cible d'une attaque ou d'un combat le côté que la règle lui donne
([ci-dessous](#renvois)).

Une **capacité** porte ses `triggers` (un ou plusieurs : deux mots-clefs en tête déclenchent chacun l'effet, 10.17.1,
[ADR 0518](../../../../../docs/adr/0518-play-et-attack-entre-accolades-sont-des-declencheurs.md)), `quick` (11.30), son
`cost`, sa `condition` de tête, et ses `effects` dans l'ordre (10.2) : des **instructions** (un verbe du vocabulaire,
sa modalité, l'acteur, la cible et ses filtres, la quantité, la durée, la zone, le lien à l'instruction précédente —
`then`, `if_you_do`, `otherwise`, `instead`), des **choix** (« Choose one effect », `//`, « choose both instead »,
« chooses whether »), des **déclencheurs qu'un effet crée** (`delayed` : « The next time … this turn, … » dans le texte
d'un Program, qui se résout et part, 4.14 ; un déclencheur écrit en clair qui suit un mot-clef déclencheur dans le même
paragraphe, qui ne joue que si le mot-clef a déclenché, 10.1.3,
[ADR 0539](../../../../../docs/adr/0539-dying-night-la-fin-de-tour-fait-partie-de-l-effet-d-attaque.md) — ailleurs, il
reste `unparsed` ; une instruction dite à un moment du tour, « defeat it at the end of this turn », est le `delayed` de
ce moment) et des nœuds **`unparsed`**. Une cible réduite à un nombre qui remplace
une instruction du même verbe (« Defeat a rival Unit with power 4 or less. You may defeat 2 instead ») compte ce que
l'instruction remplacée vise.

## Une chose, une façon de la dire

<a id="formes"></a>

Ce que la relecture indépendante ([3.1](../../../../../docs/tasks/cyberpunk/E2-compilateur/releve-de-la-relecture-du-cardast.md))
a trouvé dit de deux façons, ou mal attaché, est dit d'une seule
([2.3](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.3-les-ecarts-de-la-relecture-sont-corriges.md)) :

| forme | ce que l'artefact porte |
|---|---|
| un **coût modifié ou remplacé** de cette carte ou de cet effet (« Play this Unit for -1 €$ for each … », « If …, play this Program for N €$ », « This effect costs -1 €$ for each … ») | une instruction de `ability.costChanges`, jamais d'`effects` : il se paie en jouant la carte ou en activant l'effet (10.19.1, 11.1, 11.1.2.1), il ne se résout pas (10.2) ; `cost` garde le coût imprimé, et une ligne qui ne dit qu'un coût a des `effects` vides (genre `persistent`) |
| « you may A **and** B » | le « may » porte sur les deux verbes : A porte `modality: may`, B `link: if_you_do` — les deux ont lieu, ou aucun |
| « pay N €$ **to** B instead » | B est `if_you_do` du paiement, et `insteadOf: event` : B remplace l'action qu'attend l'événement `would` (10.24), pas le paiement |
| « differs from X's **by N+** » | `test: compare`, `difference: true`, `comparison: ge`, `value: N` : l'écart entre `left` et `right` vaut N ou plus ([ADR 0541](../../../../../docs/adr/0541-plus-n-donne-un-bonus-n-plus-veut-dire-a-partir-de-n.md)) |
| un `reveal` ou un `add` d'une carte **décrite** (ni renvoi, ni zone) après un `search` du même paragraphe | `source` = la cible du `search` : la carte est choisie parmi les cartes cherchées, comme le `trash N` de River Ward ([ADR 0537](../../../../../docs/adr/0537-river-ward-on-regarde-deux-cartes-on-en-trash-une-on-repose-l-autre.md)) |
| un **nombre de cartes choisies** (« discards 1 », « discards 1 more », « Add 1 », « add 1 more ») | `target.count`, toujours ; « more » est `amount.more` ; `amount.value` est le nombre de fois qu'une action se fait (« Draw 2 », « Trash 3 ») |
| deux cibles coordonnées d'un même verbe (« Spend this Unit and a rival Unit ») | deux instructions du même verbe ; `object` reste l'autre terme d'un verbe à deux places (swap, set, equip … to, move … to, while fighting X) |
| « Choose one effect. If …, choose both instead. » | le choix `both` porte les mêmes options que le choix `one` qu'il remplace |
| « The next time X this turn, it may X Y » : ce qui suit permet l'action même que X attend | une permission, pas un `delayed` : l'instruction de X avec `modality: can`, comme « can attack ready Units with {Blocker} », et `bound` = `{timing: next_time_this_turn, event}`, l'occurrence pour laquelle elle vaut (9.3.2.3, [ADR 0543](../../../../../docs/adr/0543-gunpoint-diplomacy-une-permission-pour-la-prochaine-attaque.md)) ; un effet déclenché par l'attaque deviendrait pending après sa déclaration (9.5) |
| une instruction dite à un **moment du tour** (« defeat it at the end of this turn ») | un nœud `delayed` dont le `trigger` porte ce moment (`end_of_this_turn`, `end_of_your_turn`, 8.16.1), jamais une `duration` ; ailleurs que dans un Program ou après un mot-clef déclencheur, la phrase reste `unparsed`, comme tout déclencheur en clair d'un effet |
| un **événement** qu'attend la condition d'un `delayed`, sans fenêtre imprimée (« If that Unit steals or fights, … ») | `test: event` et `since: resolution` : seul compte l'événement postérieur à la résolution de l'effet qui pose la condition ([ADR 0544](../../../../../docs/adr/0544-cyberpsychosis-seuls-un-vol-ou-un-combat-posterieurs-a-la-carte-comptent.md)) ; une fenêtre imprimée (« stole a Gig this turn ») reste la `duration` de l'événement |
| « Give a friendly Unit **these effects** » avant un choix dont la ligne `//` liste les effets | l'instruction porte `options`, les mêmes que celles du choix : sa branche par défaut dit quels effets elle donne |
| « **the card** », sans autre mot, dans le nœud qui suit immédiatement une instruction `discard` du même paragraphe (« A Rival discards 1. If the card's cost equals … ») | la carte que cette instruction a défaussée, dite comme « the discarded card » : `{quantifier: the, verb: discard, types: [card]}` ([ADR 0545](../../../../../docs/adr/0545-caliber-the-card-est-la-carte-defaussee.md)). Limite : « the card » après un autre verbe (reveal, trash, add) ou plus loin que le nœud suivant reste tel qu'imprimé ; un pronom (« it », « that card ») porte son `antecedent` ([ci-dessous](#renvois)) |
| « Trash the top card(s) of your deck » | l'action Trash (11.10.2) : `trash` avec `amount`, comme « Trash N » ; `trash` avec `target` est la mise au trash de cartes désignées autrement (cherchées, révélées, renvoyées) |

## Le texte d'un Gear

<a id="gear"></a>

Un Gear équipé lègue sa zone de texte du bas à l'Unit ou à la Legend qui le porte, qui la lit comme imprimée sur elle
(3.18.3, 4.11.3) ; ce que la zone du haut dit vaut pour le Gear seul (4.11.2). Le texte de la source ne sépare pas les
deux zones : chaque ligne de capacité d'un Gear porte donc `bearer`, lu de ce qu'elle imprime hors parenthèses — une
forme, jamais une liste de cartes (`Ast/GearBearer.php`).

| la ligne | `bearer` | ce que l'artefact en dit |
|---|---|---|
| un rappel entre parenthèses, une ligne de décoration | aucun | ignorée, gardée mot pour mot ([ADR 0554](../../../../../docs/adr/0554-un-texte-entre-parentheses-peut-etre-ignore.md), [ADR 0557](../../../../../docs/adr/0557-un-texte-de-decoration-peut-etre-ignore.md)) ; une parenthèse dans une ligne ne compte pas pour la ranger |
| nomme « this Gear » | `{by: gear, rule: 4.11.2, because: this_gear}` | portée par le Gear seul : la phrase de Zetatech Berserk est une condition de son coût, dans `costChanges` ([ADR 0555](../../../../../docs/adr/0555-zetatech-berserk-une-condition-de-cout-du-gear-le-texte-d-un-gear-est-herite-sauf-ce-qui-parle-du-gear.md)) |
| dit « this Unit » ou « this Unit or Legend » | `{by: equipped_card, rule: 4.11.3, because: this_unit}` | héritée ; chaque cible « this Unit » / « this Unit or Legend » de la ligne porte `designates: equipped_card` : la carte équipée seule, jamais le Gear ([ADR 0556](../../../../../docs/adr/0556-l-unit-herite-du-texte-d-un-gear-quand-ce-texte-dit-this-unit.md)) |
| s'ouvre sur un mot-clef (`{Attack}`, `{Defeated}`, `{Blocker}`, `{Quick}`, `{Spend}`) | `{by: equipped_card, rule: 4.11.3, because: head_keyword}` | héritée : quand la carte équipée agit, le déclencheur du Gear joue ([ADR 0558](../../../../../docs/adr/0558-le-declencheur-d-un-gear-joue-quand-l-unit-qui-le-porte-agit.md)) ; `{Spend}` dépense la carte équipée, avec son Gear — `cost.spends: equipped_card_and_gear` ([ADR 0559](../../../../../docs/adr/0559-overwatch-c-est-la-carte-equipee-qui-se-depense-pas-le-gear-seul.md)) ; un `{Blocker}` seul est celui de l'Unit équipée ([ADR 0572](../../../../../docs/adr/0572-riot-shield-l-unit-equipee-obtient-blocker-et-l-effet-passif-sur-go-solo.md)) |
| est un effet passif (genre `persistent`, 10.22) | `{by: equipped_card, rule: 4.11.3, because: passive}` | héritée : la carte équipée porte l'effet tant qu'elle est en jeu — « Rivals must pay +2 €$ to use {Go Solo}. » de Riot Shield vaut pour toute Unit rivale ([ADR 0572](../../../../../docs/adr/0572-riot-shield-l-unit-equipee-obtient-blocker-et-l-effet-passif-sur-go-solo.md)) |
| aucune des quatre | `{by: unsaid, rule: null, question}` | l'artefact ne choisit pas : la phrase est lue, son porteur reste non dit, et la question (`about: bearer` dans `questions.json`) porte ses deux lectures |

Les quatre rangs se lisent dans cet ordre : « this Gear » l'emporte sur « this Unit » (aucune ligne du corpus ne dit les
deux), qui l'emporte sur le mot-clef en tête, puis sur l'effet passif ; « this Unit » d'un rappel ne compte pas. **The Relic** : son `{Defeated}` est celui de l'Unit équipée, et « bottom-deck this Unit » envoie l'Unit
seule sous le deck ; The Relic, qui n'est plus équipé au trash (4.12.1), y reste
([ADR 0551](../../../../../docs/adr/0551-the-relic-l-effet-est-celui-de-l-unit-equipee-qui-part-sous-le-deck-avec-la-relic.md), amendé par
l'[ADR 0561](../../../../../docs/adr/0561-the-relic-reste-au-trash-seule-l-unit-part-sous-le-deck-la-faq-le-dit.md)). Une carte d'un autre
type ne porte ni `bearer`, ni `designates`, ni `spends`.

## Ce qu'un pronom désigne, et le côté d'une cible d'attaque

<a id="renvois"></a>

Un pronom — `ref` `it`, `its`, `that` (« that Unit »), `them`, `they`, `their` — porte son **`antecedent`** : le groupe
nominal qu'il désigne dans sa ligne (un paragraphe est un effet, 10.1.2), lu comme une forme, jamais sur une carte
nommée (`Ast/PronounAntecedents.php`, [ADR 0603](../../../../../docs/adr/0603-le-cardast-cyberpunk-1-6-resout-les-pronoms-et-le-cote-d-une-cible-d-attaque.md)).
C'est le groupe **le plus proche qui le précède** dans l'ordre de lecture — l'événement d'un déclencheur, puis la
condition imprimée avant son effet, puis l'acteur, la source, la cible et l'objet de chaque instruction — et qui lui
convient :

| règle | ce qu'elle écarte |
|---|---|
| le nombre : « it », « its », « that X » une carte ou un Gig ; « them » plusieurs ; « they », « their » plusieurs ou un joueur | « it » ne désigne pas « spent rival Units » ; « them » ne désigne pas « A Rival » |
| le type que la phrase lit du pronom : ses propres types (« that Unit »), l'objet de sa condition `is` / `becomes` (« it's a d20 » un Gig, « it's equipped » une Unit ou une Legend, 4.10), la propriété lue (`value` un Gig, 6.3 ; `power` une Unit ou une Legend ; `cost` une carte), ce qu'il possède (« its equipped Gears » une Unit ou une Legend, « their hand » un joueur), le verbe dont il est la cible (un Gig pour `roll_in`, `reroll`, `steal`, `increase`, `decrease`, `adjust`, `swap`, `set` ; une carte sinon) | « play it » ne désigne pas « a friendly Gig » |
| une carte, un Gig ou un joueur (3.1, 6.1) | « the result », « 1 Eddie », « a card type » |
| jamais « you », jamais le groupe qui contient le pronom, jamais l'objet d'une condition `is` / `becomes` (un attribut, pas une chose) | « their power » dans « friendly Gigs with value higher than their power » |
| « that » ne désigne jamais « this » | « that card's cost » de Sasha Yakovleva est la carte révélée, pas « This Unit » |

L'antécédent dit son chemin (`at`, dans la capacité, ou dans l'option `//` qui le porte : une option est recopiée dans
chaque choix qui l'offre), le champ qui le porte (`role`), le verbe de l'instruction ou de l'événement qui le porte
(`verbs`), et recopie son identité ; un pronom qui désigne un pronom porte l'antécédent de celui-ci. « Trash N »
(11.10.2) désigne les N cartes qu'il met au trash (`role: amount`). Un pronom qu'aucun groupe ne satisfait ne porte
rien : rien n'est deviné.

La **cible d'une attaque ou d'un combat** qui n'imprime ni côté, ni joueur, ni propriétaire, ni renvoi porte
**`allegianceByRule`** : une cible d'attaque est rivale (9.3.2.1, FAQ Q277), l'Unit qu'on combat est celle qui défend
(9.16, 9.4.4, FAQ Q133). `allegiance` reste ce qui est imprimé.

**« other »** est le champ `other: true` d'une cible : « all other Units » est `quantifier: all, other: true`,
« Other friendly Units » `other: true` sans quantificateur, comme tout pluriel nu.

## Ce que la FAQ officielle fixe

<a id="faq"></a>

La FAQ officielle (`document/FAQ_Cyberpunk_TCG_EN.md`) fait foi pour le compilateur
([ADR 0562](../../../../../docs/adr/0562-la-faq-officielle-fait-foi-pour-le-compilateur-cyberpunk.md)) : quand elle
précise une carte ou une règle, la lecture la suit, et l'entrée est citée par son numéro de question — dans le champ
`faq` de l'entrée de dictionnaire qu'elle fixe, ou dans `Ast/FaqForms.php`, qui lit ces formes sur les lignes
compilées, jamais sur une carte nommée. Une carte voisine dont la FAQ ne parle pas suit la forme quand elle l'imprime
à l'identique ; sinon c'est une question (`about: resolution` dans `questions.json`), et le champ reste absent. Le
relevé des 285 entrées de carte est [`faq-contre-cardast.md`](../../../../../docs/tasks/cyberpunk/E2-compilateur/faq-contre-cardast.md).

| forme | ce que l'artefact porte | FAQ |
|---|---|---|
| un `reveal` d'une carte **décrite** parmi les cartes qu'un `search` du même paragraphe regarde (`source`) | `modality: may` : la révélation peut être refusée même avec une cible valide (5.3.2.4) ; l'`add` de « it » / « them » qui suit porte `link: if_you_do` | Q250, Q283 |
| « Bottom-deck the rest » après ce `search` | `order: random` (11.15.1) | Q250, Q283 |
| « Rivals must pay +N €$ to use {K} » | `use` avec `costChange` et **sans** modalité : un surcoût, jamais une obligation d'utiliser | Q217 |
| « even » (`comparisons.json`) | 0 n'est pas pair ; la valeur d'un Gig ne vaut jamais 0 (6.3.3) | Q95 |
| une condition « all X are Y » (`subject.quantifier: all`) | `whenNone: false` : fausse quand il n'y a aucun X | Q106 |
| « The next time a friendly Unit … this turn » dans le texte d'un Program | l'acteur de l'événement porte `chosenAt: resolution` : une Unit amie choisie à la résolution du Program, et elle seule ; « a rival Unit » de même, que la FAQ ne dit pas ([ADR 0573](../../../../../docs/adr/0573-reboot-optics-l-unit-rivale-est-choisie-a-la-resolution.md)) | Q42, Q237 |
| un compte (`forEach`, un `equalTo`) lu par une instruction d'un effet **résolu** (déclenché, activé, texte d'un Program) | `countedAt: resolution` : compté quand l'instruction se résout, il ne bouge plus. Ni une ligne `persistent`, ni `costChanges` (payé, jamais résolu) ; une instruction bornée par `while` aussi, que la FAQ ne dit pas ([ADR 0574](../../../../../docs/adr/0574-synapse-burnout-les-legends-sont-comptees-a-la-resolution.md)) | Q41, Q86, Q90, Q130, Q131 |
| « the first time … each turn » (`durations.json`) | la première fois **du tour** : une occurrence antérieure compte, même quand la carte n'était pas en jeu, et chaque exemplaire lit la même | Q127, Q227, Q228, Q229, Q299, Q303 |
| une condition (pas un événement) dans un déclencheur qu'un effet crée (`delayed`) | `checkedAt: resolution` : vérifiée quand l'effet qui crée le déclencheur se résout ; un événement attendu garde `since: resolution` (ADR 0544) | Q87 |

## Les décisions qui s'appliquent

<a id="decisions"></a>

Les décisions de Raulnet sur ce jeu ne sont pas des doutes : le compilateur les applique, et l'entrée de vocabulaire
qui en dépend les cite dans son champ `decisions`.

| ADR | ce que le CardAst en fait |
|---|---|
| [0518](../../../../../docs/adr/0518-play-et-attack-entre-accolades-sont-des-declencheurs.md) | `{Play}`, `{Attack}` en tête sont des déclencheurs ; deux en tête sont deux `triggers` du même effet |
| [0519](../../../../../docs/adr/0519-spend-avec-ou-sans-deux-points-est-le-meme-terme.md), [0529](../../../../../docs/adr/0529-le-deux-points-apres-call-est-retire-a-l-affichage.md) | `{Spend}:` est `{Spend}`, `{Call}:` est `{Call}` (variantes de `keywords.json`) |
| [0520](../../../../../docs/adr/0520-defeat-et-discard-envoient-au-trash-defeat-depuis-le-board-discard-depuis-la-main.md), [0527](../../../../../docs/adr/0527-une-carte-vaincue-va-dans-le-trash-de-son-proprietaire.md) | le verbe `defeat` vise une carte en jeu et l'envoie au trash de son propriétaire ; `discard`, de la main au trash |
| [0521](../../../../../docs/adr/0521-can-t-be-blocked-l-adversaire-ne-peut-pas-utiliser-blocker.md) | « can't be blocked » est le verbe `block`, `cannot`, `passive` : l'adversaire ne peut pas utiliser `{Blocker}` |
| [0522](../../../../../docs/adr/0522-gagner-un-gig-c-est-lancer-un-de-du-fixer-vers-sa-zone-de-gigs-en-start-phase-et-le-reroll-le-relance.md), [0523](../../../../../docs/adr/0523-un-jet-ignore-par-la-relance-ne-declenche-rien.md) | `roll_in` (8.6.5), `reroll` et `ignore` : un résultat ignoré ne déclenche rien |
| [0524](../../../../../docs/adr/0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md), [0532](../../../../../docs/adr/0532-le-rappel-de-blocker-est-une-explication-du-mot-clef-pas-un-texte-a-part.md) | les rappels de `{Go Solo}` et de `{Blocker}` sont gardés dans `reminders`, jamais compilés |
| [0525](../../../../../docs/adr/0525-une-unit-ou-une-legend-arrive-toujours-ready-sur-le-field-et-n-attaque-pas-ce-tour-sauf-go-solo.md) | la durée `turn_played` (« the turn it's played », 11.3) porte la permission ou l'interdiction d'attaquer le tour d'arrivée ; `{Adrenaline}` se lit par 11.27 |
| [0526](../../../../../docs/adr/0526-une-vente-par-effet-ne-consomme-pas-la-vente-du-tour.md) | le verbe `sell` d'un effet n'est pas l'action de vente du tour |
| [0528](../../../../../docs/adr/0528-une-protection-contre-le-vol-annule-le-deplacement-du-de-au-moment-ou-il-bougerait.md) | « When a rival Unit would steal a Gig … the Gig isn't stolen » est une ligne `replacement` |
| [0533](../../../../../docs/adr/0533-le-symbole-street-cred-entre-au-dictionnaire.md) | ☆ (Street Cred) est un terme général : la propriété `street_cred` du vocabulaire des filtres ; il n'entre pas dans `keywords.json` par cette task |
| [0536](../../../../../docs/adr/0536-search-regarde-le-dessus-du-deck-trash-x-revele-x-cartes-et-les-pose-au-trash.md), [0537](../../../../../docs/adr/0537-river-ward-on-regarde-deux-cartes-on-en-trash-une-on-repose-l-autre.md) | `trash` avec un `amount` est l'action Trash N fois (11.10.2.1 : révéler la carte du dessus et la poser au trash) ; un `trash N` qui suit un `search` dans la même phrase a pour `target` N cartes et pour `source` les cartes cherchées : le joueur en choisit N, les autres retournent sur le dessus |
| [0538](../../../../../docs/adr/0538-shattered-memories-compte-les-cartes-defaussees-par-les-deux-joueurs.md) | « the total number of X » est la propriété `count` d'une cible `quantifier: all` sans joueur nommé : les cartes de tous les joueurs, sur l'effet qui précède |
| [0539](../../../../../docs/adr/0539-dying-night-la-fin-de-tour-fait-partie-de-l-effet-d-attaque.md) | un déclencheur en clair qui suit un mot-clef déclencheur dans le même paragraphe est un nœud `delayed` de son effet |
| [0543](../../../../../docs/adr/0543-gunpoint-diplomacy-une-permission-pour-la-prochaine-attaque.md) | « The next time this Unit attacks this turn, it may attack ready Units » est une permission bornée par `bound`, pas un `delayed` (`durations.json`, `next_time_this_turn`) |
| [0544](../../../../../docs/adr/0544-cyberpsychosis-seuls-un-vol-ou-un-combat-posterieurs-a-la-carte-comptent.md) | l'événement qu'attend la condition d'un `delayed` ne compte qu'après la résolution de l'effet : `since: resolution` (`durations.json`, `end_of_this_turn`) |
| [0545](../../../../../docs/adr/0545-caliber-the-card-est-la-carte-defaussee.md) | « the card » qui suit un `discard` est la carte défaussée, `verb: discard`, comme « the discarded card » |
| [0551](../../../../../docs/adr/0551-the-relic-l-effet-est-celui-de-l-unit-equipee-qui-part-sous-le-deck-avec-la-relic.md), [0561](../../../../../docs/adr/0561-the-relic-reste-au-trash-seule-l-unit-part-sous-le-deck-la-faq-le-dit.md) | le `{Defeated}` de The Relic est celui de l'Unit équipée, qui part seule sous le deck |
| [0554](../../../../../docs/adr/0554-un-texte-entre-parentheses-peut-etre-ignore.md), [0557](../../../../../docs/adr/0557-un-texte-de-decoration-peut-etre-ignore.md) | un texte entre parenthèses et un texte de décoration ne sont pas compilés et ne portent pas de `bearer` |
| [0555](../../../../../docs/adr/0555-zetatech-berserk-une-condition-de-cout-du-gear-le-texte-d-un-gear-est-herite-sauf-ce-qui-parle-du-gear.md), [0556](../../../../../docs/adr/0556-l-unit-herite-du-texte-d-un-gear-quand-ce-texte-dit-this-unit.md) | sur un Gear, « this Gear » est porté par le Gear, « this Unit » est hérité par la carte équipée (`bearer`, `designates`) |
| [0558](../../../../../docs/adr/0558-le-declencheur-d-un-gear-joue-quand-l-unit-qui-le-porte-agit.md), [0559](../../../../../docs/adr/0559-overwatch-c-est-la-carte-equipee-qui-se-depense-pas-le-gear-seul.md) | une ligne d'un Gear qui s'ouvre sur un mot-clef est héritée ; `{Spend}` y dépense la carte équipée avec son Gear (`spends`) |
| [0572](../../../../../docs/adr/0572-riot-shield-l-unit-equipee-obtient-blocker-et-l-effet-passif-sur-go-solo.md) | sur un Gear, `{Blocker}` seul et un effet passif (une ligne `persistent`) sont hérités par la carte équipée (`bearer.because: head_keyword`, `passive`) |
| [0573](../../../../../docs/adr/0573-reboot-optics-l-unit-rivale-est-choisie-a-la-resolution.md) | « The next time a rival Unit … this turn » d'un Program attend une Unit rivale choisie à la résolution (`chosenAt`, `durations.json`, `next_time_this_turn`) |
| [0574](../../../../../docs/adr/0574-synapse-burnout-les-legends-sont-comptees-a-la-resolution.md) | un compte lu par une instruction bornée par `while` d'un effet résolu se fige à la résolution (`countedAt`, `durations.json`, `while_fighting`) |
| [0603](../../../../../docs/adr/0603-le-cardast-cyberpunk-1-6-resout-les-pronoms-et-le-cote-d-une-cible-d-attaque.md) | un pronom porte son `antecedent` ; la cible d'une attaque ou d'un combat sans côté porte `allegianceByRule` ; « other » est `other: true` ([ci-dessus](#renvois)) |
| [0562](../../../../../docs/adr/0562-la-faq-officielle-fait-foi-pour-le-compilateur-cyberpunk.md) | la FAQ officielle fait foi : les formes qu'elle fixe sont lues ([ci-dessus](#faq)), et une entrée de vocabulaire qu'elle précise la cite dans `faq` |

## Ce qu'un artefact ne porte pas

<a id="ne-porte-pas"></a>

- **Un rappel n'est pas compilé.** Le texte entre parenthèses après un mot-clef est l'explication du mot-clef, dont la
  définition est celle du règlement ([ADR 0524](../../../../../docs/adr/0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md),
  [ADR 0532](../../../../../docs/adr/0532-le-rappel-de-blocker-est-une-explication-du-mot-clef-pas-un-texte-a-part.md),
  11.27 pour `{Adrenaline}`) ; une parenthèse dans une ligne (« (You can only Call a Legend once per turn.) ») est
  gardée mot pour mot dans `reminders`, jamais lue comme une instruction.
- **« this Unit » n'est pas un pronom.** Il désigne la carte qui imprime le texte (`ref: this`), sauf sur une ligne
  héritée d'un Gear, où il porte `designates: equipped_card` ([ci-dessus](#gear)) ; « the rest », « among them »,
  « the chosen type » et « the opposing … Unit » gardent le sens que leur forme dit, sans `antecedent`.
- **Un sens qui n'est pas imprimé.** Un mot-clef est nommé, pas développé : `{Blocker}` est l'identifiant `blocker`, sa
  règle (11.28) dit ce qu'il fait. De même, un `search` que rien ne suit ne dit pas où vont les cartes regardées :
  elles retournent sur le dessus dans le même ordre (11.17.2,
  [ADR 0536](../../../../../docs/adr/0536-search-regarde-le-dessus-du-deck-trash-x-revele-x-cartes-et-les-pose-au-trash.md)).
- **Rien de deviné.** Ce que la grammaire ne lit pas reste un nœud `unparsed` qui porte le texte exact ; une phrase qui
  se lit de deux façons reste `unparsed` et porte l'identifiant d'une question enregistrée dans
  [`Resources/Dictionary/questions.json`](../../Resources/Dictionary/questions.json), avec ses deux lectures, jusqu'à
  ce qu'un ADR la tranche. Une phrase qui imprime un terme que le règlement ne définit pas encore (`[BREACH]`,
  `[CHROME X]`, déclarés `defined: false`, [ADR 0805](../../../../../docs/adr/0805-les-deux-cartes-de-burn-bright-attendent-leurs-regles.md))
  reste `unparsed` sans question : le registre nomme le terme (`undefined`), et rien ne le compile.
- **☆ (Street Cred)** est un terme général (11.2, [ADR 0533](../../../../../docs/adr/0533-le-symbole-street-cred-entre-au-dictionnaire.md)) :
  le compilateur le lit comme la propriété `street_cred` du vocabulaire des filtres, pas comme un mot-clef.

## Les vocabulaires fermés

<a id="vocabulaires"></a>

Sous `Resources/Dictionary/`, validés par [`Vocabulary.schema.json`](../../Resources/Schema/Vocabulary.schema.json) :
`verbs`, `targets` (types, joueurs, allégeance, états, couleurs, dés), `filters` (propriétés comparées),
`durations` (durées, moments d'un déclencheur, fréquences), `zones`, `comparisons` ; les mots-clefs sont les entrées
de `keywords.json` dont la forme imprimée est entre accolades
([fiche 1.1](../../../../../docs/tasks/cyberpunk/E2-compilateur/1.1-le-dictionnaire-ferme-des-mots-clefs.md)) : `☆` et
`€$` y sont déclarés sans être des mots-clefs de tête de ligne, et `+` y est une notation de valeur, lue en bonus
(`+N`) ou en comparaison `ge` (`N+`) ([fiche 1.3](../../../../../docs/tasks/cyberpunk/E2-compilateur/1.3-les-eddies-au-dictionnaire-le-signe-plus-en-notation.md)).

**Une entrée, un sens** : deux formes imprimées d'un même sens sont deux `printed` d'une seule entrée (`le` lit « or
less » comme « equal to or less than »), et un sens que le CardAst dit par un autre champ (`amount.fewer`,
`amount.upTo`, `minimum`, `difference`) n'est pas une entrée du vocabulaire ; un test tient que chaque comparaison
déclarée est lue sur une carte. `end_of_this_turn` (« at the end of this turn ») et `end_of_your_turn` (« at the end of
your turn ») sont deux **moments** d'un déclencheur, sous la même règle 8.16.1 et de deux sens : la fin du tour en
cours, qui est celui d'un Rival quand l'effet est joué en réaction à son attaque (`{Quick}`, 11.30.2), et la fin du
tien.

**Aucun terme n'entre sans une carte qui l'imprime** : chaque forme imprimée nomme sa carte témoin, et un test la relit
dans le corpus. **Un numéro de règle n'est jamais deviné** : chaque entrée cite la règle ou le sous-titre qui définit
le terme, lu dans `document/RULE_Cyberpunk_TCG_EN_2026.md`, ou porte `rule: null` et `defined: false` ; un test tient
que le numéro existe. Les énumérations du schéma sont celles des dictionnaires, et un test tient qu'elles coïncident.

## Les commandes

<a id="commandes"></a>

Toutes tournent dans le conteneur, sans base ni réseau.

| commande | cible `make` | ce qu'elle produit |
|---|---|---|
| `cyberpunk:ast:generate` | `make cyberpunk-ast-generate ARGS=…` | un artefact par carte sous `Resources/Knowledge/CardAst/`, **ignoré par git** ; `--set`, `--card` (un slug), `--dry-run` (compile et valide, n'écrit rien) ; sortie non nulle si le schéma refuse un artefact |
| `cyberpunk:ast:report-unparsed` | `make cyberpunk-ast-report` | chaque nœud `unparsed`, par Set, avec sa carte, son texte et ce qui le garde non lu (la question, ou le terme non défini) ; `--set` |
| `cyberpunk:ast:report-gaps` | `make cyberpunk-ast-report` | les lignes non lues, comptées par Set et par genre ; `--set`, `--fail-on-find` |
| `cyberpunk:ast:coverage` | `make cyberpunk-ast-coverage` | réécrit la couverture suivie `resources/ast-coverage/cyberpunk_tcg.json` (par Set : cartes, lignes, lignes lues, lignes `unparsed`) et le registre `resources/ast-coverage/cyberpunk_tcg.cards.json` (une ligne par carte, avec ses textes non lus, leurs questions et les termes non définis qu'ils impriment, `undefined`) |
| `cyberpunk:ast:coverage --check` | `make cyberpunk-ast-coverage-check` | le garde : recompile le corpus, n'écrit rien, sort non nul quand un fichier suivi diffère de la recompilation |

La couverture **suivie** est le garde contre un changement de grammaire qui déplace une ligne en silence : une
régénération qui change un compte produit un diff.
