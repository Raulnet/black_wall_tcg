# Task 178 — Les retours du test en live

**Ouverte le 2026-09-30.** Raulnet joue OGS et OGN en partie réelle depuis la clôture du plan 28 ;
ce dossier reçoit **chaque défaut qu'il rencontre en jouant**, dans l'ordre où il les trouve, et
chaque entrée est fermée dans une tranche à part. C'est un cahier : il grandit tant que le test
dure, et une entrée ne s'y ferme que rejouée depuis la partie qui l'a montrée (`game_sessions`,
`session_decisions`, `game_snapshots` de la base de dev — **lecture seule**, ne jamais y écrire).

## Entrée 1 — Flame Chompers ne se déclenche pas quand on la défausse (session 303, 2026-09-30)

**Le fait.** Chemtech Enforcer (ogn-003-298, « *When you play me, discard 1* ») est joué ; la
défausse désigne Flame Chompers (ogn-006-298, « *When you discard me, you may pay [Fury] to play
me* », décision 20 de la session 303). Le registre du tour porte bien
`card_discarded` avec Flame Chompers pour source ; sa capacité compile sans refus (`triggered`,
`card_discarded`, sujet `self`, effet `cost_gated` [Fury] → `play self`). **Aucune déclenchée
n'est posée** : Chain vide, `pendingTriggers` vide, aucune attente. La carte est au Trash et rien
ne permet de la jouer.

**La cause.** `TriggerListener::$listensFromTrash` n'est posé que sur la forme « *return THIS from
your trash* » (`RiftboundEffectCompiler` `#le-trash-se-decrit`, task-158). Le détecteur ne balaie
les Trashes que pour ces capacités. Or une carte défaussée est **au Trash** au moment où sa
condition s'évalue (385.2 : une déclenchée hors du Board se décrit elle-même ; 383.2.c.1 : elle
s'évalue si elle entre dans la zone en même temps que sa condition est remplie). Flame Chompers est
donc comptée « exécutable » par `riftbound:effects:coverage` sans avoir jamais pu fonctionner.

**Ce qui s'écrit.**

1. **Le moteur** : une déclenchée dont la Condition est un fait qui envoie **sa propre source** au
   Trash écoute depuis le Trash — `card_discarded` sur `self`, et toute forme équivalente que le
   relevé trouvera (« *when I die* » hors `[Deathknell]`, si une carte l'écrit ainsi). Le
   compilateur pose `$listensFromTrash` sur la **forme** de la Condition, pas sur un nom de carte.
   Relire 383.2.c.1, 383.2.c.2, 385, 385.1, 385.2, 808.1.d.2 dans le texte.
2. **Le coût de base optionnel** (383.3.a, 383.3.b) : « *you may pay [Fury] to play me* » en tête de
   l'effet est le coût de base de la déclenchée, payé à la finalisation. L'attente est celle que
   la 172 rend déjà (`basecost:pay:{instance}` / `basecost:decline:{instance}`, `answers`). Le jeu
   qui suit est un Limited Play depuis le Trash (419.3, la forme de la task-88).
3. **Le relevé** : toutes les cartes du corpus, par Set, dont une déclenchée écoute un fait qui
   envoie sa source hors du Board, avec leur verdict de couverture aujourd'hui — c'est le nombre
   de cartes que la couverture surestime de la même façon. Publié dans `## Mesures` avant le code.
4. **L'écran — demande de Raulnet** : quand cette attente est ouverte, **un clic droit sur la carte
   dans le Trash (la case, ou le tiroir ouvert) offre « Jouer »**, en plus des boutons du panneau
   des réponses. Le serveur porte l'entrée dans `gestures` de la carte du Trash (`routing.md` :
   `gestures` sur les cartes du Trash est servi au spectateur, et « *aucune ligne de projection n'a
   été écrite pour elle* » — c'est cette ligne), l'écran compose `basecost:pay:{instance}` à partir
   de ce qui est servi, et le libellé dit le prix servi (`detail.cost`, « Jouer — payer [Fury] »).
   « Décliner » reste au panneau. C'est « un geste au glissé a toujours une alternative » à
   l'envers : la question a un bouton, elle gagne un geste sur la carte.
5. **Le test qui rejoue la partie** : un test de session `POST /action` qui joue Chemtech Enforcer,
   défausse Flame Chompers, reçoit l'attente `pay` avec `answers: [pay, decline]`, paie avec une rune
   Fury et voit Flame Chompers entrer au Board — et un parcours e2e si un plateau pré-monté y mène
   (une liste avec les deux cartes : vérifier `Resources/Decks/`).

**Ce qui existe.** `TriggerListener.php`, `RiftboundTriggerDetector.php`, `RiftboundEffectCompiler`
(`#le-trash-se-decrit`), `RiftboundOptionalBaseCost.php`, `Game/Play/LimitedPlay.php`,
`RiftboundSeatGestures.php`, `RiftboundSessionProjection.php` (les `gestures` du Trash),
`public/js/session/context-menu.js`, `trash.js`, `answers.js`, `.agent/moteur/17-sujet-des-declenchements.md#depuis-le-trash`.

## Entrées suivantes

*(à ajouter au fil des parties, une section par défaut, avec le numéro de session et la décision)*

## Tranches

Une tranche par entrée, dans l'ordre du cahier ; chaque tranche a son commit « Task-178 EN — … »,
sa mesure (couverture avant/après si une carte change de verdict, Lux/Garen identique attendu),
ses tests, et sa documentation (`.agent/moteur/` par ancre, `plateau.md` au présent pour un geste
d'écran).

## Sortie attendue

Chaque entrée fermée est rejouable depuis la partie qui l'a montrée. La couverture peut **bouger**
ici — une carte qui ne fonctionnait pas peut changer de colonne — et chaque mouvement est expliqué.
