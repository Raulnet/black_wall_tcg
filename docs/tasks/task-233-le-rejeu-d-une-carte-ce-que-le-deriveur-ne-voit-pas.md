# Task 233 — Le REJEU d'une carte : un concept que le dériveur ne voit pas, sur trois routes (main, trash, deck)

**Cadrée le 2026-10-14** (Raulnet, le soir du dépôt du 38e deck : « *il faut une task d'étude, ce n'est pas juste sur
cette carte, mais ce concept global que le moteur doit pouvoir identifier avec cette carte et d'autres* » ; puis : « *il
y a remise en main d'une carte, mais aussi une chaîne comme flow, jouer une carte puis rejouer/piocher cette carte dans la
trash* »), sur le fait publié au commit `ec2b0a32` : `riftbound:playbook:derive` ne dérive **aucune chaîne** pour
`ziggs_full_control`, alors que son guide (Léo et Bryan, 710 lignes, `.local/DeckGuide/ziggs_full_controll.txt`, non
suivi) décrit son plan en toutes lettres. **Second deck de contrôle, nommé par Raulnet le même soir** (« *de mémoire cette façon de rejouer les cartes devrait être
proche du deck Lux Combo* ») : `lux_infinite_combo`, dont la boucle est décrite depuis le 2026-08-02 dans
`limits.md#boucles-de-ressources` et dont le dériveur retient `event:permanent_killed` — **la moitié visible** de la boucle.
**Task d'ÉTUDE** (couche `Ast/Index/` et `Service/Playbook/`, zéro `Game/`,
zéro JS), affectée à `opus-moteur` en worktree, **lancée au merge de la 232** (plan 34 terminé, Radiance à une refusée) —
**les cinq ⚖️ sont TRANCHÉS** (Raulnet, 2026-10-15, `#arbitrages-233` : n°1 A, n°2 A, n°3 C précisé, n°4 A, n°5 C). Numérotation
**RUP5** partout (relue au `grep -nE "^NNN\."` dans `document/sections/`). Numéros libres : **ADR 0156** ; l'index
d'interactions passe de **1.0 à 1.1** (des clefs d'une famille nouvelle — `InteractionIndexBuilder::SCHEMA_VERSION`) ;
**CardAst inchangé** (tout ce que l'étude lit est déjà dans les artefacts : `fromZone`, `toZone`, `trigger.subject`,
`trigger.alternatives`) ; **aucun schéma d'état**.

Règles des plans 29 à 34 inchangées : code générique (écrit pour un CONCEPT, jamais pour Pack of Wonders ni pour Fizz),
relevé d'entrée refait au lancement, un chiffre qui bouge est le résultat et non un défaut, ADR 0065 tenu, aucune note ni
poids choisi (`docs/PROJECT_GUIDELINES.md` : un plafond et une position, jamais un score).

<a id="concept-233"></a>
## Le concept — UNE carte change de zone et redevient jouable

**Précisé par Raulnet au lancement (2026-10-15 : « *ici on a toujours la même carte, qui change de zone* »)** : le
concept est une **trajectoire d'entité** — une carte quitte une zone jouable (la main, ou le plateau après son jeu) et y
revient, donc son effet se refait. Scuttle Crab remonte en main ; Bewitching Spirit remonte en main ; un sort revient de
la trash par Fizz ; Ekko part au fond du deck (417.1) et revient en main par la pioche. Ce qui varie n'est pas le
concept, c'est **qui la déplace** : une AUTRE carte (Ekko Ingenious déplace Scuttle, Pack of Wonders déplace Bewitching
Spirit, Fizz déplace le sort, Forge of the Future déplace quatre cartes) ou **elle-même** (Ekko, Recurrent se recycle).
Le dériveur ne pose qu'une question — « *quelles cartes faut-il tenir ensemble pour que ça arrive ?* » — donc **il
n'assemble que quand le déplaceur est une autre carte** (deux cartes, une chaîne au sens de l'étape 12) ; quand la
carte se déplace elle-même il n'y a rien à assembler, le fait tient sur la carte seule (⚖️ n°5). Les trois « routes »
ci-dessous sont les trois zones par lesquelles la trajectoire passe, pas trois concepts.


Le dériveur apparie deux cartes sur une **clef commune** de l'index inversé (étape 12) : A produit `event:X`, B écoute
`event:X`. Une chaîne de **rejeu** n'a pas de clef commune, parce que son lien passe par un **geste du joueur** — rejouer
la carte — qu'aucune clef ne représente : A ne produit pas l'événement que B écoute, A redonne à B l'occasion de le
produire **elle-même**. C'est un concept, pas une carte, et il a **trois routes** dans le corpus :

| Route | Ce que A fait | Ce qui se refait | Fournisseurs (corpus) | Ce qui est rejoué |
|---|---|---|---|---|
| **main** | rend un permanent AMI en main — en **effet** (`action` `return`, `toZone: hand`, filtre `controller: friendly`) ou en **coût additionnel** (`additional_cost` dont un `costChoices[].kind: return`) | la déclenchée d'entrée de B (« *when you play me* ») | **17 impressions / 14 noms** (clef `fills:return:self` de l'index) : 10 en effet — Pack of Wonders, Star-Crossed, Retreat, Mesmerize, Beast Below, Bloodharbor Ripper, Grim Apothecary, Transpositionist ; 6 en coût — Ekko Ingenious, Legion Quartermaster, Parallel Convergence, Skystrike Squadron, Spirit of the Forge ; Hallowed Tomb depuis la trash | une unité ou un gear à effet d'entrée — **198 cartes** écoutent `card_played` avec pour sujet leur propre entrée |
| **trash** | joue une carte DEPUIS la trash (`play`, `fromZone: trash` — **19 impressions**, Fizz, Forbidden Technique, Remember the Fallen…) ou la remonte en main (`return`, `fromZone: trash`, `toZone: hand` — **10 impressions**) | l'EFFET ENTIER d'un sort (351.2 : un sort résolu va à la trash, donc tout sort joué est un candidat), ou l'entrée d'une unité tuée | les cartes que le FILTRE du rejoueur accepte (Fizz : un sort d'Energy ≤ 3) | n'importe quelle carte du deck qui passe par la trash et entre dans le filtre |
| **deck** | **recycle** une carte au fond du deck (417.1 — Ekko, Recurrent : « *Recycle me to ready your runes* » ; Forge of the Future : « *Recycle up to 4 cards from trashes* » ; Fizz recycle le sort qu'il vient de rejouer), qui se **repioche** (Progress Day, Sacrifice, Shadow's Call) et se rejoue ; ou bannit le dessus du deck et autorise à le jouer (Runeblade Anvil) | l'effet entier de la carte recyclée, quand le deck l'a repiochée | `event:recycle` : **55 impressions** fournissent (`fills:recycle:self`), 0 ne demande ; Runeblade Anvil : **0 détecté par `fromZone`**, l'artefact représente le geste autrement (`banish` + permission) — **à relever en tranche 0** | une carte revenue à un moment inconnu (417.5 : au fond, en ordre aléatoire) : un **plafond** sans assemblage, jamais une probabilité de main |

**L'exemple canonique, donné par Raulnet (2026-10-14)** : « *je joue Scuttle Crab, THEN je joue Ekko, Ingenious et remonte
le Scuttle en main, puis je le rejoue une deuxième fois, ce qui me permet de piocher 2 fois* ». Scuttle Crab (unl-053, 2
Energy : « *When you play me, draw 1* », écouteur `card_played` sujet self) ; Ekko, Ingenious (rad-061, 3 Energy : « *As an
additional cost to play me, return a friendly unit to its owner's hand* » — un `return` payé en COÛT, filtre `unit`
`friendly`). Lien `practical` (une unité amie rendue, un écouteur unité de sa propre entrée) ; plafond 1 par jeu d'Ekko ;
rendement +1 pioche contre les 2 Energy de Scuttle repayées (420.3). **Aucun des 38 decks ne porte les deux** : le cas vit
dans un test, sur une liste synthétique, et c'est le premier test de la tranche 2.

Et les routes se **composent** : le guide de Ziggs dit mot pour mot « *remonter son Fizz pour le rejouer et rejouer un
autre sort* » — route main sur Fizz, puis route trash sur Star-Crossed. Un rejeu n'est donc pas une paire : c'est une
chaîne au sens de l'étape 12, où le maillon du milieu est un geste.

**Pourquoi c'est du trigger-enabling par COMPOSITION et pas une sixième nature — à trancher, [⚖️ n°1](#arbitrages-233).**
`PROJECT_GUIDELINES.md` §5.2 définit cinq natures ; « *l'effet de A produit un événement que le trigger de B écoute* »
est bien ce qui se passe sur la route main, à un geste près : A rend B en main, B rejouée devient un **nouvel objet** (124)
et sa déclenchée d'entrée se déclenche à nouveau. Sur la route trash, le rejeu d'un **sort** ne déclenche rien : il
**exécute** l'effet de B une seconde fois (359.3.d) — ce que les cinq natures ne nomment pas.

<a id="regle-233"></a>
## La règle (par numéro)

- **124** — « *A Game Object that changes zones to or from a Non-Board Zone becomes a new object* » : une carte rendue en
  main puis rejouée est un nouvel objet, donc « *when you play me* » se déclenche à nouveau ; **124.1** : ses
  modifications temporaires cessent (un Buff, un Stun — ce que la remise en main efface, et que le guide exploite).
- **351.2** et **359.3.d** — un sort exécuté est placé dans la **Trash** de son propriétaire : tout sort joué est, par
  règle et non par effet, un candidat de la route trash. Aucune clef `provides` n'a à le dire : c'est le lecteur de deck
  qui sait qu'un sort finit en trash.
- **420.3** — jouer une carte **par un effet** (« *play a spell from your trash* », « *you may play that card* ») est le
  Process of Play, aux coûts près que l'effet remet ou non (Fizz : « *ignoring its Energy cost … You must still pay its
  Power cost* » — le rendement de la chaîne doit lire ce coût repayé, `ChainYield`).
- **383.2.c.3** — « *a Triggered Ability whose condition is the Game Object leaving the board* » : rendre un gear en
  main est **le faire quitter le plateau**. Treasure Trove et Runeblade Anvil écoutent `left_board` ; aujourd'hui **aucune
  carte du corpus ne le fournit** (index : 1 demandeur, 0 fournisseur), parce que `EffectEventMap.json` fait produire
  `returned` au `return`, `permanent_killed` au `kill`, `banish` au `banish` — et `left_board` à rien.
- **417.1** — « *Recycling cards is the action in which a player takes one or more cards from a specific zone and then puts
  it on the bottom of the corresponding deck* » ; **417.5** — à plusieurs, au fond en ordre aléatoire : une carte recyclée
  revient, mais à un rang qu'aucune forme close ne donne — d'où « plafond sans assemblage » sur la route deck.
- **108.7** — la Main, la zone où un `return` dépose.

<a id="fait-233"></a>
## Le fait, relu (main `ec2b0a32`, index du 2026-10-14)

**Ziggs Full Control, `riftbound:playbook:derive --candidates`** : une seule candidate `trigger_enabling`,
`event:card_played`, fournisseurs Fizz et Runeblade Anvil (2/15 copies, plafond ≤ 1), écartée `practically_inert` —
Fizz rejoue un **sort** et les écouteurs attendent leur **propre** entrée. Six chaînes de coût écartées, dont
`zone:self:hand` (9/3) qui EST le lien Pack of Wonders ↔ unités d'entrée, mais sous une nature que le bornage du
2026-08-15 écarte des plans, à raison : « tout le monde a une main ». Résultat : **aucun playbook**, le même état qu'Ornn
depuis la task-110 — pour une cause inverse (Ornn : un plan faux ; Ziggs : un plan invisible).

**Lux Infinite Combo, le second contrôle** (`--candidates`) : plan retenu `event:permanent_killed` (7/9, plafond ≤ 4,
`practical` — Sacrifice tue Ekko, les Deathknells d'Ekko, Watchful Sentry et Soaring Scout répondent) ; `event:returned`
4/0 **hors main** (Retreat ×3 fournit, personne dans la liste n'écoute `returned`) ; `zone:self:main_deck` **7/22**
(`cost_enabling`, écartée : les 7 recycleurs — Ekko ×3, Forge of the Future ×3, Promising Future — et les 22 cartes qui
piochent) ; `zone:self:hand` 25/1. La liste jumelle `lux_infinite_1` : `permanent_killed` 8/6, `main_deck` 7/15. Ce que
`limits.md#boucles-de-ressources` décrit depuis le 2026-08-02 (une itération : Ekko + Shadow's Call + Sacrifice, Ekko meurt,
se recycle et redresse 12 runes, +2 Energy / +2 Power / +4 cartes, puis **Ekko repioché et rejoué**) est donc vu à
moitié : la mort (la chaîne retenue) oui, le **retour par le deck** non — et la phrase « *elle ne rend aucune carte donnée
exécutable plus souvent* » de ce paragraphe est à relire par la confrontation (T4), parce qu'Ekko l'est. Deux choses de
plus que Ziggs ne montrait pas : la route deck par **recyclage** (417.1), et un rejeu **par soi-même** — Ekko fournit son
propre rejeu, ce que le motif `degenerate` (« *les deux extrémités sont la même carte* ») refuse aujourd'hui
([⚖️ n°5](#arbitrages-233)).

**Le corpus** (1 409 artefacts, relevé par parcours des nœuds, à refaire au lancement et à publier dans ce dossier) :

| Mesure | Compte |
|---|---|
| `return` vers la main, toute cible | 41 impressions (OGN 12, UNL 10, SFD 8, RAD 5, VEN 5, OGS 1) |
| … dont cible **amie** (`controller: friendly`), en effet | 10 (UNL 5, OGN 2, RAD 1, SFD 1, VEN 1) |
| `return` ami payé en **coût additionnel** (`additional_cost` → `costChoices[].kind: return`) — invisible à un parcours des seuls `action`, vu par l'index | 6 (Ekko Ingenious, Legion Quartermaster, Parallel Convergence, Skystrike Squadron, Spirit of the Forge) |
| **`fills:return:self` dans l'index** — les fournisseurs de la route main | **17 impressions / 14 noms** (RAD 6, UNL 5, OGN 3, SFD 2, VEN 1), Hallowed Tomb compris (depuis la trash, route trash) |
| … dont cible sans contrôleur (`either`, Gust : « *a unit at a battlefield with 3 [M] or less* ») | 31 — [⚖️ n°2](#arbitrages-233) |
| écouteurs de `card_played` avec `subject.object: self` | **198 cartes** (OGN 46, RAD 41, UNL 40, SFD 38, VEN 31, OGS 2) |
| `play` depuis la trash | **19** (OGN 6, SFD 5, UNL 4, RAD 3, VEN 1) |
| `return` depuis la trash vers la main | **10** (OGN 5, SFD 2, OGS 1, UNL 1, VEN 1) |
| `recycle` (route deck) — `event:recycle` / `fills:recycle:self` | **55** fournisseurs, 0 demandeur ; `zone:self:main_deck` 55 fournisseurs / 210 demandeurs (les pioches) |
| déclencheurs à **`alternatives`** (« *when X or when Y* ») | **32 impressions / ~20 noms** — Teemo Strategist, Jayce Brilliant Inventor, Gentle Gemdragon (`card_played` en alternative), Sett, Illaoi, Ornn Blacksmith, Kennen, Mordekaiser, Seraphine, Runeblade Anvil (`left_board`)… |
| écouteurs de `left_board` | 2 (Treasure Trove en événement principal, Runeblade Anvil en alternative) — **fournisseurs : 0** |

**Les 38 decks qui portent les deux bouts de la route main** (un `return` ami ET au moins un écouteur de sa propre
entrée) : `ziggs_full_control` (Pack of Wonders + Star-Crossed, 12 écouteurs), `kennen_draft` (Star-Crossed, 11),
`zed_lex_1` (6), `kennen_miracle_yt` (5), `endless_jinx` (4), `lux_infinite_1` (Retreat, 4), `lux_infinite_combo`
(Retreat, 3), `zed_look_at_the_moves` (3), `vex_spiderlings` (1) — **neuf decks**, donc neuf plans susceptibles de bouger,
dont `kennen_miracle_yt` qui a aujourd'hui un **accord** avec son guide (`limits.md#derivation-contre-guide-accord`) : la
remesure dit si le rejeu y gagne sur la chaîne actuelle, et ce serait un **second** écart à instruire, pas un progrès.

**Deux pertes annexes, trouvées en route et vérifiables sur l'index** :

1. **`return` ne produit pas `left_board`** (voir 383.2.c.3 ci-dessus) : Pack of Wonders ↔ Treasure Trove / Runeblade
   Anvil est une chaîne `trigger_enabling` ORDINAIRE, sur une clef qui existe déjà, que la table des événements ne voit
   pas. Un `kill` et un `banish` d'un permanent le font quitter le plateau tout autant.
2. **`InteractionIndexBuilder::trigger()` ne lit que `trigger.events`**, jamais `trigger.alternatives` : les 32
   impressions ci-dessus n'ont qu'une moitié de leurs `requires`. Runeblade Anvil est indexé sur `card_played` seul ;
   Teemo, Jayce et Gentle Gemdragon n'apparaissent pas comme écouteurs de `card_played`.

**Ce qui rend la mesure POSSIBLE sans rien ajouter aux artefacts** : le filtre de cible de Pack of Wonders dit déjà
`controller: friendly`, `cardTypeIds: [gear, unit]`, `toZone: hand` ; celui de Fizz dit `fromZone: trash`, `cardTypeIds:
[spell]`, `statComparisons` Energy ≤ 3 ; `TriggerNode.subject` (2.150) dit `self`. Tout est écrit, rien n'est lu
ensemble.

<a id="existe-233"></a>
## Ce qui existe, `fichier:ligne`

- `Ast/Index/InteractionIndexBuilder.php` — `indexCard()` :116 (les `provides` par nœud via `EffectEventMap` /
  `EffectZoneMap`, les `requires` via `trigger()` :383 — **`events` seuls**), `fromZone()` :312 (« *un `fromZone` écrit
  sur le nœud REMPLACE ce que la table dit du verbe* » — le précédent exact d'une lecture par nœud, `#fromzone`) ;
  `SCHEMA_VERSION = '1.0'` :64.
- `Ast/Index/InteractionIndex.php` — `NATURES` :43 (préfixe → nature : `event:` → `trigger_enabling`, `zone:` /
  `resource:` → `cost_enabling`, `keyword:`), `natureOf()` :98.
- `Ast/Index/ChainLink.php` — `between()` :103, `confront()` :212 : confronte ce qu'un fournisseur produit au
  `subject` d'un écouteur, trois niveaux (`practical` / `nominal` / `indeterminate`), `#pas-de-score`.
- `Ast/Index/ChainCeiling.php` — `producingNodes()` :89 (« *qu'est-ce qui produit cet événement ? doit avoir UNE
  réponse* »), `forEvent()` :112 (direct + inherent + refunded) ; `ChainYield.php` — `forTrigger()` :66 (gains et
  coûts par occurrence, `unpriced` quand il ne sait pas).
- `Resources/Knowledge/EffectEventMap.json` — `links[]` : `return → returned` (108.7, 457, 458), `kill →
  permanent_killed` (429.1.a.1.b, 429.5.d), `banish → banish` (428.1, 428.3.a) ; **aucun lien vers `left_board`** ;
  `EventDictionary.json` :984 porte `left_board` (« *Leave the Board* », type OBJECT).
- `Service/DeckAnalyse/RiftboundDeckInteractions.php` — `derive()` :77 (intersection des deux listes de l'index avec le
  deck, par clef), `ceilingFor()` :151, `yieldFor()` :187, `linkFor()` :262 (`#par-extremite`).
- `Service/DeckAnalyse/RiftboundRecursionProfiler.php` — **lit déjà la forme `return` + `fromZone: trash` + `toZone:
  hand`** pour la borne d'usage (KPI, `usage-bound.md`) : la route trash a un lecteur, qui ne parle pas à l'index.
- `Service/Playbook/RiftboundChainCandidates.php` :64-109, `ChainCandidate.php` — `unplannableReason()` :394 (cinq
  motifs : `practically_inert`, `inert_in_hand`, `out_of_hand`, `degenerate`…), `RiftboundPlaybookDeriver.php` —
  `planCandidatesOf()` :199 (le bornage à `trigger_enabling`, roadmap étape 13 §1).
- `Command/RiftboundDerivePlaybookCommand.php` :199-204 (libellés de `--candidates`),
  `Command/RiftboundDeckInteractionsCommand.php` (`riftbound:deck:interactions`), `RiftboundBuildInteractionIndexCommand`.
- Tests : `tests/Plugin/Riftbound/Ast/InteractionIndexTest.php` (l'invariant « *tout fournisseur a un plafond ≥ 1* »),
  `Ast/ChainLinkTest.php`, `Service/DeckAnalyse/RiftboundDeckInteractionsTest.php`,
  `RiftboundChainDerivationTest.php`, `Service/Playbook/ChainCandidateTest.php`, `RiftboundPlaybookDeriverTest.php`.
- Doctrine : `document/deck-analyse/roadmap.md` étapes 12 (`#etape-12`), 13 (le bornage), 14 (`#etape-14-1` le lien
  pratique) ; `limits.md#derivation-contre-guide` / `-azir` / `-ornn` (les trois confrontations, le contrat « *un écart
  à instruire, pas à écraser* ») ; `.agent/plan-de-deck.md` « Ce qui reste à écrire » (« *Recursion ≈ les clefs
  `zone:self:trash` de l'étape 12* » — la phrase que cette task précise).

<a id="tranches-233"></a>
## Tranches — chacune avec son avant/après sur les 38 decks

**T0 — le relevé, publié avant d'écrire.** Une commande ou un test instrumenté rend, sur tout le corpus : les trois
routes avec leurs fournisseurs par Set, les écouteurs par route (`card_played` sujet self ; les filtres des rejoueurs de
trash), les déclencheurs à `alternatives` et les événements qu'ils perdent, la forme exacte de Runeblade Anvil (route
deck). Puis `riftbound:deck:interactions` et `playbook:derive --candidates` sur les 38 decks, **conservés tels quels** :
c'est l'avant de tout ce qui suit. Les chiffres du § « Le fait » sont ceux de Fable au cadrage, à refaire.

**T1 — les deux pertes annexes, sans concept nouveau.** (a) `EffectEventMap.json` : `return`, `kill`, `banish` d'un
permanent produisent aussi `left_board` (383.2.c.3), avec leurs numéros ; le `return` d'une carte qui n'est pas sur le
plateau (`fromZone: trash`) ne le produit pas — c'est la précédence `fromZone` de `#fromzone`, déjà écrite. (b)
`InteractionIndexBuilder::trigger()` lit les `alternatives` comme des `requires` (un « *when X or when Y* » écoute X et Y).
Mesure : `left_board` passe de 0 fournisseur à N ; les 32 impressions gagnent leurs clefs ; `--candidates` sur 38 decks,
**chaque plan qui change est nommé avec sa cause**. Index 1.1 ne bouge pas encore (aucune clef neuve, des listes plus
longues).

**T2 — la route MAIN : le fournisseur par rejeu.** Dans le builder, par nœud (jamais par carte) : un `return` vers la main
dont le filtre de cible accepte un permanent ami **fournit** une clef de la famille `replay:` — son nom exact est le
[⚖️ n°1](#arbitrages-233) — à laquelle **demande** toute carte unit/gear dont une déclenchée écoute `card_played`
sujet self. `ChainLink` confronte l'objet rendu (types, contrôleur) au `subject` de l'écouteur, inchangé ; `ChainCeiling`
rend le plafond du fournisseur (Pack of Wonders : un `exhaust`, remboursable par un `ready`, ce que `forEvent()` sait
déjà) ; `ChainYield` compte le coût **repayé** de la carte rejouée (420.3) — c'est ce qui rend lisible le choix du guide
(des entrées à 2 et 3). `natureOf()` rattache le préfixe. Un `return` sans contrôleur (`either`) suit le
[⚖️ n°2](#arbitrages-233). Index **1.1**. Un `return` payé en **coût** fournit comme un `return` en effet (l'index le range déjà sous `fills:return:self`), avec
un plafond de 1 par jeu de la carte. Test : **Scuttle Crab ↔ Ekko, Ingenious sur une liste synthétique** (l'exemple de
Raulnet : `practical`, plafond 1, +1 pioche, 2 Energy repayées) ; l'invariant « *tout fournisseur a un plafond* » étendu à la famille ;
Pack of Wonders ↔ Bewitching Spirit `practical`, Pack of Wonders ↔ un sort `nominal` (un sort ne se rend pas en main par
ce filtre), Gust ↔ unité amie selon le ⚖️ n°2.

**T3 — la route TRASH : le rejeu TYPÉ.** Un `play` ou un `return` depuis la trash **demande** une clef `replay:` typée
par son filtre (sort, Energy ≤ 3 ; unité ; « *a card* »), et **fournissent** les cartes du deck que ce filtre accepte et
qui passent par la trash par règle (351.2 / 359.3.d : tout sort ; une unité : seulement si le deck la tue ou la voit
mourir — **hors périmètre**, voir plus bas). C'est le `zone:self:trash` de l'étape 12 **restreint par le filtre du
demandeur** — ce qui lève l'objection « trop large » du bornage de 2026-08-15 : pour Ziggs, 7 sorts et non « la trash ».
Le rendement est l'effet du sort, repayé en Power seulement (Fizz). Composition main → trash (Fizz rendu par Pack) :
**publiée comme deux chaînes**, jamais fusionnée en une — un score de synergie est interdit, et la composition se LIT
dans le tiroir, elle ne se chiffre pas.

**T3 bis — la route DECK par recyclage.** Un `recycle` dont la cible est une carte amie nommée (`self` : Ekko) ou un lot
de la trash (Forge of the Future, typé par son filtre) **fournit** `replay:deck:…` ; le demandeur est la carte recyclée
elle-même quand elle est nommée, le filtre sinon. Publié en **plafond sans assemblage** (417.5, [⚖️ n°4](#arbitrages-233)) :
le plafond du fournisseur et le coût repayé, pas de KPI 6 — une forme close n'existe pas pour « repioché avant la fin ».
Le cas Ekko (fournisseur = demandeur) suit le [⚖️ n°5](#arbitrages-233).

**T4 — la confrontation, quatrième et CINQUIÈME du contrat.** `limits.md`, ancre `derivation-contre-guide-ziggs` (à créer) : le plan du guide (Bombs +
Pack of Wonders + rejeu des entrées, puis Fizz → sorts) contre ce que T1-T3 dérivent, écart par écart, ce qui est
recopié du guide étant cité. **Et `lux_infinite_combo`** (ancre `derivation-contre-guide-lux-combo`, à créer) : la boucle
de `#boucles-de-ressources` (sa transcription : `.local/transcript_youtube.txt`, non suivi) contre la dérivation — le plan
`permanent_killed` reste-t-il, ou le rejeu d'Ekko par le deck le remplace-t-il, ou les deux sont-ils publiés ? Ce que la
confrontation décide s'écrit au présent dans `#boucles-de-ressources` (une phrase, un lien), et l'ancien état reste
dans ce dossier. Puis la mesure que les trois précédentes ont rendue : `playbook:derive` sur 38 decks
(écrits / retirés / inchangés, chaque changement nommé — `kennen_miracle_yt` en particulier), `app:deck:baseline`
immobile (les chaînes n'y sont pas), `make deck-remeasure`, `make kpi-coverage`, **et 30 parties CPU contre CPU** sur DEUX paires : Ziggs
Full Control / Zed Champion Deck, et Lux Infinite Combo / Garen Proving Grounds (0-30 / 22 127 depuis la task-171, la
référence à ne pas perdre), graines 1..30 (`php -d memory_limit=4G`, trouvaille de la 105) : `decided_by` du siège
Ziggs avant (`unplayable_first_turn`) et après (`keeps_for:chain_distance:replay:…`), l'issue publiée telle quelle — y
compris si le moteur ne **joue** pas la boucle, ce qui serait un écart de moteur à consigner, pas à corriger ici.
Lux/Garen identique graine par graine.

**T5 — documentation.** Ce dossier (`## Mesures`, `## Journal des .agent`) ; **ADR 0156** (le concept, les routes, la
nature retenue, mot pour mot) ; `roadmap.md` **étape 15** (le rejeu, `#etape-15`) ; `limits.md` (T4) ;
`.agent/plan-de-deck.md` — la ligne « *Recursion ≈ les clefs `zone:self:trash`* » **remplacée** au présent (une phrase,
un lien) ; `PROJECT_GUIDELINES.md` §5.2 si le ⚖️ n°1 ajoute une nature (une ligne de table, avec sa règle) ;
`src/Plugin/Riftbound/.agent/database.md` si un champ de l'API `/api/decks/{id}/chains` change ; `make measures-index`,
`make docs-check`, `make rules-check`.

<a id="arbitrages-233"></a>
## ⚖️ — les cinq tranchés (Raulnet, 2026-10-15, au merge de la 232)

**⚖️ n°1 — une SIXIÈME nature, ou deux familles sous les cinq.** **A** — une nature `replay` à part, préfixe `replay:`,
qui porte les trois routes sous un seul concept (`replay:hand`, `replay:trash:{type}`, `replay:deck`), éligible comme plan
au même titre que `trigger_enabling` ; `PROJECT_GUIDELINES.md` §5.2 gagne une sixième ligne, ancrée sur 124 et 359.3.d.
**B** — la route main sous `trigger_enabling` (c'est un déclenchement, obtenu par composition) et la route trash comme
clef `cost_enabling` **typée** rendue éligible au plan quand elle l'est. **Recommandation A** : Raulnet a nommé un
concept, pas deux ; B range la même chose à deux endroits selon que ce qui se refait est une déclenchée ou un effet, et
le lecteur de l'écran ne verrait jamais que c'est le même geste. Le prix de A est honnête : une ligne de doctrine dans
les guidelines, qui le dit.
**Tranché A** (Raulnet, 2026-10-15).

**⚖️ n°2 — un `return` SANS contrôleur (Gust, 31 impressions) fournit-il la route main ?** **A** — non comme plan :
l'index publie la clef côté `either` (la discipline de `fills:return:either`, « *jamais `self` par défaut* ») et le
dériveur ne retient que `self` — Gust ↔ unité amie se lit dans le tiroir, ne fait pas un plan. **B** — oui, avec le lien
`indeterminate` (« *restreint mais inconfrontable sans plateau* »). **Recommandation A** : le guide lui-même joue Gust sur
l'adversaire ; faire d'un `either` un plan relierait des sièges, ce que l'étape 12 interdit nommément.
**Tranché A** (Raulnet, 2026-10-15).

**⚖️ n°3 — la route TRASH compte-t-elle les UNITÉS ?** **A** — non : seuls les sorts passent par la trash par **règle**
(351.2) ; une unité n'y va que si elle meurt, et « le deck la fera mourir » est un plan de plateau que la couche statique
ne lit pas (Remember the Fallen, Heedless Resurrection restent publiés avec un fournisseur vide, aveu et non manque).
**B** — oui, avec les unités que le deck tue lui-même (Acceptable Losses, Detonate). **Recommandation A** : B invente une
intention ; le KPI d'usage (`RiftboundRecursionProfiler`) chiffre déjà « *peut ramener* » sans dire « *ramènera* ».
**Tranché C, précisé** (Raulnet, 2026-10-15 : « *une unité peut être discard depuis la main, ou kill depuis le board, ou
Burn depuis le deck* ») : la route trash compte les unités (et les gears), mais **par les chemins que le deck écrit** — les
clefs que l'index porte déjà, `fills:discard:self` (la main → la trash), `fills:kill:self` / `either` (le plateau → la
trash), `fills:burn:self` (le deck → la trash, le mot-clef Burn de VEN, 441) —, jamais par une intention. Un sort y va par
règle (351.2) ; une unité y va par un de ces trois gestes, et c'est le deck qui le fournit ou non : Remember the Fallen
dans un deck sans discard, sans kill ami ni Burn a une route trash à fournisseur vide, aveu et non manque. Trois producteurs
ne sont pas un producteur (`InteractionIndexBuilder`) : la clef de rejeu porte le chemin (`replay:trash:unit:discard`, …).

**⚖️ n°4 — la route DECK (Runeblade Anvil).** **A** — publiée comme **plafond sans assemblage** (on ne sait pas quelle
carte), jamais comme plan. **B** — hors périmètre, nommée au relevé seulement. **Recommandation A** si T0 montre que la
forme de l'artefact se lit sans grammaire nouvelle ; sinon B, avec son coût nommé.
**Tranché A** (Raulnet, 2026-10-15).

**⚖️ n°5 — le rejeu PAR SOI-MÊME (Ekko, Recurrent : « *Recycle me* »).** **A** — publié sur la route deck comme un
plafond à **une** extrémité (le fournisseur est le demandeur, le plafond est le sien, aucun assemblage), avec un libellé
à lui dans `--candidates` (« rejeu de soi »). **B** — refusé `degenerate`, comme aujourd'hui, et nommé comme tel. **Recommandation
A** : le plan de Lux Infinite Combo EST ce rejeu ; le motif `degenerate` a été écrit pour le KPI 6 qui ne sait pas chiffrer deux
extrémités identiques — ici il n'y a rien à chiffrer, donc rien que le motif protège. B garderait le deck à « un plan à
moitié vu », ce que la 110 a appris à ne pas laisser passer.
**Tranché C** (Raulnet, 2026-10-15 : « *normalement, cette carte devrait être une entité du deck, donc seule sa position
change, du board puis vers le deck puis repiochée vers la main — c'est juste sa position qui change* », puis « *ici on a
toujours la même carte, qui change de zone* ») : le rejeu de soi est le MÊME fait que tout rejeu — une entité qui change
de zone et revient (`#concept-233`) — avec un déplaceur qui est la carte elle-même ; il n'y a donc **rien à assembler**,
et c'est seulement en ce sens qu'il n'est pas une chaîne. Il se publie
comme un FAIT DE LA CARTE (la carte se renvoie elle-même : d'où, vers où, par quel geste — la lecture que
`RiftboundRecursionProfiler` fait déjà pour la borne d'usage), jamais comme un appariement, et le dériveur de chaînes ne
le touche pas : `degenerate` n'a plus à se poser, puisqu'aucune chaîne n'est tentée. Ce qu'un deck ASSEMBLE autour d'une
telle carte (Ekko + ce qui repioche) est une autre question, celle des clefs `zone:self:main_deck` et de la route deck par
recyclage, et c'est la confrontation de Lux Infinite Combo (T4) qui dit ce que le deck en fait, sans inventer une paire.

<a id="sortie-233"></a>
## Sortie attendue

Le relevé T0 publié ; `left_board` fourni ; les `alternatives` indexées ; la famille `replay:` dans l'index 1.1 avec ses
tests ; `ziggs_full_control` dérive un plan **ou** refuse pour un motif nommé — les deux sont une sortie, « sans chaîne »
n'en est plus une ; `lux_infinite_combo` voit sa boucle entière (la mort ET le retour par le deck) ; les 38 decks avant/après, chaque plan qui bouge nommé avec sa cause ; la confrontation
`#derivation-contre-guide-ziggs` écrite ; Ziggs/Zed et Lux Infinite Combo/Garen 30 parties avec `decided_by` avant/après ; Lux/Garen identique ;
ADR 0156 ; étape 15 ; `make test`, `stan`, `cs-check`, `test-suites-check`, `docs-check`, `rules-check` verts.

## Hors périmètre — nommé

- **Le moteur** : si les 30 parties montrent que le CPU ne joue pas la boucle (Pack of Wonders exhaust → rejeu), c'est
  un écart de politique (`Game/Decision/`, ADR 0065) à consigner dans `limits.md`, et une task à part.
- **Le critère de mulligan qui CHASSE une chaîne** (`--criterion` sur l'oracle, politique résolue depuis le playbook) —
  la moitié manquante du temps 2, inchangée depuis `#derivation-contre-guide-ornn-mesure`.
- **Les combos comme cycles orientés** (`card_combos`, `.agent/plan-de-deck.md`) : la composition main → trash en est
  un cas, et cette task la publie comme deux chaînes, pas comme un cycle.
- **Un rejeu par copie** (« *play a copy* », tokens, Mirror Image) : une copie n'est pas la carte ; rien ici.
- **Les unités dans la trash** (⚖️ n°3 A), **Neeko** (221), **les trois tasks du plan 34** (230-232), qui passent avant.

## Mesures

<a id="releve-dentree-233"></a>
### T0 — le relevé d'entrée, lu dans l'INDEX (main `47340691`, 2026-10-15)

Publié **avant** d'écrire une ligne de `src/`. Index **1.0** reconstruit au lancement (`riftbound:ast:generate` puis
`riftbound:index:build` : 1 409 cartes, 71 clefs `provides`, 54 `requires`) ; `make effects-coverage` : **269 jouables
/ 1 139 sans effet / 1 refusée** (4 déclencheurs inertes, 2 instructions inertes) — la couverture ne doit pas bouger,
aucun `Game/` n'est touché. Les chiffres viennent de l'index (`provides` / `requires`, par clef) ; les artefacts ne sont
lus que pour la FORME d'un nœud, jamais pour compter ce que l'index compte.

| Mesure (index 1.0) | Compte | Par Set |
|---|---|---|
| `fills:return:self` — les fournisseurs de la route main | **17 impressions / 14 noms** | OGN 3, RAD 6, SFD 2, UNL 5, VEN 1 |
| `fills:return:either` (⚖️ n°2) | **29** | OGN 10, OGS 1, RAD 3, SFD 7, UNL 5, VEN 3 |
| `fills:return:opponent` | 4 | RAD 1, SFD 1, UNL 1, VEN 1 |
| `fills:recycle:self` = `event:recycle` fournisseurs | **55** ; `event:recycle` demandé par **5** | OGN 19, RAD 9, SFD 17, UNL 7, VEN 3 |
| `zone:self:main_deck` | 55 fournisseurs / **212** demandeurs | — |
| `event:card_played` | 69 fournisseurs / **260** demandeurs | — |
| `event:left_board` | **0 fournisseur** / 1 demandeur (Treasure Trove) | — |
| `event:returned` | 48 fournisseurs / 1 demandeur | — |
| chemins vers la trash (⚖️ n°3 C) : `fills:discard:self` / `fills:kill:self` / `fills:kill:either` / `fills:burn:self` | **52 / 25 / 53 / 11** | burn : VEN 9, RAD 1, SFD 1 |

Les 14 noms de `fills:return:self` : Beast Below, Bloodharbor Ripper, Ekko Ingenious, Grim Apothecary, Hallowed Tomb,
Legion Quartermaster, Mesmerize, Pack of Wonders, Parallel Convergence, Retreat, Skystrike Squadron, Spirit of the Forge,
Star-Crossed, Transpositionist.

**La forme des nœuds** (parcours des artefacts, pour savoir QUOI lire — jamais pour compter à la place de l'index) :

| Forme | Impressions | Par Set |
|---|---|---|
| `return` → main, contrôleur `friendly`, en effet | 10 | OGN 2, RAD 1, SFD 1, UNL 5, VEN 1 |
| `return` contrôleur `friendly` payé en **coût** (`costChoices[].kind: return`, sans `toZone` : « *to its owner's hand* » est implicite) | 6 | RAD 5, SFD 1 |
| `return` → main, sans contrôleur (`either`) | 20 | OGN 6, RAD 3, SFD 5, UNL 4, VEN 2 |
| `return` → main, `enemy` | 4 | — |
| `return` depuis la trash → main | **9** | OGN 4, OGS 1, SFD 2, UNL 1, VEN 1 |
| `return` depuis la trash → `champion_zone` (Hallowed Tomb) | 1 | OGN 1 |
| `play` depuis la trash | **19** | OGN 6, RAD 3, SFD 5, UNL 4, VEN 1 |
| `recycle` (nœuds, toutes cibles) | 55 | dont **2 sur SOI** : Ekko Recurrent (coût de son Deathknell), Elnuk Herd (effet) |
| écouteurs `card_played` sujet `self` (Rules Text) | **198 cartes** | OGN 46, OGS 2, RAD 41, SFD 38, UNL 40, VEN 31 |
| déclencheurs à `alternatives` | **32 impressions** | OGN 4, RAD 9, SFD 6, UNL 3, VEN 10 |

**Ce que les `alternatives` font perdre à l'index 1.0** (événements portés par une alternative et absents de
`trigger.events`) : `card_played` 4 impressions (Teemo Strategist ×4 — **pas** Jayce ni Gentle Gemdragon, dont
l'alternative répète `card_played` et ne perd donc rien), `conquered` 9 (Sett, Illaoi, Pillaged Armory, Concert Poster),
`held` 7 (Clocktower Guardian, Illaoi, Ivern Nurturer, Ornn Blacksmith), `gains_attacker_designation` 4 (Kennen Keeper,
Mordekaiser Dominating), `ability_activated` 3 (Curator of the Sands), `unit_exhausted` 3 (Seraphine Not Alone),
`left_board` 1 (Runeblade Anvil).

**Runeblade Anvil (route deck, ⚖️ n°4)** : l'artefact se lit **sans grammaire nouvelle** — une `sequence` qui `banish`
la cible `target.zone: {main_deck, owner controller, position top}` (binding `banish_target_1`), puis un `modifier`
`grant_permission` `be_played` dont la référence est ce binding, durée `until_next_ending_phase`. Aucun `fromZone` : c'est
pourquoi un relevé « par `fromZone` » n'en voyait aucun. Son déclencheur : `card_played` sujet self, alternative
`left_board` sujet self ; son activée `kill` soi.

**Les decks qui portent les DEUX bouts de la route main** (un fournisseur `fills:return:self` de l'index ET une
unité/gear qui écoute sa propre entrée), lus sur les listes : **dix**, pas neuf — `ornn_poro_attack_force` (Legion
Quartermaster, un `return` payé en COÛT, 7 écouteurs) est celui qu'un parcours des seuls `action` ne voyait pas.

| Deck | Fournisseur(s) | Écouteurs d'entrée (noms) |
|---|---|---|
| `ziggs_full_control` | Pack of Wonders, Star-Crossed | 10 |
| `kennen_draft` | Star-Crossed | 8 |
| `ornn_poro_attack_force` | Legion Quartermaster | 7 |
| `kennen_miracle_yt` | Star-Crossed | 4 |
| `zed_lex_1` | Star-Crossed | 4 |
| `endless_jinx` | Star-Crossed | 3 |
| `lux_infinite_1` | Retreat | 3 |
| `lux_infinite_combo` | Retreat | 3 |
| `zed_look_at_the_moves` | Star-Crossed | 3 |
| `vex_spiderlings` | Star-Crossed | 1 |

**L'avant du dériveur**, conservé tel quel (`var/t233/candidates-before.txt`, `derive-before.txt`,
`interactions-before.txt`, non suivis) : `riftbound:playbook:derive` — **38 decks, 25 inchangés, 13 sans chaîne à
dériver, 0 refusé**, aucun diff sur les 25 playbooks suivis.

<a id="mesures-t1-233"></a>
### T1 — les deux pertes annexes, avant/après (index 1.0, aucune clef neuve)

**(a) `left_board` (383.2.c.3).** Trois lignes de `EffectEventMap.json` — `kill`, `banish`, `return` produisent AUSSI
`left_board`, chacune avec `origin: board` ; `EffectEventMap::producedBy()` (`#origine`) les retire quand l'origine
écrite du nœud (`fromZone`, sinon `target.zone`) est hors plateau, et l'index comme le plafond lisent cette méthode — une
seule réponse à « *qu'est-ce qui produit cet événement ?* ». **(b) les `alternatives`** : `TriggerListening`
(`#alternatives`), lu par l'index, `ChainYield` et `ChainLink` (chaque alternative avec SON sujet).

| Clef de l'index | Avant | Après |
|---|---|---|
| `provides event:left_board` | **0** | **148** |
| `requires event:left_board` | 1 | 2 (+ Runeblade Anvil) |
| `requires event:card_played` | 260 | 264 (+ Teemo Strategist ×4) |
| `requires event:conquered` | 84 | 93 |
| `requires event:held` | 67 | 74 |
| `requires event:gains_attacker_designation` | 67 | 71 |
| `requires event:unit_exhausted` | 9 | 12 |
| `requires event:ability_activated` | 1 | 4 |
| clefs `provides` / `requires` | 71 / 54 | 72 / 54 |

**Sur les 38 decks** (`playbook:derive --candidates`, puis `playbook:derive`) : **un plan bouge, et il ne change pas de
chaîne** — `teemo_turbo_tempo` garde `event:card_played`, Teemo Strategist (`ogn-121-298`) en devient écouteur par son
alternative : consommateurs 13 → 15 exemplaires, couples `indeterminate` 4 → 8, assemblage T0 **0,4729 → 0,6175**,
donc `contentFingerprint` neuf. Une candidate apparaît : `ziggs_full_control` / `event:left_board` **19/4, plafond ≤ 11,
« un seul bout »** (`degenerate`) — ses deux écouteurs, Runeblade Anvil et Treasure Trove, se tuent eux-mêmes (une
activée `kill` soi), donc ils FOURNISSENT aussi la clef, le groupe consommateur du KPI 6 se vide et le motif `degenerate`
part. La chaîne Pack of Wonders → Anvil / Trove existe pourtant ; c'est le motif de 2026-08-15 qui la refuse, et le ⚖️ n°5
ne le rouvre pas (il ne porte que sur le rejeu de SOI) — **écart nommé, pas corrigé**. Écartées : 131 → 132.

<a id="mesures-t2-233"></a>
### T2 à T3 bis — la famille `replay:`, index 1.1 (avant/après sur l'index et les 38 decks)

`riftbound:index:build` : **82 clefs `provides`, 64 `requires`** (72 / 54 après T1), `schemaVersion` **1.1**, et le
champ `selfReplays` (**29 cartes**). Les clefs de la famille, telles que l'index les porte :

| Clef | Fournisseurs | Demandeurs | Ce qui la porte |
|---|---|---|---|
| `replay:hand:self` | **16** (Pack of Wonders, Star-Crossed, Retreat, Ekko Ingenious, Legion Quartermaster… — les 17 `fills:return:self` moins Hallowed Tomb, qui rend depuis la TRASH vers la Champion Zone et passe sur la route trash) | 202 (unités / gears qui écoutent leur propre entrée) | déplaceur → carte rendue |
| `replay:hand:either` (⚖️ n°2 A) | 14 (Gust, Rebuke, Whirlwind…) | 202 | publié, jamais un plan (`either_side`) |
| `replay:trash:spell` | **271** (tout sort, 351.2) | **9** (Fizz, Kai'Sa Evolutionary, Annie Stubborn, Rumble Hotheaded…) | carte qui passe → rejoueur |
| `replay:trash:unit:{discard,kill,burn}` (⚖️ n°3 C) | 51 / 58 / 11 | 18 chacune (Remember the Fallen, Hallowed Tomb, Heedless Resurrection…) | chemin → rejoueur |
| `replay:trash:gear:{discard,kill,burn}` | 52 / 50 / 11 | 8 chacune (Aspiring Engineer, Remember the Fallen…) | chemin → rejoueur |
| `replay:deck` (⚖️ n°4 A) | **17** (Forge of the Future, Fizz, Runeblade Anvil, Vi Destructive, Garbage Grabber…) | 1 155 (toute carte jouable) | publié, jamais un plan (`no_assembly`) |

**Les rejeux DE SOI** (⚖️ n°5 C, `selfReplays`, 29 cartes) : 15 `[Flow]` (trash, coût), 6 `return` de soi vers la main
(Vayne Hunter, The Good Stuff…), 5 `play` de soi depuis la trash (Undying Legion, Forbidden Technique, Immortal
Phoenix…), 1 `return` de soi depuis la trash (Super Mega Death Rocket!), **2 `recycle` de soi** (Ekko Recurrent en coût,
Elnuk Herd en effet). Aucun ne fait une clef.

**Sur les 38 decks** (`playbook:derive`, contre les playbooks suivis après T1) : **28 plans écrits au lieu de 25,
10 decks sans chaîne au lieu de 13, 0 refusé** ; distribution des chaînes utilisables : 10 sans / 11 à une seule / 17 à
plusieurs (13 / 15 / 10 avant), 175 écartées (132 avant).

| Deck | Avant | Après | Cause |
|---|---|---|---|
| `ziggs_full_control` | **aucun playbook** | `replay:hand:self` (≤ 2, `practical`, T0 0,3634) | la route main : Pack of Wonders + Star-Crossed → 17 écouteurs d'entrée |
| `endless_riches_jinx` | aucun playbook | `replay:trash:spell` (≤ 1, T0 0,2274, égalité de plafond départagée sur 4) | Endless Riches rejoue un sort de sa trash |
| `ornn_fire_below_the_mountain` | aucun playbook | `replay:trash:gear:kill` (≤ 1, T0 0,0447) | Aspiring Engineer rend un gear de la trash, un `kill` du deck l'y met — la « cascade » du guide (`#derivation-contre-guide-ornn-plan`), vue par son bout le plus mince |
| `rumble_champion_deck` | `event:card_played` (≤ 1, T0 0,6668) | `replay:trash:spell` (≤ 1, T0 0,8923 *) | **un plan qui change de chaîne** : plafonds égaux, l'assemblage départage ; le rejoueur est Rumble Hotheaded, le Chosen Champion (rôle garanti, `*`) |
| 11 decks | même chaîne | même chaîne, `contestedBy` monte | `annie_proving_grounds` 1→3, `baron_do_mf_things` 1→3, `endless_jinx` 2→8, `jinx_champion_deck_origin` 2→3, `kennen_draft` 1→3, **`kennen_miracle_yt` 2→5**, `leblanc_tempo_primer` 2→3, `lux_infinite_combo` 2→3, `rumble_mecha_zero_battering_ram` 1→2, `zed_lex_1` 2→6, `zed_look_at_the_moves` 2→6 — la `contentFingerprint` suit, aucune chaîne ni aucun assemblage ne bouge |

**`kennen_miracle_yt` garde `event:move_completed`** (≤ 6) : son accord avec le guide (`limits.md#derivation-contre-guide-accord`)
tient, le rejeu y ajoute trois candidates éligibles (route main par Star-Crossed, route trash) au plafond ≤ 1 — pas un
second écart. **`lux_infinite_combo` garde `event:permanent_killed`** (≤ 4) et voit le reste de sa boucle : `replay:deck`
(Forge of the Future → 36 cartes dont Ekko, plafond ≤ 4, `plafond sans assemblage`) et le fait d'Ekko Recurrent
(`replay:deck`, `recycle` de soi en coût) — `limits.md#derivation-contre-guide-lux-combo`.

`app:deck:baseline` **immobile** : régénérée avec le code de main (`47340691`) puis avec celui de la branche, les deux
fichiers sont identiques hors `generatedAt` (les chaînes n'y sont pas). Le fichier suivi n'est pas réécrit : il date de
37 decks (`ziggs_full_control` a été importé après lui), un écart antérieur à cette task — nommé, pas corrigé ici.

<a id="mesures-t4-233"></a>
### T4 — deux confrontations, et la remesure CPU contre CPU

Les deux confrontations sont écrites dans `limits.md` : [`#derivation-contre-guide-ziggs`](../../src/Plugin/Riftbound/document/deck-analyse/limits.md#derivation-contre-guide-ziggs)
(un **accord** sur la pièce centrale — Pack of Wonders —, les bombes, le Ready du Temple et la boucle d'Anvil nommés
comme non vus) et [`#derivation-contre-guide-lux-combo`](../../src/Plugin/Riftbound/document/deck-analyse/limits.md#derivation-contre-guide-lux-combo)
(la boucle vue entière, le plan inchangé) ; `#boucles-de-ressources` dit au présent qu'Ekko est exécuté plus souvent,
par la route deck.

`riftbound:game:measure`, graines 1..30 **une par une**, base jetable `black_wall_tcg_measure` (supprimée après),
`APP_DEBUG=0`, `php -d memory_limit=4G` ; « avant » = main `47340691` (index 1.0), « après » = la branche (index 1.1) :

| Paire | Issue avant | Issue après | Pas avant → après | `decided_by` du mulligan (siège 0) |
|---|---|---|---|---|
| Ziggs Full Control / Zed Champion Deck | 0-30, 0 sans gagnant | **0-30**, 0 sans gagnant | 22 886 → 23 081 (cartes jouées 1 286 → 1 286) | `unplayable_first_turn` ×30 → `keeps_for:chain_distance:replay:hand:self:d0` ×30 |
| Lux Infinite Combo / Garen Proving Grounds | 0-30, 0 sans gagnant | **0-30**, 0 sans gagnant | 22 976 → 22 976, **identique graine par graine** | `keeps_for:chain_distance:event:permanent_killed:d0` ×30, inchangé |

Ziggs : `return` résolus 239 → 274, `play` 18 → 28, `banish:deck_top:playable` 93 → 87, `discard` 70 → 85 — le plan est
suivi au mulligan, la boucle du guide n'est pas jouée et l'issue ne bouge pas : un écart de **politique**
(`Game/Decision/`, ADR 0065), consigné dans `limits.md#derivation-contre-guide-ziggs-cpu`, hors périmètre. Lux/Garen : la
référence de la task-171 (0-30 / 22 127) n'est plus celle de main, qui rend 22 976 pas avant la 233 — un écart antérieur,
nommé et non instruit ici.

<a id="ecarts-233"></a>
### Ce qui est livré, et les écarts au cadrage nommés

- **T0 a trouvé DIX decks, pas neuf** : `ornn_poro_attack_force` porte Legion Quartermaster, un `return` payé en coût,
  que le parcours du cadrage ne voyait pas (le fait fondateur de la 234). Les chiffres du cadrage ont été refaits
  depuis l'index : `fills:return:either` vaut 29 et non 31, les `return` trash → main 9 (+ Hallowed Tomb vers la
  Champion Zone), et les `alternatives` ne font perdre `card_played` qu'à Teemo Strategist (Jayce et Gentle Gemdragon
  répètent `card_played` dans leur alternative).
- **Hallowed Tomb change de route** : `fills:return:self` le comptait dans la route main ; il rend depuis la TRASH vers
  la Champion Zone, donc il est un rejoueur de la route trash (`replay:trash:unit:*`).
- **Runeblade Anvil est sur la route deck** (⚖️ n°4 A) sans grammaire nouvelle : la `sequence` `banish` du dessus du
  Main Deck + `grant_permission be_played` sur son binding. C'est le seul fournisseur de la route deck qui ne recycle
  pas : la carte qu'il rend jouable n'a jamais été jouée — « *on ne sait pas quelle carte* », le mot du ⚖️.
- **La route deck a pour demandeur TOUTE carte jouable** (1 155 impressions) : un `recycle` « *cards from trashes* »
  peut ramener n'importe laquelle, et le ⚖️ n°4 A la publie sans assemblage — `no_assembly`, exclue du KPI 6.
- **Le rendement est `null` sur la route trash d'un permanent et sur la route deck** : la carte rejouée n'y est pas
  nommée, donc son effet ne se chiffre pas. Sur la route main et la route trash d'un sort, il suit la doctrine de
  l'étape 12 — chaque écouteur (ou chaque sort) à la hauteur du plafond, sommé unité par unité, un plafond et non une
  promesse.
- **`event:left_board` sur Ziggs reste `degenerate`** : Pack of Wonders → Runeblade Anvil / Treasure Trove existe, mais
  les deux écouteurs se tuent eux-mêmes (activée `kill` soi), donc fournissent aussi la clef ; le motif de 2026-08-15 la
  refuse, et le ⚖️ n°5 ne porte que sur le rejeu de soi.
- **Le texte de provenance des plans `trigger_enabling` n'est pas réécrit** (il dit encore « bornées à la nature
  trigger_enabling ») : le réécrire changerait la version de plans dont rien n'a bougé. Un plan de rejeu porte son
  propre texte (`RiftboundPlaybookDeriver#rejeu`).
- **Onze plans changent de version sans changer de chaîne** : `contestedBy` compte les candidates éligibles, et le
  rejeu en ajoute.
- **`ChainCandidate::isATriggerChain()` garde son nom et le motif `not_a_trigger_chain` le sien** : les renommer
  déplaçait l'API et l'écran ; le docblock dit qu'ils signifient « ni déclenchement, ni rejeu ».
- **Deux motifs neufs** servis par l'API (`either_side`, `no_assembly`) : l'écran (`public/js/chain-reading.js`) ne
  les traduit pas encore et affiche le code brut — **zéro JS dans cette task**, c'est une remontée design.
- **Le lien et le rendement du rejeu lisent les artefacts à la demande** (`ReplayChain#lecture-paresseuse`) et gardent
  les gestes de chaque carte lue : la route deck a tout le deck pour demandeur, et lire ses artefacts pour un lien qui
  ne regarde que les types était du travail perdu.
- **`PlaysEverythingTest::test_a_copy_pays_a_main_phase_play_the_way_the_seat_does` relève sa limite de 1 Go à
  1,5 Go**, mesuré : Teemo Strategist devenu écouteur (T1) change le mulligan de `Teemo Turbo Tempo`, la graine 14 joue
  une autre partie (827 → 858 Mo pour ce test seul), et `make test` complet, qui culminait à 961 Mo sur main, franchissait
  le 1 Go au test suivant ; avec la levée, il passe (4 612 tests, pointe 1,01 Go). Même forme que la levée de la task-182 dans le même test.
- **`app:deck:baseline` immobile, mais le fichier suivi est en retard d'un deck** (37 listes, `ziggs_full_control`
  importé après lui) : antérieur à la task, nommé, non réécrit.

## Journal des .agent

- `src/Plugin/Riftbound/.agent/plan-de-deck.md` — la ligne « *Recursion ≈ les clefs `zone:self:trash`* » remplacée au
  présent par la nature `replay` et un lien vers l'ADR 0156 (une phrase).
- `docs/PROJECT_GUIDELINES.md` §5.2 — la sixième ligne de la table, `Replay`, ancrée sur 124 et 359.3.d.
- `src/Plugin/Riftbound/document/deck-analyse/roadmap.md` — `#etape-15`.
- `src/Plugin/Riftbound/document/deck-analyse/limits.md` — `#derivation-contre-guide-ziggs` (`-plan`, `-issue`,
  `-cpu`), `#derivation-contre-guide-lux-combo`, et une phrase de `#boucles-de-ressources` réécrite au présent.
- `docs/adr/0156-le-rejeu-d-une-carte-une-trajectoire-d-entite.md`, et les index régénérés (`make adr-index`,
  `make measures-index`, `make rules-index GAME=riftbound`).
- `src/Plugin/Riftbound/.agent/database.md` **inchangé** : l'API `/api/decks/{id}/chains` ne gagne aucun champ (deux
  valeurs de `unplannableReason` et la nature `replay`, que le vocabulaire déjà servi transporte) ; les rejeux de soi ne
  sont servis que par `riftbound:deck:interactions`.

<a id="gardes-233"></a>
**Les gardes, rejoués sur la branche** : `make test` **4 612 tests verts** (3 notices PHPUnit, les mêmes que main —
4 597 tests, pointe 961 Mo ; branche 1,01 Go), `make stan` propre, `make cs-check` 0 fichier, `make test-suites-check`
4 612, `make deck-remeasure` **429 valeurs, 0 écart**, `make kpi-coverage` vert, 89 mécaniques écartées (la
branche seule : aucun payload de KPI ne lit l'index, non remesuré sur main), `make effects-coverage` **269 / 1 139 / 1** (inchangé), `make js-test` vert, `app:deck:baseline`
immobile (ci-dessus).
