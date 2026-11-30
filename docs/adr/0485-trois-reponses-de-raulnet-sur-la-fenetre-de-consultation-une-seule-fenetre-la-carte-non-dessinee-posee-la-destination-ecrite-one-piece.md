# ADR 0485 — Trois réponses de Raulnet sur la fenêtre de consultation : une seule fenêtre, la carte non dessinée posée, la destination écrite (One Piece)

**Date** : 2026-11-30
**Statut** : acceptée
**Décideur** : Raulnet, en conversation — rédigé par Fable
**Task** : fiche `4.17` de `docs/tasks/one-piece/E6-plateau/`

## Contexte

La E6/4.17 branche la fenêtre de consultation : regarder des cartes, en garder, ranger, défausser, ordonner ses effets. Sa livraison a enregistré trois questions, le code portant l'option A de chacune.

## Décision

Les trois questions, posées une par une le 2026-11-30, et les réponses de Raulnet :

1. **Regarder le deck et garder une carte.** A — une fenêtre par demande servie (« Looked at » · « Chosen », puis le rangement du reste) ; B — une seule fenêtre « Main · Dessus · Dessous », comme B11 de l'épreuve, soit par une demande unique du serveur (une task E5), soit par un écran qui garde la répartition de la première pour répondre à la seconde. Réponse : « B ».
2. **Une désignation dont la candidate n'est dessinée nulle part** (le dessus du deck non regardé, une DON!! du deck DON!! — 10 demandes sur 113). A — l'écran s'y arrête ; B — la poser, une carte de dos ou une DON!! dans la fenêtre (ou un oui ou non au panneau), l'identifiant servi envoyé. Réponse : « B ».
3. **Le libellé d'un rangement sans côtés.** A — « Chosen » et « No. 1 placed first » ; B — le serveur sert la destination avec la case et l'écran l'écrit (« Bottom of the deck », « the last goes to the very bottom »). Réponse : « B ».

## Conséquences

- Regarder, garder et ranger se jouent dans une seule fenêtre à trois colonnes. La réponse de Raulnet ne nomme pas le moyen ; lecture de Fable, dite à Raulnet le même jour : le serveur pose les deux étapes en une demande, l'écran ne retenant rien entre deux demandes (le JS rend et envoie, il ne décide rien). Une task E5 puis une task E6.
- Une candidate que l'écran ne dessine pas est posée de dos (ou en DON!!) et désignée ; la forme, fenêtre ou oui ou non au panneau, se relève cas par cas au cadrage de la task E6.
- La demande de rangement sert sa destination ; la fenêtre l'écrit. Une task E5 puis une task E6.

## Corps

*(décision dite en conversation : les citations de la section « Décision » sont le corps.)*

## Origine

Rédigé directement le 2026-11-30, sans texte antérieur à recopier.
