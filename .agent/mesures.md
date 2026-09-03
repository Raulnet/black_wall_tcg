# Les remesures du moteur de partie

Ce fichier est la moitié **mesurée** de `.agent/moteur.md`, déménagée le 2026-09-02 (décision
Raulnet du 2026-09-01) — un déménagement **mot pour mot**, sans réécriture, sur le précédent du
découpage de `.agent/roadmap.md` du 2026-08-20. Il porte les remesures **datées** : les relevés CPU
contre CPU (`#duree-cpu-NN`) et les mouvements de couverture (`#…-remesure`), avec les sous-blocs
qui leur appartiennent — **73 blocs, 172 ancres**, dans l'ORDRE où ils apparaissaient dans
`moteur.md`.

**Il n'est PAS `@`-importé par `CLAUDE.md`**, et c'est tout l'objet du découpage : `moteur.md` est
auto-chargé à chaque session, une mesure datée ne se relit presque jamais, et la garder dans un
fichier auto-chargé la faisait payer à **toutes** les sessions. Il se consulte **à la demande**, par
`grep` sur son ancre — les ancres sont conservées à l'identique, donc une citation existante reste
vraie une fois `moteur.md#` devenu `mesures.md#`.

**Les blocs qui vivaient INDENTÉS ont été désindentés uniformément de six espaces** — ceux de l'item
`- [ ] **L'OFFRE**` de `moteur.md`, du `#assault-shield-remesure` au `#duree-cpu-43-3`. C'est la
**seule** modification de caractère du déménagement, et elle était obligatoire : six espaces de
retrait hors d'une liste sont un bloc de code en markdown. Rien d'autre n'a bougé, pas une phrase.

**Toute task future écrit sa remesure ICI** (`#duree-cpu-NN`, `#…-remesure`) et laisse dans
`moteur.md` **une ligne de renvoi** à l'endroit d'où la doctrine l'appelle.

<a id="assault-shield-remesure"></a>
**ET 12 ET 65 DEPUIS LE 2026-08-25** — tranche 1 de la task-23, Assault (807) et Shield (814).
**Huit** cartes entrent dans la seconde colonne, aucune dans la première : un mot-clef de Might
n'exécute rien, il **modifie** une caractéristique, donc la carte qui le porte reste « jouable
sans rien exécuter ». C'est le premier mouvement de ce compte depuis le 2026-08-16 dont la
cause soit un **applicateur** et non un émetteur, et le seul du dépôt où une carte entre parce
qu'un autre composant fait le travail (`RiftboundEffectCompiler` `#appliques`).

| Ce qui entre | Ce qu'elle imprime |
|---|---|
| `Chemtech Enforcer` (ogn-003-298) | `[Assault 2]` **et** « *when you play me, discard 1* » — la carte qui rend la 7b atteignable (`#7b-atteint`) |
| `Stalwart Poro` (ogn-052-298), `Zephyr Sage` (ogs-005-024) | `[Shield]` nu, donc X = 1 (814.1.b.3) |
| `Daring Poro` (ogn-210-298, unl-225-219), `Petty Officer` (ogn-215-298) | `[Assault]` nu |
| `Laurent Duelist` (sfd-156-221) | `[Assault 2]` |
| `Garen, Rugged` (ogs-007-024) | `[Assault 2]` **et** `[Shield 2]` — le seul du corpus à porter les deux |

**Vingt et une autres changent de MOTIF sans changer de camp**, et c'est le comportement voulu
— un refus plus profond est un refus plus juste : `unsupported_ability` 388 → **397**,
`unemitted_event` 103 → **108**, `unsupported_trigger` 75 → **78**, `unsupported_node` 184 →
**186**, `trigger_subject_unknown` 31 → **32**, `unsupported_field` 8 → **9**. La ligne qui
descend est celle qu'on visait : `unsupported_keyword` **224 → 195**, et `tank` (815) monte en
tête des restes avec ses 20 cartes — le faux frère que `MightKeyword` `#tank` refuse
nommément, parce qu'il change l'**assignation** des dégâts (465.2.c) et non le Might.

**Les Chosen Champions exécutables passent de 6 cartes / 3 noms à 7 / 4** : `Garen, Rugged`
entre. Il n'est pas dans les listes ci-dessous pour la raison qui les borne — elles mettent le
corpus **en main** et la Champion Zone y est vide.

<a id="modifier-remesure"></a>
**ET 17 ET 65 DEPUIS LE 2026-08-25 AU SOIR** — tranche 2 de la task-23, le `modifier`
arithmétique à durée (477.3). C'est la **première** fois depuis la task-16 que la colonne de
gauche bouge, et le mouvement est propre : **cinq cartes entrent, aucune ne sort, douze
changent de motif**, et `unsupported_node` descend de **186 à 169** — `modifier` (×34) quitte
la tête du rapport.

| Ce qui entre | Ce qu'elle exécute | Ce qui la refusait |
|---|---|---|
| `En Garde` (ogn-046-298) | `modifier:might:increase:this_turn` | `unsupported_node: modifier` |
| `Discipline` (ogn-058-298) | le même, **puis** `draw` (359.3.d, deux pas dans l'ordre du texte) | idem |
| `Primal Strength` (ogn-154-298) | `+7 [M] this turn` | idem |
| `Punch First` (sfd-097-221) | `+5 [M] this turn` | idem |
| `Moonlight Affliction` (unl-066-219) | `-10 [M] this turn` — la **première baisse** de ce moteur (477.3.e.2) | idem |

**Douze cartes changent de motif**, toutes vers un refus plus profond : dix passent sous
`targeting_effect` (leur `modifier` compile désormais, et c'est leur **cible** qui les retient
— `determiner:each` de la 355.10.d, `determiner:self`) et deux sous `unsupported_effect`. Les
compteurs : `targeting_effect` 23 → **33**, `unsupported_effect` 75 → **77**,
`unsupported_node` 186 → **169**, refusées 1 103 → **1 098**.

<a id="en-garde-incomplet"></a>
**⚠️ UNE DES CINQ ENTRE AVEC UN ARTEFACT INCOMPLET, et c'est nommé plutôt que caché.**
`En Garde` lit « *Give a friendly unit +1 [M] this turn, **then an additional +1 [M] this turn
if it is the only unit you control there*** » ; son artefact ne porte **que le premier `+1`**,
avec zéro diagnostic et un `_unparsedContext` vide — le piège que `docs/CARDAST.md` décrit en
toutes lettres (« structurellement valide, sémantiquement faux », invisible aux trois
rapports). Le compilateur ne peut pas le voir : il lit l'artefact, pas le texte.

Trois choses, dans l'ordre où elles comptent :

- **c'est un trou de GRAMMAIRE et non de moteur.** Le corriger est un travail de pipeline (un
  site de `report-gaps`, puis une régénération), pas une exclusion par nom dans le
  compilateur — ce dépôt en refuse partout ;
- **le moteur applique MOINS que la carte, jamais plus**, et c'est le côté sûr : le même
  arbitrage que `[Hidden]` plus haut dans ce fichier (« aujourd'hui le moteur offre *moins*
  que la règle, ce qui est sûr ; l'oublier ferait offrir une carte cachée sans ses
  restrictions, ce qui serait faux ») ;
- **elle est SEULE dans ce cas**, mesuré : une seule carte du corpus porte « *then an
  additional* », et les cinq autres textes en « *, then* » sont des `cost_gated` refusés en
  bloc, donc rien n'y est perdu en silence.

<a id="en-garde-repare"></a>
**✅ RÉPARÉ LE 2026-08-25 — task-27, et la troisième puce ci-dessus était FAUSSE.** L'artefact
porte désormais les deux instructions : une `sequence` dont le second pas est un `conditional`
(`ModifierGrantParser` `#tryStripAdditionalConditionalGrant`). **Zéro champ de schéma n'a
monté**, et c'est ce qui a tranché le ⚖️ n°1 vers l'option A : la condition « *le seul que
vous contrôliez là* » est celle que le règlement NOMME (740.2.a, « *A unit is **alone** when
there are no other friendly units at the same location* »), et la forme qui la porte existait
déjà — une `existence` NIÉE sur les unités amies, `excludes` retirant l'unité visée, que SIX
matcheurs `alone` d'`InEffectConditionParser` et de `StaticAbilityParser` construisent depuis
longtemps. Le lieu est l'idiome d'`Heroic Charge` pour « *at its location* »
(`location_of_binding`), et le lien entre les deux instructions est la 359.3.e.14.

**Conséquence moteur, annoncée et mesurée dans le même sens** : `En Garde` **SORT** de la
liste jouable — le compilateur refuse tout `conditional`. Jouables avec effet **18 → 17**,
refusées **1 103 → 1 104**, `unsupported_node: conditional` **26 → 27**, liste jouable avec
une unité **33 → 32** (plateau vide inchangé à 26). `RiftboundEffectCompiler` n'a pas bougé
d'une ligne. C'est le résultat correct : le moteur cessait de jouer une carte à moitié, et
c'est la seule direction qu'un artefact réparé pouvait donner ici.

<a id="en-garde-revient"></a>
**✅ ET ELLE REVIENT LE 2026-08-26 — task-35, avec sa seconde instruction cette fois.** Le
`conditional` compile : sa condition est le prédicat `alone` que la **740.2.a** définit comme
terme de carte, et sa branche vise la **liaison** du premier pas (359.3.e.14). La carte
exécute donc `modifier:might:increase:this_turn → conditional:alone`, c'est-à-dire ce que son
texte imprime — jouables **18 → 19**, refusées 1 073 → **1 072**, liste jouable avec une unité
54 → **55**.

**Le trajet complet de cette carte vaut d'être lu d'un bloc**, parce qu'il montre les trois
façons de déplacer ces chiffres à la suite : elle est ENTRÉE à la task-23 tranche 2 avec un
artefact incomplet (un handler), elle est SORTIE à la task-27 quand l'artefact a été réparé
(une grammaire), et elle revient ici quand le moteur sait enfin lire ce que l'artefact porte
(un prédicat). À aucun moment le compilateur n'a été assoupli : c'est ce qu'il **sait faire**
qui a grandi.

<a id="trailing-clause-tarife"></a>
**⚠️ ET « ELLE EST SEULE » NE DÉCRIVAIT QU'UN IDIOME, PAS LA PERTE.** Le site
`ModifierGrantParser::trailingClause`, posé pour la tarifer, en a compté **14** au moment de
sa naissance et **13** après le correctif — sur **dix idiomes** sans rapport les uns avec les
autres. `En Garde` était **une ligne sur quatorze**. Ce qui avait été relu est la forme
« *then an additional* », jamais ce que la branche jetait ; le compte se fait en instrumentant,
et personne ne l'avait fait.

**Cinq des treize perdent dans l'AUTRE sens, et c'est le renseignement de la tranche** :
`Darius, Executioner` (×4) et `Garen, Commander` impriment « *Other friendly units have +1 [M]
**here*** » et leur artefact écrit `zone: null` — un bonus **GLOBAL** là où la carte le borne
à un battlefield. Le moteur y appliquerait donc **PLUS** que la carte, l'exact contraire de
l'arbitrage sûr que la deuxième puce invoque. Les huit autres se lisent une par une dans
`report-gaps` ; deux d'entre elles (`Crimson Pigeons`, `Friendship`) sont celles que
`RiftboundMightModifierFidelityTest` tenait déjà **sans qu'aucun journal ne les compte**, ce
que son propre docblock reprochait et qui est désormais faux.

**Rien de tout ça n'est réparé ici, et c'est délibéré** : un site se tarife d'abord, se
corrige ensuite, et corriger le « *here* » de cinq cartes est un chantier de ciblage
(`TargetPhraseParser`) et non de grant.

<a id="le-here-est-rendu"></a>
**✅ RÉPARÉ LE 2026-08-29 — task-43, tranche 1, et la phrase ci-dessus se trompait de
PARSEUR.** Le correctif n'est pas dans `TargetPhraseParser` : il ne pouvait pas y être, parce
que ce parseur avait **fini** son travail quand le mot arrive. « *units **here** have +1 [M]* »
est postnominal et il le lit depuis toujours (102 artefacts du corpus) ; « *units have +1 [M]
**here*** » est postposé au **montant**, donc il tombe dans la queue du grant, c'est-à-dire
chez `ModifierGrantParser`. Ce n'était pas un chantier de ciblage, c'était un **pont** entre
les deux — la cible est déjà résolue quand le mot se présente, et il ne restait qu'à la lui
rendre. Le site descend de **13 à 8**, et les trois autres ne bougent pas d'une carte.

**La FORME est celle du corpus et non celle du cadrage, et c'est mesuré.** Le dossier de la
task-43 annonçait « *le `target.zone` porte la Location de la SOURCE (`location_of_binding`,
l'idiome d'`Heroic Charge` et d'`En Garde`)* ». Cette forme dit « *là où CET objet-là se
trouve* » et demande donc un **binding** à désigner ; « here » n'en vise aucun — il vise la
**source** de la capacité, qu'une `static` ne nomme nulle part. Ce qui a été écrit est
`filter.namedConditions: ['is_at_my_battlefield']`, dont le `$comment` du schéma est la
définition mot pour mot (« *shares the SAME battlefield location as the ability's own
source* ») et que le moteur lit déjà (`#ici-lit-une-location`, où la 141.1.a.1 lui fait lire
une **Location** — Battlefield ou Base — plutôt que le seul battlefield que son nom dit).
Écrire un second idiome pour le même mot aurait été la « seconde façon de dire » que ce dépôt
refuse partout.

**ZÉRO SCHÉMA NE MONTE**, et ce n'est pas une économie : le prédicat est dans l'enum depuis
les huit cartes « *at my battlefield* », et le retenir tenait donc à une **mesure** plutôt
qu'à une décision — c'est ce que `docs/CARDAST.md` §3 demande (« *relire la règle citée avant
de tarifer un site* ») lu dans l'autre sens : relire ce que le schéma sait déjà dire avant
d'inventer.

**AUCUNE COLONNE NE BOUGE, et c'est L'ASSERTION de la tranche** : `riftbound:effects:coverage`
rend **19 / 123 / 1 038** et son `--format=json` est **identique au byte** — mesuré en rejouant
la commande sur les artefacts d'avant puis sur ceux d'après, et non déduit. C'est exact plutôt
qu'étonnant : les cinq cartes sont refusées sous `unsupported_ability: static`, donc le
compilateur ne lit jamais ce qu'elles portent. Une grammaire plus juste ne fait pas jouer une
carte de plus — elle **cesse de promettre** au moteur quelque chose que la carte ne dit pas,
et c'est la tranche 2 qui lira ce qu'elle vient de rendre lisible.

**Cinq artefacts diffèrent sur 1 180, d'une ligne chacun**, et aucun `binding_N` n'est
renumérotée : le prédicat n'est tiré d'aucun compteur, donc le diff de corpus ne porte que le
changement réel (`docs/CARDAST.md` §4). `deck-remeasure` rend **429 valeurs / 0 écart**, et la
ligne de base suivie ne bouge que d'un `generatedAt` — chaque quantile au chiffre près.

**`became_mighty` (709) reste dans `UnemittedEvent`, et le refus est RECONDUIT avec son
motif** (`UnemittedEvent` `#became-mighty-relu`). Le fait se produit désormais depuis **deux**
endroits sans point de passage commun — la résolution d'un `modifier` et la pose d'une
désignation par le Cleanup 323.2 — et deux autres suivront (le Buff, le mot-clef accordé). Un
détecteur écrit dans le seul handler de cette tranche crierait pour un sort et se tairait pour
un `[Assault 2]`, ce qui est **pire** qu'un silence. Les quatre capacités qui écoutent restent
donc inertes, et le compte des déclencheurs neutralisés ne bouge pas (**22**).

**La TROISIÈME source est arrivée le 2026-08-25 et le refus tient toujours** : un compteur de
Buff fait aussi franchir 5 à une Might (703), donc `became_mighty` a maintenant trois
producteurs de fait et toujours aucun point de passage commun. Le compte des quatre capacités
inertes ne bouge pas, et ce qui débloquerait l'événement n'a pas changé d'un mot — un
détecteur de **transition**, donc un champ de plus dans le snapshot.

**✅ LE REFUS EST LEVÉ LE LENDEMAIN — task-25**, et sa condition était écrite ici mot pour
mot : « *il arrive avec les quatre producteurs, pas avec le deuxième* ». La quatrième source
(le mot-clef accordé de la tranche 4) est arrivée, le point de passage unique est le Cleanup,
et le champ de plus dans le snapshot est `CardInstance::$lastObservedMight` (schéma **1.19**).
Les trois paragraphes ci-dessus sont gardés tels quels : ils sont le raisonnement qui a fait
attendre trois tranches plutôt que d'écrire un cri partiel, et c'est ce raisonnement qui a
raison. Détail : `#became-mighty-remesure`.

<a id="buff-remesure-offre"></a>
**ET 17 ET 63 DEPUIS LE 2026-08-25 AU SOIR** — tranche 3 de la task-23, le compteur de **Buff**
(426, 701-704). C'est le mouvement du **cas 1** de `#grain-action` pour la seconde fois de ce
dépôt : **aucune carte n'entre, deux reviennent au refus, huit changent de motif**.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 17 | **17** |
| exécutables sans effet | 65 | **63** |
| refusées | 1 098 | **1 100** |
| `unsupported_effect` | 77 | **69** |
| `targeting_effect` | 33 | **42** |
| déclencheurs neutralisés | 22 | **20** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **34** |

**Les deux listes de corpus ne bougent PAS**, et c'est exact : les deux cartes retournées au
refus (`Mistfall`, `Simian Ancestor`) n'y étaient pas — la première est un **Gear** à 3 Energy
que le balayage n'offre pas, la seconde une unité à 6 Energy + 1 Power d'un domaine que les
runes Mind du balayage ne produisent pas, le même motif que les sorts absents depuis la
task-16.

<a id="buff-sans-carte"></a>
**⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CE HANDLER AUJOURD'HUI**, exactement comme la 7b avant
que la tranche 1 ne lui ouvre `Chemtech Enforcer` (`#7b-sans-carte`, `#7b-atteint`). Les
**huit** porteuses d'une instruction `buff` sont refusées par la **forme de leur cible**, et
chaque ligne dit son travail :

| Carte | Détail du refus | Ce que la règle demande |
|---|---|---|
| `Fae Dragon` (sfd-101-221), `Kinkou Monk` (ogn-141-298) | `buff:determiner:up_to` | 355.13 — zéro à N cibles |
| `Navori Fighting Pit` (ogn-283-298) | `buff:filter:namedConditions` | « *a unit **here*** » (355.9.b) |
| `Peak Guardian` (ogn-223-298) | `buff:determiner:self` | « *buff **me*** » (355.15) |
| `Pit Rookie` (ogn-136-298) | `buff:filter:excludes` | « *another* friendly unit » (355.9.b) |
| `Showstopper` (ogn-270-298) | `buff:zone:base` | « *in your base* », une seconde source de candidats |
| `Spirit's Refuge` (ogn-063-298) | `triggered:buff` | 355.5.b — une capacité déclenchée qui cible |
| `Stand United` (ogn-053-298) | `modifier:determiner:each` | son **second** pas, pas son Buff |

**`Stand United` est la plus proche** : son `buff` compile pour de bon, et seule la phrase
suivante la retient (« *Buffs give an additional +1 [M] to friendly units this turn* », un
`modifier` à cible `each`). Ce qui la débloquerait est donc un pas de la 355.10.d et non le
Buff. `RiftboundEffectCompilerTest` `#buff-sans-carte` verrouille ces sept formes une par une,
**daté** : le jour où l'une s'ouvre, ce test rougit.

<a id="grant-keyword-remesure"></a>
**ET 18 ET 63 DEPUIS LE 2026-08-25 AU SOIR** — tranche 4 de la task-23, la couche **Ability**
(477.2) et le point fixe de la 476. **Une seule carte entre**, huit changent de motif ou de
détail, aucune ne sort — le plus petit mouvement de tout ce chantier, et il est mesuré plutôt
qu'espéré.

| | tranche 3 | tranche 4 |
|---|---|---|
| jouables avec effet | 17 | **18** |
| exécutables sans effet | 63 | **63** |
| refusées | 1 100 | **1 099** |
| déclencheurs neutralisés | 20 | **20** |
| `unsupported_node` | 169 | **163** (`modifier:layer:ability` ×9 disparaît) |
| `unsupported_keyword` | 195 | **200** (`grant_keyword:*` ×5 entre) |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **35** |

**L'entrante est `Cleave`** (ogn-004-298), « *[Action] — Give a unit [Assault 3] this turn* »,
1 Energy. Les **neuf** cartes que `modifier:layer:ability` retenait se répartissent ainsi, et
chaque ligne dit ce qui la retient *maintenant* :

| Carte | Ce qui la refuse après la tranche 4 |
|---|---|
| `Cleave` (ogn-004-298) | **rien** — elle est jouable |
| `Block` (ogn-057-298) | `unsupported_keyword: grant_keyword:tank` (815, une assignation) |
| `Vault Breaker` (unl-010-219), `Gem Jammer` (sfd-007-221) | `grant_keyword:ganking` (une permission de Move) |
| `Fading Memories` (ogn-180-298), `Turn to Dust` (unl-070-219) | `grant_keyword:temporary` (816, un Kill de fin de tour) |
| `Brynhir Thundersong` (ogn-026-298), `Decree of Rage` (ven-015-166) | `modifier:operation:restrict_permission` |
| `Decree of Insight` (ven-061-166) | `modifier:operation:ignore_keyword` |

**Pourquoi UNE seule et pas les trente-six porteuses d'un `[Assault]`/`[Shield]` accordé** :
`modifier:layer:ability` ne retenait que **9 cartes**, les autres étant déjà refusées plus
haut. Les sept qui portaient pourtant la forme acceptée (cible unique, montant constant,
durée connue) restent dehors pour une raison qui n'a rien à voir avec la couche —
`additional_cost` pour trois (`Blood Rush`, `Square Up`, `Gust Monk`),
`trigger_subject_unknown` pour deux (`Heart of the Tempest` ×2), et un `grant_keyword`
d'un autre mot-clef sur la même carte pour les deux dernières.

<a id="une-action-enfin"></a>
**⚠️ ET C'EST LA PREMIÈRE CARTE EXÉCUTABLE DU CORPUS À PORTER `[Action]` SEUL** (806.1), ce que
la tranche n'avait pas prévu. `.agent/moteur.md` écrivait sous `showdown` que « *aucune carte
exécutable du corpus ne porte `[Action]` seul* » et que « *le lecteur existe
(`RiftboundEffectCompiler::isAction()`), il n'a simplement pas d'`[Action]` pure à trouver* » ;
il en a une. **Un Showdown offre donc enfin autre chose que la passe du Focus** (347.1), et
`RiftboundSeatOfferTest` `#une-action-enfin` le constate sur un plateau réel.

> **⚠️ FAUX, MESURÉ ET CORRIGÉ LE LENDEMAIN (task-24, 2026-08-25).** `Cleave` est la
> **neuvième** et non la première : sur les dix-huit cartes exécutables, neuf portent
> `[Action]` seul, et six d'entre elles compilent depuis la **task-16** — `Falling Comet`
> (ogn-085-298), `Final Spark`, `Hextech Ray`, `Incinerate`, `Void Seeker`, `Blast of Power`.
> Ce qui a été relu ici est la phrase de la task-06, jamais le corpus ; le compte se fait en
> une ligne (les cartes de `riftbound:effects:coverage --format=json` dont le texte imprime
> `[Action]` et pas `[Reaction]`) et personne ne l'avait fait.
>
> **Ce que la tranche 4 a réellement apporté reste vrai et se dit autrement** : `Cleave` est la
> première carte à porter `[Action]` seul dont l'effet soit un **`grant_keyword`**, et la
> première dont la cible se satisfasse d'une unité à la **Base** (355.9.a.1) — les six de la
> task-16 exigent « *at a battlefield* » ou tuent. Ce qui est faux est le « première » nu.

**Ce que ça déclenchait est FAIT — task-24, le 2026-08-25.** La même entrée disait « *le jour
où une `[Action]` deviendra exécutable, c'est aussi ce jour-là qu'il faudra étendre le Smart
Pass (task-12) à cette fenêtre* » ; c'est écrit, avec la mesure qui montre que le jour en
question était le 2026-08-15. Un siège humain sans `[Action]` payable ne voit plus le
Showdown : le moteur passe pour lui, sans ligne de journal, et ce qui disparaît est l'attente
et jamais l'événement (la 347.2.a compte toujours ses deux passes).

<a id="became-mighty-remesure-offre"></a>
**ET 18 ET 59 DEPUIS LE 2026-08-25 — task-25, `became_mighty` (709).** C'est le mouvement du
**cas 1** de `#grain-action` pour la troisième fois, et le plus net des trois : **aucune carte
n'entre, quatre capacités reviennent au refus, aucune ne change de motif**.

| | task-23 tranche 4 | task-25 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **59** |
| refusées | 1 099 | **1 103** |
| déclencheurs neutralisés | 20 | **16** |
| `unsupported_trigger` | 79 | **83** |
| liste jouable, plateau vide | 28 | **26** |
| liste jouable, une unité au Battlefield | 35 | **33** |
| Chosen Champions exécutables | 7 / 4 | **5 / 3** |

**Les deux listes de corpus perdent les mêmes deux cartes**, et c'est ce qui les rend lisibles :
`Fiora, Worthy` ×2 est une Unit Champion à 3 Energy que le balayage offrait, donc elle sort des
deux ; `Grand Duelist` ×2 est une **Legend**, que le montage pose et qu'aucune main ne tient —
elle n'y était pas et n'en sort pas. L'écart entre les deux listes reste **7**, inchangé : rien
de ce que la tranche déplace ne cible.

<a id="ganking-remesure"></a>
**ET 18 ET 61 DEPUIS LE 2026-08-25** — tranche 1 de la task-28, **Ganking** (810). C'est le
SECOND mouvement du dépôt dont la cause soit un **applicateur** (`#assault-shield-remesure`
était le premier) : `StandardMove` applique la 144.4.c.1, donc le compilateur cesse de refuser
une carte qui porte ou accorde ce mot-clef.

| | task-27 | task-28 tranche 1 |
|---|---|---|
| jouables avec effet | 17 | **18** |
| exécutables sans effet | 59 | **61** |
| refusées | 1 104 | **1 101** |
| déclencheurs neutralisés | 16 | **17** |
| `unsupported_keyword` | 200 | **182** (`ganking` ×16 et `grant_keyword:ganking` ×2 disparaissent) |
| liste jouable, plateau vide | 26 | **27** |
| liste jouable, une unité au Battlefield | 32 | **33** |

**TROIS cartes seulement quittent le refus, sur les vingt-six qui impriment `[Ganking]` et les
vingt-neuf qui l'accordent** — et c'est le renseignement de la tranche :

| Carte | Où elle va | Ce qu'elle porte |
|---|---|---|
| `Vault Breaker` (unl-010-219) | **jouable avec effet** | « *Give a unit [Assault 2] **and** [Ganking] this turn* » — la seule carte du corpus dont une résolution pose **deux familles** de mots-clefs |
| `Laurent Bladekeeper` (sfd-096-221) | **exécutable sans effet** | `[Ganking]` nu et rien d'autre |
| `Nocturne, Horrifying` (ogn-194-298) | **exécutable sans effet**, par le cas 1 de `#grain-action` | `[Ganking]` plus un déclencheur sur `card_seen_while_looking`, que rien n'émet — d'où le +1 des déclencheurs neutralisés |

**QUINZE cartes changent de motif** vers un refus plus profond, et chacune dit son travail :
`Vi, Destructive` (ogn-036-298) et son second tirage (ven-167-166) sous
`unsupported_ability: activated`, `Kai'Sa, Evolutionary` (ogn-112-298 et son ×a) sous
`unemitted_event: conquered`, `Kayn, Unleashed` (ogn-189-298, ogn-189-000) sous
`unsupported_ability: static`, `Yasuo, Windrider` (ogn-205-298, ogn-205a-298, sfd-235-221,
sfd-235-star-221) et `Revna the Lorekeeper` (unl-005-219) sous `unsupported_trigger: filters`,
`Yi, Honed` (ogs-009-024) sous `unsupported_ability: replacement`, `Pyke, Dockside Butcher`
(unl-028-219, unl-028a-219) sous `unsupported_ability: additional_cost`.

**⚠️ `Gem Jammer` (sfd-007-221) n'entre PAS, contrairement à ce que le cadrage annonçait.**
Le dossier la nommait à côté de `Vault Breaker` comme l'une des deux cartes que
`grant_keyword:ganking` retenait, et les deux l'étaient bien — mais son `grant_keyword`
compile désormais et **sa capacité déclenchée qui cible** la retient (355.5.b) :
`targeting_effect: triggered:modifier:grant_keyword:ganking:this_turn`. Ce que sa ligne dit
maintenant est plus juste qu'avant, ce qui est le comportement voulu — et le cadrage comptait
deux entrantes là où il y en a une.

**Un mot-clef qui refusait une carte n'était pas son seul obstacle**, c'était le premier
rencontré : c'est la leçon que ces quinze lignes ajoutent au dossier, et elle vaut pour les
quatre motifs de `unsupported_keyword` qui restent (`accelerate` 39, `deflect` 37,
`ambush` 21, `tank` 20).

<a id="ambush-remesure"></a>
**ET 18 ET 63 DEPUIS LE 2026-08-25** — tranche 2 de la task-28, **Ambush** (822). Le
mouvement a **exactement la même forme** que celui de Ganking, ce qui est le renseignement de
la task entière : deux cartes entrent sur les vingt et une que le mot-clef retenait, et
dix-neuf sont refusées plus profond.

| | task-28 tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 61 | **63** |
| refusées | 1 101 | **1 099** |
| déclencheurs neutralisés | 17 | **17** |
| `unsupported_keyword` | 182 | **161** (`ambush` ×21 disparaît en entier) |
| liste jouable, plateau vide | 27 | **29** |
| liste jouable, une unité au Battlefield | 33 | **35** |

**Les deux entrantes** : `Inferna` (unl-002-219, 2 Energy Fury) porte `[Ambush]` **et**
`[Assault 2]` — la première carte du corpus dont deux familles de mots-clefs cohabitent à
l'imprimé, l'une appliquée par le `LayersResolver` et l'autre par `AmbushPermission` — et
`Soulspinner` (ven-123-166, 3 Energy Order) porte `[Ambush]` **nu**. Les deux entrent dans les
**deux** listes de corpus, à la différence des entrantes de la tranche 1 : leur coût est en
Energy seule, que les runes Mind du balayage produisent (164.2.a).

**Les dix-neuf autres** se répartissent sur six motifs, et chacun dit son travail :
`unsupported_ability: static` (`unl-060-219` ×2, `unl-120-219` ×2, `ven-179-166`),
`unsupported_trigger: filters` (`unl-149-219` ×2, `ven-183-166`) et `: logic`
(`unl-143-219` ×2), `unemitted_event: gains_attacker_designation` (`unl-176-219` ×2) et
`: combat_won` (`unl-114-219`), `unsupported_node: marked_damage` (`ven-017-166`,
`ven-186-166`) et `: optional` (`unl-021-219`), `targeting_effect:
grant_keyword:determiner:each` (`unl-012-219`, `unl-071-219`), et
`unsupported_ability: additional_cost` (`unl-166-219`).

**Le compte des mots-clefs qui restent est descendu de 200 à 161 en deux tranches**, et les
quatre têtes sont celles que le hors-périmètre de la task nomme : `accelerate` 39,
`deflect` 37, `tank` 20, `weaponmaster` 15.

<a id="activees-remesure"></a>
**ET 18 ET 63 LE 2026-08-25 — task-29, tranche 1, les capacités activées (377, 399, 401-406).**
**AUCUNE colonne ne bouge**, et c'est le premier mouvement de ce dossier dont la mesure
d'entrée l'avait annoncé **avant** la première ligne de code.

| | task-28 | task-29 tranche 1 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **63** |
| refusées | 1 099 | **1 099** |
| déclencheurs neutralisés | 17 | **17** |
| listes de corpus | 29 / 35 | **29 / 35** |

**Ce qui bouge est la PRÉCISION des refus**, et c'est le seul mouvement de ce genre depuis que
la task-04 a remplacé 361 `unsupported_ability: triggered` opaques par des motifs nommés : les
**172** `unsupported_ability: activated` deviennent **140 refus nommés sur dix familles**, et
**32 cartes** tombent sur un motif plus profond (`unsupported_effect` 69 → **97**, `attach`
×28 arrivant en tête ; `targeting_effect` 45 → **49**). `unsupported_ability` descend de 410 à
**378**.

| Famille | cartes | Ce qu'elle demande |
|---|---|---|
| `activated_cost:exhaust` | **58** | 357.2 — un coût non standard, et **105 des 106** du corpus sont un `exhaust:self` |
| `activated:use_restriction` | **56** | 377.2.b / 383.3.e — une condition qui décide *quand* le geste est offert |
| `activated_cost:disempower` | 6 | 357.2 |
| `activated_cost:recycle` | 5 | 357.2 |
| `activated_cost:kill` | 4 | 357.2 |
| `activated:cost_modifier` | 4 | 403.2 / 403.3 — la 356.4 vue depuis l'autre porte |
| `activated_cost:power_without_domain` | 3 | 163.2.b — le Power Universal, qu'aucune source ne produit |
| `activated_cost:discard` | 2 | 357.2 |
| `activated_cost:spend_buff` | 1 | 702.2.b — et c'est le **premier appelant** que `Buff::spend()` attendait |
| `activated_cost:xp` | 1 | 163 ne compte que l'Energy et le Power ; `unl-126-219` est seule |

<a id="tranche-1-sans-carte"></a>
**⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CE PROCESSUS AUJOURD'HUI**, et c'est un ÉCART AU CADRAGE
**mesuré avant d'écrire** plutôt que découvert après. Sur les 242 capacités activées du corpus,
**97 ont un coût standard** (Energy / Power seuls) et **deux seulement** portent un effet que ce
moteur compile — les deux de `Renata Glasc, Mastermind` (sfd-088-221 et son tirage jumeau). Or
cette carte porte une **troisième** capacité `static` (« *Use my abilities only while I'm at a
battlefield* », une 377.2.b), donc `#grain-action` la refuse entière.

C'est le troisième « écrit et inatteignable » de ce dépôt après `discard` (7b,
`#7b-sans-carte`) et `buff` (`#buff-sans-carte`), et les deux précédents ont été ouverts par
une tranche ultérieure. **Celle-ci le sera par la tranche 2** : `exhaust:self` ouvre **sept**
cartes — `Blind Monk` ×2, `Bounty Hunter` ×2 et leurs deux tirages `-star`, `Heart of Dark
Ice` — et deux de plus avec `discard` et `kill` (`Poro Snax`, `Sky Cruiser`).

<a id="activees-couts-remesure"></a>
**ET 18 ET 71 LE 2026-08-25 — task-29, tranche 2, les coûts NON STANDARD de la 357.2.**
**HUIT cartes entrent**, et les deux listes de corpus ne bougent PAS — ce qui n'est pas une
contradiction mais la distinction que ce fichier énonce depuis la task-16 : cette commande
compte des **compilations**, les deux listes comptent ce qu'une **main** peut offrir.

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **71** |
| refusées | 1 099 | **1 091** |
| déclencheurs neutralisés | 17 | **17** |
| `unsupported_ability` | 378 | **318** (`activated_cost:exhaust` ×58 disparaît en entier) |
| listes de corpus | 29 / 35 | **29 / 35** |

**Les huit sont des LEGENDS et des GEAR**, et c'est ce qui explique les listes immobiles :
`Blind Monk` (ogn-257-298, ogn-304-298 + `-star`) et `Bounty Hunter` (ogn-267-298,
ogn-309-298 + `-star`) sont des **Legends**, `Poro Snax` (sfd-046-221) et `Heart of Dark Ice`
(sfd-052-221) des **Gear**. Aucune n'arrive par une main — les premières par la 107.4.d, les
secondes parce que `RiftboundPlayableCards::kindOf()` ne classe pas encore les Gear (351.1).

<a id="la-legend-zone-est-sur-le-board"></a>
**⚠️ ET C'EST CETTE MESURE QUI A TROUVÉ UNE ZONE MANQUANTE** : la 107 est « *The Board* » et la
108 « *Non-Board Zones* » — la **107.4** y met la **Legend Zone**, et la 107.4.c dit que le
Champion Legend qui s'y trouve « *is a Game Object* ». La tranche 1 ne cherchait ses sources
qu'à la Base et aux Battlefields, donc la 380 (« *while on the Board* ») était appliquée à deux
zones sur trois.

**Ce n'est pas un retard, c'était une impasse** : un Legend n'arrive JAMAIS par une main — le
montage le pose (104) et rien ne l'en sort (107.4.d) —, donc ses capacités activées auraient
été écrites et **inatteignables pour toujours**, sans qu'aucun test de main ne rougisse. Les
deux lecteurs sont corrigés ensemble, l'offre et le refus (`RiftboundMoveView` `#retenue`).

<a id="trois-fois-le-meme-defaut"></a>
**⚠️ ET LE MÊME DÉFAUT S'EST PRÉSENTÉ TROIS FOIS SUR CE CHANTIER** — « un lecteur qui suppose
que l'item pendant est une **carte** » — et il ne s'annonce pas de la même façon, ce qui est le
renseignement :

| Où | Comment il se manifeste |
|---|---|
| `RiftboundTargetChoice::requirementsOf()` | **silencieux** — `[]` se lit « elle ne cible rien », donc résolution en visant `null` (359.3.e.6) |
| `RiftboundSessionProjection::targetDetail()` | **bruyant** — « *no card in the Chain zone* » |
| `RiftboundPlayCardAction::chooseTarget()` | **bruyant** — « *stopped being playable mid-choice* » |

Les deux derniers ont été trouvés **par le premier test sur une carte réelle** et pas par
lecture ; le premier, corrigé en tranche 1 « avant d'en avoir besoin », aurait tenu
indéfiniment sans rien dire. C'est l'argument de `docs/CARDAST.md` transposé au moteur : un
défaut bruyant se trouve, un défaut silencieux se cherche.

<a id="might-bonus"></a>
**UNE QUATRIÈME SOURCE D'ARITHMETIC DEPUIS LA TASK-30 (tranche 1, 2026-08-25) — le Might
Bonus d'une carte ATTACHÉE (137, 718.4, 434.1.d), et elle ne déplace AUCUNE colonne.**
C'est la première entrée du calcul de la 477.3 qui ne se lise pas sur l'objet dont on demande
la Might : elle se lit sur les cartes qui lui sont attachées (`Boardgame::attachedTo()`), donc
c'est la seule qui ait besoin du plateau.

**Le régime est celui du Buff et pas celui d'un effet** — ⚖️ n°1 de la task-30 (Raulnet,
option A) : une **source** recalculée à chaque lecture, jamais un `ActiveEffect` posé à
l'attache. La 137.3.a ne laisse pas vraiment le choix, « *stops applying **as soon as** the
card … is no longer Attached* » : la durée d'un Might Bonus n'est pas une durée, c'est
l'**attache elle-même**. Stocké, il aurait fallu le retirer, et un chemin de détachement
oublié l'aurait fait survivre à son gear. L'assertion qui distingue les deux options n'est
donc pas la valeur — un effet stocké rendrait le même 6 — mais l'**absence** : un test affirme
que `activeEffects` reste vide (`LayersResolverTest`).

**AUCUN SCHÉMA NE MONTE, et c'est mesuré plutôt que décidé** : `CardInstance::$attachedToInstanceId`
**existait déjà**, sérialisé dans les deux sens depuis longtemps, et n'avait **aucun
écrivain** — le grep que le docblock d'`UnemittedEvent::Attach` promettait. La tranche a donc
trouvé son champ écrit et sa version inchangée à **1.21** ; ce qu'elle ajoute est un
**lecteur** et deux règles de ménage, pas une donnée.

**La 719.5 est écrite en DEUX endroits, et le partage est celui de la 124.1 mot pour mot** :
la moitié qui porte sur l'objet lui-même vit dans `CardInstance::moveTo()` (un attaché qui
quitte le Board cesse d'être attaché — fondé sur la 719.3, « *at the same location* », puisque
le règlement ne dit rien en propre de ce cas-là), et celle qui porte sur les **autres** objets
vit au Cleanup (`Cleanup::detachFromAbsentTopMost()`), parce qu'une `CardInstance` ne connaît
pas le plateau (§7.3). Le mot qui les distingue de la 124.1 est « *remaining* » : la 124.1
**efface**, la 719.5 ne fait que **couper le lien** — un gear dont l'unité meurt reste
exactement où il était.

**Et un Move emporte les attachés** (719.3.a), dans `StandardMove::relocate()`. Le pas rendu
ne nomme que l'unité : la 718.5.c dit qu'un attaché « *cannot be moved separately* » et la
434.4.a que le changement de location d'une attache « *is not a Move* », donc l'inscrire ferait
crier `move_completed` (453) pour une carte que personne n'a bougée.

**Couverture INCHANGÉE au chiffre près** — 18 jouables / 71 exécutables / 1 091 refusées, 17
déclencheurs neutralisés, les deux listes de corpus à 29 et 35 : la tranche ne touche ni au
compilateur ni à l'offre, elle apprend au résolveur à lire un état que rien ne pose encore.

<a id="attach-remesure"></a>
**ET 18 ET 93 DEPUIS LE 2026-08-25 — task-30, tranche 2, le handler `attach` (434) et son
émetteur `attached`.** C'est le plus gros mouvement de la SECONDE colonne depuis Assault et
Shield, et le premier du dépôt où un handler et un émetteur écrits dans le même commit
déplacent les chiffres dans les **deux** sens en même temps.

| | task-29 | task-30 tranche 2 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 71 | **93** |
| refusées | 1 091 | **1 069** |
| déclencheurs neutralisés | 17 | **14** |

**VINGT-CINQ Equipment entrent, TROIS cartes reviennent au refus** — d'où le +22 net. Les
entrantes sont exactement celles dont le `[Equip]` était le seul obstacle
(`unsupported_effect: attach` ×28, moins trois refusées plus profond) : `Serrated Dirk`,
`Recurve Bow`, `Skyfall of Areion`, `Doran's Shield`, `Brutalizer`, `Guardian Angel`,
`Experimental Hexplate`, `World Atlas`, `Doran's Blade`, `Hexdrinker`, `Warmog's Armor`,
`Trinity Force`, `Boneshiver`, `Doran's Ring`, `Boots of Swiftness`, `Cull`,
`Eye of the Herald`, `B.F. Sword`, `Sacred Shears`, `Blighted Battleaxe`, `Soul Sword`,
`Hunter's Machete`, `Pendulum Blade`, `Hand Hammer`, `Jagged Cutlass`.

**AUCUNE n'entre dans la première colonne**, et c'est exact : un `[Equip]` est une capacité
**activée** (818.1), pas un effet de Play — la carte est donc « exécutable sans rien
exécuter » au sens de cette colonne, comme les porteuses d'`[Assault X]` de la task-23.

**Les QUINZE Equipment qui restent dehors** le sont pour autre chose que leur `[Equip]`, et
chaque ligne dit son travail : `unsupported_keyword` ×7 (`quick_draw` sur `Long Sword`,
`Sterak's Gage`, `Cloth Armor`, `Spinning Axe` ; `unique` sur `Forgefire Cape`,
`Rabadon's Deathcrown`, `Shurelya's Requiem`), `unsupported_ability` ×6 (`Svellsongur`,
`The Zero Drive`, `Last Rites`, `Blade of the Ruined King`, `Hextech Gauntlets`,
`Shady Spectacles`), `unsupported_effect: gain_xp` ×1 (`Shepherd's Heirloom`) et
`trigger_subject_unknown` ×1 (`Edge of Night`).

<a id="attach-emetteur"></a>
**ET TROIS CARTES RETOURNENT AU REFUS — le cas 1 de `#grain-action` pour la QUATRIÈME fois.**
`attach` quitte `UnemittedEvent` pour `GameEvent` (7 émetteurs → **8**, 27 verdicts → **26**),
donc la capacité qui l'écoutait cesse d'être inerte :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Aphelios, Exalted` (sfd-049-221, sfd-224-221, sfd-224-star-221) | `unsupported_trigger` — son sujet est `unrecorded/any` |

**Les écoutantes sont DEUX noms et non trois**, et le cadrage se trompait : `UnemittedEvent`
écrivait « ×3 écoutantes » en comptant les **artefacts** d'une seule des deux cartes.
`Jax, Unrelenting` (sfd-119-221, sfd-119a-221) est la seconde, et elle était déjà refusée
ailleurs (`unsupported_keyword: weaponmaster`) — le cas de `Fae Dragon` avec `buff_spent`
(`#fae-dragon-ne-bouge-pas`), reproduit à l'identique.

<a id="equip-zero-ligne"></a>
**⚠️ ET `[Equip]` N'A DEMANDÉ AUCUNE LIGNE AU CHEMIN D'ACTIVATION**, ce qui est la trouvaille
de forme de la tranche. `fromKeywordId` n'est lu **nulle part** dans `src/` — un grep le dit —
donc la task-29 offrait déjà ces quarante capacités comme n'importe quelle `kind: activated` ;
seul leur **effet** les refusait. Le handler écrit, elles entrent sans qu'une ligne de
`RiftboundActivations` ni de `PlayCard::activate()` change. C'est exactement ce que la
818.1.c.2 dit — « *Equip is functionally short for "[Cost]: Attach this gear to a unit you
control"* » : un raccourci d'écriture, pas un mécanisme.

**Le seul effet de ce moteur dont la cible ne se lise pas dans `target`** : un nœud `attach`
porte **deux** sélecteurs, `target` (`determiner: self` sur les 40 — la 818.1.b attache « *the
card with Equip* ») et `attachTo` (la Target de la 818.1.b.1). `ExecutableEffect::targetField()`
dit lequel des deux la 355.8 met en question, et le compilateur refuse tout `attach` dont le
`target` n'est pas `self` — c'est ce qui écarte les huit cartes non-Equipment qui attachent
**autre chose qu'elles-mêmes** (`Angle Shot`, `Grandmaster at Arms`…), lesquelles demanderaient
de désigner deux objets là où la 355.8 n'en pose qu'un.

<a id="might-a-la-base"></a>
**⚠️ ET LA TRANCHE A TROUVÉ UN DÉFAUT PLUS VIEUX QU'ELLE — la Might servie à la BASE était
l'IMPRIMÉE.** `RiftboundBaseView` décrivait ses cartes par le corpus et n'écrasait jamais
`might`, là où `RiftboundBattlefieldView` `#might` le fait depuis la task-23. Un `+2 [M] this
turn` (477.3) ou un compteur de Buff (703) posés sur une unité **à sa Base** produisaient donc
déjà un écran qui affiche 3 pendant que le Cleanup compare 5 — le défaut date de la task-23 et
personne ne l'avait vu, parce qu'il fallait pour s'en apercevoir une unité de Base dont la
Might courante diffère de l'imprimée.

Ce que la task-30 change est la **fréquence** : une unité s'équipe le plus souvent chez elle
avant de marcher, donc le cas cesse d'être rare. Corrigé dans la même tranche — la Base sert
`UnitMight::of()` comme le Battlefield —, et c'est le test d'API de l'équipement qui l'a
trouvé, pas une lecture.

<a id="effect-text-actif"></a>
**ET L'EFFECT TEXT DEVIENT ACTIF SOUS ATTACHEMENT — task-30, tranche 3 (2026-08-25), et la
tranche 2 avait besoin d'elle.** Les trois colonnes ne bougent pas (18 / 93 / 1 069, 14
déclencheurs neutralisés, les deux listes de corpus à 29 et 35), et ce qui bouge est une
**offre** que ces colonnes ne comptent pas.

**La tranche 2 avait transformé un silence EXACT en perte silencieuse**, et c'est la trouvaille
de celle-ci. Tant que rien ne pouvait attacher, ignorer la section 136 était exact — la 136.2.b
la rend inactive, donc il n'y avait rien à honorer, et `EffectTextIsNotCompiledTest` le tenait
sur le fichier du compilateur. L'attache a un producteur depuis la tranche 2 : équiper un
`Doran's Shield` **réveille** son `[Tank]` (136.2.b), que rien n'applique.

**Le refus se pose donc sur `[Equip]` et pas sur la carte**, ce qui est le cas 2 de
`#grain-action` transposé — « la carte est jouable et son Move est refusé » devient « la carte
est jouable et son `[Equip]` est refusé ». Poser le gear sur le Board ne ment sur rien
(359.2.c) ; c'est l'attache qui mentirait.

**Le critère est « chaque capacité de la section ÉCOUTE »**, et il n'y a aucun jugement à
porter : une capacité de la section 136 n'a qu'une façon d'agir dans ce moteur (718.3,
écouter), donc un `keyword`, un `static` ou un `unresolved` n'est pas honoré — et un
`triggered` dont l'événement n'a pas d'émetteur est **inerte**, donc pas un écouteur non plus.
Une section **vide** est honorée : les dix Equipment sans Effect Text n'ont rien à honorer
(136.2.a).

Mesuré : **11 Equipment sur 40 gardent leur `[Equip]`** — les dix à section vide plus
`Sacred Shears` —, **29 le perdent**. Sur les 25 Equipment **exécutables**, il en reste
**trois** d'équipables : `B.F. Sword`, `Doran's Blade` et `Sacred Shears`.

<a id="une-seule-ecoute"></a>
**⚠️ ET UNE SEULE CARTE DU CORPUS ÉCOUTE PAR SA SECTION 136**, mesuré avant d'écrire :
`Sacred Shears` (sfd-172-221), `permanent_killed` → `draw`. Les quatorze autres `triggered`
d'Effect Text sont bloquées par leur événement (`conquered` ×4, `move_completed` ×2,
`gains_*_designation` ×2, `cleanup_started` ×1 — tous sans émetteur) ou par leur effet
(`create_token` ×2, `repeat`, `optional`, `conditional` ×2, `banish`, `gain_point`,
`cost_gated`, `modifier`), le plus souvent par les deux.

`Eye of the Herald` — la carte qui a ouvert tout ce chantier côté deck-analyse — reste dehors
**par son effet et non par sa section** : son `create_token` n'a pas de handler. C'est le
« nommé, pas promis » du cadrage, vérifié.

**Le rang seul avait cessé d'être une adresse**, et c'est le schéma **1.22** :
`ChainItem::$sourceAbilitySection` dit de laquelle des deux listes un `sourceAbilityIndex`
parle. `Sacred Shears` est le cas réel — son `abilities[0]` est son `[Equip]`, son
`effectTextAbilities[0]` est le déclenchement qui pioche, et résoudre l'un pour l'autre
attacherait un gear là où il faut piocher. **La couche de diagnostic avait payé cette leçon à
la task-20** (`DiagnosticNode::$section`) ; le moteur ne l'apprend qu'ici, parce qu'il
n'atteignait pas la seconde liste avant.

**Une carte attachée ÉCHANGE une liste contre l'autre**, elle n'en gagne pas une seconde : la
135.4 rend son Rules Text **Inactive** pendant ce temps. C'est la moitié qu'un test tient à
part (`RiftboundTriggerDetectorTest`), et elle n'était pas gratuite — la première rédaction
laissait le gear écouter deux fois.

**Et « *me* » désigne le PORTEUR** (136.2.d, 718.3), ce qui est la seule chose que le détecteur
ne pouvait pas deviner : `selfInstanceId` porte cette identité à côté de l'`instanceId` du gear,
et le contrôleur comparé par la 383 est celui du porteur — la 718.5.e rend le cas observable, un
gear adverse attaché à une unité amie écoutant pour l'ami.

<a id="conditional-remesure"></a>
**ET 19 ET 89 DEPUIS LE 2026-08-26 — task-35, le `conditional` EXÉCUTÉ (740, 359.3.d).** C'est
la **cinquième** façon de déplacer ces chiffres, après l'émetteur, l'applicateur, l'artefact
réparé et la classification : un **prédicat de plateau**. Rien n'a été assoupli — le nœud
`conditional` reste refusé, sa condition ne l'est plus quand le règlement la nomme.

| | task-38 | task-35 |
|---|---|---|
| jouables avec effet | 18 | **19** |
| exécutables sans effet | 89 | **89** |
| refusées | 1 073 | **1 072** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_node` | 190 | **189** |
| dont `conditional` | **32, opaque** | **0** — scindé en huit lignes nommées |
| liste jouable, plateau vide | 48 | **48** |
| liste jouable, une unité au Battlefield | 54 | **55** |

**UNE SEULE carte entre — `En Garde`** (`#en-garde-revient`), et c'est ce que la mesure
d'entrée annonçait : sur les 38 nœuds `conditional` qui bloquent une carte, **un seul** porte
le prédicat `alone` de la 740.2.a.

**Ce qui bouge vraiment est la LISIBILITÉ du refus**, et c'est le mouvement que la task-29
tranche 1 avait fait pour `unsupported_ability: activated` : `conditional` comptait 32 cartes
sans jamais dire quel travail les rouvrirait. Il en compte **zéro**, et huit lignes le
remplacent — `conditional:existence` 18, `conditional:replaces_previous` 6,
`conditional:comparison` 2, `conditional:event_occurred:*` 2, `conditional:logical` 1,
`conditional:within_range` 1, `conditional:named:is_mighty` 1.

<a id="conditional-tranche-2"></a>
**ET RIEN NE BOUGE À LA TRANCHE 2 — 19 / 89 / 1 072 au chiffre près, et c'est le résultat.**
Les **trois** formes que le cadrage désignait sont bloquées, chacune pour une raison
**différente**, et aucune n'est celle qu'il annonçait :

| Ce qui était demandé | Ce que le corpus en dit |
|---|---|
| `statComparison` sur Might (708) | **une carte**, `Unsung Hero`, et c'est « *If I **was** Mighty* » — un Deathknell, donc un look-back |
| `controls` (190) | **aucune forme propre** — les seize `existence` restantes demandent un compte, un tag, un type ou un état nommé |
| `event_occurred` sur `scoredThisTurn` | **aucun producteur** (`#pas-de-scoredthisturn`) |

**Ce qui bouge est la lisibilité, une seconde fois** : `conditional:existence` comptait 18
cartes sous un mot et en compte **zéro**, remplacé par quatre lignes —
`:named_conditions` 7, `:count` 3, `:reference` 2, `:tags` 2 — plus **`conditional:look_back`
4**. Onze lignes nommées là où la task-35 en a trouvé une.

**Un seul refus se déplace, et c'est un refus plus PROFOND** : `Hallowed Tomb` passe de
`conditional:existence` à `unsupported_node: optional` (16 → 17), parce que sa condition
compile désormais — `ChampionZoneIsEmpty` (108.3), la seule autre `existence` qu'un plateau
sache honorer, trouvée par la mesure et non prévue.

<a id="le-look-back-est-reel"></a>
**⚠️ ET LA 708 N'EST PAS BLOQUÉE PAR LE RÉSOLVEUR MAIS PAR LA ZONE.** Le cadrage écrivait
« *`statComparison` sur Might (708, **le résolveur**)* », donc supposait que le travail était
de lire une Might. `Unsung Hero` est un **Deathknell** : quand sa capacité résout, sa carte est
déjà au Trash (808.1.d.2), la 711 y rend la Might **imprimée** et la 359.3.e.12 la déclare
indéfinie. Un prédicat y répondrait **toujours faux**, donc la carte serait jouable en
promettant une condition qui ne tient jamais — le silence que `#tout-ou-rien` refuse.

**Le ⚖️ n°1 valait donc plus cher qu'annoncé** : il nommait le look-back sur
`Death from Below`, dont la 419.3 est de toute façon sans producteur, et le corpus en compte
**quatre capacités réelles et atteignables** — `Unsung Hero`, les deux `Lonely Poro` et
`Loyal Poro`. La détection est `GameEvent::looksBack()` et jamais un temps grammatical : c'est
l'ÉVÉNEMENT qui dit que l'objet a pu quitter sa zone.

<a id="le-here-des-poros"></a>
**⚠️ ET LA GRAMMAIRE PERD LE « *here* » DES DEUX `Lonely Poro`** — trouvé en mesurant, nommé et
**non corrigé**. Leur rappel imprime « *I'm alone if there are no other friendly units
**here*** » et leur artefact écrit `zone: null` : un compte **global** là où la carte le borne
à une Location. C'est le piège que `docs/CARDAST.md` décrit — structurellement valide,
sémantiquement faux, invisible aux trois rapports. Il ne change rien aujourd'hui (le look-back
les refuse d'abord) et son correctif est un travail de **pipeline**, pas de moteur.

**⚠️ ET LA TASK-43 TRANCHE 1 NE LES TOUCHE PAS — mesuré, et le motif vaut d'être écrit.**
Elle rend son « here » à l'autre famille (`#le-here-est-rendu`) et la question posée était
« *est-ce le même site ?* ». **Non**, et de deux façons : leur « here » vit dans un **rappel**
entre parenthèses et non dans une instruction, et ce qu'il qualifie est une condition
d'**existence** (le prédicat `alone` de la 740.2.a) et non la cible d'un grant arithmétique.
Il ne passe donc jamais par `ModifierGrantParser`, dont les 13 cartes sont énumérées au
journal de run et ne comptent aucun Poro.

**Il n'est même pas TARIFÉ**, ce qui est le vrai renseignement : `InEffectConditionParser::
existenceQualifier` — le site qui perdrait ce genre de qualificatif — nomme six cartes
(`sfd-208-221`, `sfd-211-221`, `sfd-213-221`, `unl-211-219`, `ven-119-166`, `ven-161-166`) et
**aucune** n'est un Poro. Cette perte-ci n'a donc toujours aucun site, et c'est ce qu'il
faudra poser en premier le jour où on la reprendra — avant d'écrire une ligne de correctif,
la discipline du §3.

<a id="pas-de-scoredthisturn"></a>
**⚠️ ET LE ⚖️ n°2 DE LA TASK-35 N'AVAIT AUCUN PRODUCTEUR À TRANCHER.** Il opposait « écrire
`event_occurred` sur un fait de tour **déjà stocké** (`scoredThisTurn`) » à « un journal de
tour ». Les **quatre** `event_occurred` du corpus nomment `reveal` (×2), `card_played` et
`permanent_killed` — **aucun** n'est `scoredThisTurn`. L'option A s'applique donc
intégralement, et il n'y avait pas de moitié à écrire : c'est une mesure qui a répondu à un
arbitrage, pas un arbitrage qui a décidé d'une mesure.

<a id="la-liaison-manquait"></a>
**⚠️ ET LA VRAIE DÉPENDANCE N'ÉTAIT PAS LE `conditional` MAIS LA LIAISON (359.3.e.14).**
`En Garde` ne pouvait pas entrer par le seul prédicat : sa seconde instruction vise « *it* »,
que l'artefact écrit `reference: {role: target_binding}` et que `requirement()` refusait sous
`targeting_effect: …:reference`. Le docblock de cette méthode nommait le travail depuis la
task-16 — « *355.15 — une cible **déjà choisie**, rejouée plus loin : une table de liaisons,
pas un choix* » — et c'est cette table qui a été écrite
(`RiftboundEffectCompiler::flattenInto()` `#liaisons`). Le cadrage de la task ne la mentionnait
pas.

**Ce qu'elle ouvre au-delà de cette carte est nommé et non mesuré** : `Hidden Blade` (« *Kill
a unit at a battlefield. Its controller draws 2.* ») est l'exemple que la 359.3.e.14 donne
elle-même, et la liaison vaut désormais pour tout pas de tête de liste — mais aucune autre
carte du corpus n'en profite aujourd'hui, ce que le compte de refus dit par son immobilité.

<a id="designations-remesure"></a>
**ET 19 ET 90 DEPUIS LE 2026-08-26 — task-40, tranche 1, les DEUX émetteurs de désignation
(464.2.c.3, 383.4.e/f).** `Cleanup::assignCombatDesignations()` crie quand une unité gagne un
marqueur qu'elle n'avait pas, donc `gains_attacker_designation` et
`gains_defender_designation` quittent `UnemittedEvent` pour `GameEvent` (9 émetteurs → **11**,
25 verdicts → **23**).

| | task-35 | task-40 tranche 1 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 89 | **90** |
| refusées | 1 072 | **1 071** |
| déclencheurs neutralisés | 6 | **6** |
| `unemitted_event` | 102 | **80** (`gains_attacker` 23 → **0**, `gains_defender` 9 → **0**, `conquered` 32 → **38**) |
| `unsupported_trigger` | 84 | **64** (`logic` 24 → **0**, `role:none` 15 → **19**) |
| `targeting_effect` | 52 | **62** |
| `trigger_subject_unknown` | 44 | **51** |
| `unsupported_effect` | 104 | **111** |
| `unsupported_node` | 189 | **206** |
| liste jouable, plateau vide | 48 | **49** |
| liste jouable, une unité au Battlefield | 54 | **55** |

<a id="designations-sans-auditeur"></a>
**⚠️ AUCUNE DES 65 ÉCOUTANTES NE COMPILE, et c'est le QUATRIÈME émetteur du dépôt livré sans
auditeur** — après `became_mighty` (task-25), `buff_spent` (task-26) et `move_completed`
(task-37, jusqu'à ce que la 39 lui en donne). Mesuré : **56** capacités écoutent l'Attacker,
**26** le Defender, dont **17** les deux par un `logic: or`, et pas une seule ne passe le
compilateur. Un test daté l'affirme sur le corpus entier
(`RiftboundPlayableCardsTest` `#designations-sans-auditeur`).

Ce qui les retient, par forme de sujet : **50** en `self/any` (« *When I attack* ») butent sur
leur **cible** — « *deal 1 to an enemy unit **here*** », d'où `targeting_effect:
deal_damage:filter:namedConditions` 0 → **7** — ou sur leur effet ; **8** sur un sujet
`unrecorded` (trou de grammaire) ; **4** sur un `role: controller` (ci-dessous). C'est
exactement le déplacement que le cadrage annonçait : un refus plus juste, et zéro entrée.

<a id="le-here-attend-les-participants"></a>
**⚠️ ET LES TROIS BATTLEFIELDS QUI DISENT « *here* » ATTENDENT LA TRANCHE 2.**
`Fortified Position`, `Reaver's Row` et `Ravenbloom Conservatory` disent « *When you defend
**here*** » (`any/here`, `role: controller`), et le compilateur accepte cette forme. Le
détecteur comparerait alors le `sourceInstanceId` de l'événement — l'**unité** désignée — au
carton du **Battlefield** qui écoute (`TriggerListener::requiresTheSource()`) : la capacité ne
partirait jamais.

**Aucune des trois ne compile**, mesuré carte par carte, donc ce silence n'existe pas —
`unsupported_node: choose`, `unsupported_node: optional`, `unsupported_effect: reveal`, et
`Loyal Pup` (la quatrième `role: controller`) bute plus tôt sur
`trigger_subject_unknown: any/unrecorded`. Ce qui les rendra audibles est le
`participantInstanceIds` du ⚖️ n°1 de la task-40 (tranche 2), qui laisse **un** événement
porter sa localité *et* les objets qui héritent du fait.

<a id="le-logic-or-fait-entrer-une-carte"></a>
**⚠️ ET LA CARTE QUI ENTRE N'EST PAS UNE DÉSIGNATION — c'est le `logic: or`.** La même tranche
accepte un `trigger.logic` **quand il ne porte que sur des événements** (383.2.a,
`RiftboundEffectCompiler::assertEventLogic()` `#or-nest-pas-une-logique`) : ce n'est pas une
logique mais une **liste**, et `TriggerListener::listensTo()` la lisait déjà. Mesuré avant
d'accepter : les **38** nœuds `logic` du corpus portent **tous** `"or"`, tous avec `filters`
vide et `condition` nulle — aucune carte hors forme, ce que le cadrage demandait de nommer.
`and` reste refusé **par son nom** : il dirait « les deux faits se sont produits », ce qu'une
liste ne sait pas exprimer, donc l'accepter serait un `or` joué sous un autre nom.

L'entrante est **`Scrapheap`** (ogn-182-298), « *When this is played, discarded, or killed,
draw 1* », dont les **trois** événements ont un émetteur depuis longtemps : elle devient la
**treizième** écoutante réelle du corpus (12 → 13 cartes, 12 → 15 déclenchements compilés).
Les **onze** `conquered|held`, elles, changent de motif sans changer de camp — de `logic` vers
`unemitted_event: conquered`, c'est-à-dire vers le travail de la tranche 2.

<a id="conquered-remesure"></a>
**ET 19 ET 94 DEPUIS LE 2026-08-26 — task-40, tranche 2, `conquered` (469.1) et `combat_won`
(466.3).** Ce sont les douzième et treizième émetteurs de `GameEvent`, et à la différence des
deux de la tranche 1 **ils ont des auditeurs** : `conquered` était le plus écouté de tous les
événements muets — 86 capacités dans les artefacts, 38 cartes au motif de refus, et un fait
qui se produisait depuis la task-06 (30 parties sur 30 finies par les points).

| | tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 90 | **94** |
| refusées | 1 071 | **1 067** |
| déclencheurs neutralisés | 6 | **6** |
| `unemitted_event` | 80 | **34** (`conquered` 38 → **0**, `combat_won` 8 → **0**) |
| `unsupported_node` | 206 | **239** |
| `unsupported_effect` | 111 | **117** |
| `trigger_subject_unknown` | 51 | **53** |
| `targeting_effect` | 62 | **63** |

**QUATRE cartes entrent, et elles couvrent les TROIS formes de sujet** — ce qui valide le
⚖️ n°1 par la mesure plutôt que par le raisonnement :

| Carte | Ce qu'elle imprime | Ce qui la rend audible |
|---|---|---|
| `Zaun Warrens` (ogn-298-298) | « *When you conquer **here**, discard 1, then draw 1* » | la **source** est le Battlefield (`any/here`) |
| `Nidalee, Cat Form` (unl-114-219) | « *When **I** win a combat, draw 1* » | les **participants** (`self/any`) |
| `Glorious Executioner` (sfd-185-221, sfd-242-221) | « *When **you** win a combat, draw 1* » | le siège seul (`any/any`) |

Une seule de ces trois lectures serait servie par un `sourceInstanceId` nu ; les deux autres
seraient soit **muettes** (`self` comparé au carton d'un Battlefield), soit **doublées**
(`any/any` entendant un cri par unité). C'est exactement ce que `EmittedEvent`
`#participants` porte : la source reste la **localité** (466.3.c dit que ce sont les objets
qui *héritent* du fait), et les participants sont ceux à qui il arrive.

**QUARANTE-DEUX cartes changent de motif** vers un refus **plus profond**, ce qui est le
comportement voulu : 33 vers `unsupported_node` (`cost_gated:optional` 13 → 22, `optional`
20 → 27, `create_token` 19 → 25, `conditional:comparison` 2 → 7), 6 vers
`unsupported_effect`, 2 vers `trigger_subject_unknown`, 1 vers `targeting_effect`.

<a id="le-final-point-conquiert-quand-meme"></a>
**⚠️ UN CONQUER REFUSÉ AU FINAL POINT CRIE QUAND MÊME, et c'est tranché à la RÈGLE** — les
deux refus de `conquer()` n'ont pas la même nature :

| Refus | Le mot de la règle | Le cri part-il ? |
|---|---|---|
| 470 / 469.1 — déjà scoré ce tour | « *a Battlefield they did not yet **Score** this turn* », dans la **définition** du Conquer | **non** |
| 471.1.b — le Final Point | « *tries to **Gain a Point** through a Conquer* » | **oui** |

C'est la seule lecture qui ne fasse pas dépendre un déclenchement du **score** de son
contrôleur : « *When I conquer, draw 1* » piocherait autrement selon qu'on est à un point de
la victoire ou non, ce que rien n'écrit. Et le contrôle est **déjà établi** quand `conquer()`
est appelée, donc le fait de la 469.1 est accompli dans les deux branches
(`CombatProcess::conquer()` `#deux-refus-et-un-seul-fait`).

<a id="trois-fois-no-result"></a>
**⚠️ ET « NO RESULT » A TROIS CAUSES ET NON DEUX** (466.3.d) : « *if **units were recalled
during step 3d of the Combat Cleanup**, if both Players have units present …, or if neither
player has units present* ». Un assaut **repoussé** laisse un seul camp debout, donc les deux
causes symétriques le déclareraient vainqueur — `announceCombatResult()` teste le **Recall en
premier** pour ça. Et la 466.3.a se lit sur le `Showdown` (schéma 1.13) et jamais sur les
unités : le camp perdant n'en a plus, c'est la définition de sa défaite.

**`combat_lost` (466.3.b) n'est PAS écrit**, et c'est une décision : aucune capacité du corpus
ne l'écoute — `EventDictionary.json` le dit dans sa propre description. L'écrire produirait un
cri que rien n'entend et un `case` de plus dans deux vocabulaires fermés.

<a id="le-joueur-est-servable-et-non-servi"></a>
**⚠️ ET LE FAIT DU JOUEUR POUR LES DÉSIGNATIONS RESTE NON CRIÉ — mais la question a changé de
nature.** `participantInstanceIds` existe, donc la **forme** qui le servirait est connue : un
événement par siège et par passage de Cleanup, le Battlefield en source, les unités
fraîchement désignées en participants. Trois raisons s'additionnent pour ne pas l'écrire :

- **zéro auditeur, re-mesuré** : toujours aucun `any/any`+`controller` au corpus, et les trois
  `any/here`+`controller` (`Fortified Position`, `Reaver's Row`, `Ravenbloom Conservatory`) **ne
  compilent toujours pas** — `unsupported_node: choose`, `: optional`,
  `unsupported_effect: reveal`, au chiffre près. Le silence que ce cri lèverait n'existe pas ;
- **la forme par lot ROUVRIRAIT la 383.4.e.2.a**, que la tranche 1 avait fermée par la
  dérivation : un renfort qui arrive après l'ouverture (464.2.c.3.a) est un **second** lot pour
  le même siège, donc un `any/any` partirait deux fois là où la règle dit « *for the FIRST
  TIME* ». Le refermer demanderait la mémoire sur `Showdown` que le ⚖️ n°2 a écartée ;
- **le cri par unité reste EXACT** : une unité ne gagne son marqueur qu'une fois par Combat.

**Ce qui le débloquera est donc une CARTE et non plus un champ**, et le test daté de
`RiftboundPlayableCardsTest` `#designations-sans-auditeur` rougira ce jour-là.

<a id="un-combat-ne-drainait-rien"></a>
**⚠️ ET UN DÉFAUT PLUS VIEUX QUE LA TASK EST TOMBÉ AVEC — un Combat ne DÉTECTAIT rien.**
`RiftboundAdvanceSession::combatStep()` ne drainait pas la file d'événements, et ce **depuis
la task-06** : les cinq autres pas de cette classe le font, celui-là non. Or un Combat émet —
le Combat Cleanup de la 466.1 crie un `permanent_killed` par unité qui meurt (323.4) — et la
file n'est **jamais sérialisée**, donc ces cris étaient perdus au snapshot suivant, en silence.

**Ce que ça coûtait** : un `[Deathknell]` sur une unité tuée **en Combat** ne partait jamais,
alors que le même Deathknell part quand la même unité meurt au Cleanup d'un autre pas.
`Watchful Sentry` (ogn-096-298) est la carte qui le montre, et **aucun test ne la faisait
mourir pendant un Combat**.

**Il n'était pas trouvable avant cette tranche**, et c'est ce qui le rend intéressant : ce pas
n'avait rien à drainer tant que le Combat n'émettait rien de son cru. `combat_won` et
`conquered` lui en donnent, donc le silence a cessé d'être inoffensif — et il s'est vu **en
écrivant le test de la 2b**, dont le lot de déclenchements restait obstinément vide.

<a id="cible-declenchee-remesure"></a>
**ET 19 ET 103 DEPUIS LE 2026-08-27 — task-40, tranche 3, la CIBLE d'une capacité déclenchée
(355.5.b) et le « *here* » de la 359.3.f.1.** C'est le plus gros mouvement de la seconde
colonne depuis l'attache (task-30), et il ne vient d'**aucun** émetteur : ce qui bouge est un
**moment** que le Process of Play ne savait pas offrir.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 94 | **103** |
| refusées | 1 067 | **1 058** |
| déclencheurs neutralisés | 6 | **6** |
| `targeting_effect` | 63 | **47** (les cinq lignes `triggered:*` disparaissent, et `deal_damage:filter:namedConditions` ×7 avec) |
| `unsupported_node` | 239 | **245** (`stat_ref` 1 → **5**, `keyword_value` 0 → **2**) |
| `unsupported_ability` | 324 | **325** (`static` 146 → 147) |
| liste jouable, plateau vide | 49 | **54** |
| liste jouable, une unité au Battlefield | 56 | **61** |

**NEUF cartes entrent, aucune ne sort**, et une seule est un Attack Trigger :

| Carte | Ce qu'elle écoute | Ce qu'elle cible |
|---|---|---|
| **`Crackshot Corsair`** (ogn-130-298) | `gains_attacker_designation` (tranche 1) | `deal_damage` sur une ennemie **`here`** |
| `Navori Fighting Pit` (ogn-283-298) | `held` | `buff` sur une unité **`here`** |
| `Riptide Rex` (ogn-092-298) | `card_played` | `deal_damage` sur une ennemie |
| `Harnessed Dragon` (ogn-234-298) | `card_played` | `kill` sur une ennemie |
| `Whiteflame Protector` (ogn-082-298), `Gem Jammer` (sfd-007-221), `Field Musicians` (ven-026-166) | `card_played` | un `modifier` sur une cible |
| `Inviolus Vox` (unl-027-219) | `conquered` (tranche 2) | un `modifier` sur une amie |
| `Ruined Rex` (unl-067-219) | `permanent_killed` | `deal_damage` sur une ennemie |

**⚠️ ÉCART AU CADRAGE, mesuré : UN SEUL Attack Trigger entre là où trois étaient annoncés.**
Le dossier nommait `Crackshot Corsair`, `Twilight Reveler` et `Inviolus Vox` ; le premier
entre, le deuxième reste refusé (son `excludes` — « *another friendly unit* » — n'est pas une
forme servie), et le troisième entre **par un autre événement** que celui qu'on lui prêtait :
il écoute `conquered`, l'émetteur de la tranche 2.

**Et SEPT des neuf n'ont rien à voir avec « *here* »** : elles entrent parce que la 355.5.b a
un producteur, point. Deux seulement portent `is_at_my_battlefield`.

<a id="ici-lit-une-location"></a>
**« *here* » LIT UNE LOCATION, et la règle gagne contre le nom de l'artefact.**
`TargetRequirement` gagne un quatrième champ, `atSourceLocation` — le seul qui ne se lise pas
sur la **candidate** : il compare sa Location à celle de la **source** de la capacité, donc il
demande un second objet que `RiftboundTargetView::legalFor()` ne recevait pas. C'est l'unique
signature déplacée par la tranche.

**Mesuré : 92 nœuds `target` du corpus le portent, sur 90 cartes** — le prédicat de cible le
plus fréquent de loin, les dix-sept autres totalisant 44 occurrences. Toute autre
`namedConditions` est refusée **par son nom** (`…:filter:namedConditions:{prédicat}`), donc
`Arena Bar` passe de `buff:filter:namedConditions` à `…:is_exhausted` : la ligne dit enfin quel
travail la rouvrirait.

La grammaire l'appelle `is_at_my_battlefield` et la **141.1.a.1** dit Location — « *a
Battlefield **or their Base*** ». Pris à la lettre, le nom rendrait `false` sur deux unités qui
se font face à une Base, donc appliquerait **moins** que la carte : c'est l'arbitrage que la
task-35 a tranché pour le « *there* » d'`En Garde`, repris tel quel.

**Aucune garde de compilation n'a été nécessaire**, et c'est mesuré plutôt que supposé : les
**106** `is_at_my_battlefield` du corpus vivent **tous** dans une capacité (`triggered` 73,
`static` 29, `activated` 2, plus 3 en section 136), et `compile()` n'accumule les pas d'aucune
des trois. Une carte de main n'a donc pas de source à comparer, ce qu'un test daté sur le
corpus entier garde.
<a id="empower-remesure"></a>
**ET RIEN NE BOUGE LE 2026-08-27 — task-41, tranche 1, le statut EMPOWERED (441).**
19 / 103 / 1 058 au chiffre près, déclencheurs neutralisés **6**, les deux listes de corpus à
54 et 61. C'est le second émetteur du dossier à ne déplacer aucune colonne après `buff_spent`
(`#spend-buff-remesure`), et son motif n'est celui d'aucun des précédents.

**⚠️ LE CADRAGE ANNONÇAIT « `unsupported_effect: empower` 68 → 0 » ET CE MOTIF VALAIT DÉJÀ
ZÉRO.** Mesuré avant d'écrire une ligne : **67 cartes** portent un nœud `empower` (68 nœuds,
l'une en portant deux) et **aucune** n'est refusée sous ce nom — elles butent **plus tôt** :

| Ce qui les refuse AVANT | cartes |
|---|---|
| `activated:use_restriction` (377.2.b — ce que la tranche 2 lira) | **54** |
| `unsupported_keyword` | 3 |
| `targeting_effect` | 3 |
| `trigger_subject_unknown` | 3 |
| `unsupported_node` | 2 |
| `unemitted_event` | 1 |
| `unsupported_effect` (un **autre** effet) | 1 |

Un refus se pose sur la **première** chose qui bloque, et pour ces 67 cartes c'est la
restriction d'usage de leur capacité activée — jamais leur effet. C'est le quatrième « écrit
et inatteignable » du dossier après `discard`, `buff` et `spend_buff`, et le premier dont le
motif soit « refusé plus tôt » plutôt que « refusé plus profond ».

**CE QUI BOUGE DANS LE RAPPORT tient en deux lignes**, et le `--format=json` ne diffère nulle
part ailleurs :

| | avant | après |
|---|---|---|
| vocabulaire : `empower` | `sans handler` | **`écrit, inatteignable (355.8)`, règle 441** |
| `unsupported_ability: activated_cost:disempower` | 6 | **2** |
| `unsupported_trigger: filter.excludes` | 2 | **6** |

<a id="quatre-changent-de-parole"></a>
**QUATRE CARTES CHANGENT DE MOTIF SANS CHANGER DE CAMP, et le mouvement est neuf** : ce n'est
ni « plus profond » ni « plus juste » — c'est **plus tôt**. `Soul's Reflection` (ven-151-166,
ven-195-166) et `Matriarch of War` (ven-153-166, ven-196-166) écoutent `became_empowered` ;
leur déclencheur était **inerte** (cas 1 de `#grain-action`), donc le compilateur passait
outre et refusait sur la capacité activée suivante. Il ne l'est plus, donc il refuse **sur le
déclenchement**, qu'il rencontre avant.

C'est le cas de `Fae Dragon` (`#fae-dragon-ne-bouge-pas`) répété quatre fois : lever l'inertie
d'une carte qui a **deux** obstacles ne la déplace pas, ça change seulement lequel des deux
parle. Et le compte des déclencheurs neutralisés ne bouge donc pas — ces quatre capacités n'y
figuraient pas, leur carte étant refusée de toute façon.

<a id="dix-oreilles-sans-carte"></a>
**⚠️ ET C'EST LE PREMIER ÉMETTEUR SANS AUDITEUR QUI A DES OREILLES.** `became_mighty`
(task-25), `buff_spent` (task-26) et les deux désignations (task-40, tranche 1) sont entrés
dans `GameEvent` sans qu'une seule capacité du corpus ne les écoute. Celui-ci en a **dix**
(828.1.d) — `Apprentice Mage`, `Tail-Cloaked Matriarch`, `Mel, Defiant Soul` ×3, `Kharox`,
`Soul's Reflection` ×2, `Matriarch of War` ×2 — et **aucune n'entre**, parce qu'aucune n'a le
déclenchement pour seul obstacle. Le cri existe, il est entendu par personne, et ce n'est pas
faute d'auditeurs : c'est faute de cartes qui compilent.

<a id="use-restriction-remesure"></a>
**ET RIEN NE BOUGE NON PLUS À LA TRANCHE 2 — task-41, `[Empower]` la capacité ACTIVÉE (827)
et la condition d'USAGE (377.2.b).** 19 / 103 / 1 058 au chiffre près, déclencheurs
neutralisés **6**, listes de corpus **54 / 61**. C'est la seconde tranche d'affilée de cette
task à ne déplacer aucune colonne, et **par une raison différente** de la première : là, le
motif visé valait déjà zéro ; ici il en valait 56 et il tombe à zéro **sans qu'une carte
n'entre**.

**CE QUI BOUGE EST LA LISIBILITÉ, pour la quatrième fois de ce dossier** — après
`unsupported_ability: activated` (task-29, dix familles), `conditional` (task-35, huit lignes)
et son `existence` (tranche 2, quatre de plus). `activated:use_restriction` comptait **56
cartes** sous un seul mot et en compte **ZÉRO** :

| | avant | après |
|---|---|---|
| `activated:use_restriction` | **56** | **0** |
| `activated:use_restriction:purposes` | — | **6** |
| `activated:use_restriction:once_per_turn` | — | **2** |
| `activated:use_restriction:event_occurred` | — | **2** |
| `unsupported_ability: static` | 147 | **170** |
| `activated_cost:power_without_domain` | 3 | **9** |
| `activated_cost:discard` | 2 | **6** |
| `activated:cost_modifier` | 4 | **7** |
| `unsupported_node: optional` | 27 | **30** |
| `activated_cost:disempower` | 2 | **4** |
| `unsupported_node: choose` | 41 | **42** |
| `unsupported_node: conditional:replaces_previous` | 6 | **7** |
| `unsupported_effect: predict` | 10 | **11** |
| `activated_cost:kill:not_self` | 2 | **3** |
| `activated_cost:cost_choice` | — | **1** |

Les onze lignes de refus PLUS PROFOND somment exactement **46** — les 56 d'avant moins les 10
qui restent sous un motif de restriction nommé. Les quatre `[Empower]` manquantes sur les 50
étaient déjà refusées **avant** leur restriction, par un mot-clef ou un déclencheur.

<a id="la-dependent-ability-retient-tout"></a>
**⚠️ ET LE CADRAGE DISAIT « LA PLUPART » LÀ OÙ LA MESURE DIT « TOUT ».** Il annonçait que « *la
Dependent Ability (828, tranche 3) retient la plupart* » des `[Empower]` : elle en retient
**vingt-trois** (`static` +23), et les vingt-trois autres tombent sur leur **coût** (827.1.c.2)
ou sur un nœud de leur second texte. Aucune carte n'entre, donc, et ce n'est pas un échec —
c'est ce que « refuser sur la première chose qui bloque » produit quand on lève un refus qui
n'était pas le seul.

**35 des 50 capacités sont OFFRABLES**, ce qui est le vrai résultat de la tranche : leur coût
compile (32 en ressources, 3 en `exhaust:self`), donc un plateau qui les porte les offre. Les
quinze autres sont refusées **chacune par son nom** — 6 `power_without_domain` (163.2.b), 4
`discard`, 3 `cost_modifier` (403.2), 1 `kill:not_self`, 1 `cost_choice` —, donc la tranche ne
cache aucun refus derrière la restriction qu'elle vient d'ouvrir.

<a id="la-forme-decide-pas-le-mot-clef"></a>
**⚠️ ET CE QUI IDENTIFIE LA RESTRICTION EST SA FORME, JAMAIS `fromKeywordId`.** Le cadrage
hésitait entre les deux ; la mesure tranche — ce champ n'est posé que sur les **40 `[Equip]`**
du corpus et **jamais** sur un `[Empower]`. `KeywordAbilityResolver::buildEmpower()` déplie la
827.1.c.1 en un `logical: not` sur un `named: is_empowered` dont le sujet est `self`, et c'est
cette forme que le compilateur lit.

C'est plus sûr qu'un nom de mot-clef, et c'est `#equip-zero-ligne` une seconde fois : une carte
qui écrirait « *Use only if not Empowered* » en toutes lettres serait lue pareil. **Le SUJET
est vérifié avec la négation** (827.1.b.1) — l'accepter sans lui ferait honorer « *si CETTE
AUTRE unité n'est pas Empowered* » comme une condition sur soi, et un test confronte les deux
bouts sur le corpus entier.

**Le verdict GRISÉ est le premier de ce dossier qui ne parle pas d'une carte de main** : une
activation dont la restriction est le **seul** obstacle est servie dans `gestures` avec son
motif (`already_empowered`) sous une **sixième** couche, `restricted`. Elle n'est pas `not_now`
parce que la réponse ne change **pas** au pas suivant — la 442 (Disempower) n'a aucun handler,
donc un `[Empower]` activé le reste tant que l'objet est sur le Board. Détail et borne :
`.agent/routing.md`, et `docs/tasks/task-41-empower.md` « Tranche 2 ».

<a id="la-forme-du-nud-empower"></a>
**LA FORME DU NŒUD EST MESURÉE, et une seule domine** : **64 des 68** nœuds écrivent
`target: {determiner: self}` avec un filtre vide — la forme que la 827.1.c.1 décrit (« *[Cost]:
Empower **this*** ») et que la 827.1.b.1 déclare **ne pas être une cible**. Le pas compilé
porte donc `onSource` et **aucune** `requirement` (`EffectStep` `#la-quatrieme`), quatrième
façon de désigner l'objet sur lequel une instruction agit.

Les quatre autres nœuds disent `determiner: a` avec un filtre, et **ils ne sont refusés par
aucune garde écrite pour eux** : la 441.1 empowere « *one or more Game Objects* », donc ils
retombent sur `requirement()` comme n'importe quel ciblage — deux passent la forme, deux sont
refusés par leur nom (`excludes`, `namedConditions`). C'est un **écart au hors-périmètre**,
assumé : écrire un refus les visant aurait demandé du code que la règle contredit.

<a id="empowered-ability-remesure"></a>
**ET 19 ET 110 DEPUIS LE 2026-08-27 — task-41, tranche 3, l'EMPOWERED ABILITY (828).** C'est
la première tranche de cette task à déplacer une colonne, et la **sixième** façon de bouger
ces chiffres après l'émetteur, l'applicateur, l'artefact réparé, la classification et le
prédicat de plateau : une capacité **CONTINUE**.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 103 | **110** |
| refusées | 1 058 | **1 051** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_ability: static` | 170 | **151** |
| `static:empowered:target:each` | — | **3** |
| `static:empowered:replacement` | — | **2** |
| `static:empowered:cost_modifier` | — | **1** |
| `unsupported_keyword: grant_keyword:deflect` | 0 | **1** |
| `targeting_effect: kill:filter:statComparisons` | 3 | **6** |
| `unsupported_node: choose` | 42 | **43** |
| `unsupported_node: repeat` | 9 | **10** |
| liste jouable, plateau vide | 54 | **60** |
| liste jouable, une unité au Battlefield | 61 | **67** |

**DIX-NEUF cartes quittent `static`, et la somme se referme au chiffre près** : **7** entrent,
**6** tombent sous une ligne `static:empowered:*` **nommée**, **6** sur un motif plus profond.
Aucune ne sort.

| Ce qui entre | Ce que son `[Empowered] >` accorde | Couche |
|---|---|---|
| `Shadow Fiend` (ven-014-166) | « *I have [Assault 3]* » | 477.2 |
| `Covert Informant` (ven-057-166) | « *When I move, draw 1* » | un ÉCOUTEUR (828.1.d) |
| `Brutal Hunter` (ven-070-166) | « *I have +2 [M] and [Ganking]* » | les DEUX |
| `Ambessa, The Wolf` (ven-084-166, ven-084a-166) | « *I have +3 [M]* » | 477.3 |
| `Kinkou Lifeblade` (ven-093-166) | « *I have +1 [M] and [Ganking]* » | les DEUX |
| `Solari Sunhawk` (ven-122-166) | « *I have +1 [M]* » | 477.3 |

**SIX des sept entrent dans les deux listes de corpus** (54/61 → **60/67**) : `Brutal Hunter`
coûte 3 Energy + 1 Power **Body** à la pose, que les runes **Mind** du balayage ne produisent
pas (164.2.b) — le motif du paiement pour la dixième fois. **L'ÉCART reste 7** : ni un
`[Empower]` (827, une capacité **activée**) ni une passive (363) ne cible à la pose, donc les
six entrent des deux côtés — la septième fois de suite qu'il survit à un mouvement.

<a id="la-cinquieme-source"></a>
**LA CINQUIÈME SOURCE DU RÉSOLVEUR, et la première à traverser les DEUX couches.** Les quatre
précédentes n'en touchaient qu'une chacune ; un même `[Empowered] >` peut accorder « *+1 [M]*
» (477.3) **et** « *[Ganking]* » (477.2), et c'est le **type** qui les sépare — un
`MoveKeyword` ne peut pas entrer dans une somme de Might, ce que le ⚖️ n°1 de la task-28
achète depuis (`GrantableKeyword` `#pas-de-predicat`).

**Le régime est celui du Might Bonus** (⚖️ n°1 de la task-30) : une source **relue** à chaque
calcul, jamais un `ActiveEffect` posé — donc **ZÉRO SCHÉMA NE MONTE**, ce qui est la première
vérification de ce que la task-43 annonce pour toutes les passives. Le motif est un cran plus
fort ici que là-bas : `ActiveEffect` `#pas-d-attribut` écrit qu'une **condition** « *se
réévalue, donc elle demande que quelque chose la relise à chaque lecture* », et c'est
exactement ce que le statut fait — il tombe au changement de zone (441.2, 124.1) sans qu'aucun
chemin n'ait à retirer quoi que ce soit.

**Elle ne relance PAS le point fixe de la 476**, et un test le mesure par l'espion plutôt que
par la valeur : un accord continu ne dépend d'aucune valeur calculée — sa condition est un
booléen de l'objet (441.1.a), pas une Might.

<a id="la-828-1-d-na-aucun-producteur"></a>
**⚠️ LA 828.1.d EST ÉCRITE AU RÈGLEMENT ET LE CORPUS N'EN PORTE AUCUNE.** Le cadrage annonçait
« *un déclenchement (828.1.d) — « When I become Empowered » part une fois, sur le cri
`became_empowered` de la tranche 1* ». **Ce cas n'existe pas** : mesuré sur les 1 180
artefacts, les **dix** écoutantes de `became_empowered` portent toutes leur déclenchement **à
la racine** de `abilities[]`, jamais sous un chevron — `Tail-Cloaked Matriarch` (ven-104-166)
imprime « *When I become [Empowered], …* » sur **sa propre ligne**.

Leur capacité est donc active en permanence, et la 828.1.c n'a **rien à excepter** pour elles.
L'écrire d'avance aurait été une branche que rien n'atteint — ce que la task-04 a payé une
fois. **Les NEUF déclenchements nichés que le corpus porte écoutent tous autre chose**
(`conquered` ×2, `move_completed`, `permanent_killed` ×2, les désignations ×4), et pour eux la
condition s'applique sans exception : c'est `TriggerListener::$requiresEmpowered`, et le
contrôle vit dans le **détecteur** parce que ce qu'il garde n'est pas l'événement mais
l'**oreille** — c'est l'attache de la 135.4 / 718.3 sous une autre forme, décidée au même
endroit.

<a id="trois-artefacts-incomplets"></a>
**⚠️ TROIS des SEPT ENTRANTES ONT UN ARTEFACT INCOMPLET, et c'est `#en-garde-incomplet` pour
la seconde fois.** `Ambessa, The Wolf` (×2) imprime « *I have +3 [M] **and can't be dealt
damage unless I'm in combat*** » et `Solari Sunhawk` « *I have +1 [M] **and [Deflect 2]*** » ;
leurs artefacts ne portent **que la moitié Might**, avec zéro diagnostic et un
`_unparsedContext` vide.

Les trois puces de l'entrée d'origine valent mot pour mot : c'est un trou de **grammaire** et
non de moteur, le moteur applique **MOINS** que la carte (les deux clauses perdues sont des
**protections**, donc les trois unités sont plus faciles à toucher que leur texte ne le dit —
le côté sûr), et **elles sont TROIS**, mesuré : les 41 autres Dependent Abilities portent
exactement autant de pas que leur ligne annonce. Le correctif est un travail de **pipeline**,
et il appartient à la tranche 1 de la task-43.

<a id="accelerate-remesure"></a>
**ET 19 ET 116 DEPUIS LE 2026-08-27 — task-42, tranche 1, ACCELERATE (805).** C'est la
**septième** façon de bouger ces chiffres, et elle n'était pas dans la liste : un **coût**.
Les six façons précédentes portaient toutes sur ce qu'une carte *fait* — un émetteur, un
applicateur, un artefact réparé, une classification, un prédicat de plateau, une passive ;
celle-ci porte sur ce qu'elle *coûte*, et c'est la 356 qui entre dans le moteur avec elle.

| | task-41 tranche 3 | task-42 tranche 1 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 110 | **116** |
| refusées | 1 051 | **1 045** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_keyword` | 164 | **128** |
| dont `accelerate` | **39** | **0** |
| `unsupported_ability` | 302 | **314** (`static` 151 → **162**) |
| `unsupported_node` | 252 | **259** (`optional` 30 → **32**) |
| `trigger_subject_unknown` | 53 | **57** (`self/unrecorded` 9 → **13**) |
| `unsupported_field` | 10 | **14** (`discard.target:none` 0 → **4**) |
| `unsupported_trigger` | 68 | **70** (`filters` 27 → **29**) |
| `unsupported_effect` | 118 | **119** |
| liste jouable, plateau vide | 60 | **66** |
| liste jouable, une unité au Battlefield | 67 | **73** |

**SIX cartes entrent sur les TRENTE-NEUF que le mot-clef retenait**, et trente-trois sont
refusées **plus profond** — le mouvement de Ganking et d'Ambush pour la troisième fois : *un
mot-clef qui refusait une carte n'était pas son seul obstacle, c'était le premier rencontré.*

| Ce qui entre | Ce qu'elle imprime |
|---|---|
| `Blazing Scorcher` (ogn-001-298) | `[Accelerate]` et **rien d'autre** |
| `Legion Rearguard` (ogn-010-298) | idem |
| `Kai'Sa, Survivor` (ogn-039-298, ogn-039a-298, ven-sp1-006) | plus « *When I conquer, draw 1* » (task-40, tranche 2) |
| `Sharkling` (unl-006-219) | plus `[Assault 4]` (task-23, tranche 1) |

**TROIS des trente-trois retombent sur un AUTRE mot-clef** (`deflect` 37 → 39,
`weaponmaster` 15 → 16), ce qui est la lecture la plus nette de la phrase ci-dessus : la même
carte est refusée par la ligne suivante de son propre texte.

<a id="un-cout-nest-pas-un-effet"></a>
**⚠️ ET LE COMPILATEUR N'A PAS ÉTÉ ASSOUPLI — c'est le point de doctrine de la tranche.**
`[Accelerate]` n'entre pas dans `IGNORED_KEYWORDS`, la liste des mots-clefs **purement
permissifs** : il n'est pas permissif, il **coûte**. Il entre parce qu'un lecteur existe
désormais — `AdditionalCost`, que l'offre consulte et que `PlayCard` applique —, exactement
comme `[Assault X]` est entré le jour où le `LayersResolver` a su l'appliquer
(`RiftboundEffectCompiler` `#appliques`). La 805.3 (« *has no function while on the board* »)
dit pourquoi il ne laisse **rien** derrière lui : ce n'est ni un effet de couche, ni une
permission, c'est une ligne de la 356 qui a été payée ou non.

**Un `[Accelerate]` À MONTANT est refusé par son nom** (`accelerate:valued`), et le corpus n'en
porte aucun : la 805.1.a écrit `[1][C]`, un coût **fixe**, donc une valeur lue sur la carte
décrirait autre chose que ce que le moteur applique. Zéro occurrence aujourd'hui, refus écrit
quand même — c'est la stance des `match` qui lèvent.

<a id="les-deux-formes-inexprimables"></a>
**⚠️ LES DEUX FORMES DE LA 805.1.a QUE CE MOTEUR NE SAIT PAS PAYER N'ONT AUCUN OCCUPANT**,
mesuré avant d'écrire une ligne : les 39 cartes à `[Accelerate]` sont **toutes** des unités à
**exactement un** domaine. Ni la 805.1.a.2 (« *If I have no domain … [A]* », qui demanderait le
Power **universel** de la 163.2.b, sans producteur), ni un multi-domaine « l'un **ou** l'autre »
(que `CardCost::isRepresentable()` refuse déjà pour les 41 bi-domaines à Power non nul) n'existe
au corpus. Les deux tombent donc sur des gardes **antérieures** — `PaymentSolver::options()`
rend `[]`, donc la seconde forme n'est simplement pas énumérée — sans qu'une branche ait été
écrite pour elles.

<a id="deflect-remesure"></a>
**ET 19 ET 123 DEPUIS LE 2026-08-29 — task-42, tranche 2, DEFLECT (809, 356.2.a.2).** C'est
la septième façon de bouger ces chiffres pour la seconde fois — un **coût** —, et le premier
de ce moteur dont le montant ne se lise ni sur la carte jouée ni sur ce que son contrôleur a
déclaré, mais sur la **cible** que la 355.8 vient de désigner.

| | task-42 tranche 1 | tranche 2 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 116 | **123** |
| refusées | 1 045 | **1 038** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_keyword` | 128 | **92** |
| dont `deflect` | **39** | **0** |
| `unsupported_ability` | 314 | **319** (`static` 162 → **167**) |
| `unsupported_effect` | 119 | **125** |
| `unsupported_trigger` | 70 | **74** |
| `unsupported_node` | 259 | **263** |
| `trigger_subject_unknown` | 57 | **60** |
| `unemitted_event` | 34 | **39** (`chosen` 5 → **10**) |
| `targeting_effect` | 50 | **52** (`deal_damage:determiner:any` 0 → **2**) |
| liste jouable, plateau vide | 66 | **70** |
| liste jouable, une unité au Battlefield | 73 | **77** |

**SEPT cartes entrent sur les TRENTE-NEUF que le mot-clef retenait**, et trente-deux sont
refusées **plus profond** — le mouvement de Ganking, d'Ambush et d'Accelerate pour la
**quatrième** fois, dont **trois** qui retombent sur un autre mot-clef de leur propre texte
(`tank` 20 → 21, `weaponmaster` 16 → 18).

| Ce qui entre | Ce qu'elle imprime |
|---|---|
| `Pouty Poro` (ogn-013-298, unl-220-219) | `[Deflect]` et **rien d'autre** |
| `Navori Scout` (sfd-037-221) | idem |
| `Rengar, Unseen` (unl-024-219, unl-024a-219) | idem |
| `Steel Paws` (ven-043-166) | plus un `[Empower]` que la task-41 tranche 2 a rendu offrable |
| `Bird` (unl-t02) | un **token** (179), donc jamais en main |

**QUATRE des sept entrent dans les deux listes de corpus** (66/73 → **70/77**) et l'ÉCART
reste **7** pour la dixième fois de suite : `Rengar, Unseen` (×2) demande 3 Energy + 1 Power
**Chaos** que les runes Mind du balayage ne produisent pas — le motif du paiement pour la
onzième fois —, et `Bird` est un token. Les quatre autres entrent des deux côtés : porter
`[Deflect]` ne fait pas cibler, ça fait **coûter à qui cible**.

<a id="un-cout-lu-sur-la-cible"></a>
**⚠️ ET LE COMPILATEUR N'EST PAS ASSOUPLI, pour la même raison qu'à la tranche 1** :
`[Deflect]` n'entre pas dans `IGNORED_KEYWORDS` — il n'est pas permissif, il **coûte**. Il
entre parce qu'un lecteur existe, et ce lecteur est nouveau dans ce moteur : la 809.3 en fait
une **caractéristique** (« *Deflect Value* »), donc `RiftboundEffectCompiler::deflectValueOf()`
la lit comme le `LayersResolver` lit un `[Assault X]`. La différence tient en un mot — un
`[Assault]` change ce que sa carte **fait**, un `[Deflect]` change ce qu'une **autre** carte
coûte.

**`carriesDeflect()` a cédé la place à `deflectValueOf()`**, et c'est le même écart qu'entre
un booléen et un compteur : la 809.2 dit que deux instances se **somment** (« *the values are
summed* »), donc un booléen aurait taxé une fois là où la règle taxe deux fois. Un
`[Deflect]` nu vaut **1** (809.1.b.3, « *X is 1 if omitted* »), et un montant qui n'est pas un
entier est refusé **par son nom** (`deflect:malformed_value`) — zéro occurrence au corpus,
refus écrit quand même, la stance des `match` qui lèvent.

<a id="sept-executables-sur-quarante-et-une"></a>
**⚠️ ET LA SECTION 136 N'EST PAS LUE, ce qui est mesuré et non oublié** : le corpus porte
**42** occurrences de `[Deflect]` sur 41 cartes, dont **une** vit dans `effectTextAbilities`
(`Solari Sunhawk`, ven-122-166). Un Effect Text n'est actif que sous attachement (136.2.b), et
la Deflect Value de la 809.3 est une caractéristique de l'objet **visé** — donc la lire là
demanderait de savoir à qui le gear est attaché au moment du ciblage, ce que la 718.3 sait
dire et qu'aucune ligne de ce chemin ne demande. `deflectValueOf()` lit `abilities` **et rien
d'autre**, et le dire ici est ce qui empêchera de croire que 41 = 42.

<a id="loffre-est-vraie-des-deux-cotes"></a>
**⚖️ n°2 (option A) — une cible trop chère n'est pas offerte, et le budget est celui des
SOURCES.** `DeflectBudget` pose la question au **même** `PaymentSolver` que l'offre de cartes,
donc sur les runes de la Base et pas sur le seul Rune Pool. C'est ce qui garde l'offre vraie
**dans les deux sens** : une cible qu'aucune combinaison ne paie n'est pas énumérée (355.8,
donc `POST /action` n'a rien à refuser et le journal ne la compte pas comme déclinée), et une
cible qu'un **tap** rendrait payable reste offerte — la 444.2.c laisse taper au moment de
payer, et la borner au pool aurait retiré à un humain une cible que la règle lui laisse.

**Et il regarde plus loin qu'une cible** : une carte qui cible plusieurs fois pourrait voir sa
première désignation manger le budget des suivantes, et l'attente `target` d'après n'aurait
alors aucune candidate — un **gel**, pas un refus. `RiftboundTargetChoice`
`#le-surcout-court` déduit ce qui est déjà engagé et `#le-minimum-est-exact` réserve le
minimum des rangs qui restent.

<a id="anypower-nest-pas-un-domaine"></a>
**`anyPower` EST UNE QUATRIÈME COMPOSANTE DE COÛT, et pas une clef de plus dans `power`**
(809.1.c.1, « *may always be of any Domain* »). Deux raisons, et la seconde n'était pas
prévue : les clefs de `power` sont le vocabulaire fermé des **domaines**, donc y écrire « any »
ferait passer un non-domaine pour un domaine ; et un surcoût rangé là ferait basculer en
« illisible » (`CardCost` `#domaine`) un sort **bi-domaine à Power zéro** parfaitement lisible
la veille — un refus fabriqué sur une carte que rien ne taxait. Il se paie **après** le
domaine nommé, parce qu'une couleur qui peut tout payer ne doit pas consommer la seule rune
que l'autre attendait.

<a id="static-arithmetic-remesure"></a>
**ET 19 ET 124 DEPUIS LE 2026-08-30 — task-43, tranche 2, la passive AMIE (363, 477.3).**
C'est la **sixième** façon de bouger ces chiffres après l'émetteur, l'applicateur, l'artefact
réparé, la classification, le prédicat de plateau et le coût — une capacité **CONTINUE** dont
la cause vit sur une **autre carte**.

| | task-42 tranche 3 | task-43 tranche 2 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 123 | **124** |
| refusées | 1 038 | **1 037** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_ability` | 319 | **318** |
| dont `static` | **167** | **0** — scindé en 42 lignes nommées |
| listes de corpus | 70 / 77 | **70 / 77** |

**UNE SEULE carte entre — `Garen, Commander`** (ogs-013-024, « *Other friendly units have
+1 [M] **here*** ») —, **aucune ne sort**, et elle entre dans la **seconde** colonne : une
passive n'exécute rien, elle modifie une caractéristique, comme un `[Assault X]` depuis la
task-23 tranche 1.

**CE QUI BOUGE VRAIMENT EST LA LISIBILITÉ, pour la SIXIÈME fois** — après `activated`
(task-29, dix familles), `conditional` (task-35, huit lignes), son `existence` (quatre de
plus), `use_restriction` (task-41 tranche 2, trois lignes) et les coûts additionnels
(task-42 tranche 3, seize lignes). `unsupported_ability: static` comptait **167 cartes** sous
un seul mot et en compte **ZÉRO**, remplacé par **42** lignes dont la somme est **166** — plus
l'entrante, et l'addition se referme au chiffre près. Les quatre têtes disent le travail :
`cost_modifier` 26, `operation:grant_keyword` 21 (la tranche 3),
`operation:restrict_permission` 18, `condition:comparison` 8.

**LES 18 `triggered` RANGÉS SOUS UN `static` SONT NOMMÉS ET NON CONTOURNÉS** —
`static:triggered` compte 8 cartes —, et c'est l'**ORDRE** des contrôles qui le permet : la
**sorte** du nœud passe avant la **condition**, parce que ces déclenchements portent **tous**
un `has_played_card_this_turn` et seraient sinon tombés dans une ligne qui parle d'autre chose
(`PassiveAbility` `#lordre-des-refus`).

<a id="pas-la-portee-self"></a>
**⚠️ LA PORTÉE `self` N'EST PAS OUVERTE, et le motif est MESURÉ plutôt que choisi.** Le
cadrage annonçait « *portée : `self` (38), `each friendly` …* » ; le corpus en porte **35**,
dont **15** à condition nulle, et **quatorze** de ces quinze portent un montant **DÉRIVÉ**
(`stat_ref`, `count`, `binary`) que la 478-479 refuserait de toute façon. La quinzième est
`Crimson Pigeons` (unl-154-219), dont l'artefact a **perdu son « *while I'm attacking with
another unit* »** au site que la tranche 1 tarife : l'appliquer donnerait +2 **en permanence**,
c'est-à-dire **PLUS** que la carte — le sens **non sûr** que la tranche 1 existait précisément
pour éviter (`#trailing-clause-tarife`). Et son artefact réparé serait refusé quand même, par
sa condition. Le refus est **daté** par un test qui affirme les deux moitiés ensemble
(`RiftboundPassiveAbilityTest` `#crimson-pigeons`).

<a id="les-trois-predicats-nont-aucun-occupant"></a>
**⚠️ ET LES TROIS PRÉDICATS DU ⚖️ n°1 N'ONT AUCUN OCCUPANT — mesuré avant d'écrire une
ligne.** L'arbitrage autorisait `null`, `alone` (740.2.a), `ChampionZoneIsEmpty` (108.3) et
`is_at_battlefield` (141.1.a.1) ; sur les **57** passives de Might du corpus hors Empowered,
**aucune** ne porte l'un des trois — les vingt conditions non nulles sont des `comparison` (8),
des `existence` (3), des `logical` (3), un `ordinal_occurrence` (2) et cinq conditions nommées
dont aucune n'est `alone`. Les écrire aurait été la machinerie sans entrée que la task-04 a
payée une fois, et `UnitIsAlone` ajoute une raison structurelle : il demande `UnitMight::of()`,
donc l'évaluer depuis une passive ferait qu'un calcul de Might demande une Might.

**LES DEUX LISTES DE CORPUS NE BOUGENT PAS — 70 / 77**, l'écart restant à **7** pour la
**onzième** fois : `Garen, Commander` coûte 6 Energy **+ 1 Power Order**, que les runes
**Mind** du balayage ne produisent pas (164.2.b) — le motif du paiement pour la douzième fois.

**ET `friendlyGrants()` NE LIT QUE `abilities`, ce qui ne coûte RIEN** (136.2.b) : les
**trois** passives de Might que le corpus écrit en section 136 sont **toutes** de portée
`self`, donc refusées de toute façon. Le lire demanderait de savoir à qui le gear est attaché
au moment du calcul (718.3), pour zéro accord de plus — et un test daté rougira le jour où le
corpus écrira une passive **amie** sous un Effect Text.

<a id="la-collision-didentifiants"></a>
**⚠️ ET UNE COLLISION D'IDENTIFIANTS EST TOMBÉE AVEC — trouvée par la MESURE et plus vieille
que la task.** `{jeu}:game:measure` s'est arrêté sur « *"base" is not a valid Destination for
this Standard Move* », et le motif n'est ni la passive ni le résolveur : **deux Game Objects
portaient un même identifiant** (119). Le compteur de copies de `RiftboundGameSetup` repartait
de **zéro à chaque section** d'une liste, donc une carte rangée à la fois en Champion Zone et
au Main Deck recevait deux fois `p{siège}:{carte}:0` — **onze listes du corpus sur 36**.

**Il était INATTEIGNABLE, et c'est ce qui l'a caché** : un Chosen Champion ne quitte sa zone
que s'il est **jouable** (419.1.a), et aucune des onze cartes ne compilait. Cette tranche en
rend une exécutable, et la collision est devenue une partie qui **plante** — `findCard()`
rendait un exemplaire quand le Move demandait l'autre, donc un Standard Move offert puis
refusé (144.4).

**Le correctif est un compteur par `(siège, carte)`** tenu pour toute la mise en place, et il
est choisi pour ce qu'il **préserve** : une carte qu'une seule section porte garde ses
identifiants au caractère près, donc 25 listes sur 36 ne bougent pas. **ET IL NE DÉPLACE
AUCUNE PARTIE, mesuré et non supposé** : appliqué SEUL sur `main`, il rend
17 / 50 / 31,4 / σ8,7, 18-12, **13 856 pas** et la **même suite graine par graine** que la
mesure d'avant — donc tout ce que `#duree-cpu-43-2` montre vient de la carte entrante. C'est
`#un-invariant-est-tombe-avec` pour la seconde fois : un invariant du moteur trouvé par une
mesure et jamais par une lecture.

<a id="static-ability-remesure"></a>
**ET 19 ET 125 DEPUIS LE 2026-08-30 — task-43, tranche 3, la couche ABILITY d'une passive
amie (477.2, 363).** C'est la **même** sixième source, qui gagne la moitié qu'elle n'avait
pas encore : un `assertIsArithmetic()` refusait tout pas `grant_keyword` **avant** de
regarder sa cible, et c'est ce garde de forme qui tombe — pas un nouveau lecteur.

| | tranche 2 | tranche 3 |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 124 | **125** |
| refusées | 1 037 | **1 036** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_ability` | 318 | **308** |
| dont `static:operation:grant_keyword` | **21** | **0** |
| `static:target:filter:tags` | 2 | **8** |
| `static:target:each:any` | 3 | **5** |
| `static:target:self` | 1 | **4** |
| `unsupported_keyword` | 92 | **101** |
| listes de corpus | 70 / 77 | **70 / 77** |

**UNE SEULE carte entre — `Captain Farron`** (ogn-015-298, « *Other friendly units here have
[Assault]* »), et **aucune ne sort** ; comme `Garen, Commander`, elle entre dans la
**seconde** colonne — une passive n'exécute rien.

<a id="operation-neuf-nest-plus-une-ligne"></a>
**⚠️ LE CADRAGE ANNONÇAIT HUIT ENTRANTES, LE COMPILATEUR RÉEL EN RETIENT UNE.** Une sonde
posée sur `PassiveAbility::friendlyGrantsIn()` **en isolation** avait laissé croire à huit
cartes gagnées ; le compte qui compte est celui du **même** `RiftboundEffectCompiler::
compile()` qu'appelle `effects:coverage`, et il ne bouge que d'une. Mesuré sur les 52
capacités `static` à `operation: grant_keyword` : **14** sont des Dependent Abilities de la
828 (routées ailleurs), et sur les 38 qui restent, **12** ont une condition non nulle. Des 26
à condition nulle, **DEUX** compilent en isolation — `Captain Farron` et `Taric, Protector`
(ogn-074-298, un `[Shield]` « here ») — et **une seule** entre réellement : Taric imprime
`[Tank]` sur une AUTRE de ses capacités, rencontrée **avant** dans la liste, donc elle reste
refusée sous `unsupported_keyword: tank` — le mouvement de Ganking, d'Ambush, d'Accelerate et
de Deflect **relu à l'envers**, un obstacle qui n'était pas le seul et qui reste seul en
poste.

**SIX cartes de plus refusent sous un champ que le ⚖️ n°1 ne couvrait pas** — `tags` :
`Rumble, Hotheaded`, `Mechanized Menace`, `Purifier` visent « *each friendly unit with the
Mech/Equipment tag* », un sous-ensemble que la 363 permet et que « *each friendly unit* » nu
ne couvre pas. Et **treize occurrences sur onze cartes** retombent sur un mot-clef que
`GrantableKeywords` ne connaît pas (`deflect`, `vision`, `accelerate`, `quick_draw`,
`weaponmaster`) — dont **trois masquées** par une capacité plus ancienne de la même carte
(`Gemcraft Seer` → `unsupported_keyword: vision` imprimé, `Petricite Monument` →
`: temporary` accordé ailleurs, `Lillia, Protector of Dreams` → `unsupported_trigger:
filter.namedConditions`) et **neuf réelles**. L'addition se referme au chiffre près :
21 = 6 (`tags`) + 2 (`each:any`) + 3 (`self`) + 9 (`unsupported_keyword`) + 1 (`effectFree`).

**LES DEUX LISTES DE CORPUS NE BOUGENT PAS — 70 / 77**, l'écart restant à **7** pour la
**douzième** fois : `Captain Farron` coûte 4 Energy **+ 1 Power Fury**, que les runes
**Mind** du balayage ne produisent pas.

<a id="duree-cpu-43-3"></a>
#### Ce que la couche Ability y a changé — remesuré le 2026-08-30 (task-43, tranche 3)

**RIEN, et le motif est structurel** : `Captain Farron` n'est dans **AUCUNE** des 36 listes
du corpus, donc il n'y a pas de paire à choisir — le cas de `Fae Dragon`/`buff_spent` et de
`combat_won` pour la troisième fois.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-43 tranche 2 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| tranche 3 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine**, mêmes effets résolus (`draw` 129, `deal_damage` 92,
`kill` 48), 0 Burn Out — vérifié par `git stash` sur les trois fichiers de la tranche.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-trois remesures précédentes : rien ici
ne juge une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et il ne bouge
pas — la seconde entrante de la task n'a simplement aucun deck pour la porter.

<a id="7b-remesure"></a>
**ET C'EST ARRIVÉ POUR LA PREMIÈRE FOIS — tranche 7b de la task-19, 2026-08-24.** Le handler
`discard` (422) et son émetteur `card_discarded` sont écrits, donc l'événement a quitté
`UnemittedEvent` pour `GameEvent` (3 émetteurs → **4**, 31 verdicts → **30**) et les **quatre**
capacités qui l'écoutaient ont cessé d'être inertes. Leurs cartes sont **retournées au refus**, sous
un motif plus profond que celui qu'elles n'avaient plus :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Flame Chompers` (ogn-006-298) | `unsupported_node: cost_gated` |
| `Mask Mother` (ven-094-166) | `unsupported_node: cost_gated` |
| `Jinx, Rebel` (ogn-202-298 et ogn-202a-298) | `targeting_effect: ready:determiner:self` |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| exécutables sans effet | 61 | **57** |
| refusées | 1 107 | **1 111** |
| déclencheurs neutralisés | 26 | **22** (`no_producer` 18 → **14**) |
| liste jouable, plateau vide | 24 | **22** |
| liste jouable, une unité au Battlefield | 27 | **25** |
| Chosen Champions exécutables | 8 cartes / 4 noms | **6 / 3** |

**Aucune carte n'est entrée en échange**, et c'est l'écart au cadrage de la tranche : le handler
`discard` est écrit et **inatteignable depuis le corpus** (`#7b-sans-carte`). Le seul mouvement
positif est un refus plus **précis** — `Get Excited!` (ogn-008-298) passe de
`unsupported_effect: discard` à `unsupported_node: stat_ref`, c'est-à-dire que son pas de défausse
compile désormais et que seule la seconde instruction la retient.

<a id="buff-remesure"></a>
**ET UN SECOND ÉMETTEUR EST NÉ LE 2026-08-25 — tranche 3 de la task-23, `unit_buffed` (426).** Le
handler `buff` et son émetteur sont écrits dans le même commit (la règle de cette section), donc
l'événement a quitté `UnemittedEvent` pour `GameEvent` (4 émetteurs → **5**, 30 verdicts → **29**)
et les **deux** capacités qui l'écoutaient ont cessé d'être inertes. Leurs cartes sont **retournées
au refus**, sous un motif plus profond que celui qu'elles n'avaient plus :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Mistfall` (ogn-152-298) | `unsupported_trigger: filter.controller` |
| `Simian Ancestor` (sfd-047-221) | `targeting_effect: ready:determiner:self` |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 17 | **17** |
| exécutables sans effet | 65 | **63** |
| refusées | 1 098 | **1 100** |
| déclencheurs neutralisés | 22 | **20** (`no_producer` 14 → **12**) |
| `unsupported_effect` | 77 | **69** (`buff` ×8 disparaît) |
| `targeting_effect` | 33 | **42** |
| liste jouable, plateau vide | 28 | **28** |
| liste jouable, une unité au Battlefield | 34 | **34** |

**Aucune carte n'est entrée en échange**, comme pour la 7b (`#7b-remesure`) : le handler `buff` est
écrit et **inatteignable depuis le corpus** (`#buff-sans-carte`). Les huit porteuses d'un `buff`
changent toutes de motif vers un refus plus **précis** — leur instruction compile, c'est la **forme
de leur cible** qui les retient.


**Une émission de plus est aussi une émission de MOINS ailleurs, et il faut le savoir** : l'émetteur
suit le **geste** et non l'instruction. La 426.1.c le dit en toutes lettres (« *If that unit is
chosen for a game effect that would buff it and it is already buffed, its ability will **not
trigger*** »), donc `Buff::place()` rend un booléen et `unit_buffed` ne part que si le compteur a
réellement été posé. C'est le premier émetteur de ce moteur dont le fait **ne se produit pas à
chaque fois qu'on le demande**, et un cri inconditionnel aurait produit un plateau strictement
conforme (le compteur reste unique) avec une partie fausse.

<a id="became-mighty-relu"></a>
**ET LE COMPTE A ÉTÉ RELU LE 2026-08-25 SANS BOUGER — mais une de ses lignes a changé de sens.**
La tranche 1 de la task-23 fait APPLIQUER `[Assault X]` et `[Shield X]`, donc une Might **franchit
désormais 5** au milieu d'un Combat : le fait de la 709 (`became_mighty`, ×4 capacités) se produit
pour de bon, là où il était impossible la veille. Les quatre capacités restent pourtant **inertes**
et leurs cartes jouables, parce que le cas 1 juge un **émetteur** et qu'aucun n'existe — ce qu'il
faudrait est un détecteur de transition, pas un applicateur.

C'est la première fois que la table dit « vacuité » d'un fait qui **arrive**, et c'est exactement la
lecture que `EventProducer` `#vacuite` demande de refaire à chaque chantier : le jour où un émetteur
de la 709 naît, ces quatre-là reviennent au refus. Rien n'a été retiré du compte en attendant —
supprimer une ligne pour rendre le rapport vert est ce que cette section interdit.

<a id="became-mighty-remesure"></a>
**CE JOUR EST LE LENDEMAIN — task-25, 2026-08-25, et c'est le TROISIÈME émetteur qui fait remonter
ce compte.** `Cleanup::observeMight()` crie `became_mighty` (709), donc l'événement a quitté
`UnemittedEvent` pour `GameEvent` (5 émetteurs → **6**, 29 verdicts → **28**) et les **quatre**
capacités qui l'écoutaient ont cessé d'être inertes. Leurs cartes sont **retournées au refus** :

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Fiora, Worthy` (sfd-180-221 et sfd-180a-221) | `unsupported_trigger: role:none` |
| `Grand Duelist` (sfd-205-221 et sfd-251-221) | `unsupported_trigger: role:none` |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 63 | **59** |
| refusées | 1 099 | **1 103** |
| déclencheurs neutralisés | 20 | **16** (`no_producer` 12 → **8**) |
| `unsupported_trigger` | 79 | **83** (`role:none` 20 → **24**) |
| `unsupported_node` | 163 | **163** — `cost_gated` ne bouge pas (×22) |
| liste jouable, plateau vide | 28 | **26** |
| liste jouable, une unité au Battlefield | 35 | **33** |
| Chosen Champions exécutables | 7 cartes / 4 noms | **5 / 3** |

<a id="pas-cost-gated"></a>
**⚠️ LE MOTIF N'EST PAS CELUI QUE LE CADRAGE ANNONÇAIT, et c'est un écart mesuré.** La task-25
prévoyait `unsupported_node: cost_gated` — un paiement optionnel en résolution pour `Fiora, Worthy`,
un `exhaust:self` pour `Grand Duelist`. C'est vrai de leur **effet**, et ce n'est pas ce que le
compilateur rapporte : il refuse **plus tôt**, sur le `reference.role` du déclenchement, que
l'artefact ne porte pas. Les deux comptes le confirment ensemble — `role:none` gagne exactement 4
capacités et `cost_gated` n'en gagne aucune.

Ce n'est pas une nuance de rangement : un refus sur le **rôle** dit qu'on ne sait pas à quoi « *it* »
renvoie une fois le déclenchement parti (383), donc ces cartes se rouvriront d'abord par la
grammaire du sujet et **ensuite** seulement par un handler de `cost_gated`. Le cadrage nommait la
seconde marche en croyant nommer la première.

**Aucune carte n'entre en échange**, comme pour la 7b et pour le Buff, et pour une raison de plus :
cette tranche n'écrit **aucun handler**. C'est le premier émetteur du dépôt livré seul — la règle
« un handler arrive avec son cri » (`#grain-action`) demande qu'un cri accompagne son geste, pas
qu'un cri s'accompagne d'un geste, et ce qui manquait ici était le cri.

<a id="empower-ne-bouge-rien"></a>
**ET LE QUATORZIÈME ÉMETTEUR NE DÉPLACE RIEN NON PLUS — task-41, `became_empowered` (441.2.a).**
`Empower::perform()` crie quand le statut est réellement posé, donc l'événement a quitté
`UnemittedEvent` pour `GameEvent` (13 émetteurs → **14**, 23 verdicts → **22**) — et les trois
colonnes restent à **19 / 103 / 1 058**, les déclencheurs neutralisés à **6**.

C'est le second émetteur du dépôt à ne bouger aucun chiffre après `buff_spent`
(`#fae-dragon-ne-bouge-pas`), et il l'est pour la même raison **multipliée par dix** : ses dix
écoutantes ont toutes un **second** obstacle, donc lever l'inertie ne rend aucune d'elles jouable.
Ce qui bouge est le **motif** de quatre d'entre elles, et vers un refus **plus tôt** — le
compilateur rencontre désormais leur déclencheur avant la capacité activée qui les refusait.
Détail : `#empower-remesure` et `#quatre-changent-de-parole`.

<a id="spend-buff-remesure"></a>
**ET LE PENDANT EST ARRIVÉ LE 2026-08-25 — task-26, `buff_spent` (702.2.b), le SEPTIÈME émetteur.**
`Buff::spend()` retire le compteur que `place()` pose, et l'événement a quitté `UnemittedEvent` pour
`GameEvent` (6 émetteurs → **7**, 28 verdicts → **27**). C'est la seconde moitié de la 702.2 —
« *Buffs can be added **or spent*** » — et le miroir tient jusqu'au booléen : le cri suit le geste,
donc une unité **sans** compteur ne fait rien et ne crie rien (702.2.b.1, `GameEvent::BuffSpent`
`#pas-si-nu`).

**ET C'EST LE PREMIER ÉMETTEUR DU DÉPÔT QUI NE DÉPLACE AUCUN CHIFFRE. Mesuré :**

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 59 | **59** |
| refusées | 1 103 | **1 103** |
| déclencheurs neutralisés | 16 | **16** (`no_producer` **8**, inchangé) |
| tous les motifs de refus | — | **inchangés, tête pour tête** |
| listes de corpus | 26 / 33 | **26 / 33** |

Le rapport `--format=json` est **identique au byte près** avant et après.

<a id="fae-dragon-ne-bouge-pas"></a>
**⚠️ ÉCART AU CADRAGE, MESURÉ : `Fae Dragon` ne « retourne » PAS au refus, elle n'en est jamais
sortie.** Le dossier de la task-26 annonçait « refusées +1, déclencheurs neutralisés −1, la ligne
`no_producer` », par analogie avec les trois émetteurs précédents. La mesure dit autre chose :
`Fae Dragon` (sfd-101-221) est **la seule** écoutante de `buff_spent` au corpus — un grep sur les
artefacts, une carte — et elle est refusée depuis la tranche 3 de la task-23 sous
`targeting_effect: buff:determiner:up_to`, c'est-à-dire par **son autre capacité**, celle qui *pose*
un compteur (355.13, `#buff-sans-carte`).

Ce n'est pas un détail de comptage, c'est la borne du cas 1 de `#grain-action` : la vacuité ne rend
jouable qu'une carte dont le déclencheur inerte est le **seul** obstacle. Les trois émetteurs
précédents tombaient sur des cartes qui n'en avaient qu'un ; celui-ci tombe sur une carte qui en a
deux, donc lever l'inertie ne déplace rien. **Un émetteur peut naître sans qu'aucun chiffre ne
bouge**, et c'est la première fois que ce dossier peut l'écrire.

Le garde est daté : `RiftboundPlayableCardsTest` `#buff-spent-ne-bouge-rien` affirme le motif réel,
l'absence d'`inertTriggers`, et le déménagement de l'événement — il rougira le jour où l'autre
obstacle de cette carte tombera.

**Et le cri n'a AUCUN appelant de résolution**, ce qui est nommé plutôt que caché : `spend_buff`
n'est pas une `ExecutableEffect` — sa règle (702.2.b) n'est pas une Game Action du bloc 413-444 que
la 412 énumère, et `EffectDictionary.json` lui donne `targeting.required: false`, ce que la 704.1
fonde (« *Buffs are counters, and thus are **not targeted*** »). Un `EffectStep` de cet `effectId` ne
porterait donc aucune unité. Son premier appelant réel sera le **coût** de la 357.2 (12 cartes,
task-29), et le ⚖️ n°1 de la task-26 a tranché d'écrire le geste maintenant pour qu'il s'y branche
(`Buff` `#hors-effectexecutor`).

<a id="move-completed-remesure"></a>
**ET LE HUITIÈME ÉMETTEUR EST NÉ LE 2026-08-25 — task-37, `move_completed` (453), et c'est le SEUL
qui ferme un CAS entier.** `StandardMove::perform()` crie quand le Move est accompli, donc
l'événement a quitté `UnemittedEvent` pour `GameEvent` (8 émetteurs → **9**, 26 verdicts → **25**) —
et avec lui **le cas 2 de `#grain-action`**, dont il était l'unique porteur
(`#le-cas-2-na-plus-dexemple`).

Les **huit** cartes dont le déclencheur écoutait leur propre Move cessent d'être inertes et
retournent au refus. C'est le mouvement des trois émetteurs précédents, à une différence près qui
change tout : elles étaient jouables **contre une retenue**, donc elles gagnent leur Move en perdant
leur jouabilité — le même échange vu des deux côtés.

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Traveling Merchant` (ogn-185-298) | `unsupported_trigger: role:none`, puis `unsupported_node: cost_gated` |
| `Apprentice Smith` (sfd-041-221), `Stellacorn Herder` (sfd-048-221) | `unsupported_trigger: role:none` |
| `Treasure Hunter` (sfd-130-221), `Imposing Challenger` (unl-105-219) | idem |
| `Hwei, Brooding Painter` (unl-080-219) | idem — et c'était un **Chosen Champion** exécutable |
| `Pakaa Protector` (ven-033-166), `Shadow Order Disciple` (ven-095-166) | idem |

Mesuré, dans le commit qui déplace les chiffres :

| | avant | après |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 93 | **85** |
| refusées | 1 069 | **1 077** |
| déclencheurs neutralisés | 14 | **6** (`own_standard_move` 8 → **0**, `no_producer` inchangé à 6) |
| `unsupported_trigger` | 93 | **112** (`role:none` 24 → **43**) |
| `unemitted_event` | 113 | **102** (`move_completed` ×11 disparaît) |
| liste jouable, plateau vide | 29 | **21** |
| liste jouable, une unité au Battlefield | 35 | **27** |

<a id="cout-de-base-remesure"></a>
**ET 18 / 89 / 1 073 DEPUIS LE 2026-08-26** — task-39, le coût de base d'une capacité déclenchée
(383.3.b) et le rôle **niché** du déclencheur. **Quatre cartes entrent, aucune ne sort**, et c'est
la lecture à l'envers de la table ci-dessus : ce que la 37 avait retiré, la 39 le rend.

| | task-37 | task-39 |
|---|---|---|
| jouables avec effet | 18 | **18** |
| exécutables sans effet | 85 | **89** |
| refusées | 1 077 | **1 073** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_trigger` | 112 | **84** (`role:none` 43 → **15**) |
| `unsupported_node` | 182 | **190** (`cost_gated` 26 → **12**, plus `cost_gated:optional` **8**) |
| liste jouable, plateau vide | 21 | **24** |
| liste jouable, une unité au Battlefield | 27 | **30** |

| Ce qui entre | Ce qu'elle imprime | Ce qui la refusait |
|---|---|---|
| `Traveling Merchant` (ogn-185-298) | « *When I move, discard 1, then draw 1* » | `role:none`, **puis** `cost_gated` |
| `Undercover Agent` (ogn-178-298) | « *[Deathknell] — Discard 2, then draw 2* » | `cost_gated` |
| `Evershade Stalker` (unl-123-219) | « *When you play me, discard 1, then draw 1* » | `cost_gated` |
| `Doran's Ring` (sfd-124-221) | la même chose, en **section 136** (`effectTextAbilities`) | `cost_gated` |
| `Stellacorn Herder` (sfd-048-221) | — | `role:none` **seul** — elle n'entre que dans les deux listes de corpus |

**`unsupported_node` MONTE et c'est le comportement voulu** : les 28 cartes que le rôle niché
débloque se font refuser **plus profond**, ce qu'un refus plus juste doit faire. Et le `cost_gated`
se **scinde** — 12 qui ne sont pas en tête d'une déclenchée (donc `flatten()` les refuse comme
avant), 8 qui le sont et portent un « *you may* » (383.3.a, hors périmètre par le ⚖️ n°1 de la
task-39, option B).
| Chosen Champions exécutables | 3 cartes / 3 noms | **2 / 2** |

**Les deux listes perdent les MÊMES huit cartes**, donc leur écart reste à **6** : les huit sont des
unités qui ne ciblent rien, donc elles étaient offertes des deux côtés et sortent des deux côtés.

<a id="move-completed-sans-auditeur"></a>
> **✅ FERMÉ LE 2026-08-26 (task-39) : l'émetteur a ses auditeurs.** Le paragraphe ci-dessous reste
> écrit parce qu'il a chiffré les deux murs et que la sonde qu'il décrit est ce qui a rendu la
> task-39 cadrable. Ce qui a changé : le **rôle niché** est lu (`role:none` 43 → **15**), et le
> `cost_gated` du marchand est lu comme le **coût de base** de la 383.3.b — donc `Traveling
> Merchant` compile, écoute, et son cycle a été vu dans un navigateur (`#le-cout-de-base`).
>
> **Un TROISIÈME mur est tombé avec eux, et il n'était dans aucun cadrage** : le détecteur
> n'écoutait pas la **garnison** d'un Battlefield (`RiftboundTriggerDetector`
> `#la-garnison-ecoute`). Une unité qui vient de marcher sur un lieu quittait `base` et cessait
> d'écouter — invisible tant qu'aucun événement n'avait pour objet une unité qui vient d'arriver là.

**⚠️ AUCUNE DES 44 ÉCOUTANTES NE COMPILE, et c'est un émetteur écrit et SANS AUDITEUR** — le cas de
`became_mighty` (task-25) reproduit à l'identique. Le cadrage de la task annonçait « 47 écoutantes »
et prévoyait que les huit deviennent « jouables ET mobiles » ; les deux moitiés sont fausses, et
c'est mesuré :

- **elles sont 44 et non 47** (42 en `abilities`, 2 en `effectTextAbilities`), sur 44 cartes ;
- **41 sont refusées sur `role:none`**, 2 sur `role:opponent` (`ogn-158-298` et son tirage), et
  **une seule** passe le contrôle de rôle pour se faire refuser par son effet (`unl-133-219`,
  `cost_gated`).

<a id="le-role-est-niche"></a>
**LA CAUSE DES 41 EST UNE FORME D'ARTEFACT, pas une propriété de ces cartes**, et elle dément une
phrase du dossier. La task-25 écrivait que le compilateur refuse `Fiora, Worthy` « *sur le
`reference.role` du déclenchement, **absent de l'artefact*** ». Il n'est pas absent : il est
**niché**. Le compilateur lit `trigger.reference.role`, et l'artefact écrit souvent
`trigger.reference.reference.role` — une `TargetPhrase` complète (`bindingId: trigger_subject`,
`determiner: self`, `filter: {}`, `zone: null`) dont le rôle est au second étage.

Mesuré sur tout le corpus : **363 déclenchements portent la forme plate, 179 la forme nichée**, et
les 179 sont **uniformes** (`determiner: self`, `quantity: null`, `filter` vide, `zone: null`,
`innerRole: self`). Ce n'est donc pas une particularité de `move_completed` — 39 de ses 44
écoutantes la portent, mais 140 autres déclenchements du corpus aussi, sur d'autres événements.

**Une sonde jetable a chiffré ce que l'accepter coûterait**, plutôt que de le supposer : `role:none`
tomberait de 43 à **15**, 28 cartes iraient vers un refus **plus profond** (`unsupported_node`
182 → 196, `conditional` 27 → 32, `cost_gated` 24 → 26, `create_token` 17 → 19) — et **une seule
carte entrerait** (exécutables 85 → 86, jouables inchangées à 18). La sonde a été **retirée** : elle
déplace 28 cartes pour en ouvrir une, et surtout elle **n'ouvre pas le marchand**, qui reste refusé
sous `cost_gated`. C'est une tranche à elle seule, avec sa propre mesure.

> **ÉCRITE LE 2026-08-26 (task-39), et la sonde avait raison au chiffre près** : `role:none` 43 →
> **15**, `unsupported_node` 182 → 196 par le seul rôle niché, **une** carte gagnée
> (`Stellacorn Herder`, sfd-048-221). La forme nichée est aplatie **seulement si l'enveloppe ne
> restreint rien** — `determiner: self`, filtre vide, `zone: null` —, sans quoi l'aplatir jetterait
> une restriction en silence ; une enveloppe qui porterait autre chose retombe sur `role:none`, son
> refus d'avant. Un test daté tient les deux formes et le refus
> (`RiftboundEffectCompilerTest` `#role-niche`).

<a id="le-marchand-a-deux-murs"></a>
**`Traveling Merchant` a DEUX murs et non un**, et c'est ce qui rend le point 4 du cadrage
inatteignable — le cycle complet (Move → Cleanup → Chain → `discard` qui suspend → `choice` →
`draw`) n'est jouable par aucune carte :

1. **le rôle niché** ci-dessus ;
2. **son effet est un `cost_gated`.** Sa carte imprime « *When I move, discard 1, **then** draw 1* »
   — une séquence — et la grammaire l'écrit comme un **coût** (`{kind: cost_gated, cost: discard,
   then: draw}`), c'est-à-dire « *discard 1 **to** draw 1* ». Le `CLAUDE.md` racine note déjà que les
   textes en « *, then* » sont des `cost_gated` refusés en bloc. C'est un trou de **grammaire** avant
   d'être un trou de moteur, et le corriger déplacerait la sémantique de la carte, pas seulement sa
   compilation.

Le second mur est le plus intéressant des deux : `UnemittedEvent` citait cette carte comme « *When I
move, **you may** discard 1 to draw 1* » — la lecture optionnelle — là où le corpus normalisé imprime
« *discard 1, then draw 1* ». **Un des deux textes est faux**, et c'est le docblock qui l'était :
l'artefact suit la grammaire, la grammaire suit le corpus, et le corpus dit « then ».

**Écarté nommément** :

- **un événement ambigu est rangé au cas 3**, et l'hésitation est écrite : `ability_activated` — les
  seules capacités activées de ce moteur sont les deux de la 164.2, que la 429.2 fait résoudre hors
  de la Chain, donc la lettre du dictionnaire (« *put on the Chain and processed* ») dirait
  « vacuité » là où le fait « un joueur a activé une capacité » se produit à chaque Main Phase ;
- **un déclencheur qui écoute AUSSI un événement émis n'est jamais inerte**, même si son autre moitié
  l'est : il peut partir. Le contrôle est écrit avant d'avoir un cas dans le corpus ;
- **un sujet qui n'est pas `self` reste refusé au cas 2** : retenir un Move ne retient que celui de
  cette unité, donc `any`, `filtered`, `here` et `unrecorded` tombent du côté sûr. Onze cartes à
  `move_completed` restent refusées pour cette raison ;
- **la famille de scénarios rejouables ne porte pas ce geste**, et c'est une conséquence de sa
  propre contrainte : elle court sans base de données et appelle `StandardMove` directement, donc
  elle ne traverse ni l'offre ni le refus. La preuve est faite là où le geste se produit — une
  session réelle, `GET /state` puis `POST /action` (`GameSessionWithheldMoveTest`).

<a id="duree-cpu"></a>
#### Combien dure une partie CPU vs CPU — mesuré le 2026-08-15 (task-07)

> **Cette section est datée d'avant le producteur de la 355.8**, et elle est gardée telle quelle :
> la remesure de la task-16 est juste en dessous (`#duree-cpu-16`), et l'écart entre les deux est
> lui-même le résultat. Un chiffre remplacé en silence ne dirait pas ce qui l'a déplacé.

30 parties par paire, graines 1-30, montées et déroulées par le **vrai** chemin
(`RiftboundStartGameSession` puis `POST /advance` en boucle, un snapshot par pas), sur une base
jetable. **Toutes se terminent.**

| Paire | demi-tours (min / max / moy. / σ) | fins par points | fins par Burn Out | cartes jouées | Moves | Combats |
|---|---|---|---|---|---|---|
| `Lux Proving Grounds` / `Zed Champion Deck` | 19 / 64 / **28,9** / 10,1 | **30/30** | 0 | 114 | 54 | 60 |
| `Lux Proving Grounds` / `Garen Proving Grounds` | 19 / 63 / **27,0** / 10,2 | **30/30** | 0 | 168 | 85 | 156 |

**Le chiffre de la task-06 est remplacé** : 71 demi-tours à variance nulle, 100 % Burn Out, un
chiffre daté d'avant les politiques actives. Ce qui l'a déplacé n'est pas la longueur mais la
**source des points** : un Conquer (469.1) donne le contrôle d'un Battlefield, et son détenteur
score ensuite un point par tour au Scoring Step (469.2) — le premier Conquer réussi vaut donc les
huit points en sept tours. La variance nulle a disparu avec lui : elle venait de ce que personne ne
jouait rien, donc la longueur ne dépendait que de la taille des decks.

**Une découverte qui n'est pas une conséquence de la tranche, et qu'il faut lire comme telle** : sur
la première paire, `Lux Proving Grounds` gagne **30/30 dans les deux sens de siège**, et le journal
dit pourquoi — `Zed Champion Deck` ne joue **aucune** carte, ni ne bouge, de toute la partie. Ce
n'est ni un défaut de la politique ni un avantage de position : le corpus n'a que **douze cartes
exécutables** (`riftbound:effects:coverage`), et cette liste n'en contient aucune. La seconde paire
est là pour ça — les deux decks en portent, les deux sièges agissent, et les victoires se répartissent
21/9. **Toute mesure CPU vs CPU est donc d'abord une mesure de ce que le corpus laisse jouer**, et une
paire dont un seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté.

<a id="duree-cpu-16"></a>
#### Ce que la 355.8 y a changé — remesuré le 2026-08-15 (task-16)

**Mêmes graines, même chemin, même script** : la ligne « avant » a été reproduite à l'identique sur
le commit d'avant la tranche (27,0 / σ 10,2 / 21-9), ce qui est ce qui rend la comparaison
lisible — deux mesures d'un même outil et non deux outils.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours (min / max / moy. / σ) | fins par points | cartes jouées | choix de cible | résolutions avec kill | victoires |
|---|---|---|---|---|---|---|
| avant (task-07) | 19 / 63 / **27,0** / 10,2 | 30/30 | 168 | 0 | 0 | 21 / 9 |
| après (task-16) | 19 / 78 / **62,4** / 17,3 | 30/30 | **1 210** | 21 | 107 | **29 / 1** |

**Trois chiffres bougent ensemble, et le troisième explique les deux autres.** Les parties durent
2,3 fois plus longtemps, sept fois plus de cartes sont jouées, et le déséquilibre passe de 21-9 à
29-1. La cause est le **retrait** : `Lux Proving Grounds` porte des sorts qui blessent et qui tuent,
`Garen Proving Grounds` non — donc les unités qui prennent un Battlefield en sont désormais
délogées, la 190.4.c en retire le contrôle au ménage suivant (323.6), et le Hold cesse de rapporter.
Un Conquer n'est plus définitif, ce qui rallonge la partie ; et le camp qui peut défaire un Conquer
adverse gagne presque toujours.

**Ce que ça confirme, plutôt que ce que ça découvre** : la task-07 écrivait qu'« une paire dont un
seul camp peut agir ne mesure que la vitesse d'un Conquer non contesté ». La seconde paire avait été
ajoutée pour que les deux camps agissent — elle mesure maintenant qu'un seul camp peut *retirer*, et
la phrase vaut à l'identique un cran plus loin. **Une mesure CPU vs CPU reste d'abord une mesure de
ce que le corpus laisse jouer**, et il faudra une paire dont les deux camps portent du retrait pour
mesurer autre chose.

**Ce que ça ne dit PAS, et qu'il ne faut pas y lire** : rien de ces chiffres ne juge
`first_legal_target`. Elle vise la première unité de la liste, y compris une amie
(`FirstLegalTargetPolicy` `#aveu`), donc les 107 kills et les 21 choix ne mesurent pas une
stratégie — ils mesurent qu'il s'en produit. Comparer deux politiques de cible demandera une
seconde politique, donc un `CardScorer`.

**Ces chiffres ont été REPRODUITS À L'IDENTIQUE le 2026-08-17** (sous-tranche 5.1.1 de la task-19,
qui fait taper ses runes à une machine avant qu'elle ne pose sa carte), et c'est le résultat : mêmes
graines, même paire, **62,4 / σ 17,3, 30/30, 657 cartes jouées, 21 choix de cible, 107 kills,
29-1**. Aucune colonne d'issue ne bouge — la décision est la même, seule sa forme a changé. Ce qui
monte est ce que la forme ajoute : **3 697 taps**, snapshots 21 319 → **24 463** et
`session_decisions` 5 057 → **8 201** (+3 144 chacun), dont **`kind: pay` 553 → 0**. L'arithmétique
se referme — 3 697 taps moins 553 pas de paiement disparus font exactement les 3 144 pas gagnés.

**Une colonne de la table ci-dessus se lit autrement depuis** : « cartes jouées 1 210 » comptait des
**pas** `play:`, et une carte payable de plusieurs façons en produisait deux (l'annonce puis le
paiement). Le compte de cartes est **657** dans les deux mesures ; le tableau complet est dans
`docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md`, section 5.1.1.

<a id="duree-cpu-23"></a>
#### Ce qu'Assault et Shield y ont changé — remesuré le 2026-08-25 (task-23, tranche 1)

**Mêmes graines, même paire, même chemin**, et cette fois l'instrument aussi est le même d'une
mesure à l'autre : `riftbound:game:measure` a remplacé le script de la tranche 0 et a reproduit ses
chiffres au chiffre près avant de servir ici (`#pourquoi-une-commande`).

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours (min / max / moy. / σ) | victoires | cartes jouées | taps | cibles | résolutions | kill / deal_damage | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant (task-16 → task-23 tranche 0) | 19 / 78 / **62,4** / 17,3 | **29 / 1** | 657 | 3 697 | 21 | 612 | 107 / 199 | 49 |
| après (tranche 1) | 17 / 52 / **29,2** / 9,6 | **17 / 13** | 399 | 1 918 | 33 | 254 | 50 / 77 | **0** |

**C'est le plus gros déplacement d'issue que ce dépôt ait mesuré**, et il se lit dans une seule
colonne : `Garen Proving Grounds` porte **3 `Daring Poro` + 2 `Petty Officer` + 2 `Garen, Rugged`**,
c'est-à-dire sept cartes qu'il ne pouvait pas jouer la veille. Le camp qui subissait depuis la
task-16 joue enfin, et le 29-1 redevient un 17-13.

**Les parties sont deux fois plus courtes, et la cause n'est pas Assault** : c'est que les deux camps
posent des unités, donc un Battlefield change de mains au lieu d'être tenu sans opposition. Les
**49 Burn Out tombent à 0** dans le même mouvement — plus aucune partie ne va assez loin pour épuiser
un deck. La suite des demi-tours est **plus courte sur 28 graines sur 30**, jamais plus longue, et
les deux qui ne bougent pas (10 et 29) sont les deux parties les plus courtes de l'ancienne mesure —
elles finissaient avant qu'aucune de ces cartes ne soit posée.

`68,78,38,64,73,61,77,72,72,19,73,71,63,72,72,76,75,72,77,44,52,19,48,77,71,71,72,67,22,55`
→ `17,52,30,26,43,20,22,37,24,19,19,19,29,36,42,41,23,20,40,30,37,17,23,34,44,32,36,21,22,20`

**Ce que ça CONFIRME, une troisième fois** : la task-07 écrivait qu'« une paire dont un seul camp
peut agir ne mesure que la vitesse d'un Conquer non contesté », la task-16 l'a relu un cran plus loin
(« un seul camp peut *retirer* »), et cette mesure-ci en donne la contraposée — dès que le second
camp peut agir, l'écart de victoires s'effondre. **Une mesure CPU vs CPU reste d'abord une mesure de
ce que le corpus laisse jouer.**

**Ce que ça ne dit PAS** : rien ici ne juge `first_play_then_first_move` ni ne mesure la valeur d'un
`[Assault 2]`. Les 33 choix de cible et les 50 kills disent qu'il s'en produit, jamais qu'ils soient
bons — et le déplacement mesuré est celui du **nombre de cartes jouables**, pas celui d'une
stratégie. Comparer deux politiques demandera un `CardScorer`.

**Et il déplace les plateaux pré-montés de la task-22**, ce qui n'était pas prévisible : les deux
scénarios de la graine 26001 ont dû être **re-dérivés** — le siège CPU pose désormais un `Daring
Poro` au tour 4, le mène au Battlefield 0, et un Showdown s'ouvre sur le tour adverse. Le siège
humain y répond par `showdown:pass_focus` là où il passait son tour, et l'état `cible-attendue` offre
**4 candidates au lieu de 2**. Un checkpoint qui affirme ses valeurs fait rougir `make db-e2e`
bruyamment, ce qui est exactement l'ordre dans lequel on veut l'apprendre.

<a id="duree-cpu-23-2"></a>
#### Ce que le `modifier` à durée y a changé — remesuré le 2026-08-25 (task-23, tranche 2)

**La paire de référence ne bouge PAS D'UN CHIFFRE**, et c'est le résultat plutôt qu'une absence de
résultat :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| tranche 1 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| tranche 2 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

La suite des demi-tours est identique **graine par graine**, et la raison est vérifiable en une
ligne : **aucun des deux decks ne porte l'une des cinq cartes que la tranche ouvre**. C'est la
quatrième fois que ce dossier écrit la même phrase — « une mesure CPU vs CPU est d'abord une mesure
de ce que le corpus laisse jouer » —, et la première fois qu'elle se lit comme une **preuve de
non-régression** plutôt que comme une limite : une tranche qui ajoute une instruction ne doit rien
déplacer là où l'instruction n'est jamais exécutée.

**Une SECONDE paire a donc été mesurée, sur son propre axe**, et c'est elle qui montre ce que la
tranche fait. `Lee Sin Champion Deck` porte 3 `Discipline` (« *Give a unit +2 [M] this turn. Draw
1.* ») ; l'adversaire est le même `Garen Proving Grounds`, pour ne faire varier qu'une chose :

| `Lee Sin Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| avant (tranche 1) | 17 / 30 / **21,3** / 3,2 | **17 / 13** | 199 | 810 | **0** | 75 | 0 |
| après (tranche 2) | 17 / 29 / **21,5** / 3,3 | **18 / 12** | 247 | 917 | **23** | 120 | **40** |

**Quarante résolutions de `modifier` sur trente parties**, et l'écart est petit partout ailleurs :
**deux graines sur trente** changent de longueur (1 : 30 → 28, 2 : 20 → 29), les vingt-huit autres
sont identiques, et **une seule partie change de gagnant**. C'est ce qu'on attend d'un `+2 [M] this
turn` posé par une politique qui ne juge rien : il ne change une issue que lorsqu'il tombe sur une
unité qui va se battre, ce qui est rare quand personne ne le vise pour ça.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux trois mesures précédentes : rien ici ne
juge `first_legal_target`, qui prend la tête d'une liste et **vise volontiers une unité amie** —
ici, c'est même le seul cas où le `+2` sert. Les 40 résolutions disent qu'il s'en produit, jamais
qu'elles soient bonnes. Comparer deux politiques demandera un `CardScorer`, et cette tranche est ce
qui rend la comparaison possible : c'est la première fois qu'un choix de cible **change une
caractéristique** plutôt que de retirer un objet.

<a id="duree-cpu-23-3"></a>
#### Ce que le compteur de Buff y a changé — remesuré le 2026-08-25 (task-23, tranche 3)

**RIEN, sur les DEUX paires, et le second zéro est celui qui coûte le plus cher à obtenir.**

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| tranche 3 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

| `Lee Sin Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 29 / **21,5** / 3,3 | 18 / 12 | 247 | 917 | 23 | 120 | 40 |
| tranche 3 | 17 / 29 / **21,5** / 3,3 | 18 / 12 | 247 | 917 | 23 | 120 | 40 |

Les deux suites de demi-tours sont identiques **graine par graine**, et la première l'était déjà
attendue : aucun des deux decks de référence ne porte l'une des dix cartes que la tranche déplace.

**La seconde paire, elle, en porte une — et c'est là que la mesure apprend quelque chose.**
`Lee Sin Champion Deck` est le seul deck du corpus (sur 36) à contenir `Mistfall` (ogn-152-298), la
carte que l'émetteur `unit_buffed` fait **retourner au refus** ; il porte aussi 5 exemplaires des
huit cartes à instruction `buff`. Il a donc été mesuré exprès, et le zéro se lit précisément :

- **`Mistfall` atteint une main dans 13 des 30 parties**, et n'apparaît **dans aucune décision** —
  ni comme action retenue, ni parmi les `alternatives` (deux requêtes sur `session_decisions`, 0 et
  0). Elle n'était donc **pas offerte avant non plus**, ce que l'identité des deux suites confirme
  par l'autre bout : une carte jouée puis retirée aurait déplacé au moins une graine ;
- **les huit cartes à `buff` ne sont pas offertes** puisqu'aucune ne compile (`#buff-sans-carte`),
  donc elles ne pouvaient rien déplacer.

**Ce que ça dit, et c'est la cinquième fois que ce dossier l'écrit** : une mesure CPU vs CPU est
d'abord une mesure de ce que le corpus laisse jouer. Ici elle vaut comme **preuve de
non-régression** — un handler et un émetteur de plus n'ont bougé aucune partie — et elle ne peut
rien dire de plus tant qu'une carte n'atteint pas le handler.

<a id="duree-cpu-23-4"></a>
#### Ce que la couche Ability y a changé — remesuré le 2026-08-25 (task-23, tranche 4)

**La paire de référence ne bouge pas d'un chiffre**, pour la raison qui vaut depuis la tranche 2 :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte `Cleave`, la seule carte que la tranche
ouvre.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 3 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 |
| tranche 4 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 |

**La seconde paire est CHOISIE POUR LA CARTE**, et c'est la troisième fois que ce dossier le fait :
`Zed Look At The Moves` est l'un des **deux** decks du corpus (sur 36) à porter `Cleave` — deux
exemplaires —, l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose.

| `Zed Look At The Moves` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `grant_keyword` |
|---|---|---|---|---|---|---|---|
| avant (tranche 3) | 17 / 39 / **20,9** / 5,7 | **0 / 30** | 188 | 605 | 24 | 14 | 0 |
| après (tranche 4) | 17 / 39 / **20,9** / 5,7 | **0 / 30** | **205** | **622** | **34** | **31** | **17** |

**Dix-sept résolutions de `modifier:grant_keyword:assault:this_turn` sur trente parties**, et
**aucune graine ne change de longueur ni de gagnant** — la suite des demi-tours est identique.
C'est un résultat et non une absence de résultat : `Cleave` est jouée dix-sept fois, dont dix avec
un vrai choix de cible (les sept autres n'avaient qu'une candidate, 355.10.d.2), et le `[Assault 3]`
qu'elle accorde ne change une issue que s'il tombe sur une unité qui va **se battre**.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux quatre mesures précédentes :
`first_legal_target` prend la tête d'une liste et vise volontiers une unité amie **au repos**, donc
un bonus d'attaquant y est presque toujours perdu. Les dix-sept résolutions disent qu'il s'en
produit, jamais qu'elles soient bonnes — et c'est précisément le genre de coup qu'un `CardScorer`
saurait placer, ce que cette tranche rend mesurable pour la suivante.

**Le 0/30 des deux relevés est antérieur à la tranche** et n'est pas son résultat : `Zed Look At The
Moves` perd ses trente parties avant comme après, ce qui est ce qui rend la comparaison lisible —
une paire déséquilibrée mesure ce qu'on y ajoute sans que le déséquilibre bouge.

<a id="duree-cpu-24"></a>
#### Ce que le Smart Pass du Showdown y a changé — remesuré le 2026-08-25 (task-24)

**RIEN, et ce zéro-là ne se lit pas comme les précédents.** Les quatre remesures de la task-23
disaient « aucun des deux decks ne porte la carte que la tranche ouvre » ; celle-ci dit quelque
chose de plus fort et de structurel : **une mesure CPU vs CPU n'a aucun siège humain**, donc elle ne
peut par construction rien voir de ce que cette tranche écrit.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-23 tranche 4 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| task-24 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

La suite des demi-tours est identique **graine par graine** (`17,52,30,26,43,20,22,37,24,19,19,19,
29,36,42,41,23,20,40,30,37,17,23,34,44,32,36,21,22,20`), et les trois effets résolus aussi
(`draw` 127, `deal_damage` 77, `kill` 50). C'est donc une **preuve de non-régression** et rien
d'autre : `RiftboundSeatOffer::smartPasses()` ne regarde pas le contrôleur du siège
(`#hors-smart-pass`), mais son appelant le fait — un siège CPU garde son `passFocus()` et sa ligne de
journal, et c'est exactement ce qu'on veut voir ne pas bouger.

**Ce qu'aucune paire ne pourra jamais mesurer ici** : le clic retiré. Il se compte en parties
**humaines**, et le seul chiffre disponible est celui que la task-24 cite du corpus — 60 Combats sur
30 parties, deux passes chacun, plus les Showdowns sans Step. La mesure de ce que ça vaut demande un
joueur, pas une graine.

<a id="duree-cpu-25"></a>
#### Ce que `became_mighty` y a changé — remesuré le 2026-08-25 (task-25)

**La paire de référence ne bouge pas d'un chiffre**, pour la raison qui vaut depuis la tranche 2 de
la task-23 : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des deux cartes que
la tranche déplace.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-24 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| task-25 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

Suite identique **graine par graine**, et les trois effets résolus aussi (`draw` 127,
`deal_damage` 77, `kill` 50).

**La seconde paire est CHOISIE POUR LA CARTE**, et c'est la quatrième fois que ce dossier le fait :
`Fiora Champion Deck` porte les **deux** écoutantes de la 709 — `Fiora, Worthy` au main deck et
`Fiora, Grand Duelist` en Legend —, l'adversaire reste `Garen Proving Grounds` pour ne faire varier
qu'une chose.

| `Fiora Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `modifier` |
|---|---|---|---|---|---|---|---|
| avant (task-24) | 17 / 43 / **22,9** / 6,0 | **4 / 26** | 176 | 711 | 18 | 37 | 20 |
| après (task-25) | 17 / 43 / **23,1** / 6,1 | **3 / 27** | **168** | **691** | 19 | 38 | 21 |

**Huit cartes jouées de moins, et c'est exactement ce que la tranche RETIRE** : `Fiora, Worthy`
cesse d'être offerte, donc les huit fois où la politique la posait sur trente parties n'ont plus
lieu. **Une seule graine change de longueur** (la 8 : 23 → 28) et **une seule partie change de
gagnant**, ce qui est ce qu'on attend d'une unité à 3 Energy qu'un siège ne pose plus.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux cinq mesures précédentes : rien ici ne juge
`first_play_then_first_move`. Le déplacement mesuré est celui du **nombre de cartes jouables**, et
il va dans le sens du **retrait** — ce qui est la seule direction qu'un émetteur puisse donner
(`#grain-action`).

**Et ce qu'aucune de ces deux paires ne peut voir** : le déclenchement lui-même. Les quatre
capacités qui écoutent `became_mighty` sont refusées à la compilation, donc l'événement part et
**personne ne l'entend** — c'est un émetteur écrit et sans auditeur, comme le handler `discard` l'a
été entre la 7b et la tranche 1. Ce qui le rendrait audible est nommé : la grammaire du sujet
d'abord (`#pas-cost-gated`), un handler de `cost_gated` ensuite.

<a id="duree-cpu-26"></a>
#### Ce que `spend_buff` y a changé — remesuré le 2026-08-25 (task-26)

**RIEN, et il n'y a qu'UNE paire cette fois** — c'est ce qui distingue cette remesure des cinq
précédentes, et c'est mesuré plutôt que choisi.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-25 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |
| task-26 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 |

Suite identique **graine par graine** (`17,52,30,26,43,20,22,37,24,19,19,19,29,36,42,41,23,20,40,
30,37,17,23,34,44,32,36,21,22,20`), 12 013 pas, et les trois effets résolus aussi (`draw` 127,
`deal_damage` 77, `kill` 50).

**Aucune SECONDE paire n'est mesurable, et c'est un fait du corpus** : les quatre remesures de la
task-23 et celle de la task-25 en choisissaient une « *pour la carte* » — le deck qui porte
`Discipline`, celui qui porte `Cleave`, celui qui porte les deux `Fiora`. Ici la carte serait
`Fae Dragon` (sfd-101-221), la seule écoutante de `buff_spent`, et **aucun des 36 decks du corpus ne
la porte** (grep sur `Resources/Decks/*.txt`, zéro résultat). Il n'y a donc pas de paire à choisir,
et le dire est la mesure.

**Ce zéro se lit comme celui de la tranche 3 de la task-23 et non comme celui de la task-24** : il
n'est pas structurel (une mesure CPU vs CPU verrait très bien un compteur dépensé, c'est un fait de
plateau et non un clic humain), il est une **preuve de non-régression** — une Game Action de plus
n'a bougé aucune partie parce que rien ne l'appelle encore. Le premier chiffre qui bougera est celui
de la task-29, quand le coût de la 357.2 fera dépenser des compteurs pour de bon.

<a id="duree-cpu-28-1"></a>
#### Ce que Ganking y a changé — et surtout ce que le CORRECTIF de la 415.3.a y a changé (task-28, tranche 1, 2026-08-25)

**C'est la première remesure de ce dossier dont le mouvement ne vienne PAS de la tranche annoncée**,
et l'attribution est propre par construction plutôt que par un calcul : **aucun des deux decks de la
paire de référence ne porte de carte à Ganking** (mesuré, `Resources/Decks/*.txt` croisé aux
artefacts), donc tout écart y est imputable au seul correctif de `ReadyAll` `#les-unites-manquaient`.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out | pas |
|---|---|---|---|---|---|---|---|---|
| task-27 | 17 / 52 / **29,2** / 9,6 | 17 / 13 | 399 | 1 918 | 33 | 254 | 0 | 12 013 |
| task-28 tranche 1 | 17 / 50 / **32,1** / 9,5 | **20 / 10** | **427** | **2 047** | **26** | **276** | 0 | **13 630** |

`draw` 127 → **138**, `deal_damage` 77 → **84**, `kill` 50 → **54**. La suite par graine change sur
la plupart des trente :

`17,52,30,26,43,20,22,37,24,19,19,19,29,36,42,41,23,20,40,30,37,17,23,34,44,32,36,21,22,20`
→ `22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,30,39,17,23,34,44,32,36,41,24,22`

**Les parties RALLONGENT (29,2 → 32,1), et c'est le sens qu'on attend d'une unité qui peut à nouveau
partir.** Jusqu'au 2026-08-25, une unité qui atteignait un Battlefield y restait épuisée pour
toujours (415.3.a n'était appliquée qu'aux zones du joueur, pas à sa garnison) : un Conquer était
donc **définitif par accident**, la garnison ne pouvant plus bouger d'un pouce. Elle se redresse
maintenant à chaque Awakening, donc elle peut rentrer, repartir, contester ailleurs — et un
Battlefield change de mains plus souvent, ce qui repousse la 472.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux six mesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est un **coup rendu légal**, jamais une stratégie —
et le 20-10 qui remplace le 17-13 est ce qu'une politique arbitraire fait d'une liberté de plus.

<a id="duree-cpu-28-2"></a>
#### Ce que Ganking fait, sur une paire CHOISIE pour la carte

`Vi Champion Deck` porte **2 `Vault Breaker`** (unl-010-219, « *Give a unit [Assault 2] and
[Ganking] this turn* »), la seule carte que la tranche fasse entrer dans la colonne des jouables ;
l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose.

| `Vi Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | dont `grant_keyword:ganking` |
|---|---|---|---|---|---|---|---|
| avant (task-27) | 17 / 39 / **20,9** / 5,7 | 0 / 30 | 97 | 395 | **0** | **0** | 0 |
| après (tranche 1) | 17 / 39 / **20,9** / 5,7 | 0 / 30 | **124** | **449** | **20** | **27** | **27** |

**Vingt-sept résolutions, et la suite des demi-tours est IDENTIQUE graine par graine** — mêmes
longueurs, mêmes gagnants. C'est un résultat et non une absence : `Vault Breaker` est jouée
vingt-sept fois, accorde `[Ganking]` vingt-sept fois, et **ne change aucune issue**.

**Le zéro se lit précisément** : la politique `first_legal_target` vise la tête d'une liste, donc
souvent une unité **à la Base** — où Ganking n'ajoute rien (la 144.4.a offre déjà tous les
Battlefields, `StandardMove` `#ganking`). Une permission de Move ne vaut que pour une unité qui est
déjà **au** Battlefield et qui a une raison d'en changer, ce qu'aucune politique de ce moteur ne
sait viser. C'est exactement le genre de coup qu'un `CardScorer` saurait placer.

**Cette paire montre aussi que le correctif de la 415.3.a n'y déplace rien** : l'« avant » est pris
sur `main`, donc sans Ganking **et** sans le correctif, et la suite par graine est déjà celle
d'après. Les deux paires se complètent — l'une isole le correctif, l'autre isole Ganking.

**Une note de forme : les DEUX pas de `Vault Breaker` se comptent** (`grant_keyword:assault` 27,
`grant_keyword:ganking` 27). C'est la première carte du corpus dont une seule résolution pose des
effets de **deux familles** de mots-clefs (⚖️ n°1, option B), et c'est ce qui la rend intéressante
au-delà de son compte : le résolveur de Might voit le premier et jamais le second, sur la même
unité, dans la même liste, au même instant.

<a id="duree-cpu-28-2b"></a>
#### Ce qu'Ambush y a changé — remesuré le 2026-08-25 (task-28, tranche 2)

**La paire de référence ne bouge pas d'un chiffre**, et la raison est celle qui vaut depuis la
tranche 2 de la task-23 : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte de carte à
`[Ambush]`.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |

Suite identique **graine par graine**, et les trois effets résolus aussi (`draw` 138,
`deal_damage` 84, `kill` 54).

**La SECONDE paire est la MÊME qu'à la tranche 1**, et c'est ce qui rend l'attribution propre :
`Vi Champion Deck` porte les 2 `Vault Breaker` de Ganking **et** 3 `Inferna` d'Ambush, donc le
delta d'une tranche à l'autre est celui d'Ambush seul.

| `Vi Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 1 | 17 / 39 / **20,9** / 5,7 | **0 / 30** | 124 | 449 | 20 | 27 |
| tranche 2 | 17 / 34 / **19,2** / 3,3 | **5 / 25** | **153** | **477** | 24 | 26 |

**C'est le mouvement le plus net d'un mot-clef de permission depuis Assault et Shield** : `Vi
Champion Deck` gagne **cinq** parties là où il en perdait trente, et joue vingt-neuf cartes de plus.
La cause tient en une carte — `Inferna` coûte **2 Energy** et n'était refusée que par son
`[Ambush]` —, donc un deck qui n'avait presque rien à poser au premier tour en a désormais trois
exemplaires.

**Ce que ça ne dit PAS**, et c'est la même phrase qu'aux sept mesures précédentes : rien ici ne juge
`first_play_then_first_move`, et surtout rien ne mesure la **permission**. Ce qui bouge est le
**nombre de cartes jouables** ; la Location d'Ambush, elle, n'est presque jamais prise — la politique
joue la première offerte et la Base est première (`RiftboundPlayableCard` `#locations`). Un
`CardScorer` est ce qui rendrait la permission mesurable.

<a id="ambush-a-la-base"></a>
**⚠️ ET C'EST CETTE MESURE QUI A TROUVÉ UN DÉFAUT QU'AUCUN TEST NE POUVAIT VOIR.** La première
partie s'est arrêtée sur « *Rule 822.3: seat 0 no longer controls Units at "base"* » : le contrôle
de la 822.3 s'appliquait à **toute** unité Ambush, y compris posée à sa Base — or la 822.3 ne parle
que d'une Location « *valid by **Ambush's reasoning*** », et la Base l'est par la 355.2.a,
inconditionnellement. Les trois tests écrits pour la 822.1.b posent tous à un Battlefield, puisque
c'est là que la permission se distingue ; **aucun ne pouvait donc voir le cas le plus fréquent**.
Corrigé dans la même tranche, avec son test (`PlayCardTest`
`test_ambush_does_not_second_guess_a_play_to_the_base`).

<a id="duree-cpu-29-1"></a>
#### Ce que les capacités activées y ont changé — remesuré le 2026-08-25 (task-29, tranche 1)

**RIEN, et il n'y a qu'UNE paire** — le même cas que `spend_buff` (`#duree-cpu-26`), pour une raison
un cran plus forte.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-28 tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 0 |
| task-29 tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 0 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), 13 630 pas, et les trois effets résolus aussi (`draw` 138,
`deal_damage` 84, `kill` 54).

**Aucune SECONDE paire n'est mesurable, et ce n'est pas faute d'avoir cherché** : les quatre
remesures de la task-23 et celles des task-25 et task-28 en choisissaient une « *pour la carte* ».
Ici il n'y a **aucune carte** — la tranche n'en ouvre pas une seule (`#tranche-1-sans-carte`), donc
il n'existe pas de deck à choisir. `spend_buff` était le cas voisin (une carte, dans aucun des 36
decks) ; celui-ci est plus net encore, et le dire **est** la mesure.

**Ce zéro se lit comme une preuve de non-régression** et non comme une limite : un Process of Play de
plus, un schéma de plus et quatre services de plus n'ont bougé aucune partie. Le premier chiffre qui
bougera est celui de la tranche 2, quand `exhaust:self` ouvrira sept cartes.

<a id="duree-cpu-29-2"></a>
#### Ce que les coûts non standard y ont changé — remesuré le 2026-08-25 (task-29, tranche 2)

**RIEN, sur les DEUX paires — et ce zéro a DEUX causes indépendantes**, ce qui le distingue de tous
les précédents de ce dossier.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 |

**La seconde paire est CHOISIE POUR LES CARTES** — `Ornn Poro Attack Force` porte **3 `Poro Snax` +
2 `Heart of Dark Ice`** —, et son « avant » est pris sur le commit de la tranche 1, `src/` remisé :

| `Ornn Poro Attack Force` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps |
|---|---|---|---|---|
| avant | 17 / 34 / **20,0** / 3,7 | 4 / 26 | 129 | 440 |
| après | 17 / 34 / **20,0** / 3,7 | 4 / 26 | 129 | 440 |

Suites identiques **graine par graine** des deux côtés.

**Les deux causes, et chacune suffirait :**

1. **un siège CPU n'active jamais** — `FirstPlayThenFirstMovePolicy` `#never-activates`, l'aveu de
   la tranche 1. Aucune offre d'activation ne peut donc être prise, quelle qu'elle soit ;
2. **et même s'il le faisait**, les huit entrantes ne sont pas jouables depuis une main
   (`#activees-couts-remesure`), donc elles n'arrivent sur le Board que si le montage les y met.

**Une mesure CPU vs CPU ne pourra rien dire de cette task avant un `CardScorer`**, et c'est une
limite à nommer plutôt qu'un défaut à corriger : la 378 dit « *when and whether* », donc décider
d'activer EST le jugement que ce moteur ne sait pas porter. C'est la même phrase que les six
remesures précédentes — « une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse
jouer » — poussée jusqu'à son cas limite : ici ce n'est plus le corpus qui borne, c'est la politique.

<a id="duree-cpu-29-3"></a>
#### Ce que les deux fenêtres y ont changé — remesuré le 2026-08-25 (task-29, tranche 3)

**RIEN, et il n'y a qu'UNE paire** — le cas de la tranche 1 poussé d'un cran de plus.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), et les trois effets résolus aussi (`draw` 138,
`deal_damage` 84, `kill` 54).

**Aucune seconde paire n'est mesurable, et la raison a changé depuis la tranche 2** : il n'y a pas
de deck à choisir parce qu'il n'y a **aucune carte** à choisir — les 56 porteuses d'une permission
sont toutes refusées (`#activees-fenetres`). Le dire **est** la mesure, comme pour `spend_buff`
(`#duree-cpu-26`).

**Ce zéro est le plus surdéterminé du dossier** : un siège CPU n'active jamais
(`#never-activates`), les huit entrantes de la tranche 2 ne sont pas jouables depuis une main, et
aucune capacité du corpus ne porte une permission exécutable. **Chacune des trois suffirait.**

<a id="duree-cpu-30"></a>
#### Ce que l'attache y a changé — remesuré le 2026-08-25 (task-30, tranches 1 et 2)

**RIEN, aux deux tranches, et il n'y a qu'UNE paire** — le cas de la task-29 tranche 3, avec une
raison de plus.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-29 tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-30 tranche 1 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-30 tranche 2 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-30 tranche 3 | 17 / 50 / **32,1** / 9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`) et mêmes effets résolus (`draw` 138, `deal_damage` 84,
`kill` 54).

**Aucune seconde paire n'est mesurable, et TROIS causes indépendantes l'empêchent** — chacune
suffirait :

1. **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`), or
   `[Equip]` est une capacité **activée** (818.1) : rien ne peut donc l'emprunter ;
2. **un Gear n'est pas classé jouable** depuis une main (351.1, `RiftboundPlayableCards::kindOf()`),
   donc les 25 entrantes n'arrivent sur le Board que si un montage les y pose ;
3. **la tranche 1 ne pose rien du tout** — elle apprend au résolveur à lire un état qu'aucun geste
   ne produisait encore ; et la tranche 3 **retire** une offre (`[Equip]` sur 29 Equipment) qu'aucun
   siège CPU n'aurait prise de toute façon.

C'est la même phrase qu'aux huit remesures précédentes — « une mesure CPU vs CPU est d'abord une
mesure de ce que le corpus laisse jouer » — arrivée à son cas limite pour la seconde fois : ici ce
n'est ni le corpus ni la politique seuls, c'est **les deux plus la classification des Gear**. Le
premier chiffre qui bougera demandera un `CardScorer` **et** un Gear jouable.

<a id="duree-cpu-31"></a>
#### La PREMIÈRE comparaison de deux politiques — mesurée le 2026-08-25 (task-31)

**Huit remesures de suite ont fini sur la même phrase** — « *rien ici ne juge la politique ;
comparer deux politiques demandera un `CardScorer`* » (`#duree-cpu-16`, `#duree-cpu-23-2`,
`#duree-cpu-23-4`…). Elle cesse d'être vraie ici : `riftbound:game:measure` porte
`--behaviour1/--behaviour2`, donc un relevé oppose enfin **deux profils sur les mêmes graines**.

**L'instrument est vérifié d'abord** : `deck_plan / deck_plan` reproduit la task-30 au chiffre près
(17/50/32,1/σ9,5, 20-10, 427 cartes, 2 047 taps, 26 cibles, 276 résolutions, 13 630 pas, suite
graine par graine identique). Deux relevés d'un même outil, donc, et non deux outils.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | cibles | résolutions |
|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 50 / **32,1** / σ9,5 | **20 / 10** | 427 | 26 | 276 |
| **`best_score:uniform`** / `deck_plan` | 17 / 52 / **27,7** / σ9,4 | **13 / 17** | **290** | 14 | 126 |
| `deck_plan` / **`best_score:uniform`** | 17 / 55 / **32,2** / σ9,6 | **18 / 12** | 425 | — | 272 |

**LE SIÈGE QUI NOTE PERD SEPT PARTIES**, et le résultat est publié tel quel : le dossier prévoyait
« *le résultat peut être **pas mieux*** ». ⚖️ n°1 (option A) est donc confirmé **par le chiffre** et
non par prudence — `deck_plan` garde `first_play_then_first_move`, `first_legal_target` et
`first_card_in_hand`.

Deux autres paires, choisies pour les cartes que les remesures précédentes nommaient :

| Paire | `deck_plan` | `best_score:uniform` au siège 0 |
|---|---|---|
| `Lee Sin Champion Deck` / `Garen` (le `+2 [M]` de `Discipline`) | 21,8 / **21-9** / 246 cartes | 22,1 / **15-15** / 242 cartes |
| `Zed Look At The Moves` / `Garen` (le `[Assault 3]` de `Cleave`) | 20,9 / **0-30** / 205 cartes / 34 cibles / 17 `grant_keyword` | 22,6 / **0-30** / **223** cartes / **42** cibles / **22** |

<a id="pourquoi-le-score-fait-pire"></a>
**POURQUOI, et c'est la trouvaille de la task.** La colonne « cartes jouées » le dit : **427 → 290**.
`FirstPlayThenFirstMovePolicy` déclare `ORDER = [Play, Move]` — jouer avant bouger — avec un motif de
règle (« *un Move suppose une unité posée, et rien d'autre que la 353 ne l'y met* », 141.1.a.1,
359.2.c). `best_score` **n'a aucun ordre de genre** : un `move:` et un `play:` concourent au même
score, et sous des poids uniformes une unité **déjà sur le plateau** l'emporte presque toujours —
elle porte `might` **et** `energy_cost` comme la carte en main, **plus** `contested_battlefield`
quand elle marche vers un lieu disputé. Le siège qui note **bouge au lieu de poser**, donc il
développe moins.

**Ce n'est pas un défaut du scoreur, c'est ce que `uniform` EST** : six lectures au même rang faute
d'une mesure qui dise laquelle compte, et « ne préférer aucune » n'est pas « bien jouer ». Ce que la
mesure établit est plus intéressant que le score lui-même — **l'ordre de genre codé en dur de la
politique d'aveu portait une connaissance du jeu que le vecteur uniforme n'a pas**, et aucune lecture
de code ne l'aurait montré.

<a id="pas-un-effet-de-siege"></a>
**Et ce n'est PAS un effet de siège**, ce que la troisième ligne contrôle : le même profil **sur le
siège 1** fait passer ce siège de 10 à 12 victoires — il **gagne** deux parties. L'écart n'est donc
pas « noter est mauvais » mais « noter coûte à qui a des cartes qui comptent » : `Lux Proving
Grounds` porte le retrait (`deal_damage`, `kill`), donc en poser moins se paie cher ; `Garen` en a
peu, donc réordonner lui coûte peu et le poids de `contested_battlefield` lui rapporte.

**Ce que ça ne dit PAS**, et c'est la phrase des huit remesures retournée pour la première fois :
rien ici ne juge le **scoreur**, ni les six lectures, ni le principe. Ce qui est mesuré est **un
vecteur de poids qui n'en est pas un** — celui qui refuse de choisir. Comparer deux profils réglés
demandera des poids `measured`, donc l'optimiseur génétique de la phase 5 ; ce que la task-31 livre
est **l'axe sur lequel il les comparera**, et il vient de produire son premier chiffre.

<a id="duree-cpu-37"></a>
#### Ce que l'émetteur `move_completed` y a changé — remesuré le 2026-08-25 (task-37)

**La paire de référence ne bouge pas d'un chiffre**, pour la raison qui vaut depuis la tranche 2 de
la task-23 : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des huit cartes que
la tranche déplace.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-32 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-37 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`) et mêmes effets résolus (`draw` 138, `deal_damage` 84,
`kill` 54).

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est la cinquième fois que ce dossier le fait :
`Zed Champion Deck` porte **2 `Traveling Merchant`**, l'adversaire reste `Garen Proving Grounds` pour
ne faire varier qu'une chose. Le « avant » est pris sur le même commit, `src/` remisé.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas |
|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | **0 / 30** | **157** | **515** | 6 914 |
| après | 17 / 39 / **20,9** / σ5,7 | **0 / 30** | **97** | **395** | 6 734 |

**Soixante cartes jouées de moins, et AUCUNE issue ne bouge** — la suite des demi-tours est identique
graine par graine, les trente parties se finissent au même tour avec le même gagnant. C'est
exactement ce qu'on attend d'une carte qui **sort** de la liste jouable : le marchand n'est plus posé
(il est refusé, `#move-completed-remesure`), donc soixante poses et cent vingt taps disparaissent —
et rien d'autre.

**C'est la seconde fois qu'une remesure de ce dossier montre un RETRAIT**, après `became_mighty`
(`#duree-cpu-25`, huit cartes de moins). La direction est la seule qu'un émetteur puisse donner
(`#grain-action`), et l'écart est ici plus gros parce que le marchand coûte 2 Energy — donc il était
posé souvent.

**Ce que ça ne dit PAS**, et c'est la phrase des dix remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est le **nombre de cartes jouables**, jamais une
stratégie. Et rien ici ne peut voir ce que la tranche **ouvre** — un Move qui crie — puisque aucune
carte du corpus n'écoute ce cri (`#move-completed-sans-auditeur`).

<a id="duree-cpu-39"></a>
#### Ce que le coût de base y a changé — remesuré le 2026-08-26 (task-39)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des quatre cartes que la tranche
ouvre.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-37 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-39 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine**, mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill`
54), 0 Burn Out.

**La seconde paire est celle de la task-37, reprise pour la lire à l'envers** : `Zed Champion Deck`
(2 × `Traveling Merchant`) contre le même `Garen`, avant et après sur le même commit
(`git stash` sur `src/`).

| | demi-tours | victoires | cartes | taps | pas | choix 422.1.a | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | **97** | 395 | 6 734 | **0** | **0** |
| après | 17 / 39 / **22,3** / σ6,8 | 0 / 30 | **128** | 483 | 7 661 | **40** | **40** (`draw` 40) |

**LE COMPTE DE CARTES REMONTE, et c'est la première fois de ce dossier.** La task-37 avait mesuré
157 → 97 en **retirant** sa jouabilité au marchand (`#duree-cpu-37`), et écrivait que c'était « le
contraire de ce qui était demandé » ; il repasse à 128. Il ne revient pas à 157, et ce n'est pas un
manque : le marchand **bouge** désormais et sa capacité **part**, donc les parties divergent au lieu
de rejouer les mêmes — six graines sur trente changent de longueur, vingt-quatre sont identiques.

**Les 40 réponses `choice` sont la mesure qui compte** : c'est un siège **CPU** qui paie le coût de
base, par `first_card_in_hand`, et les 40 `draw` disent que le `then` a résolu derrière. Le cycle
complet de la 383.3.b tourne donc quarante fois sans qu'aucun humain n'intervienne.

**Ce que ça ne dit PAS**, et c'est la phrase des onze remesures précédentes : rien ici ne juge
`first_card_in_hand`, qui jette la tête de la main. Les 40 réponses disent qu'il s'en produit,
jamais qu'elles soient bonnes — et **aucune graine ne change de gagnant** (0-30 avant comme après,
un déséquilibre antérieur à la tranche, ce qui rend justement la comparaison lisible).

<a id="duree-cpu-38"></a>
#### Ce que les Gear y ont changé — remesuré le 2026-08-26 (task-38)

**La paire de référence ne bouge pas d'un chiffre**, et la raison est la plus nette de toutes celles
que ce dossier ait écrites : **ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte un seul
Gear** — mesuré sur les deux listes, zéro sur 15 entrées de main deck chacune.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-39 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-38 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out.

**La SECONDE paire est CHOISIE POUR LES CARTES**, et c'est la sixième fois que ce dossier le fait :
`Fiora Champion Deck` porte **dix Gear** — 3 `B.F. Sword`, 3 `Doran's Blade`, 3 `Warmog's Armor`,
1 `Sacred Shears` —, l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose.
Le « avant » est pris sur le même commit, `src/` remisé.

| `Fiora Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | **cartes** | taps | pas | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 43 / **22,9** / σ6,7 | 2 / 28 | **162** | 664 | 7 894 | 19 | 35 |
| après | 17 / 43 / **23,7** / σ7,1 | **2 / 28** | **298** | 989 | 8 608 | 19 | 37 |

**CENT TRENTE-SIX CARTES JOUÉES DE PLUS, et c'est le plus gros écart de cartes jamais mesuré ici** —
plus gros que les 60 du marchand (`#duree-cpu-37`) et que les 29 d'Ambush. Ce sont les Gear, et rien
d'autre : dix exemplaires par liste, à 1, 2 et 4 Energy, qu'un siège CPU n'avait jamais pu poser.

**Et pourtant DEUX graines sur trente seulement changent de longueur** (la 6 : 18 → 38, la 26 :
17 → 23), les vingt-huit autres sont identiques, et **aucune ne change de gagnant** (2-28 avant comme
après). C'est ce qu'on attend de cartes que rien n'attache : un Gear posé à la Base ne conteste
aucun Battlefield (190.3.a.1), ne se bat pas, et ne fait rien tant que son `[Equip]` n'est pas
activé — or **un siège CPU n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`).
Les 136 poses sont donc 136 cartes qui sortent d'une main et n'y font plus rien.

**C'est la première remesure de ce dossier où « beaucoup de cartes jouées » et « rien ne bouge » se
lisent ensemble**, et c'est exactement ce qu'une classification doit faire : elle ouvre une porte,
elle ne décide de rien derrière. Le jour où un `CardScorer` fera activer un `[Equip]`, ce sont ces
136 poses qui deviendront 136 `mightBonus` — et cette ligne-là sera à relire.

**Ce que ça ne dit PAS**, et c'est la phrase des douze remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est le **nombre de cartes jouables**, jamais une
stratégie.

<a id="duree-cpu-33"></a>
#### Ce que l'offre des annulations y a changé — remesuré le 2026-08-26 (task-33)

**RIEN de ce que ce tableau compte, et c'est la seule issue acceptable** : une tranche qui retire
d'une offre un geste qu'aucune politique ne prenait ne doit déplacer aucune partie. Un écart aurait
été un défaut.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-38 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-33 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out.

**CE QUI BOUGE N'EST DANS AUCUNE COLONNE DE CE TABLEAU, et c'est le chiffre de la tranche** — les
`alternatives` du journal, mesurées sur les deux mêmes bases jetables, à un `git stash` près :

| `session_decisions`, `kind = discretionary` | avant | après |
|---|---|---|
| décisions de Main Phase | 3 894 | **3 894** |
| `alternatives` portant `add:ready:` | 10 489 | **7 497** |
| `alternatives` portant `add:takeback:` | 264 | **84** |
| `alternatives`, toutes formes | 83 916 | **80 744** |

**L'arithmétique se referme** : 2 992 + 180 = 3 172, exactement ce que le total perd. Ce sont
3 172 gestes que le journal consignait comme « déclinés » et que le moteur aurait refusés — la
mesure de ce que l'offre mentait, que le ⚖️ n°1 (option A) laisse **dans les parties passées**
plutôt que de réécrire un snapshot.

**Les `add:ready:` qui RESTENT sont légitimes, et leur nombre le dit** : 7 497 sur 10 489, c'est-à-
dire 71 %. Une politique tape ses runes **avant** de poser sa carte
(`RiftboundDiscretionaryAction` `#tape-puis-pose`), donc entre deux taps l'Energy est au pool et
l'annulation est réellement ouverte. La garde ne retire que ce qui suit la **dépense**.

**Aucune SECONDE paire n'est mesurable**, et la raison est celle de `#duree-cpu-24` : un siège CPU
ne prend jamais une annulation — `MainPhaseActionKind::Undo` est hors des candidates d'un score
(task-31) et `first_play_then_first_move` ne prend aucune action `[Add]`. Ce que la tranche retire
se compte en **clics humains** et en lignes de journal, pas en graines.

<a id="duree-cpu-35"></a>
#### Ce que le `conditional` y a changé — remesuré le 2026-08-26 (task-35)

**RIEN, sur les DEUX paires — et le second zéro a une cause qu'aucune remesure de ce dossier
n'avait encore rencontrée.**

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-33 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-35 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine**, mêmes effets résolus (`draw` 138, `deal_damage` 84,
`kill` 54), 0 Burn Out. Ni l'un ni l'autre ne porte `En Garde` — preuve de non-régression. **La
tranche 2 rend les mêmes chiffres à l'identique**, et pour une raison plus forte : elle n'ouvre
aucune carte du tout (`#conditional-tranche-2`).

**DEUX decks du corpus la portent, et AUCUN des deux ne fait une seconde paire.** C'est la première
fois que ce dossier doit l'écrire, et les deux motifs sont différents :

- **`Yi Proving Grounds` (3 exemplaires) NE SE MONTE PAS** — « *has no Champion Legend to place in
  the Legend Zone* ». Sa ligne `Legend:` nomme « Master Yi, Wuju Bladesman », **que le corpus ne
  contient pas** : il connaît `Master Yi, Tempered` et `Master Yi, Unstoppable`. Défaut de liste
  **antérieur** à cette task, constaté ici et non corrigé ;
- **`Azir Emperor Of The Sands Germany Rocklho` (3 exemplaires) se monte et ne la joue JAMAIS.**

| `Azir …` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | 324 | 811 | 17 | 39 (`draw` 39, `modifier` 39) |
| après | 17 / 39 / **20,9** / σ5,7 | 0 / 30 | 324 | 811 | 17 | 39 (`draw` 39, `modifier` 39) |

<a id="une-cible-que-le-deck-ne-produit-pas"></a>
**La cause est STRUCTURELLE et se mesure en une ligne : ce deck n'a aucune unité que le moteur
sache poser.** Ses seules cartes jouables au main deck sont **six Gear** (task-38), les runes, plus
`Discipline` et `En Garde`. Or la 355.8 exige une cible légale pour poser la carte sur la Chain, et
`En Garde` demande une unité **amie** (740.1.a) — elle n'est donc jamais offerte à ce siège. Les 39
`modifier` sont ceux de `Discipline`, qui vise « *a unit* » tout court et peut donc viser l'unité
**adverse**.

C'est la phrase que ce dossier écrit depuis la task-07 — « *une mesure CPU vs CPU est d'abord une
mesure de ce que le corpus laisse jouer* » — dans sa forme la plus stricte, et par un chemin neuf :
ce n'est pas le deck qui manque la carte, c'est la carte qui manque une **cible** que ce deck ne
produit jamais. Les huit remesures précédentes disaient « aucun des deux decks ne porte la carte » ;
celle-ci dit « le deck la porte, et son plateau ne peut pas la satisfaire ».

**Ce que ça ne dit PAS** : rien ici ne juge `first_play_then_first_move`, et rien ne mesure ce que
le prédicat vaut. Ce que la tranche ouvre se lit dans la couverture (`#conditional-remesure`) et
dans les deux scénarios rejouables, pas dans une graine.

<a id="duree-cpu-36"></a>
#### La PREMIÈRE comparaison d'un vecteur MESURÉ à l'aveu — mesurée le 2026-08-26 (task-36)

**La task-31 avait produit le premier chiffre d'un profil qui note, et il perdait** (`#duree-cpu-31`,
13-17 contre 20-10). Celle-ci produit le premier chiffre d'un vecteur **réglé** — `provenance:
measured`, écrit par `riftbound:ai:optimize` — et la question qu'elle pose est celle que la task-31
laissait ouverte : *quel vecteur bat `first_play_then_first_move` ?*

**LE RUN, publié avec ses réglages** — c'est ce qui le rend refaisable, et c'est la condition d'un
`measured` :

| | `lux-v1` | `lux-v2` |
|---|---|---|
| réglages | 12 × 8 × 6, σ 0,35, graine 1 | 12 × 8 × **8**, σ **1,2**, graine 7 |
| parties simulées | 576 | 1 152 |
| temps | **201,5 s** (2,86 partie/s) | **466,7 s** (2,47 partie/s) |
| courbe (taux par génération) | 0 / 0 / 0 / **0,167** / 0 / 0 / 0 / 0 | 0,250 / 0,375 / 0,375 / 0,625 / **0,875** / 0,875 / 0,625 / 0,625 |
| vecteur retenu | **`uniform` inchangé** | `on_board −1,03`, `exhausted −1,94`, … |

<a id="le-pas-etait-trop-court"></a>
**⚠️ LE PREMIER RUN N'A RIEN TROUVÉ, ET LA CAUSE N'ÉTAIT PAS LE NOMBRE DE GÉNÉRATIONS.** Sa courbe
est plate et son « meilleur » est le vecteur de départ. La population part d'`uniform`, c'est-à-dire
de poids à **+1** ; une mutation d'écart-type 0,35 ne franchit zéro qu'à ~3σ, donc **la région où un
poids est NÉGATIF était pratiquement hors d'atteinte** — et c'est la seule qui exprime « poser avant
bouger », la connaissance que `ORDER = [Play, Move]` code en dur.

Ce n'était donc pas un manque de budget mais un **pas trop court**. `--mutation` est exposée pour
ça, et le second run le montre : à σ 1,2 la courbe monte de 0,250 à 0,875, et le vecteur retenu
porte `on_board` **négatif**. C'est la découverte de la tranche, et elle n'était dans aucun cadrage.

**LA CONFRONTATION, sur des graines que l'optimiseur N'A PAS VUES.** Les siennes sont tirées entre
1 et 10⁹ (les huit blocs relevés vont de 35 177 904 à 996 756 948) ; `riftbound:game:measure` joue
les graines **1 à 30**. La virginité est donc vérifiée et non supposée.

| Siège 0 | Lux / Garen | Lee Sin / Garen |
|---|---|---|
| `deck_plan` — **l'aveu** | **20 / 10** | **21 / 9** |
| `best_score:uniform` (6 lectures, task-31) | 13 / 17 | — |
| `best_score:uniform` (7 lectures, tranche 1) | **3 / 27** | — |
| **`best_score:lux-v2`** (mesuré) | **20 / 10** | **21 / 9** |

**LE VECTEUR MESURÉ ÉGALE L'AVEU ET NE LE BAT PAS**, sur les deux paires, et le résultat est publié
tel quel — la task écrivait que « *le résultat peut être « pas mieux », et il se publie* ». **Le
défaut ne change donc pas** : `deck_plan` garde `first_play_then_first_move`, et le ⚖️ n°1 de la
task-31 (« *ce dépôt change un défaut sur un chiffre* ») est respecté par le chiffre lui-même.

**Ce que ça vaut quand même, et c'est considérable** : l'optimiseur a refermé **tout** l'écart que
le score avait creusé — de 3-27 à 20-10, dix-sept victoires. Il a donc **retrouvé par la mesure**
une connaissance qu'un humain avait codée en dur, sans qu'on la lui donne : le vecteur retenu porte
`on_board` négatif, c'est-à-dire « poser avant bouger », qui **est** `ORDER = [Play, Move]` écrit
comme un poids.

**Ce n'est PAS le même chemin pour autant**, et c'est ce que la suite par graine dit :
**14 graines sur 30 changent de longueur** sur Lux/Garen, 16 sont identiques. Le total est le même,
les parties non — et le vecteur joue **plus** que l'aveu (461 cartes contre 427, 31 choix de cible
contre 26, 302 résolutions contre 276) pour le même nombre de victoires.

**LA SECONDE PAIRE MESURE UN TRANSFERT, et c'est la question que `OptimizerRun` porte la paire pour
poser** : `lux-v2` a été réglé contre `Lux / Garen`, donc l'appliquer à `Lee Sin / Garen` demande
s'il a appris quelque chose du jeu ou de cette liste-là. Réponse : **il ne change rien du tout** —
246 cartes, 919 taps, 21 cibles, 98 résolutions, **identiques au chiffre près**, et seules **3
graines sur 30** changent de longueur sans qu'aucune ne change de gagnant. Sur cette paire, le
vecteur et l'aveu prennent les mêmes décisions.

<a id="le-taux-du-run-est-optimiste"></a>
**⚠️ ET LE TAUX DU RUN EST OPTIMISTE — mesuré, et c'est exactement pourquoi les graines vierges
existent.** `lux-v2` rend **0,875** sur ses propres graines et **0,667** (20/30) sur les vierges.
L'écart n'est pas une erreur : une aptitude sur huit parties ne prend que neuf valeurs, la sélection
retient le meilleur de douze individus sur ce petit échantillon, et ce qu'elle retient est en partie
de la chance. C'est la raison pour laquelle la commande écrit sa propre mise en garde à la fin de
chaque run, et pour laquelle un `provenance: measured` ne vaut que confronté.

**Ce que ça ne dit PAS**, et c'est la phrase des treize remesures précédentes, retournée une seconde
fois : rien ici ne juge le **principe** du score, ni les sept lectures, ni l'algorithme. Ce qui est
mesuré est **un** vecteur, réglé contre **une** paire, avec **un** budget de 1 152 parties — et le
budget est nommé comme la limite la plus probable (`OptimizerSettings` `#pourquoi-ces-valeurs` : il
ne balaie pas un espace à sept dimensions, il en descend une pente locale).

<a id="duree-cpu-40-1"></a>
#### Ce que les deux émetteurs de désignation y ont changé — remesuré le 2026-08-26 (task-40, tranche 1)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
les deux cris partent bel et bien — 60 Combats sur 30 parties depuis la task-24 — et **personne ne
les entend**, aucune des 65 écoutantes du corpus ne compilant (`#designations-sans-auditeur`).

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-38 / task-33 / task-35 / task-36 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| task-40 tranche 1 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**La SECONDE paire est CHOISIE POUR LA CARTE QUI ENTRE**, et c'est la septième fois que ce dossier
le fait — sauf que la carte n'est pas celle que la tranche visait. `Jinx Champion Deck Origin` est
le **seul** deck du corpus (sur 36) à porter `Scrapheap` (ogn-182-298), trois exemplaires, et
l'adversaire reste `Garen Proving Grounds` pour ne faire varier qu'une chose. Le « avant » est pris
sur le même commit, `src/` remisé.

| `Jinx Champion Deck Origin` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | **draw** | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 42 / **21,6** / σ6,6 | 9 / 21 | 221 | 787 | 8 777 | **91** | 134 |
| après | 17 / 33 / **20,6** / σ3,5 | **9 / 21** | **263** | **874** | 8 755 | **132** | **176** |

**QUARANTE ET UNE PIOCHES DE PLUS, et aucun changement de gagnant** : `Scrapheap` écoute « *when
this is played, discarded, or killed* » et ses trois événements ont un émetteur, donc elle pioche
pour de bon — c'est la première fois qu'une carte du corpus entre par un `trigger.logic` accepté.
**Sept graines sur trente** changent de longueur, vingt-trois sont identiques, et le 9-21 tient des
deux côtés (un déséquilibre antérieur à la tranche, ce qui rend justement la comparaison lisible).

**Et l'écart-type S'EFFONDRE — σ 6,6 → 3,5 — alors que la moyenne bouge à peine** (21,6 → 20,6),
ce qui est la lecture la plus intéressante des deux : les trois parties longues d'avant (42, 41, 38
demi-tours) tombent à 20, 26 et 33. Une pioche de plus par carte jouée fait sortir les decks plus
vite, donc les parties qui s'éternisaient cessent de le faire — un effet que la moyenne seule aurait
caché.

**Ce que ça ne dit PAS**, et c'est la phrase des quatorze remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est une **écoutante de plus**, jamais une stratégie
— et rien ici ne peut voir ce que la tranche ouvre vraiment, puisque les deux cris qu'elle écrit
n'ont **aucun auditeur** au corpus.

<a id="duree-cpu-40-2"></a>
#### Ce que `conquered` et `combat_won` y ont changé — remesuré le 2026-08-26 (task-40, tranches 2 et 2b)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
30 Conquers sur 30 parties, donc le cri de la 469.1 **part** trente fois — et ni `Lux Proving
Grounds` ni `Garen Proving Grounds` ne porte l'une des quatre cartes qui l'écoutent.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-40 tranche 1 | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |
| tranches 2 **et** 2b | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 |

Suite identique **graine par graine** (`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,
30,39,17,23,34,44,32,36,41,24,22`), mêmes effets résolus (`draw` 138, `deal_damage` 84, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**Le relevé est pris APRÈS la 2b**, donc il dit aussi ce qu'aucune autre remesure de ce dossier n'a
eu à dire : **l'attente `order_triggers` est ouverte pour un humain sans qu'une machine change
d'avis**. `offer_order` prend le premier ordre offert, c'est-à-dire exactement ce que le moteur
faisait seul, et l'identité graine par graine le **mesure** au lieu de le promettre — ce qu'un
producteur doit faire quand la règle qu'il applique était jusque-là tranchée arbitrairement.

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est la huitième fois que ce dossier le fait :
`Zed Champion Deck` est l'un des decks du corpus à porter **`Zaun Warrens`** (ogn-298-298) dans sa
section Battlefields, donc la carte est sur le plateau dès le montage. L'adversaire reste `Garen
Proving Grounds`, et le « avant » est pris sur le même commit, `src/` remisé.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | **choix 422.1.a** | **draw** |
|---|---|---|---|---|---|---|---|
| avant | 17 / 39 / **22,3** / σ6,8 | 0 / 30 | 128 | 483 | 7 661 | **40** | **40** |
| après | 17 / 39 / **22,2** / σ6,7 | **0 / 30** | **136** | **514** | **7 805** | **62** | **62** |

**VINGT-DEUX pioches de plus, et vingt-deux questions de la 422.1.a avec elles** : `Zaun Warrens`
lit « *When you conquer **here**, discard 1, then draw 1* », donc chaque Conquer sur ce lieu paie
un **coût de base** (383.3.b, task-39) puis pioche. **Deux graines sur trente** changent de longueur
(la 14 : 34 → 32, la 21 : 21 → 19), les vingt-huit autres sont identiques, et le 0-30 tient des deux
côtés — un déséquilibre antérieur à la tranche, ce qui rend justement la comparaison lisible.

**L'écart porte DEUX causes indissociables, et c'est nommé plutôt que masqué** : le cri de la 469.1
(tranche 2) et le drainage du pas de Combat (`#un-combat-ne-drainait-rien`). Un Conquer est émis
depuis `CombatProcess`, donc il traverse `combatStep()` — sans le correctif, le cri serait parti et
personne ne l'aurait entendu. Les séparer demanderait un commit qui livre l'un sans l'autre, ce que
la règle « *un verdict et ce qui le paie ne se retirent pas séparément* » interdit.

**AUCUNE paire ne peut mesurer `combat_won`**, et c'est un fait du corpus : ses deux entrantes sont
`Glorious Executioner` (une **Legend**) et `Nidalee, Cat Form`, et **aucun des 36 decks ne porte
l'une ni l'autre** — grep sur `Resources/Decks/*.txt`, zéro résultat. C'est le cas de `Fae Dragon`
avec `buff_spent` (`#duree-cpu-26`), reproduit à l'identique : il n'y a pas de paire à choisir, et
le dire **est** la mesure.

**Ce que ça ne dit PAS**, et c'est la phrase des quinze remesures précédentes : rien ici ne juge
`first_play_then_first_move` ni `first_card_in_hand`. Ce qui est mesuré est **une écoutante de plus
sur un fait qui se produisait déjà**, jamais une stratégie.

<a id="duree-cpu-40-3"></a>
#### Ce que la CIBLE d'une capacité déclenchée y a changé — remesuré le 2026-08-27 (task-40, tranche 3)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la première fois de cette task.** `Garen Proving Grounds`
porte **trois `Crackshot Corsair`**, la carte que la tranche ouvre : ses Attack Triggers partent
enfin, et ils *font* quelque chose.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas | Burn Out |
|---|---|---|---|---|---|---|---|---|
| task-40 tranches 1 / 2 / 2b | 17 / 50 / **32,1** / σ9,5 | 20 / 10 | 427 | 2 047 | 26 | 276 | 13 630 | 0 |
| tranche 3 | 17 / 50 / **31,4** / σ8,7 | **18 / 12** | **464** | **2 165** | **27** | **289** | **13 856** | 0 |

`draw` 138 → **139**, `deal_damage` 84 → **96**, `kill` 54 → 54.
`22,50,30,26,45,45,35,37,24,19,19,21,29,34,31,43,23,49,40,30,39,17,23,34,44,32,36,41,24,22`
→ `22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,28,35,17,23,34,25,32,36,38,24,22`

**Douze `deal_damage` de plus, et deux victoires qui changent de camp** : le siège qui subissait
depuis la task-28 blesse désormais l'unité qu'il attaque, à chaque Combat où un Corsair est
désigné. **Toutes les parties se terminent** (30/30), ce qui est la moitié de la mesure que la
section suivante explique.

<a id="dix-parties-gelaient"></a>
**⚠️ ET LE PREMIER RELEVÉ DISAIT `Terminées 20/30`.** Dix parties **gelaient**, sans qu'une seule
ligne ne plante : la 340.2 retire Priority à tout le monde quand la Chain se vide, le Showdown reste
ouvert, et personne ne peut plus faire avancer le plateau. La cause n'était pas la tranche mais une
règle **jamais écrite** que la tranche a rendue atteignable — la **346**, dont `.agent/moteur.md`
nommait la condition de levée depuis la task-06 (« *un item de Chain qui résolve pendant un
Showdown* »). La table ci-dessus est prise **après** son écriture ; le détail est sous 340.2.a.

**La 346 SEULE, isolée sur `main`, ne déplace RIEN** — 17/50/32,1/σ9,5, 20-10, 13 630 pas, suite
identique graine par graine. L'attribution est donc propre : tout l'écart du tableau vient des
Corsairs, et le correctif n'était atteignable qu'avec eux.

**La SECONDE paire est CHOISIE POUR LA CARTE**, et c'est la neuvième fois que ce dossier le fait —
mais l'opposant change, pour une raison neuve : `Garen Proving Grounds` porte lui-même une entrante,
donc le garder aurait mélangé deux causes dans un seul nombre. `Leblanc Tempo Primer` porte trois
`Ruined Rex` (« *[Deathknell] — Deal 4 to an enemy unit* »), et l'opposant est `Lux Proving Grounds`,
qui n'en porte aucune. Le « avant » est pris sur le même commit, `src/` remisé.

| `Leblanc Tempo Primer` / `Lux Proving Grounds` | demi-tours | **victoires** | cartes | taps | cibles | résolutions | `deal_damage` | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant | 17 / 64 / **30,3** / σ12,2 | **0 / 30** | 325 | 1 455 | 18 | 297 | 79 | 1 |
| après | 17 / 66 / **31,6** / σ12,8 | **4 / 26** | **394** | **1 896** | **31** | **340** | **106** | 2 |

**C'est le plus gros déplacement d'issue depuis Ambush** (`#duree-cpu-28-2b`) : un deck qui perdait
ses trente parties en gagne **quatre**. Et la cause est lisible dans une seule colonne — 18 choix de
cible deviennent 31 : le `Ruined Rex` est un Deathknell qui **retire**, c'est-à-dire exactement le
genre de carte dont `#duree-cpu-16` a mesuré qu'il décide des parties.

**Ce que ça ne dit PAS**, et c'est la phrase des seize remesures précédentes : rien ici ne juge
`first_legal_target`, qui prend la tête d'une liste et **vise volontiers une unité amie**. Les 31
choix disent qu'il s'en produit, jamais qu'ils soient bons — et ce qui est mesuré reste le **nombre
de cartes jouables**, pas une stratégie.

<a id="duree-cpu-41-1"></a>
#### Ce que le statut Empowered y a changé — remesuré le 2026-08-27 (task-41, tranche 1)

**RIEN, sur les DEUX paires**, et le second zéro est celui qui coûte le plus cher à obtenir.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-40 tranche 3 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| task-41 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out. Aucun des deux decks ne porte de carte à `empower` — preuve de non-régression.

**LA SECONDE PAIRE EST CHOISIE POUR DEUX RAISONS À LA FOIS**, ce qui n'était pas arrivé :
`Zed Champion Deck` porte **quatre** cartes à effet `empower` (`Kinkou Lifeblade`,
`Mel, Defiant Soul`, `Punching Poro`, `Shadow Fiend`) **et** une écoutante de `became_empowered`
(`Mel, Defiant Soul`). Elle exerce donc les deux moitiés de la tranche sur la même liste.
L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris sur le même commit, `src/` et
`public/` remisés.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | choix 422.1.a |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,2** / σ2,7 | 0 / 30 | 134 | 478 | 6 846 | 45 |
| après | 17 / 30 / **19,2** / σ2,7 | 0 / 30 | 134 | 478 | 6 846 | 45 |

**Identique au chiffre près**, suite comprise. Et ce zéro-là se lit précisément, parce que la liste
porte réellement les deux moitiés :

- **les quatre cartes à `empower` ne sont pas offertes** — elles sont refusées avant leur effet
  (`#empower-remesure`), donc elles ne pouvaient rien déplacer ;
- **`Mel, Defiant Soul` écoute pour de bon**, et son cri a désormais un émetteur — mais sa carte
  reste refusée, donc l'écoute ne s'installe jamais.

**Ce que ça dit, et c'est la dix-septième fois que ce dossier l'écrit** : une mesure CPU vs CPU est
d'abord une mesure de ce que le corpus laisse jouer. Ici elle vaut comme **preuve de
non-régression** — une Game Action, un handler et un émetteur de plus n'ont bougé aucune partie — et
elle ne pourra rien dire de plus tant que la tranche 2 n'aura pas ouvert `use_restriction`.

**Et même alors, un siège CPU n'activera pas** (`FirstPlayThenFirstMovePolicy`
`#never-activates`) : le premier chiffre que ce statut déplacera demandera un `CardScorer`, donc la
task-44. C'est la seconde cause, et elle suffirait à elle seule.

<a id="duree-cpu-41-2"></a>
#### Ce que `[Empower]` la capacité activée y a changé — remesuré le 2026-08-27 (task-41, tranche 2)

**RIEN, sur les DEUX paires**, et le second zéro est le plus surdéterminé de tout ce dossier — trois
causes indépendantes, chacune suffisante.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-41 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| tranche 2 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**LA SECONDE PAIRE EST CHOISIE POUR LA DENSITÉ**, et c'est une première dans ce dossier : les huit
choix précédents nommaient **une** carte, celui-ci nomme une **liste** — `Ambessa Fox And Wolf` est
le deck du corpus qui porte le plus de `[Empower]` **distincts** (sept sur les cinquante ; dix decks
sur 36 en portent au moins une). L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris
sur le même commit, `src/` et `public/` remisés.

| `Ambessa Fox And Wolf` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **18,8** / σ2,4 | 0 / 30 | 121 | 450 | 6 318 | 12 (`modifier` 12) |
| après | 17 / 30 / **18,8** / σ2,4 | 0 / 30 | 121 | 450 | 6 318 | 12 (`modifier` 12) |

Suite identique graine par graine des deux côtés.

**Les trois causes, et chacune suffirait :**

1. **aucune carte `[Empower]` n'entre** (`#use-restriction-remesure`), donc aucune n'est offerte
   depuis une main et aucune n'arrive sur le Board par une suite de gestes ;
2. **un siège CPU n'active JAMAIS** (`FirstPlayThenFirstMovePolicy` `#never-activates`) — même posée
   par un montage, la capacité ne serait pas prise ;
3. **et ce que la tranche RETIRE de l'offre ne concerne aucune décision de ce moteur** : une
   activation restreinte est un geste qu'aucune politique ne prenait.

**Ce que ça vaut est une preuve de non-régression, et rien d'autre** : un vocabulaire de plus, un
refus de plus et une septième clef d'offre n'ont bougé aucune partie. La cause 2 est la même que
celle des tranches 2 et 3 de la task-29 et de toute la task-30 — ce que cette tranche ouvre se
compte en **clics humains**, pas en graines, et le premier chiffre qui bougera demandera un
`CardScorer` (task-44).

<a id="duree-cpu-41-3"></a>
#### Ce que l'Empowered Ability y a changé — remesuré le 2026-08-27 (task-41, tranche 3)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des sept cartes que la tranche
ouvre — mesuré sur les deux listes.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-41 tranches 1 et 2 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| tranche 3 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**LA SECONDE PAIRE EST CELLE DE LA TRANCHE 1, REPRISE POUR LA LIRE À L'ENVERS**, et c'est ce qui
rend l'attribution propre : `Zed Champion Deck` porte **deux** des sept entrantes au **MainDeck**
(`Kinkou Lifeblade` ×3, `Shadow Fiend` ×2), là où les deux autres decks porteurs les ont en
Champion Zone ou en Sideboard. L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris
sur le même commit, `src/` remisé.

| `Zed Champion Deck` / `Garen Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | choix 422.1.a | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,2** / σ2,7 | **0 / 30** | 134 | 478 | 6 846 | 45 | 49 |
| après | 17 / 30 / **19,5** / σ2,5 | **4 / 26** | **201** | **685** | **7 772** | **79** | **89** |

`deal_damage` 4 → **10**, `draw` 45 → **79**.

**UN DECK QUI PERDAIT SES TRENTE PARTIES EN GAGNE QUATRE**, et c'est le troisième plus gros
déplacement d'issue du dossier après Assault/Shield (`#duree-cpu-23`) et Ambush
(`#duree-cpu-28-2b`). La cause se lit dans une colonne : **soixante-sept cartes jouées de plus** —
cinq exemplaires que `Zed Champion Deck` ne pouvait pas poser la veille, à 2 et 3 Energy, donc
posables tôt et souvent. **Neuf graines sur trente** changent de longueur, vingt et une sont
identiques.

**⚠️ ET CE QUE LA MESURE NE MONTRE PAS EST L'ESSENTIEL DE LA TRANCHE.** Les 79 choix de la 422.1.a
et les 79 pioches viennent des **coûts de base** de la task-39, pas de l'Empower : un siège CPU
**n'active jamais** (`FirstPlayThenFirstMovePolicy` `#never-activates`), donc aucun `[Empower]`
n'est activé, donc **aucun statut n'est posé de toute la mesure** et **aucune Empowered Ability ne
s'applique**. Ce qui bouge est le **nombre de cartes jouables**, et rien d'autre.

C'est la phrase des dix-huit remesures précédentes dans sa forme la plus nette : une mesure CPU vs
CPU est d'abord une mesure de ce que le corpus laisse jouer — et ici elle mesure **l'entrée** de
sept cartes sans pouvoir dire un mot de ce qu'elles font une fois Empowered. **Le premier chiffre
qui dira ça appartient à la task-44.**

<a id="duree-cpu-42-1"></a>
#### Ce qu'Accelerate y a changé — remesuré le 2026-08-27 (task-42, tranche 1)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue :
ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des six cartes que la tranche
ouvre — mesuré sur les deux listes.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-41 tranche 3 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| task-42 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out, 0 choix de la 422.1.a.

**LA SECONDE PAIRE EST CHOISIE POUR LA CARTE, et pour ce qu'elle N'A PAS** : `Voilbear Dragon
Storm` est le seul deck du corpus à porter **trois** `Blazing Scorcher` au MainDeck, c'est-à-dire
une entrante dont le texte de règles est `[Accelerate]` et **rien d'autre**. Les cinq autres
entrantes portent un déclenchement ou un second mot-clef, qui auraient mêlé une seconde mesure à
celle-ci. L'adversaire reste `Garen Proving Grounds`, et le « avant » est pris sur le même commit,
`src/` et `public/` remisés.

| `Voilbear Dragon Storm` / `Garen Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 30 / **18,8** / σ2,4 | **0 / 30** | 109 | 414 | 6 231 | **0** |
| après | 17 / 35 / **20,4** / σ4,0 | **9 / 21** | **153** | **614** | **7 222** | **7** |

**UN DECK QUI PERDAIT SES TRENTE PARTIES EN GAGNE NEUF**, pour **quarante-quatre cartes jouées de
plus** — soit très exactement ce que trois exemplaires tirés sur trente parties donnent. Les parties
rallongent (18,8 → 20,4) et leur écart-type double, ce qui est le sens attendu d'un camp qui cesse
de subir : un Battlefield change de mains au lieu d'être tenu sans opposition.

<a id="le-corsaire-attendait-un-adversaire"></a>
**⚠️ ET LES SEPT `deal_damage` NE VIENNENT PAS DE LA CARTE ENTRANTE — c'est la trouvaille de la
mesure, et elle se lit depuis l'AUTRE siège.** `Blazing Scorcher` n'exécute rien, et aucune des 19
cartes à effet du corpus n'est dans cette liste : les sept résolutions viennent de **`Crackshot
Corsair`**, dans le deck d'en face — l'Attack Trigger que la task-40 tranche 3 a ouvert (355.5.b),
qui ne peut partir que si quelqu'un vient **contester** un Battlefield.

Un deck qui n'avait rien à poser ne déclenchait donc pas les capacités de son **adversaire**, et
c'est `#duree-cpu-16` (« *une mesure CPU vs CPU est d'abord une mesure de ce que le corpus laisse
jouer* ») dans une forme que dix-neuf remesures n'avaient pas encore produite : ce n'est pas le
corpus du deck mesuré qui borne, c'est le sien **plus** celui d'en face.

**⚠️ ET CE QUE LA MESURE NE MONTRE PAS EST LA MOITIÉ DE LA TRANCHE** : un siège CPU ne **déclare
jamais** un coût optionnel. `first_play_then_first_move` prend la première forme offerte et l'offre
range la nue en tête (`RiftboundTurnActions` `#troisieme-segment`), donc **aucune unité n'est entrée
prête de toute la mesure** — les 44 cartes de plus sont posées épuisées, comme les autres. Ce qui
bouge est le **nombre de cartes jouables**, et rien d'autre. C'est le même aveu que celui des
activations (378, « *when and whether* »), et le premier chiffre qui dira ce que la seconde forme
vaut appartient à la **task-44**.

<a id="duree-cpu-42-2"></a>
#### Ce que Deflect y a changé — remesuré le 2026-08-29 (task-42, tranche 2)

**La paire de référence ne bouge pas d'un chiffre**, et c'est mesuré plutôt que supposé : **aucun
des deux decks ne porte de carte à `[Deflect]`** — les 41 du corpus croisées aux deux listes, zéro
de part et d'autre.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-42 tranche 1 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |
| tranche 2 | 17 / 50 / **31,4** / σ8,7 | 18 / 12 | 464 | 2 165 | 27 | 289 | 13 856 |

Suite identique **graine par graine** (`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,
28,35,17,23,34,25,32,36,38,24,22`), mêmes effets résolus (`draw` 139, `deal_damage` 96, `kill` 54),
0 Burn Out.

<a id="la-densite-de-liste-nest-pas-une-densite-de-plateau"></a>
**⚠️ ET LA SECONDE PAIRE A D'ABORD ÉTÉ MAL CHOISIE, ce qui est le renseignement de la remesure.**
Le premier choix était `Vex Champion Deck` — le deck le plus dense en `[Deflect]` du corpus, trois
exemplaires (`Vex, Apathetic` en Chosen Champion, `Allay, Eager Admirer` ×2 au MainDeck) — et il
rend **zéro écart, graine par graine** : 17 / 72 / 37,7 / σ17,5, 0-30, 374 cartes, 306 résolutions,
avant comme après.

La cause se lit dans `session_decisions` et non dans la liste : sur soixante parties, ce deck ne
pose qu'**une seule** carte (`unl-039-219`), et pas un seul de ses `[Deflect]` n'atteint le Board —
ils ne sont pas exécutables. **Une densité de LISTE n'est pas une densité de PLATEAU**, et c'est un
critère de choix de plus pour les remesures à venir : la bonne question n'est pas « quel deck porte
le plus de cartes visées » mais « quel deck en **joue** ».

**Sur les 41 cartes qui impriment `[Deflect]`, SEPT sont exécutables** — exactement les sept
entrantes de la tranche — et **quatre decks** en portent une.

<a id="deux-moitiés-melees-et-dites"></a>
#### La seconde paire, choisie sur ce que le deck JOUE

`Annie Proving Grounds` porte deux `Pouty Poro`, et l'adversaire est `Lux Proving Grounds`, qui
porte le retrait (`deal_damage`, `kill`). Le « avant » est pris sur le même commit, `src/` remisé.

| `Annie Proving Grounds` / `Lux Proving Grounds` | demi-tours | **victoires** | cartes | taps | pas | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant | 17 / 76 / **42,6** / σ18,6 | **0 / 30** | 519 | 2 230 | 17 225 | 15 | 468 | 12 |
| après | 17 / 82 / **38,9** / σ16,8 | **1 / 29** | 514 | **2 122** | 16 091 | **20** | 432 | **3** |

`deal_damage` 170 → **159**, `draw` 234 → **216**, `kill` 64 → **57**.

**Un deck qui perdait ses trente parties en gagne une**, et **les deux moitiés de la tranche y sont
mêlées** — c'est dit plutôt que caché : `Pouty Poro` **entre** (une entrante), donc le deck pose
deux cartes de plus ; et son `[Deflect]` **taxe** le retrait d'en face, donc `Lux` tue sept unités
de moins pour cinq choix de cible de plus. Les isoler demanderait un deck qui porte un `[Deflect]`
exécutable **sans** qu'il soit une entrante, et le corpus n'en a aucun : les sept exécutables *sont*
les sept entrantes.

**Les taps DESCENDENT (2 230 → 2 122) alors qu'un surcoût se paie**, ce qui est la lecture la moins
intuitive du tableau et qui n'est pas une contradiction : ce ne sont pas les mêmes parties. Elles
sont plus courtes (42,6 → 38,9 demi-tours) parce qu'un camp qui pose enfin quelque chose conteste,
et douze Burn Out deviennent trois.

<a id="un-invariant-est-tombe-avec"></a>
**⚠️ ET UN INVARIANT DU MOTEUR EST TOMBÉ AVEC — c'est LA MESURE qui l'a trouvé.** Le premier
passage de cette paire s'est arrêté sur « *Rule 444: seat 1 is a CPU seat and left a Pending Chain
Item behind* », la levée que `RiftboundAdvanceSession` `#inatteignable` posait depuis la
sous-tranche 5.1.1 de la task-19.

Son motif était **mesuré** et il a cessé d'être vrai : « *un siège CPU tape ses runes AVANT de poser
sa carte, donc le pool couvre au `play:`* » suppose que le Total Cost se lise à l'annonce, et la
356.2.a.2 le fait dépendre d'une cible choisie à l'étape **2** — après le tap. Un siège qui tape
d'abord ne peut donc pas le connaître ; pas « ne le calcule pas », **ne peut pas**.

**La branche paie désormais**, par le chemin **humain** de la 5.1.2 : même politique
(`most_runes_ready`), même `paymentActions()`, même `RiftboundPaymentAction`, une rune par pas. Le
rang `pay:{n}` que la 5.1.3 a retiré ne revient pas, et `kind = pay` **retrouve un producteur CPU**
— la première fois depuis le 2026-08-17. Détail et les deux issues écartées :
`RiftboundAdvanceSession` `#il-tape-apres-aussi`.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt remesures précédentes : rien ici ne juge
`first_legal_target`, qui prend la **tête** de la liste de candidates — donc un siège CPU ne
choisit jamais une cible *parce qu'*elle est moins chère, il tombe dessus. Ce qui est mesuré est le
nombre de cartes jouables et le prix de ce qu'on vise, jamais une stratégie.

<a id="la-356-2-na-aucun-occupant"></a>
#### Ce que les passives « *as an additional cost* » y ont changé — remesuré le 2026-08-29 (task-42, tranche 3)

**RIEN, sur les DEUX paires, et c'est la CINQUIÈME tranche du dossier à ne déplacer aucune
colonne** — 19 / 123 / 1 038 au chiffre près, déclencheurs neutralisés 6, listes de corpus 70 / 77.
Le rapport `--format=json` ne diffère **nulle part** ailleurs que dans les détails de
`unsupported_ability` : `effects`, `playable`, `effectFree`, `refusedCards`, `inert`, `inertCards`
et `totals` sont identiques au byte.

**CE QUI BOUGE EST LA LISIBILITÉ, pour la CINQUIÈME fois** — après `activated` (task-29, dix
familles), `conditional` (task-35, huit lignes), son `existence` (tranche 2, quatre de plus) et
`use_restriction` (task-41 tranche 2, trois lignes). `unsupported_ability: additional_cost` comptait
**54 cartes** sous un seul mot et en compte **ZÉRO**, remplacé par **seize** lignes dont la somme
est 54 au chiffre près :

| | avant | après |
|---|---|---|
| `additional_cost` | **54** | **0** |
| `additional_cost:repeat` | — | **19** |
| `additional_cost:optional:resource` | — | **9** |
| `additional_cost:optional:discard` | — | **4** |
| `additional_cost:optional:exhaust` | — | **4** |
| `additional_cost:mandatory:kill` | — | **3** |
| `:optional:kill:cost_modifier`, `:optional:spend_buff:waive_own_cost`, `:optional:xp`, `:optional:xp:cost_modifier` | — | **2** chacune |
| `:applies_to_other`, `:mandatory:kill:action`, `:optional:discard:cost_modifier`, `:optional:kill`, `:optional:resource:action`, `:optional:spend_buff:cost_modifier`, `:repeat:instances` | — | **1** chacune |

**Le namer est UN et les deux sites du compilateur l'appellent** (`AdditionalCostShape`
`#pourquoi-une-classe`) : le nœud de la 356.2 se lit à deux endroits — une capacité de sorte
`additional_cost` (47 du corpus) et le champ `additionalCost` d'un `spell_effect` (8 autres) — et
les deux jetaient le **même littéral** sans se connaître.

<a id="la-famille-vaut-seize-cartes"></a>
**⚠️ LA FAMILLE ENTIÈRE VAUT SEIZE CARTES, mesuré par une SONDE JETABLE** — le motif de
`#le-role-est-niche` (task-37) : le compilateur patché pour **ignorer** tout coût additionnel, la
couverture relue carte par carte, la sonde retirée. Seize cartes entreraient, dix-sept avec le
prédicat `conditional:named:paid_additional_cost` — et **aucune n'est écrivable par le mécanisme de
la tranche 1** :

| Famille | Entrantes | Ce qu'il faudrait |
|---|---|---|
| `[Repeat]` (820) | 6 | exécuter l'effet une fois de plus (820.1.d.1), et **cinq des six ciblent** — la 820.2.a leur donne leur PROPRE salve de choix, donc un second jeu de rangs |
| un coût qui **pose une question** | 8 | `kill` 4, `spend_buff` 3, `discard` 1 — la 357.2 sur une **carte** jouée, une désignation à l'étape 2 avant le paiement de l'étape 4 |
| une passive qui taxe une **autre** carte | 1 | `Dragon Roost` — 356.2.a.1 « *or another card* », à ranger avec les remises de la task-43 |
| un optionnel en **ressources** | **1** | `Clockwork Keeper` — voir ci-dessous |

<a id="clockwork-keeper-est-la-plus-proche"></a>
**⚠️ ET LA CARTE LA PLUS PROCHE EST CELLE QUE LA RÈGLE PREND EN EXEMPLE.** `Clockwork Keeper`
(ogn-044-298) — « *As you play me, you may pay [Calm] as an additional cost. If you do, draw 1* » —
est la **seule** du corpus dont le coût soit une ressource que la 163 compte, sans cible et sans
rien d'autre, et la 356.4.f.1 la cite nommément. Ce qui la retient est exactement les deux moitiés
que cette tranche n'écrit pas : le **montant est sur la carte** et la **conséquence** doit s'exécuter
à la résolution.

**Les dix autres occurrences de cette forme sont bloquées ailleurs**, sur
`conditional:named:paid_additional_cost` (le « *If you paid the additional cost, …* » écrit comme
une **condition** plutôt que comme une conséquence) ou plus profond. Ce prédicat vaut **une** carte
de plus à lui seul : les autres branches demandent une **cible neuve**, que `branchSteps()` refuse
par construction.

<a id="qui-ecrit-le-montant"></a>
**⚠️ CE QUI SÉPARE `[Accelerate]` DE TOUT LE RESTE EST *QUI ÉCRIT LE MONTANT*.**
`AdditionalCost::appliedTo()` vit sous `Game/`, qui ne lit pas le corpus (§7.3), **et il le peut
parce que la 805.1.a écrit `[1][C]` dans la RÈGLE**. Les 54 autres l'écrivent sur la **carte** —
`[Repeat] [2]`, « *pay [Body]* », « *spend 5 XP* » —, donc leur surcoût devrait arriver **en
argument**, exactement comme celui de `[Deflect]` (`PlayCard::complete()` `$deflectSurcharge`). Le
précédent existe ; la voie est **nommée plutôt qu'ouverte**, parce qu'un cas de plus dans l'enum
sans lecteur de montant produirait un coût **offert et impayable** — la machinerie sans entrée que
la task-04 a écrite puis retirée.

**⚠️ ET LE CADRAGE SE TROMPAIT SUR QUATRE POINTS**, tous mesurés : `[Repeat]` est **20** nœuds et
non 15 (et la 820.1 en fait bien un *Optional Additional Cost*, donc la condition du cadrage est
remplie) ; `Atakhan` est **optionnel** et non obligatoire — les quatre obligatoires sont
`Cruel Patron`, `Stalking Wolf`, `Heedless Resurrection` et `Sacrifice`, tous un `kill` qui cible ;
la famille compte **55 nœuds sur 55 cartes** et non 47, huit d'entre eux vivant dans un
`spell_effect` ; et le motif valait **54** cartes et non 53.

##### Les deux paires, identiques au chiffre près

`Lux Proving Grounds` / `Garen Proving Grounds` : **17 / 50 / 31,4 / σ8,7**, 18-12, 464 cartes,
2 165 taps, 27 cibles, 289 résolutions, 13 856 pas, `draw` 139 / `deal_damage` 96 / `kill` 54, suite
**graine par graine** identique à la tranche 2.

**La SECONDE paire est choisie sur ce que le deck JOUE**, et c'est la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` appliquée d'entrée :
`Rumble Mecha Zero Battering Ram` porte **six** des 54 au **MainDeck** (3 `Blood Rush`, 3 `Danger
Zone`), dont `Blood Rush` est l'une des six que `[Repeat]` ferait entrer.

| `Rumble Mecha Zero Battering Ram` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | pas | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant | 17 / 30 / **19,1** / σ2,3 | 0 / 30 | 174 | 523 | 7 029 | 36 | 68 |
| après | 17 / 30 / **19,1** / σ2,3 | 0 / 30 | 174 | 523 | 7 029 | 36 | 68 |

Le « avant » est pris sur le même commit, `src/` remisé ; les suites sont identiques graine par
graine et les effets résolus aussi.

**Et le zéro se lit précisément, parce que la base a été interrogée** — la mesure de `Mistfall`
(`#duree-cpu-23-3`) une seconde fois : `Blood Rush` ou `Danger Zone` atteint la main du siège 0 dans
**28 des 30 parties** (56 sessions sur les 60 des deux passages), et `session_decisions` ne porte
**AUCUNE** ligne — ni action retenue, ni `alternatives` — qui les nomme. Elles ne sont pas
« rarement jouées » : elles ne sont **jamais offertes**, ce qui est exactement ce qu'un refus de
compilation doit produire.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt et une remesures précédentes : rien ici ne
juge une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et il ne bouge pas.

<a id="duree-cpu-43-2"></a>
#### Ce que la passive AMIE y a changé — remesuré le 2026-08-30 (task-43, tranche 2)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la seconde fois de ce dossier.** `Garen Proving Grounds`
porte `Garen, Commander` (ogs-013-024) **en Chosen Champion et au Main Deck**, donc la carte que la
tranche ouvre est jouée par le siège 1 dans presque toutes les parties.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-42 tranche 3 | 17 / 50 / **31,4** / σ8,7 | **18 / 12** | 464 | 2 165 | 27 | 289 | 13 856 |
| task-43 tranche 2 | 17 / 50 / **27,1** / σ7,8 | **16 / 14** | 448 | 2 173 | **36** | 269 | **12 648** |

`draw` 139 → **129**, `deal_damage` 96 → **92**, `kill` 54 → **48**, 0 Burn Out des deux côtés.

`22,50,30,26,37,45,35,37,36,41,19,19,35,27,23,34,23,48,41,28,35,17,23,34,25,32,36,38,24,22`
→ `22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,28,35,17,21,17,19,23,25,34,24,22`

**Les parties raccourcissent et le camp qui subissait gagne deux parties**, ce qui est le sens
attendu d'une garnison qui vaut un point de Might de plus : un Battlefield se prend plus tôt et se
garde, donc la 472 arrive avant. Les **neuf choix de cible de plus** disent l'autre moitié — `Lux`
porte le retrait, et une unité à +1 de Might survit à ce qui la tuait, donc il faut viser davantage.

<a id="lattribution-est-propre"></a>
**⚠️ ET L'ATTRIBUTION EST PROPRE PARCE QUE LE CORRECTIF A ÉTÉ MESURÉ SEUL.** Cette tranche corrige
aussi une collision d'identifiants (`#la-collision-didentifiants`), qui touche les mêmes deux listes.
Appliqué **SEUL** sur `main`, il rend **17 / 50 / 31,4 / σ8,7, 18-12, 13 856 pas** et la **même suite
graine par graine** que la mesure d'avant : il ne déplace **aucune** partie, et tout l'écart du
tableau vient de la carte entrante. C'est le contrôle que `#duree-cpu-28-1` avait dû faire dans
l'autre sens, quand le mouvement venait du correctif et non de la tranche.

<a id="la-seconde-paire-change-dadversaire"></a>
#### La seconde paire change d'ADVERSAIRE, parce qu'il n'y a pas d'autre porteur

`Garen, Commander` est dans **une seule** des 36 listes, et c'est celle de la paire de référence :
il n'y a donc **rien à choisir** au sens de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau`. La seconde paire garde le porteur et change
l'adversaire, pour montrer que le mouvement n'est pas une propriété de `Lux`.

| `Garen Proving Grounds` / `Zed Champion Deck` | demi-tours | victoires | cartes | taps | choix 422.1.a | résolutions | pas |
|---|---|---|---|---|---|---|---|
| avant | 17 / 37 / **22,8** / σ5,5 | **29 / 1** | 207 | 682 | 45 | 58 | 8 597 |
| après | 17 / 22 / **19,5** / σ1,8 | **30 / 0** | 218 | 847 | 27 | 34 | 7 628 |

**L'ÉCART-TYPE S'EFFONDRE — σ5,5 → σ1,8 — et c'est la lecture qui compte** : les parties longues
disparaissent (le maximum passe de 37 à 22), là où la moyenne ne bouge que de trois demi-tours. Un
effet que la moyenne seule aurait caché, comme la pioche de `Scrapheap` à la task-40 tranche 1.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-deux remesures précédentes : rien ici ne juge
`first_play_then_first_move`. Ce qui est mesuré est **une carte de plus que le corpus laisse jouer**
et la Might qu'elle donne aux autres, jamais une stratégie — et personne ne **vise** un commandant
pour le protéger, ce qu'un `CardScorer` saurait faire.

<a id="duree-cpu-44"></a>
#### Ce que les ACTIVATIONS notées y ont changé — remesuré le 2026-08-30 (task-44, tranche 1)

**RIEN sous `deck_plan`, et c'est mesuré des DEUX côtés plutôt que déduit** — le ⚖️ n°3 exige que le
défaut ne bouge que sur un chiffre, donc la première chose à établir est qu'il n'a pas bougé du tout.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-43 tranche 2 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-44 tranche 1 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,28,
35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out. **La ligne « avant » est la valeur PUBLIÉE** et non un second passage : c'est ce qui rend
le contrôle utile — un chiffre du dossier qui se reproduit au caractère près.

**La seconde paire est celle de la task, et son « avant » est pris au `git stash`** — `Fiora
Champion Deck` porte les dix Gear dont les `[Equip]` sont les activations visées :

| `Fiora Champion Deck` / `Garen Proving Grounds`, `deck_plan` / `deck_plan` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| avant (`src/` remisé) | 17 / 27 / **19,0** / σ2,1 | 1 / 29 | 315 | 1 164 | 22 | 31 | 7 557 |
| après | 17 / 27 / **19,0** / σ2,1 | 1 / 29 | 315 | 1 164 | 22 | 31 | 7 557 |

Identique, suite comprise. **`deck_plan` ne bouge pas**, et le motif est structurel :
`FirstPlayThenFirstMovePolicy` `#never-activates` n'active jamais, donc ce que la tranche retire de
l'offre (402.3, ci-dessous) ne touche que les `alternatives` du journal — pas une décision.

<a id="le-cadrage-comptait-2-28"></a>
**⚠️ ET LE CADRAGE DONNAIT « 2-28 avec 298 cartes » POUR CETTE PAIRE, la mesure dit 1-29 avec 315.**
Ce n'est pas une régression : le chiffre du dossier est celui de `#duree-cpu-38` (2026-08-26), et
**quatre tranches** ont déplacé le moteur depuis — la cible d'une capacité déclenchée (task-40
tranche 3), l'Empowered Ability (41), les deux coûts additionnels (42) et les deux passives (43).
Une paire de mesure se **re-mesure** à chaque dossier plutôt que d'être recopiée, ce que
`EventProducer` `#vacuite` demande déjà des affirmations de vacuité.

<a id="zero-activation-mesure"></a>
#### Ce que le siège qui NOTE en fait — et le zéro est le résultat

| `Fiora Champion Deck` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | `activate:` |
|---|---|---|---|---|---|---|
| `deck_plan` / `deck_plan` | 17 / 27 / 19,0 / σ2,1 | 1 / 29 | 315 | 1 164 | 22 | **0** — `#never-activates` |
| `best_score:uniform` / `deck_plan` **avant** | *aucune* | *aucune* | — | — | — | **la mesure ne finit pas** |
| `best_score:uniform` / `deck_plan` **après** | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 238 | 1 764 | 7 | **0** |

**La ligne du milieu n'a pas de chiffres, et c'est le résultat de la tranche** : avant elle, ce
relevé **plantait** à la graine 1 (`#la-402-3-avait-un-trou`). « Avant » n'est donc pas un nombre
qu'on compare, c'est une mesure qui n'existait pas — le seul cas de ce dossier où une case du
tableau se lit ainsi.

**ET LE `0` DE LA TROISIÈME LIGNE EST MESURÉ, pas subi.** Le siège qui note prend **zéro**
activation sur trente parties une fois la 402.3 écrite, et la cause se lit dans la colonne d'à
côté : il joue **238** cartes contre 315 pour l'aveu, donc il pose moins d'unités — et un `[Equip]`
sans unité amie n'est plus offert du tout. Les 2 activations que la mesure d'entrée avait comptées
étaient exactement celles-là : des `[Equip]` que **rien ne pouvait équiper**.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-trois remesures précédentes : rien ici ne
juge le scoreur. Ce qui est mesuré est un vecteur **uniforme**, c'est-à-dire celui qui refuse de
choisir, et `energy_cost` y est une **grandeur** qui écrase les booléens (`ActionFeature`
`#pourquoi-des-flottants`) — un `play:` cher bat presque toujours une activation. C'est ce que la
tranche 2 confronte à un vecteur **réglé**.

<a id="duree-cpu-44-2"></a>
#### Le SECOND run de l'optimiseur — deux vecteurs, deux paires (task-44, tranche 2, 2026-08-30)

**LE COÛT EST PUBLIÉ AVANT, et c'est la commande qui le publie** : 12 individus (4 élites) × 8
générations × 8 graines, mutation σ 1,20, graine de run **7** — **768 parties simulées** par run,
1 536 au total. Mesuré : **426,4 s** et **470,0 s**, soit ~1,7 partie/s.

**Les deux runs partagent TOUT sauf la paire** (⚖️ n°2, option A) — mêmes réglages, **même graine
de run** —, donc l'écart entre eux est celui des decks et de rien d'autre. C'est « faire varier une
chose à la fois » appliqué à un optimiseur.

| Run | Paire | Courbe (taux par génération) | Meilleur |
|---|---|---|---|
| `fiora-v1` (#1) | `Fiora Champion Deck` / `Garen Proving Grounds` | 0,125 / 0,125 / 0,250 / **0** / 0,125 / 0,375 / 0,125 / 0,125 | **3/8** |
| `lux-v3` (#2) | `Lux Proving Grounds` / `Garen Proving Grounds` | 0,125 / 0,125 / 0,250 / 0,375 / 0,500 / 0,625 / 0,125 / 0,625 | **5/8** |

**Les deux vecteurs retenus, et le signe qui compte est le même dans les deux :**

| lecture | `fiora-v1` | `lux-v3` |
|---|---|---|
| `might` | +3,41 | −0,55 |
| `enemy_controlled` | −2,61 | +3,82 |
| `contested_battlefield` | +1,25 | +0,65 |
| `exhausted` | +0,98 | +2,49 |
| `in_combat` | +0,70 | −2,08 |
| `energy_cost` | +1,31 | +3,62 |
| **`on_board`** | **−1,73** | **−4,18** |
| **`might_bonus`** (task-44) | **+1,17** | **+2,42** |

**`on_board` est NÉGATIF dans les deux**, et c'est la troisième fois que la mesure retrouve seule la
connaissance qu'un humain avait codée en dur (`ORDER = [Play, Move]`, `#le-pas-etait-trop-court`).
La **huitième** lecture est positive dans les deux — donc l'attache pèse dans le même sens des deux
côtés — et c'est tout ce qu'on peut en dire : deux runs ne font pas une distribution.

<a id="lux-v2-nest-pas-confrontable"></a>
**⚠️ `lux-v2` N'EST PAS CONFRONTABLE, et le cadrage le demandait.** Le dossier écrit « *confronter
les deux vecteurs à l'aveu **et à `lux-v2`*** » ; c'est impossible, pour **deux** raisons dont une
seule suffirait :

- **il n'existe dans aucune base.** `optimizer_runs` et `heuristic_weights` ne sont pas dérivés d'un
  fichier de code (`.agent/database.md`), donc `make db` n'en rejoue aucun — un run se **refait**,
  il ne se reconstruit pas. La base jetable de la task-36 est morte avec sa mesure ;
- **ses poids ne sont publiés qu'à moitié.** Le dossier de la task-44 en cite **cinq** sur sept
  (`on_board`, `exhausted`, `energy_cost`, `contested_battlefield`, `in_combat`) ; `might` et
  `enemy_controlled` ne sont écrits nulle part. Et même complet, le recréer par l'import serait
  **impossible par construction** : l'import ne peut pas forger un `measured`.

**`lux-v3` le REMPLACE, et c'est la substitution honnête** : mêmes réglages, même graine, même
paire — seul le **moteur** a changé (quatre tranches depuis la task-36). Ce qui est perdu est la
comparaison directe des deux vecteurs ; ce qui est gagné est une ligne de plus dans le tableau de
`#duree-cpu-36`, mesurée sur le moteur d'aujourd'hui.

<a id="la-confrontation-44"></a>
#### La confrontation, graines VIERGES 1..30, sur les DEUX paires

Le siège 0 porte le profil nommé, le siège 1 `deck_plan`. Les graines de l'optimiseur sont tirées
entre 1 et 10⁹ ; celles-ci sont 1..30, donc vierges — la vérification de `#le-taux-du-run-est-optimiste`.

| siège 0 | `Lux` / `Garen` | `Fiora` / `Garen` |
|---|---|---|
| `deck_plan` — **l'aveu** | **16 / 14** | **1 / 29** |
| `best_score:uniform` | **0 / 30** | **0 / 30** |
| `best_score:fiora-v1` | **12 / 18** | **7 / 23** |
| **`best_score:lux-v3`** | **17 / 13** | **9 / 21** |

Le détail des deux lignes mesurées, à côté de l'aveu :

| Relevé | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| `Lux` — `deck_plan` | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| `Lux` — `lux-v3` | 17 / 50 / **28,2** / σ7,9 | **17 / 13** | **463** | 2 247 | **39** | 272 | 13 114 |
| `Lux` — `fiora-v1` | 17 / 49 / **28,5** / σ9,3 | 12 / 18 | 468 | 2 260 | 43 | 277 | 13 216 |
| `Fiora` — `deck_plan` | 17 / 27 / **19,0** / σ2,1 | 1 / 29 | 315 | — | — | — | 7 557 |
| `Fiora` — `fiora-v1` | 17 / 39 / **20,4** / σ4,3 | **7 / 23** | 318 | 1 352 | 36 | 194 | 8 985 |
| `Fiora` — `lux-v3` | 17 / 39 / **20,8** / σ4,2 | **9 / 21** | 321 | — | 21 | 229 | — |
| `Fiora` — `uniform` | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 238 | — | 7 | 8 | — |

<a id="uniform-a-huit-lectures-ne-bouge-pas"></a>
**⚠️ ET LA BASE JETABLE PORTAIT UN `uniform` À SEPT POIDS — trouvé avant de lire un seul chiffre.**
Elle avait été montée **avant** que la tranche 1 n'ajoute la huitième lecture, donc son `uniform`
n'en pondérait que sept. `riftbound:ai:profiles:import` rejoué le porte à **8 `neutral`**, ce qui
**vérifie en base** le compte que la tranche 1 documente.

**Et le relevé ne bouge pas d'un chiffre** : `uniform` à huit lectures rend `17 / 22 / 18,5 / σ1,3`,
**0-30**, **238 cartes** sur `Fiora / Garen` — identique au relevé de la tranche 1. C'est le
contrôle qui isole le ⚖️ n°1 : **une lecture de plus au poids 1 ne déplace rien**, donc tout ce que
les vecteurs mesurés déplacent vient de leurs **poids** et non de la lecture qu'on leur a ajoutée.

<a id="les-activations-sont-prises"></a>
#### Les ACTIVATIONS sont prises — c'est la réponse à la question de la task

Compté sur les 60 parties de chaque vecteur (les deux paires), en interrogeant `session_decisions` :

| politique | `activate:` **retenus** | décisions où une activation était **offerte** | décisions |
|---|---|---|---|
| `best_score:lux-v3` | **201** | 224 | 1 691 |
| `best_score:fiora-v1` | **167** | 225 | 1 630 |
| `best_score:uniform` | **0** | 6 | 5 572 |

**TOUTES sur `Fiora / Garen`, et ZÉRO sur `Lux / Garen`** — exact et non étonnant :
`Lux Proving Grounds` ne porte aucun Gear, donc aucune capacité activable n'atteint son Board.

**Les six lignes d'`uniform` sont un ARTEFACT des runs PLANTÉS**, et c'est mesuré plutôt que
supposé : elles vivent dans les sessions **1 à 6**, celles des sondes d'avant le correctif de la
402.3. Après lui, `uniform` prend **zéro** activation — ce qui confirme l'écart n°3 de la tranche 1
en le chiffrant : c'étaient exactement les `[Equip]` illégaux.

**LE ZÉRO D'`uniform` ET LES 201 DE `lux-v3` ONT LA MÊME CAUSE, et c'est le renseignement de la
tranche.** `uniform` joue **238 cartes** et tape **4 150** runes : il ne développe pas, donc aucune
unité amie n'est là quand un `[Equip]` se propose, donc la 402.3 le retire de l'offre. Les vecteurs
mesurés jouent **318 / 321** cartes : leurs unités sont posées, l'attache devient légale, et ils la
prennent. **Faire NOTER les activations ne suffisait pas — il fallait un vecteur assez bon pour que
la question se pose.**

<a id="le-defaut-ne-change-pas-et-la-condition-est-remplie"></a>
#### ⚖️ n°3 — la condition littérale est REMPLIE, et le défaut ne change PAS

`lux-v3` bat l'aveu sur les **deux** paires : **17-13 contre 16-14** sur `Lux / Garen`, **9-21
contre 1-29** sur `Fiora / Garen`. C'est ce que l'option A demande, et c'est la première fois de ce
dépôt qu'un vecteur mesuré y parvient — la task-36 avait **égalé** l'aveu (20-10 et 21-9) sans le
battre.

**Le défaut reste `deck_plan`, pour une raison que le ⚖️ n'avait pas envisagée et qui est
STRUCTURELLE** : `best_score:lux-v3` nomme un profil `measured`, et une base fraîche n'en porte
**aucun** — `make db` ne rejoue aucun run (`.agent/database.md`), et
`RiftboundSeatPolicyResolver::weightsIn()` `#liste-fermée` refuse un nom inconnu en **`422` à la
création de la partie**. Le poser en défaut ferait échouer **toute** création de siège CPU sur une
installation neuve, y compris `make db-test` et `make db-e2e`.

**Et la marge est d'UNE partie sur trente** sur la paire de référence, c'est-à-dire à l'intérieur du
bruit (σ ≈ 2,7 pour trente tirages équiprobables). Le ⚖️ dit « battre » sans dire « de combien », et
`#le-taux-du-run-est-optimiste` a déjà montré qu'un taux surestime ce qu'un vecteur vaut. Les deux
motifs sont publiés ensemble ; **le premier suffirait seul**, et c'est lui qui décide.

**Ce qui débloquerait le changement de défaut est donc nommé** : un chemin par lequel un profil
`measured` existe dans une base fraîche — soit un run **rejoué** par `make db` (ce que la doctrine
« une mesure ne se reconstruit pas » interdit), soit un vecteur **promu en `design`** dans
`DesignedProfiles`, ce qui lui retirerait précisément l'étiquette qui le fonde. C'est un ⚖️ à part,
et il n'appartient pas à cette task.

<a id="le-transfert-est-mesure"></a>
**⚠️ ET LE TRANSFERT REND LE RÉSULTAT INVERSE DE CE QU'ON ATTENDRAIT** (⚖️ n°2, la question qu'un
run par paire existe pour poser) : `lux-v3`, réglé sur `Lux`, **bat `fiora-v1` sur la paire de
`fiora-v1`** — 9-21 contre 7-23. Le run dédié n'est donc pas meilleur chez lui, et l'inverse n'est
pas vrai (`fiora-v1` fait 12-18 sur `Lux`, en dessous de l'aveu).

La lecture honnête est qu'**une aptitude sur huit graines ne distingue pas deux vecteurs** : `lux-v3`
a trouvé une pente plus profonde (courbe 0,125 → 0,625 contre un plateau à 0,375), et ce qu'il a
appris n'est pas propre à sa liste. C'est le contraire de ce que `#duree-cpu-36` laissait craindre
(« un vecteur réglé contre une liste n'est pas un verdict sur le jeu ») — et une mesure, pas une
conclusion : deux runs ne font pas une distribution.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-trois remesures précédentes, retournée pour
la seconde fois : rien ici ne juge le **principe** du score ni les huit lectures. Ce qui est mesuré
est **deux** vecteurs, réglés contre **deux** paires, avec **un** budget de 768 parties chacun.

<a id="duree-cpu-51"></a>
#### Ce que `add_resource` (429) y a changé — remesuré le 2026-08-31 (task-51, tranche 1)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression
attendue : ni `Lux Proving Grounds` ni `Garen Proving Grounds` ne porte l'une des dix-sept
entrantes.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | Burn Out |
|---|---|---|---|---|---|---|---|
| task-43 tranche 3 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 0 |
| task-51 tranche 1 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 0 |

Identique au chiffre près.

**La SECONDE paire est CHOISIE POUR CE QUE LE DECK JOUE**, la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` appliquée d'entrée : `Orn Power Nexus 9
Seals` porte **3 `Seal of Focus` + 3 `Seal of Insight`** au MainDeck — deux des dix-sept, un
`[Exhaust]: [Reaction] — [Add] {Domain} Power` chacune et rien d'autre. L'adversaire reste `Garen
Proving Grounds`, et le « avant » est pris sur `main` (`src/` remisé).

| `Orn Power Nexus 9 Seals` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | résolutions |
|---|---|---|---|---|---|
| avant (`src/` sur `main`) | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 242 | 1 040 | 63 (`draw` 63) |
| après (task-51 tranche 1) | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | **340** | **1 138** | 63 (`draw` 63) |

**QUATRE-VINGT-DIX-HUIT cartes jouées de plus, ZÉRO résolution d'`add_resource`, suite identique
graine par graine, même issue.** Les six Seals entrent sur le Board — leur seconde capacité (le
Gear lui-même) cessait de refuser la carte ENTIÈRE dès que son unique activation échouait à
compiler, `fromAbilities()` levant sur la première capacité refusée. Et leur `[Add]` n'est
**jamais activé** : un siège CPU n'active jamais (`FirstPlayThenFirstMovePolicy
#never-activates`), le même aveu que Ganking, Ambush, Accelerate et Deflect avant lui — la
task-38 des Gear pour une quatrième fois, mot pour mot : une carte entre, rien ne change à
l'issue, parce que ce qu'elle rend possible demande un `CardScorer` qui n'existe pas (task-44).

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-quatre remesures précédentes : rien ici ne
juge une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et il bouge du côté
attendu — un `compile()` qui refuse la carte entière sur l'échec d'UNE capacité cesse de le faire
quand cette capacité devient exécutable, même quand personne ne l'active jamais.

<a id="le-cout-optionnel-remesure"></a>
#### Ce que le « you may » de la 383.3.a y a changé — task-52, tranche 1 (2026-08-31)

**19 / 142 / 1 019 → 19 / 144 / 1 017**, et c'est la **sixième** fois qu'un refus opaque devient
des lignes nommées — mais la **première** où le mouvement s'accompagne d'entrantes.

| | avant | après |
|---|---|---|
| jouables avec effet | 19 | **19** |
| exécutables sans effet | 142 | **144** |
| refusées | 1 019 | **1 017** |
| déclencheurs neutralisés | 6 | **6** |
| `unsupported_node: cost_gated:optional` | **22** | **0** |
| listes de corpus | 74 / 81 | **76 / 83** |

**La somme se referme au chiffre près — `14 + 6 + 2 = 22`** :

| Ce qui arrive aux 22 | Combien | Détail |
|---|---|---|
| refusées **par leur nom** | **14** | `:kill` 5, `:exhaust` 3, `:composite` 2, `:burn` 1, `:discard` 1, `:disempower` 1, `:spend_buff` 1 |
| refusées **plus profond** | **6** | `unsupported_effect:play` +2, `:move` +1, `unsupported_node:create_token` +1, `targeting_effect:grant_keyword:determiner:self` +1, `:ready:determiner:each` +1 |
| **entrent** | **2** | `Icevale Archer` (unl-065-219), `Mask Mother` (ven-094-166) |

<a id="mask-mother-nentre-que-dans-la-couverture"></a>
**⚠️ ET UNE DES DEUX ENTRANTES N'ATTEINT JAMAIS CE CHEMIN, mesuré** : `Mask Mother` lit « *When you
discard **me*** », donc sa capacité devrait partir depuis le **Trash** — or `GameEvent::looksBack()`
ne concède le *look-back* qu'à `permanent_killed` (808.1.d.3) et le détecteur n'écoute que la Base,
la Legend Zone et les Battlefields. Elle **compile**, elle est **jouable**, et son « you may » est
inatteignable. C'est le cas de `Fae Dragon`/`buff_spent` sous une autre forme : une carte entre
dans la couverture sans que ce que la tranche ouvre la concerne.

`Icevale Archer` (« *When I attack, you may pay [1] to give a unit here -1 [M] this turn* ») est
donc le **seul** occupant réel, et c'est elle que `GameSessionOptionalCostTest` déroule de bout en
bout sur le chemin HTTP — désignation de la cible (355.5.b), ouverture du coût, `pay` puis
`decline`, et la Might qui baisse.

<a id="loptionnel-se-scinde"></a>
#### Ce que le « you may » NU y a changé — task-52, tranche 2 (2026-08-31)

**RIEN dans les trois colonnes** — 19 / 144 / 1 017, déclencheurs neutralisés 6, listes de corpus
76 / 83 — et c'est la **SEPTIÈME** fois qu'un refus opaque devient des lignes nommées sans qu'une
carte n'entre. `unsupported_node: optional` comptait **32 cartes** sous un seul mot et en compte
**ZÉRO**, remplacé par **onze** lignes dont la somme est 32 au chiffre près :

| ligne | cartes | ligne | cartes |
|---|---|---|---|
| `optional:play` | **7** | `optional:deal_damage` | 2 |
| `optional:move` | **6** | `optional:reveal` | 2 |
| `optional:return` | **5** | `optional:channel` | 1 |
| `optional:kill` | 3 | `optional:ready` | 1 |
| `optional:discard` | 3 | `optional:sequence` | 1 |
| | | `optional:choose` | 1 |

**Le nom est celui de l'EFFET INTERNE et pas celui de l'enveloppe**, et c'est mesuré plutôt que
choisi : une **sonde jetable** — l'`optional` rendu transparent dans `flattenInto()`, la couverture
relue, la sonde retirée, le motif de la task-37 et de la task-42 tranche 3 — dit que **30 des 32**
tomberaient de toute façon plus profond une fois l'enveloppe ouverte, leur `play`, `move`, `return`
ou `reveal` n'ayant aucun handler. Nommer l'enveloppe aurait dit « une question sans porte » de
trente cartes dont ce n'est pas le premier obstacle.

<a id="la-piste-target-est-refutee"></a>
**⚠️ ET LA PISTE QUE LE CADRAGE DONNAIT À INSTRUIRE EST RÉFUTÉE PAR LA RÈGLE, pas écartée par
prudence.** Elle proposait de répondre à un « you may » qui CIBLE par l'attente `target` avec une
porte « aucune ». La **359.3.e** s'intitule « *Handling illegal and impossible instructions* » et ne
connaît qu'un seul mécanisme — une instruction **ignorée** parce que ses cibles sont devenues
invalides (359.3.e.6, e.7), ce que la e.9 appelle le **mistargeting**. Décliner **volontairement**
est le fait opposé, et la **383.3.a.1** le dit : « *The decision of "may" … is solely whether or not
to **perform** said triggered ability* » — la décision porte sur la **capacité**, jamais sur une
cible. Une porte « aucune » ferait du mistargeting le vocabulaire d'une décision.

**Les DEUX cartes que l'enveloppe ouverte ferait entrer le confirment** : `sfd-032-221` est un
383.3.a **nu** (« *when you play me, you may kill a gear* »), donc **sans coût** — l'attente `pay`
servirait `{energy: 0, power: []}`, c'est-à-dire « *on a regardé et il ne reste rien à payer* », la
réponse exacte que `.agent/routing.md` interdit de fabriquer ; et `ogn-224-298` est un **sort**,
dont le « you may » se décide à la **résolution** (359.3.d), plus loin encore de toute attente.

**LE DIXIÈME `AwaitingKind` EST DONC UNE REMONTÉE AU DESIGN, rédigée et non implémentée** — forme
proposée, les cinq raisons pour lesquelles aucune des neuf ne sert la question, et le chiffre qu'elle
vaut (DEUX cartes sur 1 180) : `docs/tasks/task-52-les-you-may.md#remontee-dixieme-kind`.

**Où le « you may » se pose, mesuré carte par carte** : **29** des 32 sont la **première** partie de
l'Effect d'une capacité déclenchée (383.3.a, décidé à la finalisation — le moment que la tranche 1 a
ouvert), **3** vivent dans un `spell_effect` (359.3.d, décidé à la résolution), **2** en portent un
SECOND plus loin (383.3.a.3), et **1** est niché plus bas.

<a id="duree-cpu-52"></a>
#### La remesure CPU contre CPU — et il n'y a QU'UNE paire (task-52, tranches 1 ET 2)

**La paire de référence ne bouge pas d'un chiffre**, et c'est la preuve de non-régression attendue.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-51 tranche 1 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-52 tranche 1 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-52 tranche 2 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,
28,35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out. **La ligne « avant » est la valeur PUBLIÉE** et non un second passage : un chiffre du
dossier qui se reproduit au caractère près est ce qui rend le contrôle utile.

**⚠️ ET AUCUNE SECONDE PAIRE N'EST MESURABLE, ce qui EST la mesure** : ni `Icevale Archer` ni
`Mask Mother` n'est dans **aucune** des 36 listes du corpus. C'est le cas de `Fae Dragon` avec
`buff_spent` (`#duree-cpu-26`), de `combat_won` (task-40, tranche 2) et de `Captain Farron`
(`#duree-cpu-43-3`) pour la **quatrième** fois : il n'y a pas de paire à choisir, et le dire est
la mesure.

**Et même avec une liste qui la porterait, rien ne bougerait** : `declines_optional_costs` décline
toujours (⚖️ n°2), donc aucun coût optionnel n'est jamais payé dans une mesure. C'est la phrase
des vingt-cinq remesures précédentes sur un genre de question de plus — le premier chiffre que ce
coût déplacera demandera un `CardScorer`, donc la task-44.

**La tranche 2 rend le relevé au CARACTÈRE près**, et son zéro est d'une nature encore plus forte :
elle ne change **qu'une chaîne de refus** sur des cartes qui sont refusées avant comme après, donc
aucun plateau ne peut différer. C'est une preuve de non-régression qu'on aurait pu déduire, et qui
est **mesurée** parce que la déduire est exactement ce que ce dossier a payé une fois
(`#long-etait-vert-sur-un-gel`).

<a id="return-et-move-remesure"></a>
#### ET 21 ET 144 DEPUIS LE 2026-08-31 — task-53, `return` (124.1) et le `move` d'EFFET (449)

**C'est la PREMIÈRE fois depuis la task-35 que la colonne de GAUCHE bouge**, et le mouvement est
double : deux sorts entrent par un handler neuf, une unité entre par un second, et une carte
**revient au refus** parce que l'émetteur né avec le handler a cessé de la laisser inerte.

| | task-52 | task-53 |
|---|---|---|
| jouables avec effet | 19 | **21** |
| exécutables sans effet | 144 | **144** |
| refusées | 1 017 | **1 015** |
| déclencheurs neutralisés | 6 | **5** |
| `unsupported_effect` | 111 | **91** (`return` 21 → **0**, `move` 13 → **0**) |
| `targeting_effect` | 54 | **67** |
| `unsupported_node` | 256 | **259** (`create_token` 26 → 29) |
| `unsupported_field` | 14 | **15** (`channel.target` 4 → 5) |
| `unsupported_trigger` | 74 | **75** (`role:none` 19 → 20) |
| listes de corpus | 76 / 83 | **76 / 83** |

| Ce qui entre | Où | Ce qu'elle imprime |
|---|---|---|
| `Factory Recall` (sfd-135-221) | **jouable** | « *[Action] — Return a gear to its owner's hand* » |
| `Rebuke` (ogn-172-298) | **jouable** | « *Return a unit at a battlefield to its owner's hand* » |
| `Sinister Poro` (unl-137-219) | **exécutable** | « *When I attack, you may pay [1] to move an enemy unit here to its base* » — l'entrante du `move`, par le « you may » de la task-52 |

**Les deux sommes se referment au chiffre près** — `return` 21 = **5** refusées par leur FORME
(`:from:trash` 4, `:to:hand:owner:foreign_binding` 1) + **14** plus profond + **2** entrantes ;
`move` 13 = **9** par leur forme (`:to:none` 5, `:from:battlefield` 2, `:to:battlefield` 1,
`:to:base:owner:controller` 1) + **3** plus profond + **1** entrante.

<a id="returned-remesure"></a>
**ET LE QUINZIÈME ÉMETTEUR FAIT REMONTER LE COMPTE DES NEUTRALISÉS**, pour la cinquième fois après
`card_discarded`, `unit_buffed`, `became_mighty` et `move_completed` : `ReturnToHand::perform()`
crie `returned` sur le geste accompli, donc l'événement quitte `UnemittedEvent` pour `GameEvent`
(14 émetteurs → **15**, 20 verdicts → **19**) et l'unique écoutante du corpus cesse d'être inerte.

| Carte | Ce qui la refuse maintenant |
|---|---|
| `Ripper's Bay` (unl-214-219) | `unsupported_trigger: role:none` |

C'est le **cas 1** de `#grain-action` lu à l'envers, et le compte descend de **6 à 5** — la seule
ligne de ce document dont une baisse du côté « neutralisés » soit une bonne nouvelle.

<a id="return-na-aucune-game-action"></a>
**⚠️ ET `return` N'A AUCUNE GAME ACTION, donc son handler cite le FAIT.** La 454-458 ne couvre que
le **Recall** — toujours vers la Base, et la 456 dit qu'un Recall n'est **pas** un Move —, le corpus
imprime « *return it to its owner's hand* », et `EffectDictionary.json` écrit lui-même que cet effet
n'a « *no dedicated rule section of its own* ». `ExecutableEffect::Return->rule()` cite donc la
**124.1**, la règle du changement de zone qui efface dégâts, compteur, statuts et attaches — et
`ExecutableEffectTest` gagne une **exception nommée** plutôt qu'un motif relâché, pour qu'un
quinzième handler sans Game Action ait à se justifier là.

<a id="le-move-deffet-est-la-meme-machinerie"></a>
**LE `move` D'EFFET PASSE PAR `StandardMove`, ET TROIS GARDES SONT CONTOURNÉES PAR LEUR RÈGLE.**
`byInstruction()` appelle le **même** `complete()` que `perform()`, donc Contested (450),
Showdown/Combat (451-452), le Cleanup (453), les attachés (719.3.a) et le cri `move_completed` sont
**gratuits** — une seconde implémentation les aurait perdus un par un en silence. Ce qui diffère est
nommé : la 144.1 (le moment — un geste **discrétionnaire** est borné à la Main Phase, la 449 ne
borne rien), la 144.2/420.3.a (le coût — un Standard Move **épuise**, un Move d'effet non) et la
144.4 (les destinations — elle énumère ce qu'un **joueur** choisit, pas ce qu'une instruction
écrit). **La seule garde CONSERVÉE est l'origine** : l'objet doit être sur le Board (141.1.a.1).

**ZÉRO SCHÉMA NE MONTE**, et c'est le ⚖️ n°2 qui l'assure : les deux destinations ouvertes sont des
**fonctions de l'objet déplacé** — la main de son propriétaire (108.7) et la Base de son contrôleur
—, donc il n'y a rien à stocker. Un `battlefield` à Location **liée** reste refusé par son nom : sa
destination est un binding à résoudre et non une propriété de la cible.

<a id="duree-cpu-53"></a>
#### Ce que `return` et le `move` d'effet y ont changé — remesuré le 2026-08-31 (task-53)

**La paire de référence ne bouge pas d'un chiffre, et la ligne « avant » est la valeur PUBLIÉE** —
un chiffre du dossier qui se reproduit au caractère près est ce qui rend le contrôle utile.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-52 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-53 | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |

Suite identique **graine par graine** (`22,50,30,28,25,20,29,31,31,32,19,19,22,25,31,32,23,48,32,
28,35,17,21,17,19,23,25,34,24,22`), mêmes effets résolus (`draw` 129, `deal_damage` 92, `kill` 48),
0 Burn Out.

**⚠️ ET AUCUNE PAIRE NE PEUT MESURER LES TROIS ENTRANTES, ce qui EST la mesure** : ni
`Factory Recall`, ni `Rebuke`, ni `Sinister Poro` n'est dans **aucune** des 36 listes du corpus.
C'est le cas de `Fae Dragon`/`buff_spent` (`#duree-cpu-26`), de `combat_won`, de `Captain Farron`
(`#duree-cpu-43-3`) et d'`Icevale Archer` (`#duree-cpu-52`) pour la **cinquième** fois.

**LA SECONDE PAIRE MESURE DONC LA SORTANTE**, la seule des quatre cartes déplacées qu'un deck du
corpus porte : `Ripper's Bay` est dans les Battlefields de `Lux Infinite Combo` et de
`Vex Champion Deck`. Le « avant » est pris par **WIP-commit temporaire** — `git checkout HEAD~1 --
src/`, mesure, puis retour — et jamais par un `git stash` nu.

| `Lux Infinite Combo` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | résolutions | pas |
|---|---|---|---|---|---|---|
| avant | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 210 | 906 | 94 | 7 458 |
| après | 17 / 22 / **18,5** / σ1,3 | 0 / 30 | 210 | 906 | 94 | 7 458 |

Identique **graine par graine**, `draw` 89 / `deal_damage` 5 des deux côtés. C'est le résultat
attendu et il vaut d'être écrit : `Ripper's Bay` est un **Battlefield** que le montage pose, son
déclenchement était inerte avant et ne compile pas après — son changement de camp ne touche donc
aucun geste, ce qui est exactement ce qu'un retour au refus doit produire quand la carte concernée
n'était jouée par personne.

<a id="le-type-de-lobjet-borne-aussi"></a>
**⚠️ ET LES DEUX LISTES DE CORPUS NE BOUGENT PAS — 76 / 83, l'écart restant à 7 pour la QUATORZIÈME
fois — avec un motif NEUF.** Deux des trois entrantes en sont absentes pour le **paiement**
(`Rebuke` 2 Energy + 2 Power **Chaos**, `Sinister Poro` 2 + 1 Chaos, que les runes **Mind** du
balayage ne produisent pas). La troisième ne l'est pas : `Factory Recall` coûte **1 Energy et rien
d'autre**, et il vise un **GEAR** (355.8) — or les deux plateaux du balayage ne portent qu'une
**unité**. C'est la première fois qu'une carte manque à ces listes parce que le plateau qu'elles
montent ne porte pas le bon **TYPE** d'objet, et non parce qu'il est vide ou impayable.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-six remesures précédentes : rien ici ne juge
une politique. Ce qui est mesuré est le **nombre de cartes jouables**, et les cartes qu'il déplace
ne sont dans aucun deck.

<a id="duree-cpu-54"></a>
#### Ce que `[Tank]` (815) y a changé — remesuré le 2026-08-31 (task-54)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la troisième fois de ce dossier** (après `Garen, Commander`
task-43 tranche 2, et `Garen Proving Grounds` / `Zed Champion Deck` en seconde paire de la même
tranche). `Lux Proving Grounds` porte **3 `Lecturing Yordle`** au MainDeck — un `[Tank]` imprimé qui
pioche « draw 1 » à l'entrée —, vérifié AVANT de mesurer, comme le cadrage l'exigeait.

| `Lux Proving Grounds` / `Garen Proving Grounds`, `deck_plan` / `deck_plan` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-53 (publié) | 17 / 50 / **27,1** / σ7,8 | 16 / 14 | 448 | 2 173 | 36 | 269 | 12 648 |
| task-54 | 17 / 34 / **24,5** / σ5,2 | **20 / 10** | **497** | **2 326** | **57** | **335** | 12 443 |

Suite « avant » reproduite au chiffre près sur `main` (`git stash`, même base) avant de mesurer
« après ». `draw` 129 → **190** (+61 — trois `Lecturing Yordle` piochent chacun à l'entrée),
`deal_damage` 92 → **93**, `kill` 48 → **52**. Les parties raccourcissent (σ7,8 → σ5,2, max 50 → 34)
et Lux **gagne quatre parties de plus** (16-14 → 20-10) : trois unités de plus par partie en
moyenne développent son plateau plus vite, sans qu'aucune politique n'ait changé — c'est le
**nombre de cartes jouables** qui bouge, jamais une stratégie.

<a id="la-densite-de-liste-nest-pas-une-densite-de-plateau-54"></a>
**La SECONDE PAIRE est choisie sur ce que le deck JOUE**, la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` une fois de plus : `Vex Champion Deck` porte
2 `Mutated Mouser` + 2 `Vex, Mocking`, quatre Tanks au MainDeck. Son `.playbook.json` est
**périmé** (`event:unit_stunned` n'est plus apparié — un état antérieur du dépôt, sans rapport avec
cette task), donc les deux sièges tournent sous `unplayable_first_turn` plutôt que `deck_plan`,
exactement comme `riftbound:game:measure` refuse un critère qu'un deck ne peut plus courir.
L'adversaire est `Lux Proving Grounds`, qui porte le retrait (`deal_damage`, `kill`).

| `Vex Champion Deck` / `Lux Proving Grounds`, `unplayable_first_turn` / `unplayable_first_turn` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas | Burn Out |
|---|---|---|---|---|---|---|---|---|
| avant (`main`) | 17 / 72 / **37,7** / σ17,5 | **0 / 30** | 376 | 1 737 | 13 | 306 | 14 185 | **10** |
| après (task-54) | 17 / 49 / **26,5** / σ8,9 | **5 / 25** | 400 | 1 759 | **29** | 297 | 11 608 | **1** |

**C'est le plus gros déplacement d'issue du dossier après Assault/Shield** (`#duree-cpu-23`) : un
deck qui perdait ses **trente** parties en gagne **cinq**, et le mécanisme se lit dans les Burn Out
— **10 → 1**. Sans Tank, les `Mutated Mouser` et `Vex, Mocking` de Vex mouraient au premier coup
porté par le retrait de Lux (l'assignation était libre entre toutes les unités), leur plateau ne
développait jamais, et le deck s'épuisait avant d'avoir pu se battre ; avec Tank, ils absorbent les
dégâts en premier (815.1.b) et le reste de la garnison survit assez pour contester des Battlefields
— les parties se terminent désormais par les points au lieu du Burn Out, exactement ce que la 815
existe pour produire. Les choix de cible plus que doublent (13 → 29) : `Block`, `Mutated Mouser` et
`Vex, Mocking` compilent désormais et ciblent une unité amie pour lui donner Shield/Tank.

<a id="lecart-bouge-pour-la-premiere-fois"></a>
**ET L'ÉCART ENTRE LES DEUX LISTES DE CORPUS BOUGE POUR LA PREMIÈRE FOIS EN QUATORZE MESURES** —
`RiftboundPlayableCardsTest` : il valait **7** depuis la task-40 tranche 3 (dix mouvements
consécutifs sans le déplacer, `#quatre-entrent-et-les-listes-ne-bougent-pas` et les neuf qui
suivent), il vaut **8** depuis cette tranche.

| | avant | après |
|---|---|---|
| liste jouable, plateau vide | 76 | **81** |
| liste jouable, une unité au Battlefield | 83 | **89** |
| écart | 7 | **8** |

**CINQ cartes entrent des DEUX côtés** — `Sunlit Guardian`, `Lecturing Yordle`, `Mutated Mouser`,
`Towering Combatant`, `Horns of the Dragon`, des unités/gear qui ne ciblent rien — et **`Block`
entre SEUL dans la seconde** : son `grant_keyword` vise une unité (355.8), donc il n'est offert que
sur un plateau qui en porte une. C'est la deuxième fois que l'écart bouge, après le passage de 6 à
7 le 2026-08-25 (task-35, `En Garde`) — et pour la MÊME raison : une entrante qui **cible** grandit
la seconde liste sans grandir la première, quand toutes les précédentes entraient des deux côtés ou
d'aucun.

`Taric, Protector`, `Vex, Mocking` ×2 et `Eye of Twilight` ×2 n'entrent dans **aucune** des deux
listes : `Taric` reste refusé par le `[Tank]` d'une AUTRE de ses capacités (le motif qui persiste,
détail sous `#static-ability-remesure`), les quatre autres pour le motif du **paiement** —
`Vex, Mocking` demande un Power **Chaos**, `Eye of Twilight` un Power **Fury**, que les runes
**Mind** du balayage ne produisent pas (164.2.a), pour la QUINZIÈME fois.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-sept remesures précédentes : rien ici ne
juge `unplayable_first_turn` ni `first_legal_target`. Ce qui est mesuré est le **nombre de cartes
jouables** et l'effet mécanique de la 815 sur l'assignation des dégâts, jamais une stratégie.

<a id="create-token-remesure"></a>
#### ET 22 ET 165 DEPUIS LE 2026-08-31 — task-55, `create_token` (180-187, 439)

**C'est la HUITIÈME façon de bouger ces chiffres, et elle n'était dans aucune liste : un OBJET qui
n'a pas de carte.** Les sept précédentes déplaçaient ce qu'une carte *fait*, *coûte* ou *vaut* ;
celle-ci fait naître un Game Object que rien n'a joué et que personne ne tient (180.1, 439.2.b).

| | task-54 | task-55 |
|---|---|---|
| jouables avec effet | 22 | **23** |
| exécutables sans effet | 155 | **165** |
| refusées | 1 003 | **992** |
| déclencheurs neutralisés | 7 | **7** |
| `unsupported_node: create_token` | **29** | **0** |
| listes de corpus | 81 / 89 | **86 / 95** |

**LA SOMME SE REFERME AU CHIFFRE PRÈS — 29 = 12 + 6 + 11** : douze refusées **par leur nom**
(`create_token:battlefield` 3, `:destination:choice` 3, `:destination:battlefield` 2,
`:no_corpus_card:Sand Soldier` 2, `:no_corpus_card:Shadow Clone` 2), six refusées **plus profond**
(`targeting_effect: modifier:determiner:self` +2, `unsupported_keyword: temporary` +3,
`unsupported_effect: recycle` +1) et **onze entrantes**, dont **une seule** dans la première colonne.

Le vocabulaire du rapport bouge d'une ligne : `create_object` passe de « sans handler » à
**« exécutable »**, règle **439**.

<a id="create-token-compile-vers-create-object"></a>
**LE MOT-CLEF DE LA GRAMMAIRE N'EST PAS UN MOT DU MOTEUR, et c'est le ⚖️ n°2** : `create_token`
compile vers l'effet **`create_object`** qui existait déjà (439), donc **aucun mot n'entre dans le
dictionnaire**, `ExecutableEffectTest` ne gagne **aucune exception**, et il n'y a pas de troisième
`CompiledInstruction`. La 439.2.b dit qu'un objet créé « *is not played* » — il n'entre ni sur la
Chain ni par le Process of Play —, donc le pas rendu porte un `CreatedToken` à côté de l'effet et
`EffectExecutor` appelle `CreateToken::forSeat()`.

**AUCUN ÉVÉNEMENT `token_created` N'EST ÉCRIT**, mesuré avant d'écrire une ligne : **zéro** capacité
du corpus l'écoute. C'est la machinerie sans entrée que la task-04 a payée une fois, et
`EventProducer` `#vacuite` demande de **re-mesurer** cette vacuité au prochain chantier plutôt que
de la tenir pour acquise. Ce qui **est** crié l'est gratuitement : un token qui meurt passe par
`Kill`, donc `permanent_killed` part comme pour n'importe quel permanent.

<a id="lappariement-est-type-nom-might"></a>
**L'APPARIEMENT EST `type + nom + Might`, ET IL EST DÉTERMINISTE (⚖️ n°1).** La 187 écrit les
caractéristiques d'un token standard, le **corpus** fournit son identité — un `cardId` que la
projection sait décrire —, et le descripteur inline d'une carte doit donc retrouver *sa* carte token.
La clef est `strtolower(nom) | types triés | Might ?? 'none'`, et trois choses la bornent :

- **la Might ne compte que pour une UNITÉ** — un gear n'en a pas (150.4), donc l'exiger des deux
  côtés refuserait le Gold ;
- **`null` n'est PAS un joker** : un descripteur sans Might et une carte à Might 0 ne s'apparient
  que si le type dit qu'il n'y en a pas. `Reflection` (`might: null` contre une carte à `0`) le
  vérifie dans l'autre sens ;
- **un seau à plusieurs cartes rend la PREMIÈRE PAR IDENTIFIANT**, trié : `Recruit` a **quatre**
  tirages (ogn-271/272/273/274-298) et `Sprite` **deux** — un choix canonique et jamais un hasard de
  lecture de répertoire, sans quoi deux passages de `effects:coverage` pourraient ne pas rendre le
  même `cardId`.

**`Game/` NE LIT PAS LE CORPUS, et rien n'y est codé en dur** : l'appariement vit dans
`Service/GameSetup/RiftboundTokenIdentity`, qui lit `cards.normalized.json` — le compilateur reçoit
donc un `cardId` **déjà résolu**, et un descripteur sans carte est refusé **par son nom**
(`create_token:no_corpus_card:{nom}`).

<a id="le-descripteur-ecrit-letat"></a>
**⚠️ ET L'ÉTAT D'ENTRÉE NE SE DÉRIVE PAS DU TYPE — le cadrage se trompait, et c'est MESURÉ.**
L'arbitrage disait « *`entersReady` : zéro occupant dans le périmètre, pas de branche* ». Le compte
réel : **30 des 32** nœuds Gold viennent d'une carte qui imprime « *play a Gold gear token
**exhausted*** », c'est-à-dire une **184.1 en toutes lettres** — l'effet écrit un état d'entrée
**contraire** au défaut du type. Dériver de la 359.2.d (un gear entre PRÊT) aurait rendu ce Gold
tapable le tour même, donc **PLUS que la carte** : le sens non sûr que ce dossier refuse partout.

Le descripteur est donc **lu**, et `create_token:enters_ready` n'existe pas — les 13 occurrences de
`entersReady: true` (9 Sprite, 4 Reflection) butent toutes plus tôt, donc les refuser coûterait une
branche que rien n'atteint. Les deux nœuds Gold silencieux (`World Atlas`, `Cull`) vivent sous un
`repeat` refusé.

<a id="la-186-1-a-un-point-de-passage"></a>
**LA 186.1 EST ÉCRITE UNE FOIS, ET C'EST LE ⚖️ n°4** — « *a token in a Non-Board zone ceases to
exist* ». Elle vit dans `Game/Action/ZoneTransfer`, le **point de passage unique** (`moveTo` +
insertion) que `Kill`, `Discard`, `ReturnToHand` et `Recycle` adoptent : quatre handlers qui
faisaient chacun leur `moveTo()` suivi d'un `add()` en font désormais un seul appel, donc un
cinquième chemin ne peut pas oublier la règle. **« Être un token » est un fait de l'INSTANCE**
(`CardInstance::$isToken`) et jamais une relecture du corpus — `Game/` ne le lit pas.

**Un token tué ne laisse RIEN au Trash**, et c'est ce qu'un test constate dans les deux sens : la
même action sur une carte l'y range.

**LE SCHÉMA MONTE À 1.28** — `Boardgame::$tokensCreated` et `CardInstance::$isToken` —, et le
compteur est celui **du plateau** parce que la 119 exige des identifiants distincts : un compteur
par carte aurait rejoué la collision que la task-43 tranche 2 a payée
(`#la-collision-didentifiants`).

<a id="onze-entrantes-une-seule-joue"></a>
**LES ONZE ENTRANTES, ET CE QUI LES DISTINGUE** : `sfd-069-221` / `unl-222-219` (Plundering Poro),
`sfd-130-221` (Treasure Hunter), `sfd-155-221` (Honest Broker), `unl-153-219` (Carrion Dredger),
`unl-185-219` / `unl-228-219` / `unl-228-star-219` (Bloodharbor Ripper, une Legend), `ogn-275-298`
(Altar to Unity) et `sfd-220-221` (Treasure Hoard) — deux **Battlefields** que le montage pose —,
plus **`sfd-070-221` (Wages of Pain)**, le seul **sort** des onze.

**⚠️ ET LES DEUX LISTES DE CORPUS BOUGENT DE CINQ ET SIX — l'ÉCART passe de 8 à 9**, ce qui est le
**TROISIÈME** mouvement de cet écart en quinze mesures après `En Garde` (task-35, 6 → 7) et `Block`
(task-54, 7 → 8), et toujours pour la même raison : `Wages of Pain` **cible** (« *Deal 3 to a unit
at a battlefield* »), donc elle grandit la seconde liste sans grandir la première. Les cinq autres
entrantes des deux côtés sont des unités qui posent un Gold ou un Bird et ne visent rien ;
`AT_A_BATTLEFIELD_SPELLS` passe de deux à **trois** avec elle (355.10.b).

<a id="la-distribution-etait-des-noeuds"></a>
**⚠️ ET LA DISTRIBUTION DE REFUS PRÉVUE ÉTAIT UNE DISTRIBUTION DE NŒUDS, PAS DE CARTES.** Le cadrage
annonçait onze `Sprite` sous `temporary`, cinq `Reflection` et sept `Mech` sous `no_corpus_card` ;
un motif compte des **cartes**, et un refus se pose sur la **première** chose qui bloque. Mesuré :
`temporary` ne gagne que **3** cartes, et `no_corpus_card` n'apparaît que pour **`Sand Soldier`** (2)
et **`Shadow Clone`** (2) — `Reflection`, `Mech` et `Tentacle` ne s'y montrent **pas du tout**, leurs
cartes butant ailleurs. C'est le mouvement de Ganking, d'Ambush, d'Accelerate et de Deflect relu à
l'envers, pour la **sixième** fois.

**⚠️ ET LE CORPUS PORTE QUATORZE CARTES TOKEN ET NON DIX** (`classification.superTypes` contient
`token`) : les quatre oubliés du cadrage sont les tirages multiples de `Recruit` et de `Sprite`, et
c'est exactement ce qui rend l'appariement **ambigu par construction** et impose le choix canonique
ci-dessus.

<a id="determiners-remesure"></a>
#### ET 29 ET 177 DEPUIS LE 2026-09-02 — task-56, les determiners `self` (355.10.d) et `each` (355.10.d.1)

**C'est la NEUVIÈME façon de bouger ces chiffres, et c'est la première qui n'ajoute AUCUN
handler** : les huit précédentes écrivaient un émetteur, un applicateur, un artefact réparé, une
classification, un prédicat de plateau, un coût, une passive ou un objet sans carte. Celle-ci
n'apprend au compilateur qu'une chose — **désigner l'objet autrement**. Le vocabulaire du rapport
ne bouge donc d'**aucune ligne**, et c'est le contrôle qui le dit : la clef `effects` du
`--format=json` est identique au byte.

| | task-55 | task-56 |
|---|---|---|
| jouables avec effet | 23 | **29** |
| exécutables sans effet | 165 | **177** |
| refusées | 992 | **974** |
| déclencheurs neutralisés | 7 | **7** |
| `targeting_effect` | 69 | **43** |
| `unsupported_ability` | 314 | **316** |
| `unsupported_keyword` | 80 | **83** |
| `unsupported_node` | 243 | **245** |
| `unsupported_effect` | 93 | **94** |
| listes de corpus | 86 / 95 | **91 / 100** (écart **9**) |

**LA SOMME SE REFERME AU CHIFFRE PRÈS — 35 = 18 + 3 + 14** : **dix-huit** entrent (six jouables —
`Thermo Beam`, `Grand Strategem`, `Decisive Strike`, `Downwell`, `On the Hunt`, `The Ruination` —
et douze exécutables), **trois** sont refusées **par leur nom** (`deal_damage:each:zone:battlefield`)
et **quatorze** plus profond, dont huit qui changent de catégorie et six qui restent sous
`targeting_effect` **sur leur FILTRE**. Le croisement se referme aussi : `targeting_effect` perd
**26** cartes = 18 entrantes + 8 déplacées.

<a id="self-nest-pas-une-cible"></a>
**`self` COMPILE EN PAS `onSource`, ET C'EST LA FORME DE LA TASK-41 RÉUTILISÉE TELLE QUELLE**
(⚖️ n°1) : « *me* » n'est pas une cible, donc il n'y a **aucune** `requirement`, aucune attente,
aucun mistargeting — la 355.10.d dit qu'un objet « *programmatically selected … rather than
chosen* » n'en est pas une. `EffectStep` ne gagne **pas** un champ : c'est la **quatrième** façon
de désigner un objet, écrite pour Empower et qui accueille ici deux effets de plus.

**⚠️ ET LA RÈGLE CITÉE N'EST PAS CELLE DU CADRAGE.** Il nommait la **827.1.b.1**, qui dit
« *this n'est pas une cible* » **pour `[Empower]`** ; la règle générale est la **355.10.d**, et
c'est elle que `ModifierInstruction::mayNameItsSource()` cite. Le resserrement
`namesItsSource()` de la task-53 n'est **pas** défait : un `self` accompagné d'une `reference`
qui n'est ni nulle ni `role: self` reste refusé (359.3.e.14, la liaison).

**⚠️ ET DEUX EFFETS ENTRENT, LÀ OÙ LE CADRAGE EN NOMMAIT UN**, mesuré avant d'écrire :
`ready` (55 nœuds) et `buff` (18) portent la même forme que le `modifier` (103 `increase` + 49
`grant_keyword`). `deal_damage` (2 nœuds), `kill` (10) et `heal` (0) butent **plus tôt** et n'ont
donc aucune branche — la stance « aucune machinerie sans entrée » que la task-04 a payée une fois.

<a id="le-meme-evaluateur"></a>
**`each` SE LIT À LA RÉSOLUTION, PAR LE MÊME ÉVALUATEUR QUE LES CANDIDATES** (⚖️ n°2) —
`AffectedObjects`, une interface de `Game/` dont l'unique implémentation de production est
**`RiftboundTargetView`**, celle qui énumère déjà les candidates de la 355.8. C'est
`#jamais-deux-listes` appliqué à un **ensemble** plutôt qu'à une offre : la collecte des zones
(141.1.a.1), le filtre de Location (359.3.f.1) et le prédicat d'admission (355.9.b) sont
**partagés**, et deux façons de dire « quelles unités ennemies sont ici » auraient fini par ne plus
coïncider — le désaccord se lisant comme « l'instruction n'a rien fait ».

**LA SEULE DIFFÉRENCE EST UNE RÈGLE, jamais une commodité** : le budget de `[Deflect]` n'est
**pas** appliqué (`RiftboundTargetView` `#pas-taxe`), parce que la 809.1.c taxe un **ciblage** et
qu'un `each` n'en est pas un. `EffectStep` gagne donc sa **CINQUIÈME** façon de porter l'objet
affecté (`$eachRequirement`), comptée dans la somme d'exclusivité d'`assertCoherent()`.

**UN ENSEMBLE VIDE N'EST NI UN REFUS NI UNE INSTRUCTION IGNORÉE** : la 359.3.e décrit ce qui
arrive à une instruction dont les **cibles** sont devenues invalides, et un `each` n'en a aucune.
« *Deal 1 to each enemy unit* » sur un plateau sans unité ennemie fait donc **ce que le texte
dit** — rien, à personne, sans erreur. L'ordre d'application est celui du **plateau** (aucune
règle n'en impose un), et l'ensemble est **matérialisé avant d'être appliqué** : « *Kill all
gear* » retire ce qu'il vient d'énumérer.

<a id="each-zone-battlefield"></a>
**⚠️ `each:zone:battlefield` EST REFUSÉ PAR SON NOM, ET LE MOTIF EST UNE AMBIGUÏTÉ DE
L'ARTEFACT.** La **355.10.b** fait de « *all units at **a** battlefield* » un ciblage **du
battlefield** ; la 355.10.d dit qu'« *all units at battlefields* » ne cible rien. La grammaire
écrit la **même** forme dans les deux cas, donc l'accepter ferait résoudre sans désignation une
instruction que la règle fait désigner. Trois cartes, toutes en `deal_damage` — deux au pluriel
(`Flurry of Blades`, `Unchecked Power`), deux au singulier (`Firestorm`, `Bullet Time`) : le
corpus écrit les deux sens sous une seule forme, et ce qui l'ouvrira est une **grammaire**.

**ET `all` RESTE REFUSÉ PAR SON NOM**, mesuré plutôt que déduit : le corpus écrit **3** nœuds
`all` contre **161** `each`. L'assimiler aurait ouvert trois cartes sur une forme que la grammaire
distingue — la mesure décide, pas l'analogie.

<a id="les-refus-nommes-tiennent"></a>
**CE QUI RESTE REFUSÉ EST NOMMÉ ET MESURÉ, chacun avec son travail** : `determiner:up_to` **7**
cartes (355.13, une attente multi-désignation), `determiner:any` **6**, `determiner:exactly` **1**,
les `filter:*` non lus **25** (`excludes` 10, `statComparisons` 8, `namedConditions:*` 3, `tags` 2,
`domainIds` 1, `hasKeywordIds` 1), et **15** `grant_keyword:{mot}` qu'aucune famille de
`GrantableKeywords` ne connaît (`deflect` 6, `weaponmaster`/`temporary`/`quick_draw`/`accelerate`
2, `vision` 1) — le mouvement de la task-43 tranche 3.

**⚠️ ET LA PORTÉE `self` DES PASSIVES N'EST PAS ROUVERTE** : `static:target:self` compte **4**
cartes et `static:target:each:any` **5**, tête pour tête. Le refus daté de la task-43
(`#pas-la-portee-self`) tient, et c'est la borne du périmètre — cette task lit l'instruction
**EXÉCUTÉE**, jamais la passive, dont le montant dérivé serait refusé de toute façon par la
dépendance de la 478-479.

<a id="quatre-oreilles-de-plus"></a>
**ET LES AUDITEURS DE DÉSIGNATION PASSENT DE QUATRE À HUIT**, ce que le cadrage n'avait pas
prévu : `ogn-148-298` (Anivia, Primal), `sfd-020-221`/`a` (Draven, Vanquisher) et `ven-009-166`
(Baccai Reaper) écoutent `gains_attacker_designation` et **compilent** désormais. Le test daté
`#designations-sans-auditeur` de la task-40 tenait le zéro des 65 écoutantes ; il est repris pour
ce qu'il mesure réellement — combien d'entre elles compilent — et non affaibli.


<a id="duree-cpu-55"></a>
#### Ce que `create_token` y a changé — remesuré le 2026-08-31 (task-55)

**La paire de référence NE BOUGE PAS D'UN CHIFFRE, et la ligne « avant » est la valeur PUBLIÉE** de
la task-54 :

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-54 (publié) | 17 / 34 / **24,5** / σ5,2 | 20 / 10 | 497 | 2 326 | 57 | 335 | 12 443 |
| task-55 | 17 / 34 / **24,5** / σ5,2 | 20 / 10 | 497 | 2 326 | 57 | 335 | 12 443 |

Suite identique **graine par graine** (`22,31,19,28,25,34,29,27,28,30,19,19,19,27,23,28,21,20,26,
28,34,17,26,17,19,34,17,23,24,22`), mêmes effets résolus (`draw` 190, `deal_damage` 93, `kill` 52),
0 Burn Out.

**⚠️ ET `Garen Proving Grounds` PORTE POURTANT UNE ENTRANTE — `Altar to Unity` (ogn-275-298) —, donc
le zéro est MESURÉ et non attendu** : la table des effets résolus ne compte **aucun**
`create_object`. C'est exact et non étonnant : la **485.4** ne place que **DEUX** Battlefields en
Duel, et celui-là n'est pas de la partie. C'est un motif d'immobilité neuf — les vingt-huit
remesures précédentes disaient « aucun des deux decks ne porte la carte », celle-ci dit « la liste
la porte, et le mode ne la met pas sur la table ».

**LA SECONDE PAIRE EST CHOISIE SUR CE QUE LE DECK JOUE**, la leçon de
`#la-densite-de-liste-nest-pas-une-densite-de-plateau` appliquée d'entrée : les **36 listes** ont été
balayées **avant** de choisir, et `Rumble Champion Deck` est la seule à porter **trois** entrantes au
MainDeck (3 `Plundering Poro`, 2 `Wages of Pain`, 1 `Treasure Hoard`). L'adversaire est `Lux Proving
Grounds`, qui n'en porte aucune. Son `.playbook.json` est **périmé** (`event:card_played` n'est plus
apparié — un état antérieur du dépôt, sans rapport avec cette task), donc les deux sièges tournent
sous `unplayable_first_turn`, comme `Vex Champion Deck` à la task-54. L'« avant » est pris par
**WIP-commit temporaire** (`git checkout HEAD~1 -- src/`, mesure, retour) et jamais par un
`git stash` nu.

| `Rumble Champion Deck` / `Lux Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | `create_object` | pas |
|---|---|---|---|---|---|---|---|---|
| avant | 17 / 58 / **30,6** / σ11,6 | **0 / 30** | 485 | 2 062 | 49 | 452 | **0** | 13 707 |
| après | 18 / 58 / **29,4** / σ11,0 | **1 / 29** | 552 | 2 199 | 66 | 505 | **61** | 14 169 |

**Soixante et un tokens créés sur trente parties, et un deck qui perdait ses trente parties en gagne
une.** `deal_damage` 136 → **167** et les choix de cible 49 → **66** disent la seconde moitié :
`Wages of Pain` compile enfin, donc elle **vise** — le token n'est que la moitié de ce que la carte
fait, et les deux moitiés sont mêlées dans ce relevé plutôt que cachées. Les isoler demanderait une
carte qui pose un token **sans** cibler et qu'un deck du corpus joue ; il n'en existe pas.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-huit remesures précédentes : rien ici ne juge
`unplayable_first_turn`. Ce qui est mesuré est le **nombre de cartes jouables** et les objets
qu'elles posent — et **personne ne CHOISIT de créer un token**, il vient avec la carte, ce qui rend
ce relevé indépendant de toute politique pour la première fois de ce dossier.

<a id="duree-cpu-56"></a>
#### Ce que les determiners y ont changé — remesuré le 2026-09-02 (task-56)

**LA PAIRE DE RÉFÉRENCE BOUGE, et c'est la QUATRIÈME fois de ce dossier** — et pour un motif
neuf : **les DEUX listes portent une entrante**, vérifié AVANT de mesurer. `Lux Proving Grounds`
porte 2 `Lux, Illuminated` (`ogs-006-024`) et `Garen Proving Grounds` 2 `Decisive Strike`
(`ogs-024-024`), donc l'écart mesuré n'est imputable à aucun des deux sièges seul.

| `Lux Proving Grounds` / `Garen Proving Grounds` | demi-tours | victoires | cartes | taps | cibles | résolutions | pas |
|---|---|---|---|---|---|---|---|
| task-55 (publié, **reproduit**) | 17 / 34 / **24,5** / σ5,2 | 20 / 10 | 497 | 2 326 | 57 | 335 | 12 443 |
| task-56 | 17 / 34 / **23,5** / σ4,5 | **21 / 9** | **506** | **2 433** | **55** | **349** | 12 378 |

`draw` 190 → **186**, `deal_damage` 93 → **91**, `kill` 52 → **50**, et une **quatrième ligne
apparaît** — `modifier:might:increase:this_turn` **0 → 22**, c'est-à-dire `Decisive Strike`, la
seule des deux entrantes qui exécute quelque chose. 0 Burn Out des deux côtés.

`22,31,19,28,25,34,29,27,28,30,19,19,19,27,23,28,21,20,26,28,34,17,26,17,19,34,17,23,24,22`
→ `22,18,19,28,25,21,29,27,28,19,19,19,19,27,23,28,23,20,26,28,34,17,26,17,25,32,17,23,24,22`

**SIX graines sur trente changent de longueur** (2, 6, 10, 17, 25, 26), vingt-quatre sont
identiques, et **une partie change de gagnant**. La ligne « avant » est la valeur **PUBLIÉE** de la
task-55 et elle a été **reproduite au chiffre près** — c'est ce qui rend le contrôle utile.

<a id="la-seconde-paire-est-choisie-sur-ce-quun-deck-joue-56"></a>
**LA SECONDE PAIRE EST CHOISIE SUR CE QUE LE DECK JOUE**, et les **36 listes** ont été balayées
**avant** de choisir — la leçon de `#la-densite-de-liste-nest-pas-une-densite-de-plateau`
appliquée d'entrée. Six listes seulement portent une entrante au MainDeck, et
`Teemo Turbo Tempo` en est la plus dense avec **trois `Teemo, Scout`** (`ogn-197-298`, un
`modifier:determiner:self` déclenché). L'adversaire est `Zed Champion Deck`, qui n'en porte
**aucune**. Le « avant » est pris par **WIP-commit temporaire** (`git checkout HEAD~1 -- src/
config/services.yaml`, mesure, retour) et jamais par un `git stash` nu.

| `Teemo Turbo Tempo` / `Zed Champion Deck` | demi-tours | victoires | cartes | taps | résolutions | `modifier` | choix 422.1.a |
|---|---|---|---|---|---|---|---|
| avant | 17 / 40 / **23,8** / σ6,7 | **15 / 15** | 183 | 696 | 174 | **0** | 92 |
| après | 17 / 40 / **21,5** / σ5,6 | **16 / 14** | **218** | **742** | **215** | **47** | 87 |

**QUARANTE-SEPT résolutions de `modifier:might:increase:this_turn` là où il n'y en avait aucune**,
et **onze graines sur trente** changent de longueur (1, 2, 4, 10, 11, 13, 17, 20, 22, 28, 30).
C'est un `self` qui s'exécute : `Teemo, Scout` se donne sa propre Might, donc l'unité survit à ce
qui la tuait et le deck cesse de subir — les parties raccourcissent (23,8 → 21,5) et l'écart-type
descend, ce qui est le sens attendu d'un camp qui développe.

**⚠️ ET LES DEUX MOITIÉS SONT SÉPARABLES ICI, ce qui est rare** : `Teemo, Scout` entre dans la
**seconde** colonne (elle n'exécute rien à la pose) et ce qu'elle résout est un `self` **déclenché**
— aucune cible n'est désignée de toute la mesure (`Choix de cible` reste à **0** des deux côtés).
C'est la première remesure de ce dossier où un `determiner` déplace une partie **sans qu'aucune
désignation n'ait lieu**.

**Ce que ça ne dit PAS**, et c'est la phrase des vingt-neuf remesures précédentes : rien ici ne
juge une politique. Ce qui est mesuré est le **nombre de cartes jouables** et ce qu'un `self`
applique — et **personne ne CHOISIT** un `self` ni un `each` : ils viennent avec l'instruction, ce
qui rend ces deux relevés indépendants de toute politique pour la seconde fois après la task-55.

<a id="temporary-remesure"></a>
#### Ce que `[Temporary]` (816) a déplacé — remesuré le 2026-09-03 (task-57)

**`riftbound:effects:coverage` rend 29 / 177 / 974 → 31 / 180 / 969**, `inert` **SEPT INCHANGÉ**
(`unit_stunned` ×6, `card_seen_while_looking` ×1), listes de corpus **91 / 100 → 92 / 101**
(l'ÉCART reste **9**, pour la dix-septième mesure). `GameEvent` passe de **16 à 17** émetteurs et
`UnemittedEvent` perd `beginning_phase_started`.

**LES DEUX SOMMES SE REFERMENT AU CHIFFRE PRÈS**, et c'est ce que le cadrage demandait :

| Somme | Total | Entrantes | Refusées PAR LEUR NOM | Refusées PLUS PROFOND |
|---|---|---|---|---|
| le mot-clef (`temporary` 9 + `grant_keyword:temporary` 2) | **11** | **4** | 0 | **7** |
| l'événement (`unemitted_event: beginning_phase_started`) | **9** | **1** | 0 | **8** |

Les quatre entrantes du mot-clef : `ogn-180-298` (Fading Memories) et `unl-070-219` (Turn to Dust)
**jouables**, `ogn-274-298` (Sprite) et `unl-t07` **exécutables** — les deux dernières sont des
cartes TOKEN, donc aucune main ne les tient. Sur les sept refusées plus profond, **six** changent
de catégorie et **une** — `sfd-104-221` — tombe sous `unsupported_keyword: grant_keyword:deflect`,
c'est-à-dire un AUTRE mot-clef de son propre texte : le mouvement de Ganking, d'Ambush,
d'Accelerate, de Deflect et de Tank pour la **sixième** fois.

L'entrante de l'événement est `unl-084-219` (Sprite Queen), **exécutable**.

**AUCUNE CARTE NE RETOURNE AU REFUS**, ce qui distingue cet émetteur des cinq précédents : les
neuf écoutantes de `beginning_phase_started` n'étaient pas comptées **inertes** — elles étaient
refusées sous `unemitted_event`, donc leur cri les fait ENTRER au lieu de les rendre. C'est
pourquoi `inert` ne bouge pas d'un cran, là où `became_mighty` (task-25) et `returned` (task-53)
faisaient remonter la troisième colonne.

**LE MOT-CLEF EST LA CINQUIÈME FAMILLE DE `GrantableKeyword`**, après Might (807/814), Move (810),
Play (822) et Assignment (815) — et la première nommée par sa **NATURE** plutôt que par ce qu'elle
modifie : la 816.1 en fait un *Triggered Ability keyword*, donc il ne modifie **rien** et fait
PARTIR une capacité (383). Les trois lecteurs du registre l'ont reçue **sans qu'aucun ne bouge
d'une ligne**, pour la seconde fois consécutive après `AssignmentKeyword`.

**LA CAPACITÉ EST SYNTHÉTISÉE PAR LE MOTEUR ET N'EST DANS AUCUN ARTEFACT** (816.1.b), et c'est ce
qui a coûté le champ de schéma : sur les 15 porteuses, **7 impriment** le mot-clef (dont deux
tokens) et **8 l'accordent** par un `grant_keyword` en couche Ability — un Temporary accordé, ou
porté par un token, n'a **aucune** capacité à lire. `ChainItem::$sourceKeyword` et
`PendingTrigger::$keyword` portent donc « c'est le MOT-CLEF qui écrit cette capacité », et
`abilityIndex` devient nullable : il n'y a **aucune liste** où compter un rang. Un troisième
`AbilitySection` aurait été le geste évident et il est FAUX — l'artefact n'en porte que deux.

<a id="duree-cpu-57"></a>
#### La remesure CPU contre CPU — 2026-09-03 (task-57)

**LA PAIRE DE RÉFÉRENCE NE BOUGE PAS D'UN CHIFFRE**, graine par graine :

| `Lux Proving Grounds` / `Garen Proving Grounds`, 30 graines | demi-tours | victoires | pas | cartes | taps | cibles | résolutions |
|---|---|---|---|---|---|---|---|
| avant (`main` `e67d6b8`) | 17 / 34 / 23,5 / σ 4,5 | 21 – 9 | 12 378 | 506 | 2 433 | 55 | 349 |
| après | 17 / 34 / 23,5 / σ 4,5 | 21 – 9 | 12 378 | 506 | 2 433 | 55 | 349 |

Le motif est **structurel et non chanceux** : aucune des deux listes ne porte une des 15 porteuses
du mot-clef ni un créateur de Sprite, donc rien de cette task ne peut y partir. C'est le cas de
`Fae Dragon`, de `combat_won`, de `Captain Farron` et d'`Icevale Archer` pour la **sixième** fois.

**LA SECONDE PAIRE A DONC ÉTÉ CHOISIE SUR CE QUE LE DECK JOUE**, en balayant les 36 listes contre
les porteuses : `Jayce Aurora Blue 1` (3 × Turn to Dust, 1 × Sprite Queen, 2 × Sprite Burst) contre
`Garen Proving Grounds`.

| 30 graines | demi-tours | victoires | pas | cartes | taps | résolutions |
|---|---|---|---|---|---|---|
| avant | 17 / 22 / 18,5 / σ 1,3 | 0 – 30 | 6 515 | 143 | 652 | **0** |
| après | 17 / 23 / 18,7 / σ 1,6 | **1 – 29** | 6 839 | 154 | 734 | **11** (`create_object` 10, `deal_damage` 1) |

**Trois graines sur trente diffèrent** (3, 11, 18), et le siège 0 gagne sa **première** partie de
cette paire. Les résolutions passent de **zéro à onze** : c'est la première fois que ce deck
exécute quoi que ce soit.

<a id="le-sprite-meurt-avant-son-tour"></a>
**⚠️ ET LE NOMBRE DE KILL PAR TEMPORARY EST ZÉRO — la cause est MESURÉE et non supposée.** Le
cadrage demandait de le publier, zéro compris ; le publier sans son motif aurait laissé croire à un
émetteur muet, ce qu'il n'est pas.

Trois sondes, dans l'ordre où elles ont été faites :

- **`Jayce` / `Garen`, 30 graines** : `create_object` 10, **aucune** ligne `kill` ;
- **`Jayce` / `Lux`, 60 graines** : `create_object` 24 et `kill` **74** — et ces 74 ne sont PAS des
  Temporary : la paire de référence porte **déjà `kill` 50 AVANT** la task, donc ce sont les sorts
  de Lux. Une colonne qui monte n'est pas une colonne qu'on a fait monter ;
- **la base de mesure, interrogée directement** : **34** sessions portent un Sprite
  (`t0:ogn-274-298`, la carte qui IMPRIME le mot-clef). Sur le dernier instantané où le token
  existe encore, **22 sur 34** portent une désignation de Combat **et** des dégâts (`damage: 4` sur
  `lastObservedMight: 3`), et **33 sur 34** disparaissent en phase **MAIN** — jamais à une
  Beginning Phase.

Le Sprite naît à la Base, `first_play_then_first_move` le mène à un Battlefield **le tour même**,
et le Combat le tue par la 323.5 (dégâts létaux) avant que la Beginning Phase de son contrôleur
n'arrive. **Ce qui borne cette mesure est la POLITIQUE CPU et non le corpus**, pour la neuvième
fois du dossier — et c'est le pendant exact de `#never-activates` : un aveu nommé déplace un
chiffre qu'aucune règle ne déplace.

**LES LOTS `order_triggers` VALENT ZÉRO EUX AUSSI**, et pour la même raison : deux Temporary d'un
même siège au même Beginning Phase demandent deux tokens **vivants** en même temps, ce que la
phrase ci-dessus rend impossible. Le producteur RÉEL que le cadrage espérait n'est donc pas
atteint par une partie CPU — il l'est par le chemin HTTP, où `GameSessionTemporaryTest` monte deux
Temporary d'un même siège et constate l'attente.

**Ce que ça ne dit PAS**, et c'est la phrase des trente remesures précédentes : rien ici ne juge une
politique. Ce qui est mesuré est le nombre de cartes jouables et ce qu'un `[Temporary]` tue — jamais
qu'il soit bon de créer un Sprite.
