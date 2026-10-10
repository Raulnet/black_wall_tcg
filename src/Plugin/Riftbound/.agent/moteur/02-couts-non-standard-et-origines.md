# Moteur Riftbound — Coûts non standard, origines d'un Play, annulation d'un ajout

> **Se consulte par ancre, jamais entier** : [`MOTEUR_INDEX.md`](../MOTEUR_INDEX.md) donne, pour chaque
> ancre et chaque titre, le fichier qui la porte. Corps déménagé **mot pour mot** depuis
> `.agent/moteur.md` (lignes 79 à 243 au commit `be3807e7`) par la task-146
> ([ADR 0076](../../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
<a id="les-couts-non-standard"></a>
**IL Y A SEPT FORMES DE COÛT NON STANDARD (357.2), ET TROIS NE SONT PAS DANS L'ÉNUMÉRATION.**
Quatre visent la **source** et se rangent dans `ActivationCost` — `exhaust` (415), `kill` (429),
`spend_buff` (702.2.b) et, depuis la task-102, `disempower` (443, offert seulement si la source est
Empowered : la 443.1.a.1 ferait « *nothing* », et un coût qui ne fait rien n'est pas payé). Les trois
autres vivent dans des **champs** d'`ActivationCosts`, pour la même raison structurelle — elles
rompent la phrase qui borne cette énumération, et elles portent un **montant** : l'XP (730.2), le
recyclage (417.6) et, depuis la task-114, la **défausse** (423).

<a id="deux-couts-qui-demandent"></a>
**DEUX DES SEPT POSENT UNE QUESTION, ET ELLES PARTAGENT L'ARRÊT.** Le recyclage laisse le choix des
cartes au joueur (417.6, « *X cards of the instructed player's choice* ») et la défausse fait de
même (423.1.a, « *The player performing the discard chooses which card(s)* »), donc les deux ouvrent
`SuspensionStage::ActivationCost` (schéma 1.44,
[ADR 0061](../../../../../docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md)), le NEUVIÈME arrêt.
Trois choses les distinguent des huit autres :

- **elles n'ont aucune branche « impayable »** : la 417.3 (« *the action must be able to be completed
  for the cost to be paid* », dont l'exemple EST `Vi, Destructive`) et la 403.3 les écartent de
  l'offre avant que l'item existe, là où un coût de base de déclenchée RETIRE la capacité
  (383.3.b.1). **La 423.4 ne s'applique à aucune des deux** : elle borne une INSTRUCTION, et un coût
  ne se paie pas « *as many as possible* » ;
- **ce ne sont PAS des ciblages** — la 417.6 écrit « *does not target the recycled cards* » —, donc
  rien n'entre dans la table de la 355.15 et aucune restriction de ciblage ne s'y applique. Ce qui
  est réemployé est le **balayage** d'une zone hors Board, jamais la table ;
- **c'est le seul arrêt dont le MASQUAGE ne se lise pas sur son `case`** : un recyclage désigne dans
  le Trash (108.2.d) et son `detail` voyage aux **deux** sièges — le seul `choice` à candidates de
  cartes qui ne se masque pas —, une défausse désigne dans la MAIN (108.7) et le sien est **ABSENT**
  pour l'autre siège, la forme de la 423.1.a mot pour mot.

**CE QUI DÉCIDE DE L'ÉNUMÉRATEUR EST LA COMPOSANTE IMPAYÉE, ET ELLE SE DÉRIVE** (⚖️ n°1 de la
task-114, option A, Raulnet 2026-09-14) : l'arrêt s'ouvre sur la **somme** des deux montants, donc
`remaining > recycle.amount` dit « la défausse » et le reste dit « le recyclage »
(`ActivationCosts::componentDueAt()`). **Aucun schéma ne monte** — un dixième `stage`, ou un champ de
plus sur `SuspendedResolution`, n'auraient fait que redire ce nombre. La dérivation vit sur le COÛT
et non chez l'énumérateur, parce que **trois** sites en dépendent : la zone énumérée, le masquage, et
le geste qui paie. Le vocabulaire est fermé (`ActivationCostComponent`, deux `case`).

**La garde de ZONE est le RETRAIT lui-même** : `PlayCard::discardForCost()` refuse une carte qui
n'est pas dans la main (423.1), `recycleForCost()` refuse l'inverse (417.6). C'est ce qui permet à
`Game/` de ne pas relire le corpus pour savoir quelle composante est due (§7.3).

**L'ORDRE de deux composantes est une CONVENTION nommée — la défausse d'abord** : `ActivationCosts`
porte ses deux composantes en CHAMPS et non en liste, donc l'ordre du texte n'est pas enregistré.
**Zéro carte du corpus n'écrit les deux**, donc rien ne décide aujourd'hui ; ce qu'il faudrait le
jour venu est un rang sur chaque composante, pas un arrêt de plus.

**Refermer l'arrêt est un PAS DU MOTEUR** (`RiftboundPaymentAction::completeActivationCost()`) : le
contrôleur a répondu à toutes les questions, donc ce qui reste — refermer, puis finaliser si le pool
couvre — ne décide plus rien.

<a id="un-cout-paye-ne-se-redemande-pas"></a>
**UN COÛT ADDITIONNEL PAYÉ NE SE REDEMANDE PAS À LA RELECTURE DE SON ITEM** (356.4.f.1, « *An optional
additional cost was "paid" if the player made the decision to pay it* »). `RiftboundPlayableCards::pending()`
relit l'item Pending par l'énumération de l'offre ; elle ne revérifie ni la désignation d'un coût
OBLIGATOIRE déjà sur la Chain, ni la forme DÉCLARÉE d'un coût optionnel que l'item porte
(`declaredOnlyTotal()` `#un-cout-deja-paye`) — sans quoi une défausse qui a vidé la main rendait la carte
injouable à sa relecture, et l'arrêt se refermait sur un item Pending que le pool couvre :
[task-178](../../../../../docs/tasks/task-178-les-retours-du-test-en-live.md#mesures-178-e5).

**Ce qui reste refusé porte son nom**, zéro occupant chacun : un montant de défausse que le plateau
DÉRIVE (`activated_cost:discard:amount:{forme}`) et une seconde défausse sur la même capacité
(`activated_cost:discard:twice`). Somme close des six, la carte que le **Replacement retardé** (391.3)
retient et remesures CPU :
[task-114](../../../../../docs/tasks/task-114-la-defausse-comme-cout-dactivation.md#mesures).

<a id="un-kill-qui-designe"></a>
**UNE TROISIÈME COMPOSANTE DEMANDE DEPUIS LA TASK-149 — un KILL qui DÉSIGNE sur le Board** (357.2,
429.1.a) : « *Kill a friendly unit or gear, [Exhaust]: [Add] [A][A]* » (`Malzahar, Fanatic`).
{@see \App\Plugin\Riftbound\Game\Play\ActivationKill} porte la population amie, choisie sous le même
arrêt (1.44) par un énumérateur de BOARD — une zone publique, donc la question voyage aux deux
sièges comme celle du recyclage — et payée par `Kill::byInstruction()`, donc un Replacement de mort
intercepte un coût comme il intercepte une instruction (370.1.a.1). L'ordre des composantes est
**défausse, Kill, recyclage** ; zéro carte n'en écrit deux. **La source est hors de la population** :
la tuer puis l'épuiser serait illégal (415.4), et ce moteur paie les coûts de soi à l'achèvement —
le moteur offre MOINS que la carte. Ce n'est pas `ActivationCost::Kill` (« *Kill this* »), qui ne
demande rien. Un `[Add]` qui l'écrit reste un `[Add]` (430.2) une fois le coût payé ; il n'est **pas**
une source de paiement de la 445.2.c (`RiftboundActivatedAdds` écarte toujours `ogn-113-298` : un
tap ne sait pas poser de question). Entrent `Malzahar`, `Escaped Grayback` et `Blade of the Ruined
King` — dont la 821 ne paie pas l'`[Equip]`, qui demande. Remesures :
[task-149](../../../../../docs/tasks/task-149-gemcraft-seer-mushroom-pouch-ava-achiever-convergent-mutation-dr-mundo-ekko-heimerdinger-et-malzahar.md#mesures).

<a id="recycler-la-source"></a>
**« *RECYCLE ME* » EST UN COÛT DE BASE QUI NE DEMANDE RIEN** (383.3.b, 417.3, task-149) : la 383.3.b
cite `Ekko, Recurrent` mot pour mot — « *[Deathknell] — Recycle me to ready your runes* » — et fait
du recyclage le coût de base de la déclenchée. La désignation est TRIVIALE, donc aucun arrêt ne
s'ouvre : au pas de finalisation, `PlayCard::payRecycledSourceBaseCost()` cherche la carte dans le
Trash de son propriétaire (la mort l'y a posée, 808.1.d, 429.2) et la recycle sous son Main Deck
(417.1), puis la capacité se finalise dans le MÊME pas. Une carte qui n'y est plus RETIRE la capacité
(417.3, 383.3.b.1). Le `then` redresse chaque rune du contrôleur (416). Tout autre recyclage de coût
de base garde un refus par son nom (`cost_gated:recycle:not_self`, `:amount`).

**L'XP se DÉPENSE (730.2)** — à côté des quatre ci-dessus, mais **pas dans la même énumération** : ces trois-là sont
fermées par « *la source paie avec elle-même* », or l'XP est marqué sur le **joueur** (729.1) et
n'est pas un Game Object (731). Il voyage donc dans un champ à lui, avec son **montant**, et se sert
dans le même `paidWith` sous `xp:{n}`. L'offre le vérifie comme elle vérifie un `exhaust` — une
capacité impayable n'est pas offerte —, et `PlayCard::assertXpPayable()` double le refus pour qui
contournerait la liste. **Un `[Equip]` n'en paie aucun** : la 821.1.c.6 le fait payer sans activer la
capacité, donc ce chemin rend un `CardCost` et refuse une composante XP.

**Les runes se tapent AVANT ou APRÈS la pose, jamais à la place du joueur.** Le chemin humain répond
par les `add:*` de la 445.2.c (le `detail` sert le **reste-à-payer**, jamais une combinaison
composée pour lui) ; le siège CPU tape d'abord et **achève** son paiement quand un surcoût naît de
la cible (809.1.c). Renoncer est une seconde sortie et pas une façon de payer : `unplay:{instance}`
applique la 445.2.a puis la 358.5. [ADR 0004](../../../../../docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md).

<a id="la-troisieme-origine"></a>
**LA 420.1.a A UNE TROISIÈME ORIGINE DEPUIS LA TASK-65, ET ELLE EST CONDITIONNELLE.** Le Trash
n'entre dans `PlayCard::fromOrigin()` que si l'appelant l'ouvre, et l'appelant ne l'ouvre que pour
une carte que **l'offre y a nommée** — un sort à `[Flow]` (829.1.b). Une carte au Trash n'est jamais
jouable parce qu'elle y est : c'est le « *By default* » de la règle lu à la lettre, et le refus a son
propre code (`not_playable_from_trash`).

**ET ELLE A UN SECOND APPELANT DEPUIS LA TASK-88** : une **Limited Action** de la 420.3.a. Ce qui
l'ouvre n'est plus seulement l'offre mais une INSTRUCTION — « *Play a unit from your trash* » —, et
la carte y est désignée à l'étape 2 comme n'importe quelle cible (355.9.a, 355.12). Le régime ne
change pas d'un mot : la zone reste conditionnelle, et c'est la clause qui la nomme
(`#le-play-en-resolution`).

<a id="la-cinquieme-origine"></a>
**ET UNE CINQUIÈME DEPUIS LA TASK-135 — la FACE CACHÉE** (811.1.b, schéma 1.51,
[ADR 0072](../../../../../docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md)). Elle suit le régime du
Trash mot pour mot — conditionnelle, ouverte par l'**offre** et par elle seule — et ce qui la
distingue est ce qu'elle emporte avec elle : le coût de base tombe à zéro (356.1.b), la destination
est forcée (811.1.d.1) et les cibles sont bornées (811.1.d.2). Voir `#jouer-depuis-la-face-cachee`.

<a id="la-quatrieme-origine"></a>
**ET IL Y EN A UNE QUATRIÈME DEPUIS LA TASK-94 — le BANNISSEMENT** (428, schéma 1.41,
[ADR 0056](../../../../../docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md)). « *Banish a friendly
unit, **then** play it, ignoring its cost* » (4 cartes) joue une carte depuis une zone que la
420.1.a n'ouvre à **personne** et que la 428.4.a réserve aux Game Effects : elle n'est donc ouverte
ni par l'offre ni par une clause, mais par le **pas LIÉ** — le `banish` que la même résolution vient
d'exécuter sur cette carte (359.3.e.14).

**Le lien est vérifié à la COMPILATION**, et c'est ce qui empêche la supposition : un
`target_binding` dont le pas lié n'est pas un `banish` est refusé par son nom
(`play:binding:{effet}`), sans quoi une carte liée à un `kill` se rejouerait depuis le Trash sans
que rien ne l'ait dit.

**Le coût du Flow REMPLACE l'imprimé** (829.1.c.1) et entre dans `CostResolver::totalFor()` par la
même porte : la 356.3, la 356.4 et le plancher de la 356.6 s'appliquent dessus. Un `power` sans
domaine y est un `[A]` (135.2.e.5) et non un domaine non dit — la lecture que la task-63 avait déjà
posée. **`originZone()` a cessé d'être binaire** au même commit : c'est un `match` qui **lève**, là où
tout ce qui n'était pas la Champion Zone revenait en MAIN — une reprise (358.5) d'un sort joué depuis
le Trash l'aurait fait apparaître en main, une carte de plus sans une erreur.

**Ce que la 829.1.b.1 remplace, et où** : au seul site où un sort **résolu** quitte la Chain
(359.3.d), un item dont `alternateCost` vaut `flow` va au **Bannissement**. Une reprise n'y passe
jamais — elle défait un item *Pending*, donc la carte revient au Trash. Détail et mesures :
[task-65](../../../../../docs/tasks/task-65-flow-et-le-trash-comme-origine.md).

**Une capacité déclenchée qui n'a aucune cible légale est RETIRÉE, et ce n'est pas le refus d'une
carte.** Pour une carte, la 355.8 la rend injouable et l'offre ne la porte pas ; une capacité,
personne ne l'a offerte — la 383.3.a.2 la retire de la Chain et la déclare « *to have not
triggered* » (`PlayCard::withdrawPendingAbility()` `#retiree`). Ce n'est **pas** la 359.3.e.6, qui
aurait laissé l'item résoudre ses **autres** instructions.

**Pourquoi les runes ont pu passer les premières, et ce que ça ne prouve pas.** Une capacité
`[Add]` se résout dès qu'elle est finalisée et **ne laisse passer ni Priority ni Focus**
(430.2, 430.2.a, 401.2, 337.2) — le corpus le rappelle sur les cartes elles-mêmes
(`Seal of Discord` : « Abilities that add resources can't be reacted to »). C'est donc la
seule famille qu'un moteur sans chaîne joue **exactement** comme le règlement l'écrit, et
pas un aperçu de ce que les autres coûteront. 430.2.b marque la frontière : un **sort** qui
ajoute des ressources, lui, reste sur la chaîne.

<a id="lannulation-suit-la-ressource"></a>
**L'ANNULATION SUIT LA RESSOURCE.** L'offre n'énumère `add:ready:` et `add:takeback:` que tant que
ce qu'elles ont produit est **encore dans le pool** — une offre doit être vraie, sans quoi
`#plus-de-legalactions` (« *`POST /action` vérifie l'appartenance à l'offre* ») serait un contrôle
sur une liste fausse. Quatre choses, et chacune est une façon de se tromper :

- **la garde est la MÊME fonction, jamais une seconde lecture du pool** — `AddAbility::
  stillInPool()` `#encore-la`, posée par `AddAbilities::takeBackResources()` avant de
  dépenser, par `RiftboundPaymentAction::poolHolds()` avant d'appeler, et par l'offre pour
  décider d'énumérer. **Elles étaient TROIS à lire le pool** avant cette tranche, dont deux
  qui devaient rendre le même verdict à l'octet près : `#jamais-deux-listes` appliqué à un
  prédicat plutôt qu'à une liste ;
- **une poche fléchée s'annule comme le reste** (377.2.b, task-104) : `stillInPool()` interroge la
  POCHE de sa capacité quand elle en a une (`#les-poches-flechees`), donc un `[Add]` borné reste
  annulable tant que sa poche est entière — lire le pool libre aurait répondu « non » sur une
  Energy que rien n'a dépensée ;
- **la marque est posée dans l'OFFRE et non dans `RiftboundBaseView`**, qui est l'autre
  endroit ayant le plateau sous la main. Son `of()` est **recopiée dans la projection**, donc
  la clef serait servie au navigateur — un second champ disant ce que `gestures` dit déjà
  (`RiftboundSeatGestures` `#pourquoi`) ;
- **une clef `undoable` absente LÈVE** (`RiftboundTurnActions` `#undoable-requis`) : un
  `?? true` réoffrirait le geste faux le jour d'un appelant distrait, un `?? false` ferait
  disparaître un geste légitime en silence, et les deux sont pires qu'un plantage. C'est la
  stance du `default` de `performEngineStep()` ;
- **`assertLegal` n'a PAS bougé** : le refus reste pour qui contourne la liste, avec son code
  (`RefusalCode::AddedResourcesSpent`). Une offre plus juste ne remplace pas une garde
  d'exécution — elle lui évite d'être la seule à parler.

<a id="429-1-nautorise-rien"></a>
**LA 430.1 N'AUTORISE AUCUNE ANNULATION**, vérifié au règlement : elle dit une phrase et une seule —
« *Adding is the action of putting resources into a player's Rune Pool* ». Le refus cite donc `430.1`
comme la règle de la **capacité défaite**, exactement comme `add:ready:` porte `430.2` dans l'offre,
et `stillInPool()` ne cite **aucun** numéro — c'est la borne qu'une annulation d'écran se donne, pas
une règle du jeu (`AddAbilities` `#undo`).


<a id="legion-depuis-le-trash"></a>
**UNE LEGION ABILITY OUVRE LE TRASH** (366.1, 812.1.c, task-179 — `Undying Legion`) : « *You may play me from your
trash for [X]* » est un coût qui remplace l'imprimé (`AlternatePlayCost::Legion`, schéma 1.76), offert au Trash tant
qu'une AUTRE carte a été finalisée par ce siège ce tour (`AnotherCardFinalizedThisTurn`), par le même balayage que le
`[Flow]` (`RiftboundPlayableCards::fromTrash()`). Il ne bannit rien à la sortie de Chain. Mesure : [task-179](../../../../../docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md#mesures).

<a id="le-trash-ouvert"></a>
**UNE PASSIVE DU BOARD OUVRE LE TRASH DE SON CONTRÔLEUR AU COÛT IMPRIMÉ** (420.1.a, 366.1, task-202 — `Endless
Riches`, « *You may play cards from your trash* »). `OptionalPlayShape::opensTrashToPlay()` lit la forme exacte (un
`play` `each` sans filtre depuis le Trash du contrôleur) ; `RiftboundPlayableCards::fromTrash()` offre chaque carte du
Trash du siège pour son coût IMPRIMÉ (la 356 dessus) tant qu'un objet du Board qu'il contrôle porte la permission,
après le `[Flow]` et la Legion (un geste par carte). L'item porte `AlternatePlayCost::TrashPermission` (schéma 1.89,
ADR 0127) et ne bannit rien par lui-même. Une carte jouée depuis le Trash ne s'y compte pas dans « *for each card in
your trash* » (354 → 356, `CostResolver::countedInTrash()`). Mesure : [task-202](../../../../docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md#mesures).

<a id="joue-depuis-la-main"></a>
**« *IF YOU PLAYED THIS FROM YOUR HAND* » LIT L'ORIGINE DE L'ITEM QUI RÉSOUT** (420.1.a, 811.3, task-180 — `Back Off`) :
`SourceWasPlayedFromHand` relit `ChainItem::$origin` sur l'item dont l'instance est la source de la résolution ; joué
depuis la face cachée (811.1.c.3), il répond non. Rien n'est stocké de plus. Mesure : [task-180](../../../../../docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md#mesures).

<a id="disempower-en-effet"></a>
**DISEMPOWER EST AUSSI UN EFFET** (443.1, 443.1.a.1, 391.2, task-195 — `Sanction`, `Tomb-Raider Barbara`).
`ExecutableEffect::Disempower` (`#disempower`) : une cible, aucun nombre, aucun cri ; un objet hors du Board est ignoré,
un objet non Empowered ne change pas. L'inverse retardé de `Sanction` (« *Disempower it at end of turn* ») passe par la
capacité retardée liée existante. Mesure : [task-195](../../../../../docs/tasks/task-195-ven-rangs-34-a-55-de-resonating-strike-a-applied-researchers.md#mesures).

<a id="la-provenance-dune-forme"></a>
**UNE FORME DU GESTE DE JEU A UNE PROVENANCE** (356.2.b.1, 356.1.a, 366.2.a, task-206 — `Dragon Roost`, `Jhin, Meticulous
Killer`, `Syndra, Transcendent`). L'offre compose les formes imprimées, celles qu'un objet du Board accorde (un coût
qu'un lieu offre à tout joueur et la Location qu'il impose, 355.2.b ; un `[Repeat]` accordé aux sorts en main) et celles
qu'un fait du tour ouvre (un coût qui remplace l'imprimé, seconde forme de la même instance). La provenance s'écrit en
queue de l'identifiant (`play:…@{instance}`, `@turn`), se stocke sur l'item (`ChainItem` `#la-provenance-de-la-forme`,
schéma 1.92, ADR 0132) et `PlayCard::begin()` la vérifie à l'étape 2 (`#la-provenance`) : déclarée = offerte, objet
encore sur le Board. Plusieurs instances de `[Repeat]` s'offrent en combinaisons (820.1.c.2, `repeat.{rangs}`), une
exécution répétée choisit SON mode (820.2). Mesure : [task-206](../../../../../docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md#mesures).

<a id="bannir-pour-payer"></a>
**« *BANISH A UNIT OR GEAR FROM YOUR TRASH* » EST UN COÛT QUI DÉSIGNE** (357.2, 428, task-213 — `Iron Revenant`) : le jumeau
du recyclage listé comme coût, `ActivationBanish` `#bannir-pour-payer` — une carte du Trash du contrôleur, demandée à
l'arrêt du coût (`ActivationCostComponent::Banish`, dérivée du `remaining`, aucun schéma) et payée par
`PlayCard::banishForCost()`. Mesure : [task-213](../../../../../docs/tasks/task-213-rad-rangs-111-a-144-de-mechanical-bandit-a-realm-of-death.md#mesures).

<a id="un-cout-a-deux-formes"></a>
**« *[A] OR EXHAUST A FRIENDLY UNIT* » EST UN COÛT D'ACTIVATION À DEUX FORMES** (818.1.c.3, 355.15, task-219 — `Blade of the
Exile`) : une alternative dont une forme demande autre chose que le Rune Pool se compile en une `ActivationCosts` par
forme (`RiftboundEffectCompiler` `#deux-formes`) ; l'offre sert une activation par forme (`activate:{id}:{rang}@{forme}`,
`RiftboundTurnActions` `#la-forme-dun-cout`), l'item garde la forme déclarée (`ChainItem::COST_FORM`, une clef de
`choices`, aucun schéma) et tout lecteur d'un item la relit par `RiftboundActivation::forItem()`. Un « *pay either cost* »
de ressources seules reste tranché par le paiement. L'`[Equip]` de Blade n'est pas offert tant que son Effect Text
(`[Ganking]` accordé au porteur) n'est pas honoré (`#effect-text-honore`). Mesure : [task-219](../../../../../docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#mesures).
