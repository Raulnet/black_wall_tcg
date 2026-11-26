# ADR 0435 — Les DON!! One Piece inclinées d'avance se voient des deux joueurs, durent la phase Principale, et les premières inclinées paient

**Date** : 2026-11-26
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : `docs/tasks/one-piece/E5-moteur/4.29-incliner-des-don-d-avance-le-tampon-sans-carte-en-paiement.md`

## Contexte

L'[ADR 0424](0424-une-carte-one-piece-se-paie-par-deux-chemins-incliner-ses-don-puis-jouer-ou-jouer-puis-payer-dans-le-panneau.md)
ouvre le chemin « incliner ses DON!! puis jouer ». La E5/4.29 l'a livré et a enregistré trois questions, l'option A de
chacune écrite dans le code :

1. ce que l'adversaire et le spectateur voient d'une DON!! inclinée d'avance — A : rien, elle leur reste redressée
   jusqu'au fait qui la paie ; B : elle leur est servie comme pendant un paiement ouvert ;
2. ce qu'elle devient tant qu'elle n'a rien payé — A : gardée pendant la phase Principale du joueur, perdue à la fin
   de cette phase et à tout retour arrière, et impossible à donner tant qu'elle est inclinée ; B : perdue au premier
   rang écrit ;
3. lesquelles paient quand il y en a plus que le coût — A : les premières inclinées ; B : les dernières ; C : la règle
   épuise les DON!! inclinées elles-mêmes, ce qui demande que le fait porte leur identité.

## Décision

1. **B — l'adversaire et le spectateur voient les DON!! inclinées d'avance.** Raulnet : « Le buffer sert justement à
   afficher les mouvements de DON!! sans que cela ne pollue le snapshot. Ainsi si je paye 4 pour une unité, je n'ai
   qu'un seul enregistrement dans le snapshot […] puis une fois validé, les 4 plus la carte sont enregistrés dans le
   snapshot et le buffer peut être purgé. »
2. **A — une DON!! inclinée d'avance dure la phase Principale du joueur.**
3. **A — les premières inclinées paient.**

## Conséquences

- Le tampon reste hors des snapshots et du journal ([ADR 0224](0224-le-moteur-one-piece-n-enregistre-pas-un-mouvement-de-don-le-fait-enregistre-est-le-jeu-avec-son-paiement.md),
  [ADR 0363](0363-le-tampon-de-paiement-one-piece-d-un-humain-vit-dans-une-ligne-en-base-sans-historique.md)) : il sert
  l'affichage, aux deux sièges et au spectateur, et seul le paiement validé s'enregistre.
- `payment` avec `for` et `due` nuls et la liste `engaged` est servi à tous les lecteurs, plus au seul siège qui a
  incliné. Le code de la E5/4.29 porte l'option A sur ce point : il est à reprendre.
- La carte en cours de paiement reste cachée à l'adversaire
  ([ADR 0373](0373-la-carte-en-cours-de-paiement-one-piece-reste-cachee-a-l-adversaire-jusqu-au-paiement.md)) : cette
  décision ne porte que sur les DON!!.
- Les points 2 et 3 sont ceux que le code porte déjà. Le fait garde un nombre : la DON!! restée inclinée peut changer
  d'identité à l'écran, les DON!! étant interchangeables. L'option C n'est pas retenue.
