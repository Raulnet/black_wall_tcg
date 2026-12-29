# ADR 0939 — Une carte jouée pendant le tour adverse est un play et peut commencer une chaîne

**Date** : 2026-12-29
**Statut** : acceptée ; modifie la section « Les tours qui comptent » du contrat des chaînes, que l'[ADR 0938](0938-les-quinze-lectures-du-contrat-d-une-chaine-sont-validees.md) avait laissée telle quelle
**Décideur** : Raulnet (conversation du 2026-12-29) — rédigé par Fable
**Task** : [`docs/tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md`](../tasks/cyberpunk/E17-playbook/2.8-le-releve-des-liens-reels.md)

## Contexte

Depuis le premier compte des combos, une suite ne lisait que les propres tours du siège : ce qu'il joue pendant le tour adverse (une Legend appelée en réaction, un Program {Quick}, l'effet d'une ligne {Quick} activée) n'avait pas de play. La fiche E17/2.8 a gardé cette borne et en a fait sa lecture 6, « une carte jouée pendant le tour adverse ne lie rien », présentée à Raulnet avec les douze autres.

Raulnet la refuse, par un exemple du deck YYR : *River Ward*, activé en {Quick} pendant le tour adverse, pose un Gear sur une Legend ; au tour suivant du siège, cette Legend part en Go Solo avec une Power d'au moins 10 et prend deux Gigs au lieu d'un. Le Gear n'a pas été joué pour protéger une Unit, il a préparé le tour suivant : c'est le début d'une chaîne, et le relevé ne la voyait pas.

## Décision

- **Une carte jouée pendant le tour adverse a un play**, comme une carte jouée pendant un propre tour : elle peut lier et être liée, sous les quatre formes du lien.
- **Elle peut être la racine d'une chaîne**, ou un de ses maillons.
- **Son play se range au propre tour suivant du siège**, celui que ce tour adverse précède. C'est déjà la place d'un lien fait pendant le tour adverse (lecture 7 de la fiche 2.8), et c'est au tour suivant que l'exemple rend sa value. La fenêtre de quatre tours continue de se compter en propres tours.
- **Le tour adverse est un nœud de DRIFT.** La même racine y ouvre deux branches : le Gear posé sur une Unit pour la protéger, ou posé sur la Legend pour sa Power au tour suivant. Ce sont deux chaînes de la même racine, que leurs cartes et leurs liens distinguent, et le relevé garde qu'un play a été fait pendant le tour adverse, pour que la fiche 2.1 situe le DRIFT à ce moment.
- **L'adversaire n'est toujours pas un maillon** (lecture 13 de l'ADR 0938) : seules les cartes du siège comptent, à quelque tour qu'il les joue.

## Conséquences

- **La lecture 6 de la fiche 2.8 est inversée pour sa seconde moitié** ; la première, « une carte rejouée est un nouveau play », reste à valider avec les autres.
- **La lecture 7 change de portée** : un lien fait pendant le tour adverse entre deux cartes jouées plus tôt arrive toujours au tour suivant, mais un lien dont l'une des cartes est jouée pendant ce tour adverse est à l'heure.
- **Le contrat (`combos.md`, « Les tours qui comptent », le tableau des faits sans lien), l'exemple et le relevé du moteur sont repris par la fiche 2.8 avant son merge.**
- **La value d'une chaîne commencée pendant le tour adverse** part d'un relevé à définir par la fiche : celui du début du propre tour suivant contient déjà ce que la carte a posé. La fiche le tranche et le pose comme lecture.
- **La fiche 2.2 (le contre) en hérite** : une réponse jouée pendant le tour adverse est désormais dans une chaîne quand elle est liée.

## Corps

Raulnet, 2026-12-29, en réponse aux treize lectures de la fiche 2.8 :

> « ALors après reflexion une carte jouer pendant le tour adverse pourrais compter, Example river ward permet de faire un quick pendant le tour adverse. Et donc ajouter un gear pour augmenter la force d'une unité, oui bien ajouter un gear pour le tour suivant dans YYR RiverWard quick au tour adverse non par pour proteger une unit mais pour add un gear sur la legend samsher au tour suivant smasher peut être sorte avec Go Solo et une puissance supérieur ou egal à 10 donc prend 2 gear au lieux de 1 c'est une chains de value qui à été démarer pndant le tour adverse »

Puis, le même jour :

> « Je pense que ce context peut être un node de drift. Sois je joue mon gear pour protéger une unit sois je le joue pour augmenter smasher. Combos A controle Combo B Power, et le drift ce situt au moment du tour adverse »

## Origine

Rédigé le 2026-12-29 depuis la conversation. Le rangement du play au propre tour suivant est une lecture de Fable, tirée de « pour le tour suivant » et de la lecture 7 ; elle reste à confirmer par Raulnet avec les lectures de la fiche.
