# Le plateau — la doctrine commune du front de partie

**Ce fichier porte ce que le front d'une vue de partie tient pour TOUT jeu**, sans un numéro de
règle. L'état courant du plateau Riftbound — sa convention de touches, son ordre d'affichage, ses
remontées au design encore ouvertes — vit dans son plugin,
[`src/Plugin/Riftbound/.agent/plateau.md`](../src/Plugin/Riftbound/.agent/plateau.md), qui n'est
pas `@`-importé et se consulte **par ancre, jamais entier**
([ADR 0076](../docs/adr/0076-la-doctrine-du-moteur-riftbound-vit-dans-son-plugin.md)).

## Le JS rend et envoie un geste, il ne décide rien

Pas de légalité calculée dans le navigateur, pas de choix pré-fait : le JS **compose** l'identifiant
canonique de ce qu'il envoie à partir de ce qu'il dessine déjà, et le serveur vérifie que le geste
appartient à l'offre ([ADR 0014](../docs/adr/0014-le-js-du-plateau-est-supprime-et-repris.md),
[Riftbound](../src/Plugin/Riftbound/.agent/plateau.md#la-regle-du-js-de-cet-ecran)). Cinq
disciplines en découlent :

- **la question OUVERTE gagne le nœud** — quand deux modules promettent un geste sur la même carte,
  celui qui répond à l'attente en cours retire la marque de l'autre ;
- **l'écran n'affiche et ne compare que ce que le serveur NOMME** — décrire une carte demande le
  corpus, que le navigateur n'a pas ;
- **un rang est SERVI et jamais compté par l'écran** — une position dans le DOM n'est pas une
  position de règle ;
- **la promesse et le gestionnaire arrivent ensemble ou pas du tout** — une affordance dessinée sans
  écouteur promet un geste que personne n'entend ;
- **un geste au glissé a toujours une alternative** — clavier ou menu contextuel, et les deux
  chemins écrivent la même ligne de journal.

## Ce que le serveur sert et que l'écran ne dessine pas est une remontée, pas un oubli

Une donnée servie sans rendu se **consigne** au moment où on la découvre, avec ce qu'une
spécification doit trancher, et se traite après le moteur ; une task de moteur n'écrit aucune ligne
de JS ([Riftbound](../src/Plugin/Riftbound/.agent/plateau.md#les-remontees-au-design-encore-ouvertes)).
Ce que le thème n'a pas se remonte au design plutôt que de se contourner (`.agent/frontend.md`).
