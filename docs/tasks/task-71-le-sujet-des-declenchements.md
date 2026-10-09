# Task 71 — le SUJET d'un déclenchement, ce que la grammaire n'enregistre pas (66 cartes)

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Cadrée le 2026-09-05, QUATRIÈME task du plan 7 (après la 70) — affectée à OPUS** (`opus-moteur`,
effort medium). **Une task CardAst, pas moteur** : lire `docs/CARDAST.md` en entier avant la
première ligne, et **tenir sa discipline § 2** (copier le dossier d'artefacts avant de régénérer,
diff sur tout le corpus, inspecter le JSON, jamais deviner une canonicalisation). **Les deux ⚖️ sont tranchés : le n°1 par la discipline de schéma, le n°2 CONFIRMÉ par Raulnet le
2026-09-05 (`restrictions[]` sur `subject`).** Zéro JS/CSS.

## Le fait

`trigger_subject_unknown` est le **second motif** de refus du compilateur : **66 cartes** (75
artefacts, variantes comprises). Depuis la task-04 tranche 2 (`TriggerNode.subject`, schéma 2.150),
le compilateur refuse toute déclenchée dont le sujet porte `object: unrecorded` ou `location:
unrecorded` (`ChainLink.php:189-190`, `EffectCompilationRefusal::TriggerSubjectUnknown`) — le bon
refus : deux cartes aux textes opposés produisaient des nœuds identiques. Ce qui reste est ce que
`TriggerSubjectClassifier::classify()` (`:86-142`) ne sait pas **représenter** et envoie à
`journalDiscard()`. La table des 75 lignes a été tirée le 2026-09-05 (texte réel, `rules.text`),
et elle se range en **sept familles** — c'est la mesure de départ, à rejouer :

| Famille | Exemples (texte réel) | Nœuds | Ce qui manque |
|---|---|---|---|
| **A — un LIEU non enregistré** | « *When I move **to a battlefield*** » (Noxian Drummer, Ribbon Dancer, Kato, Corina, Mister Root, Akali, Minah, Rift Herald…), « *from a battlefield* », « *from my location* », « *to a battlefield other than mine* », « *at a battlefield* » (Vex, Mocking), « *play me to a battlefield* », « *defend at a battlefield* » | **~36** (`self/unrecorded` 20, `any/unrecorded` 10, `filtered/unrecorded` 6) | `location` ne connaît que `any`, `here`, `unrecorded` : `namesAPlace()` (`:227`) journalise « battlefield » et rend `unrecorded` |
| **B — un ORDINAL / une fréquence** | « *your second card in a turn* », « *your first card each turn* », « *for the first time each turn* », « *the first time I win a combat each turn* », « *once each turn* », « *draw your second card each turn* », « *one that hasn't been chosen this turn* » | ~9 | un compteur par tour, que rien ne porte |
| **C — le TOUR ou la fenêtre** | « *on an opponent's turn* », « *on your turn* », « *during a showdown* » | ~5 | qui est le Turn Player, un Showdown est-il ouvert |
| **D — l'ORIGINE de la carte jouée** | « *from [Hidden]* », « *from face down* », « *from anywhere other than your hand* », « *a non-token gear* » | ~8 | `ChainItem::$origin` existe (1.14) ; `[Hidden]` n'a aucun producteur |
| **E — un qualificatif de DÉSIGNATION** | « *attacks or defends **alone*** », « *one on one* », « *while your …* » | ~4 | le compte des unités du camp à l'instant du fait |
| **F — un qualificatif d'ÉVÉNEMENT** | « *conquer **after an attack*** », « *kill a unit **with a spell*** », « *choose me **with a spell*** », « *an activated ability **of a gear*** », « *me or another Dragon* », « *an **open** battlefield* », « *with one or more [Mighty] units* » | ~10 | un paramètre de l'événement (la source, le type, l'état du lieu) |
| **G — un sujet COMPOSÉ** | « *When you play me **or when I hold*** », « *When I'm played **and when I conquer*** », « *When I defend or I'm played from [Hidden]* » | ~6 | deux déclenchements dans une phrase : la scission, pas le sujet |

**La 71 ne répare pas les sept.** Elle fait deux choses : **enregistrer** (la grammaire dit ce
qu'elle a lu, en vocabulaire fermé, au lieu d'un `unrecorded` qui ne distingue rien), et **nommer
le refus par famille** côté compilateur — pour que « 66 cartes au sujet inconnu » devienne « N
cartes attendent un compteur par tour, M un `[Hidden]`… », c'est-à-dire des chantiers cadrables.
La famille **A** est la seule qu'elle compile, parce que tout ce qu'il faut existe déjà.

## Ce qui existe, `fichier:ligne`

- `src/Plugin/Riftbound/Ast/Grammar/TriggerSubject.php:94` `OBJECT_UNRECORDED`, `:103`
  `LOCATION_UNRECORDED`, et les constructeurs `self()`, `filtered()`, `unrecorded()` ;
- `…/TriggerSubjectClassifier.php:63` `SELF_WORDS`, `:71` `PLACE_WORDS = ['here', 'battlefield
  zone', 'location', 'the play area']`, `:86-142` `classify()`, `:197` `fromClauseSubject()`,
  `:209` `stripLocality()`, `:227` `namesAPlace()`, `:239` `journalDiscard()` ;
- `src/Plugin/Riftbound/Ast/Index/ChainLink.php:189-190` — le seul lecteur du sujet hors
  compilateur (l'index d'interactions, `link: indeterminate`) ;
- `src/Plugin/Riftbound/Service/GameSetup/EffectCompilationRefusal.php:172` ; le compilateur
  `RiftboundEffectCompiler` et `RiftboundTriggerDetector` (qui confronte un `GameEvent` émis au
  sujet : `:434`, `:507`, `:565`) ; `TriggerListener` ;
- `docs/CARDAST.md` § 2 (`:101`, la discipline), § 3 (`:145`, `AstDiscardJournal` — c'est là que
  les familles B à G **restent** visibles), § 4 (`:178`, la discipline de schéma : un champ de plus
  ou une valeur de plus fait monter la version du `CardAst.schema.json`) ;
- `docs/tasks/task-04-effets-et-triggers.md:217-240` — la naissance de `subject`, 133 → 26 cartes.

## Spécification — trois tranches, un commit chacune

### T1 — le LIEU en vocabulaire fermé (famille A)

1. **⚖️ n°1 — tranché par la discipline de schéma : le `CardAst.schema.json` monte**, `location`
   gagne des valeurs fermées et `subject` gagne un champ. Une valeur de plus dans un champ existant
   fait monter la version, c'est la règle du § 4 comme celle des snapshots (ADR 0023).
2. `location` gagne **`battlefield`** (n'importe quel Battlefield — « *to/at/from a battlefield* »),
   **`base`**, et **`other_battlefield`** (« *other than mine* », lu **relativement à la source**,
   740.1.a). `here` reste. Pour `move_completed`, le lieu a un **sens** : « *to* » (la destination)
   et « *from* » (l'origine) — un champ `direction: to|from|null` à côté, sans quoi Harpoon Squad
   (« *move **from** a battlefield* ») et Ribbon Dancer (« *move **to** a battlefield* ») seraient le
   même nœud. **`namesAPlace()` cesse de journaliser un mot qu'il sait ranger.**
3. **Mesure sur tout le corpus** (§ 2) : `unrecorded` en `location` doit tomber de ~38 à ce que
   la famille A ne couvre pas ; `make ast-report` avant/après ; **inspecter dix JSON** (pas un) ;
   `AstDiscardJournal` perd les lignes correspondantes et n'en gagne aucune.

### T2 — les RESTRICTIONS enregistrées (familles B à G), pas compilées

4. **⚖️ n°2 — où ça s'écrit. Recommandation : un champ `restrictions[]` sur `subject`**, liste
   fermée de `{kind, …}` — `ordinal {n, scope: turn}`, `turn_owner {self|opponent}`, `window
   {showdown}`, `origin {hidden|facedown|not_hand}`, `designation {alone|one_on_one}`,
   `event_qualifier {after_attack|with_spell|of_gear|open_battlefield|…}` — à côté d'`object` et
   `location`, qui gardent leur sens. Écarté : élargir `object` (un objet n'est pas une
   restriction), ou un `unrecorded` de plus par famille (c'est ce qu'on remplace). Ce que la
   grammaire ne range dans **aucune** famille reste `unrecorded` **et** journalisé — le § 2 le dit :
   consommer sans représenter est pire que laisser visible.
5. **La famille G est une scission, pas un sujet** : « *When you play me or when I hold* » sont
   deux `TriggerNode`. Si le découpeur de phrases (`SequenceEffectParser`) le fait déjà pour
   d'autres formes, l'étendre ; sinon, **mesurer et nommer** — ne pas forcer une scission dans le
   classifieur.
6. **Zéro diagnostic ne veut pas dire correct** (§ 2) : chaque famille a **un test sur texte réel**
   qui affirme le nœud produit, clef par clef.

### T3 — le compilateur lit A, et NOMME les autres

7. `RiftboundTriggerDetector` confronte le lieu de l'événement au `location` du sujet :
   `battlefield` (l'objet de l'événement est à un Battlefield), `base`, `other_battlefield`
   (différent du Battlefield de la source) ; `direction` se lit sur `move_completed`, dont
   l'événement porte déjà l'origine et la destination (à vérifier ; sinon, dire ce qui manque).
   **Les cartes de la famille A entrent** si leur effet compile — plusieurs sont de la forme la
   plus simple du dépôt : « *give me +2 this turn* », « *gain 2 XP* », « *play a token here* »
   (`create_object`). Publier la liste.
8. **Un motif de refus PAR famille**, à la place du motif unique : `unsupported_trigger_
   restriction:{kind}` — `ordinal`, `turn_owner`, `window`, `origin:hidden`, `designation`,
   `event_qualifier:{…}` ; **`trigger_subject_unknown` ne reste que pour l'`unrecorded` résiduel**.
   Le tableau de coverage gagne autant de lignes, et chacune est cadrable seule : `turn_owner` et
   `window` sont **compilables à dix lignes** (le Turn Player, un Showdown ouvert — `TurnState`) :
   les compiler dans cette tranche si le temps le permet, sinon les nommer avec ce chiffre.
9. `riftbound:index:build` : `link: indeterminate` (`ChainLink`) doit descendre — l'index lisait
   `unrecorded` comme « la grammaire ne sait pas » ; une restriction enregistrée est une
   **information**, pas une ignorance. Republier le compte des liens par niveau, et regénérer les
   playbooks (`riftbound:playbook:derive` : un lien qui passe d'indéterminé à pratique ou nominal
   peut déplacer une chaîne retenue — le diff des `.playbook.json` est le signal).

### Mesures de fin

`make ast-report` avant/après (unresolved 6 inchangé — `section: effect_text`), le diff du
corpus (fichiers touchés, **et pourquoi chacun**), coverage : `trigger_subject_unknown` 66 → N,
les nouveaux motifs avec leurs comptes (somme close **66 = entrées + N + Σ motifs**), listes de
corpus, `no_producer` inchangé sauf si la 70 est mergée (alors Vex, Mocking entre : le dire).
`game:measure` Lux/Garen graine par graine + une paire dont une liste porte des « *when I move to a
battlefield* » (balayer les 36 : Noxian Drummer, Ribbon Dancer, Harpoon Squad…). `make test`/
`test-suites-check`/`stan`/`cs`/`rules-check`, `make deck-remeasure` (une valeur publiée peut
bouger sans qu'un test rougisse — c'est écrit dans le `CLAUDE.md` racine), `make playbook`/
`derive` et le diff des playbooks. Documentation : ce dossier, `docs/CARDAST.md` § 6 (le tableau
de l'état du pipeline, si la task le tient à jour), `.agent/moteur.md` (« Les déclenchements » : le
sujet gagne un lieu fermé et des restrictions nommées), `EffectCompilationRefusal` (la somme
close), `make measures-index`.

## Hors périmètre — nommé

Les **compteurs par tour** que la famille B demande (cartes jouées, cartes piochées, combats gagnés
— un état à stocker, donc un schéma : une task à part, cadrée sur ces chiffres) ; `[Hidden]` (811,
aucun producteur) et la famille D avec lui ; les qualificatifs E et F côté moteur (le compte des
unités à l'instant, la source d'un kill) ; la scission G si le découpeur ne la fait pas déjà ;
tout ce que la 70 émet ; tout JS/CSS.

---

## Livrée — 2026-09-05, trois tranches, trois commits

**Les deux ⚖️ tenus** : le schéma monte deux fois (2.155 pour le lieu et son sens, 2.156 pour les
restrictions — un champ de plus par commit, la règle du § 4), et `restrictions[]` est bien une liste
fermée sur `subject`, à côté d'`object` et de `location` qui gardent leur sens.

<a id="mesures"></a>
## Mesures

Toutes rejouées sur le corpus entier, avant/après, la ligne de base prise en **copiant le dossier
d'artefacts** avant de régénérer (§ 2 — ils sont gitignorés, il n'y a pas de `git diff` de secours).

### Le relevé de départ, et pourquoi il fallait le refaire

Le cadrage annonçait **66 cartes** ; la mesure sur `b921b32` en donne **68**, et l'écart est la
task-70 comme le cadrage lui-même le prévoyait — son handler `stun` a fait sortir `unit_stunned`
d'`UnemittedEvent`, donc deux capacités de plus sont retombées sur ce motif.

Le site `TriggerClauseParser::subjectRestriction` a été **rejoué avec sa clef de site remplacée par
la phrase elle-même** : **46 rejets distincts sur 94 cartes**. C'est la mesure qui manquait au
cadrage — sa table des sept familles était juste, mais approximative sur les comptes, et la
grammaire ne s'écrit pas contre une approximation.

### Le pipeline

| | avant (`b921b32`) | après T1 | après T2 |
|---|---|---|---|
| `AstDiscardJournal` — `subjectRestriction` | 94 cartes | 70 | **38** |
| `location: unrecorded` | 36 nœuds | 13 | **9** |
| `location: battlefield` / `other_battlefield` / `here` | 0 / 0 / 36 | 20 / 2 / 37 | **20 / 2 / 38** |
| `direction` `to` / `from` / `null` | — | 18 / 3 / 617 | **18 / 3 / 617** |
| `object: unrecorded` | 58 nœuds | 57 | **29** |
| nœuds portant ≥ 1 restriction | 0 | 0 | **35** (39 restrictions) |
| `report-unresolved` | 6, tous `section: effect_text` | 6 | **6, inchangé** |
| `report-unparsed` | 0 | 0 | **0** |
| les cinq autres sites du journal | 28 cartes | 28 | **28, inchangés** |

**24 artefacts changent de sujet en T1**, tous famille A, et trois sont des réparations franches :
`Blitzcrank` et `Mischievous Marai` (« *play me to a battlefield* ») passent d'`any` — c'est-à-dire
« aucune restriction », donc faux — à `self` ; `Vex, Mocking` ×2 d'`any` à `filtered` ;
`Back-Alley Bar` d'`unrecorded` à `filtered`. **Dix JSON inspectés un à un**, pas un seul.

### Ce que la grammaire lit maintenant, par famille du cadrage

| famille | ce qui est fait | reste |
|---|---|---|
| **A — un LIEU** | `location` fermé (`battlefield`, `other_battlefield`, `here`) + `direction` ; **compilé** | `direction: from` (3 nœuds), 7 cartes au lieu hors vocabulaire |
| **B — ordinal** | enregistré (`{n, scope: turn}`), refus nommé | un compteur par tour — une task à part |
| **C — tour / fenêtre** | enregistré **et COMPILÉ** (304, 308.1, 464) | — |
| **D — origine** | enregistré (`hidden`/`facedown`/`not_hand`), refus nommé | `[Hidden]` (811) sans producteur |
| **E — désignation** | enregistré (`alone`/`one_on_one`), refus nommé | le compte des unités à l'instant (464.2.c) |
| **F — qualificatif d'événement** | enregistré (5 valeurs), refus nommé | une charge utile d'`EmittedEvent` plus riche |
| **G — sujet COMPOSÉ** | **mesuré et nommé, NON forcé** : 20 cartes, 8 formulations | une scission de phrase, pas un sujet |

**`base` N'ENTRE PAS au vocabulaire, et c'est une mesure** : aucune clause de déclenchement du
corpus ne nomme une Base — les 29 lignes qui impriment « base » à côté d'un déclenchement la mettent
toutes dans l'EFFET. Écart au cadrage, nommé plutôt que comblé par une valeur sans occupant.

### Le moteur — la somme est CLOSE

| motif | avant | après |
|---|---|---|
| `trigger_subject_unknown` | **68** | **27** (`unrecorded/any` ×25, `self/unrecorded` ×2) |
| `unsupported_trigger_restriction` | — | **19** (`event_qualifier` 8, `origin` 7, `ordinal` 2, `designation` 2) |
| `unsupported_trigger` | 89 | 92 |
| `unsupported_node` | 249 | 260 |
| `unsupported_effect` | 73 | 74 |
| `targeting_effect` | 74 | 75 |
| `unemitted_event` / `no_producer` | 20 / 1 | **20 / 1, inchangés** |
| corpus | 40 jouables / 215 exécutables / 925 refusées | 40 / **221** / **919** |

**68 = 27 + 19 + 3 + 13 + 6** — le résiduel, le motif par famille, trois refusées plus haut
(`direction:from`), treize refusées **plus profond** (11 `unsupported_node`, 1 `unsupported_effect`,
1 `targeting_effect` : leur sujet compile, leur effet non), et six devenues exécutables. La somme
des deltas de tous les motifs vaut **−6**, ce que le compte de refusées confirme (925 → 919).

**Les cinq entrantes de `RiftboundPlayableCardsTest`**, et elles entrent par leur SUJET — une
première pour cette liste : `ogn-117-298` / `ogn-117a-298` et `ven-176-166` (« *when you play a card
on an opponent's turn* », 304), `unl-003-219` (« *play me to a battlefield, deal 2…* ») et
`unl-127-219` (« *when I move to a battlefield, gain 2 XP* »). Aucune sortante.

### `ChainLink` — le cadrage attendait une baisse, la mesure donne l'inverse

Le point 9 annonçait que `link: indeterminate` descende. C'est vrai de la GRAMMAIRE et **faux de
l'INDEX** : une circonstance est un fait de PARTIE et un lieu nommé demande un plateau, or cette
comparaison ne connaît que deux artefacts. Les laisser passer aurait rendu `practical` des liens
plus restreints qu'avant — affirmer « rien ne l'interdit » d'une restriction qu'on n'a pas lue.

| couples, sur les 17 clefs `event:` appariées | avant | après |
|---|---|---|
| `practical` | 16 135 | **13 904** |
| `nominal` | 3 064 | **2 683** |
| `indeterminate` | 1 570 | **4 182** |

**Aucun playbook ne bouge** : 36 decks, 0 écrit, 26 inchangés, 10 sans chaîne — cohérent plutôt que
rassurant, un lien `indeterminate` restant **éligible** et seul `practically_inert` écartant.

### La remesure CPU contre CPU, graine par graine

| paire | avant | après |
|---|---|---|
| Lux / Garen (référence) | 24-6, 12 645 pas, 539 cartes, 351 résolutions, 17/40/23,7/σ4,9 | **identique au chiffre près, graine par graine** |
| Ambessa / Viktor (porte 3 `Noxian Drummer` et 2 `Irresistible Faefolk`) | 26-4, 8 099 pas, 191 cartes, 142 résolutions, 19/33/20,4/σ2,6 | **25-5, 8 480 pas, 221 cartes, 143 résolutions, 19/27/20,5/σ1,9** |

La paire de référence est le **contrôle** : elle ne porte aucune carte que cette task déplace, donc
son immobilité au chiffre près est ce qui rend l'autre lisible. `make deck-remeasure` : **429/429
conformes, 0 écart**.

## Écarts au cadrage — nommés

1. **`base` n'entre pas au vocabulaire de `location`** : zéro occupant au corpus, mesuré.
2. **Le motif de refus par famille naît en T2 et non en T3.** Il ne pouvait pas attendre : une
   restriction lue rend le sujet **lisible**, donc T2 seule aurait fait compiler `Darius, Trifarian`
   et partir à chaque carte jouée. Une grammaire plus juste ne doit jamais faire jouer le moteur
   davantage.
3. **`direction: from` n'est pas compilé**, et le cadrage demandait de vérifier : `move_completed`
   ne porte **ni origine ni destination**. Refus nommé.
4. **`link: indeterminate` MONTE au lieu de descendre**, et le raisonnement est ci-dessus.
5. **La famille G n'est pas scindée** : le découpeur ne coupe pas sur « *or when <sujet> <verbe>* »,
   et le cadrage autorisait explicitement de mesurer et nommer plutôt que forcer.

## Hors périmètre — inchangé

Les compteurs par tour de la famille B, `[Hidden]` et la famille D, les qualificatifs E et F côté
moteur, la scission G, tout ce que la 70 émet, tout JS/CSS.
