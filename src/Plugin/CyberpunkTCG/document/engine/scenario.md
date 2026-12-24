# Un cas de scénario rejouable — format `1.0`

<a id="scenario"></a>

Un cas est un fichier JSON qui dit d'où une partie part, les gestes qu'on lui fait, et ce que le moteur PHP a rendu
après chacun. Il se rejoue sans PHP : c'est la forme dans laquelle les scénarios des tests du moteur PHP restent les
tests du moteur Rust ([ADR 0898](../../../../../docs/adr/0898-le-retrait-du-moteur-php-de-cyberpunk-la-vue-en-rust-un-gel-puis-le-rust-fait-foi.md),
point 3). Né avec la fiche
[cyberpunk E12/1.2](../../../../../docs/tasks/cyberpunk/E12-retrait-du-moteur-php/1.2-le-format-d-un-cas-de-scenario-cartes-comprises.md).

- **Le schéma** : [`Resources/Schema/Scenario.schema.json`](../../Resources/Schema/Scenario.schema.json).
- **La validation** : [`Schema/ScenarioSchema`](../../Schema/ScenarioSchema.php), qui tient aussi chaque état à
  [`GameState.schema.json`](../../Resources/Schema/GameState.schema.json).
- **Les livres de cartes**, des fixtures que les cas nomment, dans un dossier `books/` à côté d'eux :
  [`ScenarioBook.schema.json`](../../Resources/Schema/ScenarioBook.schema.json), chaque CardAst tenu à
  [`CardAst.schema.json`](../../Resources/Schema/CardAst.schema.json).
- **Les cas des tests du moteur**, écrits par [l'export](#export) :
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
  `concede`, là où le PHP lève sur une partie finie ;
- `raises` — le PHP a levé : `{exception, message}`, le nom court de sa classe et son message. Le message est ce qui se
  compare, là où le Rust rend une erreur qui le porte ; la classe sert à lire le cas.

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
tests qui jouent de longues parties. Quand une empreinte diffère, le geste en faute est connu ; l'état attendu se retrouve en
rejouant le PHP jusque-là.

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
  `native/cyberpunk/data/coverage.json`, que le Rust lit pour savoir quelle ligne jouer et qui ne connaît que le corpus. Écrits
  par le PHP, ils sont aussi un témoin : `cargo test` calcule le verdict de chacune de ces lignes et l'y compare (E12/3.6).

<a id="fichier"></a>
## Le fichier

Un cas ou un livre par fichier, une ligne par geste ou par carte, en UTF-8 non échappé : un geste qui change fait une ligne de diff. Le
schéma ne tient pas la mise en page.

<a id="export"></a>
## L'export des tests du moteur

`make cyberpunk-scenario-export` (`cyberpunk:scenario:export`, E12/2.9) joue `tests/Plugin/CyberpunkTCG/Game/` dans un PHPUnit
à part, enregistre chaque geste, et réécrit les cas, leurs livres et le registre
[`resources/engine-scenarios/cyberpunk_tcg.json`](../../../../../resources/engine-scenarios/cyberpunk_tcg.json) : une ligne par
méthode de test, son nombre de cas, ou la cause fermée de son absence
([`ScenarioAbsence`](../../Native/Scenario/ScenarioAbsence.php)). `make cyberpunk-scenario-export-check` est son garde. Un cas ne se
corrige pas à la main.

- **L'accroche** ([`EngineCopies`](../../Native/Scenario/EngineCopies.php)) : une extension PHPUnit, que seule la commande
  nomme, sert à ce processus une copie des classes que les gestes traversent (`Referee`, `LegalActions`, `Offer`, `Concession`)
  où chaque méthode passe par la bande. Ni le moteur ni ses tests ne changent, et aucun autre passage ne la connaît.
- **Un geste continue le cas** dont le dernier état est le sien, avec les mêmes cartes et les mêmes tirages ; sinon il en ouvre
  un. Un cas identique à un autre du même test n'est écrit qu'une fois (`twice` au registre).
- **Une offre jugée hors de l'arbitre** (`Offer::judge()`) s'écrit comme un `answer` refusé ; acceptée, elle ne s'écrit pas :
  l'offre porte déjà l'action.
- **Les livres** ([`ScenarioBooks`](../../Native/Scenario/ScenarioBooks.php)) : un cas rejoint le premier livre qu'il ne contredit
  pas, dans l'ordre des tests. Les cas sans lecteur des CardAst ont le leur, `without-cardast`.
- **Chaque cas suivi est rejoué par le PHP** sur ce qu'il dit seul, à l'octet
  (`tests/Plugin/CyberpunkTCG/Native/Scenario/TrackedScenariosTest`).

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
Trois modes n'existent pas dans le Rust, qui a toujours ses cartes ; le harnais les écrit en données :

| Le test PHP | Ce que le Rust lit |
|---|---|
| `cards: false` | les cartes de l'état, sans aucune ligne, pour un pas et une réponse ; aucun livre pour une offre |
| `ast: null` partout | une ligne au verdict `skipped` par déclencheur annoncé, et pour le texte d'un Program |
| `characteristics` écrites à la main, un Gear à texte | une ligne persistante `skipped` de plus : le lecteur de ces tests n'est pas celui du corpus, et le PHP nomme alors `equip` sauté sans lire les lignes |

<a id="hors-du-format"></a>
## Ce que le format ne sait pas dire

Compté le 2026-12-23 sur les 524 méthodes des 79 fichiers de test du moteur, en enregistrant ce qui traverse l'arbitre, l'offre
et la concession pendant qu'elles tournent.

| Méthodes | Ce qu'elles font | Dans le format |
|---|---|---|
| 222 | jouent par l'arbitre : 213 avancent, répondent ou rejouent, 9 ne demandent que des offres | oui |
| 39 | demandent une offre sans arbitre | oui, un geste `legal-actions` |
| 13 | appellent le moteur des effets directement : la file, ce qui est entendu | **non** |
| 250 | n'appellent rien de cela | **non** |

**Un test qui ne joue aucun geste n'a pas de cas** : [le registre](#export) le nomme avec sa cause, jamais traduit. Par dossier, les 263 :

| Dossier | Sans cas | Sur | Ce qu'ils tiennent |
|---|---|---|---|
| `State` | 69 | 69 | la relecture d'un état et de ses versions, les invariants |
| `Effect` | 46 | 188 | une lecture interne (un coût, un droit, une interdiction, une condition), un vocabulaire ; les 13 du moteur des effets |
| `Request` | 30 | 57 | la forme d'une offre et d'un identifiant, l'offre d'un effet demandée à sa classe |
| `Card` | 25 | 25 | ce qui se lit d'une carte, la Power courante |
| `Policy` | 24 | 35 | le choix d'un comportement sur une offre |
| `Chance` | 21 | 21 | un tirage pris seul |
| `Deck` | 16 | 16 | la lecture d'une liste et ses refus |
| `Coverage` | 7 | 7 | le verdict d'une ligne |
| `Ability`, `Fact` | 12 | 12 | la relecture d'un CardAst, d'un fait, d'un journal |
| `Declared`, `Setup` | 8 | 24 | le refus d'une déclaration, l'origine d'une partie |
| `Measure`, `Turn`, le garde des couches | 5 | 60 | les plans de mise en place, un paiement pris seul, les imports |

**Parmi les 261 qui ont un cas, ce qui se perd ou se borne :**

- **L'assertion sur un objet interne.** Un cas garde ce que le moteur a rendu, pas ce que le test en vérifiait. 27 méthodes
  jouent un geste et interrogent aussi une classe interne (la Power courante, le Street Cred, un coût) : cette moitié n'a
  pas de cas.
- **Le choix d'un comportement.** Une réponse de CPU s'écrit comme la réponse d'un siège ; que ce soit `baseline` qui l'ait
  choisie ne s'écrit pas. Même chose d'une empreinte de partie, d'une borne de tours, d'un point nommé, d'une durée.
- **Un arbitre sans lecteur des CardAst** : 41 méthodes. Le cas s'écrit (`ast: null`) ; le moteur Rust n'a pas ce mode, et 14
  d'entre elles attendent un effet sauté parce qu'il manque.
- **Un CardAst que son schéma refusait** : 2 méthodes sur les 86 qui écrivent des lignes à la main, une condition sans le `text`
  de sa cible, que l'export complète de celui de la quantité, dans
  `Effect/PowerAndFieldTest` (`test_a_condition_reads_the_power_at_the_resolution_…`) et `Effect/KeywordTriggersTest`
  (`test_a_defeated_unit_and_its_gear_resolve_…`).
- **Des lignes bâties en objets**, sans CardAst d'origine : 2 méthodes de `Request/`
  (`ActivateRequestTest::test_the_main_phase_offers_…`, `EffectRequestsTest::test_no_legal_target_asks_nothing`), leur CardAst
  est réécrit du nœud dont la ligne vient.
- **Des tirages donnés par rang** : 4 méthodes d'`Engine/RefereeTest` déclarent des positions et non une déclaration. Les mêmes
  tirages s'écrivent en `declared`, chaque pile par les identités de ses cartes dans l'ordre que le mélange a laissé.
