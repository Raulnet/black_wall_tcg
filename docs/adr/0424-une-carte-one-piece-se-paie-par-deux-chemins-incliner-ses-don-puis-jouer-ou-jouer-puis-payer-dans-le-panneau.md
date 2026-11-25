# ADR 0424 — Une carte One Piece se paie par deux chemins : incliner ses DON!! puis jouer, ou jouer puis payer dans le panneau

**Date** : 2026-11-25
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E6-plateau/README.md`

## Contexte

La [E6/4.7](../tasks/one-piece/E6-plateau/4.7-jouer-un-personnage-a-l-ecran-et-le-tampon-de-paiement.md) fait jouer une
carte par un seul chemin : le clic ou le glisser ouvre le tampon de paiement, la Demande propose « Confirm » ou
« Cancel », et le serveur complète avec les DON!! redressées qui manquent. L'épreuve `op-anim-kit.html`, dans son jeu
libre, pose la carte et couche les DON!! dès le lâcher, sans validation. Raulnet a relevé l'écart.

## Décision

Mot pour mot : « One Piece est moins restrictif que Riftbound. Les deux sont faisables : je peux très bien incliner mes
DON!! et jouer ma carte, ou jouer ma carte et le serveur me demande dans le panel si je veux payer les DON!! (ça permet
de faire un rollback / annulation si besoin). »

Les deux chemins existent sur le plateau :

1. **Incliner ses DON!!, puis jouer la carte.**
2. **Jouer la carte, puis répondre dans le panneau** à la demande de paiement du serveur, qui peut être annulée.

## Conséquences

- Le chemin 2 est celui que la E6/4.7 a livré : il reste.
- Le chemin 1 est à cadrer. Il demande de pouvoir incliner des DON!! alors qu'aucune carte n'est en paiement, ce que le
  tampon de la [E5/4.11](../tasks/one-piece/E5-moteur/4.11-le-tampon-de-paiement-d-un-humain.md) n'a pas été cadré pour
  faire : à relever côté moteur avant la fiche d'écran.
## Précisé par Raulnet le 2026-11-26 — le chemin 1, question par question

1. **Les DON!! inclinées suffisent** : la carte se pose directement, sans demande dans le panneau.
2. **Elles ne suffisent pas** : le panneau demande le reste, les DON!! inclinées déjà comptées ; « Confirm » complète,
   « Cancel » rend la carte.
3. **Il y en a plus que le coût** : les DON!! en trop restent inclinées.
4. **Aucune carte n'est jouée** : une DON!! inclinée d'avance se redresse d'un clic, tant qu'elle n'a rien payé.

Reste à dire par la fiche, parce que ces réponses ne le tranchent pas : ce que l'adversaire voit d'une DON!! inclinée
d'avance, et ce qu'elle devient à la fin du tour si elle n'a rien payé.
