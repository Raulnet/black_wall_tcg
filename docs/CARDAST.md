# CardAst — le pipeline, et comment lui demander son état

> Point d'entrée du travail sur le pipeline CardAst. Remplace `CLAUDE_CODE_HANDOFF.md` comme
> document de référence : celui-ci reste consultable en **annexe historique**, pour le
> « pourquoi » de tel ou tel correctif, mais il ne décrit plus l'état courant.
>
> Lire aussi `docs/PROJECT_GUIDELINES.md` (déterminisme, vocabulaires fermés, changements
> ancrés dans les règles) et `src/Plugin/Riftbound/CLAUDE.md` (comment chercher une règle).

## Pourquoi ce document remplace le précédent

Le handoff **portait** l'état : « 868/952 résolues (91,2 %) », puis 92,1 %, puis 92,5 %… un
compteur recopié à la main à chaque session, et la prochaine carte à traiter listée à la
suite. Ça a marché tant que la métrique bougeait et qu'aucun outil ne la produisait.

Ce n'est plus vrai deux fois :

- **le corpus est à 100 % résolu** sur son Rules Text, donc le compteur qu'il suivait ne bouge
  plus jamais (l'Effect Text, entré le 2026-08-17, a son propre reste — voir l'amendement du
  [§1](#mesurer)) ;
- **trois commandes produisent l'état à la demande**, plus une par run. Un état recopié dans
  un fichier ne peut qu'être faux : celui du handoff annonçait encore 91,2 %.

Un document ne doit donc plus **contenir** l'état, mais dire **comment le demander**.

<a id="mesurer"></a>
## 1. Mesurer

```bash
make ast-generate      # régénère les 1 180 artefacts + le journal de run
make ast-report        # les trois rapports d'affilée (LIMIT=10 par défaut)
make ast-gaps          # le rapport complet dans var/cardast-gaps.md
```

Les trois commandes, et **ce que chacune peut voir** — c'est la seule chose à retenir :

| Commande | Lit | Répond à |
|---|---|---|
| `app:riftbound:cards:report-unresolved` | le tableau `diagnostics` | « un nœud n'a pas pu être construit » |
| `app:riftbound:cards:report-unparsed` | `_unparsedContext` | « un nœud a été construit **en jetant du texte** » |
| `app:riftbound:cards:report-gaps` | le **journal de run** + un scan | « le reste » : carte abandonnée et pourquoi, id dupliqué, anaphore non résolue, clause consommée **exprès** sans être représentée |

Surface d'options commune : `--dir`, `--limit`, `--format`, `--output`, `--fail-on-find`.
`report-unparsed` ajoute `--effect=<id>`, `report-gaps` ajoute `--category=<CAT>`.

<a id="le-quatrieme-rapport"></a>
### Un QUATRIÈME rapport, qui ne regarde pas l'artefact mais ce que le moteur en fait

```bash
make effects-coverage       # ce que le moteur sait jouer, par CARTE
make mechanics-backlog      # ce qu'il ne sait pas faire, par CAPACITÉ (GAME=riftbound)
```

Les trois rapports ci-dessus regardent ce que la grammaire perd en **entrant** dans l'artefact.
Ces deux-là regardent ce que le moteur perd en **sortant** : un artefact peut représenter une
carte parfaitement et le moteur ne rien savoir en faire.

| Commande | Grain | Répond à |
|---|---|---|
| `riftbound:effects:coverage` | la **CARTE** — le premier refus | « combien de cartes ce moteur joue-t-il, et pourquoi refuse-t-il les autres » |
| `app:mechanics:backlog` | la **CAPACITÉ** — un verdict par capacité | « si j'écris X, combien de cartes deviennent jouables, et lesquelles » |

**Les deux comptent le même corpus par le même service** (`RiftboundEffectsCoverageMeasure`), donc
la colonne « première » du backlog est comparable ligne à ligne avec la couverture.

**Ce que le backlog ne peut PAS voir, et il le dit à chaque passage** : sa colonne `soleObstacle`
est un **plafond**. Un compilateur s'arrête au premier refus de chaque capacité, donc « toutes les
capacités refusées de cette carte le sont sur X » n'exclut pas qu'une seconde forme attende
derrière la première. Il **ordonne des chantiers, il ne promet aucun compte** — la stance de
`{jeu}:mulligan:oracle`. Ce qui donnerait la réponse exacte est un compilateur qui continuerait
après un refus, écarté d'avance (⚖️ n°1 de la task-77) : il faudrait inventer un nœud vide à la
place de celui qu'on vient de dire ne pas savoir lire.

Il n'est pas non plus un rapport de **grammaire** : un `unrecorded` que `report-gaps` tarife y
apparaît comme un refus du moteur, pas comme une perte d'information. Les deux couches se lisent
ensemble et l'une ne remplace jamais l'autre.

Ses deux sorties vivent dans `var/` et se régénèrent, comme `var/cardast-gaps.md` :
`var/mechanics-backlog-{slug}.md` porte les cartes de chaque ligne,
`var/mechanics-backlog-{slug}-run.json` ne porte que des comptes.

### La métrique à suivre a changé de nature

**`report-unresolved` renvoie zéro et le restera.** C'est un bon résultat, et ça le rend
aveugle : il ne peut plus ni détecter une régression ni créditer un correctif. **Ce n'est plus
un signal de correction**, seulement un garde-fou qui doit rester silencieux.

> **Amendé le 2026-08-17 (task-20) : « zéro » vaut désormais du RULES TEXT, et il faut lire la
> colonne `section` avant de compter.** L'artefact porte deux listes de capacités depuis le
> schéma 2.151 — `abilities` pour `rules.text`, `effectTextAbilities` pour l'Effect Text
> (règle 136), dont les capacités appartiennent à la carte **porteuse** (136.2.c) et sont
> inactives autrement (136.2.b). Les 31 Effect Texts du corpus sont entrés d'un coup et **6
> diagnostics sur 5 cartes** y restent, tous en `section: effect_text`.
>
> Le garde-fou n'a donc pas changé de nature, il a gagné un axe : **une ligne `rules_text` est
> une régression**, une ligne `effect_text` est un texte que la grammaire ne fonde pas encore —
> nommé, listé, en attente d'une décision, jamais une devinette. Un compteur global qui
> mélangerait les deux dirait l'inverse de ce que ce rapport existe pour dire.
>
> Deux conséquences pratiques pour qui touche à la grammaire :
>
> - **un lecteur d'artefact qui nomme `abilities` ne voit que la moitié d'une carte.** Ceux qui
>   descendent depuis la racine (`InteractionIndexBuilder`, `ChainLink`) ont vu la nouvelle
>   section sans qu'on la leur donne ; ceux qui nomment la liste (`ChainCeiling`, `ChainYield`)
>   ont dû être repris. Le moteur de partie, lui, nomme `abilities` **exprès** — la 136.2.b la
>   rend inactive hors attachement — et un test l'y tient ;
> - **canonisez les identifiants de binding avant de comparer deux passages de corpus.**
>   `binding_N` vient d'un compteur global au run (`PlayCostAbilityParser` le documente), donc
>   parser un nœud de plus renumérote toutes les cartes suivantes : 249 artefacts ne différaient
>   que par ça le jour de la 2.151, et les 31 vrais changements s'y seraient noyés.

Le taux qui bouge est celui de `report-unparsed` : **résoudre un nœud n'est pas le
comprendre**. Un parseur peut reconnaître `deal_damage`, émettre un nœud parfaitement valide,
et jeter la proposition qui disait *quelle* unité.

La colonne **WORDS** du rapport est le discriminant, et il faut la lire avant de se lancer :
un ratio mots/nœuds proche de 1 est du bruit de tokenisation (`gain_point` laisse traîner le
mot « point », le montant étant déjà parsé) ; au-delà de 3, c'est une clause perdue.

**Le ratio ne dit pas la difficulté.** `recycle` sortait à 2,3 mots/nœud — parfaitement
uniforme, 18 nœuds sur 22 valant exactement `the rest` — et c'était de l'anaphore, pas un
trailer. Uniforme ≠ simple.

### Le journal de run

`riftbound:ast:generate` écrit `var/cardast-run.json` **à chaque passage**, pas derrière une
option : un journal qu'on doit penser à activer est un journal qu'on n'a pas le jour où il
aurait servi. `--journal=""` le désactive ; une écriture qui échoue est signalée, jamais
fatale.

Il porte ce que **seule la boucle de génération a vu** : cartes abandonnées **avec la
raison**, ids vus deux fois, textes blanchis (`[NO TEXT]`), et les **rejets volontaires** des
parseurs. `report-gaps` le lit au lieu de re-déduire ; sans lui il tourne en mode dégradé et
le dit en tête.

<a id="les-jetons-du-reglement"></a>
### Les jetons que le règlement écrit — compilés à côté du corpus

Un jeton dont la règle 187 écrit des CAPACITÉS (le `Bomb` de la 187.12 : `[Deploy]` et un `[Deathknell]`) n'a aucune
carte au corpus : sa citation vit dans `Resources/Knowledge/RuleTokens.json`, et `riftbound:ast:generate` la compile
**après** la boucle du corpus (le compteur de liaisons n'est jamais tiré avant une carte) dans
`CardAst/rule-tokens/{identité synthétique}.json`. Le sous-répertoire est hors de tout balayage `CardAst/*.json` : un
jeton ne compte dans aucun rapport ([task-222](tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#ecarts-222)).

<a id="les-textes-corriges"></a>
### Une coquille de la source se corrige au normaliseur, jamais dans la grammaire

Un mot sans aucun sens collé au texte (`Rousing Display`, rad-127-167 : « *… instead.disa* ») n'a pas de forme qu'une
grammaire puisse tolérer — à l'inverse d'une ponctuation réelle comme le « ). » de la task-223. Il se corrige dans
`RiftboundCardNormalizer::TEXT_CORRECTIONS`, clefé par l'id ET par la faute (`#les-textes-corriges`, le modèle de
`#les-noms-corriges`) : le jour où la source se corrige, l'entrée ne s'applique plus, et un test dit qu'elle est encore
nécessaire. Le diff de corpus d'une telle correction ne bouge que pour la carte nommée
([task-224](tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md#ecarts-224)).

<a id="lobjet-dun-mot-clef"></a>
### Un mot-clef qui porte un objet — `KeywordAbilityNode.object` (2.188)

`[Show Off] [Object]` (832.1.b) reste un nœud `keyword` (832.1 : un mot-clef Passif, 832.3 : une caractéristique) et
gagne `object`, l'« *[Object]* » lu comme l'objet de « *reveal [Object]* » — ses types et sa borne de coût comme ceux de
toute carte révélée ; les zones où on le cherche sont fixées par la règle, jamais écrites. Sa condition liée est le
`NamedConditionId` `showed_off`, et « *that unit's Might* » / « *its Power cost* » sous elle sont relus au rôle
`shown_off` par une passe finale d'`AstAssembler` (`#lobjet-montre`) : les passes d'antécédent ordinaires ne connaissent
pas la condition qui introduit l'objet.

<a id="un-mode-garde-et-un-groupe"></a>
### Un mode gardé, un sujet de groupe et la case de la source (2.189)

Trois lectures, une version ([task-227](tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227)) :
`ChoiceEffectNode.modeConditions` porte, une entrée par mode, la condition sous laquelle CE mode peut être choisi (355.3,
« *… if there are no open battlefields* »), `null` pour un mode libre ; « *one or more X* » écrit `at_least 1` au lieu
d'un `a` qui disait un seul objet, et sous un déclencheur de groupe « *one of them* » est un `fromAmong` vers
`trigger_subject` (`AstAssembler` `#un-des-objets-du-fait`) ; « *you [or an ally] control this battlefield* » est le
`NamedConditionId` `controls_my_battlefield`, dont l'`of` nomme le JOUEUR — la case est celle de la source, jamais une
existence de la source (`InEffectConditionParser` `#le-battlefield-de-la-source`).

<a id="des-sources-et-des-comptes"></a>
### Une source de Bonus Damage, une carte bannie, un compte et un type deviné (2.190)

Quatre lectures, une version ([task-228](tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#ecarts-228)) :
`bonus_damage_modifier` gagne `sources: abilities` et `sourceFilter` — le type et le camp de l'objet dont la capacité
résout (« *Abilities of friendly gear* ») ; « *the banished card* » est une cible `the` à `is_banished_with_me`, sans type ;
« *At end of turn, X* » en tête d'une phrase de séquence est un `delayed_ability` sur `ending_step_started`, et « *play
that many Bomb tokens* » un `repeat` compté sur la liaison du pas précédent, le type du jeton lu dans `RuleTokens.json`
(`ActionEffectParser::$ruleTokenTypes`) ; `name_tag` gagne `names: card_type` et `source` (le joueur qui devine), et le
filtre `hasNamedType` dit « *if it has that type* » — dont le « *it* » est la carte révélée juste avant quand le seul
`choose` de la phrase désigne un joueur (`SequenceEffectParser::revealsOneTopCard()`).

<a id="deux-couts-hors-chain"></a>
### Un Replacement à fréquence et à coût de Kill, un coût appliqué à plusieurs ressources (2.191)

Deux lectures, une version ([task-229](tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md#ecarts-229)) :
« *[Once each turn,] if <sujet> would die, you may <coût> to <corps> instead* » est un `would_instead` dont le coût est
lu par `CostClauseParser` (« *kill a friendly unit* » : un `kill`) et le corps une liste « *<verbe> me|it* »
(`ReplacementAbilityParser::tryParseWouldDieOptionalCostInstead()`), et « *Once each turn* » s'écrit
`WouldInsteadEffectNode.useRestriction` (optionnel, émis quand le texte l'imprime) ; `AppliedCostNode.costs` est une LISTE
à la place de `cost` — une entrée par symbole —, et « *must pay <symboles> to move one or more units to this battlefield* »
écrit `perUnitBeyondFirst: false` et `simultaneous: false` (`StaticAbilityParser::tryParseAppliedMoveCost()`).

<a id="un-fait-note-avant-lentree"></a>
### Une origine d'entrée, et l'objet d'un coût nommé par une autre capacité (2.192)

Deux lectures, une version ([task-230](tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#ecarts-230)) :
« *<units> you PLAY to battlefields you control enter ready* » est un `replacement` sur `entered_board` dont le sujet porte
`location: controlled_battlefield` et la restriction neuve `entry_origin: played` (420), la population devenant `friendly`
(`ReplacementAbilityParser::tryParsePlayedToControlledBattlefieldsEnter()`) ; « *equal to the Energy cost of the gear you
RETURNED* » est un `stat_ref` dont l'`of` vise le `cost_binding` du coût additionnel de même verbe — un marqueur
`TargetPhraseParser::PAID_COST_PREFIX` posé par `ModifierGrantParser::matchTheCostOf()` et résolu une fois toutes les
capacités construites (`AstAssembler::paidCostReferences()`, `#lobjet-du-cout-paye`). Le diff de corpus ne bouge que les
trois artefacts visés.

<a id="trois-grammaires-sur-des-mecaniques-pretes"></a>
### Une disjonction de filtres, deux plafonds distributifs, et le « *must* » d'un joueur choisi (2.193)

Trois lectures, une version ([task-231](tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#ecarts-231)) :
`SelectorFilterNode.anyOfFilters` porte aussi une disjonction de FILTRES — une classification par alternative, avec au plus
une borne de Might constante ou `is_at_battlefield`, le filtre englobant listant l'union des types : « *a unit with 3 [M]
or less OR A GEAR* » (`Burn Away`) et « *a unit at a battlefield or a gear* » (`Fading Memories`, qui cesse de jeter sa
Location, `TargetPhraseParser` `#une-alternative-de-filtres`) ; « *, EACH WITH Energy cost no more than [3] AND POWER COST
no more than [A]* » sur un `play` (`ActionEffectParser` `#chacune-avec`) ; « *They MUST <verbe>* » après un joueur choisi est
le nœud de « *They <verbe>* » (`SequenceEffectParser` `#ils-doivent`). Le diff de corpus ne bouge que les quatre artefacts
visés.

<a id="un-acte-et-un-channel-remplace"></a>
### Un acte d'épuisement et un Channel remplacé (2.194)

Deux lectures, une version ([task-232](tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232)) :
« *when YOU EXHAUST three or more friendly units AT THE SAME TIME* » est le verbe actif `exhaust` → `unit_exhausted`
(`TriggerVerbMap`, le pendant de « *become exhausted* ») et la restriction `act` de la pioche élargie à l'épuisement — son
seuil, un mot-nombre compris, et « *at the same time* » consommés par `TriggerClauseParser::exhaustAct()` (144.3.c,
370.1.a.2), le sujet portant `at_least N` comme « *one or more* » (2.189) ; « *If you would channel runes, channel THAT MANY
runes plus 1 exhausted rune instead* » est un `replacement` sur `channel` du contrôleur dont le remplacement est la
séquence des deux `channel` dans l'ordre imprimé — `replaced_amount` (la nouvelle `ReplacedAmountValueNode`, « *that
many* », 370.1.b) puis 1 rune `enterExhausted` (`ReplacementAbilityParser` `#channeler-plus`). Le diff de corpus ne bouge
que les trois artefacts visés.

<a id="les-gardes-dentree"></a>
### Les DEUX gardes d'entrée du vocabulaire — un set qui arrive, et rien qui l'annonce

```bash
make keywords-discover      # les `[Termes]` que le corpus imprime, et ceux qu'aucun dictionnaire ne connaît
make keywords-long-forms    # les cartes qui écrivent la DÉFINITION d'un mot-clef sans porter le mot-clef
```

Les cinq rapports ci-dessus regardent ce qu'un **corpus donné** produit. Ces deux-là regardent
ce qu'un corpus **qui grandit** apporte, et ils posent la même question par ses deux bouts :

| Commande | Ce qu'un set apporte sans l'annoncer |
|---|---|
| `riftbound:keywords:discover` | un mot-clef **neuf**, qu'aucun dictionnaire ne déclare |
| `riftbound:keywords:long-forms` | un mot-clef qui **rebaptise** une forme longue déjà imprimée |

Le second est né du fait suivant, mesuré : trois sets ont précédé le mot-clef que le quatrième a
introduit, et leurs cartes écrivaient en toutes lettres ce que le rappel du mot-clef dit entre
parenthèses. La grammaire les lisait comme deux choses différentes.

**ET DEUX PHRASES QUI DISENT LA MÊME CHOSE SONT UN SEUL NŒUD** (schéma 2.161,
[ADR 0062](adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md)) : `Lux,
Crownguard` est imprimée « *Use only to play spells* » (`ogs-014-024`) **et** « *Spend this Energy
only to play spells* » (`ven-sp6-006`) pour un même sens, donc la seconde est normalisée vers la
première — `SpendRestrictionNormalizer`, sur le NŒUD et non sur le texte. C'est l'ADR 0047 appliqué à
une paire de **phrases** plutôt qu'à un mot-clef et son rappel, avec la même garde : ce que le
vocabulaire fermé ne sait pas dire n'est **pas** normalisé et garde son refus. Mesuré : **6 artefacts
sur 1 180**, `make ast-report` identique avant/après.

**UNE FORME LONGUE EST LE MOT-CLEF, et la grammaire la normalise**
([ADR 0047](adr/0047-la-definition-lemporte-sur-la-forme.md), décision Raulnet) : la 441.1 définit
le Burn par l'**acte**, la 441.2 par la **forme**, et la définition l'emporte. Trois points à ne
pas reperdre en touchant à `Ast/Segmentation/LongFormNormalizer` :

- **on réécrit le TEXTE, on ne fabrique aucun nœud.** La normalisation rend à la grammaire une
  ligne qu'elle lisait déjà, donc `Minefield` produit l'effet de `Kennen, Storm of Shuriken` au
  byte près sans qu'un seul parseur soit touché. Un second chemin qui composerait « le même »
  nœud à la main serait deux vérités à tenir d'accord ;
- **elle porte sur la ligne SANS son rappel** (135.2.d.3) : une carte qui imprime le mot-clef
  *et* son rappel verrait sinon son propre rappel réécrit en un second mot-clef ;
- **elle se TRACE** — `AbilityNode.normalizedFrom: "long_form"` (schéma 2.157). Le nœud étant
  celui du mot-clef au byte près, ce champ est la **seule** chose qui distingue une carte
  normalisée d'une carte qui imprime le crochet, et sans lui « un chantier ne se suit pas au
  grep ».

**LES DEUX PEUVENT DIVERGER, et c'est le seul risque du dispositif** : le relevé **cherche**
depuis les rappels imprimés au corpus, le normaliseur **déclare** trois motifs. Une quatrième
formulation dans un set futur serait trouvée par l'un et manquée par l'autre — l'artefact
resterait faux sans qu'aucun des trois rapports ne le voie, exactement le piège du § 2.
`LongFormNormalizationTest` exige donc que les deux nomment les mêmes cartes, **dans les deux
sens**.

**La portée du relevé est bornée et il le dit** : il ne voit que les mécaniques dont le corpus
imprime un rappel, et publie à côté les **27** actions nommées des 408-447 que le corpus n'écrit
jamais entre crochets. Un « 0 » sur l'une d'elles dit « personne ne l'a cherchée », jamais
« elle n'a pas de forme longue ».

<a id="discipline"></a>
## 2. La discipline, et pourquoi chaque point y est

Rien ici n'est théorique : chaque règle a été payée au moins une fois.

- **Ne jamais deviner comment un mot se canonicalise — le vérifier au tokenizer.** Trois fois
  de suite une comparaison écrite contre l'orthographe de surface n'a matché *aucune* carte :
  `exhausted` se canonicalise en `exhaust`, `enemy` en `opponent` (un token Player, pas un
  mot), `friendly` en `you`, et « at battlefields » au pluriel lexe en Object là où le
  singulier donne une Zone. Un petit script qui instancie `Lexer` + `LexiconIndex` +
  `SymbolIndex` coûte deux minutes.
- **Toujours partir du texte réel du corpus**, jamais d'une paraphrase retapée.
- **Toujours exécuter la vraie commande** ; ne jamais prédire le comportement d'un parseur en
  le relisant.
- **Zéro diagnostic ne veut pas dire correct.** Un chemin générique produit un résultat
  structurellement valide et sémantiquement faux. Inspecter le JSON produit.
- **Mesurer le diff sur tout le corpus**, avant/après, jamais sur la seule carte visée. Les
  artefacts sont gitignorés : prendre la ligne de base en **copiant le dossier** avant de
  régénérer, il n'y a pas de `git diff` de secours.
- **Un gros diff pour zéro gain est un signal d'erreur en soi.** Une passe a un jour touché
  229 fichiers sans faire bouger le compteur : la branche testait une variable assignée plus
  bas dans la méthode et ne se déclenchait jamais. Deux bugs de ce type (`$count`,
  `$namedConditions`) ont été trouvés ainsi, aucun par relecture.
- **Un lot qui répare un effet et en dégrade un autre**, ça arrive : `spend_buff` est passé de
  6 à 7 pendant que `move` s'améliorait, parce qu'un mot d'`ADJECTIVE_CONDITIONS` est aussi un
  nom. Seule la comparaison par effet le montre.
- **Consommer sans représenter est parfois pire que laisser dans `_unparsedContext`.** Si rien
  ne suit la clause, la consommer ne débloque rien et transforme une perte **visible** en
  perte invisible. Le faire uniquement avec une vraie représentation, ou l'enregistrer dans
  `AstDiscardJournal`.
- **Un trailer ne se prend pas parce qu'il est en fin de phrase.** Le remplissage de
  `ActionEffectNode.duration` sur n'importe quel « this turn » final se déclenchait sur 9
  cartes de plus et se trompait sur les 9 : la locution portait une *condition* (« if an
  opponent has played another spell **this turn** »), un *délai* (« ready 2 runes **at the end
  of** this turn ») ou une clause voisine non représentée (« …and give me +2 [M] **this turn** »).
  Restreint aux clauses entièrement consommées par ailleurs, le gain au compteur est identique
  et 14 affirmations fausses disparaissent. **Si le nœud ne porte pas la proposition, il ne
  doit pas porter son trailer non plus.**
- **Un mot dont l'orthographe ressemble à un verbe en est souvent un pour le lexique.** « recall
  it **exhausted** » se canonicalise en l'Action `exhaust`, donc la passe « second verbe après
  and/then » en faisait une seconde action sans cible ; « **Spend** this Energy only… » se
  canonicalise en `lose` et devenait `spend_buff` (règle 702.2.b, perdre un buff). Dans les deux
  cas le nœud était valide, complet en apparence, et parlait d'autre chose.

<a id="rejets"></a>
## 3. Les rejets volontaires — `AstDiscardJournal`

Une clause qu'un parseur consomme **exprès** en ne stockant rien ne laisse **aucune trace** :
ni diagnostic, ni texte résiduel, ni référence pendante. C'est la catégorie la plus coûteuse,
parce que rien ne dit qu'elle existe.

`Ast/Diagnostics/AstDiscardJournal.php` est le canal. Il est passé par `AstAssemblerFactory`
aux parseurs concernés, **optionnel et `null` par défaut** : un parseur construit sans lui —
tout test unitaire — n'enregistre rien.

> **Si tu ajoutes une branche qui consomme sans rien stocker, enregistre-la.** Sinon la perte
> redevient invisible.

L'intérêt n'est pas de blâmer ces branches mais de les **tarifer**. Le commentaire du `here`
nu affirmait depuis longtemps « une simplification délibérée affectant beaucoup de cartes
**sans coût réel** » ; instrumenté, c'était **77 cartes sur 1 180**, chacune silencieusement
élargie de « à ce battlefield » à « n'importe où sur le plateau ». Corrigé le jour même. Un
site à trois cartes peut rester ; un site à quatre-vingts est une décision en attente.

**Le journal est vide aujourd'hui**, et les trois derniers sites en disent plus sur le tarif
que sur les branches — dans deux cas sur trois, c'est le *diagnostic* qui était faux :

| Site | Ce que le commentaire affirmait | Ce que la règle disait |
|---|---|---|
| `tokenOrigin` (3 cartes) | « la région n'a aucun emplacement sur `CreateTokenEffectNode` » | 187.10 : « A 1 [M] Tentacle token is … **with the Bilgewater tag** ». `tags` existait depuis le début |
| `hereTrailer` (1 carte) | une permission limitée à son battlefield stockée sans limite | la table portait déjà `played_here`, `revealed_here`, `move_here_from_anywhere` : la convention était d'encoder le lieu **dans l'id**. `score_here` manquait, rien d'autre |
| `secondTypeAfterQualifier` (1 carte) | « le qualificatif de lieu n'est reporté sur aucun des deux types » | il l'était sur **les deux**, et 152.2 (« non-unit gear cannot normally become located at a Battlefield ») en fait une exclusion de la branche « gear » que la carte offre explicitement |

D'où la règle qui s'ajoute à celle de l'encadré : **relire la règle citée avant de tarifer un
site**. Un site à trois cartes qu'on garde parce que « le schéma ne sait pas le dire » mérite
d'abord qu'on vérifie que le schéma ne sait vraiment pas le dire.

<a id="discipline-schema"></a>
## 4. Discipline de schéma

- `AstAssembler::SCHEMA_VERSION` et le `schemaVersion` de `CardAst.schema.json` doivent bouger
  **ensemble** — ils ont divergé par le passé.
  **Ils avaient RE-divergé, et la task-39 l'a trouvé en montant à 2.152** : `AstAssembler` portait
  déjà `2.151` et l'`enum` du schéma aussi, mais rien ne l'aurait dit si l'un des deux était resté
  en arrière — `NoopJsonSchemaValidator` ne valide rien. Les deux passent à **2.152** dans le même
  commit, et c'est la seule chose qui rende cette ligne vraie plutôt que pieuse.
- Un champ **requis** oblige à synchroniser **tous** les sites de construction du nœud
  (`grep "'kind' => '…'"`), sinon les sorties existantes deviennent silencieusement invalides.
  **La 2.152 en est le cas d'école, et il a fallu le champ REQUIS** : `CostGatedEffectNode.optional`
  dit si le texte imprime « *you may* » avant le coût, et la 383.3 en fait la différence entre deux
  capacités **différentes** — un coût obligatoire à payer pour finaliser (383.3.b.1) contre un choix
  de son contrôleur (383.3.a). Le parseur consommait ce « you may » et le **jetait**, au motif qu'un
  cost gate serait « intrinsèquement optionnel » : vrai d'un coût de jeu, faux d'une déclenchée.
  `Grand Duelist` et `Traveling Merchant` produisaient donc le même nœud au byte près. Optionnel, le
  champ se serait lu « pas optionnel » par défaut sur **71 nœuds sur 80** — c'est-à-dire faux pour
  la majorité —, donc les **six** sites ont été synchronisés.
  Le nœud conditionnel en a neuf : `replacesPrevious` a donc été ajouté **optionnel**, émis
  seulement quand il vaut `true`, sur le modèle de `TriggeredAbilityNode.useRestriction`.
- Tout changement doit être **ancré dans une règle**, numéro **et** mécanisme. Un docblock qui
  cite « 164.2 » en en tirant la mauvaise conclusion a coûté une erreur propagée dans cinq
  KPI.
- `NoopJsonSchemaValidator` est toujours actif : **il n'y a pas de validation JSON Schema
  réelle branchée dans le pipeline**. « 100 % résolu » veut dire « aucun nœud `unresolved` »,
  pas « la sémantique est prouvée ».
- Le diff de corpus est donc le seul filet, et il ne sert à rien s'il est bruyant : **ne
  jamais tirer un identifiant de binding du compteur partagé** pour un nœud minté à la marge.
  Ce compteur court sur toute la génération, si bien qu'un identifiant consommé renumérote
  toutes les cartes suivantes — des centaines d'artefacts réécrits autour d'un changement à
  deux cartes. Les identifiants littéraux fixes existent pour ça (`reveal_target_1`,
  `cost_gated_choice_1`, `base_effect_target_1`). Corollaire pour les **tests** : ne jamais
  affirmer un nom de binding, toujours comparer une référence au `bindingId` du nœud qu'elle
  doit désigner, **dans un seul assemblage** — le compteur avance à chaque appel.

<a id="aval"></a>
## 5. Ce que le pipeline alimente

L'AST n'est pas une fin : il nourrit les KPI d'analyse de deck
(`src/Plugin/Riftbound/document/deck-analyse/`). **Un KPI dérivé de l'AST ne vaut que ce que
vaut l'AST**, et ça s'est vérifié plusieurs fois :

- brancher la clause de limite de coût sur `play` a fait apparaître **3 cartes de plus** avec
  un « play from trash » — la borne d'usage de tout deck les contenant était sous-estimée ;
- deux défauts sur les tokens (le `repeat` non multiplié, 16 cartes ; le Might imprimé avec le
  symbole energy, 3 cartes) faussaient le KPI 24 sur **7 decks du corpus sur 16** : Jayce
  passait de +0,357 à +0,500 de Might, Garen doublait.

**Conséquence pratique** : après une correction de grammaire, remesurer les valeurs
documentées côté deck-analyse. Les gardes sur corpus réel de `RiftboundRecursionProfilerTest`
sont là pour crier quand la liste bouge — deux fois ils ont fait leur travail.

<a id="etat"></a>
## 6. Où en est le pipeline

Le tableau ci-dessous n'est **pas** l'état courant — demandez-le à `make ast-report`. C'est la
trajectoire, pour savoir si l'effort paie encore :

| | départ | après la 1re série | après la 2e série | après la 3e série (2026-08-03) |
|---|---|---|---|---|
| Cartes perdant du texte | 252 / 1 180 (21,4 %) | 179 (15,2 %) | 97 (8,2 %) | **0** |
| Nœuds | 290 | 196 | 106 | **0** |
| Références pendantes | 49 | 37 | 21 | **0** |
| Sites de rejet volontaire | — | 3 | 0 | 0 |
| Nœuds non résolus | 0 | 0 | 0 | 0 |

`report-gaps` est resté à zéro sur ses neuf catégories jusqu'au 2026-08-07, contre 217 lignes
au début de la 2e série — et, comme `report-unresolved` avant lui, **un rapport à zéro ne
crédite rien** : il ne peut qu'attraper une régression.

**Il en compte deux aujourd'hui, et c'est un gain, pas une régression.** Ce sont des sites de
`SILENT_DISCARD` posés exprès
([étape 11](../src/Plugin/Riftbound/document/deck-analyse/roadmap.md#etape-11-onze)) : la
régénération qui les a introduits n'a changé **aucun** des 1 180 artefacts. Deux cartes étaient
connues fausses par lecture, le journal en a dit **onze** ; elles ont été corrigées le même jour
et le compte est passé de 3 sites à 2. Ce qui reste est une perte **chiffrée et nommée** — une
carte dont la condition n'est représentable par aucun nœud, et six dont une condition
d'existence perd son qualificatif. `--fail-on-find` sort donc en échec sur `report-gaps`, ce
qu'aucune cible du `Makefile` n'utilise.

**Ne jamais supprimer un site pour rendre le rapport vert.** Le nombre doit baisser parce qu'une
perte a été réparée, jamais parce qu'on a cessé de la compter — et un site ajouté au moment où
l'on corrige à moitié (`InEffectConditionParser::existenceQualifier`) est ce qui empêche une
réponse partielle de se lire comme une réponse complète.

**Il en compte QUATRE depuis le 2026-08-25 (task-27), et le quatrième est le second plus cher :**
`ModifierGrantParser::trailingClause`, **13 cartes**. Il tarife ce qui suit le montant d'un grant
arithmétique et que personne ne lit — `tryParseArithmetic` n'a de branche que pour
« *to a minimum/maximum of N* » et « *for each …* », et rendait son nœud en jetant tout le reste.

**Il est né d'une carte et en a trouvé treize autres**, ce qui est le mode de découverte que le
tableau ci-dessus décrit déjà deux fois. La task-27 le posait pour `En Garde` (ogn-046-298), dont le
« *, then an additional +1 [M] this turn if it is the only unit you control there* » disparaissait
en entier ; instrumenté, il en comptait **14**, réparties sur **dix idiomes** sans rapport les uns
avec les autres — un « *here* », un « *instead* », un « *while …* », un « *for each …* », un « *and
can't be dealt damage…* ». La carte visée était donc **une ligne sur quatorze**.

**La direction de la perte n'est pas la même partout, et c'est ce qui compte le plus.** `En Garde`
faisait appliquer MOINS que la carte — le côté sûr. Les cinq du « *here* » (`Darius, Executioner`
×4, `Garen, Commander`) font l'inverse : « *Other friendly units have +1 [M] **here*** » est écrit
`zone: null`, donc un bonus GLOBAL là où la carte le borne à un battlefield. **Un site peut tarifer
des pertes de sens opposé**, et un compte seul ne le dirait pas.

**Trois cartes ont été ÉCARTÉES du tarif, et le refus est aussi une mesure** : « *(including me)* »
(`Rumble, Scrapper` ×2, `Aurok General`) lève une ambiguïté de lecture que le modèle porte déjà par
l'ABSENCE d'`excludes`. Les compter aurait fait dire 17 à un site qui en coûte 14 — et un tarif faux
est exactement ce que ce journal existe pour ne pas produire. Le site est descendu à **13** dans le
même commit, `En Garde` étant réparée : c'est le contrat d'un site tenu jusqu'au bout — posé quelle
que soit l'issue, et il ne compte plus que ce qu'il coûte encore.

**ET IL EST DESCENDU À 8 LE 2026-08-29 (task-43, tranche 1), en réparant l'AUTRE direction.** Les
cinq du « *here* » sont rendues : le mot est retiré de la queue et posé sur la **cible**, sous le
prédicat `is_at_my_battlefield` — que le schéma définit mot pour mot comme « *shares the SAME
battlefield location as the ability's own source* », que `TargetPhraseParser` produit déjà pour tout
« here » **postnominal** (102 artefacts), et que le moteur lit depuis la task-40 tranche 3.

**Rien n'a été ajouté au vocabulaire, et c'est la règle du §3 appliquée** : « *relire la règle citée
avant de tarifer un site* » a une seconde moitié — relire ce que le schéma sait déjà dire avant
d'inventer. Le cadrage de la task annonçait la forme d'`Heroic Charge` (`location_of_binding`, un
`zone` qui désigne le lieu d'un AUTRE objet) ; elle demande un **binding**, et « here » n'en vise
aucun — il vise la **source**, qu'une `static` ne nomme pas. La forme mesurée était donc déjà là.

**Ce qui restait ouvert n'était pas la forme mais la POSITION du mot** : « *units **here** have +1
[M]* » est lu depuis toujours, « *units have +1 [M] **here*** » tombait après la cible consommée,
donc dans la queue du grant, où rien ne le lisait. Les deux phrases disent la même chose et se
perdaient à deux endroits différents.

**Le site ne se vide PAS pour autant, et c'est le point** : il reste **huit** cartes sur **neuf**
idiomes — un « *instead* », un « *while …* », un « *for each …* », un « *and can't be dealt
damage…* », un « *and [Deflect 2]* ». Un site descend parce qu'une perte est **réparée**, jamais
parce qu'on cesse de la compter, et les trois autres sites ne bougent pas d'une carte.

**Mesuré, et les deux chiffres comptent autant l'un que l'autre** : **5 artefacts** diffèrent sur
1 180, d'une ligne chacun et purement additive (aucun `binding_N` renumérotée — l'identifiant n'est
tiré d'aucun compteur), et `riftbound:effects:coverage --format=json` est **identique au byte** —
19 / 123 / 1 038. Une grammaire qui dit PLUS ne fait pas jouer le moteur davantage : ces cinq cartes
restent refusées sous `unsupported_ability: static`.

**Les trois autres depuis le schéma 2.150**, dont le plus cher jamais tarifé :
`TriggerClauseParser::subjectRestriction`, **93 cartes**. Il ne mesure pas une régression, il
rend visible une perte qui existait depuis toujours et qu'aucun des trois rapports ne pouvait
voir — le sujet d'un déclenchement. `TriggerClauseParser` laissait bien le reste de la clause
dans `_unparsedContext`, mais `AstAssembler` reconstruisait le nœud émis à partir de quatre
clefs et le champ n'atteignait jamais l'artefact : `report-unparsed` lisait donc zéro sur un
corpus qui jetait une restriction sur 300 déclenchements. `TriggerNode.subject` en représente
l'essentiel (`self`, `here`, `filtered`) et **avoue le reste** (`unrecorded`), ce site portant
exactement ce que l'aveu recouvre. Le faire baisser demande de la grammaire, pas une
suppression : les formes qui restent sont nommées dans `TriggerSubjectClassifier`.

**ET IL EST DESCENDU DE 94 À 38 LE 2026-09-05 (task-71), EN TROIS TEMPS ET SANS RIEN CESSER DE
COMPTER.** Le site a d'abord été **rejoué avec sa clef de site remplacée par la phrase elle-même**,
ce qui rend **46 rejets distincts** — la mesure qui manquait, et le seul moyen de savoir sur quoi
écrire de la grammaire plutôt que de deviner. Ensuite deux champs, chacun tiré de ce relevé :
`location` gagne un vocabulaire fermé et un `direction` (schéma 2.155, 94 → 70), puis
`restrictions[]` range six familles de circonstances (2.156, 70 → 38).

**ET IL EST DESCENDU DE 38 À 13 LE 2026-09-07 (task-95), en réparant les DEUX familles que la 71
avait nommées comme hors de sa portée** — schéma **2.159**,
[ADR 0057](adr/0057-schema-cardast-2-159-les-conditions-composees.md) :

- **le sujet COMPOSÉ (20 cartes, 8 phrasings)** — « *When you play me OR WHEN I hold* ». La 71
  disait « une SCISSION et pas un sujet » et avait raison sur le geste, faux sur la
  **destination** : la 383.3.a.3 cite Ornn mot pour mot comme **UNE** capacité dont la Condition
  tient deux clauses, donc la réponse est `TriggerNode.alternatives[]` et non deux `TriggerNode` —
  qui auraient déplacé le RANG de toute capacité suivante de la carte, adresse que les snapshots
  portent. Le split vit dans `TriggerClauseParser::splitAlternatives()`, jamais dans le
  classificateur : une phrase se coupe dans un parseur de phrase ;
- **le PARTICIPANT (5 cartes)** — « *When you attach an Equipment TO ME* » (435.1.a.1) : le sujet
  est `self`, l'Equipment est la septième sorte de `restrictions[]`, `participant`.

**Ce qui reste est décomposé et non résiduel** : 7 cartes portent un lieu hors vocabulaire, 5 une
condition sur la SOURCE et non sur l'événement, 1 un objet qu'aucun `TargetNode` ne sait dire. **Un
site descend parce qu'une perte est réparée**, et ce qu'il compte encore est nommé carte par carte
dans `TriggerSubjectClassifier::RESTRICTION_PHRASES`.

**LA GARDE QUI BORNE UN SPLIT EST LA MÊME LEÇON QUE LE § 2, PRISE PAR L'AUTRE BOUT** : « *a unit or
gear* » est UN objet dont le milieu est un « or », donc couper à tout « or » aurait réécrit des
artefacts que rien ne demandait de toucher — le « gros diff pour zéro gain ». Le span entier est
d'abord soumis à `TriggerSubjectClassifier::classifyStrict()`, et le split ne s'essaie **que sur ce
que le journal comptait déjà**. Mesuré : **25 artefacts sur 1 180**, exactement les deux familles.

**ET UN APPEL SPÉCULATIF NE JOURNALISE JAMAIS** — c'est la raison d'être de `classifyStrict()`, et
c'est le § 3 relu à l'envers : tarifer une perte qui n'a pas eu lieu est un tarif **faux**, et un
tarif faux est précisément ce que ce journal existe pour ne pas produire.

**Deux leçons du § 2 payées une fois de plus, et elles valent plus que le chiffre** :

- **la canonicalisation a démenti la première écriture.** « *each turn* » lexe en **deux** tokens et
  non un, ce qui laissait trois cartes ordinales non lues ; « *a battlefield* » lexe `a` +
  `battlefield zone`, « *face down* » en `facedown zone`, « *the board* » en `the play area`. Aucune
  de ces formes ne s'écrit depuis le texte imprimé — elles se lisent au tokenizer ;
- **un compteur qui descend n'est pas une preuve.** Peler un lieu sans garde a fait passer quatre
  artefacts de `filtered` à `unrecorded` en leur ajoutant un lieu qu'ils n'énoncent pas
  (« *while I'm at a battlefield* » est une condition sur la SOURCE, 383.2.a.1) : le journal
  baissait, et deux réponses étaient devenues fausses. La garde est « *un lieu n'est pelé que si ce
  qui reste nomme encore un objet* », et elle a son test.

Cela ne change pas où se joue le progrès : la métrique qui bouge reste celle qu'aucun rapport ne
produit — la justesse sémantique — et le seul instrument qui la mesure est
`SemanticCompletenessTest`, qui affirme des **valeurs**.

### Ce que la 2e série a coûté à ce tableau lui-même

Trois lignes de la version précédente de ce document étaient **fausses**, et chacune a coûté
une passe avant d'être vue. Elles sont conservées ici parce que le mode d'erreur, lui, se
reproduira :

- « **Aucun événement du dictionnaire ne porte le lieu où il s'est produit** » (§7, ligne OÙ).
  Faux : `conquered` et `held` déclarent chacun un `battlefield` de type `location`,
  `required: true`, depuis toujours. La phrase avait été lue sur `unit_stunned` — qui n'en
  porte effectivement pas — puis généralisée. Neuf cartes attendaient un lecteur, pas une
  donnée. **Même forme d'erreur que le filtre `game_object` juste au-dessus** : dictionnaire
  complet, index trop étroit. Avant d'écrire qu'une information manque, l'ouvrir.
- « **Destinations restantes : la seule forme qui exigerait un ajout au vocabulaire** ». Vrai
  pour `is_different_location`, qui a bien été ajouté — mais `to or from its base` n'était pas
  dans la liste et demandait un `ChoiceEffectNode`, pas un ajout de vocabulaire.
- Le chantier « **événements sans objet** » posait la mauvaise question. Il ne fallait pas
  décider quel objet donner à `conquered`, il fallait arrêter de chercher un objet : un pronom
  de lieu se remplit avec un paramètre de lieu, et **refuse** quand l'événement n'en déclare
  pas. Ce refus est la fonctionnalité — c'est lui qui a empêché « move an enemy unit to that
  battlefield » de désigner une unité.

Les « chantiers de modélisation » que cette section listait — destinations disjonctives,
sélections corrélées, montants dynamiques, coûts comparés à un objet, sélection hors forme
`fromAmong` — **sont fermés**. Ce qu'il faut en retenir n'est pas la liste mais ce qui les a
débloqués : dans presque tous les cas, la phrase était déjà exprimable et personne ne l'avait
lue. Six ajouts de vocabulaire ont suffi pour l'ensemble ; le reste était de la grammaire
placée au mauvais endroit.

**`gain_point` a disparu du rapport** (20 nœuds) : le mot « point » n'était pas du bruit à
ignorer mais un nom de mesure que seule l'orthographe « gain » consommait ; « score » passait
par la table de verbes générique et le laissait tomber.

### Ce que la 3e série a appris (2026-08-03)

Elle n'a presque pas ajouté de vocabulaire — deux entrées, `location_of_event_param` et
`ActionEffectNode.replacesPrevious` (schéma 2.137). L'essentiel du gain est venu de **coder
des règles de grammaire déjà connues à un endroit qu'elles n'atteignaient pas** :

- **La coordination était le trou principal.** `tryParseTwoClausesJoinedByAnd` exigeait un
  verbe juste après « and ». Or une seconde proposition peut ouvrir sur « you may » (Rebuttal),
  sur **son propre sujet** (« They reveal their hand and **you** choose… », Decree of
  Strength), ou **omettre le verbe** en n'en répétant que le cadre d'arguments (« Deal 4 to
  that unit and **1 to** each other enemy unit there », Crescent Strike). Chaque refus
  emportait toute la seconde moitié dans `_unparsedContext`. Corollaire immédiat : dès que
  la moitié gauche est devenue analysable, la **coupure a gagné des courses qu'elle perdait**
  et a fait tomber le sujet partagé de la moitié droite — deux cartes silencieusement
  changées, rattrapées par le diff de corpus. Élargir un split oblige à traiter l'ellipse
  qu'il rend visible.
- **La portée d'un antécédent est une propriété du nœud, pas de la phrase.** Trois passes
  ajoutées, chacune à une portée différente : le corps d'un `for_each` (l'itérateur lie ses
  propres pronoms), le `subject` d'un `would_instead`, et — seul cas inter-**abilities** — la
  clause bonus « [Legion] — Kill it now instead », dont le référent est dans un autre
  `AbilityNode`. Aucune passe existante ne pouvait les voir : toutes travaillent dans une
  ability, à raison.
- **« at a battlefield » ne construit rien.** Sans qualificatif, la phrase produit un
  `zone.zoneId = 'battlefield'` et `location: null` — un *genre* de zone, pas un nœud. Le
  commentaire de `mintZoneLocationBinding` affirmait couvrir Stormbringer et Against the Odds ;
  il ne les couvrait pas, parce que « a battlefield **you control** » construit un nœud et « a
  battlefield » tout court n'en construit pas. Deux formulations identiques à la lecture,
  deux arbres différents.
- **Le placement d'un repli reste le sujet principal.** Un repli « le lieu = la position de
  l'objet lié », écrit dans `SequenceEffectParser`, a préempté les paramètres d'événement et
  cassé Irresistible Faefolk — exactement la leçon déjà consignée pour `resolveSelfPronouns`,
  redécouverte parce qu'elle n'avait pas été *appliquée*, seulement écrite. `SemanticCompletenessTest`
  l'a arrêté. Il vit maintenant dans `AstAssembler`, restreint aux **sorts** : un sort n'a pas
  de déclencheur, donc aucun paramètre d'événement ne pouvait répondre à sa place.
- **`?? null === null` ne peut pas détecter un null.** Une référence pendante *est* un null ;
  la forme coalescente ne distingue pas « la clef vaut null » de « la clef est absente » et la
  branche ne s'allume jamais. `array_key_exists`, partout où l'on cherche un pendant.
- **Une virgule peut séparer deux instructions, pas seulement deux compléments.** « Each
  player looks at the top 5 cards…, chooses one, then recycles the rest » est *une* phrase et
  *trois* ordres. Le chemin qui retire le sujet travaille sur une liste de tokens dont la
  ponctuation a déjà été filtrée : les virgules avaient disparu avant que quoi que ce soit
  puisse les voir. Corrigé comme une **normalisation de phrase** (on recopie le sujet et on
  découpe), pas comme un nouveau chemin d'analyse — les clauses rejoignent ainsi la machinerie
  de vivier existante au lieu d'en demander une seconde copie.
- **Un groupe qui « garde le reste » ne garde pas le reste d'un vivier.** « Each player chooses
  2 units, 2 gear, 2 runes, and 2 cards in their hands. Recycle **the rest**. » n'a pas de
  vivier unique : le reste se **distribue** sur les quatre choix. Une fois vu, il s'écrit avec
  `excludes`, qui existait déjà.
- **Deux `Choose` ne sont pas forcément ambigus.** Le refus « exactement un Choose » est juste
  en général et faux quand chaque pronom porte son propre discriminateur : « Counter THAT
  SPELL and give THAT UNIT… » (Riposte) nomme le **type de carte** à chaque fois, et chaque
  type ne correspond qu'à un seul Choose. Même raisonnement que la séparation lieu/objet, un
  cran plus haut : ce n'est pas la fente qui décide, c'est le filtre que la référence porte
  déjà.

Onze ajouts de vocabulaire au total, chacun pour une phrase que le corpus écrit et que rien
ne savait dire : `location_of_event_param`, `replaced_by_self` et `eventParams` (références),
`is_at_same_location`, `is_same_controller` et `is_chosen_champion` (conditions nommées),
`BurnCostNode`, `ActionEffectNode.replacesPrevious`, `SelectorFilterNode.lacksTargetsFilter`,
`RepeatEffectNode.until`, et deux `permissionId`. Schéma **2.147**.

Trois d'entre eux sont des **duals** d'un champ existant (`lacksTargetsFilter` de
`targetsFilter`, `is_at_same_location` de `is_different_location`, `until` de `times`) : quand
une phrase ne rentre pas, regarder d'abord si le schéma dit déjà l'inverse — le contraire d'un
champ est presque toujours moins cher qu'un concept neuf.

Les deux conditions nommées sortent du même constat, et c'est peut-être le plus réutilisable
de la série : **un groupe qui partage quelque chose avec lui-même n'a pas d'antécédent**.
« deux unités **au même** champ de bataille », « des unités **avec le même** contrôleur » — le
pipeline écrivait une référence pendante qui ne pouvait jamais se résoudre, parce que l'objet
qu'elle cherchait n'existe pas dans la phrase. Le déterminant est ce qui tranche : au
singulier ces mêmes mots désignent bien un objet déjà nommé, et la référence reste.

<a id="antecedents"></a>
## 7. Les antécédents de pronom — ce qui est câblé et ce qui ne l'est pas

« When you buff a friendly unit, … ready **it**. » Le pronom désigne l'objet de l'événement.
`EventDictionary.json` **déclarait déjà** ces paramètres (`unit_buffed` porte un `unit`,
`card_played` un `card`) et rien ne les lisait : `EventParameterIndex` est le lecteur, et il
lit le JSON plutôt que de recopier la carte en PHP — une seconde copie est ce qui se périme.

**Ce que « déclarer un objet » veut dire au dictionnaire.** La première version de l'index
filtrait sur le **type** `card` seul et jetait tous les `game_object`, en supposant qu'ils
étaient tous des `source`. Faux : ce type couvre les deux rôles et c'est le **nom** qui les
sépare — sept événements déclarent un `object` (`required: true`, ce à quoi l'événement
arrive), huit un `source` (`required: false`, ce qui l'a causé). `chosen`, `unit_readied` et
`move_completed` déclaraient donc leur objet depuis toujours, et l'index les refusait. Le
dictionnaire ne manquait de rien ; le lecteur était trop étroit. Corriger le filtre en
`type === 'card' || name === 'object'` a débloqué quatre cartes.

Un pronom encore pendant après la passe d'antécédents de la séquence **peut** désigner un
paramètre de l'événement. Lequel dépend du **slot** où il se trouve, et c'est là qu'est la
substance : une lecture naïve remplit 16 abilities dont **7 à tort**.

| Slot | Rempli avec | Exemple |
|---|---|---|
| **QUOI** (défaut) | l'objet de l'événement | « When you ready a friendly unit, give **it** +1 Might » → `unit_readied.object` |
| **QUI** (`ACTOR_SLOTS`) | son paramètre `player` | « When a player plays a unit here, **they** may pay [E]1 » → `card_played.controller` |
| **OÙ** (`location`) | son paramètre `location`, **s'il en déclare exactement un** | « When you conquer or hold, … replace **that battlefield** » → `conquered.battlefield` |

Valley of Idols est l'exemple de travail parce qu'il porte les trois questions dans une seule
phrase : « When a player plays a unit here, **they** may pay [E]1 to [Buff] **it** » —
`card_played` répond au premier pronom par son `controller` et au second par son `card`. Une
passe qui ne connaît que l'objet fait *payer l'énergie à l'unité jouée*.

Le slot OÙ **refuse** bien plus souvent qu'il ne remplit, et c'est sa raison d'être. Deux
signaux le reconnaissent : la clé `location`, et une cible dont le filtre n'admet que des
battlefields (« replace **that battlefield** » met son pronom dans un `target` ordinaire). Une
fois reconnu, il n'accepte qu'un lieu :

- `unit_stunned` ne déclare aucun lieu, donc « [Stun] an enemy unit at a battlefield, move me
  to **that battlefield** » (Vex) reste pendant — le battlefield visé est celui que la première
  proposition a nommé, pas un participant de l'événement ;
- `move_completed` en déclare **deux** (`from_location`, `to_location`), donc l'index répond
  `null` par sa propre règle d'unicité. La clause du déclencheur tranche, et elle seule : sa
  préposition survit dans son `_unparsedContext`, exactement comme `markMoveOriginLocationWord`
  lit déjà le cas miroir « moves **from** a location ». Sans ce refus, « move an enemy unit to
  **that battlefield** » (Irresistible Faefolk, Fae Porter) déplaçait l'unité *sur une unité* ;
- l'antécédent de séquence est soumis à la même règle : il ne peut répondre à un pronom de lieu
  que s'il **est** un lieu. « Choose a battlefield and an enemy unit **there** » (Crescent
  Strike) le peut ; le compteur de références pendantes est **remonté de 19 à 22** le jour où
  cette garde est arrivée, et c'était le bon résultat — trois cartes désignaient une unité.

Le partage des slots n'est pas une intuition : `owner` porte un rôle de joueur 95 % du temps,
`by`/`chooser`/`payer` toujours, tandis que `reference`, `excludes`, `of` et `fromAmong`
portent des objets. `source` est le cas mixte (54 %, une source de dégâts pouvant
légitimement être une unité) : il est classé acteur, aucune carte du corpus n'y mettant un
objet d'événement.

Trois gardes s'ajoutent au choix du slot :

| Garde | Contre-exemple |
|---|---|
| L'événement doit déclarer le paramètre, et **un seul** | `conquered` porte un joueur et un battlefield, rien qu'un pronom-objet vise ; `combat_opened` porte un `attacker` **et** un `defender`, donc aucun acteur |
| Le sujet du déclencheur doit être un joueur — *pour l'objet seul* | « When **I** attack, … play an Equipment and attach **it** » — l'objet de `gains_attacker_designation` est la source elle-même, déjà offerte ; « it » est l'Equipment. Ce raisonnement ne dit rien du joueur de l'événement, que le remplissage de sujet n'a jamais proposé |
| Un binding de l'effet l'emporte — *pour l'acteur* | « choose an opponent. **They** reveal their hand » (Mindsplitter) : `card_played.controller`, c'est *vous*, pas l'opponent choisi. Un pronom se lie au **plus proche** antécédent, et un `choose` de la séquence est plus proche que le déclencheur |

Tout cela a été trouvé **en relisant les artefacts modifiés**, jamais par le compteur, qui
allait dans le bon sens à chaque étape :

- la lecture naïve : 49 → 33, sept remplissages faux ;
- la séparation QUI/QUOI a **annulé deux remplissages du lot précédent** — Valley of Idols
  faisait payer l'énergie à l'unité jouée, Mindsplitter faisait révéler sa main à la carte
  jouée — **sans bouger le compteur d'un point** ;
- l'ouverture aux acteurs a d'abord donné 38 → 29, dont **dix cartes fausses** : ouvrir la
  porte pour l'acteur réactivait un repli `?? 'card'` posé pour un autre chemin, qui
  inventait un paramètre `card` sur `conquered`/`held` (« replace **that battlefield** »
  devenait une carte) en traversant la première garde. Le compteur applaudissait ; c'est
  `PronounAntecedentTest` qui a arrêté le coup. Réparé, le vrai résultat est **38 → 36**,
  soit exactement les deux cartes que le relevé préalable annonçait.

Cette dernière est la leçon du chantier : **un repli placé sur l'appel plutôt que sur sa
condition devient le défaut de tout ce qui ouvrira la porte ensuite.**

`PronounAntecedentTest` asservit les gardes autant que les remplissages, et vérifie la
*valeur* du paramètre, pas seulement sa présence — une version antérieure se contentait
d'exiger que l'objet n'atterrisse pas dans un slot d'acteur, ce qu'un remplissage du mauvais
joueur aurait satisfait tout autant.

### Le `choose` de joueur, l'autre antécédent

Le déclencheur n'est pas la seule source d'antécédents : un `choose` plus tôt dans la même
séquence en est une, et **la plus proche** — c'est elle qui gagne. Le mécanisme existait mais
abandonnait dès qu'une séquence contenait deux `choose`, ce qui laissait pendants les
pronoms de « Choose an opponent. **They** reveal **their** hand. Choose a card from it, and
**they** discard that card » — Mindsplitter et Sabotage, les deux seules cartes du corpus à
enchaîner un `choose` de joueur et un `choose` d'objet dans la même séquence. Les douze
autres impressions de « choose an opponent/a player » n'ont qu'un `choose` et étaient déjà
servies, correctement, par la passe d'objet.

Les deux choix ne sont pourtant pas du même genre : l'un prend un joueur, l'autre une carte.
Comptés séparément, chaque camp n'a qu'un seul candidat et l'ambiguïté redoutée n'existe pas.

Le caractère « joueur » doit être **enregistré au parse**, pas déduit de l'AST : le schéma
modélise les joueurs comme des *rôles* de `ReferenceNode`, jamais comme des cibles filtrées,
donc « an opponent » ressort avec un filtre vide — indiscernable d'un filtre qui a échoué à
parser. Sabotage porte les deux cas (« a non-unit card » échoue aussi), donc deviner d'après
le filtre vide serait faux dans exactement la population concernée.

Le test se fait sur la phrase entière : « choose a unit **they** control » et « choose a card
from **their** hand » mentionnent un joueur sans en choisir un.

**Le compteur a empiré et c'était le bon résultat** : 36 → 38. Quatre cartes ont *perdu* un
antécédent qu'elles avaient — et qui était faux dans les quatre cas :

| Carte | Pronom | Pointait sur | Est |
|---|---|---|---|
| Call to Battle | « the same **battlefield** » | l'opponent choisi | le battlefield de la 1re phrase |
| Decree of Strength | « that **card** » | l'opponent choisi | la carte Mind choisie |
| Kharox | « play **it** » | l'opponent choisi | l'unité choisie dans son trash |
| Glowstone | « recall **it** » | le joueur choisi | la pierre elle-même |

Les slots d'acteur, eux, conservent le binding joueur — c'est toute la séparation. Kharox y
gagne même « a unit in **their** trash », dont le `zone.owner` vise désormais le bon joueur.

### Le vivier et sa sélection — deux antécédents dans une séquence

« Look at the top 3 cards of your Main Deck. You may reveal a unit from among **them** and
draw **it**. Recycle **the rest**. » Trois pronoms, deux référents : « them » et « the rest »
sont le **vivier** de trois cartes, « it » est la **carte tirée** de ce vivier.

Le modèle ne portait qu'un antécédent par séquence. Le vivier gagnait donc tous les slots, et
**dix cartes affirmaient « draw the top 3 cards »** — Ivern ×2, Rift Herald ×2, Ornn ×2,
Double Trouble, Wild Claw, Reinforce, Baited Hook.

Le slot tranche, une troisième fois : `fromAmong` est défini par le schéma comme « le vivier
dont la sélection est tirée », donc il ne peut être que le vivier ; tout le reste vise la
sélection. La passe vivier est appliquée **en premier**, pour la même raison que la passe
acteur : celle qui passe en dernier rafle tout slot contesté.

Deux formes, deux traitements :

- **la sélection a déjà un binding** (Lightning Rush : « you may **choose** a card from among
  them ») — il suffit de la rendre visible, en descendant dans les corps `optional`. Cette
  descente avait été essayée seule et annulée au chantier précédent : elle réparait « it » et
  cassait « them » et « the rest ». Elle est sûre maintenant que les slots vivier sont servis
  avant. Kharox en profite au passage ;
- **elle n'en a pas** (Ivern : « you may **reveal a unit** from among them ») — c'est la cible
  d'une action, pas un `choose`, donc rien n'existait à viser. Un binding est frappé, sous les
  mêmes garde-fous que la branche `modifier` voisine : seulement s'il y a un vivier, seulement
  si aucun `choose` ne répond déjà, et seulement si une étape ultérieure porte réellement une
  référence pendante **hors** d'un `fromAmong`. Le nœud « Recycle the rest » est écarté par son
  déterminant `each` : c'est le reliquat, pas une sélection.

**Le compteur n'a pas bougé d'un point** (37) et dix cartes ont changé de sens. Ces références
n'étaient pas pendantes : elles étaient remplies, avec confiance, avec le mauvais référent.
`report-gaps` ne pouvait pas les voir. C'est la classe de défaut la plus coûteuse du pipeline,
et la seule protection est un test qui affirme une **valeur**.

> **L'identifiant frappé est un nom fixe** (`pool_selection_1`), pas un tirage de
> `$nextBindingId`. Ce compteur est partagé par tout un run de corpus : dépenser un identifiant
> de plus renumérote les bindings de **toutes** les cartes analysées ensuite. La première
> version l'a fait — 245 artefacts réécrits pour deux changements réels, compteur immobile.
> Un diff de cette taille autour d'un nombre qui ne bouge pas est un signal d'erreur en soi,
> et celui-là masquait entièrement le résultat.

## 8. Où est passé le reste

`docs/CLAUDE_CODE_HANDOFF.md` conserve, en annexe :

- le **journal des correctifs** carte par carte (« pourquoi ce code est écrit ainsi ») ;
- les **trous connus** volontairement laissés ouverts, référencés par
  `PROJECT_GUIDELINES.md` et `Resources/Schema/README.md` ;
- l'architecture détaillée des étages du pipeline.

Ses sections d'**état** (compteurs de résolution, « prochaine carte ») ont été supprimées :
elles annonçaient 91,2 % pour un corpus à 100 %, et les trois commandes les remplacent.
