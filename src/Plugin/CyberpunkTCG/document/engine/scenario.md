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
**L'emplacement** : les cas dans un dossier `scenarios/`, leurs livres dans `scenarios/books/`, un nom se résolvant depuis le cas. Les
quatre cas d'exemple sont sous `tests/`, que le Rust ne voit pas : le conteneur `cargo` et l'image `engine` n'ont que `native/`.
Le dossier que l'export écrira et que `cargo test` lira doit donc être entier sous `native/cyberpunk/tests/scenarios/`, livres
compris, et ses tests l'ouvrir de là ; l'exécutable du service n'embarque ni cas ni livre.

Une carte a quatre clefs, toujours écrites :

- **`printed`**, **`ast`** — une ligne de `native/cyberpunk/data/cards.json`. Une carte sans nom imprimé porte son slug pour
  nom. `ast` est un CardAst entier, `lines: []` pour une carte qui n'imprime aucune ligne ; il vaut `null` quand l'arbitre du
  test n'avait **aucun lecteur des CardAst** — aucun effet n'y attend, chaque déclencheur atteint est sauté et nommé.
- **`characteristics`** — ce que le lecteur du test rendait, dans la forme de `native/cyberpunk/tests/cards-vector.json`,
  quand le test l'écrit à la main : une carte fictive peut annoncer un {PLAY} que ses lignes n'ont pas. `null` quand tout se
  dérive de `printed` et de `ast`.
- **`verdicts`** — le verdict de chaque ligne de `ast` (`executed`, `skipped`, `not_ability`), dans la forme des `lines` de
  `native/cyberpunk/data/coverage.json`, que le Rust lit pour savoir quelle ligne jouer et qui ne connaît que le corpus.

<a id="fichier"></a>
## Le fichier

Un cas ou un livre par fichier, une ligne par geste ou par carte, en UTF-8 non échappé : un geste qui change fait une ligne de diff. Le
schéma ne tient pas la mise en page.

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

**Un test qui ne joue aucun geste n'a pas de cas** : il est compté et nommé par l'export, jamais traduit. Par dossier, les 263 :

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
- **Un CardAst que son schéma refuse** : 2 méthodes sur les 86 qui écrivent des lignes à la main, une condition hors forme dans
  `Effect/PowerAndFieldTest` (`test_a_condition_reads_the_power_at_the_resolution_…`) et `Effect/KeywordTriggersTest`
  (`test_a_defeated_unit_and_its_gear_resolve_…`).
- **Des lignes bâties en objets**, sans CardAst d'origine : 2 méthodes de `Request/`
  (`ActivateRequestTest::test_the_main_phase_offers_…`, `EffectRequestsTest::test_no_legal_target_asks_nothing`), leur CardAst
  est à écrire.
- **Des tirages donnés par rang** : 4 méthodes d'`Engine/RefereeTest` déclarent des positions et non une déclaration. Les mêmes
  tirages s'écrivent en `declared`, chaque pile par les identités de ses cartes dans leur ordre.
