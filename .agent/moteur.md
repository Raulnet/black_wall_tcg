# État du moteur de partie

Ce fichier est la section « Mis de côté — nommé, pas oublié » de `.agent/roadmap.md`,
déménagée le 2026-08-20 (décision Raulnet) — un déménagement mot pour mot, sans réécriture.
Sa doctrine reste énoncée là-bas : écarter est permis, écarter en silence ne l'est pas, et
chaque ligne porte **ce qui la débloquerait**.

**IL A ÉTÉ DÉCOUPÉ LE 2026-09-02 (décision Raulnet du 2026-09-01), et c'est le même déménagement
mot pour mot** : ses remesures datées — les relevés CPU contre CPU (`#duree-cpu-NN`) et les
mouvements de couverture (`#…-remesure`), **73 blocs et 172 ancres** — vivent désormais dans
`.agent/mesures.md`. Le motif est un coût **mesuré** : ce fichier est auto-chargé à chaque session
par `CLAUDE.md` et pesait **470 Ko** (~110 000 tokens), dont **66 % de ses lignes** étaient des
mesures datées qu'une session ne relit presque jamais. `.agent/mesures.md` n'est donc **PAS**
`@`-importé et se consulte à la demande, par `grep` sur son ancre ; **aucune ancre n'a bougé d'un
caractère**, et quatre lignes de renvoi disent d'où chaque bloc est parti. La doctrine — le contrat
d'état, le grain d'un refus, les déclenchements, la structure du tour, le Cleanup, le masquage —
reste ici, entière.

### Cycle de vie de partie (`SessionStatus` + workflow, `docs/getdesign.md` §12.12)

| Écarté | Pourquoi | Ce qui le débloque |
|---|---|---|
| Place `draft` | Rien ne crée de session avant son montage : `RiftboundStartGameSession` écrit la session **et** le snapshot 0 dans le même geste, et `POST /api/sessions` la crée complète. | Un écran de création en plusieurs étapes qui persiste avant que les sièges soient arrêtés. |
| Place `abandoned` | Aucune route, aucun bouton n'abandonne une partie. Une place que rien n'atteint est un état inatteignable de plus dans le `match` de chaque appelant. | Un `POST /api/sessions/{id}/abandon`, ou une purge des parties humaines jamais reprises. |

> **`winnerIndex` et `conclude` ne sont plus écartés.** Le moteur de tour les a débloqués, et par
> un chemin qu'on n'attendait pas : sans combat, aucun battlefield ne change de mains, donc la 469.2
> (Hold) n'accordait jamais rien et les points avaient **une seule source**, la 431.2.c —
> l'adversaire gagne un point à chaque Burn Out. Un deck s'épuisait vers le tour 35, les burn out
> s'enchaînaient, et la 472 était atteinte pour de bon.
>
> **Ce paragraphe décrit un moteur qui n'existe plus, et il est gardé pour ça.** Le Combat (task-06)
> puis la politique de Main Phase (task-07) ont inversé la mesure : sur 30 parties CPU vs CPU,
> **0 % finissent par Burn Out** et 100 % par les points — un Conquer suivi de six ou sept Hold. La
> mesure à jour est plus bas, sous « Structure du tour ». Ce qui n'a pas bougé est la conclusion :
> c'est une fin de partie réelle, pas une fin plausible.

> Le renommage `in_progress` → `playing` que la maquette propose est **refusé**, pas écarté : il
> casserait les lignes existantes et l'index `(game_id, status)` pour un synonyme.

> **La machine a QUATRE transitions et non deux depuis le 2026-08-15**, et l'ajout n'a pas ouvert de
> place : `rewind_to_setup` et `rewind_to_play` ramènent une partie sur le statut qu'un **état
> repris** implique (`POST /api/sessions/{id}/rollback`). Elles ne vont que vers l'arrière —
> `begin_play` et `conclude` gardent le monopole des règles 118 et 472, sans quoi il existerait une
> seconde façon de gagner — et elles sont gardées par les **mêmes** questions que ces deux-là, lues à
> l'envers : « ce qui bloque la 118 » *est* la définition d'un état de montage. Le retour arrière
> n'ajoute donc **aucune** méthode à `GameSessionLifecycleInterface`, et un second jeu l'aura sans
> écrire une ligne — ce qui est le premier geste de partie dont on puisse le dire.

### Contrat d'état pour le front (`awaiting.kind`, §12.12)

Le vocabulaire est **fermé et complet côté design** — c'est ce qui empêche d'inventer un dixième
`kind` en passant. Côté moteur, quatre valeurs ont un producteur :

<a id="plus-de-legalactions"></a>
> **⚠️ `legalActions` N'EST PLUS SERVI depuis le 2026-08-20** (⚖️ Raulnet, sous-tranche 5.5 de la
> task-19), et chaque fois que ce fichier écrit « X est dans `legalActions` », il faut lire « X est
> dans l'**offre du moteur** ». La clef est **absente** de la réponse de `GET /state` — ni `null`,
> ni `[]` — et le front **compose** l'identifiant du geste qu'il envoie ; `POST /action` en vérifie
> l'appartenance à cette même offre, donc rien ne devient « accepté parce que bien formé »
> (`.agent/routing.md`).
>
> **L'offre, elle, est intacte** : elle nourrit `unplayable` par carte, la validation ci-dessus et
> les `alternatives` du journal, et c'est toujours la liste unique que `RiftboundSeatOffer`
> construit — donc une politique CPU et un joueur décident encore *de la même liste*
> (`MainPhaseView` `#masquage`).
>
> **Un seul genre d'attente y a perdu sa porte humaine**, et c'est nommé : `target` (355.8), dont
> les `target:{rang}:{instance}` ne vivaient QUE là — un rang n'est pas composable sans connaître
> l'instruction pendante. La tranche 7 les servira par `awaiting.detail`, la forme que le
> `{energy, power}` de la 444 a installée. Le chemin CPU est indemne.
>
> **C'EST FAIT — tranche 7a, 2026-08-22.** `awaiting.detail` porte `{stepIndex, source, candidates}`
> sous `kind: target` (⚖️ n°1 de la tranche 7, forme pleine), et le front compose
> `target:{stepIndex}:{instance}` depuis le rang qu'on lui sert. Ce n'est **pas** un retour de la
> liste globale : aucune candidate ne porte d'identifiant d'action, l'offre reste vérifiée par
> `POST /action`, et le `detail` est une **projection** de la même énumération
> (`RiftboundTargetActions` `#candidates`). L'écart de deux jours a existé et il est daté ici plutôt
> qu'effacé.

- [x] `mulligan` (117) et `none` — la tranche verticale de la règle 117
- [x] `discretionary` (410.1) — la Main Phase attend le joueur actif, et sa liste **s'est allongée
      par le bas** comme annoncé : la 305 (ne rien faire, finir la phase), plus les deux capacités
      de la 164.2 que porte toute rune de base — l'épuiser pour 1 Energy (164.2.a), la recycler au
      fond du Rune Deck pour 1 Power de son domaine (164.2.b, 416.1.b) — et depuis la task-03
      **jouer une carte** (353) : le coût (444) et la Chain (325) sont écrits, et une unité sans
      capacité va jusqu'au bout sans exécuteur d'effets, sa résolution étant « elle entre sur le
      Board » (359.2.c).

      **Pourquoi les runes ont pu passer les premières, et ce que ça ne prouve pas.** Une capacité
      `[Add]` se résout dès qu'elle est finalisée et **ne laisse passer ni Priority ni Focus**
      (429.2, 429.2.a, 400.2, 337.2) — le corpus le rappelle sur les cartes elles-mêmes
      (`Seal of Discord` : « Abilities that add resources can't be reacted to »). C'est donc la
      seule famille qu'un moteur sans chaîne joue **exactement** comme le règlement l'écrit, et
      pas un aperçu de ce que les autres coûteront. 429.2.b marque la frontière : un **sort** qui
      ajoute des ressources, lui, reste sur la chaîne.

      <a id="lannulation-suit-la-ressource"></a>
      **ET LES DEUX ANNULATIONS SUIVENT LA RESSOURCE DEPUIS LE 2026-08-26 — task-33.** L'offre
      listait `add:ready:` pour **toute** carte épuisée et `add:takeback:` pour **toute** rune
      flottante, alors qu'`AddAbilities` `#undo` les refuse dès que ce qu'elles ont produit a
      servi. L'offre et l'exécution n'étaient donc pas d'accord, ce que `#plus-de-legalactions`
      interdit d'un mot : « *`POST /action` vérifie l'appartenance à l'offre* » suppose que l'offre
      soit **vraie**. Un humain y récoltait un `422` ; le journal, lui, consignait comme
      « déclinée » une annulation que rien n'autorisait.

      Quatre choses, et chacune est une façon de se tromper :

      - **la garde est la MÊME fonction, jamais une seconde lecture du pool** — `AddAbility::
        stillInPool()` `#encore-la`, posée par `AddAbilities::takeBackResources()` avant de
        dépenser, par `RiftboundPaymentAction::poolHolds()` avant d'appeler, et par l'offre pour
        décider d'énumérer. **Elles étaient TROIS à lire le pool** avant cette tranche, dont deux
        qui devaient rendre le même verdict à l'octet près : `#jamais-deux-listes` appliqué à un
        prédicat plutôt qu'à une liste ;
      - **la marque est posée dans l'OFFRE et non dans `RiftboundBaseView`**, qui est l'autre
        endroit ayant le plateau sous la main. Son `of()` est **recopiée dans la projection**, donc
        la clef serait servie au navigateur — un second champ disant ce que `gestures` dit déjà
        (`RiftboundSeatGestures` `#pourquoi`). Le diagnostic de la task-31 désignait cet
        endroit-là, et il se trompait de lieu tout en ayant raison sur le fond ;
      - **une clef `undoable` absente LÈVE** (`RiftboundTurnActions` `#undoable-requis`) : un
        `?? true` réoffrirait le geste faux le jour d'un appelant distrait, un `?? false` ferait
        disparaître un geste légitime en silence, et les deux sont pires qu'un plantage. C'est la
        stance du `default` de `performEngineStep()` ;
      - **`assertLegal` n'a PAS bougé** : le refus reste pour qui contourne la liste, avec son code
        (`RefusalCode::AddedResourcesSpent`). Une offre plus juste ne remplace pas une garde
        d'exécution — elle lui évite d'être la seule à parler.

      <a id="429-1-nautorise-rien"></a>
      **⚠️ ET LE NUMÉRO QUE LE CADRAGE CITAIT EST FAUX, vérifié au règlement.** Le dossier de la
      task-33 écrivait « *La 429.1 (l'annulation d'un `[Add]`) ne l'autorise que tant que la
      ressource est là* ». La 429.1 dit **une phrase et une seule** — « *Adding is the action of
      putting resources into a player's Rune Pool* » — et n'autorise aucune annulation ; un
      `grep -niE "undo|undone|take back|reverse"` sur le règlement ne rend rien qui s'en approche.

      **C'est `AddAbilities` `#undo` qui avait raison depuis le premier jour** : « *no rule readies
      a rune on demand … the `rule` it cites is the ability being undone, never a rule that would
      authorise the undo* ». Le refus cite donc `429.1` comme la règle de la **capacité défaite**,
      exactement comme `add:ready:` porte `429.2` dans l'offre. La conséquence est écrite dans le
      prédicat lui-même : `stillInPool()` ne cite **aucun** numéro et ne doit jamais en citer un —
      c'est la borne qu'une annulation d'écran se donne, pas une règle du jeu.

      **Mesuré** : sur les 30 parties CPU vs CPU de référence, `alternatives` perd **3 172**
      entrées (`add:ready:` 10 489 → 7 497, `add:takeback:` 264 → 84) pour **3 894** décisions de
      Main Phase inchangées, et la partie est identique graine par graine (`#duree-cpu-33`).
- [x] `pay` (444) — **producteur écrit par la task-03.** Quand le Rune Pool ne couvre pas le Total
      Cost, la carte reste un **Pending Chain Item**, l'état est Closed (354.1) et son contrôleur
      doit le payer. C'est une Decision Request et **pas** une fenêtre : personne d'autre ne peut
      agir, et le siège attendu l'est par un DEVOIR (337.1) et non par Priority, que personne ne
      détient pendant une finalisation (312.1.b). Quand le pool couvre, le moteur paie **sans
      insérer de pas** — il n'y a rien à demander.

      **Le critère était « une seule façon de payer » jusqu'au 2026-08-18**, et c'en était un
      mauvais : une carte à 1 Energy devant une seule rune prête était jouée **en épuisant cette
      rune**, sans que le joueur l'ait cliquée. C'est un choix pré-fait par le serveur, exactement
      ce que le ⚖️ de 5.1 refuse — la sous-tranche 5.1.3 l'a aligné sur celui du tap, « le pool
      couvre » (`RiftboundPlayCardAction` `#pool-et-pas-le-nombre`). Ce que ça coûte est **un pas de
      plus pour un joueur qui pose sans avoir tapé**, et rien pour une machine, qui tape avant de
      poser depuis 5.1.1.

      > **Le chemin HUMAIN répond désormais par les runes, et pas seulement par un rang
      > (2026-08-17, sous-tranche 5.1.2 de la task-19).** La 444.2.c le dit mot pour mot — « *Players
      > may activate abilities that Add resources with the Reaction keyword at any time that they are
      > instructed to Pay resources* » — et les deux capacités de la 164.2 portent `[Reaction]`, donc
      > la règle les vise nommément (357.1.a le redit du côté de l'étape 4). Un joueur qui a posé
      > trop tôt **tape ses runes**, comme un siège CPU depuis 5.1.1 ; l'attente `pay` offre donc les
      > `add:*` du contrôleur de l'item — **et à lui seul**, la 312.1.b n'accordant Priority à
      > personne pendant une finalisation.
      >
      > **Le play s'achève dans le pas du tap** dès que le Rune Pool couvre le coût : le joueur a
      > déclaré en posant, payer est l'achèvement, et le refus de payer a sa propre porte (444.2.a
      > → 358). Le critère est « le pool couvre » et jamais « il ne reste qu'une
      > façon » — dépenser une rune que le joueur n'a pas cliquée serait le contraire de la séquence
      > décidée.
      >
      > **`pay:{n}` A DISPARU (2026-08-18, sous-tranche 5.1.3)**, et l'attente sert à la place **ce
      > qui reste à payer** : `awaiting.detail` porte `{energy, power}` — le Total Cost moins le
      > pool, borné à 0, les domaines à 0 absents — et **jamais** une façon de le payer. Un rang
      > était une combinaison de runes que le serveur composait pour que le navigateur en rejoue
      > une ; il n'y a donc plus qu'une porte, ce qui est ce que le contrôle des deux issues sur un
      > **sort** avait vérifié avant de disparaître avec l'une d'elles.
      >
      > **La forme du `detail` est fermée aujourd'hui et ouverte demain** : elle ne nomme ni rune ni
      > option, donc la 357.2 (« *any non-standard Cost … in any order* ») posera un `discard` ou un
      > `kill` de coût additionnel **à côté** de ces deux clefs, sans réécrire ce qui est servi. Un
      > test verrouille les deux clefs exactement, et `Brazen Buccaneer` (ogn-002-298) borne la
      > forme par un test **daté** : elle reste refusée sous `additional_cost`, et le refus dit ce
      > que sa jouabilité demandera — décider le coût additionnel (356.2) **avant** de servir le
      > reste-à-payer, la 356 étant l'étape 3 et la 357 l'étape 4.
      >
      > **ET L'ATTENTE A DÉSORMAIS DEUX SORTIES (2026-08-19, sous-tranche 5.1.5)** : payer, ou
      > **reprendre**. La 444.2 dit « *may* », donc y renoncer est un droit, et la 444.2.a en fait
      > une reprise de l'acte de jouer — « *will cause the act of playing the card … to be undone* »,
      > que la 358.5 achève : « *the actions taken in this process are undone* ». La Command
      > `unplay:{instance}` la porte, offerte au seul contrôleur de l'item Pending (337.1, 312.1.b),
      > avec sa règle propre — la 444.2.a autorise à renoncer, la 444.2.c à taper, et les confondre
      > ferait de renoncer une façon de payer.
      >
      > **La carte revient à `origin`** (la main ou la Champion Zone — c'est ce pour quoi 5.1.4 avait
      > écrit le champ), les `choices` partent avec l'item, et **ce qui a été posé au-dessus part
      > avec elle** : un déclenchement né de cette pose (419.1) ne peut pas rester, sans quoi
      > reposer et reprendre en boucle piocherait à l'infini. Aucun événement n'est émis — la carte
      > *a été* jouée puis l'acte défait, et c'est le journal qui le raconte. **Le GESTE qui
      > l'emprunte existe depuis la sous-tranche 5.3** (2026-08-19) : la carte Pending est rendue
      > dans l'hôte Chain, et deux clics droits — armer, puis confirmer — envoient la Command.
      >
      > **⚖️ tranché (Raulnet) — reviennent les runes dont le produit est ENCORE dans le pool**,
      > jamais « celles tapées depuis la pose » : rien n'est daté sur l'item, le schéma reste 1.14, et
      > la garde est la ressource (`AddAbilities` `#undo`). Ce que ça coûte est dit et accepté — une
      > rune tapée avant la pose pour rien revient aussi, une rune dont l'Energy a servi ne revient
      > pas. L'option B (dater les taps) reste **nommée** pour le jour où une mesure montrerait que A
      > trompe un joueur.
      >
      > **Une machine ne l'emprunte jamais** : elle tape avant de poser depuis 5.1.1, donc rien ne
      > l'amène devant une carte qu'elle ne veut plus. **Écarté nommément** : la reprise sous
      > l'attente `target` (355.5) — aucune règle ne l'offre, la 444.2.a parle de payer.
      >
      > **ET LA TASK-29 NE LUI REND PAS DE PRODUCTEUR CPU, ce qui vaut d'être écrit** : la 404
      > renvoie à la 357 pour payer, donc une activation pose exactement la même attente `pay` qu'une
      > carte — mais un siège CPU **n'active jamais** (`FirstPlayThenFirstMovePolicy`
      > `#never-activates`), donc rien ne l'y amène. Une ligne `kind = pay` reste ce qu'elle est
      > depuis la 5.1.3 : un tap humain, ou une reprise. Ce qui a changé est ce que l'attente peut
      > **décrire** — son `detail` sert désormais le reste-à-payer d'une **capacité** (403.1.a, lu du
      > texte) aussi bien que celui d'une carte (lu des colonnes du corpus), et c'est la seule
      > branche que le ⚖️ n°1 ait coûtée sur ce chemin
      > (`RiftboundPlayableCards` `#le-cout-d-une-activation`).
      >
      > <a id="le-cpu-paie-de-nouveau"></a>
      > **⚠️ ET LA TASK-42 LUI EN REND UN LE 2026-08-29, sur une carte et non sur une capacité.** La
      > phrase ci-dessus — « *une ligne `kind = pay` reste un tap humain, ou une reprise* » — a cessé
      > d'être vraie, et pas parce qu'un siège CPU se serait mis à activer : la 356.2.a.2 fait
      > dépendre le Total Cost d'une **cible** (809.1.c), choisie à l'étape 2 alors que le paiement
      > est l'étape 4. Un siège qui tape avant d'annoncer ne peut donc pas le prévoir, et il achève
      > son paiement comme un humain depuis la 5.1.2 — même politique, même liste, même exécuteur
      > (`RiftboundAdvanceSession` `#il-tape-apres-aussi`).
      >
      > **Ce qui ne revient PAS est le rang** : la réponse d'une machine reste une rune activée
      > (`add:exhaust:`, `add:recycle:`), donc `pay:{n}` n'a toujours aucun producteur et la 5.1.3
      > n'est pas défaite. Ce qui change est **qui** répond, jamais **par quoi**.
- [x] `reaction` (309.1.a) — **producteur écrit par la task-04, tranche 1.** Un **sort** finalisé
      *lingers* sur la Chain (359.3) et la 359.3.c ouvre la fenêtre : chaque siège passe Priority à
      son tour (338.1.b, 339.2), chaque passe est un pas et une décision consignée, et quand tous
      ont passé la Chain résout (339.1, 340) — un pas de moteur, sans journal, puisque personne n'a
      choisi. Les deux moitiés du contrat task-07 sont là : le chemin humain (`chain:pass_priority`,
      offert par le moteur et **composé** par l'écran depuis la 5.5, `#plus-de-legalactions`) et la
      politique CPU **`pass_always`**, dont le nom est un aveu et non une stratégie
      (`PassAlwaysPolicy` `#aveu`).

      **L'écart nommé de cette valeur est FERMÉ (task-12, tranche 1, 2026-08-14) : la 338.1 offre
      enfin ses DEUX gestes.** Jouer une carte `[Reaction]` dans la fenêtre (338.1.a, 813.1.c.1) est
      écrit, et `Premonition` comme `Consult the Past` sont jouables depuis l'étape Execute.

      **Ce qui manquait n'était ni une règle ni une vue à écrire, mais une ligne à tracer ailleurs**,
      et c'est la découverte de la tranche : `RiftboundMainPhaseView::of()` **n'avait jamais consulté
      la phase**. Elle lit une Base et une main — ce qu'un siège tient, pas un moment du tour — et
      seule sa traduction en actions dépendait de la Main Phase. La « vue de paiement indépendante de
      la phase » que cette entrée réclamait existait donc déjà à moitié sous un nom faux. La classe
      s'appelle `RiftboundSeatOffer` depuis, avec deux couples de méthodes au lieu d'un
      (`legalActions`/`assertLegal` pour la 410.1, `reactionActions`/`assertLegalReaction` pour la
      338.1) et **un seul énumérateur** : la fenêtre *filtre* l'offre par `[Reaction]` au lieu d'en
      construire une seconde, ce qui rend structurellement impossible qu'une carte soit payable en
      Main Phase et pas dans la fenêtre pour une autre raison que le mot-clef.

      Trois conséquences écrites plutôt que subies :

      - **`play:` est le même identifiant dans les deux listes**, parce que c'est le même Process
        of Play : la 338.1.a.4 dit « *following the steps of playing a card* ». Seule la **règle
        citée** change (`338.1.a` au lieu de `353`), ce que la puce `.rb-ruleref` de l'écran affiche.
        La 444 s'applique telle quelle — une Reaction payable de plusieurs façons pose la même
        Decision Request qu'en Main Phase, sans une ligne de plus. **Et la 355.2 aussi, depuis
        qu'elle a un producteur** : les trois fenêtres passent par un seul émetteur, donc une unité
        `[Reaction]` déplie ses Locations comme n'importe quelle autre — ce que la 813.3.a exige
        (« *Playing **Units** with Reaction still has the inherent restrictions* ») ;
      - **`[Reaction]` est le premier mot-clef que le compilateur lise DEUX fois** :
        `RiftboundEffectCompiler` l'**ignore** en compilant (813.3 : « *It is only Permission* ») et
        le **demande** par `isReaction()`. Les deux lectures cohabitent précisément parce qu'une
        permission ne se compile pas ; un test les tient ensemble pour qu'elles ne divergent pas ;
      - **le refus `ActionNotOffered` de la fenêtre a changé de fichier** : il vit maintenant dans
        `RiftboundTurnActions`, avec l'énumération qui le fonde, comme celui de la Main Phase. Un
        site déplacé et non un site de plus — `RefusalCodeTest` le recense.

      **Ce que la fenêtre n'offre toujours pas, nommé** : les **capacités activées** de la 338.1.a,
      faute d'une carte du corpus dont l'artefact en porte une d'exécutable (`unsupported_ability:
      activated`, 162 cartes) ; les exceptions de la 338.1.a.3, qu'aucun effet ne crée ; et la
      seconde moitié de la 338.1.a.2 — « *one that **will have** Reaction when played under
      appropriate circumstances* », c'est-à-dire la 811.6, une carte cachée qui gagne le mot-clef en
      étant jouée depuis sa face cachée. Rien ne peuple la `FacedownZone`, donc ce cas ne peut pas se
      produire ; le jour où il le pourra, il s'ajoutera dans `isReaction()` et non dans un second
      lecteur.

      <a id="activees-le-processus"></a>
      > **⚠️ LE MOTIF DE LA PREMIÈRE MOITIÉ A CHANGÉ LE 2026-08-25 — task-29, tranche 1.** Le
      > **processus** d'une capacité activée est écrit : la 399 (« *Playing or activating Abilities
      > follows the same steps of playing cards* ») et les 401-406 rejouent les 354-359 étape pour
      > étape, donc `PlayCard::activate()` pose l'item et **les quatre étapes suivantes n'ont pas
      > demandé une branche** — paiement, fenêtre, résolution et reprise lisaient déjà l'item et non
      > la carte. C'est le ⚖️ n°1 (option A) tenu par la forme.
      >
      > **La FENÊTRE EST OUVERTE DEPUIS LA TRANCHE 3 (2026-08-25)**, et l'écart que ce paragraphe
      > nommait est fermé : `activate:` est offert dans la fenêtre de la 338.1.a **et** dans le
      > Showdown de la 347.1, par le même énumérateur et le même exécuteur qu'en Main Phase. Les
      > deux règles écrivent la même phrase — « *Play a Card **or Activated Ability** that is legally
      > timed* » — et les deux mots-clefs ont chacun une clause écrite **pour les capacités**
      > (806.1.c.2, 813.1.c.2), donc rien n'a été extrapolé d'une règle rédigée pour un carton.
      > Détail : `#activees-fenetres`.
      >
      > **Et le compte de 162 cartes est périmé DEUX fois** : il valait 170 au cadrage de la
      > task-29, il en valait **172** à la mesure d'entrée, et il vaut **0** depuis — non pas parce
      > que les cartes sont entrées (aucune ne l'est, `#activees-remesure`) mais parce que le refus
      > opaque a été remplacé par **dix familles nommées**, dont `activated_cost:exhaust` ×58 et
      > `activated:use_restriction` ×56.

      <a id="activees-fenetres"></a>
      > **⚠️ ET CE QUE LA FENÊTRE OFFRE N'A AUCUN OCCUPANT — mesuré avant d'écrire (tranche 3).**
      > **55 capacités activées** portent une permission — 34 `[Reaction]`, 18 `[Action]`, 3
      > `[Reaction]`+`[Legion]` — sur **56 cartes**, et **aucune de ces cartes n'est exécutable**.
      > La plus grosse famille est la plus instructive : **23** sont refusées sous
      > `unsupported_effect: add_resource`, c'est-à-dire la famille de la 164.2 **généralisée** —
      > celle que la 429.2 fait résoudre hors de la Chain et que ce moteur joue déjà par un autre
      > chemin (`AddAbilities`). Les autres : `activated:use_restriction` ×12, `replacement` ×3, puis
      > huit motifs de un à deux.
      >
      > C'est le TROISIÈME « écrit et inatteignable » de cette task, et le quatrième du dépôt après
      > `discard` et `buff`. Le garde est daté (`RiftboundActivationWindowsTest`
      > `#tranche-3-sans-carte`) : il compte les 56 et affirme le zéro.
      >
      > **Trois choses que la tranche a écrites et qu'il ne faut pas relire de travers :**
      >
      > - **`ActivationPermission` remplace le booléen de la tranche 1, et ce n'est pas un
      >   raffinement.** `activate(…, bool $isReaction)` **court-circuitait les trois bornes** :
      >   exact pour une Reaction (813.2 — « *inclusive of all other timings* »), **faux** pour une
      >   Action, que la 806 n'autorise que pendant un Showdown et que la 338.1.a.2 exclut d'un
      >   Closed State. Le booléen aurait laissé activer une `[Action]` nue sur une Chain ;
      > - **la vérification est un AIGUILLAGE et non un court-circuit** (806.2, 813.2 : une
      >   permission *ajoute* une fenêtre sans en retirer aucune). `assertActivationTiming()` teste
      >   les deux fenêtres puis **retombe** sur les trois bornes — donc une `[Action]` reste
      >   activable en Main Phase, et une `[Reaction]` hors de toute fenêtre sur le tour d'en face
      >   est refusée par la 381 ;
      > - **l'ORDRE Chain → Showdown est une règle** : un Showdown dont la Chain n'est pas vide est
      >   d'abord un Closed State (310.2, 336), donc le lire dans l'autre sens y offrirait une
      >   `[Action]` nue. C'est la lecture que le Smart Pass fait déjà (`#smart-pass-showdown`), et
      >   `RiftboundActivations::windowOn()` la reprend telle quelle.
      >
      > **Et l'exécution n'a pas demandé une ligne** : les trois portes appellent le **même**
      > `RiftboundActivateAction::activate()`, avec la permission lue sur la **capacité** et jamais
      > sur la fenêtre appelante. C'est le ⚖️ n°1 (un seul Process of Play) tenu jusqu'au bout — la
      > tranche 3 n'avait qu'une **offre** à ouvrir.

      <a id="add-resource-ouvre-sans-ouvrir"></a>
      > **⚠️ ET LA PLUS GROSSE FAMILLE CESSE D'ÊTRE UN REFUS LE 2026-08-31, SANS JAMAIS ATTEINDRE LA
      > FENÊTRE — task-51, tranche 1.** `unsupported_effect: add_resource` comptait **23** cartes
      > ici ; le corpus réel en porte **25** au moment où la task-51 mesure (les deux nombres
      > diffèrent d'un décompte antérieur périmé, non d'un mouvement), et les **17** dont l'effet
      > compile ne le font PAS en atteignant `338.1.a` ou `347.1` : la 337.2/429.2 les fait résoudre
      > **immédiatement** à leur finalisation, comme un Unit ou un Gear, exactement ce que le
      > paragraphe qui ouvre cette entrée disait déjà de la 164.2 elle-même (« *cette famille
      > résout dès sa finalisation et ne laisse passer ni Priority ni Focus* »). Ce chantier
      > n'était donc pas « où chercher ensuite » pour ouvrir la fenêtre — c'était le chantier qui
      > allait démontrer que cette famille n'a **jamais** besoin d'elle. `RiftboundActivationWindowsTest`
      > `#tranche-3-sans-carte` porte la liste des 17 exécutables et affirme dans le même test
      > qu'aucune n'atteint l'une ou l'autre fenêtre. Détail : `#duree-cpu-51`.

      <a id="reaction-conditionnelle"></a>
      **✅ LA SECONDE MOITIÉ A UN PRODUCTEUR DEPUIS LE 2026-08-25, et ce n'est PAS la 811.6 —
      task-28, tranche 2.** La prédiction ci-dessus était juste sur la **forme** et fausse sur la
      **carte** : c'est **Ambush** (822.1.b) qui arrive le premier, et il pose exactement la même
      question — « *I have [Reaction] **as long as** I'm being played to a battlefield where you
      control Units* ». Le `[Reaction]` n'est donc pas une propriété de la carte mais du **couple
      carte + Location choisie**.

      Le ⚖️ n°2 (option A, Raulnet) a tenu la prédiction à la lettre : `wouldHaveReaction()` est une
      **surcharge du même lecteur** et jamais un second — la lecture nue d'abord (813.1.c.1 ne
      connaît aucune condition), la circonstance ensuite. La 811.6 s'y ajoutera de la même façon le
      jour où la `FacedownZone` sera peuplée, et l'entrée ci-dessus reste donc vraie telle quelle.

      **Ce que la fenêtre offre en plus est une Location et non une carte** : une unité Ambush entre
      dans la 338.1 avec **moins** de destinations qu'en Main Phase — celles que la 822.1.b nomme, et
      pas sa Base. `RiftboundPlayableCard::forReactionWindow()` `#ambush` porte la restriction, parce
      que l'oublier offrirait un `play:…:base` que le Process of Play refuserait aussitôt.
- [x] **Le Smart Pass** (UX §45-46, arbitrage Raulnet du 2026-08-14) — **écrit par la task-12, et il
      ne pouvait pas l'être avant.** Quand la fenêtre s'ouvre sur un siège **humain** dont aucune
      carte `[Reaction]` n'est payable, le moteur passe pour lui : des alternatives vides ne sont pas
      une décision, donc **aucune ligne de `session_decisions`** — un pas avec son snapshot, comme
      une tâche imposée (`.agent/database.md`). Dès qu'UNE réponse existe, l'arrêt est total.

      **La condition de l'arbitrage était l'ordre des deux moitiés, et elle a été tenue** : sans
      l'offre de Reaction ci-dessus, un siège humain n'aurait JAMAIS eu d'autre réponse que PASS et
      le Smart Pass aurait fait disparaître la fenêtre entière — celle que la session 20 a exercée.
      Les deux sont dans le même commit, et deux tests exercent les deux branches sur le même plateau
      à une carte près.

      Trois bornes, écrites parce que chacune est une façon de se tromper :

      - **il ne lit pas « l'état est Closed » mais « la fenêtre est ouverte »** : un item **Pending**
        ferme aussi l'état (354.1) et n'est pas une fenêtre — c'est un DEVOIR (337.1) que son
        contrôleur doit à la 444, et personne n'y détient Priority (312.1.b). Passer là aurait passé
        un droit que personne ne tenait ;
      - **il ne juge aucune réponse.** « La carte est mauvaise donc on passe » serait une stratégie,
        et une stratégie que rien ne mesure est ce que ce chantier refuse d'écrire en passant ;
      - **il ne regarde pas le contrôleur du siège** — ça se lit dans `game_session_seats`, pas sur
        un plateau. Un siège CPU garde son chemin (`PassAlwaysPolicy`) **et sa ligne de journal**,
        dont `alternatives` porte désormais les Reactions qu'il a **déclinées** : le journal peut
        enfin distinguer « il n'avait pas le choix » de « il a choisi de ne rien faire », ce qu'une
        liste à un élément confondait.

      **Écarté nommément** : le mode MANUAL du §46 (V2 — un joueur qui veut voir chaque fenêtre même
      vide), et la fuite d'information du §47 (« continuation instantanée = il n'a rien en main »),
      **sans objet en solo contre un CPU** et à rouvrir le jour d'un PvP, pas avant.

      <a id="smart-pass-showdown"></a>
      **IL A UNE SECONDE FENÊTRE DEPUIS LE 2026-08-25 — le SHOWDOWN (347), task-24.** Quand un
      Showdown est **Open** (Chain vide), que le siège tient le **Focus** et qu'aucune carte à
      permission n'est payable, le moteur passe le Focus pour lui : un pas, un snapshot, la règle
      347.2, et **aucune** ligne de `session_decisions`. C'est la branche de la 338.1 recopiée mot
      pour mot dans son raisonnement, et rien d'autre n'a bougé — `advanceable()` n'a pas changé
      d'une ligne de code, parce qu'il lit le **même** `smartPasses()` (`#jamais-deux-listes`).

      Cinq choses que la seconde fenêtre ajoute, et chacune est une façon de se tromper :

      - **le FOCUS est vérifié, jamais supposé de l'appelant** (347.2). `awaitedSeat()` rend déjà le
        détenteur du Focus pendant un Showdown, mais la branche de la 338.1 vérifie bien que *sa*
        fenêtre existe avant de lire l'offre, et celle-ci fait pareil : un `true` rendu au siège qui
        ne tient pas le Focus ferait passer un droit que personne ne lui a donné, et ferait tourner
        le Focus dans le mauvais sens (347.2.b) ;
      - **la Chain se lit AVANT le Showdown**, chez les deux appelants comme dans la condition : un
        Showdown **Closed** (310.4) est d'abord une fenêtre de Reactions (336). La preuve tient sur
        une seule main — `Cleave` porte `[Action]` seul, donc la 347 l'accepte et la 338.1.a la
        refuse, et les deux branches rendent des réponses **opposées** sur le même plateau à un item
        de Chain près (`RiftboundSeatOfferTest`, « *un Showdown Closed est répondu par la fenêtre de
        Reactions* ») ;
      - **le COMBAT est dans la fenêtre** (⚖️ n°1 de la task-24, option A, Raulnet) : la 343.1 met
        « *a Showdown **or Combat** in progress* » en Showdown State, et « rien à jouer » ne dépend
        d'aucun Step. C'est même là que le clic inutile était le plus fréquent — deux passes par
        Combat, 60 Combats sur 30 parties CPU vs CPU. Les Steps 2 et 3 n'y tombent jamais : la 465.1
        et la 466.2 en font des **Tasks**, donc `CombatProcess::outstanding()` les rend au moteur
        avant qu'aucun siège ne soit consulté ;
      - **`smartPass()` porte un `match` qui LÈVE** — Chain non vide → Priority (338.1.b), Showdown →
        Focus (347.2), et rien d'autre. Ce sont trois passes distinctes et les confondre est une
        faute de règle ; un `default` silencieux passerait Priority que personne ne détient (312.1.b)
        ou ferait tourner un Focus qui n'existe pas (313.5) ;
      - **le siège CPU ne bouge pas d'une ligne** : il garde `passFocus()`, sa politique nommée
        (`pass_focus_always`) et ses `alternatives`. C'est `#hors-smart-pass` inchangé — cette
        méthode ne regarde toujours pas le contrôleur du siège.

      <a id="la-liste-entiere"></a>
      **⚠️ ET IL LISAIT UNE LISTE DE CARTES, ce que la task-29 a corrigé le 2026-08-25.** Les deux
      branches comparaient `reactions()` et `showdownPlays()` à `[]` — deux listes de cartes de la
      **main** —, exact tant qu'une carte était la seule réponse possible. Or la 338.1.a et la 347.1
      écrivent toutes deux « *Play a Card **or Activated Ability** that is legally timed* » : dès
      qu'une capacité activée est offerte dans une fenêtre, passer pour son détenteur lui **retire
      un droit sans laisser de trace** — la 347.2.a compte quand même sa passe.

      Il lit désormais la **liste entière** de la fenêtre (celle que la projection sert, que le
      journal consigne en `alternatives` et que `POST /action` vérifie) et passe quand il n'en reste
      qu'une, la passe. Deux choses en découlent : « *une seule action* » se lit « *rien à
      répondre* » **quel que soit le genre de la réponse**, donc une quatrième sorte n'aura pas à
      repasser ici ; et c'est `#jamais-deux-listes` vérifié une seconde fois après la task-24, cette
      fois par une tranche qui **aurait dû** y toucher et n'a eu qu'à changer ce qu'elle lit.

      Le cas était **inatteignable au moment de l'écrire** (aucune capacité du corpus ne porte une
      permission exécutable, `#activees-fenetres`), et c'est justement ce qui en fait le bon moment :
      la correction est arrivée avec la règle qui la rend nécessaire, pas avec la carte qui l'aurait
      révélée.

      **Ce qu'un navigateur en voit est une ABSENCE**, et c'est le plateau pré-monté
      `showdown-smart-pass` qui la rend constatable (`tests/js/e2e/session-move.spec.js`) : le
      Showdown que la partie vient de traverser s'est refermé sur **deux** passes (347.2.a) et une
      seule est consignée — celle du siège CPU. Celle du siège tenu n'existe pas.
- [x] `showdown` (308.1.a) — **producteur écrit par la task-06, tranche 2.** Un Showdown ouvert
      (341-348) attend le siège qui détient le **Focus**, et lui offre les deux gestes de la 347 :
      jouer une carte à permission `[Action]` ou `[Reaction]` (308.1.a), ou **passer le Focus**.

      **`showdown:pass_focus` est une TROISIÈME passe, et les confondre serait une faute de règle** :
      `pass` finit une phase (305), `chain:pass_priority` rend la parole sur la Chain (339), et
      celle-ci fait tourner le Focus — c'est elle seule que la 347.2.a compte pour fermer la fenêtre.
      Une passe de Priority pendant un Showdown ne le ferme pas.

      Les deux moitiés du contrat task-07 sont là, dans le même commit : le chemin humain
      (`showdown:pass_focus` dans l'offre, et `advance()` qui rend `null`) et la politique CPU
      **`pass_focus_always`**, dont le nom est un aveu et non une stratégie (`PassFocusAlwaysPolicy`
      `#aveu`). `GameSessionShowdownTest` exerce les deux sur le **même** montage.

      **Ce que la fenêtre n'offrait pas, et c'était mesuré** : aucune carte exécutable du corpus ne
      portait `[Action]` **seul**. Sur une main sans permission, l'offre du Showdown n'y contenait
      donc que le Pass — y compris pour un humain ; la 813.1 y fait en revanche entrer les deux
      `[Reaction]` du corpus, sous la 347.1, ce que la sous-tranche 5.5 a mis au clair en descendant
      l'assertion (`RiftboundSeatOfferTest` `#showdown-descendu` — la formulation d'API d'avant
      lisait la main de SON plateau et se laissait lire comme une propriété du Showdown). Le
      lecteur existe (`RiftboundEffectCompiler::isAction()`, le pendant exact d'`isReaction()`), il
      n'avait simplement pas d'`[Action]` pure à trouver.

      **IL EN A UNE DEPUIS LE 2026-08-25 — `Cleave` (ogn-004-298)**, ouverte par la couche Ability de
      la tranche 4 de la task-23 (`#grant-keyword-remesure`, `#une-action-enfin`). La branche
      « vraie » d'`isAction()` est donc exercée par le corpus pour la première fois, et un Showdown
      peut enfin offrir autre chose que la passe.

      > **⚠️ CE PARAGRAPHE EST FAUX SUR UN POINT, et la task-24 l'a MESURÉ le lendemain** :
      > `Cleave` n'est ni la première ni la seule. **Neuf** des dix-huit cartes exécutables du corpus
      > portent `[Action]` seul, et six d'entre elles compilent depuis la **task-16** (2026-08-15) —
      > `Falling Comet`, `Final Spark`, `Hextech Ray`, `Incinerate`, `Void Seeker`, `Blast of Power` —,
      > deux depuis la tranche 2 de la task-23 (`Primal Strength`, `Punch First`). La phrase de la
      > task-06 (« *aucune carte exécutable du corpus ne porte `[Action]` seul* ») a donc cessé
      > d'être vraie le jour de la task-16 et **personne ne l'a relue pendant neuf jours** ; la
      > tranche 4 l'a recopiée en croyant la contredire.
      >
      > Les deux moitiés sont gardées telles quelles parce que l'erreur est le renseignement : une
      > affirmation de vacuité (« aucune carte ne… ») se **re-mesure** à chaque chantier qui pourrait
      > la déplacer, exactement ce que `EventProducer` `#vacuite` demande pour les événements. Le
      > garde est écrit depuis : `RiftboundSeatOfferTest` `#pas-la-premiere` offre `Falling Comet`
      > dans un Showdown, et le plateau pré-monté `showdown-focus` l'affirme sur une partie réelle.

      **LE SMART PASS A ÉTÉ ÉTENDU À CETTE FENÊTRE LE 2026-08-25 — task-24**, et l'écart que ce
      paragraphe nommait est fermé : un siège humain dont l'offre de Showdown est vide ne reçoit plus
      d'attente, le moteur passe pour lui (347.2), sans ligne de `session_decisions`. La condition que
      cette entrée posait — « *le jour où une `[Action]` deviendra exécutable, c'est aussi ce jour-là
      qu'il faudra étendre le Smart Pass (task-12) à cette fenêtre* » — était en fait remplie depuis
      la task-16 ; elle l'est doublement, et le travail l'est aussi. Le détail se lit sous « Le Smart
      Pass », qui porte désormais ses **deux** fenêtres.

      **Et `pass_focus_always` est exercée depuis la task-07**, ce que sa propre note attendait : elle
      était écrite « avant que la première politique de Move existe », et cette politique existe.
      Mesuré : 60 Combats sur 30 parties CPU vs CPU, chacun refermé par deux passes de Focus.

      **ET LA 347.1 OFFRE SA SECONDE MOITIÉ DEPUIS LE 2026-08-25 — task-29, tranche 3.** La règle
      écrit « *Play a **Card or Activated Ability** that is legally timed* » et la 347.1.a le répète
      (« *The card **or activated ability** will start a Chain as normal* ») ; seule la première
      moitié était servie. Une capacité `[Action]` (806.1.c.2) entre désormais dans cette fenêtre
      par le même émetteur et le même exécuteur que la Main Phase. **Aucune carte du corpus n'en
      porte une d'exécutable** — 18 capacités `[Action]` sur 55 à permission, toutes sur des cartes
      refusées (`#activees-fenetres`).

      <a id="showdown-ne-se-refermait-pas"></a>
      **⚠️ CETTE FENÊTRE NE SE REFERMAIT PAS À L'ÉCRAN — défaut trouvé en partie réelle par Raulnet
      le 2026-08-24 (session 2 de la base de dev), corrigé le même jour.** Un humain déplace une
      unité sur un Battlefield contesté, le Showdown s'ouvre (323.13), il passe le Focus (347.2), le
      siège CPU passe à son tour (`pass_focus_always`) — et l'écran s'arrêtait là. La 348.2 n'était
      jamais jouée : ni le contrôle établi, ni le Conquer, ni le point.

      **Le moteur était juste, et la PROJECTION mentait.** `POST /advance` aurait fermé la fenêtre —
      `CombatProcess::outstanding()` rend `CombatTaskId::Close` dès que tout le monde a passé sur un
      Showdown sans Step, et `RiftboundAdvanceSession::advance()` la lit **avant** les tâches du
      tour. Mais `projection.advance` valait `false`, et le navigateur ne redemande un pas que si ce
      champ le dit (`loop.js` : « elle ne décide pas s'il reste un pas »). Il valait `false` parce
      que `advanceable()` **recopiait** la liste des sondes de `advance()` **sans celle du Combat**,
      et que les deux questions qui restaient ne pouvaient rien dire ici : `outstanding()` se tait
      tant qu'un Showdown existe (335), et `awaitedSeat()` rend `null` puisque la dernière passe a
      retiré Focus et Priority (348).

      **La duplication était le défaut de fond, et c'était la SECONDE fois** : les deux pas de Chain
      manquaient déjà à `advanceable()`, et le correctif de l'époque avait été de les y **recopier**
      — le docblock de la méthode le raconte encore. Il n'y a donc plus deux listes :
      `RiftboundAdvanceSession::engineStepIsOutstanding()` `#un-seul-lecteur` est la source unique
      (« reste-t-il un pas que le moteur ferait seul sur ce plateau ? »), `performEngineStep()`
      dispatche la même liste dans l'ordre du règlement, un désaccord entre les deux **lève**, et la
      projection n'ajoute que ce qui lui est propre — la 117 d'un siège CPU et « le siège attendu
      répondra-t-il tout seul ? », deux questions de `game_session_seats` et non de plateau.

      **Pourquoi rien ne l'avait attrapé, et c'est la leçon de recette** : les deux tests d'API de ce
      Showdown appelaient `POST /advance` **en rafale**, sans jamais consulter le champ que le
      navigateur consulte — les quatre pas revenaient, donc tout était vert. Le parcours Playwright,
      lui, s'arrêtait au clic : il vérifiait que la passe était **consignée**, pas que la fenêtre se
      **refermait**. Les deux sont corrigés dans le même commit — le test d'API lit désormais
      `projection.advance` avant chaque pas (`GameSessionShowdownTest`
      `#la-boucle-du-navigateur`), et le parcours attend que `data-state` repasse à `neutral`
      (`session-move.spec.js`).

      <a id="long-etait-vert-sur-un-gel"></a>
      **ET LE PARCOURS `@long` ÉTAIT VERT SUR UNE PARTIE GELÉE DEPUIS LE PREMIER JOUR — c'est la
      découverte la plus chère de la journée, et elle est MESURÉE.** Il boucle « tant qu'un bouton
      *Tour suivant* est offert » et conclut sur trois choses : le bouton a disparu, `awaiting` dit
      `none`, aucune règle citée. Or un Showdown gelé dit **exactement** ça — `awaitedSeat()` rend
      `null` puisque plus personne ne tient le Focus, donc la ligne d'attente affiche `none` sans
      règle et le bouton s'éteint. Une partie **arrêtée au milieu** se lit comme une partie
      **finie**, et la seule chose qui les distinguait était le `console.log` du nombre de relances,
      qu'un humain relit et qu'aucune assertion ne lit.

      Le « **45 relances, jusqu'à T46** » que la task-17 mesure et que le `CLAUDE.md` publie depuis
      le 2026-08-16 n'était donc **pas la fin d'une partie** : c'était le **point de gel**. Les deux
      moitiés de la mesure, prises le 2026-08-24 sur la même graine 4212, à un commit d'écart :

      | Graine 4212, CPU vs CPU | relances | tour | snapshots | `game_sessions.status` |
      |---|---|---|---|---|
      | avant le correctif | 45 | T46 | 474 | **`in_progress`** — jamais conclue |
      | après | **70** | **T71** | **953** | **`finished`**, `winner_index = 0` |
      | 2026-08-25, task-23 tranche 1 | **45** | **T46** | — | **`finished`** |

      **La troisième ligne RESSEMBLE à la première et n'a rien de commun avec elle**, et c'est
      exactement pourquoi l'assertion valait la peine : Assault et Shield font jouer sept cartes de
      plus au camp qui subissait, donc les parties CPU vs CPU sont deux fois plus courtes
      (`#duree-cpu-23`) et celle-ci se **termine** à T46 au lieu d'y geler. Sans
      `lifecycle === 'finished'`, ce retour au même nombre se serait lu comme une régression du
      correctif — ou pire, ne se serait pas lu du tout. Mesuré : 559,5 s pour ce parcours,
      `js-e2e-full` en 16 min 50 (52 verts). Le plafond du parcours garde ses quarante minutes : il
      protège d'un moteur qui tourne en rond, pas d'une partie qui dure.

      **C'est le seul chiffre de ce dépôt à avoir été publié faux**, et il l'a été parce que le
      parcours ne demandait jamais à la partie si elle était finie. Il le demande depuis :
      `lifecycle === 'finished'`, l'assertion qui aurait fait rougir la task-17 le jour même
      (`session-skeleton.spec.js`). Une partie CPU contre CPU s'arrête pour **deux** raisons — elle
      est gagnée, ou le moteur a perdu le fil — et un parcours qui ne les sépare pas ne prouve pas
      ce que son titre annonce.

      **Ce que le correctif coûte à la recette, mesuré et assumé** : la partie qui s'arrêtait après
      466 s en demande **1 106**, donc le plafond de ce parcours passe de quinze à quarante minutes
      (il garde son ratio, « un peu plus du double du mesuré ») et `make js-e2e-full` de ~15 min à
      **~27 min**. `make js-e2e` n'est pas touché d'une seconde : il exclut `@long`. Ce n'est pas
      une régression de performance — c'est le prix d'une partie qu'on joue enfin jusqu'au bout.

      **Et la mesure CPU vs CPU de `#duree-cpu-16` est à REPRENDRE**, ce qui n'est pas fait ici : les
      30 parties par paire ont été déroulées par le **vrai** chemin (`POST /advance` en boucle), donc
      sans jamais consulter `advanceable()` — leurs chiffres de longueur et d'issue sont indemnes du
      défaut. Mais elles n'ont jamais rien dit de ce qu'un **écran** en voyait, et c'est cet écart-là
      qui vient d'être payé.
- [x] `target` (355.8) — **producteur écrit par la task-16**, et sa place dans le Process of Play
      est la découverte de la tranche : la 355 est l'étape **2**, le Total Cost l'étape 3 et le
      paiement l'étape 4. Choisir une cible vient donc AVANT de payer, et l'attente `target` se lit
      avant `pay` chez les trois lecteurs (projection, chemin humain, chemin CPU).

      **Ce n'est pas un détail d'ordonnancement.** La 356.2.a.2 fait du surcoût de `[Deflect]` un
      **Mandatory Additional Cost**, c'est-à-dire un coût qui dépend de la cible qu'on vient de
      choisir : payer d'abord l'aurait rendu inexprimable pour toujours. L'étape est donc à sa place
      alors même que ce moteur ne sait pas encore l'appliquer, ce qui fera de son arrivée un ajout
      et non une reprise.

      Les deux moitiés dans le même commit : le chemin humain (`target:{rang}:{instance}` dans
      `legalActions`, rejoué par `POST /action`) et la politique CPU **`first_legal_target`**, dont
      le nom est un aveu et non une stratégie (`FirstLegalTargetPolicy` `#aveu`).

      > **La moitié HUMAINE n'a plus de porte depuis le 2026-08-20** (`#plus-de-legalactions`) : la
      > sous-tranche 5.5 a retiré `legalActions`, et c'est le seul genre d'attente dont les
      > identifiants ne vivaient QUE là — un rang n'est pas composable sans connaître l'instruction
      > pendante. Le coût est **nommé et accepté** par le ⚖️ : jusqu'à la tranche 7, un humain qui
      > joue un sort à cible tombe dans une attente à laquelle rien ne sait plus répondre (le
      > rollback la défait). L'énumération, elle, est intacte — `TargetView` la porte, la politique
      > la lit, `POST /action` la revérifie, et `RiftboundPlayCardActionTest` `#cibles-descendues`
      > tient son CONTENU. La tranche 7 servira les candidates par `awaiting.detail`.
      >
      > **ELLE EN A UNE DEPUIS LA TRANCHE 7a (2026-08-22)**, et le paragraphe ci-dessus reste écrit
      > parce qu'il date un écart réel de deux jours. L'attente sert `{stepIndex, source,
      > candidates}` — la carte qui demande, le rang de son instruction, et les objets qu'on peut
      > désigner, **sans** identifiant d'action (⚖️ n°1, forme pleine) : le front compose, comme
      > pour `play:` et `move:`. Deux choses n'ont PAS bougé, et c'est ce qui rend le retour sûr —
      > l'énumération est la même (le `detail` en est une projection, jamais une seconde liste), et
      > `POST /action` vérifie toujours l'appartenance à l'offre. Un test verrouille les trois clefs
      > exactement **et** l'absence d'`id` dans une candidate
      > (`GameSessionTargetTest` `#detail-verrouille`).

      La politique prend la
      tête d'une liste dont l'ordre est celui du plateau, et **elle vise volontiers une unité
      amie**. C'est la première décision du chantier qui change l'**issue** d'une partie et pas
      seulement sa longueur, donc le nom compte plus qu'ailleurs.

      **Une seule cible légale n'est pas une décision** (355.10.d.2, qui prend soin de préciser que
      la cible en reste une) : le moteur la pose sans insérer de pas, même arbitrage que la 444 à
      solution unique. **Aucune cible légale rend la carte injouable** (355.8) et le refus est pris
      en amont — `RiftboundPlayableCards` ne l'offre pas, code `no_legal_target` pour qui
      contournerait la liste.

      **Ce que la tranche a changé sans qu'on l'ait cherché, et qui vaut d'être lu** : la liste
      jouable a **cessé d'être une fonction du seul corpus**. Un sort ciblé est injouable sur un
      plateau vide et jouable dès qu'une unité s'y trouve, donc « quelles cartes le moteur sait
      jouer » se mesure désormais en deux listes dont la **différence** est la réponse
      (`RiftboundPlayableCardsTest` `#deux-listes`). Et la 355.10.b en fait une dépendante de la
      task-06 : « at a battlefield » est une restriction, donc une unité à la Base ne satisfait pas
      six des sept sorts ouverts — sans `Battlefield::$units`, cette tranche n'aurait presque rien
      débloqué.

      <a id="target-a-deux-sources"></a>
      **ET ELLE A UNE SECONDE SOURCE DEPUIS LE 2026-08-27, sans qu'un seul champ change**
      (task-40, tranche 3) : la cible d'une capacité **déclenchée** (355.5.b). Quand la 383.3 pose
      un item dont l'effet cible, l'item reste **Pending** et son contrôleur désigne — la forme
      servie est la **même** (`{stepIndex, source, candidates}`), l'identifiant composé est le même
      (`target:{rang}:{instance}`), la règle citée est la même (355.8) et la politique CPU est la
      même (`first_legal_target`). C'est le mouvement que la task-39 a fait pour `choice` (422.1.a),
      à l'identique et sur l'autre attente ; **le navigateur n'a rien à distinguer**, et c'est ce
      qui a permis à cette tranche de ne pas écrire une ligne de JS.

      Ce qui diffère est invisible du client et le reste : l'item est **Pending** au lieu de
      `finalized`, sa source ne bouge pas (377.3.a.1), et personne ne l'a joué — donc
      `awaitsController` reste `false` et il n'y a rien à reprendre par la 358.5. Ce qui fait
      attendre le siège est la **suspension**, dont le plateau porte le moment
      (`SuspensionStage::Target`, schéma **1.25**).

      **AUCUNE CIBLE LÉGALE RETIRE LA CAPACITÉ, et ce n'est pas le même refus qu'une carte.** Pour
      une carte, la 355.8 la rend injouable et `RiftboundPlayableCards` ne l'offre pas ; une
      capacité, personne ne l'a offerte — elle est **partie**. Les trois règles qui décident :

      ```
      355.8.    Valid choices must be made for all targets in order to put a spell or ability on the chain.
      383.3.a.2 … the Triggered Ability is removed from the chain and is considered to have not triggered.
      358.5.    … the actions taken in this process are undone.
      ```

      Elle quitte donc la Chain sans avoir résolu (`PlayCard::withdrawPendingAbility()` `#retiree`),
      et **ce n'est PAS la 359.3.e.6** (« *instructions with illegal targets are ignored* »), que le
      cadrage citait : appliquée ici, elle aurait laissé l'item résoudre en exécutant ses **autres**
      instructions — le silence exact que `#tout-ou-rien` refuse.

      **UNE SEULE CIBLE LÉGALE NE POSE AUCUNE QUESTION** (355.10.d.2), comme pour un sort, et c'est
      ce qui rend un test à un seul ennemi trompeur : « aucune question » y est aussi satisfaite par
      « rien ne s'est produit ». `GameSessionTriggeredTargetTest` affirme donc les deux ensemble —
      pas d'attente, et la capacité **a bien atteint la Chain**.
- [x] `choice` (**422.1.a**, la 383.3.b et la 355.3 — trois questions sous un genre, séparées par
      l'identifiant) — **producteur écrit par la tranche 7b de la
      task-19** (2026-08-24), et c'est la première attente de ce moteur posée **pendant** une
      résolution plutôt qu'avant.

      **Elle a changé de règle en gagnant son producteur.** `AwaitingKind::Choice->rule()` rendait
      `355.3` — les modes à puces —, qui n'ont toujours **aucun** producteur et restent écartés :
      aucune carte exécutable du corpus n'en porte. Ce qui la produit est la 422.1.a, « *The player
      who is performing the action chooses which cards to send to their **Trash**, and may use
      **Private Information** to do so* ». Une attente cite la règle de l'**instruction qui pose la
      question**, comme `play:` cite 353 ou 338.1.a selon la fenêtre.

      **La 340.1 n'est pas entamée**, et c'est ce qu'il faut lire une fois : elle interdit qu'*autre
      chose* se produise dans une résolution, pas qu'une résolution pose une question à celui qui
      l'exécute. Personne ne reçoit Priority (312.1.b, la lecture d'une finalisation), aucun Cleanup
      ne court (321 : « *A cleanup cannot occur during a Resolution* »), la Chain garde son item et
      le tour reste gelé (336). L'arrêt est un **état interne du pas**, que le snapshot porte
      désormais — schéma **1.15**, `SuspendedResolution` : l'item, le siège, le rang de
      l'instruction, et combien de désignations restent dues.

      Les deux moitiés dans le même commit : le chemin humain (`choice:{rang}:{instance}`, la
      grammaire de `target:` mot pour mot, composé par l'écran depuis `awaiting.detail`) et la
      politique CPU **`first_card_in_hand`**, dont le nom est un aveu et non une stratégie
      (`FirstCardInHandPolicy` `#aveu` — elle jette la tête de la main, c'est-à-dire souvent la plus
      ancienne).

      **Le `detail` de cette attente est le PREMIER à se taire devant un siège** (⚖️ n°1, Raulnet
      2026-08-22). Forme `{stepIndex, remaining, source, candidates}`, candidates sans `id` comme
      pour une cible — mais elles sont la **main du choisissant** (108.7, 128), pas le Board de la
      355.9. La clef est donc **posée** pour le siège attendu et **absente** pour l'autre, le
      précédent exact de `seats[i].champion.unplayable` : « il doit défausser » est public (la
      Chain, 328), *ce qu'il tient* ne l'est pas. `remaining` est la quatrième clef que la 355.8 n'a
      pas, et la 422.5 l'impose — « *Discard X* » pose X questions successives.

      <a id="7b-sans-carte"></a>
      **⚠️ AUCUNE CARTE DU CORPUS N'ATTEINT CE PRODUCTEUR AUJOURD'HUI, et c'est un écart au cadrage
      mesuré le 2026-08-24.** Le cadrage désignait `Chemtech Enforcer` (ogn-003-298) comme cas
      canonique — « la carte est aujourd'hui jouable avec un effet inerte » — et c'était **faux** :
      elle est refusée sous `unsupported_keyword: assault`, son `[Assault 2]` étant un modificateur
      de Might (802) et non un mot-clef permissif. Les **quatorze** cartes à effet `discard` sont
      toutes refusées pour une autre raison :

      | Carte | Ce qui la refuse APRÈS la 7b |
      |---|---|
      | `Chemtech Enforcer`, `ogn-030`, `ogn-030a`, `ven-168` | `unsupported_keyword` (`assault`, `accelerate`) |
      | `Get Excited!` (ogn-008-298) | `unsupported_node: stat_ref` — **son pas de défausse compile désormais**, le second non |
      | `ogn-201-298` | `unsupported_field: discard.target:none` (`source: each_player`) |
      | `unl-121`, `unl-135` | `unsupported_node: choose` |
      | `unl-199`, `unl-235`, `unl-235-star` | `unsupported_trigger: logic` |
      | `sfd-123`, `ven-111` | `unemitted_event: move_completed` |
      | `unl-080-219` | exécutable, mais par **inertie** de son `move_completed` (cas 2) — son texte n'est jamais lu |

      Le producteur est donc **écrit et inatteignable depuis le corpus**, exactement comme
      `deal_damage`, `exhaust`, `ready` et `heal` l'ont été entre la task-05 et la task-16. Ce qui
      le débloquerait est nommé et se lit dans la table : un modificateur de Might (donc un
      `LayersResolver`) pour la première ligne, un `amount` dérivé (`stat_ref`) pour `Get Excited!`,
      qui est la plus proche — une seule instruction l'en sépare.

      **Conséquence sur la recette de la tranche** : le scénario task-22 `defausse-attendue` et son
      parcours Playwright **n'ont pas été écrits**, parce qu'aucune suite de gestes réels ne les
      produit. Ce que la tranche éprouve à la place est le cycle complet au niveau du moteur
      (`PlayCardTest`) et l'attente entière sur le chemin HTTP, depuis un plateau monté à la main
      (`GameSessionChoiceTest`, qui dit l'écart dans son propre docblock).

      <a id="7b-atteint"></a>
      **✅ ATTEINT LE 2026-08-25 — tranche 1 de la task-23, et par la carte que le cadrage nommait.**
      `Chemtech Enforcer` (ogn-003-298) est jouable : ce qui la refusait était bien son `[Assault 2]`
      et pas son effet, et le `LayersResolver` l'**applique** désormais (807). Son Play Effect pose
      donc la question — première fois qu'une carte du corpus atteint ce producteur —, et les deux
      pièces que la 7b avait dû écarter sont livrées avec : le plateau pré-monté
      `tests/js/e2e/scenarios/defausse-attendue.json` (graine 2, `Jinx Champion Deck Origin`, **15
      pas** — deux runes tapées et une carte posée au **premier tour**) et le parcours
      `tests/js/e2e/session-discard.spec.js`, quatre tests. **Le geste a été vu dans un navigateur.**

      **Le scénario porte DEUX checkpoints, et le second est le ⚖️ n°1 de la 7b vérifié de bout en
      bout** : `defausse-attendue-adverse` affirme que le siège 1 reçoit `awaiting.kind`,
      `awaiting.seat` et `awaiting.rule` — « il doit défausser » est public (328) — et que
      `awaiting.detail` est **absent** chez lui (108.7, 422.1.a). C'est la première fois que le
      masquage d'un `detail` est constaté par une production plutôt que par un test.

      **DEUX DÉFAUTS SONT TOMBÉS AVEC**, et aucun n'était atteignable avant : la 7b avait éprouvé la
      suspension depuis un plateau monté à la main, où personne ne redemandait un pas au moteur
      entre la question et la réponse. Les deux se produisaient dès qu'un client bouclait sur
      `POST /advance` pendant qu'une question était ouverte :

      | Ce qui arrivait | Pourquoi | Où c'est corrigé |
      |---|---|---|
      | « *cannot suspend while … already has* » | `readyToResolve()` (339.1) ne regardait pas la suspension : l'item reste Finalized et les passes sont comptées, donc le moteur repartait résoudre le même item | `ChainProcess::readyToResolve()` `#pas-pendant-une-suspension` |
      | « *seat 0 does not hold Priority (nobody does)* » | le **Smart Pass** prenait une résolution suspendue pour une fenêtre de la 359.3.c et passait pour un siège humain — or 312.1.b n'accorde Priority à personne pendant une résolution | `RiftboundSeatOffer::smartPasses()` `#ni-la-419-3` |

      <a id="le-cout-de-base"></a>
      **ET ELLE A UN SECOND PRODUCTEUR DEPUIS LE 2026-08-26 — le COÛT DE BASE d'une capacité
      déclenchée** (383.3.b, task-39), qui est le premier à poser la question **avant** qu'une
      résolution ait commencé.

      ```
      383.3.b.   If a Triggered Ability contains a cost within instructions at the beginning of the
                 effect …, that cost is treated as the base cost of the Triggered Ability.
      383.3.b.1. The cost must be paid in order to finalize the Triggered Ability to the Chain.
      ```

      `Traveling Merchant` (« *When I move, discard 1, then draw 1* ») en est la carte : son
      `discard 1` n'est pas la première instruction de son effet, c'est le **coût** qu'il faut payer
      pour que sa capacité existe sur la Chain. L'item reste donc **Pending** pendant la question,
      là où une résolution suspendue laisse le sien **Finalized** — et c'est la seule chose que les
      deux arrêts ne partagent pas.

      **Rien d'autre n'a bougé, et c'est le résultat de forme** : même règle citée (422.1.a), même
      siège attendu (le contrôleur), même `detail` masqué (108.7), même action `choice:` — donc le
      glissé main → Trash de la 7b et le menu de la task-32 y répondent **sans une ligne de JS**.

      Quatre choses, et chacune est une façon de se tromper :

      - **la 422.4 et la 383.3.b.1 ne disent PAS la même chose sur une main trop petite**, et c'est
        l'écart à ne pas perdre : la 422.4 fait *ignorer* une instruction de défausse qu'une main ne
        peut pas honorer — donc la suite s'exécute —, la 383.3.b.1 fait **échouer la finalisation**.
        Un marchand qui bouge la main vide ne pioche pas : sa capacité quitte la Chain sans avoir
        résolu. La borne est un `min()` là-bas et une **comparaison** ici ;
      - **le plateau porte LEQUEL des deux arrêts est ouvert** — schéma **1.23**, `SuspensionStage`.
        Sans lui, une partie reprise sur un coût de base reprendrait une résolution qui n'a jamais
        commencé, c'est-à-dire ferait piocher le marchand **sans que sa capacité soit finalisée** ;
      - **un coût de base ne se compte pas dans `awaitsController`**, et c'est pour ça que
        `ChainItem` n'a pas bougé : le champ dit qu'un joueur a des **étapes de jeu** à accomplir
        (404, une activation qu'il a déclarée et qu'il peut reprendre par la 358.5) ; personne n'a
        « joué » une capacité déclenchée, donc il n'y a rien à défaire. Ce qui fait attendre le
        siège est la **suspension**, que `awaitedSeat()` lit déjà en premier ;
      - **le Smart Pass ne répond pas à sa place** : `smartPasses()` refuse toute suspension **et**
        tout item Pending, donc les deux gardes de `#ni-la-419-3` couvrent ce cas sans ligne neuve.

      **Mesuré** : quatre cartes entrent (`Traveling Merchant`, `Undercover Agent`,
      `Evershade Stalker`, `Doran's Ring`), et un siège CPU paie le coût **40 fois sur 30 parties**
      avec `first_card_in_hand` (`#duree-cpu-39`). Les autres genres de coût sont refusés par leur
      nom, et les « *you may* » de la 383.3.a restent **hors périmètre** (⚖️ n°1, option B) sous
      `cost_gated:optional` — 71 nœuds sur 80.

      <a id="le-cout-optionnel"></a>
      **✅ ET LE « *you may* » A SON PRODUCTEUR DEPUIS LE 2026-08-31 — 383.3.a, task-52 tranche 1**,
      c'est-à-dire ce que le ⚖️ n°1 de la task-39 avait explicitement laissé pour plus tard. C'est
      la **quatrième** source de suspension et la **troisième** de l'attente `pay`, et rien n'a été
      inventé pour elle :

      ```
      383.3.a.   If a Triggered Ability contains an optional cost within instructions at the
                 beginning of the effect …, the controller chooses whether to pay that cost.
      383.3.a.2. If they decline …, the Triggered Ability is removed from the chain and is
                 considered to have not triggered.
      ```

      **AUCUN dixième `AwaitingKind`** (⚖️ n°1 de la task-52) : la question est servie par l'attente
      **`pay`** — même genre, même `detail` `{energy, power}`, mêmes `add:` de la 444.2.c — plus
      **deux actions** dans la même offre, `basecost:pay:{instance}` (383.3.a, offerte seulement si
      le pool couvre) et `basecost:decline:{instance}` (383.3.a.2, **toujours** offerte). C'est le
      mouvement que la task-39 avait fait pour `choice` et la task-40 pour `target`.

      Quatre choses, et chacune est une façon de se tromper :

      - **un optionnel ne s'auto-répond JAMAIS** (⚖️ n°3) : le « le pool couvre → le moteur paie
        sans insérer de pas » de la 444 ne vaut pas ici, parce que payer sans demander déciderait
        **oui** à la place du contrôleur. L'attente se pose même à coût couvert
        (`PlayCard::openOptionalBaseCost()` `#toujours-ouvert`) ;
      - **décliner n'est PAS un `unplay:`** : la 444.2.a défait un **acte de jeu** (358.5), or
        personne n'a joué cette capacité — la 383.3 l'a posée toute seule. La sortie applique la
        383.3.a.2 par `withdrawPendingAbility()`, écrit depuis la task-40 tranche 3 ;
      - **le plateau porte LEQUEL des quatre arrêts est ouvert** — schéma **1.27**,
        `SuspensionStage::OptionalCost`. Sans lui, une partie reprise ici verrait
        `pendingAbility()` finaliser **gratuitement** une capacité dont personne n'a dit s'il la
        payait ;
      - **la politique CPU est l'aveu `declines_optional_costs`**, livrée dans le même commit que
        le chemin humain. C'est la **seule** politique du profil que `policyFor()` ne rende pas :
        cette fonction associe UNE politique à un genre, et `Pay` en a déjà une (444,
        `most_runes_ready`) — les deux répondent sous ce genre sans répondre à la même question
        ({@see OptionalCostPolicy} `#une-seconde-question-sous-pay`).

      **Mesuré** : `cost_gated:optional` **22 → 0**, remplacé par **14** cartes sous sept lignes
      nommées, **6** refusées plus profond et **2** entrantes — somme close. 19 / 142 / 1 019 →
      **19 / 144 / 1 017**, listes de corpus 74/81 → **76/83** (l'écart reste 7 pour la treizième
      fois). Détail : `#le-cout-optionnel-remesure`.
- [x] `order_triggers` (**382**, et la 383.3.d qui en est la sous-règle) — **producteur écrit par
      la tranche 2b de la task-40** (2026-08-26), et c'était **la dernière des neuf valeurs de ce
      vocabulaire à n'en avoir aucun**. Les neuf attentes ont désormais un producteur *et* un
      répondeur, ce que `SeatDecisionContractTest` `#plus-aucune-orpheline` affirme au lieu de le
      laisser deviner.

      **Ce qu'il a fallu n'est pas un TRI mais un INSTANT.** `RiftboundTriggerDetector::detect()`
      détectait et plaçait dans le même geste, donc il n'existait aucun moment où une capacité soit
      **partie** sans être **sur la Chain** — et c'est exactement ce moment que la 383.3.d décrit
      (« *the player that controls the Abilities selects the order to **place them on the
      Chain*** »). Les deux gestes sont séparés : `collect()` rend ce qui est parti dans l'ordre de
      la 383.3.d.1, `place()` pose ce qui n'a rien à choisir et **s'arrête** devant un lot de
      plusieurs, `resume()` réordonne et place en entier.

      **L'ordre d'avant n'a pas disparu, il est devenu un DÉFAUT nommé** : celui que `collect()`
      produit, celui que l'offre présente en premier, et celui que la politique CPU reprend.

      Les deux moitiés dans le même commit : le chemin humain (`order:{rangs}`, la grammaire de
      `declared:0,2` de la 117.1 — une **permutation** et non une désignation) et la politique CPU
      **`offer_order`**, dont le nom est un aveu et non une stratégie (`OfferOrderPolicy` `#aveu`).

      **C'est l'aveu le plus vérifiable des huit**, et c'est ce qui le distingue : il prend le
      premier ordre offert, c'est-à-dire **exactement** ce que le moteur faisait seul — donc la
      remesure CPU vs CPU **mesure** qu'il ne déplace rien, au lieu de le promettre
      (`#duree-cpu-40-2`).

      **UN LOT D'UNE SEULE CAPACITÉ NE POSE AUCUNE QUESTION** (`PendingTriggers`
      `#pas-de-question-a-un`) : la 383.3.d fait choisir un **ordre**, et un ordre d'un élément n'en
      est pas un — même arbitrage que la 444 quand le pool couvre et que la 355.10.d.2 sur une cible
      unique. Deux sièges sont servis l'un après l'autre, dans l'ordre de la 383.3.d.1.

      **Le plateau porte la file — schéma 1.24**, et rien ne la redérive : ces capacités ne sont pas
      sur la Chain (325, c'est ce qu'on ordonne), et le **fait** qui les a fait partir vit dans une
      file que `detect()` vient de vider et que rien ne sérialise. Une partie reprise sans ce champ
      perdrait les déclenchements **en silence**.

      **La forme servie**, et le contrat complet est dans `.agent/routing.md` :
      `awaiting.detail` = `{triggers: [{rank, event, abilityIndex, section, source}]}`, `source`
      dans la forme de la 7a, **aucune clef `id`** — le navigateur compose. Servi aux **deux**
      sièges : ce qui a déclenché est public (328), à l'inverse du `detail` de la 422.1.a.

      **Des RANGS et non des `instanceId`**, et c'est une règle plutôt qu'une commodité : la 808.2.a
      décrit **deux Deathknell d'un même permanent**, donc un identifiant d'instance ne
      distinguerait pas les deux entrées à ordonner.

      **Le chemin HUMAIN côté navigateur n'est PAS écrit**, et c'est nommé : aucune ligne de JS dans
      cette tranche. Ce que le front devra composer est `order:{rangs}` depuis les `rank` servis, sur
      le modèle exact de la modale de Mulligan.
- [x] Les **modes à puces de la 355.3** — écrits, et c'est la **troisième source** de l'attente
      `choice`, qui retrouve ici sa règle d'origine. Le contrôleur d'un item **Pending** tranche une
      liste à puces avant tout ciblage : `SuspensionStage::Mode` (cinquième arrêt, schéma **1.30**)
      se lit **avant** `Target`, parce qu'un mode décide *quelles instructions existent*. Le rang
      retenu vit dans `ChainItem::$choices` (355.15) et rien de l'effet n'est stocké — une
      compilation reste une fonction pure de (`cardId`, choix figés). L'action est
      `mode:{stepIndex}:{rank}` et pas `choice:`, qui porte déjà une **instance**. La politique CPU
      est l'aveu `first_mode`, hors de `policyFor()` — le genre `Choice` porte deux questions.
      Forme servie et masquage : `.agent/routing.md`. Mesures et écarts :
      `docs/tasks/task-58-les-choix-de-letape-2.md`.

**Pourquoi `reaction` est arrivée avec les sorts et pas avant — à lire une fois pour ne pas le
réimplémenter de travers.** La 337.2 fait résoudre un **Unit** ou un **Gear** *dès sa finalisation* :
les étapes 2 (Execute) et 3 (Pass) de la FEPR sont sautées, personne ne reçoit Priority, et jouer
une unité **est un seul pas**. La 359.2 le dit depuis l'autre bout — « *A Permanent leaves the Chain
and becomes a Game Object* ». La fenêtre appartient aux **sorts**, et c'est pour ça qu'elle n'a pas
pu naître une tranche plus tôt.

**Un défaut que ce producteur a révélé, et qu'il faut ne pas reperdre** :
`RiftboundTurnEngine::outstanding()` lisait « un item est **Pending** » là où la 336 et la 310.2
disent « une **Chain existe** ». Les deux réponses coïncidaient tant qu'un permanent résolvait dans
son propre pas ; avec un sort qui reste Finalized pendant la fenêtre, elles divergent, et un
`[Reaction]` joué sur le tour adverse (813.1.c.1) aurait laissé ce tour piocher sa carte en plein
état Closed — sans que rien ne plante.

La dernière suppose l'ordre des déclenchements d'un même siège (383.3.d), dont **aucune paire
n'existe au corpus** — ce n'est donc plus `LayersResolver` qui manque mais une carte qui pose la
question. Une valeur sans producteur **lève** plutôt que de figurer dans un `match` qui ne
s'exécute jamais. L'attente `choice`, elle, porte **trois** questions et cite la règle de celle qui
est ouverte : la 422.1.a (une carte de la main), la 383.3.b (un coût de base) et la 355.3 (un mode). `AwaitingKindProducerTest`
vérifie les deux sens depuis la task-04 — le test que `producers()` annonçait sans qu'il existe, et
dont l'absence avait laissé `pay` dériver hors de la liste pendant toute une tranche.

- [ ] **L'OFFRE** au-delà de la 117, de la 305, de la 164.2 et de la **353** — cette entrée
      s'intitulait `legalActions` du nom du champ qui la sérialisait, et il a été retiré le
      2026-08-20 (`#plus-de-legalactions`) sans que ce qu'elle décrit ne bouge d'une carte. Ce que la 353 offre
      est borné par ce que le moteur sait **exécuter** (340.1, `RiftboundEffectCompiler`) et non plus
      par « la carte n'a aucune capacité » : **douze cartes compilent un effet** sur 1 180, dont neuf
      sorts depuis la task-16 — sept qui **ciblent** (`Falling Comet`, `Falling Star`, `Final Spark`,
      `Hextech Ray`, `Icathian Rain`, `Incinerate`, `Void Seeker`), deux qui **tuent** (`Vengeance`,
      `Blast of Power`), plus les trois qui piochent (`Progress Day`, `Premonition`,
      `Consult the Past`). À côté, **61 cartes sont exécutables sans rien exécuter** — 35 avant le
      2026-08-16, et **26 de plus** depuis que le grain d'un refus est l'action (`#grain-action`) :
      les unités jouables (`Shipyard Skulker`, `Vanguard Sergeant`, `Playful Phantom`, `Mega-Mech`,
      `Mountain Drake`, `Pakaa Cub`, `Cloud Drake`, `Yordle Explorer`, `Watchful Sentry`,
      `Traveling Merchant` et les onze autres) et le reste du plateau.

      **Ces deux nombres valent 12 et 57 depuis le 2026-08-24** : quatre cartes ont quitté la
      seconde colonne en retournant au refus, et aucune n'est entrée dans la première — le handler
      `discard` de la tranche 7b n'ouvre aucune carte du corpus (`#7b-sans-carte`, `#7b-remesure`).

      > Remesure : [.agent/mesures.md#assault-shield-remesure](../.agent/mesures.md#assault-shield-remesure)
      > — et les vingt et une remesures de couverture qui la suivent, jusqu'à
      > `#duree-cpu-43-3` (déménagées le 2026-09-02).

      <a id="liste-jouable-plateau"></a>
      **ATTENTION — depuis la task-16, « la liste jouable » n'est plus une fonction du seul
      corpus.** La 355.8 exige qu'une cible légale existe pour poser la carte sur la Chain, donc un
      sort ciblé est **injouable sur un plateau vide** et jouable dès qu'une unité s'y trouve. La
      question « combien de cartes le moteur sait-il jouer ? » a maintenant deux réponses, et c'est
      leur **écart** qui est la mesure :

      | Plateau | Cartes offertes depuis la main |
      |---|---|
      | vide | **29** — vingt-six unités et les trois sorts qui piochent |
      | une unité à un Battlefield | **35** — plus `Falling Comet`, `Incinerate`, `Final Spark`, `Discipline`, `Moonlight Affliction`, `Cleave` |

      > **CES DEUX CHIFFRES SONT DATÉS DU 2026-08-25 AU MATIN, et ils ont bougé QUATRE fois depuis.**
      > La task-37 les a fait **descendre** à **21 / 27** en rendant le marchand et ses sept
      > compagnes injouables (`#move-completed-remesure`), la task-39 les a fait **remonter** à
      > **24 / 30** le 2026-08-26 (`Traveling Merchant`, `Evershade Stalker`, `Stellacorn Herder`),
      > la **task-38 les a DOUBLÉS le même jour — 48 / 54** (`#le-gear-entre`), et la **task-35 a
      > rendu son second `+1` à `En Garde` — 48 / 55** (`#en-garde-revient`), et la **task-40 leur
      > ajoute `Scrapheap` — 49 / 56** (`#le-logic-or-fait-entrer-une-carte`). L'**écart reste 6**
      > dans les quatre premiers relevés parce qu'aucune des cartes qui bougeaient ne ciblait ; il
      > passe à **7** au cinquième, parce que celle-là cible, et il y **reste** au sixième pour la
      > raison inverse — une écoutante ne vise rien.
      > **⚠️ ET LA TRANCHE 3 DE LA TASK-40 LES DÉPLACE DE CINQ CHACUNE — 54 / 61**, l'écart restant
      > à **7** : les cinq entrantes que le balayage peut payer ne ciblent pas depuis une main (leur
      > cible est celle d'une **capacité**, choisie une fois la carte posée), donc elles entrent des
      > deux côtés. C'est la septième fois que l'écart survit à un mouvement, et la première où il y
      > survit parce que ce qui cible n'est pas la carte.
      >
      > **⚠️ ET LA TRANCHE 2 DE LA TASK-42 LES DÉPLACE DE QUATRE CHACUNE — 70 / 77**, l'écart restant
      > à **7** pour la DIXIÈME fois. Sept cartes entrent (`#deflect-remesure`) et **quatre** y
      > arrivent : `Rengar, Unseen` (×2) demande 3 Energy + 1 Power **Chaos** que les runes Mind du
      > balayage ne produisent pas — le motif du paiement pour la onzième fois — et `Bird` (unl-t02)
      > est un **token**, qu'aucune main ne tient (179). L'écart survit parce que porter `[Deflect]`
      > ne fait pas **cibler** : ça fait coûter à qui cible, ce qui est la première fois qu'une
      > entrante de ce dossier bouge un compte sans toucher au sien.
      >
      > **⚠️ ET LA TRANCHE 1 DE LA TASK-42 LES DÉPLACE DE SIX CHACUNE — 66 / 73**, l'écart restant
      > à **7** pour la NEUVIÈME fois. **La mesure de fin de la task se trompait sur le motif** : elle
      > annonçait qu'elles bougeraient parce qu'« *un `[Accelerate]` à Power Fury ne se paie pas avec
      > des runes Mind* ». Les six entrantes ont un coût imprimé en **Energy seule**, que les runes
      > Mind produisent (164.2.a) — le Power Fury de la 805.1.a.1 ne décide pas de la **jouabilité**
      > d'une carte, il décide de l'existence de sa **seconde forme**, ce que ces deux listes ne
      > comptent pas. Ce qu'il retire est mesuré ailleurs (`RiftboundPlayableCardsTest`
      > `#la-forme-acceleree-nest-pas-offerte`).
      >
      > **⚠️ ET LA TRANCHE 3 DE LA TASK-41 LES DÉPLACE DE SIX CHACUNE — 60 / 67**, l'écart restant à
      > **7** pour la huitième fois : ni un `[Empower]` (827, une capacité **activée**) ni une
      > Empowered Ability (828, une **passive**) ne cible à la pose, donc les six entrent des deux
      > côtés. La septième entrante — `Brutal Hunter` (ven-070-166) — est dehors pour le motif du
      > **paiement**, 3 Energy + 1 Power **Body** contre des runes Mind, pour la dixième fois
      > (`#empowered-ability-remesure`).
      >
      > <a id="quatre-entrent-et-les-listes-ne-bougent-pas"></a>
      > **⚠️ ET LA TRANCHE 2 DE LA TASK-40 FAIT ENTRER QUATRE CARTES SANS LES DÉPLACER D'UN CRAN —
      > 49 / 56 au chiffre près**, ce qui n'était jamais arrivé avec autant d'entrantes. Les quatre
      > sont dehors pour **quatre raisons différentes**, mesurées : `Glorious Executioner` ×2 est une
      > **Legend** (107.4.d, aucune main ne la tient), `Zaun Warrens` est un **Battlefield** (le
      > montage le pose), et `Nidalee, Cat Form` est une unité à 3 Energy **+ 1 Power Body** que les
      > runes Mind du balayage ne produisent pas (164.2.b) — le motif du paiement, pour la septième
      > fois. C'est la distinction que ce bloc énonce depuis la task-16, vérifiée une troisième fois
      > après `#activees-couts-remesure` et `#le-gear-entre`.

      <a id="le-gear-entre"></a>
      **⚠️ ET LA PLUS GROSSE ENTRÉE JAMAIS MESURÉE ICI EST CELLE DU 2026-08-26 — les GEAR
      (task-38), de 24 à 48.** Ce n'est ni un émetteur, ni un applicateur, ni un artefact réparé :
      c'est une **classification**. `RiftboundPlayableCards::kindOf()` ne connaissait que `unit` et
      `spell`, donc **aucun des 115 Gear du corpus** n'était offert depuis une main, alors que la
      337.2 les met dans la même phrase que l'unité (« *a **Unit, Gear,** or an ability that Adds…
      resolves immediately* ») et que la 359.2.d dit où ils arrivent.

      | | task-39 | task-38 |
      |---|---|---|
      | liste jouable, plateau vide | 24 | **48** |
      | liste jouable, une unité au Battlefield | 30 | **54** |
      | ÉCART entre les deux | 6 | **6** |
      | `riftbound:effects:coverage` | 18 / 89 / 1 073 | **18 / 89 / 1 073** |

      **VINGT-QUATRE Gear entrent, sur les 27 qui compilent.** Les trois absentes le sont pour le
      motif du **paiement** et jamais du type — `Poro Snax` (1 Energy + 1 Power **Calm**),
      `Heart of Dark Ice` (3 + 1 Calm) et `Sacred Shears` (2 + 1 **Order**) demandent un Power d'un
      domaine que les runes **Mind** du balayage ne produisent pas (164.2.b). C'est le motif des six
      sorts ciblés absents (`#trois-et-pas-sept`), pour la sixième fois.

      **`riftbound:effects:coverage` NE BOUGE PAS D'UN CHIFFRE, et c'est exact plutôt qu'étonnant** :
      elle compte des **compilations**, qui ne dépendent d'aucun plateau ni d'aucune main. Les 27
      Gear qui compilent y étaient déjà — 25 sont entrés avec le handler `attach` de la task-30
      (`#attach-remesure`), deux avec la task-39 —, et ce que la task-38 change est qu'un siège peut
      enfin les **jouer**. C'est la distinction que ce bloc énonce depuis la task-16, et c'est la
      seconde fois qu'une tranche la rend spectaculaire après `#activees-couts-remesure`, dans
      l'autre sens : là, huit cartes entraient dans la couverture sans toucher aux listes **parce
      que** c'étaient des Legends et des Gear ; ici, vingt-quatre entrent dans les listes sans
      toucher à la couverture, et ce sont **les mêmes Gear**.

      **Les 88 autres Gear restent refusés par leur TEXTE**, groupés par motif :
      `unsupported_ability` 24, `unsupported_effect` 21, `unsupported_keyword` 11 (dont les quatre
      `[Quick-Draw]` de la 819, `MightKeyword` ne l'appliquant pas), `unsupported_node` 10,
      `unsupported_trigger` 9, `unemitted_event` 8, `trigger_subject_unknown` 3,
      `targeting_effect` 2. Un Gear n'entre donc pas « parce que c'est un Gear » — il entre par la
      porte de tout le monde, la 340.1.

      <a id="la-seule-unite-gear"></a>
      **UNE carte du corpus est `unit` ET `gear`** — `Patched Porobot` (ven-058-166), mesurée avant
      d'écrire une ligne : 1 sur 1 180. Les deux règles qui la concernent disent « *Non-Unit Gear* »
      en toutes lettres (359.2.d pour l'entrée, 149.3 pour le rappel), donc les deux lecteurs
      demandent `unit` **d'abord** et `gear` ensuite — l'ordre du règlement, pas une préférence. Les
      écrire dans l'autre sens la ferait entrer prête et sans choix de Location, deux fautes pour un
      `in_array` inversé. Elle est refusée aujourd'hui par son texte, et un test daté vérifie
      qu'elle tombe bien à la couche du **texte** et non à celle de la sorte de Chain Item.

      <a id="le-type-decide-enfin"></a>
      **ET LE POINT QUE LE CADRAGE DEMANDAIT DE VÉRIFIER EST VÉRIFIÉ, positivement** : « *un Gear
      peut-il être ciblé par les sorts qui « kill a unit » ?* ». Non — et par « kill a gear », oui.
      `TargetRequirement::$cardTypeIds` existe depuis la task-16 et `RiftboundTargetView::admits()`
      le lit depuis le même jour, mais **aucun Gear ne pouvait être sur le Board**, donc la branche
      n'avait jamais été exercée par autre chose qu'une unité. Elle l'est depuis, et le corpus
      distingue réellement : **9** cartes portent un `kill` à `["gear"]` (`Thermo Beam`,
      `Acceptable Losses`, `Salvage`…), **22** à `["unit"]`, et **une** les deux (`Decree of Unity`,
      ven-131-166). Aucune ligne n'a été écrite pour ça — c'est une vérification, pas un travail.

      **Les deux lignes ont gagné `Inferna` et `Soulspinner` le 2026-08-25** avec Ambush (task-28,
      tranche 2), et l'écart entre elles **reste 6** : une unité à `[Ambush]` ne cible rien, donc
      elle entre des deux côtés — exactement comme `Laurent Bladekeeper` la tranche d'avant. C'est
      la troisième fois de suite qu'un mot-clef de **permission** grandit les deux listes sans
      toucher à leur différence, et c'est ce qui distingue une permission d'un ciblage.

      **Les DEUX lignes ont gagné `Laurent Bladekeeper` (sfd-096-221) le 2026-08-25** avec Ganking
      (task-28, tranche 1), et l'écart entre elles **retombe donc de 7 à 6** : une unité à `[Ganking]`
      nu ne cible rien, donc elle entre des deux côtés. Les deux autres cartes que la tranche ouvre
      n'y sont ni l'une ni l'autre, et le motif est le **paiement** — `Nocturne, Horrifying`
      (4 Energy + 1 Power **Chaos**) et `Vault Breaker` (1 Energy + 1 Power **Fury**) demandent un
      domaine que les runes **Mind** de ce balayage ne produisent pas (164.2.b), le même motif que
      les six sorts ciblés absents (`#trois-et-pas-sept`).

      **Les deux lignes ont PERDU deux cartes le 2026-08-25 au soir** (elles valaient 28 et 35) : les
      deux `Fiora, Worthy` sont retournées au refus avec l'émetteur `became_mighty`
      (`#became-mighty-remesure`). L'écart entre les deux lignes, lui, reste **7** — rien de ce que
      la task-25 déplace ne cible.

      **La SECONDE ligne a gagné une carte de plus à la tranche 4** (34 → 35) et la première n'a
      toujours pas bougé : `Cleave` accorde un mot-clef **à une cible** (355.8), donc elle suit
      exactement le sort des cinq `modifier` de la tranche 2 — l'écart entre les deux listes passe
      de 6 à **7**, et c'est la quatrième fois qu'il grandit sans que la 355.8 change d'une ligne.

      **La SECONDE ligne a gagné trois cartes le 2026-08-25 au soir** (elle valait 31), et la
      première **n'a pas bougé** : les cinq sorts de la tranche 2 ciblent tous, donc aucun n'est
      jouable sur un plateau vide. C'est la troisième fois que l'écart entre les deux lignes est la
      mesure, et la première où il grandit sans qu'une règle de ciblage change — ce qui a changé est
      **ce qu'on peut demander à une cible une fois choisie**.

      **L'écart est passé de 3 à 6, et sa composition dit une autre chose** : deux des six sorts
      seulement portent « *at a battlefield* » (355.10.b) — `Falling Comet` et `Incinerate`. Les
      quatre autres disent « *a unit* » tout court, donc une unité à la **Base** leur suffit
      (355.9.a.1), ce que `RiftboundPlayableCardsTest` affirme désormais dans les deux sens. Les
      deux `modifier` restants (`Primal Strength`, `Punch First`) sont absents pour le motif du
      **paiement** et non du ciblage : ils demandent un Power d'un domaine que les runes Mind du
      balayage ne produisent pas.

      **Les deux lignes ont GAGNÉ six cartes le 2026-08-25** (elles valaient 22 et 25) — les six
      porteurs d'`[Assault X]` ou de `[Shield X]` que le balayage peut payer
      (`#assault-shield-remesure`). Les **deux** autres cartes ouvertes par la tranche n'y entrent
      pas et relèvent du même motif que les sorts ci-dessous : `Zephyr Sage` et `Garen, Rugged`
      coûtent 6 Energy **+ 1 Power** d'un domaine que les runes Mind du balayage ne produisent pas.

      **Les deux lignes avaient PERDU deux cartes le 2026-08-24** (elles valaient 24 et 27), et
      c'était le mouvement que `#grain-action` annonçait comme le seul dont une baisse soit une bonne
      nouvelle : `Flame Chompers` et `Mask Mother` écoutaient `card_discarded`, la tranche 7b lui a
      donné un émetteur, et leur déclencheur n'est plus inerte (`#7b-remesure`).

      Les quatre sorts ciblés qui manquent à la seconde ligne relèvent du **paiement** et non du
      ciblage : le balayage n'a que des runes Mind, et ils demandent un Power d'un autre domaine.
      `RiftboundPlayableCardsTest` verrouille les deux listes ; `riftbound:effects:coverage` compte
      les douze compilations, qui ne dépendent d'aucun plateau.

      **Les deux lignes ont gagné douze cartes le 2026-08-16** (elles valaient 12 et 15), et pas par
      un producteur de plus : par la décision qui pose un refus sur l'action et non sur la carte
      (`#grain-action`). **C'est le seul gain de cette liste qui puisse être REPRIS** — les douze
      premières le sont parce que le moteur sait faire quelque chose, ces douze-là parce qu'il ne
      sait *rien* faire du fait qu'elles écoutent. La task-18 les refermera en partie.

      **Et la 355.10.b fait de cette tranche une dépendante de la task-06** : « at a battlefield »
      est une **restriction** sur la cible (355.10.b l'écrit mot pour mot), donc une unité qui n'est
      qu'à la Base ne satisfait pas les sorts qui la portent. Sans `Battlefield::$units`, le
      producteur de la 355.8 n'aurait presque rien ouvert.

      **Écouter n'est pas être jouable, et deux cartes le montrent** : `Grove of the God-Willow` (un
      battlefield) et `Lady of Luminosity - Starter` (une Legend) font partir leur capacité sans
      jamais passer par une main — le montage les a posées. Le garde qui les tient n'est donc pas
      `RiftboundPlayableCards` mais `RiftboundEffectCompiler::listeners()`, qui compte **cinq**
      cartes — inchangé par la task-16, qui a au contraire **resserré** l'écoute : une capacité
      déclenchée qui **cible** refuse désormais la carte entière (355.5.b,
      `RiftboundEffectCompiler` `#cible-capacite`), faute d'un producteur pour le choix qu'elle
      demanderait. Deux unités seraient sinon devenues jouables avec une capacité qui ne partirait
      jamais.


      <a id="cible-capacite-datee"></a>
      **⚠️ CE RESSERREMENT A ÉTÉ LEVÉ LE 2026-08-27 — task-40, tranche 3.** La 355.5.b a son
      producteur, donc une capacité déclenchée qui **cible** ne refuse plus sa carte :
      `assertNoTarget()` a disparu de ses **trois** sites (`compileAbility()`, `listeners()`,
      `fromAbilities()`), et le refus reste quand même — parce qu'il était **déjà posé plus tôt**.
      `requirement()` refuse `each`, `up_to`, une `reference` et chaque `filter` qu'il ne sait pas
      lire, sous un détail plus précis que ne l'était `triggered:{effet}`.

      **Mesuré** : les cinq lignes `targeting_effect: triggered:*` (8 capacités) tombent à **zéro**,
      `targeting_effect` 63 → **47**, et **aucune** carte ne devient jouable sans l'être. L'anchor
      `#cible-capacite` reste en commentaire du site où le moment est désormais servi : il racontait
      pourquoi une capacité qui cible refusait sa carte entière, et c'est ce raisonnement qui
      décidera de la prochaine forme qu'on ouvrira. Détail : `#cible-declenchee-remesure`.
      **Et `Watchful Sentry` est la première à être les deux à la fois, dans deux sens du mot
      « jouer »** : elle se joue depuis la main (353) et sa capacité part quand elle **meurt**
      (808) — donc, à la différence des huit autres unités, ce qu'elle exécute n'arrive jamais
      pendant le pas qui la joue.

      **Le chiffre est mesuré deux fois et jamais déclaré** : `riftbound:effects:coverage`
      (`make effects-coverage`) le recalcule sur tout le corpus, et
      `RiftboundPlayableCardsTest::test_the_corpus_yields_exactly_this_playable_list` le verrouille.
      Ce second test est neuf, et son absence était un défaut : la task-03 affirmait mesurer « cinq
      unités » avec un test qui tenait une main de cinq cartes choisies — il prouvait qu'elles
      étaient offertes, jamais qu'aucune sixième n'existait, et il est resté vert quand une sixième
      est entrée.

      Écarté nommément, avec ce que la couverture en compte :
      - **`[Hidden]` n'est plus un motif d'exclusion, et c'est une décision (Raulnet, 2026-08-13).**
        La 811.3 est explicite : « *Instead of being hidden, a card with Hidden may be played for
        its cost as normal, at its normal timing with no restrictions on targeting.* » Le mot-clef
        est donc **ignoré** et la carte reste jouable normalement — ce qui a fait entrer `Pakaa Cub`.
        **Ce qui reste à écrire est la mécanique elle-même** : l'action discrétionnaire **Hide**
        (811.1.c, payer pour cacher une carte face cachée à un battlefield contrôlé), le fait qu'une
        carte cachée gagne `[Reaction]` (811.6), et les restrictions de la 811.1.d quand elle est
        jouée *depuis* la face cachée — un permanent caché doit entrer à CE battlefield (811.1.d.1),
        et les cibles d'un sort caché s'y limitent (811.1.d.2). **La seconde moitié de ce qui le
        débloquait est tombée** : le producteur de la 355.8 existe depuis la task-16, donc la
        811.1.d.2 est désormais une restriction *écrivable* — elle se poserait sur la
        `TargetRequirement` que `RiftboundEffectCompiler` construit, à côté d'`atBattlefield` et pour
        la même raison de règle. Ne reste que la `FacedownZone` comme zone réellement peuplée. Ne
        pas l'oublier est le point de cette entrée — aujourd'hui le moteur offre *moins* que la
        règle, ce qui est sûr ; l'oublier ferait offrir une carte cachée sans ses restrictions, ce
        qui serait faux, et **le risque a grandi** puisqu'un sort qui cible est maintenant jouable ;
      - **trente-six unités qui ne portent que des mots-clefs** (une de moins qu'avant, `Pakaa Cub`
        étant partie). Les leurs agissent bel et bien à l'entrée — `accelerate` est un coût
        additionnel optionnel (355.1.a), `shield`, `temporary` et `ambush` changent ce qui arrive
        sur le plateau. Le critère est écrit et vérifié : un mot-clef **purement permissif**
        (n'ajoute que des façons ou des moments de jouer, rien à la résolution) est ignoré, les
        autres refusent la carte. `quick_draw` est le contre-exemple qui fixe le critère — la 819.1
        en fait un mot-clef Permissive **et** un Triggered Ability keyword ;
      - **230 sorts sur 233** (351.2), chacun sous un motif compté : `unsupported_ability` 740
        cartes (dont `triggered` 361, `activated` 159, `static` 131), `unsupported_keyword` 224,
        `unsupported_node` 97 (`choose` 32, `modifier` 24), `unsupported_effect` 62 (`kill` 13,
        `move` 11, `return` 10), **`targeting_effect` 24**. Cette dernière ligne **était** celle au
        meilleur rapport travail/gain, et la task-16 l'a encaissée : les quatre handlers concernés
        (`deal_damage`, `ready`, `exhaust`, `heal`) étaient déjà écrits et testés, et le producteur
        de la 355.8 les a rendus atteignables d'un coup — voir la mesure à jour plus bas ;
      - ~~**le Chosen Champion depuis la Champion Zone**~~ — **écrit (sous-tranche 5.1.4 de la
        task-19, 2026-08-19)**, et l'entrée disait vrai : c'était bien « même processus, autre zone
        d'origine », et rien d'autre ne manquait. `PlayCard::begin()` cherche la carte dans la main
        **puis** dans la Champion Zone (419.1.a, deux zones nommées et jamais une boucle sur toutes),
        l'offre balaie les deux dans le même ordre, et `ChainItem::$origin` porte la zone de départ
        (schéma **1.14**) — le champ que la reprise **relit** depuis la sous-tranche 5.1.5 pour
        rendre la carte d'où elle vient (358.5).

        **`RefusalCode::NotInHand` garde son nom et sa valeur** — vocabulaire fermé, miroité par le
        front — et cite désormais la 419.1.a. **Aucune des deux listes de corpus ne bouge** (24 et
        27) : elles mettent le corpus en main et la Champion Zone y est vide, ce qui est ce qui rend
        la mesure comparable. Mesuré : **295 unités Champion** au corpus, **8 cartes / 4 noms**
        exécutables (`Aphelios, Exalted` ×3, `Fiora, Worthy` ×2, `Hwei, Brooding Painter`,
        `Jinx, Rebel` ×2),
        et **2 decks sur 36** dont le Chosen Champion en fait partie — ni `Lux Proving Grounds` ni
        `Garen Proving Grounds`, d'où une remesure CPU vs CPU attendue à l'identique.

        **Le compte est de 6 cartes / 3 noms depuis le 2026-08-24** : les deux `Jinx, Rebel` sont
        sorties en retournant au refus (`#7b-remesure`), et les tests qui les nommaient prennent
        `Hwei, Brooding Painter` à leur place. Les deux listes de corpus, elles, ne bougent toujours
        pas **pour cette raison-là** — la Champion Zone y est vide.

        **Et de 7 cartes / 4 noms depuis le 2026-08-25** : `Garen, Rugged` (ogs-007-024) entre avec
        Assault et Shield (`#assault-shield-remesure`). Il est le premier Chosen Champion exécutable
        d'un deck de la paire de mesure, et c'est une des causes de ce que la remesure CPU vs CPU
        montre (`#duree-cpu-23`).

        **Puis de 5 cartes / 3 noms le même soir** (task-25) : les deux `Fiora, Worthy` sortent avec
        l'émetteur `became_mighty` (`#became-mighty-remesure`). C'est la seconde fois que ce compte
        **baisse**, et pour la même raison que la première — un déclencheur qui cesse d'être inerte
        rend sa carte au refus.

        **L'ORDRE est un aveu de plus et non une stratégie** : la main d'abord, donc
        `FirstPlayThenFirstMovePolicy` vide sa main avant de jouer son champion. Le nom en portait
        déjà trois, il en porte quatre.

        Restent dehors, et pour la raison du « *By default* » de la règle : le Trash d'`Immortal
        Phoenix` et la Facedown Zone d'une carte `[Hidden]` (811.1.d), qui ne s'ouvrent que par un
        texte de carte et avec leurs restrictions propres — `fromOrigin()` doit rester une liste de
        **deux** zones ;
      - **les Deathknell ne sont plus écartés — la task-05 leur a donné leur émetteur.** Le
        `Cleanup` émet `permanent_killed` à sa sous-étape 323.4, **avant** le Kill de la 323.5, ce
        que la 808.1.d.2 exige mot pour mot, et le détecteur retrouve la carte morte par le
        *look-back* de la 808.1.d.3 (`GameEvent::looksBack()`). Les 26 cartes sont sorties d'
        `unemitted_event` (161 → 135), une seule est devenue exécutable — `Watchful Sentry`
        (ogn-096-298, « [Deathknell] — Draw 1 »), qui fait passer la liste jouable de **11 à 12** —
        et les vingt-cinq autres se sont fait refuser **plus profond**, sous des motifs plus
        précis : `unsupported_node` 154 → 171, `targeting_effect` 29 → 31, `trigger_subject_unknown`
        26 → 30. Le nombre total de refus descend de 1143 à 1142.

        **Ce que ça a coûté en plus, et qui appartenait à la task-04** : `reference.role: self`
        était refusé en bloc (`role:self ×10` avant la tranche, ×26 après l'émetteur), et c'est la
        grammaire même d'un Deathknell — la 808.1.c dit « *functionally short for "**When I** die,
        [Effect]"* ». Il est désormais accepté **uniquement accolé à `subject.object: self`**, la
        seule combinaison où « c'est arrivé à moi » et « c'est arrivé à mon contrôleur » disent la
        même chose, donc la seule que le détecteur puisse comparer sans une seconde façon de
        comparer. Les deux autres formes du corpus restent refusées et comptées : `self` avec
        `any/here` (3 capacités) demanderait de comparer une **localité** à un rôle, `self` avec un
        sujet `unrecorded` (4) est un trou de grammaire avant d'être une limite de moteur ;
      - ~~**le handler d'effet `kill`**~~ — **écrit par la task-16 (tranche 2)**, exactement quand
        son unique obstacle est tombé. La task-05 l'avait écarté en disant « ce qui le débloque :
        le producteur de la 355.8, et rien d'autre », et c'était juste : les cartes qui ordonnent un
        Kill **ciblent**.

        **Il n'est pas écrit deux fois**, ce qui était l'autre condition posée : `Game/Action/Kill`
        porte l'unique implémentation des deux causes de la 428.1.a — le Passif (428.1.a.2, une
        unité à Lethal Damage que le ménage emporte) et l'Actif (428.1.a.1, une Kill Instruction) —
        et le Cleanup y passe désormais au lieu de garder la sienne. Ce que le partage protège est
        la moitié qu'on perd sans s'en apercevoir : l'annonce de la 428.1.a.1.b, sans laquelle un
        Deathknell tué par un sort ne partirait **jamais**, en silence.

        **Une correction de fait au passage** : la task-05 affirmait que « les quinze cartes disent
        toutes *Kill a unit at a battlefield* ». C'est faux — le corpus porte 41 nœuds `kill`, dont
        des « *kill a gear* », des « *kill an enemy unit* » sans zone, des `each` et des `all`. La
        liste réellement ouverte est de **deux** cartes (`Vengeance`, `Blast of Power`) ;
      - **les 41 cartes bi-domaine à Power non nul** : le corpus normalisé ne dit pas si `power: 1`
        avec deux domaines veut dire « l'un ou l'autre » ou « un de chaque ». `CardCost::
        isRepresentable()` répond `false` et la carte n'est pas offerte plutôt que jouée sur une
        supposition. Ce qui le débloque est une lecture du coût imprimé, pas un choix dans le code ;
      - **le Power Universal** (163.2.b), qui paie n'importe quelle couleur : `PaymentSolver` l'écarte
        de ses sources plutôt que de le mal filtrer. Aucune carte du corpus n'en produit aujourd'hui ;
      - **les modificateurs de coût** (356.1 à 356.5 : remises, coûts additionnels) et les **coûts
        non standard** (357.2). Tous viennent du texte d'une carte, donc du CardAst : le compilateur
        les refuse nommément (`additional_cost` 54 cartes, `alternate_play_cost` 15).

        **⚠️ LA 356.2.b A SON PREMIER PRODUCTEUR DEPUIS LE 2026-08-27** — task-42, tranche 1 :
        `[Accelerate]` (805) est le premier **coût additionnel optionnel** que ce moteur sache
        déclarer, et le Total Cost de la 356 est calculé pour de bon dans `PlayCard::complete()`.
        Ce qui reste dehors est nommé et n'a pas bougé : la **356.2.a** (les obligatoires, dont
        `[Deflect]`, tranche 2), les **356.1 / 356.3 / 356.5**, la **356.4** (les remises, dont
        celles qu'un *autre* objet accorde) et les **coûts non standard sur une CARTE** (357.2 — la
        task-29 tranche 2 les a écrits pour une **capacité**, jamais pour une carte jouée) ;

        **⚠️ ET LES DEUX PRODUCTEURS DE LA 356.2 SONT LES SEULS, mesuré le 2026-08-29** (tranche 3) :
        `[Accelerate]` pour la 356.2.b et `[Deflect]` pour la 356.2.a.2, tous deux à montant écrit
        par la **règle**. Les **54 cartes** que les passives « *as an additional cost* » (356.2.a.1,
        356.2.b.1, 363) portent restent refusées, désormais sous **seize** lignes nommées — et ce
        qu'il faudrait pour chacune se lit dans `#la-356-2-na-aucun-occupant`. Le compte des coûts
        non standard sur une carte y est chiffré pour la première fois : **quinze** optionnels et
        **quatre** obligatoires, tous des coûts qui **posent une question** à l'étape 2 ;
      - **359.2.a/359.2.b** — « les passives deviennent actives, le texte s'exécute de haut en bas ».
        Toujours vraies par vacuité côté **permanents** : les six unités jouables n'ont aucun texte
        à exécuter. La 359.3.d, son équivalent pour les sorts, est écrite.
- [x] **Un siège CPU joue enfin des cartes — FERMÉ (task-07, 2026-08-15).** L'entrée disait « un
      siège CPU ne joue aucune carte » et son motif était l'absence de politique, pas une limite du
      moteur : la 353 était ouverte depuis la task-03, la 144 depuis la task-06, et la machine
      passait quand même. Le ⚖️ de la task-07 (Raulnet) a tranché — le profil par défaut `deck_plan`
      devient **actif** en Main Phase, avec une politique délibérément simple et **nommée pour ce
      qu'elle fait**.

      `FirstPlayThenFirstMovePolicy` (`first_play_then_first_move`) : la première carte offerte, puis
      la première unité offerte, puis on finit la phase. Les trois choix que le nom avoue sont
      arbitraires et déterministes, jamais des jugements — choisir *mieux* demanderait `CardScorer`
      et `HeuristicWeight`, et fabriquer ce jugement ici produirait la stratégie que rien ne mesure
      dont l'ancienne entrée se protégeait. **Ce qui a changé est le gardien, pas la règle** :
      l'aveu est passé de l'absence de politique au **nom** de la politique.

      L'ordre des genres est déclaré en donnée (`self::ORDER`) et il a un motif de règle : un Move
      suppose une unité sur une Location, et rien d'autre que la 353 ne l'y met (141.1.a.1, 359.2.c) ;
      et un Move peut **couper** la phase (450 → 323.9 → 335 gèle le tour, 144.1.c interdit la suite)
      là où jouer une carte ne le peut jamais. Les actions `[Add]` ne sont jamais prises : hors d'un
      paiement, elles remplissent un Rune Pool que la 316.3 videra.

      **Deux conséquences que la tranche a rendues vraies plutôt que promises :**

      - **`most_runes_ready` a enfin un producteur.** Écrite une tranche trop tôt par le contrat des
        deux moitiés et jamais atteinte, elle répond dès qu'une machine joue une carte payable de
        plusieurs façons (444). Le contrat se justifie tout seul : la moitié écrite d'avance n'a rien
        coûté et a évité qu'une partie se bloque le jour où l'autre est arrivée ;

        > **Elle a changé de PRODUCTEUR le 2026-08-17** (sous-tranche 5.1.1 de la task-19), et ce
        > qu'elle décide avec : une machine **tape ses runes puis pose sa carte**, comme un humain
        > le fera. La politique garde son nom et son classement — c'est son application qui bouge,
        > d'un rang de paiement (`pay:{n}`) vers les Commands de la 164.2 (`add:exhaust:`,
        > `add:recycle:`), une par pas et re-décidée à chaque pas.
        > Trois conséquences : `decided_by = most_runes_ready` s'écrit désormais avec
        > `kind = discretionary` (410.1) et non plus `pay`, chaque tap porte dans son `detail` la
        > carte qu'il paie (`paysFor`), et **l'attente `pay` comme `pay:{n}` sont devenues
        > inatteignables pour un siège CPU** — mesuré : **553 lignes `kind: pay` → 0** sur 30 parties.
        > Rien n'était supprimé pour autant : le chemin humain de la 444 est arrivé en 5.1.2, et
        > la 5.1.3 a retiré `RiftboundPaymentActions` **des deux côtés à la fois** (2026-08-18) —
        > y compris la branche CPU de la 444, qui n'est plus qu'un garde bruyant
        > (`RiftboundAdvanceSession` `#inatteignable`) ;
      - **`never_plays_a_card` a disparu, et il n'a aucun site restant.** Le critère est celui d'un
        aveu : on le retire quand ce qu'il avoue cesse d'être vrai. `only_legal_action` **reste**,
        borné au cas où il est exact — une seule action ouverte —, et il est devenu rare : toute rune
        sur une Base ouvre sa 164.2, donc il ne s'écrit plus qu'au premier tour d'un siège dont la
        Base est vide.

      **Écarté nommément, et c'est le seul écart de cette entrée** : le scénario rejouable ne peut
      pas être conduit par les politiques. La famille court **sans base de données** par construction
      (`GameScenarioRunner` `#cout-declare`) et une politique de Main Phase lit `RiftboundPlayableCards`,
      donc le corpus. Les deux moitiés sont couvertes autrement — la politique par
      `FirstPlayThenFirstMovePolicyTest`, le chemin complet par `GameSessionCpuPlaysTest` (une vraie
      partie, avancée par `POST /advance` et rien d'autre). Ce qui le débloquerait est un second
      runner à corpus, c'est-à-dire exactement la seconde façon de jouer un pas que cette famille
      existe pour éviter.

      **`pass_always`, elle, était atteinte avant** (task-04), et la différence mérite d'être
      lue : une machine ne jouait pas de carte, mais elle **répondait** à celles qu'on lui jouait. Un
      humain qui lance un sort contre un siège CPU ouvre la fenêtre de la 359.3.c, et la machine y
      passe Priority — un vrai pas, une vraie ligne de `session_decisions`. C'est la première
      politique du chantier à avoir été exercée par une partie réelle plutôt qu'écrite d'avance.
      Elle **reste** un aveu après la task-07, et c'est le critère appliqué : une machine ne sait
      toujours pas *choisir* une Reaction.

      **Et depuis la task-12, cette ligne dit enfin quelque chose.** Tant que la fenêtre n'offrait
      que le Pass, `alternatives` portait un seul élément et le journal ne pouvait pas distinguer
      « il n'avait pas le choix » de « il a choisi de ne rien faire » — une limite du moteur se
      lisait comme une absence d'option. La liste porte maintenant les cartes `[Reaction]` payables
      que la machine a **déclinées**, ce qui rend l'aveu mesurable : c'est le premier endroit du
      chantier où un comportement CPU est comparable à autre chose que lui-même. La décision
      elle-même n'a pas bougé — choisir *laquelle* jouer reste un profil d'IA, sans `CardScorer`.
- [x] `events[]` dans la réponse d'action — **résolu en n'existant pas.** `POST /advance` fait un
      pas et un seul, et chaque pas écrit son propre snapshot : la suite des états d'une partie
      *est* le flux que l'écran anime et que le replay rejouera. Il n'y a donc pas de seconde
      structure à écrire, ce qui était exactement la crainte. Le client redemande un pas tant qu'il
      en revient un — il donne le rythme, jamais la décision.

<a id="grain-action"></a>
### Le grain d'un refus est l'ACTION, jamais la carte — décision Raulnet du 2026-08-16

**La doctrine ne change pas, son grain change.** « Jamais silencieusement faux » reste le principe :
une carte ne doit pas être jouable en promettant un texte qui ne s'exécutera jamais, sans erreur et
sans trace. Ce qui était faux est d'en avoir tiré « donc la carte entière est refusée ». Le refus se
pose désormais sur **la plus petite action qui mentirait**.

Elle est née d'une partie : Raulnet a trouvé `Traveling Merchant` (ogn-185-298) injouable en partie
95. Or **jouer** cette unité ne ment sur rien — elle entre sur le Board (359.2.c), ce que ce moteur
fait depuis la task-03. Ce qui mentirait est de la laisser **bouger**, parce que le Move produirait
le fait de la 453 dont personne ne crie l'événement.

La classification est calculée, jamais devinée : `UnemittedEvent` est la table fermée des 31
événements que le corpus écoute et que `GameEvent` n'émet pas, chacun avec son producteur
(`EventProducer`) et sa règle. `UnemittedEventTest` la tient fermée **sur les artefacts** — pas
d'événement sans verdict, pas de verdict sans carte qui l'écoute.

| Cas | Ce que la table constate | Issue | Corpus |
|---|---|---|---|
| **1 — vacuité** | aucune action ni handler ne produit le fait (`stun` 423.2.a, `card_seen_while_looking`… toutes des Limited Actions sans handler) | la capacité est inerte, la carte redevient **jouable** | **5** capacités |
| ~~**2 — auto-produit**~~ | seul le Standard Move de l'unité **elle-même** produirait le fait, et le sujet du déclenchement est `self` | la carte était jouable et **son Move refusé** | **0 depuis le 2026-08-25** |
| | *(la neuvième du cas 1 est arrivée le 2026-08-25 : `Nocturne, Horrifying` (ogn-194-298) entre avec Ganking, et son `card_seen_while_looking` n'a aucun émetteur — `#ganking-remesure`)* | | |
| **3 — hétéro-produit** | le fait se produit et personne ne peut décliner ce qui le produit (Conquer 469.1, désignations 464.2.c, pioche 413.2.a…) | la carte **reste refusée** | 103 cartes |

**⚠️ L'EXEMPLE DE LA TROISIÈME LIGNE A CESSÉ D'EN ÊTRE UN LE 2026-08-26** (task-40, tranche 1) : les
**désignations 464.2.c** ont leur émetteur, donc elles ne sont plus un cas 3 mais un `GameEvent`
comme un autre. Le chiffre reste daté du 2026-08-16 et l'exemple est gardé parce qu'il était le plus
lisible des trois — « *on défend parce que l'adversaire attaque* » (464.2.c.1) reste la meilleure
phrase pour dire ce qu'un cas 3 constate, et elle n'a jamais été un motif de **silence** : ce qui
refusait la carte était l'absence de cri, pas la règle. Le compte à jour se lit sous
`#designations-remesure` — `unemitted_event` **102 → 80**.

**⚠️ ET `returned` A QUITTÉ CET EXEMPLE LE 2026-08-31** (task-53) : le handler `return` et son
émetteur sont écrits dans le même commit, donc le fait a un producteur et l'unique écoutante du
corpus (`Ripper's Bay`, unl-214-219) **retourne au refus**. Le compte de cette ligne descend de
**6 à 5** et l'exemple est retiré de la parenthèse plutôt que gardé barré — un cas 1 se juge sur
l'existence d'un **émetteur**, donc un événement qui en gagne un n'y a plus rien à faire. Détail :
`#returned-remesure`.

**ET `conquered` (469.1) A SUIVI LE MÊME JOUR** (tranche 2) : les **trois** exemples que cette ligne
citait ont désormais deux émetteurs sur trois, et il ne lui reste que la **pioche** (413.2.a). Ce
n'est pas un affaiblissement du cas — c'est ce qu'un cas 3 devient quand on l'écrit : le fait se
produit toujours et personne ne peut décliner ce qui le produit, seulement il est enfin **crié**.
`unemitted_event` **80 → 34** (`#conquered-remesure`).

<a id="le-cas-2-na-plus-dexemple"></a>
**⚠️ LE CAS 2 N'A PLUS AUCUN EXEMPLE DEPUIS LE 2026-08-25 (task-37), et la ligne est barrée plutôt
que retirée.** Son unique porteur était `move_completed` (453), qui a gagné son émetteur
(`GameEvent::MoveCompleted` `#le-cas-2`) : `EventProducer::OwnStandardMove`,
`RefusalCode::ListenerEventUnemitted`, `RiftboundMoveAction::assertMovable()` et le `continue` de
`RiftboundMoveView` sont partis **dans le même commit**, parce qu'un verdict et ce qui le paie ne se
retirent pas séparément.

Le paragraphe qui décrivait le mécanisme est gardé pour ce qu'il apprend :

> **Le cas 2 est le seul où une carte est jouable PARCE QU'une action lui est retirée.** Il a son
> code de refus nommé — `RefusalCode::ListenerEventUnemitted` —, posé à deux endroits qui lisent le
> même verdict : `RiftboundMoveView` n'offre pas le Move, `RiftboundMoveAction::assertMovable()` le
> refuse en nommant la carte et l'événement à qui contournerait la liste. Un siège CPU n'a rien à
> savoir : sa politique choisit dans la liste que l'offre construit.

**La DOCTRINE ne bouge pas d'un mot** — un refus se pose sur la plus petite action qui mentirait —
et le cas 2 reste une **issue possible** : le jour où un événement n'aura pour producteur qu'une
action discrétionnaire de son propre objet, il se réécrira. Ce qui a disparu est un exemple, pas une
règle, et `EventProducer` `#le-cas-2-est-vide` garde le raisonnement qui décidera du prochain.

**Ce que la dernière phrase du paragraphe promettait a été VÉRIFIÉ en le retirant** : la politique
CPU n'a pas eu une ligne à changer. Elle lit la même offre, l'offre a changé, et le siège bouge
désormais le marchand qu'il évitait — `GameSessionMoveCompletedTest` le constate sur une vraie
partie. C'est l'argument « la retenue est posée à l'offre et non chez chaque décideur » démontré par
sa levée plutôt que par sa pose.

**Mesuré (2026-08-16)** : les refus passent de **1 133 à 1 107**, `unemitted_event` de **136 à
103**, la liste jouable de **12 à 24** sur un plateau vide (15 → 27 avec une unité). Sept cartes ne
changent pas de camp mais de **motif** : leur déclencheur devient inerte et une *autre* capacité les
refuse (`unsupported_ability` 382 → 388, `trigger_subject_unknown` 30 → 31), ce qui est le
comportement voulu — un refus plus profond est un refus plus juste. Le cas 3 est inchangé, tête pour
tête.

**Ce compte n'a pas à descendre, il a à être RELU.** `riftbound:effects:coverage` compte désormais
les déclencheurs neutralisés dans une section à eux, et un `no_producer` est **daté du moteur qui le
porte** : le jour où un émetteur ou un handler naît, ces cartes redeviennent refusées et la liste
jouable raccourcit. C'est la seule ligne de ce document dont un chiffre qui **remonte** soit une
bonne nouvelle. La task-40 l'a fait le 2026-08-26 pour les deux désignations de Combat, et ce
compte-là n'a **pas** bougé (6) : leurs 65 écoutantes étaient refusées et le restent
(`#designations-sans-auditeur`).

> Remesure : [.agent/mesures.md#7b-remesure](../.agent/mesures.md#7b-remesure) — et les cinq
> remesures d'émetteur qui la suivent, jusqu'à `#cout-de-base-remesure` (déménagées le 2026-09-02).

### Les déclenchements ont été bloqués par la grammaire, pas par le moteur (task-04 tranche 2)

> **Refermé le 2026-08-13** : la grammaire a livré `TriggerNode.subject`, puis le moteur a repris.
> Cette section garde le diagnostic parce qu'il est la meilleure illustration du piège que
> `docs/CARDAST.md` décrit — structurellement valide, sémantiquement faux, invisible aux trois
> rapports — et parce que les 26 cartes qui restent refusées le sont encore pour cette raison.

**Le CardAst ne disait pas de QUOI un déclenchement parle**, et c'est ce qui a arrêté la tranche 2.
`Cloud Drake` (« *when you play **me*** ») et `Yordle Explorer` (« *when you play a card **with
Power cost 🌈🌈 or more*** ») produisent des nœuds `triggered` **identiques au byte près**, avec zéro
diagnostic et `_unparsedContext` vide. Les croire ferait piocher le premier à chaque carte jouée au
lieu d'une fois en entrant.

Mesuré : **380 déclenchements sur les 520** dont `filters` est vide portent une restriction que le
nœud ne représente pas — 171 « *When I …* », 147 « *When you play me* » (les Play Effects de la
383.4.a), 44 « *here* », 13 « *When you play this* », 5 filtres de coût.

- [x] **Le diagnostic est livré** (décision Raulnet, 2026-08-13) : `GameEvent` (les deux événements
      dont le fait se produit déjà — 353 et 469.2), le contrôle de représentabilité dans
      `RiftboundEffectCompiler`, et trois motifs que `riftbound:effects:coverage` compte —
      `trigger_subject_unknown` **133**, `unemitted_event` **160**, `unsupported_trigger` **68**.
      Les 361 refus opaques `unsupported_ability: triggered` sont devenus des refus nommés.
- [x] **La machinerie a été retirée**, et c'est la même décision : détecteur, émission d'événements,
      file sur `Boardgame`, `ChainItem::sourceAbilityIndex`, branches de finalisation et de
      résolution d'une capacité. Écrites, correctes, et sans aucune entrée — donc du code mort.
      `docs/tasks/task-04` garde le plan pour les réécrire.
- [x] **Ce qui débloque — FAIT (2026-08-13, agent Opus supervisé, commit `8ae9a24`)** :
      `TriggerNode.subject`, **requis**, schéma 2.150 — `object: self|filtered|any|unrecorded` +
      `location: any|here|unrecorded`, le vocabulaire fondé sur la taxonomie de la 383.4 elle-même
      (383.4.a.4 : « Abilities that trigger when ANOTHER object is played are not considered Play
      Effects » — cette phrase EST l'axe `self`/reste). **530 des 623 déclenchements** du corpus
      portent désormais leur restriction ou son absence explicite ; les 93 restants sont tarifés
      dans `report-gaps` (site `TriggerClauseParser::subjectRestriction`, le plus cher jamais
      instrumenté). Diff corpus purement additif, unresolved/unparsed à zéro, 1 139 tests verts.

      **Découverte payée au passage, à ne pas reperdre** : le parseur posait bien le reste de la
      clause dans `_unparsedContext`, mais `AstAssembler` ne recopiait jamais ce champ dans
      l'artefact — `report-unparsed` lisait donc un champ structurellement vide et annonçait zéro
      sur un corpus qui jetait ~300 restrictions. **D'autres nœuds peuvent avoir le même trou**
      (un champ produit par un parseur que l'assembleur ne recopie pas), et rien ne le détecte
      aujourd'hui.
- [x] **La tranche 2 est reprise et livrée (2026-08-13).** Le compilateur lit `subject` au lieu de
      refuser en bloc, et la machinerie retirée a été réécrite depuis le plan : `EmittedEvent`, la
      file transitoire de `Boardgame` (jamais sérialisée, un test l'affirme), les deux émetteurs
      (`PlayCard::begin()` pour la 353/419.1, `ScoreHolds` pour la 469.2), `RiftboundTriggerDetector`,
      `ChainItem::$sourceAbilityIndex` (schéma **1.10**), et la FEPR d'une capacité —
      finalisation par le moteur, fenêtre de Reactions, résolution sans qu'aucune carte ne bouge.

      **Mesuré** : `trigger_subject_unknown` passe de **133 cartes à 26**, la liste jouable de
      **9 à 11** (`Cloud Drake` et `Yordle Explorer` entrent), et **4 cartes écoutent** — les deux
      précédentes plus `Grove of the God-Willow` (un battlefield) et `Lady of Luminosity - Starter`
      (une Legend), qui ne sont pas jouables et n'ont pas à l'être.

      **Un défaut trouvé au passage, et il valait la tranche** : la 337.2 dit « *that item* resolves
      immediately », et `PlayCard::complete()` résolvait le plus récent. Les deux réponses
      coïncidaient tant que rien ne posait d'item pendant qu'une carte attendait son paiement (444) ;
      depuis les déclenchements, une unité payée en deux temps faisait quitter la Chain à la
      **capacité** posée au-dessus d'elle, en silence. `ChainProcess::resolveImmediate()` corrige.
- [x] **383.3.d — l'ordre à l'intérieur d'un même siège — ÉCRIT (task-40, tranche 2b,
      2026-08-26).** L'entrée disait « *ce moteur ordonne en attendant par la lecture des zones puis
      par le rang de la capacité, ce qui est déterministe et arbitraire* » : cet ordre existe
      toujours, il a simplement cessé d'être **imposé** — il est devenu le **défaut offert**, que
      `offer_order` reprend et qu'un humain peut refuser.

      **Ce qu'il a fallu n'était pas un tri**, et l'entrée le laissait croire : c'était un
      **instant** — un moment où une capacité est partie sans être sur la Chain. `detect()` faisait
      les deux en un geste ; `collect()` / `place()` / `resume()` les séparent, et
      `Boardgame::$pendingTriggers` (schéma **1.24**) porte l'entre-deux, que rien ne redérive.

      **⚠️ ET LA CONDITION D'OBSERVABILITÉ ÉTAIT PÉRIMÉE**, ce qui vaut d'être noté : l'entrée
      écrivait « *les **cinq** écoutantes du corpus n'en offrent aucune paire* ». Le corpus en a
      gagné depuis, et **`Glorious Executioner` en offre une** dès la tranche 2 — deux tirages de la
      même carte (sfd-185-221, sfd-242-221), même sujet `any/any`, qui partent sur le **même** fait
      et n'ont donc **aucune localité ni aucun `instanceId`** pour les départager. Le test d'API de
      la 2b joue exactement cette paire. Une affirmation de vacuité se **re-mesure**, ce que
      `EventProducer` `#vacuite` demande déjà pour les événements.

      Le contrat complet — forme de l'attente, identifiant, politique — est sous `order_triggers`
      dans le contrat d'état ci-dessus.
- [ ] **Les zones qui écoutent** : la Base, la Legend Zone et les battlefields. La Champion Zone et
      le Trash sont dehors, et pas par oubli — la 383.2.c.1 fait dépendre l'écoute de la zone où la
      capacité est **active**, et l'artefact ne dit pas laquelle. `Immortal Phoenix` (« *play me from
      your trash* », citée par la règle elle-même) est ce qui le débloquera, en même temps qu'une
      seconde zone d'origine dans `PlayCard::begin()`.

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

**Ce qu'il fait vraiment, et ce qu'il traverse sans rien faire.** Deux tâches sont nommées et
vides, parce qu'il n'y a pas de moteur d'effets pour les accueillir ; elles restent des `case` et
consomment un snapshot chacune, parce qu'un tour qui sauterait d'Awaken à Scoring aurait l'air
complet et que personne ne saurait plus où les déclenchements doivent aller.

> Remesure : [.agent/mesures.md#duree-cpu](../.agent/mesures.md#duree-cpu) — et les trente-deux
> relevés CPU contre CPU qui la suivent, jusqu'à `#duree-cpu-44` (déménagés le 2026-09-02).

<a id="la-402-3-avait-un-trou"></a>
### La 402.3 n'avait aucun producteur, et c'est un PLANTAGE qui l'a dit (task-44, tranche 1)

```
402.3.     If legal options are not available for an Activated Ability, it is not legal to
           activate it.
818.1.b.1. [Equip] attaches the gear to a UNIT you control.
```

**La task-29 tranche 1 l'avait nommée « sans sujet », et elle avait raison de SON corpus** : aucune
activation compilable ne ciblait alors. Sa tranche 2 a fait entrer les quarante `[Equip]`, qui
ciblent **tous** — et le trou est resté **inatteignable** pendant quinze tasks pour une seule
raison, `FirstPlayThenFirstMovePolicy` `#never-activates` : aucun siège CPU n'activait jamais.

**Cette task le rend atteignable en faisant NOTER les activations**, et il ne s'est pas manifesté
comme un silence mais comme un **arrêt** — `Fiora Champion Deck` / `Garen Proving Grounds`,
graine 1, à la première mesure d'entrée : « *Rule 444: seat 0 is a CPU seat and left a Pending Chain
Item nothing can pay.* »

**Ce que la sonde a montré et qu'aucune lecture n'aurait montré**, en trois nombres :
`step=0 actions=0 covered=true`. Un `[Equip]` était offert alors qu'**aucune unité amie** n'était
sur le Board ; son item posé, la 402.2 ouvrait un rang de cible à **zéro candidate** ; et **deux
lecteurs du même fait ne répondaient pas la même chose** — `RiftboundActivateAction` rendait la main
sur `outstanding() !== null` pendant que `RiftboundPlayCardAction::pendingTargets()` lisait
`['actions'] === []` et laissait le moteur tomber sur le paiement, qui levait à son tour.

**Ni l'un ni l'autre n'avait tort, et c'est ce qui rend le correctif petit** : c'est l'**offre** qui
n'aurait pas dû énumérer cette activation. `RiftboundTargetChoice::satisfiableAbility()` est donc le
pendant exact de `satisfiable()` (355.8) — le **même** service, donc l'offre et l'énumération des
candidates ne peuvent plus diverger (`#jamais-deux-listes`) —, et `RiftboundActivations` `#ciblable`
la consulte après le coût et le moment.

**Ce qui la distingue de la 355.8 est la SOURCE, et ce n'est pas cosmétique** : une carte en main
n'a ni instance ni Location (108.7), donc son « *here* » n'a aucun référent
(`RiftboundTargetChoice` `#ici-sans-carte`) ; une capacité n'a pas bougé (377.3.a.1), donc son
`instanceId` est passé à `legalFor()` et la 359.3.f.1 est lisible. Les **deux**
`is_at_my_battlefield` que le corpus porte dans une capacité `activated` en dépendent.

**Le refus est DOUBLÉ à l'exécution** (`assertSatisfiableAbility()`), la stance d'`assertSatisfiable`
mot pour mot — « une liste peut être contournée, une règle non » — et posé **avant** que l'item ne
soit placé, parce que la 358.5 dit « défaire » et que ce moteur préfère ne pas faire. Il cite la
**402.3** et rend le code fermé `no_legal_target` : deux règles derrière un même code, ce que
`RefusalCode` autorise nommément.

**Ce qu'il ne referme PAS, et c'est nommé** : la 402.3 est désormais lue **à l'offre**, donc une
activation dont la cible disparaît *entre* l'offre et l'exécution retomberait sur le refus doublé
plutôt que sur un gel — mais aucun pas ne s'insère entre les deux aujourd'hui, donc ce cas n'a
aucun occupant et aucune ligne n'est écrite pour lui.

> Remesure : [.agent/mesures.md#duree-cpu-44-2](../.agent/mesures.md#duree-cpu-44-2) — et les douze
> relevés qui la suivent, jusqu'à `#duree-cpu-57` (déménagés le 2026-09-02, la task-57 écrivant
> directement dans `.agent/mesures.md` depuis le découpage).

- [x] **315.2.a.1 — ÉCRITE (task-57, 2026-09-03), et il n'en reste qu'UNE des deux.** La tâche
      `BeginningEffects` cesse d'être vide : elle **émet** `beginning_phase_started`, que la 816.1.c
      fait la Trigger Condition de `[Temporary]` — donc un game effect a bel et bien lieu là. C'est
      le **quinzième** émetteur de `GameEvent` (16 → 17 avec lui) et le **premier qui ne nomme aucun
      objet** : une phase n'est pas un Game Object, donc son `sourceInstanceId` est `null` et les
      neuf écoutantes du corpus portent toutes `subject.object: any`.

      **Ses NEUF écoutantes cessent d'être refusées sans qu'AUCUNE ne revienne au refus**, ce qui
      distingue cet émetteur des cinq précédents : elles n'étaient pas comptées **inertes** mais
      refusées sous `unemitted_event`, donc le cri les fait ENTRER (une exécutable) ou les laisse
      tomber PLUS PROFOND (huit) — `inert` reste à **SEPT** au chiffre près, là où `became_mighty`
      (task-25) et `returned` (task-53) faisaient remonter la troisième colonne.
      Détail : `.agent/mesures.md#temporary-remesure`.

- [ ] **317.1.a** — « game effects take place », et c'est la **dernière** tâche vide du tour. La
      raison n'a pas bougé : aucune capacité du corpus n'écoute la fin d'un tour, et rien de ce que
      ce moteur fait à ce moment-là ne crie quoi que ce soit. Elle consomme quand même un snapshot,
      pour le motif qui n'a jamais bougé — un tour qui sauterait d'Awaken à Scoring aurait l'air
      complet et personne ne saurait plus où les déclenchements doivent aller. Les **quatre autres**
      émetteurs de phase (`cleanup_started`, `unit_readied`, `main_phase_started`,
      `showdown_started`, `combat_opened`) sont **hors périmètre nommé** de la task-57 et
      appartiennent à la task-60 : celle-ci n'a écrit QUE celui que `[Temporary]` écoute.
- [x] **316.3** — le Rune Pool de chaque joueur se vide à l'entrée en Main Phase. **Écrite par la
      task-03** (`TurnTaskId::MainRunePool`), et elle a coûté une subtilité qu'il vaut mieux avoir
      lue : 316.2 rend la tâche Outstanding **dans** la Main Phase, donc cette position du tour est
      la seule à porter une tâche *et* à attendre un joueur ensuite. `TurnTaskId::at()` ne peut pas
      les distinguer — c'est le même endroit et deux moments —, d'où `Boardgame::mainPhaseIsOpen()`
      (un fait, pas une dérivation : la 164.2 peut remplir un pool une seconde plus tard) et
      `TurnTaskId::advancesPosition()`, `false` pour elle seule. Son effet reste invisible tant que
      rien ne peut ajouter de ressources entre la 317.2.d et elle ; elle deviendra observable avec
      la première capacité activable **hors** de la Main Phase.
- [ ] **316.4** — « at the start of Main Phase game effects take place », la seconde tâche que la
      316.2 rend Outstanding. Écartée pour la raison des deux autres tâches vides du tour : il n'y a
      pas d'`EffectExecutor` pour les accueillir. Elle rejoindra 315.2.a.1 et 317.1.a en même temps
      qu'elles, et pas avant — l'ajouter seule coûterait un snapshot par tour pour rien.
- [x] **317.2.b — le Heal de fin de tour, écrit par la task-05**, et il a changé de siège en même
      temps que de statut : ce n'est pas une ligne d'`ExpireTurn` mais la **sous-étape 3c** que la
      317.2.b insère dans l'Ending Special Cleanup (324), à sa place exacte — après 3b (le Kill) et
      avant 4. La numérotation du règlement décide ici d'un comportement et pas d'une organisation :
      soigner avant de tuer aurait sauvé précisément les unités que la 323.5 vient de condamner.

      **Elle a cessé d'être invisible avec la task-16**, et c'est exactement ce que sa propre note
      annonçait. Elle disait « rien n'inflige de dégâts tant que la 355.8 n'a pas de producteur, et
      elle est écrite quand même parce qu'elle est la moitié qui **borne** les dégâts dans le
      temps » : la 355.8 en a un, sept sorts du corpus blessent, et la remesure CPU vs CPU
      (`#duree-cpu-16`) montre 107 résolutions qui tuent sur 30 parties. Sans ce Heal, la première
      unité blessée les aurait accumulés de tour en tour et serait morte sans raison lisible —
      c'est le défaut qui aurait été trouvé cette semaine plutôt qu'écrit d'avance. Le scénario
      rejouable `a sub-lethal wound is healed at the end of the turn` la tient toujours de bout en
      bout.
- [x] **317.2.c — ÉCRITE (task-23, tranche 2, 2026-08-25).** « *All "this turn" effects expire
      simultaneously.* » Son producteur est arrivé : le `modifier` arithmétique à durée
      (`ActiveEffect`, schéma **1.16**), et `Cleanup::expireThisTurnEffects()` a un corps d'une
      ligne — « simultanément » est tenu par la **forme** (un seul retrait pour toute la durée), pas
      par une boucle qui dirait la même chose.

      **Sa PLACE décide d'un comportement, et c'est la troisième fois que la numérotation du
      règlement le fait dans cette routine.** Une unité de 3 Might imprimés, sous un `+2 [M] this
      turn`, avec **4 dégâts** marqués : la 3b (323.5) la voit à Might 5 et ne la tue pas, la 3c
      (317.2.b) efface ses dégâts, et la 3d la ramène à 3 sur un plateau où plus rien ne la
      menace — elle **survit**. Le seul ordre qui la tuerait est 3d avant 3b, que le règlement
      exclut, et la 322 ne rattrape rien puisque le 3c est passé. Un scénario rejouable le tient au
      pas près (`a this-turn bonus expires at the end of the turn`), et son jumeau `permanent`
      tient l'autre moitié — sans lui, « la 3d vide la liste » se lirait aussi bien.

- [ ] **317.2.f** — reboucler sur FEPR. Le quart restant de l'Expiration Step, nommé dans le
      docblock d'`ExpireTurn`.

      <a id="le-resolveur-existe"></a>
      **⚠️ `LayersResolver` EXISTE depuis le 2026-08-25 (task-23, tranche 0) et ne débloquait
      RIEN de ce fichier**, ce qu'il faut lire une fois pour ne pas cocher trop tôt les entrées qui
      le nomment. **La tranche 1 lui a donné sa première couche le même jour** — Assault (807) et
      Shield (814), lus depuis les désignations que le Cleanup pose (323.2) — et **cette
      entrée-ci n'en fait pas partie** : la 317.2.c attend un effet à DURÉE, donc la tranche 2 et son
      schéma 1.16. Ce qu'un mot-clef de Might change se lit ailleurs (`#assault-shield-remesure`,
      `#duree-cpu-23`). Il implémente `UnitMight` — la seule implémentation de moteur, les deux lecteurs
      (Cleanup 323.5, Combat `totalMight()`/`assign()`) n'ont pas changé de signature — et il ne
      connaît que la **couche 0** : ce que la carte imprime, lu par `PrintedCharacteristics`
      (`RiftboundPrintedMight` en partie réelle, `DeclaredCharacteristics` dans un scénario). Le
      livrable de cette tranche est la **couture**, et sa preuve est que rien ne bouge : `make test`
      à l'identique, scénarios task-08 à l'identique, `effects:coverage` à l'identique (12 / 57 /
      1 111), et la paire CPU vs CPU de `#duree-cpu-16` reproduite au chiffre près.

      Ce que chaque tranche suivante débloque est nommé dans `docs/tasks/task-23-…md` : Assault et
      Shield (807/814) à la 1, le `modifier` arithmétique à durée **et cette 317.2.c** à la 2, les
      Buffs (701-704) à la 3 — **écrits le 2026-08-25**, `LayersResolver` `#buff` : le compteur de
      la 426 vaut +1 (703) et se lit sur l'objet, donc la 317.2.c ne le regarde pas et la 705 le
      retire quand l'unité quitte le jeu —, `grant_keyword` et le point fixe de la 476 à la 4,
      **écrits le même jour** (`LayersResolver` `#ability`, `#point-fixe`) : la couche 477.2 accorde
      un mot-clef de Might, l'Arithmetic le **somme** à l'imprimé (807.2), et la boucle de la 476 est
      bornée par un plafond qui lève. **La task-23 est close** ; ce que le résolveur ne sait toujours
      pas faire est nommé dans `LayersResolver` `#snapshotting` et n'a aucun producteur.

      <a id="la-cinquieme-source-est-conditionnelle"></a>
      **⚠️ IL A UNE CINQUIÈME SOURCE DEPUIS LE 2026-08-27, ET C'EST LA PREMIÈRE CAPACITÉ CONTINUE**
      (task-41, tranche 3) : l'Empowered Ability de la 828.1.b.1 — « *While I have the Empowered
      status, this card gains [Text]* ». Ce que le paragraphe de la 315.2.a.1 nommait depuis la
      task-04 (« *un effet **continu** attend une **passive exécutable*** ») a donc un producteur,
      **borné à une seule condition** : `is_empowered` sur `self`, c'est-à-dire un booléen de
      l'objet (441.1.a) et jamais une lecture du plateau.

      Trois choses la distinguent des quatre autres, et chacune décide de ce que la task-43 pourra
      réutiliser :

      - **elle traverse les DEUX couches à la fois** — un même `[Empowered] >` accorde « *+1 [M]* »
        (477.3) et « *[Ganking]* » (477.2), et c'est le **type** qui les sépare (⚖️ n°1 de la
        task-28) ;
      - **elle ne stocke RIEN** : `ContinuousGrant` `#derive-jamais-stocke` applique le régime du
        Might Bonus (⚖️ n°1 de la task-30), donc **zéro schéma ne monte** — la première vérification
        de ce que la task-43 annonce pour toutes les passives ;
      - **elle ne relance pas le point fixe de la 476**, parce qu'elle ne dépend d'aucune valeur
        calculée. Un test le mesure par l'espion (`RecordingCharacteristics`) plutôt que par la
        valeur.

      **Ce qu'elle laisse à la task-43 est le balayage de plateau** : les trois nœuds du corpus qui
      disent `each` (« *Your units that are Empowered have +2 [M]* ») sont refusés sous
      `static:empowered:target:each`, et ce serait la **seconde** source à avoir besoin du plateau
      après le Might Bonus. Détail : `#empowered-ability-remesure`.

      <a id="la-sixieme-source"></a>
      **✅ ET LA SIXIÈME EST ARRIVÉE LE 2026-08-30 — la passive AMIE (363, 740.1.a), task-43
      tranche 2.** C'est bien le **balayage de plateau** que le paragraphe ci-dessus annonçait, et
      la seconde source à en avoir besoin après le Might Bonus : elle lit ce que les **autres**
      objets amis accordent (`LayersResolver` `#chaque-ami`), donc la première dont la cause ne se
      lise ni sur l'objet ni sur ce qui lui est attaché.

      **Elle ne relance PAS le point fixe de la 476** non plus, et c'est mesuré par l'espion : ses
      trois prédicats sont une Location (141.1.a.1), un contrôleur (740.1.a) et une lecture de la
      couche 0 — aucun n'est une Might, donc rien ne peut dépendre du résultat.

      **ZÉRO SCHÉMA NE MONTE**, comme la cinquième et pour la même raison : un accord continu se
      relit à chaque calcul (`ContinuousGrant` `#derive-jamais-stocke`), et un scénario rejouable le
      vérifie sur une **partie** plutôt que sur un test unitaire — le commandant meurt, sa passive
      tombe au passage suivant du Cleanup (322), et l'alliée meurt avec. Rangée en `ActiveEffect`,
      elle aurait survécu à la mort de sa source.

      **Ce qu'elle laisse encore à la tranche 3** est la couche **Ability** d'une passive amie
      (`static:operation:grant_keyword`, 21 cartes) : `ContinuousGrantShape` sait lire les deux
      couches — c'est ce que la 828 lui demande —, donc le refus est écrit **pour** l'en empêcher
      plutôt que par ignorance (`PassiveAbility::assertIsArithmetic()`). Détail :
      `#static-arithmetic-remesure`.

      **La 317.2.f n'est PAS le point fixe de la 322**, et les confondre serait l'erreur à ne pas
      faire : la 322 répète le **Cleanup** tant qu'il constate quelque chose (écrit), la 317.2.f
      répète l'**Expiration Step entière** si un Chain Item a traversé la FEPR. Elle suppose donc
      qu'un item puisse être posé pendant cette étape — un Deathknell de fin de tour, une capacité
      qui écoute la fin du tour — ce qu'aucune carte exécutable du corpus ne fait : les cinq
      écoutantes écoutent `card_played`, `held` et `permanent_killed`. Ce qui la débloque est le
      premier déclenchement réellement posé là.
- [x] **469.1 (Conquer) et la comptabilité de la 470 — ÉCRITES (task-06, 2026-08-15).** Le Conquer
      arrive par les deux chemins que le règlement lui donne : la Resolution d'un Combat (466.5.d) et
      la fermeture d'un Non-Combat Showdown (348.2.a.1). **La partie a enfin une seconde source de
      points**, et un scénario rejouable en produit un.

      **La garde 470 a exactement la forme que cette entrée avait nommée** — « un ensemble des
      battlefields déjà scorés ce tour **sur `Boardgame`** » —, clefée par **Battlefield et non par
      joueur**, ce que la règle écrit (« *once per Battlefield per turn* ») et qui est observable :
      un Conquer sur un battlefield que l'adversaire a Held plus tôt dans le tour est barré lui
      aussi. Elle se vide dans `advanceToNextTurn()`, seul endroit du moteur qui sache qu'un tour
      finit.

      **La 471.1.b est écrite avec elle**, parce que l'ignorer ferait gagner des parties qui ne
      devraient pas l'être : un Conquer qui amènerait au Victory Score exige d'avoir scoré **tous**
      les battlefields ce tour. Ce qui manque de cette règle est la *compensation* (« that player
      draws a card instead »), qui demande `TurnDraw` et son Burn Out — le point est correctement
      refusé, la pioche non, et c'est écrit dans `CombatProcess::conquer()`.

      **Le Hold a cessé d'être gratuit**, et c'est la conséquence la plus visible de la tranche 1 :
      la 323.6 étant écrite, un battlefield contrôlé sans unité le perd au Cleanup suivant (190.4.c).
      Tenir un battlefield demande désormais d'y **laisser une garnison**, et trois tests dont le
      montage supposait le contraire ont dû poser des unités.
- [x] Priorité et chaîne (309-313, 325-331) — **le modèle d'état, et `awaitedSeat()` avec lui**.
      Le changement annoncé ici est fait et il a bien été un changement de *lecture* :
      `Chain → Priority → tâche du tour`, dans cet ordre, au lieu de « rend le joueur actif parce
      que 316.5.b et 312.2.a se confondent en Neutral Open ». La Chain est une liste ordonnée de
      `ChainItem` (statut Pending/Finalized, 329) sur `Boardgame`, unique par construction (330.1) ;
      Open/Closed s'en **dérive** (`TurnState`, 310) et n'est jamais stocké ; Priority et Focus sont
      deux droits distincts dont les quatre lois de la 311 vivent dans les mutateurs de
      `PriorityAndFocus` (313.2 à 313.5), et le cycle FEPR (337-340) tourne sur `ChainProcess`.

      **La Chain a désormais un producteur** : le Process of Play (353, task-03) y pose la carte
      qu'un siège joue. Elle reste vide la plupart du temps et ne porte un item que le temps d'un
      pas — ou le temps d'un paiement (444), ou toute la fenêtre de Reactions depuis la task-04.
      `projection.chain` la sert depuis cette tranche (l'arbitrage de la task-02 renvoyait ce champ
      à son producteur) : items, statut, contrôleur, choix, et la carte décrite — publique, parce
      que la 328 pose le carton face visible.

      **Et depuis la task-12 (tranche 2), un joueur la VOIT** : `public/js/session-chain.js` rend la
      surimpression de §12.13 à partir de ce champ **et de rien d'autre**. *(Ce module a été
      supprimé le 2026-08-16 avec tout le JS du plateau ; la sous-tranche 5.3 de la task-19 a rendu
      la seule carte **Pending** dans le même hôte et depuis le même champ, puis la **tranche 8**
      (2026-08-24) a livré la surimpression complète — `public/js/session/chain.js`
      `#la-surimpression-entiere` : la tête, « résout du haut », la pile ENTIÈRE affichée à
      l'envers, les capacités, le voile, et l'état suspendu de la 7b.)*

      **Le champ a gagné une clef avec elle** : `items[].suspended` — `null`, ou `{remaining}` pour
      l'item dont la résolution s'est arrêtée pour demander (419.3, ⚖️ n°2 de la tranche 8). Ce
      **n'est pas** un troisième `ChainItemStatus` : la 329 n'en connaît que deux, et l'item reste
      Finalized. C'est un fait de la **vue**, dérivé de `Boardgame::suspendedResolution()`, servi
      aux deux sièges — « il doit défausser » est public (328), *ce qu'il tient* ne l'est pas.

      **Et une SECONDE le 2026-08-25** (décision Raulnet) : `items[].source` — la carte qui **porte**
      une capacité (400), `null` quand l'item EST une carte. C'est la même question que `card` posée à
      l'envers : l'`instanceId` d'un item-capacité désigne sa source, qui **ne bouge pas** (`ChainItem`
      `#zone`), donc elle n'est pas dans la Zone de la Chain et aucune énumération de ce dossier ne la
      rencontrait — `RiftboundCardLocator` la **retrouve**, dans la forme de la 7a
      (`{instanceId, cardId, name, location}`) et pas une troisième. Rien ne fuit **par
      construction** : la recherche ne visite que des zones dont `ZoneId::isPubliclyVisible()` répond
      `true`, Trash compris (108.2.d — un Deathknell part d'une carte déjà morte, 808.1.d.3) et main
      exclue (108.7). Détail du contrat : `.agent/routing.md`.

      **Et la surimpression MENTAIT sur la hauteur de la pile jusque-là**, ce que seul son rendu
      complet pouvait montrer : le module filtrait par **sorte**, donc une capacité (400) posée
      au-dessus d'une carte n'apparaissait pas. Le plateau pré-monté `cible-attendue` en porte
      exactement une, et l'écran affichait un item pour deux — invisible parce que rien ne
      l'affichait. Deux conséquences que la
      forme garantit plutôt que la parole. Le statut Pending/Finalized est **servi**, jamais déduit —
      UX §38 l'exige et le module n'a aucune autre source. Et un `[Add]` ne peut pas ouvrir la
      surimpression (429.2) : il ne pose aucun item, donc le champ reste vide — c'est structurel, et
      c'est pourquoi la garde est un **test côté serveur** et pas un `if` dans le navigateur, qui
      aurait fait croire que le front sait ce qu'est un `[Add]`.

      L'ordre est lu et jamais recalculé : `items` va du plus ancien au plus récent, la 340.1 résout
      du plus récent, donc la pile s'affiche à l'envers et `.rb-chain__head` écrit « résout du
      haut » — §12.13 refuse la flèche seule, qui se lit aussi bien « A puis B » que « B nourrit A ».
- [ ] Ce que la Chain attend de ses producteurs, nommé pendant l'écriture pour ne pas le
      redécouvrir :
      - **337.2** — **écrite (task-03)** : un Unit ou un Gear résout dès sa finalisation, donc
        `ChainProcess::finalize()` n'accorde Priority à personne dans ce cas et l'appelant enchaîne
        sur `resolve()`. C'est ce qui prive une unité de fenêtre de Reaction. La troisième moitié de
        la règle, la capacité qui `[Add]`, n'atteint toujours jamais la Chain — la 429.2 la fait
        résoudre à côté (`AddAbilities` docblock `#chain`).
      - **338.1.a** — jouer une carte ou une capacité légalement timée depuis l'étape Execute. Il
        n'y a donc toujours pas de méthode `execute()` sur `ChainProcess` : elle ne saurait faire
        que la moitié de sa règle, l'autre moitié étant le Process of Play lui-même. Le code de
        refus `not_a_reaction` (338.1.a.2), lui, **a désormais son site** : `PlayCard::begin()`
        refuse une seconde carte tant que l'état est Closed.
      - **340.1** — **écrite (task-04)** : `EffectExecutor` exécute les effets de l'item qui
        résout, « *in their entirety* », sans jamais rendre la main au moteur de pas — c'est
        l'atomicité de §52/RFT-GAME-012, garantie par la structure de la boucle plutôt que par une
        vérification. Deux « résolutions » qui ne sont pas des effets l'encadrent : la catégorie de
        Play d'un permanent (359.2, task-03) et le passage au Trash d'un sort (359.3.d).
      - **419.3 — la résolution suspendable, et `Death from Below` (unl-186-219) est le cas
        canonique** (trouvé par Raulnet, 2026-08-14). La Signature de Pyke lit « *Kill a unit at a
        battlefield. Then, if it had 3 [M] or less, you may play this from your trash for
        [rainbow].* » — un choix optionnel **et** un paiement au milieu d'une résolution, ce que
        l'atomicité de la 340.1 ci-dessus ne sait pas faire : les producteurs `pay`/`choice` prévus
        sont tous pré-résolution, et `EffectExecutor` ne rend jamais la main. Le mécanisme de règle
        est la 419.3 (« *Game effects may result in cards being played as part of their
        resolution. This treats Play as a Limited Action. Treat all steps of Play as normal* ») :
        le rejeu est un **nouveau** Chain item, donc une **seconde** fenêtre de Reactions
        (359.3.c) — et pas borné à deux temps, la seconde résolution portant le même texte, la
        boucle continue tant qu'un kill ≤ 3 might et un Power à payer existent. **Deux des trois
        dépendances sont tombées avec la task-16** — le handler `kill` (428.1.a.1) et le ciblage
        (355.8) sont écrits — et la troisième reste : une zone d'origine Trash dans
        `PlayCard::begin()`, distincte du trigger actif au Trash d'Immortal Phoenix (383.2.c.1) et
        de la passive `[Flow]` (829). **L'avertissement en devient plus urgent, pas moins** : la
        carte est plus près d'être jouable, et `EffectExecutor` ne sait toujours pas suspendre.
        `Death from Below` reste d'ailleurs refusée par son `conditional` et son `optional`
        (`unsupported_node`), donc rien ne la joue à moitié aujourd'hui.

        > **LA PREMIÈRE BRIQUE EST POSÉE — tranche 7b de la task-19, 2026-08-24** (⚖️ n°2, Raulnet
        > 2026-08-22 : le mécanisme **minimal**, pas la machinerie). `EffectExecutor` sait
        > s'ARRÊTER : une instruction qui fait choisir dans une main (422.1.a) rend son rang au lieu
        > de s'exécuter, `PlayCard::resolveTopItem()` en fait un état du plateau
        > (`SuspendedResolution`, schéma **1.15** — l'item, le siège, le rang, et combien de
        > désignations restent dues), et `resumeResolution()` reprend au rang **suivant**. L'avis
        > que ce paragraphe donnait — « à connaître avant d'étendre `EffectExecutor`, pas après » —
        > est donc honoré : la suspension existe avant que la 419.3 n'ait besoin d'elle.
        >
        > **Ce qui reste NON payé, et qui est le gros de la 419.3** : le **paiement** en cours de
        > résolution et le **rejeu depuis une zone** (la zone d'origine Trash de `PlayCard::begin()`).
        > Les deux demanderaient une pile de continuations, c'est-à-dire de la généralité qu'aucune
        > carte exécutable ne consomme — ce que la task-04 a déjà payé une fois en écrivant puis
        > retirant une machinerie sans entrée. La brique posée est **bornée à une question par
        > instruction, répondue par le contrôleur, consommée sur place**.
        >
        > Deux subtilités à ne pas reperdre : le
        « it **had** » n'est lisible que par le *look-back* de la 359.3.e.13 (l'unité est déjà au
        Trash, son might vaudrait `null` par la 359.3.e.12 — c'est aussi ce qui fait qu'une
        Reaction qui invalide la cible éteint le rejeu), et l'artefact CardAst — par ailleurs
        complet, `sequence` → `conditional` → `optional` `play` `fromZone: trash` — encode le
        :rb_rune_rainbow: en `alternateCost {power: 1, domain: null}`, où `null` ne distingue pas
        « n'importe quel domaine » (Universal, 163.2.b) d'un domaine non dit. **À connaître avant
        d'étendre `EffectExecutor`**, pas après : une résolution devra pouvoir suspendre.
      - **340.2.a** — le Focus passe au joueur suivant si la résolution a lieu pendant un Showdown.
        **Le Focus a désormais son producteur** (task-06 : 345/464.2.d, `Boardgame::grantFocus()`
        n'est plus refusé par la 313.5), donc l'obstacle a changé de nature : ce qui manque est un
        item de Chain qui résolve **pendant** un Showdown, ce qui suppose qu'on y joue une carte —
        et aucune carte exécutable du corpus ne porte `[Action]`. La 346.1 est la subtilité à ne pas
        perdre le jour où ce sera possible : le Focus **ne passe pas** si la Chain s'est ouverte sur
        un déclenchement ou une capacité `[Add]`, et elle nomme la Combat Chain comme exemple.

        **✅ ÉCRITE LE 2026-08-27 — task-40, tranche 3, et la condition de levée était celle-ci mot
        pour mot.** « *Ce qui manque est un item de Chain qui résolve **pendant** un Showdown* » :
        la cible d'une capacité **déclenchée** (355.5.b) en produit un à **chaque** Attack Trigger,
        donc le trou a cessé d'être théorique — et il ne s'est pas manifesté comme une règle
        manquante mais comme un **gel**.

        La 340.2 retire Priority à tout le monde quand la Chain se vide ; le Showdown, lui, reste
        ouvert, et son détenteur du Focus n'a plus Priority. `awaitedSeat()` rend donc `null` sur un
        plateau que **personne ne peut plus faire avancer**. **Mesuré : 10 parties sur 30 gelaient**,
        sans qu'une seule ligne ne plante — le même comportement que
        `#long-etait-vert-sur-un-gel` avait payé une fois.

        `ChainProcess::returnToAnOpenState()` `#346` l'écrit, appelée par les **deux** sorties d'item
        (`resolve()` et `resolveImmediate()`). Deux choses valent d'être retenues :

        - **le « *chain opened as a result of* » de la 346.1 se DÉRIVE**, sans champ de plus : la
          Chain est une pile, donc le dernier item retiré est le premier posé, c'est-à-dire
          l'opener. Le stocker aurait été une seconde vérité à tenir d'accord avec l'ordre de la
          pile — la stance de `TurnState` (310) une fois de plus ;
        - **ce qu'il faut lire est « déclenchée » et non « capacité »** : la 346.1 exempte une
          **déclenchée** et jamais une **activée** (377), que son contrôleur a décidé de jouer comme
          il aurait joué une carte. `awaitsItsController()` distingue exactement les deux, et c'est
          le champ que la task-29 avait écrit pour une autre question (schéma 1.21).

        **La seconde moitié de la 346.1 est VIDE et le restera** : une capacité qui `[Add]`
        n'atteint jamais la Chain (429.2), donc il n'y a rien à en exempter.

        **Isolée sur `main`, elle ne déplace RIEN** — 17/50/32,1/σ9,5, 20-10, 13 630 pas, suite
        identique graine par graine. Le gel n'était atteignable qu'avec les cartes de la tranche 3,
        ce qui est la preuve qu'elle appartient bien à celle-ci.
      - **`PASS_PRIORITY` dans `session_decisions`** — **atteint depuis la task-04**, exactement
        comme annoncé : le premier sort jouable ouvre l'étape Execute (359.3.c), et chaque passe
        s'y consigne — `decided_by` vaut `pass_always` pour un siège CPU, et rien pour un humain,
        qui a choisi lui-même.
      - **318-324, le Cleanup — écrit (task-05).** Le point d'accroche vide de la task-03 est
        devenu la routine : les **quatorze** sous-étapes de la 323 dans l'ordre du règlement (dont
        les vides, nommées), le point fixe de la 322 avec un plafond qui **lève**, les Special
        Cleanups de la 324, et les deux exclusions mutuelles encodées dans la **structure** — la
        320 parce que `Cleanup` ne connaît pas `ChainProcess` et n'atteint la Chain que par un
        **événement**, la 321 parce que `EffectExecutor` ne connaît pas `Cleanup` (un test le
        vérifie sur le fichier lui-même). La 323.1 est bien passée par là plutôt que d'être
        réécrite : `Boardgame::checkVictoryCondition()` reste l'implémentation, `ScoreHolds` ne
        l'appelle plus.

        **Ce que la table de ce docblock disait de la 323 était FAUX**, et ça méritait le grep :
        elle numérotait 323.4 = perte de contrôle d'un battlefield et 323.5 = rappel, là où le
        règlement met 323.4 = les déclenchements de mort et 323.5 = le Kill — et compte quatorze
        sous-étapes, pas dix.

### Le ⚖️ de la task-05 a une réponse, et ce n'est pas celle qu'il supposait

La question posée était : « la 321 interdit un Cleanup pendant une Resolution, donc la 472 ne se
constate qu'au Cleanup suivant — vérifier qu'aucune autre règle ne crée d'exception ». **Il y en a
deux, et elles sont réelles** (lues, pas supposées) :

| Règle | Ce qu'elle dit | Où c'est écrit |
|---|---|---|
| 194.2 / 472 | on gagne « *in a cleanup* » | `Cleanup::victoryCheck()`, sous-étape 323.1 |
| **431.3.c.1** | « *The player wins immediately, without needing to wait for a cleanup to occur.* » | `BurnOut::forPlayer()`, qui cite la règle |
| 195 | un effet l'ordonne, ou il ne reste qu'un joueur | `Boardgame::concede()` — déjà écrit, aucun effet `win_game` n'a de handler |

La 431.3.c.1 n'était pas un cas de bord au moment de la task-05 : sans Combat, aucun battlefield ne
changeait de mains, donc les points avaient une source unique (431.2.c) et **toute** fin de partie
était une suite de Burn Out. L'exception était le chemin de 100 % des parties terminées.

**Le rapport s'est inversé, et c'est mesuré (task-07, 2026-08-15) : 0 Burn Out sur 30 parties CPU vs
CPU**, toutes finies par les points de la 469.1/469.2. La 431.3.c.1 est redevenue ce que son
libellé annonce — une exception —, et c'est un renseignement à ne pas perdre : le chemin qu'un test
déroule n'est plus le chemin qu'une partie prend. `GameConcludesThroughCleanupTest` le déroule
toujours en entier, sur des decks minuscules faits pour ça, et il **garde** donc une règle que plus
aucune partie réelle n'exerce — ce qui est exactement pourquoi il existe.

### Ce que la task-06 hérite du Cleanup — nommé, dans l'ordre du règlement

Neuf des quatorze sous-étapes de la 323 sont **écrites et vides**, chacune une méthode nommée de
`Cleanup`. Elles ne sont pas des trous : la 320 ferme la Chain pendant un Cleanup et la 322 le
répète, donc l'ordre est déjà juste — ce qui manque est ce qu'elles constateraient.

| 323 | Ce qu'elle ferait | Ce qui la débloque |
|---|---|---|
| ~~323.2~~ | **écrite (tranche 2)** — et elle est le **seul écrivain** des désignations d'unités, ce que la 464.2.c.3.a impose | — |
| ~~323.6~~ | **écrite (tranche 1)** — perdre le contrôle d'un battlefield qu'aucune Unit n'occupe (190.4.c) | — |
| ~~323.8 / 323.9 / 323.10~~ | **dérivées (tranche 1)** — `Battlefield::showdownIsStaged()` / `combatIsStaged()` | — |
| ~~323.11~~ | **écrite (tranche 1)**, avec le rebond de la 323.11.a | — |
| 323.12 / 323.13 | **vides, et elles doivent le rester (tranche 2)** — voir ci-dessous | — |
| ~~323.14~~ | **écrite (tranche 2)** — un Showdown devient un Combat Showdown. Inatteignable aujourd'hui (144.1.c interdit le Move pendant un Showdown, et rien d'autre ne déplace) et écrite quand même : trois lignes, contre un Combat qui refuserait de commencer le jour où un effet déplacera une unité | — |

**Les 323.12 et 323.13 restent vides, et c'est le contrat de la task-05 tenu à la lettre.** Elles
étaient annoncées comme « les premières sous-étapes qui DEMANDERONT quelque chose » ; elles ne
demandent rien, parce qu'elles n'ont pas à le faire — la condition entière (Neutral Open, aucun
Showdown en cours, un Battlefield Staged) est **dérivable du plateau**, donc
`CombatProcess::outstanding()` la lit et le Cleanup n'appelle personne. C'est la même mécanique que
`TurnTaskId::MainRunePool`, dont l'Outstandingness est un fait du plateau et non une position.

**Et c'est ce qui a évité un cycle**, ce qui n'était pas prévu : `CombatProcess` a besoin du
`Cleanup` (466.1 invoque un Combat Special Cleanup) ; un `Cleanup` qui l'aurait appelé en retour
aurait fait se tenir les deux. Le contrat « un Cleanup ne décide rien » a donc une seconde
justification, structurelle celle-là.

**Le choix de la 323.12/323.13 n'a pas de producteur, et pour une raison de plateau** : plusieurs
Battlefields Staged simultanément demanderaient deux Moves dans le même tour, or un siège n'en fait
qu'un (144.3, le Move simultané, est écarté). Un seul candidat ne laisse aucune alternative, donc le
moteur ouvre sans insérer de pas — même arbitrage que la 444 à solution unique.

**Ce que la tranche 1 de la task-06 a débloqué, et comment** (2026-08-15) : `Battlefield::$units`,
la Location que la 141.1.a.1 décrit depuis toujours et qu'aucune zone ne portait (snapshot **1.12**),
plus `Battlefield::$contestedBy` — le manque nommé ci-dessus, « *qui* l'a appliqué n'est nulle
part ». Ce second champ sert **deux** règles pour le prix d'une : la 323.11 en a besoin pour savoir
de quel siège l'absence compte, et la **464.2.c.1** en fait l'**Attacker** du Combat.

**Le staging ne se marque pas, il se dérive**, et c'est un arbitrage plutôt qu'un raccourci : la
323.8 dit « marquer », la 323.8.a donne aussitôt la condition sous laquelle la marque survit — donc
la marque n'est que le nom de cette condition. Même doctrine que `TurnState` : un champ stocké
pourrait contredire les unités présentes. Bénéfice mesurable : la 323.10 et la 461.2 (« *stop being
Staged … not resolved* ») deviennent vraies **sans une ligne**, là où une marque stockée aurait été
un effacement à ne pas oublier.

**Un piège que la 323.6 a révélé, et qu'il faut ne pas reperdre** : jusqu'à cette tranche, un
battlefield **contrôlé sans aucune unité** était un état que rien ne contredisait, et trois tests
d'API le montaient sans le savoir pour faire scorer un Hold. La 190.4.c l'interdit ; le montage
était faux et aucun test ne pouvait le dire, parce que la donnée qui l'aurait démenti n'existait
pas. Toute fixture qui fait tenir un battlefield doit désormais y **poser une garnison**.

**Deux d'entre elles sont vides pour des raisons opposées, et la nuance décide de ce qu'on peut
écrire** : la 323.7 (rappel) est écrite pour ce qu'elle peut constater parce que sa condition est
**fausse** faute de producteur — rien ne change de contrôleur (189), rien ne peuple une
`FacedownZone` — tandis que la 323.6 serait **vraie partout** faute de donnée, et retirerait le
contrôle de tous les battlefields à chaque Cleanup. La première se laisse écrire, la seconde non.

<a id="le-gear-orphelin"></a>
**✅ ET LE TROISIÈME CONSTAT DE LA 323.7 EST ÉCRIT DEPUIS LE 2026-08-26 (task-38)** — « *Recall all
Unattached non-Unit Gear … at Battlefields* », c'est-à-dire la 149.3. Il était nommé et non écrit
sous le motif « *rien ne s'y range (task-06)* », exact tant qu'un Gear ne pouvait pas atteindre le
Board ; il le peut, et il y a **deux** façons d'en trouver un à un Battlefield alors même que la
149.2 ne l'y laisse pas poser : son porteur y a marché (719.3.a, `StandardMove` emmène les
attachés), puis son porteur est mort (719.5, `detachFromAbsentTopMost()` coupe le lien deux
sous-étapes plus haut).

**`detachFromAbsentTopMost()` le PROMETTAIT déjà** — « *c'est la 323.7 qui décidera plus tard de le
rappeler à sa Base, puisqu'il est devenu un « unattached non-Unit Gear at a Battlefield »* » — et
rien ne le faisait. C'est un docblock qui décrivait une règle voisine plutôt que le code voisin, et
c'est le genre d'écart qu'aucun test ne trouve : la promesse était vraie de la 323.7, fausse de son
implémentation.

<a id="pas-la-might"></a>
**⚠️ LA PREMIÈRE RÉDACTION LISAIT LA MIGHT, ET ELLE A FAIT ROUGIR ONZE TESTS.** Le prédicat évident
était `UnitMight::of() === null`, en s'appuyant sur le `#null` de cette interface — « *`null` veut
dire « ce n'est pas une Unit », jamais « je ne sais pas »* ». Ce `null` est exact du **corpus**, et
la moitié du dépôt monte ses plateaux sur des identifiants que `DeclaredCharacteristics` ne décrit
pas : une garnison entière est partie à la Base.

**Ce que ça apprend vaut plus que la ligne, et ce n'est écrit nulle part ailleurs** : un aveu est
sûr **là où il est lu**, et pas en soi. La 323.5 tire du même `null` une **inaction** (« ne la tue
pas »), donc un défaut d'information y est inoffensif ; la 323.7 en aurait tiré une **action**. Un
aveu ne se recycle pas d'un appelant à l'autre sans relire ce qu'il fait faire.

**Le prédicat retenu ne demande rien au corpus** : `detachFromAbsentTopMost()` **rend** ce qu'elle
vient de détacher, et c'est exactement la population de la 149.3 — un objet qui était attaché n'est
pas l'unité que la 141.1.a.1 met là. La 149.3 dit « *for any reason* » et ce moteur n'en a qu'une ;
l'autre que la règle prévoit (« *unless an effect specifies otherwise* », 149.2) n'a **aucun
producteur**, et le geste direct est refusé par `PlayCard::assertLocation()`.

**Les 323.12 et 323.13 sont les premières sous-étapes qui DEMANDERONT quelque chose**, et le contrat
tient : un Cleanup ne décide rien, il pose l'Outstanding Task et rend la main (task-07).

Un écart assumé, écrit plutôt que subi : la 431.3.c exempte les points gagnés **après le premier**
Burn Out d'une séquence, et `BurnOut` demande à **chaque** fois. La différence est un moment, jamais
une issue — un premier Burn Out qui franchirait le seuil serait constaté par le Cleanup suivant — et
la resserrer demanderait un compteur « combien de Burn Out d'affilée » sur le plateau que rien
d'autre ne lirait.

### Ce qu'une relecture externe du tour a ajouté

Une guideline « tour et contrôleur » rédigée hors du dépôt (`.local/`, non suivi) a été relue
contre le moteur le 2026-08-11. L'essentiel confirme ce qui est déjà écrit — un aller-retour = un
pas, pas de mode « phase automatique », les exceptions de premier tour en drapeaux d'état — ou le
redit sous d'autres noms, dont un vocabulaire d'événements que §12.12 interdit et un `TurnEngine`
à collaborateurs de persistance qui casserait la fonction pure. **Quatre points sont du gain net**,
et ils sont reportés ici parce qu'un fichier hors dépôt ne survit à rien.

- [x] **Le critère de découpe d'une tâche — tranché (2026-08-12, `docs/tasks/task-02`), et pas
      avec le critère proposé.** La relecture proposait « l'état intermédiaire est-il un état
      légal ? », qui aurait coupé `ChannelRunes` en deux. Le critère retenu : **un pas se termine
      là où une fenêtre d'opportunité s'ouvre**, jamais au milieu d'une tâche imposée — channeler
      les deux runes de la 315.3.b reste UNE tâche, et jouer un sort se coupe entre payer/finaliser
      et résoudre, précisément parce qu'une Reaction peut s'y insérer (`Get Excited!`, ogn-008, est
      l'exemple canonique). L'animation, elle, peut toujours décomposer visuellement. Conséquence
      assumée : un trigger « quand une rune est channelée » entrera en file après la tâche
      complète, jamais entre les deux runes — à relire le jour où le corpus en présente un.
- [x] **Un code de refus en vocabulaire fermé, à côté du numéro de règle** — `RefusalCode`
      (`docs/tasks/task-01`). Quinze valeurs, **dérivées** des dix-neuf sites de `throw` qui
      existaient, aucune inventée d'avance : `RefusalCodeTest` recense les sites et refuse les
      deux sens, pas de site sans code et pas de code sans site. Les tranches 02→06 ajoutent les
      leurs au moment où elles créent le refus, dans le même commit.

      **Le code ne remplace pas le numéro de règle, il répond à l'autre question.** Le `rule` dit
      *qui* a refusé, le code dit *ce qui* n'allait pas — d'où deux codes que la 415.1 fonde tous
      les deux (« déjà épuisée », « déjà prête ») et deux règles derrière un même code
      (`not_your_seat`, pour la 117 et la 316.5.b). C'est aussi pourquoi les tests s'accrochent
      désormais au code et jamais à la phrase, qui cite l'action et bouge avec elle.

      Trois conséquences : le `422` de `/action` et de `/advance` rend le code fermé dans
      `error.code` **à la place** des `ILLEGAL_ACTION` / `CANNOT_ADVANCE` génériques (les codes en
      majuscules restent ceux du transport — authentification, payload, `409` de concurrence — qui
      sont décidés par le contrôleur et non par une règle) ; `session_decisions.refused_code`
      consigne le code à côté de `refused_reason`, la phrase pour la lire et le code pour la
      compter ; et le **lexique** du chantier (Command / Game Action / Action / Reaction) est
      écrit une fois, sur `RefusalCode`, sans qu'aucune route ni aucun champ existant ne soit
      renommé.
- [x] **Le test de scénario rejouable — écrit (`docs/tasks/task-08`, tranche 1)** : graine + decks
      + liste ordonnée d'intents → suite des identifiants de pas et état final, sur le chemin
      dry-run du simulateur (`tests/Plugin/Riftbound/Scenario/`). C'est le test qui attrape une
      position sautée, ce qu'aucun test unitaire position par position ne voit — vérifié en
      supprimant la Draw Phase de `TurnPosition::sequence()` : quatre scénarios sur cinq tombent.
      `Boardgame::randomizerFor()` est ce qui l'a rendu écrivable : le déterminisme est par
      opération nommée, donc un scénario ne dépend pas de combien de hasard une étape a consommé.
      **C'est une famille, et elle se nourrit** : chaque tranche de 02→06 ajoute son scénario dans
      le commit qui ajoute ses pas — une méthode statique et une ligne du provider, rien d'autre.
- [x] **La rétention des snapshots — tranchée (2026-08-12, `docs/tasks/task-08`) : ne rien
      élaguer.** Le statu quo est la décision, pas une attente — R&D local, et les grosses
      volumétries (`mulligan:measure`) passent par le dry-run qui n'écrit rien en base. La
      question ne se rouvrira que sur un coût **mesuré**, jamais sur un seuil choisi, et jamais
      avant que le test de scénario rejouable ne prouve le déterminisme — le compromis à instruire
      en premier ce jour-là reste : garder le journal, élaguer les intermédiaires d'une partie
      terminée, reconstruire à la demande.

**Une correction de règle à ne pas reperdre**, parce que la relecture s'est trompée dessus et que
la question reviendra : en Duel, le seul ajustement de premier tour est la rune supplémentaire du
joueur qui joue **second** (485.7). Le premier joueur **pioche** normalement — c'est 487.7, 488.7
et 489.7, les autres Modes, qui suppriment cette pioche. Généraliser l'exception au 1v1 fausserait
toutes les parties sans jamais rien faire planter, et `GameMode::extraRuneOnTheDraw()` existe
précisément pour que l'ajustement reste une propriété du Mode.

### Le masquage s'arrête à `projection`, et `state` est servi à côté

`GET /api/sessions/{id}/state` rend **deux** choses : `projection`, masquée par siège, et `state`,
qui est le snapshot brut. Or un snapshot est complet par contrat (`.agent/database.md`) — il porte
la main de l'adversaire et **l'ordre des deux decks**. Un joueur qui ouvre les outils de
développement lit donc la partie entière, et le masque de `RiftboundSessionProjection` n'y change
rien.

Ce n'est pas un oubli d'implémentation : la route sert le snapshot brut **exprès**, parce que
`?sequence=N` et le replay en ont besoin. Les deux usages sont légitimes et demandent des droits
différents.

> **2026-08-16 — la route n'est plus atteignable sans compte, et `state` n'a PAS bougé pour
> autant.** Tout le bloc « session » est passé derrière l'authentification, lectures comprises
> (décision Raulnet, `.agent/routing.md`). Ce n'est pas la parade `ROLE_ADMIN` nommée plus bas et
> il ne faut pas la lire comme telle : un compte connecté **sans siège** lit toujours le snapshot
> brut en entier, donc tout ce paragraphe reste exact — un joueur qui ouvre les outils de
> développement lit encore la partie entière. Ce que le revirement a fermé est une porte, pas un
> masque, et la parade reste à trois lignes le jour où un second joueur réel arrivera.

- [x] **Tranché (2026-08-12, `docs/tasks/task-09`)** : `state` reste servi tel quel. R&D
      mono-joueur — aucun adversaire humain à qui cacher quoi que ce soit, et le projet publie ses
      mesures. Les trois pistes envisagées (partie terminée / compte sans siège / route replay
      dédiée) sont écartées ; si un second joueur réel arrive un jour, la parade nommée est de
      réserver la lecture de `state` à `ROLE_ADMIN` — une garde de sécurité, pas une
      restructuration de route.
- [ ] La discipline d'écriture, elle, reste entière : ne pas construire d'écran qui lise `state`
      pour ce que `projection` sait dire — c'est ce qui garde la parade `ROLE_ADMIN` à trois
      lignes le jour où on la pose. **La Base a fait le chemin inverse le 2026-08-11** et montre à
      quoi il ressemble : la séparation runes / permanents demandait de savoir ce qu'est une rune
      (une classification du corpus), donc elle ne pouvait pas se faire dans le navigateur.

      **La MAIN a suivi le 2026-08-14 (task-11), et pour la seconde raison — le masquage.** Le
      snapshot porte les deux mains en clair et l'écran s'en tirait par une convention de
      position : la main du bas était rendue face visible, celle du haut en dos. C'était juste
      tant que le siège humain était le 0, et **faux dès qu'il est le 1** — le joueur aurait vu sa
      propre main en dos et celle d'en face en clair. La projection ne décrit que la main de celui
      qui regarde (108.7, 128) et sert un compte pour l'autre ; c'est donc la donnée qui décide de
      ce qu'on voit, plus la position. `victoryScore` a suivi dans le même geste, pour la première
      raison — mesuré : les lectures du snapshot brut passent de 14 à 11 dans `session-play.js`
      (`state.victoryScore` 2 → 0, `state.players` 8 → 7).

      **Ce qui reste à reprendre, nommé** : `state.players` (les piles et les points, que
      `seats[]` sert déjà en partie), `state.battlefields`, `state.turnPlayerIndex` et
      `state.firstPlayerIndex` — tous servis ou servables par `projection.turn`. Chaque lecture de
      plus rendra la correction plus coûteuse.

      **Et il vient d'y en avoir une de plus, écrite plutôt que subie (2026-08-16)** :
      `state.battlefields[i].units` est désormais lu pour dessiner les unités présentes à un
      Battlefield, qui n'étaient rendues nulle part (`.agent/plateau.md#poser-une-carte`). Rien
      d'autre ne pouvait les servir — `projection` **ne décrit pas les battlefields du tout** —, et
      le choix était donc entre une lecture de plus et une carte qui disparaît de l'écran. Ce n'est
      pas une fuite d'information (la 107.1.d fait des Battlefields une zone publique) mais c'est
      une dépendance de plus, et le vrai correctif est nommé : **`projection.battlefields`**, qui
      servirait le champ, sa garnison et son contrôleur. Il n'existe pas, et le jour où on le fera,
      c'est cette lecture-ci qu'il faudra reprendre en premier.

      <a id="plus-aucune-lecture-de-state"></a>
      **PAYÉ LE 2026-08-25, ET C'ÉTAIT LA DERNIÈRE — `public/js/` ne lit plus `state` du tout**
      (task-23, tranche 0, ⚖️ n°3 tranché par Raulnet). `projection.battlefields` sert le champ,
      son contrôleur, **qui le conteste** (190.3.a.1 / 464.2.c.1 — l'index et pas un booléen) et sa
      garnison **décrite**, chaque unité avec son `controller`, son `exhausted`, son `damage`
      (143.1) et sa `might` **courante** (142.4.b, servie par le `LayersResolver`). La lecture
      ci-dessus a bien été la première reprise, comme annoncé.

      **Ce qui restait de la liste « à reprendre » est tombé AVEC, sans qu'on l'ait cherché** :
      `state.players`, `state.turnPlayerIndex` et `state.firstPlayerIndex` n'avaient déjà plus de
      lecteur depuis la reprise du plateau (le JS de 2026-08-16 est parti en entier), donc le grep
      `state.` sur `public/js/` ne rend plus que des lectures de `projection.state` — les deux axes
      de la 310, qui portent le même mot et ne sont pas le snapshot.

      **La parade `ROLE_ADMIN` reste à trois lignes**, et c'est ce que la discipline protégeait :
      plus aucun écran ne dépend de `state` pour ce que `projection` sait dire. Le champ **est**
      servi aux deux sièges et rien n'y est masqué — 107.1.d, une zone publique — donc il ne change
      rien au raisonnement de masquage ; ce qu'il change est qu'il n'y a plus de lecteur à reprendre
      le jour où la parade se pose.

**Ce que ça ne remet pas en cause** : l'IA, elle, ne triche pas. Une politique lit une
`MulliganView`, pas le plateau, et ce masquage-là est structurel (`MulliganView`).
