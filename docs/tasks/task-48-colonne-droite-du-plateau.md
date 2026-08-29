# Task 48 — la colonne droite du plateau : l'historique et la chaîne (spec à ARBITRER)

**Cadrée le 2026-08-29 (demande Raulnet, sur la maquette `.local/boardgame/demo.html`).** C'est une
**évolution de design du plateau**, pas une tranche moteur : elle déplace deux composants existants
et en introduit deux nouveaux. La maquette de la colonne a été **abandonnée avant d'être dessinée**
(décision Raulnet du même jour) au profit de cette spec — les ⚖️ ci-dessous se tranchent AVANT
qu'une ligne de maquette ou de gabarit ne s'écrive, parce que deux d'entre eux touchent à des
doctrines que ce dépôt tient depuis la reprise du plateau.

## Le fait — ce qui est demandé

Une **colonne de chrome à DROITE du cadre 16/9**, pendant de la paire « outils | piste de score »
de gauche, **25 % plus large** que cette paire. Deux sections empilées :

1. **En haut, ~25 % de la hauteur : l'HISTORIQUE DES ACTIONS** — une liste de phrases lisibles :
   « Bob a joué Kai'Sa dans sa base », « Bob a bougé Traveling Merchant vers Battlefield 0 »,
   « Karl a réagi avec Ride the Wind »… Le métier (qui compose ces phrases, depuis quelles
   données) reste à définir — c'est le ⚖️ n°2.
2. **En dessous, le reste : la CHAÎNE** — la carte jouée (format 5/7), et au-dessus d'elle un
   **indicateur d'initiative** et les **boutons de désignation de cible**. Le flux d'exemple donné :
   un équipement activé depuis la Base (clic droit « Équiper ») apparaît dans cette vue, le joueur
   complète le paiement, puis désigne la carte porteuse — par glissé OU par une **spline** tracée
   de la carte de la chaîne vers la cible sur le plateau, *visible du joueur adverse* (« je vise
   telle cible, amie ou ennemie »), puis **« Valider »**.

## Ce que ça déplace — l'état actuel, avec ses ancres

| Composant demandé | Ce qui existe aujourd'hui | Où c'est écrit |
|---|---|---|
| La chaîne en colonne permanente | une **SURIMPRESSION** posée sur l'aire de jeu, avec son voile (`.rb-chain` + `.rb-chain-veil`), qui n'apparaît que lorsqu'un item existe | `docs/getdesign.md` §12.13 — qui **refuse la modale** et a choisi l'overlay ; `public/js/session/chain.js` |
| L'historique | le **TIROIR de journal** (`GET /journal`), qui sert des **identifiants** (`kind`, `rule`, `action_id`, `decided_by`) et jamais des phrases | `.agent/plateau.md` (tranche 8), `.agent/database.md` (`session_decisions`) |
| La désignation de cible | un **clic** sur une candidate marquée `.fx-target` sur le plateau, qui **referme la question dans le même pas** — pas d'état « visé mais pas confirmé » | `.agent/moteur.md` (7a, 355.8), thème §30.4 |
| Un armement + validation | **retiré** : la task-32 a fait disparaître `Arming` (« armer puis confirmer ») en le remplaçant par le menu contextuel — « la garde est devenue structurelle au lieu d'être une machine d'état » | `.agent/plateau.md` (task-32) |
| L'indicateur d'initiative | la ligne d'attente (`awaiting.seat`) et le `controller` de chaque item de chaîne — la donnée **existe**, servie | `.agent/routing.md` |

## Les ⚖️ à trancher — dans cet ordre, chacun conditionne le suivant

**⚖️ n°1 — la chaîne : surimpression ou colonne permanente ?**
**A** — la colonne permanente (la demande) : la chaîne a une place fixe, visible même vide, et
l'aire de jeu cède ~(outils + rail) × 1,25 de largeur en plus de ce qu'elle cède déjà à gauche
(à MESURER sur la maquette avant de trancher : le cadre garde son 16/9, c'est l'aire qui paie —
`rb-bd-tools.css` documente le mécanisme). Le voile disparaît, et avec lui la question de ses
`pointer-events` (tranche 8). **B** — la surimpression reste (statu quo §12.13), et seule la
section historique entre dans une colonne droite plus étroite. **C** — la colonne, mais la chaîne
n'y apparaît qu'en présence d'un item (une case vide sinon), ce qui garde la place fixe sans
afficher en permanence un composant vide la plupart de la partie.
*Ce qui doit peser* : la chaîne est VIDE la majorité du temps (un item n'y vit que le temps d'un
paiement ou d'une fenêtre) ; et §12.13 est un livrable de design — le contredire se REMONTE, ne se
contourne pas (`.agent/frontend.md`).

**⚖️ n°2 — l'historique en phrases : QUI compose les phrases ?**
La doctrine actuelle est ferme : *« le client imprime l'identifiant, il ne le traduit pas et n'en
compose aucune phrase »* (`.agent/routing.md`). Trois options :
**A** — le SERVEUR compose : un champ de projection nouveau (ou un enrichissement de `GET /journal`)
sert des phrases construites des identifiants + noms de cartes décrits — c'est un producteur à
écrire, une décision de wording (et de langue) à prendre, et la doctrine est sauve.
**B** — le CLIENT compose : contre-doctrine, deux vérités à tenir d'accord — refusée d'avance sauf
argument neuf.
**C** — pas de phrases : la colonne liste les identifiants habillés (nom de carte + verbe du
`kind`), c'est-à-dire le tiroir actuel densifié.
*Ce qui doit peser* : le journal consigne aussi les REFUS et les décisions CPU — la liste doit-elle
tout montrer ou seulement les gestes accomplis ? Et `session_decisions` ne porte PAS les tâches
imposées (channel, draw…) — un historique « complet » lirait les snapshots, pas le journal.

**⚖️ n°3 — la spline et « Valider » : un état « visé mais non confirmé » existe-t-il ?**
Aujourd'hui, désigner referme la question (355.8) — il n'y a RIEN entre « candidates offertes » et
« cible choisie ». La spline *visible de l'adversaire* exige que l'état intermédiaire soit SERVI
(l'écran d'en face ne lit que la projection), donc :
**A** — armement LOCAL seulement : le joueur qui vise voit sa spline, l'adversaire ne voit que le
résultat une fois validé. Zéro schéma, zéro attente nouvelle — le client arme localement et
n'envoie `target:` qu'au « Valider ». Le mot « visible de l'adversaire » n'est PAS honoré.
**B** — armement PARTAGÉ : un état de désignation provisoire entre dans la projection (et donc
dans le plateau — schéma), avec sa règle de levée. C'est la réintroduction de l'`Arming` que la
task-32 a retiré, côté serveur cette fois — le coût est réel et il faut le vouloir.
*Ce qui doit peser* : la 355.8 fait de la désignation un choix à l'annonce, pas une négociation —
aucune règle ne décrit un « visé provisoire » ; et une seule cible légale ne pose aucune question
(355.10.d.2), donc le flux « spline + Valider » ne se produirait que sur choix multiple.

**⚖️ n°4 — la géométrie : 25 % de plus que la paire de gauche.**
À valider sur maquette APRÈS les n°1-3 : largeur = (outils + rail) × 1,25, l'aire de jeu paie.
Mesurer ce que l'aire perd au total (gauche + droite) en % — si le plateau devient illisible en
dessous d'une largeur de fenêtre courante, c'est ce chiffre qui le dira.

## La marche à suivre — une fois les ⚖️ tranchés

1. **Maquette** dans `.local/boardgame/demo.html` (la discipline de la HiddingZone : le thème
   d'abord, chaque règle inventée commentée « à remonter au design ») — validée par Raulnet ;
2. **Remontée au design** : §12.13 et la section chrome de `getdesign.md` sont touchés quoi qu'on
   tranche — la spec de design se corrige à la source, le CSS de page ne fait que l'attendre ;
3. **Intégration** par tranches : la colonne et l'historique (⚖️ n°2) d'abord — zéro moteur si
   option C, un producteur de projection si option A —, la chaîne (⚖️ n°1) ensuite, la spline
   (⚖️ n°3) en dernier parce qu'elle seule peut demander un schéma.

## Hors périmètre — nommé

La HiddingZone (`demo.html` la porte déjà, validée séparément — son intégration est une autre
task) ; tout changement au moteur de désignation (355.8) tant que le ⚖️ n°3 n'est pas tranché B ;
la traduction/i18n des phrases (le ⚖️ n°2 décide du producteur, pas de la langue) ; le replay
(phase 4), même si un historique en phrases lui servira.
