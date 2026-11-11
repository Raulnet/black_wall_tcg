# Le plateau Riftbound — front de la vue de partie

> **Se consulte par ancre, jamais entier** : `grep -n '<a id=' plateau.md`, puis la section seule.
> Fichier déménagé **en entier et mot pour mot** depuis `.agent/plateau.md` (commit `a67673e6`) par
> la task-146 ([ADR 0076](../../../../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)) :
> seuls les chemins relatifs des liens ont été recalculés. `.agent/plateau.md` n'en garde que la
> doctrine commune à tout jeu.

<!-- fin de l'en-tête — le corps recopié mot pour mot commence à la ligne suivante -->
# Le plateau — front de la vue de partie

**Ce fichier décrit l'INSTANT T du front de la vue de partie** — la doctrine qui gouverne son JS,
les conventions qu'une tranche à venir doit respecter, et les **remontées au design encore
ouvertes**. Sa doctrine est celle de `.agent/roadmap.md` § « Mis de côté » : écarter est permis,
écarter en silence ne l'est pas, et chaque ligne porte **ce qui la débloquerait**.

Le RÉCIT — tranche par tranche, ce que chacune a rendu et ce qu'elle a appris — vit dans le dossier
de la task qui l'a livrée (`docs/tasks/task-NN-*.md`, section `## Journal des .agent`) ; les
DÉCISIONS vivent en ADR (`docs/adr/README.md`). Voir `.agent/conventions.md` § « Où va
l'historique ».

### La règle du JS de cet écran

**Le JS rend et envoie un geste, il ne décide rien** — pas de légalité calculée dans le navigateur,
pas de choix pré-fait. Il **compose** l'identifiant canonique de ce qu'il envoie à partir de ce
qu'il dessine déjà (une instance, une case, un rang servi) ; `POST /action` vérifie l'appartenance
à l'offre. [ADR 0014](../../../../docs/adr/0014-le-js-du-plateau-est-supprime-et-repris.md).

**Cinq disciplines en découlent, chacune payée au moins une fois :**

- **la question OUVERTE gagne le nœud.** Quand deux modules promettent un geste sur la même carte,
  celui qui répond à l'attente en cours retire la marque de l'autre, qui la repose à l'état suivant
  (`designate.js` contre `move.js` et `drag.js`, le tiroir du Trash contre le glissé de défausse).
  Posée une fois, appliquée trois, c'est une règle et non un cas ;
- **l'écran n'affiche et ne compare que ce que le serveur NOMME.** Décrire une capacité, un
  Battlefield ou une carte demande le corpus, que le navigateur n'a pas ; comparer deux versions de
  plan est une **égalité de deux chaînes servies**, jamais une dérivation ;
- **un rang est SERVI et jamais compté par l'écran.** La position d'un item dans le DOM est une
  position d'affichage, `rank` est une position de règle, et les confondre enverrait un ordre que
  personne n'a donné dès le premier réordonnancement. Le cas n'est pas théorique — deux entrées
  peuvent porter la même carte, et même la même instance (808.2.a) ;
- **la promesse et le gestionnaire arrivent ensemble ou pas du tout** (`designate.js claim()`). Un
  `role="button"` ou un `cursor: grab` dessiné sans écouteur promet un geste que personne n'entend ;
- **un geste au glissé a toujours une alternative** (RFT-UX-006) — clavier ou menu contextuel. Le
  menu est une **seconde porte**, jamais un remplacement : un parcours vérifie que les deux chemins
  écrivent la même ligne de journal.

<a id="un-sort-glisse-sur-une-case"></a>
**Un sort glissé sur une case part sans destination** (355.2, task-178) : quand `gestures` de la carte de main porte
un `play` offert SANS `destination` — la forme que le serveur donne à un sort —, le dépôt compose `play:{instance}`
quelle que soit la case (`drag.js` `#un-sort-na-pas-de-case`) ; la case n'est pas une Location, le ciblage (355.8)
vient par la question servie. Une carte que l'offre ne porte pas compose depuis la case et le moteur dit pourquoi il
refuse ; aucun dépôt ne retente une seconde forme. Le menu contextuel compose la même chose depuis
`gesture.destination`.

**Une inversion est nommée, isolée et éprouvée dans les deux sens** — la seule du dossier où le
front **convertit** ce qu'il envoie : la liste des déclenchements est en ordre de **RÉSOLUTION**
(340.1 résout du plus récent) et l'identifiant `order:{rangs}` en ordre de **PLACEMENT** (383.3.d).
Afficher l'ordre de pose aurait été littéral et aurait produit deux écrans qui se contredisent à une
seconde d'intervalle, la surimpression de la Chain affichant déjà la pile à l'envers.
`orderActionId()` la porte, et le panneau l'écrit **en toutes lettres**.

<a id="touches"></a>
### Convention des touches du plateau — la règle, pas la note (2026-08-25)

Cet écran a désormais assez de raccourcis pour qu'un choix au coup par coup finisse par se
contredire. La règle vaut pour **toutes les tranches à venir**, et elle tient en quatre points :

1. **Les touches de FONCTION sont réservées aux bascules d'AFFICHAGE**, sans aucun état de partie,
   dans l'ordre du plus petit au plus grand — `F9` range les overlays **posés sur** le cadre (les
   deux mains, le panneau de tour), `F10` replie le chrome **autour** de lui, `F11` passe le
   navigateur en plein écran et **n'est lié nulle part** : c'est le navigateur, et c'est ce qui rend
   la rangée lisible plutôt qu'inventée. Une prochaine bascule d'affichage prend `F8` ou `F12` et
   **jamais une lettre** ;
2. **Les LETTRES désignent un geste sur la carte survolée ou focalisée** — `I` ouvre son détail
   (UX §14), et c'est le seul aujourd'hui. Une lettre ne bascule **jamais** un affichage : sur cet
   écran, ce qu'une lettre fait dépend de ce que le pointeur désigne, et ce qu'une touche de
   fonction fait n'en dépend jamais. Les mélanger rendrait les deux illisibles ;
3. **`Entrée`, `Espace`, `Menu` et `Échap` gardent leur sens natif** — activer, activer, clic droit,
   renoncer. **Et « clic droit » a un sens unique depuis la task-32 : OUVRIR LE MENU de la carte
   désignée.** C'est la contrepartie du point 2 pour la souris — une lettre dépend de ce que le
   pointeur désigne, le clic droit aussi, et il n'envoie plus jamais un geste implicite. Les deux
   qu'il envoyait (recycler une rune, armer une reprise) sont des **entrées** de ce menu ; Ce sont les touches que le navigateur et le système ont déjà chargées de sens, et leur
   en donner un second selon le contexte est ce qui rend un raccourci inutilisable. C'est pour ça
   que `Espace` a cédé la place à `F9` ;
4. **Toute touche nouvelle entre dans `#help-modal` DANS LE MÊME COMMIT**, et se lie par
   `keys.js` (`bindKey`) et jamais par un `addEventListener('keydown')` écrit à la main — la garde
   de saisie et le `preventDefault` vivent là, et un second écouteur en divergerait sur exactement ce
   point. Le renvoi croisé est tenu par un test :
   `SessionPlayPageTest::test_every_documented_key_is_bound_by_a_board_module()` confronte chaque
   `<kbd>` du gabarit aux littéraux de touche de `public/js/session/*.js`, **dans les deux sens**.
   Une touche liée sans ligne d'aide, ou une ligne d'aide dont le geste a disparu, rougit là.

Deux lignes de la modale n'ont **pas** de littéral, `Tab` et `F11`, et ce ne sont pas des
exceptions : ce sont les touches que le navigateur lie. Chacune reçoit dans le garde l'assertion qui
rend sa promesse vraie — la page reste atteignable au clavier pour la première, **aucun module ne lie
`'F11'`** pour la seconde —, et une troisième qu'on ajouterait sans écrire la sienne fait échouer le
`default` du `match`. Lister une touche sans la confronter est précisément ce que ce garde interdit.

**`bindKey()` écoute `KeyboardEvent.code`, donc une POSITION de touche** : c'est pourquoi le bouton
d'aide n'a **pas** de raccourci à lui — le `?` d'un clavier français est `Comma`+Maj, celui d'un
américain `Slash`, et une ligne « `?` — ouvrir cette aide » serait fausse pour une partie des
lecteurs, dans le tableau qui existe précisément pour ne pas mentir sur les touches. Et un `keydown`
écrit par-dessus un `<button>` ferait partir le geste **deux fois**.

**`F9` sert à ATTEINDRE un geste, pas seulement à dégager la vue** : la main **recouvre** la rangée
de runes du siège du bas (`.rb-bd-hand` est à `pointer-events: none` au repos et ce sont les cartes
qui le remettent à `auto`), donc sans elle un joueur dont la main est pleine ne peut pas recycler la
rune que son propre coût lui demande (164.2.b).

<a id="ordre-physique-des-battlefields"></a>
### L'ordre d'affichage des Battlefields est l'ordre PHYSIQUE — BF0 · BF2 · BF1

**Décision Raulnet (2026-08-29).** À trois lieux, le troisième est dessiné **au CENTRE**, entre
celui de chaque joueur — l'ordre de la table, et non celui de la liste.

**C'EST LA VUE QUI LE PORTE, et jamais le serveur.** La projection **nomme** les cases
(`{index, card, controller, contestedBy, units}`, `.agent/routing.md`) ; où on les **place** est une
question de géométrie d'écran, et la faire décider par le moteur y mettrait une décision
d'affichage que rien d'autre ne lirait. Le champ `battlefields` ne bouge donc pas d'une clef,
`src/` pas d'une ligne, et le CSS non plus : la grille du thème (`repeat(3, 1fr)`) place dans
l'ordre du **DOM**.

**AUCUN IDENTIFIANT NE BOUGE**, et c'est ce qui garde le correctif petit. `battlefield:{index}`
reste l'index **servi** partout. Deux positions cohabitent donc et il ne faut jamais les confondre :
le bout extérieur (`--start` / `--end`) suit la position **dessinée**, l'index et la marque
`--optional` suivent l'index **servi**. La règle est isolée dans une fonction pure et nommée
(`board.js` `#ordre-physique`), donc éprouvée sans navigateur — c'est une **permutation** et pas un
tri, ce qu'un test tient dans les deux sens.

**La branche à trois a un producteur réel : le Baron Pit** (187.9, schéma 1.81) — la 487.4 ne place
que deux Battlefields en Duel, et `Baron Nashor` en AJOUTE un troisième en partie (`#le-lieu-ajoute`).
Le thème l'anticipe — sa grille est à **trois** colonnes par défaut et c'est le Duel qui la ramène à
deux.

<a id="le-lieu-ajoute"></a>
**UN LIEU AJOUTÉ EN PARTIE N'A JAMAIS ÉTÉ DESSINÉ** (187.9, task-184, [ADR 0116](../../../../docs/adr/0116-schema-1-81-un-battlefield-ajoute-en-partie.md),
**zéro ligne de JS**). `battlefields[]` gagne une entrée en cours de partie — le Baron Pit, en position 2, sans
contrôleur — et l'écran, qui choisit ses colonnes à l'ouverture d'après le Mode, doit en accueillir une de plus sans
recharger. Ce qu'une spécification doit trancher : le passage de deux à trois colonnes en pleine partie (la grille
change sous les cartes déjà posées, et le Pit va au CENTRE par `#ordre-physique`), ce qui distingue un lieu-jeton d'un
lieu d'origine (la projection sert la carte, rien ne dit `isToken`), et où se lit sa passive « *Units can move here
from anywhere* » — le geste `move:` vers lui est offert depuis un autre Battlefield, ce qu'aucune autre case ne fait sans
`[Ganking]`. Consigné, zéro ligne de JS
([task-184](../../../../docs/tasks/task-184-unl-rangs-144-a-163-de-maduli-a-mageseeker-investigator.md#mesures)).

<a id="garnison-et-hiddingzone"></a>
### Une bande de Battlefield a DEUX blocs — « Garnison » et « BF + HiddingZone »

**Structure validée par Raulnet (2026-08-29).** La carte du lieu est la tête d'une **colonne**
(`.rb-bd__bfcol`) qui traverse les deux rangées, avec la **HiddingZone** empilée dessous. Une bande
se lit donc en deux blocs : la **garnison** (les deux strips) et le **BF + HZ**, à son bout
extérieur — miroir `--start`/`--end` tenu, le lieu du centre étant un `--start` comme les autres.

Le motif est une règle et non un goût : la **107.3.a** associe à **chaque** Battlefield une
**Facedown Zone**. La case est un porte-carte 5/7 tireté, étiqueté « Hidden », une case et jamais un
flux — une pioche vide reste une case (`pile()`).

<a id="la-case-hidden"></a>
**LA CASE REND CE QUE `battlefields[].facedown` SERT** (`public/js/session/hidden.js`, task-174) :

- **un dos officiel par carte comptée** — `public/images/game/riftbound/back-blue.png`, par une
  `<img>` (règle d'affichage de Raulnet) : jamais l'art (la **107.3.f** fait de la zone un espace
  **public** dont la carte est **privée**), jamais le dos CSS des pioches (`.rb-bd__face--down`),
  jamais `face()`. Le texte alternatif ne nomme rien de la carte ;
- **l'adversaire lit le même compte et les mêmes dos, rien de plus** : `cards` lui est absente, donc
  aucun nœud ne porte d'instance, d'identifiant de corpus ni d'art (`session-hidden.spec.js` le
  vérifie sur le DOM entier d'un compte sans siège) ;
- **le contrôleur relit sa carte** (⚖️ n°1 de la task-174, A) : l'art se découvre au survol et au
  focus, et `I` ouvre le détail — la face porte `data-card-id` pour lui seul.

<a id="jouer-une-carte-cachee-au-navigateur"></a>
**LES DEUX GESTES DE LA CASE, et leurs deux portes chacun :**

| Geste | Glissé / clic | Clavier / menu |
|---|---|---|
| **cacher** (422, 811.1.b) | glisser la carte de main sur la case — elle ne devient une cible qu'au glissé d'une carte que `gestures` dit cachable **là** (`drag.js` `#la-case-hidden-est-un-second-verbe`) | « Cacher vers … » au menu contextuel, qui couvre aussi la Champion Zone |
| **jouer depuis la case** (811.1.b, 811.6) | clic sur la face, qui n'est un bouton que quand ses `gestures` portent un `play` offert | `Entrée` / `Espace` sur la face focalisée, ou « Jouer vers … » au menu |

La destination d'un `play:` depuis la case **n'est pas un choix** (811.1.d.1) : l'identifiant recopie
celle que l'offre sert, et l'écran n'en propose aucune. La bulle dit **pourquoi** le prix change
(« sans son coût de base, 811.1.b ») sans imprimer de montant : le serveur n'en sert aucun, et ce qui
resterait dû se lit dans le paiement comme pour toute carte. **Dans une fenêtre** (811.6), la face
porte `data-playable` — la marque suit l'offre — et reste lisible quand le thème atténue le plateau.

<a id="la-case-hidden-fermee-par-un-saboteur"></a>
**UNE CASE FERMÉE PAR `Noxus Saboteur` N'A AUCUNE MARQUE** (⚖️ n°2 de la task-174, A) : le `play:` est
absent de l'offre (054.1, `.agent/moteur/08-cacher-et-face-cachee.md#le-saboteur`), donc la face
n'est pas un bouton, exactement comme une carte cachée ce tour-ci (811.1.b). **Remontée ouverte (B)** :
distinguer les deux causes demanderait un motif servi sur la carte cachée — l'équivalent
d'`unplayable` pour une carte du Board — et rejoint `#pourquoi-pas-jouable`.

### Les remontées au design encore ouvertes

Ce que le thème n'a pas, il ne l'a toujours pas. **Chaque entrée nomme ce qu'une spécification doit
trancher**, et ce qui vit dans `public/css/rb-bd-*.css` en attendant est un **symptôme**, jamais un
composant (`.agent/frontend.md` : on surcharge ce qui n'existe nulle part, jamais ce que le thème
dirait autrement).

<a id="unite-blessee"></a>
### L'état d'une unité se LIT sur la carte — un nombre, des mots, des onglets

**Les sept états d'une unité sont rendus aux deux Locations du Board** (task-177), par une seule fonction
(`reading.js applyUnit()`, appelée par `cards.js applyState()`) sur ce que `RiftboundUnitState` sert à la
garnison et à la Base (`src/Plugin/Riftbound/.agent/routing.md#ce-que-lecran-lit`). Chaque composant est
**absent du thème** et vit dans `public/css/rb-bd-unit.css` — à remonter au design sous ces noms :

| État | Rendu | Composant |
|---|---|---|
| Might courante, écart à l'imprimée | UN nombre au coin libre, ▲/▼ et la couleur (§17) | `.rb-bd__stat`, `.is-up` / `.is-down` |
| blessée (143.1) | le couple « dégâts / Might » à la même place — une marque, jamais deux | `.rb-bd__stat-dmg` |
| les causes de la Might | au panneau `I`, sous la fiche de corpus (`preview.js` `#les-causes-au-panneau`) | `.rb-bd-causes` |
| Stunned (424.1.b) | le mot « stun · ne frappe pas », le chiffre intact (424.1.c) | `.rb-bd__mark--stun` |
| Empowered, compteur(s) de Buff | « empowered », « buff » ou « buff ×N » (427.1.b.2) | `.rb-bd__mark--emp`, `--buff` |
| équipée (435.1.b) | un onglet par attaché À CÔTÉ du porteur, nom et Might Bonus, borné à deux puis « +N » | `.rb-bd__attached` |
| interdite de Move (144) | rien sur la carte : l'entrée « Déplacer » du menu, grisée avec `move_forbidden` | — |

**Les onglets d'attachés dépassent À CÔTÉ et non dessous**, écart nommé à la maquette de la T0 : une bande
de garnison n'a qu'une hauteur de carte. Un onglet porte l'`instanceId` de l'attaché, donc il se désigne, se
consulte et porte ses gestes comme toute carte.

**Ce qui reste ouvert** : `mightCauses` nomme l'imprimée, le Buff et chaque attaché, et sert le reste des
couches (`+X this turn`, un mot-clef de Combat, une Empowered Ability, un `[Level N]`) en UNE entrée
`effects` — le décomposer demande au `LayersResolver` de rendre sa trace, un chantier de moteur.

<a id="lxp-nest-pas-dessinee"></a>
**L'XP D'UN JOUEUR SE POSE AVEC SES RESSOURCES** (task-177, ⚖️ n°5) : une quatrième `.rb-runes__stat`
(`[data-xp]`) dans la colonne des compteurs de runes, aux deux sièges (729.2) — jamais sur la piste de score,
qui compte ce qui gagne (471). Le seuil d'un `[Level N]` se lit sur l'unité qu'il fait monter, par la cause
`effects` du panneau `I`, sans être nommé à part (voir ci-dessus).

<a id="le-panneau-des-reponses"></a>
**LE PANNEAU DES RÉPONSES — toute réponse sans carte est un bouton du bandeau** (task-172,
[ADR 0101](../../../../docs/adr/0101-awaiting-detail-sert-les-reponses-sans-objet.md)). `public/js/session/answers.js` rend
dans `[data-turn-actions]`, devant le contrôle principal, un bouton par verbe que `awaiting.detail.answers` sert
(`keep`, `done`, `pay`, `accept`, `decline`, `amount`) et par entrée que le `detail` énumère (modes, cases, joueurs,
parts d'une répartition) ; il nomme la source et son contrôleur quand la carte est adverse. Il ne prend une question
que si aucun module ne la prend : une candidate qu'une case dessine reste à la désignation, une candidate sans case y
devient une face (`#designer-partout`).
Aucun bouton n'est pré-choisi ni focalisé ; les réponses se parcourent au `Tab` et s'activent à `Entrée` / `Espace`,
sans touche nouvelle. **Remontée au design** : le thème n'a aucun composant pour une rangée de réponses — le panneau
emploie le bouton du bandeau (`btn-outline-light btn-sm`) et les utilitaires de Bootstrap (`d-flex flex-wrap gap-2`),
et une borne de montant ou une répartition longue étire le bandeau (`.rb-bd-turn`, une seule ligne). Ce que la
spécification doit trancher : une surface de réponses — sur l'item de la Chain, sous la ligne d'attente ou en panneau
contextuel (UX §55) — et un contrôle de nombre.

<a id="designer-partout"></a>
**UNE CANDIDATE SERVIE SE DÉSIGNE OÙ QU'ELLE SOIT** (task-173). `public/js/session/designate.js` est la seule
désignation de l'écran, sous `target` (355.8) comme sous `choice` (423.1.a et ses énumérateurs) : il cherche le nœud
qui porte l'`instanceId` servi — une unité, un gear, le carton d'un Battlefield (`.rb-bd__bfcard`), la Legend Zone,
la Chain, la main, une ligne du tiroir du Trash — et le marque `.fx-target`, au clic et à `Entrée` / `Espace`. Le
tiroir s'ouvre sur le premier Trash qui porte une candidate, une fois par question, et se referme quand elle est
tranchée. Ce qu'aucune case ne dessine — le dessus d'un deck, un lot regardé ou révélé, la main d'en face — devient
une FACE du panneau des réponses, dans l'ordre servi (⚖️ n°1 de la task-173, tranché en A). L'objet d'une question
qui n'est pas une candidate (l'unité en suspens d'un Replacement, le membre d'un « *for each* ») prend `.fx-select`.
Le glissé de la main vers la défausse reste l'alternative d'une candidate de la main (`discard.js`). **Remontées au
design** : une face hors d'une case n'a aucun composant (une hauteur posée dans `rb-bd-target.css`, et le bandeau
s'étire) ; `.fx-target` est employé sur une ligne de tiroir et sur un carton de lieu, deux contextes que le thème n'a
pas dessinés ; `.fx-select` y dit « l'objet de la question », un sens que la section 30.4 ne lui donne pas ; et un item
de la Chain désigné par sa SOURCE (`Not So Fast`) marque la carte du plateau sans rien qui la relie à l'item — la
surimpression de B (`#refonte-chaine-et-trash`) reste la cible.

<a id="predire-au-navigateur"></a>
**UNE PRÉDICTION SE RÉPOND AU PANNEAU, SES CARTES Y SONT DES FACES.** « *Je garde le reste* »
(`predict:{rang}:keep`, 437.1.a) est un bouton du panneau des réponses (`#le-panneau-des-reponses`), dessiné
**seulement** quand l'attente sert le verbe `keep` — il l'est sur un « *You may play one* » et pas sur un « *Put 1
into your hand* » (lot regardé, task-136), et c'est `answers` qui le dit. Les candidates, le dessus d'un deck, n'ont
aucune case (128.4 — servies au seul siège attendu, ou aux deux après un `reveal`, 425.1) : elles sont des faces du
même panneau, dans l'ordre du regard (`#designer-partout`).
**Aucun siège CPU n'y mène** : `keeps_top_card` garde tout.

<a id="nommer-une-case-en-resolution"></a>
**UNE DESTINATION SE NOMME AU PANNEAU** (451.1). L'attente `choice` qui sert `locations[{id, index, name}]` se répond
par un bouton par case (`location:{rang}:{id}`, `#le-panneau-des-reponses`) : le `name` servi d'un Battlefield, et
« Base » pour la Base, qui n'en imprime aucun (141.1) — l'étiquette est une décision d'écran. Ce qui reste ouvert est le
geste **direct** sur la case (`.rb-bd__bf`, la Base), un contexte de `.fx-target` sans carte : une case n'est pas une
candidate, et la désignation ne marque que des objets. Un siège CPU y mène sur les deux paires de mesure (la 440.2.b.1 fait nommer la case d'un token,
`first_location` prend la Base).

<a id="un-plateau-pre-monte-et-son-cpu"></a>
**UN PLATEAU PRÉ-MONTÉ MET EN FACE UN CPU DONT AUCUNE CARTE N'EST REFUSÉE**, ou nomme celles qu'il suppose absentes : le
CPU joue ce que le moteur lui offre, donc une carte qui entre déplace la partie et son checkpoint — la règle, et la
table des scénarios qui y dérogent, sont dans [`tests/js/e2e/scenarios/README.md`](../../../../tests/js/e2e/scenarios/README.md#un-cpu-en-face).

<a id="designer-un-joueur"></a>
**UN JOUEUR SE DÉSIGNE AU PANNEAU** (355.9.a). L'attente `target` qui sert `players[{index}]` se répond par un bouton
par siège (`target:{rang}:player:{siège}`, `#le-panneau-des-reponses`), étiqueté du nom servi du siège et « (vous) »
pour le sien — se désigner soi-même est légal sur « *choose a player* » et le panneau ne le suggère pas. Ce qui reste
ouvert est une affordance de désignation sur la rangée ou la piste de score d'un joueur, un contexte de `.fx-target`
sur du chrome. Un siège CPU prend la première offerte (l'adversaire).

<a id="un-cout-de-base-optionnel-au-navigateur"></a>
**UN COÛT DE BASE OPTIONNEL SE PAIE OU SE DÉCLINE AU PANNEAU** (383.3.a). L'attente `pay` sert `answers` —
`["pay", "decline"]`, `pay` seulement si le pool couvre — et le panneau compose `basecost:{verbe}:{instance}` sur
l'item Pending de `chain.items[]`. Décliner n'est ni un `unplay:` (445.2.a) ni `Échap` : la 383.3.a.2 déclare la
capacité « *to have not triggered* ». Sur `equipement-offert`, équiper `B.F. Sword` ouvre la question de `Grand
Duelist`, et deux parcours y répondent (`session-equip.spec.js` `#la-question-de-la-legend-a-ses-boutons`). Ce qui
reste ouvert est la place : la question porte sur la CAPACITÉ (377.3.a.1), et deux boutons **sur l'item** de la
surimpression de la Chain la diraient mieux qu'un bandeau.

<a id="sarreter-de-designer"></a>
**« JE N'EN DÉSIGNE PAS DAVANTAGE » EST UN BOUTON** (355.13). L'attente `target` qui désigne « *jusqu'à N* » sert
`remaining` et le verbe `done` ; le panneau compose `target:{rang}:done` (`#le-panneau-des-reponses`). C'est un geste
**positif**, jamais `Échap` : la 355.15 fige ce qui est déjà désigné. Ce qui reste ouvert tient au GROUPE (355.11) :
sous « *at the same location* », la première désignation retire des marques sans qu'aucune carte ne bouge, et rien ne
le dit. Un siège CPU y mène sur les deux paires de mesure (`Singularity`, `Lux Proving Grounds`) et ne répond jamais
`done` tant qu'une candidate reste ; le plateau `reponse-arreter` y mène un siège humain.

<a id="repartir-un-split-au-navigateur"></a>
**UNE RÉPARTITION SE DIT AU PANNEAU** (355.14.e). L'attente `choice` qui sert `candidates[{instanceId, name, min,
max}]` et `remaining` (le MONTANT restant) se répond par un bouton par candidate et par montant de SA borne servie
(`split:{rang}:{instance}:{montant}`, `#le-panneau-des-reponses`) — l'écran ne calcule rien, la 355.14.g est déjà dans
`min`. L'entrée d'offre porte `splitInstanceId` et pas `instanceId` : aucun menu contextuel ne s'y pose. Ce qui reste
ouvert est le geste sur la carte elle-même (un nombre posé sur la cible). Un siège CPU y mène dès qu'une
liste porte `Volibear, Furious`.

<a id="unless-a-lautre-siege"></a>
**« *… UNLESS ITS CONTROLLER …* » SE RÉPOND AU PANNEAU, ET LE PANNEAU NOMME LE SORT ADVERSE.** `Shakedown` et `Hard
Bargain` ouvrent la 383.3.a.3 au contrôleur de la cible ; le panneau lui sert « Accepter » / « Décliner »
(`rescost:{verbe}:{source}`) et nomme la source et son contrôleur — « *« Shakedown » — sort de …* » —
(`answers.js` `sourceLine()`). Accepter y **évite** l'instruction au lieu de la débloquer : le libellé suit le verbe
servi, jamais une supposition sur ce qu'il produit. Ce qui reste ouvert est de dire CE QUE chaque réponse empêche,
que le serveur ne sert pas. Un siège CPU subit toujours (`declines_optional_costs`).

<a id="un-mode-a-lautre-siege"></a>
**UN MODE SE CHOISIT AU PANNEAU, Y COMPRIS À L'AUTRE SIÈGE** (355.3). Les `modes[{rank, steps[]}]` servis deviennent un
bouton chacun (`mode:{rang}:{rank}`), libellé « Mode {rank} » et ses identifiants d'instruction, et le panneau nomme
la source et son contrôleur quand la carte est adverse (`Party Favors`). Ce qui reste ouvert : un identifiant
d'instruction (`draw`, `channel`) ne dit pas que les deux joueurs en profitent. Un siège CPU répond `first_mode`.
Le refus `source_not_at_a_battlefield` a sa phrase (`api.js`) ; le motif grisé `not_at_a_battlefield` est un
`UnplayableReason`, que l'écran **imprime** sans le traduire (`UnplayableReason` `#ferme`).

<a id="emprunter-au-navigateur"></a>
**UNE CAPACITÉ EMPRUNTÉE SE NOMME PAR SA CARTE PRÊTEUSE** (479.3, `context-menu.js` `#emprunter`) :
quand `gestures` porte `borrowedCardId`, le menu compose `activate:{instance}:borrowed:{cardId}:{rang}`
et l'entrée dit « Activer — capacité de … » avec le nom que le plateau sert pour cette carte (son
identifiant de corpus si aucune carte décrite ne le porte). Deux prêteurs de même rang donnent deux
entrées distinctes. **Remontée au design** : l'entrée ne dit pas QUELLE capacité de la prêteuse — le
serveur ne sert aucun libellé de capacité, seulement la carte du texte.

<a id="un-kill-de-cout-au-navigateur"></a>
**LE KILL QUI DÉSIGNE SE DÉSIGNE SUR LE PLATEAU** : le coût de `Malzahar, Fanatic` pose l'attente
`choice` avec des candidates du **Board** — publiques (107.1.d), servies aux deux sièges —, et la
désignation les marque là où elles sont (`#designer-partout`). Aucune liste ne porte la carte ; le
geste est celui que `Cull the Weak` fait jouer à un humain (`tuer-une-unite`).

<a id="un-tour-supplementaire"></a>
**UN TOUR SUPPLÉMENTAIRE SE LIT DANS LE BANDEAU** (task-177, ⚖️ n°6) : « T7\* » — l'astérisque de la 738,
`.rb-turnbar__extra` sur `[data-turn]` — et « puis {siège} » (`.rb-turnbar__next`, `[data-turn-next]`) tant
que la file est déformée. Le « \* » est STOCKÉ (`additionalTurn`, schéma 1.71,
[ADR 0104](../../../../docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md)) : la file seule ne le dit pas.

<a id="chaque-joueur-regarde-au-navigateur"></a>
**LE LOT DE L'ADVERSAIRE SE RÉPOND AU PANNEAU** (task-150, `Promising Future`) : la question de la
437.1 est posée à CHAQUE siège, l'un après l'autre, au même rang — donc un joueur humain reçoit une
attente `choice` au milieu de la résolution d'un sort qui peut être ADVERSE, sur le dessus de SON deck
(128.4, masqué pour l'autre siège). Ses candidates sont des faces du panneau, sans « *keep* »
(« *chooses one* » n'est pas un « you may ») ; le plateau `lot-regarde` y mène un humain sur sa carte.

<a id="une-valeur-de-prevent"></a>
**UN PREVENT ET LES FENÊTRES DU TOUR SE LISENT LÀ OÙ ILS S'APPLIQUENT** (task-177, ⚖️ n°8) : « prévient N »
est un mot de l'unité (`.rb-bd__mark--prev`, `units[].prevent`, 438.3) ; les fenêtres qu'un effet retardé ouvre
à un joueur — `Jayce, Man of Progress`, `Temporal Portal`, `Guerilla Warfare`, `Unyielding Spirit` — sont des
lignes d'état de son BoardPlayer (`.rb-bp__cond--info`, `seats[i].conditions`), avec leur source et leur règle.

<a id="un-membre-demande"></a>
**UNE QUESTION « *FOR EACH … YOU MAY* » SE RÉPOND AU PANNEAU, SUR SON MEMBRE** (702.2.b, `Overt Operation`). Le
panneau compose `rescost:{verbe}:{memberInstanceId}` et non l'instance de la source, et l'unité demandée est marquée
`.fx-select` sur le plateau pendant chacune des N questions (`#designer-partout`).

<a id="chaque-siege-designe-au-navigateur"></a>
**« *EACH PLAYER KILLS ONE OF THEIR UNITS* » SE DÉSIGNE SUR LE PLATEAU** (task-154, `Cull the Weak`,
`Acceptable Losses`) : l'arrêt `each_seat_choice` pose à chaque siège tour à tour une attente `choice`
dont les candidates sont ses unités ou gear du **Board** ; la désignation les marque là où elles sont,
et le panneau nomme la source et son contrôleur quand le sort est adverse (`#designer-partout`, plateau
`tuer-une-unite`). Ce qui reste ouvert : dire « *désigne une de tes unités à TUER* » — le verbe de
l'instruction n'est pas servi, et la marque dit « Désigner ».

<a id="decliner-au-navigateur"></a>
**« *EACH PLAYER MAY RETURN A UNIT* » SE DÉCLINE AU PANNEAU** (412.1, `Whirlwind`) : le verbe `keep` y est servi et le
panneau compose `predict:{rang}:keep`, libellé « Garder » — un libellé par verbe, pas par question. Les candidates
du Board de cette attente se désignent sur le plateau (`#designer-partout`).

<a id="arreter-de-tuer-au-navigateur"></a>
**« *KILL ANY NUMBER OF FRIENDLY UNITS* » S'ARRÊTE AU PANNEAU** (355.13, `Commander Ledros`) : le verbe `keep` est
servi sous l'attente du coût et le panneau compose `predict:{rang}:keep` — l'identifiant du moteur, qui n'est **pas**
un `choice:{rang}:keep`. Les unités du Board se désignent sur le plateau (`#designer-partout`) ; reste ouverte la
remise déjà acquise (`detail.killed` du journal, non servie).

<a id="designer-dans-son-trash-au-navigateur"></a>
**« *RECYCLE 3 FROM YOUR TRASH* » SE DÉSIGNE DANS LE TIROIR** (task-156, `Dr. Mundo, Expert`). L'arrêt
`trash_choice` sert des `choice:{rang}:{instance}` dont les cartes sont dans le Trash du siège (108.2.d) :
la question ouvre le tiroir, ses lignes se marquent, il se redessine d'une question à l'autre et se
referme quand la dernière est tranchée ; `remaining` est imprimé par la ligne d'attente
(`#designer-partout`, plateau `recycler-du-trash`). Ce qui reste ouvert est la vue qu'on PARCOURT
(`#refonte-chaine-et-trash`).

<a id="designer-un-battlefield-au-navigateur"></a>
**« *CHOOSE A BATTLEFIELD* » SE DÉSIGNE SUR LE CARTON DU LIEU** (task-157). Une attente `target` peut
offrir le carton d'un Battlefield (`target:{rang}:{instance}`, `location: battlefield:N` — `Stormbringer`,
`Siphon Power`, `Stare Down`) : `.rb-bd__bfcard` porte l'instance servie et se marque, au clic comme au
clavier (`#designer-partout`, plateau `designer-un-battlefield`).

<a id="deux-cartes-cachees-au-navigateur"></a>
**UNE FACEDOWN ZONE QUI PORTE DEUX CARTES LES MONTRE DÉCALÉES DANS LA MÊME CASE** (107.3.b.1,
`Bandle Tree`) : `facedown.cards` en sert une entrée par carte, chacune a sa face et ses gestes.
**Remontée au design** : le thème n'a aucune pile de cartes dans une case — le décalage de
`rb-bd-hz.css` (un pas de 28 % de la case) est un symptôme, et la seconde carte recouvre le centre de
la première ; le plafond que le lieu porte n'est dit nulle part.

<a id="un-remplacement-optionnel-au-navigateur"></a>
**UN REPLACEMENT OPTIONNEL SE RÉPOND AU PANNEAU** (371.2.a, `The Boss`, `Unlicensed Armory`) : `answers` sert
`accept` seulement si le pool couvre et que la source est prête, `decline` toujours, et le panneau compose
`replace:{verbe}:{replacement.instanceId}` ; les taps de la 445.2.c se font sur les runes, comme pour tout paiement.
L'unité EN SUSPENS — elle n'est pas morte (370.1.c) — est marquée `.fx-select` pendant la question
(`#designer-partout`).
Plusieurs Replacements sur la même mort (372) posent la MÊME question avec N réponses : chacun est une
candidate (`detail.candidates`, rang 0) — sa source sur le plateau se désigne, une entrée retardée devient une
face du panneau (`answers.js` `#les-faces-sans-case`) — et `decline` reste un verbe quand tous sont optionnels ; aucun JS
propre ([ADR 0102](../../../../docs/adr/0102-schema-1-70-les-regles-partielles-d-ogs-et-d-ogn.md)).

<a id="un-montant-au-navigateur"></a>
**« *PAY ANY AMOUNT OF [A]* » SE PAIE AU PANNEAU** (204.3.a, `Bullet Time`, `Hextech Anomaly`) : l'attente sert le verbe
`amount` et la borne `amount: {min, max}` — jamais N verbes —, et le panneau dessine un bouton « Payer X » par valeur
de la borne (`rescost:amount:{X}:{source}`), plus « Décliner ». Ce qui reste ouvert est un contrôle de nombre qui ne
soit pas une rangée de boutons quand la borne est grande.

<a id="decliner-une-defausse-de-base-au-navigateur"></a>
**« *YOU MAY DISCARD 1 TO …* » POSE DEUX QUESTIONS À LA SUITE** (`Super Mega Death Rocket!`) : la première se répond au
panneau (« Accepter » / « Décliner »), la seconde est la défausse ordinaire de `discard.js`. Ce qui reste ouvert est de
dire que la seconde suit un oui.

<a id="ce-quune-revelation-montre"></a>
**CE QU'UN PAS A MONTRÉ SE MONTRE EN SURIMPRESSION** (task-177, ⚖️ n°11, schéma 1.71,
[ADR 0104](../../../../docs/adr/0104-schema-1-71-ce-que-le-pas-a-montre.md)) : une révélation (425.1) et un
bannissement (428) notés par le pas qui les a produits (`shownThisStep`) sont servis en `projection.shown` et
rendus par `shown.js` dans `.rb-shown`, parente de `.rb-chain`, jusqu'au prochain geste du spectateur. Ce n'est
pas une décision : rien n'entre dans `session_decisions`.

**Ce qui reste ouvert** : la **main d'un autre joueur** révélée par la 425.3.a n'a toujours pas de case ; ses
candidates atteignent le panneau des réponses (`#designer-partout`), et la surimpression montre désormais
la main ENTIÈRE le temps du pas qui l'a révélée — le contenant durable qu'une main d'en face demanderait
(le B du ⚖️ n°1 de la task-173) n'existe pas.

<a id="la-pile-a-perdu-son-plateau"></a>
**LA PILE MIXTE N'A PLUS DE PLATEAU PRÉ-MONTÉ** (task-86, mesuré). §12.13 promet que la
surimpression montre la pile **entière**, capacité comprise, et le seul état du dossier qui tenait
un sort **et** une déclenchée était `cible-attendue`. Les capacités retardées (391) rendent
`Confront` jouable, le siège CPU pose une unité de plus, et la déclenchée du Legend part
**après** que le sort a résolu au lieu de s'empiler dessus — l'état tient désormais **un** item.

La seule pile à deux qui subsiste (`attaque-cible`, séquences **186-190** — une fenêtre et non plus
deux depuis la task-128) est faite de deux **capacités**, donc sans aucune face à dessiner : le
parcours ne peut plus éprouver la **ligne sans face** à côté d'une carte. Il garde tout ce que §12.13
promet sur la pile SERVIE — l'inversion, les ordinaux, le compte de faces, le mot d'état, le voile —
et l'écart est nommé plutôt que retiré en silence (`session-read.spec.js`
`#la-pile-a-perdu-son-plateau`).

**ET LE SMART PASS A PERDU LE SIEN AU MÊME TITRE** (task-128, mesuré) : l'état que
`move-et-showdown` nommait `showdown-smart-pass` prouvait une **absence** — une fenêtre de la 347
que le siège tenu n'avait jamais vue —, et le Smart Pass ne tire que si l'offre de ce siège ne porte
**que la passe** (`src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#le-smart-pass`). `Lux Proving Grounds` tient deux `Stupefy`
jouables en Showdown (347.1), donc le siège EST interrogé : l'état s'appelle désormais
`showdown-referme` et le parcours affirme ce qui est vrai — **deux** passes consignées, celle du CPU
(`only_legal_action`) et celle du joueur (`decidedBy` nul). Le Smart Pass reste écrit et testé au
moteur ; ce qu'aucun plateau pré-monté ne montre plus est son **effet à l'écran**.

**Ce qui rendrait les deux n'est pas un producteur mais un SCÉNARIO** : une suite de gestes qui
empile délibérément un sort Pending et une déclenchée pour la première, et un plateau dont la main du
siège tenu n'a **rien** à jouer dans une fenêtre pour la seconde. `app:e2e:stage` ne fabrique aucun
état (`StagedScenario` `#rien-nest-fabrique`), donc il faut les jouer.

<a id="un-sort-joue-en-resolution-au-navigateur"></a>
**UN SORT JOUÉ EN RÉSOLUTION N'A JAMAIS ÉTÉ VU À L'ÉCRAN** (task-161) : `Kai'Sa, Evolutionary` pose un sort Pending
au-dessus d'une résolution PARQUÉE (`moteur/19-play-en-resolution.md#un-sort-joue-en-resolution`) ; le chemin est tenu
par le moteur et par `POST /action` (`GameSessionSpellPlayedInResolutionTest`), et aucune liste ne porte la carte. Un
« *any number* » (`Fox-Fire`) se ferme au bouton « Arrêter là » (`done`, `#sarreter-de-designer`). Ce qui reste à
regarder est ce que la surimpression de la Chain dit de l'item parqué.

<a id="les-nouveaux-choix-au-navigateur"></a>
**LES NOUVEAUX CHOIX SE REFONT TOUS, ET LE PANNEAU N'A PLUS DE « GARDER »** (753 RUP5, `Mystic Reversal`) : l'arrêt
`new_choices` ne sert plus le verbe `keep` sous l'attente `target` — l'ancienne cible est une candidate marquée comme
les autres, et la rechoisir est un clic de désignation. `public/js/session/answers.js` sait encore composer
`target:{rang}:keep` (et `tests/js/unit/session-answers.test.js` l'affirme) : un chemin mort, que le serveur n'offre
plus et refuserait, à retirer par une task d'écran ([task-226](../../../../docs/tasks/task-226-les-nouveaux-choix-se-refont-tous.md#ecarts)).
`Twisted Fate, Gambler` (un item Pending
au-dessus de celui qui résout) et `Divine Judgment` (jusqu'à huit questions `choice` par siège, dont deux sur la MAIN)
n'ont jamais été vus à l'écran : aucune liste ne porte ces cartes. Leurs candidates se marquent là où elles sont
dessinées — le Board, la main — par la désignation (`#designer-partout`).

<a id="le-power-bi-domaine-au-navigateur"></a>
**LE POWER D'UNE CARTE BI-DOMAINE SE LIT « L'UN OU L'AUTRE »** (135.2.e.6.c) : la ligne d'attente écrit `powerOneOf`
en toutes lettres — « 1 Mind ou Order » —, sans symbole de domaine, à côté de l'Energy (`translate.js`
`remainingCostLine()`). Le geste ne change pas : le joueur tape la rune qu'il veut.

<a id="une-fois-par-tour-au-navigateur"></a>
**CE QUE LA TASK-165 SERT SANS L'AVOIR JAMAIS MONTRÉ** : une CAPACITÉ visée par un contre (`Not So Fast`) se désigne
par sa SOURCE, donc l'écran marque la candidate sur le plateau et non sur la pile (`#designer-partout`), sans rien qui
la relie à l'item ; un Equipment offert en
`[Reaction]` par `Jax, Unmatched` se joue comme toute Reaction. Le refus `ability_already_used_this_turn` a sa phrase
(`api.js`) ; le motif grisé `already_used_this_turn` est un `UnplayableReason`, imprimé tel quel par le menu
contextuel (`UnplayableReason` `#ferme`). Les chemins sont tenus par le moteur
(`SpiritforgedRanksThirtySixToFiftyNineTest`).

<a id="deux-fenetres-du-tour-au-navigateur"></a>
**CE QUE LA TASK-166 SERVAIT SANS LE MONTRER** : les deux fenêtres du tour (`Jayce, Man of Progress`,
`Temporal Portal`) et le Score que `Tianna Crownguard` interdit (« ne marque pas », `.rb-bp__cond`, 473.1) se
lisent sur le BoardPlayer depuis la task-177 (`#une-valeur-de-prevent`). **Reste ouvert** : la carte du Trash que
`Rumble, Hotheaded` désigne à l'étape 2 se désigne dans le tiroir comme toute candidate, sans bulle qui dise
« *le Mech que vous jouerez si vous recyclez* ».

<a id="piocher-dans-un-lot-au-navigateur"></a>
**CE QUE LA TASK-167 SERT SANS LE MONTRER** : la prise de `Called Shot` est une PIOCHE dans le lot regardé — la
question est servie sous la forme existante du choix dans un lot, sans libellé qui dise « *piocher* » plutôt que
« *jouer* ». Consigné, zéro ligne de JS ([task-167](../../../../docs/tasks/task-167-renata-glasc-the-zero-drive-jaull-fish-et-les-sept-suivantes-de-sfd.md#mesures)).

<a id="le-bannissement-na-aucune-case"></a>
**LE BANNISSEMENT A SON TIROIR** (task-177, ⚖️ n°10) : un `offcanvas` À PART du Trash (`#banishment`,
`banishment.js`), ouvert par un bouton du bandeau qui porte le compte des deux sièges ; `seats[i].banishment`
est servi aux deux (108.6.e). Il ne montre que l'état : un bannissement suivi d'un rejeu dans le même pas se
voit dans la surimpression de `#ce-quune-revelation-montre`.

<a id="pourquoi-pas-jouable"></a>
**POURQUOI UNE CARTE DE LA MAIN EST GRISE SE LIT SUR ELLE** (task-177, ⚖️ n°9) : une carte que le moteur
n'offre pas porte `.rb-bd-hand__card--unplayable` et sa COUCHE en un mot (`.rb-bd-hand__why--{layer}` : « à
payer », « pas maintenant », « aucune cible », « interdit », « jamais », « pas depuis la main »), réécrite à
chaque état ; le motif fin (`reason`) reste imprimé tel quel au menu contextuel.

**`[data-playable]` N'A QU'UN PRODUCTEUR — la face d'une carte cachée dont `gestures` porte un `play`
offert (`#la-case-hidden`) —, et c'est la remontée la plus coûteuse de cette liste.** Le thème ne connaît
cette marque que sous sa forme **négative** (`.rb-bd[data-state^="showdown"] .rb-bd__face:not([data-playable])
{ opacity: .42 }`), donc tout le plateau s'atténue dès qu'un Showdown s'ouvre ou qu'un état est Closed.
**Ce qui le débloquerait est une DONNÉE** : les unités du Board n'ont pas d'`unplayable` — seul le Move
restreint est servi grisé (`move_forbidden`) —, et reposer la marque sans elle demanderait de décider *ce qui
est jouable* dans le navigateur. Le motif d'une case fermée par un Saboteur
(`#la-case-hidden-fermee-par-un-saboteur`, B) attend la même donnée.

<a id="cibler-au-clic"></a>
**CE QUE LA CIBLE VA SUBIR N'EST PAS DIT.** L'affordance de cible existe (`.fx-target`, section 30.4)
et le rang de l'instruction est rendu en texte ; ce qui manque est de relier le surlignage à la
surimpression de §12.13, seule à savoir ce que l'item pendant fera de la cible — l'action ne le
porte pas, et délibérément (`RiftboundTargetActions` `#pas-la-carte`). **La troisième affordance de
UX §94 reste sans producteur** — `.fx-target.is-chosen`, « celui qui est retenu » : désigner referme
la question dans le même pas, donc il n'y a rien à marquer après.

<a id="deplacer-une-unite"></a>
**RIEN À L'ÉCRAN NE DIT *OÙ* UNE CASE ENVERRA LA CARTE.** Le chemin sans souris l'annonce par
`aria-label` (« Déplacer *X* vers *Ionia* (Battlefield 1) ») : un lecteur d'écran l'entend, un œil ne
le lit pas. L'**affordance de destination** n'a aucun composant dans le thème, et le nom du lieu est
servi — c'est le rendu qui manque, plus la donnée. Le thème allume un emplacement valide sur
`.rb-bd__slot` (`.fx-drop`, RFT-UX-004), mais une case de Battlefield est un `.rb-bd__bf` et n'en est
pas un ; et il n'a aucun **état de survol** pour dire *laquelle* de ces cases recevra la carte
(`rb-bd-drop.css` en attendant).

**UN COMPOSANT « MENU CONTEXTUEL » ANCRÉ À UN POINT.** Le thème porte la liste (`.dropdown-menu`),
ses entrées (`.dropdown-item`) et leur état désactivé, tous employés tels quels ; ce qu'il n'a pas
est l'**ancrage** — sa seule liste flottante est le `dropdown` de navbar (§8), que Popper accroche
sous un bouton, et un clic droit n'a pas de bouton. `.rb-bd-menu` porte donc trois propriétés dans
`app.css` (`position`, `z-index`, `margin`) et rien d'autre. Les trois questions qu'un dropdown de
navbar ne pose pas : la largeur, l'ombre, et le comportement au bord de l'écran — ce dernier
**mesuré** : une carte de main du siège du bas ouvre un menu qui descend sous le pli, dans la zone
même où la question se pose le plus.

<a id="ordonner-des-declenchements"></a>
**UN CONTENANT POUR LES PANNEAUX DE DÉCISION EN COURS DE PARTIE.** La section 30.7 donne la
**liste** d'ordonnancement (`.rb-order`, `__n`, `__btns`, `__btn`, `__grip`), employée sans une
propriété de surcharge ; ce qu'elle ne donne pas est la boîte qui la porte. La section 30.6 est dans
le même cas — les composants de la modale de paiement (`.rb-pay__*`) existent, son contenant non —
donc ce n'est pas un oubli isolé mais **une case vide du thème**, et §12.12 promet pourtant « *un
composant chacun* » pour les neuf attentes. Le seul overlay du thème est celui de la **mise en
place** (`.rb-setup`, section 28), emprunté par ses deux règles génériques (un fond fixe, une boîte
bordée) : **zéro ligne d'`app.css`**, mais le nom ment. Trois questions à trancher : le contenant se
partage-t-il avec la modale de paiement, porte-t-il un rail d'étapes (`.rb-steps` est propre à la
117), et que devient `.rb-order__grip` si le glisser n'est jamais écrit — le thème le dessine
(`cursor: grab`) et **rien ne l'écoute**, les BOUTONS étant le chemin principal.

<a id="colonne-outils"></a>
**LA COLONNE D'OUTILS DU PLATEAU** — un composant entier hors thème. **Sa position est une décision
de Raulnet (2026-08-16), vérifiée à l'écran** : tout à gauche du cadre, la piste de score à sa
droite, donc l'ordre des pistes est `outils | rail | aire de jeu`, porté par l'ordre du **document**
(pas un `order` CSS, qui séparerait le visuel de la tabulation) et verrouillé par un test de page.
Le thème ne connaît qu'une colonne de chrome dans le cadre 16/9, la piste de score
(`.rb-bd__rail`, section 27), et n'a **rien** pour les commandes qui agissent sur la *partie* plutôt
que sur le *jeu*. `public/css/rb-bd-tools.css` la porte, chargé par la seule vue de partie : la
poser dans `app.css` donnerait une troisième piste à tout plateau rendu ailleurs.

**Son coût est nommé** : `--bd-w` dérive de `--bd-h`, donc le cadre garde ses dimensions et la place
vient de l'**aire de jeu**, qui perd ~3 % de largeur. L'alternative — poser la colonne hors du
cadre — aurait décentré le plateau et cassé le seul invariant du composant. Elle **accueille plus
d'un bouton** (le retour arrière, l'aide) : c'est une pile et non une commande isolée, et la
remontée doit porter le côté et l'ordre, pas seulement le composant.

<a id="modale-sans-fondu"></a>
**AUCUNE MODALE DE CET ÉCRAN NE SUPPORTE `fade`, ET LA CAUSE N'EST PAS ÉTABLIE.** Bootstrap attend
la fin de la transition d'ouverture avant de se déclarer ouvert ; cet instant n'arrive jamais ici,
donc ni `Échap` ni `hide()` ne referment (`preview.js` `#louverture-doit-finir`). **Mesuré** sur
`#rollback-modal` par une sonde Playwright : `_isTransitioning: true` / `_isShown: true` deux
secondes après `Échap`. Les trois modales de cet écran sont contournées une à une en s'écrivant
**sans `fade`** — et **aucune ne l'est à la source** : la quatrième naîtra avec le même défaut tant
que le thème ne le corrigera pas. La modale d'aperçu, elle, est **partagée** avec les écrans de
carte et de deck et doit garder son fondu ailleurs, donc son contournement est en JS.

<a id="rangee-runes"></a>
**LA STRUCTURE DE LA RANGÉE DES RUNES** (décision Raulnet, 2026-08-16) : les trois compteurs sont une
case à eux, au même rang structurel que la Legend une rangée plus loin, donc la rangée de niveau 1
est `deck de runes | compteurs | runes * | trash` en bas et son miroir en haut. Le thème ne prévoit
rien de tout ça — sa `.rb-bp__row--lv1` a **trois** colonnes et son seul compteur pour cette case est
`.rb-bd__pool`, une pastille absolue au bord extérieur. Le gabarit à quatre colonnes vit dans
`rb-bd-runes.css`, et la teinte du tour a dû être étendue à la main (`app.css`) parce qu'elle
s'accroche à `.rb-bd__slot` et que les compteurs n'en sont pas un. **Une rune flottante** (recyclée
et encore reprenable) n'a par ailleurs aucune marque dans le thème alors que les compteurs la
comptent.

**ET LES POCHES FLÉCHÉES DU POOL SONT SERVIES SANS QU'AUCUN PIXEL NE LES RENDE** (task-104, **zéro
ligne de JS ni de CSS**). `projection.seats[i].pockets` porte les parts du Rune Pool dont l'usage est
borné par un texte de carte (377.2.b — `src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#les-poches-flechees`), avec leur borne en
identifiants ; la case des compteurs, elle, ne connaît qu'Energy et Power. Ce qu'une spécification
doit trancher :

- **où se lit « 2 Energy, mais seulement pour un sort »**. Ce n'est ni un troisième compteur ni une
  fraction du premier : le total dépensable dépend de **ce qu'on paie** (une unité n'y a pas droit),
  donc un chiffre unique serait faux pour la moitié des gestes de la main ;
- **ce que la borne dit d'elle-même.** Le serveur sert `{action, cardTypes}` ou `{window}` en
  identifiants et **aucun libellé** — « seulement pour jouer des sorts » est une décision d'écran,
  la stance de `#pourquoi-pas-jouable` pour un motif d'`unplayable` ;
- **ce qu'elle devient quand elle est vide.** Une poche à zéro reste servie jusqu'à la 316.3, donc
  l'écran doit distinguer « fléchée et dépensée » de « aucune poche » — ou choisir de ne rien
  montrer, ce qui est une réponse et pas un oubli.

**Sept cartes du corpus en produisent une**, et deux des trois paires de mesure les jouent : la
question n'est pas théorique, elle est simplement invisible.

**ET LE POOL A UNE COLONNE DE PLUS QUE PERSONNE NE DESSINE** (163.2.b, task-112, schéma 1.47) :
`projection.seats[i].powerPool` porte `universal`, le Power **universel** que dix cartes ajoutent
(« *[Add] [A]* »), et `pockets[].power` porte le sien quand la carte le flèche. La case des
compteurs ne connaît qu'Energy et Power **par domaine**. Ce qu'une spécification doit trancher :
**où se lit un Power qui paie n'importe quelle couleur** — le ranger sous un domaine serait faux (la
163.2.a en donne la liste fermée et « n'importe lequel » n'en est pas un), le sommer aux autres
ferait lire une couleur qu'on n'a pas, et le poser à part demande une colonne de plus dans une case
qui en a déjà trois. Deux des cartes sont des **Legends** : la question se pose donc dès le tour 1 de
toute partie qui les joue, et non à la faveur d'un tirage.

**LES QUATRE PHASES D'AVANT LA MAIN s'affichent par leur initiale** (A, B, C, D), seules Main et
Ending gardant leur nom — décision d'affichage de Raulnet du 2026-08-16, que la section 29 appelait
déjà (« sept phases toutes lisibles, c'est sept fois rien de lisible ») sans la rendre. Le nom
complet reste porté par `title`/`aria-label` sur chaque segment.

**`/design/board-kit.html` A ÉTÉ LIVRÉ ET N'A PAS ÉTÉ CONFRONTÉ.** §12.13 le désigne comme l'épreuve
de référence des HUIT composants du plateau interactif ; la structure HTML de la chaîne avait dû
être **dérivée des sélecteurs** faute d'épreuve, et la relecture qui confronte la dérivation à
l'épreuve reste un travail nommé et non fait. Ce que cette dérivation a trouvé au passage : la
section 30.1 positionne `.rb-chain` et `.rb-chain-veil` en absolu **sans qu'aucune règle ne déclare
de bloc conteneur**, donc les deux se résolvent contre le viewport et le voile couvre l'écran entier
— exactement la modale que §12.13 refuse d'en faire. Celle-là n'a **pas** à être corrigée à la
source : §12.13 écrit que les positions sont légitimement du CSS de page, et l'ancre vit dans
`app.css` (avec le `pointer-events: none` qui empêche une teinte de voler les clics).

**LE THÈME NE SAIT PAS NICHER UN CONTENEUR DANS UNE BANDE SANS LUI FUIR DESSUS**, et c'est ce qu'une
spécification doit corriger. Trois déclarations se contredisent une fois la HZ empilée sous la carte
du lieu, et `public/css/rb-bd-hz.css` les surcharge chacune avec son commentaire :

| Ce que le thème déclare | Pourquoi ça ne tient plus |
|---|---|
| `.rb-bd__bf--start .rb-bd__strip--p1 { grid-column: 1 / -1 }` | vrai tant que rien n'occupait la colonne de la carte sous la première rangée ; la HZ l'occupe, et sans la surcharge la garnison du joueur passe **sous** elle |
| `.rb-bd__strip { padding-inline: var(--bd-gap) }` | juste tant que la carte du lieu est un item de la **même rangée** ; elle est dans une colonne qui porte son propre retrait, et les deux s'additionnent à la frontière |
| le placement de `.rb-bd__bfcard` par sélecteurs **descendants** | la plus importante des trois : `.rb-bd__bf--end .rb-bd__bfcard { grid-column: 2 }` continue de matcher quand la carte est nichée, et `grid-column` s'applique alors à la grille de **ce** conteneur. **Mesuré au navigateur** : sur la bande `--end` la carte partait dans une seconde colonne implicite et la colonne passait de 210 px à 356 px ; sur `--start` le même mécanisme est **invisible**, donc le défaut ne se voyait que d'un seul côté |

**`.fx-target` A ÉTÉ ÉCRITE POUR UNE CARTE DU PLATEAU** et sert désormais une carte de **main** (un
overlay hors du cadre) : la marque tient parce qu'elle ne dépend que de la classe, mais le design
n'a jamais été consulté sur ce cas-là — et le Trash sélectionnable ci-dessous en fera un troisième
contexte. **Où vit l'étiquette d'une case vide** comme la HiddingZone, et ce qu'un porte-carte 5/7
tireté partage avec `.rb-bd__slot.is-empty` dont il emprunte le vocabulaire sans en être un, sont
les deux dernières questions ouvertes de cette liste.

<a id="refonte-chaine-et-trash"></a>
### La Chain et le Trash, refaits sur ce que le serveur sert (task-177, ⚖️ n°12)

**La pile** garde le vocabulaire de la section 30 du thème (`.rb-chain__item/ord/name/by/state`) et gagne ce
que `projection.chain` servait sans le montrer : `passes` dans la tête (339.1), une puce par entrée de
`items[].choices` (`.rb-chain__choices`, `chain.js` `#les-choix-en-puces`) nommée par ce que l'écran dessine
déjà, et au survol d'un item sa source (`.fx-chain-source`) et ses cibles (`.fx-chain-target`) marquées sur le
plateau (`#survoler-un-item`) — deux classes à elle, parce que le survol n'a pas le droit d'effacer une
désignation ouverte. La face d'un item est une VIGNETTE ; le mot d'état reste sur chaque item, Finalized
compris (la table de `chain.js` `#le-sort-finalise` n'a pas bougé).

**Le Trash** est une grille de faces (`.rb-trash__grid`), filtrée par type (`.rb-filter-chip`, en place) ; une
question qui désigne dans CE Trash ajoute un bandeau (`.rb-trash__ask`, `trash.js` `#je-regarde-je-choisis`) —
c'est ce qui distingue « je regarde » de « je choisis ». Un clic répond une fois (`remaining` décroît) ; les
non-éligibles n'ont aucun style (§12.13).

<a id="jouer-depuis-le-trash-au-menu"></a>
**Jouer une carte du Trash en payant sa capacité** (383.3.a, 420.3, task-178) : quand l'attente `pay` d'un coût de
base optionnel est ouverte et que payer JOUE la source (« *you may pay [Fury] to play me* », `Flame Chompers`), la
carte du Trash — sur la case comme dans le tiroir ouvert — porte au menu contextuel « Jouer — payer 1 Fury », qui
compose `basecost:pay:{instance}` (`context-menu.js` `#payer-cest-jouer`). Le prix est celui que `gestures` sert
(`cost`, le coût de base), écrit comme le panneau de paiement l'écrit ; l'entrée n'existe que quand le pool couvre,
et « Décliner » reste au panneau des réponses. Dans le tiroir, le menu est posé DANS l'`offcanvas`, qui piège le
focus (`#dans-le-tiroir`).

**Reste ouvert** : un `[Flow]` impayable est ABSENT du Trash et non grisé — une carte du Trash n'a aucun
`unplayable`, et le servir demanderait au moteur un verdict de jeu depuis le Trash que `RiftboundPlayableCards`
ne calcule pas aujourd'hui (une projection NON dérivée) ; de même, l'entrée « Jouer — payer » est ABSENTE et non
grisée tant que le pool ne couvre pas. `Immortal Phoenix` porte la même entrée mais n'a pas de plateau pré-monté ;
`Death from Below` (420.3) n'a toujours pas de producteur. Les trois composants neufs (`.rb-chain__choices`, `.rb-trash__grid`,
`.rb-trash__ask`) sont à remonter au design.

### Ce que l'écran ne sait pas encore faire

- [ ] **`.rb-bd__waiting` — « l'IA calcule ».** Aucun moment de calcul asynchrone n'existe :
      `advance()` fait décider les sièges CPU **dans la requête**. Une barre indéterminée
      permanente affirmerait un calcul qui n'a pas lieu. Elle arrive avec une IA qui réfléchit
      assez longtemps pour qu'on l'attende — donc avec `SearchEngine`.
- [ ] **`GET /state?sequence=N` est servi et rien à l'écran ne le demande.** `session/main.js`
      appelle `GET /state` sans rang et rend le dernier état, toujours ; `stagedState()`
      (`tests/js/e2e/_game.js` `#lecture-a-deux-etages`) rend donc **deux étages** en le disant —
      la projection au rang nommé, l'écran à l'état courant. Ce qui le débloque est un mode
      **lecture seule** de la vue de partie, écarté nommément par
      [ADR 0015](../../../../docs/adr/0015-pas-de-mode-lecture-seule-de-sequence.md) : c'est un chantier de
      **rendu entier** (tout l'écran doit accepter un état non courant, gestes éteints, attente
      d'époque), qui viendra seul ou avec le replay (phase 4).
- [ ] **Un plateau pré-monté pour `order_triggers` — le geste est ATTEIGNABLE, le scénario reste à
      écrire.** `app:e2e:stage` ne **fabrique** aucun état (`StagedScenario` `#rien-nest-fabrique`),
      donc un plateau ne naît que d'une suite de gestes qu'une partie réelle produit — et une partie
      réelle en produit : **54 lignes `kind = 'order_triggers'` sur 360 parties** (`order:0,1`, deux
      options à chaque fois), toutes sur `Lux Proving Grounds`. Ce qui manque est un scénario qui
      joue jusque-là et un parcours qui le regarde, pas un producteur.

      **Le motif qui figurait ici — « ce qui le débloquerait n'est pas une carte mais un
      `CardScorer` » — est FAUX**, et la task-69 l'a mesuré sans le chercher : les 54 lignes se
      répartissent 18/18/18 entre trois profils de Main Phase, donc elles se produisent
      **identiquement sous `deck_plan` nu**. Une tranche entre les deux mesures a donné un producteur
      à un lot de deux déclenchements, sur une paire que la mesure de l'époque ne couvrait pas
      ([task-69](../../../../docs/tasks/task-69-un-siege-cpu-qui-active.md#plateaux)).
- [ ] **DÉCLARER un coût additionnel optionnel — le menu en donne une entrée par forme servie**
      (`context-menu.js` `#les-couts-declares`, task-174). La clef du coût est lue par sa valeur `true`
      et jamais par un littéral, donc `accelerate`, `repeat`, `additional` et un quatrième à venir se
      composent sans une ligne de JS ; `play:{instance}:repeat` part **sans destination** (820). Aucun
      siège CPU ne déclare — la forme nue reste en tête de l'offre (`RiftboundTurnActions`
      `#une-action-par-forme`, mesures des [task-82](../../../../docs/tasks/task-82-executer-n-fois.md) et
      [task-143](../../../../docs/tasks/task-143-le-cout-additionnel-ecrit-sur-la-carte.md)). **Ce qui reste ouvert** : le suffixe est une décision d'écran (` avec [Accelerate]`,
      ` avec [Repeat]`, entre crochets parce que la carte les imprime), et le coût qu'une carte écrit
      elle-même (356.2.b) n'a aucun mot imprimé — l'entrée dit « en payant son coût additionnel » sans
      dire ce qu'il coûte ni son montant, que le payload ne sert pas. Aucun plateau pré-monté ne
      déclare un coût dans un navigateur : l'entrée est gardée en unitaire.

<a id="le-reste-a-payer-dune-remise-au-choix"></a>
**CE QUE LA TASK-168 SERT SANS LE MONTRER** : « *cost [1] or [A] less* » (`Irelia, Graceful`, `Ezreal, Prodigy`) se
choisit en payant — les options de paiement sont la réunion des deux répartitions —, mais le reste-à-payer affiché est le
coût AVANT la remise. Consigné, zéro ligne de JS ([task-168](../../../../docs/tasks/task-168-temptation-ancient-warmonger-beast-below-et-les-sept-suivantes-de-sfd.md#mesures)).

<a id="le-prochain-degat-a-lecran"></a>
**CE QUE LA TASK-170 SERT SANS LE MONTRER** : le Prevent de `Counter Strike` (« *the next time that unit would be dealt
damage this turn, prevent it* ») vit sur une entrée retardée et non sur un effet actif, donc `units[].prevent` ne le
compte pas — et sa valeur « *All* » n'a pas de chiffre à afficher. La partie le tient ; l'écran ne le dit pas. Consigné,
zéro ligne de JS ([task-170](../../../../docs/tasks/task-170-rabadons-deathcrown-grandmaster-at-arms-counter-strike-et-les-sept-suivantes-de-sfd.md#mesures)).

<a id="le-montant-dun-add"></a>
**CE QUE LA TASK-171 SERT SANS LE MONTRER (1/2)** : l'`[Add]` à montant choisi d'`Ancient Henge` est offert en
`add:amount:{X}:{instance}`, SANS `instanceId` — le menu contextuel lève sur un geste de carte qu'il ne sait pas composer,
et composer un montant demande un sélecteur (la forme `amount: {min, max}` du panneau des réponses). Un siège CPU peut le
jouer ; un humain ne le voit pas. Consigné, zéro ligne de JS ([task-171](../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures)).

<a id="ne-pas-marquer-ici-a-lecran"></a>
**CE QUE LA TASK-171 SERT SANS LE MONTRER (2/2)** : l'interdiction de `Forgotten Monument` (« *can't score here until their
third turn* ») est bornée à UN lieu, et `RiftboundSeatStateView` `#les-conditions` ne sert que les interdictions d'un
joueur entier (`score_points`) — la bande du Battlefield ne dit pas qu'on n'y marque pas. La partie la tient ; l'écran ne
la montre pas. Consigné, zéro ligne de JS ([task-171](../../../../docs/tasks/task-171-les-six-battlefields-de-sfd-et-la-fin-du-set.md#mesures)).

<a id="un-lieu-remplace-a-lecran"></a>
**UN LIEU REMPLACÉ NE SE VOIT QUE PAR SA CARTE** (439, task-179) : quand `Green Father` remplace un Battlefield par
`Brush`, la bande garde son index et change de carton ; rien ne dit qu'un lieu a été REMPLACÉ ni lequel attend au
Bannissement (`replacedBy`, que le Bannissement — sans case à l'écran, `#le-bannissement-na-aucune-case` — porte). La
partie le tient ; l'écran ne le montre pas. Consigné, zéro ligne de JS
([task-179](../../../../docs/tasks/task-179-unl-rangs-3-a-25-de-brush-a-undying-legion.md#mesures)).

<a id="deux-ressources-dun-add"></a>
**UN `[Add]` QUI AJOUTE DEUX RESSOURCES N'EN MONTRE QU'UNE** (430.5, task-180) : sous `[Level 6]`, `Honeyfruit` ajoute
une Energy ET un Power (« *[Add] [1][A]* ») ; la clef `adds` porte `energyAlongside` à côté de `resource`/`amount`,
et aucun pixel ne la lit — l'écran annonce le Power seul. Le geste `add:` est le même. Consigné, zéro ligne de JS
([task-180](../../../../docs/tasks/task-180-unl-rangs-31-a-51-de-combat-experience-a-ivern-nurturer.md#mesures)).

<a id="un-texte-double-a-lecran"></a>
**UN TEXTE PRÉSENT DEUX FOIS NE SE VOIT PAS** (136.2.c, task-190) : sous `Svellsongur`, le porteur a chacune de ses
capacités deux fois — deux déclenchées, une valeur de mot-clef doublée, deux usages d'une activée « *once per turn* » —,
mais la carte affiche son texte une fois et l'Equipment son Effect Text vide ; rien ne dit qu'une capacité compte double.
Une activée doublée reste UNE offre (les exemplaires sont identiques). La partie le tient ; l'écran ne le montre pas.
Consigné, zéro ligne de JS ([task-190](../../../../docs/tasks/task-190-svellsongur-le-texte-du-porteur-deux-fois.md#mesures)).

<a id="les-libelles-en-anglais-a-lecran"></a>
**LES LIBELLÉS DE CARTE S'AFFICHENT EN ANGLAIS** (task-188, [ADR 0113](../../../../docs/adr/0113-une-impression-par-nom-et-un-corpus-en-anglais.md)) :
le catalogue et le deck builder affichent `classification.name` et `domain.name`, qui sont les libellés de la source —
« Unit », « Spell », « Gear », « Colorless », « Master Yi » là où l'écran disait « Unité (Unit) », « Neutral », « Maître
Yi ». Aucun écran ne lit un libellé comme une clef ; la rareté s'affiche par son `id`. Consigné, zéro ligne de JS
([task-188](../../../../docs/tasks/task-188-le-set-radiance-et-la-mise-a-jour-du-corpus.md#mesures)).

<a id="une-copie-a-lecran"></a>
**UNE COPIE S'AFFICHE COMME LA CARTE QU'ELLE COPIE** (479.1, task-181, [ADR 0114](../../../../docs/adr/0114-schema-1-79-le-lieu-du-fait-la-carte-defaussee-et-la-copie.md)) :
les deux Reflection de `Keeper of Masks` portent le `cardId` de la carte copiée, donc l'écran montre son image et son
nom ; rien ne dit qu’il s’agit d’un token, ni que sa Might est 0 (la `might` servie, elle, est juste). Le snapshot
porte `isToken` et la marque `copyOf` ; la projection ne les sert pas. Consigné, zéro ligne de JS
([task-181](../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures)).

<a id="lire-les-cartes-cachees-a-lecran"></a>
**LES CARTES CACHÉES D'UN AUTRE, LUES PAR PERMISSION, NE SE VOIENT PAS** (128.4, task-181) : sous `Scuttle Crab`,
`battlefields[].facedown.cards` est servi au siège qui a la permission pour le tour, mais l'écran ne dessine les cartes
d'une Facedown Zone que pour le contrôleur du lieu (`#la-case-hidden`). La partie le sert ; l'écran ne le montre pas.
Consigné, zéro ligne de JS ([task-181](../../../../docs/tasks/task-181-unl-rangs-53-a-82-de-scuttle-crab-a-lillia.md#mesures)).

<a id="le-tag-gagne"></a>
**Un tag GAGNÉ en partie n'est dessiné nulle part** (task-185, `Ivern, Friend to All`, schéma 1.82) : `gainedTags` d'une
instance est servi dans l'état, et la carte affiche ses tags imprimés seulement — le joueur ne voit pas qu'Ivern est
devenu un Cat. Remontée consignée, zéro ligne de JS ; ce que l'écran devrait lire est `CardInstance` `#les-tags-gagnes`.

<a id="la-capacite-liee-attend"></a>
**Une capacité liée en attente n'a pas de marque à l'écran** (task-185, `Ashe, Focused`) : la carte bannie par Ashe
revient au premier Hold de son propriétaire, et rien ne signale au joueur qu'une entrée retardée la vise
(`DelayedWindow` `#tant-quelle-reste-bannie`). Remontée consignée, zéro ligne de JS.

<a id="les-cibles-qui-cessent"></a>
**Une cible d'un Split qui CESSE d'être une cible n'a pas de marque à l'écran** (task-186, `Alpha Strike`, 355.14.h) :
quand la Might de celui qui frappe a baissé, la question de répartition n'offre que des parts de 1 et les cibles restées
sans part ne reçoivent rien ; le panneau du split ne dit pas qu'elles ont cessé d'être des cibles
(`PlayCard` `#moins-de-degats-que-de-cibles`). Remontée consignée, zéro ligne de JS.

<a id="le-joueur-qui-choisit-controle"></a>
**L'item d'une capacité de lieu peut appartenir à l'autre siège** (task-187, 190.6.c — `Abandoned Hall`, `Star Spring`,
`Ripper's Bay`, `Valley of Idols`) : le joueur que la capacité nomme pour choisir la contrôle, donc l'item posé sur la
Chain porte SON siège et non celui du contrôleur du lieu, et la question (« *they may* », la cible) lui est posée. Le
panneau de la Chain ne dit pas pourquoi la capacité d'un lieu tenu par l'adversaire est « à moi » (`TriggerListener`
`#la-190-6-c`). Remontée consignée, zéro ligne de JS.

<a id="une-seconde-forme-du-geste-de-jeu"></a>
**Une forme du geste de jeu peut venir d'ailleurs que de la carte** (356.1.a / 366.2.a — `Jhin, Meticulous Killer`) : un
coût que le tour ouvre fait offrir DEUX entrées pour la même carte, chacune avec son prix ; l'identifiant porte la provenance en queue (`play:{id}:base@turn`, `offeredBy: ["turn"]`) et l'écran ne sait pas encore
la composer ni la nommer. Trois autres formes du même geste attendent l'écran : le coût qu'un lieu offre à une autre carte,
servi seulement à la Location qu'il impose (`play:{id}:battlefield:{n}:offered@{lieu}`, `Dragon Roost`), les
combinaisons d'instances de `[Repeat]` (`play:{id}:repeat.0.2`, `repeatInstances` — jusqu'à 15 entrées pour `Curtain Call`
sous `Syndra`) et le `[Repeat]` qu'une passive du Board accorde (`play:{id}:repeat@{source}`)
([task-206](../../../../docs/tasks/task-206-les-couts-offerts-hors-de-la-carte-jouee.md#ecarts-206)). S'y ajoutent la forme
REMISÉE qu'un objet du Board offre (`play:{id}:base:discount@{source}`, `discount: true` — `Orianna`, `Starry-Eyed
Songstress`, dont la forme fait ensuite désigner trois unités à épuiser) et les deux formes d'un coût d'activation
(`activate:{id}:{rang}@{forme}` — `Blade of the Exile`), que l'écran ne nomme pas
([task-219](../../../../docs/tasks/task-219-le-reliquat-de-rad-2-l-offre-a-prix-choisi-et-le-lot-par-joueur.md#ecarts-219)).
Remontée consignée, zéro ligne de JS.

<a id="un-montant-choisi-au-geste-de-jeu"></a>
**Une forme du geste de jeu peut déclarer un MONTANT** (204.2 — `Chronobreak`) : « *pay any amount of Power* » fait
offrir une entrée par X payable (`play:{id}:amount.{X}`, `chosenAmount: X`) à côté de la forme nue (X = 0), et l'écran ne
sait ni la composer ni la nommer ([task-220](../../../../docs/tasks/task-220-le-reliquat-de-rad-3-lady-of-clockwork-un-type-pose-par-un-effet.md#ecarts-220)).
Remontée consignée, zéro ligne de JS.

<a id="un-gear-deploye-a-lecran"></a>
**Un gear se pose à un Battlefield, et un jeton gear y naît** (830.1.b — `[Deploy]`, le jeton `Bomb` de la 187.12) : l'offre
d'un gear `[Deploy]` ne porte que `play:{id}:battlefield:{i}` (chaque Battlefield, jamais la Base), la question de case
d'un jeton `Bomb` n'offre que des Battlefields, et le gear posé est dans la garnison sans l'occuper. L'écran ne compose
pas le glissé main → Battlefield pour un gear, ne distingue pas un gear d'une unité dans une garnison, et nomme un jeton
synthétique par son identité (`token:bomb:gear:none`) faute de carte ([task-222](../../../../docs/tasks/task-222-deploy-le-mot-clef-et-le-jeton-bomb.md#ecarts-222)).
Remontée consignée, zéro ligne de JS.

<a id="un-disarm-a-lecran"></a>
**Le `-X [M]` d'un `[Disarm]` et un `[Reaction]` accordé en main** (831.1.d, 813.4 — task-223) : la capacité synthétisée
d'un `[Disarm]` demande une cible ennemie « *here* » sans texte imprimé à montrer (l'item porte `sourceKeyword: disarm`,
le X n'y est pas : il se relit à l'exécution) ; un sort que `Kai'Sa, Rebel` rend jouable en `[Reaction]` pendant un
Showdown ne porte aucune marque qui dise d'où vient ce timing ; `Ahri, Confident` se donne +1 [M] sur une réduction
qu'aucune animation ne nomme (`might_reduced`) ([task-223](../../../../docs/tasks/task-223-disarm-l-attack-trigger-a-valeur-sommee.md#ecarts-223)).
Remontée consignée, zéro ligne de JS.

<a id="un-show-off-a-lecran"></a>
**Un `[Show Off]` pose une huitième forme de `choice`, à moitié privée** (832.1.c, 832.1.d.1 — task-224) : `awaiting.detail`
d'un arrêt `show_off` porte `candidates` (`{instanceId, cardId, name, zone: hand|board}`), la part `hand` au seul siège
attendu (108.7), et le navigateur compose `show_off:{stepIndex}:{instanceId}` ou `show_off:{stepIndex}:decline`. L'écran ne
sait pas rendre cette question : il lui faudrait mêler une carte de la main et un objet du Board dans une même rangée,
offrir « *ne rien montrer* », montrer à l'adversaire la carte RÉVÉLÉE (425.1) une fois choisie, et afficher la NOTE figée
sur l'item (`choices["shown_off:{rang}"]` : Might, coûts, types) que lisent ensuite « *that unit's Might* » et « *its Power
cost* » ([task-224](../../../../docs/tasks/task-224-show-off-le-choix-de-finalisation-qui-note.md#ecarts-224)).
Remontée consignée, zéro ligne de JS.

<a id="le-jeu-par-lautre-siege-a-lecran"></a>
**Une carte peut entrer sous le contrôle de l'AUTRE siège, depuis sa main, pendant la résolution d'un sort qui n'est pas
le sien** (420.3, 412.1, 355.2.b — `Bone Skewer`) : la main d'en face est révélée, le lanceur y désigne une unité, et son
propriétaire la joue sans coût au Battlefield que le lanceur a choisi, puis une déclenchée liée la Stun. L'écran ne dit
pas que la carte vient de la main adverse ni qui l'a choisie ; la main révélée (425.3.a) n'est pas montrée au lanceur
comme une population à désigner ([task-208](../../../../docs/tasks/task-208-bone-skewer-decree-of-focus-et-deceiver-le-jeu-par-l-autre-et-les-couts-composes.md#ecarts-208)).
Remontée consignée, zéro ligne de JS.

<a id="la-question-dune-creation-a-lecran"></a>
**La question de Replacement d'une CRÉATION de jeton n'a pas de rendu à elle** (371.2.a — `Zilean, Time Mage`) : servie
sous `choice` avec `replacement.site: token_creation`, l'instance d'un jeton qui n'existe pas encore et la source ; le
panneau de la question de mort (`replace:accept`/`decline`) la rend sans dire qu'elle ajoute une copie. Et le « *you may*
» d'une capacité RETARDÉE (`Iascylla`) sert son identité `d:{n}` sous `sourceInstanceId`, la clef que `answers.js`
compose (`rescost:accept:d:{n}`) : aucune carte à montrer comme source
([task-209](../../../../docs/tasks/task-209-zilean-et-iascylla-la-question-au-site-de-creation-et-l-identite-d-un-retarde.md#ecarts-209)).
Remontée consignée, zéro ligne de JS.

<a id="un-cout-a-formes-a-lecran"></a>
**Un coût d'activation à formes n'affiche que sa première** (827.1.c.3 — `Legion Marauder`, « *[Empower] — [1] or
[Body]* ») : l'offre et le journal portent `cost` = la première forme, alors que le paiement retient la forme que le pool
couvre (`CardCost` `#lune-ou-lautre-forme`). L'écran ne dit pas qu'un `[Body]` payerait aussi
([task-196](../../../../docs/tasks/task-196-ven-rangs-59-a-80-de-shock-blast-a-noxian-demolitionist.md#ecarts-196)). Remontée
consignée, zéro ligne de JS.

<a id="un-compte-dempower-a-lecran"></a>
**Un objet Empowered plusieurs fois s'affiche « empowered » sans nombre** (442.1.c.1 — `Kayle, Justified`) : les vues
servent le booléen `empowered`, le compte n'est servi nulle part ; l'écran ne dit pas « ×3 » comme il le dit d'un Buff
([task-200](../../../../docs/tasks/task-200-ven-rangs-134-a-156-de-kayle-a-lightning-rush.md#ecarts-200)). Remontée
consignée, zéro ligne de JS.

<a id="jouer-depuis-le-trash-a-lecran"></a>
**Une carte du Trash jouable au coût imprimé n'est pas distinguée à l'écran** (420.1.a — `Endless Riches`, « *You may
play cards from your trash* ») : l'offre la sert par le même geste `play:` qu'un `[Flow]` (origine Trash, `alternateCost:
trash_permission`, son coût imprimé), donc le menu contextuel d'une carte du Trash la porte comme il porte un Flow ;
rien ne dit au joueur QUI ouvre son Trash ni que le prix est l'imprimé, et l'écran n'a pas été rejoué sur une partie
qui pose la carte ([task-202](../../../../docs/tasks/task-202-endless-riches-le-passage-oblige-vers-le-trash.md#ecarts-202)).
Remontée consignée, zéro ligne de JS.

<a id="jouer-depuis-le-bannissement-a-lecran"></a>
**Une carte offerte depuis le BANNISSEMENT n'a pas de rendu à elle, ni la question posée à l'ENTRÉE** (420.1.a / 317 —
`Runeblade Anvil`, `Akali, Brash` ; 371.2 — `Entrenched Boar`) : l'offre sert `play:{instance}` pour une carte du
Bannissement (`RiftboundPlayableCard::$fromBanishment`), que la main n'affiche pas, et la question `board_entry` est servie
sous `choice` avec `replacement.site: board_entry`, rendue par le panneau de la question de mort sans dire qu'elle fait
entrer prête une unité qui ne bougera pas ce tour
([task-210](../../../../docs/tasks/task-210-rad-rangs-6-a-34-de-scorched-earth-a-hunker-down.md#ecarts-210)). Remontée
consignée, zéro ligne de JS.

<a id="le-prix-dun-lieu-a-lecran"></a>
**Le prix d'une carte sous un lieu qui la taxe ou la remise ne dit pas pourquoi** (356.3, 356.4, 206.1 — `Mystic Vortex`,
`Sandswept Tomb`, `Piltovan Forge`, `Risen Altar`) : l'offre sert le prix déjà modifié, sans sa source ; `Sandswept Tomb`
ne remise qu'au paiement (les cibles de l'item), donc la carte en main s'affiche au prix plein et se paie moins cher, et la
remise « *[1] or [A]* » d'un `[Empower]` sous `Risen Altar` arrive par le `eitherDiscount` du coût d'activation, que
l'écran n'a pas été rejoué à montrer ([task-201](../../../../docs/tasks/task-201-ven-rangs-157-a-166-les-neuf-battlefields-et-la-fin-du-set.md#ecarts-201)).
Remontée consignée, zéro ligne de JS.

<a id="nommer-dans-un-long-vocabulaire"></a>
**Une question de nommage sert un vocabulaire long, sans recherche** (762 / 763 — `Fallen Feline`, `The List`, `Shady
Spectacles`) : `awaiting.detail` d'un arrêt `naming` porte `vocabulary` et `options` (`{rank, value, label}`) — ~260 noms
de sorts, 117 tags, ou quelques unités amies —, et le navigateur compose `name:{stepIndex}:{rank}`. L'écran ne sait pas
encore rendre cette septième forme de `choice` : il lui faudrait une liste filtrable (recherche par nom, tri) plutôt
qu'une rangée de boutons, et la valeur nommée devrait se lire sur la carte qui l'a nommée (`named`, servie dans l'état)
([task-204](../../../../docs/tasks/task-204-nommer-ou-choisir-en-resolution-memorise-sur-l-instance.md#ecarts-204)).
Remontée consignée, zéro ligne de JS.


<a id="les-etiquettes-de-regle-en-dur"></a>
**Des étiquettes de règle écrites en dur dans le JS citent la révision 2026-07-16 du règlement** (affichage seul, aucune
décision ne les lit) : `public/js/session/chain.js` (`'419.3'` → 420.3, `'444'` → 445), `context-menu.js` (`'422.1.a'`
→ 423.1.a), `mulligan.js` (`'485.5'` → 487.5, `'416.5'` → 417.5), `reading.js` (`'423.1.b'` → 424.1.b, `'441.1.a'` →
442.1.a, `'437.3'` → 438.3) ; le serveur, lui, sert la révision 2026-10-09
([task-216](../../../../docs/tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#le-js-et-le-e2e)).
Remontée consignée, zéro ligne de JS.

<a id="un-mode-grise-a-lecran"></a>
**Un mode servi NON SÉLECTIONNABLE, à griser** (355.3 — task-227, ⚖️ n°2 en A précisé par Raulnet) : `awaiting.detail.modes[]`
d'une question de mode porte, pour un mode dont la condition imprimée est fausse sur le Board de l'étape 2, `selectable:
false` et sa `reason` (« *Rule 170.11.c: the condition of this mode (an_open_battlefield_exists) is false.* ») ; il n'est
pas dans les actions offertes, et `mode:{stepIndex}:{rank}` posté pour lui est refusé en `422`. L'écran l'affiche comme
les autres et ne sait pas le griser ; la question se pose même quand un seul mode reste sélectionnable, pour qu'il le
montre (`Demon Shade`, [task-227](../../../../docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227)).
Remontée consignée, zéro ligne de JS.

<a id="deux-cartes-cachees-a-lecran"></a>
**Une seconde carte cachée au même Battlefield** (107.3.b.1, 811.1.b — task-227) : sous `Bushwhack Trap` contrôlé, la
Facedown Zone d'un Battlefield porte deux cartes, et l'offre `hide:` reste ouverte après la première. L'écran ne dessine
qu'un emplacement face cachée par Battlefield ([task-227](../../../../docs/tasks/task-227-les-refus-de-radiance-1-cinq-grammaires-et-this-battlefield-vu-de-la-source.md#ecarts-227)).
Remontée consignée, zéro ligne de JS.

<a id="nommer-a-lautre-siege"></a>
**Une question de nommage servie à l'AUTRE siège** (760 — task-228) : « *Choose an opponent. They guess a card type* »
(`Scrutinizing Scope`) arrête la résolution sur `awaiting` du siège adverse (`detail.vocabulary: card_type`, trois
options `unit`, `gear`, `spell`), pendant le tour du contrôleur. L'écran sert la question au siège attendu comme toute
autre, mais rien ne dit au contrôleur que c'est l'adversaire qui devine ([task-228](../../../../docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#ecarts-228)).
Remontée consignée, zéro ligne de JS.

<a id="n-jetons-une-case"></a>
**N jetons vers UNE case, en une question** (440.2.b.1, 355.13 — task-228) : à la fin du tour, la retardée de `Hexplosive
Minefield` demande une seule destination (`location:{stepIndex}:{id}`) pour les N Bombs qu'elle joue ; la question ne dit
pas combien de jetons la case recevra ([task-228](../../../../docs/tasks/task-228-les-refus-de-radiance-2-des-sources-et-des-comptes.md#ecarts-228)).
Remontée consignée, zéro ligne de JS.

<a id="une-destination-qui-porte-un-prix"></a>
**Une destination de Move qui porte un PRIX** (204.4 — task-229) : sous un coût appliqué (« *Opponents must pay [1][A] to
move one or more units to this battlefield* », `Gravity Field`), l'offre `moves[]` gagne `costs: {destination: {energy,
power, domains, anyPower}}` pour les seules destinations taxées, et n'offre une destination taxée que si le pool du siège
la couvre — il tape d'abord. Le menu « Déplacer » ne lit pas `costs` : rien ne dit qu'une case coûte, ni pourquoi une case
manque tant que le pool est vide ([task-229](../../../../docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md#ecarts-229)).
Remontée consignée, zéro ligne de JS.

<a id="plusieurs-accept-a-une-question"></a>
**Une question de Replacement à PLUSIEURS `accept`** (204.3 dans 371.2 — task-229) : « *you may kill a friendly unit to
… instead* » (`Mordekaiser, Twice Slain`) sert un `accept` par unité que le coût peut tuer
(`replace:accept:{mort}:{victime}`, avec `instanceId`, `cardId`, `name`) ; `answers` projette un seul verbe `accept`,
et rien ne fait DÉSIGNER l'unité à tuer — l'écran enverrait un `replace:accept:{mort}` qu'aucune offre ne porte (422).
À la 372, la candidate se sert une fois par victime (`choice:0:{clef}>{victime}`) ([task-229](../../../../docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md#ecarts-229)).
Remontée consignée, zéro ligne de JS.

<a id="un-paiement-en-pleine-resolution"></a>
**Un paiement demandé en pleine résolution d'un effet** (204.4.b / 204.4.c — task-229) : un Move par effet vers un
Battlefield taxé arrête le pas et sert au PAYEUR (le siège qui cause le Move) une question `site: applied_cost`
(`rule: 204.4.c`, `detail.replacement` avec `destination` et `cost`), ses taps `add:` et `accept` / `decline`. Le panneau
la rend comme une question de Replacement de mort : rien ne dit que c'est une taxe, ni qu'un refus fait seulement
tomber le Move ([task-229](../../../../docs/tasks/task-229-les-refus-de-radiance-3-deux-couts-hors-chain.md#ecarts-229)).
Remontée consignée, zéro ligne de JS.

<a id="un-gear-rendu-a-la-pose"></a>
**Un gear RENDU en coût de pose** (356.2.b / 355.10.c — task-230) : « *You may return a friendly gear to its owner's hand
as an additional cost to play me* » (`Spirit of the Forge`) sert la forme `additional` puis l'arrêt du coût (le même que
`Legion Quartermaster`) ; le gear retourne en main, et le bonus de la déclenchée (« *+[M] equal to the Energy cost of the
gear you returned* ») se lit sur un objet qui n'est plus au Board. Rien à l'écran ne dit QUEL gear a payé, ni d'où vient le
+X [M] ([task-230](../../../../docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#ecarts-230)).
Remontée consignée, zéro ligne de JS.

<a id="une-legende-qui-fait-entrer-pret"></a>
**Une Legend dont la passive fait entrer prêt** (174.6 / 369.3 — task-230) : « *Units you play to battlefields you control
enter ready* » (`The Exile`) change l'état d'une unité selon la CASE où elle est jouée ; le choix de Location ne dit pas
qu'une case contrôlée fait entrer prête et la Base non, et l'unité prête n'est rattachée à aucune source à l'écran
([task-230](../../../../docs/tasks/task-230-les-refus-de-radiance-4-un-fait-note-avant-l-entree.md#ecarts-230)).
Remontée consignée, zéro ligne de JS.

<a id="jusqua-trois-dans-le-trash"></a>
**Une désignation « jusqu'à 3 » dans le Trash** (355.13 / 420.3.b — task-231) : `Remember the Fallen` fait désigner jusqu'à
trois cartes du Trash, puis demande la case de chaque unité l'une après l'autre. Le tiroir du Trash sert une désignation
à la fois et un `done` ; rien ne dit combien restent à désigner, ni, à la résolution, quelle carte attend sa case
([task-231](../../../../docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#ecarts-231)). Remontée consignée, zéro ligne de JS.

<a id="une-question-a-ladversaire-en-activee"></a>
**Une question posée à l'ADVERSAIRE pendant la résolution d'une activée** (412.1 / 355.10.e — task-231) : `Angler Wyrm`
arrête sa résolution sur une désignation par l'autre siège (« *They must move a unit they control to my battlefield* ») ;
le panneau la sert comme un choix de main, sans dire que la question vient d'une capacité adverse ni où l'unité ira
([task-231](../../../../docs/tasks/task-231-les-refus-de-radiance-5-trois-grammaires-sur-des-mecaniques-pretes.md#ecarts-231)). Remontée consignée, zéro ligne de JS.

<a id="un-move-groupe"></a>
**Un Standard Move de PLUSIEURS unités** (144.3 — task-232) : l'offre porte `moves:{id},{id}…:{location}`, une action par
destination, et `POST /action` l'accepte ; l'écran ne sait sélectionner qu'une unité pour un Move, donc un joueur ne peut
pas composer le Move simultané qui paie `Gravity Field` une fois ou fait piocher `Seraphine, Inspiring`
([task-232](../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232)). Remontée consignée, zéro ligne de JS.

<a id="une-rune-qui-entre-epuisee"></a>
**Une rune qui entre ÉPUISÉE pendant la Channel Phase** (431.2 / 370.1.b — task-232) : sous `Seraphic Wyvern`, la phase
channele trois runes dont la dernière épuisée ; le Rune Deck et la Base l'affichent comme toute rune épuisée, mais rien ne
dit au joueur que la troisième vient d'un Replacement
([task-232](../../../../docs/tasks/task-232-les-refus-de-radiance-6-deux-gestes-interceptes-a-leur-site.md#ecarts-232)). Remontée consignée, zéro ligne de JS.

<a id="lhorloge-et-la-nulle-a-lecran"></a>
**L'horloge du mode et la nulle** (408.2 / 408.4 — E3/3.3) : `GET /state` sert `clock` (inerte, ou le tour déclaré, les tours supplémentaires restants, `suddenDeath`, `result: win|draw`) et `declare_time_reached` s'accepte sur `POST /action`, mais l'écran n'a ni bouton pour déclarer, ni compte des tours, ni écran de fin qui dise « nulle » d'une session `finished` sans vainqueur ([3.3](../../../../docs/tasks/phase-3/E3-evaluateur/3.3-l-horloge-dans-le-moteur-temps-declare-trois-tours-fin-408-2-b.md#ecarts-3-3)). Remontée consignée, zéro ligne de JS.

<a id="payer-au-moment-du-jeu"></a>
**Payer au moment du jeu, et deux lectures JSON** (383.3.a / 430.2 — [ADR 0175](../../../../docs/adr/0175-le-fait-enregistre-est-le-jeu-avec-son-paiement-un-geste-de-rune-n-est-une-decision-pour-personne.md), décision Raulnet 2026-11-11) : aujourd'hui l'humain tape ses runes une par une (`add:`), chaque tap est un pas, un snapshot et une ligne de journal, et le CPU fait pareil par `MostRunesReadyPolicy`. Le fait à enregistrer est « le siège joue X en payant Y + Z » : jouer une carte doit ouvrir le **choix des runes** (l'attente de paiement, 383.3.a), les runes ne se cliquent plus d'avance, et un jeu payé de trois runes est un pas. Déplace le nombre de pas de `game:measure` et touche le JS des runes et les parcours e2e `main-phase-runes` : **après la clôture de E3**, avec le Final Point par Conquer (473.1.b.1), sur une nouvelle ligne de base. **À planifier plus tard, sans modification maintenant** (Raulnet, 2026-11-11) : le rendu lit le snapshot (la projection par siège, `state` brut servi à côté — [ADR 0012](../../../../docs/adr/0012-state-reste-servi-tel-quel.md)), donc tout ce que l'écran doit montrer pendant un geste en cours (les runes qu'on est en train de choisir) n'existe qu'une fois écrit : il faudra **deux lectures JSON**, une pour le rendu et une pour le snapshot, le rendu pouvant porter un état transitoire que le snapshot n'écrit pas. Remontée consignée, zéro ligne de JS.
