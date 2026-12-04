# Le compilateur du texte Cyberpunk TCG — ce qu'un CardAst porte, et comment lui demander son état

Ce document est le **point d'entrée** de tout travail sur le compilateur du texte anglais des cartes Cyberpunk TCG
(`src/Plugin/CyberpunkTCG/Ast/`). Il ne porte **aucun compte** : une couverture est une mesure, elle se demande à
`cyberpunk:ast:coverage` et se publie dans la fiche de la task qui l'a produite
([2.1](../../../../../docs/tasks/cyberpunk/E2-compilateur/2.1-le-cardast-du-set-welcome-to-night-city-retail.md),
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
(version `1.0`) :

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

Une **capacité** porte ses `triggers` (un ou plusieurs : deux mots-clefs en tête déclenchent chacun l'effet, 10.17.1,
[ADR 0518](../../../../../docs/adr/0518-play-et-attack-entre-accolades-sont-des-declencheurs.md)), `quick` (11.30), son
`cost`, sa `condition` de tête, et ses `effects` dans l'ordre (10.2) : des **instructions** (un verbe du vocabulaire,
sa modalité, l'acteur, la cible et ses filtres, la quantité, la durée, la zone, le lien à l'instruction précédente —
`then`, `if_you_do`, `otherwise`, `instead`), des **choix** (« Choose one effect », `//`, « choose both instead »,
« chooses whether ») et des nœuds **`unparsed`**.

## Ce qu'un artefact ne porte pas

<a id="ne-porte-pas"></a>

- **Un rappel n'est pas compilé.** Le texte entre parenthèses après un mot-clef est l'explication du mot-clef, dont la
  définition est celle du règlement ([ADR 0524](../../../../../docs/adr/0524-le-rappel-de-go-solo-if-ou-when-dit-la-meme-chose.md),
  [ADR 0532](../../../../../docs/adr/0532-le-rappel-de-blocker-est-une-explication-du-mot-clef-pas-un-texte-a-part.md),
  11.27 pour `{Adrenaline}`) ; une parenthèse dans une ligne (« (You can only Call a Legend once per turn.) ») est
  gardée mot pour mot dans `reminders`, jamais lue comme une instruction.
- **Un renvoi n'est pas résolu.** « it », « them », « that Unit », « this Unit » restent des `ref` : le compilateur ne
  dit pas à quoi ils renvoient. Sur un Gear, « this Unit » est l'Unit équipée (4.11.3) : l'artefact ne distingue pas la
  zone de texte du haut de celle du bas.
- **Un sens qui n'est pas imprimé.** Un mot-clef est nommé, pas développé : `{Blocker}` est l'identifiant `blocker`, sa
  règle (11.28) dit ce qu'il fait.
- **Rien de deviné.** Ce que la grammaire ne lit pas reste un nœud `unparsed` qui porte le texte exact ; une phrase qui
  se lit de deux façons reste `unparsed` et porte l'identifiant d'une question enregistrée dans
  [`Resources/Dictionary/questions.json`](../../Resources/Dictionary/questions.json), avec ses deux lectures, jusqu'à
  ce qu'un ADR la tranche.
- **☆ (Street Cred)** est un terme général (11.2, [ADR 0533](../../../../../docs/adr/0533-le-symbole-street-cred-entre-au-dictionnaire.md)) :
  le compilateur le lit comme la propriété `street_cred` du vocabulaire des filtres, pas comme un mot-clef.

## Les vocabulaires fermés

<a id="vocabulaires"></a>

Sous `Resources/Dictionary/`, validés par [`Vocabulary.schema.json`](../../Resources/Schema/Vocabulary.schema.json) :
`verbs`, `targets` (types, joueurs, allégeance, états, couleurs, dés), `filters` (propriétés comparées),
`durations` (durées, moments d'un déclencheur, fréquences), `zones`, `comparisons` ; les mots-clefs sont ceux de
`keywords.json` ([fiche 1.1](../../../../../docs/tasks/cyberpunk/E2-compilateur/1.1-le-dictionnaire-ferme-des-mots-clefs.md)).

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
| `cyberpunk:ast:report-unparsed` | `make cyberpunk-ast-report` | chaque nœud `unparsed`, par Set, avec sa carte et son texte ; `--set` |
| `cyberpunk:ast:report-gaps` | `make cyberpunk-ast-report` | les lignes non lues, comptées par Set et par genre ; `--set`, `--fail-on-find` |
| `cyberpunk:ast:coverage` | `make cyberpunk-ast-coverage` | réécrit la couverture suivie `resources/ast-coverage/cyberpunk_tcg.json` (par Set : cartes, lignes, lignes lues, lignes `unparsed`) et le registre `resources/ast-coverage/cyberpunk_tcg.cards.json` (une ligne par carte) |
| `cyberpunk:ast:coverage --check` | `make cyberpunk-ast-coverage-check` | le garde : recompile le corpus, n'écrit rien, sort non nul quand un fichier suivi diffère de la recompilation |

La couverture **suivie** est le garde contre un changement de grammaire qui déplace une ligne en silence : une
régénération qui change un compte produit un diff.
