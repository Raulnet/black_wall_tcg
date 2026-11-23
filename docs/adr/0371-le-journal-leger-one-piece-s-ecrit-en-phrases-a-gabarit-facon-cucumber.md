# ADR 0371 — Le journal léger One Piece s'écrit en phrases à gabarit, façon Cucumber

**Date** : 2026-11-23
**Statut** : acceptée
**Décideur** : Raulnet, en conversation (« le langage du journal light doit ressembler à du Cucumber :
`{subject} play {cardname} on base` ») — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/README.md`

## Contexte

Le design du plateau One Piece fournit une vue de journal légère (`.op-log` : les derniers coups, le plus récent en bas).
Raulnet demande que les premières lignes s'y lisent dès la mise en place (« Joueur X commence », « Joueur Y fait un
mulligan ») et fixe la langue de ces lignes.

## Décision

Une ligne du journal léger est une **phrase à gabarit**, comme une étape Cucumber : un gabarit fixe par genre d'action,
dont les trous sont nommés et remplis par les données du fait — `{subject} play {cardname} on base`.

Complétée le même jour par Raulnet (« les gabarits en deux langues », « le système de traduction de Symfony, avec des
fichiers `journal.en.yaml` », « un pool de journal par jeu ») :

- les gabarits existent en **deux langues**, anglais et français, par le composant de traduction de Symfony ;
- **un pool de gabarits par jeu** : les fichiers vivent dans le plugin et sous un domaine qui lui est propre
  (`src/Plugin/OnePieceCardGame/Resources/translations/`, domaine `onepiece_journal`), déclarés par
  `framework.translator.paths` ; un autre jeu a les siens, rien ne se partage (ADR 0064).

## Conséquences

- Format ICU (`onepiece_journal+intl-icu.en.yaml`, `….fr.yaml`) : les trous s'écrivent `{subject}`, les pluriels se
  disent dans le gabarit. Une clef par genre d'action, la même dans les deux fichiers ; un test tient les deux fichiers
  à clefs égales.
- Le serveur traduit et sert la phrase ; la base ne stocke que le fait, jamais la phrase : une partie se relit dans
  l'une ou l'autre langue.
- Lecture de Fable, non tranchée par Raulnet : tant que l'application n'a pas de choix de langue, l'écran sert
  l'anglais (la locale par défaut) ; le choix de langue est une task à part.

- Chaque genre d'action a **un** gabarit, déclaré dans une liste fermée du plugin ; l'écran remplit les trous, il ne
  compose aucune phrase.
- Chaque fiche d'action de E6 donne son gabarit et ses trous, à valider par Raulnet.
- Lecture de Fable, à confirmer à la première fiche d'action : « on base » est l'exemple donné, le dernier mot nommant la zone d'arrivée
  dans le vocabulaire de One Piece ; le sujet est le joueur tel que la partie le nomme.

## Corps

Une ligne du journal léger One Piece est une phrase à gabarit façon Cucumber : un gabarit par genre d'action, des trous
nommés remplis par le fait.

## Origine

Demande de Raulnet du 2026-11-23, en conversation.
