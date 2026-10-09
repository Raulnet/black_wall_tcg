# ADR 0005 — Le Smart Pass

> **Numéros de la révision 2026-07-16 du règlement.** La révision 2026-10-09 (RUP5) en renumérote 2 cités ici — table de correspondance : [task-216](../tasks/task-216-le-reglement-rup5-renumerotation-et-import.md#correspondance). Le texte ci-dessous ne bouge pas.

**Date** : 2026-08-14
**Statut** : acceptée
**Décideur** : Raulnet (arbitrage)
**Task** : `docs/tasks/task-12-ux-chaine-reactions.md`

## Contexte

Une fenêtre de Reactions qui s'ouvre sur un siège humain sans aucune réponse payable lui demande un clic qui ne décide rien.

## Décision

Le moteur passe pour lui — un pas, un snapshot, aucune ligne de `session_decisions` ; dès qu'UNE réponse existe, l'arrêt est total.

## Conséquences

- La condition de l'arbitrage était l'ordre des deux moitiés : sans l'offre de Reaction, le Smart Pass aurait fait disparaître la fenêtre entière.
- Trois bornes : il lit « la fenêtre est ouverte » et non « l'état est Closed », il ne juge aucune réponse, il ne regarde pas le contrôleur du siège.
- Le mode MANUAL du §46 et la fuite d'information du §47 sont écartés, à rouvrir le jour d'un PvP.

## Corps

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

## Origine

`.agent/moteur.md` (lignes 379–407), au commit `2525407` — recopié mot pour mot, seul le
préfixe d'indentation commun a été retiré.
