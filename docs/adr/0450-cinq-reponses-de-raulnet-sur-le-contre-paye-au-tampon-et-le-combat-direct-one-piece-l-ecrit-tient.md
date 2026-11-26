# ADR 0450 — Cinq réponses de Raulnet sur le contre payé au tampon et le combat direct One Piece : l'écrit tient

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation, question par question — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.30-le-tampon-de-paiement-au-contre-par-un-evenement.md`, `docs/tasks/one-piece/E5-moteur/4.32-le-combat-sans-blocage-ni-contre-offerts-servi-comme-les-autres.md`

## Contexte

Les E5/4.30 et E5/4.32 ont enregistré cinq questions, l'option A de chacune écrite dans le code.

## Décision

Raulnet retient l'option A des cinq.

1. **Le geste qui annule le paiement d'un contre par un Événement s'appelle `decline_cost`**, le nom que le moteur lui
   donne ; `decline_play` reste celui d'une carte jouée.
2. **Le tampon ne tient les DON!! inclinées d'avance que d'un siège à la fois.** Tant que l'attaquant en a, le défenseur
   contre en jouant l'Événement puis en payant dans le panneau.
3. **Les DON!! que le défenseur a inclinées d'avance durent l'étape de Contre du combat**, puis se redressent. Cela
   complète l'[ADR 0435](0435-les-don-one-piece-inclinees-d-avance-se-voient-des-deux-joueurs-durent-la-phase-principale-et-paient-les-premieres.md),
   qui ne parlait que du joueur actif.
4. **Un rang parti de l'étape d'Attaque et arrêté sur une demande de blocage ou de contre reste `partial`**, sans
   mouvement.
5. **Un rang où un effet s'est ouvert reste `partial`**, même si l'effet n'a rien changé au combat : le combat de ces
   rangs sera servi avec les effets.

## Conséquences

- Rien à reprendre dans le code des deux fiches.
- L'écran connaît deux noms pour annuler un paiement (E6/4.30).
- Le compte des rangs `partial` garde les rangs du point 4 : il ne mesure pas seulement ce qui manque.
