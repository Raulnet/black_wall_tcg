# Task 173 — Désigner partout : une candidate se marque où qu'elle soit

**Cadrée le 2026-09-30 (plan 28, deuxième task)**, part au merge de la 172. Deuxième famille des
questions sans geste : la réponse **désigne bien un objet**, mais cet objet est à un endroit où
l'écran ne sait pas marquer une candidate. La 172 a livré le panneau des réponses et le champ
`answers` ; cette task s'appuie dessus pour tout ce qui accompagne une désignation (« garder »,
« s'arrêter »).

## Le fait

`target.js` marque une carte du **plateau** ou de la **main** sous une attente `target`.
`discard.js` répond aux `choice:` en glissant une carte de la **main** vers le Trash. Tout le reste
n'a aucun geste :

| Où est la candidate | Attente | Exemple OGS / OGN | Remontée de `plateau.md` |
|---|---|---|---|
| une **unité ou un gear du Board**, sous `choice` | coût qui désigne, « each player kills one » | Cull the Weak, Commander Ledros | `#un-kill-de-cout-au-navigateur`, `#chaque-siege-designe-au-navigateur` |
| le **carton d'un Battlefield** | `target` | Siphon Power, Stormbringer | `#designer-un-battlefield-au-navigateur` |
| un **Legend** dans la Legend Zone | `target` | (Royal Entourage, SFD) | — |
| une carte du **Trash** | `choice`, `target` | « Recycle 3 from your trash », Rumble | `#designer-dans-son-trash-au-navigateur`, `#deux-fenetres-du-tour-au-navigateur` |
| le **dessus d'un deck** (prédiction, lot regardé ou révélé) | `choice` | Predict, Blind Fury, Promising Future | `#predire-au-navigateur`, `#chaque-joueur-regarde-au-navigateur` |
| la **main** sous `choice` hors défausse | `choice` | Divine Judgment | `#les-nouveaux-choix-au-navigateur` |
| la **main d'un autre joueur**, révélée | `target` | (Mindsplitter) | `#ce-quune-revelation-montre` |
| un **item de la Chain** désigné par sa source | `target` | Mystic Reversal, contres | `#une-fois-par-tour-au-navigateur` |

## La règle : une candidate servie est une candidate cliquable

**« Une source de plus n'est pas un genre de plus »** (`routing.md`) : la forme servie est la même
partout — `candidates[]` avec `instanceId` —, donc l'écran n'a **rien à distinguer** côté réponse.
Ce qui manque est de **trouver le nœud** de la candidate, ou de lui en donner un.

Deux cas, et seulement deux :

1. **la candidate est déjà dessinée** (Board, Battlefield, Legend, Trash, main) : le module de
   désignation la marque là où elle est, quel que soit le `kind`. `target.js` et la moitié
   « candidates » de `discard.js` deviennent **une** désignation, qui lit `candidates[]` sans
   demander d'où elles viennent. « La question ouverte gagne le nœud » tranche avec les autres
   gestes posés sur la même carte (le Standard Move, le glissé de défausse) ;
2. **la candidate n'a aucune case** (dessus d'un deck, main d'en face, carte que seul le siège
   attendu voit) : elle se rend dans **le panneau des réponses** de la 172, face visible pour le
   seul siège qui en a le droit (108.2.a), en ordre **servi** — jamais réordonnée par l'écran.

**⚖️ n°1** — le second cas : **A**, dans le panneau de la 172, sobre, en liste de faces ; B, une
surimpression dédiée (la refonte de `#refonte-chaine-et-trash`, qui demande une spécification de
Raulnet). **A** : B reste la cible et se fera sur spécification, le panneau est le filet.

## Ce que l'écran doit dire, et qui est déjà servi

- **combien il en reste** : `remaining` est servi et décroît d'une question à l'autre (422.5,
  355.13). L'écran l'imprime, il ne le compte pas ;
- **une candidate retenue quitte l'offre** : elle cesse d'être marquée alors qu'elle est toujours
  là. Sous « *at the same location* » (355.11), la première désignation retire les candidates des
  autres lieux — des marques disparaissent sans qu'aucune carte ne bouge, et c'est juste ;
- **un lot est public ou privé selon le regard** : servi aux deux sièges après un `reveal` (424.1),
  absent pour l'autre après un `predict`. L'écran rend ce qu'il reçoit et ne déduit rien du `kind` ;
- **la question vient parfois d'un sort adverse** : le panneau nomme la source (172) ;
- **un item de la Chain désigné par sa source** : la candidate servie est une carte du Board, ce
  qui sera contré est un item de la pile. L'écran marque ce qui est **servi** ; dire le lien avec
  la pile est une remontée au design, consignée.

## Ce qui existe (fichiers)

- `public/js/session/target.js` (`claim()`, `#la-question-est-servie`), `discard.js`, `trash.js`,
  `board.js`, `cards.js` (`face()`), `chain.js`, `answers.js` (172), `context-menu.js` ;
- `RiftboundTargetView.php`, `RiftboundTargetChoice.php`, `RiftboundChoiceActions.php`,
  `RiftboundEachSeatChoice.php`, `RiftboundPredictChoice.php`, `RiftboundSessionProjection.php` ;
- `.agent/plateau.md` (les ancres citées, `#cibler-au-clic`, `#refonte-chaine-et-trash`).

## Tranches

- **T1 — une seule désignation** : les candidates déjà dessinées se marquent sous `target` comme
  sous `choice` — Board, Battlefield, Legend. Tests unitaires JS.
- **T2 — le Trash** : une candidate du Trash se désigne dans le tiroir ouvert ; le tiroir s'ouvre
  quand la question le demande.
- **T3 — ce qui n'a pas de case** : dessus d'un deck, lot regardé, main sous `choice`, main d'en
  face, dans le panneau (⚖️ n°1 en A).
- **T4 — les parcours** : un plateau pré-monté et un parcours humain par ligne du tableau jouable
  depuis une liste du corpus ; pour celles qu'aucune liste ne porte, un scénario monté à la main ;
  `make js-check`, `make js-test`, `make db-e2e`, `make js-e2e-full`.
- **T5 — la documentation** : remontées fermées réécrites au présent, Livrée / Mesures / Journal.

## Sortie attendue

Toute candidate servie est désignable par un joueur humain. Couverture des effets inchangée. Aucun
schéma, aucun ADR attendu (la 172 a posé le contrat).
