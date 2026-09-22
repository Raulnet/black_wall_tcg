# État du moteur de partie

**Ce fichier décrit l'INSTANT T du moteur de partie** — ce qu'il fait aujourd'hui, ce qu'il refuse
et ce que chaque refus attend. Sa doctrine est celle de `.agent/roadmap.md` § « Mis de côté » :
écarter est permis, écarter en silence ne l'est pas, et chaque ligne porte **ce qui la
débloquerait**.

Le RÉCIT — comment chaque pièce est arrivée, ce qu'elle a mesuré, ce qu'elle a corrigé — vit dans le
dossier de la task qui l'a livrée (`docs/tasks/task-NN-*.md`, section `## Journal des .agent` ou
`## Mesures`) ; les DÉCISIONS vivent en ADR (`docs/adr/README.md`). Voir
`.agent/conventions.md` § « Où va l'historique ».

> Découpage de ce fichier : [ADR 0001 — Le découpage de `.agent/moteur.md`](../docs/adr/0001-le-decoupage-de-moteur-md.md).

### Cycle de vie de partie (`SessionStatus` + workflow, `docs/getdesign.md` §12.12)

| Écarté | Pourquoi | Ce qui le débloque |
|---|---|---|
| Place `draft` | Rien ne crée de session avant son montage : `RiftboundStartGameSession` écrit la session **et** le snapshot 0 dans le même geste, et `POST /api/sessions` la crée complète. | Un écran de création en plusieurs étapes qui persiste avant que les sièges soient arrêtés. |
| Place `abandoned` | Aucune route, aucun bouton n'abandonne une partie. Une place que rien n'atteint est un état inatteignable de plus dans le `match` de chaque appelant. | Un `POST /api/sessions/{id}/abandon`, ou une purge des parties humaines jamais reprises. |

**`winnerIndex` et `conclude` ont leur producteur** : une partie se conclut réellement, et par les
points (469.1/469.2) dans 100 % des parties CPU vs CPU mesurées.
[ADR 0002](../docs/adr/0002-winnerindex-et-conclude-ne-sont-plus-ecartes.md).

> Le renommage `in_progress` → `playing` que la maquette propose est **refusé**, pas écarté : il
> casserait les lignes existantes et l'index `(game_id, status)` pour un synonyme.

**La machine a QUATRE transitions.** `begin_play` (118) et `conclude` (472) gardent le monopole du
sens de la marche ; `rewind_to_setup` et `rewind_to_play` ramènent une partie sur le statut qu'un
**état repris** implique (`POST /api/sessions/{id}/rollback`) et ne vont que vers l'arrière, gardées
par les **mêmes** questions lues à l'envers. Le retour arrière n'ajoute donc **aucune** méthode à
`GameSessionLifecycleInterface`, et un second jeu l'aura sans écrire une ligne.

**La mécanique ne décide rien, et la décision ne touche pas au plateau** — deux choses découplées
et balisées ([ADR 0066](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
`Game/` applique des valeurs de décision, `Game/Decision/` lit des vues, `Service/GameSetup/` est
l'arbitre entre les deux. Le tableau ci-dessous nomme, par genre d'attente, la politique CPU qui
RÉPOND — un aveu, jamais une stratégie : ce qu'un siège décide viendra du plan de jeu et des
simulations.

### Contrat d'état pour le front (`awaiting.kind`, §12.12)

Le vocabulaire est **fermé** — neuf valeurs, et les neuf ont un producteur **et** un répondeur
depuis le 2026-08-26, ce que `SeatDecisionContractTest` `#plus-aucune-orpheline` affirme au lieu de
le laisser deviner. La forme servie de chaque `detail` est le contrat de `.agent/routing.md` ;
ce tableau dit qui produit, qui répond et sous quelle règle.

| `kind` | Règle | Ce qui l'ouvre | Politique CPU (un aveu, jamais une stratégie) |
|---|---|---|---|
| `mulligan` | 117 | le Setup, siège par siège | `keeps_for:{critère}`, ou `unplayable_first_turn` en repli |
| `discretionary` | 410.1 | la Main Phase | `first_play_activate_move` — deux voisins nommés, `first_play_move_activate` et `first_play_then_first_move`. **Aucun des trois ne CACHE** (421, `#cacher-une-carte`) |
| `pay` | 444 | un item Pending que le pool ne couvre pas ; le coût de base d'une déclenchée (383.3.b) ; son coût **optionnel** (383.3.a) | `most_runes_ready` ; `declines_optional_costs` |
| `reaction` | 309.1.a | un **sort** finalisé qui *lingers* (359.3.c) | `pass_always` (le défaut) — deux voisins nommés, `first_reaction` et `best_score:{profil}` |
| `showdown` | 308.1.a | un Showdown ouvert, au détenteur du Focus | `pass_focus_always` (le défaut) — un voisin nommé, `first_showdown_play` |
| `target` | 355.8 | un sort qui cible (355.5) ; une capacité **déclenchée** qui cible (355.5.b) ; un **sort sur la Chain** qu'un contre vise (355.9.a.2, 425) ; une **carte dans une zone hors Board** qu'un effet fait jouer (355.9.a, 419.3 — `#le-play-en-resolution`) ; un **JOUEUR** (355.9.a — `#choisir-un-joueur`) ; **jusqu'à N objets** (355.13 — `#jusqu-a-n-objets`) | `first_legal_target` — il désigne les premières candidates jusqu'à N, **jamais `done` tant qu'une candidate reste** |
| `choice` | 422.1.a / 383.3.b / 355.3 / 436.1 / 449.1 / **383.3.a.3** | une carte de la main à désigner ; un coût de base ; un **mode** à puces ; le dessus du Main Deck à **prédire** ; une **case** du Board où envoyer une unité ; un **coût qu'un « you may » demande en RÉSOLUTION** | `first_card_in_hand` ; `first_mode` ; `keeps_top_card` ; `first_location` ; `declines_optional_costs` |
| `order_triggers` | 382 (383.3.d) | un lot de **plusieurs** déclenchements d'un même siège | `offer_order` |
| `none` | — | le moteur n'attend personne | — |

**Une question à réponse unique ne se pose pas** — le moteur la tranche sans insérer de pas : le
pool qui couvre (444), une cible légale unique (355.10.d.2), un lot d'un seul déclenchement
(383.3.d). **Un coût OPTIONNEL est la seule exception** (383.3.a) : payer sans demander déciderait
*oui* à la place du contrôleur.

<a id="plus-de-legalactions"></a>
**`legalActions` N'EST PAS SERVI**, et chaque fois qu'un texte du dépôt écrit « X est dans
`legalActions` », il faut lire « X est dans l'**offre du moteur** ». La clef est **absente** de
`GET /state` — ni `null`, ni `[]` — et le front **compose** l'identifiant du geste qu'il envoie ;
`POST /action` en vérifie l'appartenance à cette même offre, donc rien ne devient « accepté parce
que bien formé ». L'offre a **trois lecteurs** : `unplayable` par carte, cette validation, et les
`alternatives` du journal. [ADR 0003](../docs/adr/0003-le-retrait-de-legalactions.md).

**Deux identifiants ne désignent RIEN et referment pourtant une question** — `predict:{rang}:keep`
(436.1.a) et, depuis la task-132, **`target:{rang}:done`** (355.13, `#jusqu-a-n-objets`). Ce sont
des réponses de la MÊME offre, posées en **QUEUE** pour qu'une politique qui prend la première ne
renonce pas par accident.

<a id="les-couts-non-standard"></a>
**IL Y A SEPT FORMES DE COÛT NON STANDARD (357.2), ET TROIS NE SONT PAS DANS L'ÉNUMÉRATION.**
Quatre visent la **source** et se rangent dans `ActivationCost` — `exhaust` (414), `kill` (428),
`spend_buff` (702.2.b) et, depuis la task-102, `disempower` (442, offert seulement si la source est
Empowered : la 442.1.a.1 ferait « *nothing* », et un coût qui ne fait rien n'est pas payé). Les trois
autres vivent dans des **champs** d'`ActivationCosts`, pour la même raison structurelle — elles
rompent la phrase qui borne cette énumération, et elles portent un **montant** : l'XP (730.2), le
recyclage (416.6) et, depuis la task-114, la **défausse** (422).

<a id="deux-couts-qui-demandent"></a>
**DEUX DES SEPT POSENT UNE QUESTION, ET ELLES PARTAGENT L'ARRÊT.** Le recyclage laisse le choix des
cartes au joueur (416.6, « *X cards of the instructed player's choice* ») et la défausse fait de
même (422.1.a, « *The player performing the discard chooses which card(s)* »), donc les deux ouvrent
`SuspensionStage::ActivationCost` (schéma 1.44,
[ADR 0061](../docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md)), le NEUVIÈME arrêt.
Trois choses les distinguent des huit autres :

- **elles n'ont aucune branche « impayable »** : la 416.3 (« *the action must be able to be completed
  for the cost to be paid* », dont l'exemple EST `Vi, Destructive`) et la 402.3 les écartent de
  l'offre avant que l'item existe, là où un coût de base de déclenchée RETIRE la capacité
  (383.3.b.1). **La 422.4 ne s'applique à aucune des deux** : elle borne une INSTRUCTION, et un coût
  ne se paie pas « *as many as possible* » ;
- **ce ne sont PAS des ciblages** — la 416.6 écrit « *does not target the recycled cards* » —, donc
  rien n'entre dans la table de la 355.15 et aucune restriction de ciblage ne s'y applique. Ce qui
  est réemployé est le **balayage** d'une zone hors Board, jamais la table ;
- **c'est le seul arrêt dont le MASQUAGE ne se lise pas sur son `case`** : un recyclage désigne dans
  le Trash (108.2.d) et son `detail` voyage aux **deux** sièges — le seul `choice` à candidates de
  cartes qui ne se masque pas —, une défausse désigne dans la MAIN (108.7) et le sien est **ABSENT**
  pour l'autre siège, la forme de la 422.1.a mot pour mot.

**CE QUI DÉCIDE DE L'ÉNUMÉRATEUR EST LA COMPOSANTE IMPAYÉE, ET ELLE SE DÉRIVE** (⚖️ n°1 de la
task-114, option A, Raulnet 2026-09-14) : l'arrêt s'ouvre sur la **somme** des deux montants, donc
`remaining > recycle.amount` dit « la défausse » et le reste dit « le recyclage »
(`ActivationCosts::componentDueAt()`). **Aucun schéma ne monte** — un dixième `stage`, ou un champ de
plus sur `SuspendedResolution`, n'auraient fait que redire ce nombre. La dérivation vit sur le COÛT
et non chez l'énumérateur, parce que **trois** sites en dépendent : la zone énumérée, le masquage, et
le geste qui paie. Le vocabulaire est fermé (`ActivationCostComponent`, deux `case`).

**La garde de ZONE est le RETRAIT lui-même** : `PlayCard::discardForCost()` refuse une carte qui
n'est pas dans la main (422.1), `recycleForCost()` refuse l'inverse (416.6). C'est ce qui permet à
`Game/` de ne pas relire le corpus pour savoir quelle composante est due (§7.3).

**L'ORDRE de deux composantes est une CONVENTION nommée — la défausse d'abord** : `ActivationCosts`
porte ses deux composantes en CHAMPS et non en liste, donc l'ordre du texte n'est pas enregistré.
**Zéro carte du corpus n'écrit les deux**, donc rien ne décide aujourd'hui ; ce qu'il faudrait le
jour venu est un rang sur chaque composante, pas un arrêt de plus.

**Refermer l'arrêt est un PAS DU MOTEUR** (`RiftboundPaymentAction::completeActivationCost()`) : le
contrôleur a répondu à toutes les questions, donc ce qui reste — refermer, puis finaliser si le pool
couvre — ne décide plus rien.

**Ce qui reste refusé porte son nom**, zéro occupant chacun : un montant de défausse que le plateau
DÉRIVE (`activated_cost:discard:amount:{forme}`) et une seconde défausse sur la même capacité
(`activated_cost:discard:twice`). Somme close des six, la carte que le **Replacement retardé** (390.3)
retient et remesures CPU :
[task-114](../docs/tasks/task-114-la-defausse-comme-cout-dactivation.md#mesures).

**L'XP se DÉPENSE (730.2)** — à côté des quatre ci-dessus, mais **pas dans la même énumération** : ces trois-là sont
fermées par « *la source paie avec elle-même* », or l'XP est marqué sur le **joueur** (729.1) et
n'est pas un Game Object (731). Il voyage donc dans un champ à lui, avec son **montant**, et se sert
dans le même `paidWith` sous `xp:{n}`. L'offre le vérifie comme elle vérifie un `exhaust` — une
capacité impayable n'est pas offerte —, et `PlayCard::assertXpPayable()` double le refus pour qui
contournerait la liste. **Un `[Equip]` n'en paie aucun** : la 821.1.c.6 le fait payer sans activer la
capacité, donc ce chemin rend un `CardCost` et refuse une composante XP.

**Les runes se tapent AVANT ou APRÈS la pose, jamais à la place du joueur.** Le chemin humain répond
par les `add:*` de la 444.2.c (le `detail` sert le **reste-à-payer**, jamais une combinaison
composée pour lui) ; le siège CPU tape d'abord et **achève** son paiement quand un surcoût naît de
la cible (809.1.c). Renoncer est une seconde sortie et pas une façon de payer : `unplay:{instance}`
applique la 444.2.a puis la 358.5. [ADR 0004](../docs/adr/0004-les-runes-qui-reviennent-d-une-reprise.md).

<a id="la-troisieme-origine"></a>
**LA 419.1.a A UNE TROISIÈME ORIGINE DEPUIS LA TASK-65, ET ELLE EST CONDITIONNELLE.** Le Trash
n'entre dans `PlayCard::fromOrigin()` que si l'appelant l'ouvre, et l'appelant ne l'ouvre que pour
une carte que **l'offre y a nommée** — un sort à `[Flow]` (829.1.b). Une carte au Trash n'est jamais
jouable parce qu'elle y est : c'est le « *By default* » de la règle lu à la lettre, et le refus a son
propre code (`not_playable_from_trash`).

**ET ELLE A UN SECOND APPELANT DEPUIS LA TASK-88** : une **Limited Action** de la 419.3.a. Ce qui
l'ouvre n'est plus seulement l'offre mais une INSTRUCTION — « *Play a unit from your trash* » —, et
la carte y est désignée à l'étape 2 comme n'importe quelle cible (355.9.a, 355.12). Le régime ne
change pas d'un mot : la zone reste conditionnelle, et c'est la clause qui la nomme
(`#le-play-en-resolution`).

<a id="la-cinquieme-origine"></a>
**ET UNE CINQUIÈME DEPUIS LA TASK-135 — la FACE CACHÉE** (811.1.b, schéma 1.51,
[ADR 0072](../docs/adr/0072-schema-1-51-la-face-cachee-comme-origine.md)). Elle suit le régime du
Trash mot pour mot — conditionnelle, ouverte par l'**offre** et par elle seule — et ce qui la
distingue est ce qu'elle emporte avec elle : le coût de base tombe à zéro (356.1.b), la destination
est forcée (811.1.d.1) et les cibles sont bornées (811.1.d.2). Voir `#jouer-depuis-la-face-cachee`.

<a id="la-quatrieme-origine"></a>
**ET IL Y EN A UNE QUATRIÈME DEPUIS LA TASK-94 — le BANNISSEMENT** (427, schéma 1.41,
[ADR 0056](../docs/adr/0056-schema-1-41-le-bannissement-comme-origine.md)). « *Banish a friendly
unit, **then** play it, ignoring its cost* » (4 cartes) joue une carte depuis une zone que la
419.1.a n'ouvre à **personne** et que la 427.4.a réserve aux Game Effects : elle n'est donc ouverte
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
[task-65](../docs/tasks/task-65-flow-et-le-trash-comme-origine.md).

**Une capacité déclenchée qui n'a aucune cible légale est RETIRÉE, et ce n'est pas le refus d'une
carte.** Pour une carte, la 355.8 la rend injouable et l'offre ne la porte pas ; une capacité,
personne ne l'a offerte — la 383.3.a.2 la retire de la Chain et la déclare « *to have not
triggered* » (`PlayCard::withdrawPendingAbility()` `#retiree`). Ce n'est **pas** la 359.3.e.6, qui
aurait laissé l'item résoudre ses **autres** instructions.

**Pourquoi les runes ont pu passer les premières, et ce que ça ne prouve pas.** Une capacité
`[Add]` se résout dès qu'elle est finalisée et **ne laisse passer ni Priority ni Focus**
(429.2, 429.2.a, 400.2, 337.2) — le corpus le rappelle sur les cartes elles-mêmes
(`Seal of Discord` : « Abilities that add resources can't be reacted to »). C'est donc la
seule famille qu'un moteur sans chaîne joue **exactement** comme le règlement l'écrit, et
pas un aperçu de ce que les autres coûteront. 429.2.b marque la frontière : un **sort** qui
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
**LA 429.1 N'AUTORISE AUCUNE ANNULATION**, vérifié au règlement : elle dit une phrase et une seule —
« *Adding is the action of putting resources into a player's Rune Pool* ». Le refus cite donc `429.1`
comme la règle de la **capacité défaite**, exactement comme `add:ready:` porte `429.2` dans l'offre,
et `stillInPool()` ne cite **aucun** numéro — c'est la borne qu'une annulation d'écran se donne, pas
une règle du jeu (`AddAbilities` `#undo`).

<a id="le-smart-pass"></a>
**LE SMART PASS** — quand une fenêtre s'ouvre sur un siège **humain** dont l'offre ne porte que la
passe, le moteur passe pour lui : un pas, un snapshot, **aucune ligne de `session_decisions`**
(des alternatives vides ne sont pas une décision). Il couvre **deux** fenêtres, la 338.1 (Priority)
et le Showdown (347.2, Focus). Quatre bornes :

- **il lit « la fenêtre est ouverte » et non « l'état est Closed »** : un item **Pending** ferme
  aussi l'état (354.1) et n'est pas une fenêtre — c'est un DEVOIR (337.1), et personne n'y détient
  Priority (312.1.b). Une **résolution suspendue** (419.3) n'en est pas une non plus
  (`RiftboundSeatOffer::smartPasses()` `#ni-la-419-3`) ;
- **il lit la LISTE ENTIÈRE de la fenêtre**, pas une liste de cartes : la 338.1.a et la 347.1
  écrivent « *Play a Card **or Activated Ability*** », donc « une seule action, la passe » se lit
  « rien à répondre » **quel que soit le genre de la réponse** ;
- **il ne juge aucune réponse**, et **il ne regarde pas le contrôleur du siège** — ça se lit dans
  `game_session_seats`, pas sur un plateau. Un siège CPU garde son chemin **et sa ligne de journal**,
  dont `alternatives` porte ce qu'il a **décliné** ;
- **`smartPass()` porte un `match` qui LÈVE** — Chain non vide → Priority (338.1.b), Showdown →
  Focus (347.2), et rien d'autre. Ce sont trois passes distinctes et les confondre est une faute de
  règle. La **Chain se lit AVANT le Showdown** : un Showdown dont la Chain n'est pas vide est
  d'abord un Closed State (310.2, 336).

[ADR 0005](../docs/adr/0005-le-smart-pass.md). **Écarté nommément** : le mode MANUAL du §46 et la
fuite d'information du §47, sans objet en solo contre un CPU, à rouvrir le jour d'un PvP.

**Trois passes, trois identifiants, et les confondre est une faute de règle** : `pass` finit une
phase (305), `chain:pass_priority` rend la parole sur la Chain (339), `showdown:pass_focus` fait
tourner le Focus — et c'est elle seule que la 347.2.a compte pour fermer la fenêtre.

<a id="un-lot-nest-pas-un-pas"></a>
**UN LOT DE DÉCLENCHEMENTS QUI ATTEND SON ORDRE N'EST PAS UN PAS DU MOTEUR** (383.3.d).
`engineStepIsOutstanding()` répond `false` tant que `pendingTriggers()->awaitedSeat()` nomme
quelqu'un, parce que `advance()` pose la question du **moteur** avant celle du **siège** et que seul
`RiftboundTurnEngine::awaitedSeat()` lisait le lot. Sans ça, un lot doublé d'une tâche de tour
(315-317) faisait gagner la tâche, dont `RiftboundTriggerDetector::detect()` **LÈVE** — drainer la
file d'événements par-dessus écraserait des déclenchements que rien ne pourrait reconstruire
(`Boardgame` `#transitoire`). Le lot est la question d'un siège, que la branche des sièges dispatche
déjà. Récit et mesure :
[task-70](../docs/tasks/task-70-stun.md#mesures).

<a id="showdown-ne-se-refermait-pas"></a>
**IL N'EXISTE QU'UNE LISTE DE PAS DE MOTEUR**, et c'est ce qu'une fenêtre de Showdown qui ne se
refermait pas a coûté : `RiftboundAdvanceSession::engineStepIsOutstanding()` `#un-seul-lecteur` est
la source unique (« reste-t-il un pas que le moteur ferait seul sur ce plateau ? »),
`performEngineStep()` dispatche la **même** liste dans l'ordre du règlement, et un désaccord entre
les deux **lève**. La projection n'ajoute que ce qui lui est propre — la 117 d'un siège CPU et « le
siège attendu répondra-t-il tout seul ? », deux questions de `game_session_seats` et non de plateau.
Récit et mesure : [task-19](../docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#showdown-ne-se-refermait-pas).

<a id="long-etait-vert-sur-un-gel"></a>
**UNE PARTIE CPU CONTRE CPU S'ARRÊTE POUR DEUX RAISONS — elle est gagnée, ou le moteur a perdu le
fil — et un parcours qui ne les sépare pas ne prouve pas ce que son titre annonce.** Un gel rend
`awaiting: none` sans règle citée, exactement comme une victoire ; le seul garde est
`lifecycle === 'finished'`, que `session-skeleton.spec.js` demande désormais. C'est le seul chiffre
de ce dépôt à avoir été publié faux, et il l'a été parce que le parcours ne demandait jamais à la
partie si elle était finie. Récit et mesure :
[task-19](../docs/tasks/task-19-plateau-v2-le-js-ne-decide-rien.md#long-etait-vert-sur-un-gel).

**Une capacité ACTIVÉE traverse le même Process of Play qu'une carte** (399, 401-406) et entre dans
les **trois** fenêtres — Main Phase, 338.1.a et 347.1 — par le même énumérateur et le même
exécuteur. La permission est lue sur la **capacité** et jamais sur la fenêtre appelante
(`ActivationPermission`), et la vérification est un **aiguillage** : elle teste les deux fenêtres
puis **retombe** sur les trois bornes (806.2, 813.2 — une permission *ajoute* une fenêtre sans en
retirer aucune).

**`[Reaction]` se lit DEUX fois et c'est voulu** : `RiftboundEffectCompiler` l'**ignore** en
compilant (813.3, « *It is only Permission* ») et le **demande** par `isReaction()`. La lecture est
**surchargée** plutôt que doublée pour la Reaction conditionnelle d'`[Ambush]` (822.1.b) :
`wouldHaveReaction()` lit d'abord la forme nue, puis la circonstance. La 811.6 (une carte cachée qui
gagne le mot-clef) **s'y est ajoutée de la même façon** depuis la task-135, et dans la MÊME méthode
comme ce docblock l'annonçait depuis la task-29 : ce qu'elle lit est l'ÉTAT — être dans une Facedown
Zone — et jamais un mot-clef imprimé, la 811.3 laissant une carte `[Hidden]` se jouer normalement
depuis la main (`#jouer-depuis-la-face-cachee`).

<a id="la-pile-de-continuations"></a>
**Une résolution SAIT S'ARRÊTER pour demander** (419.3) : `EffectExecutor` rend le rang de
l'instruction au lieu de l'exécuter, le plateau porte l'arrêt et `resumeResolution()` reprend au rang
**suivant**. Le plateau porte aussi **lequel des neuf arrêts** est ouvert (`SuspensionStage`, schéma
1.44) — neuf moments écrivent le même objet, donc rien d'autre ne le dirait, et c'est lui qui décide
**quel énumérateur** répond quand plusieurs questions se posent sous le même genre. Ce qui reste NON
payé de la 419.3 est le **rejeu depuis une zone**, sans occupant exécutable.

**Ce que le plateau porte est une PILE depuis le schéma 1.49** (task-124,
[ADR 0070](../docs/adr/0070-schema-1-49-la-pile-de-continuations.md)) : `Boardgame::$continuations`,
une liste de **frames** dont la TÊTE est la question ouverte et dont les frames dessous attendent.
L'enregistrement plat de la 1.15 tenait neuf arrêts sans jamais empiler — chacun demande quelque
chose à celui qui exécute, il répond, la résolution repart, et 340.1 comme 321 interdisent qu'autre
chose se produise entretemps. **Ce qui casse cette forme est la 419.3 appliquée à un SORT** : il
« *lingers* » (359.3), la fenêtre de la 359.3.c s'ouvre à l'**autre** siège, et deux résolutions
peuvent être ouvertes à la fois.

**RIEN DU CONTRAT N'A BOUGÉ** : les neuf arrêts, leurs énumérateurs, `awaiting.detail`, les
identifiants d'action et `advance()` (un pas, un snapshot) opèrent sur la **tête**, c'est-à-dire sur
ce qu'ils lisaient déjà. Une frame PARQUÉE — `awaitsChainItem`, l'item dont elle attend la sortie de
Chain — n'attend **personne** et laisse la Chain avoir le sol. **Mesuré sur 60 parties CPU contre
CPU** (32 197 snapshots) : profondeur maximale **1**, aucune frame parquée, aucun payload portant
encore la clef `suspended` ([task-124](../docs/tasks/task-124-la-pile-de-continuations.md#mesures)).

**⚠️ ET LES DEUX FAMILLES QUE LA PILE DEVAIT DÉBLOQUER RESTENT DEHORS, chacune pour une raison
MESURÉE et non pour l'absence de la pile** — c'est le résultat de la task-124, publié tel quel :
`play:spell` (`#le-play-en-resolution`) et `would_instead:die:optional` (`#le-replacement-optionnel`).

<a id="reveler-une-main-un-regard"></a>
**RÉVÉLER (424) A DEUX FORMES, ET AUCUNE DES DEUX N'EST UN ARRÊT DE PLUS** (task-99).

**La MAIN d'un joueur désigné** (424.3.a) se présente en entier — aucun nombre, la main courante
(`EffectStep` `#deux-formes-un-nombre`) —, et le `choose` qui suit cherche dans **cette** main :
`TargetRequirement::$zoneOwner` dit à qui est la zone hors Board, là où la 88 ne connaissait que
celle du choisisseur. Le ROLE voyage et jamais le rang — la question se pose à l'étape 2 du Process
of Play, où aucune table de cibles n'est encore lue, et la 485 ne met qu'un adversaire en face
(`RiftboundEffectCompiler` `#le-role-plutot-que-le-rang`). **Elle ne se masque PAS** : la 424.1 la
présente « *to all players* », donc c'est la seule main de ce moteur dont les candidates soient
publiques (`TargetRequirement` `#une-main-revelee-est-publique`).

**« *Look at the top N, you may reveal one from among them and draw it, then recycle the rest* »**
(424.4.a) est une **COMPOSITION** de deux arrêts déjà écrits, et le genre `choice` gagne une SOURCE
sans gagner un arrêt (⚖️ n°2 de la task-99, option A) : le regard est un `predict` qui ne pose
aucune question — personne n'y recycle (436.1) —, le « you may » est le `ResolutionCost` NU de la
383.3.a.3, et **accepter REMPLACE cet arrêt par celui de la 436.1 au même rang**. C'est le geste
que la 81 avait écrit pour un `play` (`LimitedPlay` `#deux-questions-un-rang`), repris pour une
seconde question.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** (⚖️ n°3, option A) : les N cartes se relisent du
dessus du deck à chaque question, et ce que le pas de recyclage a besoin de savoir — une carte
est-elle partie — voyage par la table de cibles de la 355.15.

**`ExecutableEffect::Recycle` (416) entre pour UNE forme**, « *recycle the rest* » : le geste servait
déjà trois sites depuis la task-87, ce qui manquait était une façon pour une **carte** de le
demander. Toute autre forme garde un refus par son nom.

**La politique CPU DÉCLINE** (`declines_optional_costs`), donc un siège CPU recycle tout et ne
pioche jamais par ces huit cartes : c'est l'aveu, et la mesure le publie. Somme close des quatorze
et remesures : [task-99](../docs/tasks/task-99-reveler-une-main-un-regard.md#mesures).

<a id="choisir-dans-un-lot-regarde"></a>
**ET LA COMPOSITION A DEUX SORTIES DE PLUS — JOUER, ou METTRE EN MAIN** (task-136, ⚖️ n°1 option A).
« *Reveal the top 2 of your Main Deck. You may play one. Then recycle the rest.* » (`Rek'Sai, Swarm
Queen` ×2, `Void Burrower`, `Void Rush`) et « *Look at the top 3. Put 1 into your hand and recycle
the rest.* » (`Stacked Deck`) sont le **même** geste du règlement que la 424.4.a, à ceci près que ce
qu'on fait de la carte prise est un **Play** (419.3) ou un changement de zone (124) au lieu d'une
pioche.

**LES TROIS NŒUDS COMPILENT EN UN SEUL PAS**, et c'est ce qui les sépare de la 99 : le « *you may* »
de tête enveloppe le geste **entier** — « *you may reveal …* » (`Rek'Sai`), « *you may exhaust me to
reveal …* » (`Void Burrower`) —, or une suspension porte UN rang (schéma 1.15). Trois rangs auraient
laissé la prise et le recyclage courir après un refus. Le regard, la prise et « *the rest* » vivent
donc au même rang ({@see \App\Plugin\Riftbound\Game\Effect\PoolSelection} `#un-seul-rang`), et
la porte est le drapeau `optional` du pas ou sa {@see CostGatedInstruction}.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** : le lot est un **PRÉFIXE** du Main Deck relu à
chaque question, et ce qui en sort en sort par le dessus — donc « le reste » vaut les `N - 1`
premières cartes une fois la prise faite, sans qu'aucun `lookedAt[]` n'existe.

**Le masquage suit la FORME du regard et jamais l'arrêt**, la discipline de la task-114 : un
`reveal` présente « *to all players* » (424.1) et ses candidates voyagent aux **deux** sièges — la
stance de la main révélée —, un `predict`/« *Look at* » (108.2.a) ne présente rien et les sert au
**seul** siège attendu. `SuspensionStage::Predict` est réemployé avec un **TROISIÈME** énumérateur,
donc l'identifiant (`predict:{rang}:keep` pour « aucune »), la politique CPU et le navigateur ne
distinguent rien de plus.

**Les termes de la 419.3.b entrent par les champs de `LimitedPlay`** (⚖️ n°2, option A) : la remise
de la 356.4.a (« *reducing its cost by [2]* ») était déjà lue, et `LimitedPlayDestination` gagne
`SourceLocation` pour « *you may play it here* » (359.3.f.1). La clause « *if the played card is a
unit* » est **vérifiée à la compilation** plutôt que portée jusqu'à l'exécution : la 359.2.d la rend
vraie — seule une unité choisit une Location, un Gear non-Unit entrant à la Base quoi qu'il arrive.

**Un SORT du lot n'est jamais offert** (359.3, `#le-play-en-resolution`) : le moteur offre **moins**
que la carte, jamais plus. Le jour où `play:spell` tombera, la ligne tombera avec lui.

**La politique CPU GARDE TOUT** (`keeps_top_card`) : un siège CPU ne joue ni ne prend jamais une
carte d'un lot, ce qui est l'aveu et non une stratégie
([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
Somme close des cinq, les deux paires CPU et le verdict e2e :
[task-136](../docs/tasks/task-136-choisir-dans-un-lot-regarde.md#mesures).

<a id="le-cout-en-resolution"></a>
**Ce que la 383.3.a.3 ajoute au genre `choice`** : un « *you may* » écrit plus loin dans un effet se
décide **en résolution** et non à la finalisation — `SuspensionStage::ResolutionCost` (schéma 1.37,
[ADR 0050](../docs/adr/0050-schema-1-37-le-cout-en-resolution.md)), deux réponses composées
(`rescost:accept:{instance}`, `rescost:decline:{instance}`) et **aucun énumérateur** : la réponse ne
désigne rien.

**UNE question, QUATRE formes, et ce qui les sépare est une CLEF** : le « you may » **nu**
(« *you may kill a gear* »), celui qui demande un **coût** (« *you may pay X. If you do, Y* »), celui
dont le coût **DÉSIGNE** (« *you may kill a gear. If you do, buff me* », task-117) et, depuis la
task-126, celui qui fait les **deux** (« *you may pay [1] and return a unit you control here to its
owner's hand* », `Emperor's Dais`). La règle ne
les distingue pas, la 359.3.e.6 les referme pareil, donc ils partagent l'arrêt, le genre et la
politique ; `awaiting.detail` porte `cost` dès qu'une part de ressources est due — un `{energy: 0}`
serait le fait fabriqué que le ⚖️ n°1 de la task-52 refusait, et une désignation seule n'a rien à
payer au Rune Pool, son objet ayant été choisi à l'étape 2. **Aucun dixième `AwaitingKind`**
(⚖️ n°1 de la task-83, décision Raulnet du 2026-09-06), et `pay` est renommé **`accept`** : un pas
gratuit ne se paie pas.

<a id="un-cout-composite"></a>
**UN COÛT OPTIONNEL EST UN `ActivationCosts` ENTIER, ET SES PARTS S'ADDITIONNENT** (356.7, 357.2,
task-126, ⚖️ n°1 option A). « *you may pay [1] and exhaust this* » écrit son coût en **LISTE**, et
`optionalCostOf()` la somme : Energy, Power par domaine, Power **universel** (135.2.e.5, le `[A]`),
composantes non standard que la source paie avec elle-même (357.2), et une composante qui
**DÉSIGNE** (355.12). Les trois motifs qui refusaient un composite sont tombés un par un — la 112 a
donné un pool au Power universel, la 102 les composantes non standard, la 117 le coût qui désigne —,
donc ce qui restait n'était pas une arithmétique mais l'autorisation d'en faire la somme.
**Aucun schéma ne monte** : l'arrêt `ResolutionCost` (1.37) portait déjà un coût, et ce qui change
est ce que ce coût peut ÊTRE.

**`cost` et `designates` ne sont PLUS exclusifs** ({@see CostGatedInstruction}
`#les-deux-colonnes-cohabitent`) : l'Energy se paie au Rune Pool (444.1) et l'objet se choisit à
l'étape 2, sur le **même** pas. Ce qui reste interdit est « ni l'une ni l'autre » — une porte qui ne
coûte rien ne pose aucune question.

**LES DEUX LECTEURS DE COUVERTURE PASSENT PAR `CardCost::coveredBy()`** (`#un-seul-lecteur`) là où ils
lisaient le seul domaine : sans ça, l'offre aurait porté « payer » sur un pool que le paiement
refuse dès qu'un `[A]` est demandé — le désaccord exact que ce site existe pour empêcher. Le
reste-à-payer sert `anyPower` par la même arithmétique que le Total Cost d'une carte.

**⚠️ LE NŒUD `recall` D'UN COÛT EST UN `Return`, ET SON NOM MENT SUR SA RÈGLE.** La 455 fait d'un
Recall un retour à la **Base** ; le seul nœud que la grammaire écrive sous ce `kind` est gardé par
« *to its owner's hand* » et le `$comment` de `RecallCostNode` au schéma le définit ainsi. Le moteur
exécute donc {@see \App\Plugin\Riftbound\Game\Action\ReturnToHand} et jamais
{@see \App\Plugin\Riftbound\Game\Action\Recall}. **Le renommer est un travail de GRAMMAIRE**,
nommé ici plutôt que corrigé en passant : tant qu'il ne l'est pas, un vrai Recall de coût arriverait
sous le même `kind` et serait renvoyé en main.

**Trois collisions de somme sont refusées par leur nom**, zéro occupant chacune : deux domaines de
Power (`composite:two_domains` — `CardCost` `#domaine` ne dit pas la répartition), la même
composante non standard deux fois (`composite:twice:{id}`, 414.4) et deux montants d'XP
(`composite:twice:xp`, 730.2) ; s'y ajoutent deux désignations (`composite:two_designations`, une
cible par rang, 355.15) et une liste vide (`composite:empty`). Somme close des cinq cartes,
l'entrante qui change de camp pour la quatrième fois et remesures CPU :
[task-126](../docs/tasks/task-126-un-cout-optionnel-composite.md#mesures).

**Il partage sa QUESTION avec le coût optionnel de la 383.3.a et pas sa façon de se refermer**, et
c'est ce qui interdit de réemployer l'arrêt : décliner un coût de **base** retire la capacité de la
Chain (383.3.a.2), décliner celui-ci fait **ignorer l'instruction** (359.3.e.6) et la carte finit de
résoudre. Le `then` d'un coût vit donc DANS le pas (`CostGatedInstruction`), sans quoi décliner
reprendrait sur ce qu'on vient de refuser de payer ; le « you may » nu, lui, n'a **rien à
débloquer** — c'est le pas lui-même qui est marqué (`EffectStep::$optional`), donc il garde son RANG.

**LA CIBLE EST CHOISIE À LA FINALISATION, ET C'EST LA 355.12 QUI LE DIT** : « *If a spell specifies
that a player may perform a Game Action on some number of Game Objects, then all choices are
considered targeted and chosen **independently of the decision** to perform the Game Action* ». Un
« *you may kill a gear* » désigne donc son gear avec les autres cibles (355.5, 355.8), et seul le
oui/non se déplace. **Conséquence assumée** : une carte dont l'unique « you may » ne trouve aucune
cible légale reste **injouable** (355.8) — le moteur offre moins que la règle, jamais plus.

**ET C'EST VRAI DU COÛT D'UN `cost_gated` DEPUIS LA TASK-117** (⚖️ n°1, option A) : le `kill` d'un
« *you may kill a gear. If you do, buff me* » est lu comme un `TargetRequirement` au **rang du pas**,
donc la capacité n'a plus de coût de base du tout et `CostGatedInstruction` porte un `cost` **nul**
à côté de son `designates`. Accepter tue (428) puis exécute le `then` ; décliner saute le pas
(359.3.e.6) ; une cible partie entre l'étape 2 et ce rang rend l'instruction ignorée, donc le `then`
non plus. **Une déclenchée dont ce coût n'a aucune cible légale est RETIRÉE** (383.3.a.2) — un
« you may » sans objet aurait pu être décliné, donc le moteur offre là encore **moins** que la carte.

**Et la question a CHANGÉ DE MOMENT** : la 383.3.a décide un « you may » de TÊTE à la finalisation,
la 383.3.a.3 un « you may » plus loin en résolution ; ces coûts-là sont de tête et se décident
désormais en résolution. Ce qui est observable est une chose et une seule — l'item RÉSOUT au lieu
d'être retiré —, et aucune carte du corpus n'écrit quoi que ce soit après son `then`.

**Le paiement se fait depuis les SOURCES, par la 444.2.c** : le pool est vide en résolution (la 444
paie à la finalisation), donc `rescost:accept:` n'est offert que si les trois colonnes de la 356.7
sont payables **maintenant** quand un coût est dû, et **toujours** quand il n'y en a pas. La
politique CPU est `declines_optional_costs` pour les deux formes — même aveu, même question, même
nom : un siège CPU ne fait jamais un « you may ».

**Ce qui reste refusé porte le nom de l'EFFET INTERNE, et sa FAMILLE** : `unsupported_effect:
optional:play` (12 cartes, un `play` en résolution — 419.3, le chantier voisin),
`targeting_effect:optional:*`, `unsupported_field:optional:*` — et le détail de l'effet interne est
**préfixé** plutôt que remplacé pour TOUS depuis la task-125, donc chaque ligne nomme son chantier.
**DEUX lignes refusent l'ENVELOPPE elle-même**, toutes deux pour une raison de structure — une
suspension porte UN rang, donc un « you may » qui produirait plusieurs pas (`:sequence`) ou dont le
pas s'arrête déjà pour sa propre question (`:suspends`, une main) n'a nulle part où s'écrire.

**`:suspends` A PERDU LA CASE** (task-125, ⚖️ n°1) : un `move` dont la destination est CHOISIE pose
ses deux questions l'une APRÈS l'autre au même rang — le oui/non, puis la case une fois accepté —,
donc rien n'est niché dans rien. C'est le geste que la 88 a écrit pour un `play`
(`LimitedPlay` `#deux-questions-un-rang`), et la frame répondue se dépile **au moment de suspendre**
et jamais avant : sans case, l'instruction est ignorée (359.3.e.6) et c'est cette frame-là qui doit
pouvoir répondre. Un `create_object` garde son refus — sa case se demande AVANT que l'objet existe,
donc avant qu'il y ait un oui/non à poser. Somme close et remesures :
[task-83](../docs/tasks/task-83-you-may-en-resolution.md#mesures).

**Du côté du coût qui DÉSIGNE, trois refus restent, chacun nommant son chantier** :
`cost_gated:optional:kill:several` (355.15, une cible par rang — `Bottled Constellation` en désigne
trois), `cost_gated:resolution:then:{effet}` (un `then` à cible NEUVE, qu'un pas de branche n'a nulle
part où poser — les deux `Jayce, Man of Progress`) et
`cost_gated:resolution:kill:unrecorded_restriction` (`Pickpocket`, dont la grammaire jetait
« *with Energy cost no more than [1]* » **en silence** jusqu'à ce que la task-117 lève l'aveu). Les
`{genre}:other` des cinq autres familles de la 357.2 sont inchangés : `kill` est le seul geste que
l'exécuteur sache faire sur une cible du Board. Somme close, le défaut de grammaire et remesures :
[task-117](../docs/tasks/task-117-le-cout-optionnel-qui-designe.md#mesures).

<a id="un-cout-obligatoire-est-une-sequence"></a>
**UN COÛT NICHÉ OBLIGATOIRE N'EN EST PAS UN** (135.2.b) : « *Discard 1, then draw 2* », « *Kill a
friendly unit to give +[M]* » ont la FORME d'un coût et sont une **suite d'instructions**, exécutées
dans l'ordre du texte (359.3.d). Le compilateur les lit en deux rangs plats, et le lien entre les
deux moitiés est l'**ORDRE** plutôt qu'une garde — la 359.3.e.6 fait ignorer une instruction qui
échoue et laisse la suivante courir, ce qui est aussi pourquoi « *If you do* » n'apparaît dans aucun
de ces textes. **Les déclenchées gardent leur 383.3.b par construction** : le coût de TÊTE est lu
avant tout aplatissement, donc rien de ce qui arrive ici n'est un coût de base.

**Ce que la 436.1 ajoute au genre `choice`** : `[Vision]` (817) et les 26 nœuds `predict` du corpus
font regarder le dessus du **Main Deck** (108.2.a) et choisir ce qu'on y recycle (416) —
`SuspensionStage::Predict`, un énumérateur à lui (`RiftboundPredictChoice`), et **une réponse de plus
dans la même offre** : `predict:{rang}:keep`, parce que la 436.1.a écrit que **zéro est une réponse**
là où la 422.4 impose l'inverse. Rien des cartes regardées n'est stocké — recycler l'une d'elles
l'envoie au fond, donc le dessus se referme tout seul. Les trois mots-clefs synthétisés de la
task-61 (`[Hunt]` 823, `[Quick-Draw]` 819, `[Vision]` 817), leurs sujets et leurs écarts nommés :
[task-61](../docs/tasks/task-61-hunt-quick-draw-vision.md).

<a id="la-destination-dun-move"></a>
**Ce que la 449.1 ajoute au genre `choice`** : un `move` dont la carte n'écrit pas la destination
fait NOMMER une case au contrôleur, en pleine résolution — `SuspensionStage::Location` (schéma 1.34,
[ADR 0046](../docs/adr/0046-schema-1-34-location-en-resolution.md)), un énumérateur à lui
(`RiftboundLocationChoice`), et l'action `location:{rang}:{id}` en vocabulaire de `PlayLocation`.
C'est la **seule** des cinq sources du genre dont la réponse ne désigne aucun objet : `choice:`
porte une instance, `mode:` un rang de branche, celle-ci une **case** (446.1) — et rien n'y est
masqué, le Board étant public (107.1.d).

**Ce que la 446.1 laisse viser est toute Location du Board SAUF l'origine**, Battlefield vers
Battlefield compris et **sans** `[Ganking]` : la 144.4 borne le *Standard* Move (420.2.b, 448), pas
un Move par effet, et la 810.1.c.1 ne parle que du premier. `destinationsByInstruction()` est donc
écrite à côté de `destinations()` et jamais à sa place — les trois gardes du geste discrétionnaire
(le moment 144.1, le coût 144.2, la liste 144.4) ne bornent aucun Move par effet
(`StandardMove` `#pas-la-144-4`). **En Duel la question a toujours au moins deux réponses**, donc
la 355.10.d.2 n'a ici aucun occupant.

**Rien de la destination n'est stocké** : les cases se relisent du Board depuis l'origine
**courante** de l'unité à chaque question, et `EffectExecutor::destinationsForStep()` en est le
lecteur **unique** — l'arrêt, l'énumérateur et la garde d'exécution le consultent tous les trois.
L'exécution passe par le **même** `byInstruction()` que la Base, donc Contested (450), le Showdown
(451), le Combat (452) et le cri de la 453 sont gratuits.

<a id="la-destination-derivee-dun-move"></a>
**ET LA DESTINATION SE DÉRIVE AUSSI SOUVENT QU'ELLE SE DEMANDE** (task-125) : trois formes du corpus
ne posent AUCUNE question, parce que la carte NOMME le lieu — « *to here* » (359.3.f.1), « *that
battlefield* » (le lieu où la source vient d'arriver, lu comme « *here* » : les deux nœuds du corpus
pendent sous un `move_completed` de sujet `self`, et
{@see \App\Tests\Plugin\Riftbound\Service\GameSetup\DerivedMoveDestinationTest} le tient sur
les artefacts) et « *there* » (le Battlefield du Showdown COURANT, 464.2.c — la désignation est
criée dans le Showdown qu'elle décrit, encore ouvert quand la déclenchée résout). Une LECTURE, jamais
une question : faire choisir la case là où la carte l'écrit offrirait **plus** que la carte.

**Et la question, elle, se BORNE** : « *to a different battlefield* » (355.10.b) retire la Base de la
liste de la 446.1 — l'origine en est déjà exclue —, au seul lecteur des destinations.

**Ce qui reste refusé porte son nom** : `ref:location_of_event_param` (`Vex, Mocking` ×2, « *move me
to that battlefield* » où le lieu est celui de l'unité STUNNED) demande un objet du fait que ni
`PendingTrigger` ni `ChainItem` ne portent jusqu'à la résolution — le lire du plateau demanderait de
désigner « l'unité stunned » quand il peut y en avoir deux, donc ce qui le débloquerait est une clef
de plus de la charge utile (1.42) et non une branche. Somme close des quatre entrantes, l'aveu CPU et
les deux paires : [task-125](../docs/tasks/task-125-un-move-optionnel.md#mesures).

<a id="la-destination-dun-token"></a>
**LA 439.2.b.1 EST LE TROISIÈME APPELANT DU MÊME ARRÊT** (task-96) — après le Move de la 449.1 et
la carte que la 419.3 fait jouer —, et la règle renvoie elle-même à la liste du Play : « *Permanents
will be Created at any location on the Board that they can be played to* », c'est-à-dire la 355.2.a.
`PlayDestinations::forToken()` la sert donc par le **même** énumérateur que la 88, sans une seconde
liste. **Aucun schéma ne monte** : l'arrêt existe depuis la 1.34, `SuspensionStage::Location` est
réemployé tel quel, et l'identifiant reste `location:{rang}:{id}`.

**La 439.2.c est ce qui l'autorise** — « *specified implicitly by the Game Action being performed* »,
avec pour exemple le texte même des cartes du corpus (« *Play a 1 [M] Recruit token* ») : la liste
vient du Play sans que le token traverse la Chain. Ce n'en reste pas moins un **Create** (439) et
non un Play — aucun coût, aucune fenêtre, aucun Chain Item.

**Ce que « *here* » fait est une LECTURE et jamais une question** (359.3.f.1, 6 nœuds) : la Location
de la source, relue à l'exécution comme celle d'un Move « *to here* ». Une source qui n'est à aucun
Battlefield fait **ignorer** l'instruction (359.3.e.6) plutôt que poser à la Base — « la Base » sans
dire de qui n'est pas ce que la carte a écrit.

**LA 355.10.d.2 A ICI SON PREMIER OCCUPANT HORS GEAR** : un contrôleur sans Battlefield contrôlé n'a
que sa Base, donc les quatre tokens de `Recruit the Vanguard` sont posés **sans question** — ce qui
distingue ce geste d'un Move, dont la question a toujours deux réponses en Duel. Et **N tokens sont
N questions** : un `repeat` est déroulé en N pas à la compilation (`#executer-n-fois`), donc « *You
may play them to different locations* » est gratuit.

**Contested est appliqué par la 190.3.a et non par la 190.3.a.1** : la sous-règle ne parle que
d'unités « *moving to or being played to* », or la 185.2.a distingue « created » de « played » ; la
règle mère écrit « *or otherwise becomes present there* », ce qui est exactement ce qu'un token fait.

**Ce qui reste refusé porte son nom** : `create_token:destination:battlefield:{role}` (un lieu que
le nœud dérive au lieu de le nommer « here ») et `:battlefield:non_unit` (359.2.d, zéro occupant).
Somme close des 14, entrantes carte par carte et remesures CPU :
[task-96](../docs/tasks/task-96-la-destination-dun-token.md#mesures).

**ET LE TOKEN N'A PAS TOUJOURS UNE CARTE POUR LE DÉCRIRE** (439.2, task-123, schéma 1.48) : cinq
familles du corpus n'ont aucune carte token, donc leur `cardId` est **SYNTHÉTIQUE** (`token:mech:unit:3`)
et leurs caractéristiques — types, Might, tags — voyagent sur l'objet créé, ce qui permet à
« *Your Mechs have +1 [M]* » de compter celui qu'une autre carte a posé
([ADR 0069](../docs/adr/0069-schema-1-48-un-token-sans-carte-de-corpus.md)).

**ET LE QUATRIÈME ÉNUMÉRATEUR EST ARRIVÉ PAR LA TASK-119**, derrière le même arrêt et le même
identifiant : un « *Deal 3 to all enemy units **at a battlefield*** » (355.10.b) ne déplace ni ne
crée rien — ce que le contrôleur nomme est le LIEU où sa population se trouve —, et sa liste est
**tous** les Battlefields du Board, contrôlés ou non, la carte ne restreignant rien
([task-119](../docs/tasks/task-119-double-et-chaque-unite-a-un-battlefield.md#mesures)).

<a id="un-mode-injouable-nest-pas-offert"></a>
**UN MODE DONT LA 355.8 NE SATISFAIT AUCUNE CIBLE N'EST PAS OFFERT** (355.3, task-96), et c'est le
défaut de la `#la-402-3-avait-un-trou` une couche plus bas : `satisfiable()` autorise l'annonce dès
qu'**une** branche est jouable — la 355.3 fait choisir le mode APRÈS —, donc l'offre de modes doit
ne porter que ces branches-là. Sans ça, `first_mode` prenait la première, l'item restait Pending
sans qu'aucune cible soit demandée, et le paiement **levait**.

**Le lecteur est UNIQUE** : `RiftboundTargetChoice::satisfiableWithMode()` répond à l'annonce
(« au moins une ? ») et à l'offre (« lesquelles ? »). Quand il n'en reste **qu'une**, la 355.10.d.2
la pose sans demander (`RiftboundModeChoice::resolveObviousMode()`), et zéro mode jouable **lève** —
l'annonce l'aurait interdit. **Une capacité modale n'est pas filtrée** (`satisfiableAbility()` n'a
pas de variante par branche) : zéro occupant, aucun `choice` d'artefact ne compile à la racine d'une
capacité.

<a id="le-retrait-rend-la-parole"></a>
**UNE CAPACITÉ DÉCLENCHÉE RETIRÉE REND LA PAROLE** (383.3.a.2 + 340.2 + 346.1). Vider la Chain
retire Priority à tout le monde ; les deux sorties par RÉSOLUTION repassent par
`ChainProcess::returnToAnOpenState()`, le **retrait** ne le faisait pas — donc une déclenchée sans
cible légale, retirée pendant un **Showdown**, laissait le détenteur du Focus sans Priority et
personne ne pouvait plus faire avancer le plateau. Le Focus **ne passe pas** : la 383.3.a.2 déclare
la capacité « *to have not triggered* ». Mesuré, et le défaut est ANTÉRIEUR à la task qui l'a
atteint : **20 parties sur 30** gelaient sur `Kennen Draft` / `Shen Champion Deck`
([task-95](../docs/tasks/task-95-les-conditions-composees-dun-declencheur.md#le-gel)).

<a id="pas-de-drain-sous-une-resolution-ouverte"></a>
**UNE RÉPONSE QUI LAISSE LA RÉSOLUTION OUVERTE NE DRAINE AUCUN DÉCLENCHEMENT** (321, « *A cleanup
cannot occur during a Resolution* »). `detect()` pose les capacités déclenchées **sur la Chain**,
donc au-dessus de l'item suspendu : `topChainItem()` cesse alors de désigner celui que la suspension
nomme, la reprise résout le mauvais item, et la question se repose au rang 0 du premier —
indéfiniment. **Ce n'est pas une hypothèse** : une partie a bouclé sur 3 732 résolutions d'un seul
`Ride the Wind`, et ni les 2 548 tests ni la paire de référence ne le voyaient
([task-73](../docs/tasks/task-73-move-vers-une-location-choisie.md#le-gel)).

**Ce qui distingue la défausse, et c'est la règle qu'il faut relire avant de recopier un site** : la
422.1.b crie **sans** rendre de Cleanup Outstanding, donc `chooseDiscard()` peut drainer ; la 453
fait les deux. Un garde de source le tient (`CleanupTimingTest`
`#pas-de-drain-sous-une-suspension`).

**Ce que la 355.3 ajoute au genre `choice`** : le contrôleur d'un item **Pending** tranche une liste
à puces avant tout ciblage, `SuspensionStage::Mode` se lit **avant** `Target` (un mode décide
*quelles instructions existent*), le rang retenu vit dans `ChainItem::$choices` (355.15) et rien de
l'effet n'est stocké — une compilation reste une fonction pure de (`cardId`, choix figés).
L'action est `mode:{stepIndex}:{rank}` et pas `choice:`, qui porte déjà une **instance**.

**Pourquoi `reaction` est arrivée avec les sorts et pas avant — à lire une fois pour ne pas le
réimplémenter de travers.** La 337.2 fait résoudre un **Unit** ou un **Gear** *dès sa finalisation* :
les étapes 2 (Execute) et 3 (Pass) de la FEPR sont sautées, personne ne reçoit Priority, et jouer
une unité **est un seul pas**. La 359.2 le dit depuis l'autre bout — « *A Permanent leaves the Chain
and becomes a Game Object* ». La fenêtre appartient aux **sorts**.

<a id="un-siege-qui-joue-dans-un-showdown"></a>
**ET IL JOUE DANS UN SHOWDOWN, PAR LE MÊME CHEMIN** (347, task-115). `ShowdownPolicy` portait
`passes(): bool` **sans vue** dix plans de plus que sa jumelle, donc `pass_focus_always` n'y était
pas un choix mais la seule valeur exprimable ; elle porte `choose(ShowdownView): ?string`, et
l'exécution traverse le **même** `RiftboundShowdownAction` que `POST /action`
(`#jamais-deux-listes` posé sur un exécuteur). **`ReactionView` et `ShowdownView` restent deux
vues** : la 338.1 rend Priority, la 347.2 rend le **Focus**, et un Showdown se tient **à un
Battlefield** là où l'étape Execute ne se tient nulle part — c'est ce que la seconde porte en plus
(le lieu et ses deux garnisons). Jouer là n'ajoute **aucun genre de pas** : la 347.1.a met la carte
sur la Chain « *as normal* », donc la 355.2, la 355.8 et la 444 s'ouvrent après, lues avant cette
branche par `advance()`.

**Le défaut reste l'aveu, et pour une raison qui n'est plus seulement un chiffre** : ce qu'un siège
DÉCIDE dans une fenêtre est un produit du plan de jeu et des simulations, pas une politique écrite à
la main ([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)).
Ce que la task livre est que `first_showdown_play` **existe** et se nomme par `behaviour` — le
troisième genre derrière le préfixe `deck_plan:`, trois vocabulaires disjoints.

**⚠️ `decided_by` a changé de valeur sur une fenêtre SANS choix** : `only_legal_action` quand l'offre
n'avait que la passe, le nom de la politique sinon — la règle de `reactionWindow()` `#passe`,
appliquée à la 347. Mesuré : 4 fenêtres répondables sur 1 022 pour la paire de référence, 15 sur 286
pour une paire à Showdowns fréquents, et 14 `Discipline` jouées là où zéro l'était. Récit et
mesures : [task-115](../docs/tasks/task-115-un-siege-cpu-qui-joue-dans-un-showdown.md#mesures).

<a id="un-siege-qui-repond"></a>
**UN SIÈGE CPU RÉPOND DANS LA FENÊTRE, ET IL JOUE PAR LE CHEMIN DE L'HUMAIN.** `ReactionPolicy`
porte `choose(ReactionView): ?string` — une interface **sans vue** ne pouvait rendre qu'une réponse,
donc `pass_always` n'était pas un choix mais la seule valeur exprimable — et l'exécution traverse le
**même** `RiftboundReactionAction` que `POST /action` (`#jamais-deux-listes` posé sur un exécuteur).
Jouer une Reaction n'ajoute **aucun genre de pas** : la 338.1.a.4 renvoie au Process of Play, donc la
355.8 et la 444 s'ouvrent après, lues avant cette branche par `advance()`.

**Le défaut reste l'aveu**, et sur un chiffre : `first_reaction` change **7 fenêtres sur 1 143** et
**aucune issue** sur les deux paires de mesure. Les 7 sont jouées sur le tour du siège lui-même,
donc la 813.1.c.1 (« *during another player's turn* ») n'a **aucun occupant** en partie CPU — et
`answers_opponent` y lit `0.0` sept fois sur sept. Récit et mesures :
[task-74](../docs/tasks/task-74-un-siege-cpu-qui-reagit.md#mesures).

**Un défaut que ce producteur a révélé, et qu'il faut ne pas reperdre** :
`RiftboundTurnEngine::outstanding()` lisait « un item est **Pending** » là où la 336 et la 310.2
disent « une **Chain existe** ». Les deux réponses coïncidaient tant qu'un permanent résolvait dans
son propre pas ; avec un sort qui reste Finalized pendant la fenêtre, elles divergent, et un
`[Reaction]` joué sur le tour adverse (813.1.c.1) aurait laissé ce tour piocher sa carte en plein
état Closed — sans que rien ne plante.

**Ce que la 425 ajoute au genre `target`** : la cible d'un « *Counter a spell* » n'est pas un objet
du Board mais un **Chain Item finalisé** (355.9.a.2, « *"Spell" and "ability" refer to objects on
the Chain* »). `TargetRequirement::$onChain` est le seul de ses six champs qui change la **zone
balayée** au lieu de filtrer une candidate, et la 355.9.c — dont le règlement donne l'exemple mot
pour mot, « *A spell that says "Counter a spell" cannot target itself* » — est portée par cette même
collecte plutôt que par un `excludes`. Le `location` servi est `chain`, sans index (330.1).

**Une valeur d'`AwaitingKind` sans producteur LÈVE** plutôt que de figurer dans un `match` qui ne
s'exécute jamais ; `AwaitingKindProducerTest` vérifie les deux sens. L'attente `choice` porte
**trois** questions et cite la règle de celle qui est ouverte.

### Ce que l'OFFRE porte, et ce qu'elle refuse

Ce que la 353 offre est borné par ce que le moteur sait **exécuter** (340.1,
`RiftboundEffectCompiler`). Les trois colonnes courantes — cartes qui compilent un effet,
exécutables sans rien exécuter, refusées par motif — sont **mesurées et jamais déclarées** :
`make effects-coverage` les recalcule sur tout le corpus, et le tableau du `CLAUDE.md` racine publie
le relevé du jour. Les mouvements historiques de ces chiffres vivent dans le dossier de chaque task,
sous `## Mesures`, indexés par `.agent/mesures.md`.

<a id="liste-jouable-plateau"></a>
**« La liste jouable » N'EST PAS une fonction du seul corpus.** La 355.8 exige qu'une cible légale
existe pour poser la carte sur la Chain, donc un sort ciblé est **injouable sur un plateau vide** et
jouable dès qu'une unité s'y trouve. La question « combien de cartes le moteur sait-il jouer ? » a
**deux** réponses, et c'est leur **écart** qui est la mesure — `RiftboundPlayableCardsTest`
`#deux-listes` verrouille les deux (plateau vide / une unité à un Battlefield). Une entrante qui
**cible** grandit la seconde sans grandir la première ; une permission, un coût ou une passive
grandissent les deux. Le motif le plus fréquent d'absence est le **paiement** — le balayage n'a que
des runes Mind, donc toute carte à Power d'un autre domaine reste dehors (164.2.b) —, puis les
cartes qu'aucune main ne tient : un Battlefield, une Legend (107.4.d), un **token** (179).

**Écouter n'est pas être jouable.** Un battlefield et une Legend font partir leur capacité sans
jamais passer par une main — le montage les a posés —, donc le garde n'est pas
`RiftboundPlayableCards` mais `RiftboundEffectCompiler::listeners()`.

<a id="letat-dentree"></a>
**L'ÉTAT D'ENTRÉE D'UN OBJET A TROIS SOURCES ÉCRITES, ET UNE QUATRIÈME NOMMÉE** (359.2.c/d — une
Unit entre **épuisée**, un Non-Unit Gear entre **prêt**). Ce défaut se remplace, et ce qui le
remplace décide au seul instant de l'entrée :

| Ce qui écrit l'état | Règle | Qui décide |
|---|---|---|
| un **coût payé** à l'annonce — `[Accelerate]` | 805.6 | le joueur, en payant |
| l'**instruction** qui joue l'objet — « *Play a **ready** Sprite token* » | 184.1 | l'effet, sur son descripteur |
| le **texte de la carte qui entre**, ou une **passive amie** | 359.2.c remplacée, 363 | la carte, relue à chaque entrée |
| une **fenêtre** — « *Units you play this turn enter ready* » | 390.4 | la capacité RETARDÉE que le plateau porte (`#une-capacite-retardee`) |

**`EntryStateResolver` est le lecteur unique des deux sites**, et c'est la raison de la classe :
une carte entre par `PlayCard::enterTheBoard()` (359.2), un token par `CreateToken::forSeat()`
(184.1), et « *Your tokens enter ready* » (`Renata Glasc`) ne vise que le second quand « *Other
friendly units enter ready* » (`Magma Wurm`) ne vise que le premier. Le balayage **EST** la 740.1.a
— on ne visite que les objets du contrôleur de l'entrant — et il suit
`LayersResolver::boardObjectsOf()` mot pour mot.

**LA CONDITION D'ENTRÉE LIT DEUX POPULATIONS DE PLUS DEPUIS LA TASK-122** (⚖️ n°3, option A) — et
par le **même** `ExistenceConditionShape` que les trois autres familles, donc « ce que le Board sait
trancher » n'a toujours qu'une définition :

- un **TAG du corpus** (150.2) — « *I enter ready if you control another **Dragon*** » (`Direwing`).
  C'est la forme que la task-113 a écrite pour la population d'une passive, lue ici par
  {@see \App\Plugin\Riftbound\Game\Effect\Condition\BoardPopulation} sur la couche 0 : un tag
  dit QUOI chercher aussi bien qu'une classification, donc une population qui n'a qu'un tag est
  **bornée** et `TargetRequirement` cesse de lever ;
- un **Battlefield CONTRÔLÉ** (190.2) — « *If an opponent controls a battlefield, I enter ready* »
  (`Vayne, Hunter` ×3). Un Battlefield est une **case** du Board (141.1.a.1) et non un objet posé
  dessus, donc `BoardPopulation` ne le trouve jamais : ce qui répond est un prédicat à lui
  ({@see \App\Plugin\Riftbound\Game\Effect\Condition\OpponentControlsABattlefield}), et
  `null` n'y est **pas** un adversaire (190.2.b, « *Controlled by no one* »).

**Ce qui reste refusé porte son nom** : une population dans une **ZONE hors Board**
(`replacement:entered_board:condition:zone:trash`, `Shadow Assassin` — le Trash n'est pas le Board,
et une condition lue depuis la couche 0 ne peut pas dépendre du balayage de zone de
`RiftboundTargetView` sans en faire une seconde dérivation), un `sharesNameWithSource`, et les
quatre conditions que la 84 nommait déjà.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** : la condition d'un « *I enter ready if …* » est
relue à l'instant de l'entrée par les trois lecteurs de condition de la task-84, et une passive amie
n'est jamais posée en `ActiveEffect` — une source qui meurt cesse d'accorder sans qu'aucun chemin
n'ait à retirer quoi que ce soit (363, `CostModifier` `#derive-jamais-stocke`). Ce qui est écrit est
ce qui l'était déjà, `CardInstance::$exhausted`, et `setExhausted()` est appelé **une fois** parce
que la 805.6 dit « *does not enter exhausted **and then** become ready* ».

**UN DÉSACCORD ENTRE DEUX SOURCES LÈVE** plutôt que d'être tranché : ce serait la 370.2 et l'ordre
de la 476, où le contrôleur choisit. **Zéro occupant au corpus**, mesuré — deux tests le montent à
la main.

<a id="letat-dentree-dune-rune"></a>
**UNE RUNE CHANNELÉE A SON PROPRE ÉTAT D'ENTRÉE, et il ne passe par AUCUN des quatre ci-dessus**
(430.2, task-107) : « *Channel 1 rune **exhausted*** » est une stipulation du Game Effect, donc elle
voyage sur le PAS (`EffectStep::$entersExhausted`) au lieu d'être relue sur le plateau — la 430.2.a
fait de « prêt » le défaut, ce que la tâche de tour (316.2) channelle déjà. La clause « *a rune* »
que l'artefact écrit à côté n'est **pas** une cible : la 430.1 nomme elle-même l'objet de l'action
(« *Runes from the top of a player's Rune Deck* »), donc il n'y a rien à désigner. **Une seule Game
Action `Channel`** sert la tâche de tour et le handler d'effet, donc la phase ne gagne aucun pas
(ADR 0008) et les deux chemins ne peuvent pas diverger.

**Ce qui n'est pas un état d'entrée garde son refus, sous le nom de l'ÉVÉNEMENT qu'il regarde** :
`replacement` (32 cartes sous un mot) est devenu `replacement:{event}`, et une condition que la
task-84 ne sait pas lire laisse la carte refusée sous **le nom de la condition** et non sous
`replacement`. Les **vrais** Replacements de la 370 (« *would … instead* ») ont leur propre
lecteur depuis la task-120 (`#un-replacement-de-mort`), et ce qu'il ne lit pas est dehors, nommé.
Détail, somme close et remesures : [task-85](../docs/tasks/task-85-l-etat-d-entree.md#mesures).

<a id="un-replacement-de-mort"></a>
**UNE MORT PEUT NE PAS AVOIR LIEU (370), ET LE POINT D'INTERCEPTION EST UNIQUE** (task-120).
`Kill::isReplaced()` `#linterception` est consulté par les **deux** causes de la 428.1.a — la Kill
Instruction et les Lethal Damage que le Cleanup constate (323.5, avant l'inventaire de la 323.4) —
parce qu'une unité tuée par un texte et une unité qu'un Combat emporte meurent du **même**
événement.

**Ce qu'il consulte est RELU et jamais posé** (⚖️ n°1, option A) : `DeathReplacements` balaie les
deux Boards comme `PermissionRestrictions` `#les-deux-boards`, lit la passive par `cardId` et rend
le **premier applicable** (370.2). Une source qui meurt cesse de remplacer sans qu'aucun chemin
n'ait à retirer quoi que ce soit (363), donc **aucun schéma ne monte** — et c'est aussi ce qui rend
vrai le « *The next time* » de `Zhonya's Hourglass`, dont le Replacement **tue sa propre source**.

**La 370.1.a.1 décide de ce qui NE PART PAS** : « *Modifying or replacing an event is the same as
modifying or replacing that Game Action* » — la mort n'a pas lieu, donc aucun `permanent_killed`
n'est crié pour l'objet visé, aucun Deathknell (808.1.d) et aucun « *when a friendly unit dies* ».
Ce qui crie est ce que le Replacement **fait**.

**Les cinq verbes sont exécutés par le point d'interception et non par `EffectExecutor`**
(`ReplacementVerb` `#pourquoi-pas-executableeffect`) : un Replacement n'a aucun Chain Item
(330.1), deux d'entre eux — `recall` (454-458) et `spend_buff` (702.2.b) — n'ont **aucun**
`ExecutableEffect`, et y passer aurait refermé le cycle `Kill` → `EffectExecutor` → `Kill`.
`Recall` est d'ailleurs écrit comme Game Action pour la première fois : le geste vivait deux fois
en ligne dans le Cleanup (323.7, 466.1.a.2) et n'avait pas de nom. **Ce n'est pas un Move** (456),
donc aucun `move_completed`, et il n'efface aucun dégât — une unité recallée sans « *heal it* »
meurt au passage suivant de la 322, ce que le corpus suppose.

<a id="le-replacement-optionnel"></a>
**⚠️ LE REPLACEMENT OPTIONNEL RESTE DEHORS, et la PILE N'ÉTAIT PAS CE QUI MANQUAIT** :
« *you may pay … instead* » (371.2, `The Boss` ×3 et `Altar of Blood`) pose une question **hors de
toute résolution**, au milieu de la 323.5. La task-120 T2 l'avait cadrée puis arrêtée en nommant la
pile de continuations ; celle-ci est écrite depuis le schéma 1.49, et la task-124 T3 a **mesuré**
que la frame que la 466.1 demanderait n'en est pas une — trois choses qu'aucun enregistrement unique
ne porte : **quel** des **29** appelants synchrones du Cleanup reprendre (et « *would die* » n'est
pas borné au Combat), **où** dans le point fixe de la 322 (l'itération plus les sept accumulateurs du
`CleanupReport`, dont `recalled`, que la 466.3.d relit), et **où** dans l'appelant (`resolveCombat()`
enchaîne 466.3 → 466.5 → 466.7 après la 466.1). Ce qui le débloquerait n'est donc plus « la pile »
mais une **file de décisions demandées AVANT le Cleanup**, que le Cleanup relirait sans jamais
s'interrompre. Les quatre cartes gardent leur refus sous `would_instead:die:optional`, qui nomme ce
travail-là. Somme close des sept et les deux paires CPU :
[task-120](../docs/tasks/task-120-le-replacement-would-die-instead.md#mesures) ; les trois manques
mot pour mot : [task-124](../docs/tasks/task-124-la-pile-de-continuations.md#tranche-3).

<a id="une-capacite-retardee"></a>
**UNE CAPACITÉ RETARDÉE EST UNE CAPACITÉ SANS SOURCE, ET LE PLATEAU LA PORTE** (390, schéma 1.38,
[ADR 0051](../docs/adr/0051-schema-1-38-les-capacites-retardees.md)). Le sort qui l'a créée a fini
de résoudre et sa carte est au Trash, donc aucun balayage de plateau ne saurait dire qu'elle
attend : `Boardgame::$delayedAbilities` est le **quatrième** état stocké parce que rien ne le
redérive, après `pendingTriggers` (1.24), `activeEffects` (1.16) et `turnLedger` (1.35).

**Ce qui est stocké est une RECETTE, jamais un effet compilé** — l'adresse du nœud
(`EffectAddress`) plus le rang du pas qui l'a inscrite, l'effet se **rejouant** par
`RiftboundEffectCompiler::delayedAt()`. Une compilation reste une fonction pure de (`cardId`,
section, rang, choix figés), la stance des 1.31, 1.34 et 1.37.

**La 390 nomme TROIS sortes, le moteur en écrit DEUX.** La **passive** retardée (390.4) a **deux**
lecteurs et un seul porteur (⚖️ n°2 de la task-86) : l'**état d'entrée** au site de la 85
(`EntryStateResolver` `#la-fenetre`, « *Units you play this turn enter ready* ») et la **remise** au
site unique du Total Cost (`CostResolver` `#la-remise-dune-fenetre`, « *the next spell you play this
turn costs [5] less* »). Un `each` sert tant que la fenêtre dure, un `first` quitte le plateau dès
qu'il a servi — et la remise ne se consomme **que sur le chemin qui paie**, jamais dans l'offre, qui
chiffre sans jouer.

<a id="un-declencheur-retarde"></a>
**Le DÉCLENCHEUR retardé (390.2) pose un Chain Item SANS source** (schéma 1.39,
[ADR 0054](../docs/adr/0054-schema-1-39-un-chain-item-sans-source.md)), et c'est la 392 qui l'écrit
en toutes lettres — « *regardless of whether the source of the Delayed Ability is still on the board
or not* ». `ChainItem::$instanceId` et `PendingTrigger::$instanceId` sont donc **nullables pour ce
seul cas**, et ce que l'item porte à la place est la **recette** de l'entrée, recopiée champ par
champ : un renvoi vers `delayedAbilities` aurait cité un disparu, une entrée `first` quittant le
plateau dès qu'elle a servi.

**L'aiguillage est écrit UNE fois** — `ChainItem::effectAddress()` `#ladresse` plus
`RiftboundEffectCompiler::compileAt()` —, là où six appelants recopiaient
`findCard($item->instanceId)->cardId` avant de recompiler. Là où une capacité retardée **ne peut
pas** arriver, `ChainItem::sourceInstanceId()` **lève** : ce qui l'en tient à l'écart est le refus
`delayed:applied:suspends:{effet}`, un arrêt de résolution étant clefé par l'instance de l'item
suspendu (419.3).

**`delayed` et `delayed_ability` sont UNE forme**, tranché par la règle : la 390.2 nomme deux
**écritures** du même fait — « *describing a specific time of the turn* » (`Targon's Peak`, une
capacité `triggered` nichée) et « *structuring a Triggered Ability with a specific frame of time as
a restriction* » (`Deadly Flourish`). Une écriture nichée n'a ni `scope`, ni `quantifier`, ni
`boundTo` : la fenêtre se **dérive** de l'événement surveillé, le quantificateur est `first`, et
rien n'est lié — ces capacités surveillent une **phase**.

**Aucun genre d'attente de plus** : un item retardé se range par `order_triggers` (383.3.d) comme
n'importe quelle déclenchée, et `RiftboundOrderTriggersActions` n'a pas bougé d'une ligne.

**La fenêtre tombe au 3d (317.2.c)**, avec les effets « *this turn* » et le Stun : le règlement met
les trois gestes au même pas et ce sont trois mécaniques distinctes. `DelayedWindow` porte une
**seconde** valeur depuis la task-90 — `until_next_main_phase` (390.2, « *at the start of your next
Main Phase* »), la seule fenêtre du corpus qui traverse un tour —, donc
`Boardgame::expireDelayedAbilities()` a gagné son filtre : la tautologie qu'une énumération d'une
seule valeur produisait a cessé exactement quand la task-86 l'annonçait.

**Ce qui reste refusé porte son nom** : le **Replacement** retardé (390.3, `delayed:replacement`,
2 cartes) demande un point d'interception AVANT l'événement (370.1.c) — la grammaire enregistre le
« *instead* » depuis le schéma 2.158 ([ADR 0053](../docs/adr/0053-schema-2-158-le-instead-d-un-retarde.md)),
donc `Highlander` et `Deadly Flourish` ne sont plus le même nœud ; un fait **sans émetteur**
(`delayed:trigger:deal_damage`, 1 carte, la stance de la task-87) ; une charge utile qu'aucun
lecteur ne sait exécuter (`delayed:applied:{forme}`, 5 cartes) ; un sujet niché
(`delayed:nested:subject`, 1) ; une fenêtre **non dite** (`delayed:scope:none`).

**⚠️ AUCUNE PARTIE DU CORPUS N'EN POSE UN**, et c'est mesuré : les deux cartes exécutables
(`Deadly Flourish`, `Grim Resolve`) ne figurent dans aucune des 37 listes, et les six retardées que
des listes portent restent toutes refusées. Somme close, refus carte par carte et remesures CPU :
[task-90](../docs/tasks/task-90-le-declencheur-retarde.md#mesures) ; la livraison de la passive :
[task-86](../docs/tasks/task-86-les-capacites-retardees.md#mesures).

<a id="cacher-une-carte"></a>
**CACHER UNE CARTE (421) EST ÉCRIT, ET CE N'EST NI JOUER NI DÉPLACER** (task-134) : la 811.1.c.1
écarte la route voisine en toutes lettres — « *Hide is not a subset of Play* » — et la 811.1.c.2
ferme la seconde — « *Hiding a card does not open a chain* ». `Game/Action/Hide` est donc une Game
Action à elle : aucun Chain Item n'est posé, personne ne reçoit Priority, rien ne peut y réagir.
**C'est UN pas**, le régime d'un `[Add]` (429.2) et le critère de
l'[ADR 0008](../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md) appliqué au cas le plus net
qu'il y ait.

**L'offre de la Main Phase gagne un CINQUIÈME préfixe**, `hide:{instance}:battlefield:{n}`
({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundTurnActions} `#hide`) — une entrée par
couple (carte, Battlefield), la forme de `move:`. La destination est **toujours** un Battlefield :
la 107.3.a n'associe de Facedown Zone qu'à eux, donc la Base n'est jamais une réponse.

**Les CINQ prérequis de la 811.1.b sont lus DEUX fois**, et ce ne sont pas les mêmes questions :
l'offre n'ÉNUMÈRE PAS (une offre doit être vraie), la Game Action REFUSE (une liste peut être
contournée, une règle non — la stance d'`assertSatisfiableAbility()`, 402.3). Le moment (son tour,
un Open State de la **310** et non une phase), la zone d'origine (421.2.a — la main **ou** la
Champion Zone), le lieu contrôlé (107.3.c), sa zone libre (107.3.b) et le coût. **Un sixième vit
dans l'offre SEULE** : le mot-clef `[Hidden]` imprimé (811.5) se lit au corpus, que `Game/` ne
touche pas (§7.3).

**Le coût est un `[A]` que la RÈGLE écrit et qu'aucune carte n'imprime** (811.1.b, 135.2.e.5) —
le seul de ce moteur dans ce cas —, et il traverse le site unique du Total Cost
({@see \App\Plugin\Riftbound\Game\Play\CostResolver} `#le-cout-dun-hide`). **AUCUN modificateur
de la 356.4 ne l'atteint**, et c'est encore la 811.1.c.1 : les remises et surcoûts du corpus
s'écrivent tous « *… to **play*** ». Ce que `Swift Scout` écrit (« *You may pay [1] to hide a card
with [Hidden] **instead of [A]*** », 002) est un coût **ALTERNATIF** et non une remise — deux
composantes bougent en sens opposés, ce qu'un `CostModifier` ne sait pas porter —, et **rien n'est
stocké** : une `Swift Scout` qui meurt entre l'offre et le geste fait **remonter** le prix (131.4).

**`RunePoolPayment` est née de ce quatrième payeur** : l'ordre de dépense — le domaine demandé, les
poches applicables (`#les-poches-flechees`), l'universel en dernier (`#luniversel-du-pool`) — est
trois décisions de règle, et deux copies auraient divergé. `#jamais-deux-listes` posé sur un
paiement plutôt que sur une liste. **Aucune poche bornée par une ACTION ne paie ceci** (377.2.b,
`Payable::other()`) : une poche « *use only to play spells* » borne un **Play**.

**Ce qui se STOCKE est le TOUR** (schéma 1.50,
[ADR 0071](../docs/adr/0071-schema-1-50-le-tour-ou-une-carte-a-ete-cachee.md)) : la 811.1.b ouvre le
jeu « *beginning on the next turn* », donc une comparaison avec le tour courant — et le second
nombre n'est écrit nulle part, le registre du tour (1.35) n'en portant qu'UN. Le `[Reaction]` de la
811.6 ne monte **pas** avec lui : il se dérive d'« être dans une Facedown Zone ».

**`GameEvent::CardHidden` est le VINGT-SEPTIÈME émetteur**, un cri par CARTE, crié **APRÈS** le
déplacement (la forme de la 422.1.b et non celle du Kill) ; `UnemittedEvent::CardHidden` quitte la
table, et `Katarina, Reckless` (unl-023-219) — **seule** écoutante du corpus — a enfin un fait à
entendre. **La 421.4 est écrite au seul site qui retirait déjà une carte cachée** (le Cleanup,
107.3.d) : un `reveal` (424) au nom du **PROPRIÉTAIRE** (127.1), posé **avant** le déplacement parce
que la règle écrit « *would* » ({@see \App\Plugin\Riftbound\Game\Cleanup\Cleanup} `#la-421-4`).

**⚠️ AUCUNE POLITIQUE CPU NE CACHE, et c'est l'aveu publié plutôt que caché**
([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
les trois ordres de Main Phase n'énumèrent que `Play`, `Activate` et `Move`, et
`MainPhaseView::candidates()` **retire** le genre `Hide` — aucune `ActionFeature` n'en lit quoi que
ce soit, donc le noter le classerait sur un vecteur **NUL**, c'est-à-dire par l'ordre de l'offre.
Ce serait `first_*` déguisé sur un geste qu'aucune mesure ne justifie. **L'offre, elle, n'a rien
perdu** : le journal consigne chaque `hide:` en `alternatives`, donc « il n'avait rien à cacher » se
distingue après coup de « il a choisi de ne pas ». **Mesuré : 461 `hide:` OFFERTS sur 28 des 30
parties d'une paire qui en porte, ZÉRO joué.**

Somme close, les deux paires et le verdict e2e :
[task-134](../docs/tasks/task-134-cacher-une-carte.md#mesures).

<a id="jouer-depuis-la-face-cachee"></a>
**ET LA SECONDE MOITIÉ EST ÉCRITE : ON JOUE DEPUIS LA FACE CACHÉE** (811.1.b, task-135). La règle
tient en une phrase — « *Beginning on the next turn, this gains [Reaction] and you may play this,
**ignoring its base cost*** » — et elle décide de quatre choses, chacune à un site déjà écrit.

**L'offre porte `play:{instance}:battlefield:{n}`**, une entrée par carte cachée dont le tour
d'arrivée est **antérieur** au tour courant (schéma 1.50) et dont le lieu est toujours contrôlé
(107.3.c). C'est la **CINQUIÈME origine** de la 419.1.a (`#la-troisieme-origine`), aussi
conditionnelle que le Trash : une carte n'est jamais jouable *parce qu'*elle est face cachée, c'est
le texte du mot-clef qui l'autorise, et `PlayCard::fromOrigin()` n'ouvre la zone que pour une carte
que l'offre y a nommée. Une carte cachée CE tour-ci n'est pas offerte et ne porte **aucun
verdict** — la stance de `#pas-de-verdict-au-trash`.

**Le prix se DÉRIVE de l'origine au site unique du Total Cost** (356.1.b,
{@see CostResolver} `#le-cout-dune-cachee`) plutôt que de voyager en argument : trois lecteurs
demandent ce nombre — l'offre, la **reprise d'un item Pending** (`RiftboundPlayableCards::pending()`
rebâtit le prix depuis la CARTE) et le paiement —, et l'origine est la seule chose que les trois
aient sous la main. C'est le trou que `LimitedPlay` `#le-perimetre` nomme pour la 419.3.b, refermé
ici. Zéro n'est pas « moins beaucoup » : un surcoût de la 356.3 et le `[Deflect]` de la 809.1.c
restent dus.

**La destination est FORCÉE** (811.1.d.1), gear compris — « *This includes hidden gear, and
**overrides** the normal restriction that gear have in only being allowed to be played to base* »
(811.1.d.1.a). Ce n'est donc ni un accord de passive (task-93) ni une permission de mot-clef
(822.1.b) mais une borne que la règle pose sur l'**ACTE** : `locationsFor()` n'est pas appelée du
tout, et la 054.1 filtre quand même en sortie (« *Can't beats Can* » précède tout accord). **Un
SORT la porte aussi** : il n'entre nulle part (359.3.d), mais l'item doit se souvenir d'où il vient
pour qu'une reprise (444.2.a) le rende à la BONNE Facedown Zone — la 107.3.a en associe une à
**chaque** Battlefield.

**Le `[Reaction]` de la 811.6 se DÉRIVE de l'état** — « *gains Reaction **while facedown or played
from facedown*** » —, lu par `RiftboundEffectCompiler::wouldHaveReaction()`, la surcharge que son
docblock annonçait pour ce cas depuis la task-29. Rien n'est stocké, et la 811.6.a le rend
**privé** : un champ posé sur l'objet serait lisible dans `state`, servi brut (ADR 0012). La carte
entre donc dans les deux fenêtres (338.1.a, 347.1) **sans une ligne de plus**, la 813.1 emboîtant
`[Reaction]` dans `[Action]`.

**La 421.4 est criée au PLAY comme au Cleanup** : jouer EST un changement de zone, donc le `reveal`
(424) part **avant** le déplacement — la règle écrit « *would* » — au nom du PROPRIÉTAIRE (127.1).
Ce n'est pas redondant avec la 328, qui décrit l'état APRÈS.

<a id="la-borne-dune-carte-cachee"></a>
**Les CIBLES sont bornées au Battlefield où la carte était cachée** (811.1.d.2), par cible
(811.1.d.2.a — vrai par construction, chaque rang appelant l'énumérateur pour son compte). La borne
est un **filtre de Location posé par l'ORIGINE** et jamais un champ de la contrainte : elle se
dérive de l'item — son `origin` plus sa Location (355.15) —, donc **rien n'est stocké de plus** et
elle survit à un item resté Pending le temps d'une question.

**La clause « *unless … makes this impossible* » est STRUCTURELLE** ({@see TargetRequirement}
`#une-borne-de-lieu`) : un Chain Item (355.9.a.2), une carte d'une zone hors Board (355.9.a) et un
JOUEUR n'ont **aucune** Location, donc les borner ne laisserait aucune candidate à des clauses que
la règle ne veut pas fermer. C'est l'**impossibilité** qui est constatée, jamais un texte lu.

**⚠️ ELLE NE COUVRE PAS LA DÉCLENCHÉE DE POSE D'UN PERMANENT CACHÉ, et c'est un écart NOMMÉ.** La
811.1.d.2 dit « *a hidden spell or **a play effect of a hidden permanent*** » ; la seconde moitié
vit dans un `ChainItem` de **capacité**, dont l'`origin` est `null` (419.1.a n'a pas de sujet) et
dont la source est déjà sur le Board sans son tour d'arrivée (124.1). Le porter demanderait un champ
sur `PendingTrigger` (1.24), donc une **seconde** montée de schéma. Quatre cartes du corpus y
tombent — `Blastcone Fae`, `Windsinger`, `Mischievous Marai`, `Edge of Night` —, dont **trois**
bornent déjà leur cible par un « *here* » (359.3.f.1) ou par le lieu de l'attache, et c'est donc
`Blastcone Fae` (« *give a unit -2 [M]* ») qui fait offrir **plus** que la carte. Aucun siège CPU n'y
mène : aucune politique ne cache (ADR 0065).

**Ce qui reste refusé porte son nom** : la 811.1.d.3 (« *causes you to play a unit … at that
battlefield* ») n'a **aucun occupant exécutable** — aucun sort `[Hidden]` du corpus ne compile
aujourd'hui —, et le `[Hidden]` **imprimé** reste ignoré à la compilation (811.3, ADR 0006). Somme
close des onze, les deux paires et le verdict e2e :
[task-135](../docs/tasks/task-135-jouer-depuis-la-face-cachee.md#mesures).

<a id="le-banish"></a>
**LE BANISH (427) EST ÉCRIT, ET CE N'EST NI UN KILL NI UNE DÉFAUSSE** (task-94) : la 427.2.a et la
427.2.b écartent les deux routes voisines en toutes lettres, donc `Game/Action/Banish` est une Game
Action à elle — aucun `permanent_killed` n'est crié, aucun Deathknell (808.1.d) ne part, et la carte
ne passe **pas** par le Trash (un « *when a card arrives in your trash* » ne voit rien).

**Son unique écart de FORME avec le Kill est la zone d'origine** : la 428.2.a borne le Kill au Board,
la 427.1 écrit « *from any other zone* » — d'où la **Chain** comme origine d'un « *Banish this* »
qu'un sort écrit dans son propre texte. La sortie de la 359.3.d trouve alors un item **sans carte**
à trasher, et ce `null` est un fait plutôt qu'un défaut (⚖️ n°2, option A ; `LeaveChain`
`#deja-partie`) : c'est la réserve « *not instructed by its own execution* » de la 829.1.b.1 lue à
l'endroit.

**`GameEvent::Banish` est le vingt-sixième émetteur**, un cri par CARTE (la forme du Kill), et
`UnemittedEvent::Banish` quitte la table. **Le compteur d'inertie n'a pas bougé pour autant** — il
vaut 4 avant comme après —, ce qui est la troisième fois qu'un `NoProducer` est levé sans qu'aucun
chiffre de couverture bouge : les deux écoutantes du corpus butaient ailleurs
([task-94](../docs/tasks/task-94-banish-puis-rejouer.md#mesures)).

<a id="le-burn"></a>
**LE BURN (440) EST ÉCRIT, ET IL PORTE SON PROPRE BURN OUT** (task-79) : les N cartes du dessus du
Main Deck vont au Trash de leur propriétaire (440.1, 127.1) et la 440.4 est la 431.1.b — brûler ce
qu'on peut, `BurnOut::forPlayer()` (431.2.b recycle le Trash **entier**, y compris ce qu'on vient
d'y mettre ; 431.2.c donne un point), puis achever depuis le deck reconstitué. Un « *Burn 3* » sur
un deck de deux laisse donc **une** carte au Trash, et c'est le règlement qui le veut.

**Sa boucle est bornée par `amount`, et cette borne est NATURELLE** — un Burn Out ne s'obtient qu'en
devant une carte —, là où `TurnDraw` n'a aucune borne de ce genre et se donne le Victory Score plus
un en **levant** au-delà. Un deck **et** un trash vides (431.3) atteignent simplement la borne, et
« *as many as possible* » vaut alors zéro.

**Le fait est crié UNE fois par ACTE** (440.1.a, `GameEvent::Burn` — le vingt-cinquième émetteur),
source `null` et cartes brûlées en participants, la forme du Reveal : la 440.2 décrit **une** action
qui déplace X cartes. Un Burn Out au milieu ne coupe pas l'acte en deux. **`burn_out` n'a toujours
aucun `case`** — aucune carte du corpus ne l'écoute.

**QUI brûle est le siège qui ACCOMPLIT l'action** (411.1) : le contrôleur de la résolution pour
« *When **you** play me, [Burn 2]* », le joueur DÉSIGNÉ pour « *Choose a player. **They** [Burn
1]* » (`Blade Twirler`, ven-002-166) — voir `#choisir-un-joueur`.

<a id="une-carte-change-de-zone"></a>
**UNE CARTE CHANGE DE ZONE PAR INSTRUCTION, ET AUCUNE GAME ACTION NE LE NOMME** (108, 124,
task-129). Douze textes du corpus demandent le même geste sous **deux verbes** — « *return a spell
from your trash to your hand* », « *put a card from your hand on the top or bottom of your Main
Deck* », « *put it in your trash* », « *its owner places it on the top or bottom of their Main
Deck* » — et ce n'est ni un Recycle (416, toujours au FOND et toujours au Main Deck), ni une
défausse (422.1, « *from their hand* »), ni un Recall (455, qui va à la Base), ni un Banish (427).
`ExecutableEffect::PlaceInZone` cite donc le **fait** (124), la stance de `Return`.

**UN handler, quatre destinations, un vocabulaire FERMÉ** (⚖️ n°1, option A) :
{@see \App\Plugin\Riftbound\Game\Effect\PlacementDestination} porte `hand` (108.7), `trash`
(108.2), `deck_top` et `deck_bottom` — le Main Deck en vaut **deux** parce que la 108.2 en fait une
zone **ORDONNÉE**, et le geste passe par le point de passage de la 124.1 (`ZoneTransfer`), donc la
cessation d'un token (186.1) est gratuite. **La zone d'arrivée est TOUJOURS celle du PROPRIÉTAIRE**
(127.1) : `Keeper's Verdict` prend une unité **ennemie** et la fait poser sur le deck de son
propriétaire, jamais sur celui du contrôleur de la résolution.

**`return … from your trash` entre par CE handler, et l'aiguillage se lit sur la FORME** : le
règlement ne définit ni « return » ni « put », et `EffectDictionary.json` les classe tous les deux
`MOVE_ZONE`. Un `return` **sans** origine hors Board reste le *bounce* de la 124 (task-53, un objet
du **Board** qui repart en main) ; dès qu'un `fromZone` nomme le Trash ou une main, c'est une
**carte** que la 355.9.a fait désigner dans une zone — la famille dont le règlement donne l'exemple
mot pour mot (« *"Recycle a unit from your trash" targets a unit card in your trash* »), et la zone
balayée est celle que la task-88 avait écrite ({@see \App\Plugin\Riftbound\Service\GameSetup\PlacementShape}
`#deux-verbes-un-geste`).

**« *ON THE TOP OR BOTTOM* » EST UN CHOIX DE MODE** (355.3, ⚖️ n°2 option A), et c'est un **second
producteur** de `ModeQuestion` plutôt qu'un dixième arrêt : le compilateur SYNTHÉTISE un nœud
`choice` à deux branches avant tout aplatissement, donc `SuspensionStage::Mode` (schéma 1.30),
l'identifiant `mode:{rang}:{k}`, `resolveObviousMode()` et la politique `first_mode` servent tels
quels — la stance de la task-88 pour `Location`, un arrêt et deux énumérateurs. **Le rang 0 est le
dessus**, donc l'aveu prend le dessus. **Une destination écrite seule ne demande rien** : une
question à réponse unique ne se pose pas.

**Le LABEL d'un pas porte sa destination** ({@see \App\Plugin\Riftbound\Game\Effect\EffectStep}
`#le-label-dun-pas`) : deux modes étiquetés `place_in_zone` seraient un choix dont rien ne dirait ce
qu'il tranche. Ses trois lecteurs sont ceux qui PUBLIENT — l'offre de modes, la couverture, et le
`detail.steps` d'une résolution consignée.

**RIEN N'EST STOCKÉ et aucun schéma ne monte** : la destination vit sur le pas compilé, et une
compilation reste une fonction pure de (`cardId`, choix figés).

**CE GESTE NE CRIE RIEN**, et c'est mesuré plutôt qu'oublié : aucun `GameEvent` de ce moteur ne
nomme « une carte a changé de zone » — `Discarded` dit une défausse, `Recycle` un recyclage —, et en
crier un affirmerait un fait que la carte n'écrit pas, la faute que la 427.2.a interdit au Banish.
Un émetteur s'ajoutera avec la carte qui l'écoute.

**Ce qui reste refusé porte son nom** : `place_in_zone:pool_selection` — **sans occupant depuis la
task-136** (`Stacked Deck` ENTRE : « *Put 1 into your hand* » ne désigne toujours RIEN, mais sa
PLACE dans la séquence le dit, entre le regard et « *the rest* » —
`#choisir-dans-un-lot-regarde`) —, `return:from:trash:owner:none` (`Shadows of the Past`,
dont la grammaire perd le propriétaire de la zone — l'inventer dirait plus que la carte),
`{effet}:to:{zone}` (le Bannissement et la Champion Zone ne sont pas des destinations de ce
vocabulaire), `{effet}:amount` (« *put 2 cards* », zéro occupant — la 355.15 range UNE cible par
rang) et les deux formes de position que la 355.3 ne saurait trancher (`:position:several`,
`:position:in_mode`), zéro occupant chacune. Somme close des onze cartes, les deux paires CPU et le
compte par destination :
[task-129](../docs/tasks/task-129-une-carte-change-de-zone-par-instruction.md#mesures).

<a id="le-controle-qui-change"></a>
**LE CONTRÔLE D'UN OBJET CHANGE, ET TOUT LE RESTE SE RELIT** (189, 127.1, 455 — task-130).

```
189.   Control is the association between a Game Object and the player who has the ability to use
       it or make decisions for it.
127.1. The Owner of a card is the player whose deck it started the game in. Ownership never changes.
455.   A Recall is when a Permanent is relocated from anywhere to its Base without it being a Move.
```

`gain_control` écrit `CardInstance::setController()` — **un champ DÉJÀ stocké**, donc **aucun schéma
ne monte** (⚖️ n°1, option A) — et ne touche à rien d'autre : la garnison d'un Battlefield est une
liste d'instances dont le camp se lit sur `controllerIndex()` (740.1.a), donc « friendly », les
passives amies, le Contested (190.3.a, « *or otherwise becomes present there* »), les désignations de
Combat (464.2.c.3.a, reposées par le ménage de la 323.2) et la perte d'un lieu sans unité (190.4.c,
323.6) **se relisent** au passage suivant.

**`lose_control` est le même verbe à l'envers, et la règle ne laisse qu'une valeur** : le contrôle
revient au **PROPRIÉTAIRE** (127.1). Un champ « contrôleur d'origine » — l'option B — aurait redit ce
qu'`ownerIndex()` dit déjà. Conséquence gratuite : un objet PRIS puis tué va au Trash de son
propriétaire (428.2), jamais à celui du preneur.

**LE NOUVEAU CONTRÔLEUR EST LE SIÈGE QUI ACCOMPLIT** (411.1) : le contrôleur de la résolution pour
« *Take control of it* », le joueur DÉSIGNÉ pour « *Choose a player. **They** gain control of this* »
(`Glowstone`) — d'où `gain_control` en SIXIÈME entrée de `performedByChosenSeat()`
(`#choisir-un-joueur`).

**`recall` (454-458) ENTRE AVEC EUX, et il le fallait** : les trois cartes écrivent « *… and recall
it* », donc sans un mot du vocabulaire des EFFETS ce chantier n'aurait ouvert personne. Le geste
existait depuis la task-120 et servait trois sites (323.7, 466.1.a.2, le Replacement de mort de la
370) ; ce qui manquait était une façon pour une **carte** de le demander — la situation de `Recycle`
avant la task-99. Il est le SEPTIÈME de la 411.1 et **son acteur ne décide de rien** : la 455 nomme
la Base de l'OBJET, que le `gain_control` du rang précédent vient de changer, et c'est l'ordre du
texte (359.3.d) qui rend « *their base* » vrai sans une ligne.

**AUCUN FAIT N'EST CRIÉ**, et c'est mesuré plutôt qu'oublié : `GameEvent` n'en porte aucun pour la
189, et **aucune carte du corpus n'écoute un changement de contrôle** — un émetteur sans écouteur est
ce qu'`UnemittedEventTest` mesure dans l'autre sens. Aucun `move_completed` non plus : la 456 écrit
qu'un Recall n'est pas un Move.

**Une clause qui REDIT la liaison est lue** (359.3.e.14) : « *Lose control of **that unit*** »
recopie la classification du pas lié, ce que `boundToStep()` refuse (une liaison ne décrit rien). La
redescription n'a pas le droit de **RESSERRER** — un filtre posé sur un objet déjà figé (355.15) ne
serait vérifié par personne —, d'où `:redescribes:narrows`, `:redescribes:{champ}` et
`:redescribes:shape`.

**`Hostile Takeover` ENTRE DEPUIS LA TASK-138, et le CHAMP que la 130 nommait est écrit** (schéma
1.52) : `DelayedAbility::$targetInstanceId` dit ce que l'effet retardé **VISE**, à côté de
`$boundToInstanceId` qui dit ce que son DÉCLENCHEUR **surveille** — les confondre ferait lire
`ending_step_started` comme « concerne cette unité », c'est-à-dire une capacité qui ne partirait
jamais. Le rang est résolu à l'**inscription**, au seul instant où la table de la 355.15 est encore
là (392), et voyage jusqu'à la résolution par l'identité de l'item
(`#un-fait-de-nimporte-quel-siege`).

**Ce qui reste refusé porte son nom** : `gain_control:on_chain`
(355.9.a.2 — `Mystic Reversal` vise un Chain Item, qui a son propre contrôleur (329) et des choix
FIGÉS ; hors périmètre nommé). **Un gear ATTACHÉ qui changerait de contrôleur (718.5) a ZÉRO occupant**, mesuré :
`Glowstone` est un gear **sans tag**, donc jamais un Equipment, et aucun chemin ne l'attache.

**⚠️ AUCUNE PARTIE DU CORPUS N'EN JOUE, et c'est mesuré** : aucune des 37 listes ne porte l'une des
quatre cartes, donc les deux paires CPU rendent **zéro** changement de contrôle et zéro retour au
propriétaire — les chiffres sont identiques avant et après, graine par graine. Somme close des
quatre, les deux paires et le verdict e2e :
[task-130](../docs/tasks/task-130-le-controle-qui-change.md#mesures).

<a id="choisir-un-joueur"></a>
**UN JOUEUR EST UNE CIBLE, ET LE SIÈGE DÉSIGNÉ ACCOMPLIT L'ACTION** (355.9.a, 411.1, task-97).
`TargetRequirement` gagne une forme **`player`** — le HUITIÈME champ et le seul EXCLUSIF : posé,
`cardTypeIds` est vide et tout autre critère fait **lever** le constructeur, parce qu'un joueur n'a
ni classification, ni Location, ni tag, ni état, ni coût imprimé. Les candidates sont des **SIÈGES**,
rendues par le **même** `legalFor()` que les objets (`#jamais-deux-listes`), et le choix est figé
dans `choices['target:{rang}']` sous `player:{siège}` — un préfixe et non une seconde clef : les deux
se lisent au même endroit, et un entier nu serait ambigu avec un identifiant d'instance.

**Le CardAst le dit en propre depuis le schéma 2.160**
([ADR 0058](../docs/adr/0058-schema-cardast-2-160-le-role-du-joueur-choisi.md)) : « *a player* » et
« *an opponent* » laissent tous deux un filtre VIDE, donc les douze impressions produisaient le
même nœud byte pour byte. Les confondre laisserait le contrôleur se désigner **lui-même** là où
onze cartes sur douze l'interdisent (740.2.a) — PLUS que la carte. **En Duel, « *an opponent* » ne
pose donc AUCUNE question** (355.10.d.2, une réponse unique) ; « *a player* » ouvre l'attente
`target` avec une TROISIÈME forme de `detail`, `players[{index}]` (`.agent/routing.md`).

**QUI accomplit voyage par un RANG et jamais par un siège** (411.1, `EffectStep` `#qui-accomplit`) :
la désignation est un choix de partie que la 355.15 fige, donc le pas ne peut porter que l'adresse
de la question — la stance exacte de `boundToStep`. **Quatre effets** acceptent d'être accomplis par
un autre, et la liste est MESURÉE sur ce que le corpus écrit après « *Choose a player. **They** …* » :
la défausse (422), le Burn (440), le point (194.1.c) et le token (439.4, dont le désigné est
PROPRIÉTAIRE). Tout autre effet dont le `source` nomme un joueur désigné est refusé par son nom
(`{effet}.source:player`) : laisser passer ferait agir le contrôleur, c'est-à-dire quelqu'un que la
carte ne nomme pas.

**ET LE SIÈGE DU FAIT EST LA QUATRIÈME FAÇON, celle qui ne DÉSIGNE personne** (411.1, 411.4,
task-138) : « *When a player plays a unit here, **they** may …* » ne fige aucun choix de partie — le
siège est une **coordonnée du fait**, portée par l'item (schéma 1.52,
`#un-fait-de-nimporte-quel-siege`) et non par un rang. `EffectStep::$byPlayerOfEvent` entre donc dans
le compte de « *up to ONE player* » avec les trois autres, et la liste des effets qu'il peut
accomplir est **fermée et mesurée** sur ce que le corpus écrit après « *a player … they* » : la
pioche (413.1), le Buff (426) et le Move (420.2.a).

**LE CHANNEL EST LE CINQUIÈME, ET IL NOMME SON RESPONSABLE DEUX AUTRES FAÇONS** (430, task-107) :
« *Its **owner** channels 1 rune exhausted* » (`Retreat`) lit le PROPRIÉTAIRE d'un objet qu'un pas
antérieur a visé — un RANG qui voyage, comme ci-dessus, la 127.1 rendant le propriétaire stable d'une
zone à l'autre — et « *each player* channels » (`The Papertree`) est un rôle FIXE que rien ne
désigne, donc le pas s'exécute une fois par siège dans l'ordre du tour (303.2.a). Les trois façons
sont EXCLUSIVES — la 411.1 écrit « *up to ONE player* » — et tout autre rôle est refusé par son nom
(`channel.source:{rôle}`). Somme close des onze cartes et remesures :
[task-107](../docs/tasks/task-107-qui-channel-et-dans-quel-etat.md#mesures).

**« *They discard 1* » EST LA PREMIÈRE QUESTION DE CE MOTEUR POSÉE À L'AUTRE SIÈGE EN PLEINE
RÉSOLUTION** : la 422.1.a donne le choix des cartes à « *the player who is performing the action* »,
qui « *may use Private Information to do so* ». `SuspendedResolution::$seatIndex` porte donc le siège
désigné, et le bornage de la 422.4, l'énumérateur et l'attente suivent ce siège-là **sans une ligne
de plus**.

**La politique CPU est `first_legal_target` et non un nom à elle** : un profil résout une politique
par GENRE d'attente, et désigner un joueur est une attente `target`. L'aveu est déplacé dans
l'ORDRE de l'offre — l'adversaire en tête (`RiftboundTargetView` `#les-sieges`) —, ce qui est ce
qu'un joueur ferait sans que rien ne l'ait mesuré.

**Ce qui reste refusé porte son nom** : la **révélation d'une main** (`unsupported_field:
reveal.from:hand`, 5 cartes — `Decree of Strength`, `Mindsplitter`, `Sabotage`, `Insightful
Investigator`, `Scuttle Crab`), un `play` depuis le Trash d'un AUTRE propriétaire (`Kharox`), et le
second `choose` d'`Ashe, Focused`, seul occupant restant de `choose:filter:no_type`. Somme close des
douze et remesures CPU : [task-97](../docs/tasks/task-97-choisir-un-joueur.md#mesures).

<a id="jusqu-a-n-objets"></a>
### « *Up to N* » est une réponse de plus dans la même offre (355.13, 355.11)

```
355.13. If a card specifies that a player chooses "any number" or "up to" some number of Game
        Objects to be affected, they may choose any number of available targets, INCLUDING ZERO.
        If they choose zero, the spell or ability can be played without any targets.
```

`TargetRequirement` gagne `maximum` (task-132), et le genre `target` ne gagne **aucun** arrêt : le
rang pose jusqu'à N questions successives, `awaiting.detail` porte `remaining` (la forme de la
422.5) et l'offre porte **`target:{rang}:done`** dès la première.

**LA 355.8 NE S'APPLIQUE PAS À CETTE CLAUSE**, et c'est la dernière phrase de la règle : un sort à
« *up to* » s'annonce sur un plateau vide, et un rang sans aucune candidate se referme **sans
qu'un pas s'insère** (355.10.d.2 — s'arrêter est alors la seule réponse). Il ne renchérit rien non
plus : le minimum qu'une telle clause impose au Total Cost est **zéro** (809.1.c).

**Trois choses que le rang tient, et chacune est une règle** : on ne désigne pas deux fois le même
objet ; sous une contrainte de GROUPE la **PREMIÈRE** désignée pose la Location que les suivantes
partagent (355.11, « *at the same location* » — `Bellows Breath`, seul occupant du corpus) ; et
l'exécution est celle d'un `each` (`#chacun`) sur une population que le contrôleur a **choisie** au
lieu d'une que le filtre décrit, donc zéro objet fait exactement ce que le texte dit — rien, sans
erreur.

**AUCUN SCHÉMA NE MONTE** : les N désignations d'un rang vivent dans `ChainItem::$choices` sous
`target:{rang}:{ordinal}`, une clef de plus dans une table **opaque** — la stance de `mode:{rang}`
(schéma 1.30) —, et la fermeture explicite est une clef à elle dont la valeur n'est pas une
chaîne, donc les deux lecteurs de désignations la sautent par construction.

**Ce qui reste refusé porte son nom** : `determiner:any` (355.11) — son unique occupant
(`Fox-Fire`) borne le groupe par une **SOMME** de Might que rien ne lit, et un `maximum` sans
borne n'aurait aucun autre occupant ; un `up_to` dont la quantité est DÉRIVÉE du plateau (zéro
occupant — la 355.13 demande le nombre à l'étape 2, la 359.3.f.4 le lirait à l'exécution) ; et une
contrainte de groupe posée sur une clause qui ne désigne qu'un objet (zéro occupant).

<a id="another-est-une-exclusion"></a>
### « *Another* » est une EXCLUSION sur la contrainte, par SOURCE ou par RANG (355.9.b)

`TargetRequirement::$excludes` porte un vocabulaire fermé de **deux** formes — la SOURCE de la
capacité (740.1.a lue à l'envers, ce qu'`excludesTheSource()` lit déjà pour un SUJET depuis la
task-80) et l'objet qu'un pas ANTÉRIEUR a désigné (359.3.e.14, un RANG et jamais une instance). Un
`each` qui exclut est la population **moins** la source. Elle est lue par `admits()` en DERNIER des
critères de la contrainte, avec l'état binaire et pour la même raison : ce qu'elle compare n'est
pas une caractéristique du corpus mais un fait que la PARTIE a écrit.

**Rien n'est stocké** : l'exclusion se recompile avec le reste de la contrainte, et ce qu'elle lit
— la source de l'item, ou la table figée de la 355.15 — est déjà porté par le plateau.

**Ce qui reste refusé porte son nom** : `excludes:self:on_spell` (`Piercing Light`), un
« *another* » écrit `role: self` sur un SORT, qui n'a **aucune source sur le Board** — sa carte
attend dans la zone de la Chain (328) — donc l'exclusion n'écarterait personne et la clause
offrirait la MÊME unité deux fois. `Defiant Dance` démontre que la grammaire SAIT écrire la
liaison (`compound_grant_first`) ; ici elle l'a perdue, et la deviner serait une supposition. Ce
qui le débloque est la **GRAMMAIRE**, pas le moteur. Somme close des vingt entrantes et remesures
CPU : [task-132](../docs/tasks/task-132-deux-formes-de-ciblage.md#mesures).

<a id="letat-dun-objet"></a>
**UN ÉTAT BINAIRE DU PLATEAU EST UN CRITÈRE, sur une cible comme sur une existence** (task-76).
`TargetRequirement` porte `state: ?TargetState` — un vocabulaire fermé à **sept** valeurs,
`is_stunned` (423.1.a), `is_exhausted` (414.1), `is_ready` (415.2, le même champ lu à l'envers),
`is_buffed` (704), `is_empowered` (441.2), `is_attacker` et **`is_defender`** (464.2.c.3 / 323.2, la
task-131 — la 323.2 pose les deux marqueurs au même pas, donc le jumeau n'a coûté qu'un `case`), les seuls prédicats
nommés que le plateau **stocke** et qu'aucune couche de la 477 ne recalcule. Les deux dernières sont
entrées avec la task-116, et par le même dictionnaire : ce qu'une cible sait exiger est exactement
ce qu'une condition de montant sait demander ({@see SubjectHasState}), donc une seule liste sert les
deux — et `is_attacker` a **vidé** les quatre refus `{move,stun}:filter:namedConditions:is_attacker`
au passage. Il est lu par **deux** sites : la candidate
d'un ciblage (`RiftboundTargetView::admits()`, en dernier — c'est son seul critère qui interroge ce
que la PARTIE a écrit) et une condition d'**existence** (`UnitExists`, qui balaie le Board avec le
même `TargetRequirement`).

**Une existence ne passe PAS par la vue de ciblage**, et c'est ce qui la garde juste : la vue
vérifie le surcoût d'un `[Deflect]` (809.1.c), or une existence n'achète rien et ne désigne personne
— en dépendre ferait répondre « *non* » à « *un adversaire contrôle-t-il une unité stunned ?* »
faute de runes pour la cibler.

**La grammaire est lue UNE fois pour trois familles de refus** (`ExistenceConditionShape`
`#trois-appelants`) : un `conditional` d'effet, une passive et un modificateur de coût posent la
même question et la nomment différemment, donc le lecteur rend le détail nu et chaque appelant le
préfixe. Le dernier voisin du vocabulaire — `is_token` (179) — a un lecteur déjà écrit ailleurs,
n'occupe aucun filtre de cible, et reste refusé **par son nom**.

**Le SUJET d'un déclenchement les lit AUSSI depuis la task-80** ({@see SubjectCondition}, qui
délègue ici plutôt que de recopier), **mais pas sur un fait de look-back** : la 124.1 fait tomber
`stunned` au changement de zone, donc une unité tuée arrive au Trash **sans** son statut et la
808.1.d.3 n'a rien à lire. Le refus le dit par son nom (`#le-sujet-est-un-objet`), et l'unique
occupant du corpus (`Solari Shrine`) n'écoute que `permanent_killed`.

**`is_ready` est le MÊME champ qu'`is_exhausted` lu à l'envers** (task-84) : la 414.1 et la 415.1
décrivent les deux orientations d'une carte, donc « ready » est exactement « pas exhausted » et
jamais un troisième état stocké. `Dune Drake` (ogn-131-298) en est le premier occupant.

**`is_attacker` est le seul des six qui ne soit pas un champ nommé de `CardInstance`** : il vit dans
`statusMarkers()`, que le Cleanup repose à chaque passage (323.2). Ce n'est pas une exception au
critère — un marqueur est posé ou il ne l'est pas, et personne ne le dérive —, et le lire est la
lecture que `LayersResolver` fait déjà pour `[Assault]` (807.1.d.1). **`is_token` (179) reste le
seul voisin nommé non écrit**, faute d'occupant sur un filtre de cible.

<a id="compter-comparer-exister"></a>
### Une condition de plateau COMPTE, COMPARE, CONSTATE — ou QUALIFIE un objet LIÉ (task-84, task-127)

**Une existence EST un compte `≥ 1`**, et c'est ce que le partage d'un seul balayage rend vrai par
construction : {@see UnitExists} et {@see CountMatches} décrivent leur population par le **même**
`TargetRequirement` et la balaient par le **même** `BoardPopulation`. Deux définitions de « ce que la
contrainte atteint » auraient divergé au premier champ ajouté à la contrainte.

**Les RUNES se comptent par ce balayage-là**, sans prédicat de zone : une rune channelée vit à la
**Base** (430.1), donc « *if you control 7 or more runes* » est un `cardTypeIds: ['rune']` comme un
autre. Mesuré plutôt que supposé — `rune` est une classification du corpus au même titre qu'`unit`.

**Ce qu'une comparaison sait lire est BORNÉ par la 476**, et c'est la seule borne de cette famille
qui soit une règle plutôt qu'un lecteur manquant :

| Ce que la condition lit | Qui peut la porter | Pourquoi |
|---|---|---|
| une **existence** ou un **compte** (355.9) | un `conditional`, une passive, un modificateur de coût, **une DÉCLENCHÉE** | le Board seul répond ; un seul lecteur sert les quatre |
| `hand_size` (108.7) | un `conditional` et une **déclenchée** | rien ne l'interdirait à une passive — mais aucune carte ne la porte, et un chemin qu'aucune carte n'exerce n'entre pas |
| la **Might sommée** (142.4.b) | un `conditional` et une **déclenchée** | `LayersResolver::friendlyGrants()` ne demande AUCUNE Might résolue, exprès : une condition de passive qui en lirait une relancerait le point fixe de la **476** sur lui-même |
| **DEUX comptes confrontés** (355.9, 740.1.a) | les quatre | « *fewer runes than an opponent* » — deux populations décrites par le même `TargetRequirement`, balayées par le même `BoardPopulation`, lues relativement au **même** siège ({@see \App\Plugin\Riftbound\Game\Effect\Condition\CountsCompare} `#un-seul-siege`) |
| une **RESSOURCE dépensée ce tour** (444.1, 356.7) | un `conditional`, une **DÉCLENCHÉE** et une **PASSIVE** | « *if you've spent [4] or more to play a spell this turn* » — une SOMME sur le registre du tour (1.35) des faits `card_played` du siège, jamais un compteur de plus ({@see \App\Plugin\Riftbound\Game\Effect\Condition\ResourceSpentThisTurn}, task-131). Elle ne lit **aucune Might**, donc elle ne relance pas le point fixe de la 476 — c'est ce qui l'autorise sur une passive, là où `hand_size` et la Might sommée restent dehors. Seul le cri d'un **SORT** porte l'Energy payée (419.4.a, un permanent crie à la POSE), donc « *to play a spell* » est tenu par la règle et non par une lecture de type ; un `activityCardTypeIds` autre refuse par son nom |
| l'**ORIGINE d'un acte de jeu** (419.1.a) | un modificateur de coût **seul** | « *I cost [2] less to play from anywhere other than your hand* » ne pose aucune question au plateau : elle porte sur l'acte en cours, que seul le site du Total Cost connaît — donc ce n'est **pas** un `BoardPredicate` mais un champ à part de `CostModifier` ({@see \App\Plugin\Riftbound\Game\Play\PlayOriginRequirement} `#pas-un-boardpredicate`) |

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
la 476 sur lui-même — une fois par unité et par Cleanup.

<a id="une-condition-de-passive-porte-sur-le-visite"></a>
**ET LA CONDITION D'UNE PASSIVE PEUT PARLER DE L'OBJET VISÉ** (363, task-131) : « *While a friendly
unit defends alone, **it** gets +2 [M]* » (`Wuju Bladesman`) pose la question une fois par
DESTINATAIRE, là où les six formes d'avant la posaient une fois par passive. La grammaire lie les
deux moitiés par un `bindingId` — la condition le déclare, le modificateur y renvoie —, donc la
**population** se lit sur la déclaration et jamais sur le renvoi. Rien n'est stocké
(`FriendlyGrant::$conditionOnTarget` est relu à chaque passe du point fixe) et **aucun schéma ne
monte**.

**Ce qui reste refusé porte son nom** : un camp qui n'est pas AMI (`condition:alone:controller:any`
— `Forbidding Waste`, un LIEU qui vise les deux camps, demanderait un second périmètre de collecte
*et* le balayage du carton d'un Battlefield que `LayersResolver` `#pas-le-carton-du-lieu` ne fait
pas), et le POWER dépensé (`condition:resource_spent:power` — la charge utile de la 1.42 ne le porte
pas, et une clef de plus ne suffirait PAS : `Sivir, Mercenary` compte TOUT ce qui a été payé,
permanents compris, dont le cri ne porte rien). Somme close des neuf et remesures :
[task-131](../docs/tasks/task-131-deux-conditions-de-passive.md#mesures).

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
**révélée** (424.1.a.2 — elle n'a quitté aucune zone, donc « elle » se RELIT au dessus du Main Deck
et n'est dans aucune table de cibles) et la cible qu'un `kill` vient d'envoyer au Trash (`Blood
Money`). Ce qui est lisible là est ce que le corpus imprime et le **contrôleur**, qui SURVIT au
changement de zone (189, la lecture de la task-80) — un état binaire, lui, tombe (124.1).

**Rien n'est stocké et aucun schéma ne monte** : le sujet est un **RANG** comme partout dans ce
dossier, et le filtre se relit de l'artefact à chaque exécution.

**Ce qui reste refusé porte son nom** : un `of.role` qui n'est pas une liaison, une référence en
AVANT (`matches_filter:unbound` — la 359.3.e.14 dit « *earlier* »), un filtre vide, et six champs
qu'un objet déjà nommé ne peut pas porter (une NÉGATION, un mot-clef imprimé, une Might au moment du
fait, une RELATION à un second objet). Somme close des dix et remesures :
[task-127](../docs/tasks/task-127-une-defausse-sans-cible-et-un-si-sur-la-carte-revelee.md#mesures).

<a id="une-defausse-sans-cible"></a>
**ET UNE DÉFAUSSE SANS CLAUSE EST CELLE DU CONTRÔLEUR** (422.1, 411.1, task-127) : « *Discard 2* »
n'écrit aucun `target`, et il n'y a rien à y lire — la 422.1 dit « *from **their** hand* » et la
411.1 nomme le responsable. Un `target` absent **EST** le contrôleur, comme un `source` absent est la
carte. « *Each player discards **their hand*** » est la TROISIÈME forme du geste, à côté du
« *Discard X* » de la 422.5 et de la carte déjà désignée de la 424.3.a : la main est l'**objet** de
l'action et non un montant, donc elle ne porte aucun nombre et **ne suspend pas** — la 422.1.a donne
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
476 n'a rien à protéger après le Cleanup). **Rien n'est stocké** : la condition se relit à chaque
fait, comme celle d'une passive se relit à chaque calcul.

**Elle porte sur la Condition ENTIÈRE, clauses comprises** (`#une-condition-n-clauses`) : une carte à
deux clauses n'en porte qu'UNE, et le détecteur la pose avant de poser la moindre question de clause.

**Le motif opaque `unsupported_trigger: condition` — 6 cartes sous un mot — disparaît**, et ce qui
reste porte son nom : `condition:existence:determiner:self` (`Forgotten Library`, dont la grammaire
écrit « *while you control this battlefield* » en une existence de SOI — ni le contrôleur ni le lieu,
donc la lire ferait partir la capacité quand la carte dit qu'elle dort), `condition:logical:and`,
`condition:named:{id}`. Somme close des douze, les trois entrantes et remesures CPU :
[task-118](../docs/tasks/task-118-une-condition-sur-une-declenchee-et-sur-une-passive.md#mesures).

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
conditions se relisent à chaque passe du point fixe (476), et `[Empowered]` est un champ stocké
(1.26) et non une Might.

**Ce qui reste refusé porte son nom** : `static:cost_modifier:condition:existence` (`Keeper of Law`,
dont la grammaire PERD le « *with exactly two units there* » — la lire appliquerait la remise dès
qu'un lieu est contrôlé, c'est-à-dire **plus** que la carte ; ce qui la débloquerait est la
GRAMMAIRE et non un compte par lieu). **`static:condition:comparison` et `static:condition:logical:and`
ont disparu avec la task-131** — un cumul sur le tour et une conjonction se lisent
(`#compter-comparer-exister`) —, et ce qu'ils recouvraient porte désormais son propre nom :
`condition:resource_spent:power` (`Sivir, Mercenary` ×2), `condition:alone:controller:any`
(`Forbidding Waste`), `condition:named:is_attacker:subject` (`Symbol of the Solari`, dont la
désignation porte sur un JOUEUR avant même que la 740.3.a et son Replacement de fin de Combat ne
soient atteints) et `static:cost_gated` (`Jhin, Meticulous Killer` ×2, un coût alternatif
CONDITIONNEL — 829 n'a qu'une valeur et aucune condition).

<a id="un-montant-derive"></a>
**UN MONTANT AUSSI SE COMPTE, ET IL SE LIT À L'EXÉCUTION** (359.3.f.4, task-101) : « *deal damage
equal to my Might* » et « *draw 1 for each of your Mighty units* » ne chiffrent rien à la
compilation. `EffectStep::$amount` reste un `?int` et le pas porte une **recette**
({@see DerivedAmount}) de **trois** formes fermées — la Might COURANTE de la source (359.3.f.1,
710), un COMPTE multiplié par le facteur imprimé, et depuis la task-116 une **CONDITION** qui
choisit entre les deux nombres qu'une carte imprime (359.3.e, « *Deal 2. If it's attacking, deal 4
**instead*** ») —, que `EffectExecutor::perform()` résout au moment qu'écrit la règle : « *checked
on execution of the referencing instruction* ». **Rien n'est stocké et aucun schéma ne monte.**

**UNE QUATRIÈME LECTURE S'Y AJOUTE, ET C'EST LA SEULE QUI SE FASSE PAR CIBLE** (432, task-119) : le
DOUBLE lit la Might de l'objet **modifié** et non celle de la source, donc son nombre n'est pas un
fait du pas mais un fait de chaque membre — un `each` double chaque unité de SA Might. Elle se lit
au site du snapshot de la 477.3.b (`#le-snapshotting`) et non ici, parce que c'est le seul endroit
qui ait la cible sous la main.

<a id="la-might-de-celui-qui-frappe"></a>
**ET LA STAT SE LIT SUR CELUI QUI FRAPPE, PAS SEULEMENT SUR LA SOURCE** (417, 359.3.f.1, task-121) :
la règle met « *my* » et « *its* » dans la **même phrase** et leur donne **deux** référents — « *the
source of those abilities, **or … one or more targets** of a spell or ability* ». « *Deal damage
equal to **my** Might* » lit le premier, « ***It** deals damage equal to **its** Might* » le second,
et ce qui dit lequel est le champ `source` du nœud, c'est-à-dire **qui inflige les dégâts**.
`DerivedAmount::ofBoundStat()` est la forme de plus : un RANG et jamais une instance, la stance de
`$boundToStep` et d'`$actorStep`.

**UN DUEL EST DEUX PAS, ET LES DEUX MIGHT SONT CELLES D'AVANT LE PREMIER COUP** (⚖️ n°1 de la
task-121, option A). « *They deal damage equal to their Mights to each other* » (`Challenge`) est
**deux** instructions `deal_damage` au même rang de cibles, croisées — A frappe B avec la Might de
A, B frappe A avec la Might de B. Que les deux nombres soient ceux d'avant le duel n'a demandé
**aucune ligne** : la 417.1.b **MARQUE** les dégâts sans toucher à la Might (710), et la 321
interdit un Cleanup pendant une résolution, donc B est encore sur le Board avec sa Might entière
quand il riposte. Pré-lire les deux aurait figé ce que la 359.3.f.4 fait justement vérifier
« *on execution of the referencing instruction* ».

**La grammaire écrit « *its* » de DEUX façons et les deux disent le même objet**, mesuré sur les 17
nœuds à `source` du corpus : 13 redisent la liaison du frappeur, 3 laissent « *its* » sous sa forme
non marquée (`role: self`) et 1 frappe par la source elle-même. **Zéro n'en nomme deux
différentes**, et une liaison qui contredirait le frappeur est refusée par son nom
(`stat_ref:might:dealt_by_other`) — en choisir un serait inventer le nombre.

**Ce qui reste refusé porte son nom**, zéro occupant chacun : un frappeur sous un montant IMPRIMÉ
(`deal_damage.source:printed_amount` — il ne déciderait alors plus rien que ce moteur observe), un
`source` qui nomme un JOUEUR (`:player`, 710 — un joueur n'a pas de Might), une référence en avant
(`:unbound`). **`Alpha Strike` reste dehors** sous `deal_damage.distribution` (417, une RÉPARTITION,
task-119), et tout effet autre que `deal_damage` continue de refuser `source` — `kill.source` en est
la preuve vivante. Somme close des six, les 17 nœuds et remesures CPU :
[task-121](../docs/tasks/task-121-la-source-des-degats.md#mesures).

<a id="le-instead-est-un-montant"></a>
**LE « *… INSTEAD* » D'UNE CARTE EST UN MONTANT, PAS UN REPLACEMENT** (task-116). La grammaire
l'écrit en deux nœuds — l'instruction, puis un `conditional: {replacesPrevious: true}` qui la redit
avec un autre nombre — et le compilateur les **fusionne en UN pas**
(`RiftboundEffectCompiler` `#fusionner`) : les compiler en deux rangs appliquerait les DEUX, et le
rang est ce que trois tables du moteur clefent (355.15, 355.3, 419.3). Ce n'est **pas** le
Replacement de la 370 (« *would … instead* »), qui intercepte un ÉVÉNEMENT et n'a toujours aucun
producteur. Le sujet de la condition voyage comme une cible — un RANG lié (359.3.e.14) ou la SOURCE
(359.3.f.1) —, et deux prédicats entrent : `SubjectHasState` (l'état binaire de l'objet qu'on lui
passe) et `PhaseIs`, **le premier de ce moteur qui interroge la structure du tour** (304, « *your*
Beginning Phase » est deux questions). Un *look-back* ne refuse plus que ce qui parle d'un OBJET
(`#le-look-back-de-might` vaut pour la Might ; la 124.1 n'efface pas la phase courante). Somme close
des huit, écart au cadrage et remesures :
[task-116](../docs/tasks/task-116-le-instead-a-condition.md#mesures).

**Il est lu UNE fois par pas, jamais par membre d'un `each`** — l'inverse exact du snapshot de la
477.3.b, qui est par CIBLE (`#le-snapshotting`). L'écart n'est pas un choix : la 477.3.b limite un
effet *à sa cible*, la 359.3.f.4 lit une information *de l'instruction*.

**Une CONDITION qui parle de la cible fait exception, et c'est la même règle lue à l'endroit** : si
l'instruction décrit N objets (355.10.d) et que sa condition dit « *it* », le nombre n'est pas un
fait du pas mais un fait de chaque membre, donc il se lit par membre (`EffectExecutor`
`#lu-par-cible`). **Zéro occupant au corpus** — les six cartes fusionnées désignent une cible
unique —, et la branche est écrite parce que la grammaire sait l'écrire : sans elle le sujet
vaudrait `null` pour chaque membre, c'est-à-dire « la condition est fausse » sans que rien ne le
dise.

| Qui porte le montant | Ce qu'il peut lire | Qui le résout |
|---|---|---|
| un **pas de résolution** | la Might de la source (710), ou un compte dont la population PEUT lire une Might (708, « *Mighty* ») | `EffectExecutor`, par le **même** énumérateur que les objets d'un `each` |
| une **passive** (477.3) | un compte SEUL, dont la population **ne lit aucune Might** | `LayersResolver` `#le-compte-dune-passive`, par `BoardPopulation` — celui qui répond sans Might |

**La seconde ligne EST la borne de la 476** (⚖️ n°3 de la task-101, option A) : un montant de passive
est relu à chaque passe du point fixe, donc y lire une Might le relancerait sur lui-même — la borne
que `PassiveAbility` `#la-condition-est-lue` posait déjà pour une CONDITION. Elle est tenue des deux
côtés : le compilateur refuse par son nom (`static:amount:count:filter:might`) et `BoardPopulation`
**LÈVE** si une contrainte en portait une malgré tout.

**La portée `self` d'une passive s'ouvre avec ce montant, et pas autrement** : `#pas-la-portee-self`
refusait treize nœuds sur quatorze *parce que leur montant était dérivé*, donc le refus n'a plus
d'objet pour eux — et il reste entier pour le quatorzième, dont le montant est une CONSTANTE et dont
le « *while* » a été perdu par la grammaire.

**Ce qui reste refusé porte son nom** : `stat_ref:energy_cost` (le coût d'une carte DÉFAUSSÉE, qu'une
défausse ne consigne pas dans la table de la 355.15), `count:filter:type:battlefield` (un Battlefield
est une **case** du Board et non un objet posé dessus, 141.1.a.1), `count:filter:no_type` (une
population qui n'est qu'un tag), `binary:{op}` (`multiply` seul — les 15 nœuds du corpus l'écrivent
tous) et `static:amount:stat_ref:passive` (la dépendance de la 478-479). Somme close des 27 cartes,
deux critères de population entrés et remesures CPU :
[task-101](../docs/tasks/task-101-les-nombres-derives.md#mesures).

**Une passive CONDITIONNELLE vise sa propre source** (⚖️ n°1 de la task-84) : `FriendlyGrant` porte
un `condition` et un `sourceOnly`, relus à chaque calcul comme `[Level N]` (824.1.c) et jamais posés
en `ActiveEffect`. Une passive `self` **sans** condition reste refusée — un « *while* » perdu par la
grammaire s'appliquerait en permanence, c'est-à-dire PLUS que la carte.

**Les deux faits d'événement sont LUS depuis la task-98** — « *if you've spent [4] or more* »
(444.1) et « *if you assigned 3 or more excess damage* » (465.2.c.4) : `EmittedEvent` porte une
charge utile (schéma 1.42, `#la-charge-utile-dun-fait`), et {@see EventFactIs} est le premier
prédicat de ce dossier à ne poser **aucune** question au plateau. **Le CUMUL sur le tour est lu
depuis la task-131** (`#compter-comparer-exister`) ; ce qui reste refusé par son nom est une
population d'assignation que la 465.2.c ne redit pas.

<a id="le-look-back-de-might"></a>
**`lastObservedMight` NE RÉPOND PAS à « *if it HAD 3 [M] or less* »**, et c'est mesuré :
`CardInstance::moveTo()` le remet à `null` au changement de zone (124.1 / 709), c'est-à-dire sur la
transition même qu'un `kill` provoque — le champ vaut `null` quand la condition l'interroge. Même
sans ce reset il serait faux, la 321 interdisant un Cleanup pendant une résolution. Le refus porte
son nom (`comparison:stat:might:target_binding`, 6 nœuds) et ce qui le débloquerait est un
**instantané pris au moment du fait**. Récit et mesures :
[task-84](../docs/tasks/task-84-les-conditions-de-plateau.md#mesures).

<a id="la-permission-retiree"></a>
**UN EFFET PEUT RETIRER UN DROIT, et c'est la TROISIÈME sorte d'`ActiveEffect`** (schéma 1.36,
[ADR 0049](../docs/adr/0049-schema-1-36-la-permission-retiree.md)) : « *They can't move it this
turn* » pose `permission: move`, à côté de l'arithmétique (477.3) et du mot-clef accordé (477.2).

**Elle n'interdit que le Standard Move**, et la règle le dit depuis l'autre bout — la 810.1.c.1
précise qu'un `[Ganking]` « *does not restrict or remove options from the Unit's Standard Move* » :
les deux parlent de la liste de la **144**, donc les deux se lisent au même endroit
(`StandardMove::destinations()`). Un Move par **effet** (449) reste possible, la carte disant
« *THEY can't move it* » — le joueur (420.2.a) —, donc `destinationsByInstruction()` ne la lit pas.

**Elle expire à la 317.2.c et jamais au 3d de la 423.1.a.2** : la même carte pose aussi un Stun, les
deux durent le tour, et ce sont deux règles. **Elle n'entre dans aucune somme** — son `amount` vaut
`0` et toute autre valeur lève, la stance d'un mot-clef redondant (810.2) — et les deux boucles de
mot-clef du résolveur l'ignorent **par construction**, comparant un `keyword` non nul.

**TROIS permissions d'EFFET sont lisibles** (schéma **1.43**,
[ADR 0060](../docs/adr/0060-schema-1-43-deux-droits-retires-par-un-effet.md)) : `move` (144),
`chosen_by_enemy_spells` (757, « *this turn* ») et `be_countered` (425.1). Les deux dernières
n'ont demandé **aucune machinerie** — leur lecteur existait pour la passive qui dit la même chose,
et il ne manquait que la valeur. Les quatre autres des 7 nœuds du corpus (`play_cards`,
`play_spells`, `activate_this_ability` ×2) gardent leur refus **par leur nom**
(`modifier:permission:{id}`) : les deux premières retirent un droit à un **JOUEUR**, or un
`ActiveEffect` vit sur un objet.

**UNE QUESTION, DEUX SOURCES** : `chosen_by_enemy_spells` est le premier droit que le corpus écrit
en passive **et** en effet, et `PermissionRestrictions::forbid()` consulte les deux — donc le site
qui refuse une cible n'a pas une ligne de plus, et un défaut de lecture ne peut pas naître d'un côté
seulement. Les deux **vocabulaires** restent séparés : l'un est stocké et relu par un `from()` qui
lève, l'autre se relit de l'artefact.

**⚠️ La protection de `Decree of Rage` n'est OBSERVABLE dans aucune partie**, et c'est nommé plutôt
que promis : la grammaire écrit son « *can't be countered* » comme un pas de sa **résolution**, donc
l'effet se pose une fois le sort résolu — l'item a alors quitté la Chain (359.3.d). Ce qui le
rendrait réel est une lecture **statique** du texte à la finalisation, qu'aucun site n'a.

**`ActiveEffect::$permission` a un lecteur UNIQUE** depuis la task-100 —
`PermissionRestrictions::forbiddenByEffect()` —, interrogé par le Move (144), le ciblage (757) et le
contre (425). Trois `foreach` identiques auraient divergé au premier champ ajouté à `ActiveEffect`.

<a id="une-passive-qui-interdit"></a>
**ET UNE PASSIVE AUSSI, sans rien stocker** (363, 054.1, task-89) : « *I can't be chosen by enemy
spells and abilities* » (757-758), « *Units can't move to base* » (144.4) et « *Units can't move
from here to base* » (359.3.e.6) sont lues par {@see PassiveAbility::restrictionsIn()} et posées
sur le plateau par `PermissionRestrictions`.

**Ce n'est PAS la même famille que celle du dessus, et trois choses les séparent** :

| | l'EFFET (task-76) | la PASSIVE (task-89) |
|---|---|---|
| ce qui la porte | un `ActiveEffect` **stocké** (schéma 1.36) | rien — l'artefact se **relit** à chaque question (363) |
| ce qui la finit | la 317.2.c | la source qui quitte le Board |
| le vocabulaire | `RestrictedPermission`, dont la relecture **lève** | `PassivePermission`, qu'aucun snapshot ne porte |

**Le balayage porte sur les DEUX Boards** — une interdiction est écrite par l'adversaire aussi
souvent que par soi (la stance de `#le-total-cost` et non celle de `LayersResolver` `#chaque-ami`)
— et **la carte d'un LIEU en est une source** : `Vilemaw's Lair`, que la 359.3.e.6 cite mot pour
mot, n'est ni à une Base ni dans une garnison, elle EST le lieu, donc son « *here* » se résout à
son propre index là où `Boardgame::locationOf()` ne rendrait rien.

<a id="le-here-dun-lieu-cible-aussi"></a>
**ET LE CÔTÉ CIBLAGE LE LIT DEPUIS LA TASK-118**, ce qu'il ne faisait pas : la même règle (359.3.f.1)
vaut pour la 355.9, donc `RiftboundTargetView::locationOf()` `#la-carte-dun-lieu-est-le-lieu` résout
lui aussi le « *here* » d'une carte de Battlefield à son **propre index**. Sans lui, une capacité de
LIEU qui cible « ici » n'avait **aucune** candidate et partait pour être retirée aussitôt
(383.3.a.2) — mesuré sur `Dusk Rose Lab` (unl-209-219, « *you may kill a unit you control here to
draw 1* »), dont la déclenchée partait 45 fois et était retirée 45 fois sur 30 parties.

**Un Move par EFFET la lit, à la différence de la permission ci-dessus**, et c'est le règlement qui
le veut : la 76 borne le JOUEUR (« *THEY can't move it* », 420.2.a), celle-ci borne l'objet **et sa
destination**, donc la 359.3.e.6 fait ignorer l'instruction — l'exemple que le règlement donne.

**QUATRE droits de plus sont lus depuis la task-100**, chacun sur un site déjà écrit ou un site
unique : `deal_combat_damage` (465.2.a/b — un `continue` jumeau de celui du Stun dans
`CombatProcess::totalMight()`), `played_here` et `play_to_battlefield_not_conquered_this_turn`
(355.2.a et 054.2 — un **FILTRE** sur l'offre de Locations, `PlayPermissions::forbids()`), et
`be_readied` (415 — le point de passage unique du Readying).

**Un `[Level N]` peut INTERDIRE**, et c'est le miroir de `grantsIn()` : `LevelAbility::
restrictionsIn()` rend un `PassiveRestriction` **conditionné** par le seuil d'XP, relu à chaque
question comme un accord de niveau (824.1.c) et jamais stocké. La forme est lue par le lecteur de la
passive, seul le nom du refus étant re-préfixé `static:level:`.

**La 054.2 est une restriction écrite à l'ENVERS** — elle ne nomme pas ce qu'elle interdit mais la
seule circonstance qu'elle permet —, et « *conquered this turn* » se lit au **registre du tour**
(1.35) et nulle part ailleurs : le Board dit qui contrôle un lieu *maintenant*, jamais qu'on l'a
conquis pendant CE tour. Une carte qui entre sur le Board et dont toutes les cases sont retirées
n'est **pas offerte** : `UnplayableReason` gagne `no_legal_location` (355.2), le jumeau de
`no_legal_target` sur l'autre choix de l'étape 2.

**Les TROIS autres droits gardent leur refus par leur nom** (`static:permission:{id}`), chacun
nommant le site qu'il faudrait écrire : `score_points` (les sites de la 469, et un droit retiré à un
JOUEUR que rien ne porte), `multiple_buffs` (704) et `revealed_here` (le Hide, 811, sans
producteur). **Un quatrième refus n'est pas un droit mais une PORTÉE** :
`be_readied:target:each` — la grammaire écrit le même `permissionId` pour « *je ne peux pas être
redressé* » (`Maduli`) et « *les sorts et capacités ne peuvent pas redresser les unités ennemies* »
(`Mageseeker Warden`), donc le moteur n'honore que la portée `self` et applique **moins** que la
carte plutôt que de figer un camp entier. Sommes closes, entrantes nommées et remesures CPU :
[task-89](../docs/tasks/task-89-les-passives-qui-retirent-un-droit.md#mesures) et
[task-100](../docs/tasks/task-100-les-droits-retires-seconde-moitie.md#mesures).

<a id="la-permission-accordee"></a>
**ET UNE PASSIVE PEUT EN ACCORDER UN, ce qui est le MIROIR de la 89 et non sa symétrie** (task-93,
355.2.b, 144.4) : « *I can be played to a battlefield where there are enemy units* » ajoute une
**Location** à une liste que la 355.2.a a déjà construite, là où une interdiction porte sur une
offre entière. `GrantedPermission` est donc un vocabulaire à part de `PassivePermission` — **six**
valeurs, chacune citant sa règle — et **rien n'est stocké** : un accord se relit de l'artefact à
chaque question (363), donc **aucun schéma ne monte**.

**LE MÊME DROIT S'ÉCRIT SOUS DEUX GRAMMAIRES, ET UN SEUL VOCABULAIRE ARRIVE AU MOTEUR** (task-122) :
les quatre premières valeurs viennent d'un modificateur qui **nomme** son droit (`permissionId`),
les deux dernières — `play_to_occupied_enemy_battlefield` (170.11.a + 190.2) et
`play_to_open_battlefield` (170.11.c, « *unoccupied **and** uncontrolled* ») — d'un « *You may play
me to …* » que la grammaire écrit en modificateur `optional` enveloppant une action `play` vers une
Location **décrite**. `Miss Fortune, Buccaneer` imprime les deux sur la même carte, et c'est ce qui
ferme la question : le fait imprimé est le même, donc l'enum ne se dédouble pas et `PlayPermissions`
ne sait pas laquelle des deux portes a servi ({@see OptionalPlayShape} `#deux-grammaires-un-fait`).
Ce qui reste dehors est le coût **ALTERNATIF** d'un `[Legion]` (`static:optional:alternate_cost:legion`,
`Undying Legion`) : `AlternatePlayCost` n'a qu'une valeur et ne porte aucune condition.

**Il a DEUX origines, et la 002 explique la première** : la carte jouée elle-même, qui est encore
en MAIN et n'est donc pas un Game Object (400, 108.7) — « *Card text supersedes rules text* » —, et
une passive **amie du Board** (`Arachnoid Horror`, « *Friendly units can be played…* »), lue sur
les deux Boards parce que le camp est une **donnée** de l'accord (740.1.a). Un prédicat par droit,
chacun citant sa règle : « occupé, un ennemi seul » (170.11.a, 740.2.a), « que tu attaques »
(464.2.c.1), « où il y a des unités ennemies » (822.1.d, que le règlement cite mot pour mot),
« occupé et à l'ennemi » (170.11.a + 190.2.b — `null` n'est pas un ennemi) et « ouvert » (170.11.c,
dont les deux moitiés sont lues : la 190.4.a laisse un Battlefield contrôlé sans unité le temps
d'un Cleanup, donc « vide » ne veut pas dire « ouvert »).

**La 054.1 (« *Can't beats Can* ») est LUE, et elle a TROIS occupants depuis la task-100** : une
unité qu'un effet interdit de bouger (144) n'obtient rien de ce qu'une Location ouvre, et sur les
Locations de **jeu** `played_here` retire un Battlefield quand le « *only* » de la 054.2 retire tout
le reste — **la Base comprise**. L'ordre de lecture est écrit des deux côtés : accord PUIS
restriction, un accord n'ajoutant qu'à une liste que la restriction filtre en sortie.

**Ce qui reste refusé porte son nom, et sous un nom DISTINCT de celui d'une restriction** :
`static:granted_permission:{id}` — `multiple_buffs` (426.1.b.2) et `be_empowered_again`
(441.1.c.1) demandent un **compteur** là où le plateau stocke un booléen,
`hide_additional_card_here` demande le Hide (811.1.c, sans handler), et `play_units_to_base` est
une **restriction** que la grammaire a rangée en accord. Somme close des 12 et remesures :
[task-93](../docs/tasks/task-93-les-passives-qui-accordent-un-droit.md#mesures) ; les six entrantes
de la seconde grammaire :
[task-122](../docs/tasks/task-122-trois-formes-de-passive.md#mesures).

<a id="le-tag-dune-population"></a>
**ET UNE POPULATION DE PASSIVE SE BORNE PAR UN TAG** (150.2, task-113) : « *Your **Mechs** have
[Shield]* » vise un sous-ensemble par ÉTIQUETTE, ce que le ⚖️ n°1 de la task-43 n'avait jamais
couvert. **La liste des SOURCES du `LayersResolver` ne gagne rien** — c'est un **prédicat de plus**
sur la sixième (`FriendlyGrant` `#le-quatrieme-predicat`), à côté du type, de l'exclusion et du
« *here* » —, et rien n'est stocké : un tag est une caractéristique **imprimée**
(`PrintedCharacteristics::tagsOf()`), relue à chaque calcul comme le reste d'une passive (363).

**La valeur voyage en `originId` du corpus** (`mech`, `sand_soldier`) et jamais en étiquette
imprimée : {@see \App\Plugin\Riftbound\Service\GameSetup\TagVocabulary} traduit une fois, à la
compilation, et un tag hors du dictionnaire fermé **lève** — le slugifier quand même donnerait une
population **vide**, sans erreur et sans trace. `TargetTag` (le ciblage) garde son vocabulaire d'un
mot : le ciblage lit un tag pour DÉSIGNER (821.1.c), la passive pour PEUPLER.

**`equipment` est le seul tag dont la population DONNE au lieu de recevoir** (⚖️ n°2, option A,
Raulnet 2026-09-14) : « *Your Equipment each give [Assault]* » accorde à l'unité que le gear ÉQUIPE
(719, 137.3 — le rappel imprimé dit « *while **equipped unit** is an attacker* »), un Equipment non
attaché ne donne rien (137.3.a), et « *each* » est un **compte** — deux gears donnent deux fois
(807.2). Le contrôleur de l'ATTACHÉ est relu (718.5.f) : un gear adverse ne donne pas. Ce qui décide
est le TAG et non une forme de phrase, la grammaire rendant « *have* » et « *each give* » byte pour
byte identiques.

**Le point fixe de la 476 ne se relance pas** : ni un tag ni une attache n'est une Might, ce qu'un
espion tient plutôt qu'une valeur.

**Ce qui reste refusé porte son nom, et le nom a CHANGÉ DE MOTIF** : un mot-clef accordé par une
passive amie n'est lu que par trois familles — `MightKeyword` (477.2), `AssignmentKeyword` (815.3)
et `AdditionalCostKeyword` (809.2) —, toutes les autres passant par `KeywordsResolver::has()`, qui
ne relit **pas** `friendlyGrants()` (`#pas-la-passive-amie`). `static:grant_keyword:{id}:
no_continuous_reader` refuse donc `[Vision]`, `[Ganking]` et `[Weaponmaster]` accordés, et ce qui le
retirerait est la boucle manquante de `KeywordsResolver`. Somme close des douze, la SORTANTE que ce
refus retrouve (`Gemcraft Seer`, exécutable depuis la task-61 en promettant un mot inerte) et
remesures CPU : [task-113](../docs/tasks/task-113-le-tag-dune-population-de-passive.md#mesures).

<a id="la-seule-unite-gear"></a>
**UNE carte du corpus est `unit` ET `gear`** — `Patched Porobot` (ven-058-166), mesurée avant
d'écrire une ligne : 1 sur 1 180. Les deux règles qui la concernent disent « *Non-Unit Gear* »
en toutes lettres (359.2.d pour l'entrée, 149.3 pour le rappel), donc les deux lecteurs
demandent `unit` **d'abord** et `gear` ensuite — l'ordre du règlement, pas une préférence. Les
écrire dans l'autre sens la ferait entrer prête et sans choix de Location, deux fautes pour un
`in_array` inversé. Elle est refusée aujourd'hui par son texte, et un test daté vérifie
qu'elle tombe bien à la couche du **texte** et non à celle de la sorte de Chain Item.

<a id="executer-n-fois"></a>
**EXÉCUTER N FOIS SE DÉROULE À LA COMPILATION, et l'exécuteur ne gagne aucune boucle** (task-82).
Deux mécaniques portent ce mot et rien d'autre ne les rapproche que le titre — ce qui les sépare est
**qui décide de N** :

| Ce qui répète | Règle | N | Comment |
|---|---|---|---|
| un nœud `repeat` de grammaire | 135.2.b | écrit sur la **carte** | « *Play four Recruit tokens* » est QUATRE instructions, et le compilateur écrit N copies du pas enveloppé |
| le mot-clef **`[Repeat]`** | 820.1.d | **payé** (0 ou 1) | un Optional Additional Cost déclaré à l'annonce (820.1.c.1) ; le `CompiledEffect` d'un item qui l'a déclaré est `steps ++ steps` |

**N copies plutôt qu'un montant, et la raison est la même des deux côtés** : trois mécanismes du
moteur sont clefés par le RANG du pas — la table des cibles, les modes, les arrêts de résolution —,
donc dédoubler les rangs rend la salve de choix de la 820.2.a **gratuite** (« *Choices … do not have
to be the same* ») sans une ligne dans `RiftboundTargetChoice`. Un compteur sur un pas unique aurait
demandé de ranger deux jeux de choix sous une seule clef.

**`[Repeat]` est le SECOND coût additionnel écrit, et l'écart avec `[Accelerate]` est QUI ÉCRIT LE
MONTANT** : la 805.1.a écrit `[1][C]` dans la règle, la 820.1.c le laisse à la carte — donc il
traverse en **argument**, le chemin de la Deflect Value (`AdditionalCost` `#qui-ecrit-le-montant`).
Deux bornes de la 805 sont devenues des règles du **coût** et non de la famille : la 820 ne réserve
rien aux unités, donc `play:{instance}:repeat` existe **sans** Location.

**Aucun schéma ne monte** : la déclaration vit dans `ChainItem::$choices`, opaque par contrat, et
une compilation reste une fonction pure de (`cardId`, choix).

**Ce qui reste refusé porte son nom**, mesuré carte par carte : `repeat:times:for_each` (un N lu au
plateau) et `repeat:times:until` (une boucle à condition) côté grammaire ;
`additional_cost:repeat:discard` (un coût non standard, 357.2) et `additional_cost:repeat:instances`
(820.3, une offre en combinaisons) côté mot-clef. **Une carte chacun.** Sommes closes et remesures :
[task-82](../docs/tasks/task-82-executer-n-fois.md#mesures).

<a id="le-cout-additionnel-dune-carte"></a>
**UN COÛT ADDITIONNEL PEUT ÊTRE ÉCRIT PAR LA CARTE, ET IL A DEUX MOITIÉS** (356.2, task-143) :
« *As you play me, you may discard 1 as an additional cost. If you do, reduce my cost by [2]* ».
Ce qu'il faut **payer** (356.7, 357.2) et ce que payer **déclenche** (356.4.f.1) sont deux choses
qui bloquent séparément, et le refus les nomme dans l'ordre du Process of Play
({@see \App\Plugin\Riftbound\Service\GameSetup\AdditionalCostShape} `#ce-quon-nomme`).

**UNE SEULE CLEF DE DÉCLARATION, `additional`** (⚖️ n°1 de la task-143, option A, Raulnet
2026-09-22) : `play:{instance}[:{location}]:additional`, le TROISIÈME `case` d'`AdditionalCost`
après `[Accelerate]` (805) et `[Repeat]` (820). Un `case` par verbe aurait dit ce que la carte dit
déjà, et une carte à deux verbes aurait demandé deux clefs pour **un** choix — la 355.1.a en parle
au singulier par carte. Ce que la clef porte est lu **sur la carte à la compilation**
({@see CardAdditionalCost}), jamais dans l'identifiant.

**Ce qu'on paie est un `ActivationCosts`**, et ce n'est pas un raccourci : la 356.7 et la 403.1.a
décrivent le **même** vocabulaire de coût, à un MOMENT près — l'étape 2 d'un Play au lieu d'une
activation. Un second type aurait fait deux arithmétiques à tenir d'accord et deux `paidWith` à
servir.

**LE COÛT ENTIER EST APPLIQUÉ AU SITE UNIQUE DU TOTAL COST** (`#le-total-cost`), et jamais par
l'addition de la 356.2 : ses trois parts ne se rangent pas au même étage de la chaîne — la
composante de base ÉCRASÉE en tête (356.1.b, « *ignore this spell's cost* »), les ressources
AJOUTÉES (356.2), la remise RETRANCHÉE avec les autres sous le plancher de la 356.6 (356.4.f,
« *including to 0* »). `AdditionalCost::appliedTo()` **lève** donc pour cette clef.

**UN OBLIGATOIRE NE SE DÉCLARE PAS** (356.2.a.1, « *don't include the word "may"* ») : il entre
dans le prix **offert** et n'est jamais repassé au paiement, là où un optionnel est une **seconde
entrée d'offre** publiée seulement si le pool couvre son total, si le siège a l'XP (730.2) et si la
main peut payer sa défausse (422.1). Une offre doit être vraie.

**LE COÛT QUI DÉSIGNE PARTAGE L'ARRÊT DE LA 1.44** (`#deux-couts-qui-demandent`) : un item de
**CARTE** ouvre `SuspensionStage::ActivationCost` comme un item de capacité, ce que
l'[ADR 0061](../docs/adr/0061-schema-1-44-le-cout-dactivation-qui-designe.md) n'excluait pas — il
parle d'« un item Pending ». **Aucun schéma ne monte** : l'énumérateur, `awaiting.detail`,
l'identifiant `choice:{rang}:{instance}` et la politique `first_card_in_hand` servent tels quels,
et ce qui change est où le coût se **lit**. Il s'ouvre APRÈS les cibles et AVANT le pool, l'ordre
exact d'une activation, et **une fois** : c'est un pas du MOTEUR qui le referme et achève la carte
({@see RiftboundPaymentAction::completeActivationCost()} `#une-carte-aussi`).

<a id="le-fait-du-cout-declare"></a>
**« *IF YOU PAID* » EST UN FAIT, PAS UNE RELECTURE DE L'ITEM** (356.4.f.1, schéma 1.53,
[ADR 0075](../docs/adr/0075-schema-1-53-le-cout-additionnel-declare.md)) : la déclaration vit dans
`ChainItem::$choices` (355.15), or **une déclenchée de POSE ne peut plus la lire** — l'item a quitté
la Chain quand elle résout (337.2, 419.4.a). `EventFacts` gagne donc `additional_cost_paid`, posé
par `PlayCard::begin()` sur l'item **et** sur le cri `card_played`, et lu par les deux endroits où
le corpus écrit la phrase. **C'est un BOOLÉEN** — « *It doesn't matter how much the player actually
paid* » —, **ABSENT** quand la carte n'écrit aucun coût optionnel et `false` quand il a été décliné.

**⚠️ AUCUNE POLITIQUE CPU NE DÉCLARE**, et c'est l'aveu publié plutôt que caché
([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
`first_play_*` prend la forme **nue**, toujours offerte en tête, exactement comme pour un
`[Repeat]`. **Mesuré : 35 `additional` OFFERTS sur 30 parties** (`Zed Champion Deck` /
`Garen Proving Grounds`, qui joue trois `Ruthless Strike`), **ZÉRO déclaré** — et **zéro offre**
sur la paire de référence, qui n'en porte aucune.

**Ce qui reste refusé porte son nom** : un coût qu'un **AUTRE objet** impose (`applies_to_other`,
356.2.a.1 « *or another card* » — `Dragon Roost`), un `kill`, un `exhaust` ou un `spend_buff` qui
**DÉSIGNE** (leur population se décrit par un filtre, donc elle demande le lecteur de cibles du
compilateur et non le namer statique — 14 cartes), une conséquence que rien n'exécute
(`:action`, « *If you do, draw 1* » — la 356.4.f.1 cite elle-même `Clockwork Keeper`), une remise
**comptée** (`:cost_modifier` sous `countedBy` ou `linkedCostBinding` — `Kraken Hunter`, `Ledros`,
`Atakhan`), et le coût additionnel qu'une **passive CONDITIONNELLE** pose (`static:additional_cost`,
`Crescent Guardian`).

**⚠️ UNE CARTE JOUÉE PENDANT UNE RÉSOLUTION (419.3) NE PASSE PAS PAR CET ARRÊT**, et l'écart est
nommé plutôt que supposé impossible : `LimitedPlay` appelle `PlayCard::begin()`/`complete()` en
direct, donc un coût additionnel à désignations n'y serait pas demandé. **Zéro occupant** — aucune
des cartes que la 419.3 fait jouer n'écrit de coût additionnel lisible.

**⚠️ ET UNE CARTE DONT LA FORME NUE EST IMPAYABLE N'EST PAS OFFERTE, même quand sa forme DÉCLARÉE
l'est** : l'offre chiffre le prix nu d'abord et écarte la carte sur `CostNotPayable` avant d'énumérer
les formes. C'est offrir **moins** que la règle, la stance de l'ADR 0006 ; ce qui le débloquerait est
un verdict d'`unplayable` calculé sur l'ensemble des formes plutôt que sur la première.

Somme close des 36, entrantes carte par carte, couverture par Set et remesures CPU :
[task-143](../docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md#mesures).

Écarté nommément, avec ce qui le débloquerait :

- **une destination LIÉE reste refusée, et par famille** (task-73 T2). Une destination *choisie*
  se demande désormais (`#la-destination-dun-move`) ; ce qui reste dehors est une destination que le
  nœud **dérive**, et le refus dit lequel des quatre travaux il faudrait : `ref:location_of_binding`
  demande une table qui rende un **lieu** et non un rang de PAS, `ref:self_before_move` l'origine
  d'un objet avant son propre Move (que rien ne stocke), et `:chosen` la question de la 449.1 avec
  un **filtre de Location** que rien ne sait appliquer — la borne « *a different battlefield* » est
  lue depuis la task-125, celle d'`is_open` (170.11.c) non. Les deux premières n'ont **aucune carte
  au premier refus** — leurs porteuses butent plus haut —, donc les écrire n'ouvrirait personne
  aujourd'hui. **`ref:event_param` a quitté cette liste** (`#la-destination-derivee-dun-move`) :
  ses deux formes se lisent du plateau, et ce qui reste dehors est `ref:location_of_event_param` ;
- **une ORIGINE qui nomme un Battlefield particulier reste refusée** (`from:battlefield:chosen`,
  1 carte). Les deux autres formes de `fromZone` se lisent en **restrictions de cible** (355.10.b,
  359.3.f.1) plutôt qu'en propriétés du Move, ce que `TargetRequirement` exprimait déjà ; celle-ci
  n'a aucun champ qui la dise, et l'ignorer offrirait une unité qui n'est pas au bon lieu ;
- **`[Hidden]` est IGNORÉ À LA COMPILATION** et la carte reste jouable normalement (811.3,
  [ADR 0006](../docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md)) — ce qui reste vrai, la
  811.3 disant qu'une carte à `[Hidden]` « *may be played for its cost as normal* ». **Les DEUX
  moitiés de la règle sont écrites** : le Hide (`#cacher-une-carte`) et le jeu depuis la face
  cachée (`#jouer-depuis-la-face-cachee`). Ce qui reste dehors est le **Hide de la 811.1.c** comme
  Discretionary Action d'un texte de carte autre que le mot-clef, et la borne de la 811.1.d.2 sur
  la déclenchée de pose d'un permanent caché — nommée là-bas ;
- **les unités qui ne portent que des mots-clefs.** Le critère est écrit et vérifié : un mot-clef
  **purement permissif** (n'ajoute que des façons ou des moments de jouer, rien à la résolution) est
  ignoré, les autres refusent la carte. `quick_draw` est le contre-exemple qui fixe le critère — la
  819.1 en fait un mot-clef Permissive **et** un Triggered Ability keyword ;
- **les cartes bi-domaine à Power non nul** : le corpus normalisé ne dit pas si `power: 1`
  avec deux domaines veut dire « l'un ou l'autre » ou « un de chaque ». `CardCost::
  isRepresentable()` répond `false` et la carte n'est pas offerte plutôt que jouée sur une
  supposition. Ce qui le débloque est une lecture du coût imprimé, pas un choix dans le code ;
- **la 356.5** (« *ignoring any and all costs* ») ; la 356.1 et les **coûts non standard sur une
  CARTE** (357.2) sont écrits depuis la task-143 (`#le-cout-additionnel-dune-carte`), et ce qui reste
  de la 356.4.f.1 est sa **conséquence en instruction** — « *If you do, draw 1* » ajoute un pas que
  rien ne pose, là où un `[Repeat]` répète ce que la carte fait déjà ;
- **359.2.a/359.2.b** — « les passives deviennent actives, le texte s'exécute de haut en bas » :
  vraies par vacuité côté permanents, aucune unité jouable n'ayant de texte à exécuter. La 359.3.d,
  son équivalent pour les sorts, est écrite.

**`events[]` dans la réponse d'action — résolu en n'existant pas.** `POST /advance` fait un pas et
un seul, et chaque pas écrit son propre snapshot : la suite des états d'une partie *est* le flux que
l'écran anime et que le replay rejouera. Le client redemande un pas tant qu'il en revient un — il
donne le rythme, jamais la décision.

<a id="les-poches-flechees"></a>
### Le Rune Pool porte des POCHES FLÉCHÉES (377.2.b, 429.1, 002 — schéma 1.45)

« *[Add] 2. **Use only to play spells*** » met son Energy dans une **poche** dont l'usage est borné
({@see \App\Plugin\Riftbound\Game\RunePocket} `#une-poche`, schéma 1.45,
[ADR 0063](../docs/adr/0063-schema-1-45-les-poches-flechees-du-rune-pool.md)). Le règlement n'a
**aucune règle numérotée** pour une ressource à usage borné — la 166 décrit un pool dont tout est
librement dépensable —, donc la borne est du **texte de carte** (002).

**Ce que la 377.2.b ne dit PAS** : elle borne l'ACTIVATION (« *must be true in order to activate* »),
or ces phrases bornent la DÉPENSE — la ressource est déjà ajoutée quand la question se pose. Une
poche est donc un **état du Pool** et jamais une garde de l'offre.

**Le corpus écrit UN fait sous DEUX grammaires, et la grammaire les ramène à une** (schéma CardAst
2.161, [ADR 0062](../docs/adr/0062-schema-cardast-2-161-une-representation-pour-deux-grammaires.md)) :
`Lux, Crownguard` est imprimée « *Use only to* » (`ogs-014-024`) **et** « *Spend this Energy only
to* » (`ven-sp6-006`) pour un même sens, donc la seconde est normalisée vers la première et le
moteur n'a qu'un lecteur. Le vocabulaire y gagne une **troisième borne**, `window: showdown` (308).

**TOUTE question de couverture porte désormais un `Payable`** (⚖️ n°3 de la task-104) — ce qu'on
paie : jouer une carte de types T (353), activer une capacité d'une source de types T (399), ou ni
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
[task-104](../docs/tasks/task-104-les-poches-flechees-du-rune-pool.md#mesures).

<a id="luniversel-du-pool"></a>
### Le Rune Pool porte une colonne UNIVERSELLE (163.2.b, schéma 1.47)

```
163.2.a. Power has a Domain.
163.2.b. Universal Power … may be spent as Power of any Domain.
```

« *[Add] [A]* » crédite une colonne `universal` de `Player::$powerPool` — pas un domaine (la 163.2.a
en donne la liste fermée) mais une colonne de la même table, celle qu'`AddAbility::poolKey()` rendait
depuis la task-33 et qu'aucun pool ne portait
([ADR 0067](../docs/adr/0067-schema-1-47-le-power-universel-du-rune-pool.md)). **Dix cartes,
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
[task-112](../docs/tasks/task-112-le-power-universel.md#mesures).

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
de `Hextech Gauntlets` n'existe qu'une fois l'unité désignée (402.2), donc `ActivationDiscount`
porte la **recette** — la stat plus le rang de la question (355.15) — et
`RiftboundActivationDiscount` la chiffre avant le Total Cost, `CostResolver` ne lisant ni le corpus
ni les couches de la 476. Avant le choix, l'offre publie la remise que **toute** candidate
garantit : le plafond que le cadrage proposait rendait l'offre fausse, et 30 parties l'ont levé
(`#et-il-leve-encore`). La 821.1.c.2 lit la même recette sur l'unité que la règle **nomme**.

**Ce qui reste refusé porte son nom** : `activated:cost_modifier:{forme}` — une seconde remise sur
une même capacité, une portée qui n'est pas `ability_activation_cost`, un `reductionIsChoice`, une
durée, un ordinal. **Zéro occupant chacun.** Somme close des sept et remesures CPU :
[task-106](../docs/tasks/task-106-la-remise-imprimee-sur-une-activation.md#mesures).

**Ce que le résolveur refuse est NOMMÉ** (`CostModifierShape` `#un-seul-namer`), somme close et
détail : [task-59](../docs/tasks/task-59-remises-et-surcouts-statiques.md).

<a id="grain-action"></a>
### Le grain d'un refus est l'ACTION, jamais la carte

**« Jamais silencieusement faux » est le principe** : une carte ne doit pas être jouable en
promettant un texte qui ne s'exécutera jamais, sans erreur et sans trace. Ce qui serait faux est
d'en tirer « donc la carte entière est refusée ». Le refus se pose sur **la plus petite action qui
mentirait** (décision Raulnet, 2026-08-16).

La classification est calculée, jamais devinée : `UnemittedEvent` est la table fermée des événements
que le corpus écoute et que `GameEvent` n'émet pas, chacun avec son producteur (`EventProducer`) et
sa règle. `UnemittedEventTest` la tient fermée **sur les artefacts** — pas d'événement sans verdict,
pas de verdict sans carte qui l'écoute.

| Cas | Ce que la table constate | Issue |
|---|---|---|
| **1 — vacuité** | aucune action ni handler ne produit le fait | la capacité est inerte, la carte redevient **jouable** |
| **2 — auto-produit** | seul le Standard Move de l'unité **elle-même** produirait le fait | la carte est jouable et **son Move refusé** — **aucun occupant** |
| **3 — hétéro-produit** | le fait se produit et personne ne peut décliner ce qui le produit (la sortie de Board d'un Kill, 351.1) | la carte **reste refusée** |

**Le cas 2 est VIDE**, et c'est une issue possible plutôt qu'un exemple : le jour où un événement
n'aura pour producteur qu'une action discrétionnaire de son propre objet, il se réécrira
(`EventProducer` `#le-cas-2-est-vide`).

<a id="trois-engine-facts-de-moins"></a>
**IL RESTE DEUX `EngineFact`, et la task-87 en a retiré TROIS le même jour** — `chosen` (355.8),
`recycle` (416) et `draw` (413). C'est le premier départ de ce verdict-là, et il ne ressemble à
aucun des précédents : les onze événements partis avant attendaient un **geste** (un handler, une
Game Action), ceux-ci l'avaient et ce qui manquait était le **cri**. C'est exactement ce que le cas
3 dit — « le fait se produit, rien ne peut l'empêcher, la carte reste refusée » —, donc aucune
capacité n'a été rendue inerte et aucun chiffre de déclencheur neutralisé n'a bougé.

**Ce qu'il a fallu trancher n'était pas le producteur mais le GRAIN et le MOMENT**, ce qu'aucune
règle n'écrit pour `chosen` : il est crié à la **finalisation** de l'item (`GameEvent::Chosen`
`#a-la-finalisation`, la 809.1.c payant « *each time they choose* » à la 356.2), un cri par cible
retenue ; un recyclage crie par **ACTE** (416.1, « *one or more cards* ») et une pioche par
**CARTE** (413.1, « *a single card* »), parce que `Frigid Jewel` compte « *your second card each
turn* » et que le registre du tour compte des **faits**.

**Les deux qui restent sont `ability_activated` (399) et `left_board` (351.1)**, chacun un cadrage
à part. Somme close des 16 écoutantes et remesures :
[task-87](../docs/tasks/task-87-les-emetteurs-chosen-recycle-draw.md#mesures).

**Le compte des déclencheurs neutralisés n'a pas à descendre, il a à être RELU.**
`riftbound:effects:coverage` les compte dans une section à eux, et un `no_producer` est **daté du
moteur qui le porte** : le jour où un émetteur ou un handler naît, ces cartes redeviennent refusées
et la liste jouable raccourcit. **C'est le seul chiffre de ce dossier dont une remontée soit une
bonne nouvelle.**

**Il vaut 1 aujourd'hui** (`card_seen_while_looking`), et **deux** handlers l'ont laissé **là où il
était** — `reveal` (424) et `burn` (440), l'inverse exact du `stun` ci-dessous. Le premier a deux
écoutantes qui butent ailleurs (une `replacement`, et une qui écoute depuis le Main Deck) ; le
second n'en neutralisait **aucune**, sa seule écoutante du corpus (`Forgotten Relic`, ven-108-166)
étant une capacité **retardée** que rien ne compile. Un `NoProducer` peut donc être levé sans qu'un
seul chiffre de la couverture bouge, et c'est ce que la task-79 a mesuré. Sa
descente de **7 à 1** est la
démonstration de la phrase ci-dessus plutôt qu'un progrès : le handler `stun` (423) fait exister le
fait, donc `unit_stunned` a quitté `UnemittedEvent` et les **six** capacités qu'il neutralisait ont
cessé d'être inertes — deux redeviennent refusées sur `trigger_subject_unknown`, quatre sur
`unsupported_trigger: filter.controller`. Une baisse de ce compteur n'est donc **pas** une bonne
nouvelle en soi : c'est une colonne qui se vide dans une autre, et il faut lire laquelle
([task-70](../docs/tasks/task-70-stun.md#mesures)).

### Les déclenchements

**Le CardAst dit de QUOI un déclenchement parle**, et le compilateur le lit au lieu de refuser en
bloc. Sans ce champ, deux cartes aux textes opposés produisaient des nœuds `triggered` **identiques
au byte près**, avec zéro diagnostic : c'est la meilleure illustration du piège que
`docs/CARDAST.md` décrit — structurellement valide, sémantiquement faux, invisible aux trois
rapports. Le récit et sa mesure : [task-04](../docs/tasks/task-04-effets-et-triggers.md).

`TriggerNode.subject` porte **quatre** questions, chacune fermée :

| champ | valeurs | ce qu'il dit |
|---|---|---|
| `object` | `self` / `filtered` / `any` / `unrecorded` | à QUOI le fait est arrivé (383.4.a) |
| `location` | `any` / `here` / `battlefield` / `other_battlefield` / `unrecorded` | OÙ (359.3.f.1, 141.1.a.1, 740.1.a) |
| `direction` | `to` / `from` / `null` | le SENS du lieu, que seul `move_completed` (453) ait |
| `restrictions[]` | **sept** genres `{kind, …}` | sous quelles CIRCONSTANCES |

<a id="une-condition-n-clauses"></a>
**ET UNE CAPACITÉ A N CONDITIONS, PAS UNE** (383.2.a, schéma CardAst 2.159,
[ADR 0057](../docs/adr/0057-schema-cardast-2-159-les-conditions-composees.md)). La 383.3.a.3 cite
`Ornn, Blacksmith` mot pour mot — « *When you play me **or when I hold**, …* » — comme **UNE**
capacité dont la Condition tient deux clauses. `TriggerNode.alternatives[]` les porte, chacune avec
SES événements, SA référence et SON sujet ; les champs de tête restent la première clause, et la
clef est **absente** quand il n'y en a qu'une.

**Le RANG d'une capacité ne bouge pas**, et c'est la raison de la forme : `sourceAbilityIndex`
(1.22) et `delayedAbilityIndex` (1.39) sont des adresses que les snapshots portent, donc scinder en
deux `triggered` de même effet aurait déplacé toute capacité suivante de la carte.

**Une clause est un ÉCOUTEUR COMPLET** (`TriggerListener` `#alternatives`) : le détecteur lui pose
exactement les mêmes questions qu'à la tête, et **s'arrête à la première qui répond** — la 383.1 dit
« *once for each time its condition is met* », donc un fait fait partir la capacité une fois. Un
refus porte le **rang** de la clause qui bute (`alt:{n}:` devant le détail), sans quoi deux
chantiers distincts se compteraient sous un mot.

**La septième circonstance est `participant`** (434.1.a.1) — « *When you attach an Equipment **to
me*** » : le sujet est `self`, l'Equipment est ce **avec quoi** le fait arrive. Elle est **refusée
par son nom**, et la mesure dit pourquoi : `Attach::perform()` crie l'objet ATTACHÉ en source et
aucun participant, donc « *to me* » n'a rien à lire
([task-95](../docs/tasks/task-95-les-conditions-composees-dun-declencheur.md#mesures)).

**`unrecorded` reste l'aveu et il ne se dilue pas** : ce que la grammaire ne range dans aucun de ces
quatre champs y reste, et reste tarifé dans `report-gaps`
(`TriggerClauseParser::subjectRestriction`). Consommer sans représenter est pire que laisser
visible, et la task-71 a ajouté des champs sans jamais retirer cette porte.

<a id="le-legion"></a>
**`[Legion]` (812) EST LA TROISIÈME DEPENDENT ABILITY, ET SA CONDITION SE LIT AU REGISTRE DU TOUR**
(task-111) : « *[Legion] > When you play me, …* » n'est Active que si son contrôleur a **Finalized une
AUTRE carte** ce tour-ci (812.1.c), donc le contrôle se pose là où celui d'`[Empowered]` se pose déjà
— sur le `TriggerListener` (`#loreille-dune-legion`), rien n'étant stocké et tout étant relu à
l'instant où la capacité pourrait partir. La **812.2** est vraie sans une ligne : trois Legion d'un
même siège lisent le même registre.

**⚠️ FINALISÉE N'EST PAS RÉSOLUE, et c'est ce qui a décidé du fait à lire** : `card_played` part à la
RÉSOLUTION (419.4.a, `#419-4-a`), donc un sort **contré** (425) ne le crie jamais alors que la 812.1.c
le compte. Le registre porte donc `card_finalized` (329.3, schéma **1.46**,
[ADR 0066](../docs/adr/0066-schema-1-46-le-fait-de-la-finalisation-et-le-legion.md)), crié par le
**seul** site où la 329.3 a lieu (`ChainProcess::finalize()` `#la-finalisation-est-un-fait`), un cri
par **CARTE** — une capacité n'en crie aucun (400), et la porteuse s'exclut par son instance (« *a
card different* »). **Aucune carte du corpus ne l'écoute**, mesuré : il n'entre dans aucun
déclencheur.

**L'item porte `legion` (812.3) EN PLUS de son rang**, et c'est ce qui distingue ce mot-clef des cinq
autres `TriggeredKeyword` : leur capacité est au **règlement** et se fabrique, le `[Text]` d'un
`[Legion]` est dans l'artefact et se compile par son adresse. Les trois lecteurs de `sourceKeyword`
demandent donc `synthesizesItsAbility()` là où ils demandaient « ce champ est-il posé ? »
({@see \App\Plugin\Riftbound\Game\Layers\TriggeredKeyword} `#ecrite-sur-la-carte`).

**Ce qui reste dehors, et par son nom** : un `[Legion]` dont le `[Text]` n'est pas une déclenchée
garde le refus que sa FORME lui donne — `static:cost_modifier:condition:named:has_played_card_this_turn`,
`static:action`, `static:optional`, une carte chacun ; un `[Legion]` **accordé** est refusé sous
`grant_keyword:legion:dependent` (zéro occupant) ; et la 812.3 comme **critère** d'une autre carte
n'a aucun occupant lisible. Somme close des huit et remesures CPU :
[task-111](../docs/tasks/task-111-legion.md#mesures).

<a id="lamplificateur"></a>
**UNE PASSIVE PEUT AJOUTER UN DÉPART, ET C'EST UN `PendingTrigger` DE PLUS** (383.1, task-122,
⚖️ n°2 option A) : « *Your [Deathknell] effects trigger an additional time* » (`Karthus, Eternal`),
« *Your hold / conquer effects for … **here*** » (`Blue Sentinel`, `Red Brambleback`) font partir la
capacité **deux fois**, et la seconde est une copie posée **juste après l'original** dans le lot que
la 383.3.d fait ordonner. L'autre lecture — résoudre l'item deux fois — est fausse par la règle : la
383.3.d ordonne des **ITEMS**, jamais des résolutions.

**Rien n'est stocké** : la copie est un item de plus dans `pendingTriggers` (schéma 1.24, déjà
porté) et l'amplificateur se **relit** de l'artefact à chaque détection (363), donc **aucun schéma
ne monte**.

**Deux critères, chacun cité par sa règle** ({@see TriggerAmplifier} `#deux-criteres-une-regle-chacun`) :
un `[Deathknell]` est lu comme « *this **and similar effects that trigger on their source's
death*** » (808.1.d) — le fait doit nommer la SOURCE de la capacité amplifiée, donc « *when a
friendly unit dies* » n'en est pas un —, et le « *here* » se compare au Battlefield que le Hold
(469.2) ou le Conquer (469.1) porte en source. Le « *Your* » est le contrôleur de la capacité
**amplifiée** (740.1.a) et jamais le siège du fait : un Deathknell part d'une mort que l'adversaire
a provoquée.

**⚠️ LE PLAFOND DE LA 383.3.d N'A PAS BOUGÉ, ET CE QUI EST PERMUTÉ A CHANGÉ** : `MAX_ORDERED` vaut
toujours **4** (`#le-plafond-dordre`), et un lot doublé le dépasse — **mesuré**, pas supposé :
`Voilbear Dragon Storm` / `Orn Power Nexus 9 Seals` lève sur **6** déclenchements simultanés au
premier Hold que `Blue Sentinel` amplifie. Ce qui est permuté est donc le **GROUPE** et non
l'entrée : deux `PendingTrigger` identiques champ pour champ sont deux copies d'une même capacité,
et elles sont posées côte à côte
({@see RiftboundOrderTriggersActions} `#deux-copies-restent-ensemble`).

**C'est OFFRIR MOINS que la 383.3.d, et c'est nommé** : la règle laisse intercaler une autre
capacité entre deux instances, et cet ordre-là n'est pas offert — la stance de l'ADR 0006, le moteur
offre moins que la carte, jamais plus. **Rien n'est stocké** pour ça : l'identité de deux entrées
est une fonction pure de leur payload, donc le schéma 1.24 ne bouge pas. Deux `[Deathknell]` d'un
même permanent (808.2.a) portent deux `abilityIndex` et restent **distincts**. Le geste
**incrémental** que le docblock nomme depuis la task-40 reste hors périmètre.

**Ce qui reste refusé porte son nom** (`static:trigger_amplifier:{forme}`), zéro occupant chacun :
un fait qu'aucun critère ne borne (`event:{id}`), une Location que la source ne nomme pas
(`location_scope:{id}`), un montant absent, et une passive **conditionnée**. Somme close des cinq
cartes : [task-122](../docs/tasks/task-122-trois-formes-de-passive.md#mesures).

<a id="le-sujet-est-un-objet"></a>
**LE SUJET EST UN OBJET FILTRÉ, ET SON CONTRÔLEUR SE LIT SUR LUI** (task-80). « *When a friendly
unit dies* » ne nomme aucun joueur : ce qui déclenche est un **objet**, et « friendly » se lit
relativement à la **source** (740.1.a) et non au siège dont l'action a produit le fait — une unité
amie peut mourir de l'action d'un adversaire. Quatre lectures entrent, toutes par le prédicat d'une
**cible** (`#jamais-deux-listes`) :

| Ce que le sujet porte | Lu par | Refusé quand |
|---|---|---|
| **aucun rôle** (`reference` redit le sujet) | `MATCHABLE_ROLES` gagne `none` **nommément** | la référence dit **plus** que le sujet (`role:none:reference_differs`) ; une enveloppe nichée qui restreint est `role:nested` |
| `role: opponent` | la comparaison de `controller` **inversée** | — (en Duel il n'y a qu'un adversaire ; `self_or_teammate` et `each_player` restent dehors, ils demandent QUI est allié) |
| `role: any_player` | **aucune comparaison** : le fait vient de n'importe quel siège, et l'ITEM dit lequel (`#un-fait-de-nimporte-quel-siege`) | — (il ne demande à savoir qui est allié de personne) |
| `filter.controller` | `TargetController::admits()`, relativement à la source | une troisième valeur, par son nom |
| `filter.excludes` | le participant ≠ la source (« *another* ») | toute forme autre que `{role: self}` |
| `filters[]: matches_filter` | **comme un filtre de sujet** — c'est la même phrase écrite par une grammaire d'avant la 71 | un `of.role` autre qu'`event_param`, un `eventParam` hors `card`/`unit`, ou un filtre qui **contredit** le sujet |

**`filter.namedConditions` — ce que le COUPLE (prédicat, événement) décide.** `SubjectCondition`
porte les quatre prédicats lisibles et **délègue** à `TargetState` les deux que la task-76 a écrits,
plutôt que d'élargir le vocabulaire d'une cible. Mais un état que le **changement de zone** fait
tomber n'est pas lisible au *look-back* : `CardInstance::moveTo()` remet `buffed` (705) et `stunned`
(124.1) à zéro, et le détecteur regarde **après** le Cleanup, donc sur un `permanent_killed` le
prédicat répondrait `false` par construction et la capacité ne partirait **jamais** — ce que
`#grain-action` interdit. Le refus porte son nom (`:looks_back`), et ce qui le débloquerait est un
**instantané des attributs dans `EmittedEvent`**, c'est-à-dire une montée de schéma. Le contrôleur,
lui, **survit** (189), et c'est ce qui rend `filter.controller` lisible là où aucun état binaire ne
l'est. `is_mighty` (709) et `is_at_my_battlefield` restent nommés non écrits, le second doublant
`location`.

<a id="un-fait-de-nimporte-quel-siege"></a>
**`role: any_player` NE COMPARE AUCUN SIÈGE, ET L'ITEM PORTE DÉSORMAIS L'IDENTITÉ DE SON FAIT**
(383.4, 411.1, task-138 — schéma 1.52,
[ADR 0073](../docs/adr/0073-schema-1-52-lidentite-du-fait.md)). « *When a player plays a spell,
**they** may …* » part pour un fait de **n'importe quel** siège : c'est `none` sans comparaison pour
une autre raison — l'un ne nomme aucun joueur, l'autre les nomme tous.

**Ce qui n'était pas gratuit est la SUITE**, et c'est ce que le schéma porte : « *they* » est le
siège du FAIT (411.1), et ce siège **n'est pas le contrôleur de la capacité** — celui d'un
Battlefield est qui le tient (190.2), et le fait vient d'en face une fois sur deux.
`PendingTrigger::$seatIndex` porte le contrôleur (383.3.d en a besoin pour l'ordre), donc `eventSeat`
et `eventInstanceId` voyagent **à côté**, sur les deux porteurs sérialisés
({@see \App\Plugin\Riftbound\Game\Trigger\EventIdentity}).

**Ce n'est PAS une clef de plus d'`EventFacts`** : ce vocabulaire fermé porte des NOMBRES mesurés
(1.42) et sa relecture LÈVE sur une clef inconnue ; « qui » et « quoi » sont les deux **coordonnées**
du fait et non des mesures.

**DEUX lecteurs, deux drapeaux sur le PAS** — et chacun est exclusif de son voisin naturel :

| Drapeau | Ce qu'il lit | Exclusif de |
|---|---|---|
| `EffectStep::$onEventObject` | l'OBJET du fait, TROISIÈME antécédent d'un « *it* » (383.4.a) | `boundToStep` — un « *it* » a **un** antécédent |
| `EffectStep::$byPlayerOfEvent` | le SIÈGE du fait, QUATRIÈME façon de nommer un responsable (411.1) | `actorStep`, `ownerOfStep`, `byEachSeat` — « *up to ONE player* » |

**La grammaire écrit l'objet de DEUX façons et les deux disent le même** : `target_binding:
trigger_subject` (qui redit le sujet du déclencheur, et que `push()` ne retient donc pas) et
`event_param: card|unit`. Une instance PARTIE entre le fait et la résolution fait **ignorer**
l'instruction (359.3.e.6), par le même lecteur qu'une liaison morte.

**LA QUESTION D'UN COÛT DE BASE OPTIONNEL SUIT LE RESPONSABLE DE CE QU'ELLE DÉBLOQUE** (383.3.a +
411.1) : « *they may pay [1] to [Buff] it* » est posé au siège du fait et payé de **SON** pool
({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundOptionalBaseCost} `#a-qui-la-question`).
Poser la question au contrôleur du Battlefield aurait fait décider le mauvais joueur, silencieusement.

**Le détecteur rend la LISTE des objets et non leur compte** : la 383.1 fait partir la capacité une
fois par objet, donc chaque départ nomme le sien.

**Ce qui reste refusé porte son nom, et ce ne sont PLUS les refus de ce chantier** :
`optional:modifier:filter:controllerRef` (`Abandoned Hall` — « *a unit **they control** here* »
décrit une population relativement au siège du FAIT, alors que l'énumération de cibles lit celui de
l'item ; ce qui le débloquerait est une énumération relative à un autre siège **plus** la question
posée à ce siège-là, 355.5 contre 411.1), `filter.lacksNamedConditions` (`Star Spring`),
`ordinal:filtered_subject` (`The Dreaming Tree`, task-75) et `ready:determiner:self` (`Guards!` —
« *it* » y est l'objet d'un pas antérieur qui le **CRÉE**, or un `create_token` n'inscrit rien dans
la table de la 355.15 : ce qui le débloquerait est une liaison vers un objet créé À L'EXÉCUTION, qui
doit de surcroît survivre à l'arrêt de la 383.3.a.3 posé au rang suivant). Somme close des huit et
remesures CPU :
[task-138](../docs/tasks/task-138-linstance-du-fait-portee-jusqua-la-resolution.md#mesures).

**UN ÉVÉNEMENT À PLUSIEURS OBJETS FAIT PARTIR LA CAPACITÉ UNE FOIS PAR OBJET** qui satisfait le
filtre (383.1, ⚖️ n°1 de la task-80) — trois morts sont trois faits. La population lue est celle
qu'`EmittedEvent::concerns()` interroge déjà, source **et** participants (`#participants`), donc
`self` et `filtered` ne répondent pas sur deux plateaux. **Zéro occupant au corpus**, mesuré : aucun
sujet filtré n'écoute un événement à participants, et un `permanent_killed` est crié **par unité**.

<a id="le-plafond-dordre"></a>
**⚠️ ET LE PLAFOND DE LA 383.3.d A GAGNÉ UN OCCUPANT** : `Ravenbloom Student` devenant exécutable,
`Lux Proving Grounds` en pose **trois** exemplaires et produit **quatre** déclenchements simultanés
d'un même siège. `RiftboundOrderTriggersActions::MAX_ORDERED` passe de 3 à **4** — la 383.3.d reste
vraie, le joueur reçoit tous les ordres. Un cinquième ne fera **pas** monter ce chiffre : 5! vaut
120 entrées, et ce qu'il demandera est le geste **incrémental** que ce docblock nomme depuis la
task-40. Récit, somme close des 49 cartes et remesures CPU :
[task-80](../docs/tasks/task-80-le-sujet-est-un-objet-filtre.md#mesures).

**LE REFUS EST NOMMÉ PAR FAMILLE.** `unsupported_trigger_restriction` porte le **genre** en détail,
donc « N cartes au sujet inconnu » est devenu autant de chantiers cadrables — et chaque genre nomme
ce qui le fermerait (`EffectCompilationRefusal` `#par-famille`). **Trois des six sont écrits** :
`turn_owner` lit le Turn Player (304), `window` un Showdown ouvert (308.1) ou un Combat (464), et
`ordinal` le **registre du tour** (383.1, schéma 1.35 — voir `#la-nieme-fois`). Les trois autres
demandent un état que rien ne stocke — un `[Hidden]` pour `origin` (811, sans producteur), le compte
des unités d'un camp à l'instant du fait pour `designation`, une charge utile d'événement plus riche
que le siège, l'objet et les participants d'`EmittedEvent` pour `event_qualifier`.

**⚠️ QUATRE DES SIX SONT ÉCRITS DEPUIS LA TASK-98** : `event_qualifier` a reçu la charge utile qu'il
demandait (`#la-charge-utile-dun-fait`), et **quatre de ses cinq valeurs** sont lues — `with_spell`
(355.9.a.2), `after_attack` (464.2.c), `open_battlefield` (170.11.c), `with_mighty_units` (708). La
cinquième, `of_gear`, garde son refus **par son nom** : zéro occupant au corpus. Les DEUX derniers
genres, `origin` et `designation`, attendent toujours ce que ce paragraphe leur nomme.

<a id="la-nieme-fois"></a>
**« *THE [Nth] TIME … EACH TURN* » (383.1) SE COMPTE AU REGISTRE DU TOUR**, que `Boardgame` porte
depuis le schéma 1.35 ([ADR 0048](../docs/adr/0048-schema-1-35-le-registre-du-tour.md)) : la liste
ordonnée des `EmittedEvent` du tour courant, appendue au seul site d'émission et vidée là où
`scoredThisTurn` l'est (470). Il se **stocke** parce que rien ne le redérive — un snapshot porte
l'état d'une partie et jamais ce qui s'y est produit —, et ce n'est **pas** l'`events[]` que §12.12
interdit : il ne porte qu'un tour, il n'est servi à aucun navigateur, et c'est un compteur de règle.

**La grammaire écrit la même question sous DEUX clefs** — `trigger.filters[]: ordinal_occurrence` et
`subject.restrictions[]: ordinal` (la famille B de la task-71) — et le compilateur les réconcilie en
**un** rang, deux rangs différents étant refusés par leur nom. **Le compte a deux portées, celles du
sujet** : l'objet quand le sujet exige la source (383.4.a), le siège sinon.

<a id="ton-nieme-objet"></a>
**« *YOUR SECOND CARD EACH TURN* » N'EST PAS UNE TROISIÈME ÉCRITURE DU RANG — c'est un SUJET QUI NE
DÉCRIT AUCUN OBJET** (task-137, ⚖️ n°2 option A), et la mesure a corrigé le cadrage : les quatre
cartes (`Astral Heron`, `Darius, Trifarian` ×2, `Frigid Jewel`) portent leur rang dans
`subject.restrictions[]: ordinal`, c'est-à-dire la **seconde** clef ci-dessus, lue depuis la
task-75. Ce qui les refusait est le `determiner: each` posé sur le **filtre** du sujet.

Or ce filtre ne dit que `controller: friendly`, exactement le siège que `reference.role: controller`
nomme déjà : un sujet qui ne restreint **rien** de l'objet n'est pas un sujet filtré. Il entre donc
par la branche `any`, le compte reste par **SIÈGE**, et `ordinal:filtered_subject` garde ses zéro
occupant — il ne refuse plus que ce qui décrit réellement un objet.

**QUATRE conditions, et la quatrième est celle qui empêche la lecture d'être fausse**
({@see \App\Plugin\Riftbound\Service\GameSetup\RiftboundEffectCompiler} `#le-siege-redit`) :
l'objet n'est décrit par rien, le contrôleur est `friendly`, le rôle est `controller`, et
**l'ÉVÉNEMENT rend l'objet au siège du fait**. La dernière est une liste **FERMÉE et mesurée** —
`card_played` (419.4.a) et `draw` (413.1) : une unité AMIE peut mourir de l'action d'un adversaire
(`#le-sujet-est-un-objet`), donc `permanent_killed` n'y est pas et n'y sera jamais. Cinq refus
nommés, **zéro occupant chacun**.

**⚠️ `Astral Heron` N'ENTRE PAS POUR AUTANT**, et son refus DESCEND d'un cran : son texte n'écrit
aucune fenêtre (« *your next card costs [2][A][A] less* », sans « *this turn* »), donc sa passive
retardée bute sur `delayed:scope:none` (`#une-capacite-retardee`) — le premier occupant de ce refus.
Somme close des huit, les deux paires CPU et le schéma que le ⚖️ n°1 demande :
[task-137](../docs/tasks/task-137-a-player-et-your-second-card.md#mesures).

**La 383.1.b est tenue par l'ORDRE et par aucune question** : le registre est rempli fait par fait,
donc de deux morts simultanées la première ne trouve rien avant elle et part, la seconde en trouve
une et ne part pas. Le contrôleur ne désigne donc pas l'instance que la règle lui accorde — un aveu
nommé, parce qu'aucune carte du corpus ne fait dépendre son EFFET de l'instance retenue.

**Ce qui reste refusé, et ce que chacun attend** : un rang sur un sujet **filtré**
(`ordinal:filtered_subject`, zéro occupant — le registre porte des faits et non les objets tels
qu'ils étaient, donc il faudrait la charge utile de la famille F), une portée de **partie**
(`scope: this_game`, 2 cartes — un registre de partie, pas de tour), une **phase**
(`phase: beginning`, 1 carte — c'est une circonstance de la famille C, qui ne connaît que le
Showdown et le Combat). Les deux autres lecteurs possibles du même registre sont **nommés et non
écrits**, faute d'occupant : `cost_modifier.appliesToOrdinal` (`CostModifierShape`
`#ordinal-sans-occupant`) et `static.condition: ordinal_occurrence` (`PassiveAbility`
`#ordinal-nest-pas-le-frein`), dont les trois cartes butent toutes plus haut. Récit, somme close des
seize et mesures : [task-75](../docs/tasks/task-75-les-compteurs-par-tour.md#couverture-75).

<a id="la-charge-utile-dun-fait"></a>
### Un fait porte une CHARGE UTILE (`EmittedEvent.facts`, schéma 1.42)

**Six clefs, un vocabulaire FERMÉ, et une clef ABSENTE dit « non mesuré »** (task-98,
[ADR 0059](../docs/adr/0059-schema-1-42-la-charge-utile-dun-fait.md)) — jamais `0` ni `false`, la
stance du `paidWith` de la 357.2. La différence est observable : un Conquer **sans Combat** (469.1)
n'assigne aucun dégât, donc « *if you assigned 3 or more* » ne part pas ; un Combat dont
l'assignation a été exacte porte `excess_damage: 0`, un fait mesuré.

| Clef | Règle | Qui la pose |
|---|---|---|
| `cause_kind` | 355.9.a.2 | l'item qui RÉSOUT (340.1), lu par `Kill::byInstruction` et par la finalisation (355.8) |
| `energy_spent` | 356.7 / 444.1 | l'étape 4, notée sur l'item et relue au cri d'un **sort** |
| `excess_damage` | 465.2.c.4 | le Damage Step, noté sur le Showdown |
| `after_attack`, `open_battlefield`, `mighty_participants` | 464.2.c, 170.11.c, 708 | le site du `conquered`, dernier instant où les trois sont vraies |

**L'IDENTITÉ du fait voyage À CÔTÉ de ses NOMBRES, et dans un autre champ** (schéma 1.52,
`#un-fait-de-nimporte-quel-siege`) : ce vocabulaire-ci est **fermé** et sa relecture LÈVE sur une
clef inconnue, ce qui est juste pour des mesures et faux pour un siège ou un identifiant d'instance.
« Qui » et « quoi » ne sont pas des faits mesurés du même genre que les six ci-dessus — ce sont les
deux coordonnées du fait lui-même.

**Elle VOYAGE, et c'est ce que le cadrage demandait de mesurer d'abord** : `PendingTrigger` ne
portait que l'identifiant du fait, `ChainItem` n'en portait rien, et le `event_param` de la task-80
se lit chez le détecteur sans quitter l'instant de la détection. Une condition d'EFFET se lisant à
la **RÉSOLUTION** (359.3.e), les `facts` descendent jusqu'à elle par l'item.

**Une mort par dégâts LÉTAUX n'a PAS de cause** (323.5) : le sort a infligé des dégâts, il n'a pas
tué — donc « *when you kill a unit with a spell* » ne part pas, et c'est la lettre.

**LA SOURCE D'UN DÉGÂT NE DÉPLACE PAS CETTE CLEF** (417, ⚖️ n°2 de la task-121) : depuis que le
moteur sait qu'une UNITÉ frappe à la place de la carte (`#la-might-de-celui-qui-frappe`), il faut
lire les deux ensemble — ce que le frappeur décide est le **montant**, jamais la cause de la mort
qui en découle. Les 34 unités qu'un duel a tuées sur 30 parties mesurées portent donc une
`cause_kind` **ABSENTE**, et un test le tient. **`EmittedEvent::$source` porterait cette unité le
jour où un dégât se crierait** — aucun émetteur n'est écrit, et c'est une MESURE plutôt qu'un
oubli : **aucune des 1 180 cartes n'écoute un événement de dégâts**, donc un `GameEvent` posé ici
n'aurait aucun écouteur et `UnemittedEventTest` tient sa table fermée **sur les artefacts**.

**Le cri d'un PERMANENT ne porte aucune Energy** : la 419.4.a le fait partir à la **pose**, avant
que l'étape 4 n'ait payé. Aucune carte ne la demande — les dix nœuds `resource_spent` écrivent tous
« *when you play a **spell*** ».

<a id="une-branche-ne-suspend-pas"></a>
**UN PAS DE BRANCHE QUI CHOISIRAIT UNE CASE EST REFUSÉ** (439.2.b.1 / 449.1), et le trou a été
trouvé par une **mesure** : `execute()` s'arrête devant un pas qui suspend, `branch()` ne s'arrête
devant rien, et l'exécuteur LÈVE. `Trapping Grounds` est devenue exécutable avec la charge utile et
a fait planter trente parties `Vi / Fiora` au premier Conquer. Le refus rejoint les deux que
`branchSteps()` posait déjà pour la même raison de structure — une suspension porte **UN rang**
(schéma 1.15), pas un chemin. Somme close des 18 cartes, écarts au cadrage et remesures CPU :
[task-98](../docs/tasks/task-98-la-charge-utile-dun-fait.md#mesures).

<a id="direction-from"></a>
**`direction: from` N'A AUCUN PRODUCTEUR, et le manque est dans l'ÉVÉNEMENT** : `StandardMove` crie
`move_completed` avec le seul `instanceId` de l'unité, donc « *move TO a battlefield* » se lit après
coup sur le plateau (`Boardgame::locationOf()`) et « *move FROM a battlefield* » ne se lit nulle
part. Refusé nommément plutôt que rendu inerte. Ce qui le débloque est une **origine dans
`EmittedEvent`** — c'est-à-dire **une clef de plus du vocabulaire de la 1.42**, cadrée quand un
occupant la demandera.

**Une grammaire qui dit PLUS ne fait pas jouer le moteur davantage**, et c'est l'invariant que la
task-71 a payé : une restriction lue rend le sujet **lisible**, donc sans refus le compilateur
aurait accepté « *when you play your SECOND card in a turn* » et l'aurait fait partir à chaque
carte jouée. Le refus naît avec le champ. Récit, sept familles et somme close :
[task-71](../docs/tasks/task-71-le-sujet-des-declenchements.md#mesures).

<a id="419-4-a"></a>
**UN SORT CRIE `card_played` À SA RÉSOLUTION, ET UN PERMANENT À SA POSE** (419.4.a) — et les deux
sont le **même** moment lu deux fois : « *the act of playing the card has been completed by the
resolution of the card* », or la 337.2 fait résoudre un Unit ou un Gear dès sa finalisation. Le cri
est donc conditionné à `ChainItemKind::resolvesOnFinalize()` et jamais à un second champ.

**Ce que ça rend vrai sans une ligne** : la 419.4.a.1 (« *If a game effect prevents the resolution
of the card—for example, because the card was countered—abilities that trigger on playing cards
will not trigger* ») et la 425.1.b. L'alternative — garder le cri à la pose et **marquer** l'item
contré — aurait posé une seconde vérité sur « joué », et la 419.4.b décrit précisément l'autre
lecture, celle des non-déclenchées, par **Finalized** et non par le cri.

**Le déplacement a été mesuré SEUL** : `Lux Proving Grounds / Garen Proving Grounds`, 30 parties,
graines 1..30 — 24-6 et 12 645 pas, **identiques graine par graine**
([task-72](../docs/tasks/task-72-counter-reveal-gain-point.md#cpu-72)).

**`reference.role: self` n'est accepté qu'accolé à `subject.object: self`** — la seule combinaison
où « c'est arrivé à moi » et « c'est arrivé à mon contrôleur » disent la même chose, donc la seule
que le détecteur puisse comparer sans une seconde façon de comparer.

**L'ORDRE à l'intérieur d'un même siège est OFFERT et non imposé** (383.3.d) : `collect()` rend ce
qui est parti dans l'ordre de la 383.3.d.1, `place()` pose ce qui n'a rien à choisir et **s'arrête**
devant un lot de plusieurs, `resume()` réordonne et place en entier. Ce qu'il a fallu n'était pas un
**tri** mais un **instant** — un moment où une capacité est **partie** sans être **sur la Chain** —,
et `Boardgame::$pendingTriggers` (schéma 1.24) le porte parce que rien ne le redérive.

- [ ] **Les zones qui écoutent** : la Base, la Legend Zone et les battlefields. La Champion Zone et
      le Trash restent dehors, et **la moitié du motif est tombée** : la zone d'origine existe
      (`#la-troisieme-origine`), donc ce qui reste est le SUJET du déclenchement. `Immortal Phoenix`
      (ogn-037-298), l'exemple que la 383.2.c.1 cite elle-même, est refusée sous
      `trigger_subject_unknown: unrecorded/any` — un trou de grammaire, pas un trou de zone. **Ouvrir
      le Trash aux écoutes aujourd'hui ne ferait écouter personne**, et c'est mesuré : elle est
      l'unique candidate du corpus ([task-65](../docs/tasks/task-65-flow-et-le-trash-comme-origine.md)
      `#zero-occupant`).

      **Le *look-back* de la task-05 n'est PAS une entorse à ça**, et la confusion serait facile à
      faire : `GameEvent::looksBack()` rattrape l'objet qu'un événement **nomme** quand il vient de
      quitter sa zone d'écoute (808.1.d.3, une carte morte déjà au Trash) — il ne fait pas du Trash
      une zone qui écoute. La différence est celle entre « sa capacité était active sur le Board à
      l'instant du fait » et « sa capacité est active depuis le Trash », qui est l'autre chantier.
      La porte est étroite exprès : l'ouvrir à tous les événements ferait écouter un **sort** à son
      propre `card_played` depuis la Chain, où la 383.4.a ne le met pas.

### Structure du tour

Le moteur existe (`Game/Turn/`), et c'est bien une **fonction pure** d'un `Boardgame` — pas un
workflow, §12.12 dit pourquoi. Huit positions par tour, dérivées de `Phase::cases()` et
`Phase::steps()` plutôt que recopiées, dont sept portent une tâche imposée et une (la Main Phase)
attend un joueur.

**AUCUNE tâche du tour n'est vide** : `TurnTaskId::hasProducer()` répond `true` partout, la
315.2.a.1 criant l'ouverture de la Beginning Phase et la 317.1.a celle de l'Ending Step. Le `match`
reste écrit quand même — une tâche ajoutée demain sans producteur doit pouvoir le **dire**.

**La 316.4 est criée DANS la tâche `MainRunePool` et n'a pas de tâche à elle** : la 316.2 rend les
deux Tasks Outstanding dans l'ordre, mais aucune fenêtre ne s'ouvre entre « le pool se vide » et
« les effets ont lieu », donc c'est UN pas — le critère de l'[ADR 0008](../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md),
celui qui fait des deux runes de `ChannelRunes` un pas unique. Le compte de snapshots par partie ne
bouge donc pas d'un cran, ce qu'une remesure CPU vs CPU vérifie plutôt que de le promettre
([task-60](../docs/tasks/task-60-emetteurs-de-phase.md#mesures)).

**« *Aucune capacité du corpus n'écoute la fin d'un tour* » était FAUX** : dix cartes disent « *at
the end of your turn* », et la grammaire les rangeait sous le Cleanup de la 318 — que la 319 rend
Outstanding après chaque Move, résolution et transition. Elles nomment l'Ending Step (317.1.a), et
c'est `ending_step_started` qu'elles écoutent.

- [ ] **317.2.f** — reboucler sur FEPR, le quart restant de l'Expiration Step. Elle suppose qu'un
      Chain Item puisse être posé **pendant** cette étape, ce qu'aucune carte exécutable ne fait :
      les écoutantes du corpus écoutent `card_played`, `held` et `permanent_killed`. Ce qui la
      débloque est le premier déclenchement réellement posé là. **Ce n'est PAS le point fixe de la
      322**, qui répète le **Cleanup** et qui est écrit.

**Ce que le résolveur de couches ne fait PAS** est nommé où le code est : la dépendance (478-479)
et la couche Trait (477.1) n'ont **aucun producteur** et aucune branche (`LayersResolver`
`#snapshotting`). Ses **sept** sources écrites, et ce que chacune a coûté, sont dans les dossiers
des tasks 23, 28, 30, 41, 43 et 64.

<a id="le-snapshotting"></a>
**LE *SNAPSHOTTING* (477.3.b) EST ÉCRIT DEPUIS LA TASK-92, et il ne monte AUCUN schéma** : ce que la
règle demande de « *remember* » est un **montant**, et `ActiveEffect::$amount` le porte déjà. Un
« *-4 [M] this turn, to a minimum of 1* » est compilé en deux nombres qui ne se rencontrent jamais
avant l'exécution — le X sur `EffectStep::$amount`, la borne sur `ModifierInstruction::$minimum` —,
et `EffectExecutor::modify()` `#snapshot` pose `min(X, Might − minimum)` en lisant la Might
**courante** de la cible par `UnitMight`, au seul instant que la règle nomme (« *at the time of its
application* »). Une unité renforcée ensuite monte donc de son bonus au lieu de retomber : c'est
exactement ce que le snapshot garantit, et ce qu'une re-limitation à chaque lecture aurait perdu.

**Trois conséquences, chacune tranchée** : une cible déjà au plancher reçoit un effet à **`0`** et
non rien — le fait a eu lieu, et la 477.3.c écrit « *by 0 instead* » pour le cas voisin ; un `each`
snapshotte **une fois par unité**, chacune lue à sa propre Might, sans une ligne écrite pour lui ; et
une **passive** limitée reste refusée (`static:amount:range`), la 477.3.b disant « *not a passive
ability* » — c'est la couche où le montant se **relit** (363), zéro occupant au corpus.

**LE DOUBLE (432) EN EST LE SECOND OCCUPANT** (task-119) : la 432.1.a fait « *modulate that
attribute by that specific amount* », donc un `+X [M]` dont le X est la Might COURANTE de l'objet
modifié, lu au **même** instant et par le même résolveur — d'où 3 → 6, puis 6 → 12 si la capacité
est réactivée, et jamais un `ActiveEffect` « ×2 » relu.

**Ce qui reste refusé porte son nom**, zéro occupant chacun : un `maximum` (477.3.e.1.b, une hausse
plafonnée), une limitation sur autre chose qu'une baisse, une borne **dérivée** du plateau. Somme
close des 10 cartes et remesures CPU :
[task-92](../docs/tasks/task-92-le-snapshotting-de-la-477-3-b.md#mesures).

**Il répond à TROIS questions et non à une**, et la troisième est arrivée par la task-91 : « combien
de Might » (`of()`, 477.3), « cet objet a-t-il Tank » (`hasTank()`, 815.3) et « quelle est sa Deflect
Value » (`deflectValueOf()`, 809.2). Les trois lisent la **même** liste — l'imprimé, les effets à
durée de la couche Ability, et les sept sources continues —, donc une source de plus les sert toutes
les trois sans qu'aucune boucle soit dupliquée. Aucune des deux dernières ne relance le point fixe de
la 476 : un mot-clef redondant n'entre dans aucune somme, et Deflect n'entre dans aucune Might.

**La SEPTIÈME est la SECONDE Dependent Ability** — `[Level N]` (824), la Might et le mot-clef qu'un
seuil d'**XP** rend actifs. Elle suit le régime d'Empowered (828) mot pour mot : **relue** à chaque
calcul et jamais posée en `ActiveEffect`, donc l'XP peut baisser (730.2) sans qu'aucun chemin n'ait
à retirer quoi que ce soit, et la 824.1.c.1 (changement de contrôleur) est vraie sans une ligne — le
siège interrogé est `controllerIndex()` lu **maintenant**. Elle ne relance **pas** le point fixe de
la 476 : sa condition est une ressource du **joueur**, jamais une Might que les couches calculent.

**`KeywordsResolver` la lit AUSSI, et ce n'était pas facultatif** : `Gustwalker` écrit « *[Level 3]
I have +1 [M] et [Ganking]* », et `LayersResolver::abilityLayer()` ne boucle que sur
`MightKeyword::cases()`. Sans cette quatrième origine, la carte aurait été offerte en promettant une
permission de Move que rien n'accordait.

**`BoardPredicate` lit désormais une ressource du JOUEUR** (`PlayerXpAtLeast`, `PlayerXpBelow`,
composés par `AllOf`) : le `seatIndex` qu'il recevait déjà EST le contrôleur (740.1.a), donc le
« *you* » de la 824.1.b arrive sans changer une signature. Aucun accord de niveau ne s'applique dans
une partie CPU du corpus, et c'est **mesuré** : aucun deck ne porte l'une des trois cartes qui
compilent (`docs/tasks/task-64-level-et-xp-depense.md#lxp-en-partie`).

<a id="la-402-3-avait-un-trou"></a>
### La 402.3 est lue à l'OFFRE, et doublée à l'exécution

```
402.3. If legal options are not available for an Activated Ability, it is not legal to
       activate it.
```

`RiftboundTargetChoice::satisfiableAbility()` est le pendant exact de `satisfiable()` (355.8) — le
**même** service, donc l'offre et l'énumération des candidates ne peuvent pas diverger
(`#jamais-deux-listes`) —, et `RiftboundActivations` `#ciblable` la consulte après le coût et le
moment. Ce qui la distingue de la 355.8 est la **source** : une carte en main n'a ni instance ni
Location (108.7), donc son « *here* » n'a aucun référent ; une capacité n'a pas bougé (377.3.a.1),
donc son `instanceId` est passé à `legalFor()` et la 359.3.f.1 est lisible.

**Le refus est DOUBLÉ à l'exécution** (`assertSatisfiableAbility()`), la stance
d'`assertSatisfiable` mot pour mot — « une liste peut être contournée, une règle non » — et posé
**avant** que l'item ne soit placé, parce que la 358.5 dit « défaire » et que ce moteur préfère ne
pas faire. Il cite la **402.3** et rend le code fermé `no_legal_target`.

**Ce qu'il ne referme PAS** : une activation dont la cible disparaît *entre* l'offre et l'exécution
retomberait sur le refus doublé plutôt que sur un gel — mais aucun pas ne s'insère entre les deux
aujourd'hui, donc ce cas n'a aucun occupant et aucune ligne n'est écrite pour lui.

<a id="le-play-en-resolution"></a>
### JOUER une carte pendant une résolution (419.3) — les permanents, et eux seuls

```
419.3.   Game effects may result in cards being played as part of their resolution.
419.3.a. This treats Play as a Limited Action.
419.3.b. Treat all steps of Play as normal, except as noted by the game effect creating this
         Limited Play Effect.
419.3.c. If there are no eligible cards to Play when instructed to Play in this manner, then
         nothing happens and resolution continues.
```

**Un PERMANENT résout dès sa finalisation (337.2), donc le `play` niché est UN pas synchrone** :
`begin()` pose l'item au-dessus de celui qui résout (`#au-dessus`), `complete()` paie et finalise,
`enterTheBoard()` pose la carte, et la résolution extérieure repart au rang suivant. Un **SORT**
reste refusé sous `play:spell` : il « *lingers* » (359.3) et rend la parole à l'autre siège **au
milieu d'un pas**.

**Ce n'est PLUS la pile qui manque** (task-124) : elle est écrite (schéma 1.49) et porte la frame
parquée qu'il faudrait. Ce qui reste est **l'étape 2 d'un sort ARBITRAIRE** (355.3, 355.5) — que
`RiftboundTargetChoice` et `RiftboundModeChoice` répondent, dans `Service/GameSetup/`, hors de portée
d'une classe de `Game/` — et **les termes de la 419.3.b sur le `ChainItem`** : un item resté Pending
le temps d'un choix est reprisé par `RiftboundPlayableCards::pending()` **depuis la carte**, donc un
« *ignoring its Energy cost* » serait repayé au tarif imprimé. **Et aucune carte n'est derrière ce
refus**, mesuré : les trois nœuds `play` du corpus qui visent un sort butent ailleurs dès qu'il est
levé ([task-124](../docs/tasks/task-124-la-pile-de-continuations.md#tranche-2)).

**QUELLE carte est une CIBLE, choisie à la POSE** (355.9.a — « *"Recycle a unit from your trash"
targets a unit card in your trash* » —, 355.12). `TargetRequirement` gagne deux champs et le premier
est structurel : `zone` est le **second** qui change la zone balayée après `onChain`, `costBound` le
plafond de coût **imprimé** qu'une clause pose (« *no more than [3] and no more than [1 Power]* »),
lu pour cette seule famille — un objet du Board n'a plus de coût à plafonner, il est payé.

**Les deux zones n'ont pas le même statut d'information, et la projection le suit** : le Trash est
public (108.2.d) et ses candidates voyagent comme celles du Board ; une main ne l'est pas (108.7),
donc c'est la **première attente `target` dont le `detail` se taise devant un siège** — la forme de
la 422.1.a mot pour mot (`.agent/routing.md`).

**La LOCATION est l'arrêt de la 449.1 avec un SECOND énumérateur** (⚖️ n°2, option A) :
`SuspensionStage::Location` était déjà écrit (schéma 1.34), donc **aucun schéma ne monte** et le
navigateur, la politique CPU (`first_location`) et le journal reçoivent la question sans une ligne
de plus. Ce que le second énumérateur lit n'est pas la 446.1 mais la **355.2.a** — un Move part
d'une Location et peut viser un Battlefield qu'on ne contrôle pas, un Play n'a aucune origine sur le
Board et ne vise que la Base plus les Battlefields contrôlés. **Une seule case ne pose aucune
question**, et la 355.10.d.2 a ici son premier occupant : un Gear non-Unit entre à la Base (359.2.d).

**UN PAS PEUT POSER DEUX QUESTIONS, l'une après l'autre et jamais ensemble** : un « *you may play
…* » demande d'abord un oui/non (383.3.a.3), puis la case. Les deux vivent au même rang et sont
**séquentielles** — le plateau ne porte qu'une suspension à la fois, la seconde remplaçant la
première une fois celle-ci répondue —, ce qui est exactement ce que le refus `optional:…:suspends`
empêche pour une défausse : là, les deux seraient ouvertes en même temps.

**Le PRIX passe par le site unique du Total Cost, et la 356.1 y entre** : `ignoresCost` met la
composante de base à **zéro** (356.1.b) en TÊTE de la chaîne, `costReduction` est une remise de la
356.4.a bornée par la 356.6. Zéro n'est pas « moins beaucoup » — un coût ignoré puis taxé (356.3)
laisse le surcoût dû, là où une remise de la valeur imprimée rendrait zéro.

**Le reste dû se paie du Rune Pool** (444.1, ⚖️ n°3 option A), la forme de `rescost:accept:` mot pour
mot : le contrôleur a tapé ses runes avant (444.2.c), et ce moteur n'en tape aucune à sa place. **Un
pool qui ne couvre pas ne joue RIEN et la résolution continue** (358.2 + 419.3.c) — un silence et
jamais une exception, sans quoi le `POST /action` d'un siège échouerait sur un texte qu'il n'a pas
écrit.

**Ce que ça rend vrai sans une ligne** : `card_played` crié à la pose du permanent (419.4.a), les
déclenchements « *when you play* » qui partent, l'état d'entrée de la 85 et la fenêtre de la 86, le
Cleanup qui attend la fin de la résolution extérieure (321).

<a id="bannir-puis-rejouer"></a>
**LA TASK-94 EN AJOUTE QUATRE CARTES ET TROIS LECTURES**, sans un genre d'attente ni un énumérateur
de plus : « *Banish X, then play it, ignoring its cost* » (`Portal Rescue`, `Temporal Breach`,
`Thrill of the Hunt`, `Arcane Shift`).

| Ce qui s'ajoute | Règle | Ce que ça décide |
|---|---|---|
| l'**ORIGINE** | 427 / 419.1.a | le Bannissement, ouvert par le pas LIÉ et par lui seul (`#la-quatrieme-origine`) |
| **QUI** joue | 411.1 | « *its **owner** plays it* » — l'unité entre sous SON contrôle (359.2), et sur `Temporal Breach` ce peut être l'ADVERSAIRE du contrôleur de la résolution |
| la **DESTINATION** | 355.2 | `LimitedPlayDestination`, un vocabulaire fermé à quatre valeurs — deux dérivées (la Base, la case d'avant le Banish), deux questions |

**Les cases se lisent pour le siège qui JOUE**, et c'est ce que le point 2 rend obligatoire : la
355.2.a nomme « *the CONTROLLER's base or a Battlefield the controller controls* », donc les lire
pour le contrôleur de la résolution offrirait la Base d'en face.

**La case d'avant le Banish est un souvenir TRANSITOIRE**, ni sérialisé ni relu
(`CardInstance` `#la-case-davant`) : son unique lecteur vit dans la même résolution que son unique
écrivain — la destination est DÉRIVÉE, donc aucun arrêt ne s'ouvre entre les deux rangs et la 340.1
exécute « *in their entirety* ». Elle est **bornée par la 355.2.a** avant d'être offerte : une unité
bannie d'un Battlefield que son propriétaire ne contrôle pas ne rentre nulle part, ce que la 419.3.c
appelle « *nothing happens* ».

**« *any battlefield* » est servi comme « *a battlefield you control* », et c'est un écart NOMMÉ** :
la 355.2.a borne les Locations d'un Play au Board du contrôleur, donc le moteur offre **moins** que
la carte plutôt que davantage (la stance de l'ADR 0006).

**Ce qui reste refusé porte le nom de son chantier** : `play:spell` (3 cartes),
**`play:pool_selection` sans aucun occupant depuis la task-136** (`#choisir-dans-un-lot-regarde` :
une carte choisie parmi un lot que `reveal` vient de montrer a son énumérateur, et le refus reste
écrit pour un `fromAmong` hors de cet idiome), `play:binding:unrecorded` (2 — un `banish` niché sous un `optional`,
dont la liaison n'a aucun rang lisible), `play:to:battlefield:self` (« *play it here* », 1),
`play:from:unrecorded` (1) et `play:source:controller_of_binding` (1 — « *its controller may play
this spell again* », un joueur désigné que rien ne résout). Somme close des 22, refus carte par
carte et remesures CPU : [task-88](../docs/tasks/task-88-play-en-resolution.md#mesures) et
[task-94](../docs/tasks/task-94-banish-puis-rejouer.md#mesures).

### Ce que la Chain attend encore de ses producteurs

La Chain est une liste ordonnée de `ChainItem` (statut Pending/Finalized, 329) sur `Boardgame`,
unique par construction (330.1) ; Open/Closed s'en **dérive** (`TurnState`, 310) et n'est jamais
stocké ; Priority et Focus sont deux droits distincts dont les quatre lois de la 311 vivent dans les
mutateurs de `PriorityAndFocus` (313.2 à 313.5), et le cycle FEPR (337-340) tourne sur
`ChainProcess`. `projection.chain` la sert — items, statut, contrôleur, choix, la carte décrite et
la **source** d'une capacité ([ADR 0013](../docs/adr/0013-chain-items-source.md)) — publique, parce
que la 328 pose le carton face visible.

**L'ordre est lu et jamais recalculé** : `items` va du plus ancien au plus récent, la 340.1 résout
du plus récent, donc la pile s'affiche à l'envers et l'écran écrit « résout du haut » — §12.13
refuse la flèche seule, qui se lit aussi bien « A puis B » que « B nourrit A ».

- [x] **337.2** — un Unit ou un Gear résout dès sa finalisation, donc `ChainProcess::finalize()`
      n'accorde Priority à personne dans ce cas. La troisième moitié de la règle, la capacité qui
      `[Add]`, n'atteint **jamais** la Chain — la 429.2 la fait résoudre à côté (`AddAbilities`
      `#chain`).
- [x] **425 — le CONTRE** : un sort finalisé quitte la Chain et sa carte va au Trash (425.1.a.1),
      ou au **Bannissement** s'il avait été joué pour son `[Flow]` (829.1.b.1 — « *leave the Chain*
      » sans nommer la cause). **Un troisième cas existe depuis la task-94 et n'est pas un
      remplacement** : un sort qui s'est banni LUI-MÊME (427, « *Banish this* ») a déjà quitté la
      Chain, donc la sortie ne trouve aucune carte et rend `null` (`#le-banish`). Trois clauses sont **gratuites** et c'est ce qui rend la règle
      courte : la 425.1.b (« *not considered to have been played* ») est vraie parce que
      `card_played` ne part plus qu'à la résolution, la 425.1.c parce que rien ne rend jamais un
      coût, et l'oubli des cibles parce qu'elles vivent dans l'item qui part. Un item **Pending**
      n'est pas contrable (337.1 : il n'a pas fini d'être joué), et « *Counter an ability* » n'est
      **pas** écrit — les 11 nœuds du corpus disent tous `spell`, et une capacité contrée
      demanderait de nommer un **item** que rien n'identifie (377.3.a.1).
- [ ] **338.1.a** — il n'y a **pas** de méthode `execute()` sur `ChainProcess` : elle ne saurait
      faire que la moitié de sa règle, l'autre moitié étant le Process of Play lui-même. Le code de
      refus `not_a_reaction` (338.1.a.2) a son site — `PlayCard::begin()` refuse une seconde carte
      tant que l'état est Closed.
- [x] **340.1** — `EffectExecutor` exécute les effets de l'item qui résout, « *in their entirety* »,
      sans jamais rendre la main au moteur de pas : l'atomicité de §52/RFT-GAME-012 est garantie par
      la **structure de la boucle** plutôt que par une vérification.
- [x] **340.2.a / 346** — le Focus passe au joueur suivant si la résolution a lieu pendant un
      Showdown, **sauf** si la Chain s'est ouverte sur un déclenchement ou une capacité `[Add]`
      (346.1). Le « *chain opened as a result of* » se **DÉRIVE** sans champ de plus — la Chain est
      une pile, donc le dernier item retiré est le premier posé —, et ce qu'il faut lire est
      « déclenchée » et non « capacité » : `awaitsItsController()` (schéma 1.21) distingue
      exactement une **activée** (que son contrôleur a décidé de jouer) d'une **déclenchée**. La
      seconde moitié de la 346.1 est **VIDE et le restera** : un `[Add]` n'atteint jamais la Chain.
      `ChainProcess::returnToAnOpenState()` `#346`.
- [x] **419.3 — la résolution suspendable**, écrite pour les **PERMANENTS** (task-88) : voir
      `#le-play-en-resolution`. `Death from Below` (unl-186-219) reste dehors, et **au-dessus du
      `play`** — la carte est refusée sur son `conditional:comparison`, donc le « it **had** » et son
      *look-back* (359.3.e.13) ne sont même pas atteints (task-84 `#le-look-back-de-might`).
- [x] **318-324, le Cleanup** — les **quatorze** sous-étapes de la 323 dans l'ordre du règlement
      (dont les vides, nommées), le point fixe de la 322 avec un plafond qui **lève**, les Special
      Cleanups de la 324, et les deux exclusions mutuelles encodées dans la **structure** : la 320
      parce que `Cleanup` ne connaît pas `ChainProcess` et n'atteint la Chain que par un
      **événement**, la 321 parce que `EffectExecutor` ne connaît pas `Cleanup` (un test le vérifie
      sur le fichier lui-même).

### Ce que le Cleanup constate, et ce qu'il ne décide jamais

Neuf des quatorze sous-étapes de la 323 ont été **écrites et vides** ; ce qui reste vide aujourd'hui
l'est pour une raison nommée.

| 323 | État | Pourquoi |
|---|---|---|
| 323.2 | écrite | **seul écrivain** des désignations d'unités, ce que la 464.2.c.3.a impose |
| 323.6 | écrite | perdre le contrôle d'un battlefield qu'aucune Unit n'occupe (190.4.c) |
| 323.7 | écrite | le rappel, y compris le **gear orphelin** de la 149.3 (un attaché dont le porteur est mort à un Battlefield) |
| 323.8 / 323.9 / 323.10 | **dérivées** | `Battlefield::showdownIsStaged()` / `combatIsStaged()` — la 323.8.a donne la condition sous laquelle la marque survit, donc la marque n'est que le nom de cette condition |
| 323.11 | écrite | avec le rebond de la 323.11.a |
| 323.12 / 323.13 | **vides, et elles doivent le rester** | la condition entière est **dérivable du plateau**, donc `CombatProcess::outstanding()` la lit et le Cleanup n'appelle personne |
| 323.14 | écrite | un Showdown devient un Combat Showdown — inatteignable aujourd'hui, écrite quand même contre un Combat qui refuserait de commencer le jour où un effet déplacera une unité |

**370.1.c — et une mort qu'un Replacement remplace n'entre dans AUCUNE de ces quatorze
sous-étapes** : le Cleanup pose la question au point d'interception unique (`#un-replacement-de-mort`)
**avant** la 323.4, et ce qu'il retire de son inventaire est publié — `CleanupReport::$replaced`,
une liste à part parce que « cette unité avait des Lethal Damage et n'est pas morte » est un fait
qu'aucune autre ne dit et que la 322 doit compter comme un changement.

**Un Cleanup ne décide rien : il pose l'Outstanding Task et rend la main.** C'est aussi ce qui évite
un cycle — `CombatProcess` a besoin du `Cleanup` (466.1 invoque un Combat Special Cleanup) ; un
`Cleanup` qui l'aurait appelé en retour aurait fait se tenir les deux.

**Le choix de la 323.12/323.13 n'a pas de producteur, et pour une raison de plateau** : plusieurs
Battlefields Staged simultanément demanderaient deux Moves dans le même tour, or un siège n'en fait
qu'un (144.3, le Move simultané, est écarté). Un seul candidat ne laisse aucune alternative.

<a id="pas-la-might"></a>
**UN AVEU EST SÛR LÀ OÙ IL EST LU, ET PAS EN SOI** — la leçon la plus transférable de cette
routine. `UnitMight::of()` rend `null` pour « ce n'est pas une Unit », ce qui est exact du **corpus**
et faux d'un plateau monté sur des identifiants déclarés : la 323.5 en tire une **inaction** (« ne la
tue pas »), donc un défaut d'information y est inoffensif, là où la 323.7 en aurait tiré une
**action**. Un aveu ne se recycle pas d'un appelant à l'autre sans relire ce qu'il fait faire.

**Une exception de fin de partie est écrite et vaut d'être connue** : la 431.3.c.1 fait gagner
*immédiatement* sur un Burn Out, sans attendre un Cleanup, là où la 472 se constate au Cleanup
suivant (321). [ADR 0007](../docs/adr/0007-la-472-n-est-pas-la-seule-fin-de-partie.md).

**Un écart assumé, écrit plutôt que subi** : la 431.3.c exempte les points gagnés **après le
premier** Burn Out d'une séquence, et `BurnOut` demande à **chaque** fois. La différence est un
moment, jamais une issue — un premier Burn Out qui franchirait le seuil serait constaté par le
Cleanup suivant — et la resserrer demanderait un compteur que rien d'autre ne lirait.

### Ce qu'une relecture externe du tour a ajouté

Une guideline « tour et contrôleur » rédigée hors du dépôt a été relue contre le moteur le
2026-08-11. L'essentiel confirme ce qui était déjà écrit ou le redit sous d'autres noms, dont un
vocabulaire d'événements que §12.12 interdit. **Quatre points sont du gain net**, et chacun a son
ADR :

- [ADR 0008](../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md) — le critère de découpe d'une
  tâche : un pas se termine là où une **fenêtre d'opportunité** s'ouvre ;
- [ADR 0009](../docs/adr/0009-un-code-de-refus-en-vocabulaire-ferme.md) — `RefusalCode`, un code
  fermé à côté du numéro de règle ; le `rule` dit **qui** a refusé, le code dit **ce qui** n'allait
  pas ;
- [ADR 0010](../docs/adr/0010-le-test-de-scenario-rejouable.md) — le test de scénario rejouable, le
  seul qui attrape une position de tour sautée ;
- [ADR 0011](../docs/adr/0011-la-retention-des-snapshots.md) — ne rien élaguer.

**Une correction de règle à ne pas reperdre**, parce que la relecture s'est trompée dessus et que
la question reviendra : en Duel, le seul ajustement de premier tour est la rune supplémentaire du
joueur qui joue **second** (485.7). Le premier joueur **pioche** normalement — c'est 487.7, 488.7
et 489.7, les autres Modes, qui suppriment cette pioche. Généraliser l'exception au 1v1 fausserait
toutes les parties sans jamais rien faire planter, et `GameMode::extraRuneOnTheDraw()` existe
précisément pour que l'ajustement reste une propriété du Mode.

### Le masquage s'arrête à `projection`, et `state` est servi à côté

`GET /api/sessions/{id}/state` rend **deux** choses : `projection`, masquée par siège, et `state`,
qui est le snapshot brut. Or un snapshot est complet par contrat (`.agent/database.md`) — il porte
la main de l'adversaire et **l'ordre des deux decks**. Un compte connecté **sans siège** lit donc la
partie entière, et le masque de `RiftboundSessionProjection` n'y change rien.

Ce n'est pas un oubli d'implémentation : la route sert le snapshot brut **exprès**, parce que
`?sequence=N` et le replay en ont besoin. [ADR 0012](../docs/adr/0012-state-reste-servi-tel-quel.md)
— et la parade nommée, si un second joueur réel arrive, est de réserver la lecture de `state` à
`ROLE_ADMIN` : une garde de sécurité, pas une restructuration de route.

**La discipline d'écriture, elle, reste entière** : ne pas construire d'écran qui lise `state` pour
ce que `projection` sait dire — c'est ce qui garde la parade à trois lignes le jour où on la pose.
Elle est **tenue** : `public/js/` ne lit plus `state` du tout, et le grep n'y rend que des lectures
de `projection.state` — les deux axes de la 310, qui portent le même mot et ne sont pas le snapshot.

**Ce que ça ne remet pas en cause** : l'IA, elle, ne triche pas. Une politique lit une
`MulliganView`, pas le plateau, et ce masquage-là est structurel (`MulliganView`).
