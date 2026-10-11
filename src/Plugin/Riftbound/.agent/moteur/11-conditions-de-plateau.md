# Moteur Riftbound — Conditions de plateau, de déclenchée et de passive

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 1403 à 1549 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="compter-comparer-exister"></a>
### Une condition de plateau COMPTE, COMPARE, CONSTATE — ou QUALIFIE un objet LIÉ (task-84, task-127)

**Une existence EST un compte `≥ 1`**, et c'est ce que le partage d'un seul balayage rend vrai par
construction : {@see UnitExists} et {@see CountMatches} décrivent leur population par le **même**
`TargetRequirement` et la balaient par le **même** `BoardPopulation`. Deux définitions de « ce que la
contrainte atteint » auraient divergé au premier champ ajouté à la contrainte.

**Les RUNES se comptent par ce balayage-là**, sans prédicat de zone : une rune channelée vit à la
**Base** (431.1), donc « *if you control 7 or more runes* » est un `cardTypeIds: ['rune']` comme un
autre. Mesuré plutôt que supposé — `rune` est une classification du corpus au même titre qu'`unit`.

**Ce qu'une comparaison sait lire est BORNÉ par la 478**, et c'est la seule borne de cette famille
qui soit une règle plutôt qu'un lecteur manquant :

| Ce que la condition lit | Qui peut la porter | Pourquoi |
|---|---|---|
| une **existence** ou un **compte** (355.9) | un `conditional`, une passive, un modificateur de coût, **une DÉCLENCHÉE** | le Board seul répond ; un seul lecteur sert les quatre |
| `hand_size` (108.7) | un `conditional` et une **déclenchée** | rien ne l'interdirait à une passive — mais aucune carte ne la porte, et un chemin qu'aucune carte n'exerce n'entre pas |
| la **Might sommée** (142.4.b) | un `conditional` et une **déclenchée** | `LayersResolver::friendlyGrants()` ne demande AUCUNE Might résolue, exprès : une condition de passive qui en lirait une relancerait le point fixe de la **478** sur lui-même |
| **DEUX comptes confrontés** (355.9, 740.1.a) | les quatre | « *fewer runes than an opponent* » — deux populations décrites par le même `TargetRequirement`, balayées par le même `BoardPopulation`, lues relativement au **même** siège ({@see \App\Plugin\Riftbound\Game\Effect\Condition\CountsCompare} `#un-seul-siege`) |
| une **RESSOURCE dépensée ce tour** (445.1, 356.7) | un `conditional`, une **DÉCLENCHÉE** et une **PASSIVE** | « *if you've spent [4] or more to play a spell this turn* » — une SOMME sur le registre du tour (1.35) des faits `card_played` du siège, jamais un compteur de plus ({@see \App\Plugin\Riftbound\Game\Effect\Condition\ResourceSpentThisTurn}, task-131). Elle ne lit **aucune Might**, donc elle ne relance pas le point fixe de la 478 — c'est ce qui l'autorise sur une passive, là où `hand_size` et la Might sommée restent dehors. Seul le cri d'un **SORT** porte l'Energy payée (420.4.a, un permanent crie à la POSE), donc « *to play a spell* » est tenu par la règle et non par une lecture de type ; un `activityCardTypeIds` autre refuse par son nom |
| l'**EXISTENCE d'un fait du tour** (383.1.b) | une **PASSIVE** et un modificateur de coût | « *If you've discarded a card this turn* » (`Raging Soul`) et la condition d'un `[Legion]` (812.1.c) — le registre du tour du CONTRÔLEUR, lu par {@see \App\Plugin\Riftbound\Service\GameSetup\TurnHistoryConditionShape} (task-144). Aucune Might, donc la 478 ne la borne pas ; un `conditional` d'effet ne la lit PAS, aucun occupant ne l'a demandé |
| l'**ORIGINE d'un acte de jeu** (420.1.a) | un modificateur de coût **seul** | « *I cost [2] less to play from anywhere other than your hand* » ne pose aucune question au plateau : elle porte sur l'acte en cours, que seul le site du Total Cost connaît — donc ce n'est **pas** un `BoardPredicate` mais un champ à part de `CostModifier` ({@see \App\Plugin\Riftbound\Game\Play\PlayOriginRequirement} `#pas-un-boardpredicate`) |

<a id="une-carte-face-cachee"></a>
**ET UNE EXISTENCE PEUT PORTER SUR UNE FACEDOWN ZONE** (107.3.c, task-149) : « *if you control a
facedown card at a battlefield* » (`Mushroom Pouch`) n'est pas une population du Board — une Facedown
Zone n'est pas une Location (107.3.e), donc `BoardPopulation` ne la balaie pas. Ce qui répond est un
prédicat à lui, {@see \App\Plugin\Riftbound\Game\Effect\Condition\ControlsAFacedownCard} — le troisième
qui interroge une CASE après `OpponentControlsABattlefield` (190.2) —, et « contrôler une carte face
cachée » se **dérive** de la 107.3.c : seul le contrôleur d'un lieu peut y cacher, donc une Facedown
Zone non vide d'un Battlefield que tu contrôles EST une carte que tu contrôles. Rien n'est stocké.
Toute autre forme refuse par son nom (`facedown:{champ}`), zéro occupant chacune : un camp ennemi
demanderait de lire une carte PRIVÉE (107.3.f). Remesures : [task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#mesures).

<a id="une-condition-se-compose"></a>
**ET UNE CONDITION SE COMPOSE — `not`, `and`, `or`** (task-131, ⚖️ n°2 option A). « *While I'm
attacking **or** defending alone, I have +2 [M]* » (`Wielder of Water`, l'exemple que la 364.3.a
cite mot pour mot) est un `and` dont le premier membre est un `or`, et rien n'est écrit pour lui :
{@see \App\Plugin\Riftbound\Game\Effect\Condition\AllOf} et son jumeau `AnyOf` **composent** des
prédicats qui existaient — la désignation de la 323.2 par `SubjectHasState`, la 740.2.a par
`UnitIsAlone` —, donc le dictionnaire fermé des lectures de plateau ne gagne **aucune** entrée.

**Une branche illisible refuse la composition ENTIÈRE sous SON PROPRE NOM** : ce qui manque à un
« et » est ce qui manque à l'une de ses moitiés, et un refus qui dirait « and » enverrait chercher
un travail qui n'existe pas.

**`UnitIsAlone` lit la couche 0 quand une PASSIVE l'interroge** : il ne demande que « est-ce une
Unit ? », et le redemander au `UnitMight` du moteur depuis une passive relancerait le point fixe de
la 478 sur lui-même — une fois par unité et par Cleanup.

<a id="une-condition-de-passive-porte-sur-le-visite"></a>
**ET LA CONDITION D'UNE PASSIVE PEUT PARLER DE L'OBJET VISÉ** (363, task-131) : « *While a friendly
unit defends alone, **it** gets +2 [M]* » (`Wuju Bladesman`) pose la question une fois par
DESTINATAIRE, là où les six formes d'avant la posaient une fois par passive. La grammaire lie les
deux moitiés par un `bindingId` — la condition le déclare, le modificateur y renvoie —, donc la
**population** se lit sur la déclaration et jamais sur le renvoi. Rien n'est stocké
(`FriendlyGrant::$conditionOnTarget` est relu à chaque passe du point fixe) et **aucun schéma ne
monte**.

**Une population des DEUX camps compte « *alone* » au siège de l'unité visée** (740.2.a, task-187 —
`Forbidding Waste`, « *While a unit here is defending alone, it has -2 [M]* » : `UnitIsAlone` `#ami-du-sujet`,
`FriendlyGrant::$anySide` sur une liaison). **Ce qui reste refusé porte son nom** : le POWER dépensé (`condition:resource_spent:power` — la charge utile de la 1.42 ne le porte
pas, et une clef de plus ne suffirait PAS : `Sivir, Mercenary` compte TOUT ce qui a été payé,
permanents compris, dont le cri ne porte rien). Somme close des neuf et remesures :
[task-131](../../../../../docs/tasks/task-131-deux-conditions-de-passive.md#mesures).

<a id="un-objet-lie-satisfait-un-filtre"></a>
**UN OBJET LIÉ SATISFAIT-IL CE FILTRE ?** — le QUATRIÈME genre (359.3.e.14, 355.9, task-127).
« *If it's a gear, draw it. Otherwise, recycle it* » et « *If it **was** an enemy unit…* » ne
balaient rien : ils prennent l'objet qu'un pas ANTÉRIEUR a nommé et lui posent les questions d'une
contrainte de ciblage ({@see \App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectMatches}).

**Le lecteur est celui d'une POPULATION et jamais celui d'un CIBLAGE** : `BoardPopulation::
admitsOne()` est le corps d'`admits()`, donc « ce que cette contrainte atteint » garde une
définition unique — et ce n'est **pas** `RiftboundTargetView::admits()`, qui vérifie le surcoût d'un
`[Deflect]` (809.1.c) et l'Untargetability (757-758) : une condition n'achète rien et ne désigne
personne, la borne que `#letat-dun-objet` pose déjà pour une existence.

**L'objet est HORS du Board dans les deux cas du corpus, et c'est le cas normal** : la carte
**révélée** (425.1.a.2 — elle n'a quitté aucune zone, donc « elle » se RELIT au dessus du Main Deck
et n'est dans aucune table de cibles) et la cible qu'un `kill` vient d'envoyer au Trash (`Blood
Money`). Ce qui est lisible là est ce que le corpus imprime et le **contrôleur**, qui SURVIT au
changement de zone (189, la lecture de la task-80) — un état binaire, lui, tombe (124.1).

**Rien n'est stocké et aucun schéma ne monte** : le sujet est un **RANG** comme partout dans ce
dossier, et le filtre se relit de l'artefact à chaque exécution.

**Ce qui reste refusé porte son nom** : un `of.role` qui n'est pas une liaison, une référence en
AVANT (`matches_filter:unbound` — la 359.3.e.14 dit « *earlier* »), un filtre vide, et six champs
qu'un objet déjà nommé ne peut pas porter (une NÉGATION, un mot-clef imprimé, une Might au moment du
fait, une RELATION à un second objet). Somme close des dix et remesures :
[task-127](../../../../../docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md#mesures).

<a id="si-ca-la-tue"></a>
**« *IF THIS KILLS IT* » LIT LES LETHAL DAMAGE DE L'OBJET LIÉ, PAS SA MORT** (323.4, 359.3.e.14,
task-144). La 321 interdit le Cleanup pendant la résolution : au rang qui suit « *Deal 3 to a unit* »
(`Disintegrate`), l'unité est encore sur le Board avec ses dégâts marqués. Ce qui se lit est donc la
**condition** de la 323.4 — des dégâts non nuls qui atteignent la Might COURANTE (142.4.b) —, par
{@see \App\Plugin\Riftbound\Game\Effect\Condition\BoundObjectHasLethalDamage} sur le RANG du pas
qui a frappé.

**UN SEUL LECTEUR POUR « TUÉ »** : {@see \App\Plugin\Riftbound\Game\Cleanup\LethalDamage}
`#un-seul-lecteur` est la définition que le Cleanup inventorie aussi (323.3) — deux copies auraient
fait deux définitions. **Un Replacement de mort ne change rien à la lecture** (359.3.e.14.b) : ce que
le Cleanup fera de l'unité arrive après la résolution entière.

**La grammaire écrit la phrase en existence NIÉE de l'objet lié** et le compilateur la lit ainsi
champ par champ (`RiftboundEffectCompiler` `#si-ca-la-tue`) ; une existence d'objet lié qui dirait
autre chose — non niée, filtrée, à une zone — garde le refus `conditional:existence:reference`, zéro
occupant. **`Smite` ne passait par là que par une collision de grammaire** : « *If it would die this
turn, banish it instead* » produisait le MÊME nœud byte pour byte ; elle est désormais le Replacement
retardé qu'elle imprime (`07-etat-dentree-replacement-retardees.md#le-replacement-retarde`). Somme
close et remesures : [task-144](../../../../../docs/tasks/task-144-si-ca-la-tue-le-cout-de-la-defaussee-legion-en-remise-et-en-activee-hidden-here-et-la-revelation-dun-autre-deck.md#mesures).

<a id="une-defausse-sans-cible"></a>
**ET UNE DÉFAUSSE SANS CLAUSE EST CELLE DU CONTRÔLEUR** (423.1, 412.1, task-127) : « *Discard 2* »
n'écrit aucun `target`, et il n'y a rien à y lire — la 423.1 dit « *from **their** hand* » et la
412.1 nomme le responsable. Un `target` absent **EST** le contrôleur, comme un `source` absent est la
carte. « *Each player discards **their hand*** » est la TROISIÈME forme du geste, à côté du
« *Discard X* » de la 423.5 et de la carte déjà désignée de la 425.3.a : la main est l'**objet** de
l'action et non un montant, donc elle ne porte aucun nombre et **ne suspend pas** — la 423.1.a donne
le choix *desquelles*, et « toutes » n'en laisse aucun. **Faire choisir DEUX sièges au même rang
reste refusé par son nom** (`discard.source:each_player:chooses`) : un arrêt de résolution porte UN
siège et UN rang.

<a id="la-condition-dune-declenchee"></a>
**LA CONDITION D'UNE DÉCLENCHÉE SE LIT À LA DÉTECTION** (383.2.a, task-118, ⚖️ n°1 option A) : la
règle fait d'un « *While I'm at a battlefield, …* » une partie de la **Condition de déclenchement**,
donc une déclenchée dont la condition est fausse **ne part pas** — elle n'est pas posée sur la Chain
puis retirée par la 383.3.a.2. Le contrôle est posé au même endroit que le statut Empowered (828.1.c)
et que la Legion (812.1.c), et pour la même raison : ce qui est gardé n'est pas l'événement mais
l'**oreille** ({@see \App\Plugin\Riftbound\Service\GameSetup\TriggerListener} `#la-condition`).

**Le prédicat est un `BoardPredicate` de la task-84**, lu par les mêmes trois lecteurs de forme que
les trois autres familles — et l'aiguilleur est à lui
({@see \App\Plugin\Riftbound\Service\GameSetup\TriggerConditionShape} `#pourquoi-un-quatrieme-aiguillage`) :
ce qui change d'un appelant à l'autre n'est pas la grammaire mais la **liste des formes qu'il a le
droit de lire**, et une déclenchée peut lire une comparaison là où une passive ne le peut pas (la
478 n'a rien à protéger après le Cleanup). **Rien n'est stocké** : la condition se relit à chaque
fait, comme celle d'une passive se relit à chaque calcul.

**Elle porte sur la Condition ENTIÈRE, clauses comprises** (`#une-condition-n-clauses`) : une carte à
deux clauses n'en porte qu'UNE, et le détecteur la pose avant de poser la moindre question de clause.

**Le motif opaque `unsupported_trigger: condition` — 6 cartes sous un mot — disparaît**, et ce qui
reste porte son nom : `condition:logical:and`,
`condition:named:{id}`. Somme close des douze, les trois entrantes et remesures CPU :
[task-118](../../../../../docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md#mesures).

<a id="une-passive-a-deux-endroits-ou-ecrire-sa-condition"></a>
**ET UNE PASSIVE ÉCRIT SA CONDITION À DEUX ENDROITS** (363, task-118, ⚖️ n°2 option A) : sur la
capacité (« *While I'm at a battlefield, …* ») **ou dans un nœud `conditional` de son modificateur**
(« *…. If I'm [Empowered], they have +2 instead* »). Les deux disent la même chose au règlement, donc
un seul lecteur les déballe
({@see \App\Plugin\Riftbound\Service\GameSetup\ConditionalPassiveShape} `#deux-endroits-une-condition`)
et chaque appelant pose ensuite le prédicat là où il posait déjà celui de la tête.

**Un « *… instead* » devient DEUX accords que rien ne peut satisfaire ensemble** — le premier sous la
négation de la condition, le second sous elle —, donc `Rage Amplifier` donne +1 ou +2 et **jamais
+3**, sans un champ de plus sur `FriendlyGrant` et **sans qu'aucun schéma monte** : les deux
conditions se relisent à chaque passe du point fixe (478), et `[Empowered]` est un champ stocké
(1.26) et non une Might.

**Ce qui reste refusé porte son nom** : `static:cost_modifier:condition:existence` (`Keeper of Law`,
dont la grammaire PERD le « *with exactly two units there* » — la lire appliquerait la remise dès
qu'un lieu est contrôlé, c'est-à-dire **plus** que la carte ; ce qui la débloquerait est la
GRAMMAIRE et non un compte par lieu). **`static:condition:comparison` et `static:condition:logical:and`
ont disparu avec la task-131** — un cumul sur le tour et une conjonction se lisent
(`#compter-comparer-exister`) —, et ce qu'ils recouvraient porte désormais son propre nom :
`condition:resource_spent:power` (`Sivir, Mercenary` ×2), `condition:named:is_attacker:subject` (`Symbol of the Solari`, dont la
désignation porte sur un JOUEUR avant même que la 740.3.a et son Replacement de fin de Combat ne
soient atteints) et `static:cost_gated` (`Jhin, Meticulous Killer` ×2, un coût alternatif
CONDITIONNEL — 829 n'a qu'une valeur et aucune condition).

<a id="letat-dune-cible"></a>
**L'ÉTAT D'UNE CIBLE, LU À LA RÉSOLUTION** (424, 359.3.e.14, task-157 — `Solari Chief` : « *If it is
stunned, kill it. Otherwise, stun it* »). Un état binaire nommé sur un rang désigné compile en
`SubjectHasState` + `subjectStep` (`RiftboundEffectCompiler` `#letat-dune-cible`) ; une cible partie ne
porte plus d'état (359.3.e.12) et la branche `else` vise un objet absent, donc elle est ignorée.

<a id="le-sujet-est-la-source"></a>
**UN PRÉDICAT DE SOURCE DANS UNE BRANCHE REÇOIT LA SOURCE** (359.3.f.1, task-157 — `Peak Guardian` :
« *Then, if I am at a battlefield, buff all other friendly units there* »). `ConditionalInstruction`
`#le-sujet-est-la-source` : sans ce champ, la condition répondait non par construction. « *there* » est
déjà borné par `is_at_my_battlefield`, donc l'ensemble ne pose aucune question de lieu. Mesure : [task-157](../../../../../docs/tasks/task-157-facebreaker-siphon-power-showstopper-stormbringer-imperial-decree-peak-guardian-solari-chief-symbol-of-the-solari-et-vanguard-helm.md#mesures).

<a id="la-note-de-depart"></a>
**UNE CONDITION DE DEATHKNELL SE LIT SUR LA NOTE PRISE À LA MORT** (808.1.d.3, 740.2.a, 707, task-165 — `Lonely
Poro` : « *If I died alone, draw 1* » ; `Unsung Hero` : « *If I was [Mighty], draw 2* »). `DepartureNote` note la
Might courante (710) et la solitude de l'unité AVANT le déplacement, sur la charge utile du `permanent_killed`
(`might`, `alone`, schéma 1.69, [ADR 0100](../../../../../docs/adr/0100-schema-1-69-la-note-prise-au-depart.md)) ;
`DepartureNoteConditionShape` lit ces deux formes en `NotedAtDeparture`, toute autre garde `conditional:look_back`.
Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="la-might-du-rang-parti"></a>
**« *KILL A UNIT. THEN, IF IT HAD 3 [M] OR LESS* » SE LIT SUR LA MIGHT NOTÉE AU RANG DU DÉPART** (808.1.d.3, 710,
359.3.e.12, task-203 — `Death from Below`). Une comparaison de Might sur un rang lié qui tue ou bannit son objet devient
`SubjectNotedMightIs` ; l'exécuteur note la Might avant ce rang, sur l'item qui résout, pour les seuls rangs qu'une
condition relit (`EffectExecutor` `#la-might-notee-avant-le-depart`) ; tout autre rang garde
`conditional:comparison:stat:might:target_binding`. Mesure : [task-203](../../../../../docs/tasks/task-203-death-from-below-et-dancing-grenade-la-lecture-litterale.md#mesures).

<a id="equipe"></a>
**« *IF IT'S EQUIPPED* » SE LIT SUR UN RANG DÉSIGNÉ** (818.3, task-165 — `Azir, Ascendant`) : `BoundObjectIsEquipped`,
un état dérivé des cartes attachées de l'instant et de leur tag. Sous « *you may attach one of its Equipment to me* »
la condition est la population de l'attache (`10-ciblage.md#attache-au-designe`). Mesure : [task-165](../../../../../docs/tasks/task-165-lonely-poro-royal-entourage-emperors-divide-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-power-du-tour"></a>
**« *IF YOU'VE SPENT AT LEAST [A][A] THIS TURN* » LIT LE COMPTE DU JOUEUR** (445.1, 364.3.a, 167, task-168, schéma
1.72, [ADR 0106](../../../../../docs/adr/0106-schema-1-72-le-power-depense-ce-tour.md) — `Sivir, Mercenary`).
`Player::$powerSpentThisTurn` est tenu par le seul geste qui paie du Power (`spendPowerFor()`) et remis à zéro avec le
registre du tour ; `PowerSpentThisTurn` le lit sans lire de Might. Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-fait-du-tour"></a>
**UNE CONDITION D'USAGE PEUT LIRE LE REGISTRE DU TOUR** (377.2.b, 420.4.b, 355.6, task-170 — `Emperor of the Sands`,
`Prodigal Explorer`) : `ActivationRestriction::TurnHistory` porte un prédicat (`EventOccurredThisTurn`
`#un-fait-du-siege`) posé à l'offre. Une carte jouée se lit à sa FINALISATION ; un choix se compte par cible, borné à
la sorte de l'item qui a choisi (le fait `cause_unit`, schéma 1.74). Mesure : [task-170](../../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="while-you-control-this-battlefield"></a>
**« *WHILE YOU CONTROL THIS BATTLEFIELD* » EST LA 190.6, DÉJÀ PORTÉE PAR LA RÈGLE** (190.6.a, 190.6.d, task-171 —
`Forge of the Fluft`, `Marai Spire`, `Ornn's Forge`, `Forgotten Library` ; `Piltovan Forge` la porte aussi, refusée
plus loin). Sur une déclenchée, elle se lit AVEC le « *if* » relevé de la 383.2.a.1 (`TriggerEventConditionShape`
`#sous-le-controle-du-lieu`, « *if you spent [4] or more* » — `#lenergie-du-jeu`).
La grammaire l'écrit en existence de la source (`determiner: self`, filtre vide) ; `ControlledBattlefieldShape` la lit en
`ThisBattlefieldIsControlled` — vrai quand le lieu a un contrôleur, le siège reçu n'étant jamais comparé (l'instance du
carton garde son propriétaire). Le camp des populations se lit sur le contrôleur du lieu, par chaque collecteur.
Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="lxp-gagnee-ce-tour"></a>
**« *IF YOU'VE GAINED XP THIS TURN* » SE LIT SUR LE JOUEUR, PAS SUR SON XP** (730.1, 730.2, task-182 — `Wily
Newtfish`) : `Player::$xpGainedThisTurn` (schéma 1.80) somme les gains que `addXp()` pose et se vide avec le registre du
tour ; une dépense ne défait pas le gain. `XpGainedThisTurn` est le troisième prédicat de `TurnHistoryConditionShape`, et
il ne lit aucune Might : il porte la condition d'une passive. Mesure : [task-182](../../../../../docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md#mesures).

<a id="a-tous-les-battlefields"></a>
**« *UNITS AT BATTLEFIELDS* » EST LA POPULATION DE TOUS LES BATTLEFIELDS** (141.1.a.1, task-182 — `Gutter Palace`) : la
grammaire l'écrit `zoneId: battlefield` sans lieu et `allLocations: true` ; `ExistenceConditionShape` la lit en
`atBattlefield` (la Base exclue), comme `#dans-ta-base` lit la Base. La fin de partie par instruction est
`Boardgame::winGame()` (195, task-159). Mesure : [task-182](../../../../../docs/tasks/task-182-unl-rangs-83-a-108-de-smoke-and-mirrors-a-wily-newtfish.md#mesures).

<a id="le-lieu-du-rang-lie"></a>
**« *AT THAT BATTLEFIELD* » EST LA CASE QU'UN RANG ANTÉRIEUR A NOMMÉE** (359.3.e.14, 740.2.a, task-183 — `Isolate`) : un
Move note la case qu'il quitte (`CardInstance` `#la-case-davant`, transitoire), et `AtTheBoundLocation` compte la
population à cette case, le rang du Move devenant le sujet de la condition. Mesure : [task-183](../../../../../docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md#mesures).

<a id="un-etat-qui-choisit-linstruction"></a>
**« *IF IT'S ALREADY STUNNED, RETURN IT … INSTEAD* » CHOISIT ENTRE DEUX INSTRUCTIONS** (369.1, 424.1.a.1, task-183 —
`Existential Dread`) : l'état se lit AVANT l'instruction remplacée ; `InsteadOnTheTargetStateShape` réécrit la paire en
une désignation puis un `conditional` dont l'`else` est l'instruction d'origine, et le `[Repeat]` (820.2.a) la rend
utile. Mesure : [task-183](../../../../../docs/tasks/task-183-unl-rangs-118-a-142-d-elder-dragon-a-heedless-resurrection.md#mesures).

<a id="pas-mort-seul"></a>
**« *IF I DIDN'T DIE ALONE* » SE LIT SUR LA NOTE PRISE À LA MORT** (808.1.d.3, 740.2.a, task-184 — `Loyal Poro`) : la même
existence que « *If I died alone* », non niée ; `NotedAtDeparture::accompanied()` demande une note prise (la Might y est) qui
n'a pas constaté la solitude — une note absente ne prouve pas plus la compagnie que la solitude. Mesure : [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures).

<a id="attaquer-avec-une-autre"></a>
**« *WHILE I'M ATTACKING WITH ANOTHER UNIT* » EST UNE CONDITION LUE, ET LA PORTÉE `self` ENTRE AVEC ELLE** (364.3.a,
466.2.c, task-184 — `Crimson Pigeons`) : le « *while* » placé après l'accord est lu par la grammaire, `is_attacker` sur la
source ET sur une autre unité amie (une existence), relue à chaque calcul de Might. Mesure : [task-184](../../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures).

<a id="chacun-des-siens"></a>
**« *EACH PLAYER / EACH OPPONENT / THE DEFENDER MUST KILL ONE OF THEIR UNITS* » EST ACCOMPLI PAR LE SIÈGE NOMMÉ** (412.1,
355.10.e, 303.2.a, 464, task-185 — `Safety Inspector`, `Shard of Undoing`, `Atakhan`) : la grammaire écrit le performeur
en `source` (la forme de `Cull the Weak`), `EffectStep` `#les-adversaires-designent` retire le contrôleur pour « *each
opponent* » et « *the defender* » (en Duel, le Defender est l'adversaire), `#le-controleur-exempte` le retire quand l'étape
2 dit qu'il a payé (« *If you paid my additional cost, you don't kill a unit this way* »), et « *here* » borne la
population à la Location de la source (`EachSeatDesignation` `#ici`). Mesure : [task-185](../../../../../docs/tasks/task-185-unl-rangs-164-a-177-de-safety-inspector-a-ivern-friend-to-all.md#mesures).

<a id="des-degats-recus-ce-tour"></a>
**« *IF I HAVEN'T BEEN DEALT DAMAGE THIS TURN* » SE LIT AU REGISTRE DU TOUR** (418.1, 418.1.e.1, 438.4, 740, task-194 —
`Affectionate Poro`). `SourceDamagedThisTurn` cherche un cri `deal_damage` dont l'unité blessée est la source
(`#au-registre`) — jamais `CardInstance::damage()`, qu'un soin efface ; la négation d'une condition est lue (`Not`).
Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="letat-de-la-source-dans-la-condition"></a>
**« *AT THE END OF YOUR TURN, IF I'M AT A BATTLEFIELD, …* » : LE « IF » EST DANS LA TRIGGER CONDITION** (383.2.a.1 —
l'exemple que la règle imprime, 317.1.a, task-194 — `Sona, Harmonious`). Un état de la SOURCE en tête de l'effet est
relevé dans la condition quand l'effet DÉSIGNE (`TriggerEventConditionShape` `#letat-de-la-source`) ; les effets qui ne
désignent pas restent en branche, écart nommé. Mesure : [task-194](../../../../../docs/tasks/task-194-ven-rangs-2-a-29-de-sona-a-ol-poro.md#mesures).

<a id="quelque-chose-dans-un-etat"></a>
**« *IF YOU CONTROL SOMETHING THAT'S [EMPOWERED]* » EST UNE POPULATION DÉCRITE PAR UN ÉTAT** (442.2, 356.4.b, task-196 —
`Shock Blast`). Un état seul dit quoi chercher (`ExistenceConditionShape` `#quelque-chose-dans-un-etat`, `TargetRequirement`
admet une contrainte sans type quand elle porte un état) ; une population sans type ni tag balaie aussi la Legend Zone
(`BoardPopulation` `#quelque-chose`). Mesure : [task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="un-fait-du-tour-dans-un-effet"></a>
**« *IF YOU'VE PLAYED A NON-TOKEN UNIT, A NON-TOKEN GEAR, AND A SPELL THIS TURN* » EST UNE CONDITION D'EFFET SUR LE
REGISTRE** (383.1.b, 420.4.b, 185.1, task-196 — `Swain, Visionary`). Le prédicat d'effet lit `event_occurred` par le
lecteur des conditions d'usage (`RiftboundEffectCompiler` `#un-fait-du-tour-dans-un-effet`), « *non-token* » survit
(`EventOccurredThisTurn` `#non-jeton`) ; un `card_played` d'un AUTRE siège garde son refus (`Crumbling Sands`). Mesure :
[task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="la-might-dun-designe"></a>
**« *IF IT HAS 3 [M] OR LESS* » LIT LA MIGHT COURANTE DE L'OBJET DÉSIGNÉ** (710, 359.3.e.14, task-198 — `Wind and
Ghosts`, `Lacerate`). `SubjectMightIs`, le pendant numérique de `#letat-dune-cible`, sur un rang qui DÉSIGNE seulement ;
« *if it HAD* » après un Kill (`Death from Below`) reste un look-back refusé. Mesure : [task-198](../../../../../docs/tasks/task-198-ven-rangs-99-a-113-de-tornado-warrior-a-kennen.md#mesures).

<a id="la-population-exacte-dun-lieu"></a>
**« *WHILE I'M AT A BATTLEFIELD WITH EXACTLY ONE OTHER UNIT YOU CONTROL* » ET « *A BATTLEFIELD WITH EXACTLY TWO UNITS
THERE* » SONT DES COMPTES À UN LIEU** (170.11.a, 198.1, 364.3.a, task-199 — `Disciple of Shen`, `Sacred Protector`, `Keeper
of Law`, CardAst 2.174). Le premier est la source à un Battlefield ET le compte `exactly` « *here* » de `Shen`
(`CountMatches`) ; « *unless* » le nie. Le second est une case du camp de la source bornée par le compte de ses
occupants, de tout camp (`ControlsABattlefieldWithOccupants`, `ExistenceConditionShape` `#un-battlefield-nest-pas-un-objet`).
Rien n'est stocké : contrôle et occupation se relisent à chaque question. Mesure : [task-199](../../../../../docs/tasks/task-199-ven-rangs-114-a-132-de-kharox-a-fallen-feline.md#mesures).

<a id="un-autre-que-le-designe"></a>
**« *COUNTER A SPELL IF AN OPPONENT HAS PLAYED ANOTHER SPELL THIS TURN* » N'EST PAS VRAI DU SEUL SORT CONTRÉ** (420.4.b,
355.9.b, 740.1.a, task-205 — `Crumbling Sands`). Le sort sur la Chain est finalisé, donc au registre du tour ; la grammaire
lie « *another* » à la cible du `counter` (`excludes` → `excluded_designation_1`), le compilateur hisse cette désignation
avant le `conditional` (`RiftboundEffectCompiler` `#la-designation-de-lexclu`) et `EventOccurredThisTurn`
(`#un-autre-que-le-designe`) écarte le fait de l'objet désigné, par instance, en ne comptant que les faits d'un siège
adverse. Mesure : [task-205](../../../../../docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md#mesures).

<a id="mighty-ou-quil-soit"></a>
**« *REVEAL THE TOP CARD … IF IT'S [MIGHTY], DRAW IT. OTHERWISE, RECYCLE IT* » LIT MIGHTY HORS DU BOARD** (707, 708, 711,
425.1.a.2, task-212 — `Raving Witness`) : la carte révélée est relue au dessus du deck, sa Might imprimée comparée à 5,
et ce qui n'est pas une unité n'est pas Mighty (`SubjectIsMighty` `#mighty-ou-quil-soit`). Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="une-branche-a-la-place"></a>
**« *IF IT'S YOUR TURN AND YOU PLAYED THIS FROM FACE DOWN, PLAY THREE READY GOLD GEAR TOKENS INSTEAD* » GARDE DEUX
BRANCHES** (359.3.e, 304, 811, 420.1.a, task-212 — `The Waters' Wage`) : une condition qui ne lit que le Turn Player et
l'origine de l'item qui résout (`ItemWasPlayedFromFacedown` `#joue-depuis-la-face-cachee`) ne change pas pendant la
résolution, donc le pas d'avant est gardé par sa négation et la branche par elle (`RiftboundEffectCompiler`
`#une-branche-a-la-place`). « *if it's not your turn* » est un `not` (`Momentary Companion`). Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="une-instruction-qui-sarrete-sous-le-tour"></a>
**UNE INSTRUCTION QUI S'ARRÊTE SOUS « *IF IT'S (NOT) YOUR TURN* » EST UN PAS GARDÉ** (304, 306, 423.1.a, task-214 —
`Agony's Embrace`) : le refus `conditional:then:{effet}` d'une branche est repris par `activeWhile`
(`RiftboundEffectCompiler` `#une-instruction-qui-sarrete-sous-le-tour`). Mesure : [task-214](../../../../../docs/tasks/task-214-rad-rangs-145-a-181-de-lady-of-clockwork-a-yone.md#mesures).

<a id="une-zone-du-joueur-vide"></a>
**« *IF YOUR RUNE DECK IS EMPTY* » EST UNE EXISTENCE NIÉE SUR UNE ZONE DU JOUEUR** (108.5, task-215 — `Cosmic Vista`) :
`OwnZoneIsEmpty` (`#une-zone-vide`), le jumeau de `ChampionZoneIsEmpty` pour le Trash, le Main Deck, le Rune Deck et la
main. Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).

<a id="une-borne-sur-la-might-notee"></a>
**« *A UNIT WITH LESS MIGHT THAN THAT UNIT HAD* » BORNE UNE CARTE EN ZONE PAR LA MIGHT NOTÉE** (711, 808.1.d.3, task-218 —
`Transpositionist`) : la quatrième forme de `MightBound` (`#la-might-notee`), la Might imprimée de la candidate contre celle
que l'objet du rang avait, notée avant son départ (`EffectExecutor` `#la-might-notee-avant-le-depart`). Mesure : [task-218](../../../../../docs/tasks/task-218-le-reliquat-de-rad-1-ce-qu-un-pas-note-pour-plus-tard.md#mesures).

<a id="un-mot-clef-dans-la-population"></a>
**« *IF THERE IS A FRIENDLY GEAR WITH [DEPLOY] HERE* » COMPTE PAR UN MOT-CLEF** (830.3, task-222 — `Jarvan IV`,
`Overloaded Traveler`, `Command: Attack`) : `TargetRequirement::$keyword` d'un `TriggeredKeyword` se relit sur le Board par
`KeywordsResolver::has()` (`BoardPopulation`, `RiftboundTargetView`) ; un `PrintedOnlyKeyword` reste lu à l'imprimé.

<a id="ici-apres-la-mort"></a>
**« *HERE* » SOUS UN `[DEATHKNELL]` EST LA LOCATION NOTÉE** (808.1.d.3, task-222 — le `Bomb`) : la désignation
(`RiftboundTargetView` `#ici-apres-la-mort`, lue sur l'item) et l'ensemble (`EffectExecutor::eachOf()`) lisent la clef
`at` du fait quand la source n'est plus au Board. Mesure : [task-222](../../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#mesures).

<a id="une-carte-cachee-ici"></a>
**« *IF YOU CONTROL A FACEDOWN CARD HERE* » NE LIT QUE LA FACEDOWN ZONE DU BATTLEFIELD DE LA SOURCE** (107.3.c, 359.3.f.1,
task-223 — `Evelynn, In Control`) : `ControlsAFacedownCard` `#ici`, le sujet que le `conditional` lui nomme.

<a id="aucune-autre-unite"></a>
**« *IF YOU CONTROL NO OTHER UNITS* » EST UN COMPTE À ZÉRO SUR TOUT LE BOARD DU CONTRÔLEUR** (369.3, task-223 — `Disposal
Expert`) : la grammaire l'écrit `at_most 0` d'unités amies, `excludes: self`, sans lieu (≠ le « *alone* » de la 740.2.a, par
Location), lu par `CountMatches` à l'instant de l'entrée (`EntryStateResolver`). Mesure : [task-223](../../../../../docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md#mesures).

<a id="si-vous-avez-montre"></a>
**« *IF YOU SHOWED OFF [A X]* » LIT LA DÉCISION DE L'ÉTAPE 2, JAMAIS LE PLATEAU** (832.1.c.1, task-224) : `ShowedOff`, la forme
d'`AdditionalCostWasPaid` — la charge utile de l'item (`ChainItem::playFacts()`) pour le sort, le cri `card_played` pour la
déclenchée de pose, relevée dans sa Condition (383.2.a.1, `TriggerEventConditionShape` `#lobjet-montre`). Une branche qui
DÉSIGNE et un « *… instead* » qui remplace le pas d'avant se TRANCHENT sur l'artefact par la même décision
(`ShownOffBranchShape`, la forme de `PaidCostChoiceShape`). Mesure : [task-224](../../../../../docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md#mesures).

<a id="la-case-de-la-source"></a>
**« *IF YOU CONTROL THIS BATTLEFIELD* » SUR UN GEAR DÉPLOYÉ EST LE CONTRÔLE DE SA CASE** (190.4.a, 190.5, task-227 — `Resource
Extractor`, CardAst 2.189 `controls_my_battlefield`) : le prédicat des cinq Battlefields (`ThisBattlefieldIsControlled`
`#la-case-de-la-source`) lit, pour un objet posé à un Battlefield, que son contrôleur tient la case ; à sa Base ou attaché,
`false`. Posé à la source (`asksTheSource()`), il n'est plus une existence (`ExistenceConditionShape`
`#ce-battlefield-nest-pas-une-existence`). « *There are no open battlefields* » est la seule absence de case lue
(`#aucune-case-ouverte`, `AnOpenBattlefieldExists`). Mesure : [task-227](../../../../../docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#mesures).
