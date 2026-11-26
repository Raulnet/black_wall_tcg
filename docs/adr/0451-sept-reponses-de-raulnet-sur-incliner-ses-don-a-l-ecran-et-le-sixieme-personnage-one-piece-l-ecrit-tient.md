# ADR 0451 — Sept réponses de Raulnet sur incliner ses DON!! à l'écran et le sixième Personnage One Piece : l'écrit tient

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/4.29-incliner-ses-don-puis-jouer-a-l-ecran.md`, `docs/tasks/one-piece/E5-moteur/4.31-la-carte-du-sixieme-personnage-servie-aux-deux-joueurs-des-son-paiement.md`

## Contexte

Les E6/4.29 et E5/4.31 ont enregistré sept questions, l'option A de chacune écrite dans le code.

## Décision

Raulnet retient l'option A des sept.

Incliner ses DON!! à l'écran (E6/4.29) :

1. **Le double clic incline une DON!! redressée, le clic redresse une DON!! inclinée.** Le clignotement des destinations
   du don pendant le double clic est accepté ; aucune touche ne le remplace.
2. **Une DON!! inclinée d'avance et une DON!! sélectionnée pour un don portent la même marque.**
3. **Aucune aide ne dit le geste**, ni dans la Demande ni dans la liste des touches.
4. **La page garde l'ordre des DON!! qu'elle a dessiné** et pose les identités servies sur ses places : la marque ne
   saute pas quand le serveur désigne une autre DON!! comme restée inclinée
   ([ADR 0435](0435-les-don-one-piece-inclinees-d-avance-se-voient-des-deux-joueurs-durent-la-phase-principale-et-paient-les-premieres.md)).

Le sixième Personnage (E5/4.31) :

5. **L'adversaire reçoit la demande `discard_character` comme le spectateur**, sous `state.pending` et `awaiting` ; les
   réponses restent au seul siège interrogé.
6. **Les valeurs calculées de la carte ne sont pas servies à l'adversaire** tant qu'elle attend dans la main.
7. **La défausse demandée pendant qu'un effet se résout reste privée** ; à revoir avec les fiches qui servent les
   effets.

## Conséquences

- Rien à reprendre dans le code des deux fiches.
- Le point 4 est une exception nommée à « le JS rend ce qui est servi » : l'ordre affiché des DON!! redressées est celui
  de la page, pas celui du serveur.
