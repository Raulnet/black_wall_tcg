# Le moteur de partie — la doctrine commune

**Ce fichier porte ce qu'un moteur de partie de ce dépôt tient pour TOUT jeu**, et rien d'un jeu
en particulier : aucun numéro de règle n'y est cité, parce qu'un second jeu hériterait d'une
affirmation fausse pour lui. Chaque principe renvoie à l'endroit où un plugin l'INSTANCIE — c'est là
que vivent les règles citées, les refus nommés et les mesures.

**L'état courant du moteur d'un jeu vit dans son plugin, et ne se charge pas avec ce fichier.**
Pour Riftbound : [`src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md`](../src/Plugin/Riftbound/.agent/MOTEUR_INDEX.md)
donne, pour chaque ancre, le fichier de mécanique qui la porte (`moteur/NN-*.md`, un par
mécanique). Il se consulte **par ancre, jamais entier** — `grep -rn '<a id="ANCRE"'` puis la
section seule, le mécanisme du règlement appliqué à la doctrine
([ADR 0076](../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)). Le RÉCIT et
les MESURES vivent dans les dossiers de task, les DÉCISIONS en ADR (`.agent/conventions.md`
§ « Où va l'historique »).

## Un pas, un snapshot, et le navigateur donne le rythme

**Un pas est UNE chose qui se produit sans qu'on la demande à personne** — la décision d'un siège
CPU, ou une tâche que les règles rendent obligatoire —, et chaque pas écrit son propre snapshot. La
suite des états d'une partie EST donc le flux qu'un écran anime et qu'un replay rejoue : aucun
`events[]` n'est écrit à côté. Le client redemande un pas tant qu'il en revient un ; il donne le
RYTHME, jamais la DÉCISION.

**Il n'existe qu'UNE liste de pas de moteur**, et un désaccord entre « reste-t-il un pas ? » et
« quel pas faire ? » lève au lieu de geler la partie
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#showdown-ne-se-refermait-pas)).
Un pas se termine là où une fenêtre d'opportunité s'ouvre
([ADR 0008](../docs/adr/0008-le-critere-de-decoupe-d-une-tache.md)).

**Une partie CPU contre CPU s'arrête pour deux raisons, et un garde doit les séparer** : elle est
gagnée, ou le moteur a perdu le fil. Un gel ressemble à une fin tant que rien ne demande à la partie
si elle est finie
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#long-etait-vert-sur-un-gel)).

**Une résolution sait s'arrêter pour demander**, et ce qui reste à reprendre est porté par le
plateau, pas par la pile d'appels
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/03-fenetres-continuations-et-regards.md#la-pile-de-continuations)).

## L'offre, puis la validation — jamais une légalité dérivée ailleurs

**Le moteur construit UNE offre par requête**, et elle a trois lecteurs : ce qu'on affiche comme
injouable, la validation d'un geste, et les alternatives du journal. Le client **compose**
l'identifiant du geste qu'il envoie à partir de ce qu'il dessine, et le serveur vérifie que ce geste
appartient à l'offre : rien n'est « accepté parce que bien formé », et aucun identifiant tout fait
n'est servi ([ADR 0003](../docs/adr/0003-le-retrait-de-legalactions.md),
[Riftbound](../src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md#plus-de-legalactions)).

**Une offre doit être vraie** : un geste qu'on ne pourra pas exécuter n'y figure pas, et une garde
d'exécution double le refus pour qui contournerait la liste
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/02-couts-non-standard-et-origines.md#lannulation-suit-la-ressource)).

**Jamais deux listes, jamais deux calculs du même nombre.** Quand trois lecteurs veulent la même
réponse — une liste de gestes, un prix, un prédicat —, un seul site la calcule
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/15-rune-pool-et-total-cost.md#le-total-cost)).

**Une question à réponse unique ne se pose pas** : le moteur la tranche sans insérer de pas — sauf
quand répondre à la place du joueur déciderait « oui » pour lui
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md)).

## Un refus nomme sa règle, son code, et ce qui le débloquerait

**Un refus cite la règle qui refuse et un code FERMÉ qui dit ce qui n'allait pas**
([ADR 0009](../docs/adr/0009-un-code-de-refus-en-vocabulaire-ferme.md)). Le client imprime
l'identifiant, il ne le traduit jamais : c'est ce qui garde la couverture, la roadmap et l'écran
d'accord sur le même mot.

**Le grain d'un refus est l'ACTION, jamais l'objet entier** : ce qui mentirait est refusé, et rien
de plus — mais rien n'est jouable en promettant un effet qui ne s'exécutera jamais
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/16-grain-du-refus-et-declenchements.md#grain-action)).

**Le moteur offre moins que la carte, jamais plus.** Quand une lecture exacte n'est pas écrite, le
geste est absent ou refusé par son nom plutôt qu'approximé
([ADR 0006](../docs/adr/0006-hidden-n-est-plus-un-motif-d-exclusion.md),
[Riftbound](../src/Plugin/Riftbound/.agent/moteur/19-play-en-resolution.md#bannir-puis-rejouer)).

**Écarter est permis, écarter en silence ne l'est pas** : chaque refus porte un nom, un compte
d'occupants mesuré et ce qui le débloquerait. `MOTEUR_INDEX.md` en est la table, un fichier de
mécanique en est le détail.

## Absence n'est pas vide

**Une clef absente dit « pas ta question » ou « non mesuré » ; `null`, `[]` ou `0` disent « on a
regardé, et voici la réponse ».** Choisir l'un pour l'autre écrit un fait que personne n'a mesuré —
dans un payload servi, dans un snapshot, dans le journal
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/18-charge-utile-et-structure-du-tour.md#la-charge-utile-dun-fait)).

**Un aveu est sûr là où il est lu, et pas en soi** : un « je ne sais pas » inoffensif pour un
lecteur qui en tire une inaction devient faux pour un lecteur qui en tire une action
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md#pas-la-might)).

## On ne stocke que ce que rien ne redérive

**Une caractéristique se dérive, un état se stocke.** Ce qui peut se relire du plateau ou du corpus
est relu à chaque question plutôt que posé — une source qui disparaît cesse alors d'agir sans
qu'aucun chemin n'ait à la retirer. Ce qui est stocké l'est parce que rien d'autre ne le dirait, et
une version de schéma dit ce qu'un payload peut PORTER (`.agent/database.md`,
[Riftbound](../src/Plugin/Riftbound/.agent/moteur/07-etat-dentree-replacement-retardees.md#une-capacite-retardee)).

## La mécanique ne décide rien, la décision ne touche pas au plateau

**Deux choses découplées et balisées**
([ADR 0065](../docs/adr/0065-mecanique-de-jeu-et-decision-de-lia-sont-decouplees-et-balisees.md)) :
la mécanique reçoit des valeurs de décision et les applique en les vérifiant, la décision lit une
VUE et jamais le plateau, et un arbitre pose la question puis transmet la réponse. Une politique CPU
écrite à la main est un **aveu** qui joue, jamais une stratégie ; un siège CPU passe par le chemin
de l'humain, et ce qu'il a décliné reste mesurable dans le journal
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/06-sieges-cpu-et-offre.md#un-siege-qui-repond)).

## Le masquage s'arrête à la projection

**Ce qu'un siège a le droit de voir est une projection, calculée par le plugin** ; le snapshot brut
est servi à côté, exprès, parce que le retour arrière et le replay en ont besoin
([ADR 0012](../docs/adr/0012-state-reste-servi-tel-quel.md)). Aucun écran ne lit l'état brut pour ce
que la projection sait dire
([Riftbound](../src/Plugin/Riftbound/.agent/moteur/20-chain-cleanup-et-masquage.md#le-masquage-sarrete-a-projection-et-state-est-servi-a-cote)).

## Le cycle de vie d'une partie

**Les transitions qui font avancer une partie gardent le monopole de ce sens** ; revenir en arrière
AJOUTE un état — la copie d'un état antérieur — et n'efface rien, et le statut suit l'état repris
par les mêmes questions lues à l'envers. Un second jeu a le retour arrière sans écrire une ligne
(`.agent/routing.md`,
[Riftbound](../src/Plugin/Riftbound/.agent/moteur/01-cycle-de-vie-et-contrat-detat.md)).
