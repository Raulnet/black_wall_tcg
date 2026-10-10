# Moteur Riftbound — Poches fléchées, Power universel, le Total Cost

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 2010 à 2163 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="les-poches-flechees"></a>
### Le Rune Pool porte des POCHES FLÉCHÉES (377.2.b, 430.1, 002 — schéma 1.45)

« *[Add] 2. **Use only to play spells*** » met son Energy dans une **poche** dont l'usage est borné
({@see \App\Plugin\Riftbound\Game\RunePocket} `#une-poche`, schéma 1.45,
[ADR 0063](../../../../../docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md)). Le règlement n'a
**aucune règle numérotée** pour une ressource à usage borné — la 166 décrit un pool dont tout est
librement dépensable —, donc la borne est du **texte de carte** (002).

**Ce que la 377.2.b ne dit PAS** : elle borne l'ACTIVATION (« *must be true in order to activate* »),
or ces phrases bornent la DÉPENSE — la ressource est déjà ajoutée quand la question se pose. Une
poche est donc un **état du Pool** et jamais une garde de l'offre.

**Le corpus écrit UN fait sous DEUX grammaires, et la grammaire les ramène à une** (schéma CardAst
2.161, [ADR 0062](../../../../../docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md)) :
`Lux, Crownguard` est imprimée « *Use only to* » (`ogs-014-024`) **et** « *Spend this Energy only
to* » (`ven-sp6-006`) pour un même sens, donc la seconde est normalisée vers la première et le
moteur n'a qu'un lecteur. Le vocabulaire y gagne une **troisième borne**, `window: showdown` (308).

**TOUTE question de couverture porte désormais un `Payable`** (⚖️ n°3 de la task-104) — ce qu'on
paie : jouer une carte de types T (353), activer une capacité d'une source de types T (400), ou ni
l'un ni l'autre ({@see \App\Plugin\Riftbound\Game\Play\Payable} `#trois-formes` — le coût de
base d'une déclenchée, 383.3.b, qu'aucune borne d'ACTION n'admet et qu'une borne de MOMENT peut
admettre). Une poche qui n'admet pas ce paiement **n'est pas comptée**, donc le reste-à-payer servi
dans `pay.detail` ne promet jamais une Energy que le geste ne pourra pas dépenser.

**Les poches applicables paient EN PREMIER, et le joueur ne choisit pas** (054) : le libre paie
tout, le fléché ne paie que ceci, donc dépenser le fléché d'abord ne coûte jamais rien au
contrôleur. Une attente de plus pour cette question (l'option B du ⚖️ n°3) n'aurait eu aucun
occupant.

**La 316.3 les vide avec le reste** et **l'annulation suit la ressource**
(`#lannulation-suit-la-ressource`) : `AddAbility::stillInPool()` interroge la poche de SA capacité,
sans quoi elle répondrait « non » sur une Energy encore entièrement là.

**Une poche peut porter un Power UNIVERSEL** (163.2.b, task-112) : son `anyPower` avait été posé ici
sans producteur, et cinq des dix cartes qui en ajoutent le flèchent — `Daughter of the Void` ×3
(« *only to play spells* »), `Fire Below the Mountain` ×2 (« *gear* »). Elle l'adresse par la
**même** clef que les domaines, donc aucun de ses lecteurs ne branche dessus
(`#luniversel-du-pool`). Somme close des sept entrantes de la 104, le défaut que la seconde paire a
trouvé et remesures CPU :
[task-104](../../../../../docs/tasks/task-104-les-poches-flechees-du-rune-pool.md#mesures).

<a id="luniversel-du-pool"></a>
### Le Rune Pool porte une colonne UNIVERSELLE (163.2.b, schéma 1.47)

```
163.2.a. Power has a Domain.
163.2.b. Universal Power … may be spent as Power of any Domain.
```

« *[Add] [A]* » crédite une colonne `universal` de `Player::$powerPool` — pas un domaine (la 163.2.a
en donne la liste fermée) mais une colonne de la même table, celle qu'`AddAbility::poolKey()` rendait
depuis la task-33 et qu'aucun pool ne portait
([ADR 0067](../../../../../docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md)). **Dix cartes,
quatre textes** : `Daughter of the Void` ×3 et `Fire Below the Mountain` ×2 (fléchés), les deux
tokens `Gold` (libres, payés d'un `kill`), `Jhin, Murderous Artist` ×2 (une Energy **et** un
universel, par une déclenchée) et `Honeyfruit`.

**Il paie EN DERNIER, et aucune question n'est posée** (⚖️ n°2 de la task-112, décision Raulnet du
2026-09-14) : après le Power du domaine demandé et après les poches applicables (054), parce que
c'est la ressource la plus **libre** du pool — la dépenser avant un Power de domaine priverait le
contrôleur d'un choix futur sans rien lui rendre. C'est `#les-poches-dabord` lu dans l'autre sens, et
« une question à réponse unique ne se pose pas » : une attente pour ce choix n'aurait eu aucun
occupant.

**IL A UN SEUL ARBITRE POUR DEUX LECTEURS**, et c'est ce qu'une ressource fongible peut casser :
`CardCost::coveredBy()` le compte en **renfort** de la couleur demandée (jamais à sa place) et
`PaymentSolver` le traite en **colonne de répartition** — retiré de la table par domaine, puis
réintroduit comme colonne pour la part sans couleur (809.1.c.1) et comme renfort de la part colorée à
hauteur de ce que la première n'a pas pris. Un désaccord entre les deux serait une carte **offerte
que la pose refuserait**.

**Aucune SOURCE du corpus ne l'alimente, et c'est mesuré** : une source de paiement est une carte de
la **Base** qu'on épuise (357.1.a), or deux des quatre textes sont des **Legends** (Legend Zone), les
deux `Gold` demandent un `kill` en plus de l'épuisement — `RiftboundActivatedAdds` les écarte pour ça
— et `Jhin` ajoute par une **déclenchée**. Ce qui atteint le solveur est donc le **pool**, jamais une
source.

**Ce n'est PAS le `[A]` d'un COÛT**, et la task-102 avait déjà corrigé la confusion : la 135.2.e.5
est un symbole que la carte **imprime** (`CardCost::$anyPower`), la 163.2.b une propriété de la
ressource **ajoutée**. Les deux ne se rencontrent qu'au **paiement** — le premier demande, la
seconde répond.

**Le `[A]` d'un coût OPTIONNEL se lit depuis la task-126** (135.2.e.5) : `optionalCostOf()` rend un
`CardCost::$anyPower` là où il refusait, et les deux lecteurs de couverture passent par
`coveredBy()`, qui compte l'universel en **renfort** de la couleur demandée. C'est un coût et non
une ressource, et les deux ne se rencontrent toujours qu'au paiement.

**Ce qui reste refusé porte son nom** : un domaine écrit **VIDE** — `add_resource:power_domain_empty`
côté ressource, `cost_gated:{optional,resolution}:power_domain_empty` côté coût —, une couleur que
la grammaire a perdue, **zéro occupant** de part et d'autre. Somme close des dix, ce que chaque
non-entrante bute et remesures CPU :
[task-112](../../../../../docs/tasks/task-112-le-power-universel.md#mesures).

<a id="le-power-bi-domaine"></a>
### Le Power d'une carte BI-DOMAINE se paie dans l'un OU l'autre (135.2.e.6.c, 103.2.b.4, 357.1.a)

La 135.2.e.6.c lit le `[C]` d'une carte à plusieurs domaines « *any power of that card's Domains* » : le coût
imprimé de `Siphon Power` (Mind / Order, `[2][C]`) se paie avec 1 Power Mind **ou** 1 Power Order, celui de
`Stormbringer` (`[6][C][C]`) avec n'importe quel mélange de Fury et de Body. La 103.2.b.4 garantit que le deck
porte des runes des deux. **Un seul site le sait** : `CardCost::$anyOfDomains` (`CardCost` `#lun-ou-lautre`),
posé par `CardCost::printed()` et par lui seul ; tout ce qui rechiffre un coût (remise, dispense, `[Accelerate]`)
passe par `withAmounts()` et garde la lecture, et une addition qui mêle deux ensembles de domaines la perd — un
Power « un de chaque » reste **non représentable** et n'est pas offert.

**Les trois lecteurs du Total Cost suivent** : la couverture (`CardCost::coveredBy()`, la somme des colonnes
acceptées, l'universel en renfort), les façons de payer (`PaymentSolver` `#lun-ou-lautre` : le pool d'abord, puis
une répartition du reste dû sur les domaines acceptés) et le paiement (`RunePoolPayment` `#lun-ou-lautre` :
colonnes triées, puis l'universel). **Le choix de la rune est celui du siège** (357.1.a) : deux runes qui
conviennent font deux options — un humain tape celle qu'il veut, une machine laisse `most_runes_ready` trancher,
l'égalité tombant sur l'ordre du solveur — ; une seule qui couvre en fait une, et rien n'est demandé. Quelle
colonne du POOL paie quand il porte les deux n'est pas une question (`RunePoolPayment` `#un-choix-non-offert`).
Le reste-à-payer publie `powerOneOf` (`routing.md`, attente `pay`). Aucun schéma : un coût est imprimé, jamais
stocké.

<a id="le-total-cost"></a>
### Le Total Cost (356) se CALCULE en un seul endroit

`CostResolver::totalFor()` est l'étape 3 du Process of Play, et il porte les quatre lignes qui ont un
producteur, **dans l'ordre du règlement** : la 356.2 (les coûts additionnels déclarés — `[Accelerate]`
805 — puis le surcoût lu sur la cible — `[Deflect]` 809.1.c, tous deux à montant écrit par la
**règle**), la **356.3** (les surcoûts), la **356.4** (les remises), et le plancher de la **356.6**.

**Un seul site, parce que trois lecteurs veulent le même nombre** : l'offre
(`RiftboundPlayableCards::costOf()`), le paiement (`PlayCard::complete()`) et l'attente `pay` qui
publie le reste dû. Une remise vue par l'un et pas par l'autre offrirait une carte que le paiement
refuserait — `#jamais-deux-listes` posé sur un nombre plutôt que sur une liste.

**RIEN N'EST STOCKÉ, TOUT EST RELU** (131.4, `CostModifier` `#derive-jamais-stocke`) : une remise
n'a aucune durée et n'expire à aucune 317.2.c, donc ce n'est pas un `ActiveEffect` — **zéro schéma ne
monte**, et une source qui meurt entre l'offre et le paiement fait **remonter** le prix (358.2) au
lieu de laisser payer un tarif qui n'existe plus.

**Deux sources, et le balayage porte sur les DEUX Boards.** La 356.4.a nomme « *the card being
played* » — lue depuis la **main**, où aucun balayage de Board ne va — **et** « *any other card or
effect* ». Le second ne filtre pas par siège, à la différence de `LayersResolver::friendlyGrants()`
`#chaque-ami` : une **surtaxe** est écrite par l'adversaire. Ce qui borne un modificateur est son
filtre, lu **relativement à sa source** (740.1.a).

<a id="la-remise-du-sort-sur-lui-meme"></a>
**« *THE CARD BEING PLAYED* » EST AUSSI UN SORT QUI SE REMISE LUI-MÊME** (356.4.a, task-140) :
« *This costs [2] less if you control a Mech* », « *reduced by the highest Might among units you
control* ». La grammaire l'écrit comme un PAS du sort — nu ou sous un `conditional` —, et ce n'est pas
une instruction : rien ne s'exécute à la résolution (359.3), la phrase change ce que la carte coûte à
l'étape 3. Le compilateur la **lit** puis la **retire** de ce qui résout, et
`PrintedCharacteristics::costModifiers()` la rend au site unique par le **même** lecteur que les
passives de coût (`CostModifierShape` `#la-carte-jouee`). Sa condition se lit par les lecteurs du
plateau — une existence par tag, token synthétique compris (150.2, 440.2), les points d'en face
contre le Victory Score (471.1, `NearVictoryShape`, un lecteur pour le `conditional` d'effet et
pour le coût) ou l'origine (420.1.a) —, et son montant peut être une **recette** : la plus haute
Might amie (`DerivedAmount` `#la-plus-haute`), lue par `UnitMight` au site du coût. **La 480 ne s'y
applique pas** : un coût se calcule à l'annonce, hors du point fixe de la 478 — le régime de la
remise que la 106 lit sur une cible.

**UNE REMISE DE LA CARTE JOUÉE SANS CONDITION ET À MONTANT ÉCRIT EST UNE CONDITION PERDUE** — une
carte qui se remiserait toujours imprimerait un coût plus bas. Son seul occupant (`Undying Loyalty`,
« *if you choose a Bird, Cat, Dog, or Poro* ») est refusé sous `cost_modifier:condition:unrecorded` :
la grammaire a laissé tomber la clause sans diagnostic, et la condition elle-même — un CHOIX de cible
que la 355.5 fait après la 356 — resterait refusée le jour où elle l'écrirait.

<a id="lentree-et-la-sortie"></a>
**LE PAIEMENT RECHIFFRE DEPUIS L'ENTRÉE DU CALCUL, JAMAIS DEPUIS LA SORTIE** : l'offre publie le
Total Cost (`RiftboundPlayableCard::$cost`) et porte à côté l'imprimé — ou le coût alternatif qui le
remplace, 829.1.c.1 — qui l'a produit (`$baseCost`). `PlayCard::complete()` reçoit le second et
rechiffre sur le plateau COURANT, coût additionnel obligatoire compris ; lui passer le premier
appliquait chaque remise et chaque surcoût **deux fois**. C'est ce qui rend vrai, au paiement comme
à l'offre, « *une source qui meurt entre les deux fait remonter le prix* ».

**L'ORDRE DANS LA 356.4 CHANGE LE PRIX** : les remises à **plancher** (356.4.e) s'appliquent avant
celles qui n'en portent pas. Les deux ordres sont légaux (356.4.c.1) et ne rendent pas le même
nombre — l'exemple de la 356.4.e le dit lui-même, 8 → 7 → 0 dans un sens et 8 → 0 → 1 dans l'autre —
et celui retenu est le moins cher pour le joueur, donc celui que le règlement retient.

**IL A DEUX APPELANTS, et le second chiffre une CAPACITÉ** : `totalForAbility()` applique la même
chaîne 356.3 → 356.4 → 356.6 à un `ActivationCosts`, pour le coût d'`[Equip]` que la 821.1.c.2 fait
payer sans activer la capacité (821.1.c.6). La remise de `[A]` y entre comme un `CostModifier` sans
domaine — 135.2.e.5, « *Power of any Domain* ».

<a id="la-remise-imprimee-sur-une-activation"></a>
**ET LA CAPACITÉ REMISE SON PROPRE COÛT** (356.4.a, task-106) : « *This ability costs [1] less for
each rune you control* » est la 356.4.a écrite sur une capacité au lieu d'une carte, donc elle entre
par le même site et **rien n'est stocké** — quatre lecteurs redemandent le nombre au plateau
courant, et une rune dépensée entre l'offre et le paiement fait remonter le prix (131.4, 358.2).
`ActivationDiscountShape` la lit et refuse par son nom ; les trois formes de montant sont celles que
la 84 et la 101 savaient déjà lire (un compte × constante, mot-clef imprimé compris ; une constante
sous condition d'existence).

**Une remise peut se lire sur la CIBLE, et c'est le `[Deflect]` à l'envers** (809.1.c) : le montant
de `Hextech Gauntlets` n'existe qu'une fois l'unité désignée (403.2), donc `ActivationDiscount`
porte la **recette** — la stat plus le rang de la question (355.15) — et
`RiftboundActivationDiscount` la chiffre avant le Total Cost, `CostResolver` ne lisant ni le corpus
ni les couches de la 478. Avant le choix, l'offre publie la remise que **toute** candidate
garantit : le plafond que le cadrage proposait rendait l'offre fausse, et 30 parties l'ont levé
(`#et-il-leve-encore`). La 821.1.c.2 lit la même recette sur l'unité que la règle **nomme**.

**Ce qui reste refusé porte son nom** : `activated:cost_modifier:{forme}` — une seconde remise sur
une même capacité, une portée qui n'est pas `ability_activation_cost`, un `reductionIsChoice`, une
durée, un ordinal. **Zéro occupant chacun.** Somme close des sept et remesures CPU :
[task-106](../../../../../docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md#mesures).

**Ce que le résolveur refuse est NOMMÉ** (`CostModifierShape` `#un-seul-namer`), somme close et
détail : [task-59](../../../../../docs/tasks/task-59-remises-et-surcouts-statiques.md) ; les remises
qu'un SORT écrit sur lui-même, entrantes, refus et remesures :
[task-140](../../../../../docs/tasks/task-140-un-sort-remise-son-propre-cout.md#mesures).

<a id="une-remise-par-tag"></a>
**UNE REMISE PAR TAG, ET UNE REMISE SOUS UN FAIT DU TOUR** (150.2, 356.4.e, 383.1.b, task-151,
⚖️ n°1 et n°3 option A). « *Your Dragons' Energy costs are reduced by [2], to a minimum of [1]* »
(`Herald of Scales`) : `CostModifierShape` `#le-tag` lit `tags` par `TagVocabulary` dans le
`TargetRequirement` rendu, et `CostResolver::admits()` compare les tags imprimés de la carte jouée.
« *If an enemy unit has died this turn, this costs [2] less* » (`Spoils of War`) : un fait
`permanent_killed` du registre dont l'objet, retrouvé au Trash, satisfait un filtre qui SURVIT au
changement de zone (`EventOccurredThisTurn`, `EventOccurredConditionShape` `#une-valeur-par-occupant`).
Somme close : [task-151](../../../../../docs/tasks/task-151-herald-of-scales-pirates-haven-spoils-of-war-unyielding-spirit-wallop-wildclaw-shaman-kraken-hunter-et-overt-operation.md#mesures).

<a id="compter-le-trash"></a>
**UNE REMISE PEUT COMPTER LE TRASH DU CONTRÔLEUR** (356.4, 108.2.d, task-155). « *I cost [1] less for
each card in your trash* » (`Rhasa the Sunderer`) : le `countedBy` d'une remise lit la zone par la
lecture de `DerivedAmountShape` `#le-trash-du-controleur`, relue à chaque calcul (358.2). Les filtres
d'un compte de zone sont une LISTE BLANCHE (type, contrôleur) : `sharesNameWithSource` (`Shadowblade
Lurker`) est refusé par son nom au lieu d'être ignoré. Mesure : [task-155](../../../../../docs/tasks/task-155-pack-of-wonders-treasure-trove-whirlwind-kayn-obelisk-rhasa-tideturner-zenith-blade-et-twisted-fate.md#mesures).

<a id="compter-les-mighty"></a>
**UNE REMISE PEUT COMPTER LES UNITÉS [MIGHTY] DU CONTRÔLEUR** (356.4.a, 708, 710, task-167 — `Jaull-Fish`) :
« *I cost [2] less for each of your [Mighty] units* ». Un `countedBy` dont le filtre porte un prédicat nommé est lu
par `DerivedAmountShape` (`CostModifierShape` `#compter-les-mighty`), Might permise : la Might COURANTE du Board,
relue à chaque calcul du coût. Tout autre nom garde son refus (`countedBy:count:filter:named:…`). Mesure :
[task-167](../../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="une-remise-par-fait-du-tour"></a>
**« *I COST [1] LESS FOR EACH CARD YOU'VE PLAYED THIS TURN* » COMPTE DES FAITS DU REGISTRE** (356.4, 420.4.b,
356.4.e, task-164 — `Battering Ram`, `Needlessly Large Yordle`). `CostModifier::$countedEvent`
(`#un-compte-devenements`) : le multiplicateur est un nombre de faits du tour du contrôleur de la source,
`TurnLedger::countFor()`, relu à chaque calcul. L'événement est un paramètre (`CostModifierShape`
`#compter-des-faits`) : `card_played` se compte en `card_finalized` (420.4.b — un sort contré compte), `held` en
`held`. Le minimum ne vaut que pour cette remise (356.4.e, `minimumEnergy`). Mesure : [task-164](../../../../../docs/tasks/task-164-against-the-odds-angle-shot-battering-ram-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="un-ou-l-autre-en-moins"></a>
**« *COST [1] OR [A] LESS* » : LE PAYEUR CHOISIT EN PAYANT** (356.4, 356.4.d, 356.6, task-168 — `Irelia, Graceful`,
`Ezreal, Prodigy`). `CardCost::$eitherDiscount` compte les remises non placées ; `variants()` rend chaque répartition,
`PaymentSolver` offre la réunion de leurs options, et `PlayCard` fixe avant la 358.2 la première que le pool couvre
(l'Energy d'abord, `settledBy()`) — le montant payé et celui noté sur l'item sont le même. Une remise de Power tombe sur
le `[C]` avant le `[A]`.

<a id="qui-me-choisit"></a>
**« *YOUR SPELLS THAT CHOOSE ME* » SE LIT SUR L'ITEM** (355.6, 383.4.b.3, 356.4.d, task-168 — `Irelia, Graceful`).
`CostModifier::$onlyIfItChoosesTheSource` : la source doit être parmi les désignations de l'étape 2 ; l'offre d'une carte
en main, sans item, chiffre sans la remise.

<a id="les-couts-optionnels"></a>
**« *OPTIONAL ADDITIONAL COSTS YOU PAY COST [1] OR [A] LESS* » EST UNE REMISE DE COMPOSANTE** (356.4.c, 356.4.f,
356.4.f.1, task-168 — `Ezreal, Prodigy`). Chaque coût additionnel optionnel déclaré sur l'item (`[Accelerate]`, `[Repeat]`,
celui qu'une carte écrit) est remisé avant les remises du total, par chaque source du siège (`CostResolver`
`#les-couts-optionnels`). Mesure : [task-168](../../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures).

<a id="le-carton-dun-lieu"></a>
**LE CARTON D'UN BATTLEFIELD CONTRÔLÉ EST UNE SOURCE DE COÛT DE SON CONTRÔLEUR** (199.1, 190.6.a, 190.6.d, task-171 —
`Marai Spire`, `Ornn's Forge`). `CostResolver` le balaie avec les objets des deux Boards et lit « *friendly* » sur le
contrôleur du LIEU (`#le-carton-dun-lieu`), jamais sur l'instance (son propriétaire). Un lieu sans contrôleur est balayé
pour ce qui ne nomme pas « *you* » (`#le-lieu-sans-controleur`). Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="le-lieu-sans-controleur"></a>
**UN LIEU SANS CONTRÔLEUR TAXE ET REMISE TOUT JOUEUR, SAUF CE QUI NOMME « *YOU* »** (190.6.b, 190.6.d, task-201 —
`Mystic Vortex`, `Sandswept Tomb`). Le carton d'un Battlefield non contrôlé est balayé par `CostResolver`
(`#le-lieu-sans-controleur`) ; une remise qui nomme un camp, un premier du tour, un compte ou une activation y est
ignorée — « *you* » n'y désigne personne. Mesure : [task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="un-seul-mot-clef"></a>
**« *FRIENDLY [REPEAT] COSTS COST [1] LESS* » EST LA REMISE DE COMPOSANTE BORNÉE À UN MOT-CLEF** (356.4.c, 820.1.c.1,
task-171 — `Marai Spire`). `CostModifier::$onlyOnAdditionalCost` : la remise ne touche que la composante du `[Repeat]`
déclaré, et en ressources écrites (« *[1] less* » retire l'Energy, jamais le Power). Les `[Repeat]` de capacité n'ont
aucun chemin de paiement dans ce moteur : la remise porte sur ceux des sorts. Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="le-premier-du-tour"></a>
**« *THE FIRST FRIENDLY NON-TOKEN GEAR PLAYED EACH TURN COSTS [1] LESS* » SE LIT AU REGISTRE DU TOUR** (420.4.b, 185.1,
task-171 — `Ornn's Forge`). `CostModifier::$firstEachTurn` : aucune AUTRE carte que la remise admet n'a été finalisée par
ce siège ce tour (`CostResolver` `#le-premier-du-tour`) ; un sort contré a consommé le rang, un jeton ne le consomme pas.
Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="un-add-a-montant"></a>
**« *[E]: PAY ANY AMOUNT OF ENERGY TO [ADD] THAT MUCH [A]* » EST UN GESTE QUI PORTE SON MONTANT** (204.3.a, 430.2,
task-171 — `Ancient Henge`). `add:amount:{X}:{instance}`, un geste par X de 1 au pool d'Energy (`RiftboundTurnActions`
`#un-add-a-montant`), hors Chain et sans annulation (`AddAbilities` `#payer-pour-ajouter`) ; la capacité n'est jamais
offerte en `activate:`. Servi sans `instanceId` : l'écran ne le compose pas (`plateau.md` `#le-montant-dun-add`).
Mesure : [task-171](../../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures).

<a id="lenveloppe-empowered-sur-une-remise"></a>
**« *[EMPOWERED][>] YOUR SPELLS COST [1][A] LESS, TO A MINIMUM OF [1]* » EST UNE REMISE CONDITIONNÉE** (828.1.b.1,
828.1.c, 356.4.b, 356.4.e, task-195 — `Applied Researchers`). L'enveloppe `[Empowered]` lit un `[Text]` de remise par
le lecteur de coût (`EmpoweredAbility` `#lenveloppe`), la condition `is_empowered` relue sur la source à chaque calcul ;
le plancher est celui de CETTE remise. Mesure : [task-195](../../../../../docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md#mesures).

<a id="un-surcout-au-lieu-de"></a>
**« *OPPONENTS' SPELLS COST [1] MORE. IF THIS IS [EMPOWERED], THEY COST [1][A] MORE INSTEAD* » EST UN SEUL SURCOÛT**
(356.5, 369.1, 135.2.e.5, task-195 — `Helm of Suppression`). Le « *instead* » d'un coût pose deux modificateurs aux
conditions disjointes (`CostModifierShape` `#au-lieu-de`, `CostModifier` `#au-lieu-de`) ; un surcoût de `[A]` rejoint la
composante `[A]` du coût et non la couleur de la carte (`CostResolver`) — ce qui change aussi le surcoût de `Vex,
Cheerless`. Mesure : [task-195](../../../../../docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md#mesures).

<a id="un-cout-a-formes"></a>
**« *[EMPOWER] — [1] OR [BODY] (PAY EITHER COST)* » EST UN COÛT À FORMES** (827.1.c.3, task-196 — `Legion Marauder`).
`CardCost::$alternatives` porte les autres formes (`CardCost` `#lune-ou-lautre-forme`) : `variants()` rend chaque forme, le
`PaymentSolver` offre la réunion de leurs options, et le paiement retient la première forme que le pool couvre — l'ordre du
texte, comme la remise « *[1] or [A]* ». Une addition (356.2) se distribue sur chaque forme. Mesure : [task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="un-add-au-lieu-de"></a>
**« *[E]: [ADD] [1]. IF THIS IS [EMPOWERED], [ADD] [2] INSTEAD* » EST UN SEUL [ADD]** (430.2, 828.1.c, task-196 —
`Platewyrm Egg`). L'offre (`RiftboundActivatedAdds::insteadOf()`, la source passée par `RiftboundBaseView`) et la
résolution (le montant conditionnel `#fusionner`, `readsSource`) lisent le même statut de la même source ; sans source,
rien n'est offert. Mesure : [task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="un-mot-clef-porte"></a>
**« *CARDS WITH [REACTION] COST [A] MORE* », « *SPELLS WITH [FLOW] … COST [2] LESS* » LISENT UN MOT-CLEF PORTÉ** (356.3,
356.4, 811.6, 819.1.b, 822.1.b, 829.1.b, task-201 — `Mystic Vortex`, `Stargazer`). `CostModifier::$carriesKeyword` :
`[Reaction]` imprimé, ou donné par la règle (jouée face cachée, `[Quick-Draw]`, `[Ambush]`) ; `[Flow]` imprimé seul
(`CostResolver` `#porter-un-mot-clef`). « *you play from your trash* » est l'origine `PlayOriginRequirement::FromTrash`
(CardAst 2.176, [ADR 0128](../../../../../docs/adr/0128-cardast-2-176-la-zone-d-ou-une-carte-remisee-est-jouee.md)).
Mesure : [task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="selon-ses-cibles"></a>
**« *EACH SPELL THAT CHOOSES ONE OR MORE UNITS HERE THAT ARE FRIENDLY TO IT COSTS [A] LESS* » LIT LES CIBLES DE L'ITEM**
(355.9, 356.4, 359.3.f.4, task-201 — `Sandswept Tomb`). `CostModifier::$choosesOneOf` : une cible choisie à l'étape 2,
amie du joueur qui joue, au lieu de la source ; sans item, rien n'est choisi et l'offre chiffre au plus cher. Mesure :
[task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="la-cible-dun-rang"></a>
**« *THIS COSTS [2] LESS IF YOU CHOOSE A BIRD, CAT, DOG, OR PORO* » LIT LA CIBLE D'UN RANG PRÉCIS DE L'ITEM** (356.4.b, 355.5,
task-205 — `Undying Loyalty`). La grammaire lie la condition EN AVANT à l'instruction qui désigne (`forward_choice_1`) ;
`CostModifier::$designatedAtStep` (`StepDesignation`) relit la désignation de ce rang à l'étape 3, ses types et tags
imprimés ; sans item l'offre chiffre au plus cher, et le compilateur vérifie que le rang désigne
(`RiftboundEffectCompiler` `#le-rang-lie-en-avant`). Mesure : [task-205](../../../../../docs/tasks/task-205-les-faits-du-tour-que-la-grammaire-perd.md#mesures).

<a id="les-remises-dactivation"></a>
**UNE REMISE D'ACTIVATION NE TOUCHE QU'UNE CAPACITÉ, UNE REMISE DE CARTE JOUÉE QU'UNE CARTE** (206.1, 356.4.a, 827.1.c.3,
task-201 — `Piltovan Forge`, `Risen Altar`). `CostModifier::$onActivationCost` décrit la SOURCE de la capacité (« *friendly
gear* », « *your units here* ») et seul `CostResolver::totalForAbility()` la balaie (`#les-remises-dactivation`) ;
« *[Empower] costs* » se borne à l'`[Empower]` (sa restriction `not_empowered`), « *the first … each turn* » au registre
`ability_activated`. Mesure : [task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="ignorer-deflect-ici"></a>
**« *PLAYERS IGNORE [DEFLECT] WHILE PAYING FOR SPELLS AND ABILITIES CHOOSING SOMETHING HERE* » EST UN FAIT DU LIEU**
(809.1.c, 356.2.a.2, 190.6, task-201 — `Heisho, Shell of the World`). `IgnoreDeflectHereShape` laisse passer la passive ;
`RiftboundDeflectCost` `#ignorer-ici` la relit pour tout objet choisi À ce lieu, pour tout joueur, contrôlé ou non. Mesure :
[task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="chacun-ajoute"></a>
**« *THE ATTACKER AND DEFENDER EACH [ADD] [1]* » EST UN [ADD] PAR SIÈGE** (430.1, 466.1, 190.6.c, task-201 — `Threshold of
the Gray`). `ExecutableEffect::AddResource` est accompli par chaque siège (`performedByEachSeat()`) : les deux joueurs d'un
Combat en Duel, dans l'ordre du tour. Mesure : [task-201](../../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#mesures).

<a id="ignorer-deflect-en-payant"></a>
**« *IGNORE [DEFLECT] WHILE PAYING THIS SPELL'S COST* » EST UN FAIT DU COÛT** (809.1.c, 356.2.a.2, task-196 — `Decree
of Insight`). Le compilateur retire la phrase de l'effet ; `RiftboundDeflectCost` `#ignorer-en-payant` la relit pour la
carte dont on paie le coût (nommée par l'offre, ou la carte de l'item), au seul site qui chiffre le surcoût. Mesure :
[task-196](../../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#mesures).

<a id="une-remise-offerte"></a>
**« *ONCE EACH TURN, WHILE I'M AT A BATTLEFIELD, YOU MAY PAY [1][C] LESS TO PLAY A GEAR* » GARDE UN REFUS NOMMÉ** (356.4.a,
383.3.e, task-211 — `Orianna, Mechanical Marvel`) : la grammaire écrit la remise offerte et bornée au tour
(`useRestriction`, `optional`, CardAst 2.180), et `CostModifierShape` `#une-remise-offerte` la refuse
(`static:cost_modifier:optional`) plutôt que de l'appliquer à chaque gear et sans choix. Ce qui la rouvrirait : une
seconde forme de l'offre au prix remisé, l'usage noté au registre du tour, un aveu CPU qui choisisse la forme. Mesure : [task-211](../../../../../docs/tasks/task-211-rad-rangs-37-a-69-de-watchful-curator-a-zero-point-inflection.md#mesures).

<a id="pose-a-un-battlefield"></a>
**« *THIS COSTS [2] LESS IF YOU'VE PLAYED A UNIT OR GEAR TO A BATTLEFIELD THIS TURN* » LIT LE LIEU DE POSE AU REGISTRE**
(356.4.a, 355.2, 383.1.b, task-212 — `Hold 'Em`) : le `card_played` d'un permanent note où il a été posé
(`EventFact::At`), et la remise de la carte le relit (`EventOccurredConditionShape` `#pose-a-un-battlefield`) — jamais
le plateau, où l'objet a pu bouger. Mesure : [task-212](../../../../../docs/tasks/task-212-rad-rangs-70-a-107-de-hold-em-a-bedeviling-stranger.md#mesures).

<a id="la-remise-de-chaque-joueur"></a>
**« *FOR EACH PLAYER, THE FIRST UNIT OR GEAR THEY PLAY HERE ON THEIR TURN COSTS [1] LESS* » SE LIT SUR LE SIÈGE QUI PAIE**
(190.6.c, 356.4.a, 304, task-215 — `Hunters' Circle`) : `CostModifier::$forEachPlayer` relit la condition et le premier
jeu du tour à la Location de la source sur ce siège (`CostResolver` `#le-premier-ici`), la carte en cours de jeu étant à
la Location que son item a choisie — sans item, l'offre ne remise rien. Mesure : [task-215](../../../../../docs/tasks/task-215-rad-rangs-158-a-166-les-huit-battlefields-et-la-fin-du-vocabulaire-connu.md#mesures).

<a id="un-montant-choisi"></a>
**« *AS AN ADDITIONAL COST TO PLAY THIS, PAY ANY AMOUNT OF POWER* » EST UN MONTANT QUE L'ÉTAPE 2 DÉCLARE** (204.2, 355.15,
355.16, task-220, schéma 1.99 — `Chronobreak`) : X = 0 est la forme nue ; chaque X ≥ 1 est la forme `play:{id}:amount.{X}`
(`AdditionalCost::Amount`, `#un-montant-par-forme`), chiffrée `[A]` × X de plus, offerte tant que le pool la couvre et
que ce siège contrôle au moins X unités (355.16, `RiftboundPlayableCards` `#un-montant-choisi`). Le X est figé sur
l'item (`ChainItem` `#le-montant-choisi`), relu par le Total Cost et par le compilateur (`ChosenAmountShape`). Le CPU
prend la forme que sa politique prend la première, la nue : X = 0, un aveu. Mesure : [task-220](../../../../../docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md#mesures).

<a id="une-remise-declaree"></a>
**« *YOU MAY PAY [1][A] LESS* » EST UNE REMISE QUE LE JOUEUR DÉCLARE** (356.4.a, 383.3.e, 420.4.b, 204.2, 356.2.b.1, task-219 —
`Orianna, Mechanical Marvel`, `Starry-Eyed Songstress`) : une remise OFFERTE (`CostModifier` `#une-remise-offerte`)
n'atteint aucun Total Cost par elle-même ; elle ouvre une seconde forme du geste (`AdditionalCost::Discount`,
`play:{id}:discount@{source}`) et s'applique avec les autres remises à la seule carte qui l'a déclarée depuis cette source
(`CostResolver` `#la-remise-declaree`). « *Once each turn* » se note au registre du tour à la finalisation (`TurnLedger`
`#les-capacites-utilisees`). Une remise qu'un coût additionnel offert déclenche se PAIE (`#une-remise-qui-se-paie`) : la
source s'épuise à la finalisation, les N unités amies prêtes se désignent à l'arrêt de coût (`ActivationExhaust::$amount`).
Le CPU prend la forme remisée du geste choisi (`TakesOfferedDiscount` `#aveu`, `decided_by` suffixé). Au plus un coût
déclaré par pose. Mesure : [task-219](../../../../../docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#mesures).
