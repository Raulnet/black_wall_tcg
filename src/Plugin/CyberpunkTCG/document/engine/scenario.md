# Un cas de scénario rejouable — format `1.0`

<a id="scenario"></a>

Un cas est un fichier JSON qui dit d'où une partie part, les gestes qu'on lui fait, et ce que le moteur doit rendre
après chacun. Les cas suivis sont des **données figées** : écrits par le moteur PHP avant son retrait, plus rien ne les
réécrit, et ils sont des tests du moteur Rust ([ADR 0898](../../../../../docs/adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md),
point 3). Né avec la fiche
[cyberpunk E12/1.2](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/1.2-le-format-d-un-cas-de-scenario-cartes-comprises.md).

- **Le schéma** : [`Resources/Schema/Scenario.schema.json`](../../Resources/Schema/Scenario.schema.json).
- **La validation** : [`Schema/ScenarioSchema`](../../Schema/ScenarioSchema.php), qui tient aussi chaque état à
  [`GameState.schema.json`](../../Resources/Schema/GameState.schema.json).
- **Les livres de cartes**, des fixtures que les cas nomment, dans un dossier `books/` à côté d'eux :
  [`ScenarioBook.schema.json`](../../Resources/Schema/ScenarioBook.schema.json), chaque CardAst tenu à
  [`CardAst.schema.json`](../../Resources/Schema/CardAst.schema.json).
- **Les cas des tests du moteur**, [figés](#export) :
  [`native/cyberpunk/tests/scenarios/`](../../../../../native/cyberpunk/tests/scenarios/).
- **Quatre cas écrits d'après quatre tests** : [`tests/Plugin/CyberpunkTCG/Schema/scenarios/`](../../../../../tests/Plugin/CyberpunkTCG/Schema/scenarios/).

Le format n'invente aucune forme : un état, une déclaration, un pas, un fait, une offre et un refus s'y écrivent comme
[`http.md`](http.md) les écrit, une carte comme `native/cyberpunk/data/cards.json`.

<a id="forme"></a>
## Les six clefs

| Clef | Valeur |
|---|---|
| `format` | `1.0` |
| `name` | `{fichier de test}::{méthode}#{rang}` — `Turn/StealTest::test_…#1` : le chemin du test sous le dossier des tests du moteur, sans `.php` ; le jeu de données entre crochets avant le `#` quand le test en a un ; le rang du cas dans le test, à partir de 1 |
| `cards` | le nom d'[un livre de cartes](#cartes), `null` pour celles du corpus, `false` pour aucune |
| `declared` | la [déclaration](http.md#declared) d'une partie sans graine, ses six clefs écrites ; `null` pour une partie à graine |
| `start` | l'état de départ, `{version, payload}`, toujours entier |
| `gestures` | [les gestes](#gestes), au moins un |

<a id="gestes"></a>
## Les gestes

Un geste porte `route`, `request` quand la route demande autre chose que l'état, et `expected`.

| `route` | `request` | `expected.result` |
|---|---|---|
| `advance` — un pas imposé | — | `{step, skipped, state}` ([la route](http.md#advance)) ; `step` vaut `null` au repos |
| `answer` — la réponse d'un siège | `{seat, action}` | `{fact, paid, skipped, state}` ([la route](http.md#answer)) |
| `legal-actions` — l'offre demandée | — | `{offer}` ([la route](http.md#legal-actions)) ; `offer` vaut `null` quand rien n'est demandé |
| `concede` — un siège concède (1.16) | `{seat}` | `{result, state}` ([la route](http.md#concede)) |

**`expected` porte une clef, une seule** :

- `result` — le moteur a répondu ;
- `refusal` — une règle refuse, `{code, rule, message}` comme sous `422` : `action_refused` pour `answer`, `game_over` pour
  `concede`, sur une partie finie ;
- `raises` — aucune réponse : `{exception, message}`. Le message est ce qui se compare à celui de l'erreur que le moteur
  rend ; `exception`, le nom court d'une classe du moteur PHP retiré, sert à lire le cas.

**Les gestes se suivent** : chacun se fait sur l'état que le dernier `result` à `state` a laissé, à défaut sur `start`. Une
offre, un refus, une exception laissent l'état où il était. Un test qui revient à un état antérieur ou retouche un état entre
deux gestes donne donc **plusieurs cas**, chacun avec son `start`, distingués par leur rang.

**Un pas imposé à la fois.** Avancer jusqu'au repos, c'est autant de gestes `advance`, puis, si le repos est ce qu'on
prouve, un dernier dont `step` est `null`. Rejouer un fait, c'est `advance` jusqu'au repos, `answer`, puis `advance`.

<a id="etat"></a>
### L'état attendu, entier ou par son empreinte

`state` s'écrit `{version, payload}`, ou `{version, sha256}` : le SHA-256 du payload
[écrit à l'octet](http.md#ecriture). **Le dernier état d'un cas s'écrit entier** ; les états intermédiaires s'écrivent par leur
empreinte, sauf raison de les lire. Écrits entiers, les états que les tests traversent pèsent au moins 87 Mo, dont 82 dans vingt-cinq
tests qui jouent de longues parties. Quand une empreinte diffère, le geste en faute est connu ; l'état attendu, lui,
n'est écrit nulle part.

La version est la courante au moment de l'écriture. Un état de test peut violer un invariant du moteur (un plateau sans tous ses
dés) : c'est l'entrée du test, un rejeu la lit telle quelle.

<a id="cartes"></a>
## Le livre de cartes

| `cards` | Ce que l'arbitre du test lisait |
|---|---|
| `null` | le corpus suivi et ses CardAst, comme en partie |
| un nom, `"play-draws-up-to-two"` | **le livre `books/play-draws-up-to-two.json`, et lui seul** |
| `false` | rien : l'arbitre n'avait aucun lecteur de cartes, la mise en place et la Start Phase s'en passent |

**Un livre est une fixture** : un fichier suivi, `{"format": "1.0", "cards": […]}`, nommé en minuscules et tirets d'après ce qu'il
tient, que plusieurs cas peuvent nommer. Un cas n'écrit jamais ses cartes lui-même. Un livre remplace le corpus, il ne le
complète pas : une carte de l'état qui n'y est pas est illisible, comme elle l'est au test. Il peut en tenir plus qu'un cas n'en
nomme, chacune une fois ; deux tests qui donnent des lignes différentes au même slug demandent donc deux livres. **Un livre est lu
par les tests du Rust seulement**, jamais par une route
([⚖️ E12-a](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/README.md#e12-a)).

<a id="emplacement"></a>
**L'emplacement** : les cas de l'export sous `native/cyberpunk/tests/scenarios/{fichier de test}/`, leurs livres dans
`native/cyberpunk/tests/scenarios/books/`, un nom de livre s'y résolvant quel que soit le dossier du cas. Le conteneur `cargo` et l'image
`engine` n'ont que `native/` : les tests du Rust les ouvrent de là, et l'exécutable du service n'embarque ni cas ni livre. Les
quatre cas d'exemple, sous `tests/`, tiennent leurs livres dans un `books/` à côté d'eux.

Une carte a quatre clefs, toujours écrites :

- **`printed`**, **`ast`** — une ligne de `native/cyberpunk/data/cards.json`. Une carte sans nom imprimé porte son slug pour
  nom. `ast` est un CardAst entier, `lines: []` pour une carte qui n'imprime aucune ligne. **`null` partout dans le livre** :
  l'arbitre du test n'avait aucun lecteur des CardAst — aucun effet n'attend, chaque déclencheur atteint est sauté et nommé.
  **`null` sur une carte d'un livre qui en a d'autres** : le lecteur du test refusait celle-là ; la lire lève.
- **`characteristics`** — ce que le lecteur du test rendait, dans la forme de `native/cyberpunk/tests/cards-vector.json`,
  quand le test l'écrit à la main : une carte fictive peut annoncer un {PLAY} que ses lignes n'ont pas. `null` quand tout se
  dérive de `printed` et de `ast`.
- **`verdicts`** — le verdict de chaque ligne de `ast` (`executed`, `skipped`, `not_ability`), dans la forme des `lines` de
  `native/cyberpunk/data/coverage.json`, que le Rust lit pour savoir quelle ligne jouer et qui ne connaît que le corpus. Ils
  sont aussi un témoin : `cargo test` calcule le verdict de chacune de ces lignes et l'y compare (E12/3.6).

<a id="fichier"></a>
## Le fichier

Un cas ou un livre par fichier, une ligne par geste ou par carte, en UTF-8 non échappé : un geste qui change fait une ligne de diff. Le
schéma ne tient pas la mise en page.

<a id="export"></a>
## D'où viennent les cas

Les cas et leurs livres ont été enregistrés le 2026-12-24 en jouant les 534 méthodes de test du moteur PHP
([E12/2.9](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/2.9-l-export-des-scenarios-des-tests-du-moteur.md#livree)) :
262 ont donné 483 cas et 66 livres ; ce que couvrent les autres est dit, cause par cause, par
[la fiche du retrait](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/5.3-le-retrait-du-moteur-php.md#sans-cas).
L'export et son registre sont partis avec ce moteur (l'étiquette git `cyberpunk-e12-gel-php` les garde).
**Un cas ne se corrige pas** : un changement voulu d'une règle demande d'écrire l'attendu à la main, et de le dire.

**Ils ont été réécrits une fois**, le 2026-12-25, quand le hasard est passé par source et l'état en `1.16`
([E14/0.1](../../../../../docs/tasks/cyberpunk/E14-simulations/0.1-le-hasard-tire-par-source.md#livree)) : les mêmes gestes rejoués par le Rust, et, pour les parties
jouées depuis l'origine sous une graine, les mêmes choix de siège refaits sur la partie que cette graine donne désormais. Depuis, seul le numéro de version de
leurs états a changé, `1.17` ([E14/4.3](../../../../../docs/tasks/cyberpunk/E14-simulations/4.3-gorilla-arms-garde-pour-voleur-l-unit-partie.md#livree)).

**Un cas peut partir du milieu d'une partie déclarée** : à la mise en place, ses piles se nomment contre l'origine relue de l'état,
comme [`http.md`](http.md#declared) le dit ; au tour, seule la Roll In se tire encore.

<a id="rejeu"></a>
## Le rejeu par le Rust

`make cyberpunk-rust-scenarios` (E12/3.2) joue chaque cas par les routes du moteur Rust, dans ses tests
([`native/cyberpunk/src/scenarios/`](../../../../../native/cyberpunk/src/scenarios/mod.rs)), et réécrit le registre
[`scenarios-replay.json`](../../../../../native/cyberpunk/tests/scenarios-replay.json), une ligne par cas : `replayed` et son nombre de
gestes ; `unplayable`, la forme que le moteur ne sert pas (`unserved_form`) — aucun cas aujourd'hui ; `differs`, le premier endroit qui diffère et ce que chacun y
porte. `make cyberpunk-rust-scenarios-check` est son garde, et `cargo test` le tient aussi.

**Le livre d'un cas ne se pose que sous `#[cfg(test)]`**, sur le fil qui le joue : l'exécutable du service n'a que l'export suivi.
Trois modes n'existent pas dans le moteur, qui a toujours ses cartes ; le rejeu les écrit en données :

| Le cas | Ce que le moteur lit |
|---|---|
| `cards: false` | les cartes de l'état, sans aucune ligne, pour un pas et une réponse ; aucun livre pour une offre |
| `ast: null` partout | une ligne au verdict `skipped` par déclencheur annoncé, et pour le texte d'un Program |
| `characteristics` écrites à la main, un Gear à texte | une ligne persistante `skipped` de plus : le lecteur de ces tests n'est pas celui du corpus, et le cas nomme alors `equip` sauté |

<a id="hors-du-format"></a>
## Ce que le format ne sait pas dire

- **L'assertion sur un objet interne** : un cas garde ce que le moteur rend, pas une Power ou un coût pris seul. Ces lectures ont
  leurs vecteurs et leurs tests à côté du code.
- **Qui a choisi** : une réponse de CPU s'écrit comme la réponse d'un siège.
- **Un arbitre sans lecteur des CardAst** : le cas s'écrit (`ast: null`), le rejeu le traduit en données ([le rejeu](#rejeu)).
- **Un tirage pris seul, une liste refusée, un état illisible** : ils n'ont pas de geste ; `chance_vector.rs`, `deck/` et
  `state_contract.rs` les tiennent.
